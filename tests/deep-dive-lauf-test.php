<?php
/**
 * Prüfung der zehn Korrekturen aus 1.980.1 (Deep Dive mit Alma): Ablage statt Löschen, Bereit-Erkennung, Wissen zwischen den Stationen,
 * freiwilliger Trigger, Wechsel des Einstiegs, Reihenfolge, Frühsignal im Profil. Aufruf: php tests/deep-dive-lauf-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$GLOBALS['OPT'] = array(); $GLOBALS['OPT_AUS'] = false;
function get_option( $k, $d = false ) { return $GLOBALS['OPT'][ $k ] ?? $d; }
function update_option( $k, $v ) { if ( ! $GLOBALS['OPT_AUS'] ) { $GLOBALS['OPT'][ $k ] = $v; } return true; }
function delete_option( $k ) { unset( $GLOBALS['OPT'][ $k ] ); return true; }
$b = (string) file_get_contents( __DIR__ . '/bootstrap.php' ); // Grundlage ohne ihre eigenen Options-Funktionen
$b = preg_replace( '/^.*function (get_option|update_option|delete_option)\(.*$/m', '', $b ); eval( '?>' . str_replace( '__DIR__', var_export( __DIR__, true ), $b ) );
foreach ( array( 'add_action', 'add_filter', 'add_shortcode', 'do_action' ) as $f ) { if ( ! function_exists( $f ) ) { eval( "function $f() {}" ); } }
$R = dirname( __DIR__ ); $fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
require $R . '/modules/98-durchlauf.php';
$src = (string) file_get_contents( $R . '/modules/126-alma-buehne.php' );
preg_match( '/function mxdkk_stationen.*?(?=\n\/\/ Nur für Admins \(seit 1\.699\.0\))/s', $src, $m1 ); preg_match( '/function mxdkk_stand.*?(?=\nadd_action\( \'wp_ajax_mxdkk\')/s', $src, $m2 ); eval( $m1[0] . "\n" . $m2[0] );
$u = 1; $t = time();
$chat = function ( $id, $teil, $ts, $daten = array(), $fertig = 1, $lauf = '' ) { return array( 'id' => $id, 'teil' => $teil, 'lauf' => $lauf, 'ts' => $ts, 'upd' => $ts, 'daten' => $daten, 'msgs' => array( array( 'r' => 'a', 't' => 'x' ) ), 'fertig' => $fertig, 'ph' => 'abschluss', 'ref' => array(), 'gs' => array() ); };

// Ablage: 200 Gespräche, keines geht verloren
$all = array(); for ( $i = 1; $i <= 200; $i++ ) { $id = sprintf( '%012x', $i ); $all[ $id ] = $chat( $id, 1, $t - 86400 * ( 300 - $i ), array( 'was' => 'Gespräch ' . $i ) ); }
mxdk_sichern( $u, $all );
pruefe( 40 === count( mxdk_laden( $u ) ) && 160 === count( mxdk_arch( $u ) ) && 200 === count( mxdk_laden_alle( $u ) ) && 200 === count( mxdk_liste( mxdk_laden( $u ) ) ), 'Ablage: 200 Gespräche bleiben, 40 liegen vorn, alle stehen im Protokoll' );
$x = mxdk_holen( $u, mxdk_laden( $u ), '000000000001' ); pruefe( 'Gespräch 1' === ( $x['000000000001']['daten']['was'] ?? '' ), 'Ablage: ältestes lässt sich öffnen' );
$x['000000000001']['upd'] = $t; mxdk_sichern( $u, $x );
pruefe( isset( mxdk_laden( $u )['000000000001'] ) && ! isset( mxdk_arch( $u )['000000000001'] ) && 200 === count( mxdk_liste( mxdk_laden( $u ) ) ) && 160 === count( $GLOBALS['OPT'] ), 'Ablage: weitergeführtes Gespräch liegt wieder vorn, nichts doppelt' );
$g = array_keys( mxdk_arch( $u ) )[0]; mxdk_arch_loeschen( $u, $g ); pruefe( 199 === count( mxdk_liste( mxdk_laden( $u ) ) ) && 159 === count( $GLOBALS['OPT'] ), 'Ablage: einzeln löschen' );
mxdk_arch_loeschen( $u ); pruefe( ! mxdk_arch( $u ) && ! $GLOBALS['OPT'], 'Ablage: alles löschen (Konto gelöscht)' );
$GLOBALS['OPT_AUS'] = true; mxdk_sichern( $u, $all ); pruefe( 200 === count( mxdk_laden( $u ) ), 'Ablage: klappt das Ablegen nicht, wird trotzdem nichts gelöscht' ); $GLOBALS['OPT_AUS'] = false;

// Bereit
pruefe( ! mxdk_sagt_bereit( 'Nein, ich bin noch nicht fertig', true, true ) && ! mxdk_sagt_bereit( 'Ja, aber da ist noch etwas', true, true ) && ! mxdk_sagt_bereit( '', true, true ) && ! mxdk_sagt_bereit( 'Ja', false, false ), 'Bereit: Nein und „noch“ zählen nie' );
pruefe( mxdk_sagt_bereit( 'Ja, bereit', false, true ) && mxdk_sagt_bereit( 'Fühlt sich rund an', true, true ) && ! mxdk_sagt_bereit( 'Ich lasse den Satz los', false, true ), 'Bereit: Zustimmung zählt' );

// Einstieg ohne Trigger
update_user_meta( $u, 'mxdk_komplett', array( 'einstieg' => 'kennen', 'start' => $t - 100, 'hand' => array() ) );
$dc = array(); foreach ( array( 2, 3, 5, 6 ) as $k ) { $dc[ 'a' . $k ] = $chat( 'a' . $k, $k, $t - 90 + $k ); } update_user_meta( $u, 'mxdl_chats', $dc );
$st = mxdkk_stand( $u ); pruefe( $st['fertig'] && mxdkk_fertig( $u ) && array( 1 ) === $st['opt'], 'Einstieg ohne Anlass: fertig ohne Trigger' );
unset( $dc['a6'] ); update_user_meta( $u, 'mxdl_chats', $dc ); pruefe( ! mxdkk_fertig( $u ), 'Es fehlt eine nötige Station: nicht fertig' );
update_user_meta( $u, 'mxdk_komplett', array( 'einstieg' => 'trigger', 'start' => $t - 100, 'hand' => array() ) ); $dc['a6'] = $chat( 'a6', 6, $t - 80 ); update_user_meta( $u, 'mxdl_chats', $dc ); pruefe( ! mxdkk_fertig( $u ), 'Einstieg Trigger: der Trigger gehört dazu' );

// Reihenfolge und Kennung
update_user_meta( $u, 'mxdk_komplett', array( 'einstieg' => 'muster', 'start' => $t - 100, 'hand' => array() ) ); update_user_meta( $u, 'mxdl_chats', array( 'a3' => $chat( 'a3', 3, $t - 90 ), 'alt' => $chat( 'alt', 2, $t - 900000 ) ) );
$kd = mxdkk_kd( $u ); pruefe( array( 3, 2, 5, 6, 1 ) === $kd['order'] && array( 1 ) === $kd['opt'] && array( 3 => 1 ) === (array) $kd['done'] && preg_match( '/^[a-f0-9]{12}$/', $kd['lauf'] ), 'Durchlauf: gewählte Reihenfolge, altes Gespräch zählt nicht' );

// Wissen zwischen den Stationen, in jeder Reihenfolge
$al = array( $chat( 'x3', 3, $t - 50, array( 'g_obersaetze' => 'Ich zähle nicht', 'g_offen' => '7' ), 1, $kd['lauf'] ), $chat( 'x6', 6, $t - 40, array( 'w_text' => 'Mich zeigen' ), 1, 'anders' ), $chat( 'xx', 5, $t - 999999, array( 'a1' => 'Uralt' ), 1, 'fremd' ) );
$v = mxdk_vorwissen( $al, $kd['lauf'], 2, $kd['start'] ); pruefe( false !== strpos( $v, 'Ich zähle nicht' ) && false !== strpos( $v, 'Mich zeigen' ) && false === strpos( $v, 'Uralt' ) && false === strpos( $v, ': 7' ), 'Vorwissen: aus jeder Station des Laufs, nichts Fremdes, keine Zahlen' );
pruefe( '' === mxdk_vorwissen( $al, 'nichts', 2 ) && '' === mxdk_vorwissen( $al, '', 2 ), 'Vorwissen: einzelne Station beginnt ohne' );
foreach ( array( 1, 2, 3, 5, 6 ) as $k ) { pruefe( isset( mxdk_teile()[ $k ] ) && '' !== mxdk_vorwissen( array( $chat( 'y', 1 === $k ? 2 : 1, $t, array( 'aspekt' => 'Trauriger Aspekt' ) ) ), 'l', $k, $t - 5 ), 'Vorwissen für Teil ' . $k ); }

$bo = (string) file_get_contents( $R . '/modules/106-beobachter-neu.php' ); $dd = (string) file_get_contents( $R . '/modules/98-durchlauf.php' );
foreach ( array( 'signal', 'rat', 'satz', 'wahl' ) as $k ) { pruefe( false !== strpos( $bo, "'$k' =>" ) && false !== strpos( $dd, "'$k' => \$g( 'p_$k' )" ), 'Profil bekommt ' . $k ); }
pruefe( false !== strpos( $src, '☰ Menü' ) && false !== strpos( $src, '.mxb-wrap.ddp.mob ' ), 'Handy: Menü-Knopf im Deep Dive' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen, Deep Dive Durchlauf)\n"; exit( $fehler ? 1 : 0 );
