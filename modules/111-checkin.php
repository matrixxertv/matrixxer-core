<?php
/**
 * Matrixxer Core: Check-in direkt in „Dein Tag“ und Karten statt Extra-Seiten (Funktionen mxci_, Oberfläche mxci-). Test, zuerst nur Administratoren.
 *
 * 1. Der Check-in: Oben in „Dein Tag“ stehen drei Reiter (Morgen, Tag, Abend). Jeder Punkt ist eine Zeile mit Haken: antippen klappt ihn an Ort und
 *    Stelle auf, eintragen, fertig. Es wird sofort gespeichert, an der Stelle, wo es hingehört (Nachtlabor, Logbuch, Beobachter). Offene Punkte
 *    sind markiert, die Reiter zählen mit. Der Reiter passt sich der Tageszeit an. Die Bausteine kommen aus modules/105-morgenrunde.php (Morgen)
 *    und modules/109-jetzt-abend.php (Tag und Abend); dieses Modul liefert nur den Rahmen und die Zeilen (window.mxci).
 * 2. Karten statt Seiten: Unterseiten in Logbuch, Nachtlabor,
 *    Beobachter und Dein Tag (Essen und Supplemente, Auswertung, Einstellungen, Wissen …) öffnen als Karte über der aktuellen Seite.
 *    Mein Tag selbst öffnet seit 1.1023.0 als feste Seite (?ansicht=durchlauf), nicht mehr als Karte.
 *    Technik: die schlanke Seite (?dlf=1, modules/99-durchlauf.php) in einem Fenster. Karten dürfen übereinander liegen.
 *
 * Für alle freigegeben. Wieder nur für Admins: Option mxci_alle auf 0 setzen (Morgen-Runde und Tag/Abend brauchen mxmr_alle und mxjz_alle).
 */
defined( 'ABSPATH' ) || exit;

function mxci_ok() {
	return is_user_logged_in() && function_exists( 'mxmr_ok' ) && function_exists( 'mxjz_ok' ) && function_exists( 'mxmr_cfg' ) && function_exists( 'mxjz_cfg' ) && mxmr_ok() && mxjz_ok()
		&& ( current_user_can( 'manage_options' ) || '0' !== (string) get_option( 'mxci_alle', '1' ) );
}
// Der Check-in steht nur in „Dein Tag“ (dort ersetzt er die beiden Streifen der Morgen- und Abend-Runde)
function mxci_aktiv() { return mxci_ok() && function_exists( 'mxdd_aktiv' ) && mxdd_aktiv(); }
function mxci_jetzt() { $h = function_exists( 'mxnl_stunde' ) ? (int) mxnl_stunde() : (int) current_time( 'G' ); return $h < 11 ? 'm' : ( $h < 17 ? 't' : 'a' ); }
// Knöpfe und Links dieser Ansicht (für den Hover-Schutz, modules/110-hover-schutz.php)
function mxci_klicks() { return array( 'mxci-p', 'mxci-ed', 'mxci-rk', 'mxci-ovx', 'mxci-fb', 'mxci-sm1', 'mxci-wsp', 'mxci-ch', 'mxci-ddk', 'mxci-ddo' ); }

