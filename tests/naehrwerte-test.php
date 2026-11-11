<?php
/**
 * Feste Prüfung für die Nährwerte im Logbuch (Lebensmittel-Liste, Mengen, Tagesübersicht). Aufruf: php tests/naehrwerte-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
foreach ( array( 'wp_json_encode' => function ( $x ) { return json_encode( $x ); }, 'admin_url' => function ( $p = '' ) { return 'https://x/wp-admin/' . $p; }, 'wp_create_nonce' => function ( $a ) { return 'n'; } ) as $fn => $cb ) {
	if ( ! function_exists( $fn ) ) { eval( 'function ' . $fn . '( ...$a ) { return call_user_func_array( $GLOBALS["MXT_FN"]["' . $fn . '"], $a ); }' ); $GLOBALS['MXT_FN'][ $fn ] = $cb; }
}
require_once dirname( __DIR__ ) . '/includes/naehrwerte.php';
$GLOBALS['MXT_OPT']['mxlm_ki'] = array( 'pizza_margherita' => array( 'Pizza Margherita', '', 'xu', array( 'st' => 350, 'po' => 350 ), array_fill( 0, count( mxlm_reihe() ), 1 ) ) );
$f = array();
$ok = function ( $b, $t ) use ( &$f ) { if ( ! $b ) { $f[] = $t; } };
$a = mxlm_alle(); $r = mxlm_reihe(); $st = mxlm_stoffe();
$ok( count( $a ) >= 200, 'Weniger als 200 Lebensmittel' );
foreach ( $r as $k ) { $ok( isset( $st[ $k ] ) && $st[ $k ][4], "Stoff $k fehlt in der Stoffliste" ); }
foreach ( $a as $k => $e ) {
	$ok( $k === mxlm_slug( $e[0] ), "Schlüssel passt nicht zum Namen: $k" );
	$ok( count( $e[4] ) === count( $r ) && isset( mxlm_gruppen()[ $e[2] ] ) && is_array( $e[3] ), "Eintrag $k ist unvollständig" );
	$ok( null !== $e[4][0] && $e[4][0] >= 0 && $e[4][0] <= 900 && $e[4][1] <= 100 && $e[4][2] <= 100 && $e[4][3] <= 100, "Eintrag $k hat unplausible Hauptwerte" );
	foreach ( $e[3] as $u => $g ) { $ok( isset( mxlm_einheiten()[ $u ] ) && $g > 0 && $g <= 1000, "Eintrag $k: Einheit $u falsch" ); }
	$ok( $k === mxlm_finde( $e[0] ), "Name wird nicht gefunden: {$e[0]}" );
}
$ok( 'ei' === mxlm_finde( ' Eier ' ) && 'gouda' === mxlm_finde( 'Käse' ) && 'roggenbrot' === mxlm_finde( 'ROGGENBROT' ) && '' === mxlm_finde( 'Schraubenzieher' ), 'Suche nach Namen und Suchwörtern stimmt nicht' );
$ok( 120.0 === mxlm_gramm( 'ei', 2, 'st' ) && 80.0 === mxlm_gramm( 'roggenbrot', 80, 'g' ) && 30.0 === mxlm_gramm( 'olivenoel', 2, 'el' ) && 0.0 === mxlm_gramm( 'ei', 0, 'st' ) && 100.0 === mxlm_gramm( '', 1, 'po' ), 'Mengen werden falsch in Gramm umgerechnet' );
$ok( 90.0 === mxlm_gramm( 'reis_gekocht', 0.5, 'st' ) && 30.0 === mxlm_gramm( 'ei', 0.5, 'po' ) && 12.5 === mxlm_gramm( 'gouda', 0.5, 'sc' ), 'Stück, Portion oder halbe Mengen werden falsch gerechnet' );
$zh = mxlm_zeile_html( 'ml[0]', 'a0', array( 'n' => 'Reis', 'id' => 'reis_gekocht', 'm' => 0.5, 'e' => 'st', 'g' => 'xk' ) ); $ok( false !== strpos( $zh, '<option value="st" selected>' ) && false !== strpos( $zh, 'step="0.5"' ) && false !== strpos( $zh, '<option value="po">' ), 'Stück steht nicht bei jedem Lebensmittel zur Wahl' );
$ok( abs( mxlm_gramm( 'tomate', 2, 'sc', 'g' ) - 56.0 ) < 0.01 && 24.0 === mxlm_gramm( 'kopfsalat', 3, 'bl' ) && abs( mxlm_gramm( 'pizza', 2, 'st', 'k' ) - 70.0 ) < 0.01 && 25.0 === mxlm_gramm( 'mandeln', 1, 'hv' ) && 100.0 === mxlm_gramm( 'tomate', 100, 'g', 'g' ), 'Scheibe, Blatt, Handvoll oder die Größe werden falsch gerechnet' );
$ok( abs( mxlm_gramm( 'pizza_margherita', 2, 'st', 'k' ) - 70.0 ) < 0.01 && 100.0 === mxlm_gramm( 'ruehrkuchen', 1, 'st' ) + 20 && 75.0 === mxlm_gramm( 'pfannkuchen', 1, 'st' ), 'Ein Stück Pizza oder Kuchen wird als Ganzes gerechnet' );
$pg = mxlm_post_items( array( array( 'n' => 'Tomate', 'm' => 2, 'e' => 'sc', 'gr' => 'g' ), array( 'n' => 'Pizza', 'm' => 2, 'e' => 'st', 'gr' => 'riesig' ) ) ); $ok( 'g' === $pg[0]['gr'] && '' === $pg[1]['gr'] && 'sc' === $pg[0]['e'], 'Größe wird nicht sauber gelesen' );
$zg = mxlm_zeile_html( 'ml[0]', 'a0', $pg[0] ); $ok( false !== strpos( $zg, '<option value="g" selected>groß' ) && false !== strpos( $zg, '<option value="sc" selected>Scheibe' ) && false !== strpos( mxlm_zeile_html( 'ml[0]', 'a1', array( 'n' => 'Kopfsalat', 'id' => 'kopfsalat', 'm' => 3 ) ), '<option value="bl" selected>Blatt' ), 'Zeile zeigt Größe oder neue Einheiten nicht' );
$x = mxlm_rechne( array( array( 'id' => 'ei', 'm' => 2, 'e' => 'st' ), array( 'id' => 'roggenbrot', 'm' => 80, 'e' => 'g' ), array( 'id' => '', 'm' => 1, 'e' => 'st' ), array( 'id' => 'gouda', 'm' => '', 'e' => 'sc' ) ) );
$ok( abs( $x['en'] - ( 143 * 1.2 + 259 * 0.8 ) ) < 0.5 && abs( $x['pr'] - ( 12.6 * 1.2 + 8.5 * 0.8 ) ) < 0.5 && 2 === $x['_ohne'] && $x['bz'] > 0.9, 'Nährwerte einer Mahlzeit stimmen nicht' );
$p = mxlm_post_items( array( array( 'n' => ' Eier <b>', 'm' => '2,5', 'e' => 'st', 'g' => 'xp', 'id' => 'gibtsnicht' ), array( 'n' => '', 'm' => 3 ), array( 'n' => 'Mondstaub', 'm' => '-4', 'e' => 'zz', 'g' => 'qq', 'id' => '' ), 'kaputt' ) );
$ok( 2 === count( $p ) && 'ei' === $p[0]['id'] && 2.5 === $p[0]['m'] && 'st' === $p[0]['e'] && 'xp' === $p[0]['g'] && '' === $p[1]['id'] && '' === $p[1]['m'] && 'g' === $p[1]['e'] && 'xs' === $p[1]['g'], 'Eingaben werden nicht sauber geprüft' );
$alt = mxlm_aus_alt( array( 'xp' => array( 'Eier', 'Käse' ), 'xk' => array( 'Roggenbrot' ), 'xf' => array( 'Tomate', 'Zauberkraut' ) ) );
$ok( 5 === count( $alt ) && 'ei' === $alt[0]['id'] && 'xp' === $alt[1]['g'] && '' === $alt[4]['id'] && 'xf' === $alt[4]['g'], 'Ältere Mahlzeiten werden nicht übernommen' );
$sn = mxlm_aus_alt( array( 'tx' => 'Banane, Mandeln' ) ); $ok( 2 === count( $sn ) && 'banane' === $sn[0]['id'] && 'xf' === $sn[1]['g'], 'Älterer Snack wird nicht übernommen' );
$h = mxlm_block_html( 'ml[3]', array( 'it' => $p ), array( 'Frühstück' => $p ) );
$ok( false !== strpos( $h, 'name="ml[3][it][a0][m]" value="2.5"' ) && false !== strpos( $h, 'data-p="ml[3]"' ) && false !== strpos( $h, 'value="+Frühstück"' ) && false === strpos( $h, '<b>Eier <b>' ), 'Eingabe-Block ist nicht richtig aufgebaut' );
$tag = array( 'ern_m' => array( array( 'it' => array( array( 'id' => 'ei', 'm' => 2, 'e' => 'st' ), array( 'id' => 'lachs', 'm' => 150, 'e' => 'g' ) ) ), array( 'kc' => 300, 'ep' => 10 ) ), 'mi_z' => array( 'frueh' => array( 'Magnesium', 'Unbekannt' ), 'abends' => array( 'Magnesium' ) ) );
$t = mxlm_tag_html( $tag, array( 'mi_inh' => array( 'Magnesium' => array( 'mg' => 200 ) ) ) );
$ok( false !== strpos( $t, 'Vitamin B12' ) && false !== strpos( $t, 'Magnesium' ) && false !== strpos( $t, '💊' ) && preg_match( '~Energie</td><td class="w">(\d+) kcal~', $t, $m ) && abs( (int) $m[1] - ( 172 + 309 + 300 ) ) <= 2, 'Tagesübersicht stimmt nicht' );
$ms = mxlm_mittel_summe( $tag, array( 'mi_inh' => array( 'Magnesium' => array( 'mg' => 200 ) ) ) ); $ok( 400.0 === (float) $ms['mg'], 'Mittel werden nicht je Einnahme gezählt' );
$ok( false !== strpos( mxlm_tag_html( array(), array() ), 'Noch keine Werte' ), 'Leerer Tag zeigt keinen Hinweis' );
$w = array(); foreach ( $r as $k ) { $w[ $k ] = 1; } $w['en'] = 250; $w['vd'] = null;
$e = mxlm_ki_lesen( 'Hier: ' . json_encode( array( 'ok' => true, 'name' => 'Sommerrolle', 'gruppe' => 'xk', 'stueck_g' => 90, 'portion_g' => 180, 'w' => $w ) ), 'sommerrollen' );
$ok( is_array( $e ) && 'Sommerrolle' === $e[0] && 'xk' === $e[2] && 90 === $e[3]['st'] && 250.0 === $e[4][0] && null === $e[4][ array_search( 'vd', $r, true ) ], 'Antwort der KI wird nicht richtig gelesen' );
$w['en'] = 5000; $ok( null === mxlm_ki_lesen( json_encode( array( 'ok' => true, 'w' => $w ) ), 'x' ) && null === mxlm_ki_lesen( '{"ok":false}', 'x' ) && null === mxlm_ki_lesen( 'kein json', 'x' ), 'Unbrauchbare KI-Antwort wird angenommen' );
if ( ! function_exists( 'mxtb_set' ) ) { function mxtb_set() { return array(); } }
$ok( false !== strpos( mxlm_kopf_html(), 'action=mxlm_kopf' ) && false === strpos( mxlm_kopf_js(), '<script' ) && false !== strpos( mxlm_kopf_js(), 'window.mxLM=' ) && false !== strpos( mxlm_kopf_js(), 'mxlm-dl' ), 'Lader für Daten und Skript ist nicht richtig aufgebaut' );
$mnp = mxlm_mn_post( array( 'frueh' => array( array( 'n' => 'Magnesium', 'v' => '2,5' ), array( 'n' => 'Zink', 'v' => 1 ), array( 'n' => 'Fremd', 'v' => 3 ) ) ), array( 'frueh' => array( 'Magnesium', 'Zink' ) ) );
$ok( array( 'frueh' => array( 'Magnesium' => 2.5 ) ) === $mnp, 'Anzahl der Mittel wird nicht sauber gelesen' );
$mo = mxlm_mittel_summe( array( 'mi_z' => array( 'frueh' => array( 'Fischoel', 'Lebertran' ) ) ), array( 'mi_inh' => array( 'Fischoel' => array( 'om' => 1020, 'dha' => 700, 'epa' => 280 ), 'Lebertran' => array( 'epa' => 140, 'dha' => 200 ) ) ) ); $ok( 1360.0 === (float) $mo['om'], 'Omega-3 wird doppelt gezählt: ' . json_encode( $mo ) );
$ms2 = mxlm_mittel_summe( array( 'mi_z' => array( 'frueh' => array( 'Magnesium' ) ), 'mi_n' => $mnp ), array( 'mi_inh' => array( 'Magnesium' => array( 'mg' => 100 ) ) ) ); $ok( 250.0 === (float) $ms2['mg'], 'Anzahl der Mittel wird nicht mitgerechnet' );
$js = preg_replace( '~^<script>|</script>$~', '', trim( mxlm_js() ) ); file_put_contents( sys_get_temp_dir() . '/mxlm-kopf.js', mxlm_kopf_js() ); exec( 'command -v node >/dev/null && node --check ' . escapeshellarg( sys_get_temp_dir() . '/mxlm-kopf.js' ) . ' 2>&1', $ok3, $ck3 ); $ok( 0 === $ck3, 'Lader-Skript hat einen Fehler: ' . implode( ' ', array_slice( (array) $ok3, 0, 2 ) ) ); $tmp = tempnam( sys_get_temp_dir(), 'mxlm' ) . '.js'; file_put_contents( $tmp, $js );
exec( 'command -v node', $o1, $c1 ); if ( 0 === $c1 ) { exec( 'node --check ' . escapeshellarg( $tmp ) . ' 2>&1', $o2, $c2 ); $ok( 0 === $c2, 'JavaScript-Fehler: ' . implode( ' ', array_slice( (array) $o2, 0, 3 ) ) ); } unlink( $tmp );
if ( $f ) { echo count( $f ) . " Fehler:\n - " . implode( "\n - ", array_slice( array_unique( $f ), 0, 15 ) ) . "\n"; exit( 1 ); }
echo 'ALLES OK (Nährwerte, ' . count( $a ) . " Lebensmittel)\n";