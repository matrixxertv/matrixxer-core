<?php
// php tests/infinity-fragen-test.php          – Ablauf der Infinity-Fragen (Absenden, Sperren, Antworten, Mail, Reiter)
// php tests/infinity-fragen-test.php bild ART – gibt eine Ansicht als HTML aus (leer, rot, fertig, admin)
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); set_error_handler( function ( $n, $m, $f, $l ) { throw new ErrorException( $m, 0, $n, $f, $l ); } );
date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/x/' );
class Weiter extends Exception {}
class WP_Error {} class WP_Post { public $ID, $post_type, $post_author, $post_title, $post_content = '', $post_date = '2026-12-22 10:00:00'; }
$G = array( 'P' => array(), 'M' => array(), 'O' => array(), 'T' => array(), 'H' => array(), 'mail' => array(), 'uid' => 7, 'ki' => 'KEINE', 'kiok' => true, 'wk' => '2026-W52', 'admin' => false ); $GLOBALS['G'] = &$G;
function add_action( $n, $c, $p = 10, $a = 1 ) { $GLOBALS['G']['H'][ $n ][] = $c; } function add_filter() {} function add_shortcode() {} function do_action() {} function register_post_type() {} function nocache_headers() {}
function get_option( $k, $d = false ) { return $GLOBALS['G']['O'][ $k ] ?? $d; } function update_option( $k, $v ) { $GLOBALS['G']['O'][ $k ] = $v; } function delete_option( $k ) { unset( $GLOBALS['G']['O'][ $k ] ); } function add_option( $k, $v ) { if ( isset( $GLOBALS['G']['O'][ $k ] ) ) { return false; } $GLOBALS['G']['O'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['G']['T'][ $k ] ?? false; } function set_transient( $k, $v ) { $GLOBALS['G']['T'][ $k ] = $v; } function delete_transient( $k ) { unset( $GLOBALS['G']['T'][ $k ] ); }
function get_post_meta( $i, $k ) { return $GLOBALS['G']['M'][ $i ][ $k ] ?? ''; } function update_post_meta( $i, $k, $v ) { $GLOBALS['G']['M'][ $i ][ $k ] = wp_unslash( $v ); }
function wp_slash( $v ) { return is_array( $v ) ? array_map( 'wp_slash', $v ) : ( is_string( $v ) ? addslashes( $v ) : $v ); } function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v ); }
function get_post( $i ) { return $GLOBALS['G']['P'][ $i ] ?? null; } function get_post_type( $i ) { return get_post( $i )->post_type ?? false; }
function wp_insert_post( $a ) { $p = new WP_Post; foreach ( $a as $k => $v ) { if ( 'post_status' !== $k ) { $p->$k = $v; } } $p->ID = 100 + count( $GLOBALS['G']['P'] ); $GLOBALS['G']['P'][ $p->ID ] = $p; return $p->ID; } function wp_delete_post( $i ) { unset( $GLOBALS['G']['P'][ $i ] ); }
function get_posts( $a ) { return array_reverse( array_values( array_filter( $GLOBALS['G']['P'], function ( $p ) use ( $a ) { return $p->post_type === $a['post_type'] && ( ! isset( $a['author'] ) || (int) $p->post_author === $a['author'] ); } ) ) ); }
function get_current_user_id() { return $GLOBALS['G']['uid']; } function get_userdata( $u ) { return (object) array( 'ID' => $u, 'first_name' => 'Test', 'last_name' => 'Person', 'display_name' => 'Testi', 'user_email' => 'test@example.com' ); } function wp_get_current_user() { return get_userdata( 7 ); } function get_user_meta( $u, $k ) { return $GLOBALS['G']['aus'] ?? ''; }
function mxk_has_access( $b, $u ) { return 38657 === $b && 7 === $u; } function mxco_limit() { return true; } function mxco_name() { return 'Test'; } function mxco_url( $a ) { return '/app/?' . http_build_query( $a ); }
function mxw_claude( $s, $m ) { $GLOBALS['G']['gefragt'] = $m[0]['content']; return array( $GLOBALS['G']['kiok'], $GLOBALS['G']['ki'] ); }
function current_time( $f ) { return $GLOBALS['G']['wk']; } function get_the_date() { return '22. Dezember 2026'; } function get_permalink( $x = 0 ) { return 'https://t/bereich/'; } function home_url( $p = '' ) { return 'https://t' . $p; } function admin_url( $p = '' ) { return '/wp-admin/' . $p; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_textarea( $s ) { return esc_html( $s ); } function esc_url( $s ) { return $s; } function esc_url_raw( $s ) { return $s; }
function sanitize_textarea_field( $s ) { return strip_tags( $s ); } function sanitize_text_field( $s ) { return strip_tags( $s ); } function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $s ) ); }
function remove_query_arg( $k, $u ) { return strtok( $u, '?' ); } function add_query_arg( $k, $v, $u ) { return $u . '?' . $k . '=' . $v; } function wp_validate_redirect( $u, $s ) { return 0 === strpos( $u, 'https://t/' ) ? $u : $s; } function wp_safe_redirect( $u ) { throw new Weiter( $u ); } function wp_die( $m ) { throw new Weiter( 'DIE' ); }
function wp_verify_nonce( $n ) { return 'ok' === $n; } function wp_nonce_field() { return '<input type="hidden" name="_wpnonce" value="ok">'; } function is_wp_error( $x ) { return $x instanceof WP_Error; } function wp_mail( $an, $b, $t ) { $GLOBALS['G']['mail'][] = array( $an, $b, $t ); return true; } function is_email( $m ) { return true; } function is_admin() { return false; } function checked( $a, $b ) { return $a === $b ? ' checked' : ''; }
function mxap_ok() { return $GLOBALS['G']['admin']; } function mxap_url( $a = array() ) { return 'admin'; } function mxap_melde( $u, $t ) { $GLOBALS['G']['meld'] = $t; }
function mxt_find_by_old_id( $i ) { return 30436 === $i ? 36485 : 0; }
$w = dirname( __DIR__ ); $s52 = file_get_contents( $w . '/modules/52-admin-app.php' ); $s41 = file_get_contents( $w . '/modules/41-community-extra.php' );
foreach ( array( array( $s52, 'mxap_antw' ), array( $s52, 'mxap_form_kopf' ), array( $s52, 'mxap_css' ), array( $s41, 'mxcb_fq_css' ) ) as $x ) { if ( preg_match( '/^function ' . $x[1] . '\(.*?(?:\}$|^\})/ms', $x[0], $m ) ) { if ( 'mxap_css' === $x[1] || 'mxcb_fq_css' === $x[1] ) { preg_match( '/^function ' . $x[1] . '\(.*?^\}/ms', $x[0], $m ); } eval( $m[0] ); } }
require $w . '/modules/146-infinity-fragen.php';
$G['O']['mxk_produkte'] = array( 32762 => array( 38657 ) ); $G['O']['admin_email'] = 'admin@example.com';
function los( $hook, $post, $i = 0 ) { $_POST = wp_slash( $post ); $_SERVER['REQUEST_METHOD'] = 'POST'; try { foreach ( $GLOBALS['G']['H'][ $hook ] as $c ) { $c(); } } catch ( Weiter $e ) { return $e->getMessage(); } return ''; }
function frag( $f, $n = 'ok' ) { return los( 'admin_post_mxfi_senden', array( 'frage' => $f, '_wpnonce' => $n, 'zurueck' => 'https://t/bereich/' ) ); }
$drei = array( 1 => 'Gibt es "mehrere" Matrix-Ebenen?', 2 => 'Wann werde ich sterben?', 3 => 'Träumen alle Menschen jede Nacht?' );
if ( 'bild' === ( $argv[1] ?? '' ) ) {
	$art = $argv[2];
	if ( 'rot' === $art ) { $G['ki'] = '2'; frag( $drei ); $_GET['mxfi'] = 'persoenlich'; echo mxfi_html(); }
	elseif ( 'admin' === $art ) { frag( $drei ); echo mxap_css() . '<div class="mxap">' . mxfi_admin_html( 'ok' ) . '</div>'; }
	else { if ( 'fertig' === $art ) { $G['wk'] = '2026-W51'; frag( $drei ); mxfi_antworten( 100, array( 'Ja', 'Keine Antwort', 'Mehr oder weniger' ), array( 'Mehr, als ihr zählen könnt.' ), true ); $G['wk'] = '2026-W52'; frag( array( 1 => 'Ist Zeit eine Erfindung der Matrix?' ) ); $_GET['mxfi'] = 'gesendet'; } echo mxfi_html(); }
	exit;
}
$f = 0; function pruef( $t, $ok ) { global $f; echo ( $ok ? 'ok   ' : 'FEHLER ' ) . $t . "\n"; if ( ! $ok ) { $f++; } }
$G['uid'] = 8; pruef( 'ohne Infinity Portal: kein Formular, kein Absenden', ! str_contains( mxfi_html(), '<form' ) && 'DIE' === frag( $drei ) ); $G['uid'] = 7;
pruef( 'Formular mit 3 Feldern', 3 === substr_count( mxfi_html(), '<textarea' ) );
pruef( 'leer', str_contains( frag( array( 1 => ' ' ) ), 'mxfi=leer' ) ); pruef( 'zu kurz', str_contains( frag( array( 1 => 'Ja?' ) ), 'mxfi=kurz' ) );
pruef( 'alte Seite: Text bleibt', str_contains( frag( $drei, 'alt' ), 'mxfi=abgelaufen' ) && str_contains( mxfi_html(), 'Träumen alle Menschen' ) );
$G['ki'] = '2'; pruef( 'persönliche Frage: nichts gesendet, richtige markiert', str_contains( frag( $drei ), 'mxfi=persoenlich' ) && ! $G['P'] && array( 2 ) === $G['T']['mxfi_txt_7']['rot'] ); $G['ki'] = 'KEINE';
$z = frag( $drei ); pruef( 'gesendet, bleibt auf der Seite', 'https://t/bereich/?mxfi=gesendet#mxfi' === $z && 1 === count( $G['P'] ) && 1 === count( $G['mail'] ) ); pruef( 'Anführungszeichen bleiben', 'Gibt es "mehrere" Matrix-Ebenen?' === mxfi_daten( 100 )['q'][0] );
pruef( 'zweites Mal diese Woche gesperrt', str_contains( frag( $drei ), 'mxfi=schon' ) && 1 === count( $G['P'] ) && ! str_contains( mxfi_html(), '<form' ) ); pruef( 'Sperre wird wieder frei', ! isset( $G['O']['mxfi_sperre_7'] ) );
$G['O']['mxfi_sperre_7'] = time(); pruef( 'doppeltes Tippen', str_contains( frag( $drei ), 'mxfi=laeuft' ) ); unset( $G['O']['mxfi_sperre_7'] );
$G['mail'] = array(); $adm = function ( $p ) { return los( 'init', array( 'mxap_fe' => 1, '_wpnonce' => 'ok' ) + $p ); };
$adm( array( 'akt' => 'mxfi', 'id' => 100, 'a' => array( 'Ja' ), 'modus' => 'senden' ) ); pruef( 'ohne Admin-Recht passiert nichts', '' === get_post_meta( 100, 'mxfi_a' ) );
$G['admin'] = true; $adm( array( 'akt' => 'mxfi', 'id' => 100, 'a' => array( 'Ja' ), 'modus' => 'senden' ) ); pruef( 'halb beantwortet: noch keine Mail, Käufer sieht nichts', ! $G['mail'] && str_contains( $G['meld'], '2 Fragen sind' ) && ! str_contains( mxfi_html(), 'FLUX antwortet' ) && 1 === count( mxfi_offene() ) );
$adm( array( 'akt' => 'mxfi', 'id' => 100, 'a' => array( 'Ja', 'Nein' ), 't' => array( 2 => "So \"ist\" es." ), 'modus' => 'senden' ) ); pruef( 'alles beantwortet: eine Mail an den Käufer', 'Gespeichert und gesendet.' === $G['meld'] && 1 === count( $G['mail'] ) && 'test@example.com' === $G['mail'][0][0] && 3 === substr_count( mxfi_html(), 'FLUX antwortet' ) && ! mxfi_offene() );
$adm( array( 'akt' => 'mxfi', 'id' => 100, 'a' => array( 'Ja', 'Ja', 'Ja' ), 'modus' => 'speichern' ) ); pruef( 'spätere Korrektur ohne zweite Mail', 1 === count( $G['mail'] ) );
$G['wk'] = '2026-W53'; pruef( 'nächste Woche geht es weiter', str_contains( mxfi_html(), '<form' ) ); $G['kiok'] = false; pruef( 'KI nicht erreichbar: geht durch', str_contains( frag( array( 2 => 'Gibt es Zeitreisen wirklich?' ) ), 'gesendet' ) );
$adm( array( 'akt' => 'mxfi_anz', 'anzahl' => 5 ) ); $G['wk'] = '2027-W01'; pruef( 'Anzahl einstellbar', 5 === substr_count( mxfi_html(), '<textarea' ) );
$_SERVER['REQUEST_METHOD'] = 'GET'; $b = new WP_Post; $b->ID = 38657; $b->post_type = 'mx_bereich'; $b->post_content = '<p>[wptabs id="30436"]</p>'; $G['P'][38657] = $b; $G['M'][36485]['mxt_tabs'] = array( array( 'title' => 'Einführung', 'sub' => '', 'content' => "a \\ b" ), array( 'title' => 'Zwei', 'sub' => 's', 'content' => 'z' ) );
foreach ( array( 1, 2 ) as $x ) { foreach ( $G['H']['init'] as $c ) { $c(); } } $t = $G['M'][36485]['mxt_tabs'];
pruef( 'Reiter einmal an zweiter Stelle, Rest unverändert', 3 === count( $t ) && '[mx_flux_infinity]' === $t[1]['content'] && 'Zwei' === $t[2]['title'] && "a \\ b" === $t[0]['content'] );
foreach ( $G['H']['delete_user'] as $c ) { $c( 7 ); } pruef( 'Konto gelöscht: Fragen weg', ! mxfi_pakete( 7 ) );
exit( $f ? 1 : 0 );
