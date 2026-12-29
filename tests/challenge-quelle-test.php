<?php
/** Feste Prüfung (seit 1.989.0): Challenges ohne Zähler (Startaspekt, Träume …) haben einen eigenen Mitmach-Satz und „Dein Anteil je Tag“ passt zu „dein Anteil“. Dazu: ganze Sätze im Gefühle-Feld. Aufruf: php tests/challenge-quelle-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL & ~E_DEPRECATED ); define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
function add_action() {} function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v = null ) { return $v; } function get_option( $k, $d = false ) { return $GLOBALS['O'][ $k ] ?? $d; } function update_option( $k, $v ) { $GLOBALS['O'][ $k ] = $v; return true; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return (string) $s; } function esc_sql( $s ) { return $s; } function wp_date( $f, $t = null ) { return gmdate( $f, $t ?? time() ); } function current_time( $f ) { return 'timestamp' === $f ? time() : gmdate( $f ); }
function get_transient() { return false; } function set_transient() { return true; } function get_current_user_id() { return 1; } function get_user_meta() { return ''; } function sanitize_key( $s ) { return strtolower( (string) $s ); } function is_user_logged_in() { return true; } function number_format_i18n( $n ) { return (string) $n; }
function mxz_t() { return 'z'; } function mxtr_t( $x ) { return $x; } function mxax_t( $x ) { return $x; } function mxco_t( $x ) { return $x; } function mxz_liste() { return array( 'bewusst' => array( 'slug' => 'bewusst', 'titel' => 'Bewusst geworden', 'icon' => '🌟', 'art' => 'tipp' ) ); }
$mo = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( gmdate( 'Y-m-d' ) ) ) );
class Db { public $posts = 'p'; public function prepare( $q, ...$a ) { if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; } return array( $q, $a ); }
	public function get_var( $x ) { list( $q, $a ) = $x; $d = array_values( array_filter( $a, function ( $v ) { return 1 === preg_match( '/^\d{4}-/', (string) $v ); } ) ); $me = is_int( end( $a ) ) && end( $a ) >= 100; $n = 0; foreach ( $GLOBALS['TAGE'] as $t => $w ) { if ( $t >= $d[0] && $t <= $d[1] ) { $n += $w; } } return $me ? $n : $n + 9; } public function get_row() { return null; } public function get_results() { return array(); } }
$GLOBALS['wpdb'] = $wpdb = new Db(); $GLOBALS['TAGE'] = array( $mo => 1, gmdate( 'Y-m-d' ) => 1, gmdate( 'Y-m-d', strtotime( $mo ) - 5 * 86400 ) => 1 );
$R = dirname( __DIR__ ); require "$R/modules/49-tag.php"; require "$R/modules/116-fortschritt-neu.php"; require "$R/modules/122-tippfeld.php";
$f = array(); $mein = array_sum( array_filter( $GLOBALS['TAGE'], function ( $t ) use ( $mo ) { return $t >= $mo; }, ARRAY_FILTER_USE_KEY ) );
foreach ( mxtg_ch_quellen() as $k => $q ) {
	if ( '' === mxtg_ch_mitmachen( $k ) ) { $f[] = "$k: kein Mitmach-Satz"; }
	$GLOBALS['O']['mxtg_challenges'] = 'Gemeinsam Test | ' . $k . ' | 40 | ' . $q['einheit']; if ( 'talk' === $k ) { continue; } // zählt aus zwei Tabellen
	$u = mxfn_k_challenge_neu( $k );
	if ( false === strpos( $u, esc_html( mxtg_ch_mitmachen( $k ) ) ) || false !== strpos( $u, 'Tippe den Zähler' ) ) { $f[] = "$k: falscher Mitmach-Satz"; }
	if ( false !== strpos( $u, 'noch nicht mitgezählt' ) ) { $f[] = "$k: „noch nicht mitgezählt“ trotz Einträgen"; }
	preg_match_all( '#<div><b>([\d,]+)</b><i>#', $u, $m ); if ( (int) array_sum( $m[1] ) !== (int) $mein ) { $f[] = "$k: Anteil je Tag " . array_sum( $m[1] ) . " statt $mein"; }
	if ( mxtg_ch_name( array( 'z' => $k, 'titel' => 'Gemeinsam Test' ) ) === 'Gemeinsam Test' || 0 === strpos( mxtg_ch_name( array( 'z' => $k ) ), 'Gemeinsam' ) ) { $f[] = "$k: kein klarer Name"; }
	if ( ! preg_match( '/class="mxfn-cho" style="[^"]*background:#e3dac7!important/', $u ) ) { $f[] = "$k: die dunkle Schrift oben braucht ihre eigene helle Fläche (Karte ist in der App dunkel)"; }
	if ( false === strpos( $u, 'Das zählt:' ) || false === strpos( $u, 'Jetzt mitmachen</a>' ) || strpos( $u, 'Das zählt:' ) > strpos( $u, 'Gemeinsam geschafft' ) ) { $f[] = "$k: Erklärung und Knopf müssen oben stehen"; }
	if ( false === strpos( $u, ( $mein + 9 ) . ' von 40 ' . esc_html( $q['einheit'] ) ) ) { $f[] = "$k: goldene Kachel ohne Stand"; }
}
function mxfn_k_challenge_neu( $k ) { $c = array( 'titel' => 'Test', 'z' => $k, 'ziel' => 40, 'einheit' => mxtg_ch_quelle( $k )['einheit'], 'start' => $GLOBALS['mo'], 'ende' => gmdate( 'Y-m-d', strtotime( $GLOBALS['mo'] ) + 6 * 86400 ) ); $GLOBALS['O']['mxtg_ch_plan'] = array( $GLOBALS['mo'] => mxtg_ch_key( array( 'z' => $k, 'titel' => 'Gemeinsam Test' ) ) ); static $n = 0; $x = mxfn_k_challenge( 100 + ( ++$n ) ); return $GLOBALS['HTML'] = (string) $x['oben'] . (string) $x['u']; }
foreach ( array( 'Morgens traurig später richtig gut' => 1, 'traurig dann froh' => 1, 'Traurig' => 0, 'nicht gut drauf' => 0, 'sehr müde' => 0 ) as $w => $soll ) { if ( mxtp_satz( 'gf', $w ) !== (bool) $soll ) { $f[] = "Satz-Erkennung: $w"; } }
if ( mxtp_satz( 'ko_besch', 'Morgens müde später besser' ) ) { $f[] = 'Satz-Erkennung gilt nur für Gefühle'; }
mxtp_merken( 'gf', array( 'Morgens traurig später richtig gut', 'Quirlig' ) ); if ( 1 !== count( $GLOBALS['O']['mxtp_auto']['gf'] ?? array() ) ) { $f[] = 'Sätze dürfen nicht in die Prüfliste'; }
echo $f ? "FEHLER:\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK (Challenges ohne Zähler, Sätze im Gefühle-Feld)\n"; exit( $f ? 1 : 0 );
