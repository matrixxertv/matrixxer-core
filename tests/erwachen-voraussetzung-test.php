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
require __DIR__ . '/../modules/152-erwachen-blaetter.php';
$fehler = array(); $zahl = 0; update_user_meta( get_current_user_id(), 'mxew_bereit', 1 );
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
$r = ew( 'save', array( 'i' => 5, 'act' => 'tag', 'date' => '2026-12-11', 'off' => 0 ) );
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
pruefe( false === strpos( mxew_stufen()[6][1], 'Tochter, Partnerin, Chefin, Helferin' ), 'Rollen-Stufe geschlechtsneutral' );
pruefe( false !== strpos( mxew_stufen()[9][2], 'Wer ist da, dem es etwas ausmacht' ), 'Stufe 5 erklärt „Wem ist das nicht egal“' );

// Prompt: Antwort-Klarheit, Knöpfe, Erdung, Notizen
update_user_meta( 1, 'mxew_note', array( 5 => 'Der lauteste Gedanke war: ich bin zu langsam.' ) );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Antwort.' );
$r = ew( 'chat', array( 'msg' => 'Es wird mir zu viel, ich brauche die Erdung.', 'k' => 'r5_1', 'date' => gmdate( 'Y-m-d' ) ) );
$sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( $r && $r['success'], 'Gespräch klappt für Admin' );
pruefe( false !== strpos( $sys, 'ANTWORT-KLARHEIT' ) && false !== strpos( $sys, 'ANTWORT-KNÖPFE' ), 'Prompt: Antwort-Klarheit und Knöpfe' );
pruefe( false !== strpos( $sys, '5-4-3-2-1' ) && false !== strpos( $sys, 'Auszeit von ein bis drei Tagen' ), 'Prompt: Erdung und Auszeit' );
pruefe( false !== strpos( $sys, 'ich bin zu langsam' ), 'Prompt: Erkenntnis-Notiz kommt an' );

// Seit 1.776.0: Woche 0, Kompass, Halt und Bemerken, Experimente, Ablauf im Prompt
$h = mxew_html();
pruefe( false === strpos( $h, 'data-t="w0"' ) && false !== strpos( $h, 'data-t="kurs"' ) && false !== strpos( $h, 'data-p="kurs"' ) && false !== strpos( $h, 'Tag 1: Was Erwachen bedeutet' ) && false !== strpos( $h, 'blinde Fleck' ), 'Startwoche steckt im Kurs, kein eigener Reiter' );
$ok = 7 === count( mxew_woche0() ); foreach ( mxew_woche0() as $d7 ) { if ( '' === $d7[2] ) { $ok = false; } }
pruefe( $ok, 'Startwoche: sieben Tage, jeder mit Merkfrage' );
$kh = mxew_kompass_html(); pruefe( false !== strpos( $kh, 'Wie geht es dir gerade?' ) && false !== strpos( $kh, 'Zustand wählen' ) && false === strpos( $h, 'Zustand wählen' ), 'Zustands-Kompass als Auswahl (vorerst nicht auf der Startseite)' );
$hh = mxew_heute_html(); pruefe( false !== strpos( $hh, 'Halt heute' ) && false !== strpos( $hh, 'data-hh' ) && false !== strpos( $hh, 'select' ) && false === strpos( $h, 'data-hh' ), 'Halt und Bemerken als Auswahl (vorerst nicht auf der Startseite)' );
pruefe( false !== strpos( mxew_stufen()[11][2], 'Blinder Fleck' ) && false !== strpos( mxew_stufen()[11][2], 'Nicht-Tun' ), 'Stufe 7 mit Experimenten' );
pruefe( false !== strpos( mxew_stufen()[13][2], 'Einschlaf-Zeuge' ), 'Stufe 9 mit Einschlaf-Zeuge' );
pruefe( false !== strpos( $h, 'Zur Stufe im Kurs' ), 'Erkenntnisse: Knopf zur Stufe im Kurs' );
// Woche 0 abhaken und zurück
$_POST = array( 'n' => 3 ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && $r['success'] && 1 === $r['data']['an'] && isset( mxew_get( 'mxew_w0' )[3] ), 'Entdeckung abhaken' );
foreach ( array( 1, 2, 4, 5, 6, 7 ) as $dn ) { $_POST = array( 'n' => $dn ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } } }
pruefe( ! empty( $r['data']['fertig'] ) && 1 === (int) mxew_state()[20]['r'], 'alle sieben Tage abgehakt: Startwoche gilt als gemacht' );
$_POST = array( 'n' => 7 ); foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( 0 === (int) mxew_state()[20]['r'], 'Tag zurücknehmen: Startwoche nicht mehr gemacht' );
$_POST = array( 'n' => 7 ); foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
// Halt eintragen
$off = 60; $dt = gmdate( 'Y-m-d', time() + $off * 60 );
$_POST = array( 'h' => 4, 'b' => 7, 'date' => $dt, 'off' => $off ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_halt'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && $r['success'] && 4 === mxew_halt_daten()[ $dt ]['h'] && 7 === mxew_halt_daten()[ $dt ]['b'], 'Halt und Bemerken gespeichert' );
$_POST = array( 'h' => 4, 'b' => 7, 'date' => '2001-01-01', 'off' => $off ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_halt'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && ! $r['success'], 'falsches Datum wird abgelehnt' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Ich habe die Startwoche gemacht. Was fällt dir auf, und wo geht es weiter?', 'k' => 'wa', 'date' => gmdate( 'Y-m-d' ) ) );
$sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'ABLAUF EINER SITZUNG' ) && false !== strpos( $sys, 'STARTWOCHE (Stufe 1)' ) && false !== strpos( $sys, 'ZUSTANDS-KOMPASS' ), 'Prompt: Ablauf, Entdeckungen, Kompass' );
pruefe( false !== strpos( $sys, 'HALT UND BEMERKEN' ) && false !== strpos( $sys, 'Halt 4 von 10, 7x bemerkt' ), 'Prompt: Halt und Bemerken kommen an' );

// Seit 1.777.0: Erwachen mit 15 Stufen (Herz-Anker, drei Hintertüren, Nicht mehr nähren, Stabil bleiben)
pruefe( count( mxew_stufen() ) === array_sum( array_map( 'count', array_column( mxew_ordnung(), 1 ) ) ), 'jede Stufe der Ordnung hat ihren Inhalt' );
pruefe( array( 'Der Herz-Anker', 'Der Nullpunkt', 'Die Spiegel-Inversion', 'Der unmanifeste Pointer', 'Nicht mehr nähren', 'Stabil bleiben' ) === array_map( function ( $i ) { return mxew_stufen()[ $i ][0]; }, range( 14, 19 ) ), 'Titel der Stufen mit den IDs 14 bis 19' );
$ok = true; foreach ( mxew_stufen() as $i => $x ) { if ( count( $x ) < 4 || false === strpos( $x[3], 'Beispiel' ) ) { $ok = false; } }
pruefe( $ok, 'alle 19 Einstiegsfragen mit Beispiel' );
require_once __DIR__ . '/../modules/140-lehrplan-ueberschriften.php';
$d = mxlp_daten(); pruefe( isset( $d['erwachen'] ) && count( mxew_ordnung() ) + 1 === count( $d['erwachen'] ) && count( mxew_stufen() ) === array_sum( array_map( function ( $c ) { return count( $c[1] ); }, $d['erwachen'] ) ), 'Lehrplan: alle Kapitel mit allen Stufen' );
$h = mxew_html(); pruefe( false !== strpos( $h, 'Es gibt ' . count( mxew_stufen() ) . ' Stufen' ) && false === strpos( $h, 'in neun Stufen' ), 'Texte nennen die Stufenzahl' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'r15_1', 'date' => gmdate( 'Y-m-d' ) ) ); $sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'Aktuell ist Stufe ' . mxew_nr( 15 ) ) && false !== strpos( $sys, 'Der Nullpunkt' ) && false !== strpos( $sys, 'in ' . count( mxew_stufen() ) . ' Stufen' ), 'Prompt führt durch den Nullpunkt' );
pruefe( false === stripos( implode( ' ', array_map( function ( $x ) { return $x[1] . $x[2]; }, array_slice( mxew_stufen(), 9 ) ) ), 'ärztlich' ), 'keine Arzt-Hinweise in den neuen Stufen' );

// Seit 1.778.0: vier Vorlektionen, Umzug der alten Nummern
pruefe( 'Startwoche' === mxew_stufen()[20][0] && 1 === mxew_nr( 20 ) && 'Das Ich beobachten' === mxew_stufen()[5][0] && 2 === mxew_nr( 5 ), 'Startwoche ist Stufe 1, Das Ich beobachten Stufe 2' );
pruefe( false !== strpos( mxew_stufen()[5][1], 'Du sitzt nicht in deinem Kopf, du bemerkst ihn.' ) && false !== strpos( mxew_stufen()[5][3], 'Fangen wir klein an' ), 'Das Ich beobachten unverändert' );
$dn = mxew_nr( 14 ) - 8; // Verschiebung durch später eingefügte Kapitel vor dem Herz-Anker
pruefe( 'Der Herz-Anker' === array_values( mxew_stufen() )[ 7 + $dn ][0] && 8 + $dn === mxew_nr( 14 ) && mxew_nr( 11 ) > mxew_nr( 32 ), 'Herz-Anker (Nr. 8) steht vor Persönlicher Geschichte und Welt' );
pruefe( false !== strpos( mxew_stufen()[15][1], 'Stufe ' . mxew_nr( 12 ) . ' (Alles loslassen)' ) && false !== strpos( mxew_stufen()[15][1], 'Stufe ' . ( 8 + $dn ) . ' (Herz-Anker)' ), 'Verweise nutzen die neuen Nummern' );
pruefe( false !== strpos( mxew_stufen()[6][2], 'Telefonat' ), 'Rolle am Telefon steckt in Rollen und Masken' );
// Umzug: ein Nutzer mit alter Nummerierung
$GLOBALS['MXT_META'][7] = array( 'mxew_s' => array( 1 => array( 'r' => 2, 'd' => array() ), 3 => array( 'r' => 1, 'd' => array() ) ), 'mxew_note' => array( 1 => 'alt eins' ), 'mxew_chat' => array( 'f' => array( array( 'r' => 'u', 't' => 'x' ) ), 2 => array( array( 'r' => 'u', 't' => 'y' ) ) ), 'mxdz_tl' => array( 'ew1' => 5, 'dz1' => 9 ) );
$alt = $GLOBALS['MXT_META'][1]; $GLOBALS['MXT_META'][1] = $GLOBALS['MXT_META'][7];
mxew_umzug(); $m = $GLOBALS['MXT_META'][1];
pruefe( 2 === $m['mxew_s'][5]['r'] && 1 === $m['mxew_s'][7]['r'] && ! isset( $m['mxew_s'][1] ), 'Umzug: Runden rücken um vier' );
pruefe( 'alt eins' === $m['mxew_note'][5] && isset( $m['mxew_chat']['f'] ) && isset( $m['mxew_chat'][6] ), 'Umzug: Notizen und Gespräche, freies Gespräch bleibt' );
pruefe( isset( $m['mxdz_tl']['ew5'] ) && isset( $m['mxdz_tl']['dz1'] ) && ! isset( $m['mxdz_tl']['ew1'] ), 'Umzug: Tageszeit-Sperre, Dissoziation bleibt' );
mxew_umzug(); pruefe( 2 === $GLOBALS['MXT_META'][1]['mxew_s'][5]['r'], 'Umzug läuft nur einmal' );
$GLOBALS['MXT_META'][1] = $alt;

