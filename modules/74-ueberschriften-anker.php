<?php
/**
 * Überschriften-Anker für Google (ersetzt "Easy Table of Contents").
 * Jede Überschrift (H2 bis H4) in Beiträgen und Seiten bekommt eine feste Sprungmarke (id). Daraus kann Google
 * die Links "Springe zu ..." unter dem Suchergebnis machen. Es wird nichts angezeigt.
 * Außerdem wird das Plugin Easy Table of Contents überall stumm geschaltet, bis es gelöscht ist.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'the_content', function ( $html ) {
	if ( is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) { return $html; }
	if ( false === stripos( $html, '<h' ) ) { return $html; }
	$benutzt = array();
	if ( preg_match_all( '/\sid=["\']([^"\']+)["\']/i', $html, $m ) ) { foreach ( $m[1] as $i ) { $benutzt[ $i ] = true; } }
	$n = 0;
	return preg_replace_callback( '/<h([2-4])(\s[^>]*)?>(.*?)<\/h\1>/is', function ( $x ) use ( &$benutzt, &$n ) {
		$n++; $attr = isset( $x[2] ) ? $x[2] : '';
		if ( preg_match( '/\sid=["\'][^"\']+["\']/i', $attr ) ) { return $x[0]; }
		$txt = trim( wp_strip_all_tags( $x[3] ) ); if ( '' === $txt ) { return $x[0]; }
		$slug = sanitize_title( $txt ); if ( '' === $slug ) { $slug = 'abschnitt-' . $n; }
		$slug = substr( $slug, 0, 80 ); $basis = $slug; $k = 2;
		while ( isset( $benutzt[ $slug ] ) ) { $slug = $basis . '-' . $k++; }
		$benutzt[ $slug ] = true;
		return '<h' . $x[1] . $attr . ' id="' . esc_attr( $slug ) . '">' . $x[3] . '</h' . $x[1] . '>';
	}, $html );
}, 30 );

// Easy Table of Contents überall aus (Skripte, Stile, Inhalt), bis das Plugin gelöscht ist
add_filter( 'ez_toc_maybe_apply_the_content_filter', '__return_false', 99 );
add_filter( 'ez_toc_shortcode_enabled', '__return_false', 99 );
add_action( 'wp_enqueue_scripts', function () {
	foreach ( array( wp_scripts(), wp_styles() ) as $obj ) {
		foreach ( array_keys( (array) $obj->registered ) as $h ) {
			if ( 0 === strpos( $h, 'ez-toc' ) || 0 === strpos( $h, 'ez_toc' ) ) { $obj instanceof WP_Scripts ? wp_dequeue_script( $h ) : wp_dequeue_style( $h ); }
		}
	}
}, 100 );
add_action( 'wp_head', function () { echo '<style>#ez-toc-container,.ez-toc-container,.ez-toc-widget-container{display:none!important}</style>'; }, 99 );

// Rank Math: den Test "Inhaltsverzeichnis" abstellen (wir nutzen unsichtbare Sprungmarken statt eines Verzeichnisses)
add_filter( 'rank_math/researches/tests', function ( $tests ) {
	if ( ! is_array( $tests ) ) { return $tests; }
	if ( isset( $tests['contentHasTOC'] ) ) { unset( $tests['contentHasTOC'] ); return $tests; }
	return array_values( array_diff( $tests, array( 'contentHasTOC' ) ) );
}, 99 );
