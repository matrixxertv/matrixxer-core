<?php
// Käufe und Codes überstehen eine geänderte E-Mail-Adresse. Aufruf: php tests/codes-mailwechsel-test.php
error_reporting( E_ALL ); define( 'ABSPATH', '/x/' ); $f = array(); $n = 0;
set_error_handler( function ( $a, $t, $d, $l ) { global $f; $f[] = "PHP: $t ($d:$l)"; } );
function p( $ok, $t ) { global $f, $n; $n++; if ( ! $ok ) { $f[] = $t; } }
function add_action( $h, $c, $p = 10, $a = 1 ) { $GLOBALS['H'][ $h ][] = $c; } function add_shortcode() {}
function get_option( $k, $d = false ) { return $GLOBALS['O'][ $k ] ?? $d; } function update_option( $k, $v ) { $GLOBALS['O'][ $k ] = $v; }
function get_user_meta( $u, $k ) { return $GLOBALS['UM'][ $u ][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['UM'][ $u ][ $k ] = $v; }
function has_term( $s, $t, $p ) { return 'energie-essenzen' === $s; } function is_email( $m ) { return false !== strpos( $m, '@' ); } function sanitize_email( $m ) { return trim( $m ); }
function wp_unslash( $v ) { return $v; } function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); } function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $s ) ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return $s; }
function get_posts() { return array(); } function get_post( $p ) { return true; } function mxap_url() { return '#'; } function mxap_form_kopf() { return '<form>'; } function get_userdata( $i ) { return $GLOBALS['U'][ $i ] ?? false; }
function wp_get_current_user() { return get_userdata( 7 ); } function is_user_logged_in() { return true; }
function mxk_order_paid( $o ) { $GLOBALS['BEZ'][] = $o->id; } function mxk_t( $t ) { return $t; }
class DB { function prepare( $q, ...$a ) { return $a; } function get_var( $a ) { return in_array( $a[0] . '|' . $a[1], $GLOBALS['Z'] ?? array(), true ) ? 1 : null; } } $wpdb = new DB();
class It { function __construct( public $n ) {} function get_product_id() { return 5; } function get_name() { return $this->n; } }
class Ord { public $m = array(); public $nt = array(); function __construct( public $id, public $mail, public $kd, public $ware ) {}
	function get_id() { return $this->id; } function get_items() { return array( 1 => new It( $this->ware ) ); } function get_meta( $k ) { return $this->m[ $k ] ?? ''; } function update_meta_data( $k, $v ) { $this->m[ $k ] = $v; } function save() {}
	function add_order_note( $t ) { $this->nt[] = $t; } function get_billing_first_name() { return 'Mia'; } function get_billing_last_name() { return 'Muster'; } function get_billing_email() { return $this->mail; }
	function get_customer_id() { return $this->kd; } function set_customer_id( $i ) { $this->kd = $i; } function get_date_created() { return null; } }
