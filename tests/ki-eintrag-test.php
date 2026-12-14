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

// Ersatz für Beobachter, Zähler Dankbarkeit und Benutzer-Meta (seit 1.855.0)
$GLOBALS['M'] = array(); $GLOBALS['RS'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function mxbo_tag( $ts ) { return gmdate( 'Y-m-d', (int) $ts ); }
function mxbo_starts( $u ) { $s = $GLOBALS['M']['mxbo_js'] ?? array(); return is_array( $s ) ? $s : array(); }
function mxbo_alle( $u ) { return $GLOBALS['M']['mxbo_e'] ?? array(); }
function mxbo_speichern( $u, $e ) { $GLOBALS['M']['mxbo_e'] = array_values( $e ); }
function mxbo_oa_auto( $u, $w ) { $GLOBALS['OA'][] = $w; return ''; }
function mxbo_sprung_arten_je() { return array( 's' => array( 'Ort oder Umgebung anders', 'Déjà-vu', 'Anderes' ) ); }
function mxz_t() { return 'mxz'; }
class T_Wpdb { public $rows = array();
	function prepare( $q, ...$a ) { return $q . '|' . implode( '|', $a ); }
	function get_var( $q ) { $a = explode( '|', $q ); array_shift( $a ); $n = 0; foreach ( $this->rows as $r ) { if ( $r['tag'] === $a[1] && ( ! isset( $a[2] ) || $r['notiz'] === $a[2] ) ) { $n++; } } return $n; }
	function insert( $t, $r ) { $this->rows[] = $r; return 1; } }
$wpdb = new T_Wpdb();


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


// ---- 1.855.0: Lichtblicke ins Glas, Startaspekt, Aspektwechsel, Reality Switch, feste Fragen ----
$g = mxke_sauber( array( 'typ' => 'glas', 'von' => '2026-12-10', 'bis' => '2026-12-12', 'anzahl' => 99 ), $h );
pruefe( $g && 20 === $g['anzahl'] && '2026-12-12' === $g['bis'], 'Glas: höchstens 20 je Tag, Zeitraum bleibt' );
pruefe( null === mxke_sauber( array( 'typ' => 'glas', 'von' => '2026-12-10', 'anzahl' => 0 ), $h ), 'Glas ohne Anzahl wird abgelehnt' );
$wpdb->rows[] = array( 'tag' => '2026-12-10', 'notiz' => 'Sonne' );
$g = mxke_sauber( array( 'typ' => 'glas', 'von' => '2026-12-10', 'bis' => '2026-12-10', 'anzahl' => 3 ), $h );
$r = mxke_anwenden( $g, true, $h );
pruefe( 1 === $r['neu'] && 1 === count( $wpdb->rows ), 'Glas Probelauf schreibt nichts' );
$r = mxke_anwenden( $g, false, $h );
pruefe( 1 === $r['neu'] && 3 === count( $wpdb->rows ), 'Glas: ein Tag wird auf drei aufgefüllt (ein Lichtblick war schon da)' );
$r = mxke_anwenden( $g, false, $h );
pruefe( 1 === $r['skip'] && 3 === count( $wpdb->rows ), 'Glas doppelt: nichts doppelt' );
$g = mxke_sauber( array( 'typ' => 'glas', 'von' => '2026-12-10', 'bis' => '2026-12-12', 'anzahl' => 1 ), $h );
$r = mxke_anwenden( $g, false, $h );
pruefe( 2 === $r['neu'] && 1 === $r['skip'] && 5 === count( $wpdb->rows ), 'Glas über Zeitraum füllt nur Tage ohne Lichtblick' );

$a = mxke_sauber( array( 'typ' => 'startaspekt', 'von' => '2026-12-10', 'bis' => '2026-12-12', 'text' => 'Der Optimist' ), $h );
pruefe( $a && 'Der Optimist' === $a['text'], 'Startaspekt gesäubert' );
pruefe( null === mxke_sauber( array( 'typ' => 'startaspekt', 'von' => '2026-12-10', 'text' => '' ), $h ), 'Startaspekt ohne Aspekt wird abgelehnt' );
$r = mxke_anwenden( $a, false, $h );
pruefe( 3 === $r['neu'] && 3 === count( $GLOBALS['M']['mxbo_js'] ), '„Meistens Der Optimist“: alle drei Tage bekommen den Startaspekt' );
$a2 = mxke_sauber( array( 'typ' => 'startaspekt', 'von' => '2026-12-10', 'bis' => '2026-12-12', 'text' => 'Das Kind' ), $h );
$r = mxke_anwenden( $a2, false, $h );
pruefe( 3 === $r['skip'] && 0 === $r['neu'] && 'Der Optimist' === $GLOBALS['M']['mxbo_js'][0]['w'], 'Zeitraum überschreibt vorhandene Startaspekte nicht' );
$a3 = mxke_sauber( array( 'typ' => 'startaspekt', 'von' => '2026-12-11', 'bis' => '2026-12-11', 'text' => 'Das Kind' ), $h );
$r = mxke_anwenden( $a3, false, $h );
$w = array_map( function ( $x ) { return $x['w']; }, $GLOBALS['M']['mxbo_js'] );
pruefe( 1 === $r['ersetzt'] && 3 === count( $w ) && in_array( 'Das Kind', $w, true ) && 2 === count( array_keys( $w, 'Der Optimist', true ) ), 'Ein einzelner Tag ersetzt den Startaspekt' );

$w1 = mxke_sauber( array( 'typ' => 'aspektwechsel', 'tag' => '2026-12-12', 'text' => 'Der Wütende' ), $h );
$r = mxke_anwenden( $w1, false, $h );
pruefe( 1 === $r['neu'] && 'a' === $GLOBALS['M']['mxbo_e'][0]['k'] && 'Der Wütende' === $GLOBALS['M']['mxbo_e'][0]['w'] && array( 'Der Wütende' ) === $GLOBALS['OA'], 'Aspektwechsel im Beobachter eingetragen und dem Oberaspekt zugeordnet' );
$r = mxke_anwenden( $w1, false, $h );
pruefe( 1 === $r['skip'] && 1 === count( $GLOBALS['M']['mxbo_e'] ), 'Aspektwechsel doppelt: nichts doppelt' );

$rs = mxke_sauber( array( 'typ' => 'realityswitch', 'tag' => '2026-12-12', 'text' => 'Der Schlüssel lag woanders', 'art' => 'Quatsch' ), $h );
pruefe( $rs && 'Anderes' === $rs['art'], 'Reality Switch: unbekannte Art wird zu Anderes' );
$rs['art'] = 'Déjà-vu'; $r = mxke_anwenden( $rs, false, $h );
$x = $GLOBALS['M']['mxbo_e'][1];
pruefe( 1 === $r['neu'] && 's' === $x['k'] && 'Déjà-vu' === $x['w'] && 'Der Schlüssel lag woanders' === $x['t'], 'Reality Switch im Beobachter eingetragen' );
pruefe( null === mxke_sauber( array( 'typ' => 'realityswitch', 'tag' => '2026-12-12', 'text' => 'x' ), $h ), 'Reality Switch ohne Beschreibung wird abgelehnt' );

// Feste Fragen: nur zu Themen, die noch offen sind
$q = mxke_fragen( array( 'fragen' => array(), 'bezug' => 'in den letzten zwei Wochen' ), array(), 0, array() );
pruefe( 5 === count( $q ) && false !== strpos( $q[0]['f'], 'in den letzten zwei Wochen' ), 'Ohne Angaben fragt die App alle fünf Themen, mit dem Zeitbezug' );
$q = mxke_fragen( array( 'abgedeckt' => array( 'traum', 'unsinn' ), 'fragen' => array( array( 'frage' => 'Wann war das?' ) ) ), array( 'lichtblick' => 1 ), 0, array( array( 'typ' => 'startaspekt' ) ) );
$ks = array_map( function ( $z ) { return $z['k']; }, $q );
pruefe( array( '', 'aspektwechsel', 'realityswitch' ) === $ks && false !== strpos( $q[1]['f'], 'heute' ), 'Erledigte Themen (abgedeckt, schon gefragt, als Eintrag da) werden nicht noch einmal gefragt' );
pruefe( array() === mxke_fragen( array(), array(), 2, array() ), 'Ab Runde 2 keine Fragen mehr' );
pruefe( 'lichtblick' === mxke_thema( 'glas' ) && 'lichtblick' === mxke_thema( 'lichtblick' ) && '' === mxke_thema( 'stimmung' ), 'Zuordnung Art zu Thema' );
$sy = mxke_system( $h, 0 );
pruefe( false !== strpos( $sy, 'meistens' ) && false !== strpos( $sy, 'BEREITS EINGETRAGEN' ) && false !== strpos( $sy, 'abgedeckt' ) && false !== strpos( $sy, 'realityswitch' ), 'Systemtext kennt meistens, bereits eingetragen und die neuen Arten' );
pruefe( false === strpos( mxke_beschr( array( 'typ' => 'intim', 'tage' => array( '2026-12-12' ), 'text' => 'geheim' ) ), 'geheim' ), 'Beschreibung für den nächsten Durchgang nennt bei Intimität nur das Datum' );

// Sichtbarkeit
$GLOBALS['T_ADMIN'] = false;
pruefe( false === mxke_ok(), 'Nicht-Admins sehen es erst, wenn es geöffnet wird' );

echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
