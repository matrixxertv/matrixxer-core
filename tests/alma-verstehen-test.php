<?php
// Test: Verstehen-Karte und „Wie ist es gerade da?“
define( 'ABSPATH', '/' ); $GLOBALS['opt'] = array(); $GLOBALS['ki'] = array( true, "WAS: Das ist ein langer Satz zur Erklärung des Themas.\nWIE: Es entsteht durch viele Dinge im Körper und in den Gedanken.\nWOZU: Es schützt dich und zeigt dir deine andere Seite.\nWEG: Weggedrückt bleibt es hängen, Integrieren lässt es dazugehören." );
function add_action() {} function esc_html( $t ) { return htmlspecialchars( (string) $t ); } function esc_attr( $t ) { return htmlspecialchars( (string) $t ); }
function wp_json_encode( $v ) { return json_encode( $v, JSON_UNESCAPED_UNICODE ); } function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function wp_create_nonce() { return 'n0nce'; }
function selected( $a, $b, $e = true ) { return $a === $b ? ' selected="selected"' : ''; } function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; } function update_option( $k, $v ) { $GLOBALS['opt'][ $k ] = $v; }
function wp_strip_all_tags( $t ) { return strip_tags( $t ); } function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $k ) ); } function wp_unslash( $v ) { return $v; }
function mxw_claude() { return $GLOBALS['ki']; }
require __DIR__ . '/../modules/72f-alma-verstehen.php';
$ok = 0; $f = 0; $t = function ( $c, $n ) use ( &$ok, &$f ) { if ( $c ) { $ok++; } else { $f++; echo "FAIL: $n\n"; } };
// Texte für alle sechs Gefühle, jeweils vier Teile
foreach ( array( 'wut', 'trauer', 'eifersucht', 'taubheit', 'koerper', 'ueberforderung' ) as $k ) { $x = mxav_text( $k ); $t( is_array( $x ) && 4 === count( $x ), "Text $k" ); foreach ( $x as $v ) { $t( mb_strlen( $v ) > 40, "Teil $k" ); $t( false === mb_stripos( $v, 'arzt' ) && false === mb_stripos( $v, 'therap' ), "keine Arzt-Hinweise $k" ); } }
$t( null === mxav_text( 'stillstand' ), 'noch kein Text für andere Themen' );
$s = array( 'id' => 'wut', 'typ' => 'sitzung', 'titel' => 'Wut' ); $h = mxav_html( 'wut', $s );
$t( false !== strpos( $h, 'Erst verstehen: Wut' ) && false !== strpos( $h, 'Wenn man es wegdrückt' ) && false === strpos( $h, 'mxav-go' ), 'Karte mit festem Text' );
$s2 = array( 'id' => 'stillstand', 'typ' => 'sitzung', 'titel' => 'Stillstand', 'erkl' => 'x', 'impuls' => 'y' ); $h2 = mxav_html( 'stillstand', $s2 );
$t( false !== strpos( $h2, 'mxav-go' ), 'Knopf wenn noch kein Text' );
$t( '' === mxav_html( 'a', array( 'id' => 'a', 'typ' => 'lehre', 'titel' => 'A' ) ), 'keine Karte bei Lehre' );
$t( false !== strpos( mxav_prompt_erkl( $s2 ), 'Stillstand' ) && false !== strpos( mxav_prompt_erkl( $s2 ), 'Nichts wird bekämpft' ), 'Prompt' );
// KI-Text parsen wie im Handler
$r = $GLOBALS['ki']; $tt = array(); foreach ( array( 'was' => 'WAS', 'wie' => 'WIE', 'wozu' => 'WOZU', 'weg' => 'WEG' ) as $k => $m ) { if ( preg_match( '/^\s*' . $m . '\s*:\s*(.+)$/mu', $r[1], $x ) ) { $tt[ $k ] = $x[1]; } }
$t( 4 === count( $tt ), 'vier Teile erkannt' );
update_option( 'mxav_v_stillstand', $tt ); $t( is_array( mxav_text( 'stillstand' ) ), 'gespeicherter Text wird gefunden' );
// Auswahl nur in Situationsschritten
$t( '' === mxav_modus_html( 'wut', 's5', array() ), 'keine Auswahl in anderen Schritten' ); $m = mxav_modus_html( 'wut', 's2', array( 'modus' => 'selten' ) );
$t( false !== strpos( $m, 'Ich spüre es selten oder gar nicht' ) && false !== strpos( $m, 'selected' ), 'Auswahl mit Merkung' );
// Prompts
$t( false !== strpos( mxav_prompt( array( 's2' ), array() ), 'WAS ETWAS IST' ), 'Erklär-Regel immer' );
$t( false !== strpos( mxav_prompt( array( 's2' ), array( 'modus' => 'selten' ) ), 'nie „Warum fühlst du nichts' ), 'selten im Situationsschritt' );
$t( false !== strpos( mxav_prompt( array( 's5' ), array( 'modus' => 'selten' ) ), 'nicht mit einer akuten Situation' ), 'selten in späteren Schritten' );
$t( false !== strpos( mxav_prompt( array( 's2' ), array( 'modus' => 'jetzt' ) ), 'Hier und Jetzt' ), 'jetzt' );
echo "$ok OK, $f Fehler\n"; exit( $f ? 1 : 0 );
