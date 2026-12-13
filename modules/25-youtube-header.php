<?php
/* Matrixxer Core – Modul: YouTube im Header */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer – YouTube-Pille IM Header (DE + EN).
 * WPCode: "PHP-Snippet", Ort: "Überall ausführen".
 *
 * Setzt in die obere Header-Zeile (zwischen Logo und Social-Icons) eine kleine Pille mit dem NEUESTEN Video des Kanals
 * (Titel + kleines Vorschaubild, pulsierender roter Punkt) und einem "Abonnieren"-Button.
 * Sprache wird automatisch erkannt (mx_is_english_page aus dem Menü-Snippet).
 * Die Daten kommen aus dem öffentlichen YouTube-RSS-Feed und werden 3 Std. zwischengespeichert.
 * Fällt der Abruf aus, erscheint trotzdem eine schöne Leiste ohne Videotitel.
 * Falls die alte YouTube-Leiste noch aktiv ist: bitte deaktivieren.
 */
if ( ! defined( 'MX_YT_HANDLE' ) ) { define( 'MX_YT_HANDLE', 'Matrixxer' ); } // YouTube-@Name ohne @
// Optional: falls der automatische Abruf nicht klappt, hier die Kanal-ID (beginnt mit UC...) eintragen:
if ( ! defined( 'MX_YT_CHANNEL_ID' ) ) { define( 'MX_YT_CHANNEL_ID', 'UCMAIZa19pLYqFt2tHibSMyQ' ); }

if ( ! function_exists( 'mx_ytp_render' ) ) {

function mx_ytp_latest() {
	$cached = get_transient( 'mx_ytp_latest_v2' );
	if ( is_array( $cached ) ) { return $cached; }

	$out = array( 'id' => '', 'title' => '' );
	$cid = MX_YT_CHANNEL_ID;

	if ( ! $cid ) {
		$cid = get_option( 'mx_yt_channel_id' );
		if ( ! $cid ) {
			$r = wp_remote_get( 'https://www.youtube.com/@' . MX_YT_HANDLE, array( 'timeout' => 8, 'user-agent' => 'Mozilla/5.0' ) );
			if ( ! is_wp_error( $r ) && preg_match( '#channel_id=(UC[\w-]{22})#', wp_remote_retrieve_body( $r ), $m ) ) {
				$cid = $m[1];
				update_option( 'mx_yt_channel_id', $cid, false );
			}
		}
	}

	if ( $cid ) {
		$r = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $cid ), array( 'timeout' => 8 ) );
		if ( ! is_wp_error( $r ) ) {
			$xml = wp_remote_retrieve_body( $r );
			if ( preg_match( '#<entry>.*?<yt:videoId>([\w-]{11})</yt:videoId>.*?<title>(.*?)</title>#s', $xml, $m ) ) {
				$out = array( 'id' => $m[1], 'title' => html_entity_decode( $m[2], ENT_QUOTES | ENT_XML1, 'UTF-8' ) );
			}
		}
	}

	set_transient( 'mx_ytp_latest_v2', $out, $out['id'] ? 3 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
	return $out;
}

add_action( 'wp_footer', 'mx_ytp_render', 5 );

