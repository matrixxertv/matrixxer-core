<?php
/**
 * Prüft, dass „Meine Liste“ (Mein Tag) beim Speichern die Punkte der Zähler nicht ausschaltet.
 * Die Zähler-Punkte stehen seit 1.497.0 in Konto & Einstellungen, Kachel „Zähler“, und kommen im Formular nur noch als „ohne“ mit.
 * Aufruf: php tests/meintag-zaehler-test.php   Am Ende steht „ALLES OK“ oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
define( 'ABSPATH', __DIR__ . '/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'MINUTE_IN_SECONDS', 60 ); define( 'HOUR_IN_SECONDS', 3600 );
$GLOBALS['H'] = array(); $GLOBALS['M'] = array(); $GLOBALS['FQ'] = array(); $fehler = array(); $zahl = 0;
function p( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
class MtStop extends Exception {}
function add_action( $n = '', $cb = null ) { $GLOBALS['H'][ $n ] = $cb; } function add_filter() {} function add_shortcode() {}
function is_user_logged_in() { return true; } function get_current_user_id() { return $GLOBALS['UID'] ?? 1; } function check_admin_referer( $a ) { return true; } function wp_die( $m = '' ) { throw new MtStop( 'die' ); }
function wp_safe_redirect( $u ) { throw new MtStop( 'weiter' ); } function wp_get_referer() { return '/'; } function home_url( $p = '' ) { return 'https://example.test' . $p; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function wp_unslash( $s ) { return $s; } function current_time( $f ) { return gmdate( 'Y-m-d' === $f ? 'Y-m-d' : 'Y-m-d H:i:s' ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; } function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $k ] ); }
function esc_url( $s ) { return (string) $s; } function esc_url_raw( $s ) { return (string) $s; } function esc_html( $s ) { return (string) $s; } function esc_attr( $s ) { return (string) $s; } function admin_url( $p = '' ) { return '/wp-admin/' . $p; }
function wp_nonce_field() { return ''; } function add_query_arg() { return '/'; } function sanitize_text_field( $s ) { return (string) $s; }
// Mein Tag hat hier vier Punkte: Logbuch, Dankbar, Bewusst, Reality Check
function mxtg_schritte( $u ) { return array( array( 'Logbuch geführt', false, '/', 'Logbuch' ), array( 'Dankbar gewesen', false, '/', 'Dankbar' ), array( 'Bewusst geworden', false, '/', 'Bewusst' ), array( 'Reality Check gemacht', false, '/', 'Reality' ) ); }
require dirname( __DIR__ ) . '/modules/86-heute.php';
$sid = function ( $t ) { return 'tr_' . substr( md5( $t ), 0, 6 ); }; $lb = $sid( 'Logbuch geführt' ); $da = $sid( 'Dankbar gewesen' ); $be = $sid( 'Bewusst geworden' ); $rc = $sid( 'Reality Check gemacht' );
p( isset( $GLOBALS['H']['admin_post_mxht_einst'] ), 'die Aktion zum Speichern von „Meine Liste“ fehlt' );
$los = function ( $post ) { $_POST = $post; try { call_user_func( $GLOBALS['H']['admin_post_mxht_einst'] ); } catch ( MtStop $e ) {} catch ( Throwable $e ) { p( false, 'Speichern bricht ab: ' . $e->getMessage() ); } return (array) ( $GLOBALS['M']['mxht_sel']['s'] ?? array() ); };
// Vorher: Dankbar aus, Bewusst an, Reality Check nie gewählt (Standard an)
$GLOBALS['M']['mxht_sel'] = array( 's' => array( $da => 0, $be => 1 ), 'g' => array(), 'd' => array() );
$s = $los( array( 'an' => array( $lb ), 'ohne' => array( $da, $be, $rc ) ) );
p( 1 === ( $s[ $lb ] ?? null ) && 0 === ( $s[ $da ] ?? null ) && 1 === ( $s[ $be ] ?? null ) && 1 === ( $s[ $rc ] ?? null ), 'mit „ohne“ behalten die Zähler-Punkte ihre Wahl (Dankbar aus, Bewusst an, Reality Check Standard an): ' . json_encode( $s ) );
$s = $los( array( 'an' => array(), 'ohne' => array( $da, $be, $rc ) ) );
p( 0 === ( $s[ $lb ] ?? null ) && 1 === ( $s[ $be ] ?? null ) && 1 === ( $s[ $rc ] ?? null ), 'alles in der Liste ausschalten lässt die Zähler-Punkte stehen: ' . json_encode( $s ) );
// Ohne „ohne“ (altes Formular) gilt wie bisher: was nicht angehakt ist, ist aus
$s = $los( array( 'an' => array( $lb ) ) );
p( 1 === ( $s[ $lb ] ?? null ) && 0 === ( $s[ $be ] ?? null ) && 0 === ( $s[ $rc ] ?? null ), 'ohne „ohne“ bleibt das alte Verhalten: ' . json_encode( $s ) );
// Frage an FLUX: sobald sie in dieser Woche gestellt ist, steht der Punkt für den Rest der Woche nicht mehr in „Mein Tag“
p( mxht_weg( array( 'sid' => 'wb_flux', 'ok' => true ) ), 'gestellte Frage an FLUX verschwindet aus der Liste' );
p( ! mxht_weg( array( 'sid' => 'wb_flux', 'ok' => false ) ), 'offene Frage an FLUX bleibt in der Liste' );
p( ! mxht_weg( array( 'sid' => 'wb_lesen', 'ok' => true ) ), 'andere erledigte Punkte bleiben in der Liste' );
function mxcb_fq_woche() { return '2026-W47'; } function mxcb_fq_eigene( $u, $n = 30 ) { return $GLOBALS['FQ']; } function get_post_meta( $id, $k, $s = false ) { return 7 === (int) $id ? '2026-W47' : '2026-W46'; }
function mxco_url( $a = array() ) { return '/'; } function apply_filters( $n, $v ) { return $v; }
$GLOBALS['M']['mxht_sel'] = array( 's' => array( 'wb_flux' => 1 ), 'g' => array(), 'd' => array() );
$hat = function ( $l ) { foreach ( $l as $x ) { if ( 'wb_flux' === ( $x['sid'] ?? '' ) ) { return true; } } return false; };
try {
	$GLOBALS['UID'] = 2; $GLOBALS['FQ'] = array( (object) array( 'ID' => 7 ) ); // Frage aus dieser Woche
	p( $hat( mxht_items_roh( 2 ) ), 'in den Einstellungen bleibt der Punkt wählbar' );
	p( ! $hat( mxht_items( 2 ) ), 'nach der Frage dieser Woche fehlt der Punkt in „Mein Tag“' );
	$GLOBALS['UID'] = 3; $GLOBALS['FQ'] = array( (object) array( 'ID' => 5 ) ); // nur eine Frage aus der Vorwoche
	p( $hat( mxht_items( 3 ) ), 'mit einer Frage nur aus der Vorwoche steht der Punkt wieder in „Mein Tag“' );
} catch ( Throwable $e ) { p( false, 'Mein Tag bricht ab: ' . $e->getMessage() ); }
if ( $fehler ) { echo 'FEHLER (' . count( $fehler ) . ' von ' . $zahl . "):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Mein Tag und Zähler, $zahl Prüfungen)\n";
