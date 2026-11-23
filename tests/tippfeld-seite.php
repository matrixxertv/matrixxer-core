<?php
/**
 * Test-Bühne für das Tippfeld (modules/122-tippfeld.php), ohne WordPress:
 *   php -S 127.0.0.1:8799 tests/tippfeld-seite.php
 * Seiten: /?seite=lo (Logbuch mit Check-in, Körper, Zyklus, Beziehung), se (Selbsterkenntnis mit Widerständen), nl (Nachtlabor mit Traum-Formular), admin (Prüfliste), form (Feld in einem Formular).
 * /?reset=1 leert die Testdaten. Die Daten liegen als kleine Datei im Temp-Ordner. Benutzt von tests/tippfeld-browser.js.
 */
error_reporting( E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 ); define( 'WEEK_IN_SECONDS', 604800 );
$GLOBALS['MXT_CLI'] = PHP_SAPI === 'cli';
$GLOBALS['MXT_M'] = sys_get_temp_dir() . '/mxtp-test-meta' . ( $GLOBALS['MXT_CLI'] ? '-cli' : '' ) . '.json';
if ( isset( $_GET['reset'] ) || $GLOBALS['MXT_CLI'] ) { @unlink( $GLOBALS['MXT_M'] ); }
$GLOBALS['MXT_D'] = is_file( $GLOBALS['MXT_M'] ) ? (array) json_decode( (string) file_get_contents( $GLOBALS['MXT_M'] ), true ) : array( 'mxbn_bild' => 1 );
$GLOBALS['MXT_A'] = array();
function mxt_sichern() { file_put_contents( $GLOBALS['MXT_M'], json_encode( $GLOBALS['MXT_D'], JSON_UNESCAPED_UNICODE ) ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_D'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_D'][ $k ] = $v; mxt_sichern(); return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['MXT_D'][ $k ] ); mxt_sichern(); return true; }
function add_action( $h, $f = null ) { $GLOBALS['MXT_A'][ $h ] = $f; } function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v = null ) { return $v; } function do_action() {}
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : (int) $t ); } function current_time( $f ) { return 'timestamp' === $f ? time() : ( 'mysql' === $f ? gmdate( 'Y-m-d H:i:s' ) : gmdate( $f ) ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); } function wp_timezone_string() { return 'UTC'; }
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; } function current_user_can() { return true; } function user_can() { return true; } function is_admin() { return false; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; }
function wp_json_encode( $x, $f = 0 ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); } function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function wp_unslash( $s ) { return $s; } function wp_slash( $s ) { return $s; }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_create_nonce() { return 'n'; } function check_ajax_referer() { return true; } function wp_verify_nonce() { return 1; } function admin_url( $p = '' ) { return '/?ajax=1'; } function home_url( $p = '' ) { return $p; } function mxco_url( $a = array() ) { $m = array( 'selbsterkenntnis' => 'se', 'matrix' => 'ma', 'medial' => 'me', 'privat' => 'lo', 'nachtlabor' => 'nl' ); if ( isset( $a['ansicht'], $m[ $a['ansicht'] ] ) ) { $a['seite'] = $m[ $a['ansicht'] ]; } return '/?' . http_build_query( $a ); }
function get_option( $k, $d = false ) { return $GLOBALS['MXT_D']['__opt'][ $k ] ?? $d; } function update_option( $k, $v, $a = null ) { $GLOBALS['MXT_D']['__opt'][ $k ] = $v; mxt_sichern(); return true; } function get_transient() { return false; } function set_transient() { return true; } function delete_transient() { return true; } function wp_doing_ajax() { return isset( $_GET['ajax'] ); }
function wp_nonce_field() { return ''; } function plugins_url( $p = '' ) { return '/' . $p; } function wp_get_current_user() { return (object) array( 'ID' => 1, 'display_name' => 'Test' ); } function get_userdata() { return wp_get_current_user(); } function wp_generate_password( $n = 8 ) { return substr( md5( uniqid( '', true ) ), 0, $n ); }
class MxtStop extends Exception { public $payload; }
function wp_send_json_success( $d = null ) { if ( $GLOBALS['MXT_CLI'] ) { $e = new MxtStop( 'ok' ); $e->payload = array( 'success' => true, 'data' => $d ); throw $e; } header( 'Content-Type: application/json' ); echo json_encode( array( 'success' => true, 'data' => $d ), JSON_UNESCAPED_UNICODE ); exit; }
function wp_send_json_error( $d = null ) { if ( $GLOBALS['MXT_CLI'] ) { $e = new MxtStop( 'fehler' ); $e->payload = array( 'success' => false, 'data' => $d ); throw $e; } header( 'Content-Type: application/json' ); echo json_encode( array( 'success' => false, 'data' => $d ), JSON_UNESCAPED_UNICODE ); exit; }
// Ersatz-Datenbank für Traumjournal (mxtr_seq) und Zähler (mxz_log): Zeilen liegen mit in der Testdatei
class MxqeFakeDb {
	public $insert_id = 0;
	private function &t( $n ) { if ( ! isset( $GLOBALS['MXT_D']['__db'][ $n ] ) ) { $GLOBALS['MXT_D']['__db'][ $n ] = array(); } return $GLOBALS['MXT_D']['__db'][ $n ]; }
	public function prepare( $q, ...$a ) { if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; } $i = 0; return preg_replace_callback( '/%[ds]/', function ( $m ) use ( &$i, $a ) { $v = $a[ $i++ ]; return '%d' === $m[0] ? (string) (int) $v : "'" . $v . "'"; }, $q ); }
	private function tab( $q ) { return preg_match( '/(?:FROM|INTO)\s+(\w+)/', $q, $m ) ? $m[1] : ''; }
	private function finde( $q ) { $f = array(); $w = (string) preg_replace( '/^.*?WHERE/s', '', $q ); if ( preg_match_all( "/(\w+)=('([^']*)'|\d+)/", $w, $m, PREG_SET_ORDER ) ) { foreach ( $m as $x ) { $f[ $x[1] ] = "'" === $x[2][0] ? $x[3] : $x[2]; } }
		$o = array(); foreach ( $this->t( $this->tab( $q ) ) as $r ) { $ok = true; foreach ( $f as $k => $v ) { if ( (string) ( $r[ $k ] ?? '' ) !== (string) $v ) { $ok = false; } } if ( $ok && false !== strpos( $q, "art<>'nichts'" ) && 'nichts' === ( $r['art'] ?? '' ) ) { $ok = false; } if ( $ok ) { $o[] = $r; } } return $o; }
	public function get_row( $q ) { $o = $this->finde( $q ); return $o ? (object) $o[0] : null; }
	public function get_var( $q ) { $o = $this->finde( $q ); if ( false !== strpos( $q, 'MAX(id)' ) ) { return $o ? max( array_column( $o, 'id' ) ) : null; } if ( false !== strpos( $q, 'TIMESTAMPDIFF' ) ) { return null; } return count( $o ); }
	public function get_results( $q, $wie = null ) { if ( null !== $wie ) { return array(); } return array_map( function ( $r ) { return (object) $r; }, $this->finde( preg_replace( '/ ORDER BY.*$/s', '', $q ) ) ); }
	public function get_col( $q ) { return false !== strpos( $q, 'YEAR(' ) ? array( (int) gmdate( 'Y' ) ) : array_column( $this->finde( preg_replace( '/ ORDER BY.*$/s', '', $q ) ), 'id' ); }
	public function insert( $t, $d ) { $l = &$this->t( $t ); $d['id'] = $l ? max( array_keys( $l ) ) + 1 : 1; $l[ $d['id'] ] = $d; $this->insert_id = $d['id']; mxt_sichern(); return 1; }
	public function update( $t, $d, $w ) { $l = &$this->t( $t ); if ( isset( $l[ $w['id'] ] ) ) { $l[ $w['id'] ] = $d + $l[ $w['id'] ]; mxt_sichern(); } return 1; }
	public function delete( $t, $w ) { $l = &$this->t( $t ); unset( $l[ $w['id'] ] ); mxt_sichern(); return 1; }
	public function query( $q ) { foreach ( $this->finde( $q ) as $r ) { $this->delete( $this->tab( $q ), array( 'id' => $r['id'] ) ); } return 1; }
	public function suppress_errors( $x = true ) { return false; } public $last_error = '';
	public function zeilen( $t ) { return array_values( $this->t( $t ) ); }
}
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }
$GLOBALS['wpdb'] = $wpdb = new MxqeFakeDb();
// Traumjournal und Zähler: nur was das Speichern braucht (wie in tests/nachtlabor-speichern-test.php)
function mxtr_t( $n ) { return 'wp_mxtr_' . $n; } function mxz_t() { return 'wp_mxz_log'; } function mxtr_len( $s, $n ) { return mb_substr( (string) $s, 0, $n ); } function mxtr_datum_ok( $d ) { return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) && $d <= gmdate( 'Y-m-d' ); }
function mxtr_kat_roh() { return array( 'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe', 'angst' => 'Angst' ) ) ); }
function mxtr_kat() { return array( 'bild' => array( 'Bilder', array( 'wasser' => 'Wasser' ) ), 'gefuehl' => array( 'Gefühle', mxgf_traum_liste( array( 'ruhe' => 'Ruhe', 'angst' => 'Angst' ) ) ), 'sinne' => array( 'Geruch, Klang, Körper', array( 'vibration' => 'Vibration' ) ) ); }
function mxtr_arten() { return array( 'traum' => 'Normaler Traum', 'klar' => 'Klartraum', 'astral' => 'Astralreise', 'astral_v' => 'Astral-Übung', 'hypno' => 'Hypnagog', 'nichts' => 'Nichts erinnert' ); }
function mxtr_zeichen_namen() { $l = get_user_meta( 1, 'mxt_zeichen', true ); return is_array( $l ) ? $l : array(); } function mxtr_zeichen_aendern( $uid, $wie, $nm ) { $l = mxtr_zeichen_namen(); $l[] = $nm; update_user_meta( 1, 'mxt_zeichen', $l ); }
function mxtr_seq_sync( $u, $t ) {} function mxnl_html() { return ''; } function mxnl_stunde() { return 20; }
function mxtr_seq_add( $uid, $tag, $d ) { global $wpdb; $wpdb->insert( mxtr_t( 'seq' ), $d + array( 'user_id' => $uid, 'tag' => $tag, 'uhr' => '', 'wann' => 'nacht', 'art' => 'traum', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => '', 'eindruck' => '' ) ); }
function mxtg_daten() { return array(); } function mxtg_speichern() { return true; } // damit das Logbuch (Tagebuch) als verfügbar gilt
$R = dirname( __DIR__ );
// Die KI ist hier nachgestellt: ein paar feste Antworten, alles andere bleibt ohne Kategorie
function mxw_claude( $sys, $msg, $max = 0, $tag = '' ) { $a = array( 'Zappelig' => array( '', 'Unruhig und angespannt', 'Der Ängstliche' ), 'Stinksauer' => array( '', 'Gereizt und wütend', 'Der Wütende' ), 'Müdigkeit' => array( 'Müde', 'Müde und antriebslos', 'Der Müde' ), 'Zehenkribbeln' => array( '', 'Kopf und Nerven', '' ) ); $w = (string) $msg[0]['content']; usleep( 150000 );
	return isset( $a[ $w ] ) ? array( true, json_encode( array( 'gleich' => $a[ $w ][0], 'kategorie' => $a[ $w ][1], 'aspekt' => $a[ $w ][2] ), JSON_UNESCAPED_UNICODE ) ) : array( true, '{"gleich":"","kategorie":"","aspekt":""}' ); }
