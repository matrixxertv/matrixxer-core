<?php
/**
 * Matrixxer Kursbereich: eigenes, schlankes Kurssystem (Kurse, Lektionen, gesperrte Inhalte, Fortschritt).
 * Ersetzt LifterLMS. Kein Bezahlsystem: Zugang kommt durch Digistore24-Kauf (WooCommerce-Bestellung),
 * kostenlose Anmeldung oder Vergabe von Hand.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'MXK_DB_VERSION', '1' );

// ===========================================================================
// 0) Hilfen
// ===========================================================================
function mxk_t( $name ) { global $wpdb; return $wpdb->prefix . 'mxk_' . $name; }

// Texte: deutsch oder englisch je nach Sprache des Kurses
function mxk_s( $de, $en, $kurs_id = 0 ) {
	return 'en' === mxk_lang( $kurs_id ) ? $en : $de;
}
function mxk_lang( $kurs_id = 0 ) {
	static $cache = array();
	if ( ! $kurs_id ) {
		$p = get_post();
		if ( $p && 'mx_lektion' === $p->post_type ) { $kurs_id = (int) get_post_meta( $p->ID, '_mxk_kurs', true ); }
		elseif ( $p && 'mx_kurs' === $p->post_type ) { $kurs_id = $p->ID; }
	}
	if ( ! $kurs_id ) { return 'de'; }
	if ( ! isset( $cache[ $kurs_id ] ) ) { $cache[ $kurs_id ] = 'en' === get_post_meta( $kurs_id, '_mxk_sprache', true ) ? 'en' : 'de'; }
	return $cache[ $kurs_id ];
}

// ===========================================================================
// 1) Datenbank-Tabellen (Zugang + Fortschritt)
// ===========================================================================
add_action( 'init', function () {
	if ( get_option( 'mxk_db_version' ) === MXK_DB_VERSION ) { return; }
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE " . mxk_t( 'zugang' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		kurs_id bigint(20) unsigned NOT NULL,
		quelle varchar(60) NOT NULL DEFAULT '',
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_kurs (user_id,kurs_id),
		KEY kurs_id (kurs_id)
	) $charset;" );
	dbDelta( "CREATE TABLE " . mxk_t( 'fortschritt' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		lektion_id bigint(20) unsigned NOT NULL,
		kurs_id bigint(20) unsigned NOT NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_lektion (user_id,lektion_id),
		KEY kurs_user (kurs_id,user_id)
	) $charset;" );
	update_option( 'mxk_db_version', MXK_DB_VERSION, false );
}, 1 );

// ===========================================================================
// 2) Beitragstypen: Kurs und Lektion
// ===========================================================================
function mxk_slug( $which ) {
	$def = array( 'kurs' => 'kurs-neu', 'lektion' => 'lektion-neu', 'bereich' => 'bereich-neu' );
	$v = get_option( 'mxk_slug_' . $which );
	return $v ? $v : $def[ $which ];
}

add_action( 'init', function () {
	register_post_type( 'mx_kurs', array(
		'labels' => array( 'name' => 'Kurse', 'singular_name' => 'Kurs', 'add_new' => 'Neuer Kurs', 'add_new_item' => 'Neuen Kurs anlegen', 'edit_item' => 'Kurs bearbeiten', 'menu_name' => 'Kursbereich', 'all_items' => 'Alle Kurse' ),
		'public' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-welcome-learn-more', 'menu_position' => 26,
		'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt' ), 'has_archive' => false,
		'rewrite' => array( 'slug' => mxk_slug( 'kurs' ), 'with_front' => false ),
	) );
	register_post_type( 'mx_lektion', array(
		'labels' => array( 'name' => 'Lektionen', 'singular_name' => 'Lektion', 'add_new' => 'Neue Lektion', 'add_new_item' => 'Neue Lektion anlegen', 'edit_item' => 'Lektion bearbeiten', 'all_items' => 'Alle Lektionen' ),
		'public' => true, 'exclude_from_search' => true, 'show_in_rest' => true, 'show_in_menu' => 'edit.php?post_type=mx_kurs',
		'supports' => array( 'title', 'editor', 'thumbnail' ), 'has_archive' => false,
		'rewrite' => array( 'slug' => mxk_slug( 'lektion' ), 'with_front' => false ),
	) );
	register_post_type( 'mx_bereich', array(
		'labels' => array( 'name' => 'Mitgliederbereiche', 'singular_name' => 'Mitgliederbereich', 'add_new' => 'Neuer Bereich', 'add_new_item' => 'Neuen Mitgliederbereich anlegen', 'edit_item' => 'Mitgliederbereich bearbeiten', 'all_items' => 'Mitgliederbereiche' ),
		'public' => true, 'exclude_from_search' => true, 'show_in_rest' => true, 'show_in_menu' => 'edit.php?post_type=mx_kurs',
		'supports' => array( 'title', 'editor', 'thumbnail' ), 'has_archive' => false,
		'rewrite' => array( 'slug' => mxk_slug( 'bereich' ), 'with_front' => false ),
	) );
}, 5 );

// Adressen-Regeln einmal neu aufbauen (nach allen anderen Plugins), sobald sich etwas geaendert hat
add_action( 'wp_loaded', function () {
	$rv = MXK_DB_VERSION . '|' . mxk_slug( 'kurs' ) . '|' . mxk_slug( 'lektion' ) . '|' . mxk_slug( 'bereich' );
	if ( get_option( 'mxk_flush' ) || get_option( 'mxk_rw_ver' ) !== $rv ) {
		flush_rewrite_rules( false );
		delete_option( 'mxk_flush' );
		update_option( 'mxk_rw_ver', $rv, false );
	}
}, 99 );

// Lektionsinhalt darf nie ueber REST, Feeds oder Beschreibungen nach aussen: nur mit Zugang
function mxk_can_view( $id ) {
	$t = get_post_type( $id );
	if ( 'mx_lektion' === $t ) { return mxk_can_view_lektion( $id ); }
	if ( 'mx_bereich' === $t ) { return current_user_can( 'edit_post', $id ) || mxk_has_access( $id ); }
	return true;
}
foreach ( array( 'mx_lektion', 'mx_bereich' ) as $mxk_pt ) {
	add_filter( 'rest_prepare_' . $mxk_pt, function ( $response, $post ) {
		if ( ! current_user_can( 'edit_post', $post->ID ) && ! mxk_can_view( $post->ID ) ) {
			$d = $response->get_data(); $d['content']['rendered'] = ''; $d['content']['raw'] = ''; $response->set_data( $d );
		}
		return $response;
	}, 10, 2 );
}

add_filter( 'the_content_feed', function ( $c ) { $p = get_post(); return ( $p && in_array( $p->post_type, array( 'mx_lektion', 'mx_bereich' ), true ) && ! mxk_can_view( $p->ID ) ) ? '' : $c; } );
add_filter( 'get_the_excerpt', function ( $e, $post ) {
	return ( $post && in_array( $post->post_type, array( 'mx_lektion', 'mx_bereich' ), true ) && ! mxk_can_view( $post->ID ) ) ? '' : $e;
}, 10, 2 );
add_filter( 'rank_math/frontend/description', function ( $d ) {
	if ( is_singular( array( 'mx_lektion', 'mx_bereich' ) ) && ! mxk_can_view( get_queried_object_id() ) ) { return ''; }
	return $d;
} );
add_filter( 'wp_robots', function ( $r ) { if ( is_singular( array( 'mx_lektion', 'mx_bereich', 'mx_kurs' ) ) ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; } );
add_filter( 'comments_open', function ( $open, $id ) { return in_array( get_post_type( $id ), array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ), true ) ? false : $open; }, 10, 2 );
add_filter( 'body_class', function ( $c ) { if ( is_singular( array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ) ) ) { $c[] = 'mxk-seite'; } return $c; } );

// ===========================================================================
// 3) Zugang und Fortschritt (Kernfunktionen)
// ===========================================================================
function mxk_ist_ziel( $k ) { return in_array( get_post_type( $k ), array( 'mx_kurs', 'mx_bereich' ), true ) || ( $k && function_exists( 'mxco_page_id' ) && (int) $k === mxco_page_id() ); }
function mxk_ziel_url( $k, $uid ) { return 'mx_kurs' === get_post_type( $k ) ? get_permalink( mxk_next_open( $k, $uid ) ?: $k ) : add_query_arg( 'z', time(), get_permalink( $k ) ); }
function mxk_is_free( $kurs_id ) { return 'frei' === get_post_meta( $kurs_id, '_mxk_zugang', true ); }

function mxk_has_access( $kurs_id, $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) { return false; }
	if ( user_can( $user_id, 'manage_options' ) ) { return true; }
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d AND kurs_id=%d', $user_id, $kurs_id ) );
}

function mxk_grant( $user_id, $kurs_id, $quelle = 'manuell' ) {
	global $wpdb;
	if ( ! $user_id || ! $kurs_id || ! in_array( get_post_type( $kurs_id ), array( 'mx_kurs', 'mx_bereich' ), true ) ) { return false; }
	$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . mxk_t( 'zugang' ) . ' (user_id,kurs_id,quelle,datum) VALUES (%d,%d,%s,%s)', $user_id, $kurs_id, substr( $quelle, 0, 60 ), current_time( 'mysql' ) ) );
	return true;
}
function mxk_revoke( $user_id, $kurs_id ) {
	global $wpdb;
	return (bool) $wpdb->delete( mxk_t( 'zugang' ), array( 'user_id' => $user_id, 'kurs_id' => $kurs_id ) );
}

// Alle Lektionen eines Kurses in Reihenfolge
function mxk_lektionen( $kurs_id ) {
	static $cache = array();
	if ( isset( $cache[ $kurs_id ] ) ) { return $cache[ $kurs_id ]; }
	$posts = get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => '_mxk_kurs', 'meta_value' => $kurs_id, 'suppress_filters' => true ) );
	$list = array();
	foreach ( $posts as $p ) {
		$list[] = array( 'id' => $p->ID, 'title' => get_the_title( $p ), 'abschnitt' => (string) get_post_meta( $p->ID, '_mxk_abschnitt', true ),
			'reihe' => (int) get_post_meta( $p->ID, '_mxk_reihe', true ), 'vorschau' => (bool) get_post_meta( $p->ID, '_mxk_vorschau', true ) );
	}
	usort( $list, function ( $a, $b ) { return $a['reihe'] === $b['reihe'] ? $a['id'] - $b['id'] : $a['reihe'] - $b['reihe']; } );
	return $cache[ $kurs_id ] = $list;
}

// Abschnitte: in der Reihenfolge des ersten Auftretens
function mxk_abschnitte( $kurs_id ) {
	$out = array();
	foreach ( mxk_lektionen( $kurs_id ) as $l ) { $out[ $l['abschnitt'] ][] = $l; }
	return $out;
}

function mxk_done_ids( $user_id, $kurs_id ) {
	if ( ! $user_id ) { return array(); }
	global $wpdb;
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT lektion_id FROM ' . mxk_t( 'fortschritt' ) . ' WHERE user_id=%d AND kurs_id=%d', $user_id, $kurs_id ) ) );
}
function mxk_progress( $user_id, $kurs_id ) {
	$ids = wp_list_pluck( mxk_lektionen( $kurs_id ), 'id' );
	$done = array_intersect( mxk_done_ids( $user_id, $kurs_id ), $ids );
	$total = count( $ids );
	return array( 'done' => count( $done ), 'total' => $total, 'pct' => $total ? (int) round( 100 * count( $done ) / $total ) : 0 );
}
function mxk_set_done( $user_id, $lektion_id, $done = true ) {
	global $wpdb;
	$kurs = (int) get_post_meta( $lektion_id, '_mxk_kurs', true );
	if ( $done ) {
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . mxk_t( 'fortschritt' ) . ' (user_id,lektion_id,kurs_id,datum) VALUES (%d,%d,%d,%s)', $user_id, $lektion_id, $kurs, current_time( 'mysql' ) ) );
	} else {
		$wpdb->delete( mxk_t( 'fortschritt' ), array( 'user_id' => $user_id, 'lektion_id' => $lektion_id ) );
	}
}

// Darf der aktuelle Besucher den Inhalt dieser Lektion sehen?
function mxk_can_view_lektion( $lektion_id ) {
	if ( current_user_can( 'edit_post', $lektion_id ) ) { return true; }
	if ( get_post_meta( $lektion_id, '_mxk_vorschau', true ) ) { return true; }
	$kurs = (int) get_post_meta( $lektion_id, '_mxk_kurs', true );
	if ( $kurs && get_post_meta( $kurs, '_mxmd_neu', true ) ) { return is_user_logged_in(); } // Mediathek: für alle Angemeldeten (seit 1.329.0)
	return $kurs && mxk_has_access( $kurs );
}

// Naechste offene Lektion (fuer "Weiter lernen")
function mxk_next_open( $kurs_id, $user_id ) {
	$done = mxk_done_ids( $user_id, $kurs_id );
	foreach ( mxk_lektionen( $kurs_id ) as $l ) { if ( ! in_array( $l['id'], $done, true ) ) { return $l['id']; } }
	$all = mxk_lektionen( $kurs_id );
	return $all ? $all[0]['id'] : 0;
}

// ===========================================================================
// 4) Felder im Editor
// ===========================================================================
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'mxk_kurs_box', 'Kurs-Einstellungen', 'mxk_box_kurs', 'mx_kurs', 'side', 'high' );
	add_meta_box( 'mxk_lektion_box', 'Lektion-Einstellungen', 'mxk_box_lektion', 'mx_lektion', 'side', 'high' );
	add_meta_box( 'mxk_bereich_box', 'Bereich-Einstellungen', 'mxk_box_bereich', 'mx_bereich', 'side', 'high' );
} );

function mxk_box_kurs( $post ) {
	wp_nonce_field( 'mxk_save_kurs', 'mxk_nonce' );
	$m = function ( $k, $d = '' ) use ( $post ) { $v = get_post_meta( $post->ID, $k, true ); return '' === $v ? $d : $v; };
	echo '<p><label><strong>Zugang</strong><br><select name="mxk_zugang" style="width:100%"><option value="kauf"' . selected( $m( '_mxk_zugang', 'kauf' ), 'kauf', false ) . '>Gesperrt (Kauf oder Vergabe)</option><option value="frei"' . selected( $m( '_mxk_zugang', 'kauf' ), 'frei', false ) . '>Kostenlos nach Anmeldung</option></select></label></p>';
	echo '<p><label><strong>Zugang</strong><br><select name="mxk_zugang" style="width:100%"><option value="kauf"' . selected( $m( '_mxk_zugang', 'kauf' ), 'kauf', false ) . '>Gesperrt (Kauf oder Vergabe)</option><option value="frei"' . selected( $m( '_mxk_zugang', 'kauf' ), 'frei', false ) . '>Kostenlos nach Anmeldung</option></select></label></p>';
	echo '<p><label><strong>Gruppe</strong> (z. B. Bonusbereich)<br><input type="text" name="mxk_gruppe" style="width:100%" value="' . esc_attr( $m( '_mxk_gruppe' ) ) . '"></label></p>';
	echo '<p><label><strong>Kauf-Link</strong> (Digistore24 oder Produktseite)<br><input type="url" name="mxk_kaufurl" style="width:100%" value="' . esc_attr( $m( '_mxk_kaufurl' ) ) . '"></label></p>';
	echo '<p><label><strong>Sprache</strong><br><select name="mxk_sprache" style="width:100%"><option value="de"' . selected( $m( '_mxk_sprache', 'de' ), 'de', false ) . '>Deutsch</option><option value="en"' . selected( $m( '_mxk_sprache', 'de' ), 'en', false ) . '>Englisch</option></select></label></p>';
	echo '<p><label><strong>Beim Öffnen</strong><br><select name="mxk_start" style="width:100%"><option value="uebersicht"' . selected( $m( '_mxk_start', 'lektion' ), 'uebersicht', false ) . '>Kursübersicht zeigen</option><option value="lektion"' . selected( $m( '_mxk_start', 'lektion' ), 'lektion', false ) . '>Direkt in die Lektion springen</option></select></label></p>';
	echo '<p><label><strong>Intro-Video</strong> (YouTube-Link)<br><input type="url" name="mxk_video" style="width:100%" value="' . esc_attr( $m( '_mxk_video' ) ) . '"></label></p>';
}
function mxk_box_bereich( $post ) {
	wp_nonce_field( 'mxk_save_bereich', 'mxk_nonce' );
	$m = function ( $k, $d = '' ) use ( $post ) { $v = get_post_meta( $post->ID, $k, true ); return '' === $v ? $d : $v; };
	echo '<p>Dieser Inhalt ist nur für Personen sichtbar, denen du diesen Bereich zuweist (durch Kauf oder unter Kursbereich → Verwaltung → Zugänge).</p>';
	echo '<p><label><strong>Gruppe</strong> (z. B. Bonusbereich)<br><input type="text" name="mxk_gruppe" style="width:100%" value="' . esc_attr( $m( '_mxk_gruppe' ) ) . '"></label></p>';
	echo '<p><label><strong>Sprache</strong><br><select name="mxk_sprache" style="width:100%"><option value="de"' . selected( $m( '_mxk_sprache', 'de' ), 'de', false ) . '>Deutsch</option><option value="en"' . selected( $m( '_mxk_sprache', 'de' ), 'en', false ) . '>Englisch</option></select></label></p>';
}
add_action( 'save_post_mx_bereich', function ( $id ) {
	if ( empty( $_POST['mxk_nonce'] ) || ! wp_verify_nonce( $_POST['mxk_nonce'], 'mxk_save_bereich' ) || ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
	update_post_meta( $id, '_mxk_gruppe', sanitize_text_field( wp_unslash( $_POST['mxk_gruppe'] ?? '' ) ) );
	update_post_meta( $id, '_mxk_zugang', 'frei' === ( $_POST['mxk_zugang'] ?? '' ) ? 'frei' : 'kauf' );
	update_post_meta( $id, '_mxk_sprache', 'en' === ( $_POST['mxk_sprache'] ?? '' ) ? 'en' : 'de' );
} );
function mxk_box_lektion( $post ) {
	wp_nonce_field( 'mxk_save_lektion', 'mxk_nonce' );
	$m = function ( $k, $d = '' ) use ( $post ) { $v = get_post_meta( $post->ID, $k, true ); return '' === $v ? $d : $v; };
	$cur = (int) $m( '_mxk_kurs', isset( $_GET['mxk_kurs'] ) ? (int) $_GET['mxk_kurs'] : 0 );
	echo '<p><label><strong>Kurs</strong><br><select name="mxk_kurs" style="width:100%"><option value="0">– wählen –</option>';
	foreach ( get_posts( array( 'post_type' => 'mx_kurs', 'numberposts' => -1, 'post_status' => array( 'publish', 'draft', 'private' ), 'orderby' => 'title', 'order' => 'ASC' ) ) as $k ) {
		echo '<option value="' . (int) $k->ID . '"' . selected( $cur, $k->ID, false ) . '>' . esc_html( $k->post_title ) . '</option>';
	}
	echo '</select></label></p>';
	echo '<p><label><strong>Abschnitt</strong> (Überschrift der Gruppe)<br><input type="text" name="mxk_abschnitt" style="width:100%" value="' . esc_attr( $m( '_mxk_abschnitt' ) ) . '"></label></p>';
	echo '<p><label><strong>Reihenfolge</strong> (kleine Zahl zuerst, über alle Abschnitte)<br><input type="number" name="mxk_reihe" style="width:100%" value="' . esc_attr( $m( '_mxk_reihe', 0 ) ) . '"></label></p>';
	echo '<p><label><input type="checkbox" name="mxk_vorschau" value="1"' . checked( (bool) $m( '_mxk_vorschau' ), true, false ) . '> Kostenlose Vorschau (für alle sichtbar)</label></p>';
	echo '<p><label><strong>Video</strong> (YouTube/Vimeo-Link)<br><input type="url" name="mxk_video" style="width:100%" value="' . esc_attr( $m( '_mxk_video' ) ) . '"></label></p>';
	echo '<p><label><strong>Audio</strong> (Link)<br><input type="url" name="mxk_audio" style="width:100%" value="' . esc_attr( $m( '_mxk_audio' ) ) . '"></label></p>';
}

add_action( 'save_post_mx_kurs', function ( $id ) {
	if ( empty( $_POST['mxk_nonce'] ) || ! wp_verify_nonce( $_POST['mxk_nonce'], 'mxk_save_kurs' ) || ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
	update_post_meta( $id, '_mxk_zugang', 'frei' === ( $_POST['mxk_zugang'] ?? '' ) ? 'frei' : 'kauf' );
	update_post_meta( $id, '_mxk_gruppe', sanitize_text_field( wp_unslash( $_POST['mxk_gruppe'] ?? '' ) ) );
	update_post_meta( $id, '_mxk_kaufurl', esc_url_raw( wp_unslash( $_POST['mxk_kaufurl'] ?? '' ) ) );
	update_post_meta( $id, '_mxk_sprache', 'en' === ( $_POST['mxk_sprache'] ?? '' ) ? 'en' : 'de' );
	update_post_meta( $id, '_mxk_start', 'uebersicht' === ( $_POST['mxk_start'] ?? '' ) ? 'uebersicht' : 'lektion' );
	update_post_meta( $id, '_mxk_video', esc_url_raw( wp_unslash( $_POST['mxk_video'] ?? '' ) ) );
} );
add_action( 'save_post_mx_lektion', function ( $id ) {
	if ( empty( $_POST['mxk_nonce'] ) || ! wp_verify_nonce( $_POST['mxk_nonce'], 'mxk_save_lektion' ) || ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
	update_post_meta( $id, '_mxk_kurs', (int) ( $_POST['mxk_kurs'] ?? 0 ) );
	update_post_meta( $id, '_mxk_abschnitt', sanitize_text_field( wp_unslash( $_POST['mxk_abschnitt'] ?? '' ) ) );
	update_post_meta( $id, '_mxk_reihe', (int) ( $_POST['mxk_reihe'] ?? 0 ) );
	update_post_meta( $id, '_mxk_vorschau', empty( $_POST['mxk_vorschau'] ) ? '' : '1' );
	update_post_meta( $id, '_mxk_video', esc_url_raw( wp_unslash( $_POST['mxk_video'] ?? '' ) ) );
	update_post_meta( $id, '_mxk_audio', esc_url_raw( wp_unslash( $_POST['mxk_audio'] ?? '' ) ) );
} );

add_filter( 'manage_mx_bereich_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Mitgliederbereich', 'mxk_gr' => 'Gruppe', 'mxk_teil' => 'Personen', 'date' => $c['date'] ); } );
add_action( 'manage_mx_bereich_posts_custom_column', function ( $col, $id ) {
	global $wpdb;
	if ( 'mxk_gr' === $col ) { echo esc_html( get_post_meta( $id, '_mxk_gruppe', true ) ); }
	if ( 'mxk_teil' === $col ) { echo (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxk_t( 'zugang' ) . ' WHERE kurs_id=%d', $id ) ); }
}, 10, 2 );

// Spalten in der Lektionsliste
add_filter( 'manage_mx_lektion_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Lektion', 'mxk_kurs' => 'Kurs', 'mxk_abs' => 'Abschnitt', 'mxk_reihe' => 'Reihe', 'date' => $c['date'] ); } );
add_action( 'manage_mx_lektion_posts_custom_column', function ( $col, $id ) {
	if ( 'mxk_kurs' === $col ) { $k = (int) get_post_meta( $id, '_mxk_kurs', true ); echo $k ? esc_html( get_the_title( $k ) ) : '–'; }
	if ( 'mxk_abs' === $col ) { echo esc_html( get_post_meta( $id, '_mxk_abschnitt', true ) ); }
	if ( 'mxk_reihe' === $col ) { echo (int) get_post_meta( $id, '_mxk_reihe', true ); }
}, 10, 2 );
add_filter( 'manage_mx_kurs_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Kurs', 'mxk_zug' => 'Zugang', 'mxk_gr' => 'Gruppe', 'mxk_n' => 'Lektionen', 'mxk_teil' => 'Teilnehmer', 'date' => $c['date'] ); } );
add_action( 'manage_mx_kurs_posts_custom_column', function ( $col, $id ) {
	global $wpdb;
	if ( 'mxk_zug' === $col ) { echo mxk_is_free( $id ) ? 'Kostenlos' : 'Gesperrt'; }
	if ( 'mxk_gr' === $col ) { echo esc_html( get_post_meta( $id, '_mxk_gruppe', true ) ); }
	if ( 'mxk_n' === $col ) { echo count( mxk_lektionen( $id ) ); }
	if ( 'mxk_teil' === $col ) { echo (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxk_t( 'zugang' ) . ' WHERE kurs_id=%d', $id ) ); }
}, 10, 2 );

// ===========================================================================
// 5) Darstellung im Frontend
// ===========================================================================
function mxk_embed( $url ) {
	if ( ! $url ) { return ''; }
	$h = wp_oembed_get( $url, array( 'width' => 1100 ) );
	if ( $h ) { return '<div class="mxk-video">' . $h . '</div>'; }
	return '<p class="mxk-videolink"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></p>';
}

function mxk_login_url_for( $kurs_id, $join = false ) {
	return add_query_arg( array( 'action' => 'mxk_login', 'kurs' => $kurs_id, 'join' => $join ? 1 : 0 ), admin_url( 'admin-post.php' ) );
}

function mxk_login_knoepfe( $kurs_id = 0 ) {
	$st = 'display:block!important;flex:1 1 170px;box-sizing:border-box;margin:0!important;padding:14px 22px!important;border-radius:999px!important;font-weight:700!important;font-size:1.05rem!important;line-height:1.2!important;text-decoration:none!important;text-align:center!important;max-width:100%;';
	$h  = '<span style="display:flex;flex-wrap:wrap;gap:10px;margin:0">';
	$h .= '<a href="' . esc_url( mxk_login_url_for( (int) $kurs_id ) ) . '" style="' . $st . 'background:#e8c76a!important;color:#14112b!important;border:2px solid #e8c76a!important;box-shadow:0 0 18px rgba(232,199,106,.35)">' . esc_html( mxk_s( 'Jetzt einloggen', 'Log in now', (int) $kurs_id ) ) . '</a>';
	$h .= '<a href="' . esc_url( function_exists( 'wp_lostpassword_url' ) ? wp_lostpassword_url() : wp_login_url() ) . '" style="' . $st . 'background:transparent!important;color:#fff!important;border:2px solid #e8c76a!important">' . esc_html( mxk_s( 'Passwort vergessen', 'Forgot password', (int) $kurs_id ) ) . '</a>';
	return $h . '</span>';
}

function mxk_vorhanden_knoepfe( $err, $kurs_id = 0 ) {
	if ( 'vorhanden' !== $err ) { return ''; }
	return '<p class="mxk-vorh" style="margin:4px 0 14px!important">' . mxk_login_knoepfe( $kurs_id ) . '</p>';
}

function mxk_konto_box( $kurs_id = 0 ) {
	return '<div class="mxk-kontobox" style="margin:22px 0 4px!important;padding:18px 18px 18px!important;border:2px solid #e8c76a!important;border-radius:18px!important;background:rgba(232,199,106,.10)!important;box-sizing:border-box">'
		. '<p style="margin:0 0 12px!important;font-size:1.15rem!important;font-weight:700!important;color:#fff!important;line-height:1.3!important">' . esc_html( mxk_s( 'Du hast schon ein Konto?', 'Already have an account?', (int) $kurs_id ) ) . '</p>'
		. mxk_login_knoepfe( $kurs_id ) . '</div>';
}

function mxk_buy_url( $kurs_id ) {
	$u = get_post_meta( $kurs_id, '_mxk_kaufurl', true );
	if ( $u ) { return $u; }
	foreach ( (array) get_option( 'mxk_produkte', array() ) as $pid => $kurse ) {
		if ( in_array( $kurs_id, array_map( 'intval', (array) $kurse ), true ) && 'publish' === get_post_status( $pid ) ) { return get_permalink( $pid ); }
	}
	return '';
}

function mxk_bar( $pct ) {
	return '<div class="mxk-bar"><span style="width:' . (int) $pct . '%"></span></div>';
}

// Block mit Aktionen, wenn kein Zugang besteht
function mxk_access_box( $kurs_id, $titel_de = '', $titel_en = '' ) {
	$k = $kurs_id;
	$h = '<div class="mxk-card mxk-lock">';
	if ( $titel_de ) { $h .= '<h3>' . esc_html( mxk_s( $titel_de, $titel_en, $k ) ) . '</h3>'; }
	if ( mxk_is_free( $k ) ) {
		$h .= '<p>' . esc_html( 'mx_bereich' === get_post_type( $k ) ? mxk_s( 'Das ist kostenlos. Du brauchst nur ein kostenloses Konto.', 'This is free. You only need a free account.', $k ) : mxk_s( 'Dieser Kurs ist kostenlos. Du brauchst nur ein kostenloses Konto.', 'This course is free. You only need a free account.', $k ) ) . '</p>';
		$err = isset( $_GET['mxk_fehler'] ) ? sanitize_key( wp_unslash( $_GET['mxk_fehler'] ) ) : '';
		$msgs = array(
			'name'     => mxk_s( 'Bitte gib deinen Vornamen ein.', 'Please enter your first name.', $k ),
			'email'    => mxk_s( 'Bitte gib eine gültige E-Mail-Adresse ein.', 'Please enter a valid email address.', $k ),
			'passwort' => mxk_s( 'Das Passwort braucht mindestens 8 Zeichen.', 'The password needs at least 8 characters.', $k ),
			'vorhanden' => mxk_s( 'Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte logge dich ein.', 'There is already an account for this email address. Please log in.', $k ),
			'zuviel'   => mxk_s( 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'Too many attempts. Please try again later.', $k ),
			'fehler'   => mxk_s( 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.', 'That did not work. Please try again.', $k ),
		);
		if ( is_user_logged_in() ) {
			$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'mxk_join', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="mxk_join"><input type="hidden" name="kurs" value="' . (int) $k . '"><button class="mxk-btn">' . esc_html( mxk_s( 'Kostenlos starten', 'Start for free', $k ) ) . '</button></form>';
		} else {
			if ( $err && isset( $msgs[ $err ] ) ) { $gr = isset( $_GET['mxk_grund'] ) ? sanitize_key( wp_unslash( $_GET['mxk_grund'] ) ) : ''; $h .= '<p class="mxk-fehler">' . esc_html( $msgs[ $err ] ) . ( $gr ? ' <span class="mxk-small">(' . esc_html( $gr ) . ')</span>' : '' ) . '</p>';  $h .= mxk_vorhanden_knoepfe( $err, $k ); }
			$h .= '<form class="mxk-reg" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxk_register"><input type="hidden" name="kurs" value="' . (int) $k . '">';
			$h .= '<p><label>' . esc_html( mxk_s( 'Vorname', 'First name', $k ) ) . '<br><input type="text" name="mxk_vorname" required autocomplete="given-name"></label></p>';
			$h .= '<p><label>' . esc_html( mxk_s( 'Nachname (optional)', 'Last name (optional)', $k ) ) . '<br><input type="text" name="mxk_nachname" autocomplete="family-name"></label></p>';
			$h .= '<p><label>' . esc_html( mxk_s( 'E-Mail-Adresse', 'Email address', $k ) ) . '<br><input type="email" name="mxk_email" required autocomplete="email"></label></p>';
			$h .= '<p><label>' . esc_html( mxk_s( 'Passwort (mindestens 8 Zeichen)', 'Password (at least 8 characters)', $k ) ) . '<br><input type="password" name="mxk_pass" required minlength="8" autocomplete="new-password"></label></p>';
			$h .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="mxk_website" tabindex="-1" autocomplete="off"></label></p>';
			$h .= '<p class="mxk-small"><label><input type="checkbox" name="mx_newsletter_optin" value="yes"> ' . esc_html( mxk_s( 'Ich möchte den kostenlosen Newsletter erhalten (jederzeit abbestellbar).', 'I would like to receive the free newsletter (unsubscribe anytime).', $k ) ) . '</label></p>';
			$h .= '<p><button class="mxk-btn">' . esc_html( mxk_s( 'Kostenlos starten', 'Start for free', $k ) ) . '</button></p></form>';
			$h .= mxk_konto_box( $k );
		}
	} else {
		$h .= '<p>' . esc_html( mxk_s( 'Dieser Bereich ist für Teilnehmer freigeschaltet. Bitte logge dich mit der E-Mail-Adresse deines Kaufs ein.', 'This area is unlocked for participants. Please log in with the email address of your purchase.', $k ) ) . '</p>';
		$buy = mxk_buy_url( $k );
		if ( $buy ) { $h .= '<p><a class="mxk-btn" href="' . esc_url( $buy ) . '">' . esc_html( mxk_s( 'Jetzt freischalten', 'Unlock now', $k ) ) . '</a></p>'; }
		if ( ! is_user_logged_in() ) {
			$h .= '<p class="mxk-small"><a href="' . esc_url( mxk_login_url_for( $k ) ) . '">' . esc_html( mxk_s( 'Schon gekauft? Hier einloggen', 'Already purchased? Log in here', $k ) ) . '</a></p>';
		} else {
			$h .= '<p class="mxk-small">' . esc_html( mxk_s( 'Du bist eingeloggt, hast hierfür aber noch keinen Zugang. Falls du gekauft hast, nutze bitte die E-Mail-Adresse deines Kaufs oder melde dich bei uns.', 'You are logged in but do not have access yet. If you purchased it, please use the email address of your order or contact us.', $k ) ) . '</p>';
		}
	}
	return $h . '</div>';
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ) ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	$p = get_post();
	if ( 'mx_bereich' === $p->post_type ) { return mxk_render_bereich( $p, $content ); }
	return 'mx_kurs' === $p->post_type ? mxk_render_kurs( $p, $content ) : mxk_render_lektion( $p, $content );
}, 20 );

function mxk_render_bereich( $p, $content ) {
	if ( mxk_can_view( $p->ID ) ) { return '<div class="mxk mxk-bereich"><div class="mxk-body">' . $content . '</div></div>'; }
	return '<div class="mxk mxk-bereich">' . mxk_access_box( $p->ID ) . '</div>';
}

// Kurs mit Einstellung "Direkt in die Lektion springen"
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'mx_kurs' ) || ! empty( $_GET['uebersicht'] ) || ! empty( $_GET['preview'] ) ) { return; }
	$id = get_queried_object_id();
	if ( 'uebersicht' === get_post_meta( $id, '_mxk_start', true ) || ! is_user_logged_in() || ! mxk_has_access( $id ) ) { return; }
	$n = mxk_next_open( $id, get_current_user_id() );
	if ( $n ) { wp_safe_redirect( get_permalink( $n ) ); exit; }
} );

function mxk_render_kurs( $p, $content ) {
	$id = $p->ID; $uid = get_current_user_id(); $acc = mxk_has_access( $id ); $L = mxk_lektionen( $id );
	$h = '<div class="mxk mxk-kurs">';
	if ( isset( $_GET['mxk_msg'] ) && 'fertig' === $_GET['mxk_msg'] ) { $h .= '<div class="mxk-msg">' . esc_html( mxk_s( 'Glückwunsch, du hast alle Lektionen dieses Kurses abgeschlossen.', 'Congratulations, you have completed all lessons of this course.', $id ) ) . '</div>'; }
	$h .= mxk_embed( get_post_meta( $id, '_mxk_video', true ) );
	$h .= '<div class="mxk-desc">' . $content . '</div>';
	if ( $acc ) {
		$pr = mxk_progress( $uid, $id );
		$next = mxk_next_open( $id, $uid );
		$h .= '<div class="mxk-card mxk-start"><strong>' . esc_html( mxk_s( 'Dein Kurs ist freigeschaltet. Du kannst jetzt starten.', 'Your course is unlocked. You can start now.', $id ) ) . '</strong></div>';
		$h .= '<div class="mxk-card"><div class="mxk-row"><strong>' . esc_html( mxk_s( 'Dein Fortschritt', 'Your progress', $id ) ) . '</strong><span>' . (int) $pr['done'] . ' / ' . (int) $pr['total'] . ' (' . (int) $pr['pct'] . ' %)</span></div>' . mxk_bar( $pr['pct'] );
		if ( $next ) {
			$lbl = 0 === $pr['done'] ? mxk_s( 'Kurs starten', 'Start course', $id ) : ( $pr['done'] >= $pr['total'] ? mxk_s( 'Kurs nochmal ansehen', 'Review course', $id ) : mxk_s( 'Weiter lernen', 'Continue learning', $id ) );
			$h .= '<p><a class="mxk-btn" href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( $lbl ) . '</a></p>';
		}
		$h .= '</div>';
	} else {
		$h .= mxk_access_box( $id );
	}
	// Inhaltsverzeichnis
	if ( $L ) {
		$done = mxk_done_ids( $uid, $id );
		$h .= '<div class="mxk-syll"><h2>' . esc_html( mxk_s( 'Inhalt', 'Course content', $id ) ) . '</h2>';
		$GLOBALS['mxk_ctx'] = function_exists( 'mxmd_campus_abschnitte' ) && mxmd_campus_abschnitte( $id ) ? $id : 0;
		$alle = mxk_abschnitte( $id ); if ( $GLOBALS['mxk_ctx'] ) { $alle += mxmd_campus_abschnitte( $id ); $done = array_merge( $done, mxk_done_ids( $uid, mxmd_aktiv_id() ) ); }
		foreach ( $alle as $abs => $items ) {
			$h .= '<div class="mxk-sec">' . ( '' !== $abs ? '<div class="mxk-sec-t">' . esc_html( $abs ) . '</div>' : '' );
			foreach ( $items as $l ) {
				$open = $acc || $l['vorschau'] || ( $GLOBALS['mxk_ctx'] && 0 === strpos( (string) $abs, '🎬 Mediathek' ) );
				$ic = in_array( $l['id'], $done, true ) ? 'done' : ( $open ? 'open' : 'lock' );
				$h .= '<a class="mxk-les mxk-' . $ic . '" href="' . esc_url( get_permalink( $l['id'] ) ) . '"><span class="mxk-ic"></span><span class="mxk-lt">' . esc_html( $l['title'] ) . '</span>' . ( $l['vorschau'] && ! $acc ? '<span class="mxk-tag">' . esc_html( mxk_s( 'Vorschau', 'Preview', $id ) ) . '</span>' : '' ) . '</a>';
			}
			$h .= '</div>';
		}
		$h .= '</div>';
	}
	return $h . '</div>';
}

function mxk_render_lektion( $p, $content ) {
	$id = $p->ID; $kurs = (int) get_post_meta( $id, '_mxk_kurs', true ); $uid = get_current_user_id();
	// Online Campus: Mediathek-Abschnitte stehen mit in der Liste, und wer eine Mediathek-Lektion von dort öffnet, bleibt im Kurs
	$ctx = 0;
	if ( function_exists( 'mxmd_im_campus' ) ) { $ctx = mxmd_im_campus( $kurs ) ? $kurs : ( function_exists( 'mxmd_aktiv_id' ) && $kurs === mxmd_aktiv_id() ? mxmd_ctx_aus_url() : 0 ); }
	$GLOBALS['mxk_ctx'] = $ctx; $seite = $ctx ?: $kurs; // $seite: Kurs, in dem die Liste und der Zurück-Link stehen
	$can = mxk_can_view_lektion( $id );
	$L = $kurs ? mxk_lektionen( $kurs ) : array();
	$h = '<div class="mxk mxk-lektion">';
	$prev = $next = 0; $pos = 0;
	foreach ( $L as $i => $l ) { if ( $l['id'] === $id ) { $pos = $i + 1; $prev = $i > 0 ? $L[ $i - 1 ]['id'] : 0; $next = isset( $L[ $i + 1 ] ) ? $L[ $i + 1 ]['id'] : 0; } }
	$nav = '';
	if ( $kurs ) {
		$h .= '<div class="mxk-top"><a href="' . esc_url( add_query_arg( 'uebersicht', 1, get_permalink( $seite ) ) ) . '">&larr; ' . esc_html( get_the_title( $seite ) ) . '</a>';
		if ( $pos ) { $h .= '<span>' . esc_html( mxk_s( 'Lektion', 'Lesson', $kurs ) ) . ' ' . $pos . ' / ' . count( $L ) . '</span>'; }
		$h .= '</div>';
		if ( $uid && mxk_has_access( $kurs ) ) { $pr = mxk_progress( $uid, $kurs ); $h .= mxk_bar( $pr['pct'] ); }
		$nav = '<div class="mxk-nav">' . ( $prev ? '<a href="' . esc_url( get_permalink( $prev ) ) . '">&larr; ' . esc_html( mxk_s( 'Vorherige', 'Previous', $kurs ) ) . '</a>' : '<span></span>' ) . ( $next ? '<a href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( mxk_s( 'Nächste', 'Next', $kurs ) ) . ' &rarr;</a>' : '<span></span>' ) . '</div>';
	}
	if ( ! $can ) {
		$h .= mxk_access_box( $kurs ?: 0, 'Diese Lektion ist gesperrt', 'This lesson is locked' );
		return $h . '</div>';
	}
	$h .= '<div class="mxk-wrap">';
	// Linke Seite: aufklappbare Abschnitte mit allen Lektionen
	if ( $kurs ) {
		$acc = mxk_has_access( $seite ); $done_ids = mxk_done_ids( $uid, $seite ); $liste = mxk_abschnitte( $seite );
		if ( $ctx ) { $liste += mxmd_campus_abschnitte( $ctx ); $done_ids = array_merge( $done_ids, mxk_done_ids( $uid, mxmd_aktiv_id() ) ); }
		$h .= '<aside class="mxk-side"><div class="mxk-side-t">' . esc_html( mxk_s( 'Alle Lektionen', 'All lessons', $seite ) ) . '</div>';
		foreach ( $liste as $abs => $items ) {
			$hat = false; foreach ( $items as $l ) { if ( $l['id'] === $id ) { $hat = true; } }
			$cnt_done = 0; foreach ( $items as $l ) { if ( in_array( $l['id'], $done_ids, true ) ) { $cnt_done++; } }
			$h .= '<details class="mxk-secd"' . ( $hat || '' === $abs ? ' open' : '' ) . '><summary><span>' . esc_html( '' !== $abs ? $abs : mxk_s( 'Lektionen', 'Lessons', $kurs ) ) . '</span><em>' . (int) $cnt_done . '/' . count( $items ) . '</em></summary><div class="mxk-sec">';
			foreach ( $items as $l ) {
				$ic = in_array( $l['id'], $done_ids, true ) ? 'done' : ( ( $acc || $l['vorschau'] || ( $ctx && 0 === strpos( (string) $abs, '🎬 Mediathek' ) ) ) ? 'open' : 'lock' );
				$h .= '<a class="mxk-les mxk-' . $ic . ( $l['id'] === $id ? ' mxk-cur' : '' ) . '" href="' . esc_url( get_permalink( $l['id'] ) ) . '"><span class="mxk-ic"></span><span class="mxk-lt">' . esc_html( $l['title'] ) . '</span></a>';
			}
			$h .= '</div></details>';
		}
		$h .= '</aside>';
	}
	$h .= '<div class="mxk-main">' . $nav;
	$h .= mxk_embed( get_post_meta( $id, '_mxk_video', true ) );
	$au = get_post_meta( $id, '_mxk_audio', true );
	if ( $au ) { $h .= '<div class="mxk-audio">' . wp_audio_shortcode( array( 'src' => esc_url_raw( $au ) ) ) . '</div>'; }
	$h .= '<div class="mxk-body">' . $content . '</div>';
	if ( $kurs ) {
		if ( $uid && ( mxk_has_access( $kurs ) || ( $ctx && mxk_has_access( $ctx ) ) ) ) {
			$done = in_array( $id, mxk_done_ids( $uid, $kurs ), true );
			$h .= '<form class="mxk-doneform" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'mxk_done', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="mxk_done"><input type="hidden" name="lektion" value="' . (int) $id . '">' . ( $ctx ? '<input type="hidden" name="ctx" value="' . (int) $ctx . '">' : '' );
			if ( $done ) { $h .= '<input type="hidden" name="undo" value="1"><button class="mxk-btn mxk-btn2">' . esc_html( mxk_s( 'Als unerledigt markieren', 'Mark incomplete', $kurs ) ) . '</button>'; }
			else { $h .= '<button class="mxk-btn">' . esc_html( $next ? mxk_s( 'Erledigt – weiter', 'Mark complete – next', $kurs ) : mxk_s( 'Kurs abschließen', 'Finish course', $kurs ) ) . '</button>'; }
			$h .= '</form>';
		}
		$h .= $nav;
	}
	$h .= '</div></div>';
	return $h . '</div>';
}

// ===========================================================================
// 6) Aktionen: erledigt, anmelden, einloggen
// ===========================================================================
add_action( 'admin_post_mxk_done', function () {
	check_admin_referer( 'mxk_done' );
	$uid = get_current_user_id(); $les = (int) ( $_POST['lektion'] ?? 0 );
	if ( ! $uid || 'mx_lektion' !== get_post_type( $les ) ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	$kurs = (int) get_post_meta( $les, '_mxk_kurs', true );
	$ctx = (int) ( $_POST['ctx'] ?? 0 ); $ctx = $ctx && function_exists( 'mxmd_im_campus' ) && mxmd_im_campus( $ctx ) && mxk_has_access( $ctx ) ? $ctx : 0; // aus dem Online Campus heraus
	if ( ! $kurs || ( ! mxk_has_access( $kurs ) && ! $ctx ) ) { wp_safe_redirect( get_permalink( $les ) ); exit; }
	$GLOBALS['mxk_ctx'] = $ctx;
	if ( ! empty( $_POST['undo'] ) ) { mxk_set_done( $uid, $les, false ); wp_safe_redirect( get_permalink( $les ) ); exit; }
	mxk_set_done( $uid, $les, true );
	$next = 0; $L = mxk_lektionen( $kurs ); foreach ( $L as $i => $l ) { if ( $l['id'] === $les && isset( $L[ $i + 1 ] ) ) { $next = $L[ $i + 1 ]['id']; } }
	wp_safe_redirect( $next ? get_permalink( $next ) : add_query_arg( 'mxk_msg', 'fertig', get_permalink( $kurs ) ) );
	exit;
} );

function mxk_set_cookie( $name, $val ) { setcookie( $name, $val, $val ? time() + 3600 : time() - 3600, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true ); if ( $val ) { $_COOKIE[ $name ] = $val; } else { unset( $_COOKIE[ $name ] ); } }
function mxk_login_page_url() { return function_exists( 'wc_get_page_permalink' ) && wc_get_page_permalink( 'myaccount' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url(); }

// Anmelden fuer kostenlosen Kurs (eingeloggt: sofort; sonst erst Login/Registrierung)
function mxk_join_handler() {
	check_admin_referer( 'mxk_join' );
	$k = (int) ( $_POST['kurs'] ?? 0 );
	if ( ! mxk_ist_ziel( $k ) || ! mxk_is_free( $k ) ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	if ( is_user_logged_in() ) {
		mxk_grant( get_current_user_id(), $k, 'frei' );
		wp_safe_redirect( mxk_ziel_url( $k, get_current_user_id() ) ); exit;
	}
	mxk_set_cookie( 'mxk_back', $k ); mxk_set_cookie( 'mxk_join', $k );
	wp_safe_redirect( mxk_login_page_url() ); exit;
}
add_action( 'admin_post_mxk_join', 'mxk_join_handler' );
add_action( 'admin_post_nopriv_mxk_join', 'mxk_join_handler' );


// Eigene Registrierung fuer kostenlose Kurse (ohne WooCommerce-Formular; ohne Nonce, damit gecachte Seiten funktionieren)
function mxk_register_handler() {
	$k = (int) ( $_POST['kurs'] ?? 0 );
	$back = mxk_ist_ziel( $k ) ? get_permalink( $k ) : home_url( '/' );
	$fail = function ( $c, $grund = '' ) use ( $back ) { wp_safe_redirect( add_query_arg( array( 'mxk_fehler' => $c, 'mxk_grund' => $grund ), $back ) ); exit; };
	if ( ! mxk_ist_ziel( $k ) || ! mxk_is_free( $k ) ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	if ( ! empty( $_POST['mxk_website'] ) ) { wp_safe_redirect( $back ); exit; }
	$ip = md5( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ); $key = 'mxk_reg_' . $ip; $n = (int) get_transient( $key );
	if ( $n >= 8 ) { $fail( 'zuviel' ); }
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	$email = sanitize_email( wp_unslash( $_POST['mxk_email'] ?? '' ) ); $pass = (string) wp_unslash( $_POST['mxk_pass'] ?? '' );
	$vor = sanitize_text_field( wp_unslash( $_POST['mxk_vorname'] ?? '' ) ); $nach = sanitize_text_field( wp_unslash( $_POST['mxk_nachname'] ?? '' ) );
	if ( '' === $vor ) { $fail( 'name' ); }
	if ( ! is_email( $email ) ) { $fail( 'email' ); }
	if ( strlen( $pass ) < 8 ) { $fail( 'passwort' ); }
	if ( email_exists( $email ) ) { $fail( 'vorhanden' ); }
	$cands = array( sanitize_user( (string) strstr( $email, '@', true ), true ) );
	for ( $i = 0; $i < 5; $i++ ) { $cands[] = 'mx' . strtolower( wp_generate_password( 8, false, false ) ) . wp_rand( 10, 99 ); }
	$anzeige = trim( $vor . ' ' . $nach );
	$uid = new WP_Error( 'fehler' );
	foreach ( $cands as $login ) {
		if ( '' === $login || username_exists( $login ) ) { continue; }
		$args = array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => $anzeige, 'nickname' => $vor, 'first_name' => $vor, 'last_name' => $nach );
		if ( get_role( 'customer' ) ) { $args['role'] = 'customer'; }
		$uid = wp_insert_user( $args );
		if ( ! is_wp_error( $uid ) ) { break; }
		if ( ! in_array( $uid->get_error_code(), array( 'invalid_username', 'existing_user_login' ), true ) ) { break; }
	}
	if ( is_wp_error( $uid ) ) { $fail( 'fehler', substr( sanitize_key( $uid->get_error_code() ), 0, 60 ) ); }
	mxk_grant( $uid, $k, 'frei' );
	if ( function_exists( 'mxwm_senden' ) ) { mxwm_senden( $uid ); }
	if ( isset( $_POST['mx_newsletter_optin'] ) && 'yes' === $_POST['mx_newsletter_optin'] && function_exists( 'matrixxer_reach_add_contact' ) && defined( 'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER' ) ) {
		matrixxer_reach_add_contact( $email, $vor, $nach, array( MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER ), 'matrixxer_lifterlms_reach_last_response' );
	}
	wp_set_current_user( $uid ); wp_set_auth_cookie( $uid, true );
	wp_safe_redirect( mxk_ziel_url( $k, $uid ) ); exit;
}
add_action( 'admin_post_nopriv_mxk_register', 'mxk_register_handler' );
add_action( 'admin_post_mxk_register', 'mxk_register_handler' );

// Eingeloggte Besucher bekommen Kurs-, Lektions- und Bereichsseiten nie aus dem Cache (sonst sieht man nach dem Freischalten noch die alte Sperre)
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! is_singular( array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ) ) ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
	if ( ! headers_sent() ) { header( 'X-LiteSpeed-Cache-Control: no-cache' ); }
	do_action( 'litespeed_control_set_nocache', 'Matrixxer Core: Kursbereich' );
}, 0 );

function mxk_login_link_handler() {
	$k = (int) ( $_GET['kurs'] ?? 0 );
	if ( mxk_ist_ziel( $k ) ) { mxk_set_cookie( 'mxk_back', $k ); mxk_set_cookie( 'mxk_join', '' ); }
	wp_safe_redirect( is_user_logged_in() ? ( $k ? get_permalink( $k ) : home_url( '/' ) ) : mxk_login_page_url() ); exit;
}
add_action( 'admin_post_mxk_login', 'mxk_login_link_handler' );
add_action( 'admin_post_nopriv_mxk_login', 'mxk_login_link_handler' );

function mxk_cookie_grant( $uid ) {
	$k = isset( $_COOKIE['mxk_join'] ) ? (int) $_COOKIE['mxk_join'] : 0;
	if ( $uid && $k && mxk_ist_ziel( $k ) && mxk_is_free( $k ) ) { mxk_grant( $uid, $k, 'frei' ); }
}
function mxk_cookie_redirect( $redirect ) {
	$k = isset( $_COOKIE['mxk_back'] ) ? (int) $_COOKIE['mxk_back'] : 0;
	if ( ! $k || ! mxk_ist_ziel( $k ) ) { return $redirect; }
	mxk_set_cookie( 'mxk_back', '' ); mxk_set_cookie( 'mxk_join', '' );
	return get_permalink( $k );
}
add_filter( 'woocommerce_login_redirect', function ( $r, $user = null ) { if ( $user && ! empty( $user->ID ) ) { mxk_cookie_grant( $user->ID ); } return mxk_cookie_redirect( $r ); }, 20, 2 );
add_filter( 'login_redirect', function ( $r, $req = '', $user = null ) { if ( $user && ! is_wp_error( $user ) && ! empty( $user->ID ) ) { mxk_cookie_grant( $user->ID ); } return mxk_cookie_redirect( $r ); }, 20, 3 );
add_action( 'woocommerce_created_customer', function ( $id ) {
	mxk_cookie_grant( $id );
	if ( isset( $_POST['mx_newsletter_optin'] ) && 'yes' === $_POST['mx_newsletter_optin'] && function_exists( 'matrixxer_reach_add_contact' ) && defined( 'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER' ) ) {
		$u = get_userdata( $id );
		if ( $u && is_email( $u->user_email ) ) { matrixxer_reach_add_contact( $u->user_email, '', '', array( MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER ), 'matrixxer_lifterlms_reach_last_response' ); }
	}
} );
add_filter( 'woocommerce_registration_redirect', function ( $r ) { return mxk_cookie_redirect( $r ); }, 20 );
add_action( 'woocommerce_register_form', function () {
	if ( empty( $_COOKIE['mxk_join'] ) ) { return; }
	echo '<p class="form-row"><label><input type="checkbox" name="mx_newsletter_optin" value="yes"> Ich möchte den kostenlosen Newsletter erhalten (jederzeit abbestellbar).</label></p>';
} );

// ===========================================================================
// 7) Kauf (WooCommerce / Digistore24) schaltet Kurse frei
// ===========================================================================
function mxk_order_user( $order ) {
	$uid = $order->get_customer_id();
	if ( ! $uid ) { $u = get_user_by( 'email', $order->get_billing_email() ); $uid = $u ? $u->ID : 0; }
	return (int) $uid;
}
// Neues Produkt ohne eigene Zeile: Zuordnung wie bei den anderen Produkten derselben Kategorie
function mxk_kurse_fuer_produkt( $pid, $map ) {
	if ( ! empty( $map[ $pid ] ) ) { return (array) $map[ $pid ]; }
	$refs = array( 'energie-essenzen' => array( 20793, 24278, 20307, 21800, 21801, 23995, 16099, 21803, 20349, 21101, 20336, 21266, 20331, 20774, 20323, 20773, 21646, 23999, 19784, 15932, 15942, 20797, 27853, 21684 ), 'flux-transmissionen' => array( 28744, 28742, 28738, 28729, 28730 ) );
	foreach ( $refs as $cat => $ids ) {
		if ( ! has_term( $cat, 'product_cat', $pid ) ) { continue; }
		foreach ( $ids as $r ) { if ( ! empty( $map[ $r ] ) ) { return (array) $map[ $r ]; } }
	}
	return array();
}
function mxk_order_paid( $order ) {
	if ( ! $order instanceof WC_Order ) { $order = wc_get_order( $order ); }
	if ( ! $order instanceof WC_Order || ! in_array( $order->get_status(), array( 'completed', 'processing' ), true ) ) { return; }
	$map = (array) get_option( 'mxk_produkte', array() );
	if ( ! $map ) { return; }
	$uid = mxk_order_user( $order );
	if ( ! $uid ) { return; }
	foreach ( $order->get_items() as $item ) {
		$pid = (int) $item->get_product_id();
		$ziele = mxk_kurse_fuer_produkt( $pid, $map );
		if ( ! $ziele ) {
			if ( ! function_exists( 'llms_enroll_student' ) && ! $order->get_meta( '_mxk_ohne_zuordnung_' . $pid ) ) {
				$order->add_order_note( 'Matrixxer: Produkt ' . $pid . ' hat keine Kurs-Zuordnung (Kurse → Verwaltung → Produkte → Zugang). Es wurde kein Zugang vergeben.' );
				$order->update_meta_data( '_mxk_ohne_zuordnung_' . $pid, 1 ); $order->save();
			}
			continue;
		}
		foreach ( $ziele as $k ) { mxk_grant( $uid, (int) $k, 'order:' . $order->get_id() ); }
	}
}
function mxk_order_refunded( $order_id ) {
	global $wpdb;
	$wpdb->delete( mxk_t( 'zugang' ), array( 'quelle' => 'order:' . (int) $order_id ) );
}
add_action( 'woocommerce_new_order', function ( $id, $order = null ) { mxk_order_paid( $order ?: $id ); }, 20, 2 );
add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, $order ) { mxk_order_paid( $order ); }, 20, 4 );
add_action( 'woocommerce_order_status_refunded', 'mxk_order_refunded' );

// ===========================================================================
// 8) Mein Konto: Liste der Kurse
// ===========================================================================
function mxk_my_courses( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id();
	if ( ! $uid ) { return array(); }
	if ( function_exists( 'mxabo_bereinigen' ) ) { mxabo_bereinigen( $uid ); }
	global $wpdb;
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d ORDER BY datum DESC', $uid ) ) );
	$out = array();
	foreach ( $ids as $k ) { if ( 'publish' === get_post_status( $k ) ) { $out[] = $k; } }
	return $out;
}
// Kurzer Produktname: "Instant Release – emotionale ..." -> "Instant Release", "Axonix: Nerven ..." -> "Axonix" ("Flux: Name" bleibt ganz)
function mxk_kurzname( $n ) {
	$n = trim( html_entity_decode( wp_strip_all_tags( (string) $n ), ENT_QUOTES, 'UTF-8' ) );
	$n = trim( (string) preg_split( '/\s+[–—-]\s+/u', $n )[0] );
	return preg_match( '/^flux\s*:/i', $n ) ? $n : trim( explode( ':', $n )[0] );
}
// Gekaufte Essenzen und Transmissionen je Bereich (mehrere Produkte teilen sich einen Bereich): [ bereich_id => [ Name, ... ] ]
function mxk_gekauft_je_bereich( $uid ) {
	static $c = array(); $uid = (int) $uid;
	if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$out = array();
	if ( $uid > 0 && function_exists( 'wc_get_orders' ) && function_exists( 'mxac_typ_von_produkt' ) ) {
		$map = (array) get_option( 'mxk_produkte', array() ); $anz = array();
		foreach ( $map as $ks ) { foreach ( array_unique( array_map( 'intval', (array) $ks ) ) as $k ) { $anz[ $k ] = ( $anz[ $k ] ?? 0 ) + 1; } }
		foreach ( (array) wc_get_orders( array( 'type' => 'shop_order', 'customer_id' => $uid, 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
			$aus = function_exists( 'mxac_aus' ) ? mxac_aus( $o ) : array();
			foreach ( $o->get_items() as $iid => $it ) {
				$pid = (int) $it->get_product_id(); if ( isset( $aus[ $iid ] ) || ! mxac_typ_von_produkt( $pid ) ) { continue; }
				$n = mxk_kurzname( $it->get_name() ); if ( '' === $n ) { continue; }
				foreach ( mxk_kurse_fuer_produkt( $pid, $map ) as $k ) { $k = (int) $k; if ( ( $anz[ $k ] ?? 0 ) > 1 && ! in_array( $n, $out[ $k ] ?? array(), true ) ) { $out[ $k ][] = $n; } }
			}
		}
	}
	// Von Hand nachgetragene Codes (73-aktivierungscodes.php)
	if ( $uid > 0 && function_exists( 'mxac_nachtrag' ) ) {
		$map = (array) get_option( 'mxk_produkte', array() );
		foreach ( mxac_nachtrag( $uid ) as $z ) { $n = mxk_kurzname( $z['name'] ); foreach ( mxk_kurse_fuer_produkt( (int) $z['pid'] ?: 20793, $map ) as $k ) { $k = (int) $k; if ( ( $anz[ $k ] ?? 0 ) > 1 && ! in_array( $n, $out[ $k ] ?? array(), true ) ) { $out[ $k ][] = $n; } } }
	}
	return $c[ $uid ] = $out;
}
// Gibt '' zurueck, wenn der Besucher noch keine Kurse im neuen System hat
function mxk_account_courses_html( $with_progress = true, $typ = '' ) {
	$uid = get_current_user_id(); $ids = mxk_my_courses( $uid );
	if ( $typ ) { $ids = array_values( array_filter( $ids, function ( $k ) use ( $typ ) { return get_post_type( $k ) === $typ; } ) ); }
	if ( ! $ids ) { return ''; }
	$groups = array(); $gek = 'mx_kurs' === $typ ? array() : mxk_gekauft_je_bereich( $uid );
	foreach ( $ids as $k ) { $g = (string) get_post_meta( $k, '_mxk_gruppe', true ); $groups[ '' === $g ? ( 'mx_bereich' === get_post_type( $k ) ? 'Meine Bereiche' : 'Meine Kurse' ) : $g ][] = $k; }
	$h = '<div class="mxk mxk-account">';
	foreach ( $groups as $g => $list ) {
		$h .= '<h3>' . esc_html( $g ) . '</h3><div class="mxk-grid">';
		foreach ( $list as $k ) {
			$pr = mxk_progress( $uid, $k );
			$h .= '<div class="mxk-card"><strong>' . esc_html( get_the_title( $k ) ) . '</strong>';
			if ( ! empty( $gek[ $k ] ) ) { $h .= '<p class="mxk-small mxk-gekauft">' . esc_html( implode( ', ', $gek[ $k ] ) ) . '</p>'; }
			if ( $with_progress && $pr['total'] ) { $h .= mxk_bar( $pr['pct'] ) . '<span class="mxk-small">' . (int) $pr['done'] . ' / ' . (int) $pr['total'] . '</span>'; }
			$h .= '<p><a class="mxk-btn" href="' . esc_url( get_permalink( $k ) ) . '">' . esc_html( $with_progress && $pr['done'] ? 'Weiter lernen' : 'Öffnen' ) . '</a></p></div>';
		}
		$h .= '</div>';
	}
	return $h . '</div>';
}

// ===========================================================================
// 9) Verwaltung: Zugaenge, Produkt-Zuordnung, Import, Adressen
// ===========================================================================
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_kurs', 'Kursbereich verwalten', 'Verwaltung', 'manage_options', 'mxk-admin', 'mxk_admin_page' );
} );

function mxk_admin_url( $tab, $args = array() ) { return add_query_arg( array_merge( array( 'post_type' => 'mx_kurs', 'page' => 'mxk-admin', 'tab' => $tab ), $args ), admin_url( 'edit.php' ) ); }
function mxk_admin_back( $tab, $msg = '', $args = array() ) { if ( $msg ) { set_transient( 'mxk_msg_' . get_current_user_id(), $msg, 300 ); } wp_safe_redirect( mxk_admin_url( $tab, $args ) ); exit; }
function mxk_admin_guard( $nonce ) { if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( $nonce ); }

function mxk_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'zugang';
	echo '<div class="wrap"><h1>Kursbereich verwalten</h1><h2 class="nav-tab-wrapper">';
	foreach ( array( 'zugang' => 'Zugänge', 'produkte' => 'Produkte → Zugang', 'import' => 'Import aus LifterLMS', 'kontrolle' => 'Kontrolle', 'mitgl' => 'LifterLMS-Mitgliedschaften', 'adressen' => 'Adressen & Umschalten', 'system' => 'Systemcheck' ) as $t => $l ) {
		echo '<a class="nav-tab' . ( $t === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( mxk_admin_url( $t ) ) . '">' . esc_html( $l ) . '</a>';
	}
	echo '</h2>';
	$msg = get_transient( 'mxk_msg_' . get_current_user_id() );
	if ( $msg ) { delete_transient( 'mxk_msg_' . get_current_user_id() ); echo '<div class="notice notice-info"><p>' . wp_kses_post( $msg ) . '</p></div>'; }
	if ( 'produkte' === $tab ) { mxk_tab_produkte(); } elseif ( 'import' === $tab ) { mxk_tab_import(); } elseif ( 'kontrolle' === $tab ) { mxk_tab_kontrolle(); } elseif ( 'mitgl' === $tab ) { mxk_tab_mitgl(); } elseif ( 'system' === $tab ) { mxk_tab_system(); } elseif ( 'adressen' === $tab ) { mxk_tab_adressen(); } else { mxk_tab_zugang(); }
	echo '</div>';
}

// ---- Tab Zugaenge ----------------------------------------------------------
function mxk_tab_zugang() {
	global $wpdb;
	$email = isset( $_GET['email'] ) ? sanitize_text_field( wp_unslash( $_GET['email'] ) ) : '';
	echo '<p>Hier gibst du einer Person Zugang zu Kursen oder nimmst ihn weg.</p>';
	echo '<form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '"><input type="hidden" name="post_type" value="mx_kurs"><input type="hidden" name="page" value="mxk-admin"><input type="hidden" name="tab" value="zugang">';
	echo '<input type="text" name="email" style="width:320px" placeholder="E-Mail-Adresse oder Benutzername" value="' . esc_attr( $email ) . '"> <button class="button">Suchen</button></form>';
	if ( $email ) {
		$u = is_email( $email ) ? get_user_by( 'email', $email ) : get_user_by( 'login', $email );
		if ( ! $u ) { echo '<p><strong>Keine Person mit dieser Angabe gefunden.</strong></p>'; }
		else {
			$has = array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d', $u->ID ) ) ) );
			echo '<h3>' . esc_html( $u->display_name . ' (' . $u->user_email . ')' ) . '</h3>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mxk_zugang_save' );
			echo '<input type="hidden" name="action" value="mxk_zugang_save"><input type="hidden" name="user" value="' . (int) $u->ID . '"><input type="hidden" name="email" value="' . esc_attr( $email ) . '"><table class="widefat striped" style="max-width:700px"><tbody>';
			foreach ( get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_bereich' ), 'numberposts' => -1, 'post_status' => 'any', 'orderby' => 'title', 'order' => 'ASC' ) ) as $k ) {
				echo '<tr><td style="width:40px"><input type="checkbox" name="kurs[' . (int) $k->ID . ']" value="1"' . checked( isset( $has[ $k->ID ] ), true, false ) . '></td><td>' . esc_html( $k->post_title ) . '</td><td>' . esc_html( ( 'mx_bereich' === $k->post_type ? 'Bereich · ' : 'Kurs · ' ) . get_post_meta( $k->ID, '_mxk_gruppe', true ) ) . '</td></tr>';
			}
			echo '</tbody></table><p><button class="button button-primary">Speichern</button></p></form>';
		}
	}
	$rows = $wpdb->get_results( 'SELECT * FROM ' . mxk_t( 'zugang' ) . ' ORDER BY id DESC LIMIT 25' );
	if ( $rows ) {
		echo '<h3 style="margin-top:28px">Zuletzt vergebene Zugänge</h3><table class="widefat striped" style="max-width:900px"><thead><tr><th>Person</th><th>Kurs</th><th>Quelle</th><th>Datum</th></tr></thead><tbody>';
		foreach ( $rows as $r ) { $u = get_userdata( $r->user_id ); echo '<tr><td>' . esc_html( $u ? $u->user_email : '#' . $r->user_id ) . '</td><td>' . esc_html( get_the_title( $r->kurs_id ) ) . '</td><td>' . esc_html( $r->quelle ) . '</td><td>' . esc_html( $r->datum ) . '</td></tr>'; }
		echo '</tbody></table>';
	}
}
add_action( 'admin_post_mxk_zugang_save', function () {
	mxk_admin_guard( 'mxk_zugang_save' );
	global $wpdb;
	$uid = (int) ( $_POST['user'] ?? 0 );
	$want = isset( $_POST['kurs'] ) && is_array( $_POST['kurs'] ) ? array_map( 'intval', array_keys( $_POST['kurs'] ) ) : array();
	$all = get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_bereich' ), 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) );
	$cur = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d', $uid ) ) );
	foreach ( $all as $k ) {
		if ( in_array( $k, $want, true ) && ! in_array( $k, $cur, true ) ) { mxk_grant( $uid, $k, 'manuell' ); }
		if ( ! in_array( $k, $want, true ) && in_array( $k, $cur, true ) ) { mxk_revoke( $uid, $k ); }
	}
	mxk_admin_back( 'zugang', 'Gespeichert.', array( 'email' => sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ) ) );
} );

// ---- Tab Produkte -> Kurse -------------------------------------------------
function mxk_tab_produkte() {
	$map = (array) get_option( 'mxk_produkte', array() ); $lines = '';
	foreach ( $map as $pid => $ks ) { $lines .= $pid . ': ' . implode( ', ', (array) $ks ) . "\n"; }
	echo '<p>Wer dieses WooCommerce-Produkt kauft (auch über Digistore24), bekommt automatisch Zugang zu den Kursen und Mitgliederbereichen. Eine Zeile pro Produkt: <code>Produkt-ID: ID, ID</code> (die IDs stehen unten in der Liste).</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( 'mxk_produkte_save' );
	echo '<input type="hidden" name="action" value="mxk_produkte_save"><textarea name="map" rows="16" style="width:100%;max-width:700px;font-family:monospace">' . esc_textarea( $lines ) . '</textarea><p><button class="button button-primary">Speichern</button></p></form>';
	echo '<h3>Kurse und Mitgliederbereiche (ID)</h3><table class="widefat striped" style="max-width:700px"><tbody>';
	foreach ( get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_bereich' ), 'numberposts' => -1, 'post_status' => 'any', 'orderby' => 'title', 'order' => 'ASC' ) ) as $k ) { echo '<tr><td style="width:80px"><code>' . (int) $k->ID . '</code></td><td>' . esc_html( $k->post_title ) . '</td><td>' . ( 'mx_bereich' === $k->post_type ? 'Bereich' : 'Kurs' ) . '</td></tr>'; }
	echo '</tbody></table>';
}
add_action( 'admin_post_mxk_produkte_save', function () {
	mxk_admin_guard( 'mxk_produkte_save' );
	$map = array();
	foreach ( preg_split( '/\r?\n/', (string) wp_unslash( $_POST['map'] ?? '' ) ) as $line ) {
		if ( ! preg_match( '/^\s*(\d+)\s*:\s*([\d,\s]+)$/', $line, $m ) ) { continue; }
		$ks = array_values( array_filter( array_map( 'intval', preg_split( '/[\s,]+/', trim( $m[2] ) ) ) ) );
		if ( $ks ) { $map[ (int) $m[1] ] = $ks; }
	}
	update_option( 'mxk_produkte', $map, false );
	// Bereits bezahlte Bestellungen nachtraeglich freischalten (doppelt ist unschädlich)
	$n = 0;
	if ( $map && function_exists( 'wc_get_orders' ) ) {
		try {
			foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) { if ( $o instanceof WC_Order ) { mxk_order_paid( $o ); $n++; } }
		} catch ( \Throwable $e ) { $n = 0; }
	}
	mxk_admin_back( 'produkte', 'Gespeichert: ' . count( $map ) . ' Produkte.' . ( $n ? ' ' . $n . ' vorhandene Bestellungen wurden geprüft und freigeschaltet.' : '' ) );
} );


// ---- Tab Mitgliedschaften: was haengt in LifterLMS woran? -------------------
function mxk_tab_mitgl() {
	global $wpdb;
	$mem = mxk_ll_posts( 'llms_membership' );
	if ( ! $mem ) { echo '<p>Keine LifterLMS-Mitgliedschaften gefunden (LifterLMS muss dafür noch aktiv sein).</p>'; return; }
	$by = array();
	foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_llms_restriction_levels'" ) as $r ) {
		$lv = maybe_unserialize( $r->meta_value );
		if ( ! is_array( $lv ) ) { continue; }
		if ( 'yes' !== get_post_meta( $r->post_id, '_llms_is_restricted', true ) ) { continue; }
		foreach ( $lv as $m ) { $by[ (int) $m ][] = (int) $r->post_id; }
	}
	$t = mxk_ll_table(); $cnt = array();
	if ( $t ) {
		foreach ( $wpdb->get_results( "SELECT x.post_id, COUNT(*) n FROM $t t JOIN (SELECT user_id, post_id, MAX(meta_id) m FROM $t WHERE meta_key='_status' GROUP BY user_id, post_id) x ON x.m = t.meta_id WHERE t.meta_value='enrolled' GROUP BY x.post_id" ) as $r ) { $cnt[ (int) $r->post_id ] = (int) $r->n; }
	}
	$prod = array(); foreach ( mxk_legacy_pairs() as $pid => $mid ) { $prod[ $mid ][] = $pid; }
	echo '<p>So ist deine LifterLMS-Mitgliedschaft aufgebaut: welche Kurse automatisch dazugehören und welche Seiten, Beiträge oder Kurse dadurch gesperrt sind. Schick mir einen Screenshot dieser Seite, dann sehe ich, wie wir das im neuen System abbilden.</p>';
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Mitgliedschaft</th><th>Mitglieder</th><th>Gehören automatisch dazu (Kurse)</th><th>Dadurch gesperrte Inhalte</th><th>Verkaufte Produkte (IDs)</th></tr></thead><tbody>';
	foreach ( $mem as $m ) {
		$k = array(); foreach ( (array) get_post_meta( $m->ID, '_llms_auto_enroll', true ) as $oc ) { if ( $oc ) { $k[] = get_the_title( (int) $oc ); } }
		$g = array(); foreach ( isset( $by[ $m->ID ] ) ? array_slice( array_unique( $by[ $m->ID ] ), 0, 40 ) : array() as $pid ) { $p = get_post( $pid ); if ( $p ) { $g[] = '[' . $p->post_type . '] ' . $p->post_title; } }
		$gn = isset( $by[ $m->ID ] ) ? count( array_unique( $by[ $m->ID ] ) ) : 0;
		echo '<tr><td><strong>' . esc_html( $m->post_title ) . '</strong><br><code>' . (int) $m->ID . '</code></td><td>' . ( isset( $cnt[ $m->ID ] ) ? (int) $cnt[ $m->ID ] : 0 ) . '</td><td>' . ( $k ? esc_html( implode( ', ', $k ) ) : '<em>keine</em>' ) . '</td><td>' . ( $g ? esc_html( implode( ' · ', $g ) ) . ( $gn > 40 ? ' … (' . $gn . ' insgesamt)' : '' ) : '<em>keine gefunden</em>' ) . '</td><td>' . ( isset( $prod[ $m->ID ] ) ? esc_html( implode( ', ', $prod[ $m->ID ] ) ) : '–' ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

// ---- Tab Systemcheck ---------------------------------------------------------
function mxk_tab_system() {
	$rows = array();
	$perm = get_option( 'permalink_structure' );
	$rows['Permalink-Struktur'] = $perm ? $perm : 'Standard (?p=123): Kurs-Adressen brauchen schöne Permalinks';
	$rules = implode( "\n", array_keys( (array) get_option( 'rewrite_rules' ) ) );
	$rows['Adress-Regel für Kurse'] = false !== strpos( $rules, mxk_slug( 'kurs' ) . '/' ) ? 'vorhanden' : 'FEHLT';
	$rows['Adress-Regel für Lektionen'] = false !== strpos( $rules, mxk_slug( 'lektion' ) . '/' ) ? 'vorhanden' : 'FEHLT';
	$k = get_posts( array( 'post_type' => 'mx_kurs', 'numberposts' => 1, 'post_status' => 'publish' ) );
	if ( $k ) {
		$url = get_permalink( $k[0] );
		$rows['Test-Kurs'] = $k[0]->post_title; $rows['Adresse des Kurses'] = $url;
		$r = wp_remote_get( $url, array( 'redirection' => 0, 'timeout' => 20, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		if ( is_wp_error( $r ) ) { $rows['Abruf der Seite'] = 'Fehler: ' . $r->get_error_message(); }
		else {
			$code = wp_remote_retrieve_response_code( $r ); $body = wp_remote_retrieve_body( $r );
			$rows['Abruf der Seite: Antwort'] = $code;
			if ( $code >= 300 && $code < 400 ) { $rows['Weiterleitung nach'] = wp_remote_retrieve_header( $r, 'location' ); $rows['Weitergeleitet von (Plugin)'] = wp_remote_retrieve_header( $r, 'x-redirect-by' ) ?: 'nicht angegeben'; }
			if ( preg_match( '#<title[^>]*>(.*?)</title>#is', $body, $m ) ) { $rows['Seitentitel der Antwort'] = wp_strip_all_tags( $m[1] ); }
			$rows['Enthält Kursübersicht (mxk)'] = false !== strpos( $body, 'class="mxk' ) ? 'ja' : 'nein';
		}
	}
	$hits = array();
	foreach ( (array) get_option( 'active_plugins', array() ) as $pl ) { if ( preg_match( '/redirect|cache|translat|polylang|weglot|wpml|rank-math|seo|lang/i', $pl ) ) { $hits[] = dirname( $pl ); } }
	$rows['Mögliche Mitspieler (Plugins)'] = implode( ', ', $hits );
	echo '<p>Diese Prüfung ruft die Kurs-Adresse von innen ab und zeigt, was zurückkommt. Hilft bei "Beitrag anzeigen landet auf der Startseite".</p><table class="widefat striped" style="max-width:900px"><tbody>';
	foreach ( $rows as $a => $b ) { echo '<tr><td style="width:260px"><strong>' . esc_html( $a ) . '</strong></td><td>' . esc_html( (string) $b ) . '</td></tr>'; }
	echo '</tbody></table><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:18px">'; wp_nonce_field( 'mxk_flush_now' );
	echo '<input type="hidden" name="action" value="mxk_flush_now"><button class="button button-primary">Adressen jetzt neu aufbauen</button></form>';
}
add_action( 'admin_post_mxk_flush_now', function () {
	mxk_admin_guard( 'mxk_flush_now' );
	flush_rewrite_rules( false );
	mxk_admin_back( 'system', 'Adressen neu aufgebaut. Bitte unten die Prüfung neu laden und den Kurs noch einmal öffnen.' );
} );

// ---- Tab Adressen ----------------------------------------------------------
function mxk_llms_aktiv() {
	return function_exists( 'llms' ) || function_exists( 'llms_enroll_student' );
}
function mxk_llms_module_aus() {
	$st = (array) get_option( 'mxc_state', array() );
	update_option( 'mxc_state', $st, false );
}
function mxk_llms_auto_fertig() {
	if ( mxk_llms_aktiv() || get_option( 'mxk_llms_done' ) ) { return false; }
	$n = wp_count_posts( 'mx_kurs' );
	if ( ! $n || ( (int) $n->publish + (int) $n->draft ) < 1 ) { return false; }
	if ( 'kurs' !== mxk_slug( 'kurs' ) ) {
		update_option( 'mxk_slug_kurs', 'kurs' );
		update_option( 'mxk_slug_lektion', 'lektion' );
		update_option( 'mxk_slug_bereich', 'bereich' );
		update_option( 'mxk_flush', 1 );
	}
	mxk_llms_module_aus();
	update_option( 'mxk_llms_done', '1', false );
	return true;
}
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
	mxk_llms_auto_fertig();
}, 30 );
function mxk_tab_adressen() {
	$live = 'kurs' === mxk_slug( 'kurs' );
	if ( mxk_llms_aktiv() ) {
		echo '<div style="background:#fff8e5;border:1px solid #dba617;padding:14px 18px;margin:0 0 18px;max-width:760px"><h3 style="margin-top:0">LifterLMS noch aktiv</h3>';
		echo '<p>Bitte zuerst unter Plugins <strong>LifterLMS deaktivieren</strong>. Zugänge laufen danach nur noch über dieses Kurssystem (Produkte → Zugang).</p></div>';
	} elseif ( get_option( 'mxk_llms_done' ) || $live ) {
		echo '<p>Kurse laufen unter <code>/kurs/</code> und <code>/lektion/</code>. LifterLMS ist aus.</p>';
	} else {
		echo '<div style="background:#fff8e5;border:1px solid #dba617;padding:14px 18px;margin:0 0 18px;max-width:760px"><h3 style="margin-top:0">Live-Adressen</h3>';
		echo '<p>LifterLMS ist nicht mehr geladen. Dieser Schritt stellt die Adressen <code>/kurs/</code> und <code>/lektion/</code> ein.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mxk_llms_fertig' );
		echo '<input type="hidden" name="action" value="mxk_llms_fertig"><button class="button button-primary">Live-Adressen übernehmen</button></form></div>';
	}
	echo '<p>Aktuelle Adressen: <code>/' . esc_html( mxk_slug( 'kurs' ) ) . '/…</code> und <code>/' . esc_html( mxk_slug( 'lektion' ) ) . '/…</code>.</p>';
	if ( $live ) { echo '<p><strong>Aktuell: Live-Adressen aktiv.</strong></p>'; }
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( 'mxk_adressen' );
	echo '<input type="hidden" name="action" value="mxk_adressen"><p><label><input type="radio" name="modus" value="test"' . checked( $live, false, false ) . '> Testadressen (/kurs-neu/, /lektion-neu/)</label></p><p><label><input type="radio" name="modus" value="live"' . checked( $live, true, false ) . '> Live-Adressen (/kurs/, /lektion/) – nur mit abgeschaltetem LifterLMS</label></p><p><button class="button button-primary">Speichern</button></p></form>';
	if ( 'live' === ( $live ? 'live' : '' ) && function_exists( 'llms' ) ) { echo '<p style="color:#b32d2e"><strong>Achtung:</strong> LifterLMS ist noch aktiv. Die Adressen würden sich überschneiden.</p>'; }
}
add_action( 'admin_post_mxk_llms_fertig', function () {
	mxk_admin_guard( 'mxk_llms_fertig' );
	if ( mxk_llms_aktiv() ) { mxk_admin_back( 'adressen', 'Nicht umgestellt: LifterLMS ist noch aktiv. Bitte zuerst das Plugin LifterLMS deaktivieren.' ); }
	update_option( 'mxk_slug_kurs', 'kurs' );
	update_option( 'mxk_slug_lektion', 'lektion' );
	update_option( 'mxk_slug_bereich', 'bereich' );
	update_option( 'mxk_flush', 1 );
	mxk_llms_module_aus();
	update_option( 'mxk_llms_done', '1', false );
	mxk_admin_back( 'adressen', 'Live-Adressen aktiv, LifterLMS-Module aus. Bitte LiteSpeed und Cloudflare leeren.' );
} );
add_action( 'admin_post_mxk_adressen', function () {
	mxk_admin_guard( 'mxk_adressen' );
	$live = 'live' === ( $_POST['modus'] ?? '' );
	if ( $live && ( post_type_exists( 'course' ) || function_exists( 'llms' ) ) ) { mxk_admin_back( 'adressen', 'Nicht umgestellt: LifterLMS ist noch aktiv. Bitte zuerst LifterLMS deaktivieren.' ); }
	update_option( 'mxk_slug_kurs', $live ? 'kurs' : 'kurs-neu' );
	update_option( 'mxk_slug_lektion', $live ? 'lektion' : 'lektion-neu' );
	update_option( 'mxk_slug_bereich', $live ? 'bereich' : 'bereich-neu' );
	update_option( 'mxk_flush', 1 );
	mxk_admin_back( 'adressen', 'Gespeichert. Die Adressen gelten nach dem nächsten Seitenaufruf. Bitte danach LiteSpeed und Cloudflare leeren.' );
} );

// ---- Tab Import aus LifterLMS ---------------------------------------------
function mxk_ll_posts( $type ) {
	return get_posts( array( 'post_type' => $type, 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true ) );
}
function mxk_ll_table() { global $wpdb; $t = $wpdb->prefix . 'lifterlms_user_postmeta'; return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t ? $t : ''; }

function mxk_tab_import() {
	global $wpdb;
	$c = count( mxk_ll_posts( 'course' ) ); $s = count( mxk_ll_posts( 'section' ) ); $l = count( mxk_ll_posts( 'lesson' ) );
	$m = count( mxk_ll_posts( 'llms_membership' ) ); $q = count( mxk_ll_posts( 'llms_quiz' ) ); $t = mxk_ll_table();
	$en = $t ? (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE meta_key='_status' AND meta_value='enrolled'" ) : 0;
	$nk = (int) wp_count_posts( 'mx_kurs' )->publish + (int) wp_count_posts( 'mx_kurs' )->draft; $nl = (int) wp_count_posts( 'mx_lektion' )->publish + (int) wp_count_posts( 'mx_lektion' )->draft;
	echo '<p>Der Import kopiert deine Inhalte aus LifterLMS ins neue System. <strong>Es wird nichts in LifterLMS verändert oder gelöscht.</strong> Du kannst jeden Schritt beliebig oft wiederholen. Schon importierte Kurse und Lektionen werden dabei nicht doppelt angelegt und deine Änderungen daran nicht überschrieben. Bricht ein Schritt wegen des Server-Zeitlimits ab, einfach noch einmal klicken. Ob alles angekommen ist, siehst du im Reiter <a href="' . esc_url( mxk_admin_url( 'kontrolle' ) ) . '">Kontrolle</a>.</p>';
	echo '<table class="widefat striped" style="max-width:700px"><tbody>';
	foreach ( array( 'Kurse in LifterLMS' => $c, 'Abschnitte' => $s, 'Lektionen' => $l, 'Mitgliedschaften' => $m, 'Quizze (werden nicht übernommen)' => $q, 'Personen mit Zugang in LifterLMS' => $t ? $en : 'Tabelle nicht gefunden', 'Schon im neuen System: Kurse' => $nk, 'Schon im neuen System: Lektionen' => $nl ) as $k => $v ) { echo '<tr><td>' . esc_html( $k ) . '</td><td><strong>' . esc_html( (string) $v ) . '</strong></td></tr>'; }
	echo '</tbody></table>';
	$steps = array(
		'mxk_import_content'  => array( '1. Kurse, Abschnitte und Lektionen übernehmen', 'Legt Kurse und Lektionen im neuen System an (Texte, Videos, Bilder, Reihenfolge, kostenlose Vorschau).' ),
		'mxk_import_bereiche' => array( '2. Gesperrte Seiten der Mitgliedschaften als Mitgliederbereiche übernehmen', 'Der Inhalt jeder Mitgliedschaft (Portal-Seite) sowie alle für sie gesperrten Seiten und Beiträge werden als Mitgliederbereich ins Plugin kopiert (ohne LifterLMS-Bausteine). Die Originale bleiben unverändert.' ),
		'mxk_import_users'    => array( '3. Zugänge und Fortschritt übernehmen', 'Wer in LifterLMS Zugang hat (direkt oder über eine Mitgliedschaft), bekommt ihn auch hier, für Kurse und Mitgliederbereiche. Erledigte Lektionen werden mitgenommen.' ),
		'mxk_import_produkte' => array( '4. Produkt-Zuordnung aus dem bisherigen Setup übernehmen', 'Übernimmt, welches gekaufte Produkt zu welchen Kursen und Bereichen gehört (aus dem Modul "WooCommerce → LifterLMS"). Danach unter "Produkte → Kurse" kontrollieren.' ),
		'mxk_clean_blocks'    => array( '5. Alte LifterLMS-Bausteine aus den Texten entfernen', 'Nach dem Import stehen in den Kursen noch Platzhalter wie "Block llms/course-information wird nicht unterstützt". Dieser Schritt entfernt sie. Die Kursübersicht, der Fortschritt und die Buttons kommen jetzt automatisch vom neuen System.' ),
	);
	foreach ( $steps as $act => $d ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:22px">'; wp_nonce_field( $act );
		echo '<input type="hidden" name="action" value="' . esc_attr( $act ) . '"><h3 style="margin-bottom:4px">' . esc_html( $d[0] ) . '</h3><p style="margin-top:0">' . esc_html( $d[1] ) . '</p><button class="button button-primary">Ausführen</button></form>';
	}
	foreach ( array( 'mxk_hide_orig' => array( '6. Original-Seiten verstecken (erst nach dem Umschalten!)', 'Setzt die alten gesperrten Seiten auf "privat" und leitet ihre Adressen auf die neuen Mitgliederbereiche um. Erst ausführen, wenn die Bereiche getestet sind.', 'Verstecken' ), 'mxk_show_orig' => array( 'Rückgängig: Original-Seiten wieder veröffentlichen', 'Stellt den früheren Status der Originale wieder her.', 'Wiederherstellen' ) ) as $act => $d ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:22px">'; wp_nonce_field( $act );
		echo '<input type="hidden" name="action" value="' . esc_attr( $act ) . '"><h3 style="margin-bottom:4px">' . esc_html( $d[0] ) . '</h3><p style="margin-top:0">' . esc_html( $d[1] ) . '</p><button class="button">' . esc_html( $d[2] ) . '</button></form>';
	}
}


// Alte LifterLMS-Bausteine (Bloecke wie llms/course-information) aus dem Text entfernen
function mxk_strip_llms( $c ) {
	// 1) Bloecke mit Inhalt komplett (LifterLMS-Bausteine sind reine Oberflaeche, kein eigener Text)
	$c = preg_replace( '/<!--\s*wp:(llms\/[\w\-]+)(?:\s+\{(?:(?!-->).)*?\})?\s*-->.*?<!--\s*\/wp:\1\s*-->\s*/s', '', $c );
	// 2) allein stehende Bloecke
	$c = preg_replace( '/<!--\s*wp:llms\/[\w\-]+(?:\s+\{(?:(?!-->).)*?\})?\s*\/-->\s*/s', '', $c );
	// 3) uebrig gebliebene Einzelmarken
	$c = preg_replace( '/<!--\s*\/?wp:llms\/[\w\-]+(?:\s+\{(?:(?!-->).)*?\})?\s*-->\s*/s', '', $c );
	return $c;
}

