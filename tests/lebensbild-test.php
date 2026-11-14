<?php
/**
 * Feste Prüfung fürs Lebensbild (Deep Dive und Traumdeutung greifen ineinander). Aufruf: php tests/lebensbild-test.php
 * Prüft ohne WordPress, ob alles verdrahtet ist (Textprüfungen) und ob Schalter und Quellen sauber zusammenpassen.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$d = dirname( __DIR__ ) . '/'; $f = array(); $z = 0;
function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
$lb = file_get_contents( $d . 'modules/113-lebensbild.php' ); $td = file_get_contents( $d . 'modules/43c-traumdeutung.php' ); $dk = file_get_contents( $d . 'modules/98-durchlauf.php' );
$es = file_get_contents( $d . 'modules/87-einstellungen.php' ); $po = file_get_contents( $d . 'modules/78-portal.php' ); $mo = file_get_contents( $d . 'modules.php' );
p( false !== strpos( $lb, "function mxlb_kontext(" ), 'mxlb_kontext fehlt' );
p( false !== strpos( $td, "mxlb_kontext( \$uid, 'traumdeutung' )" ), 'Traumdeutung nutzt das Lebensbild nicht' );
p( false !== strpos( $dk, "mxlb_kontext( \$uid, 'durchlauf' )" ), 'Deep Dive nutzt das Lebensbild nicht' );
p( false !== strpos( $es, "mxlb_einst_html( \$uid )" ), 'Einstellungen: Kachel Lebensbild fehlt' );
p( false !== strpos( $mo, "113-lebensbild.php" ), 'Modul nicht in modules.php eingetragen' );
p( false !== strpos( $td, "mxp_hat_zugang( 'traumdeutung' )" ), 'Traumdeutung ist nicht für Käufer geöffnet' );
p( false !== strpos( $po, "'traumdeutung' => array( 'Traumdeutung'" ), 'Bereich Traumdeutung fehlt im Portal' );
p( false !== strpos( $po, "'durchlauf', 'traumdeutung', 'astral'" ), 'Traumdeutung zählt nicht zur Gesprächszeit' );
p( false !== strpos( $lb, "admin_post_mxlb_save" ) && false !== strpos( $lb, "check_admin_referer( 'mxlb_save' )" ), 'Speichern der Einstellung fehlt oder ohne Nonce' );
// Logik mit kleinen Stubs
define( 'ABSPATH', '/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['M'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; }
function add_action() {} function wp_date( $f, $t = null ) { return date( $f, $t ?: time() ); }
require $d . 'modules/113-lebensbild.php';
p( mxlb_ein( 1, 'traumdeutung', 'logbuch' ), 'Standard sollte an sein' );
p( ! mxlb_ein( 1, 'traumdeutung', 'nachtjournal' ), 'Traumdeutung darf das Nachtjournal nicht doppelt bekommen' );
p( ! mxlb_ein( 1, 'durchlauf', 'beobachter' ) && ! mxlb_ein( 1, 'durchlauf', 'durchlauf' ), 'Deep Dive nutzt Beobachter und eigene Gespräche schon selbst' );
$GLOBALS['M']['mxlb'] = array( 'traumdeutung' => array( 'logbuch' => 0 ) );
p( ! mxlb_ein( 1, 'traumdeutung', 'logbuch' ), 'Ausgeschaltete Quelle wird trotzdem gelesen' );
p( mxlb_ein( 1, 'traumdeutung', 'ruhepol' ), 'Andere Quellen müssen an bleiben' );
p( '' === mxlb_kontext( 1, 'gibtesnicht' ), 'Unbekannter Bereich liefert Text' );
$GLOBALS['M']['mxbo_gs'] = array( array( 't' => 'Ich bin nicht genug', 'th' => 'Eigener Wert' ) );
$GLOBALS['M']['mxlb'] = array(); $k = mxlb_kontext( 1, 'traumdeutung' );
p( false !== strpos( $k, 'Ich bin nicht genug' ) && false !== strpos( $k, 'LEBENSBILD' ), 'Glaubenssatz fehlt im Lebensbild' );
$GLOBALS['M']['mxlb'] = array( 'traumdeutung' => array( 'beobachter' => 0, 'logbuch' => 0, 'durchlauf' => 0, 'ruhepol' => 0 ) );
p( '' === mxlb_kontext( 1, 'traumdeutung' ), 'Alles aus: es darf nichts mitgeschickt werden' );
if ( $f ) { echo count( $f ) . " von $z Prüfungen fehlgeschlagen:\n - " . implode( "\n - ", $f ) . "\n"; exit( 1 ); }
echo "ALLES OK ($z Prüfungen)\n";
