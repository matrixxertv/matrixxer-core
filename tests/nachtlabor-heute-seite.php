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
function mxco_stand() { return true; } function mxse_url( $a = array() ) { return 'http://x.test/settings?' . http_build_query( $a ); } function wp_next_scheduled() { return true; } function register_activation_hook() {}
require "$R/modules/43-community-traum.php"; require "$R/modules/110-hover-schutz.php"; require "$R/modules/90-academy.php"; require "$R/modules/105-morgenrunde.php"; require "$R/modules/80-nachtlabor.php"; require "$R/modules/107-nachtlabor-neu.php";
$tech = mxnn_techniken(); $tag = '2026-11-13'; $m = array( 'f' => 'klar', 't' => array(), 'n' => array( '2026-11-12' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ), '2026-11-11' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ) ) );
$h = array( 'tag' => $tag, 'ph' => 'abend', 'ph2' => 'abend', 'tr' => array( array( 'id' => 7, 'tag' => $tag, 'lab' => 'Fr, 13.11.', 'em' => '🌙', 'art' => 'traum', 'artl' => 'Traum', 'kl' => 3, 'titel' => '', 'sn' => 'Ich laufe durch ein altes Haus, überall steht Wasser.', 'nichts' => false ) ),
	'vi' => array( 'art' => 'Klartraum', 'text' => 'Heute Nacht erkenne ich, dass ich träume.' ), 'wirk' => null, 'int' => array( 'art' => 'klar', 'text' => 'Heute Nacht erkenne ich, dass ich träume.' ), 'iw' => 3,
	'rc' => array( 'heute' => 4, 'woche' => 19 ), 'zt' => array( 'n' => 'Wasser', 'b' => '' ), 'zn' => 3, 'hyp' => false, 'ticks' => array(), 'bett' => '23:00', 'serie' => 5, 'dran' => null,
	'x' => mxnn_exp_aus( $m, $tag, $tag, $tech, 'klar' ) );
$fk = array(); foreach ( mxnn_fokusse() as $k => $x ) { $fk[] = array( $k, $x[0], $x[1], $x[2], $x[3] ); } $arten = array(); foreach ( mxnn_arten() as $k => $x ) { $arten[] = array( $k, $x[0], $x[1] ); }
$plan = array(); foreach ( mxnn_plan_kurz() as $k => $x ) { $plan[] = array( $k, $x[0], $x[1] ); } $vt = array(); foreach ( mxtr_vtypen() as $k => $l ) { $vt[] = array( $k, $l ); }
$cfg = array( 'n' => 'n', 'u' => 'http://x.test/ajax', 'zp' => 'http://x.test/post', 'zn' => 'n', 'h' => $h, 'arten' => $arten, 'vt' => $vt, 'sae' => mxnn_saetze(), 'zul' => array(), 'gf' => array( array( 'ruhe', 'Ruhe' ), array( 'freude', 'Freude' ) ), 'bi' => array( array( 'wasser', 'Wasser' ) ), 'tz' => array( 'Wasser' ),
	'plan' => $plan, 'asp' => array(), 'iwz' => 10, 'mehr' => array(), 'deu' => 1, 'hyp' => array( '#', '#' ), 'tab' => '', 'v2' => 1, 'fk' => $fk, 'te' => $tech, 'tac' => array( 'klar' => 'http://x.test/academy', 'erinnern' => 'http://x.test/academy', 'hypno' => 'http://x.test/academy', 'astral' => 'http://x.test/academy' )  ) + mxnn_form_cfg( 1 );