// Zeitbudget pro Klick: der Import hoert rechtzeitig auf (statt 500er-Fehler) und macht beim naechsten Klick weiter
function mxk_budget() { $m = (int) ini_get( 'max_execution_time' ); $b = $m > 0 ? max( 6, min( 25, (int) ( $m * 0.6 ) ) ) : 25; return (float) apply_filters( 'mxk_budget', $b ); }

// Bereits importierte Beitraege: alt (LifterLMS-ID) => neu
function mxk_src_index() {
	global $wpdb; $idx = array( 'mx_kurs' => array(), 'mx_lektion' => array(), 'mx_bereich' => array() );
	$rows = $wpdb->get_results( "SELECT pm.meta_value src, pm.post_id id, p.post_type t FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_mxk_src' AND p.post_type IN ('mx_kurs','mx_lektion','mx_bereich') AND p.post_status <> 'trash'" );
	foreach ( $rows as $r ) { $idx[ $r->t ][ (int) $r->src ] = (int) $r->id; }
	return $idx;
}

// Angefangene (durch Zeitlimit unterbrochene) Importe wieder aufgreifen statt doppelt anzulegen
function mxk_insert_or_adopt( $args, $unused = true ) {
	global $wpdb; static $orph = null;
	if ( null === $orph ) {
		$orph = array( 'mx_kurs' => array(), 'mx_lektion' => array(), 'mx_bereich' => array() );
		$rows = $wpdb->get_results( "SELECT p.ID, p.post_name, p.post_type FROM {$wpdb->posts} p WHERE p.post_type IN ('mx_kurs','mx_lektion','mx_bereich') AND p.post_status <> 'trash' AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} x WHERE x.post_id = p.ID AND x.meta_key IN ('_mxk_src','_mxk_kurs','_mxk_zugang'))" );
		foreach ( $rows as $r ) { $orph[ $r->post_type ][ $r->post_name ] = (int) $r->ID; }
	}
	$t = $args['post_type'];
	if ( isset( $orph[ $t ][ $args['post_name'] ] ) ) { $args['ID'] = $orph[ $t ][ $args['post_name'] ]; unset( $orph[ $t ][ $args['post_name'] ] ); return wp_update_post( $args, true ); }
	return wp_insert_post( $args, true );
}