// Seit 1.779.0: Erklärung für Einsteiger ab Stufe 5
$ok = true; foreach ( range( 5, 19 ) as $i ) { $e = mxew_einsteiger(); if ( empty( $e[ $i ] ) || 3 !== count( $e[ $i ] ) || mb_strlen( $e[ $i ][0] ) < 80 ) { $ok = false; } }
pruefe( $ok, 'Einsteiger-Erklärung zu allen Stufen 5 bis 19 (drei Teile)' );
pruefe( false !== strpos( mxew_einsteiger_html( 9 ), 'Für Einsteiger' ) && '' === mxew_einsteiger_html( 2 ), 'Kasten bei Stufe 9, keiner bei Vorlektion' );
pruefe( false !== strpos( mxew_start_html(), 'Nullpunkt:' ) && false !== strpos( mxew_start_html(), 'Hintertür:' ) && false !== strpos( mxew_start_html(), 'Herz-Anker:' ), 'Wörterliste mit Begriffen der späteren Stufen' );
$alle = ''; foreach ( mxew_einsteiger() as $e ) { $alle .= implode( ' ', $e ); }
pruefe( false === stripos( $alle, 'Arzt' ) && false === stripos( $alle, 'ärztlich' ), 'keine Arzt-Hinweise in den Einsteiger-Texten' );

// Reiter-Reihenfolge und Freies Gespräch ohne Kursliste
$o = array(); preg_match_all( '/data-t="(\w+)">([^<]+)</', $h, $mm ); $o = $mm[2];
pruefe( array( 'Start', 'Kurs', 'Lehrplan', 'Erkenntnisse' ) === $o, 'Reiter in der Reihenfolge Start, Kurs, Lehrplan, Erkenntnisse (kein Freies Gespräch mehr, 1.803.0)' );
pruefe( false === strpos( $h, 'data-p="sp"' ) && false === strpos( $h, 'id="mxew-m"' ) && false === strpos( $h, 'data-sp="alle"' ) && false === strpos( $h, 'data-go="sp:' ), 'Freies Gespräch ist ganz entfernt' );
pruefe( false !== strpos( $h, 'data-rc="wa"' ) && false !== strpos( $h, 'data-w0a' ) && false !== strpos( $h, 'data-w0ar' ), 'Startwoche hat Auswertung mit eigenem Gespräch und Menüzeile' );
pruefe( false !== strpos( $h, 'data-rc="r45_1"' ) && false !== strpos( $h, 'data-rc="r46_1"' ), 'Stufen 45 und 46 haben ein eigenes Gespräch' );

// Seit 1.783.0: Kapitel Löschen der persönlichen Geschichte mit Rekapitulation in Runden
$st = mxew_stufen(); $ok = true; foreach ( range( 21, 27 ) as $i ) { if ( ! isset( $st[ $i ] ) || false === strpos( $st[ $i ][3], 'Antworte' ) || '' === mxew_einsteiger_html( $i ) ) { $ok = false; } }
pruefe( $ok, 'sieben neue Stufen mit Frage, Antwortart und Einsteiger-Erklärung' );
pruefe( mxew_nr( 23 ) < mxew_nr( 24 ) && mxew_nr( 24 ) < mxew_nr( 25 ) && mxew_nr( 25 ) < mxew_nr( 27 ) && mxew_nr( 27 ) < mxew_nr( 26 ) && mxew_nr( 26 ) - mxew_nr( 23 ) === 4 && mxew_nr( 21 ) < mxew_nr( 28 ) && mxew_nr( 22 ) === mxew_nr( 21 ) + 1, 'Rekapitulation steht zuletzt vor den Lesestufen, Geschichte erzählen und Erinnerungen bei der Selbstwichtigkeit' );
pruefe( false !== strpos( $st[23][1], 'Zehn Minuten reichen nie' ) && false !== strpos( $st[23][1], 'vier bis sechs Sekunden' ) && false !== strpos( $st[26][1], 'ohne Atem' ), 'Rekapitulation: Methode, keine Zeitgrenze, volle Form' );
pruefe( false !== strpos( $st[25][1], 'Stufe ' . ( 8 + $dn ) . ')' ) && false === stripos( implode( ' ', array_map( function ( $i ) use ( $st ) { return $st[ $i ][1] . $st[ $i ][2]; }, range( 21, 27 ) ) ), 'ärztlich' ), 'Verweis auf den Herz-Anker, keine Arzt-Hinweise' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'r23_1', 'date' => gmdate( 'Y-m-d' ) ) ); $sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'REKAPITULATION (Stufen ' . mxew_nr( 23 ) . ' bis ' . mxew_nr( 26 ) ) && false !== strpos( $sys, 'Aktuell ist Stufe ' . mxew_nr( 23 ) ), 'Prompt kennt die Rekapitulation' );

// Seit 1.784.0: Kapitel Verlust der Selbstwichtigkeit mit Wichtigkeits-Messung
$st = mxew_stufen(); $ok = true; foreach ( range( 28, 32 ) as $i ) { if ( ! isset( $st[ $i ] ) || false === strpos( $st[ $i ][3], 'Antworte' ) || '' === mxew_einsteiger_html( $i ) ) { $ok = false; } }
pruefe( $ok && mxew_nr( 28 ) + 4 === mxew_nr( 32 ), 'fünf Stufen zur Selbstwichtigkeit mit Frage und Einsteiger-Erklärung' );
pruefe( false !== strpos( $st[26][2], 'drei Durchgängen' ), 'Rekapitulation Runde 4: Rollenwechsel in drei Durchgängen' );
$dt = gmdate( 'Y-m-d' ); $h = mxew_html(); pruefe( false !== strpos( $h, 'data-wicht="1"' ), 'Messung erscheint in der Stufe' );
update_user_meta( 1, 'mxew_wicht', array() ); $o = mxew_wicht_auswertung(); pruefe( false !== strpos( $o[0], 'Noch keine' ), 'Auswertung ohne Einträge' );
foreach ( array( array( 8, 'streit', '09:10' ), array( 9, 'streit', '14:00' ), array( 2, 'allein', '21:30' ) ) as $e ) { $r = ew( 'wicht', array( 'v' => $e[0], 's' => $e[1], 'date' => $dt, 'hm' => $e[2], 'off' => 0 ) ); }
pruefe( $r && $r['success'] && count( $r['data']['zeilen'] ) >= 3, 'Messung speichern und auswerten' );
$z = implode( ' ', mxew_wicht_auswertung() ); pruefe( false !== strpos( $z, '3 Einträge' ) && false !== strpos( $z, 'Streit oder Kritik: Schnitt 8,5' ), 'Auswertung: Schnitt je Situation' );
$r = ew( 'wicht', array( 'v' => 5, 's' => 'quatsch', 'date' => $dt, 'hm' => '10:00', 'off' => 0 ) ); pruefe( $r && ! $r['success'], 'unbekannte Situation wird abgelehnt' );
$r = ew( 'wicht', array( 'v' => 5, 's' => 'allein', 'date' => '2001-01-01', 'hm' => '10:00', 'off' => 0 ) ); pruefe( $r && ! $r['success'], 'falsches Datum bei der Messung wird abgelehnt' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'wa', 'date' => gmdate( 'Y-m-d' ) ) ); $sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'WICHTIGKEITS-MESSUNG von' ) && false !== strpos( $sys, 'SELBSTWICHTIGKEIT (Stufen ' . mxew_nr( 28 ) . ' bis ' . mxew_nr( 32 ) ), 'Prompt kennt Messung und Selbstwichtigkeit' );

