<?php
/**
 * Feste Prüfung für den Schnelleintrag (modules/120-schnelleintrag.php), ohne WordPress:
 *   php tests/schnelleintrag-test.php
 * Geprüft wird: jede der 16 Arten landet in ihrem Bereich, die Sammelstelle listet sie, Ergänzen füllt die Felder des Bereichs,
 * „Passt so“, Löschen (auch im Bereich), Notiz zuordnen, die beiden eigenen Karten und das Aufräumen, wenn ein Eintrag im Bereich gelöscht wurde.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/schnelleintrag-seite.php';
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
function ruf( $p ) { $_POST = $p + array( 'action' => 'mxqe', 'n' => 'n', 'd' => gmdate( 'Y-m-d' ), 'z' => gmdate( 'H:i' ) ); try { $GLOBALS['MXT_A']['wp_ajax_mxqe'](); } catch ( MxtStop $e ) { return $e->payload; } return null; }
function offen( $r ) { return (array) ( $r['data']['s']['o'] ?? array() ); }
function finde( $l, $id ) { foreach ( (array) $l as $x ) { if ( (string) ( $x['id'] ?? '' ) === (string) $id ) { return $x; } } return null; }
global $wpdb;

// Aufbau: 16 Arten, jede mit Bereich
$a = mxqe_arten(); pruefe( 16 === count( $a ), '16 Arten für 4×4 Kacheln' );
foreach ( $a as $k => $x ) { pruefe( isset( mxqe_bereiche()[ $x[2] ] ), "Art $k hat einen Bereich" ); }
pruefe( array( 'asp', 'trig', 'gs', 'ws' ) === array_slice( array_keys( $a ), 0, 4 ), 'erste Reihe: Selbsterkenntnis' );

// Ohne Text geht es nicht (außer beim Aspekt), unbekannte Art auch nicht
$r = ruf( array( 'o' => 'neu', 'a' => 'trig', 'tx' => '   ' ) ); pruefe( ! $r['success'] && false !== strpos( (string) $r['data'], 'schreib' ), 'leerer Trigger wird abgelehnt' );
$r = ruf( array( 'o' => 'neu', 'a' => 'gibtsnicht', 'tx' => 'x' ) ); pruefe( ! $r['success'], 'unbekannte Art wird abgelehnt' );
$r = ruf( array( 'o' => 'neu', 'a' => 'asp', 'tx' => '', 'w' => 'Erfunden' ) ); pruefe( ! $r['success'], 'Aspekt nur aus der Liste der Hauptaspekte' );

// Aspekt: ein Tipp, ohne Text
$r = ruf( array( 'o' => 'neu', 'a' => 'asp', 'tx' => '', 'w' => 'Der Wütende' ) ); pruefe( $r['success'], 'Aspekt speichert' ); $idA = $r['data']['id'];
$e = mxbo_alle( 1 ); $la = end( $e ); pruefe( 'a' === $la['k'] && 'Der Wütende' === $la['w'], 'Aspektwechsel liegt im Beobachter' );
$x = finde( offen( $r ), $idA ); pruefe( $x && 'Der Wütende' === $x['tx'] && $x['ref'] === $la['id'], 'Aspekt steht in der Sammelstelle' );
$r = ruf( array( 'o' => 'erg', 'id' => $idA, 'bl' => 'mitten', 'tx' => 'Streit am Telefon', 'ort' => 'Arbeit' ) ); pruefe( $r['success'] && ! finde( offen( $r ), $idA ), 'Aspekt ergänzt und fertig' );
$e = mxbo_alle( 1 ); $la = end( $e ); pruefe( 'mitten' === $la['bl'] && 'Streit am Telefon' === $la['t'] && 'Arbeit' === $la['o'], 'Ergänzung steht am Aspektwechsel' );

// Trigger: liegt im Logbuch (trig), Ergänzen behält Tag und Zeit und füllt die Felder
$r = ruf( array( 'o' => 'neu', 'a' => 'trig', 'tx' => 'Kollege übergeht mich', 'z' => '09:15' ) ); pruefe( $r['success'], 'Trigger speichert' ); $idT = $r['data']['id'];
$tg = mxtb_eintraege()[ gmdate( 'Y-m-d' ) ]['trig'] ?? array(); pruefe( 1 === count( $tg ) && 'Kollege übergeht mich' === $tg[0]['was'] && $idT === $tg[0]['qe'] && '09:15' === $tg[0]['z'], 'Trigger liegt im Logbuch mit Uhrzeit des Geräts' );
$r = ruf( array( 'o' => 'erg', 'id' => $idT, 'tx' => 'Kollege übergeht mich im Meeting', 're' => 'Ich wurde still', 'da' => 'Nicht gesehen werden', 'as' => 'Der Schüchterne', 'st' => '4', 'wu' => 'Ruhig ansprechen' ) ); pruefe( $r['success'], 'Trigger ergänzt' );
$tg = mxtb_eintraege()[ gmdate( 'Y-m-d' ) ]['trig'] ?? array(); pruefe( 1 === count( $tg ) && 'Ich wurde still' === $tg[0]['re'] && 'Der Schüchterne' === $tg[0]['asp'] && 4 === (int) $tg[0]['st'] && '09:15' === $tg[0]['z'] && 'Ruhig ansprechen' === $tg[0]['wu'], 'Trigger: ein Eintrag mit allen Feldern, Zeit bleibt' );

// Glaubenssatz
$r = ruf( array( 'o' => 'neu', 'a' => 'gs', 'tx' => 'Ich muss alles allein schaffen' ) ); $idG = $r['data']['id']; $gs = mxbo_liste_von( 1, 'mxbo_gs' ); $g = end( $gs );
pruefe( $r['success'] && 'Ich muss alles allein schaffen' === $g['t'] && 'Sonstiges' === $g['th'], 'Glaubenssatz liegt bei den Glaubenssätzen' );
$r = ruf( array( 'o' => 'erg', 'id' => $idG, 'tx' => 'Ich muss alles allein schaffen', 'pol' => 'neg', 'th' => 'Arbeit und Erfolg', 'neu' => 'Ich darf Hilfe annehmen', 'as' => 'Der Streber', 's' => '5' ) );
$gs = mxbo_liste_von( 1, 'mxbo_gs' ); $g = end( $gs ); pruefe( $r['success'] && 'neg' === $g['pol'] && 'Arbeit und Erfolg' === $g['th'] && 'Ich darf Hilfe annehmen' === $g['n'] && 'Der Streber' === $g['w'] && '5' === $g['s'], 'Glaubenssatz ergänzt' );

// Widerstand: steht sofort in der Karte, auch ohne Wogegen und Ausweich-Form
$r = ruf( array( 'o' => 'neu', 'a' => 'ws', 'tx' => 'Steuerunterlagen' ) ); $idW = $r['data']['id']; $wd = mxbn_ws_daten( 1 );
pruefe( $r['success'] && 1 === $wd['n'] && 'Steuerunterlagen' === $wd['l'][0]['tx'] && '' === $wd['l'][0]['aw'], 'Widerstand erscheint in der Karte Widerstände' );
pruefe( 'Steuerunterlagen' === mxbn_ws_text( $wd['l'][0] ), 'Widerstand ohne Wogegen: Text ohne Trennpunkt davor' );
$r = ruf( array( 'o' => 'erg', 'id' => $idW, 'tx' => 'Steuerunterlagen', 'g' => 'aufgabe' ) ); pruefe( ! $r['success'] && false !== strpos( (string) $r['data'], 'ausweichst' ), 'Widerstand: ohne Ausweich-Form kein Ergänzen' );
$r = ruf( array( 'o' => 'erg', 'id' => $idW, 'tx' => 'Steuerunterlagen', 'g' => 'aufgabe', 'aw' => 'aufschieben', 'as' => 'Der Müde', 'an' => 'Fehler machen' ) ); $wd = mxbn_ws_daten( 1 );
pruefe( $r['success'] && 'aufgabe' === $wd['l'][0]['g'] && 'aufschieben' === $wd['l'][0]['aw'] && 'Der Müde' === $wd['l'][0]['as'] && 'Fehler machen' === $wd['l'][0]['an'], 'Widerstand ergänzt' );

// Traum und Hypnagog: liegen im Traumjournal
$r = ruf( array( 'o' => 'neu', 'a' => 'traum', 'tx' => 'Ich fliege über ein Meer', 'ta' => 'klar|nacht' ) ); $idTr = $r['data']['id'] ?? ''; $z = $wpdb->zeilen( 'wp_mxtr_seq' );
pruefe( $r['success'] && 1 === count( $z ) && 'klar' === $z[0]['art'] && 'nacht' === $z[0]['wann'] && 'Ich fliege über ein Meer' === $z[0]['text'], 'Klartraum liegt im Traumjournal' );
$x = finde( offen( $r ), $idTr ); pruefe( $x && (string) $z[0]['id'] === $x['ref'], 'Traum in der Sammelstelle mit der Nummer des Traums' );
$r = ruf( array( 'o' => 'neu', 'a' => 'hyp', 'tx' => 'Farbige Muster', 'ta' => 'hypno|hyp' ) ); $z = $wpdb->zeilen( 'wp_mxtr_seq' );
pruefe( $r['success'] && 2 === count( $z ) && 'hypno' === $z[1]['art'] && 0 === strpos( $z[1]['wann'], 'hyp_' ), 'Hypnagog liegt als hypnagoger Eintrag im Traumjournal' );
$r = ruf( array( 'o' => 'neu', 'a' => 'hyp', 'tx' => 'Vibrationen', 'ta' => 'astral_v|nacht' ) ); $z = $wpdb->zeilen( 'wp_mxtr_seq' ); pruefe( $r['success'] && 'astral_v' === $z[2]['art'], 'Astral-Übung liegt im Traumjournal' );
$r = ruf( array( 'o' => 'fertig', 'id' => $idTr ) ); pruefe( $r['success'] && ! finde( offen( $r ), $idTr ), '„Passt so“ hakt den Traum ab' );

// Traumzeichen und Reality Switch (mit Art)
$r = ruf( array( 'o' => 'neu', 'a' => 'tz', 'tx' => 'Uhr zeigt Unsinn' ) ); $idZ = $r['data']['id']; $e = mxbo_alle( 1 ); $la = end( $e ); pruefe( $r['success'] && 't' === $la['k'] && 'Uhr zeigt Unsinn' === $la['t'], 'Traumzeichen im Alltag liegt in Matrix & Realität' );
$r = ruf( array( 'o' => 'erg', 'id' => $idZ, 'tx' => 'Uhr zeigt Unsinn', 'wo' => 'Zuhause', 'zn' => 'Uhr' ) ); $e = mxbo_alle( 1 ); $la = end( $e ); pruefe( $r['success'] && 'Zuhause' === $la['wo'] && in_array( 'Uhr', mxtr_zeichen_namen(), true ), 'Traumzeichen ergänzt und in die Zeichen-Liste übernommen' );
$r = ruf( array( 'o' => 'neu', 'a' => 'rs', 'tx' => 'Schlüssel lag woanders', 'ak' => 'r' ) ); $idR = $r['data']['id']; $e = mxbo_alle( 1 ); $la = end( $e ); pruefe( $r['success'] && 's' === $la['k'] && 'r' === $la['ak'], 'Realitätsbruch zählt als Reality Switch mit Art' );
$r = ruf( array( 'o' => 'erg', 'id' => $idR, 'tx' => 'Schlüssel lag woanders', 'w' => 'Gegenstand verschoben oder weg', 'wo' => 'Zuhause' ) ); $e = mxbo_alle( 1 ); $la = end( $e ); pruefe( $r['success'] && 'Gegenstand verschoben oder weg' === $la['w'] && 'r' === $la['ak'], 'Reality Switch ergänzt, Art bleibt' );

// Lichtblick: sofort fertig, liegt im Zähler mit Notiz
$r = ruf( array( 'o' => 'neu', 'a' => 'lb', 'tx' => 'Sonne am Morgen' ) ); $z = $wpdb->zeilen( 'wp_mxz_log' ); pruefe( $r['success'] && 1 === count( $z ) && 'lichtblick' === $z[0]['zaehler'] && 'Sonne am Morgen' === $z[0]['notiz'], 'Lichtblick liegt im Glas' );
pruefe( ! finde( offen( $r ), $r['data']['id'] ) && finde( $r['data']['s']['h'], $r['data']['id'] ), 'Lichtblick ist gleich fertig und steht bei „Heute schon fertig“' );

// Körper und Gefühl: Tagebuch im Logbuch
$r = ruf( array( 'o' => 'neu', 'a' => 'koe', 'tx' => 'Druck im Kopf' ) ); $idK = $r['data']['id'] ?? ''; $txl = mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array();
pruefe( $r['success'] && 1 === count( $txl ) && '🫀 Körper: Druck im Kopf' === $txl[0]['tx'], 'Körper liegt im Tagebuch' );
$r = ruf( array( 'o' => 'neu', 'a' => 'gef', 'tx' => 'Grundlos traurig' ) ); $txl = mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array(); pruefe( $r['success'] && 2 === count( $txl ) && 0 === strpos( $txl[1]['tx'], '💗 Gefühl: ' ), 'Gefühl liegt im Tagebuch' );
$r = ruf( array( 'o' => 'weg', 'id' => $idK ) ); $txl = mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array(); pruefe( $r['success'] && 1 === count( $txl ), 'Löschen entfernt den Körper-Eintrag auch aus dem Tagebuch' );

// Erkenntnis, Wahrnehmung, Synchronizität, Erfolg: eigene Karten
$r = ruf( array( 'o' => 'neu', 'a' => 'erk', 'tx' => 'Ich weiche aus, wenn es still wird' ) ); $idE = $r['data']['id'];
$r = ruf( array( 'o' => 'neu', 'a' => 'wahr', 'tx' => 'Heller Blitz hinter der Stirn', 'u' => 'Zirbeldrüsenflash' ) ); $idWa = $r['data']['id'];
$r = ruf( array( 'o' => 'neu', 'a' => 'syn', 'tx' => 'Dreimal 11:11' ) ); $r = ruf( array( 'o' => 'neu', 'a' => 'erf', 'tx' => 'Ruhig geblieben' ) ); $idEr = $r['data']['id'];
pruefe( 3 === $r['data']['s']['nwe'] && 1 === $r['data']['s']['ner'], 'Zähler der beiden Karten' );
$k = ruf( array( 'o' => 'karte', 'g' => 'we' ) ); pruefe( $k['success'] && 3 === count( $k['data']['l'] ), 'Karte Wahrnehmungen & Erkenntnisse zeigt drei Einträge' );
$w = null; foreach ( $k['data']['l'] as $x ) { if ( 'wahr' === $x['k'] ) { $w = $x; } } pruefe( $w && 'Zirbeldrüsenflash' === $w['u'], 'Wahrnehmung trägt die Unterart' );
$k = ruf( array( 'o' => 'karte', 'g' => 'er' ) ); pruefe( 1 === count( $k['data']['l'] ) && 'Ruhig geblieben' === $k['data']['l'][0]['tx'], 'Karte Meine Erfolge' );
$r = ruf( array( 'o' => 'erg', 'id' => $idWa, 'tx' => 'Heller Blitz hinter der Stirn, danach Klarheit', 'u' => 'Vorahnung' ) ); $k = ruf( array( 'o' => 'karte', 'g' => 'we' ) ); $w = null; foreach ( $k['data']['l'] as $x ) { if ( 'wahr' === $x['k'] ) { $w = $x; } }
pruefe( $r['success'] && 'Vorahnung' === $w['u'] && false !== strpos( $w['tx'], 'Klarheit' ), 'Wahrnehmung ergänzt' );
// direkt in der Karte: neu, ändern, löschen
$k = ruf( array( 'o' => 'eneu', 'g' => 'we', 'k' => 'syn', 'tx' => 'Lied im Radio passt genau' ) ); pruefe( $k['success'] && 4 === count( $k['data']['l'] ) && 'syn' === $k['data']['l'][0]['k'], 'Karte: neuer Eintrag' ); $nid = $k['data']['l'][0]['id'];
$k = ruf( array( 'o' => 'eup', 'g' => 'we', 'id' => $nid, 'k' => 'erk', 'tx' => 'Geändert' ) ); pruefe( $k['success'] && 'erk' === finde( $k['data']['l'], $nid )['k'] && 'Geändert' === finde( $k['data']['l'], $nid )['tx'], 'Karte: Eintrag ändern' );
$k = ruf( array( 'o' => 'eup', 'g' => 'er', 'id' => $nid, 'tx' => 'falsche Karte' ) ); pruefe( ! $k['success'], 'Karte: Eintrag einer anderen Karte lässt sich nicht ändern' );
$k = ruf( array( 'o' => 'edel', 'g' => 'we', 'id' => $nid ) ); pruefe( $k['success'] && 3 === count( $k['data']['l'] ), 'Karte: Eintrag löschen' );

// Notiz: liegt sofort im Tagebuch und ist fertig (seit 1.575.22); ältere, noch offene Notizen lassen sich weiter zuordnen
$t0 = count( mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array() ); $r = ruf( array( 'o' => 'neu', 'a' => 'notiz', 'tx' => 'Gedanke für das Tagebuch' ) ); $txl = mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array(); $lt = end( $txl );
pruefe( $r['success'] && $t0 + 1 === count( $txl ) && 'Gedanke für das Tagebuch' === $lt['tx'] && ! finde( offen( $r ), $r['data']['id'] ) && finde( $r['data']['s']['h'], $r['data']['id'] ) && 3 === $r['data']['s']['nwe'], 'Notiz liegt sofort im Tagebuch, ist fertig und zählt in keiner Karte' );
$r = ruf( array( 'o' => 'weg', 'id' => $r['data']['id'] ) ); pruefe( $r['success'] && $t0 === count( mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array() ), 'Löschen entfernt die Notiz auch aus dem Tagebuch' );
function alte_notiz( $tx ) { $id = mxqe_kennung( 1 ); $l = mxqe_eigene( 1 ); $l[] = array( 'id' => $id, 'ts' => time(), 'k' => 'notiz', 'u' => '', 'tx' => $tx ); update_user_meta( 1, 'mxqe_e', $l ); mxqe_index_neu( 1, $id, 'notiz', $tx, $id, '', false ); return $id; }
$idN = alte_notiz( 'Wieder dieses Ziehen bei Kritik' ); $r = ruf( array( 'o' => 'stand' ) ); pruefe( finde( offen( $r ), $idN ) && 3 === $r['data']['s']['nwe'], 'ältere Notiz steht offen und zählt in keiner Karte' );
$r = ruf( array( 'o' => 'zu', 'id' => $idN, 'a' => 'trig', 'tx' => 'Wieder dieses Ziehen bei Kritik' ) ); $tg = mxtb_eintraege()[ gmdate( 'Y-m-d' ) ]['trig'] ?? array();
pruefe( $r['success'] && 2 === count( $tg ) && ! finde( offen( $r ), $idN ) && finde( offen( $r ), $r['data']['id'] ), 'Notiz wird zum Trigger und bleibt zum Ergänzen offen' );
$not = 0; foreach ( mxqe_eigene( 1 ) as $x ) { if ( 'notiz' === $x['k'] ) { $not++; } } pruefe( 0 === $not, 'die Notiz selbst ist weg' );
$r = ruf( array( 'o' => 'zu', 'id' => alte_notiz( 'Für später' ), 'a' => 'tb', 'tx' => 'Für später' ) ); $txl = mxtb_eintraege()[ mxln_tag() ]['txl'] ?? array(); $lt = end( $txl );
pruefe( $r['success'] && 'Für später' === $lt['tx'], 'Notiz ins Tagebuch' );

// Löschen entfernt auch im Bereich; im Bereich Gelöschtes verschwindet aus der Sammelstelle
$r = ruf( array( 'o' => 'neu', 'a' => 'gs', 'tx' => 'Zum Löschen' ) ); $n0 = count( mxbo_liste_von( 1, 'mxbo_gs' ) ); $r = ruf( array( 'o' => 'weg', 'id' => $r['data']['id'] ) ); pruefe( $r['success'] && $n0 - 1 === count( mxbo_liste_von( 1, 'mxbo_gs' ) ), 'Löschen entfernt den Glaubenssatz' );
$r = ruf( array( 'o' => 'neu', 'a' => 'rs', 'tx' => 'Im Bereich gelöscht' ) ); $idX = $r['data']['id']; $x = finde( offen( $r ), $idX ); $e = array_values( array_filter( mxbo_alle( 1 ), function ( $y ) use ( $x ) { return $y['id'] !== $x['ref']; } ) ); mxbo_speichern( 1, $e );
$r = ruf( array( 'o' => 'stand' ) ); pruefe( $r['success'] && ! finde( offen( $r ), $idX ), 'im Bereich gelöscht: verschwindet aus der Sammelstelle' );
$r = ruf( array( 'o' => 'fertig', 'id' => 'abc123' ) ); pruefe( ! $r['success'], 'unbekannte Kennung wird abgelehnt' );

// Der Erfolg ist noch offen, „Passt so“ hakt ihn ab; die Erkenntnis lässt sich ergänzen
$r = ruf( array( 'o' => 'fertig', 'id' => $idEr ) ); pruefe( $r['success'] && ! finde( offen( $r ), $idEr ), 'Erfolg abgehakt' );
$r = ruf( array( 'o' => 'erg', 'id' => $idE, 'tx' => '' ) ); pruefe( ! $r['success'], 'Erkenntnis ohne Text wird nicht gespeichert' );

$qs = file_get_contents( dirname( __DIR__ ) . '/modules/120-schnelleintrag.php' ); pruefe( false === strpos( $qs, 'Mentor Portal bleibt getrennt' ) && false !== strpos( $qs, 'mxqe-mp' ), 'Mentor Portal: Schnelleintrag wird geladen (Knopf „Schnell“ in der Leiste öffnet die Karte), schwebender Knopf dort ausgeblendet' );

@unlink( $GLOBALS['MXT_M'] );
// „Wie lange war ich weg?“ (1.733.0): Aspekt und Trigger speichern die Stufe, Unbekanntes wird verworfen, Leeres entfernt sie
$r = ruf( array( 'o' => 'neu', 'a' => 'asp', 'tx' => '', 'w' => 'Der Wütende' ) ); $idW = $r['data']['id'];
$r = ruf( array( 'o' => 'erg', 'id' => $idW, 'tx' => 'Streit', 'wl' => 'h' ) ); $e = mxbo_alle( 1 ); $lw = end( $e ); pruefe( $r['success'] && 'h' === ( $lw['wl'] ?? '' ), 'Aspekt speichert „Stunden“' );
$r = ruf( array( 'o' => 'neu', 'a' => 'asp', 'tx' => '', 'w' => 'Der Wütende' ) ); $idW2 = $r['data']['id'];
$r = ruf( array( 'o' => 'erg', 'id' => $idW2, 'tx' => 'x', 'wl' => 'erfunden' ) ); $e = mxbo_alle( 1 ); $lw = end( $e ); pruefe( $r['success'] && ! isset( $lw['wl'] ), 'unbekannte Stufe wird verworfen' );
$r = ruf( array( 'o' => 'neu', 'a' => 'trig', 'tx' => 'Wieder übergangen', 'z' => '10:00' ) ); $idT3 = $r['data']['id'];
$r = ruf( array( 'o' => 'erg', 'id' => $idT3, 'tx' => 'Wieder übergangen', 'wl' => 'm' ) ); $tg = mxtb_eintraege()[ gmdate( 'Y-m-d' ) ]['trig'] ?? array(); $hat = false; foreach ( $tg as $t ) { if ( ( $t['qe'] ?? '' ) === $idT3 && 'm' === ( $t['wl'] ?? '' ) ) { $hat = true; } } pruefe( $r['success'] && $hat, 'Trigger speichert „Minuten“' );
$st = mxbn_wl_stand( 1 ); pruefe( 2 === $st['n'] && 1 === $st['a']['h'] && 1 === $st['a']['m'] && 0 === $st['b']['h'], 'Rückkehr-Stand zählt beide Quellen in den letzten 30 Tagen' );
pruefe( 4 === count( mxqe_weg_wahl() ) && 's' === mxqe_weg_wahl()[0][0], 'vier Stufen mit Erklärung' );

if ( $fehler ) { echo "FEHLER (" . count( $fehler ) . " von $zahl):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK ($zahl Prüfungen, Schnelleintrag)\n";
