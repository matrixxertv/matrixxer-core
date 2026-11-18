<?php
/**
 * Feste Prüfung für „Mein Fortschritt“ (modules/116-fortschritt-neu.php). Aufruf: php tests/fortschritt-test.php
 * Läuft ohne WordPress. Prüft: „Auf einen Blick“, die Kacheln (jede in eigener Farbe, kein Lila), dass jede Karte Inhalt hat,
 * die Zählung von „Mein Tag“, alte Links (k=stat usw.), leere Konten (neue Mitglieder) und die neuen Abzeichen.
 * Mit einem Dateinamen als Argument wird die Seite samt Karten als HTML abgelegt (für die Prüfung im Browser):
 *   php tests/fortschritt-test.php /tmp/fort.html [leer]
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
$d = dirname( __DIR__ ) . '/'; $f = array(); $z = 0;
function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
define( 'ABSPATH', '/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 );
$GLOBALS['LEER'] = in_array( 'leer', $argv, true ); $GLOBALS['JETZT'] = gmmktime( 10, 0, 0, 11, 18, 2026 );
function L() { return $GLOBALS['LEER']; }
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; } function current_user_can( $c ) { return true; }
function add_action() {} function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v ) { return $v; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function wp_create_nonce( $a ) { return 'nonce'; } function admin_url( $p = '' ) { return 'http://x.test/wp-admin/' . $p; }
function wp_date( $fm, $t = null ) { $t = null === $t ? $GLOBALS['JETZT'] : $t; $s = gmdate( $fm, $t ); return strtr( $s, array( 'November' => 'November', 'October' => 'Oktober' ) ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function mxco_url( $a = array() ) { return 'http://x.test/community/' . ( $a ? '?' . http_build_query( $a ) : '' ); }
class MxfnDb { function prepare( $q ) { return $q; } function get_var( $q ) { if ( L() ) { return 0; } return false !== strpos( $q, 'DISTINCT tag' ) ? 5 : 37; } function get_col( $q ) { return array(); } function get_results( $q ) { return array(); } }
$GLOBALS['wpdb'] = new MxfnDb();
function tag( $n ) { return gmdate( 'Y-m-d', $GLOBALS['JETZT'] - $n * 86400 ); }

// --- Ersatz-Daten der Bereiche ---
function mxtg_heute() { return tag( 0 ); }
function mxtg_serie( $u ) { return L() ? 0 : 5; }
function mxtg_aktive_tage( $u, $von = '' ) { $o = array(); if ( L() ) { return $o; } foreach ( array( 0, 1, 2, 3, 4, 8, 9, 10, 11, 12, 13, 14, 20, 30, 31 ) as $n ) { $o[ tag( $n ) ] = true; } return $o; }
function mxtg_level_liste() { return array( array( 0, 'Neugieriger' ), array( 30, 'Beobachter' ), array( 90, 'Suchender' ), array( 180, 'Wanderer' ) ); }
function mxtg_level( $p ) { $l = mxtg_level_liste(); $i = 0; foreach ( $l as $n => $x ) { if ( $p >= $x[0] ) { $i = $n; } } $nx = $l[ $i + 1 ] ?? null; return array( 'nr' => $i + 1, 'name' => $l[ $i ][1], 'next' => $nx ? $nx[1] : '', 'pct' => $nx ? (int) round( 100 * ( $p - $l[ $i ][0] ) / ( $nx[0] - $l[ $i ][0] ) ) : 100, 'fehlt' => $nx ? $nx[0] - $p : 0 ); }
function mxtg_werte( $u ) { $w = array( 'tage' => 9, 'karten' => 4, 'checkins' => 12, 'serie_max' => 7, 'reality' => 120, 'bewusst' => 40, 'atem' => 70, 'meditation' => 30, 'dankbarkeit' => 12, 'asp' => 22, 'bb' => 0, 'rb' => 0, 'rs' => 11, 'trigger' => 6, 'glaub' => 4, 'gef' => 2, 'gef_kl' => 0, 'nacht' => 12, 'likes' => 3, 'traeume' => 37, 'essen' => 8, 'licht' => 14, 'ruhepol' => 12, 'ruhepol_da' => true, 'punkte' => 131 ); if ( L() ) { foreach ( $w as $k => $v ) { $w[ $k ] = 0; } $w['ruhepol_da'] = false; } return $w; }
function mxtg_daten( $u ) { if ( L() ) { return array(); } return array( tag( 0 ) => array( 'c' => array( 'morgen' => array( 's' => 4 ), 'mittag' => array( 's' => 3 ) ), 'k' => 1 ), tag( 1 ) => array( 'c' => array( 'morgen' => array( 's' => 5 ), 'abend' => array( 's' => 4 ) ) ) ); }
function mxtg_slots() { return array( 'morgen' => array( 'Morgens', '🌅' ), 'mittag' => array( 'Mittags', '☀️' ), 'abend' => array( 'Abends', '🌙' ) ); }
function mxtg_stimmungen() { return array( 1 => array( '😞', 'Schwer' ), 2 => array( '🙁', 'Mau' ), 3 => array( '😐', 'Okay' ), 4 => array( '🙂', 'Gut' ), 5 => array( '😄', 'Richtig gut' ) ); }
function mxtg_ch_kachel_html( $u ) { return '<div class="mxk-card mxa-ber-sec"><h3>🤝 Wochenchallenge: Bewusste Momente</h3><p>Alle zählen zusammen: <b>410 von 1000</b></p></div><div class="mxk-card mxa-ber-sec"><h3>📜 Frühere Wochen</h3><p class="mxk-small">Noch keine frühere Woche.</p></div>'; }
// Mein Tag: 7 Punkte, 5 erledigt (einer steht auf „heute nicht“ und zählt wie in Mein Tag nicht als erledigt, eine Zeile zählt gar nicht mit)
function mxht_gruppiert( $u ) { return array( 'Morgen' => array( array( 'sid' => 'a', 't' => 'Traum eintragen', 'ok' => true ), array( 'sid' => 'b', 't' => 'Start-Aspekt wählen', 'ok' => true ), array( 'sid' => 'st_heute', 't' => 'Zeile, die nicht zählt', 'ok' => false ) ), 'Tag' => array( array( 'sid' => 'c', 't' => 'Check In', 'ok' => true ), array( 'sid' => 'd', 't' => 'Atemübung', 'ok' => false ), array( 'sid' => 'e', 't' => 'Reality Check', 'ok' => true ) ), 'Abend' => array( array( 'sid' => 'f', 't' => 'Lichtblick', 'ok' => true ), array( 'sid' => 'x', 't' => 'Meditation', 'ok' => true ) ) ); }
function mxdd_ok( $x, $u ) { return ! empty( $x['ok'] ) && 'x' !== $x['sid']; }
function mxz_c( $s ) { return array( 'slug' => $s, 'art' => 'tipp', 'icon' => '👁', 'titel' => ucfirst( $s ) ); }
function mxz_summen( $u, $s, $a, $von ) { return L() ? array() : array( tag( 0 ) => 3, tag( 2 ) => 5 ); }
function mxz_liste() { return array( 'reality' => array( 'slug' => 'reality', 'art' => 'tipp', 'icon' => '👁', 'titel' => 'Reality Check' ), 'meditation' => array( 'slug' => 'meditation', 'art' => 'minuten', 'icon' => '🧘', 'titel' => 'Meditation' ) ); }
function mxz_stand( $u, $c ) { return array( 'gesamt' => L() ? 0 : 120, 'heute' => 3, 'woche' => 20, 'tage' => array() ); }
function mxz_statistik_html( $u ) { return L() ? '' : '<div class="mxk-card"><h3>Meine Übungen</h3><p class="mxk-small">Serie, Woche und Gesamt für jeden Zähler.</p></div><div class="mxk-card"><h3>👁 Reality Check</h3><p>120 gesamt</p></div>'; }
function mxat_verlauf_html( $u ) { return L() ? '' : '<div class="mxk-card"><h3>Dein Verlauf</h3><p>BOLT-Wert (Sekunden): 24</p></div>'; }
function mxfz_atmen( $u ) { return mxat_verlauf_html( $u ); }
function mxco_stand( $u ) { return L() ? array() : array( 1, 2, 3, 4, 5, 6, $GLOBALS['JETZT'] - 3 * 86400 ); }
function mxco_weeks() { $w = array(); for ( $i = 1; $i <= 52; $i++ ) { $w[ $i ] = array( 'titel' => 'Aufgabe ' . $i, 'pfad' => 'Aufwachen', 'pfad_nr' => 1 ); } return $w; }
function mxco_t( $t ) { return 'wp_mxco_' . $t; } function mxco_streak( $u ) { return L() ? 0 : 3; }
function mxtr_t( $t ) { return 'wp_mxtr_' . $t; }
// Logbuch
function mxtb_ok() { return true; } function mxtb_ein( $b, $s = null ) { return true; } function mxtb_set() { return array(); }
function mxtb_eintraege() {
	if ( L() ) { return array(); } $o = array();
	for ( $i = 0; $i < 9; $i++ ) { $o[ tag( $i ) ] = array( 'st' => 3 + $i % 3, 'en' => 3, 'tx' => 'Text', 'f' => array( 'ern_m' => array( array( 'kc' => 600 + 20 * $i, 'ep' => 40, 'kh' => 12, 'fe' => 45 ), array( 'it' => array( array( 'id' => 'ei', 'm' => 2, 'e' => 'st' ) ) ) ), 'sp_m' => $i % 3 ? array() : array( array( 'a' => 'Krafttraining', 'm' => 40, 'kc' => 200 ), array( 'a' => 'Spazieren', 'm' => 25 ) ) ) ); }
	return $o;
}
function mxtb_muster() { return L() ? '' : '<h3>📊 Auswertung</h3><p>An Tagen mit Sport ist deine Energie höher.</p>'; }
function mxln_lichtblicke( $u, $e, $limit = 400 ) { if ( L() ) { return array(); } $o = array(); for ( $i = 0; $i < 9; $i++ ) { $o[] = array( 'd' => tag( $i ), 'z' => '', 't' => 'Lichtblick Nummer ' . ( $i + 1 ) ); } return $o; }
function mxln_weg( $u ) {
	$tep = array(); for ( $i = 83; $i >= 0; $i-- ) { $tep[] = $i < 3 ? null : array( 'd' => tag( $i - 3 ), 'l' => 'Mo ' . $i, 'st' => L() ? 0 : ( $i % 6 ), 'en' => 3, 'sl' => 3 ); }
	$lb = mxln_lichtblicke( $u, array() );
	return array( 'tep' => $tep, 'z' => array( 'tage' => L() ? 0 : 41, 'serie' => L() ? 0 : 5, 'st7' => L() ? null : 3.8, 'en7' => L() ? null : 3.2, 'tb' => L() ? 0 : 17, 'lb' => count( $lb ) ), 'glas' => array( 'n' => count( $lb ), 'l' => $lb ) );
}
function mxln_zyklus( $t ) { return L() ? null : 'Zyklustag 12 · Eisprung-Phase'; } function mxln_zy_hg_auswertung( $s ) { return L() ? '' : '<p>An Tag 24 bis 27 war oft „Der Wütende“ im Hintergrund da.</p>'; }
// Ernährung
function mxlm_rechne( $it ) { return array( '_ohne' => 0, 'en' => 310.0, 'pr' => 26.0, 'kh' => 2.0, 'ft' => 22.0 ); }
function mxlm_bedarf( $s = null ) { return array( 'w' => array( 'en' => 1800.0, 'pr' => 106.0, 'kh' => 50.0, 'ft' => 125.0 ) ); }
// Selbsterkenntnis und Matrix
function mxbn_stufen() { return array( 'fremd', 'erkannt', 'versöhnt', 'geführt', 'frei' ); } function mxbn_luecken() { return array( 'davor' => 'Bewusst gewählt', 'mitten' => 'Beim Wechsel', 'danach' => 'Nach dem Wechsel' ); }
function mxbn_weg( $u ) { $wo = array(); for ( $i = 0; $i < 8; $i++ ) { $wo[] = array( 'l' => ( 2 + $i ) . '.11.', 'danach' => L() ? 0 : 5 - $i % 4, 'mitten' => L() ? 0 : 2, 'davor' => L() ? 0 : $i, 'ohne' => L() ? 0 : 1 ); } return array( 'wo' => $wo, 'z' => array( 'a' => L() ? 0 : 64, 's' => 9, 't' => 2 ), 'trig' => L() ? 0 : 6, 'gs' => L() ? 0 : 4, 'gesp' => L() ? 0 : 2, 'st' => L() ? array( 16, 0, 0, 0, 0 ) : array( 7, 5, 3, 1, 0 ) ); }
function mxbn_rs_arten() { return array( array( 'k' => 's', 'n' => 'Reality Switch' ), array( 'k' => 'r', 'n' => 'Realitätsbruch' ), array( 'k' => 'b', 'n' => 'Bewusstseinsbruch' ) ); }
function mxbn_rs_ueb( $u ) { if ( L() ) { return array( 'n' => array( 't' => 0, 's' => 0, 'r' => 0, 'b' => 0 ), 'wo' => 0, 'l' => array() ); } $l = array(); for ( $i = 0; $i < 7; $i++ ) { $l[] = array( 'ts' => 1, 'd' => '1' . $i . '.11.2026', 'z' => '10:00', 'a' => array( 's', 'r', 'b' )[ $i % 3 ], 'w' => 'Ort', 't' => 'Der Schlüssel lag plötzlich woanders, Nummer ' . $i ); } return array( 'n' => array( 't' => 2, 's' => 6, 'r' => 3, 'b' => 2 ), 'wo' => 4, 'l' => $l ); }
function mxbo_css() { return ''; } function mxbo_bal( $h ) { return $h; }
function mxbo_auswertung_html( $u, $g = 'a' ) { if ( L() ) { return ''; } return 'a' === $g ? '<div id="mxbo-aus-in"><div class="mxbo-ap"><button type="button" data-act="aus" data-p="w" data-o="0" class="on">Woche</button><button type="button" data-act="aus" data-p="m" data-o="0">Monat</button></div><h3>Deine häufigsten Aspekte</h3><p>Der Helfer 12</p></div>' : '<h3>Letzte 7 Tage</h3><p>Insgesamt: 11 Reality Switches</p>'; }
function mxbo_t_aus_html( $u ) { return L() ? '' : '<h3>Was dich auslöst</h3><p>Kritik 3</p>'; }
function mxbo_alle( $u ) { return L() ? array() : array( array( 'k' => 'a' ), array( 'k' => 'a' ), array( 'k' => 's' ), array( 'k' => 't' ) ); }
// Nachtlabor
function mxnn_weg( $u ) { $b = array(); for ( $i = 27; $i >= 0; $i-- ) { $b[] = array( 'l' => $i . '.', 's' => L() ? '' : array( 'e', 'e', 'n', '', 'k', 'e', '' )[ $i % 7 ] ); } return array( 'z' => array( 'er' => L() ? 0 : 37, 'klar' => L() ? 0 : 3, 'prae' => 2, 'astral' => 1, 'jetzt' => 4, 'quote' => 63 ), 'band' => $b ); }
function mxnl_kurve_html() { return L() ? '' : '<section class="mxbo-sec"><div class="sh">📈 Deine Traumkurve</div><div class="sb"><p>Kurve</p></div></section>'; }
// Ruhepol
function mxst_voll() { return ! L(); } function mxst_daten( $u ) { return L() ? array() : array( 'wert' => 62 ); } function mxfz_ruhepol( $u ) { return L() ? '' : '<div class="mxst-card"><h3>Ruhepol-Wert</h3><p>62 von 100</p></div>'; }

// Die echten Abzeichen aus modules/49-tag.php (nur diese eine Funktion)
preg_match( '/^function mxtg_abzeichen\(.*?^}/ms', file_get_contents( $d . 'modules/49-tag.php' ), $am ); eval( $am[0] );
require $d . 'modules/116-fortschritt-neu.php';

$uid = 1; $ks = mxfn_kacheln( $uid ); $seite = mxfn_html( $uid );
// Aufbau
p( false !== strpos( $seite, 'Auf einen Blick' ), '„Auf einen Blick“ fehlt' );
p( 4 === substr_count( explode( 'class="mxfn-2"', $seite )[0], '<i aria-hidden="true">' ), '„Auf einen Blick“ muss genau vier Zahlen zeigen' );
p( false === strpos( $seite, 'Statistik' ) && false === strpos( $seite, 'Meine Reise' ) && false === strpos( $seite, 'Meine Übungen' ) && false === strpos( $seite, 'Dankbarkeit' ), 'alte Kachelnamen dürfen nicht mehr vorkommen' );
$soll = L() ? array( 'tag', 'level', 'woche', 'challenge', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax' ) : array( 'tag', 'level', 'woche', 'challenge', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax', 'ruhepol' );
p( array_keys( $ks ) === $soll, 'Kacheln oder Reihenfolge stimmen nicht: ' . implode( ',', array_keys( $ks ) ) );
$farben = array_map( function ( $x ) { return strtolower( $x[3] ); }, $ks );
p( count( array_unique( $farben ) ) === count( $farben ), 'jede Kachel braucht ihre eigene Farbe' );
p( ! in_array( '#7c5cff', $farben, true ), 'das Lila der Erklärkachel darf bei keiner Kachel vorkommen' );
p( substr_count( $seite, 'class="mxfn-k"' ) + substr_count( $seite, 'class="mxfn-k br"' ) === count( $ks ), 'für jede Kachel ein Knopf' );
p( false === strpos( $seite, '<a class="mxfn-k' ), 'Kacheln öffnen Karten, keine Links auf andere Seiten' );
p( ( count( $ks ) % 2 ) === substr_count( $seite, 'mxfn-k br' ), 'bei ungerader Zahl ist die letzte Kachel breit' );
// Jede Karte hat Inhalt und zeigt nie eine nackte Adresse
foreach ( $ks as $k => $x ) { $h = mxfn_karte( $uid, $k ); p( '' !== trim( wp_strip_all_tags( $h ) ), 'Karte ' . $k . ' ist leer' ); p( 0 !== strpos( trim( wp_strip_all_tags( $h ) ), 'http' ), 'Karte ' . $k . ' zeigt eine Adresse statt Inhalt' ); }
p( '' === mxfn_karte( $uid, 'gibtesnicht' ), 'unbekannte Karte muss leer sein' );
// Alte Links
foreach ( array( 'stat' => 'tag', 'reise' => 'level', 'dank' => 'logbuch', 'beobachter' => 'selbst', 'traum' => 'nacht', 'uebungen' => 'relax', 'atmen' => 'relax', 'matrix' => 'matrix', 'woche' => 'woche' ) as $alt => $neu ) { p( $neu === mxfn_alias( $alt ), 'alter Link k=' . $alt . ' muss bei ' . $neu . ' landen' ); }
$_GET['k'] = 'stat'; p( false !== strpos( mxfn_html( $uid ), 'data-auf="tag"' ), 'k=stat öffnet nicht Mein Tag & Serie' ); unset( $_GET['k'] );
if ( ! L() ) {
	// Mein Tag: gleiche Zählung wie in „Mein Tag“ (7 Punkte, 5 erledigt)
	$t = mxfn_karte( $uid, 'tag' ); p( false !== strpos( $t, '5 von 7 erledigt' ), 'Mein Tag muss 5 von 7 zeigen (wie in Mein Tag)' ); p( false === strpos( $t, 'Zeile, die nicht zählt' ), 'ausgenommene Zeile darf nicht in der Liste stehen' );
	p( 1 === substr_count( $t, 'in Folge' ), 'die Serie steht in der Karte nur einmal' ); p( 3 === substr_count( $t, 'class="mxfn-tp"' ), 'drei Reiter: Heute, 7 Tage, Insgesamt' );
	p( false !== strpos( $t, 'Ernährung' ) && false !== strpos( $t, 'Sport' ) && false !== strpos( $t, 'Lichtblicke' ), 'Insgesamt nennt auch Ernährung, Sport und Lichtblicke' );
	// Logbuch mit Lichtblick-Glas, Sport, Zyklus
	$l = mxfn_karte( $uid, 'logbuch' ); foreach ( array( 'Lichtblick-Glas', 'Sport in 30 Tagen', 'Zyklustag 12', 'Was fällt auf?', 'mxfn-tep', 'Weitere Lichtblicke' ) as $w ) { p( false !== strpos( $l, $w ), 'Logbuch-Karte: „' . $w . '“ fehlt' ); }
	p( 84 === substr_count( explode( '</div>', explode( 'mxfn-tep">', $l )[1] )[0], '<i' ), 'Farbteppich braucht 84 Felder (12 Wochen)' );
	// Ernährung
	$e = mxfn_karte( $uid, 'essen' ); p( false !== strpos( $e, 'Tag für Tag' ) && false !== strpos( $e, 'Ziel 1.800 kcal' ) && false !== strpos( $e, 'höchstens 50 g' ), 'Ernährung: Durchschnitt gegen Tagesziel fehlt' ); p( 7 === substr_count( $e, '<tr><td>' ), 'Ernährung zeigt die letzten 7 eingetragenen Tage' );
	$tg = mxfn_essen_tag( array( 'ern_m' => array( array( 'kc' => 600, 'ep' => 40, 'kh' => 12, 'fe' => 45 ), array( 'it' => array( 1 ) ) ) ) ); p( 910.0 === $tg['en'] && 66.0 === $tg['pr'], 'Tageswerte der Ernährung falsch gerechnet' );
	// Selbsterkenntnis, Matrix, Nachtlabor
	$s = mxfn_karte( $uid, 'selbst' ); foreach ( array( 'Rad der Aspekte in Stufen', 'Vom Mitspieler zum Beobachter', 'Aspekte im Detail', 'Trigger im Detail', 'Bewusst gewählt' ) as $w ) { p( false !== strpos( $s, $w ), 'Selbsterkenntnis: „' . $w . '“ fehlt' ); }
	$m = mxfn_karte( $uid, 'matrix' ); foreach ( array( 'Realitätsbruch', 'Bewusstseinsbruch', 'Deine letzten Einträge', 'Reality Switch im Detail' ) as $w ) { p( false !== strpos( $m, $w ), 'Matrix: „' . $w . '“ fehlt' ); } p( 5 === substr_count( $m, 'Der Schlüssel lag' ), 'Matrix zeigt die letzten 5 Einträge' );
	$n = mxfn_karte( $uid, 'nacht' ); p( 28 === substr_count( explode( '</div>', explode( 'mxfn-28">', $n )[1] )[0], '<i' ), 'Nachtlabor: 28 Nächte' ); p( false !== strpos( $n, 'Traumkurve und was wirkt' ), 'Nachtlabor: Traumkurve fehlt' );
	$r = mxfn_karte( $uid, 'relax' ); p( false !== strpos( $r, 'BOLT' ) && false !== strpos( $r, 'Reality Check' ) && false === strpos( $r, 'Meine Übungen' ), 'Relax & Atmen: BOLT und Zähler zusammen, ohne alte Überschrift' );
	$v = mxfn_karte( $uid, 'level' ); p( false !== strpos( $v, 'Level 3' ) && false !== strpos( $v, 'So bekommst du Punkte' ), 'Level-Karte unvollständig' );
	$wo = mxfn_karte( $uid, 'woche' ); p( false !== strpos( $wo, '7 / 52' ) && 52 === substr_count( explode( 'mxfn-wo">', $wo )[1], '<span' ), '52 Wochen: Woche 7 von 52 und alle 52 Wochen' );
} else {
	// Neues Mitglied: freundliche Hinweise statt leerer Karten, nichts stürzt ab
	p( false !== strpos( $seite, 'ersten Eintrag' ), 'neue Mitglieder brauchen einen Hinweis in der Erklärkachel' );
	foreach ( array( 'tag', 'woche', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax' ) as $k ) { p( false !== strpos( mxfn_karte( $uid, $k ), 'mxfn-leer' ), 'leeres Konto: Karte ' . $k . ' braucht einen Hinweis' ); }
}
// Neue Abzeichen: Träume, Ernährung, Lichtblicke; Ruhepol nur für Menschen mit Ruhepol
$w0 = array_fill_keys( array( 'tage', 'karten', 'checkins', 'serie_max', 'reality', 'bewusst', 'atem', 'meditation', 'dankbarkeit', 'asp', 'rs', 'trigger', 'glaub', 'gef', 'gef_kl', 'nacht', 'likes' ), 0 );
$name = function ( $w ) { $o = array(); foreach ( mxtg_abzeichen( $w ) as $x ) { $o[ $x[1] ] = (bool) $x[3]; } return $o; };
$a1 = $name( $w0 + array( 'traeume' => 12, 'essen' => 7, 'licht' => 9, 'ruhepol' => 60, 'ruhepol_da' => true ) ); $a0 = $name( $w0 );
p( true === ( $a1['10 Träume'] ?? null ) && false === ( $a1['50 Träume'] ?? null ), 'Abzeichen Träume stimmt nicht' );
p( true === ( $a1['7 Tage Ernährung'] ?? null ) && false === ( $a1['10 Lichtblicke'] ?? null ), 'Abzeichen Ernährung oder Lichtblicke stimmt nicht' );
p( true === ( $a1['50 Ruhepol-Übungen'] ?? null ) && ! isset( $a0['10 Ruhepol-Übungen'] ), 'Ruhepol-Abzeichen nur mit Ruhepol' );
p( isset( $a0['Erste Karte'], $a0['10 Likes'] ) && count( $a1 ) === count( $a0 ) + 3, 'bestehende Abzeichen müssen bleiben' );
// Für den Browser: Seite und Karten als Datei
if ( ! empty( $argv[1] ) && 'leer' !== $argv[1] ) {
	$karten = array(); foreach ( $ks as $k => $x ) { $karten[ $k ] = mxfn_karte( $uid, $k ); }
	file_put_contents( $argv[1], '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;padding:14px;font-family:system-ui,sans-serif;background:#f4f2fb}h2,h3,h4{font-family:inherit}</style></head><body><div class="mxk">' . $seite . '</div></body></html>' );
	file_put_contents( $argv[1] . '.json', json_encode( $karten, JSON_UNESCAPED_UNICODE ) );
}
echo $f ? "FEHLER (" . count( $f ) . " von $z):\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK (Mein Fortschritt" . ( L() ? ', leeres Konto' : '' ) . ", $z Prüfungen)\n"; exit( $f ? 1 : 0 );
