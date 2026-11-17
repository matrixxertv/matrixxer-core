<?php
// Test: Einstieg-Fragen speichern in Mein Tag, Logbuch, Bettzeit, Mails, Anzeige (php tests/einstieg-test.php)
define( 'ABSPATH', '/tmp/' ); $H = array(); $M = array(); $ok = 0; $fail = 0;
function add_action( $n, $f ) { $GLOBALS['H'][ $n ] = $f; } function is_user_logged_in() { return true; } function check_admin_referer() {} function get_current_user_id() { return 1; }
function wp_unslash( $x ) { return $x; } function sanitize_text_field( $x ) { return $x; } function wp_safe_redirect() { throw new Exception( 'redirect' ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; }
function home_url( $p = '' ) { return $p; } function mxdl_url() { return '/dein-tag/'; }
function mxht_items_roh() { return array(
	array( 'sid' => 'rx_meditation', 'sl' => 'Meditieren', 't' => 'Meditieren', 'g' => 'Relax' ), array( 'sid' => 'rx_atem', 'sl' => 'Atmen', 't' => 'Atmen', 'g' => 'Relax' ),
	array( 'sid' => 'tr_abc', 'sl' => 'Geatmet oder meditiert', 't' => 'x', 'g' => 'Tagesritual' ),
	array( 'sid' => 'lb_zyklus', 'sl' => 'Zyklus eingetragen (selbst abhaken)', 't' => 'Zyklus eingetragen', 'g' => 'Logbuch', 'aus' => 1 ) ); }
function mxnn_ok() { return true; } function mxtb_ok() { return true; }
function mxtb_set() { return $GLOBALS['M']['mxtb_s'] ?? array( 'an' => array( 'zyklus', 'ernaehrung', 'praxis' ) ); }
function mxtb_bausteine() { return array( 'zyklus' => 1, 'ernaehrung' => 1, 'praxis' => 1, 'dank' => 1 ); }
require __DIR__ . '/../modules/115-einstieg-fragen.php';
function t( $b, $n ) { global $ok, $fail; if ( $b ) { $ok++; } else { $fail++; echo "FEHLT: $n\n"; } }
$_POST = array( 'a' => array( 'med' => '0', 'atem' => '1', 'dank' => '1', 'ern' => '0', 'zyklus' => '1', 'wecker' => '1', 'bett' => '23:30', 'mails' => '0', 'anon' => '1' ) );
try { $H['admin_post_mxon_fertig'](); } catch ( Exception $e ) {}
$s = $M['mxht_sel']['s'];
t( 0 === $s['rx_meditation'] && 1 === $s['rx_atem'], 'Mein Tag: Meditieren aus, Atmen an' );
t( ! isset( $s['tr_abc'] ), 'Sammelpunkt „Geatmet oder meditiert“ bleibt unberührt' );
t( 1 === $s['lb_zyklus'], 'Zyklus-Punkt wird eingeschaltet' );
$an = $M['mxtb_s']['an'];
t( in_array( 'dank', $an, true ) && in_array( 'zyklus', $an, true ) && ! in_array( 'ernaehrung', $an, true ) && in_array( 'praxis', $an, true ), 'Logbuch-Bausteine' );
t( '23:30' === $M['mxnn_bett'], 'Bettzeit' );
t( '0' === $M['mxse_antwort_mail'] && '0' === $M['mxse_mail_flux'] && '0' === $M['mxse_mail_geschenk'], 'Mails aus' );
t( 1 === $M['mxse_std']['anon'], 'Anonym als Voreinstellung' );
t( 1 === $M['mxa_willkommen'] && ! empty( $M['mxon_fertig'] ), 'Einrichtung als erledigt markiert' );
$M = array(); $_POST = array( 'a' => array( 'wecker' => '0', 'bett' => '23:30' ) ); try { $H['admin_post_mxon_fertig'](); } catch ( Exception $e ) {}
t( ! isset( $M['mxnn_bett'] ) && ! isset( $M['mxht_sel'] ) && ! isset( $M['mxtb_s'] ), 'Nicht beantwortetes bleibt unverändert' );
echo $fail ? "FEHLER ($fail)\n" : "OK: $ok Prüfungen bestanden.\n"; exit( $fail ? 1 : 0 );
