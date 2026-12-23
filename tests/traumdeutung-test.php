<?php
/** Traumdeutung mit Luna (ohne WordPress, KI simuliert). Aufruf: php tests/traumdeutung-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/x/' );
foreach ( array( 'DAY_IN_SECONDS' => 86400, 'HOUR_IN_SECONDS' => 3600, 'MINUTE_IN_SECONDS' => 60 ) as $k => $v ) { define( $k, $v ); }
$META = array(); $TR = array(); $KI = array(); $SUCHE = '{}';
function add_action() {} function is_user_logged_in() { return true; } function current_user_can() { return true; } function get_current_user_id() { return 1; }
function get_user_meta( $u, $k ) { global $META; return $META[ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { global $META; $META[ $k ] = $v; return true; }
function get_transient( $k ) { global $TR; return $TR[ $k ] ?? false; } function set_transient( $k, $v ) { global $TR; $TR[ $k ] = $v; } function delete_transient( $k ) { global $TR; unset( $TR[ $k ] ); }
function wp_slash( $x ) { return $x; } function wp_cache_delete() {} function wp_json_encode( $x, $f = 0 ) { return json_encode( $x, $f ); } function current_time( $f ) { return 'mysql' === $f ? '2026-12-23 09:00:00' : ( 'j.n.Y' === $f ? '23.12.2026' : '2026-12-23' ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return $s; } function esc_textarea( $s ) { return esc_html( $s ); } function admin_url( $p ) { return '/' . $p; } function wp_create_nonce() { return 'n'; }
function wp_generate_password() { static $i = 0; return 'id' . ( ++$i ); }
function mxtr_t( $n ) { return 'seq'; } function mxtr_wann() { return array( 'nacht' => 'Nachttraum' ); } function mxtr_tag_label( $x ) { return array( 'gefuehl:angst' => 'Angst' )[ $x ] ?? ''; } function mxtr_arten() { return array( 'klar' => 'Klartraum' ); }
function mxtf_notfall_prompt() { return ' NOTFALLREGEL'; }
function mxw_claude( $sys, $msgs, $max, $tag ) { global $KI, $SUCHE; $KI[] = array( 'sys' => $sys, 'msgs' => $msgs, 'tag' => $tag ); return array( true, 'traumdeutung:hilfe' === $tag ? $SUCHE : "**Teil 1**\nWasser\n**Teil 3 · Persönlich**\nBezug" ); }
class DB { public $rows = array(); public $prefix = 'wp_'; public $arch = array(); public $kaputt = false;
	function prepare( $q, ...$a ) { return array( $q, is_array( $a[0] ?? null ) ? $a[0] : $a ); }
	function get_results( $p ) { $r = $this->rows; if ( preg_match( '/id IN \(([\d,]+)\)/', $p[0], $m ) ) { $i = explode( ',', $m[1] ); $r = array_filter( $r, function ( $x ) use ( $i ) { return in_array( (string) $x->id, $i, true ); } ); } return array_values( $r ); }
	function insert( $t, $d ) { if ( $this->kaputt ) { return false; } $this->arch[] = $d; return 1; } function get_var() { return count( $this->arch ); } }
$wpdb = new DB();
require dirname( __DIR__ ) . '/modules/43c-traumdeutung.php';
$f = array(); $z = 0; function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
$tr = function ( $id, $tag, $text, $e = array(), $art = 'traum', $tags = '' ) { return (object) array( 'id' => $id, 'tag' => $tag, 'wann' => 'nacht', 'art' => $art, 'klarheit' => 'klar' === $art ? 4 : 0, 'essenz' => '', 'tags' => $tags, 'text' => $text, 'eindruck' => json_encode( $e, JSON_UNESCAPED_UNICODE ) ); };
$lang = str_repeat( 'Ich gehe weiter. ', 600 ) . 'SCHLUSS';
$wpdb->rows = array( $tr( 1, '2026-12-22', 'Ich stehe am Rand.', array( 'titel' => 'Die Klippe', 'personen' => 'Oma', 'orte' => 'Meer', 'zeichen' => 'Wasser' ), 'klar', 'gefuehl:angst' ), $tr( 2, '2026-12-22', 'Ein anderer Traum derselben Nacht mit einem Zug.' ), $tr( 3, '2026-08-01', 'Meine Oma winkt mir zu.' ), $tr( 4, '2026-07-01', $lang ) );
$erste = function () { global $KI; $l = end( $KI ); return $l['msgs'][0]['content'][0]['text']; };

// Ganzer Traum mit allen Angaben
$b = mxtd_block( array( $wpdb->rows[0] ) )[0]; foreach ( array( 'Titel: Die Klippe', 'Art: Klartraum', 'Klarheit: 4', 'Gefühle: Angst', 'Personen: Oma', 'Orte: Meer', 'Traumzeichen: Wasser' ) as $x ) { p( false !== strpos( $b, $x ), "Angabe fehlt: $x" ); }
p( false !== strpos( mxtd_block( array( $wpdb->rows[3] ) )[0], 'SCHLUSS' ), 'langer Traum kommt ganz an' );
list( $b, , $gk ) = mxtd_block( array( $wpdb->rows[0], $wpdb->rows[3] ), 3000 ); p( 1 === $gk && false !== strpos( $b, 'HIER GEKÜRZT' ) && false !== strpos( $b, 'Ich stehe am Rand.' ), 'nur der lange Traum wird gekürzt und ist markiert' );
p( 1 === mxtd_suche( 1, array( 'begriffe' => array( 'Klippe' ) ) )[1] && 2 === mxtd_suche( 1, array( 'begriffe' => array( 'Oma' ) ) )[1], 'Suche findet auch Titel und Personen' );
// Genau dieser Traum
$r = mxtd_arbeit( 1, '', '[]', false, array( 1 ), '', 'Die Klippe' ); $t = $erste();
p( $r['ok'] && 1 === count( $KI ) && false !== strpos( $t, 'Die Klippe' ) && 0 === strpos( $t, 'TRAUM AUS DEM JOURNAL' ) && false !== strpos( $t, 'Bitte deute diesen Traum.' ) && false === strpos( strstr( $t, '=====', true ), 'Zug' ), 'ein Traum: genau dieser, ohne Umweg über die Suche' );
p( false !== strpos( $t, 'ANDERE TRÄUME' ) && false !== strpos( $t, 'Meine Oma winkt' ), 'persönlicher Teil kennt passende andere Träume' );
p( 'Die Klippe · Traum vom 22.12.2026' === $META['mxtd_analysen'][0]['titel'], 'Name der Deutung: ' . $META['mxtd_analysen'][0]['titel'] );
// Nachfrage: gleicher Anfang (Zwischenspeicher), dieselbe Deutung
$SUCHE = '{"folge":true}'; $a = end( $KI ); $h = json_encode( array( array( 'r' => 'u', 't' => 'x' ), array( 'r' => 'a', 't' => 'y' ) ) ); mxtd_arbeit( 1, 'Was heißt das?', $h ); $c = end( $KI );
p( $a['sys'] === $c['sys'] && $a['msgs'][0] === $c['msgs'][0] && 3 === count( $c['msgs'] ), 'Nachfrage hat denselben Anfang' ); p( 1 === count( $META['mxtd_analysen'] ) && 1 === count( $META['mxtd_analysen'][0]['mehr'] ), 'Nachfrage hängt an derselben Deutung' );
mxtd_arbeit( 1, 'kurz', $h, true ); p( 1 === count( $META['mxtd_analysen'] ) && 2 === count( $META['mxtd_analysen'][0]['mehr'] ), 'Kurzfassung hängt an derselben Deutung' ); p( 6 === count( $TR['mxtd_ctx_1']['zeig'] ), 'Gespräch lässt sich nach dem Neuladen zeigen' );
// Mehrere
mxtd_arbeit( 1, '', '[]', false, array( 1, 3 ) ); p( false !== strpos( $erste(), 'Was haben sie gemeinsam' ) && '2 Träume · 1.8.2026 bis 22.12.2026' === $META['mxtd_analysen'][0]['titel'], 'mehrere Träume zusammen' );
// Frei erzählt
$n = count( $KI ); $r = mxtd_arbeit( 1, 'Ein Elefant gibt mir einen Schlüssel.', $h, false, array(), 'traum' ); p( $r['ok'] && $n + 1 === count( $KI ) && 0 === strpos( $erste(), 'FREI ERZÄHLTER TRAUM' ) && 0 === strpos( $META['mxtd_analysen'][0]['titel'], 'Erzählter Traum: Ein Elefant' ), 'frei erzählter Traum wird direkt gedeutet' );
$SUCHE = '{"traum":true}'; mxtd_arbeit( 1, 'Ich war im Keller und da saß ein Bär.', '[]' ); p( 0 === strpos( $erste(), 'FREI ERZÄHLTER TRAUM' ), 'Traum im Fragefeld wird erkannt' );
$SUCHE = '{"begriffe":["Zebra"]}'; mxtd_arbeit( 1, 'Ich habe geträumt, dass ein Zebra auf dem Mond Klavier spielt und mich dabei ganz ruhig ansieht, während es schneit.', '[]' ); p( 0 === strpos( $erste(), 'FREI ERZÄHLTER TRAUM' ), 'erzählter Traum ohne Treffer wird trotzdem gedeutet' );
$n = count( $META['mxtd_analysen'] ); $r = mxtd_arbeit( 1, 'Was bedeutet ein Zebra?', '[]' ); p( ! empty( $r['d']['leer'] ) && $n === count( $META['mxtd_analysen'] ), 'Frage ohne Treffer: freundlicher Hinweis, nichts gespeichert' );
$alt = $wpdb->rows; $wpdb->rows = array(); $r = mxtd_arbeit( 1, 'Was bedeutet Wasser?', '[]' ); p( false !== strpos( $r['d']['a'], 'noch kein Traum' ), 'leeres Journal: Hinweis aufs Erzählen' ); $wpdb->rows = $alt;
// Speicher: nichts geht verloren
$META['mxtd_analysen'] = array(); $wpdb->arch = array(); for ( $i = 0; $i < 45; $i++ ) { mxtd_ablegen( 1, array( 'id' => 'a' . $i, 'ts' => '2026-01-01 00:00:00', 'titel' => 'T', 'text' => 'x' ) ); }
p( 40 === count( $META['mxtd_analysen'] ) && 5 === count( $wpdb->arch ) && 'a0' === $wpdb->arch[0]['aid'], 'ältere Deutungen wandern ins Archiv' ); $wpdb->kaputt = true; mxtd_ablegen( 1, array( 'id' => 'b', 'ts' => '', 'titel' => 'T', 'text' => 'x' ) ); p( 41 === count( $META['mxtd_analysen'] ), 'klappt das Archiv nicht, bleibt alles, wo es ist' );
// Anweisung und Ansicht
$s = mxtd_sys(); p( false !== strpos( $s, 'NOTFALLREGEL' ) && false === strpos( $s, 'seit vielen Jahren' ) && 0 === strpos( $s, 'Du bist Luna' ), 'Anweisung: Luna, für Neue geeignet, mit Notfallregel' );
$h = mxtd_panel( 1 ); p( false === strpos( $h, 'Admin' ) && false === stripos( strip_tags( preg_replace( '~<(script|style).*?</\1>~s', '', $h ) ), 'analys' ) && false !== strpos( $h, 'Von Luna deuten lassen' ), 'Ansicht ohne Admin-Hinweis, ein Wort für dieselbe Sache' );
p( '<b>A</b>' . "\n• x &lt;i&gt;" === mxtd_fmt( "## A\n- x <i>" ), 'Text wird sicher und lesbar dargestellt' );
echo $f ? "FEHLER:\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK ($z Prüfungen, Traumdeutung)\n"; exit( $f ? 1 : 0 );
