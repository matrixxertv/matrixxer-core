<?php
/**
 * Rote Zahlen-Abzeichen: neue Beiträge, Antworten und geteilte Einträge
 * Zählt alles, was seit dem letzten Besuch des jeweiligen Bereichs von anderen dazukam.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxbd_seen() { $s = get_user_meta( get_current_user_id(), 'mxbd_seen', true ); return is_array( $s ) ? $s : array(); }
function mxbd_markieren( $key ) {
	if ( 'woche' === $key ) { if ( function_exists( 'mxco_stand' ) ) { update_user_meta( get_current_user_id(), 'mxbd_wk', count( mxco_stand( get_current_user_id() ) ) ); } delete_transient( 'mxbd_z_' . get_current_user_id() ); return; }
	if ( ! in_array( $key, array( 'austausch', 'community', 'gesamt' ), true ) ) { return; }
	$s = mxbd_seen();
	if ( 'gesamt' === $key ) { $s['austausch'] = current_time( 'mysql' ); $s['community'] = $s['austausch']; } else { $s[ $key ] = current_time( 'mysql' ); } update_user_meta( get_current_user_id(), 'mxbd_seen', $s ); delete_transient( 'mxbd_z_' . get_current_user_id() );
}
// Anzahl neuer Dinge je Bereich
function mxbd_zahlen() {
	$uid = get_current_user_id(); if ( ! $uid ) { return array( 'austausch' => 0, 'community' => 0, 'woche' => 0 ); }
	$c = get_transient( 'mxbd_z_' . $uid ); if ( is_array( $c ) ) { return $c; }
	global $wpdb; $s = mxbd_seen(); $jetzt = current_time( 'mysql' ); $neu = false;
	foreach ( array( 'austausch', 'community' ) as $k ) { if ( empty( $s[ $k ] ) ) { $s[ $k ] = $jetzt; $neu = true; } }
	if ( $neu ) { update_user_meta( $uid, 'mxbd_seen', $s ); }
	$a = 0;
	if ( function_exists( 'mxax_t' ) && get_option( 'mxax_db' ) ) {
		$a = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NULL AND user_id<>%d AND datum>%s', $uid, $s['austausch'] ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND user_id<>%d AND datum>%s', $uid, $s['austausch'] ) );
	}
	$m = 0;
	if ( function_exists( 'mxco_t' ) ) { $m = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE geteilt=1 AND user_id<>%d AND datum>%s', $uid, $s['community'] ) ); }
	// Neue Woche im 52-Wochen-Programm dieser Person (jede Person hat ihren eigenen Start)
	$w = 0;
	if ( function_exists( 'mxco_stand' ) ) {
		$cur = count( mxco_stand( $uid ) );
		if ( $cur ) { $gesehen = get_user_meta( $uid, 'mxbd_wk', true ); if ( '' === $gesehen ) { update_user_meta( $uid, 'mxbd_wk', $cur ); } else { $w = max( 0, $cur - (int) $gesehen ); } }
	}
	$z = array( 'austausch' => $a, 'community' => $m, 'woche' => $w ); set_transient( 'mxbd_z_' . $uid, $z, 60 );
	return $z;
}
// Beim Öffnen des Bereichs als gesehen merken
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() ) { return; }
	$a = sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ); $p = sanitize_key( wp_unslash( $_GET['p'] ?? '' ) );
	if ( 'austausch' === $a ) { mxbd_markieren( 'austausch' ); }
	elseif ( 'woche' === $a || isset( $_GET['woche'] ) ) { mxbd_markieren( 'woche' ); }
	elseif ( 'lesen' === $a && 'community' === $p ) { mxbd_markieren( 'community' ); }
	elseif ( 'lesen' === $a && '' === $p && empty( $_GET['lw'] ) ) { mxbd_markieren( 'gesamt' ); }
} );
add_action( 'wp_ajax_mxbd_seen', function () {
	check_ajax_referer( 'mxbd' ); mxbd_markieren( sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ) ); wp_send_json_success();
} );
// Abzeichen an alle passenden Kacheln und Reiter hängen
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() ) { return; }
	$z = mxbd_zahlen(); $gesamt = $z['austausch'] + $z['community'];
	$seite = function_exists( 'mxco_is_page' ) && mxco_is_page();
	if ( ! $gesamt && ! $seite && empty( $z['woche'] ) ) { return; }
	echo '<style>.mxbd{display:inline-flex;align-items:center;justify-content:center;min-width:21px;height:21px;padding:0 6px;border-radius:999px;background:#e5252a;color:#fff!important;font:800 12px/1 sans-serif;margin-left:7px;vertical-align:middle;box-shadow:0 0 0 2px rgba(255,255,255,.92);box-sizing:border-box;text-indent:0;letter-spacing:0}.mxbd.mxbd-abs{position:absolute;top:9px;right:10px;margin:0}.mxbd.mxbd-o{position:absolute;top:-3px;right:-3px;margin:0;z-index:2}.mxa a.mxa-k,.mxa-mini a{position:relative}</style>';
	echo '<script>(function(){var Z=' . wp_json_encode( array( 'austausch' => $z['austausch'], 'community' => $z['community'], 'woche' => (int) $z['woche'], 'gesamt' => $gesamt ) ) . ',U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxbd' ) ) . ';'
		. 'function art(a){var h=a.getAttribute("href")||"";if(!h||/[?&]lw=/.test(h)||h.indexOf("#")>-1||a.classList.contains("mxnb-i"))return"";if(/[?&]ansicht=woche(&|$)/.test(h)&&!/[?&]woche=/.test(h)&&/52 Wochen|Meine Woche/.test(a.textContent))return"woche";if(/[?&]ansicht=austausch(&|$)/.test(h))return"austausch";if(/[?&]ansicht=lesen(&|$)/.test(h))return/[?&]p=community(&|$)/.test(h)?"community":"gesamt";return""}'
		. 'function badge(a,n){if(!n||a.querySelector(".mxbd"))return;var s=document.createElement("span");s.className="mxbd"+((a.classList.contains("mxa-k")||a.closest(".mxa-mini"))?" mxbd-abs":"");s.textContent=a.getAttribute("data-mxbd")==="w"?"+"+n:(n>99?"99+":n);s.setAttribute("aria-label",n+" neu");var oi=a.classList.contains("mxo-s")?a.querySelector("i"):null;if(oi){s.className="mxbd mxbd-o";oi.appendChild(s)}else{a.appendChild(s)}}'
		. 'function setze(){document.querySelectorAll("a[href]").forEach(function(a){if(a.closest("#wpadminbar"))return;var k=art(a);if(k&&Z[k]){if(k==="woche")a.setAttribute("data-mxbd","w");badge(a,Z[k])}})}'
		. 'function weg(k){Z[k]=0;if(k==="austausch"||k==="community"){Z.gesamt=Z.austausch+Z.community}document.querySelectorAll("a[href]").forEach(function(a){if(art(a)===k){var b=a.querySelector(".mxbd");if(b)b.remove()}});document.querySelectorAll("a[href]").forEach(function(a){if(art(a)==="gesamt"){var b=a.querySelector(".mxbd");if(b)b.remove();badge(a,Z.gesamt)}})}'
		. 'document.addEventListener("click",function(e){var a=e.target.closest("a[href]");if(!a)return;var k=art(a);if((k==="austausch"||k==="community")&&a.closest(".mxco-pt,.mxnb")){var f=new FormData();f.append("action","mxbd_seen");f.append("_ajax_nonce",N);f.append("k",k);try{fetch(U,{method:"POST",body:f,credentials:"same-origin",keepalive:true})}catch(x){}weg(k)}},true);'
		. 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",setze)}else{setze()}})();</script>';
}, 99 );
