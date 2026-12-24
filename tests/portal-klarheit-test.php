<?php
/** Mentor Portal: „Beginnen“ für Neue, keine leeren „Öffnet bald“-Karten, eine Einleitung bei AI Mind.  php tests/portal-klarheit-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
$f = 0; $p = file_get_contents( dirname( __DIR__ ) . '/modules/78-portal.php' );
function pk( $ok, $t ) { global $f; echo ( $ok ? 'ok: ' : 'FEHLER: ' ) . $t . "\n"; if ( ! $ok ) { $f++; } }
preg_match( '/^function mxp_kurs_neu\(.*?^\}/ms', $p, $m ); eval( $m[0] );
pk( mxp_kurs_neu( array( 1 => array( 'r' => 0, 'd' => array() ), 2 => array( 'r' => 0, 'd' => array() ) ) ), 'unberührter Kurs gilt als neu' );
pk( ! mxp_kurs_neu( array( 1 => array( 'r' => 0, 'd' => array( '2026-12-24' ) ) ) ), 'ein Praxis-Tag: nicht mehr neu' );
pk( ! mxp_kurs_neu( array( 1 => array( 'r' => 1, 'd' => array() ) ) ), 'eine Runde: nicht mehr neu' );
pk( false === strpos( $p, "array( '', 'Öffnet bald'" ), 'keine Karten ohne Namen' );
pk( false === strpos( $p, "'wissen' => 'aimind'" ) && false !== strpos( file_get_contents( dirname( __DIR__ ) . '/modules/68-wissen.php' ), 'mxp_aimind_info()' ), 'AI Mind: eine Einleitung, Erklärung zum Aufklappen' );
echo $f ? "FEHLER: $f\n" : "ALLES OK\n"; exit( $f ? 1 : 0 );
