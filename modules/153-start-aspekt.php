<?php
/**
 * Matrixxer Core: Start-Aspekt an einer Stelle (Funktionen mxsa_, Oberfläche mxsa-). Seit 1.1009.0.
 *
 * Eine einzige Karte, in der man den Start-Aspekt des Tages einträgt, ändert (Aspekt oder Uhrzeit) und löscht.
 * Alle anderen Stellen zeigen ihn nur an und öffnen genau diese Karte auf derselben Seite
 * (Handy und App von unten, Desktop rechts): Beobachter/Selbsterkenntnis, Check-in in Mein Tag, Logbuch „Mein Tag bisher“,
 * Challenge, Heute für dich, Kachel in Dein Tag.
 *
 * Die Daten bleiben, wo sie sind (modules/88-beobachter.php): user_meta mxbo_j (heute: w, ts) und mxbo_js (Verlauf, ein Eintrag je Tag).
 * Eintragen und Löschen laufen nur über mxsa_setzen() und mxsa_loeschen(): Rad, Statistik, Logbuch und Challenge stimmen danach überein.
 * Wer den Aspekt nur tauscht, behält die Uhrzeit; die Uhrzeit ändert man ausdrücklich (nicht in der Zukunft, nicht nach dem ersten Wechsel).
 *
 * Öffnen: jeder Link, dessen Ziel auf #mxsa endet, jedes Element mit data-mxsa, oder window.mxsa.auf().
 * In eine andere Karte einbauen: window.mxsa.bau( element, nachher ). Nach jeder Änderung meldet die Karte das Ereignis
 * „mx:schnell“ mit detail.a = "start". Seiten, die ihren Stand selbst neu laden, setzen window.mxsaLive = true, alle anderen laden beim Schließen neu.
 */
defined( 'ABSPATH' ) || exit;

function mxsa_ok() { return is_user_logged_in() && function_exists( 'mxbo_starts' ) && function_exists( 'mxbo_tag' ); }
function mxsa_versatz( $uid ) { return function_exists( 'mxbn_versatz' ) ? (int) mxbn_versatz( $uid ) : 0; }
// Ziel für Links: öffnet die Karte auf der aktuellen Seite (ohne Skript: in Selbsterkenntnis)
function mxsa_url() { return ( function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) : home_url( '/community/?ansicht=selbsterkenntnis' ) ) . '#mxsa'; }

// Start-Aspekt von heute: w, ts, z (Uhrzeit in der Gerätezeit) oder null
function mxsa_stand( $uid ) {
	$st = function_exists( 'mxbo_start_heute' ) ? mxbo_start_heute( $uid ) : null;
	if ( ! is_array( $st ) || '' === (string) ( $st['w'] ?? '' ) ) { return null; }
	$ts = (int) ( $st['ts'] ?? 0 );
	return array( 'w' => (string) $st['w'], 'ts' => $ts, 'z' => wp_date( 'H:i', $ts + mxsa_versatz( $uid ) ) );
}

// Eintragen oder ändern. $zt (HH:MM) nur, wenn die Uhrzeit geändert werden soll. Gibt array( f => Fehlertext oder '', ob => Hauptaspekt ) zurück.
function mxsa_setzen( $uid, $w, $zt = '' ) {
	$w = mb_substr( trim( (string) $w ), 0, 200 ); if ( '' === $w ) { return array( 'f' => 'Bitte tippe einen Aspekt an.', 'ob' => '' ); }
	if ( ! mxsa_ok() ) { return array( 'f' => 'Der Start-Aspekt lässt sich gerade nicht eintragen.', 'ob' => '' ); }
	$alt = mxsa_stand( $uid ); $ts = $alt ? $alt['ts'] : time();
	if ( '' !== (string) $zt ) {
		if ( ! function_exists( 'mxbn_start_zeit' ) ) { return array( 'f' => 'Die Uhrzeit lässt sich gerade nicht ändern.', 'ob' => '' ); }
		$nts = 0; $f = mxbn_start_zeit( $uid, (string) $zt, $nts ); if ( '' !== $f ) { return array( 'f' => $f, 'ob' => '' ); } $ts = $nts;
	}
	update_user_meta( $uid, 'mxbo_j', array( 'w' => $w, 'ts' => $ts ) );
	$tag = mxbo_tag( $ts ); $sj = array_values( array_filter( (array) mxbo_starts( $uid ), function ( $x ) use ( $tag ) { return is_array( $x ) && mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== $tag; } ) );
	$sj[] = array( 'w' => $w, 'ts' => $ts ); update_user_meta( $uid, 'mxbo_js', array_slice( $sj, -400 ) );
	if ( function_exists( 'mxtg_ch_ereignis' ) ) { mxtg_ch_ereignis( $uid, 'startaspekt' ); } // zählt einmal am Tag (auch nach einem Löschen wieder)
	return array( 'f' => '', 'ob' => function_exists( 'mxbo_oa_auto' ) ? (string) mxbo_oa_auto( $uid, $w ) : '' );
}

