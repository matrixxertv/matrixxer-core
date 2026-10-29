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
function mxwm_fehler( $e = null ) { static $l = array(); if ( $e instanceof WP_Error ) { $l[] = $e->get_error_message(); return; } $r = $l; $l = array(); return $r; }
add_action( 'wp_mail_failed', function ( $e ) { mxwm_fehler( $e ); } );
function mxwm_senden( $uid, $immer = false, $merken = true ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) { return false; }
	if ( ! $immer && get_user_meta( $uid, 'mxwm_gesendet', true ) ) { return false; }
	list( $b, $t ) = mxwm_text( $u );
	$ok = (bool) wp_mail( $u->user_email, $b, $t );
	if ( $ok && $merken ) { update_user_meta( $uid, 'mxwm_gesendet', time() ); }
	return $ok;
}
// Alle Neuanmeldungen der letzten 24 Stunden mit Stand: ok = bekommt die Mail, sonst Grund
function mxwm_neue() {
	$von = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ); $r = array();
	foreach ( get_users( array( 'number' => 300, 'orderby' => 'registered', 'order' => 'DESC', 'date_query' => array( array( 'after' => $von, 'inclusive' => true, 'column' => 'user_registered' ) ) ) ) as $u ) {
		$g = '';
		if ( user_can( $u, 'manage_options' ) ) { $g = 'Administrator'; }
		elseif ( ! is_email( $u->user_email ) ) { $g = 'keine gültige E-Mail-Adresse'; }
		elseif ( $gz = (int) get_user_meta( $u->ID, 'mxwm_gesendet', true ) ) { $g = 'Mail schon gesendet am ' . wp_date( 'j.n. H:i', $gz ) . ' Uhr' . ( $gz < strtotime( $u->user_registered . ' UTC' ) + 120 ? ' (automatisch bei der Anmeldung)' : ' (nachgesendet)' ); }
		elseif ( function_exists( 'wc_get_orders' ) && wc_get_orders( array( 'customer_id' => $u->ID, 'limit' => 1, 'return' => 'ids' ) ) ) { $g = 'Käufer:in, bekommt die Mail aus dem Shop'; }
		$r[] = array( $u, $g );
	}
	return $r;
}
function mxwm_kandidaten() { $k = array(); foreach ( mxwm_neue() as $x ) { if ( '' === $x[1] ) { $k[] = $x[0]; } } return $k; }
function mxwm_html( $n ) {
	$k = mxwm_kandidaten(); $u = wp_get_current_user(); list( $b, $t ) = mxwm_text( $u );
	$h = '<div class="mxk-card"><h3>Willkommensmail</h3><p class="mxk-small" style="margin:0 0 8px">Neue Mitglieder, die sich über das Formular auf der Community-Seite anmelden, bekommen die Mail jetzt automatisch (nur einmal). Hier kannst du sie für die letzten 24 Stunden nachsenden. Wer im Shop gekauft hat, bekommt die Mail aus dem Shop und wird hier ausgelassen.</p>';
	$alle = mxwm_neue();
	$h .= '<p><b>' . count( $alle ) . '</b> ' . ( 1 === count( $alle ) ? 'Person hat' : 'Personen haben' ) . ' sich in den letzten 24 Stunden registriert, davon bekommen <b>' . count( $k ) . '</b> die Mail.</p>';
	if ( $alle ) { $h .= '<ul style="margin:0 0 10px;padding-left:20px">'; foreach ( array_slice( $alle, 0, 40 ) as $x ) { $u2 = $x[0]; $h .= '<li>' . ( '' === $x[1] ? '&#9993;&#65039; ' : '&#9899; ' ) . esc_html( trim( $u2->first_name . ' ' . $u2->last_name ) ?: $u2->display_name ) . ' <small>' . esc_html( $u2->user_email ) . ( '' === $x[1] ? '' : ' · ' . esc_html( $x[1] ) ) . '</small></li>'; } $h .= '</ul>'; }
	elseif ( ! $k ) { $h .= '<p class="mxk-small">Niemand hat sich in den letzten 24 Stunden registriert.</p>'; }
	$f = function ( $akt, $knopf, $cl = '', $conf = '' ) use ( $n ) { return '<form method="post" style="display:inline"' . ( $conf ? ' onsubmit="return confirm(\'' . esc_js( $conf ) . '\')"' : '' ) . '><input type="hidden" name="mxwm_fe" value="1"><input type="hidden" name="akt" value="' . esc_attr( $akt ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( $n ) . '"><button class="mxap-btn ' . $cl . '">' . esc_html( $knopf ) . '</button></form>'; };
	$erneut = 0; foreach ( $alle as $x ) { if ( '' === $x[1] || 0 === strpos( $x[1], 'Mail schon gesendet' ) ) { $erneut++; } }
	$h .= $f( 'test', 'Probemail an mich', 'zw' ) . ( $k ? $f( 'alle', 'Jetzt an ' . count( $k ) . ' senden', '', 'Die Willkommensmail jetzt an ' . count( $k ) . ' Person(en) senden?' ) : '' )
		. ( $erneut ? $f( 'nochmal', 'Allen ' . $erneut . ' noch einmal senden', 'zw', 'Die Mail jetzt an ' . $erneut . ' Person(en) noch einmal senden, auch an die, die sie schon bekommen haben? Manche bekommen sie dann doppelt.' ) : '' );
	$h .= '</div><div class="mxk-card"><h3>So sieht die Mail aus</h3><p class="mxk-small" style="margin:0 0 4px"><b>Betreff:</b> ' . esc_html( $b ) . '</p><pre style="white-space:pre-wrap;font:inherit;margin:0;font-size:14px">' . esc_html( $t ) . '</pre></div>';
	return $h;
}
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxwm_fe'] ) || is_admin() || ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { return; }
	$P = wp_unslash( $_POST ); $uid = get_current_user_id(); $ziel = mxap_url( array( 'bereich' => 'wm' ) );
	if ( empty( $P['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( $P['_wpnonce'] ), 'mxap' ) ) { mxap_melde( $uid, 'Die Seite war zu lange offen. Bitte noch einmal versuchen.' ); wp_safe_redirect( $ziel ); exit; }
	$akt = sanitize_key( $P['akt'] ?? '' );
	if ( 'test' === $akt ) { $ok = mxwm_senden( $uid, true, false ); $fe = mxwm_fehler(); mxap_melde( $uid, $ok ? 'Probemail ist unterwegs an ' . wp_get_current_user()->user_email . '.' : 'Die Probemail konnte nicht gesendet werden.' . ( $fe ? ' Fehler: ' . implode( ' | ', array_slice( $fe, 0, 2 ) ) : '' ) ); }
	elseif ( 'nochmal' === $akt ) { $ok = 0; $bad = 0; foreach ( mxwm_neue() as $x ) { if ( '' === $x[1] || 0 === strpos( $x[1], 'Mail schon gesendet' ) ) { if ( mxwm_senden( $x[0]->ID, true, true ) ) { $ok++; } else { $bad++; } } } $fe = mxwm_fehler(); mxap_melde( $uid, $ok . ' Mail(s) erneut gesendet' . ( $bad ? ', ' . $bad . ' konnten nicht gesendet werden.' : '.' ) . ( $fe ? ' Fehler: ' . implode( ' | ', array_slice( array_unique( $fe ), 0, 2 ) ) : '' ) ); }
	elseif ( 'alle' === $akt ) { $ok = 0; $fe = 0; foreach ( mxwm_kandidaten() as $u ) { if ( mxwm_senden( $u->ID ) ) { $ok++; } else { $fe++; } } $ff = mxwm_fehler(); mxap_melde( $uid, $ok . ' Willkommensmail(s) gesendet' . ( $fe ? ', ' . $fe . ' konnten nicht gesendet werden.' : '.' ) . ( $ff ? ' Fehler: ' . implode( ' | ', array_slice( array_unique( $ff ), 0, 2 ) ) : '' ) ); }
	wp_safe_redirect( $ziel ); exit;
}, 2 );
