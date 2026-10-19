<?php
/* Matrixxer Core – Modul: Englisch: Header */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Englischer Header
 *
 * Auf englischen Seiten (deutsche bleiben unveraendert):
 *  - Untertitel unter "Matrixxer Academy" auf Englisch
 *  - Logo und Titel fuehren auf die englische Startseite (/home-en/)
 *  - Breadcrumb-Link "Home" fuehrt auf die englische Startseite
 *  - Flaggen: Deutsch fuehrt auf die deutsche Version der aktuellen Seite (auch auf deutschen Seiten korrekt)
 *  - Kleine Texte (Suche, Menue-Schalter, Barrierefreiheit) auf Englisch
 *
 * Voraussetzung: Das Snippet "MENÜ DE EN" (v2) ist aktiv (liefert mx_is_english_page).
 */

function mx_header_to_english( $html ) {
	$en_home = home_url( '/home-en/' );

	// Logo + Seitentitel im Header: Link auf englische Startseite (nur innerhalb des Headers)
	$html = preg_replace_callback(
		'#<header\b[^>]*id="masthead".*?</header>#s',
		function ( $m ) use ( $en_home ) {
			$out = preg_replace( '#href="https?://(?:www\.)?matrixxer\.com/?"#', 'href="' . esc_url( $en_home ) . '"', $m[0] );
			// APP-Button: englische App-Seite
			return str_replace(
				'href="https://matrixxer.com/matrixxer-mobile-app/"',
				'href="' . esc_url( home_url( '/matrixxer-mobile-app-2/' ) ) . '"',
				$out
			);
		},
		$html,
		1
	);

	// Breadcrumb "Home"
	$html = preg_replace(
		'#(<nav[^>]*rank-math-breadcrumb[^>]*><p><a href=")https?://(?:www\.)?matrixxer\.com/?(")#',
		'$1' . esc_url( $en_home ) . '$2',
		$html,
		1
	);

	// Texte
	$html = str_replace(
		array(
			'Die Matrix, Astralreisen, Luzides Träumen, Zirbeldrüse, Bewusstseinserweiterung',
			'Zum Inhalt springen',
			'Primäre Website-Navigation',
			'Menü umschalten',
			'Suche übermitteln',
			'aria-label="Suchen"',
			'>Suchen<',
		),
		array(
			'The Matrix, Astral Projection, Lucid Dreaming, Pineal Gland, Consciousness Expansion',
			'Skip to content',
			'Primary site navigation',
			'Toggle menu',
			'Submit search',
			'aria-label="Search"',
			'>Search<',
		),
		$html
	);

	return mx_switcher_fix( $html );
}


/**
 * Sprachumschalter (Flaggen): Deutsch -> deutsches Gegenstueck, English -> englisches Gegenstueck.
 */
function mx_switcher_urls() {
	$is_en = function_exists( 'mx_is_english_page' ) && mx_is_english_page();
	$id    = (int) get_queried_object_id();
	$de    = '';
	$en    = '';

	if ( $id ) {
		if ( $is_en ) {
			$src = (int) get_post_meta( $id, '_mxtr_source', true );
			if ( $src ) {
				$de = get_permalink( $src );
			}
		} else {
			$twin = (int) get_post_meta( $id, '_mxtr_twin', true );
			if ( $twin ) {
				$en = get_permalink( $twin );
			}
		}
	}

	// Paarliste aus dem Menue-Snippet (deutscher Pfad => englischer Pfad)
	if ( function_exists( 'mx_lang_pairs' ) ) {
		$req = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH );
		$cur = trim( (string) $req, '/' );
		foreach ( mx_lang_pairs() as $d => $e ) {
			if ( $is_en && ! $de && trim( $e, '/' ) === $cur ) {
				$de = home_url( $d );
			}
			if ( ! $is_en && ! $en && trim( $d, '/' ) === $cur ) {
				$en = home_url( $e );
			}
		}
	}

	return array(
		'de' => $de ? $de : home_url( '/' ),
		'en' => $en ? $en : home_url( '/home-en/' ),
	);
}

function mx_switcher_fix( $html ) {
	$u = isset( $GLOBALS['mx_switcher_urls'] ) ? $GLOBALS['mx_switcher_urls'] : mx_switcher_urls();
	$is_en = function_exists( 'mx_is_english_page' ) && mx_is_english_page();
	return preg_replace_callback(
		'#<a href="[^"]*"(\s+aria-label="(German|English)")#',
		function ( $m ) use ( $u, $is_en ) {
			if ( 'German' === $m[2] ) {
				$url = $u['de'];
			} else {
				$url = $is_en ? $u['en_self'] : $u['en'];
			}
			return '<a href="' . esc_url( $url ) . '"' . $m[1];
		},
		$html
	);
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() ) {
		return;
	}
	$u            = mx_switcher_urls();
	$u['en_self'] = home_url( '/home-en/' );
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) {
		// englische Seite: englische Flagge bleibt auf der aktuellen Seite
		$cur          = ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '/' );
		$u['en_self'] = esc_url_raw( $cur );
		$GLOBALS['mx_switcher_urls'] = $u;
		ob_start( 'mx_header_to_english' );
	} elseif ( function_exists( 'mx_is_english_page' ) ) {
		// deutsche Seite: nur Flaggen anpassen
		$GLOBALS['mx_switcher_urls'] = $u;
		ob_start( 'mx_switcher_fix' );
	}
}, 22 );
