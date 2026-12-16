<?php
/**
 * Test-Grundlage für Ruhepol (läuft ohne WordPress, nur auf der Kommandozeile):
 *   php tests/ruhepol-test.php
 * Hier stehen kleine Ersatz-Funktionen, damit der Ruhepol-Code ohne WordPress laufen kann.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
date_default_timezone_set( 'UTC' );

define( 'ABSPATH', '/test/' );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MINUTE_IN_SECONDS', 60 );

// Festes "Jetzt": Sonntag, 8. November 2026, 10:00 Uhr
$GLOBALS['MXT_NOW'] = gmmktime( 10, 0, 0, 11, 8, 2026 );
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? $GLOBALS['MXT_NOW'] : $t ); }

// Benutzer, Rechte, Adressen
function is_user_logged_in() { return true; }
function current_user_can( $c ) { return $GLOBALS['MXT_ADMIN'] ?? true; }
function get_current_user_id() { return 1; }
function mxco_url( $a = array() ) { return '/app/?' . http_build_query( $a ); }
function admin_url( $p = '' ) { return '/wp-admin/' . $p; }
function wp_create_nonce( $a ) { return 'nonce'; }
function check_ajax_referer( $a = '' ) { return true; }

// Texte säubern
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; }

// Speicher: Nutzerdaten und Optionen im Arbeitsspeicher
$GLOBALS['MXT_META'] = array();
$GLOBALS['MXT_OPT'] = array();
function get_user_meta( $u, $k = '', $single = false ) { if ( '' === $k ) { $o = array(); foreach ( (array) ( $GLOBALS['MXT_META'][ $u ] ?? array() ) as $a => $b ) { $o[ $a ] = array( $b ); } return $o; } return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
if ( ! function_exists( 'maybe_unserialize' ) ) { function maybe_unserialize( $v ) { return $v; } }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['MXT_META'][ $u ][ $k ] ); return true; }
function add_option( $k, $v = '', $d = '', $a = 'yes' ) { if ( isset( $GLOBALS['MXT_OPT'][ $k ] ) ) { return false; } $GLOBALS['MXT_OPT'][ $k ] = $v; return true; }
function get_option( $k, $def = false ) { return $GLOBALS['MXT_OPT'][ $k ] ?? $def; }
function delete_option( $k ) { unset( $GLOBALS['MXT_OPT'][ $k ] ); return true; }

// Haken (Hooks) einsammeln, damit Tests die Aktionen aufrufen können
$GLOBALS['MXT_HOOKS'] = array();
function add_action( $n, $cb, $p = 10, $a = 1 ) { $GLOBALS['MXT_HOOKS'][ $n ][] = $cb; }
function add_shortcode( $n, $cb ) { $GLOBALS["MXT_SC"][ $n ] = $cb; }
if ( ! class_exists( "WP_Error" ) ) { class WP_Error { public $m; function __construct( $c = "", $m = "" ) { $this->m = $m; } function get_error_message() { return $this->m; } } }
if ( ! function_exists( "is_wp_error" ) ) { function is_wp_error( $x ) { return $x instanceof WP_Error; } }
if ( ! function_exists( "get_transient" ) ) { function get_transient( $k ) { return $GLOBALS["MXT_TR"][ $k ] ?? false; } function set_transient( $k, $v, $t = 0 ) { $GLOBALS["MXT_TR"][ $k ] = $v; return true; } }
function add_filter( $n, $cb, $p = 10, $a = 1 ) { $GLOBALS['MXT_HOOKS'][ $n ][] = $cb; }

// Antworten an den Browser: wir fangen sie ab
class MxtStop extends Exception { public $payload; }
function wp_send_json_success( $d = null ) { $e = new MxtStop( 'ok' ); $e->payload = array( 'success' => true, 'data' => $d ); throw $e; }
function wp_send_json_error( $d = null ) { $e = new MxtStop( 'fehler' ); $e->payload = array( 'success' => false, 'data' => $d ); throw $e; }

// Atem-Modul (nur die Namen, die Ruhepol braucht)
function mxat_prog() {
	$o = array();
	foreach ( array( 's46', 's483', 'box', 'herz', 'summen', 'e478', 'wechsel', 'zwerch', 'aktiv', 'bolt', 's48', 'stufen', 'stufen2', 'stufen3', 'co2', 'resi', 'sofort' ) as $k ) { $o[ $k ] = array( 'Atem ' . $k ); }
	return $o;
}
function mxat_stufen_empf( $u ) { return 'stufen'; }
function mxat_plan( $u ) { $p = get_user_meta( $u, 'mxat_plan', true ); return is_array( $p ) ? $p : array(); }
function mxat_detail_plan( $u, $w ) { return array(); }

// Ruhepol-Dateien laden
$mxt_basis = dirname( __DIR__ );
require_once $mxt_basis . '/data/stress-bibliothek.php';
require_once $mxt_basis . '/data/stress-bereiche.php';
require_once $mxt_basis . '/data/stress-nerven.php';
require_once $mxt_basis . '/data/stress-koerper.php';
require_once $mxt_basis . '/modules/100-stress.php';

/** Eine Aktion so aufrufen, wie der Browser es tut. Gibt die Antwort als Liste zurück. */
function mxt_call( $do, $post = array() ) {
	$_POST = array_merge( array( 'do' => $do ), $post );
	foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxst'] as $cb ) {
		try { $cb(); } catch ( MxtStop $e ) { $GLOBALS['MXT_OPT'] = array(); return $e->payload; }
	}
	return array( 'success' => false, 'data' => 'keine Antwort' );
}
/** Antworten des Fragebogens als Formularwerte, so wie der Browser sie sendet. */
function mxt_post_aus_antworten( $f ) {
	$post = array( 'bereiche' => $f['bereiche'], 'p' => array( 2, 2, 2, 2, 2 ) );
	foreach ( $f as $k => $v ) { if ( 'bereiche' !== $k ) { $post[ $k ] = $v; } }
	foreach ( $f['bereiche'] as $b ) { $post[ 'r_' . $b ] = $f[ 'r_' . $b ] ?? 5; }
	return $post;
}
