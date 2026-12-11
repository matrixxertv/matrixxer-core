<?php
/* Matrixxer Core – Modul: Zero Point Nexxus (Knopf in der Website-Leiste statt "Basecamp") */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Der goldene Menüpunkt "Basecamp" in der Website-Leiste heißt jetzt "0 POINT NEXXUS" (Gesamtname für BaseCamp und Mentor Portal).
 * Darunter stehen klein zwei Links: BaseCamp und Mentor Portal. Der Knopf selbst führt zum BaseCamp.
 * Gefunden wird der Menüpunkt über seinen Titel "Basecamp" (Hauptebene), das Menü selbst bleibt unverändert.
 */
function mxzp_ist_punkt( $item, $depth = 0 ) {
	if ( (int) $depth > 0 || ! is_object( $item ) || empty( $item->title ) ) { return false; }
	return 1 === preg_match( '/^\s*base\s*camp\s*$/i', wp_strip_all_tags( (string) $item->title ) );
}
function mxzp_html() {
	$bc = function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' );
	$mp = function_exists( 'mxp_url' ) ? mxp_url() : $bc;
	return '<span class="mxzp"><a class="mxzp-b" href="' . esc_url( $bc ) . '" aria-label="Zero Point Nexxus" title="Zero Point Nexxus"><span class="mxzp-n">0</span> POINT NEXXUS</a>'
		. '<span class="mxzp-s"><a href="' . esc_url( $bc ) . '">BaseCamp</a><i aria-hidden="true">·</i><a href="' . esc_url( $mp ) . '">Mentor Portal</a></span></span>';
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
	. 'li.mxzp-li{background:none!important;border:0!important;box-shadow:none!important}'
	. '.mxzp{display:inline-flex;flex-direction:column;align-items:stretch;gap:4px;line-height:1;white-space:nowrap}'
	. '.mxzp a.mxzp-b{display:block;padding:9px 18px;border-radius:999px;text-align:center;text-decoration:none;white-space:nowrap;font:800 13.5px/1 system-ui,-apple-system,"Segoe UI",sans-serif;letter-spacing:.08em;color:#1b1405!important;background:linear-gradient(135deg,#f0d98d,#cda24b);border:1px solid #e9cf86;box-shadow:0 4px 16px rgba(214,177,86,.4)}'
	. '.mxzp a.mxzp-b:hover{filter:brightness(1.1)}'
	. '.mxzp .mxzp-n{font-size:15.5px}'
	. '.mxzp-s{display:flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;font:600 10.5px/1 system-ui,-apple-system,"Segoe UI",sans-serif}'
	. '.mxzp-s a{color:#e8d9a8!important;text-decoration:none}.mxzp-s a:hover{color:#fff!important;text-decoration:underline}.mxzp-s i{font-style:normal;color:#b99a52}'
	. '</style>';
}, 99 );