add_action( 'admin_post_mxk_import_content', function () {
	mxk_admin_guard( 'mxk_import_content' );
	@set_time_limit( 120 );
	$t0 = microtime( true ); $budget = mxk_budget();
	$idx = mxk_src_index();
	$rep = array( 'kn' => 0, 'kv' => 0, 'ln' => 0, 'lv' => 0, 'lo' => 0 );
	$free = array();
	foreach ( mxk_ll_posts( 'llms_access_plan' ) as $pl ) { if ( 'yes' === get_post_meta( $pl->ID, '_llms_is_free', true ) ) { $free[ (int) get_post_meta( $pl->ID, '_llms_product_id', true ) ] = 1; } }
	$kmap = array();
	foreach ( mxk_ll_posts( 'course' ) as $c ) {
		$new = isset( $idx['mx_kurs'][ $c->ID ] ) ? $idx['mx_kurs'][ $c->ID ] : 0;
		if ( $new ) { $rep['kv']++; }
		else {
			$new = mxk_insert_or_adopt( array( 'post_type' => 'mx_kurs', 'post_title' => $c->post_title, 'post_content' => mxk_strip_llms( $c->post_content ), 'post_excerpt' => $c->post_excerpt, 'post_status' => $c->post_status, 'post_name' => $c->post_name, 'post_date' => $c->post_date, 'post_author' => $c->post_author ), true );
			if ( is_wp_error( $new ) ) { continue; }
			update_post_meta( $new, '_mxk_src', (string) $c->ID );
			update_post_meta( $new, '_mxk_zugang', isset( $free[ $c->ID ] ) ? 'frei' : 'kauf' );
			$en = function_exists( 'mxl_english_course_ids' ) && in_array( (int) $c->ID, mxl_english_course_ids(), true );
			update_post_meta( $new, '_mxk_sprache', $en ? 'en' : 'de' );
			$vid = get_post_meta( $c->ID, '_llms_video_embed', true ); if ( $vid ) { update_post_meta( $new, '_mxk_video', esc_url_raw( $vid ) ); }
			$th = get_post_thumbnail_id( $c->ID ); if ( $th ) { set_post_thumbnail( $new, $th ); }
			$rep['kn']++;
		}
		$kmap[ $c->ID ] = $new;
	}
	$sec = array();
	foreach ( mxk_ll_posts( 'section' ) as $s ) { $sec[ $s->ID ] = array( 'title' => $s->post_title, 'order' => (int) get_post_meta( $s->ID, '_llms_order', true ) ); }
	$complete = true;
	foreach ( mxk_ll_posts( 'lesson' ) as $l ) {
		$oldk = (int) get_post_meta( $l->ID, '_llms_parent_course', true );
		if ( empty( $kmap[ $oldk ] ) ) { $rep['lo']++; continue; }
		if ( isset( $idx['mx_lektion'][ $l->ID ] ) ) { $rep['lv']++; continue; }
		if ( microtime( true ) - $t0 > $budget ) { $complete = false; break; }
		$sid = (int) get_post_meta( $l->ID, '_llms_parent_section', true );
		$st = isset( $sec[ $sid ] ) ? $sec[ $sid ] : array( 'title' => '', 'order' => 0 );
		$new = mxk_insert_or_adopt( array( 'post_type' => 'mx_lektion', 'post_title' => $l->post_title, 'post_content' => mxk_strip_llms( $l->post_content ), 'post_status' => $l->post_status, 'post_name' => $l->post_name, 'post_date' => $l->post_date, 'post_author' => $l->post_author ), true );
		if ( is_wp_error( $new ) ) { continue; }
		update_post_meta( $new, '_mxk_src', (string) $l->ID );
		update_post_meta( $new, '_mxk_kurs', $kmap[ $oldk ] );
		update_post_meta( $new, '_mxk_abschnitt', $st['title'] );
		update_post_meta( $new, '_mxk_reihe', $st['order'] * 1000 + (int) get_post_meta( $l->ID, '_llms_order', true ) );
		update_post_meta( $new, '_mxk_vorschau', 'yes' === get_post_meta( $l->ID, '_llms_free_lesson', true ) ? '1' : '' );
		$v = get_post_meta( $l->ID, '_llms_video_embed', true ); if ( $v ) { update_post_meta( $new, '_mxk_video', esc_url_raw( $v ) ); }
		$a = get_post_meta( $l->ID, '_llms_audio_embed', true ); if ( $a ) { update_post_meta( $new, '_mxk_audio', esc_url_raw( $a ) ); }
		$th = get_post_thumbnail_id( $l->ID ); if ( $th ) { set_post_thumbnail( $new, $th ); }
		$rep['ln']++;
	}
	$mm = array();
	foreach ( mxk_ll_posts( 'llms_membership' ) as $m ) {
		$list = array();
		foreach ( (array) get_post_meta( $m->ID, '_llms_auto_enroll', true ) as $oc ) { if ( ! empty( $kmap[ (int) $oc ] ) ) { $list[] = $kmap[ (int) $oc ]; } }
		$mm[ $m->ID ] = array( 'title' => $m->post_title, 'kurse' => $list );
	}
	update_option( 'mxk_map', array( 'kurs' => $kmap, 'mitgl' => $mm ), false );
	$mm = mxk_merge_bereiche( array( 'mitgl' => $mm ) );
	$msg = sprintf( 'Kurse neu: %d (schon vorhanden: %d). Lektionen neu: %d (schon vorhanden: %d). Lektionen ohne Kurs übersprungen: %d.', $rep['kn'], $rep['kv'], $rep['ln'], $rep['lv'], $rep['lo'] );
	$msg = $complete ? '<strong>Fertig.</strong> ' . $msg . ' Prüfe das Ergebnis im Reiter "Kontrolle".'
		: '<strong>Noch nicht fertig:</strong> Das Zeitlimit des Servers wurde fast erreicht, deshalb wurde hier sauber angehalten. <strong>Bitte noch einmal auf "Ausführen" klicken</strong>, es geht dort weiter, wo es aufgehört hat. Bisher: ' . $msg;
	if ( $complete && $mm ) {
		$msg .= '<br><strong>Mitgliedschaften und ihre Kurse:</strong><br>';
		foreach ( $mm as $id => $d ) { $msg .= esc_html( $d['title'] ) . ' (' . (int) $id . '): ' . ( $d['kurse'] ? esc_html( implode( ', ', array_map( 'get_the_title', $d['kurse'] ) ) ) : '<em>keine Kurse gefunden</em>' ) . '<br>'; }
	}
	mxk_admin_back( 'import', $msg );
} );


