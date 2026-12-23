<?php
/**
 * Test-Bühne: zählen Startseite, „Mein Tag“ und „Meine Liste“ gleich? (seit 1.988.0), ohne WordPress. Benutzt von tests/meintag-zahl-browser.js
 *   php -S 127.0.0.1:8811 tests/meintag-zahl-seite.php      /?reset=1 leert · /?seite=tag · /?seite=einst · /?seite=zahl (JSON) · /?setze=<json> legt Testdaten an
 */
$q = (string) file_get_contents( __DIR__ . '/schnelleintrag-seite.php' ); $q = substr( $q, 5, strpos( $q, "\$R = dirname( __DIR__ );" ) - 5 );
$q = str_replace( array( 'mxqe-test-meta', 'function add_filter() {}', 'function apply_filters( $n, $v = null ) { return $v; }', "function mxz_t() { return 'wp_mxz_log'; }", 'function mxtg_daten() { return array(); } function mxtg_speichern() { return true; }' ), array( 'mxmz-test-meta', '', '', '', '' ), $q );
$GLOBALS['MXF'] = array();
function add_filter( $n, $f = null, $p = 10 ) { $GLOBALS['MXF'][ $n ][ $p ][] = $f; }
function apply_filters( $n, $v = null, ...$a ) { $l = $GLOBALS['MXF'][ $n ] ?? array(); ksort( $l ); foreach ( $l as $x ) { foreach ( $x as $f ) { if ( is_callable( $f ) ) { try { $v = $f( $v, ...$a ); } catch ( ArgumentCountError $e ) { } } } } return $v; }
eval( $q );
function add_query_arg( $a, $b = null, $c = null ) { return is_array( $a ) ? (string) $b . '&' . http_build_query( $a ) : (string) ( $c ?? '' ) . '&' . $a . '=' . $b; } function remove_query_arg( $a, $u = '' ) { return (string) $u; }
function wp_get_referer() { return '/'; } function check_admin_referer() { return true; } function wp_safe_redirect() { echo 'ok'; } function wp_die( $t = '' ) { echo $t; exit; } function get_the_title() { return ''; } function number_format_i18n( $n ) { return (string) $n; }
function has_action() { return false; } function mxnl_ticks_heute() { return array(); } function mxnl_url( $a = '' ) { return '/?nl=1'; }
function mxnl_plan() { return array( 'm1' => 'Morgens still aufgewacht', 'm2' => 'Traum aufgeschrieben', 't1' => 'Reality Checks', 'a5' => 'Absicht gesetzt', 'n1' => 'Wecker gestellt' ); }
function mxa_zk_aus( $u ) { $m = get_user_meta( $u, 'mxa_zk_aus', true ); return is_array( $m ) ? array_fill_keys( $m, 1 ) : array(); }
function mxtg_heute() { return gmdate( 'Y-m-d' ); }
if ( isset( $_GET['setze'] ) ) { $GLOBALS['MXT_D'] = (array) json_decode( (string) $_GET['setze'], true ) + $GLOBALS['MXT_D']; mxt_sichern(); }
$q2 = (string) file_get_contents( dirname( __DIR__ ) . '/modules/49-tag.php' ); // nur die Schritte des Tages, der Rest braucht WordPress
eval( substr( $q2, $i = strpos( $q2, 'function mxtg_zaehler_heute(' ), strpos( $q2, '// Schritte des Check-ins' ) - $i ) ); eval( substr( $q2, $i = strpos( $q2, 'function mxtg_schritte(' ), strpos( $q2, '// -----', $i ) - $i ) ); function mxtg_daten() { return array(); } function mxtg_speichern() { return true; }
$R = dirname( __DIR__ );
foreach ( array( '48-zaehler', '75-tagebuch-privat', '88-beobachter', '86-heute', '99-durchlauf', '99-dein-tag', '108-logbuch-neu', '106-beobachter-neu', '107-nachtlabor-neu', '105-morgenrunde', '109-jetzt-abend', '111-checkin', '87-einstellungen' ) as $m ) { require_once "$R/modules/$m.php"; }
if ( isset( $_GET['ajax'] ) ) { $a = (string) ( $_POST['action'] ?? '' ); foreach ( array( 'wp_ajax_', 'admin_post_' ) as $v ) { if ( isset( $GLOBALS['MXT_A'][ $v . $a ] ) ) { $GLOBALS['MXT_A'][ $v . $a ](); exit; } } wp_send_json_error( 'unbekannt' ); }
$s = (string) ( $_GET['seite'] ?? 'zahl' );
if ( 'zahl' === $s ) { header( 'Content-Type: application/json' ); echo json_encode( array( 'start' => mxht_zahlen( 1 ), 'liste' => mxci_listenzahl( 1 ), 'punkte' => mxci_listenpunkte( 1 ), 'aktiv' => mxci_aktiv(), 'zeilen' => mxci_zeilen( 1 ) ), JSON_UNESCAPED_UNICODE ); exit; }
echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:sans-serif;margin:12px">';
if ( 'lb' === $s ) { echo mxln_html(); } elseif ( 'tag' === $s ) { echo '<nav id="abz" data-php="' . esc_attr( wp_strip_all_tags( mxht_abzeichen( 1 ) ) ) . '">' . mxht_abzeichen( 1 ) . '</nav>' . mxdd_html( 1 ); } else { $h = '<details open><div class="mxse-di">' . preg_replace( '#<label class="mxht-ziel">.*?</label>#s', '', mxht_einst_html( 1 ) ) . '</div></details>'; // ohne die übrigen Kacheln, die WordPress brauchen
	echo '<div id="mxse-w" data-auf="heute"><button class="mxse-k" data-k="heute"><small class="st">' . esc_html( mxse_stand( 1 )['heute'] ) . '</small></button><div class="mxse-ov"><div class="mxse-sh"><span id="mxse-tt"></span><button class="mxse-x">x</button><div class="mxse-shb"><div class="mxse-p sw" data-k="heute" data-c="#a83" data-p="#fff" data-t="Mein Tag">' . $h . '</div></div></div></div><div class="mxse-toast" hidden></div></div>' . mxse_js(); }
echo '</body></html>';
