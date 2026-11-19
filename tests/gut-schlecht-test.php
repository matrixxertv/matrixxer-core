<?php
/**
 * Feste Prüfung für „Das tut dir gut“ und „Das zieht dich runter“ in Mein Fortschritt (mxfn_gut_schlecht, modules/116-fortschritt-neu.php).
 * Aufruf: php tests/gut-schlecht-test.php   (läuft ohne WordPress)
 * Prüft die Regeln seit 1.483.0: jede Zeile nennt ihren Bereich, mindestens 8 Tage mit und 8 ohne, Unterschied ab 0,4 Punkten,
 * Vergleich nur innerhalb der Tage, an denen der Bereich eingetragen ist, Fasten als eine Zeile je Liste, Wirkung am nächsten Tag.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
$f = array(); $z = 0; function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
define( 'ABSPATH', '/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['JETZT'] = gmmktime( 10, 0, 0, 11, 18, 2026 );
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; } function current_user_can( $c ) { return true; }
function add_action() {} function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v ) { return $v; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function wp_date( $fm, $t = null ) { return gmdate( $fm, null === $t ? $GLOBALS['JETZT'] : $t ); }
function get_user_meta( $u, $k, $s = false ) { return ''; }
function tag( $n ) { return gmdate( 'Y-m-d', $GLOBALS['JETZT'] - $n * 86400 ); }
function mxtg_heute() { return tag( 0 ); }
function mxtb_ern_gruppen( $z ) { $g = array(); foreach ( array( 'xp', 'xk', 'xu' ) as $k ) { if ( ! empty( $z[ $k ] ) ) { $g[ $k ] = (array) $z[ $k ]; } } return $g; }
// 40 Tage. Sport an geraden Tagen (Stimmung 4,5 statt 3). Essen an den Tagen 0 bis 29: ungesunde Kohlenhydrate an jedem dritten (Energie 2 statt 4).
// Fasten 16 Stunden an 10 Tagen (Energie +1), 12 Stunden an 10 Tagen, 14 Stunden nur an 5 Tagen (zu wenig). Trigger nur an 7 Tagen (zu wenig).
function mxtb_eintraege() {
	$o = array();
	for ( $i = 0; $i < 40; $i++ ) {
		$sport = 0 === $i % 2; $xu = $i < 30 && 0 === $i % 3; $fa = $i < 10 ? '16 Stunden' : ( $i < 20 ? '12 Stunden' : ( $i < 25 ? '14 Stunden' : '' ) );
		$fx = array( 'sp_m' => $sport ? array( array( 'a' => 'Laufen', 'm' => 30 ) ) : array() );
		if ( $i < 30 ) { $fx['ern_m'] = array( array( 'k' => 0, 'xp' => array( 'Ei' ), 'xu' => $xu ? array( 'Kuchen' ) : array(), 'xk' => array() ) ); }
		if ( '' !== $fa ) { $fx['ern_fasten'] = $fa; }
		$o[ tag( $i ) ] = array( 'st' => $sport ? 4.5 : 3, 'en' => ( $xu ? 2 : 4 ) + ( '16 Stunden' === $fa ? 1 : 0 ) - ( '12 Stunden' === $fa ? 1 : 0 ), 'f' => $fx, 'trig' => $i < 7 ? array( array( 'was' => 'x' ) ) : array() );
	}
	return $o;
}
require dirname( __DIR__ ) . '/modules/116-fortschritt-neu.php';
list( $gut, $schl ) = mxfn_gut_schlecht();
$find = function ( $l, $n ) { foreach ( $l as $x ) { if ( $x[0] === $n ) { return $x; } } return null; };
$s = $find( $gut, 'Sport' ); p( $s && abs( $s[1] - 1.5 ) < 0.01 && 'Stimmung' === $s[2] && 20 === $s[3], 'Sport: Stimmung +1,5 an 20 Tagen: ' . json_encode( $gut, JSON_UNESCAPED_UNICODE ) );
$u = $find( $schl, 'Ernährung: ungesunde Kohlenhydrate' ); p( $u && $u[1] < -1.5 && 10 === $u[3] && 0 === strpos( $u[2], 'Energie' ), 'Ungesunde Kohlenhydrate: Energie deutlich niedriger, 10 Tage, mit Bereich davor: ' . json_encode( $schl, JSON_UNESCAPED_UNICODE ) );
p( null !== $find( $gut, 'Fasten: 16 Stunden' ) && null !== $find( $schl, 'Fasten: 12 Stunden' ), 'Fasten: je eine Zeile, mit dem Wort Fasten davor' );
$fz = 0; foreach ( array_merge( $gut, $schl ) as $x ) { if ( 0 === strpos( $x[0], 'Fasten' ) ) { $fz++; } if ( false !== strpos( $x[0], '14 Stunden' ) ) { $fz = 99; } } p( 2 === $fz, '14 Stunden (nur 5 Tage) erscheint nicht' );
p( null === $find( $schl, 'Selbsterkenntnis: Tage mit Trigger' ), 'Trigger an nur 7 Tagen: kein Zusammenhang' );
foreach ( array_merge( $gut, $schl ) as $x ) { p( $x[3] >= 8 && abs( $x[1] ) >= 0.4, 'jede Zeile: mindestens 8 Tage und 0,4 Punkte: ' . $x[0] ); }
foreach ( $gut as $x ) { p( $x[1] > 0, 'gut ist positiv: ' . $x[0] ); } foreach ( $schl as $x ) { p( $x[1] < 0, 'runter ist negativ: ' . $x[0] ); }
list( $g2, $s2 ) = mxfn_gut_schlecht( 'essen' ); p( null === $find( $g2, 'Sport' ) && null !== $find( $s2, 'Ernährung: ungesunde Kohlenhydrate' ) && null !== $find( $g2, 'Fasten: 16 Stunden' ), 'Ernährung: nur Essen und Fasten' );
$h = mxfn_gs_html( $gut, $schl ); p( false !== strpos( $h, 'Stimmung +1,5 Punkte · an 20 Tagen' ), 'Darstellung mit Wirkung, Punkten und Tagen' );
if ( $f ) { echo 'FEHLER (' . count( $f ) . ' von ' . $z . "):\n - " . implode( "\n - ", $f ) . "\n"; exit( 1 ); }
echo 'ALLES OK (Das tut dir gut / Das zieht dich runter, ' . $z . " Prüfungen)\n";
