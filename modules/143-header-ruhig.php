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
 * Seit 1.820.0: Menüleiste neu geordnet (nur Anzeige, die Menüpunkte selbst bleiben in WordPress unverändert):
 * - Sprach-Flaggen bleiben an ihrem Platz und stehen nur untereinander (Verschieben neben „Konto“ ging schief, zurückgenommen in 1.820.1).
 * - „SHOP“ steht direkt hinter „Kurse“.
 * - „FLUX“ wird als „Channeling“ mit kleiner Zeile „mit FLUX“ gezeigt (Desktop und Handy). Heißt der Punkt in WordPress
 *   schon „Channeling“, bleibt der Name, und nur die kleine Zeile kommt dazu. Die Links bleiben unverändert.
 */
add_action( 'wp_footer', function () {
	$js = <<<'JS'
(function(){
function txt(a){return (a.textContent||"").replace(/\s+/g," ").trim()}
function items(){return [].slice.call(document.querySelectorAll("#masthead .menu-item > a"))}
function fluxen(){items().forEach(function(a){
 if(a.querySelector(".mxcn-s"))return;
 var t=txt(a).toLowerCase();
 if(t!=="flux"&&t!=="channeling")return;
 var li=a.parentNode;if(li.querySelector(".sub-menu"))return;
 if(t==="flux"){a.textContent="Channeling"}
 var s=document.createElement("small");s.className="mxcn-s";s.textContent="mit FLUX";a.appendChild(s);a.classList.add("mxcn-a")})}
function shop(){document.querySelectorAll("#masthead ul").forEach(function(ul){
 var k=null,sh=null;[].slice.call(ul.children).forEach(function(li){var a=li.querySelector(":scope > a");if(!a)return;var t=txt(a).toLowerCase();if(t==="kurse")k=li;if(t==="shop")sh=li});
 if(k&&sh&&k.nextElementSibling!==sh)k.parentNode.insertBefore(sh,k.nextSibling)})}
function appknopf(){[].slice.call(document.querySelectorAll("#masthead a")).forEach(function(a){if(txt(a).toLowerCase()==="app")a.classList.add("mxapp")})}
function sicht(e){var r=e.getBoundingClientRect();return r.width>0&&r.height>0}
function knoepfe(){
 var p=document.getElementById("mxyp");if(!p)return;window.__mxypLock=true;
 if(window.matchMedia("(max-width:921px)").matches)return;
 var ul=document.querySelector("#ast-desktop-header .main-header-menu");if(!ul)return;
 var li=document.querySelector(".mxyp-li");
 if(!li){li=document.createElement("li");li.className="menu-item mxyp-li"}
 function oben(){var d=document.querySelector("#ast-desktop-header .site-header-above-section-right");if(!d)return;
  p.style.cssText="display:inline-flex;margin:0;max-width:480px;position:static";d.appendChild(p);if(li.parentNode)li.parentNode.removeChild(li)}
 if(p.parentNode!==li){li.appendChild(p);ul.appendChild(li)}
 p.style.cssText="display:inline-flex;margin:0;max-width:none;position:static;background:none";p.style.removeProperty("display");p.style.display="inline-flex";
 var ko=[].slice.call(document.querySelectorAll("#ast-desktop-header a")).filter(function(a){return !ul.contains(a)&&txt(a).toLowerCase()==="konto"&&sicht(a)});
 var r=li.getBoundingClientRect(),eng=ko.some(function(a){return r.right>a.getBoundingClientRect().left-14})||ul.getBoundingClientRect().height>110;
 if(eng)oben()}
function go(){fluxen();shop();appknopf();knoepfe()}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();
window.addEventListener("resize",function(){clearTimeout(window.__mxfl);window.__mxfl=setTimeout(go,250)});
})();
JS;
	echo '<style id="mxfl-css">'
	. '.mxcn-a{position:relative!important}'
	. '.mxcn-s{position:absolute;left:0;right:0;bottom:-9px;text-align:center;white-space:nowrap;font-size:11px;font-weight:600;letter-spacing:.04em;line-height:1;color:#d9bd78;text-transform:none;pointer-events:none}'
	. '@media(min-width:922px){#masthead :is(div,span,ul,nav):has(> a[aria-label="German"]):has(> a[aria-label="English"]),#masthead :is(div,ul):has(> li > a[aria-label="German"]){display:flex!important;flex-direction:column!important;align-items:center;justify-content:center!important;gap:5px!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important}#masthead a[aria-label="German"],#masthead a[aria-label="English"]{display:block!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important;line-height:0!important}}'
	. '#mxyp .mxyp-yt{display:none!important}'
	. '.mxyp-li{display:flex!important;align-items:center;margin:0 0 0 26px!important;padding:0!important;list-style:none}'
	. '.mxyp-li #mxyp.mxyp{margin:0!important}.mxyp-li #mxyp .mxyp-b{padding:7px 15px;font-size:13px}'
	. 'a.mxapp{display:inline-flex!important;align-items:center;gap:8px;padding:9px 20px!important;border-radius:999px!important;background:rgba(233,207,134,.10)!important;background-image:none!important;color:#f1dfa0!important;border:1px solid rgba(233,207,134,.75)!important;box-shadow:0 0 16px rgba(233,207,134,.22)!important;font-weight:700!important;letter-spacing:.04em;text-decoration:none!important;transition:background .2s,box-shadow .2s}'
	. 'a.mxapp:before{content:"";width:13px;height:18px;flex:0 0 auto;background:url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 13 18%27 fill=%27none%27 stroke=%27%23f1dfa0%27 stroke-width=%271.6%27%3E%3Crect x=%271%27 y=%271%27 width=%2711%27 height=%2716%27 rx=%272.4%27/%3E%3Cpath d=%27M5 14.4h3%27 stroke-linecap=%27round%27/%3E%3C/svg%3E") center/contain no-repeat}'
	. 'a.mxapp:hover{background:rgba(233,207,134,.2)!important;box-shadow:0 0 22px rgba(233,207,134,.4)!important;color:#fff!important}'
	. '</style><script>' . $js . '</script>';
}, 120 );

/**
 * Seit 1.819.1: Die Aufklapp-Menüs der Website (Essenzen, Wissen, Über uns) lagen in BaseCamp / Mentor Portal
 * hinter der goldenen Menüleiste. Die Kopfzeile liegt jetzt über dem Seiteninhalt, aber unter den Pop-ups der App.
 */
add_action( 'wp_head', function () {
	echo '<style id="mxhz-css">#masthead{position:relative;z-index:100000}#masthead .sub-menu,#masthead .ast-desktop .main-header-menu .sub-menu{z-index:100001}</style>';
}, 121 );
