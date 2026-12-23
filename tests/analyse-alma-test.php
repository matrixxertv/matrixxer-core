<?php
/**
 * Feste Prüfung für „Meine Analyse mit Alma“ (ohne WordPress, ohne echte KI). Aufruf: php tests/analyse-alma-test.php
 * Geprüft wird: ohne Haken liest Alma nichts, Intimität hat einen eigenen Haken, jeder Bereich bekommt Platz, auch wenn einer sehr voll ist,
 * Löschen, verständliche Meldungen, die Seite (eine Kopfkachel, Start gesperrt ohne Freigabe) und dass keine unbenutzten Klassen im Design stehen.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['M'] = array(); $GLOBALS['ADM'] = false;
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $k ] ); return true; }
function wp_cache_delete() {} function get_option( $k, $d = false ) { return $d; } function update_option() { return true; }
function is_user_logged_in() { return true; } function current_user_can( $c ) { return $GLOBALS['ADM']; } function user_can( $u, $c ) { return $GLOBALS['ADM']; } function get_current_user_id() { return 1; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function add_action() {} function add_filter() {} function apply_filters( $a, $b ) { return $b; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return (string) $s; }
function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function wp_create_nonce() { return 'n'; } function wp_nonce_field() { return ''; } function plugins_url( $p = '' ) { return '/p/' . $p; }
function wp_json_encode( $x, $f = 0 ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function mxw_claude() { return array( true, 'x' ); } function mxp_ok() { return true; } function mxp_hat_zugang() { return true; } function mxp_gesperrt_keys() { return array( 'wandel' ); } function mxp_freigaben() { return array( 'analyse' ); } function mxp_hat_paket( $u ) { return $GLOBALS['PAKET'] ?? true; }
if ( ! defined( 'MXC_URL' ) ) { define( 'MXC_URL', '/p/' ); } if ( ! defined( 'MXC_DIR' ) ) { define( 'MXC_DIR', dirname( __DIR__ ) . '/' ); } if ( ! defined( 'MXC_VERSION' ) ) { define( 'MXC_VERSION', '0' ); } define( 'MXC_FILE', dirname( __DIR__ ) . '/matrixxer-core.php' );
function mxtb_bausteine() { return array( 'zyklus' => array( '🌸', 'Zyklus', 'Zyklus.' ), 'schlaf' => array( '😴', 'Schlaf', 'Schlaf.' ) ); }
// Die Bereiche hängen an ihren Modulen: hier leere Platzhalter, damit alle in der Liste stehen
foreach ( array( 'mxagk_ue_alle', 'mxax_t', 'mxbn_ws_liste', 'mxbo_alle', 'mxbo_t_alle', 'mxcb_pruefe', 'mxco_t', 'mxdk_laden', 'mxen_zeilen', 'mxk_t', 'mxkt_ok', 'mxme_liste', 'mxnl_ticks', 'mxqe_eigene', 'mxst_daten', 'mxtd_ablegen', 'mxtf_ok', 'mxtg_daten', 'mxth_meine', 'mxtr_t', 'mxz_t' ) as $f ) { eval( "function $f() { return array(); }" ); }
$quelle = file_get_contents( dirname( __DIR__ ) . '/modules/89-analyse.php' );
require dirname( __DIR__ ) . '/modules/89-analyse.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

// 1) Freigaben: ohne Haken nichts, Intimität eigener Haken
pruefe( array() === mxan_einst( 1 )['q'], 'Ohne gespeicherte Wahl darf nichts freigegeben sein' );
pruefe( ! in_array( true, mxan_erlaubt( 1 ), true ), 'Ohne Haken darf kein Bereich erlaubt sein' );
$Q = mxan_quellen(); foreach ( array( 'lb_intim', 'lb_zyklus', 'medial', 'schnell', 'widerst', 'deutung', 'saetze', 'themen', 'grundkurs', 'alma', 'luna', 'frueher' ) as $k ) { pruefe( isset( $Q[ $k ] ), 'Bereich fehlt: ' . $k ); }
$GLOBALS['M']['mxan_ok'] = array( 'q' => array( 'lb_zyklus' ), 'profil' => 0, 'auto' => 0, 'ts' => time() );
$e = mxan_erlaubt( 1 ); pruefe( true === $e['lb_zyklus'] && false === $e['lb_intim'], 'Zyklus darf Intimität nicht mit freigeben' );
pruefe( false !== strpos( $quelle, "c.value!==\\'lb_intim\\'" ), 'Einstellungen: „Alle anhaken“ muss Intimität auslassen' );
$im = array_merge( ...array_values( mxan_q_gruppen() ) ); foreach ( array_keys( $Q ) as $k ) { pruefe( in_array( $k, $im, true ) || 0 === strpos( $k, 'lb_' ), 'Bereich steht in keiner Gruppe der Auswahl: ' . $k ); }

// 2) Platz: ein sehr voller Bereich verdrängt die anderen nicht
$o = array( "\x01logbuch", '## Logbuch' ); for ( $i = 0; $i < 400; $i++ ) { $o[] = '- Tag ' . $i . ' ' . str_repeat( 'voll ', 40 ); }
array_push( $o, "\x01traum", '## Träume', '- TRAUMTEXT', "\x01medial", '## Medialität', '- MEDIALTEXT' );
$t = mxan_einteilen( $o, 20000 ); $t = is_array( $t ) ? implode( "\n", $t ) : $t;
pruefe( false !== strpos( $t, 'TRAUMTEXT' ) && false !== strpos( $t, 'MEDIALTEXT' ), 'Kleine Bereiche fallen neben einem vollen Logbuch weg' );
pruefe( mb_strlen( $t ) <= 20500 && false === strpos( $t, "\x01" ), 'Datenmenge zu groß oder Markierung bleibt stehen' );

// 3) Auftrag an die KI: frühere Analysen nur, wenn es welche gibt
pruefe( false !== strpos( mxan_system( true, true ), 'Deine Entwicklung' ) && false === strpos( mxan_system( true, false ), '## Deine Entwicklung' ), 'Abschnitt „Deine Entwicklung“ nur mit früheren Analysen' );

// 4) Löschen
$GLOBALS['M']['mxan_t'] = array( 'text' => "## Das Wichtigste in drei Sätzen\nHallo", 'ts' => 2000 ); $GLOBALS['M']['mxan_hist'] = array( array( 'text' => 'alt', 'ts' => 1000 ), array( 'text' => 'älter', 'ts' => 500 ) );
pruefe( mxan_loeschen( 1, 1000 ) && 1 === count( mxan_meta( 1, 'mxan_hist' ) ), 'Vergangene Analyse löschen' );
pruefe( mxan_loeschen( 1, 2000 ) && empty( mxan_meta( 1, 'mxan_t' )['text'] ), 'Aktuelle Analyse löschen' );

// 5) Meldungen: Mitglieder sehen keine Technik
$m = mxan_fehler_text( 'HTTP 529: Overloaded' ); pruefe( '' !== $m && false === strpos( $m, '529' ) && false === stripos( $m, 'overloaded' ), 'Technische Meldung sichtbar: ' . $m );

// 6) Seite: eine Kopfkachel, Start gesperrt ohne Freigabe, frei mit Freigabe
unset( $GLOBALS['M']['mxan_ok'], $GLOBALS['M']['mxan_t'], $GLOBALS['M']['mxan_hist'] );
$h = mxan_karte_html( '/x' ); pruefe( strlen( $h ) > 5000, 'Seite ist leer' ); pruefe( 1 === substr_count( $h, 'id="mxan"' ) && 1 === preg_match_all( '/class="[^"]*\bmxan-go\b[^"]*"[^>]*\bdisabled/', $h ), 'Ohne Freigabe muss der Start gesperrt sein' );
$GLOBALS['M']['mxan_ok'] = array( 'q' => array( 'beo' ), 'profil' => 0, 'auto' => 0, 'ts' => time() );
$h2 = mxan_karte_html( '/x' ); pruefe( 0 === preg_match_all( '/class="[^"]*\bmxan-go\b[^"]*"[^>]*\bdisabled/', $h2 ), 'Mit Freigabe muss der Start frei sein' );
foreach ( array( 'die KI liest', '5–15', '5 bis 15 Cent', 'bleibt nur bei dir', 'Jede Analyse bleibt' ) as $w ) { pruefe( false === stripos( $h . $h2, $w ), 'Veralteter Text: ' . $w ); }

// 7) Design: keine Klasse ohne Verwendung, alles auf #mxan begrenzt
preg_match_all( '/<style.*?<\/style>/s', mxan_css(), $c ); $css = preg_replace( '/url\([^)]*\)/', '', implode( '', $c[0] ) ); $rest = str_replace( substr( $quelle, strpos( $quelle, 'function mxan_css' ), strpos( $quelle, '</style>', strpos( $quelle, 'function mxan_css' ) ) - strpos( $quelle, 'function mxan_css' ) ), '', $quelle );
preg_match_all( '/\.(mxan-[a-z0-9-]+)/', $css, $k ); foreach ( array_unique( $k[1] ) as $x ) { pruefe( (bool) preg_match( '/\b' . preg_quote( $x, '/' ) . '\b/', $rest ), 'Design-Regel ohne Verwendung: .' . $x ); }

echo $fehler ? count( $fehler ) . " FEHLER von $zahl:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK (Analyse mit Alma, $zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
