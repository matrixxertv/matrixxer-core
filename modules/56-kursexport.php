<?php
// Kurs-Export: alle Abschnitte und Lektionen eines Kurses als Textdatei, nur fuer Admins.
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_management_page( 'Kurs-Export', 'Kurs-Export', 'manage_options', 'mxke', 'mxke_seite' );
} );

function mxke_kurse() {
	return get_posts( array( 'post_type' => 'mx_kurs', 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
}

function mxke_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>Kurs-Export</h1><p>Wähle einen Kurs. Du bekommst eine Textdatei mit allen Abschnitten und Lektionen (ohne Videos). Die Datei kannst du Claude zum Aufarbeiten geben.</p>';
	if ( ! post_type_exists( 'mx_kurs' ) ) { echo '<p><b>Das Kurssystem wurde nicht gefunden.</b></p></div>'; return; }
	$k = mxke_kurse();
	if ( ! $k ) { echo '<p>Keine Kurse gefunden.</p></div>'; return; }
	echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>Kurs</th><th>Lektionen</th><th></th></tr></thead><tbody>';
	foreach ( $k as $c ) {
		$n = count( mxke_lektionen( $c->ID ) );
		$u = wp_nonce_url( admin_url( 'admin-post.php?action=mxke_dl&kurs=' . (int) $c->ID ), 'mxke_dl' );
		echo '<tr><td>' . esc_html( $c->post_title ) . '</td><td>' . (int) $n . '</td><td><a class="button button-primary" href="' . esc_url( $u ) . '">Als Datei laden</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

function mxke_lektionen( $kurs ) {
	return get_posts( array(
		'post_type' => 'mx_lektion', 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => -1,
		'meta_key' => '_mxk_kurs', 'meta_value' => (int) $kurs, 'suppress_filters' => true,
	) );
}

function mxke_text( $html ) {
	$html = preg_replace( '/<!--.*?-->/s', '', (string) $html );
	$html = preg_replace( '#<(script|style|iframe|video|audio)\b.*?</\1>#is', '', $html );
	$html = strip_shortcodes( $html );
	$html = preg_replace( '#<h([1-6])[^>]*>(.*?)</h\1>#is', "\n\n### $2\n\n", $html );
	$html = preg_replace( '#<li[^>]*>#i', "\n- ", $html );
	$html = preg_replace( '#<br\s*/?>#i', "\n", $html );
	$html = preg_replace( '#</(p|div|ul|ol|blockquote|tr)>#i', "\n\n", $html );
	$html = wp_strip_all_tags( $html );
	$html = html_entity_decode( $html, ENT_QUOTES, 'UTF-8' );
	$html = preg_replace( "/[ \t]+\n/", "\n", $html );
	$html = preg_replace( "/\n{3,}/", "\n\n", $html );
	return trim( $html );
}

add_action( 'admin_post_mxke_dl', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxke_dl' );
	$kid = (int) ( $_GET['kurs'] ?? 0 );
	$kurs = get_post( $kid );
	if ( ! $kurs || 'mx_kurs' !== $kurs->post_type ) { wp_die( 'Kurs nicht gefunden.' ); }
	@set_time_limit( 120 );
	$les = mxke_lektionen( $kid );
	usort( $les, function ( $a, $b ) { $x = (int) get_post_meta( $a->ID, '_mxk_reihe', true ); $y = (int) get_post_meta( $b->ID, '_mxk_reihe', true ); return $x === $y ? $a->ID - $b->ID : $x - $y; } );
	$nach = array();
	foreach ( $les as $l ) { $nach[ (string) get_post_meta( $l->ID, '_mxk_abschnitt', true ) ][] = $l; }

	$o = '# ' . $kurs->post_title . "\n\n";
	$o .= 'Beschreibung:' . "\n" . mxke_text( $kurs->post_content ) . "\n\n";
	$o .= 'Lektionen gesamt: ' . count( $les ) . "\n\n---\n\n";
	$nr = 0; $gesehen = array();
	$block = function ( $titel, $liste ) use ( &$o, &$nr, &$gesehen ) {
		$o .= '## ' . $titel . "\n\n";
		foreach ( (array) $liste as $l ) {
			$nr++; $gesehen[ $l->ID ] = 1;
			$o .= '### ' . $nr . '. ' . $l->post_title . ( 'publish' === $l->post_status ? '' : ' [' . $l->post_status . ']' ) . "\n\n";
			$t = mxke_text( $l->post_content );
			$o .= ( '' !== $t ? $t : '(kein Text, vermutlich nur Video)' ) . "\n\n";
		}
		$o .= "---\n\n";
	};
	foreach ( $nach as $titel => $liste ) { $block( '' !== $titel ? $titel : 'Ohne Abschnitt', $liste ); }

	$name = sanitize_file_name( $kurs->post_name ?: 'kurs' ) . '-export.txt';
	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	echo $o; // phpcs:ignore
	exit;
} );
