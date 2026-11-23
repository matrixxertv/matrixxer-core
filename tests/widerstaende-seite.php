<?php
/**
 * Test-Bühne für die Karte „Widerstände“ in der Selbsterkenntnis (modules/106-beobachter-neu.php), ohne WordPress:
 *   php -S 127.0.0.1:8796 tests/widerstaende-seite.php
 * Seite: / (zeigt die Selbsterkenntnis), /?reset=1 leert die Testdaten, /?demo=1 legt Beispiel-Widerstände an, /?start=120 stellt den Start-Aspekt 120 Minuten zurück.
 * Die Daten liegen als kleine Datei im Temp-Ordner. Benutzt von tests/widerstaende-browser.js.
 */
error_reporting( E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 ); define( 'WEEK_IN_SECONDS', 604800 );
$GLOBALS['MXT_M'] = sys_get_temp_dir() . '/mxws-test-meta.json';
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
require dirname( __DIR__ ) . '/modules/119-gefuehle.php'; require dirname( __DIR__ ) . '/modules/122-tippfeld.php'; // seit 1.538.0: Gefühl wird getippt
require dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php'; require dirname( __DIR__ ) . '/modules/88-beobachter.php'; require dirname( __DIR__ ) . '/modules/108-logbuch-neu.php'; require dirname( __DIR__ ) . '/modules/106-beobachter-neu.php';
if ( isset( $_GET['demo'] ) ) {
	$t = time(); $l = array();
	foreach ( array( array( 0, 'gefuehl', 'Traurig', 'nach dem Telefonat', 'ablenken', 'Der Optimist', 'Dass ich nicht genüge', '' ), array( 1, 'aufgabe', '', 'Steuerunterlagen', 'aufschieben', 'Der Müde', '', 'leichter' ), array( 2, 'gefuehl', 'Gereizt', '', 'ablenken', 'Der Wütende', 'Angst vor Verletzung', 'geloest' ), array( 5, 'mensch', '', 'Gespräch mit M.', 'rueckzug', 'Der Schüchterne', '', 'geloest' ), array( 40, 'gedanke', '', 'Ich schaffe das nie', 'zerdenken', 'Der Pessimist', '', 'fest' ) ) as $i => $q ) {
		$l[] = array( 'id' => substr( md5( 'd' . $i ), 0, 12 ), 'ts' => $t - $q[0] * 86400 - 60 * $i, 'g' => $q[1], 'gf' => $q[2], 'tx' => $q[3], 'aw' => $q[4], 'as' => $q[5], 'an' => $q[6], 'st' => $q[7], 'lt' => 'geloest' === $q[7] ? $t - $q[0] * 86400 : 0 );
	}
	update_user_meta( 1, 'mxbn_ws', $l );
}
if ( isset( $_GET['start'] ) ) { $j = get_user_meta( 1, 'mxbo_j', true ); if ( is_array( $j ) && ! empty( $j['ts'] ) ) { $j['ts'] = (int) $j['ts'] - 60 * (int) $_GET['start']; update_user_meta( 1, 'mxbo_j', $j ); } } // Start-Aspekt um so viele Minuten zurückstellen (für den Test zum Nachtragen)
if ( isset( $_GET['ajax'] ) ) { $a = (string) ( $_POST['action'] ?? '' ); if ( isset( $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ] ) ) { $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ](); } wp_send_json_error( 'unbekannt' ); }
echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Selbsterkenntnis</title><style>body{margin:0;padding:12px;background:#f5f3fb;font-family:system-ui,sans-serif}.seite{max-width:1180px;margin:0 auto}</style>' . mxtp_html() . '</head><body><div class="seite">' . mxbn_html( array( 'slim' => 1 ) ) . '</div></body></html>';
