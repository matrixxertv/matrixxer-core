<?php
/**
 * Vorschau-Seite für die Browser-Prüfung des neuen „Heute“ im Nachtlabor (ohne WordPress, feste Beispieldaten).
 * Aufruf über tests/nachtlabor-heute-browser.js; schreibt page.html und hyp.html in den angegebenen Ordner.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 );
$R = dirname( __DIR__ ); $ziel = rtrim( (string) ( $argv[1] ?? sys_get_temp_dir() ), '/' );
function add_action() {} function add_filter() {} function is_user_logged_in() { return true; } function current_user_can() { return true; } function get_option( $k, $d = false ) { return $d; }
function get_current_user_id() { return 1; } function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; } function admin_url( $p = '' ) { return 'http://x.test/' . $p; } function wp_create_nonce() { return 'n'; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function wp_unslash( $s ) { return $s; } function current_time( $f ) { return gmdate( 'Y-m-d' === $f ? 'Y-m-d' : $f ); }
function mxco_url( $a = array() ) { return 'http://x.test/app?' . http_build_query( $a ); } function get_user_meta() { return ''; } function wp_doing_ajax() { return false; }
function mxtr_kat() { return array( 'bild' => array( 'Bilder', array( 'fliegen' => 'Fliegen', 'wasser' => 'Wasser' ) ), 'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe', 'freude' => 'Freude', 'angst' => 'Angst' ) ) ); }
function mxtr_vtypen() { return array( 'klar' => 'Klartraum', 'astral' => 'Astralreise', 'hypno' => 'Hypnagoger Zustand', 'erinnern' => 'Traumerinnerung', 'einschlafen' => 'Tief einschlafen', 'zirbel' => 'Zirbeldrüse und Drittes Auge' ); }
require "$R/modules/110-hover-schutz.php"; require "$R/modules/90-academy.php"; require "$R/modules/105-morgenrunde.php"; require "$R/modules/80-nachtlabor.php"; require "$R/modules/107-nachtlabor-neu.php";
$tech = mxnn_techniken(); $tag = '2026-11-13'; $m = array( 'f' => 'klar', 't' => array(), 'n' => array( '2026-11-12' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ), '2026-11-11' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ) ) );
$h = array( 'tag' => $tag, 'ph' => 'abend', 'ph2' => 'abend', 'tr' => array( array( 'id' => 7, 'tag' => $tag, 'lab' => 'Fr, 13.11.', 'em' => '🌙', 'art' => 'traum', 'artl' => 'Traum', 'kl' => 3, 'titel' => '', 'sn' => 'Ich laufe durch ein altes Haus, überall steht Wasser.', 'nichts' => false ) ),
	'vi' => array( 'art' => 'Klartraum', 'text' => 'Heute Nacht erkenne ich, dass ich träume.' ), 'wirk' => null, 'int' => array( 'art' => 'klar', 'text' => 'Heute Nacht erkenne ich, dass ich träume.' ), 'iw' => 3,
	'rc' => array( 'heute' => 4, 'woche' => 19 ), 'zt' => array( 'n' => 'Wasser', 'b' => '' ), 'zn' => 3, 'hyp' => false, 'ticks' => array(), 'bett' => '23:00', 'serie' => 5, 'dran' => null,
	'x' => mxnn_exp_aus( $m, $tag, $tag, $tech, 'klar' ) );
$fk = array(); foreach ( mxnn_fokusse() as $k => $x ) { $fk[] = array( $k, $x[0], $x[1], $x[2], $x[3] ); } $arten = array(); foreach ( mxnn_arten() as $k => $x ) { $arten[] = array( $k, $x[0], $x[1] ); }
$plan = array(); foreach ( mxnn_plan_kurz() as $k => $x ) { $plan[] = array( $k, $x[0], $x[1] ); } $vt = array(); foreach ( mxtr_vtypen() as $k => $l ) { $vt[] = array( $k, $l ); }
$cfg = array( 'n' => 'n', 'u' => 'http://x.test/ajax', 'zp' => 'http://x.test/post', 'zn' => 'n', 'h' => $h, 'arten' => $arten, 'vt' => $vt, 'sae' => mxnn_saetze(), 'zul' => array(), 'gf' => array( array( 'ruhe', 'Ruhe' ) ), 'bi' => array(), 'tz' => array( 'Wasser' ),
	'plan' => $plan, 'asp' => array(), 'iwz' => 10, 'mehr' => array(), 'deu' => 0, 'hyp' => array( '#', '#' ), 'tab' => '', 'v2' => 1, 'fk' => $fk, 'te' => $tech, 'tac' => array( 'klar' => 'http://x.test/academy', 'erinnern' => 'http://x.test/academy', 'hypno' => 'http://x.test/academy', 'astral' => 'http://x.test/academy' ) );
file_put_contents( $ziel . '/hyp.html', mxnl_entspannen_html() );
file_put_contents( $ziel . '/page.html', '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="margin:0;padding:12px;background:#f5f3fb;font-family:system-ui,sans-serif"><style>' . file_get_contents( "$R/css/css-kursbereich.css" ) . '</style>' . mxnn_css()
	. '<div class="mxnn" id="mxnn" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '"><div class="mxnn-kopf"><h2>🌙 Nachtlabor</h2></div><div class="mxnn-tabs" role="tablist"><button type="button" class="on" data-t="nacht">Heute</button><button type="button" data-t="traeume">Meine Träume</button><button type="button" data-t="weg">Mein Weg</button></div>'
	. '<div class="mxnn-pane" id="mxnn-pane"></div><p class="mxnn-fuss">🔒 Deine Einträge siehst nur du.</p></div>' . mxnn_js() . '</body></html>' );
