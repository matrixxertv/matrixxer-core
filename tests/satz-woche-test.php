<?php
/** Feste Prüfung: Satz der Woche (Meine Entwicklung). Aufruf: php tests/satz-woche-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_TAG'] = '2026-11-14';
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['MXT_META'][ $u ][ $k ] ); return true; }
function get_current_user_id() { return 1; }
function current_time( $f ) { return 'Y-m-d' === $f ? $GLOBALS['MXT_TAG'] : strtotime( $GLOBALS['MXT_TAG'] . ' 12:00:00 UTC' ); }
function add_action() {} function add_filter() {}
require dirname( __DIR__ ) . '/modules/92-entwicklung.php';
$ok = 0; $bad = 0; function pruef( $b, $t ) { global $ok, $bad; if ( $b ) { $ok++; } else { $bad++; echo "FEHLER: $t\n"; } }
mxen_add( 'tragsatz', "Ich bin sicher.\nIch darf ich selbst sein.\nIch bin genug.", 'selbst', 'test' );
$t1 = mxen_satz_heute(); $GLOBALS['MXT_TAG'] = '2026-11-15'; $t2 = mxen_satz_heute();
pruef( $t1 !== $t2, 'ohne Woche wechselt der Satz täglich' );
$GLOBALS['MXT_TAG'] = '2026-11-14'; mxen_wsatz_setzen( 'Ich bin genug.' );
$alle = array(); foreach ( range( 14, 20 ) as $d ) { $GLOBALS['MXT_TAG'] = '2026-11-' . $d; $alle[ mxen_satz_heute() ] = 1; }
pruef( array_keys( $alle ) === array( 'Ich bin genug.' ), 'der Satz bleibt 7 Tage' );
$GLOBALS['MXT_TAG'] = '2026-11-14'; pruef( 7 === mxen_wsatz()['rest'], '7 Tage am ersten Tag' ); $GLOBALS['MXT_TAG'] = '2026-11-20'; pruef( 1 === mxen_wsatz()['rest'], '1 Tag am letzten Tag' );
$GLOBALS['MXT_TAG'] = '2026-11-21'; $w = mxen_wsatz(); pruef( $w && ! $w['aktiv'] && null === mxen_wsatz( true ), 'danach ist die Woche um' );
pruef( 'Ich bin genug.' !== mxen_satz_heute() || count( mxen_zeilen( 'tragsatz' ) ) > 0, 'danach geht es normal weiter' );
pruef( ! mxen_wsatz_setzen( '   ' ), 'leerer Satz wird nicht gespeichert' );
mxen_wsatz_setzen( str_repeat( 'a', 800 ) ); pruef( 600 === mb_strlen( mxen_wsatz()['t'] ), 'Satz auf 600 Zeichen gekürzt' );
$GLOBALS['MXT_TAG'] = '2026-11-22'; pruef( 0 === mxen_satz_n() && ! mxen_satz_ok_heute(), 'neuer Tag: Zähler bei 0' );
for ( $i = 1; $i <= 9; $i++ ) { mxen_satz_plus(); } pruef( 9 === mxen_satz_n() && ! mxen_satz_ok_heute(), 'nach 9x noch nicht abgehakt' );
mxen_satz_plus(); pruef( 10 === mxen_satz_n() && mxen_satz_ok_heute(), 'beim 10. Mal abgehakt' ); mxen_satz_plus(); pruef( 10 === mxen_satz_n(), 'Zähler bleibt bei 10' );
$GLOBALS['MXT_TAG'] = '2026-11-23'; pruef( 0 === mxen_satz_n() && ! mxen_satz_ok_heute(), 'am nächsten Tag wieder bei 0' );
echo $bad ? "$bad FEHLER\n" : "ALLES OK (Satz der Woche, $ok Prüfungen)\n";
