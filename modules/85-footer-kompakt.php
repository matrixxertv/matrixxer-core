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
#colophon .site-above-footer-wrap{padding:26px 0 6px!important}
#colophon .site-above-footer-wrap .ast-builder-grid-row{gap:20px!important}
#colophon .mx-ft-list li a,#colophon .footer-navigation .menu-link{padding:3px 0!important;line-height:1.4!important}
#colophon .ast-footer-html-2 p{margin:0 0 6px!important}
#colophon .ast-footer-html-1 .ast-builder-html-element{padding:12px!important}
#colophon .ast-footer-html-1 img{max-width:140px!important;height:auto;margin:0 auto 6px!important;display:block}
#colophon .ast-footer-social-wrap .footer-social-inner-wrap{gap:7px!important}
#colophon .ast-footer-social-wrap .ast-builder-social-element{padding:6px 14px!important}
#colophon .site-primary-footer-wrap .ast-builder-grid-row{padding-top:12px!important}
#colophon .site-below-footer-wrap.mx-leer{display:none!important}
#colophon .mx-ft-bilder{display:flex;flex-direction:column;gap:8px;align-items:stretch}
#colophon .mx-ft-bilder a,#colophon .mx-ft-bilder img{display:block;width:100%;height:auto;margin:0!important}
#colophon .mx-ft-bilder img{border-radius:10px;opacity:.95}
@media(min-width:922px){#colophon .ast-builder-grid-row.mx-ft5{grid-template-columns:1.2fr 1.1fr 1.2fr .9fr minmax(120px,150px)!important}}
@media(max-width:921px){#colophon .mx-ft-bilder{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}}
</style>
<script>
(function(){function z(){try{var c=document.getElementById("colophon");if(!c||c.querySelector(".mx-ft-bilder"))return;
var u=c.querySelector(".site-below-footer-wrap"),o=c.querySelector(".site-above-footer-wrap .ast-builder-grid-row");if(!u||!o)return;
var im=u.querySelectorAll("img");if(im.length<2)return;
var b=document.createElement("div");b.className="mx-ft-bilder";var seen=[];
im.forEach(function(i){var n=i.closest("a")||i;if(seen.indexOf(n)>-1)return;seen.push(n);b.appendChild(n)});
var w=document.createElement("div");w.className="site-footer-above-section-5 mx-ft-bilder-wrap";w.appendChild(b);o.appendChild(w);o.classList.add("mx-ft5");u.classList.add("mx-leer")}catch(e){}}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",z)}else{z()}})();
</script>
	<?php
}, 40 );
