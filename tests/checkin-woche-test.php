<?php
/** Feste Prüfung: „Dein Tag“ darf nicht abstürzen, wenn jemand das 52-Wochen-Programm noch nicht gestartet hat (z. B. direkt nach „Schnell einrichten“). Aufruf: php tests/checkin-woche-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); define( 'ABSPATH', '/test/' ); $GLOBALS['W'] = (object) array();
function add_action() {} function add_filter() {} function get_user_meta( $u, $k, $s = false ) { return ''; } function current_time( $f ) { return '2026-11-18'; }
function mxln_woche( $uid ) { return $GLOBALS['W']; } // ohne gestartetes Programm kommt ein leeres Objekt zurück
require dirname( __DIR__ ) . '/modules/111-checkin.php';
$f = array();
try { $c = mxci_wo_cfg( 1 ); if ( ! is_object( $c ) || (array) $c ) { $f[] = 'Ohne Programm muss die Woche leer sein'; } } catch ( Throwable $e ) { $f[] = 'Absturz ohne gestartetes Programm: ' . $e->getMessage(); }
$GLOBALS['W'] = array( 'w' => 4, 't' => 'Gedanken beobachten', 'tx' => '', 'ge' => 0, 'ok' => 0, 'sh' => 0 );
try { $c = mxci_wo_cfg( 1 ); if ( ! is_array( $c ) || 4 !== $c['w'] || ! isset( $c['m'], $c['t'] ) ) { $f[] = 'Mit Programm muss die aktuelle Woche kommen'; } } catch ( Throwable $e ) { $f[] = 'Absturz mit Programm: ' . $e->getMessage(); }
echo $f ? "FEHLER:\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK (Check-in ohne gestartetes 52-Wochen-Programm)\n"; exit( $f ? 1 : 0 );
