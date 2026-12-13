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
	. '@media(max-width:921px){#mxyp.mxyp{display:flex!important;flex-wrap:wrap;gap:8px!important;margin:10px 14px!important;width:calc(100% - 28px)}#mxyp .mxyp-b{flex:1 1 0;min-width:0}#mxyp .mxyp-yt{flex:1 1 100%}}'
	. '#masthead .ast-builder-layout-element.ast-header-social-1-wrap a{opacity:.85}#masthead .ast-builder-layout-element.ast-header-social-1-wrap a:hover{opacity:1}'
	. '</style>';
}, 120 );

/**
 * Seit 1.822.0: Menüleiste (nur Anzeige, die Menüpunkte selbst bleiben in WordPress unverändert):
 * - „SHOP“ steht direkt hinter „Kurse“.
 * - „FLUX“ wird als „Channeling“ mit kleiner Zeile „mit FLUX“ gezeigt (Desktop und Handy). Heißt der Punkt in WordPress
 *   schon „Channeling“, bleibt der Name, und nur die kleine Zeile kommt dazu. Die Links bleiben unverändert.
 * - BaseCamp (links, gold) und Mentor Portal (rechts, lila) sitzen als Schilder auf der Linie zwischen Kopf und Menüleiste,
 *   wie im BaseCamp-Menü. Am Handy bleibt alles wie vorher.
 * - APP-Knopf: ein einziger, edler Knopf mit Goldrand, Handy-Symbol und sanft wanderndem Lichtschein.
 * - Sprach-Flaggen stehen eng untereinander an ihrem Platz.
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
function appknopf(){var first=null;[].slice.call(document.querySelectorAll("#masthead a")).forEach(function(a){
 if(txt(a).toLowerCase()!=="app")return;
 if(!first){first=a;a.classList.add("mxapb");a.setAttribute("aria-label","Matrixxer App laden");a.title="Matrixxer App laden"}else if(!a.classList.contains("mxapb")){a.classList.add("mxapb-x")}})}
function schilder(){
 var p=document.getElementById("mxyp");if(!p)return;
 if(window.matchMedia("(max-width:921px)").matches){p.classList.remove("mxyp-line");return}
 var root=document.querySelector("#ast-desktop-header"),bar=root&&root.querySelector(".ast-primary-header-bar");if(!root||!bar)return;
 window.__mxypLock=true;
 if(p.parentNode!==root)root.appendChild(p);
 p.style.cssText="";p.classList.add("mxyp-line");p.style.display="block";
 p.style.setProperty("--mxl",(bar.getBoundingClientRect().bottom-root.getBoundingClientRect().top)+"px")}
function appmobil(){var src=document.querySelector("#masthead a.mxapb:not(.mxapb-m)"),p=document.getElementById("mxyp");
 if(!src||!p||p.querySelector(".mxapb-m"))return;
 var a=document.createElement("a");a.className="mxapb mxapb-m";a.href=src.getAttribute("href")||"#";if(src.target)a.target=src.target;
 a.setAttribute("aria-label","Matrixxer App laden");a.title="Matrixxer App laden";p.appendChild(a)}
function go(){fluxen();shop();appknopf();appmobil();schilder()}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();
window.addEventListener("load",function(){schilder()});
window.addEventListener("resize",function(){clearTimeout(window.__mxfl);window.__mxfl=setTimeout(go,200)});
})();
JS;
	echo '<style id="mxfl-css">'
	. '.mxcn-a{position:relative!important}'
	. '.mxcn-s{position:absolute;left:0;right:0;bottom:-9px;text-align:center;white-space:nowrap;font-size:11px;font-weight:600;letter-spacing:.04em;line-height:1;color:#d9bd78;text-transform:none;pointer-events:none}'
	. '@media(min-width:922px){'
	. '#masthead :is(div,span,ul,nav):has(> a[aria-label="German"]):has(> a[aria-label="English"]),#masthead :is(div,ul):has(> li > a[aria-label="German"]){display:flex!important;flex-direction:column!important;align-items:center;justify-content:center!important;gap:5px!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important}'
	. '#masthead li:has(> a[aria-label="German"]),#masthead li:has(> a[aria-label="English"]){height:auto!important;min-height:0!important;margin:0!important;padding:0!important;line-height:0!important}'
	. '#masthead a[aria-label="German"],#masthead a[aria-label="English"]{display:block!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important;line-height:0!important}'
	. '#ast-desktop-header{position:relative}'
	. '#ast-desktop-header .ast-primary-header-bar{position:relative}#ast-desktop-header .ast-primary-header-bar .site-primary-header-wrap,#ast-desktop-header .ast-primary-header-bar .ast-builder-grid-row{min-height:60px!important}'
	. '#ast-desktop-header .ast-primary-header-bar:before{content:"";position:absolute;left:34px;right:34px;bottom:0;height:2px;pointer-events:none;background:linear-gradient(90deg,rgba(233,207,134,0),rgba(233,207,134,.9) 9%,rgba(233,207,134,.35) 42%,rgba(167,139,250,.4) 58%,rgba(167,139,250,.9) 91%,rgba(167,139,250,0))}'
	. '#mxyp.mxyp-line{display:flex!important;position:absolute!important;left:50%;top:var(--mxl,0px);transform:translate(-50%,-50%);gap:12px;z-index:6;height:auto;margin:0!important;padding:0!important;border:0!important;background:none!important;max-width:none!important;width:max-content}'
	. '#mxyp.mxyp-line .mxyp-b{position:static;padding:5px 15px;border:0!important;font-size:12.5px;font-weight:800;letter-spacing:.01em}'
	. '#mxyp.mxyp-line .mxyp-b:first-child{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;box-shadow:0 0 16px rgba(233,207,134,.35),0 3px 10px rgba(0,0,0,.45)}'
	. '#mxyp.mxyp-line .mxyp-b.mp{background:linear-gradient(180deg,#b9a2ff,#8a63f0)!important;color:#fff!important;box-shadow:0 0 16px rgba(167,139,250,.45),0 3px 10px rgba(0,0,0,.45)}'
	. '#mxyp.mxyp-line .mxyp-b:hover{filter:brightness(1.1);color:inherit}'
	. '#masthead,#ast-desktop-header{overflow:visible!important}'
	. '#mxyp.mxyp-line{transition:opacity .15s}#ast-desktop-header:has(.main-header-menu .menu-item:hover > .sub-menu) #mxyp.mxyp-line{opacity:0;pointer-events:none}'
	. '}'
	. '#mxyp .mxyp-yt{display:none!important}'
	. '@media(min-width:922px){#mxyp .mxapb-m{display:none!important}}@media(max-width:921px){#mxyp.mxyp{align-items:center}#mxyp .mxapb-m{flex:0 0 38px;width:38px;height:38px}}'
	. 'a.mxapb-x{display:none!important}'
	. 'a.mxapb{position:relative;overflow:hidden;display:inline-flex!important;align-items:center;justify-content:center;width:36px;height:36px;padding:0!important;font-size:0!important;line-height:0!important;border:1.5px solid transparent!important;border-radius:50%!important;'
	. 'background:linear-gradient(#120c35,#0c0824) padding-box,linear-gradient(135deg,#f6e7b0,#a8741a 48%,#f6e7b0) border-box!important;box-shadow:0 0 14px rgba(233,207,134,.25)!important;text-decoration:none!important;animation:mxapbg 3.2s ease-in-out infinite}'
	. 'a.mxapb>*{display:none!important}'
	. 'a.mxapb:before{content:"";width:16px;height:21px;flex:0 0 auto;background:url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 21%27 fill=%27none%27 stroke=%27%23f3dfa0%27 stroke-width=%271.6%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27%3E%3Crect x=%271%27 y=%271%27 width=%2714%27 height=%2719%27 rx=%273%27/%3E%3Cpath d=%27M8 6v6m-2.6-2.4L8 12.2l2.6-2.6M5.5 16h5%27/%3E%3C/svg%3E") center/contain no-repeat}'
	. 'a.mxapb:after{content:"";position:absolute;top:0;bottom:0;left:-70%;width:45%;background:linear-gradient(100deg,transparent,rgba(255,236,170,.6),transparent);transform:skewX(-18deg);animation:mxapbs 3.2s ease-in-out infinite;pointer-events:none}'
	. 'a.mxapb:hover{box-shadow:0 0 24px rgba(233,207,134,.6)!important}'
	. '@keyframes mxapbs{0%,55%{left:-70%}100%{left:140%}}'
	. '@keyframes mxapbg{0%,100%{box-shadow:0 0 14px rgba(233,207,134,.22)}50%{box-shadow:0 0 26px rgba(233,207,134,.5)}}'
	. '@media(prefers-reduced-motion:reduce){a.mxapb,a.mxapb:after{animation:none}}'
	. '</style><script>' . $js . '</script>';
}, 120 );

/**
 * Seit 1.819.1: Die Aufklapp-Menüs der Website (Essenzen, Wissen, Über uns) lagen in BaseCamp / Mentor Portal
 * hinter der goldenen Menüleiste. Die Kopfzeile liegt jetzt über dem Seiteninhalt, aber unter den Pop-ups der App.
 */
add_action( 'wp_head', function () {
	echo '<style id="mxhz-css">#masthead{position:relative;z-index:100000}#masthead .sub-menu,#masthead .ast-desktop .main-header-menu .sub-menu{z-index:100001}</style>';
}, 121 );
