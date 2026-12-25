<?php
/**
 * Prüfung für den AI Mind mit dem ganzen Wissen (68b-ai-mind-tiefe.php): Bereichstexte, Anweisung, Auswahl, Antwort säubern.
 * Aufruf: php tests/ai-mind-tiefe-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'esc_js' ) ) { function esc_js( $s ) { return $s; } }
function wp_check_invalid_utf8( $s, $x = false ) { return $s; }
class MXT_DB { public $prefix = 'wp_'; function esc_like( $s ) { return $s; } function prepare( $q ) { return $q; } function delete() {} function insert() {} function query() {} function get_var( $q ) { return 0; }
	function get_results( $q ) { if ( empty( $GLOBALS['IDX'] ) ) { return array(); }
		if ( preg_match( '/id>(\d+) .*LIMIT (\d+)/', $q, $m ) ) { return array_slice( array_filter( $GLOBALS['IDX'], function ( $r ) use ( $m ) { return $r->id > (int) $m[1]; } ), 0, (int) $m[2] ); }
		if ( preg_match( '/id IN \(([\d,]+)\)/', $q, $m ) ) { $w = array_flip( explode( ',', $m[1] ) ); return array_values( array_filter( $GLOBALS['IDX'], function ( $r ) use ( $w ) { return isset( $w[ $r->id ] ); } ) ); }
		return array(); } }
$GLOBALS['wpdb'] = new MXT_DB();
foreach ( array( '67a-ai-mind-kern', '72b-alma-basis', '72c-alma-erkl', '72-transformation-weg', '88-beobachter', '90-academy', '90a-academy-traeume', '90b-academy-astral', '90c-academy-hypnagog', '90f-academy-dissoziation', '106-beobachter-neu', '129-erwachen', '130-dissoziation-kurs', '130c-dissoziation-uebungen', '142-hauptaspekte', '68-wissen', '68b-ai-mind-tiefe' ) as $m ) { try { @include_once __DIR__ . '/../modules/' . $m . '.php'; } catch ( \Throwable $e ) { echo "Modul $m: " . $e->getMessage() . "\n"; } }
$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$q = mxwb_quellen(); $je = array(); $z = array();
foreach ( $q as $k => $v ) { $je[ $v[0] ] = ( $je[ $v[0] ] ?? 0 ) + 1; $z[ $v[0] ] = ( $z[ $v[0] ] ?? 0 ) + mb_strlen( $v[2] ); }
foreach ( $je as $b => $n ) { echo str_pad( $b, 22 ) . $n . ' Texte, ' . number_format( $z[ $b ], 0, ',', '.' ) . " Zeichen\n"; }
foreach ( array( 'Selbsterkenntnis', 'Matrix & Realität', 'Academy', 'Klartraum', 'Astralreisen', 'Grundkurs Wandel', 'Wandel mit Alma', 'Dissoziation', 'Erwachen', '52 Wochen', 'Medialität', 'Ruhepol' ) as $b ) { pruefe( ! empty( $je[ $b ] ), "Bereich fehlt: $b" ); }
$ids = array_map( 'mxwb_qid', array_keys( $q ) ); pruefe( count( $ids ) === count( array_unique( $ids ) ), 'Kennungen doppelt' );
foreach ( $q as $k => $v ) { pruefe( ! preg_match( '/\\b(eine[rmn] von uns(?! beiden nicht)|der andere von uns)\\b/iu', str_replace( 'nie „einer von uns“', '', $v[2] ) ), "Wir-Form statt Einer von uns: $k" ); pruefe( ! preg_match( '/<\/?(p|div|details|summary|li|b)\b|\{\{NAME\}\}|\{#\d/', $v[2] ), "HTML oder Platzhalter in $k" ); pruefe( '' !== $v[1], "Titel fehlt: $k" ); }
// Anweisung
$a = implode( '', mxwb_bloecke( true ) );
pruefe( false !== strpos( $a, 'Beantworte die ganze Frage' ), 'Vollständigkeit fehlt' );
pruefe( false === strpos( $a, 'wörtlichen Zitat' ) && false === strpos( $a, 'NPCs sind Menschen' ), 'Alte Zitat-Pflicht oder Sprechproben noch drin' );
pruefe( false === strpos( $a, '{{NAME}}' ), 'Platzhalter im festen Text' );
pruefe( strlen( mxwb_bloecke( false )[1] ) < strlen( mxwb_bloecke( true )[1] ), 'Kurswissen lässt sich weglassen' );
pruefe( mxwb_bloecke( false )[0] === mxwb_bloecke( true )[0], 'Erster Block immer gleich' );
$GLOBALS['MXT_OPT']['mxw_einst'] = array( 'stil' => mxw_stil_standard() ); pruefe( false === strpos( mxwb_stil(), 'ein, zwei Gedanken' ), 'Mitgespeicherter alter Sprachstil wird ignoriert' );
$GLOBALS['MXT_OPT']['mxw_einst'] = array( 'stil' => 'Eigener Stil.' ); pruefe( 'Eigener Stil.' === mxwb_stil(), 'Eigener Sprachstil gilt' );
// Antwort säubern
$qu = array( 2 => array( 'titel' => 'A', 'url' => 'u2' ), 3 => array( 'titel' => 'B', 'url' => 'u3' ), 5 => array( 'titel' => 'C', 'url' => 'u3' ) );
list( $ok, $t, $u ) = mxwb_fertig( 'f', "Hallo [2]. Text.\n\n**QUELLEN:** 3, 5, 9", $qu );
pruefe( 'Hallo. Text.' === $t, 'Technik-Zeile und Nummern entfernt: ' . $t ); pruefe( 'u3' === $u[0]['url'] && 1 === count( $u ), 'Quellen richtig und nicht doppelt' );
// Suche in die Breite: mehrere Suchfragen, gemischte Quellen, Zeit bei 30.000 Abschnitten
mt_srand( 5 ); $vz = function ( $i ) { $v = array(); for ( $j = 0; $j < 256; $j++ ) { $v[] = $j % 8 === $i % 8 ? 1.0 + mt_rand( 0, 99 ) / 100 : mt_rand( 0, 99 ) / 1000; } return $v; };
$voll = in_array( '--voll', $argv, true ) ? 30000 : 1600; $GLOBALS['IDX'] = array(); $typ = array( 'post', 'ext', 'yt', 'app' );
for ( $i = 1; $i <= $voll; $i++ ) { $v = $vz( $i ); $n = sqrt( array_sum( array_map( function ( $x ) { return $x * $x; }, $v ) ) ); foreach ( $v as $a => $b ) { $v[ $a ] = $b / $n; } $GLOBALS['IDX'][] = (object) array( 'id' => $i, 'typ' => $typ[ intdiv( $i, 8 ) % 4 ], 'kv' => base64_encode( pack( 'f*', ...$v ) ), 'qid' => $i, 'titel' => "T$i", 'url' => '', 'teil' => 1, 'von' => 1, 'text' => "Abschnitt $i " . str_repeat( 'x', 900 ) ); }
$t0 = microtime( true ); $top = mxwb_vergleiche( array( $vz( 1 ), $vz( 2 ), $vz( 3 ), $vz( 4 ), $vz( 5 ), $vz( 6 ), $vz( 7 ) ) ); $dt = microtime( true ) - $t0;
if ( $voll > 9999 ) { echo 'Vergleich: ' . round( $dt, 1 ) . ' s, Speicher ' . round( memory_get_peak_usage() / 1048576 ) . " MB (mit Testdaten)\n"; }
pruefe( 7 === count( $top ), 'Jede Suchfrage hat Treffer' ); foreach ( $top as $a => $t ) { foreach ( array( 'app', 'yt', 'art' ) as $c ) { pruefe( count( $t[ $c ] ) > 0 && ( key( $t[ $c ] ) % 8 ) === $a + 1, "Suchfrage $a: bester Treffer in $c passt" ); } }
$GLOBALS['IDX'] = array();
pruefe( array() === mxwb_fertig( 'f', "Text.\nQUELLEN: 0", $qu )[2], 'Ohne passende Stelle keine Titel unter der Antwort' );
// Erlebnisse aus den Videos
$er = include __DIR__ . '/../data/ai-mind-erlebnisse.php'; $vt = mb_strtolower( implode( ' ', array_map( function ( $v ) { return $v['titel']; }, mxw_video_daten() ) ) );
pruefe( count( $er ) >= 20, 'Zu wenige Erlebnisse' );
foreach ( $er as $k => $v ) { pruefe( 3 === count( $v ) && mb_strlen( $v[1] ) > 120 && mb_strlen( $v[0] . $v[1] ) < 900, "Erlebnis $k: Aufbau oder Länge (muss in einen Abschnitt passen)" ); pruefe( ! preg_match( '/\b(Nicki|Jonathan|Shiva|FLUX)\b/iu', $v[1] ), "Erlebnis $k: ohne Namen" ); pruefe( ! preg_match( '/eine[rmn]? von uns/iu', $v[1] ), "Erlebnis $k: Wir-Form" ); $w = explode( ' ', preg_replace( '/[^\p{L}\p{N} ]/u', ' ', mb_strtolower( $v[2] ) ) ); $w = array_filter( $w, function ( $x ) { return mb_strlen( $x ) > 5; } ); pruefe( 'Astralkurs' === $v[2] || $w && false !== mb_strpos( $vt, reset( $w ) ), "Erlebnis $k: Video nicht gefunden" ); }
pruefe( false !== strpos( implode( '', mxwb_bloecke( true ) ), 'Kaffeekanne' ), 'Erzählton fehlt' );
$ab = implode( '', mxwb_bloecke( true ) ); pruefe( false !== strpos( $ab, 'SO WÜRDEN WIR NIE ANTWORTEN' ) && false !== strpos( $ab, 'EINSTIEG: Bei einer allgemeinen Frage' ), 'Ausgewählter Ton oder Einstiegsregel fehlt' );
pruefe( false !== strpos( $ab, 'SCHLUSS: erst etwas' ), 'Regel für den Schluss fehlt' );
pruefe( 'Er wird zu dem, was wir den Fürsorglichen nennen.' === mxwb_fertig( 'f', 'Er wird zu dem, was Nicki und Jonathan den Fürsorglichen nennen.', array() )[1], 'Dritte Person wird zu wir' );
pruefe( 'Wir sind Nicki und Jonathan.' === mxwb_fertig( 'f', 'Wir sind Nicki und Jonathan.', array() )[1], 'Eigener Name bleibt stehen' );
// Eintrag in modules.php
foreach ( require __DIR__ . '/../modules.php' as $mod ) { pruefe( isset( $mod['type'], $mod['on'] ), 'modules.php: type oder on fehlt bei ' . ( $mod['slug'] ?? '?' ) ); }
// Freigabe
$GLOBALS['MXT_ADMIN'] = false; pruefe( ! mxwb_an(), 'Käufer behalten zuerst den alten Stand' ); $GLOBALS['MXT_OPT']['mxwb_offen'] = 1; pruefe( mxwb_an(), 'Freigabe wirkt' );
echo $fehler ? "\nFEHLER (" . count( $fehler ) . "):\n- " . implode( "\n- ", array_slice( $fehler, 0, 25 ) ) . "\n" : "\nALLES OK ($zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
