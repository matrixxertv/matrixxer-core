<?php
/* Matrixxer Core – Modul: Englisch: Menü und Erkennung */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Sprache DE/EN - alles in einem Snippet (v5: Archive englischer Kategorien zeigen jetzt das englische Menue)
 *
 * 1) Automatischer Menue-Wechsel: zeigt auf englischen Seiten das "Englisches Menü"
 *    statt des normalen deutschen Hauptmenues - und umgekehrt auf allen anderen Seiten.
 *    Gilt jetzt fuer das Desktop-Menue UND das mobile Menue (Handy).
 *
 * 2) Sprache im HTML-Tag: englische Seiten bekommen lang="en-US" (statt Deutsch).
 *
 * 3) hreflang-Tags: verknuepfen die deutsche und die englische Version einer Seite fuer Google.
 *
 * Als englisch gilt eine Seite/ein Beitrag, wenn mindestens eins davon zutrifft:
 *  - sie steht im WordPress-Menue "Englisches Menü"
 *  - sie wurde mit dem Plugin "Matrixxer EN-Uebersetzer" als englische Version angelegt
 *  - sie liegt in der Beitragskategorie "English"
 *  - ihr Pfad steht rechts in mx_lang_pairs() oder in mx_extra_english_paths()
 *  - ihr Pfad endet auf -en (z. B. /newsletter-en/, /flux-en/) - neue Seiten mit dieser
 *    Endung werden automatisch als englisch erkannt
 */

// --- Gemeinsame Hilfsfunktionen ---------------------------------------------

// IDs aller Seiten, die im Menue "Englisches Menü" stehen (einmal pro Seitenaufruf berechnet).
function mx_english_page_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids          = array();
	$english_menu = wp_get_nav_menu_object( 'Englisches Menü' );
	if ( $english_menu ) {
		$items = wp_get_nav_menu_items( $english_menu );
		if ( $items ) {
			$host = wp_parse_url( home_url(), PHP_URL_HOST );
			foreach ( $items as $item ) {
				// Nur echte Seiten/Beitraege zaehlen. Kategorien, Produktkategorien und Platzhalter-Links
				// haben eine eigene ID, die zufaellig mit einer Seiten-ID uebereinstimmen kann.
				if ( 'post_type' === $item->type ) {
					$ids[] = (int) $item->object_id;
				} elseif ( 'custom' === $item->type && ! empty( $item->url ) ) {
					// Als eigener Link eingetragene interne Seite: ueber die Adresse zuordnen
					$u = wp_parse_url( $item->url );
					if ( ! empty( $u['host'] ) && $u['host'] === $host ) {
						$pid = url_to_postid( $item->url );
						if ( $pid ) {
							$ids[] = (int) $pid;
						}
					}
				}
			}
			$ids = array_values( array_unique( array_filter( $ids ) ) );
		}
	}
	return $ids;
}

// Von Hand angelegte englische Seiten, die weder im Menue noch im Plugin stehen
// (z. B. Kurs- und Mitgliedschaftsseiten). Einfach den Pfad eintragen.
function mx_extra_english_paths() {
	return array(
		'/kurs/what-is-the-matrix-free-beginner-seminar/',
		'/mitgliedschaft/flux-essence-changenow/',
		'/mitgliedschaft/access-flux-transmission-light-reset/',
		'/newsletter-en/',
		'/matrixxer-mobile-app-2/',
	);
}

function mx_is_english_page() {
	static $result = null;
	if ( null !== $result ) {
		return $result;
	}
	$result     = false;
	$current_id = (int) get_queried_object_id();

	// 0) Archive: englische Blog-Kategorien (inkl. Unterkategorien), englische Produktkategorien, Tags dazu
	$en_cats  = array( 'english', 'flux-channeling-english', 'ufos-aliens-english', 'matrixxer-youtube-blog-english' );
	$en_pcats = array( 'energy-essences', 'flux-transmissions' );
	if ( is_category() || is_tax( 'product_cat' ) ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) && isset( $term->term_id ) ) {
			$list  = is_category() ? $en_cats : $en_pcats;
			$taxon = is_category() ? 'category' : 'product_cat';
			$ids   = array_merge( array( (int) $term->term_id ), array_map( 'intval', get_ancestors( (int) $term->term_id, $taxon, 'taxonomy' ) ) );
			foreach ( $ids as $tid ) {
				$t = get_term( $tid, $taxon );
				if ( $t && ! is_wp_error( $t ) && in_array( $t->slug, $list, true ) ) {
					$result = true;
					return $result;
				}
			}
		}
	}

	if ( $current_id && is_singular() ) {
		// 1) im Menue "Englisches Menü"
		if ( in_array( $current_id, mx_english_page_ids(), true ) ) {
			$result = true;
			return $result;
		}
		// 2) vom Uebersetzer-Plugin angelegte englische Version
		if ( get_post_meta( $current_id, '_mxtr_source', true ) ) {
			$result = true;
			return $result;
		}
		// 3) Beitrag in der Kategorie "English"
		if ( is_singular( 'post' ) && has_category( 'english', $current_id ) ) {
			$result = true;
			return $result;
		}
	}

	// 4) Pfad steht in der Liste (hreflang-Paare rechts oder Zusatzliste)
	$path = mx_current_path();
	if ( in_array( $path, mx_extra_english_paths(), true ) || in_array( $path, mx_lang_pairs(), true ) ) {
		$result = true;
	} elseif ( preg_match( '#-en/$#', $path ) ) {
		// Pfad endet auf "-en" (z. B. /newsletter-en/)
		$result = true;
	}
	return $result;
}

