<?php
/**
 * Prüfung für die Kosten der Wissens-KI (Matrixxer AI Mind), seit 1.935.2:
 * fester Text in Blöcken mit einer Stunde Zwischenspeicher, Kurswissen nur bei passenden Fragen.
 * Aufruf (Kommandozeile, ohne WordPress): php tests/wissen-speicher-test.php
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
function current_time( $f ) { return gmdate( 'j.n.Y' ); }
function is_wp_error( $x ) { return false; }
function wp_remote_post( $url, $a ) { $GLOBALS['MXT_BODY'] = json_decode( $a['body'], true ); return array( 'code' => 200 ); }
function wp_remote_retrieve_response_code( $r ) { return 200; }
function wp_remote_retrieve_body( $r ) { return json_encode( array( 'content' => array( array( 'type' => 'text', 'text' => 'Antwort.' ) ), 'usage' => array() ) ); }
function mxzt_name() { return 'Testname'; }
class MXT_WISSEN_DB { public $prefix = 'wp_'; function get_results( $q ) { return array(); } function get_var( $q ) { return null; } }
$GLOBALS['wpdb'] = new MXT_WISSEN_DB();
$GLOBALS['MXT_OPT']['ytab_settings'] = array( 'claude_api_key' => 'test' );
foreach ( array( '67a-ai-mind-kern', '67b-alma-training', '141-alma-grundkurs', '129-erwachen', '130-dissoziation-kurs', '130c-dissoziation-uebungen', '131-astral-luna', '142-hauptaspekte' ) as $m ) { @include_once __DIR__ . '/../modules/' . $m . '.php'; }
require __DIR__ . '/../modules/68-wissen.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

// 1. Der Text bleibt derselbe: die Teile ergeben genau mxw_system(), nichts fehlt
$t = mxw_system_teile( true );
pruefe( implode( '', $t ) === mxw_system(), 'Die vier Teile müssen zusammen genau den bisherigen Text ergeben' );
pruefe( $t[1] === mxw_kurswissen(), 'Teil 2 ist das vollständige Kurswissen' );
pruefe( '' === mxw_system_teile( false )[1], 'Ohne passende Frage bleibt nur das Kurswissen weg' );
pruefe( mxw_system_teile( false )[0] === $t[0] && mxw_system_teile( false )[2] === $t[2] && mxw_system_teile( false )[3] === $t[3], 'Alle anderen Teile bleiben gleich' );

// 2. Für alle Personen gleich: kein Name im festen Text
pruefe( false === strpos( implode( '', mxw_system_bloecke( true ) ), '{{NAME}}' ), 'Im festen Text darf kein {{NAME}} stehen, sonst teilt niemand den Speicher' );

// 3. Kurswissen nur bei passenden Fragen, großzügig erkannt
foreach ( array( 'Was lehrt Luna?', 'Wie ist der Kurs von Alma aufgebaut?', 'Was macht Cognitus?', 'Welche Übung hilft mir beim Einschlafen?', 'Wie übe ich das am besten?', 'Gibt es eine Technik für mehr Klarheit?', 'Was ist im Mentor Portal?', 'Erklär mir die Dissoziation', 'Wie lerne ich Klarträume?' ) as $q ) {
	pruefe( mxw_kurs_passt( $q ), 'Kurswissen fehlt bei: ' . $q );
}
// Seit 1.935.3 (Testrunden mit echten Nutzerfragen): alles rund um Klartraum, Astral, Dissoziation, Aspekte, Gedanken und persönliche Themen bekommt das Kurswissen
foreach ( array( 'Wie mache ich einen Reality Check?', 'Wie kann ich mich besser an meine Träume erinnern?', 'Was sind Klarträume?', 'Was ist Schlaflähmung und ist sie gefährlich?', 'Wie verlasse ich meinen Körper?', 'Wie kann ich meine Gedanken stoppen?', 'Was ist der Beobachter?', 'Wie gehe ich mit Triggern um?', 'Was sind Archonten?', 'Warum bin ich so wütend auf meinen Partner?', 'Wie lasse ich meine Geschichte los?', 'Ich habe nie Klarträume, was mache ich falsch?' ) as $q ) {
	pruefe( mxw_kurs_passt( $q ), 'Kurswissen fehlt bei: ' . $q );
}
foreach ( array( 'Wer ist FLUX?', 'Was sind NPCs?', 'Was ist die Matrix?', 'Welche Essenz empfehlt ihr bei Stress?', 'Wie bestelle ich im Shop?', 'Wann kommt das nächste Video?', 'Wie lange dauert die Lieferung?', 'Kann ich mein Abo kündigen?', 'Wer ist Jonathan?' ) as $q ) {
	pruefe( ! mxw_kurs_passt( $q ), 'Kurswissen unnötig bei: ' . $q );
}
pruefe( mxw_kurs_passt( 'Und wie lange dauert das?', array( array( 'role' => 'user', 'content' => 'Was lehrt Luna im Kurs?' ), array( 'role' => 'assistant', 'content' => '...' ) ) ), 'Folgefragen im selben Gespräch behalten das Kurswissen' );
pruefe( mxw_kurs_passt( 'Und warum?', array(), 'Welche Übung macht Alma?' ), 'Die letzte Frage zählt mit' );

// 4. Zwischenspeicher: große Blöcke eine Stunde, kurzer Schluss 5 Minuten
mxw_claude( array( mxw_system_bloecke( true ), '' ), array( array( 'role' => 'user', 'content' => 'Frage' ) ) );
$s = $GLOBALS['MXT_BODY']['system'] ?? array();
pruefe( 3 === count( $s ), 'Der feste Text geht als drei Blöcke an die KI' );
pruefe( '1h' === ( $s[0]['cache_control']['ttl'] ?? '' ) && '1h' === ( $s[1]['cache_control']['ttl'] ?? '' ), 'Die großen Blöcke bleiben eine Stunde im Zwischenspeicher' );
pruefe( 'ephemeral' === ( $s[2]['cache_control']['type'] ?? '' ) && ! isset( $s[2]['cache_control']['ttl'] ), 'Der kurze Schluss hat den normalen Speicher' );
$alles = implode( '', array_map( function ( $b ) { return $b['text']; }, $s ) );
pruefe( false !== strpos( $alles, str_replace( '{{NAME}}', 'die Person', mxw_kurswissen() ) ), 'Mit passender Frage ist das ganze Kurswissen dabei' );
pruefe( false === strpos( $alles, 'Testname' ), 'Der Name der Person steht nicht im festen Text' );
mxw_claude( array( mxw_system_bloecke( false ), '' ), array( array( 'role' => 'user', 'content' => 'Frage' ) ) );
$s2 = $GLOBALS['MXT_BODY']['system'] ?? array();
pruefe( ( $s2[0]['text'] ?? '' ) === ( $s[0]['text'] ?? 'x' ), 'Der erste Block ist mit und ohne Kurswissen gleich, damit er geteilt wird' );

// Persönliche Frage in der Fragenrunde (seit 1.936.0): "mein", "mir", "ich habe", "bei mir" zählen, ein allgemeines "Wie mache ich ...?" nicht
foreach ( array( 'Wie mache ich einen Reality Check?', 'Was meinst du mit Superposition?', 'Wie lange sollte man das üben?', 'Wie kann ich mich im Klartraum stabilisieren?', 'Wie kann ich mir das merken?', 'Ist das gefährlich?' ) as $q ) {
	pruefe( ! mxw_frage_persoenlich( $q ), 'Allgemeine Frage fälschlich persönlich: ' . $q );
}
foreach ( array( 'Ich habe das nie geschafft, woran liegt das?', 'Bei mir klappt das nicht', 'Was mache ich falsch?', 'Meine Träume sind so verschwommen', 'Mir fällt es schwer loszulassen', 'Wie weit bin ich in meinem Kurs?', 'Das erinnert mich an meine Kindheit' ) as $q ) {
	pruefe( mxw_frage_persoenlich( $q ), 'Persönliche Frage nicht erkannt: ' . $q );
}
pruefe( mxw_frage_persoenlich( 'Und warum?', array( array( 'role' => 'user', 'content' => 'Ich habe das nie geschafft' ), array( 'role' => 'assistant', 'content' => '...' ) ) ), 'Folgefrage behält den persönlichen Bezug' );

if ( $fehler ) { echo "FEHLER (" . count( $fehler ) . " von $zahl):\n- " . implode( "\n- ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK ($zahl Prüfungen)\n";