$cfg['ess'] = array( 'OffMatrix', 'PsychicPower', 'Harmonix' ); $cfg['tei'] = array( 0, 1 );
file_put_contents( $ziel . '/hyp.html', mxnl_entspannen_html() );
// Mein Weg: Beispielstand aus den echten Rechen-Funktionen
$zr = function ( $t, $art, $wann = 'nacht', $pr = '' ) { return (object) array( 'tag' => $t, 'art' => $art, 'wann' => $wann, 'eindruck' => '' !== $pr ? json_encode( array( 'pr' => $pr ) ) : '' ); };
$pz = mxnn_pr_zahlen_aus( array( $zr( '2026-11-01', 'astral_v', 'mittag', 'a_schwere,a_vibration' ), $zr( '2026-11-02', 'astral_v', 'mittag', 'a_schwere' ), $zr( '2026-11-04', 'hypno', 'hyp_abend', 'h_farben,h_klang' ) ) );
$kat = array(); foreach ( array( 0 => 'n', 1 => 'n', 2 => '', 3 => 'nm', 4 => 'n', 5 => 'x', 6 => 'n', 8 => 'm', 9 => 'n', 10 => 'n', 12 => 'n', 13 => 'x', 15 => 'n', 16 => 'n', 18 => 'nm', 19 => 'n', 21 => 'n', 22 => 'n', 24 => 'x', 26 => 'n' ) as $i => $c ) {
	$kat[ gmdate( 'Y-m-d', strtotime( $tag . ' 12:00:00 UTC' ) - $i * DAY_IN_SECONDS ) ] = array( 'n' => (int) ( false !== strpos( $c, 'n' ) ), 'm' => (int) ( false !== strpos( $c, 'm' ) ), 'x' => 1, 'k' => 0, 'kl' => (int) in_array( $i, array( 3, 16 ), true ), 'a' => (int) in_array( $i, array( 5, 12 ), true ), 'y' => (int) in_array( $i, array( 1, 9, 13 ), true ) ); }
$GLOBALS['mxnn_kat'] = $kat; $band = mxnn_band_aus( array(), $tag );
$weg = array( 'leiter' => array( 's' => array(), 'dran' => -1 ), 'z' => array( 'er' => 37, 'jetzt' => 5, 'klar' => 2, 'astral' => 0, 'tz' => 3, 'rc7' => 19, 'quote' => 71, 'n30' => 28 ), 'band' => $band,
	'int' => array( 'n' => 9, 'mit' => 9, 'l' => array( array( 'Heute Nacht erkenne ich, dass ich träume.', 2, 6, 'Klartraum' ), array( 'Ich erinnere mich beim Aufwachen an meine Träume.', 3, 3, 'Traumerinnerung' ) ), 'w' => array( 4, 3, 2 ) ),
	'wege' => mxnn_wege_aus( array( 'er' => 37, 'serie' => 9, 'n28' => 17, 'tz' => 3, 'rct' => 12, 'ia' => 9, 'tn' => 6, 'prae' => 1, 'klar' => 2, 'astral' => 0, 'au' => 2, 'p' => $pz ) ),
	'tw' => array( array( 'MILD (Absicht setzen)', 2, 6, 'Klartraum' ), array( 'Still liegen bleiben', 5, 7, 'Erinnern' ), array( 'Atemtechnik', 1, 2, 'Astral' ) ), 'zp' => array( 'av' => 2, 'hy' => 4 ) );
file_put_contents( $ziel . '/weg.json', json_encode( $weg, JSON_UNESCAPED_UNICODE ) );
file_put_contents( $ziel . '/page.html', '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="margin:0;padding:12px;background:#f5f3fb;font-family:system-ui,sans-serif"><style>' . file_get_contents( "$R/css/css-kursbereich.css" ) . '</style>' . mxnn_css()
	. '<div class="mxnn" id="mxnn" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '"><div class="mxnn-kopf"><h2>🌙 Nachtlabor</h2></div><div class="mxnn-tabs" role="tablist"><button type="button" class="on" data-t="nacht">Heute</button><button type="button" data-t="traeume">Träume &amp; Deutung</button><button type="button" data-t="weg">Mein Weg</button></div>'
	. '<div class="mxnn-pane" id="mxnn-pane"></div><p class="mxnn-fuss">🔒 Deine Einträge siehst nur du.</p></div>' . '<div id="mxnn-deu" hidden><div id="mxtd" class="mxk-card" style="border:2px solid #7c3aed;margin:16px 0"><h3 style="margin-top:0">🔮 Traumdeutung</h3><p class="mxk-small">Frage dein Traumjournal.</p><textarea id="mxtd-q" rows="3" style="width:100%;box-sizing:border-box" placeholder="Deine Frage an die Träume …"></textarea><button type="button" class="mxk-btn" id="mxtd-go">Fragen</button></div></div>' . mxnn_js() . '</body></html>' );
