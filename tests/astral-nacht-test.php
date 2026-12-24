<?php
// Astralreisen Nacht, Üben, Mein Weg: reine Rechen- und Textfunktionen (php tests/astral-nacht-test.php)
require __DIR__ . '/bootstrap.php';
$fehler = array(); $ok = function ( $b, $t ) use ( &$fehler ) { if ( ! $b ) { $fehler[] = $t; } };
if ( ! function_exists( 'add_action' ) ) { function add_action() {} }
if ( ! function_exists( 'plugin_dir_path' ) ) { function plugin_dir_path( $f ) { return dirname( __DIR__ ) . '/'; } }
if ( ! defined( 'MXC_FILE' ) ) { define( 'MXC_FILE', 'x' ); }
if ( ! function_exists( 'current_time' ) ) { function current_time( $f ) { return gmdate( $f, $GLOBALS['MXT_NOW'] ); } }
function mxas_p() { return $GLOBALS['T_P'] + array( 'done' => array(), 'log' => array(), 'rep' => array(), 'note' => array(), 'eigen' => array() ); }
function mxas_techniken() { return array( 'seil' => array( 'Seil', '' ), 'rollout' => array( 'Roll-out', '' ) ); }
function mxas_items() { return array( 'a12' => array( 'titel' => 'Wecker-Nacht' ), 'a22' => array( 'titel' => 'Probenacht' ), 'v3' => array( 'titel' => 'Atem-Wellen' ), 'a3' => array( 'titel' => 'Roll-out' ) ); }
require dirname( __DIR__ ) . '/modules/136-astral-nacht.php';
$GLOBALS['T_P'] = array();
$ok( 'item:a22' === mxan_diag()['schritte'][0][1], 'Ohne Daten: Probenacht' );
$ok( 'daten' === mxan_diag()['id'], 'Ohne Daten: Diagnose daten' );
$ev = function ( $s, $n = '' ) { static $i = 0; $i++; return array( 'd' => gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] - $i * 86400 ), 's' => $s, 'n' => $n, 'm' => '' ); };
$ok( 'tief' === mxan_diag( array( $ev( 0 ), $ev( 1 ), $ev( 0 ) ) )['id'], 'Stufe 0/1: tief' );
$ok( 'schwelle' === mxan_diag( array( $ev( 2 ), $ev( 1 ), $ev( 2 ) ) )['id'], 'Stufe 2: schwelle' );
$ok( 'vibration' === mxan_diag( array( $ev( 3 ), $ev( 1 ), $ev( 2 ) ) )['id'], 'Stufe 3: vibration' );
$ok( 'loesen' === mxan_diag( array( $ev( 5 ), $ev( 1 ), $ev( 2 ) ) )['id'], 'Stufe 5: loesen' );
$ok( 'halten' === mxan_diag( array( $ev( 6 ), $ev( 1 ), $ev( 2 ) ) )['id'], 'Stufe 6: halten' );
$ok( 'angst' === mxan_diag( array( $ev( 2, 'Angst vor Druck' ), $ev( 3, 'Panik' ), $ev( 1 ) ) )['id'], 'Angst erkannt' );
$ok( 'einschlafen' === mxan_diag( array( $ev( 1, 'eingeschlafen' ), $ev( 2, 'war zu müde' ), $ev( 1 ) ) )['id'], 'Einschlafen erkannt' );
$ok( 'koerper' === mxan_profil_typ( array( 1, 1, 1, 0, 2, 1 ) )['typ'], 'Profil Körper' );
$ok( 'klang' === mxan_profil_typ( array( 2, 2, 0, 2, 1, 2 ) )['typ'], 'Profil Klang' );
$ok( '2026-11-07' === mxan_plus( '2026-11-08', -1 ) && '2026-12-01' === mxan_plus( '2026-11-30', 1 ), 'Datum plus' );
$ok( 'a_schweben,a_austritt' === mxan_pr_aus_stufe( 6 ) && '' === mxan_pr_aus_stufe( 0 ), 'Stufe zu Protokoll' );
$w = mxan_skript_wellen( 5, 90, 'seil' ); $ok( count( $w ) >= 14 && 1 === $w[ count( $w ) - 2 ]['b'], 'Wellen-Treppe: Schritte und Rückkehr mit Glocke' );
$w3 = mxan_skript_wellen( 3, 60, 'seil' ); $ok( count( $w3 ) < count( $w ), 'Kurze Treppe kürzer' );
$ok( '2026-11-13' === mxan_gn_tag( '2026-11-08' ) || '2026-11-06' === mxan_gn_tag( '2026-11-08' ), 'Gemeinsame Nacht: Freitag' );
$ok( '2026-11-13' === mxan_gn_tag( '2026-11-10' ), 'Dienstag zeigt den kommenden Freitag' );
$fw = mxan_flux_woche( '2026-11-08' ); $ok( '2026-11-02' === $fw[0] && '2026-11-08' === $fw[1], 'FLUX-Woche Montag bis Sonntag' );
$GLOBALS['T_P'] = array( 'log' => array( 'a2' => array( gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] ) => array( 's' => 3, 'n' => '' ), gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] - 86400 ) => array( 's' => 1, 'n' => '' ) ) ) );
$se = mxan_serie( gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] ) ); $ok( 2 === $se['jetzt'] && $se['heute'], 'Serie zwei Tage' );
$ok( count( mxan_kurve() ) === 28, 'Kurve 28 Tage' );
$ok( ! empty( mxan_skript_wellen( 5, 90, 'seil' )[0]['a'] ), 'Lea-Audio wird zugeordnet' );
$ok( in_array( 'a12', mxan_kern(), true ), 'Kernpfad enthält Wecker-Nacht' );
// 1.1008.0
foreach ( array( 'Das hat mich beeindruckt' => 0, 'Ein schöner Eindruck' => 0, 'keine Angst mehr' => 0, 'ohne große Angst' => 0, 'Angst vor dem Fallen' => 1, 'Druck auf der Brust' => 1, 'ich habe mich erschrocken' => 1 ) as $n => $w ) { $ok( (bool) $w === mxan_notiz_zeichen( $n )['ang'], 'Angst-Erkennung: ' . $n ); }
$ok( ! mxan_notiz_zeichen( 'war gar nicht müde' )['ein'] && mxan_notiz_zeichen( 'bin eingeschlafen' )['ein'], 'Einschlafen-Erkennung' );
$ok( 0 === mxan_diag_ereignisse( array( array( 'd' => '2026-11-01', 's' => -1, 'n' => '', 'm' => '' ) ) )['n'], 'Übung ohne Stufe zählt nicht in den Schnitt' );
$GLOBALS['T_P'] = array( 'log' => array( 'a22' => array( '2026-11-01' => array( 's' => 3, 'n' => '', 'q' => 1 ) ) ), 'rep' => array( array( 't' => $GLOBALS['MXT_NOW'], 'stufe' => 3, 'text' => '', 'tag' => '2026-11-01' ) ) );
$ok( 1 === count( mxan_events() ), 'Morgen-Interview zählt nicht doppelt' );
$z = (array) require dirname( __DIR__ ) . '/data/astral-lehrtexte.php'; $q131 = file_get_contents( dirname( __DIR__ ) . '/modules/131-astral-luna.php' );
preg_match_all( "/'(\\w+)' => \\\$L\\(/", $q131, $mm ); $ok( count( $mm[1] ) >= 28 && ! array_diff( $mm[1], array_keys( $z ) ) && ! array_diff( array_keys( $z ), $mm[1] ), 'Jede Lektion hat ihren Lehrtext' );
foreach ( $z as $id => $x ) { $alles = $x['z'] . $x['k'] . implode( ' ', array_map( function ( $t ) { return $t[0] . ' ' . $t[1]; }, $x['t'] ) ); $ok( ! preg_match( '/Jonathan|Nicki|nicht belegt|Hypothese|Landkarte|Teilnehmer|ärztlich/u', $alles ), 'Lehrtext ohne Namen und Relativierung: ' . $id ); }
if ( $fehler ) { echo count( $fehler ), " FEHLER:\n- ", implode( "\n- ", $fehler ), "\n"; exit( 1 ); }
echo "ALLES OK (Astral Nacht)\n";
