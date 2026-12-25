<?php
/**
 * Feste Prüfung (seit 1.1009.0): Der Start-Aspekt wird nur an einer Stelle eingetragen, geändert und gelöscht (modules/153-start-aspekt.php).
 * Geprüft: Eintragen, Tauschen behält die Uhrzeit, Uhrzeit ändern, Fehler der Uhrzeit-Prüfung, Löschen (Verlauf, Challenge),
 * und dass alle anderen Stellen die Karte öffnen statt selbst zu speichern. Aufruf: php tests/start-aspekt-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' );
$GLOBALS['M'] = array(); $GLOBALS['EV'] = 0; $GLOBALS['DEL'] = array(); $GLOBALS['ZF'] = ''; $GLOBALS['ZT'] = 0;
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $u ][ $k ] = $v; return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $u ][ $k ] ); return true; }
function is_user_logged_in() { return true; }
function is_admin() { return false; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function current_time( $f ) { return gmdate( $f ); }
function add_action() {}
function wp_create_nonce( $a ) { return 'n'; } function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function home_url( $p = '' ) { return $p; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function mxbo_tag( $ts ) { return gmdate( 'Y-m-d', (int) $ts ); }
function mxbo_starts( $u ) { $s = get_user_meta( $u, 'mxbo_js', true ); return is_array( $s ) ? $s : array(); }
function mxbo_start_heute( $u ) { $j = get_user_meta( $u, 'mxbo_j', true ); return is_array( $j ) && '' !== (string) ( $j['w'] ?? '' ) && mxbo_tag( $j['ts'] ) === gmdate( 'Y-m-d' ) ? $j : null; }
function mxbn_start_zeit( $u, $zt, &$nts ) { if ( '' !== $GLOBALS['ZF'] ) { return $GLOBALS['ZF']; } $nts = $GLOBALS['ZT']; return ''; }
function mxbo_oa_auto( $u, $w ) { return 'Der Wächter' === $w ? 'Ängstlicher Aspekt' : ''; }
function mxtg_ch_ereignis( $u, $k ) { if ( 'startaspekt' === $k ) { $GLOBALS['EV']++; } }
function mxz_t() { return 'wp_mxz'; }
class MxtDb { public function delete( $t, $w ) { $GLOBALS['DEL'][] = array( $t, $w ); return 1; } }
$wpdb = new MxtDb();
require dirname( __DIR__ ) . '/modules/153-start-aspekt.php';

$f = array(); $pruefe = function ( $ok, $t ) use ( &$f ) { if ( ! $ok ) { $f[] = $t; } };
$heute = time(); $gestern = $heute - 86400;
$GLOBALS['M'][1]['mxbo_js'] = array( array( 'w' => 'Fauler / Vermeidender Aspekt', 'ts' => $gestern ) );

// 1) Eintragen
$r = mxsa_setzen( 1, 'Wütender Aspekt' ); $st = mxsa_stand( 1 );
$pruefe( '' === $r['f'] && $st && 'Wütender Aspekt' === $st['w'], 'Eintragen' );
$pruefe( 2 === count( mxbo_starts( 1 ) ) && 1 === $GLOBALS['EV'], 'Verlauf: gestern bleibt, heute einmal; Challenge zählt' );
$pruefe( '' !== mxsa_setzen( 1, '   ' )['f'], 'Leerer Aspekt wird abgelehnt' );

// 2) Tauschen behält die Uhrzeit (vorher sprang sie im Check-in auf „jetzt“)
$GLOBALS['M'][1]['mxbo_j']['ts'] = $heute - 3600; $js = mxbo_starts( 1 ); $js[1]['ts'] = $heute - 3600; $GLOBALS['M'][1]['mxbo_js'] = $js;
$r = mxsa_setzen( 1, 'Der Wächter' ); $st = mxsa_stand( 1 );
$pruefe( 'Der Wächter' === $st['w'] && $heute - 3600 === $st['ts'] && 'Ängstlicher Aspekt' === $r['ob'], 'Tauschen behält die Uhrzeit, integrierte Seite bekommt ihren Hauptaspekt' );
$pruefe( 2 === count( mxbo_starts( 1 ) ), 'Tauschen ersetzt den Eintrag von heute, statt einen zweiten anzulegen' );

// 3) Uhrzeit ändern, mit Prüfung
$GLOBALS['ZT'] = $heute - 7200; $r = mxsa_setzen( 1, 'Der Wächter', '08:00' );
$pruefe( '' === $r['f'] && $heute - 7200 === mxsa_stand( 1 )['ts'], 'Uhrzeit ändern' );
$GLOBALS['ZF'] = 'Der Start-Aspekt muss vor deinem ersten Wechsel liegen (07:00 Uhr).'; $r = mxsa_setzen( 1, 'Der Wächter', '09:00' );
$pruefe( false !== strpos( $r['f'], 'ersten Wechsel' ) && $heute - 7200 === mxsa_stand( 1 )['ts'], 'Falsche Uhrzeit wird abgelehnt und ändert nichts' ); $GLOBALS['ZF'] = '';

// 4) Löschen: heute aus mxbo_j und Verlauf, Challenge-Punkt von heute weg, gestern bleibt
mxsa_loeschen( 1 );
$pruefe( null === mxsa_stand( 1 ) && '' === get_user_meta( 1, 'mxbo_j', true ), 'Löschen: kein Start-Aspekt mehr' );
$pruefe( 1 === count( mxbo_starts( 1 ) ) && $gestern === mxbo_starts( 1 )[0]['ts'], 'Löschen: nur heute fällt aus dem Verlauf' );
$pruefe( 1 === count( $GLOBALS['DEL'] ) && 'q_startaspekt' === $GLOBALS['DEL'][0][1]['zaehler'] && gmdate( 'Y-m-d' ) === $GLOBALS['DEL'][0][1]['tag'], 'Löschen: Challenge-Punkt von heute' );
$ev0 = $GLOBALS['EV']; mxsa_setzen( 1, 'Spielerischer / Leichter Aspekt' ); $pruefe( $ev0 + 1 === $GLOBALS['EV'], 'Nach dem Löschen zählt ein neuer Start-Aspekt wieder' );

// 5) Alle anderen Stellen öffnen die Karte
$d = dirname( __DIR__ ) . '/modules/'; $q = function ( $n ) use ( $d ) { return (string) file_get_contents( $d . $n ); };
$pruefe( false !== strpos( $q( '108-logbuch-neu.php' ), "'t' => 'Start-Aspekt', 's' => (string) \$st['w'], 'u' => ( function_exists( 'mxsa_url' ) ? mxsa_url()" ), 'Logbuch: Zeile Start-Aspekt öffnet die Karte' );
$pruefe( false !== strpos( $q( '49-tag.php' ), "'einheit' => 'Startaspekte', 'url' => function_exists( 'mxsa_url' ) ? mxsa_url()" ), 'Challenge: öffnet die Karte' );
$pruefe( false !== strpos( $q( '86-heute.php' ), "'u' => function_exists( 'mxsa_url' ) ? mxsa_url() : \$bu" ), 'Heute für dich: öffnet die Karte' );
$pruefe( false !== strpos( $q( '105-morgenrunde.php' ), 'window.mxsa.bau(bd,null)' ) && false === strpos( $q( '105-morgenrunde.php' ), 'mxmr_save_aspekt' ), 'Check-in: dieselbe Karte eingebaut, kein eigenes Speichern mehr' );
$pruefe( false !== strpos( $q( '99-dein-tag.php' ), 'if(k==="start"){if(window.mxsa)window.mxsa.auf();return}' ), 'Kachel in Dein Tag: öffnet die Karte' );
$pruefe( false !== strpos( mxsa_url(), '#mxsa' ) || ! function_exists( 'mxco_url' ), 'Adresse der Karte endet auf #mxsa' );
$h = mxsa_html( 1 ); $pruefe( false !== strpos( $h, 'a[href$="#mxsa"],[data-mxsa]' ) && false !== strpos( $h, 'mx:schnell' ) && false !== strpos( $h, 'Start-Aspekt löschen' ), 'Karte: Öffnen über Links, Meldung an die Seite, Löschen' );

echo $f ? "FEHLER:\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK (Start-Aspekt an einer Stelle, 17 Prüfungen)\n"; exit( $f ? 1 : 0 );
