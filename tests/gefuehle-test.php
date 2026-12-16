<?php
/**
 * Prüfung der zentralen Gefühle-Liste (ohne WordPress). Aufruf: php tests/gefuehle-test.php
 * Geprüft: Liste, Zuordnung zu den 16 Hauptaspekten, Admin-Änderungen, Traum-Schlüssel, Gruppen im Logbuch und Tagebuch.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'MXC_DIR', dirname( __DIR__ ) . '/' );
$GLOBALS['OPT'] = array();
function add_action() {} function add_filter() {}
function get_option( $k, $d = false ) { return $GLOBALS['OPT'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['OPT'][ $k ] = $v; return true; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function get_current_user_id() { return 1; }
function wp_create_nonce() { return 'n'; } function esc_attr( $s ) { return htmlspecialchars( (string) $s ); } function esc_html( $s ) { return htmlspecialchars( (string) $s ); } function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected' : ''; }
function mxap_form_kopf( $a, $i, $n ) { return '<form>'; }
require dirname( __DIR__ ) . '/modules/142-hauptaspekte.php';
require dirname( __DIR__ ) . '/modules/119-gefuehle.php';
require dirname( __DIR__ ) . '/modules/108-logbuch-neu.php';
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

$ober = mxha_namen();
$def = mxgf_def(); $alle = mxgf_alle_woerter();
pruefe( 17 === count( $def ), '17 Kategorien, gefunden: ' . count( $def ) );
pruefe( 278 === count( $alle ) && count( $alle ) === count( array_unique( $alle ) ), 'Wörter: 278 und keins doppelt, gefunden ' . count( $alle ) );
pruefe( 105 === count( $alle ) - count( mxgf_neu_1527() ), 'Davon 105 schon vorhanden' );
$zu = mxgf_zuordnung();
foreach ( $alle as $w ) { if ( ! array_key_exists( $w, $zu ) ) { pruefe( false, 'Ohne Zuordnung: ' . $w ); } elseif ( '' !== $zu[ $w ] && ! in_array( $zu[ $w ], $ober, true ) ) { pruefe( false, 'Unbekannter Hauptaspekt bei ' . $w . ': ' . $zu[ $w ] ); } }
foreach ( $ober as $a ) { pruefe( in_array( $a, $zu, true ), 'Hauptaspekt ohne Gefühl: ' . $a ); }
pruefe( 'Wütender Aspekt' === $zu['Wütend'] && 'Eitler / Selbstwert-Aspekt' === $zu['Ertappt'] && 'Tollpatschiger / Unsicherer Aspekt' === $zu['Verwirrt'] && '' === $zu['Eins mit allem'] && 'Wütender Aspekt' === $zu['Hass'] && 'Kritischer / Urteils-Aspekt' === $zu['Ekel'] && 'Tollpatschiger / Unsicherer Aspekt' === $zu['Demütig'] && 'Intellektueller Aspekt' === $zu['Kopflastig'] && 'Wütender Aspekt' === $zu['Trotzig'], 'einzelne Zuordnungen (wie im PDF)' );
pruefe( 'Depressiver Aspekt' === mxln_zy_gf_aspekt()['Resignierend'] && 'Wütender Aspekt' === mxln_zy_hg_aspekt( 'Wütend' ) && 'Wütender Aspekt' === mxln_zy_hg_aspekt( 'Gereizt' ) && 'Fauler / Vermeidender Aspekt' === mxln_zy_hg_aspekt( 'Lethargisch' ) && '' === mxln_zy_hg_aspekt( 'Eins mit allem' ), 'Logbuch liest die zentrale Zuordnung' );
// Logbuch-Gruppen
$gr = mxln_gf_gruppen( $alle ); pruefe( 17 === count( $gr ) && 'Froh und leicht' === $gr[0][1], 'Logbuch-Gruppen: ' . count( $gr ) );
$sum = 0; foreach ( $gr as $g ) { $sum += count( $g[2] ); } pruefe( 278 === $sum, 'Logbuch-Gruppen enthalten alle Wörter' );
// Traum
$k = mxgf_traum_liste( array( 'ruhe' => 'Ruhe', 'angst' => 'Angst' ) );
pruefe( 'Ruhe' === $k['ruhe'] && 'Wütend' === $k['wuetend'] && 'Gesehen und verstanden' === $k['gesehen_und_verstanden'] && count( $k ) > 200, 'Traum-Schlüssel' );
foreach ( array_keys( $k ) as $key ) { if ( ! preg_match( '/^[a-z0-9_]+$/', $key ) ) { pruefe( false, 'Traum-Schlüssel ungültig: ' . $key ); } }
pruefe( 'Häufig im Traum' === mxgf_traum_paare( array( 'ruhe' => 'Ruhe' ) )[0][2], 'Traum-Dropdown mit Gruppen' );
// Admin: ändern, zurückstellen, ergänzen, entfernen
mxgf_admin_speichern( 'gfzu', array( 'w' => array( 'Hass', 'Heiter' ), 'a' => array( 'Kritischer / Urteils-Aspekt', 'Spielerischer / Leichter Aspekt' ) ) );
$z = mxgf_zuordnung(); pruefe( 'Kritischer / Urteils-Aspekt' === $z['Hass'] && 'Spielerischer / Leichter Aspekt' === $z['Heiter'] && 'Kritischer / Urteils-Aspekt' === mxln_zy_hg_aspekt( 'Hass' ), 'Änderung gilt überall' );
mxgf_admin_speichern( 'gfzu', array( 'w' => array( 'Hass' ), 'a' => array( 'Wütender Aspekt' ) ) ); pruefe( ! isset( mxgf_zu_opt()['Hass'] ) && 'Wütender Aspekt' === mxgf_zuordnung()['Hass'], 'Zurück auf Standard löscht die Abweichung' );
mxgf_admin_speichern( 'gfzu', array( 'w' => array( 'Erwacht' ), 'a' => array( 'Spielerischer / Leichter Aspekt' ) ) ); mxgf_admin_speichern( 'gfzu', array( 'w' => array( 'Erwacht' ), 'a' => array( '-' ) ) ); pruefe( '' === mxgf_zuordnung()['Erwacht'] && ! isset( mxgf_zu_opt()['Erwacht'] ), 'Auf „keinem Aspekt“ zurück' );
$m = mxgf_admin_speichern( 'gfneu', array( 'wort' => 'Wehrhaft', 'kat' => 'Klar und kraftvoll', 'asp' => 'Eitler / Selbstwert-Aspekt' ) );
pruefe( in_array( 'Wehrhaft', mxgf_alle_woerter(), true ) && 'Eitler / Selbstwert-Aspekt' === mxgf_zuordnung()['Wehrhaft'] && 1 === mxgf_ver() && 'Klar und kraftvoll' === mxgf_kategorie( 'Wehrhaft' ), 'Neues Gefühl: ' . $m );
pruefe( false !== strpos( mxgf_admin_speichern( 'gfneu', array( 'wort' => 'wütend', 'kat' => 'Klar und kraftvoll', 'asp' => '-' ) ), 'gibt es schon' ), 'Doppeltes Gefühl wird abgelehnt' );
pruefe( false !== strpos( mxgf_admin_speichern( 'gfneu', array( 'wort' => 'X', 'kat' => 'Gibt es nicht', 'asp' => '-' ) ), 'Kategorie' ), 'Unbekannte Kategorie wird abgelehnt' );
mxgf_admin_speichern( 'gfzu', array( 'w' => array( 'Hass' ), 'a' => array( '!' ) ) ); pruefe( in_array( 'Hass', mxgf_alle_woerter(), true ), 'Standard-Gefühle lassen sich nicht entfernen' );
mxgf_admin_speichern( 'gfzu', array( 'w' => array( 'Wehrhaft' ), 'a' => array( '!' ) ) ); pruefe( ! in_array( 'Wehrhaft', mxgf_alle_woerter(), true ), 'Selbst ergänztes Gefühl lässt sich entfernen' );
// Admin-Seite
$h = mxgf_admin_html( 'n' ); pruefe( false !== strpos( $h, 'Eitler / Selbstwert-Aspekt' ) && false !== strpos( $h, 'Beobachter und Verbundenheit' ) && substr_count( $h, '<details' ) >= 14, 'Admin-Seite: Hauptaspekte aufklappbar' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen, Gefühle)\n"; exit( $fehler ? 1 : 0 );
