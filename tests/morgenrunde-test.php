<?php
/**
 * Feste Prüfung für die Morgen-Runde (ohne WordPress). Aufruf: php tests/morgenrunde-test.php
 * Geprüft wird das Rechnen und Zuordnen: Schlafdauer → Logbuch, häufigste Aspekte, abgeleitete Tageswerte im Logbuch.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_LB'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }
function get_option( $k, $d = false ) { return $d; }
function is_user_logged_in() { return true; }
function current_user_can( $c ) { return true; }
function get_current_user_id() { return 1; }
function current_time( $f ) { return 'timestamp' === $f ? 1794500000 : gmdate( $f, 1794500000 ); }
function add_action() {} function add_filter() {}
function mxbo_aspekte() { return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Helfer' ); }
function mxbo_alle( $u ) { $t = time(); return array( array( 'k' => 'a', 'w' => 'Der Helfer', 'ts' => $t ), array( 'k' => 'a', 'w' => 'Der Helfer', 'ts' => $t ), array( 'k' => 'a', 'w' => 'Die Träumerin', 'ts' => $t ),
	array( 'k' => 's', 'w' => 'Glitch', 'ts' => $t ), array( 'k' => 'a', 'w' => 'Uralt', 'ts' => $t - 400 * DAY_IN_SECONDS ) ); }
function mxbo_starts( $u ) { return array( array( 'w' => 'Der Clown', 'ts' => time() ), array( 'w' => 'Der Clown', 'ts' => time() ) ); }
function mxtb_eintraege() { return $GLOBALS['MXT_LB']; }
function mxtb_eintraege_save( $e ) { $GLOBALS['MXT_LB'] = $e; }
require dirname( __DIR__ ) . '/modules/105-morgenrunde.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

// 1) Jede Schlafdauer der Runde gibt es im Traumjournal und hat eine Entsprechung im Logbuch
$tr = file_get_contents( dirname( __DIR__ ) . '/modules/43-community-traum.php' ); $lb = file_get_contents( dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php' );
foreach ( mxmr_dauer() as $k => $l ) {
	pruefe( false !== strpos( $tr, "'" . $k . "' => '" ), "Schlafdauer $k fehlt im Traumjournal" );
	$w = mxmr_dauer_logbuch( $k ); pruefe( '' !== $w && false !== strpos( $lb, "'" . $w . "'" ), "Schlafdauer $k: '$w' gibt es im Logbuch nicht" );
}
pruefe( 9 === count( mxmr_dauer() ), 'Es sollen 9 Dauern sein (3 x 3 Kacheln)' );
foreach ( array_keys( mxmr_traum_arten() ) as $a ) { pruefe( false !== strpos( $tr, "'" . $a . "' => '" ), "Traum-Art $a fehlt im Traumjournal" ); }
foreach ( array_keys( mxmr_saetze() ) as $a ) { pruefe( false !== strpos( $tr, "'" . $a . "' => '" ), "Intentions-Zweck $a fehlt im Traumjournal" ); }

// 2) Aspekte: Start-Aspekte zählen doppelt, eigene Namen zählen nicht mit, Altes und Reality Switches nicht; immer 7 vorne
list( $top, $rest ) = mxmr_aspekte( 1 );
pruefe( 7 === count( $top ), 'Vorne sollen 7 Aspekte stehen, sind ' . count( $top ) );
pruefe( 'Der Clown' === $top[0] && 'Der Helfer' === $top[1] && 'Der Wütende' === $top[2], 'Reihenfolge der häufigsten: ' . implode( ', ', array_slice( $top, 0, 3 ) ) );
pruefe( ! in_array( 'Glitch', array_merge( $top, $rest ), true ) && ! in_array( 'Uralt', array_merge( $top, $rest ), true ), 'Reality Switch oder alter Eintrag in der Aspekt-Auswahl' );
pruefe( ! array_intersect( $top, $rest ) && in_array( 'Beobachter (Hauptaspekt)', $rest, true ), 'Rest-Liste doppelt oder ohne Beobachter' );
pruefe( count( array_unique( array_merge( $top, $rest ) ) ) === count( mxbo_aspekte() ) + 1, 'Nur Hauptaspekte und der Beobachter in der Auswahl' );

// 3) Logbuch: Felder setzen, Tageswerte ableiten, Leeres löscht, anderes bleibt unberührt
$tag = '2026-11-12'; $GLOBALS['MXT_LB'] = array( $tag => array( 'st' => 3, 'en' => 2, 'tx' => 'Text bleibt', 'txl' => array( array( 'id' => 'a', 'tx' => 'Text bleibt' ) ), 'f' => array( 'en_abend' => 2, 'gf_abend' => array( 'Müde' ), 'gf_tags' => array( 'Müde' ), 'ern_m' => array( 1 ) ) ) );
mxmr_logbuch( $tag, array( 'en_morgen' => 4, 'gf_morgen' => array( 'Ruhig', 'Müde' ), 'ko_schlaf' => 5 ) ); $x = $GLOBALS['MXT_LB'][ $tag ];
pruefe( 3 === $x['en'], 'Energie des Tages soll der Schnitt sein (3), ist ' . $x['en'] );
pruefe( array( 'Ruhig', 'Müde' ) === $x['f']['gf_tags'], 'Gefühle des Tages: ' . implode( ',', $x['f']['gf_tags'] ) );
pruefe( 'Text bleibt' === $x['tx'] && array( 1 ) === $x['f']['ern_m'] && 1 === count( $x['txl'] ) && 2 === $x['f']['en_abend'], 'Bestehendes im Logbuch wurde verändert' );
mxmr_logbuch( $tag, array( 'gf_morgen' => array() ) ); $x = $GLOBALS['MXT_LB'][ $tag ];
pruefe( ! isset( $x['f']['gf_morgen'] ) && array( 'Müde' ) === $x['f']['gf_tags'] && 5 === $x['f']['ko_schlaf'], 'Abwählen der Gefühle am Morgen' );
mxmr_logbuch( '2026-11-13', array( 'ko_dauer' => '7 bis 8 Stunden' ) ); $y = $GLOBALS['MXT_LB']['2026-11-13'];
pruefe( '7 bis 8 Stunden' === $y['f']['ko_dauer'] && '' === $y['tx'] && ! empty( $y['ts'] ) && ! isset( $y['f']['gf_tags'] ), 'Neuer Logbuch-Tag' );

// 4) Eigener Speicher: nur 60 Tage, Wert löschen
for ( $i = 0; $i < 70; $i++ ) { mxmr_meta_set( 1, gmdate( 'Y-m-d', 1794500000 - $i * 86400 ), 'sid', $i + 1 ); }
pruefe( 60 === count( mxmr_meta( 1 ) ) && isset( mxmr_meta( 1 )['2026-11-12'] ), 'Speicher soll 60 Tage halten, sind ' . count( mxmr_meta( 1 ) ) );
mxmr_meta_set( 1, '2026-11-12', 'sid', null ); pruefe( ! isset( mxmr_meta( 1 )['2026-11-12']['sid'] ), 'Wert löschen' );

// 4b) Intention wiederholen: zählt je Tag hoch, Ziel 10
pruefe( 0 === mxmr_iw_heute( 1 ) && 1 === mxmr_iw_plus( 1 ) && 2 === mxmr_iw_plus( 1 ) && 2 === mxmr_iw_heute( 1 ) && 10 === mxmr_iw_ziel(), 'Zähler Intention wiederholen' );

// 5) Kein Skript-Text darf wie eine PHP-Funktion in Spalte 0 aussehen (sonst überspringt das Plugin das Modul)
preg_match_all( '/^function\s+(\w+)\s*\(/m', file_get_contents( dirname( __DIR__ ) . '/modules/105-morgenrunde.php' ), $m );
foreach ( $m[1] as $n ) { pruefe( 0 === strpos( $n, 'mxmr_' ), "Funktion in Spalte 0 ohne mxmr_: $n" ); }
// Intention (1.499.0): Intention von gestern mit „Hat sie gewirkt?“, „Wofür?“ als Auswahlfeld, keine Vorschläge mehr
$q = file_get_contents( dirname( __DIR__ ) . '/modules/105-morgenrunde.php' );
pruefe( function_exists( 'mxmr_gestern' ) && function_exists( 'mxmr_wirk_setzen' ), 'Funktionen für die Intention von gestern fehlen' );
pruefe( false !== strpos( $q, "'wirk' === " . '$' . 's' ) && false !== strpos( $q, 'Hat sie gewirkt?' ), 'die Frage „Hat sie gewirkt?“ fehlt in der Intention' );
pruefe( false === strpos( $q, 'Mehr Vorschläge' ) && false !== strpos( $q, 'Wofür? Bitte wählen' ), 'Vorschläge sind raus, „Wofür?“ ist ein Auswahlfeld' );

echo $fehler ? count( $fehler ) . " FEHLER von $zahl:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Morgen-Runde, $zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
