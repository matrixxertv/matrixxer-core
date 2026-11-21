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
$GLOBALS['MXT_WANDEL'] = true; function mxtf_ok() { return $GLOBALS['MXT_WANDEL']; } // mit oder ohne Wandel (Mentor Portal)
require dirname( __DIR__ ) . '/modules/92-entwicklung.php';
$ok = 0; $bad = 0; function pruef( $b, $t ) { global $ok, $bad; if ( $b ) { $ok++; } else { $bad++; echo "FEHLER: $t\n"; } }
mxen_add( 'tragsatz', "Ich bin sicher.\nIch darf ich selbst sein.\nIch bin genug.", 'selbst', 'test' );
$t1 = mxen_satz_heute(); $GLOBALS['MXT_TAG'] = '2026-11-15'; $t2 = mxen_satz_heute();
pruef( $t1 !== $t2, 'ohne Woche wechselt der Satz täglich' );
$GLOBALS['MXT_TAG'] = '2026-11-14'; mxen_wsatz_setzen( 'Ich bin genug.' );
$alle = array(); foreach ( range( 14, 20 ) as $d ) { $GLOBALS['MXT_TAG'] = '2026-11-' . $d; $alle[ mxen_satz_eigen() ] = 1; }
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
// Dauer wählbar (1, 3, 7, 14 Tage), gemerkt je Person; „Satz der Woche“ heißt er nur bei 7 Tagen
pruef( 7 === mxen_wsatz_tage() && 3 === mxen_wsatz_tage_merken( 3 ) && 3 === mxen_wsatz_tage() && 3 === mxen_wsatz_tage_merken( 5 ), 'Dauer: Standard 7, nur 1/3/7/14 werden gemerkt' );
$GLOBALS['MXT_TAG'] = '2026-12-01'; mxen_wsatz_setzen( 'Ich darf vertrauen.', 3 ); pruef( 3 === mxen_wsatz()['rest'] && ! mxen_wsatz_woche(), '3 Tage: Rest 3, kein Satz der Woche' );
$GLOBALS['MXT_TAG'] = '2026-12-03'; pruef( 'Ich darf vertrauen.' === mxen_satz_eigen() && 1 === mxen_wsatz()['rest'], '3 Tage: am dritten Tag noch da' );
$GLOBALS['MXT_WANDEL'] = false; $GLOBALS['MXT_TAG'] = '2026-12-04'; pruef( '' === mxen_satz_eigen() && '' === mxen_satz_heute(), 'ohne Wandel: nach Ablauf steht kein Satz mehr da (kein täglicher Wechsel)' );
$GLOBALS['MXT_WANDEL'] = true; pruef( '' !== mxen_satz_heute(), 'mit Wandel: im Mentor Portal wechselt der Satz wieder täglich' );
// Seit 1.525.0: BaseCamp und Mentor Portal getrennt
pruef( '' === mxen_satz_eigen(), 'BaseCamp zeigt ohne eigenen Satz keinen, auch nicht mit Wandel (nichts aus Meine Entwicklung)' );
mxen_wsatz_setzen( 'Nur im Mentor Portal.', 7, true ); pruef( 'Nur im Mentor Portal.' === mxen_satz_heute() && '' === mxen_satz_eigen() && null === mxen_wsatz( true ) && 7 === mxen_wsatz( true, true )['rest'], 'Satz der Woche aus dem Mentor Portal erscheint nicht im BaseCamp' );
mxen_wsatz_setzen( 'Nur im BaseCamp.', 3 ); pruef( 'Nur im BaseCamp.' === mxen_satz_eigen() && 'Nur im Mentor Portal.' === mxen_satz_heute(), 'eigener Satz im BaseCamp ändert den im Mentor Portal nicht' );
delete_user_meta( get_current_user_id(), 'mxen_wsatz' ); pruef( '' === mxen_satz_eigen() && 'Nur im Mentor Portal.' === mxen_satz_heute(), 'Löschen im BaseCamp: dort ist er weg, im Mentor Portal bleibt der dortige' );
delete_user_meta( get_current_user_id(), 'mxen_wsatz_mp' );
foreach ( array( '86-heute', '99-dein-tag', '109-jetzt-abend', '108-logbuch-neu', '87-einstellungen', '106-beobachter-neu' ) as $md ) { $q = (string) file_get_contents( dirname( __DIR__ ) . '/modules/' . $md . '.php' ); pruef( false === strpos( $q, 'mxen_satz_heute' ) && false === strpos( $q, "mxen_zeilen( 'tragsatz' )" ) && false === strpos( $q, "mxen_add( 'tragsatz'" ), $md . ': BaseCamp liest und schreibt nichts in Meine Entwicklung' ); }
mxen_wsatz_setzen( 'Ich bin genug.', 1 ); pruef( 1 === mxen_wsatz()['rest'], '1 Tag: Rest 1' ); $GLOBALS['MXT_TAG'] = '2026-12-05'; pruef( null === mxen_wsatz( true ), '1 Tag: am nächsten Tag vorbei' );
mxen_wsatz_setzen( 'Ich bin genug.' ); pruef( mxen_wsatz_woche(), '7 Tage: heißt Satz der Woche' );
// Seit 1.524.0: wie oft am Tag, als Auswahl
$zu = get_current_user_id(); unset( $GLOBALS['MXT_META'][ $zu ]['mxen_satz_ziel'] );
pruef( array( 3, 5, 10, 15, 20, 30, 50 ) === array_keys( mxen_satz_ziel_wahl() ) && '10 Mal am Tag' === mxen_satz_ziel_wahl()[10] && 10 === mxen_satz_ziel(), 'Wie oft am Tag: sieben Stufen, 10 ist Standard' );
pruef( 20 === mxen_satz_ziel_merken( 20 ) && 20 === mxen_satz_ziel() && 20 === mxen_satz_ziel_merken( 0 ) && 20 === mxen_satz_ziel_merken( 500 ), 'Wie oft am Tag: merken, unsinnige Werte ändern nichts' );
mxen_satz_ziel_merken( 12 ); pruef( array( 3, 5, 10, 12, 15, 20, 30, 50 ) === array_keys( mxen_satz_ziel_wahl() ), 'ein eigener Wert aus „Zähler einstellen“ bleibt in der Auswahl erhalten' );
echo $bad ? "$bad FEHLER\n" : "ALLES OK (Satz der Woche, $ok Prüfungen)\n";