// Mitgliedschaft => Kurse + Mitgliederbereiche (Bereiche stehen in der Option mxk_bmap: Mitgliedschaft => [neue IDs])
function mxk_merge_bereiche( $map ) {
	$mm = isset( $map['mitgl'] ) ? $map['mitgl'] : array();
	$b = (array) get_option( 'mxk_bmap', array() );
	foreach ( $b as $mid => $ids ) {
		if ( ! isset( $mm[ $mid ] ) ) { $mm[ $mid ] = array( 'title' => '#' . $mid, 'kurse' => array() ); }
		$mm[ $mid ]['kurse'] = array_values( array_unique( array_map( 'intval', array_merge( (array) $mm[ $mid ]['kurse'], (array) $ids ) ) ) );
	}
	return $mm;
}
// Gesperrte Seiten/Beitraege je Mitgliedschaft (LifterLMS: _llms_restriction_levels)
function mxk_ll_restricted() {
	global $wpdb; $out = array();
	$ids = $wpdb->get_col( "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_llms_is_restricted' AND pm.meta_value = 'yes' AND p.post_status <> 'trash' AND p.post_type NOT IN ('mx_kurs','mx_lektion','mx_bereich','course','lesson','llms_membership') ORDER BY p.ID" );
	foreach ( $ids as $pid ) {
		$lv = get_post_meta( $pid, '_llms_restriction_levels', true );
		$lv = is_array( $lv ) ? $lv : ( $lv ? array( $lv ) : array() );
		$lv = array_values( array_filter( array_map( 'intval', $lv ) ) );
		if ( $lv ) { $out[ (int) $pid ] = $lv; }
	}
	return $out;
}
add_action( 'admin_post_mxk_import_bereiche', function () {
	mxk_admin_guard( 'mxk_import_bereiche' );
	@set_time_limit( 120 );
	$idx = mxk_src_index(); $res = mxk_ll_restricted();
	$bmap = array(); $n = 0; $v = 0; $lines = array();
	// Die Mitgliedschaft selbst kann eine Portal-Seite mit Inhalt sein (z. B. "Essenzen Portal"): auch sie als Bereich uebernehmen
	$freeplan = array();
	foreach ( mxk_ll_posts( 'llms_access_plan' ) as $pl ) { if ( 'yes' === get_post_meta( $pl->ID, '_llms_is_free', true ) ) { $freeplan[ (int) get_post_meta( $pl->ID, '_llms_product_id', true ) ] = 1; } }
	foreach ( mxk_ll_posts( 'llms_membership' ) as $m ) {
		$txt = trim( wp_strip_all_tags( mxk_strip_llms( $m->post_content ) ) );
		if ( '' === $txt ) { $lines[] = esc_html( $m->post_title ) . ' (Mitgliedschaft ' . (int) $m->ID . '): kein eigener Inhalt, übersprungen'; continue; }
		$new = isset( $idx['mx_bereich'][ $m->ID ] ) ? $idx['mx_bereich'][ $m->ID ] : 0;
		if ( $new ) { $v++; }
		else {
			$new = mxk_insert_or_adopt( array( 'post_type' => 'mx_bereich', 'post_title' => $m->post_title, 'post_content' => mxk_strip_llms( $m->post_content ), 'post_excerpt' => $m->post_excerpt, 'post_status' => $m->post_status, 'post_name' => $m->post_name . '-b', 'post_date' => $m->post_date, 'post_author' => $m->post_author ), true );
			if ( is_wp_error( $new ) ) { continue; }
			update_post_meta( $new, '_mxk_src', (string) $m->ID ); update_post_meta( $new, '_mxk_src_typ', 'mitgliedschaft' );
			update_post_meta( $new, '_mxk_zugang', 'kauf' ); update_post_meta( $new, '_mxk_sprache', 'de' );
			$th = get_post_thumbnail_id( $m->ID ); if ( $th ) { set_post_thumbnail( $new, $th ); }
			$n++;
		}
		if ( isset( $freeplan[ $m->ID ] ) && ! get_post_meta( $new, '_mxk_frei_gesetzt', true ) ) { update_post_meta( $new, '_mxk_zugang', 'frei' ); update_post_meta( $new, '_mxk_frei_gesetzt', '1' ); $lines[] = esc_html( $m->post_title ) . ': als kostenlos (Anmeldung) markiert'; }
		if ( ! get_post_meta( $new, '_mxk_old_path', true ) ) { update_post_meta( $new, '_mxk_old_path', trim( (string) wp_parse_url( get_permalink( $m->ID ), PHP_URL_PATH ), '/' ) ); }
		$bmap[ $m->ID ][] = (int) $new;
		$lines[] = esc_html( $m->post_title ) . ' (Mitgliedschaft ' . (int) $m->ID . '): Portal-Inhalt als Bereich übernommen';
	}
	foreach ( $res as $pid => $levels ) {
		$p = get_post( $pid ); if ( ! $p ) { continue; }
		$new = isset( $idx['mx_bereich'][ $pid ] ) ? $idx['mx_bereich'][ $pid ] : 0;
		if ( $new ) { $v++; }
		else {
			$new = mxk_insert_or_adopt( array( 'post_type' => 'mx_bereich', 'post_title' => $p->post_title, 'post_content' => mxk_strip_llms( $p->post_content ), 'post_excerpt' => $p->post_excerpt, 'post_status' => 'publish' === $p->post_status ? 'publish' : $p->post_status, 'post_name' => $p->post_name . '-b', 'post_date' => $p->post_date, 'post_author' => $p->post_author ), true );
			if ( is_wp_error( $new ) ) { continue; }
			update_post_meta( $new, '_mxk_src', (string) $pid );
			update_post_meta( $new, '_mxk_zugang', 'kauf' );
			update_post_meta( $new, '_mxk_sprache', function_exists( 'mxl_english_page_ids' ) && in_array( (int) $pid, (array) mxl_english_page_ids(), true ) ? 'en' : 'de' );
			$path = trim( (string) wp_parse_url( get_permalink( $pid ), PHP_URL_PATH ), '/' );
			update_post_meta( $new, '_mxk_old_path', $path );
			$th = get_post_thumbnail_id( $pid ); if ( $th ) { set_post_thumbnail( $new, $th ); }
			$n++;
		}
		foreach ( $levels as $mid ) { $bmap[ $mid ][] = (int) $new; }
		$lines[] = esc_html( $p->post_title ) . ' (' . esc_html( get_post_type( $pid ) ) . ' ' . (int) $pid . ') → Mitgliedschaft ' . implode( ', ', array_map( 'intval', $levels ) );
	}
	foreach ( $bmap as $k => $v2 ) { $bmap[ $k ] = array_values( array_unique( $v2 ) ); }
	update_option( 'mxk_bmap', $bmap, false );
	mxk_admin_back( 'import', sprintf( '<strong>Fertig.</strong> Mitgliederbereiche neu: %d (schon vorhanden: %d).<br>', $n, $v ) . implode( '<br>', $lines ) . '<br>Als Nächstes Schritt 3 (Zugänge) ausführen, damit die Mitglieder auch die Bereiche bekommen.' );
} );
function mxk_orig_ids() {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_mxk_src' AND p.post_type = 'mx_bereich' AND p.post_status <> 'trash' AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} z WHERE z.post_id = p.ID AND z.meta_key = '_mxk_src_typ')" ) );
}
add_action( 'admin_post_mxk_hide_orig', function () {
	mxk_admin_guard( 'mxk_hide_orig' ); $n = 0;
	foreach ( mxk_orig_ids() as $pid ) {
		$p = get_post( $pid ); if ( ! $p || 'private' === $p->post_status ) { continue; }
		update_post_meta( $pid, '_mxk_prev_status', $p->post_status );
		wp_update_post( array( 'ID' => $pid, 'post_status' => 'private' ) ); $n++;
	}
	mxk_admin_back( 'import', $n . ' Original-Seiten sind jetzt privat. Ihre alten Adressen leiten auf die neuen Bereiche um.' );
} );
add_action( 'admin_post_mxk_show_orig', function () {
	mxk_admin_guard( 'mxk_show_orig' ); $n = 0;
	foreach ( mxk_orig_ids() as $pid ) {
		$prev = get_post_meta( $pid, '_mxk_prev_status', true ); if ( ! $prev ) { continue; }
		wp_update_post( array( 'ID' => $pid, 'post_status' => $prev ) ); delete_post_meta( $pid, '_mxk_prev_status' ); $n++;
	}
	mxk_admin_back( 'import', $n . ' Original-Seiten wieder hergestellt.' );
} );
// Alte Adresse einer versteckten Seite => neuer Bereich (301)
add_action( 'wp', function () {
	if ( ! is_404() ) { return; }
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	if ( '' === $path ) { return; }
	$h = get_posts( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'numberposts' => 1, 'meta_key' => '_mxk_old_path', 'meta_value' => $path, 'fields' => 'ids', 'suppress_filters' => true ) );
	if ( ! $h ) {
		$seg = basename( $path ); // alte Adresse (z. B. /mitgliedschaft/xyz/ oder /seite/): letzter Teil = Name, Bereich heisst Name + '-b'
		$h = get_posts( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'name' => sanitize_title( $seg ) . '-b', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );
	}
	if ( $h ) { wp_safe_redirect( get_permalink( $h[0] ), 301 ); exit; }
}, 0 );

