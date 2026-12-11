<?php
/**
 * Prüfung für Erwachen mit Cognitus seit 1.775.0: Voraussetzung Dissoziations-Grundkurs, Start, Antwortart, Antwort-Knöpfe, Prompt.
 *   php tests/erwachen-voraussetzung-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'plugins_url' ) ) { function plugins_url( $p = '', $f = '' ) { return 'https://x.test/' . $p; } }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $s ) { return htmlspecialchars( (string) $s ); } }
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
define( 'MXC_FILE', __FILE__ );
$GLOBALS['MXT_ANTWORTEN'] = array(); $GLOBALS['MXT_SYSTEM'] = array();
function mxw_claude( $sys, $msgs, $max = 0, $z = '' ) { $GLOBALS['MXT_SYSTEM'][] = $sys; return array( true, array_shift( $GLOBALS['MXT_ANTWORTEN'] ) ); }
function mxp_ok() { return true; }
require __DIR__ . '/../modules/127-cognitus.php';
require __DIR__ . '/../modules/130-dissoziation-kurs.php';
require __DIR__ . '/../modules/129-erwachen.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
function ew( $act, $post ) { $_POST = $post; foreach ( $GLOBALS['MXT_HOOKS'][ 'wp_ajax_mxew_' . $act ] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { return $e->payload; } } return null; }

// Nicht-Admin ohne Kurs: Tor statt Kurs, Handler gesperrt
$GLOBALS['MXT_ADMIN'] = false;
pruefe( ! mxew_frei(), 'ohne Kurs nicht frei' );
$h = mxew_html();
pruefe( false !== strpos( $h, 'Erwachen öffnet nach dem Dissoziations-Kurs' ) && false !== strpos( $h, '0 von 10' ), 'Tor mit Stand 0 von 10' );
pruefe( false === strpos( $h, 'mxew-ch' ) && false === strpos( $h, 'data-p="start"' ), 'Tor zeigt den Kurs nicht' );
$r = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'f' ) );
pruefe( $r && ! $r['success'], 'Gespräch gesperrt ohne Kurs' );
$r = ew( 'save', array( 'i' => 1, 'act' => 'tag', 'date' => '2026-12-11', 'off' => 0 ) );
pruefe( $r && ! $r['success'], 'Praxis-Tag gesperrt ohne Kurs' );

// Neun von zehn Stufen: noch gesperrt
$S = array(); for ( $i = 1; $i <= 9; $i++ ) { $S[ $i ] = array( 'r' => 1, 'd' => array() ); }
update_user_meta( 1, 'mxdz_s', $S );
pruefe( ! mxew_frei() && false !== strpos( mxew_html(), '9 von 10' ), 'neun von zehn reicht nicht' );

// Alle zehn: frei
$S[10] = array( 'r' => 1, 'd' => array() ); update_user_meta( 1, 'mxdz_s', $S );
pruefe( mxew_frei(), 'zehn Stufen: frei' );
$h = mxew_html();
pruefe( false !== strpos( $h, 'data-p="start"' ) && false !== strpos( $h, 'So läuft es' ) && false !== strpos( $h, 'Die wichtigsten Wörter' ), 'Start mit So läuft es und Wörtern' );
pruefe( false !== strpos( $h, 'Abdriften ist die Übung' ) && false !== strpos( $h, 'Anfangs wirkt es lauter' ), 'Hinweise Abdriften und lauter' );
pruefe( false !== strpos( $h, 'Beobachter:' ) && false !== strpos( $h, 'Rolle:' ) && false !== strpos( $h, 'Vorliebe:' ), 'Wörter mit Begriff davor' );
pruefe( false !== strpos( $h, 'Erklär das einfacher' ) && false !== strpos( $h, 'mxew-ch' ), 'Antwort-Knöpfe vorhanden' );
pruefe( false === stripos( $h, 'ärztlich' ) && false === stripos( $h, 'Arzt' ), 'keine Arzt-Hinweise' );

// Admin ist immer frei
$GLOBALS['MXT_ADMIN'] = true; update_user_meta( 1, 'mxdz_s', array() );
pruefe( mxew_frei(), 'Admin immer frei' );

// Einstiegsfragen: Antwortart, Beispiel, nichts bemerkt
$ok = true; foreach ( mxew_stufen() as $i => $x ) { if ( false === strpos( $x[3], 'Beispiel' ) || false === strpos( $x[3], '„' ) ) { $ok = false; } }
pruefe( $ok, 'jede Einstiegsfrage nennt ein Beispiel' );
pruefe( false === strpos( mxew_stufen()[2][1], 'Tochter, Partnerin, Chefin, Helferin' ), 'Stufe 2 geschlechtsneutral' );
pruefe( false !== strpos( mxew_stufen()[5][2], 'Wer ist da, dem es etwas ausmacht' ), 'Stufe 5 erklärt „Wem ist das nicht egal“' );

// Prompt: Antwort-Klarheit, Knöpfe, Erdung, Notizen
update_user_meta( 1, 'mxew_note', array( 1 => 'Der lauteste Gedanke war: ich bin zu langsam.' ) );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Antwort.' );
$r = ew( 'chat', array( 'msg' => 'Es wird mir zu viel, ich brauche die Erdung.', 'k' => '1' ) );
$sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( $r && $r['success'], 'Gespräch klappt für Admin' );
pruefe( false !== strpos( $sys, 'ANTWORT-KLARHEIT' ) && false !== strpos( $sys, 'ANTWORT-KNÖPFE' ), 'Prompt: Antwort-Klarheit und Knöpfe' );
pruefe( false !== strpos( $sys, '5-4-3-2-1' ) && false !== strpos( $sys, 'Auszeit von ein bis drei Tagen' ), 'Prompt: Erdung und Auszeit' );
pruefe( false !== strpos( $sys, 'ich bin zu langsam' ), 'Prompt: Erkenntnis-Notiz kommt an' );

// Seit 1.776.0: Woche 0, Kompass, Halt und Bemerken, Experimente, Ablauf im Prompt
$h = mxew_html();
pruefe( false !== strpos( $h, 'data-t="w0"' ) && false !== strpos( $h, 'Start-Woche' ) && false !== strpos( $h, 'data-t="kurs"' ) && false !== strpos( $h, 'data-p="kurs"' ) && false !== strpos( $h, 'Sieben Entdeckungen' ) && false !== strpos( $h, 'Der blinde Fleck' ), 'Start-Woche und Kurs als Reiter' );
pruefe( 7 === count( mxew_woche0() ) && '' === mxew_woche0()[7][2], 'sieben Entdeckungen, die letzte ist die Auswertung' );
pruefe( false !== strpos( $h, 'Wie geht es dir gerade?' ) && false !== strpos( $h, 'Zustand wählen' ), 'Zustands-Kompass als Auswahl' );
pruefe( false !== strpos( $h, 'Halt heute' ) && false !== strpos( $h, 'data-hh' ) && false !== strpos( $h, 'select' ), 'Halt und Bemerken als Auswahl' );
pruefe( false !== strpos( mxew_stufen()[7][2], 'Blinder Fleck' ) && false !== strpos( mxew_stufen()[7][2], 'Nicht-Tun' ), 'Stufe 7 mit Experimenten' );
pruefe( false !== strpos( mxew_stufen()[9][2], 'Einschlaf-Zeuge' ), 'Stufe 9 mit Einschlaf-Zeuge' );
pruefe( false !== strpos( $h, 'Mit Cognitus besprechen' ), 'Erkenntnisse: Besprechen-Knopf' );
// Woche 0 abhaken und zurück
$_POST = array( 'n' => 3 ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && $r['success'] && 1 === $r['data']['an'] && isset( mxew_get( 'mxew_w0' )[3] ), 'Entdeckung abhaken' );
$_POST = array( 'n' => 7 ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && ! $r['success'], 'Auswertung lässt sich nicht abhaken' );
// Halt eintragen
$off = 60; $dt = gmdate( 'Y-m-d', time() + $off * 60 );
$_POST = array( 'h' => 4, 'b' => 7, 'date' => $dt, 'off' => $off ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_halt'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && $r['success'] && 4 === mxew_halt_daten()[ $dt ]['h'] && 7 === mxew_halt_daten()[ $dt ]['b'], 'Halt und Bemerken gespeichert' );
$_POST = array( 'h' => 4, 'b' => 7, 'date' => '2001-01-01', 'off' => $off ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_halt'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && ! $r['success'], 'falsches Datum wird abgelehnt' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Ich habe die sieben Entdeckungen gemacht. Was fällt dir auf, und wo soll ich starten?', 'k' => 'f' ) );
$sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'ABLAUF EINER SITZUNG' ) && false !== strpos( $sys, 'SIEBEN ENTDECKUNGEN' ) && false !== strpos( $sys, 'ZUSTANDS-KOMPASS' ), 'Prompt: Ablauf, Entdeckungen, Kompass' );
pruefe( false !== strpos( $sys, 'HALT UND BEMERKEN' ) && false !== strpos( $sys, 'Halt 4 von 10, 7x bemerkt' ), 'Prompt: Halt und Bemerken kommen an' );

// Seit 1.777.0: Erwachen mit 15 Stufen (Herz-Anker, drei Hintertüren, Nicht mehr nähren, Stabil bleiben)
pruefe( 15 === count( mxew_stufen() ), 'Erwachen hat 15 Stufen' );
pruefe( array( 'Der Herz-Anker', 'Der Nullpunkt', 'Die Spiegel-Inversion', 'Der unmanifeste Pointer', 'Nicht mehr nähren', 'Stabil bleiben' ) === array_map( function ( $i ) { return mxew_stufen()[ $i ][0]; }, range( 10, 15 ) ), 'Titel der Stufen 10 bis 15' );
$ok = true; foreach ( mxew_stufen() as $i => $x ) { if ( count( $x ) < 4 || false === strpos( $x[3], 'Beispiel' ) ) { $ok = false; } }
pruefe( $ok, 'alle 15 Einstiegsfragen mit Beispiel' );
require_once __DIR__ . '/../modules/140-lehrplan-ueberschriften.php';
$d = mxlp_daten(); pruefe( isset( $d['erwachen'] ) && 6 === count( $d['erwachen'] ) && 15 === array_sum( array_map( function ( $c ) { return count( $c[1] ); }, $d['erwachen'] ) ), 'Lehrplan: sechs Kapitel mit allen 15 Stufen' );
$h = mxew_html(); pruefe( false !== strpos( $h, 'Es gibt 15 Stufen' ) && false === strpos( $h, 'in neun Stufen' ), 'Texte nennen 15 Stufen' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Hallo', 'k' => '11' ) ); $sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'Aktuell ist Stufe 11' ) && false !== strpos( $sys, 'Der Nullpunkt' ) && false !== strpos( $sys, 'in 15 Stufen' ), 'Prompt führt durch Stufe 11 von 15' );
pruefe( false === stripos( implode( ' ', array_map( function ( $x ) { return $x[1] . $x[2]; }, array_slice( mxew_stufen(), 9 ) ) ), 'ärztlich' ), 'keine Arzt-Hinweise in den neuen Stufen' );

if ( $fehler ) { echo "FEHLER (" . count( $fehler ) . " von $zahl):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Erwachen Voraussetzung, $zahl Prüfungen)\n";
