<?php
/**
 * Feste Prüfung für „Mein Fortschritt“ (modules/116-fortschritt-neu.php). Aufruf: php tests/fortschritt-test.php
 * Läuft ohne WordPress. Prüft: Meine Woche (Serie, 7 Tage, Sätze), Meine Bereiche (Kennzahl außen, „Noch nicht begonnen“), Dranbleiben,
 * den gleichen Aufbau jeder Karte (Satz, höchstens drei Zahlen, Reiter Überblick, Zusammenhänge, Alles im Detail), die Zusammenhänge
 * zwischen den Bereichen (nur bei genug Tagen und deutlichem Unterschied), dass Doppeltes weg ist, alte Links, leere Konten und die Abzeichen.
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
	function prepare( $q, ...$a ) { foreach ( $a as $x ) { $q = preg_replace( '/%[ds]/', is_int( $x ) ? (string) $x : "'" . $x . "'", $q, 1 ); } return $q; } function get_var( $q ) { if ( L() ) { return 0; } return false !== strpos( $q, 'DISTINCT tag' ) ? 5 : 37; }
	// Tage mit Eintrag: Nachtlabor an 12 der letzten 30 Tage, 52 Wochen an 7
	function get_col( $q ) { if ( L() ) { return array(); } $o = array(); foreach ( false !== strpos( $q, 'mxtr' ) ? array( 0, 1, 2, 3, 5, 6, 8, 10, 12, 15, 20, 25, 33, 35, 41 ) : array( 0, 1, 2, 4, 5, 9, 12, 13, 14 ) as $n ) { $o[] = tag( $n ); } return $o; }
	function get_results( $q ) {
		if ( false !== strpos( $q, 'notiz' ) ) { return L() ? array() : mxfn_test_relax( $q ); }
		if ( false !== strpos( $q, 'eindruck' ) ) { return L() ? array() : mxfn_test_seq(); }
		if ( false !== strpos( $q, 'GROUP BY art, wann' ) ) { return L() ? array() : array( (object) array( 'art' => 'traum', 'wann' => 'nacht', 'c' => 30 ), (object) array( 'art' => 'klar', 'wann' => 'nacht', 'c' => 3 ), (object) array( 'art' => 'praeluzid', 'wann' => 'nacht', 'c' => 2 ), (object) array( 'art' => 'astral', 'wann' => 'mittag', 'c' => 1 ), (object) array( 'art' => 'hypno_s', 'wann' => 'hyp_abend', 'c' => 4 ), (object) array( 'art' => 'traum', 'wann' => 'hyp_mittag', 'c' => 1 ), (object) array( 'art' => 'astral_v', 'wann' => 'nacht', 'c' => 6 ) ); }
		if ( ! L() && false !== strpos( $q, 'HOUR(' ) ) { return array( (object) array( 's' => 8, 'n' => 30 ), (object) array( 's' => 13, 'n' => 20 ), (object) array( 's' => 19, 'n' => 2 ) ); } if ( ! L() && false !== strpos( $q, 'ORDER BY n DESC' ) ) { return array( (object) array( 'tag' => tag( 80 ), 'n' => 24 ) ); } if ( L() || false === strpos( $q, 'mxtr' ) ) { return array(); } $o = array(); foreach ( array( 0 => 'traum', 1 => 'klar', 2 => 'traum', 3 => 'nichts', 5 => 'traum', 6 => 'traum', 8 => 'nichts', 10 => 'traum', 33 => 'traum', 35 => 'nichts', 41 => 'nichts', 70 => 'klar', 100 => 'traum', 61 => 'traum', 62 => 'traum', 63 => 'traum', 64 => 'traum', 65 => 'traum', 66 => 'traum', 67 => 'traum', 68 => 'traum', 69 => 'traum' ) as $n => $a ) { $o[] = (object) array( 'tag' => tag( $n ), 'art' => $a ); } return $o; }
}
$GLOBALS['wpdb'] = new MxfnDb();
// Atmen: 4 Übungen in 30 Tagen (2× Box abends, 1× CO2-Treppe, 1× Stufen-Training morgens), eine davor; Meditation: dieselben Tage, mittags
function mxfn_test_relax( $q ) {
	$o = array(); $at = false !== strpos( $q, "'atem'" );
	if ( false !== strpos( $q, 'user_id=6 ' ) ) { if ( $at ) { foreach ( array( 7, 9 ) as $n ) { $o[] = (object) array( 'tag' => tag( $n ), 's' => 8, 'wert' => 15, 'notiz' => 'CO2-Treppe' ); } } return $o; }
	foreach ( array( 0 => array( 10, 19, 'Box-Atmung 4-4-4-4' ), 2 => array( 15, 20, 'Box-Atmung 4-4-4-4' ), 9 => array( 5, 7, 'CO2-Treppe' ), 16 => array( 20, 8, 'Stufen-Training 1: Einstieg' ), 30 => array( 10, 8, 'CO2-Treppe' ) ) as $n => $x ) { $o[] = (object) array( 'tag' => tag( $n ), 's' => $at ? $x[1] : 12, 'wert' => $x[0], 'notiz' => $at ? $x[2] : null ); }
	return $o;
}
// Einzelne Träume: wie die Tages-Einträge, dazu am Tag 1 ein Klartraum im Mittagsschlaf, am Tag 2 ein hypnagoges Erlebnis, am Tag 5 eine Astral-Übung
function mxfn_test_seq() {
	$o = array();
	foreach ( array( 0 => 'traum', 1 => 'klar', 2 => 'traum', 3 => 'nichts', 5 => 'traum', 6 => 'traum', 8 => 'nichts', 10 => 'traum', 33 => 'traum', 35 => 'nichts', 41 => 'nichts', 70 => 'klar' ) as $n => $a ) { $o[] = (object) array( 'tag' => tag( $n ), 'wann' => 1 === $n ? 'mittag' : 'nacht', 'art' => $a, 'klarheit' => 'nichts' === $a ? 0 : ( $n < 30 ? 4 : 2 ), 'eindruck' => 0 === $n ? '{"zeichen":"Wasser"}' : '' ); }
	$o[] = (object) array( 'tag' => tag( 1 ), 'wann' => 'nacht', 'art' => 'traum', 'klarheit' => 3, 'eindruck' => '' );
	$o[] = (object) array( 'tag' => tag( 2 ), 'wann' => 'hyp_abend', 'art' => 'hypno_s', 'klarheit' => 0, 'eindruck' => '' );
	$o[] = (object) array( 'tag' => tag( 5 ), 'wann' => 'nacht', 'art' => 'astral_v', 'klarheit' => 0, 'eindruck' => '' );
	return $o;
}
// Atmen: Übungen, Ziele, Stufen-Training, Wochenplan (Box jeden Abend)
function mxat_prog() { return array( 'box' => array( 'Box-Atmung 4-4-4-4', '', false ), 'co2' => array( 'CO2-Treppe', '', true ), 'stufen' => array( 'Stufen-Training 1: Einstieg', '', true ), 'stufen2' => array( 'Stufen-Training 2: Aufbau', '', true ), 'stufen3' => array( 'Stufen-Training 3: Intensiv', '', true ), 'bolt' => array( 'BOLT-Messung (Kontrollpause)', '', true ) ); }
function mxat_kategorien() { return array( 'Entspannen' => array( 'box' ), 'CO2-Toleranz' => array( 'stufen', 'stufen2', 'stufen3', 'co2' ), 'Messen' => array( 'bolt' ) ); }
function mxat_stufen_daten( $u ) { return array( 'n' => array( 'stufen' => L() ? 0 : 3, 'stufen2' => 0, 'stufen3' => 0 ) ); } function mxat_stufen_empf( $u ) { return 'stufen2'; }
function mxat_plan( $u ) { if ( L() ) { return array(); } $o = array(); for ( $d = 1; $d <= 7; $d++ ) { $o[ $d ] = array( 'a' => 'box' ); } return $o; }
function mxz_gefuehrt_liste() { return array( 'koerperreise' => array( 'titel' => 'Körperreise zur Tiefenentspannung' ) ); }
// Nachtlabor: Fokus Klartraum, Traumatlas, Übungen, Faktoren aus dem Check-in
function mxnn_fokusse() { return array( 'erinnern' => array( '🌙', 'Erinnern', 'Träume erinnern', '#3b5bdb' ), 'klar' => array( '✨', 'Klartraum', 'Klarträume', '#7c5cff' ), 'hypno' => array( '🌀', 'Hypnagog', 'Hypnagoge Zustände', '#0e8aa8' ), 'astral' => array( '🕊️', 'Astral', 'Astralreisen', '#c2417d' ) ); }
function mxnn_exp( $u ) { return L() ? array() : array( 'f' => 'klar' ); }
function mxnn_atlas( $u ) { return L() ? array() : array( 'zeichen' => array( array( 'Wasser', 12 ), array( 'Fliegen', 7 ), array( 'Zug', 4 ), array( 'Hund', 2 ) ), 'orte' => array( array( 'Schule', 5 ) ), 'personen' => array(), 'gefuehle' => array( array( 'Freude', 9 ) ), 'n' => 37 ); }
function mxnl_plan() { return array( 'm1' => '🌅 Morgens still aufgewacht', 't1' => '☀️ Reality Checks gemacht' ); } function mxnl_ticks( $u = 0 ) { return L() ? array() : array( tag( 1 ) => array( 'm1', 't1' ), tag( 4 ) => array( 'm1' ), tag( 40 ) => array( 'm1' ) ); }
function mxkt_ok() { return true; } function mxkt_faktoren() { return array( 'spaet' => 'Spät gegessen', 'ritual' => 'Einschlaf-Ritual gemacht', 'selten' => 'Kommt nur dreimal vor' ); }
// Spät gegessen an 8 Nächten (4 davon erinnert), an 12 anderen nicht (alle erinnert); „selten“ nur an 3 Nächten: zu wenig
function mxkt_log() { if ( L() ) { return array(); } $o = array(); foreach ( array( 3, 8, 35, 41, 61, 62, 63, 64 ) as $n ) { $o[ tag( $n ) ] = array( '_f' => array( 'spaet' ) ); } foreach ( array( 0, 1, 2, 5, 6, 10, 33, 65, 66, 67, 68, 69 ) as $i => $n ) { $o[ tag( $n ) ] = array( '_f' => $i < 3 ? array( 'selten' ) : array() ); } return $o; }
function tag( $n ) { return gmdate( 'Y-m-d', $GLOBALS['JETZT'] - $n * 86400 ); }

// --- Ersatz-Daten der Bereiche ---
function mxtg_heute() { return tag( 0 ); }
function mxtg_serie( $u ) { return L() ? 0 : 5; }
function mxtg_aktive_tage( $u, $von = '' ) { $o = array(); if ( L() ) { return $o; } foreach ( array( 0, 1, 2, 3, 4, 8, 9, 10, 11, 12, 13, 14, 20, 30, 31 ) as $n ) { $o[ tag( $n ) ] = true; } return $o; }
function mxtg_level( $p ) { $l = mxtg_level_liste(); $i = 0; foreach ( $l as $n => $x ) { if ( $p >= $x[0] ) { $i = $n; } } $nx = $l[ $i + 1 ] ?? null; return array( 'nr' => $i + 1, 'name' => $l[ $i ][1], 'next' => $nx ? $nx[1] : '', 'pct' => $nx ? (int) round( 100 * ( $p - $l[ $i ][0] ) / ( $nx[0] - $l[ $i ][0] ) ) : 100, 'fehlt' => $nx ? $nx[0] - $p : 0 ); }
function mxtg_perfekt( $u ) { return L() ? array() : array( tag( 1 ) => 20, tag( 2 ) => 19, tag( 40 ) => 12 ); }
function mxtg_werte( $u ) { $w = array( 'perfekt' => 3, 'tage' => 9, 'karten' => 4, 'checkins' => 12, 'serie_max' => 7, 'reality' => 120, 'bewusst' => 40, 'atem' => 70, 'meditation' => 30, 'dankbarkeit' => 12, 'asp' => 22, 'bb' => 0, 'rb' => 0, 'rs' => 11, 'trigger' => 6, 'glaub' => 4, 'gef' => 2, 'gef_kl' => 0, 'nacht' => 12, 'likes' => 3, 'traeume' => 37, 'essen' => 8, 'licht' => 14, 'ruhepol' => 12, 'ruhepol_da' => true, 'punkte' => 0 ); if ( L() ) { foreach ( $w as $k => $v ) { $w[ $k ] = 0; } $w['ruhepol_da'] = false; } $pk = mxtg_punkte( $u, $w ); $w['punkte'] = $pk['punkte']; $w['pz'] = $pk['zeilen']; return $w; }
function mxcb_defs() { return array( 'flux' => array( '🔮', 'Erste Frage an FLUX', 'Du hast FLUX deine erste Wochenfrage gestellt.' ), 's7' => array( '🔥', '7 Tage in Folge', 'Sieben Tage hintereinander ins Tagebuch geschrieben.' ), 's30' => array( '⚡', '30 Tage in Folge', 'Dreißig Tage hintereinander ins Tagebuch geschrieben.' ), 'w4' => array( '🌙', 'Woche 4 erreicht', 'Du bist in Woche 4 angekommen.' ), 'w10' => array( '⭐', 'Woche 10 erreicht', 'Du bist in Woche 10 angekommen.' ) ); } function mxcb_pruefe( $u ) { return L() ? array() : array( 'w4' => 1 ); }
function mxtg_zsumme( $u, $s ) { return L() ? 0 : ( 'eigen' === $s ? 15 : 0 ); } function get_option( $k, $d = false ) { return $d; }
function mxtg_daten( $u ) { if ( L() ) { return array(); } return array( tag( 0 ) => array( 'c' => array( 'morgen' => array( 's' => 4 ), 'mittag' => array( 's' => 3 ) ), 'k' => 1 ), tag( 1 ) => array( 'c' => array( 'morgen' => array( 's' => 5 ), 'abend' => array( 's' => 4 ) ) ) ); }
function mxtg_slots() { return array( 'morgen' => array( 'Morgens', '🌅' ), 'mittag' => array( 'Mittags', '☀️' ), 'abend' => array( 'Abends', '🌙' ) ); }
function mxtg_stimmungen() { return array( 1 => array( '😞', 'Schwer' ), 2 => array( '🙁', 'Mau' ), 3 => array( '😐', 'Okay' ), 4 => array( '🙂', 'Gut' ), 5 => array( '😄', 'Richtig gut' ) ); }
function mxtg_ch_kachel_html( $u ) { return '<div class="mxk-card mxa-ber-sec"><h3>🤝 Wochenchallenge: Bewusste Momente</h3><p>Alle zählen zusammen: <b>410 von 1000</b></p></div><div class="mxk-card mxa-ber-sec"><h3>📜 Frühere Wochen</h3><p class="mxk-small">Noch keine frühere Woche.</p></div>'; }
// Mein Tag: 7 Punkte, 5 erledigt (einer steht auf „heute nicht“ und zählt wie in Mein Tag nicht als erledigt, eine Zeile zählt gar nicht mit)
function mxht_gruppiert( $u ) { return array( 'Morgen' => array( array( 'sid' => 'a', 't' => 'Traum eintragen', 'ok' => true ), array( 'sid' => 'b', 't' => 'Start-Aspekt wählen', 'ok' => true ), array( 'sid' => 'st_heute', 't' => 'Zeile, die nicht zählt', 'ok' => false ) ), 'Tag' => array( array( 'sid' => 'c', 't' => 'Check In', 'ok' => true ), array( 'sid' => 'd', 't' => 'Atemübung', 'ok' => false ), array( 'sid' => 'e', 't' => 'Reality Check', 'ok' => true ) ), 'Abend' => array( array( 'sid' => 'f', 't' => 'Lichtblick', 'ok' => true ), array( 'sid' => 'x', 't' => 'Meditation', 'ok' => true ) ) ); }
function mxdd_ok( $x, $u ) { return ! empty( $x['ok'] ) && 'x' !== $x['sid']; }
function mxz_liste() { return array( 'reality' => array( 'slug' => 'reality', 'art' => 'tipp', 'icon' => '👁', 'titel' => 'Reality Check', 'ziel' => 10 ), 'bewusst' => array( 'slug' => 'bewusst', 'art' => 'tipp', 'icon' => '🌟', 'titel' => 'Bewusst geworden', 'ziel' => 10 ), 'dankbarkeit' => array( 'slug' => 'dankbarkeit', 'art' => 'tipp', 'icon' => '🙏', 'titel' => 'Dankbarkeit', 'ziel' => 3 ), 'meditation' => array( 'slug' => 'meditation', 'art' => 'minuten', 'icon' => '🧘', 'titel' => 'Meditation', 'ziel' => 10 ), 'atem' => array( 'slug' => 'atem', 'art' => 'minuten', 'icon' => '🌬', 'titel' => 'Atmen', 'ziel' => 10 ) ); }
function mxz_t() { return 'wp_mxz'; } function mxz_c( $s ) { return mxz_liste()[ $s ] ?? null; } function mxz_ziel( $u, $c ) { return (int) $c['ziel']; } function mxz_eigen_c( $u ) { return L() ? null : array( 'slug' => 'eigen', 'titel' => 'Wasser trinken', 'icon' => '💧', 'art' => 'tipp', 'ziel' => 5, 'eigen' => 1 ); }
// Reality Check an 6 der letzten 7 Tage und an 2 der 7 davor, Atmen und Meditation mit Minuten über mehrere Wochen
function mxz_summen( $u, $s, $a, $von ) { if ( 2 === (int) $u ) { $o = array(); if ( 'atem' === $s ) { for ( $i = 2; $i <= 16; $i += 2 ) { $o[ tag( $i ) ] = 10; } } return $o; } if ( L() ) { return array(); } $o = array(); $t = in_array( $s, array( 'atem', 'meditation' ), true ) ? array( 0 => 10, 2 => 15, 9 => 5, 16 => 20, 30 => 10 ) : ( 'reality' === $s ? array( 0 => 12, 1 => 10, 2 => 4, 3 => 11, 5 => 10, 6 => 2, 9 => 3, 12 => 10 ) : array( 1 => 3 ) ); foreach ( $t as $n => $v ) { if ( tag( $n ) >= $von ) { $o[ tag( $n ) ] = $v; } } return $o; }
function mxz_stand( $u, $c ) { $t = array(); for ( $i = 6; $i >= 0; $i-- ) { $t[ tag( $i ) ] = 0; } foreach ( mxz_summen( $u, $c['slug'], 'a', tag( 6 ) ) as $d => $n ) { $t[ $d ] = $n; } return array( 'gesamt' => L() ? 0 : 120, 'heute' => 3, 'woche' => array_sum( $t ), 'serie' => L() ? 0 : 4, 'tage' => $t ); }
function mxat_bolt( $u ) { if ( L() ) { return array(); } $o = array(); if ( 6 === (int) $u ) { for ( $n = 14; $n >= 1; $n-- ) { $o[] = array( 'ts' => $GLOBALS['JETZT'] - $n * 86400, 'v' => $n <= 8 ? 25 : 18 ); } return $o; } foreach ( array( 40 => 14, 30 => 17, 20 => 16, 10 => 21, 1 => 24 ) as $n => $v ) { $o[] = array( 'ts' => $GLOBALS['JETZT'] - $n * 86400, 'v' => $v ); } return $o; }
// Academy: zwei Bereiche, 3 von 5 und 0 von 4 Lektionen
function mxacd_sichtbar() { return true; } function mxacd_erledigt( $u = 0 ) { return L() ? array() : array( 'traeume:a', 'traeume:b', 'traeume:c' ); }
function mxacd_bereiche() { $l = function ( $n ) { $o = array(); foreach ( array_slice( array( 'a', 'b', 'c', 'd', 'e' ), 0, $n ) as $i ) { $o[] = array( 'id' => $i, 't' => 'Lektion ' . strtoupper( $i ) ); } return array( array( 'Grundkurs', $o ) ); }; return array( 'traeume' => array( 'slug' => 'traeume', 'icon' => '🌙', 'titel' => 'Träume', 'gruppen' => $l( 5 ) ), 'astral' => array( 'slug' => 'astral', 'icon' => '🚀', 'titel' => 'Astralreisen', 'gruppen' => $l( 4 ) ) ); }
function mxacd_lektionen( $b ) { return $b['gruppen'][0][1]; } function mxacd_zaehle( $b, $er ) { $n = 0; foreach ( mxacd_lektionen( $b ) as $l ) { if ( in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { $n++; } } return array( $n, count( mxacd_lektionen( $b ) ) ); }
function mxacd_naechste( $b, $er ) { foreach ( mxacd_lektionen( $b ) as $l ) { if ( ! in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { return $l; } } return null; }
function mxz_statistik_html( $u ) { return L() ? '' : '<div class="mxk-card"><h3>Meine Übungen</h3><p class="mxk-small">Serie, Woche und Gesamt für jeden Zähler.</p></div><div class="mxk-card"><h3>👁 Reality Check</h3><p>120 gesamt</p></div>'; }
function mxat_verlauf_html( $u ) { return L() ? '' : '<div class="mxk-card"><h3>Dein Verlauf</h3><p>BOLT-Wert (Sekunden): 24</p></div>'; }
function mxfz_atmen( $u ) { return mxat_verlauf_html( $u ); }
// 52 Wochen: Woche 7 seit 3 Tagen, Woche 6 dauerte 7 Tage, in Woche 5 blieb sie 14 Tage; Woche 8 geht in 4 Tagen auf
function mxco_stand( $u ) { if ( L() ) { return array(); } $o = array(); foreach ( array( 52, 45, 38, 31, 24, 10, 3 ) as $n ) { $o[] = $GLOBALS['JETZT'] - $n * 86400; } return $o; }
function mxco_vorschlag_ab( $s, $u = 0 ) { return $GLOBALS['JETZT'] + 4 * 86400; }
// Wochenchallenge: diese Woche 410 von 1000 (eigener Anteil 40), letzte Woche geschafft, die davor nicht, noch frühere ohne Einträge
function mxtg_ch_aktuell( $v = 0 ) { if ( $v < -3 ) { return null; } $st = tag( 2 - 7 * $v ); return array( 'titel' => 0 === $v ? 'Gemeinsam bewusst' : 'Gemeinsam wach', 'z' => 0 === $v ? 'bewusst' : 'reality', 'ziel' => 1000, 'einheit' => 0 === $v ? 'bewusste Momente' : 'Reality Checks', 'start' => $st, 'ende' => gmdate( 'Y-m-d', strtotime( $st . ' 12:00:00 UTC' ) + 6 * 86400 ) ); }
function mxtg_ch_stand( $c, $u ) { if ( L() ) { return array( 'summe' => 0, 'mitglieder' => 0, 'mein' => 0, 'pct' => 0 ); } $m = array( tag( 2 ) => array( 410, 40 ), tag( 9 ) => array( 1000, 12 ), tag( 16 ) => array( 500, 0 ) ); $x = $m[ $c['start'] ] ?? array( 0, 0 ); return array( 'summe' => $x[0], 'mitglieder' => 5, 'mein' => $x[1], 'pct' => min( 100, (int) round( $x[0] / 10 ) ) ); }
function mxtg_ch_zeitraum( $c ) { return gmdate( 'j.n.', strtotime( $c['start'] ) ) . ' bis ' . gmdate( 'j.n.Y', strtotime( $c['ende'] ) ); }
function mxco_weeks() { $w = array(); for ( $i = 1; $i <= 52; $i++ ) { $w[ $i ] = array( 'titel' => 'Aufgabe ' . $i, 'pfad' => 'Aufwachen', 'pfad_nr' => 1 ); } return $w; }
function mxco_t( $t ) { return 'wp_mxco_' . $t; } function mxco_streak( $u ) { return L() ? 0 : 3; }
function mxtr_t( $t ) { return 'wp_mxtr_' . $t; }
// Logbuch
function mxtb_ok() { return true; } function mxtb_ein( $b, $s = null ) { return true; } function mxtb_set() { return array(); }
function mxtb_eintraege() {
	if ( L() ) { return array(); } $o = array();
	for ( $i = 30; $i < 45; $i += 3 ) { $o[ tag( $i ) ] = array( 'st' => 2, 'en' => 2, 'tx' => 'Text', 'f' => array( 'ko_schlaf' => 2, 'gf_tags' => array( 'Ruhe' ), 'ko_gesamt' => 2, 'ko_besch' => array( 'Kopfschmerz', 'Rücken' ), 'sp_m' => 30 === $i ? array( array( 'a' => 'Yoga', 'm' => 20 ) ) : array() ) ); }
	for ( $i = 0; $i < 9; $i++ ) { $o[ tag( $i ) ] = array( 'st' => 3 + $i % 3, 'en' => 3, 'tx' => 'Text', 'txl' => $i < 3 ? array( 'a', 'b' ) : array(), 'f' => array( 'ko_schlaf' => 4, 'gf_tags' => $i % 2 ? array( 'Freude', 'Ruhe' ) : array( 'Freude' ), 'ko_gesamt' => 4, 'ko_gesamt_abend' => 3, 'be_stim' => 4, 'ko_dauer' => array( $i < 6 ? '7 bis 8 Stunden' : '4 bis 5 Stunden' ), 'ko_besch_morgen' => 3 === $i ? array( 'Kopfschmerz', 'Übelkeit' ) : array(), 'ko_besch' => $i < 2 ? array( 'Kopfschmerz' ) : array(), 'ern_m' => array( array( 'kc' => 600 + 20 * $i, 'ep' => 40, 'kh' => 12, 'fe' => 45 ), array( 'it' => array( array( 'id' => 'ei', 'm' => 2, 'e' => 'st' ) ) ) ), 'sp_m' => $i % 3 ? array() : array( array( 'a' => 'Krafttraining', 'm' => 40, 'kc' => 200 ), array( 'a' => 'Spazieren', 'm' => 25 ) ) ) ); }
	$tr = array( 0 => array( '08:10', array( 'Kritik' ), 4, 'Der Helfer' ), 1 => array( '19:30', array( 'Kritik', 'Lärm' ), 3, 'Der Helfer' ), 2 => array( '', array( 'Kritik' ), 2, 'Der Streber' ), 33 => array( '12:00', array( 'Lärm' ), 5, '' ), 36 => array( '12:30', array( 'Lärm' ), 4, '' ) );
	foreach ( $tr as $n => $q ) { $o[ tag( $n ) ]['trig'] = array( array( 'z' => $q[0], 'a' => $q[1], 'st' => $q[2], 'asp' => $q[3] ) ); }
	return $o;
}
function mxtb_muster() { return L() ? '' : '<h3>📊 Auswertung</h3><p>An Tagen mit Sport ist deine Energie höher.</p>'; }
function mxtb_muster_daten() { if ( L() ) { return array( 'vergleich' => array() ); } $r = function ( $t, $s, $e, $m, $o, $g = 'mittel' ) { return array( 'txt' => $t, 'd_st' => $s, 'd_en' => $e, 'mit' => array( 0, 0, $m ), 'ohne' => array( 0, 0, $o ), 'g' => $g, 'rolle' => 'a' ); };
	return array( 'vergleich' => array( $r( 'Praxis: Meditation', 0.7, 0.3, 9, 12, 'praxis' ), $r( 'Sport', 0.2, 0.9, 6, 14, 'sport' ), $r( 'Ernährung: Ungesunde Kohlenhydrate', -0.5, -0.8, 5, 15, 'ernaehrung' ), $r( 'Kaum Unterschied', 0.1, -0.1, 5, 5 ), $r( 'Mittel: Magnesium', 0.6, 0.2, 9, 11 ), $r( 'Mittel: Kaffee am Abend', -0.5, -0.1, 8, 12 ), $r( 'Mittel: Zu selten', 0.9, 0.9, 4, 20 ) ), 'folge' => array( $r( 'Mittel: Magnesium', 0.1, 0.5, 9, 10 ) ),
		'phasen' => array( 'periode' => array( 'tage' => 5, 'st' => 2.8, 'en' => 2.5, 'z' => array( 'Gefühle' => array( 'Müde' => 3, 'Traurig' => 2 ), 'Beschwerden' => array( 'Krämpfe' => 4 ) ) ), 'eisprung' => array( 'tage' => 4, 'st' => 4.2, 'en' => 4.0, 'z' => array() ), 'vor' => array( 'tage' => 2, 'st' => 5, 'en' => 5, 'z' => array() ) ) ); }
function mxtb_phasen() { return array( 'periode' => 'Periode', 'vor' => 'Vor dem Eisprung', 'eisprung' => 'Eisprung', 'nach1' => 'Nach dem Eisprung' ); }
function mxtb_tag_daten() { return L() ? array( 'slots' => array(), 'wt' => array() ) : array( 'slots' => array( 'morgen' => array( 3.2, 3.0 ), 'mittag' => array( 3.8, null ), 'abend' => array( 4.1, 2.6 ) ), 'wt' => array( 1 => array( 3.0, 3.0, 3.0 ), 3 => array( 4.0, 3.5, 3.75 ), 6 => array( 4.6, 4.0, 4.3 ) ) ); }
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
function mxbn_rs_ueb( $u ) { if ( L() ) { return array( 'n' => array( 't' => 0, 's' => 0, 'r' => 0, 'b' => 0 ), 'wo' => 0, 'l' => array() ); } $l = array(); $n = array( 't' => 0, 's' => 0, 'r' => 0, 'b' => 0 ); foreach ( array( 0, 1, 2, 3, 4, 8, 9, 10, 11, 12, 33, 36, 40, 70 ) as $i => $t ) { $ts = $GLOBALS['JETZT'] - $t * 86400; $a = array( 's', 'r', 'b', 't' )[ $i % 4 ]; $n[ $a ]++; $l[] = array( 'ts' => $ts, 'di' => tag( $t ), 'y' => gmdate( 'Y', $ts ), 'm' => gmdate( 'n', $ts ), 'd' => gmdate( 'd.m.Y', $ts ), 'z' => 2 === $i % 3 ? '' : ( 0 === $i ? '23:30' : ( $i % 2 ? '19:30' : '08:10' ) ), 'a' => $a, 'w' => $i % 2 ? 'Mensch · Anderes' : 'Ort', 'wo' => array( 'Zuhause', 'Unterwegs', '' )[ $i % 3 ], 't' => 'Der Schlüssel lag plötzlich woanders, Nummer ' . $i ); } return array( 'n' => $n, 'wo' => 5, 'l' => $l ); }
function mxbo_starts( $u ) { if ( L() ) { return array(); } $o = array(); foreach ( array( 'Der Müde', 'Der Müde', 'Der Helfer' ) as $i => $w ) { $o[] = array( 'ts' => $GLOBALS['JETZT'] - $i * 86400, 'w' => $w ); } return $o; }
function mxbn_profile( $u ) { return L() ? array() : array( 'Der Helfer' => array( 'angst' => 'nicht gebraucht zu werden' ), 'Der Streber' => array( 'stufe' => 2 ) ); }
function mxbo_css() { return ''; } function mxbo_bal( $h ) { return $h; }
function mxbo_auswertung_html( $u, $g = 'a' ) { if ( L() ) { return ''; } return 'a' === $g ? '<div id="mxbo-aus-in"><div class="mxbo-ap"><button type="button" data-act="aus" data-p="w" data-o="0" class="on">Woche</button><button type="button" data-act="aus" data-p="m" data-o="0">Monat</button></div><h3>Deine häufigsten Aspekte</h3><p>Der Helfer 12</p></div>' : '<h3>Letzte 7 Tage</h3><p>Insgesamt: 11 Reality Switches</p>'; }
function mxbo_t_aus_html( $u ) { return L() ? '' : '<h3>Was dich auslöst</h3><p>Kritik 3</p>'; }
function mxbo_alle( $u ) { if ( L() ) { return array(); } $o = array(); foreach ( array( 0, 1, 2, 3, 5, 9, 20, 35, 36, 40 ) as $i => $n ) { $o[] = array( 'k' => 'a', 'ts' => $GLOBALS['JETZT'] - $n * 86400, 'w' => array( 'Der Helfer', 'Der Streber', 'Beobachter' )[ $i % 3 ], 'bl' => array( 'davor', 'mitten', 'danach', 'davor' )[ $i % 4 ], 'o' => $i % 2 ? 'Arbeit · Familie' : 'Arbeit', 'art' => $i % 2 ? 'rolle' : 'ausgeloest' ); } foreach ( array( 4, 18 ) as $n ) { $o[] = array( 'k' => 's', 'ts' => $GLOBALS['JETZT'] - $n * 86400 ); } $o[] = array( 'k' => 't', 'ts' => $GLOBALS['JETZT'] - 50 * 86400 ); return $o; }
// Nachtlabor
function mxnn_weg( $u ) { $b = array(); for ( $i = 27; $i >= 0; $i-- ) { $b[] = array( 'l' => $i . '.', 's' => L() ? '' : array( 'e', 'e', 'n', '', 'k', 'e', '' )[ $i % 7 ] ); } return array( 'z' => array( 'er' => L() ? 0 : 37, 'klar' => L() ? 0 : 3, 'prae' => 2, 'astral' => 1, 'jetzt' => 4, 'quote' => 63 ), 'band' => $b, 'tw' => L() ? array() : array( array( 'MILD', 4, 6, 'Klartraum' ), array( 'Nur viermal', 4, 4, 'Klartraum' ) ), 'int' => array( 'l' => L() ? array() : array( array( 'Ich erinnere mich an meine Träume', 5, 6, '' ), array( 'Nur zweimal', 2, 2, '' ) ) ), 'wege' => L() ? array() : mxfn_test_wege() ); }
function mxfn_test_wege() { $w = function ( $ok, $n ) { $s = array(); for ( $i = 0; $i < $n; $i++ ) { $s[] = array( 't' => 'Stufe ' . ( $i + 1 ), 's' => 'an 7 Tagen geübt', 'n' => $i < $ok ? 7 : 3, 'z' => 7, 'ok' => $i < $ok ); } return array( 'i' => '', 's' => $s, 'dran' => $ok < $n ? $ok : -1 ); }; return array( 'erinnern' => $w( 5, 8 ), 'klar' => $w( 3, 16 ), 'hypno' => $w( 1, 8 ), 'astral' => $w( 0, 13 ) ); }
function mxnl_kurve_html() { return L() ? '' : '<section class="mxbo-sec"><div class="sh">📈 Deine Traumkurve</div><div class="sb"><p>Kurve</p></div></section>'; }
// Nachtlabor: Traumkurve und Faktoren aus dem Check-in
function mxnl_traeume( $t = 70 ) { return array(); } function mxnl_kurve_karte( $tr = null, $roh = false ) { return L() ? '' : '<p class="mxnl-s">Letzte 28 Tage: Traum erinnert an <b>9 Tagen</b>.</p><svg viewBox="0 0 560 172"><rect fill="#7c4dff"/></svg>'; }
function mxkt_faktoren_html() { return L() ? '' : '<details class="mxkt-m"><summary>🛏 Was deine Erinnerung beeinflusst</summary><ul><li>Spät gegessen: erinnert in 40 % der Nächte, sonst in 80 %</li></ul></details>'; }
// Zweites Konto (Nummer 2) nur für die Zusammenhänge: an 8 Tagen geatmet, an diesen Tagen ist die Stimmung deutlich höher
function mxtb_eintraege_laden( $u ) { $o = array(); for ( $i = 2; $i < 22; $i++ ) { $o[ tag( $i ) ] = array( 'st' => ( 0 === $i % 2 && $i <= 16 ) ? 4.5 : 3, 'en' => 3 ); } return $o; }
// Ruhepol
function mxst_voll() { return ! L(); }
// Ruhepol: Durchgang seit 10 Tagen (Woche 2), Gesamt-Stress 12 beim Start und 9 nach Woche 1, ein früherer Durchgang, Stress im Moment abends höher
function mxst_daten( $u ) {
	if ( L() ) { return array(); } $mom = array();
	for ( $n = 1; $n <= 8; $n++ ) { $mom[] = array( $GLOBALS['JETZT'] - $n * 86400 + 9 * 3600, 6, 'beruf' ); } for ( $n = 1; $n <= 3; $n++ ) { $mom[] = array( $GLOBALS['JETZT'] - $n * 86400 - 2 * 3600, 3, '' ); } foreach ( array( 40, 41 ) as $n ) { $mom[] = array( $GLOBALS['JETZT'] - $n * 86400, 8, '' ); }
	return array( 'wert' => 62, 'start_d' => tag( 10 ), 'plan' => array( 't' => array( 1 => array() ), 'ziel' => 'Abends leichter abschalten.', 'areas' => array( 'beruf', 'partner' ) ), 'wk' => array( 0 => array( 'p' => array( 3, 3, 3, 3 ), 'r' => array( 'beruf' => 8, 'partner' => 6 ) ), 1 => array( 'p' => array( 2, 3, 2, 2 ), 'r' => array( 'beruf' => 6, 'partner' => 6 ) ) ),
		'mom' => $mom, 'frei' => array( tag( 3 ) => array( 'n_ausatmen' ) ), 'frueher' => array( array( 'start_d' => tag( 45 ), 'bis' => tag( 11 ), 'wert' => 48, 'wk' => array( 0 => array( 'p' => array( 4, 4, 4, 3 ) ), 3 => array( 'p' => array( 3, 3, 3, 3 ) ) ) ) ) );
}
function mxst_pss_wert( $l ) { return array_sum( array_map( 'intval', (array) $l ) ); } function mxst_pss_stufe( $w ) { return $w <= 6 ? 'niedrig' : ( $w <= 12 ? 'mittel' : 'hoch' ); }
function mxst_bereich_name( $b ) { $n = array( 'beruf' => '💼 Beruf und Arbeit', 'partner' => '💑 Partnerschaft' ); return $n[ $b ] ?? ''; } function mxst_band( $ts ) { $h = (int) gmdate( 'G', (int) $ts ); return $h < 11 ? 'm' : ( $h < 17 ? 't' : 'a' ); }
function mxst_woche_nr( $d, $datum = null ) { $datum = $datum ?: tag( 0 ); return 1 + (int) floor( ( strtotime( $datum . ' 12:00:00 UTC' ) - strtotime( $d['start_d'] . ' 12:00:00 UTC' ) ) / ( 7 * 86400 ) ); }
function mxsb_saeulen() { return array( 'k' => array( 'Körper', '💪' ), 'm' => array( 'Mental', '🧠' ), 'n' => array( 'Nervensystem', '🫀' ) ); }
function mxsb_bib() { return array( 'n_ausatmen' => array( 'n', 'Langes Ausatmen', '2 Min.', 2, array(), array(), 1, array(), 'u', false ) ); }
function mxst_streak( $d ) { return 2; } function mxst_statistik( $d ) { return array( 'best' => 5, 'n' => array() ); }
// Tagesplan: morgens Nervensystem (an geraden Tagen gemacht), tagsüber ein Powermove (jeden dritten Tag), abends Mental (nie)
function mxst_zeilen( $u, $d, $t = null ) { $n = (int) round( ( $GLOBALS['JETZT'] - strtotime( $t . ' 10:00:00 UTC' ) ) / 86400 ); return array( 'bl' => array( 'm' => array( array( 'typ' => 'u', 'ex' => array( 'n', 'Langes Ausatmen', '2 Min.', 2 ), 'ok' => 0 === $n % 2 ) ), 't' => array( array( 'typ' => 'pm', 'ex' => array( 'k', 'Powermove: Kniebeugen', '30 Sek.', 0.5 ), 'ok' => 0 === $n % 3, 'n' => 2 ) ), 'a' => array( array( 'typ' => 'u', 'ex' => array( 'm', 'Gedanken beobachten', '5 Min.', 5 ), 'ok' => false ) ) ) ); } function mxfz_ruhepol( $u ) { return L() ? '' : '<div class="mxst-card"><h3>Ruhepol-Wert</h3><p>62 von 100</p></div>'; }

if ( ! L() ) {
	$GLOBALS['M']['mxbo_gs'] = array( array( 'pol' => 'pos', 't' => 'Ich darf', 'th' => 'Geld' ), array( 'pol' => 'neg', 't' => 'Ich muss', 'n' => 'Ich darf wählen', 'th' => 'Geld' ), array( 'pol' => 'neg', 't' => 'Ich kann nicht', 'n' => '' ), array( 'pol' => '', 't' => 'offen' ) );
	$GLOBALS['M']['mxat_best_co2'] = 31; $GLOBALS['M']['mxnl_ent'] = array( tag( 2 ) => 1, tag( 7 ) => 2 ); $GLOBALS['M']['mxg_nutz'] = array( 'koerperreise' => array( $GLOBALS['JETZT'] - 2 * 86400, $GLOBALS['JETZT'] - 7 * 86400, $GLOBALS['JETZT'] - 50 * 86400 ) );
	$GLOBALS['M']['mxfn_pkt2'] = array( tag( 35 ) => 600, tag( 65 ) => 500 );
	$GLOBALS['M']['mxst'] = array( 'done' => array( tag( 1 ) => array( 'a' => 1 ), tag( 9 ) => array( 'a' => 1 ) ) );
	// Mein Tag an 5 früheren Tagen: Atemübung nur an 1 von 5 erledigt, Traum an 5 von 5
	for ( $i = 1; $i <= 5; $i++ ) { $GLOBALS['M']['mxfn_tg'][ tag( $i ) ] = array( 'a' => array( 'Traum eintragen', 1 ), 'd' => array( 'Atemübung', 1 === $i ? 1 : 0 ), 'c' => array( 'Check In', $i <= 3 ? 1 : 0 ) ); }
}
// Die echten Abzeichen aus modules/49-tag.php (nur diese eine Funktion)
$tagphp = file_get_contents( $d . 'modules/49-tag.php' );
foreach ( array( 'mxtg_abzeichen', 'mxtg_punkte_regeln', 'mxtg_punkte_zahlen', 'mxtg_punkte' ) as $fn ) { preg_match( '/^function ' . $fn . '\(.*?^}/ms', $tagphp, $am ); eval( $am[0] ); }
preg_match( '/^function mxtg_level_liste\(.*$/m', $tagphp, $am ); eval( $am[0] );
require $d . 'modules/116-fortschritt-neu.php';

$uid = 1; $ks = mxfn_kacheln( $uid ); $seite = mxfn_html( $uid );
// Aufbau: Meine Woche oben, Meine Bereiche, Dranbleiben
p( false !== strpos( $seite, 'class="mxfn-mw"' ) && false !== strpos( $seite, '>Meine Woche<' ), '„Meine Woche“ fehlt' );
p( false === strpos( $seite, 'Auf einen Blick' ) && false === strpos( $seite, 'Mein Tag &amp; Serie' ), '„Auf einen Blick“ und „Mein Tag & Serie“ sind in „Meine Woche“ aufgegangen' );
p( false !== strpos( $seite, '<h3 class="mxfn-gh">Meine Bereiche</h3>' ) && false !== strpos( $seite, '<h3 class="mxfn-gh">Dranbleiben</h3>' ) && strpos( $seite, 'Meine Bereiche</h3>' ) < strpos( $seite, 'Dranbleiben</h3>' ), 'Überschriften Meine Bereiche und Dranbleiben fehlen oder stehen falsch' );
p( false === strpos( $seite, 'Statistik' ) && false === strpos( $seite, 'Meine Reise' ) && false === strpos( $seite, 'Meine Übungen' ), 'alte Kachelnamen dürfen nicht mehr vorkommen' );
$soll = array( 'tag', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax', 'zaehler', 'ruhepol', 'level', 'woche', 'academy', 'challenge' ); if ( L() ) { $soll = array_values( array_diff( $soll, array( 'ruhepol' ) ) ); }
p( array_keys( $ks ) === $soll, 'Kacheln oder Reihenfolge stimmen nicht: ' . implode( ',', array_keys( $ks ) ) );
$farben = array_map( function ( $x ) { return strtolower( $x[3] ); }, $ks );
p( count( array_unique( $farben ) ) === count( $farben ), 'jede Kachel braucht ihre eigene Farbe' );
p( ! in_array( '#7c5cff', $farben, true ), 'das Lila der Erklärkachel darf bei keiner Kachel vorkommen' );
p( substr_count( $seite, '<button type="button" class="mxfn-k' ) === count( $ks ), 'für jede Karte genau ein Knopf' );
p( false === strpos( $seite, '<a class="mxfn-k' ), 'Kacheln öffnen Karten, keine Links auf andere Seiten' );
p( 4 === substr_count( $seite, 'class="mxfn-k kl' ), 'Dranbleiben: vier kleine Kacheln (Level, 52 Wochen, Academy, Wochenchallenge)' );
p( strpos( $seite, 'data-k="tag"' ) < strpos( $seite, 'data-k="logbuch"' ), 'der Knopf zu Meine Woche steht vor den Bereichen (am Desktop öffnet diese Karte zuerst)' );
// Jede Karte hat Inhalt und zeigt nie eine nackte Adresse; höchstens drei Zahlen oben; nur „Meine Woche“ nennt die Serie
foreach ( $ks as $k => $x ) {
	$h = mxfn_karte( $uid, $k ); p( '' !== trim( wp_strip_all_tags( $h ) ), 'Karte ' . $k . ' ist leer' ); p( 0 !== strpos( trim( wp_strip_all_tags( $h ) ), 'http' ), 'Karte ' . $k . ' zeigt eine Adresse statt Inhalt' );
	if ( preg_match( '#class="mxfn-z drei s(\d)"#', $h, $m ) ) { p( (int) $m[1] <= 3, 'Karte ' . $k . ': oben höchstens drei Zahlen' ); }
	if ( ! in_array( $k, array( 'tag', 'ruhepol', 'level', 'nacht' ), true ) ) { p( false === strpos( $h, 'in Folge' ), 'Karte ' . $k . ': „Tage in Folge“ steht nur noch in Meine Woche' ); }
	p( false === strpos( $h, 'in den letzten 7 Tagen<small>Die 7 Tage davor' ), 'Karte ' . $k . ': der alte 7-Tage-Vergleich ist raus' );
}
p( '' === mxfn_karte( $uid, 'gibtesnicht' ), 'unbekannte Karte muss leer sein' );
// Alte Links
foreach ( array( 'stat' => 'tag', 'bereiche' => 'tag', 'reise' => 'level', 'dank' => 'logbuch', 'beobachter' => 'selbst', 'traum' => 'nacht', 'uebungen' => 'zaehler', 'atmen' => 'relax', 'matrix' => 'matrix', 'woche' => 'woche' ) as $alt => $neu ) { p( $neu === mxfn_alias( $alt ), 'alter Link k=' . $alt . ' muss bei ' . $neu . ' landen' ); }
$_GET['k'] = 'stat'; p( false !== strpos( mxfn_html( $uid ), 'data-auf="tag"' ), 'k=stat öffnet nicht Meine Woche' ); unset( $_GET['k'] );
$zahl = function ( $h, $label ) { return preg_match( '#<b>([^<]*)(?: <em[^>]*>.</em>)?</b><small>' . preg_quote( $label, '#' ) . '#u', $h, $m ) ? trim( $m[1] ) : null; };
$reiter = function ( $h ) { preg_match_all( '#<button type="button" data-t="\w"[^>]*>([^<]+)</button>#u', $h, $m ); return implode( ',', $m[1] ); };
$teil = function ( $h, $t ) { return preg_match( '#<div class="mxfn-tp" data-t="' . $t . '"[^>]*>(.*?)(?=<div class="mxfn-tp" data-t=|$)#s', $h, $m ) ? $m[1] : ''; };
// Bausteine der Zusammenhänge: mindestens 8 Tage mit und 8 ohne
$w10 = array(); for ( $i = 0; $i < 16; $i++ ) { $w10[ tag( $i ) ] = $i < 8 ? 4 : 3; } $m5 = array(); for ( $i = 0; $i < 8; $i++ ) { $m5[ tag( $i ) ] = 1; }
$r = mxfn_zus_mw( $m5, $w10 ); p( is_array( $r ) && 4.0 === (float) $r[0] && 8 === $r[1] && 3.0 === (float) $r[2] && 8 === $r[3], 'Mittelwert mit und ohne falsch' );
unset( $m5[ tag( 0 ) ] ); p( null === mxfn_zus_mw( $m5, $w10 ), 'weniger als 8 Tage mit dem Faktor: kein Zusammenhang' );
$e10 = array(); for ( $i = 0; $i < 16; $i++ ) { $e10[ tag( $i ) ] = $i < 7 ? 1 : 0; } $m6 = array(); for ( $i = 1; $i < 9; $i++ ) { $m6[ tag( $i ) ] = 1; }
$r = mxfn_zus_q( $m6, $e10, 1 ); p( array( 7, 8, 0, 8 ) === $r, 'Quote am Tag danach falsch: ' . json_encode( $r ) );
$z2 = array_values( array_filter( mxfn_zus( 2 ), function ( $x ) { return 'relax' === $x['b'][0]; } ) ); p( 1 === count( $z2 ) && array( 'relax', 'logbuch' ) === $z2[0]['b'] && 'An Tagen mit Atemübung ist deine Stimmung höher' === $z2[0]['t'] && false !== strpos( $z2[0]['s'], '4,5 gegen 3' ), 'Zusammenhang Atmen und Stimmung (4,5 gegen 3) fehlt: ' . json_encode( $z2, JSON_UNESCAPED_UNICODE ) );
p( false !== strpos( mxfn_zus_html( 2, 'relax' ), 'Mit anderen Bereichen' ) && false !== strpos( mxfn_zus_html( 2, 'logbuch' ), 'Stimmung höher' ) && ( L() ? '' === mxfn_zus_html( 2, 'matrix' ) : false !== strpos( mxfn_zus_html( 2, 'matrix' ), 'An Tagen mit Eintrag in Matrix &amp; Realität ist deine Stimmung höher' ) && false !== strpos( mxfn_zus_html( 2, 'logbuch' ), 'Eintrag in Matrix' ) ) && '' === mxfn_zus_html( 2, 'academy' ), 'Zusammenhang erscheint in beiden Bereichen, sonst nirgends' );
if ( ! L() ) {
	// Aktive Tage je Bereich
	$a = mxfn_aktiv( $uid ); $h0 = tag( 0 );
	p( 12 === mxfn_in( $a['nacht'], tag( 29 ), $h0 ) && 3 === mxfn_in( $a['nacht'], tag( 59 ), tag( 30 ) ), 'Nachtlabor: aktive Tage falsch gezählt' );
	p( 9 === mxfn_in( $a['essen'], tag( 29 ), $h0 ) && 7 === mxfn_in( $a['selbst'], tag( 29 ), $h0 ) && 2 === mxfn_in( $a['matrix'], tag( 29 ), $h0 ), 'Ernährung, Selbsterkenntnis oder Matrix: aktive Tage falsch' );
	p( 4 === mxfn_in( $a['relax'], tag( 29 ), $h0 ) && 8 === mxfn_in( $a['zaehler'], tag( 29 ), $h0 ), 'Atmen und Meditieren zählen zu Relax, die übrigen Zähler zu Meine Zähler' );
	p( array() === mxfn_zus( $uid ), 'schwache oder zu dünne Zusammenhänge dürfen nicht erscheinen' );
	// Meine Bereiche: acht Kacheln, jede mit ihrer Zahl außen; nichts unter „Noch nicht begonnen“
	p( 8 === substr_count( $seite, '<span class="kz">' ) && false === strpos( $seite, 'Noch nicht begonnen' ), 'acht Bereichs-Kacheln mit Kennzahl, nichts unter „Noch nicht begonnen“' );
	$kn = mxfn_kenn( $uid );
	p( '20 %' === $kn['nacht'][0] && 'up' === $kn['nacht'][2] && '4 / 30' === $kn['relax'][0] && 'Tage geübt' === $kn['relax'][1] && 'up' === $kn['relax'][2] && '4,1' === $kn['logbuch'][0] && '9 / 30' === $kn['essen'][0] && '7' === $kn['selbst'][0] && '10' === $kn['matrix'][0] && '8 / 30' === $kn['zaehler'][0] && '2 / 30' === $kn['ruhepol'][0], 'Kennzahlen der Bereiche falsch: ' . json_encode( $kn, JSON_UNESCAPED_UNICODE ) );
	p( 1 === preg_match( '#data-k="nacht".*?<span class="kz">20 %<em class="up">▲</em></span><small>Erinnerungsquote</small>#s', $seite ), 'Kachel Nachtlabor zeigt 20 % Erinnerungsquote mit Pfeil nach oben' );
	// Meine Woche: Serie, 7 Tage, Sätze zum Antippen
	p( 1 === preg_match( '#<b>🔥 5</b><span>Tage in Folge · 5 von 7 aktiv</span>#u', $seite ), 'Meine Woche: Serie 5, 5 von 7 Tagen aktiv' );
	$sz = mxfn_woche_saetze( $uid ); p( count( $sz ) >= 1 && count( $sz ) <= 3 && 'Logbuch: an 7 Tagen aktiv, 5 mehr als letzte Woche' === $sz[0][0] && 'logbuch' === $sz[0][1], 'Meine Woche: bis zu drei Sätze, das größte Plus zuerst: ' . json_encode( $sz, JSON_UNESCAPED_UNICODE ) );
	p( count( $sz ) === substr_count( explode( 'class="mxfn-2"', $seite )[0], '<li><button type="button" data-geh="' ), 'jeder Satz öffnet seine Karte' );
	// Karte Meine Woche: Bereiche, was oft offen bleibt
	$t = mxfn_karte( $uid, 'tag' ); p( false !== strpos( $t, 'Alles im Detail' ), 'Meine Woche hat den Reiter Alles im Detail' );
	p( false !== strpos( $t, '<p class="mxfn-satz">Du warst an 5 der letzten 7 Tage aktiv, weniger als in den 7 Tagen davor (6). In 30 Tagen waren es 13, mehr als in den 30 Tagen davor (2).</p>' ), 'Meine Woche: der Satz nennt 7 und 30 Tage' );
	p( '5 / 7' === $zahl( $t, 'Aktive Tage · 7 Tage' ) && '13 / 30' === $zahl( $t, 'Aktive Tage · 30 Tage' ) && '5' === $zahl( $t, 'Tage in Folge' ) && 1 === preg_match( '#<b>5 / 7 <em class="dn">▼</em></b>#', $t ), 'Meine Woche: drei Zahlen mit Vergleich' );
	p( 30 === preg_match_all( '#<span class="s[0-3]( h)?( pf)?" title=#', $t ) && 1 === substr_count( $t, ' h" title="18.11.' ) && 13 === preg_match_all( '#<span class="s[1-3]( h)?( pf)?" title=#', $t ) && false !== strpos( $t, 'Du nutzt 9 von 9 Bereichen.' ), 'Meine Woche: Kalender mit 30 Tagen, 13 davon aktiv, heute markiert' );
	$td = $teil( $t, 'd' ); p( 1 === preg_match( '#Aktive Tage pro Woche · 8 Wochen.*?<b>5</b>.*?<small>2\.11\..*?<b>3</b>.*?<small>16\.11\.#s', $td ) && false !== strpos( $td, 'An welchen Wochentagen · 90 Tage' ) && false !== strpos( $td, 'Punkte in den letzten 7 Tagen: <b>+' ) && false !== strpos( $td, 'Dein erster aktiver Tag: <b>18.10.2026</b>' ), 'Meine Woche, Alles im Detail: Wochen, Wochentage, Punkte, erster Tag' );
	$t2 = mxfn_karte( 2, 'tag' ); p( false !== strpos( $t2, 'Rund um deine Woche' ) && false !== strpos( $t2, 'An Tagen mit drei oder mehr Bereichen ist deine Stimmung höher' ) && false !== strpos( $t2, 'Die deutlichsten Zusammenhänge' ) && substr_count( explode( 'Die deutlichsten Zusammenhänge', $t2 )[1], '<li><b>' ) - substr_count( explode( 'Insgesamt', $t2 )[1] ?? '', '<li><b>' ) <= 5, 'Meine Woche, Zusammenhänge: eigener Block und höchstens fünf weitere' );
	p( 2 === substr_count( $t, '<em aria-hidden="true">★</em>' ) && false !== strpos( $t, '★ alles geschafft' ) && false !== strpos( $t, 'Perfekte Tage (alles in „Mein Tag“ geschafft): <b>3</b>' ), 'Meine Woche: perfekte Tage mit Stern im Kalender und Gesamtzahl' );
	p( false === strpos( $t, 'Konto &amp; Settings' ) && false === strpos( $t, 'Was bei dir zusammenhängt' ), 'Meine Woche: langer Hinweis und die Gesamtliste der Zusammenhänge sind raus' );
	p( substr_count( $t, 'class="mxfn-br"' ) === 9 && 1 === preg_match( '#data-geh="nacht".*?<b>12</b><em class="up">#s', $t ) && strpos( $t, 'data-geh="nacht"' ) < strpos( $t, 'data-geh="matrix"' ), 'Meine Woche: aktive Tage je Bereich, sortiert, Nachtlabor 12 mit Pfeil' );
	p( false !== strpos( $t, 'Längste Serie: <b>7 Tage</b>' ) && false !== strpos( $t, 'Aktive Tage gesamt: <b>15</b>' ), 'Meine Woche: längste Serie und aktive Tage' );
	p( 1 === preg_match( '#Das lässt du oft aus.*?Atemübung</span>.*?<b>1 / 5</b>#s', $t ) && 1 === preg_match( '#Das läuft gut.*?Traum eintragen</span>.*?<b>5 / 5</b>#s', $t ), 'was oft offen bleibt und was gut läuft stimmt nicht' );
	p( isset( $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['d'] ) && 0 === $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['d'][1] && 1 === $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['a'][1] && ! isset( $GLOBALS['M']['mxfn_tg'][ tag( 0 ) ]['st_heute'] ), 'der Stand von heute wird gemerkt (wie in Mein Tag gezählt)' );
	p( false === strpos( $t, 'Alles, was du bisher eingetragen hast' ) && false === strpos( $t, 'Wie es dir ging' ), 'Meine Woche: die Gesamtliste und die Stimmung sind raus' );
	// Level: Balken zu den nächsten Abzeichen, Regeln hinter dem i
	$v = mxfn_karte( $uid, 'level' ); p( 'Überblick,Alles im Detail' === $reiter( $v ) && false !== strpos( $v, 'Noch 481 Punkte bis „Wanderer“' ), 'Level-Karte: Satz oder Reiter fehlen' );
	p( 1 === preg_match( '#Deine nächsten Abzeichen.*?50 Träume</b><small>37 von 50</small>#s', $teil( $v, 'u' ) ), 'Balken zum nächsten Abzeichen fehlt (37 von 50 Träume)' );
	p( 0 === substr_count( $v, '<details' ) && false !== strpos( $teil( $v, 'd' ), 'Die 9 Level' ) && '719' === $zahl( $v, 'Punkte' ) && 1 === preg_match( '#Woher deine Punkte kommen.*?Nachtlabor</span>.*?<b>244</b>.*?Dabei sein</span>.*?<b>198</b>.*?Gemeinschaft</span>.*?<b>17</b>#s', $teil( $v, 'u' ) ), 'Level: woher die Punkte kommen steht je Bereich offen im Überblick, die Level-Liste offen im Detail' );
	$vp = explode( 'Alle Punkte im Einzelnen', $teil( $v, 'd' ) )[1] ?? '';
	p( false !== strpos( $vp, '<td>Aktive Tage</td><td>15</td><td>× 10</td><td><b>150</b></td>' ) && false !== strpos( $vp, '<td>Astralreisen (zusätzlich)</td><td>1</td><td>× 15</td><td><b>15</b></td>' ) && false !== strpos( $vp, '<td>Erreichte Stufen</td><td>9</td><td>× 10</td><td><b>90</b></td>' ) && false !== strpos( $vp, '<tr class="nu"><td>Beiträge in Talk (höchstens 2 pro Tag)</td><td>0</td>' ) && false !== strpos( $vp, '<td>320</td><td>× ⅕</td><td><b>64</b></td>' ) && 8 === substr_count( $vp, '<tr class="g">' ), 'Level, Detail: jede Regel mit Anzahl, Wert und Punkten, nach acht Bereichen' );
	// Punkte (1.504.0): die Summe stimmt mit den Zeilen überein, es gibt für alles eine Regel, und Punkte sinken nie
	$pk = mxtg_punkte( 1, mxtg_werte( 1 ) ); $sum = 0; foreach ( $pk['zeilen'] as $x ) { $sum += $x['p']; }
	p( 719 === $pk['punkte'] && $sum === $pk['punkte'] && 39 === count( $pk['zeilen'] ) && 2 === $pk['zeilen']['chd']['n'] && 1 === $pk['zeilen']['chz']['n'] && 6 === $pk['zeilen']['w52w']['n'] && 5 === $pk['zeilen']['hypno']['n'], 'Punkte: 719 aus 39 Regeln, Wochenchallenge 2 Mal dabei und 1 Mal geschafft: ' . $pk['punkte'] . ' / ' . count( $pk['zeilen'] ) );
	$mh = $GLOBALS['M']['mxnl_ent']; $GLOBALS['M']['mxnl_ent'] = array(); $pk2 = mxtg_punkte( 1, mxtg_werte( 1 ) ); $GLOBALS['M']['mxnl_ent'] = $mh;
	p( 2 === $pk2['zeilen']['hyp']['n'] && 719 === $pk2['punkte'] && 5 === (int) $GLOBALS['M']['mxtg_pz']['max']['bolt'], 'Punkte sinken nicht, wenn alte Tage aus dem Speicher fallen (Hypnose)' );
	$GLOBALS['M']['mxbn_ue'] = array( 'w' => tag( 2 ), 't' => array( tag( 2 ), tag( 1 ), tag( 0 ) ) ); $pk3 = mxtg_punkte( 1, mxtg_werte( 1 ) ); $GLOBALS['M']['mxbn_ue'] = array( 'w' => tag( -5 ), 't' => array( tag( -5 ), tag( -4 ) ) ); $pk4 = mxtg_punkte( 1, mxtg_werte( 1 ) );
	p( 3 === $pk3['zeilen']['ue']['n'] && 5 === $pk4['zeilen']['ue']['n'] && 724 === $pk4['punkte'], 'Übung der Woche: die Tage früherer Wochen bleiben im Konto (3, dann 5)' );
	unset( $GLOBALS['M']['mxbn_ue'] ); $GLOBALS['M']['mxtg_pz']['ue'] = array(); unset( $GLOBALS['M']['mxtg_pz']['max']['ue'] );
	$GLOBALS['M']['mxbn_p'] = array( 'Der Helfer' => array( 'angst' => 'Angst, nicht zu genügen', 'pol' => 'Fürsorge', 'stufe' => 2 ), 'Der Streber' => array( 'will' => '', 'stufe' => 1 ) ); $pk5 = mxtg_punkte( 1, mxtg_werte( 1 ) ); unset( $GLOBALS['M']['mxbn_p'], $GLOBALS['M']['mxtg_pz']['max']['pfeld'], $GLOBALS['M']['mxtg_pz']['max']['pstufe'] );
	p( 2 === $pk5['zeilen']['pfeld']['n'] && 3 === $pk5['zeilen']['pstufe']['n'] && 34 === $pk5['zeilen']['pfeld']['p'] + $pk5['zeilen']['pstufe']['p'], 'Aspekt-Profil: 2 ausgefüllte Felder und 3 Stufen im Rad' );
	p( array( 0, 100, 400, 1200, 3000, 6000, 12000, 25000, 50000 ) === array_column( mxtg_level_liste(), 0 ) && 5 === mxtg_level( 3000 )['nr'] && 4 === mxtg_level( 2999 )['nr'], 'Neue Level-Grenzen' );
	p( false !== strpos( $teil( $v, 'u' ), 'In den letzten 30 Tagen: <b>+119 Punkte</b> <em class="up">▲</em>, in den 30 Tagen davor +100.' ) && false !== strpos( $teil( $v, 'u' ), 'Bei diesem Tempo erreichst du „Wanderer“ in etwa 142 Tagen.' ), 'Level: Punkte in 30 Tagen gegen die 30 davor und das Tempo zum nächsten Level' );
	$vo = explode( 'Die 9 Level', explode( 'Noch offen: die jeweils nächste Stufe', $teil( $v, 'd' ) )[1] ?? '' )[0];
	p( false !== strpos( $vo, '30 Reality Switches</b><small>11 von 30</small>' ) && false === strpos( $vo, '50 Reality Switches' ) && false === strpos( $vo, '100 Reality Switches' ) && false === strpos( $vo, '200 Träume' ) && false !== strpos( $vo, '30 Karten</b><small>4 von 30</small>' ) && false === strpos( $vo, '100 Karten' ), 'Level, Noch offen: je Reihe nur die nächste Stufe, jede mit Stand' );
	p( 1 === preg_match( '#Noch offen: einmalige Abzeichen.*?<div class="mxfn-ez">.*?<b>Erste Frage an FLUX</b><small>Du hast FLUX deine erste Wochenfrage gestellt\.</small>.*?<b>7 Tage in Folge \(Tagebuch\)</b><small>Sieben Tage#s', $teil( $v, 'd' ) ) && strpos( $teil( $v, 'd' ), 'Noch offen: die jeweils nächste Stufe</h4>' ) < strpos( $teil( $v, 'd' ), 'Noch offen: einmalige Abzeichen</h4>' ) && false === strpos( explode( 'Noch offen: einmalige Abzeichen', $vo )[0], 'Erste Frage an FLUX' ), 'Level, Noch offen: einmalige Abzeichen stehen getrennt, die Beschreibung unter dem Titel' );
	p( false === strpos( $vo, '30 Tage in Folge (Tagebuch)' ) && false !== strpos( $vo, 'Woche 10 erreicht' ) && false === strpos( $vo, 'Woche 4 erreicht' ) && false !== strpos( $teil( $v, 'd' ), '<b>Woche 4 erreicht</b><small>Geschafft</small>' ), 'Level, einmalige Abzeichen: auch hier nur die nächste Stufe (7 vor 30 Tagen, Woche 10 nach geschaffter Woche 4)' );
	p( array( 'karten', 'karten', 'karten', 'checkins' ) === array_slice( array_values( mxfn_abz_reihen( mxtg_werte( 1 ) ) ), 0, 4 ), 'Abzeichen-Reihen: die drei Karten-Abzeichen gehören zusammen' );
	// 52 Wochen
	$wo = mxfn_karte( $uid, 'woche' ); p( '7 / 52' === $zahl( $wo, 'Woche' ) && false === strpos( $wo, 'mxfn-tabs' ) && false === strpos( $wo, 'Alle 52 Wochen' ), '52 Wochen: Woche 7 von 52, ohne den Reiter „Alles im Detail“' );
	p( false !== strpos( $wo, 'Du bist in Woche 7 von 52: „Aufgabe 7“. In dieser Woche warst du an 3 Tagen dran, in der Woche davor an 3.' ) && '3 / 7' === $zahl( $wo, 'Tage diese Woche' ) && false === strpos( $wo, 'vom Jahresweg' ), '52 Wochen: Satz mit der Aufgabe, ohne den doppelten Prozent-Balken' );
	p( 1 === preg_match( '#<h4>Diese Woche</h4>.*?<b>Aufgabe 7</b>.*?Pfad „Aufwachen“: Woche 7 von 52.*?Woche 8 kannst du ab dem 22\.11\. beginnen\.#s', $wo ) && strpos( $wo, 'Diese Woche</h4>' ) < strpos( $wo, 'Rückblick' ), '52 Wochen: Aufgabe, Pfad und Start der nächsten Woche stehen oben' );
	p( 1 === preg_match( '#Woche 7 · Aufgabe 7</span>.*?<b>3 / 7</b>.*?Woche 5 · Aufgabe 5</span><i><u style="width:21%"></u></i><b>3 / 14</b>#s', $wo ), '52 Wochen, Rückblick: eine Woche, in der man 14 Tage blieb, zählt gegen 14 Tage' );
	// Logbuch: Satz, drei Zahlen, Teppich offen, was guttut; Zusammenhänge und Details in den Reitern
	$l = mxfn_karte( $uid, 'logbuch' ); p( 'Überblick,Zusammenhänge,Alles im Detail' === $reiter( $l ), 'Logbuch: drei Reiter' );
	$lu = $teil( $l, 'u' ); $lz = $teil( $l, 'z' ); $ld = $teil( $l, 'd' );
	p( false !== strpos( $lu, 'Deine Stimmung liegt im Schnitt bei 4,1 von 5, höher als in den 30 Tagen davor (2).' ) && '4,1' === $zahl( $lu, 'Stimmung · davor 2' ) && '4' === $zahl( $lu, 'Schlaf · davor 2' ), 'Logbuch: Satz und Zahlen (30 Tage gegen die 30 davor)' );
	p( 84 === substr_count( explode( '</div>', explode( 'mxfn-tep">', $lu )[1] )[0], '<i' ) && false === strpos( $lu, '<details' ), 'Logbuch: der Stimmungs-Teppich (84 Felder) steht offen im Überblick' );
	// „Das tut dir gut / Das zieht dich runter“ prüft seit 1.483.0 tests/gut-schlecht-test.php
	// Logbuch (1.509.0): alter Block raus, Zyklusphasen und „Was sonst auffällt“ im neuen Aussehen, Lichtblicke nur als Zahl
	p( false !== strpos( $lu, 'Eingetragen hast du an 9 von 30 Tagen.' ), 'Logbuch: Tage eingetragen im Satz' );
	p( false !== strpos( $lz, 'So geht es dir in deinem Zyklus' ) && false !== strpos( $lz, 'Am besten geht es dir in der Phase <b>Eisprung</b>, am schwersten in der Phase <b>Periode</b>.' ) && 1 === preg_match( '#<td>Periode</td><td>2,8</td><td>2,5</td><td>5</td>#', $lz ) && false === strpos( $lz, 'Vor dem Eisprung' ) && false !== strpos( $lz, '<b>Periode</b>: 💗 Müde, Traurig · 🩹 Krämpfe' ), 'Logbuch: Zyklusphasen (erst ab 3 Tagen)' );
	p( 1 === preg_match( '#Was dir sonst guttut.*?<b>Magnesium</b><small>Stimmung \+0,6 · Energie \+0,2 am selben Tag · 9 Tage mit, 11 ohne.*?am nächsten Tag#s', $lz ) && 1 === preg_match( '#Was dich sonst runterzieht.*?<b>Kaffee am Abend</b>#s', $lz ) && false === strpos( $lz, 'Zu selten' ) && false === strpos( $lz, '<b>Meditation</b>' ) && false === strpos( $lz, 'Ungesunde' ), 'Logbuch: was sonst auffällt (ab 8 Tagen, ohne Doppeltes)' );
	foreach ( array( 'Alle Zusammenhänge aus dem Logbuch', '📊 Auswertung', 'Der Wütende', 'Lichtblick Nummer', 'Weitere Lichtblicke', '<details' ) as $w ) { p( false === strpos( $l, $w ), 'Logbuch: „' . $w . '“ darf nicht mehr vorkommen' ); }
	foreach ( array( 'Verlauf pro Woche · 8 Wochen', 'Wie dein Tag verläuft', 'Deine Stimmung nach Wochentag', 'Was du am häufigsten fühlst · 30 Tage', 'Dein Körper · 30 Tage', 'Wie lange du schläfst · 30 Tage', 'Sport · 30 Tage', 'Beziehung, Lichtblicke, Tagebuch · 30 Tage', 'Zyklus heute: <b>Zyklustag 12', 'Tagebuch-Einträge: <b>', 'Lichtblicke im Glas: <b>9</b>' ) as $w ) { p( false !== strpos( $ld, $w ), 'Logbuch, Alles im Detail: „' . $w . '“ fehlt' ); }
	p( 1 === preg_match( '#Kopfschmerz</span>.*?<b>3 <em class="up">▼</em>.*?Übelkeit</span>.*?<b>1 <em class="dn">▲</em>#s', $ld ) && '3,5' === $zahl( $ld, 'Körpergefühl (von 5)' ), 'Körper: Beschwerden auch vom Morgen gezählt (Kopfschmerz 3), Körpergefühl 3,5' );
	p( 1 === preg_match( '#Freude</span>.*?<b>9 <em class="eq">▲</em>.*?Ruhe</span>.*?<b>4 <em class="eq">▼</em>#s', $ld ) && '3 / 30' === $zahl( $ld, 'Tage mit Sport' ) && '195' === $zahl( $ld, 'Minuten' ) && '9' === $zahl( $ld, 'Lichtblicke' ) && '6' === $zahl( $ld, 'Tagebuch-Einträge' ) && '4' === $zahl( $ld, 'Beziehung (von 5)' ), 'Gefühle, Sport, Lichtblicke, Tagebuch, Beziehung: Zahlen der 30 Tage' );
	p( 1 === preg_match( '#<td>16\.11\.</td><td>4,3</td><td>3</td><td>4</td>#', $ld ) && 1 === preg_match( '#<td>Abends</td><td>4,1</td><td>2,6</td>#', $ld ) && 1 === preg_match( '#<b>4,6</b><i><u style="height:100%"></u></i><small>Sa#', $ld ) && false === strpos( $ld, '<small>Di</small>' ), 'Verlauf pro Woche, Tageszeit und Wochentag' );
	p( 1 === substr_count( $l, '🙂' ), 'Logbuch: die Stimmung steht nur einmal als Zahl' );
	// Ernährung
	$e = mxfn_karte( $uid, 'essen' ); $eu = $teil( $e, 'u' ); p( false !== strpos( $eu, 'Ziel 1.800 kcal' ) && false !== strpos( $eu, 'höchstens 50 g' ) && false !== strpos( $eu, 'An 7 von 7 eingetragenen Tagen hast du dein Eiweißziel erreicht.' ), 'Ernährung: Satz und Schnitt gegen Tagesziel' ); p( 7 === substr_count( $teil( $e, 'd' ), '<tr><td>' ), 'Ernährung: Tag für Tag (7 Tage) im Detail' );
	p( '7 / 7' === $zahl( $e, 'Tage Eiweißziel erreicht' ) && '9' === $zahl( $e, 'Tage in 30 Tagen' ), 'Ernährung: Eiweißziel an 7 von 7 Tagen, 9 Tage eingetragen' );
	p( 1 === preg_match( '#regelmäßig zu kurz kommt.*?Magnesium</span>.*?<b>45 %<small>7 / 7 Tage#s', $eu ) && false === strpos( $e, 'Vitamin C</span>' ) && false === strpos( $e, 'Zink</span>' ) && false !== strpos( $eu, 'Gut versorgt: 2 Stoffe' ), 'zu kurz: nur Magnesium (45 % mit Supplement), Vitamin C und Zink sind versorgt' );
	// „Das tut dir gut / Das zieht dich runter“ prüft seit 1.483.0 tests/gut-schlecht-test.php
	$tg = mxfn_essen_tag( array( 'ern_m' => array( array( 'kc' => 600, 'ep' => 40, 'kh' => 12, 'fe' => 45 ), array( 'it' => array( 1 ) ) ) ) ); p( 910.0 === $tg['en'] && 66.0 === $tg['pr'] && 100.0 === $tg['alle']['mg'], 'Tageswerte der Ernährung falsch gerechnet' );
	// Selbsterkenntnis
	$s = mxfn_karte( $uid, 'selbst' ); $su = $teil( $s, 'u' ); $sd = $teil( $s, 'd' );
	// Selbsterkenntnis (1.507.0): ein Zeitraum, drei Zahlen, Trigger mit neutralem Pfeil, kein alter Block mit Umschalter mehr
	$sz = $teil( $s, 'z' );
	p( false !== strpos( $s, 'In den letzten 30 Tagen hast du in 43 % der Fälle bewusst gewählt, wer am Steuer ist, seltener als in den 30 Tagen davor (67 %). Eingetragen hast du an 7 von 30 Tagen.' ), 'Selbsterkenntnis: Satz oben' );
	p( '7' === $zahl( $s, 'Aspektwechsel in 30 Tagen' ) && '43 %' === $zahl( $s, 'Bewusst gewählt' ) && '3' === $zahl( $s, 'Trigger in 30 Tagen' ) && 1 === preg_match( '#<b>3 <em class="eq">▲</em></b><small>Trigger in 30 Tagen#', $s ), 'Selbsterkenntnis: drei Zahlen, Trigger-Pfeil neutral' );
	p( false !== strpos( $su, 'Vom Mitspieler zum Beobachter · 8 Wochen' ) && false !== strpos( $su, 'Bewusst gewählt' ) && false !== strpos( $su, 'Dein Rad der Aspekte in Stufen' ), 'Selbsterkenntnis: Hauptgrafik und Rad im Überblick' );
	p( 1 === preg_match( '#Wer am Steuer war · 30 Tage.*?Der Helfer</span>.*?<b>3 <em class="eq">▲</em>.*?Der Streber</span>.*?<b>2 <em class="eq">▲</em>.*?👁 Beobachter</span>.*?<b>2 <em class="up">▲</em>#s', $su ), 'Wer am Steuer war: 30 Tage gegen die 30 davor, Beobachter mit Wertung' );
	p( false !== strpos( $sz, '<b>Arbeit</b>: meist Der Helfer (4 von 10)' ) && false !== strpos( $sz, '<b>Kritik</b>: es reagiert meist Der Helfer (2 von 3)' ) && false === strpos( $sz, '<b>Lärm</b>' ) && false !== strpos( $sz, 'Aspekte und Zyklus' ), 'Selbsterkenntnis, Zusammenhänge: Situation, Auslöser, Zyklus' );
	foreach ( array( 'Wie Wechsel entstehen · 90 Tage', 'Wo du wechselst · 90 Tage', 'Wann du wechselst · 90 Tage', 'An welchen Wochentagen · 90 Tage', 'Deine Trigger · 30 Tage', 'Was dich am häufigsten auslöst · 90 Tage', 'Welche Aspekte reagieren · 90 Tage', 'Wann Trigger passieren · 90 Tage', 'Stärke deiner Trigger pro Monat', 'Deine Glaubenssätze', 'Glaubenssätze nach Thema', 'Womit du in den Tag startest · 90 Tage', 'Davon als Beobachter: <b>3</b>', 'Trigger festgehalten: <b>5</b>', 'Gespräche mit Aspekten', 'Aspekt-Profile ausgefüllt: <b>1 von 16</b>' ) as $w ) { p( false !== strpos( $sd, $w ), 'Selbsterkenntnis, Alles im Detail: „' . $w . '“ fehlt' ); }
	foreach ( array( 'Aspekte im Detail', 'Was dich auslöst', 'data-act="aus"', 'mxfn-aus', 'Woche</button>', 'vier Wochen davor' ) as $w ) { p( false === strpos( $s, $w ), 'Selbsterkenntnis: „' . $w . '“ darf nicht mehr vorkommen' ); }
	p( '3' === $zahl( $sd, 'Trigger' ) && '3' === $zahl( $sd, 'Stärke im Schnitt (von 5)' ) && 1 === preg_match( '#<b>3 <em class="up">▼</em></b><small>Stärke im Schnitt#', $sd ), 'Trigger: Zahl und Stärke (weniger ist besser)' );
	p( 1 === preg_match( '#Wann Trigger passieren.*?Morgens</span>.*?<b>1</b>.*?Mittags</span>.*?<b>2</b>.*?Abends</span>.*?<b>1</b>#s', $sd ) && 1 === preg_match( '#Stärke deiner Trigger pro Monat.*?<b>4,5</b>.*?<small>Okt.*?<b>3</b>.*?<small>Nov#s', $sd ) && false === strpos( $sd, '<small>Sep' ), 'Trigger: Tageszeit und Stärke pro Monat' );
	p( 1 === preg_match( '#Womit du in den Tag startest.*?Der Müde</span>.*?<b>2</b>#s', $sd ) && 1 === preg_match( '#Glaubenssätze nach Thema.*?Geld</span>.*?<b>2</b>#s', $sd ), 'Start-Aspekt und Glaubenssätze nach Thema' );
	p( '1' === $zahl( $sd, 'Stärkend' ) && '2' === $zahl( $sd, 'Bremsend' ) && '1' === $zahl( $sd, 'Davon umgewandelt' ) && '1' === $zahl( $sd, 'Noch offen' ), 'Glaubenssätze nach stärkend, bremsend, umgewandelt, offen falsch' );
	// Matrix
	// Matrix & Realität (1.506.0): vier Arten in 30 Tagen mit Vergleich, Verlauf, Aufschlüsselungen über 90 Tage, keine 7-Tage-Tabelle und keine Eintragsliste mehr
	$m = mxfn_karte( $uid, 'matrix' ); $md = $teil( $m, 'd' ); $mu = $teil( $m, 'u' );
	foreach ( array( 'Reality Switch', 'Realitäts&shy;bruch', 'Bewusst&shy;seins&shy;bruch', 'Traumzeichen im Alltag', 'Die vier Arten · 30 Tage', 'Verlauf pro Monat', 'Was dir am häufigsten auffällt · 90 Tage', 'Wo es passiert · 90 Tage', 'Wann am Tag · 90 Tage', 'An welchen Wochentagen · 90 Tage', 'Am häufigsten: Reality Switch.' ) as $w ) { p( false !== strpos( $m, $w ), 'Matrix: „' . $w . '“ fehlt' ); }
	foreach ( array( 'Deine letzten Einträge', 'Letzte 7 Tage', '<table', 'Der Schlüssel lag', 'Anderes</span>', 'Nach Art', '(insgesamt)', '🌙 Traumzeichen' ) as $w ) { p( false === strpos( $m, $w ), 'Matrix: „' . $w . '“ darf nicht mehr vorkommen' ); }
	p( '10' === $zahl( $m, 'Einträge in 30 Tagen' ) && '10 / 30' === $zahl( $m, 'Tage mit Eintrag' ) && '2,3' === $zahl( $m, 'im Schnitt pro Woche' ), 'Matrix: die drei Zahlen stimmen nicht' );
	p( false !== strpos( $m, '10 Einträge an 10 Tagen' ), 'Matrix: Satz oben nennt Einträge und Tage' );
	p( 1 === preg_match( '#Reality Switch</span><i><u style="width:100%"></u></i><b>3 .*?Bewusst&shy;seins&shy;bruch</span><i><u style="width:67%"></u></i><b>2 .*?Traumzeichen im Alltag</span><i><u style="width:67%"></u></i><b>2 #s', $mu ), 'Matrix: vier Arten in 30 Tagen falsch' );
	p( 1 === preg_match( '#<b>1</b><i><u style="height:10%"></u></i><small>Sep.*?<b>3</b><i><u style="height:30%"></u></i><small>Okt.*?<b>10</b><i><u style="height:100%"></u></i><small>Nov#s', $mu ), 'Matrix: Verlauf pro Monat falsch' );
	p( 1 === preg_match( '#Wann am Tag.*?4 Einträge ohne Uhrzeit zählen hier nicht mit.*?Morgens</span>.*?<b>4</b>.*?Abends</span>.*?<b>5</b>.*?Nachts</span>.*?<b>1</b>#s', $md ), 'Matrix: Tageszeit (Morgens 5–11, Abends 17–23, Nachts 23–5), ohne Uhrzeit nicht mitgezählt' );
	p( 1 === preg_match( '#Wo es passiert.*?Zuhause</span>.*?<b>5</b>.*?Unterwegs</span>.*?<b>5</b>#s', $md ) && 1 === preg_match( '#Was dir am häufigsten auffällt.*?<b>7</b>.*?<b>7</b>#s', $md ), 'Matrix: Was und Wo falsch' );
	p( false !== strpos( $md, 'Insgesamt: <b>14 Einträge</b> seit dem' ), 'Matrix: Gesamtzahl und erster Eintrag' );
	p( 'Morgens' === mxfn_tageszeit( 5 ) && 'Morgens' === mxfn_tageszeit( 10 ) && 'Mittags' === mxfn_tageszeit( 11 ) && 'Abends' === mxfn_tageszeit( 17 ) && 'Abends' === mxfn_tageszeit( 22 ) && 'Nachts' === mxfn_tageszeit( 23 ) && 'Nachts' === mxfn_tageszeit( 4 ), 'Tageszeit: Grenzen falsch' );
	// Nachtlabor (1.500.0): oben der Fokus mit Stufe, dann die Traumkurve der letzten 30 Tage und was wirkt
	$n = mxfn_karte( $uid, 'nacht' ); $nu = $teil( $n, 'u' ); $nd = $teil( $n, 'd' ); $nz = $teil( $n, 'z' );
	p( false !== strpos( $nu, 'Deine Erinnerungsquote liegt bei 20 %: an so vielen Tagen erinnerst du dich an einen Traum, öfter als in den 30 Tagen davor (3 %).' ) && '7' === $zahl( $nu, 'Träume in 30 Tagen' ) && '1' === $zahl( $nu, 'Klarträume in 30 Tagen' ) && '4' === $zahl( $nu, 'Eingetragene Träume in Folge · beste Serie 4' ), 'Nachtlabor: Satz und Zahlen (Träume, Zahl zum Fokus, Träume in Folge)' );
	p( false === strpos( $n, 'Erinnerungsquote (30 Tage)' ) && 1 === substr_count( $n, '20 %' ), 'Nachtlabor: die Quote steht in der Karte nur noch im Satz' );
	p( false !== strpos( $nu, 'Dein Fokus: ✨ Klartraum' ) && false !== strpos( $nu, 'Stufe 3 von 16' ) && false !== strpos( $nu, 'Als Nächstes: <b>Stufe 4</b> · an 7 Tagen geübt (3 von 7)' ) && 1 === preg_match( '#Erinnern</small><b>5 / 8</b>.*?Hypnagog</small><b>1 / 8</b>.*?Astral</small><b>0 / 13</b>#s', $nu ), 'Nachtlabor: Fokus mit Stufe, nächstem Schritt und den anderen drei Wegen' );
	p( strpos( $nu, 'Dein Fokus' ) < strpos( $nu, 'Deine Traumkurve · 30 Tage' ) && strpos( $nu, 'Deine Traumkurve' ) < strpos( $nu, 'Was bei dir wirkt' ), 'Nachtlabor: Reihenfolge Fokus, Traumkurve, Was wirkt' );
	$tk = explode( '<p class="mxfn-tkl">', explode( '<div class="mxfn-tk">', $nu )[1] ?? '' )[0];
	p( 30 === substr_count( $tk, '<i' ) && 6 === substr_count( $tk, '<u class="e">' ) && 1 === substr_count( $tk, '<u class="k">' ) && 1 === substr_count( $tk, '<u class="y">' ) && 2 === substr_count( $tk, '<i class="n"' ) && false === strpos( $n, '<svg' ) && false === strpos( $n, '#7c4dff' ), 'Traumkurve: 30 Tage, ein Kästchen je Traum (6 Träume, 1 Klartraum, 1 hypnagog), 2 Tage nichts erinnert, ohne Lila: ' . substr_count( $tk, '<u class="e">' ) );
	p( false !== strpos( $nu, 'Klartraum oder Astralreise</span>' ) && false !== strpos( $nu, 'hypnagog</span>' ) && false === strpos( $nu, 'Traum mittags' ), 'Traumkurve: die Legende nennt nur, was vorkommt' );
	p( 1 === preg_match( '#Was bei dir wirkt.*?Ich erinnere mich an meine Träume</span>.*?<b>5 / 6</b>.*?MILD</span>.*?<b>4 / 6</b>#s', $nu ) && false === strpos( $n, 'Nur viermal' ) && false === strpos( $n, 'Nur zweimal' ), 'Was wirkt: Intention 5 von 6 vor Technik 4 von 6, erst ab 5 Nächten' );
	p( false !== strpos( $nz, 'Spät gegessen</b><small>Traum erinnert in 4 von 8 Nächten, sonst in 12 von 12' ) && false !== strpos( $nz, 'Danach erinnerst du dich seltener' ) && false === strpos( $nz, 'Kommt nur dreimal vor' ) && false === strpos( $nz, 'Einschlaf-Ritual' ) && false === strpos( $nz, '<details' ), 'Nachtlabor, Zusammenhänge: Faktoren erst ab 8 Nächten mit und 8 ohne' );
	p( false === strpos( $n, 'mxfn-28' ) && false === strpos( $n, 'Auswertung nach Zeitraum' ) && false === strpos( $n, 'Letzte 28 Nächte' ) && false === strpos( $n, 'data-nap' ), 'Nachtlabor: 28 Nächte und der Umschalter Woche/Monat/Jahr sind raus' );
	p( 1 === preg_match( '#Was du erlebt hast · 30 Tage.*?Träume</span>.*?<b>7</b>.*?Klarträume</span>.*?<b>1</b>.*?Zeichen im Traum erkannt</span>.*?<b>1</b>.*?Hypnagoge Erlebnisse</span>.*?<b>1</b>.*?Astral-Übungen</span>.*?<b>1</b>#s', $nd ) && false === strpos( $nd, 'Präluzide' ), 'Nachtlabor, Detail: was du erlebt hast, ohne Nullen' );
	p( false !== strpos( $nd, 'Im Schnitt <b>3,9 von 5</b>' ) && 1 === preg_match( '#Nacht und Mittagsschlaf.*?Nacht</td><td>8</td><td>1</td>.*?Mittagsschlaf</td><td>1</td><td>1</td>#s', $nd ), 'Nachtlabor, Detail: Klarheit und Nacht gegen Mittagsschlaf' );
	p( 1 === preg_match( '#Was in deinen Träumen wiederkehrt.*?Zeichen:</b> Wasser <small>12×</small> · Fliegen <small>7×</small> · Zug <small>4×</small>#s', $nd ) && false === strpos( $nd, 'Hund' ) && false === strpos( $nd, 'Personen' ), 'Nachtlabor, Detail: Traumatlas in Kurzform, je Gruppe höchstens drei' );
	p( false !== strpos( $nd, 'Nächte mit Traum pro Monat' ) && false !== strpos( $nd, 'Klarträume und Astralreisen pro Monat' ) && 1 === preg_match( '#Deine Übungen · 30 Tage.*?An <b>4 von 30 Tagen</b> geübt, mehr als in den 30 Tagen davor \(1\).*?Hypnose und geführte Meditation</span>.*?<b>2</b>#s', $nd ), 'Nachtlabor, Detail: Monate und Übungen mit Hypnose' );
	// Relax & Atmen (1.500.0): drei gleichwertige Teile, außen und oben die geübten Tage
	$r = mxfn_karte( $uid, 'relax' ); $ru = $teil( $r, 'u' ); $rd = $teil( $r, 'd' );
	p( false !== strpos( $ru, 'Du hast an 4 der letzten 30 Tage geübt, mehr als in den 30 Tagen davor (1): 50 Minuten Atmen und 50 Minuten Meditation.' ) && '4 / 30' === $zahl( $ru, 'Tage geübt' ) && '50 Min.' === $zahl( $ru, 'Atmen in 30 Tagen' ) && '50 Min.' === $zahl( $ru, 'Meditation in 30 Tagen' ), 'Relax & Atmen: Satz und Zahlen (Tage geübt, Atmen, Meditation)' );
	p( 3 === substr_count( $ru, '<div class="mxfn-zk">' ) && strpos( $ru, '<h4>🌬 Atmen</h4>' ) < strpos( $ru, '<h4>🧘 Meditation</h4>' ) && strpos( $ru, '<h4>🧘 Meditation</h4>' ) < strpos( $ru, '<h4>🫁 BOLT: deine CO2-Toleranz</h4>' ), 'Relax & Atmen: drei Teile Atmen, Meditation, BOLT im Überblick' );
	p( 1 === preg_match( '#Deine häufigsten Übungen · 30 Tage.*?Box-Atmung 4-4-4-4</span>.*?<b>2 ×</b>#s', $ru ) && 1 === preg_match( '#Deine geführten Meditationen · 30 Tage.*?Körperreise zur Tiefenentspannung</span>.*?<b>2 ×</b>#s', $ru ), 'Relax & Atmen: häufigste Übungen und geführte Meditationen' );
	p( false !== strpos( $ru, 'Letzte Messung gestern: <b>24 Sekunden</b>, das ist ordentlich.' ) && false !== strpos( $ru, 'Im Schnitt der letzten 30 Tage: <b>20,3 s</b> <em class="up">▲</em>, in den 30 Tagen davor 15,5 s.' ) && false !== strpos( $ru, 'Deine erste Messung am 9.10.: 14 s.' ) && false === strpos( $r, 'BOLT heute' ) && false === strpos( $r, 'Seit dem Start' ), 'BOLT: letzte Messung mit Datum, Vergleich 30 Tage gegen die 30 davor' );
	p( 1 === preg_match( '#Wofür du atmest · 30 Tage.*?Entspannen</span>.*?<b>25 Min\.</b>.*?CO2-Toleranz</span>.*?<b>25 Min\.</b>#s', $rd ) && 1 === preg_match( '#Wann am Tag du übst.*?Mittags</span>.*?<b>60 Min\.</b>#s', $rd ), 'Relax & Atmen, Detail: wofür und wann' );
	p( false !== strpos( $rd, '3 Mal gut geschafft' ) && false !== strpos( $rd, 'Empfohlen als Nächstes: Stufen-Training 2: Aufbau' ) && 1 === preg_match( '#Deine Rekorde der Atempause.*?CO2-Treppe</span>.*?<b>31 s</b>#s', $rd ) && false !== strpos( $rd, '1 von 28 geplanten Übungen gemacht' ), 'Relax & Atmen, Detail: Stufen-Training, Rekorde, Wochenplan' );
	p( false === strpos( $r, 'Reality Check' ) && false === strpos( $r, 'Hypnose' ), 'Relax & Atmen: keine anderen Zähler und keine Hypnose (die zählt zum Nachtlabor)' );
	// BOLT und CO2-Training (Konto 6): 14 Messungen, 8 davon mit CO2-Training in den 7 Tagen davor
	$z6 = array_values( array_filter( mxfn_zus( 6 ), function ( $x ) { return false !== strpos( $x['t'], 'CO2-Training' ); } ) );
	p( 1 === count( $z6 ) && array( 'relax', 'relax' ) === $z6[0]['b'] && 'BOLT 25 gegen 18 Sekunden · 8 Messungen mit, 6 ohne' === $z6[0]['s'], 'Zusammenhang CO2-Training und BOLT fehlt: ' . json_encode( mxfn_zus( 6 ), JSON_UNESCAPED_UNICODE ) );
	// Ruhepol (1.505.0): gleicher Aufbau, Gesamt-Stress als Hauptzahl (weniger ist besser), Plan, Säulen
	$rp = mxfn_karte( $uid, 'ruhepol' ); $ru = $teil( $rp, 'u' ); $rd = $teil( $rp, 'd' );
	p( 'Überblick,Alles im Detail' === $reiter( $rp ) && false !== strpos( $ru, 'Dein Gesamt-Stress liegt bei 9 von 20, 3 weniger als beim Start.' ) && '9 / 20' === $zahl( $ru, 'Gesamt-Stress · weniger ist besser' ) && '30 %' === $zahl( $ru, 'vom Plan gemacht' ) && false !== strpos( $ru, '<b>9 / 20 <em class="up">▼</em></b>' ), 'Ruhepol: Satz, drei Zahlen, gesunkener Stress zeigt einen grünen Pfeil nach unten' );
	p( false !== strpos( $ru, 'Seit dem Start ist dein Gesamt-Stress von 12 auf 9 gesunken. Das ist gut: weniger ist besser.' ) && false !== strpos( $ru, 'Stufe jetzt: <b>mittel</b>' ) && false !== strpos( $ru, 'Du bist in <b>Woche 2 von 4</b>. Dein Ziel: Abends leichter abschalten.' ) && false !== strpos( $ru, '10 von 33 geplanten Übungen gemacht' ) && 1 === preg_match( '#Woche 1</span>.*?<b>6 / 21</b>.*?Woche 2</span>.*?<b>4 / 12</b>#s', $ru ), 'Ruhepol, Überblick: Stress-Verlauf in Worten und der Plan mit gemacht von geplant' );
	p( false !== strpos( $ru, 'Im Schnitt <b>5,4 von 10</b> <em class="up">▼</em>, in den 30 Tagen davor 8 · an 8 Tagen eingetragen.' ) && false !== strpos( $ru, 'Dein Stress ist meist abends am höchsten (Ø 6). Am stärksten erlebst du ihn bei „💼 Beruf und Arbeit“ (Ø 6).' ), 'Ruhepol, Überblick: Stress im Moment mit Vergleich und Muster' );
	p( 1 === preg_match( '#Im Plan: gemacht von geplant je Säule.*?Mental</span>.*?<b>0 / 11</b>.*?Nervensystem</span>.*?<b>6 / 11</b>.*?Powermoves</span>.*?<b>4 / 11</b>.*?Das kommt gerade zu kurz: Mental, Powermoves\.#s', $rd ) && 1 === preg_match( '#Frei gewählt: aus dem Werkzeugkasten.*?Nervensystem</span>.*?<b>1 ×</b>#s', $rd ), 'Ruhepol, Detail: Säulen im Plan und frei gewählte Übungen getrennt' );
	p( 1 === preg_match( '#Deine häufigsten Übungen · 30 Tage.*?rund 18 Minuten geübt.*?Langes Ausatmen</span>.*?<b>7 ×</b>#s', $rd ) && 1 === preg_match( '#Beruf und Arbeit</b><small>8 → 6 <em class="up">▼</em></small>#', $rd ) && 1 === preg_match( '#Deine Durchgänge.*?<td>4\.10\. bis 7\.11\.</td><td>48</td><td>15 → 12 <em class="up">▼</em></td>.*?<td>Seit 8\.11\. \(läuft\)</td><td>62</td><td>12 → 9#s', $rd ), 'Ruhepol, Detail: häufigste Übungen mit Minuten, Lebensbereiche, Durchgänge im Vergleich' );
	p( false === strpos( $rp, 'mxst-card' ) && false === strpos( $rp, 'Mit regelmäßigem Üben steigt dein Wert' ) && false === strpos( $ru, 'Ruhepol-Wert' ), 'Ruhepol: die alte eingebettete Ansicht ist raus, der Ruhepol-Wert steht nur noch im Detail' );
	p( '<em class="up">▼</em>' === mxfn_pfeil_weniger( 3, 5 ) && '<em class="dn">▲</em>' === mxfn_pfeil_weniger( 5, 3 ), 'Pfeil für „weniger ist besser“' );
	// Meine Zähler: eine Zeile je Zähler (30 Tage), ein Zähler im Detail per Auswahl
	$zk = mxfn_karte( $uid, 'zaehler' ); $zu = $teil( $zk, 'u' ); if ( '' === $zu ) { $zu = $zk; }
	p( false !== strpos( $zk, 'Du hast an 8 der letzten 30 Tage gezählt' ) && false !== strpos( $zk, 'Am treuesten bist du bei „Reality Check“.' ) && '8 / 30' === $zahl( $zk, 'Tage gezählt' ), 'Meine Zähler: ein Satz fürs Ganze, Tage gezählt wie auf der Kachel' );
	p( 1 === preg_match( '#Tagesziel erreicht</h4>.*?Reality Check</span>.*?<b>5 / 30 <em class="up">▲</em></b>#s', $zu ) && false === strpos( $zk, 'Meditation' ) && false === strpos( $zk, 'Atemübung' ) && false !== strpos( $zk, 'Wasser trinken' ), 'Meine Zähler: Liste mit Tagesziel an x von 30 Tagen; ohne Atmen und Meditation' );
	p( 5 === substr_count( $zk, '<option value="' ) && 1 === substr_count( $zk, '<div class="mxfn-zd" data-z="reality">' ) && 4 === preg_match_all( '#<div class="mxfn-zd" data-z="[a-z_]+" hidden>#', $zk ) && 1 === substr_count( $zk, 'Intention für die Nacht</option>' ) && false === strpos( $zk, 'Einschlaf-Intention' ), 'Meine Zähler: Auswahl per Dropdown, nur der erste Zähler offen, Intention nur einmal' );
	$rc = explode( '<div class="mxfn-zd" data-z="', explode( '<div class="mxfn-zd" data-z="reality">', $zk )[1] )[0];
	p( '5 / 30' === $zahl( $rc, 'Tagesziel 10 erreicht' ) && '62' === $zahl( $rc, 'In 30 Tagen' ) && 1 === preg_match( '#<b>24</b><small>Bester Tag#', $rc ) && 30 === substr_count( explode( '</div>', explode( 'mxfn-v30">', $rc )[1] )[0], '<i class' ), 'Reality Check im Detail: Ziel an 5 von 30 Tagen, Summe 52, bester Tag 24, 30 Tage als Säulen' );
	p( 1 === preg_match( '#Wann am Tag.*?Morgens</span>.*?<b>30</b>.*?Mittags</span>.*?<b>20</b>#s', $rc ) && false !== strpos( $rc, 'Abends denkst du kaum daran.' ) && false !== strpos( $rc, 'Insgesamt gezählt: <b>37</b>' ) && false === strpos( $rc, 'in Folge' ), 'Reality Check im Detail: Tageszeit mit Lücke am Abend, Insgesamt nur hier, keine Serie' );
	// Intention für die Nacht und Einschlaf-Intention sind ein Zähler; tragender Satz zählt mit
	$GLOBALS['M']['mxmr_iw'] = array( tag( 0 ) => 10, tag( 1 ) => 4, tag( 40 ) => 12 ); $GLOBALS['M']['mxen_satz_v'] = array( tag( 2 ) => 3 );
	$zd = mxfn_zaehler_daten( 3 ); p( isset( $zd['x_int'], $zd['x_satz'] ) && ! isset( $zd['einschlafen'] ) && 26 === $zd['x_int']['gesamt'] && array( 12, tag( 40 ) ) === $zd['x_int']['best'] && 1 === $zd['x_int']['gesetzt'] && 1 === mxfn_zaehler_ok( $zd['x_int'], tag( 29 ), tag( 0 ) ) && 1 === mxfn_zaehler_ok( $zd['x_int'], tag( 59 ), tag( 30 ) ), 'Intention für die Nacht: ein Zähler mit Wiederholungen und gesetzten Abenden: ' . json_encode( $zd['x_int'] ?? null ) );
	unset( $GLOBALS['M']['mxmr_iw'], $GLOBALS['M']['mxen_satz_v'] );
	// Academy
	$ac = mxfn_karte( $uid, 'academy' ); p( '3 / 9' === $zahl( $ac, 'Lektionen gelesen' ) && '0 / 2' === $zahl( $ac, 'Bereiche abgeschlossen' ) && false === strpos( $ac, '33 %' ) && false !== strpos( $ac, '3 von 5 Lektionen' ) && false !== strpos( $ac, '0 von 4 Lektionen' ), 'Academy: 3 von 9, Bereiche abgeschlossen, ohne die doppelte Prozentzahl' );
	p( 1 === preg_match( '#Träume <small>· dein Fokus im Nachtlabor</small>.*?Als Nächstes: <b>Lektion D</b>.*?Astralreisen.*?Als Nächstes: <b>Lektion A</b>#s', $ac ) && false === strpos( $ac, 'gelesen in 30 Tagen' ), 'Academy: nächste Lektion je Bereich, der Fokus-Bereich zuerst; ohne Lesedatum keine 30-Tage-Zahl' );
	$GLOBALS['M']['mxacd_zeit'] = array( 'traeume:c' => $GLOBALS['JETZT'] - 5 * 86400 ); $ac2 = mxfn_karte( $uid, 'academy' ); unset( $GLOBALS['M']['mxacd_zeit'] );
	p( '1' === $zahl( $ac2, 'gelesen in 30 Tagen' ) && false !== strpos( $ac2, 'Du hast 3 von 9 Lektionen gelesen, 1 davon in den letzten 30 Tagen.' ) && false !== strpos( $ac2, 'haben noch kein Lesedatum' ), 'Academy: mit Lesedatum steht „gelesen in 30 Tagen“' );
	// Wochenchallenge: gleicher Aufbau wie die anderen Karten
	$ch = mxfn_karte( $uid, 'challenge' ); $cu = $teil( $ch, 'u' ); $cd = $teil( $ch, 'd' );
	p( 'Überblick,Alles im Detail' === $reiter( $ch ) && false !== strpos( $cu, 'Diese Woche: „Gemeinsam bewusst“. Gemeinsam habt ihr 410 von 1.000 bewusste Momente geschafft.' ) && '41 %' === $zahl( $cu, 'vom gemeinsamen Ziel' ) && '40' === $zahl( $cu, 'dein Anteil' ) && '4' === $zahl( $cu, 'Tage noch' ), 'Wochenchallenge: Satz und drei Zahlen' );
	p( false !== strpos( $cu, 'So machst du mit: Tippe den Zähler „🌟 Bewusst geworden“ an' ) && 7 === substr_count( explode( '</section>', explode( 'Dein Anteil je Tag', $cu )[1] )[0], '<small>' ) && false !== strpos( $cu, 'im Schnitt <b>1 am Tag</b>, in den 4 Wochen davor 0.' ) && false === strpos( $ch, 'machen mit' ) && false === strpos( $ch, 'Jetzt mitmachen' ), 'Wochenchallenge: so machst du mit, Anteil je Tag, Vergleich; ohne Knopf und ohne Zahl der Mitglieder' );
	p( false !== strpos( $cd, 'In <b>1 von 2</b> früheren Wochen wurde das Ziel erreicht. Du hast bei 1 davon mitgezählt.' ) && false !== strpos( $cd, '✅ Gemeinsam wach' ) && false !== strpos( $cd, 'dein Anteil: <b>12</b>' ), 'Wochenchallenge, Detail: frühere Wochen mit Bilanz' );
	// Kacheln außen: Academy und Wochenchallenge zeigen ihren Stand; das lange Wort ist kleiner gesetzt
	p( 1 === preg_match( '#data-k="academy".*?<small>3 von 9 Lektionen</small>#s', $seite ) && 1 === preg_match( '#data-k="challenge".*?<b class="lw">Wochenchallenge</b><small>41 % · noch 4 Tage</small>#s', $seite ) && 1 === substr_count( $seite, 'class="lw"' ), 'Dranbleiben: Academy und Wochenchallenge zeigen ihren Stand, Wochenchallenge ist kleiner gesetzt' );
} else {
	// Neues Mitglied: freundliche Hinweise statt leerer Karten, nichts stürzt ab, alle Bereiche klein unter „Noch nicht begonnen“
	p( false !== strpos( $seite, 'ersten Eintrag' ), 'neue Mitglieder brauchen einen Hinweis' );
	p( false !== strpos( $seite, 'Noch nicht begonnen' ) && 7 === substr_count( $seite, 'class="mxfn-k nb"' ) && false === strpos( $seite, '<span class="kz">' ), 'leeres Konto: sieben Bereiche klein unter „Noch nicht begonnen“, keine leeren Kacheln' );
	p( false === strpos( explode( 'class="mxfn-2"', $seite )[0], 'data-geh=' ), 'leeres Konto: Meine Woche zeigt den Hinweis statt Sätzen' );
	foreach ( array( 'tag', 'woche', 'logbuch', 'essen', 'selbst', 'matrix', 'nacht', 'relax', 'zaehler', 'academy' ) as $k ) { p( false !== strpos( mxfn_karte( $uid, $k ), 'mxfn-leer' ), 'leeres Konto: Karte ' . $k . ' braucht einen Hinweis' ); }
}
// Neue Abzeichen: Träume, Ernährung, Lichtblicke; Ruhepol nur für Menschen mit Ruhepol
$w0 = array_fill_keys( array( 'tage', 'karten', 'checkins', 'serie_max', 'reality', 'bewusst', 'atem', 'meditation', 'dankbarkeit', 'asp', 'rs', 'trigger', 'glaub', 'gef', 'gef_kl', 'nacht', 'likes' ), 0 );
$name = function ( $w ) { $o = array(); foreach ( mxtg_abzeichen( $w ) as $x ) { $o[ $x[1] ] = (bool) $x[3]; } return $o; };
$pw = mxtg_werte( 1 ); $pw['perfekt'] = 7; $pa = $name( $pw ); p( true === ( $pa['Erster perfekter Tag'] ?? null ) && true === ( $pa['7 perfekte Tage'] ?? null ) && false === ( $pa['30 perfekte Tage'] ?? null ), 'Abzeichen für perfekte Tage (1, 7, 30)' );
preg_match( '/^function mxtg_perfekt_merken\(.*?^}/ms', $tagphp, $am ); eval( str_replace( array( 'mxtg_perfekt( $uid )', 'function mxtg_perfekt_merken' ), array( "( is_array( get_user_meta( \$uid, 'mxtg_pf', true ) ) ? get_user_meta( \$uid, 'mxtg_pf', true ) : array() )", 'function mxtg_perfekt_merken' ), $am[0] ) );
p( false === mxtg_perfekt_merken( 7, 19, 20 ) && true === mxtg_perfekt_merken( 7, 20, 20 ) && true === mxtg_perfekt_merken( 7, 20, 20 ) && false === mxtg_perfekt_merken( 7, 0, 0 ) && 1 === count( (array) get_user_meta( 7, 'mxtg_pf', true ) ), 'perfekter Tag: nur wenn alles geschafft ist, je Tag einmal' );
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
