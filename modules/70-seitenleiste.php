<?php
/* Matrixxer Core – Modul: Theme-Seitenleiste ausblenden */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// Seitenleiste des Themes nirgends anzeigen. Der Inhalt nimmt die ganze Breite.
foreach ( array( 'site-sidebar-layout', 'single-page-sidebar-layout', 'single-post-sidebar-layout', 'archive-post-sidebar-layout' ) as $mxc_sb ) {
	add_filter( 'astra_get_option_' . $mxc_sb, function () { return 'no-sidebar'; } );
}
add_filter( 'astra_page_layout', function () { return 'no-sidebar'; }, 99 );
add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	echo '<style id="mxc-keine-sidebar">'
		. '#secondary,.ast-sidebar-wrap,.sidebar-main,aside.sidebar,#sidebar,'
		. '.ast-right-sidebar #secondary,.ast-left-sidebar #secondary,.widget-area.secondary{display:none!important}'
		. '#primary,.ast-right-sidebar #primary,.ast-left-sidebar #primary,.ast-separate-container #primary{width:100%!important;max-width:100%!important;float:none!important;margin-left:0!important;margin-right:0!important}'
		. '.ast-right-sidebar .site-content>.ast-container,.ast-left-sidebar .site-content>.ast-container{display:block!important}'
		. '</style>' . "\n";
}, 99 );
