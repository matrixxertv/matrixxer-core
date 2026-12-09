<?php
/** Prüfung für die Privatsphäre-Regel. Aufruf: php tests/privatsphaere-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../modules/138-privatsphaere.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
pruefe( '' === mxpv_regel_fuer( 'tippfeld' ) && '' === mxpv_regel_fuer( 'admin' ) && '' === mxpv_regel_fuer( 'finden' ), 'Hilfsaufrufe ohne Regel' );
foreach ( array( 'wandel', 'klartraum', 'dissoziation', 'wissen', 'durchlauf', 'aspekte', 'analyse', 'staerken' ) as $t ) { pruefe( false !== strpos( mxpv_regel_fuer( $t ), 'PRIVATSPHÄRE' ), "Regel fehlt bei $t" ); }
pruefe( (bool) mxpv_verdacht( 'Ich bin eifersüchtig auf Jonathan' ), 'Verdacht erkannt' );
pruefe( ! mxpv_verdacht( 'Hinter jedem Aspekt steht Angst.' ), 'Neutrale Lehre nicht markiert' );
pruefe( 2 === count( mxpv_teile( "a\n\nb\n\n", "\n\n" ) ) && 2 === count( mxpv_teile( "a\n \nb", "\n" ) ), 'Teilen' );
$q = file_get_contents( __DIR__ . '/../modules/68-wissen.php' );
pruefe( false !== strpos( $q, 'mxpv_regel_fuer( $tag )' ), 'mxw_claude hängt die Regel an' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "OK ($zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
