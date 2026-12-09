<?php
/** Prüfung: fertiger kompletter Deep Dive wird abgelegt, Seite startet frisch. Aufruf: php tests/komplett-ablegen-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
foreach ( array( 'add_action', 'add_filter', 'add_shortcode' ) as $f ) { if ( ! function_exists( $f ) ) { eval( "function $f() {}" ); } }
if ( ! function_exists( 'date_i18n' ) ) { function date_i18n( $f, $t ) { return gmdate( $f, $t ); } }
if ( ! function_exists( 'mxdk_laden' ) ) { function mxdk_laden( $u ) { $a = get_user_meta( $u, 'mxdl_chats', true ); return is_array( $a ) ? $a : array(); } }
$src = file_get_contents( __DIR__ . '/../modules/126-alma-buehne.php' );
// nur die mxdkk_-Funktionen laden (die Datei hängt sonst an vielen anderen Modulen)
preg_match( '/function mxdkk_einstiege.*?(?=\nfunction mxdkk_testdaten)/s', $src, $m1 );
preg_match( '/function mxdkk_stand.*?(?=\nadd_action\( \'wp_ajax_mxdkk\')/s', $src, $m2 );
preg_match( '/\/\/ Abgelegte Durchläufe.*?(?=\n\/\/ Nur für Admins \(seit 1\.699\.0\))/s', $src, $m3 );
eval( $m1[0] . "\n" . $m2[0] );
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
$u = 7; $ei = array_keys( mxdkk_einstiege() )[0]; $ord = mxdkk_einstiege()[ $ei ][2];
$t0 = time() - 1000;
update_user_meta( $u, 'mxdk_komplett', array( 'einstieg' => $ei, 'start' => $t0, 'hand' => array( 4, 5 ), 'abschluss' => array( 'text' => "## Rückblick\nEin Satz.\n## Dein Beobachter-Satz\nIch beobachte.", 'ts' => time() ) ) );
$all = array(); $i = 0; foreach ( array( 1, 2, 3 ) as $t ) { $i++; $all[ 'a' . $i ] = array( 'id' => 'a' . $i, 'teil' => $t, 'fertig' => true, 'ts' => $t0 + $i, 'upd' => $t0 + $i, 'daten' => array( 'staerke_vor' => '8', 'staerke_nach' => '3' ) ); }
update_user_meta( $u, 'mxdl_chats', $all );
pruefe( true === mxdkk_fertig( $u ), 'Alle 5 Stationen erledigt = fertig' );
$e = mxdkk_ablegen( $u );
pruefe( is_array( $e ) && 8 === (int) $e['vor'] && 3 === (int) $e['nach'] && 3 === $e['n'], 'Eintrag mit Belastung und Zahl der Gespräche' );
pruefe( false !== strpos( $e['abs'], 'Beobachter-Satz' ), 'Abschluss ist im Eintrag' );
$st = mxdkk_stand( $u );
pruefe( '' === $st['einstieg'] && ! (array) $st['done'] && ! $st['fertig'] && null === $st['abs'], 'Seite startet frisch: kein Einstieg, keine Häkchen, kein Abschluss' );
pruefe( 1 === count( mxdkk_archiv( $u ) ), 'Ein Eintrag im Archiv' );
$h = mxdkk_archiv_html( $u );
pruefe( false !== strpos( $h, 'Kompletter Deep Dive vom' ) && false !== strpos( $h, 'Ich beobachte.' ) && false !== strpos( $h, 'Belastung: 8 → 3' ), 'Archiv-Ansicht zeigt Datum, Abschluss, Belastung' );
pruefe( null === mxdkk_ablegen( $u ), 'Ohne Einstieg wird nichts abgelegt' );
// Unfertiger Durchlauf bleibt
update_user_meta( $u, 'mxdk_komplett', array( 'einstieg' => $ei, 'start' => time() - 10, 'hand' => array() ) );
pruefe( false === mxdkk_fertig( $u ), 'Unfertig bleibt unfertig' );
$q = $src;
pruefe( false !== strpos( $q, "'beenden' === \$do" ) && false !== strpos( $q, 'mxdkk_ablegen( $uid ); } // alter, fertiger Durchlauf' ), 'Beenden und Ablegen beim Öffnen vorhanden' );
pruefe( false === strpos( $q, 'Neuen Durchlauf beginnen</button>' ), 'Link Neuen Durchlauf beginnen entfernt' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "OK ($zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
