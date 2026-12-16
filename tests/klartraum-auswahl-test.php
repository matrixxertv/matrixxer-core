<?php
/**
 * Prüfung für die Auswahl der Reality Checks (vorher Kernpfad) und den Wochenrückblick unter Erkenntnisse.
 * Klarheits-Nachtspur, Muster-Motor) und den umgebauten Lehrplan. Läuft ohne WordPress.
 *   php tests/klartraum-auswahl-test.php [Ordner für die HTML-Vorschau]
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$ziel = rtrim( (string) ( $argv[1] ?? sys_get_temp_dir() ), '/' ); $argv = array( 'x', $ziel, 'a' );
class WP_DB { public $prefix = 'wp_'; public $rows = array(); function prepare( $q ) { return $q; } function get_results( $q ) { return $this->rows; } }
$GLOBALS['wpdb'] = new WP_DB();
ob_start(); require __DIR__ . '/klartraum-heute-seite.php'; ob_end_clean();
function check_admin_referer() { return true; }
if ( ! function_exists( 'check_ajax_referer' ) ) { function check_ajax_referer() { return true; } }
if ( ! function_exists( 'wp_send_json' ) ) { function wp_send_json( $d ) { $GLOBALS['JSON'] = $d; throw new Exception( 'json' ); } }
if ( ! function_exists( 'wp_create_nonce' ) ) { function wp_create_nonce() { return 'n0'; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $p = '' ) { return 'https://matrixxer.com/wp-admin/' . $p; } }
function mxtr_t( $n ) { return 'seq'; } function mxtr_tag_label( $s ) { return ''; }
$GLOBALS['KI'] = null;
@unlink( "/tmp/kup/Gehirnkicker_LuziderTraum_SSL.mp3" );
function mxw_claude( $s, $m, $max = 1400, $tag = '' ) { return $GLOBALS['KI']; }
function wp_upload_dir() { return array( 'basedir' => '/tmp/kup', 'baseurl' => 'https://matrixxer.com/wp-content/uploads' ); } function set_url_scheme( $u ) { return $u; } function media_handle_upload() { return 0; } function esc_url_raw( $s ) { return (string) $s; } function mxnl_zeichen() { return array( array( 'n' => 'Treppe', 'b' => '' ), array( 'n' => 'Wasser', 'b' => '' ) ); }
function delete_option( $k ) { unset( $GLOBALS['O'][ $k ] ); return true; }
function apply_filters( $n, $v = null ) { $a = func_get_args(); array_shift( $a ); foreach ( $GLOBALS['HOOK'][ $n ] ?? array() as $cb ) { $a[0] = call_user_func_array( $cb, $a ); } return $a[0]; }
require dirname( __DIR__ ) . '/modules/77c-klartraum-plus.php';

require dirname( __DIR__ ) . '/modules/77d-klartraum-kapitel.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
function wp_send_json_success( $d = null ) { $GLOBALS['JSON'] = array( 'success' => true, 'data' => $d ); throw new Exception( 'json' ); }
function wp_send_json_error( $d = null ) { $GLOBALS['JSON'] = array( 'success' => false, 'data' => $d ); throw new Exception( 'json' ); }
function ruf( $post ) { $_POST = $post + array( '_ajax_nonce' => 'n' ); $GLOBALS['JSON'] = null; try { call_user_func( $GLOBALS['HOOK']['wp_ajax_mxkt_kap'][0] ); } catch ( Exception $e ) { } return $GLOBALS['JSON']; }


$items = mxkt_items(); $checks = array_keys( array_filter( $items, function ( $x ) { return 'checks' === $x['modul'] && 'training' === $x['typ'] && empty( $x['eigen'] ) && 'check' === $x['art'] && 'c0b' !== $x['id']; } ) );
pruefe( 20 === count( $checks ), '20 Reality Checks im Plan (' . count( $checks ) . ')' );
$reset = function () { $GLOBALS['UM'] = array(); update_user_meta( get_current_user_id(), 'mxkl_prog', array() ); };
// Alle testen: je 2 Tage
$reset(); list( $t, $m ) = mxkt_kern_lesen( 'Okay. [[KERN: ALLE]]', 'c0' ); $p = mxkt_prog();
pruefe( 'Okay.' === $t && false !== strpos( $m, '20 Übungen' ) && false !== strpos( $m, 'je 2 Tage' ), 'Alle: 20 Übungen, je 2 Tage' );
$ok = true; foreach ( $checks as $id ) { $ok = $ok && 2 === mxkt_tage_soll( mxkt_items()[ $id ] ); } pruefe( $ok, 'Alle: jeder Check 2 Testtage' );
// Weniger: je 3 Tage
$reset(); list( $t, $m ) = mxkt_kern_lesen( 'Gut. [[KERN: Finger durch die Handfläche | Spiegel | Lichtschalter]]', 'c0' );
pruefe( false !== strpos( $m, '3 Übungen' ) && false !== strpos( $m, 'je 3 Tage' ), 'Drei gewählt: je 3 Tage' );
pruefe( 3 === mxkt_tage_soll( mxkt_items()['c1'] ) && 2 === mxkt_tage_soll( mxkt_items()['c2'] ), 'Gewählter Check 3 Tage, nicht gewählter unverändert' );
pruefe( mxkt_wahlfrei( mxkt_items()['c2'] ) && ! mxkt_wahlfrei( mxkt_items()['c1'] ), 'Nicht gewählte Checks sind freiwillig, gewählte nicht' );
// Eigener Wunsch
$reset(); mxkt_kern_lesen( '[[KERN: Spiegel | Lichtschalter | TAGE=5]]', 'c0' ); pruefe( 5 === mxkt_tage_soll( mxkt_items()['c7'] ), 'Wunsch 5 Tage' );
$reset(); mxkt_kern_lesen( '[[KERN: ALLE | TAGE=1]]', 'c0' ); pruefe( 1 === mxkt_tage_soll( mxkt_items()['c3'] ), 'Wunsch 1 Tag bei allen' );
// Nichts erkannt
$reset(); list( $t, $m ) = mxkt_kern_lesen( 'Hm. [[KERN: Gibt es nicht]]', 'c0' ); pruefe( '' === $m && empty( mxkt_prog()['kern'] ), 'Unbekannter Titel setzt nichts' );
// Kernpfad-Seite und Wochenrückblick im Kurs weg
$src = file_get_contents( dirname( __DIR__ ) . '/modules/77-klartraum.php' );
pruefe( false === strpos( $src, "'Kernpfad', mxkt_kern" ) && false === strpos( $src, "'🗓', 'Wochenrückblick'" ), 'Kernpfad-Zeile und Wochenrückblick-Zeile sind aus dem Kurs entfernt' );
$sys = mxkt_system_roh( 'c0' ); pruefe( false !== strpos( $sys, 'AUSWAHL' ) && false !== strpos( $sys, 'je 2 Testtage' ) && false === strpos( $sys, 'KERNPFAD' ), 'Luna-Anweisung: Person wählt, 2 bzw. 3 Testtage' );
pruefe( false !== strpos( $sys, 'Finger durch die Handfläche' ) && false !== strpos( $sys, 'Gegen die Wand drücken' ), 'Luna kennt alle 20 Checks mit Titel' );
pruefe( false !== strpos( mxkt_notizen_html(), 'Wochenrückblick mit' ), 'Wochenrückblick steht unter Erkenntnisse' );
// Abschlusskarte der Stunde 1.1: lesbar, ohne Knöpfe Nächste Stunde / Zur Übersicht, mit den 3 Übungen
$ek = mxkt_ende_karte( mxkt_items()['l1_1'], 'l1_1' );
pruefe( false !== strpos( $ek, 'Stilles Aufwachen' ) && false !== strpos( $ek, 'Abendrückblick rückwärts' ) && false !== strpos( $ek, 'Tägliche Achtsamkeit' ), 'Abschlusskarte 1.1 nennt alle 3 Übungen' );
pruefe( false !== strpos( $ek, 'Wann: gleich nach dem Aufwachen' ) && false !== strpos( $ek, 'Wann: abends' ) && false !== strpos( $ek, 'Dauer: 3 Tage' ) && false !== strpos( $ek, 'Dauer: 7 Tage' ), 'Abschlusskarte erklärt Wann und Dauer' );
pruefe( false === strpos( $ek, 'Nächste Stunde ansehen' ) && false === strpos( $ek, 'Zur Übersicht' ) && false !== strpos( $ek, 'Zu meinen Übungen' ), 'Knöpfe Nächste Stunde und Zur Übersicht sind weg, Link zu den Übungen da' );
pruefe( false !== strpos( $ek, '-webkit-text-fill-color:#241a4a!important' ), 'Abschlusskarte hat feste, lesbare Farben' );
file_put_contents( $ziel . '/ende-karte.html', '<body style="background:#0b0820;padding:20px;max-width:700px">' . $ek );
// Rückblicke: Wochenrückblick nach 7 Tagen, Meilenstein-Gespräch nach Woche 4/8/12, Archiv unter Erkenntnisse, Klassen-Meilenstein ohne Durchfallen
$GLOBALS['M'] = array(); $heute0 = $GLOBALS['NOW'];
pruefe( 0 === mxkt_kurswochen() && array() === mxkt_rueck_faellig(), 'Ohne Kursbeginn nichts fällig' );
update_user_meta( 1, 'mxkl_prog', array( 'done' => array( 'l1_1' => array( 'ts' => $heute0 - 6 * 86400, 'score' => null, 'res' => 'x' ) ) ) );
pruefe( 0 === mxkt_kurswochen() && array() === mxkt_rueck_faellig(), 'Nach 6 Tagen noch kein Rückblick' );
update_user_meta( 1, 'mxkl_prog', array( 'done' => array( 'l1_1' => array( 'ts' => $heute0 - 7 * 86400, 'score' => null, 'res' => 'x' ) ) ) );
$f = mxkt_rueck_faellig(); pruefe( 1 === mxkt_kurswochen() && 1 === count( $f ) && 'woche' === $f[0][0], 'Nach 7 Tagen ist der Wochenrückblick fällig' );
pruefe( false !== strpos( mxkt_rueck_hinweis(), 'Dein Wochenrückblick ist da' ), 'Hinweis auf der Startseite' );
$id = mxkt_rueck_speichern( 'woche', 1, array( array( 'r' => 'a', 't' => 'Was lief gut?' ), array( 'r' => 'u', 't' => 'Die Achtsamkeit.' ) ) );
pruefe( '' !== $id && array() === mxkt_rueck_faellig(), 'Nach dem Rückblick nichts mehr fällig' );
mxkt_rueck_zusammen( $id ); pruefe( '' !== mxkt_rueck_liste()[0]['s'], 'Zusammenfassung wird gespeichert (auch ohne KI)' );
$hh = mxkt_rueck_html(); pruefe( false !== strpos( $hh, 'Wochenrückblick, Woche 1' ) && false !== strpos( $hh, 'Gespräch lesen' ), 'Archiv zeigt den Rückblick mit Gespräch' );
pruefe( false !== strpos( mxkt_notizen_html(), 'Meine Rückblicke' ), 'Erkenntnisse zeigen Meine Rückblicke' );
update_user_meta( 1, 'mxkl_prog', array( 'done' => array( 'l1_1' => array( 'ts' => $heute0 - 28 * 86400, 'score' => null, 'res' => 'x' ) ) ) );
$f = mxkt_rueck_faellig(); $ks = array_column( $f, 0 ); pruefe( in_array( 'woche', $ks, true ) && in_array( 'mw4', $ks, true ), 'Nach 4 Wochen: Wochenrückblick und Meilenstein 4' );
pruefe( false !== strpos( mxkt_system_roh( 'mw4' ), 'KEINE Prüfung' ) && false !== strpos( mxkt_system_roh( 'woche' ), 'drei Fragen' ), 'Luna kennt Meilenstein-Gespräch und Wochenrückblick' );
pruefe( 4 === mxkt_mw_nr( 'mw4' ) && 12 === mxkt_mw_nr( 'mw12' ) && 0 === mxkt_mw_nr( 'mw5' ), 'Kanäle mw4, mw8, mw12' );
$src = file_get_contents( dirname( __DIR__ ) . '/modules/77-klartraum.php' );
pruefe( false !== strpos( $src, '$ok = true; $nok = 0;' ) && false !== strpos( $src, 'Meilenstein abschließen' ) && false === strpos( $src, 'Meilenstein abgeben' ), 'Klassen-Meilenstein schließt immer ab (keine Prüfung)' );
$GLOBALS['NOW'] = $heute0; $GLOBALS['M'] = array();
echo $fehler ? "FEHLER (" . count( $fehler ) . " von $zahl):\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
