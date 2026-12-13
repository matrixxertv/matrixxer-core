<?php
/* Matrixxer Core – Modul: Header ruhiger (Website-Leiste, Menü, Video-Leiste) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Seit 1.817.0: Der Kopfbereich der Website wirkt ruhiger und geordneter. Nur Aussehen, keine Inhalte.
 * - Menü: gleichmäßige Abstände, alle Punkte mittig auf einer Linie.
 * - Oben rechts: BaseCamp, Mentor Portal und „YouTube abonnieren“ statt der Video-Leiste (seit 1.818.0). Gold gehört dem APP-Knopf.
 * - Sprach-Flaggen untereinander (Desktop).
 * - Social-Icons etwas zurückhaltender.
 * Abschalten: Modul in der Modulliste ausschalten.
 */
add_action( 'wp_head', function () {
	echo '<style id="mxhr-css">'
	. '@media(min-width:922px){'
	. '#ast-desktop-header .ast-builder-grid-row{align-items:center}'
	. '#ast-desktop-header .main-header-menu{display:flex;align-items:center;gap:4px}'
	. '#ast-desktop-header .main-header-menu>li{margin:0!important}'
	. '#ast-desktop-header .main-header-menu>li>a.menu-link{padding:0 14px!important;line-height:1.3!important}'
	. '#ast-desktop-header .site-header-above-section-right{gap:12px}'
	. '}'
	. '#mxyp.mxyp{background:none!important;border:0!important;padding:0!important;gap:10px!important;max-width:none!important}'
	. '#mxyp .mxyp-b,#mxyp .mxyp-yt{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 20px;border-radius:999px;font:700 13px/1 system-ui,-apple-system,"Segoe UI",sans-serif;text-decoration:none!important;white-space:nowrap}'
	. '#mxyp .mxyp-b{color:#f1dfa0!important;border:1px solid rgba(233,207,134,.75);background:rgba(233,207,134,.10)}'
	. '#mxyp .mxyp-b.mp{color:#e6c8ff!important;border-color:rgba(217,168,255,.85);background:rgba(190,120,255,.14)}'
	. '#mxyp .mxyp-b:after{content:" \\203A";opacity:.8}'
	. '#mxyp .mxyp-yt{color:#fff!important;border:1px solid rgba(255,255,255,.4);background:rgba(255,255,255,.06)}'
	. '#mxyp .mxyp-ytd{color:#ff3d3d;font-size:11px}'
	. '#mxyp .mxyp-b:hover,#mxyp .mxyp-yt:hover{background:rgba(255,255,255,.16);color:#fff!important}'
	. '@media(max-width:921px){#mxyp.mxyp{display:flex!important;flex-wrap:wrap;gap:8px!important;margin:10px 14px!important;width:calc(100% - 28px)}#mxyp .mxyp-b{flex:1 1 calc(50% - 8px)}#mxyp .mxyp-yt{flex:1 1 100%}}'
	. '@media(min-width:922px){#masthead :is(div,span,ul,nav):has(> a[aria-label="German"]):has(> a[aria-label="English"]),#masthead :is(div,ul):has(> li > a[aria-label="German"]){display:flex!important;flex-direction:column!important;align-items:center;gap:8px}}'
	. '#masthead .ast-builder-layout-element.ast-header-social-1-wrap a{opacity:.85}#masthead .ast-builder-layout-element.ast-header-social-1-wrap a:hover{opacity:1}'
	. '</style>';
}, 120 );
