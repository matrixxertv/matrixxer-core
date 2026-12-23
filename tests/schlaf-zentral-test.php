<?php
/**
 * Schlaf zentral (modules/150-schlaf-zentral.php): Logbuch, Mein Tag und Traumtagebuch zeigen für eine Nacht immer denselben Schlaf.
 * Mit den echten Modulen (Logbuch, Morgen-Runde, Traumtagebuch, Nachtlabor, KI-Eintrag) und einer SQLite-Datenbank. Aufruf: php tests/schlaf-zentral-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
if ( ! extension_loaded( 'pdo_sqlite' ) ) { echo "ÜBERSPRUNGEN (pdo_sqlite fehlt)\n"; exit; }
error_reporting( E_ALL & ~E_DEPRECATED ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['META'] = array(); $GLOBALS['LOG'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['META'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['META'][ $k ] = $v; return true; } function delete_user_meta( $u, $k ) { unset( $GLOBALS['META'][ $k ] ); }
function add_action() {} function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v = null ) { return $v; } function do_action() {} function register_activation_hook() {} function wp_next_scheduled() { return true; }
function get_option( $k, $d = false ) { return $d; } function update_option() {} function get_transient() { return false; } function set_transient() {} function delete_transient() {}
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; } function current_user_can() { return true; } function wp_doing_ajax() { return false; } function is_admin() { return false; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; } function wp_slash( $s ) { return $s; } function wp_json_encode( $x, $f = 0 ) { return json_encode( $x, $f ); } function esc_html( $s ) { return htmlspecialchars( (string) $s ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s ); } function esc_url( $s ) { return (string) $s; }
function current_time( $f ) { return 'timestamp' === $f ? time() : gmdate( 'mysql' === $f ? 'Y-m-d H:i:s' : $f ); } function wp_date( $f, $t = null ) { return gmdate( $f, $t ?? time() ); } function admin_url( $p = '' ) { return '/' . $p; } function home_url( $p = '' ) { return '/' . $p; } function wp_create_nonce() { return 'n'; } function wp_generate_password() { return substr( md5( (string) mt_rand() ), 0, 8 ); }
function mxco_url( $a = array() ) { return '/app?' . http_build_query( $a ); } function mxco_limit() { return true; }
function mxkt_log() { return $GLOBALS['LOG']; } function mxkt_log_save( $l ) { $GLOBALS['LOG'] = $l; }
class MxSqlite { public $prefix = 'wp_'; public $insert_id = 0; public $p; public $last_error = '';
	function __construct() { $this->p = new PDO( 'sqlite::memory:' ); $this->p->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION ); }
	function prepare( $q, ...$a ) { if ( isset( $a[0] ) && is_array( $a[0] ) ) { $a = $a[0]; } $i = 0; return preg_replace_callback( '/%[ds]/', function ( $m ) use ( &$i, $a ) { $v = $a[ $i++ ]; return '%d' === $m[0] ? (string) (int) $v : $this->p->quote( (string) $v ); }, $q ); }
	function get_results( $q ) { return $this->p->query( $q )->fetchAll( PDO::FETCH_OBJ ); } function get_row( $q ) { $r = $this->get_results( $q ); return $r[0] ?? null; } function get_var( $q ) { $r = $this->p->query( $q )->fetch( PDO::FETCH_NUM ); return $r ? $r[0] : null; }
	function get_col( $q ) { return $this->p->query( $q )->fetchAll( PDO::FETCH_COLUMN ); }
	function insert( $t, $d ) { $s = $this->p->prepare( "INSERT INTO $t (" . implode( ',', array_keys( $d ) ) . ') VALUES (' . implode( ',', array_fill( 0, count( $d ), '?' ) ) . ')' ); $s->execute( array_values( $d ) ); $this->insert_id = (int) $this->p->lastInsertId(); return 1; }
	function update( $t, $d, $w ) { $s = $this->p->prepare( "UPDATE $t SET " . implode( '=?,', array_keys( $d ) ) . '=? WHERE ' . implode( '=? AND ', array_keys( $w ) ) . '=?' ); $s->execute( array_merge( array_values( $d ), array_values( $w ) ) ); return $s->rowCount(); }
	function delete( $t, $w ) { $s = $this->p->prepare( "DELETE FROM $t WHERE " . implode( '=? AND ', array_keys( $w ) ) . '=?' ); $s->execute( array_values( $w ) ); return $s->rowCount(); }
}
$GLOBALS['wpdb'] = $wpdb = new MxSqlite(); $R = dirname( __DIR__ );
// Nur die beiden Funktionen des Moduls 49, die gebraucht werden (der Rest braucht WordPress)
function mxtg_daten( $u ) { $d = $GLOBALS['META']['mxtg_d'] ?? array(); return is_array( $d ) ? $d : array(); } function mxtg_speichern( $u, $d ) { $GLOBALS['META']['mxtg_d'] = $d; }
foreach ( array( '75-tagebuch-privat', '43-community-traum', '105-morgenrunde', '107-nachtlabor-neu', '108-logbuch-neu', '145-ki-eintrag', '150-schlaf-zentral' ) as $m ) { require_once "$R/modules/$m.php"; }
$sp = 'id INTEGER PRIMARY KEY, user_id INT, tag TEXT, uhr TEXT, wann TEXT, art TEXT, klarheit INT, stimmung INT, tags TEXT, essenz TEXT, text TEXT, eindruck TEXT, datum TEXT';
$wpdb->p->exec( 'CREATE TABLE ' . mxtr_t( 'seq' ) . " ($sp)" ); $wpdb->p->exec( 'CREATE TABLE ' . mxtr_t( 'eintrag' ) . " ($sp)" ); $wpdb->p->exec( 'CREATE TABLE ' . mxtr_t( 'vorsatz' ) . ' (id INTEGER PRIMARY KEY, user_id INT, tag TEXT, art TEXT, text TEXT, datum TEXT)' );
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$h = gmdate( 'Y-m-d' ); $g = gmdate( 'Y-m-d', time() - 3 * 86400 ); $s0 = mxtb_set(); $s0['an'] = array( 'koerper', 'beziehung', 'zyklus' ); mxtb_set_save( $s0 );
function lb( $tag, $k, $v ) { $_POST = array( 'k' => $k, 'v' => $v ); $r = mxln_bt_save( $tag ); $_POST = array(); return $r; }
function traum( $p ) { $_POST = $p; $r = mxnn_save_traum( 1 ); $_POST = array(); return $r; }
function meintag( $tag, $p ) { $_POST = $p; $r = mxmr_save_schlaf( 1, $tag ); $_POST = array(); return $r; }
function alle( $tag ) { // was jede Stelle zeigt
	global $wpdb; $f = mxtb_eintraege()[ $tag ]['f'] ?? array(); $o = array( 'lb' => array( (string) ( $f['ko_dauer'] ?? '' ), (int) ( $f['ko_schlaf'] ?? 0 ) ) );
	if ( gmdate( 'Y-m-d' ) === $tag ) { $s = mxmr_stand( 1 )['schlaf']; $o['mt'] = array( $s['dauer'], $s['erholt'] ); }
	foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=1 AND tag=%s AND wann='nacht' ORDER BY id", $tag ) ) as $r ) { $e = json_decode( $r->eindruck, true ); $o['tr'][] = array( (string) ( $e['sl_dauer'] ?? '' ), (int) ( $e['sl_erholt'] ?? 0 ) ); } return $o;
}
$j = function ( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); };

// 1) Logbuch zuerst, Traum später: der Schlaf ist im Traum schon da
pruefe( '' === lb( $h, 'ko_dauer', '5 bis 6 Stunden' ) && '' === lb( $h, 'ko_schlaf', 2 ), 'Logbuch speichert' ); $a = alle( $h );
pruefe( array( '5', 2 ) === $a['mt'], 'Mein Tag zeigt den Schlaf aus dem Logbuch: ' . $j( $a ) ); pruefe( array( '5', '2' ) === ( mxsz_karte( 1 )[ $h ] ?? 0 ), 'Vorbelegung fürs Traum-Formular' );
list( $f, $id ) = traum( array( 'id' => 0, 'tag' => 'heute', 'wann' => 'nacht', 'text' => 'Wasser überall', 'slda' => 1, 'sldc' => 1, 'sl' => array( 'dauer' => '5', 'erholt' => '2', 'unterbr' => '2' ) ) ); $a = alle( $h );
pruefe( '' === $f && array( array( '5', 2 ) ) === $a['tr'], 'Neuer Traum hat den Schlaf: ' . $j( $a ) );
// 2) Im Traum ändern: 6 bis 7 Stunden gilt überall
traum( array( 'id' => $id, 'text' => 'Wasser überall', 'slda' => 1, 'sldc' => 1, 'slc' => array( 'dauer' ), 'sl' => array( 'dauer' => '6', 'erholt' => '2', 'unterbr' => '2' ) ) ); $a = alle( $h );
pruefe( array( 'lb' => array( '6 bis 7 Stunden', 2 ), 'mt' => array( '6', 2 ), 'tr' => array( array( '6', 2 ) ) ) === $a, 'Änderung im Traum gilt überall: ' . $j( $a ) );
// 3) Mein Tag ändert nur die Erholung, die Dauer bleibt
meintag( $h, array( 'erholt' => 4 ) ); $a = alle( $h ); pruefe( array( 'lb' => array( '6 bis 7 Stunden', 4 ), 'mt' => array( '6', 4 ), 'tr' => array( array( '6', 4 ) ) ) === $a, 'Mein Tag: ' . $j( $a ) );
// 4) Veraltetes Formular (zeigt noch 5), nur der Text geändert: der neuere Schlaf bleibt
traum( array( 'id' => $id, 'text' => 'Neuer Text', 'slda' => 1, 'sldc' => 1, 'sl' => array( 'dauer' => '5', 'erholt' => '', 'unterbr' => '2' ) ) ); pruefe( $a === alle( $h ), 'Altes Formular überschreibt nichts: ' . $j( alle( $h ) ) );
// 5) Zweiter Traum derselben Nacht, dann Logbuch ändern
traum( array( 'id' => 0, 'tag' => 'heute', 'wann' => 'nacht', 'text' => 'Zweiter Traum', 'slda' => 1, 'sldc' => 1, 'slc' => array( 'dauer' ), 'sl' => array( 'dauer' => '8' ) ) ); $a = alle( $h );
pruefe( '8 bis 9 Stunden' === $a['lb'][0] && '8' === $a['mt'][0] && '8' === $a['tr'][0][0] && '8' === $a['tr'][1][0], 'Zweiter Traum: ' . $j( $a ) );
lb( $h, 'ko_dauer', 'Über 10 Stunden' ); $a = alle( $h ); pruefe( 'u10' === $a['mt'][0] && 'u10' === $a['tr'][0][0] && 'u10' === $a['tr'][1][0], 'Logbuch ändert beide Träume: ' . $j( $a ) );
// 6) Ausdrücklich wegnehmen gilt überall, Mittagsschlaf bleibt für sich
lb( $h, 'ko_dauer', '' ); $a = alle( $h ); pruefe( array( '', 4 ) === $a['lb'] && array( '', 4 ) === $a['mt'] && '' === $a['tr'][0][0] && '' === $a['tr'][1][0], 'Weggenommen: ' . $j( $a ) );
traum( array( 'id' => 0, 'tag' => 'heute', 'wann' => 'mittag', 'text' => 'Nickerchen', 'slda' => 1, 'sldc' => 1, 'slc' => array( 'dauer' ), 'sl' => array( 'dauer' => 'u3' ) ) ); pruefe( '' === alle( $h )['lb'][0], 'Mittagsschlaf ändert die Nacht nicht' );
// 7) Früherer Tag, „Weiß ich nicht“, ältere grobe Angabe
lb( $g, 'ko_dauer', '7 bis 8 Stunden' ); list( , $i2 ) = traum( array( 'id' => 0, 'tag' => $g, 'wann' => 'nacht', 'text' => 'Früher' ) ); $a = alle( $g ); pruefe( '7' === $a['tr'][0][0], 'Früherer Tag: ' . $j( $a ) );
traum( array( 'id' => $i2, 'text' => 'Früher', 'slda' => 1, 'sldc' => 1, 'slc' => array( 'dauer' ), 'sl' => array( 'dauer' => 'w' ) ) ); $a = alle( $g ); pruefe( '' === $a['lb'][0] && 'w' === $a['tr'][0][0], 'Weiß ich nicht: ' . $j( $a ) );
$alt = gmdate( 'Y-m-d', time() - 9 * 86400 ); $e = mxtb_eintraege(); $e[ $alt ] = array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array( 'ko_dauer' => 'Über 8 Stunden' ) ); $GLOBALS['META']['mxtb_e'] = $e; mxtb_cache_leer( 1 );
traum( array( 'id' => 0, 'tag' => $alt, 'wann' => 'nacht', 'text' => 'Alt', 'slda' => 1, 'sldc' => 1, 'sl' => array() ) ); $a = alle( $alt ); pruefe( 'Über 8 Stunden' === $a['lb'][0] && '' === $a['tr'][0][0], 'Alte grobe Angabe bleibt: ' . $j( $a ) );
// 8) Traum auf einen anderen Tag verschoben: dort gilt der Schlaf jener Nacht
$z = gmdate( 'Y-m-d', time() - 5 * 86400 ); lb( $z, 'ko_dauer', '4 bis 5 Stunden' ); list( , $i3 ) = traum( array( 'id' => 0, 'tag' => 'heute', 'wann' => 'nacht', 'text' => 'Wandert', 'slda' => 1, 'sldc' => 1, 'slc' => array( 'dauer' ), 'sl' => array( 'dauer' => '9' ) ) );
traum( array( 'id' => $i3, 'text' => 'Wandert', 'wada' => 1, 'tag' => $z, 'wann' => 'nacht' ) ); $a = alle( $z ); pruefe( '4 bis 5 Stunden' === $a['lb'][0] && array( '4', 4 ) !== $a['tr'][0][0] && '4' === $a['tr'][0][0], 'Verschoben: ' . $j( $a ) );
// 9) KI-Eintrag: Schlafqualität geht in den Traum, Körper und Beziehung in „Wie geht es mir?“, nur eingestellte Tageszeiten
$n = mxke_sauber( array( 'typ' => 'schlaf', 'von' => $g, 'bis' => $g, 'wert' => 3 ), $h ); mxke_anwenden( $n, false, $h ); $a = alle( $g ); pruefe( 3 === $a['lb'][1] && 3 === $a['tr'][0][1], 'KI-Schlaf: ' . $j( $a ) );
$s0 = mxtb_set(); $s0['sz'] = 'mittag'; mxtb_set_save( $s0 ); foreach ( array( 'koerper' => 4, 'beziehung' => 5, 'energie' => 2 ) as $t => $w ) { mxke_anwenden( mxke_sauber( array( 'typ' => $t, 'von' => $g, 'bis' => $g, 'wert' => $w ), $h ), false, $h ); }
$x = mxtb_eintraege()[ $g ]; $w = mxln_bt_werte( $x ); pruefe( 4 === ( $w['ko_gesamt_mittag'] ?? 0 ) && 5 === ( $w['be_stim_mittag'] ?? 0 ) && ! isset( $x['f']['ko_gesamt_abend'] ) && 4 === $x['f']['ko_gesamt'] && ! isset( $x['f']['en_abend'] ) && 2 === $x['en'], 'KI Körper und Beziehung: ' . $j( $x['f'] ) );
// 10) Klartraum-Angaben folgen dem Schlaf
$GLOBALS['LOG'] = array( $h => array( '_f' => array( 'alkohol', 'kurz' ) ) ); lb( $h, 'ko_dauer', '7 bis 8 Stunden' ); $l = $GLOBALS['LOG'][ $h ]['_f']; sort( $l ); pruefe( array( 'alkohol', 'wach' ) === $l, 'Faktoren: ' . $j( $l ) );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK (Schlaf zentral, $zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
