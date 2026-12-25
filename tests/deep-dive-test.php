<?php
/**
 * Feste Prüfung für die drei Teile des Deep Dive (ohne WordPress, ohne echte KI). Aufruf: php tests/deep-dive-test.php
 * Die KI wird durch feste Antworten ersetzt. Geprüft wird: Phasen und Felder je Teil, die Gesprächsführung (Prompt) je Teil,
 * das Festhalten ALLER Glaubenssätze (keine Doppelten, Obersatz, Thema, Aspekt), Deep Dive 2 ins Profil des Aspekts, Deep Dive 3 von Start bis Ende.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['M'] = array(); $GLOBALS['KI'] = array(); $GLOBALS['KI_SYS'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function get_option( $k, $d = false ) { return $d; } function update_option() { return true; }
function is_user_logged_in() { return true; } function current_user_can( $c ) { return true; } function get_current_user_id() { return 1; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function add_action() {} function do_action() {} function add_filter() {} function apply_filters( $a, $b ) { return $b; }
function wp_json_encode( $x, $f = 0 ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function mxbo_aspekte() { return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Schüchterne', 'Der Lügner', 'Der Helfer', 'Der Kontrollierende', 'Der Müde', 'Das Kind', 'Die Chef-Rolle', 'Die Partner-Rolle' ); }
function mxbo_alle( $u ) { return array(); } function mxbo_tag( $ts ) { return wp_date( 'Y-m-d', (int) $ts ); }
function mxbo_ober( $w, $map ) { return trim( (string) $w ); }
function mxbo_liste( $k ) { $n = get_user_meta( 1, $k, true ); return is_array( $n ) ? $n : array(); }
function mxbo_gs_max() { return 3000; }
function mxbo_glaub_themen() { return array( 'Geld', 'Beziehung und Liebe', 'Arbeit und Erfolg', 'Eigener Wert' ); }
function mxbo_glaub_quellen() { return array( 'Eltern oder Familie' ); } function mxbo_t_optionen() { return array( 'Kritik' ); }
function mxbo_t_speichern() { return array( false ); } function mxbo_sit_teile( $o ) { return array(); }
function mxbo_oa_auto( $u, $w ) { $GLOBALS['OA'][] = $w; }
// Die KI: nimmt die nächste feste Antwort aus der Reihe
function mxw_claude( $sys, $api, $max, $tag ) { $GLOBALS['KI_SYS'][] = $sys; $GLOBALS['KI_API'][] = $api; $a = array_shift( $GLOBALS['KI'] ); return array( null !== $a, null !== $a ? json_encode( $a, JSON_UNESCAPED_UNICODE ) : 'keine Antwort' ); }
$R = dirname( __DIR__ );
require $R . '/modules/67a-ai-mind-kern.php'; require $R . '/modules/106-beobachter-neu.php'; require $R . '/modules/98-durchlauf.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
$neu = function ( $teil ) { return array( 'id' => 'abc' . $teil . 'def00000', 'ts' => time(), 'upd' => time(), 'msgs' => array(), 'daten' => array(), 'vs' => array(), 'fertig' => 0, 'saved' => 0, 'ph' => 'ankommen', 'ref' => array(), 'teil' => $teil, 'gs' => array() ); };

// 1) Drei Teile, jeder mit eigenen Phasen und Feldern
pruefe( array( 1, 2, 3, 5, 6 ) === array_keys( mxdk_teile() ) && 1 === mxdk_teil( array() ) && 2 === mxdk_teil( array( 'teil' => 2 ) ) && 1 === mxdk_teil( 9 ) && 1 === mxdk_teil( 4 ) && 3 === mxdk_teil( 3 ) && 5 === mxdk_teil( 5 ) && 6 === mxdk_teil( 6 ), 'Teile 1, 2, 3 und Alma-Gespräche 5 und 6, ohne Angabe gilt Teil 1' );
pruefe( array( 'ankommen', 'gespraech', 'vereinbarung', 'abschluss' ) === array_keys( mxdk_sektionen( 5 ) ) && array( 'ankommen', 'ausweichen', 'aufloesen', 'abschluss' ) === array_keys( mxdk_sektionen( 6 ) ), 'Phasen von Aspektarbeit und Widerstände' );
pruefe( isset( mxdk_felder_teil( 6 )['w_stand'] ) && isset( mxdk_felder_teil( 5 )['a2'] ) && false !== strpos( mxdk_regeln( 6 ), 'w_form' ), 'Felder und Regeln für Widerstände und Aspektarbeit' );
pruefe( 9 === count( mxdk_sektionen() ) && mxdk_sektionen() === mxdk_sektionen( 1 ), 'Deep Dive 1 behält seine neun Phasen' );
pruefe( array( 'ankommen', 'seite', 'angst', 'gegenpol', 'integration', 'urangst', 'freiheit', 'abschluss' ) === array_keys( mxdk_sektionen( 2 ) ), 'Deep Dive 2: Phasen' );
pruefe( array( 'ankommen', 'sammeln', 'ordnen', 'abschluss' ) === array_keys( mxdk_sektionen( 3 ) ), 'Deep Dive 3: Phasen' );
foreach ( array( 1, 2, 3 ) as $t ) { foreach ( mxdk_sektionen( $t ) as $k => $sk ) { foreach ( $sk[1] as $f ) { pruefe( isset( mxdk_felder()[ $f ] ), "Teil $t, Phase $k: Feld $f ist nicht beschrieben" ); } } pruefe( 5 === count( mxdk_teile()[ $t ] ) && mb_strlen( mxdk_teile()[ $t ][4] ) <= 14, "Teil $t: Name, Untertitel, Erklärung, Knopf, kurzer Reiter-Name" ); }
pruefe( isset( mxdk_felder_teil( 2 )['p_pol'] ) && ! isset( mxdk_felder_teil( 2 )['glaubenssatz'] ) && ! isset( mxdk_felder_teil( 1 )['p_pol'] ) && isset( mxdk_felder_teil( 3 )['g_thema'] ), 'Jeder Teil nennt der KI nur seine eigenen Felder' );

// 2) Gesprächsführung je Teil
list( $f2, $v2 ) = mxdk_system( $neu( 2 ), 1 ); list( $f3, $v3 ) = mxdk_system( $neu( 3 ), 1 );
foreach ( array( 'Deep Dive 2', 'welche Angst dieser Aspekt tarnt', 'Hier analysierst DU', 'Wut und Entschlossenheit', 'Ziele anvisieren und zielstrebig umsetzen', 'welchen Vorteil hat ihr Ego davon', 'niedlich oder unschuldig', 'Der Wütende tarnt die Angst vor Verletzung', 'Auch er ist nur ein Aspekt', 'Urangst', 'Frequenz der Matrix', 'die Urangst kommt aus der Trennung', 'von uns selbst und von der Welt', 'alles im Außen als Gefahr, sogar der Optimist', 'Sie erkennt SELBST, woher ihre Angst kommt', 'Sag es ihr nicht vor', 'p_trennung', 'Beobachter', 'Freiheit', 'heute nicht greifbar', 'p_poldient', 'erkannt, versöhnt, geführt, frei', 'Notruf', '"saetze"' ) as $w ) { pruefe( false !== strpos( $f2, $w ), "Deep Dive 2: im Prompt fehlt „{$w}“" ); }
foreach ( array( 'Deep Dive 3', 'tief versteckten', 'Obersatz', 'Untersätze', 'Bis zu 12 Sätze', 'immer, nie, muss, darf nicht', 'g_bereiche', 'KEIN Therapiegespräch', 'g_unter', 'g_offen', 'LANDKARTE', 'Notruf' ) as $w ) { pruefe( false !== strpos( $f3, $w ), "Deep Dive 3: im Prompt fehlt „{$w}“" ); }
pruefe( false === strpos( $f2, 'glaub_staerke' ) && false === strpos( $f3, 'p_pol =' ) && false !== strpos( $v2, 'Aktuelle Phase: ankommen' ) && false !== strpos( $v3, 'Themen für Glaubenssätze: Geld' ), 'Prompts sauber getrennt, Stand der Person dabei' );
pruefe( false !== strpos( mxam_aspekt_sicht( 'deepdive' ), 'Den Gegenpol analysierst hier DU' ) && false !== strpos( mxam_aspekt_sicht( 'gespraech' ), 'Lass die Person den Gegenpol selbst finden' ), 'Gegenpol: sonst findet ihn jeder selbst, im Deep Dive analysiert ihn die KI' );
$src = file_get_contents( $R . '/modules/98-durchlauf.php' ); pruefe( false !== strpos( $src, 'ALLE GLAUBENSSÄTZE FESTHALTEN' ) && false !== strpos( $src, '\"saetze\\": [], \\"phase\\": \\"ankommen|trigger' ) || false !== strpos( $src, 'saetze\": [], \"phase\": \"ankommen|trigger' ) || false !== strpos( $src, 'ALLE GLAUBENSSÄTZE FESTHALTEN' ), 'Deep Dive 1 hält alle Glaubenssätze fest' );

// 3) Glaubenssätze: säubern, keine Doppelten, Obersatz, Thema, Aspekt
$l = mxdk_saetze_lesen( array( array( 't' => '„Ich muss stark sein.“', 'th' => 'Eigener Wert' ), 'Geld ist schmutzig', array( 't' => 'ab' ), 5, array( 't' => 'Ich darf nicht nein sagen', 'ob' => 'Ich bin nicht genug', 'w' => 'Der Helfer' ) ) );
pruefe( 3 === count( $l ) && 'Ich muss stark sein.' === $l[0]['t'] && 'Geld ist schmutzig' === $l[1]['t'] && 'Der Helfer' === $l[2]['w'], 'Sätze lesen: Anführungszeichen weg, zu kurze und falsche raus' );
pruefe( 12 === count( mxdk_saetze_lesen( array_map( function ( $i ) { return 'Satz Nummer ' . $i; }, range( 1, 20 ) ) ) ), 'Höchstens 12 Sätze je Runde' );
pruefe( mxdk_gs_norm( '„Ich muss STARK sein!“' ) === mxdk_gs_norm( 'ich muss stark sein' ), 'Vergleich ohne Großschreibung und Satzzeichen' );
$s = $neu( 3 ); $s['daten'] = array( 'g_thema' => 'Geld' );
$n = mxdk_saetze_speichern( 1, $s, $l ); $gl = mxbo_liste( 'mxbo_gs' ); $by = array(); foreach ( $gl as $x ) { $by[ $x['t'] ] = $x; }
pruefe( 4 === $n && 4 === count( $gl ) && 4 === count( $s['gs'] ), 'Drei Sätze plus ein neuer Obersatz angelegt: ' . $n );
pruefe( 'Eigener Wert' === $by['Ich muss stark sein.']['th'] && 'Geld' === $by['Geld ist schmutzig']['th'], 'Thema: eigenes gilt, sonst das Oberthema des Gesprächs' );
pruefe( isset( $by['Ich bin nicht genug'] ) && $by['Ich darf nicht nein sagen']['ob'] === $by['Ich bin nicht genug']['id'] && 'Der Helfer' === $by['Ich darf nicht nein sagen']['w'], 'Obersatz wird angelegt und verknüpft, Aspekt zugeordnet' );
$n = mxdk_saetze_speichern( 1, $s, mxdk_saetze_lesen( array( array( 't' => 'ich muss stark sein', 'w' => 'Der Wütende', 'ob' => $by['Ich bin nicht genug']['id'] ), array( 't' => 'Geld ist schmutzig!', 'th' => 'Arbeit und Erfolg' ) ) ) );
$gl = mxbo_liste( 'mxbo_gs' ); $by = array(); foreach ( $gl as $x ) { $by[ $x['t'] ] = $x; }
pruefe( 0 === $n && 4 === count( $gl ), 'Schon bekannte Sätze werden nicht doppelt angelegt' );
pruefe( 'Der Wütende' === $by['Ich muss stark sein.']['w'] && $by['Ich muss stark sein.']['ob'] === $by['Ich bin nicht genug']['id'] && 'Geld' === $by['Geld ist schmutzig']['th'], 'Bekannter Satz: Fehlendes wird ergänzt, Vorhandenes bleibt' );
pruefe( 0 === mxdk_saetze_speichern( 1, $s, array() ) && 0 === mxdk_saetze_speichern( 1, $s, mxdk_saetze_lesen( array( array( 't' => 'Ich bin nicht genug', 'ob' => 'Ich bin nicht genug' ) ) ) ) && '' === (string) ( mxbo_liste( 'mxbo_gs' )[ mxdk_gs_finde( mxbo_liste( 'mxbo_gs' ), 'Ich bin nicht genug' ) ]['ob'] ?? '' ), 'Ein Satz ist nie sein eigener Obersatz' );
$z = mxdk_gs_zeilen( 250, 'Geld' ); pruefe( 4 === count( $z ) && false !== strpos( $z[0], '| Geld |' ) && false !== strpos( implode( "\n", $z ), '| unter ' . $by['Ich bin nicht genug']['id'] ), 'Liste für die KI: Thema des Gesprächs zuerst, Obersatz genannt' );
// viele Sätze: nichts geht verloren
$viele = array(); for ( $i = 0; $i < 60; $i++ ) { $viele = array(); for ( $k = 0; $k < 12; $k++ ) { $viele[] = array( 't' => 'Glaubenssatz ' . $i . ' und ' . $k, 'th' => 'Geld' ); } mxdk_saetze_speichern( 1, $s, $viele ); }
pruefe( 4 + 720 === count( mxbo_liste( 'mxbo_gs' ) ) && 3000 === mxdk_gs_max(), 'Hunderte Sätze bleiben erhalten (Grenze 3000): ' . count( mxbo_liste( 'mxbo_gs' ) ) );

// 4) Deep Dive 2 von Anfang bis Ende mit festen KI-Antworten
$GLOBALS['M'] = array(); $s = $neu( 2 );
$GLOBALS['KI'] = array(
	array( 'antwort' => 'Welchen Aspekt möchtest du dir ansehen?', 'vorschlaege' => array( 'Der Wütende', 'Der Helfer' ), 'daten' => array(), 'phase' => 'gegenpol' ),
	array( 'antwort' => 'Wie stark steuert er dich gerade?', 'daten' => array( 'aspekt' => 'Der Wütende' ), 'phase' => 'ankommen' ),
	array( 'antwort' => 'Wie zeigt er sich?', 'daten' => array( 'p_vor' => '7' ), 'phase' => 'seite' ),
	array( 'antwort' => 'Wovor schützt er dich?', 'daten' => array( 'p_zeigt' => 'Ich werde laut', 'p_dient' => 'Er verteidigt meine Grenzen', 'p_kostet' => 'Nähe' ), 'phase' => 'angst', 'saetze' => array( array( 't' => 'Wer nachgibt, verliert', 'th' => 'Konflikt und Streit' ) ) ),
	array( 'antwort' => 'Drei mögliche Gegenpole …', 'vorschlaege' => array( 'Entschlossenheit', 'Klarheit', 'Mut' ), 'daten' => array( 'p_angst' => 'Angst vor Verletzung', 'p_angst_tief' => 'Angst, schutzlos zu sein' ), 'phase' => 'gegenpol' ),
	array( 'antwort' => 'Wie sähe es aus, wenn beide da sein dürfen?', 'daten' => array( 'p_pol' => 'Entschlossenheit', 'p_poldient' => 'Klar für mich einstehen' ), 'phase' => 'integration' ),
	array( 'antwort' => 'Wovor hat diese Angst Angst?', 'daten' => array( 'p_harmonie' => 'Ich sage klar, was ich will', 'p_satz' => 'Ich bin klar und bleibe weich' ), 'phase' => 'urangst' ),
	array( 'antwort' => 'Was wird möglich?', 'daten' => array( 'p_urangst' => 'nicht mehr zu sein', 'p_beobachter' => 'Es ist nur eine Welle' ), 'phase' => 'freiheit' ),
	array( 'antwort' => 'Wie stark steuert er dich jetzt?', 'daten' => array( 'p_freiheit' => 'Ich wähle', 'p_wahl' => 'Ich atme und sage es ruhig', 'p_stufe' => 'versöhnt' ), 'phase' => 'abschluss' ),
	array( 'antwort' => 'Fühlt es sich rund an?', 'daten' => array( 'p_nach' => '3', 'mitnehmen' => 'Meine Wut ist Kraft', 'loslassen' => 'Das Lautwerden' ), 'phase' => 'abschluss', 'bereit' => true ),
);
$r = mxdk_runde( 1, $s, '' ); pruefe( true === $r[0] && 'ankommen' === $r[1]['ph'] && false !== strpos( (string) $r[1]['hint'], 'kein Aspekt' ), 'Deep Dive 2: ohne Aspekt geht es nicht weiter, Phasen werden nicht übersprungen' ); $s = $r[1];
pruefe( false !== strpos( $GLOBALS['KI_API'][ count( $GLOBALS['KI_API'] ) - 1 ][0]['content'], 'Deep Dive 2' ), 'Deep Dive 2: Einstieg nennt den Teil' );
foreach ( array( 'Der Wütende', '7', 'Ich werde laut und es kostet Nähe', 'vor Verletzung, ich wäre schutzlos', 'Entschlossenheit', 'klar sagen, was ich will', 'nicht mehr zu sein', 'ich wähle, versöhnt', '3, meine Wut ist Kraft' ) as $t ) { $r = mxdk_runde( 1, $s, $t ); pruefe( true === $r[0], 'Deep Dive 2: Runde „' . $t . '“' ); $s = $r[1]; }
$p = mxbn_profile( 1 )['Der Wütende'] ?? array();
pruefe( 'abschluss' === $s['ph'] && ! empty( $s['bereit'] ) && 10 === count( array_filter( $s['msgs'], function ( $m ) { return 'a' === $m['r']; } ) ), 'Deep Dive 2: alle acht Phasen der Reihe nach bis zum Abschluss' );
pruefe( 'Angst, schutzlos zu sein' === ( $p['angst'] ?? '' ) && 'Entschlossenheit' === ( $p['pol'] ?? '' ) && 'Klar für mich einstehen' === ( $p['poldient'] ?? '' ) && 'Er verteidigt meine Grenzen' === ( $p['will'] ?? '' ) && 'Nähe' === ( $p['kostet'] ?? '' ) && 2 > (int) ( $p['stufe'] ?? 0 ), 'Deep Dive 2 steht im Profil des Aspekts (eine Stufe setzt es seit 1.1030.0 nicht mehr): ' . json_encode( $p, JSON_UNESCAPED_UNICODE ) );
$pub = mxdk_pub( $s ); pruefe( 2 === $pub['teil'] && 1 === $pub['fest']['p'] && 1 === $pub['fest']['gs'] && 0 === strpos( $pub['titel'], 'Zwei Seiten · Der Wütende' ) && 'steuert mich 7 → 3' === mxdk_heil_text( $s ), 'Deep Dive 2: Anzeige (Titel, Profil gespeichert, ein Glaubenssatz)' );
pruefe( 1 === count( mxbo_liste( 'mxbo_gs' ) ) && 'Der Wütende' === mxbo_liste( 'mxbo_gs' )[0]['w'], 'Deep Dive 2: beiläufiger Glaubenssatz ist notiert und dem Aspekt zugeordnet' );
// eigene Angaben im Profil bleiben, die Stufe sinkt nie
update_user_meta( 1, 'mxbn_p', array( 'Der Helfer' => array( 'stufe' => 3, 'will' => 'mein eigener Text' ) ) );
mxbn_profil_setze( 1, 'Der Helfer', array( 'pol' => 'Mitgefühl' ), array( 'will' => 'von der KI', 'kostet' => 'Kraft' ), 'erkannt' ); $p = mxbn_profile( 1 )['Der Helfer'];
pruefe( 'mein eigener Text' === $p['will'] && 'Kraft' === $p['kostet'] && 'Mitgefühl' === $p['pol'] && 3 === $p['stufe'] && false === mxbn_profil_setze( 1, 'Der Helfer', array( 'pol' => 'Mitgefühl' ) ) && false === mxbn_profil_setze( 1, '👁 Beobachter', array( 'pol' => 'x' ) ), 'Profil: Eigenes bleibt, Stufe sinkt nie, der Beobachter bekommt kein Profil' );

// 5) Deep Dive 3 von Anfang bis Ende
$GLOBALS['M'] = array(); $s = $neu( 3 );
$GLOBALS['KI'] = array(
	array( 'antwort' => 'Mit welchem Oberthema beginnen wir?', 'vorschlaege' => array( 'Geld', 'Eigener Wert' ), 'daten' => array(), 'phase' => 'ankommen' ),
	array( 'antwort' => 'Was muss man tun, um Geld zu haben?', 'daten' => array( 'g_thema' => 'Geld', 'g_unter' => 'Geld verdienen' ), 'phase' => 'sammeln' ),
	array( 'antwort' => 'Zwei Sätze habe ich notiert. Und was bedeutet das über dich?', 'daten' => array( 'g_bereiche' => 'regeln', 'g_offen' => '6', 'g_stand' => 'weiter' ), 'phase' => 'sammeln', 'saetze' => array( array( 't' => 'Geld muss man sich hart verdienen', 'th' => 'Geld' ), array( 't' => 'Reiche Menschen sind gierig', 'th' => 'Geld' ) ) ),
	array( 'antwort' => 'Notiert. Was folgt daraus noch?', 'daten' => array( 'g_bereiche' => 'regeln, erwartung', 'g_offen' => '3' ), 'phase' => 'abschluss', 'saetze' => array( array( 't' => 'Ich verdiene es nicht, viel zu haben', 'th' => 'Eigener Wert', 'w' => 'Der Schüchterne' ), array( 't' => 'Geld muss man sich hart verdienen', 'ob' => 'Ich verdiene es nicht, viel zu haben' ) ) ),
	array( 'antwort' => 'Diese Sätze tragen die anderen.', 'daten' => array( 'g_obersaetze' => 'Ich verdiene es nicht, viel zu haben' ), 'phase' => 'abschluss', 'saetze' => array( array( 't' => 'Reiche Menschen sind gierig', 'ob' => 'Ich verdiene es nicht, viel zu haben' ) ) ),
	array( 'antwort' => 'Heute sind drei Sätze dazugekommen. Bereit?', 'daten' => array( 'g_weiter' => 'ausgeben', 'mitnehmen' => 'Es ist ein Satz, keine Wahrheit' ), 'phase' => 'abschluss', 'bereit' => true ),
);
foreach ( array( '', 'Geld', 'Man muss hart arbeiten, die Reichen sind eh gierig', 'Dass ich es nicht verdiene', 'Ja, das stimmt', 'Ja, bereit' ) as $i => $t ) { $r = mxdk_runde( 1, $s, $t ); pruefe( true === $r[0], 'Deep Dive 3: Runde ' . $i ); $s = $r[1]; if ( 3 === $i ) { pruefe( 'ordnen' === $s['ph'], 'Deep Dive 3: von sammeln geht es nur einen Schritt weiter (ordnen), nicht gleich zum Abschluss' ); } }
$gl = mxbo_liste( 'mxbo_gs' ); $by = array(); foreach ( $gl as $x ) { $by[ $x['t'] ] = $x; }
pruefe( 3 === count( $gl ) && 3 === count( $s['gs'] ) && 'abschluss' === $s['ph'] && ! empty( $s['bereit'] ), 'Deep Dive 3: drei Sätze, keiner doppelt, Abschluss erreicht' );
pruefe( $by['Geld muss man sich hart verdienen']['ob'] === $by['Ich verdiene es nicht, viel zu haben']['id'] && $by['Reiche Menschen sind gierig']['ob'] === $by['Ich verdiene es nicht, viel zu haben']['id'] && 'Der Schüchterne' === $by['Ich verdiene es nicht, viel zu haben']['w'] && 'Eigener Wert' === $by['Ich verdiene es nicht, viel zu haben']['th'], 'Deep Dive 3: Untersätze hängen am Obersatz, Thema und Aspekt stimmen' );
$pub = mxdk_pub( $s ); pruefe( 3 === $pub['teil'] && 3 === $pub['fest']['gs'] && 0 === strpos( $pub['titel'], 'Glaubenssätze · Geld' ) && '3 Glaubenssätze' === mxdk_heil_text( $s ), 'Deep Dive 3: Anzeige' );
$sys = $GLOBALS['KI_SYS'][ count( $GLOBALS['KI_SYS'] ) - 1 ]; pruefe( is_array( $sys ) && false !== strpos( $sys[1], 'In diesem Gespräch schon festgehaltene Glaubenssätze: 3' ) && false !== strpos( $sys[1], 'Geld muss man sich hart verdienen' ), 'Deep Dive 3: die KI sieht, was schon in der Liste steht' );

// 6) Landkarte: Unterthemen, Fortschritt, Suchfragen, Start mit festem Unterthema
$kar = mxgk_karte(); $ok10 = count( $kar ) >= 10; foreach ( $kar as $ob => $un ) { if ( count( $un ) < 6 || count( $un ) !== count( array_unique( $un ) ) ) { $ok10 = false; } }
pruefe( $ok10 && isset( $kar['Sicherheit'] ) && in_array( 'Finanzielle Sicherheit', $kar['Sicherheit'], true ), 'Landkarte: Oberthemen mit je mindestens 6 verschiedenen Unterthemen' );
pruefe( 12 === count( mxgk_sonden() ) && 12 === mxgk_sonden_fertig( implode( ', ', array_keys( mxgk_sonden() ) ) ), 'Landkarte: zwölf feste Suchfragen' );
pruefe( 0 === mxgk_prozent( 0, array() ) && 50 === mxgk_prozent( 5, array( 'o' => 5 ) ) && 95 === mxgk_prozent( 50, array( 'o' => 0 ) ) && 100 === mxgk_prozent( 5, array( 'aus' => 1 ) ) && mxgk_prozent( 3, array() ) <= 10, 'Landkarte: Prozent (5 gefunden, 5 offen = 50 %, vor ausgeschöpft nie über 95 %)' );
// die Runden oben haben das Unterthema „Geld verdienen“ gemerkt: Sätze tragen das Unterthema, Stand ist gespeichert
list( $gu, $go ) = mxgk_gefunden( 1 ); $st = mxgk_stand( 1 ); $kk = mxgk_key( 'Geld', 'Geld verdienen' );
pruefe( ( $gu[ $kk ] ?? 0 ) >= 2 && isset( $st[ $kk ] ) && 3 === $st[ $kk ]['o'] && 'regeln, erwartung' === $st[ $kk ]['sd'] && empty( $st[ $kk ]['aus'] ), 'Landkarte: Sätze tragen das Unterthema, Schätzung und Suchfragen gemerkt' );
$pr = mxgk_prompt( 1, array( 'g_thema' => 'Geld', 'g_unter' => 'Geld verdienen' ) ); pruefe( false !== strpos( $pr, 'Geld verdienen' ) && false !== strpos( $pr, 'regeln, erwartung' ) && false !== strpos( $pr, 'Besitz und Reichtum' ), 'Landkarte: die KI sieht Unterthemen und erledigte Suchfragen' );
// ausgeschöpft zählt nur, wenn alle Suchfragen durch sind
mxgk_merken( 1, array( 'g_thema' => 'Geld', 'g_unter' => 'Geld verdienen', 'g_stand' => 'ausgeschoepft', 'g_bereiche' => 'regeln, erwartung', 'g_offen' => '0' ) ); $st = mxgk_stand( 1 );
pruefe( empty( $st[ $kk ]['aus'] ), 'Landkarte: ohne alle Suchfragen nicht ausgeschöpft' );
mxgk_merken( 1, array( 'g_thema' => 'Geld', 'g_unter' => 'Geld verdienen', 'g_stand' => 'ausgeschoepft', 'g_bereiche' => implode( ', ', array_keys( mxgk_sonden() ) ), 'g_offen' => '0' ) ); $st = mxgk_stand( 1 );
pruefe( ! empty( $st[ $kk ]['aus'] ) && 100 === mxgk_prozent( 3, $st[ $kk ] ), 'Landkarte: mit allen Suchfragen ausgeschöpft = 100 %' );
$h = mxgk_html( 1 ); pruefe( 10 === substr_count( $h, 'class="mxgk-o"' ) && substr_count( $h, 'data-dl="gstart"' ) === array_sum( array_map( 'count', $kar ) ) && false !== strpos( $h, 'ausgeschöpft ✓' ) && false !== strpos( $h, '<details class="mxgk"' ), 'Landkarte: Liste zum Ausklappen mit allen Oberthemen und Unterthemen' );
pruefe( mxgk_unter_fest( 'Sicherheit', 'Zuhause und Ort' ) && ! mxgk_unter_fest( 'Sicherheit', 'Quatsch' ) && ! mxgk_ober_ok( 'Quatsch' ), 'Landkarte: feste Paare werden geprüft' );
// ein Gespräch mit festem Unterthema fragt nicht mehr nach dem Thema
$GLOBALS['M'] = array(); $s = $neu( 3 ); $s['daten'] = array( 'g_thema' => 'Sicherheit', 'g_unter' => 'Zuhause und Ort' ); $s['ph'] = 'sammeln';
$GLOBALS['KI'] = array( array( 'antwort' => 'Erste Frage zu Regeln.', 'daten' => array(), 'phase' => 'sammeln', 'saetze' => array( array( 't' => 'Ein Zuhause darf man nie verlieren', 'th' => 'Sicherheit' ) ) ) );
$r = mxdk_runde( 1, $s, '' ); $ky = mxgk_key( 'Sicherheit', 'Zuhause und Ort' ); list( $gu2 ) = mxgk_gefunden( 1 );
pruefe( true === $r[0] && 'sammeln' === $r[1]['ph'] && 1 === ( $gu2[ $ky ] ?? 0 ) && isset( $r[2]['gk'] ) && false !== strpos( $r[2]['gk'], 'Zuhause und Ort' ), 'Landkarte: Start mit festem Unterthema, Satz zählt dort, Liste wird mitgeschickt' );
$sy = $GLOBALS['KI_SYS'][ count( $GLOBALS['KI_SYS'] ) - 1 ]; pruefe( false !== strpos( $sy[1], 'Unterthema „Zuhause und Ort“' ), 'Landkarte: das Unterthema steht im Gespräch' );
// ohne Unterthema geht es nicht aus dem Ankommen heraus
$GLOBALS['M'] = array(); $s = $neu( 3 ); $GLOBALS['KI'] = array( array( 'antwort' => 'Womit beginnen wir?', 'daten' => array( 'g_thema' => 'Geld' ), 'phase' => 'sammeln' ) ); $r = mxdk_runde( 1, $s, '' );
pruefe( 'ankommen' === $r[1]['ph'], 'Landkarte: ohne Unterthema bleibt es beim Ankommen' );

// 6) Deep Dive 1: weitere Glaubenssätze werden mitgenommen, der Hauptsatz entsteht nicht doppelt
$GLOBALS['M'] = array(); $s = $neu( 1 ); $s['daten'] = array( 'aspekt' => 'Der Helfer', 'glaub_thema' => 'Eigener Wert' );
$GLOBALS['KI'] = array( array( 'antwort' => 'Einen weiteren Satz habe ich notiert.', 'daten' => array( 'glaubenssatz' => 'Ich bin nicht genug' ), 'phase' => 'ankommen', 'saetze' => array( array( 't' => 'Ich bin nicht genug' ), array( 't' => 'Ich darf niemanden enttäuschen', 'ob' => 'Ich bin nicht genug' ) ) ) );
$r = mxdk_runde( 1, $s, 'Ich darf ja niemanden enttäuschen' ); $s = $r[1]; $gl = mxbo_liste( 'mxbo_gs' ); $by = array(); foreach ( $gl as $x ) { $by[ $x['t'] ] = $x; }
pruefe( true === $r[0] && 2 === count( $gl ) && isset( $by['Ich bin nicht genug'], $by['Ich darf niemanden enttäuschen'] ) && $by['Ich darf niemanden enttäuschen']['ob'] === $by['Ich bin nicht genug']['id'] && 'Der Helfer' === $by['Ich darf niemanden enttäuschen']['w'] && 'Eigener Wert' === $by['Ich darf niemanden enttäuschen']['th'], 'Deep Dive 1: Hauptsatz einmal, Nebensatz als Untersatz mit Aspekt und Thema: ' . json_encode( array_keys( $by ), JSON_UNESCAPED_UNICODE ) );
list( $f1 ) = mxdk_system( $neu( 1 ), 1 ); pruefe( false !== strpos( $f1, 'ALLE GLAUBENSSÄTZE FESTHALTEN' ) && false !== strpos( $f1, '"saetze": []' ) && false === strpos( $f1, 'p_pol =' ) && false !== strpos( $f1, 'glaub_staerke_nach =' ), 'Deep Dive 1: Prompt hält alle Glaubenssätze fest und nennt nur die eigenen Felder' );

// 7) Drei Reiter: jeder Teil setzt sein eigenes angefangenes Gespräch fort
$a1 = $neu( 1 ); $a1['id'] = 'a1'; $a1['upd'] = time() - 100; $a2 = $neu( 2 ); $a2['id'] = 'a2'; $a2['upd'] = time() - 50; $alt = $neu( 3 ); $alt['id'] = 'a3'; $alt['upd'] = time() - 20 * DAY_IN_SECONDS; $zu = $neu( 3 ); $zu['id'] = 'a4'; $zu['fertig'] = 1;
$all = array( 'a2' => $a2, 'a1' => $a1, 'a3' => $alt, 'a4' => $zu );
pruefe( 'a2' === mxdk_aktuell( $all ) && 'a1' === mxdk_aktuell( $all, 1 ) && 'a2' === mxdk_aktuell( $all, 2 ) && '' === mxdk_aktuell( $all, 3 ), 'Angefangenes Gespräch je Teil, alte und beendete zählen nicht' );
$li = array(); foreach ( mxdk_liste( $all ) as $x ) { $li[ $x['id'] ] = $x; }
pruefe( 1 === $li['a1']['offen'] && 1 === $li['a2']['offen'] && 0 === $li['a3']['offen'] && 0 === $li['a4']['offen'] && 2 === $li['a2']['teil'], 'Protokoll kennt Teil und offen/abgeschlossen' );
pruefe( false !== strpos( $src, 'class="mxdl-tabs"' ) && false !== strpos( $src, 'data-dl="teil"' ) && false !== strpos( $src, "\$_GET['dd']" ) && false !== strpos( $src, 'a==="teil"' ), 'Drei Reiter Deep Dive 1 bis 3, direkt anwählbar über ?dd=' );

// 8) Reiter 4: Formular mit Vorschlägen (nur hier, im bezahlten Deep Dive)
pruefe( array( 'p_urangst', 'p_trennung', 'p_beobachter' ) === mxdk_sektionen( 2 )['urangst'][1], 'Deep Dive 2: in der Phase Urangst wird festgehalten, wovon sie sich getrennt erlebt' );
pruefe( false !== strpos( $src, "'pform' === \$do" ) && false !== strpos( $src, 'data-teil="4"' ) && false !== strpos( $src, "'vor' => mxbn_vorschlaege()" ) && false !== strpos( $src, 'function fInit()' ) && false !== strpos( $src, '4 === $dd' ), 'Reiter 4 Formular: Vorschläge, Speichern, direkt anwählbar über ?dd=4' );



// Neue Unterthemen: die KI darf ergänzen, nur sinnvoll und ohne Doppelte
$GLOBALS['M'] = array();
pruefe( mxgk_anlegen( 1, 'Sicherheit', 'Reisen und Unterwegssein' ) && in_array( 'Reisen und Unterwegssein', mxgk_karte( 1 )['Sicherheit'], true ), 'Neues Unterthema: wird angelegt' );
pruefe( ! mxgk_anlegen( 1, 'Sicherheit', 'reisen und unterwegssein' ) && ! mxgk_anlegen( 1, 'Sicherheit', 'Zuhause und Ort' ) && ! mxgk_anlegen( 1, 'Quatsch', 'Etwas Neues Hier' ) && ! mxgk_anlegen( 1, 'Geld', 'ab' ), 'Neues Unterthema: keine Doppelten, nur bekannte Oberthemen, kein Kürzel' );
for ( $q = 0; $q < 8; $q++ ) { mxgk_anlegen( 1, 'Familie', 'Zusatzthema Nummer ' . chr( 65 + $q ) . 'x' ); } pruefe( count( mxgk_extras( 1 )['Familie'] ) === 6, 'Neues Unterthema: höchstens 6 je Oberthema' );
pruefe( false !== strpos( mxgk_html( 1 ), 'Reisen und Unterwegssein' ) && false !== strpos( mxgk_html( 1 ), 'ergänzt' ), 'Neues Unterthema: steht in der Landkarte mit Hinweis' );
// in einer Runde: die KI legt ein Unterthema an und ordnet einen Satz einem anderen Unterthema zu
$GLOBALS['M'] = array(); $s = $neu( 3 ); $s['daten'] = array( 'g_thema' => 'Sicherheit', 'g_unter' => 'Zuhause und Ort' ); $s['ph'] = 'sammeln';
$GLOBALS['KI'] = array( array( 'antwort' => 'Notiert, das legen wir als Unterthema an.', 'phase' => 'sammeln', 'neue_unterthemen' => array( array( 'o' => 'Sicherheit', 'u' => 'Haustiere und Schutz' ) ), 'saetze' => array( array( 't' => 'Mein Hund darf nie allein sein', 'th' => 'Sicherheit', 'u' => 'Haustiere und Schutz' ), array( 't' => 'Ich brauche meine vier Wände', 'th' => 'Sicherheit' ) ) ) );
$r = mxdk_runde( 1, $s, '' ); list( $gu3 ) = mxgk_gefunden( 1 );
pruefe( true === $r[0] && in_array( 'Haustiere und Schutz', mxgk_karte( 1 )['Sicherheit'], true ) && 1 === ( $gu3['Sicherheit|Haustiere und Schutz'] ?? 0 ) && 1 === ( $gu3['Sicherheit|Zuhause und Ort'] ?? 0 ), 'Neues Unterthema: KI legt an, Satz kommt ins passende Unterthema' );
pruefe( false !== strpos( $GLOBALS['KI_SYS'][ count( $GLOBALS['KI_SYS'] ) - 1 ][0], 'neue_unterthemen' ), 'Neues Unterthema: Anleitung steht im Prompt' );

// Aspektarbeit (Teil 5) und Widerstände (Teil 6): Alma-Gespräch, festgehalten an den richtigen Stellen
$GLOBALS['KI'] = array(
	array( 'antwort' => 'Mit wem sprichst du?', 'daten' => array( 'aspekt' => 'Der Wütende', 'blockiert' => 'Gespräch mit der Chefin' ), 'phase' => 'ankommen' ),
	array( 'antwort' => 'Lass ihn antworten.', 'daten' => array( 'a1' => 'Dich schützen', 'a2' => 'Verletzt zu werden', 'a3' => 'Dass du mich ernst nimmst' ), 'phase' => 'gespraech' ),
	array( 'antwort' => 'Eure Vereinbarung?', 'daten' => array( 'vereinbarung' => 'Ich höre dich, ich führe', 'gefuehl' => 'ruhig' ), 'phase' => 'vereinbarung' ),
);
$s5 = $neu( 5 ); $GLOBALS['M']['mxbo_v'] = array();
foreach ( array( '', 'Der Wütende', 'Ja' ) as $t ) { $r = mxdk_runde( 1, $s5, $t ); pruefe( true === $r[0], 'Aspektarbeit: Runde „' . $t . '“' ); $s5 = $r[1]; }
$v5 = mxbo_liste( 'mxbo_v' );
pruefe( 1 === count( $v5 ) && 'Der Wütende' === $v5[0]['w'] && 'Verletzt zu werden' === $v5[0]['a2'] && 'Ich höre dich, ich führe' === $v5[0]['ang'], 'Aspektarbeit: Gespräch landet in den Gesprächen mit Aspekten, genau ein Eintrag' );
pruefe( 'Aspektarbeit' === explode( ' · ', mxdk_titel( $s5 ) )[0], 'Aspektarbeit: Titel im Protokoll' );
$GLOBALS['KI'] = array(
	array( 'antwort' => 'Wogegen wehrst du dich?', 'daten' => array( 'w_gegen' => 'gefuehl', 'w_gefuehl' => 'Wut', 'w_text' => 'Wenn Jonathan Entscheidungen übergeht' ), 'phase' => 'ankommen' ),
	array( 'antwort' => 'Wie weichst du aus?', 'daten' => array( 'w_form' => 'verdraengen', 'w_aspekt' => 'Der Wütende', 'w_angst' => 'Nicht gehört zu werden' ), 'phase' => 'ausweichen' ),
	array( 'antwort' => 'Wie fühlt es sich an?', 'daten' => array( 'w_klar' => 'Ich darf es spüren', 'w_stand' => 'leichter' ), 'phase' => 'aufloesen' ),
);
$s6 = $neu( 6 ); $GLOBALS['M']['mxbn_ws'] = array();
foreach ( array( '', 'Wut', 'Ich schiebe es weg' ) as $t ) { $r = mxdk_runde( 1, $s6, $t ); pruefe( true === $r[0], 'Widerstände: Runde „' . $t . '“' ); $s6 = $r[1]; }
$w6 = mxbn_ws_liste( 1 );
pruefe( 1 === count( $w6 ) && 'gefuehl' === $w6[0]['g'] && 'Wut' === $w6[0]['gf'] && 'verdraengen' === $w6[0]['aw'] && 'Der Wütende' === $w6[0]['as'] && 'leichter' === $w6[0]['st'], 'Widerstände: ein Eintrag in der Widerstände-Liste mit Art, Ausweichen, Aspekt und Stand' );
pruefe( false !== strpos( $GLOBALS['KI_SYS'][ count( $GLOBALS['KI_SYS'] ) - 1 ][0], 'Herzöffnung' ), 'Widerstände: fünf Auflöse-Schritte im Prompt' );
$ws6 = $GLOBALS['KI_SYS'][ count( $GLOBALS['KI_SYS'] ) - 1 ][0];
pruefe( false !== strpos( $ws6, 'Es ist mein Widerstand' ) && false !== strpos( $ws6, 'Ich erkenne mich als Schöpfer des Widerstands' ), 'Widerstände: Sätze der Widerstands-Karten im Prompt' );
pruefe( false !== strpos( $ws6, 'Biete nie von dir aus an, dass etwas von außen' ) && false !== strpos( $ws6, 'Schlage das nie von dir aus vor' ), 'Widerstände: Schwerpunkt eigener Anteil, außen nie von Alma angeboten' );
pruefe( false !== strpos( $ws6, 'w_analyse' ) && false !== strpos( $ws6, 'zweite, kurze Runde' ), 'Widerstände: kleine Analyse und zweite Runde im Prompt' );

// 1.737.0: neue Sitzung verwirft die angefangene desselben Teils, andere Teile bleiben
$o1 = $neu( 1 ); $o1['id'] = 'o1'; $o1['upd'] = time() - 10 * DAY_IN_SECONDS; pruefe( mxdk_offen( $o1 ), 'nach 10 Tagen ist ein Gespräch noch offen (14 Tage)' ); $o1['verw'] = 1; pruefe( ! mxdk_offen( $o1 ), 'verworfene Sitzung wird nicht mehr angeboten' );

// Baustein 5 (1.738.0): Pegel-Wächter, die Person entscheidet über „für heute Schluss“
foreach ( array( 1, 2, 3, 5, 6 ) as $t ) { list( $fx ) = mxdk_system( $neu( $t ), 1 ); pruefe( false !== strpos( $fx, 'PEGEL-WÄCHTER' ) && false !== strpos( $fx, 'Du entscheidest' ) && false !== strpos( $fx, 'Du entscheidest das NIE selbst' ) && false !== strpos( $fx, 'LANDUNG' ), "Teil $t: Pegel-Wächter mit Wahl und Landung" ); pruefe( 1 === substr_count( $fx, 'PEGEL-WÄCHTER' ), "Teil $t: Pegel-Wächter genau einmal" ); }

// Kleine Hebel (1.740.0): Erster Sieg, Signal-Check, Aspekt-Rat, Kernsatz
unset( $GLOBALS['M']['mxdl_heil'] ); list( , $v1 ) = mxdk_system( $neu( 1 ), 1 ); pruefe( false !== strpos( $v1, 'ERSTER SIEG' ), 'Erster Sieg: beim ersten Deep Dive im Prompt' );
$GLOBALS['M']['mxdl_heil'] = array( 'x' => array( 'ts' => time(), 'sn' => '3' ) ); list( , $v1 ) = mxdk_system( $neu( 1 ), 1 ); pruefe( false === strpos( $v1, 'ERSTER SIEG' ), 'Erster Sieg: nach dem ersten Deep Dive nicht mehr' ); unset( $GLOBALS['M']['mxdl_heil'] );
list( $f2b ) = mxdk_system( $neu( 2 ), 1 ); pruefe( false !== strpos( $f2b, 'SIGNAL-CHECK' ) && false !== strpos( $f2b, 'p_signal' ) && false !== strpos( $f2b, 'ASPEKT-RAT' ) && false !== strpos( $f2b, 'p_rat' ), 'Deep Dive 2: Signal-Check und Aspekt-Rat im Prompt' );
pruefe( in_array( 'p_signal', mxdk_sektionen( 2 )['freiheit'][1], true ) && in_array( 'p_rat', mxdk_sektionen( 2 )['freiheit'][1], true ), 'Deep Dive 2: beide Felder in der Phase Freiheit' );
list( $f3b ) = mxdk_system( $neu( 3 ), 1 ); pruefe( false !== strpos( $f3b, 'g_kern' ) && in_array( 'g_kern', mxdk_sektionen( 3 )['abschluss'][1], true ), 'Deep Dive 3: Kernsatz im Abschluss' );

// Baustein 2 (1.736.0): Gegenüberstellungs-Schleife in Deep Dive 2
pruefe( isset( mxdk_felder_teil( 2 )['p_gegen_a'] ) && isset( mxdk_felder_teil( 2 )['p_gegen_b'] ) && isset( mxdk_felder_teil( 2 )['p_gegen_merk'] ) && ! isset( mxdk_felder_teil( 1 )['p_gegen_a'] ), 'Gegenüberstellung: Felder nur in Teil 2' );
pruefe( array( 'p_gegen_a', 'p_gegen_b', 'p_gegen_merk' ) === array_slice( mxdk_sektionen( 2 )['integration'][1], 0, 3 ), 'Gegenüberstellung steht vor den übrigen Feldern der Integration' );
list( $fx2 ) = mxdk_system( $neu( 2 ), 1 ); pruefe( false !== strpos( $fx2, 'p_gegen_merk' ) && false !== strpos( $fx2, 'Satz A' ) && false !== strpos( $fx2, 'Zwei bis drei Durchgänge' ) && strpos( $fx2, 'p_gegen_a' ) < strpos( $fx2, 'p_harmonie' ), 'Gegenüberstellung im Prompt, vor der Harmonie-Frage' );

// Seit 1.1030.0: Trigger (Teil 1) wird auf ihr Ja hin zur Situation für „erkannt“; Alma kennt am Ende der Aspektarbeit den Stand
$s = $neu( 1 ); $s['ph'] = 'abschluss'; $s['daten'] = array( 'aspekt' => 'Der Wütende', 'was' => 'Streit mit dem Nachbarn am Zaun', 'wo' => 'im Garten', 'darunter' => 'Ohnmacht und Wut', 'koerper' => 'Enge in der Brust', 'reaktion' => 'Ich bin laut geworden', 'annahme' => 'Er will mich ärgern', 'datum' => wp_date( 'Y-m-d' ) );
pruefe( in_array( 'als_sit', mxdk_abschluss_offen( 1, $s['daten'] ), true ) && ! in_array( 'als_sit', mxdk_abschluss_offen( 1, array() ), true ), 'Abschluss fragt nach der Situation nur, wenn ein Aspekt bekannt ist' );
$s['daten']['als_sit'] = 'Ja, festhalten'; mxdk_festhalten( 1, $s ); mxdk_festhalten( 1, $s );
$sit = array_values( array_filter( (array) ( mxbn_profile( 1 )['Der Wütende']['sit'] ?? array() ), function ( $e ) { return 'e' === ( $e['a'] ?? '' ); } ) );
pruefe( 1 === count( $sit ) && 'Streit mit dem Nachbarn am Zaun (im Garten)' === $sit[0]['s'] && 'Enge in der Brust' === $sit[0]['koe'] && 'alma' === $sit[0]['q'], 'Trigger steht einmal als Situation für erkannt beim Aspekt' );
$s5 = $neu( 5 ); $s5['ph'] = 'abschluss'; $s5['daten'] = array( 'aspekt' => 'Der Wütende' );
if ( function_exists( 'mxsc_stand' ) ) { pruefe( false !== strpos( mxdk_aspekt_stand( $s5, 1 ), 'STAND DES ASPEKTS' ), 'Aspektarbeit: Alma kennt am Ende den Stand des Aspekts' ); }
pruefe( '' === mxdk_aspekt_stand( $neu( 1 ), 1 ), 'Stand nur am Ende der Aspektarbeit' );

echo $fehler ? count( $fehler ) . " FEHLER von $zahl:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Deep Dive 1 bis 3, $zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
