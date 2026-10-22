<?php
/**
 * Matrixxer Community Plus: Zaehler fuer Besucher, woechentliche Erinnerungsmail, Geschenke nach 3, 6 und 12 Monaten.
 * Baut auf dem Modul "Community" auf. Funktionen: mxcx_*
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ===========================================================================
// 1) Zaehler fuer Besucher (erst ab einer Mindestzahl, damit er nicht klein wirkt)
// ===========================================================================
function mxcx_zaehler() {
	$z = get_transient( 'mxcx_zaehler' );
	if ( is_array( $z ) ) { return $z; }
	global $wpdb;
	$mit = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key='mxco_stand'" );
	$akt = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT user_id) FROM ' . mxco_t( 'eintrag' ) . ' WHERE datum >= %s', gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) );
	$z = array( 'mit' => $mit, 'akt' => $akt );
	set_transient( 'mxcx_zaehler', $z, HOUR_IN_SECONDS );
	return $z;
}
function mxcx_zaehler_html() {
	$z = mxcx_zaehler();
	if ( $z['mit'] < (int) apply_filters( 'mxcx_zaehler_min', 25 ) ) { return ''; }
	$t = '<b>' . number_format_i18n( $z['mit'] ) . ' Menschen</b> sind schon dabei';
	if ( $z['akt'] >= (int) apply_filters( 'mxcx_zaehler_akt_min', 5 ) ) { $t .= ', <b>' . number_format_i18n( $z['akt'] ) . '</b> haben in den letzten 7 Tagen geschrieben'; }
	return '<p class="mxco-zaehler">' . $t . '.</p>';
}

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
		wp_die( 'Du bekommst keine wöchentliche Erinnerung mehr. Du kannst sie in der Community jederzeit wieder einschalten.', 'Abgemeldet', array( 'response' => 200, 'link_url' => home_url( '/' ), 'link_text' => 'Zur Startseite' ) );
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
	$neu = mxco_kann_weiter( $s ) && $cur < $max;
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
	$h .= '<p>Hallo ' . esc_html( $name ) . ',</p><p>' . ( $neu ? 'du kannst jetzt mit der nächsten Woche weitermachen, wenn du bereit bist.' : 'eine kleine Erinnerung an deine Woche in der Matrixxer Community.' ) . '</p>';
	$h .= '<div style="background:#f5f3fb;border:1px solid #e4e0f2;border-radius:14px;padding:18px 20px;margin:18px 0"><div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#5b34d1;font-weight:700">' . esc_html( $kopf ) . ' · Woche ' . (int) $n . ' von ' . (int) $max . '</div>';
	$h .= '<h2 style="margin:6px 0 10px;font-size:20px">' . esc_html( $w['titel'] ) . '</h2><p style="margin:0 0 10px">' . esc_html( $kurz( $w['impuls'] ) ) . '</p>';
	if ( $w['frage'] ) { $h .= '<p style="margin:0;color:#4d4a63"><b>Frage der Woche:</b> ' . esc_html( $kurz( $w['frage'], 160 ) ) . '</p>'; }
	$h .= '</div><p><a href="' . esc_url( mxco_url() ) . '" style="display:inline-block;background:#b8302f;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px">Zur Community</a></p>';
	$h .= '<p style="color:#4d4a63">Schon ein Satz im Tagebuch reicht.</p><p>Herzlich,<br>Nicki &amp; Jonathan</p>';
	$h .= '<p style="font-size:12px;color:#777;margin-top:26px">Du bekommst diese Mail, weil du die wöchentliche Erinnerung in der Matrixxer Community eingeschaltet hast. <a href="' . esc_url( mxcx_abmelde_url( $uid ) ) . '">Erinnerung ausschalten</a></p></div>';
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
		// Wer seit 8 Wochen nichts geschrieben und die Community nicht geoeffnet hat, bekommt keine Mails mehr
		global $wpdb;
		$last = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(datum) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) );
		$stand = mxco_stand( $uid ); $start = $stand ? $stand[0] : 0;
		$ref = $last ? strtotime( $last ) : $start;
		if ( $ref && time() - $ref > 56 * DAY_IN_SECONDS ) { continue; }
		mxcx_sende( (int) $uid );
	}
	if ( count( $ids ) === $batch ) { wp_schedule_single_event( time() + 120, 'mxcx_wochenmail_teil', array( $offset + $batch ) ); }
}

// Ein- und ausschalten in der Community
add_action( 'admin_post_mxcx_mail', function () {
	if ( ! is_user_logged_in() ) { wp_safe_redirect( mxco_url() ); exit; }
	check_admin_referer( 'mxcx_mail' );
	$uid = get_current_user_id();
	if ( ! empty( $_POST['an'] ) ) { update_user_meta( $uid, 'mxcx_mail', '1' ); } else { delete_user_meta( $uid, 'mxcx_mail' ); }
	if ( isset( $_POST['zurueck'] ) && 'bereich' === $_POST['zurueck'] ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'bereich' ) ) ); exit; }
	wp_safe_redirect( mxco_url( array( 'z' => time() ) ) ); exit;
} );

// ===========================================================================
// 3) Geschenke nach 3, 6 und 12 Monaten (Tage mit Tagebucheintrag)
// ===========================================================================
function mxcx_stufen() {
	$o = get_option( 'mxcx_geschenke' ); if ( ! is_array( $o ) ) { $o = array(); }
	$def = array( 1 => array( 'label' => '3 Monate', 'tage' => 60 ), 2 => array( 'label' => '6 Monate', 'tage' => 120 ), 3 => array( 'label' => '12 Monate', 'tage' => 240 ) );
	foreach ( $def as $k => $d ) {
		$x = isset( $o[ $k ] ) && is_array( $o[ $k ] ) ? $o[ $k ] : array();
		$def[ $k ] = array_merge( $d, array( 'aktiv' => ! empty( $x['aktiv'] ), 'titel' => (string) ( $x['titel'] ?? '' ), 'text' => (string) ( $x['text'] ?? '' ), 'anw' => (string) ( $x['anw'] ?? '' ), 'wahl' => ! empty( $x['wahl'] ), 'link' => (string) ( $x['link'] ?? '' ), 'knopf' => (string) ( $x['knopf'] ?? '' ), 'kurse' => array_map( 'intval', (array) ( $x['kurse'] ?? array() ) ) ) );
		if ( ! empty( $x['tage'] ) ) { $def[ $k ]['tage'] = max( 1, (int) $x['tage'] ); }
	}
	return $def;
}
function mxcx_tage( $uid ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT tag) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) );
}
function mxcx_erreicht( $uid ) { $e = get_user_meta( $uid, 'mxcx_geschenke', true ); return is_array( $e ) ? $e : array(); }
function mxcx_pruefe( $uid ) {
	$st = mxcx_stufen(); $e = mxcx_erreicht( $uid ); $tage = mxcx_tage( $uid ); $neu = array();
	foreach ( $st as $k => $x ) {
		if ( empty( $x['aktiv'] ) || isset( $e[ $k ] ) || $tage < $x['tage'] ) { continue; }
		$e[ $k ] = time(); $neu[] = $k;
		if ( function_exists( 'mxk_grant' ) && empty( $x['wahl'] ) ) { foreach ( $x['kurse'] as $kid ) { mxk_grant( $uid, $kid, 'community-geschenk' ); } }
	}
	if ( $neu ) {
		update_user_meta( $uid, 'mxcx_geschenke', $e );
		foreach ( $neu as $k ) { mxcx_geschenk_mail( $uid, $st[ $k ] ); }
	}
}
add_action( 'mxco_gespeichert', 'mxcx_pruefe' );
function mxcx_geschenk_mail( $uid, $x ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) { return; }
	$h = '<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#14112b;line-height:1.6"><p>Hallo ' . esc_html( mxco_name( $uid ) ) . ',</p><p><b>' . esc_html( $x['label'] ) . ' Matrixxer Community geschafft, herzlichen Glückwunsch!</b> Danke, dass du so konsequent dabeibleibst.</p>';
	$h .= '<div style="background:#f5f3fb;border:1px solid #e4e0f2;border-radius:14px;padding:18px 20px;margin:18px 0"><h2 style="margin:0 0 8px;font-size:20px">Dein Geschenk: ' . esc_html( $x['titel'] ) . '</h2>' . ( $x['text'] ? '<p style="margin:0">' . nl2br( esc_html( $x['text'] ) ) . '</p>' : '' ) . ( ! empty( $x['wahl'] ) && $x['kurse'] ? '<p style="margin:14px 0 0"><b>Wähle jetzt deinen Kurs:</b> Öffne die Community, dort kannst du dir deinen Kurs aussuchen. Er wird mit einem Klick für dich freigeschaltet.</p>' : '' ) . ( '' !== trim( $x['anw'] ) ? '<p style="margin:14px 0 4px"><b>So wendest du es an</b></p>' . wpautop( wp_kses_post( $x['anw'] ) ) : '' ) . '</div>';
	$h .= '<p><a href="' . esc_url( mxco_url() ) . '" style="display:inline-block;background:#b8302f;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px">Dein Geschenk ansehen</a></p><p>Herzlich,<br>Nicki &amp; Jonathan</p></div>';
	wp_mail( $u->user_email, 'Dein Geschenk: ' . $x['titel'], $h, array( 'Content-Type: text/html; charset=UTF-8' ) );
}
function mxcx_aktiv() {
	foreach ( mxcx_stufen() as $x ) { if ( ! empty( $x['aktiv'] ) && '' !== $x['titel'] ) { return true; } }
	return false;
}
// Auffaelliges Geschenke-Banner (Community-Seite, fuer Gaeste und Neue)
function mxcx_banner_html() {
	$st = mxcx_stufen(); $z = array();
	foreach ( $st as $x ) { if ( ! empty( $x['aktiv'] ) ) { $z[] = $x; } }
	if ( ! $z ) { return ''; }
	$h = '<style>.mxco-ban{display:block!important;margin:34px 0 34px!important;padding:34px 34px 30px!important;border-radius:26px!important;border:1px solid rgba(255,196,87,.45)!important;box-shadow:0 10px 34px rgba(30,20,80,.28)!important}'
		. '.mxco-ban .mxco-ban-k{display:block;max-width:760px;margin:0 0 26px}.mxco-ban .mxco-ban-k h2{font-size:clamp(24px,3.2vw,32px)!important;margin:0 0 12px!important}.mxco-ban .mxco-ban-k p{font-size:17px;line-height:1.55}'
		. '.mxco-ban .mxco-ban-g{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:18px!important;margin:0 0 26px}'
		. '.mxco-ban .mxco-ban-1{position:relative;padding:22px 20px 20px 20px!important;border-radius:18px!important;background:linear-gradient(160deg,rgba(255,255,255,.14),rgba(255,255,255,.05))!important;border:1px solid rgba(255,212,138,.5)!important}'
		. '.mxco-ban .mxco-ban-1 .g{display:block;font-size:34px;line-height:1;margin:0 0 12px}.mxco-ban .mxco-ban-1 span.l{display:inline-block;margin:0 0 8px;padding:3px 11px;border-radius:999px;background:#f3d27a;color:#2a1c00;font-size:12px;font-weight:800;letter-spacing:.07em;text-transform:uppercase}'
		. '.mxco-ban .mxco-ban-1 b{display:block;font-size:17px!important;line-height:1.35}'
		. '.mxco-ban .mxco-ban-plus{display:flex;gap:14px;align-items:flex-start;padding:18px 20px;border-radius:18px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important;font-size:16.5px;line-height:1.5;box-shadow:0 4px 16px rgba(224,169,58,.35)}.mxco-ban .mxco-ban-plus *{color:#2a1c00!important}.mxco-ban .mxco-ban-plus>span{font-size:32px;line-height:1}.mxco-ban .mxco-ban-plus b{font-size:18px}'
		. '@media(max-width:560px){.mxco-ban{padding:24px 18px 20px!important;margin:24px 0!important}.mxco-ban .mxco-ban-g{grid-template-columns:1fr;gap:14px!important}}</style>'
		. '<div class="mxco-ban"><div class="mxco-ban-k"><h2>&#127873; Tolle Geschenke warten auf dich</h2><p>Schreib in der Community regelmäßig in dein Tagebuch und schalte nach und nach drei Geschenke frei.</p></div><div class="mxco-ban-g">';
	foreach ( $z as $x ) { $h .= '<div class="mxco-ban-1"><span class="g" aria-hidden="true">&#127873;</span><span class="l">Nach ' . esc_html( str_replace( 'Monate', 'Monaten', $x['label'] ) ) . '</span><b>' . esc_html( '' !== $x['titel'] ? $x['titel'] : 'Eine Überraschung' ) . '</b></div>'; }
	return $h . '</div><div class="mxco-ban-plus"><span aria-hidden="true">&#127942;</span><div><b>Je länger du dranbleibst, desto wertvoller werden sie.</b> Dazu sammelst du Punkte in deinen Zählern, steigst Level für Level auf, bekommst Abzeichen und kannst deine Reise unter „Mein Fortschritt“ verfolgen.</div></div></div>';
}
function mxcx_mail_form( $uid, $gross = false ) {
	$an = '1' === (string) get_user_meta( $uid, 'mxcx_mail', true );
	$h = '<div class="mxcx-mail' . ( $gross ? ' gross' : '' ) . ( $an ? ' an' : '' ) . '"><div><b>' . ( $an ? 'Erinnerung ist an' : 'Wöchentliche Erinnerung per E-Mail' ) . '</b><span>' . ( $an ? 'Jeden Sonntag bekommst du deine Woche per Mail.' : 'Bleib dran: Jeden Sonntag deine Woche per Mail. Jederzeit abbestellbar.' ) . '</span></div>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxcx_mail">' . wp_nonce_field( 'mxcx_mail', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' ) . '<button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ausschalten' : 'Einschalten' ) . '</button></form></div>';
	return $h;
}
// Schmale Spalte: naechstes Geschenk und Mail-Schalter
function mxcx_aside_html( $uid ) {
	$o = '';
	if ( mxcx_aktiv() ) {
		$st = mxcx_stufen(); $e = mxcx_erreicht( $uid ); $tage = mxcx_tage( $uid ); $n = null; $fertig = 0;
		foreach ( $st as $k => $x ) { if ( empty( $x['aktiv'] ) || '' === $x['titel'] ) { continue; } if ( isset( $e[ $k ] ) ) { $fertig++; } elseif ( null === $n ) { $n = $x; } }
		$o .= '<div class="mxk-card mxco-geschenk"><h3>Deine Geschenke</h3>';
		if ( $n ) {
			$pct = (int) min( 100, round( 100 * $tage / $n['tage'] ) );
			$o .= '<p class="mxk-small">Nächstes Geschenk nach ' . esc_html( $n['label'] ) . ': <b>' . esc_html( $n['titel'] ) . '</b></p>' . ( function_exists( 'mxk_bar' ) ? mxk_bar( $pct ) : '' ) . '<p class="mxk-small">' . (int) $tage . ' von ' . (int) $n['tage'] . ' Tagen mit Eintrag</p>';
		} else { $o .= '<p class="mxk-small">Alle Geschenke sind freigeschaltet. Danke, dass du dabeibleibst!</p>'; }
		$gw = mxcx_gewaehlt( $uid ); $offen = false;
		foreach ( $st as $k => $x ) { if ( isset( $e[ $k ] ) && ! empty( $x['wahl'] ) && $x['kurse'] && ! isset( $gw[ $k ] ) ) { $offen = true; } }
		if ( $offen ) { $o .= '<p><a class="mxk-btn" href="' . esc_url( mxco_url( array( 'ansicht' => 'geschenke' ) ) ) . '">Wähle jetzt deinen Kurs</a></p>'; }
		$o .= '<p class="mxk-small"><a href="' . esc_url( mxco_url( array( 'ansicht' => 'geschenke' ) ) ) . '">Alle Geschenke ansehen</a></p></div>';
	}
	return $o . mxcx_mail_form( $uid );
}
function mxcx_gewaehlt( $uid ) { $w = get_user_meta( $uid, 'mxcx_wahl', true ); return is_array( $w ) ? $w : array(); }
function mxcx_wahl_html( $uid, $k, $x ) {
	$g = mxcx_gewaehlt( $uid );
	if ( isset( $g[ $k ] ) ) {
		$id = (int) $g[ $k ];
		return '<div class="mxco-wahl"><p><b>Dein Kurs: ' . esc_html( get_the_title( $id ) ) . '</b></p><p><a class="mxk-btn" href="' . esc_url( function_exists( 'mxk_ziel_url' ) ? mxk_ziel_url( $id, $uid ) : get_permalink( $id ) ) . '">Zum Kurs</a></p><p class="mxk-small">Er ist freigeschaltet und steht auch in Mein Konto unter Meine Zugänge.</p></div>';
	}
	$o = '<div class="mxco-wahl"><p><b>Wähle deinen Kurs.</b> Er wird mit einem Klick für dich freigeschaltet. Du kannst nur einen wählen.</p><div class="mxco-wk">';
	foreach ( $x['kurse'] as $kid ) {
		$p = get_post( $kid ); if ( ! $p || 'publish' !== $p->post_status ) { continue; }
		$t = wp_trim_words( wp_strip_all_tags( has_excerpt( $kid ) ? $p->post_excerpt : $p->post_content ), 26 );
		$o .= '<div class="mxco-wk1"><b>' . esc_html( $p->post_title ) . '</b>' . ( $t ? '<p class="mxk-small">' . esc_html( $t ) . '</p>' : '' )
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Diesen Kurs wählen? Die Wahl kann danach nicht mehr geändert werden.\')"><input type="hidden" name="action" value="mxcx_wahl"><input type="hidden" name="stufe" value="' . (int) $k . '"><input type="hidden" name="kurs" value="' . (int) $kid . '">' . wp_nonce_field( 'mxcx_wahl', '_wpnonce', true, false ) . '<button class="mxk-btn">Diesen Kurs wählen</button></form></div>';
	}
	return $o . '</div></div>';
}
add_action( 'admin_post_mxcx_wahl', function () {
	if ( ! is_user_logged_in() ) { wp_safe_redirect( mxco_url() ); exit; }
	check_admin_referer( 'mxcx_wahl' );
	$uid = get_current_user_id(); $k = (int) ( $_POST['stufe'] ?? 0 ); $kid = (int) ( $_POST['kurs'] ?? 0 );
	$st = mxcx_stufen(); $e = mxcx_erreicht( $uid ); $g = mxcx_gewaehlt( $uid );
	if ( isset( $st[ $k ] ) && isset( $e[ $k ] ) && ! empty( $st[ $k ]['wahl'] ) && ! isset( $g[ $k ] ) && in_array( $kid, $st[ $k ]['kurse'], true ) && function_exists( 'mxk_grant' ) && mxk_grant( $uid, $kid, 'community-geschenk' ) ) {
		$g[ $k ] = $kid; update_user_meta( $uid, 'mxcx_wahl', $g );
	}
	wp_safe_redirect( mxco_url( array( 'ansicht' => 'geschenke', 'z' => time() ) ) ); exit;
} );

// Eigener Reiter: alle drei Geschenke sichtbar, gestaffelt freigeschaltet
function mxcx_geschenke_tab( $uid ) {
	$st = mxcx_stufen(); $e = mxcx_erreicht( $uid ); $tage = mxcx_tage( $uid );
	$h = '<div class="mxk-card"><h3>Deine Geschenke</h3><p>Wer dabeibleibt, wird belohnt. Als Tage zählen alle Tage, an denen du etwas ins Tagebuch geschrieben hast. Du musst nicht jeden Tag schreiben, jeder Eintrag bringt dich weiter.</p></div><div class="mxco-gg">';
	foreach ( $st as $k => $x ) {
		$ok = isset( $e[ $k ] ); $da = ! empty( $x['aktiv'] ) && '' !== $x['titel'];
		$pct = (int) min( 100, round( 100 * $tage / $x['tage'] ) );
		$h .= '<div class="mxk-card mxco-gk' . ( $ok ? ' ok' : '' ) . '"><div class="mxco-gi" aria-hidden="true">' . ( $ok ? '&#127873;' : '&#128274;' ) . '</div><div class="mxco-gb"><span class="mxco-gl">' . esc_html( $x['label'] ) . '</span>';
		$h .= '<h4>' . esc_html( $da ? $x['titel'] : 'Überraschung folgt' ) . '</h4>' . ( $da && $x['text'] ? '<p>' . nl2br( esc_html( $x['text'] ) ) . '</p>' : '' );
		if ( $ok ) {
			$h .= '<p class="mxk-small"><b>Freigeschaltet</b></p>';
			if ( '' !== trim( $x['anw'] ) ) { $h .= '<div class="mxco-anw"><b>So wendest du es an</b>' . wpautop( wp_kses_post( $x['anw'] ) ) . '</div>'; }
			if ( $x['link'] ) { $h .= '<p><a class="mxk-btn" href="' . esc_url( $x['link'] ) . '">' . esc_html( $x['knopf'] ? $x['knopf'] : 'Geschenk öffnen' ) . '</a></p>'; }
			if ( $x['kurse'] && ! empty( $x['wahl'] ) ) { $h .= mxcx_wahl_html( $uid, $k, $x ); }
			elseif ( $x['kurse'] ) { $h .= '<p class="mxk-small">Du findest es in Mein Konto unter Meine Zugänge.</p>'; }
		} else {
			$h .= ( function_exists( 'mxk_bar' ) ? mxk_bar( $pct ) : '' ) . '<p class="mxk-small">' . (int) $tage . ' von ' . (int) $x['tage'] . ' Tagen mit Eintrag. Noch ' . (int) max( 0, $x['tage'] - $tage ) . '.</p>';
		}
		$h .= '</div></div>';
	}
	return $h . '</div>' . mxcx_mail_form( $uid, true );
}

// ===========================================================================
// 4) Admin-Seite fuer die Geschenke
// ===========================================================================
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Geschenke', 'Geschenke', 'manage_options', 'mxcx-geschenke', 'mxcx_admin_page' );
} );
add_action( 'admin_post_mxcx_geschenke', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxcx_geschenke' );
	$o = array();
	foreach ( array( 1, 2, 3 ) as $k ) {
		$p = isset( $_POST['g'][ $k ] ) && is_array( $_POST['g'][ $k ] ) ? wp_unslash( $_POST['g'][ $k ] ) : array();
		$o[ $k ] = array(
			'aktiv' => ! empty( $p['aktiv'] ), 'tage' => max( 1, (int) ( $p['tage'] ?? 1 ) ), 'titel' => sanitize_text_field( $p['titel'] ?? '' ), 'text' => sanitize_textarea_field( $p['text'] ?? '' ), 'anw' => wp_kses_post( $p['anw'] ?? '' ), 'wahl' => ! empty( $p['wahl'] ),
			'link' => esc_url_raw( $p['link'] ?? '' ), 'knopf' => sanitize_text_field( $p['knopf'] ?? '' ), 'kurse' => array_map( 'intval', (array) ( $p['kurse'] ?? array() ) ),
		);
	}
	update_option( 'mxcx_geschenke', $o );
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxcx-geschenke&ok=1' ) ); exit;
} );
function mxcx_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$st = mxcx_stufen();
	$kurse = get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_bereich' ), 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	echo '<div class="wrap"><h1>Community: Geschenke</h1>';
	if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	echo '<p>Wer genug Tage mit einem Tagebucheintrag erreicht, bekommt das Geschenk automatisch: Mail, Hinweis in der Community und (wenn gewählt) Freischaltung von Kursen oder Bereichen. Ein Geschenk erscheint erst, wenn du es einschaltest und einen Titel einträgst.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxcx_geschenke">' . wp_nonce_field( 'mxcx_geschenke', '_wpnonce', true, false );
	foreach ( $st as $k => $x ) {
		echo '<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:16px 0;max-width:760px"><h2 style="margin-top:0">' . esc_html( $x['label'] ) . '</h2>';
		echo '<p><label><input type="checkbox" name="g[' . $k . '][aktiv]" value="1"' . checked( $x['aktiv'], true, false ) . '> Einschalten</label> &nbsp; <label>Tage mit Eintrag: <input type="number" min="1" name="g[' . $k . '][tage]" value="' . (int) $x['tage'] . '" style="width:80px"></label></p>';
		echo '<p><label>Titel des Geschenks<br><input type="text" class="large-text" name="g[' . $k . '][titel]" value="' . esc_attr( $x['titel'] ) . '"></label></p>';
		echo '<p><label>Beschreibung<br><textarea class="large-text" rows="3" name="g[' . $k . '][text]">' . esc_textarea( $x['text'] ) . '</textarea></label></p>';
		echo '<p><label><b>Anwendung / Anleitung</b> (wird erst sichtbar, wenn das Geschenk freigeschaltet ist, auch in der Geschenk-Mail)<br><textarea class="large-text" rows="4" name="g[' . $k . '][anw]">' . esc_textarea( $x['anw'] ) . '</textarea></label></p>';
		echo '<p><label>Link zum Geschenk (zum Beispiel Transmission oder Essenz), optional<br><input type="url" class="large-text" name="g[' . $k . '][link]" value="' . esc_attr( $x['link'] ) . '"></label></p>';
		echo '<p><label>Text des Knopfs (optional)<br><input type="text" class="regular-text" name="g[' . $k . '][knopf]" value="' . esc_attr( $x['knopf'] ) . '"></label></p>';
		echo '<p><label><input type="checkbox" name="g[' . $k . '][wahl]" value="1"' . checked( $x['wahl'], true, false ) . '> <b>Die Person wählt einen</b> der unten angekreuzten Kurse aus (sonst werden alle automatisch freigeschaltet)</label></p>';
		echo '<p>Kurse oder Bereiche (optional):<br>';
		foreach ( $kurse as $c ) { echo '<label style="display:block"><input type="checkbox" name="g[' . $k . '][kurse][]" value="' . (int) $c->ID . '"' . checked( in_array( (int) $c->ID, $x['kurse'], true ), true, false ) . '> ' . esc_html( $c->post_title ) . '</label>'; }
		echo '</p></div>';
	}
	echo '<p><button class="button button-primary">Speichern</button></p></form>';
	echo '<h2>Testmails an dich selbst</h2><p>Schickt eine Beispiel-Mail an die E-Mail-Adresse deines Kontos (' . esc_html( wp_get_current_user()->user_email ) . '), damit du Aussehen und Zustellung prüfen kannst.</p>';
	foreach ( array( 'woche1' => 'Wochenmail: Woche 1', 'neu' => 'Wochenmail: "Nächste Woche ist bereit"', 'geschenk' => 'Geschenk-Mail (Stufe 1)' ) as $k => $l ) {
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
	if ( 'geschenk' === $art ) {
		$x = mxcx_stufen()[1]; if ( '' === $x['titel'] ) { $x['titel'] = 'Beispiel-Geschenk'; $x['text'] = 'Hier steht deine Beschreibung des Geschenks.'; }
		mxcx_geschenk_mail( $u->ID, $x ); $ok = true;
	} else {
		$m = mxcx_mail_html( $u->ID, 'neu' === $art ? 2 : 1, 'neu' === $art );
		$ok = $m ? wp_mail( $u->user_email, '[TEST] ' . $m['betreff'], $m['html'], $hdr ) : false;
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxcx-geschenke&gesendet=' . ( $ok ? '1' : '0' ) ) ); exit;
} );
