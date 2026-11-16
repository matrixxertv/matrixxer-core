<?php
/**
 * Matrixxer Core: Buddy-System (Praefix mxbd_).
 * Zwei Mitglieder mit aehnlichem Wochenstand werden zusammengebracht.
 * Anstups-Knoepfe immer, kurze private Nachrichten nur wenn im Admin freigeschaltet.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

// ---------------------------------------------------------------------------
// Einstellungen und Hilfen
// ---------------------------------------------------------------------------
function mxbd_modus() {
	$m = get_option( 'mxbd_modus', 'aus' );
	return in_array( $m, array( 'aus', 'knoepfe', 'nachrichten' ), true ) ? $m : 'aus';
}
// Buddy ist zurzeit überall ausgeblendet (Funktion bleibt erhalten); mit add_filter( 'mxbd_sichtbar', '__return_true' ) wieder einschalten
function mxbd_sichtbar() { return (bool) apply_filters( 'mxbd_sichtbar', false ); }
function mxbd_t() { global $wpdb; return $wpdb->prefix . 'mxbd_nachricht'; }
function mxbd_knoepfe() {
	return array(
		'heute'  => 'Ich habe heute geschrieben',
		'schaffst' => 'Du schaffst das',
		'wie'    => 'Wie läuft es bei dir?',
	);
}
function mxbd_partner( $uid ) {
	$p = (int) get_user_meta( $uid, 'mxbd_partner', true );
	if ( $p && get_userdata( $p ) && (int) get_user_meta( $p, 'mxbd_partner', true ) === (int) $uid ) { return $p; }
	return 0;
}
function mxbd_paar( $a, $b ) { return min( (int) $a, (int) $b ) . '-' . max( (int) $a, (int) $b ); }
function mxbd_anzeige( $uid ) {
	return 'vorname' === get_user_meta( $uid, 'mxbd_name', true ) ? mxco_name( $uid ) : 'Dein Buddy';
}
function mxbd_limit( $uid, $max = 30 ) {
	$k = 'mxbd_rl_' . $uid; $n = (int) get_transient( $k );
	if ( $n >= $max ) { return false; }
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return true;
}
function mxbd_clean( $t ) {
	$t = trim( wp_strip_all_tags( (string) $t ) );
	$t = preg_replace( '~(https?://|www\.)\S+~iu', '…', $t );
	$t = preg_replace( '~[\w.+-]+@[\w-]+(\.[\w-]+)+~u', '…', $t );
	$t = preg_replace( '~\b[\w-]+\.(com|de|at|ch|net|org|io|me|app|info|eu|ly|link)\b\S*~iu', '…', $t );
	$t = preg_replace( '~\+?\d[\d\s\-/().]{6,}\d~', '…', $t );
	$t = preg_replace( "~[ \t]+~", ' ', $t );
	return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 500 ) : substr( $t, 0, 500 );
}
function mxbd_letzte_zeit( $uid ) {
	global $wpdb; $ts = 0;
	$d = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(datum) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) );
	if ( $d ) { $ts = max( $ts, strtotime( $d ) ); }
	if ( function_exists( 'mxz_t' ) ) {
		$z = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(zeit) FROM ' . mxz_t() . ' WHERE user_id=%d', $uid ) );
		if ( $z ) { $ts = max( $ts, strtotime( $z ) ); }
	}
	if ( function_exists( 'mxtr_t' ) ) {
		$t = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(tag) FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) );
		if ( $t ) { $ts = max( $ts, strtotime( $t . ' 12:00:00' ) ); }
	}
	return $ts;
}
function mxbd_zuletzt_aktiv( $uid ) {
	$ts = mxbd_letzte_zeit( $uid );
	if ( ! $ts ) { return -1; }
	return (int) floor( ( strtotime( current_time( 'Y-m-d' ) ) - strtotime( gmdate( 'Y-m-d', $ts ) ) ) / DAY_IN_SECONDS );
}
function mxbd_aktiv_text( $uid ) {
	$ts = mxbd_letzte_zeit( $uid ); if ( ! $ts ) { return ''; }
	$diff = strtotime( current_time( 'mysql' ) ) - $ts; if ( $diff < 0 ) { $diff = 0; }
	if ( $diff < 5 * MINUTE_IN_SECONDS ) { return 'gerade eben'; }
	if ( $diff < HOUR_IN_SECONDS ) { return 'vor ' . (int) floor( $diff / MINUTE_IN_SECONDS ) . ' Min.'; }
	if ( $diff < DAY_IN_SECONDS && gmdate( 'Y-m-d', $ts ) === current_time( 'Y-m-d' ) ) { return 'vor ' . (int) floor( $diff / HOUR_IN_SECONDS ) . ' Std.'; }
	$tage = mxbd_zuletzt_aktiv( $uid );
	return $tage <= 0 ? 'heute' : ( 1 === $tage ? 'gestern' : 'vor ' . (int) $tage . ' Tagen' );
}
// Was der Buddy sehen darf: Zaehler (Standard: Reality Check, Bewusst geworden, Meditation, Atemuebung)
function mxbd_teilen_liste( $uid ) {
	$m = get_user_meta( $uid, 'mxbd_teilen', true );
	if ( is_array( $m ) ) { return array_map( 'strval', $m ); }
	return array( 'reality', 'bewusst', 'meditation', 'atem' );
}
function mxbd_heute_html( $p ) {
	if ( ! function_exists( 'mxz_liste' ) ) { return ''; }
	$erlaubt = mxbd_teilen_liste( $p ); $zeilen = array();
	foreach ( mxz_liste() as $c ) {
		if ( ! in_array( $c['slug'], $erlaubt, true ) ) { continue; }
		$st = mxz_stand( $p, $c ); $n = (int) $st['heute']; if ( $n < 1 ) { continue; }
		$wert = 'tagesmal' === $c['art'] ? '✓' : $n . ( 'minuten' === $c['art'] ? ' Min.' : '' );
		$zeilen[] = '<li>' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . ': <b>' . esc_html( $wert ) . '</b></li>';
	}
	$h = '<div class="mxk-card mxbd-heute"><h3>Heute bei ' . esc_html( mxbd_anzeige( $p ) ) . '</h3>';
	$h .= $zeilen ? '<ul style="margin:6px 0 0 18px;padding:0">' . implode( '', $zeilen ) . '</ul>' : '<p class="mxk-small">Heute noch nichts geteilt.</p>';
	return $h . '</div>';
}
add_action( 'admin_post_mxbd_teilen', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_teilen' );
	$gueltig = function_exists( 'mxz_liste' ) ? array_keys( mxz_liste() ) : array();
	$w = array(); foreach ( (array) ( $_POST['teilen'] ?? array() ) as $x ) { $x = sanitize_key( $x ); if ( in_array( $x, $gueltig, true ) ) { $w[] = $x; } }
	update_user_meta( $uid, 'mxbd_teilen', $w ); mxbd_zurueck( 'gespeichert' );
} );

add_action( 'init', function () {
	if ( get_option( 'mxbd_db_version' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mxbd_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		paar varchar(40) NOT NULL,
		von bigint(20) unsigned NOT NULL,
		an bigint(20) unsigned NOT NULL,
		art varchar(12) NOT NULL DEFAULT 'text',
		text text NOT NULL,
		erstellt datetime NOT NULL,
		gelesen tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY paar (paar),
		KEY an (an,gelesen)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mxbd_db_version', '1' );
} );

// ---------------------------------------------------------------------------
// Zusammenbringen und Beenden
// ---------------------------------------------------------------------------
function mxbd_mail_hinweis( $an, $betreff, $text ) {
	if ( '0' === (string) get_user_meta( $an, 'mxbd_mail', true ) ) { return; }
	$u = get_userdata( $an ); if ( ! $u ) { return; }
	if ( time() - (int) get_user_meta( $an, 'mxbd_mailzeit', true ) < 12 * HOUR_IN_SECONDS ) { return; }
	update_user_meta( $an, 'mxbd_mailzeit', time() );
	wp_mail( $u->user_email, $betreff, "Hallo " . mxco_name( $an ) . ",\n\n" . $text . "\n\n" . mxco_url( array( 'ansicht' => 'buddy' ) ) . "\n\nDu kannst Buddy-Mails im Reiter Buddy jederzeit ausschalten." );
}
function mxbd_suche( $uid ) {
	if ( mxbd_partner( $uid ) ) { return 0; }
	$opt = (int) get_user_meta( $uid, 'mxbd_opt', true ); if ( ! $opt ) { return 0; }
	$w = count( mxco_stand( $uid ) ); $alt = get_user_meta( $uid, 'mxbd_alt', true ); $alt = is_array( $alt ) ? $alt : array();
	$warte = time() - $opt; $spanne = $warte > 14 * DAY_IN_SECONDS ? 999 : ( $warte > 7 * DAY_IN_SECONDS ? 6 : 2 );
	$ids = get_users( array( 'meta_key' => 'mxbd_opt', 'meta_compare' => 'EXISTS', 'exclude' => array( $uid ), 'fields' => 'ID', 'number' => 300 ) );
	$best = 0; $bd = 9999; $bo = PHP_INT_MAX;
	foreach ( $ids as $c ) {
		$c = (int) $c;
		if ( in_array( $c, $alt, true ) || mxbd_partner( $c ) ) { continue; }
		$ca = get_user_meta( $c, 'mxbd_alt', true ); if ( is_array( $ca ) && in_array( $uid, array_map( 'intval', $ca ), true ) ) { continue; }
		$d = apply_filters( 'mxbd_score', (float) abs( count( mxco_stand( $c ) ) - $w ), $uid, $c ); $co = (int) get_user_meta( $c, 'mxbd_opt', true );
		if ( $d > $spanne ) { continue; }
		if ( $d < $bd || ( $d === $bd && $co < $bo ) ) { $best = $c; $bd = $d; $bo = $co; }
	}
	if ( ! $best ) { return 0; }
	foreach ( array( $uid => $best, $best => $uid ) as $a => $b ) {
		update_user_meta( $a, 'mxbd_partner', $b ); update_user_meta( $a, 'mxbd_seit', time() ); update_user_meta( $a, 'mxbd_je', 1 ); delete_user_meta( $a, 'mxbd_opt' );
	}
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	mxbd_mail_hinweis( $best, 'Du hast einen Buddy gefunden', 'Im Matrixxer BaseCamp wurde dir ein Buddy zugeordnet. Schau vorbei und sag Hallo.' );
	return $best;
}
function mxbd_trennen( $uid, $behalte = false ) {
	$p = (int) get_user_meta( $uid, 'mxbd_partner', true );
	delete_user_meta( $uid, 'mxbd_opt' );
	if ( ! $p ) { return; }
	foreach ( array( $uid => $p, $p => $uid ) as $a => $b ) {
		if ( (int) get_user_meta( $a, 'mxbd_partner', true ) === (int) $b ) {
			delete_user_meta( $a, 'mxbd_partner' ); delete_user_meta( $a, 'mxbd_seit' );
			$alt = get_user_meta( $a, 'mxbd_alt', true ); $alt = is_array( $alt ) ? $alt : array(); $alt[] = (int) $b;
			update_user_meta( $a, 'mxbd_alt', array_slice( array_values( array_unique( $alt ) ), -20 ) );
		}
	}
	$mel = get_option( 'mxbd_meldungen', array() );
	if ( ! $behalte && ! isset( $mel[ mxbd_paar( $uid, $p ) ] ) ) { global $wpdb; $wpdb->delete( mxbd_t(), array( 'paar' => mxbd_paar( $uid, $p ) ) ); }
}
add_action( 'delete_user', function ( $uid ) {
	mxbd_trennen( (int) $uid );
	global $wpdb; $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . mxbd_t() . ' WHERE von=%d OR an=%d', $uid, $uid ) );
} );

// ---------------------------------------------------------------------------
// Handler
// ---------------------------------------------------------------------------
function mxbd_zurueck( $m = '' ) { mxco_back( array( 'ansicht' => 'buddy' ) + ( $m ? array( 'meld' => $m ) : array() ) ); }
function mxbd_pruefe_zugang() { mxco_need_login(); if ( 'aus' === mxbd_modus() ) { mxco_back(); } return get_current_user_id(); }
add_action( 'admin_post_mxbd_suchen', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_suchen' );
	if ( ! mxco_stand( $uid ) ) { mxbd_zurueck( 'start' ); }
	if ( empty( $_POST['einverstanden'] ) ) { mxbd_zurueck( 'zustimmung' ); }
	update_user_meta( $uid, 'mxbd_name', isset( $_POST['anzeige'] ) && 'vorname' === $_POST['anzeige'] ? 'vorname' : 'anonym' );
	update_user_meta( $uid, 'mxbd_mail', empty( $_POST['mail'] ) ? '0' : '1' );
	if ( ! mxbd_partner( $uid ) ) { update_user_meta( $uid, 'mxbd_opt', time() ); }
	mxbd_zurueck( mxbd_suche( $uid ) ? 'gefunden' : 'warten' );
} );
add_action( 'admin_post_mxbd_abbrechen', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_abbrechen' );
	delete_user_meta( $uid, 'mxbd_opt' ); mxbd_zurueck( 'abgebrochen' );
} );
add_action( 'admin_post_mxbd_beenden', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_beenden' );
	mxbd_trennen( $uid ); mxbd_zurueck( 'beendet' );
} );
add_action( 'admin_post_mxbd_mail', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_mail' );
	update_user_meta( $uid, 'mxbd_mail', empty( $_POST['mail'] ) ? '0' : '1' ); mxbd_zurueck( 'gespeichert' );
} );
add_action( 'admin_post_mxbd_anstups', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_anstups' );
	$p = mxbd_partner( $uid ); $k = sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ); $kn = mxbd_knoepfe();
	if ( ! $p || ! isset( $kn[ $k ] ) ) { mxbd_zurueck(); }
	if ( ! mxbd_limit( $uid, 20 ) ) { mxbd_zurueck( 'zuviel' ); }
	global $wpdb;
	$gleich = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxbd_t() . " WHERE von=%d AND an=%d AND art='anstups' AND text=%s AND erstellt > %s", $uid, $p, $k, gmdate( 'Y-m-d H:i:s', time() - 6 * HOUR_IN_SECONDS ) ) );
	if ( $gleich ) { mxbd_zurueck( 'schonda' ); }
	$wpdb->insert( mxbd_t(), array( 'paar' => mxbd_paar( $uid, $p ), 'von' => $uid, 'an' => $p, 'art' => 'anstups', 'text' => $k, 'erstellt' => gmdate( 'Y-m-d H:i:s' ) ) );
	mxbd_mail_hinweis( $p, 'Dein Buddy hat an dich gedacht', 'Dein Buddy hat dir einen kleinen Anstups geschickt.' );
	mxbd_zurueck( 'gesendet' );
} );
add_action( 'admin_post_mxbd_senden', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_senden' );
	$p = mxbd_partner( $uid );
	if ( ! $p || 'nachrichten' !== mxbd_modus() ) { mxbd_zurueck(); }
	$t = mxbd_clean( wp_unslash( $_POST['text'] ?? '' ) );
	if ( '' === $t ) { mxbd_zurueck( 'leer' ); }
	if ( ! mxbd_limit( $uid, 20 ) ) { mxbd_zurueck( 'zuviel' ); }
	global $wpdb;
	$wpdb->insert( mxbd_t(), array( 'paar' => mxbd_paar( $uid, $p ), 'von' => $uid, 'an' => $p, 'art' => 'text', 'text' => $t, 'erstellt' => gmdate( 'Y-m-d H:i:s' ) ) );
	mxbd_mail_hinweis( $p, 'Dein Buddy hat dir geschrieben', 'Dein Buddy hat dir eine Nachricht geschrieben.' );
	mxbd_zurueck( 'gesendet' );
} );
add_action( 'admin_post_mxbd_melden', function () {
	$uid = mxbd_pruefe_zugang(); check_admin_referer( 'mxbd_melden' );
	$p = mxbd_partner( $uid ); if ( ! $p ) { mxbd_zurueck(); }
	$mel = get_option( 'mxbd_meldungen', array() ); $mel = is_array( $mel ) ? $mel : array();
	$mel[ mxbd_paar( $uid, $p ) ] = array( 'von' => $uid, 'zeit' => time() );
	update_option( 'mxbd_meldungen', $mel, false );
	wp_mail( get_option( 'admin_email' ), 'Buddy-System: Meldung', "Ein Mitglied hat seinen Buddy gemeldet. Bitte schau dir die Meldung an:\n\n" . admin_url( 'edit.php?post_type=mx_woche&page=mxbd-admin' ) );
	mxbd_trennen( $uid, true ); mxbd_zurueck( 'gemeldet' );
} );

// ---------------------------------------------------------------------------
// Ansicht
// ---------------------------------------------------------------------------
function mxbd_ungelesen( $uid ) {
	static $c = array();
	if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	global $wpdb;
	return $c[ $uid ] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxbd_t() . ' WHERE an=%d AND gelesen=0', $uid ) );
}
function mxbd_form( $aktion, $knopf, $klasse = 'mxk-btn mxk-btn2', $extra = '', $confirm = '' ) {
	return '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( $aktion, '_wpnonce', true, false ) . $extra . '<button class="' . esc_attr( $klasse ) . '">' . esc_html( $knopf ) . '</button></form>';
}
function mxbd_html( $uid ) {
	global $wpdb;
	$modus = mxbd_modus(); if ( 'aus' === $modus ) { return ''; }
	$msg = array(
		'gefunden' => 'Du hast einen Buddy. Sag Hallo.', 'warten' => 'Du stehst auf der Liste. Sobald jemand passt, bekommst du einen Buddy.', 'abgebrochen' => 'Die Suche wurde beendet.', 'beendet' => 'Der Buddy wurde beendet.',
		'gesendet' => 'Gesendet.', 'gespeichert' => 'Gespeichert.', 'gemeldet' => 'Danke für die Meldung. Wir schauen es uns an und die Verbindung wurde beendet.',
		'zustimmung' => 'Bitte setze das Häkchen bei der Einverständniserklärung.', 'start' => 'Starte zuerst deine Reise im Reiter „Meine Woche“.', 'zuviel' => 'Zu viele Nachrichten. Bitte versuche es später noch einmal.',
		'schonda' => 'Diesen Anstups hast du gerade erst geschickt.', 'leer' => 'Bitte schreibe etwas.',
	);
	$m = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$h = '';
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'zustimmung', 'start', 'zuviel', 'schonda', 'leer' ), true ) ? 'fehl' : 'ok' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$p = mxbd_partner( $uid );
	if ( ! $p && get_user_meta( $uid, 'mxbd_opt', true ) ) { if ( mxbd_suche( $uid ) ) { $p = mxbd_partner( $uid ); } }
	if ( $p ) {
		$w = count( mxco_stand( $p ) ); $streak = function_exists( 'mxco_streak' ) ? (int) mxco_streak( $p ) : 0; $tage = mxbd_zuletzt_aktiv( $p ); $paar = mxbd_paar( $uid, $p );
		$wm = count( mxco_stand( $uid ) );
		$h .= '<div class="mxk-card mxbd-kopf"><h3>' . ( 'Dein Buddy' === mxbd_anzeige( $p ) ? 'Dein Buddy' : 'Dein Buddy: ' . esc_html( mxbd_anzeige( $p ) ) ) . '</h3><p class="mxk-small">Dein Buddy ist in Woche ' . (int) $w . ', du bist in Woche ' . (int) $wm . '. ' . ( $streak >= 2 ? (int) $streak . ' Tage in Folge dabei.' : '' ) . ( '' !== mxbd_aktiv_text( $p ) ? ' Zuletzt aktiv: ' . mxbd_aktiv_text( $p ) . '.' : '' ) . '</p>';
		if ( $tage >= 14 ) { $h .= '<p class="mxk-small">Dein Buddy war länger nicht aktiv. Du kannst jederzeit einen neuen Buddy suchen.</p>'; }
		$h .= '<p class="mxk-small">Dein Buddy sieht Name, Woche, Aktivität und die Zähler, die du freigibst. Dein Traumprotokoll bleibt immer privat. Tagebuch-Einträge sieht nur, wer sie liest, wenn du sie selbst mit dem BaseCamp teilst.</p></div>';
		$h .= mxbd_heute_html( $p );
		$h .= apply_filters( 'mxbd_extra', '', $uid, $p );
		$h .= '<div class="mxk-card"><h3>Einen Anstups schicken</h3><div class="mxbd-knoepfe">';
		foreach ( mxbd_knoepfe() as $k => $l ) { $h .= mxbd_form( 'mxbd_anstups', $l, 'mxk-btn', '<input type="hidden" name="art" value="' . esc_attr( $k ) . '">' ); }
		$h .= '</div></div>';
		$rows = array_reverse( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxbd_t() . ' WHERE paar=%s ORDER BY id DESC LIMIT 30', $paar ) ) );
		$h .= '<div class="mxk-card mxbd-verlauf"><h3>' . ( 'nachrichten' === $modus ? 'Nachrichten' : 'Verlauf' ) . '</h3>';
		if ( ! $rows ) { $h .= '<p class="mxk-small">Noch nichts hier. Schick den ersten Anstups' . ( 'nachrichten' === $modus ? ' oder schreib eine kurze Nachricht' : '' ) . '.</p>'; }
		$kn = mxbd_knoepfe();
		foreach ( $rows as $r ) {
			$mein = (int) $r->von === (int) $uid;
			$txt = 'anstups' === $r->art ? ( $kn[ $r->text ] ?? '' ) : $r->text;
			if ( '' === $txt ) { continue; }
			$ts = strtotime( $r->erstellt . ' UTC' );
			$h .= '<div class="mxbd-b ' . ( $mein ? 'ich' : 'er' ) . ( 'anstups' === $r->art ? ' ans' : '' ) . '"><span>' . ( 'anstups' === $r->art ? '&#10024; ' : '' ) . nl2br( esc_html( $txt ) ) . '</span><small>' . esc_html( date_i18n( 'j. M, H:i', $ts + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) ) . '</small></div>';
		}
		if ( 'nachrichten' === $modus ) {
			$h .= '<form method="post" class="mxbd-neu" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxbd_senden">' . wp_nonce_field( 'mxbd_senden', '_wpnonce', true, false )
				. '<label class="mxk-small" for="mxbd-t">Kurze Nachricht (bis 500 Zeichen, ohne Links, E-Mail-Adressen und Telefonnummern)</label><textarea id="mxbd-t" name="text" rows="3" maxlength="500" required></textarea><p><button class="mxk-btn">Senden</button></p></form>';
		}
		$h .= '</div>';
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . mxbd_t() . ' SET gelesen=1 WHERE an=%d AND gelesen=0', $uid ) );
		$h .= '<div class="mxk-card mxbd-fuss"><form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxbd_mail">' . wp_nonce_field( 'mxbd_mail', '_wpnonce', true, false )
			. '<label class="mxk-small"><input type="checkbox" name="mail" value="1"' . checked( '0' !== (string) get_user_meta( $uid, 'mxbd_mail', true ), true, false ) . ' onchange="this.form.submit()"> Hinweis-Mail bekommen, wenn mein Buddy mir schreibt</label></form>'
			. '<div class="mxbd-aktionen">' . mxbd_form( 'mxbd_beenden', 'Buddy beenden', 'mxk-btn mxk-btn2', '', 'Den Buddy wirklich beenden? Der Verlauf wird gelöscht.' ) . mxbd_form( 'mxbd_melden', 'Melden', 'mxk-btn mxk-btn2', '', 'Deinen Buddy melden? Die Verbindung wird beendet und wir schauen uns den Verlauf an.' ) . '</div></div>';
		if ( function_exists( 'mxz_liste' ) ) {
			$er = mxbd_teilen_liste( $uid );
			$h .= '<div class="mxk-card"><details><summary><b>Was darf dein Buddy sehen?</b></summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxbd_teilen">' . wp_nonce_field( 'mxbd_teilen', '_wpnonce', true, false )
				. '<p class="mxk-small">Dein Buddy sieht immer deine Woche und wann du zuletzt aktiv warst. Hier wählst du, welche Zähler er zusätzlich mit dem Stand von heute sieht. Dein Traumprotokoll bleibt immer privat. Tagebuch-Einträge sind nur sichtbar, wenn du sie selbst mit dem BaseCamp teilst.</p>';
			foreach ( mxz_liste() as $c ) { $h .= '<p style="margin:4px 0"><label><input type="checkbox" name="teilen[]" value="' . esc_attr( $c['slug'] ) . '"' . checked( in_array( $c['slug'], $er, true ), true, false ) . '> ' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . '</label></p>'; }
			$h .= '<p><button class="mxk-btn mxk-btn2">Speichern</button></p></form></details></div>';
		}
		return $h;
	}
	if ( get_user_meta( $uid, 'mxbd_opt', true ) ) {
		return $h . '<div class="mxk-card"><h3>Wir suchen einen Buddy für dich</h3><p>Sobald jemand mit ähnlichem Stand wartet, bekommst du automatisch einen Buddy. Wenn du Hinweis-Mails erlaubt hast, schreiben wir dir dann. Du musst nichts weiter tun.</p>' . mxbd_form( 'mxbd_abbrechen', 'Suche beenden' ) . '</div>';
	}
	$h .= '<div class="mxk-card"><h3>Such dir einen Buddy</h3><p>Ein Buddy ist ein anderes Mitglied, das ungefähr gleich weit ist wie du. Ihr erinnert euch gegenseitig, dranzubleiben' . ( 'nachrichten' === $modus ? ', mit kleinen Anstups oder kurzen Nachrichten' : ', mit kleinen Anstups auf Knopfdruck' ) . '. Es ist freiwillig, und du kannst jederzeit aufhören.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxbd_suchen">' . wp_nonce_field( 'mxbd_suchen', '_wpnonce', true, false )
		. '<p class="mxk-small"><b>Wie soll dein Buddy dich sehen?</b><br><label><input type="radio" name="anzeige" value="vorname" checked> Mit meinem Vornamen</label><br><label><input type="radio" name="anzeige" value="anonym"> Anonym (als „Dein Buddy“)</label></p>'
		. '<p class="mxk-small"><label><input type="checkbox" name="mail" value="1" checked> Hinweis-Mail bekommen, wenn mein Buddy mir schreibt (ohne Inhalt der Nachricht)</label></p>'
		. '<p class="mxk-small"><label><input type="checkbox" name="einverstanden" value="1" required> Ich bin einverstanden, dass mein Buddy meine Woche und meine Aktivität sehen kann' . ( 'nachrichten' === $modus ? ' und dass wir uns private Nachrichten schreiben können' : '' ) . '.</label></p>'
		. '<p><button class="mxk-btn">Buddy suchen</button></p></form></div>';
	return $h;
}
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! is_user_logged_in() || ! mxbd_sichtbar() ) { return $t; } // Buddy-Kachel zurzeit ausgeblendet
	$n = 'aus' === mxbd_modus() ? 0 : mxbd_ungelesen( get_current_user_id() );
	$t['buddy'] = array( 'Buddy' . ( $n ? ' (' . $n . ')' : '' ), mxco_url( array( 'ansicht' => 'buddy' ) ) );
	return $t;
} );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { if ( 'buddy' !== $ans ) { return $x; } return 'aus' !== mxbd_modus() ? mxbd_html( $uid ) : '<div class="mxk-card"><h3>🤝 Buddy</h3><p>Das Buddy-System ist gerade noch nicht freigeschaltet. Sobald es startet, findest du hier deinen Buddy.</p></div>'; }, 10, 3 );

// ---------------------------------------------------------------------------
// Admin: Einstellungen, Paare, Meldungen
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Buddy-System', 'Buddy-System', 'manage_options', 'mxbd-admin', 'mxbd_admin_page' );
} );
add_action( 'admin_post_mxbd_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxbd_admin' );
	$was = sanitize_key( wp_unslash( $_POST['was'] ?? '' ) ); $mel = get_option( 'mxbd_meldungen', array() ); $mel = is_array( $mel ) ? $mel : array();
	if ( 'modus' === $was ) {
		$m = sanitize_key( wp_unslash( $_POST['modus'] ?? 'aus' ) ); update_option( 'mxbd_modus', in_array( $m, array( 'aus', 'knoepfe', 'nachrichten' ), true ) ? $m : 'aus' );
	} elseif ( 'aufloesen' === $was ) {
		mxbd_trennen( (int) ( $_POST['uid'] ?? 0 ) );
	} elseif ( 'erledigt' === $was ) {
		$k = sanitize_text_field( wp_unslash( $_POST['paar'] ?? '' ) );
		if ( isset( $mel[ $k ] ) ) { unset( $mel[ $k ] ); update_option( 'mxbd_meldungen', $mel, false ); global $wpdb; $wpdb->delete( mxbd_t(), array( 'paar' => $k ) ); }
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxbd-admin&ok=1' ) ); exit;
} );
function mxbd_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb;
	$modus = mxbd_modus(); $mel = get_option( 'mxbd_meldungen', array() ); $mel = is_array( $mel ) ? $mel : array();
	$aktiv = count( get_users( array( 'meta_key' => 'mxco_stand', 'meta_compare' => 'EXISTS', 'fields' => 'ID', 'number' => 2000 ) ) );
	$wartend = get_users( array( 'meta_key' => 'mxbd_opt', 'meta_compare' => 'EXISTS', 'number' => 200 ) );
	$mit = get_users( array( 'meta_key' => 'mxbd_partner', 'meta_compare' => 'EXISTS', 'number' => 400 ) );
	$post = function ( $was, $knopf, $extra = '', $cls = 'button' ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="mxbd_admin"><input type="hidden" name="was" value="' . esc_attr( $was ) . '">' . wp_nonce_field( 'mxbd_admin', '_wpnonce', true, false ) . $extra . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button></form>';
	};
	echo '<div class="wrap"><h1>Buddy-System</h1>';
	if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	echo '<h2>Schalter</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxbd_admin"><input type="hidden" name="was" value="modus">'; wp_nonce_field( 'mxbd_admin' );
	foreach ( array( 'aus' => 'Aus: Mitglieder sehen den Reiter „Buddy“ nicht', 'knoepfe' => 'Nur Anstups-Knöpfe (keine freien Nachrichten)', 'nachrichten' => 'Anstups-Knöpfe und kurze private Nachrichten' ) as $v => $l ) {
		echo '<p><label><input type="radio" name="modus" value="' . esc_attr( $v ) . '"' . checked( $modus, $v, false ) . '> ' . esc_html( $l ) . '</label></p>';
	}
	echo '<p><button class="button button-primary">Speichern</button></p></form>';
	echo '<p>Mitglieder, die im BaseCamp gestartet sind: <b>' . (int) $aktiv . '</b>. Empfehlung: Reiter erst einschalten, wenn etwa 30 bis 50 Mitglieder aktiv sind, damit es genug passende Paare gibt.</p>';
	echo '<p>Wartend: <b>' . count( $wartend ) . '</b> · Paare: <b>' . (int) floor( count( $mit ) / 2 ) . '</b> · Offene Meldungen: <b>' . count( $mel ) . '</b></p>';
	if ( $mel ) {
		echo '<h2>Meldungen</h2><p class="description">Nur hier siehst du den Verlauf, und nur bei gemeldeten Paaren. Wenn du fertig bist, klicke „Erledigt“, dann wird der Verlauf gelöscht.</p>';
		foreach ( $mel as $k => $x ) {
			$ab = explode( '-', $k ); $a = (int) ( $ab[0] ?? 0 ); $b = (int) ( $ab[1] ?? 0 );
			$ua = get_userdata( $a ); $ub = get_userdata( $b ); $von = get_userdata( (int) $x['von'] );
			echo '<div style="background:#fff;border:1px solid #ccd0d4;padding:12px 16px;margin:10px 0;max-width:900px"><p><b>' . esc_html( $ua ? $ua->display_name : '?' ) . '</b> und <b>' . esc_html( $ub ? $ub->display_name : '?' ) . '</b> · gemeldet von ' . esc_html( $von ? $von->display_name : '?' ) . ' am ' . esc_html( date_i18n( 'j.n.Y H:i', (int) $x['zeit'] ) ) . '</p>';
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxbd_t() . ' WHERE paar=%s ORDER BY id ASC LIMIT 200', $k ) );
			if ( ! $rows ) { echo '<p class="description">Kein Verlauf vorhanden.</p>'; }
			foreach ( $rows as $r ) { $u = get_userdata( (int) $r->von ); $kn = mxbd_knoepfe(); echo '<p style="margin:3px 0"><span class="description">' . esc_html( $r->erstellt ) . '</span> <b>' . esc_html( $u ? $u->display_name : '?' ) . ':</b> ' . esc_html( 'anstups' === $r->art ? '[Anstups] ' . ( $kn[ $r->text ] ?? '' ) : $r->text ) . '</p>'; }
			echo '<p>' . $post( 'erledigt', 'Erledigt und Verlauf löschen', '<input type="hidden" name="paar" value="' . esc_attr( $k ) . '">', 'button button-primary' ) . '</p></div>';
		}
	}
	echo '<h2>Aktuelle Paare</h2>';
	if ( ! $mit ) { echo '<p>Noch keine Paare.</p>'; }
	else {
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Mitglied</th><th>Buddy</th><th>Seit</th><th></th></tr></thead><tbody>';
		$seen = array();
		foreach ( $mit as $u ) {
			$p = mxbd_partner( $u->ID ); if ( ! $p || isset( $seen[ $p ] ) ) { continue; } $seen[ $u->ID ] = 1; $up = get_userdata( $p );
			echo '<tr><td>' . esc_html( $u->display_name ) . ' (Woche ' . (int) count( mxco_stand( $u->ID ) ) . ')</td><td>' . esc_html( $up ? $up->display_name : '?' ) . ' (Woche ' . (int) count( mxco_stand( $p ) ) . ')</td><td>' . esc_html( date_i18n( 'j.n.Y', (int) get_user_meta( $u->ID, 'mxbd_seit', true ) ) ) . '</td><td>' . $post( 'aufloesen', 'Auflösen', '<input type="hidden" name="uid" value="' . (int) $u->ID . '">' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	if ( $wartend ) { echo '<h2>Wartende</h2><p>'; foreach ( $wartend as $u ) { echo esc_html( $u->display_name ) . ' (Woche ' . (int) count( mxco_stand( $u->ID ) ) . '), '; } echo '</p>'; }
	echo '<h2>Hinweis für die Datenschutzerklärung</h2><p style="max-width:800px;background:#fff;border:1px solid #ccd0d4;padding:12px 16px">Buddy-System: Wenn Sie im BaseCamp einen Buddy suchen, speichern wir Ihre Auswahl (Anzeigename, Hinweis-Mails ja oder nein), Ihren Wochenstand und Ihre letzte Aktivität sowie die Nachrichten und Anstups zwischen Ihnen und Ihrem Buddy. Ihr Buddy sieht Ihren Vornamen (oder „Dein Buddy“), Ihre Woche und wie aktiv Sie sind, nicht Ihr Tagebuch. Nachrichten werden nicht routinemäßig gelesen. Nur wenn ein Mitglied seinen Buddy meldet, prüfen wir den Verlauf dieses Paares. Wenn Sie den Buddy beenden oder Ihr Konto löschen, werden die Nachrichten gelöscht. Rechtsgrundlage ist Ihre Einwilligung (Art. 6 Abs. 1 lit. a DSGVO), die Sie jederzeit widerrufen können, indem Sie den Buddy beenden.</p></div>';
}
