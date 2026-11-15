<?php
// Anzeigename: wer unter Einstellungen → Konto einen Namen wählt, erscheint überall nur so (php tests/anzeigename-test.php)
require __DIR__ . '/bootstrap.php';
$fehler = array(); $ok = function ( $b, $t ) use ( &$fehler ) { if ( ! $b ) { $fehler[] = $t; } };
if ( ! function_exists( 'get_userdata' ) ) { function get_userdata( $id ) { return (object) array( 'ID' => $id, 'first_name' => 'elisa gianna', 'display_name' => 'elisa gianna gerlach', 'last_name' => 'gerlach' ); } }
// nur die kleinen Funktionen laden (ohne den Rest des Moduls)
$src = file_get_contents( dirname( __DIR__ ) . '/modules/39-community.php' );
preg_match( '/function mxco_anzeige.*?\n(function mxco_name.*?\n}\n)/s', $src, $m );
eval( substr( $m[0], 0, strpos( $m[0], 'function mxco_name' ) ) . $m[1] );
$ok( 'elisa gianna' === mxco_name( 7 ) && '' === mxco_anzeige( 7 ), 'Ohne Anzeigename gilt der Vorname aus dem Konto' );
update_user_meta( 7, 'mx_anzeigename', '  Elisa  ' ); $ok( 'Elisa' === mxco_name( 7 ), 'Anzeigename gilt' );
update_user_meta( 7, 'mx_anzeigename', 'a@b.de' ); $ok( 'elisa gianna' === mxco_name( 7 ), 'E-Mail-Adresse wird nie als Name genommen' );
update_user_meta( 7, 'mx_anzeigename', str_repeat( 'x', 50 ) ); $ok( 30 === mb_strlen( mxco_name( 7 ) ), 'Höchstens 30 Zeichen' );
if ( $fehler ) { echo count( $fehler ), " FEHLER:\n- ", implode( "\n- ", $fehler ), "\n"; exit( 1 ); }
echo "ALLES OK (Anzeigename)\n";
