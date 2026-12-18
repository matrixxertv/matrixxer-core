<?php
/**
 * Vorschau-Seite für Klartraum mit Luna (Reiter Heute und Lehrplan), ohne WordPress, mit festen Beispieldaten.
 * Aufruf: php tests/klartraum-heute-seite.php <Ordner> [Szenario a|b] [v] [t] [k]
 * Schreibt <Ordner>/luna.html (Browser-Prüfung per Screenshot).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 );
$R = dirname( __DIR__ ); $ziel = rtrim( (string) ( $argv[1] ?? sys_get_temp_dir() ), '/' ); $sz = (string) ( $argv[2] ?? 'a' );
$GLOBALS['M'] = array(); $GLOBALS['O'] = array(); $GLOBALS['HOOK'] = array();
function add_action( $n, $cb = null ) { $GLOBALS['HOOK'][ $n ][] = $cb; } function add_filter( $n, $cb = null ) { $GLOBALS['HOOK'][ $n ][] = $cb; }
function is_user_logged_in() { return true; } function current_user_can( $c = "" ) { return $GLOBALS["MXT_ADMIN"] ?? true; } function get_current_user_id() { return 1; }
function get_user_meta( $u, $k ) { return $GLOBALS['M'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function get_option( $k, $d = false ) { return $GLOBALS['O'][ $k ] ?? $d; } function update_option( $k, $v ) { $GLOBALS['O'][ $k ] = $v; return true; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; } function esc_textarea( $s ) { return htmlspecialchars( (string) $s ); }
function esc_js( $s ) { return addslashes( (string) $s ); } function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); } function admin_url( $p = '' ) { return '/wp-admin/' . $p; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; } function wp_nonce_field() { return '<input type="hidden" name="_wpnonce" value="n">'; } function wp_create_nonce() { return 'n'; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? $GLOBALS['NOW'] : $t ); } function current_time( $f ) { return 'timestamp' === $f ? $GLOBALS['NOW'] : gmdate( $f, $GLOBALS['NOW'] ); }
$GLOBALS['NOW'] = getenv( 'MXNOW' ) ? strtotime( getenv( 'MXNOW' ) . ' UTC' ) : gmmktime( 14, 0, 0, 12, 2, 2026 );
function number_format_i18n( $v, $d = 0 ) { return number_format( $v, $d, ',', '.' ); } function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); } function wp_generate_password() { return 'abc'; }
function mxco_url( $a = array() ) { return 'http://x.test/app?' . http_build_query( $a ); } function mxnl_url( $x = '' ) { return 'http://x.test/nachtlabor' . ( $x ? '?t=' . $x : '' ); }
function get_posts() { return array( (object) array( 'ID' => 5 ) ); } function get_post_meta() { return 'https://gehirnkicker.de/Gehirnkicker_Klartraeumen-320kb.mp3'; }
function mxtr_mond( $t ) { $n = array( '🌑 Neumond', '🌓 erstes Viertel', '🌕 Vollmond', '🌗 letztes Viertel' ); return $n[ (int) ( strtotime( $t ) / 86400 ) % 4 ]; }
function wp_die( $m = '' ) { die( $m ); } function wp_safe_redirect( $u ) { $GLOBALS['REDIR'] = $u; throw new Exception( 'redirect' ); } function wp_next_scheduled() { return true; } function wp_schedule_event() {}
if ( getenv( 'MXSTUB' ) ) { require getenv( 'MXSTUB' ); }
require "$R/modules/77-klartraum.php";
$tag = function ( $n ) { return gmdate( 'Y-m-d', $GLOBALS['NOW'] - $n * DAY_IN_SECONDS ); };
$done = array(); $ids = array( 'l1_1', 'l1_2', 'l1_3', 'l1_4', 'l1_8', 'l1_5', 'l1_6', 'l1_7', 'l2_1', 'l2_2', 'l2_3', 'l2_8', 'l2_4', 'l2_5', 'e1', 'e2', 'e2p', 'e3', 'e4', 'e5', 'e6', 'e7', 'e8', 'e9', 'e10', 'e_a', 'e_p' );
if ( 'b' === $sz ) { $ids = array_merge( $ids, array( 'c0', 'c0a', 'c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8', 'c9', 'c10', 'c11', 'c12', 'c13', 'c14', 'c15', 'c16', 'c_a', 'c_p', 't0', 't0b', 't1', 't2', 't3', 't4', 't5', 't6', 't7', 't8', 't_a', 't_p', 'k0' ) ); }
foreach ( $ids as $i ) { $done[ $i ] = array( 'ts' => 1, 'score' => 3, 'res' => 'Geschafft.' ); }
$prog = array( 'done' => $done, 'start' => array(), 'plus' => array(), 'extra' => array( array( 'id' => 'x1', 'nach' => 'c3', 'art' => 'check', 'titel' => 'Blick auf die Hände beim Gehen', 'text' => 'Beim Gehen kurz auf die Hände schauen.', 'tage' => 3, 'grund' => 'Du magst Körper-Checks.' ) ), 'kern' => array() );
if ( 'a' === $sz ) { $prog['aktiv'] = array( 'c1' ); }
if ( 'b' === $sz ) { $prog['aktiv'] = array( 'k2' ); $prog['kern'] = array( 'kapitel5' => array( 'k1', 'k2', 'k3' ) ); }
$GLOBALS['M']['mxkl_prog'] = $prog;
$log = array(); foreach ( array( 1, 2, 3, 4, 5 ) as $n ) { $log[ $tag( $n ) ] = array( 'c0a' => array( 'g' => 'ja', 'praes' => 4 ) ); }
$GLOBALS['M']['mxkl_log'] = $log;
$_GET = array( 'ansicht' => 'klartraum', 'v' => (string) ( $argv[3] ?? 'heute' ), 't' => (string) ( $argv[4] ?? '' ), 'k' => (string) ( $argv[5] ?? '' ) );
$out = mxkt_html();
file_put_contents( $ziel . '/luna.html', '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;padding:12px;background:#0b0818;font:16px/1.45 system-ui,sans-serif;color:#eee}.mxk-card{background:#fff;color:#14112b;border-radius:16px;padding:14px;margin:0 0 12px}.mxk-btn{display:inline-block;padding:10px 16px;border-radius:12px;background:#d9b95f;border:0;color:#1a1405;font-weight:800;text-decoration:none}.mxk-btn2{background:transparent;border:1px solid #6a4f10}.mxk-small{font-size:13px}</style><body><div style="max-width:' . ( (int) ( $argv[6] ?? 1100 ) ) . 'px;margin:0 auto">' . $out . '</div></body></html>' );
echo "ok " . strlen( $out ) . "\n";