if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $a = array() ) { return (string) $s; } } if ( ! function_exists( 'wp_kses_post' ) ) { function wp_kses_post( $s ) { return (string) $s; } } if ( ! function_exists( 'date_i18n' ) ) { function date_i18n( $f, $t = null ) { return gmdate( $f, null === $t ? time() : (int) $t ); } }
function mxco_is_page() { return true; } function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected' : ''; } function mxap_form_kopf( $a, $i, $n ) { return '<form method="post"><input type="hidden" name="akt" value="' . $a . '">'; }
if ( ! defined( 'MXC_DIR' ) ) { define( 'MXC_DIR', dirname( __DIR__ ) . '/' ); }
require "$R/modules/119-gefuehle.php"; require "$R/modules/122-tippfeld.php"; require "$R/modules/75-tagebuch-privat.php"; require "$R/modules/88-beobachter.php"; require "$R/modules/108-logbuch-neu.php"; require "$R/modules/106-beobachter-neu.php"; require "$R/modules/107-nachtlabor-neu.php";
require "$R/modules/110-hover-schutz.php"; require "$R/modules/117-medialitaet.php"; require "$R/modules/120-schnelleintrag.php";
if ( isset( $_GET['reset'] ) ) { update_user_meta( 1, 'mxtb_s', array( 'an' => array( 'zyklus', 'koerper', 'beziehung', 'gefuehle' ), 'zs' => array( gmdate( 'Y-m-d', time() - 6 * 86400 ) ) ) ); }
if ( isset( $_GET['demo'] ) ) { // Beispielwerte für den Farbteppich: sieben Monate Stimmung, Energie, Körper, Schlaf (mit Lücken)
	$e = array(); mt_srand( 7 ); for ( $i = 0; $i < 215; $i++ ) { if ( 0 === mt_rand( 0, 5 ) ) { continue; } $d = gmdate( 'Y-m-d', time() - $i * 86400 ); $b = 3 + 1.6 * sin( $i / 4.5 ); $v = function ( $x ) { return max( 1, min( 5, (int) round( $x + mt_rand( -8, 8 ) / 10 ) ) ); };
		$e[ $d ] = array( 'st' => $v( $b ), 'en' => $v( $b ), 'tx' => '', 'ts' => time(), 'f' => array( 'ko_gesamt' => mt_rand( 0, 4 ) ? $v( $b - 0.4 ) : 0, 'ko_schlaf' => mt_rand( 0, 3 ) ? $v( 3 + 1.2 * cos( $i / 3 ) ) : 0, 'be_stim' => mt_rand( 0, 2 ) ? $v( $b + 0.3 ) : 0, 'zy_lust' => mt_rand( 0, 2 ) ? $v( 3 + 1.5 * sin( $i / 4.4 ) ) : 0 ) ); }
	$zs = array(); for ( $i = 0; $i < 8; $i++ ) { $zs[] = gmdate( 'Y-m-d', time() - ( 5 + $i * 28 ) * 86400 ); } $st = get_user_meta( 1, 'mxtb_s', true ); $st = is_array( $st ) ? $st : array(); $st['an'] = array( 'zyklus', 'koerper', 'beziehung', 'gefuehle' ); $st['zyk'] = $zs; update_user_meta( 1, 'mxtb_s', $st );
	update_user_meta( 1, 'mxtb_e', $e );
}
if ( isset( $_GET['ajax'] ) ) { $a = (string) ( $_POST['action'] ?? '' ); if ( isset( $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ] ) ) { $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ](); } wp_send_json_error( 'unbekannt' ); }
$seite = sanitize_key( $_GET['seite'] ?? 'lo' ); $ans = array( 'se' => 'selbsterkenntnis', 'lo' => 'privat', 'nl' => 'nachtlabor' ); $_GET['ansicht'] = $ans[ $seite ] ?? '';
if ( isset( $_GET['roh'] ) ) { header( 'Content-Type: application/json' ); echo json_encode( $GLOBALS['wpdb']->zeilen( mxtr_t( 'seq' ) ), JSON_UNESCAPED_UNICODE ); exit; } // für den Browser-Test: gespeicherte Träume
if ( 'admin' === $seite && ! empty( $_POST['akt'] ) ) { $GLOBALS['MXT_MELD'] = mxtp_admin_speichern( $_POST ); }
if ( 'se' === $seite ) { $inhalt = mxbn_html( array( 'slim' => 1 ) ); }
elseif ( 'nl' === $seite ) { $inhalt = function_exists( 'mxnn_html' ) ? mxnn_html() : ''; }
elseif ( 'admin' === $seite ) { $inhalt = '<p id="meld">' . esc_html( $GLOBALS['MXT_MELD'] ?? '' ) . '</p>' . mxgf_admin_html( 'n' ); }
elseif ( 'form' === $seite ) { $inhalt = '<form id="f" method="post"><p>Wie hat mein Körper reagiert?</p>' . mxtb_dd_html( 'ml[0][r]', array(), array( 'Blähbauch' ), 'ml[0][ran]', 'ern_reakt' ) . '<p>Auslöser</p>' . mxbo_gruppen_kacheln( array(), 'id="mxbo-t-a"', array( 'Kritik' ) ) . mxbo_ausl_frei( 'id="mxbo-t-ae"' ) . '</form>'; }
else { $inhalt = mxln_html(); }
echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tippfeld</title><style>body{margin:0;padding:12px;background:#f5f3fb;font-family:system-ui,sans-serif}.seite{max-width:1180px;margin:0 auto}</style>' . mxtp_html() . '</head><body><div class="seite">' . $inhalt . '</div></body></html>';
