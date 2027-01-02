<?php
// Neue E-Mail-Adresse gilt erst nach der Bestätigung. Aufruf: php tests/mail-bestaetigen-test.php
error_reporting( E_ALL ); define( 'ABSPATH', '/x/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); $f = array(); $n = 0;
set_error_handler( function ( $a, $t, $d, $l ) { global $f; $f[] = "PHP: $t ($d:$l)"; } );
function p( $ok, $t ) { global $f, $n; $n++; if ( ! $ok ) { $f[] = $t; } }
function add_action( $h, $c, $p = 10, $a = 1 ) { $GLOBALS['H'][ $h ][] = $c; } function remove_action() {} function add_filter( $h, $c, $p = 10, $a = 1 ) { $GLOBALS['H'][ $h ][] = $c; }
function get_user_meta( $u, $k ) { return $GLOBALS['UM'][ $u ][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['UM'][ $u ][ $k ] = $v; } function delete_user_meta( $u, $k ) { unset( $GLOBALS['UM'][ $u ][ $k ] ); }
function get_option() { return ''; } function get_transient( $k ) { return $GLOBALS['TR'][ $k ] ?? false; } function set_transient( $k, $v, $t ) { $GLOBALS['TR'][ $k ] = $v; }
function is_email( $m ) { return (bool) filter_var( $m, FILTER_VALIDATE_EMAIL ); } function sanitize_email( $m ) { return trim( $m ); } function wp_unslash( $v ) { return $v; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return esc_html( $s ); }
function admin_url( $p ) { return 'https://x.test/wp-admin/' . $p; } function home_url( $p ) { return 'https://x.test' . $p; } function wp_nonce_field() { return ''; } function is_admin() { return ! empty( $GLOBALS['ADM'] ); }
function get_current_user_id() { return $GLOBALS['ICH']; } function user_can( $u, $c ) { return 1 === (int) $u; } function is_wp_error( $x ) { return false; }
function get_userdata( $i ) { return isset( $GLOBALS['U'][ $i ] ) ? (object) array( 'ID' => $i, 'user_email' => $GLOBALS['U'][ $i ] ) : false; } function email_exists( $m ) { return array_search( strtolower( $m ), array_map( 'strtolower', $GLOBALS['U'] ), true ); }
function wp_mail( $an, $b, $h ) { $GLOBALS['POST'][] = array( $an, $h ); return empty( $GLOBALS['KAPUTT'] ); } function wc_add_notice( $t, $a ) { $GLOBALS['NO'][] = $a; } function wc_notice_count( $a ) { return 0; }
function wp_update_user( $d ) { $x = mxmb_wache( array( 'user_email' => $d['user_email'] ), true, $d['ID'] ); $GLOBALS['U'][ $d['ID'] ] = $x['user_email']; return $d['ID']; } // wie WordPress: der Filter läuft beim Speichern
require __DIR__ . '/../modules/156-mail-bestaetigen.php';
$tok = function () { preg_match( '/u=(\d+)&amp;t=([a-f0-9]+)/', end( $GLOBALS['POST'] )[1], $m ); return $m[2] ?? ''; };
$neu = function () { $GLOBALS['U'] = array( 1 => 'admin@x.test', 7 => 'alt@x.test', 8 => 'acht@x.test' ); $GLOBALS['UM'] = $GLOBALS['TR'] = $GLOBALS['POST'] = $GLOBALS['NO'] = array(); $GLOBALS['ICH'] = 7; $_GET = array(); }; $neu();
p( 'mail_ungueltig' === mxmb_anfordern( 7, 'quatsch' ) && 'mail_gleich' === mxmb_anfordern( 7, 'ALT@x.test' ) && 'mail_vergeben' === mxmb_anfordern( 7, 'acht@x.test' ) && ! $GLOBALS['POST'], 'falsche Adressen' );
p( 'mail_wartet' === mxmb_anfordern( 7, 'neu@x.test' ) && 'neu@x.test' === $GLOBALS['POST'][0][0] && 'alt@x.test' === $GLOBALS['U'][7], 'Mail muss an die neue Adresse gehen, die alte bleibt' );
$t = $tok(); p( 48 === strlen( $t ) && false === strpos( json_encode( $GLOBALS['UM'] ), $t ), 'der Schlüssel darf nicht im Klartext gespeichert sein' );
p( false !== strpos( mxmb_warte_html( 7 ), 'Wartet auf Bestätigung' ) && '' === mxmb_warte_html( 8 ), 'Hinweis im Konto' );
$s = mxmb_seite( 7, $t, false ); p( false !== strpos( $s, '<button' ) && 'alt@x.test' === $GLOBALS['U'][7], 'nur öffnen darf noch nichts ändern' );
p( false !== strpos( mxmb_seite( 7, str_repeat( 'a', 48 ), true ), 'gilt nicht mehr' ) && false !== strpos( mxmb_seite( 8, $t, true ), 'gilt nicht mehr' ) && 'alt@x.test' === $GLOBALS['U'][7] && 'acht@x.test' === $GLOBALS['U'][8], 'falscher Schlüssel oder fremdes Konto' );
$GLOBALS['ICH'] = 0; p( false !== strpos( mxmb_seite( 7, $t, true ), 'ist bestätigt' ) && 'neu@x.test' === $GLOBALS['U'][7] && 'neu@x.test' === get_user_meta( 7, '_mxmb_ok' ), 'Bestätigen auf einem anderen Gerät' );
p( false !== strpos( mxmb_seite( 7, $t, true ), 'gilt nicht mehr' ), 'Link darf nur einmal gelten' );
$neu(); mxmb_anfordern( 7, 'neu@x.test' ); $t = $tok(); p( 'ok' === mxmb_bestaetigen( 7, $t ) && 'neu@x.test' === $GLOBALS['U'][7], 'Bestätigen, während man angemeldet ist' );
$neu(); mxmb_anfordern( 7, 'neu@x.test' ); $t1 = $tok(); mxmb_anfordern( 7, 'neu@x.test' ); p( 'ungueltig' === mxmb_bestaetigen( 7, $t1 ) && 'ok' === mxmb_bestaetigen( 7, $tok() ), 'nach erneutem Senden gilt nur der neue Link' );
$neu(); mxmb_anfordern( 7, 'neu@x.test' ); $GLOBALS['UM'][7]['_mxmb_wart']['bis'] = time() - 1; p( 'ungueltig' === mxmb_bestaetigen( 7, $tok() ), 'abgelaufen' );
$neu(); mxmb_anfordern( 7, 'neu@x.test' ); $GLOBALS['U'][9] = 'neu@x.test'; p( 'vergeben' === mxmb_bestaetigen( 7, $tok() ) && 'alt@x.test' === $GLOBALS['U'][7], 'inzwischen vergeben' );
$neu(); for ( $i = 0; $i < 5; $i++ ) { mxmb_anfordern( 7, 'neu@x.test' ); } p( 'mail_viel' === mxmb_anfordern( 7, 'neu@x.test' ), 'Obergrenze' );
$neu(); $GLOBALS['KAPUTT'] = 1; p( 'mail_nicht' === mxmb_anfordern( 7, 'neu@x.test' ) && '' === mxmb_warte_html( 7 ), 'Mailfehler' ); $GLOBALS['KAPUTT'] = 0;
// WooCommerce-Kontoseite und andere Wege
$neu(); $u = (object) array( 'ID' => 7, 'user_email' => 'neu@x.test' ); mxmb_woo( null, $u ); p( 'alt@x.test' === $u->user_email && array( 'success' ) === $GLOBALS['NO'] && 1 === count( $GLOBALS['POST'] ), 'WooCommerce-Kontoseite' );
$neu(); wp_update_user( array( 'ID' => 7, 'user_email' => 'neu@x.test' ) ); p( 'alt@x.test' === $GLOBALS['U'][7] && 1 === count( $GLOBALS['POST'] ) && false === $GLOBALS['H']['send_email_change_email'][0]( true, array( 'ID' => 7 ) ), 'eigener Weg ohne Bestätigung muss gestoppt werden' );
$neu(); $GLOBALS['ICH'] = 1; wp_update_user( array( 'ID' => 7, 'user_email' => 'neu@x.test' ) ); p( 'neu@x.test' === $GLOBALS['U'][7] && ! $GLOBALS['POST'], 'Administratorin ändert weiter direkt' );
if ( ! empty( $argv[1] ) ) { $neu(); mxmb_anfordern( 7, 'neu@x.test' ); $_SERVER['REQUEST_METHOD'] = 'GET'; file_put_contents( $argv[1], '<body style="margin:0;padding:40px 16px;background:#07070c;font:17px/1.55 Arial;color:#1a1530"><div style="max-width:440px;margin:0 auto;padding:26px 22px;border:1px solid #c9a14a;border-radius:20px;background:#f6efe0">' . mxmb_seite( 7, $tok(), false ) . '</div><div style="max-width:440px;margin:30px auto;padding:22px;background:#f6efe0;border-radius:20px">' . mxmb_warte_html( 7 ) . '</div><div style="background:#fff;padding:20px">' . end( $GLOBALS['POST'] )[1] . '</div>' ); }
echo $f ? "FEHLER:\n" . implode( "\n", $f ) . "\n" : "ALLES OK ($n Prüfungen)\n"; exit( $f ? 1 : 0 );
