<?php
// php tests/oeffnet-bald-test.php : Astralreisen, Dissoziation und Erwachen sind für Käufer zu, für die Leitung offen
$GLOBALS['adm'] = false; $f = 0;
function current_user_can( $c ) { return $GLOBALS['adm']; }
function get_current_user_id() { return 1; }
$q = file_get_contents( __DIR__ . '/../modules/78-portal.php' );
preg_match( '/function mxp_bald_keys\(\)[^\n]*\n/', $q, $m1 ) && preg_match( '/function mxp_bald\(.*?\n}\n/s', $q, $m2 ) || exit( "Funktion nicht gefunden\n" );
eval( $m1[0] . $m2[0] );
function ok( $b, $t ) { global $f; if ( $b ) { echo "ok: $t\n"; } else { echo "FEHLER: $t\n"; $f++; } }
foreach ( array( 'astral', 'dissoziation', 'erwachen' ) as $k ) { ok( true === mxp_bald( $k ), "Käufer: $k ist zu" ); }
foreach ( array( 'wandel', 'klartraum', 'durchlauf', 'wissen', 'traumdeutung', 'analyse', 'stress' ) as $k ) { ok( false === mxp_bald( $k ), "Käufer: $k bleibt offen" ); }
$GLOBALS['adm'] = true;
foreach ( array( 'astral', 'dissoziation', 'erwachen' ) as $k ) { ok( false === mxp_bald( $k ), "Leitung: $k ist offen" ); }
// Zugriffsprüfungen und Seiten benutzen die Sperre
$src = array( 'modules/127-cognitus.php' => 'mxp_bald( \'dissoziation\' )', 'modules/131-astral-luna.php' => 'mxp_bald( \'astral\' )', 'modules/45-uebungsreihen.php' => 'mxp_bald( $reihe )', 'modules/78-portal.php' => 'mxp_bald( $astral ?' );
foreach ( $src as $file => $needle ) { ok( false !== strpos( file_get_contents( __DIR__ . '/../' . $file ), $needle ), "$file nutzt die Sperre" ); }
echo $f ? "FEHLER: $f\n" : "ALLES OK (Öffnet bald)\n"; exit( $f ? 1 : 0 );
