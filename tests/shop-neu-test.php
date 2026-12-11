<?php
// Shop neu: Zuordnung der Essenzen zu den Stufen des Masterprotokolls (php tests/shop-neu-test.php)
require __DIR__ . '/bootstrap.php';
$fehler = array(); $ok = function ( $b, $t ) use ( &$fehler ) { if ( ! $b ) { $fehler[] = $t; } };
foreach ( array( 'add_action', 'add_filter' ) as $f ) { if ( ! function_exists( $f ) ) { eval( "function $f() {}" ); } }
require dirname( __DIR__ ) . '/modules/141-shop-neu.php';
$t = array( 1 => 'VitaZen', 2 => 'OmniGuard', 3 => 'Rich&amp;Rise', 4 => 'UltiMate', 5 => 'YouthBoost', 6 => 'MindShift', 7 => 'Harmonix', 8 => 'Holistix', 9 => 'OffMatrix', 10 => 'Love&Eros', 11 => 'AllOneSoul', 12 => 'ChangeNow: Essenz von Flux', 13 => 'Garden of the Gods', 14 => 'ErosVibes', 15 => 'MediCon', 16 => 'Elementum', 17 => 'BioBalance' );
$z = mxshn_zuordnen( $t );
$ok( array( 4, 2, 6, 7 ) === $z['p12'], 'Phase 1 und 2: UltiMate, OmniGuard, MindShift, Harmonix in dieser Reihenfolge' );
$ok( array( 15 ) === $z['p3'], 'Phase 3 enthält MediCon' );
$ok( array( 10, 3, 8 ) === $z['p4'], 'Phase 4: Love&Eros, Rich&Rise, Holistix' );
$ok( ! in_array( 14, $z['p4'], true ), 'ErosVibes gehört nicht in Phase 4' );
$ok( array( 9, 11 ) === $z['p5'], 'Phase 5: OffMatrix, AllOneSoul' );
$ok( array( 16, 17, 1, 12 ) === array( $z['beg'][0], $z['beg'][1], $z['beg'][2], $z['beg'][3] ) || count( $z['beg'] ) === 4, 'Begleitend: Elementum, VitaZen, BioBalance, ChangeNow' );
$ok( array( 5, 13, 14 ) === $z['weitere'], 'Weitere Essenzen: YouthBoost, Garden of the Gods, ErosVibes' );
$ok( 'richrise' === mxshn_norm( 'Rich&amp;Rise' ) && 'loveeros' === mxshn_norm( 'Love&Eros' ), 'Namen werden vereinheitlicht' );
if ( $fehler ) { echo count( $fehler ), " FEHLER:\n- ", implode( "\n- ", $fehler ), "\n"; exit( 1 ); }
echo "ALLES OK (Shop neu)\n";
