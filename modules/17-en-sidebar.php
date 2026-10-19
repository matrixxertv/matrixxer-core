<?php
/* Matrixxer Core – Modul: Englisch: Sidebar */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Englische Sidebar (v4 - aufgeraeumt)
 *
 * Auf englischen Seiten wird die ganze deutsche Sidebar durch EINEN klaren Block ersetzt
 * (deutsche Seiten bleiben unveraendert, Widgets im Backend muessen nicht angefasst werden):
 *   1) YouTube: Vorschaubild + ein Button
 *   2) Topics: die englischen Kategorien (automatisch, mit Anzahl der Artikel)
 *   3) Free offers: drei kurze Links
 *   4) Newsletter: Bild + ein Button zur englischen Newsletter-Seite
 *
 * Passt sich automatisch an: dunkel auf Blog/Kategorien/Archiven/Suche, hell auf Einzelseiten.
 * Voraussetzung: Menue-Snippet (liefert mx_is_english_page).
 * Dieses Snippet ersetzt die "Englische Sidebar" v2/v3 - die alte bitte deaktivieren.
 */
if ( ! function_exists( 'mx_sb4_to_english' ) ) {

	function mx_sb4_offers() {
		return array(
			array( '/kurs/what-is-the-matrix-free-beginner-seminar/', 'What is the Matrix? (free course)' ),
			array( '/mitgliedschaft/flux-essence-changenow/', 'ChangeNow (free essence)' ),
			array( '/mitgliedschaft/access-flux-transmission-light-reset/', 'FLUX Light Reset (free)' ),
		);
	}

	function mx_sb4_css() {
		return '<style id="mxs-css">
#secondary .mxs{display:grid;gap:16px}
#secondary .mxs-card{border-radius:18px;padding:16px;background:#f6f4ff;border:1px solid #e3def2;color:#1c1b3a}
#secondary .mxs-h{margin:0 0 12px;font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#1c1b3a;line-height:1.3}
#secondary .mxs-yt{padding:12px}
#secondary .mxs-yt img{display:block;width:100%;height:auto;border-radius:12px;margin:0 0 12px}
#secondary .mxs-btn{display:block;text-align:center;background:linear-gradient(135deg,#d03a38,#a62523);color:#fff!important;font-weight:700;font-size:14px;line-height:1.3;padding:11px 14px;border-radius:999px;text-decoration:none!important;box-shadow:0 6px 16px rgba(184,48,47,.3)}
#secondary .mxs-btn:hover{filter:brightness(1.1)}
#secondary .mxs-sub{margin:8px 0 0;text-align:center;font-size:12px;color:#6b6788}
#secondary .mxs-chips{display:flex;flex-wrap:wrap;gap:8px}
#secondary .mxs-chips a{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:#fff;border:1px solid #d9d2f2;color:#1c1b3a;font-size:13px;font-weight:600;line-height:1.2;text-decoration:none}
#secondary .mxs-chips a:hover{border-color:#7c4dff;color:#7c4dff}
#secondary .mxs-chips small{font-size:11px;font-weight:700;color:#8a84ad}
#secondary .mxs-links{list-style:none;margin:0;padding:0}
#secondary .mxs-links li{margin:0;padding:0;border-bottom:1px solid #e3def2}
#secondary .mxs-links li:last-child{border-bottom:0}
#secondary .mxs-links a{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 2px;font-size:14px;font-weight:600;line-height:1.35;color:#1c1b3a;text-decoration:none}
#secondary .mxs-links a:after{content:"\2192";color:#b83a2e;flex:none}
#secondary .mxs-links a:hover{color:#b83a2e}
#secondary .mxs-topics a:after{display:none}
#secondary .mxs-topics a{padding:8px 2px;font-weight:600}
#secondary .mxs-topics small{flex:none;font-size:11px;font-weight:700;color:#8a84ad;background:#fff;border:1px solid #d9d2f2;border-radius:999px;padding:2px 9px}
#secondary .mxs-nl{padding:12px}
#secondary .mxs-nl-img{display:block;margin:0 0 12px}
#secondary .mxs-nl-img img{display:block;width:100%;height:auto;border-radius:12px}
/* Dunkle Variante auf Blog, Kategorien, Archiven, Suche */
body:is(.blog,.archive,.search) #secondary .mxs-card{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.14);color:#e6e1ff}
body:is(.blog,.archive,.search) #secondary .mxs-h{color:#fff}
body:is(.blog,.archive,.search) #secondary .mxs-sub{color:#a79fd0}
body:is(.blog,.archive,.search) #secondary .mxs-chips a{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.2);color:#e6e1ff}
body:is(.blog,.archive,.search) #secondary .mxs-chips a:hover{border-color:#cdb8ff;color:#fff}
body:is(.blog,.archive,.search) #secondary .mxs-chips small{color:#a79fd0}
body:is(.blog,.archive,.search) #secondary .mxs-links li{border-bottom-color:rgba(255,255,255,.12)}
body:is(.blog,.archive,.search) #secondary .mxs-links a{color:#e6e1ff}
body:is(.blog,.archive,.search) #secondary .mxs-links a:after{color:#ff9d9a}
body:is(.blog,.archive,.search) #secondary .mxs-links a:hover{color:#fff}
body:is(.blog,.archive,.search) #secondary .mxs-topics small{color:#d8d1f5;background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.2)}
</style>';
	}

	function mx_sb4_block( $yt_img, $yt_url ) {
		$h = mx_sb4_css() . '<div class="mxs">';

		// 1) YouTube
		$h .= '<div class="mxs-card mxs-yt">';
		if ( $yt_img ) {
			$h .= '<a href="' . esc_url( $yt_url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $yt_img ) . '" alt="Matrixxer on YouTube" loading="lazy"></a>';
		}
		$h .= '<a class="mxs-btn" href="' . esc_url( $yt_url ) . '" target="_blank" rel="noopener">Watch on YouTube</a><p class="mxs-sub">English audio &amp; subtitles</p></div>';

		// 2) Topics = englische Kategorien
		$parent = get_category_by_slug( 'english' );
		if ( $parent ) {
			$cats = get_categories( array( 'parent' => $parent->term_id, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
			if ( $cats ) {
				$h .= '<div class="mxs-card"><p class="mxs-h">Topics</p><ul class="mxs-links mxs-topics">';
				foreach ( $cats as $c ) {
					$h .= '<li><a href="' . esc_url( get_category_link( $c ) ) . '"><span>' . esc_html( html_entity_decode( $c->name ) ) . '</span><small>' . (int) $c->count . '</small></a></li>';
				}
				$h .= '</ul></div>';
			}
		}

		// 3) Free offers
		$h .= '<div class="mxs-card"><p class="mxs-h">Free offers</p><ul class="mxs-links">';
		foreach ( mx_sb4_offers() as $o ) {
			$h .= '<li><a href="' . esc_url( home_url( $o[0] ) ) . '">' . esc_html( $o[1] ) . '</a></li>';
		}
		$h .= '</ul></div>';

		// 4) Newsletter: nur Bild + Button
		$nl_url = home_url( '/newsletter-en/' );
		$h .= '<div class="mxs-card mxs-nl"><a class="mxs-nl-img" href="' . esc_url( $nl_url ) . '"><img src="' . esc_url( home_url( '/wp-content/uploads/2026/10/newsletter-cover.jpg' ) ) . '" alt="Newsletter" loading="lazy"></a><a class="mxs-btn" href="' . esc_url( $nl_url ) . '">Join the newsletter</a></div>';

		return $h . '</div>';
	}

	function mx_sb4_to_english( $html ) {
		if ( false === strpos( $html, 'id="secondary"' ) ) {
			return $html;
		}

		// Vorschaubild der YouTube-Box aus dem vorhandenen Widget uebernehmen
		$yt_img = '';
		if ( preg_match( '#widget_media_image.*?<img[^>]+?(?:data-src|src)="(https?://[^"]+)"#s', $html, $m ) ) {
			$yt_img = $m[1];
		}
		$yt_url = 'https://www.youtube.com/@Matrixxer?sub_confirmation=1';

		$block = mx_sb4_block( $yt_img, $yt_url );

		// Alle Widgets (aside) im sidebar-main durch den neuen Block ersetzen
		$new = preg_replace_callback(
			'#(<div class="sidebar-main"[^>]*>)((?:\s|<!--.*?-->|<aside\b.*?</aside>)+)#s',
			function ( $mm ) use ( $block ) {
				return $mm[1] . $block;
			},
			$html,
			1
		);
		return $new ? $new : $html;
	}

	add_action( 'template_redirect', function () {
		if ( is_admin() || is_feed() || ! function_exists( 'mx_is_english_page' ) || ! mx_is_english_page() ) {
			return;
		}
		ob_start( 'mx_sb4_to_english' );
	}, 21 );
}
