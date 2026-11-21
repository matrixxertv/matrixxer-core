<?php
/**
 * Test-Bühne für den Schnelleintrag (modules/120-schnelleintrag.php), ohne WordPress:
 *   php -S 127.0.0.1:8797 tests/schnelleintrag-seite.php
 * Seiten: /?seite=se (Selbsterkenntnis), ma (Matrix & Realität), me (Medialität), lo (Logbuch, nur „Im Überblick“), start (Übersicht ohne Kreis-Menü).
 * /?reset=1 leert die Testdaten. Die Daten liegen als kleine Datei im Temp-Ordner. Benutzt von tests/schnelleintrag-browser.js und tests/schnelleintrag-test.php.
 */
error_reporting( E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 ); define( 'WEEK_IN_SECONDS', 604800 );
$GLOBALS['MXT_CLI'] = PHP_SAPI === 'cli';
$GLOBALS['MXT_M'] = sys_get_temp_dir() . '/mxqe-test-meta' . ( $GLOBALS['MXT_CLI'] ? '-cli' : '' ) . '.json';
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
function get_option( $k, $d = false ) { return $d; } function update_option() { return true; } function get_transient() { return false; } function set_transient() { return true; } function delete_transient() { return true; } function wp_doing_ajax() { return isset( $_GET['ajax'] ); }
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
	public function get_results( $q ) { return array_map( function ( $r ) { return (object) $r; }, $this->finde( preg_replace( '/ ORDER BY.*$/s', '', $q ) ) ); }
	public function get_col( $q ) { return false !== strpos( $q, 'YEAR(' ) ? array( (int) gmdate( 'Y' ) ) : array_column( $this->finde( preg_replace( '/ ORDER BY.*$/s', '', $q ) ), 'id' ); }
	public function insert( $t, $d ) { $l = &$this->t( $t ); $d['id'] = $l ? max( array_keys( $l ) ) + 1 : 1; $l[ $d['id'] ] = $d; $this->insert_id = $d['id']; mxt_sichern(); return 1; }
	public function update( $t, $d, $w ) { $l = &$this->t( $t ); if ( isset( $l[ $w['id'] ] ) ) { $l[ $w['id'] ] = $d + $l[ $w['id'] ]; mxt_sichern(); } return 1; }
	public function delete( $t, $w ) { $l = &$this->t( $t ); unset( $l[ $w['id'] ] ); mxt_sichern(); return 1; }
	public function query( $q ) { foreach ( $this->finde( $q ) as $r ) { $this->delete( $this->tab( $q ), array( 'id' => $r['id'] ) ); } return 1; }
	public function zeilen( $t ) { return array_values( $this->t( $t ) ); }
}
$GLOBALS['wpdb'] = $wpdb = new MxqeFakeDb();
// Traumjournal und Zähler: nur was das Speichern braucht (wie in tests/nachtlabor-speichern-test.php)
function mxtr_t( $n ) { return 'wp_mxtr_' . $n; } function mxz_t() { return 'wp_mxz_log'; } function mxtr_len( $s, $n ) { return mb_substr( (string) $s, 0, $n ); } function mxtr_datum_ok( $d ) { return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) && $d <= gmdate( 'Y-m-d' ); }
function mxtr_kat() { return array( 'bild' => array( 'Bilder', array( 'wasser' => 'Wasser' ) ), 'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe' ) ), 'sinne' => array( 'Geruch, Klang, Körper', array( 'vibration' => 'Vibration' ) ) ); }
function mxtr_arten() { return array( 'traum' => 'Normaler Traum', 'klar' => 'Klartraum', 'astral' => 'Astralreise', 'astral_v' => 'Astral-Übung', 'hypno' => 'Hypnagog', 'nichts' => 'Nichts erinnert' ); }
function mxtr_zeichen_namen() { $l = get_user_meta( 1, 'mxt_zeichen', true ); return is_array( $l ) ? $l : array(); } function mxtr_zeichen_aendern( $uid, $wie, $nm ) { $l = mxtr_zeichen_namen(); $l[] = $nm; update_user_meta( 1, 'mxt_zeichen', $l ); }
function mxtr_seq_sync( $u, $t ) {} function mxnl_html() { return ''; } function mxnl_stunde() { return 20; }
function mxtr_seq_add( $uid, $tag, $d ) { global $wpdb; $wpdb->insert( mxtr_t( 'seq' ), $d + array( 'user_id' => $uid, 'tag' => $tag, 'uhr' => '', 'wann' => 'nacht', 'art' => 'traum', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => '', 'eindruck' => '' ) ); }
function mxtg_daten() { return array(); } function mxtg_speichern() { return true; } // damit das Logbuch (Tagebuch) als verfügbar gilt
$R = dirname( __DIR__ );
require "$R/modules/75-tagebuch-privat.php"; require "$R/modules/88-beobachter.php"; require "$R/modules/108-logbuch-neu.php"; require "$R/modules/106-beobachter-neu.php"; require "$R/modules/107-nachtlabor-neu.php";
require "$R/modules/110-hover-schutz.php"; require "$R/modules/117-medialitaet.php"; require "$R/modules/120-schnelleintrag.php";
if ( $GLOBALS['MXT_CLI'] ) { return; } // tests/schnelleintrag-test.php lädt diese Datei nur für die Ersatz-Funktionen
if ( isset( $_GET['ajax'] ) ) { $a = (string) ( $_POST['action'] ?? '' ); if ( isset( $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ] ) ) { $GLOBALS['MXT_A'][ 'wp_ajax_' . $a ](); } wp_send_json_error( 'unbekannt' ); }
$seite = sanitize_key( $_GET['seite'] ?? 'se' ); $ans = array( 'se' => 'selbsterkenntnis', 'ma' => 'matrix', 'me' => 'medial', 'lo' => 'privat', 'nl' => 'nachtlabor', 'start' => '' ); $_GET['ansicht'] = $ans[ $seite ] ?? '';
// Kreis-Menü der Unterseiten (Desktop) wie in modules/47-app.php, hier nur als Gerüst mit denselben Klassen
$menue = 'start' === $seite ? '' : '<style>.mxa-mini{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 6px;margin:4px 0 18px}.mxa-mini a{position:relative;flex:1 1 0;min-width:64px;max-width:112px;display:flex;flex-direction:column;align-items:center;gap:6px;color:#2b2160!important;font-size:12px;font-weight:800;line-height:1.2;text-align:center;text-decoration:none!important}.mxa-mini a i{position:relative;display:grid;place-items:center;width:58px;height:58px;border-radius:50%;font-style:normal;font-size:25px;line-height:1;color:#fff;background:linear-gradient(135deg,#3f2f96,#17103f);border:1px solid rgba(255,255,255,.25);box-shadow:0 4px 12px rgba(30,16,90,.28)}.mxa-mini a em{position:absolute;top:-2px;right:-4px;font-style:normal;font-size:11px;font-weight:800;min-width:22px;height:22px;border-radius:11px;display:grid;place-items:center;background:#f0c862;color:#2a1c00;padding:0 4px}@media(max-width:700px){.mxa-mini{display:none!important}}</style>'
	. '<div class="mxa-mini"><a class="k-zurueck" href="#"><i>←</i><span>Zurück</span></a><a class="k-zaehler" href="#"><i>+</i><span>Zähler</span></a><a class="k-todo" href="#"><i>☑️<em>3</em></i><span>Mein Tag</span></a><a class="k-woche" href="#"><i>📅</i><span>52 Wochen</span></a><a class="k-labor is-on" href="#"><i>🔬</i><span>Labor</span></a><a class="k-atmen" href="#"><i>🌬</i><span>Relax</span></a><a class="k-lernen" href="#"><i>🎓</i><span>Atlas</span></a><a class="k-lesen" href="#"><i>📖</i><span>Talk</span></a><a class="k-bereich" href="#"><i>👤</i><span>Fortschritt</span></a><a class="k-einstellungen" href="#"><i>⚙️</i><span>Konto</span></a></div>';
