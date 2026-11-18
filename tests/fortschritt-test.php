<?php
/**
 * Feste Prüfung für „Mein Fortschritt“ (modules/116-fortschritt-neu.php). Aufruf: php tests/fortschritt-test.php
 * Läuft ohne WordPress. Prüft: „Auf einen Blick“, die Kacheln (jede in eigener Farbe, kein Lila, Reihenfolge), dass jede Karte Inhalt hat,
 * Meine Bereiche, den Vergleich zur Vorwoche, was oft offen bleibt, Balken zum nächsten Abzeichen, Rückblick je Woche, was dir guttut,
 * was bei der Ernährung zu kurz kommt, Meine Zähler (ohne Atmen und Meditieren), Academy, alte Links, leere Konten und die Abzeichen.
 * Mit einem Dateinamen als Argument wird die Seite samt Karten als HTML abgelegt (für die Prüfung im Browser):
 *   php tests/fortschritt-test.php /tmp/fort.html [leer]
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
$d = dirname( __DIR__ ) . '/'; $f = array(); $z = 0;
function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
define( 'ABSPATH', '/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['LEER'] = in_array( 'leer', $argv, true ); $GLOBALS['JETZT'] = gmmktime( 10, 0, 0, 11, 18, 2026 );
function L() { return $GLOBALS['LEER']; }
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; } function current_user_can( $c ) { return true; }
function add_action() {} function add_filter() {} function add_shortcode() {} function apply_filters( $n, $v ) { return $v; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_json_encode( $x ) { return json_encode( $x, JSON_UNESCAPED_UNICODE ); }
function wp_create_nonce( $a ) { return 'nonce'; } function admin_url( $p = '' ) { return 'http://x.test/wp-admin/' . $p; }
function wp_date( $fm, $t = null ) { $t = null === $t ? $GLOBALS['JETZT'] : $t; $s = gmdate( $fm, $t ); return strtr( $s, array( 'November' => 'November', 'October' => 'Oktober' ) ); }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['TR'][ $k ] ?? false; } function set_transient( $k, $v, $t = 0 ) { $GLOBALS['TR'][ $k ] = $v; return true; } function wp_doing_ajax() { return false; }
function mxco_url( $a = array() ) { return 'http://x.test/community/' . ( $a ? '?' . http_build_query( $a ) : '' ); }
class MxfnDb {
	function prepare( $q ) { return $q; } function get_var( $q ) { if ( L() ) { return 0; } return false !== strpos( $q, 'DISTINCT tag' ) ? 5 : 37; }
	// Tage mit Eintrag: Nachtlabor an 12 der letzten 30 Tage, 52 Wochen an 7
	function get_col( $q ) { if ( L() ) { return array(); } $o = array(); foreach ( false !== strpos( $q, 'mxtr' ) ? array( 0, 1, 2, 3, 5, 6, 8, 10, 12, 15, 20, 25, 33, 35, 41 ) : array( 0, 1, 2, 4, 5, 9, 12, 13, 14 ) as $n ) { $o[] = tag( $n ); } return $o; }
	function get_results( $q ) { if ( L() || false === strpos( $q, 'mxtr' ) ) { return array(); } $o = array(); foreach ( array( 0 => 'traum', 1 => 'klar', 2 => 'traum', 3 => 'nichts', 5 => 'traum', 6 => 'traum', 8 => 'nichts', 10 => 'traum', 33 => 'traum', 35 => 'nichts', 41 => 'nichts', 70 => 'klar', 100 => 'traum' ) as $n => $a ) { $o[] = (object) array( 'tag' => tag( $n ), 'art' => $a ); } return $o; }
}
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
function mxz_liste() { return array( 'reality' => array( 'slug' => 'reality', 'art' => 'tipp', 'icon' => '👁', 'titel' => 'Reality Check', 'ziel' => 10 ), 'bewusst' => array( 'slug' => 'bewusst', 'art' => 'tipp', 'icon' => '🌟', 'titel' => 'Bewusst geworden', 'ziel' => 10 ), 'dankbarkeit' => array( 'slug' => 'dankbarkeit', 'art' => 'tipp', 'icon' => '🙏', 'titel' => 'Dankbarkeit', 'ziel' => 3 ), 'meditation' => array( 'slug' => 'meditation', 'art' => 'minuten', 'icon' => '🧘', 'titel' => 'Meditation', 'ziel' => 10 ), 'atem' => array( 'slug' => 'atem', 'art' => 'minuten', 'icon' => '🌬', 'titel' => 'Atmen', 'ziel' => 10 ) ); }
function mxz_c( $s ) { return mxz_liste()[ $s ] ?? null; } function mxz_ziel( $u, $c ) { return (int) $c['ziel']; } function mxz_eigen_c( $u ) { return L() ? null : array( 'slug' => 'eigen', 'titel' => 'Wasser trinken', 'icon' => '💧', 'art' => 'tipp', 'ziel' => 5, 'eigen' => 1 ); }
// Reality Check an 6 der letzten 7 Tage und an 2 der 7 davor, Atmen und Meditation mit Minuten über mehrere Wochen
function mxz_summen( $u, $s, $a, $von ) { if ( L() ) { return array(); } $o = array(); $t = in_array( $s, array( 'atem', 'meditation' ), true ) ? array( 0 => 10, 2 => 15, 9 => 5, 16 => 20, 30 => 10 ) : ( 'reality' === $s ? array( 0 => 12, 1 => 10, 2 => 4, 3 => 11, 5 => 10, 6 => 2, 9 => 3, 12 => 10 ) : array( 1 => 3 ) ); foreach ( $t as $n => $v ) { if ( tag( $n ) >= $von ) { $o[ tag( $n ) ] = $v; } } return $o; }
function mxz_stand( $u, $c ) { $t = array(); for ( $i = 6; $i >= 0; $i-- ) { $t[ tag( $i ) ] = 0; } foreach ( mxz_summen( $u, $c['slug'], 'a', tag( 6 ) ) as $d => $n ) { $t[ $d ] = $n; } return array( 'gesamt' => L() ? 0 : 120, 'heute' => 3, 'woche' => array_sum( $t ), 'serie' => L() ? 0 : 4, 'tage' => $t ); }
function mxat_bolt( $u ) { if ( L() ) { return array(); } $o = array(); foreach ( array( 40 => 14, 30 => 17, 20 => 16, 10 => 21, 1 => 24 ) as $n => $v ) { $o[] = array( 'ts' => $GLOBALS['JETZT'] - $n * 86400, 'v' => $v ); } return $o; }
// Academy: zwei Bereiche, 3 von 5 und 0 von 4 Lektionen
function mxacd_sichtbar() { return true; } function mxacd_erledigt( $u = 0 ) { return L() ? array() : array( 'traeume:a', 'traeume:b', 'traeume:c' ); }
function mxacd_bereiche() { $l = function ( $n ) { $o = array(); foreach ( array_slice( array( 'a', 'b', 'c', 'd', 'e' ), 0, $n ) as $i ) { $o[] = array( 'id' => $i, 't' => 'Lektion ' . strtoupper( $i ) ); } return array( array( 'Grundkurs', $o ) ); }; return array( 'traeume' => array( 'slug' => 'traeume', 'icon' => '🌙', 'titel' => 'Träume', 'gruppen' => $l( 5 ) ), 'astral' => array( 'slug' => 'astral', 'icon' => '🚀', 'titel' => 'Astralreisen', 'gruppen' => $l( 4 ) ) ); }
function mxacd_lektionen( $b ) { return $b['gruppen'][0][1]; } function mxacd_zaehle( $b, $er ) { $n = 0; foreach ( mxacd_lektionen( $b ) as $l ) { if ( in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { $n++; } } return array( $n, count( mxacd_lektionen( $b ) ) ); }
function mxacd_naechste( $b, $er ) { foreach ( mxacd_lektionen( $b ) as $l ) { if ( ! in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { return $l; } } return null; }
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
	for ( $i = 30; $i < 45; $i += 3 ) { $o[ tag( $i ) ] = array( 'st' => 2, 'en' => 2, 'tx' => 'Text', 'f' => array( 'ko_schlaf' => 2, 'ko_besch' => array( 'Kopfschmerz', 'Rücken' ) ) ); }
	for ( $i = 0; $i < 9; $i++ ) { $o[ tag( $i ) ] = array( 'st' => 3 + $i % 3, 'en' => 3, 'tx' => 'Text', 'f' => array( 'ko_schlaf' => 4, 'ko_besch' => $i < 2 ? array( 'Kopfschmerz' ) : array(), 'ern_m' => array( array( 'kc' => 600 + 20 * $i, 'ep' => 40, 'kh' => 12, 'fe' => 45 ), array( 'it' => array( array( 'id' => 'ei', 'm' => 2, 'e' => 'st' ) ) ) ), 'sp_m' => $i % 3 ? array() : array( array( 'a' => 'Krafttraining', 'm' => 40, 'kc' => 200 ), array( 'a' => 'Spazieren', 'm' => 25 ) ) ) ); }
	return $o;
}
function mxtb_muster() { return L() ? '' : '<h3>📊 Auswertung</h3><p>An Tagen mit Sport ist deine Energie höher.</p>'; }
function mxtb_muster_daten() { if ( L() ) { return array( 'vergleich' => array() ); } return array( 'vergleich' => array( array( 'txt' => 'Praxis: Meditation', 'd_st' => 0.7, 'd_en' => 0.3, 'mit' => array( 0, 0, 9 ), 'ohne' => array( 0, 0, 12 ) ), array( 'txt' => 'Sport', 'd_st' => 0.2, 'd_en' => 0.9, 'mit' => array( 0, 0, 6 ), 'ohne' => array( 0, 0, 14 ) ), array( 'txt' => 'Ernährung: Ungesunde Kohlenhydrate', 'd_st' => -0.5, 'd_en' => -0.8, 'mit' => array( 0, 0, 5 ), 'ohne' => array( 0, 0, 15 ) ), array( 'txt' => 'Kaum Unterschied', 'd_st' => 0.1, 'd_en' => -0.1, 'mit' => array( 0, 0, 5 ), 'ohne' => array( 0, 0, 5 ) ) ) ); }
function mxln_lichtblicke( $u, $e, $limit = 400 ) { if ( L() ) { return array(); } $o = array(); for ( $i = 0; $i < 9; $i++ ) { $o[] = array( 'd' => tag( $i ), 'z' => '', 't' => 'Lichtblick Nummer ' . ( $i + 1 ) ); } return $o; }
function mxln_weg( $u ) {
	$tep = array(); for ( $i = 83; $i >= 0; $i-- ) { $tep[] = $i < 3 ? null : array( 'd' => tag( $i - 3 ), 'l' => 'Mo ' . $i, 'st' => L() ? 0 : ( $i % 6 ), 'en' => 3, 'sl' => 3 ); }
	$lb = mxln_lichtblicke( $u, array() );
	return array( 'tep' => $tep, 'z' => array( 'tage' => L() ? 0 : 41, 'serie' => L() ? 0 : 5, 'st7' => L() ? null : 3.8, 'en7' => L() ? null : 3.2, 'tb' => L() ? 0 : 17, 'lb' => count( $lb ) ), 'glas' => array( 'n' => count( $lb ), 'l' => $lb ) );
}
function mxln_zyklus( $t ) { return L() ? null : 'Zyklustag 12 · Eisprung-Phase'; } function mxln_zy_hg_auswertung( $s ) { return L() ? '' : '<p>An Tag 24 bis 27 war oft „Der Wütende“ im Hintergrund da.</p>'; }
// Ernährung
// Magnesium kommt zu kurz (Essen 100 + Supplement 80 von 400), Vitamin C reicht (250 von 200), Zink erst mit dem Supplement
function mxlm_rechne( $it ) { return array( '_ohne' => 0, 'en' => 310.0, 'pr' => 26.0, 'kh' => 2.0, 'ft' => 22.0, 'mg' => 100.0, 'vc' => 250.0, 'zn' => 5.0 ); }
function mxlm_mittel_summe( $f, $s ) { return array( 'mg' => 80.0, 'zn' => 15.0 ); }
function mxlm_bedarf( $s = null ) { return array( 'w' => array( 'en' => 1800.0, 'pr' => 106.0, 'kh' => 50.0, 'ft' => 125.0 ), 'mn' => array( 'pr' => 60.0 ) ); }
function mxlm_stoffe_fuer( $s = null ) { return array( 'en' => array( 'Energie', 'kcal', 1800, 'm', 1, '', null, 0 ), 'mg' => array( 'Magnesium', 'mg', 400, 's', 1, '', null, 400 ), 'vc' => array( 'Vitamin C', 'mg', 200, 'v', 1, '', null, 200 ), 'zn' => array( 'Zink', 'mg', 15, 's', 1, '', null, 15 ), 'zk' => array( 'davon Zucker', 'g', 25, 'm', 1, 'max', null, 0 ) ); }
// Selbsterkenntnis und Matrix
function mxbn_stufen() { return array( 'fremd', 'erkannt', 'versöhnt', 'geführt', 'frei' ); } function mxbn_luecken() { return array( 'davor' => 'Bewusst gewählt', 'mitten' => 'Beim Wechsel', 'danach' => 'Nach dem Wechsel' ); }
function mxbn_weg( $u ) { $wo = array(); for ( $i = 0; $i < 8; $i++ ) { $wo[] = array( 'l' => ( 2 + $i ) . '.11.', 'danach' => L() ? 0 : 5 - $i % 4, 'mitten' => L() ? 0 : 2, 'davor' => L() ? 0 : $i, 'ohne' => L() ? 0 : 1 ); } return array( 'wo' => $wo, 'z' => array( 'a' => L() ? 0 : 64, 's' => 9, 't' => 2 ), 'trig' => L() ? 0 : 6, 'gs' => L() ? 0 : 4, 'gesp' => L() ? 0 : 2, 'st' => L() ? array( 16, 0, 0, 0, 0 ) : array( 7, 5, 3, 1, 0 ) ); }
function mxbn_sl_ueb( $u ) { if ( L() ) { return array(); } $o = array(); foreach ( array( 1 => 'Der Helfer', 2 => 'Der Helfer', 3 => 'Der Streber', 5 => 'Der Helfer', 35 => 'Der Streber', 36 => 'Der Streber', 40 => 'Der Streber', 41 => 'Der Helfer' ) as $n => $w ) { $o[] = array( 'ts' => $GLOBALS['JETZT'] - $n * 86400, 'ob' => $w ); } return $o; }
function mxbn_rs_arten() { return array( array( 'k' => 's', 'n' => 'Reality Switch' ), array( 'k' => 'r', 'n' => 'Realitätsbruch' ), array( 'k' => 'b', 'n' => 'Bewusstseinsbruch' ) ); }
function mxbn_rs_ueb( $u ) { if ( L() ) { return array( 'n' => array( 't' => 0, 's' => 0, 'r' => 0, 'b' => 0 ), 'wo' => 0, 'l' => array() ); } $l = array(); for ( $i = 0; $i < 7; $i++ ) { $l[] = array( 'ts' => $GLOBALS['JETZT'] - $i * 3 * 86400, 'y' => '2026', 'm' => '11', 'd' => '1' . $i . '.11.2026', 'z' => $i % 2 ? '19:30' : '08:10', 'a' => array( 's', 'r', 'b' )[ $i % 3 ], 'w' => 'Ort', 't' => 'Der Schlüssel lag plötzlich woanders, Nummer ' . $i ); } return array( 'n' => array( 't' => 2, 's' => 6, 'r' => 3, 'b' => 2 ), 'wo' => 4, 'l' => $l ); }
function mxbo_css() { return ''; } function mxbo_bal( $h ) { return $h; }
function mxbo_auswertung_html( $u, $g = 'a' ) { if ( L() ) { return ''; } return 'a' === $g ? '<div id="mxbo-aus-in"><div class="mxbo-ap"><button type="button" data-act="aus" data-p="w" data-o="0" class="on">Woche</button><button type="button" data-act="aus" data-p="m" data-o="0">Monat</button></div><h3>Deine häufigsten Aspekte</h3><p>Der Helfer 12</p></div>' : '<h3>Letzte 7 Tage</h3><p>Insgesamt: 11 Reality Switches</p>'; }
function mxbo_t_aus_html( $u ) { return L() ? '' : '<h3>Was dich auslöst</h3><p>Kritik 3</p>'; }
function mxbo_alle( $u ) { if ( L() ) { return array(); } $o = array(); foreach ( array( 0, 1, 2, 3, 5, 9, 20 ) as $n ) { $o[] = array( 'k' => 'a', 'ts' => $GLOBALS['JETZT'] - $n * 86400 ); } foreach ( array( 4, 18 ) as $n ) { $o[] = array( 'k' => 's', 'ts' => $GLOBALS['JETZT'] - $n * 86400 ); } $o[] = array( 'k' => 't', 'ts' => $GLOBALS['JETZT'] - 50 * 86400 ); return $o; }
// Nachtlabor
function mxnn_weg( $u ) { $b = array(); for ( $i = 27; $i >= 0; $i-- ) { $b[] = array( 'l' => $i . '.', 's' => L() ? '' : array( 'e', 'e', 'n', '', 'k', 'e', '' )[ $i % 7 ] ); } return array( 'z' => array( 'er' => L() ? 0 : 37, 'klar' => L() ? 0 : 3, 'prae' => 2, 'astral' => 1, 'jetzt' => 4, 'quote' => 63 ), 'band' => $b, 'tw' => L() ? array() : array( array( 'MILD', 4, 6, 'Klartraum' ), array( 'Nur einmal', 1, 1, 'Klartraum' ) ), 'int' => array( 'l' => L() ? array() : array( array( 'Ich erinnere mich an meine Träume', 5, 6, '' ) ) ) ); }
function mxnl_kurve_html() { return L() ? '' : '<section class="mxbo-sec"><div class="sh">📈 Deine Traumkurve</div><div class="sb"><p>Kurve</p></div></section>'; }
// Ruhepol
function mxst_voll() { return ! L(); } function mxst_daten( $u ) { return L() ? array() : array( 'wert' => 62 ); } function mxfz_ruhepol( $u ) { return L() ? '' : '<div class="mxst-card"><h3>Ruhepol-Wert</h3><p>62 von 100</p></div>'; }

if ( ! L() ) {
	$GLOBALS['M']['mxbo_gs'] = array( array( 'pol' => 'pos', 't' => 'Ich darf' ), array( 'pol' => 'neg', 't' => 'Ich muss', 'n' => 'Ich darf wählen' ), array( 'pol' => 'neg', 't' => 'Ich kann nicht', 'n' => '' ), array( 'pol' => '', 't' => 'offen' ) );
	$GLOBALS['M']['mxst'] = array( 'done' => array( tag( 1 ) => array( 'a' => 1 ), tag( 9 ) => array( 'a' => 1 ) ) );
	// Mein Tag an 5 früheren Tagen: Atemübung nur an 1 von 5 erledigt, Traum an 5 von 5
	for ( $i = 1; $i <= 5; $i++ ) { $GLOBALS['M']['mxfn_tg'][ tag( $i ) ] = array( 'a' => array( 'Traum eintragen', 1 ), 'd' => array( 'Atemübung', 1 === $i ? 1 : 0 ), 'c' => array( 'Check In', $i <= 3 ? 1 : 0 ) ); }
}
// Die echten Abzeichen aus modules/49-tag.php (nur diese eine Funktion)
preg_match( '/^function mxtg_abzeichen\(.*?^}/ms', file_get_contents( $d . 'modules/49-tag.php' ), $am ); eval( $am[0] );
require $d . 'modules/116-fortschritt-neu.php';

$uid = 1; $ks = mxfn_kacheln( $uid ); $seite = mxfn_html( $uid );
// Aufbau
p( false !== strpos( $seite, 'Auf einen Blick' ), '„Auf einen Blick“ fehlt' );
p( 4 === substr_count( explode( 'class="mxfn-2"', $seite )[0], '<i aria-hidden="true">' ), '„Auf einen Blick“ muss genau vier Zahlen zeigen' );
p( false === strpos( $seite, 'Statistik' ) && false === strpos( $seite, 'Meine Reise' ) && false === strpos( $seite, 'Meine Übungen' ), 'alte Kachelnamen dürfen nicht mehr vorkommen' );
$soll = array( 'bereiche', 'tag', 'level', 'woche', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax', 'zaehler', 'academy', 'ruhepol', 'challenge' ); if ( L() ) { $soll = array_values( array_diff( $soll, array( 'ruhepol' ) ) ); }
p( array_keys( $ks ) === $soll, 'Kacheln oder Reihenfolge stimmen nicht (Meine Bereiche vorne, Wochenchallenge am Ende): ' . implode( ',', array_keys( $ks ) ) );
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
foreach ( array( 'stat' => 'tag', 'reise' => 'level', 'dank' => 'logbuch', 'beobachter' => 'selbst', 'traum' => 'nacht', 'uebungen' => 'zaehler', 'atmen' => 'relax', 'matrix' => 'matrix', 'woche' => 'woche' ) as $alt => $neu ) { p( $neu === mxfn_alias( $alt ), 'alter Link k=' . $alt . ' muss bei ' . $neu . ' landen' ); }
$_GET['k'] = 'stat'; p( false !== strpos( mxfn_html( $uid ), 'data-auf="tag"' ), 'k=stat öffnet nicht Mein Tag & Serie' ); unset( $_GET['k'] );
$zahl = function ( $h, $label ) { return preg_match( '#<b>([^<]*)</b><small>' . preg_quote( $label, '#' ) . '#u', $h, $m ) ? trim( $m[1] ) : null; };
if ( ! L() ) {
	// Aktive Tage je Bereich (Grundlage für Meine Bereiche und den Vergleich)
	$a = mxfn_aktiv( $uid ); $h0 = tag( 0 );
	p( 12 === mxfn_in( $a['nacht'], tag( 29 ), $h0 ) && 3 === mxfn_in( $a['nacht'], tag( 59 ), tag( 30 ) ), 'Nachtlabor: aktive Tage falsch gezählt' );
	p( 9 === mxfn_in( $a['essen'], tag( 29 ), $h0 ) && 7 === mxfn_in( $a['selbst'], tag( 29 ), $h0 ) && 2 === mxfn_in( $a['matrix'], tag( 29 ), $h0 ), 'Ernährung, Selbsterkenntnis oder Matrix: aktive Tage falsch' );
	p( 4 === mxfn_in( $a['relax'], tag( 29 ), $h0 ) && 8 === mxfn_in( $a['zaehler'], tag( 29 ), $h0 ), 'Atmen und Meditieren zählen zu Relax, die übrigen Zähler zu Meine Zähler' );
	// Meine Bereiche
	$b = mxfn_karte( $uid, 'bereiche' ); p( substr_count( $b, 'class="mxfn-br"' ) === 9, 'Meine Bereiche: eine Zeile je Bereich (9)' ); p( 'Nachtlabor' === $zahl( $b, 'Dein stärkster Bereich' ), 'stärkster Bereich muss Nachtlabor sein' );
	p( 1 === preg_match( '#data-geh="nacht".*?<b>12</b><em class="up">#s', $b ), 'Nachtlabor: 12 Tage mit Pfeil nach oben' ); p( strpos( $b, 'data-geh="nacht"' ) < strpos( $b, 'data-geh="matrix"' ), 'Bereiche nach aktiven Tagen sortiert' );
	// Mein Tag & Serie: kein Reiter Heute mehr, Vergleich, was oft offen bleibt
	$t = mxfn_karte( $uid, 'tag' ); p( false === strpos( $t, 'mxfn-tabs' ) && false === strpos( $t, 'von 7 erledigt' ), 'Mein Tag & Serie: der Reiter Heute ist raus' );
	p( false !== strpos( $t, 'mxfn-vg' ) && false !== strpos( $t, 'Die 7 Tage davor' ), 'Mein Tag & Serie: Vergleich zur Vorwoche fehlt' );
	p( 1 === preg_match( '#Das lässt du oft aus.*?Atemübung</span>.*?<b>1 / 5</b>#s', $t ) && 1 === preg_match( '#Das läuft gut.*?Traum eintragen</span>.*?<b>5 / 5</b>#s', $t ), 'was oft offen bleibt und was gut läuft stimmt nicht' );
	p( isset( $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['d'] ) && 0 === $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['d'][1] && 1 === $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['a'][1] && ! isset( $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['st_heute'] ), 'der Stand von heute wird gemerkt (wie in Mein Tag gezählt)' );
	p( false !== strpos( $t, 'Ernährung' ) && false !== strpos( $t, 'Sport' ) && false !== strpos( $t, 'Lichtblicke' ), 'Insgesamt nennt auch Ernährung, Sport und Lichtblicke' );
	// Level: Balken zu den nächsten Abzeichen
	$v = mxfn_karte( $uid, 'level' ); p( false !== strpos( $v, 'Level 3' ) && false !== strpos( $v, 'So bekommst du Punkte' ), 'Level-Karte unvollständig' );
	p( 1 === preg_match( '#Deine nächsten Abzeichen.*?50 Träume</b><small>37 von 50</small>#s', $v ), 'Balken zum nächsten Abzeichen fehlt (37 von 50 Träume)' );
	// 52 Wochen: Rückblick je Woche
	$wo = mxfn_karte( $uid, 'woche' ); p( false !== strpos( $wo, '7 / 52' ) && 52 === substr_count( explode( 'mxfn-wo">', $wo )[1], '<span' ), '52 Wochen: Woche 7 von 52 und alle 52 Wochen' );
	p( false !== strpos( $wo, 'Rückblick' ) && 1 === preg_match( '#Woche 7 · Aufgabe 7</span>.*?<b>3 Tage</b>#s', $wo ), '52 Wochen: Rückblick je Woche fehlt oder zählt falsch' );
	// Logbuch: was dir guttut oben, Monatsvergleich, Beschwerden
	$l = mxfn_karte( $uid, 'logbuch' ); foreach ( array( 'Das tut dir gut', 'Das zieht dich runter', 'Letzte 30 Tage gegen die 30 davor', 'Deine häufigsten Beschwerden', 'Lichtblick-Glas', 'Sport in 30 Tagen', 'Zyklustag 12', 'Alle Zusammenhänge im Detail', 'mxfn-tep', 'Weitere Lichtblicke' ) as $w ) { p( false !== strpos( $l, $w ), 'Logbuch-Karte: „' . $w . '“ fehlt' ); }
	p( strpos( $l, 'Das tut dir gut' ) < strpos( $l, 'mxfn-tep' ), 'Logbuch: „Das tut dir gut“ steht über dem Farbteppich' );
	p( 1 === preg_match( '#mxfn-gs gut"><li><b>Sport</b><small>Energie \+0,9#u', $l ) && 1 === preg_match( '#mxfn-gs acht"><li><b>Ungesunde Kohlenhydrate</b><small>Energie −0,8#u', $l ) && false === strpos( $l, 'Kaum Unterschied' ), 'was guttut und was runterzieht: stärkster Zusammenhang zuerst, Schwaches bleibt weg' );
	p( 1 === preg_match( '#<b>4 <em class="up">▲</em></b><small>Schlaf · davor 2#u', $l ), 'Monatsvergleich Schlaf (4 gegen 2) fehlt' ); p( 1 === preg_match( '#Kopfschmerz</span>.*?<b>2 <em class="up">▼</em>#s', $l ), 'Beschwerden: Kopfschmerz 2 Tage, seltener als davor' );
	p( 84 === substr_count( explode( '</div>', explode( 'mxfn-tep">', $l )[1] )[0], '<i' ), 'Farbteppich braucht 84 Felder (12 Wochen)' );
	// Ernährung: Eiweißziel und was zu kurz kommt
	$e = mxfn_karte( $uid, 'essen' ); p( false !== strpos( $e, 'Tag für Tag' ) && false !== strpos( $e, 'Ziel 1.800 kcal' ) && false !== strpos( $e, 'höchstens 50 g' ), 'Ernährung: Durchschnitt gegen Tagesziel fehlt' ); p( 7 === substr_count( $e, '<tr><td>' ), 'Ernährung zeigt die letzten 7 eingetragenen Tage' );
	p( '7 / 7' === $zahl( $e, 'Tage Eiweißziel erreicht' ), 'Ernährung: Eiweißziel an 7 von 7 Tagen (66 g bei Minimum 60 g)' );
	p( 1 === preg_match( '#regelmäßig zu kurz kommt.*?Magnesium</span>.*?<b>45 %<small>7 / 7 Tage#s', $e ) && false === strpos( $e, 'Vitamin C</span>' ) && false === strpos( $e, 'Zink</span>' ) && false !== strpos( $e, 'Gut versorgt: 2 Stoffe' ), 'zu kurz: nur Magnesium (45 % mit Supplement), Vitamin C und Zink sind versorgt' );
	$tg = mxfn_essen_tag( array( 'ern_m' => array( array( 'kc' => 600, 'ep' => 40, 'kh' => 12, 'fe' => 45 ), array( 'it' => array( 1 ) ) ) ) ); p( 910.0 === $tg['en'] && 66.0 === $tg['pr'] && 100.0 === $tg['alle']['mg'], 'Tageswerte der Ernährung falsch gerechnet' );
	// Selbsterkenntnis
	$s = mxfn_karte( $uid, 'selbst' ); foreach ( array( 'Rad der Aspekte in Stufen', 'Vom Mitspieler zum Beobachter', 'Aspekte im Detail', 'Trigger im Detail', 'Bewusst gewählt', 'Wer am häufigsten am Steuer war', 'Deine Glaubenssätze' ) as $w ) { p( false !== strpos( $s, $w ), 'Selbsterkenntnis: „' . $w . '“ fehlt' ); }
	p( '1' === $zahl( $s, 'Stärkend' ) && '2' === $zahl( $s, 'Bremsend' ) && '1' === $zahl( $s, 'Davon umgewandelt' ) && '1' === $zahl( $s, 'Noch offen' ), 'Glaubenssätze nach stärkend, bremsend, umgewandelt, offen falsch' );
	p( 1 === preg_match( '#Der Helfer</span>.*?<b>3 <em class="up">▲</em>.*?Der Streber</span>.*?<b>1 <em class="dn">▼</em>#s', $s ), 'häufigste Aspekte im Monatsvergleich falsch' );
	// Matrix
	$m = mxfn_karte( $uid, 'matrix' ); foreach ( array( 'Realitätsbruch', 'Bewusstseinsbruch', 'Deine letzten Einträge', 'Reality Switch im Detail', 'Verlauf pro Monat', 'Wann es dir auffällt', 'Worum es am häufigsten ging' ) as $w ) { p( false !== strpos( $m, $w ), 'Matrix: „' . $w . '“ fehlt' ); }
	p( 1 === preg_match( '#Wann es dir auffällt.*?Morgens</span>.*?<b>4</b>.*?Abends</span>.*?<b>3</b>#s', $m ) && 1 === preg_match( '#<b>7</b><i><u style="height:100%"></u></i><small>Nov#', $m ), 'Matrix: Tageszeiten oder Monatsverlauf falsch' );
	// Nachtlabor
	$n = mxfn_karte( $uid, 'nacht' ); p( 28 === substr_count( explode( '</div>', explode( 'mxfn-28">', $n )[1] )[0], '<i' ), 'Nachtlabor: 28 Nächte' ); p( false !== strpos( $n, 'Traumkurve und alle Zusammenhänge' ), 'Nachtlabor: Traumkurve fehlt' );
	p( 1 === preg_match( '#Was bei dir wirkt.*?Ich erinnere mich an meine Träume</span>.*?<b>5 / 6</b>.*?MILD</span>.*?<b>4 / 6</b>#s', $n ) && false === strpos( $n, 'Nur einmal' ), 'Was wirkt: Intention 5 von 6 vor Technik 4 von 6, einmalige Versuche bleiben weg' );
	p( strpos( $n, 'Was bei dir wirkt' ) < strpos( $n, 'Letzte 28 Nächte' ), 'Nachtlabor: „Was bei dir wirkt“ steht oben' );
	p( '75 %' === $zahl( $n, 'Nächte erinnert (30 Tage)' ), 'Nachtlabor: die Quote oben muss dieselbe sein wie im Monatsvergleich' );
	p( 1 === preg_match( '#<b>75 % <em class="up">▲</em></b><small>Nächte erinnert · davor 33 %#u', $n ) && false !== strpos( $n, 'Träume pro Monat' ) && false !== strpos( $n, 'Klarträume und Astralreisen pro Monat' ), 'Nachtlabor: Erinnerungsquote (75 % gegen 33 %) oder Monatsverlauf fehlt' );
	// Relax & Atmen: BOLT Start gegen heute, Minuten, keine Zähler mehr
	$r = mxfn_karte( $uid, 'relax' ); p( '24 s' === $zahl( $r, 'BOLT heute' ) && '14 s' === $zahl( $r, 'BOLT am Start' ) && false !== strpos( $r, 'ein Plus von 10 Sekunden' ), 'BOLT: Start 14 s gegen heute 24 s fehlt' );
	p( false !== strpos( $r, 'Atem-Minuten pro Woche' ) && false !== strpos( $r, 'Meditations-Minuten pro Woche' ) && false === strpos( $r, 'Reality Check' ) && '25 Min.' === $zahl( $r, 'Atmen (7 Tage)' ), 'Relax & Atmen: nur BOLT, Atmen und Meditation, 25 Minuten in 7 Tagen' );
	// Meine Zähler
	$zk = mxfn_karte( $uid, 'zaehler' ); p( 4 === substr_count( $zk, 'class="mxfn-zk"' ) && false === strpos( $zk, 'Meditation' ) && false === strpos( $zk, 'Atmen</h4>' ) && false !== strpos( $zk, 'Wasser trinken' ), 'Meine Zähler: Reality Check, Bewusst, Dankbarkeit, eigener Zähler; ohne Atmen und Meditation' );
	p( 1 === preg_match( '#Reality Check</h4>.*?<b>4 / 7</b><small>Tagesziel 10 erreicht#s', $zk ), 'Reality Check: Tagesziel an 4 von 7 Tagen erreicht' );
	// Academy
	$ac = mxfn_karte( $uid, 'academy' ); p( '3 / 9' === $zahl( $ac, 'Lektionen gelesen' ) && false !== strpos( $ac, '3 von 5 Lektionen' ) && false !== strpos( $ac, '0 von 4 Lektionen' ) && false !== strpos( $ac, 'Lektion D' ), 'Academy: 3 von 9, je Bereich und nächste Lektion' );
} else {
	// Neues Mitglied: freundliche Hinweise statt leerer Karten, nichts stürzt ab
	p( false !== strpos( $seite, 'ersten Eintrag' ), 'neue Mitglieder brauchen einen Hinweis in der Erklärkachel' );
	foreach ( array( 'bereiche', 'tag', 'woche', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax', 'zaehler', 'academy' ) as $k ) { p( false !== strpos( mxfn_karte( $uid, $k ), 'mxfn-leer' ), 'leeres Konto: Karte ' . $k . ' braucht einen Hinweis' ); }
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
