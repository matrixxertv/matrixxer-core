<?php
/**
 * Feste Prüfung für die Experiment-Karte (modules/134-experiment.php), ohne WordPress: php tests/experiment-test.php
 * Geprüft: Pflichtfelder, Prozent nur in Zehnerschritten, höchstens fünf offene, Fälligkeit, Auswertung, Löschen.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['M'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function add_action() {} function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); } function wp_create_nonce() { return 'n'; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
require __DIR__ . '/../modules/134-experiment.php';
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$ok = function ( $o = array() ) { $a = $o + array( 'g' => 'Ich muss es allen recht machen', 'ha' => 'Nein sagen', 'bf' => 'Sie ist sauer', 'sv' => '80', 'wu' => 'Ruhe', 'hi' => 'Herzklopfen', 'pl' => 'Dann atme ich aus', 'w' => 'heute' ); return mxex_neu( 1, 'abc', $a['g'], $a['ha'], $a['bf'], $a['sv'], $a['wu'], $a['hi'], $a['pl'], $a['w'] ); };
pruefe( '' !== $ok( array( 'g' => '' ) ), 'ohne Satz geht es nicht' ); pruefe( '' !== $ok( array( 'ha' => '' ) ), 'ohne Handlung nicht' ); pruefe( '' !== $ok( array( 'bf' => '' ) ), 'ohne Vorhersage nicht' );
pruefe( '' !== $ok( array( 'sv' => '85' ) ), 'Prozent nur in Zehnerschritten' ); pruefe( '' !== $ok( array( 'sv' => '110' ) ), 'nicht über 100' ); pruefe( '' !== $ok( array( 'pl' => '' ) ), 'ohne Wenn-dann nicht' ); pruefe( '' !== $ok( array( 'w' => 'gestern' ) ), 'unbekannter Zeitpunkt abgelehnt' );
pruefe( array() === mxex_laden( 1 ), 'Fehlversuche speichern nichts' );
pruefe( '' === $ok(), 'Experiment wird gespeichert' ); $c = mxex_cfg( 1 ); pruefe( 1 === count( $c['l'] ) && 1 === $c['f'] && 0 === $c['l'][0]['ok'], 'es ist heute fällig' );
$id = $c['l'][0]['id']; pruefe( '' !== mxex_fertig( 1, $id, '', '40', '' ), 'Auswertung braucht „Was geschah“' ); pruefe( '' !== mxex_fertig( 1, $id, 'Nichts', '45', '' ), 'Auswertung: Prozent in Zehnerschritten' );
pruefe( '' === mxex_fertig( 1, $id, 'Sie war nicht sauer', '30', 'Es ist harmlos' ), 'Auswertung gespeichert' ); $c = mxex_cfg( 1 ); pruefe( 1 === $c['l'][0]['ok'] && '30' === $c['l'][0]['sn'] && 0 === $c['f'], 'erledigt, nichts mehr fällig' );
pruefe( '' !== mxex_fertig( 1, $id, 'x', '30', '' ), 'zweimal auswerten geht nicht' );
pruefe( '' === $ok( array( 'w' => 'woche' ) ) && 0 === mxex_cfg( 1 )['f'], 'in einer Woche ist noch nicht fällig' );
for ( $i = 0; $i < 4; $i++ ) { $ok(); } pruefe( '' !== $ok(), 'höchstens fünf offene' );
$id2 = mxex_cfg( 1 )['l'][0]['id']; $l = array_values( array_filter( mxex_laden( 1 ), function ( $x ) use ( $id2 ) { return $x['id'] !== $id2; } ) ); mxex_sichern( 1, $l ); pruefe( '' === $ok(), 'nach dem Löschen ist wieder Platz' );
if ( $fehler ) { echo 'FEHLER (' . count( $fehler ) . ' von ' . $zahl . "):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); } echo "ALLES OK (Experiment, $zahl Prüfungen)\n";
