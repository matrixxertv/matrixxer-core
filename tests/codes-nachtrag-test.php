<?php
// php tests/codes-nachtrag-test.php – Aktivierungscodes nachtragen, ausblenden, Anzeige im Konto
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); define( 'ABSPATH', '/' ); $fehler = 0;
set_error_handler( function ( $n, $t, $f, $l ) { global $fehler; $fehler++; echo "PHP: $t ($f:$l)\n"; } );
function pruef( $t, $ok ) { global $fehler; echo ( $ok ? 'ok   ' : 'FEHLER ' ) . $t . "\n"; if ( ! $ok ) { $fehler++; } }
$GLOBALS['O'] = array( 'mxk_produkte' => array( 20793 => array( 38656 ), 21912 => array( 38656 ) ) ); $GLOBALS['UM'] = array(); $GLOBALS['G'] = array();
function add_action() {} function add_shortcode() {}
function get_option( $k, $d = false ) { return $GLOBALS['O'][ $k ] ?? $d; } function update_option( $k, $v ) { $GLOBALS['O'][ $k ] = $v; }
function get_user_meta( $u, $k ) { return $GLOBALS['UM'][ $u ][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['UM'][ $u ][ $k ] = wp_unslash( $v ); }
function wp_slash( $v ) { return is_array( $v ) ? array_map( 'wp_slash', $v ) : ( is_string( $v ) ? addslashes( $v ) : $v ); } function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v ); }
$GLOBALS['T'] = array( 16099 => 'VitaZen: Vitalität', 21912 => 'NutriShot: Boost', 21521 => 'Deine Individuelle Essenz', 28729 => 'Instant Release – x', 99 => 'Kurs' );
function has_term( $s, $t, $p ) { return 'flux-transmissionen' === $s ? 28729 === $p : in_array( $p, array( 16099, 21912, 21521 ), true ); }
function get_the_title( $p ) { return $GLOBALS['T'][ $p ] ?? ''; } function get_post( $p ) { if ( ! $p ) { return (object) array( 'ID' => 1 ); } /* wie WordPress: 0 = aktuelle Seite */ return isset( $GLOBALS['T'][ $p ] ) ? (object) array( 'ID' => $p ) : null; }
function get_posts( $a ) { $o = array(); foreach ( $GLOBALS['T'] as $i => $t ) { if ( has_term( $a['tax_query'][0]['terms'], '', $i ) ) { $o[] = (object) array( 'ID' => $i, 'post_title' => $t ); } } return $o; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); } function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); } function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $s ) ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return $s; } function wp_date( $f, $t ) { return date( $f, $t ); }
class It { function __construct( public $p, public $n ) {} function get_product_id() { return $this->p; } function get_name() { return $this->n; } }
class Ord { public $m = array(); public $nt = array(); function __construct( public $id, public $i ) {} function get_id() { return $this->id; } function get_items() { return $this->i; } function get_meta( $k ) { return $this->m[ $k ] ?? ''; } function update_meta_data( $k, $v ) { $this->m[ $k ] = $v; } function save() {} function add_order_note( $t ) { $this->nt[] = $t; } function get_billing_first_name() { return 'Anna'; } function get_billing_last_name() { return 'Test'; } }
$GLOBALS['ORD'] = array( new Ord( 10, array( 5 => new It( 21912, 'NutriShot: Boost - Einmalkauf' ) ) ), new Ord( 9, array( 4 => new It( 0, 'Essenzen-Paket: VitaZen & Digestix' ) ) ) );
function wc_get_orders() { return $GLOBALS['ORD']; }
function get_userdata( $i ) { return 7 === $i ? (object) array( 'ID' => 7, 'user_email' => 'a@b.de', 'first_name' => 'Anna', 'last_name' => 'Test', 'display_name' => 'anna' ) : false; }
function wp_get_current_user() { return get_userdata( 7 ); } function is_user_logged_in() { return true; }
function mxap_url( $a = array() ) { return '#'; } function mxk_grant( $u, $k, $q ) { $GLOBALS['G'][] = "$u:$k:$q"; } function mxap_form_kopf( $a, $i, $n ) { return '<form>'; }
$src = file_get_contents( __DIR__ . '/../modules/37-kursbereich.php' );
foreach ( array( 'mxk_kurse_fuer_produkt', 'mxk_kurzname', 'mxk_gekauft_je_bereich' ) as $f ) { preg_match( '/^function ' . $f . '\(.*?^}/ms', $src, $x ); eval( $x[0] ); }
require __DIR__ . '/../modules/73-aktivierungscodes.php';

