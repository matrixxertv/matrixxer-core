<?php
/**
 * Prüfung für den flexiblen Wandel-Weg (Sprünge, Zurückstellen, Vorschläge). Aufruf (Kommandozeile, ohne WordPress):
 *   php tests/wandel-flex-test.php
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'current_time' ) ) { function current_time( $t ) { return 'timestamp' === $t ? $GLOBALS['MXT_NOW'] : gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] ); } }
// Kleines Programm als Ersatz für den echten Plan
function mxtf_programm() { return array(
	array( 'id' => 'start', 'titel' => 'Ankommen', 'sitzungen' => array( array( 'id' => 'ankommen', 'typ' => 'ankommen', 'titel' => 'Wo stehe ich?' ) ) ),
	array( 'id' => 'selbstwert', 'titel' => 'Selbstwert', 'sitzungen' => array( array( 'id' => 'vergleichen', 'typ' => 'sitzung', 'titel' => 'Vergleichen' ), array( 'id' => 'staerken', 'typ' => 'link', 'titel' => 'Stärken sammeln' ), array( 'id' => 'geliebt', 'typ' => 'positiv', 'titel' => 'Ich bin geliebt' ) ) ),
); }
function mxtf_sitzungen() { $a = array(); foreach ( mxtf_programm() as $m ) { foreach ( $m['sitzungen'] as $s ) { $s['modul'] = $m['titel']; $a[ $s['id'] ] = $s; } } return $a; }
function mxtf_url_sitzung( $id ) { return '/app/?ansicht=transformation&v=sitzung&sz=' . $id; }
require __DIR__ . '/../modules/72a-wandel-flex.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

// Themenliste: nur echte Sitzungen, keine Links und kein Ankommen
$l = mxfx_liste();
pruefe( false !== strpos( $l, 'vergleichen = Vergleichen' ) && false !== strpos( $l, 'geliebt = Ich bin geliebt' ), 'Liste enthält die wählbaren Themen' );
pruefe( false === strpos( $l, 'staerken' ) && false === strpos( $l, 'ankommen' ), 'Liste enthält keine Links und kein Ankommen' );
pruefe( false !== strpos( mxfx_prompt(), '[[SPRUNG:id]]' ) && false !== strpos( mxfx_prompt(), '{{NAME}}' ), 'Prompt nennt die Marke und den Namensplatzhalter' );
pruefe( false !== strpos( mxfx_prompt(), 'Rückgrat' ), 'Prompt: Plan bleibt Rückgrat' );

// Sprung-Marke
$t = "Das klingt nach Vergleichen. Magst du das vorziehen?\n\n[[SPRUNG:vergleichen]]"; $sp = mxfx_sprung_extrahieren( $t );
pruefe( $sp && 'vergleichen' === $sp['id'] && 'Vergleichen' === $sp['titel'], 'Sprung wird erkannt' );
pruefe( false === strpos( $t, '[[' ) && 0 === strpos( $t, 'Das klingt nach' ), 'Marke wird aus dem Text entfernt' );
$t = 'Nur Text [[SPRUNG:gibtesnicht]]'; $sp = mxfx_sprung_extrahieren( $t );
pruefe( null === $sp && false === strpos( $t, '[[' ), 'Unbekannte id: kein Knopf, Marke trotzdem entfernt' );
$t = 'Link [[SPRUNG:staerken]]'; pruefe( null === mxfx_sprung_extrahieren( $t ), 'Link-Einträge sind kein Sprungziel' );
$t = 'A [[SPRUNG:geliebt]] B [[SPRUNG:vergleichen]]'; $sp = mxfx_sprung_extrahieren( $t );
pruefe( 'geliebt' === $sp['id'] && false === strpos( $t, '[[' ), 'Mehrere Marken: erste zählt, alle weg' );
$t = 'Ganz normal [[TRIGGER:abc]]'; mxfx_sprung_extrahieren( $t );
pruefe( false !== strpos( $t, '[[TRIGGER:abc]]' ), 'Andere Marken bleiben für die Tagesseite stehen' );
pruefe( false !== strpos( mxfx_sprung_html( array( 'id' => 'vergleichen' ) ), 'sz=vergleichen' ) && '' === mxfx_sprung_html( array( 'id' => 'xyz' ) ), 'Knopf-HTML nur für bekannte Themen' );

// Zurückstellen: 7 Tage, nicht für Erledigtes
$jetzt = $GLOBALS['MXT_NOW'];
pruefe( mxfx_ist_geparkt( array( 'done' => array(), 'park' => array( 'a' => $jetzt - 3 * DAY_IN_SECONDS ) ), 'a' ), 'Nach 3 Tagen noch zurückgestellt' );
pruefe( ! mxfx_ist_geparkt( array( 'done' => array(), 'park' => array( 'a' => $jetzt - 8 * DAY_IN_SECONDS ) ), 'a' ), 'Nach 8 Tagen wieder in der Reihenfolge' );
pruefe( ! mxfx_ist_geparkt( array( 'done' => array( 'a' => array() ), 'park' => array( 'a' => $jetzt ) ), 'a' ), 'Erledigtes zählt nicht als zurückgestellt' );
pruefe( ! mxfx_ist_geparkt( array( 'done' => array(), 'park' => array() ), 'a' ), 'Nicht zurückgestellt ohne Eintrag' );

// Einhängen in den bestehenden Code
$q = function ( $f ) { return file_get_contents( __DIR__ . '/../' . $f ); };
$w = $q( 'modules/72-transformation-weg.php' ); $c = $q( 'modules/71-transformation.php' );
pruefe( false !== strpos( $w, "'park' => array() )" ), 'Fortschritt kennt die Liste zurückgestellter Themen' );
pruefe( false !== strpos( $w, 'mxfx_ist_geparkt( $p, $id )' ), 'Reihenfolge überspringt zurückgestellte Themen' );
pruefe( false !== strpos( $w, 'mxfx_start_html' ) && false !== strpos( $w, 'mxfx_start_knoepfe' ) && false !== strpos( $w, 'mxfx_park_zeile' ), 'Startbildschirm und laufende Sitzung haben die Knöpfe' );
pruefe( false !== strpos( $w, 'mxfx_vorschlag_html' ), 'Mein Weg zeigt die Vorschläge' );
pruefe( false !== strpos( $w, 'mxfx_sprung_extrahieren( $reply )' ) && false !== strpos( $w, '\'sprung\' => $sp' ), 'Sitzungs-Chat verarbeitet die Sprung-Marke' );
pruefe( false !== strpos( $c, 'mxfx_prompt()' ) && false !== strpos( $c, 'mxfx_sprung_extrahieren( $r[1] )' ), 'Freies Gespräch: Prompt und Sprung-Marke' );
pruefe( substr_count( $c, '$aus' ) >= 3, 'Freies Gespräch: beide Antwortwege nutzen dieselbe Ausgabe' );
$m = $q( 'modules.php' ); pruefe( false !== strpos( $m, "'slug'=>'wandel-flex'" ), 'Modul ist in modules.php eingetragen' );

// Größe des Zusatz-Prompts
pruefe( mb_strlen( mxfx_prompt() ) < 6000, 'Zusatz-Prompt zu lang: ' . mb_strlen( mxfx_prompt() ) );

echo $fehler ? "FEHLER (" . count( $fehler ) . " von $zahl):\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK (Wandel flexibel, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
