<?php
/**
 * Matrixxer: Deutscher Blog ohne englische Artikel.
 * Blenden die Artikel der englischen Kategorien in der Blog-Uebersicht, in Archiven (Tags, Datum, Autor) und in der Suche aus.
 * Englische Kategorien selbst (z. B. /category/english/) zeigen weiterhin ihre Artikel.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) { return; }
	if ( ! ( $q->is_home() || $q->is_tag() || $q->is_date() || $q->is_author() || $q->is_search() || $q->is_category() ) ) { return; }
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) { return; }
	$pt = $q->get( 'post_type' );
	if ( $pt && 'post' !== $pt && array( 'post' ) !== $pt ) { return; }
	$slugs = apply_filters( 'mxbl_en_kategorien', array( 'english', 'flux-channeling-english', 'ufos-aliens-english', 'matrixxer-youtube-blog-english' ) );
	$ids = array();
	foreach ( $slugs as $s ) {
		$t = get_term_by( 'slug', $s, 'category' );
		if ( $t && ! is_wp_error( $t ) ) { $ids[] = (int) $t->term_id; }
	}
	if ( ! $ids ) { return; }
	$tax = (array) $q->get( 'tax_query' );
	$tax[] = array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $ids, 'operator' => 'NOT IN', 'include_children' => true );
	$q->set( 'tax_query', $tax );
}, 20 );
