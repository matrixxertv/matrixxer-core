<?php
/* Matrixxer Core – Modul: Datenschutz (Präfix mxds_).
   - Beim Löschen eines Kontos werden alle Daten der Person in den Tabellen von BaseCamp, Austausch, Träume, Zähler und Kurse mitgelöscht.
   - „Alle meine Daten laden“ (eine Datei, Karte „Meine Daten“) und „Alle Mails ausschalten“ (Karte „E-Mails“) in Konto & Einstellungen.
   - Ruft WordPress-Export und -Löschung für personenbezogene Daten (Werkzeuge) mit denselben Daten auf. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Tabellen mit Spalte user_id: array( Name, Tabellenname )
function mxds_tabellen() {
	$t = array();
	$add = function ( $n, $fn, $arg = null ) use ( &$t ) { if ( function_exists( $fn ) ) { $t[ $n ] = null === $arg ? $fn() : $fn( $arg ); } };
	foreach ( array( 'zugang', 'fortschritt' ) as $a ) { $add( 'Kurse: ' . $a, 'mxk_t', $a ); }
	foreach ( array( 'eintrag', 'tb', 'vorsatz', 'seq' ) as $a ) { $add( 'Träume: ' . $a, 'mxtr_t', $a ); }
	foreach ( array( 'eintrag', 'antwort' ) as $a ) { $add( '52-Wochen-Programm: ' . $a, 'mxco_t', $a ); }
	$add( 'Traumdeutungen (ältere)', 'mxtd_t' );
	$add( 'Zähler', 'mxz_t' );
	foreach ( array( 'post', 'antw' ) as $a ) { $add( 'Austausch: ' . $a, 'mxax_t', $a ); }
	$add( 'Likes', 'mxlk_t' );
	foreach ( array( 'teil', 'kenne' ) as $a ) { $add( 'Erlebnisse: ' . $a, 'mxer_t', $a ); }
	return $t;
}
// Das Buddy-System gibt es nicht mehr (1.464.0). Die Tabelle mit den alten Nachrichten bleibt, damit nichts ungefragt gelöscht wird;
// beim Löschen eines Kontos und beim Daten-Download wird sie weiter beachtet.
function mxds_buddy_t() { global $wpdb; return $wpdb->prefix . 'mxbd_nachricht'; }
function mxds_meta_keys( $uid ) {
	global $wpdb; $k = array();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE user_id=%d AND ( meta_key LIKE %s OR meta_key IN ('mx_anzeigename','mx_tz','mxa_start_alt') )", $uid, 'mx%' ) ) as $m ) { $k[] = (string) $m; }
	return $k;
}
function mxds_sammeln( $uid ) {
	global $wpdb; $uid = (int) $uid; $u = get_userdata( $uid ); if ( ! $u ) { return array(); }
	$d = array( 'erstellt' => gmdate( 'c' ), 'konto' => array( 'name' => $u->display_name, 'email' => $u->user_email, 'registriert' => $u->user_registered ), 'einstellungen_und_eintraege' => array(), 'tabellen' => array() );
	foreach ( mxds_meta_keys( $uid ) as $k ) { $d['einstellungen_und_eintraege'][ $k ] = get_user_meta( $uid, $k, true ); }
	if ( function_exists( 'mxdk_laden_alle' ) ) { $d['einstellungen_und_eintraege']['mxdl_chats'] = mxdk_laden_alle( $uid ); }
	$wpdb->suppress_errors( true );
	foreach ( mxds_tabellen() as $n => $tab ) {
		$z = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$tab}` WHERE user_id=%d", $uid ), ARRAY_A );
		if ( $z ) { $d['tabellen'][ $n ] = $z; }
	}
	$z = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM `' . mxds_buddy_t() . '` WHERE von=%d OR an=%d', $uid, $uid ), ARRAY_A ); if ( $z ) { $d['tabellen']['Buddy (früher): Nachrichten'] = $z; }
	if ( function_exists( 'mxe_t' ) ) { $z = $wpdb->get_results( $wpdb->prepare( 'SELECT email, vorname, status, newsletter, start, erstellt FROM `' . mxe_t() . '` WHERE email=%s', $u->user_email ), ARRAY_A ); if ( $z ) { $d['tabellen']['Einführung per Mail'] = $z; } }
	$wpdb->suppress_errors( false );
	if ( function_exists( 'mxfi_pakete' ) ) { foreach ( mxfi_pakete( $uid, -1 ) as $p ) { $x = mxfi_daten( $p->ID ); $d['tabellen']['Infinity Portal: Fragen an FLUX'][] = array( 'datum' => $p->post_date, 'fragen' => $x['q'] ) + ( '' !== $x['mail'] ? array( 'antworten' => $x['a'], 'worte' => $x['t'] ) : array() ); } }
	if ( function_exists( 'mxip_stand' ) ) { $x = mxip_stand( $uid ); if ( $x['d'] || $x['alt'] ) { $d['tabellen']['Infinity Portal: 30 Tage mit FLUX'] = array( array( 'aktuelle_runde' => $x['d'], 'fruehere_runden' => $x['alt'] ) ); } }
	return $d;
}
function mxds_loeschen( $uid ) {
	global $wpdb; $uid = (int) $uid; if ( $uid < 1 ) { return; }
	$wpdb->suppress_errors( true );
	if ( function_exists( 'mxdk_arch_loeschen' ) ) { mxdk_arch_loeschen( $uid ); } // ältere Deep Dives liegen einzeln in der Ablage
	foreach ( mxds_tabellen() as $tab ) { $wpdb->query( $wpdb->prepare( "DELETE FROM `{$tab}` WHERE user_id=%d", $uid ) ); }
	$wpdb->query( $wpdb->prepare( 'DELETE FROM `' . mxds_buddy_t() . '` WHERE von=%d OR an=%d', $uid, $uid ) ); // Fehler (Tabelle fehlt) sind hier unterdrückt
	$u = get_userdata( $uid ); // Einführungs-Mails (7 Tage) laufen über die E-Mail-Adresse
	if ( $u && function_exists( 'mxe_t' ) ) { $wpdb->delete( mxe_t(), array( 'email' => $u->user_email ) ); }
	$wpdb->suppress_errors( false );
}
// Konto gelöscht: alles aus den eigenen Tabellen entfernen (Benutzer-Einstellungen entfernt WordPress selbst)
add_action( 'delete_user', 'mxds_loeschen', 5 );

// Download: alle Daten als Datei
add_action( 'admin_post_mxds_export', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxds' );
	$j = wp_json_encode( mxds_sammeln( get_current_user_id() ), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR );
	nocache_headers(); header( 'Content-Type: application/json; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="matrixxer-meine-daten-' . gmdate( 'Y-m-d' ) . '.json"' );
	echo $j; exit;
} );
// Alle Mails ausschalten (Erinnerungen, Antworten, Geschenk, FLUX); Mails zu Bestellungen und Konto kommen weiter
add_action( 'admin_post_mxds_mails_aus', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxds' ); $uid = get_current_user_id();
	foreach ( array( 'mxse_mail_geschenk', 'mxse_mail_flux', 'mxse_antwort_mail' ) as $k ) { update_user_meta( $uid, $k, '0' ); }
	foreach ( array( 'mxcx_mail', 'mxtr_mail', 'mxpm_mail', 'mxkl_mail_h', 'mxkl_mail_ab' ) as $k ) { delete_user_meta( $uid, $k ); }
	$u = get_userdata( $uid ); if ( $u && function_exists( 'mxe_t' ) ) { global $wpdb; $wpdb->suppress_errors( true ); $wpdb->delete( mxe_t(), array( 'email' => $u->user_email ) ); $wpdb->suppress_errors( false ); }
	wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'mail', 'gespeichert' => 1 ) ) : home_url( '/' ) ); exit;
} );

// WordPress: Werkzeuge > Personenbezogene Daten exportieren / löschen
add_filter( 'wp_privacy_personal_data_exporters', function ( $e ) {
	$e['matrixxer-core'] = array( 'exporter_friendly_name' => 'Matrixxer BaseCamp', 'callback' => function ( $email ) {
		$u = get_user_by( 'email', $email ); if ( ! $u ) { return array( 'data' => array(), 'done' => true ); }
		return array( 'data' => array( array( 'group_id' => 'matrixxer', 'group_label' => 'Matrixxer BaseCamp', 'item_id' => 'matrixxer-' . $u->ID,
			'data' => array( array( 'name' => 'Alle Daten (JSON)', 'value' => wp_json_encode( mxds_sammeln( $u->ID ), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR ) ) ) ) ), 'done' => true );
	} );
	return $e;
} );
add_filter( 'wp_privacy_personal_data_erasers', function ( $e ) {
	$e['matrixxer-core'] = array( 'eraser_friendly_name' => 'Matrixxer BaseCamp', 'callback' => function ( $email ) {
		$u = get_user_by( 'email', $email ); if ( ! $u ) { return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ); }
		mxds_loeschen( $u->ID );
		foreach ( mxds_meta_keys( $u->ID ) as $k ) { delete_user_meta( $u->ID, $k ); }
		return array( 'items_removed' => true, 'items_retained' => false, 'messages' => array(), 'done' => true );
	} );
	return $e;
} );

// Die Karte „Meine Daten“ baut mxse_daten() in modules/87-einstellungen.php
