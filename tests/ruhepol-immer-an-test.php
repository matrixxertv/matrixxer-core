<?php
/**
 * Ruhepol bleibt immer an, öffnet direkt, zählt Öffnen und Check, Statistik im Mentor Portal (seit 1.1002.0).
 *   php tests/ruhepol-immer-an-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
$R = dirname( __DIR__ ); $f = 0;
function pr( $ok, $t ) { global $f; echo ( $ok ? 'ok: ' : 'FEHLER: ' ) . $t . "\n"; if ( ! $ok ) { $f++; } }
$c = file_get_contents( $R . '/matrixxer-core.php' );
preg_match( '/^function mxc_portal_module\(.*?^\}/ms', $c, $m ); eval( $m[0] ); preg_match( '/^function mxc_is_on\(.*?^\}/ms', $c, $m ); eval( $m[0] );
$GLOBALS['MXT_OPT']['mxc_state'] = array( 'stress' => 0, 'talk' => 0, 'transformation' => 0, 'durchlauf-ki' => 0, 'wissen' => 0, 'portal' => 0 );
pr( true === mxc_is_on( array( 'slug' => 'stress', 'on' => 1 ) ), 'Ruhepol ist an, auch wenn es einmal abgeschaltet wurde' );
foreach ( array( 'transformation', 'durchlauf-ki', 'wissen', 'portal' ) as $ps ) { pr( true === mxc_is_on( array( 'slug' => $ps, 'on' => 1 ) ), 'Mentor Portal bleibt an: ' . $ps ); }
$ms = array_column( array_filter( require $R . '/modules.php', 'is_array' ), 'slug' ); pr( ! array_diff( mxc_portal_module(), $ms ), 'alle geschützten Bereiche gibt es wirklich' );
pr( false === mxc_is_on( array( 'slug' => 'talk', 'on' => 1 ) ), 'andere abgeschaltete Module bleiben aus' );
pr( false !== strpos( file_get_contents( $R . '/modules/78-portal.php' ), "mxp_bz_ids()['stress'] ?? 0 ) ) { \$ziel = function_exists( 'mxst_url' ) ? mxst_url()" ), 'Öffnen führt direkt in Ruhepol' );

// Zählen über die Schnittstelle, dann Statistik und Kundenstand mit den echten Funktionen
$GLOBALS['wpdb'] = new class { public $usermeta = 'um'; function suppress_errors( $x = true ) {} function prepare( $s, ...$a ) { return $s . '|' . $a[0]; }
	function get_results( $s ) { $k = substr( strrchr( $s, '|' ), 1 ); $o = array(); foreach ( $GLOBALS['MXT_META'] as $u => $x ) { if ( isset( $x[ $k ] ) ) { $o[] = (object) array( 'user_id' => $u, 'meta_value' => $x[ $k ] ); } } return $o; } };
if ( ! defined( 'HOUR_IN_SECONDS' ) ) { define( 'HOUR_IN_SECONDS', 3600 ); }
require_once $R . '/modules/60-community-statistik.php';
$ruf = function ( $v ) { $_POST = array( 'v' => $v ); try { ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxst_stat'][0] )(); } catch ( MxtStop $e ) {} };
$GLOBALS['MXT_META'] = array();
pr( 'nein' === mxcs_ruhepol_person( 1 )['Check abgeschlossen'] && 0 === strpos( mxcs_ruhepol_person( 1 )['Geöffnet'], 'nicht gezählt' ), 'nie benutzt: ehrlich als nicht gezählt gezeigt' );
$ruf( 'auf' ); $ruf( 'beg' ); $ruf( 'quatsch' );
$a = $GLOBALS['MXT_META'][1]['mxcs_ans'];
pr( array( 'rp:auf', 'rp:beg' ) === array_keys( $a ), 'geöffnet und begonnen gezählt, Unbekanntes nicht' );
pr( array( 1 ) === mxcs_ans_lesen( 'rp:auf' )[0], 'Statistik findet die Person' );
pr( 0 === strpos( mxcs_ruhepol_person( 1 )['Check begonnen'], 'ja, zuletzt am' ) && 'nein' === mxcs_ruhepol_person( 1 )['Check abgeschlossen'], 'Abbruch mitten im Check ist erkennbar' );
$t = gmdate( 'Y-m-d' );
$GLOBALS['MXT_META'][1]['mxst'] = array( 'plan' => array( 't' => array( 1 ) ), 'start' => time(), 'done' => array( $t => array( 'a' => 1, 'b' => 1 ) ), 'pm' => array( $t => 3 ) );
$p = mxcs_ruhepol_person( 1 );
pr( 0 === strpos( $p['Check abgeschlossen'], 'ja, am' ) && 0 === strpos( $p['Übungen gemacht'], '5 an 1 Tag,' ), 'fertiger Check und Übungen stimmen' );
$s = file_get_contents( $R . '/modules/60-community-statistik.php' );
pr( false === strpos( $s, "\$add( 'Relax', 'Ruhepol" ) && 5 === substr_count( $s, "\$add( 'Ruhepol'," ), 'Ruhepol steht nicht mehr bei Relax, sondern als eigener Bereich' );
echo $f ? "FEHLER: $f\n" : "ALLES OK\n"; exit( $f ? 1 : 0 );