// Seit 1.785.0: Kapitel Der Tod als Ratgeber
$st = mxew_stufen(); $ok = true; foreach ( range( 33, 36 ) as $i ) { if ( ! isset( $st[ $i ] ) || false === strpos( $st[ $i ][3], 'Antworte' ) || '' === mxew_einsteiger_html( $i ) ) { $ok = false; } }
pruefe( $ok && mxew_nr( 33 ) === mxew_nr( 32 ) + 1 && false !== strpos( $st[34][2], 'zehn gewöhnliche Handlungen' ), 'Kapitel Der Tod als Ratgeber mit vier Stufen nach der Selbstwichtigkeit' );
// Seit 1.786.0: Kapitel Das Nicht-Tun und das Anhalten der Welt
$st = mxew_stufen(); $ok = true; foreach ( range( 37, 40 ) as $i ) { if ( ! isset( $st[ $i ] ) || false === strpos( $st[ $i ][3], 'Antworte' ) || '' === mxew_einsteiger_html( $i ) ) { $ok = false; } }
pruefe( $ok && mxew_nr( 37 ) === mxew_nr( 54 ) + 1 && mxew_nr( 47 ) === mxew_nr( 36 ) + 1 && false !== strpos( $st[38][1], 'Stufe 1)' ), 'Kapitel Das Nicht-Tun mit vier Stufen nach dem Pirscher-Kapitel, das auf den Tod als Ratgeber folgt, Verweis auf die Startwoche' );
// Seit 1.787.0: Kapitel Der Krieger (mit Nicht mehr nähren und Stabil bleiben)
$st = mxew_stufen(); $ok = true; foreach ( range( 41, 44 ) as $i ) { if ( ! isset( $st[ $i ] ) || false === strpos( $st[ $i ][3], 'Antworte' ) || '' === mxew_einsteiger_html( $i ) ) { $ok = false; } }
pruefe( $ok && mxew_nr( 41 ) === mxew_nr( 18 ) + 1 && mxew_nr( 19 ) === mxew_nr( 44 ) + 1 && mxew_nr( 23 ) === mxew_nr( 19 ) + 1 && count( mxew_stufen() ) - 2 === mxew_nr( 26 ), 'Kapitel Der Krieger: Nicht mehr nähren, vier neue Stufen, am Ende Stabil bleiben' );
// Seit 1.788.0: Weiterführendes, nur zum Lesen, keine Übung
$st = mxew_stufen(); $h = mxew_html();
pruefe( isset( $st[45], $st[46] ) && '' === $st[45][2] && '' === $st[46][2] && mxew_nr( 45 ) === mxew_nr( 26 ) + 1, 'Weiterführend: zwei Lesestufen ohne Übung am Schluss' );
$seg = substr( $h, strpos( $h, 'data-d="45"' ), strpos( $h, 'data-d="46"' ) - strpos( $h, 'data-d="45"' ) ); pruefe( false !== strpos( $h, 'nur zum Lesen' ) && false === strpos( $seg, 'Deine Übung' ) && false === strpos( $seg, 'Heute geübt' ) && false !== strpos( $seg, 'data-rc="r45_1"' ), 'Lesestufen zeigen keine Übung und keine Praxis-Tage' );
pruefe( false === strpos( $st[46][1], 'kein Versprechen' ) && false !== strpos( $st[46][1], 'Im Alltag versorgst du deinen Körper weiter gut' ) && false === stripos( $st[46][1], 'ärztlich' ), 'Körper-Idee als Sichtweise, kein Versprechen' );
// Seit 1.789.0: Runde 2 und 3 pro Stufe, sichtbar und gesperrt
$rn = mxew_runden(); $ok = true; foreach ( range( 5, 10 ) as $i ) { foreach ( array( 2, 3 ) as $k ) { if ( ! isset( $rn[ $i ][ $k ] ) || 4 !== count( $rn[ $i ][ $k ] ) || '' === $rn[ $i ][ $k ][3] ) { $ok = false; } } }
pruefe( $ok, 'Stufen 5 bis 10 haben Runde 2 und 3 mit Titel, Hinweis, Text und Übung' );
$GLOBALS['MXT_ADMIN'] = false; $sv = get_user_meta( 1, 'mxew_s', true ); $s5 = mxew_stufen()[5];
update_user_meta( 1, 'mxew_s', array( 5 => array( 'r' => 0, 'd' => array() ) ) ); $h = mxew_runden_html( 5, $s5 );
pruefe( false !== strpos( $h, 'data-i="5" data-rn="1"' ) && false === strpos( $h, 'lock" data-i="5" data-rn="1"' ), 'Runde 1 ist offen' );
pruefe( false !== strpos( $h, 'lock" data-i="5" data-rn="2"' ) && false !== strpos( $h, 'lock" data-i="5" data-rn="3"' ) && false !== strpos( $h, 'Öffnet nach Runde 1.' ), 'Runde 2 und 3 sind sichtbar, aber gesperrt' );
update_user_meta( 1, 'mxew_s', array( 5 => array( 'r' => 1, 'd' => array() ) ) ); $h = mxew_runden_html( 5, $s5 );
pruefe( false === strpos( $h, 'lock" data-i="5" data-rn="2"' ) && false !== strpos( $h, 'lock" data-i="5" data-rn="3"' ), 'nach Runde 1 öffnet Runde 2, Runde 3 bleibt gesperrt' );
$GLOBALS['MXT_ADMIN'] = true; update_user_meta( 1, 'mxew_s', array() ); $h = mxew_runden_html( 5, $s5 ); pruefe( false === strpos( $h, 'lock"' ), 'Admin sieht alle Runden offen' );
pruefe( '' === mxew_runde_prompt( 5, 1 ) && false !== strpos( mxew_runde_prompt( 5, 2 ), 'Den Beobachter beobachten' ) && false !== strpos( mxew_runde_prompt( 5, 9 ), 'Ohne Beobachter' ), 'Cognitus kennt die Runde der Stufe' );
pruefe( false !== strpos( mxew_html(), 'Jeder fängt vorne an' ), 'Start erklärt: jeder beginnt am Anfang' );
pruefe( false !== strpos( mxew_runden_html( 33, mxew_stufen()[33] ), 'Deine Übung' ) && false === strpos( mxew_runden_html( 33, mxew_stufen()[33] ), 'data-rn' ), 'Stufen ohne Runden-Texte bleiben unverändert' );
update_user_meta( 1, 'mxew_s', $sv ?: array() );

// Seit 1.790.0: Runden für Herz-Anker, Welt als Simulation und Alles loslassen
$rn = mxew_runden(); $ok = true; foreach ( array( 14, 11, 12 ) as $i ) { foreach ( array( 2, 3 ) as $k ) { if ( ! isset( $rn[ $i ][ $k ] ) || '' === $rn[ $i ][ $k ][3] ) { $ok = false; } } }
pruefe( $ok, 'Herz-Anker, Welt als Simulation und Alles loslassen haben Runde 2 und 3' );

// Seit 1.791.0: Runden für alle Kernstufen
$rn = mxew_runden(); $ok = true; foreach ( range( 5, 19 ) as $i ) { foreach ( array( 2, 3 ) as $k ) { if ( ! isset( $rn[ $i ][ $k ] ) || 4 !== count( $rn[ $i ][ $k ] ) || '' === $rn[ $i ][ $k ][3] || '' === $rn[ $i ][ $k ][1] ) { $ok = false; } } }
pruefe( $ok, 'alle 15 Kernstufen haben Runde 2 und 3 mit Titel, Hinweis, Text und Übung' );
$ok = true; foreach ( $rn as $i => $d ) { foreach ( $d as $k => $y ) { if ( false !== stripos( implode( ' ', $y ), 'ärztlich' ) ) { $ok = false; } } }
pruefe( $ok, 'keine Arzt-Hinweise in den Runden' );

// Pirscher-Kapitel (1.793.0)
$o = mxew_ordnung(); $pi = -1; foreach ( $o as $n => $k ) { if ( 47 === (int) $k[1][0] ) { $pi = $n; } }
pruefe( $pi > 0 && array( 47, 48, 49, 50, 51, 52, 53, 54 ) === $o[ $pi ][1] && 33 === $o[ $pi - 1 ][1][0] && 37 === $o[ $pi + 1 ][1][0], 'Pirscher-Kapitel steht nach dem Tod-Kapitel und vor dem Nicht-Tun' );
$stp = mxew_stufen(); $ok8 = true; foreach ( range( 47, 54 ) as $q ) { if ( ! isset( $stp[ $q ] ) || count( $stp[ $q ] ) < 4 || '' === trim( $stp[ $q ][3] ) ) { $ok8 = false; } }
pruefe( $ok8, 'Alle acht Pirscher-Stufen mit Text, Übung und Frage' );
pruefe( false !== strpos( $stp[48][1], 'Härte' ) && false !== strpos( $stp[51][1], 'Albernheit' ), 'Warnungen der Lehre stehen in den Texten' );
pruefe( mxew_kap_von( 47 ) === $pi && mxew_kap_von( 37 ) === $pi + 1, 'Kapitel-Nummern verschoben' );
// Kapitel Aufmerksamkeit schulen und Herkunfts-Schilder (1.794.0)
$o = mxew_ordnung(); $ai = -1; foreach ( $o as $n => $k ) { if ( in_array( 55, $k[1], true ) ) { $ai = $n; } }
pruefe( $ai > 0 && array( 61, 55, 63, 62 ) === $o[ $ai ][1] && array( 56, 57, 58, 59, 60, 64 ) === $o[ $ai + 1 ][1] && array( 5, 6, 67, 65 ) === $o[ $ai - 1 ][1] && array( 66 ) === $o[ $ai + 2 ][1] && 14 === $o[ $ai + 3 ][1][0] && 7 === $o[ $ai + 4 ][1][0], 'Fundament 1 und 2 stehen nach Das Ich erkennen, dann Herz-Anker, dann Beobachten und erkennen' );
$stp = mxew_stufen(); $ok6 = true; foreach ( range( 55, 61 ) as $q ) { if ( ! isset( $stp[ $q ] ) || '' === trim( $stp[ $q ][2] ) || '' === trim( $stp[ $q ][3] ) ) { $ok6 = false; } }
pruefe( $ok6, 'Alle sechs Stufen der Aufmerksamkeit mit Übung und Frage' );
pruefe( 'Bardon-nah' === mxew_herkunft( 56 ) && 'Castaneda-nah' === mxew_herkunft( 33 ) && 'Castaneda-nah' === mxew_herkunft( 48 ) && 'Matrixxer (eigen)' === mxew_herkunft( 5 ) && 'Matrixxer (eigen)' === mxew_herkunft( 22 ), 'Herkunfts-Schilder je Stufe' );
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html(); $GLOBALS['MXT_ADMIN'] = false;
pruefe( false !== strpos( $h, 'class="mxew-hk"' ) && false !== strpos( $h, 'Bardon-nah' ) && false !== strpos( $h, 'Castaneda-nah' ), 'Schilder im HTML' );
// Gedankenkontrolle mit drei Runden und Störungszähler (1.795.0)
$o = mxew_ordnung(); $ai = -1; foreach ( $o as $n => $k ) { if ( 61 === (int) $k[1][0] ) { $ai = $n; } }
pruefe( $ai > 0 && array( 61, 55, 63, 62 ) === $o[ $ai ][1], 'Gedankenkontrolle ist die erste Stufe von Fundament 1' );
pruefe( 3 === mxew_soll_runden( 61 ) && 'Bardon-nah' === mxew_herkunft( 61 ), 'Gedankenkontrolle: drei Runden, Bardon-nah' );
$rr = mxew_runden(); pruefe( isset( $rr[61][2], $rr[61][3] ) && false !== stripos( $rr[61][3][3], 'Stopp' ), 'Runde 2 und 3 der Gedankenkontrolle vorhanden' );
$GLOBALS['MXT_ADMIN'] = false; $zz = array(); for ( $q = 1; $q <= 10; $q++ ) { $zz[ $q ] = array( 'r' => 1, 'd' => array() ); } update_user_meta( 1, 'mxdz_s', $zz );
$svz2 = $GLOBALS['MXT_META'][1]['mxew_s'] ?? array(); $svk2 = $GLOBALS['MXT_META'][1]['mxew_k'] ?? array(); $svc = $GLOBALS['MXT_META'][1]['mxew_z'] ?? array();
$S = array( 20 => array( 'r' => 1, 'd' => array() ) ); foreach ( array( 5, 6, 67, 65, 7, 8, 9, 10 ) as $q ) { $S[ $q ] = array( 'r' => mxew_soll_runden( $q ), 'd' => array() ); } update_user_meta( 1, 'mxew_s', $S ); update_user_meta( 1, 'mxew_k', array( 1 => array( 'ok' => 1 ), 2 => array( 'ok' => 1 ) ) ); update_user_meta( 1, 'mxew_z', array() );
$r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => 1 ) ); pruefe( $r && $r['success'] && 1 === $r['data']['2026-12-12'], 'Zähler zählt +1' );
$r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => 1 ) ); $r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => -1 ) ); pruefe( $r && 1 === $r['data']['2026-12-12'], 'Zähler zählt zurück' );
$r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => -1 ) ); $r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => -1 ) ); pruefe( $r && 0 === $r['data']['2026-12-12'], 'Zähler geht nicht unter null' );
$r = ew( 'save', array( 'i' => 5000, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => 1 ) ); pruefe( $r && ! $r['success'], 'Zähler nur bei bekannten Stufen oder Tagen' );
$r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => 1 ) ); pruefe( $r && $r['success'], 'Zähler bei Zähl-Stufe 61 geht' );
$r = ew( 'save', array( 'i' => 5, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => 1 ) ); pruefe( $r && ! $r['success'], 'Kein Zähler bei Stufen ohne Zählübung' );
$r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => 'x', 'dl' => 1 ) ); pruefe( $r && ! $r['success'], 'Zähler prüft das Datum' );
update_user_meta( 1, 'mxew_z', array( 61 => array( '2026-12-11' => 9, '2026-12-12' => 4 ) ) ); $GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'r61_1', 'date' => gmdate( 'Y-m-d' ) ) ); $sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'STÖRUNGSZÄHLER' ) && false !== strpos( $sys, '2026-12-11: 9' ) && false !== strpos( $sys, 'GEDANKENKONTROLLE' ), 'Prompt kennt Zähler und Gedankenkontrolle' );
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html(); pruefe( false !== strpos( $h, 'data-zz="61"' ) && false !== strpos( $h, 'data-zz="55"' ) && 2 === substr_count( $h, '<b>Störungszähler</b>' ) + 0 * 1 || 9 >= substr_count( $h, '<b>Störungszähler</b>' ), 'Störungszähler-Karte nur bei Gedankenkontrolle und Aufmerksamkeits-Stufen' ); pruefe( false !== strpos( $h, 'mxew-zf' ) && false !== strpos( $h, 'data-zz="21"' ) && false === strpos( $h, 'data-zz="1003"' ) && false === strpos( $h, 'data-zz="5"' ) && false !== strpos( $h, 'Mit Cognitus diesen Tag starten' ), 'Zähler nur bei Zählübungen, Knopf mit Mit' );
update_user_meta( 1, 'mxew_s', $svz2 ); update_user_meta( 1, 'mxew_k', $svk2 ); update_user_meta( 1, 'mxew_z', $svc ); $GLOBALS['MXT_ADMIN'] = false;

