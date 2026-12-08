<?php
/**
 * Feste Prüfung für das Anfälligkeits-Wetter (modules/135-anfaelligkeit.php), ohne WordPress: php tests/anfaelligkeit-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' );
require __DIR__ . '/../modules/135-anfaelligkeit.php';
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$heute = '2026-12-08'; $d = function ( $n ) use ( $heute ) { return mxaw_tag_plus( $heute, -$n ); };

// Zu wenig Daten: offen
$r = mxaw_auswerten( array(), array(), $heute ); pruefe( 'offen' === $r['stufe'] && array() === $r['studien'], 'ohne Daten: Wetter offen' );
// Schlechter Schlaf = mehr Trigger (an 4 Tagen schlecht: 2 Trigger, an 6 Tagen gut: 0 bis 1)
$w = array(); $t = array(); for ( $i = 1; $i <= 10; $i++ ) { $schlecht = $i <= 4; $w[ $d( $i ) ] = array( 'st' => 4, 'en' => 4, 'sl' => $schlecht ? 1 : 4 ); $t[ $d( $i ) ] = $schlecht ? 2 : ( $i % 3 === 0 ? 1 : 0 ); }
$r = mxaw_auswerten( $w, $t, $heute ); pruefe( 1 === count( $r['studien'] ) && 'sl' === $r['studien'][0]['k'] && 10 === $r['studien'][0]['n'], 'Zusammenhang Schlaf gefunden' ); pruefe( false !== strpos( $r['studien'][0]['text'], 'schlecht geschlafen' ) && false !== strpos( $r['studien'][0]['text'], '2 Trigger' ), 'Text nennt Schnitt mit Komma' );
pruefe( 'ruhig' === $r['stufe'], 'heute noch kein Schlafwert: ruhig' );
$w[ $heute ] = array( 'st' => 3, 'en' => 3, 'sl' => 2 ); $r = mxaw_auswerten( $w, $t, $heute ); pruefe( 'empfindlich' === $r['stufe'] && array( 'schlecht geschlafen' ) === $r['gruende'], 'heute schlecht geschlafen: empfindlich' );
// Zwei Einflüsse heute: hohe Anfälligkeit (Energie am Vortag niedrig und Zusammenhang mit Energie)
$w2 = array(); $t2 = array(); for ( $i = 1; $i <= 14; $i++ ) { $niedrig = 0 === $i % 3; $t2[ $d( $i ) ] = $niedrig ? 3 : 0; $w2[ $d( $i ) ]['sl'] = $niedrig ? 1 : 4; $w2[ $d( $i + 1 ) ]['en'] = $niedrig ? 1 : 4; }
$w2[ $d( 1 ) ]['en'] = 1; $w2[ $heute ] = array( 'sl' => 1 ); $r = mxaw_auswerten( $w2, $t2, $heute ); pruefe( 'hoch' === $r['stufe'] && 2 === count( $r['gruende'] ), 'zwei Einflüsse heute: hohe Anfälligkeit' );
// Kein Unterschied: keine Studie
$w3 = array(); $t3 = array(); for ( $i = 1; $i <= 10; $i++ ) { $w3[ $d( $i ) ] = array( 'st' => 4, 'en' => 4, 'sl' => $i % 2 ? 1 : 4 ); $t3[ $d( $i ) ] = 1; } $r = mxaw_auswerten( $w3, $t3, $heute ); pruefe( array() === $r['studien'] && 'offen' === $r['stufe'], 'gleich viele Trigger: kein Zusammenhang erfunden' );
// Zu wenige Vergleichstage
$w4 = array( $d( 1 ) => array( 'sl' => 1 ), $d( 2 ) => array( 'sl' => 1 ), $d( 3 ) => array( 'sl' => 4 ), $d( 4 ) => array( 'sl' => 4 ) ); $t4 = array( $d( 1 ) => 5, $d( 2 ) => 5 ); $r = mxaw_auswerten( $w4, $t4, $heute ); pruefe( array() === $r['studien'], 'unter drei Tage je Gruppe: keine Aussage' );
// Alte Tage (über 90) zählen nicht
$w5 = array(); $t5 = array(); for ( $i = 100; $i <= 112; $i++ ) { $w5[ $d( $i ) ] = array( 'sl' => $i % 2 ? 1 : 4 ); $t5[ $d( $i ) ] = $i % 2 ? 3 : 0; } $r = mxaw_auswerten( $w5, $t5, $heute ); pruefe( array() === $r['studien'], 'Tage älter als 90 zählen nicht' );
if ( $fehler ) { echo 'FEHLER (' . count( $fehler ) . ' von ' . $zahl . "):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); } echo "ALLES OK (Anfälligkeit, $zahl Prüfungen)\n";
