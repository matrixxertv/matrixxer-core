<?php
// Test: Einstieg-Fragen speichern in Mein Tag, Logbuch, Bettzeit, Mails, Anzeige (php tests/einstieg-test.php)
define( 'ABSPATH', '/tmp/' ); $H = array(); $M = array(); $ok = 0; $fail = 0;
function add_action( $n, $f ) { $GLOBALS['H'][ $n ] = $f; } function is_user_logged_in() { return true; } function check_admin_referer() {} function get_current_user_id() { return 1; }
function wp_unslash( $x ) { return $x; } function sanitize_text_field( $x ) { return $x; } function wp_safe_redirect() { throw new Exception( 'redirect' ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; } function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $k ] ); }
function mxcx_mail_form() {} function mxtr_erinnern() {} function mxpm_zeile() {} function mxht_wahl( $u ) { return $GLOBALS['M']['mxht_sel']['s'] ?? array(); } function mxht_sichtbar( $x, $w ) { return isset( $w[ $x['sid'] ] ) ? (bool) $w[ $x['sid'] ] : empty( $x['aus'] ); }
function home_url( $p = '' ) { return $p; } function wp_json_encode_x( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); } function mxdl_url() { return '/dein-tag/'; }
function mxht_items_roh() { return array(
	array( 'sid' => 'rx_meditation', 'sl' => 'Meditieren', 't' => 'Meditieren', 'g' => 'Relax' ), array( 'sid' => 'rx_atem', 'sl' => 'Atmen', 't' => 'Atmen', 'g' => 'Relax' ),
	array( 'sid' => 'tr_abc', 'sl' => 'Geatmet oder meditiert', 't' => 'x', 'g' => 'Tagesritual' ),
	array( 'sid' => 'lb_zyklus', 'sl' => 'Zyklus eingetragen (selbst abhaken)', 't' => 'Zyklus eingetragen', 'g' => 'Logbuch', 'aus' => 1 ),
	array( 'sid' => 'tr_traum', 'sl' => 'Traum eingetragen', 't' => 'Traum eingetragen', 'g' => 'Tagesritual' ), array( 'sid' => 'nl_zeichen', 'sl' => 'Traumzeichen notiert', 't' => 'Traumzeichen notiert', 'g' => 'Nachtlabor', 'aus' => 1 ),
	array( 'sid' => 'rl_wechsel', 'sl' => 'Reality Switch eintragen (mit Traumzeichen)', 't' => 'Reality Switch', 'g' => 'Realität', 'aus' => 1 ), array( 'sid' => 'as_start', 'sl' => 'Start-Aspekt des Tages festlegen', 't' => 'Start-Aspekt', 'g' => 'Aspekte', 'aus' => 1 ) ); }
function mxnn_ok() { return true; } function mxtb_ok() { return true; }
function mxtb_set() { return $GLOBALS['M']['mxtb_s'] ?? array( 'an' => array( 'zyklus', 'ernaehrung', 'praxis' ) ); }
function mxtb_bausteine() { return array( 'zyklus' => 1, 'ernaehrung' => 1, 'praxis' => 1, 'dank' => 1, 'sport' => 1, 'beziehung' => 1 ); }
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
// Neue Fragen: Bereiche in der richtigen Reihenfolge, Selbsterkenntnis, Matrix & Realität, Sport, Beziehung, Erinnerungen
$M = array(); $F = mxon_fragen( 1 ); $ids = array_column( $F, 'id' ); $gr = array_values( array_unique( array_column( $F, 'g' ) ) );
t( array( 'logbuch', 'selbst', 'matrix', 'nachtlabor', 'relax', 'mails' ) === $gr && $gr === array_values( array_intersect( array_keys( mxon_bereiche() ), $gr ) ), 'Fragen sind nach den BaseCamp-Bereichen geordnet' );
foreach ( array( 'selbst', 'matrix', 'sport', 'beziehung', 'erinn' ) as $id ) { t( in_array( $id, $ids, true ), 'Frage fehlt: ' . $id ); }
t( false === strpos( wp_json_encode_x( mxon_intro() ), 'KI-Begleiter' ) && false === strpos( wp_json_encode_x( mxon_intro() ), 'Mentor Portal' ) && 6 === count( mxon_intro() ) && false !== strpos( wp_json_encode_x( mxon_intro() ), 'Selbsterkenntnis' ), 'Einführung: sechs Karten ohne Mentor Portal, Selbsterkenntnis gehört zum BaseCamp' );
// Traumzeichen-Fehler: „Träume festhalten“ darf den Reality Switch nicht mitschalten
$_POST = array( 'a' => array( 'traum' => '1' ) ); try { $H['admin_post_mxon_fertig'](); } catch ( Exception $e ) {} $s = $M['mxht_sel']['s'];
t( 1 === $s['tr_traum'] && 1 === $s['nl_zeichen'] && ! isset( $s['rl_wechsel'] ), 'Träume festhalten schaltet Traum und Traumzeichen, aber nicht den Reality Switch' );
$M = array(); $_POST = array( 'a' => array( 'selbst' => '1', 'matrix' => '0', 'sport' => '1', 'beziehung' => '1', 'ern' => '1', 'erinn' => '1' ) ); try { $H['admin_post_mxon_fertig'](); } catch ( Exception $e ) {} $s = $M['mxht_sel']['s'];
t( 1 === $s['as_start'] && 1 === $s['as_wechsel'] && 1 === $s['as_trigger'] && 0 === $s['rl_wechsel'], 'Selbsterkenntnis an (alle drei Punkte), Reality Switch aus' );
t( 1 === $s['lb_sport'] && 1 === $s['lb_ernaehrung'], 'Sport und Ernährung kommen in Mein Tag, auch wenn der Punkt noch nicht in der Liste stand' );
t( in_array( 'sport', $M['mxtb_s']['an'], true ) && in_array( 'beziehung', $M['mxtb_s']['an'], true ), 'Logbuch: Sport und Beziehung an' );
t( '1' === $M['mxcx_mail'] && '1' === $M['mxtr_mail'] && '1' === $M['mxpm_mail'] && ! isset( $M['mxse_antwort_mail'] ), 'Erinnerungen an, Hinweise unberührt' );
$_POST = array( 'a' => array( 'erinn' => '0' ) ); try { $H['admin_post_mxon_fertig'](); } catch ( Exception $e ) {}
t( ! isset( $M['mxcx_mail'] ) && '0' === $M['mxtr_mail'] && ! isset( $M['mxpm_mail'] ), 'Erinnerungen aus' );
// Vorbelegen beim Wiederholen
$v = mxon_vorbelegung( 1, mxon_fragen( 1 ) );
t( '1' === $v['selbst'] && '0' === $v['matrix'] && '1' === $v['sport'] && '1' === $v['beziehung'] && '0' === $v['erinn'] && '1' === $v['mails'] && '0' === $v['anon'] && ! isset( $v['tagebuch'] ), 'Vorbelegung zeigt die aktuellen Einstellungen' );
echo $fail ? "FEHLER ($fail)\n" : "OK: $ok Prüfungen bestanden.\n"; exit( $fail ? 1 : 0 );