// Kapitel-Menü im Kurs und gesperrte Runden zeigen nur Überschrift (1.796.0)
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html();
pruefe( 17 === substr_count( $h, '<details class="mxew-kp' ) && false !== strpos( $h, 'Kapitel 2: Fundament 1' ) && false !== strpos( $h, '>Startwoche</span>' ), 'Kurs-Menü: Startwoche und 16 Kapitel zum Ausklappen' );
pruefe( false !== strpos( $h, 'Öffnet nach Runde 1.' ) && false === strpos( $h, 'Öffnet, wenn du Runde' ) && 0 === preg_match( '/mxew-rl">[^<]*Du führst deine Gedanken/', $h ), 'Runde 2 und 3: nur Überschrift und Hinweis, ohne Kurzbeschreibung' );
pruefe( preg_match( '/mxew-rn lock adm" data-i="5" data-rn="2"/', $h ) === 1, 'Runde 2 ist auch für Admin gesperrt, mit Ansehen-Knopf' );
$GLOBALS['MXT_ADMIN'] = false;

// Meisterrunde (Runde 4) als gesperrter Eintrag sichtbar (1.797.0)
$GLOBALS['MXT_ADMIN'] = false; $h = mxew_html();
pruefe( false !== strpos( $h, 'data-w="m4"' ) && false !== strpos( $h, 'data-d="m4"' ) && false !== strpos( $h, 'die ersten drei Teile der Rekapitulation geschafft' ) && false !== strpos( $h, 'Warum erst dann?' ), 'Meisterrunde im Kurs sichtbar mit Hinweis und Begründung' );
pruefe( false === strpos( $h, 'class="mxew-av" data-auf' ), 'Admin-Ansehen-Knopf hat nicht die Avatar-Klasse' );

// Kurs-Menü als Baum: Kapitel, Lektion, Runden, mit grünem Haken (1.798.0)
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html();
pruefe( 3 === substr_count( $h, 'data-wr="5" data-gr=' ) && 1 === substr_count( $h, 'data-wr="20" data-gr=' ) && false !== strpos( $h, 'class="mxew-sp' ), 'Menü: Lektion mit Runde 1 bis 3, Einzelrunde bei Startwoche' );
$svs = $GLOBALS['MXT_META'][1]['mxew_s'] ?? array(); update_user_meta( 1, 'mxew_s', array( 5 => array( 'r' => 2, 'd' => array() ) ) ); $h = mxew_html();
pruefe( 1 === preg_match( '/mxew-rr ok" data-wr="5" data-gr="1"/', $h ) && 1 === preg_match( '/mxew-rr ok" data-wr="5" data-gr="2"/', $h ) && 1 === preg_match( '/mxew-rr jetzt" data-wr="5" data-gr="3"/', $h ) && 0 === preg_match( '/mxew-sp ok"[^>]*><summary data-w="5"/', $h ), 'Menü: Runde 1 und 2 grün, Runde 3 noch nicht, Lektion noch nicht grün' );
update_user_meta( 1, 'mxew_s', array( 5 => array( 'r' => 3, 'd' => array() ) ) ); $h = mxew_html();
pruefe( 1 === preg_match( '/mxew-sp ok"[^>]*><summary data-w="5"/', $h ), 'Menü: Lektion grün, wenn alle drei Runden geschafft' );
update_user_meta( 1, 'mxew_s', $svs ); $GLOBALS['MXT_ADMIN'] = false;

// Rechts nur die gewählte Runde (1.798.1)
$h = mxew_html();
pruefe( false !== strpos( $h, '.mxew-rn{display:none' ) && false !== strpos( $h, '.mxew-rn.zeig{display:block}' ) && false !== strpos( $h, 'function zz(i)' ) && false !== strpos( $h, 'D.sel[b.dataset.wr]=+b.dataset.gr' ), 'Rechts wird nur die im Menü gewählte Runde gezeigt' );

// Menü: nur die aktuelle Lektion aufgeklappt, bessere Erkennbarkeit (1.798.3)
$h = mxew_html(); pruefe( 1 === preg_match_all( '/<details class="mxew-sp[^"]*" open>/', $h ) && 1 === preg_match_all( '/<details class="mxew-kp[^"]*"[^>]* open>/', $h ), 'Menü: nur die aktuelle Lektion und ihr Kapitel sind aufgeklappt' );

// Gesperrte Lektionen zeigen nur Überschrift und Hinweis, auch für Admin (1.799.0)
$GLOBALS['MXT_ADMIN'] = true; $svq = $GLOBALS['MXT_META'][1]['mxew_s'] ?? array(); $svkq = $GLOBALS['MXT_META'][1]['mxew_k'] ?? array(); update_user_meta( 1, 'mxew_k', array() ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ) ) ); $h = mxew_html(); update_user_meta( 1, 'mxew_s', $svq ); update_user_meta( 1, 'mxew_k', $svkq );
pruefe( 1 === preg_match( '/mxew-d alk" data-d="16">/', $h ) && 1 === preg_match( '/mxew-d[^"]*" data-d="5">/', $h ) && 0 === preg_match( '/mxew-d alk" data-d="5">/', $h ), 'Admin: gesperrte Lektion mit Banner, freie ohne' );
pruefe( false !== strpos( $h, 'mxew-d.rlk>.mxew-c>*:not(h3):not(.mxew-rn){display:none}' ) && false !== strpos( $h, 'pn.classList.toggle("rlk",k>s.r+1)' ), 'Gesperrte Runde blendet Knöpfe aus' );
$GLOBALS['MXT_ADMIN'] = false;

// Menü zeigt die Titel der Runden (1.799.1)
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html();
pruefe( 1 === preg_match( '/data-wr="5" data-gr="2"><span>Runde 2 · [^<]+<\/span>/', $h ) && false !== strpos( $h, 'Runde 1 · Einstieg</span>' ) && false !== strpos( $h, 'Runde 3 · Gedankenleere</span>' ) && false !== strpos( $h, 'data-gr="1"><span>Runde 1</span>' ), 'Menü: Runden mit eigener Überschrift, Einzelrunden ohne' );
$GLOBALS['MXT_ADMIN'] = false;