pruef( 'vorher nur NutriShot', str_contains( mxac_html( 'essenz' ), 'NutriShot' ) && ! str_contains( mxac_html( 'essenz' ), 'VitaZen' ) );
$k = mxac_admin_kunde( 7, 'x' ); pruef( 'altes Paket wird gemeldet, Entwurf wählbar', str_contains( $k, 'Essenzen-Paket: VitaZen &amp; Digestix (#9)' ) && str_contains( $k, 'name="p[21521]"' ) && ! str_contains( $k, 'name="p[99]"' ) );
$t = mxac_admin_speichern( 7, array( 'modus' => 'neu', 'p' => array( 16099 => 1, 21521 => 1, 21912 => 1, 99 => 1 ), 'namen' => "EgoBliss\n\nL'Eau \"x\"\\y\nvitazen", 'notiz' => 'Paket' ) );
pruef( 'Meldung nennt neu und vorhanden', str_contains( $t, "VitaZen: Vitalität, Deine Individuelle Essenz, EgoBliss, L'Eau" ) && str_contains( $t, 'schon einen Code: NutriShot: Boost, vitazen' ) );
$m = mxac_nachtrag( 7 ); pruef( 'vier Codes, alle verschieden, Muster stimmt', 4 === count( $m ) && 4 === count( array_unique( array_column( $m, 'code' ) ) ) && ! array_filter( $m, function ( $z ) { return ! preg_match( '/^(?=.*(\d)\1\1)[A-Z0-9]{3}-[A-Z0-9]{3}-[A-Z0-9]{3}$/', $z['code'] ); } ) );
pruef( 'Sonderzeichen bleiben', in_array( "L'Eau \"x\"\\y", array_column( $m, 'name' ), true ) );
pruef( 'Zugang zum Essenzen-Bereich', array( '7:38656:nachtrag' ) === array_values( array_unique( $GLOBALS['G'] ) ) );
$h = mxac_html( 'essenz' ); pruef( 'Konto zeigt Name und Code', str_contains( $h, 'EgoBliss Anna Test ' ) && str_contains( $h, 'VitaZen: Vitalität Anna Test ' ) && str_contains( $h, 'NutriShot' ) );
pruef( 'nicht unter Transmissionen', ! str_contains( mxac_html( 'transmission' ), 'EgoBliss' ) );
pruef( 'zweiter Aufruf legt nichts doppelt an', str_starts_with( mxac_admin_speichern( 7, array( 'modus' => 'neu', 'namen' => 'EgoBliss' ) ), 'Es wurde nichts' ) && 4 === count( mxac_nachtrag( 7 ) ) );
pruef( 'leer: Hinweis', str_starts_with( mxac_admin_speichern( 7, array( 'modus' => 'neu' ) ), 'Bitte' ) );
$alt = $GLOBALS['ORD'][0]->m['_mxac_codes']; mxac_admin_speichern( 7, array( 'modus' => 'aus', 'o' => 10, 'i' => 5 ) );
pruef( 'NutriShot ausgeblendet', ! str_contains( mxac_html( 'essenz' ), 'NutriShot' ) && str_contains( mxac_admin_kunde( 7, 'x' ), 'Wieder anzeigen' ) );
pruef( 'Meine Zugänge: Namen passen', array( 'VitaZen', 'Deine Individuelle Essenz', 'EgoBliss', "L'Eau \"x\"\\y" ) === ( mxk_gekauft_je_bereich( 7 )[38656] ?? 0 ) );
mxac_admin_speichern( 7, array( 'modus' => 'an', 'o' => 10, 'i' => 5 ) ); pruef( 'wieder da, gleicher Code', str_contains( mxac_html( 'essenz' ), $alt[5] ) );
pruef( 'fremde Bestellung geht nicht', 'Der Code wurde nicht gefunden.' === mxac_admin_speichern( 7, array( 'modus' => 'aus', 'o' => 11, 'i' => 5 ) ) );
mxac_admin_speichern( 7, array( 'modus' => 'weg', 'k' => array_key_first( mxac_nachtrag( 7 ) ) ) ); pruef( 'entfernt', 3 === count( mxac_nachtrag( 7 ) ) && ! str_contains( mxac_html( 'essenz' ), 'VitaZen' ) );
exit( $fehler ? 1 : 0 );