// Zugang und Fortschritt: in Etappen, mit Merkzettel (Phase + Position)
function mxk_ll_access_rows( $t, $kmap, $mm ) {
	global $wpdb;
	$ids = array_merge( array_keys( $kmap ), array_keys( $mm ) );
	if ( ! $ids ) { return array(); }
	$in = implode( ',', array_map( 'intval', $ids ) );
	return $wpdb->get_results( "SELECT t.user_id, t.post_id, t.meta_value FROM $t t JOIN (SELECT user_id, post_id, MAX(meta_id) m FROM $t WHERE meta_key='_status' AND post_id IN ($in) GROUP BY user_id, post_id) x ON x.m = t.meta_id WHERE t.meta_value = 'enrolled' ORDER BY t.user_id, t.post_id" );
}
function mxk_ll_done_rows( $t, $lmap ) {
	global $wpdb;
	if ( ! $lmap ) { return array(); }
	$in = implode( ',', array_map( 'intval', array_keys( $lmap ) ) );
	return $wpdb->get_results( "SELECT t.user_id, t.post_id FROM $t t JOIN (SELECT user_id, post_id, MAX(meta_id) m FROM $t WHERE meta_key='_is_complete' AND post_id IN ($in) GROUP BY user_id, post_id) x ON x.m = t.meta_id WHERE t.meta_value = 'yes' ORDER BY t.user_id, t.post_id" );
}
add_action( 'admin_post_mxk_import_users', function () {
	mxk_admin_guard( 'mxk_import_users' );
	@set_time_limit( 120 );
	global $wpdb;
	$t0 = microtime( true ); $budget = mxk_budget();
	$t = mxk_ll_table();
	if ( ! $t ) { mxk_admin_back( 'import', 'Die LifterLMS-Tabelle mit den Zugängen wurde nicht gefunden.' ); }
	$map = get_option( 'mxk_map', array() );
	if ( empty( $map['kurs'] ) ) { mxk_admin_back( 'import', 'Bitte zuerst Schritt 1 ausführen.' ); }
	$kmap = $map['kurs']; $mm = mxk_merge_bereiche( $map );
	$st = get_option( 'mxk_imp_users', array( 'phase' => 0, 'off' => 0, 'zug' => 0, 'fort' => 0 ) );
	$valid = array_flip( array_map( 'intval', (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->users}" ) ) );
	$complete = true;
	if ( 0 === (int) $st['phase'] ) {
		$rows = mxk_ll_access_rows( $t, $kmap, $mm );
		for ( $i = (int) $st['off']; $i < count( $rows ); $i++ ) {
			if ( 0 === $i % 25 && microtime( true ) - $t0 > $budget ) { $st['off'] = $i; $complete = false; break; }
			$r = $rows[ $i ]; $uid = (int) $r->user_id; $pid = (int) $r->post_id;
			if ( ! isset( $valid[ $uid ] ) ) { continue; }
			if ( isset( $kmap[ $pid ] ) ) { mxk_grant( $uid, $kmap[ $pid ], 'lifterlms' ); $st['zug']++; }
			elseif ( isset( $mm[ $pid ] ) ) { foreach ( $mm[ $pid ]['kurse'] as $nk ) { mxk_grant( $uid, $nk, 'lifterlms-mitgliedschaft' ); $st['zug']++; } }
		}
		if ( $complete ) { $st['phase'] = 1; $st['off'] = 0; }
	}
	if ( $complete && 1 === (int) $st['phase'] ) {
		$idx = mxk_src_index(); $lmap = $idx['mx_lektion'];
		$rows = mxk_ll_done_rows( $t, $lmap );
		for ( $i = (int) $st['off']; $i < count( $rows ); $i++ ) {
			if ( 0 === $i % 25 && microtime( true ) - $t0 > $budget ) { $st['off'] = $i; $complete = false; break; }
			$r = $rows[ $i ];
			if ( ! isset( $valid[ (int) $r->user_id ] ) || empty( $lmap[ (int) $r->post_id ] ) ) { continue; }
			mxk_set_done( (int) $r->user_id, $lmap[ (int) $r->post_id ], true ); $st['fort']++;
		}
	}
	if ( ! $complete ) {
		update_option( 'mxk_imp_users', $st, false );
		mxk_admin_back( 'import', '<strong>Noch nicht fertig</strong> (' . ( 0 === (int) $st['phase'] ? 'Zugänge' : 'Fortschritt' ) . ', bisher ' . (int) $st['off'] . ' Einträge). Das Zeitlimit des Servers wurde fast erreicht, deshalb wurde hier sauber angehalten. <strong>Bitte noch einmal auf "Ausführen" klicken</strong>, es geht dort weiter.' );
	}
	delete_option( 'mxk_imp_users' );
	mxk_admin_back( 'import', sprintf( '<strong>Fertig.</strong> %d Zugänge geprüft/übernommen, %d erledigte Lektionen übernommen. Prüfe das Ergebnis im Reiter "Kontrolle".', $st['zug'], $st['fort'] ) );
} );

// ---- Tab Kontrolle: stimmt alles? -------------------------------------------
function mxk_tab_kontrolle() {
	global $wpdb;
	$map = get_option( 'mxk_map', array() );
	$idx = mxk_src_index();
	$courses = mxk_ll_posts( 'course' ); $lessons = mxk_ll_posts( 'lesson' );
	if ( ! $courses ) { echo '<p>In LifterLMS wurden keine Kurse gefunden. Ist LifterLMS aktiv? Zum Vergleichen muss es noch aktiv sein.</p>'; return; }
	$by = array();
	foreach ( $lessons as $l ) { $by[ (int) get_post_meta( $l->ID, '_llms_parent_course', true ) ][] = $l; }
	// Zugaenge laut LifterLMS (direkt + ueber Mitgliedschaft) je Kurs
	$t = mxk_ll_table(); $kmap = isset( $map['kurs'] ) ? $map['kurs'] : array(); $mm = mxk_merge_bereiche( $map );
	$want = array();
	if ( $t && $kmap ) {
		$oldfor = array(); foreach ( $mm as $mid => $d ) { $oldfor[ $mid ] = array(); }
		foreach ( mxk_ll_posts( 'llms_membership' ) as $m ) { $oldfor[ $m->ID ] = array_map( 'intval', (array) get_post_meta( $m->ID, '_llms_auto_enroll', true ) ); }
		foreach ( mxk_ll_access_rows( $t, $kmap, $mm ) as $r ) {
			$pid = (int) $r->post_id; $u = (int) $r->user_id;
			if ( isset( $kmap[ $pid ] ) ) { $want[ $pid ][ $u ] = 1; }
			elseif ( isset( $oldfor[ $pid ] ) ) { foreach ( $oldfor[ $pid ] as $oc ) { $want[ $oc ][ $u ] = 1; } }
		}
	}
	$bad = 0; $rows = '';
	foreach ( $courses as $c ) {
		$n_old = isset( $by[ $c->ID ] ) ? count( $by[ $c->ID ] ) : 0; $n_new = 0; $miss = array(); $diff = 0;
		foreach ( isset( $by[ $c->ID ] ) ? $by[ $c->ID ] : array() as $l ) {
			if ( isset( $idx['mx_lektion'][ $l->ID ] ) ) {
				$n_new++;
				$np = get_post( $idx['mx_lektion'][ $l->ID ] );
				if ( $np && strlen( $np->post_content ) !== strlen( $l->post_content ) ) { $diff++; }
			} else { $miss[] = $l->post_title; }
		}
		$kn = isset( $idx['mx_kurs'][ $c->ID ] ) ? $idx['mx_kurs'][ $c->ID ] : 0;
		$ok_course = (bool) $kn;
		$acc_old = isset( $want[ $c->ID ] ) ? count( $want[ $c->ID ] ) : 0; $acc_new = 0; $acc_miss = 0;
		if ( $kn ) {
			$have = array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . mxk_t( 'zugang' ) . ' WHERE kurs_id=%d', $kn ) ) ) );
			$acc_new = count( $have );
			foreach ( isset( $want[ $c->ID ] ) ? array_keys( $want[ $c->ID ] ) : array() as $u ) { if ( ! isset( $have[ $u ] ) && get_userdata( $u ) ) { $acc_miss++; } }
		}
		$problem = ! $ok_course || $miss || $acc_miss;
		if ( $problem ) { $bad++; }
		$rows .= '<tr' . ( $problem ? ' style="background:#fde8e8"' : '' ) . '><td><strong>' . esc_html( $c->post_title ) . '</strong>' . ( $ok_course ? '' : '<br><span style="color:#b32d2e">Kurs fehlt im neuen System</span>' ) . ( $miss ? '<br><span style="color:#b32d2e">Fehlt: ' . esc_html( implode( ', ', array_slice( $miss, 0, 8 ) ) ) . ( count( $miss ) > 8 ? ' …' : '' ) . '</span>' : '' ) . '</td>';
		$rows .= '<td>' . $n_old . '</td><td>' . $n_new . '</td><td>' . ( $diff ? $diff . ' mit anderer Textlänge' : 'gleich' ) . '</td><td>' . $acc_old . '</td><td>' . $acc_new . ( $acc_miss ? ' <span style="color:#b32d2e">(' . $acc_miss . ' fehlen)</span>' : '' ) . '</td></tr>';
	}
	$n_old_all = count( $lessons ); $n_new_all = count( $idx['mx_lektion'] );
	echo $bad || $n_old_all > $n_new_all
		? '<div class="notice notice-warning inline"><p><strong>Es ist noch nicht alles übernommen.</strong> Rot markierte Zeilen zeigen, was fehlt. Führe die Import-Schritte erneut aus (sie machen dort weiter, wo sie aufgehört haben) und lade diese Seite neu.</p></div>'
		: '<div class="notice notice-success inline"><p><strong>Alles übernommen.</strong> Jeder Kurs, jede Lektion und jeder Zugang aus LifterLMS ist im neuen System vorhanden.</p></div>';
	echo '<p>Gesamt: ' . count( $courses ) . ' Kurse, ' . $n_old_all . ' Lektionen in LifterLMS, davon ' . $n_new_all . ' im neuen System.</p>';
	echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th>Kurs</th><th>Lektionen LifterLMS</th><th>Lektionen neu</th><th>Inhalt</th><th>Zugänge LifterLMS</th><th>Zugänge neu</th></tr></thead><tbody>' . $rows . '</tbody></table>';
	echo '<p class="description" style="max-width:900px">"Inhalt: mit anderer Textlänge" heißt nur, dass sich der Text einer Lektion seit dem Import geändert hat (zum Beispiel durch deine Bearbeitung). "Zugänge neu" kann höher sein als in LifterLMS, wenn seit dem Import jemand neu gekauft hat. Quizze werden nicht übernommen.</p>';
}


