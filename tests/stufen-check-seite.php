<?php
/**
 * Test-Bühne für den Stufen-Check und „Zwei Aspekte versöhnen“ (modules/155-stufen-check.php) und das Profil nach Stufen (106), ohne WordPress:
 *   php -S 127.0.0.1:8795 tests/stufen-check-seite.php
 * Seite: / (BaseCamp, Selbsterkenntnis), /?mp=1 (Mentor Portal, Aspektarbeit im Deep Dive), /?reset=1 leert die Testdaten. Alma antwortet aus einer festen Abfolge.
 * Die Daten liegen als kleine Datei im Temp-Ordner. Benutzt von tests/stufen-check-browser.js.
 */
error_reporting( E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 ); define( 'WEEK_IN_SECONDS', 604800 );
$GLOBALS['MXT_M'] = sys_get_temp_dir() . '/mxsc-test-meta.json';
if ( isset( $_GET['reset'] ) ) { @unlink( $GLOBALS['MXT_M'] ); }
$GLOBALS['MXT_D'] = is_file( $GLOBALS['MXT_M'] ) ? (array) json_decode( (string) file_get_contents( $GLOBALS['MXT_M'] ), true ) : array( 'mxbn_bild' => 1 );
$GLOBALS['MXT_A'] = array();
function mxt_sichern() { file_put_contents( $GLOBALS['MXT_M'], json_encode( $GLOBALS['MXT_D'], JSON_UNESCAPED_UNICODE ) ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_D'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_D'][ $k ] = $v; mxt_sichern(); return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['MXT_D'][ $k ] ); mxt_sichern(); return true; }
function add_action( $h, $f = null ) { $GLOBALS['MXT_A'][ $h ] = $f; } function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v = null ) { return $v; } function do_action() {}
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : (int) $t ); } function current_time( $f ) { return 'timestamp' === $f ? time() : gmdate( $f ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); } function wp_timezone_string() { return 'UTC'; }
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; } function current_user_can() { return true; } function user_can() { return true; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; }
function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); } function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_create_nonce() { return 'n'; } function check_ajax_referer() { return true; } function wp_verify_nonce() { return 1; } function admin_url( $p = '' ) { return '/?ajax=1'; } function home_url( $p = '' ) { return $p; } function mxco_url( $a = array() ) { return '/?' . http_build_query( $a ); }
function get_option( $k, $d = false ) { return $d; } function update_option() { return true; } function get_transient() { return false; } function set_transient() { return true; } function delete_transient() { return true; } function wp_doing_ajax() { return isset( $_GET['ajax'] ); }
function wp_nonce_field() { return ''; } function plugins_url( $p = '' ) { return '/' . $p; } function wp_get_current_user() { return (object) array( 'ID' => 1, 'display_name' => 'Test' ); } function get_userdata() { return wp_get_current_user(); }
function wp_send_json_success( $d = null ) { header( 'Content-Type: application/json' ); echo json_encode( array( 'success' => true, 'data' => $d ), JSON_UNESCAPED_UNICODE ); exit; }
function wp_send_json_error( $d = null ) { header( 'Content-Type: application/json' ); echo json_encode( array( 'success' => false, 'data' => $d ), JSON_UNESCAPED_UNICODE ); exit; }
if ( ! defined( 'MXC_DIR' ) ) { define( 'MXC_DIR', dirname( __DIR__ ) . '/' ); } function is_admin() { return false; } function mxco_is_page() { return true; }
require dirname( __DIR__ ) . '/modules/119-gefuehle.php'; require dirname( __DIR__ ) . '/modules/122-tippfeld.php';
require dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php'; require dirname( __DIR__ ) . '/modules/88-beobachter.php'; require dirname( __DIR__ ) . '/modules/108-logbuch-neu.php'; require dirname( __DIR__ ) . '/modules/106-beobachter-neu.php';
require dirname( __DIR__ ) . '/modules/155-stufen-check.php';
function mxdk_ok() { return true; }
if ( ! function_exists( "wp_kses" ) ) { function wp_kses( $s ) { return (string) $s; } }
// Alma zum Testen: Stufen-Check nach drei Antworten bestanden, die Versöhnung geht Phase für Phase bis zum Abschluss
function mxw_claude( $sys, $api, $max, $tag ) {
	$nu = 0; foreach ( $api as $m ) { if ( 'user' === $m['role'] ) { $nu++; } } $nu--; $f = is_array( $sys ) ? (string) $sys[0] : (string) $sys;
	if ( false !== strpos( $f, 'Stufen-Check' ) ) {
		if ( $nu < 3 ) { return array( true, json_encode( array( 'antwort' => 0 === $nu ? 'Schön, dass du da bist. Wir prüfen heute, ob du ihn wirklich als Beobachter bemerkst. Woran erkennst du ihn?' : 'Danke. Kannst du mir noch eine konkrete Situation nennen?', 'vorschlaege' => array( 'Ich spüre Enge im Bauch', 'Gestern beim Telefonat' ), 'phase' => 'pruefen', 'daten' => 1 === $nu ? array( 'zeigt' => 'Enge im Bauch, schnelles Reden' ) : array() ), JSON_UNESCAPED_UNICODE ) ); }
		return array( true, json_encode( array( 'antwort' => 'Deine Antworten zeigen es klar: Du bemerkst ihn. Die Stufe gilt als geprüft.', 'phase' => 'ergebnis', 'ergebnis' => 'bestanden', 'naechster' => 'Als Nächstes lernst du seine zwei Seiten kennen.' ), JSON_UNESCAPED_UNICODE ) );
	}
	$ph = array( 'ankommen', 'stimmen', 'stimmen', 'gegenueber', 'gemeinsam', 'vereinbarung', 'abschluss', 'abschluss' ); $p = $ph[ min( $nu, 7 ) ];
	$d = array( 1 => array( 'situation' => 'Sonntag am Schreibtisch' ), 3 => array( 'satz_a' => 'Ich muss fertig werden', 'satz_b' => 'Ich will spielen' ), 5 => array( 'vereinbarung' => 'Erst eine Stunde Arbeit, dann Spiel', 'satz' => 'Ich darf leisten und spielen' ) );
	return array( true, json_encode( array( 'antwort' => 'Alma, Schritt ' . ( $nu + 1 ) . ': ' . $p . '. Was merkst du?', 'vorschlaege' => array( 'Ich merke Spannung' ), 'phase' => $p, 'daten' => $d[ $nu ] ?? array(), 'bereit' => $nu >= 7 ), JSON_UNESCAPED_UNICODE ) );
}
if ( isset( $_GET['ajax'] ) ) { $a = (string) ( $_POST['action'] ?? '' ); if ( isset( $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ] ) ) { $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ](); } wp_send_json_error( 'unbekannt' ); }
if ( empty( $GLOBALS['MXT_D']['mxbo_e'] ) ) { $t = time(); update_user_meta( 1, 'mxbo_e', array( array( 'id' => 'e1', 'ts' => $t - 3600, 'k' => 'a', 'w' => mxbo_aspekte()[0], 't' => '', 'o' => '' ) ) ); }
$mp = ! empty( $_GET['mp'] );
$inhalt = $mp ? '<div class="mxb-dd-mod">' . mxsc_vers_html() . mxbn_html( array( 'slim' => 1, 'zu' => 1, 'mp' => 1, 'modus' => 'asp' ) ) . '</div>' : mxbn_html( array( 'slim' => 1 ) );
echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Stufen-Check</title><style>body{margin:0;padding:12px;background:' . ( $mp ? '#120c24' : '#f5f3fb' ) . ';font-family:system-ui,sans-serif}.seite{max-width:1180px;margin:0 auto}.mxb-alk{margin:0 0 14px;border-radius:18px;background:#efe8ff;border:1px solid #9a85f0;overflow:hidden}.mxb-alh{padding:12px 16px;background:#7459c0;color:#fff;font-size:1.05rem;font-weight:800}.mxb-alb{padding:14px 16px}.mxb-alb p{margin:0 0 12px;line-height:1.5;color:#241a52}</style>' . mxtp_html() . '</head><body><div class="seite">' . $inhalt . '</div></body></html>';
