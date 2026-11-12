<?php
// Test für „Entdecken: Kostenlose Angebote“ (läuft ohne WordPress):  php tests/entdecken-test.php
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
define( 'ABSPATH', '/test/' );

$GLOBALS['opt'] = array( 'mxk_produkte' => array( 27811 => array( 501 ), 28749 => array( 502 ), 25799 => array( 503 ) ) );
$GLOBALS['hooks'] = array(); $GLOBALS['grants'] = array(); $GLOBALS['um'] = array(); $GLOBALS['uid'] = 7;
function add_action( $n, $f, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $n ][] = $f; }
function add_filter( $n, $f, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $n ][] = $f; }
function add_shortcode( $n, $f ) { $GLOBALS['hooks'][ 'sc_' . $n ] = $f; }
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opt'][ $k ] = $v; return true; }
function get_post_status( $id ) { return in_array( (int) $id, array( 501, 502, 503, 504, 600 ), true ) ? 'publish' : false; }
function get_post_type( $id ) { return array( 501 => 'mx_kurs', 502 => 'mx_bereich', 503 => 'mx_bereich', 504 => 'mx_kurs', 600 => 'mx_bereich' )[ (int) $id ] ?? false; }
function get_permalink( $id ) { return 'https://t.example/p/' . $id . '/'; }
function post_type_exists( $t ) { return true; }
function is_user_logged_in() { return (bool) $GLOBALS['uid']; }
function get_current_user_id() { return $GLOBALS['uid']; }
function get_user_meta( $u, $k, $s = true ) { return $GLOBALS['um'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['um'][ $u ][ $k ] = $v; }
function mxk_grant( $u, $k, $q = '' ) { $GLOBALS['grants'][] = array( $u, $k, $q ); return true; }
function mxk_ziel_url( $k, $u ) { return get_permalink( $k ); }
function mxmd_aktiv_id() { return 504; }
function mxmd_basis_url() { return 'https://t.example/mediathek/'; }
function mxco_url( $a = array() ) { return 'https://t.example/community/' . ( $a ? '?' . http_build_query( $a ) : '' ); }
function esc_url( $u ) { return $u; }
function esc_html( $s ) { return $s; }
function home_url( $p = '' ) { return 'https://t.example' . $p; }

require __DIR__ . '/../modules/103-entdecken.php';

$fehler = 0; $n = 0;
function pruefe( $ok, $text ) { global $fehler, $n; $n++; if ( ! $ok ) { $fehler++; echo "FEHLER: $text\n"; } }

// 1) Ziele werden aus „Produkte → Zugang“ gelesen
$a = mxfrei_angebote();
pruefe( 4 === count( $a ), 'vier Angebote' );
pruefe( array( 501, 502, 503, 504 ) === array_map( function ( $x ) { return $x[4]; }, $a ), 'Ziel-IDs Seminar, Light Reset, ChangeNow, Mediathek' );

// 2) Vergabe: Bereich „Entdecken“ + alle vier Ziele, einmal je ID, Quelle community
$GLOBALS['opt']['mxfrei_bereich'] = 600;
mxfrei_vergeben( 7 );
$ids = array_map( function ( $g ) { return $g[1]; }, $GLOBALS['grants'] );
sort( $ids );
pruefe( array( 501, 502, 503, 504, 600 ) === $ids, 'Zugang zu Bereich und vier Zielen: ' . implode( ',', $ids ) );
pruefe( 'community' === $GLOBALS['grants'][0][2], 'Quelle community' );
pruefe( (int) MXFREI_STAND === $GLOBALS['um'][7]['mxfrei_stand'], 'Stand wird beim Mitglied gemerkt' );

// 3) Anzeige: vier gleich aufgebaute Kacheln
$h = mxfrei_html( 7 );
pruefe( 4 === substr_count( $h, 'class="mxfrei-k"' ), 'vier Kacheln in der Anzeige' );
foreach ( array( 'Was ist die Matrix', 'Light Reset', 'ChangeNow', 'Mediathek' ) as $t ) { pruefe( false !== strpos( $h, $t ), "Kachel $t" ); }
pruefe( false !== strpos( $h, 'https://t.example/mediathek/' ), 'Mediathek verlinkt auf die Mediathek-Seite' );
pruefe( false !== strpos( $h, 'https://t.example/p/501/' ), 'Seminar verlinkt intern' );

// 4) Ohne Zuordnung: Ausweichadresse (alte Produktseite), nichts bricht
$GLOBALS['opt']['mxk_produkte'] = array();
$a2 = mxfrei_angebote();
pruefe( 0 === $a2[0][4] && false !== strpos( mxfrei_url( $a2[0], 7 ), '/courses/was-ist-die-matrix' ), 'Ausweichadresse beim Seminar' );
pruefe( 4 === substr_count( mxfrei_html( 7 ), 'class="mxfrei-k"' ), 'auch ohne Zuordnung vier Kacheln' );

// 5) Besucher ohne Anmeldung: nur der Hinweis mit Anmelde-Knopf, keine Kacheln
$GLOBALS['uid'] = 0;
$hv = mxfrei_html( 0 );
pruefe( 0 === substr_count( $hv, 'class="mxfrei-k"' ) && false !== strpos( $hv, 'community' ), 'Besucher sehen nur den Anmelde-Hinweis' );

// 6) Kachel und Ansicht sind eingehängt
$GLOBALS['uid'] = 7;
$t = null; foreach ( $GLOBALS['hooks']['mxco_tabs'] as $f ) { $t = $f( array( 'woche' => array( 'x', 'y' ) ) ); }
pruefe( isset( $t['entdecken'] ) && 'Entdecken' === $t['entdecken'][0], 'Kachel Entdecken in der Liste' );
$x = null; foreach ( $GLOBALS['hooks']['mxco_ansicht'] as $f ) { $x = $f( null, 'entdecken', 7 ); }
pruefe( is_string( $x ) && false !== strpos( $x, 'mxfrei-k' ), 'Ansicht entdecken zeigt die Kacheln' );
pruefe( null === $f( null, 'woche', 7 ), 'andere Ansichten bleiben unberührt' );

echo $fehler ? "FEHLER ($fehler von $n)\n" : "ALLES OK (Entdecken, $n Prüfungen)\n"; exit( $fehler ? 1 : 0 );
