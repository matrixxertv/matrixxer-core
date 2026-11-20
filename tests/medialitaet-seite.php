<?php
/**
 * Test-Bühne für Medialität (modules/117-medialitaet.php), ohne WordPress:
 *   php -S 127.0.0.1:8793 tests/medialitaet-seite.php
 * Seite: / (zeigt den Bereich), /?reset=1 leert die Testdaten, /?demo=1 legt Beispiel-Einträge an, /?tag=2026-11-22 stellt das Datum.
 * Die Daten liegen als kleine Datei im Temp-Ordner. Benutzt von tests/medialitaet-browser.js und tests/medialitaet-test.php.
 */
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['MXT_M'] = sys_get_temp_dir() . '/mxme-test-meta.json';
if ( isset( $_GET['reset'] ) ) { @unlink( $GLOBALS['MXT_M'] ); }
$GLOBALS['MXT_D'] = is_file( $GLOBALS['MXT_M'] ) ? (array) json_decode( (string) file_get_contents( $GLOBALS['MXT_M'] ), true ) : array();
if ( isset( $_GET['tag'] ) ) { $GLOBALS['MXT_D']['_jetzt'] = strtotime( preg_replace( '/[^0-9\-]/', '', (string) $_GET['tag'] ) . ' 10:00:00 UTC' ); }
function mxt_sichern() { file_put_contents( $GLOBALS['MXT_M'], json_encode( $GLOBALS['MXT_D'] ) ); }
function mxt_jetzt() { return (int) ( $GLOBALS['MXT_D']['_jetzt'] ?? gmmktime( 10, 0, 0, 11, 20, 2026 ) ); } // Freitag, 20. November 2026
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? mxt_jetzt() : $t ); }
function is_user_logged_in() { return true; } function current_user_can() { return true; } function get_current_user_id() { return 1; }
function add_action( $n, $cb ) { $GLOBALS['MXT_H'][ $n ] = $cb; } function add_filter( $n, $cb ) { $GLOBALS['MXT_F'][ $n ] = $cb; }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_D'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_D'][ $k ] = $v; mxt_sichern(); return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['MXT_D'][ $k ] ); mxt_sichern(); return true; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; }
function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); } function wp_create_nonce() { return 'n'; } function check_ajax_referer() { return true; }
function admin_url( $p = '' ) { return '/?ajax=1'; } function home_url( $p = '' ) { return $p; } function mxco_url( $a = array() ) { return '/?' . http_build_query( $a ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
class MxtStop extends Exception { public $payload; }
function wp_send_json_success( $d = null ) { $e = new MxtStop( 'ok' ); $e->payload = array( 'success' => true, 'data' => $d ); throw $e; }
function wp_send_json_error( $d = null ) { $e = new MxtStop( 'fehler' ); $e->payload = array( 'success' => false, 'data' => $d ); throw $e; }
$R = dirname( __DIR__ ); require "$R/modules/110-hover-schutz.php"; require "$R/modules/117-medialitaet.php";
if ( PHP_SAPI === 'cli' ) { return; } // tests/medialitaet-test.php lädt diese Datei nur für die Ersatz-Funktionen

if ( isset( $_GET['demo'] ) ) {
	$l = array(); $id = 1; $t = mxt_jetzt();
	$neu = function ( $tage, $b, $u, $r, $txt = '', $x = 0, $n = 0 ) use ( &$l, &$id, $t ) { $ts = $t - $tage * DAY_IN_SECONDS; $l[] = array( 'id' => $id++, 'ts' => $ts, 'd' => gmdate( 'Y-m-d', $ts ), 'b' => $b, 'u' => $u, 'r' => $r, 't' => $txt ) + ( $n ? array( 'x' => $x, 'n' => $n ) : array() ); };
	$neu( 40, 'auge', 0, 'j', 'Deutliches Kribbeln zwischen den Augenbrauen.' ); $neu( 38, 'auge', 1, 't' ); $neu( 30, 'auge', 2, 'j' ); $neu( 22, 'trance', 0, 'j', 'Körper wurde schnell schwer.' ); $neu( 20, 'trance', 1, 't' );
	$neu( 12, 'sehen', 5, '', '', 12, 20 ); $neu( 9, 'sehen', 5, '', 'Am Anfang sicher, dann zu viel nachgedacht.', 9, 20 ); $neu( 6, 'tele', 0, '', '', 4, 10 ); $neu( 4, 'kinese', 8, '', '', 7, 30 ); $neu( 2, 'fuehlen', 0, 'j' ); $neu( 1, 'aura', 0, 'n', 'Noch nichts gespürt, Hände waren kalt.' ); $neu( 0, 'auge', 3, 'j', 'Vibration bis in die Kopfmitte.' );
	update_user_meta( 1, 'mxme_e', $l );
}
if ( isset( $_GET['ajax'] ) ) { header( 'Content-Type: application/json' ); try { $GLOBALS['MXT_H']['wp_ajax_mxme'](); } catch ( MxtStop $e ) { echo json_encode( $e->payload ); } exit; }
if ( isset( $_GET['tag'] ) ) { mxt_sichern(); }
echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Medialität</title><body style="margin:0;padding:12px;background:#f5f3fb;font-family:system-ui,sans-serif">' . mxme_html() . '</body></html>';
