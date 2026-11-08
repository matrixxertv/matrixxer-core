<?php
/** Prüfung des 52-Wochen-Vorschubs. Aufruf: php tests/woche-test.php (ohne WordPress) */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); define( 'ABSPATH', '/t/' ); define( 'DAY_IN_SECONDS', 86400 );
$G = array( 'meta' => array(), 'schr' => 0 ); $JETZT = 1800000000;
function apply_filters( $n, $v ) { return $v; }
function mxco_weeks() { return array_fill( 1, 52, 'x' ); }
function get_user_meta( $u, $k, $s = true ) { global $G; return $G['meta'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { global $G; $G['schr']++; $G['meta'][ $u ][ $k ] = $v; }
$src = file_get_contents( __DIR__ . '/../modules/39-community.php' );
preg_match( '/function mxco_min_sek.*?function mxco_vorschlag\(.*?\n/s', $src, $m ); eval( str_replace( 'time()', '$GLOBALS["JETZT"]', preg_replace( '/^<\?php/', '', $m[0] ) ) );
$GLOBALS['JETZT'] = $JETZT; $f = 0;
function ok( $b, $n ) { global $f; if ( ! $b ) { $f++; echo "FEHLER: $n\n"; } else { echo "ok: $n\n"; } }
$T = DAY_IN_SECONDS;
// Person hat vor 20 Tagen Woche 4 begonnen und pausiert
$G['meta'][1]['mxco_stand'] = array( $JETZT - 41 * $T, $JETZT - 34 * $T, $JETZT - 27 * $T, $JETZT - 20 * $T );
$s = mxco_stand( 1 );
ok( count( $s ) === 4 && 0 === $G['schr'], 'Ansehen springt nicht weiter und schreibt nichts' );
ok( mxco_vorschlag( $s, 1 ), 'Vorschlag ist fällig (Frist vorbei)' );
$G['meta'][1]['mxco_bleib'] = $JETZT + 7 * $T;
ok( ! mxco_vorschlag( $s, 1 ), 'Nach "Ich bleibe" kein Vorschlag mehr' );
ok( mxco_vorschlag_ab( $s, 1 ) === $JETZT + 7 * $T, 'Neuer Vorschlag erst nach 7 Tagen' );
$GLOBALS['JETZT'] = $JETZT + 8 * $T;
ok( mxco_vorschlag( $s, 1 ), 'Danach wieder ein Vorschlag' );
$GLOBALS['JETZT'] = $JETZT;
$G['meta'][2]['mxco_stand'] = array( $JETZT - 2 * $T );
ok( ! mxco_vorschlag( mxco_stand( 2 ), 2 ) && mxco_vorschlag_ab( mxco_stand( 2 ), 2 ) === $JETZT + 5 * $T, 'Zu früh: noch kein Vorschlag, Datum stimmt' );
$G['meta'][3]['mxco_stand'] = array_fill( 0, 52, $JETZT - 99 * $T );
ok( ! mxco_vorschlag( mxco_stand( 3 ), 3 ) && 0 === mxco_vorschlag_ab( mxco_stand( 3 ), 3 ), 'Woche 52: kein Vorschlag' );
ok( ! mxco_vorschlag( array(), 4 ), 'Nicht gestartet: kein Vorschlag' );
ok( false === strpos( $src, 'while ( count( $s ) < $max' ), 'Automatik-Schleife ist weg' );
exit( $f ? 1 : 0 );
