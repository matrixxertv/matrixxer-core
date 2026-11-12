<?php
/**
 * Feste Prüfung für „Was ist gerade?“ und die Abend-Runde (ohne WordPress). Aufruf: php tests/jetzt-abend-test.php
 * Geprüft wird, wann ein Schritt der Abend-Runde als erledigt gilt, auch wenn er an anderer Stelle eingetragen wurde.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
function add_action() {} function add_filter() {}
require dirname( __DIR__ ) . '/modules/109-jetzt-abend.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

pruefe( array_keys( mxjz_schritte() ) === array( 'tag', 'stimmung', 'frage', 'lb', 'intention' ), 'Fünf Schritte in fester Reihenfolge' );
$leer = mxjz_ok_aus( array(), array(), array(), null, false );
pruefe( $leer === array( 'tag' => false, 'stimmung' => false, 'frage' => false, 'lb' => false, 'intention' => false ), 'Leer: nichts erledigt' );
$alle = mxjz_ok_aus( array( 'abend' => array( 'st' => 4, 'en' => 0, 'gf' => array() ) ), array( 'q' => 'Frage?', 'a' => 'Antwort' ), array( 'Sonne' ), array( 'art' => 'klar', 'text' => 'Ich träume.' ), true );
pruefe( 5 === count( array_filter( $alle ) ), 'Alles erledigt: ' . json_encode( $alle ) );
pruefe( true === mxjz_ok_aus( array( 'abend' => array( 'st' => 0, 'en' => 3 ) ), array(), array(), null, false )['stimmung'], 'Stimmung: Energie allein genügt' );
pruefe( false === mxjz_ok_aus( array( 'morgen' => array( 'st' => 5, 'en' => 5 ), 'abend' => array( 'st' => 0, 'en' => 0, 'gf' => array( 'Müde' ) ) ), array(), array(), null, false )['stimmung'], 'Stimmung: der Morgen zählt nicht für den Abend' );
pruefe( false === mxjz_ok_aus( array(), array( 'q' => 'Frage?', 'a' => '  ' ), array(), null, false )['frage'], 'Frage: leere Antwort zählt nicht' );
pruefe( false === mxjz_ok_aus( array(), array(), array(), array( 'art' => 'klar', 'text' => '' ), false )['intention'], 'Intention ohne Satz zählt nicht' );
pruefe( true === mxjz_ok_aus( array(), array(), array(), null, 1 )['tag'] && false === mxjz_ok_aus( array(), array(), array(), null, 0 )['tag'], 'Mein Tag angesehen' );

echo $fehler ? count( $fehler ) . " FEHLER:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Was ist gerade? und Abend-Runde, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
