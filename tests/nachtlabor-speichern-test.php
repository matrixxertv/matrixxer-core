<?php
/**
 * Feste Prüfung fürs Speichern eines Traums in der neuen Nachtlabor-Ansicht (ohne WordPress, mit einer kleinen Ersatz-Datenbank).
 * Aufruf: php tests/nachtlabor-speichern-test.php
 * Geprüft wird: Mein Weg (Wege, Technik-Auswertung), neuer Eintrag mit Protokoll und allen Angaben, Bearbeiten (Tag und Zeit ändern, Angaben bleiben), Protokoll passt zur Art, Astral-Filter in der Liste.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
function add_action() {} function add_filter() {}
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; } function wp_slash( $s ) { return $s; } function wp_json_encode( $x, $f = 0 ) { return json_encode( $x, $f ); }
function current_time( $f ) { return 'G' === $f ? '20' : gmdate( $f, gmmktime( 20, 0, 0, 11, 13, 2026 ) ); } function current_user_can() { return true; } function get_option( $k, $d = false ) { return $d; }
$GLOBALS['META'] = array(); function get_user_meta( $u, $k, $e = false ) { return $GLOBALS['META'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['META'][ $k ] = $v; }
function mxtr_t( $n ) { return 'wp_mxtr_' . $n; } function mxtr_len( $s, $n ) { return mb_substr( (string) $s, 0, $n ); } function mxtr_datum_ok( $d ) { return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) && $d <= '2026-11-13'; }
function mxtr_kat() { return array( 'bild' => array( 'Bilder', array( 'wasser' => 'Wasser' ) ), 'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe' ) ), 'sinne' => array( 'Geruch, Klang, Körper', array( 'vibration' => 'Vibration', 'klang' => 'Klang oder Summen' ) ) ); }
function mxtr_arten() { return array( 'traum' => 'Normaler Traum', 'klar' => 'Klartraum', 'astral' => 'Astralreise', 'astral_v' => 'Astral-Übung', 'hypno' => 'Hypnagog', 'nichts' => 'Nichts erinnert' ); }
function mxtr_schlaf_listen() { return array( 'dauer' => array( 'Wie lange geschlafen?', array( '6' => '6 bis 7 Std', '7' => '7 bis 8 Std' ) ), 'erholt' => array( 'Fühlst du dich ausgeruht?', array( '4' => 'Ausgeruht' ) ) ); }
function mxtr_zeichen_namen() { return array( 'Wasser', 'Fliegen' ); } function mxtr_alma_ok() { return true; } function mxtr_luna_ok() { return true; }
$GLOBALS['TEILEN'] = array(); function mxtr_alma_set( $u, $t, $an ) { $GLOBALS['TEILEN'][ 'alma:' . $t ] = (bool) $an; } function mxtr_luna_set( $u, $t, $an ) { $GLOBALS['TEILEN'][ 'luna:' . $t ] = (bool) $an; }
function mxtr_alma_hat( $u, $t ) { return ! empty( $GLOBALS['TEILEN'][ 'alma:' . $t ] ); } function mxtr_luna_hat( $u, $t ) { return $GLOBALS['TEILEN'][ 'luna:' . $t ] ?? true; }
$GLOBALS['SYNC'] = array(); function mxtr_seq_sync( $u, $t ) { $GLOBALS['SYNC'][] = $t; }
function mxtr_seq_add( $uid, $tag, $d ) { global $wpdb; $wpdb->insert( mxtr_t( 'seq' ), $d + array( 'user_id' => $uid, 'tag' => $tag, 'uhr' => '', 'wann' => 'nacht', 'art' => 'traum', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => '', 'eindruck' => '' ) ); mxtr_seq_sync( $uid, $tag ); }
function mxco_url( $a = array() ) { return '/app/?' . http_build_query( $a ); }
// Ersatz-Datenbank: kennt genau die Abfragen, die das Speichern und die Liste stellen
class MxFakeDb {
	public $rows = array(); public $nr = 0; public $letzte = '';
	public function prepare( $q, ...$a ) { if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; } $i = 0; return preg_replace_callback( '/%[ds]/', function ( $m ) use ( &$i, $a ) { $v = $a[ $i++ ]; return '%d' === $m[0] ? (string) (int) $v : "'" . $v . "'"; }, $q ); }
	private function wo( $q ) { $f = array(); if ( preg_match_all( "/(\w+)=('([^']*)'|\d+)/", $q, $m, PREG_SET_ORDER ) ) { foreach ( $m as $x ) { $f[ $x[1] ] = isset( $x[3] ) && "'" === $x[2][0] ? $x[3] : $x[2]; } } return $f; }
	private function finde( $q ) { $f = $this->wo( $q ); $o = array(); foreach ( $this->rows as $r ) { $ok = true; foreach ( $f as $k => $v ) { if ( (string) ( $r[ $k ] ?? '' ) !== (string) $v ) { $ok = false; } } if ( $ok && false !== strpos( $q, "art IN ('astral','astral_v')" ) && ! in_array( $r['art'], array( 'astral', 'astral_v' ), true ) ) { $ok = false; } if ( $ok ) { $o[] = $r; } } return $o; }
	public function get_row( $q ) { $o = $this->finde( $q ); return $o ? (object) $o[0] : null; }
	public function get_var( $q ) { $this->letzte = $q; $o = $this->finde( $q ); if ( false !== strpos( $q, 'MAX(id)' ) ) { return $o ? max( array_column( $o, 'id' ) ) : null; } return count( $o ); }
	public function get_results( $q ) { if ( false !== strpos( $q, 'GROUP BY LEFT(tag,7)' ) ) { $o = array(); foreach ( $this->finde( preg_replace( '/ GROUP BY.*$/', '', $q ) ) as $r ) { $r = (array) $r; $k = substr( $r['tag'], 0, 7 ); $o[ $k ] = ( $o[ $k ] ?? 0 ) + 1; } return array_map( function ( $k, $c ) { return (object) array( 'm' => $k, 'c' => $c ); }, array_keys( $o ), $o ); }
		$this->letzte = $q; return array_map( function ( $r ) { return (object) $r; }, $this->finde( preg_replace( '/ ORDER BY.*$/', '', $q ) ) ); }
	public function get_col( $q ) { return array( 2026 ); }
	public function insert( $t, $d ) { $d['id'] = ++$this->nr; $this->rows[ $d['id'] ] = $d; }
	public function update( $t, $d, $w ) { $this->rows[ $w['id'] ] = $d + $this->rows[ $w['id'] ]; }
	public function delete( $t, $w ) { unset( $this->rows[ $w['id'] ] ); }
}
$GLOBALS['wpdb'] = $wpdb = new MxFakeDb();
require dirname( __DIR__ ) . '/modules/107-nachtlabor-neu.php';
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

// Protokoll: Art bestimmt die Liste, Fremdes fällt heraus
pruefe( 'astral' === mxnn_pr_art( 'astral_v' ) && 'astral' === mxnn_pr_art( 'astral', 'mittag' ) && 'hypno' === mxnn_pr_art( 'hypno_s' ) && 'hypno' === mxnn_pr_art( 'traum', 'hyp_abend' ) && '' === mxnn_pr_art( 'traum', 'nacht' ) && '' === mxnn_pr_art( 'klar' ), 'Protokoll-Art' );
pruefe( 'a_schwere,a_austritt' === mxnn_pr_rein( array( 'a_austritt', 'h_farben', 'a_schwere', 'quatsch' ), 'astral' ) && '' === mxnn_pr_rein( array( 'a_schwere' ), 'hypno' ) && '' === mxnn_pr_rein( array( 'a_schwere' ), '' ), 'Protokoll säubern: ' . mxnn_pr_rein( array( 'a_austritt', 'h_farben', 'a_schwere' ), 'astral' ) );
pruefe( array( 'a_schwere', 'a_vibration' ) === mxnn_pr_liste( 'a_schwere,a_vibration' ) && array() === mxnn_pr_liste( '' ) && 'Schwere, Wärme, Kribbeln, Vibrationen' === mxnn_pr_text( 'a_schwere,a_vibration' ) && 'Farben und Muster' === mxnn_pr_text( 'h_farben,gibtsnicht' ), 'Protokoll lesen: ' . mxnn_pr_text( 'a_schwere,a_vibration' ) );
pruefe( array( 'vibration' ) === mxnn_tags_sinne( 'gefuehl:ruhe,sinne:vibration,sinne:~Eigenes' ), 'Sinne lesen' );
pruefe( 'sinne:vibration,gefuehl:ruhe' === mxnn_tags_mix( 'sinne:vibration', array( 'ruhe' ), array() ) && 'gefuehl:ruhe,sinne:klang' === mxnn_tags_mix( 'sinne:vibration', array( 'ruhe' ), array(), array( 'klang' ) ) && 'sinne:~Eigenes' === mxnn_tags_mix( 'sinne:vibration,sinne:~Eigenes', array(), array(), array() ), 'Sinne mischen: ' . mxnn_tags_mix( 'sinne:vibration', array( 'ruhe' ), array(), array( 'klang' ) ) );
pruefe( 'MILD (Absicht setzen)' === mxnn_tech_name( 'mildabsichtsetzen' ) && '' === mxnn_tech_name( 'gibtsnicht' ) && '' === mxnn_tech_name( '' ), 'Technik-Name' );

// Neuer Eintrag: Astral-Übung mittags mit Protokoll, Technik und allen Angaben
$_POST = array( 'id' => 0, 'tag' => 'heute', 'wann' => 'mittag', 'text' => 'Der Körper wurde schwer.', 'art' => 'astral_v', 'uhr' => '13:30', 'prda' => 1, 'pr' => array( 'a_schwere', 'a_vibration', 'h_farben' ), 'tk' => 'atemtechnik',
	'kl' => 4, 'titel' => 'Mittagsruhe', 'tgda' => 1, 'gf' => array( 'ruhe' ), 'bi' => array(), 'sida' => 1, 'si' => array( 'vibration' ), 'tzda' => 1, 'tz' => array( 'Wasser' ), 'zfrei' => 'Der Boden war weich', 'orte' => 'Bett', 'personen' => '',
	'intens' => 3, 'e_ton' => 'Summen', 'e_bilder' => '', 'slda' => 1, 'sl' => array( 'dauer' => '7', 'erholt' => 'quatsch' ), 'essenz' => 'OffMatrix', 'teda' => 1, 'luna' => 1 );
list( $f, $id ) = mxnn_save_traum( 1 ); $r = $wpdb->rows[ $id ] ?? array(); $e = json_decode( (string) ( $r['eindruck'] ?? '' ), true );
pruefe( '' === $f && 1 === $id && '2026-11-13' === $r['tag'] && 'mittag' === $r['wann'] && 'astral_v' === $r['art'] && '13:30' === $r['uhr'] && 4 === $r['klarheit'] && 'OffMatrix' === $r['essenz'], 'Neuer Eintrag gespeichert: ' . $f . ' ' . json_encode( $r, JSON_UNESCAPED_UNICODE ) );
pruefe( 'a_schwere,a_vibration' === ( $e['pr'] ?? '' ) && 'atemtechnik' === ( $e['tk'] ?? '' ) && 3 === ( $e['int'] ?? 0 ) && 'Summen' === ( $e['ton'] ?? '' ) && ! isset( $e['bilder'] ) && '7' === ( $e['sl_dauer'] ?? '' ) && ! isset( $e['sl_erholt'] ) && 'Mittagsruhe' === ( $e['titel'] ?? '' ) && 'Der Boden war weich · Wasser' === ( $e['zeichen'] ?? '' ) && 'Bett' === ( $e['orte'] ?? '' ), 'Alle Angaben im Eintrag: ' . json_encode( $e, JSON_UNESCAPED_UNICODE ) );
pruefe( 'gefuehl:ruhe,sinne:vibration' === $r['tags'] && true === $GLOBALS['TEILEN']['luna:2026-11-13'] && false === $GLOBALS['TEILEN']['alma:2026-11-13'], 'Schlagworte und Teilen: ' . $r['tags'] );
$t = mxnn_voll( 1, $id );
pruefe( array( 'a_schwere', 'a_vibration' ) === $t['pr'] && 'atemtechnik' === $t['tk'] && 3 === $t['int'] && array( 'vibration' ) === $t['si'] && 'Der Boden war weich' === $t['zfrei'] && array( 'Wasser' ) === $t['tz'] && 'OffMatrix' === $t['ess'] && 'Summen' === $t['ew']['ton'] && array( 'dauer' => '7' ) === $t['sl'] && 'mittag' === $t['wann'] && '13:30' === $t['uhr'] && array( 0, 1 ) === $t['tei'], 'Zum Bearbeiten kommt alles zurück: ' . json_encode( $t, JSON_UNESCAPED_UNICODE ) );
$inf = array(); foreach ( $t['info'] as $x ) { $inf[ $x[0] ] = $x[1]; }
pruefe( 'Schwere, Wärme, Kribbeln, Vibrationen' === ( $inf['Erlebt'] ?? '' ) && 'Atemtechnik' === ( $inf['Technik'] ?? '' ) && 'Ruhe · Stärke 3 von 5' === ( $inf['Gefühle'] ?? '' ) && 'Vibration' === ( $inf['Geruch, Klang, Körper'] ?? '' ) && '7 bis 8 Std' === ( $inf['Schlaf'] ?? '' ) && 'OffMatrix' === ( $inf['Essenz'] ?? '' ), 'Lesen zeigt die Angaben: ' . json_encode( $inf, JSON_UNESCAPED_UNICODE ) );

// Bearbeiten: anderer Tag, hypnagog, andere Art; Protokoll passt sich an, übrige Angaben bleiben
$GLOBALS['SYNC'] = array(); $_POST = array( 'id' => $id, 'text' => 'Der Körper wurde schwer.', 'art' => 'hypno', 'wada' => 1, 'tag' => '2026-11-11', 'wann' => 'hyp_mittag', 'uhr' => '', 'prda' => 1, 'pr' => array( 'a_schwere', 'h_farben' ), 'tk' => 'atemzaehlen' );
list( $f, $id2 ) = mxnn_save_traum( 1 ); $r = $wpdb->rows[ $id ]; $e = json_decode( (string) $r['eindruck'], true );
pruefe( '' === $f && $id2 === $id && '2026-11-11' === $r['tag'] && 'hyp_mittag' === $r['wann'] && '' === $r['uhr'] && 'hypno' === $r['art'] && 'h_farben' === $e['pr'] && 'Summen' === $e['ton'] && 'OffMatrix' === $r['essenz'] && 3 === $e['int'], 'Bearbeiten mit neuem Tag: ' . json_encode( $r, JSON_UNESCAPED_UNICODE ) );
pruefe( in_array( '2026-11-13', $GLOBALS['SYNC'], true ) && in_array( '2026-11-11', $GLOBALS['SYNC'], true ), 'Beide Tage neu zusammengefasst: ' . implode( ',', $GLOBALS['SYNC'] ) );
// Kein Protokoll bei einem normalen Traum; Datum in der Zukunft wird nicht übernommen
$_POST = array( 'id' => $id, 'art' => 'traum', 'wada' => 1, 'tag' => '2026-12-24', 'wann' => 'nacht', 'prda' => 1, 'pr' => array( 'a_schwere' ), 'tk' => 'seil' ); mxnn_save_traum( 1 ); $r = $wpdb->rows[ $id ]; $e = json_decode( (string) $r['eindruck'], true );
pruefe( '2026-11-11' === $r['tag'] && 'nacht' === $r['wann'] && 'traum' === $r['art'] && ! isset( $e['pr'] ) && ! isset( $e['tk'] ), 'Normaler Traum ohne Protokoll, Datum bleibt: ' . json_encode( $r, JSON_UNESCAPED_UNICODE ) );
// Ohne die neuen Felder (bisherige Ansicht) bleibt alles, was schon da ist
$_POST = array( 'id' => $id, 'kl' => 2 ); mxnn_save_traum( 1 ); $r = $wpdb->rows[ $id ]; $e = json_decode( (string) $r['eindruck'], true );
pruefe( 2 === $r['klarheit'] && 'Summen' === $e['ton'] && 3 === $e['int'] && '7' === $e['sl_dauer'] && 'OffMatrix' === $r['essenz'] && 'gefuehl:ruhe,sinne:vibration' === $r['tags'], 'Kurzes Speichern lässt die übrigen Angaben stehen' );

// Liste: „Astral“ zeigt Astralreisen und Astral-Übungen
$wpdb->insert( 'x', array( 'user_id' => 1, 'tag' => '2026-11-12', 'uhr' => '', 'wann' => 'nacht', 'art' => 'astral', 'klarheit' => 0, 'text' => 'Draußen', 'eindruck' => '', 'tags' => '', 'essenz' => '' ) );
$wpdb->insert( 'x', array( 'user_id' => 1, 'tag' => '2026-11-12', 'uhr' => '', 'wann' => 'mittag', 'art' => 'astral_v', 'klarheit' => 0, 'text' => 'Übung', 'eindruck' => '', 'tags' => '', 'essenz' => '' ) );
$_POST = array( 'art' => 'astral' ); $l = mxnn_liste( 1 ); pruefe( 2 === count( $l['rows'] ) && 2 === $l['total'] && false !== strpos( $wpdb->letzte, "art IN ('astral','astral_v')" ), 'Astral-Filter: ' . count( $l['rows'] ) . ' ' . $wpdb->letzte );
$_POST = array(); $l = mxnn_liste( 1 ); pruefe( 3 === count( $l['rows'] ), 'Ohne Filter alle: ' . count( $l['rows'] ) );

// Mein Weg mit der Ersatz-Datenbank: läuft durch und liefert Wege, Technik-Auswertung und Zahlen
function mxtr_vorsatz_abend() { return '2026-11-13'; }
$wpdb->insert( 'x', array( 'user_id' => 1, 'tag' => '2026-11-10', 'uhr' => '', 'wann' => 'mittag', 'art' => 'astral_v', 'klarheit' => 0, 'text' => 'Vibrationen', 'eindruck' => json_encode( array( 'pr' => 'a_schwere,a_vibration' ) ), 'tags' => '', 'essenz' => '' ) );
$GLOBALS['META']['mxnn_exp'] = array( 'f' => 'astral', 't' => array( 'astral' => 'atemtechnik' ), 'n' => array( '2026-11-10m' => array( 'f' => 'astral', 't' => 'atemtechnik' ), '2026-11-11' => array( 'f' => 'astral', 't' => 'atemtechnik' ), '2026-11-13' => array( 'f' => 'astral', 't' => 'atemtechnik' ) ) );
$w2 = mxnn_weg2( 1, array( 'er' => 3, 'serie' => 1, 'tz' => 2, 'rct' => 0, 'prae' => 0, 'klar' => 0, 'astral' => 1 ), array( (object) array( 'tag' => '2026-11-12', 'art' => 'astral' ), (object) array( 'tag' => '2026-10-01', 'art' => 'traum' ) ) );
pruefe( array( 'wege', 'tw', 'zp' ) === array_keys( $w2 ) && 13 === count( $w2['wege']['astral']['s'] ) && true === $w2['wege']['astral']['s'][3]['ok'] && true === $w2['wege']['astral']['s'][7]['ok'] && 3 === $w2['wege']['astral']['s'][0]['n'], 'Mein Weg Astral: ' . json_encode( $w2['wege']['astral']['s'], JSON_UNESCAPED_UNICODE ) );
pruefe( array( array( 'Atemtechnik', 2, 2, 'Astral' ) ) === $w2['tw'] && 2 === $w2['zp']['av'] && true === $w2['wege']['erinnern']['s'][0]['ok'], 'Technik wirkt und Zahlen: ' . json_encode( array( $w2['tw'], $w2['zp'] ), JSON_UNESCAPED_UNICODE ) );
unset( $GLOBALS['META']['mxnn_exp'] ); $w0 = mxnn_weg2( 1, array(), array() ); pruefe( array() === $w0['tw'] && 4 === count( $w0['wege'] ), 'Mein Weg ohne Experimente' );

echo $fehler ? count( $fehler ) . " FEHLER:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Nachtlabor Speichern, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
