<?php
/* Matrixxer Core – Modul: Englisch: Shop */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Englischer Shop
 *
 * 1) Shortcode [mx_english_products] zeigt alle veroeffentlichten ENGLISCHEN Produkte (vom EN-Uebersetzer angelegt)
 *    als normales WooCommerce-Raster. Neue englische Produkte erscheinen automatisch.
 *    Optional: [mx_english_products category="energy-essences" columns="3"]
 * 2) Auf der Seite /matrixxer-shop/ wird das Raster automatisch unter dem Text eingefuegt
 *    (nur wenn der Shortcode dort nicht schon gezeigt wurde).
 * 3) Englische Produkte (vom EN-Uebersetzer angelegt oder in einer englischen Kategorie: energy-essences,
 *    flux-transmissions, online-courses) werden im deutschen Shop (/shop/), in Produktkategorien und in der Shop-Suche ausgeblendet,
 *    damit sich beide Sprachen nicht mischen.
 *
 * Ort: "Überall ausführen". Braucht WooCommerce und den EN-Uebersetzer (Meta _mxtr_source).
 */

// Englische Produktkategorien (Adresse/Slug). Produkte darin gelten ebenfalls als englisch,
// auch wenn sie von Hand angelegt wurden und nicht vom EN-Uebersetzer stammen.
function mx_english_product_cat_slugs() {
	return array( 'energy-essences', 'flux-transmissions', 'online-courses' );
}

function mx_english_product_ids( $category = '' ) {
	$base = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	);
	// a) vom EN-Uebersetzer angelegt
	$by_meta = get_posts( $base + array( 'meta_key' => '_mxtr_source' ) );
	// b) in einer englischen Kategorie
	$by_cat = get_posts( $base + array(
		'tax_query' => array(
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => mx_english_product_cat_slugs(),
			),
		),
	) );
	$ids = array_values( array_unique( array_merge( $by_meta, $by_cat ) ) );
	if ( $ids && $category ) {
		$ids = get_posts( $base + array(
			'post__in'  => $ids,
			'tax_query' => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'slug',
					'terms'    => array_map( 'trim', explode( ',', $category ) ),
				),
			),
		) );
	}
	if ( $ids ) {
		$ids = get_posts( $base + array( 'post__in' => $ids, 'orderby' => 'title', 'order' => 'ASC' ) );
	}
	return $ids;
}

add_shortcode( 'mx_english_products', function ( $atts ) {
	$atts = shortcode_atts( array( 'category' => '', 'columns' => '3' ), $atts, 'mx_english_products' );
	$ids  = mx_english_product_ids( $atts['category'] );
	// Merken, dass das Raster schon gezeigt wurde (damit die Automatik unten es nicht noch einmal anhaengt)
	$GLOBALS['mx_english_products_shown'] = true;
	if ( ! $ids ) {
		return '<p><em>New products are coming soon.</em></p>';
	}
	return do_shortcode( '[products ids="' . implode( ',', array_map( 'intval', $ids ) ) . '" columns="' . intval( $atts['columns'] ) . '" orderby="title" order="ASC" limit="-1"]' );
} );

// Raster automatisch unter den Text der englischen Shop-Seite setzen (nur wenn es noch nicht auf der Seite steht)
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( 'matrixxer-shop' !== get_post_field( 'post_name', get_the_ID() ) ) {
		return $content;
	}
	// Shortcode steht noch im Text, oder wurde schon ausgefuehrt (Shortcodes laufen vor dieser Stelle)
	if ( ! empty( $GLOBALS['mx_english_products_shown'] ) || has_shortcode( $content, 'mx_english_products' ) || has_shortcode( $content, 'products' ) ) {
		return $content;
	}
	return $content . do_shortcode( '[mx_english_products]' );
}, 20 );

// Englische Produkte aus dem deutschen Shop, den Kategorien und der Shop-Suche heraushalten
add_action( 'woocommerce_product_query', function ( $q ) {
	$meta   = (array) $q->get( 'meta_query' );
	$meta[] = array(
		'key'     => '_mxtr_source',
		'compare' => 'NOT EXISTS',
	);
	$q->set( 'meta_query', $meta );
	$tax   = (array) $q->get( 'tax_query' );
	$tax[] = array(
		'taxonomy' => 'product_cat',
		'field'    => 'slug',
		'terms'    => mx_english_product_cat_slugs(),
		'operator' => 'NOT IN',
	);
	$q->set( 'tax_query', $tax );
} );