add_action( 'admin_post_mxk_clean_blocks', function () {
	mxk_admin_guard( 'mxk_clean_blocks' );
	global $wpdb;
	$n = 0; $short = array();
	foreach ( get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ), 'post_status' => 'any', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
		$new = mxk_strip_llms( $p->post_content );
		if ( $new !== $p->post_content ) { $wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => $p->ID ) ); clean_post_cache( $p->ID ); $n++; }
		if ( preg_match( '/\[(?:lifterlms|llms)[\w_\-]*/i', $new ) ) { $short[] = $p->post_title; }
	}
	$msg = '<strong>Fertig.</strong> ' . $n . ' Beiträge bereinigt.';
	if ( $short ) { $msg .= '<br>In diesen Texten stehen noch LifterLMS-Shortcodes (bitte von Hand entfernen): ' . esc_html( implode( ', ', array_slice( $short, 0, 15 ) ) ) . ( count( $short ) > 15 ? ' …' : '' ); }
	mxk_admin_back( 'import', $msg );
} );

// Bisherige Zuordnung aus dem Modul "WooCommerce -> LifterLMS" (Produkt-ID => LifterLMS-Mitgliedschaft/Kurs)
function mxk_legacy_pairs() {
	$essenz = array( 20793, 24278, 20307, 21800, 21801, 23995, 16099, 21803, 20349, 21101, 20336, 21266, 20331, 20774, 20323, 20773, 21646, 23999, 19784, 15932, 15942, 20797, 27853, 21684 );
	$pairs = array();
	foreach ( $essenz as $pid ) { $pairs[ $pid ] = 33411; }
	$pairs += array( 28749 => 33485, 25799 => 33489, 32762 => 33483, 28744 => 33492, 28742 => 33492, 28738 => 33492, 28729 => 33492, 28730 => 33492,
		26805 => 33601, 27811 => 33529, 26829 => 33901, 26810 => 33850, 26822 => 33808, 26807 => 33723, 26819 => 33892, 26826 => 33420, 26824 => 33948 );
	return $pairs;
}