function mx_ytp_render() {
	if ( is_admin() || is_feed() ) { return; }
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) { return; }

	$en  = function_exists( 'mx_is_english_page' ) && mx_is_english_page();
	$v   = mx_ytp_latest();
	$ch  = 'https://www.youtube.com/@' . MX_YT_HANDLE;
	$url = $v['id'] ? 'https://www.youtube.com/watch?v=' . $v['id'] : $ch;
	$lab = $en ? 'New video' : 'Neues Video';
	$fall = $en ? 'Watch on YouTube' : 'Auf YouTube ansehen';
	$sub = $en ? 'Subscribe' : 'Abonnieren';
	$title = $v['id'] ? $v['title'] : $fall;

	echo '<style>'
	. '.mxyp{display:inline-flex;align-items:center;gap:10px;margin:0 14px 0 auto;padding:5px 6px 5px 6px;border-radius:999px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.16);max-width:560px;position:relative;font-size:13px;line-height:1.25}'
	. '.mxyp-v{display:flex;align-items:center;gap:9px;min-width:0;color:#fff!important;text-decoration:none!important}'
	. '.mxyp-th{position:relative;flex:0 0 auto;width:58px;height:33px;border-radius:999px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.5)}'
	. '.mxyp-th img{width:100%;height:100%;object-fit:cover;display:block;margin:0}'
	. '.mxyp-th:after{content:"";position:absolute;inset:0;background:rgba(0,0,0,.28) url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27%3E%3Cpath fill=%27%23fff%27 d=%27M8 5v14l11-7z%27/%3E%3C/svg%3E") center/16px no-repeat}'
	. '.mxyp-ph{background:linear-gradient(135deg,#e02424,#7c4dff)}'
	. '.mxyp-tx{display:flex;flex-direction:column;min-width:0}'
	. '.mxyp-l{display:flex;align-items:center;gap:6px;font-size:10px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#ffb3b3}'
	. '.mxyp-d{width:7px;height:7px;border-radius:50%;background:#ff2d2d;animation:mxypp 1.8s infinite}'
	. '@keyframes mxypp{0%{box-shadow:0 0 0 0 rgba(255,45,45,.7)}70%,100%{box-shadow:0 0 0 7px rgba(255,45,45,0)}}'
	. '.mxyp-t{font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:380px;color:#fff}'
	. '.mxyp a.mxyp-s{flex:0 0 auto;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00!important;text-decoration:none!important;font-weight:700;font-size:12px;padding:7px 14px;border-radius:999px}'
	. '.mxyp-p{display:contents}.mxyp a.mxyp-bc{display:none}'
	. '.mxyp a.mxyp-s:hover,.mxyp a.mxyp-bc:hover{filter:brightness(1.12)}'
	. '.mxyp-v:hover .mxyp-t{text-decoration:underline}'
	. '@media(max-width:921px){.mxyp{display:grid!important;grid-template-columns:minmax(0,1fr) auto;gap:8px!important;align-items:stretch!important;box-sizing:border-box;margin:10px 14px 8px!important;padding:0!important;background:none!important;border:0!important;border-radius:0!important;max-width:none}.mxyp .mxyp-p{display:grid;grid-template-columns:46px minmax(0,1fr) auto;grid-template-rows:auto auto;column-gap:8px;row-gap:3px;align-items:center;min-width:0;box-sizing:border-box;padding:6px 8px;border-radius:16px;background:linear-gradient(135deg,#1d1445,#0a061c);border:1px solid rgba(232,199,106,.45);box-shadow:inset 0 1px 0 rgba(255,255,255,.08),0 4px 14px rgba(0,0,0,.35)}.mxyp .mxyp-v,.mxyp .mxyp-tx{display:contents}.mxyp .mxyp-th{grid-column:1;grid-row:1/3;width:46px;height:34px;border-radius:10px}.mxyp .mxyp-l{grid-column:2;grid-row:1;white-space:nowrap;font-size:10px}.mxyp a.mxyp-s{grid-column:3;grid-row:1;font-size:11px;padding:4px 11px;line-height:1.3}.mxyp .mxyp-t{grid-column:2/4;grid-row:2;display:block!important;white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;max-width:none!important;font-size:13px;line-height:1.25}.mxyp a.mxyp-bc{display:flex;align-items:center;justify-content:center;box-sizing:border-box;padding:0 14px;border-radius:16px;background:linear-gradient(180deg,#f1dc9c,#d1ab56);color:#2a1c00!important;text-decoration:none!important;text-align:center;white-space:nowrap;border:1px solid rgba(255,255,255,.55);box-shadow:0 0 14px rgba(232,199,106,.4),inset 0 1px 0 rgba(255,255,255,.6)}.mxyp a.mxyp-bc .mxyp-bt{font-size:16px;font-weight:800;line-height:1.1}.mxyp a.mxyp-bc .mxyp-bs{display:none}}'
	. '@media(max-width:480px){.mxyp-t{max-width:110px}.mxyp-th{width:48px;height:28px}}'
	. '@media(prefers-reduced-motion:reduce){.mxyp-d{animation:none}}'
	. '</style>';

	$bc  = function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' );
	$mp  = function_exists( 'mxp_url' ) ? mxp_url() : $bc;
	$ysub = $en ? 'Subscribe on YouTube' : 'YouTube abonnieren';
	// Seit 1.818.0: statt der Video-Leiste zwei Knöpfe (BaseCamp, Mentor Portal) und ein Knopf zum Abonnieren. Die Video-Leiste bleibt im Code (versteckt), falls sie wiederkommen soll.
	echo '<div class="mxyp" id="mxyp" style="display:none"><a class="mxyp-b" href="' . esc_url( $bc ) . '">BaseCamp</a><a class="mxyp-b mp" href="' . esc_url( $mp ) . '">Mentor Portal</a>'
	. '<a class="mxyp-yt" href="' . esc_url( $ch . '?sub_confirmation=1' ) . '" target="_blank" rel="noopener"><span class="mxyp-ytd">&#9654;</span>' . esc_html( $ysub ) . '</a>'
	. '<span class="mxyp-alt" hidden><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a><i>' . esc_html( $lab ) . '</i><b>' . esc_html( $sub ) . '</b></span></div>';

	// Pille in die obere Header-Zeile verschieben (vor die Social-Icons), mobil unter das Logo.
	echo '<script>(function(){var p=document.getElementById("mxyp");if(!p)return;var d=document.querySelector("#ast-desktop-header .site-header-above-section-right");var row=null;function desk(){if(!d)return; if(!row){row=document.createElement("div");row.id="mxyp-row";row.style.cssText="display:flex;align-items:center;justify-content:flex-end;gap:inherit";  while(d.firstChild){row.appendChild(d.firstChild);}d.appendChild(row);} d.style.flexDirection="column";d.style.alignItems="flex-end";d.style.justifyContent="center";d.style.gap="10px"; p.style.cssText="display:inline-flex;margin:0;max-width:480px;position:static";d.appendChild(p); var sd=document.querySelector("#masthead .site-description");if(sd){sd.style.maxWidth="420px";}}function mob(){var t=document.querySelector("#ast-mobile-header");if(!t)return; p.style.cssText="display:flex;margin:10px auto;width:calc(100% - 28px);max-width:none;justify-content:space-between;position:static;box-sizing:border-box"; t.insertAdjacentElement("afterend",p);}function place(){if(window.matchMedia("(max-width:921px)").matches){mob();}else if(!window.__mxypLock){desk();}}place();window.addEventListener("resize",function(){clearTimeout(window.__mxyt);window.__mxyt=setTimeout(place,200);});})();</script>';
}
}
