<?php
/**
 * Footer kompakter: die vier Bilder unter dem Copyright-Text wandern als schmale Spalte
 * nach oben (rechts neben die Themen, Links, Newsletter und Social), engere Abstaende.
 * Greift nur, wenn die erwartete Astra-Struktur da ist, sonst bleibt der Footer wie er ist.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	?>
<style id="mx-ft-kompakt">
#colophon .site-above-footer-wrap{padding:30px 0 10px!important}
#colophon .site-above-footer-wrap .ast-builder-grid-row{gap:36px!important;align-items:start!important}
#colophon .mx-ft-list,#colophon .mx-ft-list li{margin-top:0!important;margin-bottom:0!important;padding-top:0!important;padding-bottom:0!important;line-height:1.4!important}
#colophon .mx-ft-list li a,#colophon .footer-navigation .menu-link{display:block;padding:4px 0!important;line-height:1.4!important;min-height:0!important;height:auto!important}
#colophon .mx-ft-list li{list-style-position:outside}
#colophon .ast-footer-html-2 p,#colophon .footer-navigation::before,#colophon .mx-ft-bilder-wrap::before{display:block;color:#fff!important;font-size:17px!important;font-weight:800!important;margin:0 0 10px!important;letter-spacing:.01em;line-height:1.3}
#colophon .footer-navigation::before{content:"Rechtliches"}
#colophon .mx-ft-bilder-wrap::before{content:"Entdecken"}
html:lang(en) #colophon .footer-navigation::before{content:"Legal"}
html:lang(en) #colophon .mx-ft-bilder-wrap::before{content:"Discover"}
#colophon .ast-footer-html-1 .ast-builder-html-element{padding:14px!important}
#colophon .ast-footer-html-1 img{max-width:150px!important;height:auto;margin:0 auto 8px!important;display:block}
#colophon .ast-footer-html-1 p,#colophon .ast-footer-html-1 span,#colophon .ast-footer-html-1 strong{font-size:14px!important;line-height:1.5!important;margin:0 0 4px!important}
#colophon .mx-ft-social{margin:18px 0 0;padding-top:16px;border-top:1px solid rgba(255,255,255,.14)}
#colophon .mx-ft-social .footer-social-inner-wrap{display:flex!important;flex-direction:row!important;flex-wrap:wrap;gap:10px!important;align-items:center!important;justify-content:flex-start}
#colophon .mx-ft-social .ast-builder-social-element{display:inline-flex!important;align-items:center!important;gap:8px!important;width:auto!important;margin:0!important;padding:8px 16px!important;font-size:15px!important;line-height:1.2!important}
#colophon .mx-ft-social .social-item-label{font-size:15px!important}
#colophon .mx-ft-social svg{width:18px!important;height:18px!important;flex:0 0 18px}
#colophon .site-primary-footer-wrap .ast-builder-grid-row{padding-top:14px!important}
#colophon .site-below-footer-wrap.mx-leer{display:none!important}
#colophon .mx-ft-bilder{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 10px;align-items:start}
#colophon .mx-ft-b{display:block;text-decoration:none}
#colophon .mx-ft-b img{display:block;width:100%;height:auto;margin:0!important;border-radius:10px;opacity:.95;box-shadow:0 6px 16px rgba(0,0,0,.35)}
#colophon .mx-ft-b span{display:block;margin-top:5px;font-size:13px;line-height:1.3;font-weight:600;color:#cdb8ff!important;text-align:left}
@media(min-width:922px){#colophon .ast-builder-grid-row.mx-ft5{grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,1.1fr) minmax(0,1.2fr)!important}}
@media(max-width:921px){
#colophon .site-above-footer-wrap{padding:22px 0 6px!important}
#colophon .site-above-footer-wrap .ast-builder-grid-row{gap:18px!important}
#colophon .ast-builder-grid-row>div:empty,#colophon .ast-builder-grid-row>.mx-leerspalte{display:none!important}
#colophon .mx-ft-bilder-wrap::before{text-align:center;font-family:Georgia,serif;font-size:19px!important}
#colophon .mx-ft-bilder-wrap::after{content:"\221E";display:block;text-align:center;color:#f0c862;opacity:.55;font-size:20px;line-height:1;margin-top:10px}
#colophon .mx-ft-social{border-top:0;margin:8px 0 0;padding-top:6px}
#colophon .mx-ft-social .footer-social-inner-wrap{display:grid!important;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px!important}
#colophon .mx-ft-social .ast-builder-social-element{justify-content:center!important;padding:12px 0!important;border-radius:999px!important}
#colophon .mx-ft-social .ast-builder-social-element:last-child:nth-child(6){grid-column:1/-1;padding:13px 16px!important}
#colophon .site-primary-footer-wrap,#colophon .site-below-footer-wrap{text-align:center}
#colophon .site-primary-footer-wrap p{font-size:12.5px!important;line-height:1.55!important;color:rgba(255,255,255,.62)!important;margin:0 0 6px!important}
#colophon{padding-bottom:84px}
#ast-scroll-top{left:auto!important;right:14px!important;bottom:20px!important;width:42px!important;height:42px!important;border-radius:14px!important;background:linear-gradient(180deg,#7c4dff,#4b2fd0)!important}
.mx-ds-d,.mx-ds-d *{background:transparent!important;background-image:none!important;color:rgba(255,255,255,.55)!important;font-size:11px!important;line-height:1.55!important;text-align:center!important}
.mx-ds-d{padding:14px 18px 18px!important;margin:0!important;border:0!important;border-top:1px solid rgba(255,255,255,.12)!important}
.mx-ds-d a,.mx-ds-d a *{color:#cdb8ff!important}
.mx-ds-d .mx-ds-b,.mx-ds-b{background:#fff!important;border-radius:14px!important;max-width:260px!important;margin:0 auto 12px!important;padding:8px 12px!important;display:block!important}
.mx-ds-d .mx-ds-b *{background:transparent!important}
}
</style>
<script>
(function(){function z(){try{var c=document.getElementById("colophon");if(!c||c.querySelector(".mx-ft-bilder"))return;
var u=c.querySelector(".site-below-footer-wrap"),o=c.querySelector(".site-above-footer-wrap .ast-builder-grid-row");if(!u||!o)return;
var im=u.querySelectorAll("img");if(im.length<2)return;
var b=document.createElement("div");b.className="mx-ft-bilder";var seen=[];
im.forEach(function(i){var n=i.closest("a")||i;if(seen.indexOf(n)>-1)return;seen.push(n);var t=(i.getAttribute("alt")||"").trim().replace(/^onathans/,"Jonathans");if(t.length<3||/\.(png|jpe?g|webp|gif)$/i.test(t)){t=((n.getAttribute&&n.getAttribute("title"))||"").trim()}if(t.length<3){var h=(n.getAttribute&&n.getAttribute("href"))||"";var sl=h.replace(/[#?].*$/,"").replace(/\/+$/,"").split("/").pop()||"";t=sl.replace(/[-_]+/g," ");t=t.charAt(0).toUpperCase()+t.slice(1)}if(n===i){var a=document.createElement("a");a.href="#";i.parentNode.insertBefore(a,i);a.appendChild(i);n=a}n.classList.add("mx-ft-b");if(t){var sp=document.createElement("span");sp.textContent=t;n.appendChild(sp)}b.appendChild(n)});
var w=document.createElement("div");w.className="site-footer-above-section-5 mx-ft-bilder-wrap";w.appendChild(b);o.appendChild(w);o.classList.add("mx-ft5");var so=o.querySelector(".ast-footer-social-wrap");if(so){var gi=so;while(gi.parentNode&&gi.parentNode!==o)gi=gi.parentNode;var r=document.createElement("div");r.className="mx-ft-social";r.appendChild(so);o.parentNode.insertBefore(r,o.nextSibling);if(gi&&gi.parentNode===o&&gi!==w&&!gi.textContent.trim()&&!gi.querySelector("img,a,button"))gi.style.display="none"}u.classList.add("mx-leer")}catch(e){}}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",z)}else{z()}})();
</script>
<script>
(function(){function k(t,max){try{var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,null),n,r=null;while((n=w.nextNode())){if(t.test(n.nodeValue)){var e=n.parentElement;while(e&&e.parentElement&&e.parentElement!==document.body&&e.parentElement.textContent.length<max&&!e.parentElement.querySelector("#colophon")&&e.parentElement.id!=="colophon"){e=e.parentElement}return e}}}catch(x){}return null}
function d(){var b=k(/SICHER BESTELLEN/i,90),c=k(/nicht repr.sentativ/i,1000);if(c){c.classList.add("mx-ds-d")}if(b){b.classList.add("mx-ds-b")}
var o=document.querySelectorAll("#colophon .ast-builder-grid-row>div");o.forEach(function(x){if(!x.textContent.trim()&&!x.querySelector("img,svg,a,input,form,iframe"))x.classList.add("mx-leerspalte")})}
[0,600,1800,4000].forEach(function(t){setTimeout(d,t)});})();
</script>
	<?php
}, 40 );
