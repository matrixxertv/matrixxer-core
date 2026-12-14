<?php
/**
 * Prüfung für den KI-Eintrag (Mein Tag, modules/145-ki-eintrag.php). Aufruf (Kommandozeile, ohne WordPress):
 *   php tests/ki-eintrag-test.php
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/test/' );
$GLOBALS['T_ADMIN'] = true;
function is_user_logged_in() { return true; }
function current_user_can( $c ) { return $GLOBALS['T_ADMIN']; }
function get_current_user_id() { return 1; }
function get_option( $k, $d = false ) { return $d; }
function add_filter() {} function add_action() {}
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? gmmktime( 10, 0, 0, 12, 14, 2026 ) : $t ); }
function current_time( $t ) { return gmmktime( 10, 0, 0, 12, 14, 2026 ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }

// Ersatz für Logbuch, Check-in und Zyklus (im Speicher)
$GLOBALS['E'] = array(); $GLOBALS['G'] = array(); $GLOBALS['S'] = array( 'an' => array( 'zyklus' ), 'zyk' => array( '2026-12-01' ), 'ov' => array(), 'pe' => array(), 'in' => array() );
function mxtb_eintraege() { return $GLOBALS['E']; }
function mxtb_eintraege_save( $e ) { ksort( $e ); $GLOBALS['E'] = $e; }
function mxtg_daten( $u ) { return $GLOBALS['G']; }
function mxtg_speichern( $u, $d ) { $GLOBALS['G'] = $d; }
function mxln_felder( $x, $f ) { foreach ( $f as $k => $v ) { $x['f'][ $k ] = $v; } return $x; }
function mxtb_set() { return $GLOBALS['S']; }
function mxtb_set_save( $s ) { $GLOBALS['S'] = $s; }
function mxtb_ein( $b, $s = null ) { return in_array( $b, $GLOBALS['S']['an'], true ); }
function mxtr_arten() { return array( 'traum' => 'Normaler Traum', 'klar' => 'Klartraum', 'nichts' => 'Nichts erinnert' ); }

require __DIR__ . '/../modules/145-ki-eintrag.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
$h = '2026-12-14';

// Datum und Tage
pruefe( '' === mxke_datum( '2026-12-15', $h ), 'Zukunft ist nicht erlaubt' );
pruefe( '' === mxke_datum( '2026-02-30', $h ), 'ungültiges Datum wird abgelehnt' );
pruefe( '' === mxke_datum( '2024-01-01', $h ), 'zu alt wird abgelehnt' );
pruefe( '2026-12-14' === mxke_datum( '2026-12-14', $h ), 'heute ist erlaubt' );
pruefe( 14 === count( mxke_tage( '2026-12-01', '2026-12-14' ) ), 'zwei Wochen = 14 Tage' );
pruefe( 60 === count( mxke_tage( '2026-01-01', '2026-12-14' ) ), 'höchstens 60 Tage' );

// Einträge säubern
$s = mxke_sauber( array( 'typ' => 'stimmung', 'von' => '2026-12-01', 'bis' => '2026-12-14', 'wert' => 4, 'zeit' => 'beide' ), $h );
pruefe( $s && 4 === $s['wert'] && '2026-12-01' === $s['von'], 'Stimmung über Zeitraum' );
pruefe( null === mxke_sauber( array( 'typ' => 'stimmung', 'von' => '2026-12-01', 'wert' => 9 ), $h ), 'Wert 9 wird abgelehnt' );
pruefe( null === mxke_sauber( array( 'typ' => 'unsinn', 'tag' => '2026-12-01' ), $h ), 'unbekannte Art wird abgelehnt' );
$s = mxke_sauber( array( 'typ' => 'stimmung', 'von' => '2026-12-14', 'bis' => '2026-12-01', 'wert' => 3 ), $h );
pruefe( $s && '2026-12-01' === $s['von'] && '2026-12-14' === $s['bis'], 'vertauschter Zeitraum wird gedreht' );
$s = mxke_sauber( array( 'typ' => 'traum', 'tag' => '2026-12-14', 'text' => 'Ich bin geflogen.', 'art' => 'klartraum-quatsch' ), $h );
pruefe( $s && 'traum' === $s['art'] && 'nacht' === $s['wann'], 'Traum: unbekannte Art wird zu traum' );
pruefe( null === mxke_sauber( array( 'typ' => 'traum', 'tag' => '2026-12-14', 'text' => '', 'art' => 'traum' ), $h ), 'Traum ohne Text wird abgelehnt' );
$s = mxke_sauber( array( 'typ' => 'intim', 'tage' => array( '2026-12-10', '2026-12-10', 'x', '2026-12-12' ) ), $h );
pruefe( $s && array( '2026-12-10', '2026-12-12' ) === $s['tage'], 'Intim: doppelte und ungültige Tage fallen weg' );
pruefe( mxke_sauber( array( 'typ' => 'lichtblick', 'tag' => '2026-12-13', 'text' => str_repeat( 'a', 300 ) ), $h )['text'] === str_repeat( 'a', 200 ), 'Lichtblick höchstens 200 Zeichen' );

// JSON der KI lesen
$j = mxke_json_lesen( "Hier:\n```json\n{\"eintraege\":[],\"fragen\":[{\"id\":\"f1\",\"frage\":\"Wann?\"}],\"hinweis\":\"\"}\n```" );
pruefe( is_array( $j ) && 'Wann?' === $j['fragen'][0]['frage'], 'JSON mit Text drumherum wird gelesen' );
pruefe( null === mxke_json_lesen( 'kein json' ), 'kein JSON gibt null' );

// Eintragen: Stimmung über zwei Wochen füllt nur Lücken
$GLOBALS['G']['2026-12-05'] = array( 'c' => array( 'mittag' => array( 's' => 2, 't' => '' ) ) );
$n = mxke_sauber( array( 'typ' => 'stimmung', 'von' => '2026-12-01', 'bis' => '2026-12-14', 'wert' => 4, 'zeit' => 'beide' ), $h );
$r = mxke_anwenden( $n, true, $h );
pruefe( 14 === $r['neu'] && 0 === $r['skip'], 'Probelauf: 14 Tage, weil am 5. nur Tagsüber belegt ist (abends frei)' );
pruefe( 2 === $GLOBALS['G']['2026-12-05']['c']['mittag']['s'] && ! isset( $GLOBALS['G']['2026-12-01'] ), 'Probelauf schreibt nichts' );
$r = mxke_anwenden( $n, false, $h );
pruefe( 4 === $GLOBALS['G']['2026-12-01']['c']['mittag']['s'] && 4 === $GLOBALS['G']['2026-12-01']['c']['abend']['s'], 'Beide Tageszeiten gesetzt' );
pruefe( 2 === $GLOBALS['G']['2026-12-05']['c']['mittag']['s'] && 4 === $GLOBALS['G']['2026-12-05']['c']['abend']['s'], 'Vorhandener Wert bleibt, Lücke wird gefüllt' );
$r = mxke_anwenden( $n, false, $h );
pruefe( 14 === $r['skip'] && 0 === $r['neu'], 'Zweiter Lauf: alles schon da, nichts passiert' );
$n1 = mxke_sauber( array( 'typ' => 'stimmung', 'von' => '2026-12-05', 'bis' => '2026-12-05', 'wert' => 5, 'zeit' => 'mittag' ), $h );
mxke_anwenden( $n1, false, $h );
pruefe( 5 === $GLOBALS['G']['2026-12-05']['c']['mittag']['s'], 'Ein einzelner Tag ersetzt den vorhandenen Wert' );

// Energie und Beziehung
$n = mxke_sauber( array( 'typ' => 'energie', 'von' => '2026-12-10', 'bis' => '2026-12-11', 'wert' => 3, 'zeit' => 'beide' ), $h );
mxke_anwenden( $n, false, $h );
pruefe( 3 === $GLOBALS['E']['2026-12-10']['f']['en_mittag'] && 3 === $GLOBALS['E']['2026-12-11']['f']['en_abend'], 'Energie je Tageszeit gesetzt' );
$GLOBALS['E']['2026-12-10']['f']['be_stim'] = 2;
$n = mxke_sauber( array( 'typ' => 'beziehung', 'von' => '2026-12-09', 'bis' => '2026-12-11', 'wert' => 5 ), $h );
$r = mxke_anwenden( $n, false, $h );
pruefe( 2 === $r['neu'] && 1 === $r['skip'] && 2 === $GLOBALS['E']['2026-12-10']['f']['be_stim'] && 5 === $GLOBALS['E']['2026-12-11']['f']['be_stim'], 'Beziehung füllt nur Lücken' );

// Zyklus und Intimität
$n = mxke_sauber( array( 'typ' => 'intim', 'tage' => array( '2026-12-12', '2026-12-13' ) ), $h );
$r = mxke_anwenden( $n, false, $h );
pruefe( 2 === $r['neu'] && array( '2026-12-12', '2026-12-13' ) === $GLOBALS['S']['in'], 'Intim eingetragen' );
$r = mxke_anwenden( $n, false, $h );
pruefe( 2 === $r['skip'] && 2 === count( $GLOBALS['S']['in'] ), 'Intim doppelt: nichts doppelt' );
$n = mxke_sauber( array( 'typ' => 'eisprung', 'tag' => '2026-12-12' ), $h );
mxke_anwenden( $n, false, $h );
pruefe( array( '2026-12-12' ) === $GLOBALS['S']['ov'], 'Eisprung eingetragen' );
$GLOBALS['S']['an'] = array();
$r = mxke_anwenden( $n, false, $h );
pruefe( '' !== $r['fehl'], 'Zyklus ausgeschaltet: Hinweis statt Eintrag' );

// Sichtbarkeit
$GLOBALS['T_ADMIN'] = false;
pruefe( false === mxke_ok(), 'Nicht-Admins sehen es erst, wenn es geöffnet wird' );

echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
