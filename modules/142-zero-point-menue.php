<?php
/* Matrixxer Core – Modul: Zero Point Nexxus (Knopf in der Website-Leiste statt "Basecamp") */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Der goldene Menüpunkt "Basecamp" in der Website-Leiste heißt jetzt "ZERO POINT NEXXUS" (Gesamtname für BaseCamp und Mentor Portal).
 * Seit 1.815.0 kein goldener Hauptknopf mehr: nur noch die zwei Knöpfe BaseCamp und Mentor Portal nebeneinander (seit 1.817.0), am Menüende mit feiner Trennlinie.
 * Gefunden wird der Menüpunkt über seinen Titel "Basecamp" (Hauptebene), das Menü selbst bleibt unverändert.
 */
function mxzp_ist_punkt( $item, $depth = 0 ) {
	if ( (int) $depth > 0 || ! is_object( $item ) || empty( $item->title ) ) { return false; }
	return 1 === preg_match( '/^\s*base\s*camp\s*$/i', wp_strip_all_tags( (string) $item->title ) );
}
function mxzp_html() {
	$bc = function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' );
	$mp = function_exists( 'mxp_url' ) ? mxp_url() : $bc;
	return '<span class="mxzp"><span class="mxzp-s"><a href="' . esc_url( $bc ) . '">BaseCamp</a><a class="mp" href="' . esc_url( $mp ) . '">Mentor Portal</a></span></span>';
}
add_filter( 'walker_nav_menu_start_el', function ( $out, $item, $depth = 0 ) {
	return mxzp_ist_punkt( $item, $depth ) ? mxzp_html() : $out;
}, 20, 3 );
add_filter( 'nav_menu_css_class', function ( $c, $item, $args = null, $depth = 0 ) {
	if ( mxzp_ist_punkt( $item, $depth ) ) { $c[] = 'mxzp-li'; }
	return $c;
}, 20, 4 );
add_action( 'wp_head', function () {
	echo '<style id="mxzp-css">'
	. 'li.mxzp-li{background:none!important;border:0!important;border-left:1px solid rgba(233,207,134,.28)!important;box-shadow:none!important;display:flex!important;align-items:center;align-self:center;margin:0 0 0 22px!important;padding:0 0 0 22px!important}@media(max-width:921px){li.mxzp-li{border-left:0!important;margin:10px 0 0!important;padding:0!important}.mxzp,.mxzp-s{width:100%}.mxzp-s a{flex:1 1 0;text-align:center}}'
	. '.mxzp{display:inline-flex;flex-direction:column;align-items:stretch;line-height:1;white-space:nowrap}'
	. '.mxzp-s{display:flex;flex-direction:row;align-items:center;gap:10px;white-space:nowrap;font:700 12px/1 system-ui,-apple-system,"Segoe UI",sans-serif}'
	. '.mxzp-s a{display:block;min-width:0;padding:8px 18px;border-radius:999px;text-align:center;text-decoration:none!important;color:#f1dfa0!important;border:1px solid rgba(233,207,134,.75);background:rgba(233,207,134,.1)}'
	. '.mxzp-s a:after{content:" \\203A";opacity:.8}'
	. '.mxzp-s a.mp{color:#e6c8ff!important;border-color:rgba(217,168,255,.85);background:rgba(190,120,255,.14)}'
	. '.mxzp-s a:hover{background:rgba(233,207,134,.28);color:#fff!important}.mxzp-s a.mp:hover{background:rgba(190,120,255,.35)}'
	. '</style>';
}, 99 );
