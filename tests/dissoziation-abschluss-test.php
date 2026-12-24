<?php
/**
 * Prüfung für die Cognitus-Lektion (Ziel, vier Schritte, Abschluss mit Antwort auf die Abschlussfrage). Aufruf (Kommandozeile, ohne WordPress):
 *   php tests/dissoziation-abschluss-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'plugins_url' ) ) { function plugins_url( $p = '', $f = '' ) { return 'https://x.test/' . $p; } }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $s ) { return htmlspecialchars( (string) $s ); } }
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
define( 'MXC_FILE', __FILE__ );
$GLOBALS['MXT_ANTWORTEN'] = array(); $GLOBALS['MXT_SYSTEM'] = array();
function mxw_claude( $sys, $msgs, $max = 0, $z = '' ) { $GLOBALS['MXT_SYSTEM'][] = $sys; return array( true, array_shift( $GLOBALS['MXT_ANTWORTEN'] ) ); }
require __DIR__ . '/../modules/127-cognitus.php';
require __DIR__ . '/../modules/130-dissoziation-kurs.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
function chat( $k, $msg ) {
	$_POST = array( 'msg' => $msg, 'k' => (string) $k );
	foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxdz_chat'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { return $e->payload; } }
	return null;
}

// Ziele und Schritte für alle fünfzehn Stufen
pruefe( count( mxdz_ziele() ) === count( mxdz_stufen() ), 'Jede Stufe hat ein Ziel' );
pruefe( array_values( mxdz_schritte() ) === array( 'Ankommen', 'Verstehen', 'Üben', 'Abschluss' ), 'Vier Schritte' );

// Oberfläche: Einführungskachel, Leiste, Ziel für die Skripte
$h = mxdz_html();
pruefe( false !== strpos( $h, 'id="mxdz-i"' ) && false !== strpos( $h, '<span>4 Abschluss</span>' ), 'Einführungskachel und Stufenleiste vorhanden' );
pruefe( false !== strpos( $h, 'Du lernst, Gedanken zu stoppen' ) && false !== strpos( $h, '"n9":15' ), 'Ziele und Stufenzahl in den Daten' );

// Begrüßung und Lehrplan-Reiter (seit 1.745.0)
pruefe( false !== strpos( $h, 'Heute dran: Stufe 1 von 15' ) && false !== strpos( $h, 'So läuft es ab: vier Schritte' ), 'Begrüßung nennt Stufe, Inhalt und Ablauf' );
pruefe( false !== strpos( $h, 'data-t="weg">Kurs</button>' ) && false === strpos( $h, 'data-t="sp"' ) && false !== strpos( $h, 'data-back="1"' ) && false !== strpos( $h, 'data-ws="1"' ), 'Reiter Kurs mit Status und Zurück zur Übersicht' );
pruefe( false === strpos( $h, 'data-go="sp:f"' ) && false === strpos( $h, 'frei etwas fragen' ), 'Kein Weg mehr ins entfernte freie Gespräch' );

// Schritt 1 -> 2 -> 3 -> 4 (Abschlussfrage) -> Ende
$GLOBALS['MXT_ANTWORTEN'] = array( 'Erster Schritt.', "Verstehen.\n[[SCHRITT:2]]", "Üben.\n[[SCHRITT:3]]", "Übe heute zwei Minuten.\nWie fühlt sich das gerade an?\n[[SCHRITT:4]]", 'Danke. Spür deine Füße.' );
$r = chat( 2, 'Hallo' ); pruefe( 1 === $r['data']['ph']['p'] && 1 === $r['data']['ph']['t'], 'Ohne Marke bleibt Schritt 1, Antworten werden gezählt' );
$r = chat( 2, 'weiter' ); pruefe( 2 === $r['data']['ph']['p'] && false === strpos( $r['data']['a'], '[[' ), 'Marke setzt Schritt 2 und wird entfernt' );
$r = chat( 2, 'ok' ); pruefe( 3 === $r['data']['ph']['p'], 'Schritt 3' );
$r = chat( 2, 'fertig' ); pruefe( 4 === $r['data']['ph']['p'] && 1 === $r['data']['ph']['fq'] && 0 === $r['data']['ph']['end'], 'Schritt 4: Abschlussfrage gestellt, Sitzung noch offen' );
pruefe( false !== strpos( end( $GLOBALS['MXT_SYSTEM'] ), 'ohne Frage dazu' ) && false !== strpos( end( $GLOBALS['MXT_SYSTEM'] ), 'morgen oder später' ), 'Prompt verbietet die Frage zu morgen' );
$r = chat( 2, 'Mir ist etwas schwindelig' );
pruefe( 1 === $r['data']['ph']['end'] && false !== strpos( end( $GLOBALS['MXT_SYSTEM'] ), 'antwortet auf deine Abschlussfrage' ), 'Antwort auf die Abschlussfrage geht auf die Person ein und beendet die Sitzung' );
$r = chat( 2, 'noch was' ); pruefe( ! empty( $r ) && false === $r['success'], 'Nach dem Ende keine weitere Antwort' );

// Neues Gespräch setzt zurück, freies Gespräch hat keine Schritte
$_POST = array( 'k' => '2' ); foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxdz_neu'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $n = $e->payload; } }
pruefe( 1 === $n['data']['ph']['p'] && 0 === $n['data']['ph']['end'], 'Neues Gespräch beginnt wieder bei Schritt 1' );
$r = chat( 'f', 'Hallo' ); pruefe( false === $r['success'], 'Freies Gespräch wird abgelehnt' );

// Neue Runde: Gespräch der alten Runde wird abgelegt, die neue beginnt leer
if ( ! defined( 'HOUR_IN_SECONDS' ) ) { define( 'HOUR_IN_SECONDS', 3600 ); }
$tage = array(); for ( $n = 1; $n <= 7; $n++ ) { $tage[] = '2026-11-0' . $n; } $S = mxdz_state(); $S[2]['d'] = $tage; update_user_meta( 1, 'mxdz_s', $S );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Ja.' ); chat( 2, 'Runde eins' );
$_POST = array( 'i' => '2', 'act' => 'runde' ); foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxdz_save'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $n = $e->payload; } }
$c = mxdz_get( 'mxdz_chat' ); $ab = mxdz_get( 'mxdz_ablage' );
pruefe( 1 === $n['data']['r'] && empty( $c['2'] ) && 'Runde eins' === $ab[2][1][0]['t'], 'Neue Runde beginnt frisch, das alte Gespräch liegt in der Ablage' );
pruefe( strpos( $h, 'data-p="weg"><div class="mxdz-2">' ) > 0, 'Lehrplan beginnt mit den Stufen' );

// Seit 1.769.0: Stufen 10 bis 15 (Grundkurs bis 10, Vertiefung 11 bis 15), klare Antworten
pruefe( 15 === count( mxdz_stufen() ) && 15 === count( mxdz_ziele() ), 'fünfzehn Stufen mit Zielen' );
$ok = true; foreach ( mxdz_stufen() as $i => $x ) { if ( count( $x ) < 4 || '' === trim( $x[3] ) ) { $ok = false; } }
pruefe( $ok, 'jede Stufe hat eine Einstiegsfrage' );
$ok = true; foreach ( mxdz_stufen() as $i => $x ) { if ( $i >= 10 && ( false === strpos( $x[3], 'Beispiel' ) && false === strpos( $x[3], 'zum Beispiel' ) ) ) { $ok = false; } }
pruefe( $ok, 'Stufen ab 10: Einstiegsfrage nennt Antwortart und Beispiel' );
pruefe( false !== strpos( mxdz_charakter(), 'ANTWORT-KLARHEIT' ) && false !== strpos( mxdz_charakter(), 'nichts bemerkt' ), 'Cognitus nennt Antwortart und Beispiel' );

if ( $fehler ) { echo "FEHLER (" . count( $fehler ) . " von $zahl):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Cognitus-Abschluss, $zahl Prüfungen)\n";