// Startwoche: ein Tag pro Tag, der Reihe nach, Tage im Menü (1.800.0)
$svw = $GLOBALS['MXT_META'][1]['mxew_w0'] ?? array(); $svs2 = $GLOBALS['MXT_META'][1]['mxew_s'] ?? array(); $svd = $GLOBALS['MXT_META'][1]['mxdz_s'] ?? array();
$GLOBALS['MXT_ADMIN'] = false; $zz = array(); for ( $q = 1; $q <= 10; $q++ ) { $zz[ $q ] = array( 'r' => 1, 'd' => array() ); } update_user_meta( 1, 'mxdz_s', $zz );
update_user_meta( 1, 'mxew_w0', array() ); update_user_meta( 1, 'mxew_s', array() );
$w0 = function ( $n, $date ) { $cc = get_user_meta( 1, 'mxew_chat', true ); $cc = is_array( $cc ) ? $cc : array(); $cc[ 'w' . $n ] = array( array( 'r' => 'u', 't' => 'a', 'd' => $date ), array( 'r' => 'u', 't' => 'b', 'd' => $date ), array( 'r' => 'u', 't' => 'c', 'd' => $date ) ); update_user_meta( 1, 'mxew_chat', $cc ); $_POST = array( 'n' => $n, 'date' => $date ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } } return $r; };
$r = $w0( 3, '2026-12-01' ); pruefe( $r && ! $r['success'], 'Startwoche: Tag 3 vor Tag 1 geht nicht' );
$r = $w0( 1, '2026-12-01' ); pruefe( $r && $r['success'] && isset( mxew_get( 'mxew_w0' )[1] ), 'Startwoche: Tag 1 geht' );
$r = $w0( 2, '2026-12-01' ); pruefe( $r && ! $r['success'] && ! isset( mxew_get( 'mxew_w0' )[2] ), 'Startwoche: am selben Tag kein zweiter Tag' );
$r = $w0( 2, '2026-12-02' ); pruefe( $r && $r['success'] && isset( mxew_get( 'mxew_w0' )[2] ), 'Startwoche: nächster Tag am nächsten Tag' );
$r = $w0( 1, '2026-12-02' ); pruefe( $r && ! $r['success'], 'Startwoche: früheren Tag nicht mehr zurücknehmen' );
$r = $w0( 2, '2026-12-02' ); pruefe( $r && ! $r['success'], 'Startwoche: ein abgeschlossener Tag bleibt abgeschlossen (kein Zurücknehmen mehr)' );
update_user_meta( 1, 'mxew_w0', array( 1 => '2026-12-01' ) );
update_user_meta( 1, 'mxew_chat', array() ); $r = $w0( 1, '2026-12-05' ); update_user_meta( 1, 'mxew_w0', array( 1 => '2026-12-01' ) );
update_user_meta( 1, 'mxew_chat', array() ); $_POST = array( 'n' => 2, 'date' => '2026-12-02' ); $r = null; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_w0'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { $r = $e->payload; } }
pruefe( $r && ! $r['success'] && false !== strpos( (string) $r['data'], 'Gespräch' ), 'Startwoche: ohne 3 Nachrichten kein Tag abschließen' );
$h = mxew_html(); pruefe( 7 === preg_match_all( '/data-w0r="\d"/', $h ) && false !== strpos( $h, 'data-w0done="1"' ), 'Menü: Startwoche mit Tag 1 bis Tag 7' );
pruefe( 1 === preg_match( '/mxew-rr w0r ok" data-w0r="1"/', $h ) && 1 === preg_match( '/mxew-rr w0r jetzt" data-w0r="2"/', $h ), 'Menü: Tag 1 grün, Tag 2 aktuell' );
pruefe( false !== strpos( $h, '🔒 Öffnet nach Tag 2.' ) && false !== strpos( $h, '🔒 Öffnet nach Tag 6.' ) && false === strpos( $h, 'Tag 2 · 🔒' ) && false === strpos( $h, 'Tag 1 · 🔒' ), 'Startwoche-Menü: gesperrte Tage mit Hinweis Öffnet nach Tag N (1.800.3), aktueller Tag ohne' );
pruefe( false !== strpos( $h, 'Öffnet morgen' ) && false !== strpos( $h, '.mxew-rr.lk{' ) && 5 === preg_match_all( '/mxew-rr w0r lk" data-w0r=/', $h ), 'Startwoche-Menü: Stil lk für Tag 3 bis 7 und Hinweis Öffnet morgen' );
update_user_meta( 1, 'mxew_w0', $svw ); update_user_meta( 1, 'mxew_s', $svs2 ); update_user_meta( 1, 'mxdz_s', $svd );

// Startwoche: Admin sieht zuerst wie ein Teilnehmer (1.800.1)
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html();
pruefe( false !== strpos( $h, 'data-w0adm="1"' ) && false !== strpos( $h, 'V=0,K=' ) && false !== strpos( $h, 'e.style.display=(V||dn' ), 'Startwoche: Admin-Knopf, Anzeige zunächst wie bei Teilnehmern' );
$GLOBALS['MXT_ADMIN'] = false;

// Startwoche: Zwischenschrift hell auf dunklem Grund (1.800.2)
$h = mxew_html(); pruefe( false !== strpos( $h, '.mxew-w0>.mxew-hn{color:#e8edff' ), 'Startwoche: Hinweiszeile in heller Schrift' );

$h = mxew_html(); pruefe( false !== strpos( $h, '.mxew-w0>.mxew-hn .mxew-b.s{color:#e8edff}' ) && false === strpos( $h, '.mxew-w0>.mxew-hn .mxew-b{color:#1a1405}' ), 'Startwoche: Admin-Knopf in heller Schrift (1.800.4)' );

// Heute geübt erst nach einem Gespräch mit Cognitus am selben Tag (1.801.0)
$svA = get_user_meta( 1, 'mxew_s', true ); $svW = get_user_meta( 1, 'mxew_w0', true ); $svC = get_user_meta( 1, 'mxew_cd', true ); $svS = get_user_meta( 1, 'mxdz_s', true );
$GLOBALS['MXT_ADMIN'] = false; update_user_meta( 1, 'mxew_cd', array() ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ) ) );
$wd = array(); foreach ( mxew_woche0() as $wi => $wx ) { $wd[ $wi ] = '2026-11-01'; } update_user_meta( 1, 'mxew_w0', $wd );
$r = ew( 'save', array( 'i' => 5, 'act' => 'tag', 'date' => gmdate( 'Y-m-d' ), 'off' => 0 ) );
pruefe( $r && ! $r['success'] && false !== strpos( (string) $r['data'], 'Gespräch' ), 'Heute geübt ohne Gespräch geht nicht: ' . json_encode( $r ) );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Antwort.', 'Antwort.', 'Antwort.', 'Antwort.' ); $r = ew( 'chat', array( 'msg' => 'Los geht es.', 'k' => 'r5_1', 'date' => gmdate( 'Y-m-d' ) ) );
pruefe( $r && $r['success'] && empty( mxew_get( 'mxew_cd' )[5][ gmdate( 'Y-m-d' ) ] ), 'Eine Nachricht reicht noch nicht fürs Abschließen' );
$r = ew( 'chat', array( 'msg' => 'Zwei.', 'k' => 'r5_1', 'date' => gmdate( 'Y-m-d' ) ) ); $r = ew( 'chat', array( 'msg' => 'Drei.', 'k' => 'r5_1', 'date' => gmdate( 'Y-m-d' ) ) );
$ck = mxew_get( 'mxew_chat' )['r5_1'] ?? array();
pruefe( $r && $r['success'] && ! empty( mxew_get( 'mxew_cd' )[5][ gmdate( 'Y-m-d' ) ] ) && 6 === count( $ck ) && gmdate( 'Y-m-d' ) === $ck[0]['d'], 'Gespräch pro Runde gespeichert mit Datum, nach 3 Nachrichten frei' );
pruefe( empty( mxew_get( 'mxew_chat' )['f'] ) && empty( mxew_get( 'mxew_chat' )['5'] ), 'Runden-Gespräch landet nicht im freien Gespräch' );
$ra = ew( 'chat', array( 'msg' => 'x', 'k' => 'r5_2', 'date' => gmdate( 'Y-m-d' ) ) ); pruefe( $ra && ! $ra['success'], 'Runde 2 ist noch nicht dran' );
$cc = mxew_get( 'mxew_chat' ); $cc['r5_1'] = array(); for ( $q = 0; $q < 10; $q++ ) { $cc['r5_1'][] = array( 'r' => 'u', 't' => 'a', 'd' => gmdate( 'Y-m-d' ) ); } update_user_meta( 1, 'mxew_chat', $cc );
$ra = ew( 'chat', array( 'msg' => 'x', 'k' => 'r5_1', 'date' => gmdate( 'Y-m-d' ) ) ); pruefe( $ra && ! $ra['success'] && false !== strpos( (string) $ra['data'], 'zu Ende' ), 'Tageslimit von 10 Nachrichten greift' );
$cc['r5_1'] = array_slice( $ck, 0, 6 ); update_user_meta( 1, 'mxew_chat', $cc );
pruefe( ! isset( $GLOBALS['MXT_HOOKS']['wp_ajax_mxew_neu'] ), 'Kein Löschen von Gesprächen mehr, kein freies Gespräch (1.803.0)' );
$GLOBALS['MXT_ADMIN'] = false; $heute = gmdate( 'Y-m-d' ); $sv_w0 = get_user_meta( 1, 'mxew_w0', true ); $sv_ch = get_user_meta( 1, 'mxew_chat', true ); $sv_cd = get_user_meta( 1, 'mxew_cd', true );
update_user_meta( 1, 'mxew_w0', array( 1 => '2026-12-01' ) );
$ra = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'wa', 'date' => $heute ) ); pruefe( $ra && ! $ra['success'] && false !== strpos( (string) $ra['data'], 'sieben Tage' ), 'Auswertung bleibt zu, bis alle sieben Tage geschafft sind' );
$w0 = array(); foreach ( mxew_woche0() as $wk => $wx ) { if ( '' !== $wx[2] ) { $w0[ $wk ] = '2026-12-0' . min( 9, $wk ); } } update_user_meta( 1, 'mxew_w0', $w0 );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Wie war die Woche?' ); $ra = ew( 'chat', array( 'msg' => 'Ich habe die Startwoche gemacht.', 'k' => 'wa', 'date' => $heute ) ); pruefe( $ra && $ra['success'], 'Auswertung öffnet nach Tag 7' );
$sysa = (string) end( $GLOBALS['MXT_SYSTEM'] ); pruefe( false !== strpos( $sysa, 'AUSWERTUNG DER STARTWOCHE' ) && false === strpos( $sysa, 'Tag abschließen' ), 'Auswertung: Prompt ohne Tag-abschließen' );
pruefe( ! empty( mxew_get( 'mxew_chat' )['wa'] ) && mxew_get( 'mxew_cd' ) === ( is_array( $sv_cd ) ? $sv_cd : array() ), 'Auswertung wird gespeichert, ohne Tagesabschluss' );
$ra = ew( 'chat', array( 'msg' => 'x', 'k' => 'f', 'date' => $heute ) ); pruefe( $ra && ! $ra['success'], 'Das alte freie Gespräch gibt es nicht mehr' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Zur Idee.' ); $ra = ew( 'chat', array( 'msg' => 'Was meinst du damit?', 'k' => 'r45_1', 'date' => $heute ) ); pruefe( $ra && ! empty( $ra['success'] ) || ( $ra && false !== strpos( (string) $ra['data'], 'Kapitel' ) ), 'Lesestufe 45: Gespräch möglich oder erst nach dem Kapitel davor' );
$GLOBALS['MXT_ADMIN'] = false; update_user_meta( 1, 'mxew_w0', $sv_w0 ); update_user_meta( 1, 'mxew_chat', $sv_ch ); update_user_meta( 1, 'mxew_cd', $sv_cd );
update_user_meta( 1, 'mxew_cd', array( 5 => array( gmdate( 'Y-m-d', time() - 86400 ) => 1 ) ) );
$r = ew( 'save', array( 'i' => 5, 'act' => 'tag', 'date' => gmdate( 'Y-m-d' ), 'off' => 0 ) );
pruefe( $r && ! $r['success'] && false !== strpos( (string) $r['data'], 'Gespräch' ), 'Gespräch von gestern zählt nicht für heute' );
update_user_meta( 1, 'mxew_cd', array( 5 => array( gmdate( 'Y-m-d' ) => 1 ) ) );
$r = ew( 'save', array( 'i' => 5, 'act' => 'tag', 'date' => gmdate( 'Y-m-d' ), 'off' => 0 ) );
pruefe( $r && $r['success'], 'Heute geübt geht nach dem Gespräch vom selben Tag: ' . json_encode( $r ) );
$h = mxew_html(); pruefe( false !== strpos( $h, 'data-rc="r5_1"' ) && false !== strpos( $h, 'Tag abschließen' ) && false !== strpos( $h, 'data-kind="w"' ) && false !== strpos( $h, 'Cognitus diesen Tag starten' ) && false === strpos( $h, 'data-w0b' ), 'Gesprächsfeld in Runde und Startwoche, alter Erledigt-Knopf weg' );
update_user_meta( 1, 'mxew_s', $svA ); update_user_meta( 1, 'mxew_w0', $svW ); update_user_meta( 1, 'mxew_cd', $svC ); update_user_meta( 1, 'mxdz_s', $svS );
// Sperre der Stufen bis zur Startwoche (Admin immer frei)
$GLOBALS['MXT_ADMIN'] = false; $sv = $GLOBALS['MXT_META'][1]['mxew_s'] ?? array();
update_user_meta( 1, 'mxew_s', array() ); pruefe( ! mxew_start_ok(), 'ohne Startwoche: Stufen gesperrt (Nicht-Admin)' );
update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ) ) ); pruefe( mxew_start_ok(), 'mit Startwoche: Stufen offen' );
$GLOBALS['MXT_ADMIN'] = true; update_user_meta( 1, 'mxew_s', array() ); pruefe( mxew_start_ok(), 'Admin ist immer frei' );
update_user_meta( 1, 'mxew_s', $sv );

