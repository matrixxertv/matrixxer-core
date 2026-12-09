<?php
/**
 * Feste Prüfung für die Mondphase im Logbuch (Zyklus). Aufruf: php tests/mond-test.php
 * Vergleicht die Berechnung mit bekannten Neu- und Vollmond-Zeiten (UTC) und prüft die Anzeige je Kalendertag.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$src = file_get_contents( dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php' );
if ( ! preg_match( '~function mxtb_mond_zeit\(.*?\n}\n.*?function mxtb_mond_info\(.*?\n}\n~s', $src, $m ) ) { echo "Mond-Funktionen nicht gefunden\n"; exit( 1 ); }
eval( $m[0] );
$f = array();
$soll = array( 0 => array( '2026-01-18 19:52', '2026-06-15 02:54', '2026-09-11 03:27', '2026-11-09 07:02', '2026-12-09 00:52', '2000-01-06 18:14' ), 2 => array( '2026-01-03 10:03', '2026-06-29 23:57', '2026-10-26 04:12', '2026-11-24 14:53', '2026-12-24 01:28' ) );
foreach ( $soll as $ph => $l ) {
	foreach ( $l as $t ) {
		$ts = strtotime( $t . ' UTC' ); $k = round( ( $ts - 947182440 ) / 86400 / 29.530588861 - $ph / 4 ) + $ph / 4;
		if ( abs( mxtb_mond_zeit( $k ) - $ts ) > 180 ) { $f[] = "Zeitpunkt $t weicht mehr als 3 Minuten ab"; }
	}
}
$vn = new DateTimeZone( 'Asia/Ho_Chi_Minh' ); $utc = new DateTimeZone( 'UTC' );
$erw = array( '2026-11-08' => array( 'Abnehmende Sichel', 1, 16 ), '2026-11-09' => array( 'Neumond', 0, 15 ), '2026-11-10' => array( 'Zunehmende Sichel', 29, 14 ), '2026-11-17' => array( 'Erstes Viertel', 22, 7 ), '2026-11-23' => array( 'Zunehmender Mond', 16, 1 ), '2026-11-24' => array( 'Vollmond', 15, 0 ), '2026-11-25' => array( 'Abnehmender Mond', 14, 29 ) );
foreach ( $erw as $tag => $e ) {
	$i = mxtb_mond_info( $tag, $vn );
	if ( ! $i || $i['name'] !== $e[0] || $i['neu'] !== $e[1] || $i['voll'] !== $e[2] ) { $f[] = "$tag: erwartet $e[0], Neu in $e[1], Voll in $e[2], bekommen " . ( $i ? "{$i['name']}, {$i['neu']}, {$i['voll']}" : 'nichts' ); }
}
$i = mxtb_mond_info( '2026-11-09', $vn ); if ( 1 !== $i['alter'] || $i['hell'] > 1 ) { $f[] = 'Neumond-Tag ist nicht Mondtag 1 mit 0 %'; }
$i = mxtb_mond_info( '2026-11-24', $vn ); if ( 16 !== $i['alter'] || 100 !== $i['hell'] ) { $f[] = 'Vollmond-Tag: Mondtag oder Beleuchtung falsch (' . $i['alter'] . ', ' . $i['hell'] . ')'; }
// Ortszeit: Vollmond am 29.6.2026 um 23:57 UTC ist in Asien (UTC+7) schon der 30.6.
if ( 'Vollmond' !== mxtb_mond_info( '2026-06-29', $utc )['name'] || 'Vollmond' !== mxtb_mond_info( '2026-06-30', $vn )['name'] || 'Vollmond' === mxtb_mond_info( '2026-06-29', $vn )['name'] ) { $f[] = 'Ortszeit wird nicht beachtet'; }
// ein ganzes Jahr: jeder Name der festen Phasen steht genau an einem Tag je Mondumlauf
$z = array();
for ( $d = 0; $d < 365; $d++ ) { $i = mxtb_mond_info( gmdate( 'Y-m-d', strtotime( '2027-01-01 12:00 UTC' ) + $d * 86400 ), $vn ); if ( ! $i ) { $f[] = 'Kein Ergebnis an Tag ' . $d; break; } $z[ $i['name'] ] = ( $z[ $i['name'] ] ?? 0 ) + 1; }
foreach ( array( 'Neumond', 'Erstes Viertel', 'Vollmond', 'Letztes Viertel' ) as $n ) { if ( ( $z[ $n ] ?? 0 ) < 12 || $z[ $n ] > 13 ) { $f[] = "$n steht 2027 an " . ( $z[ $n ] ?? 0 ) . ' Tagen statt 12 bis 13'; } }
if ( $f ) { echo count( $f ) . " Fehler:\n - " . implode( "\n - ", $f ) . "\n"; exit( 1 ); }
echo "ALLES OK (Mondphase)\n";