// Löschen: heute aus mxbo_j und dem Verlauf, dazu der Challenge-Punkt von heute
function mxsa_loeschen( $uid ) {
	$alt = mxsa_stand( $uid ); if ( ! $alt ) { return; }
	delete_user_meta( $uid, 'mxbo_j' ); $tag = mxbo_tag( $alt['ts'] );
	update_user_meta( $uid, 'mxbo_js', array_values( array_filter( (array) mxbo_starts( $uid ), function ( $x ) use ( $tag ) { return is_array( $x ) && mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== $tag; } ) ) );
	if ( function_exists( 'mxz_t' ) ) { global $wpdb; $wpdb->delete( mxz_t(), array( 'user_id' => (int) $uid, 'zaehler' => 'q_startaspekt', 'tag' => current_time( 'Y-m-d' ) ) ); }
}

add_action( 'wp_ajax_mxsa', function () {
	check_ajax_referer( 'mxsa', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! mxsa_ok() ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) );
	if ( 'set' === $o ) {
		$r = mxsa_setzen( $uid, sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['zt'] ?? '' ) ) );
		if ( '' !== $r['f'] ) { wp_send_json_error( $r['f'] ); } wp_send_json_success( array( 'st' => mxsa_stand( $uid ), 'ob' => $r['ob'] ) );
	}
	if ( 'del' === $o ) { mxsa_loeschen( $uid ); wp_send_json_success( array( 'st' => null ) ); }
	wp_send_json_success( array( 'st' => mxsa_stand( $uid ) ) );
} );

// Auf welchen Seiten die Karte bereitsteht (wie der Schnelleintrag: Community, App und Mentor Portal)
function mxsa_hier() {
	if ( ! mxsa_ok() || is_admin() ) { return false; }
	return ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) || ( function_exists( 'mxa_seite_hat' ) && mxa_seite_hat() );
}
function mxsa_cfg( $uid ) {
	$a12 = array(); foreach ( function_exists( 'mxha_liste' ) ? (array) mxha_liste() : array() as $a ) { $a12[] = array( (string) $a['name'], (string) ( $a['em'] ?? '' ), (string) ( $a['ha'] ?? '' ) ); }
	return array( 'n' => wp_create_nonce( 'mxsa' ), 'u' => admin_url( 'admin-ajax.php' ), 'st' => mxsa_stand( $uid ), 'a12' => $a12, 'int' => function_exists( 'mxha_int_js' ) ? mxha_int_js() : array() );
}
add_action( 'wp_footer', function () { if ( mxsa_hier() ) { echo mxsa_html( get_current_user_id() ); } }, 41 ); // phpcs:ignore WordPress.Security.EscapeOutput

