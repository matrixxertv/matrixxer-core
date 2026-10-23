<?php
/* Matrixxer Core – Modul: Erinnerung nach Pause (E-Mail).
   Nur wer sie selbst in Mein Fortschritt einschaltet (Einwilligung). Wer 3 Tage die Community nicht geöffnet hat,
   bekommt EINE freundliche Mail. Danach nichts mehr, bis die Person wieder da war. Nach 30 Tagen Pause keine Mails mehr.
   Abmelden mit einem Klick in der Mail. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Letzter Besuch merken (hoechstens einmal pro Stunde schreiben)
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() ) { return; }
	$uid = get_current_user_id();
	if ( time() - (int) get_user_meta( $uid, 'mxpm_gesehen', true ) > HOUR_IN_SECONDS ) { update_user_meta( $uid, 'mxpm_gesehen', time() ); }
}, 20 );

function mxpm_token( $uid ) { return substr( hash_hmac( 'sha256', 'mxpm-abmelden-' . (int) $uid, wp_salt( 'auth' ) ), 0, 24 ); }
function mxpm_abmelde_url( $uid ) { return add_query_arg( array( 'mxpm_ab' => (int) $uid, 't' => mxpm_token( $uid ) ), home_url( '/' ) ); }
add_action( 'init', function () {
	if ( empty( $_GET['mxpm_ab'] ) || empty( $_GET['t'] ) ) { return; }
	$uid = (int) $_GET['mxpm_ab'];
	if ( $uid && hash_equals( mxpm_token( $uid ), (string) wp_unslash( $_GET['t'] ) ) ) {
		delete_user_meta( $uid, 'mxpm_mail' );
		wp_die( 'Du bekommst keine Erinnerung nach einer Pause mehr. Du kannst sie in Mein Fortschritt jederzeit wieder einschalten.', 'Abgemeldet', array( 'response' => 200, 'link_url' => home_url( '/' ), 'link_text' => 'Zur Startseite' ) );
	}
} );

// Ein- und ausschalten
add_action( 'admin_post_mxpm_einst', function () {
	mxco_need_login(); check_admin_referer( 'mxpm_einst' );
	$uid = get_current_user_id();
	if ( ! empty( $_POST['an'] ) ) { update_user_meta( $uid, 'mxpm_mail', '1' ); update_user_meta( $uid, 'mxpm_gesehen', time() ); } else { delete_user_meta( $uid, 'mxpm_mail' ); }
	mxco_back( array( 'ansicht' => 'bereich' ) );
} );
function mxpm_zeile( $uid ) {
	$an = '1' === (string) get_user_meta( $uid, 'mxpm_mail', true );
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxm-r"><input type="hidden" name="action" value="mxpm_einst">' . wp_nonce_field( 'mxpm_einst', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
		. '<div><b>💌 Erinnerung nach einer Pause</b><span class="mxk-small">Wenn du 3 Tage nicht da warst, bekommst du eine freundliche Mail. Nur eine, dann nichts mehr.</span></div><button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ist an · ausschalten' : 'Einschalten' ) . '</button></form>';
}

function mxpm_mail_html( $uid ) {
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '';
	$h = '<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#14112b;line-height:1.6">';
	$h .= '<p>Hallo ' . esc_html( $name ) . ',</p><p>schön, dass es dich gibt. Wir haben dich ein paar Tage nicht gesehen und wollten nur kurz Hallo sagen.</p>';
	$h .= '<p>Du musst nichts nachholen. Eine Minute Atmen, ein bewusster Moment oder ein Satz im Journal reicht, um wieder anzuknüpfen.</p>';
	$h .= '<p><a href="' . esc_url( function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/' ) ) . '" style="display:inline-block;background:#b8302f;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px">Weitermachen</a></p><p>Herzlich,<br>Nicki &amp; Jonathan</p>';
	$h .= '<p style="font-size:12px;color:#777;margin-top:26px">Du bekommst diese Mail, weil du die Erinnerung nach einer Pause in Mein Fortschritt eingeschaltet hast. Es kommt nur eine Mail pro Pause. <a href="' . esc_url( mxpm_abmelde_url( $uid ) ) . '">Erinnerung ausschalten</a></p></div>';
	return array( 'betreff' => ( '' !== $name ? $name . ', ' : '' ) . 'wir haben dich vermisst', 'html' => $h );
}
function mxpm_sende( $uid ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) { return false; }
	$m = mxpm_mail_html( $uid );
	$ok = wp_mail( $u->user_email, $m['betreff'], $m['html'], array( 'Content-Type: text/html; charset=UTF-8', 'List-Unsubscribe: <' . mxpm_abmelde_url( $uid ) . '>' ) );
	if ( $ok ) { update_user_meta( $uid, 'mxpm_gesendet', time() ); }
	return $ok;
}
// Taeglich pruefen
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'mxpm_taeglich' ) ) { wp_schedule_event( strtotime( 'tomorrow 10:00', current_time( 'timestamp' ) ) - (int) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS, 'daily', 'mxpm_taeglich' ); }
} );
add_action( 'mxpm_taeglich', 'mxpm_pruefen_alle' );
add_action( 'mxpm_taeglich_teil', 'mxpm_pruefen_alle' );
function mxpm_pruefen_alle( $offset = 0 ) {
	$offset = (int) $offset; $batch = 80;
	$ids = get_users( array( 'meta_key' => 'mxpm_mail', 'meta_value' => '1', 'fields' => 'ID', 'number' => $batch, 'offset' => $offset, 'orderby' => 'ID' ) );
	foreach ( $ids as $uid ) {
		$uid = (int) $uid; $g = (int) get_user_meta( $uid, 'mxpm_gesehen', true ); $s = (int) get_user_meta( $uid, 'mxpm_gesendet', true );
		if ( ! $g ) { update_user_meta( $uid, 'mxpm_gesehen', time() ); continue; }
		$tage = ( time() - $g ) / DAY_IN_SECONDS;
		if ( $tage < 3 || $tage > 30 || $s > $g ) { continue; }
		mxpm_sende( $uid );
	}
	if ( count( $ids ) === $batch ) { wp_schedule_single_event( time() + 120, 'mxpm_taeglich_teil', array( $offset + $batch ) ); }
}