function mxci_html( $uid ) {
	return mxci_css() . '<div class="mxci mxci1" id="mxci" data-bt="' . esc_attr( wp_json_encode( mxci_bt_cfg() ) ) . '" data-wo="' . esc_attr( wp_json_encode( ! empty( mxci_zeilen( $uid )['wo'] ) ? mxci_wo_cfg( $uid ) : new \stdClass() ) ) . '" data-hn="' . esc_attr( wp_json_encode( array( 'k' => mxci_hn( $uid ), 'n' => wp_create_nonce( 'mxci' ), 'u' => admin_url( 'admin-ajax.php' ) ) ) ) . '"><div class="mxci-kopf mxci1-k"><b>Mein Check-in</b><em id="mxci1-n"></em></div><div class="mxci-pn" id="mxci-e"></div></div>' . mxci_js() . mxci_ov_assets();
}
// Smiley-Reihen „Wie geht es dem Körper?“ und „Wie ist die Beziehung?“ unter Stimmung und Energie (nur, wenn der Baustein im Logbuch eingeschaltet ist).
// Gespeichert wird in denselben Feldern des Logbuchs wie bisher (ko_gesamt, be_stim je Tageszeit).
function mxci_bt_felder() { return array( 'ko' => array( 'koerper', 'ko_gesamt', 'Körper' ), 'be' => array( 'beziehung', 'be_stim', 'Beziehung' ) ); }
function mxci_bt_werte() {
	$o = array(); if ( ! function_exists( 'mxln_tag' ) || ! function_exists( 'mxtb_eintraege' ) ) { return (object) $o; }
	$f = (array) ( mxtb_eintraege()[ mxln_tag() ]['f'] ?? array() );
	foreach ( mxci_bt_felder() as $x ) { foreach ( array( 'morgen', 'mittag', 'abend' ) as $sl ) { $v = (int) ( $f[ $x[1] . '_' . $sl ] ?? 0 ); if ( $v > 0 ) { $o[ $x[1] . '_' . $sl ] = $v; } }
		if ( ! array_filter( array_keys( $o ), function ( $k ) use ( $x ) { return 0 === strpos( $k, $x[1] . '_' ); } ) && (int) ( is_scalar( $f[ $x[1] ] ?? 0 ) ? ( $f[ $x[1] ] ?? 0 ) : 0 ) > 0 && function_exists( 'mxln_slots' ) ) { $o[ $x[1] . '_' . array_key_first( mxln_slots() ) ] = (int) $f[ $x[1] ]; } }
	return (object) $o;
}
// Zyklus-Fragen (Beschwerden, Stimmung im Hintergrund, Lust, Harmonie): dieselben Felder wie in der Logbuch-Karte „Zyklus“, nur wenn der Baustein eingeschaltet ist
function mxci_zy_felder() {
	$o = array(); if ( ! function_exists( 'mxln_bt_def' ) ) { return $o; } $def = mxln_bt_def(); if ( ! isset( $def['zyklus'] ) ) { return $o; }
	foreach ( $def['zyklus']['f'] as $fl ) { if ( in_array( $fl['t'], array( 'chips', 'wahl', 'skala' ), true ) && empty( $fl['s'] ) ) { $e = array( 'k' => $fl['k'], 't' => $fl['t'], 'l' => $fl['l'], 'o' => $fl['o'] ); if ( ! empty( $fl['g'] ) ) { $e['g'] = $fl['g']; } if ( ! empty( $fl['art'] ) ) { $e['art'] = $fl['art']; } $o[] = $e; } }
	return $o;
}
function mxci_zy_werte() {
	$o = array(); if ( ! function_exists( 'mxln_tag' ) || ! function_exists( 'mxtb_eintraege' ) ) { return (object) $o; }
	$f = (array) ( mxtb_eintraege()[ mxln_tag() ]['f'] ?? array() );
	foreach ( mxci_zy_felder() as $x ) { if ( isset( $f[ $x['k'] ] ) && '' !== $f[ $x['k'] ] && array() !== $f[ $x['k'] ] ) { $o[ $x['k'] ] = $f[ $x['k'] ]; } }
	return (object) $o;
}
function mxci_bt_cfg() {
	$k = array();
	if ( function_exists( 'mxln_bt_def' ) ) {
		$def = mxln_bt_def();
		foreach ( mxci_bt_felder() as $n => $x ) { if ( isset( $def[ $x[0] ] ) ) { foreach ( $def[ $x[0] ]['f'] as $fl ) { if ( $fl['k'] === $x[1] ) { $k[ $n ] = array( $x[1], $x[2] ); } } } }
	}
	return array( 'n' => wp_create_nonce( 'mxci' ), 'u' => admin_url( 'admin-ajax.php' ), 'k' => (object) $k, 'w' => mxci_bt_werte(), 'z' => mxci_zy_felder(), 'zw' => mxci_zy_werte() );
}
// 52-Wochen-Programm im Check-in: Eintrag zur aktuellen Woche je Tageszeit, oder „Später“ (morgens und mittags: gilt als abgehakt und geht zur nächsten Tageszeit)
function mxci_wo_sp( $uid ) { $m = get_user_meta( $uid, 'mxci_wsp', true ); $h = function_exists( 'mxco_heute' ) ? mxco_heute( $uid ) : current_time( 'Y-m-d' ); return ( is_array( $m ) && ( $m['d'] ?? '' ) === $h ) ? $m : array( 'd' => $h ); }
function mxci_wo_cfg( $uid ) {
	if ( ! function_exists( 'mxln_woche' ) ) { return (object) array(); } $w = mxln_woche( $uid ); if ( ! is_array( $w ) || empty( $w['w'] ) ) { return (object) array(); } // wer das 52-Wochen-Programm noch nicht gestartet hat, bekommt hier ein leeres Objekt zurück $sp = mxci_wo_sp( $uid );
	return $w + array( 'm' => (int) ( $sp['m'] ?? 0 ), 't' => (int) ( $sp['t'] ?? 0 ) );
}
add_action( 'wp_ajax_mxci_wo', function () {
	check_ajax_referer( 'mxci', 'n' ); $uid = get_current_user_id();
	if ( ! mxci_ok() || ! function_exists( 'mxln_woche_save' ) ) { wp_send_json_error( 'Das ist gerade nicht verfügbar.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) );
	if ( 'save' === $o ) { $f = mxln_woche_save( $uid ); if ( '' !== $f ) { wp_send_json_error( $f ); } }
	elseif ( 'sp' === $o ) {
		$g = sanitize_key( wp_unslash( $_POST['g'] ?? '' ) ); if ( ! in_array( $g, array( 'm', 't' ), true ) ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
		$sp = mxci_wo_sp( $uid ); if ( empty( $_POST['v'] ) ) { unset( $sp[ $g ] ); } else { $sp[ $g ] = 1; } update_user_meta( $uid, 'mxci_wsp', $sp );
	} else { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	wp_send_json_success( array( 'wo' => mxci_wo_cfg( $uid ) ) );
} );
// „Heute nicht“ je Zeile des Check-ins: gilt nur für heute, die Zeile zählt dann als erledigt (user_meta mxci_hn: Tag und Schlüssel)
function mxci_hn( $uid ) { $m = get_user_meta( $uid, 'mxci_hn', true ); return is_array( $m ) && ( $m['d'] ?? '' ) === current_time( 'Y-m-d' ) ? array_values( array_filter( array_map( 'strval', (array) ( $m['k'] ?? array() ) ) ) ) : array(); }
// Dieselbe Liste mit den festen Namen der Zeilen (52 Wochen und Stimmung heißen auf der Seite je Tageszeit anders)
function mxci_hn_norm( $uid ) { $o = array(); foreach ( mxci_hn( $uid ) as $k ) { $o[] = 0 === strpos( $k, 'wo' ) ? 'wo' : ( 'st' === $k ? 'stimmung' : ( 'intention_t' === $k ? 'intention' : $k ) ); } return array_values( array_unique( $o ) ); }
add_action( 'wp_ajax_mxci_hn', function () {
	check_ajax_referer( 'mxci', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! mxci_ok() ) { wp_send_json_error( 'Das ist gerade nicht verfügbar.' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); if ( '' === $k || strlen( $k ) > 24 ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	$l = array_values( array_diff( mxci_hn( $uid ), array( $k ) ) ); if ( ! empty( $_POST['v'] ) ) { $l[] = $k; }
	update_user_meta( $uid, 'mxci_hn', array( 'd' => current_time( 'Y-m-d' ), 'k' => array_slice( $l, 0, 40 ) ) );
	wp_send_json_success( array( 'k' => $l ) );
} );
add_action( 'wp_ajax_mxci_bt', function () {
	check_ajax_referer( 'mxci', 'n' );
	if ( ! mxci_ok() || ! function_exists( 'mxln_bt_save' ) ) { wp_send_json_error( 'Das ist gerade nicht verfügbar.' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); $erlaubt = array(); foreach ( mxci_bt_felder() as $x ) { $erlaubt[] = $x[1]; } foreach ( mxci_zy_felder() as $x ) { $erlaubt[] = $x['k']; }
	if ( ! in_array( $k, $erlaubt, true ) ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	$f = mxln_bt_save( mxln_tag() ); if ( '' !== (string) $f ) { wp_send_json_error( (string) $f ); }
	wp_send_json_success( array( 'w' => mxci_bt_werte(), 'zw' => mxci_zy_werte() ) );
} );
// Vor den Streifen der Morgen- und Abend-Runde (die geben dann nur noch ihre Daten und Bausteine her)
add_filter( 'mxdd_oben', function ( $h, $uid = 0 ) { return mxci_aktiv() && $uid ? $h . mxci_html( (int) $uid ) : $h; }, 5, 2 );

// In der schlanken Ansicht (Karte): Zurück-Knöpfe weg, und jede Änderung der Seite darunter melden, damit sie sich beim Schließen auffrischt
add_action( 'wp_head', function () {
	if ( ! function_exists( 'mxdl_schlank' ) || ! mxdl_schlank() || ! mxci_ok() ) { return; }
	echo <<<'HTML'
<style>.mxln-zur,.mxci-zur{display:none!important}</style>
<script>(function(){if(window.parent===window||window.mxciMeld)return;window.mxciMeld=1;var m=function(){try{window.parent.postMessage({mxci:"dirty"},location.origin)}catch(e){}};
 if(window.fetch){var f=window.fetch;window.fetch=function(a,o){var p=f.apply(this,arguments);try{if(o&&o.method&&String(o.method).toUpperCase()==="POST"){p.then(m,function(){})}}catch(e){}return p}}
 if(window.XMLHttpRequest){var s=XMLHttpRequest.prototype.send,op=XMLHttpRequest.prototype.open;XMLHttpRequest.prototype.open=function(t){this.mxciP=String(t).toUpperCase()==="POST";return op.apply(this,arguments)};XMLHttpRequest.prototype.send=function(){if(this.mxciP)this.addEventListener("loadend",m);return s.apply(this,arguments)}}})();</script>
HTML;
}, 98 );

// ---------------------------------------------------------------------------
// Karten über der Seite
// ---------------------------------------------------------------------------
// Kein „nur einmal“ hier: andere Module (Heute für dich) rufen das früher auf und setzen die Ausgabe an eine andere Stelle. Das Skript schützt sich selbst (window.mxciKarte).
function mxci_ov_assets() {
	if ( wp_doing_ajax() || ! mxci_ok() ) { return ''; }
	$cfg = wp_json_encode( array( 's' => function_exists( 'mxdl_url' ) ? mxdl_url() : '' ) );
	return mxci_css_ov() . '<script>window.mxciCfg=' . $cfg . ';' . mxci_js_ov() . '</script>';
}
function mxci_css_ov() {
	$css = <<<'CSS'
html.mxci-lock,html.mxci-lock body{overflow:hidden!important}html.mxci-lock{overscroll-behavior:none}
.mxci-ov{position:fixed;inset:0;z-index:2147483001;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62)}.mxci-ov *{box-sizing:border-box}
.mxci-ovs{display:flex;flex-direction:column;width:100%;max-width:900px;height:94%;background:#f5f3fb;border-radius:22px 22px 0 0;overflow:hidden;animation:mxcis .22s ease-out}
@media(min-width:700px){.mxci-ov{align-items:center}.mxci-ovs{height:min(92vh,900px);border-radius:22px;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxci-ovk{display:grid;grid-template-columns:minmax(0,1fr) 44px;align-items:center;gap:8px;padding:10px 12px 8px 18px;border-bottom:1px solid #e0d9f7;background:#fff}.mxci-ovk b{font-size:17px;font-weight:800;line-height:1.25;color:#2a1670;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxci-ov .mxci-ovx{width:44px;height:44px;margin:0;padding:0;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font:inherit;font-size:18px;font-weight:700;line-height:1;cursor:pointer;box-shadow:none;text-transform:none}
.mxci-ovt small{display:block;font-size:12.5px;font-weight:400;line-height:1.2;color:#6a6585}.mxci-ovt b{display:block;font-size:22px;font-weight:900;line-height:1.15;color:#2a1670}
.mxci-ovf{flex:1;min-height:0;width:100%;border:0;background:#f5f3fb}
@keyframes mxcis{from{transform:translateY(24px);opacity:.4}to{transform:none;opacity:1}}
CSS;
	return '<style>' . ( function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, mxci_klicks() ) : $css ) . '</style>';
}
function mxci_js_ov() {
	return <<<'JS'
(function(){
 if(window.mxciKarte)return;
 var C=window.mxciCfg||{},ST=[],oben=window.parent===window;
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var nm=function(u){var x=document.createElement("a");x.href=u;return x.href.split("#")[0]};
 var qp=function(s,k){var m=new RegExp("[?&]"+k+"=([^&#]*)").exec(s||"");return m?decodeURIComponent(m[1]):""};
 var slim=function(u){u=u.split("#")[0];return /[?&]dlf=/.test(u)?u:u+(u.indexOf("?")>-1?"&":"?")+"dlf=1"};
 var key=function(e){if(e.key==="Escape"&&ST.length)zu(ST[ST.length-1])};
 var zu=function(o){var i=ST.indexOf(o);if(i<0)return;ST.splice(i,1);if(o.ov.parentNode)o.ov.parentNode.removeChild(o.ov);
  if(!ST.length){document.documentElement.classList.remove("mxci-lock");document.removeEventListener("keydown",key)}
  if(o.dirty){var d=ST[ST.length-1];if(d){d.dirty=1;try{d.fr.contentWindow.location.reload()}catch(e){}}else location.reload()}};
 var auf=function(u,t){
  if(!oben){try{window.parent.postMessage({mxci:"karte",u:u,t:t||""},location.origin)}catch(e){location.href=u}return}
  var ov=el("div","mxci-ov"),sh=el("div","mxci-ovs"),k=el("div","mxci-ovk"),x=el("button","mxci-ovx","✕"),fr=document.createElement("iframe"),o={ov:ov,fr:fr,dirty:0};
  x.type="button";x.setAttribute("aria-label","Schließen");ov.setAttribute("role","dialog");ov.setAttribute("aria-modal","true");ov.setAttribute("aria-label",t||"");
  if(t==="Mein Tag"){var tb=el("div","mxci-ovt");tb.appendChild(el("small","",t));tb.appendChild(el("b","","Check In"));k.appendChild(tb)}else k.appendChild(el("b","",t||""));k.appendChild(x);fr.className="mxci-ovf";fr.title=t||"";fr.src=slim(u);sh.appendChild(k);sh.appendChild(fr);ov.appendChild(sh);
  if(!ST.length){document.documentElement.classList.add("mxci-lock");document.addEventListener("keydown",key)}
  document.body.appendChild(ov);ST.push(o);x.onclick=function(){zu(o)};ov.addEventListener("touchmove",function(e){if(e.target!==fr&&e.cancelable)e.preventDefault()},{passive:false});ov.addEventListener("click",function(e){if(e.target===ov)zu(o)})};
 window.mxciKarte=auf;
 if(oben)window.addEventListener("message",function(e){if(e.origin!==location.origin||!e.data||!e.data.mxci)return;var d=e.data;
  if(d.mxci==="karte"&&d.u)auf(d.u,d.t);else if(d.mxci==="dirty"&&ST.length)ST[ST.length-1].dirty=1;else if(d.mxci==="zu"&&ST.length)zu(ST[ST.length-1])});
 // Welche Links öffnen als Karte: „Aufgaben heute“ (von außen) und Unterseiten innerhalb der neuen Ansichten
 var titel=function(a){if(C.s&&nm(a.href)===nm(C.s))return "Mein Tag";var t=a.getAttribute("data-ti")||"",b=a.querySelector?a.querySelector("b"):null;if(!t&&b)t=b.textContent;if(!t)t=(a.getAttribute("aria-label")||a.textContent||"").replace(/\s+/g," ").trim();t=t.replace(/\s*[›»>]+\s*$/,"").replace(/^[^A-Za-zÄÖÜäöü0-9]+/,"");return t.slice(0,48)};
 var karte=function(a){var h=a.href;if(!h||h.indexOf(location.origin)!==0||a.hasAttribute("data-nokarte")||(a.target&&a.target!=="_self"))return false;
  if(a.closest&&a.closest(".mxln-zur,.mxci-zur"))return false;
  if(C.s&&nm(h)===nm(C.s))return false; // seit 1.1023.0: Mein Tag ist eine feste Seite, der Link öffnet sie normal
  if(!(a.closest&&a.closest(".mxln,.mxnn,.mxbn,.mxci,.mxdd")))return false;
  var ta=qp(h,"ansicht"),ca=qp(location.search,"ansicht");if(!ta)return false;
  return ta!==ca||!!(qp(h,"p")||qp(h,"v")||qp(h,"alt")||qp(h,"tab")||qp(h,"n"))};
 document.addEventListener("click",function(e){if(e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
  var a=e.target.closest?e.target.closest("a[href]"):null;if(!a||!karte(a))return;e.preventDefault();e.stopPropagation();auf(a.href,titel(a))},true);
})();
JS;
}

// ---------------------------------------------------------------------------
// Der Check-in: Rahmen, Reiter und Zeilen (die Bausteine füllen sie)
// ---------------------------------------------------------------------------
function mxci_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$css = <<<'CSS'
.mxci{margin:0 0 10px;padding:0;border:0;background:transparent;color:#14112b;font-size:16px;line-height:1.4}.mxci *{box-sizing:border-box}.mxci [hidden]{display:none!important}
.mxci-kopf b{display:block;font-size:17px;font-weight:800;line-height:1.25;color:#2a1670}.mxci-kopf small{display:block;margin-top:2px;font-size:13px;color:#6a6585}
.mxci .mxmr-opt,.mxci-pn .mxmr-opt{font-size:clamp(13px,3.7vw,15px)!important;padding:6px 4px!important;overflow-wrap:normal!important;word-break:normal!important}.mxci1{margin-bottom:20px}.mxci1-k{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:8px}.mxci1-k em{font-style:normal;font-size:13px;font-weight:800;color:#a8651e}

.mxci .mxci-p{display:inline-flex;flex-direction:row;align-items:center;justify-content:center;gap:6px;flex:0 0 auto;min-height:38px;margin:0;padding:4px 14px;border:2px solid #cdbfff;border-radius:99px;background:#fff;color:#14112b;font:inherit;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}
.mxci-p b{font-size:14px;font-weight:800;line-height:1.2}.mxci-p em{min-height:0;font-style:normal;font-size:12px;font-weight:800;line-height:1.2;color:#a8651e}
.mxci .mxci-p.on{background:#2a1670;border-color:#2a1670;color:#fff}.mxci-p.on em{color:#f3d27a}.mxci-p.voll em{color:#1a9a4a}.mxci-p.on.voll em{color:#7fe0a0}
.mxci-pn{display:grid;grid-template-columns:minmax(0,1fr);gap:6px}
@media(min-width:900px){.mxci-pn{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}.mxci-pn .mxci-r.auf,.mxci-pn .mxci-ed{grid-column:1/-1}}
.mxci-r{margin:0;border:1.5px solid #e3ddf7;border-radius:14px;background:#fff;overflow:hidden}.mxci-r.auf{border-color:#7c4dff;box-shadow:0 2px 12px rgba(75,47,208,.12)}.mxci-r.ok{background:#f3fbf5;border-color:#bfe5cb}.mxci-r.halb{border-color:#bfe5cb}.mxci-r.halb>.mxci-rk{background:linear-gradient(90deg,#e9f7ee 0,#e9f7ee 50%,transparent 50%)!important}.mxci-r.halb .mxci-ri{background:#e3f5e9;color:#1a9a4a;font-size:18px}.mxci-r.halb .mxci-rt small{color:#2d7a47}.mxci .mxci-hnb,.mxci .mxci-hnb:hover,.mxci .mxci-hnb:focus{display:block;width:100%;min-height:40px;margin:8px 0 0;padding:0 14px;border:1.5px solid #d8d2ee;border-radius:999px;background:#fff;color:#5d5878;font:inherit;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxci .mxci-hnl,.mxci .mxci-hnl:hover,.mxci .mxci-hnl:focus{display:block;width:auto;min-height:0;margin:-2px 12px 8px auto;padding:3px 10px;border:1px solid #d8d2ee;border-radius:999px;background:#fff;color:#5d5878;font:inherit;font-size:12px;font-weight:700;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxci .mxci-hnl[hidden]{display:none}
.mxci-zr{display:flex;gap:8px;align-items:stretch;margin:8px 0 0}.mxci .mxci-zr>button{flex:1 1 0;width:auto!important;min-width:0;margin:0!important;padding:0 8px!important;white-space:nowrap;font-size:14px!important;min-height:44px}
.mxci-r.ok.auf{border-color:#7c4dff}
.mxci .mxci-rk{display:grid;grid-template-columns:30px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:46px;margin:0;padding:6px 10px;border:0;border-radius:0;background:transparent;color:#14112b;font:inherit;text-align:left;text-decoration:none;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}
.mxci-ri{display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#ece5ff;font-style:normal;font-size:16px;font-weight:800;line-height:1;color:#4b2fd0}.mxci-r.ok .mxci-ri{background:#1a9a4a;color:#fff;font-size:15px}
.mxci-rt{min-width:0}.mxci-rt b{display:block;font-size:15.5px;font-weight:800;line-height:1.25;color:#14112b}.mxci-rt small{display:block;margin-top:0;font-size:12.5px;line-height:1.3;color:#6a6585;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxci-r.ok .mxci-rt small{color:#2d7a47}.mxci-rc.kn{font-size:13px;font-weight:800;padding:7px 13px;border-radius:999px;background:#7c4dff;color:#fff;white-space:nowrap}.mxci-r.auf .mxci-rc.kn{transform:none}.mxci-rc{font-style:normal;font-size:22px;line-height:1;color:#9a8fcf;transition:transform .2s}.mxci-r.auf .mxci-rc{transform:rotate(90deg);color:#7c4dff}.mxci-r.auf{overflow:visible}.mxci-r.auf .mxci-rk{border-radius:14px 14px 0 0}.mxmr-sh textarea,.mxmr-sh input{-webkit-transform:none;transform:none;-webkit-appearance:none;appearance:none}
.mxci-rc.pl{color:#2d7a47;font-size:26px;font-weight:700}.mxci-r.auf .mxci-rc.pl{transform:none}
.mxci .mxci-ed{display:flex;align-items:center;gap:8px;width:100%;min-height:42px;margin:0;padding:6px 12px;border:1.5px dashed #bfe5cb;border-radius:14px;background:#f3fbf5;color:#2d7a47;font:inherit;font-size:14.5px;font-weight:800;text-align:left;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxci-ed i{margin-left:auto;font-style:normal;font-size:20px;line-height:1;transition:transform .2s}.mxci-ed.on i{transform:rotate(90deg)}
.mxci-bl{margin:14px 0 6px;font-size:15px;font-weight:700;color:#6a6585}.mxci-sm{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}
.mxci .mxci-sm1{min-height:50px;padding:0;border:1.5px solid #e3ddf7;border-radius:14px;background:#fff;font-size:26px;line-height:1;cursor:pointer}.mxci .mxci-sm1.on{background:#7c4dff;border-color:#7c4dff;box-shadow:0 0 0 2px rgba(124,77,255,.25)}.mxci .mxci-sm1:disabled{opacity:.6}
.mxci-chs{display:flex;flex-wrap:wrap;gap:6px}.mxci .mxci-ch{min-height:38px;margin:0;padding:4px 14px;border:2px solid #cdbfff;border-radius:99px;background:#fff;color:#14112b;font:inherit;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxci .mxci-ch.on{background:#2a1670;border-color:#2a1670;color:#fff}.mxci-fh{display:block;margin:-2px 0 6px;font-size:12.5px;color:#6a6585}.mxci-ei{display:flex;flex-direction:column;gap:8px;margin-top:8px}.mxci .mxci-ei .mxci-ch{width:100%;flex:none}.mxci .mxci-ei input{display:block;flex:none;width:100%;min-width:0;min-height:46px;box-sizing:border-box;padding:9px 12px;border:1.5px solid #cdbfff;border-radius:12px;font:inherit;font-size:15px}
.mxci-dd{display:block;margin:0 0 4px}.mxci .mxci-ddk{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:46px;margin:0;padding:6px 14px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:15px;font-weight:700;text-align:left;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxci-ddk i{font-style:normal;font-size:22px;line-height:1;color:#9a8fcf;transition:transform .2s}.mxci-ddk.auf i{transform:rotate(90deg)}
.mxci-ddl{max-height:260px;overflow:auto;margin:6px 0 0;border:1.5px solid #e3ddf7;border-radius:14px;background:#fff}.mxci .mxci-ddo{display:flex;align-items:center;gap:10px;width:100%;min-height:44px;margin:0;padding:6px 14px;border:0;border-bottom:1px solid #efeafc;border-radius:0;background:transparent;color:#14112b;font:inherit;font-size:15px;text-align:left;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxci-ddo:last-child{border-bottom:0}
.mxci .mxci-ddg{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:44px;margin:0;padding:6px 14px;border:0;border-bottom:1px solid #e3ddf7;border-radius:0;background:#f4f0ff;color:#2a1670;font:inherit;font-size:15px;font-weight:800;text-align:left;cursor:pointer}
.mxci-ddg i{font-style:normal;font-size:14px;color:#9a8fcf}.mxci-ddb{border-bottom:1px solid #e3ddf7}.mxci-ddb .mxci-ddo{padding-left:22px}.mxci-ddo i{display:inline-flex;align-items:center;justify-content:center;flex:0 0 22px;width:22px;height:22px;border:1.5px solid #cdbfff;border-radius:7px;font-style:normal;font-size:14px;font-weight:800;color:#fff}.mxci-ddo.on i{background:#2a1670;border-color:#2a1670}.mxci-ddo.on{font-weight:800}
.mxci-dda{margin-top:8px}.mxci .mxci-sel{display:block;width:100%;min-height:46px;margin:0;padding:6px 12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:15px;font-weight:700}
.mxci-rb{padding:4px 14px 14px;border-top:1px solid #efeafc}
.mxci .mxci-fb{display:block;width:100%;min-height:48px;margin:14px 0 0;padding:0 14px;border:0;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font:inherit;font-size:15.5px;font-weight:800;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxmr-inl .mxmr-ta{min-height:110px}
.mxci-wta{display:block;width:100%;min-height:96px;margin:6px 0 0;padding:10px 12px;border:1.5px solid #cdbfff;border-radius:14px;background:#fff;font:inherit;font-size:16px;color:#14112b;resize:vertical}.mxci-wcb{display:block;margin:8px 0 0;font-size:14.5px}.mxci-wbar{display:flex;gap:8px;margin-top:10px}
html body .mxci-r[data-k="jetzt"] .mxci-rt small{white-space:normal!important;overflow:visible!important}
.mxci-wau{margin:6px 0 0;font-size:14.5px;line-height:1.45;color:#2a2640}.mxci-wau b{font-weight:800;color:#6e5212}
.mxci-wmd{margin:8px 0 4px}.mxci-wmd>summary{display:inline-block;cursor:pointer;font-size:14px;font-weight:800;color:#8a6a1c;text-decoration:underline;list-style:none}.mxci-wmd>summary::-webkit-details-marker{display:none}.mxci-wmd>summary::after{content:" ▾"}.mxci-wmd[open]>summary::after{content:" ▴"}.mxci-wmd p{margin:8px 0 0;font-size:14px;line-height:1.5;color:#3b3660}
html body .mxci-r[data-k^="wo"] .mxci-rc.kn{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;border:1px solid #b8902f!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;opacity:1!important}
html body .mxci-r[data-k^="wo"] .mxci-fb{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;border:1px solid #b8902f!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxci-r[data-k^="wo"] .mxci-zr{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important;width:100%!important}html body .mxci-r[data-k^="wo"] .mxci-zr>button{width:100%!important;max-width:none!important;white-space:normal!important;line-height:1.2!important;padding:6px 10px!important;min-height:46px!important}.mxci-wbar .mxci-fb{flex:1;margin:0}.mxci .mxci-wsp{min-height:48px;margin:0;padding:0 18px;border:2px solid #cdbfff;border-radius:999px;background:#fff;color:#4b2fd0;font:inherit;font-size:15.5px;font-weight:800;cursor:pointer;box-shadow:none;text-transform:none}
.mxci-ts{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 14px);z-index:2147483004;transform:translate(-50%,-8px);width:max-content;max-width:90%;padding:9px 16px;border-radius:99px;background:#17692f;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxci-ts.on{opacity:1;transform:translate(-50%,0)}.mxci-ts.bad{background:#b4234a;border-radius:16px}
.mxmr-sh.mxmr-inl{position:static;inset:auto;z-index:auto;display:block;background:transparent}.mxmr-inl .mxmr-c{height:auto;max-width:none;background:transparent;border-radius:0;box-shadow:none;overflow:visible}.mxmr-inl .mxmr-bd{overflow:visible;padding:0}.mxmr-inl .mxmr-q{display:none}.mxmr-inl .mxmr-sub{margin-top:8px}html.mxapp .mxmr-sh.mxmr-inl .mxmr-c,body.mxapp .mxmr-sh.mxmr-inl .mxmr-c{padding-top:0}
.mxjz-sh.mxjz-inl{position:static;inset:auto;z-index:auto;display:block;background:transparent}.mxjz-inl .mxjz-sb{overflow:visible;padding:0}.mxjz-inl .mxjz-frage:first-child{margin-top:8px}
CSS;
	return '<style>' . ( function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, mxci_klicks() ) : $css ) . '</style>';
}
function mxci_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 if(window.mxci&&window.mxci.liste)return;
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var R=document.getElementById("mxci"),Z={},api=window.mxci={},tt=0;
 api.toast=function(x,bad){var t=document.getElementById("mxci-ts");if(!t){t=el("div","mxci-ts");t.id="mxci-ts";document.body.appendChild(t)}
  t.textContent=x;t.className="mxci-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){t.className="mxci-ts"+(bad?" bad":"")},bad?3600:1300)};
 api.zahl=function(g,n,von){Z[g]=[n,von];if(g==="e"){api.zahlE=[n,von];try{document.dispatchEvent(new CustomEvent("mxci:zahl"))}catch(x){}var q=document.getElementById("mxci1-n");if(q)q.textContent=n>=von?"✓ fertig":n+" von "+von}};
 api.eNeu=function(){var h=document.getElementById("mxci-e");if(h&&h.mxciL){h.mxciL.refresh();var z=h.mxciL.zahl();api.zahl("e",z[0],z[1])}};
 // Eine Liste aus Zeilen: {k, ic, t, wert(), ok(), bau(körper) -> {flush(cb)}|null} oder {u: Link} oder {akt: Funktion}; zaehlt:false = zählt nicht mit;
 // spar:true = Knopf „Speichern“ statt „Fertig“, fertig:false = kein eigener Knopf (der Baustein hat einen)
 api.liste=function(host,rows){if(host.mxciL){host.mxciL.add(rows);return host.mxciL}
  var cur=null,it={},L={},keys=[],all=[],ed=null,edOn=false;host.mxciL=L;
  var HC={},HN={};try{HC=JSON.parse((R&&R.getAttribute("data-hn"))||"{}")}catch(hx){}(HC.k||[]).forEach(function(k){HN[k]=1});
  var hnSet=function(k,v,cb){var f=new FormData();f.append("action","mxci_hn");f.append("n",HC.n||"");f.append("k",k);f.append("v",v?"1":"");fetch(HC.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){if(j&&j.success){if(v)HN[k]=1;else delete HN[k];cb("")}else cb("x")}).catch(function(){cb("x")})};
  var hnKnopf=function(r,kl,danach){var hb=el("button",kl,"");hb.type="button";var txt=function(){hb.textContent=HN[r.k]?"Doch heute":"Heute nicht"};txt();hb.onclick=function(e){if(e&&e.stopPropagation)e.stopPropagation();hb.disabled=true;hnSet(r.k,!HN[r.k],function(er){hb.disabled=false;if(er)return;txt();danach()})};return hb};
  var add=function(rs){rs.forEach(function(r){all.push(r);keys.push(r.k);var w=el("div","mxci-r"),h=r.u?el("a","mxci-rk"):el("button","mxci-rk"),b=el("div","mxci-rb"),i=el("i","mxci-ri",r.ic||"•"),m=el("span","mxci-rt"),c=el("i","mxci-rc","›");
   if(r.u)h.href=r.u;else h.type="button";h.setAttribute("data-ti",r.t);w.setAttribute("data-k",r.k);m.appendChild(el("b","",r.t));m.appendChild(el("small",""));h.appendChild(i);h.appendChild(m);h.appendChild(c);b.hidden=true;w.appendChild(h);w.appendChild(b);host.appendChild(w);
   if(HC.u&&!r.ok0){r.ok0=r.ok;r.ok=function(){return !!HN[r.k]||!!r.ok0()}}
   it[r.k]={r:r,w:w,h:h,b:b,i:i,c:c,s:m.querySelector("small"),fl:null,hl:null};
   if(HC.u&&(r.u||r.akt||!r.bau)){var hl=hnKnopf(r,"mxci-hnl",function(){L.refresh();var z=L.zahl();if(host.id==="mxci-e")api.zahl("e",z[0],z[1])});w.appendChild(hl);it[r.k].hl=hl}
   if(!r.u)h.onclick=function(){if(r.akt){r.akt();return}if(cur===r.k)zu(r.k);else auf(r.k)}})};
  var zu=function(k,cb){var x=it[k];if(!x||x.b.hidden){if(cb)cb("");return}
   var fin=function(er){if(er){if(cb)cb(er);return}x.b.hidden=true;x.b.innerHTML="";x.fl=null;x.w.classList.remove("auf");if(cur===k)cur=null;L.refresh();if(cb)cb("")};
   if(x.fl&&x.fl.flush)x.fl.flush(fin);else fin("")};
  var auf=function(k){var x=it[k];if(!x)return;var los=function(){x.b.hidden=false;x.b.innerHTML="";x.w.classList.add("auf");cur=k;x.fl=x.r.bau?(x.r.bau(x.b)||null):null;
   if(x.r.fertig!==false){var fb=el("button","mxci-fb",x.r.spar?"Speichern":"Fertig");fb.type="button";fb.onclick=function(){zu(k)};x.b.appendChild(fb)}
   if(HC.u&&(!x.r.ok0||!x.r.ok0()||HN[k])){x.b.appendChild(hnKnopf(x.r,"mxci-hnb",function(){zu(k,function(){var z=L.zahl();if(host.id==="mxci-e")api.zahl("e",z[0],z[1])})}))}
   // Hauptknopf (Fertig / Gesagt) und „Heute nicht“ stehen nebeneinander
   var hb2=x.b.lastChild,pb=x.b.querySelector(".mxci-fb")||(k==="satz"?x.b.querySelector(".mxjz-pr"):null);if(hb2&&pb&&hb2!==pb&&hb2.className&&String(hb2.className).indexOf("mxci-hnb")>-1&&pb.parentNode){var rw=el("div","mxci-zr");pb.parentNode.insertBefore(rw,pb);rw.appendChild(pb);rw.appendChild(hb2)}
   setTimeout(function(){try{x.w.scrollIntoView({block:"nearest",behavior:"smooth"})}catch(e){}},60)};
   if(cur&&cur!==k)zu(cur,function(er){if(!er)los()});else los()};
  // mehr: Text für „noch einen eintragen“; die Zeile bleibt grün und abgehakt, rechts steht dann ein Plus
  L.refresh=function(){all.forEach(function(r){var x=it[r.k],o=!!r.ok(),hn=!!HN[r.k]&&!!r.ok0&&!r.ok0();var hb=!o&&!!(r.halb&&r.halb());x.w.classList.toggle("ok",o);x.w.classList.toggle("hn",hn);x.w.classList.toggle("halb",hb);x.i.textContent=o?"✓":(hb?"◐":(r.ic||"•"));x.s.textContent=hn?"Heute nicht":(r.sub&&!o?r.sub:r.wert()+(r.mehr&&o?" · "+r.mehr:""));x.s.hidden=!x.s.textContent;if(x.hl)x.hl.hidden=o&&!hn;
   var kn=!!(r.knopf&&!o&&!hn);x.c.textContent=r.mehr&&o?"＋":(kn?r.knopf:"›");x.c.classList.toggle("pl",!!(r.mehr&&o));x.c.classList.toggle("kn",kn)});
   // Erledigtes wandert nach unten in eine zugeklappte Zeile; die gerade geöffnete Zeile bleibt, wo sie ist
   // In den Stationen von „Mein Tag“ (modules/99-dein-tag.php) bleibt jede Zeile an ihrem Platz: Erledigtes wird grün, wandert aber nicht in eine Sammelzeile
    if(host.id==="mxci-e"&&document.getElementById("mxsn")){if(ed)ed.hidden=true;all.forEach(function(r){it[r.k].w.hidden=false});try{document.dispatchEvent(new CustomEvent("mxsn:neu"))}catch(sx){}return}
    var offen=[],fertig=[];all.forEach(function(r){var x=it[r.k];(x.w.classList.contains("ok")&&cur!==r.k?fertig:offen).push(x.w)});
   if(!ed){ed=el("button","mxci-ed");ed.type="button";ed.onclick=function(){edOn=!edOn;L.refresh()}}
   ed.hidden=!fertig.length;ed.className="mxci-ed"+(edOn?" on":"");ed.textContent="✓ "+fertig.length+" erledigt";ed.appendChild(el("i","","›"));
   offen.forEach(function(w){w.hidden=false});fertig.forEach(function(w){w.hidden=!edOn});
   var want=offen.concat([ed],fertig),q;for(q=0;q<want.length;q++){if(host.children[q]!==want[q])host.insertBefore(want[q],host.children[q]||null)}};
  L.zahl=function(){var n=0,v=0;all.forEach(function(r){if(r.zaehlt===false)return;v++;if(r.ok())n++});return [n,v]};
  L.stand=function(){return all.map(function(r){return {k:r.k,ok:!!r.ok(),z:r.zaehlt!==false,w:it[r.k].w}})};L.zuAlle=function(cb){if(cur)zu(cur,cb);else if(cb)cb("")};
   L.zu=zu;L.auf=auf;L.add=function(rs){add(rs);L.refresh()};
  L.next=function(){var s=cur?keys.indexOf(cur):-1,j,x;for(j=s+1;j<keys.length;j++){x=it[keys[j]];if(x.r.bau&&!x.r.ok()){auf(keys[j]);return}}if(cur)zu(cur)};
  add(rows);L.refresh();return L};
 // 52-Wochen-Zeile je Tageszeit (wird nach den anderen Zeilen angehängt)
 api.wochenNeu=function(){api.eNeu()};
 var woAnbau=function(){if(!R)return;var cfg={},Wo={},bt={};try{cfg=JSON.parse(R.getAttribute("data-bt")||"{}");Wo=JSON.parse(R.getAttribute("data-wo")||"{}")}catch(x){}if(!Wo.w)return;
  var post=function(p,cb){var f=new FormData(),k;f.append("action","mxci_wo");f.append("n",cfg.n);for(k in p)f.append(k,p[k]);
   fetch(cfg.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){if(j.data&&j.data.wo)Wo=j.data.wo;cb("")}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt.")}).catch(function(){cb("Keine Verbindung.")})};
  [["e"]].forEach(function(q){var g=q[0],h=document.getElementById("mxci-e");if(!h||h.mxciWo)return;h.mxciWo=1;
   var rw={k:"wo"+g,ic:"📅",t:"52 Wochen · Woche "+Wo.w,knopf:"Eintragen",wert:function(){return Wo.ok?"Eingetragen":(Wo.t||"noch offen")},
    ok:function(){return !!Wo.ok},fertig:false,
    bau:function(bd){var ta=el("textarea",""),ch=el("label","mxci-wcb"),cb=el("input"),bar=el("div","mxci-wbar"),sv=el("button","mxci-fb",Wo.ok?"Eintrag ändern":"Eintrag speichern"),L=h.mxciL;
     bd.appendChild(el("p","mxci-bl",Wo.t||""));
     // seit 1.1020.0: was diese Woche dran ist, direkt in der Zeile (Aufgabe, Frage, „Mehr zur Woche“ zum Aufklappen), ohne Sprung auf eine andere Seite
     if(Wo.au){var pa=el("p","mxci-wau");pa.appendChild(el("b","","Deine Aufgabe diese Woche: "));pa.appendChild(document.createTextNode(Wo.au));bd.appendChild(pa)}
     if(Wo.fr){var pf=el("p","mxci-wau");pf.appendChild(el("b","","Frage zum Nachdenken: "));pf.appendChild(document.createTextNode(Wo.fr));bd.appendChild(pf)}
     if(Wo.im){var dm=el("details","mxci-wmd"),sm=el("summary","","Mehr zur Woche");dm.appendChild(sm);String(Wo.im).split(/\n\s*\n/).forEach(function(q){q=q.trim();if(q)dm.appendChild(el("p","",q))});bd.appendChild(dm)}
     ta.rows=4;ta.maxLength=5000;ta.className="mxci-wta";ta.placeholder="Was hast du heute geübt oder erlebt? Dein Aha-Moment?";ta.value=Wo.tx||"";bd.appendChild(ta);
     cb.type="checkbox";cb.checked=Wo.ok?!!Wo.ge:!!Wo.sh;ch.appendChild(cb);ch.appendChild(document.createTextNode(" Mit dem BaseCamp teilen"));bd.appendChild(ch);
     sv.type="button";sv.onclick=function(){var t=ta.value.trim();if(!t){ta.focus();return}sv.disabled=true;post({o:"save",w:Wo.w,tx:t,ge:cb.checked?1:0},function(er){sv.disabled=false;if(er){api.toast(er,1);return}api.toast("✓ Gespeichert");L.zu(rw.k);api.wochenNeu()})};
     bar.appendChild(sv);
     bd.appendChild(bar);return null}};
   api.liste(h,[rw]);api.eNeu()})};
 setTimeout(woAnbau,40);
 // Auswahl mit mehr als 3 Möglichkeiten als Dropdown: mehrere (api.mehr) oder eine (api.waehlen). Gewählte stehen darunter als Knöpfe mit ✕. chg(Auswahl, cb(fehler)) speichert.
 api.mehr=function(bd,o){if(o.art&&window.mxTipp)return window.mxTipp(bd,o).el;var sel=(o.sel||[]).slice(),opts=(o.opts||[]).slice(),w=el("div","mxci-dd"),kn=el("button","mxci-ddk"),li=el("div","mxci-ddl"),aus=el("div","mxci-chs mxci-dda"),OFF={};kn.type="button";li.hidden=true;
  var kopf=function(){kn.textContent="";kn.appendChild(el("span","",(o.ph||"Auswählen …")+(sel.length?" · "+sel.length+" gewählt":"")));kn.appendChild(el("i","","›"));kn.classList.toggle("auf",!li.hidden)};
  var wechsle,zeige=function(){li.innerHTML="";var done={},cur=li,mk=function(q){var on=sel.indexOf(q)>-1,b=el("button","mxci-ddo"+(on?" on":""));b.type="button";b.appendChild(el("i","",on?"✓":""));b.appendChild(el("span","",q));b.onclick=function(){wechsle(q)};cur.appendChild(b)},kopfG=function(t,it){var h=el("button","mxci-ddg"),n=it.filter(function(q){return sel.indexOf(q)>-1}).length,bx=el("div","mxci-ddb"),zu=!OFF[t];h.type="button";h.appendChild(el("span","",t+(n?" · "+n:"")));h.appendChild(el("i","",zu?"▾":"▴"));bx.hidden=zu;h.onclick=function(){OFF[t]=!OFF[t];bx.hidden=!OFF[t];h.lastChild.textContent=OFF[t]?"▴":"▾"};li.appendChild(h);li.appendChild(bx);cur=bx};
   if(o.grp&&o.grp.length){o.grp.forEach(function(g){var it=(g[2]||[]).filter(function(q){return opts.indexOf(q)>-1&&!done[q]});if(!it.length)return;kopfG(g[0]+" "+g[1],it);it.forEach(function(q){done[q]=1;mk(q)})});var rest=opts.filter(function(q){return !done[q]});if(rest.length){kopfG("✨ Weitere",rest);rest.forEach(mk)}}else opts.forEach(mk);
   aus.innerHTML="";sel.forEach(function(q){var b=el("button","mxci-ch on",q+" ✕");b.type="button";b.onclick=function(){wechsle(q)};aus.appendChild(b)});aus.hidden=!sel.length;kopf()};
  wechsle=function(q){var v=sel.slice(),i=sel.indexOf(q);if(i>-1)sel.splice(i,1);else sel.push(q);zeige();o.chg(sel.slice(),function(er){if(er){sel=v;zeige()}})};
  kn.onclick=function(){li.hidden=!li.hidden;kopf()};w.appendChild(kn);w.appendChild(li);w.appendChild(aus);
  if(o.frei){var ew=el("div","mxci-ei"),ei=document.createElement("input"),eb=el("button","mxci-ch","Hinzufügen");ei.type="text";ei.maxLength=30;ei.placeholder=o.frei;eb.type="button";
   eb.onclick=function(){var v=ei.value.trim();if(!v)return;ei.value="";if(opts.indexOf(v)<0)opts.push(v);if(sel.indexOf(v)<0)wechsle(v);else zeige()};ew.appendChild(ei);ew.appendChild(eb);w.appendChild(ew)}
  bd.appendChild(w);zeige();return w};
 api.waehlen=function(bd,o){var cur=o.sel||"",se=document.createElement("select"),z=document.createElement("option");se.className="mxci-sel";z.value="";z.textContent=o.ph||"Bitte wählen";se.appendChild(z);
  (o.opts||[]).forEach(function(q){var p=document.createElement("option");p.value=q;p.textContent=q;se.appendChild(p)});se.value=cur;
  se.onchange=function(){var v=se.value,vor=cur;cur=v;o.chg(v,function(er){if(er){cur=vor;se.value=vor}})};bd.appendChild(se);return se};
 // Zyklus-Fragen unter den vier Knöpfen der Zyklus-Zeile (speichern sofort, wie in der Logbuch-Karte)
 var ZW=null,zcfg=function(){var c={};try{c=JSON.parse(R.getAttribute("data-bt")||"{}")}catch(x){}if(!ZW)ZW=c.zw||{};return c};
 api.zyHat=function(){if(!R)return false;zcfg();var h=false,k,v;for(k in ZW){v=ZW[k];if(v&&(!(v instanceof Array)||v.length))h=true}return h};
 api.zyFelder=function(bd){var cfg=zcfg(),F=cfg.z||[];if(!F.length)return;
  var sp=function(k,v,cb){var f=new FormData();f.append("action","mxci_bt");f.append("n",cfg.n);f.append("k",k);f.append("slot","");if(v instanceof Array){v.forEach(function(q){f.append("v[]",q)})}else f.append("v",String(v));
   fetch(cfg.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){if(j.data&&j.data.zw)ZW=j.data.zw;api.toast("✓ Gespeichert");cb(0);api.eNeu()}else{api.toast((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt.",1);cb(1)}}).catch(function(){api.toast("Keine Verbindung.",1);cb(1)})};
  F.forEach(function(fl){var lab=fl.l,hint="",m=lab.match(/^(.*?)\s*\((.*)\)\s*$/);if(m){lab=m[1];hint=m[2]}bd.appendChild(el("p","mxci-bl",lab));if(hint)bd.appendChild(el("small","mxci-fh",hint));
   if(fl.t==="skala"){var cur=+ZW[fl.k]||0,row=el("div","mxci-sm"),bs=[];["😞","🙁","😐","🙂","😄"].forEach(function(e,i){var b=el("button","mxci-sm1",e);b.type="button";b.setAttribute("aria-label",String(i+1));if(cur===i+1)b.classList.add("on");
     b.onclick=function(){var vor=cur,neu=cur===i+1?0:i+1;cur=neu;bs.forEach(function(x,q){x.classList.toggle("on",neu===q+1)});sp(fl.k,neu,function(er){if(er){cur=vor;bs.forEach(function(x,q){x.classList.toggle("on",vor===q+1)})}})};bs.push(b);row.appendChild(b)});bd.appendChild(row);return}
   if(fl.t==="chips"&&fl.art&&window.mxTipp){window.mxTipp(bd,{art:fl.art,sel:ZW[fl.k] instanceof Array?ZW[fl.k]:[],chg:function(v,cb){sp(fl.k,v,cb)}});return}
   if((fl.o||[]).length>3){if(fl.t==="chips"){api.mehr(bd,{opts:fl.o,grp:fl.g&&fl.g.length?fl.g:null,sel:ZW[fl.k] instanceof Array?ZW[fl.k]:[],ph:fl.k==="zy_besch"?"Beschwerden wählen":(fl.k==="zy_hg"?"Stimmung wählen":"Auswählen …"),frei:fl.k==="zy_hg"?"Eigene Stimmung …":"",chg:function(v,cb){sp(fl.k,v,cb)}})}
    else api.waehlen(bd,{opts:fl.o,sel:ZW[fl.k]||"",chg:function(v,cb){sp(fl.k,v,cb)}});return}
   var sel=fl.t==="chips"?(ZW[fl.k] instanceof Array?ZW[fl.k].slice():[]):(ZW[fl.k]?[ZW[fl.k]]:[]),ch=el("div","mxci-chs"),opts=(fl.o||[]).slice();
   var mark=function(){[].forEach.call(ch.querySelectorAll(".mxci-ch"),function(y){y.classList.toggle("on",sel.indexOf(y.getAttribute("data-v"))>-1)})};
   var speich=function(vor){sp(fl.k,fl.t==="wahl"?(sel[0]||""):sel,function(er){if(er){sel=vor;mark()}})};
   var mkc=function(q,verb){var b=el("button","mxci-ch",q);b.type="button";b.setAttribute("data-v",q);if(verb)b.hidden=true;b.onclick=function(){var vor=sel.slice(),i=sel.indexOf(q);if(fl.t==="wahl")sel=i>-1?[]:[q];else if(i>-1)sel.splice(i,1);else sel.push(q);mark();speich(vor)};return b};
   opts.forEach(function(q,i){ch.appendChild(mkc(q,i>=8&&sel.indexOf(q)<0))});
   if(opts.length>8&&ch.querySelector("[hidden]")){var mo=el("button","mxci-ch mxci-mo","Mehr …");mo.type="button";mo.onclick=function(){[].forEach.call(ch.querySelectorAll("[hidden]"),function(y){y.hidden=false});mo.hidden=true};ch.appendChild(mo)}
   mark();bd.appendChild(ch);
   if(fl.k==="zy_hg"){var ew=el("div","mxci-ei"),ei=document.createElement("input"),eb=el("button","mxci-ch","Hinzufügen");ei.type="text";ei.maxLength=30;ei.placeholder="Eigene Stimmung …";eb.type="button";
    eb.onclick=function(){var v=ei.value.trim();if(!v)return;var vor=sel.slice();if(opts.indexOf(v)<0){opts.push(v);ch.insertBefore(mkc(v,0),ch.querySelector(".mxci-ch.mxci-mo")||null)}if(sel.indexOf(v)<0)sel.push(v);mark();ei.value="";speich(vor)};ew.appendChild(ei);ew.appendChild(eb);bd.appendChild(ew)}})};
 // Smiley-Reihen für Körper und Beziehung (je Tageszeit: morgen, mittag, abend)
 api.btRows=function(bd,slot){var cfg={};try{cfg=JSON.parse(R.getAttribute("data-bt")||"{}")}catch(x){}var K=cfg.k||{},W=cfg.w||{},F=["😞","😕","😐","🙂","😄"],any=false;
  ["ko","be"].forEach(function(n){var d=K[n];if(!d)return;any=true;var key=d[0]+"_"+slot,cur=+W[key]||0,row=el("div","mxci-sm"),bs=[];
   bd.appendChild(el("p","mxci-bl",n==="ko"?"Wie geht es dem Körper?":"Wie ist die Beziehung?"));
   F.forEach(function(f,i){var b=el("button","mxci-sm1",f);b.type="button";b.setAttribute("aria-label",String(i+1));if(cur===i+1)b.classList.add("on");
    b.onclick=function(){var v=i+1;if(cur===v)return;var f2=new FormData();f2.append("action","mxci_bt");f2.append("n",cfg.n);f2.append("k",d[0]);f2.append("slot",slot);f2.append("v",String(v));bs.forEach(function(x){x.disabled=true});
     fetch(cfg.u,{method:"POST",body:f2,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){bs.forEach(function(x){x.disabled=false});
      if(j&&j.success){cur=v;W[key]=v;bs.forEach(function(x,q){x.classList.toggle("on",q===i)});api.toast("✓ Gespeichert")}else api.toast((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt.",1)}).catch(function(){bs.forEach(function(x){x.disabled=false});api.toast("Keine Verbindung.",1)})};
    bs.push(b);row.appendChild(b)});bd.appendChild(row)});return any};
})();
JS . '</script>';
}

// ---------------------------------------------------------------------------
// Seit 1.481.0: Was im Check-in als Zeile steht, steht darunter nicht noch einmal als Kachel, die Zeilen folgen der Auswahl
// in „Mein Tag“ (Konto & Einstellungen, Schnell einrichten), und es gibt eine Zahl für alles (Sonne, Menü, Seite).
// ---------------------------------------------------------------------------
// Ist ein Punkt aus „Mein Tag“ angeschaltet? null = diesen Punkt gibt es gar nicht. $sids: feste Punkte, $namen: Namen der Tagesritual-Punkte (tr_…)
function mxci_punkt( $uid, $sids = array(), $namen = array() ) {
	static $c = array();
	if ( ! function_exists( 'mxht_items_roh' ) || ! function_exists( 'mxht_wahl' ) || ! function_exists( 'mxht_sichtbar' ) ) { return null; }
	if ( ! isset( $c[ $uid ] ) ) { $c[ $uid ] = array( (array) mxht_items_roh( $uid ), (array) mxht_wahl( $uid ) ); }
	$da = null;
	foreach ( $c[ $uid ][0] as $x ) {
		$sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid ) { continue; }
		if ( in_array( $sid, (array) $sids, true ) || ( 0 === strpos( $sid, 'tr_' ) && in_array( (string) ( $x['sl'] ?? '' ), (array) $namen, true ) ) ) { $da = (bool) $da || mxht_sichtbar( $x, $c[ $uid ][1] ); }
	}
	return $da;
}
// Hat die Person den Punkt ausdrücklich abgewählt (Einstellungen oder Schnell einrichten)? Nur dann verschwindet seine Zeile; wer nie gewählt hat, behält alle Zeilen wie bisher.
function mxci_abgewaehlt( $uid, $sids = array(), $namen = array() ) {
	if ( ! function_exists( 'mxht_items_roh' ) || ! function_exists( 'mxht_wahl' ) ) { return false; } $w = (array) mxht_wahl( $uid ); $n = 0;
	foreach ( (array) mxht_items_roh( $uid ) as $x ) {
		$sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid ) { continue; }
		if ( in_array( $sid, (array) $sids, true ) || ( 0 === strpos( $sid, 'tr_' ) && in_array( (string) ( $x['sl'] ?? '' ), (array) $namen, true ) ) ) { if ( ! isset( $w[ $sid ] ) || ! empty( $w[ $sid ] ) ) { return false; } $n++; }
	}
	return $n > 0;
}
// Punkte, die es nur als Zeile im Check-in gibt, mit eigenem Schalter in „Meine Liste“ (seit 1.988.0): sid => array( Bereich, Name ). Ohne Wahl sind sie an.
function mxci_feste( $uid ) {
	if ( ! mxci_aktiv() ) { return array(); }
	$sz = function_exists( 'mxtb_sz' ) ? mxtb_sz() : 'beide'; $o = array();
	if ( 'abend' !== $sz ) { $o['ci_st'] = array( 'Logbuch', 'Stimmung und Energie' . ( 'beide' === $sz ? ' tagsüber' : '' ) ); }
	if ( 'mittag' !== $sz ) { $o['ci_stab'] = array( 'Logbuch', 'Stimmung und Energie' . ( 'beide' === $sz ? ' abends' : '' ) ); }
	$o['ci_frage'] = array( 'Logbuch', 'Frage des Tages' );
	if ( function_exists( 'mxtb_ein' ) && mxtb_ein( 'mittel' ) && ! mxtb_ein( 'ernaehrung' ) ) { $o['lb_ernaehrung'] = array( 'Logbuch', 'Supplemente eingetragen' ); }
	$o['ci_jetzt'] = array( 'Beobachter', 'Was ist gerade? (Aspektwechsel, Trigger, Reality Switch)' );
	$o['ci_schlaf'] = array( 'Nachtlabor', 'Schlaf eingetragen' );
	return $o;
}
function mxci_fest_an( $uid, $sid ) { $w = function_exists( 'mxht_wahl' ) ? (array) mxht_wahl( $uid ) : array(); return ! isset( $w[ $sid ] ) || ! empty( $w[ $sid ] ); }
// Alle Schalter von „Meine Liste“, jeder steht für genau einen Punkt in „Mein Tag“: sid => array( g, sl, an, neu, z ). z = 0: an, steht aber gerade nicht da (Frage an FLUX, für diese Woche schon gestellt). null = kein Check-in
function mxci_listenpunkte( $uid ) {
	static $c = array(); if ( array_key_exists( $uid, $c ) ) { return $c[ $uid ]; }
	if ( ! mxci_aktiv() || ! function_exists( 'mxht_items_roh' ) || ! function_exists( 'mxdd_im_zaehler' ) ) { return $c[ $uid ] = null; }
	$w = (array) mxht_wahl( $uid ); $z = mxci_zeilen( $uid ); $o = array();
	$roh = (array) mxht_items_roh( $uid ); $satzz = mxdd_hat_satzzaehler( array( array_filter( $roh, function ( $x ) use ( $uid, $w ) { return mxht_sichtbar( $x, $w ) && ! mxci_deckt( $x, $uid ) && ! mxdd_im_zaehler( $x, $uid ); } ) ) );
	foreach ( mxci_feste( $uid ) as $sid => $f ) { $k = array( 'ci_st' => 'st', 'ci_stab' => 'stimmung', 'ci_frage' => 'frage', 'ci_jetzt' => 'jetzt', 'ci_schlaf' => 'schlaf', 'lb_ernaehrung' => 'ern' )[ $sid ]; $an = ! empty( $z[ $k ] ); $o[ $sid ] = array( 'g' => $f[0], 'sl' => $f[1], 'an' => $an, 'neu' => false, 'z' => 1 ); }
	foreach ( $roh as $x ) {
		$sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid || 'st_heute' === $sid || 'nl_iw' === $sid || isset( $o[ $sid ] ) ) { continue; }
		$k = mxci_kachel_zeile( $x ); if ( 'jetzt' === $k || 'stimmung' === $k ) { continue; } // haben oben ihren eigenen Schalter
		$da = mxht_sichtbar( $x, $w ); $g = mxht_gz( $x );
		if ( '' !== $k ) { $an = ! empty( $z[ $k ] ) || $da; if ( 'satz' === $k && empty( $z[ $k ] ) && $satzz ) { continue; } }
		else {
			if ( mxci_deckt( $x, $uid ) || mxdd_im_zaehler( $x, $uid ) ) { continue; } // steht nur in der Zähler-Leiste oder doppelt
			if ( 0 === strpos( $sid, 'zk_' ) && ! $da ) { continue; } // Zähler wählt man in der Kachel „Zähler“; hier stehen nur die, die gerade als Kachel in „Mein Tag“ sind
			$an = $da;
		}
		$o[ $sid ] = array( 'g' => $g, 'sl' => (string) ( $x['sl'] ?? $x['t'] ), 'an' => $an, 'neu' => ! $an && ! empty( $x['aus'] ) && ! isset( $w[ $sid ] ), 'z' => mxht_weg( $x ) ? 0 : 1 );
	}
	return $c[ $uid ] = $o;
}
// Wie viele Punkte sind in „Meine Liste“ an? Gleich der Gesamtzahl in „Mein Tag“
function mxci_listenzahl( $uid ) { $n = 0; foreach ( (array) mxci_listenpunkte( $uid ) as $sid => $x ) { if ( 'ci_jetzt' === $sid ) { continue; } if ( $x['an'] && $x['z'] ) { $n++; } } return $n; } // „Was ist gerade?“ zählt seit 1.1024.0 nicht mit
// Beim Speichern von „Meine Liste“: Wahl der festen Zeilen dazunehmen. $s = bisherige neue Wahl (sid => 1/0), $an = angehakte sids, $vor = Wahl vor dem Speichern
function mxci_feste_speichern( $uid, $s, $an, $vor ) {
	$f = mxci_feste( $uid ); if ( ! $f ) { return $s; }
	foreach ( $f as $sid => $x ) { if ( 'ci_jetzt' !== $sid ) { $s[ $sid ] = in_array( $sid, $an, true ) ? 1 : 0; } }
	$tr = array( 'as_wechsel', 'as_trigger', 'rl_wechsel' ); $ja = in_array( 'ci_jetzt', $an, true ); $war = false; foreach ( $tr as $t ) { if ( ! empty( $s[ $t ] ) || ! empty( $vor[ $t ] ) ) { $war = true; } }
	foreach ( $tr as $t ) { $s[ $t ] = $ja ? ( $war ? (int) ! empty( $vor[ $t ] ) : 1 ) : 0; }
	if ( $ja && ! array_filter( array_intersect_key( $s, array_flip( $tr ) ) ) ) { foreach ( $tr as $t ) { $s[ $t ] = 1; } }
	$lb = ! empty( $s['ci_st'] ) || ! empty( $s['ci_stab'] ) ? 1 : 0; // „Logbuch geführt“ (Haken am Planeten) folgt der Stimmung
	foreach ( (array) mxht_items_roh( $uid ) as $x ) { if ( 'stimmung' === mxci_kachel_zeile( $x ) ) { $s[ (string) $x['sid'] ] = $lb; } }
	return $s;
}
// Welche Zeilen stehen im Check-in? Schlüssel => true/false
function mxci_zeilen( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$ein = function ( $b ) { return function_exists( 'mxtb_ein' ) && mxtb_ein( $b ); };
	$wo = (array) mxci_wo_cfg( $uid );
	return $c[ $uid ] = array(
		'aufw' => function_exists( 'mxnl_aufw_setzen' ) && ! mxci_abgewaehlt( $uid, array( 'nl_m1' ) ), // Stilles Aufwachen (seit 1.1018.0) als Zeile statt großer Kachel
		'traum' => ! mxci_abgewaehlt( $uid, array(), array( 'Traum eingetragen' ) ), 'schlaf' => mxci_fest_an( $uid, 'ci_schlaf' ), 'aspekt' => ! mxci_abgewaehlt( $uid, array( 'as_start' ) ),
		'intention' => ! mxci_abgewaehlt( $uid, array( 'nl_a5' ) ), 'st' => mxci_fest_an( $uid, 'ci_st' ), 'stimmung' => mxci_fest_an( $uid, 'ci_stab' ), 'ern' => ( $ein( 'ernaehrung' ) || $ein( 'mittel' ) ) && mxci_fest_an( $uid, 'lb_ernaehrung' ),
		'lb' => function_exists( 'mxln_lb_an' ) && mxln_lb_an( $uid ),
		'jetzt' => function_exists( 'mxjz_jt' ) && mxjz_jt( $uid ), 'zy' => function_exists( 'mxdd_zyklus_daten' ) && $ein( 'zyklus' ) && ! mxci_abgewaehlt( $uid, array( 'lb_zyklus' ) ),
		'satz' => function_exists( 'mxjz_sz' ) && null !== mxjz_sz( $uid ), 'tb' => function_exists( 'mxjz_tb_an' ) && mxjz_tb_an( $uid ), 'frage' => mxci_fest_an( $uid, 'ci_frage' ), 'wo' => ! empty( $wo['w'] ) && ! mxci_abgewaehlt( $uid, array( 'wb_woche' ), array( 'Wochen-Journal geschrieben' ) ),
	);
}
// Welche Zeile deckt einen Punkt aus „Mein Tag“ ab? '' = keine
function mxci_kachel_zeile( $x ) {
	$sid = (string) ( $x['sid'] ?? '' ); $sl = (string) ( $x['sl'] ?? '' );
	if ( 0 === strpos( $sid, 'tr_' ) ) { $m = array( 'Traum eingetragen' => 'traum', 'Logbuch geführt' => 'stimmung', 'Wie geht es dir gerade?' => 'stimmung', 'Wochen-Journal geschrieben' => 'wo' ); return $m[ $sl ] ?? ''; }
	$m = array( 'as_start' => 'aspekt', 'nl_a5' => 'intention', 'lb_ernaehrung' => 'ern', 'lb_zyklus' => 'zy', 'lb_tagebuch' => 'tb', 'lb_lichtblick' => 'lb', 'as_wechsel' => 'jetzt', 'as_trigger' => 'jetzt', 'rl_wechsel' => 'jetzt', 'wb_woche' => 'wo', 'g_satz' => 'satz', 'nl_iw' => 'intention', 'nl_m1' => 'aufw' ); // „Intention wiederholen“ zählt man im Zähler und im Nachtjournal // der tragende Satz steht oben im Check-in, die Kachel entfällt dann
	return $m[ $sid ] ?? '';
}
// „Heute nicht“ im Check-in gilt überall: der passende Punkt der Tagesliste zählt als erledigt (grüner Haken, auch am Planeten im Orbit)
add_filter( 'mxht_items', function ( $o, $uid ) {
	if ( ! function_exists( 'mxci_hn_norm' ) ) { return $o; } $hn = mxci_hn_norm( $uid ); if ( ! $hn ) { return $o; }
	foreach ( $o as $i => $x ) { if ( empty( $x['ok'] ) ) { $k = mxci_kachel_zeile( $x ); if ( 'g_satz' === (string) ( $x['sid'] ?? '' ) ) { $k = 'satz'; } if ( '' !== $k && in_array( $k, $hn, true ) ) { $o[ $i ]['ok'] = true; $o[ $i ]['hn'] = true; } } }
	return $o;
}, 99, 2 );
// Steht dieser Punkt schon im Check-in (oder doppelt in der Liste)? Dann entfällt die Kachel darunter.
function mxci_deckt( $x, $uid ) {
	if ( ! mxci_aktiv() ) { return false; }
	$sl0 = (string) ( $x['sl'] ?? '' ); if ( 0 === strpos( (string) ( $x['sid'] ?? '' ), 'tr_' ) && 'Dankbar gewesen' === $sl0 ) { return true; } // der Zähler Dankbarkeit steht unten in der Zähler-Leiste
	$k = mxci_kachel_zeile( $x ); if ( 'stimmung' === $k || 'nl_iw' === (string) ( $x['sid'] ?? '' ) ) { return true; } // Stimmung hat ihre eigenen Zeilen, „Intention wiederholen“ steckt in der Zeile Intention; abgewählt gibt es dafür auch keine Kachel
	if ( '' !== $k ) { return ! empty( mxci_zeilen( $uid )[ $k ] ); }
	$sid = (string) ( $x['sid'] ?? '' );
	if ( 0 === strpos( $sid, 'dy_' ) ) { // Tägliche Praxis, die es schon als eigenen Punkt gibt
		$n = trim( (string) ( $x['sl'] ?? '' ) );
		if ( 'Reality Check' === $n && true === mxci_punkt( $uid, array(), array( 'Reality Check gemacht' ) ) ) { return true; }
		if ( 'Sport' === $n && true === mxci_punkt( $uid, array( 'lb_sport' ) ) ) { return true; }
	}
	return false;
}
// Zählende Zeilen des Check-ins: array( erledigt, gesamt ), genau wie das Skript auf der Seite zählt.
function mxci_zahl( $uid ) {
	$z = mxci_zeilen( $uid ); $feld = function ( $x ) { $x = json_decode( (string) wp_json_encode( $x ), true ); return is_array( $x ) ? $x : array(); }; // Objekte im Stand zu Feldern machen
	$m = function_exists( 'mxmr_stand' ) ? $feld( mxmr_stand( $uid ) ) : array(); $mo = (array) ( $m['ok'] ?? array() );
	$j = function_exists( 'mxjz_stand' ) ? $feld( mxjz_stand( $uid ) ) : array(); $jo = (array) ( $j['ok'] ?? array() ); $jz = mxci_jetzt(); $ab = 'a' === $jz; $l = array();
	$hr = mxci_hn( $uid ); $hn = array_merge( array_diff( mxci_hn_norm( $uid ), array( 'stimmung' ) ), array_intersect( $hr, array( 'st', 'stimmung' ) ) ); /* Tagsüber und Abends sind zwei Zeilen mit je eigenem „Heute nicht“ */ $p = function ( $k, $v ) use ( &$l, $hn ) { $l[] = (bool) $v || in_array( $k, $hn, true ); }; // „Heute nicht“ zählt als erledigt
	if ( ! empty( $z['aufw'] ) ) { $p( 'aufw', '' !== (string) ( $m['aufw']['w'] ?? '' ) ); } // geklappt oder nicht geklappt: beides ist eingetragen
	if ( $z['traum'] ) { $p( 'traum', ! empty( $mo['traum'] ) ); } if ( $z['schlaf'] ) { $p( 'schlaf', ! empty( $mo['schlaf'] ) ); }
	if ( $z['aspekt'] ) { $p( 'aspekt', ! empty( $mo['aspekt'] ) ); } if ( $z['intention'] ) { $p( 'intention', ! empty( $mo['intention'] ) && ( ! function_exists( 'mxmr_iw_heute' ) || mxmr_iw_heute( $uid ) >= mxmr_iw_ziel() ) ); } // erst gesetzt und oft genug wiederholt
	$cm = (array) ( $j['c']['mittag'] ?? array() ); $sz = function_exists( 'mxtb_sz' ) ? mxtb_sz() : 'beide'; if ( 'abend' !== $sz && $z['st'] ) { $p( 'st', ! empty( $cm['st'] ) || ! empty( $cm['en'] ) ); } if ( 'mittag' !== $sz && $z['stimmung'] ) { $p( 'stimmung', ! empty( $jo['stimmung'] ) ); } // seit 1.575.2 zwei Zeilen: Tagsüber und Abends
	if ( $z['ern'] ) { $p( 'ern', (bool) array_filter( (array) ( $j['ml'] ?? array() ) ) || (bool) array_filter( array_intersect_key( (array) ( $j['nm'] ?? array() ), array( 0 => 1, 1 => 1, 2 => 1 ) ) ) || ! empty( $j['sn'] ) || array_sum( array_map( 'intval', (array) ( $j['su'] ?? array() ) ) ) > 0 ); }
	if ( $z['lb'] ) { $p( 'lb', ! empty( $j['lb'] ) ); }
	if ( ! empty( $z['zy'] ) && function_exists( 'mxht_items' ) ) { $zo = false; foreach ( (array) mxht_items( $uid ) as $it ) { if ( 'lb_zyklus' === (string) ( $it['sid'] ?? '' ) ) { $zo = function_exists( 'mxdd_ok' ) ? mxdd_ok( $it, $uid ) : ! empty( $it['ok'] ); break; } } $p( 'zy', $zo ); } // seit 1.529.1 zählt der Zyklus mit (eingetragen oder „Heute nicht“), sonst stand „Körper erledigt“ trotz offenem Zyklus
	// seit 1.1024.0 zählt „Was ist gerade?“ nicht mehr mit: eigener Streifen unter den Bereichen, man trägt dort den ganzen Tag ein
	if ( false && $z['jetzt'] ) { $p( 'jetzt', ! empty( $j['nm'][ $ab ? 12 : 11 ] ) || (int) ( $j['jn'][ $ab ? 'a' : 't' ] ?? 0 ) > 0 ); }
	if ( $z['satz'] ) { $q = (array) mxjz_sz( $uid ); $p( 'satz', (int) ( $q['n'] ?? 0 ) >= (int) ( $q['z'] ?? 10 ) ); }
	if ( $z['tb'] ) { $p( 'tb', (int) ( $j['tbn'] ?? 0 ) > 0 ); }
	if ( $z['frage'] ) { $p( 'frage', ! empty( $jo['frage'] ) ); } if ( $z['intention'] && ! function_exists( 'mxmr_stand' ) ) { $p( 'intention', ! empty( $jo['intention'] ) ); } // seit 1.491.0 nur noch eine Zeile „Meine Intention“
	if ( $z['wo'] ) { $p( 'wo', ! empty( ( (array) mxci_wo_cfg( $uid ) )['ok'] ) ); }
	return array( count( array_filter( $l ) ), count( $l ) );
}
// Die eine Zahl: Zeilen des Check-ins plus die Kacheln, die darunter noch stehen
add_filter( 'mxht_zahlen', function ( $r, $uid ) {
	if ( ! mxci_aktiv() || ! function_exists( 'mxdd_gruppen' ) ) { return $r; }
	try {
		list( $ok, $tot ) = mxdd_gruppen_zahl( mxdd_gruppen( $uid ), $uid );
		list( $a, $b ) = mxci_zahl( $uid );
		return array( $ok + $a, $tot + $b, $tot + $b - $ok - $a );
	} catch ( \Throwable $e ) { return $r; }
}, 10, 2 );
