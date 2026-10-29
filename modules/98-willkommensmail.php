<?php
/**
 * Matrixxer Core: Willkommensmail nach der Anmeldung (Präfix mxwm_).
 * Wer sich über das Formular auf /community (kostenloser Kurs) registriert, bekommt eine kurze Mail mit der Anmeldung (E-Mail-Adresse, Links, "Passwort vergessen").
 * Das Passwort steht aus Sicherheitsgründen nie in der Mail. Jede Person bekommt die Mail nur einmal.
 * Im Admin-Bereich (Kachel "Willkommensmail"): Mail an alle der letzten 24 Stunden nachsenden und Probemail an dich selbst.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxwm_text( $u ) {
	$v = trim( (string) $u->first_name ); if ( '' === $v ) { $v = trim( (string) $u->display_name ); } if ( '' === $v ) { $v = 'du'; }
	$t = "Hallo " . $v . ",\n\nschön, dass du da bist! Dein kostenloses Konto bei Matrixxer ist angelegt.\n\n"
		. "So meldest du dich an:\n"
		. "E-Mail-Adresse: " . $u->user_email . "\n"
		. "Passwort: das Passwort, das du bei der Anmeldung gewählt hast\n\n"
		. "Deine Community: " . home_url( '/community/' ) . "\n"
		. "Die Matrixxer App fürs Handy: https://matrixxer.com/matrixxer-mobile-app/\n\n"
		. "Passwort vergessen? Hier kannst du dir ein neues setzen:\n" . wp_lostpassword_url() . "\n\n"
		. "Wir wünschen dir viel Freude und spannende Erkenntnisse.\n\nHerzliche Grüße\nNicki & Jonathan";
	return array( 'Willkommen bei Matrixxer, ' . ( 'du' === $v ? 'schön, dass du da bist' : $v ), $t );
}
function mxwm_senden( $uid, $immer = false ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) { return false; }
	if ( ! $immer && get_user_meta( $uid, 'mxwm_gesendet', true ) ) { return false; }
	list( $b, $t ) = mxwm_text( $u );
	$ok = (bool) wp_mail( $u->user_email, $b, $t );
	if ( $ok && ! $immer ) { update_user_meta( $uid, 'mxwm_gesendet', time() ); }
	return $ok;
}
// Personen der letzten 24 Stunden, die sich über das Anmeldeformular (kostenloser Kurs) registriert haben und noch keine Mail bekamen
function mxwm_kandidaten() {
	global $wpdb; if ( ! function_exists( 'mxk_t' ) ) { return array(); }
	$von = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT u.ID FROM ' . $wpdb->users . ' u INNER JOIN ' . mxk_t( 'zugang' ) . " z ON z.user_id=u.ID WHERE z.quelle='frei' AND u.user_registered >= %s ORDER BY u.ID DESC LIMIT 300", $von ) );
	$r = array();
	foreach ( (array) $ids as $id ) { $u = get_userdata( (int) $id ); if ( $u && ! user_can( $u, 'manage_options' ) && is_email( $u->user_email ) && ! get_user_meta( $u->ID, 'mxwm_gesendet', true ) ) { $r[] = $u; } }
	return $r;
}
function mxwm_html( $n ) {
	$k = mxwm_kandidaten(); $u = wp_get_current_user(); list( $b, $t ) = mxwm_text( $u );
	$h = '<div class="mxk-card"><h3>Willkommensmail</h3><p class="mxk-small" style="margin:0 0 8px">Neue Mitglieder, die sich über das Formular auf der Community-Seite anmelden, bekommen die Mail jetzt automatisch (nur einmal). Hier kannst du sie für die letzten 24 Stunden nachsenden.</p>';
	$h .= '<p><b>' . count( $k ) . '</b> ' . ( 1 === count( $k ) ? 'Person hat' : 'Personen haben' ) . ' sich in den letzten 24 Stunden angemeldet und noch keine Mail bekommen.</p>';
	if ( $k ) { $h .= '<ul style="margin:0 0 10px;padding-left:20px">'; foreach ( array_slice( $k, 0, 30 ) as $x ) { $h .= '<li>' . esc_html( trim( $x->first_name . ' ' . $x->last_name ) ?: $x->display_name ) . ' <small>' . esc_html( $x->user_email ) . '</small></li>'; } $h .= '</ul>'; }
	$f = function ( $akt, $knopf, $cl = '', $conf = '' ) use ( $n ) { return '<form method="post" style="display:inline"' . ( $conf ? ' onsubmit="return confirm(\'' . esc_js( $conf ) . '\')"' : '' ) . '><input type="hidden" name="mxwm_fe" value="1"><input type="hidden" name="akt" value="' . esc_attr( $akt ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( $n ) . '"><button class="mxap-btn ' . $cl . '">' . esc_html( $knopf ) . '</button></form>'; };
	$h .= $f( 'test', 'Probemail an mich', 'zw' ) . ( $k ? $f( 'alle', 'Jetzt an ' . count( $k ) . ' senden', '', 'Die Willkommensmail jetzt an ' . count( $k ) . ' Person(en) senden?' ) : '' );
	$h .= '</div><div class="mxk-card"><h3>So sieht die Mail aus</h3><p class="mxk-small" style="margin:0 0 4px"><b>Betreff:</b> ' . esc_html( $b ) . '</p><pre style="white-space:pre-wrap;font:inherit;margin:0;font-size:14px">' . esc_html( $t ) . '</pre></div>';
	return $h;
}
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxwm_fe'] ) || is_admin() || ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { return; }
	$P = wp_unslash( $_POST ); $uid = get_current_user_id(); $ziel = mxap_url( array( 'bereich' => 'wm' ) );
	if ( empty( $P['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( $P['_wpnonce'] ), 'mxap' ) ) { mxap_melde( $uid, 'Die Seite war zu lange offen. Bitte noch einmal versuchen.' ); wp_safe_redirect( $ziel ); exit; }
	$akt = sanitize_key( $P['akt'] ?? '' );
	if ( 'test' === $akt ) { mxap_melde( $uid, mxwm_senden( $uid, true ) ? 'Probemail ist unterwegs an ' . wp_get_current_user()->user_email . '.' : 'Die Probemail konnte nicht gesendet werden.' ); }
	elseif ( 'alle' === $akt ) { $ok = 0; $fe = 0; foreach ( mxwm_kandidaten() as $u ) { if ( mxwm_senden( $u->ID ) ) { $ok++; } else { $fe++; } } mxap_melde( $uid, $ok . ' Willkommensmail(s) gesendet' . ( $fe ? ', ' . $fe . ' konnten nicht gesendet werden.' : '.' ) ); }
	wp_safe_redirect( $ziel ); exit;
}, 2 );
