<?php
/**
 * Feste Prüfung für „Essen & Mittel“ im Logbuch (includes/essen-mittel.php): Anzeige und selbsttätiges Speichern.
 * Aufruf: php tests/essen-mittel-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
foreach ( array( 'wp_json_encode' => function ( $x ) { return json_encode( $x ); }, 'admin_url' => function ( $p = '' ) { return 'https://x/wp-admin/' . $p; }, 'wp_create_nonce' => function ( $a ) { return 'n'; }, 'is_user_logged_in' => function () { return true; }, 'get_current_user_id' => function () { return 1; }, 'current_time' => function ( $t ) { return 1794300000; }, 'user_can' => function () { return true; }, 'sanitize_key' => function ( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }, 'sanitize_textarea_field' => function ( $s ) { return trim( strip_tags( (string) $s ) ); }, 'esc_js' => function ( $s ) { return $s; }, 'number_format_i18n' => function ( $n, $d = 0 ) { return number_format( $n, $d, ',', '.' ); }, 'add_shortcode' => function () {}, 'esc_textarea' => function ( $s ) { return htmlspecialchars( (string) $s ); } ) as $fn => $cb ) {
	if ( ! function_exists( $fn ) ) { eval( 'function ' . $fn . '( ...$a ) { return call_user_func_array( $GLOBALS["MXT_FN"]["' . $fn . '"], $a ); }' ); $GLOBALS['MXT_FN'][ $fn ] = $cb; }
}
require_once dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php';
$f = array();
$ok = function ( $b, $t ) use ( &$f ) { if ( ! $b ) { $f[] = $t; } };
$d = wp_date( 'Y-m-d' );
$s = mxtb_set();
$s['an'] = array_values( array_unique( array_merge( (array) $s['an'], array( 'ernaehrung', 'mittel' ) ) ) );
$s['mz'] = array( 'frueh', 'abendbrot' );
$s['mzl'] = array( 'frueh' => array( 'B1', 'Magnesium' ), 'abendbrot' => array( 'Magnesium' ) );
$s['mi_inh'] = array( 'Magnesium' => array( 'mg' => 120 ) );
update_user_meta( 1, 'mxtb_s', $s );
update_user_meta( 1, 'mxtb_e', array( $d => array( 'st' => 3, 'en' => 0, 'tx' => '', 'ts' => 1, 'f' => array( 'dank' => 'bleibt' ) ) ) );
mxtb_cache_leer( 1 );
// Anzeige: Karten für Frühstück, Mittag, Abendbrot und Snacks, Mittel nur zu den gewählten Zeiten
$h = mxem_html( array(), mxtb_set(), $d );
$ok( 4 === substr_count( $h, 'class="mxem-c"' ) && 2 === substr_count( $h, 'class="mxem-mi"' ) && false !== strpos( $h, 'Frühstück' ) && false !== strpos( $h, 'mxem-top' ), 'Karten oder Tagesübersicht fehlen' );
$ok( 3 === substr_count( $h, 'name="mz[' ) && 3 === substr_count( $h, '[]" value="Magnesium" disabled' ) + substr_count( $h, '[]" value="B1" disabled' ), 'Nicht genommene Mittel müssen abgeschaltete Felder haben' );
// Speichern von selbst: 2 Eier zum Frühstück, Magnesium 3x morgens und 1x abends, ein neues Mittel
$_POST = array( 'd' => $d, 'ml' => array( array( 'k' => 0, 'z' => '', 'it' => array( array( 'n' => 'Ei', 'id' => 'ei', 'm' => '2', 'e' => 'st', 'gr' => '', 'g' => 'xp' ) ) ), array( 'k' => 1, 'z' => '' ) ),
	'mz' => array( 'frueh' => array( 'Magnesium' ), 'abendbrot' => array( 'Magnesium', 'Glycin' ) ), 'mzn' => array( 'frueh' => array( array( 'n' => 'Magnesium', 'v' => '3' ) ), 'abendbrot' => array( array( 'n' => 'Magnesium', 'v' => '1' ) ) ), 'mz_an' => array( 'abendbrot' => 'Glycin' ) );
$tab = mxem_speichern();
mxtb_cache_leer( 1 );
$x = mxtb_eintraege()[ $d ]['f'];
$ok( 'bleibt' === ( $x['dank'] ?? '' ), 'Andere Einträge des Tages gehen beim Speichern verloren' );
$ok( 1 === count( $x['ern_m'] ) && 'ei' === $x['ern_m'][0]['it'][0]['id'] && 2.0 === (float) $x['ern_m'][0]['it'][0]['m'], 'Mahlzeit wird nicht gespeichert oder leere Mahlzeit bleibt stehen' );
$ok( array( 'Magnesium' ) === $x['mi_z']['frueh'] && array( 'Magnesium', 'Glycin' ) === $x['mi_z']['abendbrot'] && 3.0 === (float) $x['mi_n']['frueh']['Magnesium'] && ! isset( $x['mi_n']['abendbrot'] ), 'Mittel oder Anzahl falsch gespeichert' );
$ok( in_array( 'Glycin', mxtb_set()['mzl']['abendbrot'], true ), 'Neues Mittel kommt nicht in die Liste' );
$ok( false !== strpos( $tab, 'Supplemente 480' ) && false !== strpos( $tab, 'Essen ' ), 'Tabelle trennt Essen und Mittel nicht (4 x 120 mg Magnesium)' );
// Alles abwählen: Einträge verschwinden, der Rest bleibt
$_POST = array( 'd' => $d );
mxem_speichern(); mxtb_cache_leer( 1 );
$x = mxtb_eintraege()[ $d ]['f'];
$ok( ! isset( $x['ern_m'] ) && ! isset( $x['mi_z'] ) && ! isset( $x['mi_n'] ) && 'bleibt' === $x['dank'], 'Abgewähltes bleibt gespeichert' );
// Neuer Tag ohne Eingaben legt keinen leeren Eintrag an
update_user_meta( 1, 'mxtb_e', array() ); mxtb_cache_leer( 1 );
mxem_speichern(); mxtb_cache_leer( 1 );
$ok( ! isset( mxtb_eintraege()[ $d ] ), 'Leerer Eintrag wird angelegt' );
echo $f ? "FEHLER:\n- " . implode( "\n- ", $f ) . "\n" : "ALLES OK (Essen & Mittel)\n";
exit( $f ? 1 : 0 );
