<?php
/**
 * Test-Bühne für Talk & Austausch (modules/116-talk.php), ohne WordPress:
 *   php -S 127.0.0.1:8791 tests/talk-seite.php
 * Seite: /?als=1 (Admin) oder /?als=2 (Mitglied), /?reset=1 legt die Testdaten neu an.
 * Die Datenbank ist eine kleine SQLite-Datei im Temp-Ordner. Benutzt von tests/talk-browser.js.
 */
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['MXT_F'] = sys_get_temp_dir() . '/mxtk-test.sqlite'; $GLOBALS['MXT_M'] = sys_get_temp_dir() . '/mxtk-test-meta.json';

class MxtDb {
	public $prefix = 'wp_'; public $insert_id = 0; public $pdo;
	function __construct( $f ) { $this->pdo = new PDO( 'sqlite:' . $f ); $this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION ); }
	function prepare( $q, ...$a ) { if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; } $i = 0; return preg_replace_callback( '/%[ds]/', function ( $m ) use ( &$a, &$i ) { $v = $a[ $i++ ]; return '%d' === $m[0] ? (string) (int) $v : $this->pdo->quote( (string) $v ); }, $q ); }
	function get_results( $q ) { return $this->pdo->query( $q )->fetchAll( PDO::FETCH_OBJ ); }
	function get_row( $q ) { $r = $this->pdo->query( $q )->fetch( PDO::FETCH_OBJ ); return $r ?: null; }
	function get_var( $q ) { $r = $this->pdo->query( $q )->fetch( PDO::FETCH_NUM ); return $r ? $r[0] : null; }
	function get_col( $q ) { return $this->pdo->query( $q )->fetchAll( PDO::FETCH_COLUMN ); }
	function query( $q ) { return $this->pdo->exec( $q ); }
	function insert( $t, $d, $f = null ) { $k = array_keys( $d ); $this->pdo->prepare( "INSERT INTO $t (" . implode( ',', $k ) . ') VALUES (' . implode( ',', array_fill( 0, count( $k ), '?' ) ) . ')' )->execute( array_values( $d ) ); $this->insert_id = (int) $this->pdo->lastInsertId(); return 1; }
	function update( $t, $d, $w ) { $s = array(); foreach ( $d as $k => $v ) { $s[] = "$k=?"; } $c = array(); foreach ( $w as $k => $v ) { $c[] = "$k=?"; } return $this->pdo->prepare( "UPDATE $t SET " . implode( ',', $s ) . ' WHERE ' . implode( ' AND ', $c ) )->execute( array_merge( array_values( $d ), array_values( $w ) ) ); }
	function delete( $t, $w ) { $c = array(); foreach ( $w as $k => $v ) { $c[] = "$k=?"; } return $this->pdo->prepare( "DELETE FROM $t WHERE " . implode( ' AND ', $c ) )->execute( array_values( $w ) ); }
}
$neu_db = ! file_exists( $GLOBALS['MXT_F'] ) || isset( $_GET['reset'] );
if ( $neu_db ) { @unlink( $GLOBALS['MXT_F'] ); @unlink( $GLOBALS['MXT_M'] ); @unlink( $GLOBALS['MXT_M'] . '.t' ); }
$wpdb = new MxtDb( $GLOBALS['MXT_F'] );

