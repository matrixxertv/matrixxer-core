<?php
/** Test Grundkurs in Wandel mit Alma: php tests/alma-grundkurs-test.php */
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $s ) { return (string) $s; } }
if ( ! function_exists( 'mxtf_url' ) ) { function mxtf_url( $q = array() ) { return '/alma/?' . http_build_query( $q ); } }
if ( ! function_exists( 'mxtf_name' ) ) { function mxtf_name() { return 'Alma'; } }
require dirname( __DIR__ ) . '/modules/141-alma-grundkurs.php';
$f = 0; $t = function ( $ok, $n ) use ( &$f ) { if ( ! $ok ) { $f++; echo "FEHLER: $n\n"; } };
$d = mxagk_daten();
foreach ( mxagk_reihenfolge() as $k ) { $t( isset( $d[ $k ] ), "Seite $k fehlt" ); }
foreach ( mxagk_teil1() as $k ) { $t( 4 === count( $d[ $k ]['ex'] ) && 6 === count( $d[ $k ]['pr'] ), "Modul $k: 4 Übungen, 6 Prompts" ); }
$t( 10 === count( $d['werkzeuge']['tools'] ), '10 Werkzeuge' );
$o = mxagk_html(); $t( 10 === substr_count( $o, 'class="agk-k"' ), 'Übersicht: 10 Kacheln' );
foreach ( array_merge( mxagk_reihenfolge(), array( 'teil1' ) ) as $k ) { $h = mxagk_html( $k ); $t( strlen( $h ) > 400 && false === stripos( $h, 'ärztlich' ), "Render $k" ); }
$t( false !== strpos( mxagk_menu_html(), 'gk=m8' ), 'Menü enthält Modul 8' );
foreach ( array( 'm1','m2','m3','m4','m5','m6','m7','m8','werkzeuge','modul9','sonder','aspekte','beobachter','theorie' ) as $k ) { $t( ! empty( $d[ $k ]['tx'] ), "Theorie $k" ); }
foreach ( mxagk_teil1() as $k ) { $t( ! empty( $d[ $k ]['kern'] ) && false !== strpos( mxagk_html( $k ), 'Kernaussage' ), "Kernaussage $k" ); }
echo $f ? "$f Fehler\n" : "Alle Tests bestanden\n";
exit( $f ? 1 : 0 );