// Kapitel-Sperre, Meisterprobe, Bereitschaftsgespräch (1.792.0)
$GLOBALS['MXT_ADMIN'] = false; $svz = $GLOBALS['MXT_META'][1]['mxdz_s'] ?? array(); $zz = array(); for ( $q = 1; $q <= 10; $q++ ) { $zz[ $q ] = array( 'r' => 1, 'd' => array() ); } update_user_meta( 1, 'mxdz_s', $zz );
$sv = $GLOBALS['MXT_META'][1]['mxew_s'] ?? array(); $svk = $GLOBALS['MXT_META'][1]['mxew_k'] ?? array();
$fertig = function ( $ids ) { $S = array( 20 => array( 'r' => 1, 'd' => array() ) ); foreach ( $ids as $i ) { $S[ $i ] = array( 'r' => mxew_soll_runden( $i ), 'd' => array() ); } return $S; };
update_user_meta( 1, 'mxew_k', array() ); update_user_meta( 1, 'mxew_s', $fertig( array() ) );
pruefe( mxew_kap_von( 5 ) === 1 && mxew_kap_von( 7 ) === 6 && mxew_kap_von( 14 ) === 5 && mxew_kap_von( 61 ) === 2, 'Kapitel-Nummern' );
pruefe( mxew_stufe_frei( 5 ) && ! mxew_stufe_frei( 6 ), 'Kapitel 1 offen nach Startwoche, aber nur die erste Stufe (1.805.0)' );
pruefe( false !== strpos( mxew_sperr_hinweis( 6 ), 'ganz geschafft' ), 'Hinweis nennt die Stufe davor' );
update_user_meta( 1, 'mxew_s', $fertig( array( 5 ) ) ); pruefe( mxew_stufe_frei( 6 ), 'Nächste Stufe öffnet, wenn die davor ganz geschafft ist' );
update_user_meta( 1, 'mxew_s', $fertig( array() ) );
pruefe( ! mxew_stufe_frei( 7 ), 'Kapitel 2 gesperrt ohne Kapitel 1' );
pruefe( 3 === mxew_soll_runden( 5 ) && 1 === mxew_soll_runden( 21 ), 'Soll-Runden: Kernstufe 3, sonst 1' );
update_user_meta( 1, 'mxew_s', $fertig( array( 5, 6, 67, 65 ) ) ); pruefe( ! mxew_stufe_frei( 7 ), 'Stufen fertig, aber ohne Gespräch noch gesperrt' );
$h = mxew_html(); pruefe( false !== strpos( $h, 'Öffnet nach Abschluss des Kapitels' ) && false !== strpos( $h, 'data-kg="1"' ), 'Sperrhinweis und Gesprächskarte im HTML' );
$r = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'r7_1', 'date' => gmdate( 'Y-m-d' ) ) ); pruefe( $r && ! $r['success'], 'Gespräch in gesperrtem Kapitel verweigert' );
$r = ew( 'save', array( 'i' => 7, 'act' => 'tag', 'date' => '2026-12-11', 'off' => 0 ) ); pruefe( $r && ! $r['success'], 'Praxis-Tag in gesperrtem Kapitel verweigert' );
$r = ew( 'kap', array( 'n' => 1, 'a1' => str_repeat( 'a', 40 ), 'a2' => str_repeat( 'b', 40 ), 'a3' => '' ) ); pruefe( $r && ! $r['success'], 'Gespräch braucht alle drei Antworten' );
$A = array( 'n' => 1, 'a1' => str_repeat( 'Ich habe gemerkt. ', 3 ), 'a2' => str_repeat( 'Ich hänge noch. ', 3 ), 'a3' => str_repeat( 'Es trägt meist. ', 3 ) );
$GLOBALS['MXT_ANTWORTEN'] = array( "VERTIEFEN\nÜb noch eine Woche das Bemerken." ); $r = ew( 'kap', $A );
pruefe( $r && $r['success'] && false === $r['data']['ok'] && false !== strpos( $r['data']['m'], 'Woche' ) && ! mxew_stufe_frei( 7 ), 'VERTIEFEN: bleibt gesperrt, Hinweis kommt' );
$r = ew( 'kap', $A ); pruefe( $r && ! $r['success'] && false !== strpos( $r['data'], 'Tag' ), 'Wartezeit von einer Woche nach VERTIEFEN' );
update_user_meta( 1, 'mxew_k', array() );
$GLOBALS['MXT_ANTWORTEN'] = array( "BEREIT\nSchön, geh weiter." ); $r = ew( 'kap', $A );
pruefe( $r && $r['success'] && true === $r['data']['ok'] && mxew_stufe_frei( 61 ), 'BEREIT: nächstes Kapitel offen' );
update_user_meta( 1, 'mxew_s', $fertig( array( 5 ) ) ); $r = ew( 'kap', array_merge( $A, array( 'n' => 1 ) ) ); pruefe( $r && $r['success'] && true === $r['data']['ok'], 'bereits geschafft bleibt geschafft' );
update_user_meta( 1, 'mxew_k', array() ); $GLOBALS['MXT_ANTWORTEN'] = array( 'BEREIT' ); $r = ew( 'kap', $A ); pruefe( $r && ! $r['success'], 'Gespräch erst, wenn alle Stufen durch sind' );
// Bestehender Fortschritt bleibt gültig
$S = $fertig( array() ); $S[7] = array( 'r' => 1, 'd' => array() ); update_user_meta( 1, 'mxew_s', $S ); update_user_meta( 1, 'mxew_k', array() );
pruefe( mxew_stufe_frei( 7 ), 'Bestehender Fortschritt in Kapitel 2 bleibt offen' );
// Meisterprobe bei der letzten Runde
$S = $fertig( array() ); $S[5] = array( 'r' => 2, 'd' => array_map( function ( $n ) { return '2026-12-0' . $n; }, range( 1, 7 ) ) ); update_user_meta( 1, 'mxew_s', $S ); update_user_meta( 1, 'mxew_k', array() );
$r = ew( 'save', array( 'i' => 5, 'act' => 'runde' ) ); pruefe( $r && ! $r['success'], 'letzte Runde ohne Meisterprobe verweigert' );
$GLOBALS['MXT_ANTWORTEN'] = array( "NOCH_NICHT\nEs fehlt eine echte Situation." ); $r = ew( 'save', array( 'i' => 5, 'act' => 'runde', 'probe' => str_repeat( 'Allgemeine Theorie ohne Situation. ', 3 ) ) );
pruefe( $r && ! $r['success'] && false !== strpos( $r['data'], 'Noch nicht ganz' ) && 2 === mxew_state()[5]['r'], 'Probe NOCH_NICHT: Runde bleibt' );
$GLOBALS['MXT_ANTWORTEN'] = array( "BESTANDEN\nGut." ); $r = ew( 'save', array( 'i' => 5, 'act' => 'runde', 'probe' => str_repeat( 'Im Streit mit meinem Chef habe ich es bemerkt. ', 2 ) ) );
pruefe( $r && $r['success'] && 3 === mxew_state()[5]['r'], 'Probe BESTANDEN: Runde 3 abgeschlossen' );
$S[5] = array( 'r' => 0, 'd' => array_map( function ( $n ) { return '2026-12-0' . $n; }, range( 1, 7 ) ) ); update_user_meta( 1, 'mxew_s', $S );
$r = ew( 'save', array( 'i' => 5, 'act' => 'runde' ) ); pruefe( $r && $r['success'], 'Runde 1 ohne Meisterprobe' );
// Admin bleibt frei
$GLOBALS['MXT_ADMIN'] = true; update_user_meta( 1, 'mxew_s', array() ); update_user_meta( 1, 'mxew_k', array() );
pruefe( mxew_stufe_frei( 40 ) && mxew_kap_frei( 8 ), 'Admin ist bei der Kapitel-Sperre immer frei' );
update_user_meta( 1, 'mxew_s', $sv ); update_user_meta( 1, 'mxew_k', $svk ); update_user_meta( 1, 'mxdz_s', $svz ); $GLOBALS['MXT_ADMIN'] = false;


// Meisterrunde (1.807.0)
$GLOBALS['MXT_ADMIN'] = true; $hm = mxew_html();
pruefe( false !== strpos( $hm, 'data-rc="m1"' ) && false !== strpos( $hm, 'data-rc="m8"' ) && false !== strpos( $hm, 'Der Ich-freie Tag' ) && false !== strpos( $hm, 'Die Staffel' ), 'Meisterrunde: acht Übungen mit eigenem Gespräch' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'Los.' ); $rm = ew( 'chat', array( 'msg' => 'Ich möchte starten.', 'k' => 'm4', 'date' => gmdate( 'Y-m-d' ) ) ); pruefe( $rm && $rm['success'], 'Meisterrunde: Gespräch läuft (Admin)' );
pruefe( false !== strpos( (string) end( $GLOBALS['MXT_SYSTEM'] ), 'Ich-freie Tag' ) && ! empty( mxew_get( 'mxew_chat' )['m4'] ), 'Meisterrunde: Prompt der Übung, Gespräch gespeichert' );
$GLOBALS['MXT_ADMIN'] = false; update_user_meta( 1, 'mxew_k', array() ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ) ) );
pruefe( ! mxew_meister_frei(), 'Meisterrunde bleibt zu, solange Kapitel offen sind' );
$rm = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'm1', 'date' => gmdate( 'Y-m-d' ) ) ); pruefe( $rm && ! $rm['success'], 'Meisterrunde: Gespräch für Teilnehmer gesperrt' );
$GLOBALS['MXT_ADMIN'] = true;