function mxsa_css() {
	return '<style id="mxsa-css">'
	. '.mxsa-ov{position:fixed;inset:0;z-index:2147483005;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62);font-family:inherit}'
	. '.mxsa-k{display:flex;flex-direction:column;width:100%;max-width:560px;max-height:92vh;border-radius:22px 22px 0 0;background:#f6efe0;color:#14112b;box-shadow:0 -10px 40px rgba(0,0,0,.35);overflow:hidden}'
	. '.mxsa-h{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px 12px;border-bottom:1px solid #e6d6b3}'
	. '.mxsa-h b{display:block;font-size:18px;font-weight:800;line-height:1.2;color:#14112b}.mxsa-h small{display:block;margin-top:2px;font-size:12.5px;color:#6b5a35}'
	. '.mxsa-x.mxsa-x{flex:none;width:40px;height:40px;min-height:0;margin:0;padding:0;border-radius:50%;border:1.5px solid #d9c290;background:#fff;color:#14112b;font-size:18px;line-height:1;cursor:pointer;box-shadow:none}'
	. '.mxsa-bd{padding:12px 16px 18px;overflow:auto;-webkit-overflow-scrolling:touch}'
	. '.mxsa{color:#14112b;font-size:15px;line-height:1.4;text-align:left}.mxsa *{box-sizing:border-box}'
	. '.mxsa button{font-family:inherit;text-transform:none;letter-spacing:0;box-shadow:none}'
	. '.mxsa-st{margin:0 0 12px;padding:10px 12px;border-radius:14px;background:#fff;border:1.5px solid #e6d3a6}'
	. '.mxsa-st b{display:block;font-size:15.5px;font-weight:800;line-height:1.3;color:#14112b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxsa-st small{display:block;margin-top:2px;font-size:13px;color:#6b5a35}'
	. '.mxsa-sw{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 6px}'
	. '.mxsa-sw.mxsa-sw button{min-height:42px;margin:0;padding:0 10px;border-radius:999px;border:1.5px solid #d9c290;background:#fff;color:#3a2c08;font-size:14px;font-weight:800;cursor:pointer}'
	. '.mxsa-sw.mxsa-sw button.on{background:linear-gradient(135deg,#f6dc8c,#dcb04a);border-color:#b8902f;color:#2a1c00}'
	. '.mxsa-ish{margin:0 0 10px;font-size:13px;color:#5c5170}'
	. '.mxsa-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 8px;margin:6px 0 12px}'
	. '.mxsa-ak.mxsa-ak{display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0;min-height:0;margin:0;padding:0;border:0;background:transparent;color:#14112b;cursor:pointer}'
	. '.mxsa-ak i{display:flex;align-items:center;justify-content:center;width:58px;height:58px;border-radius:50%;border:2px solid #c9a14a;background:#faf5ea;font-style:normal;font-size:25px;line-height:1}'
	. '.mxsa-ak span{display:block;max-width:100%;font-size:13px;font-weight:800;line-height:1.2;text-align:center;overflow-wrap:anywhere;-webkit-hyphens:auto;hyphens:auto}'
	. '.mxsa-ak small{display:block;max-width:100%;margin-top:-2px;font-size:10.5px;line-height:1.2;text-align:center;color:#6b6580}'
	. '.mxsa-ak.int i{box-shadow:0 0 0 2px rgba(217,185,95,.45)}'
	. '.mxsa-ak.on i{background:linear-gradient(135deg,#f6dc8c,#dcb04a);border-color:#b8902f;box-shadow:0 0 0 4px rgba(205,191,255,.75)}'
	. '.mxsa-bb.mxsa-bb{display:flex;align-items:center;gap:12px;width:100%;min-height:0;margin:0 0 12px;padding:10px 14px;border-radius:16px;border:1.5px solid #2a2440;background:#14112b;color:#fff;text-align:left;cursor:pointer}'
	. '.mxsa-bb i{flex:none;font-style:normal;font-size:24px}.mxsa-bb b{display:block;font-size:15px;font-weight:800;color:#f3d98a}.mxsa-bb small{display:block;font-size:12.5px;color:#fff}'
	. '.mxsa-bb.mxsa-bb.on{box-shadow:0 0 0 3px #dcb04a}'
	. '.mxsa-zr{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:0 0 12px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #eadcbc}'
	. '.mxsa-zr label{font-size:14.5px;font-weight:800;color:#3a3560}'
	. '.mxsa-zr input{display:inline-block;width:auto;min-height:40px;margin:0 4px;padding:2px 8px;border:1.5px solid #d9c290;border-radius:10px;background:#fff;color:#14112b;font:inherit;font-size:16px;font-weight:800}'
	. '.mxsa-gh.mxsa-gh{min-height:40px;margin:0;padding:0 14px;border-radius:999px;border:1.5px solid #b8902f;background:#fff;color:#3a2c08;font-size:14px;font-weight:800;cursor:pointer}'
	. '.mxsa-inf.mxsa-inf{display:block;width:100%;min-height:42px;margin:0 0 8px;padding:0 12px;border-radius:12px;border:1px solid #eadcbc;background:#fff;color:#3a2c08;font-size:14px;font-weight:800;text-align:left;cursor:pointer}'
	. '.mxsa-infl{margin:0 0 12px}.mxsa-infr{padding:8px 0;border-bottom:1px solid #eadcbc}.mxsa-infr b{display:block;font-size:14px}.mxsa-infr p{margin:2px 0 0;font-size:13px;color:#4a4560}'
	. '.mxsa-del.mxsa-del{display:block;width:100%;min-height:44px;margin:4px 0 0;padding:0 12px;border-radius:999px;border:1.5px solid #c9b8b8;background:transparent;color:#9a2a2a;font-size:14px;font-weight:800;cursor:pointer}'
	. '.mxsa-del.mxsa-del[data-s="1"]{background:#9a2a2a;border-color:#9a2a2a;color:#fff}'
	. '.mxsa-ms{min-height:1.2em;margin:10px 0 0;font-size:14px;font-weight:800;color:#2e7a45}.mxsa-ms.f{color:#9a2a2a}'
	. '.mxsa button:disabled{opacity:.6;cursor:default}'
	. 'html.mxsa-lock,html.mxsa-lock body{overflow:hidden}'
	. '@media(min-width:900px){.mxsa-ov{justify-content:flex-end;align-items:stretch}.mxsa-k{max-width:520px;max-height:none;height:100%;border-radius:0;box-shadow:-10px 0 40px rgba(0,0,0,.35)}.mxsa-g{grid-template-columns:repeat(4,minmax(0,1fr))}}'
	. '</style>';
}

