<?php
/**
 * Matrixxer BaseCamp Plus: Zaehler fuer Besucher, woechentliche Erinnerungsmail, Hinweis auf Level und Abzeichen.
 * Baut auf dem Modul "BaseCamp" auf. Funktionen: mxcx_*
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ===========================================================================
// 1) Zaehler fuer Besucher (erst ab einer Mindestzahl, damit er nicht klein wirkt)
// ===========================================================================


// ===========================================================================
// 2) Woechentliche Erinnerungsmail (nur wer sie eingeschaltet hat)
// ===========================================================================
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'mxcx_wochenmail' ) ) {
		$t = strtotime( 'next sunday 17:00', current_time( 'timestamp' ) );
		wp_schedule_event( $t - (int) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS, 'weekly', 'mxcx_wochenmail' );
	}
} );
add_action( 'mxcx_wochenmail', 'mxcx_sende_alle' );
add_action( 'mxcx_wochenmail_teil', 'mxcx_sende_alle' );

function mxcx_token( $uid ) { return substr( hash_hmac( 'sha256', 'mxcx-abmelden-' . (int) $uid, wp_salt( 'auth' ) ), 0, 24 ); }
function mxcx_abmelde_url( $uid ) { return add_query_arg( array( 'mxcx_ab' => (int) $uid, 't' => mxcx_token( $uid ) ), home_url( '/' ) ); }
add_action( 'init', function () {
	if ( empty( $_GET['mxcx_ab'] ) || empty( $_GET['t'] ) ) { return; }
	$uid = (int) $_GET['mxcx_ab'];
	if ( $uid && hash_equals( mxcx_token( $uid ), (string) wp_unslash( $_GET['t'] ) ) ) {
		delete_user_meta( $uid, 'mxcx_mail' );
		wp_die( 'Du bekommst keine wöchentliche Erinnerung mehr. Du kannst sie im BaseCamp jederzeit wieder einschalten.', 'Abgemeldet', array( 'response' => 200, 'link_url' => home_url( '/' ), 'link_text' => 'Zur Startseite' ) );
	}
} );

function mxcx_mail_html( $uid, $test_n = 0, $test_neu = false ) {
	$weeks = mxco_weeks(); $s = mxco_stand( $uid ); if ( ! $weeks ) { return false; }
	$max = count( $weeks );
	if ( $test_n ) { $neu = (bool) $test_neu; $n = min( $max, max( 1, (int) $test_n ) ); }
	else {
	if ( ! $s ) { return false; }
	$cur = count( $s );
	if ( $cur >= $max && time() > $s[ $cur - 1 ] + 14 * DAY_IN_SECONDS ) { return false; }
	$neu = mxco_kann_weiter( $s, $uid ) && $cur < $max;
	$n = $neu ? $cur + 1 : $cur;
	} $w = $weeks[ $n ] ?? null; if ( ! $w ) { return false; }
	$name = mxco_name( $uid );
	$kurz = function ( $t, $l = 300 ) {
		$t = trim( wp_strip_all_tags( $t ) );
		if ( ! function_exists( 'mb_strlen' ) || mb_strlen( $t ) <= $l ) { return $t; }
		$c = mb_substr( $t, 0, $l ); $p = max( (int) mb_strrpos( $c, '. ' ), (int) mb_strrpos( $c, '! ' ), (int) mb_strrpos( $c, '? ' ) );
		if ( $p > $l * 0.4 ) { return mb_substr( $c, 0, $p + 1 ); }
		$sp = (int) mb_strrpos( $c, ' ' ); return rtrim( mb_substr( $c, 0, $sp > 0 ? $sp : $l ), ',;:' ) . '…';
	};
	$betreff = $neu ? 'Deine neue Woche ist bereit: ' . $w['titel'] : 'Deine Woche ' . $n . ': ' . $w['titel'];
	$kopf = $neu ? 'Deine nächste Woche ist bereit' : 'Deine aktuelle Woche';
	$h = '<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#14112b;line-height:1.6">';
	$h .= '<p>Hallo ' . esc_html( $name ) . ',</p><p>' . ( $neu ? 'du kannst jetzt mit der nächsten Woche weitermachen, wenn du bereit bist.' : 'eine kleine Erinnerung an deine Woche im Matrixxer BaseCamp.' ) . '</p>';
	$h .= '<div style="background:#f5f3fb;border:1px solid #e4e0f2;border-radius:14px;padding:18px 20px;margin:18px 0"><div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#5b34d1;font-weight:700">' . esc_html( $kopf ) . ' · Woche ' . (int) $n . ' von ' . (int) $max . '</div>';
	$h .= '<h2 style="margin:6px 0 10px;font-size:20px">' . esc_html( $w['titel'] ) . '</h2><p style="margin:0 0 10px">' . esc_html( $kurz( $w['impuls'] ) ) . '</p>';
	if ( $w['frage'] ) { $h .= '<p style="margin:0;color:#4d4a63"><b>Frage der Woche:</b> ' . esc_html( $kurz( $w['frage'], 160 ) ) . '</p>'; }
	$h .= '</div><p><a href="' . esc_url( mxco_url() ) . '" style="display:inline-block;background:#b8302f;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px">Zum BaseCamp</a></p>';
	$h .= '<p style="color:#4d4a63">Schon ein Satz im Tagebuch reicht.</p><p>Herzlich,<br>Nicki &amp; Jonathan</p>';
	$h .= '<p style="font-size:12px;color:#777;margin-top:26px">Du bekommst diese Mail, weil du die wöchentliche Erinnerung im Matrixxer BaseCamp eingeschaltet hast. <a href="' . esc_url( mxcx_abmelde_url( $uid ) ) . '">Erinnerung ausschalten</a></p></div>';
	return array( 'betreff' => $betreff, 'html' => $h );
}
function mxcx_sende( $uid ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) { return false; }
	$m = mxcx_mail_html( $uid ); if ( ! $m ) { return false; }
	$hdr = array( 'Content-Type: text/html; charset=UTF-8', 'List-Unsubscribe: <' . mxcx_abmelde_url( $uid ) . '>' );
	$ok = wp_mail( $u->user_email, $m['betreff'], $m['html'], $hdr );
	if ( $ok ) { update_user_meta( $uid, 'mxcx_mail_zuletzt', time() ); }
	return $ok;
}
function mxcx_sende_alle( $offset = 0 ) {
	$offset = (int) $offset; $batch = 80;
	$ids = get_users( array( 'meta_key' => 'mxcx_mail', 'meta_value' => '1', 'fields' => 'ID', 'number' => $batch, 'offset' => $offset, 'orderby' => 'ID' ) );
	foreach ( $ids as $uid ) {
		$uid = (int) $uid;
		if ( time() - (int) get_user_meta( $uid, 'mxcx_mail_zuletzt', true ) < 5 * DAY_IN_SECONDS ) { continue; }
		// Wer seit 8 Wochen nichts geschrieben und das BaseCamp nicht geoeffnet hat, bekommt keine Mails mehr
		global $wpdb;
		$last = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(datum) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) );
		$stand = mxco_stand( $uid ); $start = $stand ? $stand[0] : 0;
		$ref = $last ? strtotime( $last ) : $start;
		if ( $ref && time() - $ref > 56 * DAY_IN_SECONDS ) { continue; }
		mxcx_sende( (int) $uid );
	}
	if ( count( $ids ) === $batch ) { wp_schedule_single_event( time() + 120, 'mxcx_wochenmail_teil', array( $offset + $batch ) ); }
}

// Ein- und ausschalten im BaseCamp
add_action( 'admin_post_mxcx_mail', function () {
	if ( ! is_user_logged_in() ) { wp_safe_redirect( mxco_url() ); exit; }
	check_admin_referer( 'mxcx_mail' );
	$uid = get_current_user_id();
	if ( ! empty( $_POST['an'] ) ) { update_user_meta( $uid, 'mxcx_mail', '1' ); } else { delete_user_meta( $uid, 'mxcx_mail' ); }
	if ( isset( $_POST['zurueck'] ) && 'bereich' === $_POST['zurueck'] ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'bereich' ) ) ); exit; }
	wp_safe_redirect( mxco_url( array( 'z' => time() ) ) ); exit;
} );

// ===========================================================================
// 3) Hinweis auf Punkte, Level und Abzeichen (Besucherseite und Einstieg).
//    Die Geschenke nach 3, 6 und 12 Monaten gibt es seit 1.1014.0 nicht mehr. Bereits freigeschaltete Kurse bleiben freigeschaltet.
// ===========================================================================
function mxcx_level_html() {
	return '<style>.mxco-lvl{display:flex;align-items:center;gap:14px;margin:22px 0;padding:16px 18px;border-radius:18px;border:1px solid #dec892;background:linear-gradient(180deg,#15161c,#08090c)}.mxco-lvl .g{flex:none;font-size:30px;line-height:1}.mxco-lvl b{display:block;margin:0 0 4px;font-size:18px;line-height:1.25;color:#ebd38f!important}.mxco-lvl span.t{display:block;font-size:15px;line-height:1.45;color:#f1ede4!important}</style>'
		. '<div class="mxco-lvl"><span class="g" aria-hidden="true">&#127942;</span><div><b>Punkte, Level und Abzeichen</b><span class="t">Du sammelst Punkte für alles, was du im BaseCamp tust, steigst Level für Level auf und bekommst Abzeichen. Deinen Weg siehst du unter „Mein Fortschritt“.</span></div></div>';
}

// ===========================================================================
// 4) Admin-Seite: Testmails der Wochenmail
// ===========================================================================
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Wochenmail testen', 'Wochenmail testen', 'manage_options', 'mxcx-wochenmail', 'mxcx_admin_page' );
} );
function mxcx_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>BaseCamp: Wochenmail testen</h1><p>Schickt eine Beispiel-Mail an die E-Mail-Adresse deines Kontos (' . esc_html( wp_get_current_user()->user_email ) . '), damit du Aussehen und Zustellung prüfen kannst.</p>';
	foreach ( array( 'woche1' => 'Wochenmail: Woche 1', 'neu' => 'Wochenmail: "Nächste Woche ist bereit"' ) as $k => $l ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:8px"><input type="hidden" name="action" value="mxcx_test"><input type="hidden" name="art" value="' . esc_attr( $k ) . '">' . wp_nonce_field( 'mxcx_test', '_wpnonce', true, false ) . '<button class="button">' . esc_html( $l ) . '</button></form>';
	}
	if ( isset( $_GET['gesendet'] ) ) { echo '<div class="notice notice-' . ( '1' === $_GET['gesendet'] ? 'success' : 'error' ) . '" style="margin-top:12px"><p>' . ( '1' === $_GET['gesendet'] ? 'Testmail wurde verschickt. Prüf auch den Spam-Ordner.' : 'Der Versand hat nicht geklappt. Die Seite braucht dann einen richtigen Mailversand (SMTP).' ) . '</p></div>'; }
	echo '</div>';
}
add_action( 'admin_post_mxcx_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxcx_test' );
	$u = wp_get_current_user(); $art = sanitize_key( $_POST['art'] ?? 'woche1' ); $ok = false;
	$hdr = array( 'Content-Type: text/html; charset=UTF-8' );
	$m = mxcx_mail_html( $u->ID, 'neu' === $art ? 2 : 1, 'neu' === $art );
	$ok = $m ? wp_mail( $u->user_email, '[TEST] ' . $m['betreff'], $m['html'], $hdr ) : false;
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxcx-wochenmail&gesendet=' . ( $ok ? '1' : '0' ) ) ); exit;
} );
