<?php
/**
 * Matrixxer Schnellzugriff: kleiner Knopf im seitlichen Streifen, Klick oeffnet ein wegklickbares Fenster mit den wichtigsten Links.
 * Breit: senkrechter Knopf am rechten Rand. Handy/Tablet: kleine Pille unten links mit Fenster darueber. Funktionen: mxsz_*
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_footer', 'mxsz_render', 30 );

function mxsz_render() {
	if ( is_admin() || is_404() || is_feed() || is_embed() ) { return; }
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) { return; }
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) { return; }
	if ( is_singular() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		if ( $slug && preg_match( '/(^|-)en$/', $slug ) ) { return; }
	}
	$items = apply_filters( 'mxsz_items', array(
		array( 'Community',      home_url( '/community/' ),                            'Jede Woche ein Impuls' ),
		array( 'Welche Essenz passt zu mir?', home_url( '/welche-essenz-passt-zu-mir/' ), 'Der kurze Test für dich' ),
		array( 'Matrix Wissen',  home_url( '/matrix-wissen/' ),                        'Grundlagen und Hintergründe' ),
		array( 'Lernvideos',     home_url( '/matrixxer-youtube-videos-uebersicht/' ),  'Alle Videos nach Themen' ),
	) );
	$h = '<style>html.mxapp .mxsz{display:none!important}'
	. '@media(max-width:1399px){'
	. '.mxsz{display:block;position:fixed;left:12px;bottom:14px;z-index:99990;font-family:inherit}'
	. '.mxsz-btn{display:block;padding:10px 16px;border:0;border-radius:999px;background:linear-gradient(180deg,#7c4dff,#4b2fd0);color:#fff;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.4)}'
	. '.mxsz-box{display:none;width:min(86vw,320px);padding:14px 12px 10px;border-radius:20px;background:radial-gradient(300px 120px at 90% 0,rgba(124,77,255,.4),transparent 70%),#0b0720;border:1px solid rgba(255,255,255,.14);box-shadow:0 12px 34px rgba(0,0,0,.55);margin-bottom:10px}'
	. '.mxsz.is-open .mxsz-box{display:block}.mxsz.is-open .mxsz-btn{display:none}'
	. '.mxsz-top{display:flex;justify-content:space-between;align-items:center;margin:0 4px 6px}'
	. '.mxsz-t{color:#fff;font-weight:700;font-size:15px}'
	. '.mxsz-x{border:0;background:rgba(255,255,255,.12);color:#fff;width:32px;height:32px;border-radius:50%;font-size:18px;line-height:1;cursor:pointer}'
	. '.mxsz-box a.mxsz-a{display:block;padding:10px 12px;border-radius:12px;color:#e6e1ff!important;text-decoration:none!important;line-height:1.3}'
	. '.mxsz-box a.mxsz-a:active{background:rgba(255,255,255,.12)}'
	. '.mxsz-a b{display:block;font-size:15px;color:#fff}.mxsz-a span{display:block;font-size:12px;opacity:.75}'
	. '}'
	. '@media(min-width:1400px){'
	. '.mxsz{display:block;position:fixed;right:10px;top:42%;z-index:99990;font-family:inherit}'
	. '.mxsz-btn{display:block;margin-left:auto;padding:12px 9px;border:0;border-radius:14px;background:linear-gradient(180deg,#7c4dff,#4b2fd0);color:#fff;font-size:13px;font-weight:700;letter-spacing:.04em;cursor:pointer;writing-mode:vertical-rl;box-shadow:0 6px 18px rgba(0,0,0,.45)}'
	. '.mxsz-btn:hover{filter:brightness(1.12)}@keyframes mxszp{0%,100%{box-shadow:0 6px 18px rgba(0,0,0,.45),0 0 0 0 rgba(124,77,255,.7)}50%{box-shadow:0 6px 18px rgba(0,0,0,.45),0 0 0 12px rgba(124,77,255,0)}}.mxsz-btn{animation:mxszp 2.2s ease-out 4 1.5s}'
	. '.mxsz-box{display:none;width:270px;padding:16px 14px 12px;border-radius:20px;background:radial-gradient(300px 120px at 90% 0,rgba(124,77,255,.4),transparent 70%),#0b0720;border:1px solid rgba(255,255,255,.14);box-shadow:0 12px 34px rgba(0,0,0,.55);margin-bottom:10px}'
	. '.mxsz.is-open .mxsz-box{display:block}.mxsz.is-open .mxsz-btn{display:none}'
	. '.mxsz-top{display:flex;justify-content:space-between;align-items:center;margin:0 4px 8px}'
	. '.mxsz-t{color:#fff;font-weight:700;font-size:15px}'
	. '.mxsz-x{border:0;background:rgba(255,255,255,.1);color:#fff;width:28px;height:28px;border-radius:50%;font-size:16px;line-height:1;cursor:pointer}'
	. '.mxsz-x:hover{background:rgba(255,255,255,.22)}'
	. '.mxsz-box a.mxsz-a{display:block;padding:9px 12px;border-radius:12px;color:#e6e1ff!important;text-decoration:none!important;line-height:1.3}'
	. '.mxsz-box a.mxsz-a:hover{background:rgba(255,255,255,.12)}'
	. '.mxsz-a b{display:block;font-size:15px;color:#fff}.mxsz-a span{display:block;font-size:12px;opacity:.75}'
	. '}</style>';
	$h .= '<div class="mxsz" id="mxsz"><div class="mxsz-box" role="dialog" aria-label="Schnellzugriff"><div class="mxsz-top"><span class="mxsz-t">Schnellzugriff</span><button type="button" class="mxsz-x" aria-label="Schließen">×</button></div>';
	foreach ( $items as $it ) {
		$h .= '<a class="mxsz-a" href="' . esc_url( $it[1] ) . '"><b>' . esc_html( $it[0] ) . '</b><span>' . esc_html( $it[2] ) . '</span></a>';
	}
	$h .= '</div><button type="button" class="mxsz-btn" aria-label="Schnellzugriff öffnen">Schnellzugriff</button></div>';
	$h .= '<script>(function(){var b=document.getElementById("mxsz");if(!b)return;var o=b.querySelector(".mxsz-btn"),x=b.querySelector(".mxsz-x");'
		. 'o.addEventListener("click",function(){b.classList.add("is-open")});x.addEventListener("click",function(){b.classList.remove("is-open")});'
		. 'document.addEventListener("keydown",function(e){if(e.key==="Escape")b.classList.remove("is-open")});'
		. 'document.addEventListener("click",function(e){if(b.classList.contains("is-open")&&!b.contains(e.target))b.classList.remove("is-open")});})();</script>';
	echo $h; // phpcs:ignore WordPress.Security.EscapeOutput
}
