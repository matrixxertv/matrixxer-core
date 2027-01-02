<?php
/**
 * E-Mail-Adresse ändern nur mit Bestätigung (seit 1.1035.0).
 * Die neue Adresse gilt erst, wenn die Person in der Mail an die NEUE Adresse auf „Adresse bestätigen“ geht und dort den Knopf drückt.
 * Bis dahin bleibt die alte Adresse aktiv. Der Link gilt 24 Stunden und nur einmal. Grund: Käufe und Codes werden auch über die E-Mail zugeordnet.
 * Gilt für Konto & Settings (87), die WooCommerce-Kontoseite und jeden anderen Weg, auf dem jemand die eigene Adresse ändert (Schnittstelle).
 * Die Administratorin kann Adressen anderer Personen weiter direkt ändern.
 * Gespeichert am Konto: _mxmb_wart = array( neu, hash, bis ), _mxmb_ok = zuletzt bestätigte Adresse.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxmb_wartet( $uid ) {
	$w = get_user_meta( (int) $uid, '_mxmb_wart', true );
	return is_array( $w ) && ! empty( $w['neu'] ) && (int) ( $w['bis'] ?? 0 ) > time() ? $w : null;
}
function mxmb_link( $uid, $token ) { return admin_url( 'admin-post.php?action=mxmb&u=' . (int) $uid . '&t=' . rawurlencode( $token ) ); }
function mxmb_mail( $uid, $neu, $token ) {
	$n = function_exists( 'mxco_name' ) ? (string) mxco_name( $uid ) : '';
	$h = '<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#14112b;line-height:1.6"><p>Hallo' . ( '' !== $n ? ' ' . esc_html( $n ) : '' ) . ',</p><p>für dein Konto auf matrixxer.com soll diese E-Mail-Adresse eingetragen werden. Bitte bestätige, dass sie dir gehört:</p>'
		. '<p><a href="' . esc_url( mxmb_link( $uid, $token ) ) . '" style="display:inline-block;background:#dcb04a;color:#1a1530;text-decoration:none;font-weight:700;padding:13px 24px;border-radius:99px">Adresse bestätigen</a></p>'
		. '<p>Der Link gilt 24 Stunden. Bis dahin meldest du dich weiter mit deiner bisherigen Adresse an.</p><p>Du hast das nicht angefordert? Dann musst du nichts tun, es ändert sich nichts.</p><p>Herzlich,<br>Nicki &amp; Jonathan</p></div>';
	$von = sanitize_email( (string) get_option( 'mxwm_von' ) ); // Absender, der beim Mail-Anbieter erlaubt ist (wie bei der Willkommensmail)
	$cb = function ( $m ) use ( $von ) { if ( is_email( $von ) ) { $m->setFrom( $von, 'Matrixxer', false ); $m->Sender = $von; } };
	add_action( 'phpmailer_init', $cb, 999 ); $ok = (bool) wp_mail( $neu, 'Bitte bestätige deine neue E-Mail-Adresse', $h, array( 'Content-Type: text/html; charset=UTF-8' ) ); remove_action( 'phpmailer_init', $cb, 999 );
	return $ok;
}
// Änderung anfordern. Rückgabe: mail_wartet | mail_ungueltig | mail_gleich | mail_vergeben | mail_viel | mail_nicht
function mxmb_anfordern( $uid, $neu ) {
	$uid = (int) $uid; $u = get_userdata( $uid ); $neu = sanitize_email( (string) $neu );
	if ( ! $u || '' === $neu || ! is_email( $neu ) ) { return 'mail_ungueltig'; }
	if ( strtolower( $neu ) === strtolower( (string) $u->user_email ) ) { return 'mail_gleich'; }
	$da = email_exists( $neu ); if ( $da && (int) $da !== $uid ) { return 'mail_vergeben'; }
	$k = 'mxmb_n_' . $uid; $n = (int) get_transient( $k ); if ( $n >= 5 ) { return 'mail_viel'; } set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	$alt = get_user_meta( $uid, '_mxmb_wart', true ); $token = bin2hex( random_bytes( 24 ) );
	update_user_meta( $uid, '_mxmb_wart', array( 'neu' => $neu, 'hash' => hash( 'sha256', $token ), 'bis' => time() + DAY_IN_SECONDS ) );
	if ( mxmb_mail( $uid, $neu, $token ) ) { return 'mail_wartet'; }
	if ( is_array( $alt ) ) { update_user_meta( $uid, '_mxmb_wart', $alt ); } else { delete_user_meta( $uid, '_mxmb_wart' ); }
	return 'mail_nicht';
}
function mxmb_pruefen( $uid, $token ) { $w = mxmb_wartet( $uid ); return $w && '' !== (string) $token && hash_equals( (string) $w['hash'], hash( 'sha256', (string) $token ) ) ? $w : null; }
// Link bestätigt: Adresse umstellen. WordPress schickt dabei selbst einen Hinweis an die alte Adresse, die Käufe bleiben am Konto (73-aktivierungscodes.php)
function mxmb_bestaetigen( $uid, $token ) {
	$w = mxmb_pruefen( $uid, $token ); if ( ! $w ) { return 'ungueltig'; }
	$da = email_exists( $w['neu'] ); if ( $da && (int) $da !== (int) $uid ) { delete_user_meta( $uid, '_mxmb_wart' ); return 'vergeben'; }
	$GLOBALS['mxmb_frei'] = (int) $uid; $r = wp_update_user( array( 'ID' => (int) $uid, 'user_email' => $w['neu'] ) ); unset( $GLOBALS['mxmb_frei'] );
	if ( is_wp_error( $r ) ) { return 'fehler'; }
	delete_user_meta( $uid, '_mxmb_wart' ); update_user_meta( $uid, '_mxmb_ok', strtolower( $w['neu'] ) ); return 'ok';
}
// Die Seite hinter dem Link. Erst der Knopf bestätigt: manche Mailprogramme öffnen Links von allein
function mxmb_seite( $uid, $token, $post ) {
	$b = function ( $t, $x ) { return '<h1 style="margin:0 0 12px;font-size:24px;line-height:1.25">' . $t . '</h1>' . $x; };
	$k = 'display:inline-block;box-sizing:border-box;width:100%;padding:14px 20px;border:1px solid #b8902f;border-radius:99px;background:#dcb04a;color:#1a1530;font:700 17px Arial,Helvetica,sans-serif;text-align:center;text-decoration:none;cursor:pointer';
	$konto = '<p style="margin:18px 0 0"><a style="' . $k . '" href="' . esc_url( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'konto' ) ) : home_url( '/' ) ) . '">Zu meinem Konto</a></p>';
	if ( $post ) {
		$r = mxmb_bestaetigen( $uid, $token );
		if ( 'ok' === $r ) { return $b( 'Deine Adresse ist bestätigt', '<p>Ab jetzt meldest du dich mit der neuen E-Mail-Adresse an. Deine Käufe und Codes findest du wie gewohnt in deinem Konto.</p>' . $konto ); }
		if ( 'vergeben' === $r ) { return $b( 'Diese Adresse ist schon vergeben', '<p>Sie gehört inzwischen zu einem anderen Konto. Deine bisherige Adresse gilt weiter.</p>' . $konto ); }
		if ( 'fehler' === $r ) { return $b( 'Das hat nicht geklappt', '<p>Bitte öffne den Link aus der E-Mail noch einmal.</p>' ); }
	}
	$w = mxmb_pruefen( $uid, $token );
	if ( ! $w ) { return $b( 'Der Link gilt nicht mehr', '<p>Er ist abgelaufen, wurde schon benutzt, oder es gibt eine neuere E-Mail. Du kannst die Änderung in deinem Konto noch einmal anfordern.</p>' . $konto ); }
	return $b( 'E-Mail-Adresse bestätigen', '<p>Diese Adresse wird in deinem Konto eingetragen:</p><p style="font-weight:700;overflow-wrap:anywhere">' . esc_html( $w['neu'] ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:18px 0 0"><input type="hidden" name="action" value="mxmb"><input type="hidden" name="u" value="' . (int) $uid . '"><input type="hidden" name="t" value="' . esc_attr( $token ) . '"><button type="submit" style="' . $k . '">Adresse bestätigen</button></form>' );
}
function mxmb_handler() {
	$post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ); $q = $post ? $_POST : $_GET; // phpcs:ignore -- der geheime Link ist die Berechtigung
	$uid = (int) ( $q['u'] ?? 0 ); $t = preg_replace( '/[^a-f0-9]/', '', is_scalar( $q['t'] ?? '' ) ? (string) ( $q['t'] ?? '' ) : '' );
	nocache_headers(); if ( ! headers_sent() ) { header( 'Content-Type: text/html; charset=UTF-8' ); header( 'Referrer-Policy: no-referrer' ); header( 'X-Robots-Tag: noindex' ); }
	echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>E-Mail-Adresse bestätigen</title></head><body style="margin:0;min-height:100vh;box-sizing:border-box;padding:40px 16px;background:#07070c;font:17px/1.55 Arial,Helvetica,sans-serif;color:#1a1530"><div style="max-width:440px;margin:0 auto;padding:26px 22px;border:1px solid #c9a14a;border-radius:20px;background:#f6efe0">' . mxmb_seite( $uid, $t, $post ) . '</div></body></html>'; // phpcs:ignore -- in mxmb_seite escaped
	exit;
}
add_action( 'admin_post_mxmb', 'mxmb_handler' );
add_action( 'admin_post_nopriv_mxmb', 'mxmb_handler' );
// Erneut senden oder abbrechen (Konto & Settings und WooCommerce-Kontoseite)
add_action( 'admin_post_mxmb_tun', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxmb_tun' ); $uid = get_current_user_id(); $w = mxmb_wartet( $uid ); $m = 'mail_ab';
	if ( 'neu' === ( $_POST['was'] ?? '' ) ) { $m = $w ? mxmb_anfordern( $uid, $w['neu'] ) : 'mail_alt'; } else { delete_user_meta( $uid, '_mxmb_wart' ); }
	if ( ! empty( $_POST['woo'] ) && function_exists( 'wc_get_account_endpoint_url' ) ) { if ( function_exists( 'wc_add_notice' ) ) { $t = mxmb_text( $m ); wc_add_notice( $t[1], $t[0] ? 'success' : 'error' ); } wp_safe_redirect( wc_get_account_endpoint_url( 'edit-account' ) ); exit; }
	mxse_zu_konto( $m, 'mail' );
} );
function mxmb_texte() { return array(
	'mail_wartet' => array( 1, 'Fast geschafft: Wir haben dir eine E-Mail an die neue Adresse geschickt. Bitte bestätige sie dort, bis dahin gilt deine bisherige Adresse.' ),
	'mail_ab' => array( 1, 'Abgebrochen. Deine bisherige Adresse bleibt.' ), 'mail_alt' => array( 0, 'Die Anfrage ist abgelaufen. Bitte trag die neue Adresse noch einmal ein.' ),
	'mail_viel' => array( 0, 'Das waren viele Versuche. Bitte warte eine Stunde und versuche es dann noch einmal.' ), 'mail_nicht' => array( 0, 'Die E-Mail konnte nicht gesendet werden. Bitte versuche es später noch einmal.' ),
	'mail_ungueltig' => array( 0, 'Bitte gib eine gültige E-Mail-Adresse ein.' ), 'mail_gleich' => array( 0, 'Das ist schon deine E-Mail-Adresse.' ), 'mail_vergeben' => array( 0, 'Diese E-Mail-Adresse gehört schon zu einem anderen Konto.' ),
); }
function mxmb_text( $m ) { return mxmb_texte()[ $m ] ?? array( 0, 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ); }
// Hinweis „Wartet auf Bestätigung“ mit den zwei Knöpfen
function mxmb_warte_html( $uid, $woo = false ) {
	$w = mxmb_wartet( $uid ); if ( ! $w ) { return ''; }
	$f = function ( $was, $t, $z ) use ( $woo ) { return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"><input type="hidden" name="action" value="mxmb_tun"><input type="hidden" name="was" value="' . $was . '">' . ( $woo ? '<input type="hidden" name="woo" value="1">' : '' ) . wp_nonce_field( 'mxmb_tun', '_wpnonce', true, false ) . '<button type="submit" class="mxk-btn button' . ( $z ? ' mxk-btn2' : '' ) . '">' . $t . '</button></form>'; };
	return '<div class="mxmb-w" style="margin:0 0 14px;padding:12px 14px;border:1px solid #c9a14a;border-radius:14px;background:#fff8e3;color:#1a1530"><p style="margin:0 0 4px;color:#1a1530"><b>⏳ Wartet auf Bestätigung</b></p><p style="margin:0 0 10px;color:#1a1530;overflow-wrap:anywhere">Wir haben eine E-Mail an <b>' . esc_html( $w['neu'] ) . '</b> geschickt. Öffne sie und tippe auf „Adresse bestätigen“. Schau auch im Spam-Ordner nach.</p>' . $f( 'neu', 'Erneut senden', 0 ) . $f( 'ab', 'Abbrechen', 1 ) . '</div>';
}
// WooCommerce-Kontoseite: alle anderen Angaben speichern, die Adresse wartet auf die Bestätigung
function mxmb_woo( $errors, $user ) {
	$uid = (int) ( $user->ID ?? 0 ); $u = get_userdata( $uid ); if ( ! $u || empty( $user->user_email ) || user_can( $uid, 'manage_options' ) ) { return; }
	$neu = (string) $user->user_email; if ( strtolower( $neu ) === strtolower( (string) $u->user_email ) ) { return; }
	$user->user_email = $u->user_email;
	if ( ( is_object( $errors ) && $errors->get_error_messages() ) || ( function_exists( 'wc_notice_count' ) && wc_notice_count( 'error' ) > 0 ) ) { return; }
	$m = mxmb_anfordern( $uid, $neu ); $t = mxmb_text( $m ); if ( function_exists( 'wc_add_notice' ) ) { wc_add_notice( $t[1], $t[0] ? 'success' : 'error' ); }
}
add_action( 'woocommerce_save_account_details_errors', 'mxmb_woo', 999, 2 );
add_action( 'woocommerce_before_edit_account_form', function () { echo mxmb_warte_html( get_current_user_id(), true ); } ); // phpcs:ignore -- escaped
// Letzte Sicherung: ändert jemand die eigene Adresse auf einem anderen Weg (Schnittstelle), bleibt die alte stehen und die Bestätigung geht raus
function mxmb_wache( $data, $update, $uid ) {
	if ( ! $update || empty( $data['user_email'] ) || (int) $uid !== (int) get_current_user_id() || (int) ( $GLOBALS['mxmb_frei'] ?? 0 ) === (int) $uid || user_can( (int) $uid, 'manage_options' ) ) { return $data; }
	$u = get_userdata( (int) $uid ); if ( ! $u || strtolower( (string) $data['user_email'] ) === strtolower( (string) $u->user_email ) ) { return $data; }
	$k = get_user_meta( (int) $uid, '_new_email', true ); // WordPress-Profil: hat seine eigene Bestätigung per Mail
	if ( is_admin() && ! empty( $_GET['newuseremail'] ) && is_array( $k ) && ! empty( $k['hash'] ) && hash_equals( (string) $k['hash'], (string) wp_unslash( $_GET['newuseremail'] ) ) ) { return $data; }
	$neu = (string) $data['user_email']; $data['user_email'] = $u->user_email; $GLOBALS['mxmb_halt'] = (int) $uid; mxmb_anfordern( (int) $uid, $neu ); return $data;
}
add_filter( 'wp_pre_insert_user_data', 'mxmb_wache', 99, 3 );
add_filter( 'send_email_change_email', function ( $s, $user = array() ) { return (int) ( $GLOBALS['mxmb_halt'] ?? 0 ) === (int) ( $user['ID'] ?? -1 ) ? false : $s; }, 10, 2 ); // nichts geändert, also auch kein „E-Mail geändert“ an die alte Adresse