// --- 1) Automatischer Menue-Wechsel -----------------------------------------

add_filter( 'wp_nav_menu_args', function ( $args ) {
	// Desktop ("primary") und Handy ("mobile_menu") - Footer & Co. bleiben unberuehrt
	$locations = array( 'primary', 'mobile_menu' );
	if ( empty( $args['theme_location'] ) || ! in_array( $args['theme_location'], $locations, true ) ) {
		return $args;
	}

	$english_menu = wp_get_nav_menu_object( 'Englisches Menü' );
	if ( ! $english_menu ) {
		return $args;
	}

	if ( mx_is_english_page() ) {
		$args['menu'] = $english_menu;
	}

	return $args;
}, 20 );

// --- 2) Sprache im HTML-Tag -------------------------------------------------

add_filter( 'language_attributes', function ( $output ) {
	if ( is_admin() ) {
		return $output;
	}
	if ( mx_is_english_page() ) {
		return preg_replace( '/lang="[^"]*"/', 'lang="en-US"', $output );
	}
	return $output;
} );

// --- 3) hreflang-Tags (Deutsch <-> Englisch) --------------------------------

function mx_lang_pairs() {
	$pairs = array(
		'/'                                      => '/home-en/',
		'/kostenlose-angebote/'                  => '/free-offers/',
		'/matrixxer-energie-essenzen/'           => '/matrixxer-energy-essences/',
		'/essenzen-informationen/'               => '/essences-information/',
		'/welche-essenz-passt-zu-mir/'           => '/which-essence-is-right-for-me/',
		'/essenzen-masterprotokoll/'             => '/essences-master-protocol/',
		'/rezensionen/'                          => '/testimonials/',
		'/flux/'                                 => '/flux-en/',
		'/spiritualitaet-fuer-anfaenger/'        => '/spirituality-for-beginners-2/',
		'/spirituelle-filme-spirituelle-serien/' => '/spiritual-movies-spiritual-series-2/',
		'/about-us-die-matrixxer/'               => '/about-the-matrixxer/',
		'/matrixxer-rebel-base-43/'              => '/matrixxer-rebel-base-43-2/',
		'/matrixxer-fotos-fotogalerie/'          => '/matrixxer-photos-and-personal-life/',
		'/jonathan-spirituelle-buecher/'         => '/jonathans-spiritual-books/',
		'/matrixxer-mobile-app/'                 => '/matrixxer-mobile-app-2/',
		'/newsletter/'                           => '/newsletter-en/',
	);
	// Das Plugin "Matrixxer EN-Uebersetzer" ergaenzt hier automatisch neue Seitenpaare.
	return apply_filters( 'mx_lang_pairs', $pairs );
}

function mx_current_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$path = wp_parse_url( $uri, PHP_URL_PATH );
	return trailingslashit( $path ? $path : '/' );
}

add_action( 'wp_head', function () {
	$path  = mx_current_path();
	$pairs = mx_lang_pairs();
	$de    = null;
	$en    = null;
	if ( isset( $pairs[ $path ] ) ) {
		$de = $path;
		$en = $pairs[ $path ];
	} else {
		$found = array_search( $path, $pairs, true );
		if ( false !== $found ) {
			$de = $found;
			$en = $path;
		}
	}
	if ( ! $de || ! $en ) {
		return;
	}
	$base = untrailingslashit( home_url() );
	echo '<link rel="alternate" hreflang="de" href="' . esc_url( $base . $de ) . '" />' . "\n";
	echo '<link rel="alternate" hreflang="en" href="' . esc_url( $base . $en ) . '" />' . "\n";
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $base . $de ) . '" />' . "\n";
}, 5 );