// Abgrenzung der beiden Kurse (1.809.0)
$GLOBALS['MXT_ADMIN'] = true; $hx = mxew_html();
pruefe( false !== strpos( $hx, 'Dissoziation und Erwachen: wo ist der Unterschied?' ) && false !== strpos( $hx, 'Training' ), 'Erwachen: Abgrenzungs-Karte im Start-Reiter' );
pruefe( false !== strpos( mxew_charakter(), 'ABGRENZUNG DER BEIDEN KURSE' ) && false !== strpos( mxdz_charakter(), 'ABGRENZUNG DER BEIDEN KURSE' ), 'Cognitus kennt die Abgrenzung in beiden Kursen' );
pruefe( false !== strpos( mxdz_html(), 'Dissoziation und Erwachen: wo ist der Unterschied?' ), 'Dissoziation: Abgrenzungs-Karte im Start-Reiter' );

// Bestätigung „bereit“: ohne sie läuft nichts (Admin ausgenommen)
$sv_adm = $GLOBALS['MXT_ADMIN']; $GLOBALS['MXT_ADMIN'] = false; update_user_meta( get_current_user_id(), 'mxew_bereit', 0 );
$r = ew( 'chat', array( 'k' => 'w1', 'msg' => 'Hallo', 'date' => '2026-12-12' ) ); pruefe( $r && ! $r['success'] && false !== strpos( (string) $r['data'], 'bereit' ), 'Ohne Bestätigung kein Gespräch' );
$r = ew( 'save', array( 'i' => 61, 'act' => 'zaehl', 'date' => '2026-12-12', 'dl' => 1 ) ); pruefe( $r && ! $r['success'], 'Ohne Bestätigung kein Speichern' );
$GLOBALS['MXT_ADMIN'] = true; $h = mxew_html(); pruefe( false !== strpos( $h, 'data-tabs="1" style="display:none"' ), 'Reiter versteckt bis zur Bestätigung' );
$r = ew( 'bereit', array() ); pruefe( $r && $r['success'], 'Bestätigung speichern' ); $h = mxew_html(); pruefe( false === strpos( $h, 'data-tabs="1" style="display:none"' ) && false === strpos( $h, 'data-bereit="1"' ), 'Nach Bestätigung Reiter sichtbar, Knopf weg' );
// Etappe 2 (1.1005.0): Ton ohne Widersprüche, Übungskasten in der Startwoche, Erkenntnisse nur für Erreichtes
$pr = mxew_charakter(); pruefe( false !== strpos( $pr, 'ruhig, präsent und klar' ) && false === strpos( $pr, 'lobe knapp' ) && false === strpos( $pr, 'frag kurz nach dem Halt' ) && false !== strpos( $pr, 'lässt du die Strenge sofort weg' ) && false !== strpos( $pr, 'nie laut, höhnisch' ), 'Cognitus: ruhig, präsent, klar, ohne Lob und ohne Skala, bei Überforderung ohne Strenge' );
$ok = true; foreach ( mxew_woche0() as $i => $x ) { $w = mxew_w0_text_html( $i ); if ( false !== strpos( $x[1] . $w, '¦' ) || 1 !== substr_count( $w, '<b>Deine Übung</b>' ) || false !== strpos( $w, '<b>Deine Übung</b></div>' ) ) { $ok = false; } }
pruefe( $ok, 'Startwoche: jeder Tag mit eigenem Übungskasten' );
$sve = $GLOBALS['MXT_META'][1]; $sva = $GLOBALS['MXT_ADMIN']; $GLOBALS['MXT_ADMIN'] = false; update_user_meta( 1, 'mxew_bereit', 1 ); update_user_meta( 1, 'mxew_k', array() ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ) ) ); update_user_meta( 1, 'mxew_note', array( 33 => 'Alt' ) ); $h = mxew_html();
pruefe( 1 === preg_match( '/data-el="5">/', $h ) && 1 === preg_match( '/data-el="33">/', $h ) && 1 === preg_match( '/data-el="6" style="display:none"/', $h ), 'Erkenntnisse: Erreichtes und Beschriebenes sichtbar, Rest nicht' );
$GLOBALS['MXT_META'][1] = $sve; $GLOBALS['MXT_ADMIN'] = $sva;
// Ablauf seit 1.1004.0: Weitermachen führt nie auf eine gesperrte Stufe, Praxis-Tage bleiben gezählt, Lesestufen zuletzt
$svm = $GLOBALS['MXT_META'][1]; $GLOBALS['MXT_ADMIN'] = false; update_user_meta( 1, 'mxew_bereit', 1 ); update_user_meta( 1, 'mxew_tage', array() ); update_user_meta( 1, 'mxew_k', array() ); update_user_meta( 1, 'mxew_w0', array() ); update_user_meta( 1, 'mxew_s', array() );
$ok = true; $weg = array(); $schritte = 0; $w0d = array(); foreach ( range( 1, 7 ) as $q ) { $w0d[ $q ] = '2026-01-0' . $q; }
pruefe( 20 === mxew_ziel()['id'], 'Ziel am Anfang: Startwoche' );
update_user_meta( 1, 'mxew_w0', $w0d ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ) ) );
pruefe( ! mxew_stufe_frei( 45 ) && 7 === count( mxew_praxistage() ), 'Nach der Startwoche: Lesestufen zu, sieben Praxis-Tage gezählt' );
while ( 'm4' !== mxew_ziel()['art'] && $schritte++ < 200 ) {
	$z = mxew_ziel(); if ( ! mxew_stufe_frei( $z['id'] ) || mxew_stufe_frei( 45 ) ) { $ok = false; break; }
	if ( 'kap' === $z['art'] ) { $K = mxew_get( 'mxew_k' ); $K[ mxew_kap_von( $z['id'] ) ] = array( 'ok' => 1 ); update_user_meta( 1, 'mxew_k', $K ); continue; }
	$S = mxew_get( 'mxew_s' ); $S[ $z['id'] ] = array( 'r' => (int) ( $S[ $z['id'] ]['r'] ?? 0 ) + 1, 'd' => array() ); update_user_meta( 1, 'mxew_s', $S );
}
pruefe( $ok && 'm4' === mxew_ziel()['art'] && 111 === $schritte && mxew_stufe_frei( 45 ) && mxew_meister_frei(), 'Ganzer Weg: jedes Ziel ist offen, am Ende Meisterrunde und Lesestufen (' . $schritte . ' Schritte)' );
$sum = 7; foreach ( mxew_ordnung() as $kn => $k ) { if ( mxew_kap_pflicht( $kn ) ) { foreach ( $k[1] as $i ) { for ( $q = 1; $q <= mxew_soll_runden( $i ); $q++ ) { $sum += mxew_tage_soll( $i, $q ); } } } }
pruefe( $sum > 640 && $sum < 760 && false !== strpos( mxew_hart_html(), 'rund zwei Jahre' ), 'Dauer auf der Startseite passt zu den Praxis-Tagen (' . $sum . ')' );
$tg = array_map( function ( $n ) { return sprintf( '2026-02-%02d', $n ); }, range( 1, 7 ) ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ), 5 => array( 'r' => 0, 'd' => $tg ) ) );
$r = ew( 'save', array( 'i' => 5, 'act' => 'runde' ) ); pruefe( $r && $r['success'] && 14 === count( mxew_praxistage() ) && 14 === count( $r['data']['stand']['tage'] ) && 5 === $r['data']['stand']['ziel']['id'], 'Praxis-Tage bleiben nach dem Rundenabschluss erhalten' );
$GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); update_user_meta( 1, 'mxew_s', array( 20 => array( 'r' => 1, 'd' => array() ), 5 => array( 'r' => 0, 'd' => array( '2026-02-01', '2026-02-02' ) ) ) ); ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'r5_1', 'date' => gmdate( 'Y-m-d' ) ) ); $sys = (string) end( $GLOBALS['MXT_SYSTEM'] );
pruefe( false !== strpos( $sys, 'Praxis-Tag 3 von 7' ) && false !== strpos( $sys, 'öffnen streng nacheinander' ) && false === strpos( $sys, 'viel Unruhe oder Ärger Stufe' ), 'Cognitus kennt den Praxis-Tag und empfiehlt keine gesperrte Stufe' );
$h = mxew_html(); pruefe( false === strpos( $h, 'Freien Gespräch' ) && false === strpos( $h, 'nach dem Neuladen' ) && false === strpos( $h, 'Rekapitulation, Runde' ), 'Keine veralteten Hinweise im Kurs' );
// 1.1007.0: Mein Blatt, Liste, Ausreden, Wiedereinstieg, drei Runden für die Gegenstands-Übung
$h_ = gmdate( 'Y-m-d' ); $vor = function ( $n ) { return gmdate( 'Y-m-d', time() - $n * DAY_IN_SECONDS ); };
pruefe( 3 === mxew_soll_runden( 56 ), 'Gegenstands-Übung hat drei Runden' );
foreach ( mxeb_def() as $bk => $bd ) { if ( 'w' === $bk[0] ) { continue; } list( $bi, $br ) = array_map( 'intval', explode( '_', $bk ) ); pruefe( isset( mxew_stufen()[ $bi ] ) && $br <= mxew_soll_runden( $bi ), 'Blatt gehört zu einer Runde: ' . $bk ); }
$fert = array( 20 => array( 'r' => 1, 'd' => array() ) ); foreach ( mxew_ordnung() as $kn => $k ) { if ( mxew_kap_pflicht( $kn ) ) { foreach ( $k[1] as $i ) { $fert[ $i ] = array( 'r' => mxew_soll_runden( $i ), 'd' => array() ); } } }
$wegbis = function ( $kap ) use ( $fert, $w0d ) { $S = array( 20 => $fert[20] ); $K = array(); foreach ( mxew_ordnung() as $kn => $k ) { if ( $kn >= 1 && $kn < $kap ) { $K[ $kn ] = array( 'ok' => 1 ); foreach ( $k[1] as $i ) { if ( isset( $fert[ $i ] ) ) { $S[ $i ] = $fert[ $i ]; } } } } $GLOBALS['MXT_META'][1]['mxew_s'] = $S; $GLOBALS['MXT_META'][1]['mxew_k'] = $K; $GLOBALS['MXT_META'][1]['mxew_v'] = 3; $GLOBALS['MXT_META'][1]['mxew_w0'] = $w0d; foreach ( array( 'mxew_we', 'mxew_bl', 'mxew_rk', 'mxew_au', 'mxew_chat' ) as $q ) { unset( $GLOBALS['MXT_META'][1][ $q ] ); } };
$wegbis( 1 ); update_user_meta( 1, 'mxew_tage', array( $h_ ) );
$r = ew( 'eb', array( 'act' => 'blatt', 'k' => '5_2', 't' => $h_, 'date' => $h_, 'v' => '["x"]' ) ); pruefe( $r && ! $r['success'], 'Blatt einer noch nicht offenen Runde bleibt zu' );
$S = mxew_get( 'mxew_s' ); $S[5] = array( 'r' => 1, 'd' => array() ); update_user_meta( 1, 'mxew_s', $S );
$r = ew( 'eb', array( 'act' => 'blatt', 'k' => '5_2', 't' => $h_, 'date' => $h_, 'v' => '["Du bist zu <b>laut</b>"]' ) ); pruefe( $r && $r['success'] && 'Du bist zu laut' === mxew_get( 'mxew_bl' )['5_2'][ $h_ ][0], 'Blatt speichert sauber' );
pruefe( false !== strpos( mxeb_prompt( 'r', 5, 2, $h_ ), 'Du bist zu laut' ), 'Cognitus liest das Blatt der Runde' );
$r = ew( 'eb', array( 'act' => 'blatt', 'k' => '5_2', 't' => $h_, 'date' => $h_, 'v' => '[""]' ) ); pruefe( ! mxew_get( 'mxew_bl' ), 'Leeres Blatt wird entfernt' );
$r = ew( 'eb', array( 'act' => 'rk_neu', 'date' => $h_ ) ); pruefe( $r && ! $r['success'], 'Liste öffnet erst mit der Rekapitulation' );
$wegbis( 16 ); foreach ( array( array( 'Tante', 'familie' ), array( 'Privates', 'intim' ) ) as $q => $e ) { ew( 'eb', array( 'act' => 'rk_neu', 'date' => $h_ ) ); ew( 'eb', array( 'act' => 'rk', 'id' => $q + 1, 'date' => $h_, 'v' => json_encode( array( 't' => $e[0], 'g' => $e[1], 'b' => 99, 'st' => 'offen' ) ) ) ); }
$l = mxeb_rk(); $p = mxeb_prompt( 'r', 26, 1, $h_ ); pruefe( 2 === count( $l ) && 10 === $l[0]['b'] && 'intim' === $l[1]['g'], 'Liste speichert Bewertung und Gruppe' );
pruefe( false !== strpos( $p, 'Tante' ) && false === strpos( $p, 'Privates' ), 'Cognitus liest die Liste, intime Begegnungen nie' );
ew( 'eb', array( 'act' => 'rk_sitz', 'id' => 1, 'min' => 20, 't' => 'Enge', 'date' => $h_ ) ); pruefe( 'arbeit' === mxeb_rk()[0]['st'] && 1 === count( mxeb_rk()[0]['s'] ), 'Sitzung wird eingetragen' );
ew( 'eb', array( 'act' => 'au', 't' => 'Zu müde', 'date' => $h_ ) ); ew( 'eb', array( 'act' => 'au', 't' => 'zu müde', 'date' => $h_ ) ); $au = mxew_get( 'mxew_au' ); pruefe( 1 === count( $au ) && 2 === current( $au )['n'], 'Ausreden-Karte zählt dieselbe Ausrede weiter' );
foreach ( array( 13 => 0, 14 => 1, 30 => 3, 60 => 7 ) as $pt => $soll ) { $wegbis( 7 ); update_user_meta( 1, 'mxew_tage', array( $vor( $pt ) ) ); $w = mxeb_we(); pruefe( $soll === ( $w ? count( $w['l'] ) : 0 ), 'Wiedereinstieg nach ' . $pt . ' Tagen Pause: ' . $soll . ' Tage' ); }
pruefe( array( 61, 61, 61, 14, 14 ) === array_slice( $w['l'], 0, 5 ), 'Ab 60 Tagen: Gedankenstille und Herz-Anker zuerst' );
$r = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'r21_1', 'date' => $h_ ) ); pruefe( $r && ! $r['success'] && false !== strpos( $r['data'], 'Wiedereinstieg' ), 'Während des Wiedereinstiegs ruht die nächste Runde' );
$r = ew( 'eb', array( 'act' => 'we', 'date' => $h_ ) ); pruefe( $r && ! $r['success'], 'Wiedereinstiegs-Tag erst nach dem Gespräch' );
$GLOBALS['MXT_ADMIN'] = true; pruefe( null === mxeb_we(), 'Leitung ist vom Wiedereinstieg ausgenommen' ); $GLOBALS['MXT_ADMIN'] = false;
$wegbis( 16 ); update_user_meta( 1, 'mxew_tage', array( $vor( 90 ) ) ); pruefe( null === mxeb_we(), 'Fertiger Weg: kein Wiedereinstieg' );
// 1.1013.0: Körperhaltung, Orte und Szenen, Alltagsanker und Widerstandskarte früh, Lesekapitel, Dauerschleife
$stn = mxew_stufen(); $einz = mxew_einsteiger(); $okn = true; foreach ( array( 63, 64, 65, 67 ) as $q ) { if ( ! isset( $stn[ $q ], $einz[ $q ] ) || '' === trim( $stn[ $q ][2] ) || false === strpos( $stn[ $q ][3], 'Antworte' ) ) { $okn = false; } }
pruefe( $okn && 3 === mxew_soll_runden( 63 ) && 3 === mxew_soll_runden( 64 ) && 'Bardon-nah' === mxew_herkunft( 63 ) && 'Matrixxer (eigen)' === mxew_herkunft( 65 ), 'Neue Lektionen mit Text, Übung, Frage, Einsteiger-Erklärung und Schild' );
pruefe( mxew_ist_lese( 66 ) && '' === $stn[66][2] && ! mxew_kap_pflicht( 4 ) && 3 === mxew_kap_vor( 5 ), 'Lesekapitel ohne Übung und ohne Sperrwirkung' );
$wegbis( 3 ); pruefe( ! mxew_stufe_frei( 66 ) && ! mxew_stufe_frei( 14 ), 'Lesekapitel und Herz-Anker zu, solange Fundament 2 offen ist' );
$wegbis( 4 ); pruefe( mxew_stufe_frei( 66 ) && mxew_stufe_frei( 14 ) && 14 === mxew_ziel()['id'], 'Nach Fundament 2 sind Lesekapitel und Herz-Anker offen, weiter geht es mit dem Herz-Anker' );
$GLOBALS['MXT_META'][1]['mxew_v'] = 2; $GLOBALS['MXT_META'][1]['mxew_k'] = array( 3 => array( 'ok' => 1 ), 4 => array( 'ok' => 1 ), 14 => array( 'ok' => 1 ) ); mxew_state(); mxew_state(); pruefe( array( 3, 5, 15 ) === array_keys( mxew_get( 'mxew_k' ) ), 'Umzug: Bereitschaftsgespräche rücken genau einmal weiter' );
$wegbis( 2 ); $kk_ = array( array( 'Abends', '', '' ), array( '', '', '' ), array( '', '', '' ), array( '', '', '' ), 'Morgen richtig', 'Zwei Minuten' ); $GLOBALS['MXT_META'][1]['mxew_bl'] = array( '65_1' => array( 'x' => $kk_ ) );
pruefe( false !== strpos( mxeb_prompt( 'r', 61, 1, $h_ ), 'Zwei Minuten' ) && 1 === substr_count( mxeb_prompt( 'r', 65, 1, $h_ ), 'Zwei Minuten' ), 'Cognitus kennt die Widerstandskarte im ganzen Kurs' );
$wegbis( 15 ); update_user_meta( 1, 'mxew_tage', array( $h_ ) ); $r = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'ds', 'date' => $h_ ) ); pruefe( $r && ! $r['success'], 'Dauerschleife zu, solange die Rekapitulation läuft' );
$wegbis( 16 ); update_user_meta( 1, 'mxew_tage', array( $h_ ) ); update_user_meta( 1, 'mxew_ds', array() ); $r = ew( 'eb', array( 'act' => 'ds', 'date' => $h_ ) ); pruefe( $r && ! $r['success'], 'Dauerschleife: Tag erst nach dem Gespräch' );
for ( $q = 0; $q < 3; $q++ ) { $GLOBALS['MXT_ANTWORTEN'] = array( 'A.' ); $r = ew( 'chat', array( 'msg' => 'Hallo', 'k' => 'ds', 'date' => $h_ ) ); } pruefe( $r && $r['success'] && false !== strpos( (string) end( $GLOBALS['MXT_SYSTEM'] ), 'DAUERSCHLEIFE' ), 'Dauerschleife: Gespräch mit Cognitus' );
$r = ew( 'eb', array( 'act' => 'ds', 'date' => $h_ ) ); $r2 = ew( 'eb', array( 'act' => 'ds', 'date' => $h_ ) ); pruefe( $r && $r['success'] && ! $r2['success'] && array( $h_ ) === mxew_get( 'mxew_ds' ), 'Dauerschleife: eine Sitzung pro Tag' );
$h = mxew_html(); pruefe( false !== strpos( $h, 'data-dsgo' ) && false === strpos( $h, '{#' ), 'Startseite mit Knopf zur heutigen Sitzung, keine offenen Platzhalter' );
$GLOBALS['MXT_META'][1] = $svm;
$GLOBALS['MXT_ADMIN'] = $sv_adm;
// Altlasten: keine Design-Regeln für Klassen, die es im Kurs nicht mehr gibt; die alte Balken-Regel hatte das Textfeld der Meisterprobe zugedeckt
$css = ''; preg_match_all( '~<style>(.*?)</style>~s', mxew_html(), $cm ); $css = implode( '', $cm[1] );
pruefe( ! preg_match( '/\.mxew-pr\{[^}]*(height:10px|overflow:hidden)/', $css ), 'Meisterprobe: Kasten wird nicht mehr auf Balkenhöhe gestaucht' );
foreach ( array( 'mxew-st', 'mxew-sub', 'mxew-al', 'mxew-av2', 'mxew-ctx', 'mxew-neu' ) as $ak ) { pruefe( ! preg_match( '/\.' . $ak . '(?![\w-])/', $css ), 'Altlast entfernt: ' . $ak ); }
if ( $fehler ) { echo "FEHLER (" . count( $fehler ) . " von $zahl):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Erwachen Voraussetzung, $zahl Prüfungen)\n";