function mxsa_html( $uid ) {
	return mxsa_css() . '<div id="mxsa-c" hidden data-c="' . esc_attr( wp_json_encode( mxsa_cfg( $uid ) ) ) . '"></div><script>' . <<<'JS'
(function(){var R=document.getElementById("mxsa-c");if(!R||window.mxsa)return;var C={};try{C=JSON.parse(R.getAttribute("data-c")||"{}")}catch(e){}
 var ST=C.st||null,A12=C.a12||[],INT=C.int||{},INV={},intS=false,neu=false,SH=null,los=false;for(var k in INT){if(INT.hasOwnProperty(k))INV[String(INT[k][0]).toLowerCase()]=k}
 try{intS=localStorage.getItem("mxbn_int")==="1"}catch(e){}
 var IK=[["selbstmitleid","🥺"],["depress","🌧️"],["liebevoll","💗"],["fleißig","📚"],["faul","😴"],["tollpatschig","🙃"],["spielerisch","🎈"],["intellektuell","🧠"],["eitel","🪞"],["eitl","🪞"],["kritisch","🔍"],["wüt","🔥"],["ängst","😨"],["beobacht","👁️"]];
 var el=function(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e},btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var intA=function(x){return INV[String(x||"").toLowerCase()]||""},beob=function(x){return /beobachter|wahres selbst/i.test(String(x||""))};
 var ikon=function(x){x=String(x||"");if(intA(x))x=intA(x);var l=x.toLowerCase();for(var i=0;i<IK.length;i++){if(l.indexOf(IK[i][0])>-1)return IK[i][1]}return "🎭"};
 var kn=function(x){return beob(x)?"Beobachter":String(x).split(" /")[0].replace(/[\s-]*Aspekt$/,"")};
 var post=function(p,cb){var f=new FormData();f.append("action","mxsa");f.append("n",C.n);for(var q in p){if(p.hasOwnProperty(q))f.append(q,p[q])}
  fetch(C.u,{method:"POST",credentials:"same-origin",body:f}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)cb("",j.data||{});else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)}).catch(function(){cb("Keine Verbindung. Bitte noch einmal tippen.",null)})};
 var melde=function(){try{document.dispatchEvent(new CustomEvent("mx:schnell",{detail:{a:"start",st:ST}}))}catch(e){}};
 // Die Karte selbst (eingebaut oder als Fenster): Stand, 12 Aspekte mit Umschalter, Beobachter, Uhrzeit, Erklärung, Löschen
 var bau=function(host,nachher){var W=el("div","mxsa"),ms=el("p","mxsa-ms","");ms.setAttribute("aria-live","polite");host.appendChild(W);
  var meld=function(t,f){ms.textContent=t||"";ms.className="mxsa-ms"+(f?" f":"")};
  var fertig=function(t){neu=true;zeichne();meld(t);melde();if(nachher)nachher(ST)};
  var setz=function(x){if(los)return;if(ST&&ST.w===x){meld(kn(x)+" ist schon dein Start-Aspekt.");return}los=true;meld("");
   post({o:"set",w:x},function(er,d){los=false;if(er){meld(er,1);return}ST=d.st;fertig("✓ Start-Aspekt: "+kn(x)+(d.ob&&kn(d.ob)!==kn(x)&&!intA(x)?" → "+kn(d.ob):""))})};
  var zeichne=function(){W.innerHTML="";var s=el("div","mxsa-st");
   if(ST){s.appendChild(el("b","","Heute: "+ikon(ST.w)+" "+kn(ST.w)));s.appendChild(el("small","","seit "+ST.z+" Uhr · Tippe einen anderen Aspekt an, um ihn zu tauschen."))}
   else{s.appendChild(el("b","","Noch nicht festgelegt"));s.appendChild(el("small","","Mit welchem Aspekt bist du in den Tag gestartet? Ein Tipp genügt."))}
   W.appendChild(s);
   var AF=null;if(window.mxaf)AF=window.mxaf.bau(W,{pick:function(x){setz(x)},root:W}); // seit 1.1016.0: Aspekt per Gefühl finden (modules/154-aspekt-finden.php)
   if(Object.keys(INT).length){var sw=el("div","mxsa-sw");[[0,"🎭 Aspekt"],[1,"✦ Integrierte Seite"]].forEach(function(q){var b=btn(!!q[0]===intS?"on":"",q[1]);b.onclick=function(){if(!!q[0]===intS)return;intS=!!q[0];try{localStorage.setItem("mxbn_int",intS?"1":"0")}catch(z){}var m=ms.textContent,f=/ f$/.test(ms.className);zeichne();meld(m,f)};sw.appendChild(b)});
    W.appendChild(sw);W.appendChild(el("p","mxsa-ish",intS?"Derselbe Aspekt, erkannt und bewusst am Steuer. Er zählt beim Aspekt mit.":"Die Seite, die unbewusst steuert und eine Angst tarnt."))}
   var g=el("div","mxsa-g");A12.forEach(function(a){var x=intS&&INT[a[0]]?INT[a[0]][0]:a[0],b=btn("mxsa-ak"+(x!==a[0]?" int":"")+(ST&&ST.w===x?" on":""),"");b.appendChild(el("i","",ikon(a[0])));b.appendChild(el("span","",kn(x)));
    if(INT[a[0]])b.appendChild(el("small","",x!==a[0]?"aus: "+kn(a[0]):"integriert: "+INT[a[0]][0]));if(x!==a[0])b.title=x+": "+INT[a[0]][1];b.onclick=function(){setz(x)};g.appendChild(b)});W.appendChild(g);
   var bb=btn("mxsa-bb"+(ST&&beob(ST.w)?" on":""),""),bt=el("span","");bb.appendChild(el("i","","👁️"));bt.appendChild(el("b","","Beobachter"));bt.appendChild(el("small","","Kein Aspekt: du schaust von oben zu."));bb.appendChild(bt);bb.onclick=function(){setz("Beobachter (Hauptaspekt)")};W.appendChild(bb);
   if(ST){var zr=el("div","mxsa-zr"),zl=el("label","","Start um"),zi=el("input","");zi.type="time";zi.value=ST.z||"";zi.setAttribute("aria-label","Uhrzeit des Start-Aspekts");zl.appendChild(zi);zl.appendChild(document.createTextNode(" Uhr"));
    var zb=btn("mxsa-gh","Uhrzeit speichern");zb.onclick=function(){if(los||!zi.value)return;if(zi.value===ST.z){meld("Die Uhrzeit ist schon "+ST.z+" Uhr.");return}los=true;zb.disabled=true;var zv=zi.value;
     post({o:"set",w:ST.w,zt:zv},function(er,d){los=false;zb.disabled=false;if(er){meld(er,1);return}ST=d.st;fertig("✓ Start um "+zv+" Uhr")})};zr.appendChild(zl);zr.appendChild(zb);W.appendChild(zr)}
   var ib=btn("mxsa-inf","ℹ️ Welcher Aspekt verhält sich wie?"),il=el("div","mxsa-infl");il.hidden=true;
   A12.forEach(function(a){var r=el("div","mxsa-infr");r.appendChild(el("b","",ikon(a[0])+" "+a[0]));if(a[1])r.appendChild(el("p","","Gefühle: "+a[1]));if(a[2])r.appendChild(el("p","","Verhalten: "+a[2]));if(INT[a[0]])r.appendChild(el("p","","✦ Integrierte Seite: "+INT[a[0]][0]+". "+INT[a[0]][1]));il.appendChild(r)});
   ib.onclick=function(){il.hidden=!il.hidden};W.appendChild(ib);W.appendChild(il);
   if(ST){var lo=btn("mxsa-del","🗑️ Start-Aspekt löschen");lo.onclick=function(){if(los)return;if(lo.getAttribute("data-s")!=="1"){lo.setAttribute("data-s","1");lo.textContent="Wirklich löschen? Noch einmal tippen.";return}los=true;lo.disabled=true;
    post({o:"del"},function(er){los=false;lo.disabled=false;if(er){meld(er,1);return}ST=null;fertig("✓ Start-Aspekt gelöscht")})};W.appendChild(lo)}
   W.appendChild(ms)};
  zeichne();post({o:"get"},function(er,d){if(er||!d||los)return;var a=JSON.stringify(ST||null),b=JSON.stringify(d.st||null);if(a!==b){ST=d.st||null;zeichne()}}); // frischer Stand (z. B. nach einem Tipp in „Was ist gerade?“)
  return {neu:function(){zeichne()}}};
 var esc=function(e){if(e.key==="Escape")zu()};
 var zu=function(){if(!SH)return;if(SH.parentNode)SH.parentNode.removeChild(SH);SH=null;document.documentElement.classList.remove("mxsa-lock");document.removeEventListener("keydown",esc);if(neu&&!window.mxsaLive)location.reload()};
 var auf=function(){if(SH)return;neu=false;if(location.hash==="#mxsa"){try{history.replaceState(null,"",location.pathname+location.search)}catch(e){}}
  SH=el("div","mxsa-ov");var c=el("div","mxsa-k"),h=el("div","mxsa-h"),t=el("div",""),x=btn("mxsa-x","✕"),bd=el("div","mxsa-bd");c.setAttribute("role","dialog");c.setAttribute("aria-modal","true");c.setAttribute("aria-label","Start-Aspekt");
  t.appendChild(el("b","","🌅 Start-Aspekt"));t.appendChild(el("small","","Hier trägst du ihn ein, änderst und löschst ihn."));x.setAttribute("aria-label","Schließen");h.appendChild(t);h.appendChild(x);c.appendChild(h);c.appendChild(bd);SH.appendChild(c);
  document.body.appendChild(SH);document.documentElement.classList.add("mxsa-lock");bau(bd,null);x.onclick=zu;SH.addEventListener("click",function(e){if(e.target===SH)zu()});document.addEventListener("keydown",esc)};
 document.addEventListener("click",function(e){var a=e.target&&e.target.closest?e.target.closest('a[href$="#mxsa"],[data-mxsa]'):null;if(!a)return;e.preventDefault();e.stopPropagation();auf()},true);
 document.addEventListener("mx:schnell",function(e){var d=e.detail||{};if(d.a==="start"&&d.hasOwnProperty("st"))ST=d.st});
 window.mxsa={auf:auf,bau:bau,stand:function(){return ST}};
 if(location.hash==="#mxsa")setTimeout(auf,300);
})();
JS
	. '</script>';
}