// Kleine Ersatz-Funktionen für WordPress
// Festes Datum (20. Nov 2026, 8 Uhr) plus die Sekunden seit dem Anlegen der Testdaten: so bleiben die Monate im Test immer gleich
function mxt_jetzt() { $f = $GLOBALS['MXT_M'] . '.t'; if ( ! file_exists( $f ) ) { file_put_contents( $f, (string) time() ); } return gmmktime( 8, 0, 0, 11, 20, 2026 ) + time() - (int) file_get_contents( $f ); }
function current_time( $t ) { return 'mysql' === $t ? gmdate( 'Y-m-d H:i:s', mxt_jetzt() ) : mxt_jetzt(); }
function date_i18n( $f, $ts ) { $m = array( 'Jan' => 'Jan.', 'Mar' => 'März', 'May' => 'Mai', 'Oct' => 'Okt.', 'Dec' => 'Dez.' ); $mo = array( 'October' => 'Oktober', 'December' => 'Dezember', 'March' => 'März', 'May' => 'Mai', 'January' => 'Januar', 'February' => 'Februar', 'June' => 'Juni', 'July' => 'Juli' ); return false !== strpos( $f, 'F' ) ? strtr( gmdate( $f, $ts ), $mo ) : strtr( gmdate( $f, $ts ), $m ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; } function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function wp_create_nonce( $a ) { return 'n-' . $a; } function check_ajax_referer( $a = '' ) { return true; } function check_admin_referer( $a = '' ) { return true; }
function get_current_user_id() { return (int) ( $_COOKIE['als'] ?? 1 ); }
function current_user_can( $c ) { return 1 === get_current_user_id(); }
function mxt_meta() { return file_exists( $GLOBALS['MXT_M'] ) ? (array) json_decode( file_get_contents( $GLOBALS['MXT_M'] ), true ) : array(); }
function get_user_meta( $u, $k, $s = false ) { $m = mxt_meta(); return $m[ "u$u" ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $m = mxt_meta(); $m[ "u$u" ][ $k ] = $v; file_put_contents( $GLOBALS['MXT_M'], json_encode( $m ) ); return true; }
function get_option( $k, $d = false ) { $o = array( 'mxax_db' => '2', 'mxlk_db' => '1', 'admin_email' => 'admin@example.org' ); return $o[ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { return true; }
function get_transient( $k ) { return false; } function set_transient( $k, $v, $t = 0 ) { return true; }
function wp_mail( $a, $b, $c ) { file_put_contents( sys_get_temp_dir() . '/mxtk-test-mail.txt', "$a | $b\n", FILE_APPEND ); return true; }
function wp_next_scheduled( $h ) { return true; }
$GLOBALS['MXT_H'] = array();
function add_action( $n, $cb, $p = 10, $a = 1 ) { $GLOBALS['MXT_H'][ $n ][] = $cb; } function add_filter( $n, $cb, $p = 10, $a = 1 ) { $GLOBALS['MXT_H'][ $n ][] = $cb; }
class MxtStop extends Exception {}
function wp_send_json_success( $d = null ) { header( 'Content-Type: application/json' ); echo json_encode( array( 'success' => true, 'data' => $d ) ); throw new MxtStop(); }
function wp_send_json_error( $d = null ) { header( 'Content-Type: application/json' ); echo json_encode( array( 'success' => false, 'data' => $d ) ); throw new MxtStop(); }

// Ersatz für das BaseCamp-Grundmodul (39-community.php)
function mxco_t( $n ) { return 'wp_mxco_' . $n; }
function mxco_url( $a = array() ) { return '/?' . http_build_query( $a ); }
function mxco_name( $u ) { $n = array( 1 => 'Nicki', 2 => 'Maria', 3 => 'Tom', 4 => 'Jonas' ); return $n[ (int) $u ] ?? 'Mitglied'; }
function mxco_fmt_text( $t ) { return nl2br( esc_html( $t ) ); }
function mxco_limit( $u, $m = 40 ) { return true; }
function mxco_stand( $u ) { return 1 === (int) $u ? array( 1, 2, 3 ) : array( 1 ); } // Nicki ist in Woche 3, alle anderen in Woche 1
function mxco_weeks() { return array( 1 => array( 'titel' => 'Ankommen' ), 2 => array( 'titel' => 'Beobachten' ), 3 => array( 'titel' => 'Träumen' ) ); }
function mxco_antwort_mail( $an, $von, $k, $t, $url ) { file_put_contents( sys_get_temp_dir() . '/mxtk-test-mail.txt', "Antwort an $an: $url\n", FILE_APPEND ); }
function mxco_need_login() {}
function mxer_ist_anon( $id ) { return 3 === (int) $id; }

require __DIR__ . '/../modules/83-austausch.php';
require __DIR__ . '/../modules/93-likes.php';
require __DIR__ . '/../modules/99-community-feed.php';
require __DIR__ . '/../modules/116-talk.php';

if ( $neu_db ) {
	$wpdb->query( 'CREATE TABLE wp_mxax_post (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, thema TEXT, text TEXT, gemeldet INT DEFAULT 0, datum TEXT, geloescht TEXT, bearbeitet TEXT)' );
	$wpdb->query( 'CREATE TABLE wp_mxax_antw (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INT, user_id INT, text TEXT, datum TEXT, geloescht TEXT, bearbeitet TEXT)' );
	$wpdb->query( 'CREATE TABLE wp_mxco_eintrag (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, woche INT, tag TEXT, text TEXT, geteilt INT, datum TEXT)' );
	$wpdb->query( 'CREATE TABLE wp_mxco_antwort (id INTEGER PRIMARY KEY AUTOINCREMENT, eintrag_id INT, user_id INT, text TEXT, datum TEXT)' );
	$wpdb->query( 'CREATE TABLE wp_mxlk_like (id INTEGER PRIMARY KEY AUTOINCREMENT, typ TEXT, obj INT, user_id INT, datum TEXT, UNIQUE(typ,obj,user_id))' );
	$d = function ( $min ) { return gmdate( 'Y-m-d H:i:s', mxt_jetzt() - $min * 60 ); };
	// Alle haben vor 10 Tagen zum ersten Mal hineingesehen: alles danach ist für sie neu
	foreach ( array( 1, 2, 3, 4 ) as $u ) { update_user_meta( $u, 'mxlk_base', $d( 10 * 1440 ) ); }
	$th = array( 'klartraum', 'astral', 'meditation', 'traum', 'frage', 'erfolg', 'aspekt', 'erlebt', 'sonst' );
	$tx = array( 'Heute Nacht zum ersten Mal gemerkt, dass ich träume. Ich stand in meiner alten Küche und die Uhr lief rückwärts.', 'Kennt jemand diese winzigen Sprünge im Alltag? Mir ist heute etwas Seltsames passiert.', 'Welche Atemübung macht ihr abends? Ich suche etwas Kurzes.', 'Kurze Frage: Wie lange braucht ihr zum Einschlafen, wenn ihr eine Intention setzt?' );
	for ( $i = 0; $i < 22; $i++ ) { $wpdb->insert( 'wp_mxax_post', array( 'user_id' => 2 + $i % 3, 'thema' => $th[ $i % 9 ], 'text' => "Beitrag $i. " . $tx[ $i % 4 ], 'datum' => $d( 30 + $i * 700 ) ) ); }
	$wpdb->insert( 'wp_mxax_post', array( 'user_id' => 1, 'thema' => 'klartraum', 'text' => 'Mein eigener Beitrag von Nicki zum Testen.', 'datum' => $d( 200 ) ) ); // id 23
	$wpdb->insert( 'wp_mxax_post', array( 'user_id' => 3, 'thema' => 'frage', 'text' => 'Gelöschter Beitrag im Papierkorb.', 'datum' => $d( 5000 ), 'geloescht' => $d( 100 ) ) ); // id 24
	$wpdb->insert( 'wp_mxax_post', array( 'user_id' => 3, 'thema' => 'sprung', 'text' => 'Beitrag mit altem Thema, zählt zu Sonstiges.', 'datum' => $d( 9000 ) ) ); // id 25
	$wpdb->insert( 'wp_mxax_post', array( 'user_id' => 2, 'thema' => 'traum', 'text' => 'Alter Beitrag aus dem Oktober, Nummer eins.', 'datum' => '2026-10-12 09:00:00' ) ); // id 26
	$wpdb->insert( 'wp_mxax_post', array( 'user_id' => 3, 'thema' => 'astral', 'text' => 'Alter Beitrag aus dem Oktober, Nummer zwei.', 'datum' => '2026-10-03 09:00:00' ) ); // id 27
	$wpdb->insert( 'wp_mxax_post', array( 'user_id' => 4, 'thema' => 'frage', 'text' => 'Ganz alter Beitrag aus dem September.', 'datum' => '2026-09-21 09:00:00' ) ); // id 28
	$wpdb->insert( 'wp_mxax_antw', array( 'post_id' => 1, 'user_id' => 4, 'text' => 'Glückwunsch, die Uhr ist ein super Traumzeichen.', 'datum' => $d( 20 ) ) );
	$wpdb->insert( 'wp_mxax_antw', array( 'post_id' => 1, 'user_id' => 1, 'text' => 'Wie lange konntest du klar bleiben?', 'datum' => $d( 10 ) ) );
	$wpdb->insert( 'wp_mxax_antw', array( 'post_id' => 10, 'user_id' => 2, 'text' => 'Diese Antwort holt einen alten Beitrag nach oben.', 'datum' => $d( 5 ) ) );
	$wpdb->insert( 'wp_mxco_eintrag', array( 'user_id' => 3, 'woche' => 3, 'tag' => 'x', 'text' => 'Die Aufgabe dieser Woche hat bei mir einiges ausgelöst.', 'geteilt' => 1, 'datum' => $d( 60 ) ) );
	$wpdb->insert( 'wp_mxco_eintrag', array( 'user_id' => 1, 'woche' => 1, 'tag' => 'x', 'text' => 'Nickis geteilter Journal-Eintrag aus Woche 1.', 'geteilt' => 1, 'datum' => $d( 3000 ) ) );
	$wpdb->insert( 'wp_mxco_eintrag', array( 'user_id' => 2, 'woche' => 2, 'tag' => 'x', 'text' => 'Privater Eintrag, darf nie erscheinen.', 'geteilt' => 0, 'datum' => $d( 40 ) ) );
	$wpdb->insert( 'wp_mxco_antwort', array( 'eintrag_id' => 2, 'user_id' => 2, 'text' => 'Schön geschrieben!', 'datum' => $d( 2000 ) ) );
	$wpdb->insert( 'wp_mxlk_like', array( 'typ' => 'ap', 'obj' => 1, 'user_id' => 3, 'datum' => $d( 5 ) ) );
	mxax_themen_umzug(); // alte Themen (Klarträume, Astralreisen, Meditation, Fragen, Erfolge) ziehen um wie auf der echten Seite
	$wpdb->insert( 'wp_mxlk_like', array( 'typ' => 'ap', 'obj' => 23, 'user_id' => 2, 'datum' => $d( 5 ) ) );
}

$pfad = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( false !== strpos( $pfad, 'admin-ajax.php' ) ) {
	$a = 'wp_ajax_' . sanitize_key( $_POST['action'] ?? '' );
	try { foreach ( (array) ( $GLOBALS['MXT_H'][ $a ] ?? array() ) as $cb ) { $cb(); } echo '0'; } catch ( MxtStop $e ) {}
	return true;
}
if ( isset( $_GET['als'] ) ) { setcookie( 'als', (string) (int) $_GET['als'], 0, '/' ); $_COOKIE['als'] = (string) (int) $_GET['als']; }
$dunkel = isset( $_GET['app'] );
echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Talk-Test</title>'
	. '<style>body{font-family:-apple-system,"Segoe UI",Roboto,sans-serif;margin:0;padding:14px;background:' . ( $dunkel ? '#07041a' : '#f4f1fb' ) . '}#w{max-width:1180px;margin:0 auto}button{background:#046bd2;color:#fff;border:1px solid #046bd2;padding:15px 30px;text-transform:uppercase;border-radius:2px}button:hover{background:#045cb4}</style>'
	. '<body><div id="w">' . mxax_html( get_current_user_id() ) . '</div></body></html>';
