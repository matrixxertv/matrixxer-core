<?php
/** Prüfung für Reiter Übungen und Werkzeuge. Aufruf: php tests/dissoziation-uebungen-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'plugins_url' ) ) { function plugins_url( $p = '', $f = '' ) { return 'https://x.test/' . $p; } }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $s ) { return htmlspecialchars( (string) $s ); } }
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
define( 'MXC_FILE', __FILE__ );
function mxw_claude( $sys, $msgs, $max = 0, $z = '' ) { return array( true, 'ok' ); }
require __DIR__ . '/../modules/127-cognitus.php';
require __DIR__ . '/../modules/90f-academy-dissoziation.php';
require __DIR__ . '/../modules/130-dissoziation-kurs.php';
require __DIR__ . '/../modules/130c-dissoziation-uebungen.php';
require __DIR__ . '/../modules/140-lehrplan-ueberschriften.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
function ajax( $p ) { $_POST = $p; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxdu'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { return $e->payload; } } return null; }

$k = mxdu_katalog(); $ids = array(); foreach ( $k as $e ) { $ids[] = $e['id']; }
pruefe( count( $ids ) === count( array_unique( $ids ) ), 'Übungs-IDs sind eindeutig' );
foreach ( array( 'gegenstand', 'erdung', 'stopp', 'reinezeit', 'blinzeln', 'lichtpunkt', 'spazieren', 'einkaufen', 'cafe', 'mischpult', 'zaehler' ) as $i ) { pruefe( in_array( $i, $ids, true ), 'Katalog enthält ' . $i ); }
$g = mxdu_find( 'gegenstand' ); pruefe( $g && in_array( 5, $g['m'], true ) && in_array( 10, $g['m'], true ), 'Gegenstand fokussieren hat 5 und 10 Minuten' );
$h = mxdz_html();
pruefe( false !== strpos( $h, 'data-t="ue">Übungen' ), 'Reiter Übungen in der Leiste' );
pruefe( false !== strpos( $h, 'data-p="ue"' ), 'Panel Übungen vorhanden' );
pruefe( false !== strpos( $h, 'data-zur="1"' ), 'Zurückholen-Knopf vorhanden' );
$fehlt = 0; $anz = 0; foreach ( mxlp_daten()['dissoziation'] as $c ) { foreach ( array_merge( array( $c[0] ), $c[1] ) as $l ) { $anz++; if ( false === strpos( $h, esc_html( $l ) ) ) { $fehlt++; } } }
pruefe( 1 === substr_count( $h, 'Lehrplan kompakt' ) && $anz > 20 && 0 === $fehlt, 'Lehrplan kompakt: alle Kapitel und Lektionen (' . $fehlt . ' von ' . $anz . ' fehlen)' );
pruefe( false !== strpos( $h, 'data-t="weg">Lehrplan' ) && false === strpos( $h, 'data-p="lp"' ), 'Lehrplan-Reiter ohne Extra-Panel' );
pruefe( false === strpos( $h, 'bisherigen Übungsreihe' ), 'Kein Link zur bisherigen Übungsreihe' );
foreach ( mxdz_stufen() as $i => $x ) { pruefe( false !== strpos( $h, 'data-ue="' ) , 'Liste' ); break; }
pruefe( false !== strpos( mxdz_stufen()[8][2], 'Gegenstand' ), 'Stufe 8 nennt den Gegenstand' );
pruefe( false !== strpos( mxdz_stufen()[1][2], 'Autofahren' ), 'Stufe 1 nennt das Autofahren' );
// Werkzeuge
$r = ajax( array( 'act' => 'z', 'dur' => 180, 'n' => 12, 'g' => 40, 'd' => gmdate( 'Y-m-d' ) ) );
pruefe( $r && ! empty( $r['success'] ), 'Messung speichert' );
$r = ajax( array( 'act' => 'z', 'dur' => 180, 'n' => 12, 'g' => 999 ) ); pruefe( $r && empty( $r['success'] ), 'Lücke über Dauer wird abgelehnt' );
$r = ajax( array( 'act' => 'st', 'typ' => 'bild', 'zeit' => '180' ) ); pruefe( $r && ! empty( $r['success'] ), 'Startpunkt speichert' );
pruefe( mxdu_start() === 5, 'Startpunkt öffnet bis Stufe 5' );
pruefe( mxdz_offen( 5, mxdz_state() ), 'Stufe 5 offen' );
$r = ajax( array( 'act' => 'ang', 'v' => 8 ) ); pruefe( $r && ! empty( $r['success'] ), 'Angst-Regler speichert' );
$r = ajax( array( 'act' => 'ue', 'id' => 'gegenstand' ) ); pruefe( $r && ! empty( $r['success'] ), 'Übung eintragen' );
$r = ajax( array( 'act' => 'zei', 'id' => 'glocke', 'on' => 1 ) ); pruefe( $r && ! empty( $r['success'] ), 'Zeichen speichert' );
$r = ajax( array( 'act' => 'stp', 'k' => 'b' ) ); pruefe( $r && ! empty( $r['success'] ), 'Stichprobe speichert' );
$r = ajax( array( 'act' => 'az', 'tage' => 2 ) ); pruefe( $r && ! empty( $r['success'] ), 'Auszeit speichert' );
$r = ajax( array( 'act' => 'z', 'dur' => 600, 'n' => 0, 'g' => 600 ) ); $m4 = 0; foreach ( $r['data']['v']['leiter'] as $l ) { if ( 'm4' === $l['k'] ) { $m4 = $l['ok']; } }
pruefe( $m4 && false !== strpos( $h, '<option value="600">10 Minuten' ), 'Meilenstein 10 Minuten am Stück ist erreichbar' );
$mo = gmdate( 'Y-m-d', time() + 86400 ); $r = ajax( array( 'act' => 'stand', 'd' => $mo ) ); pruefe( $mo === $r['data']['v']['tag'], 'Stand rechnet mit dem Tag des Geräts' );
$r = ajax( array( 'act' => 'xyz' ) ); pruefe( $r && empty( $r['success'] ), 'Unbekannte Aktion wird abgelehnt' );
$st = mxdu_stand(); pruefe( false !== strpos( $st, 'Gedanken-Zähler' ) && false !== strpos( $st, 'Auszeit' ), 'Cognitus kennt den Stand' );
pruefe( false !== strpos( mxdz_system( '4', mxdz_state() ), 'Der Kurs hat 15 STUFEN' ) && 5 === preg_match_all( '/TIEFE [1-5]: /', mxdz_wissen() ), 'Cognitus kennt die neuen Wege' );
echo $zahl . ' Prüfungen, ' . count( $fehler ) . " Fehler\n"; foreach ( $fehler as $f ) { echo ' - ' . $f . "\n"; } exit( $fehler ? 1 : 0 );