function wc_get_orders( $a ) { return array_values( array_filter( $GLOBALS['ORD'], function ( $o ) use ( $a ) { if ( isset( $a['billing_email'] ) ) { return strtolower( $o->mail ) === strtolower( $a['billing_email'] ); } return is_int( $a['customer'] ) ? $o->kd === $a['customer'] : strtolower( $o->mail ) === strtolower( $a['customer'] ); } ) ); }
require __DIR__ . '/../modules/73-aktivierungscodes.php';
$u = function ( $i, $m ) { return (object) array( 'ID' => $i, 'user_email' => $m, 'first_name' => 'Mia', 'last_name' => 'Muster', 'display_name' => 'mia' . $i ); };
p( in_array( 'mxac_mail_geaendert', $GLOBALS['H']['profile_update'] ?? array(), true ), 'nicht an profile_update angeschlossen' );
// 1. Automatisch: alte Adresse war die der Anmeldung
$GLOBALS['U'] = array( 7 => $u( 7, 'Alt@test.de' ), 8 => $u( 8, 'acht@test.de' ) );
$GLOBALS['ORD'] = array( new Ord( 1, 'alt@test.de', 0, 'UltiMate' ), new Ord( 2, 'alt@test.de', 8, 'Harmonix' ), new Ord( 3, 'fremd@test.de', 0, 'VitaZen' ) );
$h = mxac_html( 'essenz' ); $code = $GLOBALS['ORD'][0]->m['_mxac_codes'][1]; p( false !== strpos( $h, $code ), 'Code anfangs nicht sichtbar' );
$vor = $GLOBALS['U'][7]; $GLOBALS['U'][7] = $u( 7, 'neu@test.de' ); p( false === strpos( mxac_html( 'essenz' ), $code ), 'Testaufbau: ohne Verbindung müsste der Code fehlen' );
p( 1 === mxac_mail_geaendert( 7, $vor ) && 7 === $GLOBALS['ORD'][0]->kd && 8 === $GLOBALS['ORD'][1]->kd && array( 1 ) === $GLOBALS['BEZ'], 'nach dem Wechsel falsch verbunden' );
p( false !== strpos( mxac_html( 'essenz' ), $code ), 'derselbe Code muss nach dem Wechsel wieder da sein' );
p( 0 === mxac_mail_geaendert( 7, $GLOBALS['U'][7] ), 'ohne Änderung darf nichts passieren' );
// 2. Schutz: fremde Adresse eintragen und wieder ändern bringt keine fremden Käufe
$vor = $u( 7, 'fremd@test.de' ); p( 0 === mxac_mail_geaendert( 7, $vor ) && 0 === $GLOBALS['ORD'][2]->kd, 'fremde Käufe wurden übernommen' );
$GLOBALS['Z'] = array( '7|order:3' ); p( 1 === mxac_mail_geaendert( 7, $vor ) && 7 === $GLOBALS['ORD'][2]->kd, 'eigener Kauf aus einer späteren Adresse fehlt' );
$GLOBALS['ORD'][] = new Ord( 9, 'best@test.de', 0, 'MindShift' ); update_user_meta( 7, '_mxmb_ok', 'best@test.de' ); p( 1 === mxac_mail_geaendert( 7, $u( 7, 'best@test.de' ) ), 'Käufe einer bestätigten Adresse müssen mitkommen' );
// 3. Admin: frühere E-Mail
$GLOBALS['ORD'] = array( new Ord( 4, 'frueher@test.de', 0, 'YouthBoost' ), new Ord( 5, 'frueher@test.de', 8, 'Harmonix' ), new Ord( 6, 'frueher@test.de', 0, 'OmniGuard' ) ); $_GET = array( 'altmail' => 'frueher@test.de' );
$h = mxac_admin_kunde( 7, 'x' ); p( 2 === substr_count( $h, 'name="best[' ) && false !== strpos( $h, 'Gehört zu einem anderen Konto' ) && false !== strpos( $h, 'YouthBoost' ), 'Liste der gefundenen Käufe falsch' );
$m = mxac_admin_speichern( 7, array( 'modus' => 'verbinden', 'altmail' => 'frueher@test.de', 'best' => array( 4 => 1, 5 => 1, 99 => 1 ) ) );
p( 0 === strpos( $m, '1 Kauf ist' ) && 7 === $GLOBALS['ORD'][0]->kd && 8 === $GLOBALS['ORD'][1]->kd && 0 === $GLOBALS['ORD'][2]->kd, 'falsch verbunden: ' . $m );
p( 0 === strpos( mxac_admin_speichern( 7, array( 'modus' => 'verbinden', 'altmail' => 'frueher@test.de' ) ), 'Es wurde nichts' ), 'ohne Auswahl' );
$_GET = array( 'altmail' => 'keiner@test.de' ); p( false !== strpos( mxac_admin_kunde( 7, 'x' ), 'Keine bezahlte Bestellung' ), 'leere Suche ohne Hinweis' );
echo $f ? "FEHLER:\n" . implode( "\n", $f ) . "\n" : "ALLES OK ($n Prüfungen)\n"; exit( $f ? 1 : 0 );
