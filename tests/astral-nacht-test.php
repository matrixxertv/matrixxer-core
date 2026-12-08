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
if ( $fehler ) { echo count( $fehler ), " FEHLER:\n- ", implode( "\n- ", $fehler ), "\n"; exit( 1 ); }
echo "ALLES OK (Astral Nacht)\n";
