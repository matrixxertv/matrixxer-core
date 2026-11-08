<?php
/**
 * Feste Prüfung für die Einträge im Beobachter (Reality Switch). Aufruf: php tests/beobachter-test.php
 * Läuft ohne WordPress, es werden nur die Datenfunktionen geladen.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' );
$GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_SCHREIB'] = 0;
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_SCHREIB']++; $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }

$q = file_get_contents( dirname( __DIR__ ) . '/modules/88-beobachter.php' ); $zeilen = explode( "\n", $q );
foreach ( array( 'mxbo_arten', 'mxbo_gruppen', 'mxbo_tag', 'mxbo_alle', 'mxbo_zaehlen' ) as $fn ) {
	$von = null; foreach ( $zeilen as $n => $z ) { if ( 0 === strpos( $z, 'function ' . $fn . '(' ) ) { $von = $n; break; } }
	if ( null === $von ) { echo "FEHLER: $fn nicht gefunden\n"; exit( 1 ); }
	$code = $zeilen[ $von ];
	if ( substr_count( $code, '{' ) !== substr_count( $code, '}' ) ) { for ( $k = $von + 1; $k < count( $zeilen ); $k++ ) { $code .= "\n" . $zeilen[ $k ]; if ( '}' === $zeilen[ $k ] ) { break; } } }
	eval( $code );
}
$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

$t1 = gmmktime( 10, 0, 0, 11, 1, 2026 ); $t2 = gmmktime( 10, 0, 0, 11, 2, 2026 );
$GLOBALS['MXT_META'][1]['mxbo_e'] = array(
	array( 'id' => 'a1', 'ts' => $t1, 'k' => 'b', 'w' => '', 't' => 'Filmriss' ),
	array( 'id' => 'a2', 'ts' => $t1, 'k' => 'r', 'w' => '', 't' => 'Deja-vu' ),
	array( 'id' => 'a3', 'ts' => $t2, 'k' => 's', 'w' => '', 't' => 'Ohrring' ),
	array( 'id' => 'a4', 'ts' => $t2, 'k' => 't', 'w' => '', 't' => 'Traumzeichen' ),
	array( 'id' => 'a5', 'ts' => $t2, 'k' => 'a', 'w' => 'Der Clown', 't' => '' ),
);
pruefe( array( 's', 't' ) === mxbo_gruppen()['s'], 'Der Reiter Realität hat noch alte Arten' );
pruefe( ! isset( mxbo_arten()['b'] ) && ! isset( mxbo_arten()['r'] ), 'Bewusstseins- oder Realitätsbruch gibt es noch als Art' );
pruefe( isset( mxbo_arten()['s'] ), 'Reality Switch fehlt' );

// Zählen direkt aus alten, unveränderten Daten (z. B. wenn ein Modul die Rohdaten übergibt)
$z = mxbo_zaehlen( $GLOBALS['MXT_META'][1]['mxbo_e'] );
pruefe( 3 === $z['s'] && 3 === $z['rs'], 'Alte Brüche zählen nicht als Reality Switch (' . $z['s'] . ')' );
pruefe( 0 === $z['b'] && 0 === $z['r'], 'b und r sollen 0 sein' );
pruefe( 1 === $z['t'] && 1 === $z['a'], 'Traumzeichen oder Aspektwechsel falsch gezählt' );
$z = mxbo_zaehlen( $GLOBALS['MXT_META'][1]['mxbo_e'], '2026-11-01', '2026-11-01' );
pruefe( 2 === $z['rs'], 'Zählen für einen einzelnen Tag falsch' );

// Lesen: alte Arten werden zu s, einmal gespeichert, die frühere Art bleibt als ak
$e = mxbo_alle( 1 );
pruefe( 'sssta' === implode( '', array_column( $e, 'k' ) ), 'Alte Einträge wurden nicht umgewandelt' );
pruefe( 'b' === $e[0]['ak'] && 'r' === $e[1]['ak'] && ! isset( $e[2]['ak'] ), 'Frühere Art nicht gemerkt' );
pruefe( 1 === $GLOBALS['MXT_SCHREIB'], 'Umwandlung wurde nicht genau einmal gespeichert' );
mxbo_alle( 1 ); mxbo_alle( 1 );
pruefe( 1 === $GLOBALS['MXT_SCHREIB'], 'Beim nächsten Lesen wird erneut gespeichert' );
pruefe( 3 === mxbo_zaehlen( mxbo_alle( 1 ) )['rs'], 'Nach der Umwandlung stimmt die Zahl nicht' );
pruefe( 'Filmriss' === $e[0]['t'] && 'a1' === $e[0]['id'], 'Text oder Kennung gingen verloren' );

// Leere / kaputte Daten
pruefe( array() === mxbo_alle( 99 ), 'Leere Daten ergeben keine leere Liste' );
$GLOBALS['MXT_META'][5]['mxbo_e'] = 'kaputt'; pruefe( array() === mxbo_alle( 5 ), 'Kaputte Daten ergeben keine leere Liste' );

if ( $fehler ) { echo count( $fehler ) . " von $zahl fehlgeschlagen:\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK ($zahl Prüfungen)\n";