add_action( 'admin_post_mxk_import_produkte', function () {
	mxk_admin_guard( 'mxk_import_produkte' );
	$map = get_option( 'mxk_map', array() );
	if ( empty( $map['kurs'] ) ) { mxk_admin_back( 'import', 'Bitte zuerst Schritt 1 ausführen.' ); }
	$kmap = $map['kurs']; $mm = mxk_merge_bereiche( $map );
	$pairs = mxk_legacy_pairs();
	$cur = (array) get_option( 'mxk_produkte', array() ); $ok = 0; $miss = array();
	foreach ( $pairs as $pid => $old ) {
		$ks = array();
		if ( isset( $kmap[ $old ] ) ) { $ks = array( (int) $kmap[ $old ] ); }
		elseif ( isset( $mm[ $old ] ) ) { $ks = array_map( 'intval', $mm[ $old ]['kurse'] ); }
		if ( $ks ) { $cur[ $pid ] = array_values( array_unique( array_merge( isset( $cur[ $pid ] ) ? (array) $cur[ $pid ] : array(), $ks ) ) ); $ok++; }
		else { $miss[ $old ] = 1; }
	}
	update_option( 'mxk_produkte', $cur, false );
	$msg = $ok . ' Produkte zugeordnet.';
	if ( $miss ) { $msg .= '<br>Ohne Kurse (LifterLMS-ID: ' . esc_html( implode( ', ', array_keys( $miss ) ) ) . '): Dort waren in der Mitgliedschaft keine Kurse hinterlegt. Bitte unter "Produkte → Kurse" von Hand ergänzen.'; }
	mxk_admin_back( 'import', $msg );
} );
