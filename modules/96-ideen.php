<?php
/**
 * Matrixxer Core: Ideen für die Community (Präfix mxid_).
 * Eigenes kleines Formular unten auf der BaseCamp-Startseite. Die Ideen erscheinen im Admin als eigene Kachel „Ideen“ (nur Anzeige).
 * Unabhängig vom Support-Formular, das bleibt wie es ist.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	register_post_type( 'mx_idee', array( 'labels' => array( 'name' => 'Ideen', 'singular_name' => 'Idee', 'menu_name' => 'Ideen', 'all_items' => 'Alle Ideen', 'edit_item' => 'Idee ansehen', 'not_found' => 'Noch keine Ideen eingereicht.' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-lightbulb', 'menu_position' => 59, 'supports' => array( 'title', 'editor' ), 'capability_type' => 'post', 'capabilities' => array( 'create_posts' => 'do_not_allow' ), 'map_meta_cap' => true ) );
} );

// Liste: nur Anzeige (voller Text, Absender, Datum), kein Bearbeiten
add_filter( 'manage_mx_idee_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'] ?? '', 'mxid_text' => 'Idee', 'mxid_von' => 'Von', 'date' => 'Datum' ); } );
add_action( 'manage_mx_idee_posts_custom_column', function ( $col, $id ) {
	if ( 'mxid_text' === $col ) { echo ( 'hilfe' === get_post_meta( $id, 'mxid_art', true ) ? '<strong style="color:#b8302f">🙋 Hilfe-Anfrage</strong>' : '' ) . '<div style="max-width:720px;white-space:pre-wrap">' . esc_html( get_post_field( 'post_content', $id ) ) . '</div>'; }
	if ( 'mxid_von' === $col ) {
		$u = (int) get_post_meta( $id, 'mxid_uid', true ); $n = (string) get_post_meta( $id, 'mxid_name', true ); $m = (string) get_post_meta( $id, 'mxid_mail', true );
		echo esc_html( $n ) . ( $m ? '<br><a href="mailto:' . esc_attr( $m ) . '">' . esc_html( $m ) . '</a>' : '' ) . ( $u ? '<br><span class="description">Mitglied</span>' : '' );
	}
}, 10, 2 );
add_filter( 'post_row_actions', function ( $a, $p ) { if ( 'mx_idee' === $p->post_type ) { unset( $a['edit'], $a['inline hide-if-no-js'], $a['view'] ); } return $a; }, 10, 2 );
add_filter( 'bulk_actions-edit-mx_idee', function ( $a ) { unset( $a['edit'] ); return $a; } );

// Einreichen
add_action( 'admin_post_mxid_senden', 'mxid_senden' );
function mxid_senden() {
	$ziel = wp_get_referer() ?: home_url( '/community/' ); $ziel = remove_query_arg( 'idee', $ziel ); $ajax = ! empty( $_POST['ajax'] );
	$ende = function ( $ok, $code ) use ( $ziel, $ajax ) { if ( $ajax ) { wp_send_json( array( 'ok' => $ok, 'code' => $code ) ); } wp_safe_redirect( add_query_arg( 'idee', $code, $ziel ) . '#mxid' ); exit; };
	$uid = get_current_user_id(); if ( ! $uid ) { $ende( false, 'login' ); }
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mxid'] ?? '' ) ), 'mxid' ) ) { $ende( false, 'fehler' ); }
	if ( ! empty( $_POST['mxid_website'] ) ) { $ende( true, 'ok' ); } // Honigtopf
	$t = trim( sanitize_textarea_field( wp_unslash( $_POST['mxid_text'] ?? '' ) ) );
	if ( mb_strlen( $t ) < 5 ) { $ende( false, 'leer' ); }
	$t = mb_substr( $t, 0, 1500 );
	$heute = (int) get_user_meta( $uid, 'mxid_n_' . wp_date( 'Ymd' ), true );
	if ( $heute >= 5 ) { $ende( false, 'zuviel' ); }
	update_user_meta( $uid, 'mxid_n_' . wp_date( 'Ymd' ), $heute + 1 );
	$u = get_userdata( $uid );
	$hilfe = 'hilfe' === sanitize_key( wp_unslash( $_POST['mxid_art'] ?? '' ) ); // aus „Hilfe & Ideen“ in den Einstellungen: als Hilfe-Anfrage kennzeichnen
	$id = wp_insert_post( array( 'post_type' => 'mx_idee', 'post_status' => 'publish', 'post_title' => ( $hilfe ? 'Hilfe: ' : '' ) . mb_substr( preg_replace( '/\s+/', ' ', $t ), 0, 70 ), 'post_content' => $t ) );
	if ( ! $id || is_wp_error( $id ) ) { $ende( false, 'fehler' ); }
	if ( $hilfe ) { update_post_meta( $id, 'mxid_art', 'hilfe' ); }
	update_post_meta( $id, 'mxid_uid', $uid ); update_post_meta( $id, 'mxid_name', $u ? ( $u->first_name ?: $u->display_name ) : '' ); update_post_meta( $id, 'mxid_mail', $u ? $u->user_email : '' );
	$ende( true, 'ok' );
}

// Der Kasten unten auf der BaseCamp-Startseite

function mxid_anzahl() { return post_type_exists( 'mx_idee' ) ? (int) ( wp_count_posts( 'mx_idee' )->publish ?? 0 ) : 0; }
