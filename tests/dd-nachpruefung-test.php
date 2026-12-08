<?php
/**
 * Feste Prüfung für die Nachprüfung der Deep-Dive-Funde (modules/133-dd-nachpruefung.php), ohne WordPress: php tests/dd-nachpruefung-test.php
 * Geprüft: Anlegen erst mit „Belastung danach“, Fälligkeit nach 14 Tagen, zweite Nachprüfung nach weiteren 28 Tagen, danach Ruhe,
 * Wochen-Check der Vereinbarung, Ablehnung falscher Eingaben, Auswertungstext.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['M'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function add_action() {} function add_filter() {} function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s ); } function wp_create_nonce() { return 'n'; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
require __DIR__ . '/../modules/133-dd-nachpruefung.php';
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$T = DAY_IN_SECONDS; $start = time() - 15 * $T;
$x = array( 'ts' => $start, 'asp' => 'Der Wütende', 'gl' => 'Ich bin nichts wert', 'tr' => 'Kollege übergeht mich', 'sv' => '8', 'sn' => '' );

mxnp_anlegen( 1, 'abc123', $x, 'Er meldet sich vorher' ); pruefe( array() === mxnp_laden( 1 ), 'ohne „Belastung danach“ wird nichts angelegt' );
$x['sn'] = '3'; mxnp_anlegen( 1, 'abc123', $x, 'Er meldet sich vorher' ); $l = mxnp_laden( 1 );
pruefe( isset( $l['abc123'] ) && $l['abc123']['due'] === $start + 14 * $T && 0 === $l['abc123']['k'], 'Nachprüfung nach 14 Tagen angelegt' );
mxnp_anlegen( 1, 'abc123', $x, '' ); $l = mxnp_laden( 1 ); pruefe( 'Er meldet sich vorher' === $l['abc123']['vb'] && 1 === count( $l ), 'erneutes Festhalten legt nichts doppelt an und behält die Vereinbarung' );

$f = mxnp_faellig( 1 ); pruefe( 1 === count( $f ) && 'n' === $f[0]['t'] && 15 === $f[0]['tage'], 'nach 15 Tagen ist die Nachprüfung fällig' );
pruefe( '' !== mxnp_antwort( 1, 'abc123', '', '' ), 'ohne Belastung geht es nicht' );
pruefe( '' !== mxnp_antwort( 1, 'abc123', '11', '' ), 'Belastung über 10 wird abgelehnt' );
pruefe( '' !== mxnp_antwort( 1, 'gibtsnicht', '3', '' ), 'unbekannte Kennung wird abgelehnt' );
pruefe( '' === mxnp_antwort( 1, 'abc123', '2', 'ja' ), 'erste Nachprüfung wird gespeichert' ); $l = mxnp_laden( 1 );
pruefe( 1 === $l['abc123']['k'] && $l['abc123']['due'] > time() + 27 * $T && 'ja' === $l['abc123']['erg'][0]['v'], 'zweite Nachprüfung in 28 Tagen, Vereinbarung gemerkt' );
pruefe( array() === mxnp_faellig( 1 ), 'direkt danach ist nichts fällig (auch der Wochen-Check nicht)' );

// Eine Woche später: Wochen-Check
$l['abc123']['wk'] = time() - 8 * $T; mxnp_sichern( 1, $l ); $f = mxnp_faellig( 1 ); pruefe( 1 === count( $f ) && 'w' === $f[0]['t'], 'nach einer Woche kommt der Check zur Vereinbarung' );
pruefe( '' !== mxnp_antwort( 1, 'abc123', '', '' ), 'Wochen-Check braucht eine Antwort' );
pruefe( '' === mxnp_antwort( 1, 'abc123', '', 'teils' ), 'Wochen-Check wird gespeichert' ); pruefe( array() === mxnp_faellig( 1 ), 'danach wieder Ruhe' );

// Zweite Nachprüfung, danach nie wieder
$l = mxnp_laden( 1 ); $l['abc123']['due'] = time() - 1; mxnp_sichern( 1, $l ); pruefe( 'n' === mxnp_faellig( 1 )[0]['t'], 'zweite Nachprüfung wird fällig' );
pruefe( '' === mxnp_antwort( 1, 'abc123', '1', 'ja' ), 'zweite Nachprüfung gespeichert' ); $l = mxnp_laden( 1 ); pruefe( 2 === $l['abc123']['k'] && 0 === $l['abc123']['due'], 'danach keine weitere Nachprüfung' );

// Ohne Vereinbarung: kein Wochen-Check
mxnp_anlegen( 1, 'def456', array( 'ts' => time() - 10 * $T, 'asp' => 'Der Ängstliche', 'gl' => '', 'tr' => 'Anruf', 'sv' => '6', 'sn' => '4' ), '' );
pruefe( array() === array_filter( mxnp_faellig( 1 ), function ( $f ) { return 'def456' === $f['id']; } ), 'ohne Vereinbarung gibt es keinen Wochen-Check' );

$h = mxnp_html( 1 ); pruefe( false !== strpos( $h, 'Belastung 8 → 3 → 2 → 1' ) && false !== strpos( $h, 'Vereinbarung gehalten: <b>2 von 3</b>' ), 'Auswertung zeigt den Verlauf und die Vereinbarungs-Quote' );
if ( $fehler ) { echo 'FEHLER (' . count( $fehler ) . ' von ' . $zahl . "):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); } echo "ALLES OK (Nachprüfung, $zahl Prüfungen)\n";
