<?php
/* Matrixxer Core – Modul: Header ruhiger (Website-Leiste, Menü, Video-Leiste) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Seit 1.817.0: Der Kopfbereich der Website wirkt ruhiger und geordneter. Nur Aussehen, keine Inhalte.
 * - Menü: gleichmäßige Abstände, alle Punkte mittig auf einer Linie.
 * - Oben rechts: BaseCamp, Mentor Portal und „YouTube abonnieren“ statt der Video-Leiste (seit 1.818.0). Gold gehört dem APP-Knopf.
 * - Sprach-Flaggen am Anfang der Menüleiste, untereinander (Desktop, seit 1.819.0).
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
	. '#masthead .ast-builder-layout-element.ast-header-social-1-wrap a{opacity:.85}#masthead .ast-builder-layout-element.ast-header-social-1-wrap a:hover{opacity:1}'
	. '</style>';
}, 120 );

/**
 * Seit 1.819.0: Die Sprach-Flaggen stehen am Desktop ganz vorn in der Menüleiste (vor „Kostenlos“), untereinander.
 * Die Links selbst werden nur verschoben, nicht neu gebaut. Am Handy bleibt alles, wie es war.
 */
add_action( 'wp_footer', function () {
	echo '<style id="mxfl-css">@media(min-width:922px){li.mxfl-li{display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:7px;margin:0 18px 0 0!important;padding:0 18px 0 0!important;border-right:1px solid rgba(255,255,255,.18);list-style:none}li.mxfl-li a{display:block;line-height:0;padding:0!important;margin:0!important}li.mxfl-li img,li.mxfl-li svg{width:24px;height:auto;display:block}}</style>'
	. '<script>(function(){function go(){if(!window.matchMedia("(min-width:922px)").matches)return;var ul=document.querySelector("#ast-desktop-header .main-header-menu");if(!ul||ul.querySelector(".mxfl-li"))return;var de=document.querySelector("#ast-desktop-header a[aria-label=\"German\"]"),en=document.querySelector("#ast-desktop-header a[aria-label=\"English\"]");if(!de||!en)return;var li=document.createElement("li");li.className="mxfl-li";var o1=de.parentNode,o2=en.parentNode;li.appendChild(en);li.appendChild(de);ul.insertBefore(li,ul.firstChild);[o1,o2].forEach(function(o){var p=o,n=0;while(p&&p!==ul&&n<3&&!p.querySelector("a,img,svg,button,input")){var q=p.parentNode;p.style.display="none";p=q;n++}})}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();window.addEventListener("resize",function(){clearTimeout(window.__mxfl);window.__mxfl=setTimeout(go,250)})})();</script>';
}, 120 );

/**
 * Seit 1.819.1: Die Aufklapp-Menüs der Website (Essenzen, Wissen, Über uns) lagen in BaseCamp / Mentor Portal
 * hinter der goldenen Menüleiste. Die Kopfzeile liegt jetzt über dem Seiteninhalt, aber unter den Pop-ups der App.
 */
add_action( 'wp_head', function () {
	echo '<style id="mxhz-css">#masthead{position:relative;z-index:100000}#masthead .sub-menu,#masthead .ast-desktop .main-header-menu .sub-menu{z-index:100001}</style>';
}, 121 );
