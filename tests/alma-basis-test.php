<?php
/**
 * Prüfung für Alma Basis (Wissen als Basis, Fundament, Prüfstein, Zahlen, Nachprüfung). Aufruf (Kommandozeile, ohne WordPress):
 *   php tests/alma-basis-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'current_time' ) ) { function current_time( $t ) { return 'timestamp' === $t ? $GLOBALS['MXT_NOW'] : gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] ); } }
if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s ) { return $s; } }
require __DIR__ . '/../modules/88-beobachter.php';
require __DIR__ . '/../modules/106-beobachter-neu.php';
require __DIR__ . '/../modules/71-transformation.php';
require __DIR__ . '/../modules/72c-alma-erkl.php';
require __DIR__ . '/../modules/72b-alma-basis.php';
require __DIR__ . '/../modules/72-transformation-weg.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

// Wissen als Basis
$w = mxab_wissen_prompt();
pruefe( false !== strpos( $w, 'Du bist nicht dein Ego' ) && false !== strpos( $w, 'Das Rad mit den 12 Kammern' ), 'Wissen enthält Ego und Rad' );
pruefe( false !== strpos( $w, 'Zurück ins Herz' ) && false !== strpos( $w, 'Programm oder Eingabe' ), 'Wissen enthält die Stimmen im Kopf' );
pruefe( false !== strpos( $w, 'Was sind Glaubenssätze' ) && false !== strpos( $w, 'Was ist ein Trigger' ), 'Wissen enthält Glaubenssätze und Trigger' );
pruefe( false !== strpos( $w, 'Urangst' ) && false === strpos( $w, '<' ), 'Wissen ist reiner Text mit der Urangst' );
$f = apply_filters_test( 'mxam_prompt', 'X', 'alma', false ); 
function apply_filters_test( $n, $t, $b, $k ) { foreach ( $GLOBALS['MXT_HOOKS'][ $n ] ?? array() as $cb ) { $t = $cb( $t, $b, $k ); } return $t; }
$f = apply_filters_test( 'mxam_prompt', 'X', 'alma', false );
pruefe( 0 === strpos( $f, 'X' ) && strlen( $f ) > 5000, 'Filter hängt das Wissen an Almas Prompt' );
pruefe( 'X' . mxab_beobachter_regel() === apply_filters_test( 'mxam_prompt', 'X', 'alma', true ) && 'X' === apply_filters_test( 'mxam_prompt', 'X', 'luna', false ), 'Kurzer Prompt bekommt nur die Beobachter-Regel, andere Begleiter bleiben unberührt' );
pruefe( false !== strpos( apply_filters_test( 'mxam_prompt', 'X', 'alma', false ), 'Der Beobachter ist kein Aspekt' ), 'Beobachter-Regel im vollen Prompt' );

// Programm
$alle = mxtf_sitzungen(); $ids = array_keys( $alle ); $pr = mxtf_programm();
pruefe( 'start' === $pr[0]['id'] && 'selbstwert' === $pr[1]['id'] && 'pruefstein1' === $pr[2]['id'], 'Reihenfolge seit 1.892.0: Ankommen, Selbstwert, Prüfstein 1 (Fundament, Gefühle und Anteile stehen im Grundkurs)' );
pruefe( ! in_array( 'fundament', array_column( $pr, 'id' ), true ) && ! in_array( 'anteile', array_column( $pr, 'id' ), true ), 'Fundament und Anteile stehen nicht mehr im Lehrplan' );
$ha = array(); foreach ( mxtf_programm_alt() as $m ) { foreach ( $m['sitzungen'] as $s ) { $ha[ $s['id'] ] = $s; } }
pruefe( isset( $ha['f-modell'], $ha['rebell'], $ha['narzissmus'] ), 'Die früheren Sitzungen bleiben als Inhalt erhalten' );
pruefe( isset( $alle['pruef-1'], $alle['pruef-2'], $alle['pruef-3'], $alle['abschluss'] ), 'Prüfsteine und Abschluss sind da' );
foreach ( array( 'beziehung', 'arbeit', 'identitaet', 'zukunft', 'maennlich' ) as $m ) { pruefe( in_array( $m, array_column( $pr, 'id' ), true ), 'Modul ' . $m ); }
$ohne = array(); foreach ( $alle as $id => $s ) { if ( 'sitzung' === $s['typ'] && '' === $s['erkl'] ) { $ohne[] = $id; } }
pruefe( ! $ohne, 'Jede Sitzung hat einen Erklärtext, es fehlen: ' . implode( ',', $ohne ) );
$alt = ''; foreach ( mxab_erkl() as $e ) { $alt .= $e[0] . $e[1]; }
pruefe( ! preg_match( '/Jonathan|Vietnam|Graz|Nicki|Ehemann/u', $alt ), 'Erklärtexte nennen keine bestimmte Person' );
$st = mxtf_schritte_roh( array( 'id' => 'x', 'titel' => 'T', 'typ' => 'sitzung', 'impuls' => '?', 'erkl' => '', 'fokus' => '' ), false, array() );
pruefe( 15 === count( $st ) && 'asp' === $st[5][0], 'Erstsitzung hat den Aspekt-Schritt nach der Herkunft' );
pruefe( 5 === count( mxtf_schritte_roh( $ha['f-modell'], false, array() ) ), 'Fundament-Sitzung hat fünf Schritte' );
pruefe( false !== strpos( mxtf_loes_hinweis( 'asp' ), 'Gegenpol' ), 'Alma bekommt für den Aspekt-Schritt einen Auftrag' );

// Zahlen
$w1 = mxab_zahlen_parse( 'Selbstwert 4, Beziehungen und Grenzen 6, Loslassen und Verlustangst 3, Ängste und Zukunft 7, Kindheit und Familie 5, Geld und Arbeit 8' );
pruefe( 6 === count( $w1 ) && 4 === $w1['selbstwert'] && 8 === $w1['geld'] && 3 === $w1['loslassen'], 'Zahlen aus dem Text gelesen' );
pruefe( 2 === count( mxab_zahlen_parse( "Selbstwert 3\nKindheit 5\nhallo" ) ), 'Zeilenweise Zahlen' );

// Ende: Startwert, Prüfstein, Nachprüfung
$p = array( 'done' => array(), 'wdh' => array(), 'task' => array(), 'neu' => array() );
mxab_nach_ende( $p, 'ankommen', $alle['ankommen'], array( 'ans' => array( 'a1' => 'Selbstwert 4, Kindheit 6, Geld 5' ) ), true );
$s = mxab_start(); pruefe( 4 === ( $s['w']['selbstwert'] ?? 0 ), 'Startwert gespeichert' );
mxab_nach_ende( $p, 'pruef-1', $alle['pruef-1'], array( 'ans' => array( 'q1' => 'Selbstwert 6, Kindheit 7, Geld 6' ) ), true );
$l = mxab_letzte(); pruefe( 6 === ( $l['w']['selbstwert'] ?? 0 ), 'Prüfstein gespeichert' );
mxab_nach_ende( $p, 'vergleichen', $alle['vergleichen'], array( 'ans' => array() ), true );
pruefe( isset( $p['np']['vergleichen'] ) && $p['np']['vergleichen'] - $GLOBALS['MXT_NOW'] === 14 * DAY_IN_SECONDS, 'Gelöstes Thema kommt nach 14 Tagen zur Nachprüfung' );
mxab_nach_ende( $p, 'vergleichen', $alle['vergleichen'], array( 'ans' => array() ), true );
pruefe( $p['np']['vergleichen'] - $GLOBALS['MXT_NOW'] === 28 * DAY_IN_SECONDS, 'Zweite Nachprüfung vier Wochen später' );
mxab_nach_ende( $p, 'vergleichen', $alle['vergleichen'], array( 'ans' => array() ), true );
pruefe( ! isset( $p['np']['vergleichen'] ), 'Danach keine weitere Nachprüfung' );
mxab_nach_ende( $p, 'f-modell', $ha['f-modell'], array( 'ans' => array() ), true );
pruefe( ! isset( $p['np']['f-modell'] ), 'Fundament wird nicht nachgeprüft' );

// Gedächtnis: der Kurs mit allen Runden pro Sitzung
$uid = get_current_user_id();
update_user_meta( $uid, 'mxtf_chats', array( 'kein-selbstbewusstsein' => array( array( 't' => 'Das Modell', 'ts' => 1700000000, 'msgs' => array( array( 'r' => 'u', 't' => 'Hallo eins' ), array( 'r' => 'a', 't' => 'Antwort eins' ) ) ), array( 't' => 'Das Modell', 'ts' => 1700100000, 'msgs' => array( array( 'r' => 'u', 't' => 'Hallo zwei' ) ) ) ) ) );
$si = mxab_sitzungen_items(); $fm = null; foreach ( $si as $x ) { if ( false !== strpos( $x['h'], 'Hallo eins' ) ) { $fm = $x; } }
pruefe( count( $si ) === count( $alle ), 'Alle Sitzungen stehen im Kurs, auch ungemachte' );
pruefe( $fm && false !== strpos( $fm['h'], 'Hallo zwei' ) && false !== strpos( $fm['h'], 'Runde 2 von 2' ) && false !== strpos( $fm['h'], 'Modul 2 von' ), 'Sitzung zeigt alle Runden mit Datum und Modul' );
pruefe( $fm && 0 === strpos( $fm['g'], '2. ' ), 'Gruppe ist das Modul mit Nummer' );
pruefe( empty( mxab_gespraeche_items( 80, true ) ), 'Freie Gespräche sind getrennt, Sitzungen tauchen dort nicht auf' );

// Kurs mit Menü links
$kw = mxab_kurs_wrap( 'kein-selbstbewusstsein', '<p>INHALT</p>' );
pruefe( false !== strpos( $kw, 'mxab-kl' ) && false !== strpos( $kw, '<p>INHALT</p>' ) && substr_count( $kw, 'mxab-ks' ) >= count( $alle ), 'Kurs-Menü links mit allen Sitzungen, Inhalt rechts' );
pruefe( 1 === preg_match( '/mxab-ks on" href="[^"]*kein-selbstbewusstsein/', $kw ), 'Aktive Sitzung ist markiert' );

// Aspekt- und Ego-Abläufe
$ra = mxtf_schritte( $ha['rebell'], false, array() ); $ta = implode( ' ', array_map( function ( $x ) { return $x[1] . ' ' . $x[2]; }, $ra ) );
pruefe( count( $ra ) === 10 && false === strpos( $ta, 'Welcher Aspekt spricht' ), 'Aspekt-Sitzung: 10 Schritte, keine Frage nach dem Aspekt' );
pruefe( false !== strpos( $ta, 'Gegenpol' ) && false !== strpos( $ta, 'Beobachter steht für sich' ), 'Aspekt-Sitzung hat Gegenpol und Beobachter' );
$re = mxtf_schritte( $ha['narzissmus'], false, array() ); $te = implode( ' ', array_map( function ( $x ) { return $x[2]; }, $re ) );
pruefe( count( $re ) === 9 && false === strpos( $te, 'Aspekt spricht' ), 'Ego-Muster: 9 Schritte ohne Aspekt-Frage' );
pruefe( 'Aufgabe' !== '' && count( mxtf_schritte( $ha['rebell'], true, array() ) ) > 10, 'Wiederholung bleibt der bisherige Ablauf' );
if ( ! function_exists( 'wp_nonce_field' ) ) { function wp_nonce_field() { return ''; } }
if ( ! function_exists( 'wp_create_nonce' ) ) { function wp_create_nonce() { return 'n'; } }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $s ) { return htmlspecialchars( (string) $s ); } }
if ( ! function_exists( 'selected' ) ) { function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected' : ''; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $p = '' ) { return 'https://x.test/' . $p; } }
$fo = mxab_sitzung_formular( 'vergleichen' );
pruefe( false !== strpos( $fo, 'name="sz"' ) && false !== strpos( $fo, 'f_sit' ), 'Formular unter der Sitzung' );
pruefe( '' === mxab_sitzung_formular( 'ankommen' ) && false !== strpos( $fo, 'mxab_feldhilfe' ), 'Kein Formular bei Ankommen, Hilfe-Knopf im Formular' );

if ( $fehler ) { echo "FEHLER (" . count( $fehler ) . " von $zahl):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Alma Basis, $zahl Prüfungen)\n";