if ( 'se' === $seite ) { $inhalt = mxbn_html( array( 'slim' => 1 ) ); }
elseif ( 'ma' === $seite ) { $inhalt = mxbn_html( array( 'rsonly' => 1 ) ); }
elseif ( 'me' === $seite ) { $inhalt = mxme_html(); }
elseif ( 'lo' === $seite ) {
	$k = ''; foreach ( array( array( '🎨', 'Mein Farbteppich', 'Stimmung, Energie, Schlaf' ), array( '🔢', 'In Zahlen', 'Dein Logbuch auf einen Blick' ), array( '✅', 'Was mir guttut', 'Und was mich runterzieht' ), array( '🫀', 'Mein Körper', 'Körpergefühl, was sich meldet' ), array( '💗', 'Meine Gefühle', 'Was ich am häufigsten fühle' ), array( '🌟', 'Lichtblick-Glas', 'Alles Gute gesammelt' ), array( '🧪', 'Mein Experiment', 'Etwas ausprobieren' ) ) as $x ) { $k .= '<button type="button" class="mxln-kc mxln-uk" style="--c:#3d6f9e"><i>' . $x[0] . '</i><b>' . $x[1] . '</b><small>' . $x[2] . '</small></button>'; }
	$inhalt = mxln_css() . '<div class="mxln" id="mxln"><div class="mxln-pane" id="mxln-pane"><div class="mxln-fr" style="--c:#3d6f9e;--fc:#3d6f9e"><div class="mxln-ubh" style="--c:#3d6f9e">Im Überblick</div><div class="mxln-kg mxln-ubg">' . $k . '</div></div></div></div>';
} else { $inhalt = '<div style="min-height:70vh;border-radius:22px;background:linear-gradient(160deg,#2c1a78,#120a3a);color:#fff;padding:24px"><h2 style="margin:0;color:#fff">Guten Morgen, Test.</h2><p>Übersicht (Orbit)</p></div>'; }
echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Schnelleintrag</title><style>body{margin:0;padding:12px;background:#f5f3fb;font-family:system-ui,sans-serif}.seite{max-width:1180px;margin:0 auto}</style></head><body><div class="seite">' . $menue . $inhalt . '</div>' . mxqe_html() . '</body></html>';
