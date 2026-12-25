<?php
/**
 * Matrixxer Core: Logbuch, neue Ansicht (Funktionen mxln_, Oberfläche mxln-). Test, zuerst nur Administratoren.
 *
 * Keine Reiter mehr, alles auf einer Seite, nur zum Antippen, gespeichert wird sofort. Unten der Abschnitt „Im Überblick“ (früher Reiter Mein Weg):
 * Kacheln für Farbteppich, In Zahlen, Lichtblick-Glas, Mein Experiment und Fäden, jede öffnet eine Karte. Ernährung öffnet über ihre Kachel als Karte.
 *   Heute     – gleich große Kacheln (Wie geht es mir?, Frage des Tages, Tagebuch, Lichtblick, Daily, Essen), jede öffnet eine Karte:
 *               am Handy als Blatt über der Seite, am Desktop rechts neben den Kacheln. Darunter „Mein Tag bisher“ (Zeitstrahl).
 *               Das Tagebuch (schreiben, heute, frühere Einträge suchen, lesen, bearbeiten, löschen) ist die Karte der Kachel Tagebuch.
 *   Mein Weg  – Farbteppich (12 Wochen Stimmung, Energie oder Schlaf), Zahlen, Tageszeiten, Lichtblick-Glas, Mein Experiment mit Ergebnis
 *
 * Die Daten bleiben, wo sie sind (modules/75-tagebuch-privat.php, 49-tag.php, 48-zaehler.php): Einträge in user_meta mxtb_e (Felder en_*, gf_*, Tagebuch txl),
 * Stimmung in mxtg_d, Lichtblicke im Zähler „dankbarkeit“ (mit Notiz). Neu ist nur user_meta mxln_x (Mein Experiment).
 * Die Frage des Tages wird als Tagebuch-Eintrag gespeichert (beginnt mit „❓ “ und der Frage), damit sie auch in der bisherigen Ansicht und im Export steht.
 * Die bisherige Ansicht bleibt mit ?alt=1 (oder ?p=…, ?d=…, ?v=…) erreichbar. Für alle freigegeben. Wieder nur für Admins: Option mxln_alle auf 0 setzen.
 */
defined( 'ABSPATH' ) || exit;

function mxln_ok() {
	if ( ! is_user_logged_in() || ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_eintraege_save' ) || ! function_exists( 'mxtg_daten' ) || ! function_exists( 'mxtg_speichern' ) || ! function_exists( 'mxco_url' ) ) { return false; }
	return current_user_can( 'manage_options' ) || '0' !== (string) get_option( 'mxln_alle', '1' );
}
function mxln_aktiv() {
	if ( ! mxln_ok() ) { return false; }
	$p = isset( $_GET['p'] ) ? sanitize_key( wp_unslash( $_GET['p'] ) ) : '';
	$nur_p = in_array( $p, array( 'essen', 'zyklus', 'log' ), true ); // diese Bereiche gibt es jetzt in der neuen Ansicht
	foreach ( array( 'alt', 'v', 'd', 'tm', 'p', 'alle' ) as $k ) {
		if ( ! isset( $_GET[ $k ] ) || '' === (string) $_GET[ $k ] ) { continue; }
		if ( 'p' === $k && $nur_p ) { continue; }
		if ( 'd' === $k && 'essen' === $p ) { continue; }
		return false;
	}
	return true;
}
function mxln_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'privat' ) + $a ); }
function mxln_tag() { return wp_date( 'Y-m-d' ); }
function mxln_plus( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + (int) $n * DAY_IN_SECONDS ); }
function mxln_slots() { $a = array( 'mittag' => array( 'Tagsüber', '☀️' ), 'abend' => array( 'Abends', '🌙' ) ); $z = function_exists( 'mxtb_sz' ) ? mxtb_sz() : 'beide'; return 'beide' === $z ? $a : array( $z => $a[ $z ] ); }
function mxln_slot_jetzt( $h = null ) { $z0 = function_exists( 'mxtb_sz' ) ? mxtb_sz() : 'beide'; if ( 'beide' !== $z0 ) { return $z0; } $h = null === $h ? ( function_exists( 'mxnl_stunde' ) ? (int) mxnl_stunde() : (int) current_time( 'G' ) ) : (int) $h; return $h >= 4 && $h < 17 ? 'mittag' : 'abend'; } // seit 1.575.0 nur noch Tagsüber und Abends; alte Morgens-Werte bleiben erhalten und zählen weiter
function mxln_stimmungen() { return array( 1 => array( '😞', 'Schwer' ), 2 => array( '🙁', 'Mau' ), 3 => array( '😐', 'Okay' ), 4 => array( '🙂', 'Gut' ), 5 => array( '😄', 'Super' ) ); }
function mxln_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $s, 0, $n ) : substr( (string) $s, 0, $n ); }
function mxln_kurz( $s, $n = 120 ) { $s = trim( (string) preg_replace( '/\s+/u', ' ', (string) $s ) ); return mxln_len( $s, $n ) . ( mb_strlen( $s ) > $n ? ' …' : '' ); }
function mxln_datum_ok( $d ) { $d = (string) $d; return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && strtotime( $d ) && $d <= mxln_tag() ? $d : ''; }
function mxln_dlabel( $d ) { $t = strtotime( $d . ' 12:00:00 UTC' ); $tg = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' ); return $tg[ (int) gmdate( 'w', $t ) ] . ', ' . gmdate( gmdate( 'Y', $t ) === gmdate( 'Y' ) ? 'j.n.' : 'j.n.Y', $t ); }
function mxln_dlang( $d, $jahr = false ) {
	$t = strtotime( $d . ' 12:00:00 UTC' ); $tg = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ); $mo = array( 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return $tg[ (int) gmdate( 'w', $t ) ] . ', ' . (int) gmdate( 'j', $t ) . '. ' . $mo[ (int) gmdate( 'n', $t ) ] . ( $jahr ? ' ' . gmdate( 'Y', $t ) : '' );
}
// Zeit eines Tagebuch-Eintrags: der Zeitstempel ist schon Ortszeit (current_time), deshalb ohne weitere Umrechnung
function mxln_uhr( $ts ) { return $ts ? gmdate( 'H:i', (int) $ts ) : ''; }

function mxln_fragen() {
	return array( 'Was hat dich heute überrascht?', 'Wann warst du heute ganz da?', 'Was hat dir heute Energie gegeben?', 'Was hat dir heute Energie genommen?', 'Welcher Aspekt war heute am lautesten?',
		'Was würdest du heute genauso wieder machen?', 'Worüber hast du heute gelächelt?', 'Was hast du heute zum ersten Mal bemerkt?', 'Wem möchtest du heute Danke sagen?', 'Was lässt du heute los?',
		'Welcher Gedanke kam heute immer wieder?', 'Was hat dein Körper dir heute gesagt?', 'Wo hast du heute zugeschaut, statt mitzuspielen?', 'Was war heute leichter als gedacht?', 'Was hast du heute nur für dich getan?',
		'Welche Begegnung wirkt noch nach?', 'Was möchtest du morgen anders machen?', 'Wann hast du heute gezweifelt, und was war wirklich los?', 'Was war heute schön, obwohl es klein war?', 'Was hast du heute über dich gelernt?',
		'Was wolltest du heute sagen und hast es nicht gesagt?', 'Wobei hast du heute die Zeit vergessen?', 'Was hat heute nicht ins Bild gepasst?', 'Worauf freust du dich morgen?', 'Was hast du heute geschafft?',
		'Wann hast du dich heute frei gefühlt?', 'Was beschäftigt dich gerade am meisten?', 'Was brauchst du gerade?', 'Was hat dich heute berührt?', 'Welche Rolle hast du heute am längsten gespielt?', 'Wofür warst du heute mutig?' );
}
function mxln_frage( $tag ) { $f = mxln_fragen(); return $f[ ( (int) gmdate( 'z', strtotime( $tag . ' 12:00:00 UTC' ) ) + (int) gmdate( 'Y', strtotime( $tag . ' 12:00:00 UTC' ) ) ) % count( $f ) ]; }
// Ein Tagebuch-Eintrag, der eine Frage des Tages beantwortet: array( Frage, Antwort ), sonst null
function mxln_frage_teile( $tx ) { $tx = (string) $tx; if ( 0 !== strpos( $tx, '❓ ' ) ) { return null; } $p = explode( "\n", substr( $tx, strlen( '❓ ' ) ), 2 ); return array( trim( $p[0] ), trim( (string) ( $p[1] ?? '' ) ) ); }
function mxln_experiment_ideen() { return array( 'Vor 23 Uhr ins Bett', 'Kein Zucker', 'Morgens kein Handy', '10 Minuten Meditation', 'Jeden Tag spazieren', 'Kein Kaffee nach 14 Uhr' ); }
function mxln_experiment_was() { return array( 'st' => 'Stimmung', 'en' => 'Energie', 'sl' => 'Schlaf' ); }

// ---------------------------------------------------------------------------
// Lesen und Rechnen
// ---------------------------------------------------------------------------
// Gefühle: die eigenen häufigsten zuerst (höchstens 8), der Rest hinter „Alle“
function mxln_gefuehle( $e ) {
	$liste = function_exists( 'mxtb_liste' ) && function_exists( 'mxtb_gf_std' ) ? array_values( (array) mxtb_liste( 'gf_tags', mxtb_gf_std() ) ) : array(); $z = array(); $ab = mxln_plus( mxln_tag(), -120 );
	foreach ( (array) $e as $d => $x ) { if ( $d < $ab ) { continue; } foreach ( (array) ( $x['f']['gf_tags'] ?? array() ) as $g ) { if ( in_array( $g, $liste, true ) ) { $z[ $g ] = ( $z[ $g ] ?? 0 ) + 1; } } }
	arsort( $z ); $top = array_slice( array_map( 'strval', array_keys( $z ) ), 0, 8 );
	foreach ( $liste as $g ) { if ( count( $top ) >= 8 ) { break; } if ( ! in_array( $g, $top, true ) ) { $top[] = $g; } }
	return array( $top, array_values( array_diff( $liste, $top ) ) );
}
// Gefühle nach Gruppen (nur zur Anzeige; gespeichert werden weiterhin die Wörter selbst). Eigene Wörter landen in „Sonstige“.
function mxln_gf_def() {
	// seit 1.527.0 aus der zentralen Gefühle-Liste (data/gefuehle.php, im Admin änderbar): array( Symbol, Name, Wörter )
	$o = function_exists( 'mxgf_def' ) ? mxgf_def() : array(); $o[] = array( '🫥', 'Sonstige', array() ); return $o;
}
function mxln_gf_gruppen( $liste ) {
	$gr = mxln_gf_def();
	$liste = array_values( array_unique( array_map( 'strval', (array) $liste ) ) ); $zug = array();
	foreach ( $gr as $i => $g ) { foreach ( $g[2] as $w ) { $zug[ $w ] = $i; } }
	$o = array(); foreach ( $gr as $i => $g ) { $o[ $i ] = array( $g[0], $g[1], array() ); }
	$nam = array(); foreach ( $gr as $i => $g ) { $nam[ $g[1] ] = $i; }
	foreach ( $liste as $w ) { $ak = ! isset( $zug[ $w ] ) && function_exists( 'mxtp_auto_kat' ) ? mxtp_auto_kat( $w ) : ''; $o[ $zug[ $w ] ?? ( $nam[ $ak ] ?? count( $gr ) - 1 ) ][2][] = $w; }
	$r = array(); foreach ( $o as $g ) { if ( $g[2] ) { $r[] = $g; } } return $r;
}
// Werte eines Tages: st = Stimmung (Durchschnitt der Tageszeiten, sonst der Tageswert), en = Energie, sl = Schlafqualität, ko = Körpergefühl, be = Beziehung und Verbundenheit (früher auch „Harmonie“ im Zyklus), lu = Lust
function mxln_tagwert( $x, $g ) {
	$s = array(); foreach ( (array) ( $g['c'] ?? array() ) as $c ) { if ( ! empty( $c['s'] ) ) { $s[] = (int) $c['s']; } }
	$st = $s ? array_sum( $s ) / count( $s ) : (float) ( $x['st'] ?? 0 );
	return array( 'st' => round( $st, 1 ), 'en' => (int) ( $x['en'] ?? 0 ), 'sl' => (int) ( $x['f']['ko_schlaf'] ?? 0 ), 'ko' => (int) ( $x['f']['ko_gesamt'] ?? 0 ), 'be' => (int) ( ( $x['f']['be_stim'] ?? 0 ) ?: ( $x['f']['zy_harm'] ?? 0 ) ), 'lu' => (int) ( $x['f']['zy_lust'] ?? 0 ) );
}
function mxln_werte( $e, $g, $von ) {
	$o = array(); foreach ( array_unique( array_merge( array_keys( (array) $e ), array_keys( (array) $g ) ) ) as $d ) { $d = (string) $d; if ( $d < $von ) { continue; } $w = mxln_tagwert( $e[ $d ] ?? array(), $g[ $d ] ?? array() ); if ( $w['st'] || $w['en'] || $w['sl'] || $w['ko'] || $w['be'] || $w['lu'] ) { $o[ $d ] = $w; } }
	ksort( $o ); return $o;
}
// Tage mit irgendeinem Eintrag (Logbuch oder Check-in) und die Serie bis heute (oder gestern)
function mxln_tage_aktiv( $e, $g ) {
	$o = array(); foreach ( (array) $e as $d => $x ) { if ( ! empty( $x['tx'] ) || ! empty( $x['f'] ) || ! empty( $x['st'] ) || ! empty( $x['en'] ) || ! empty( $x['trig'] ) ) { $o[ (string) $d ] = 1; } }
	foreach ( (array) $g as $d => $x ) { if ( ! empty( $x['c'] ) ) { $o[ (string) $d ] = 1; } }
	return $o;
}
function mxln_serie( $akt, $heute ) { $d = $heute; if ( empty( $akt[ $d ] ) ) { $d = mxln_plus( $d, -1 ); } $n = 0; while ( ! empty( $akt[ $d ] ) ) { $n++; $d = mxln_plus( $d, -1 ); } return $n; }
// Farbteppich: 12 Wochen, Montag bis Sonntag, bis zum Ende der laufenden Woche (Zukunft = null)
function mxln_teppich_aus( $werte, $heute ) {
	$t = strtotime( $heute . ' 12:00:00 UTC' ); $mo = mxln_plus( $heute, -( (int) gmdate( 'N', $t ) - 1 ) - 77 ); $o = array();
	for ( $i = 0; $i < 84; $i++ ) { $d = mxln_plus( $mo, $i ); $o[] = $d > $heute ? null : array( 'd' => $d, 'l' => mxln_dlabel( $d ) ) + ( $werte[ $d ] ?? array( 'st' => 0, 'en' => 0, 'sl' => 0 ) ); }
	return $o;
}
// Farbteppich nach Monaten (seit 1.539.0): der laufende Monat und die $n davor, neueste zuerst.
// Je Monat: k = Jahr-Monat, n = Name, kn = Kurzname, t = Zahl der Tage, h = heutiger Tag (0 = nicht der laufende Monat), dazu je Bereich (st, en, ko, sl, be, lu) ein Wert von 0 bis 5 pro Tag (0 = nichts eingetragen).
// Mit eingeschaltetem Zyklus zusätzlich zy (1 = Periode, 2 = Eisprung, 0 = sonst) und zt (Zyklustag) je Tag
function mxln_monate_aus( $werte, $heute, $n = 6 ) {
	$mn = array( 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ); $ku = array( 1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' );
	$o = array(); $y = (int) substr( (string) $heute, 0, 4 ); $m = (int) substr( (string) $heute, 5, 2 ); if ( $y < 2000 || $m < 1 || $m > 12 ) { return $o; }
	$zyk = function_exists( 'mxtb_ein' ) && function_exists( 'mxtb_phase' ) && mxtb_ein( 'zyklus' );
	$in_tage = array(); if ( $zyk && function_exists( 'mxtb_set' ) ) { $sz = mxtb_set(); $in_tage = array_map( 'strval', (array) ( $sz['in'] ?? array() ) ); }
	for ( $i = 0; $i <= $n; $i++ ) {
		$k = sprintf( '%04d-%02d', $y, $m ); $t = (int) gmdate( 't', gmmktime( 12, 0, 0, $m, 1, $y ) ); $z = array( 'st' => array(), 'en' => array(), 'ko' => array(), 'sl' => array(), 'be' => array(), 'lu' => array() ); $zy = array(); $zt = array(); $inn = array();
		for ( $d = 1; $d <= $t; $d++ ) {
			$dat = $k . sprintf( '-%02d', $d ); $w = (array) ( $werte[ $dat ] ?? array() ); foreach ( array_keys( $z ) as $b ) { $z[ $b ][] = max( 0, min( 5, (int) round( (float) ( $w[ $b ] ?? 0 ) ) ) ); }
			if ( $zyk ) { $inn[] = ( $dat <= $heute && in_array( $dat, $in_tage, true ) ) ? 1 : 0; $ph = $dat <= $heute ? mxtb_phase( $dat ) : null; $zt[] = $ph ? (int) $ph['tag'] : 0; $zy[] = ! $ph ? 0 : ( (int) $ph['tag'] <= (int) $ph['plen'] ? 1 : ( (int) $ph['tag'] === (int) $ph['ov'] ? 2 : 0 ) ); }
		}
		if ( $zyk ) { $z['zy'] = $zy; $z['zt'] = $zt; $z['in'] = $inn; }
		$o[] = array( 'k' => $k, 'n' => $mn[ $m ] . ' ' . $y, 'kn' => $ku[ $m ], 't' => $t, 'h' => 0 === $i ? (int) substr( (string) $heute, 8, 2 ) : 0 ) + $z;
		$m--; if ( $m < 1 ) { $m = 12; $y--; }
	}
	return $o;
}
function mxln_schnitt( $werte, $k, $von, $bis ) { $a = array(); foreach ( $werte as $d => $w ) { if ( $d >= $von && $d <= $bis && ! empty( $w[ $k ] ) ) { $a[] = (float) $w[ $k ]; } } return $a ? round( array_sum( $a ) / count( $a ), 1 ) : null; }
// Lichtblicke: Notizen aus dem Zähler Dankbarkeit und die Zeilen aus dem Logbuch (Lichtblicke und Dankbarkeit), neueste zuerst
// Lichtblicke liegen seit 1.956.0 getrennt vom Zähler Dankbarkeit (eigener Eintragstyp „lichtblick“ in derselben Tabelle)
function mxln_lb_an( $uid ) { return ! function_exists( 'mxci_abgewaehlt' ) || ! mxci_abgewaehlt( $uid, array( 'lb_lichtblick' ) ); }
function mxln_lb_n( $uid, $tag ) { global $wpdb; return function_exists( 'mxz_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='lichtblick' AND tag=%s", $uid, $tag ) ) : 0; }
function mxln_lb_neu( $uid, $tag, $text, $zeit = '' ) { global $wpdb; if ( ! function_exists( 'mxz_t' ) ) { return false; } $text = trim( (string) $text ); if ( '' === $text ) { return false; } if ( mxln_lb_n( $uid, $tag ) >= 50 ) { return false; } return false !== $wpdb->insert( mxz_t(), array( 'user_id' => (int) $uid, 'zaehler' => 'lichtblick', 'tag' => $tag, 'zeit' => '' !== $zeit ? $zeit : ( $tag === current_time( 'Y-m-d' ) ? current_time( 'mysql' ) : $tag . ' 12:00:00' ), 'art' => 'a', 'wert' => 1, 'notiz' => $text ) ); }
add_action( 'init', function () { // einmalig: bisherige Lichtblicke (Notizen am Zähler Dankbarkeit) als eigene Einträge übernehmen; der Zähler Dankbarkeit bleibt unverändert
	if ( get_option( 'mxln_lb_mig' ) || ! function_exists( 'mxz_t' ) ) { return; } global $wpdb; $t = mxz_t(); if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) ) { return; }
	if ( false === $wpdb->query( "INSERT INTO $t (user_id,zaehler,tag,zeit,art,wert,notiz) SELECT user_id,'lichtblick',tag,zeit,art,wert,notiz FROM $t WHERE zaehler='dankbarkeit' AND notiz IS NOT NULL AND notiz<>''" ) ) { return; }
	update_option( 'mxln_lb_mig', time(), false );
}, 30 );
function mxln_lichtblicke( $uid, $e, $limit = 400 ) {
	global $wpdb; $l = array();
	if ( function_exists( 'mxz_t' ) ) { foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, zeit, notiz FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='lichtblick' AND notiz<>'' ORDER BY id DESC LIMIT %d", $uid, $limit ) ) as $n ) { $l[] = array( 'd' => (string) $n->tag, 'z' => substr( (string) $n->zeit, 11, 5 ), 't' => (string) $n->notiz ); } }
	foreach ( (array) $e as $d => $x ) { foreach ( preg_split( '/\r?\n/', (string) ( $x['f']['da_text'] ?? '' ) ) as $z ) { $z = trim( (string) preg_replace( '/^[–\-•]\s*/u', '', trim( $z ) ) ); if ( '' !== $z ) { $l[] = array( 'd' => (string) $d, 'z' => '', 't' => $z ); } } }
	usort( $l, function ( $a, $b ) { return strcmp( $b['d'] . ' ' . ( $b['z'] ?: '23:59' ), $a['d'] . ' ' . ( $a['z'] ?: '23:59' ) ); } );
	return $l;
}
// Mein Experiment: Stand und Ergebnis (Durchschnitt an den Tagen, an denen es gemacht wurde, gegen die gleiche Zahl Tage davor)
function mxln_x( $uid ) { $x = get_user_meta( $uid, 'mxln_x', true ); $x = is_array( $x ) ? $x : array(); return array( 'akt' => isset( $x['akt'] ) && is_array( $x['akt'] ) ? $x['akt'] : null, 'alt' => isset( $x['alt'] ) && is_array( $x['alt'] ) ? array_values( $x['alt'] ) : array() ); }
function mxln_x_stand( $a, $werte, $heute ) {
	if ( ! is_array( $a ) || empty( $a['start'] ) ) { return null; }
	$tage = max( 1, (int) ( $a['tage'] ?? 7 ) ); $was = isset( mxln_experiment_was()[ $a['was'] ?? '' ] ) ? $a['was'] : 'st'; $ende = mxln_plus( $a['start'], $tage - 1 ); $ticks = array_values( array_unique( array_filter( (array) ( $a['ticks'] ?? array() ), 'is_string' ) ) );
	$in = array(); foreach ( $ticks as $d ) { if ( ! empty( $werte[ $d ][ $was ] ) ) { $in[] = (float) $werte[ $d ][ $was ]; } }
	$tag = (int) round( ( strtotime( $heute . ' 12:00:00 UTC' ) - strtotime( $a['start'] . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1;
	return array( 't' => (string) ( $a['t'] ?? '' ), 'was' => $was, 'wasl' => mxln_experiment_was()[ $was ], 'start' => (string) $a['start'], 'tage' => $tage, 'tag' => max( 1, min( $tage, $tag ) ), 'n' => count( $ticks ), 'heute' => in_array( $heute, $ticks, true ),
		'fertig' => $heute > $ende, 'vor' => mxln_schnitt( $werte, $was, mxln_plus( $a['start'], -$tage ), mxln_plus( $a['start'], -1 ) ), 'in' => $in ? round( array_sum( $in ) / count( $in ), 1 ) : null );
}
function mxln_zyklus( $tag ) {
	if ( ! function_exists( 'mxtb_ein' ) || ! mxtb_ein( 'zyklus' ) || ! function_exists( 'mxtb_phase' ) ) { return null; }
	$ph = mxtb_phase( $tag ); if ( ! $ph ) { return null; } $n = function_exists( 'mxtb_phasen' ) ? mxtb_phasen() : array();
	// Auf der Kachel zählt vor allem, wie lange es noch dauert: bis zum Eisprung, danach bis zur Periode
	$tage = function ( $z ) { return 'Noch ' . (int) $z . ( 1 === (int) $z ? ' Tag' : ' Tage' ); };
	$bo = (int) ( $ph['bis_ov'] ?? 0 ); $bp = (int) ( $ph['bis_per'] ?? 0 );
	if ( $bo > 0 ) { $w = $tage( $bo ) . ' bis zum Eisprung'; }
	elseif ( 0 === $bo ) { $w = 'Eisprung heute erwartet'; }
	elseif ( $bp > 0 ) { $w = $tage( $bp ) . ' bis zur Periode'; }
	elseif ( 0 === $bp ) { $w = 'Periode heute erwartet'; }
	else { $w = isset( $n[ $ph['phase'] ] ) ? $n[ $ph['phase'] ] : ''; }
	return 'Zyklustag ' . (int) $ph['tag'] . ( '' !== $w ? ' · ' . $w : '' );
}
function mxln_checks( $x, $g ) {
	$o = array(); $f = (array) ( $x['f'] ?? array() );
	foreach ( array_keys( mxln_slots() ) as $sl ) { $o[ $sl ] = array( 'st' => (int) ( $g['c'][ $sl ]['s'] ?? 0 ), 'en' => (int) ( $f[ 'en_' . $sl ] ?? 0 ), 'gf' => array_values( array_map( 'strval', (array) ( $f[ 'gf_' . $sl ] ?? array() ) ) ) ); }
	return $o;
}
function mxln_tb_zeile( $d, $en ) {
	$fr = mxln_frage_teile( $en['tx'] ?? '' ); $ts = (int) ( $en['ts'] ?? 0 );
	return array( 'id' => (string) ( $en['id'] ?? '' ), 'd' => (string) $d, 'dl' => mxln_dlabel( $d ), 'z' => mxln_uhr( $ts ), 'tx' => $fr ? $fr[1] : (string) ( $en['tx'] ?? '' ), 'q' => $fr ? $fr[0] : '', 'sn' => mxln_kurz( $fr ? $fr[1] : ( $en['tx'] ?? '' ), 150 ), 'bs' => ! empty( $en['bs'] ) );
}
function mxln_tb_tag( $d, $x ) { $o = array(); foreach ( (array) ( $x['txl'] ?? array() ) as $en ) { if ( is_array( $en ) && '' !== trim( (string) ( $en['tx'] ?? '' ) ) ) { $o[] = mxln_tb_zeile( $d, $en ); } } return array_reverse( $o ); }
// „Mein Tag bisher“: alles von heute aus Logbuch, Nachtlabor und Beobachter, nach Uhrzeit
function mxln_zeitstrahl( $uid, $tag, $x, $g ) {
	global $wpdb; $o = array(); $sm = mxln_stimmungen(); $nl = mxco_url( array( 'ansicht' => 'nachtlabor' ) ); $bo = mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ); $bm = mxco_url( array( 'ansicht' => 'matrix' ) ); // seit 1.1010.0: Aspekte und Trigger nach Selbsterkenntnis, Reality Switch und Traumzeichen nach Matrix & Realität
	foreach ( mxln_checks( $x, $g ) as $sl => $c ) {
		if ( ! $c['st'] && ! $c['en'] && ! $c['gf'] ) { continue; } $t = array(); if ( $c['st'] ) { $t[] = $sm[ $c['st'] ][0] . ' ' . $sm[ $c['st'] ][1]; } if ( $c['en'] ) { $t[] = 'Energie ' . $c['en']; } if ( $c['gf'] ) { $t[] = implode( ', ', array_slice( $c['gf'], 0, 3 ) ); }
		$o[] = array( 'k' => array( 'morgen' => '06:00', 'mittag' => '12:00', 'abend' => '18:00' )[ $sl ], 'z' => mb_strtolower( mxln_slots()[ $sl ][0] ), 'ic' => mxln_slots()[ $sl ][1], 't' => 'Wie geht es mir?', 's' => implode( ' · ', $t ), 'u' => '', 'id' => '' );
	}
	foreach ( mxln_tb_tag( $tag, $x ) as $en ) { $o[] = array( 'k' => $en['z'] ?: '23:58', 'z' => $en['z'], 'ic' => $en['q'] ? '❓' : '📓', 't' => $en['q'] ? 'Frage des Tages' : 'Tagebuch', 's' => $en['sn'], 'u' => '', 'id' => $en['id'] ); }
	$mit = array(); // Trigger, die zu einem Aspektwechsel gehören, stehen bei diesem Wechsel
	foreach ( (array) ( $x['trig'] ?? array() ) as $t ) { if ( is_array( $t ) && ! empty( $t['aid'] ) ) { $mit[ (string) $t['aid'] ] = (string) ( $t['was'] ?? '' ); } }
	foreach ( (array) ( $x['trig'] ?? array() ) as $t ) { if ( is_array( $t ) && empty( $t['aid'] ) ) { $z = preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $t['z'] ?? '' ) ) ? str_pad( (string) $t['z'], 5, '0', STR_PAD_LEFT ) : ''; $o[] = array( 'k' => $z ?: '23:57', 'z' => $z, 'ic' => '⚡', 't' => 'Trigger', 's' => mxln_kurz( $t['was'] ?? '', 90 ), 'u' => $bo, 'id' => '' ); } }
	if ( function_exists( 'mxtr_t' ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT art, wann, text, eindruck, datum FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s ORDER BY id ASC', $uid, $tag ) ) as $r ) {
			$e = json_decode( (string) $r->eindruck, true ); $z = substr( (string) $r->datum, 0, 10 ) === $tag ? substr( (string) $r->datum, 11, 5 ) : '';
			$o[] = array( 'k' => $z ?: '00:01', 'z' => $z, 'ic' => 'nichts' === $r->art ? '💤' : ( 'klar' === $r->art ? '✨' : '🌙' ), 't' => 'klar' === $r->art ? 'Klartraum' : 'Traum', 's' => 'nichts' === $r->art ? 'Nichts erinnert' : ( (string) ( $e['titel'] ?? '' ) ?: mxln_kurz( $r->text, 90 ) ), 'u' => $nl, 'id' => '' );
		}
		if ( function_exists( 'mxtr_vorsatz_abend' ) ) { $v = $wpdb->get_row( $wpdb->prepare( 'SELECT text, datum FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) ); if ( $v && substr( (string) $v->datum, 0, 10 ) === $tag && '' !== trim( (string) $v->text ) ) { $z = substr( (string) $v->datum, 11, 5 ); $o[] = array( 'k' => $z, 'z' => $z, 'ic' => '🌙', 't' => 'Intention für die Nacht', 's' => mxln_kurz( $v->text, 90 ), 'u' => $nl, 'id' => '' ); } }
	}
	if ( function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_tag' ) ) {
		$st = function_exists( 'mxbo_start_heute' ) ? mxbo_start_heute( $uid ) : null; if ( is_array( $st ) && '' !== (string) ( $st['w'] ?? '' ) ) { $z = wp_date( 'H:i', (int) ( $st['ts'] ?? 0 ) ); $o[] = array( 'k' => $z, 'z' => $z, 'ic' => '🎭', 't' => 'Start-Aspekt', 's' => (string) $st['w'], 'u' => ( function_exists( 'mxsa_url' ) ? mxsa_url() : $bo ), 'id' => '' ); } // seit 1.1009.0: die Zeile Start-Aspekt öffnet die Start-Aspekt-Karte auf dieser Seite
		foreach ( (array) mxbo_alle( $uid ) as $b ) {
			if ( ! is_array( $b ) || mxbo_tag( (int) ( $b['ts'] ?? 0 ) ) !== $tag ) { continue; } $k = (string) ( $b['k'] ?? '' ); $z = wp_date( 'H:i', (int) $b['ts'] );
			if ( 'a' === $k ) { $tw = $mit[ (string) ( $b['id'] ?? '' ) ] ?? null; $o[] = array( 'k' => $z, 'z' => $z, 'ic' => null !== $tw || 'ausgeloest' === ( $b['art'] ?? '' ) ? '⚡' : '🎭', 't' => null !== $tw ? 'Trigger' : 'Aspektwechsel', 's' => null !== $tw && '' !== $tw ? mxln_kurz( $tw, 70 ) . ' → ' . (string) ( $b['w'] ?? '' ) : (string) ( $b['w'] ?? '' ), 'u' => $bo, 'id' => '' ); }
			elseif ( 's' === $k || 't' === $k ) { $o[] = array( 'k' => $z, 'z' => $z, 'ic' => 's' === $k ? '🔀' : '✨', 't' => 's' === $k ? ( array( 'b' => 'Bewusstseinsbruch', 'r' => 'Realitätsbruch' )[ (string) ( $b['ak'] ?? '' ) ] ?? 'Reality Switch' ) : 'Traumzeichen im Alltag', 's' => mxln_kurz( trim( (string) ( $b['w'] ?? '' ) . ' ' . (string) ( $b['t'] ?? '' ) ), 90 ), 'u' => $bm, 'id' => '' ); }
		}
	}
	if ( function_exists( 'mxbn_ws_liste' ) && function_exists( 'mxbn_ws_text' ) && function_exists( 'mxbo_tag' ) ) { // Widerstände aus der Selbsterkenntnis (seit 1.522.0): festgehalten und aufgelöst
		$wu = mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ); $wfo = mxbn_ws_formen();
		foreach ( mxbn_ws_liste( $uid ) as $b ) {
			$ts = (int) ( $b['ts'] ?? 0 ); $aw = (string) ( $b['aw'] ?? '' ); if ( ! $ts || ! isset( $wfo[ $aw ] ) ) { continue; } $lt = (int) ( $b['lt'] ?? 0 );
			if ( mxbo_tag( $ts ) === $tag ) { $z = wp_date( 'H:i', $ts ); $o[] = array( 'k' => $z, 'z' => $z, 'ic' => '🛡️', 't' => 'Widerstand', 's' => mxln_kurz( mxbn_ws_text( $b ) . ' · ' . $wfo[ $aw ][0], 90 ), 'u' => $wu, 'id' => '' ); }
			if ( 'geloest' === ( $b['st'] ?? '' ) && $lt && mxbo_tag( $lt ) === $tag ) { $z = wp_date( 'H:i', $lt ); $o[] = array( 'k' => $z, 'z' => $z, 'ic' => '🕊️', 't' => 'Widerstand aufgelöst', 's' => mxln_kurz( mxbn_ws_text( $b ), 90 ), 'u' => $wu, 'id' => '' ); }
		}
	}
	foreach ( mxln_lichtblicke( $uid, array(), 40 ) as $l ) { if ( $l['d'] === $tag ) { $o[] = array( 'k' => $l['z'], 'z' => $l['z'], 'ic' => '🌟', 't' => 'Lichtblick', 's' => mxln_kurz( $l['t'], 90 ), 'u' => '', 'id' => '' ); } }
	try { $o = array_merge( $o, mxln_zeitstrahl_mehr( $uid, $tag, $x ) ); } catch ( \Throwable $e ) { } // die übrigen Bereiche von BaseCamp
	usort( $o, function ( $a, $b ) { return strcmp( $a['k'], $b['k'] ); } );
	// Uhrzeiten in der Zeit der Person zeigen (gespeichert ist die Zeit der Website; ohne das stand z. B. 06:13 statt 10:13)
	$vs = mxln_zeit_versatz( $uid );
	if ( $vs ) { foreach ( $o as $i => $r ) { if ( preg_match( '/^(\d{2}):(\d{2})$/', (string) $r['z'], $m ) ) { $t = ( ( (int) $m[1] * 60 + (int) $m[2] + $vs ) % 1440 + 1440 ) % 1440; $o[ $i ]['z'] = sprintf( '%02d:%02d', intdiv( $t, 60 ), $t % 60 ); } } }
	return $o;
}
// Unterschied zwischen der Zeit der Person (Zeitzone ihres Geräts) und der Zeit der Website, in Minuten
function mxln_zeit_versatz( $uid ) {
	if ( ! function_exists( 'mxzt_tz' ) || ! function_exists( 'wp_timezone' ) ) { return 0; }
	try { $a = new DateTime( 'now', new DateTimeZone( (string) mxzt_tz( $uid ) ) ); $b = new DateTime( 'now', wp_timezone() ); return (int) round( ( $a->getOffset() - $b->getOffset() ) / 60 ); } catch ( \Throwable $e ) { return 0; }
}
// „Mein Tag bisher“ als auffälliger Knopf ganz oben in „Mein Tag“ (über dem Check-in): klappt auf der Seite auf, alles von heute aus ganz BaseCamp
function mxln_bisher_html( $uid ) {
	if ( ! function_exists( 'mxln_ok' ) || ! mxln_ok() ) { return ''; }
	try { $h = mxln_heute( $uid ); } catch ( \Throwable $e ) { return ''; }
	$zs = array_values( (array) ( $h['zs'] ?? array() ) ); $n = count( $zs ); $zl = '';
	foreach ( $zs as $r ) { $zl .= '<li><time>' . esc_html( (string) $r['z'] ) . '</time><i aria-hidden="true">' . esc_html( (string) $r['ic'] ) . '</i><span><b>' . esc_html( (string) $r['t'] ) . '</b>' . ( '' !== (string) $r['s'] ? '<small>' . esc_html( (string) $r['s'] ) . '</small>' : '' ) . '</span></li>'; }
	$lz = ''; foreach ( array_reverse( $zs ) as $r ) { if ( preg_match( '/^\d{2}:\d{2}$/', (string) $r['z'] ) ) { $lz = (string) $r['z']; break; } }
	$sub = $n ? ( 1 === $n ? '1 Eintrag' : $n . ' Einträge' ) . ( '' !== $lz ? ' · zuletzt ' . $lz : '' ) : 'Noch nichts eingetragen';
	$css = '<style>.mxln-bisher{margin:0 0 12px;border-radius:18px;background:linear-gradient(135deg,#17726f,#2aa39a);color:#fff;box-shadow:0 6px 16px rgba(23,114,111,.28);overflow:hidden}.mxln-bisher>summary{display:flex;align-items:center;gap:12px;min-height:58px;padding:9px 16px;cursor:pointer;list-style:none}.mxln-bisher>summary::-webkit-details-marker{display:none}'
		. '.mxln-bisher>summary>i{flex:none;font-style:normal;font-size:26px;line-height:1}.mxln-bisher>summary>span{flex:1;min-width:0}.mxln-bisher>summary b{display:block;font-size:17px;font-weight:800;line-height:1.2;color:#fff}.mxln-bisher>summary small{display:block;font-size:13px;color:#dff5f2}.mxln-bisher>summary>em{flex:none;font-style:normal;font-size:24px;font-weight:800;transition:transform .2s}.mxln-bisher[open]>summary>em{transform:rotate(90deg)}'
		. '.mxln-bisher>ul{list-style:none;margin:0;padding:6px 14px 12px;background:#f1faf8;color:#14112b}.mxln-bisher li{display:grid;grid-template-columns:54px 28px minmax(0,1fr);gap:8px;align-items:start;padding:8px 0;border-top:1px solid #d5ece8}.mxln-bisher li:first-child{border-top:0}.mxln-bisher time{font-size:13px;font-weight:700;color:#3d6b67;padding-top:2px}.mxln-bisher li>i{font-style:normal;font-size:19px;line-height:1.2;text-align:center}.mxln-bisher li b{display:block;font-size:14px;font-weight:800;color:#17726f}.mxln-bisher li small{display:block;font-size:15px;line-height:1.35;color:#14112b;overflow-wrap:anywhere}.mxln-bisher .leer{padding:12px 4px;font-size:15px}'
		. '@media(min-width:900px){.mxln-bisher>ul{display:grid;grid-template-columns:1fr 1fr;column-gap:28px}.mxln-bisher>ul>li:nth-child(2){border-top:0}}</style>';
	return $css . '<details class="mxln-bisher"><summary><i aria-hidden="true">🗓️</i><span><b>Mein Tag bisher</b><small>' . esc_html( $sub ) . '</small></span><em aria-hidden="true">›</em></summary><ul>'
		. ( $n ? $zl : '<li class="leer" style="display:block">Sobald du heute etwas einträgst, steht es hier der Reihe nach.</li>' ) . '</ul></details>';
}
// Seit 1.482.0 steht in „Mein Tag bisher“ alles aus BaseCamp: auch Schlaf, Intention für den Tag, Mahlzeiten, Supplemente, Sport, Meditation, Atmen, Hypnose,
// Zähler, 52-Wochen-Journal, Ruhepol und Beiträge in Talk & Austausch. Was keine Uhrzeit hat, steht am Ende.
function mxln_zeitstrahl_mehr( $uid, $tag, $x ) {
	global $wpdb; $o = array(); $n = 0; $f = (array) ( $x['f'] ?? array() ); $url = function ( $a ) { return function_exists( 'mxco_url' ) ? mxco_url( $a ) : ''; };
	$ohne = function ( $ic, $t, $s, $u = '' ) use ( &$o, &$n ) { $o[] = array( 'k' => sprintf( '23:%02d', min( 56, 30 + $n++ ) ), 'z' => '', 'ic' => $ic, 't' => $t, 's' => (string) $s, 'u' => (string) $u, 'id' => '' ); };
	$mit = function ( $z, $ic, $t, $s, $u = '' ) use ( &$o, $ohne ) { if ( ! preg_match( '/^\d{2}:\d{2}$/', (string) $z ) ) { $ohne( $ic, $t, $s, $u ); return; } $o[] = array( 'k' => $z, 'z' => $z, 'ic' => $ic, 't' => $t, 's' => (string) $s, 'u' => (string) $u, 'id' => '' ); };
	// Schlaf und Intention für den Tag (nur für heute bekannt)
	if ( function_exists( 'mxmr_stand' ) && function_exists( 'mxmr_tag' ) && mxmr_tag() === $tag ) {
		$m = json_decode( (string) wp_json_encode( mxmr_stand( $uid ) ), true ); $m = is_array( $m ) ? $m : array();
		$sd = (string) ( $m['schlaf']['dauer'] ?? '' ); $se = (int) ( $m['schlaf']['erholt'] ?? 0 );
		if ( '' !== $sd || $se ) { $dl = function_exists( 'mxmr_dauer' ) ? (array) mxmr_dauer() : array(); $ohne( '😴', 'Schlaf', implode( ' · ', array_filter( array( '' !== $sd ? (string) ( $dl[ $sd ] ?? $sd ) : '', $se ? 'erholt ' . $se . ' von 5' : '' ) ) ) ); }
		$it = trim( (string) ( $m['intention']['text'] ?? '' ) ); if ( '' !== $it ) { $ohne( '🎯', 'Intention für den Tag', mxln_kurz( $it, 90 ) ); }
	}
	// Ernährung, Supplemente, Sport
	$mn = array( 0 => array( '🍳', 'Frühstück' ), 1 => array( '🍝', 'Mittagessen' ), 2 => array( '🥗', 'Abendbrot' ), 3 => array( '🍪', 'Snack' ) ); $ml = array();
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) {
		if ( ! is_array( $z ) ) { continue; } $mk = (int) ( $z['k'] ?? -1 ); if ( ! isset( $mn[ $mk ] ) ) { continue; } $ns = array();
		foreach ( (array) ( $z['it'] ?? array() ) as $li ) { if ( is_array( $li ) && ! empty( $li['n'] ) ) { $ns[] = (string) $li['n']; } }
		if ( ! $ns && '' !== trim( (string) ( $z['tx'] ?? '' ) ) ) { $ns[] = trim( (string) $z['tx'] ); }
		$ml[ $mk ] = array_merge( (array) ( $ml[ $mk ] ?? array() ), $ns );
	}
	ksort( $ml ); foreach ( $ml as $mk => $ns ) { $ohne( $mn[ $mk ][0], $mn[ $mk ][1], $ns ? mxln_kurz( implode( ', ', array_slice( $ns, 0, 5 ) ), 90 ) : 'eingetragen', function_exists( 'mxln_url' ) ? mxln_url( array( 'p' => 'essen' ) ) : '' ); }
	$su = 0; foreach ( (array) ( $f['mi_z'] ?? array() ) as $l ) { $su += count( (array) $l ); } if ( $su ) { $ohne( '💊', 'Supplemente', 1 === $su ? '1 Einnahme' : $su . ' Einnahmen' ); }
	foreach ( mxln_sport_liste( $x ) as $sp ) { if ( '' !== $sp['a'] || $sp['m'] ) { $ohne( '🏃', 'Sport', trim( $sp['a'] . ( $sp['m'] ? ' · ' . $sp['m'] . ' Min.' : '' ), ' ·' ) ); } }
	// Relax und Zähler
	if ( function_exists( 'mxz_summen' ) ) {
		$zs = function ( $slug ) use ( $uid, $tag ) { return (int) ( mxz_summen( $uid, $slug, 'a', $tag )[ $tag ] ?? 0 ); }; $rx = $url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) );
		$v = $zs( 'meditation' ); if ( $v ) { $ohne( '🧘', 'Meditation', $v . ' Min.', $rx ); }
		$v = $zs( 'atem' ); if ( $v ) { $ohne( '🌬', 'Atemübung', $v . ' Min.', $rx ); }
		$v = $zs( 'reality' ); if ( $v ) { $ohne( '👁', 'Reality Check', $v . ' Mal' ); }
		$v = $zs( 'bewusst' ); if ( $v ) { $ohne( '✨', 'Bewusst geworden', $v . ' Mal' ); }
		$ec = function_exists( 'mxz_eigen_c' ) && (int) $uid === (int) get_current_user_id() ? mxz_eigen_c( $uid ) : null;
		if ( is_array( $ec ) && ! empty( $ec['slug'] ) && empty( $ec['pr'] ) ) { $v = $zs( (string) $ec['slug'] ); if ( $v ) { $ohne( '🔢', (string) ( $ec['titel'] ?? 'Mein Zähler' ), $v . ' Mal' ); } }
	}
	$em = get_user_meta( $uid, 'mxnl_ent', true ); if ( is_array( $em ) && ! empty( $em[ $tag ] ) ) { $ohne( '🌀', 'Hypnose', 'geübt', $url( array( 'ansicht' => 'nachtlabor' ) ) ); }
	// 52-Wochen-Journal, Ruhepol, Talk & Austausch
	if ( function_exists( 'mxco_t' ) ) { foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT woche, text, datum FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) ) as $r ) { $mit( substr( (string) $r->datum, 0, 10 ) === $tag ? substr( (string) $r->datum, 11, 5 ) : '', '📅', '52 Wochen · Woche ' . (int) $r->woche, mxln_kurz( $r->text, 90 ), $url( array( 'ansicht' => 'woche' ) ) ); } }
	$rp = get_user_meta( $uid, 'mxst', true );
	if ( is_array( $rp ) ) { $rn = count( (array) ( $rp['done'][ $tag ] ?? array() ) ) + ( (int) ( $rp['pm'][ $tag ] ?? 0 ) > 0 ? 1 : 0 ); if ( $rn ) { $ohne( '🌿', 'Ruhepol', 1 === $rn ? '1 Übung' : $rn . ' Übungen' ); } }
	if ( function_exists( 'mxax_t' ) ) { foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT text, datum FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND geloescht IS NULL AND datum>=%s AND datum<=%s ORDER BY datum ASC', $uid, $tag . ' 00:00:00', $tag . ' 23:59:59' ) ) as $r ) { $mit( substr( (string) $r->datum, 11, 5 ), '💬', 'Beitrag in Talk & Austausch', mxln_kurz( $r->text, 90 ), $url( array( 'ansicht' => 'lesen' ) ) ); } }
	return $o;
}
// ---------------------------------------------------------------------------
// Bausteine (1.340.0): Zyklus, Körper, Beziehung, Sport und Essen & Supplemente direkt im neuen Logbuch.
// Gespeichert wird in denselben Feldern wie bisher (mxtb_e: f[...], mxtb_s: zyk/pe/ov/in), nichts wird umgezogen.
// ---------------------------------------------------------------------------
// Felder mit eigenem Wert je Tageszeit (Schlüssel_tageszeit); der Wert des Tages wird daraus abgeleitet, wie im bisherigen Check-in
function mxln_bt_slotfelder() { return array( 'be_stim', 'be_gedanken', 'be_koerper', 'be_ich', 'be_ich_tags', 'be_partner', 'be_partner_tags', 'be_notiz', 'ko_gesamt', 'ko_besch', 'ko_frei' ); }
function mxln_bt_def() {
	static $o = null; if ( null !== $o ) { return $o; } $o = array();
	if ( ! function_exists( 'mxtb_bausteine' ) || ! function_exists( 'mxtb_ein' ) || ! function_exists( 'mxtb_liste' ) ) { return $o; }
	$bb = mxtb_bausteine(); $s = mxtb_set();
	foreach ( array( 'zyklus', 'koerper', 'beziehung', 'sport' ) as $id ) {
		if ( ! isset( $bb[ $id ] ) || ! mxtb_ein( $id, $s ) ) { continue; } $fl = array();
		foreach ( $bb[ $id ][3] as $k => $f ) {
			$typ = $f[0]; if ( ! in_array( $typ, array( 'chips', 'wahl', 'skala', 'text' ), true ) ) { continue; }
			// seit 1.540.0: Beschwerden, Hintergrund-Stimmung, Stärke und Harmonie werden nicht mehr im Zyklus abgefragt. Gefühle, Körper und Beziehung stehen einmal in „Wie geht es mir?“; alte Einträge bleiben und zählen in den Auswertungen weiter mit
			if ( in_array( $k, array( 'zy_besch', 'zy_hg', 'zy_hgs', 'zy_harm' ), true ) ) { continue; }
			$art = 'chips' === $typ && function_exists( 'mxtp_art_von' ) ? mxtp_art_von( $k ) : ''; // seit 1.538.0: diese Felder werden getippt, die Liste bleibt im Hintergrund (modules/122-tippfeld.php)
			$opt = '' === $art && in_array( $typ, array( 'chips', 'wahl' ), true ) ? array_values( array_map( 'strval', (array) mxtb_liste( $k, $f[2] ?? array(), $s ) ) ) : array();
			if ( 'zy_hg' === $k && '' === $art ) { foreach ( mxln_gf_def() as $gd ) { foreach ( $gd[2] as $w ) { if ( ! in_array( $w, $opt, true ) ) { $opt[] = $w; } } } } // Hintergrund-Stimmung: dieselbe Liste wie bei Gefühle
			$e = array( 'k' => $k, 't' => $typ, 'l' => (string) $f[1], 'o' => $opt, 's' => in_array( $k, mxln_bt_slotfelder(), true ) ? 1 : 0 ); if ( '' !== $art ) { $e['art'] = $art; }
			if ( 'chips' === $typ && function_exists( 'mxtb_gruppiere' ) && function_exists( 'mxtb_gk' ) && isset( mxtb_gruppen_def()[ mxtb_gk( $k ) ] ) && $opt ) { $gg = mxtb_gruppiere( $k, $opt ); if ( count( $gg ) > 1 ) { $e['g'] = $gg; } }
			if ( 'zy_hg' === $k && 'chips' === $typ && $opt ) { // Wörter der alten Zyklus-Liste, die in der Gefühle-Liste fehlen, kommen in die passende Gruppe statt in „Sonstige“
				$gd = mxln_gf_def(); $gl = array(); $gt = array(); foreach ( $gd as $gi => $gx ) { $gl[ $gi ] = array_values( $gx[2] ); $gt[ $gx[1] ] = $gi; } $ex = array( 'Resignierend' => $gt['Gedrückt und schwer'] ?? 0, 'Optimistisch' => $gt['Froh und leicht'] ?? 0 ); // seit 1.518.0 nach Titel der Gruppe, die übrigen alten Wörter stehen jetzt in der Gefühle-Liste selbst
				foreach ( $ex as $w => $gi ) { if ( in_array( $w, $opt, true ) ) { $gl[ $gi ][] = $w; } } $gg = array(); foreach ( $gd as $gi => $gx ) { $it = array_values( array_filter( $gl[ $gi ], function ( $w ) use ( $opt ) { return in_array( $w, $opt, true ); } ) ); if ( $gi === count( $gd ) - 1 ) { $it = array_values( array_diff( $opt, array_merge( ...array_values( array_slice( $gl, 0, -1 ) ) ) ) ); } if ( $it ) { $gg[] = array( $gx[0], $gx[1], $it ); } } $e['g'] = $gg; }
			$fl[] = $e;
		}
		if ( $fl ) { $o[ $id ] = array( 'i' => (string) $bb[ $id ][0], 't' => (string) $bb[ $id ][1], 'f' => $fl ); }
	}
	return $o;
}
// Werte des Tages für die Felder der Bausteine (Tageszeit-Felder als Schlüssel_tageszeit)
function mxln_bt_werte( $x ) {
	$f = (array) ( $x['f'] ?? array() ); $o = array();
	foreach ( mxln_bt_def() as $b ) { foreach ( $b['f'] as $fl ) {
		$ks = $fl['s'] ? array_map( function ( $sl ) use ( $fl ) { return $fl['k'] . '_' . $sl; }, array_keys( mxln_slots() ) ) : array( $fl['k'] );
		$da = false; foreach ( array_merge( $ks, $fl['s'] ? array( $fl['k'] . '_morgen', $fl['k'] . '_mittag', $fl['k'] . '_abend', $fl['k'] . '_ganz' ) : array() ) as $k ) { if ( ! empty( $f[ $k ] ) ) { $da = true; } }
		foreach ( $ks as $k ) { if ( isset( $f[ $k ] ) && '' !== $f[ $k ] && array() !== $f[ $k ] ) { $o[ $k ] = $f[ $k ]; } }
		if ( ! $da && $ks && in_array( $fl['k'], array( 'ko_gesamt', 'be_stim' ), true ) && ! empty( $f[ $fl['k'] ] ) ) { $o[ $ks[0] ] = (int) $f[ $fl['k'] ]; } // nur ein Wert für den ganzen Tag (frühere Einträge über „Alles eintragen“)
	} }
	return $o;
}
// Alle Infos des bisherigen Zyklus-Reiters: Wo bist du, Mondphase, Hormone, Träume, Tipps, Berechnung (Text kommt fertig und geprüft aus dem Tagebuch-Modul)
function mxln_zy_zeilen( $ph ) {
	$tg = function ( $n ) { return abs( $n ) . ( 1 === abs( $n ) ? ' Tag' : ' Tagen' ); };
	$o = (int) $ph['bis_ov']; $p = (int) $ph['bis_per'];
	$rel = function ( $n ) use ( $tg ) { return $n > 1 ? 'in ' . $tg( $n ) : ( 1 === $n ? 'morgen' : ( 0 === $n ? 'heute' : 'vor ' . $tg( $n ) ) ); };
	$z = array();
	$z[] = array( '🩸', 'Periode gestartet', mxtb_dat( $ph['start'] ), '' );
	if ( $ph['ov_fest'] ) { $z[] = array( '🌸', 'Eisprung', 'Zyklustag ' . (int) $ph['ov'] . ' · ' . mxtb_dat( $ph['ov_dat'] ), $rel( $o ) ); }
	else { $z[] = array( '🌸', 'Eisprung (geschätzt)', 'ca. ' . mxtb_dat( $ph['ov_dat'] ), $rel( $o ) ); }
	if ( $ph['abgeschlossen'] ) { $z[] = array( '🔁', 'Zyklus', (int) $ph['len'] . ' Tage', '' ); }
	else { $z[] = array( '⏳', 'Nächste Periode', 'ca. ' . mxtb_dat( $ph['per_dat'] ), $p < 0 ? 'seit ' . $tg( $p ) . ' überfällig' : $rel( $p ) ); }
	$h = '<div class="mxln-zyr">';
	foreach ( $z as $r ) { $h .= '<div><i>' . $r[0] . '</i><span><small>' . esc_html( $r[1] ) . '</small><b>' . esc_html( $r[2] ) . '</b></span>' . ( '' !== $r[3] ? '<em>' . esc_html( $r[3] ) . '</em>' : '' ) . '</div>'; }
	return $h . '</div>';
}
function mxln_zyklus_info( $d, $s ) {
	$o = array(); if ( ! function_exists( 'mxtb_phase' ) ) { return $o; }
	$ph = mxtb_phase( $d, $s ); $info = function_exists( 'mxtb_phase_info' ) ? mxtb_phase_info() : array(); $pn = function_exists( 'mxtb_phasen' ) ? mxtb_phasen() : array(); $i = $ph ? ( $info[ $ph['phase'] ] ?? null ) : null;
	if ( $ph ) { $o[] = array( '🌙 Wo bist du gerade?', '<div class="mxln-zyh"><span class="mxln-zyn"><b>' . (int) $ph['tag'] . '</b><small>Zyklustag</small></span><span class="mxln-zyp"><b>' . esc_html( mxtb_phase_fach()[ $ph['phase'] ] ?? '' ) . '</b><small>' . esc_html( $pn[ $ph['phase'] ] ?? '' ) . '</small></span></div>' . mxln_zy_zeilen( $ph ) . '<p class="mxln-zyz"><em>Heute</em>' . esc_html( mxtb_phase_trend( $ph ) ) . '</p>' ); }
	else { $o[] = array( '🌙 Wo bist du gerade?', '<p>Trag oben den ersten Tag deiner Periode ein, dann erscheinen Zyklustag, Phase und Anregungen.</p>' ); }
	if ( function_exists( 'mxtb_mond_inner' ) ) { $m = mxtb_mond_inner( $d ); if ( '' !== $m ) { $o[] = array( '🌙 Mondphase', $m ); } }
	if ( $ph && $i ) {
		$o[] = array( '🧬 Hormone und Gefühl', '<p><b>Hormone:</b> ' . esc_html( $i[0] ) . '</p><p><b>So fühlt es sich oft an:</b> ' . esc_html( $i[1] ) . '</p><p><b>Typische Merkmale:</b> ' . esc_html( $i[2] ) . '</p>' );
		if ( function_exists( 'mxtb_phase_traum' ) ) { $o[] = array( '💭 Träume in dieser Phase', '<p>' . esc_html( mxtb_phase_traum()[ $ph['phase'] ] ?? '' ) . '</p>' . ( function_exists( 'mxtb_traum_phase_eigen' ) ? mxtb_traum_phase_eigen( $ph['phase'] ) : '' ) ); }
		if ( function_exists( 'mxtb_tipps_html' ) ) { $o[] = array( '💡 Tipps', mxtb_tipps_html( $ph ) ); }
	}
	if ( $ph && function_exists( 'mxtb_zyklus_kurz' ) && function_exists( 'mxtb_zyklus_basis' ) ) { $o[] = array( 'ⓘ Zur Berechnung', '<ul class="mxln-zyl"><li><em>Dein Zyklus</em>' . mxtb_zyklus_kurz( $ph ) . '</li><li><em>Woher die Schätzung kommt</em>' . esc_html( mxtb_zyklus_basis( $ph ) ) . '</li></ul><p class="mxln-zyz"><em>Gut zu wissen</em>Je mehr Perioden und Eisprünge du einträgst, desto genauer wird die Zykluslänge berechnet. Das sind allgemeine Erfahrungswerte, jeder Körper ist anders.</p>' ); }
	if ( $ph ) { $hg = mxln_zy_hg_auswertung( $s ); if ( '' !== $hg ) { array_splice( $o, 1, 0, array( array( '🔍 Zyklus und Hintergrund-Stimmung', $hg ) ) ); } }
	return $o;
}
// Hintergrund-Stimmung -> Aspekt (Standard-Aspekte aus dem Beobachter); eigene Stimmungen werden nach Stichwörtern zugeordnet
// Jede Emotion der Liste gehört fest zu einem Oberaspekt (Aspekte aus dem Beobachter)
function mxln_zy_gf_aspekt() {
	// seit 1.527.0 aus der zentralen Gefühle-Liste (data/gefuehle.php), Änderungen aus dem Admin gelten zuerst
	$o = function_exists( 'mxgf_zuordnung' ) ? mxgf_zuordnung() : array();
	$n = function ( $a ) { return function_exists( 'mxha_norm' ) ? (string) mxha_norm( $a ) : $a; };
	return $o + array_map( $n, array( 'Lethargisch' => 'Der Müde', 'Gedrückte Stimmung' => 'Der Pessimist', 'Antriebslos' => 'Der Müde', 'Überfordert' => 'Der Kontrollierende', 'Sensibel' => 'Das Kind', 'Optimistisch' => 'Der Optimist', 'Resignierend' => 'Der Pessimist' ) );
}
function mxln_zy_hg_aspekt( $w ) {
	$a = mxln_zy_hg_aspekt_alt( $w ); return '' !== $a && function_exists( 'mxha_norm' ) ? (string) mxha_norm( $a ) : $a; // seit 1.887.0 die 12 Hauptaspekte
}
function mxln_zy_hg_aspekt_alt( $w ) {
	$all = mxln_zy_gf_aspekt(); if ( isset( $all[ $w ] ) ) { return $all[ $w ]; }
	$fest = array( 'Gereizt' => 'Der Wütende', 'Gedrückte Stimmung' => 'Der Pessimist', 'Ängstlich' => 'Der Ängstliche', 'Antriebslos' => 'Der Müde', 'Überfordert' => 'Der Kontrollierende', 'Sensibel' => 'Das Kind', 'Optimistisch' => 'Der Optimist', 'Ruhig' => '' );
	if ( isset( $fest[ $w ] ) ) { return $fest[ $w ]; }
	$l = mb_strtolower( $w );
	$st = array( 'Der Wütende' => array( 'wüt', 'gereizt', 'ärger', 'aggress', 'genervt', 'zorn' ), 'Der Pessimist' => array( 'traur', 'depr', 'gedrückt', 'hoffnung', 'niedergeschlagen', 'schwer', 'leer', 'resign', 'hoffnungslos', 'melanch', 'schwermütig', 'pessim', 'negativ', 'trüb', 'einsam', 'verbittert', 'cynisch', 'zynisch' ), 'Der Ängstliche' => array( 'angst', 'ängst', 'sorge', 'panik', 'nervös', 'unruh' ), 'Der Müde' => array( 'müde', 'erschöpf', 'antrieb', 'lustlos', 'kraftlos', 'leth', 'schlapp', 'träge', 'matt', 'kaputt', 'ausgelaugt', 'energielos', 'schläfrig', 'ruhebedürftig', 'erschlagen' ), 'Das Kind' => array( 'sensibel', 'weinerlich', 'wasser', 'kindlich', 'bedürftig' ), 'Der Optimist' => array( 'optimis', 'fröhlich', 'zuversicht', 'glücklich', 'euphor' ), 'Der Verliebte' => array( 'verliebt', 'zärtlich', 'sehnsucht', 'liebe' ), 'Der Schüchterne' => array( 'schüchtern', 'scheu', 'zurückgezogen' ), 'Der Kontrollierende' => array( 'kontroll', 'perfekt', 'überfordert' ) );
	foreach ( $st as $a => $ws ) { foreach ( $ws as $x ) { if ( false !== mb_strpos( $l, $x ) ) { return $a; } } }
	return '';
}
function mxln_zy_hg_bereiche( $t ) { sort( $t ); $t = array_values( array_unique( $t ) ); $o = array(); $i = 0; $n = count( $t );
	while ( $i < $n ) { $j = $i; while ( $j + 1 < $n && $t[ $j + 1 ] === $t[ $j ] + 1 ) { $j++; } $o[] = $j > $i ? $t[ $i ] . '–' . $t[ $j ] : (string) $t[ $i ]; $i = $j + 1; }
	return implode( ', ', $o );
}
// Auswertung: an welchem Zyklustag war welche Hintergrund-Stimmung (und damit welcher Aspekt) da
function mxln_zy_hg_auswertung( $s ) {
	if ( ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_phase' ) ) { return ''; }
	$z = array(); $sk = array( 'zy_lust' => array(), 'zy_harm' => array() ); $max = 28; $tage = 0; $gew = array( 'Leicht' => 1, 'Mittel' => 2, 'Deutlich' => 3, 'Stark' => 3 );
	foreach ( (array) mxtb_eintraege() as $d => $x ) {
		$f = (array) ( $x['f'] ?? array() ); $w = (array) ( $f['zy_hg'] ?? array() );
		$ph = mxtb_phase( (string) $d, $s ); if ( ! $ph ) { continue; } $t = (int) $ph['tag']; if ( $t < 1 || $t > 45 ) { continue; }
		$hat = false;
		foreach ( array( 'zy_lust', 'zy_harm' ) as $q ) { $v = (int) ( $f[ $q ] ?? 0 ); if ( $v >= 1 && $v <= 5 ) { $sk[ $q ][ $t ][] = $v; $hat = true; } }
		if ( $w ) {
			$hat = true; $sv = $f['zy_hgs'] ?? 0; $g = is_numeric( $sv ) ? ( (int) $sv >= 4 ? 3 : ( 3 === (int) $sv ? 2 : 1 ) ) : ( $gew[ (string) $sv ] ?? 1 );
			foreach ( $w as $m ) { $m = (string) $m; $a = mxln_zy_hg_aspekt( $m ); $k = '' !== $a ? $a : $m; if ( ! isset( $z[ $k ] ) ) { $z[ $k ] = array( 'm' => array(), 't' => array(), 'n' => 0 ); } $z[ $k ]['m'][ $m ] = 1; $z[ $k ]['n']++; $z[ $k ]['t'][ $t ] = max( $z[ $k ]['t'][ $t ] ?? 0, $g ); }
		}
		if ( $hat ) { $tage++; $max = max( $max, $t ); }
	}
	if ( ! $z && ! $sk['zy_lust'] && ! $sk['zy_harm'] ) { return '<p>Noch keine Einträge. Tippe im Zyklus-Eintrag bei „Stimmung im Hintergrund“ an, was leise mitläuft, und trag Lust und Harmonie ein. Dann siehst du hier, an welchem Zyklustag was da ist.</p>'; }
	uasort( $z, function ( $a, $b ) { return $b['n'] <=> $a['n']; } );
	// Phasen aus dem eigenen Zyklus (seit 1.547.2): Periode, Eisprung (Tag davor und danach gehören dazu), kurz vor der Periode
	$mo = function_exists( 'mxtb_zyklus_modell' ) ? (array) mxtb_zyklus_modell( $s ) : array(); $pl = max( 1, (int) ( $mo['plen'] ?? 5 ) ); $ov = max( 6, (int) ( $mo['ov'] ?? 14 ) ); $zl = max( 21, (int) ( $mo['len'] ?? 28 ) );
	$pn = function ( $t ) use ( $pl, $ov, $zl ) { return $t <= $pl ? 'Periode' : ( $t >= $ov - 1 && $t <= $ov + 1 ? 'Eisprung' : ( $t < $ov - 1 ? 'vor dem Eisprung' : ( $t >= $zl - 3 && $t <= $zl ? 'kurz vor der Periode' : 'nach dem Eisprung' ) ) ); };
	$pf = function ( $t ) use ( $pn, $ov ) { $n = $pn( $t ); return 'Periode' === $n ? '#b4405a' : ( 'Eisprung' === $n ? ( $t === $ov ? '#d9a21b' : '#ecc65a' ) : ( 'kurz vor der Periode' === $n ? '#e7b6c3' : '#e6e3f0' ) ); };
	$bt = function ( $keys ) use ( $pn ) { $ks = array_map( 'intval', (array) $keys ); sort( $ks ); $ph = array(); foreach ( $ks as $t ) { $q = $pn( $t ); if ( ! in_array( $q, $ph, true ) ) { $ph[] = $q; } } return 'Zyklustag ' . mxln_zy_hg_bereiche( $keys ) . ( $ph ? ' · ' . implode( ', ', $ph ) : '' ); };
	$h = '<p style="margin:0 0 8px;font-size:13.5px;color:#5d5878">Jede Zeile ist ein Aspekt oder eine Frage, jedes Kästchen ein Zyklustag (1 bis ' . (int) $max . '). Je dunkler, desto stärker. Die Linie unter jeder Zeile zeigt Periode (rot) und Eisprung (gold).</p>';
	$h .= '<div style="display:flex;align-items:center;gap:8px;margin:0 0 12px;font-size:12.5px;color:#5d5878"><span>blass</span><span style="flex:1;height:10px;border-radius:6px;background:linear-gradient(90deg,#ece8f7,#7c4dff)"></span><span>dunkel</span></div><p style="margin:0 0 12px;font-size:12.5px;color:#5d5878">Blass = schwach oder niedrig, dunkel = stark oder hoch. Bei Lust und Harmonie heißt dunkel also mehr davon.</p>';
	$sp = 'display:grid;grid-template-columns:repeat(' . (int) $max . ',minmax(0,1fr));gap:2px';
	$nr = ''; $ls = ''; for ( $i = 1; $i <= $max; $i++ ) { $nr .= '<span style="font-size:10px;line-height:1;text-align:center;white-space:nowrap;color:#5d5878;overflow:visible">' . ( in_array( $i, array( 1, 7, 14, 21, 28 ), true ) || $i === $max ? $i : '' ) . '</span>'; $ls .= '<i title="Zyklustag ' . $i . ': ' . esc_attr( $pn( $i ) ) . '" style="height:14px;border-radius:3px;background:' . $pf( $i ) . '"></i>'; }
	$ak = ''; $heute = function_exists( 'mxfn_heute' ) ? (string) mxfn_heute() : wp_date( 'Y-m-d' ); $ph0 = function_exists( 'mxtb_phase' ) ? mxtb_phase( $heute, $s ) : null;
	if ( $ph0 ) { $pe = wp_date( 'j.n.', strtotime( $ph0['start'] . ' 12:00' ) + ( (int) $ph0['plen'] - 1 ) * DAY_IN_SECONDS ); $ak = '<p style="margin:8px 0 0;font-size:13.5px;line-height:1.45;color:#14112b"><b>Aktueller Zyklus:</b> Periode ab ' . esc_html( mxtb_dat( $ph0['start'] ) ) . ' (bis ' . esc_html( $pe ) . ') · Eisprung ' . ( $ph0['ov_fest'] ? '' : 'ca. ' ) . esc_html( mxtb_dat( $ph0['ov_dat'] ) ) . ( $ph0['ov_fest'] ? ' (eingetragen)' : ' (geschätzt)' ) . ' · nächste Periode ca. ' . esc_html( mxtb_dat( $ph0['per_dat'] ) ) . '</p>'; }
	$lg = function ( $c, $t ) { return '<span style="display:inline-flex;align-items:center;gap:5px"><i style="width:12px;height:12px;border-radius:3px;background:' . $c . '"></i>' . $t . '</span>'; };
	$h .= '<div style="margin:0 0 14px;padding:10px 12px;border:1.5px solid #e3ddf7;border-radius:12px;background:#faf9fd"><b style="font-size:14.5px">🩸 Dein Zyklus im Überblick</b><div style="' . $sp . ';margin:8px 0 2px">' . $nr . '</div><div style="' . $sp . '">' . $ls . '</div><div style="display:flex;flex-wrap:wrap;gap:6px 14px;margin:8px 0 0;font-size:12.5px;color:#5d5878">' . $lg( '#b4405a', '🩸 Periode: Tag 1–' . $pl ) . $lg( '#d9a21b', '🌸 Eisprung: Tag ' . $ov . ' (Tag ' . ( $ov - 1 ) . '–' . ( $ov + 1 ) . ')' ) . $lg( '#e7b6c3', 'kurz vor der Periode' ) . '<span>Zyklus: ca. ' . $zl . ' Tage · ' . ( ( (int) ( $mo['zyk'] ?? 0 ) ) >= 1 ? 'aus deinen Einträgen berechnet' : 'Richtwert, wird mit mehr Einträgen genauer' ) . '</span></div>' . $ak . '</div>';
	$streifen = function ( $titel, $sub, $zellen, $bereiche ) use ( $max, $pf, $pn, $sp ) {
		$zeile = ''; $ph = ''; for ( $i = 1; $i <= $max; $i++ ) { $zeile .= $zellen( $i ); $pc = $pn( $i ); $ph .= '<i style="height:4px;border-radius:2px;background:' . ( 'Periode' === $pc || 'Eisprung' === $pc ? $pf( $i ) : 'transparent' ) . '"></i>'; }
		return '<div style="margin:0 0 10px"><b style="font-size:14.5px">' . esc_html( $titel ) . '</b> <small style="color:#5d5878">' . esc_html( $sub ) . '</small><div style="' . $sp . ';margin:4px 0 0">' . $zeile . '</div><div style="' . $sp . ';margin:2px 0 3px">' . $ph . '</div><small style="color:#5d5878">' . esc_html( $bereiche ) . '</small></div>';
	};
	foreach ( $z as $k => $v ) {
		$h .= $streifen( $k, implode( ', ', array_keys( $v['m'] ) ) . ' · ' . $v['n'] . 'x', function ( $i ) use ( $v ) { $c = $v['t'][ $i ] ?? 0; return '<i title="Zyklustag ' . $i . '" style="aspect-ratio:1;border-radius:3px;background:' . ( $c ? '#6d4fd1' : '#eceaf3' ) . ';opacity:' . ( $c ? ( 1 === $c ? '.45' : ( 2 === $c ? '.72' : '1' ) ) : '1' ) . '"></i>'; }, $bt( array_keys( $v['t'] ) ) );
	}
	foreach ( array( 'zy_lust' => '💞 Lust auf Sex', 'zy_harm' => '🤝 Harmonie in der Beziehung' ) as $q => $tt ) {
		if ( ! $sk[ $q ] ) { continue; }
		$h .= $streifen( $tt, '1 = niedrig, 5 = hoch', function ( $i ) use ( $sk, $q ) { if ( empty( $sk[ $q ][ $i ] ) ) { return '<i style="aspect-ratio:1;border-radius:3px;background:#eceaf3"></i>'; } $av = array_sum( $sk[ $q ][ $i ] ) / count( $sk[ $q ][ $i ] ); return '<i title="Zyklustag ' . $i . ': ' . round( $av, 1 ) . ' von 5" style="aspect-ratio:1;border-radius:3px;background:#d0527e;opacity:' . round( 0.2 + 0.8 * ( $av - 1 ) / 4, 2 ) . '"></i>'; }, $bt( array_keys( $sk[ $q ] ) ) );
	}
	return $h . '<p style="margin:6px 0 0;padding:9px 12px;border-radius:12px;background:#f1f2f6;font-size:13.5px;line-height:1.45">Aus ' . (int) $tage . ' Tagen. Ein Muster zeigt sich erst nach zwei bis drei Zyklen. Das ist ein Hinweis zum Beobachten, keine Diagnose.</p>';
}
// Stimmung und Nährstoffe im Zyklus: typische Tendenzen je Zyklustag (28-Tage-Zyklus, 5 Tage Periode, Eisprung an Tag 14) mit passenden Nährstoffen; die Zeilen passen sich dem Zyklus der Nutzerin an
function mxln_zyt_std() {
	return array(
		1 => array( 'traurig, müde', 'Magnesium, Calcium (bei Krämpfen)' ), 2 => array( 'erschöpft, empfindlich', 'Eisen (z. B. aus rotem Fleisch), Magnesium' ), 3 => array( 'ruhebedürftig', 'Eisen, B-Vitamine (Nährhefe)' ),
		4 => array( 'erleichtert', 'Eisen, Vitamin C (nahrungsbasiert)' ), 5 => array( 'ausgeglichener', 'B-Vitamine, Vitamin D' ), 6 => array( 'frisch, leicht', 'B-Vitamine (Nährhefe)' ),
		7 => array( 'motiviert', 'Vitamin D, B-Komplex' ), 8 => array( 'energiegeladen', '' ), 9 => array( 'optimistisch', '' ), 10 => array( 'kontaktfreudig', '' ), 11 => array( 'selbstbewusst', '' ),
		12 => array( 'kreativ, tatkräftig', 'Kreuzblütler / Jod (bei Östrogen-Problemen)' ), 13 => array( 'strahlend, flirtfreudig', 'Kreuzblütler / Jod' ), 14 => array( 'Hochgefühl, lustvoll', 'Kreuzblütler / Jod (Östrogen-Balance)' ),
		15 => array( 'noch energievoll', '' ), 16 => array( 'ausgeglichen', '' ), 17 => array( 'ruhig', '' ), 18 => array( 'gelassen', '' ), 19 => array( 'häuslich', '' ), 20 => array( 'nachdenklich', '' ),
		21 => array( 'zurückgezogen', 'B6, Magnesium' ), 22 => array( 'sensibel', 'B6, B1 (Nährhefe), Vitamin C' ), 23 => array( 'leicht gereizt', 'B6, Magnesium, Vitamin D' ), 24 => array( 'launisch', 'B-Vitamine, Vitamin C, Magnesium' ),
		25 => array( 'dünnhäutig', 'B6 (höher dosiert), Magnesium, Calcium' ), 26 => array( 'gereizt, ängstlich', 'B6, B1, Vitamin C, Vitamin D' ), 27 => array( 'weinerlich', 'B-Vitamine, Magnesium, Vitamin D' ), 28 => array( 'angespannt, erschöpft', 'B6, Magnesium, Vitamin C' ),
	);
}
// Typische Wörter, die es in der Gefühle-Liste nicht gibt: das nächstliegende Gefühl der Liste (für „Passt bei mir“ in „Wie geht es mir?“)
function mxln_zyt_nah() { return array( 'empfindlich' => 'Sehr empfindlich', 'ruhebedürftig' => 'Müde', 'frisch' => 'Lebendig', 'kontaktfreudig' => 'Offen', 'strahlend' => 'Fröhlich', 'flirtfreudig' => 'Verspielt', 'Hochgefühl' => 'Euphorisch', 'lustvoll' => 'Genussvoll', 'noch energievoll' => 'Energiegeladen', 'häuslich' => 'Geborgen', 'leicht gereizt' => 'Gereizt', 'launisch' => 'Aufgewühlt' ); }
function mxln_zyt_zeilen( $tag ) {
	$ph = function_exists( 'mxtb_ein' ) && mxtb_ein( 'zyklus' ) && function_exists( 'mxtb_phase' ) ? mxtb_phase( $tag ) : null;
	$len = $ph ? (int) $ph['len'] : 28; $ov = $ph ? (int) $ph['ov'] : 14; $pl = $ph ? (int) $ph['plen'] : 5;
	$len = max( 15, min( 60, $len ) ); $pl = max( 1, min( 10, $pl ) ); $ov = max( $pl + 2, min( $len - 1, $ov ) );
	$std = mxln_zyt_std(); $z = array();
	for ( $d = 1; $d <= $len; $d++ ) {
		if ( $d <= $pl ) { $l = 'Periodentag ' . $d; $pn = 'Menstruation'; $i = max( 1, min( 5, (int) round( $d * 5 / $pl ) ) ); }
		elseif ( $d < $ov ) { $k = $d - $pl; $l = 1 === $k ? '1 Tag nach Periode' : $k . ' Tage nach Periode'; $pn = 'Follikelphase'; $i = 5 + max( 1, min( 8, (int) round( $k * 8 / ( $ov - 1 - $pl ) ) ) ); }
		elseif ( $d === $ov ) { $l = 'Eisprung'; $pn = 'Eisprung'; $i = 14; }
		else { $k = $d - $ov; $l = 1 === $k ? '1 Tag nach Eisprung' : $k . ' Tage nach Eisprung'; $pn = 'Lutealphase'; $i = 14 + max( 1, min( 14, (int) round( $k * 14 / ( $len - $ov ) ) ) ); }
		$ta = ''; foreach ( preg_split( '/\s*,\s*/', (string) $std[ $i ][0] ) as $w0 ) { $ta = mxln_zy_hg_aspekt( ucfirst( $w0 ) ); if ( '' === $ta ) { $ta = mxln_zy_hg_aspekt( $w0 ); } if ( '' !== $ta ) { break; } }
		$sa = array(); foreach ( preg_split( '/\s*,\s*/', (string) $std[ $i ][0] ) as $w0 ) { $a0 = mxln_zy_hg_aspekt( ucfirst( $w0 ) ); if ( '' === $a0 ) { $a0 = mxln_zy_hg_aspekt( $w0 ); } $sa[] = '' !== $a0 ? $w0 . ' (Hauptaspekt: ' . $a0 . ')' : $w0; }
		$tw = array(); if ( function_exists( 'mxtp_finden' ) ) { foreach ( preg_split( '/\s*,\s*/', (string) $std[ $i ][0] ) as $w0 ) { $tf = mxtp_finden( 'gf', mxln_zyt_nah()[ $w0 ] ?? $w0 ); if ( $tf && $tf['bek'] && ! in_array( $tf['w'], $tw, true ) ) { $tw[] = $tf['w']; } } } // die typischen Gefühle als Wörter der Gefühle-Liste (für „Passt bei mir“)
		$z[] = array( 'd' => $d, 'l' => $l, 'p' => $pn, 's' => $std[ $i ][0], 'sa' => implode( ', ', $sa ), 'n' => $std[ $i ][1], 'ta' => $ta, 'tw' => $tw );
	}
	return array( 'z' => $z, 'heute' => $ph ? (int) $ph['tag'] : 0, 'std' => ! $ph );
}
function mxln_zyt_optionen() {
	$o = array(); foreach ( mxln_bt_def() as $b ) { foreach ( $b['f'] as $f ) { if ( 'zy_hg' === $f['k'] ) { $o = array_values( (array) $f['o'] ); } } }
	$alle = array(); foreach ( mxln_gf_def() as $g ) { foreach ( $g[2] as $w ) { $alle[] = $w; } }
	$gr = array(); foreach ( mxln_gf_gruppen( array_merge( $alle, $o ) ) as $g ) { $gr[] = array( 'l' => $g[0] . ' ' . $g[1], 'w' => array_values( $g[2] ) ); }
	return $gr;
}
// Die Stimmung des heutigen Zyklustags landet auch im Eintrag von heute (für die Auswertung „Zyklus und Hintergrund-Stimmung“)
function mxln_zyt_heute_sync( $tag, $alt, $neu, $st = '' ) {
	if ( ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_eintraege_save' ) ) { return; }
	$e = (array) mxtb_eintraege(); $f = (array) ( $e[ $tag ]['f'] ?? array() ); $h = array_values( array_filter( (array) ( $f['zy_hg'] ?? array() ), function ( $q ) use ( $alt ) { return (string) $q !== $alt; } ) );
	if ( '' !== $neu && ! in_array( $neu, $h, true ) ) { $h[] = $neu; }
	if ( $h ) { $f['zy_hg'] = $h; } else { unset( $f['zy_hg'] ); }
	if ( '' !== $st ) { $f['zy_hgs'] = $st; } elseif ( ! $h ) { unset( $f['zy_hgs'] ); }
	$e[ $tag ]['f'] = $f; mxtb_eintraege_save( $e );
}
// Seit 1.540.0 kommt die Stimmung im Zyklus aus den Gefühlen in „Wie geht es mir?“: Nach jedem Speichern der Gefühle wird die Marke des Tages nachgezogen.
// „Passt bei mir“ bleibt stehen; sonst gilt das erste Gefühl des Tages als eigene Stimmung (Passt nicht), ohne Gefühle fällt die Marke weg.
function mxln_zyt_gf_sync( $uid, $tag ) {
	if ( '' === mxln_zyt_start( $tag ) || ! function_exists( 'mxtb_eintraege' ) ) { return; }
	$m = mxln_zyt_marken( $uid ); $alt = $m[ $tag ] ?? null; if ( $alt && 1 === (int) $alt['s'] ) { return; }
	$f = (array) ( mxtb_eintraege()[ $tag ]['f'] ?? array() ); $erst = '';
	foreach ( array( 'gf_morgen', 'gf_mittag', 'gf_abend', 'gf_ganz', 'gf_tags' ) as $k ) { foreach ( (array) ( $f[ $k ] ?? array() ) as $w ) { if ( '' === $erst && '' !== trim( (string) $w ) ) { $erst = (string) $w; } } }
	if ( '' === $erst ) { if ( ! $alt ) { return; } unset( $m[ $tag ] ); }
	else { $gleich = $alt && (string) $alt['t'] === $erst; if ( $gleich ) { return; } $m[ $tag ] = array( 's' => 2, 't' => $erst, 'st' => $alt ? (string) $alt['st'] : '', 'gp' => 0, 'gv' => 0 ); }
	foreach ( $m as $k => $x ) { unset( $m[ $k ]['oa'] ); } ksort( $m ); update_user_meta( $uid, 'mxln_zyst', array_slice( $m, -400, null, true ) );
}
// Marken je Datum (Passt / Passt nicht, Stimmung, Stärke); frühere Marken je Zyklustag werden dem aktuellen Zyklus zugeordnet
function mxln_zyt_start( $tag ) { $ph = function_exists( 'mxtb_ein' ) && mxtb_ein( 'zyklus' ) && function_exists( 'mxtb_phase' ) ? mxtb_phase( $tag ) : null; return $ph ? (string) $ph['start'] : ''; }
function mxln_zyt_marken( $uid ) {
	$m = get_user_meta( $uid, 'mxln_zyst', true ); $o = array(); $st0 = mxln_zyt_start( mxln_tag() );
	foreach ( is_array( $m ) ? $m : array() as $k => $x ) {
		if ( ! is_array( $x ) || ! in_array( (int) ( $x['s'] ?? 0 ), array( 1, 2 ), true ) ) { continue; }
		if ( is_numeric( $k ) ) { if ( '' === $st0 ) { continue; } $k = mxln_plus( $st0, (int) $k - 1 ); }
		$t = (string) ( $x['t'] ?? '' ); $sv = (string) ( $x['st'] ?? '' );
		$o[ (string) $k ] = array( 's' => (int) $x['s'], 't' => $t, 'st' => in_array( $sv, array( 'Leicht', 'Mittel', 'Stark' ), true ) ? $sv : '', 'oa' => '' !== $t ? mxln_zy_hg_aspekt( $t ) : '', 'gp' => ( '' !== $t || 1 === (int) $x['s'] ) && in_array( (int) ( $x['gp'] ?? 0 ), array( 1, 2 ), true ) ? (int) $x['gp'] : 0, 'gv' => ( '' !== $t || 1 === (int) $x['s'] ) && 1 === (int) ( $x['gp'] ?? 0 ) ? max( 0, min( 7, (int) ( $x['gv'] ?? 0 ) ) ) : 0 ); // gv: so viele Tage später ist der Aspekt gekippt // gp: 1 = in den Gegenpol gewechselt, 2 = noch nicht
	}
	return $o;
}
// Der Gegenpol je Aspekt (die Stärke derselben Münze, z. B. Der Wütende: Entschlossenheit), für die eigene Spalte in der Zyklus-Tabelle
function mxln_zyt_gegenpole() { $o = array(); if ( function_exists( 'mxbn_vorschlaege' ) ) { foreach ( (array) mxbn_vorschlaege() as $n => $x ) { if ( ! empty( $x['pol'] ) ) { $o[ (string) $n ] = (string) $x['pol']; } } } 
	if ( function_exists( 'mxha_liste' ) ) { foreach ( mxha_liste() as $a ) { $o[ (string) $a['name'] ] = trim( (string) preg_split( '/[;,] Gewissheit/u', (string) $a['ke'] )[0] ); } } // seit 1.887.0 die 12 Hauptaspekte
	return $o; }
// Ein Tag: Stimmung, Stärke, Oberaspekt (Marke vor altem Hintergrund-Eintrag)
function mxln_zyt_tag( $dat, $marken, $e ) {
	$k = $marken[ $dat ] ?? null;
	if ( $k && 2 === $k['s'] && '' !== $k['t'] ) { return array( 'm' => $k['t'], 'st' => $k['st'], 'oa' => $k['oa'], 'ok' => 0, 'gp' => (int) ( $k['gp'] ?? 0 ), 'gv' => (int) ( $k['gv'] ?? 0 ) ); }
	if ( $k && 1 === $k['s'] ) { return array( 'm' => '', 'st' => '', 'oa' => '', 'ok' => 1 ); }
	$f = (array) ( $e[ $dat ]['f'] ?? array() ); $w = array_values( array_filter( array_map( 'strval', (array) ( $f['zy_hg'] ?? array() ) ) ) );
	if ( ! $w ) { return array( 'm' => '', 'st' => '', 'oa' => '', 'ok' => 0 ); }
	$sv = $f['zy_hgs'] ?? ''; $st = is_numeric( $sv ) ? ( (int) $sv >= 4 ? 'Stark' : ( 3 === (int) $sv ? 'Mittel' : 'Leicht' ) ) : (string) $sv;
	return array( 'm' => implode( ', ', $w ), 'st' => $st, 'oa' => mxln_zy_hg_aspekt( $w[0] ), 'ok' => 0 );
}
// Alle Zyklen („Monate“) mit Start und Ende, neuester zuerst
function mxln_zyt_zyklen( $s ) {
	$z = array_values( array_unique( array_map( 'strval', (array) ( $s['zyk'] ?? array() ) ) ) ); sort( $z ); $o = array(); $mon = array( 1 => 'Jan', 2 => 'Feb', 3 => 'Mär', 4 => 'Apr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Dez' );
	foreach ( $z as $i => $a ) {
		$t = strtotime( $a . ' 12:00:00 UTC' ); if ( ! $t ) { continue; }
		$len = isset( $z[ $i + 1 ] ) ? (int) round( ( strtotime( $z[ $i + 1 ] . ' 12:00:00 UTC' ) - $t ) / DAY_IN_SECONDS ) : 0;
		$o[] = array( 'a' => $a, 'len' => $len, 'l' => 'Zyklus ab ' . (int) gmdate( 'j', $t ) . '. ' . $mon[ (int) gmdate( 'n', $t ) ] . ' ' . gmdate( 'Y', $t ) );
	}
	return array_reverse( $o );
}
function mxln_zyt_farben() { return array( 'Der Wütende' => '#c26a5f', 'Der Ängstliche' => '#c9a24f', 'Der Optimist' => '#7fb27a', 'Der Pessimist' => '#6f86a8', 'Der Tollpatsch' => '#b79a7c', 'Der Verliebte' => '#d08aa3', 'Der Streber' => '#5f9ea0', 'Der Clown' => '#e0a05a', 'Der Schüchterne' => '#9b8fb8', 'Der Lügner' => '#8f8f8f', 'Der Helfer' => '#79b8a3', 'Der Kontrollierende' => '#a0736b', 'Der Müde' => '#8a97a6', 'Das Kind' => '#e0a7a0', 'Die Chef-Rolle' => '#7a6a58', 'Die Partner-Rolle' => '#c98f6d',
		'Ängstlicher Aspekt' => '#c9a24f', 'Wütender Aspekt' => '#c26a5f', 'Selbstmitleidiger Aspekt' => '#e0a7a0', 'Depressiver Aspekt' => '#6f86a8', 'Liebevoller Aspekt' => '#d08aa3', 'Fleißiger / Leistungs-Aspekt' => '#5f9ea0',
		'Fauler / Vermeidender Aspekt' => '#8a97a6', 'Tollpatschiger / Unsicherer Aspekt' => '#9b8fb8', 'Spielerischer / Leichter Aspekt' => '#7fb27a', 'Intellektueller Aspekt' => '#7a6a58', 'Eitler / Selbstwert-Aspekt' => '#c98f6d', 'Kritischer / Urteils-Aspekt' => '#8f8f8f' ); }
// Tabelle eines Zyklus + Vergleich der letzten Zyklen
function mxln_zyt_auswertung( $uid, $start ) {
	$s = function_exists( 'mxtb_set' ) ? mxtb_set() : array(); $zy = mxln_zyt_zyklen( $s ); $e = (array) mxtb_eintraege(); $mk = mxln_zyt_marken( $uid ); $heute = mxln_tag(); $mon = array(); $vg = array();
	$sel = null; foreach ( $zy as $c ) { if ( $c['a'] === $start ) { $sel = $c; } } if ( ! $sel && $zy ) { $sel = $zy[0]; }
	if ( ! $sel ) { return array( 'cycles' => array(), 'rows' => array(), 'vg' => array(), 'ins' => array(), 'pal' => mxln_zyt_farben(), 'gp' => mxln_zyt_gegenpole() ); }
	$std = mxln_zyt_std();
	$bau = function ( $c ) use ( $e, $mk, $heute ) {
		$len = $c['len'] ? $c['len'] : ( ( $ph = mxtb_phase( $heute ) ) && (string) $ph['start'] === $c['a'] ? (int) $ph['len'] : 28 ); $len = max( 15, min( 60, $len ) ); $r = array();
		for ( $d = 1; $d <= $len; $d++ ) { $dat = mxln_plus( $c['a'], $d - 1 ); if ( $dat > $heute ) { break; } $x = mxln_zyt_tag( $dat, $mk, $e ); $x['d'] = $d; $x['dat'] = $dat; $r[] = $x; }
		return array( $len, $r );
	};
	list( $len, $rows ) = $bau( $sel ); $ph = mxtb_phase( $sel['a'] ); $pz = array();
	$cur = mxln_zyt_zeilen( $sel['a'] ); foreach ( $cur['z'] as $q ) { $pz[ $q['d'] ] = array( $q['l'], $q['p'] ); }
	foreach ( $rows as $i => $x ) { $rows[ $i ]['l'] = $pz[ $x['d'] ][0] ?? ''; $rows[ $i ]['p'] = $pz[ $x['d'] ][1] ?? ''; }
	// Vergleich: die letzten 6 Zyklen
	$ds = array(); $tag_n = array(); $tag_st = array(); $anz = array(); $tage_abw = array(); $n = 0;
	foreach ( array_slice( $zy, 0, 6 ) as $c ) {
		list( $l2, $r2 ) = $bau( $c ); $cells = array(); $abw = 0; $as_c = array();
		foreach ( $r2 as $x ) {
			$sv = array( 'Leicht' => 1, 'Mittel' => 2, 'Stark' => 3 )[ $x['st'] ] ?? ( '' !== $x['m'] ? 1 : 0 );
			$cells[ $x['d'] ] = array( 'a' => $x['oa'], 's' => $sv, 'o' => $x['ok'], 'm' => $x['m'] );
			if ( '' !== $x['m'] ) { $abw++; if ( '' !== $x['oa'] ) { $as_c[ $x['oa'] ] = 1; $ds[ $x['oa'] ][] = array( $c['a'], $x['d'] ); } $tag_n[ $x['d'] ] = ( $tag_n[ $x['d'] ] ?? 0 ) + 1; $tag_st[ $x['d'] ] = ( $tag_st[ $x['d'] ] ?? 0 ) + $sv; }
		}
		$g1 = 0; $gn = 0; $ga = 0; $gs = 0; foreach ( $r2 as $x ) { if ( '' !== $x['oa'] ) { $ga++; } if ( 1 === (int) ( $x['gp'] ?? 0 ) ) { $gn++; $gs += (int) ( $x['gv'] ?? 0 ); $wt = (int) $x['d'] + (int) ( $x['gv'] ?? 0 ); if ( ! $g1 || $wt < $g1 ) { $g1 = $wt; } } }
		$vg[] = array( 'l' => $c['l'], 'len' => $l2, 'c' => (object) $cells, 'abw' => $abw, 'g1' => $g1, 'gn' => $gn, 'ga' => $ga, 'gd' => $gn ? round( $gs / $gn, 1 ) : null ); // Gegenpol: ab welchem Zyklustag geschafft, an wie vielen Tagen, Tage mit Aspekt $tage_abw[] = $abw; foreach ( $as_c as $a => $_ ) { $anz[ $a ] = ( $anz[ $a ] ?? 0 ) + 1; }
		if ( $r2 ) { $n++; }
	}
	$ins = array();
	if ( $anz ) {
		arsort( $anz ); $a = array_key_first( $anz ); $tg = array(); foreach ( $ds[ $a ] as $q ) { $tg[] = $q[1]; } sort( $tg );
		$ins[] = $a . ' zeigte sich in ' . $anz[ $a ] . ' von ' . count( $vg ) . ' Zyklen' . ( count( $tg ) > 1 ? ', meist um Tag ' . $tg[ (int) floor( count( $tg ) / 4 ) ] . ' bis ' . $tg[ (int) floor( 3 * ( count( $tg ) - 1 ) / 4 ) ] : ' (Tag ' . $tg[0] . ')' ) . '.';
	}
	if ( $tag_n ) { $b = 0; $bd = 0; foreach ( $tag_n as $d => $c2 ) { $av = $tag_st[ $d ] / $c2; if ( $av > $b || ( $av === $b && $c2 > ( $tag_n[ $bd ] ?? 0 ) ) ) { $b = $av; $bd = $d; } } $ins[] = 'Am stärksten war die Stimmung im Schnitt an Zyklustag ' . $bd . ' (' . ( $b >= 2.5 ? 'stark' : ( $b >= 1.5 ? 'mittel' : 'leicht' ) ) . ').'; }
	if ( count( $tage_abw ) >= 2 ) { $ins[] = 'Tage mit abweichender Stimmung: ' . $tage_abw[0] . ' in diesem Zyklus, ' . $tage_abw[1] . ' im Zyklus davor.'; }
	$g1 = 0; $gn = 0; foreach ( $rows as $x ) { if ( 1 === (int) ( $x['gp'] ?? 0 ) ) { $gn++; $wt = (int) $x['d'] + (int) ( $x['gv'] ?? 0 ); if ( ! $g1 || $wt < $g1 ) { $g1 = $wt; } } }
	return array( 'cycles' => $zy, 'sel' => $sel['a'], 'len' => $len, 'rows' => $rows, 'g1' => $g1, 'gn' => $gn, 'vg' => $vg, 'ins' => $ins, 'pal' => mxln_zyt_farben(), 'gp' => mxln_zyt_gegenpole(), 'nz' => count( $zy ) );
}
// Zyklus: Phase als kurzer Text, dazu die vier Schalter für den Tag
function mxln_bt_zyklus( $tag ) {
	if ( ! function_exists( 'mxtb_ein' ) || ! mxtb_ein( 'zyklus' ) ) { return null; } $s = mxtb_set(); $ph = function_exists( 'mxtb_phase' ) ? mxtb_phase( $tag, $s ) : null;
	return array( 'inf' => mxln_zyklus_info( $tag, $s ), 'txt' => $ph && function_exists( 'mxtb_zyklus_text' ) ? wp_kses( mxtb_zyklus_text( $ph ), array( 'b' => array(), 'br' => array() ) ) : '', 'kurz' => mxln_zyklus( $tag ),
		'hn' => ( $tag === current_time( 'Y-m-d' ) && function_exists( 'mxci_hn' ) && in_array( 'zy', mxci_hn( get_current_user_id() ), true ) ) ? 1 : 0, 'start' => in_array( $tag, $s['zyk'], true ) ? 1 : 0, 'ende' => in_array( $tag, $s['pe'], true ) ? 1 : 0, 'ov' => in_array( $tag, $s['ov'], true ) ? 1 : 0, 'in' => in_array( $tag, $s['in'], true ) ? 1 : 0 );
}
function mxln_bt_zyk_save( $tag ) {
	$was = sanitize_key( wp_unslash( $_POST['was'] ?? '' ) ); $an = ! empty( $_POST['an'] ) ? 1 : 0; $map = array( 'start' => 'zyk', 'ende' => 'pe', 'ov' => 'ov', 'in' => 'in' );
	if ( ! isset( $map[ $was ] ) || ! function_exists( 'mxtb_ein' ) || ! mxtb_ein( 'zyklus' ) ) { return 'Das hat nicht geklappt.'; }
	$s = mxtb_set(); $z = $s[ $map[ $was ] ]; $ist = in_array( $tag, $z, true );
	if ( $an && ! $ist ) { $z[] = $tag; } elseif ( ! $an && $ist ) { $z = array_values( array_diff( $z, array( $tag ) ) ); }
	sort( $z ); $s[ $map[ $was ] ] = array_slice( array_values( array_unique( $z ) ), -400 ); mxtb_set_save( $s ); return '';
}
// Sport: Einträge des Tages (gleiches Format wie im bisherigen Logbuch: sp_m mit z, a, m, kc, nt)
function mxln_sport_liste( $x ) {
	$o = array(); foreach ( array_values( (array) ( $x['f']['sp_m'] ?? array() ) ) as $i => $z ) { if ( is_array( $z ) ) { $o[] = array( 'i' => $i, 'a' => (string) ( $z['a'] ?? '' ), 'm' => (int) ( $z['m'] ?? 0 ), 'kc' => (int) ( $z['kc'] ?? 0 ) ); } }
	return $o;
}
function mxln_sport_setzen( $x, $m ) {
	$m = array_values( $m );
	if ( $m ) { $x['f']['sp_m'] = $m; $x['f']['sp_art'] = array_values( array_unique( array_filter( array_map( function ( $z ) { return is_array( $z ) ? (string) ( $z['a'] ?? '' ) : ''; }, $m ) ) ) ); }
	else { unset( $x['f']['sp_m'], $x['f']['sp_art'] ); }
	return $x;
}
function mxln_sport_edit( $tag ) {
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) );
	if ( 'sdel' === $o ) {
		$i = (int) ( $_POST['i'] ?? -1 );
		mxln_tag_aendern( $tag, function ( $x ) use ( $i ) { $m = array_values( (array) ( $x['f']['sp_m'] ?? array() ) ); if ( isset( $m[ $i ] ) ) { array_splice( $m, $i, 1 ); } return mxln_sport_setzen( $x, $m ); } );
		return '';
	}
	$a = mxln_len( trim( sanitize_text_field( wp_unslash( $_POST['a'] ?? '' ) ) ), 60 ); $m = (int) ( $_POST['m'] ?? 0 ); $kc = (int) ( $_POST['kc'] ?? 0 );
	if ( '' === $a ) { return 'Bitte wähle die Art.'; } if ( $m < 1 || $m > 600 ) { return 'Bitte gib die Dauer in Minuten an.'; } if ( $kc < 0 || $kc > 5000 ) { $kc = 0; }
	$z = mxln_slot_jetzt(); if ( ! isset( mxln_slots()[ $z ] ) ) { $z = 'mittag'; }
	mxln_tag_aendern( $tag, function ( $x ) use ( $a, $m, $kc, $z ) { $l = array_values( (array) ( $x['f']['sp_m'] ?? array() ) ); if ( count( $l ) >= 20 ) { return $x; } $l[] = array( 'z' => $z, 'a' => $a, 'm' => $m, 'kc' => $kc > 0 ? $kc : '', 'nt' => '' ); return mxln_sport_setzen( $x, $l ); } );
	return '';
}
// Ein Feld eines Bausteins setzen (Tippen = sofort speichern)
function mxln_bt_save( $tag ) {
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); $sl = sanitize_key( wp_unslash( $_POST['slot'] ?? '' ) ); $fl = null;
	foreach ( mxln_bt_def() as $b ) { foreach ( $b['f'] as $f ) { if ( $f['k'] === $k ) { $fl = $f; } } }
	if ( ! $fl ) { return 'Das hat nicht geklappt.'; }
	if ( $fl['s'] && ! isset( mxln_slots()[ $sl ] ) ) { return 'Bitte tippe eine Tageszeit an.'; }
	$roh = wp_unslash( $_POST['v'] ?? '' ); $v = '';
	if ( 'chips' === $fl['t'] && ! empty( $fl['art'] ) && function_exists( 'mxtp_liste_sauber' ) ) { $v = mxtp_liste_sauber( $fl['art'], (array) $roh, 25 ); } // getippt: jedes Wort ist erlaubt und wird einsortiert
	elseif ( 'chips' === $fl['t'] ) {
		$v = array(); $neu = array(); $frei = ( 'zy_hg' === $k ); // eigene Stimmungen sind nur bei „Im Hintergrund da“ erlaubt
		foreach ( (array) $roh as $r ) { $r = $frei ? mb_substr( trim( sanitize_text_field( (string) $r ) ), 0, 30 ) : sanitize_text_field( (string) $r ); if ( '' === $r || in_array( $r, $v, true ) ) { continue; } if ( in_array( $r, $fl['o'], true ) ) { $v[] = $r; } elseif ( $frei && count( $fl['o'] ) < 40 ) { $v[] = $r; $neu[] = $r; } }
		$v = array_slice( $v, 0, 25 );
		if ( $neu && function_exists( 'mxtb_set' ) && function_exists( 'mxtb_liste_erweitern' ) && function_exists( 'mxtb_set_save' ) ) { $ss = mxtb_set(); mxtb_liste_erweitern( $ss, $k, $fl['o'], $neu ); mxtb_set_save( $ss ); }
	}
	elseif ( 'wahl' === $fl['t'] ) { $r = sanitize_text_field( is_array( $roh ) ? '' : (string) $roh ); $v = in_array( $r, $fl['o'], true ) ? $r : ''; }
	elseif ( 'skala' === $fl['t'] ) { $n = (int) ( is_array( $roh ) ? 0 : $roh ); $v = $n >= 1 && $n <= 5 ? $n : 0; }
	else { $v = mxln_len( trim( str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( is_array( $roh ) ? '' : (string) $roh ) ) ), 2000 ); }
	$key = $fl['s'] ? $k . '_' . $sl : $k; $typ = $fl['t'];
	mxln_tag_aendern( $tag, function ( $x ) use ( $key, $v, $k, $fl, $typ ) {
		if ( '' === $v || 0 === $v || array() === $v ) { unset( $x['f'][ $key ] ); } else { $x['f'][ $key ] = $v; }
		if ( $fl['s'] ) { // Wert des Tages aus den Tageszeiten ableiten
			$vals = array(); $alle = array();
			foreach ( array( 'morgen', 'mittag', 'abend', 'ganz' ) as $sk ) { $w = $x['f'][ $k . '_' . $sk ] ?? null; if ( null !== $w && '' !== $w && array() !== $w ) { $vals[] = $w; if ( 'chips' === $typ ) { $alle = array_merge( $alle, (array) $w ); } } }
			if ( $vals ) { $x['f'][ $k ] = 'skala' === $typ ? (int) round( array_sum( $vals ) / count( $vals ) ) : ( 'chips' === $typ ? array_values( array_unique( $alle ) ) : implode( "\n", $vals ) ); } else { unset( $x['f'][ $k ] ); }
		}
		return $x;
	} );
	if ( in_array( $k, array( 'ko_dauer', 'ko_schlaf' ), true ) && ( '' === $v || 0 === $v ) && function_exists( 'mxsz_setzen' ) ) { mxsz_setzen( get_current_user_id(), $tag, array( 'ko_dauer' === $k ? 'dauer' : 'erholt' => '' ) ); } // hier ausdrücklich weggenommen: gilt auch für Mein Tag und den Traum
	return '';
}
// Kacheln unter „Heute“: Essen & Supplemente, Zyklus, Körper, Beziehung, Sport mit kurzem Stand
function mxln_bt_kacheln( $x, $tag ) {
	if ( ! function_exists( 'mxtb_ein' ) ) { return array(); } $s = mxtb_set(); $f = (array) ( $x['f'] ?? array() ); $o = array();
	if ( mxtb_ein( 'ernaehrung', $s ) || mxtb_ein( 'mittel', $s ) ) {
		$m = 0; foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) { if ( is_array( $z ) ) { $m++; } } $su = 0; foreach ( (array) ( $f['mi_z'] ?? array() ) as $l ) { $su += count( (array) $l ); }
		$t = array(); if ( $m ) { $t[] = $m . ( 1 === $m ? ' Mahlzeit' : ' Mahlzeiten' ); } if ( $su ) { $t[] = $su . ( 1 === $su ? ' Supplement' : ' Supplemente' ); }
		$o[] = array( 'id' => 'essen', 'i' => '🍽️', 't' => 'Ernährung und Supplemente', 's' => $t ? implode( ' · ', $t ) : 'Noch nichts', 'ok' => (bool) $t, 'u' => mxln_url( array( 'p' => 'essen' ) ) );
	}
	$w = mxln_bt_werte( $x );
	foreach ( mxln_bt_def() as $id => $b ) {
		$ok = false; foreach ( $b['f'] as $fl ) { foreach ( $fl['s'] ? array_keys( mxln_slots() ) : array( '' ) as $sl ) { if ( isset( $w[ $fl['k'] . ( '' === $sl ? '' : '_' . $sl ) ] ) ) { $ok = true; } } }
		$st = $ok ? '✓ eingetragen' : 'Noch nichts';
		if ( 'zyklus' === $id ) { $zy = mxln_bt_zyklus( $tag ); if ( $zy && $zy['kurz'] ) { $st = $zy['kurz']; $ok = true; } elseif ( $zy && ( $zy['start'] || $zy['ende'] || $zy['ov'] || $zy['in'] ) ) { $ok = true; $st = '✓ eingetragen'; } elseif ( $zy && ! empty( $zy['hn'] ) ) { $ok = true; $st = '✓ heute nichts Besonderes'; } }
		if ( 'sport' === $id ) { $sl2 = mxln_sport_liste( $x ); $ok = (bool) $sl2; $mi = 0; foreach ( $sl2 as $q ) { $mi += $q['m']; } $st = $ok ? count( $sl2 ) . ' × · ' . $mi . ' Min.' : 'Noch nichts'; }
		$o[] = array( 'id' => $id, 'i' => $b['i'], 't' => $b['t'], 's' => $st, 'ok' => $ok );
	}
	return $o;
}
// Unterseite „Ernährung und Supplemente“ (das bestehende, von selbst speichernde Fenster aus includes/essen-mittel.php, hier im Rahmen des neuen Logbuchs)
function mxln_essen_html( $uid ) {
	$s = mxtb_set(); $tag = mxln_tag(); $d = isset( $_GET['d'] ) ? mxln_datum_ok( wp_unslash( $_GET['d'] ) ) : ''; if ( '' === $d ) { $d = $tag; }
	$zur = '<a class="mxln-zur" href="' . esc_url( mxln_url() ) . '">‹ Logbuch</a>';
	$h = mxln_css() . '<div class="mxln mxln-sub" id="mxln-sub"><div class="mxln-kopf">' . $zur . '<h2>🍽️ Ernährung und Supplemente</h2></div>';
	if ( ! function_exists( 'mxes_html' ) || ! ( mxtb_ein( 'ernaehrung', $s ) || mxtb_ein( 'mittel', $s ) ) ) {
		return $h . '<div class="mxln-karte"><p style="margin:0">Dieser Bereich ist in den Logbuch-Einstellungen ausgeschaltet. Du kannst ihn dort mit einem Tipp einschalten.</p><p style="margin:10px 0 0"><a class="mxln-gh mxln-lnk" href="' . esc_url( mxln_url( array( 'v' => 'einst' ) ) ) . '">⚙️ Einstellungen</a></p></div></div>';
	}
	$e = mxtb_eintraege(); $f = isset( $e[ $d ]['f'] ) && is_array( $e[ $d ]['f'] ) ? $e[ $d ]['f'] : array();
	$vor = mxln_plus( $d, -1 ); $nach = mxln_plus( $d, 1 ); $heute = $d === $tag;
	$ziel = mxln_url( array( 'p' => 'essen', 'd' => '__D__' ) );
	$nav = '<div class="mxln-dn"><a class="mxln-dnb" href="' . esc_url( mxln_url( array( 'p' => 'essen', 'd' => $vor ) ) ) . '" aria-label="Tag davor">‹</a><input type="date" class="mxln-di" max="' . esc_attr( $tag ) . '" value="' . esc_attr( $d ) . '" aria-label="Datum wählen" onchange="if(this.value){location.href=' . esc_attr( wp_json_encode( $ziel ) ) . '.replace(\'__D__\',this.value)}">'
		. ( $nach <= $tag ? '<a class="mxln-dnb" href="' . esc_url( mxln_url( array( 'p' => 'essen', 'd' => $nach ) ) ) . '" aria-label="Tag danach">›</a>' : '<span class="mxln-dnb zu">›</span>' ) . '</div>';
	// Aus dem Check-in: ?mz=0|1|2 springt zur Mahlzeit (Frühstück, Mittag, Abendbrot) und setzt den Cursor ins Feld, ?mz=s öffnet die Supplemente
	$mz = isset( $_GET['mz'] ) ? sanitize_key( wp_unslash( $_GET['mz'] ) ) : ''; $js = '';
	if ( in_array( $mz, array( '0', '1', '2', 's', 'sn' ), true ) ) {
		$js = '<script>(function(){var m=' . wp_json_encode( $mz ) . ',n=0,t=setInterval(function(){n++;var w=document.querySelector(".mxes");if(!w){if(n>40)clearInterval(t);return}clearInterval(t);'
			. 'if(m==="sn"){var sb=w.querySelector(".mxes-sn");if(sb){sb.click();try{sb.scrollIntoView({block:"center"})}catch(e){}}return}if(m==="s"){var tb=[].filter.call(w.querySelectorAll(".mxes-tabs button"),function(b){return /Supplement/i.test(b.textContent)})[0];if(tb)tb.click();return}'
			. 'var h=w.querySelector("input[type=hidden][name$=\\"[k]\\"][value=\\""+m+"\\"]"),ml=h&&h.closest(".mxes-ml");if(!ml)return;try{ml.scrollIntoView({block:"center"})}catch(e){}var i=ml.querySelector(".mxlm-n");if(i){try{i.focus({preventScroll:true})}catch(e){}}},250)})();</script>';
	}
	return $h . $nav . '<div class="mxtb mxln-essen">' . mxes_html( $f, $s, $d ) . '</div>' . $js . '</div>';
}
// Daily (Tägliche Praxis): automatische Werte (nur lesen), Abhaken und Zählen wie bisher
function mxln_daily_liste( $s ) {
	if ( ! function_exists( 'mxtb_bausteine' ) || ! function_exists( 'mxtb_liste' ) ) { return array(); } $bb = mxtb_bausteine();
	return isset( $bb['praxis'] ) ? array_values( array_map( 'strval', (array) mxtb_liste( 'pr_tun', $bb['praxis'][3]['pr_tun'][2], $s ) ) ) : array();
}
function mxln_daily( $x, $tag ) {
	if ( ! function_exists( 'mxtb_ein' ) || ! function_exists( 'mxtb_pr_auto_werte' ) ) { return array(); }
	$s = mxtb_set(); $f = (array) ( $x['f'] ?? array() ); $sel = (array) ( $f['pr_tun'] ?? array() ); $cn = isset( $f['pr_n'] ) && is_array( $f['pr_n'] ) ? $f['pr_n'] : array(); $al = mxtb_pr_auto_alle(); $skip = array(); $auto = array(); $li = array();
	$off = array_map( 'strval', (array) ( $s['dyoff'] ?? array() ) ); $aus = array();
	foreach ( mxtb_pr_auto_werte( $s, $tag ) as $sl => $w ) { $skip = array_merge( $skip, $al[ $sl ][2] ); if ( in_array( (string) $sl, $off, true ) ) { $aus[] = array( 'sl' => (string) $sl, 'i' => $w['icon'], 't' => $w['name'] ); continue; } $auto[] = array( 'sl' => (string) $sl, 'i' => $w['icon'], 't' => $w['name'], 'n' => (int) $w['n'], 'g' => (int) $w['g'], 'm' => $w['min'] ? 1 : 0, 'ok' => ( $w['g'] > 0 ? $w['n'] >= $w['g'] : $w['n'] > 0 ) ? 1 : 0 ); }
	foreach ( mxln_daily_liste( $s ) as $nm ) {
		if ( in_array( mb_strtolower( $nm ), $skip, true ) ) { continue; } $g = (int) ( $s['prx'][ $nm ] ?? 0 );
		if ( $g >= 2 ) { $c = (int) ( $cn[ $nm ] ?? 0 ); $li[] = array( 't' => $nm, 'g' => $g, 'c' => $c, 'ok' => $c >= $g ? 1 : 0 ); } else { $li[] = array( 't' => $nm, 'g' => 0, 'c' => 0, 'ok' => in_array( $nm, $sel, true ) ? 1 : 0 ); }
	}
	return array( 'auto' => $auto, 'liste' => $li, 'aus' => $aus );
}
function mxln_daily_save( $tag ) {
	if ( ! function_exists( 'mxtb_ein' ) ) { return 'Das hat nicht geklappt.'; } $s = mxtb_set();
	$nm = sanitize_text_field( wp_unslash( $_POST['nm'] ?? '' ) ); $v = max( 0, min( 999, (int) ( $_POST['v'] ?? 0 ) ) );
	if ( ! in_array( $nm, mxln_daily_liste( $s ), true ) ) { return 'Das hat nicht geklappt.'; } $g = (int) ( $s['prx'][ $nm ] ?? 0 );
	mxln_tag_aendern( $tag, function ( $x ) use ( $nm, $v, $g ) {
		$pt = array_values( array_diff( (array) ( $x['f']['pr_tun'] ?? array() ), array( $nm ) ) ); $pn = isset( $x['f']['pr_n'] ) && is_array( $x['f']['pr_n'] ) ? $x['f']['pr_n'] : array();
		if ( $g >= 2 ) { if ( $v > 0 ) { $pn[ $nm ] = $v; } else { unset( $pn[ $nm ] ); } if ( $v >= $g ) { $pt[] = $nm; } }
		elseif ( $v > 0 ) { $pt[] = $nm; }
		if ( $pt ) { $x['f']['pr_tun'] = array_values( array_unique( $pt ) ); } else { unset( $x['f']['pr_tun'] ); } if ( $pn ) { $x['f']['pr_n'] = $pn; } else { unset( $x['f']['pr_n'] ); }
		return $x;
	} );
	return '';
}
function mxln_daily_edit() {
	if ( ! function_exists( 'mxtb_set_save' ) ) { return 'Das hat nicht geklappt.'; } $s = mxtb_set();
	if ( ! in_array( 'praxis', $s['an'], true ) ) { $s['an'][] = 'praxis'; }
	$li = mxln_daily_liste( $s ); $o = sanitize_key( $_POST['o'] ?? '' ); $prx = (array) ( $s['prx'] ?? array() );
	if ( 'dauto' === $o ) { // seit 1.897.7: automatische Punkte (Meditieren, Atmen, Zähler) in der Daily-Karte aus- und wieder einblenden, die Zähler selbst bleiben unberührt
		$sl = sanitize_key( $_POST['nm'] ?? '' ); if ( ! function_exists( 'mxtb_pr_auto_alle' ) || ! isset( mxtb_pr_auto_alle()[ $sl ] ) ) { return 'Das hat nicht geklappt.'; }
		$off = array_map( 'strval', (array) ( $s['dyoff'] ?? array() ) ); $off = array_values( array_diff( $off, array( $sl ) ) ); if ( ! empty( $_POST['v'] ) ) { $off[] = $sl; }
		$s['dyoff'] = array_values( array_unique( $off ) ); mxtb_set_save( $s ); return '';
	}
	if ( 'dadd' === $o ) {
		$g = max( 0, min( 99, (int) ( $_POST['g'] ?? 0 ) ) );
		foreach ( mxtb_liste_aus_text( wp_unslash( $_POST['nm'] ?? '' ), 10 ) as $a ) { if ( ! in_array( $a, $li, true ) ) { $li[] = $a; if ( $g >= 2 ) { $prx[ $a ] = $g; } } }
	} elseif ( 'dziel' === $o ) {
		$nm = sanitize_text_field( wp_unslash( $_POST['nm'] ?? '' ) ); $g = max( 0, min( 99, (int) ( $_POST['g'] ?? 0 ) ) ); if ( ! in_array( $nm, $li, true ) ) { return 'Das hat nicht geklappt.'; }
		if ( $g >= 2 ) { $prx[ $nm ] = $g; } else { unset( $prx[ $nm ] ); }
	} else {
		$nm = sanitize_text_field( wp_unslash( $_POST['nm'] ?? '' ) ); $li = array_values( array_diff( $li, array( $nm ) ) ); unset( $prx[ $nm ] );
	}
	$s['l']['pr_tun'] = array_slice( $li, 0, 60 ); $s['prx'] = $prx; mxtb_set_save( $s ); return '';
}
// 52-Wochen-Programm: heutiger Journaleintrag zur aktuellen Woche
function mxln_woche( $uid ) {
	if ( ! function_exists( 'mxco_stand' ) || ! function_exists( 'mxco_weeks' ) ) { return (object) array(); }
	$st = mxco_stand( $uid ); $wk = mxco_weeks(); $w = min( count( $st ), count( $wk ) ); if ( $w < 1 || ! isset( $wk[ $w ] ) ) { return (object) array(); }
	global $wpdb; $r = $wpdb->get_row( $wpdb->prepare( 'SELECT text, geteilt FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND woche=%d AND tag=%s', $uid, $w, mxco_heute( $uid ) ) );
	return array( 'w' => $w, 't' => (string) $wk[ $w ]['titel'], 'tx' => $r ? (string) $r->text : '', 'ge' => ( $r && $r->geteilt ) ? 1 : 0, 'ok' => $r ? 1 : 0, 'sh' => function_exists( 'mxco_teilen_std' ) && mxco_teilen_std() ? 1 : 0 );
}
function mxln_woche_save( $uid ) {
	if ( ! function_exists( 'mxco_stand' ) ) { return 'Das hat nicht geklappt.'; } $st = mxco_stand( $uid ); $w = (int) ( $_POST['w'] ?? 0 );
	if ( ! $st || $w < 1 || $w > count( $st ) ) { return 'Das hat nicht geklappt.'; }
	$tx = trim( sanitize_textarea_field( wp_unslash( $_POST['tx'] ?? '' ) ) ); $tx = mb_substr( $tx, 0, 5000 ); if ( '' === $tx ) { return 'Bitte schreib zuerst etwas.'; }
	if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid ) ) { return 'Bitte warte kurz.'; }
	global $wpdb; $t = mxco_t( 'eintrag' ); $ge = empty( $_POST['ge'] ) ? 0 : 1; $tag = mxco_heute( $uid );
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND woche=%d AND tag=%s", $uid, $w, $tag ) );
	if ( $id ) { $wpdb->update( $t, array( 'text' => $tx, 'geteilt' => $ge ), array( 'id' => $id ), array( '%s', '%d' ), array( '%d' ) ); }
	else { $wpdb->insert( $t, array( 'user_id' => $uid, 'woche' => $w, 'tag' => $tag, 'text' => $tx, 'geteilt' => $ge, 'datum' => current_time( 'mysql' ) ), array( '%d', '%d', '%s', '%s', '%d', '%s' ) ); }
	do_action( 'mxco_gespeichert', $uid ); return '';
}
// Mein tragender Satz (seit 1.516.0 auch im Logbuch): der aktive Satz mit Resttagen, die gewählte Dauer und Sätze zum Übernehmen
// (neue Sätze und stärkende Sätze aus den Glaubenssätzen der Selbsterkenntnis, dazu die schon gesammelten tragenden Sätze).
function mxln_satz( $uid ) {
	if ( ! function_exists( 'mxen_wsatz' ) || ! function_exists( 'mxen_wsatz_setzen' ) || ! function_exists( 'mxen_wsatz_tage' ) || ! function_exists( 'mxen_wsatz_tage_wahl' ) ) { return null; }
	$w = mxen_wsatz( true ); $gs = array(); $da = array();
	$dazu = function ( $t ) use ( &$gs, &$da ) { $t = trim( (string) preg_replace( '/\s+/u', ' ', (string) $t ) ); $k = mb_strtolower( $t ); if ( mb_strlen( $t ) < 3 || isset( $da[ $k ] ) || count( $gs ) >= 40 ) { return; } $da[ $k ] = 1; $gs[] = mxln_len( $t, 300 ); };
	if ( function_exists( 'mxbo_liste' ) ) { foreach ( array_reverse( array_values( (array) mxbo_liste( 'mxbo_gs' ) ) ) as $g ) { if ( ! is_array( $g ) ) { continue; } $dazu( $g['n'] ?? '' ); if ( 'pos' === ( $g['pol'] ?? '' ) ) { $dazu( $g['t'] ?? '' ); } } }
	// seit 1.525.0: keine Sätze aus Meine Entwicklung (Mentor Portal) mehr, nur die eigenen Glaubenssätze aus der Selbsterkenntnis
	$wahl = array(); foreach ( mxen_wsatz_tage_wahl() as $k => $l ) { $wahl[] = array( (int) $k, (string) $l ); }
	$zw = array(); if ( function_exists( 'mxen_satz_ziel_wahl' ) ) { foreach ( mxen_satz_ziel_wahl() as $k => $l ) { $zw[] = array( (int) $k, (string) $l ); } } // wie oft am Tag (seit 1.524.0)
	return array( 't' => $w ? (string) $w['t'] : '', 'rest' => $w ? (int) $w['rest'] : 0, 'tg' => (int) mxen_wsatz_tage(), 'wahl' => $wahl, 'gs' => $gs, 'zl' => function_exists( 'mxen_satz_ziel' ) ? (int) mxen_satz_ziel() : 0, 'zw' => $zw, 'n' => function_exists( 'mxen_satz_n' ) ? (int) mxen_satz_n() : 0 );
}
function mxln_heute( $uid, $tag = '' ) {
	$tag = '' !== $tag ? $tag : mxln_tag(); $e = mxtb_eintraege(); $g = mxtg_daten( $uid ); $x = (array) ( $e[ $tag ] ?? array() ); $gt = (array) ( $g[ $tag ] ?? array() ); $q = mxln_frage( $tag ); $ant = null; $lb = array();
	foreach ( mxln_tb_tag( $tag, $x ) as $en ) { if ( '' !== $en['q'] && null === $ant ) { $ant = array( 'id' => $en['id'], 'q' => $en['q'], 'a' => $en['tx'] ); } }
	$lalt = array(); foreach ( mxln_lichtblicke( $uid, $e, 80 ) as $l ) { if ( $l['d'] === $tag ) { $lb[] = $l['t']; } elseif ( $l['d'] < $tag ) { $lalt[] = $l; } }
	$lba = null; if ( $lalt ) { $l = $lalt[ abs( crc32( $tag . $uid ) ) % count( $lalt ) ]; $lba = array( 'd' => function_exists( 'mxln_dlabel' ) ? mxln_dlabel( $l['d'] ) : $l['d'], 't' => $l['t'] ); } // ein früherer Lichtblick aus dem Glas, je Tag ein anderer
	$werte = mxln_werte( $e, $g, mxln_plus( $tag, -60 ) ); $xs = mxln_x_stand( mxln_x( $uid )['akt'], $werte, $tag );
	return array( 'tag' => $tag, 'heute' => mxln_tag(), 'dl' => mxln_dlang( $tag ), 'slot' => mxln_slot_jetzt(), 'c' => mxln_checks( $x, $gt ), 'tb' => mxln_tb_tag( $tag, $x ), 'frage' => $ant ?: array( 'id' => '', 'q' => $q, 'a' => '' ),
		'lb' => $lb, 'lba' => $lba, 'lbok' => mxln_lb_an( $uid ), 'zs' => mxln_zeitstrahl( $uid, $tag, $x, $gt ), 'zyk' => mxln_zyklus( $tag ), 'bt' => mxln_bt_kacheln( $x, $tag ), 'sp' => mxln_sport_liste( $x ), 'bw' => (object) mxln_bt_werte( $x ), 'dy' => mxln_daily( $x, $tag ), 'zy' => mxln_bt_zyklus( $tag ), 'serie' => mxln_serie( mxln_tage_aktiv( $e, $g ), $tag ), 'x' => $xs, 'satz' => mxln_satz( $uid ), 'nz' => function_exists( 'mxtb_set' ) ? array_values( (array) ( mxtb_set()['nz'] ?? array() ) ) : array(), 'dyan' => function_exists( 'mxtb_ein' ) && mxtb_ein( 'praxis' ) ? 1 : 0 );
}
// Im Überblick, Karte „Mein Körper“: Körpergefühl je Woche (8 Wochen) und was sich meldet (letzte 30 Tage gegen die 30 davor)
function mxln_ueb_koerper( $e, $tag ) {
	$w = array(); $b = array(); $v30 = mxln_plus( $tag, -29 ); $v60 = mxln_plus( $tag, -59 ); $sl = array( '', '_morgen', '_mittag', '_abend' );
	foreach ( (array) $e as $d => $x ) {
		$d = (string) $d; if ( ! is_array( $x ) || $d > $tag ) { continue; } $f = (array) ( $x['f'] ?? array() ); $n = (int) floor( ( strtotime( $tag . ' 12:00:00 UTC' ) - strtotime( $d . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );
		if ( $n < 56 ) { foreach ( $sl as $z ) { $v = (float) ( is_scalar( $f[ 'ko_gesamt' . $z ] ?? null ) ? $f[ 'ko_gesamt' . $z ] : 0 ); if ( $v > 0 ) { $w[ intdiv( $n, 7 ) ][] = $v; } } }
		if ( $d < $v60 ) { continue; } $da = array();
		foreach ( $sl as $z ) { foreach ( (array) ( $f[ 'ko_besch' . $z ] ?? array() ) as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $da[ $q ] = 1; } } }
		foreach ( (array) ( $f['zy_besch'] ?? array() ) as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $da[ $q ] = 1; } } // frühere Zyklus-Beschwerden zählen zum Körper
		foreach ( array_keys( $da ) as $q ) { if ( ! isset( $b[ $q ] ) ) { $b[ $q ] = array( 0, 0 ); } $b[ $q ][ $d >= $v30 ? 0 : 1 ]++; }
	}
	$wo = array(); for ( $i = 7; $i >= 0; $i-- ) { $wo[] = array( 0 === $i ? 'diese' : ( 1 === $i ? 'letzte' : 'vor ' . $i ), isset( $w[ $i ] ) ? round( array_sum( $w[ $i ] ) / count( $w[ $i ] ), 1 ) : null ); }
	uasort( $b, function ( $p, $q ) { return ( $q[0] <=> $p[0] ) ?: ( $q[1] <=> $p[1] ); } ); $bl = array(); foreach ( array_slice( $b, 0, 10, true ) as $q => $z ) { $bl[] = array( (string) $q, (int) $z[0], (int) $z[1] ); }
	return array( 'w' => $wo, 'b' => $bl );
}
// Im Überblick, Karte „Meine Gefühle“: an wie vielen Tagen welches Gefühl gewählt wurde (letzte 30 Tage gegen die 30 davor)
function mxln_ueb_gefuehle( $e, $tag ) {
	$b = array(); $v30 = mxln_plus( $tag, -29 ); $v60 = mxln_plus( $tag, -59 );
	foreach ( (array) $e as $d => $x ) {
		$d = (string) $d; if ( ! is_array( $x ) || $d > $tag || $d < $v60 ) { continue; } $da = array();
		foreach ( (array) ( $x['f'] ?? array() ) as $k => $v ) { if ( 0 === strpos( (string) $k, 'gf_' ) && is_array( $v ) ) { foreach ( $v as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $da[ $q ] = 1; } } } }
		foreach ( array_keys( $da ) as $q ) { if ( ! isset( $b[ $q ] ) ) { $b[ $q ] = array( 0, 0 ); } $b[ $q ][ $d >= $v30 ? 0 : 1 ]++; }
	}
	uasort( $b, function ( $p, $q ) { return ( $q[0] <=> $p[0] ) ?: ( $q[1] <=> $p[1] ); } ); $o = array(); foreach ( array_slice( $b, 0, 12, true ) as $q => $z ) { $o[] = array( (string) $q, (int) $z[0], (int) $z[1] ); }
	return $o;
}
function mxln_weg( $uid ) {
	$tag = mxln_tag(); $e = mxtb_eintraege(); $g = mxtg_daten( $uid ); $werte = mxln_werte( $e, $g, mxln_plus( $tag, -225 ) ); $akt = mxln_tage_aktiv( $e, $g ); $tb = 0; foreach ( $e as $x ) { $tb += count( (array) ( $x['txl'] ?? array() ) ); }
	$lb = mxln_lichtblicke( $uid, $e ); $xx = mxln_x( $uid ); $zeiten = array();
	if ( function_exists( 'mxtb_tag_daten' ) ) { foreach ( (array) ( mxtb_tag_daten()['slots'] ?? array() ) as $sl => $a ) { if ( isset( mxln_slots()[ $sl ] ) ) { $zeiten[] = array( mxln_slots()[ $sl ][1] . ' ' . mxln_slots()[ $sl ][0], null === $a[0] ? null : round( $a[0], 1 ), null === $a[1] ? null : round( $a[1], 1 ) ); } } }
	return array( 'tep' => mxln_teppich_aus( $werte, $tag ), 'mon' => mxln_monate_aus( $werte, $tag ), 'z' => array( 'tage' => count( $akt ), 'serie' => mxln_serie( $akt, $tag ), 'st7' => mxln_schnitt( $werte, 'st', mxln_plus( $tag, -6 ), $tag ), 'en7' => mxln_schnitt( $werte, 'en', mxln_plus( $tag, -6 ), $tag ), 'tb' => $tb, 'lb' => count( $lb ) ),
		'zeiten' => $zeiten, 'glas' => array( 'n' => count( $lb ), 'l' => array_slice( $lb, 0, 60 ) ), 'fid' => mxln_faden_ideen( $uid ), 'x' => mxln_x_stand( $xx['akt'], $werte, $tag ), 'xalt' => array_slice( array_reverse( $xx['alt'] ), 0, 5 ),
		'gs' => function_exists( 'mxfn_gut_schlecht' ) && (int) $uid === (int) get_current_user_id() ? mxfn_gut_schlecht() : array( array(), array() ), 'ko' => mxln_ueb_koerper( $e, $tag ), 'gef' => mxln_ueb_gefuehle( $e, $tag ) ); // seit 1.484.0: Was mir guttut, Mein Körper, Meine Gefühle
}
// Ein Tag im Überblick (Tipp auf ein Feld im Farbteppich)
function mxln_tag_detail( $uid, $d ) {
	global $wpdb; $e = mxtb_eintraege(); $g = mxtg_daten( $uid ); $x = (array) ( $e[ $d ] ?? array() ); $gt = (array) ( $g[ $d ] ?? array() ); $sm = mxln_stimmungen(); $info = array(); $c = mxln_checks( $x, $gt ); $st = array(); $en = array();
	foreach ( $c as $sl => $v ) { if ( $v['st'] ) { $st[] = mxln_slots()[ $sl ][0] . ' ' . $sm[ $v['st'] ][0]; } if ( $v['en'] ) { $en[] = mxln_slots()[ $sl ][0] . ' ' . $v['en']; } }
	if ( ! $st && ! empty( $x['st'] ) ) { $st[] = $sm[ max( 1, min( 5, (int) $x['st'] ) ) ][0] . ' ' . $sm[ max( 1, min( 5, (int) $x['st'] ) ) ][1]; } if ( ! $en && ! empty( $x['en'] ) ) { $en[] = (string) (int) $x['en'] . ' von 5'; }
	if ( $st ) { $info[] = array( 'Stimmung', implode( ' · ', $st ) ); } if ( $en ) { $info[] = array( 'Energie', implode( ' · ', $en ) ); }
	$f = (array) ( $x['f'] ?? array() ); if ( ! empty( $f['gf_tags'] ) ) { $info[] = array( 'Gefühle', implode( ', ', (array) $f['gf_tags'] ) ); } if ( ! empty( $f['ko_schlaf'] ) ) { $info[] = array( 'Schlaf', (int) $f['ko_schlaf'] . ' von 5' . ( ! empty( $f['ko_dauer'] ) ? ' · ' . $f['ko_dauer'] : '' ) ); }
	$zy = mxln_zyklus( $d ); if ( $zy ) { $info[] = array( 'Zyklus', $zy ); }
	foreach ( mxln_tb_tag( $d, $x ) as $t ) { $info[] = array( $t['q'] ?: 'Tagebuch' . ( $t['z'] ? ' · ' . $t['z'] : '' ), mxln_kurz( $t['tx'], 400 ) ); }
	foreach ( mxln_lichtblicke( $uid, array( $d => $x ), 400 ) as $l ) { if ( $l['d'] === $d ) { $info[] = array( 'Lichtblick', $l['t'] ); } }
	$tr = count( (array) ( $x['trig'] ?? array() ) ); if ( $tr ) { $info[] = array( 'Trigger', 1 === $tr ? '1 Trigger' : $tr . ' Trigger' ); }
	if ( function_exists( 'mxtr_t' ) ) { foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND art<>'nichts' ORDER BY id ASC LIMIT 3", $uid, $d ) ) as $r ) { $info[] = array( 'klar' === $r->art ? 'Klartraum' : 'Traum', mxln_kurz( $r->text, 200 ) ); } }
	return array( 'd' => $d, 'dl' => mxln_dlang( $d, true ), 'info' => $info, 'url' => mxln_url( array( 'd' => $d ) ) );
}
function mxln_tb_liste( $q, $off, $per = 15, $j = 0, $mo = 0, $wo = '', $fr = 0 ) {
	$tag = mxln_tag(); $l = array(); $q = mxln_klein( $q ); $e = mxtb_eintraege(); krsort( $e ); $jahre = array();
	foreach ( array_keys( $e ) as $d ) { $y = (int) substr( (string) $d, 0, 4 ); if ( $y > 1999 ) { $jahre[ $y ] = $y; } } krsort( $jahre ); $bis = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $wo ) ? gmdate( 'Y-m-d', strtotime( $wo . ' +6 days' ) ) : '';
	foreach ( $e as $d => $x ) { if ( (string) $d === $tag ) { continue; }
		if ( '' !== $bis ) { if ( (string) $d < $wo || (string) $d > $bis ) { continue; } } else { if ( $j && (int) substr( (string) $d, 0, 4 ) !== (int) $j ) { continue; } if ( $mo && (int) substr( (string) $d, 5, 2 ) !== (int) $mo ) { continue; } }
		foreach ( mxln_tb_tag( $d, $x ) as $en ) { if ( $fr ? '' === $en['q'] : '' !== $en['q'] ) { continue; } if ( '' === $q || false !== mb_strpos( mxln_klein( $en['tx'] . ' ' . $en['q'] ), $q ) ) { $l[] = $en; } } }
	return array( 'rows' => array_slice( $l, $off, $per ), 'total' => count( $l ), 'more' => $off + $per < count( $l ), 'jahre' => array_values( $jahre ) );
}
// Fäden: ein Wort über Tagebuch, Träume, Trigger, Glaubenssätze, Gespräche, Lichtblicke und Beobachter-Notizen hinweg, neueste zuerst
function mxln_faden_treffer( $q, $texte ) { $q = mxln_klein( $q ); if ( '' === $q ) { return false; } foreach ( (array) $texte as $t ) { if ( false !== mb_strpos( mxln_klein( $t ), $q ) ) { return true; } } return false; }
function mxln_faden_schnipsel( $q, $t, $n = 150 ) { $t = trim( (string) preg_replace( '/\s+/u', ' ', (string) $t ) ); $p = mb_strpos( mxln_klein( $t ), mxln_klein( $q ) ); if ( false === $p || mb_strlen( $t ) <= $n ) { return mxln_kurz( $t, $n ); } $a = max( 0, $p - 50 ); return ( $a ? '… ' : '' ) . mxln_kurz( mb_substr( $t, $a ), $n ); }
function mxln_faden( $uid, $q ) {
	global $wpdb; $o = array(); $q = trim( (string) $q ); if ( mb_strlen( $q ) < 2 ) { return array( 'rows' => array(), 'total' => 0, 'n' => array() ); }
	$dazu = function ( $d, $art, $ic, $t, $u ) use ( &$o, $q ) { $o[] = array( 'd' => (string) $d, 'dl' => mxln_dlabel( $d ), 'art' => $art, 'ic' => $ic, 's' => mxln_faden_schnipsel( $q, $t ), 'u' => $u ); };
	$lb = mxln_url( array( 'ln' => 'tb' ) ); $bo = mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ); $bm = mxco_url( array( 'ansicht' => 'matrix' ) ); $nl = mxco_url( array( 'ansicht' => 'nachtlabor', 'nn' => 'traeume' ) ); $e = mxtb_eintraege();
	foreach ( $e as $d => $x ) {
		foreach ( (array) ( $x['txl'] ?? array() ) as $en ) { if ( is_array( $en ) && mxln_faden_treffer( $q, array( $en['tx'] ?? '' ) ) ) { $fr = mxln_frage_teile( $en['tx'] ); $dazu( $d, 'Tagebuch', '📓', $fr ? $fr[0] . ' ' . $fr[1] : $en['tx'], $lb ); } }
		foreach ( (array) ( $x['trig'] ?? array() ) as $t ) { if ( is_array( $t ) && mxln_faden_treffer( $q, array( $t['was'] ?? '', $t['re'] ?? '', $t['da'] ?? '', $t['asp'] ?? '' ) ) ) { $dazu( $d, 'Trigger', '⚡', trim( ( $t['was'] ?? '' ) . ( '' !== (string) ( $t['asp'] ?? '' ) ? ' → ' . $t['asp'] : '' ) ), $bo ); } }
	}
	if ( function_exists( 'mxtr_t' ) ) {
		$l = '%' . $wpdb->esc_like( $q ) . '%'; $j = '%' . $wpdb->esc_like( trim( (string) wp_json_encode( $q ), '"' ) ) . '%';
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, text, eindruck FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND art<>'nichts' AND (text LIKE %s OR eindruck LIKE %s OR eindruck LIKE %s) ORDER BY tag DESC LIMIT 200", $uid, $l, $l, $j ) ) as $r ) {
			$ei = json_decode( (string) $r->eindruck, true ); $ei = is_array( $ei ) ? $ei : array(); $t = (string) $r->text; if ( ! mxln_faden_treffer( $q, array( $t ) ) ) { $t = implode( ' · ', array_filter( array_map( 'strval', array_filter( $ei, 'is_scalar' ) ) ) ) . ' ' . $t; }
			if ( mxln_faden_treffer( $q, array( $t ) ) ) { $dazu( $r->tag, 'klar' === $r->art ? 'Klartraum' : 'Traum', 'klar' === $r->art ? '✨' : '🌙', $t, $nl ); }
		}
	}
	foreach ( array( 'mxbo_gs' => array( 'Glaubenssatz', '💭', array( 't', 'n', 'th' ) ), 'mxbo_v' => array( 'Gespräch', '🤝', array( 'w', 'a1', 'a2', 'a3', 'ang' ) ), 'mxbo_e' => array( 'Beobachter', '🎭', array( 't', 'w' ) ) ) as $mk => $def ) {
		foreach ( (array) get_user_meta( $uid, $mk, true ) as $x ) {
			if ( ! is_array( $x ) ) { continue; } $te = array(); foreach ( $def[2] as $k ) { if ( 'mxbo_e' === $mk && 'w' === $k && 'a' === ( $x['k'] ?? '' ) && '' === (string) ( $x['t'] ?? '' ) ) { continue; } $te[] = (string) ( $x[ $k ] ?? '' ); }
			if ( mxln_faden_treffer( $q, $te ) ) { $dazu( wp_date( 'Y-m-d', (int) ( $x['ts'] ?? 0 ) ), 'mxbo_e' === $mk ? ( 's' === ( $x['k'] ?? '' ) ? 'Reality Switch' : ( 't' === ( $x['k'] ?? '' ) ? 'Traumzeichen im Alltag' : 'Aspektwechsel' ) ) : $def[0], $def[1], implode( ' · ', array_filter( $te, 'strlen' ) ), 'mxbo_e' === $mk && in_array( (string) ( $x['k'] ?? '' ), array( 's', 't' ), true ) ? $bm : $bo ); }
		}
	}
	foreach ( mxln_lichtblicke( $uid, $e ) as $l ) { if ( mxln_faden_treffer( $q, array( $l['t'] ) ) ) { $dazu( $l['d'], 'Lichtblick', '🌟', $l['t'], '' ); } }
	usort( $o, function ( $a, $b ) { return strcmp( $b['d'], $a['d'] ); } ); $n = array(); foreach ( $o as $x ) { $n[ $x['art'] ] = ( $n[ $x['art'] ] ?? 0 ) + 1; }
	return array( 'rows' => array_slice( $o, 0, 60 ), 'total' => count( $o ), 'n' => $n );
}
// Vorschläge für Fäden: eigene Traumzeichen, häufige Personen und Orte aus den Träumen
function mxln_faden_ideen( $uid ) {
	$o = array(); if ( function_exists( 'mxtr_zeichen_namen' ) ) { $o = array_slice( array_map( 'strval', (array) mxtr_zeichen_namen( $uid ) ), 0, 4 ); }
	if ( function_exists( 'mxnn_atlas' ) ) { $a = mxnn_atlas( $uid ); foreach ( array( 'personen', 'orte' ) as $k ) { foreach ( array_slice( (array) ( $a[ $k ] ?? array() ), 0, 3 ) as $x ) { $o[] = (string) $x[0]; } } }
	return array_slice( array_values( array_unique( $o ) ), 0, 8 );
}
function mxln_klein( $s ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $s ) ) : strtolower( trim( (string) $s ) ); }

// ---------------------------------------------------------------------------
// Speichern (ein Aufruf je Tipp), nur eigene Daten
// ---------------------------------------------------------------------------
// Einen Tag im Logbuch ändern: $fn bekommt den Eintrag und gibt ihn zurück; ist danach nichts mehr drin, verschwindet der Tag
function mxln_tag_aendern( $tag, $fn ) {
	$e = mxtb_eintraege(); $x = isset( $e[ $tag ] ) && is_array( $e[ $tag ] ) ? $e[ $tag ] : array(); $x += array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array() ); if ( ! is_array( $x['f'] ) ) { $x['f'] = array(); }
	if ( empty( $x['ts'] ) ) { $x['ts'] = current_time( 'timestamp' ); }
	$x = $fn( $x );
	if ( empty( $x['st'] ) && empty( $x['en'] ) && '' === (string) $x['tx'] && empty( $x['f'] ) && empty( $x['trig'] ) && empty( $x['txl'] ) ) { unset( $e[ $tag ] ); } else { $e[ $tag ] = $x; }
	mxtb_eintraege_save( $e );
}
// Felder des Tages setzen (leer löscht), Tageswerte ableiten wie beim Speichern im bisherigen Logbuch
function mxln_felder( $x, $felder ) {
	foreach ( $felder as $k => $v ) { if ( null === $v || '' === $v || 0 === $v || array() === $v ) { unset( $x['f'][ $k ] ); } else { $x['f'][ $k ] = $v; } }
	$ens = array(); $gf = array();
	foreach ( array( 'morgen', 'mittag', 'abend', 'ganz' ) as $sl ) { if ( ! empty( $x['f'][ 'en_' . $sl ] ) ) { $ens[] = (int) $x['f'][ 'en_' . $sl ]; } if ( isset( $x['f'][ 'gf_' . $sl ] ) ) { $gf = array_merge( $gf, (array) $x['f'][ 'gf_' . $sl ] ); } }
	$en_da = false; $gf_da = false; foreach ( array_keys( $felder ) as $k ) { if ( 0 === strpos( $k, 'en_' ) ) { $en_da = true; } if ( 0 === strpos( $k, 'gf_' ) ) { $gf_da = true; } }
	if ( $en_da ) { $x['en'] = $ens ? (int) round( array_sum( $ens ) / count( $ens ) ) : 0; }
	if ( $gf_da ) { if ( $gf ) { $x['f']['gf_tags'] = array_values( array_unique( $gf ) ); } else { unset( $x['f']['gf_tags'] ); } }
	return $x;
}
function mxln_save_check( $uid, $tag ) {
	$sl = sanitize_key( wp_unslash( $_POST['slot'] ?? '' ) ); if ( ! isset( mxln_slots()[ $sl ] ) ) { return 'Bitte tippe eine Tageszeit an.'; } $lf = array();
	if ( isset( $_POST['st'] ) ) {
		$st = (int) $_POST['st']; $g = mxtg_daten( $uid ); $e = isset( $g[ $tag ] ) && is_array( $g[ $tag ] ) ? $g[ $tag ] : array(); $c = isset( $e['c'] ) && is_array( $e['c'] ) ? $e['c'] : array();
		if ( $st >= 1 && $st <= 5 ) { $c[ $sl ] = array( 's' => $st, 't' => (string) ( $c[ $sl ]['t'] ?? '' ) ); } else { unset( $c[ $sl ] ); }
		if ( $c ) { $e['c'] = $c; } else { unset( $e['c'] ); } if ( $e ) { $g[ $tag ] = $e; } else { unset( $g[ $tag ] ); } mxtg_speichern( $uid, $g );
	}
	if ( isset( $_POST['en'] ) ) { $en = (int) $_POST['en']; $lf[ 'en_' . $sl ] = $en >= 1 && $en <= 5 ? $en : 0; }
	if ( ! empty( $_POST['gfda'] ) ) {
		if ( function_exists( 'mxtp_liste_sauber' ) ) { $v = mxtp_liste_sauber( 'gf', (array) wp_unslash( $_POST['gf'] ?? array() ), 20 ); } // seit 1.538.0 getippt
		else { $liste = function_exists( 'mxtb_liste' ) && function_exists( 'mxtb_gf_std' ) ? (array) mxtb_liste( 'gf_tags', mxtb_gf_std() ) : array(); $v = array();
			foreach ( (array) wp_unslash( $_POST['gf'] ?? array() ) as $r ) { $r = sanitize_text_field( (string) $r ); if ( in_array( $r, $liste, true ) && ! in_array( $r, $v, true ) ) { $v[] = $r; } } }
		$lf[ 'gf_' . $sl ] = array_slice( $v, 0, 20 );
	}
	if ( ! isset( $_POST['st'] ) && ! $lf ) { return 'Bitte tippe etwas an.'; }
	if ( $lf ) { mxln_tag_aendern( $tag, function ( $x ) use ( $lf ) { return mxln_felder( $x, $lf ); } ); }
	if ( ! empty( $_POST['gfda'] ) ) { mxln_zyt_gf_sync( $uid, $tag ); }
	return '';
}
function mxln_text( $k, $n ) { return mxln_len( trim( str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) ) ) ), $n ); }
// Tagebuch: neuer Eintrag (gibt die Kennung zurück), ändern, löschen
function mxln_tb_neu( $tag, $tx ) {
	$id = wp_generate_password( 8, false ); $voll = false;
	mxln_tag_aendern( $tag, function ( $x ) use ( $id, $tx, &$voll ) {
		$l = isset( $x['txl'] ) && is_array( $x['txl'] ) ? array_values( $x['txl'] ) : array(); if ( count( $l ) >= 40 ) { $voll = true; return $x; }
		$std = function ( $k ) { return function_exists( 'mxtr_teilen_std' ) ? ( mxtr_teilen_std( $k, 'tagebuch' ) ? 1 : 0 ) : 0; };
		$l[] = array( 'id' => $id, 'ts' => current_time( 'timestamp' ), 'tx' => $tx, 'alma' => $std( 'alma' ), 'luna' => $std( 'luna' ) ); $x['txl'] = $l; mxtb_tx_sync( $x ); return $x;
	} );
	return $voll ? '' : $id;
}
function mxln_tb_aendern( $d, $id, $tx, $loeschen ) {
	$da = false;
	mxln_tag_aendern( $d, function ( $x ) use ( $id, $tx, $loeschen, &$da ) {
		$neu = array();
		foreach ( (array) ( $x['txl'] ?? array() ) as $en ) {
			if ( ! is_array( $en ) ) { continue; }
			if ( (string) ( $en['id'] ?? '' ) === $id && ! $da ) { $da = true; if ( $loeschen ) { continue; } $fr = mxln_frage_teile( $en['tx'] ?? '' ); $en['tx'] = $fr ? '❓ ' . $fr[0] . "\n" . $tx : $tx; $en['bs'] = current_time( 'timestamp' ); }
			$neu[] = $en;
		}
		if ( $da ) { $x['txl'] = $neu; mxtb_tx_sync( $x ); } return $x;
	} );
	return $da;
}
// Frage des Tages beantworten (oder die Antwort von heute ändern); auch von der Abend-Runde genutzt
function mxln_save_frage( $uid, $tag, $tx ) {
	if ( '' === (string) $tx ) { return 'Bitte schreib zuerst etwas.'; } $h = mxln_heute( $uid, $tag )['frage'];
	if ( '' !== $h['id'] ) { mxln_tb_aendern( $tag, $h['id'], $tx, false ); return ''; }
	return '' === mxln_tb_neu( $tag, '❓ ' . $h['q'] . "\n" . $tx ) ? 'Für heute sind es genug Einträge.' : '';
}
add_action( 'wp_ajax_mxln', function () {
	check_ajax_referer( 'mxln', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxln_ok() ) { wp_send_json_error( 'Diese Ansicht ist gerade nicht verfügbar.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $tag = mxln_tag(); $r = array();
	if ( in_array( $o, array( 'bsave', 'zyk', 'btd', 'check', 'tb', 'h', 'zyt', 'zyts', 'frage', 'lb' ), true ) ) { $td = mxln_datum_ok( wp_unslash( $_POST['d'] ?? '' ) ); if ( '' !== $td ) { $tag = $td; } }
	if ( 'btd' === $o ) { $e = mxtb_eintraege(); wp_send_json_success( array( 'zy' => mxln_bt_zyklus( $tag ), 'bw' => (object) mxln_bt_werte( (array) ( $e[ $tag ] ?? array() ) ) ) ); }
	if ( 'zyt' === $o ) { mxln_zyt_gf_sync( $uid, $tag ); /* Gefühle, die schon vor dem Zyklus-Eintrag da waren, zählen mit */ $z = mxln_zyt_zeilen( $tag ); $st0 = mxln_zyt_start( $tag ); $mt = array(); if ( '' !== $st0 ) { foreach ( mxln_zyt_marken( $uid ) as $dd => $x ) { $n = (int) round( ( strtotime( $dd . ' 12:00:00 UTC' ) - strtotime( $st0 . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1; if ( $n >= 1 && $n <= 60 ) { $mt[ $n ] = $x; } } } wp_send_json_success( array( 'zyt' => $z + array( 'm' => (object) $mt, 'am' => (object) mxln_zy_gf_aspekt(), 'gp' => (object) mxln_zyt_gegenpole() ) ) ); }
	if ( 'zytab' === $o ) { wp_send_json_success( mxln_zyt_auswertung( $uid, sanitize_text_field( wp_unslash( $_POST['c'] ?? '' ) ) ) ); }
	if ( 'zyts' === $o ) {
		$zt = (int) ( $_POST['zt'] ?? 0 ); $sv = (int) ( $_POST['s'] ?? 0 ); if ( $zt < 1 || $zt > 60 ) { wp_send_json_error(); }
		$st0 = mxln_zyt_start( $tag ); if ( '' === $st0 ) { wp_send_json_error(); } $dk = mxln_plus( $st0, $zt - 1 ); $m = mxln_zyt_marken( $uid ); $alt = (string) ( $m[ $dk ]['t'] ?? '' ); $neu = 2 === $sv ? ( function_exists( 'mxtp_eins_sauber' ) ? mxtp_eins_sauber( 'gf', wp_unslash( $_POST['t'] ?? '' ) ) : mxln_len( trim( sanitize_text_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 30 ) ) : ''; $stv = sanitize_text_field( wp_unslash( $_POST['st'] ?? '' ) ); $stv = ( '' !== $neu || 1 === $sv ) && in_array( $stv, array( 'Leicht', 'Mittel', 'Stark' ), true ) ? $stv : '';
		$gpv = (int) ( $_POST['gp'] ?? 0 ); $gpv = ( ( '' !== $neu && $neu === $alt ) || ( 1 === $sv && '' === $neu ) ) && in_array( $gpv, array( 1, 2 ), true ) ? $gpv : 0; // andere Stimmung: Antwort zum Gegenpol beginnt neu
		if ( in_array( $sv, array( 1, 2 ), true ) ) { $m[ $dk ] = array( 's' => $sv, 't' => $neu, 'st' => $stv, 'gp' => $gpv, 'gv' => 1 === $gpv ? max( 0, min( 7, (int) ( $_POST['gv'] ?? 0 ) ) ) : 0 ); } else { unset( $m[ $dk ] ); }
		foreach ( $m as $k => $x ) { unset( $m[ $k ]['oa'] ); } ksort( $m ); $m = array_slice( $m, -400, null, true );
		update_user_meta( $uid, 'mxln_zyst', $m );
		$ph = function_exists( 'mxtb_ein' ) && mxtb_ein( 'zyklus' ) && function_exists( 'mxtb_phase' ) ? mxtb_phase( $tag ) : null;
		if ( $ph && (int) $ph['tag'] === $zt ) { mxln_zyt_heute_sync( $tag, $alt, $neu, $stv ); }
		wp_send_json_success( array( 'oa' => '' !== $neu ? mxln_zy_hg_aspekt( $neu ) : '' ) );
	}
	if ( 'introzu' === $o ) { update_user_meta( $uid, 'mxln_introzu', empty( $_POST['v'] ) ? 0 : 1 ); wp_send_json_success(); }
	if ( 'h' === $o ) { wp_send_json_success( array( 'h' => mxln_heute( $uid, $tag ) ) ); }
	if ( 'weg' === $o ) { wp_send_json_success( array( 'weg' => mxln_weg( $uid ) ) ); }
	if ( 'tbl' === $o ) { wp_send_json_success( mxln_tb_liste( mxln_len( sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) ), 80 ), max( 0, (int) ( $_POST['off'] ?? 0 ) ), 15, (int) ( $_POST['j'] ?? 0 ), (int) ( $_POST['m'] ?? 0 ), sanitize_text_field( wp_unslash( $_POST['wo'] ?? '' ) ) ) ); }
	if ( 'fql' === $o ) { $r = mxln_tb_liste( '', 0, 400, 0, 0, '', 1 ); wp_send_json_success( array( 'rows' => $r['rows'] ) ); }
	if ( 'ltl' === $o ) { $r = array(); foreach ( mxln_lichtblicke( $uid, function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array(), 400 ) as $x ) { $x['dl'] = mxln_dlabel( $x['d'] ); $r[] = $x; } wp_send_json_success( array( 'rows' => $r ) ); }
	if ( 'faden' === $o ) { wp_send_json_success( array( 'faden' => mxln_faden( $uid, mxln_len( sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) ), 60 ) ) ) ); }
	if ( 'tagd' === $o ) { $d = mxln_datum_ok( wp_unslash( $_POST['d'] ?? '' ) ); if ( '' === $d ) { wp_send_json_error(); } wp_send_json_success( array( 'tag' => mxln_tag_detail( $uid, $d ) ) ); }
	if ( 'check' === $o ) { $f = mxln_save_check( $uid, $tag ); if ( '' !== $f ) { wp_send_json_error( $f ); } }
	elseif ( 'tb' === $o ) {
		$tx = mxln_text( 'tx', 20000 ); if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); } if ( 0 === strpos( $tx, '❓' ) ) { $tx = ltrim( substr( $tx, strlen( '❓' ) ) ); }
		if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { wp_send_json_error( 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.' ); }
		$r['id'] = mxln_tb_neu( $tag, $tx ); if ( '' === $r['id'] ) { wp_send_json_error( 'Für heute sind es genug Einträge. Du kannst einen bestehenden ergänzen.' ); }
	} elseif ( 'tbe' === $o || 'tbd' === $o ) {
		$d = mxln_datum_ok( wp_unslash( $_POST['d'] ?? '' ) ); $id = mxln_len( sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ), 20 ); $tx = 'tbe' === $o ? mxln_text( 'tx', 20000 ) : '';
		if ( '' === $d || '' === $id ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } if ( 'tbe' === $o && '' === $tx ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); }
		if ( ! mxln_tb_aendern( $d, $id, $tx, 'tbd' === $o ) ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); }
	} elseif ( 'bsave' === $o ) {
		$f = mxln_bt_save( $tag ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'sadd' === $o || 'sdel' === $o ) {
		$f = mxln_sport_edit( $tag ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'dadd' === $o || 'ddel' === $o || 'dziel' === $o || 'dauto' === $o ) {
		$f = mxln_daily_edit(); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'dsave' === $o ) {
		$f = mxln_daily_save( $tag ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'zyk' === $o ) {
		$f = mxln_bt_zyk_save( $tag ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'zynichts' === $o ) { // „Heute nichts Besonderes“: zählt wie „Heute nicht“ im Check-in als erledigt
		if ( ! function_exists( 'mxci_hn' ) ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
		$l = array_values( array_diff( mxci_hn( $uid ), array( 'zy' ) ) ); if ( ! empty( $_POST['v'] ) ) { $l[] = 'zy'; }
		update_user_meta( $uid, 'mxci_hn', array( 'd' => current_time( 'Y-m-d' ), 'k' => array_slice( $l, 0, 40 ) ) );
	} elseif ( 'lb' === $o ) { // Lichtblick ins Glas (eigener Eintragstyp, zählt nicht beim Zähler Dankbarkeit)
		$t = mxln_len( trim( sanitize_text_field( wp_unslash( $_POST['tx'] ?? '' ) ) ), 200 ); global $wpdb;
		if ( '' === $t || ! function_exists( 'mxz_t' ) ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); }
		if ( mxln_lb_n( $uid, $tag ) >= 50 ) { wp_send_json_error( 'Für diesen Tag sind es genug Einträge.' ); }
		mxln_lb_neu( $uid, $tag, $t );
	} elseif ( 'frage' === $o ) {
		$f = mxln_save_frage( $uid, $tag, mxln_text( 'tx', 5000 ) ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'xneu' === $o ) {
		$t = mxln_len( trim( sanitize_text_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 80 ); $was = sanitize_key( wp_unslash( $_POST['was'] ?? '' ) ); $tage = (int) ( $_POST['tage'] ?? 7 );
		if ( '' === $t ) { wp_send_json_error( 'Bitte tippe an oder schreib auf, was du ausprobierst.' ); } if ( ! isset( mxln_experiment_was()[ $was ] ) ) { $was = 'st'; } if ( ! in_array( $tage, array( 7, 14, 21 ), true ) ) { $tage = 7; }
		$x = mxln_x( $uid ); $x['akt'] = array( 't' => $t, 'was' => $was, 'tage' => $tage, 'start' => $tag, 'ticks' => array() ); update_user_meta( $uid, 'mxln_x', $x );
	} elseif ( 'xtick' === $o || 'xende' === $o || 'xweg' === $o ) {
		$x = mxln_x( $uid ); if ( ! $x['akt'] ) { wp_send_json_error( 'Es läuft gerade kein Experiment.' ); }
		if ( 'xtick' === $o ) { $t = array_values( array_filter( (array) ( $x['akt']['ticks'] ?? array() ), 'is_string' ) ); $t = in_array( $tag, $t, true ) ? array_values( array_diff( $t, array( $tag ) ) ) : array_merge( $t, array( $tag ) ); $x['akt']['ticks'] = array_slice( $t, -40 ); }
		else {
			if ( 'xende' === $o ) { $st = mxln_x_stand( $x['akt'], mxln_werte( mxtb_eintraege(), mxtg_daten( $uid ), mxln_plus( $tag, -120 ) ), $tag ); $x['alt'][] = array( 't' => $st['t'], 'wasl' => $st['wasl'], 'start' => $st['start'], 'tage' => $st['tage'], 'n' => $st['n'], 'vor' => $st['vor'], 'in' => $st['in'] ); $x['alt'] = array_slice( $x['alt'], -20 ); }
			$x['akt'] = null;
		}
		update_user_meta( $uid, 'mxln_x', $x );
	} elseif ( 'satz' === $o && function_exists( 'mxen_wsatz_setzen' ) && function_exists( 'mxen_wsatz_tage_merken' ) ) { // Mein tragender Satz: festlegen oder ändern, mit Dauer
		$sa = mxln_len( trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( $_POST['v'] ?? '' ) ) ) ), 300 ); if ( mb_strlen( $sa ) < 3 ) { wp_send_json_error( 'Bitte schreib deinen Satz auf.' ); }
		if ( isset( $_POST['zl'] ) && function_exists( 'mxen_satz_ziel_merken' ) ) { mxen_satz_ziel_merken( (int) $_POST['zl'] ); }
		$tg = mxen_wsatz_tage_merken( (int) ( $_POST['tg'] ?? 0 ) ); if ( ! mxen_wsatz_setzen( $sa, $tg ) ) { wp_send_json_error( 'Der Satz konnte nicht gespeichert werden.' ); }
	} elseif ( 'satzziel' === $o && function_exists( 'mxen_satz_ziel_merken' ) ) { $zl = (int) ( $_POST['zl'] ?? 0 ); if ( $zl < 1 || $zl > 99 ) { wp_send_json_error( 'Bitte wähle, wie oft am Tag.' ); } mxen_satz_ziel_merken( $zl ); // wie oft am Tag, auch bei laufendem Satz
	} elseif ( 'satzplus' === $o && function_exists( 'mxen_satz_plus' ) && function_exists( 'mxen_wsatz' ) && mxen_wsatz( true ) ) { $r['satz_n'] = (int) mxen_satz_plus(); $r['satz_z'] = (int) mxen_satz_ziel(); // zählt mit demselben Zähler wie die Zähler-Karte (seit 1.561.0 auch im Fenster)
	} elseif ( 'intplus' === $o && function_exists( 'mxmr_iw_plus' ) && function_exists( 'mxmr_intention' ) ) { // seit 1.898.3: +1 für die Intention direkt in der Daily-Karte, gleicher Zähler wie in der Zähler-Karte
		if ( '' === mxmr_intention( $uid )['text'] ) { wp_send_json_error( 'Setz zuerst deine Intention für heute.' ); } mxmr_iw_plus( $uid );
	} elseif ( 'satzweg' === $o && function_exists( 'mxen_wsatz' ) ) { delete_user_meta( $uid, 'mxen_wsatz' );
	} else { wp_send_json_error(); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( $r + array( 'h' => mxln_heute( $uid, $tag ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche
// ---------------------------------------------------------------------------
function mxln_html() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	if ( isset( $_GET['p'] ) && 'essen' === sanitize_key( wp_unslash( $_GET['p'] ) ) ) { return mxln_essen_html( $uid ); }
	list( $top, $rest ) = mxln_gefuehle( mxtb_eintraege() ); $sl = array(); foreach ( mxln_slots() as $k => $x ) { if ( 'morgen' === $k ) { continue; } $sl[] = array( $k, $x[1], $x[0] ); } $sm = array(); foreach ( mxln_stimmungen() as $n => $x ) { $sm[] = array( $n, $x[0], $x[1] ); }
	$was = array(); foreach ( mxln_experiment_was() as $k => $l ) { $was[] = array( $k, $l ); }
	$mehr = array();
	$essen = ''; if ( function_exists( 'mxes_html' ) && function_exists( 'mxtb_ein' ) && function_exists( 'mxtb_set' ) ) { $se = mxtb_set(); if ( mxtb_ein( 'ernaehrung', $se ) || mxtb_ein( 'mittel', $se ) ) { $ee = mxtb_eintraege(); $tg = mxln_tag(); $essen = '<div class="mxtb mxln-essen">' . mxes_html( isset( $ee[ $tg ]['f'] ) && is_array( $ee[ $tg ]['f'] ) ? $ee[ $tg ]['f'] : array(), $se, $tg ) . '</div>'; } }
	$cfg = array( 'iz' => (int) get_user_meta( $uid, 'mxln_introzu', true ), 'n' => wp_create_nonce( 'mxln' ), 'u' => admin_url( 'admin-ajax.php' ), 'zp' => admin_url( 'admin-post.php' ), 'zn' => wp_create_nonce( 'mxz_plus' ), 'h' => mxln_heute( $uid ), 'sl' => $sl, 'sm' => $sm, 'gft' => $top, 'gfr' => $rest, 'gfg' => mxln_gf_gruppen( array_merge( $top, $rest ) ),
		'ideen' => mxln_experiment_ideen(), 'was' => $was, 'mehr' => $mehr, 'essen' => '' !== $essen ? 1 : 0, 'eu' => mxln_url( array( 'p' => 'essen' ) ), 'bd' => (object) mxln_bt_def(), 'su' => function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'logbuch' ) ) : '', 'auf' => isset( $_GET['p'] ) ? sanitize_key( wp_unslash( $_GET['p'] ) ) : '', 'tab' => sanitize_key( wp_unslash( $_GET['ln'] ?? '' ) ) );
	return mxln_css() . '<div class="mxln" id="mxln" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '">'
		. '<div class="mxln-pane" id="mxln-pane"></div><div class="mxln-pane2" id="mxln-pane2"></div><p class="mxln-fuss">🔒 Deine Einträge siehst nur du.</p></div>' . ( '' !== $essen ? '<div id="mxln-essen" hidden>' . $essen . '</div>' : '' ) . mxln_js() . ( function_exists( 'mxci_ov_assets' ) ? mxci_ov_assets() : '' );
}
function mxln_alt_leiste() { return '<p class="mxci-zur" style="margin:0 0 10px"><a href="' . esc_url( mxln_url() ) . '" style="display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border-radius:999px;border:1.5px solid #cdbfff;background:#fff;color:#4b2fd0;font-weight:700;font-size:14px;text-decoration:none">‹ Logbuch</a></p>'; }

// Knöpfe und Links dieser Ansicht (für den Hover-Schutz, modules/110-hover-schutz.php)
// Bilder für die Kacheln (kleine Illustrationen in der Mitte jeder Karte, wie bei Matrix & Realität)
function mxln_szenen() {
	$sp = function ( $q ) { $o = ''; foreach ( $q as $a ) { $o .= '<path transform="translate(' . $a[0] . ' ' . $a[1] . ') scale(' . $a[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="' . ( $a[3] ?? '#fff' ) . '" opacity="' . ( $a[4] ?? '.9' ) . '"/>'; } return $o; };
	$k = function ( $c1, $c2 ) { return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs><rect width="400" height="240" fill="url(#a)"/>'; };
	$o = array();
	$o['wohl'] = $k( '#e2efff', '#9cc6f2' ) . '<circle cx="200" cy="104" r="74" fill="#fff" opacity=".35"/><circle cx="200" cy="104" r="50" fill="#ffd98a"/><circle cx="184" cy="96" r="5" fill="#7a4a00"/><circle cx="216" cy="96" r="5" fill="#7a4a00"/><path d="M180 116q20 20 40 0" fill="none" stroke="#7a4a00" stroke-width="5" stroke-linecap="round"/><path d="M0 196q100-52 200-12t200-24v80H0z" fill="#5b8fd6"/><path d="M0 220q120-30 240-6t160-8v34H0z" fill="#3a6fb8"/></svg>';
	$o['tb'] = $k( '#e2efff', '#a9cdf3' ) . '<rect x="62" y="44" width="138" height="160" rx="10" fill="#fff"/><rect x="200" y="44" width="138" height="160" rx="10" fill="#f6faff"/><path d="M200 44v160" stroke="#9cc0ea" stroke-width="3"/><g stroke="#b9d2f0" stroke-width="4" stroke-linecap="round"><path d="M84 84h92M84 110h92M84 136h70M222 84h92M222 110h70M222 136h92M222 162h50"/></g><g transform="rotate(32 304 150)"><rect x="294" y="86" width="20" height="104" rx="5" fill="#3a78d1"/><path d="M294 190h20l-10 24z" fill="#f3d27a"/></g></svg>';
	$o['frage'] = $k( '#fff3dc', '#f6c27a' ) . '<circle cx="200" cy="120" r="84" fill="#fff" opacity=".35"/><circle cx="200" cy="120" r="66" fill="#fff8ea" stroke="#e08a1e" stroke-width="6"/><path d="M172 104q0-30 28-30t28 26q0 16-20 28-10 6-10 20" fill="none" stroke="#e08a1e" stroke-width="14" stroke-linecap="round"/><circle cx="198" cy="170" r="9" fill="#e08a1e"/>' . $sp( array( array( 80, 56, 1.1, '#fff' ), array( 326, 66, .8, '#fff', '.8' ), array( 340, 176, 1.2, '#fff', '.8' ), array( 66, 178, .7, '#fff', '.7' ) ) ) . '</svg>';
	$o['lb'] = $k( '#ffeac4', '#f4b860' ) . '<circle cx="200" cy="120" r="100" fill="#fff" opacity=".18"/><circle cx="200" cy="120" r="72" fill="#fff" opacity=".3"/><path transform="translate(200 120) scale(6)" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff8d8"/>' . $sp( array( array( 88, 60, 1.4 ), array( 312, 52, 1.1 ), array( 330, 178, 1.5, '#fff', '.85' ), array( 72, 176, 1, '#fff', '.8' ), array( 130, 30, .7, '#fff', '.7' ) ) ) . '</svg>';
	$o['essen'] = $k( '#fde8ef', '#f2a7bf' ) . '<circle cx="150" cy="118" r="30" fill="#e0567a"/><circle cx="205" cy="106" r="32" fill="#f4a548"/><circle cx="256" cy="120" r="27" fill="#78c47c"/><path d="M205 76q8-22 28-24-4 22-28 24z" fill="#4f9a45"/><path d="M96 134h208q0 76-104 76T96 134z" fill="#fff"/><rect x="88" y="126" width="224" height="14" rx="7" fill="#fbe6ee"/><path d="M0 222h400v18H0z" fill="#d0527e" opacity=".35"/></svg>';
	$o['zyklus'] = $k( '#e9a0bb', '#b8406c' ) . '<circle cx="80" cy="120" r="28" fill="none" stroke="#fff3e0" stroke-width="5" opacity=".9"/><path d="M160 92A28 28 0 1 0 160 148A18 28 0 1 1 160 92z" fill="#fff3e0"/><path d="M240 92A28 28 0 0 0 240 148z" fill="#fff3e0"/><circle cx="240" cy="120" r="28" fill="none" stroke="#fff3e0" stroke-width="5" opacity=".9"/><circle cx="320" cy="120" r="28" fill="#fff3e0"/>' . $sp( array( array( 60, 44, .9 ), array( 200, 40, 1.2 ), array( 350, 48, .8 ), array( 130, 196, .8, '#fff', '.7' ), array( 280, 192, 1, '#fff', '.8' ) ) ) . '</svg>';
	$o['daily'] = $k( '#dff5f3', '#86d0cb' ) . '<rect x="104" y="30" width="192" height="182" rx="16" fill="#fff"/>';
	for ( $i = 0; $i < 3; $i++ ) { $y = 70 + $i * 48; $o['daily'] .= $i < 2 ? '<circle cx="140" cy="' . $y . '" r="15" fill="#1a9a9a"/><path d="M132 ' . $y . 'l6 7 11-14" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>' : '<circle cx="140" cy="' . $y . '" r="14" fill="none" stroke="#1a9a9a" stroke-width="4"/>'; $o['daily'] .= '<rect x="170" y="' . ( $y - 6 ) . '" width="' . ( 100 - $i * 14 ) . '" height="12" rx="6" fill="#cfe9e7"/>'; }
	$o['daily'] .= '</svg>';
	$o['tag'] = $k( '#dff5f3', '#86d0cb' ) . '<circle cx="200" cy="120" r="82" fill="#fff" opacity=".4"/><circle cx="200" cy="120" r="68" fill="#fff" stroke="#1a9a9a" stroke-width="8"/><g stroke="#1a9a9a" stroke-width="5" stroke-linecap="round"><path d="M200 64v10M200 166v10M144 120h10M246 120h10"/></g><path d="M200 120V82M200 120l24 14" stroke="#14575a" stroke-width="7" stroke-linecap="round"/><circle cx="200" cy="120" r="7" fill="#14575a"/><circle cx="70" cy="56" r="20" fill="#ffe08a"/><circle cx="338" cy="190" r="17" fill="#fff6d8"/><circle cx="347" cy="184" r="15" fill="#86d0cb"/></svg>';
	$o['tep'] = $k( '#e8f5e2', '#b6dcab' ); $sc = array( '#e6f2dc', '#bfe3a6', '#8fcb78', '#5fb35a', '#3f9a45' );
	for ( $r = 0; $r < 4; $r++ ) { for ( $c = 0; $c < 7; $c++ ) { $o['tep'] .= '<rect x="' . ( 62 + $c * 40 ) . '" y="' . ( 44 + $r * 42 ) . '" width="32" height="34" rx="7" fill="' . $sc[ ( $c * 3 + $r * 2 + ( $c * $r ) ) % 5 ] . '"/>'; } }
	$o['tep'] .= '</svg>';
	$o['zahl'] = $k( '#e8f5e2', '#b6dcab' ) . '<path d="M60 196h280" stroke="#3f7f3a" stroke-width="5" stroke-linecap="round"/>';
	foreach ( array( 44, 76, 58, 104, 140 ) as $i => $h ) { $o['zahl'] .= '<rect x="' . ( 74 + $i * 54 ) . '" y="' . ( 196 - $h ) . '" width="36" height="' . $h . '" rx="8" fill="' . ( 4 === $i ? '#3f9a45' : '#6fb86a' ) . '"/>'; }
	$o['zahl'] .= '<path d="M92 128l54-22 54 14 54-40 54-14" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" opacity=".9"/></svg>';
	$o['glas'] = $k( '#e8f5e2', '#b6dcab' ) . '<rect x="150" y="32" width="100" height="18" rx="6" fill="#c9a13b"/><path d="M146 54h108v110a36 36 0 0 1-36 36h-36a36 36 0 0 1-36-36z" fill="#fff" opacity=".7" stroke="#8fb98a" stroke-width="4"/>' . $sp( array( array( 180, 170, 1.3, '#e0b040', '1' ), array( 220, 150, 1.1, '#f3d27a', '1' ), array( 196, 118, 1.5, '#e0b040', '1' ), array( 228, 100, .9, '#f3d27a', '1' ), array( 176, 86, .9, '#f3d27a', '1' ), array( 92, 70, 1, '#fff', '.9' ), array( 316, 60, 1.2, '#fff', '.9' ), array( 320, 176, .8, '#fff', '.8' ) ) ) . '</svg>';
	$o['satz'] = $k( '#dff5f3', '#86d0cb' ) . '<circle cx="200" cy="120" r="84" fill="#fff" opacity=".4"/><circle cx="200" cy="120" r="64" fill="#fff" stroke="#1a9a9a" stroke-width="7"/><path transform="translate(200 120) scale(3.6)" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#d1ab56"/>' . $sp( array( array( 120, 56, .9 ), array( 292, 70, .7 ), array( 296, 182, 1 ), array( 104, 176, .6 ) ) ) . '</svg>';
	$o['glb'] = str_replace( array( '#e8f5e2', '#b6dcab', '#8fb98a' ), array( '#dff5f3', '#86d0cb', '#5fb9b3' ), $o['glas'] );
	$o['exp'] = $k( '#e8f5e2', '#b6dcab' ) . '<path d="M176 40h48v54l50 88a16 16 0 0 1-14 24H140a16 16 0 0 1-14-24l50-88z" fill="#fff" opacity=".8" stroke="#8fb98a" stroke-width="4"/><path d="M158 146h84l32 56a10 10 0 0 1-9 14H135a10 10 0 0 1-9-14z" fill="#5fb35a"/><circle cx="186" cy="132" r="8" fill="#8fcb78"/><circle cx="214" cy="116" r="6" fill="#8fcb78"/><circle cx="196" cy="98" r="5" fill="#8fcb78"/><rect x="168" y="34" width="64" height="12" rx="6" fill="#c9a13b"/>' . $sp( array( array( 88, 66, 1.1 ), array( 320, 72, 1.3 ), array( 330, 180, .8, '#fff', '.8' ) ) ) . '</svg>';
	return $o;
}
function mxln_szenen_css() {
	$css = '';
	foreach ( mxln_szenen() as $k => $svg ) { $css .= '.mxln .mxln-kc.bg-' . $k . ' .mxln-pi{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}'; }
	return $css;
}
function mxln_klicks() { return array( 'mxln-ik', 'mxln-sg', 'mxln-chip', 'mxln-dd', 'mxln-fc', 'mxln-gh', 'mxln-gk', 'mxln-mehr', 'mxln-opt', 'mxln-pr', 'mxln-rot', 'mxln-tr', 'mxln-tz', 'mxln-weg', 'mxln-x', 'mxln-xt', 'mxln-zi', 'mxln-bk', 'mxln-dnb', 'mxln-dx', 'mxln-zur', 'mxln-lnk', 'mxln-kc', 'mxln-sg', 'mxln-zkn', 'mxln-zynb', 'mxln-zq-j', 'mxln-zq-n', 'mxln-mb' ); }
function mxln_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$css = <<<'CSS'
.mxln{max-width:none;margin:0 auto 14px;color:#14112b;font-size:16px;line-height:1.4}.mxln *,.mxln-sh *{box-sizing:border-box}.mxln [hidden],.mxln-karte.mxln-ci{background:#efebff;background:color-mix(in srgb,var(--c) 11%,#fff);border-width:3px}.mxln-karte.mxln-ci>.mxln-kt{background:var(--c);border-left:0;border-radius:10px;color:#fff;padding:8px 12px;margin:0 0 10px}.mxln-karte.mxln-ci>.mxln-kt span{color:#fff;font-size:1.05rem}
.mxln .mxln-ek .mxes-tabs button{font-size:11px!important;letter-spacing:-.2px!important;gap:5px!important;padding:10px 1px!important}.mxln .mxln-ek .mxes-tabs button span{white-space:nowrap!important;text-overflow:clip!important;overflow:visible!important;text-align:center}
.mxln-sh [hidden]{display:none!important}
.mxln button,.mxln-sh button{font-family:inherit;text-transform:none;letter-spacing:0;line-height:1.2;margin:0;box-shadow:none;-webkit-tap-highlight-color:transparent}
.mxln-kopf{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:4px 10px;margin:0 0 10px}.mxln .mxln-kopf p{grid-column:1 / -1;margin:0;font-size:14.5px;line-height:1.35;color:#3b3660}.mxln .mxln-sg{min-height:36px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:13.5px;font-weight:800;cursor:pointer}.mxln .mxln-kopf h2{margin:0;padding:0;font-size:24px;font-weight:800;color:#14112b;text-transform:none;letter-spacing:0}
.mxln-tabs.v2{grid-template-columns:repeat(2,1fr)}.mxln-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;margin:0 0 14px;padding:4px;border-radius:16px;background:#ece8fb}
.mxln .mxln-tabs button{min-height:46px;padding:0 4px;border:0;border-radius:12px;background:transparent;color:#4a3c8f;font-size:15px;font-weight:800;cursor:pointer}.mxln .mxln-tabs button.on{background:#2a1670;color:#f3d27a}
.mxln-karte{margin:0 0 12px;padding:14px;border-radius:18px;background:#fff;border:1px solid #e3ddf7}.mxln-lade{padding:30px 0;text-align:center;color:#6a6585}
.mxln-kt{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxln-kt small{font-size:12.5px;font-weight:700;color:#4b2fd0;white-space:nowrap}
.mxln-nk{margin:0 0 12px;padding:16px;border-radius:18px;background:linear-gradient(135deg,#2a1670,#4b2fd0 60%,#7c4dff);color:#fff}
.mxln-nk small{display:block;font-size:12.5px;font-weight:700;color:#f3d27a}.mxln-nk b{display:block;margin:2px 0 12px;font-size:21px;font-weight:800;line-height:1.25;color:#fff}
.mxln-pills{display:flex;flex-wrap:wrap;gap:6px}.mxln-pill{display:inline-flex;align-items:center;min-height:28px;padding:0 10px;border-radius:99px;background:rgba(255,255,255,.16);font-size:12.5px;font-weight:800;color:#efe9ff;white-space:nowrap}.mxln-pill.ok{background:#e0b040;color:#241457}
.mxln-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxln-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.mxln .mxln-opt,.mxln-sh .mxln-opt{min-height:48px;padding:6px 8px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}.mxln .mxln-opt.on,.mxln-sh .mxln-opt.on{background:#7c4dff;border-color:#7c4dff;color:#fff}
.mxln .mxln-opt.da:not(.on){border-color:#7fcf98;background:#e8f7ec}
.mxln .mxln-gg{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:8px;margin:12px 0 0}
.mxln .mxln-gk,.mxln-sh .mxln-gk{position:relative;display:flex;align-items:center;gap:8px;width:100%;min-height:54px;margin:0;padding:8px 12px;border:2px solid #d9cffa;border-radius:16px;background:#fff;color:#14112b;font-size:14.5px;font-weight:800;line-height:1.2;text-align:left;cursor:pointer}
.mxln .mxln-gk.on,.mxln-sh .mxln-gk.on{border-color:#7c4dff;background:#efe9ff}
.mxln-gi{flex:none;font-size:22px;line-height:1}.mxln-gn{flex:1 1 auto;min-width:0;overflow-wrap:anywhere}
.mxln .mxln-gk em,.mxln-sh .mxln-gk em{flex:none;min-width:22px;padding:1px 7px;border-radius:999px;background:#7c4dff;color:#fff;font-size:12.5px;font-style:normal;font-weight:800;text-align:center}
.mxln .mxln-gc,.mxln-sh .mxln-gc{margin:12px 0 0;padding:12px;border-radius:16px;background:#f6f4fd}

.mxln .mxln-bg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.mxln .mxln-bk,.mxln a.mxln-bk{display:flex;align-items:center;gap:10px;width:100%;min-height:64px;margin:0;padding:10px 12px;border:2px solid #d9cffa;border-radius:16px;background:#fff;color:#14112b;text-align:left;text-decoration:none!important;cursor:pointer;box-sizing:border-box}
.mxln .mxln-bk.ok{border-color:#9fd8b3;background:#f1faf4}
.mxln-bk i{flex:none;font-style:normal;font-size:24px;line-height:1}.mxln-bk span{display:block;min-width:0}.mxln-bk b{display:block;font-size:14.5px;font-weight:800;line-height:1.2;color:#14112b}.mxln-bk small{display:block;margin-top:2px;font-size:12.5px;line-height:1.25;color:#6a6585}.mxln-bk.ok small{color:#1a7a3c;font-weight:700}
.mxln-fbk{margin:0 0 14px}.mxln-fh{display:block;margin:-4px 0 8px;font-size:12.5px;color:#6a6585}.mxln-slots{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 14px}
.mxln-zyt{margin:0 0 12px;padding:12px 14px;border-radius:14px;background:#f6f4fd;font-size:14.5px;line-height:1.45;color:#14112b}
.mxln .mxln-dn,.mxln-sh .mxln-dn{display:flex;align-items:center;justify-content:center;gap:12px;margin:0 0 12px}.mxln .mxln-dn b,.mxln-sh .mxln-dn b{min-width:150px;text-align:center;font-size:15.5px;color:#2a1670}
.mxln .mxln-dnb,.mxln a.mxln-dnb,.mxln button.mxln-dnb,.mxln-sh .mxln-dnb,.mxln-sh button.mxln-dnb{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;margin:0;padding:0;border:2px solid #d9cffa;border-radius:50%;background:#fff;color:#4b2fd0;font-size:24px;font-weight:800;line-height:1;text-decoration:none!important;cursor:pointer}
.mxln .mxln-dnb.zu,.mxln-sh .mxln-dnb.zu{opacity:.35;cursor:default}
.mxln .mxln-zur,.mxln a.mxln-zur{display:inline-flex;align-items:center;min-height:40px;padding:0 14px;margin:0 0 8px;border-radius:999px;border:1.5px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:14px;font-weight:700;text-decoration:none!important}
.mxln .mxln-lnk,.mxln a.mxln-lnk{display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-weight:800;text-decoration:none!important}
.mxln-sub .mxln-essen{margin:0 0 14px}
@media(max-width:380px){.mxln .mxln-bg{grid-template-columns:1fr}}
.mxln-lb{margin:14px 0 8px;font-size:13.5px;font-weight:800;color:#6a6585}.mxln-karte>.mxln-lb:first-child{margin-top:0}
.mxln-f5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;justify-items:center}
.mxln .mxln-fc{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;width:100%;min-height:62px;padding:4px 2px;border-radius:16px;border:2px solid #cdbfff;background:#fff;color:#14112b;cursor:pointer}
.mxln-fc i{font-style:normal;font-size:26px;line-height:1}.mxln-fc span{font-size:11.5px;font-weight:700;color:#6a6585}.mxln-fc.z i{font-size:20px;font-weight:800;color:#4b2fd0}
.mxln .mxln-fc.on{border-color:#7c4dff;background:#7c4dff}.mxln-fc.on span,.mxln-fc.on.z i{color:#fff}
.mxln-f5l{display:flex;justify-content:space-between;margin:5px 2px 0;font-size:11.5px;color:#6a6585}
.mxln-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxln .mxln-chip,.mxln-sh .mxln-chip{min-height:42px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}
.mxln .mxln-chip.on,.mxln-sh .mxln-chip.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxln .mxln-mehr,.mxln-sh .mxln-mehr{border-style:dashed;color:#6a6585}
.mxln .mxln-ddk,.mxln-sh .mxln-ddk{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:46px;margin:0;padding:6px 14px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:15px;font-weight:700;text-align:left;cursor:pointer}.mxln-ddk i{font-style:normal;font-size:22px;line-height:1;color:#9a8fcf;transition:transform .2s}.mxln-ddk.auf i{transform:rotate(90deg)}
.mxln-ddl{max-height:260px;overflow:auto;margin:6px 0 0;border:1.5px solid #e3ddf7;border-radius:14px;background:#fff}.mxln .mxln-ddo,.mxln-sh .mxln-ddo{display:flex;align-items:center;gap:10px;width:100%;min-height:44px;margin:0;padding:6px 14px;border:0;border-bottom:1px solid #efeafc;border-radius:0;background:transparent;color:#14112b;font:inherit;font-size:15px;text-align:left;cursor:pointer}.mxln-ddo:last-child{border-bottom:0}.mxln-ddo i{display:inline-flex;align-items:center;justify-content:center;flex:0 0 22px;width:22px;height:22px;border:1.5px solid #cdbfff;border-radius:7px;font-style:normal;font-size:14px;font-weight:800;color:#fff}.mxln-ddo.on i{background:var(--c,#3a78d1);border-color:var(--c,#3a78d1)}.mxln-ddo.on{font-weight:800}
.mxln-dda{margin-top:8px}.mxln-mtw{margin:14px 0 0}.mxln-ddg{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:42px;margin:0;padding:6px 14px;border:0;border-bottom:1px solid #e3ddf7;border-radius:0;background:#f4f0ff;color:#4b2fd0;font:inherit;font-size:14px;font-weight:800;text-align:left;cursor:pointer}.mxln-ddb[hidden]{display:none}.mxln-ddw{display:block;margin:0;padding:0;border:0;background:none;min-height:0}.mxln .mxln-di,.mxln-sub .mxln-di{flex:1;min-width:0;height:44px;margin:0;padding:0 10px;border:2px solid #cdbfff;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-weight:800;text-align:center}.mxln .mxln-sel,.mxln-sh .mxln-sel{display:block;width:100%;min-height:46px;margin:0;padding:6px 12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:15px;font-weight:700}
.mxln .mxln-in,.mxln-sh .mxln-in,.mxln .mxln-ta,.mxln-sh .mxln-ta{display:block;width:100%;max-width:none;margin:0;padding:12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4;box-shadow:none}
.mxln .mxln-in,.mxln-sh .mxln-in{min-height:46px;padding:0 12px}.mxln .mxln-ta,.mxln-sh .mxln-ta{min-height:92px;resize:vertical}.mxln .mxln-ta.gr,.mxln-sh .mxln-ta.gr{min-height:170px}.mxln .mxln-in:focus,.mxln-sh .mxln-in:focus,.mxln .mxln-ta:focus,.mxln-sh .mxln-ta:focus{outline:0;border-color:#7c4dff}
.mxln-ez{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px}
.mxln .mxln-pr,.mxln-sh .mxln-pr{min-height:48px;padding:0 16px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:15.5px;font-weight:800;cursor:pointer}.mxln .mxln-pr:disabled,.mxln-sh .mxln-pr:disabled{opacity:.6}
.mxln .mxln-gh,.mxln-sh .mxln-gh{min-height:48px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0!important;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center;text-align:center}
.mxln-fq{margin:0 0 10px;font-size:17px;font-weight:800;line-height:1.3;color:#2a1670}.mxln-fa{margin:0 0 10px;padding:12px;border-radius:14px;background:#f6f4fd;font-size:15.5px;line-height:1.5;white-space:pre-wrap;overflow-wrap:break-word}
.mxln-lbl{display:grid;gap:6px;margin:10px 0 0}.mxln-lbl p{margin:0;padding:9px 12px;border-radius:12px;background:#fbf4dc;font-size:14.5px;color:#4a3800}
.mxln-xk{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:10px}.mxln-xk b{display:block;font-size:15.5px;font-weight:800}.mxln-xk small{display:block;font-size:12.5px;font-weight:700;color:#6a6585}
.mxln .mxln-xt{min-height:48px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:14.5px;font-weight:800;cursor:pointer;white-space:nowrap}.mxln .mxln-xt.on{border-color:#1a9a4a;background:#e3f6ea;color:#17692f}
.mxln-zs{position:relative;display:grid;gap:0}.mxln-zi{display:grid;grid-template-columns:46px 34px minmax(0,1fr);align-items:start;gap:8px;width:100%;padding:7px 0;border:0;border-radius:0;background:transparent;color:#14112b;text-align:left;text-decoration:none!important}
.mxln .mxln-zi{cursor:default}.mxln a.mxln-zi,.mxln button.mxln-zi{cursor:pointer}
.mxln-zi time{padding-top:8px;font-size:12px;font-weight:700;color:#6a6585;text-align:right}.mxln-zi i{position:relative;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#f3efff;font-style:normal;font-size:17px;z-index:1}
.mxln-zi b{display:block;font-size:12.5px;font-weight:800;color:#4b2fd0}.mxln-zi span span{display:block;font-size:14.5px;line-height:1.35;color:#14112b;overflow-wrap:break-word}
.mxln-zs:before{content:"";position:absolute;left:70px;top:14px;bottom:14px;width:2px;background:#e3ddf7}
.mxln-info{margin:0 0 6px;font-size:14.5px;color:#3b3660}
.mxln-liste{display:grid;gap:8px}
.mxln .mxln-tr{display:block;width:100%;padding:11px 14px;border-radius:16px;border:1px solid #e3ddf7;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxln-tr small{display:block;margin:0 0 3px;font-size:12px;font-weight:700;color:#6a6585}.mxln-tr em{display:block;margin:0 0 2px;font-style:normal;font-size:13px;font-weight:800;color:#4b2fd0}.mxln-tr span{display:block;font-size:14.5px;line-height:1.4;overflow-wrap:break-word}
.mxln-such{margin:0 0 10px}
/* Farbteppich nach Monaten (seit 1.539.0): je Bereich ein Streifen mit einem Kästchen pro Tag, alle Streifen stehen Tag für Tag untereinander */
.mxln-mn{display:flex;align-items:center;justify-content:center;gap:12px;margin:10px 0 0}.mxln-mn b{min-width:150px;text-align:center;font-size:16px;font-weight:800;color:#14112b}
.mxln-mg{display:grid;grid-template-columns:auto minmax(0,1fr);gap:5px 8px;align-items:center;margin:10px 0 0}
.mxln-ml{font-size:11.5px;font-weight:800;color:#3b3660;line-height:1;white-space:nowrap}
.mxln-ms{display:grid;grid-template-columns:repeat(31,minmax(0,1fr));gap:1.5px;min-width:0}
.mxln-ms i{display:block;height:26px;border-radius:3px;background:#fff;font-style:normal;box-sizing:border-box}
.mxln-ms i.le{box-shadow:inset 0 0 0 1px #d6d1e6}
.mxln-ms i.zu{background:transparent}
.mxln-ms i.zp,.mxln-ms i.ze{position:relative;overflow:hidden}.mxln-ms i.zp::after,.mxln-ms i.ze::after{content:"";position:absolute;left:0;right:0;bottom:0;height:34%;max-height:7px;background:#7a1f4d}.mxln-ms i.ze::after{background:#e0a60f}
.mxln-fblg{margin:10px 0 0;padding:9px 12px;border-radius:12px;background:#f4f2fa;font-size:13.5px;color:#14112b}.mxln-fblg>b{display:block;margin:0 0 7px}.mxln-fbzl{display:grid;grid-template-columns:repeat(auto-fit,minmax(112px,1fr));gap:7px 10px}.mxln-fbzl>span{display:flex;align-items:center;gap:7px}.mxln-fbzl i{flex:0 0 22px;height:22px;border-radius:5px}.mxln-fbzl b{display:block;font-size:13px;line-height:1.2}.mxln-fbzl small{display:block;font-size:11.5px;color:#5d5878;line-height:1.2}
.mxln-zl{display:flex;flex-wrap:wrap;align-items:center;gap:6px 16px;margin:8px 0 2px;padding:8px 12px;border-radius:12px;background:#f4f2fa;font-size:13.5px;font-weight:700;color:#14112b}.mxln-zl span{display:inline-flex;align-items:center;gap:6px}.mxln-zl small{font-weight:500;color:#5d5878;font-size:12.5px}.mxln-zb{display:inline-block;width:18px;height:18px;border-radius:4px;background:#fff;box-shadow:inset 0 0 0 1px #d6d1e6;position:relative;overflow:hidden}.mxln-zb::after{content:"";position:absolute;left:0;right:0;bottom:0;height:7px;background:#7a1f4d}.mxln-zb.ze::after{background:#e0a60f}
@media(min-width:760px){.mxln-ms i.zp::before,.mxln-ms i.ze::before{position:absolute;top:2px;left:0;right:0;text-align:center;font-size:12px;line-height:1}.mxln-ms i.zp::before{content:"🩸"}.mxln-ms i.ze::before{content:"🌸"}.mxln-mv .mxln-ms i.zp::before,.mxln-mv .mxln-ms i.ze::before{content:none}}
.mxln-ms i.zk{background:transparent}
.mxln-ms i.h{border-bottom:3px solid #14112b}
.mxln-ms i.s,.mxln-ms i.le.s{box-shadow:0 0 0 2px #14112b;position:relative;z-index:1}
.mxln-mg.o .mxln-ms{cursor:pointer}
.mxln-ms.mxln-mz{cursor:default}.mxln-ms.mxln-mz i{display:flex;justify-content:center;height:auto;background:transparent;font-size:9.5px;font-weight:700;color:#6a6585;line-height:1;white-space:nowrap;overflow:visible}
.mxln-md{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;margin:10px 0 0;padding:9px 12px;border-radius:12px;background:#f1f2f6;font-size:13.5px;line-height:1.35;color:#14112b}.mxln-md span{flex:1 1 180px;min-width:0}.mxln-md b{font-weight:800}
.mxln-mv{margin:16px 0 0}.mxln-mv>b{display:block;font-size:14px;font-weight:800;color:#14112b}.mxln-mv .mxln-mg{margin:6px 0 0;gap:4px 8px}.mxln-mv .mxln-ms i{height:18px}
.mxln-tpr{display:flex;flex-wrap:nowrap;gap:6px;margin:10px 0 8px;overflow-x:auto;-webkit-overflow-scrolling:touch;padding-bottom:2px}.mxln-tpt{flex:0 0 auto;min-height:34px;margin:0;padding:0 13px;border-radius:999px;border:1.5px solid #cfc8e6;background:#fff;color:#14112b;font-family:inherit;font-size:13px;font-weight:800;line-height:1;cursor:pointer;white-space:nowrap}.mxln-tpt.on{background:#4f9a45;border-color:#4f9a45;color:#fff}
.mxln-mb{min-height:26px;min-width:44px;margin:0;padding:0 8px;border-radius:999px;border:1.5px solid #cfc8e6;background:#fff;color:#14112b;font-family:inherit;font-size:11.5px;font-weight:800;line-height:1;cursor:pointer}
.mxln-mb.on{background:#14112b;border-color:#14112b;color:#fff}
.mxln-mk{margin:8px 0 0;border-top:1px solid #e6e2f3}.mxln-mk>summary{display:flex;justify-content:space-between;align-items:center;min-height:44px;cursor:pointer;list-style:none;font-size:14px;font-weight:800;color:#14112b}.mxln-mk>summary::-webkit-details-marker{display:none}.mxln-mk>summary::after{content:"▾";color:#6a6585}.mxln-mk[open]>summary::after{content:"▴"}.mxln-mk .mxln-mg{margin:0 0 10px;gap:4px 8px}.mxln-mk .mxln-ms i{height:18px}
.mxln-gzv{margin:0 0 8px}.mxln-gzv .mxln-zq-typ{margin:0 0 8px}.mxln-gzv .mxln-zq-typ b{font-size:15px}.mxln-gzn{margin:8px 0 0}.mxln-gzn:empty,.mxln-gzv:empty{display:none}.mxln-gzn .mxln-zq-i{margin:0}
.mxln-mt{margin:20px 0 0;padding:14px 0 0;border-top:1px solid #e6e2f3;font-size:15.5px;font-weight:800;color:#14112b}
@media(min-width:760px){.mxln-sc.mxln-tpb{max-width:min(1120px,94vw)}.mxln-sc.mxln-tpb .mxln-ms{gap:4px}.mxln-sc.mxln-tpb .mxln-ms i{height:34px;border-radius:6px}.mxln-ms{gap:3px}.mxln-ms i{height:30px;border-radius:5px}.mxln-mv .mxln-ms i{height:22px}.mxln-ml{font-size:13px}.mxln-ms.mxln-mz i{font-size:11px}.mxln-mb{font-size:12.5px}}
.mxln-tp{display:grid;grid-template-columns:26px repeat(12,minmax(0,1fr));grid-template-rows:auto repeat(7,auto);gap:4px}.mxln-tl{align-self:center;font-size:11.5px;font-weight:800;color:#6a6585;line-height:1}.mxln-tm{justify-self:start;white-space:nowrap;margin:0 0 2px}
.mxln .mxln-tz{display:block;width:100%;aspect-ratio:1/1;min-height:0;padding:0;border:0;border-radius:6px;background:#eceaf5;cursor:pointer}.mxln .mxln-tz.zu{background:transparent;cursor:default}.mxln .mxln-tz.h{box-shadow:0 0 0 2px #2a1670}
.mxln-leg{display:flex;flex-wrap:wrap;align-items:center;gap:4px 6px;margin:10px 0 0;font-size:12.5px;font-weight:700;color:#3b3660}.mxln-leg i{display:block;width:14px;height:14px;border-radius:4px}
.mxln-zk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxln-zk div{padding:10px 6px;border-radius:14px;background:#f6f4fd;text-align:center}.mxln-zk b{display:block;font-size:22px;font-weight:800;color:#4b2fd0;line-height:1.1}.mxln-zk small{display:block;margin-top:2px;font-size:12px;font-weight:700;color:#6a6585}
.mxln-glas{display:grid;grid-template-columns:92px minmax(0,1fr);align-items:center;gap:14px}.mxln-glas svg{display:block;width:92px;height:auto}.mxln-glas b{display:block;font-size:26px;font-weight:800;color:#b07d00;line-height:1.1}.mxln-glas small{display:block;font-size:13px;font-weight:700;color:#6a6585}
html body .mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh .mxln-glk p.mxln-gl-l.mxln-gl-l.mxln-gl-l.mxln-gl-l.mxln-gl-l{color:#4a3000!important;-webkit-text-fill-color:#4a3000!important}html body .mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh .mxln-glk p.mxln-info.mxln-info.mxln-info.mxln-info.mxln-info{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}.mxln-gl-l{margin:16px 0 6px;font-size:12px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#17696a}.mxln-glb small{display:block;margin:0 0 4px;font-size:12px;font-weight:800;color:#17696a}
.mxln-gjk{display:block;padding:16px;border-radius:18px;background:#fbf4dc;border:1.5px solid #ecd58c}.mxln-gjk .mxln-glas{grid-template-columns:76px minmax(0,1fr);gap:16px}.mxln-gjk .mxln-glas svg{width:76px}.mxln-gjk .mxln-glas b{font-size:34px}.mxln-gjk .mxln-gz{display:block;width:100%;min-height:42px;margin:14px 0 0;padding:0 16px;border:0;border-radius:999px;background:#d9a520;color:#fff;font-family:inherit;font-size:14.5px;font-weight:800;cursor:pointer}.mxln-gjk .mxln-gz[hidden]{display:none}.mxln-gjk .mxln-zug{margin:12px 0 0;background:#fff}.mxln-gjk .mxln-zug[hidden]{display:none}
.mxln .mxln-kc.mxln-uk.ok>i{width:26px!important;height:26px!important;border-radius:50%!important;background:#2fa36b!important;color:#fff!important;font-size:15px!important;font-weight:800}
.mxln-zug{margin:12px 0 0;padding:14px;border-radius:16px;background:#fbf4dc;border:1.5px solid #ecd58c}.mxln-zug small{display:block;font-size:12px;font-weight:800;color:#7a5600}.mxln-zug p{margin:4px 0 0;font-size:16px;line-height:1.45;color:#3a2c00}
.mxln-erg{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:8px;margin:12px 0 0;text-align:center}.mxln-erg div{padding:10px 6px;border-radius:14px;background:#f6f4fd}.mxln-erg b{display:block;font-size:22px;font-weight:800;color:#4b2fd0}.mxln-erg small{display:block;font-size:12px;font-weight:700;color:#6a6585}.mxln-erg em{font-style:normal;font-size:20px;color:#7c4dff}
.mxln-fb{display:block;height:7px;margin:8px 0 0;border-radius:99px;background:#eceaf5;overflow:hidden}.mxln-fb u{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#7c4dff,#e0b040);text-decoration:none}
.mxln-fz{display:grid;grid-template-columns:34px minmax(0,1fr);align-items:start;gap:10px;padding:9px 0;border-top:1px solid #eeeaf9;color:#14112b!important;text-decoration:none!important}.mxln-fz:first-child{border-top:0}
.mxln-fz i{display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#f3efff;font-style:normal;font-size:17px}.mxln-fz small{display:block;font-size:12px;font-weight:800;color:#4b2fd0}.mxln-fz span span{display:block;font-size:14.5px;line-height:1.4;overflow-wrap:break-word}
.mxln-wege{display:grid;gap:8px}.mxln .mxln-weg{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:0 14px;border-radius:14px;border:1px solid #e3ddf7;background:#fff;color:#14112b!important;font-size:15px;font-weight:800;text-decoration:none!important}.mxln-weg span{color:#7c4dff}
.mxln-fuss{margin:14px 0 4px;text-align:center;font-size:13px;color:#6a6585}.mxln-fuss a{color:#4b2fd0;font-weight:700}
html.mxln-lock,html.mxln-lock body{overflow:hidden!important}
.mxln-sh{position:fixed;inset:0;z-index:2147483003;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62);font-size:16px;line-height:1.4;color:#14112b}
.mxln-sc{position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:92%;background:#f5f3fb;border-radius:22px 22px 0 0}
@media(min-width:700px){.mxln-sh{align-items:center}.mxln-sc{border-radius:22px;max-height:88vh;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxln-sk{display:grid;grid-template-columns:minmax(0,1fr) 44px;align-items:center;gap:8px;padding:14px 14px 8px 18px}.mxln-sk b{display:block;font-size:19px;font-weight:800;line-height:1.25}.mxln-sk small{display:block;margin-top:2px;font-size:13.5px;color:#6a6585}
.mxln-sh .mxln-x{width:44px;height:44px;padding:0;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:18px;font-weight:700;cursor:pointer}
.mxln-sb{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:4px 18px 14px}
.mxln-sf{display:grid;grid-template-columns:1fr 1.5fr;gap:10px;padding:10px 16px calc(env(safe-area-inset-bottom,0px) + 14px);border-top:1px solid #e0d9f7}.mxln-sf.ein{grid-template-columns:1fr}
.mxln-sh .mxln-rot{min-height:48px;padding:0 12px;border-radius:999px;border:2px solid #f1c3cf;background:#fff;color:#b4234a;font-size:15px;font-weight:800;cursor:pointer}
.mxln-je{margin:8px 0 0;font-size:14px;font-weight:700;color:#b4234a}
.mxln-tx{margin:4px 0 10px;padding:14px;border-radius:16px;background:#fff;border:1px solid #e3ddf7;font-size:16px;line-height:1.55;white-space:pre-wrap;overflow-wrap:break-word}
.mxln-pz{margin:0 0 6px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #e3ddf7;font-size:14.5px;overflow-wrap:break-word}.mxln-pz small{display:block;font-size:12px;font-weight:700;color:#6a6585}
.mxln-lk{display:block;margin:12px 0 0;text-align:center;font-size:13.5px;font-weight:700;color:#4b2fd0}
.mxln-ts{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 14px);z-index:2147483004;transform:translate(-50%,-8px);width:max-content;max-width:90%;padding:9px 16px;border-radius:99px;background:#17692f;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxln-ts.on{opacity:1;transform:translate(-50%,0)}.mxln-ts.bad{background:#b4234a;border-radius:16px}
.mxln-tbw{display:block}.mxln .mxln-tr.sel{border-color:#7c4dff;background:#f3efff}.mxln-sel{min-height:40px;padding:0 10px;border-radius:12px;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:14px;font-weight:700;max-width:100%}.mxln-dz{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1fr) minmax(0,1.25fr);gap:6px;margin:0 0 12px}.mxln-dz .mxln-sel{width:100%;min-width:0;padding:0 6px;font-size:13px;text-overflow:ellipsis}
.mxln-ib{padding:4px 2px 8px}.mxln-if{display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;padding:10px 0 0;border-top:1px solid #e0d9f7;margin-top:10px}
@media(min-width:980px){.mxln .mxln-pane.mxln-tbm{column-count:1}.mxln-tbw{display:grid;grid-template-columns:minmax(320px,2fr) minmax(0,3fr);gap:16px;align-items:start}.mxln-tbl{order:1}.mxln-tbr{order:2;position:sticky;top:70px}}
.mxln-dy{display:grid;grid-template-columns:minmax(0,1fr) auto auto auto auto;align-items:center;gap:6px;margin:0 0 6px;padding:5px 8px 5px 12px;border-radius:14px;border:1px solid #e3ddf7;background:#fff}.mxln-dy.ok{background:#eefaf2;border-color:#bfe6cc}.mxln-dy.ein{display:flex;align-items:center;gap:4px;padding:0;border:0;background:transparent}.mxln-dy.ein .mxln-opt{flex:1;min-width:0;min-height:40px;margin:0}.mxln .mxln-dy .mxln-dnb{width:34px;height:34px;font-size:20px}.mxln .mxln-dy .mxln-pr{min-height:34px;padding:0 12px;margin:0}.mxln .mxln-dy .mxln-dx{width:30px;height:30px;margin:0;padding:0;border:0;border-radius:50%;background:transparent;color:#a99fd6;font-size:15px;font-weight:700;cursor:pointer}.mxln-dy input{min-height:38px;margin:0}.mxln-dy span{font-weight:800;font-size:15px}.mxln-dy em{font-style:normal;font-size:13px;font-weight:700;color:#4b2fd0}
.mxln-pane2{margin:0 0 12px}
.mxln-nk .mxln-fb{margin:0 0 2px;background:rgba(255,255,255,.22)}.mxln-nk .mxln-fb u{background:#e0b040}.mxln-nk .mxln-pills{margin-top:12px}
.mxln .mxln-ik{position:relative;display:block;width:100%;margin:0 0 12px;padding:0 138px;border:0;background:transparent;color:#fff!important;text-align:center;cursor:pointer;box-shadow:none}.mxln-it b{display:block;margin:0!important;font-size:24px;font-weight:800;line-height:1.15;color:#fff}.mxln .mxln-it small{display:block;margin-top:3px;font-size:14.5px;font-weight:600;color:#d9ccff}.mxln .mxln-ik .mxln-ie{position:absolute;right:0;top:50%;margin-top:-26px;display:flex;align-items:center;justify-content:center;gap:8px;min-width:52px;height:52px;padding:0 16px;box-sizing:border-box;border-radius:26px;background:#fff;color:#4b2fd0!important;font-size:15px;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,.35)}.mxln-ie i{font-style:normal;font-size:24px;line-height:1}.mxln-ie span{white-space:nowrap}.mxln-ib[hidden]{display:none}.mxln .mxln-sg{display:block;width:100%;margin:12px 0 0;padding:10px 14px;border:0;border-radius:12px;background:rgba(255,255,255,.16);color:#fff!important;font-size:14px;font-weight:800;text-align:center;cursor:pointer;box-shadow:none}.mxln-nk.zu .mxln-ik{margin-bottom:12px}
@media(max-width:560px){.mxln .mxln-ik{padding:0}.mxln-it b{font-size:20px;padding:0 54px}.mxln .mxln-it small{font-size:12.5px;margin-top:9px}.mxln .mxln-ik .mxln-ie{top:-4px;right:-6px;margin-top:0;width:38px;min-width:38px;height:38px;padding:0}.mxln-ie span{display:none}.mxln-ie i{font-size:17px}}
.mxln-nkt{display:flex;align-items:center;justify-content:space-between;gap:10px}.mxln-nkt small{display:block}.mxln-nk .mxln-nke{margin:12px 0 0;font-size:13.5px;line-height:1.45;color:#e4dcff}.mxln-nk b{margin-bottom:8px}
.mxln .mxln-fr{margin:0 0 14px;border:3px solid var(--c,#7c5cff);border-radius:20px;overflow:hidden;background:#fff}.mxln .mxln-fr>.mxln-grp,.mxln .mxln-fr>.mxln-ubh{margin:0!important;border-radius:0!important;padding:11px 16px!important;width:auto!important}.mxln .mxln-fr>.mxln-kg{margin:0!important;padding:12px}.mxln .mxln-fr .mxln-kc{background:color-mix(in srgb,var(--fc,#7c5cff) 7%,#fff)!important;border-color:color-mix(in srgb,var(--fc,#7c5cff) 40%,#fff)!important}
.mxln .mxln-sett{display:flex;align-items:center;justify-content:center;min-height:46px;margin:0 0 14px;padding:0 14px;border-radius:14px;border:1.5px solid rgba(201,164,92,.7);background:rgba(201,164,92,.12);color:#f3e3b0!important;font-weight:800;font-size:15px;text-decoration:none!important}
.mxln-kg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:1fr;gap:10px;margin:0 0 12px}.mxln-kg>:last-child:nth-child(odd){grid-column:1 / -1}
.mxln .mxln-kc{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:3px;width:100%;min-height:104px;margin:0;padding:12px;border:2px solid var(--c,#cdbfff);border-radius:18px;background:#fff;background:color-mix(in srgb,var(--c,#cdbfff) 9%,#fff);color:#14112b;text-align:left;cursor:pointer}
.mxln-kc i{font-style:normal;font-size:26px;line-height:1.1}.mxln-kc b{display:block;font-size:15px;font-weight:800;line-height:1.2;color:#14112b}.mxln-kc small{display:block;font-size:12.5px;line-height:1.25;color:#55507a}
.mxln .mxln-kc.ok{border-color:#2fa36b;background:#e9f7ef}.mxln-kc.ok i{display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;background:#2fa36b;color:#fff;font-size:17px;font-weight:800}.mxln-kc.ok small{color:#17692f;font-weight:700}
.mxln .mxln-kc.sel{box-shadow:0 0 0 3px #2a1670}
.mxln-h2l>*,.mxln-h2r>*{margin:0 0 12px}.mxln-mt .mxln-kt em{font-style:normal;color:#4b2fd0}.mxln .mxln-mw{margin:16px 0 0;text-align:center}
.mxln-un>*{margin:0 0 12px}.mxln-dy.bearb{grid-template-columns:minmax(0,1fr) auto auto}.mxln-dy.neu{flex-wrap:wrap;gap:6px}.mxln-dy.neu .mxln-in{flex:1 1 150px}.mxln-dy .mxln-sel{min-height:38px}
@media(min-width:980px){.mxln-sc.mxln-zyb{max-width:min(940px,94vw)}.mxln-sc.mxln-breit{max-width:min(1120px,94vw);height:88vh}@media(min-width:900px){.mxln-zbr{max-width:min(860px,94vw)!important}}.mxln-sb .mxln-tbr{position:static}.mxln-sb .mxln-tbl>.mxln-karte:last-child{max-height:none;overflow:visible}}
.mxln .mxln-grp,.mxln-h2l>.mxln-grp{display:block;width:100%;box-sizing:border-box;margin:6px 0 8px;padding:7px 14px;border-radius:12px;background:var(--c,#7c5cff);color:#fff!important;font-size:15px;font-weight:800;line-height:1.2;text-align:left}.mxln-h2l>.mxln-kg{margin:0 0 10px}
.mxln-ubh{margin:6px 0 12px;padding:10px 16px;border-radius:14px;background:#5fb37f;color:#fff;font-size:18px;font-weight:800}.mxln-sb .mxln-nackt>.mxln-kt{display:none}
@media(min-width:980px){.mxln-h2r .mxln-cd{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:10px}.mxln-h2r .mxln-cd>.mxln-cs{margin:0;padding:0 10px 10px}.mxln-h2r .mxln-cd>.mxln-mw,.mxln-h2r .mxln-cd>.mxln-cv{grid-column:1 / -1}.mxln-h2r .mxln-cd>.mxln-mw{margin:2px 0 0}.mxln-h2r .mxln-cd>.mxln-cv{padding:8px 10px}.mxln-h2r .mxln-cv>.mxln-dd{margin:0}
.mxln .mxln-h2r .mxln-wg .mxln-fc{min-height:46px;border-radius:12px;gap:0}.mxln-h2r .mxln-wg .mxln-fc i{font-size:20px}.mxln-h2r .mxln-wg .mxln-fc.z i{font-size:17px}.mxln-h2r .mxln-wg .mxln-fc span{font-size:10.5px}.mxln-h2r .mxln-wg .mxln-f5{gap:6px}.mxln .mxln-h2r .mxln-wg .mxln-opt{min-height:40px}.mxln-h2r .mxln-wg .mxln-lb{margin:8px 0 6px}.mxln-h2r .mxln-wg .mxln-fbk{margin:0 0 6px}.mxln-h2r .mxln-wg .mxln-fh{margin:-4px 0 6px;font-size:11.5px}.mxln .mxln-h2r .mxln-wg .mxln-dd{min-height:40px;font-size:14px}.mxln-h2r .mxln-wg .mxln-f5l{margin-top:3px}.mxln-h2r .mxln-karte.mxln-ci>.mxln-kt{margin:0 0 8px;padding:6px 12px}}
@media(min-width:980px){.mxln-kg.mxln-ubg{grid-template-columns:repeat(4,minmax(0,1fr))}.mxln-kg.mxln-ubg>:last-child:nth-child(odd){grid-column:auto}}
.mxln-sb .mxln-karte.mxln-nackt{margin:0 0 12px;padding:0;border:0;background:transparent}
@media(min-width:980px){.mxln-h2{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:14px;align-items:start}.mxln-h2 .mxln-zs{max-height:300px;overflow-y:auto}.mxln-h2r{position:sticky;top:70px}}

.mxln .mxln-ek:not(.auf) .mxes-tp{display:none!important}
.mxln .mxln-ek:not(.auf) .mxes-top{grid-template-columns:96px minmax(0,1fr)!important;padding:14px!important;gap:14px!important}.mxln .mxln-ek:not(.auf) .mxes-mk{grid-template-columns:1fr!important;gap:6px!important}.mxln .mxln-ek:not(.auf) .mxes-mk .mxes-fu{grid-column:auto!important}
.mxln .mxln-ek:not(.auf) .mxes-tabs button{flex-direction:column;gap:2px;padding:6px 2px;font-size:11.5px;white-space:normal;line-height:1.15}.mxln .mxln-ek:not(.auf) .mxes-tabs button span{overflow:visible;text-overflow:clip;white-space:normal}.mxln .mxln-ek:not(.auf) .mxln-ekx{display:none}
.mxln-sh .mxln-ek{position:relative;width:min(1180px,96vw);max-height:92vh;margin:0;overflow:auto;background:#fff;border-radius:18px;padding:12px;box-shadow:0 18px 60px rgba(0,0,0,.45)}.mxln-sh .mxln-ek .mxln-kt{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 10px;padding:8px 12px;font-weight:800;border-radius:10px;border-left:6px solid var(--c,#cdbfff)}.mxln-sh .mxln-ekx{min-height:38px;margin-left:auto}
.mxln .mxln-dd,.mxln-sh .mxln-dd{display:flex;align-items:center;gap:10px;width:100%;min-height:46px;margin:10px 0 0;padding:6px 14px;border:2px solid #d9cffa;border-radius:14px;background:#fff;color:#14112b;font-size:15px;font-weight:800;text-align:left;cursor:pointer}
.mxln .mxln-dd em{flex:1;min-width:0;font-style:normal;font-weight:600;font-size:14px;color:#6a6585;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxln .mxln-dd i{font-style:normal;color:#7c4dff}.mxln .mxln-dd.on{border-color:#7c4dff}
.mxln-cs{margin:12px 0 0;padding:2px 12px 12px;border-radius:14px;border:2px solid color-mix(in srgb,var(--sc,#cdbfff) 45%,#fff);border-left:6px solid var(--sc,#cdbfff);background:color-mix(in srgb,var(--sc,#cdbfff) 8%,#fff)}.mxln-cs>.mxln-lb,.mxln-cs>.mxln-fbk>.mxln-lb{color:var(--sc)}.mxln-cs>.mxln-dd{margin-top:8px}
.mxln-hz{display:block}.mxln-hz>div>*{margin:0 0 12px}.mxln .mxln-pane.mxln-one{column-count:1!important}
@media(min-width:980px){.mxln-hz{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px;align-items:start}.mxln-hz>div:nth-child(3){grid-column:1 / -1}.mxln-hz .mxln-zs{max-height:380px;overflow-y:auto}}
@media(min-width:1180px){.mxln-hz{grid-template-columns:repeat(3,minmax(0,1fr))}.mxln-hz>div:nth-child(3){grid-column:auto}.mxln-hz .mxln-zs{max-height:340px}.mxln-hz{align-items:stretch}.mxln-hz>div{display:flex;flex-direction:column}.mxln-hz>div:nth-child(-n+2)>:last-child{flex:1;display:flex;flex-direction:column}.mxln-hz>div:nth-child(-n+2)>:last-child .mxln-ta{flex:1;min-height:90px}
.mxln-hz>div:nth-child(3)>.mxln-mt{flex:1;contain:size;min-height:280px;display:flex;flex-direction:column}.mxln-mt .mxln-zs{flex:1;min-height:0;max-height:none;overflow-y:auto}}
.mxln .mxln-zs .mxln-zi{grid-template-columns:62px 34px minmax(0,1fr)}
.mxln-karte{border:2px solid var(--c,#e3ddf7)}.mxln .mxln-kt{padding:6px 10px;border-left:6px solid var(--c,#cdbfff);border-radius:0 10px 10px 0;background:#f6f4fd;background:color-mix(in srgb,var(--c,#cdbfff) 14%,#fff)}
.mxln-sh [hidden]{display:none!important}
.mxln-sh .mxln-fc{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;width:100%;min-height:56px;padding:4px 2px;border-radius:16px;border:2px solid #cdbfff;background:#fff;color:#14112b;cursor:pointer;box-shadow:none}
.mxln-sh .mxln-fc i{font-style:normal;font-size:20px;font-weight:800;color:#4b2fd0}.mxln-sh .mxln-fc.on{border-color:#7c4dff;background:#7c4dff}.mxln-sh .mxln-fc.on i{color:#fff}
.mxln-zyi p{margin:0 0 8px}.mxln-zyi p:last-child{margin:0}
@media(min-width:980px){.mxln-tbl>.mxln-karte:last-child{max-height:calc(100vh - 150px);overflow-y:auto}}

.mxln .mxln-zk.rz,.mxln-sh .mxln-zk.rz{gap:10px}.mxln-zk.rz div{display:flex;flex-direction:column;padding:0;background:#fff;border:2px solid #d5d7e0;border-radius:14px;overflow:hidden}.mxln-zk.rz b{padding:12px 4px 8px;background:#e9f2e5;background:color-mix(in srgb,var(--c,#4f9a45) 14%,#fff);color:color-mix(in srgb,var(--c,#4f9a45) 70%,#000);font-size:26px}.mxln-zk.rz small{flex:1;display:flex;align-items:center;justify-content:center;overflow-wrap:anywhere;hyphens:auto;line-height:1.25;margin:0;padding:8px 2px;background:#f1f2f6;color:#4a4a63;font-size:11.5px;border-top:2px solid #d5d7e0}
.mxln .mxln-zyst,.mxln-sh .mxln-zyst{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxln .mxln-zyst .mxln-chip,.mxln-sh .mxln-zyst .mxln-chip{border-radius:12px;text-align:center;padding:0 6px}
.mxln-zq-th{margin:0 0 10px;font-size:13.5px;line-height:1.45;color:#5d5878}.mxln-zq-ts{max-height:460px;overflow:auto;display:grid;gap:8px;padding:2px}.mxln-zq-t{padding:10px 12px;border-radius:14px;border:2px solid #f0d3df;background:#fdf6f9}.mxln-zq-t.heute{border-color:#d0527e;background:#fbe9f0}.mxln-zq-k{display:flex;justify-content:space-between;gap:8px;align-items:baseline}.mxln-zq-k b{font-size:14.5px}.mxln-zq-k small{font-size:12px;font-weight:700;color:#8a3c5c}.mxln-zq-s{margin:4px 0 8px;font-size:14px}.mxln-zq-b{display:flex;gap:8px;flex-wrap:wrap}.mxln-zq-b button{flex:1;min-width:130px;padding:8px 10px;border-radius:12px;border:2px solid #e3d9de;background:#fff;font-weight:700;font-size:13.5px;cursor:pointer}.mxln-zq-b .mxln-zq-j.on{background:#2f9e6b;border-color:#2f9e6b;color:#fff}.mxln-zq-b .mxln-zq-n.on{background:#6a6585;border-color:#6a6585;color:#fff}.mxln-zq-vg{display:grid;gap:4px;margin:8px 0}.mxln-zq-vl{font-size:12px;font-weight:800;color:#5d5878;margin-top:6px}.mxln-zq-vr{display:grid;gap:2px}.mxln-zq-vr i{display:block;aspect-ratio:1;min-width:0;border-radius:3px;background:#eceaf3}.mxln-zq-vr i.ok{background:#cfe6d4}.mxln-zq-vr i.un{background:#e6d0d6}.mxln-zq-vr i.x{background:transparent}.mxln-zq-lg{display:flex;flex-wrap:wrap;gap:6px 12px;font-size:12.5px;margin:6px 0}.mxln-zq-lg i{display:inline-block;width:12px;height:12px;border-radius:3px;vertical-align:-1px}.mxln-zq-w{overflow:auto;max-height:420px;margin-top:8px}.mxln-zq-tab{width:100%;border-collapse:collapse;font-size:13px}.mxln-zq-tab th,.mxln-zq-tab td{padding:6px 8px;border-bottom:1px solid #eadde3;text-align:left;vertical-align:top}.mxln-zq-tab th{position:sticky;top:0;background:#fbe9f0;font-size:12px}.mxln-zq-tab tr.heute td{background:#fbe9f0;font-weight:800}.mxln-zq-e{display:grid;gap:8px;margin-top:8px}.mxln .mxln-kc.bg-lb small,.mxln .mxln-kc.bg-glb small{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;padding-bottom:0;margin-bottom:12px}.mxln-glb{margin:6px 0 0;padding:14px 16px;border-radius:14px;background:#eef9f8;border:1.5px solid #bfe5e2;font-size:17px;line-height:1.45;font-weight:700;color:#14112b;overflow-wrap:anywhere}.mxln .mxln-zq-b button:not(.on),.mxln .mxln-zq-b button.mxln-zq-n:not(.on),.mxln .mxln-zq-b button.mxln-zq-j:not(.on){color:#14112b!important;-webkit-text-fill-color:#14112b}.mxln-zq-g .mxln-zq-b button{color:#14112b!important;-webkit-text-fill-color:#14112b}.mxln-zq-g .mxln-zq-b button.on{color:#fff!important;-webkit-text-fill-color:#fff}.mxln-zq-g{margin:8px 0 0;padding:8px 10px;border-radius:12px;background:#f3f8f4;border:1.5px solid #cfe6d4}.mxln-zq-g .mxln-zq-b{margin:6px 0 0}.mxln-zq-g .mxln-zq-o{color:#1f6b4a}.mxln-zq-o{margin:0;font-size:13.5px;font-weight:800;color:#8a3c5c}.mxln-zq-i{display:block;width:100%;box-sizing:border-box;margin:8px 0 0;padding:9px 11px;border-radius:12px;border:2px solid #e3d9de;font-size:14px}.mxln-zq-n2{margin:8px 0 0;font-size:13.5px;line-height:1.4;color:#14112b}@media(min-width:720px){.mxln-zq-ts{grid-template-columns:repeat(2,minmax(0,1fr))}}
.mxln-zyd{display:block;border-top:1px solid #e6e2f3}.mxln-zyd>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;padding:13px 4px;font-weight:800;font-size:16px}.mxln-zyd>summary::-webkit-details-marker{display:none}.mxln-zyd>summary:after{content:"\25BE";color:#5d5878}.mxln-zyd[open]>summary:after{content:"\25B4"}.mxln-zyin{display:block;padding:0 4px 14px}.mxln-zyt0{display:block;padding:0 0 12px}.mxln-zyueb{display:block;margin:0 0 10px;font-weight:800;font-size:16px}.mxln-zyk .mxln-fbk{margin:0}.mxln-zyh{display:grid;grid-template-columns:auto minmax(0,1fr);gap:10px;align-items:stretch;margin:0 0 10px}.mxln-zyn{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:92px;padding:8px 10px;border-radius:14px;background:var(--c,#d0527e);color:#fff}.mxln-zyn b{font-size:30px;font-weight:800;line-height:1;color:#fff}.mxln-zyn small{margin-top:3px;font-size:11.5px;font-weight:700;color:#fff}.mxln-zyp{display:flex;flex-direction:column;justify-content:center;padding:8px 12px;border-radius:14px;border:2px solid color-mix(in srgb,var(--c,#d0527e) 40%,#fff);background:color-mix(in srgb,var(--c,#d0527e) 8%,#fff)}.mxln-zyp b{font-size:16px;font-weight:800;line-height:1.2;color:#14112b}.mxln-zyp small{margin-top:2px;font-size:13px;font-weight:700;color:#55507a}
.mxln-zyr{margin:0 0 10px;display:grid;gap:6px}.mxln-zyr>div{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:12px;background:#f1f2f6}.mxln-zyr i{font-style:normal;font-size:20px;flex:none}.mxln-zyr span{flex:1;min-width:0}.mxln-zyr small{display:block;font-size:12px;color:#6a6585;font-weight:700}.mxln-zyr b{font-size:15px;color:#14112b}.mxln-zyr em{font-style:normal;font-size:12.5px;font-weight:800;color:#6a6585;text-align:right;flex:none;max-width:38%}
.mxln-zyi .mxln-zyx{margin:0 0 10px;font-size:14.5px;line-height:1.5}.mxln-zyi .mxln-zyz{margin:0;padding:9px 12px;border-radius:12px;background:#f1f2f6;font-size:14px;line-height:1.45}.mxln-zyi .mxln-zyz em,.mxln-zyi .mxln-zyl li em{display:block;margin:0 0 2px;font-style:normal;font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:color-mix(in srgb,var(--c,#d0527e) 75%,#000)}.mxln-zyi .mxln-zyl{list-style:none;margin:0 0 10px;padding:0;display:grid;gap:8px}.mxln-zyi .mxln-zyl li{margin:0;padding:9px 12px;border-radius:12px;border:2px solid color-mix(in srgb,var(--c,#d0527e) 35%,#fff);background:color-mix(in srgb,var(--c,#d0527e) 7%,#fff);font-size:14px;line-height:1.45}
/* Lila nur in der Einführungskachel: überall sonst die Bereichsfarbe */
.mxln .mxln-opt.on,.mxln-sh .mxln-opt.on,.mxln .mxln-chip.on,.mxln-sh .mxln-chip.on,.mxln .mxln-fc.on,.mxln-sh .mxln-fc.on{background:var(--c,#3a78d1);border-color:var(--c,#3a78d1);color:#fff}.mxln .mxln-opt,.mxln-sh .mxln-opt,.mxln .mxln-gh,.mxln-sh .mxln-gh,.mxln .mxln-xt,.mxln .mxln-lnk,.mxln .mxln-zur,.mxln .mxln-sel{border-color:color-mix(in srgb,var(--c,#3a78d1) 45%,#fff)}.mxln .mxln-gh,.mxln-sh .mxln-gh,.mxln .mxln-xt,.mxln .mxln-lnk,.mxln .mxln-zur{color:color-mix(in srgb,var(--c,#3a78d1) 75%,#000)!important}.mxln .mxln-fc.z i,.mxln-sh .mxln-fc.z i{color:color-mix(in srgb,var(--c,#3a78d1) 75%,#000)}.mxln .mxln-fc.on i,.mxln-sh .mxln-fc.on i,.mxln .mxln-fc.on.z i{color:#fff}
.mxln .mxln-pr,.mxln-sh .mxln-pr{background:var(--c,#3a78d1)}.mxln .mxln-gk.on,.mxln-sh .mxln-gk.on,.mxln .mxln-tr.sel{border-color:var(--c,#3a78d1);background:color-mix(in srgb,var(--c,#3a78d1) 10%,#fff)}.mxln .mxln-gk em,.mxln-sh .mxln-gk em{background:var(--c,#3a78d1)}.mxln .mxln-in:focus,.mxln-sh .mxln-in:focus,.mxln .mxln-ta:focus,.mxln-sh .mxln-ta:focus,.mxln .mxln-dd.on{border-color:var(--c,#3a78d1)}.mxln .mxln-dd i,.mxln-weg span,.mxln-erg em{color:var(--c,#3a78d1)}
.mxln-kt small,.mxln-zi b,.mxln-tr em,.mxln-fz small,.mxln-lk,.mxln-fuss a,.mxln-dy em,.mxln-zk b,.mxln-erg b,.mxln-mt .mxln-kt em{color:color-mix(in srgb,var(--c,#3a78d1) 75%,#000)}.mxln .mxln-dn b,.mxln-sh .mxln-dn b,.mxln-fq{color:#14112b}.mxln .mxln-dnb,.mxln a.mxln-dnb,.mxln button.mxln-dnb,.mxln-sh .mxln-dnb,.mxln-sh button.mxln-dnb{border-color:color-mix(in srgb,var(--c,#3a78d1) 45%,#fff);color:color-mix(in srgb,var(--c,#3a78d1) 75%,#000)}.mxln-fb u{background:linear-gradient(90deg,var(--c,#3a78d1),#e0b040)}.mxln .mxln-tz.h{box-shadow:0 0 0 2px #14112b}.mxln .mxln-kc.sel{box-shadow:0 0 0 3px #14112b}
.mxln .mxln-fr>.mxln-ubh{background:var(--c,#4f9a45)!important}.mxln-zk div,.mxln-erg div,.mxln-fa,.mxln-zyt{background:#f1f2f6}.mxln .mxln-tabs button.on{background:var(--c,#3a78d1);color:#fff}
.mxln-chip,.mxln-sh .mxln-chip,.mxln .mxln-mehr,.mxln-sh .mxln-mehr{border-color:color-mix(in srgb,var(--c,#3a78d1) 45%,#fff)}.mxln-sc{background:#f5f5f8}.mxln-sf{border-top-color:#e2e3ea}.mxln-sh{background:rgba(15,15,25,.62)}.mxln-zk.rz.zt b{font-size:19px;padding:14px 2px 10px}
.mxln .mxln-in,.mxln-sh .mxln-in,.mxln .mxln-ta,.mxln-sh .mxln-ta,.mxln .mxln-sel,.mxln-sh .mxln-sel{border-color:color-mix(in srgb,var(--c,#3a78d1) 45%,#fff)}
.mxln .mxln-kc.mxln-pk{position:relative;gap:0;min-height:0;padding:0;overflow:visible;justify-content:flex-start}.mxln-pk .mxln-pi{display:block;width:100%;height:92px;margin:0 0 9px;border-radius:15px 15px 0 0;background-color:var(--c);background-size:cover;background-position:center}.mxln-pk b{padding:0 12px}.mxln-pk small{padding:2px 12px 12px}.mxln-pk>i{position:absolute;top:8px;right:8px}.mxln-pk:not(.ok)>i{display:none}
.mxln .mxln-zyw{display:flex;flex-direction:column;width:100%}.mxln .mxln-zyinf{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:34px;margin:0;padding:6px 10px;border:2px solid var(--c,#b8406c);border-bottom:0;border-radius:18px 18px 0 0;background:color-mix(in srgb,var(--c,#b8406c) 14%,#fff);color:#14112b;font-size:13px;font-weight:800;line-height:1.2;font-family:inherit;text-align:left;cursor:pointer}.mxln .mxln-zyinf:after{content:"›";font-size:20px;line-height:1;color:var(--c,#b8406c)}.mxln .mxln-zyw>.mxln-kc{flex:1;border-radius:0 0 18px 18px}.mxln .mxln-zyw>.mxln-pk .mxln-pi{height:58px;border-radius:0}.mxln .mxln-zykn{display:block;margin:auto 10px 10px;padding:8px 10px;border-radius:999px;background:var(--c,#b8406c);color:#fff;font-size:13.5px;font-weight:800;text-align:center}.mxln .mxln-zykn.ok{background:#2fa36b}.mxln .mxln-kc.mxln-warn .mxln-zykn{background:#d98a2b}.mxln .mxln-kc.mxln-warn{border-color:#d98a2b}.mxln .mxln-kc.mxln-warn small{color:#8a5a12;font-weight:700}
.mxln-zys{margin:0 0 12px;border:2px solid var(--c,#d0527e);border-radius:16px;overflow:hidden;background:color-mix(in srgb,var(--c,#d0527e) 6%,#fff)}.mxln-zysh{margin:0;padding:9px 14px;background:var(--c,#d0527e);color:#fff;font-size:14.5px;font-weight:800;line-height:1.2}.mxln-zysb{padding:12px}.mxln-zys .mxln-zq-t{background:#fff}.mxln-zyk1{background:#fff}.mxln-zykurz{margin:0 0 12px;padding:11px 14px;border-radius:12px;background:color-mix(in srgb,var(--c,#d0527e) 14%,#fff);font-size:15px;font-weight:800;color:#14112b}.mxln-zynb{display:block;width:100%;box-sizing:border-box;min-height:48px;margin:4px 0 0;padding:10px 14px;border:2px solid #d0527e;border-radius:999px;background:#fff;color:#a63a62;font-size:15px;font-weight:800;font-family:inherit;cursor:pointer}.mxln-zynb.on{background:#e9f7ef;border-color:#2fa36b;color:#17692f}
.mxln-zys .mxln-zq-ts{display:block;max-height:none;overflow:visible;padding:0}.mxln-zq-q{margin:0;font-size:14.5px;font-weight:800;color:#14112b}.mxln-zq-typ{padding:12px 14px;border-radius:14px;background:color-mix(in srgb,var(--c,#d0527e) 12%,#fff);border:2px solid color-mix(in srgb,var(--c,#d0527e) 40%,#fff)}.mxln-zq-typ small{display:block;font-size:12.5px;font-weight:700;color:#5d5878}.mxln-zq-typ b{display:block;margin-top:3px;font-size:21px;line-height:1.2;color:#14112b}.mxln-zys .mxln-zq-t{display:grid;gap:10px;padding:0;border:0;background:transparent}.mxln-zys .mxln-zq-b{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0}.mxln-zys .mxln-zq-b button:not(.on){min-height:48px;padding:8px 10px;border-radius:14px;border:2px solid #d9cffa;background:#fff;color:#14112b!important;-webkit-text-fill-color:#14112b;font-size:14.5px;font-weight:800;cursor:pointer}.mxln-zys .mxln-zq-b button.on{min-height:48px;padding:8px 10px;border-radius:14px;font-size:14.5px;font-weight:800;cursor:pointer}
@media(min-width:760px){.mxln-karte.mxln-zyk1{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 20px;align-items:start}.mxln-zyk1>.mxln-zyt0{grid-column:1/-1}.mxln-zyk1>.mxln-zy1{grid-column:1/-1}.mxln-zyk1>.mxln-zy2{grid-column:1}.mxln-zyk1>.mxln-zy5{grid-column:2}.mxln-zyk1>.mxln-zy6{grid-column:1/-1}.mxln-zys .mxln-zq-t{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px 20px;align-items:start}.mxln-zys .mxln-zq-k,.mxln-zys .mxln-zq-e{grid-column:1/-1}.mxln-zys .mxln-zq-typ{grid-column:1;grid-row:2/4}.mxln-zys .mxln-zq-q{grid-column:2;grid-row:2}.mxln-zys .mxln-zq-t>.mxln-zq-b{grid-column:2;grid-row:3}}
.mxln-zkg{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0}.mxln-zkn{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:74px;padding:8px 4px;border-radius:14px;border:2px solid color-mix(in srgb,var(--c,#d0527e) 55%,#fff);background:color-mix(in srgb,var(--c,#d0527e) 7%,#fff);color:#14112b;font-size:12.5px;font-weight:700;line-height:1.15;text-align:center;cursor:pointer;font-family:inherit}.mxln-zkn i{font-style:normal;font-size:24px;line-height:1}.mxln-zkn em{display:none;position:absolute;top:3px;right:5px;font-style:normal;color:#1a9a4a;font-weight:800;font-size:14px}.mxln-zkn.da{background:#e8f7ec;border-color:#7fcf98}.mxln-zkn.da em{display:block}.mxln-zkn:disabled{opacity:.6}
.mxln .mxln-zi,.mxln .mxln-bt .mxln-zi{grid-template-columns:66px 28px minmax(0,1fr)!important}.mxln .mxln-zi time{white-space:nowrap!important;font-size:12px!important}.mxln .mxln-zyw>.mxln-zyinf{flex-wrap:nowrap;white-space:nowrap!important;min-height:36px;padding:7px 10px;background:var(--c,#b8406c)!important;color:#fff!important;font-size:12.5px!important;line-height:1.1;box-shadow:0 2px 0 rgba(0,0,0,.12)}.mxln .mxln-zyw>.mxln-zyinf:after{content:"›";display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:50%;background:#fff;color:var(--c,#b8406c)!important;font-size:17px;line-height:1;padding-bottom:2px}.mxln .mxln-zyw>.mxln-zyinf:active{filter:brightness(.92)}.mxln .mxln-kc .mxln-zykn{display:flex!important;align-items:center;justify-content:center;gap:4px;white-space:nowrap!important;font-size:12.5px!important;line-height:1.2!important;padding:8px 6px!important;margin:auto 8px 8px!important}
.mxln .mxln-kc.mxln-uk.mxln-sp{min-height:50px;padding:6px 12px}.mxln .mxln-uk.mxln-sp i{font-size:24px}.mxln .mxln-fr>.mxln-kg.mxln-kg1{display:block;padding:0 12px 12px!important}.mxln .mxln-kg1>.mxln-kc{width:100%}
.mxln .mxln-s4{display:grid;gap:8px;margin:6px 0 0}.mxln .mxln-nk.kmp{padding:12px 14px}.mxln .mxln-nk.kmp .mxln-ik{margin:0 0 6px!important;padding:0!important}.mxln .mxln-nk.kmp .mxln-it{display:flex!important;align-items:baseline;gap:10px}.mxln .mxln-nk.kmp .mxln-it b{flex:none;font-size:20px!important}.mxln .mxln-nk.kmp .mxln-it small{flex:1;min-width:0;margin:0!important;font-size:13px!important}.mxln .mxln-nk.kmp .mxln-nkz{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:2px 0 7px}.mxln .mxln-nk.kmp .mxln-nkz b{flex:1 1 auto;min-width:0;margin:0;font-size:19px;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxln .mxln-nk.kmp .mxln-nkz .mxln-sgb{width:auto!important;max-width:none;flex:0 0 auto!important;white-space:nowrap}@media(max-width:380px){.mxln .mxln-nk.kmp .mxln-nkz b{font-size:17px}}.mxln .mxln-sgb,.mxln .mxln-sgb:hover,.mxln .mxln-sgb:focus{display:inline-block;flex:none;min-height:30px;margin:0;padding:3px 12px;border:1px solid rgba(255,255,255,.45);border-radius:999px;background:rgba(255,255,255,.14);color:#fff;font-size:13.5px;font-weight:700;cursor:pointer;box-shadow:none}.mxln-lk{display:flex;flex-direction:column;gap:10px;min-width:0;margin:0 0 12px}.mxln-lk>.mxln-nk{margin:0}.mxln-bt{display:flex;flex-direction:column;min-height:0;padding:10px 12px 6px;border:2px solid #2aa39a;border-radius:16px;background:#f1faf8}.mxln-bth{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 4px}.mxln-bth b{font-size:15px;font-weight:800;color:#17726f}.mxln-bth small{font-size:12.5px;font-weight:700;color:#3d6b67}.mxln .mxln-bt .mxln-zs{max-height:176px;overflow-y:auto;--c:#17726f}.mxln .mxln-nk.kmp .mxln-ie{display:none!important}.mxln .mxln-nk.kmp .mxln-ik{cursor:default}.mxln .mxln-bt .mxln-zs:before{display:none}.mxln .mxln-bt .mxln-zi{grid-template-columns:44px 26px minmax(0,1fr);gap:6px;padding:4px 0}.mxln .mxln-bt .mxln-zi i{width:26px;height:26px;font-size:14px;background:#dff1ee}.mxln .mxln-bt .mxln-zi time{padding-top:5px;font-size:11.5px}.mxln .mxln-bt .mxln-zi b{font-size:12px}.mxln .mxln-bt .mxln-zi span span{font-size:13.5px;white-space:normal;overflow-wrap:anywhere}.mxln .mxln-bt .mxln-info{margin:4px 0 6px}@media(min-width:980px){.mxln-lk{margin:0}.mxln-lk>.mxln-bt{flex:1 1 0;min-height:150px}.mxln .mxln-lk .mxln-bt .mxln-zs{max-height:none;flex:1 1 0;min-height:0}}.mxln-ubt{margin:14px 0 6px;font-size:14.5px;font-weight:800;color:#14112b}.mxln-gsl{display:grid;gap:8px}.mxln-gsl>div{padding:9px 12px;border-radius:12px;border-left:5px solid #3f9a66;background:#edf6f0}.mxln-gsl.acht>div{border-left-color:#c08a3a;background:#faf1e2}.mxln-gsl b{display:block;font-size:15px;color:#14112b}.mxln-gsl small{display:block;font-size:13px;color:#5d5878}.mxln-ubl{display:grid;gap:7px}.mxln-ubl>div{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,4fr) auto;align-items:center;gap:10px;font-size:14.5px}.mxln-ubl span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#14112b}.mxln-ubl i{display:block;height:9px;border-radius:99px;background:#e6efe9;overflow:hidden}.mxln-ubl u{display:block;height:100%;border-radius:99px;background:var(--c,#3f9a66)}.mxln-ubl b{min-width:70px;text-align:right;font-size:13.5px;color:#14112b}.mxln-ubw{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:6px;align-items:end}.mxln-ubw>div{text-align:center}.mxln-ubw b{display:block;font-size:13px;color:#14112b}.mxln-ubw i{display:flex;align-items:flex-end;height:70px;margin:3px 0;border-radius:8px;background:#e6efe9;overflow:hidden}.mxln-ubw u{display:block;width:100%;border-radius:8px 8px 0 0;background:var(--c,#3f9a66)}.mxln-ubw small{display:block;font-size:11px;color:#5d5878;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxln .mxln-s4 div{display:grid;grid-template-columns:28px minmax(0,1fr);gap:10px;align-items:center;padding:8px 10px;border-radius:14px;background:rgba(255,255,255,.12)}.mxln .mxln-s4 i{display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#f3d27a;color:#241457;font-style:normal;font-size:14px;font-weight:800}.mxln .mxln-s4 span{font-size:13.5px;line-height:1.35;color:#fff}.mxln .mxln-s4 span b{display:block;font-size:14.5px;color:#fff}
.mxln .mxln-it small{white-space:nowrap}
.mxln .mxln-kc.mxln-uk{display:grid;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;align-items:center;align-content:center;column-gap:12px;row-gap:2px;min-height:78px;padding:12px}.mxln .mxln-uk i{grid-row:1/3;grid-column:1;display:flex;align-items:center;justify-content:center;width:auto;height:auto;position:static;border:0;background:transparent;font-style:normal;font-size:38px;line-height:1;box-shadow:none}.mxln .mxln-uk b{grid-column:2;grid-row:1;align-self:end;font-size:15px}.mxln .mxln-uk small{grid-column:2;grid-row:2;align-self:start;font-size:12.5px}@media(max-width:480px){.mxln .mxln-uk i{font-size:32px}.mxln .mxln-uk{column-gap:9px;padding:10px}}
@media(max-width:560px){.mxln .mxln-kg.mxln-ubg{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px}.mxln .mxln-kg.mxln-ubg>.mxln-uk{grid-column:auto!important;min-height:66px;padding:8px 7px;grid-template-columns:22px minmax(0,1fr);column-gap:5px;row-gap:1px;align-content:center}.mxln .mxln-kg.mxln-ubg>.mxln-uk:last-child:nth-child(odd){grid-column:1/-1!important}.mxln .mxln-uk i{grid-row:1/3;font-size:20px;width:24px}.mxln .mxln-uk b{grid-row:1;align-self:end;font-size:12.5px;letter-spacing:-.2px;line-height:1.15;overflow-wrap:break-word}.mxln .mxln-uk small{grid-row:2;font-size:11.5px;line-height:1.2}}
.mxln .mxln-kg.mxln-ubg{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:8px}.mxln .mxln-kg.mxln-ubg>.mxln-uk{grid-column:auto!important;display:flex!important;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:3px;min-height:96px;padding:10px 5px}.mxln .mxln-ubg>.mxln-uk i{grid-row:auto;width:auto;font-size:28px;line-height:1}.mxln .mxln-ubg>.mxln-uk b{font-size:13px;line-height:1.15;letter-spacing:0;text-align:center;overflow-wrap:anywhere}.mxln .mxln-ubg>.mxln-uk small{font-size:11.5px;line-height:1.2;text-align:center;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}@media(min-width:760px){.mxln .mxln-kg.mxln-ubg{gap:12px}.mxln .mxln-kg.mxln-ubg>.mxln-uk{min-height:110px;padding:14px 10px}.mxln .mxln-ubg>.mxln-uk i{font-size:34px}.mxln .mxln-ubg>.mxln-uk b{font-size:15px}.mxln .mxln-ubg>.mxln-uk small{font-size:13px}}
.mxln .mxln-ubg>.mxln-uk{align-items:center!important;justify-content:center!important;gap:2px!important;min-height:84px!important;padding:9px 6px!important;border-radius:16px}.mxln .mxln-ubg>.mxln-uk i,.mxln .mxln-ubg>.mxln-uk b,.mxln .mxln-ubg>.mxln-uk small{align-self:center!important;justify-self:center!important;grid-column:auto!important;width:100%;text-align:center!important}.mxln .mxln-ubg>.mxln-uk i{font-size:26px!important;margin:0 0 2px}.mxln .mxln-ubg>.mxln-uk b{font-size:13.5px!important;font-weight:800}.mxln .mxln-ubg>.mxln-uk small{font-size:11.5px!important;color:#5d5878}@media(min-width:760px){.mxln .mxln-kg.mxln-ubg>.mxln-uk{min-height:92px!important;padding:10px 8px!important}.mxln .mxln-ubg>.mxln-uk i{font-size:30px!important}.mxln .mxln-ubg>.mxln-uk b{font-size:14.5px!important}.mxln .mxln-ubg>.mxln-uk small{font-size:12.5px!important}}
.mxln .mxln-kg.mxln-ubg>.mxln-uk{display:grid!important;grid-template-columns:auto minmax(0,1fr)!important;grid-template-rows:auto auto!important;align-items:center!important;align-content:center!important;justify-content:start!important;column-gap:8px!important;row-gap:1px!important;min-height:62px!important;padding:8px 9px!important;text-align:left!important}.mxln .mxln-ubg>.mxln-uk i{grid-column:1!important;grid-row:1/3!important;align-self:center!important;justify-self:center!important;width:auto!important;margin:0!important;font-size:26px!important}.mxln .mxln-ubg>.mxln-uk b{grid-column:2!important;grid-row:1!important;align-self:end!important;justify-self:start!important;width:auto!important;font-size:13px!important;text-align:left!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}.mxln .mxln-ubg>.mxln-uk small{grid-column:2!important;grid-row:2!important;align-self:start!important;justify-self:start!important;width:auto!important;font-size:11px!important;line-height:1.2!important;text-align:left!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;display:block!important}@media(min-width:760px){.mxln .mxln-kg.mxln-ubg>.mxln-uk{min-height:68px!important;column-gap:12px!important;padding:10px 14px!important}.mxln .mxln-ubg>.mxln-uk i{font-size:32px!important}.mxln .mxln-ubg>.mxln-uk b{font-size:15px!important}.mxln .mxln-ubg>.mxln-uk small{font-size:13px!important}}
/* seit 1.538.1: Titel und Zeile immer ganz lesbar (umbrechen statt abschneiden), am Handy zwei Kacheln nebeneinander */
.mxln .mxln-ubg>.mxln-uk b,.mxln .mxln-ubg>.mxln-uk small{white-space:normal!important;overflow:visible!important;text-overflow:clip!important;overflow-wrap:break-word;-webkit-line-clamp:unset!important;line-height:1.2!important}
@media(max-width:759px){.mxln .mxln-kg.mxln-ubg{grid-template-columns:repeat(2,minmax(0,1fr))!important}.mxln .mxln-kg.mxln-ubg>.mxln-uk:not(.mxln-sp):nth-last-child(1 of .mxln-uk:not(.mxln-sp)):nth-child(odd of .mxln-uk:not(.mxln-sp)){grid-column:1/-1!important}}
.mxln .mxln-top{display:block}
@media(min-width:980px){.mxln .mxln-top{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:14px;align-items:stretch}.mxln .mxln-top>.mxln-nk{margin:0}.mxln .mxln-top>.mxln-h2{margin:0}.mxln .mxln-top .mxln-pk .mxln-pi{height:84px}.mxln .mxln-nk .mxln-ie{display:none!important}.mxln .mxln-nk .mxln-ik{cursor:default}}
@media(max-width:560px){.mxln .mxln-ik{padding:0 52px 0 0!important;text-align:left!important}.mxln .mxln-it,.mxln .mxln-it b,.mxln .mxln-it small{display:block;text-align:left!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxln .mxln-it b{font-size:clamp(17px,5.2vw,22px)!important;padding:0!important}.mxln .mxln-it small{font-size:clamp(10.5px,3.1vw,13px)!important;margin-top:4px!important}}
@media(min-width:980px){.mxln-pk .mxln-pi{height:116px}.mxln-h2{display:block}.mxln-h2>.mxln-h2l{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:stretch}.mxln-h2>.mxln-h2l>.mxln-fr{margin:0}.mxln-h2>.mxln-h2l>:not(.mxln-fr){grid-column:1/-1}}
CSS;
	return '<style>' . ( function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, mxln_klicks() ) : $css ) . mxln_szenen_css() . '@media(min-width:980px){.mxln .mxln-pane{column-count:2;column-gap:12px}.mxln .mxln-pane>*{break-inside:avoid;margin:0 0 12px}.mxln .mxln-pane>.mxln-nk,.mxln .mxln-pane>.mxln-lade,.mxln .mxln-pane>:only-child{column-span:all}}</style>';
}

function mxln_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxln");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 var ESS=document.getElementById("mxln-essen"),RD=null,breit=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:980px)").matches)},H=C.h||{c:{},tb:[],zs:[],lb:[]},P=document.getElementById("mxln-pane"),tab="heute",slot=(function(){var h=new Date().getHours(),s=h>=4&&h<17?"mittag":"abend",l=(C.sl||[]).map(function(a){return a[0]});return !l.length||l.indexOf(s)>-1?s:l[0]})(),WEG=null,gfAlle=false,gfGr=-1,frEdit=false,tep="st",tepM=0,tepT=0,TEPO={},zug=null,xNeu=false,TS=null,tt=0,qt=0,LB=null,auf=null,SHT=null,INS=false,dyEdit=false,tbAlt=false,UN=null,TSH=null,ub=null,USH=null,ESH=null;
 var DAY=null,L={j:0,m:0,wo:"",jahre:[],sel:null,q:"",rows:[],total:0,more:false,da:false,laedt:false},ENT={fr:null,lb:"",tb:"",satz:null},FD={q:"",r:null,laedt:false},ft=0;
 var FARBE=["#eceaf5","#5b4a8a","#9d8fd0","#d5cdf0","#f3d27a","#e0b040"];
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var alle=function(n,q,f){[].forEach.call(n.querySelectorAll(q),f)};
 var toast=function(x,bad){if(!TS){TS=el("div","mxln-ts");document.body.appendChild(TS)}TS.textContent=x;TS.className="mxln-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){TS.className="mxln-ts"+(bad?" bad":"")},bad?3600:1300)};
 var post=function(p,cb){var f=new FormData(),k;if(DAY&&!p.d&&{check:1,tb:1,h:1,bsave:1,frage:1,lb:1}[p.o])p.d=DAY;f.append("action","mxln");f.append("n",C.n);for(k in p){if(p.hasOwnProperty(k)){if(p[k] instanceof Array){p[k].forEach(function(v){f.append(k+"[]",v)})}else f.append(k,p[k])}}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success){var d=j.data||{};if(d.h){H=d.h;WEG=null;L.da=false}cb("",d)}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)
  }).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.",null)})};
 var sav=function(p,cb,still){post(p,function(er,d){if(er)toast(er,1);else if(!still)toast("✓ Gespeichert");if(cb)cb(er,d)})};
 var PAL=["#3a78d1","#2fb37a","#e0709a","#e08a1e","#d9a441","#1a9a9a","#e5822f"],cc=0,AC=null,GCOL={wohl:"#3a78d1",tb:"#3a78d1",frage:"#e08a1e",lb:"#e08a1e",essen:"#d0527e",zyklus:"#d0527e",sport:"#d0527e",daily:"#1a9a9a",tag:"#1a9a9a",glb:"#1a9a9a",satz:"#1a9a9a"},UBC="#4f9a45",fc=function(k){k.style.setProperty("--c",AC||PAL[cc++%PAL.length]);return k};var karte=function(t,r){var k=fc(el("div","mxln-karte"));if(t){var h=el("div","mxln-kt");h.appendChild(el("span","",t));if(r)h.appendChild(el("small","",r));k.appendChild(h)}return k};
 var kk=function(t,r){var k=karte(INS?"":t,r);if(INS)k.classList.add("mxln-nackt");return k};var zahl=function(v){return v==null?"–":String(v).replace(".",",")};
 var blatt=function(titel,sub,onzu){var m=el("div","mxln-sh"),c=el("div","mxln-sc"),k=el("div","mxln-sk"),kt=el("div",""),x=btn("mxln-x","✕"),bd=el("div","mxln-sb"),fu=el("div","mxln-sf");if(AC)m.style.setProperty("--c",AC);
  kt.appendChild(el("b","",titel));if(sub)kt.appendChild(el("small","",sub));k.appendChild(kt);k.appendChild(x);c.appendChild(k);c.appendChild(bd);c.appendChild(fu);m.appendChild(c);
  var zu=function(){if(m.parentNode)m.parentNode.removeChild(m);var rs=document.querySelectorAll(".mxln-sh");if(rs.length)rs[rs.length-1].style.visibility="";if(!document.querySelector(".mxln-sh"))document.documentElement.classList.remove("mxln-lock");if(onzu){var f=onzu;onzu=null;f()}};
  x.setAttribute("aria-label","Schließen");x.onclick=zu;m.addEventListener("click",function(e){if(e.target===m)zu()});[].forEach.call(document.querySelectorAll(".mxln-sh"),function(o){o.style.visibility="hidden"});document.body.appendChild(m);document.documentElement.classList.add("mxln-lock");
  return {m:m,bd:bd,fu:fu,zu:zu}};

 // Tagebuch-Eintrag lesen, bearbeiten, löschen
 var inl=function(host,titel,sub){var zb=btn("mxln-gh","✕ Schließen"),k=el("div","mxln-kt"),bd=el("div","mxln-ib"),fu=el("div","mxln-if");zb.onclick=function(){L.sel=null;zeichne()};host.appendChild(zb);zb.style.cssText="margin:0 0 10px";k.appendChild(el("span","",titel));if(sub)k.appendChild(el("small","",sub));host.appendChild(k);host.appendChild(bd);host.appendChild(fu);return {bd:bd,fu:fu,zu:function(){L.sel=null}}};
 var eintrag=function(x,bearb,host){var tt0=x.q?"Frage des Tages":"Tagebuch",ss0=x.dl+(x.z?" · "+x.z+" Uhr":"")+(x.bs?" · bearbeitet":""),B=host?inl(host,tt0,ss0):blatt(tt0,ss0),bd=B.bd,er=el("p","mxln-je","");er.hidden=true;
  if(x.q)bd.appendChild(el("p","mxln-fq",x.q));
  var tx=el("div","mxln-tx",x.tx),ta=el("textarea","mxln-ta gr");ta.maxLength=20000;ta.value=x.tx;ta.hidden=true;bd.appendChild(tx);bd.appendChild(ta);bd.appendChild(er);
  var del=btn("mxln-rot","Löschen"),ed=btn("mxln-pr","Bearbeiten"),an=false;B.fu.appendChild(del);B.fu.appendChild(ed);
  var um=function(){an=true;tx.hidden=true;ta.hidden=false;ed.textContent="Speichern";try{ta.focus()}catch(e){}};
  ed.onclick=function(){if(!an){um();return}var t=ta.value.trim();if(!t){er.textContent="Bitte schreib zuerst etwas.";er.hidden=false;return}ed.disabled=true;sav({o:"tbe",d:x.d,id:x.id,tx:t},function(f){ed.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})};
  del.onclick=function(){if(del.getAttribute("data-s")!=="1"){del.setAttribute("data-s","1");del.textContent="Wirklich löschen?";return}del.disabled=true;sav({o:"tbd",d:x.d,id:x.id},function(f){del.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()},1)};
  if(bearb)um()};
 var tbZeile=function(x,heute){var r=btn("mxln-tr","");r.appendChild(el("small","",(heute?(x.z?x.z+" Uhr":"Heute"):x.dl+(x.z?" · "+x.z+" Uhr":""))));if(x.q)r.appendChild(el("em","","❓ "+x.q));r.appendChild(el("span","",x.sn));r.setAttribute("data-id",x.d+"|"+x.id);if(L.sel&&L.sel.d===x.d&&L.sel.id===x.id)r.classList.add("sel");r.onclick=function(){if(RD&&!heute){L.sel=x;alle(P,".mxln-tr",function(y){y.classList.toggle("sel",y.getAttribute("data-id")===x.d+"|"+x.id)});zeigeEintrag(x)}else eintrag(x,0)};return r};
 var zeigeEintrag=function(x){if(!RD)return;RD.innerHTML="";var k=karte("","");RD.appendChild(k);eintrag(x,0,k)};

 // Ein Tag im Überblick
 var tagBlatt=function(d){post({o:"tagd",d:d},function(er,r){if(er||!r||!r.tag){toast(er||"Der Tag lässt sich gerade nicht öffnen.",1);return}var t=r.tag,B=blatt(t.dl,"Dein Tag im Überblick");B.fu.className="mxln-sf ein";
   if(!t.info.length)B.bd.appendChild(el("p","mxln-info","An diesem Tag ist nichts eingetragen."));
   t.info.forEach(function(a){var z=el("p","mxln-pz");z.appendChild(el("small","",a[0]));z.appendChild(document.createTextNode(a[1]));B.bd.appendChild(z)});
   var l=el("a","mxln-gh","Diesen Tag öffnen und ergänzen");l.href=t.url;B.fu.appendChild(l)})};

 // Reiter „Heute“
 // Tag wählen (Nachtragen): ‹ Datum › ; heute ist voreingestellt. Die Karten „Wie geht es mir?“ und „Tagebuch“ zeigen und speichern dann diesen Tag.
 var dayBar=function(){var nv=el("div","mxln-dn mxln-dnw"),zur=btn("mxln-dnb","‹"),vor=btn("mxln-dnb","›"),di=el("input","mxln-di"),cur=H.tag||"",hd=H.heute||cur,go=function(d){DAY=d>=hd?null:d;frEdit=false;ENT.fr=null;ENT.lb="";post({o:"h"},function(){zeichne()})};
  zur.setAttribute("aria-label","Tag davor");vor.setAttribute("aria-label","Tag danach");di.type="date";di.max=hd;di.value=cur;di.setAttribute("aria-label","Datum wählen");
  zur.onclick=function(){go(addTage(cur,-1))};if(cur>=hd){vor.disabled=true;vor.className+=" zu"}else vor.onclick=function(){go(addTage(cur,1))};
  di.onchange=function(){if(di.value)go(di.value>hd?hd:di.value)};nv.appendChild(zur);nv.appendChild(di);nv.appendChild(vor);return nv};
 var checkin=function(wo){var sm=function(c){var i=el("i","mxln-sm");i.setAttribute("data-c",c);return i},k=kk("Wie geht es mir?",""),c=(H.c||{})[slot]||{st:0,en:0,gf:[]},g=el("div","mxln-g3");k.classList.add("mxln-ci");k.style.setProperty("--c",AC||"#3a78d1");
  (C.sl||[]).forEach(function(a){var v=(H.c||{})[a[0]]||{},da=v.st||v.en||(v.gf||[]).length,o=btn("mxln-opt"+(slot===a[0]?" on":"")+(da?" da":""),a[1]+" "+a[2]+(da?" ✓":""));o.setAttribute("data-s",a[0]);o.onclick=function(){slot=a[0];gfAlle=false;zeichne()};g.appendChild(o)});var dbar=dayBar();k.appendChild(dbar);k.appendChild(g);
  k.appendChild(sm("#e8a33d"));k.appendChild(el("p","mxln-lb","Stimmung"));var s5=el("div","mxln-f5");(C.sm||[]).forEach(function(a){var b=btn("mxln-fc"+(c.st===a[0]?" on":""),"");b.setAttribute("data-st",a[0]);b.appendChild(el("i","",a[1]));b.appendChild(el("span","",a[2]));
   b.onclick=function(){sav({o:"check",slot:slot,st:c.st===a[0]?0:a[0]},function(f){if(!f)zeichne()},1)};s5.appendChild(b)});k.appendChild(s5);
  var gfAn=(H.nz||[]).indexOf("gf")<0;k.appendChild(sm("#2fa36b"));k.appendChild(el("p","mxln-lb","Energie"));var e5=el("div","mxln-f5");[1,2,3,4,5].forEach(function(n){var b=btn("mxln-fc z"+(c.en===n?" on":""),"");b.setAttribute("data-en",n);b.appendChild(el("i","",String(n)));b.onclick=function(){sav({o:"check",slot:slot,en:c.en===n?0:n},function(f){if(!f)zeichne()},1)};e5.appendChild(b)});k.appendChild(e5);k.appendChild((function(){var l=el("div","mxln-f5l");l.appendChild(el("span","","leer"));l.appendChild(el("span","","voll"));return l})());
  if(gfAn){k.appendChild(sm("#7c4dff"));k.appendChild(el("p","mxln-lb","Gefühle"))}var tot=(C.gft||[]).slice();(C.gfg||[]).forEach(function(g){g[2].forEach(function(q){if(tot.indexOf(q)<0)tot.push(q)})});(C.gfr||[]).forEach(function(q){if(tot.indexOf(q)<0)tot.push(q)});(c.gf||[]).forEach(function(q){if(tot.indexOf(q)<0)tot.push(q)});
  // seit 1.540.0: Mit eingeschaltetem Zyklus steht hier, was für den Zyklustag typisch ist („Passt bei mir“ trägt es als Gefühl ein), darunter Stärke und Gegenpol. Ohne Zyklus bleibt es beim Tippfeld.
  var zyAn=false/* seit 1.963.1: Zyklustag-Typisch, „Passt bei mir“, Stärke und Gegenpol stehen nicht mehr in „Wie geht es mir?“ */&&!!window.mxTipp&&(H.bt||[]).some(function(b){return b.id==="zyklus"}),zyV=el("div","mxln-gzv"),zyN=el("div","mxln-gzn"),GT=null,zyD=DAY||H.heute||H.tag,zyLade=function(){};
  var gfChg=function(v,cb){sav({o:"check",slot:slot,gfda:1,gf:v},function(f){cb(f);if(!f){c.gf=v.slice();zyLade()}},1)};
  // seit 1.957.0: keine Gefühle-Auswahl mehr; nur mit eingeschaltetem Zyklus bleibt „Passt bei mir“ (braucht die Gefühle im Hintergrund)
  if(gfAn){if(zyAn)k.appendChild(zyV);if(window.mxTipp)GT=window.mxTipp(k,{art:"gf",max:20,sel:c.gf||[],chg:gfChg});else ddMehr(k,{opts:tot,grp:C.gfg,sel:c.gf||[],ph:"Gefühle wählen",chg:gfChg})}
  else if(zyAn){k.appendChild(sm("#7c4dff"));k.appendChild(zyV);GT=window.mxTipp(el("div","mxln-gzx"),{art:"gf",max:20,sel:c.gf||[],chg:gfChg})}
  if(zyAn){k.appendChild(zyN);zyLade=function(){post({o:"zyt",d:zyD},function(er,d){if(er||!d||!d.zyt||!zyV.isConnected)return;var Z=d.zyt,r=null;(Z.z||[]).forEach(function(x){if(Z.heute&&x.d===Z.heute)r=x});zyV.innerHTML="";zyN.innerHTML="";if(!r)return;
    var m=(Z.m||{})[r.d]||{s:0,t:"",oa:"",st:"",gp:0,gv:0},GP=Z.gp||{},ty=el("div","mxln-zq-typ"),ja=btn("mxln-zq-j"+(m.s===1?" on":""),m.s===1?"✔ Passt bei mir":"Passt bei mir: als Gefühl eintragen");
    ty.appendChild(el("small","","Typisch für heute: Zyklustag "+r.d+" · "+r.l));ty.appendChild(el("b","",r.sa||r.s));zyV.appendChild(ty);var jb=el("div","mxln-zq-b");jb.appendChild(ja);zyV.appendChild(jb);
    ja.onclick=function(){var neu=m.s===1?0:1;ja.disabled=true;post({o:"zyts",d:zyD,zt:r.d,s:neu,t:"",st:neu?(m.st||""):"",gp:0,gv:0},function(e2){ja.disabled=false;if(e2){toast(e2,1);return}var v=GT.wert().slice();if(neu)(r.tw||[]).forEach(function(q){if(v.indexOf(q)<0&&v.length<20)v.push(q)});GT.setze(v);gfChg(v,function(){})})};
    if(!m.s)return;var oz=m.s===2?(m.oa||""):(r.ta||""),g=oz?(GP[oz]||""):"",sg=document.createElement("select"),sp=function(){post({o:"zyts",d:zyD,zt:r.d,s:m.s,t:m.s===2?(m.t||""):"",st:sg.value,gp:m.gp||0,gv:m.gv||0},function(e3){if(e3)toast(e3,1);else toast("✓ Gespeichert")})};
    [["","Wie stark ist es heute? Bitte wählen"],["Leicht","Leicht: ist da, aber du bleibst gelassen"],["Mittel","Mittel: spürbar, beeinflusst deinen Tag"],["Stark","Stark: bestimmt gerade dein Erleben"]].forEach(function(x){var o=document.createElement("option");o.value=x[0];o.textContent=x[1];sg.appendChild(o)});sg.className="mxln-zq-i";sg.value=m.st||"";sg.setAttribute("aria-label","Wie stark ist es heute?");sg.onchange=sp;zyN.appendChild(sg);
    if(g){var gw=el("div","mxln-zq-g"),gb=el("div","mxln-zq-b"),gj=btn("mxln-zq-j"+(m.gp===1?" on":""),"✔ In den Gegenpol gewechselt"),gn=btn("mxln-zq-n"+(m.gp===2?" on":""),"Noch nicht"),gs=document.createElement("select");
     gw.appendChild(el("p","mxln-zq-o","🔄 Hauptaspekt (der innere Anteil dahinter): "+oz+". Sein Gegenpol, die Stärke auf der anderen Seite: "+g+". Wechselst du im Lauf des Tages dorthin, trag es hier ein."));
     gs.className="mxln-zq-i";gs.setAttribute("aria-label","Wann gewechselt");["Gewechselt am selben Tag","Gewechselt 1 Tag später","Gewechselt 2 Tage später","Gewechselt 3 Tage später","Gewechselt 4 Tage später","Gewechselt 5 Tage später","Gewechselt 6 Tage später","Gewechselt 7 Tage später"].forEach(function(x,i){var o=document.createElement("option");o.value=i;o.textContent=x;gs.appendChild(o)});gs.value=String(m.gv||0);gs.style.display=m.gp===1?"":"none";gs.style.marginTop="8px";
     var gz=function(){gj.className="mxln-zq-j"+(m.gp===1?" on":"");gn.className="mxln-zq-n"+(m.gp===2?" on":"");gs.style.display=m.gp===1?"":"none";if(m.gp!==1)m.gv=0;sp()};gj.onclick=function(){m.gp=m.gp===1?0:1;gz()};gn.onclick=function(){m.gp=m.gp===2?0:2;gz()};gs.onchange=function(){m.gv=parseInt(gs.value,10)||0;sp()};
     gb.appendChild(gj);gb.appendChild(gn);gw.appendChild(gb);gw.appendChild(gs);zyN.appendChild(gw)}})};zyLade()}
  var dd=function(i0,t,su,key){var ns=[].slice.call(k.children,i0),w=el("div","mxln-ddw"),b=btn("mxln-dd",""),
   opn=function(){var old=C["s_"+key];if(old&&old.m.isConnected)old.zu();var sh=blatt(t,"Tippen speichert sofort");C["s_"+key]=sh;sh.bd.appendChild(w);var fu=btn("mxln-pr","Fertig");fu.onclick=function(){sh.zu();zeichne()};sh.fu.appendChild(fu)};
   ns.forEach(function(n){w.appendChild(n)});b.appendChild(el("span","",t));b.appendChild(el("em","",su||"auswählen"));b.appendChild(el("i","","›"));b.onclick=opn;k.appendChild(b);
   var old=C["s_"+key];if(old&&old.m.isConnected)opn()};
  var bdf=function(bid,fk){var bb=(C.bd||{})[bid],r=null;if(bb)bb.f.forEach(function(f){if(f.k===fk)r=f});return r},cp=function(f,l){var o={};for(var q in f)o[q]=f[q];o.l=l;return o},
   fk=bdf("koerper","ko_gesamt"),fb=bdf("koerper","ko_besch"),fz=bdf("beziehung","be_stim"),flu=bdf("zyklus","zy_lust");
  var fsd=bdf("koerper","ko_dauer"),fsq=bdf("koerper","ko_schlaf");if(fsd||fsq){k.appendChild(sm("#5b6cc9"));k.appendChild(el("p","mxln-lb","Schlaf"));if(fsd)feld(k,cp(fsd,"Wie lange hast du geschlafen?"),"","h");if(fsq)feld(k,cp(fsq,"Wie erholt bist du aufgewacht? (1 = gar nicht, 5 = sehr gut)"),"","h")}
  k.appendChild(sm("#e0567a"));if(fk)feld(k,cp(fk,"Körper (1 = gar nicht gut, 5 = sehr gut)"),slot,"h");if(fb&&(H.nz||[]).indexOf("kb")<0){var gi1=k.children.length,cv=bwert(fb.k,fb.s?slot:"","h");feld(k,cp(fb,"Was meldet dein Körper?"),slot,"h");if(!(fb.art&&window.mxTipp))dd(gi1,"Was meldet dein Körper?",cv instanceof Array?cv.join(", "):(cv||""),"kb")}
  k.appendChild(sm("#2f8fd8"));if(fz)feld(k,cp(fz,"Beziehung und Verbundenheit (1 = schwer, 5 = wunderbar)"),slot,"h");if(flu&&(H.nz||[]).indexOf("lust")<0)feld(k,cp(flu,"Lust auf Sex (1 = keine, 5 = große Lust, einmal am Tag)"),"","h");
  var cur=null;[].slice.call(k.children).forEach(function(n){if(n.classList&&n.classList.contains("mxln-sm")){cur=el("div","mxln-cs");cur.style.setProperty("--sc",AC||n.getAttribute("data-c"));k.insertBefore(cur,n);k.removeChild(n);return}if(cur)cur.appendChild(n)});
  var css3=[].slice.call(k.querySelectorAll(".mxln-cs"),2);if(css3.length){k.insertBefore(el("p","mxln-lb mxln-mw","Mehr, wenn du magst"),css3[0]);css3[0].classList.add("mxln-cv")}
  var cd=el("div","mxln-cd"),kids=[].slice.call(k.children).filter(function(n){return n!==g&&n!==dbar&&!(n.classList&&n.classList.contains("mxln-kt"))});kids.forEach(function(n){cd.appendChild(n)});k.appendChild(cd);k.classList.add("mxln-wg");
  wo.appendChild(k)};
 var listeBlatt=function(ti,su,op,fn){var o0=AC;AC=GCOL.frage;var B=blatt(ti,su),bd=B.bd;AC=o0;bd.classList.add("mxln");bd.style.margin="0";B.fu.className="mxln-sf ein";var f=btn("mxln-pr","Fertig");f.onclick=function(){B.zu()};B.fu.appendChild(f);bd.appendChild(el("p","mxln-lade","Lädt …"));
  post({o:op},function(er,d){bd.innerHTML="";if(er||!d){bd.appendChild(el("p","mxln-info","Das lässt sich gerade nicht laden."));return}var r=d.rows||[];if(!r.length){bd.appendChild(el("p","mxln-info","Hier erscheint, was du früher eingetragen hast."));return}var li=el("div","mxln-liste");r.forEach(function(x){li.appendChild(fn(x))});bd.appendChild(li)})};
 var frage=function(wo){var fr=H.frage||{q:"",a:"",id:""},k=kk("Frage des Tages",fr.a&&!frEdit?"✓ beantwortet":"");k.appendChild(dayBar());k.appendChild(el("p","mxln-fq",fr.q));
  if(fr.a&&!frEdit){k.appendChild(el("div","mxln-fa",fr.a));var ae=btn("mxln-gh","Ändern");ae.style.width="100%";ae.onclick=function(){frEdit=true;zeichne()};k.appendChild(ae)}
  else{var ta=el("textarea","mxln-ta"),ok=btn("mxln-pr","Speichern");ta.maxLength=5000;ta.placeholder="Ein Satz genügt.";ta.value=ENT.fr!=null?ENT.fr:(fr.a||"");ta.addEventListener("input",function(){ENT.fr=ta.value});ok.style.cssText="margin-top:10px;width:100%";
   ok.onclick=function(){var t=ta.value.trim();if(!t){ta.focus();return}ok.disabled=true;sav({o:"frage",tx:t},function(f){ok.disabled=false;if(f)return;frEdit=false;ENT.fr=null;zeichne()})};k.appendChild(ta);k.appendChild(ok)}
  var fa=btn("mxln-gh","📚 Frühere Antworten lesen ›");fa.style.cssText="width:100%;margin-top:10px";fa.onclick=function(){listeBlatt("Frühere Fragen","Deine Antworten zum Nachlesen","fql",function(x){var r=el("div","mxln-fz"),m=el("span","");r.style.display="block";r.appendChild(el("small","",x.dl+(x.z?" · "+x.z+" Uhr":"")));r.appendChild(el("b","",x.q));m.appendChild(document.createTextNode(x.tx));r.appendChild(m);return r})};k.appendChild(fa);wo.appendChild(k)};
 var lichtblick=function(wo){if(!H.lbok)return;var lb=H.lb||[],k=kk("🌟 Lichtblick ins Glas",lb.length?lb.length+(H.tag===H.heute?" heute":" an diesem Tag"):""),alt=H.tag!==H.heute,ez=el("div","mxln-ez"),inp=el("input","mxln-in"),ok=btn("mxln-pr","Ins Glas");inp.type="text";inp.maxLength=200;inp.placeholder=alt?"Was war an diesem Tag gut?":"Was war heute gut?";inp.value=ENT.lb;inp.addEventListener("input",function(){ENT.lb=inp.value});
  ok.onclick=function(){var t=inp.value.trim();if(!t){inp.focus();return}ok.disabled=true;sav({o:"lb",tx:t},function(er){ok.disabled=false;if(er)return;ENT.lb="";GLL=null;WEG=null;if(alt){post({o:"h"},function(){zeichne()});return}H.lb=[t].concat(H.lb||[]);H.zs=(H.zs||[]).concat([{k:"99",z:"jetzt",ic:"🌟",t:"Lichtblick",s:t,u:"",id:""}]);toast("✓ Im Glas");zeichne()})};
  inp.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();ok.onclick()}});ez.appendChild(inp);ez.appendChild(ok);k.appendChild(dayBar());k.appendChild(el("p","mxln-info",alt?"Etwas Gutes von diesem Tag, groß oder klein. Es landet in deinem Lichtblick-Glas.":"Etwas Gutes von heute, groß oder klein. Es landet in deinem Lichtblick-Glas unten bei „Im Überblick“."));k.appendChild(ez);
  if(lb.length){var l=el("div","mxln-lbl");lb.forEach(function(t){l.appendChild(el("p","",t))});k.appendChild(l)}
  var fl=btn("mxln-gh","📚 Frühere Lichtblicke lesen ›");fl.style.cssText="width:100%;margin-top:10px";fl.onclick=function(){listeBlatt("Frühere Lichtblicke","Alles Gute, das du gesammelt hast","ltl",function(x){var r=el("div","mxln-fz");r.style.display="block";r.appendChild(el("small","",x.dl+(x.z?" · "+x.z+" Uhr":"")));r.appendChild(el("span","",x.t));return r})};k.appendChild(fl);wo.appendChild(k)};
 var xKarte=function(x){var k=fc(el("div","mxln-karte")),r=el("div","mxln-xk"),m=el("span",""),t=btn("mxln-xt"+(x.heute?" on":""),x.heute?"✓ Heute gemacht":"Heute gemacht");m.appendChild(el("small","","🧪 Mein Experiment · Tag "+x.tag+" von "+x.tage));m.appendChild(el("b","",x.t));r.appendChild(m);r.appendChild(t);
  t.onclick=function(){t.disabled=true;sav({o:"xtick"},function(f){t.disabled=false;if(!f)zeichne()},1)};k.appendChild(r);return k};
 var BSL=null,ZD="",ZY=null,ZW=null;
 var bwert=function(k,sl,mit){var w=mit==="z"?(ZW||{}):(H.bw||{});return w[k+(sl?"_"+sl:"")]};
 // Auswahl mit mehr als 3 Möglichkeiten: Dropdown (mehrere oder eine); die Gewählten stehen darunter als Knöpfe mit ✕
 var ddMehr=function(bd,o){if(o.art&&window.mxTipp){window.mxTipp(bd,o);return}var sel=(o.sel||[]).slice(),opts=(o.opts||[]).slice(),w=el("div","mxln-ddw"),kn=btn("mxln-ddk",""),li=el("div","mxln-ddl"),aus=el("div","mxln-ch mxln-dda"),wechsle,OFF={};li.hidden=true;
  var kopf=function(){kn.textContent="";kn.appendChild(el("span","",(o.ph||"Auswählen …")+(sel.length?" · "+sel.length+" gewählt":"")));kn.appendChild(el("i","","›"));kn.classList.toggle("auf",!li.hidden)};
  var zeige=function(){li.innerHTML="";var done={},cur=li,mk=function(q){var on=sel.indexOf(q)>-1,b=btn("mxln-ddo"+(on?" on":""),"");b.appendChild(el("i","",on?"✓":""));b.appendChild(el("span","",q));b.onclick=function(){wechsle(q)};cur.appendChild(b)},kopfG=function(t,it){var h=btn("mxln-ddg",""),n=it.filter(function(q){return sel.indexOf(q)>-1}).length,bx=el("div","mxln-ddb"),zu=!OFF[t];h.appendChild(el("span","",t+(n?" · "+n:"")));h.appendChild(el("i","",zu?"▾":"▴"));bx.hidden=zu;h.onclick=function(){OFF[t]=!OFF[t];bx.hidden=!OFF[t];h.lastChild.textContent=OFF[t]?"▴":"▾"};li.appendChild(h);li.appendChild(bx);cur=bx};if(o.grp&&o.grp.length){o.grp.forEach(function(g){var it=g[2].filter(function(q){return opts.indexOf(q)>-1&&!done[q]});if(!it.length)return;kopfG(g[0]+" "+g[1],it);it.forEach(function(q){done[q]=1;mk(q)})});var rest=opts.filter(function(q){return !done[q]});if(rest.length){kopfG("✨ Weitere",rest);rest.forEach(mk)}}else opts.forEach(mk);
   aus.innerHTML="";sel.forEach(function(q){var b=btn("mxln-chip on",q+" ✕");b.onclick=function(){wechsle(q)};aus.appendChild(b)});aus.hidden=!sel.length;kopf()};
  wechsle=function(q){var v=sel.slice(),i=sel.indexOf(q);if(i>-1)sel.splice(i,1);else sel.push(q);zeige();o.chg(sel.slice(),function(er){if(er){sel=v;zeige()}})};
  kn.onclick=function(){li.hidden=!li.hidden;kopf()};w.appendChild(kn);w.appendChild(li);w.appendChild(aus);
  if(o.frei){var ew=el("div",""),ei=document.createElement("input"),eb=btn("mxln-pr","Hinzufügen");ew.style.cssText="display:flex;flex-direction:column;gap:8px;margin-top:8px";ei.type="text";ei.maxLength=30;ei.placeholder=o.frei;ei.style.cssText="flex:none;display:block;min-width:0;width:100%;min-height:46px;box-sizing:border-box;padding:10px 12px;border:1px solid #cfc8e6;border-radius:12px;font:inherit";eb.style.cssText="width:100%;margin:0;flex:none";
   eb.onclick=function(){var v=ei.value.trim();if(!v)return;ei.value="";if(opts.indexOf(v)<0)opts.push(v);if(sel.indexOf(v)<0)wechsle(v);else zeige()};ew.appendChild(ei);ew.appendChild(eb);w.appendChild(ew)}
  bd.appendChild(w);zeige()};
 var ddEin=function(bd,o){var cur=o.sel||"",se=document.createElement("select"),z=document.createElement("option");se.className="mxln-sel";z.value="";z.textContent="Bitte wählen";se.appendChild(z);
  var oo=(o.opts||[]).slice();if(cur&&oo.indexOf(cur)<0)oo.unshift(cur);oo.forEach(function(q){var p=document.createElement("option");p.value=q;p.textContent=q;se.appendChild(p)});se.value=cur;
  se.onchange=function(){var v=se.value,vor=cur;cur=v;o.chg(v,function(er){if(er){cur=vor;se.value=vor}})};bd.appendChild(se)};
 var feld=function(wo,fl,sl,ctx){var key=fl.k,sk=fl.s?sl:"",lab=fl.l,hint="",m=lab.match(/^(.*?)\s*\((.*)\)\s*$/);if(m){lab=m[1];hint=m[2]}
  var cur=bwert(key,sk,ctx),blk=el("div","mxln-fbk");blk.appendChild(el("p","mxln-lb",lab));if(hint)blk.appendChild(el("small","mxln-fh",hint));
  var sp=function(v,cb){var q={o:"bsave",k:key,slot:sl||"",v:v};if(ctx==="z")q.d=ZD;sav(q,function(er,d){if(er){cb(1);return}if(ctx==="z"){ZW=ZW||{};var kk=key+(sk?"_"+sk:"");if(v===""||v===0||(v instanceof Array&&!v.length))delete ZW[kk];else ZW[kk]=v}cb(0)},1)};
  var tot=fl.g&&fl.g.length&&fl.t==="chips"?[].concat.apply([],fl.g.map(function(g){return g[2]})):(fl.o||[]);
  if(fl.t==="chips"&&fl.art&&window.mxTipp){window.mxTipp(blk,{art:fl.art,sel:cur instanceof Array?cur:[],chg:function(v,cb){sp(v,cb)}});wo.appendChild(blk);return}
  if((fl.t==="chips"||fl.t==="wahl")&&tot.length>3){tot=tot.slice();if(fl.t==="chips"){(cur instanceof Array?cur:[]).forEach(function(q){if(tot.indexOf(q)<0)tot.push(q)});ddMehr(blk,{opts:tot,grp:fl.g&&fl.g.length?fl.g:null,sel:cur instanceof Array?cur:[],ph:"Auswählen …",frei:fl.k==="zy_hg"?"Eigene Stimmung …":"",chg:function(v,cb){sp(v,cb)}})}
   else ddEin(blk,{opts:tot,sel:cur||"",chg:function(v,cb){sp(v,cb)}});wo.appendChild(blk);return}
  if(fl.t==="chips"||fl.t==="wahl"){var sel=fl.t==="chips"?(cur instanceof Array?cur.slice():[]):(cur?[cur]:[]),ch=el("div","mxln-ch"+(fl.k==="zy_hgs"?" mxln-zyst":""));
   var gw=null,gz=function(){if(!gw)return;alle(gw,".mxln-gk",function(h){var n=0;(h.mxlnQ||[]).forEach(function(q){if(sel.indexOf(q)>-1)n++});var em=h.querySelector("em");if(em)em.textContent=n?String(n):"";if(em)em.hidden=!n})},
    mkc=function(q,ix,gr){var b=btn("mxln-chip"+(sel.indexOf(q)>-1?" on":""),q);if(!gr&&ix>=8&&sel.indexOf(q)<0)b.hidden=true;b.onclick=function(){var i=sel.indexOf(q),vor=sel.slice();if(fl.t==="wahl"){sel=i>-1?[]:[q]}else{if(i>-1)sel.splice(i,1);else sel.push(q)}
     var root=gr?gw:ch;alle(root,".mxln-chip",function(y){y.classList.toggle("on",sel.indexOf(y.textContent)>-1)});gz();sp(fl.t==="wahl"?(sel[0]||""):sel,function(er){if(er){sel=vor;alle(root,".mxln-chip",function(y){y.classList.toggle("on",sel.indexOf(y.textContent)>-1)});gz()}})};return b};
   if(fl.g&&fl.g.length&&fl.t==="chips"){gw=el("div","mxln-gg");fl.g.forEach(function(g){var on0=g[2].some(function(q){return sel.indexOf(q)>-1}),h=btn("mxln-gk"+(on0?" on":""),""),gc=el("div","mxln-ch mxln-gc");h.mxlnQ=g[2];h.appendChild(el("span","mxln-gi",g[1]));h.appendChild(el("span","mxln-gn",g[0]));h.appendChild(el("em",""));gc.hidden=!on0;
     g[2].forEach(function(q){gc.appendChild(mkc(q,0,1))});h.onclick=function(){gc.hidden=!gc.hidden;h.classList.toggle("on",!gc.hidden)};gw.appendChild(h);gw.appendChild(gc)});gz();blk.appendChild(gw)}
   else{(fl.o||[]).forEach(function(q,ix){ch.appendChild(mkc(q,ix,0))});
   if((fl.o||[]).length>8&&ch.querySelector("[hidden]")){var mo=btn("mxln-chip mxln-mehr","Mehr …");mo.onclick=function(){alle(ch,"[hidden]",function(y){y.hidden=false});mo.hidden=true};ch.appendChild(mo)}
   if(!(fl.o||[]).length)ch.appendChild(el("p","mxln-info","Hier gibt es noch keine Auswahl. Die Liste kannst du in den Einstellungen anlegen."));blk.appendChild(ch);if(fl.k==="zy_hg"){var ew=el("div",""),ei=document.createElement("input");ew.style.cssText="display:flex;flex-direction:column;gap:8px;margin-top:8px";ei.type="text";ei.maxLength=30;ei.placeholder="Eigene Stimmung …";ei.style.cssText="flex:none;display:block;min-width:0;width:100%;min-height:46px;box-sizing:border-box;padding:10px 12px;border:1px solid #cfc8e6;border-radius:12px;font:inherit";var eb=btn("mxln-pr","Hinzufügen");eb.style.cssText="width:100%;margin:0;flex:none";eb.onclick=function(){var v=ei.value.trim();if(!v)return;if(fl.o.indexOf(v)<0){fl.o.push(v);ch.appendChild(mkc(v,0,0))}if(sel.indexOf(v)<0){sel.push(v);alle(ch,".mxln-chip",function(y){y.classList.toggle("on",sel.indexOf(y.textContent)>-1)});sp(sel,function(er){if(er){sel.pop();alle(ch,".mxln-chip",function(y){y.classList.toggle("on",sel.indexOf(y.textContent)>-1)})}})}ei.value=""};ew.appendChild(ei);ew.appendChild(eb);blk.appendChild(ew)}}}
  else if(fl.t==="skala"){var f5=el("div","mxln-f5");[1,2,3,4,5].forEach(function(n){var b=btn("mxln-fc z"+(cur===n?" on":""),"");b.appendChild(el("i","",String(fl.k.indexOf("zy_")===0?["😞","🙁","😐","🙂","😄"][n-1]:n)));b.onclick=function(){var vor=cur,neu=cur===n?0:n;cur=neu;alle(f5,"button",function(y,i){y.classList.toggle("on",neu===i+1)});sp(neu,function(er){if(er){cur=vor;alle(f5,"button",function(y,i){y.classList.toggle("on",vor===i+1)})}})};f5.appendChild(b)});blk.appendChild(f5)}
  else{var ta=el("textarea","mxln-ta"),ok=btn("mxln-pr","Speichern");ta.maxLength=2000;ta.rows=3;ta.value=typeof cur==="string"?cur:"";ok.style.cssText="margin-top:8px;width:100%";ok.onclick=function(){ok.disabled=true;sp(ta.value,function(er){ok.disabled=false;if(!er)toast("✓ Gespeichert")})};blk.appendChild(ta);blk.appendChild(ok)}
  wo.appendChild(blk)};
 var tzSlots=function(wo,fn){var g=el("div","mxln-slots");(C.sl||[]).forEach(function(a){var o=btn("mxln-opt"+(BSL===a[0]?" on":""),a[1]+" "+a[2]);o.onclick=function(){BSL=a[0];alle(g,"button",function(y){y.classList.toggle("on",y===o)});fn()};g.appendChild(o)});wo.appendChild(g)};
 var baustein=function(id){var b=(C.bd||{})[id];if(!b)return;var s=blatt(b.i+" "+b.t,"Tippen speichert sofort"),has=false;b.f.forEach(function(f){if(f.s)has=true});if(!BSL)BSL=slot;
  var body=el("div",""),draw=function(){body.innerHTML="";if(has)tzSlots(body,draw);b.f.forEach(function(f){feld(body,f,BSL,"h")})};
  var fu=btn("mxln-pr","Fertig");fu.onclick=function(){s.zu();zeichne()};s.fu.appendChild(fu);s.fu.className+=" ein";s.bd.appendChild(body);draw()};
 var sportBlatt=function(){var b=(C.bd||{}).sport;if(!b)return;AC=GCOL.sport;var s=blatt("🏃 Sport","Art und Dauer wählen"),body=el("div",""),A="",M=0,arten=((b.f[0]||{}).o)||[];
 var draw=function(){body.innerHTML="";var l=H.sp||[],ei,mi,ch,mc;
  if(l.length){var li=el("div","mxln-lbl");l.forEach(function(q){var p=el("p","");p.appendChild(document.createTextNode(q.a+" · "+q.m+" Min."+(q.kc?" · "+q.kc+" kcal":"")+" "));var x=btn("mxln-gh","✕");x.setAttribute("aria-label","Entfernen");x.onclick=function(){x.disabled=true;sav({o:"sdel",i:q.i},function(er){x.disabled=false;if(!er)draw()},1)};p.appendChild(x);li.appendChild(p)});body.appendChild(el("p","mxln-lb","Heute"));body.appendChild(li)}
  body.appendChild(el("p","mxln-lb","Welche Art?"));ch=el("div","mxln-ch");arten.forEach(function(q){var c=btn("mxln-chip"+(A===q?" on":""),q);c.onclick=function(){A=q;ei.value="";alle(ch,".mxln-chip",function(y){y.classList.toggle("on",y===c)})};ch.appendChild(c)});body.appendChild(ch);
  ei=el("input","mxln-in");ei.type="text";ei.maxLength=60;ei.placeholder="Oder etwas anderes …";ei.oninput=function(){A=ei.value.trim();alle(ch,".mxln-chip",function(y){y.classList.remove("on")})};body.appendChild(ei);
  body.appendChild(el("p","mxln-lb","Wie lange?"));mc=el("div","mxln-ch");[15,30,45,60,90].forEach(function(n){var c=btn("mxln-chip"+(M===n?" on":""),n+" Min.");c.onclick=function(){M=n;mi.value="";alle(mc,".mxln-chip",function(y){y.classList.toggle("on",y===c)})};mc.appendChild(c)});body.appendChild(mc);
  mi=el("input","mxln-in");mi.type="number";mi.min=1;mi.max=600;mi.placeholder="Oder Minuten eintippen";mi.oninput=function(){M=parseInt(mi.value,10)||0;alle(mc,".mxln-chip",function(y){y.classList.remove("on")})};body.appendChild(mi);
  var ki=el("input","mxln-in");ki.type="number";ki.min=0;ki.max=5000;ki.placeholder="kcal (freiwillig)";body.appendChild(ki);
  var ok=btn("mxln-pr","Eintragen");ok.style.cssText="margin-top:10px;width:100%";ok.onclick=function(){if(!A){toast("Bitte wähle die Art.",1);return}if(!M){toast("Bitte wähle die Dauer.",1);return}ok.disabled=true;sav({o:"sadd",a:A,m:M,kc:ki.value||0},function(er){ok.disabled=false;if(er)return;A="";M=0;draw()})};body.appendChild(ok)};
  var fu=btn("mxln-pr","Fertig");fu.onclick=function(){s.zu();zeichne()};s.fu.appendChild(fu);s.fu.className+=" ein";s.bd.appendChild(body);draw()};
 var addTage=function(d,n){var t=new Date(d+"T12:00:00Z");t.setUTCDate(t.getUTCDate()+n);return t.toISOString().slice(0,10)};
 var zytBau=function(inn,direkt){var det=inn.parentNode,fertig=false,lad=function(){if(fertig)return;fertig=true;inn.appendChild(el("p","mxln-info","Lädt …"));
  post({o:"zyt",d:ZD},function(er,d){inn.innerHTML="";if(er||!d||!d.zyt){fertig=false;inn.appendChild(el("p","mxln-info","Das hat gerade nicht geklappt. Klapp es bitte noch einmal auf."));return}
   var Z=d.zyt,M=Z.m||{};if(!direkt)inn.appendChild(el("p","mxln-zq-th","Typische Tendenzen in einem Zyklus, dazu passende Nährstoffe über Nahrung und Supplemente. Tippe an, ob die Stimmung bei dir passt. Wenn nicht, tipp deine Stimmung ein: Der Hauptaspekt (der innere Anteil dahinter) erscheint dann automatisch."+(Z.std?" Trag den ersten Tag deiner Periode ein, dann passen sich die Tage an deinen Zyklus an.":"")));
   var fr=el("div","mxln-zq-ts");inn.appendChild(fr);
   var OP=Z.o||[];if(direkt&&!Z.heute){inn.appendChild(el("p","mxln-info","Trag den ersten Tag deiner Periode ein, dann erscheinen hier Stimmung und Nährstoffe für heute."));return}Z.z.forEach(function(r){if(direkt&&r.d!==Z.heute)return;var m=M[r.d]||{s:0,t:"",oa:""};m.gt=m.t||"";m.gp=m.gp||0;var c=el("div","mxln-zq-t"+(Z.heute===r.d?" heute":"")),h=el("div","mxln-zq-k"),a=el("b","","Tag "+r.d+" · "+r.l),p=el("small","",r.p);h.appendChild(a);h.appendChild(p);c.appendChild(h);
    if(direkt){var ty=el("div","mxln-zq-typ");ty.appendChild(el("small","","So ist die Stimmung heute typischerweise"));ty.appendChild(el("b","",r.sa||r.s));c.appendChild(ty);c.appendChild(el("p","mxln-zq-q","Passt das bei dir heute?"))}else c.appendChild(el("p","mxln-zq-s","Typisch: "+(r.sa||r.s)));var bw=el("div","mxln-zq-b"),ja=btn("mxln-zq-j"+(m.s===1?" on":""),"✔ Passt bei mir"),ne=btn("mxln-zq-n"+(m.s===2?" on":""),"🚫 Passt nicht"),eg=el("div","mxln-zq-e"),mo=el("div","mxln-zq-mo"),TF=null,sg=document.createElement("select"),oa=el("p","mxln-zq-o",""),gw=el("div","mxln-zq-g"),gt=el("p","mxln-zq-o",""),gb=el("div","mxln-zq-b"),gj=btn("mxln-zq-j","✔ In den Gegenpol gewechselt"),gn=btn("mxln-zq-n","Noch nicht"),GP=Z.gp||{};gb.appendChild(gj);gb.appendChild(gn);gw.appendChild(gt);gw.appendChild(gb);var gs=document.createElement("select");gs.className="mxln-zq-i";gs.setAttribute("aria-label","Wann gekippt, Tag "+r.d);["Gekippt am selben Tag","Gekippt 1 Tag später","Gekippt 2 Tage später","Gekippt 3 Tage später","Gekippt 4 Tage später","Gekippt 5 Tage später","Gekippt 6 Tage später","Gekippt 7 Tage später"].forEach(function(x,i){if(i&&Z.heute&&r.d+i>Z.heute)return;var o=document.createElement("option");o.value=i;o.textContent=x+(i?" (Tag "+(r.d+i)+")":"");gs.appendChild(o)});gw.appendChild(gs);
    [["","Wie stark ist es? (erst „Passt“ oder „Passt nicht“ wählen)"],["Leicht","Leicht – ist da, aber du bleibst gelassen"],["Mittel","Mittel – spürbar, beeinflusst deinen Tag"],["Stark","Stark – bestimmt gerade dein Erleben"]].forEach(function(x){var o=document.createElement("option");o.value=x[0];o.textContent=x[1];sg.appendChild(o)});sg.className="mxln-zq-i";sg.value=m.st||"";sg.setAttribute("aria-label","Stärke an Tag "+r.d);
    var zeigO=function(){oa.textContent="";oa.hidden=true;var oz=m.t?m.oa:(m.s===1?(r.ta||""):"");var g=oz?GP[oz]:"";gw.style.display="";gb.style.display=g?"":"none";gt.textContent=g?"🔄 Gegenpol: "+g+". Jeder Aspekt hat eine Stärke auf der anderen Seite derselben Münze. Beginnst du den Tag im Aspekt und schaffst es im Lauf des Tages zu wechseln, trag es hier ein.":"🔄 Gegenpol: Sobald du „Passt bei mir“ oder deine Stimmung wählst, zeigt sich hier die Stärke dahinter. Wechselst du im Lauf des Tages dorthin, trag es hier ein.";gj.className="mxln-zq-j"+(m.gp===1?" on":"");gn.className="mxln-zq-n"+(m.gp===2?" on":"");gs.style.display=m.gp===1?"":"none";gs.value=String(m.gv||0);if(gs.value==="")gs.value="0"};var zeigE=function(){mo.style.display=m.s===2?"":"none";sg.disabled=!m.s};zeigO();zeigE();
    var sp=function(v){if((v||"")!==m.gt){m.gp=0;m.gv=0;m.gt=v||""}if(m.gp!==1)m.gv=0;post({o:"zyts",zt:r.d,s:m.s,t:v||"",st:sg.value,gp:m.gp||0,gv:m.gv||0},function(er,d){if(er){toast(er,1);return}m.oa=d&&d.oa?d.oa:"";zeigO()})};
    ja.onclick=function(){m.s=m.s===1?0:1;m.t="";m.oa="";if(TF)TF.setze("");ja.className="mxln-zq-j"+(m.s===1?" on":"");ne.className="mxln-zq-n";zeigE();zeigO();sp("")};
    ne.onclick=function(){m.s=m.s===2?0:2;if(m.s!==2){m.t="";m.oa="";if(TF)TF.setze("");sg.value=""}ne.className="mxln-zq-n"+(m.s===2?" on":"");ja.className="mxln-zq-j";zeigE();zeigO();sp(m.t)};
    var an=function(){if(m.t&&m.s!==2){m.s=2;ne.className="mxln-zq-n on";ja.className="mxln-zq-j"}};sg.onchange=function(){if(m.t||m.s===1)sp(m.t)};
    bw.appendChild(ja);bw.appendChild(ne);c.appendChild(bw);if(window.mxTipp)TF=window.mxTipp(mo,{art:"gf",ein:1,sel:m.t||"",tph:"Stimmung tippen …",chg:function(v,cb){m.t=v||"";an();sp(m.t);cb(0)},nach:function(){if(m.t)sp(m.t)}});eg.appendChild(mo);eg.appendChild(sg);eg.appendChild(oa);eg.appendChild(gw);gj.onclick=function(){m.gp=m.gp===1?0:1;sp(m.t)};gn.onclick=function(){m.gp=m.gp===2?0:2;sp(m.t)};gs.onchange=function(){m.gv=parseInt(gs.value,10)||0;sp(m.t)};c.appendChild(eg);if(!direkt&&r.n)c.appendChild(el("p","mxln-zq-n2","🌿 "+r.n));fr.appendChild(c)})})};if(direkt)lad();else det.addEventListener("toggle",function(){if(det.open)lad()})};
 var zyklusBlatt=function(){var zyOf={};AC=GCOL.zyklus;var b=(C.bd||{}).zyklus,s=blatt("🌙 Zyklus","Tippen speichert sofort"),body=el("div","");s.m.firstChild.classList.add("mxln-zbr");ZD=H.heute||H.tag;
  var lade=function(cb){if(ZD===H.tag&&!DAY){ZY=H.zy;ZW=H.bw;cb();return}post({o:"btd",d:ZD},function(er,d){if(er){toast(er,1);return}ZY=d.zy;ZW=d.bw;cb()})};
  var draw=function(){body.innerHTML="";var nv=el("div","mxln-dn"),zur=btn("mxln-dnb","‹"),vor=btn("mxln-dnb","›");zur.setAttribute("aria-label","Tag davor");vor.setAttribute("aria-label","Tag danach");
   var zdi=el("input","mxln-di"),hz0=H.heute||H.tag;zdi.type="date";zdi.max=hz0;zdi.value=ZD;zdi.setAttribute("aria-label","Datum wählen");zdi.onchange=function(){if(zdi.value){ZD=zdi.value>hz0?hz0:zdi.value;lade(draw)}};nv.className+=" mxln-dnw";nv.appendChild(zur);nv.appendChild(zdi);nv.appendChild(vor);
   zur.onclick=function(){ZD=addTage(ZD,-1);lade(draw)};if(ZD>=(H.heute||H.tag)){vor.disabled=true;vor.className+=" zu"}else vor.onclick=function(){ZD=addTage(ZD,1);lade(draw)};body.appendChild(nv);var zib=btn("mxln-zyib","");zib.innerHTML="<span>ⓘ</span> Zyklus-Infos: Phase, Hormone, Tipps <b>›</b>";zib.onclick=function(){s.zu();zyklusInfo()};body.appendChild(zib);
   var infs=(ZY&&ZY.inf)||[],kart=function(a){var c=fc(el("div","mxln-karte")),h=el("div","mxln-kt"),t=el("div","mxln-zyi");h.appendChild(el("span","",a[0]));c.appendChild(h);t.innerHTML=a[1];c.appendChild(t);return c};
   var hgI=-1;infs.forEach(function(a,q){if(hgI<0&&String(a[0]).indexOf("Hintergrund")>-1)hgI=q});
   var hat=function(k){var v=(ZW||{})[k];return !!v&&(!(v instanceof Array)||v.length>0)};
   var zk=fc(el("div","mxln-karte mxln-zyk")),top=el("div","mxln-zyt0"),
   sek=function(t,k){var d=el("div","mxln-zys "+(k||"")),i=el("div","mxln-zysb");d.appendChild(el("p","mxln-zysh",t));d.appendChild(i);zk.appendChild(d);return i};
   if(ZY&&ZY.kurz)top.appendChild(el("p","mxln-zykurz",ZY.kurz));else top.appendChild(el("p","mxln-info","Trag den ersten Tag deiner Periode ein, dann erscheinen Zyklustag und Phase."));zk.appendChild(top);
   var s1=sek("🩸 Periode und Eisprung","mxln-zy1");
   var ch=el("div","mxln-zkg");[["start","🩸","Periode gestartet"],["ende","🩸","Periode vorbei"],["ov","🌸","Eisprung"],["in","💜","Intim gewesen"]].forEach(function(a){var on=ZY&&ZY[a[0]]?1:0,c=btn("mxln-zkn"+(on?" da":""),"");c.appendChild(el("i","",a[1]));c.appendChild(el("span","",a[2]));c.appendChild(el("em","","✓"));c.onclick=function(){var neu=on?0:1;c.disabled=true;post({o:"zyk",was:a[0],an:neu,d:ZD},function(er,d){c.disabled=false;if(er){toast(er,1);return}toast("✓ Gespeichert");lade(draw)})};ch.appendChild(c)});s1.appendChild(ch);
   zk.appendChild(el("p","mxln-info","Gefühle, Körper, Lust und Beziehung trägst du bei „Wie geht es mir?“ ein. Dort steht auch, was für deinen Zyklustag typisch ist."));body.appendChild(zk);
   // Mondphase, Hormone, Tipps und die ganze Tabelle stehen hinter „Infos zu deinem Zyklus“ (zyklusInfo); hier nur die Abfrage für heute
   if(ZD===(H.heute||H.tag)){var hn=!!(ZY&&ZY.hn),nb=btn("mxln-zynb"+(hn?" on":""),hn?"✓ Heute nichts Besonderes (zurücknehmen)":"Heute nichts Besonderes");nb.onclick=function(){nb.disabled=true;post({o:"zynichts",v:hn?0:1},function(er){nb.disabled=false;if(er){toast(er,1);return}toast(hn?"Zurückgenommen":"✓ Gespeichert");lade(draw)})};body.appendChild(nb)}};
  var fu=btn("mxln-pr","Fertig");fu.onclick=function(){s.zu();zeichne()};s.fu.appendChild(fu);s.fu.className+=" ein";s.bd.appendChild(body);lade(draw)};
 var zyklusInfo=function(){AC=GCOL.zyklus;ZD=H.heute||H.tag;var s=blatt("🌙 Infos zu deinem Zyklus","Phase, Mond, Hormone und Tipps"),body=el("div","");s.m.firstChild.classList.add("mxln-zbr");
  var fu=btn("mxln-pr","Schließen");fu.onclick=s.zu;s.fu.appendChild(fu);s.fu.className+=" ein";s.bd.appendChild(body);
  var nk=fc(el("div","mxln-karte")),nh=el("div","mxln-kt"),nt=el("div","mxln-zyi");nh.appendChild(el("span","","🌿 Passende Nährstoffe heute"));nk.appendChild(nh);nk.appendChild(nt);nk.hidden=true;body.appendChild(nk);
  post({o:"zyt",d:ZD},function(er2,d2){if(er2||!d2||!d2.zyt)return;var Z=d2.zyt;Z.z.forEach(function(r){if(Z.heute&&r.d===Z.heute){nt.appendChild(el("p","",r.n||"Für diesen Zyklustag gibt es keinen besonderen Nährstoff-Tipp."));nt.appendChild(el("small","","Zyklustag "+r.d+" · "+r.p));nk.hidden=false}})});
  post({o:"btd",d:ZD},function(er,d){if(er){toast(er,1);return}var zy=d.zy,infs=(zy&&zy.inf)||[],hgI=-1;infs.forEach(function(a,q){if(hgI<0&&String(a[0]).indexOf("Hintergrund")>-1)hgI=q});
   var kart=function(a){var c=fc(el("div","mxln-karte")),h=el("div","mxln-kt"),t=el("div","mxln-zyi");h.appendChild(el("span","",a[0]));c.appendChild(h);t.innerHTML=a[1];c.appendChild(t);return c};
   infs.forEach(function(a,q){if(q!==hgI)body.appendChild(kart(a))});
   })};
 var bausteine=function(){var bt=(H.bt||[]).filter(function(b){return b.id==="zyklus"});if(!bt.length)return;var k=karte("Zyklus",""),g=el("div","mxln-bg");
  bt.forEach(function(b){if(ESS&&b.id==="essen")return;var t=b.u?el("a","mxln-bk"+(b.ok?" ok":"")):btn("mxln-bk"+(b.ok?" ok":""),"");if(b.u)t.href=b.u;t.appendChild(el("i","",b.i));var m=el("span","");m.appendChild(el("b","",b.t));m.appendChild(el("small","",b.s));t.appendChild(m);
   if(!b.u)t.onclick=function(){if(b.id==="zyklus")zyklusBlatt();else baustein(b.id)};g.appendChild(t)});k.appendChild(g);P.appendChild(k)};
 if(ESS&&ESS.parentNode)ESS.parentNode.removeChild(ESS);
 var essenBlatt=function(){if(!ESS||ESH)return;AC=GCOL.essen;var k=fc(el("div","mxln-karte mxln-ek auf")),kt=el("div","mxln-kt"),xb=btn("mxln-gh mxln-ekx","✕ Schließen"),wr=el("div","mxln-sh mxln-ekw");kt.appendChild(el("span","","🍽️ Ernährung und Supplemente"));kt.appendChild(xb);k.appendChild(kt);if(C.eu){var en=el("div","mxln-dn mxln-dnw"),ez=btn("mxln-dnb","‹"),ev=btn("mxln-dnb zu","›"),ei=el("input","mxln-di"),hd=H.heute||H.tag,eg=function(d){location.href=C.eu+(C.eu.indexOf("?")>-1?"&":"?")+"d="+d};ev.disabled=true;ei.type="date";ei.max=hd;ei.value=hd;ei.setAttribute("aria-label","Datum wählen");ez.onclick=function(){eg(addTage(hd,-1))};ei.onchange=function(){if(ei.value&&ei.value<hd)eg(ei.value)};en.appendChild(ez);en.appendChild(ei);en.appendChild(ev);k.appendChild(en)}var ef=window.mxfnEk?window.mxfnEk("essen",GCOL.essen,"rd"):null;if(ef)k.appendChild(ef);ESS.hidden=false;k.appendChild(ESS);wr.appendChild(k);
  var es=function(e){if(e.key==="Escape")zu()},zu=function(){if(!ESH)return;ESH=null;document.removeEventListener("keydown",es);if(ESS.parentNode)ESS.parentNode.removeChild(ESS);if(wr.parentNode)wr.parentNode.removeChild(wr);if(!document.querySelector(".mxln-sh"))document.documentElement.classList.remove("mxln-lock");post({o:"h"},function(){zeichne()})};
  xb.onclick=zu;wr.addEventListener("click",function(e){if(e.target===wr)zu()});document.addEventListener("keydown",es);document.body.appendChild(wr);document.documentElement.classList.add("mxln-lock");ESH=wr};
 var kacheln=function(){var a=[],n=0,nm=[],d,ok=0,ges;(C.sl||[]).forEach(function(q){var v=(H.c||{})[q[0]]||{};if(v.st||v.en||(v.gf||[]).length){n++;nm.push(q[2])}});
  if((H.nz||[]).indexOf("wohl")<0)a.push({id:"wohl",i:"💜",t:"Wie geht es mir?",s:n?nm.join(" · ")+" ✓":"Stimmung, Energie, Körper",ok:n>0,c:GCOL.wohl});
  var fr=H.frage||{};if((H.nz||[]).indexOf("frage")<0)a.push({id:"frage",i:"❓",t:"Frage des Tages",s:fr.a?"Beantwortet ✓":"Ein Satz genügt",ok:!!fr.a,c:GCOL.frage});
  var tn=0;(H.tb||[]).forEach(function(x){if(!x.q)tn++});if((H.nz||[]).indexOf("tb")<0)a.push({id:"tb",i:"📓",t:"Tagebuch",s:tn?(tn===1?"1 Eintrag heute ✓":tn+" Einträge heute ✓"):"Schreib, was heute da ist",ok:tn>0,c:GCOL.tb});
  if(H.lbok&&(H.nz||[]).indexOf("lb")<0){var ln=(H.lb||[]).length;a.push({id:"lb",i:"🌟",t:"Lichtblick",s:ln?H.lb[0]:"Was war heute gut?",ok:ln>0,c:GCOL.lb})}
  d=H.dy||{};ges=(d.auto||[]).length+(d.liste||[]).length;(d.auto||[]).concat(d.liste||[]).forEach(function(q){if(q.ok)ok++});if(H.dyan&&ges>0)a.push({id:"daily",i:"✅",t:"Daily",s:ges?ok+" von "+ges+" erledigt"+(ok>=ges?" ✓":""):"Deine tägliche Praxis",ok:ges>0&&ok>=ges,c:GCOL.daily});
  (H.bt||[]).forEach(function(b){if(b.id==="essen"&&ESS)a.push({id:"essen",i:"🍽️",t:"Ernährung",s:b.ok?b.s+" ✓":"Mahlzeiten und Supplemente",ok:!!b.ok,c:GCOL.essen})});
  (H.bt||[]).forEach(function(b){if(b.id==="sport")a.push({id:"sport",i:"🏃",t:"Sport",s:b.ok?b.s+" ✓":"Art und Dauer",ok:!!b.ok,c:GCOL.sport})});
  (H.bt||[]).forEach(function(b){if(b.id==="zyklus")a.push({id:"zyklus",i:"🌙",t:"Zyklus",s:b.ok?(H.zyk||b.s).split(" · ").pop()+" ✓":(H.zyk||"Heute noch nichts").split(" · ").pop(),ok:!!b.ok,warn:!b.ok&&new Date().getHours()>=17,c:GCOL.zyklus})});
  if(H.lbok&&(H.nz||[]).indexOf("lb")<0)a.push({id:"glb",i:"🫙",t:"Lichtblick aus meinem Glas wählen",s:"",ok:false,info:1,c:GCOL.glb});
  if(H.satz&&(H.nz||[]).indexOf("satz")<0)a.push({id:"satz",i:"🌟",t:"Mein tragender Satz",s:H.satz.t?"„"+H.satz.t+"“":"Ein Satz, der dich durch den Tag trägt",ok:!!H.satz.t,info:1,c:GCOL.satz});
  return a};
 // Mein tragender Satz: kurze Erklärung, aktueller Satz, ändern, aus den Glaubenssätzen übernehmen, Dauer
 var satzKarte=function(wo){var s=H.satz;if(!s)return;var k=kk("🌟 Mein tragender Satz",s.t?"noch "+s.rest+(s.rest===1?" Tag":" Tage"):"");
  k.appendChild(el("p","mxln-info","Ein tragender Satz ist ein kurzer Satz, der dich durch den Tag trägt. Sag ihn dir immer wieder, in Gedanken oder laut. So prägt er sich ein und löst nach und nach einen alten Glaubenssatz ab."));
  if(s.t)k.appendChild(el("p","mxln-glb","„"+s.t+"“"));
  if(s.t){var zr=el("div","mxln-szr"),zt=el("span","mxln-szt"),zp=btn("mxln-pr mxln-szp","+ 1");zr.style.cssText="display:flex;align-items:center;gap:12px;margin:0 0 14px;padding:10px 12px;border-radius:14px;border:2px solid #1a9a9a;background:rgba(26,154,154,.08)";zt.style.cssText="flex:1;font-weight:800;line-height:1.3";zp.style.cssText="flex:0 0 auto;min-width:72px;min-height:48px;font-size:22px";
   var zzeig=function(){var gz=+s.zl||0,ok2=gz>0&&(+s.n||0)>=gz;zt.textContent=ok2?"✓ Heute geschafft: "+s.n+" von "+gz:"Heute gesagt: "+(+s.n||0)+" von "+gz;zt.style.color=ok2?"#1c8a4c":"";zr.style.borderColor=ok2?"#1c8a4c":"#1a9a9a"};s.n=+s.n||0;zzeig();
   zp.onclick=function(){if(zp.disabled)return;zp.disabled=true;post({o:"satzplus"},function(err,d){zp.disabled=false;if(err){toast(err,1);return}s.n=+d.satz_n;if(d.satz_z)s.zl=+d.satz_z;zzeig()})};
   zr.appendChild(zt);zr.appendChild(zp);k.appendChild(zr);s.zzeig=zzeig}
  var ta=el("textarea","mxln-ta"),dl=el("select","mxln-sel");ta.rows=3;ta.maxLength=300;ta.placeholder="Dein Satz, zum Beispiel: Ich darf mir Zeit nehmen.";ta.value=ENT.satz!=null?ENT.satz:(s.t||"");ta.addEventListener("input",function(){ENT.satz=ta.value});
  var l1=el("p","mxln-info",s.t?"Satz ändern":"Dein Satz");l1.style.cssText="margin:14px 0 4px;font-weight:800";k.appendChild(l1);
  if(s.gs&&s.gs.length){var sl=el("select","mxln-sel"),o0=el("option","","Aus meinen Glaubenssätzen übernehmen …");o0.value="";sl.appendChild(o0);s.gs.forEach(function(g){var o=el("option","",g);o.value=g;sl.appendChild(o)});sl.style.cssText="display:block;width:100%;margin:0 0 8px";sl.onchange=function(){if(sl.value){ta.value=sl.value;ENT.satz=sl.value}};k.appendChild(sl)}
  else{var l0=el("p","mxln-info","Sobald du in der Selbsterkenntnis bei einem Glaubenssatz einen neuen Satz notierst, kannst du ihn hier übernehmen.");l0.style.margin="0 0 8px";k.appendChild(l0)}
  k.appendChild(ta);
  var l2=el("p","mxln-info","Wie lange soll er bleiben?");l2.style.cssText="margin:12px 0 4px;font-weight:800";k.appendChild(l2);(s.wahl||[]).forEach(function(w){var o=el("option","",w[1]);o.value=w[0];if(+w[0]===+s.tg)o.selected=true;dl.appendChild(o)});dl.style.cssText="display:block;width:100%;margin:0 0 12px";k.appendChild(dl);
  var zs=el("select","mxln-sel");if(s.zw&&s.zw.length){var l3=el("p","mxln-info","Wie oft am Tag möchtest du ihn sagen?");l3.style.cssText="margin:0 0 4px;font-weight:800";k.appendChild(l3);s.zw.forEach(function(w){var o=el("option","",w[1]);o.value=w[0];if(+w[0]===+s.zl)o.selected=true;zs.appendChild(o)});zs.style.cssText="display:block;width:100%;margin:0 0 12px";zs.setAttribute("data-satzziel","1");
   zs.onchange=function(){var v=zs.value;zs.disabled=true;post({o:"satzziel",zl:v},function(err){zs.disabled=false;if(err){toast(err,1);zs.value=s.zl;return}s.zl=+v;if(s.zzeig)s.zzeig();toast("✓ "+v+" Mal am Tag")})};k.appendChild(zs)}
  var ez=el("div","mxln-ez"),ok=btn("mxln-pr",s.t?"Satz ändern":"Satz festlegen");ok.onclick=function(){var t=ta.value.trim();if(!t){ta.focus();return}ok.disabled=true;post(s.zw&&s.zw.length?{o:"satz",v:t,tg:dl.value,zl:zs.value}:{o:"satz",v:t,tg:dl.value},function(err){ok.disabled=false;if(err){toast(err,1);return}ENT.satz=null;toast("✓ Gespeichert");zeichne()})};ez.appendChild(ok);
  if(s.t){var weg=btn("mxln-gh","Loslassen");weg.onclick=function(){weg.disabled=true;post({o:"satzweg"},function(err){weg.disabled=false;if(err){toast(err,1);return}ENT.satz=null;toast("Losgelassen");zeichne()})};ez.appendChild(weg)}
  k.appendChild(ez);wo.appendChild(k)};
 var zsListe=function(zs){var zl=el("div","mxln-zs");zs.forEach(function(x){var r=x.u?el("a","mxln-zi"):(x.id?btn("mxln-zi",""):el("div","mxln-zi")),m=el("span","");if(x.u)r.href=x.u;r.appendChild(el("time","",x.z||""));r.appendChild(el("i","",x.ic));m.appendChild(el("b","",x.t));m.appendChild(el("span","",x.s));r.appendChild(m);
    if(x.id)r.onclick=function(){var e=null;(H.tb||[]).forEach(function(q){if(q.id===x.id)e=q});if(e)eintrag(e,0)};zl.appendChild(r)});return zl};
 var meinTag=function(wo){var zs=H.zs||[],zk=kk("Mein Tag bisher",zs.length?(zs.length===1?"1 Eintrag":zs.length+" Einträge"):"");zk.classList.add("mxln-mt");zk.appendChild(el("p","mxln-info","Alles, was du heute eingetragen hast, der Reihe nach."));
  if(!zs.length)zk.appendChild(el("p","mxln-info","Noch ist nichts da. Tippe eine Kachel an und trag etwas ein."));
  else zk.appendChild(zsListe(zs));wo.appendChild(zk)};
 var GLL=null,glasBlick=function(wo){var a=H.lba,k=kk("🫙 Lichtblick aus meinem Glas wählen","");k.classList.add("mxln-glk");k.appendChild(el("p","mxln-info","Jeden Tag ein anderer Lichtblick aus deinem Glas. Magst du einen weiteren, zieh ihn selbst."));
  k.appendChild(el("p","mxln-gl-l","Dein Lichtblick heute"));
  if(a){var z=el("p","mxln-glb",a.t);if(a.d)z.insertBefore(el("small","",a.d),z.firstChild);k.appendChild(z)}else k.appendChild(el("p","mxln-info","Noch ist nichts aus früheren Tagen im Glas. Leg heute einen Lichtblick hinein, dann erscheint er hier an einem anderen Tag."));
  k.appendChild(el("p","mxln-gl-l","Dein Glas"));
  var gk=el("div","mxln-gjk"),gx=el("div","mxln-glas"),gm=el("span",""),gn=el("b",""),gl=el("small","","Lichtblicke gesammelt"),gb=btn("mxln-gz","Einen weiteren ziehen"),gz=el("div","mxln-zug"),zul=null;gb.hidden=true;gz.hidden=true;gm.appendChild(gn);gm.appendChild(gl);gx.appendChild(glasSvg(0));gx.appendChild(gm);gk.appendChild(gx);gk.appendChild(gb);gk.appendChild(gz);k.appendChild(gk);
  var zieh=function(){var l=GLL||[];if(!l.length)return;var i=Math.floor(Math.random()*l.length);if(l.length>1&&zul&&l[i].t===zul)i=(i+1)%l.length;zul=l[i].t;gz.innerHTML="";gz.hidden=false;gz.appendChild(el("small","",l[i].dl));gz.appendChild(el("p","",l[i].t))};
  var fuell=function(){var n=(GLL||[]).length;gx.replaceChild(glasSvg(n),gx.firstChild);gn.textContent=String(n);gl.textContent=n===1?"Lichtblick gesammelt":"Lichtblicke gesammelt";if(n){gb.hidden=false}};
  gb.onclick=zieh;if(GLL)fuell();else post({o:"ltl"},function(er,d){if(er||!d)return;GLL=d.rows||[];fuell()});
  wo.appendChild(k)};
 var inhalt=function(id,wo){AC=GCOL[id]||AC;if(id==="wohl")checkin(wo);else if(id==="frage")frage(wo);else if(id==="tb")tagebuch(wo);else if(id==="lb")lichtblick(wo);else if(id==="daily")dailyKarte(wo);else if(id==="glb")glasBlick(wo);else if(id==="satz")satzKarte(wo)};
 var sogehts=function(){var B=blatt("So geht's","Dein Logbuch in 4 Schritten");B.fu.className="mxln-sf ein";[["1","Tippe eine Kachel an. Es öffnet sich eine Karte zum Eintragen."],["2","Alles speichert von selbst oder mit einem Tipp. Die Kachel wird grün."],["3","Du musst nicht alles ausfüllen. Stimmung und Energie reichen für den Anfang."],["4","Unten bei „Im Überblick“ siehst du nach ein paar Tagen, was dir guttut."]].forEach(function(a){var z=el("p","mxln-pz");z.appendChild(el("small","","Schritt "+a[0]));z.appendChild(document.createTextNode(a[1]));B.bd.appendChild(z)});var f=btn("mxln-pr","Alles klar");f.onclick=B.zu;B.fu.appendChild(f)};
 var heute=function(){var K=kacheln(),wide=false,fertig=0,ges0=0;K.forEach(function(x){if(x.info)return;ges0++;if(x.ok)fertig++});if(wide&&(!auf||auf==="essen"||auf==="zyklus"))auf="wohl";
  var k=el("div","mxln-nk"),pl=el("div","mxln-pills"),fb=el("span","mxln-fb"),u=el("u","");var mq=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:980px)").matches)},iAuf=mq()||!C.iz,ikp=btn("mxln-ik",""),ikt=el("span","mxln-it"),ike=el("span","mxln-ie",""),iik=el("div","mxln-ib");ikt.appendChild(el("b","","📓 Logbuch"));ikt.appendChild(el("small","","Sieh mit der Zeit, was dir guttut."));ikp.appendChild(ikt);ikp.appendChild(ike);var ikz=function(){ike.innerHTML=iAuf?"<i>▲</i><span>Zuklappen</span>":"<i>▼</i><span>Aufklappen</span>";iik.hidden=!iAuf;k.classList.toggle("zu",!iAuf);ikp.setAttribute("aria-expanded",iAuf?"true":"false")};ikz();ikp.onclick=function(){if(mq())return;iAuf=!iAuf;ikz();post({o:"introzu",v:iAuf?0:1},function(){})};k.appendChild(ikp);var nt=el("div","mxln-nkt");nt.appendChild(el("small","",H.dl||"Heute"));if(H.serie>1)nt.appendChild(el("span","mxln-pill","🔥 "+H.serie+" Tage in Folge"));k.appendChild(nt);var nkz=el("div","mxln-nkz");nkz.appendChild(el("b","",fertig+" von "+ges0+" eingetragen"));k.appendChild(nkz);u.style.width=Math.round(100*fertig/Math.max(1,ges0))+"%";fb.appendChild(u);k.appendChild(fb);
  // Seit 1.484.0: die lila Kachel ist kompakt (die vier Schritte stehen hinter „So geht's“), darunter „Mein Tag bisher“ zum Scrollen
  var sg=btn("mxln-sgb","ⓘ So geht's");sg.onclick=function(e){if(e&&e.stopPropagation)e.stopPropagation();sogehts()};nkz.appendChild(sg);k.classList.add("kmp");k.classList.remove("zu");ikp.onclick=null;
  var LK=el("div","mxln-lk"),BT=el("div","mxln-bt"),bth=el("div","mxln-bth"),zs0=H.zs||[];bth.appendChild(el("b","","🗓️ Mein Tag bisher"));bth.appendChild(el("small","",zs0.length?(zs0.length===1?"1 Eintrag":zs0.length+" Einträge"):"noch nichts"));BT.appendChild(bth);
  if(zs0.length)BT.appendChild(zsListe(zs0));else BT.appendChild(el("p","mxln-info","Sobald du heute etwas einträgst, steht es hier der Reihe nach."));LK.appendChild(k);LK.appendChild(BT);
  var TOP=el("div","mxln-top");TOP.appendChild(LK);
  var hz=el("div","mxln-h2"),li=el("div","mxln-h2l"),re=el("div","mxln-h2r"),g=el("div","mxln-kg"),un=el("div","mxln-un");UN=wide?un:null;
  var TM={};K.forEach(function(x){if(x.id==="glb")return;var schmal=x.id==="sport",t=btn("mxln-kc "+(schmal?"mxln-uk mxln-sp":"mxln-pk")+" bg-"+x.id+(x.ok?" ok":"")+(wide&&auf===x.id?" sel":""),"");t.style.setProperty("--c",x.c);t.setAttribute("data-k",x.id);if(!schmal)t.appendChild(el("span","mxln-pi"));t.appendChild(el("i","",x.ok?"✓":x.i));t.appendChild(el("b","",x.id==="satz"&&!schmal?"Tragender Satz":x.t));t.appendChild(el("small","",x.s));
   t.onclick=function(){if(DAY&&x.id!=="wohl"&&x.id!=="tb"&&x.id!=="frage"&&x.id!=="lb"){DAY=null;post({o:"h"},function(){zeichne()})}if(x.id==="essen"){essenBlatt();return}if(x.id==="zyklus"){zyklusBlatt();return}if(x.id==="sport"){sportBlatt();return}auf=x.id;zeichne()};if(x.warn)t.classList.add("mxln-warn");if(x.id==="zyklus"){var zw=el("div","mxln-zyw"),zi=btn("mxln-zyinf","ⓘ Zyklus-Infos");zi.style.setProperty("--c",x.c);zi.onclick=function(e){if(e&&e.stopPropagation)e.stopPropagation();zyklusInfo()};zw.appendChild(zi);zw.appendChild(t);TM[x.id]=zw}else TM[x.id]=t});
  var used={};[["Check-in",GCOL.wohl,["wohl","tb"]],["Frage & Lichtblick",GCOL.frage,["frage","lb"]],["Dein Körper",GCOL.essen,["essen","zyklus","sport"]],["Über deinen Tag",GCOL.daily,["daily","glb","satz"]]].concat([["Weiteres","#8a7a6a",Object.keys(TM)]]).forEach(function(gr){var ids=gr[2].filter(function(i){return TM[i]&&!used[i]});if(!ids.length)return;var fr=el("div","mxln-fr");fr.style.setProperty("--c",gr[1]);fr.style.setProperty("--fc",gr[1]);var h=el("div","mxln-grp",gr[0]);h.style.setProperty("--c",gr[1]);if(gr[0]==="Frage & Lichtblick"&&H.lbok){var gb=btn("mxln-glasb","");gb.innerHTML="<span>🫙</span> Mein Glas";gb.setAttribute("aria-label","Lichtblick aus meinem Glas wählen");gb.onclick=function(){if(DAY){DAY=null;post({o:"h"},function(){zeichne()})}auf="glb";zeichne()};h.appendChild(gb)}fr.appendChild(h);var gg=el("div","mxln-kg"),sg=null;ids.forEach(function(i){used[i]=1;if(i==="sport"){sg=el("div","mxln-kg mxln-kg1");sg.appendChild(TM[i]);return}gg.appendChild(TM[i])});if(gg.firstChild)fr.appendChild(gg);if(sg)fr.appendChild(sg);li.appendChild(fr)});if(C.su){var sa=el("a","mxln-sett","⚙️ Bereiche ein- und ausblenden ›");sa.href=C.su;li.appendChild(sa)}
  if(H.x&&!H.x.fertig){AC=UBC;li.appendChild(xKarte(H.x));AC=null}
  hz.appendChild(li);
  (function(){var fl=document.getElementById("mxln-fl");if(fl)fl.hidden=true})();
  if(wide){if(SHT){var s0=SHT;SHT=null;s0.stumm=1;s0.zu()}INS=false;inhalt(auf,re);K.forEach(function(x){if(x.id===auf&&re.firstChild)re.firstChild.style.setProperty("--c",x.c)});hz.appendChild(re)}
  else if(auf&&auf!=="essen"&&auf!=="zyklus"){var ti="";K.forEach(function(x){if(x.id===auf)ti=x.t});
   if(SHT&&SHT.id!==auf){var s1=SHT;SHT=null;s1.stumm=1;s1.zu()}
   if(!SHT){AC=GCOL[auf]||null;var S={id:auf,stumm:0};var B=blatt(ti,"",function(){if(S.stumm)return;SHT=null;auf=null;dyEdit=false;if(DAY){DAY=null;post({o:"h"},function(){zeichne()});return}zeichne()});S.bd=B.bd;S.zu=B.zu;B.bd.classList.add("mxln");B.bd.style.margin="0";B.fu.className="mxln-sf ein";var fe=btn("mxln-pr","Fertig");fe.onclick=function(){B.zu()};B.fu.appendChild(fe);SHT=S}
   var st=SHT.bd.scrollTop;SHT.bd.innerHTML="";INS=true;inhalt(auf,SHT.bd);INS=false;SHT.bd.scrollTop=st}
  TOP.appendChild(hz);P.appendChild(TOP);if(wide&&un.children.length)P.appendChild(un);UN=null;
  if(tbAlt){if(!TSH){AC=GCOL.tb;var T={stumm:0};var B3=blatt("Frühere Einträge","Dein Tagebuch zum Nachlesen",function(){TSH=null;tbAlt=false;L.sel=null;if(!T.stumm)zeichne()});T.bd=B3.bd;T.zu=B3.zu;B3.m.firstChild.classList.add("mxln-breit");B3.bd.classList.add("mxln");B3.bd.style.margin="0";B3.fu.className="mxln-sf ein";var f3=btn("mxln-pr","Fertig");f3.onclick=function(){B3.zu()};B3.fu.appendChild(f3);TSH=T}
   var s3=TSH.bd.scrollTop;TSH.bd.innerHTML="";AC=GCOL.tb;fruehere(TSH.bd);TSH.bd.scrollTop=s3}
  var UB=[["tep","🎨","Mein Farbteppich","Alle Bereiche, Tag für Tag"],["zahl","🔢","In Zahlen","Dein Logbuch auf einen Blick"],["gut","✅","Was mir guttut","Und was mich runterzieht"],["tbl","📓","Mein Tagebuch","Alle Einträge zum Nachlesen"],["koe","🫀","Mein Körper","Körpergefühl, was sich meldet"],["gef","💗","Meine Gefühle","Was ich am häufigsten fühle"],["glas","🌟","Lichtblick-Glas","Alles Gute gesammelt"],["exp","🧪","Mein Experiment",H.x&&!H.x.fertig?"Tag "+H.x.tag+" von "+H.x.tage:"Etwas ausprobieren"]].concat((H.bt||[]).some(function(b){return b.id==="zyklus"})?[["zyk","🌙","Mein Zyklus","Zyklustag, Phase, Stimmung"]]:[]),ug2=el("div","mxln-kg mxln-ubg");UB=UB.filter(function(a){return !/^(koe|gef|zyk|exp|glas)$/.test(a[0])&&!(a[0]==="tbl"&&(H.nz||[]).indexOf("tb")>=0)});if(window.mxfnHat&&window.mxfnAuf&&window.mxfnHat("essen"))UB.push(["ern","🥗","Meine Ernährung","Was dein Essen bewirkt"]);
  var ufr=el("div","mxln-fr"),uh=el("div","mxln-ubh","Im Überblick");ufr.style.setProperty("--c",UBC);ufr.style.setProperty("--fc",UBC);uh.style.setProperty("--c",UBC);ufr.appendChild(uh);UB.forEach(function(a){var t=btn("mxln-kc mxln-uk","");t.style.setProperty("--c",UBC);t.setAttribute("data-u",a[0]);t.appendChild(el("i","",a[1]));t.appendChild(el("b","",a[2]));t.appendChild(el("small","",a[3]));t.onclick=function(){if(a[0]==="ern"){window.mxfnAuf("essen");return}if(a[0]==="tbl"){tbAlt=true;zeichne();return}ub=a[0];zeichne()};ug2.appendChild(t)});ufr.appendChild(ug2);P.appendChild(ufr);
  if(ub){var ut="";UB.forEach(function(a){if(a[0]===ub)ut=a[2]});if(USH&&USH.id!==ub){var u1=USH;USH=null;u1.stumm=1;u1.zu()}
   if(!USH){AC=UBC;var U={id:ub,stumm:0};var B2=blatt(ut,"",function(){if(U.stumm)return;USH=null;ub=null;xNeu=false;zeichne()});U.bd=B2.bd;U.zu=B2.zu;if(ub==="zyk")B2.m.firstChild.classList.add("mxln-zyb");if(ub==="tep")B2.m.firstChild.classList.add("mxln-tpb");B2.bd.classList.add("mxln");B2.bd.style.margin="0";B2.fu.className="mxln-sf ein";var f2=btn("mxln-pr","Fertig");f2.onclick=function(){B2.zu()};B2.fu.appendChild(f2);USH=U}
   var s2=USH.bd.scrollTop;USH.bd.innerHTML="";AC=UBC;weg(ub,USH.bd);USH.bd.scrollTop=s2}};

 // Reiter „Tagebuch“
 var zListe=function(){if(!LB)return;LB.innerHTML="";if(!L.da){LB.appendChild(el("p","mxln-lade","Lädt …"));return}
  var kt=el("div","mxln-kt");kt.appendChild(el("span","",L.q||L.j||L.m||L.wo?"Gefunden":"Frühere Einträge"));kt.appendChild(el("small","",L.total===1?"1 Eintrag":L.total+" Einträge"));LB.appendChild(kt);
  if(!L.rows.length){LB.appendChild(el("p","mxln-info",L.q||L.j||L.m||L.wo?"Dazu gibt es keinen Eintrag.":"Hier erscheinen deine früheren Einträge."));return}
  var li=el("div","mxln-liste");L.rows.forEach(function(x){li.appendChild(tbZeile(x,0))});LB.appendChild(li);
  if(L.more){var mb=btn("mxln-gh mxln-mehr","Mehr laden");mb.style.cssText="margin-top:10px;width:100%";mb.onclick=function(){mb.disabled=true;lade(1)};LB.appendChild(mb)}};
 var lade=function(mehr){if(L.laedt)return;L.laedt=true;post({o:"tbl",q:L.q,j:L.j,m:L.m,wo:L.wo,off:mehr?L.rows.length:0},function(er,d){L.laedt=false;if(er){toast(er,1);return}L.rows=mehr?L.rows.concat(d.rows||[]):(d.rows||[]);if(d.jahre)L.jahre=d.jahre;L.total=d.total||0;L.more=!!d.more;L.da=true;if(LB)zListe()})};
 var zeitwahl=function(){var dz=el("div","mxln-dz"),sj=el("select","mxln-sel"),sm=el("select","mxln-sel"),sw=el("select","mxln-sel"),p2=function(n){return (n<10?"0":"")+n},ymd=function(d){return d.getFullYear()+"-"+p2(d.getMonth()+1)+"-"+p2(d.getDate())},
   mon=function(d){var x=new Date(d.getFullYear(),d.getMonth(),d.getDate());x.setDate(x.getDate()-((x.getDay()+6)%7));return x},
   kwn=function(d){var t=new Date(Date.UTC(d.getFullYear(),d.getMonth(),d.getDate())),n=t.getUTCDay()||7;t.setUTCDate(t.getUTCDate()+4-n);var y=new Date(Date.UTC(t.getUTCFullYear(),0,1));return Math.ceil(((t-y)/864e5+1)/7)},
   MN=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"],op=function(se,v,t){var o=el("option","",t);o.value=String(v);se.appendChild(o)};
  op(sj,0,"Jahr: alle");(L.jahre||[]).forEach(function(y){op(sj,y,String(y))});sj.value=String(L.j);op(sm,0,"Monat: alle");MN.forEach(function(n,i){op(sm,i+1,n)});sm.value=String(L.m);
  var wbau=function(){sw.innerHTML="";op(sw,"","Woche: alle");var st,en,a=[];if(L.m){var y=L.j||new Date().getFullYear();st=mon(new Date(y,L.m-1,1));en=new Date(y,L.m,0)}else{en=new Date();st=mon(en);st.setDate(st.getDate()-77)}
   for(var d=new Date(st);d<=en;d.setDate(d.getDate()+7)){var e=new Date(d);e.setDate(e.getDate()+6);a.push([ymd(d),"KW "+kwn(d)+" · "+p2(d.getDate())+"."+p2(d.getMonth()+1)+". bis "+p2(e.getDate())+"."+p2(e.getMonth()+1)+"."])}
   if(!L.m)a.reverse();a.forEach(function(x){op(sw,x[0],x[1])});sw.value=L.wo};
  wbau();sj.onchange=function(){L.j=parseInt(sj.value,10)||0;L.wo="";wbau();lade(0)};sm.onchange=function(){L.m=parseInt(sm.value,10)||0;L.wo="";wbau();lade(0)};sw.onchange=function(){L.wo=sw.value;lade(0)};
  dz.appendChild(sj);dz.appendChild(sm);dz.appendChild(sw);return dz};
 var tagebuch=function(wo){RD=null;var k=kk("📓 Tagebuch",""),ta=el("textarea","mxln-ta gr"),ok=btn("mxln-pr","Speichern");ta.maxLength=20000;ta.placeholder="Liebes Tagebuch …";ta.value=ENT.tb;ta.addEventListener("input",function(){ENT.tb=ta.value});ok.style.cssText="margin-top:10px;width:100%";
  k.appendChild(dayBar());k.appendChild(el("p","mxln-info",H.tag===H.heute?"Schreib frei auf, was heute da ist. Ein Gedanke genügt.":"Schreib auf, was an diesem Tag da war."));
  ok.onclick=function(){var t=ta.value.trim();if(!t){ta.focus();return}ok.disabled=true;sav({o:"tb",tx:t},function(f){ok.disabled=false;if(f)return;ENT.tb="";toast("✓ Im Tagebuch");zeichne()})};k.appendChild(ta);k.appendChild(ok);wo.appendChild(k);
  var tb=(H.tb||[]).filter(function(x){return !x.q});if(tb.length){var hk=karte(H.tag===H.heute?"Heute geschrieben":"An diesem Tag geschrieben",tb.length===1?"1 Eintrag":tb.length+" Einträge"),li=el("div","mxln-liste");tb.forEach(function(x){li.appendChild(tbZeile(x,1))});hk.appendChild(li);wo.appendChild(hk)}
  var fb=btn("mxln-gh","📚 Frühere Einträge lesen ›");fb.style.cssText="width:100%;margin:0 0 12px";fb.onclick=function(){tbAlt=true;zeichne()};wo.appendChild(fb)};
 var fruehere=function(wo){var su=el("div","mxln-such"),si=el("input","mxln-in"),zi=wo;si.type="search";si.maxLength=80;si.placeholder="Im Tagebuch suchen";si.value=L.q;si.setAttribute("aria-label","Im Tagebuch suchen");si.addEventListener("input",function(){clearTimeout(qt);qt=setTimeout(function(){L.q=si.value.trim();lade(0)},380)});su.appendChild(si);
  if(breit()){var W2=el("div","mxln-tbw"),Lk=el("div","mxln-tbl"),R=el("div","mxln-tbr");RD=el("div","");R.appendChild(RD);W2.appendChild(R);W2.appendChild(Lk);wo.appendChild(W2);zi=Lk;if(L.sel)zeigeEintrag(L.sel);else{var hk2=karte("Eintrag lesen","");hk2.appendChild(el("p","mxln-info","Tippe links einen Eintrag an. Er öffnet sich hier zum Lesen und Bearbeiten."));RD.appendChild(hk2)}}
  zi.appendChild(su);zi.appendChild(zeitwahl());LB=fc(el("div","mxln-karte"));zi.appendChild(LB);zListe();if(!L.da)lade(0)};

 // Reiter „Mein Weg“
 var glasSvg=function(n){var NS="http://www.w3.org/2000/svg",s=document.createElementNS(NS,"svg"),mk=function(t,a){var e=document.createElementNS(NS,t);for(var q in a){if(a.hasOwnProperty(q))e.setAttribute(q,a[q])}return e},i,z=Math.min(n,24);
  s.setAttribute("viewBox","0 0 92 112");s.setAttribute("role","img");s.setAttribute("aria-label",n+" Lichtblicke im Glas");s.appendChild(mk("rect",{x:20,y:4,width:52,height:10,rx:4,fill:"#c9a13b"}));s.appendChild(mk("path",{d:"M18 18h56v70a18 18 0 0 1-18 18H36a18 18 0 0 1-18-18z",fill:"#fdf8e6",stroke:"#e0b040","stroke-width":3}));
  for(i=0;i<z;i++){var sp=i%4,ze=Math.floor(i/4);s.appendChild(mk("circle",{cx:28+sp*12+(ze%2?3:0),cy:96-ze*12,r:5,fill:i%3===0?"#e0b040":(i%3===1?"#f3d27a":"#c9a13b")}))}return s};
 var xBau=function(k){var x=WEG.x;
  if(x&&!xNeu){k.appendChild(el("p","mxln-fq",x.t));var ps=el("p","mxln-info",(x.fertig?"Abgeschlossen":"Tag "+x.tag+" von "+x.tage)+" · "+x.n+(x.n===1?" Mal":" Mal")+" gemacht · du beobachtest: "+x.wasl);k.appendChild(ps);
   var fb=el("span","mxln-fb"),u=el("u","");u.style.width=Math.round(100*Math.min(x.tag,x.tage)/x.tage)+"%";fb.appendChild(u);k.appendChild(fb);
   var eg=el("div","mxln-erg");[[x.vor,"davor"],[null,""],[x.in,"im Experiment"]].forEach(function(a,i){if(i===1){eg.appendChild(el("em","","→"));return}var d=el("div","");d.appendChild(el("b","",zahl(a[0])));d.appendChild(el("small","",x.wasl+" "+a[1]));eg.appendChild(d)});k.appendChild(eg);
   if(x.vor==null||x.in==null)k.appendChild(el("p","mxln-lb","Die Zahlen füllen sich mit deinen Check-ins."));
   var kn=el("div","mxln-g2"),a1=btn("mxln-gh",x.fertig?"Verwerfen":"Abbrechen"),a2=btn(x.fertig?"mxln-pr":"mxln-xt"+(x.heute?" on":""),x.fertig?"Abschließen":(x.heute?"✓ Heute gemacht":"Heute gemacht"));kn.style.marginTop="12px";
   a1.onclick=function(){if(a1.getAttribute("data-s")!=="1"){a1.setAttribute("data-s","1");a1.textContent="Wirklich?";return}sav({o:"xweg"},function(f){if(!f)zeichne()},1)};
   a2.onclick=function(){a2.disabled=true;sav({o:x.fertig?"xende":"xtick"},function(f){a2.disabled=false;if(!f)zeichne()},!x.fertig)};kn.appendChild(a1);kn.appendChild(a2);k.appendChild(kn)}
  else if(!xNeu){k.appendChild(el("p","mxln-info","Probier eine Sache ein paar Tage aus und sieh, was sie mit dir macht."));var nb=btn("mxln-pr","Experiment starten");nb.style.width="100%";nb.onclick=function(){xNeu=true;zeichne()};k.appendChild(nb)}
  else{var st={t:"",was:"st",tage:7},inp=el("input","mxln-in"),ic=el("div","mxln-ch");k.appendChild(el("p","mxln-lb","Was probierst du aus?"));
   (C.ideen||[]).forEach(function(q){var c=btn("mxln-chip",q);c.onclick=function(){st.t=q;inp.value=q;alle(ic,"button",function(y){y.classList.toggle("on",y===c)})};ic.appendChild(c)});k.appendChild(ic);inp.type="text";inp.maxLength=80;inp.placeholder="Oder dein eigenes";inp.style.marginTop="8px";inp.addEventListener("input",function(){st.t=inp.value;alle(ic,"button",function(y){y.classList.remove("on")})});k.appendChild(inp);
   k.appendChild(el("p","mxln-lb","Wie lange?"));var tg=el("div","mxln-g3");[7,14,21].forEach(function(n){var o=btn("mxln-opt"+(n===7?" on":""),n+" Tage");o.onclick=function(){st.tage=n;alle(tg,"button",function(y){y.classList.toggle("on",y===o)})};tg.appendChild(o)});k.appendChild(tg);
   k.appendChild(el("p","mxln-lb","Was beobachtest du?"));var wg=el("div","mxln-g3");(C.was||[]).forEach(function(a,i){var o=btn("mxln-opt"+(i===0?" on":""),a[1]);o.onclick=function(){st.was=a[0];alle(wg,"button",function(y){y.classList.toggle("on",y===o)})};wg.appendChild(o)});k.appendChild(wg);
   var kn2=el("div","mxln-g2"),ab=btn("mxln-gh","Abbrechen"),go=btn("mxln-pr","Starten");kn2.style.marginTop="12px";ab.onclick=function(){xNeu=false;zeichne()};
   go.onclick=function(){var t=(st.t||"").trim();if(!t){toast("Bitte tippe an oder schreib auf, was du ausprobierst.",1);return}go.disabled=true;sav({o:"xneu",t:t,was:st.was,tage:st.tage},function(f){go.disabled=false;if(f)return;xNeu=false;zeichne()})};kn2.appendChild(ab);kn2.appendChild(go);k.appendChild(kn2)}
  if(!xNeu&&(WEG.xalt||[]).length){k.appendChild(el("p","mxln-lb","Frühere Experimente"));WEG.xalt.forEach(function(a){var z=el("p","mxln-pz");z.appendChild(el("small","",a.tage+" Tage · "+a.n+" Mal gemacht"));z.appendChild(document.createTextNode(a.t+" · "+a.wasl+" "+zahl(a.vor)+" → "+zahl(a.in)));k.appendChild(z)})}};
 var dailyKarte=function(wo){var D=H.dy||{},au=D.auto||[],li=D.liste||[];var ok=0,ges=au.length+li.length;au.concat(li).forEach(function(a){if(a.ok)ok++});
  var k=kk("✅ Daily",ok+" von "+ges),keep=WEG;k.appendChild(el("p","mxln-info","Deine tägliche Praxis: was du jeden Tag für dich tun möchtest. Mit +1 zählst du hoch. Intention und tragender Satz zählen von selbst, wenn du sie einträgst."));
  var dz=function(nm,v){sav({o:"dsave",nm:nm,v:v},function(f){WEG=keep;if(!f)zeichne()},1)};
  var zp=function(sl,akt,cb){var f=new FormData();f.append("action",akt);f.append("mxz_fe","1");f.append("z",sl);f.append("art","a");f.append("ajax","1");f.append("_wpnonce",C.zn);fetch(C.zp,{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){cb(j&&j.success&&!(j.data&&j.data.dbg))}).catch(function(){cb(false)})};
  au.forEach(function(a){var r=el("div","mxln-dy"+(a.ok?" ok":"")),zl=!a.m&&/^(reality|bewusst|dankbarkeit|eigen)$/.test(a.sl||"");r.appendChild(el("span","",a.i+" "+a.t));r.appendChild(el("em","",a.n+(a.g>0?" von "+a.g:"")+(a.m?" Min.":"")+(a.ok?" ✓":"")));
   if(zl){var mi=btn("mxln-dnb","−"),pl=btn("mxln-pr","+1");mi.setAttribute("aria-label","Eins weniger");mi.disabled=a.n<1;
    var los=function(akt,d){mi.disabled=pl.disabled=true;zp(a.sl,akt,function(ok){if(!ok){toast("Kurz warten und noch einmal tippen.",1);mi.disabled=a.n<1;pl.disabled=false;return}a.n=Math.max(0,a.n+d);a.ok=a.g>0?(a.n>=a.g?1:0):(a.n>0?1:0);try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:a.sl,n:a.n}}))}catch(zx){}WEG=keep;zeichne()})};
    mi.onclick=function(){los("mxz_zurueck",-1)};pl.onclick=function(){los("mxz_plus",1)};r.appendChild(mi);r.appendChild(pl)}
   if(!dyEdit&&(a.sl==="x_int"||a.sl==="x_satz")){var pz=btn("mxln-pr","+1");pz.onclick=function(){pz.disabled=true;sav({o:a.sl==="x_int"?"intplus":"satzplus"},function(f){pz.disabled=false;WEG=keep;if(!f)zeichne()},1)};r.appendChild(pz)}
   if(dyEdit){var xa=btn("mxln-dx","✕");xa.setAttribute("aria-label","Ausblenden");xa.onclick=function(){sav({o:"dauto",nm:a.sl,v:1},function(f){if(!f)zeichne()},1)};r.appendChild(xa)}
   k.appendChild(r)});
  var mal=function(v){var se=el("select","mxln-sel");[1,2,3,4,5,6,8,10].forEach(function(n){var o=el("option","",n===1?"1× am Tag":n+"× am Tag");o.value=String(n);se.appendChild(o)});se.value=String(v>=2?v:1);se.setAttribute("aria-label","Wie oft am Tag");return se};
  li.forEach(function(a){var r=el("div","mxln-dy"+(a.ok?" ok":""));
   if(dyEdit){var se=mal(a.g);r.className="mxln-dy bearb";r.appendChild(el("span","",a.t));se.onchange=function(){sav({o:"dziel",nm:a.t,g:se.value},function(f){if(!f)zeichne()},1)};r.appendChild(se)}
   else if(a.g>=2){var mi=btn("mxln-dnb","−"),pl=btn("mxln-pr","+1");mi.setAttribute("aria-label","Eins weniger");mi.disabled=a.c<1;mi.onclick=function(){dz(a.t,a.c-1)};pl.onclick=function(){dz(a.t,a.c+1)};r.appendChild(el("span","",a.t));r.appendChild(el("em","",a.c+" von "+a.g+(a.ok?" ✓":"")));r.appendChild(mi);r.appendChild(pl)}
   else{var b=btn("mxln-opt"+(a.ok?" on":""),(a.ok?"✓ ":"")+a.t);b.style.cssText="width:100%;text-align:left";b.onclick=function(){dz(a.t,a.ok?0:1)};r.appendChild(b);r.className="mxln-dy ein"}
   if(dyEdit){var x=btn("mxln-dx","✕");x.setAttribute("aria-label","Entfernen");x.onclick=function(){if(confirm("„"+a.t+"“ entfernen?"))sav({o:"ddel",nm:a.t},function(f){if(!f)zeichne()},1)};r.appendChild(x)}
   k.appendChild(r)});
  var ad=el("div","mxln-dy ein"),ai=el("input","mxln-in");ai.type="text";ai.maxLength=200;ai.placeholder="Neu, z. B. Dehnen";ai.setAttribute("aria-label","Neuer Eintrag");ai.style.cssText="flex:1;min-width:0";var ab=btn("mxln-pr","+ Hinzufügen"),am=mal(1);ad.className="mxln-dy ein neu";
  ab.onclick=function(){var v=ai.value.trim();if(!v){ai.focus();return}sav({o:"dadd",nm:v,g:am.value},function(f){if(!f)zeichne()},1)};ad.appendChild(ai);ad.appendChild(am);ad.appendChild(ab);if(dyEdit||!li.length){if(dyEdit)k.appendChild(el("p","mxln-lb","Neu hinzufügen: Name und wie oft am Tag"));k.appendChild(ad)};if(dyEdit){var VS=["Dehnen","Spazieren","Yoga","Sport","Lesen","Journaling","Wasser trinken","Frische Luft","Früh schlafen gehen"],wa=el("div","mxln-dy ein neu"),ws=el("select","mxln-sel"),wb=btn("mxln-pr","+ Wählen"),o0=el("option","","Aus der Liste wählen …");o0.value="";ws.appendChild(o0);ws.setAttribute("aria-label","Aus der Liste wählen");
    (D.aus||[]).forEach(function(q){var o=el("option","",q.i+" "+q.t+" (wieder einblenden)");o.value="a:"+q.sl;ws.appendChild(o)});
    var vorh=li.map(function(q){return q.t.toLowerCase()});VS.forEach(function(q){if(vorh.indexOf(q.toLowerCase())<0){var o=el("option","",q);o.value="n:"+q;ws.appendChild(o)}});
    wb.onclick=function(){var v=ws.value;if(!v){ws.focus();return}sav(v.slice(0,2)==="a:"?{o:"dauto",nm:v.slice(2),v:0}:{o:"dadd",nm:v.slice(2),g:1},function(f){if(!f)zeichne()},1)};
    k.appendChild(el("p","mxln-lb","Oder aus der Liste wählen"));ws.style.cssText="flex:1;min-width:0";wa.appendChild(ws);wa.appendChild(wb);k.appendChild(wa)}
  var an=btn("mxln-gh",dyEdit?"Anpassen beenden":"⚙️ Anpassen");an.style.cssText="margin-top:8px;width:100%";an.onclick=function(){dyEdit=!dyEdit;zeichne()};k.appendChild(an);wo.appendChild(k)};
 var zyTabKarte=function(){var c=el("div","mxln-karte"),h=el("div","mxln-kt"),t=el("div","mxln-zyi");h.appendChild(el("span","","📋 Meine Monate im Zyklus"));c.appendChild(h);c.appendChild(t);fc(c);
  var mk=function(tit,fn){var d=document.createElement("details"),sm=document.createElement("summary"),inn=el("div","mxln-zyin"),ok=false;d.className="mxln-zyd";sm.textContent=tit;d.appendChild(sm);d.appendChild(inn);t.appendChild(d);d.addEventListener("toggle",function(){if(d.open&&!ok){ok=true;fn(inn)}});return d};
  var DAT=null,lade=function(st,cb){post({o:"zytab",c:st||""},function(er,d){if(er||!d||!(d.cycles||[]).length){cb(null);return}DAT=d;cb(d)})};
  var tab=function(inn,st){inn.innerHTML="";inn.appendChild(el("p","mxln-info","Lädt …"));lade(st,function(d){inn.innerHTML="";if(!d){inn.appendChild(el("p","mxln-info","Noch keine Zyklen eingetragen."));return}
    var sl=document.createElement("select");sl.className="mxln-zq-i";sl.setAttribute("aria-label","Monat wählen");d.cycles.forEach(function(z){var o=document.createElement("option");o.value=z.a;o.textContent=z.l+(z.len?" · "+z.len+" Tage":"");if(z.a===d.sel)o.selected=true;sl.appendChild(o)});sl.onchange=function(){tab(inn,sl.value)};inn.appendChild(sl);
    inn.appendChild(el("p","mxln-info","Zykluslänge: "+d.len+" Tage. Stimmung, Stärke und Hauptaspekt aus deinen Einträgen, dazu der Gegenpol: die Stärke hinter dem Aspekt."+(d.g1?" In den Gegenpol gewechselt: ab Zyklustag "+d.g1+", "+d.gn+" Mal.":"")));
    var w=el("div","mxln-zq-w"),tb=document.createElement("table");tb.className="mxln-zq-tab";var hd=document.createElement("thead");hd.innerHTML="<tr><th>Tag</th><th>Phase</th><th>Stimmung</th><th>Stärke</th><th>Hauptaspekt</th><th>Gegenpol</th><th>Gewechselt?</th></tr>";tb.appendChild(hd);var bd=document.createElement("tbody");
    d.rows.forEach(function(r){var tr=document.createElement("tr");if(r.dat===(H.tag||""))tr.className="heute";[r.d+"",(r.l||"")+(r.p?" · "+r.p:""),r.ok?"✔ passt":(r.m||"–"),r.st||"–",r.oa||(r.m?"noch nicht zugeordnet":"–"),(r.oa&&d.gp&&d.gp[r.oa])||"–",r.gp===1?"✔ Ja"+(r.gv?" (an Tag "+(r.d+r.gv)+")":""):(r.gp===2?"Noch nicht":"–")].forEach(function(x,i){var td=document.createElement("td");td.textContent=x;if(i===4&&r.oa&&d.pal[r.oa]){td.style.borderLeft="6px solid "+d.pal[r.oa]}tr.appendChild(td)});bd.appendChild(tr)});
    tb.appendChild(bd);w.appendChild(tb);inn.appendChild(w)})};
  mk("Tabelle: jeder Tag mit Stimmung, Stärke und Aspekt",function(inn){tab(inn,"")});
  mk("Monate im Vergleich",function(inn){inn.appendChild(el("p","mxln-info","Lädt …"));lade("",function(d){inn.innerHTML="";if(!d||!d.vg||!d.vg.length){inn.appendChild(el("p","mxln-info","Noch keine Zyklen eingetragen."));return}
    inn.appendChild(el("p","mxln-info","Jede Zeile ist ein Zyklus, jedes Kästchen ein Zyklustag. Die Farbe zeigt den Hauptaspekt, je kräftiger, desto stärker. Senkrechte Streifen zeigen, was sich Monat für Monat an denselben Tagen wiederholt."));
    var mx=0;d.vg.forEach(function(z){mx=Math.max(mx,z.len||0,Object.keys(z.c).reduce(function(a,k){return Math.max(a,+k)},0))});mx=Math.max(mx,28);
    var g=el("div","mxln-zq-vg");d.vg.forEach(function(z){g.appendChild(el("div","mxln-zq-vl",z.l));var row=el("div","mxln-zq-vr");row.style.gridTemplateColumns="repeat("+mx+",1fr)";for(var i=1;i<=mx;i++){var q=z.c[i],b=el("i","");if(q&&q.m&&q.a&&d.pal[q.a]){b.style.background=d.pal[q.a];b.style.opacity=[.35,.55,.8,1][q.s||1];b.title="Tag "+i+": "+q.m+" · "+q.a}else if(q&&q.o){b.className="ok";b.title="Tag "+i+": passt"}else if(q&&q.m){b.className="un";b.title="Tag "+i+": "+q.m}else if(i>(z.len||mx)){b.className="x"}row.appendChild(b)}g.appendChild(row)});inn.appendChild(g);
    var lg=el("div","mxln-zq-lg"),used={};d.vg.forEach(function(z){Object.keys(z.c).forEach(function(k){var q=z.c[k];if(q.a)used[q.a]=1})});Object.keys(used).forEach(function(a){var sp=el("span","","");var i=el("i","");i.style.background=d.pal[a];sp.appendChild(i);sp.appendChild(document.createTextNode(" "+a));lg.appendChild(sp)});if(Object.keys(used).length)inn.appendChild(lg);
    if((d.ins||[]).length){var ul=el("ul","mxln-zyl");d.ins.forEach(function(x){ul.appendChild(el("li","",x))});inn.appendChild(ul)}else inn.appendChild(el("p","mxln-info","Der Vergleich erscheint, sobald du an einigen Tagen eine Stimmung eingetragen hast."));
    inn.appendChild(el("p","mxln-info","Ein Muster zeigt sich erst nach zwei bis drei Zyklen."))})});
  mk("Gegenpol: ab welchem Tag geschafft",function(inn){inn.appendChild(el("p","mxln-info","Lädt …"));lade("",function(d){inn.innerHTML="";if(!d||!d.vg||!d.vg.length){inn.appendChild(el("p","mxln-info","Noch keine Zyklen eingetragen."));return}
    inn.appendChild(el("p","mxln-info","Je Zyklus: ab welchem Zyklustag du in den Gegenpol gewechselt bist, wie oft und nach wie vielen Tagen ein Aspekt im Schnitt gekippt ist. Du trägst es oben bei „Zyklus“ am jeweiligen Tag ein, sobald ein Hauptaspekt erscheint."));
    var w=el("div","mxln-zq-w"),tb=document.createElement("table");tb.className="mxln-zq-tab";tb.innerHTML="<thead><tr><th>Zyklus</th><th>Tage mit Aspekt</th><th>Gewechselt ab</th><th>Wie oft</th><th>Im Schnitt nach</th></tr></thead>";var bd=document.createElement("tbody");
    d.vg.forEach(function(z){var tr=document.createElement("tr");[z.l,String(z.ga||0),z.g1?"Zyklustag "+z.g1:(z.ga?"Noch nicht":"–"),z.gn?String(z.gn)+" Mal":"–",z.gn?(z.gd?String(z.gd).replace(".",",")+(z.gd===1?" Tag":" Tagen"):"am selben Tag"):"–"].forEach(function(x){var td=document.createElement("td");td.textContent=x;tr.appendChild(td)});bd.appendChild(tr)});tb.appendChild(bd);w.appendChild(tb);inn.appendChild(w)})});
  return c};
 var weg=function(id,wo){if(id==="zyk"){var zi=(H.zy&&H.zy.inf)||[];if(!zi.length){wo.appendChild(el("p","mxln-je","Trag den ersten Tag deiner Periode ein, dann erscheinen hier deine Auswertungen."));return}var ueb=function(a){return String(a[0]).indexOf("Wo bist du")>-1||String(a[0]).indexOf("Hintergrund")>-1},kart=function(a){var c=el("div","mxln-karte"),h=el("div","mxln-kt"),t=el("div","mxln-zyi");t.innerHTML=a[1];if(String(a[0]).indexOf("Hintergrund")>-1){var d=document.createElement("details"),sm=document.createElement("summary");d.className="mxln-zyd";d.style.borderTop="0";sm.textContent=a[0];d.appendChild(sm);d.appendChild(t);c.appendChild(d);return c}h.appendChild(el("span","",a[0]));c.appendChild(h);c.appendChild(t);return c};zi.filter(ueb).forEach(function(a){wo.appendChild(kart(a))});wo.appendChild(zyTabKarte());return}
 if(!WEG){wo.appendChild(el("p","mxln-lade","Lädt …"));post({o:"weg"},function(er,d){if(!ub)return;if(er||!d||!d.weg){wo.innerHTML="";wo.appendChild(el("p","mxln-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;zeichne()});return}
  var nk=function(k){k.classList.add("mxln-nackt");wo.appendChild(k)};
  // Farbteppich nach Monaten (seit 1.539.0): oben ein Monat mit allen Bereichen untereinander (Tag für Tag vergleichbar), darunter je Bereich die letzten Monate
  var tk=karte("Mein Farbteppich","Dieser Monat"),MON=WEG.mon||[],TF=["#fff","#1f3a70","#6b8ec2","#d9d3c6","#cf6b70","#a3222f"],ZF=["transparent","#14112b","#d9a520"];if(tepM>=MON.length)tepM=0;
  var M=MON[tepM],BER=[["st","Stimmung"],["en","Energie"],["ko","Körper"],["sl","Schlaf"],["be","Beziehung"]];if(M&&M.zy){BER.push(["lu","Lust"]);if(M["in"])BER.push(["in","Intim"])}
  var farbL=function(){var w=el("div","mxln-fblg");w.appendChild(el("b","","So lesen: die Farbe zeigt, wie es dir ging"));var r=el("div","mxln-fbzl");[[1,"sehr schlecht","dunkelblau"],[2,"schlecht","hellblau"],[3,"mittel","beige"],[4,"gut","hellrot"],[5,"sehr gut","dunkelrot"],[0,"nichts eingetragen","weiß"]].forEach(function(a){var c=el("span","");var i=el("i","");i.style.background=a[0]?TF[a[0]]:"#fff";if(!a[0])i.style.boxShadow="inset 0 0 0 1px #d6d1e6";c.appendChild(i);var t=el("span","");t.appendChild(el("b","",a[1]));t.appendChild(el("small","",a[2]));c.appendChild(t);r.appendChild(c)});w.appendChild(r);return w},zyL=function(){var lz=el("div","mxln-zl");[["zp","🩸 Periode"],["ze","🌸 Eisprung"]].forEach(function(a){var sp=el("span","");sp.appendChild(el("i","mxln-zb "+a[0]));sp.appendChild(document.createTextNode(a[1]));lz.appendChild(sp)});lz.appendChild(el("small","","Markierung im Tageskästchen"));return lz};
  var streifen=function(w,m,sel,zy,za){var r=el("div","mxln-ms");for(var q=0;q<31;q++){var c=el("i","");if(q>=m.t)c.className="zu";else if(m.h&&q+1>m.h)c.className="zk";else if(zy===2){if(w[q]){c.style.background="#8e5bd0";c.title="Intim"}else c.className="zk"}else if(zy){if(w[q])c.style.background=ZF[w[q]];else c.className="zk"}else if(!w[q])c.className="le";else c.style.background=TF[w[q]]||TF[0];if(za&&q<m.t&&!(m.h&&q+1>m.h)&&za[q]){c.classList.add(za[q]===1?"zp":"ze");c.title=za[q]===1?"Periode":"Eisprung"}if(m.h===q+1)c.classList.add("h");if(sel===q+1)c.classList.add("s");r.appendChild(c)}return r};
  tk.appendChild(el("p","mxln-info","Ein Kästchen ist ein Tag, jede Zeile ein Bereich. So siehst du auf einen Blick, was zusammenhängt."));
  if(M&&MON.length>1){var vg=el("div","mxln-tpr"),vp=el("div","");
   [["","Überblick"]].concat(BER).forEach(function(a){var on=(TEPO.s||"")===a[0],t=btn("mxln-tpt"+(on?" on":""),a[1]);t.onclick=function(){TEPO.s=a[0];zeichne()};vg.appendChild(t)});
   tk.appendChild(vg);
   if(TEPO.s){var vb=BER.filter(function(a){return a[0]===TEPO.s})[0];if(vb){var g=el("div","mxln-mg");vp.appendChild(el("p","mxln-info",vb[1]+" in den letzten Monaten. Tippst du einen Monat an, steht er im Überblick mit allen Bereichen."));
    MON.forEach(function(m,ix){var lb=btn("mxln-mb"+(ix===tepM?" on":""),m.kn);lb.setAttribute("aria-label",m.n+" im Überblick zeigen");lb.onclick=function(){tepM=ix;tepT=0;TEPO.s="";zeichne()};g.appendChild(lb);g.appendChild(streifen(m[vb[0]]||[],m,0,vb[0]==="in"?2:false,m.zy))});if(vb[0]==="in"){var ia=el("p","mxln-info","Anzahl pro Monat: "+MON.map(function(m){return m.kn+" "+(m["in"]||[]).reduce(function(x,y){return x+y},0)+"×"}).join(" · "));vp.appendChild(ia)}vp.appendChild(farbL());if(MON.some(function(m){return m.zy}))vp.appendChild(zyL());vp.appendChild(g);tk.appendChild(vp)}}}
  if(M&&!TEPO.s){var mn=el("div","mxln-mn"),mz=btn("mxln-dnb","‹"),mv=btn("mxln-dnb","›");mz.setAttribute("aria-label","Monat davor");mv.setAttribute("aria-label","Monat danach");
   if(tepM>=MON.length-1){mz.disabled=true;mz.className+=" zu"}else mz.onclick=function(){tepM++;tepT=0;zeichne()};if(tepM<=0){mv.disabled=true;mv.className+=" zu"}else mv.onclick=function(){tepM--;tepT=0;zeichne()};
   mn.appendChild(mz);mn.appendChild(el("b","",M.n));mn.appendChild(mv);tk.appendChild(mn);
   tk.appendChild(farbL());if(M.zy)tk.appendChild(zyL());var gt=el("div","mxln-mg o"),zl=el("div","mxln-ms mxln-mz");for(var zi=0;zi<31;zi++)zl.appendChild(el("i","",zi<M.t&&(zi===0||(zi+1)%5===0)?String(zi+1):""));gt.appendChild(el("span","mxln-ml",""));gt.appendChild(zl);
   BER.forEach(function(a){gt.appendChild(el("span","mxln-ml",a[1]));gt.appendChild(streifen(M[a[0]]||[],M,tepT,a[0]==="in"?2:false,M.zy))});
   gt.onclick=function(e){var sx=e.target.closest?e.target.closest(".mxln-ms"):null;if(!sx)return;var r=sx.getBoundingClientRect(),n=Math.floor((e.clientX-r.left)/r.width*31)+1;if(n<1||n>M.t||(M.h&&n>M.h))return;tepT=n;zeichne()};tk.appendChild(gt);
   
   
   var md=el("div","mxln-md"),ms=el("span","");if(tepT&&tepT<=M.t){var zt0=M.zt?(M.zt[tepT-1]||0):0;ms.appendChild(el("b","",tepT+". "+M.n+(zt0?" (Zyklustag "+zt0+(M.zy&&M.zy[tepT-1]?", "+(M.zy[tepT-1]===1?"Periode":"Eisprung"):"")+")":"")+": "));ms.appendChild(document.createTextNode(BER.filter(function(a){return a[0]!=="zy"}).map(function(a){var v=(M[a[0]]||[])[tepT-1]||0;if(a[0]==="in")return v?"Intim 💜":"";return a[1]+" "+(v?v+" von 5":"–")}).filter(Boolean).join(" · ")));md.appendChild(ms);var mo=btn("mxln-gh","Tag öffnen"),dk=M.k+"-"+("0"+tepT).slice(-2);mo.onclick=function(){tagBlatt(dk)};md.appendChild(mo)}
   else{ms.textContent="Tippe einen Tag an, dann stehen hier seine Werte.";md.appendChild(ms)}tk.appendChild(md);
}
  else if(!M)tk.appendChild(el("p","mxln-info","Sobald du Stimmung, Energie, Körper oder Schlaf einträgst, füllt sich dein Farbteppich."));
  if(id==="tep")nk(tk);
  var z=WEG.z||{},zk=karte("In Zahlen",""),zg=el("div","mxln-zk rz");zk.appendChild(el("p","mxln-info","Dein Logbuch auf einen Blick."));[[z.tage||0,"Tage eingetragen"],[z.serie||0,"Tage in Folge"],[z.tb||0,"Tagebuch-Einträge"],[zahl(z.st7),"Stimmung, 7 Tage"],[zahl(z.en7),"Energie, 7 Tage"],[z.lb||0,"Lichtblicke"]].concat(MON[0]&&MON[0]["in"]?(function(){var ic=function(m){return m&&m["in"]?m["in"].reduce(function(x,y){return x+y},0):0};return[[ic(MON[0]),"Intim, "+MON[0].kn],[ic(MON[1]),"Intim, Vormonat"],[ic(MON[0])+ic(MON[1])+ic(MON[2]),"Intim, 3 Monate"]]})():[]).forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));zg.appendChild(d)});zk.appendChild(zg);if(id==="zahl")nk(zk);
  if((WEG.zeiten||[]).length){var uk=karte("Meine Tageszeiten","Stimmung · Energie"),ug=el("div","mxln-zk rz zt");uk.appendChild(el("p","mxln-info","Wann am Tag es dir im Schnitt am besten geht."));WEG.zeiten.forEach(function(a){var d=el("div","");d.appendChild(el("b","",zahl(a[1])+" · "+zahl(a[2])));d.appendChild(el("small","",a[0]));ug.appendChild(d)});uk.appendChild(ug);if(id==="zahl")wo.appendChild(uk)}
  var gl=WEG.glas||{n:0,l:[]},gk=karte("🌟 Mein Lichtblick-Glas",""),gw=el("div","mxln-glas"),gm=el("span","");gk.appendChild(el("p","mxln-info","Alles Gute, das du gesammelt hast. Zieh einen, wenn du ihn brauchst."));gw.appendChild(glasSvg(gl.n));gm.appendChild(el("b","",String(gl.n)));gm.appendChild(el("small","",gl.n===1?"Lichtblick gesammelt":"Lichtblicke gesammelt"));
  if(gl.l.length){var zb=btn("mxln-pr","Einen ziehen");zb.style.marginTop="10px";zb.onclick=function(){var i=Math.floor(Math.random()*gl.l.length);if(gl.l.length>1&&zug&&gl.l[i]===zug)i=(i+1)%gl.l.length;zug=gl.l[i];zeichne()};gm.appendChild(zb)}else gm.appendChild(el("small","","Leg über die Kachel Lichtblick deinen ersten hinein."));
  gw.appendChild(gm);gk.appendChild(gw);if(zug){var zu=el("div","mxln-zug"),dt=zug.d.split("-");zu.appendChild(el("small","",parseInt(dt[2],10)+"."+parseInt(dt[1],10)+"."+dt[0]));zu.appendChild(el("p","",zug.t));gk.appendChild(zu)}if(id==="glas")nk(gk);
  var pf=function(a,b){return a>b?" ▲":(a<b?" ▼":"")},lz=function(l,leer){var w=el("div","mxln-ubl");if(!l.length){w.appendChild(el("p","mxln-info",leer));return w}var mx=1;l.forEach(function(x){mx=Math.max(mx,x[1],x[2])});l.forEach(function(x){var d=el("div",""),bi=el("i",""),bu=el("u","");d.appendChild(el("span","",x[0]));bu.style.width=Math.round(100*x[1]/mx)+"%";bi.appendChild(bu);d.appendChild(bi);d.appendChild(el("b","",x[1]+(x[1]===1?" Tag":" Tage")+pf(x[1],x[2])));w.appendChild(d)});return w};
  var GS=WEG.gs||[[],[]],gsk=karte("✅ Was mir guttut",""),gsz=function(l,leer,cl){var w=el("div","mxln-gsl "+cl);if(!l||!l.length){w.appendChild(el("p","mxln-info",leer));return w}l.forEach(function(x){var d=el("div","");d.appendChild(el("b","",x[0]));d.appendChild(el("small","",x[2]+" "+(x[1]>0?"+":"−")+String(Math.abs(Math.round(x[1]*10)/10)).replace(".",",")+" Punkte · an "+x[3]+" Tagen"));w.appendChild(d)});return w};
  gsk.appendChild(el("p","mxln-info","Was sich an mindestens 8 Tagen deutlich zeigt, aus deinen Einträgen."));gsk.appendChild(el("div","mxln-ubt","✅ Das tut dir gut"));gsk.appendChild(gsz(GS[0],"Noch nichts Eindeutiges. Das füllt sich mit deinen Einträgen.","gut"));gsk.appendChild(el("div","mxln-ubt","⚠️ Das zieht dich runter"));gsk.appendChild(gsz(GS[1],"Bisher fällt nichts auf.","acht"));if(id==="gut")nk(gsk);
  var KO=WEG.ko||{w:[],b:[]},kok=karte("🫀 Mein Körper",""),kw=el("div","mxln-ubw"),khat=false;kok.appendChild(el("p","mxln-info","Dein Körpergefühl Woche für Woche und was sich in den letzten 30 Tagen gemeldet hat. Der Pfeil vergleicht mit den 30 Tagen davor."));
  (KO.w||[]).forEach(function(x){var d=el("div",""),bi=el("i",""),bu=el("u","");if(x[1]!==null){khat=true;bu.style.height=Math.round(20*x[1])+"%";d.appendChild(el("b","",String(x[1]).replace(".",",")))}else d.appendChild(el("b","","–"));bi.appendChild(bu);d.appendChild(bi);d.appendChild(el("small","",x[0]));kw.appendChild(d)});
  kok.appendChild(el("div","mxln-ubt","Körpergefühl je Woche (von 5)"));if(khat)kok.appendChild(kw);else kok.appendChild(el("p","mxln-info","Trag im Check-in ein, wie es deinem Körper geht, dann erscheint hier der Verlauf."));kok.appendChild(el("div","mxln-ubt","Was sich meldet"));kok.appendChild(lz(KO.b||[],"In den letzten 60 Tagen hast du keine Beschwerden eingetragen."));if(id==="koe")nk(kok);
  var gfk=karte("💗 Meine Gefühle","");gfk.appendChild(el("p","mxln-info","An so vielen der letzten 30 Tage hast du dieses Gefühl gewählt. Der Pfeil vergleicht mit den 30 Tagen davor."));gfk.appendChild(lz(WEG.gef||[],"Wähle im Check-in deine Gefühle, dann siehst du hier, was dich am häufigsten begleitet."));if(id==="gef")nk(gfk);
  var xk=karte("🧪 Mein Experiment","");xBau(xk);if(id==="exp")nk(xk);
  var fk=karte("🧵 Fäden",FD.r&&FD.q?(FD.r.total===1?"1 Stelle":FD.r.total+" Stellen"):""),fi=el("input","mxln-in"),fl=el("div","");fk.appendChild(el("p","mxln-info","Ein Wort, und du siehst, wo es überall auftaucht: Tagebuch, Träume, Trigger, Glaubenssätze."));fi.type="search";fi.maxLength=60;fi.placeholder="Zum Beispiel: Mutter";fi.value=FD.q;fi.setAttribute("aria-label","Faden suchen");fk.appendChild(fi);
  var fzeig=function(){fl.innerHTML="";var kt=fk.querySelector(".mxln-kt small");if(FD.laedt){fl.appendChild(el("p","mxln-lade","Lädt …"));return}if(!FD.r||!FD.q)return;if(!FD.r.rows.length){fl.appendChild(el("p","mxln-info","Dazu gibt es noch keine Stelle."));return}
   var nn=Object.keys(FD.r.n||{}).map(function(k){return k+" "+FD.r.n[k]});fl.appendChild(el("p","mxln-lb",nn.join(" · ")));FD.r.rows.forEach(function(x){var r=el(x.u?"a":"div","mxln-fz"),m=el("span","");if(x.u)r.href=x.u;r.appendChild(el("i","",x.ic));m.appendChild(el("small","",x.dl+" · "+x.art));m.appendChild(el("span","",x.s));r.appendChild(m);fl.appendChild(r)});if(FD.r.total>FD.r.rows.length)fl.appendChild(el("p","mxln-info","Und "+(FD.r.total-FD.r.rows.length)+" weitere."))};
  var fsuch=function(q){FD.q=q;if(q.length<2){FD.r=null;fzeig();return}FD.laedt=true;fzeig();post({o:"faden",q:q},function(er,d){FD.laedt=false;if(er){toast(er,1);return}if(FD.q!==q)return;FD.r=d.faden;fzeig();var h=fk.querySelector(".mxln-kt");var sm=h.querySelector("small")||h.appendChild(el("small","",""));sm.textContent=FD.r.total===1?"1 Stelle":FD.r.total+" Stellen"})};
  fi.addEventListener("input",function(){clearTimeout(ft);ft=setTimeout(function(){fsuch(fi.value.trim())},420)});
  if((WEG.fid||[]).length){var fc=el("div","mxln-ch");fc.style.margin="10px 0 0";WEG.fid.forEach(function(q){var c=btn("mxln-chip"+(FD.q.toLowerCase()===q.toLowerCase()?" on":""),q);c.onclick=function(){fi.value=q;alle(fc,"button",function(y){y.classList.toggle("on",y===c)});fsuch(q)};fc.appendChild(c)});fk.appendChild(fc)}
  fl.style.marginTop="10px";fk.appendChild(fl);fzeig();if(id==="faden")nk(fk);};

 var zeichne=function(){cc=0;AC=null;var p2=document.getElementById("mxln-pane2");if(p2)p2.innerHTML="";P.innerHTML="";LB=null;RD=null;P.className="mxln-pane mxln-one";heute()};
  var sg=W.querySelector(".mxln-sg");if(sg)sg.onclick=sogehts;var br0=breit();window.addEventListener("resize",function(){var b=breit();if(b!==br0){br0=b;if(tab==="heute")zeichne()}});
 window.mxsaLive=true;document.addEventListener("mx:schnell",function(e){var a=(e.detail||{}).a;if(a==="start"||a==="lb"||a==="koe"||a==="gef"||a==="trig"||a==="ws")post({o:"h"},function(er){if(!er)zeichne()})}); // Schnelleintrag: „Mein Tag bisher“ und Lichtblick ohne Neuladen
 if(C.tab==="tb")auf="tb";zeichne();if(C.tab==="ern"&&ESS)essenBlatt();if(C.tab==="weg"){var uh=W.querySelector(".mxln-ubh");if(uh&&uh.scrollIntoView)uh.scrollIntoView()}
 if(C.auf==="zyklus")zyklusBlatt();else if(C.auf==="sport")sportBlatt();else if(C.auf&&(C.bd||{})[C.auf])baustein(C.auf);
})();
JS . '</script>';
}
