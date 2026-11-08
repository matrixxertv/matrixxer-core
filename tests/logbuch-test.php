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

define( 'HOUR_IN_SECONDS', 3600 );
$GLOBALS['MXT_RECHNEN'] = 0; $GLOBALS['MXT_TR'] = array(); $GLOBALS['MXT_SET'] = array( 'an' => array( 'zyklus' ) ); $GLOBALS['MXT_TAG'] = '2026-11-08';
function current_time( $f ) { return $GLOBALS['MXT_TAG']; }
function mxtb_set() { return $GLOBALS['MXT_SET']; }
function get_transient( $k ) { return $GLOBALS['MXT_TR'][ $k ] ?? false; }
function set_transient( $k, $v, $t ) { $GLOBALS['MXT_TR'][ $k ] = $v; return true; }
function mxtb_muster_rechnen() { $GLOBALS['MXT_RECHNEN']++; return array( 'n' => count( mxtb_eintraege() ) ); }
class MxtEnde extends Exception { public $was; }
function mxtb_back( $a = array(), $anker = '' ) { $e = new MxtEnde(); $e->was = array( 'weiter', $a, $anker ); throw $e; }
function wp_send_json( $o ) { $e = new MxtEnde(); $e->was = array( 'json', $o ); throw $e; }
function mxtb_p() { return 'tag'; }
function mxtb_tx_liste( $d, $x, $p ) { return '<div id="mxtb-tl">' . $d . count( $x ) . $p . '</div>'; }
function mxt_ende( $f ) { try { $f(); } catch ( MxtEnde $e ) { return $e->was; } return null; }
// Nur die Datenfunktionen aus dem Logbuch holen (der Rest braucht WordPress)
$q = file_get_contents( dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php' );
$zeilen = explode( "\n", $q );
foreach ( array( 'mxtb_cache_leer', 'mxtb_cache', 'mxtb_eintraege', 'mxtb_eintraege_laden', 'mxtb_eintraege_save', 'mxtb_ern_zuordnen', 'mxtb_muster_daten', 'mxtb_save_fertig' ) as $fn ) {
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

// Auswertung: nur neu rechnen, wenn sich etwas ändert
$GLOBALS['MXT_UID'] = 1; mxtb_cache_leer(); $GLOBALS['MXT_RECHNEN'] = 0;
$r1 = mxtb_muster_daten(); for ( $i = 0; $i < 10; $i++ ) { mxtb_muster_daten(); }
pruefe( 1 === $GLOBALS['MXT_RECHNEN'], 'Auswertung wurde mehrfach gerechnet statt zwischengespeichert' );
// neuer Aufruf (Speicher im Aufruf weg, Zwischenspeicher bleibt) darf nicht neu rechnen
// Eintrag ändern: neu rechnen
$GLOBALS['MXT_RECHNEN'] = 0;
$e = mxtb_eintraege(); $e['2027-01-01'] = array( 'st' => 3 ); mxtb_eintraege_save( $e ); mxtb_muster_daten();
pruefe( 1 === $GLOBALS['MXT_RECHNEN'], 'Nach neuem Eintrag wurde nicht neu gerechnet' );
pruefe( (int) mxtb_muster_daten()['n'] === count( mxtb_eintraege() ), 'Auswertung passt nicht zu den Einträgen' );
// Einstellung ändern: neu rechnen
$GLOBALS['MXT_RECHNEN'] = 0; $GLOBALS['MXT_SET']['an'][] = 'koerper'; mxtb_muster_daten();
pruefe( 1 === $GLOBALS['MXT_RECHNEN'], 'Nach Änderung der Bausteine wurde nicht neu gerechnet' );
// neuer Tag: neu rechnen
$GLOBALS['MXT_RECHNEN'] = 0; $GLOBALS['MXT_TAG'] = '2026-11-09'; mxtb_muster_daten();
pruefe( 1 === $GLOBALS['MXT_RECHNEN'], 'Am nächsten Tag wurde nicht neu gerechnet' );
// Zwei Personen mischen sich nicht
$GLOBALS['MXT_UID'] = 2; $GLOBALS['MXT_META'][2]['mxtb_e'] = array( '2026-05-05' => array( 'st' => 1 ) );
pruefe( 1 === (int) mxtb_muster_daten()['n'], 'Person 2 bekommt die Auswertung von Person 1' );

// Speichern: ohne ajax wie bisher weiterleiten, mit ajax kleine Antwort
$GLOBALS['MXT_UID'] = 1; $_POST = array();
$r = mxt_ende( function () { mxtb_save_fertig( '2026-11-08', 'ok', array( 'd' => 'x' ), '#mxtb-tl', true ); } );
pruefe( 'weiter' === $r[0] && '#mxtb-tl' === $r[2], 'Ohne ajax wird nicht mehr weitergeleitet' );
$_POST = array( 'ajax' => '1' );
$r = mxt_ende( function () { mxtb_save_fertig( '2026-12-01', 'ok', array(), '', true ); } );
pruefe( 'json' === $r[0] && 'ok' === $r[1]['tm'] && false !== strpos( $r[1]['tl'], 'mxtb-tl' ), 'ajax liefert keine Liste der Einträge' );
$r = mxt_ende( function () { mxtb_save_fertig( '2026-12-01', 'leer', array() ); } );
pruefe( 'json' === $r[0] && 'leer' === $r[1]['tm'] && ! isset( $r[1]['tl'] ), 'ajax "leer" liefert falsche Antwort' );

if ( $fehler ) { echo count( $fehler ) . " von $zahl fehlgeschlagen:\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK ($zahl Prüfungen)\n";
