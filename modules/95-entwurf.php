<?php
/**
 * Matrixxer Core: Entwurf sichern (Präfix mxdr_).
 * Texte in Traumjournal, Logbuch, Programm-Tagebuch und Transformation gehen nicht mehr verloren:
 * Der Entwurf wird beim Tippen im Browser gesichert und alle 30 Sekunden auch auf dem Server.
 * Nach einem Abbruch (Verbindung, Sicherheitsabfrage, App-Neustart) kommt der Text beim nächsten Öffnen zurück.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxdr_alle( $uid ) { $d = get_user_meta( $uid, 'mxdr_d', true ); return is_array( $d ) ? $d : array(); }
// Nach dem echten Speichern alle Entwuerfe eines Bereichs (z. B. Traumjournal) loeschen und kurz keine neuen annehmen
function mxdr_nach_speichern( $uid, $teil ) {
	$all = mxdr_alle( $uid ); $ch = false; foreach ( array_keys( $all ) as $k ) { if ( false !== strpos( $k, '|' . $teil ) ) { unset( $all[ $k ] ); $ch = true; } }
	if ( $ch ) { update_user_meta( $uid, 'mxdr_d', $all ); }
	$p = get_user_meta( $uid, 'mxdr_pur', true ); $p = is_array( $p ) ? $p : array(); $p[ $teil ] = time(); update_user_meta( $uid, 'mxdr_pur', $p );
}
function mxdr_key( $k ) { return substr( preg_replace( '/[^a-zA-Z0-9_:|\-\/.]/', '', (string) $k ), 0, 120 ); }

// Einmaliger Neustart (1.99.136): alte, festhaengende Entwuerfe auf dem Server loeschen; im Browser gilt ein neuer Speicherschluessel
add_action( 'init', function () { if ( '1' !== get_option( 'mxdr_reset_136' ) ) { delete_metadata( 'user', 0, 'mxdr_d', '', true ); delete_metadata( 'user', 0, 'mxdr_pur', '', true ); update_option( 'mxdr_reset_136', '1', false ); } } );
add_action( 'wp_ajax_mxdr', function () {
	check_ajax_referer( 'mxdr' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$do = sanitize_key( $_POST['do'] ?? '' ); $k = mxdr_key( wp_unslash( $_POST['k'] ?? '' ) ); if ( '' === $k ) { wp_send_json_error(); }
	$all = mxdr_alle( $uid ); $grenze = time() - 14 * DAY_IN_SECONDS;
	foreach ( $all as $kk => $v ) { if ( empty( $v['t'] ) || (int) $v['t'] < $grenze ) { unset( $all[ $kk ] ); } }
	if ( 'get' === $do ) { wp_send_json_success( isset( $all[ $k ] ) ? $all[ $k ] : null ); }
	if ( 'del' === $do ) { unset( $all[ $k ] ); update_user_meta( $uid, 'mxdr_d', $all ); wp_send_json_success(); }
	if ( 'save' === $do ) {
		$pur = get_user_meta( $uid, 'mxdr_pur', true ); if ( is_array( $pur ) ) { foreach ( $pur as $tl => $ts ) { if ( false !== strpos( $k, '|' . $tl ) && (int) $ts > time() - 180 ) { wp_send_json_success(); } } }
		$j = wp_unslash( $_POST['f'] ?? '' ); if ( ! is_string( $j ) || strlen( $j ) > 40000 ) { wp_send_json_error(); }
		$f = json_decode( $j, true ); if ( ! is_array( $f ) ) { wp_send_json_error(); }
		$o = array(); foreach ( array_slice( $f, 0, 60 ) as $x ) { if ( is_array( $x ) ) { $o[] = array( 'n' => mb_substr( sanitize_text_field( (string) ( $x['n'] ?? '' ) ), 0, 60 ), 'v' => mb_substr( sanitize_textarea_field( (string) ( $x['v'] ?? '' ) ), 0, 8000 ) ); } }
		$all[ $k ] = array( 't' => time(), 'f' => $o );
		if ( count( $all ) > 24 ) { uasort( $all, function ( $a, $b ) { return (int) $b['t'] - (int) $a['t']; } ); $all = array_slice( $all, 0, 24, true ); }
		update_user_meta( $uid, 'mxdr_d', $all ); wp_send_json_success();
	}
	wp_send_json_error();
} );

add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() || is_admin() ) { return; }
	$u = get_current_user_id();
	$js = <<<'JS'
<script>(function(){if(window.mxdrJ)return;window.mxdrJ=1;var U=__U__,N=__N__,UID=__ID__,P="mxdr2:"+UID+":",AKT=/^(mxtr_|mxtb_|mxco_save|mxtf_save)/;
 function ls(f){try{return f()}catch(e){return null}}
 function ax(f,cb){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("action","mxdr");x.append("_ajax_nonce",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(cb)cb(j&&j.success?j.data:null)}).catch(function(){if(cb)cb(null)})}
 function felder(f){return Array.prototype.slice.call(f.querySelectorAll("textarea,select,input")).filter(function(e){var t=(e.type||"").toLowerCase();return e.name&&["hidden","password","submit","button","file","checkbox","radio","range"].indexOf(t)<0})}
 function key(f){var a=f.querySelector("input[name=action]");a=a?a.value:"";if(!AKT.test(a))return"";var x="";["d","tag","woche","id"].forEach(function(n){var h=f.querySelector("input[type=hidden][name="+n+"]");if(h)x+="|"+n+h.value});return location.pathname+"|"+a+x}
 function lang(f){var t=0;f.querySelectorAll("textarea").forEach(function(e){t+=e.value.trim().length});return t}
 function sammel(f){return felder(f).map(function(e){return{n:e.name,v:e.value}})}
 function bind(f){if(f.getAttribute("data-mxdr"))return;var k=key(f);if(!k||!f.querySelector("textarea"))return;f.setAttribute("data-mxdr","1");
var lk=P+k,dirty=false,fertig=false,touched=false;
 function lokal(){return JSON.parse(ls(function(){return localStorage.getItem(lk)})||"null")}
 function setzen(o){ls(function(){localStorage.setItem(lk,JSON.stringify(o))})}
 function weg(){ls(function(){localStorage.removeItem(lk)});ax({do:"del",k:k})}
 function anwenden(o){var fe=felder(f);(o.f||[]).forEach(function(x,i){var e=fe[i];if(e&&e.name===x.n&&x.v!==""&&e.value!==x.v){e.value=x.v;e.dispatchEvent(new Event("input",{bubbles:true}));e.dispatchEvent(new Event("change",{bubbles:true}))}});
var n=document.createElement("p");n.className="mxk-small mxdr-n";n.style.cssText="margin:8px 0;padding:8px 12px;border-radius:12px;background:#fff8e6;border:1px solid #d9b24c;color:#2b1b6e";n.innerHTML="📝 Dein nicht gespeicherter Text wurde wiederhergestellt. Bitte jetzt speichern. <button type=\"button\" style=\"border:0;background:none;color:#4b2fd0;font-weight:700;cursor:pointer;padding:0 0 0 6px;box-shadow:none\">Verwerfen</button>";n.querySelector("button").onclick=function(){weg();fe.forEach(function(e){if(e.tagName==="TEXTAREA")e.value=""});n.remove()};f.insertBefore(n,f.firstChild)}
// beim Laden: gefüllt vom Server -> Entwurf überflüssig; leer -> Entwurf zurückholen (lokal oder vom Server, der neuere)
if(lang(f)>0){weg()}else{var l=lokal();ax({do:"get",k:k},function(s){var b=l;if(s&&(!b||(s.t*1000)>(b.t||0)))b=s&&{t:s.t*1000,f:s.f};if(b&&b.f&&b.f.some(function(x){return x.v&&x.v.length>2})&&Date.now()-(b.t||0)<12*36e5&&lang(f)===0)anwenden(b)})}
 function merk(){dirty=true;var o={t:Date.now(),f:sammel(f)};if(lang(f)>0)setzen(o);else ls(function(){localStorage.removeItem(lk)})}
var tm=null;f.addEventListener("input",function(e){if(!e.isTrusted)return;touched=true;clearTimeout(tm);tm=setTimeout(merk,800)});f.addEventListener("change",function(e){if(!e.isTrusted)return;touched=true;merk()});
setInterval(function(){if(!dirty||fertig||!document.body.contains(f))return;dirty=false;if(lang(f)>0)ax({do:"save",k:k,f:JSON.stringify(sammel(f))})},30000);
document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden"&&touched&&lang(f)>0&&!fertig){setzen({t:Date.now(),f:sammel(f)});ax({do:"save",k:k,f:JSON.stringify(sammel(f))})}});
f.addEventListener("submit",function(){if(lang(f)>0){setzen({t:Date.now(),f:sammel(f)});ls(function(){localStorage.setItem(P+"sub",JSON.stringify({k:k,t:Date.now()}))});ax({do:"save",k:k,f:JSON.stringify(sammel(f))})}})}
// Nach einem Speichern: Die nächste Seite lädt innerhalb weniger Sekunden und zeigt keinen Fehler -> Entwurf löschen
var sub=JSON.parse(ls(function(){return localStorage.getItem(P+"sub")})||"null");
if(sub){ls(function(){localStorage.removeItem(P+"sub")});if(Date.now()-sub.t<15000&&!document.querySelector(".mxk-fehler")){ls(function(){localStorage.removeItem(P+sub.k)});ax({do:"del",k:sub.k})}}
 function alle(){document.querySelectorAll("form").forEach(bind)}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",alle);else alle();
var at=0;try{new MutationObserver(function(){if(at)return;at=setTimeout(function(){at=0;alle()},300)}).observe(document.body,{childList:true,subtree:true})}catch(e){}
})();</script>
JS;
	echo str_replace( array( '__U__', '__N__', '__ID__' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxdr' ) ), (int) $u ), $js );
}, 99 );
