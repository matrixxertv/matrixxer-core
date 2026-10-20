<?php
/**
 * Matrixxer Core: Traumprotokoll (Praefix mxtr_).
 * Reiter "Traumprotokoll" in der Community: schnelle Eintraege am Morgen, Auswertung, Export, Erinnerungs-Mail.
 * Dazu optionale Stimmungs- und Gefuehlsauswahl im normalen Tagebuch.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

// ---------------------------------------------------------------------------
// Auswahllisten
// ---------------------------------------------------------------------------
function mxtr_arten() {
	return array( 'traum' => 'Traum', 'klar' => 'Klartraum', 'astral' => 'Astralreise', 'hypno' => 'Hypnagoger Zustand', 'nichts' => 'Nichts erinnert' );
}
function mxtr_stimmungen() {
	return array( 1 => '&#128532; Schwer', 2 => '&#128564; Müde', 3 => '&#128578; Okay', 4 => '&#128522; Gut', 5 => '&#129321; Strahlend' );
}
function mxtr_kat() {
	return array(
		'bild' => array( 'Bilder', array( 'fliegen' => 'Fliegen', 'wasser' => 'Wasser', 'licht' => 'Licht', 'menschen' => 'Bekannte Menschen', 'verstorbene' => 'Verstorbene', 'tiere' => 'Tiere', 'raeume' => 'Häuser und Räume', 'natur' => 'Natur', 'fallen' => 'Fallen', 'weltall' => 'Sterne und Weltall', 'symbole' => 'Symbole und Muster' ) ),
		'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe', 'freude' => 'Freude', 'liebe' => 'Liebe', 'staunen' => 'Staunen', 'freiheit' => 'Freiheit', 'angst' => 'Angst', 'trauer' => 'Trauer', 'verwirrung' => 'Verwirrung' ) ),
		'sinne' => array( 'Geruch, Klang, Körper', array( 'blumen' => 'Blumenduft', 'rauch' => 'Rauch oder Erde', 'meer' => 'Meeresduft', 'suess' => 'Süßer Duft', 'klang' => 'Klang oder Summen', 'vibration' => 'Vibration', 'waerme' => 'Wärme', 'kaelte' => 'Kälte', 'schweben' => 'Schweben' ) ),
	);
}
function mxtr_tag_label( $s ) {
	list( $k, $v ) = array_pad( explode( ':', $s, 2 ), 2, '' ); $kat = mxtr_kat();
	if ( isset( $kat[ $k ] ) && '' !== $v && '~' === $v[0] ) { $w = substr( $v, 1 ); return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $w, 0, 1 ) ) . mb_substr( $w, 1 ) : ucfirst( $w ); }
	return isset( $kat[ $k ][1][ $v ] ) ? $kat[ $k ][1][ $v ] : '';
}
function mxtr_essenzen() {
	$l = preg_split( '/\r\n|\r|\n/', (string) get_option( 'mxtr_essenzen', '' ) ); $o = array();
	foreach ( $l as $x ) { $x = trim( $x ); if ( '' !== $x ) { $o[] = $x; } }
	return array_values( array_unique( $o ) );
}
function mxtr_t( $n ) { global $wpdb; return $wpdb->prefix . 'mxtr_' . $n; }
function mxtr_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n ) : substr( $s, 0, $n ); }

add_action( 'init', function () {
	if ( get_option( 'mxtr_db_version' ) === '2' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . mxtr_t( 'eintrag' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		tag date NOT NULL,
		art varchar(10) NOT NULL DEFAULT 'traum',
		klarheit tinyint(1) NOT NULL DEFAULT 0,
		stimmung tinyint(1) NOT NULL DEFAULT 0,
		tags text NOT NULL,
		essenz varchar(80) NOT NULL DEFAULT '',
		text mediumtext NOT NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_tag (user_id,tag)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . mxtr_t( 'tb' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		tag date NOT NULL,
		stimmung tinyint(1) NOT NULL DEFAULT 0,
		tags text NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_tag (user_id,tag)
	) $c;" );
	$st = $wpdb->suppress_errors( true ); $wpdb->get_results( 'SELECT eindruck FROM ' . mxtr_t( 'eintrag' ) . ' LIMIT 1' );
	if ( '' !== $wpdb->last_error ) { $wpdb->query( 'ALTER TABLE ' . mxtr_t( 'eintrag' ) . ' ADD COLUMN eindruck mediumtext NULL' ); } // Spalte sicher nachruesten
	$wpdb->suppress_errors( $st );
	update_option( 'mxtr_db_version', '2', false );
}, 7 );

// ---------------------------------------------------------------------------
// Chips (Auswahl zum Antippen)
// ---------------------------------------------------------------------------
function mxtr_chips( $name, $opts, $sel, $einzel = false ) {
	$h = '<div class="mxtr-chips">';
	foreach ( $opts as $k => $l ) {
		$on = $einzel ? ( (string) $sel === (string) $k ) : in_array( (string) $k, (array) $sel, true );
		$h .= '<label class="mxtr-chip"><input type="' . ( $einzel ? 'radio' : 'checkbox' ) . '" name="' . esc_attr( $name . ( $einzel ? '' : '[]' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $on, true, false ) . '><span>' . wp_kses( $l, array() ) . '</span></label>';
	}
	return $h . '</div>';
}
function mxtr_chip_gruppen( $tags, $kopf = true ) {
	$sel = array(); foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { list( $a, $b ) = array_pad( explode( ':', $x, 2 ), 2, '' ); $sel[ $a ][] = $b; }
	$h = '';
	foreach ( mxtr_kat() as $k => $d ) {
		$eig = array(); foreach ( (array) ( $sel[ $k ] ?? array() ) as $v ) { if ( '' !== $v && '~' === $v[0] ) { $eig[] = mxtr_tag_label( $k . ':' . $v ); } }
		$h .= '<p class="mxk-small mxtr-lab">' . esc_html( $d[0] ) . '</p>' . mxtr_chips( 'mxtr_' . $k, $d[1], $sel[ $k ] ?? array() )
			. '<input type="text" class="mxtr-eigen" name="mxtr_' . esc_attr( $k ) . '_eigen" maxlength="120" value="' . esc_attr( implode( ', ', $eig ) ) . '" placeholder="Eigenes ergänzen, mehrere mit Komma trennen">';
	}
	return $h;
}
function mxtr_tags_aus_post() {
	$o = array();
	foreach ( mxtr_kat() as $k => $d ) {
		foreach ( (array) ( $_POST[ 'mxtr_' . $k ] ?? array() ) as $v ) { $v = sanitize_key( $v ); if ( isset( $d[1][ $v ] ) ) { $o[] = $k . ':' . $v; } }
		$eig = sanitize_text_field( wp_unslash( $_POST[ 'mxtr_' . $k . '_eigen' ] ?? '' ) ); $n = 0;
		foreach ( explode( ',', $eig ) as $w ) {
			$w = trim( preg_replace( '/\s+/', ' ', preg_replace( '/[:~,]+/', ' ', $w ) ) ); $w = function_exists( 'mb_strtolower' ) ? mb_strtolower( mxtr_len( $w, 30 ) ) : strtolower( mxtr_len( $w, 30 ) );
			if ( '' === $w || $n >= 6 ) { continue; } $o[] = $k . ':~' . $w; $n++;
		}
	}
	return implode( ',', array_values( array_unique( $o ) ) );
}
function mxtr_tag_chips_ro( $tags, $st = 0 ) {
	$h = '';
	if ( $st && isset( mxtr_stimmungen()[ $st ] ) ) { $h .= '<span class="mxtr-pill">' . wp_kses( mxtr_stimmungen()[ $st ], array() ) . '</span>'; }
	foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { $l = mxtr_tag_label( $x ); if ( $l ) { $h .= '<span class="mxtr-pill">' . esc_html( $l ) . '</span>'; } }
	return $h ? '<p class="mxtr-pills">' . $h . '</p>' : '';
}

// ---------------------------------------------------------------------------
// Kleine Auswahl im normalen Tagebuch
// ---------------------------------------------------------------------------
add_filter( 'mxco_form_extra', function ( $h, $uid, $heute ) {
	global $wpdb;
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', $uid, current_time( 'Y-m-d' ) ) );
	$o = '<details class="mxtr-mehr"' . ( $r ? ' open' : '' ) . '><summary>Stimmung festhalten (optional)</summary><input type="hidden" name="mxtr_tb" value="1">'
		. '<p class="mxk-small mxtr-lab">Stimmung heute</p>' . mxtr_chips( 'mxtr_stimmung', mxtr_stimmungen(), $r ? (int) $r->stimmung : 0, true ) . '</details>';
	return $h . $o;
}, 10, 3 );
add_action( 'mxco_gespeichert', function ( $uid ) {
	if ( empty( $_POST['mxtr_tb'] ) || empty( $_POST['action'] ) || 'mxco_save' !== $_POST['action'] ) { return; }
	global $wpdb; $tag = current_time( 'Y-m-d' ); $st = (int) ( $_POST['mxtr_stimmung'] ?? 0 ); $st = isset( mxtr_stimmungen()[ $st ] ) ? $st : 0; $tags = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT tags FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( ! $st && '' === $tags ) { $wpdb->delete( mxtr_t( 'tb' ), array( 'user_id' => $uid, 'tag' => $tag ) ); return; }
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'tb' ), array( 'stimmung' => $st, 'tags' => $tags ), array( 'id' => $id ) ); }
	else { $wpdb->insert( mxtr_t( 'tb' ), array( 'user_id' => $uid, 'tag' => $tag, 'stimmung' => $st, 'tags' => $tags ) ); }
}, 5 );
add_filter( 'mxco_eintrag_extra', function ( $h, $e ) {
	global $wpdb;
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', (int) $e->user_id, $e->tag ) );
	return $r ? $h . mxtr_tag_chips_ro( $r->tags, (int) $r->stimmung ) : $h;
}, 10, 2 );

// ---------------------------------------------------------------------------
// Handler
// ---------------------------------------------------------------------------
// Freie Felder fuer Eindruecke: ohne Vorauswahl, jeder schreibt, was er mag
function mxtr_felder() { return array( 'bilder' => 'Bilder', 'duft' => 'Düfte', 'gefuehl' => 'Gefühle', 'ton' => 'Geräusche', 'orte' => 'Orte', 'personen' => 'Personen' ); }
function mxtr_eindruck_lesen( $json ) { $a = json_decode( (string) $json, true ); return is_array( $a ) ? $a : array(); }
function mxtr_eindruck_post( $alt = array(), $anhaengen = false ) {
	$out = $alt; $in = isset( $_POST['ein'] ) && is_array( $_POST['ein'] ) ? wp_unslash( $_POST['ein'] ) : array();
	foreach ( mxtr_felder() as $k => $l ) {
		if ( ! isset( $in[ $k ] ) ) { continue; }
		$v = mxtr_len( trim( sanitize_text_field( (string) $in[ $k ] ) ), 300 );
		if ( $anhaengen ) { if ( '' === $v ) { continue; } $out[ $k ] = isset( $alt[ $k ] ) && '' !== trim( (string) $alt[ $k ] ) ? mxtr_len( $alt[ $k ] . ' · ' . $v, 300 ) : $v; }
		else { $out[ $k ] = $v; }
	}
	return wp_json_encode( array_filter( $out, function ( $x ) { return '' !== trim( (string) $x ); } ), JSON_UNESCAPED_UNICODE );
}
function mxtr_felder_html( $vals = array() ) {
	$h = '<div class="mxtr-ein"><p class="mxk-small mxtr-lab">Eindrücke, wenn du magst (frei, in deinen Worten)</p>';
	foreach ( mxtr_felder() as $k => $l ) { $h .= '<label class="mxtr-e"><span>' . esc_html( $l ) . '</span><input type="text" name="ein[' . esc_attr( $k ) . ']" maxlength="300" value="' . esc_attr( $vals[ $k ] ?? '' ) . '" autocomplete="off"></label>'; }
	return $h . '</div>';
}
function mxtr_eindruck_ro( $json ) {
	$a = mxtr_eindruck_lesen( $json ); $o = '';
	foreach ( mxtr_felder() as $k => $l ) { if ( ! empty( $a[ $k ] ) ) { $o .= '<span class="mxtr-eo"><b>' . esc_html( $l ) . ':</b> ' . esc_html( $a[ $k ] ) . '</span> '; } }
	return '' !== $o ? '<p class="mxk-small mxtr-eoz">' . $o . '</p>' : '';
}
function mxtr_zurueck( $m = '', $x = array() ) { mxco_back( array( 'ansicht' => 'traum' ) + ( $m ? array( 'meld' => $m ) : array() ) + $x, '' ); }
function mxtr_datum_ok( $d ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ) { return false; }
	$t = strtotime( $d . ' 12:00:00 UTC' ); $h = strtotime( current_time( 'Y-m-d' ) . ' 12:00:00 UTC' );
	return $t && $t <= $h && $t >= $h - 3660 * DAY_IN_SECONDS; // beliebig weit zurueck (10 Jahre)
}
add_action( 'admin_post_mxtr_speichern', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_speichern' );
	global $wpdb; $uid = get_current_user_id();
	if ( ! mxco_stand( $uid ) ) { mxtr_zurueck(); }
	$tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) ); if ( ! mxtr_datum_ok( $tag ) ) { $tag = current_time( 'Y-m-d' ); }
	$art = sanitize_key( $_POST['art'] ?? '' ); if ( ! isset( mxtr_arten()[ $art ] ) ) { mxtr_zurueck( 'art' ); }
	$kl = (int) ( $_POST['klarheit'] ?? 0 ); $kl = ( 'nichts' !== $art && $kl >= 1 && $kl <= 5 ) ? $kl : 0;
	$st = (int) ( $_POST['mxtr_stimmung'] ?? 0 ); $st = isset( mxtr_stimmungen()[ $st ] ) ? $st : 0;
	$tags = 'nichts' === $art ? '' : mxtr_tags_aus_post();
	$es = trim( sanitize_text_field( wp_unslash( $_POST['essenz'] ?? '' ) ) ); $es = mxtr_len( $es, 80 ); $eg = trim( sanitize_text_field( wp_unslash( $_POST['essenz_eigen'] ?? '' ) ) ); if ( '' !== $eg ) { $es = mxtr_len( $eg, 80 ); }
	$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $text = mxtr_len( $text, 5000 );
	if ( ! mxco_limit( $uid, 60 ) ) { mxtr_zurueck( 'zuviel' ); }
	$d = array( 'art' => $art, 'klarheit' => $kl, 'stimmung' => $st, 'tags' => $tags, 'essenz' => $es, 'text' => $text, 'eindruck' => mxtr_eindruck_post() );
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'eintrag' ), $d, array( 'id' => $id ) ); }
	else { $wpdb->insert( mxtr_t( 'eintrag' ), $d + array( 'user_id' => $uid, 'tag' => $tag, 'datum' => current_time( 'mysql' ) ) ); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	mxtr_zurueck( 'ok', array( 'z' => time() ) );
} );
// Schnelleintrag: nur ein Textfeld (oder "nichts erinnert"), alles andere kann spaeter ergaenzt werden
add_action( 'admin_post_mxtr_schnell', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_schnell' );
	global $wpdb; $uid = get_current_user_id();
	if ( ! mxco_stand( $uid ) ) { mxtr_zurueck(); }
	$tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) ); if ( ! mxtr_datum_ok( $tag ) ) { $tag = current_time( 'Y-m-d' ); }
	$nichts = ! empty( $_POST['nichts'] );
	$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $text = mxtr_len( $text, 5000 );
	$ein_neu = $nichts ? '' : mxtr_eindruck_post( array(), true );
	if ( ! $nichts && '' === $text && '{}' === $ein_neu || ( ! $nichts && '' === $text && '[]' === $ein_neu ) ) { mxtr_zurueck( 'leer' ); }
	if ( ! mxco_limit( $uid, 60 ) ) { mxtr_zurueck( 'zuviel' ); }
	$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( $e ) {
		$neu = $nichts ? $e->text : ( '' !== trim( (string) $e->text ) ? $e->text . "\n\n" . $text : $text );
		$art = $nichts ? ( '' === trim( (string) $e->text ) ? 'nichts' : $e->art ) : ( 'nichts' === $e->art ? 'traum' : $e->art );
		$wpdb->update( mxtr_t( 'eintrag' ), array( 'art' => $art, 'text' => mxtr_len( $neu, 5000 ), 'eindruck' => $nichts ? $e->eindruck : mxtr_eindruck_post( mxtr_eindruck_lesen( $e->eindruck ), true ) ), array( 'id' => (int) $e->id ) );
	} else {
		$wpdb->insert( mxtr_t( 'eintrag' ), array( 'user_id' => $uid, 'tag' => $tag, 'art' => $nichts ? 'nichts' : 'traum', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => $nichts ? '' : $text, 'eindruck' => $nichts ? '' : $ein_neu, 'datum' => current_time( 'mysql' ) ) );
	}
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	mxtr_zurueck( 'schnell', array( 'z' => time() ) + ( $tag !== current_time( 'Y-m-d' ) ? array( 'datum' => $tag ) : array() ) );
} );
add_action( 'admin_post_mxtr_loeschen', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_loeschen' );
	global $wpdb; $uid = get_current_user_id(); $tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tag ) ) { $wpdb->delete( mxtr_t( 'eintrag' ), array( 'user_id' => $uid, 'tag' => $tag ) ); }
	mxtr_zurueck( 'geloescht' );
} );
add_action( 'admin_post_mxtr_einst', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_einst' );
	update_user_meta( get_current_user_id(), 'mxtr_mail', empty( $_POST['mail'] ) ? '0' : '1' );
	mxtr_zurueck( 'einst' );
} );
add_action( 'admin_post_mxtr_export', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_export' );
	global $wpdb; $uid = get_current_user_id(); $fmt = 'csv' === ( $_POST['fmt'] ?? '' ) ? 'csv' : 'txt';
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag ASC LIMIT 5000', $uid ) );
	nocache_headers();
	header( 'Content-Type: ' . ( 'csv' === $fmt ? 'text/csv' : 'text/plain' ) . '; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="traumprotokoll-' . current_time( 'Y-m-d' ) . '.' . $fmt . '"' );
	$arten = mxtr_arten();
	if ( 'csv' === $fmt ) {
		echo "\xEF\xBB\xBF"; $o = fopen( 'php://output', 'w' );
		fputcsv( $o, array( 'Datum', 'Art', 'Klarheit', 'Stimmung', 'Eindrücke', 'Essenz', 'Text' ), ';' );
		foreach ( $rows as $r ) { fputcsv( $o, array( $r->tag, $arten[ $r->art ] ?? $r->art, $r->klarheit ?: '', $r->stimmung ?: '', mxtr_tags_text( $r->tags ), $r->essenz, $r->text ), ';' ); }
		fclose( $o ); exit;
	}
	echo "Mein Traumprotokoll (Matrixxer)\nExportiert am " . current_time( 'j.n.Y' ) . "\n\n";
	foreach ( $rows as $r ) {
		echo date_i18n( 'j. F Y', strtotime( $r->tag ) ) . ' · ' . ( $arten[ $r->art ] ?? $r->art ) . ( $r->klarheit ? ' · Klarheit ' . $r->klarheit . ' von 5' : '' ) . "\n";
		$tt = mxtr_tags_text( $r->tags ); if ( $tt ) { echo 'Eindrücke: ' . $tt . "\n"; }
		if ( $r->essenz ) { echo 'Essenz: ' . $r->essenz . "\n"; }
		if ( '' !== $r->text ) { echo $r->text . "\n"; }
		echo "\n----------\n\n";
	}
	exit;
} );
function mxtr_tags_text( $tags ) { $o = array(); foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { $l = mxtr_tag_label( $x ); if ( $l ) { $o[] = $l; } } return implode( ', ', $o ); }
add_action( 'delete_user', function ( $uid ) {
	global $wpdb; $wpdb->delete( mxtr_t( 'eintrag' ), array( 'user_id' => $uid ) ); $wpdb->delete( mxtr_t( 'tb' ), array( 'user_id' => $uid ) );
} );

// ---------------------------------------------------------------------------
// Zahlen und Auswertung
// ---------------------------------------------------------------------------
function mxtr_stats( $uid ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag ASC LIMIT 3000', $uid ) );
	$best = 0; $run = 0; $prev = ''; $klar = 0; $astral = 0;
	foreach ( $rows as $r ) {
		$run = ( $prev && gmdate( 'Y-m-d', strtotime( $prev . ' +1 day' ) ) === $r->tag ) ? $run + 1 : 1; if ( $run > $best ) { $best = $run; } $prev = $r->tag;
		if ( 'klar' === $r->art ) { $klar++; } if ( 'astral' === $r->art ) { $astral++; }
	}
	return array( 'tr' => count( $rows ), 'trserie' => $best, 'klar' => $klar, 'astral' => $astral );
}
function mxtr_serie_aktuell( $uid ) {
	global $wpdb;
	$days = $wpdb->get_col( $wpdb->prepare( 'SELECT tag FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 400', $uid ) );
	if ( ! $days ) { return 0; }
	$today = current_time( 'Y-m-d' ); $yest = gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) );
	if ( $days[0] !== $today && $days[0] !== $yest ) { return 0; }
	$n = 0; $cur = $days[0]; foreach ( $days as $d ) { if ( $d === $cur ) { $n++; $cur = gmdate( 'Y-m-d', strtotime( $cur . ' -1 day' ) ); } else { break; } }
	return $n;
}
function mxtr_quote( $rows ) { if ( ! $rows ) { return 0; } $n = 0; foreach ( $rows as $r ) { if ( 'nichts' !== $r->art ) { $n++; } } return (int) round( 100 * $n / count( $rows ) ); }
function mxtr_auswertung( $uid ) {
	global $wpdb;
	$alle = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 1000', $uid ) );
	$h = '<div class="mxk-card mxtr-aus"><h3>Deine Auswertung</h3>';
	if ( count( $alle ) < 3 ) {
		return $h . '<p>Trage ein paar Tage ein, dann zeigt dir die Seite hier, wie oft du dich erinnerst, wie klar es ist und was bei dir immer wiederkommt. Schon ab 3 Einträgen geht es los. Auch „Nichts erinnert“ zählt, denn so sieht man den Fortschritt am besten.</p></div>';
	}
	$g30 = strtotime( current_time( 'Y-m-d' ) . ' -30 days' );
	$l30 = array_values( array_filter( $alle, function ( $r ) use ( $g30 ) { return strtotime( $r->tag ) >= $g30; } ) );
	$q = mxtr_quote( $l30 ); $klar30 = 0; $ast30 = 0; $ks = 0; $kn = 0;
	foreach ( $l30 as $r ) { if ( 'klar' === $r->art ) { $klar30++; } if ( 'astral' === $r->art ) { $ast30++; } if ( $r->klarheit ) { $ks += $r->klarheit; $kn++; } }
	$st = mxtr_stats( $uid );
	$h .= '<div class="mxtr-zahlen">'
		. '<div><b>' . (int) count( $l30 ) . '</b><span>Einträge in 30 Tagen</span></div>'
		. '<div><b>' . (int) $q . ' %</b><span>mit Erinnerung</span></div>'
		. '<div><b>' . ( $kn ? number_format_i18n( $ks / $kn, 1 ) : '–' ) . '</b><span>Ø Klarheit (1–5)</span></div>'
		. '<div><b>' . (int) $st['klar'] . '</b><span>Klarträume gesamt' . ( $klar30 ? ' (' . (int) $klar30 . ' in 30 Tagen)' : '' ) . '</span></div>'
		. '<div><b>' . (int) $st['astral'] . '</b><span>Astralreisen gesamt' . ( $ast30 ? ' (' . (int) $ast30 . ' in 30 Tagen)' : '' ) . '</span></div></div>';
	// Wochenverlauf: Anteil erinnerter Naechte der letzten 8 Wochen
	$wk = array();
	for ( $i = 7; $i >= 0; $i-- ) { $k = gmdate( 'o-W', strtotime( current_time( 'Y-m-d' ) . ' -' . $i . ' weeks' ) ); $wk[ $k ] = array(); }
	foreach ( $alle as $r ) { $k = gmdate( 'o-W', strtotime( $r->tag ) ); if ( isset( $wk[ $k ] ) ) { $wk[ $k ][] = $r; } }
	$h .= '<h4>Erinnerte Nächte pro Woche</h4><div class="mxtr-bars" role="img" aria-label="Erinnerte Nächte pro Woche">';
	$i = 0;
	foreach ( $wk as $k => $rs ) {
		$i++; $n = 0; foreach ( $rs as $r ) { if ( 'nichts' !== $r->art ) { $n++; } }
		$h .= '<div class="mxtr-bar" title="' . esc_attr( $n . ' von ' . count( $rs ) . ' Einträgen mit Erinnerung' ) . '"><span style="height:' . (int) min( 100, $n * 100 / 7 ) . '%"></span><em>' . ( 8 === $i ? 'jetzt' : '' ) . '</em><b>' . ( $n ?: '' ) . '</b></div>';
	}
	$h .= '</div><p class="mxk-small">Je Woche höchstens 7. Höhere Balken heißen: Du erinnerst dich öfter.</p>';
	// Haeufigstes
	$cnt = array();
	foreach ( $alle as $r ) { foreach ( array_filter( explode( ',', (string) $r->tags ) ) as $x ) { $cnt[ $x ] = ( $cnt[ $x ] ?? 0 ) + 1; } }
	$tb = $wpdb->get_col( $wpdb->prepare( 'SELECT tags FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d LIMIT 1000', $uid ) );
	foreach ( $tb as $tg ) { foreach ( array_filter( explode( ',', (string) $tg ) ) as $x ) { $cnt[ $x ] = ( $cnt[ $x ] ?? 0 ) + 1; } }
	if ( $cnt ) {
		$h .= '<h4>Was bei dir immer wiederkommt</h4>';
		foreach ( mxtr_kat() as $k => $d ) {
			$c = array(); foreach ( $cnt as $x => $n ) { if ( 0 === strpos( $x, $k . ':' ) ) { $c[ $x ] = $n; } }
			if ( ! $c ) { continue; } arsort( $c ); $c = array_slice( $c, 0, 3, true ); $p = array();
			foreach ( $c as $x => $n ) { $p[] = '<span class="mxtr-pill">' . esc_html( mxtr_tag_label( $x ) ) . ' · ' . (int) $n . 'x</span>'; }
			$h .= '<p class="mxtr-pills"><span class="mxk-small">' . esc_html( $d[0] ) . ':</span> ' . implode( '', $p ) . '</p>';
		}
	}
	// Essenz-Vergleich
	if ( count( $alle ) >= 15 ) {
		$gr = array(); foreach ( $alle as $r ) { if ( '' !== trim( $r->essenz ) ) { $gr[ mb_strtolower( trim( $r->essenz ) ) ][] = $r; } }
		$zeilen = array();
		foreach ( $gr as $name => $rs ) {
			if ( count( $rs ) < 4 ) { continue; }
			$ids = array(); foreach ( $rs as $r ) { $ids[ $r->id ] = 1; }
			$rest = array_values( array_filter( $alle, function ( $r ) use ( $ids ) { return ! isset( $ids[ $r->id ] ); } ) );
			if ( count( $rest ) < 4 ) { continue; }
			$a = mxtr_quote( $rs ); $b = mxtr_quote( $rest ); $diff = $a - $b;
			if ( abs( $diff ) >= 10 ) { $zeilen[] = array( abs( $diff ), 'An Tagen mit <b>' . esc_html( $rs[0]->essenz ) . '</b> (' . count( $rs ) . ' Einträge) hast du dich in ' . $a . ' % der Einträge erinnert, an den übrigen Tagen in ' . $b . ' %.' ); }
		}
		rsort( $zeilen );
		$h .= '<h4>Essenzen im Vergleich</h4>';
		if ( $zeilen ) { foreach ( array_slice( $zeilen, 0, 3 ) as $z ) { $h .= '<p>' . $z[1] . '</p>'; } }
		else { $h .= '<p>Bisher zeigt sich noch kein klarer Unterschied. Das ist normal. Trage weiter die Essenz mit ein, dann wird der Vergleich genauer.</p>'; }
		$h .= '<p class="mxk-small">Das ist nur ein Muster in deinen eigenen Einträgen und kein Beweis für eine Wirkung. Schlaf, Stress und Zufall spielen immer mit.</p>';
	} else {
		$h .= '<p class="mxk-small">Ab 15 Einträgen vergleicht die Seite auch, wie du dich mit und ohne bestimmte Essenzen erinnerst. Du hast ' . (int) count( $alle ) . '.</p>';
	}
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Ansicht
// ---------------------------------------------------------------------------
function mxtr_form_html( $uid, $tag ) {
	global $wpdb;
	$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	$heute = current_time( 'Y-m-d' ); $min = gmdate( 'Y-m-d', strtotime( $heute . ' -3660 days' ) );
	$h = '<div class="mxk-card" id="traumform"><h3>' . ( $tag === $heute ? 'Was hast du heute Nacht erlebt?' : 'Eintrag vom ' . esc_html( date_i18n( 'j. F', strtotime( $tag ) ) ) ) . '</h3>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_speichern">' . wp_nonce_field( 'mxtr_speichern', '_wpnonce', true, false )
		. '<p class="mxk-small mxtr-lab">Datum <input type="date" name="datum" value="' . esc_attr( $tag ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $heute ) . '" onchange="location.href=\'' . esc_url( mxco_url( array( 'ansicht' => 'traum' ) ) ) . '&amp;datum=\'+this.value+\'#traumform\'"></p>'
		. '<p class="mxk-small mxtr-lab">Was war es?</p>' . mxtr_chips( 'art', mxtr_arten(), $e ? $e->art : '', true )
		. '<p class="mxk-small mxtr-lab">Wie klar ist die Erinnerung? (1 verschwommen, 5 glasklar)</p>' . mxtr_chips( 'klarheit', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5' ), $e ? (int) $e->klarheit : 0, true )
		. '<p class="mxk-small mxtr-lab">Stimmung heute Morgen</p>' . mxtr_chips( 'mxtr_stimmung', mxtr_stimmungen(), $e ? (int) $e->stimmung : 0, true )
		. mxtr_chip_gruppen( $e ? $e->tags : '' );
	$list = mxtr_essenzen();
	$h .= '<p class="mxk-small mxtr-lab">Essenz, die du gestern genutzt hast (optional)</p>';
	if ( $list ) { $h .= '<select name="essenz"><option value="">keine</option>'; $cur = $e ? $e->essenz : ''; foreach ( $list as $x ) { $h .= '<option value="' . esc_attr( $x ) . '"' . selected( $cur, $x, false ) . '>' . esc_html( $x ) . '</option>'; } $h .= '</select> <input type="text" class="mxtr-eigen" name="essenz_eigen" maxlength="80" value="' . esc_attr( $cur && ! in_array( $cur, $list, true ) ? $cur : '' ) . '" placeholder="oder eine andere Essenz"> '; }
	else { $h .= '<input type="text" name="essenz" maxlength="80" value="' . esc_attr( $e ? $e->essenz : '' ) . '" placeholder="Name der Essenz">'; }
	$h .= mxtr_felder_html( $e ? mxtr_eindruck_lesen( $e->eindruck ) : array() ) . '<p class="mxk-small mxtr-lab">Deine Worte (optional)</p><textarea name="text" rows="5" maxlength="5000" placeholder="Was ist passiert? Stichworte reichen.">' . esc_textarea( $e ? $e->text : '' ) . '</textarea>'
		. '<p class="mxk-small">Nur du siehst dein Traumprotokoll. Es wird nirgends geteilt.</p><p><button class="mxk-btn">' . ( $e ? 'Eintrag aktualisieren' : 'Eintrag speichern' ) . '</button></p></form></div>';
	return $h;
}
function mxtr_schnell_html( $uid, $heute ) {
	global $wpdb;
	$e = $wpdb->get_row( $wpdb->prepare( 'SELECT art,text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) );
	$h = '<style>.mxtr-sn textarea{width:100%;min-height:96px;font-size:16px;box-sizing:border-box}.mxtr-sn .mxtr-bt{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;align-items:center}.mxtr-mehr{margin:14px 0}.mxtr-sum{display:flex;align-items:center;gap:10px;cursor:pointer;list-style:none;padding:16px 18px;border-radius:16px;background:#f3efff;border:2px solid #5b34d1;color:#14112b;font-weight:700;font-size:1.05rem;-webkit-tap-highlight-color:transparent}.mxtr-sum::-webkit-details-marker{display:none}.mxtr-sum span{flex:1}.mxtr-sum small{display:block;font-weight:400;font-size:.85rem;opacity:.75;margin-top:2px}.mxtr-sum i{flex:none;width:12px;height:12px;border-right:3px solid #5b34d1;border-bottom:3px solid #5b34d1;transform:rotate(45deg);margin:-4px 4px 0 0;transition:transform .2s}.mxtr-mehr[open]>.mxtr-sum i{transform:rotate(-135deg);margin:4px 4px 0 0}.mxtr-mehr[open]>.mxtr-sum{margin-bottom:12px}.mxtr-e{display:flex;gap:8px;align-items:center;margin:4px 0}.mxtr-e span{flex:0 0 86px;font-size:.9rem}.mxtr-e input{flex:1;min-width:0;font-size:16px}.mxtr-eoz{margin:6px 0}.mxtr-eo{display:inline-block;margin-right:10px}</style>';
	$h .= '<div class="mxk-card mxtr-sn" id="traumschnell"><h3>' . ( $e ? 'Noch etwas ergänzen?' : 'Schnell festhalten' ) . '</h3><p class="mxk-small">Ein paar Worte reichen. Alles andere ist freiwillig.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_schnell">' . wp_nonce_field( 'mxtr_schnell', '_wpnonce', true, false ) . '<p class="mxk-small mxtr-lab">Für welche Nacht? <input type="date" name="datum" value="' . esc_attr( $heute ) . '" max="' . esc_attr( $heute ) . '" min="' . esc_attr( gmdate( 'Y-m-d', strtotime( $heute . ' -3660 days' ) ) ) . '"><br><small>Du kannst auch einen früheren Tag wählen und nachtragen.</small></p>'
		. '<textarea name="text" maxlength="5000" placeholder="Was hast du heute Nacht erlebt? Stichworte reichen." aria-label="Traum"></textarea>' . mxtr_felder_html()
		. '<div class="mxtr-bt"><button class="mxk-btn">Speichern</button>'
		. ( $e ? '' : '<button class="mxk-btn mxk-btn2" name="nichts" value="1" formnovalidate>Nichts erinnert</button>' ) . '</div></form>'
		. '<p class="mxk-small">Tipp: Am Handy kannst du über das Mikrofon deiner Tastatur diktieren. Nur du siehst dein Traumprotokoll.</p></div>'
;
	return $h;
}
function mxtr_html( $uid ) {
	global $wpdb;
	$msg = array( 'ok' => 'Gespeichert.', 'schnell' => 'Festgehalten. Wenn du magst, kannst du unten noch Details ergänzen.', 'leer' => 'Schreib kurz ein paar Worte oder tippe auf „Nichts erinnert“.', 'geloescht' => 'Eintrag gelöscht.', 'einst' => 'Gespeichert.', 'art' => 'Bitte wähle zuerst, was es war.', 'zuviel' => 'Zu viele Versuche. Bitte später noch einmal.' );
	$m = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$h = '<div class="mxk-card mxtr-intro"><h3>Traumprotokoll</h3><p>Halte morgens in 30 Sekunden fest, was du erlebt hast: Traum, Klartraum, Astralreise oder auch nichts. Wenn du dranbleibst, zeigt dir die Seite Muster. Und mit der Zeit erinnerst du dich meist besser.</p>';
	$s = mxtr_serie_aktuell( $uid ); if ( $s >= 2 ) { $h .= '<p class="mxk-small">' . (int) $s . ' Tage in Folge eingetragen.</p>'; }
	$h .= '</div>';
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'art', 'zuviel', 'leer' ), true ) ? 'fehl' : 'ok' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$tag = isset( $_GET['datum'] ) ? sanitize_text_field( wp_unslash( $_GET['datum'] ) ) : ''; if ( ! mxtr_datum_ok( $tag ) ) { $tag = current_time( 'Y-m-d' ); }
	$heute = current_time( 'Y-m-d' ); $ed = $tag !== $heute || isset( $_GET['details'] );
	$h .= mxtr_schnell_html( $uid, $heute );
	$h .= '<details class="mxtr-mehr"' . ( $ed ? ' open' : '' ) . '><summary class="mxtr-sum"><span>Mehr Details ergänzen<small>Klarheit, Stimmung, Essenz</small></span><i aria-hidden="true"></i></summary>' . mxtr_form_html( $uid, $tag ) . '</details>' . mxtr_auswertung( $uid );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 20', $uid ) ); $arten = mxtr_arten();
	if ( $rows ) {
		$h .= '<h3 class="mxco-h">Letzte Einträge</h3>';
		foreach ( $rows as $r ) {
			$h .= '<div class="mxk-card mxco-entry"><div class="mxco-meta"><b>' . esc_html( date_i18n( 'j. F Y', strtotime( $r->tag ) ) ) . '</b> · ' . esc_html( $arten[ $r->art ] ?? '' ) . ( $r->klarheit ? ' · Klarheit ' . (int) $r->klarheit . '/5' : '' ) . ( $r->essenz ? ' · ' . esc_html( $r->essenz ) : '' ) . '</div>'
				. mxtr_tag_chips_ro( $r->tags, (int) $r->stimmung ) . ( '' !== $r->text ? '<p>' . mxco_fmt_text( $r->text ) . '</p>' : '' ) . mxtr_eindruck_ro( $r->eindruck )
				. '<div class="mxco-actions"><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxco_url( array( 'ansicht' => 'traum', 'datum' => $r->tag ) ) . '#traumform' ) . '">Bearbeiten</a>'
				. '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Eintrag löschen?\')"><input type="hidden" name="action" value="mxtr_loeschen"><input type="hidden" name="datum" value="' . esc_attr( $r->tag ) . '">' . wp_nonce_field( 'mxtr_loeschen', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">Löschen</button></form></div></div>';
		}
	}
	$exp = function ( $f, $l ) { return '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_export"><input type="hidden" name="fmt" value="' . $f . '">' . wp_nonce_field( 'mxtr_export', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">' . $l . '</button></form>'; };
	$h .= '<div class="mxk-card mxbd-fuss"><form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_einst">' . wp_nonce_field( 'mxtr_einst', '_wpnonce', true, false )
		. '<label class="mxk-small"><input type="checkbox" name="mail" value="1"' . checked( '1', (string) get_user_meta( $uid, 'mxtr_mail', true ), false ) . ' onchange="this.form.submit()"> Morgens eine kurze Erinnerungs-Mail bekommen</label></form>'
		. '<div class="mxbd-aktionen">' . $exp( 'txt', 'Als Text herunterladen' ) . $exp( 'csv', 'Als Tabelle (CSV)' ) . '</div></div>';
	$h .= '<p class="mxk-small mxtr-privat" style="text-align:center;margin:14px 0 4px">&#128274; Nur du siehst deine Träume. Dein Traumprotokoll ist privat und wird nicht mit der Community geteilt.</p>';
	return $h;
}
add_filter( 'mxco_tabs', function ( $t ) {
	$n = array();
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'tagebuch' === $k ) { $n['traum'] = array( 'Traumprotokoll', mxco_url( array( 'ansicht' => 'traum' ) ) ); } }
	return isset( $n['traum'] ) ? $n : $t + array( 'traum' => array( 'Traumprotokoll', mxco_url( array( 'ansicht' => 'traum' ) ) ) );
} );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'traum' === $ans ? mxtr_html( $uid ) : $x; }, 10, 3 );
add_filter( 'mxkonto_dashboard_extra', function ( $h, $uid ) {
	if ( ! mxco_stand( $uid ) ) { return $h; }
	$s = mxtr_serie_aktuell( $uid );
	return $h . '<div class="mxkonto-zg"><div class="mxk-card"><h3>Traumprotokoll</h3><p class="mxk-small">' . ( $s >= 2 ? (int) $s . ' Tage in Folge. ' : '' ) . 'Halte fest, was du erlebt hast.</p><a class="mxk-btn" href="' . esc_url( mxco_url( array( 'ansicht' => 'traum' ) ) ) . '">Jetzt eintragen</a></div></div>';
}, 11, 2 );

// ---------------------------------------------------------------------------
// Erinnerungs-Mail (stuendlicher Lauf, sendet nur morgens zwischen 7 und 11 Uhr)
// ---------------------------------------------------------------------------
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxtr_cron' ) ) { wp_schedule_event( time() + 300, 'hourly', 'mxtr_cron' ); } } );
add_action( 'mxtr_cron', 'mxtr_erinnern' );
function mxtr_erinnern( $stunde = null ) {
	$h = null === $stunde ? (int) current_time( 'G' ) : (int) $stunde;
	if ( $h < 7 || $h > 11 ) { return 0; }
	global $wpdb; $heute = current_time( 'Y-m-d' ); $n = 0;
	$ids = get_users( array( 'meta_key' => 'mxtr_mail', 'meta_value' => '1', 'fields' => 'ID', 'number' => 300 ) );
	foreach ( $ids as $uid ) {
		$uid = (int) $uid;
		if ( get_user_meta( $uid, 'mxtr_mail_tag', true ) === $heute ) { continue; }
		if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) ) ) { continue; }
		update_user_meta( $uid, 'mxtr_mail_tag', $heute );
		$u = get_userdata( $uid ); if ( ! $u ) { continue; }
		wp_mail( $u->user_email, 'Was hast du heute Nacht erlebt?', 'Hallo ' . mxco_name( $uid ) . ",\n\nhalte kurz fest, was du heute Nacht erlebt hast, solange du dich noch erinnerst. Auch „nichts erinnert“ zählt.\n\n" . mxco_url( array( 'ansicht' => 'traum' ) ) . "\n\nDiese Erinnerung kannst du im Reiter Traumprotokoll jederzeit ausschalten." );
		$n++;
	}
	return $n;
}

// ---------------------------------------------------------------------------
// Admin: Liste der Essenzen
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Traumprotokoll', 'Traumprotokoll', 'manage_options', 'mxtr-admin', function () {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		if ( isset( $_POST['mxtr_ess'] ) && check_admin_referer( 'mxtr_admin' ) ) { update_option( 'mxtr_essenzen', implode( "\n", array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', wp_unslash( $_POST['mxtr_ess'] ) ) ) ), false ); echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
		global $wpdb; $n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) ); $u = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT user_id) FROM ' . mxtr_t( 'eintrag' ) );
		echo '<div class="wrap"><h1>Traumprotokoll</h1><p>Bisher <b>' . $n . '</b> Einträge von <b>' . $u . '</b> Mitgliedern. Inhalte sind privat, hier siehst du nur die Zahlen.</p><form method="post">'; wp_nonce_field( 'mxtr_admin' );
		echo '<h2>Essenzen zur Auswahl</h2><p>Eine Essenz pro Zeile, so wie sie Mitglieder im Protokoll auswählen sollen. Bleibt das Feld leer, tippen die Mitglieder den Namen selbst ein.</p><textarea name="mxtr_ess" rows="12" class="large-text" style="max-width:480px">' . esc_textarea( implode( "\n", mxtr_essenzen() ) ) . '</textarea><p><button class="button button-primary">Speichern</button></p></form></div>';
	} );
} );
