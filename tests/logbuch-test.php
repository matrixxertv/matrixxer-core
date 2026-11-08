<?php
/**
 * Feste Prüfung für den Logbuch-Zwischenspeicher. Aufruf: php tests/logbuch-test.php
 * Läuft ohne WordPress. Es wird nur der Datenteil des Logbuchs geladen.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
define( 'ABSPATH', '/test/' );
$GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_LESEN'] = 0;
function get_current_user_id() { return $GLOBALS['MXT_UID'] ?? 1; }
function get_user_meta( $u, $k, $s = false ) { $GLOBALS['MXT_LESEN']++; return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }

// Nur die Datenfunktionen aus dem Logbuch holen (der Rest braucht WordPress)
$q = file_get_contents( dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php' );
$zeilen = explode( "\n", $q );
foreach ( array( 'mxtb_cache_leer', 'mxtb_cache', 'mxtb_eintraege', 'mxtb_eintraege_laden', 'mxtb_eintraege_save', 'mxtb_ern_zuordnen' ) as $fn ) {
	$von = null;
	foreach ( $zeilen as $n => $z ) { if ( 0 === strpos( $z, 'function ' . $fn . '(' ) ) { $von = $n; break; } }
	if ( null === $von ) { echo "FEHLER: $fn nicht gefunden\n"; exit( 1 ); }
	$code = $zeilen[ $von ];
	if ( substr_count( $code, '{' ) !== substr_count( $code, '}' ) ) { // mehrzeilig: bis zur schließenden Klammer ganz links
		for ( $k = $von + 1; $k < count( $zeilen ); $k++ ) { $code .= "\n" . $zeilen[ $k ]; if ( '}' === $zeilen[ $k ] ) { break; } }
	}
	eval( $code );
}
$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

$GLOBALS['MXT_META'][1]['mxtb_e'] = array(
	'2026-11-02' => array( 'st' => 3, 'tx' => 'alter Text' ),
	'2026-11-01' => array( 'st' => 4, 'f' => array( 'tr_was' => 'Streit' ) ),
);
$a = mxtb_eintraege();
pruefe( array( '2026-11-01', '2026-11-02' ) === array_keys( $a ), 'Tage nicht nach Datum sortiert' );
pruefe( ! empty( $a['2026-11-01']['trig'] ), 'alter Trigger wurde nicht umgerechnet' );
pruefe( 'alt' === ( $a['2026-11-02']['txl'][0]['id'] ?? '' ), 'alter Text wurde nicht zu einem Eintrag' );
$n = $GLOBALS['MXT_LESEN'];
for ( $i = 0; $i < 20; $i++ ) { mxtb_eintraege(); }
pruefe( $GLOBALS['MXT_LESEN'] === $n, 'Logbuch wurde mehrfach aus der Datenbank gelesen' );

// Nach dem Speichern müssen neue Daten sofort sichtbar sein
$a['2026-11-03'] = array( 'st' => 5 ); mxtb_eintraege_save( $a );
pruefe( isset( mxtb_eintraege()['2026-11-03'] ), 'Nach dem Speichern fehlt der neue Tag' );

// Direktes Schreiben (wie in "Heute für dich") und danach leeren
update_user_meta( 1, 'mxtb_e', array( '2026-12-01' => array( 'st' => 2 ) ) ); mxtb_cache_leer( 1 );
pruefe( array( '2026-12-01' ) === array_keys( mxtb_eintraege() ), 'Nach cache_leer wird nicht neu geladen' );

// Personen dürfen sich nie mischen
$GLOBALS['MXT_UID'] = 2; $GLOBALS['MXT_META'][2]['mxtb_e'] = array( '2026-05-05' => array( 'st' => 1 ) );
pruefe( array( '2026-05-05' ) === array_keys( mxtb_eintraege() ), 'Person 2 sieht Daten von Person 1' );
$GLOBALS['MXT_UID'] = 1;
pruefe( array( '2026-12-01' ) === array_keys( mxtb_eintraege() ), 'Person 1 sieht falsche Daten' );

// Leere oder kaputte Daten
$GLOBALS['MXT_META'][3]['mxtb_e'] = 'kaputt'; $GLOBALS['MXT_UID'] = 3;
pruefe( array() === mxtb_eintraege(), 'Kaputte Daten ergeben keine leere Liste' );

if ( $fehler ) { echo count( $fehler ) . " von $zahl fehlgeschlagen:\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK ($zahl Prüfungen)\n";
