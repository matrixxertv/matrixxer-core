<?php
/**
 * Matrixxer Core: Mein Fortschritt (Funktionen mxfn_, Oberfläche mxfn-).
 *
 * Seit 1.517.0 wohnt Mein Fortschritt in den Bereichen: jede Karte öffnet dort über eine Zeile „Mein Fortschritt“ (siehe ganz unten: mxfn_ek, mxfn_boot, mxfn_ziel).
 * Die eigene Seite unten (mxfn_html) ist seither nur noch Rückfall und wird nicht mehr verlinkt; ?ansicht=bereich leitet in den passenden Bereich um.
 *
 * Die frühere Seite, von oben nach unten:
 *  - Meine Woche        immer offen: eine Serie, die letzten 7 Tage und bis zu drei Sätze, was diese Woche auffällt (quer über alle Bereiche)
 *  - Meine Bereiche     eine Kachel je Bereich, die wichtigste Zahl steht schon außen (letzte 30 Tage gegen die 30 davor).
 *                       Bereiche ohne Eintrag stehen klein unter „Noch nicht begonnen“.
 *  - Dranbleiben        Level & Abzeichen, 52 Wochen, Academy, Wochenchallenge als kleine Kacheln
 * Eine Kachel öffnet ihre Karte: am Handy und in der App von unten, am Desktop rechts neben den Kacheln. Keine Unterseiten.
 * Jede Karte wird erst beim Antippen geladen (ein Aufruf der Seite selbst mit mxfn_k), damit die Seite schnell da ist.
 *
 * Jede Karte ist gleich aufgebaut (mxfn_bau): ein Satz, höchstens drei Zahlen, die wichtigste Grafik groß und offen,
 * dann die Reiter „Zusammenhänge“ und „Alles im Detail“. Ein Zeitraum für alles: die letzten 30 Tage gegen die 30 davor.
 * Es gibt nur eine Serie (oben in Meine Woche), Stimmung und Lichtblicke stehen nur im Logbuch.
 * Zusammenhänge zwischen den Bereichen (mxfn_zus) erscheinen erst bei genug Einträgen und nur, wenn der Unterschied deutlich ist.
 * Die Daten bleiben, wo sie sind; hier wird nur angezeigt. Ohne dieses Modul erscheint die alte Seite (modules/47-app.php, mxa_bereich_html).
 */
defined( 'ABSPATH' ) || exit;

function mxfn_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'bereich' ) + $a ); }
// Helle Füllung zur Kachelfarbe (Super-Pastell derselben Farbe)
function mxfn_hell( $hex, $t = 0.9 ) {
	$h = ltrim( (string) $hex, '#' ); if ( 6 !== strlen( $h ) ) { return '#f6f5fa'; }
	$o = '#'; foreach ( array( 0, 2, 4 ) as $i ) { $v = hexdec( substr( $h, $i, 2 ) ); $o .= sprintf( '%02x', (int) round( $v + ( 255 - $v ) * $t ) ); }
	return $o;
}
function mxfn_zahl( $n ) { return number_format( (float) $n, 0, ',', '.' ); }
function mxfn_komma( $n, $st = 1 ) { return rtrim( rtrim( number_format( (float) $n, $st, ',', '.' ), '0' ), ',' ); }
function mxfn_datum( $d ) { $t = strtotime( $d . ' 12:00:00 UTC' ); return $t ? wp_date( 'j.n.', $t ) : (string) $d; }
function mxfn_wtag( $d ) { $n = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' ); return $n[ (int) gmdate( 'w', strtotime( $d . ' 12:00:00 UTC' ) ) ]; }
function mxfn_heute() { return function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' ); }
function mxfn_plus( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + (int) $n * DAY_IN_SECONDS ); }
function mxfn_logbuch( $uid ) { if ( function_exists( 'mxtb_eintraege' ) && (int) $uid === (int) get_current_user_id() ) { return (array) mxtb_eintraege(); } return function_exists( 'mxtb_eintraege_laden' ) ? (array) mxtb_eintraege_laden( $uid ) : array(); }

// ---------------------------------------------------------------------------
// Bausteine für die Karten
// ---------------------------------------------------------------------------
// Zahlen-Kacheln: array( Symbol, Wert, Beschriftung, Pfeil als fertiges HTML (kann fehlen) )
function mxfn_z( $l ) {
	$h = ''; foreach ( $l as $x ) { if ( ! $x ) { continue; } $h .= '<div><i aria-hidden="true">' . $x[0] . '</i><b>' . esc_html( (string) $x[1] ) . ( isset( $x[3] ) && '' !== $x[3] ? ' ' . $x[3] : '' ) . '</b><small>' . esc_html( $x[2] ) . '</small></div>'; }
	$n = substr_count( $h, '<div>' ); // Spalten am Desktop: bis 4 nebeneinander, 6 als 3 + 3, damit keine Kachel allein in einer Reihe steht
	return '' === $h ? '' : '<div class="mxfn-z s' . ( $n <= 4 ? $n : ( 0 === $n % 3 ? 3 : 4 ) ) . '">' . $h . '</div>';
}
function mxfn_s( $titel, $in, $hinweis = '' ) { return '' === trim( (string) $in ) ? '' : '<section class="mxfn-s"><h4>' . esc_html( $titel ) . '</h4>' . ( '' !== $hinweis ? '<p class="mxfn-h">' . esc_html( $hinweis ) . '</p>' : '' ) . $in . '</section>'; }
function mxfn_leer( $text ) { return '<p class="mxfn-leer">' . esc_html( $text ) . '</p>'; }
// Balken: array( Name => Zahl ), jeweils eine Zeile
function mxfn_balken( $l, $einheit = '' ) {
	$max = max( 1, max( array_map( 'floatval', $l ) ?: array( 1 ) ) ); $h = '';
	foreach ( $l as $n => $v ) { $h .= '<div class="mxfn-b"><span>' . esc_html( (string) $n ) . '</span><i><u style="width:' . (int) round( 100 * (float) $v / $max ) . '%"></u></i><b>' . esc_html( mxfn_komma( $v ) . $einheit ) . '</b></div>'; }
	return '<div class="mxfn-bs">' . $h . '</div>';
}
function mxfn_liste( $l ) { $h = ''; foreach ( $l as $x ) { $h .= '<li>' . $x . '</li>'; } return '' === $h ? '' : '<ul class="mxfn-l">' . $h . '</ul>'; }

// Säulen nebeneinander (Wochen, Monate): array( array( Beschriftung, Wert ) )
function mxfn_saeulen( $l, $einheit = '' ) {
	$max = 0; foreach ( $l as $x ) { $max = max( $max, (float) $x[1] ); } if ( $max <= 0 ) { return ''; } $h = '';
	foreach ( $l as $x ) { $h .= '<div><b>' . esc_html( mxfn_komma( $x[1] ) ) . '</b><i><u style="height:' . round( 100 * (float) $x[1] / $max, 1 ) . '%"></u></i><small>' . esc_html( (string) $x[0] ) . '</small></div>'; }
	return '<div class="mxfn-sa e" style="grid-template-columns:repeat(' . count( $l ) . ',minmax(0,1fr))" title="' . esc_attr( $einheit ) . '">' . $h . '</div>';
}
// Kleiner Pfeil für Listen (Monat gegen Vormonat)
function mxfn_pfeil( $jetzt, $vor ) { return (float) $jetzt > (float) $vor ? '<em class="up">▲</em>' : ( (float) $jetzt < (float) $vor ? '<em class="dn">▼</em>' : '<em class="eq">●</em>' ); }
function mxfn_in( $set, $von, $bis ) { $n = 0; foreach ( (array) $set as $d => $x ) { if ( (string) $d >= $von && (string) $d <= $bis ) { $n++; } } return $n; }

// ---------------------------------------------------------------------------
// Aktive Tage je Bereich (letzte 60 Tage): Grundlage für die Kennzahlen, Meine Woche und die Zusammenhänge
// ---------------------------------------------------------------------------
// Widerstände aus der Selbsterkenntnis (seit 1.522.0): Tag des Festhaltens und des Auflösens, nur gültige Einträge
function mxfn_ws( $uid ) {
	$o = array(); if ( ! function_exists( 'mxbn_ws_liste' ) ) { return $o; } $fo = mxbn_ws_formen(); $ge = mxbn_ws_gegen();
	foreach ( mxbn_ws_liste( $uid ) as $x ) {
		$ts = (int) ( $x['ts'] ?? 0 ); $aw = (string) ( $x['aw'] ?? '' ); $g = (string) ( $x['g'] ?? '' ); if ( ! $ts || ! isset( $fo[ $aw ] ) || ! isset( $ge[ $g ] ) ) { continue; } $lt = (int) ( $x['lt'] ?? 0 );
		$o[] = array( 'd' => wp_date( 'Y-m-d', $ts ), 'ld' => $lt ? wp_date( 'Y-m-d', $lt ) : '', 'g' => $g, 'gf' => trim( (string) ( $x['gf'] ?? '' ) ), 'aw' => $aw, 'as' => trim( (string) ( $x['as'] ?? '' ) ), 'st' => (string) ( $x['st'] ?? '' ) );
	}
	return $o;
}
function mxfn_aktiv( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	global $wpdb; $heute = mxfn_heute(); $von = mxfn_plus( $heute, -59 );
	$o = array( 'logbuch' => array(), 'essen' => array(), 'selbst' => array(), 'matrix' => array(), 'nacht' => array(), 'relax' => array(), 'zaehler' => array(), 'woche' => array(), 'ruhepol' => array() );
	foreach ( mxfn_logbuch( $uid ) as $d => $x ) {
		$d = (string) $d; if ( $d < $von || ! is_array( $x ) ) { continue; }
		$sonst = false; foreach ( (array) ( $x['f'] ?? array() ) as $k => $v ) { if ( 0 !== strpos( (string) $k, 'ern_' ) && 0 !== strpos( (string) $k, 'mi_' ) && ! empty( $v ) ) { $sonst = true; break; } }
		if ( $sonst || ! empty( $x['tx'] ) || ! empty( $x['txl'] ) || ! empty( $x['st'] ) || ! empty( $x['en'] ) ) { $o['logbuch'][ $d ] = 1; }
		if ( ! empty( $x['f']['ern_m'] ) ) { $o['essen'][ $d ] = 1; }
		if ( ! empty( $x['trig'] ) ) { $o['selbst'][ $d ] = 1; }
	}
	if ( function_exists( 'mxtg_daten' ) ) { foreach ( (array) mxtg_daten( $uid ) as $d => $x ) { if ( (string) $d >= $von && ! empty( $x['c'] ) ) { $o['logbuch'][ (string) $d ] = 1; } } }
	if ( function_exists( 'mxbo_alle' ) ) {
		foreach ( (array) mxbo_alle( $uid ) as $x ) {
			if ( ! is_array( $x ) || empty( $x['ts'] ) ) { continue; } $d = wp_date( 'Y-m-d', (int) $x['ts'] ); if ( $d < $von ) { continue; } $k = (string) ( $x['k'] ?? '' );
			if ( 'a' === $k ) { $o['selbst'][ $d ] = 1; } elseif ( in_array( $k, array( 's', 't', 'b', 'r' ), true ) ) { $o['matrix'][ $d ] = 1; }
		}
	}
	foreach ( mxfn_ws( $uid ) as $x ) { if ( $x['d'] >= $von ) { $o['selbst'][ $x['d'] ] = 1; } if ( '' !== $x['ld'] && $x['ld'] >= $von ) { $o['selbst'][ $x['ld'] ] = 1; } } // ein festgehaltener oder aufgelöster Widerstand zählt als aktiver Tag
	$sql = function ( $q ) use ( $wpdb, &$o ) { foreach ( (array) $wpdb->get_col( $q[1] ) as $t ) { if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $t ) ) { $o[ $q[0] ][ (string) $t ] = 1; } } };
	if ( function_exists( 'mxtr_t' ) ) { $sql( array( 'nacht', $wpdb->prepare( 'SELECT DISTINCT tag FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s', $uid, $von ) ) ); }
	if ( function_exists( 'mxco_t' ) ) { $sql( array( 'woche', $wpdb->prepare( 'SELECT DISTINCT tag FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s', $uid, $von ) ) ); }
	if ( function_exists( 'mxz_liste' ) && function_exists( 'mxz_summen' ) ) {
		foreach ( (array) mxz_liste() as $z ) { if ( ! empty( $z['pr'] ) ) { continue; } $ziel = mxfn_ist_relax( $z ) ? 'relax' : 'zaehler'; foreach ( (array) mxz_summen( $uid, $z['slug'], 'a', $von ) as $d => $n ) { if ( $n > 0 ) { $o[ $ziel ][ (string) $d ] = 1; } } }
		foreach ( array( 'mxmr_iw', 'mxen_satz_v' ) as $mk ) { $m = get_user_meta( $uid, $mk, true ); foreach ( is_array( $m ) ? $m : array() as $d => $n ) { if ( (int) $n > 0 && (string) $d >= $von ) { $o['zaehler'][ (string) $d ] = 1; } } } // Intention für die Nacht und tragender Satz
	}
	$rp = get_user_meta( $uid, 'mxst', true );
	if ( is_array( $rp ) ) { foreach ( (array) ( $rp['done'] ?? array() ) as $d => $l ) { if ( (string) $d >= $von && $l ) { $o['ruhepol'][ (string) $d ] = 1; } } foreach ( (array) ( $rp['pm'] ?? array() ) as $d => $n ) { if ( (string) $d >= $von && (int) $n > 0 ) { $o['ruhepol'][ (string) $d ] = 1; } } foreach ( (array) ( $rp['frei'] ?? array() ) as $d => $l ) { if ( (string) $d >= $von && $l ) { $o['ruhepol'][ (string) $d ] = 1; } } }
	return $c[ $uid ] = $o;
}
// Atmen und Meditieren (Minuten) gehören zu Relax & Atmen, alle anderen Zähler zu „Meine Zähler“
function mxfn_ist_relax( $z ) { return in_array( (string) ( $z['slug'] ?? '' ), array( 'atem', 'meditation' ), true ); }

// ---------------------------------------------------------------------------
// Gemeinsame Daten: Träume, Stimmung und Schlaf je Tag
// ---------------------------------------------------------------------------
// Träume je Tag (letzte 185 Tage): array( Tag => array( erinnert, davon klar oder astral ) ); ein Tag mit „nichts erinnert“ steht mit 0 drin
function mxfn_nacht_tage( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	global $wpdb; $tg = array(); if ( ! function_exists( 'mxtr_t' ) ) { return $c[ $uid ] = $tg; }
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s', $uid, mxfn_plus( mxfn_heute(), -185 ) ) ) as $r ) { $d = (string) $r->tag; $a = (string) $r->art; if ( ! isset( $tg[ $d ] ) ) { $tg[ $d ] = array( 0, 0 ); } if ( 'nichts' !== $a ) { $tg[ $d ][0]++; } if ( in_array( $a, array( 'klar', 'astral' ), true ) ) { $tg[ $d ][1]++; } }
	return $c[ $uid ] = $tg;
}
// Nächte mit Eintrag, Nächte mit Erinnerung und Träume in einem Zeitraum
function mxfn_nacht_zr( $tg, $v, $b ) { $n = 0; $e = 0; $t = 0; foreach ( $tg as $d => $x ) { if ( $d >= $v && $d <= $b ) { $n++; if ( $x[0] ) { $e++; } $t += $x[0]; } } return array( $n, $e, $t ); }
// Erinnerungsquote wie im Nachtlabor: erinnerte Tage von allen Tagen seit dem ersten Eintrag (im Zeitraum), null ohne Tage
function mxfn_nacht_erst( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	global $wpdb; return $c[ $uid ] = function_exists( 'mxtr_t' ) ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(tag) FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) ) : '';
}
function mxfn_nacht_q( $uid, $tg, $v, $b ) {
	$erst = mxfn_nacht_erst( $uid ); if ( $tg ) { $m = min( array_keys( $tg ) ); if ( '' === $erst || $m < $erst ) { $erst = $m; } } if ( '' === $erst ) { return null; } $ab = max( $v, $erst ); if ( $ab > $b ) { return null; }
	$tage = (int) floor( ( strtotime( $b . ' 12:00:00 UTC' ) - strtotime( $ab . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1; $e = 0;
	foreach ( $tg as $d => $x ) { if ( $d >= $ab && $d <= $b && $x[0] ) { $e++; } }
	return (int) round( 100 * $e / max( 1, $tage ) );
}
// Stimmung, Energie und Schlaf je Tag (letzte 90 Tage), aus Logbuch und Check-in
function mxfn_lb_tage( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$lb = mxfn_logbuch( $uid ); $g = function_exists( 'mxtg_daten' ) ? (array) mxtg_daten( $uid ) : array(); $von = mxfn_plus( mxfn_heute(), -89 ); $o = array();
	foreach ( array_unique( array_merge( array_keys( (array) $lb ), array_keys( $g ) ) ) as $d ) {
		$d = (string) $d; if ( $d < $von ) { continue; } $x = (array) ( $lb[ $d ] ?? array() ); $cc = array(); foreach ( (array) ( $g[ $d ]['c'] ?? array() ) as $q ) { if ( ! empty( $q['s'] ) ) { $cc[] = (int) $q['s']; } }
		$st = $cc ? array_sum( $cc ) / count( $cc ) : (float) ( $x['st'] ?? 0 ); $t = array();
		if ( $st > 0 ) { $t['st'] = $st; } if ( ! empty( $x['en'] ) ) { $t['en'] = (float) $x['en']; } if ( ! empty( $x['f']['ko_schlaf'] ) ) { $t['sl'] = (float) $x['f']['ko_schlaf']; }
		if ( $t ) { $o[ $d ] = $t; }
	}
	return $c[ $uid ] = $o;
}

// ---------------------------------------------------------------------------
// Gemeinsame Daten für Relax & Atmen und Nachtlabor (seit 1.500.0)
// ---------------------------------------------------------------------------
// Atem- und Meditations-Einträge der letzten 90 Tage, je Eintrag: d = Tag, s = Stunde (Ortszeit), m = Minuten, n = Name der Übung
function mxfn_relax_rows( $uid, $slug ) {
	static $c = array(); $k = $uid . ':' . $slug; if ( isset( $c[ $k ] ) ) { return $c[ $k ]; }
	global $wpdb; $o = array(); if ( ! function_exists( 'mxz_t' ) || ( function_exists( 'mxz_c' ) && ! mxz_c( $slug ) ) ) { return $c[ $k ] = $o; }
	$vs = function_exists( 'mxln_zeit_versatz' ) ? (int) mxln_zeit_versatz( $uid ) : 0;
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, HOUR(DATE_ADD(zeit, INTERVAL %d MINUTE)) s, wert, notiz FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND art='a' AND wert>0 AND tag>=%s", $vs, $uid, $slug, mxfn_plus( mxfn_heute(), -89 ) ) ) as $r ) {
		if ( ! isset( $r->tag, $r->wert ) ) { continue; } $o[] = array( 'd' => (string) $r->tag, 's' => (int) ( $r->s ?? 12 ), 'm' => (int) $r->wert, 'n' => trim( (string) ( $r->notiz ?? '' ) ) );
	}
	return $c[ $k ] = $o;
}
// BOLT je Tag (die letzte Messung des Tages zählt), aufsteigend nach Tag
function mxfn_bolt_tage( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$o = array(); $ts = array();
	foreach ( function_exists( 'mxat_bolt' ) ? (array) mxat_bolt( $uid ) : array() as $x ) { if ( is_array( $x ) && isset( $x['v'], $x['ts'] ) ) { $d = wp_date( 'Y-m-d', (int) $x['ts'] ); if ( ! isset( $ts[ $d ] ) || (int) $x['ts'] >= $ts[ $d ] ) { $ts[ $d ] = (int) $x['ts']; $o[ $d ] = (int) $x['v']; } } }
	ksort( $o ); return $c[ $uid ] = $o;
}
// Welche Atemübung zu welchem Ziel gehört: Name der Übung => Ziel (ohne die BOLT-Messung)
function mxfn_atem_ziele() {
	$o = array(); if ( ! function_exists( 'mxat_kategorien' ) || ! function_exists( 'mxat_prog' ) ) { return $o; } $pr = mxat_prog();
	foreach ( (array) mxat_kategorien() as $ziel => $l ) { if ( 'Messen' === $ziel ) { continue; } foreach ( (array) $l as $k ) { if ( isset( $pr[ $k ] ) ) { $o[ (string) $pr[ $k ][0] ] = (string) $ziel; } } }
	return $o;
}
// Einzelne Einträge aus dem Traumjournal (letzte 90 Tage), je Tag gesammelt.
// seg = ein Kästchen je Traum (e nachts, m mittags, k Klartraum oder Astralreise, y hypnagog), n Träume, kl Klarträume, pr präluzid, as Astralreisen,
// av Astral-Übungen, hy hypnagoge Erlebnisse, tz Zeichen im Traum erkannt, nacht und mittag (Träume), nk und mk (davon Klartraum oder Astral), ks und kc (Klarheit), x0 = „nichts erinnert“
function mxfn_nacht_seq( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	global $wpdb; $o = array(); if ( ! function_exists( 'mxtr_t' ) ) { return $c[ $uid ] = $o; }
	$leer = array( 'seg' => array(), 'n' => 0, 'kl' => 0, 'pr' => 0, 'as' => 0, 'av' => 0, 'hy' => 0, 'tz' => 0, 'nacht' => 0, 'mittag' => 0, 'nk' => 0, 'mk' => 0, 'ks' => 0, 'kc' => 0, 'x0' => 0 );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, wann, art, klarheit, eindruck FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag>=%s LIMIT 6000', $uid, mxfn_plus( mxfn_heute(), -89 ) ) ) as $r ) {
		if ( ! isset( $r->tag ) ) { continue; } $d = (string) $r->tag; $a = (string) ( $r->art ?? 'traum' ); $wann = (string) ( $r->wann ?? 'nacht' ); if ( ! isset( $o[ $d ] ) ) { $o[ $d ] = $leer; }
		if ( 'nichts' === $a ) { $o[ $d ]['x0'] = 1; continue; }
		if ( 'astral_v' === $a ) { $o[ $d ]['av']++; continue; } // eine Übung ist kein erinnerter Traum
		if ( in_array( $a, array( 'hypno', 'hypno_s', 'hypno_h' ), true ) || 0 === strpos( $wann, 'hyp' ) ) { $o[ $d ]['hy']++; $o[ $d ]['seg'][] = 'y'; continue; }
		$mi = 'mittag' === $wann; $gold = in_array( $a, array( 'klar', 'astral' ), true ); $e = json_decode( (string) ( $r->eindruck ?? '' ), true );
		$o[ $d ]['n']++; $o[ $d ][ $mi ? 'mittag' : 'nacht' ]++; if ( $gold ) { $o[ $d ][ $mi ? 'mk' : 'nk' ]++; }
		if ( 'klar' === $a ) { $o[ $d ]['kl']++; } elseif ( 'praeluzid' === $a ) { $o[ $d ]['pr']++; } elseif ( 'astral' === $a ) { $o[ $d ]['as']++; }
		if ( 'tzeichen' === $a || ( is_array( $e ) && '' !== trim( (string) ( $e['zeichen'] ?? '' ) ) ) ) { $o[ $d ]['tz']++; }
		if ( (int) ( $r->klarheit ?? 0 ) > 0 ) { $o[ $d ]['ks'] += (int) $r->klarheit; $o[ $d ]['kc']++; }
		$o[ $d ]['seg'][] = $gold ? 'k' : ( $mi ? 'm' : 'e' );
	}
	ksort( $o ); return $c[ $uid ] = $o;
}
// Summen aus mxfn_nacht_seq für einen Zeitraum
function mxfn_nacht_sum( $seq, $v, $b ) {
	$o = array( 'n' => 0, 'kl' => 0, 'pr' => 0, 'as' => 0, 'av' => 0, 'hy' => 0, 'tz' => 0, 'nacht' => 0, 'mittag' => 0, 'nk' => 0, 'mk' => 0, 'ks' => 0, 'kc' => 0 );
	foreach ( (array) $seq as $d => $x ) { if ( $d >= $v && $d <= $b ) { foreach ( $o as $k => $n ) { $o[ $k ] += (int) $x[ $k ]; } } }
	return $o;
}

// ---------------------------------------------------------------------------
// Zusammenhänge zwischen den Bereichen
// Gezeigt wird nur, was sich deutlich zeigt: mindestens 8 Tage mit und 8 ohne (seit 1.481.0, vorher 5), und ein klarer Unterschied.
// ---------------------------------------------------------------------------
// Mittelwert an Tagen mit dem Faktor gegen Tage ohne: array( mit, Tage mit, ohne, Tage ohne ) oder null
function mxfn_zus_mw( $mit, $werte, $n = 8 ) {
	$a = array(); $b = array(); foreach ( $werte as $d => $v ) { if ( isset( $mit[ $d ] ) ) { $a[] = (float) $v; } else { $b[] = (float) $v; } }
	if ( count( $a ) < $n || count( $b ) < $n ) { return null; }
	return array( array_sum( $a ) / count( $a ), count( $a ), array_sum( $b ) / count( $b ), count( $b ) );
}
// Wie oft etwas eintritt (0 oder 1 je Tag), nach Tagen mit dem Faktor gegen Tage ohne; $plus = 1 heißt: am Tag danach
function mxfn_zus_q( $mit, $erg, $plus = 0 ) {
	$a = array( 0, 0 ); $b = array( 0, 0 );
	foreach ( $erg as $d => $v ) { $f = $plus ? mxfn_plus( (string) $d, -$plus ) : (string) $d; if ( isset( $mit[ $f ] ) ) { $a[0]++; $a[1] += $v ? 1 : 0; } else { $b[0]++; $b[1] += $v ? 1 : 0; } }
	if ( $a[0] < 8 || $b[0] < 8 ) { return null; }
	return array( $a[1], $a[0], $b[1], $b[0] );
}
function mxfn_zus( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$o = array(); $heute = mxfn_heute(); $von = mxfn_plus( $heute, -89 );
	$lt = mxfn_lb_tage( $uid ); $st = array(); $sl = array(); $en = array(); foreach ( $lt as $d => $x ) { if ( isset( $x['st'] ) ) { $st[ $d ] = $x['st']; } if ( isset( $x['sl'] ) ) { $sl[ $d ] = $x['sl']; } if ( isset( $x['en'] ) ) { $en[ $d ] = $x['en']; } }
	$er = array(); $kl = array(); foreach ( mxfn_nacht_tage( $uid ) as $d => $x ) { if ( $d >= $von ) { $er[ $d ] = $x[0] ? 1 : 0; $kl[ $d ] = $x[1] ? 1 : 0; } }
	$zs = function ( $slug ) use ( $uid, $von ) { $s = array(); if ( function_exists( 'mxz_summen' ) && ( ! function_exists( 'mxz_c' ) || mxz_c( $slug ) ) ) { foreach ( (array) mxz_summen( $uid, $slug, 'a', $von ) as $d => $n ) { if ( (int) $n > 0 ) { $s[ (string) $d ] = 1; } } } return $s; };
	$rc = $zs( 'reality' ); $atm = $zs( 'atem' ); $med = $zs( 'meditation' ); $a = mxfn_aktiv( $uid ); $rp = array(); foreach ( (array) ( $a['ruhepol'] ?? array() ) as $d => $x ) { $rp[ (string) $d ] = 1; }
	$pz = function ( $x ) { return (int) round( 100 * $x[0] / max( 1, $x[1] ) ); };
	// Ein Wert ist höher an Tagen mit … (Voreinstellung: Stimmung von 5). $p: w = Werte je Tag, was = Name des Werts, min = kleinster Unterschied, ein = Einheit, tage = Wort für die Tage, n = Mindestzahl
	$mw = function ( $mit, $b, $text, $p = array() ) use ( &$o, $st ) {
		$werte = $p['w'] ?? $st; $min = (float) ( $p['min'] ?? 0.4 ); if ( ! $mit || ! $werte ) { return; } $r = mxfn_zus_mw( $mit, $werte, (int) ( $p['n'] ?? 8 ) ); if ( ! $r ) { return; } $df = empty( $p['inv'] ) ? $r[0] - $r[2] : $r[2] - $r[0]; if ( $df < $min ) { return; }
		$o[] = array( 'b' => $b, 't' => $text, 's' => ( $p['was'] ?? 'Stimmung' ) . ' ' . mxfn_komma( $r[0] ) . ' gegen ' . mxfn_komma( $r[2] ) . ( $p['ein'] ?? ' (von 5)' ) . ' · ' . $r[1] . ' ' . ( $p['tage'] ?? 'Tage' ) . ' mit, ' . $r[3] . ' ohne', 'w' => min( 1, $df / ( 5 * $min ) ) );
	};
	// … tritt öfter ein nach Tagen mit …
	$qu = function ( $mit, $erg, $plus, $b, $text, $was, $beide = '', $ein = 'Nächten' ) use ( &$o, $pz ) {
		if ( ! $mit || ! $erg ) { return; } $r = mxfn_zus_q( $mit, $erg, $plus ); if ( ! $r ) { return; } $p = $pz( array( $r[0], $r[1] ) ); $q = $pz( array( $r[2], $r[3] ) );
		if ( $p - $q < 20 && ! ( '' !== $beide && $q - $p >= 20 ) ) { return; }
		$o[] = array( 'b' => $b, 't' => $p >= $q ? $text : $beide, 's' => $was . ( 'Tagen' === $ein ? ' an ' : ' in ' ) . $r[0] . ' von ' . $r[1] . ' ' . $ein . ', sonst ' . ( 'Tagen' === $ein ? 'an ' : 'in ' ) . $r[2] . ' von ' . $r[3], 'w' => min( 1, abs( $p - $q ) / 100 ) );
	};
	// Atmen und Meditation getrennt (seit 1.500.0), jeweils mit Stimmung und Energie
	$mw( $atm, array( 'relax', 'logbuch' ), 'An Tagen mit Atemübung ist deine Stimmung höher' );
	$mw( $med, array( 'relax', 'logbuch' ), 'An Tagen mit Meditation ist deine Stimmung höher' );
	$mw( $atm, array( 'relax', 'logbuch' ), 'An Tagen mit Atemübung ist deine Energie höher', array( 'w' => $en, 'was' => 'Energie' ) );
	$mw( $med, array( 'relax', 'logbuch' ), 'An Tagen mit Meditation ist deine Energie höher', array( 'w' => $en, 'was' => 'Energie' ) );
	$mw( $rp, array( 'ruhepol', 'logbuch' ), 'An Tagen mit einer Ruhepol-Übung ist deine Stimmung höher' );
	$wo = array(); foreach ( (array) ( $a['woche'] ?? array() ) as $d => $x ) { $wo[ (string) $d ] = 1; }
	$mw( $wo, array( 'woche', 'logbuch' ), 'An Tagen mit einem Eintrag im 52-Wochen-Programm ist deine Stimmung höher' );
	// Ruhepol (1.505.0): Schlaf der folgenden Nacht, Energie und der Stress im Moment (1 bis 10, weniger ist besser)
	$rd = function_exists( 'mxst_daten' ) && ( ! function_exists( 'mxst_voll' ) || mxst_voll() ) ? (array) mxst_daten( $uid ) : array(); $mom = array(); foreach ( mxfn_rp_mom( $rd ) as $d => $x ) { if ( $d >= $von ) { $mom[ $d ] = $x; } }
	$sp = array( 'w' => $mom, 'was' => 'Stress im Moment', 'ein' => ' (von 10)', 'min' => 0.8 );
	$rpn = array(); foreach ( $rp as $d => $x ) { $rpn[ mxfn_plus( $d, 1 ) ] = 1; }
	$mw( $rpn, array( 'ruhepol', 'logbuch' ), 'Nach Tagen mit einer Ruhepol-Übung schläfst du besser', array( 'w' => $sl, 'was' => 'Schlaf' ) );
	$mw( $rp, array( 'ruhepol', 'logbuch' ), 'An Tagen mit einer Ruhepol-Übung ist deine Energie höher', array( 'w' => $en, 'was' => 'Energie' ) );
	if ( $mom ) {
		$mw( $rp, array( 'ruhepol', 'ruhepol' ), 'An Tagen mit einer Ruhepol-Übung ist dein Stress im Moment niedriger', array( 'inv' => 1 ) + $sp );
		$trg = array(); foreach ( mxfn_logbuch( $uid ) as $d => $x ) { if ( is_array( $x ) && ! empty( $x['trig'] ) && (string) $d >= $von ) { $trg[ (string) $d ] = 1; } }
		$mw( $trg, array( 'selbst', 'ruhepol' ), 'An Tagen mit Trigger ist dein Stress im Moment höher', $sp );
	}
	$trt = array(); foreach ( $er as $d => $v ) { if ( $v ) { $trt[ $d ] = 1; } }
	$mw( $trt, array( 'nacht', 'logbuch' ), 'An Tagen, an denen du dich an einen Traum erinnerst, ist deine Stimmung höher', array( 'w' => array_intersect_key( $st, $er ) ) ); // nur Tage, an denen die Nacht eingetragen ist
	if ( array_sum( $kl ) >= 2 ) { $qu( $rc, $kl, 1, array( 'zaehler', 'nacht' ), 'Nach Tagen mit Reality Checks hast du öfter einen Klartraum', 'Klartraum' ); }
	$qu( $atm, $er, 1, array( 'relax', 'nacht' ), 'Nach Tagen mit Atemübung erinnerst du dich öfter an Träume', 'Traum erinnert' );
	$qu( $med, $er, 1, array( 'relax', 'nacht' ), 'Nach Tagen mit Meditation erinnerst du dich öfter an Träume', 'Traum erinnert' );
	$gut = array(); $slk = array(); foreach ( $sl as $d => $v ) { if ( $v >= 4 ) { $gut[ $d ] = 1; } if ( isset( $er[ $d ] ) ) { $slk[ $d ] = $er[ $d ]; } }
	$qu( array_intersect_key( $gut, $slk ), $slk, 0, array( 'logbuch', 'nacht' ), 'Nach gutem Schlaf erinnerst du dich öfter an Träume', 'Traum erinnert', 'Nach unruhigem Schlaf erinnerst du dich öfter an Träume' );
	// Atemübung am Abend und der Schlaf der Nacht (die Schlafqualität steht am Morgen danach im Logbuch)
	$ab = array(); foreach ( mxfn_relax_rows( $uid, 'atem' ) as $x ) { if ( $x['s'] >= 17 ) { $ab[ mxfn_plus( $x['d'], 1 ) ] = 1; } elseif ( $x['s'] < 4 ) { $ab[ $x['d'] ] = 1; } }
	$mw( $ab, array( 'relax', 'logbuch' ), 'Nach einer Atemübung am Abend schläfst du besser', array( 'w' => $sl, 'was' => 'Schlaf' ) );
	// BOLT: bringt das CO2-Training etwas, und wie hängt der Wert mit Schlaf und Energie zusammen? Messungen sind seltener als Tage, darum hier ab 5 mit und 5 ohne.
	$bolt = array(); foreach ( mxfn_bolt_tage( $uid ) as $d => $v ) { if ( $d >= $von ) { $bolt[ $d ] = $v; } }
	if ( $bolt ) {
		$zl = mxfn_atem_ziele(); $cd = array(); foreach ( mxfn_relax_rows( $uid, 'atem' ) as $x ) { if ( 'CO2-Toleranz' === ( $zl[ $x['n'] ] ?? '' ) ) { $cd[ $x['d'] ] = 1; } }
		$mb = array(); foreach ( $bolt as $d => $v ) { for ( $i = 1; $i <= 7; $i++ ) { if ( isset( $cd[ mxfn_plus( $d, -$i ) ] ) ) { $mb[ $d ] = 1; break; } } }
		$bp = array( 'was' => 'BOLT', 'min' => 2, 'ein' => ' Sekunden', 'tage' => 'Messungen' );
		$mw( $mb, array( 'relax', 'relax' ), 'Mit CO2-Training in den 7 Tagen davor ist dein BOLT-Wert höher', array( 'w' => $bolt, 'n' => 5 ) + $bp );
		$mw( array_intersect_key( $gut, $bolt ), array( 'relax', 'logbuch' ), 'Nach gutem Schlaf ist dein BOLT-Wert höher', array( 'w' => array_intersect_key( $bolt, $sl ), 'n' => 5 ) + $bp );
		$so = array_values( $bolt ); sort( $so ); $md = $so[ intdiv( count( $so ), 2 ) ]; $hb = array(); foreach ( $bolt as $d => $v ) { if ( $v >= $md ) { $hb[ $d ] = 1; } }
		$mw( $hb, array( 'relax', 'logbuch' ), 'An Tagen mit hohem BOLT-Wert ist deine Energie höher', array( 'w' => array_intersect_key( $en, $bolt ), 'was' => 'Energie', 'n' => 5, 'tage' => 'Messungen' ) );
		if ( $mom ) { $mw( $hb, array( 'relax', 'ruhepol' ), 'An Tagen mit hohem BOLT-Wert ist dein Stress im Moment niedriger', array( 'inv' => 1, 'n' => 5, 'tage' => 'Messungen', 'w' => array_intersect_key( $mom, $bolt ) ) + $sp ); }
	}
	// Klartraum oder hypnagoges Erlebnis nach Meditation bzw. nach Hypnose (zählt zum Nachtlabor)
	$seq = mxfn_nacht_seq( $uid ); $kh = array(); foreach ( $er as $d => $v ) { $kh[ $d ] = ( $kl[ $d ] || ! empty( $seq[ $d ]['hy'] ) ) ? 1 : 0; } foreach ( $seq as $d => $x ) { if ( ! isset( $kh[ $d ] ) && $d >= $von ) { $kh[ $d ] = ( $x['hy'] || $x['kl'] || $x['as'] ) ? 1 : 0; } }
	if ( array_sum( $kh ) >= 2 ) {
		$qu( $med, $kh, 1, array( 'relax', 'nacht' ), 'Nach Tagen mit Meditation hast du öfter einen Klartraum oder ein hypnagoges Erlebnis', 'Erlebt' );
		$hm = get_user_meta( $uid, 'mxnl_ent', true ); $hyp = array(); foreach ( is_array( $hm ) ? $hm : array() as $d => $n ) { if ( (int) $n > 0 && (string) $d >= $von ) { $hyp[ (string) $d ] = 1; } }
		$qu( $hyp, $kh, 1, array( 'nacht', 'nacht' ), 'Nach Tagen mit Hypnose oder geführter Meditation hast du öfter einen Klartraum oder ein hypnagoges Erlebnis', 'Erlebt' );
	}
	// Wochenende: die Nächte auf Samstag und Sonntag
	$we = array(); foreach ( $er as $d => $v ) { if ( (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) ) >= 6 ) { $we[ $d ] = 1; } }
	$qu( $we, $er, 0, array( 'nacht', 'nacht' ), 'Am Wochenende erinnerst du dich öfter an Träume', 'Traum erinnert', 'Unter der Woche erinnerst du dich öfter an Träume' );
	// Selbsterkenntnis (1.507.0): Tage mit Wechsel ($gw: 1 = mindestens einmal bewusst gewählt), Trigger je Logbuch-Tag ($trd), Tage je Aspekt ($asd)
	$sd = mxfn_selbst_daten( $uid ); $gw = array(); $asd = array(); $trd = array(); foreach ( $lt as $d => $x ) { $trd[ (string) $d ] = 0; }
	foreach ( $sd['a'] as $x ) { if ( $x['d'] < $von || $x['d'] > $heute ) { continue; } $gw[ $x['d'] ] = ( 'davor' === $x['bl'] || ! empty( $gw[ $x['d'] ] ) ) ? 1 : 0; if ( '' !== $x['ob'] ) { $asd[ $x['ob'] ][ $x['d'] ] = 1; } }
	foreach ( $sd['t'] as $x ) { if ( $x['d'] >= $von && $x['d'] <= $heute ) { $trd[ $x['d'] ] = 1; } }
	// Einträge aus Matrix & Realität der letzten 90 Tage: Tage mit Eintrag ($me), mit Traumzeichen im Alltag ($mt), und alle Tage, an denen du aktiv warst ($mx)
	$me = array(); $mt = array(); foreach ( mxfn_matrix_liste( $uid )['l'] as $x ) { $d = (string) $x['di']; if ( $d < $von ) { continue; } $me[ $d ] = 1; if ( 't' === (string) ( $x['a'] ?? '' ) ) { $mt[ $d ] = 1; } }
	$akt = function_exists( 'mxtg_aktive_tage' ) ? (array) mxtg_aktive_tage( $uid ) : array(); $mx = array(); foreach ( $akt as $d => $x ) { if ( (string) $d >= $von ) { $mx[ (string) $d ] = isset( $me[ (string) $d ] ) ? 1 : 0; } } foreach ( $me as $d => $x ) { $mx[ $d ] = 1; }
	// Zyklusphase und Traumerinnerung bzw. Klarträume (nur mit eingetragenem Zyklus)
	if ( function_exists( 'mxtb_phase' ) && function_exists( 'mxtb_set' ) && function_exists( 'mxtb_phasen' ) && (int) $uid === (int) get_current_user_id() ) {
		$zs2 = (array) mxtb_set();
		if ( ! empty( $zs2['zyk'] ) ) {
			$ph = array(); $alle = array(); $pn = (array) mxtb_phasen();
			foreach ( $er as $d => $v ) { $p = mxtb_phase( $d, $zs2 ); if ( is_array( $p ) && ! empty( $p['phase'] ) ) { $ph[ (string) $p['phase'] ][ $d ] = 1; $alle[ $d ] = 1; } }
			foreach ( array( array( $er, 'erinnerst du dich öfter an Träume', 'Traum erinnert', 0 ), array( $kl, 'hast du öfter einen Klartraum', 'Klartraum', 2 ) ) as $y ) {
				$erg = array_intersect_key( $y[0], $alle ); if ( array_sum( $erg ) < $y[3] ) { continue; } $best = null;
				foreach ( $ph as $k => $set ) { $r = mxfn_zus_q( $set, $erg, 0 ); if ( ! $r ) { continue; } $df = $pz( array( $r[0], $r[1] ) ) - $pz( array( $r[2], $r[3] ) ); if ( $df >= 20 && ( null === $best || $df > $best[0] ) ) { $best = array( $df, $k, $r ); } }
				if ( $best ) { $o[] = array( 'b' => array( 'logbuch', 'nacht' ), 't' => 'In der Zyklusphase „' . ( $pn[ $best[1] ] ?? $best[1] ) . '“ ' . $y[1], 's' => $y[2] . ' in ' . $best[2][0] . ' von ' . $best[2][1] . ' Nächten, sonst in ' . $best[2][2] . ' von ' . $best[2][3], 'w' => min( 1, $best[0] / 100 ) ); }
			}
			// Zyklusphase, in der du am häufigsten einen Trigger hast
			if ( array_sum( $trd ) >= 3 ) {
				$pm3 = array(); $pa3 = array(); foreach ( $trd as $d => $v ) { $p = mxtb_phase( $d, $zs2 ); if ( is_array( $p ) && ! empty( $p['phase'] ) ) { $pm3[ (string) $p['phase'] ][ $d ] = 1; $pa3[ $d ] = $v; } } $best = null;
				foreach ( $pm3 as $k => $set ) { $r = mxfn_zus_q( $set, $pa3, 0 ); if ( ! $r ) { continue; } $df = $pz( array( $r[0], $r[1] ) ) - $pz( array( $r[2], $r[3] ) ); if ( $df >= 20 && ( null === $best || $df > $best[0] ) ) { $best = array( $df, $k, $r ); } }
				if ( $best ) { $o[] = array( 'b' => array( 'logbuch', 'selbst' ), 't' => 'In der Zyklusphase „' . ( $pn[ $best[1] ] ?? $best[1] ) . '“ hast du öfter einen Trigger', 's' => 'Trigger an ' . $best[2][0] . ' von ' . $best[2][1] . ' Tagen, sonst an ' . $best[2][2] . ' von ' . $best[2][3], 'w' => min( 1, $best[0] / 100 ) ); }
			}
			// Zyklusphase, in der dir am häufigsten etwas an der Realität auffällt
			if ( array_sum( $mx ) >= 3 ) {
				$pm2 = array(); $pa2 = array(); foreach ( $mx as $d => $v ) { $p = mxtb_phase( $d, $zs2 ); if ( is_array( $p ) && ! empty( $p['phase'] ) ) { $pm2[ (string) $p['phase'] ][ $d ] = 1; $pa2[ $d ] = $v; } } $best = null;
				foreach ( $pm2 as $k => $set ) { $r = mxfn_zus_q( $set, $pa2, 0 ); if ( ! $r ) { continue; } $df = $pz( array( $r[0], $r[1] ) ) - $pz( array( $r[2], $r[3] ) ); if ( $df >= 20 && ( null === $best || $df > $best[0] ) ) { $best = array( $df, $k, $r ); } }
				if ( $best ) { $o[] = array( 'b' => array( 'logbuch', 'matrix' ), 't' => 'In der Zyklusphase „' . ( $pn[ $best[1] ] ?? $best[1] ) . '“ fällt dir öfter etwas an der Realität auf', 's' => 'Eintrag in Matrix & Realität an ' . $best[2][0] . ' von ' . $best[2][1] . ' Tagen, sonst an ' . $best[2][2] . ' von ' . $best[2][3], 'w' => min( 1, $best[0] / 100 ) ); }
			}
			// Zyklusphase und Stress im Moment: die Phase mit dem höchsten Schnitt
			if ( $mom ) {
				$pm = array(); $pa = array(); foreach ( $mom as $d => $x ) { $p = mxtb_phase( $d, $zs2 ); if ( is_array( $p ) && ! empty( $p['phase'] ) ) { $pm[ (string) $p['phase'] ][ $d ] = 1; $pa[ $d ] = $x; } } $best = null;
				foreach ( $pm as $k => $set ) { $r = mxfn_zus_mw( $set, $pa ); if ( $r && $r[0] - $r[2] >= 0.8 && ( null === $best || $r[0] - $r[2] > $best[0] ) ) { $best = array( $r[0] - $r[2], $k, $r ); } }
				if ( $best ) { $o[] = array( 'b' => array( 'logbuch', 'ruhepol' ), 't' => 'In der Zyklusphase „' . ( $pn[ $best[1] ] ?? $best[1] ) . '“ ist dein Stress im Moment am höchsten', 's' => 'Stress im Moment ' . mxfn_komma( $best[2][0] ) . ' gegen ' . mxfn_komma( $best[2][2] ) . ' (von 10) · ' . $best[2][1] . ' Tage in dieser Phase, ' . $best[2][3] . ' sonst', 'w' => min( 1, $best[0] / 4 ) ); }
			}
		}
	}
	// Reality Checks und Matrix & Realität: nur an Tagen, an denen du überhaupt aktiv warst
	if ( array_sum( $mx ) >= 3 ) { $qu( $rc, $mx, 0, array( 'zaehler', 'matrix' ), 'An Tagen mit Reality Checks fällt dir öfter etwas an der Realität auf', 'Eintrag in Matrix & Realität', '', 'Tagen' ); }
	// Meine Zähler (1.495.0): Intention für die Nacht, bewusste Momente, Dankbarkeit, tragender Satz
	$mta = function ( $key ) use ( $uid, $von ) { $s = array(); $m = get_user_meta( $uid, $key, true ); foreach ( is_array( $m ) ? $m : array() as $d => $n ) { if ( (int) $n > 0 && (string) $d >= $von ) { $s[ (string) $d ] = 1; } } return $s; };
	$int = $mta( 'mxmr_iw' ); $bew = $zs( 'bewusst' ); $dank = $zs( 'dankbarkeit' ); $satz = $mta( 'mxen_satz_v' );
	// Matrix & Realität (1.506.0): in welchem Zustand dir etwas auffällt, und was es begünstigt
	if ( array_sum( $mx ) >= 3 ) {
		$mxe = 'Eintrag in Matrix & Realität'; $schl = array(); foreach ( $sl as $d => $v ) { if ( $v <= 2 ) { $schl[ $d ] = 1; } }
		$qu( $schl, array_intersect_key( $mx, $sl ), 0, array( 'logbuch', 'matrix' ), 'Nach schlechtem Schlaf fällt dir öfter etwas an der Realität auf', $mxe, 'Nach gutem Schlaf fällt dir öfter etwas an der Realität auf', 'Tagen' );
		$tr2 = array(); foreach ( mxfn_logbuch( $uid ) as $d => $x ) { if ( is_array( $x ) && ! empty( $x['trig'] ) && (string) $d >= $von ) { $tr2[ (string) $d ] = 1; } }
		$qu( $tr2, $mx, 0, array( 'selbst', 'matrix' ), 'An Tagen mit Trigger fällt dir öfter etwas an der Realität auf', $mxe, '', 'Tagen' );
		$qu( $med, $mx, 0, array( 'relax', 'matrix' ), 'An Tagen mit Meditation fällt dir öfter etwas an der Realität auf', $mxe, '', 'Tagen' );
		$qu( $atm, $mx, 0, array( 'relax', 'matrix' ), 'An Tagen mit Atemübung fällt dir öfter etwas an der Realität auf', $mxe, '', 'Tagen' );
		$qu( $bew, $mx, 0, array( 'zaehler', 'matrix' ), 'An Tagen, an denen du bewusst wirst und es zählst, fällt dir öfter etwas an der Realität auf', $mxe, '', 'Tagen' );
		$nk = array(); foreach ( $kh as $d => $v ) { if ( $v ) { $nk[ $d ] = 1; } }
		$qu( $nk, $mx, 0, array( 'nacht', 'matrix' ), 'Nach einer Nacht mit Klartraum, Astralreise oder hypnagogem Erlebnis fällt dir am Tag öfter etwas an der Realität auf', $mxe, '', 'Tagen' );
		$mw( $me, array( 'matrix', 'logbuch' ), 'An Tagen mit Eintrag in Matrix & Realität ist deine Stimmung höher' );
		$mw( $me, array( 'matrix', 'logbuch' ), 'An Tagen mit Eintrag in Matrix & Realität ist deine Stimmung niedriger', array( 'inv' => 1 ) );
		$mw( $me, array( 'matrix', 'logbuch' ), 'An Tagen mit Eintrag in Matrix & Realität ist deine Energie höher', array( 'w' => $en, 'was' => 'Energie' ) );
		$mw( $me, array( 'matrix', 'logbuch' ), 'An Tagen mit Eintrag in Matrix & Realität ist deine Energie niedriger', array( 'w' => $en, 'was' => 'Energie', 'inv' => 1 ) );
	}
	if ( array_sum( $kl ) >= 2 ) { $qu( $mt, $kl, 1, array( 'matrix', 'nacht' ), 'Nach Tagen mit Traumzeichen im Alltag hast du öfter einen Klartraum', 'Klartraum' ); }
	$qu( $int, $er, 1, array( 'zaehler', 'nacht' ), 'Nach Tagen, an denen du deine Intention wiederholst, erinnerst du dich öfter an Träume', 'Traum erinnert' );
	if ( array_sum( $kl ) >= 2 ) { $qu( $int, $kl, 1, array( 'zaehler', 'nacht' ), 'Nach Tagen, an denen du deine Intention wiederholst, hast du öfter einen Klartraum', 'Klartraum' ); }
	$mw( $bew, array( 'zaehler', 'logbuch' ), 'An Tagen, an denen du bewusst wirst und es zählst, ist deine Stimmung höher' );
	$mw( $dank, array( 'zaehler', 'logbuch' ), 'An Tagen mit Dankbarkeit ist deine Stimmung höher' );
	$dn = array(); foreach ( $dank as $d => $x ) { $dn[ mxfn_plus( $d, 1 ) ] = 1; }
	$mw( $dn, array( 'zaehler', 'logbuch' ), 'Am Tag nach Dankbarkeit ist deine Stimmung höher' );
	$mw( $satz, array( 'zaehler', 'logbuch' ), 'An Tagen, an denen du deinen tragenden Satz sprichst, ist deine Stimmung höher' );
	// Selbsterkenntnis (1.507.0): was das bewusste Wählen begünstigt, was Trigger häufiger oder seltener macht, wie es dir mit einem Aspekt am Steuer geht
	if ( array_sum( $gw ) >= 3 ) {
		$bg = 'Bewusst gewählt';
		$qu( $bew, $gw, 0, array( 'zaehler', 'selbst' ), 'An Tagen, an denen du bewusst wirst und es zählst, wählst du öfter bewusst, wer am Steuer ist', $bg, '', 'Tagen' );
		$qu( $med, $gw, 0, array( 'relax', 'selbst' ), 'An Tagen mit Meditation wählst du öfter bewusst, wer am Steuer ist', $bg, '', 'Tagen' );
		$qu( $atm, $gw, 0, array( 'relax', 'selbst' ), 'An Tagen mit Atemübung wählst du öfter bewusst, wer am Steuer ist', $bg, '', 'Tagen' );
		$qu( $gut, array_intersect_key( $gw, $sl ), 0, array( 'logbuch', 'selbst' ), 'Nach gutem Schlaf wählst du öfter bewusst, wer am Steuer ist', $bg, '', 'Tagen' );
		$bt = array(); foreach ( $gw as $d => $v ) { if ( $v ) { $bt[ $d ] = 1; } }
		$qu( $bt, $er, 1, array( 'selbst', 'nacht' ), 'Nach Tagen, an denen du bewusst gewählt hast, wer am Steuer ist, erinnerst du dich öfter an Träume', 'Traum erinnert' );
		if ( array_sum( $kl ) >= 2 ) { $qu( $bt, $kl, 1, array( 'selbst', 'nacht' ), 'Nach Tagen, an denen du bewusst gewählt hast, wer am Steuer ist, hast du öfter einen Klartraum', 'Klartraum' ); }
	}
	if ( array_sum( $trd ) >= 3 ) {
		$schl2 = array(); foreach ( $sl as $d => $v ) { if ( $v <= 2 ) { $schl2[ $d ] = 1; } }
		$qu( $schl2, array_intersect_key( $trd, $sl ), 0, array( 'logbuch', 'selbst' ), 'Nach schlechtem Schlaf hast du öfter einen Trigger', 'Trigger', '', 'Tagen' );
		$r = $rp ? mxfn_zus_q( $rp, $trd, 0 ) : null; // seltener ist hier das Gute
		if ( $r && $pz( array( $r[2], $r[3] ) ) - $pz( array( $r[0], $r[1] ) ) >= 20 ) { $o[] = array( 'b' => array( 'ruhepol', 'selbst' ), 't' => 'An Tagen mit einer Ruhepol-Übung hast du seltener einen Trigger', 's' => 'Trigger an ' . $r[0] . ' von ' . $r[1] . ' Tagen, sonst an ' . $r[2] . ' von ' . $r[3], 'w' => min( 1, ( $pz( array( $r[2], $r[3] ) ) - $pz( array( $r[0], $r[1] ) ) ) / 100 ) ); }
	}
	uasort( $asd, function ( $p, $q ) { return count( $q ) - count( $p ); } );
	foreach ( array_slice( $asd, 0, 3, true ) as $an => $set ) {
		$nm = 'Beobachter' === $an ? 'dem Beobachter' : '„' . $an . '“'; $bb = array( 'selbst', 'logbuch' );
		$mw( $set, $bb, 'An Tagen mit ' . $nm . ' am Steuer ist deine Stimmung höher' ); $mw( $set, $bb, 'An Tagen mit ' . $nm . ' am Steuer ist deine Stimmung niedriger', array( 'inv' => 1 ) );
		$mw( $set, $bb, 'An Tagen mit ' . $nm . ' am Steuer ist deine Energie höher', array( 'w' => $en, 'was' => 'Energie' ) ); $mw( $set, $bb, 'An Tagen mit ' . $nm . ' am Steuer ist deine Energie niedriger', array( 'w' => $en, 'was' => 'Energie', 'inv' => 1 ) );
	}
	// Ernährung (1.511.0): Eiweißziel und Energie, ungesunde Kohlenhydrate bzw. Histamin und der Schlaf danach, schlechter Schlaf und ungesunde Kohlenhydrate, Zyklusphase mit den meisten Histamin-Reaktionen
	$eb = array( 'essen', 'logbuch' ); $epr = array(); $exu = array(); $exn = array(); $ehn = array(); $ehi = array(); $ess = array(); $eph = array();
	foreach ( mxfn_gs_daten( $uid ) as $d => $t ) {
		$d = (string) $d; if ( $d < $von || empty( $t['essen'] ) ) { continue; } $ess[ $d ] = 1; $exu[ $d ] = empty( $t['xu'] ) ? 0 : 1; $ehi[ $d ] = empty( $t['hist'] ) ? 0 : 1; if ( true === ( $t['prg'] ?? null ) ) { $epr[ $d ] = 1; }
		if ( ! empty( $t['xu'] ) ) { $exn[ mxfn_plus( $d, 1 ) ] = 1; } if ( ! empty( $t['hist'] ) ) { $ehn[ mxfn_plus( $d, 1 ) ] = 1; } if ( ! empty( $t['phase'] ) ) { $eph[ (string) $t['phase'] ][ $d ] = 1; }
	}
	if ( $ess ) {
		$sln = array(); foreach ( $sl as $d => $v ) { if ( isset( $ess[ mxfn_plus( $d, -1 ) ] ) ) { $sln[ $d ] = $v; } } // Schlaf nur nach Tagen, an denen Essen eingetragen war
		$mw( $epr, $eb, 'An Tagen mit erreichtem Eiweißziel ist deine Energie höher', array( 'w' => array_intersect_key( $en, $ess ), 'was' => 'Energie' ) );
		$mw( $exn, $eb, 'Nach Tagen mit ungesunden Kohlenhydraten schläfst du schlechter', array( 'w' => $sln, 'was' => 'Schlaf', 'inv' => 1 ) );
		$mw( $ehn, $eb, 'Nach Tagen mit Histamin-Reaktion schläfst du schlechter', array( 'w' => $sln, 'was' => 'Schlaf', 'inv' => 1 ) );
		$sls = array(); foreach ( $sl as $d => $v ) { if ( $v <= 2 ) { $sls[ $d ] = 1; } }
		if ( array_sum( $exu ) >= 3 ) { $qu( $sls, array_intersect_key( $exu, $sl ), 0, array( 'logbuch', 'essen' ), 'Nach schlechtem Schlaf isst du öfter ungesunde Kohlenhydrate', 'Ungesunde Kohlenhydrate', '', 'Tagen' ); }
		if ( array_sum( $ehi ) >= 3 && function_exists( 'mxtb_phasen' ) ) {
			$pn4 = (array) mxtb_phasen(); $best = null;
			foreach ( $eph as $k => $set ) { $r = mxfn_zus_q( $set, $ehi, 0 ); if ( ! $r ) { continue; } $df = $pz( array( $r[0], $r[1] ) ) - $pz( array( $r[2], $r[3] ) ); if ( $df >= 20 && ( null === $best || $df > $best[0] ) ) { $best = array( $df, $k, $r ); } }
			if ( $best ) { $o[] = array( 'b' => $eb, 't' => 'In der Zyklusphase „' . ( $pn4[ $best[1] ] ?? $best[1] ) . '“ hast du öfter eine Histamin-Reaktion', 's' => 'Histamin-Reaktion an ' . $best[2][0] . ' von ' . $best[2][1] . ' Tagen, sonst an ' . $best[2][2] . ' von ' . $best[2][3], 'w' => min( 1, $best[0] / 100 ) ); }
		}
	}
	// Logbuch (1.509.0): Wochenende und Stimmung, Sport und der Schlaf danach, guter Schlaf und Energie bzw. Körpergefühl, Beziehung und Stimmung
	$lgb = array( 'logbuch', 'logbuch' ); $wen2 = array(); foreach ( $st as $d => $v ) { if ( (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) ) >= 6 ) { $wen2[ $d ] = 1; } }
	$mw( $wen2, $lgb, 'Am Wochenende ist deine Stimmung höher' ); $mw( $wen2, $lgb, 'Unter der Woche ist deine Stimmung höher', array( 'inv' => 1 ) );
	$spn = array(); $kg = array(); $bzg = array();
	foreach ( mxfn_logbuch( $uid ) as $d => $x ) {
		$d = (string) $d; if ( ! is_array( $x ) || $d < $von ) { continue; } $f = (array) ( $x['f'] ?? array() ); if ( ! empty( $f['sp_m'] ) ) { $spn[ mxfn_plus( $d, 1 ) ] = 1; } $a1 = array(); $a2 = array();
		foreach ( array( '', '_morgen', '_mittag', '_abend' ) as $zt ) { $v = (float) ( is_scalar( $f[ 'ko_gesamt' . $zt ] ?? null ) ? $f[ 'ko_gesamt' . $zt ] : 0 ); if ( $v > 0 ) { $a1[] = $v; } $v = (float) ( is_scalar( $f[ 'be_stim' . $zt ] ?? null ) ? $f[ 'be_stim' . $zt ] : 0 ); if ( $v > 0 ) { $a2[] = $v; } }
		if ( $a1 ) { $kg[ $d ] = array_sum( $a1 ) / count( $a1 ); } if ( $a2 && array_sum( $a2 ) / count( $a2 ) >= 4 ) { $bzg[ $d ] = 1; }
	}
	$mw( $spn, $lgb, 'Nach Tagen mit Sport schläfst du besser', array( 'w' => $sl, 'was' => 'Schlaf' ) );
	$mw( $gut, $lgb, 'Nach gutem Schlaf ist deine Energie höher', array( 'w' => array_intersect_key( $en, $sl ), 'was' => 'Energie' ) );
	$mw( $gut, $lgb, 'Nach gutem Schlaf ist dein Körpergefühl besser', array( 'w' => array_intersect_key( $kg, $sl ), 'was' => 'Körpergefühl' ) );
	$mw( $bzg, $lgb, 'An Tagen mit guter Beziehung ist deine Stimmung höher' );
	// Meine Woche (1.508.0): Wochenende, viele Bereiche an einem Tag, und wie viel von der Liste in „Mein Tag“ nach gutem Schlaf erledigt ist
	$at = function_exists( 'mxtg_aktive_tage' ) ? (array) mxtg_aktive_tage( $uid ) : array();
	if ( $at ) {
		$tg = array_keys( $at ); sort( $tg ); $ab = max( $von, (string) $tg[0] ); $ad = array(); $wen = array();
		for ( $d = $ab; $d <= $heute; $d = mxfn_plus( $d, 1 ) ) { $ad[ $d ] = empty( $at[ $d ] ) ? 0 : 1; if ( (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) ) >= 6 ) { $wen[ $d ] = 1; } }
		$qu( $wen, $ad, 0, array( 'tag' ), 'Am Wochenende bist du öfter aktiv', 'Aktiv', 'Unter der Woche bist du öfter aktiv', 'Tagen' );
		$jt = array(); foreach ( $a as $k => $set ) { foreach ( (array) $set as $d => $x ) { $jt[ (string) $d ] = ( $jt[ (string) $d ] ?? 0 ) + 1; } }
		$viel = array(); foreach ( $jt as $d => $n ) { if ( $n >= 3 ) { $viel[ $d ] = 1; } } $v60 = mxfn_plus( $heute, -59 ); $st60 = array(); foreach ( $st as $d => $v ) { if ( $d >= $v60 ) { $st60[ $d ] = $v; } }
		$mw( $viel, array( 'tag', 'logbuch' ), 'An Tagen mit drei oder mehr Bereichen ist deine Stimmung höher', array( 'w' => $st60 ) );
		$tm = get_user_meta( $uid, 'mxfn_tg', true ); $eq = array();
		foreach ( is_array( $tm ) ? $tm : array() as $d => $t ) { $d = (string) $d; if ( $d === $heute || ! is_array( $t ) || ! $t || ! isset( $sl[ $d ] ) ) { continue; } $e = 0; foreach ( $t as $x ) { if ( ! empty( $x[1] ) ) { $e++; } } $eq[ $d ] = round( 100 * $e / count( $t ) ); }
		$mw( $gut, array( 'tag', 'logbuch' ), 'Nach gutem Schlaf erledigst du mehr von deiner Liste in „Mein Tag“', array( 'w' => $eq, 'was' => 'Erledigt', 'ein' => ' %', 'min' => 10 ) );
	}
	usort( $o, function ( $p, $q ) { return $q['w'] <=> $p['w']; } );
	return $c[ $uid ] = $o;
}
// Die Zusammenhänge eines Bereichs als Liste
function mxfn_zus_html( $uid, $k ) {
	$z = ''; foreach ( mxfn_zus( $uid ) as $x ) { if ( in_array( $k, $x['b'], true ) ) { $z .= '<li><b>' . esc_html( $x['t'] ) . '</b><small>' . esc_html( $x['s'] ) . '</small></li>'; } }
	return '' === $z ? '' : mxfn_s( 'Mit anderen Bereichen', '<ul class="mxfn-gs gut">' . $z . '</ul>', 'Auffälligkeiten aus deinen Einträgen der letzten 90 Tage. Hier steht nur, was sich deutlich zeigt.' );
}

// ---------------------------------------------------------------------------
// Die Kacheln: Meine Bereiche (mit Kennzahl) und Dranbleiben
// ---------------------------------------------------------------------------
function mxfn_blick( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$o = array( 'serie' => 0, 'tage' => 0, 'level' => 0, 'lname' => '', 'woche' => 0, 'wmax' => 0 );
	if ( function_exists( 'mxtg_serie' ) ) { $o['serie'] = (int) mxtg_serie( $uid ); }
	if ( function_exists( 'mxtg_aktive_tage' ) ) { $o['tage'] = count( (array) mxtg_aktive_tage( $uid ) ); }
	if ( function_exists( 'mxtg_werte' ) && function_exists( 'mxtg_level' ) ) { $w = mxtg_werte( $uid ); $lv = mxtg_level( $w['punkte'] ); $o['level'] = (int) $lv['nr']; $o['lname'] = (string) $lv['name']; $o['w'] = $w; $o['lv'] = $lv; }
	if ( function_exists( 'mxco_stand' ) && function_exists( 'mxco_weeks' ) ) { $o['woche'] = count( (array) mxco_stand( $uid ) ); $o['wmax'] = count( (array) mxco_weeks() ); }
	return $c[ $uid ] = $o;
}
// Welche Kacheln es gibt: Schlüssel => array( Symbol, Name, Zeile, Farbe, Gruppe ). Gruppe: w = Meine Woche, b = Meine Bereiche, d = Dranbleiben
function mxfn_kacheln( $uid ) {
	$b = mxfn_blick( $uid ); $k = array();
	$k['tag'] = array( '☀️', 'Meine Woche', 'Serie, aktive Tage, was offen bleibt', '#d07a2c', 'w' );
	if ( function_exists( 'mxln_weg' ) || function_exists( 'mxtb_muster' ) ) { $k['logbuch'] = array( '📓', 'Logbuch', 'Stimmung, was dir guttut', '#2f9d6e', 'b' ); }
	if ( function_exists( 'mxlm_rechne' ) && function_exists( 'mxtb_ein' ) && mxtb_ein( 'ernaehrung' ) ) { $k['essen'] = array( '🥗', 'Ernährung', 'Nährwerte, was zu kurz kommt', '#b5533c', 'b' ); }
	if ( function_exists( 'mxbn_weg' ) && function_exists( 'mxbo_alle' ) ) { $k['selbst'] = array( '🪞', 'Selbsterkenntnis', 'Aspekte, Trigger, Glaubenssätze', '#c2578a', 'b' ); }
	if ( function_exists( 'mxbn_rs_ueb' ) && function_exists( 'mxbo_alle' ) ) { $k['matrix'] = array( '🌐', 'Matrix & Realität', 'Reality Switch, deine Muster', '#2f7fb8', 'b' ); }
	if ( function_exists( 'mxnn_weg' ) || function_exists( 'mxnl_kurve_html' ) ) { $k['nacht'] = array( '🌙', 'Nachtlabor', 'Dein Fokus, Träume, was wirkt', '#2f47a8', 'b' ); }
	if ( function_exists( 'mxat_bolt' ) || function_exists( 'mxz_summen' ) ) { $k['relax'] = array( '🌬', 'Relax & Atmen', 'Atmen, Meditation, BOLT', '#b8921c', 'b' ); }
	if ( function_exists( 'mxz_liste' ) && function_exists( 'mxz_stand' ) ) { $k['zaehler'] = array( '🔢', 'Meine Zähler', 'Reality Check, Intention, Satz', '#9c3d54', 'b' ); }
	if ( function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_daten' ) && mxst_daten( $uid ) ) { $k['ruhepol'] = array( '🌿', 'Ruhepol', 'Wert, Serien, Verlauf', '#5f7f8f', 'b' ); }
	if ( function_exists( 'mxtg_werte' ) ) { $k['level'] = array( '⭐', 'Level & Abzeichen', $b['level'] ? 'Level ' . $b['level'] . ' · ' . $b['lname'] : 'Punkte und Abzeichen', '#8c6b4f', 'd' ); }
	if ( function_exists( 'mxco_weeks' ) ) { $k['woche'] = array( '📅', '52 Wochen', $b['woche'] ? 'Woche ' . $b['woche'] . ' von ' . $b['wmax'] : 'Noch nicht gestartet', '#008f8c', 'd' ); }
	if ( function_exists( 'mxacd_bereiche' ) && function_exists( 'mxacd_erledigt' ) && ( ! function_exists( 'mxacd_sichtbar' ) || mxacd_sichtbar() ) ) { $as = mxfn_academy_stand( $uid ); $k['academy'] = array( '🎓', 'Academy', $as['t'] ? $as['n'] . ' von ' . $as['t'] . ' Lektionen' : 'Dein Lernfortschritt', '#1d5d7a', 'd' ); }
	if ( function_exists( 'mxtg_ch_kachel_html' ) ) { $cs = null; try { $cs = mxfn_challenge_stand( $uid ); } catch ( \Throwable $e ) { $cs = null; } $k['challenge'] = array( '🤝', 'Challenge der Woche', $cs ? (int) $cs['s']['pct'] . ' % · ' . ( $cs['rest'] > 0 ? 'noch ' . $cs['rest'] . ( 1 === $cs['rest'] ? ' Tag' : ' Tage' ) : 'letzter Tag' ) : 'Das gemeinsame Ziel', '#6d8f2f', 'd' ); }
	return $k;
}
// Alte Links (k=stat, k=reise, k=bereiche …) landen bei der neuen Karte
function mxfn_alias( $k ) {
	$m = array( 'stat' => 'tag', 'bereiche' => 'tag', 'reise' => 'level', 'dank' => 'logbuch', 'beobachter' => 'selbst', 'traum' => 'nacht', 'uebungen' => 'zaehler', 'atmen' => 'relax' );
	return $m[ $k ] ?? $k;
}
// Die eine Zahl je Bereich, die außen auf der Kachel steht: array( Wert, Beschriftung, Richtung (up, dn, eq oder leer), schon begonnen )
// Verglichen werden immer die letzten 30 Tage mit den 30 Tagen davor.
function mxfn_kenn( $uid, $nur = null ) {
	static $c = array(); $ck = $uid . '|' . ( is_array( $nur ) ? implode( ',', $nur ) : '*' ); if ( isset( $c[ $ck ] ) ) { return $c[ $ck ]; } if ( isset( $c[ $uid . '|*' ] ) ) { return $c[ $uid . '|*' ]; }
	$a = mxfn_aktiv( $uid ); $ks = mxfn_kacheln( $uid ); if ( is_array( $nur ) ) { $ks = array_intersect_key( $ks, array_flip( $nur ) ); } /* in den Bereichen wird nur die eigene Zahl gebraucht */ $h = mxfn_heute(); $v30 = mxfn_plus( $h, -29 ); $b60 = mxfn_plus( $h, -30 ); $v60 = mxfn_plus( $h, -59 ); $o = array();
	$tage = function ( $k ) use ( $a, $h, $v30, $b60, $v60 ) { return array( mxfn_in( $a[ $k ] ?? array(), $v30, $h ), mxfn_in( $a[ $k ] ?? array(), $v60, $b60 ) ); };
	$ri = function ( $j, $v ) { return (float) $j > (float) $v ? 'up' : ( (float) $j < (float) $v ? 'dn' : 'eq' ); };
	$tg = function ( $n ) { return (int) $n . ' / 30'; };
	if ( isset( $ks['logbuch'] ) ) {
		$lb = mxfn_logbuch( $uid ); $g = function_exists( 'mxtg_daten' ) ? (array) mxtg_daten( $uid ) : array(); $m1 = mxfn_logbuch_monat( $lb, $g, $v30, $h ); $m0 = mxfn_logbuch_monat( $lb, $g, $v60, $b60 ); $t = $tage( 'logbuch' ); $hat = $t[0] + $t[1] > 0;
		if ( ! $hat ) { foreach ( $lb as $x ) { if ( is_array( $x ) && ( ! empty( $x['st'] ) || ! empty( $x['tx'] ) || ! empty( $x['en'] ) ) ) { $hat = true; break; } } }
		$o['logbuch'] = null !== $m1['st'] ? array( mxfn_komma( $m1['st'] ), 'Stimmung (von 5)', null !== $m0['st'] ? $ri( $m1['st'], $m0['st'] ) : '', $hat ) : array( $tg( $t[0] ), 'Tage eingetragen', $ri( $t[0], $t[1] ), $hat );
	}
	if ( isset( $ks['essen'] ) ) { $t = $tage( 'essen' ); $hat = $t[0] + $t[1] > 0; if ( ! $hat ) { foreach ( mxfn_logbuch( $uid ) as $x ) { if ( is_array( $x ) && ! empty( $x['f']['ern_m'] ) ) { $hat = true; break; } } } $o['essen'] = array( $tg( $t[0] ), 'Tage eingetragen', $ri( $t[0], $t[1] ), $hat ); }
	$bo = array( 'a' => array( 0, 0, 0 ), 'm' => array( 0, 0, 0 ) );
	if ( function_exists( 'mxbo_alle' ) && ( isset( $ks['selbst'] ) || isset( $ks['matrix'] ) ) ) {
		foreach ( (array) mxbo_alle( $uid ) as $x ) {
			if ( ! is_array( $x ) || empty( $x['ts'] ) ) { continue; } $kk = (string) ( $x['k'] ?? '' ); $g = 'a' === $kk ? 'a' : ( in_array( $kk, array( 's', 't', 'b', 'r' ), true ) ? 'm' : '' ); if ( '' === $g ) { continue; }
			$d = wp_date( 'Y-m-d', (int) $x['ts'] ); $bo[ $g ][2]++; if ( $d >= $v30 ) { $bo[ $g ][0]++; } elseif ( $d >= $v60 ) { $bo[ $g ][1]++; }
		}
	}
	if ( isset( $ks['selbst'] ) ) { $t = $tage( 'selbst' ); $o['selbst'] = array( (string) $bo['a'][0], 'Wechsel in 30 Tagen', $ri( $bo['a'][0], $bo['a'][1] ), $bo['a'][2] > 0 || $t[0] + $t[1] > 0 ); }
	// Matrix & Realität zählt wie die Karte selbst (dieselbe Liste), damit Kachel und Karte dieselbe Zahl zeigen
	if ( isset( $ks['matrix'] ) && function_exists( 'mxbn_rs_ueb' ) ) { $rs = (array) mxbn_rs_ueb( $uid ); $t30 = strtotime( $v30 . ' 00:00:00' ); $t60 = strtotime( $v60 . ' 00:00:00' ); $bo['m'] = array( 0, 0, array_sum( array_map( 'intval', (array) ( $rs['n'] ?? array() ) ) ) ); foreach ( (array) ( $rs['l'] ?? array() ) as $x ) { $ts = (int) ( $x['ts'] ?? 0 ); if ( $ts >= $t30 ) { $bo['m'][0]++; } elseif ( $ts >= $t60 ) { $bo['m'][1]++; } } }
	if ( isset( $ks['matrix'] ) ) { $o['matrix'] = array( (string) $bo['m'][0], 1 === $bo['m'][0] ? 'Eintrag · 30 Tage' : 'Einträge · 30 Tage', $ri( $bo['m'][0], $bo['m'][1] ), $bo['m'][2] > 0 ); }
	if ( isset( $ks['nacht'] ) ) {
		$nt = mxfn_nacht_tage( $uid ); $m1 = mxfn_nacht_zr( $nt, $v30, $h ); $m0 = mxfn_nacht_zr( $nt, $v60, $b60 ); $hat = (bool) $nt;
		if ( ! $hat && function_exists( 'mxnn_weg' ) ) { $w = (array) mxnn_weg( $uid ); $hat = (int) ( $w['z']['er'] ?? 0 ) > 0; }
		$q1 = mxfn_nacht_q( $uid, $nt, $v30, $h ); $q0 = mxfn_nacht_q( $uid, $nt, $v60, $b60 ); // dieselbe Erinnerungsquote wie im Detail
		$o['nacht'] = null !== $q1 ? array( $q1 . ' %', 'Erinnerungsquote', null !== $q0 ? $ri( $q1, $q0 ) : '', $hat ) : array( '0', 'Träume · 30 Tage', $m0[2] ? 'dn' : '', $hat );
	}
	// Relax & Atmen: außen stehen die geübten Tage (seit 1.500.0, vorher der BOLT-Wert), damit Atmen, Meditation und BOLT gleich viel zählen
	if ( isset( $ks['relax'] ) ) { $t = $tage( 'relax' ); $o['relax'] = array( $tg( $t[0] ), 'Tage geübt', $ri( $t[0], $t[1] ), $t[0] + $t[1] > 0 || (bool) mxfn_bolt_tage( $uid ) ); }
	if ( isset( $ks['zaehler'] ) ) {
		$t = $tage( 'zaehler' ); $hat = $t[0] + $t[1] > 0;
		if ( ! $hat ) { foreach ( (array) mxz_liste() as $z ) { if ( empty( $z['pr'] ) && ! mxfn_ist_relax( $z ) ) { $s = (array) mxz_stand( $uid, $z ); if ( (int) ( $s['gesamt'] ?? 0 ) > 0 ) { $hat = true; break; } } } }
		$o['zaehler'] = array( $tg( $t[0] ), 'Tage gezählt', $ri( $t[0], $t[1] ), $hat );
	}
	if ( isset( $ks['ruhepol'] ) ) { $t = $tage( 'ruhepol' ); $o['ruhepol'] = array( $tg( $t[0] ), 'Tage geübt', $ri( $t[0], $t[1] ), true ); }
	return $c[ $ck ] = $o;
}
function mxfn_ri_html( $r ) { return 'up' === $r ? '<em class="up">▲</em>' : ( 'dn' === $r ? '<em class="dn">▼</em>' : '' ); }

// ---------------------------------------------------------------------------
// Meine Woche: steht oben auf der Seite und ist immer offen
// ---------------------------------------------------------------------------
// Bis zu drei Sätze, was diese Woche auffällt: array( Text, Karte )
function mxfn_woche_saetze( $uid ) {
	$a = mxfn_aktiv( $uid ); $ks = mxfn_kacheln( $uid ); $kn = mxfn_kenn( $uid ); $h = mxfn_heute(); $v7 = mxfn_plus( $h, -6 ); $b14 = mxfn_plus( $h, -7 ); $v14 = mxfn_plus( $h, -13 ); $o = array(); $kand = array();
	// 1. Was diese Woche am deutlichsten mehr war
	foreach ( $a as $k => $set ) {
		if ( ! isset( $ks[ $k ] ) || 'b' !== $ks[ $k ][4] ) { continue; }
		if ( 'nacht' === $k ) { $nt = mxfn_nacht_tage( $uid ); $j = mxfn_nacht_zr( $nt, $v7, $h )[2]; $v = mxfn_nacht_zr( $nt, $v14, $b14 )[2]; $txt = $j . ( 1 === $j ? ' Traum erinnert' : ' Träume erinnert' ); }
		else { $j = mxfn_in( $set, $v7, $h ); $v = mxfn_in( $set, $v14, $b14 ); $txt = $ks[ $k ][1] . ': an ' . $j . ( 1 === $j ? ' Tag' : ' Tagen' ) . ' aktiv'; }
		if ( $j > 0 ) { $kand[] = array( $j - $v, $j, $txt . ( $j > $v ? ', ' . ( $j - $v ) . ' mehr als letzte Woche' : ( $j < $v ? ', ' . ( $v - $j ) . ' weniger als letzte Woche' : ', wie letzte Woche' ) ), $k ); }
	}
	usort( $kand, function ( $p, $q ) { return ( $q[0] <=> $p[0] ) ?: ( $q[1] <=> $p[1] ); } );
	if ( $kand ) { $o[] = array( $kand[0][2], $kand[0][3] ); }
	// 2. Der deutlichste Zusammenhang
	$z = mxfn_zus( $uid ); if ( $z ) { $o[] = array( $z[0]['t'], $z[0]['b'][1] ); }
	// 3. Ein Bereich, der gerade eingeschlafen ist (7 bis 30 Tage ohne Eintrag)
	$ruht = null;
	foreach ( $a as $k => $set ) {
		if ( ! isset( $ks[ $k ] ) || 'b' !== $ks[ $k ][4] || ! $set || empty( $kn[ $k ][3] ) ) { continue; } $l = max( array_map( 'strval', array_keys( $set ) ) ); if ( $l > $h ) { continue; }
		$n = (int) round( ( strtotime( $h . ' 12:00:00 UTC' ) - strtotime( $l . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ); if ( $n >= 7 && $n <= 30 && ( null === $ruht || $n < $ruht[0] ) ) { $ruht = array( $n, $k ); }
	}
	if ( $ruht ) { $o[] = array( $ks[ $ruht[1] ][1] . ': seit ' . $ruht[0] . ' Tagen kein Eintrag', $ruht[1] ); }
	elseif ( count( $kand ) > 1 ) { $o[] = array( $kand[1][2], $kand[1][3] ); }
	return array_slice( $o, 0, 3 );
}
function mxfn_woche_html( $uid ) {
	$b = mxfn_blick( $uid ); $ks = mxfn_kacheln( $uid ); $heute = mxfn_heute(); $akt = function_exists( 'mxtg_aktive_tage' ) ? (array) mxtg_aktive_tage( $uid ) : array(); $pk = ''; $a7 = 0;
	for ( $i = 6; $i >= 0; $i-- ) { $t = mxfn_plus( $heute, -$i ); $an = ! empty( $akt[ $t ] ); if ( $an ) { $a7++; } $pk .= '<span class="' . ( $t === $heute ? 'h' : '' ) . ( $an ? ' an' : '' ) . '"><i>' . ( $an ? '✓' : '' ) . '</i><small>' . esc_html( mxfn_wtag( $t ) ) . '</small></span>'; }
	$sz = '';
	if ( $akt ) { foreach ( mxfn_woche_saetze( $uid ) as $x ) { $sz .= '<li><button type="button" data-geh="' . esc_attr( $x[1] ) . '"><span>' . esc_html( $x[0] ) . '</span><i aria-hidden="true">›</i></button></li>'; } }
	else { $sz = '<li class="leer">Mach heute deinen ersten Eintrag, zum Beispiel in „Mein Tag“. Dann steht hier, was bei dir auffällt.</li>'; }
	$x = $ks['tag'];
	return '<div class="mxfn-mw" style="--c:' . esc_attr( $x[3] ) . ';--p:' . esc_attr( mxfn_hell( $x[3] ) ) . '"><span class="mxfn-bt">Meine Woche</span>'
		. '<div class="mxfn-mwa"><p class="mxfn-ser"><b>🔥 ' . (int) $b['serie'] . '</b><span>' . ( 1 === (int) $b['serie'] ? 'Tag in Folge' : 'Tage in Folge' ) . ' · ' . $a7 . ' von 7 aktiv</span></p><div class="mxfn-7">' . $pk . '</div></div>'
		. '<div class="mxfn-mwb"><ul class="mxfn-auf">' . $sz . '</ul>'
		. '<button type="button" class="mxfn-k mxfn-mehr" data-k="tag" data-t="' . esc_attr( $x[0] . ' ' . $x[1] ) . '" style="--c:' . esc_attr( $x[3] ) . ';--p:' . esc_attr( mxfn_hell( $x[3] ) ) . '" aria-haspopup="dialog">Mehr zu meiner Woche <span aria-hidden="true">›</span></button></div></div>';
}

// ---------------------------------------------------------------------------
// Die Karten. Jede Karte ist gleich aufgebaut: ein Satz, höchstens drei Zahlen, die wichtigste Grafik,
// dann die Reiter „Zusammenhänge“ und „Alles im Detail“. Verglichen werden die letzten 30 Tage mit den 30 davor.
// ---------------------------------------------------------------------------
// Baut eine Karte: satz, z (Zahlen), u (Überblick), zus (Zusammenhänge), det (Alles im Detail)
function mxfn_bau( $a ) {
	$er = function ( $k ) use ( $a ) { return ! empty( $a[ $k ] ) && is_array( $a[ $k ] ) ? '<p class="mxfb-erkl"><b>' . esc_html( (string) $a[ $k ][0] ) . '</b> ' . esc_html( (string) $a[ $k ][1] ) . '</p>' : ''; };
	$u = $er( 'e_u' ) . (string) ( $a['oben'] ?? '' ) . ( ! empty( $a['satz'] ) ? '<p class="mxfn-satz">' . esc_html( (string) $a['satz'] ) . '</p>' : '' ) . ( ! empty( $a['z'] ) ? str_replace( 'class="mxfn-z ', 'class="mxfn-z drei ', mxfn_z( array_slice( array_values( array_filter( $a['z'] ) ), 0, 3 ) ) ) : '' ) . (string) ( $a['u'] ?? '' );
	$t = array( 'u' => array( 'Überblick', $u ) );
	if ( ! empty( $a['weg'] ) ) { $t['w'] = array( 'Mein Weg', '<div class="mxfn-weg" data-mxwgp="1"><p class="mxfb-erkl">Lädt …</p><p class="mxfb-erkl"><a href="' . esc_url( function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) : home_url( '/community/' ) ) . '">Mein Weg in der Selbsterkenntnis öffnen ›</a></p></div>' ); } // Mein Weg: Kurve vom Mitspieler zum Beobachter (wird per Skript der Selbsterkenntnis gefüllt)
	if ( '' !== trim( (string) ( $a['zus'] ?? '' ) ) ) { $t['z'] = array( 'Zusammenhänge', $er( 'e_z' ) . (string) $a['zus'] ); }
	if ( '' !== trim( (string) ( $a['det'] ?? '' ) ) ) { $t['d'] = array( 'Alles im Detail', $er( 'e_d' ) . (string) $a['det'] ); }
	if ( count( $t ) < 2 ) { return $u; }
	$kn = ''; $pn = '';
	foreach ( $t as $k => $x ) { $on = 'u' === $k; $kn .= '<button type="button" data-t="' . $k . '" class="' . ( $on ? 'on' : '' ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">' . esc_html( $x[0] ) . '</button>'; $pn .= '<div class="mxfn-tp" data-t="' . $k . '"' . ( $on ? '' : ' hidden' ) . '>' . $x[1] . '</div>'; }
	return '<div class="mxfn-tabs" role="group" aria-label="Ansicht">' . $kn . '</div>' . $pn;
}
// Halbsatz zum Vergleich: „mehr als in den 30 Tagen davor (3)“
function mxfn_gegen( $j, $v, $mehr = 'mehr', $weniger = 'weniger' ) { $j = (float) $j; $v = (float) $v; return $j > $v ? $mehr . ' als in den 30 Tagen davor (' . mxfn_komma( $v ) . ')' : ( $j < $v ? $weniger . ' als in den 30 Tagen davor (' . mxfn_komma( $v ) . ')' : 'so wie in den 30 Tagen davor' ); }

// Meine Woche: Serie, aktive Tage je Bereich, was oft offen bleibt und was gut läuft
function mxfn_tag_liste( $uid ) {
	$o = array();
	if ( function_exists( 'mxht_gruppiert' ) && function_exists( 'mxdd_ok' ) ) {
		$gr = (array) mxht_gruppiert( $uid ); $satz = function_exists( 'mxdd_hat_satzzaehler' ) && mxdd_hat_satzzaehler( $gr );
		foreach ( $gr as $g => $l ) { foreach ( (array) $l as $x ) { $sid = (string) ( $x['sid'] ?? '' ); if ( 'st_heute' === $sid || ( 'g_satz' === $sid && $satz ) ) { continue; } $o[] = array( (string) ( $x['t'] ?? '' ), (bool) mxdd_ok( $x, $uid ), (string) $g, '' !== $sid ? $sid : (string) ( $x['key'] ?? md5( (string) ( $x['t'] ?? '' ) ) ) ); } }
	} elseif ( function_exists( 'mxtg_schritte' ) ) { foreach ( (array) mxtg_schritte( $uid ) as $x ) { $o[] = array( (string) $x[0], (bool) $x[1], '', md5( (string) $x[0] ) ); } }
	return $o;
}
// Merkt sich den Stand der Liste von heute (höchstens 35 Tage), damit sichtbar wird, was oft offen bleibt
// Kurzer Name einer Aufgabe aus „Mein Tag“ für die Listen in Meine Woche (seit 1.517.1): ohne Zählstand, ohne Zusätze in Klammern, der Satz der Woche ohne den Satz selbst.
// Räumt auch Namen auf, die früher mitten im Wort oder mit halber Klammer gemerkt wurden („Atmen Min.)“).
function mxfn_tag_name( $s ) {
	$s = trim( (string) $s ); if ( '' === $s ) { return ''; }
	if ( 1 === preg_match( '/^((?:Mein\s+)?Satz der Woche)\b/ui', $s, $m ) ) { return $m[1]; }
	$s = preg_replace( '/\s*\([^()]*\)/u', '', $s ); // ganze Klammern
	$s = preg_replace( '/\s*\(?\d+\s*(?:von|\/)\s*\d+\)?/u', '', $s ); // Zählstand ohne Klammer
	$s = preg_replace( '/\s*\([^()]*$/u', '', $s ); // offene Klammer am Ende
	$s = preg_replace( '/\s+[^\s()]*\)\s*$/u', '', $s ); // Rest einer Klammer am Ende, z. B. „Min.)“
	$s = rtrim( trim( (string) $s ), " :·-–," ); if ( '' === $s ) { return ''; }
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $s ) > 48 ) { $k = mb_substr( $s, 0, 48 ); $p = mb_strrpos( $k, ' ' ); $s = rtrim( $p > 24 ? mb_substr( $k, 0, $p ) : $k, " :·-–,„“\"" ) . ' …'; }
	return $s;
}
function mxfn_tag_merken( $uid ) {
	$li = mxfn_tag_liste( $uid ); if ( ! $li ) { return; }
	$m = get_user_meta( $uid, 'mxfn_tg', true ); $m = is_array( $m ) ? $m : array(); $heute = mxfn_heute(); $t = array();
	if ( function_exists( 'mxtg_pause_tage' ) && isset( mxtg_pause_tage( $uid )[ $heute ] ) ) { if ( isset( $m[ $heute ] ) ) { unset( $m[ $heute ] ); update_user_meta( $uid, 'mxfn_tg', $m ); } return; } // Pause-Tag: nichts davon gilt als „offen geblieben“
	foreach ( $li as $x ) { $t[ substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', $x[3] ), 0, 24 ) ] = array( mxfn_tag_name( $x[0] ), $x[1] ? 1 : 0 ); }
	if ( ( $m[ $heute ] ?? null ) === $t ) { return; }
	$m[ $heute ] = $t; krsort( $m ); $m = array_slice( $m, 0, 35, true ); update_user_meta( $uid, 'mxfn_tg', $m );
}
function mxfn_tag_merken_leise() {
	if ( ! is_user_logged_in() || ! function_exists( 'mxht_gruppiert' ) ) { return; } $uid = get_current_user_id(); $k = 'mxfn_tgm_' . $uid;
	if ( get_transient( $k ) ) { return; } set_transient( $k, 1, 3 * MINUTE_IN_SECONDS );
	try { mxfn_tag_merken( $uid ); } catch ( \Throwable $e ) { return; }
}
// Auf der BaseCamp-Seite und nach dem Speichern eines Eintrags (höchstens alle 3 Minuten)
add_action( 'wp_footer', function () { if ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) { mxfn_tag_merken_leise(); mxfn_pkt_leise(); } }, 99 );
function mxfn_pkt_leise() {
	if ( ! is_user_logged_in() || ! function_exists( 'mxtg_werte' ) ) { return; } $uid = get_current_user_id(); $m = get_user_meta( $uid, 'mxfn_pkt2', true ); if ( is_array( $m ) && isset( $m[ mxfn_heute() ] ) ) { return; }
	try { $w = mxtg_werte( $uid ); mxfn_pkt_merken( $uid, (int) ( $w['punkte'] ?? 0 ) ); } catch ( \Throwable $e ) { return; }
}
add_action( 'shutdown', function () { if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() && ! empty( $_POST ) ) { mxfn_tag_merken_leise(); } }, 1 );
function mxfn_serie_max( $akt ) {
	$tage = array_keys( (array) $akt ); sort( $tage ); $max = 0; $lauf = 0; $vor = '';
	$pz = function_exists( 'mxtg_pause_tage' ) && function_exists( 'get_current_user_id' ) && get_current_user_id() ? mxtg_pause_tage( get_current_user_id() ) : array();
	foreach ( $tage as $t ) {
		$ok = '' !== $vor && mxfn_plus( $vor, 1 ) === $t;
		if ( ! $ok && '' !== $vor && $pz ) { $ok = true; for ( $q = mxfn_plus( $vor, 1 ), $g = 0; $q < $t && $g < 60; $q = mxfn_plus( $q, 1 ), $g++ ) { if ( empty( $pz[ $q ] ) ) { $ok = false; break; } } } // Pause-Tage dazwischen halten die Serie
		$lauf = $ok ? $lauf + 1 : 1; $max = max( $max, $lauf ); $vor = $t;
	}
	return $max;
}
// Meine Woche (neu in 1.508.0): die letzten 7 Tage gegen die 7 davor, dann 30 Tage gegen die 30 davor. Kalender der 30 Tage, Wochentage, Verlauf über 8 Wochen.
// Unter „Zusammenhänge“ stehen nur noch die Zusammenhänge rund um die Woche und die fünf deutlichsten aus allen Bereichen (Entscheidung 19.11.2026).
function mxfn_k_tag( $uid ) {
	$heute = mxfn_heute(); $b = mxfn_blick( $uid ); $akt = function_exists( 'mxtg_aktive_tage' ) ? (array) mxtg_aktive_tage( $uid ) : array();
	if ( ! $akt ) { return mxfn_leer( 'Hier siehst du, an welchen Tagen du etwas für dich getan hast und in welchem Bereich. Es beginnt mit deinem ersten Eintrag, zum Beispiel in „Mein Tag“.' ); }
	$a30 = mxfn_in( $akt, mxfn_plus( $heute, -29 ), $heute ); $v30 = mxfn_in( $akt, mxfn_plus( $heute, -59 ), mxfn_plus( $heute, -30 ) ); $a7 = mxfn_in( $akt, mxfn_plus( $heute, -6 ), $heute ); $v7 = mxfn_in( $akt, mxfn_plus( $heute, -13 ), mxfn_plus( $heute, -7 ) ); $max = max( mxfn_serie_max( $akt ), $b['serie'] );
	$satz = 'Du warst an ' . $a7 . ' der letzten 7 Tage aktiv, ' . ( $a7 > $v7 ? 'mehr als in den 7 Tagen davor (' . $v7 . ')' : ( $a7 < $v7 ? 'weniger als in den 7 Tagen davor (' . $v7 . ')' : 'so wie in den 7 Tagen davor' ) ) . '. In 30 Tagen waren es ' . $a30 . ', ' . mxfn_gegen( $a30, $v30 ) . '.';
	$z = array( array( '📆', $a7 . ' / 7', 'Aktive Tage · 7 Tage', mxfn_pfeil( $a7, $v7 ) ), array( '🌱', $a30 . ' / 30', 'Aktive Tage · 30 Tage', mxfn_pfeil( $a30, $v30 ) ), array( '🔥', $b['serie'], 1 === $b['serie'] ? 'Tag in Folge' : 'Tage in Folge' ) );
	// Kalender der letzten 30 Tage: je Tag, in wie vielen Bereichen du etwas gemacht hast
	$a = mxfn_aktiv( $uid ); $ks = mxfn_kacheln( $uid ); $l = array(); $u = ''; $uw = ''; $ug = ''; $jt = array();
	foreach ( $a as $k => $set ) { if ( ! isset( $ks[ $k ] ) ) { continue; } $l[ $k ] = array( mxfn_in( $set, mxfn_plus( $heute, -29 ), $heute ), mxfn_in( $set, mxfn_plus( $heute, -59 ), mxfn_plus( $heute, -30 ) ) ); foreach ( $set as $d => $x ) { $jt[ (string) $d ] = ( $jt[ (string) $d ] ?? 0 ) + 1; } }
	$pf = function_exists( 'mxtg_perfekt' ) ? (array) mxtg_perfekt( $uid ) : array(); $pn = 0; // perfekte Tage: alles in „Mein Tag“ geschafft
	$kal = ''; foreach ( array( 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ) as $q ) { $kal .= '<small>' . $q . '</small>'; } $erst = mxfn_plus( $heute, -29 );
	for ( $i = 1; $i < (int) gmdate( 'N', strtotime( $erst . ' 12:00:00 UTC' ) ); $i++ ) { $kal .= '<span class="l"></span>'; }
	for ( $i = 29; $i >= 0; $i-- ) { $d = mxfn_plus( $heute, -$i ); $n = ! empty( $akt[ $d ] ) ? max( 1, (int) ( $jt[ $d ] ?? 0 ) ) : 0; $pt = isset( $pf[ $d ] ); if ( $pt ) { $pn++; } $kal .= '<span class="s' . min( 3, $n ) . ( $d === $heute ? ' h' : '' ) . ( $pt ? ' pf' : '' ) . '" title="' . esc_attr( mxfn_datum( $d ) . ' ' . ( $n ? $n . ( 1 === $n ? ' Bereich' : ' Bereiche' ) : 'nicht aktiv' ) . ( $pt ? ' · alles geschafft' : '' ) ) . '">' . (int) substr( $d, 8, 2 ) . ( $pt ? '<em aria-hidden="true">★</em>' : '' ) . '</span>'; }
	$uk = mxfn_s( 'Deine letzten 30 Tage', '<div class="mxfn-kal">' . $kal . '</div><p class="mxfn-leg l"><span><i class="k1"></i>1 Bereich</span><span><i class="k2"></i>2 Bereiche</span><span><i class="k3"></i>3 und mehr</span>' . ( $pn ? '<span>★ alles geschafft</span>' : '' ) . '</p>' );
	// Aktive Tage je Bereich
	if ( $l && array_sum( array_column( $l, 0 ) ) ) {
		uasort( $l, function ( $p, $q ) { return $q[0] - $p[0]; } ); $zl = ''; $gen = 0;
		foreach ( $l as $k => $x ) { if ( $x[0] > 0 ) { $gen++; } $zl .= '<button type="button" class="mxfn-br" data-geh="' . esc_attr( $k ) . '" style="--c:' . esc_attr( $ks[ $k ][3] ) . '"><span>' . $ks[ $k ][0] . ' ' . esc_html( $ks[ $k ][1] ) . '</span><i><u style="width:' . (int) round( 100 * $x[0] / 30 ) . '%"></u></i><b>' . (int) $x[0] . '</b>' . mxfn_pfeil( $x[0], $x[1] ) . '</button>'; }
		$uw = mxfn_s( 'Wo du wie aktiv warst · 30 Tage', '<div class="mxfn-brs">' . $zl . '</div>', 'Du nutzt ' . $gen . ' von ' . count( $l ) . ' Bereichen. Der Pfeil vergleicht mit den 30 Tagen davor. Tippe einen Bereich an.' );
	}
	// Was oft offen bleibt und was gut läuft (aus dem gemerkten Stand von „Mein Tag“)
	mxfn_tag_merken( $uid ); $m = get_user_meta( $uid, 'mxfn_tg', true ); $m = is_array( $m ) ? $m : array(); $st = array(); $nt = 0;
	foreach ( $m as $d => $t ) { if ( (string) $d === $heute || ! is_array( $t ) ) { continue; } $nt++; foreach ( $t as $id => $x ) { if ( ! isset( $st[ $id ] ) ) { $st[ $id ] = array( (string) $x[0], 0, 0 ); } $st[ $id ][2]++; if ( ! empty( $x[1] ) ) { $st[ $id ][1]++; } } }
	$st = array_filter( $st, function ( $x ) { return $x[2] >= 3; } );
	if ( $st ) {
		uasort( $st, function ( $p, $q ) { return ( $p[1] / $p[2] <=> $q[1] / $q[2] ) ?: ( $q[2] - $p[2] ); } );
		$zl = function ( $l ) { $o = ''; foreach ( $l as $x ) { $nm = mxfn_tag_name( $x[0] ); $o .= '<div class="mxfn-b z2"><span>' . esc_html( '' !== $nm ? $nm : $x[0] ) . '</span><b>' . (int) $x[1] . ' von ' . (int) $x[2] . '</b><i><u style="width:' . (int) round( 100 * $x[1] / $x[2] ) . '%"></u></i></div>'; } return '<div class="mxfn-bs">' . $o . '</div>'; }; // seit 1.517.1 zweizeilig: Name und Stand oben, Balken darunter
		$offen = array_filter( $st, function ( $x ) { return $x[1] / $x[2] < 0.6; } ); $gut = array_reverse( array_filter( $st, function ( $x ) { return $x[1] / $x[2] >= 0.8; } ), true );
		$hw = 'So oft erledigt in den letzten ' . $nt . ' Tagen.'; // seit 1.517.1: erst was gut läuft (grün), dann was oft offen bleibt (in der Farbe der Karte)
		$ug = $gut ? '<div class="mxfn-gutb" style="--c:#2f9d6e">' . mxfn_s( '✓ Das läuft gut', $zl( array_slice( $gut, 0, 5 ) ), $hw ) . '</div>' : '';
		$uo = mxfn_s( 'Das lässt du oft aus', $offen ? $zl( array_slice( $offen, 0, 5 ) ) : '<p class="mxfn-h">Nichts. Du erledigst fast alles, was auf deiner Liste steht.</p>', $offen || ! $gut ? $hw : '' ); // der Hinweis steht bei beiden, damit die Listen am Desktop auf einer Höhe beginnen; am Handy nur einmal
	} else { $uo = mxfn_s( 'Das lässt du oft aus', '<p class="mxfn-h">Das füllt sich in den nächsten Tagen: Ab jetzt wird jeden Tag gemerkt, was auf deiner Liste erledigt war und was offen blieb.</p>' ); }
	// Seit 1.517.2 am Desktop in zwei Reihen: Kalender links und „In Zahlen“ rechts, darunter „Das läuft gut“ links und „Das lässt du oft aus“ rechts, dann die Bereiche.
	// Am Handy bleibt die Reihenfolge: Zahlen (drei nebeneinander, ohne Überschrift), Kalender, läuft gut, lässt du oft aus.
	$zh = '<section class="mxfn-s"><h4>In Zahlen</h4>' . str_replace( 'class="mxfn-z ', 'class="mxfn-z drei ', mxfn_z( $z ) ) . '</section>';
	$u = '<div class="mxfn-w4"><div class="wz">' . $zh . '</div><div class="wk">' . $uk . '</div>' . ( '' !== $ug ? '<div class="wg">' . $ug . '</div>' : '' ) . '<div class="wo' . ( '' !== $ug ? '' : ' allein' ) . '">' . $uo . '</div></div>' . $uw;
	// Zusammenhänge: erst was mit der Woche selbst zu tun hat, dann die fünf deutlichsten aus allen Bereichen
	$zus = ''; $zw = ''; $zz = ''; $nz = 0;
	foreach ( mxfn_zus( $uid ) as $x ) { $li = '<li><b>' . esc_html( $x['t'] ) . '</b><small>' . esc_html( $x['s'] ) . '</small></li>'; if ( in_array( 'tag', $x['b'], true ) ) { $zw .= $li; } elseif ( $nz < 5 ) { $zz .= $li; $nz++; } }
	if ( '' !== $zw ) { $zus .= mxfn_s( 'Rund um deine Woche', '<ul class="mxfn-gs gut">' . $zw . '</ul>' ); }
	if ( '' !== $zz ) { $zus .= mxfn_s( 'Die deutlichsten Zusammenhänge', '<ul class="mxfn-gs gut">' . $zz . '</ul>', 'Aus deinen Einträgen der letzten 90 Tage, quer über alle Bereiche. Alle weiteren stehen in den Karten der Bereiche.' ); }
	// Alles im Detail: Verlauf über 8 Wochen, Wochentage, Punkte, Serien
	$det = ''; $mo = strtotime( 'monday this week', strtotime( $heute . ' 12:00:00 UTC' ) ); $ws = array();
	for ( $i = 7; $i >= 0; $i-- ) { $t = gmdate( 'Y-m-d', $mo - $i * 7 * 86400 ); $ws[] = array( mxfn_datum( $t ), mxfn_in( $akt, $t, min( $heute, mxfn_plus( $t, 6 ) ) ) ); }
	$det .= mxfn_s( 'Aktive Tage pro Woche · 8 Wochen', mxfn_saeulen( $ws ), 'Jede Säule ist eine Woche ab Montag. Die letzte ist die laufende Woche.' );
	$wt = array_fill( 1, 7, 0 ); $v90 = mxfn_plus( $heute, -89 ); foreach ( $akt as $d => $x ) { $d = (string) $d; if ( $d >= $v90 && $d <= $heute ) { $wt[ (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) ) ]++; } }
	if ( array_sum( $wt ) >= 7 ) { $wn = array( 1 => 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ); $sa = array(); foreach ( $wt as $k => $c ) { $sa[] = array( $wn[ $k ], (int) $c ); } $det .= mxfn_s( 'An welchen Wochentagen · 90 Tage', str_replace( 'class="mxfn-sa e"', 'class="mxfn-sa e z7 an"', mxfn_saeulen( $sa ) ) ); }
	if ( '' !== $det ) { $det = '<div class="mxfn-g2">' . $det . '</div>'; }
	$ins = array();
	if ( isset( $b['w']['punkte'] ) ) { $pm = mxfn_pkt_merken( $uid, (int) $b['w']['punkte'] ); $p7 = mxfn_pkt_vor( $pm, 7 ); if ( $p7 ) { $g = max( 0, (int) $b['w']['punkte'] - $p7[1] ); $p14 = mxfn_pkt_vor( $pm, 14 ); $ins[] = 'Punkte in den letzten 7 Tagen: <b>+' . mxfn_zahl( $g ) . '</b>' . ( $p14 ? ' ' . mxfn_pfeil( $g, max( 0, $p7[1] - $p14[1] ) ) : '' ); } }
	$tg = array_keys( $akt ); sort( $tg ); $ins[] = 'Längste Serie: <b>' . $max . ( 1 === $max ? ' Tag' : ' Tage' ) . '</b>'; $ins[] = 'Aktive Tage gesamt: <b>' . mxfn_zahl( count( $akt ) ) . '</b>'; if ( $pf ) { $ins[] = 'Perfekte Tage (alles in „Mein Tag“ geschafft): <b>' . mxfn_zahl( count( $pf ) ) . '</b>'; } if ( $tg ) { $ins[] = 'Dein erster aktiver Tag: <b>' . esc_html( mxfn_datum( (string) $tg[0] ) . substr( (string) $tg[0], 0, 4 ) ) . '</b>'; }
	$det .= mxfn_s( 'Insgesamt', mxfn_liste( $ins ) );
	return array( 'satz' => $satz, 'z' => array(), 'u' => $u, 'zus' => $zus, 'det' => $det ); // die Zahlen stehen seit 1.517.2 im Überblick selbst (mxfn-w4)
}




// Logbuch: Stimmung, Energie und Schlaf, der Stimmungs-Teppich und was dir guttut
function mxfn_logbuch_monat( $lb, $g, $von, $bis ) {
	$s = array( 'st' => array(), 'en' => array(), 'sl' => array() ); $be = array();
	foreach ( array_unique( array_merge( array_keys( (array) $lb ), array_keys( (array) $g ) ) ) as $d ) {
		$d = (string) $d; if ( $d < $von || $d > $bis ) { continue; } $x = (array) ( $lb[ $d ] ?? array() ); $c = array(); foreach ( (array) ( $g[ $d ]['c'] ?? array() ) as $q ) { if ( ! empty( $q['s'] ) ) { $c[] = (int) $q['s']; } }
		$st = $c ? array_sum( $c ) / count( $c ) : (float) ( $x['st'] ?? 0 ); if ( $st > 0 ) { $s['st'][] = $st; } if ( ! empty( $x['en'] ) ) { $s['en'][] = (float) $x['en']; } if ( ! empty( $x['f']['ko_schlaf'] ) ) { $s['sl'][] = (float) $x['f']['ko_schlaf']; }
		foreach ( array_unique( array_merge( (array) ( $x['f']['ko_besch'] ?? array() ), (array) ( $x['f']['zy_besch'] ?? array() ) ) ) as $n ) { $n = trim( (string) $n ); if ( '' !== $n ) { $be[ $n ] = ( $be[ $n ] ?? 0 ) + 1; } }
	}
	$o = array( 'be' => $be ); foreach ( $s as $k => $l ) { $o[ $k ] = $l ? round( array_sum( $l ) / count( $l ), 1 ) : null; }
	return $o;
}
// Was guttut und was runterzieht (die deutlichsten Zusammenhänge aus „Was fällt auf?“); $nur = 'essen' zeigt nur die Ernährung
// Seit 1.483.0: 18 feste, logische Vergleiche (von Nicki ausgewählt) statt aller Merkmale des Logbuchs. Verglichen wird nur, was man tut oder was vorher war,
// mit dem, was danach kommt. Regeln: jede Zeile nennt ihren Bereich, mindestens 8 Tage mit und 8 Tage ohne, Unterschied ab 0,4 Punkten (von 5).
// Verglichen wird nur innerhalb der Tage, an denen der Bereich überhaupt eingetragen ist („nicht eingetragen“ heißt nicht „nicht gemacht“).
function mxfn_gs_daten( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$lb = mxfn_logbuch( $uid ); $lt = mxfn_lb_tage( $uid ); $von = mxfn_plus( mxfn_heute(), -119 ); $o = array();
	$set = function_exists( 'mxtb_set' ) ? mxtb_set() : null; $hist = function_exists( 'mxtb_histamin_liste' ) ? (array) mxtb_histamin_liste() : array();
	$ziel = 0.0; if ( function_exists( 'mxlm_bedarf' ) ) { try { $bd = (array) mxlm_bedarf(); $ziel = (float) ( $bd['w']['pr'] ?? 0 ); } catch ( \Throwable $e ) { $ziel = 0.0; } }
	$liste = function ( $v ) { return array_values( array_filter( array_map( 'strval', (array) $v ), 'strlen' ) ); };
	foreach ( (array) $lb as $d => $x ) {
		$d = (string) $d; if ( $d < $von || ! is_array( $x ) ) { continue; } $f = (array) ( $x['f'] ?? array() ); $t = array();
		$t['st'] = isset( $lt[ $d ]['st'] ) ? (float) $lt[ $d ]['st'] : ( ! empty( $x['st'] ) ? (float) $x['st'] : null ); $t['en'] = isset( $lt[ $d ]['en'] ) ? (float) $lt[ $d ]['en'] : ( ! empty( $x['en'] ) ? (float) $x['en'] : null );
		$mw = function ( $k ) use ( $f ) { $w = array(); foreach ( array( '', '_morgen', '_mittag', '_abend' ) as $z ) { $v = (float) ( is_scalar( $f[ $k . $z ] ?? null ) ? $f[ $k . $z ] : 0 ); if ( $v > 0 ) { $w[] = $v; } } return $w ? array_sum( $w ) / count( $w ) : null; };
		$t['ko'] = $mw( 'ko_gesamt' ); $t['be'] = $mw( 'be_stim' );
		// Schlaf: 1 = gut, -1 = schlecht oder zu kurz, 0 = mittel, null = nicht eingetragen
		$q = (int) ( is_scalar( $f['ko_schlaf'] ?? null ) ? $f['ko_schlaf'] : 0 ); $gn = $liste( $f['ko_genug'] ?? array() ); $da = $liste( $f['ko_dauer'] ?? array() ); $t['sq'] = $q > 0 ? (float) $q : null;
		$schl = ( $q > 0 && $q <= 2 ) || in_array( 'Zu wenig', $gn, true ) || (bool) array_intersect( $da, array( 'Unter 3 Stunden', '3 bis 4 Stunden', 'Unter 4 Stunden', '4 bis 5 Stunden' ) ); $gut = $q >= 4 || in_array( 'Genug', $gn, true );
		$t['schlaf'] = $schl ? -1 : ( $gut ? 1 : ( ( $q || $gn || $da ) ? 0 : null ) );
		// Essen
		$t['essen'] = false; $t['xk'] = false; $t['xu'] = false; $t['ohnep'] = false; $t['prg'] = null; $hm = 0; $hp = 0;
		foreach ( (array) ( $f['ern_m'] ?? array() ) as $mi => $z ) {
			if ( ! is_array( $z ) ) { continue; } $g = function_exists( 'mxtb_ern_gruppen' ) ? (array) mxtb_ern_gruppen( $z ) : array(); if ( ! $g ) { continue; } $t['essen'] = true;
			if ( ! empty( $g['xk'] ) ) { $t['xk'] = true; } if ( ! empty( $g['xu'] ) ) { $t['xu'] = true; }
			if ( 3 !== (int) ( $z['k'] ?? $mi ) ) { $hm++; if ( ! empty( $g['xp'] ) ) { $hp++; } else { $t['ohnep'] = true; } }
		}
		if ( $t['essen'] ) {
			$gr = 0.0; if ( $ziel > 0 && function_exists( 'mxlm_rechne' ) ) { try { $et = mxfn_essen_tag( $f ); $gr = (float) ( $et['pr'] ?? 0 ); } catch ( \Throwable $e ) { $gr = 0.0; } }
			$t['prg'] = $gr > 0 ? $gr >= 0.8 * $ziel : ( $hm >= 2 ? $hp === $hm : null ); // Gramm bekannt: mindestens 80 % vom Ziel; sonst: jede Hauptmahlzeit mit Eiweiß
		}
		$bs = array(); foreach ( array( '', '_morgen', '_mittag', '_abend' ) as $zz ) { $bs = array_merge( $bs, $liste( $f[ 'ko_besch' . $zz ] ?? array() ) ); } // Beschwerden: am Tag oder je Tageszeit
		$rk = $liste( $f['ern_reakt'] ?? array() ); foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) { if ( is_array( $z ) ) { $rk = array_merge( $rk, $liste( $z['r'] ?? array() ) ); } }
		$t['hist'] = $hist && (bool) array_intersect( array_merge( $rk, $bs ), $hist );
		$fa = $liste( $f['ern_fasten'] ?? array() ); $t['fasten'] = $fa ? ( preg_match( '/^(\d+)/', $fa[0], $m ) ? (int) $m[1] : 0 ) : null;
		$min = 0; foreach ( (array) ( $f['sp_m'] ?? array() ) as $z ) { if ( is_array( $z ) ) { $min += max( 1, (int) ( $z['m'] ?? 0 ) ); } } $t['sport'] = $min > 0;
		$t['besch'] = (bool) $bs; $t['trig'] = ! empty( $x['trig'] );
		$t['licht'] = false; foreach ( array( 'da_text', 'da_text_morgen', 'da_text_mittag', 'da_text_abend', 'da_text_ganz' ) as $dk ) { if ( '' !== trim( (string) ( is_scalar( $f[ $dk ] ?? '' ) ? ( $f[ $dk ] ?? '' ) : '' ) ) ) { $t['licht'] = true; } }
		$t['phase'] = null; if ( function_exists( 'mxtb_phase' ) && is_array( $set ) && ! empty( $set['zyk'] ) ) { try { $ph = mxtb_phase( $d, $set ); $t['phase'] = $ph ? (string) $ph['phase'] : null; } catch ( \Throwable $e ) { $t['phase'] = null; } }
		$o[ $d ] = $t;
	}
	return $c[ $uid ] = $o;
}
function mxfn_gut_schlecht( $nur = '' ) {
	$uid = get_current_user_id(); $T = mxfn_gs_daten( $uid ); if ( count( $T ) < 16 ) { return array( array(), array() ); }
	$von = mxfn_plus( mxfn_heute(), -119 ); $ruhe = array(); $dank = array();
	if ( function_exists( 'mxz_summen' ) ) { foreach ( array( 'atem', 'meditation' ) as $sl ) { foreach ( (array) mxz_summen( $uid, $sl, 'a', $von ) as $d => $n ) { if ( (int) $n > 0 ) { $ruhe[ (string) $d ] = 1; } } } foreach ( (array) mxz_summen( $uid, 'dankbarkeit', 'a', $von ) as $d => $n ) { if ( (int) $n > 0 ) { $dank[ (string) $d ] = 1; } } }
	$wert = function ( $k ) use ( $T ) { $o = array(); foreach ( $T as $d => $t ) { if ( null !== ( $t[ $k ] ?? null ) ) { $o[ $d ] = (float) $t[ $k ]; } } return $o; };
	$ST = $wert( 'st' ); $EN = $wert( 'en' ); $SQ = $wert( 'sq' ); $KO = $wert( 'ko' ); $BEI = array(); foreach ( $T as $d => $t ) { $w = array_filter( array( $t['st'], $t['en'] ), function ( $v ) { return null !== $v; } ); if ( $w ) { $BEI[ $d ] = array_sum( $w ) / count( $w ); } }
	$tage = function ( $fn ) use ( $T ) { $o = array(); foreach ( $T as $d => $t ) { if ( $fn( $t, $d ) ) { $o[ $d ] = 1; } } return $o; };
	$alle = $tage( function () { return true; } );
	// Unterschied des Werts an Tagen mit dem Faktor gegen Tage ohne (nur aus $pool); $lag = 1: der Wert vom Tag danach. array( Unterschied, Tage mit ) oder null
	$cmp = function ( $mit, $pool, $w, $lag = 0 ) { $a = array(); $b = array(); foreach ( $pool as $d => $x ) { $z = $lag ? mxfn_plus( (string) $d, $lag ) : (string) $d; if ( ! isset( $w[ $z ] ) ) { continue; } if ( isset( $mit[ $d ] ) ) { $a[] = $w[ $z ]; } else { $b[] = $w[ $z ]; } }
		if ( count( $a ) < 8 || count( $b ) < 8 ) { return null; } return array( array_sum( $a ) / count( $a ) - array_sum( $b ) / count( $b ), count( $a ) ); };
	$gut = array(); $schl = array();
	// Ein Kandidat: Name, Tage mit, Vergleichstage, Liste der Wirkungen array( Werte, Tag danach?, Text ), Richtung (+1 gut, -1 runter)
	$kand = function ( $name, $mit, $pool, $wirk, $ri ) use ( &$gut, &$schl, $cmp ) {
		$best = null; foreach ( $wirk as $x ) { $r = $cmp( $mit, $pool, $x[0], $x[1] ); if ( $r && $ri * $r[0] >= 0.4 && ( null === $best || abs( $r[0] ) > abs( $best[1] ) ) ) { $best = array( $name, $r[0], $x[2], $r[1] ); } }
		if ( $best ) { if ( $ri > 0 ) { $gut[] = $best; } else { $schl[] = $best; } }
	};
	$sE = array( $EN, 0, 'Energie' ); $sE1 = array( $EN, 1, 'Energie am nächsten Tag' ); $sS = array( $ST, 0, 'Stimmung' ); $sS1 = array( $ST, 1, 'Stimmung am nächsten Tag' );
	$pS = $tage( function ( $t ) { return null !== $t['schlaf']; } ); $pE = $tage( function ( $t ) { return $t['essen']; } );
	// Das tut dir gut
	$kand( 'Schlaf: gut geschlafen', $tage( function ( $t ) { return 1 === $t['schlaf']; } ), $pS, array( $sS, $sE ), 1 );
	$pP = $tage( function ( $t ) { return null !== $t['prg']; } );
	$kand( 'Ernährung: genug Eiweiß am Tag', $tage( function ( $t ) { return true === $t['prg']; } ), $pP, array( $sE, $sE1 ), 1 );
	$kand( 'Ernährung: gesunde Kohlenhydrate', $tage( function ( $t ) { return $t['xk']; } ), $pE, array( $sE, $sE1 ), 1 );
	$sp = $tage( function ( $t ) { return $t['sport']; } );
	$kand( 'Sport', $sp, $alle, array( $sS, array( $SQ, 1, 'Schlaf in der Nacht danach' ) ), 1 );
	$kand( 'Meditation oder Atemübung', array_intersect_key( $ruhe, $alle ), $alle, array( $sS ), 1 );
	$kand( 'Lichtblick eingetragen', $tage( function ( $t, $d ) use ( $dank ) { return $t['licht'] || isset( $dank[ $d ] ); } ), $alle, array( $sS1 ), 1 );
	$kand( 'Beziehung: gestern gut', $tage( function ( $t ) { return null !== $t['be'] && $t['be'] >= 4; } ), $tage( function ( $t ) { return null !== $t['be']; } ), array( $sS1 ), 1 );
	// Das zieht dich runter
	$kand( 'Schlaf: schlecht oder zu kurz', $tage( function ( $t ) { return -1 === $t['schlaf']; } ), $pS, array( $sS, $sE ), -1 );
	$kand( 'Ernährung: ungesunde Kohlenhydrate', $tage( function ( $t ) { return $t['xu']; } ), $pE, array( $sE, $sE1 ), -1 );
	$kand( 'Ernährung: Mahlzeit ohne Eiweiß', $tage( function ( $t ) { return $t['ohnep']; } ), $pE, array( $sE ), -1 );
	$kand( 'Ernährung: Histamin-Reaktion', $tage( function ( $t ) { return $t['hist']; } ), $pE, array( $sE, array( $KO, 0, 'Körpergefühl' ) ), -1 );
	$kand( 'Selbsterkenntnis: Tage mit Trigger', $tage( function ( $t ) { return $t['trig']; } ), $alle, array( $sS, $sS1 ), -1 );
	$akt = $sp + array_intersect_key( $ruhe, $alle ); $p3 = array(); $o3 = array();
	foreach ( $alle as $d => $x ) { $g1 = mxfn_plus( $d, -1 ); $g2 = mxfn_plus( $d, -2 ); if ( ! isset( $alle[ $g1 ], $alle[ $g2 ] ) ) { continue; } $p3[ $d ] = 1; if ( ! isset( $akt[ $d ] ) && ! isset( $akt[ $g1 ] ) && ! isset( $akt[ $g2 ] ) ) { $o3[ $d ] = 1; } }
	$kand( 'Mehrere Tage ohne Sport oder Übung', $o3, $p3, array( $sE ), -1 );
	$kand( 'Körper: Beschwerden', $tage( function ( $t ) { return $t['besch']; } ), $tage( function ( $t ) { return $t['besch'] || null !== $t['ko']; } ), array( $sS ), -1 );
	// Fasten und Zyklusphase: je eine Zeile für das, was am besten und was am schlechtesten bekommt (Stimmung und Energie zusammen)
	$extrem = function ( $feld, $namen, $kopf, $min ) use ( $T, $tage, $cmp, $BEI, &$gut, &$schl ) {
		$pool = $tage( function ( $t ) use ( $feld ) { return null !== $t[ $feld ]; } ); $werte = array(); foreach ( $pool as $d => $x ) { $werte[ (string) $T[ $d ][ $feld ] ] = 1; } $b = null; $s = null;
		foreach ( array_keys( $werte ) as $v ) {
			$v = (string) $v; if ( $min > 0 && (int) $v < $min ) { continue; } $r = $cmp( $tage( function ( $t ) use ( $feld, $v ) { return null !== $t[ $feld ] && (string) $t[ $feld ] === $v; } ), $pool, $BEI ); if ( ! $r ) { continue; }
			$zl = array( $kopf . ': ' . ( $namen[ $v ] ?? $v ), $r[0], 'Stimmung und Energie', $r[1] );
			if ( $r[0] >= 0.4 && ( null === $b || $r[0] > $b[1] ) ) { $b = $zl; } if ( $r[0] <= -0.4 && ( null === $s || $r[0] < $s[1] ) ) { $s = $zl; }
		}
		if ( $b ) { $gut[] = $b; } if ( $s ) { $schl[] = $s; }
	};
	$fn = array(); foreach ( array( 12, 14, 16, 18, 20 ) as $h ) { $fn[ (string) $h ] = $h . ' Stunden'; } $fn['24'] = '24 Stunden oder mehr';
	$extrem( 'fasten', $fn, 'Fasten', 1 );
	$extrem( 'phase', function_exists( 'mxtb_phasen' ) ? (array) mxtb_phasen() : array(), 'Zyklus', 0 );
	if ( 'essen' === $nur ) { $f = function ( $x ) { return 0 === strpos( $x[0], 'Ernährung' ) || 0 === strpos( $x[0], 'Fasten' ); }; $gut = array_values( array_filter( $gut, $f ) ); $schl = array_values( array_filter( $schl, $f ) ); }
	$sort = function ( &$l ) { usort( $l, function ( $p, $q ) { return abs( $q[1] ) <=> abs( $p[1] ); } ); $l = array_slice( $l, 0, 5 ); }; $sort( $gut ); $sort( $schl );
	return array( $gut, $schl );
}
function mxfn_gs_html( $gut, $schl ) {
	$zl = function ( $l, $cl ) { $o = ''; foreach ( $l as $x ) { $o .= '<li><b>' . esc_html( $x[0] ) . '</b><small>' . esc_html( $x[2] . ' ' . ( $x[1] > 0 ? '+' : '−' ) . mxfn_komma( abs( $x[1] ) ) . ' Punkte · an ' . $x[3] . ' Tagen' ) . '</small></li>'; } return '<ul class="mxfn-gs ' . $cl . '">' . $o . '</ul>'; };
	return '<div class="mxfn-g2">' . mxfn_s( '✅ Das tut dir gut', $gut ? $zl( $gut, 'gut' ) : '<p class="mxfn-h">Noch nichts Eindeutiges.</p>' ) . mxfn_s( '⚠️ Das zieht dich runter', $schl ? $zl( $schl, 'acht' ) : '<p class="mxfn-h">Bisher fällt nichts auf.</p>' ) . '</div>';
}
// Logbuch (neu in 1.509.0): ein Zeitraum (30 Tage gegen die 30 davor), alles im neuen Aussehen aus den eigenen Daten gebaut.
// Der alte Block „Alle Zusammenhänge aus dem Logbuch“ ist raus; was nur dort stand (Zyklusphasen, Tageszeit, Wochentag, was sonst auffällt), steht hier neu.
// Das Lichtblick-Glas steht hier nur noch als Zahl, die Texte bleiben im Logbuch (Entscheidung 19.11.2026).
function mxfn_k_logbuch( $uid ) {
	$heute = mxfn_heute(); $lb = mxfn_logbuch( $uid ); $w = function_exists( 'mxln_weg' ) ? (array) mxln_weg( $uid ) : array(); $g = function_exists( 'mxtg_daten' ) ? (array) mxtg_daten( $uid ) : array(); $zz = (array) ( $w['z'] ?? array() );
	$v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 ); $ich = (int) $uid === (int) get_current_user_id();
	$m1 = mxfn_logbuch_monat( $lb, $g, $v30, $heute ); $m0 = mxfn_logbuch_monat( $lb, $g, $v60, $b60 );
	if ( null === $m1['st'] && null === $m0['st'] && ! $lb && empty( $zz['tage'] ) ) { return mxfn_leer( 'Trag im Logbuch ein, wie es dir geht. Nach ein paar Tagen siehst du hier, was dir guttut.' ); }
	$ak = mxfn_aktiv( $uid ); $t1 = mxfn_in( (array) ( $ak['logbuch'] ?? array() ), $v30, $heute );
	$satz = ( null !== $m1['st'] ? 'Deine Stimmung liegt im Schnitt bei ' . mxfn_komma( $m1['st'] ) . ' von 5' . ( null !== $m0['st'] ? ', ' . mxfn_gegen( $m1['st'], $m0['st'], 'höher', 'niedriger' ) : '' ) . '.' : 'In den letzten 30 Tagen hast du keine Stimmung eingetragen.' ) . ( $t1 ? ' Eingetragen hast du an ' . $t1 . ' von 30 Tagen.' : '' );
	$z = array();
	foreach ( array( 'st' => array( '🙂', 'Stimmung' ), 'en' => array( '⚡', 'Energie' ), 'sl' => array( '😴', 'Schlaf' ) ) as $k => $x ) { $z[] = array( $x[0], null === $m1[ $k ] ? '–' : mxfn_komma( $m1[ $k ] ), $x[1] . ( null !== $m0[ $k ] ? ' · davor ' . mxfn_komma( $m0[ $k ] ) : ' · von 5' ), null !== $m1[ $k ] && null !== $m0[ $k ] ? mxfn_pfeil( $m1[ $k ], $m0[ $k ] ) : '' ); }
	$u = '';
	// Farbteppich: 12 Wochen Stimmung
	if ( ! empty( $w['tep'] ) ) {
		$f = array( 0 => '', 1 => '#c98a86', 2 => '#dcb48a', 3 => '#e2d595', 4 => '#a8cf98', 5 => '#5fae7e' ); $c = ''; $da = false;
		foreach ( (array) $w['tep'] as $x ) { if ( null === $x ) { $c .= '<i class="z"></i>'; continue; } $v = max( 0, min( 5, (int) round( (float) ( $x['st'] ?? 0 ) ) ) ); if ( $v ) { $da = true; } $c .= '<i' . ( $v ? ' style="background:' . $f[ $v ] . '"' : '' ) . ' title="' . esc_attr( ( $x['l'] ?? '' ) . ( $v ? ' · Stimmung ' . $v . ' von 5' : ' · kein Eintrag' ) ) . '"></i>'; }
		if ( $da ) { $leg = ''; foreach ( array( 1, 2, 3, 4, 5 ) as $v ) { $leg .= '<i style="background:' . $f[ $v ] . '"></i>'; } $u .= mxfn_s( 'Deine Stimmung in 12 Wochen', '<div class="mxfn-tep">' . $c . '</div><p class="mxfn-leg"><span>schwer</span>' . $leg . '<span>richtig gut</span></p>', 'Jedes Feld ist ein Tag, jede Spalte eine Woche (Montag oben).' ); }
	}
	list( $gut, $schl ) = mxfn_gut_schlecht();
	if ( $gut || $schl ) { $u .= mxfn_gs_html( $gut, $schl ); }
	else { $u .= mxfn_s( 'Was dir guttut', '<p class="mxfn-h">Noch zu wenige Tage. Je mehr du einträgst (Schlaf, Sport, Essen, Meditation), desto eher zeigt sich hier, was dir guttut und was dich runterzieht.</p>' ); }
	// Zusammenhänge: mit anderen Bereichen (kommt in mxfn_karte dazu), Zyklusphasen, was sonst auffällt
	$zus = ''; $md = $ich && function_exists( 'mxtb_muster_daten' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() ? (array) mxtb_muster_daten() : array(); $f1 = function ( $v ) { return null === $v ? '–' : mxfn_komma( round( (float) $v, 1 ) ); };
	$ph = array(); foreach ( (array) ( $md['phasen'] ?? array() ) as $pk => $r ) { if ( is_array( $r ) && (int) ( $r['tage'] ?? 0 ) >= 3 && ( null !== ( $r['st'] ?? null ) || null !== ( $r['en'] ?? null ) ) ) { $ph[ $pk ] = $r; } }
	if ( count( $ph ) >= 2 ) {
		$pn = function_exists( 'mxtb_phasen' ) ? (array) mxtb_phasen() : array(); $tr = ''; $li = array(); $ok = array_filter( $ph, function ( $r ) { return null !== ( $r['st'] ?? null ); } ); $tx = '';
		if ( count( $ok ) >= 2 ) { uasort( $ok, function ( $p, $q ) { return $q['st'] <=> $p['st']; } ); $ho = array_key_first( $ok ); $ti = array_key_last( $ok ); if ( $ok[ $ho ]['st'] - $ok[ $ti ]['st'] >= 0.3 ) { $tx = '<p class="mxfn-zy">Am besten geht es dir in der Phase <b>' . esc_html( (string) ( $pn[ $ho ] ?? $ho ) ) . '</b>, am schwersten in der Phase <b>' . esc_html( (string) ( $pn[ $ti ] ?? $ti ) ) . '</b>.</p>'; } }
		foreach ( $ph as $pk => $r ) {
			$tr .= '<tr><td>' . esc_html( (string) ( $pn[ $pk ] ?? $pk ) ) . '</td><td>' . $f1( $r['st'] ?? null ) . '</td><td>' . $f1( $r['en'] ?? null ) . '</td><td>' . (int) $r['tage'] . '</td></tr>'; $t = array();
			foreach ( array( 'Gefühle' => '💗', 'Beschwerden' => '🩹', 'Trigger durch' => '⚡' ) as $zk => $ic ) { $q = array_slice( array_keys( (array) ( $r['z'][ $zk ] ?? array() ) ), 0, 3 ); if ( $q ) { $t[] = $ic . ' ' . esc_html( implode( ', ', $q ) ); } }
			if ( $t ) { $li[] = '<b>' . esc_html( (string) ( $pn[ $pk ] ?? $pk ) ) . '</b>: ' . implode( ' · ', $t ); }
		}
		$zus .= mxfn_s( 'So geht es dir in deinem Zyklus', $tx . '<table class="mxfn-t"><tr><th>Phase</th><th>Stimmung</th><th>Energie</th><th>Tage</th></tr>' . $tr . '</table>' . ( $li ? '<p class="mxfn-h" style="margin-top:10px">Was in der Phase am häufigsten vorkommt (💗 Gefühle, 🩹 Beschwerden, ⚡ Trigger):</p>' . mxfn_liste( $li ) : '' ), 'Durchschnitt von 1 bis 5 aus allen Tagen mit eingetragener Phase.' );
	}
	// Was sonst auffällt: Einflüsse, die nicht schon in „Das tut dir gut / Das zieht dich runter“ stehen, am selben und am nächsten Tag (ab 8 Tagen mit und 8 ohne)
	$fest = function_exists( 'mxtb_fest_ernaehrung' ) ? (array) mxtb_fest_ernaehrung() : array();
	$sonst = function ( $liste, $wann ) use ( $fest ) {
		$o = array( '', '' ); $n = array( 0, 0 );
		foreach ( (array) $liste as $r ) {
			if ( ! is_array( $r ) || in_array( (string) ( $r['txt'] ?? '' ), $fest, true ) || preg_match( '/Sport|Meditation|Atem|Schlaf|Phase: |Beziehung/u', (string) ( $r['txt'] ?? '' ) ) || (int) ( $r['mit'][2] ?? 0 ) < 8 || (int) ( $r['ohne'][2] ?? 0 ) < 8 ) { continue; }
			if ( isset( $r['g'] ) && ! in_array( $r['g'], array( 'ernaehrung', 'mittel', 'sport', 'praxis', 'koerper' ), true ) ) { continue; }
			$ds = (float) ( $r['d_st'] ?? 0 ); $de = (float) ( $r['d_en'] ?? 0 ); $up = $ds >= 0.4 || $de >= 0.4; $dn = $ds <= -0.4 || $de <= -0.4; if ( $up === $dn ) { continue; } $i = $up ? 0 : 1; if ( $n[ $i ] >= 3 ) { continue; } $n[ $i ]++;
			$vz = function ( $v ) { return ( $v >= 0 ? '+' : '−' ) . mxfn_komma( round( abs( $v ), 1 ) ); }; $p = explode( ': ', (string) $r['txt'], 2 );
			$o[ $i ] .= '<li><b>' . esc_html( $p[1] ?? $p[0] ) . '</b><small>' . esc_html( 'Stimmung ' . $vz( $ds ) . ' · Energie ' . $vz( $de ) . ' ' . $wann . ' · ' . (int) $r['mit'][2] . ' Tage mit, ' . (int) $r['ohne'][2] . ' ohne' ) . '</small></li>';
		}
		return $o;
	};
	$s0 = $sonst( $md['vergleich'] ?? array(), 'am selben Tag' ); $s1 = $sonst( $md['folge'] ?? array(), 'am nächsten Tag' );
	if ( '' !== $s0[0] . $s1[0] ) { $zus .= mxfn_s( 'Was dir sonst guttut', '<ul class="mxfn-gs gut">' . $s0[0] . $s1[0] . '</ul>' ); }
	if ( '' !== $s0[1] . $s1[1] ) { $zus .= mxfn_s( 'Was dich sonst runterzieht', '<ul class="mxfn-gs acht">' . $s0[1] . $s1[1] . '</ul>' ); }
	// Alles im Detail
	$det = '';
	// Verlauf pro Woche: Stimmung, Energie, Schlaf über 8 Wochen
	$mo = strtotime( 'monday this week', strtotime( $heute . ' 12:00:00 UTC' ) ); $tr = ''; $nw = 0;
	for ( $i = 7; $i >= 0; $i-- ) { $t = gmdate( 'Y-m-d', $mo - $i * 7 * 86400 ); $q = mxfn_logbuch_monat( $lb, $g, $t, min( $heute, mxfn_plus( $t, 6 ) ) ); if ( null !== $q['st'] || null !== $q['en'] || null !== $q['sl'] ) { $nw++; } $tr .= '<tr><td>' . esc_html( mxfn_datum( $t ) ) . '</td><td>' . $f1( $q['st'] ) . '</td><td>' . $f1( $q['en'] ) . '</td><td>' . $f1( $q['sl'] ) . '</td></tr>'; }
	if ( $nw >= 2 ) { $det .= mxfn_s( 'Verlauf pro Woche · 8 Wochen', '<table class="mxfn-t"><tr><th>Woche ab</th><th>Stimmung</th><th>Energie</th><th>Schlaf</th></tr>' . $tr . '</table>', 'Durchschnitt von 1 bis 5. Die letzte Zeile ist die laufende Woche.' ); }
	// Tageszeit und Wochentag (aus den Check-ins und Einträgen)
	$td = $ich && function_exists( 'mxtb_tag_daten' ) ? (array) mxtb_tag_daten() : array();
	if ( ! empty( $td['slots'] ) ) { $tr = ''; foreach ( array( 'mittag' => 'Tagsüber', 'abend' => 'Abends' ) as $k => $nm ) { if ( isset( $td['slots'][ $k ] ) && ( null !== $td['slots'][ $k ][0] || null !== $td['slots'][ $k ][1] ) ) { $tr .= '<tr><td>' . $nm . '</td><td>' . $f1( $td['slots'][ $k ][0] ) . '</td><td>' . $f1( $td['slots'][ $k ][1] ) . '</td></tr>'; } } if ( '' !== $tr ) { $det .= mxfn_s( 'Wie dein Tag verläuft', '<table class="mxfn-t"><tr><th>Tageszeit</th><th>Stimmung</th><th>Energie</th></tr>' . $tr . '</table>', 'Aus deinen Check-ins am Morgen, Mittag und Abend.' ); } }
	if ( count( (array) ( $td['wt'] ?? array() ) ) >= 3 ) { $wn = array( 1 => 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ); $sa = array(); foreach ( $wn as $k => $nm ) { if ( isset( $td['wt'][ $k ] ) && null !== $td['wt'][ $k ][0] ) { $sa[] = array( $nm, round( (float) $td['wt'][ $k ][0], 1 ) ); } } $ws = count( $sa ) >= 3 ? mxfn_saeulen( $sa ) : ''; if ( '' !== $ws ) { $det .= mxfn_s( 'Deine Stimmung nach Wochentag', str_replace( 'class="mxfn-sa e"', 'class="mxfn-sa e an"', $ws ), 'Durchschnitt von 1 bis 5. Es stehen nur Wochentage mit genug Einträgen da.' ); } }
	// Gefühle, Körper, Schlafdauer, Sport, Beziehung, Lichtblicke und Tagebuch: 30 Tage gegen die 30 davor
	$gf = array( array(), array() ); $be = array( array(), array() ); $kg = array( array(), array() ); $bz = array( array(), array() ); $sd = array(); $sp = array(); $spt = array( array(), array() ); $spm = array( 0, 0 ); $tb = array( 0, 0 ); $sl = array( '', '_morgen', '_mittag', '_abend' );
	foreach ( $lb as $d => $x ) {
		$d = (string) $d; if ( ! is_array( $x ) || $d > $heute || $d < $v60 ) { continue; } $p = $d >= $v30 ? 0 : 1; $f = (array) ( $x['f'] ?? array() ); $da = array(); $db = array();
		foreach ( $f as $k => $v ) { if ( 0 === strpos( (string) $k, 'gf_' ) && is_array( $v ) ) { foreach ( $v as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $da[ $q ] = 1; } } } }
		foreach ( $sl as $zt ) { foreach ( (array) ( $f[ 'ko_besch' . $zt ] ?? array() ) as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $db[ $q ] = 1; } } foreach ( array( 'ko_gesamt' => &$kg, 'be_stim' => &$bz ) as $fk => &$ziel ) { $v = (float) ( is_scalar( $f[ $fk . $zt ] ?? null ) ? $f[ $fk . $zt ] : 0 ); if ( $v > 0 ) { $ziel[ $p ][] = $v; } } unset( $ziel ); }
		foreach ( (array) ( $f['zy_besch'] ?? array() ) as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $db[ $q ] = 1; } }
		foreach ( array_keys( $da ) as $q ) { $gf[ $p ][ $q ] = ( $gf[ $p ][ $q ] ?? 0 ) + 1; } foreach ( array_keys( $db ) as $q ) { $be[ $p ][ $q ] = ( $be[ $p ][ $q ] ?? 0 ) + 1; }
		foreach ( (array) ( $f['sp_m'] ?? array() ) as $s ) { if ( ! is_array( $s ) ) { continue; } $m = (int) ( $s['m'] ?? 0 ); $spt[ $p ][ $d ] = 1; $spm[ $p ] += $m; if ( 0 === $p ) { $a = trim( (string) ( $s['a'] ?? '' ) ); $a = '' !== $a ? $a : 'Sport'; $sp[ $a ] = ( $sp[ $a ] ?? 0 ) + max( 1, $m ); } }
		$tb[ $p ] += count( (array) ( $x['txl'] ?? array() ) );
		if ( 0 === $p ) { foreach ( (array) ( $f['ko_dauer'] ?? array() ) as $q ) { $q = trim( (string) $q ); if ( '' !== $q ) { $sd[ $q ] = ( $sd[ $q ] ?? 0 ) + 1; } } }
	}
	$mw = function ( $l ) { return $l ? array_sum( $l ) / count( $l ) : null; }; $zw = function ( $ic, $l, $name ) use ( $mw ) { $a = $mw( $l[0] ); $b = $mw( $l[1] ); return null === $a ? null : array( $ic, mxfn_komma( round( $a, 1 ) ), $name, null !== $b ? mxfn_pfeil( round( $a, 1 ), round( $b, 1 ) ) : '' ); };
	if ( $gf[0] ) { arsort( $gf[0] ); $h = ''; $mx = max( $gf[0] ); foreach ( array_slice( $gf[0], 0, 6, true ) as $n => $c ) { $h .= '<div class="mxfn-b"><span>' . esc_html( $n ) . '</span><i><u style="width:' . (int) round( 100 * $c / $mx ) . '%"></u></i><b>' . (int) $c . ' ' . mxfn_pfeil_neutral( $c, $gf[1][ $n ] ?? 0 ) . '</b></div>'; } $det .= mxfn_s( 'Was du am häufigsten fühlst · 30 Tage', '<div class="mxfn-bs">' . $h . '</div>', 'Tage mit diesem Gefühl. Der Pfeil vergleicht mit den 30 Tagen davor.' ); }
	$kz = $zw( '🫀', $kg, 'Körpergefühl (von 5)' );
	if ( $kz || $be[0] ) {
		$h = $kz ? mxfn_z( array( $kz ) ) : '';
		if ( $be[0] ) { arsort( $be[0] ); $q = ''; foreach ( array_slice( $be[0], 0, 5, true ) as $n => $c ) { $q .= '<div class="mxfn-b"><span>' . esc_html( $n ) . '</span><i><u style="width:' . (int) round( 100 * $c / 30 ) . '%"></u></i><b>' . (int) $c . ' ' . mxfn_pfeil_weniger( $c, $be[1][ $n ] ?? 0 ) . '</b></div>'; } $h .= '<div class="mxfn-bs">' . $q . '</div>'; }
		$det .= mxfn_s( 'Dein Körper · 30 Tage', $h, $be[0] ? 'Beschwerden in Tagen, auch die vom Morgen, Mittag und Abend. Grüner Pfeil nach unten: seltener als in den 30 Tagen davor.' : '' );
	}
	if ( $sd ) { arsort( $sd ); $det .= mxfn_s( 'Wie lange du schläfst · 30 Tage', mxfn_balken( $sd ), 'So oft hast du diese Dauer eingetragen.' ); }
	if ( $spt[0] || $spt[1] ) { arsort( $sp ); $det .= mxfn_s( 'Sport · 30 Tage', mxfn_z( array( array( '🏃', count( $spt[0] ) . ' / 30', 'Tage mit Sport', mxfn_pfeil( count( $spt[0] ), count( $spt[1] ) ) ), array( '⏱️', mxfn_zahl( $spm[0] ), 'Minuten', mxfn_pfeil( $spm[0], $spm[1] ) ) ) ) . ( $sp ? mxfn_balken( array_slice( $sp, 0, 6, true ), ' Min.' ) : '' ) ); }
	$lz = array( 0, 0 ); $gl = function_exists( 'mxln_lichtblicke' ) ? (array) mxln_lichtblicke( $uid, $lb ) : (array) ( $w['glas']['l'] ?? array() ); foreach ( $gl as $x ) { $d = (string) ( $x['d'] ?? '' ); if ( $d >= $v30 && $d <= $heute ) { $lz[0]++; } elseif ( $d >= $v60 && $d <= $b60 ) { $lz[1]++; } }
	$mz = array_values( array_filter( array( $zw( '💞', $bz, 'Beziehung (von 5)' ), $lz[0] + $lz[1] ? array( '🌟', $lz[0], 'Lichtblicke', mxfn_pfeil( $lz[0], $lz[1] ) ) : null, $tb[0] + $tb[1] ? array( '📝', $tb[0], 'Tagebuch-Einträge', mxfn_pfeil( $tb[0], $tb[1] ) ) : null ) ) );
	if ( $mz ) { $det .= mxfn_s( 'Beziehung, Lichtblicke, Tagebuch · 30 Tage', mxfn_z( $mz ), 'Der Pfeil vergleicht mit den 30 Tagen davor. Die Texte findest du im Logbuch.' ); }
	if ( '' !== $det ) { $det = '<div class="mxfn-g2">' . $det . '</div>'; }
	$iz = array(); if ( function_exists( 'mxln_zyklus' ) ) { $zy = mxln_zyklus( $heute ); if ( $zy ) { $iz[] = 'Zyklus heute: <b>' . esc_html( $zy ) . '</b>'; } }
	if ( ! empty( $zz['tage'] ) ) { $iz[] = 'Tage eingetragen: <b>' . mxfn_zahl( $zz['tage'] ) . '</b>'; } if ( ! empty( $zz['tb'] ) ) { $iz[] = 'Tagebuch-Einträge: <b>' . mxfn_zahl( $zz['tb'] ) . '</b>'; } if ( $gl ) { $iz[] = 'Lichtblicke im Glas: <b>' . mxfn_zahl( count( $gl ) ) . '</b>'; }
	if ( $iz ) { $det .= mxfn_s( 'Insgesamt', mxfn_liste( $iz ) ); }
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'zus' => $zus, 'det' => $det );
}

// Ernährung: Hauptnährstoffe gegen dein Ziel, Eiweißziel, und welche Vitamine und Mineralstoffe regelmäßig zu kurz kommen
function mxfn_essen_tag( $f ) {
	$s = array( 'en' => 0.0, 'pr' => 0.0, 'kh' => 0.0, 'ft' => 0.0 ); $da = false; $voll = array(); $it = false;
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) {
		if ( ! is_array( $z ) ) { continue; }
		if ( isset( $z['it'] ) && is_array( $z['it'] ) ) { $r = (array) mxlm_rechne( $z['it'] ); unset( $r['_ohne'] ); $it = true; foreach ( $r as $k => $v ) { $voll[ $k ] = ( $voll[ $k ] ?? 0 ) + (float) $v; } foreach ( $s as $k => $v ) { if ( isset( $r[ $k ] ) ) { $s[ $k ] += (float) $r[ $k ]; $da = true; } } }
		else { foreach ( array( 'kc' => 'en', 'kh' => 'kh', 'ep' => 'pr', 'fe' => 'ft' ) as $a => $k ) { if ( '' !== (string) ( $z[ $a ] ?? '' ) ) { $s[ $k ] += (float) $z[ $a ]; $da = true; } } }
	}
	if ( ! $da ) { return null; } $s['alle'] = $it ? $voll : null; // alle Stoffe nur, wenn Lebensmittel mit Menge eingetragen sind
	return $s;
}
// Ernährung (neu in 1.511.0): alles auf 30 Tage gegen die 30 davor (gerechnet über die eingetragenen Tage), Verlauf pro Woche statt „Tag für Tag“.
// Dazu, was vorher nur im alten Logbuch-Block stand: Wirkung am selben Tag, später und am nächsten Tag, Körperreaktion je Mahlzeit, Histamin.
function mxfn_k_essen( $uid ) {
	if ( ! function_exists( 'mxlm_rechne' ) ) { return mxfn_leer( 'Die Ernährung ist gerade nicht verfügbar.' ); }
	$lb = mxfn_logbuch( $uid ); $heute = mxfn_heute(); $tage = array(); $v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 ); $ich = (int) $uid === (int) get_current_user_id();
	foreach ( $lb as $d => $x ) { if ( is_array( $x ) && ! empty( $x['f']['ern_m'] ) && (string) $d <= $heute ) { $tage[ (string) $d ] = (array) $x['f']; } }
	$ges = count( $tage );
	if ( ! $ges ) { return mxfn_leer( 'Trag im Logbuch unter Ernährung ein, was du isst. Dann siehst du hier Kalorien, Eiweiß, Kohlenhydrate und Fett im Vergleich zu deinem Tagesziel und was bei dir regelmäßig zu kurz kommt.' ); }
	krsort( $tage ); $erst = (string) array_key_last( $tage ); $letzt = (string) array_key_first( $tage ); $n = array( 0, 0 ); $W = array( array(), array() );
	$mz = array( array( 'm' => 0, 'h' => 0, 's' => 0, 'xp' => 0, 'xk' => 0, 'xu' => 0, 'xf' => 0, 'op' => 0 ), array( 'm' => 0, 'h' => 0, 's' => 0, 'xp' => 0, 'xk' => 0, 'xu' => 0, 'xf' => 0, 'op' => 0 ) ); $fa = array( array(), array() ); $fd = array(); $re = array( array(), array() ); $hi = array( 0, 0 );
	$hist = function_exists( 'mxtb_histamin_liste' ) ? (array) mxtb_histamin_liste() : array(); $liste = function ( $v ) { return array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) $v ) ), 'strlen' ) ); };
	foreach ( $tage as $d => $f ) {
		$p = $d >= $v30 ? 0 : ( $d >= $v60 && $d <= $b60 ? 1 : -1 ); if ( $p < 0 ) { continue; } $n[ $p ]++; $t = mxfn_essen_tag( $f ); if ( $t ) { $W[ $p ][ $d ] = $t; } $rk = $liste( $f['ern_reakt'] ?? array() );
		foreach ( (array) $f['ern_m'] as $mi => $z ) {
			if ( ! is_array( $z ) ) { continue; } $rk = array_merge( $rk, $liste( $z['r'] ?? array() ) ); $g = function_exists( 'mxtb_ern_gruppen' ) ? (array) mxtb_ern_gruppen( $z ) : array(); $sn = 3 === (int) ( $z['k'] ?? $mi );
			$mz[ $p ]['m']++; $mz[ $p ][ $sn ? 's' : 'h' ]++; foreach ( array( 'xp', 'xk', 'xu', 'xf' ) as $k ) { if ( ! empty( $g[ $k ] ) ) { $mz[ $p ][ $k ]++; } } if ( $g && ! $sn && empty( $g['xp'] ) ) { $mz[ $p ]['op']++; }
		}
		$rk = array_unique( $rk ); foreach ( $rk as $q ) { $re[ $p ][ $q ] = ( $re[ $p ][ $q ] ?? 0 ) + 1; } if ( $hist && array_intersect( $rk, $hist ) ) { $hi[ $p ]++; }
		$q = $liste( $f['ern_fasten'] ?? array() ); if ( $q ) { $fa[ $p ][ $d ] = 1; if ( 0 === $p ) { $fd[ $q[0] ] = ( $fd[ $q[0] ] ?? 0 ) + 1; } }
	}
	$bd = function_exists( 'mxlm_bedarf' ) ? (array) mxlm_bedarf() : array(); $ziel = (array) ( $bd['w'] ?? array() ); $prmin = (float) ( $bd['mn']['pr'] ?? ( $ziel['pr'] ?? 0 ) );
	$schn = function ( $w ) { $a = array( 'en' => 0, 'pr' => 0, 'kh' => 0, 'ft' => 0 ); if ( ! $w ) { return null; } foreach ( $w as $t ) { foreach ( $a as $k => $v ) { $a[ $k ] += $t[ $k ]; } } foreach ( $a as $k => $v ) { $a[ $k ] = $v / count( $w ); } return $a; };
	$a1 = $schn( $W[0] ); $a0 = $schn( $W[1] ); $pk = function ( $w ) use ( $prmin ) { $c = 0; foreach ( $w as $t ) { if ( $t['pr'] >= $prmin ) { $c++; } } return $c; }; $p1 = $prmin > 0 ? $pk( $W[0] ) : 0; $p0 = $prmin > 0 ? $pk( $W[1] ) : 0; $w1 = count( $W[0] ); $w0 = count( $W[1] );
	$z = array( array( '🥗', $n[0] . ' / 30', 'Tage eingetragen', mxfn_pfeil( $n[0], $n[1] ) ), $a1 ? array( '🔥', mxfn_zahl( $a1['en'] ), 'kcal im Schnitt', $a0 ? mxfn_pfeil_neutral( round( $a1['en'] ), round( $a0['en'] ) ) : '' ) : null, $a1 && $prmin > 0 ? array( '🥩', $p1 . ' / ' . $w1, 'Tage Eiweißziel erreicht', $w0 ? mxfn_pfeil( $p1 / $w1, $p0 / $w0 ) : '' ) : null );
	$ins = mxfn_s( 'Insgesamt', mxfn_liste( array( 'Tage mit Essen eingetragen: <b>' . mxfn_zahl( $ges ) . '</b>', 'Dein erster Eintrag: <b>' . esc_html( mxfn_datum( $erst ) . substr( $erst, 0, 4 ) ) . '</b>' ) ) );
	if ( ! $n[0] ) { return array( 'satz' => 'In den letzten 30 Tagen hast du kein Essen eingetragen. Dein letzter Eintrag war am ' . mxfn_datum( $letzt ) . substr( $letzt, 0, 4 ) . '.', 'z' => array( $z[0] ), 'u' => $ins ); }
	$satz = 'Du hast an ' . $n[0] . ' der letzten 30 Tage Essen eingetragen, ' . mxfn_gegen( $n[0], $n[1] ) . '.' . ( $a1 ? ( $prmin > 0 ? ' Dein Eiweißziel hast du an ' . $p1 . ' von ' . $w1 . ( 1 === $w1 ? ' Tag' : ' Tagen' ) . ' erreicht.' : '' ) : ' Für die Nährwerte fehlen noch Mengen: Trag bei den Mahlzeiten Lebensmittel mit Menge ein.' );
	$u = ''; $det = ''; $zus = '';
	// Überblick: dein Schnitt gegen dein Tagesziel, und was regelmäßig zu kurz kommt (beides über die eingetragenen Tage der letzten 30 Tage)
	if ( $a1 ) {
		$nm = array( 'en' => array( 'Kalorien', ' kcal', 0 ), 'pr' => array( 'Eiweiß', ' g', 0 ), 'kh' => array( 'Kohlenhydrate', ' g', 1 ), 'ft' => array( 'Fett', ' g', 0 ) ); $bz = '';
		foreach ( $nm as $k => $x ) {
			$zi = 'pr' === $k && $prmin > 0 ? $prmin : (float) ( $ziel[ $k ] ?? 0 ); $v = (float) $a1[ $k ]; $pct = $zi > 0 ? (int) min( 100, round( 100 * $v / $zi ) ) : 0; $ueber = $x[2] && $zi > 0 && $v > $zi;
			$bz .= '<div class="mxfn-zb' . ( $ueber ? ' ue' : '' ) . '"><span><b>' . esc_html( $x[0] ) . '</b><small>' . mxfn_zahl( $v ) . $x[1] . ( $zi > 0 ? ( $x[2] ? ' · höchstens ' : ' · Ziel ' ) . mxfn_zahl( $zi ) . $x[1] : '' ) . ( $a0 ? ' · davor ' . mxfn_zahl( $a0[ $k ] ) . $x[1] : '' ) . '</small></span>' . ( $zi > 0 ? '<i><u style="width:' . $pct . '%"></u></i>' : '' ) . '</div>';
		}
		$u .= mxfn_s( 'Dein Schnitt gegen dein Tagesziel · 30 Tage', $bz, 'Aus ' . $w1 . ( 1 === $w1 ? ' eingetragenem Tag' : ' eingetragenen Tagen' ) . ( $ziel ? ', verglichen mit „Mein Bedarf“.' : '.' ) );
		// Was regelmäßig zu kurz kommt: Vitamine und Mineralstoffe aus Essen und Supplementen gegen dein Minimum
		if ( function_exists( 'mxlm_stoffe_fuer' ) ) {
			$st = (array) mxlm_stoffe_fuer(); $set = function_exists( 'mxtb_set' ) ? mxtb_set() : array(); $tg = array();
			foreach ( $W[0] as $d => $t ) { if ( ! is_array( $t['alle'] ) ) { continue; } $su = $t['alle']; if ( function_exists( 'mxlm_mittel_summe' ) ) { foreach ( (array) mxlm_mittel_summe( $tage[ $d ], $set ) as $k => $v ) { $su[ $k ] = ( $su[ $k ] ?? 0 ) + (float) $v; } } $tg[ $d ] = $su; }
			if ( $tg ) {
				$kurz = array(); $gut = 0; $nt = count( $tg );
				foreach ( $st as $k => $x ) {
					if ( ! in_array( (string) ( $x[3] ?? '' ), array( 'v', 's' ), true ) || 'max' === ( $x[5] ?? '' ) ) { continue; } $min = (float) ( $x[7] ?? 0 ); if ( $min <= 0 ) { $min = (float) ( $x[2] ?? 0 ); } if ( $min <= 0 ) { continue; }
					$uu = 0; $sum = 0; foreach ( $tg as $su ) { $v = (float) ( $su[ $k ] ?? 0 ); $sum += $v; if ( $v < $min ) { $uu++; } } $p = (int) round( 100 * ( $sum / $nt ) / $min );
					if ( $uu * 2 > $nt ) { $kurz[] = array( (string) $x[0], $p, $uu ); } else { $gut++; }
				}
				usort( $kurz, function ( $p, $q ) { return $p[1] - $q[1]; } );
				if ( $kurz ) {
					$kz = function ( $l ) use ( $nt ) { $o = ''; foreach ( $l as $x ) { $o .= '<div class="mxfn-b k"><span>' . esc_html( $x[0] ) . '</span><i><u style="width:' . (int) min( 100, $x[1] ) . '%"></u></i><b>' . (int) $x[1] . ' %<small>' . (int) $x[2] . ' / ' . $nt . ' Tage</small></b></div>'; } return '<div class="mxfn-bs">' . $o . '</div>'; };
					$u .= mxfn_s( 'Was bei dir regelmäßig zu kurz kommt · 30 Tage', $kz( array_slice( $kurz, 0, 6 ) ), 'Essen und Supplemente zusammen, in Prozent von deinem Minimum. Gut versorgt: ' . $gut . ( 1 === $gut ? ' Stoff.' : ' Stoffe.' ) );
					if ( count( $kurz ) > 6 ) { $det .= mxfn_s( 'Weitere Stoffe unter dem Minimum', $kz( array_slice( $kurz, 6 ) ) ); }
				} else { $u .= mxfn_s( 'Was bei dir regelmäßig zu kurz kommt · 30 Tage', '<p class="mxfn-h">Nichts. An den meisten Tagen erreichst du bei allen ' . $gut . ' Vitaminen und Mineralstoffen dein Minimum.</p>' ); }
			}
		}
	}
	// Zusammenhänge: tut gut / zieht runter, Wirkung am selben Tag, später und am nächsten Tag, Körperreaktion je Mahlzeit
	list( $gut2, $schl2 ) = mxfn_gut_schlecht( 'essen' ); if ( $gut2 || $schl2 ) { $zus .= mxfn_gs_html( $gut2, $schl2 ) . '<p class="mxfn-h">So hängt dein Essen mit Stimmung und Energie zusammen, aus deinem Logbuch.</p>'; }
	$md = $ich && function_exists( 'mxtb_muster_daten' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() ? (array) mxtb_muster_daten() : array();
	$find = function ( $l, $lab ) { foreach ( (array) $l as $r ) { if ( is_array( $r ) && (string) ( $r['txt'] ?? '' ) === $lab && (int) ( $r['mit'][2] ?? 0 ) >= 8 && (int) ( $r['ohne'][2] ?? 0 ) >= 8 ) { return $r; } } return null; };
	$vz = function ( $v ) { return ( $v >= 0 ? '+' : '−' ) . mxfn_komma( round( abs( (float) $v ), 1 ) ); }; $wl = array( '', '' );
	foreach ( function_exists( 'mxtb_fest_ernaehrung' ) ? (array) mxtb_fest_ernaehrung() : array() as $lab ) {
		$r0 = $find( $md['vergleich'] ?? array(), $lab ); $r1 = $find( $md['folge'] ?? array(), $lab ); $rz = $find( $md['zeit'] ?? array(), $lab ); if ( ! $r0 && ! $r1 && ! $rz ) { continue; } $wv = array();
		if ( $r0 ) { $wv['Stimmung am selben Tag'] = $r0['d_st'] ?? null; $wv['Energie am selben Tag'] = $r0['d_en'] ?? null; } if ( $rz ) { $wv['Energie später am Tag'] = $rz['diff'] ?? null; } if ( $r1 ) { $wv['Stimmung am nächsten Tag'] = $r1['d_st'] ?? null; $wv['Energie am nächsten Tag'] = $r1['d_en'] ?? null; }
		$wv = array_filter( $wv, function ( $v ) { return null !== $v && abs( (float) $v ) >= 0.4; } ); if ( ! $wv ) { continue; } $tx = array(); $sm = 0; foreach ( $wv as $k => $v ) { $tx[] = $k . ' ' . $vz( $v ); $sm += (float) $v; } $rr = $r0 ?: ( $r1 ?: $rz );
		$wl[ $sm >= 0 ? 0 : 1 ] .= '<li><b>' . esc_html( str_replace( 'Ernährung: ', '', $lab ) ) . '</b><small>' . esc_html( implode( ' · ', $tx ) . ' · ' . (int) $rr['mit'][2] . ' Tage mit, ' . (int) $rr['ohne'][2] . ' ohne' ) . '</small></li>';
	}
	if ( '' !== $wl[0] . $wl[1] ) { $zus .= mxfn_s( 'Wie dein Essen nachwirkt', ( '' !== $wl[0] ? '<ul class="mxfn-gs gut">' . $wl[0] . '</ul>' : '' ) . ( '' !== $wl[1] ? '<ul class="mxfn-gs acht">' . $wl[1] . '</ul>' : '' ), 'Stimmung und Energie von 1 bis 5 im Vergleich zu Tagen ohne: am selben Tag, später am Tag und am nächsten Tag.' ); }
	$kr = array( '', '' );
	foreach ( (array) ( $md['essen'] ?? array() ) as $r ) {
		if ( ! is_array( $r ) || (int) ( $r['mit'][1] ?? 0 ) < 8 || (int) ( $r['ohne'][1] ?? 0 ) < 8 || substr_count( $kr[0] . $kr[1], '<li>' ) >= 5 ) { continue; } $p = explode( ': ', (string) ( $r['a'] ?? '' ), 2 ); $hf = 'häufiger' === ( $r['ri'] ?? '' ); $gv = 'Gut vertragen' === ( $r['b'] ?? '' ); $sl = $gv ? ! $hf : $hf;
		$kr[ $sl ? 1 : 0 ] .= '<li><b>' . esc_html( $p[1] ?? $p[0] ) . '</b><small>' . esc_html( (string) $r['b'] . ' kam ' . ( $hf ? 'häufiger' : 'seltener' ) . ' vor · mit: ' . (int) $r['mit'][0] . ' von ' . (int) $r['mit'][1] . ' Mahlzeiten, ohne: ' . (int) $r['ohne'][0] . ' von ' . (int) $r['ohne'][1] ) . '</small></li>';
	}
	if ( '' !== $kr[0] . $kr[1] ) { $zus .= mxfn_s( 'Wie dein Körper auf Mahlzeiten reagiert', ( '' !== $kr[0] ? '<ul class="mxfn-gs gut">' . $kr[0] . '</ul>' : '' ) . ( '' !== $kr[1] ? '<ul class="mxfn-gs acht">' . $kr[1] . '</ul>' : '' ) ); }
	// Alles im Detail: Verlauf pro Woche, was du isst, Mahlzeiten und Snacks, Fasten, Reaktionen
	$mo = strtotime( 'monday this week', strtotime( $heute . ' 12:00:00 UTC' ) ); $tr = ''; $nw = 0;
	for ( $i = 7; $i >= 0; $i-- ) {
		$t = gmdate( 'Y-m-d', $mo - $i * 7 * 86400 ); $bis = min( $heute, mxfn_plus( $t, 6 ) ); $wt = array(); $ne = 0; foreach ( $tage as $d => $f ) { if ( $d >= $t && $d <= $bis ) { $ne++; $q = mxfn_essen_tag( $f ); if ( $q ) { $wt[] = $q; } } }
		$q = $schn( $wt ); if ( $ne ) { $nw++; } if ( ! $nw ) { continue; } /* beginnt mit der ersten Woche mit Einträgen */ $tr .= '<tr><td>' . esc_html( mxfn_datum( $t ) ) . '</td><td>' . ( $q ? mxfn_zahl( $q['en'] ) : '–' ) . '</td><td>' . ( $q ? mxfn_zahl( $q['pr'] ) . ' g' : '–' ) . '</td><td>' . $ne . '</td></tr>';
	}
	if ( $nw >= 2 ) { $det .= mxfn_s( 'Verlauf pro Woche · 8 Wochen', '<table class="mxfn-t"><tr><th>Woche ab</th><th>kcal</th><th>Eiweiß</th><th>Tage</th></tr>' . $tr . '</table>', 'Durchschnitt je eingetragenem Tag. Die letzte Zeile ist die laufende Woche.' ); }
	if ( $mz[0]['xp'] + $mz[0]['xk'] + $mz[0]['xu'] + $mz[0]['xf'] > 0 ) {
		$ant = function ( $p, $k, $bas = 'm' ) use ( $mz ) { return $mz[ $p ][ $bas ] > 0 ? (int) round( 100 * $mz[ $p ][ $k ] / $mz[ $p ][ $bas ] ) : null; }; $h = '';
		foreach ( array( 'xp' => array( 'Mit Eiweiß', 1, 'm' ), 'xk' => array( 'Mit gesunden Kohlenhydraten', 1, 'm' ), 'xf' => array( 'Mit Fett & Gemüse', 1, 'm' ), 'xu' => array( 'Mit ungesunden Kohlenhydraten', -1, 'm' ), 'op' => array( 'Hauptmahlzeit ohne Eiweiß', -1, 'h' ) ) as $k => $x ) {
			$q1 = $ant( 0, $k, $x[2] ); $q0 = $ant( 1, $k, $x[2] ); if ( null === $q1 ) { continue; } $h .= '<div class="mxfn-b"><span>' . esc_html( $x[0] ) . '</span><i><u style="width:' . $q1 . '%"></u></i><b>' . $q1 . ' % ' . ( null === $q0 ? '' : ( $x[1] > 0 ? mxfn_pfeil( $q1, $q0 ) : mxfn_pfeil_weniger( $q1, $q0 ) ) ) . '</b></div>';
		}
		$det .= mxfn_s( 'Was du isst · 30 Tage', '<div class="mxfn-bs">' . $h . '</div>', 'Anteil deiner ' . $mz[0]['m'] . ' eingetragenen Mahlzeiten. Der Pfeil vergleicht mit den 30 Tagen davor.' );
	}
	$mt = function ( $p, $k ) use ( $mz, $n ) { return $n[ $p ] ? round( $mz[ $p ][ $k ] / $n[ $p ], 1 ) : null; };
	$det .= mxfn_s( 'Mahlzeiten und Snacks · 30 Tage', mxfn_z( array( array( '🍽️', mxfn_komma( $mt( 0, 'h' ) ), 'Mahlzeiten pro Tag', null !== $mt( 1, 'h' ) ? mxfn_pfeil_neutral( $mt( 0, 'h' ), $mt( 1, 'h' ) ) : '' ), array( '🍪', mxfn_komma( $mt( 0, 's' ) ), 'Snacks pro Tag', null !== $mt( 1, 's' ) ? mxfn_pfeil_neutral( $mt( 0, 's' ), $mt( 1, 's' ) ) : '' ) ) ), 'An Tagen mit eingetragenem Essen.' );
	if ( $fa[0] || $fa[1] ) { arsort( $fd ); $det .= mxfn_s( 'Fasten · 30 Tage', mxfn_z( array( array( '⏳', count( $fa[0] ), 'Tage gefastet', mxfn_pfeil_neutral( count( $fa[0] ), count( $fa[1] ) ) ) ) ) . ( $fd ? mxfn_balken( $fd ) : '' ), $fd ? 'So oft hast du diese Dauer eingetragen.' : '' ); }
	if ( $re[0] || $hi[0] + $hi[1] ) {
		arsort( $re[0] ); $h = $hist ? mxfn_z( array( array( '🌡️', $hi[0], 'Tage mit Histamin-Reaktion', mxfn_pfeil_weniger( $hi[0], $hi[1] ) ) ) ) : ''; $q = '';
		foreach ( array_slice( $re[0], 0, 6, true ) as $nmr => $c ) { $q .= '<div class="mxfn-b"><span>' . esc_html( $nmr ) . '</span><i><u style="width:' . (int) round( 100 * $c / max( 1, $n[0] ) ) . '%"></u></i><b>' . (int) $c . ' ' . ( 'Gut vertragen' === $nmr ? mxfn_pfeil( $c, $re[1][ $nmr ] ?? 0 ) : mxfn_pfeil_weniger( $c, $re[1][ $nmr ] ?? 0 ) ) . '</b></div>'; }
		$det .= mxfn_s( 'Wie du dein Essen verträgst · 30 Tage', $h . ( '' !== $q ? '<div class="mxfn-bs">' . $q . '</div>' : '' ), 'Tage mit dieser Reaktion. Der Pfeil vergleicht mit den 30 Tagen davor.' );
	}
	if ( '' !== $det ) { $det = '<div class="mxfn-g2">' . $det . '</div>'; }
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'zus' => $zus, 'det' => $det . $ins );
}

// Auswertung aus dem Beobachter mit Zeitraum-Knöpfen (der Inhalt lädt in denselben Kasten nach)
// Selbsterkenntnis: wie früh du es bemerkst, wer am Steuer war, was dich auslöst, Rad in Stufen, Glaubenssätze
// Selbsterkenntnis (neu in 1.507.0): ein Zeitraum (30 Tage gegen die 30 davor), Aufschlüsselungen über 90 Tage, alles aus den eigenen Daten gebaut.
// Der alte Block mit Umschalter Woche/Monat/Jahr/Gesamt und die alte Trigger-Auswertung sind raus (Entscheidung 19.11.2026).
function mxfn_pfeil_neutral( $jetzt, $vor ) { return (float) $jetzt > (float) $vor ? '<em class="eq">▲</em>' : ( (float) $jetzt < (float) $vor ? '<em class="eq">▼</em>' : '<em class="eq">●</em>' ); }
// Alle Daten der Selbsterkenntnis an einer Stelle: a = Aspektwechsel, t = Trigger, s = Start-Aspekt am Morgen
function mxfn_selbst_daten( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$map = function_exists( 'mxbn_map' ) ? mxbn_map( $uid ) : array(); $v = function_exists( 'mxbn_versatz' ) ? (int) mxbn_versatz( $uid ) : 0; $lk = function_exists( 'mxbn_luecken' ) ? mxbn_luecken() : array();
	$ob = function ( $w ) use ( $map ) { $w = trim( (string) $w ); if ( '' === $w ) { return ''; } $o = function_exists( 'mxbn_ober' ) ? (string) mxbn_ober( $w, $map ) : ''; return '' !== $o ? $o : $w; };
	$tag = function ( $ts ) { return function_exists( 'mxbo_tag' ) ? (string) mxbo_tag( (int) $ts ) : wp_date( 'Y-m-d', (int) $ts ); };
	$a = array(); $t = array(); $s = array();
	foreach ( function_exists( 'mxbo_alle' ) ? (array) mxbo_alle( $uid ) : array() as $x ) {
		if ( ! is_array( $x ) || 'a' !== (string) ( $x['k'] ?? '' ) || empty( $x['ts'] ) ) { continue; } $bl = (string) ( $x['bl'] ?? '' ); $ar = (string) ( $x['art'] ?? '' );
		$a[] = array( 'd' => $tag( $x['ts'] ), 'h' => (int) wp_date( 'G', (int) $x['ts'] + $v ), 'ob' => $ob( $x['w'] ?? '' ), 'bl' => isset( $lk[ $bl ] ) ? $bl : '', 'sit' => array_values( array_filter( array_map( 'trim', explode( ' · ', (string) ( $x['o'] ?? '' ) ) ), 'strlen' ) ), 'art' => in_array( $ar, array( 'rolle', 'ausgeloest' ), true ) ? $ar : '' );
	}
	foreach ( mxfn_logbuch( $uid ) as $d => $x ) {
		foreach ( is_array( $x ) ? (array) ( $x['trig'] ?? array() ) : array() as $q ) { if ( ! is_array( $q ) ) { continue; } $t[] = array( 'd' => (string) $d, 'z' => (string) ( $q['z'] ?? '' ), 'a' => array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) ( $q['a'] ?? array() ) ) ), 'strlen' ) ), 'st' => (int) ( $q['st'] ?? 0 ), 'asp' => $ob( $q['asp'] ?? '' ) ); }
	}
	foreach ( function_exists( 'mxbo_starts' ) ? (array) mxbo_starts( $uid ) : array() as $x ) { if ( is_array( $x ) && ! empty( $x['ts'] ) && '' !== trim( (string) ( $x['w'] ?? '' ) ) ) { $s[] = array( 'd' => $tag( $x['ts'] ), 'ob' => $ob( $x['w'] ) ); } }
	return $c[ $uid ] = array( 'a' => $a, 't' => $t, 's' => $s );
}
// Wer ist in welcher Zyklusphase am Steuer (seit 1.549.0): die Aspektwechsel aus dem Beobachter, je Phase des eigenen Zyklus
function mxfn_zy_phasen( $D ) {
	if ( ! function_exists( 'mxtb_phase' ) || ! function_exists( 'mxtb_set' ) ) { return ''; }
	$st = mxtb_set(); $ph = array( 'periode' => array(), 'vor' => array(), 'eisprung' => array(), 'nach' => array(), 'vorper' => array() ); $ges = 0;
	foreach ( (array) ( $D['a'] ?? array() ) as $x ) {
		if ( '' === (string) ( $x['ob'] ?? '' ) ) { continue; } $p = mxtb_phase( (string) $x['d'], $st ); if ( ! $p ) { continue; }
		$k = (string) $p['phase']; $k = ( 'nach1' === $k || 'nach2' === $k ) ? 'nach' : $k; if ( ! isset( $ph[ $k ] ) ) { continue; }
		$ph[ $k ][ $x['ob'] ] = ( $ph[ $k ][ $x['ob'] ] ?? 0 ) + 1; $ges++;
	}
	if ( $ges < 1 ) { return ''; }
	$def = array( 'periode' => array( '🩸', 'Periode', '#b4405a' ), 'vor' => array( '🌱', 'Vor dem Eisprung', '#4f9a45' ), 'eisprung' => array( '🌸', 'Eisprung', '#c8921a' ), 'nach' => array( '🌙', 'Nach dem Eisprung', '#6b7bb5' ), 'vorper' => array( '⚠️', 'Kurz vor der Periode', '#c9704a' ) );
	$h = '<div class="mxfp-g">';
	foreach ( $def as $k => $d ) {
		$l = $ph[ $k ]; $n = array_sum( $l ); arsort( $l );
		$h .= '<div class="mxfp-k" style="--c:' . $d[2] . '"><div class="mxfp-h">' . $d[0] . ' ' . esc_html( $d[1] ) . '</div><div class="mxfp-b">';
		if ( $n < 4 ) { $h .= '<p class="mxfp-w">Noch zu wenig Einträge (' . (int) $n . '). Je mehr Aspektwechsel du einträgst, desto klarer wird das Bild.</p>'; }
		else {
			$top = array_slice( $l, 0, 3, true ); $f = (string) array_key_first( $top ); $mx = max( $top );
			$h .= '<p class="mxfp-s">Meist am Steuer: <b>' . esc_html( $f ) . '</b><br><small>' . (int) $top[ $f ] . ' von ' . (int) $n . ' Einträgen</small></p><div class="mxfn-bs">';
			foreach ( $top as $a => $c ) { $h .= '<div class="mxfn-b"><span>' . esc_html( $a ) . '</span><i><u style="width:' . (int) round( 100 * $c / $mx ) . '%;background:' . $d[2] . '"></u></i><b>' . (int) $c . '</b></div>'; }
			$h .= '</div>';
		}
		$h .= '</div></div>';
	}
	return $h . '</div><p class="mxfp-n">Aus ' . (int) $ges . ' Aspektwechseln. Ein Muster zeigt sich erst nach zwei bis drei Zyklen. Das ist ein Hinweis zum Beobachten, keine Diagnose.</p>';
}
// Themenblock (seit 1.546.0): Rahmen in der Farbe des Themas mit Balken oben, darin die Abschnitte. $cls: voll (ganze Breite), sp2 (Abschnitte in 2 Spalten), cl2 (Abschnitte fließen in 2 Spalten)
function mxfb_blk( $c, $ic, $t, $sub, $in, $cls = '', $ic2 = '' ) {
	if ( '' === trim( (string) $in ) ) { return ''; }
	$bk = explode( ' ', $cls ); $ib = in_array( 'sp2', $bk, true ) ? ' sp2' : ( in_array( 'cl2', $bk, true ) ? ' cl2' : '' );
	return '<section class="mxfb-blk' . ( in_array( 'voll', $bk, true ) ? ' voll' : '' ) . '" style="--c:' . esc_attr( $c ) . ';--p:' . esc_attr( mxfn_hell( $c ) ) . '"><h3 class="mxfb-h"><span>' . $ic . '</span><b>' . esc_html( $t ) . '</b>' . ( '' !== $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</h3><div class="mxfb-in' . $ib . '">' . $in . '</div></section>';
}
function mxfn_k_selbst( $uid ) {
	if ( ! function_exists( 'mxbn_weg' ) ) { return mxfn_leer( 'Die Selbsterkenntnis ist gerade nicht verfügbar.' ); }
	$w = (array) mxbn_weg( $uid ); $D = mxfn_selbst_daten( $uid ); $gs = get_user_meta( $uid, 'mxbo_gs', true ); $gs = is_array( $gs ) ? $gs : array();
	$WS = mxfn_ws( $uid );
	if ( ! $D['a'] && ! $D['t'] && ! $gs && ! $WS && empty( $w['z']['a'] ) ) { return mxfn_leer( 'Sobald du in der Selbsterkenntnis einträgst, wer gerade am Steuer ist, siehst du hier deine Entwicklung.' ); }
	$heute = mxfn_heute(); $v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 ); $v90 = mxfn_plus( $heute, -89 );
	$in = function ( $d ) use ( $heute, $v30, $b60, $v60 ) { return $d >= $v30 && $d <= $heute ? 0 : ( $d >= $v60 && $d <= $b60 ? 1 : -1 ); }; // 0 = letzte 30 Tage, 1 = die 30 davor
	// Aspektwechsel: 30 Tage gegen die 30 davor, Aufschlüsselungen über 90 Tage
	$n = array( 0, 0 ); $bl = array( array( 'davor' => 0, 'mitten' => 0, 'danach' => 0 ), array( 'davor' => 0, 'mitten' => 0, 'danach' => 0 ) ); $tg = array( array(), array() ); $as = array( array(), array() );
	$art = array( 'rolle' => 0, 'ausgeloest' => 0, '' => 0 ); $sit = array(); $sa = array(); $zeit = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 ); $wt = array_fill( 1, 7, 0 ); $beob = 0;
	foreach ( $D['a'] as $x ) {
		if ( 'Beobachter' === $x['ob'] ) { $beob++; } $p = $in( $x['d'] );
		if ( $p >= 0 ) { $n[ $p ]++; $tg[ $p ][ $x['d'] ] = 1; if ( '' !== $x['bl'] ) { $bl[ $p ][ $x['bl'] ]++; } if ( '' !== $x['ob'] ) { $as[ $p ][ $x['ob'] ] = ( $as[ $p ][ $x['ob'] ] ?? 0 ) + 1; } }
		if ( $x['d'] < $v90 || $x['d'] > $heute ) { continue; }
		$art[ $x['art'] ]++; $zeit[ mxfn_tageszeit( $x['h'] ) ]++; $wt[ (int) gmdate( 'N', strtotime( $x['d'] . ' 12:00:00 UTC' ) ) ]++;
		foreach ( $x['sit'] as $q ) { $sit[ $q ] = ( $sit[ $q ] ?? 0 ) + 1; if ( '' !== $x['ob'] ) { $sa[ $q ][ $x['ob'] ] = ( $sa[ $q ][ $x['ob'] ] ?? 0 ) + 1; } }
	}
	// Trigger
	$tn = array( 0, 0 ); $ts = array( array(), array() ); $ta = array(); $tp = array(); $tz = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 ); $tap = array(); $tm = array();
	for ( $i = 5; $i >= 0; $i-- ) { $t = strtotime( gmdate( 'Y-m-15', strtotime( $heute . ' 12:00:00 UTC' ) ) . ' -' . $i . ' month' ); $tm[ gmdate( 'Y-m', $t ) ] = array( array( 1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' )[ (int) gmdate( 'n', $t ) ], array() ); }
	foreach ( $D['t'] as $x ) {
		$p = $in( $x['d'] ); if ( $p >= 0 ) { $tn[ $p ]++; $tg[ $p ][ $x['d'] ] = 1; if ( $x['st'] > 0 ) { $ts[ $p ][] = $x['st']; } }
		$mk = substr( $x['d'], 0, 7 ); if ( isset( $tm[ $mk ] ) && $x['st'] > 0 ) { $tm[ $mk ][1][] = $x['st']; }
		if ( $x['d'] < $v90 || $x['d'] > $heute ) { continue; }
		foreach ( $x['a'] as $q ) { $ta[ $q ] = ( $ta[ $q ] ?? 0 ) + 1; if ( '' !== $x['asp'] ) { $tap[ $q ][ $x['asp'] ] = ( $tap[ $q ][ $x['asp'] ] ?? 0 ) + 1; } }
		if ( '' !== $x['asp'] ) { $tp[ $x['asp'] ] = ( $tp[ $x['asp'] ] ?? 0 ) + 1; }
		if ( preg_match( '/^(\d{1,2}):/', $x['z'], $m ) ) { $tz[ mxfn_tageszeit( (int) $m[1] ) ]++; }
	}
	$pr = function ( $b ) { $s = array_sum( $b ); return $s >= 3 ? (int) round( 100 * $b['davor'] / $s ) : null; }; $p1 = $pr( $bl[0] ); $p0 = $pr( $bl[1] ); $t1 = count( $tg[0] );
	$satz = ( null !== $p1 ? 'In den letzten 30 Tagen hast du in ' . $p1 . ' % der Fälle bewusst gewählt, wer am Steuer ist' . ( null !== $p0 ? ( $p1 > $p0 ? ', öfter als in den 30 Tagen davor (' . $p0 . ' %)' : ( $p1 < $p0 ? ', seltener als in den 30 Tagen davor (' . $p0 . ' %)' : ', so oft wie in den 30 Tagen davor' ) ) : '' ) . '.'
		: 'In den letzten 30 Tagen hast du ' . $n[0] . ' Aspektwechsel bemerkt, ' . mxfn_gegen( $n[0], $n[1] ) . '.' ) . ' Eingetragen hast du an ' . $t1 . ' von 30 Tagen.';
	$z = array( array( '🎭', $n[0], 'Aspektwechsel in 30 Tagen', mxfn_pfeil( $n[0], $n[1] ) ), array( '🧭', null !== $p1 ? $p1 . ' %' : '–', 'Bewusst gewählt', null !== $p1 && null !== $p0 ? mxfn_pfeil( $p1, $p0 ) : '' ), array( '⚡', $tn[0], 'Trigger in 30 Tagen', mxfn_pfeil_neutral( $tn[0], $tn[1] ) ) );
	// Überblick: Vom Mitspieler zum Beobachter (8 Wochen), wer am Steuer war, das Rad in Stufen
	$U = array( 'asp' => '', 'trg' => '', 'gl' => '', 'ws' => '', 'rad' => '' ); $wo = array_values( (array) ( $w['wo'] ?? array() ) ); $mx = 0; foreach ( $wo as $x ) { $mx = max( $mx, (int) $x['danach'] + (int) $x['mitten'] + (int) $x['davor'] + (int) $x['ohne'] ); }
	if ( $mx > 0 ) {
		$sp = ''; $fa = array( 'davor' => '#2f9d6e', 'mitten' => '#d9a441', 'danach' => '#c2578a', 'ohne' => '#c9c6d6' );
		foreach ( $wo as $x ) { $t = ''; foreach ( $fa as $k => $c ) { $q = (int) $x[ $k ]; if ( $q ) { $t .= '<u style="height:' . round( 100 * $q / $mx, 1 ) . '%;background:' . $c . '" title="' . $q . '"></u>'; } } $sp .= '<div><i>' . $t . '</i><small>' . esc_html( (string) $x['l'] ) . '</small></div>'; }
		$lk = function_exists( 'mxbn_luecken' ) ? mxbn_luecken() : array(); $leg = '';
		foreach ( array( 'davor', 'mitten', 'danach' ) as $k ) { $leg .= '<span><i style="background:' . $fa[ $k ] . '"></i>' . esc_html( $lk[ $k ] ?? $k ) . '</span>'; } $leg .= '<span><i style="background:' . $fa['ohne'] . '"></i>ohne Angabe</span>';
		$U['asp'] .= mxfn_s( 'Vom Mitspieler zum Beobachter · 8 Wochen', '<div class="mxfn-sa gr">' . $sp . '</div><p class="mxfn-leg l">' . $leg . '</p>', 'Wie früh du einen Wechsel bemerkst, Woche für Woche. Je mehr Grün, desto bewusster wählst du.' );
	}
	if ( $as[0] ) {
		$a1 = $as[0]; arsort( $a1 ); $top = array_slice( $a1, 0, 5, true ); if ( isset( $a1['Beobachter'] ) ) { $top['Beobachter'] = $a1['Beobachter']; } $mxa = max( $top ); $bz = '';
		foreach ( $top as $k => $c ) { $ib = 'Beobachter' === $k; $bz .= '<div class="mxfn-b"><span>' . ( $ib ? '👁 ' : '' ) . esc_html( $k ) . '</span><i><u style="width:' . (int) round( 100 * $c / $mxa ) . '%"></u></i><b>' . (int) $c . ' ' . ( $ib ? mxfn_pfeil( $c, $as[1][ $k ] ?? 0 ) : mxfn_pfeil_neutral( $c, $as[1][ $k ] ?? 0 ) ) . '</b></div>'; }
		$U['asp'] .= mxfn_s( 'Wer am Steuer war · 30 Tage', '<div class="mxfn-bs">' . $bz . '</div>', 'Der Pfeil vergleicht mit den 30 Tagen davor.' );
	}
	$st = (array) ( $w['st'] ?? array() ); $rb = array(); foreach ( function_exists( 'mxbn_stufen' ) ? mxbn_stufen() : array() as $i => $q ) { $rb[ ucfirst( $q ) ] = (int) ( $st[ $i ] ?? 0 ); }
	if ( array_sum( $rb ) > 0 ) { $U['rad'] .= mxfn_s( 'Dein Rad der Aspekte in Stufen', mxfn_balken( $rb ), 'Von fremd (er steuert dich) bis frei: so viele Aspekte stehen auf jeder Stufe.' ); }
	// Zusammenhänge: wer in welcher Situation am Steuer ist, welcher Auslöser wen ruft, Aspekte und Zyklus
	$Z = array( 'mit' => '', 'asp' => '', 'trg' => '', 'ws' => '' ); $paar = function ( $m, $min, $fmt ) { $l = array(); uasort( $m, function ( $p, $q ) { return array_sum( $q ) - array_sum( $p ); } ); foreach ( $m as $k => $x ) { $s = array_sum( $x ); if ( $s < $min || count( $l ) >= 4 ) { continue; } arsort( $x ); $b = (string) array_key_first( $x ); $l[] = sprintf( $fmt, '<b>' . esc_html( $k ) . '</b>', '<b>' . esc_html( $b ) . '</b>', (int) $x[ $b ], $s ); } return $l; };
	$Z['asp'] .= mxfn_s( 'Wer in welcher Situation am Steuer ist', mxfn_liste( $paar( $sa, 5, 'In der Situation %1$s ist meist %2$s am Steuer (%3$d von %4$d Malen)' ) ), 'Deine häufigsten Situationen und wer dann bei dir übernimmt.' );
	$Z['trg'] .= mxfn_s( 'Welcher Auslöser wen ruft', mxfn_liste( $paar( $tap, 3, 'Wenn dich %1$s auslöst, reagiert meist %2$s (%3$d von %4$d Malen)' ) ), 'Was dich auslöst und welcher Aspekt dann reagiert.' );
	$hgx = ''; if ( function_exists( 'mxln_zyklus' ) && mxln_zyklus( $heute ) && function_exists( 'mxln_zy_hg_auswertung' ) && function_exists( 'mxtb_set' ) ) { $hg = (string) mxln_zy_hg_auswertung( mxtb_set() ); if ( '' !== trim( wp_strip_all_tags( $hg ) ) ) { $hgx = $hg; } $pk = mxfn_zy_phasen( $D ); if ( '' !== $pk ) { $Z['asp'] .= '<div class="mxfb-span">' . mxfn_s( 'Wer ist in welcher Zyklusphase am Steuer?', $pk, 'Aus deinen Aspektwechseln, zugeordnet zu Periode, Eisprung und den Tagen dazwischen.' ) . '</div>'; } }
	// Alles im Detail
	$T = array( 'asp' => '', 'trg' => '', 'gl' => '', 'ws' => '', 'ins' => '' ); $top = function ( $l, $max ) { arsort( $l ); return array_slice( $l, 0, $max, true ); };
	if ( '' !== $hgx ) { $T['asp'] .= '<div class="mxfb-span">' . mxfn_s( 'Aspekte und Zyklus nach Zyklustag', '<div class="mxfn-alt">' . $hgx . '</div>', 'Welcher Aspekt an welchem Zyklustag im Hintergrund da ist, aus deinem Logbuch.' ) . '</div>'; }
	if ( $art['rolle'] || $art['ausgeloest'] ) { $T['asp'] .= mxfn_s( 'Wie Wechsel entstehen', mxfn_balken( array_filter( array( '🎭 Rolle oder Situation' => $art['rolle'], '⚡ Plötzlich ausgelöst' => $art['ausgeloest'], 'Ohne Angabe' => $art[''] ) ) ) ); }
	if ( $sit ) { $T['asp'] .= mxfn_s( 'Wo du wechselst', mxfn_balken( $top( $sit, 6 ) ) ); }
	if ( array_sum( $zeit ) > 0 ) { $T['asp'] .= mxfn_s( 'Wann du wechselst', mxfn_balken( array_filter( $zeit ) ) ); }
	if ( array_sum( $wt ) >= 7 ) { $wn = array( 1 => 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ); $sl = array(); foreach ( $wt as $k => $c ) { $sl[] = array( $wn[ $k ], (int) $c ); } $ws = mxfn_saeulen( $sl ); if ( '' !== $ws ) { $T['asp'] .= mxfn_s( 'An welchen Wochentagen', str_replace( 'class="mxfn-sa e"', 'class="mxfn-sa e z7 an"', $ws ) ); } }
	if ( $D['t'] ) {
		$mw = function ( $l ) { return $l ? array_sum( $l ) / count( $l ) : null; }; $s1 = $mw( $ts[0] ); $s0 = $mw( $ts[1] );
		$U['trg'] .= mxfn_s( 'Deine Trigger · 30 Tage', mxfn_z( array( array( '⚡', $tn[0], 'Trigger', mxfn_pfeil_neutral( $tn[0], $tn[1] ) ), null !== $s1 ? array( '🌡️', mxfn_komma( $s1 ), 'Stärke im Schnitt (von 5)', null !== $s0 ? mxfn_pfeil_weniger( $s1, $s0 ) : '' ) : null ) ), 'Der Pfeil vergleicht mit den 30 Tagen davor.' );
		if ( $ta ) { $T['trg'] .= mxfn_s( 'Was dich am häufigsten auslöst', mxfn_balken( $top( $ta, 6 ) ) ); }
		if ( $tp ) { $T['trg'] .= mxfn_s( 'Welche Aspekte reagieren', mxfn_balken( $top( $tp, 6 ) ) ); }
		if ( array_sum( $tz ) > 0 ) { $T['trg'] .= mxfn_s( 'Wann Trigger passieren', mxfn_balken( array_filter( $tz ) ) ); }
		$sm = array(); $mm = 0; foreach ( $tm as $x ) { $q = $mw( $x[1] ); if ( null === $q && ! $mm ) { continue; } $sm[] = array( $x[0], null !== $q ? round( $q, 1 ) : 0 ); if ( null !== $q ) { $mm++; } } // beginnt mit dem ersten Monat, in dem es Trigger gab
		if ( $mm >= 2 ) { $T['trg'] .= mxfn_s( 'Stärke deiner Trigger pro Monat', mxfn_saeulen( $sm ), 'Durchschnitt von 1 bis 5. Wird es schwächer, lösen dich die Dinge weniger stark aus.' ); }
	}
	if ( $gs ) {
		$gp = 0; $gn = 0; $go = 0; $gu = 0; $th = array(); foreach ( $gs as $x ) { if ( ! is_array( $x ) ) { continue; } $p = (string) ( $x['pol'] ?? '' ); if ( 'pos' === $p ) { $gp++; } elseif ( 'neg' === $p ) { $gn++; if ( '' !== trim( (string) ( $x['n'] ?? '' ) ) ) { $gu++; } } else { $go++; } $q = trim( (string) ( $x['th'] ?? '' ) ); if ( '' !== $q ) { $th[ $q ] = ( $th[ $q ] ?? 0 ) + 1; } }
		$U['gl'] .= mxfn_s( 'Deine Glaubenssätze', mxfn_z( array( array( '🌱', $gp, 'Stärkend' ), array( '🪨', $gn, 'Bremsend' ), array( '🔁', $gu, 'Davon umgewandelt' ), array( '❔', $go, 'Noch offen' ) ) ), 'Umgewandelt heißt: Du hast zu einem bremsenden Satz einen neuen, hilfreichen Satz gefunden.' );
		if ( $th ) { $T['gl'] .= mxfn_s( 'Glaubenssätze nach Thema', mxfn_balken( $top( $th, 6 ) ) ); }
	}
	if ( $WS ) { // Widerstände (seit 1.522.0): 30 Tage gegen die 30 davor, Aufschlüsselungen über 90 Tage
		$wn = array( 0, 0 ); $wl = array( 0, 0 ); $wo = 0; $wf = array(); $wg = array(); $wa = array(); $fo = mxbn_ws_formen(); $ge = mxbn_ws_gegen();
		foreach ( $WS as $x ) {
			$i = $in( $x['d'] ); if ( $i >= 0 ) { $wn[ $i ]++; } if ( 'geloest' === $x['st'] ) { $j = '' !== $x['ld'] ? $in( $x['ld'] ) : -1; if ( $j >= 0 ) { $wl[ $j ]++; } } else { $wo++; }
			if ( $x['d'] < $v90 || $x['d'] > $heute ) { continue; } $f = (string) $fo[ $x['aw'] ][0]; $wf[ $f ] = ( $wf[ $f ] ?? 0 ) + 1; $g = 'gefuehl' === $x['g'] && '' !== $x['gf'] ? $x['gf'] : (string) $ge[ $x['g'] ]; $wg[ $g ] = ( $wg[ $g ] ?? 0 ) + 1;
			if ( '' !== $x['as'] ) { $wa[ $x['as'] ][ $f ] = ( $wa[ $x['as'] ][ $f ] ?? 0 ) + 1; }
		}
		$U['ws'] .= mxfn_s( 'Deine Widerstände · 30 Tage', mxfn_z( array( array( '🛡️', $wn[0], 'Erkannt', mxfn_pfeil_neutral( $wn[0], $wn[1] ) ), array( '🕊️', $wl[0], 'Aufgelöst', mxfn_pfeil( $wl[0], $wl[1] ) ), array( '⏳', $wo, 'Noch offen' ) ) ), 'Der Pfeil vergleicht mit den 30 Tagen davor. „Noch offen“ zählt alle, die du noch nicht aufgelöst hast.' );
		if ( $wf ) { $T['ws'] .= mxfn_s( 'Wie du ausweichst', mxfn_balken( $top( $wf, 6 ) ) ); }
		if ( $wg ) { $T['ws'] .= mxfn_s( 'Wogegen du dich wehrst', mxfn_balken( $top( $wg, 6 ) ) ); }
		$Z['ws'] .= mxfn_s( 'Wie welcher Aspekt ausweicht', mxfn_liste( $paar( $wa, 3, 'Aspekt %1$s weicht meist aus mit %2$s (%3$d von %4$d Malen)' ) ), 'Welcher Aspekt sich wie gegen ein Gefühl wehrt.' );
	}
	$sm = array(); foreach ( $D['s'] as $x ) { if ( $x['d'] >= $v90 && $x['d'] <= $heute ) { $sm[ $x['ob'] ] = ( $sm[ $x['ob'] ] ?? 0 ) + 1; } }
	if ( $sm ) { $T['asp'] .= mxfn_s( 'Womit du in den Tag startest', mxfn_balken( $top( $sm, 5 ) ) ); }
	$ins = array( 'Aspektwechsel bemerkt: <b>' . mxfn_zahl( max( count( $D['a'] ), (int) ( $w['z']['a'] ?? 0 ) ) ) . '</b>' ); if ( $beob ) { $ins[] = 'Davon als Beobachter: <b>' . mxfn_zahl( $beob ) . '</b>'; }
	if ( $D['t'] ) { $ins[] = 'Trigger festgehalten: <b>' . mxfn_zahl( count( $D['t'] ) ) . '</b>'; } $ins[] = 'Gespräche mit Aspekten: <b>' . mxfn_zahl( (int) ( $w['gesp'] ?? 0 ) ) . '</b>'; if ( $WS ) { $ins[] = 'Widerstände festgehalten: <b>' . mxfn_zahl( count( $WS ) ) . '</b>'; $ins[] = 'Davon aufgelöst: <b>' . mxfn_zahl( count( array_filter( $WS, function ( $x ) { return 'geloest' === $x['st']; } ) ) ) . '</b>'; }
	if ( function_exists( 'mxbn_profile' ) ) { $pf = 0; foreach ( (array) mxbn_profile( $uid ) as $x ) { if ( ! is_array( $x ) ) { continue; } foreach ( array( 'angst', 'will', 'pol', 'poldient' ) as $k ) { if ( '' !== trim( (string) ( $x[ $k ] ?? '' ) ) ) { $pf++; break; } } } $ga = array_sum( $st ); $ins[] = 'Aspekt-Profile ausgefüllt: <b>' . $pf . ( $ga > 0 ? ' von ' . $ga : '' ) . '</b>'; }
	$T['ins'] = mxfn_liste( $ins );
	// Themenblöcke (seit 1.546.0): in allen 3 Reitern dieselben Themen in derselben Reihenfolge, je Thema eine Farbe
	$TH = array( 'asp' => array( '🎭', 'Aspekte', '#4f9a45', 'Wer am Steuer ist' ), 'trg' => array( '⚡', 'Trigger', '#d9822b', 'Was dich auslöst' ), 'gl' => array( '💭', 'Glaubenssätze', '#0e9aa7', 'Was du glaubst' ), 'ws' => array( '🛡️', 'Widerstände', '#8c5a3c', 'Wogegen du dich wehrst' ), 'rad' => array( '🎡', 'Rad der Aspekte', '#3f6fb5', 'Wie frei deine Aspekte sind' ) );
	$bk = function ( $X, $cl ) use ( $TH ) { $o = ''; foreach ( $TH as $k => $q ) { if ( ! empty( $X[ $k ] ) ) { $o .= mxfb_blk( $q[2], $q[0], $q[1], $q[3], $X[ $k ], isset( $cl[ $k ] ) ? $cl[ $k ] : '' ); } } return $o; };
	$u = '' === trim( implode( '', $U ) ) ? '' : '<div class="mxfb-grid">' . $bk( $U, array( 'asp' => 'voll sp2' ) ) . '</div>';
	$mit = mxfn_zus_html( $uid, 'selbst' ); $Z['mit'] = $mit;
	$zus = ''; if ( '' !== trim( $Z['mit'] ) ) { $zus .= mxfb_blk( '#5e6672', '🔗', 'Mit anderen Bereichen', 'Wie deine Selbsterkenntnis mit dem Rest zusammenhängt', $Z['mit'] ); }
	$zb = $bk( $Z, array( 'asp' => 'sp2', 'trg' => '', 'ws' => '' ) ); $zus .= $zb; if ( '' !== trim( $zus ) ) { $zus = '<div class="mxfb-grid eins">' . $zus . '</div>'; }
	$det = $bk( $T, array( 'asp' => 'cl2', 'trg' => 'cl2', 'gl' => '', 'ws' => '' ) ); $det .= mxfb_blk( '#5e6672', '📋', 'Insgesamt', 'Alles, was du bisher festgehalten hast', $T['ins'] ); if ( '' !== trim( $det ) ) { $det = '<div class="mxfb-grid eins">' . $det . '</div>'; }
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'zus' => $zus, 'det' => $det, 'eigene_zus' => 1,
		'e_u' => array( 'Wo stehst du gerade?', 'Alles aus den letzten 30 Tagen. Ein Pfeil vergleicht mit den 30 Tagen davor.' ),
		'e_z' => array( 'Was hängt womit zusammen?', 'Aus deinen Einträgen der letzten 90 Tage. Hier steht nur, was sich deutlich zeigt.' ),
		'e_d' => array( 'Alle Zahlen zum Nachlesen.', 'Nach Thema sortiert. Wenn nichts anderes dabeisteht, gelten die letzten 90 Tage.' ) );
}

// Matrix & Realität: Verlauf pro Monat, nach Art, deine Muster (wann es dir auffällt, worum es geht)
// Letzte 7 Tage in Matrix & Realität: eine Spalte je Art, ausgeschrieben (am Handy gibt es kein Darüberfahren mit der Maus)
// Matrix & Realität (neu in 1.506.0): die vier Arten in 30 Tagen mit Vergleich, dein Rhythmus, in welchem Zustand es dir auffällt.
// Aufschlüsselungen (was, wo, wann, Wochentag) zählen die letzten 90 Tage. Einträge ohne Uhrzeit zählen bei der Tageszeit nicht mit.
// Die Kachel „Muster & Zahlen“ im Bereich selbst ist dafür raus (Entscheidung 19.11.2026).
function mxfn_tageszeit( $stunde ) { $s = (int) $stunde; return $s >= 5 && $s < 11 ? 'Morgens' : ( $s >= 11 && $s < 17 ? 'Mittags' : ( $s >= 17 && $s < 23 ? 'Abends' : 'Nachts' ) ); }
// Einträge aus Matrix & Realität (alle vier Arten), neueste zuerst; je Eintrag: ts, di (Tag), y, m, z (Uhrzeit oder leer), a (Art), w (was auffiel), wo (Ort)
function mxfn_matrix_liste( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$r = function_exists( 'mxbn_rs_ueb' ) ? (array) mxbn_rs_ueb( $uid, 5000 ) : array(); $l = array();
	foreach ( (array) ( $r['l'] ?? array() ) as $x ) { if ( ! is_array( $x ) ) { continue; } if ( empty( $x['di'] ) ) { $x['di'] = wp_date( 'Y-m-d', (int) ( $x['ts'] ?? 0 ) ); } $l[] = $x; }
	return $c[ $uid ] = array( 'n' => (array) ( $r['n'] ?? array() ), 'l' => $l );
}
function mxfn_k_matrix( $uid ) {
	if ( ! function_exists( 'mxbn_rs_ueb' ) ) { return mxfn_leer( 'Matrix & Realität ist gerade nicht verfügbar.' ); }
	$r = mxfn_matrix_liste( $uid ); $n = $r['n']; $li = $r['l']; $nm = array( 's' => array( '🔀', 'Reality Switch' ), 'r' => array( '🧩', 'Realitätsbruch' ), 'b' => array( '⏳', 'Bewusstseinsbruch' ), 't' => array( '✨', 'Traumzeichen im Alltag' ) );
	if ( function_exists( 'mxbn_rs_arten' ) ) { foreach ( mxbn_rs_arten() as $a ) { if ( isset( $nm[ $a['k'] ] ) ) { $nm[ $a['k'] ][1] = (string) $a['n']; } } }
	$tot = 0; foreach ( $nm as $k => $x ) { $tot += (int) ( $n[ $k ] ?? 0 ); }
	if ( ! $tot ) { return mxfn_leer( 'Halte in Matrix & Realität fest, wenn etwas plötzlich anders ist. Dann erkennst du hier deine Muster.' ); }
	$heute = mxfn_heute(); $v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 ); $v90 = mxfn_plus( $heute, -89 );
	$a1 = array_fill_keys( array_keys( $nm ), 0 ); $a0 = $a1; $t1 = array(); $t0 = array(); $mo = array(); $zeit = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 ); $oz = 0; $wor = array(); $ort = array(); $wt = array_fill( 1, 7, 0 ); $E = array(); $erst = '';
	for ( $i = 5; $i >= 0; $i-- ) { $t = strtotime( gmdate( 'Y-m-15', strtotime( $heute . ' 12:00:00 UTC' ) ) . ' -' . $i . ' month' ); $mo[ gmdate( 'Y-n', $t ) ] = array( array( 1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' )[ (int) gmdate( 'n', $t ) ], 0 ); }
	foreach ( $li as $x ) {
		$d = (string) $x['di']; $a = (string) ( $x['a'] ?? '' ); if ( '' === $erst || $d < $erst ) { $erst = $d; }
		if ( $d >= $v30 && $d <= $heute ) { if ( isset( $a1[ $a ] ) ) { $a1[ $a ]++; } $t1[ $d ] = 1; } elseif ( $d >= $v60 && $d <= $b60 ) { if ( isset( $a0[ $a ] ) ) { $a0[ $a ]++; } $t0[ $d ] = 1; }
		$mk = (int) ( $x['y'] ?? 0 ) . '-' . (int) ( $x['m'] ?? 0 ); if ( isset( $mo[ $mk ] ) ) { $mo[ $mk ][1]++; }
		if ( $d < $v90 ) { continue; } $E[ $d ] = 1;
		$z = (string) ( $x['z'] ?? '' ); if ( '' === $z ) { $oz++; } else { $zeit[ mxfn_tageszeit( (int) substr( $z, 0, 2 ) ) ]++; }
		foreach ( array_filter( array_map( 'trim', explode( ' · ', (string) ( $x['w'] ?? '' ) ) ) ) as $q ) { if ( 'Anderes' !== $q ) { $wor[ $q ] = ( $wor[ $q ] ?? 0 ) + 1; } }
		$o = trim( (string) ( $x['wo'] ?? '' ) ); if ( '' !== $o ) { $ort[ $o ] = ( $ort[ $o ] ?? 0 ) + 1; }
		$wt[ (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) ) ]++;
	}
	$n30 = array_sum( $a1 ); $n0 = array_sum( $a0 ); $tg1 = count( $t1 ); $tg0 = count( $t0 ); $top = $a1; arsort( $top ); $tk = (string) array_key_first( $top );
	$satz = 'In den letzten 30 Tagen hast du ' . $n30 . ( 1 === $n30 ? ' Eintrag' : ' Einträge' ) . ' an ' . $tg1 . ( 1 === $tg1 ? ' Tag' : ' Tagen' ) . ' gemacht, ' . mxfn_gegen( $n30, $n0 ) . '.' . ( $n30 >= 3 && $top[ $tk ] > 0 ? ' Am häufigsten: ' . $nm[ $tk ][1] . '.' : '' );
	$z = array( array( '🌐', $n30, 'Einträge in 30 Tagen', mxfn_pfeil( $n30, $n0 ) ), array( '📆', $tg1 . ' / 30', 'Tage mit Eintrag', mxfn_pfeil( $tg1, $tg0 ) ), array( '🔁', mxfn_komma( $n30 / ( 30 / 7 ) ), 'im Schnitt pro Woche' ) );
	// Überblick: die vier Arten in 30 Tagen, jede mit Vergleich, und der Verlauf pro Monat
	$mx = max( 1, max( $a1 ) ); $zl = '';
	foreach ( $nm as $k => $x ) { $zl .= '<div class="mxfn-b"><span>' . $x[0] . ' ' . str_replace( array( 'Bewusstseinsbruch', 'Realitätsbruch' ), array( 'Bewusst&shy;seins&shy;bruch', 'Realitäts&shy;bruch' ), esc_html( $x[1] ) ) . '</span><i><u style="width:' . (int) round( 100 * $a1[ $k ] / $mx ) . '%;background:' . ( 't' === $k ? '#b8368c' : '#0e8f9b' ) . '"></u></i><b>' . (int) $a1[ $k ] . ' ' . mxfn_pfeil( $a1[ $k ], $a0[ $k ] ) . '</b></div>'; }
	// Aufbau in Themenblöcken (seit 1.550.0), wie in Selbsterkenntnis
	$u = '<div class="mxfb-grid">' . mxfb_blk( '#0e8f9b', '🔀', 'Die vier Arten', '30 Tage, Pfeil = Vergleich mit den 30 Tagen davor', '<div class="mxfn-bs">' . $zl . '</div>' ) . mxfb_blk( '#3f6fb5', '📊', 'Verlauf pro Monat', 'Alle vier Arten zusammen, 6 Monate', mxfn_saeulen( array_values( $mo ) ) ) . '</div>';
	// Zusammenhänge: wer an Tagen mit Eintrag am Steuer ist (ab 8 Tagen mit Eintrag und Aspekt)
	$zus = '';
	if ( function_exists( 'mxbo_alle' ) ) {
		$map = function_exists( 'mxbn_map' ) ? mxbn_map( $uid ) : array(); $az = array(); $at = array();
		foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( ! is_array( $x ) || 'a' !== (string) ( $x['k'] ?? '' ) || '' === trim( (string) ( $x['w'] ?? '' ) ) || empty( $x['ts'] ) ) { continue; } $d = function_exists( 'mxbo_tag' ) ? (string) mxbo_tag( (int) $x['ts'] ) : wp_date( 'Y-m-d', (int) $x['ts'] ); if ( ! isset( $E[ $d ] ) ) { continue; } $ob = function_exists( 'mxbn_ober' ) ? (string) mxbn_ober( $x['w'], $map ) : ''; if ( '' === $ob ) { $ob = (string) $x['w']; } $az[ $ob ][ $d ] = 1; $at[ $d ] = 1; }
		if ( count( $at ) >= 8 ) { $tn = 0; $ta = ''; foreach ( $az as $k => $dd ) { if ( count( $dd ) > $tn ) { $tn = count( $dd ); $ta = (string) $k; } } if ( $tn >= 3 ) { $zus .= mxfn_s( 'Wer an diesen Tagen am Steuer ist', '<p class="mxfn-zy">An Tagen mit Eintrag ist am häufigsten <b>' . esc_html( $ta ) . '</b> am Steuer (an ' . $tn . ' von ' . count( $at ) . ' Tagen).</p>', 'Aus deinen Aspektwechseln der letzten 90 Tage.' ); } }
	}
	$mit = mxfn_zus_html( $uid, 'matrix' ); $zb = '';
	if ( '' !== trim( $zus ) ) { $zb .= mxfb_blk( '#4f9a45', '🎭', 'Aspekte', 'Wer an diesen Tagen am Steuer ist', $zus ); }
	if ( '' !== trim( $mit ) ) { $zb .= mxfb_blk( '#5e6672', '🔗', 'Mit anderen Bereichen', 'Wie Matrix & Realität mit dem Rest zusammenhängt', $mit ); }
	$zus = '' === $zb ? '' : '<div class="mxfb-grid eins">' . $zb . '</div>';
	// Alles im Detail: was, wo, wann, Wochentag (90 Tage)
	$det = '';
	$dg = '';
	if ( $wor ) { arsort( $wor ); $dg .= mxfb_blk( '#d9822b', '👁', 'Was dir auffällt', '90 Tage', mxfn_balken( array_slice( $wor, 0, 6, true ) ) ); }
	if ( $ort ) { arsort( $ort ); $dg .= mxfb_blk( '#8c5a3c', '📍', 'Wo es passiert', '90 Tage', mxfn_balken( array_slice( $ort, 0, 8, true ) ) ); }
	if ( array_sum( $zeit ) > 0 ) { $dg .= mxfb_blk( '#3f6fb5', '🕐', 'Wann am Tag', '90 Tage' . ( $oz ? ' · ' . $oz . ( 1 === $oz ? ' Eintrag' : ' Einträge' ) . ' ohne Uhrzeit zählen nicht mit' : '' ), mxfn_balken( array_filter( $zeit ) ) ); }
	if ( array_sum( $wt ) >= 7 ) { $wn = array( 1 => 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ); $sa = array(); foreach ( $wt as $k => $c ) { $sa[] = array( $wn[ $k ], (int) $c ); } $ws = mxfn_saeulen( $sa ); if ( '' !== $ws ) { $dg .= mxfb_blk( '#4f9a45', '📅', 'An welchen Wochentagen', '90 Tage', str_replace( 'class="mxfn-sa e"', 'class="mxfn-sa e z7 an"', $ws ) ); } }
	$det = '' === $dg ? '' : '<div class="mxfb-grid">' . $dg . '</div>';
	$det .= '<div class="mxfb-grid eins">' . mxfb_blk( '#5e6672', '📋', 'Insgesamt', 'Alles, was du bisher festgehalten hast', '<p class="mxfn-h">Insgesamt: <b>' . mxfn_zahl( $tot ) . ( 1 === $tot ? ' Eintrag' : ' Einträge' ) . '</b>' . ( '' !== $erst ? ' seit dem ' . esc_html( mxfn_datum( $erst ) ) . substr( $erst, 0, 4 ) : '' ) . '.</p>' ) . '</div>';
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'zus' => $zus, 'det' => $det, 'eigene_zus' => 1,
		'e_u' => array( 'Wo stehst du gerade?', 'Alles aus den letzten 30 Tagen. Ein Pfeil vergleicht mit den 30 Tagen davor.' ),
		'e_z' => array( 'Was hängt womit zusammen?', 'Aus deinen Einträgen der letzten 90 Tage. Hier steht nur, was sich deutlich zeigt.' ),
		'e_d' => array( 'Alle Zahlen zum Nachlesen.', 'Nach Thema sortiert, gezählt werden die letzten 90 Tage.' ) );
}

// Nachtlabor (neu in 1.500.0): oben der gewählte Fokus mit Stufe und nächstem Schritt, dann die Traumkurve der letzten 30 Tage (ein Kästchen je Traum)
// und was bei dir wirkt. Alles vergleicht die letzten 30 Tage mit den 30 davor; der eigene Umschalter Woche/Monat/Jahr ist raus.
// Was die Erinnerung beeinflusst (Angaben aus dem Check-in im Klartraum-Unterricht), mit derselben strengen Schwelle wie alle Zusammenhänge: 8 Nächte mit, 8 ohne, 20 Punkte Unterschied
function mxfn_nacht_faktoren( $uid ) {
	if ( ! function_exists( 'mxkt_log' ) || ! function_exists( 'mxkt_faktoren' ) || ( function_exists( 'mxkt_ok' ) && ! mxkt_ok() ) || (int) $uid !== (int) get_current_user_id() ) { return ''; }
	$tg = mxfn_nacht_tage( $uid ); $l = (array) mxkt_log(); $z = array();
	foreach ( (array) mxkt_faktoren() as $k => $lab ) {
		$mit = array( 0, 0 ); $ohne = array( 0, 0 );
		foreach ( $l as $d => $x ) { if ( ! is_array( $x ) || ! isset( $x['_f'] ) || ! isset( $tg[ $d ] ) ) { continue; } $e = $tg[ $d ][0] ? 1 : 0; if ( in_array( $k, (array) $x['_f'], true ) ) { $mit[0]++; $mit[1] += $e; } else { $ohne[0]++; $ohne[1] += $e; } }
		if ( $mit[0] < 8 || $ohne[0] < 8 ) { continue; } $a = 100 * $mit[1] / $mit[0]; $b = 100 * $ohne[1] / $ohne[0]; if ( abs( $a - $b ) < 20 ) { continue; }
		$z[] = array( abs( $a - $b ), $a > $b, '<li><b>' . esc_html( (string) $lab ) . '</b><small>Traum erinnert in ' . (int) $mit[1] . ' von ' . (int) $mit[0] . ' Nächten, sonst in ' . (int) $ohne[1] . ' von ' . (int) $ohne[0] . '</small></li>' );
	}
	if ( ! $z ) { return ''; } usort( $z, function ( $p, $q ) { return $q[0] <=> $p[0]; } ); $gut = ''; $schl = '';
	foreach ( $z as $x ) { if ( $x[1] ) { $gut .= $x[2]; } else { $schl .= $x[2]; } }
	return mxfn_s( 'Was deine Erinnerung beeinflusst', ( '' !== $gut ? '<p class="mxfn-gh2">Danach erinnerst du dich öfter</p><ul class="mxfn-gs gut">' . $gut . '</ul>' : '' ) . ( '' !== $schl ? '<p class="mxfn-gh2">Danach erinnerst du dich seltener</p><ul class="mxfn-gs acht">' . $schl . '</ul>' : '' ), 'Aus den Angaben in deinem Check-in. Hier steht nur, was sich deutlich zeigt.' );
}
// Abgehakte Übungen im Nachtlabor und Tage mit Hypnose in einem Zeitraum: array( Übungen (Name => Anzahl), Tage geübt, Tage mit Hypnose )
function mxfn_nacht_uebungen( $uid, $von, $bis ) {
	$ub = array(); $ut = array(); $hy = 0;
	if ( function_exists( 'mxnl_ticks' ) && function_exists( 'mxnl_plan' ) ) {
		$lab = (array) mxnl_plan(); if ( function_exists( 'mxkl_tag_alle' ) ) { $lab = (array) mxkl_tag_alle() + $lab; }
		foreach ( (array) mxnl_ticks( $uid ) as $d => $l ) {
			if ( $d < $von || $d > $bis ) { continue; }
			foreach ( (array) $l as $k ) { if ( ! isset( $lab[ $k ] ) ) { continue; } $nm = function_exists( 'mxnl_uebung_name' ) ? (string) mxnl_uebung_name( (string) $k, (string) $lab[ $k ] ) : (string) $lab[ $k ]; $ub[ $nm ] = ( $ub[ $nm ] ?? 0 ) + 1; $ut[ $d ] = 1; }
		}
	}
	$em = get_user_meta( $uid, 'mxnl_ent', true ); foreach ( is_array( $em ) ? $em : array() as $d => $n ) { if ( (string) $d >= $von && (string) $d <= $bis && (int) $n > 0 ) { $hy++; $ut[ (string) $d ] = 1; } }
	arsort( $ub ); if ( $hy ) { $ub['🌀 Hypnose und geführte Meditation'] = $hy; arsort( $ub ); }
	return array( $ub, count( $ut ), $hy );
}
function mxfn_k_nacht( $uid ) {
	$heute = mxfn_heute(); $v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 );
	if ( ! function_exists( 'mxnn_weg' ) || ! function_exists( 'mxtr_t' ) ) {
		if ( function_exists( 'mxnl_kurve_html' ) ) { $k = (string) mxnl_kurve_html(); if ( '' !== trim( wp_strip_all_tags( $k ) ) ) { return '<div class="mxfn-alt">' . $k . '</div>'; } }
		return mxfn_leer( 'Hier erscheint deine Auswertung ab deinem ersten Traum.' );
	}
	$w = (array) mxnn_weg( $uid ); $zw = (array) ( $w['z'] ?? array() ); $tg = mxfn_nacht_tage( $uid );
	if ( ! (int) ( $zw['er'] ?? 0 ) ) { return mxfn_leer( 'Hier erscheint deine Auswertung ab deinem ersten Traum: dein Fokus mit seiner Stufe, deine Traumkurve und was bei dir wirkt.' ); }
	$seq = mxfn_nacht_seq( $uid ); $s1 = mxfn_nacht_sum( $seq, $v30, $heute ); $s0 = mxfn_nacht_sum( $seq, $v60, $b60 );
	$q1 = mxfn_nacht_q( $uid, $tg, $v30, $heute ); $q0 = mxfn_nacht_q( $uid, $tg, $v60, $b60 );
	$satz = null !== $q1 ? 'Deine Erinnerungsquote liegt bei ' . $q1 . ' %: an so vielen Tagen erinnerst du dich an einen Traum' . ( null !== $q0 ? ( $q1 > $q0 ? ', öfter als in den 30 Tagen davor (' . $q0 . ' %)' : ( $q1 < $q0 ? ', seltener als in den 30 Tagen davor (' . $q0 . ' %)' : ', so oft wie in den 30 Tagen davor' ) ) : '' ) . '.' : 'In den letzten 30 Tagen hast du keine Nacht eingetragen.';
	// Der gewählte Fokus
	$fk = function_exists( 'mxnn_fokusse' ) ? (array) mxnn_fokusse() : array(); $ex = function_exists( 'mxnn_exp' ) ? (array) mxnn_exp( $uid ) : array(); $f = (string) ( $ex['f'] ?? '' );
	if ( ! isset( $fk[ $f ] ) ) { $f = (int) ( $zw['er'] ?? 0 ) >= 5 ? 'klar' : 'erinnern'; }
	// Drei Zahlen: Träume, die Zahl zum Fokus, Träume in Folge
	$fz = array( 'klar' => array( '✨', $s1['kl'], $s0['kl'], 'Klarträume in 30 Tagen' ), 'astral' => array( '🌌', $s1['as'], $s0['as'], 'Astralreisen in 30 Tagen' ), 'hypno' => array( '🌀', $s1['hy'], $s0['hy'], 'Hypnagoge Erlebnisse in 30 Tagen' ) );
	$y = $fz[ $f ] ?? array( '✨', $s1['kl'] + $s1['as'], $s0['kl'] + $s0['as'], 'Klarträume und Astralreisen in 30 Tagen' );
	$jetzt = (int) ( $zw['jetzt'] ?? 0 ); $best = max( $jetzt, (int) ( $zw['serie'] ?? 0 ) );
	$z = array( array( '🌙', (int) $s1['n'], 'Träume in 30 Tagen', mxfn_pfeil( $s1['n'], $s0['n'] ) ), array( $y[0], (int) $y[1], $y[3], mxfn_pfeil( $y[1], $y[2] ) ), array( '🔥', $jetzt, 'Eingetragene Träume in Folge' . ( $best > 0 ? ' · beste Serie ' . $best : '' ) ) );
	$u = ''; $ft = ''; $ub2 = ''; $ub3 = ''; $d1 = ''; $d2 = ''; $d3 = ''; $d4 = '';
	// 1. Dein Fokus: Stufe und nächster Schritt, darunter kurz die anderen Wege
	$wege = (array) ( $w['wege'] ?? array() );
	if ( isset( $wege[ $f ], $fk[ $f ] ) ) {
		$stand = function ( $wg ) { $s = (array) ( $wg['s'] ?? array() ); $ok = 0; foreach ( $s as $x ) { if ( ! empty( $x['ok'] ) ) { $ok++; } } return array( $ok, count( $s ) ); };
		list( $ok, $n ) = $stand( $wege[ $f ] ); $st = (array) ( $wege[ $f ]['s'] ?? array() ); $dr = (int) ( $wege[ $f ]['dran'] ?? -1 );
		$in = '<div class="mxfn-fort"><b>Stufe ' . $ok . ' von ' . $n . '</b><i><u style="width:' . (int) round( 100 * $ok / max( 1, $n ) ) . '%"></u></i></div>';
		if ( $dr >= 0 && isset( $st[ $dr ] ) ) { $x = $st[ $dr ]; $in .= '<p class="mxfn-zy">Als Nächstes: <b>' . esc_html( (string) $x['t'] ) . '</b> · ' . esc_html( (string) $x['s'] ) . ( (int) $x['z'] > 1 ? ' (' . (int) $x['n'] . ' von ' . (int) $x['z'] . ')' : '' ) . '</p>'; }
		elseif ( $n ) { $in .= '<p class="mxfn-zy">Du hast alle Stufen dieses Weges geschafft.</p>'; }
		$an = ''; foreach ( $fk as $k => $x ) { if ( $k === $f || ! isset( $wege[ $k ] ) ) { continue; } list( $o2, $n2 ) = $stand( $wege[ $k ] ); $an .= '<span><small>' . $x[0] . ' ' . esc_html( (string) $x[1] ) . '</small><b>' . $o2 . ' / ' . $n2 . '</b></span>'; }
		if ( '' !== $an ) { $in .= '<p class="mxfn-gh2">Deine anderen Wege (Stufe)</p><div class="mxfn-st kl">' . $an . '</div>'; }
		$ft = mxfb_blk( '#3f6fb5', '🎯', 'Dein Fokus: ' . $fk[ $f ][0] . ' ' . (string) $fk[ $f ][1], 'Stufe und nächster Schritt', $in );
	}
	// 2. Die Traumkurve: 30 Tage, ein Kästchen je Traum
	$bars = ''; $da = array();
	for ( $i = 29; $i >= 0; $i-- ) {
		$t = mxfn_plus( $heute, -$i ); $x = $seq[ $t ] ?? null; $tt = mxfn_wtag( $t ) . ' ' . mxfn_datum( $t ) . ': ';
		if ( $x && $x['seg'] ) { $sg = ''; foreach ( array_slice( $x['seg'], 0, 4 ) as $s ) { $sg .= '<u class="' . $s . '"></u>'; $da[ $s ] = 1; } $nn = count( $x['seg'] ); $bars .= '<i title="' . esc_attr( $tt . $nn . ( 1 === $nn ? ' Eintrag' : ' Einträge' ) ) . '">' . $sg . '</i>'; }
		elseif ( $x && $x['x0'] ) { $da['n'] = 1; $bars .= '<i class="n" title="' . esc_attr( $tt . 'nichts erinnert' ) . '"><u></u></i>'; }
		else { $bars .= '<i title="' . esc_attr( $tt . 'kein Eintrag' ) . '"></i>'; }
	}
	$lg = ''; foreach ( array( 'e' => 'Traum nachts', 'm' => 'Traum mittags', 'k' => 'Klartraum oder Astralreise', 'y' => 'hypnagog', 'n' => 'nichts erinnert' ) as $k => $t ) { if ( isset( $da[ $k ] ) ) { $lg .= '<span><i class="' . $k . '"></i>' . $t . '</span>'; } }
	$ub2 = mxfn_s( 'Deine Traumkurve · 30 Tage', '<div class="mxfn-tk">' . $bars . '</div><p class="mxfn-tkl"><span>' . esc_html( mxfn_datum( $v30 ) ) . '</span><span>heute</span></p>' . ( '' !== $lg ? '<p class="mxfn-leg l">' . $lg . '</p>' : '' ), 'Ein Kästchen je Traum. Leere Tage haben keinen Eintrag.' );
	// 3. Was bei dir wirkt: Technik und Intention, erst ab 5 Nächten
	$wk = array(); foreach ( (array) ( $w['tw'] ?? array() ) as $x ) { if ( (int) $x[2] >= 5 ) { $wk[] = array( '🧪 ' . (string) $x[0], (int) $x[1], (int) $x[2] ); } } foreach ( (array) ( $w['int']['l'] ?? array() ) as $x ) { if ( (int) $x[2] >= 5 ) { $wk[] = array( '💡 ' . (string) $x[0], (int) $x[1], (int) $x[2] ); } }
	usort( $wk, function ( $p, $q ) { return ( $q[1] / $q[2] <=> $p[1] / $p[2] ) ?: ( $q[2] - $p[2] ); } );
	if ( $wk ) { $bz = ''; foreach ( array_slice( $wk, 0, 5 ) as $x ) { $bz .= '<div class="mxfn-b"><span>' . esc_html( $x[0] ) . '</span><i><u style="width:' . (int) round( 100 * $x[1] / $x[2] ) . '%"></u></i><b>' . $x[1] . ' / ' . $x[2] . '</b></div>'; } $ub3 = mxfn_s( 'Was bei dir wirkt', '<div class="mxfn-bs">' . $bz . '</div>', 'Technik (🧪) und Intention (💡): in so vielen Nächten hat es geklappt.' ); }
	else { $ub3 = mxfn_s( 'Was bei dir wirkt', '<p class="mxfn-h">Das zeigt sich, sobald du eine Technik oder Intention in mindestens fünf Nächten ausprobiert und eingetragen hast, ob es geklappt hat.</p>' ); }
	// Zusammenhänge: was die Erinnerung beeinflusst
	$zus = mxfn_nacht_faktoren( $uid ); $ent = function ( $x ) { return preg_replace( '~<h4>.*?</h4>~s', '', (string) $x, 1 ); };
	$zus = '' === trim( (string) $zus ) ? '' : '<div class="mxfb-grid eins">' . mxfb_blk( '#8c5a3c', '🔎', 'Was deine Erinnerung beeinflusst', 'Aus deinem Check-in', $ent( $zus ) ) . '</div>';
	// Alles im Detail
	$det = '';
	$erl = array_filter( array( 'Träume' => $s1['n'], 'Präluzide Träume (kurz davor)' => $s1['pr'], 'Klarträume' => $s1['kl'], 'Zeichen im Traum erkannt' => $s1['tz'], 'Hypnagoge Erlebnisse' => $s1['hy'], 'Astral-Übungen' => $s1['av'], 'Astralreisen' => $s1['as'] ) );
	if ( $erl ) { $d1 .= mxfn_s( 'Was du erlebt hast · 30 Tage', mxfn_balken( $erl ) ); }
	if ( $s1['kc'] >= 3 ) { $k1 = $s1['ks'] / $s1['kc']; $d1 .= mxfn_s( 'Wie klar du dich erinnerst', '<p class="mxfn-zy">Im Schnitt <b>' . mxfn_komma( $k1 ) . ' von 5</b>' . ( $s0['kc'] >= 3 ? ', ' . ( round( $k1, 1 ) > round( $s0['ks'] / $s0['kc'], 1 ) ? 'klarer als' : ( round( $k1, 1 ) < round( $s0['ks'] / $s0['kc'], 1 ) ? 'weniger klar als' : 'so klar wie' ) ) . ' in den 30 Tagen davor (' . mxfn_komma( $s0['ks'] / $s0['kc'] ) . ')' : '' ) . '.</p>', 'Die Klarheit, die du bei deinen Träumen der letzten 30 Tage angegeben hast.' ); }
	$s9 = mxfn_nacht_sum( $seq, mxfn_plus( $heute, -89 ), $heute );
	if ( $s9['nacht'] && $s9['mittag'] ) { $d1 .= mxfn_s( 'Nacht und Mittagsschlaf · 90 Tage', '<table class="mxfn-t"><tr><th></th><th>Träume</th><th>davon Klartraum oder Astral</th></tr><tr><td>🌙 Nacht</td><td>' . (int) $s9['nacht'] . '</td><td>' . (int) $s9['nk'] . '</td></tr><tr><td>☀️ Mittagsschlaf</td><td>' . (int) $s9['mittag'] . '</td><td>' . (int) $s9['mk'] . '</td></tr></table>' ); }
	// Traumatlas in Kurzform
	if ( function_exists( 'mxnn_atlas' ) ) {
		$at = (array) mxnn_atlas( $uid ); $al = array();
		foreach ( array( 'zeichen' => '🗝 Zeichen', 'orte' => '📍 Orte', 'personen' => '👥 Personen', 'gefuehle' => '💗 Gefühle' ) as $k => $t ) { $p = array(); foreach ( array_slice( (array) ( $at[ $k ] ?? array() ), 0, 3 ) as $x ) { $p[] = esc_html( (string) $x[0] ) . ' <small>' . (int) $x[1] . '×</small>'; } if ( $p ) { $al[] = '<b>' . $t . ':</b> ' . implode( ' · ', $p ); } }
		if ( $al ) { $d2 .= mxfn_s( 'Was in deinen Träumen wiederkehrt', mxfn_liste( $al ), 'Das Häufigste aus allen deinen Träumen. Alles Weitere zeigt der Traumatlas im Nachtlabor.' ); }
	}
	// Träume und Klarträume pro Monat
	$mo = array(); $mk = array(); $mn = array( 1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' );
	for ( $i = 5; $i >= 0; $i-- ) { $t = strtotime( gmdate( 'Y-m-15', strtotime( $heute . ' 12:00:00 UTC' ) ) . ' -' . $i . ' month' ); $mo[ gmdate( 'Y-m', $t ) ] = array( $mn[ (int) gmdate( 'n', $t ) ], 0 ); $mk[ gmdate( 'Y-m', $t ) ] = array( $mn[ (int) gmdate( 'n', $t ) ], 0 ); }
	foreach ( $tg as $d => $x ) { $k = substr( $d, 0, 7 ); if ( isset( $mo[ $k ] ) ) { $mo[ $k ][1] += $x[0]; $mk[ $k ][1] += $x[1]; } }
	$d3 .= mxfn_s( 'Nächte mit Traum pro Monat', mxfn_saeulen( array_values( $mo ) ), 'Die letzten 6 Monate.' );
	$ks = mxfn_saeulen( array_values( $mk ) );
	$d3 .= mxfn_s( 'Klarträume und Astralreisen pro Monat', '' !== $ks ? '<div class="mxfn-gold">' . $ks . '</div>' : '<p class="mxfn-h">In den letzten 6 Monaten noch keiner eingetragen.</p>' );
	// Deine Übungen im Nachtlabor, mit Hypnose
	list( $ub, $utn, $hy ) = mxfn_nacht_uebungen( $uid, $v30, $heute ); list( , $utv ) = mxfn_nacht_uebungen( $uid, $v60, $b60 );
	if ( $ub ) { $d4 .= mxfn_s( 'Deine Übungen · 30 Tage', '<p class="mxfn-zy">An <b>' . $utn . ' von 30 Tagen</b> geübt, ' . esc_html( mxfn_gegen( $utn, $utv ) ) . '.</p>' . mxfn_balken( array_slice( $ub, 0, 8, true ) ), 'Abgehakte Übungen im Nachtlabor. Hypnose und geführte Meditation zählen je Tag.' ); }
	// Die drei Grundlagen, die bei jedem Fokus gleich sind: Intention gesetzt, Entspannung genutzt, Traum eingetragen (Tage in 30 Tagen, mit den 30 davor verglichen)
	$gr = function ( $von, $bis ) use ( $uid, $tg ) {
		$ti = array(); if ( function_exists( 'mxtr_vorsaetze' ) ) { foreach ( (array) mxtr_vorsaetze( $uid, 400 ) as $r ) { $d = (string) $r->tag; if ( $d >= $von && $d <= $bis && '' !== trim( (string) ( $r->text ?? '' ) . (string) ( $r->art ?? '' ) ) ) { $ti[ $d ] = 1; } } }
		$te = array(); $em = get_user_meta( $uid, 'mxnl_ent', true ); foreach ( is_array( $em ) ? $em : array() as $d => $n ) { if ( (string) $d >= $von && (string) $d <= $bis && (int) $n > 0 ) { $te[ (string) $d ] = 1; } }
		$tj = 0; foreach ( (array) $tg as $d => $x ) { if ( (string) $d >= $von && (string) $d <= $bis ) { $tj++; } }
		return array( count( $ti ), count( $te ), $tj );
	};
	$g1 = $gr( $v30, $heute ); $g0 = $gr( $v60, $b60 ); $gz = '';
	foreach ( array( array( '💡 Intention gesetzt', 0 ), array( '🌀 Entspannung genutzt', 1 ), array( '📓 Traumjournal-Eintrag', 2 ) ) as $x ) { $gz .= '<div class="mxfn-b"><span>' . esc_html( $x[0] ) . '</span><i><u style="width:' . (int) round( 100 * $g1[ $x[1] ] / 30 ) . '%"></u></i><b>' . (int) $g1[ $x[1] ] . ' / 30</b></div>'; }
	$gl = mxfn_s( 'Deine Grundlagen · 30 Tage', '<div class="mxfn-bs">' . $gz . '</div><p class="mxfn-zy">' . ( $g1[0] + $g1[1] + $g1[2] > $g0[0] + $g0[1] + $g0[2] ? 'Mehr' : ( $g1[0] + $g1[1] + $g1[2] < $g0[0] + $g0[1] + $g0[2] ? 'Weniger' : 'So viel' ) ) . ' als in den 30 Tagen davor (Intention ' . (int) $g0[0] . ', Entspannung ' . (int) $g0[1] . ', Eintrag ' . (int) $g0[2] . ').</p>', 'In so vielen von 30 Tagen hast du es gemacht. Gilt für alle vier Wege: Erinnerung, Luzid, Hypnagog und Astral.' );
	// Aufbau in Themenblöcken (seit 1.551.0), wie in Selbsterkenntnis
	$ub = $ft .  mxfb_blk( '#0e9aa7', '📈', 'Deine Traumkurve', '30 Tage, ein Kästchen je Traum', $ent( $ub2 ) ) . mxfb_blk( '#d9822b', '🧪', 'Was bei dir wirkt', 'Technik und Intention', $ent( $ub3 ) ) . mxfb_blk( '#3f6fb5', '🧱', 'Deine Grundlagen', 'Intention, Entspannung, Traumjournal', $ent( $gl ) );
	$u = '' === trim( $ub ) ? '' : '<div class="mxfb-grid">' . $ub . '</div>';
	$dg = mxfb_blk( '#4f9a45', '🌙', 'Was du erlebt hast', 'Erlebnisse, Klarheit, Nacht und Mittagsschlaf', $d1 ) . mxfb_blk( '#d9822b', '🗺️', 'Was wiederkehrt', 'Aus deinem Traumatlas', $ent( $d2 ) ) . mxfb_blk( '#3f6fb5', '📅', 'Verlauf pro Monat', 'Die letzten 6 Monate', $d3 ) . mxfb_blk( '#0e9aa7', '🧘', 'Deine Übungen', '30 Tage', $ent( $d4 ) );
	$det = '' === trim( $dg ) ? '' : '<div class="mxfb-grid">' . $dg . '</div>';
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'zus' => $zus, 'det' => $det, 'eigene_zus' => 1,
		'e_u' => array( 'Wo stehst du gerade?', 'Alles aus den letzten 30 Tagen. Ein Pfeil vergleicht mit den 30 Tagen davor.' ),
		'e_z' => array( 'Was hängt womit zusammen?', 'Hier steht nur, was sich in deinen Nächten deutlich zeigt.' ),
		'e_d' => array( 'Alle Zahlen zum Nachlesen.', 'Nach Thema sortiert.' ) );
}

// Relax & Atmen (neu in 1.500.0): drei gleichwertige Teile (Atmen, Meditation, BOLT). Die Hauptzahl ist „Tage geübt“, damit BOLT nicht alles verdrängt.
// Die anderen Zähler haben ihre eigene Kachel, die Hypnose zählt zum Nachtlabor.
function mxfn_minuten_wochen( $uid, $slug ) {
	if ( ! function_exists( 'mxz_summen' ) ) { return array(); } $heute = mxfn_heute(); $t = strtotime( $heute . ' 12:00:00 UTC' ); $mo = mxfn_plus( $heute, -( (int) gmdate( 'N', $t ) - 1 ) ); $o = array();
	$m = (array) mxz_summen( $uid, $slug, 'a', mxfn_plus( $mo, -49 ) );
	for ( $i = 7; $i >= 0; $i-- ) { $v = mxfn_plus( $mo, -7 * $i ); $s = 0; for ( $j = 0; $j < 7; $j++ ) { $s += (int) ( $m[ mxfn_plus( $v, $j ) ] ?? 0 ); } $o[] = array( mxfn_datum( $v ), $s ); }
	return $o;
}
function mxfn_bolt_wort( $v ) { return $v < 10 ? 'noch niedrig' : ( $v < 20 ? 'ausbaufähig' : ( $v < 25 ? 'ordentlich' : ( $v < 40 ? 'gut' : 'sehr gut' ) ) ); }
function mxfn_k_relax( $uid ) {
	$heute = mxfn_heute(); $v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 );
	$a = mxfn_aktiv( $uid ); $set = (array) ( $a['relax'] ?? array() ); $j = mxfn_in( $set, $v30, $heute ); $v = mxfn_in( $set, $v60, $b60 );
	$bolt = mxfn_bolt_tage( $uid ); $an = array(); foreach ( array( 'atem', 'meditation' ) as $sl ) { if ( function_exists( 'mxz_c' ) && mxz_c( $sl ) ) { $an[ $sl ] = 1; } }
	// Minuten: letzte 30 Tage gegen die 30 davor, dazu die letzten 8 Wochen
	$mi = array(); $da = (bool) $bolt || $j + $v > 0;
	foreach ( $an as $sl => $x ) {
		$m = function_exists( 'mxz_summen' ) ? (array) mxz_summen( $uid, $sl, 'a', $v60 ) : array(); $p = 0; $q = 0; foreach ( $m as $d => $n ) { if ( (string) $d >= $v30 ) { $p += (int) $n; } else { $q += (int) $n; } }
		$wo = mxfn_minuten_wochen( $uid, $sl ); if ( $p + $q > 0 || array_sum( array_column( $wo, 1 ) ) > 0 ) { $da = true; } $mi[ $sl ] = array( $p, $q, $wo );
	}
	if ( ! $da ) { return mxfn_leer( 'Sobald du atmest, meditierst oder deinen BOLT-Wert misst, siehst du hier, wie oft du übst und was es dir bringt.' ); }
	$tl = array(); if ( isset( $mi['atem'] ) ) { $tl[] = $mi['atem'][0] . ' Minuten Atmen'; } if ( isset( $mi['meditation'] ) ) { $tl[] = $mi['meditation'][0] . ' Minuten Meditation'; }
	$satz = $j ? 'Du hast an ' . $j . ' der letzten 30 Tage geübt, ' . mxfn_gegen( $j, $v ) . ( $tl ? ': ' . implode( ' und ', $tl ) : '' ) . '.' : 'In den letzten 30 Tagen hast du nicht geatmet oder meditiert' . ( $v ? ', in den 30 Tagen davor an ' . $v . ( 1 === $v ? ' Tag' : ' Tagen' ) : '' ) . '.';
	$z = array( array( '📆', $j . ' / 30', 'Tage geübt', mxfn_pfeil( $j, $v ) ) );
	if ( isset( $mi['atem'] ) ) { $z[] = array( '🌬', $mi['atem'][0] . ' Min.', 'Atmen in 30 Tagen', mxfn_pfeil( $mi['atem'][0], $mi['atem'][1] ) ); }
	if ( isset( $mi['meditation'] ) ) { $z[] = array( '🧘', $mi['meditation'][0] . ' Min.', 'Meditation in 30 Tagen', mxfn_pfeil( $mi['meditation'][0], $mi['meditation'][1] ) ); }
	$u = ''; $det = ''; $ra = mxfn_relax_rows( $uid, 'atem' ); $rm = mxfn_relax_rows( $uid, 'meditation' );
	$box = function ( $titel, $in ) { return '<div class="mxfn-zk"><h4>' . $titel . '</h4>' . $in . '</div>'; };
	// 1. Atmen: Minuten pro Woche und die häufigsten Übungen
	if ( isset( $mi['atem'] ) ) {
		$sa = mxfn_saeulen( $mi['atem'][2], 'Minuten' ); $hf = array(); foreach ( $ra as $x ) { if ( $x['d'] >= $v30 && '' !== $x['n'] ) { $hf[ $x['n'] ] = ( $hf[ $x['n'] ] ?? 0 ) + 1; } } arsort( $hf );
		$u .= $box( '🌬 Atmen', '' !== $sa ? '<p class="mxfn-h">Minuten pro Woche, die letzten 8 Wochen.</p>' . $sa . ( $hf ? '<p class="mxfn-gh2">Deine häufigsten Übungen · 30 Tage</p>' . mxfn_balken( array_slice( $hf, 0, 5, true ), ' ×' ) : '' ) : '<p class="mxfn-h">In den letzten 8 Wochen noch keine Atemübung. Starte unter Relax, Atmen.</p>' );
	}
	// 2. Meditation: Minuten pro Woche und die geführten Meditationen
	if ( isset( $mi['meditation'] ) ) {
		$sa = mxfn_saeulen( $mi['meditation'][2], 'Minuten' ); $gf = array(); $gn = get_user_meta( $uid, 'mxg_nutz', true ); $gl = function_exists( 'mxz_gefuehrt_liste' ) ? (array) mxz_gefuehrt_liste() : array(); $ab = strtotime( $v30 . ' 00:00:00 UTC' );
		foreach ( is_array( $gn ) ? $gn : array() as $k => $l ) { $n = 0; foreach ( (array) $l as $ts ) { if ( (int) $ts >= $ab ) { $n++; } } if ( $n && isset( $gl[ $k ]['titel'] ) ) { $gf[ (string) $gl[ $k ]['titel'] ] = $n; } } arsort( $gf );
		$u .= $box( '🧘 Meditation', '' !== $sa ? '<p class="mxfn-h">Minuten pro Woche, die letzten 8 Wochen. Stille und geführte Meditation zählen zusammen.</p>' . $sa . ( $gf ? '<p class="mxfn-gh2">Deine geführten Meditationen · 30 Tage</p>' . mxfn_balken( array_slice( $gf, 0, 5, true ), ' ×' ) : '' ) : '<p class="mxfn-h">In den letzten 8 Wochen noch keine Meditation. Starte unter Relax, Meditation oder Geführt.</p>' );
	}
	// 3. BOLT: letzte Messung mit Datum, Verlauf, Schnitt der letzten 30 Tage gegen die 30 davor
	if ( $bolt ) {
		$ld = (string) array_key_last( $bolt ); $le = (int) $bolt[ $ld ]; $alt = (int) round( ( strtotime( $heute . ' 12:00:00 UTC' ) - strtotime( $ld . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );
		$b1 = array(); $b0 = array(); foreach ( $bolt as $d => $x ) { if ( $d >= $v30 ) { $b1[] = $x; } elseif ( $d >= $v60 ) { $b0[] = $x; } }
		$in = '<p class="mxfn-zy">Letzte Messung ' . ( 0 === $alt ? 'heute' : ( 1 === $alt ? 'gestern' : 'am ' . esc_html( mxfn_datum( $ld ) ) ) ) . ': <b>' . $le . ' Sekunden</b>, das ist ' . mxfn_bolt_wort( $le ) . '.' . ( $alt > 14 ? ' Das ist ' . $alt . ' Tage her. Miss wieder, dann siehst du, wo du heute stehst.' : '' ) . '</p>';
		$sa = array(); foreach ( array_slice( $bolt, -12, null, true ) as $d => $x ) { $sa[] = array( mxfn_datum( (string) $d ), $x ); }
		if ( count( $sa ) > 1 ) { $in .= '<p class="mxfn-h">Deine letzten ' . count( $sa ) . ' Messungen in Sekunden. Je höher der Wert, desto ruhiger reagiert dein Körper auf Stress.</p>' . mxfn_saeulen( $sa, 'Sekunden' ); }
		$tx = array();
		if ( $b1 && $b0 ) { $m1 = array_sum( $b1 ) / count( $b1 ); $m0 = array_sum( $b0 ) / count( $b0 ); $tx[] = 'Im Schnitt der letzten 30 Tage: <b>' . mxfn_komma( $m1 ) . ' s</b> ' . mxfn_pfeil( round( $m1, 1 ), round( $m0, 1 ) ) . ', in den 30 Tagen davor ' . mxfn_komma( $m0 ) . ' s.'; }
		if ( count( $bolt ) > 1 ) { $tx[] = 'Dein bester Wert: ' . (int) max( $bolt ) . ' s. Deine erste Messung am ' . esc_html( mxfn_datum( (string) array_key_first( $bolt ) ) ) . ': ' . (int) reset( $bolt ) . ' s.'; } else { $tx[] = 'Das war deine erste Messung. Miss gern täglich, dann entsteht dein Verlauf.'; }
		$u .= $box( '🫁 BOLT: deine CO2-Toleranz', $in . '<p class="mxfn-h" style="margin-top:8px">' . implode( ' ', $tx ) . '</p>' );
	} elseif ( function_exists( 'mxat_bolt' ) ) { $u .= $box( '🫁 BOLT: deine CO2-Toleranz', '<p class="mxfn-h">Noch keine Messung. Starte unter Relax, Atmen die BOLT-Messung, dann siehst du hier deinen Wert und deine Entwicklung.</p>' ); }
	// Alles im Detail: wofür, wann, Stufen-Training, Rekorde, Wochenplan
	$zl = mxfn_atem_ziele(); $zi = array(); foreach ( $ra as $x ) { if ( $x['d'] >= $v30 && isset( $zl[ $x['n'] ] ) ) { $zi[ $zl[ $x['n'] ] ] = ( $zi[ $zl[ $x['n'] ] ] ?? 0 ) + $x['m']; } } arsort( $zi );
	if ( $zi ) { $det .= mxfn_s( 'Wofür du atmest · 30 Tage', mxfn_balken( $zi, ' Min.' ), 'Deine Atem-Minuten nach dem Ziel der Übung.' ); }
	$std = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 ); foreach ( array_merge( $ra, $rm ) as $x ) { $s = $x['s']; $std[ $s >= 5 && $s < 11 ? 'Morgens' : ( $s >= 11 && $s < 17 ? 'Mittags' : ( $s >= 17 && $s < 23 ? 'Abends' : 'Nachts' ) ) ] += $x['m']; }
	if ( array_sum( $std ) > 0 ) { $det .= mxfn_s( 'Wann am Tag du übst', mxfn_balken( array_filter( $std ), ' Min.' ), 'Atmen und Meditation zusammen, die letzten 90 Tage.' ); }
	if ( function_exists( 'mxat_stufen_daten' ) && function_exists( 'mxat_prog' ) ) {
		$sd = (array) mxat_stufen_daten( $uid ); $pr = (array) mxat_prog(); $sn = array(); foreach ( array( 'stufen', 'stufen2', 'stufen3' ) as $k ) { if ( isset( $pr[ $k ] ) ) { $sn[ (string) $pr[ $k ][0] ] = (int) ( $sd['n'][ $k ] ?? 0 ); } }
		if ( array_sum( $sn ) > 0 || ! empty( $sd['last'] ) ) {
			$l = array(); foreach ( $sn as $nm => $n ) { $l[] = '<b>' . esc_html( $nm ) . '</b><br><small>' . ( $n ? $n . ' Mal gut geschafft' : 'noch kein Durchgang gut geschafft' ) . '</small>'; }
			$em = function_exists( 'mxat_stufen_empf' ) ? (string) mxat_stufen_empf( $uid ) : ''; $det .= mxfn_s( 'Stufen-Training', mxfn_liste( $l ) . ( isset( $pr[ $em ] ) ? '<p class="mxfn-tipp">💡 Empfohlen als Nächstes: ' . esc_html( (string) $pr[ $em ][0] ) . '</p>' : '' ), 'Gut geschafft heißt: mindestens 80 % der Stufen eines Durchgangs.' );
		}
		$rk = array(); foreach ( $pr as $k => $p ) { if ( 'bolt' === $k || empty( $p[2] ) ) { continue; } $b = (int) get_user_meta( $uid, 'mxat_best_' . $k, true ); if ( $b > 0 ) { $rk[ (string) $p[0] ] = $b; } } arsort( $rk );
		if ( $rk ) { $det .= mxfn_s( 'Deine Rekorde der Atempause', mxfn_balken( $rk, ' s' ), 'Die längste Atempause je Übung, in Sekunden.' ); }
		// Wochenplan eingehalten: die letzten 28 Tage (ohne heute), gemessen am aktuellen Wochenplan
		$plan = function_exists( 'mxat_plan' ) ? (array) mxat_plan( $uid ) : array();
		if ( $plan ) {
			$dn = array(); foreach ( $ra as $x ) { $dn[ $x['d'] ][ $x['n'] ] = ( $dn[ $x['d'] ][ $x['n'] ] ?? 0 ) + 1; } $soll = 0; $ist = 0;
			for ( $i = 1; $i <= 28; $i++ ) {
				$t = mxfn_plus( $heute, -$i ); foreach ( (array) ( $plan[ (int) gmdate( 'N', strtotime( $t . ' 12:00:00 UTC' ) ) ] ?? array() ) as $key ) {
					if ( ! isset( $pr[ $key ] ) ) { continue; } $soll++; $nm = (string) $pr[ $key ][0];
					if ( 'bolt' === $key ) { if ( isset( $bolt[ $t ] ) ) { $ist++; } } elseif ( ! empty( $dn[ $t ][ $nm ] ) ) { $ist++; $dn[ $t ][ $nm ]--; }
				}
			}
			if ( $soll ) { $det .= mxfn_s( 'Wochenplan eingehalten · 4 Wochen', '<div class="mxfn-zb"><span><b>' . $ist . ' von ' . $soll . ' geplanten Übungen gemacht</b><small>' . (int) round( 100 * $ist / $soll ) . ' %</small></span><i><u style="width:' . (int) round( 100 * $ist / $soll ) . '%"></u></i></div>', 'Die letzten 28 Tage, gemessen an deinem aktuellen Wochenplan.' ); }
		}
	}
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'det' => $det );
}

// ---------------------------------------------------------------------------
// Dranbleiben (seit 1.503.0 überarbeitet): Level & Abzeichen, 52 Wochen, Academy, Wochenchallenge
// ---------------------------------------------------------------------------
// Punkte je Tag merken (user_meta mxfn_pkt, Tag => Punkte, 100 Tage), damit „Punkte in 30 Tagen“ und das Tempo zum nächsten Level möglich sind
function mxfn_pkt_merken( $uid, $punkte ) {
	$m = get_user_meta( $uid, 'mxfn_pkt2', true ); $m = is_array( $m ) ? $m : array(); $h = mxfn_heute(); if ( isset( $m[ $h ] ) && (int) $m[ $h ] === (int) $punkte ) { return $m; }
	$m[ $h ] = (int) $punkte; krsort( $m ); $m = array_slice( $m, 0, 100, true ); update_user_meta( $uid, 'mxfn_pkt2', $m ); return $m;
}
// Punkte vor rund $tage Tagen: der jüngste gemerkte Stand, der mindestens so alt ist; sonst (wenn $sonst) der älteste überhaupt. array( Tag, Punkte ) oder null
function mxfn_pkt_vor( $m, $tage, $sonst = false ) {
	$ab = mxfn_plus( mxfn_heute(), -$tage ); $h = mxfn_heute(); krsort( $m ); $alt = null;
	foreach ( $m as $d => $p ) { $d = (string) $d; if ( $d >= $h ) { continue; } if ( $d <= $ab ) { return array( $d, (int) $p ); } $alt = array( $d, (int) $p ); }
	return $sonst ? $alt : null;
}
// Zu welcher Reihe ein Abzeichen gehört (z. B. alle Abzeichen für Reality Checks): Nummer des Abzeichens => Name des Werts
function mxfn_abz_reihen( $w ) {
	$base = array(); foreach ( $w as $k => $v ) { $base[ $k ] = is_bool( $v ) ? $v : ( is_array( $v ) ? array() : 0 ); } $map = array();
	foreach ( $w as $k => $v ) {
		if ( ! is_int( $v ) && ! is_float( $v ) || 'punkte' === $k ) { continue; } $p = $base; $p[ $k ] = 1000000000;
		foreach ( (array) mxtg_abzeichen( $p ) as $i => $x ) { if ( ! empty( $x[3] ) && ! isset( $map[ $i ] ) ) { $map[ $i ] = (string) $k; } }
	}
	ksort( $map ); return $map;
}
function mxfn_tage_zwischen( $von, $bis ) { return (int) round( ( strtotime( $bis . ' 12:00:00 UTC' ) - strtotime( $von . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ); }

function mxfn_k_level( $uid ) {
	$b = mxfn_blick( $uid ); if ( empty( $b['w'] ) ) { return mxfn_leer( 'Level und Abzeichen sind gerade nicht verfügbar.' ); }
	$w = $b['w']; $lv = $b['lv']; $items = array(); $reihe = mxfn_abz_reihen( $w );
	foreach ( (array) mxtg_abzeichen( $w ) as $i => $x ) { $items[] = array( $x[0], $x[1], $x[2], (bool) $x[3], (int) ( $x[4] ?? 0 ), (int) ( $x[5] ?? 0 ), (string) ( $reihe[ $i ] ?? 'x' . $i ) ); }
	// Einmalige Abzeichen, die aufeinander aufbauen, bilden eine Reihe (seit 1.504.2): offen steht nur die nächste Stufe, in der Reihenfolge von mxcb_defs()
	$cbr = array( 'erster' => 'tb', 't10' => 'tb', 's7' => 'tbs', 's30' => 'tbs', 'tr1' => 'tr', 'tr7' => 'tr', 'u1' => 'ue', 'ureihe' => 'ue', 'w4' => 'wo', 'w10' => 'wo', 'w26' => 'wo', 'w52' => 'wo' );
	if ( function_exists( 'mxcb_defs' ) && function_exists( 'mxcb_pruefe' ) ) { $have = (array) mxcb_pruefe( $uid ); foreach ( mxcb_defs() as $k => $d ) { $t = $d[1]; if ( false !== strpos( $t, 'in Folge' ) ) { $t .= ' (Tagebuch)'; } $items[] = array( $d[0], $t, $d[2], isset( $have[ $k ] ), 0, 0, 'cb' . ( $cbr[ $k ] ?? $k ) ); } }
	$ok = array_values( array_filter( $items, function ( $x ) { return $x[3]; } ) ); $offen = array_values( array_filter( $items, function ( $x ) { return ! $x[3]; } ) );
	// Noch offen: je Reihe nur die nächste Stufe (die kleinste offene); die höheren erscheinen, sobald die vorige geschafft ist
	$next = array(); foreach ( $offen as $x ) { if ( ! isset( $next[ $x[6] ] ) || ( $x[5] > 0 && $x[5] < $next[ $x[6] ][5] ) ) { $next[ $x[6] ] = $x; } } $next = array_values( $next );
	usort( $next, function ( $p, $q ) { $a = $p[5] > 0 ? $p[4] / $p[5] : -1; $c = $q[5] > 0 ? $q[4] / $q[5] : -1; return ( $c <=> $a ) ?: ( $p[5] - $q[5] ); } );
	$zeile = function ( $a ) { return $a[5] > 0 ? '<div class="mxfn-zb"><span><b>' . $a[0] . ' ' . esc_html( $a[1] ) . '</b><small>' . mxfn_zahl( min( $a[4], $a[5] ) ) . ' von ' . mxfn_zahl( $a[5] ) . '</small></span><i><u style="width:' . (int) min( 100, round( 100 * $a[4] / $a[5] ) ) . '%"></u></i></div>' : '<div class="mxfn-zb"><span><b>' . $a[0] . ' ' . esc_html( $a[1] ) . '</b><small>' . esc_html( wp_strip_all_tags( $a[2] ) ) . '</small></span></div>'; };
	$kachel = function ( $l ) { $o = ''; foreach ( $l as $a ) { $o .= '<div class="an"><em aria-hidden="true">' . $a[0] . '</em><b>' . esc_html( $a[1] ) . '</b><small>Geschafft</small></div>'; } return '<div class="mxfn-ab">' . $o . '</div>'; };
	$satz = $lv['next'] ? 'Du bist ' . $lv['name'] . '. Noch ' . mxfn_zahl( $lv['fehlt'] ) . ' Punkte bis „' . $lv['next'] . '“.' : 'Du hast das höchste Level erreicht.';
	$z = array( array( '⭐', 'Level ' . (int) $lv['nr'], $lv['name'] ), array( '✨', mxfn_zahl( $w['punkte'] ), 'Punkte' ), array( '🏅', count( $ok ) . ' / ' . count( $items ), 'Abzeichen' ) );
	$u = '<div class="mxfn-fort"><b>' . ( $lv['next'] ? 'Dein Weg zu „' . esc_html( $lv['next'] ) . '“' : 'Höchstes Level' ) . '</b><i><u style="width:' . (int) $lv['pct'] . '%"></u></i></div>';
	// Punkte in 30 Tagen (gegen die 30 davor) und das Tempo zum nächsten Level, aus den gemerkten Tagesständen
	$m = mxfn_pkt_merken( $uid, (int) $w['punkte'] ); $v30 = mxfn_pkt_vor( $m, 30 ); $ref = $v30 ?: mxfn_pkt_vor( $m, 30, true ); $tx = '';
	if ( $ref ) {
		$gew = max( 0, (int) $w['punkte'] - $ref[1] ); $tage = max( 1, mxfn_tage_zwischen( $ref[0], mxfn_heute() ) );
		if ( $v30 ) { $v60 = mxfn_pkt_vor( $m, 60 ); $vor = $v60 ? max( 0, $v30[1] - $v60[1] ) : null; $tx = 'In den letzten 30 Tagen: <b>+' . mxfn_zahl( $gew ) . ' Punkte</b>' . ( null !== $vor ? ' ' . mxfn_pfeil( $gew, $vor ) . ', in den 30 Tagen davor +' . mxfn_zahl( $vor ) : '' ) . '.'; }
		else { $tx = 'Seit dem ' . esc_html( mxfn_datum( $ref[0] ) ) . ': <b>+' . mxfn_zahl( $gew ) . ' Punkte</b>.'; }
		if ( $lv['next'] && $gew > 0 && $tage >= 7 ) { $noch = (int) ceil( (int) $lv['fehlt'] / ( $gew / $tage ) ); $tx .= ' Bei diesem Tempo erreichst du „' . esc_html( $lv['next'] ) . '“ in etwa ' . ( $noch <= 1 ? 'einem Tag' : mxfn_zahl( $noch ) . ' Tagen' ) . '.'; }
	}
	if ( '' !== $tx ) { $u .= '<p class="mxfn-zy">' . $tx . '</p>'; }
	// Woher deine Punkte kommen: im Überblick je Bereich, im Detail jede einzelne Regel mit Anzahl und Punkten
	$pz = (array) ( $w['pz'] ?? array() ); $bp = array(); foreach ( $pz as $x ) { $bp[ (string) $x['b'] ] = ( $bp[ (string) $x['b'] ] ?? 0 ) + (int) $x['p']; } arsort( $bp );
	if ( $bp ) { $u .= mxfn_s( 'Woher deine Punkte kommen', mxfn_balken( $bp ), 'Jede einzelne Regel steht unter „Alles im Detail“.' ); }
	$nah = array_values( array_filter( $next, function ( $x ) { return $x[5] > 0; } ) );
	if ( $nah ) { $zb = ''; foreach ( array_slice( $nah, 0, 4 ) as $a ) { $zb .= $zeile( $a ); } $u .= mxfn_s( 'Deine nächsten Abzeichen', $zb ); }
	$det = mxfn_s( 'Deine Abzeichen', $ok ? $kachel( $ok ) : mxfn_leer( 'Dein erstes Abzeichen wartet schon. Im Überblick siehst du, was als Nächstes kommt.' ) );
	// Noch offen, aufgeräumt (1.504.1): erst die Abzeichen mit Zählstand (Balken, am Desktop zwei Spalten), dann die einmaligen mit ihrer Beschreibung darunter
	$mit = array_values( array_filter( $next, function ( $x ) { return $x[5] > 0; } ) ); $ohne = array_values( array_filter( $next, function ( $x ) { return $x[5] <= 0; } ) );
	if ( $mit ) { $zb = ''; foreach ( $mit as $a ) { $zb .= $zeile( $a ); } $det .= mxfn_s( 'Noch offen: die jeweils nächste Stufe', '<div class="mxfn-g2">' . $zb . '</div>', count( $offen ) > count( $next ) ? 'Je Reihe steht hier das nächste Abzeichen mit deinem Stand. Die höheren Stufen erscheinen, sobald du es geschafft hast.' : '' ); }
	if ( $ohne ) { $ez = ''; foreach ( $ohne as $a ) { $ez .= '<div><em aria-hidden="true">' . $a[0] . '</em><span><b>' . esc_html( $a[1] ) . '</b><small>' . esc_html( wp_strip_all_tags( $a[2] ) ) . '</small></span></div>'; } $det .= mxfn_s( 'Noch offen: einmalige Abzeichen', '<div class="mxfn-ez">' . $ez . '</div>' ); }
	$pl = '<ul class="mxfn-lv">'; foreach ( mxtg_level_liste() as $i => $x ) { $cl = ( $i + 1 ) === (int) $lv['nr'] ? 'am' : ( $w['punkte'] >= $x[0] ? 'ok' : '' ); $pl .= '<li class="' . $cl . '"><span>' . ( $w['punkte'] >= $x[0] ? '✅ ' : '' ) . ( $i + 1 ) . '. ' . esc_html( $x[1] ) . '</span><span>ab ' . mxfn_zahl( $x[0] ) . '</span></li>'; } $pl .= '</ul>';
	$det .= mxfn_s( 'Die ' . count( mxtg_level_liste() ) . ' Level', $pl, 'Ab so vielen Punkten erreichst du das Level.' );
	if ( $pz ) {
		$tb = ''; $vb = ''; $je = function ( $x ) { return $x < 1 ? '⅕' : (string) (int) $x; };
		foreach ( $pz as $x ) { if ( (string) $x['b'] !== $vb ) { $vb = (string) $x['b']; $tb .= '<tr class="g"><th colspan="4">' . esc_html( $vb ) . '</th></tr>'; } $tb .= '<tr' . ( $x['p'] ? '' : ' class="nu"' ) . '><td>' . esc_html( (string) $x['t'] ) . '</td><td>' . mxfn_zahl( $x['n'] ) . '</td><td>× ' . $je( $x['je'] ) . '</td><td><b>' . mxfn_zahl( $x['p'] ) . '</b></td></tr>'; }
		$det .= mxfn_s( 'Alle Punkte im Einzelnen', '<table class="mxfn-t mxfn-pt"><tr><th>Wofür</th><th>Anzahl</th><th>je</th><th>Punkte</th></tr>' . $tb . '</table>', 'Für alles gibt es Punkte. Grau ist, was du noch nicht genutzt hast.' );
	}
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'det' => $det );
}
function mxfn_k_woche( $uid ) {
	$s = function_exists( 'mxco_stand' ) ? (array) mxco_stand( $uid ) : array(); $weeks = function_exists( 'mxco_weeks' ) ? (array) mxco_weeks() : array();
	if ( ! $s || ! $weeks ) { return mxfn_leer( 'Du hast das 52-Wochen-Programm noch nicht gestartet. Sobald du Woche 1 beginnst, siehst du hier, wo du stehst.' ); }
	global $wpdb; $cur = count( $s ); $max = count( $weeks ); $heute = mxfn_heute();
	$tg = array(); $jo = 0;
	if ( function_exists( 'mxco_t' ) ) { foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT tag FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 800', $uid ) ) as $t ) { $tg[ (string) $t ] = 1; } $jo = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) ); }
	// Tage mit Eintrag je Programmwoche (von ihrem Start bis zum Start der nächsten) und wie lang die Woche gedauert hat (wer länger bleibt, hat mehr als 7 Tage)
	$je = array(); $len = array();
	for ( $i = 1; $i <= $cur; $i++ ) { $von = wp_date( 'Y-m-d', (int) $s[ $i - 1 ] ); $bis = $i < $cur ? mxfn_plus( wp_date( 'Y-m-d', (int) $s[ $i ] ), -1 ) : $heute; $bis = max( $von, $bis ); $je[ $i ] = mxfn_in( $tg, $von, $bis ); $l = mxfn_tage_zwischen( $von, $bis ) + 1; $len[ $i ] = $i < $cur ? max( 1, $l ) : max( 7, $l ); }
	$dw = (int) $je[ $cur ]; $wk = (array) ( $weeks[ $cur ] ?? array() ); $titel = trim( (string) ( $wk['titel'] ?? '' ) );
	$satz = 'Du bist in Woche ' . $cur . ' von ' . $max . ( '' !== $titel ? ': „' . $titel . '“' : '' ) . '. In dieser Woche warst du an ' . $dw . ( 1 === $dw ? ' Tag' : ' Tagen' ) . ' dran' . ( $cur > 1 ? ', in der Woche davor an ' . (int) $je[ $cur - 1 ] . ( $len[ $cur - 1 ] !== 7 ? ' von ' . $len[ $cur - 1 ] : '' ) : '' ) . '.';
	$z = array( array( '📅', $cur . ' / ' . $max, 'Woche' ), array( '✍️', $dw . ' / ' . $len[ $cur ], 'Tage diese Woche' ), array( '📖', mxfn_zahl( $jo ), 'Journal-Einträge' ) );
	// Diese Woche: Aufgabe, Pfad und ab wann die nächste Woche geht
	$in = '' !== $titel ? '<p class="mxfn-zy"><b>' . esc_html( $titel ) . '</b></p>' : ''; $pf = trim( (string) ( $wk['pfad'] ?? '' ) );
	if ( '' !== $pf ) { $pn = $wk['pfad_nr'] ?? null; $alle = 0; $bis = 0; foreach ( $weeks as $i => $x ) { if ( ( $x['pfad_nr'] ?? null ) === $pn && (string) ( $x['pfad'] ?? '' ) === $pf ) { $alle++; if ( (int) $i <= $cur ) { $bis++; } } } $in .= '<div class="mxfn-fort"><b>Pfad „' . esc_html( $pf ) . '“: Woche ' . $bis . ' von ' . $alle . '</b><i><u style="width:' . (int) round( 100 * $bis / max( 1, $alle ) ) . '%"></u></i></div>'; }
	if ( $cur < $max ) { $vab = function_exists( 'mxco_vorschlag_ab' ) ? (int) mxco_vorschlag_ab( $s, $uid ) : 0; if ( $vab ) { $vd = wp_date( 'Y-m-d', $vab ); $in .= '<p class="mxfn-h">' . ( $vd > $heute ? 'Woche ' . ( $cur + 1 ) . ' kannst du ab dem ' . esc_html( mxfn_datum( $vd ) ) . ' beginnen.' : 'Woche ' . ( $cur + 1 ) . ' kannst du jetzt beginnen, wenn du so weit bist.' ) . '</p>'; } }
	$u = '' !== $in ? '<div class="mxfn-zk"><h4>Diese Woche</h4>' . $in . '</div>' : '';
	$rb = ''; foreach ( array_slice( array_reverse( $je, true ), 0, 8, true ) as $i => $n ) { $rb .= '<div class="mxfn-b"><span>Woche ' . (int) $i . ( isset( $weeks[ $i ]['titel'] ) ? ' · ' . esc_html( (string) $weeks[ $i ]['titel'] ) : '' ) . '</span><i><u style="width:' . (int) round( 100 * min( $len[ $i ], $n ) / $len[ $i ] ) . '%"></u></i><b>' . (int) $n . ' / ' . (int) $len[ $i ] . '</b></div>'; }
	$u .= mxfn_s( 'Rückblick: so oft warst du dran', '<div class="mxfn-bs">' . $rb . '</div>', 'Tage mit einem Eintrag von allen Tagen der Programmwoche, die neueste oben. Wer länger in einer Woche bleibt, hat dort mehr als 7 Tage.' );
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u ); // ohne den Reiter „Alles im Detail“ (Entscheidung 19.11.2026)
}
// Academy: gelesene Lektionen (ohne die Nachtlabor-Übungen), wann gelesen (ab 1.503.0 gespeichert) und je Bereich die nächste Lektion
function mxfn_academy_stand( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$o = array( 'n' => 0, 't' => 0, 'fertig' => 0, 'b' => array() ); if ( ! function_exists( 'mxacd_bereiche' ) || ! function_exists( 'mxacd_erledigt' ) || ! function_exists( 'mxacd_zaehle' ) ) { return $c[ $uid ] = $o; }
	$er = (array) mxacd_erledigt( $uid );
	foreach ( (array) mxacd_bereiche() as $sl => $b ) {
		list( $a, $g ) = mxacd_zaehle( $b, $er ); if ( ! $g ) { continue; } $o['n'] += $a; $o['t'] += $g; if ( $a >= $g ) { $o['fertig']++; }
		$nx = function_exists( 'mxacd_naechste' ) ? mxacd_naechste( $b, $er ) : null;
		$o['b'][ (string) ( $b['slug'] ?? $sl ) ] = array( 'icon' => (string) ( $b['icon'] ?? '' ), 'titel' => (string) ( $b['titel'] ?? '' ), 'a' => (int) $a, 'g' => (int) $g, 'nx' => is_array( $nx ) ? (string) ( $nx['t'] ?? '' ) : '' );
	}
	return $c[ $uid ] = $o;
}
function mxfn_k_academy( $uid ) {
	if ( ! function_exists( 'mxacd_bereiche' ) || ! function_exists( 'mxacd_erledigt' ) || ! function_exists( 'mxacd_zaehle' ) ) { return mxfn_leer( 'Die Academy ist gerade nicht verfügbar.' ); }
	$st = mxfn_academy_stand( $uid ); $n = $st['n']; $t = $st['t']; if ( ! $t ) { return mxfn_leer( 'Die Academy ist gerade nicht verfügbar.' ); }
	// Der Bereich, der zum Fokus im Nachtlabor passt, steht zuerst; dann die begonnenen, dann der Rest
	$fm = array( 'erinnern' => 'traeume', 'klar' => 'traeume', 'hypno' => 'hypnagog', 'astral' => 'astral' ); $ex = function_exists( 'mxnn_exp' ) ? (array) mxnn_exp( $uid ) : array(); $fb = (string) ( $fm[ (string) ( $ex['f'] ?? '' ) ] ?? '' );
	$bs = $st['b']; $rang = function ( $k, $x ) use ( $fb ) { return $k === $fb ? 0 : ( $x['a'] >= $x['g'] ? 3 : ( $x['a'] > 0 ? 1 : 2 ) ); }; $ks = array_keys( $bs );
	usort( $ks, function ( $p, $q ) use ( $bs, $rang, $ks ) { return ( $rang( $p, $bs[ $p ] ) <=> $rang( $q, $bs[ $q ] ) ) ?: ( array_search( $p, $ks, true ) <=> array_search( $q, $ks, true ) ); } );
	$zb = '';
	foreach ( $ks as $k ) {
		$x = $bs[ $k ];
		$zb .= '<div class="mxfn-zb"><span><b>' . $x['icon'] . ' ' . esc_html( $x['titel'] ) . ( $k === $fb ? ' <small>· dein Fokus im Nachtlabor</small>' : '' ) . '</b><small>' . $x['a'] . ' von ' . $x['g'] . ' Lektionen</small></span><i><u style="width:' . (int) round( 100 * $x['a'] / $x['g'] ) . '%"></u></i>'
			. '<p class="mxfn-nx">' . ( $x['a'] >= $x['g'] ? '✅ Alle Lektionen gelesen' : ( '' !== $x['nx'] ? 'Als Nächstes: <b>' . esc_html( $x['nx'] ) . '</b>' : '' ) ) . '</p></div>';
	}
	if ( ! $n ) { return mxfn_leer( 'Hake in der Academy eine Lektion ab, wenn du sie gelesen hast. Dann siehst du hier, wie weit du in jedem Bereich bist.' ) . mxfn_s( 'Dein Stand je Bereich', $zb ); }
	// Gelesen in 30 Tagen: nur Lektionen mit gespeichertem Datum
	$zt = get_user_meta( $uid, 'mxacd_zeit', true ); $zt = is_array( $zt ) ? $zt : array(); $ab = strtotime( mxfn_plus( mxfn_heute(), -29 ) . ' 00:00:00 UTC' ); $ab0 = strtotime( mxfn_plus( mxfn_heute(), -59 ) . ' 00:00:00 UTC' ); $g1 = 0; $g0 = 0;
	foreach ( $zt as $ts ) { if ( (int) $ts >= $ab ) { $g1++; } elseif ( (int) $ts >= $ab0 ) { $g0++; } }
	$z = array( array( '🎓', $n . ' / ' . $t, 'Lektionen gelesen' ), array( '🏁', $st['fertig'] . ' / ' . count( $bs ), 'Bereiche abgeschlossen' ) );
	if ( $zt ) { $z[] = array( '📆', $g1, 'gelesen in 30 Tagen', mxfn_pfeil( $g1, $g0 ) ); }
	$satz = 'Du hast ' . $n . ' von ' . $t . ' Lektionen gelesen' . ( $zt && $g1 ? ', ' . $g1 . ' davon in den letzten 30 Tagen' : '' ) . '.';
	return array( 'satz' => $satz, 'z' => $z, 'u' => mxfn_s( 'Dein Stand je Bereich', $zb, $zt && count( $zt ) < $n ? 'Lektionen, die du früher abgehakt hast, haben noch kein Lesedatum und zählen bei „in 30 Tagen“ nicht mit.' : '' ) );
}
// Wochenchallenge: Stand dieser Woche für Kachel und Karte. array( c, s, rest (Tage nach heute), zname, min ) oder null
function mxfn_challenge_stand( $uid ) {
	static $cc = array(); if ( array_key_exists( $uid, $cc ) ) { return $cc[ $uid ]; }
	if ( ! function_exists( 'mxtg_ch_aktuell' ) || ! function_exists( 'mxtg_ch_stand' ) ) { return $cc[ $uid ] = null; }
	$c = mxtg_ch_aktuell(); $s = $c ? mxtg_ch_stand( $c, $uid ) : null; if ( ! $c || ! $s ) { return $cc[ $uid ] = null; }
	$zl = function_exists( 'mxz_liste' ) ? (array) mxz_liste() : array(); $zc = (array) ( $zl[ $c['z'] ] ?? array() ); $q = function_exists( 'mxtg_ch_quelle' ) ? mxtg_ch_quelle( (string) $c['z'] ) : null; if ( $q ) { $zc = array( 'icon' => (string) $q['icon'], 'titel' => (string) $q['name'] ); }
	return $cc[ $uid ] = array( 'c' => $c, 's' => $s, 'rest' => max( 0, mxfn_tage_zwischen( mxfn_heute(), (string) $c['ende'] ) ), 'zname' => trim( (string) ( $zc['icon'] ?? '' ) . ' ' . (string) ( $zc['titel'] ?? $c['z'] ) ), 'min' => 'minuten' === ( $zc['art'] ?? '' ), 'q' => $q );
}
function mxfn_k_challenge( $uid ) {
	$x = mxfn_challenge_stand( $uid );
	if ( ! $x ) { $h = function_exists( 'mxtg_ch_kachel_html' ) ? (string) mxtg_ch_kachel_html( $uid ) : ''; return '' !== trim( $h ) ? '<div class="mxfn-alt">' . $h . '</div>' : mxfn_leer( 'Gerade läuft keine Wochenchallenge.' ); }
	$c = $x['c']; $s = $x['s']; $rest = $x['rest']; $ein = (string) ( $c['einheit'] ?? '' ); $heute = mxfn_heute();
	// seit 1.1032.0: ganz oben, was zu tun ist und was zählt, dann der Knopf dorthin
	$satz = $s['pct'] >= 100 ? 'Das gemeinsame Ziel ist erreicht! Du kannst trotzdem weiter mitmachen.' : '';
	$name = function_exists( 'mxtg_ch_name' ) ? mxtg_ch_name( $c ) : (string) $c['titel']; $mm = $x['q'] && function_exists( 'mxtg_ch_mitmachen' ) ? mxtg_ch_mitmachen( (string) $c['z'] ) : '';
	if ( '' === $mm ) { $mm = $x['min'] ? 'Jede Minute bei „' . $x['zname'] . '“ zählt automatisch.' : 'Tippe den Zähler „' . $x['zname'] . '“ an, in der Zähler-Karte oder in Mein Tag. Jedes Mal zählt.'; }
	$los = function_exists( 'mxtg_ch_los' ) ? mxtg_ch_los( $c ) : array( '', '' ); $dk0 = 'color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;';
	$oben = '<div class="mxfn-cho" style="margin:0 0 14px!important;padding:16px!important;border-radius:16px!important;border:1px solid #cdbb8a!important;background:#e3dac7!important"><b style="display:block!important;font-size:22px!important;line-height:1.25!important;font-weight:800!important;' . $dk0 . '">' . esc_html( $name ) . '</b>'
		. ( $name !== (string) $c['titel'] ? '<span style="display:block!important;margin:2px 0 0!important;font-size:13px!important;color:#5a4a20!important;-webkit-text-fill-color:#5a4a20!important">„' . esc_html( $c['titel'] ) . '“</span>' : '' )
		. '<p style="margin:10px 0 12px!important;font-size:16px!important;line-height:1.45!important;' . $dk0 . '"><strong style="' . $dk0 . '">Das zählt:</strong> ' . esc_html( $mm ) . '</p>'
		. ( '' !== $los[0] ? '<a class="mxfn-mit dkmi" href="' . esc_url( $los[0] ) . '"' . $los[1] . ' style="display:block!important;padding:13px 16px!important;border-radius:99px!important;border:1px solid #b8902f!important;background:linear-gradient(135deg,#f6dc8c,#dcb04a)!important;text-align:center!important;text-decoration:none!important;font-size:16px!important;font-weight:800!important;' . $dk0 . '">Jetzt mitmachen</a>' : '' ) . '</div>';
	$z = array( array( '🤝', (int) $s['pct'] . ' %', 'vom gemeinsamen Ziel' ), array( '🙋', mxfn_zahl( $s['mein'] ), 'dein Anteil' ), array( '⏳', $rest > 0 ? (string) $rest : '0', $rest > 0 ? ( 1 === $rest ? 'Tag noch' : 'Tage noch' ) : 'heute ist der letzte Tag' ) );
	// Goldene Kachel mit dem gemeinsamen Stand (seit 1.989.0): Farben direkt am Element, damit sie in jeder Ansicht gleich bleiben
	$dk = 'color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;';
	$u = '<div class="mxfn-chg" style="margin:0 0 12px!important;padding:14px 16px 16px!important;border-radius:16px!important;border:1px solid #b8923f!important;background:linear-gradient(180deg,#f0dc9e,#d1ab56)!important;text-align:center!important">'
		. '<span style="display:block!important;font-size:14px!important;font-weight:700!important;' . $dk . '">Gemeinsam geschafft</span>'
		. '<b style="display:block!important;margin:2px 0 10px!important;font-size:26px!important;line-height:1.2!important;font-weight:800!important;' . $dk . '">' . mxfn_zahl( $s['summe'] ) . ' von ' . mxfn_zahl( $c['ziel'] ) . ' ' . esc_html( $ein ) . '</b>'
		. '<i style="display:block!important;height:14px!important;border-radius:99px!important;overflow:hidden!important;background:rgba(26,21,48,.18)!important"><u style="display:block!important;height:100%!important;border-radius:99px!important;text-decoration:none!important;background:#1a1530!important;width:' . (int) $s['pct'] . '%"></u></i></div>'
		. '<p class="mxfn-h">Läuft von Montag bis Sonntag: ' . esc_html( function_exists( 'mxtg_ch_zeitraum' ) ? mxtg_ch_zeitraum( $c ) : '' ) . '</p>';
	// Dein Anteil je Tag und der Vergleich mit den 4 Wochen davor
	if ( $x['q'] || function_exists( 'mxz_summen' ) ) {
		$v28 = mxfn_plus( (string) $c['start'], -28 ); $sa = array(); $m = array();
		if ( $x['q'] ) { // Quelle ohne Zähler (Startaspekt, Träume …): dieselbe Zählung wie oben bei „dein Anteil“, Tag für Tag
			for ( $i = 0; $i < 7; $i++ ) { $d = mxfn_plus( (string) $c['start'], $i ); if ( $d <= $heute ) { $m[ $d ] = (int) $x['q']['n']( (int) $uid, $d, $d ); } }
			$m[ $v28 ] = (int) $x['q']['n']( (int) $uid, $v28, mxfn_plus( (string) $c['start'], -1 ) );
		} else { $m = (array) mxz_summen( $uid, (string) $c['z'], 'a', $v28 ); }
		 $wn = array( 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ); $vs = 0;
		for ( $i = 0; $i < 7; $i++ ) { $sa[] = array( $wn[ $i ], (int) ( $m[ mxfn_plus( (string) $c['start'], $i ) ] ?? 0 ) ); } foreach ( $m as $d => $n ) { if ( (string) $d < (string) $c['start'] ) { $vs += (int) $n; } }
		$sl = mxfn_saeulen( $sa );
		$u .= mxfn_s( 'Dein Anteil je Tag', '' !== $sl ? str_replace( 'class="mxfn-sa e"', 'class="mxfn-sa e z7 an"', $sl ) : '<p class="mxfn-h">Du hast in dieser Woche noch nicht mitgezählt.</p>' );
		$tage = min( 7, max( 1, mxfn_tage_zwischen( (string) $c['start'], $heute ) + 1 ) ); $ws = array_sum( array_column( $sa, 1 ) ); $jt = $ws / $tage; $vt = $vs / 28;
		if ( $ws > 0 || $vs > 0 ) { $u .= '<p class="mxfn-zy">In dieser Woche zählst du im Schnitt <b>' . mxfn_komma( $jt ) . ' am Tag</b>, in den 4 Wochen davor ' . mxfn_komma( $vt ) . '.</p>'; }
	}
	// Frühere Wochen und deine Bilanz
	$fr = ''; $nn = 0; $gesch = 0; $dabei = 0;
	for ( $v = -1; $v >= -8; $v-- ) {
		$c2 = mxtg_ch_aktuell( $v ); if ( ! $c2 ) { break; } $s2 = mxtg_ch_stand( $c2, $uid ); if ( ! $s2 || ( $s2['summe'] <= 0 && $s2['mein'] <= 0 ) ) { continue; }
		$nn++; $ok = $s2['pct'] >= 100; if ( $ok ) { $gesch++; } if ( $s2['mein'] > 0 ) { $dabei++; }
		$fr .= '<div class="mxfn-zb"><span><b>' . ( $ok ? '✅ ' : '' ) . esc_html( function_exists( 'mxtg_ch_name' ) ? mxtg_ch_name( $c2 ) : (string) $c2['titel'] ) . '</b><small>' . esc_html( function_exists( 'mxtg_ch_zeitraum' ) ? mxtg_ch_zeitraum( $c2 ) : '' ) . '</small></span><i><u style="width:' . (int) $s2['pct'] . '%"></u></i>'
			. '<p class="mxfn-nx">' . mxfn_zahl( $s2['summe'] ) . ' von ' . mxfn_zahl( $c2['ziel'] ) . ' ' . esc_html( (string) ( $c2['einheit'] ?? '' ) ) . ' · dein Anteil: <b>' . mxfn_zahl( $s2['mein'] ) . '</b></p></div>';
	}
	$det = $nn ? mxfn_s( 'Frühere Wochen', '<p class="mxfn-zy">In <b>' . $gesch . ' von ' . $nn . '</b> früheren Wochen wurde das Ziel erreicht. Du hast bei ' . $dabei . ' davon mitgezählt.</p>' . $fr ) : mxfn_s( 'Frühere Wochen', '<p class="mxfn-h">Noch keine frühere Woche. Hier erscheinen die Challenges, die schon vorbei sind.</p>' );
	return array( 'oben' => $oben, 'satz' => $satz, 'z' => $z, 'u' => $u, 'det' => $det );
}

// Meine Zähler (neu in 1.495.0): alle Zähler der Karte mit ihren Tageswerten der letzten 60 Tage.
// Je Zähler: slug, icon, titel, ziel, min (Minuten), fix (Tagesziel nicht änderbar), tage (Tag => Anzahl), gesamt, best (Anzahl, Tag),
// std (Morgens, Mittags, Abends, Nachts; nur wenn die Uhrzeit gespeichert ist), b30 und label2 (zweiter Knopf, z. B. Klarträume), gesetzt (Intention: Abende in 30 Tagen).
// „Einschlaf-Intention“ (einmal am Abend gesetzt) und „Intention für die Nacht“ (wie oft wiederholt) sind hier ein Zähler.
function mxfn_zaehler_daten( $uid ) {
	static $cc = array(); if ( isset( $cc[ $uid ] ) ) { return $cc[ $uid ]; }
	global $wpdb; $h = mxfn_heute(); $von = mxfn_plus( $h, -59 ); $v30 = mxfn_plus( $h, -29 ); $o = array();
	$best = function ( $alle ) { $n = 0; $d = ''; foreach ( (array) $alle as $t => $v ) { if ( (int) $v > $n ) { $n = (int) $v; $d = (string) $t; } } return $n ? array( $n, $d ) : null; };
	$fenster = function ( $alle ) use ( $von, $h ) { $t = array(); foreach ( (array) $alle as $d => $n ) { $d = (string) $d; if ( $d >= $von && $d <= $h && (int) $n > 0 ) { $t[ $d ] = (int) $n; } } return $t; };
	$l = array(); if ( function_exists( 'mxz_liste' ) ) { foreach ( (array) mxz_liste() as $c ) { if ( ! mxfn_ist_relax( $c ) ) { $l[] = $c; } } } if ( function_exists( 'mxz_eigen_c' ) ) { $e = mxz_eigen_c( $uid ); if ( $e ) { $l[] = $e; } }
	$vs = function_exists( 'mxln_zeit_versatz' ) ? (int) mxln_zeit_versatz( $uid ) : 0;
	foreach ( $l as $c ) {
		$sl = (string) ( $c['slug'] ?? '' ); if ( '' === $sl ) { continue; }
		$r = array( 'slug' => $sl, 'icon' => (string) ( $c['icon'] ?? '' ), 'titel' => (string) ( $c['titel'] ?? '' ), 'ziel' => function_exists( 'mxz_ziel' ) ? (int) mxz_ziel( $uid, $c ) : (int) ( $c['ziel'] ?? 0 ), 'min' => 'minuten' === ( $c['art'] ?? '' ), 'fix' => false, 'tage' => array(), 'gesamt' => 0, 'best' => null, 'std' => null, 'b30' => null, 'label2' => '', 'gesetzt' => null );
		if ( ! empty( $c['pr'] ) ) { // eigener Zähler, der eine tägliche Praxis aus dem Logbuch zählt
			$alle = array(); foreach ( mxfn_logbuch( $uid ) as $d => $x ) { $n = (int) ( $x['f']['pr_n'][ $c['pr'] ] ?? 0 ); if ( $n > 0 ) { $alle[ (string) $d ] = $n; } }
			$r['tage'] = $fenster( $alle ); $r['gesamt'] = array_sum( $alle ); $r['best'] = $best( $alle );
		} elseif ( function_exists( 'mxz_summen' ) && function_exists( 'mxz_t' ) ) {
			$t = mxz_t(); $r['tage'] = $fenster( mxz_summen( $uid, $sl, 'a', $von ) );
			$r['gesamt'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(wert),0) FROM $t WHERE user_id=%d AND zaehler=%s AND art='a'", $uid, $sl ) );
			$b = (array) $wpdb->get_results( $wpdb->prepare( "SELECT tag, SUM(wert) n FROM $t WHERE user_id=%d AND zaehler=%s AND art='a' GROUP BY tag ORDER BY n DESC, tag DESC LIMIT 1", $uid, $sl ) );
			$r['best'] = $b && (int) $b[0]->n > 0 ? array( (int) $b[0]->n, (string) $b[0]->tag ) : $best( $r['tage'] );
			$st = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT HOUR(DATE_ADD(zeit, INTERVAL %d MINUTE)) s, SUM(wert) n FROM $t WHERE user_id=%d AND zaehler=%s AND art='a' AND tag>=%s GROUP BY s", $vs, $uid, $sl, $von ) ) as $x ) { $s = (int) $x->s; $st[ $s >= 5 && $s < 11 ? 'Morgens' : ( $s >= 11 && $s < 17 ? 'Mittags' : ( $s >= 17 && $s < 23 ? 'Abends' : 'Nachts' ) ) ] += (int) $x->n; }
			if ( array_sum( $st ) > 0 ) { $r['std'] = $st; }
			if ( '' !== trim( (string) ( $c['knopf2'] ?? '' ) ) ) { $r['b30'] = array_sum( array_map( 'intval', (array) mxz_summen( $uid, $sl, 'b', $v30 ) ) ); $r['label2'] = '' !== trim( (string) ( $c['label2'] ?? '' ) ) ? (string) $c['label2'] : (string) $c['knopf2']; }
		}
		$o[ $sl ] = $r;
	}
	// Intention für die Nacht (Wiederholungen, user_meta mxmr_iw) mit der Einschlaf-Intention (Abende, an denen sie gesetzt wurde) als ein Zähler
	$iw = get_user_meta( $uid, 'mxmr_iw', true ); $iw = is_array( $iw ) ? $iw : array(); $ges = array();
	if ( function_exists( 'mxz_summen' ) && function_exists( 'mxz_t' ) ) { foreach ( (array) mxz_summen( $uid, 'einschlafen', 'a', $v30 ) as $d => $n ) { if ( (int) $n > 0 ) { $ges[ (string) $d ] = 1; } } }
	if ( array_sum( array_map( 'intval', $iw ) ) > 0 || $ges ) { $o['x_int'] = array( 'slug' => 'x_int', 'icon' => '🎯', 'titel' => 'Intention für die Nacht', 'ziel' => function_exists( 'mxmr_iw_ziel' ) ? (int) mxmr_iw_ziel() : 10, 'min' => false, 'fix' => false, 'tage' => $fenster( $iw ), 'gesamt' => array_sum( array_map( 'intval', $iw ) ), 'best' => $best( $iw ), 'std' => null, 'b30' => null, 'label2' => '', 'gesetzt' => count( $ges ) ); }
	// Tragender Satz (user_meta mxen_satz_v, Tag => Anzahl)
	$sv = get_user_meta( $uid, 'mxen_satz_v', true ); $sv = is_array( $sv ) ? $sv : array();
	$sz = get_user_meta( $uid, 'mxen_satz_z', true ); if ( is_array( $sz ) && ! empty( $sz['d'] ) && (int) ( $sz['n'] ?? 0 ) > (int) ( $sv[ $sz['d'] ] ?? 0 ) ) { $sv[ (string) $sz['d'] ] = (int) $sz['n']; } // der letzte gezählte Tag vor 1.494.0 zählt mit
	if ( array_sum( array_map( 'intval', $sv ) ) > 0 ) { $o['x_satz'] = array( 'slug' => 'x_satz', 'icon' => '🌟', 'titel' => 'Tragender Satz', 'ziel' => function_exists( 'mxen_satz_ziel' ) ? (int) mxen_satz_ziel() : 10, 'min' => false, 'fix' => false, 'tage' => $fenster( $sv ), 'gesamt' => array_sum( array_map( 'intval', $sv ) ), 'best' => $best( $sv ), 'std' => null, 'b30' => null, 'label2' => '', 'gesetzt' => null ); }
	return $cc[ $uid ] = $o;
}
// Tage, an denen das Tagesziel erreicht wurde (ohne Ziel: Tage, an denen gezählt wurde), in einem Zeitraum
function mxfn_zaehler_ok( $z, $von, $bis ) { $n = 0; foreach ( $z['tage'] as $d => $v ) { if ( $d >= $von && $d <= $bis && ( $z['ziel'] > 0 ? $v >= $z['ziel'] : $v > 0 ) ) { $n++; } } return $n; }
// Meine Zähler: oben eine Zeile je Zähler (Tagesziel an x von 30 Tagen, Pfeil gegen die 30 davor), darunter ein Zähler im Detail (Auswahl)
function mxfn_k_zaehler( $uid ) {
	$alle = mxfn_zaehler_daten( $uid ); if ( ! $alle ) { return mxfn_leer( 'Es ist noch kein Zähler eingerichtet.' ); }
	$h = mxfn_heute(); $v30 = mxfn_plus( $h, -29 ); $b60 = mxfn_plus( $h, -30 ); $v60 = mxfn_plus( $h, -59 );
	$da = array(); $nie = array(); foreach ( $alle as $sl => $z ) { if ( $z['gesamt'] > 0 || $z['tage'] || $z['gesetzt'] ) { $da[ $sl ] = $z; } else { $nie[ $sl ] = $z; } }
	$nb = ''; foreach ( $nie as $z ) { $nb .= '<span>' . esc_html( trim( $z['icon'] . ' ' . $z['titel'] ) ) . '</span>'; }
	$nb = '' !== $nb ? '<p class="mxfn-gh2">Noch nicht genutzt</p><div class="mxfn-zn">' . $nb . '</div>' : '';
	if ( ! $da ) { return mxfn_leer( 'Tippe im Alltag deine Zähler an, zum Beispiel bei jedem Reality Check. Hier siehst du dann, wie oft du dein Tagesziel erreichst und wann am Tag du daran denkst.' ) . $nb; }
	foreach ( $da as $sl => $z ) { $da[ $sl ]['ok1'] = mxfn_zaehler_ok( $z, $v30, $h ); $da[ $sl ]['ok0'] = mxfn_zaehler_ok( $z, $v60, $b60 ); $da[ $sl ]['t1'] = mxfn_in( $z['tage'], $v30, $h ); }
	uasort( $da, function ( $p, $q ) { return ( $q['ok1'] <=> $p['ok1'] ) ?: ( $q['t1'] <=> $p['t1'] ); } );
	$a = mxfn_aktiv( $uid ); $set = (array) ( $a['zaehler'] ?? array() );
	$j = mxfn_in( $set, $v30, $h ); $v = mxfn_in( $set, $v60, $b60 ); $top = reset( $da );
	$satz = $j ? 'Du hast an ' . $j . ' der letzten 30 Tage gezählt, ' . mxfn_gegen( $j, $v ) . '.' . ( $top['ok1'] > 0 && count( $da ) > 1 ? ' Am treuesten bist du bei „' . $top['titel'] . '“.' : '' ) : 'In den letzten 30 Tagen hast du nichts gezählt.';
	$zk = array( array( '📆', $j . ' / 30', 'Tage gezählt', mxfn_pfeil( $j, $v ) ), array( '🔢', count( array_filter( $da, function ( $z ) { return $z['t1'] > 0; } ) ) . ' / ' . count( $alle ), 'Zähler in Benutzung' ) );
	// 1. Alle Zähler auf einen Blick
	$zl = '';
	foreach ( $da as $z ) { $zl .= '<div class="mxfn-b"><span>' . esc_html( trim( $z['icon'] . ' ' . $z['titel'] ) ) . '</span><i><u style="width:' . (int) round( 100 * $z['ok1'] / 30 ) . '%"></u></i><b>' . (int) $z['ok1'] . ' / 30 ' . mxfn_pfeil( $z['ok1'], $z['ok0'] ) . '</b></div>'; }
	$u = mxfn_s( 'Tagesziel erreicht', '<div class="mxfn-bs">' . $zl . '</div>', 'An so vielen der letzten 30 Tage. Der Pfeil vergleicht mit den 30 Tagen davor.' ) . $nb;
	// 2. Ein Zähler im Detail
	$opt = ''; $pn = ''; $erst = true; $wn = array( 1 => 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' );
	foreach ( $da as $sl => $z ) {
		$ein = $z['min'] ? ' Min.' : ''; $sum = 0; foreach ( $z['tage'] as $d => $n ) { if ( $d >= $v30 ) { $sum += $n; } }
		$zz = array( array( '🎯', $z['ok1'] . ' / 30', $z['ziel'] > 0 ? 'Tagesziel ' . $z['ziel'] . ' erreicht' : 'Tage gezählt', mxfn_pfeil( $z['ok1'], $z['ok0'] ) ), array( '∑', mxfn_zahl( $sum ) . $ein, 'In 30 Tagen' ), $z['best'] ? array( '🏅', mxfn_zahl( $z['best'][0] ) . $ein, 'Bester Tag · ' . mxfn_datum( $z['best'][1] ) ) : null );
		$d = str_replace( 'class="mxfn-z ', 'class="mxfn-z drei ', mxfn_z( array_values( array_filter( $zz ) ) ) );
		// 30 Tage, Tag für Tag
		$mx = max( 1, $z['ziel'], $z['tage'] ? max( $z['tage'] ) : 0 ); $pk = '';
		for ( $i = 29; $i >= 0; $i-- ) { $t = mxfn_plus( $h, -$i ); $n = (int) ( $z['tage'][ $t ] ?? 0 ); $ok = $z['ziel'] > 0 ? $n >= $z['ziel'] : $n > 0; $pk .= '<i class="' . ( $ok ? 'ok' : '' ) . '" title="' . esc_attr( mxfn_wtag( $t ) . ' ' . mxfn_datum( $t ) . ': ' . $n ) . '"><u style="height:' . round( 100 * $n / $mx, 1 ) . '%"></u></i>'; }
		$d .= mxfn_s( 'Die letzten 30 Tage', '<div class="mxfn-v30">' . $pk . '</div><p class="mxfn-leg l"><span>' . esc_html( mxfn_datum( $v30 ) ) . '</span><span><i class="ok"></i>' . ( $z['ziel'] > 0 ? 'Tagesziel erreicht' : 'gezählt' ) . '</span><span>heute</span></p>' );
		if ( null !== $z['b30'] ) { $d .= '<p class="mxfn-zy">✨ ' . esc_html( $z['label2'] ) . ' in 30 Tagen: <b>' . (int) $z['b30'] . '</b></p>'; }
		if ( null !== $z['gesetzt'] ) { $d .= '<p class="mxfn-zy">🌙 Intention am Abend gesetzt: an <b>' . (int) $z['gesetzt'] . '</b> von 30 Abenden</p>'; }
		// Wann am Tag
		if ( $z['std'] ) {
			$g = array_sum( $z['std'] ); $luecke = '';
			foreach ( array( 'Morgens' => 'morgens', 'Mittags' => 'mittags', 'Abends' => 'abends' ) as $k => $w ) { if ( $g >= 20 && $z['std'][ $k ] / $g < 0.1 ) { $luecke = ucfirst( $w ) . ' denkst du kaum daran.'; break; } }
			$d .= mxfn_s( 'Wann am Tag', mxfn_balken( array_filter( $z['std'] ), $ein ), trim( 'Die letzten 60 Tage. ' . $luecke ) );
		}
		// Wochentage: Schnitt der letzten 8 Wochen
		$wt = array_fill( 1, 7, 0 ); for ( $i = 0; $i < 56; $i++ ) { $t = mxfn_plus( $h, -$i ); $wt[ (int) gmdate( 'N', strtotime( $t . ' 12:00:00 UTC' ) ) ] += (int) ( $z['tage'][ $t ] ?? 0 ); }
		if ( array_sum( $wt ) >= 14 ) { $sa = array(); foreach ( $wt as $k => $n ) { $sa[] = array( $wn[ $k ], (int) round( $n / 8 ) ); } $ws = mxfn_saeulen( $sa ); if ( '' !== $ws ) { $d .= mxfn_s( 'An welchen Wochentagen', $ws, 'Schnitt je Wochentag aus den letzten 8 Wochen.' ); } }
		// Passt das Tagesziel?
		if ( $z['ziel'] > 0 && $z['t1'] >= 10 ) {
			$wo = $z['fix'] ? '' : ' Du änderst es in Konto & Settings unter „Zähler“.';
			if ( $z['ok1'] >= 27 ) { $d .= '<p class="mxfn-tipp">💡 Du erreichst dein Tagesziel fast jeden Tag.' . ( $z['fix'] ? '' : ' Vielleicht passt jetzt ein höheres Ziel.' . esc_html( $wo ) ) . '</p>'; }
			elseif ( 0 === $z['ok1'] ) { $d .= '<p class="mxfn-tipp">💡 Du zählst regelmäßig, erreichst das Tagesziel von ' . (int) $z['ziel'] . ' aber nie.' . ( $z['fix'] ? '' : ' Ein kleineres Ziel motiviert mehr.' . esc_html( $wo ) ) . '</p>'; }
		}
		$d .= '<p class="mxfn-h">Insgesamt gezählt: <b>' . mxfn_zahl( $z['gesamt'] ) . esc_html( $ein ) . '</b></p>';
		$opt .= '<option value="' . esc_attr( $sl ) . '"' . ( $erst ? ' selected' : '' ) . '>' . esc_html( trim( $z['icon'] . ' ' . $z['titel'] ) ) . '</option>';
		$pn .= '<div class="mxfn-zd" data-z="' . esc_attr( $sl ) . '"' . ( $erst ? '' : ' hidden' ) . '>' . $d . '</div>'; $erst = false;
	}
	$u .= mxfn_s( 'Ein Zähler im Detail', ( count( $da ) > 1 ? '<label class="mxfn-zw"><span>Zähler wählen</span><select class="mxfn-zsel" aria-label="Zähler wählen">' . $opt . '</select></label>' : '' ) . $pn );
	return array( 'satz' => $satz, 'z' => $zk, 'u' => $u );
}

// ---------------------------------------------------------------------------
// Ruhepol (neu in 1.505.0): gleicher Aufbau wie alle Karten. Die Hauptzahl ist der Gesamt-Stress aus dem Wochen-Check (weniger ist besser),
// der Ruhepol-Wert steht als Startwert des Durchgangs im Detail. Gezählt wird nach Säulen, getrennt nach Plan und frei gewählten Übungen.
// ---------------------------------------------------------------------------
// Stress im Moment je Tag (Schnitt der Einträge, 1 bis 10), aus den Ruhepol-Daten
function mxfn_rp_mom( $d ) {
	$t = array(); foreach ( (array) ( $d['mom'] ?? array() ) as $e ) { if ( ! is_array( $e ) || empty( $e[0] ) ) { continue; } $t[ wp_date( 'Y-m-d', (int) $e[0] ) ][] = (int) ( $e[1] ?? 0 ); }
	$o = array(); foreach ( $t as $k => $l ) { $o[ $k ] = array_sum( $l ) / count( $l ); } ksort( $o ); return $o;
}
// Pfeil für Werte, bei denen weniger besser ist (Stress): gesunken ist grün
function mxfn_pfeil_weniger( $jetzt, $vor ) { return (float) $jetzt < (float) $vor ? '<em class="up">▼</em>' : ( (float) $jetzt > (float) $vor ? '<em class="dn">▲</em>' : '<em class="eq">●</em>' ); }
// Die letzten 30 Tage des Plans (frühestens ab dem Start des Durchgangs): geplant und gemacht je Säule, je Plan-Woche, die Übungen und die Minuten
function mxfn_rp_plan( $uid, $d ) {
	$o = array( 'soll' => 0, 'ist' => 0, 'sae' => array(), 'wo' => array(), 'ueb' => array(), 'min' => 0.0, 'tage' => 0 );
	if ( ! function_exists( 'mxst_zeilen' ) || empty( $d['plan']['t'] ) || empty( $d['start_d'] ) ) { return $o; }
	$heute = mxfn_heute(); $ab = max( mxfn_plus( $heute, -29 ), (string) $d['start_d'] );
	for ( $t = $ab; $t <= $heute; $t = mxfn_plus( $t, 1 ) ) {
		$z = (array) mxst_zeilen( $uid, $d, $t ); $o['tage']++; $wn = function_exists( 'mxst_woche_nr' ) ? max( 1, (int) mxst_woche_nr( $d, $t ) ) : 1;
		if ( ! isset( $o['wo'][ $wn ] ) ) { $o['wo'][ $wn ] = array( 0, 0 ); }
		foreach ( (array) ( $z['bl'] ?? array() ) as $bl ) {
			foreach ( (array) $bl as $r ) {
				$ex = (array) ( $r['ex'] ?? array() ); $typ = (string) ( $r['typ'] ?? '' ); $s = 'atem' === $typ ? 'atem' : ( 'pm' === $typ ? 'pm' : (string) ( $ex[0] ?? 'm' ) ); $ok = ! empty( $r['ok'] );
				if ( ! isset( $o['sae'][ $s ] ) ) { $o['sae'][ $s ] = array( 0, 0 ); }
				$o['soll']++; $o['sae'][ $s ][1]++; $o['wo'][ $wn ][1]++;
				if ( $ok ) { $o['ist']++; $o['sae'][ $s ][0]++; $o['wo'][ $wn ][0]++; $nm = (string) ( $ex[1] ?? '' ); if ( '' !== $nm ) { $o['ueb'][ $nm ] = ( $o['ueb'][ $nm ] ?? 0 ) + 1; } $o['min'] += (float) ( $ex[3] ?? 0 ) * ( 'pm' === $typ ? max( 1, (int) ( $r['n'] ?? 1 ) ) : 1 ); }
			}
		}
	}
	ksort( $o['wo'] ); return $o;
}
function mxfn_k_ruhepol( $uid ) {
	$d = function_exists( 'mxst_daten' ) ? (array) mxst_daten( $uid ) : array();
	if ( ! $d ) { return mxfn_leer( 'Mach im Ruhepol deinen ersten Check, dann siehst du hier deinen Stress-Verlauf, deinen Plan und was du übst.' ); }
	if ( ! function_exists( 'mxst_pss_wert' ) || ! function_exists( 'mxsb_saeulen' ) ) { $h = function_exists( 'mxfz_ruhepol' ) ? (string) mxfz_ruhepol( $uid ) : ''; return '' !== trim( $h ) ? '<div class="mxfn-alt">' . $h . '</div>' : mxfn_leer( 'Der Ruhepol ist gerade nicht verfügbar.' ); }
	$heute = mxfn_heute(); $v30 = mxfn_plus( $heute, -29 ); $b60 = mxfn_plus( $heute, -30 ); $v60 = mxfn_plus( $heute, -59 );
	$a = mxfn_aktiv( $uid ); $j = mxfn_in( $a['ruhepol'] ?? array(), $v30, $heute ); $v = mxfn_in( $a['ruhepol'] ?? array(), $v60, $b60 );
	// Gesamt-Stress aus dem Wochen-Check: Start und jede Woche (0 bis 20, weniger ist besser)
	$wk = (array) ( $d['wk'] ?? array() ); ksort( $wk ); $st = array(); foreach ( $wk as $k => $x ) { $st[ (int) $k ] = (int) mxst_pss_wert( (array) ( $x['p'] ?? array() ) ); }
	$s0 = $st ? (int) reset( $st ) : null; $s1 = $st ? (int) end( $st ) : null; $stufe = null !== $s1 && function_exists( 'mxst_pss_stufe' ) ? (string) mxst_pss_stufe( $s1 ) : '';
	$pl = mxfn_rp_plan( $uid, $d ); $pct = $pl['soll'] ? (int) round( 100 * $pl['ist'] / $pl['soll'] ) : null;
	$satz = 'Du hast an ' . $j . ' der letzten 30 Tage im Ruhepol geübt, ' . mxfn_gegen( $j, $v ) . '.';
	if ( null !== $s1 ) { $satz .= ' Dein Gesamt-Stress liegt bei ' . $s1 . ' von 20' . ( count( $st ) > 1 ? ( $s1 < $s0 ? ', ' . ( $s0 - $s1 ) . ' weniger als beim Start' : ( $s1 > $s0 ? ', ' . ( $s1 - $s0 ) . ' mehr als beim Start' : ', so wie beim Start' ) ) : '' ) . '.'; }
	$z = array( array( '📆', $j . ' / 30', 'Tage geübt', mxfn_pfeil( $j, $v ) ) );
	if ( null !== $s1 ) { $z[] = array( '🌡', $s1 . ' / 20', 'Gesamt-Stress · weniger ist besser', count( $st ) > 1 ? mxfn_pfeil_weniger( $s1, $s0 ) : '' ); }
	if ( null !== $pct ) { $z[] = array( '✅', $pct . ' %', 'vom Plan gemacht' ); }
	$u = ''; $det = ''; $box = function ( $titel, $in ) { return '<div class="mxfn-zk"><h4>' . $titel . '</h4>' . $in . '</div>'; };
	// 1. Stress-Verlauf in Worten und als Säulen
	if ( $st ) {
		$sa = array(); foreach ( $st as $k => $x ) { $sa[] = array( 0 === $k ? 'Start' : 'W' . $k, $x ); }
		$tx = count( $st ) > 1 ? ( $s1 < $s0 ? 'Seit dem Start ist dein Gesamt-Stress von ' . $s0 . ' auf ' . $s1 . ' gesunken. Das ist gut: weniger ist besser.' : ( $s1 > $s0 ? 'Seit dem Start ist dein Gesamt-Stress von ' . $s0 . ' auf ' . $s1 . ' gestiegen. Einzelne Wochen schwanken.' : 'Dein Gesamt-Stress ist seit dem Start gleich geblieben (' . $s1 . ').' ) ) : 'Dein Gesamt-Stress beim Start: ' . $s1 . '. Nach dem ersten Wochen-Check siehst du hier, wie er sich bewegt.';
		$u .= $box( '🌡 Dein Stress-Verlauf', '<p class="mxfn-zy">' . esc_html( $tx ) . ( '' !== $stufe ? ' Stufe jetzt: <b>' . esc_html( $stufe ) . '</b>.' : '' ) . '</p>' . ( count( $sa ) > 1 ? '<p class="mxfn-h">Gesamt-Stress je Wochen-Check, von 0 (ganz ruhig) bis 20 (sehr hoch).</p>' . mxfn_saeulen( $sa ) : '' ) );
	}
	// 2. Dein Plan: Woche, Ziel, gemacht von geplant
	if ( $pl['soll'] ) {
		$wn = function_exists( 'mxst_woche_nr' ) ? max( 1, (int) mxst_woche_nr( $d ) ) : 1; $ziel = trim( wp_strip_all_tags( (string) ( $d['plan']['ziel'] ?? '' ) ) );
		$in = '<p class="mxfn-zy">' . ( $wn <= 4 ? 'Du bist in <b>Woche ' . $wn . ' von 4</b>.' : 'Du hast die 4 Wochen geschafft und übst weiter mit dem Plan von Woche 4.' ) . ( '' !== $ziel ? ' Dein Ziel: ' . esc_html( $ziel ) : '' ) . '</p>'
			. '<div class="mxfn-zb"><span><b>' . $pl['ist'] . ' von ' . $pl['soll'] . ' geplanten Übungen gemacht</b><small>' . $pct . ' %</small></span><i><u style="width:' . $pct . '%"></u></i></div>';
		if ( count( $pl['wo'] ) > 1 ) { $wb = ''; foreach ( $pl['wo'] as $k => $x ) { $wb .= '<div class="mxfn-b"><span>Woche ' . (int) $k . '</span><i><u style="width:' . (int) round( 100 * $x[0] / max( 1, $x[1] ) ) . '%"></u></i><b>' . (int) $x[0] . ' / ' . (int) $x[1] . '</b></div>'; } $in .= '<div class="mxfn-bs">' . $wb . '</div>'; }
		$u .= $box( '🗓 Dein Plan', $in . '<p class="mxfn-h" style="margin-top:8px">Gezählt sind die letzten ' . (int) $pl['tage'] . ' Tage dieses Durchgangs.</p>' );
	}
	// 3. Stress im Moment und dein Muster (letzte 30 Tage gegen die 30 davor)
	$mom = mxfn_rp_mom( $d ); $m1 = array(); $m0 = array(); foreach ( $mom as $t => $x ) { if ( $t >= $v30 ) { $m1[] = $x; } elseif ( $t >= $v60 ) { $m0[] = $x; } }
	if ( $m1 ) {
		$a1 = array_sum( $m1 ) / count( $m1 ); $in = '<p class="mxfn-zy">Im Schnitt <b>' . mxfn_komma( $a1 ) . ' von 10</b> ' . ( $m0 ? mxfn_pfeil_weniger( round( $a1, 1 ), round( array_sum( $m0 ) / count( $m0 ), 1 ) ) . ', in den 30 Tagen davor ' . mxfn_komma( array_sum( $m0 ) / count( $m0 ) ) : '' ) . ' · an ' . count( $m1 ) . ( 1 === count( $m1 ) ? ' Tag' : ' Tagen' ) . ' eingetragen.</p>';
		$bd = array( 'm' => array(), 't' => array(), 'a' => array() ); $br = array(); $ab = strtotime( $v30 . ' 00:00:00 UTC' ); $n = 0;
		foreach ( (array) ( $d['mom'] ?? array() ) as $e ) { if ( ! is_array( $e ) || (int) ( $e[0] ?? 0 ) < $ab ) { continue; } $n++; $bd[ function_exists( 'mxst_band' ) ? (string) mxst_band( (int) $e[0] ) : 't' ][] = (int) $e[1]; if ( ! empty( $e[2] ) ) { $br[ (string) $e[2] ][] = (int) $e[1]; } }
		if ( $n >= 6 ) {
			$bn = array( 'm' => 'morgens', 't' => 'am Nachmittag', 'a' => 'abends' ); $av = array(); foreach ( $bd as $k => $l ) { if ( count( $l ) >= 2 ) { $av[ $k ] = array_sum( $l ) / count( $l ); } } arsort( $av ); $ms = array();
			if ( count( $av ) > 1 ) { $k = (string) key( $av ); $ms[] = 'Dein Stress ist meist ' . $bn[ $k ] . ' am höchsten (Ø ' . mxfn_komma( $av[ $k ] ) . ').'; }
			$bb = array(); foreach ( $br as $k => $l ) { if ( count( $l ) >= 2 ) { $bb[ $k ] = array_sum( $l ) / count( $l ); } } arsort( $bb );
			if ( $bb && function_exists( 'mxst_bereich_name' ) ) { $k = (string) key( $bb ); $ms[] = 'Am stärksten erlebst du ihn bei „' . trim( wp_strip_all_tags( (string) mxst_bereich_name( $k ) ) ) . '“ (Ø ' . mxfn_komma( $bb[ $k ] ) . ').'; }
			if ( $ms ) { $in .= '<p class="mxfn-tipp">💡 Dein Muster: ' . esc_html( implode( ' ', $ms ) ) . '</p>'; }
		}
		$u .= $box( '⚡ Stress im Moment · 30 Tage', $in );
	}
	// Alles im Detail: Lebensbereiche
	$f = $wk ? (array) reset( $wk ) : array(); $l = $wk ? (array) end( $wk ) : array(); $lb = '';
	foreach ( (array) ( $d['plan']['areas'] ?? array() ) as $b ) {
		$a0 = (int) ( $f['r'][ $b ] ?? 0 ); $a1 = (int) ( $l['r'][ $b ] ?? 0 ); if ( ! $a0 || ! function_exists( 'mxst_bereich_name' ) ) { continue; } if ( ! $a1 ) { $a1 = $a0; }
		$lb .= '<div class="mxfn-zb"><span><b>' . esc_html( trim( wp_strip_all_tags( (string) mxst_bereich_name( $b ) ) ) ) . '</b><small>' . ( count( $wk ) > 1 ? $a0 . ' → ' . $a1 . ' ' . mxfn_pfeil_weniger( $a1, $a0 ) : $a1 . ' von 10' ) . '</small></span><i><u style="width:' . ( 10 * $a1 ) . '%"></u></i></div>';
	}
	if ( '' !== $lb ) { $det .= mxfn_s( 'Deine Lebensbereiche', $lb, 'Belastung von 1 bis 10, vom Start bis zum letzten Wochen-Check. Weniger ist besser.' ); }
	// Säulen: im Plan geplant und gemacht, dazu frei gewählte Übungen (Werkzeugkasten)
	$sn = (array) mxsb_saeulen(); $name = function ( $k ) use ( $sn ) { return 'atem' === $k ? '🌬 Atmen' : ( 'pm' === $k ? '⚡ Powermoves' : ( isset( $sn[ $k ] ) ? $sn[ $k ][1] . ' ' . $sn[ $k ][0] : 'Weitere' ) ); };
	if ( $pl['sae'] ) {
		$zl = ''; $kurz = array(); $ord = array_merge( array_keys( $sn ), array( 'atem', 'pm' ) );
		foreach ( $ord as $k ) { if ( ! isset( $pl['sae'][ $k ] ) ) { continue; } $x = $pl['sae'][ $k ]; $q = $x[1] ? $x[0] / $x[1] : 0; if ( $x[1] >= 4 && $q < 0.4 ) { $kurz[] = trim( preg_replace( '/^\S+\s/u', '', $name( $k ) ) ); } $zl .= '<div class="mxfn-b"><span>' . esc_html( $name( $k ) ) . '</span><i><u style="width:' . (int) round( 100 * $q ) . '%"></u></i><b>' . (int) $x[0] . ' / ' . (int) $x[1] . '</b></div>'; }
		$det .= mxfn_s( 'Im Plan: gemacht von geplant je Säule', '<div class="mxfn-bs">' . $zl . '</div>' . ( $kurz ? '<p class="mxfn-tipp">💡 Das kommt gerade zu kurz: ' . esc_html( implode( ', ', $kurz ) ) . '.</p>' : '' ), 'Die letzten ' . (int) $pl['tage'] . ' Tage. Nur Übungen, die in deinem Plan stehen.' );
	}
	$bib = function_exists( 'mxsb_bib' ) ? (array) mxsb_bib() : array(); $fr = array(); $frn = 0; $ueb = $pl['ueb']; $min = (float) $pl['min'];
	foreach ( (array) ( $d['frei'] ?? array() ) as $t => $ids ) { if ( (string) $t < $v30 ) { continue; } foreach ( (array) $ids as $id ) { $x = $bib[ (string) $id ] ?? null; if ( ! $x ) { continue; } $frn++; $k = 'pm' === ( $x[8] ?? '' ) ? 'pm' : (string) $x[0]; $fr[ $name( $k ) ] = ( $fr[ $name( $k ) ] ?? 0 ) + 1; $ueb[ (string) $x[1] ] = ( $ueb[ (string) $x[1] ] ?? 0 ) + 1; $min += (float) ( $x[3] ?? 0 ); } }
	if ( $fr ) { arsort( $fr ); $det .= mxfn_s( 'Frei gewählt: aus dem Werkzeugkasten', mxfn_balken( $fr, ' ×' ), 'Übungen der letzten 30 Tage, die nicht im Plan standen.' ); }
	if ( $ueb ) { arsort( $ueb ); $det .= mxfn_s( 'Deine häufigsten Übungen · 30 Tage', mxfn_balken( array_slice( $ueb, 0, 6, true ), ' ×' ), $min >= 1 ? 'Zusammen rund ' . mxfn_zahl( round( $min ) ) . ' Minuten geübt (ohne Atemübungen, die bei Relax & Atmen zählen).' : '' ); }
	// Serien
	if ( function_exists( 'mxst_streak' ) && function_exists( 'mxst_statistik' ) ) { $sk = (int) mxst_streak( $d ); $sb = (int) ( mxst_statistik( $d )['best'] ?? 0 ); $det .= mxfn_s( 'Deine Serien', mxfn_z( array( array( '🔥', $sk, 1 === $sk ? 'Tag in Folge' : 'Tage in Folge' ), array( '📅', max( $sk, $sb ), 'längste Serie' ) ) ) ); }
	// Durchgänge im Vergleich: Ruhepol-Wert beim Start und Gesamt-Stress vom Start bis zum Ende
	$tr = '';
	$zeile = function ( $wann, $wert, $w ) { ksort( $w ); $p = array(); foreach ( $w as $x ) { $p[] = (int) mxst_pss_wert( (array) ( $x['p'] ?? array() ) ); } return '<tr><td>' . esc_html( $wann ) . '</td><td>' . ( null !== $wert ? (int) $wert : '–' ) . '</td><td>' . ( $p ? ( count( $p ) > 1 ? reset( $p ) . ' → ' . end( $p ) . ' ' . mxfn_pfeil_weniger( end( $p ), reset( $p ) ) : (string) reset( $p ) ) : '–' ) . '</td></tr>'; };
	foreach ( (array) ( $d['frueher'] ?? array() ) as $x ) { if ( ! is_array( $x ) ) { continue; } $von = ! empty( $x['start_d'] ) ? (string) $x['start_d'] : ( ! empty( $x['start'] ) ? wp_date( 'Y-m-d', (int) $x['start'] ) : '' ); if ( '' === $von ) { continue; } $tr .= $zeile( mxfn_datum( $von ) . ( ! empty( $x['bis'] ) ? ' bis ' . mxfn_datum( (string) $x['bis'] ) : '' ), $x['wert'] ?? null, (array) ( $x['wk'] ?? array() ) ); }
	$tr .= $zeile( 'Seit ' . ( ! empty( $d['start_d'] ) ? mxfn_datum( (string) $d['start_d'] ) : 'dem Start' ) . ' (läuft)', $d['wert'] ?? null, $wk );
	$det .= mxfn_s( 'Deine Durchgänge', '<table class="mxfn-t"><tr><th>Zeitraum</th><th>Ruhepol-Wert beim Start</th><th>Gesamt-Stress</th></tr>' . $tr . '</table>', 'Der Ruhepol-Wert (bis 100, mehr ist besser) wird nur beim Check ermittelt und gilt als Startwert des Durchgangs. Der Gesamt-Stress (bis 20, weniger ist besser) bewegt sich mit jedem Wochen-Check.' );
	return array( 'satz' => $satz, 'z' => $z, 'u' => $u, 'det' => $det );
}

function mxfn_karte( $uid, $k ) {
	$ks = mxfn_kacheln( $uid ); if ( ! isset( $ks[ $k ] ) ) { return ''; }
	$fn = 'mxfn_k_' . $k; if ( ! function_exists( $fn ) ) { return ''; }
	// Fällt ein Bereich aus, bleibt die Seite stehen und nur diese Karte sagt Bescheid
	try {
		$r = $fn( $uid ); if ( ! is_array( $r ) ) { return (string) $r; }
		if ( 'tag' !== $k && empty( $r['eigene_zus'] ) ) { $r['zus'] = mxfn_zus_html( $uid, $k ) . (string) ( $r['zus'] ?? '' ); }
		if ( 'selbst' === $k ) { $r['weg'] = 1; } return mxfn_bau( $r );
	} catch ( \Throwable $e ) { if ( function_exists( 'error_log' ) ) { error_log( 'Matrixxer Core, Mein Fortschritt, Karte ' . $k . ': ' . $e->getMessage() ); } return mxfn_leer( 'Diese Auswertung ist gerade nicht verfügbar. Bitte versuche es später noch einmal.' ); }
}
// Karte nachladen: die Seite selbst wird mit mxfn_k aufgerufen und liefert nur die Karte (so stimmen Adressen und Rechte wie auf der Seite)
add_action( 'template_redirect', function () {
	if ( empty( $_POST['mxfn_k'] ) || ! is_user_logged_in() ) { return; }
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) ( $_POST['n'] ?? '' ) ) ), 'mxfn' ) ) { wp_send_json_error( array( 'm' => 'abgelaufen' ) ); }
	$k = mxfn_alias( sanitize_key( wp_unslash( (string) $_POST['mxfn_k'] ) ) ); $uid = get_current_user_id();
	nocache_headers(); $h = mxfn_karte( $uid, $k );
	if ( '' === trim( $h ) ) { wp_send_json_error(); }
	$aw = array( 'html' => $h ); if ( ! empty( $_POST['c'] ) ) { $aw['css'] = mxfn_css(); }
	wp_send_json_success( $aw );
}, 0 );

// ---------------------------------------------------------------------------
// Die Seite
// ---------------------------------------------------------------------------
function mxfn_knopf( $k, $x, $cls, $in ) { return '<button type="button" class="mxfn-k' . $cls . '" data-k="' . esc_attr( $k ) . '" data-t="' . esc_attr( $x[0] . ' ' . $x[1] ) . '" style="--c:' . esc_attr( $x[3] ) . ';--p:' . esc_attr( mxfn_hell( $x[3] ) ) . '" aria-haspopup="dialog">' . $in . '</button>'; }
function mxfn_html( $uid ) {
	$uid = (int) $uid; $ks = mxfn_kacheln( $uid ); $b = mxfn_blick( $uid );
	try { $kn = mxfn_kenn( $uid ); } catch ( \Throwable $e ) { $kn = array(); }
	try { $mw = mxfn_woche_html( $uid ); } catch ( \Throwable $e ) { $mw = ''; }
	$auf = mxfn_alias( isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : '' ); if ( ! isset( $ks[ $auf ] ) ) { $auf = ''; }
	// Meine Bereiche: nur was schon begonnen ist, mit der wichtigsten Zahl außen. Der Rest steht klein unter „Noch nicht begonnen“.
	$an = array(); $aus = array(); $dr = array();
	foreach ( $ks as $k => $x ) { if ( 'b' === $x[4] ) { if ( ! isset( $kn[ $k ] ) || ! empty( $kn[ $k ][3] ) ) { $an[ $k ] = $x; } else { $aus[ $k ] = $x; } } elseif ( 'd' === $x[4] ) { $dr[ $k ] = $x; } }
	$bh = ''; $i = 0; $n = count( $an );
	foreach ( $an as $k => $x ) {
		$i++; $z = $kn[ $k ] ?? null;
		$bh .= mxfn_knopf( $k, $x, ( $n % 2 && $i === $n ) ? ' br' : '', '<span class="i" aria-hidden="true">' . $x[0] . '</span><b>' . esc_html( $x[1] ) . '</b>' . ( $z ? '<span class="kz">' . esc_html( (string) $z[0] ) . mxfn_ri_html( (string) $z[2] ) . '</span><small>' . esc_html( (string) $z[1] ) . '</small>' : '<small>' . esc_html( $x[2] ) . '</small>' ) . '<span class="ch" aria-hidden="true">›</span>' );
	}
	$nh = ''; foreach ( $aus as $k => $x ) { $nh .= mxfn_knopf( $k, $x, ' nb', '<span aria-hidden="true">' . $x[0] . '</span> ' . esc_html( $x[1] ) ); }
	$dh = ''; $i = 0; $n = count( $dr );
	foreach ( $dr as $k => $x ) { $i++; $dh .= mxfn_knopf( $k, $x, ' kl' . ( ( $n % 2 && $i === $n ) ? ' br' : '' ), '<span class="i" aria-hidden="true">' . $x[0] . '</span><span class="tx"><b' . ( preg_match( '/\S{13,}/u', (string) $x[1] ) ? ' class="lw"' : '' ) . '>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></span>' ); }
	$neu = ! $b['tage'];
	return mxfn_css() . '<div class="mxfn" id="mxfn" data-u="' . esc_url( mxfn_url() ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxfn' ) ) . '" data-auf="' . esc_attr( $auf ) . '" data-bz="' . esc_attr( isset( $_GET['bz'] ) ? sanitize_key( wp_unslash( $_GET['bz'] ) ) : '' ) . '" data-bo="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">'
		. '<div class="mxfn-top"><div class="mxfn-intro"><h2>📈 Mein Fortschritt</h2><p>' . ( $neu ? 'Hier sammelt sich alles, was du einträgst. Mach heute deinen ersten Eintrag, dann füllen sich die Zahlen.' : 'Oben deine Woche, darunter jeder Bereich mit seiner wichtigsten Zahl. Tippe eine Kachel an.' ) . '</p></div>' . $mw . '</div>'
		. '<div class="mxfn-2"><div class="mxfn-li">'
		. '<h3 class="mxfn-gh">Meine Bereiche</h3>' . ( '' !== $bh ? '<div class="mxfn-ks">' . $bh . '</div>' : '<p class="mxfn-leer">Sobald du in einem Bereich etwas einträgst, erscheint er hier mit seiner wichtigsten Zahl.</p>' )
		. ( '' !== $nh ? '<p class="mxfn-gh2">Noch nicht begonnen</p><div class="mxfn-nbs">' . $nh . '</div>' : '' )
		. ( '' !== $dh ? '<h3 class="mxfn-gh">Dranbleiben</h3><div class="mxfn-kd">' . $dh . '</div>' : '' )
		. '</div><div class="mxfn-ov" hidden><div class="mxfn-sh" role="dialog" aria-modal="true" aria-labelledby="mxfn-tt"><div class="mxfn-shk"><b id="mxfn-tt"></b><button type="button" class="mxfn-x" aria-label="Schließen">&#10005;</button></div><div class="mxfn-shb"></div></div></div></div>'
		. '</div>' . mxfn_js();
}
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'bereich' === $ans && function_exists( 'mxco_url' ) ? mxfn_html( $uid ) : $x; }, 20, 3 ); // seit 1.517.0 nur noch Rückfall: die Seite leitet in die Bereiche um (mxfn_ziel)

function mxfn_css() {
	return '<style>' . <<<'CSS'
.mxfn{color:#14112b;margin:0 0 18px}.mxfn *{box-sizing:border-box}
.mxfn-top{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin:0 0 14px}
.mxfn-intro{padding:14px 16px;border-radius:20px;background:#7c5cff;color:#fff}.mxfn-intro h2{margin:0 0 2px;font-size:21px;line-height:1.2;color:#fff!important;text-align:left}.mxfn-intro p{margin:0;font-size:14px;line-height:1.4;color:#fff!important;opacity:.95;text-align:left}
.mxfn-mw{padding:12px 14px 12px;border-radius:20px;background:#fff;border:2px solid var(--c,#64748b)}.mxfn-mw>.mxfn-bt{color:var(--c,#475569)}
.mxfn-ser{display:flex;align-items:baseline;flex-wrap:wrap;gap:4px 10px;margin:0 0 10px}.mxfn-ser b{font-size:26px;line-height:1;color:#14112b}.mxfn-ser span{font-size:14px;line-height:1.3;color:#4d4a68}
.mxfn-mw .mxfn-7{margin:0 0 12px;max-width:340px}
.mxfn-auf{list-style:none!important;margin:0 0 6px!important;padding:0!important}.mxfn-auf li{margin:0 0 6px;padding:0}
.mxfn-auf button,.mxfn-auf button:hover,.mxfn-auf button:focus{display:flex;justify-content:space-between;align-items:center;gap:8px;width:100%;min-height:44px;margin:0;padding:8px 12px;border-radius:12px!important;border:0!important;background:var(--p,#f1f5f9)!important;color:#14112b!important;font:inherit;font-size:14.5px;font-weight:600;line-height:1.3;text-align:left;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}
.mxfn-auf button i{flex:none;font-style:normal;font-size:20px;line-height:1;color:var(--c,#64748b);font-weight:700}.mxfn-auf li.leer{padding:10px 12px;border-radius:12px;background:var(--p,#f1f5f9);font-size:14.5px;line-height:1.4;color:#14112b}
.mxfn .mxfn-mehr,.mxfn .mxfn-mehr:hover,.mxfn .mxfn-mehr:focus{display:inline-flex;align-items:center;gap:6px;min-height:40px;margin:0;padding:4px 2px;border:0!important;border-radius:8px!important;background:none!important;color:var(--c,#64748b)!important;font:inherit;font-size:14.5px;font-weight:700;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}.mxfn .mxfn-mehr.on{text-decoration:underline}
@media(min-width:700px){.mxfn-mw{display:grid;grid-template-columns:minmax(0,4fr) minmax(0,7fr);gap:0 18px;align-items:start}.mxfn-mw>.mxfn-bt{grid-column:1/-1}}
.mxfn-gh{margin:16px 0 8px!important;padding:0 0 0 10px!important;border-left:5px solid #64748b;font-size:16.5px!important;line-height:1.3;color:#14112b!important;text-align:left}.mxfn-li>.mxfn-gh:first-child{margin-top:0!important}
.mxfn-gh2{margin:12px 0 6px!important;font-size:13px;color:#5a567a!important}
.mxfn-k .kz{font-size:21px;font-weight:800;line-height:1.15;color:#14112b}.mxfn-k .kz em{margin-left:5px}
.mxfn-kd{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:1fr;gap:10px}
.mxfn-kd .mxfn-k,.mxfn-kd .mxfn-k:hover,.mxfn-kd .mxfn-k:focus{display:flex;align-items:center;gap:10px;min-height:62px;width:100%;margin:0;padding:8px 10px;border-radius:14px!important;border:1.5px solid var(--c)!important;border-left:6px solid var(--c)!important;background:var(--p)!important;color:#14112b!important;text-align:left;font:inherit;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}
.mxfn-kd .mxfn-k .i{flex:none;font-size:20px}.mxfn-kd .tx{display:flex;flex-direction:column;min-width:0}.mxfn-kd .tx b{font-size:13.5px;line-height:1.2;overflow-wrap:anywhere}@media(max-width:699px){.mxfn-kd .mxfn-k,.mxfn-kd .mxfn-k:hover,.mxfn-kd .mxfn-k:focus{gap:8px;padding:8px}.mxfn .mxfn-tabs button{font-size:clamp(10.5px,3.1vw,13px);padding:6px 4px}}@media(min-width:700px){.mxfn-kd .tx b{font-size:14.5px}}.mxfn-kd .tx small{font-size:12px;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxfn-kd .mxfn-k.br{grid-column:1/-1}.mxfn-kd .mxfn-k.on,.mxfn-nbs .mxfn-k.on{background:#fff!important;box-shadow:0 0 0 3px var(--c)!important}.mxfn-kd .mxfn-k:focus-visible,.mxfn-nbs .mxfn-k:focus-visible,.mxfn-auf button:focus-visible,.mxfn .mxfn-mehr:focus-visible{outline:3px solid var(--c);outline-offset:2px}
.mxfn-nbs{display:flex;flex-wrap:wrap;gap:8px}.mxfn-nbs .mxfn-k,.mxfn-nbs .mxfn-k:hover,.mxfn-nbs .mxfn-k:focus{min-height:40px;margin:0;padding:6px 12px;border-radius:20px!important;border:1.5px dashed var(--c)!important;background:#fff!important;color:#14112b!important;font:inherit;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}
.mxfn-v30{display:flex;align-items:flex-end;gap:2px;height:84px;padding:0 0 1px;border-bottom:1px solid rgba(20,17,43,.18)}.mxfn-v30 i{flex:1 1 0;min-width:0;height:100%;display:flex;align-items:flex-end;background:rgba(20,17,43,.05);border-radius:3px 3px 0 0}.mxfn-v30 u{display:block;width:100%;min-height:0;background:#b9b5c9;border-radius:3px 3px 0 0;text-decoration:none}.mxfn-v30 i.ok u{background:var(--c,#64748b)}.mxfn-leg i.ok{background:var(--c,#64748b)}
.mxfn-zw{display:flex;align-items:center;gap:10px;margin:0 0 12px}.mxfn-zw span{flex:none;font-size:13.5px;font-weight:700;color:#4d4a68}.mxfn .mxfn-zsel{flex:1 1 auto;min-width:0;min-height:44px;padding:8px 10px;border-radius:12px;border:1.5px solid var(--c,#64748b);background:#fff;color:#14112b;font:inherit;font-size:15px}
.mxfn-zd[hidden]{display:none!important}.mxfn-zn{display:flex;flex-wrap:wrap;gap:6px}.mxfn-zn span{padding:5px 10px;border-radius:16px;border:1.5px dashed rgba(20,17,43,.3);font-size:13px;color:#4d4a68}
.mxfn-tipp{margin:10px 0!important;padding:10px 12px;border-radius:12px;background:var(--p,#f1f5f9);font-size:14px;line-height:1.4;color:#14112b!important}
.mxfn-satz{margin:0 0 12px!important;padding:12px 14px;border-radius:14px;background:var(--p,#f1f5f9);border-left:5px solid var(--c,#64748b);font-size:16px;line-height:1.4;font-weight:600;color:#14112b!important}
.mxfn-z.drei.s3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxfn-z.drei.s2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxfn-z.drei.s1{grid-template-columns:minmax(0,1fr)}
.mxfn-z.drei>div{grid-column:auto!important;grid-template-columns:minmax(0,1fr);padding:8px 9px}.mxfn-z.drei i{grid-row:auto;font-size:17px;margin:0 0 2px}.mxfn-z.drei b{font-size:17px}.mxfn-z.drei small{font-size:11.5px}
.mxfn-kur svg{max-width:none!important;height:auto}.mxfn-kur p{margin:0 0 8px}.mxfn-sa.gr i{height:150px;max-width:44px}
.mxfn-bt{display:block;margin:0 0 8px;font-size:12.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#475569}
.mxfn-z{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px}.mxfn-blick .mxfn-z{margin:0}
.mxfn-z>div{display:grid;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;column-gap:8px;align-items:center;padding:9px 10px;border-radius:14px;background:var(--p,#f1f5f9);border:1px solid rgba(20,17,43,.1)}
.mxfn-z i{grid-row:1/3;font-style:normal;font-size:22px;line-height:1}.mxfn-z b{font-size:19px;line-height:1.15;color:#14112b;overflow-wrap:anywhere}.mxfn-z small{font-size:12px;line-height:1.25;color:#5a567a}
@media(max-width:699px){.mxfn-z>div:last-child:nth-child(odd){grid-column:1/-1}}
@media(min-width:700px){.mxfn-z{grid-template-columns:repeat(4,minmax(0,1fr))}.mxfn-z.s3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxfn-z.s2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxfn-z.s1{grid-template-columns:minmax(0,1fr)}.mxfn-z.s4>div:last-child:nth-child(4n+1),.mxfn-z.s3>div:last-child:nth-child(3n+1){grid-column:1/-1}}
@media(min-width:1000px){.mxfn-top{grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:18px;align-items:stretch}.mxfn-intro{display:flex;flex-direction:column;justify-content:center;padding:18px 22px}.mxfn-intro h2{font-size:24px}}
.mxfn-ks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:1fr;gap:10px;align-content:start}
.mxfn-ks .mxfn-k,.mxfn-ks .mxfn-k:hover,.mxfn-ks .mxfn-k:focus{position:relative;display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:3px;min-height:112px;width:100%;margin:0;padding:12px 26px 12px 14px;border-radius:16px!important;border:1.5px solid var(--c)!important;border-top:7px solid var(--c)!important;background:var(--p)!important;color:#14112b!important;text-align:left;font:inherit;cursor:pointer;box-shadow:none!important;-webkit-tap-highlight-color:transparent;text-transform:none;letter-spacing:0}
.mxfn-ks .mxfn-k:focus-visible{outline:3px solid var(--c);outline-offset:2px}
.mxfn-k .i{font-size:26px;line-height:1.1}.mxfn-k b{font-size:15.5px;line-height:1.2;color:#14112b}.mxfn-k small{font-size:12.5px;line-height:1.3;color:#4d4a68;font-weight:400}
.mxfn-k .ch{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:22px;line-height:1;color:var(--c);font-weight:700}
.mxfn-k.br{grid-column:1/-1;min-height:84px}
.mxfn-ks .mxfn-k.on{background:#fff!important;box-shadow:0 0 0 3px var(--c)!important}
.mxfn-ov{position:fixed;inset:0;z-index:99999;display:flex;align-items:flex-end;justify-content:center;background:rgba(10,8,28,.6)}.mxfn-ov[hidden]{display:none!important}
.mxfn-sh{display:flex;flex-direction:column;width:100%;max-width:820px;max-height:calc(100vh - 130px);max-height:calc(100dvh - 130px);border-radius:22px 22px 0 0;background:#fff;border:2px solid var(--c,#64748b);border-bottom:0;overflow:hidden;color:#14112b}
.mxfn-shk{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 10px 10px 16px;background:var(--c,#64748b);color:#fff;flex:none}.mxfn-shk b{font-size:17px;line-height:1.25;color:#fff}
.mxfn-shk .mxfn-x,.mxfn-shk .mxfn-x:hover,.mxfn-shk .mxfn-x:focus{flex:none;width:40px;height:40px;padding:0;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.22)!important;color:#fff!important;font-size:18px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxfn-shb{flex:1 1 auto;overflow:auto;-webkit-overflow-scrolling:touch;padding:14px 14px calc(120px + env(safe-area-inset-bottom));background:#fff}
@media(min-width:700px){.mxfn-ov{align-items:center;padding:20px}.mxfn-sh{border-radius:22px;border-bottom:2px solid var(--c,#64748b);max-height:88vh}.mxfn-shb{padding:18px 20px 20px}}
@media(min-width:1000px){.mxfn-2{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:18px;align-items:start}
.mxfn-ov,.mxfn-ov[hidden]{position:sticky;top:90px;inset:auto;z-index:1;display:block!important;padding:0;background:none}.mxfn-sh{max-width:none;max-height:none;border-radius:20px}.mxfn-shb{max-height:calc(100vh - 190px);min-height:420px}.mxfn-x{display:none!important}.mxfn-shk{padding:11px 16px}}
.mxfn-lade{display:flex;align-items:center;justify-content:center;gap:10px;min-height:160px;color:#5a567a;font-size:14px}.mxfn-lade:before{content:"";width:22px;height:22px;border-radius:50%;border:3px solid var(--p,#e5e7eb);border-top-color:var(--c,#64748b);animation:mxfn-d .8s linear infinite}@keyframes mxfn-d{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.mxfn-lade:before{animation:none}}
.mxfn-shb .mxfn-z>div{background:var(--p)}
.mxfn-leer{margin:0 0 12px;padding:14px;border-radius:14px;background:var(--p,#f1f5f9);border:1px dashed var(--c,#64748b);font-size:14.5px;line-height:1.45;color:#14112b}
.mxfn-s{margin:0 0 14px}.mxfn-s>h4{margin:0 0 8px;padding:0 0 0 10px;border-left:5px solid var(--c,#64748b);font-size:15.5px;line-height:1.3;color:#14112b!important}
.mxfn-h{margin:0 0 8px;font-size:13px;line-height:1.4;color:#5a567a!important}
.mxfn-d{margin:0 0 10px;border:1.5px solid var(--c,#64748b);border-radius:14px;background:#fff;overflow:hidden}.mxfn-d>summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 14px;background:var(--p,#f1f5f9);cursor:pointer;list-style:none}.mxfn-d>summary::-webkit-details-marker{display:none}
.mxfn-d>summary span{display:flex;flex-direction:column;min-width:0}.mxfn-d>summary b{font-size:15px;line-height:1.25;color:#14112b}.mxfn-d>summary small{font-size:12.5px;line-height:1.3;color:#5a567a}
.mxfn-d>summary:after{content:"";flex:none;width:9px;height:9px;border-right:2.5px solid var(--c,#64748b);border-bottom:2.5px solid var(--c,#64748b);transform:rotate(45deg);margin:-4px 4px 0 0;transition:transform .15s}.mxfn-d[open]>summary:after{transform:rotate(225deg);margin-top:4px}
.mxfn-di{padding:12px 14px}.mxfn-di>:last-child{margin-bottom:0}
.mxfn-tabs{display:flex;flex-wrap:wrap;gap:4px;margin:0 0 12px;padding:4px;border-radius:14px;background:var(--p,#f1f5f9)}
.mxfn-tabs button,.mxfn-tabs button:hover,.mxfn-tabs button:focus{flex:1 1 auto!important;width:auto!important;max-width:none!important;min-width:-webkit-max-content!important;min-width:max-content!important;white-space:nowrap;min-height:42px;margin:0;padding:6px 4px;border-radius:11px!important;border:0!important;background:transparent!important;color:#14112b!important;font:inherit;font-weight:700;font-size:14.5px;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}
.mxfn-tabs button.on,.mxfn-tabs button.on:hover,.mxfn-tabs button.on:focus{background:var(--c,#64748b)!important;color:#fff!important}
.mxfn-tp[hidden]{display:none!important}.mxfp-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}.mxfp-k{border:2px solid var(--c);border-radius:14px;overflow:hidden;background:#fff;min-width:0}.mxfp-h{background:var(--c);color:#fff;font-weight:800;font-size:14px;padding:8px 10px}.mxfp-b{padding:9px 10px}.mxfp-s{margin:0 0 8px;font-size:14px;line-height:1.4}.mxfp-s small{color:#5d5878;font-size:12.5px}.mxfp-w{margin:0;font-size:13px;color:#6a6585}.mxfp-n{margin:10px 0 0;font-size:12.5px;color:#5d5878}.mxfp-k .mxfn-b{margin:4px 0}@media(max-width:699px){.mxfp-g{grid-template-columns:1fr}}
.mxfb-erkl{margin:0 0 12px;padding:9px 12px;border-radius:12px;background:#f4f2f8;font-size:13.5px;line-height:1.4;color:#3d3a58!important}.mxfb-erkl b{color:#14112b!important}
.mxfb-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin:0 0 6px}.mxfb-blk{min-width:0;border:2px solid var(--c);border-radius:16px;background:#fff;overflow:hidden}
.mxfb-h{display:flex;flex-wrap:wrap;align-items:baseline;gap:2px 8px;margin:0;padding:9px 14px;background:var(--c);font-size:16px;line-height:1.3;color:#fff!important}.mxfb-h span,.mxfb-h b{color:#fff!important;font-weight:800}.mxfb-h small{font-size:12.5px;font-weight:600;opacity:.92;color:#fff!important}
.mxfb-in{padding:12px 14px 2px}.mxfb-in>.mxfn-s:last-child{margin-bottom:12px}.mxfb-in .mxfn-z{margin-top:0}
@media(min-width:700px){.mxfb-grid:not(.eins){grid-template-columns:repeat(2,minmax(0,1fr))}.mxfb-blk.voll{grid-column:1/-1}.mxfb-in.sp2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 18px;align-items:start}.mxfb-in.sp2>.mxfb-span{grid-column:1/-1}.mxfb-in.cl2{column-count:2;column-gap:18px}.mxfb-in.cl2>.mxfn-s{break-inside:avoid}.mxfb-in.cl2>.mxfb-span{column-span:all}}
.mxfn-fort{margin:0 0 12px}.mxfn-fort b{display:block;margin:0 0 5px;font-size:14.5px;color:#14112b}.mxfn-fort i,.mxfn-zb i,.mxfn-b i{display:block;height:10px;border-radius:6px;background:rgba(20,17,43,.1);overflow:hidden}.mxfn-fort u,.mxfn-zb u,.mxfn-b u{display:block;height:100%;border-radius:6px;background:var(--c,#64748b);text-decoration:none}
.mxfn-ck,.mxfn-l,.mxfn-lv{list-style:none!important;margin:0 0 10px!important;padding:0!important}
.mxfn-ck li{display:flex;gap:9px;align-items:flex-start;margin:0;padding:8px 0;border-top:1px solid rgba(20,17,43,.08);font-size:14.5px;line-height:1.35;color:#14112b}.mxfn-ck li:first-child{border-top:0}.mxfn-ck li i{font-style:normal;flex:none}.mxfn-ck li.ok span{color:#5a567a}
.mxfn-l li{margin:0;padding:7px 0;border-top:1px solid rgba(20,17,43,.08);font-size:14.5px;line-height:1.4;color:#14112b;overflow-wrap:anywhere}.mxfn-l li:first-child{border-top:0}.mxfn-l small{color:#5a567a;font-size:12.5px}
.mxfn-glas .mxfn-l li{padding:9px 12px;margin:0 0 6px;border:0;border-radius:12px;background:var(--p,#f1f5f9)}.mxfn-glas .mxfn-l small{display:block}
.mxfn-st{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxfn-st span{display:flex;flex-direction:column;align-items:center;gap:2px;padding:8px 4px;border-radius:12px;background:var(--p,#f1f5f9)}.mxfn-st small{font-size:12px;color:#5a567a}.mxfn-st b{font-size:24px;line-height:1.1}
.mxfn-7{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;margin:0 0 14px}
.mxfn-kal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px;max-width:420px;margin:0 0 8px}
.mxfn-kal small{text-align:center;font-size:12px;color:#5a567a}
.mxfn-kal span{display:flex;align-items:center;justify-content:center;height:32px;border-radius:9px;font-size:13px;font-weight:700;color:#5a567a;background:#f0eff3}
.mxfn-kal span.l{background:none}
.mxfn-kal span.s1,.mxfn-leg i.k1{background:color-mix(in srgb,var(--c,#64748b) 30%,#fff);color:#14112b}
.mxfn-kal span.s2,.mxfn-leg i.k2{background:color-mix(in srgb,var(--c,#64748b) 62%,#fff);color:#14112b}
.mxfn-kal span.s3,.mxfn-leg i.k3{background:var(--c,#64748b);color:#fff}
.mxfn-kal span.h{outline:2px solid #14112b;outline-offset:1px}
.mxfn-kal span{position:relative}.mxfn-kal span.pf em{position:absolute;right:-3px;top:-6px;font-style:normal;font-size:13px;line-height:1;color:#e2a90f;text-shadow:0 0 2px #fff,0 0 2px #fff}.mxfn-7 span{display:flex;flex-direction:column;align-items:center;gap:4px}.mxfn-7 i{display:flex;align-items:center;justify-content:center;width:100%;max-width:40px;aspect-ratio:1;border-radius:50%;border:2px solid rgba(20,17,43,.18);font-style:normal;font-weight:800;color:#fff}.mxfn-7 .an i{background:var(--c,#64748b);border-color:var(--c,#64748b)}.mxfn-7 small{font-size:12px;color:#5a567a}.mxfn-7 .h small{font-weight:800;color:#14112b}
.mxfn-bs{display:grid;gap:7px}.mxfn-b{display:grid;grid-template-columns:minmax(0,34%) minmax(0,1fr) auto;gap:8px;align-items:center;font-size:14px}.mxfn-b span{overflow-wrap:anywhere;color:#14112b}.mxfn-b b{min-width:26px;text-align:right;color:#14112b}
.mxfn-zb{margin:0 0 10px}.mxfn-zb span{display:flex;justify-content:space-between;gap:8px;align-items:baseline;margin:0 0 4px}.mxfn-zb b{font-size:14.5px;color:#14112b}.mxfn-zb small{font-size:12.5px;color:#5a567a;text-align:right}.mxfn-zb.ue u{background:#b3261e}
.mxfn-t{width:100%;border-collapse:collapse;font-size:13.5px}.mxfn-t th,.mxfn-t td{padding:7px 4px;text-align:right;border-bottom:1px solid rgba(20,17,43,.1);color:#14112b;background:none}.mxfn-t th:first-child,.mxfn-t td:first-child{text-align:left}.mxfn-t th{font-size:12.5px;color:#5a567a;font-weight:700}
.mxfn-ab{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:8px}.mxfn-ab>div{text-align:center;padding:10px 6px;border-radius:14px;border:1px solid rgba(20,17,43,.14);background:#fff;font-size:12px;line-height:1.3}.mxfn-ab em{display:block;font-style:normal;font-size:26px;line-height:1.1;margin:0 0 4px}.mxfn-ab b{display:block;font-size:13px;color:#14112b;margin:0 0 2px}.mxfn-ab small{display:block;color:#5a567a}
.mxfn-ab .an{border-color:var(--c,#64748b);background:var(--p,#f1f5f9)}.mxfn-ab .aus em{filter:grayscale(1);opacity:.55}
.mxfn-lv li{display:flex;justify-content:space-between;gap:10px;margin:0;padding:7px 9px;border-radius:9px;font-size:14px;color:#14112b}.mxfn-lv li.am{background:var(--p,#f1f5f9);font-weight:700;box-shadow:inset 0 0 0 1.5px var(--c,#64748b)}.mxfn-lv li.ok{color:#5a567a}
.mxfn-wo{display:flex;flex-wrap:wrap;gap:5px}.mxfn-wo span{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;padding:0 4px;border-radius:14px;font-size:11.5px;border:1px solid rgba(20,17,43,.25);color:#5a567a}.mxfn-wo .d{background:var(--c,#64748b);border-color:var(--c,#64748b);color:#fff}.mxfn-wo .c{background:var(--p,#f1f5f9);border:2.5px solid var(--c,#64748b);color:#14112b;font-weight:800}.mxfn-wo .m{border-style:double;border-width:3px}
.mxfn-tep{display:grid;grid-auto-flow:column;grid-template-rows:repeat(7,1fr);gap:3px;max-width:420px}.mxfn-tep i{display:block;aspect-ratio:1;border-radius:4px;background:rgba(20,17,43,.08)}.mxfn-tep i.z{background:none}
.mxfn-leg{display:flex;align-items:center;gap:5px;margin:8px 0 0;font-size:12px;color:#5a567a!important}.mxfn-leg i{display:inline-block;width:14px;height:14px;border-radius:4px}.mxfn-leg.l{flex-wrap:wrap;gap:6px 14px}.mxfn-leg.l span{display:inline-flex;align-items:center;gap:5px}
.mxfn-28{display:grid;grid-template-columns:repeat(14,minmax(0,1fr));gap:4px}.mxfn-28 i,.mxfn-leg i.k,.mxfn-leg i.e,.mxfn-leg i.n{background:#fff;border:1.5px solid rgba(20,17,43,.18)}.mxfn-28 i{display:block;aspect-ratio:1;border-radius:6px}
.mxfn-28 i.k,.mxfn-leg i.k{background:#e2b93b;border-color:#b98f12}.mxfn-28 i.e,.mxfn-leg i.e{background:var(--c,#2f47a8);border-color:var(--c,#2f47a8)}.mxfn-28 i.n,.mxfn-leg i.n{background:rgba(20,17,43,.12);border-color:rgba(20,17,43,.12)}
.mxfn-sa{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:6px;align-items:end}.mxfn-sa>div{display:flex;flex-direction:column;align-items:center;gap:4px}.mxfn-sa i{display:flex;flex-direction:column-reverse;justify-content:flex-start;width:100%;max-width:34px;height:110px;border-radius:6px;background:rgba(20,17,43,.06);overflow:hidden}.mxfn-sa u{display:block;width:100%;text-decoration:none}.mxfn-sa small{font-size:11px;color:#5a567a}
.mxfn-zy{margin:0 0 8px;padding:10px 12px;border-radius:12px;background:var(--p,#f1f5f9);font-size:14.5px;color:#14112b!important}
.mxfn-vg{display:flex;gap:10px;align-items:center;margin:0 0 14px;padding:10px 12px;border-radius:14px;background:#f1f5f9;border:1px solid rgba(20,17,43,.1);color:#14112b!important;font-size:14.5px;line-height:1.3}.mxfn-vg i{flex:none;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;font-style:normal;font-size:15px;color:#fff;background:#64748b}.mxfn-vg b{color:#14112b}.mxfn-vg small{display:block;font-size:12.5px;color:#5a567a}
.mxfn-vg.gut{background:#eaf5ee;border-color:#a8d5b7}.mxfn-vg.gut i{background:#2f8f5b}.mxfn-vg.acht{background:#fbf1e2;border-color:#ecd0a0}.mxfn-vg.acht i{background:#c0852a}
.mxfn em.up,.mxfn em.dn,.mxfn em.eq{font-style:normal;font-size:.7em;vertical-align:middle}.mxfn em.up{color:#2f8f5b}.mxfn em.dn{color:#c0852a}.mxfn em.eq{color:#8a879c}
.mxfn-brs{display:grid;gap:7px}.mxfn-brs .mxfn-br,.mxfn-brs .mxfn-br:hover,.mxfn-brs .mxfn-br:focus{display:grid;grid-template-columns:minmax(0,42%) minmax(0,1fr) 26px 14px;gap:8px;align-items:center;width:100%;min-height:44px;margin:0;padding:6px 10px;border-radius:12px!important;border:1px solid rgba(20,17,43,.12)!important;background:#fff!important;color:#14112b!important;font:inherit;font-size:14.5px;text-align:left;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}
.mxfn-br span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600;color:#14112b}.mxfn-br i{display:block;height:12px;border-radius:6px;background:rgba(20,17,43,.08);overflow:hidden}.mxfn-br u{display:block;height:100%;border-radius:6px;background:var(--c);text-decoration:none}.mxfn-br b{text-align:right;color:#14112b}
.mxfn-g2{display:grid;grid-template-columns:minmax(0,1fr);gap:0 14px}@media(min-width:700px){.mxfn-g2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxfn .mxfn-g2 .mxfn-z.s4,.mxfn .mxfn-g2 .mxfn-z.s3{grid-template-columns:repeat(2,minmax(0,1fr))}.mxfn .mxfn-g2 .mxfn-z.s3>div:last-child{grid-column:1/-1}}
.mxfn-gs{list-style:none!important;margin:0!important;padding:0!important}.mxfn-gs li{margin:0 0 6px;padding:9px 12px;border-radius:12px;font-size:14.5px;line-height:1.3;color:#14112b}.mxfn-gs li b{display:block;color:#14112b}.mxfn-gs li small{font-size:12.5px;color:#5a567a}.mxfn-gs.gut li{background:#eaf5ee;border-left:5px solid #2f8f5b}.mxfn-gs.acht li{background:#fbf1e2;border-left:5px solid #c0852a}
.mxfn-b.k b{display:flex;flex-direction:column;align-items:flex-end;line-height:1.15}.mxfn-b.k b small{font-size:11.5px;font-weight:400;color:#5a567a}.mxfn-b b{white-space:nowrap}
.mxfn-b.z2{grid-template-columns:minmax(0,1fr) auto;gap:5px 10px;padding:2px 0}.mxfn-b.z2 span{font-weight:600;line-height:1.3}.mxfn-b.z2 b{font-size:13.5px}.mxfn-b.z2 i{grid-column:1/-1}.mxfn-bs:has(.z2){gap:12px}
.mxfn-w4{display:grid;grid-template-columns:minmax(0,1fr);gap:0 22px}
@media(max-width:699px){.mxfn-w4 .wz h4,.mxfn-w4 .wg~.wo h4+.mxfn-h:has(+.mxfn-bs){display:none}}
@media(min-width:700px){.mxfn-w4{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-areas:"k z" "g o"}.mxfn-w4 .wk{grid-area:k}.mxfn-w4 .wz{grid-area:z}.mxfn-w4 .wg{grid-area:g}.mxfn-w4 .wo{grid-area:o}.mxfn-w4 .wo.allein{grid-column:1/-1}.mxfn-w4 .wk .mxfn-kal{max-width:none}.mxfn-w4 .wz .mxfn-z.drei{grid-template-columns:minmax(0,1fr);gap:10px;margin:0}.mxfn-w4 .wz .mxfn-z.drei>div{grid-template-columns:auto minmax(0,1fr);column-gap:12px;padding:12px 14px}.mxfn-w4 .wz .mxfn-z.drei i{grid-row:1/3;font-size:26px;margin:0}.mxfn-w4 .wz .mxfn-z.drei b{font-size:21px}.mxfn-w4 .wz .mxfn-z.drei small{font-size:13px}}
.mxfn-sa.e{grid-template-columns:repeat(8,minmax(0,1fr))}.mxfn-sa.e>div>b{font-size:12.5px;color:#14112b;line-height:1}.mxfn-sa.e i{height:84px}.mxfn-sa.e u{background:var(--c,#64748b);border-radius:6px 6px 0 0}.mxfn-sa.z7{grid-template-columns:repeat(7,minmax(0,1fr))}.mxfn-sa.z7 i{height:54px}.mxfn-sa.z7 u{background:rgba(20,17,43,.28)}.mxfn-sa.z7 .ok u{background:var(--c,#64748b)}
.mxfn-gold .mxfn-sa.e u{background:#e2b93b}
.mxfn-zk{margin:0 0 14px;padding:12px;border-radius:16px;border:1.5px solid var(--c,#64748b);background:#fff}.mxfn-zk>h4{margin:0 0 8px;font-size:16px;line-height:1.3;color:#14112b!important}.mxfn-zk .mxfn-z{margin-bottom:10px}
.mxfn-kd .tx b.lw{font-size:clamp(10.5px,3vw,12.5px);overflow-wrap:normal;word-break:normal;white-space:nowrap;letter-spacing:-.01em}@media(min-width:700px){.mxfn-kd .tx b.lw{font-size:13.5px}}@media(max-width:345px){.mxfn-kd .tx b.lw{font-size:9.5px;white-space:normal;overflow-wrap:anywhere}}.mxfn-sa.z7.an u{background:var(--c,#64748b)}.mxfn-pt tr.g th{padding-top:12px;text-align:left;font-size:13.5px;color:#14112b;border-bottom:2px solid var(--c,#64748b)}.mxfn-pt td:first-child{overflow-wrap:anywhere}.mxfn-pt td{white-space:nowrap}.mxfn-pt td:first-child{white-space:normal}.mxfn-pt tr.nu td{color:#8a879c}.mxfn-pt tr.nu td b{color:#8a879c;font-weight:400}
.mxfn-ez{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}@media(min-width:700px){.mxfn-ez{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxfn-ez>div{display:flex;align-items:flex-start;gap:10px;padding:9px 11px;border-radius:12px;background:var(--p,#f1f5f9)}.mxfn-ez em{flex:none;font-style:normal;font-size:20px;line-height:1.2}.mxfn-ez span{display:flex;flex-direction:column;min-width:0}.mxfn-ez b{font-size:14px;line-height:1.25;color:#14112b}.mxfn-ez small{font-size:12.5px;line-height:1.35;color:#5a567a}.mxfn-zb>span>b{min-width:0;overflow-wrap:anywhere}.mxfn-zb>span>small{flex:none;white-space:nowrap}
.mxfn-nx{margin:4px 0 0!important;font-size:13px;line-height:1.35;color:#5a567a!important}.mxfn-nx b{color:#14112b}.mxfn-zb b small{font-weight:400;font-size:12px;color:#5a567a}
.mxfn-tk{display:flex;align-items:flex-end;gap:2px;height:96px;padding:0 0 2px;border-bottom:1px solid rgba(20,17,43,.18)}.mxfn-tk>i{flex:1 1 0;min-width:0;height:100%;display:flex;flex-direction:column-reverse;justify-content:flex-start;gap:2px;font-style:normal}.mxfn-tk u{display:block;width:100%;height:22%;border-radius:3px;background:var(--c,#2f47a8);text-decoration:none}.mxfn-tk u.m,.mxfn-leg i.m{background:#c9772a;border-color:#c9772a}.mxfn-tk u.k{background:#e2b93b}.mxfn-tk u.y,.mxfn-leg i.y{background:#0e8aa8;border-color:#0e8aa8}.mxfn-tk i.n u{height:5px;background:rgba(20,17,43,.22)}
.mxfn-tkl{display:flex;justify-content:space-between;margin:3px 0 0!important;font-size:11.5px;color:#5a567a!important}.mxfn-st.kl b{font-size:17px}.mxfn-zk>.mxfn-gh2{margin-top:10px!important}.mxfn-zk>:last-child{margin-bottom:0!important}.mxfn-zk .mxfn-bs{margin:0 0 4px}
.mxfn-alt{color:#14112b}.mxfn-alt .mxk-card,.mxfn-alt .mxa-ber-sec,.mxfn-alt .mxbo-card,.mxfn-alt .mxst-card{background:#fff!important;color:#14112b!important;border:1px solid rgba(20,17,43,.14)!important;border-radius:14px!important;box-shadow:none!important;margin:0 0 10px!important}
.mxfn-alt h3,.mxfn-alt h4,.mxfn-alt p,.mxfn-alt li,.mxfn-alt td,.mxfn-alt th,.mxfn-alt span,.mxfn-alt b,.mxfn-alt small,.mxfn-alt .mxk-small{color:#14112b}.mxfn-alt h3{font-size:16px;margin-top:0}.mxfn-alt .mxk-small,.mxfn-alt small{color:#5a567a!important}
.mxfn-alt .mxkf-zu{display:none}
CSS
		. '</style>';
}
function mxfn_js() {
	return '<script>' . <<<'JS'
(function(){var w=document.getElementById("mxfn");if(!w||w.getAttribute("data-i"))return;w.setAttribute("data-i","1");
var ov=w.querySelector(".mxfn-ov"),sh=w.querySelector(".mxfn-sh"),bd=w.querySelector(".mxfn-shb"),tt=document.getElementById("mxfn-tt"),U=w.getAttribute("data-u"),N=w.getAttribute("data-n"),BO=w.getAttribute("data-bo"),BZ=w.getAttribute("data-bz")||"",cache={},akt="",von=null;
var mq=window.matchMedia?window.matchMedia("(min-width:1000px)"):null;function breit(){return !!(mq&&mq.matches)}
// Skripte aus nachgeladenen Karten laufen lassen
function laufen(el){[].slice.call(el.querySelectorAll("script")).forEach(function(s){var n=document.createElement("script");n.text=s.textContent;s.parentNode.replaceChild(n,s)})}
function zeig(k,html){if(akt!==k)return;bd.innerHTML=html;bd.scrollTop=0;laufen(bd)}
function fehler(k){zeig(k,'<p class="mxfn-leer">Das hat gerade nicht geklappt. Bitte tippe die Kachel noch einmal an.</p>')}
function lade(k){if(cache[k]){zeig(k,cache[k]);return}bd.innerHTML='<div class="mxfn-lade">Lädt …</div>';var f=new FormData();f.append("mxfn_k",k);f.append("n",N);
fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data&&j.data.html){cache[k]=j.data.html;zeig(k,j.data.html)}else fehler(k)}).catch(function(){fehler(k)})}
function auf(k,ohne){var b=w.querySelector('.mxfn-k[data-k="'+k+'"]');if(!b)return;akt=k;var c=b.style.getPropertyValue("--c"),p=b.style.getPropertyValue("--p");sh.style.setProperty("--c",c);sh.style.setProperty("--p",p);tt.textContent=b.getAttribute("data-t");
w.querySelectorAll(".mxfn-k").forEach(function(x){x.classList.toggle("on",x===b)});ov.hidden=false;
if(breit()){sh.setAttribute("aria-modal","false")}else{sh.setAttribute("aria-modal","true");document.documentElement.style.overflow="hidden";if(!ohne){von=b;w.querySelector(".mxfn-x").focus()}}lade(k)}
function zu(){if(breit())return;ov.hidden=true;document.documentElement.style.overflow="";w.querySelectorAll(".mxfn-k.on").forEach(function(x){x.classList.remove("on")});akt="";if(von){von.focus();von=null}}
w.addEventListener("click",function(e){var t=e.target;
var k=t.closest(".mxfn-k");if(k&&w.contains(k)){auf(k.getAttribute("data-k"));return}
if(t.closest(".mxfn-x")||t===ov){zu();return}
var gh=t.closest("[data-geh]");if(gh&&w.contains(gh)){auf(gh.getAttribute("data-geh"));return}
var tb=t.closest(".mxfn-tabs button");if(tb){var p=tb.getAttribute("data-t");tb.parentNode.querySelectorAll("button").forEach(function(x){var on=x===tb;x.classList.toggle("on",on);x.setAttribute("aria-pressed",on?"true":"false")});bd.querySelectorAll(".mxfn-tp").forEach(function(x){x.hidden=x.getAttribute("data-t")!==p});bd.scrollTop=0;return}
});
w.addEventListener("change",function(e){var t=e.target;if(!t||!t.classList||!t.classList.contains("mxfn-zsel"))return;bd.querySelectorAll(".mxfn-zd").forEach(function(x){x.hidden=x.getAttribute("data-z")!==t.value})});document.addEventListener("keydown",function(e){if("Escape"===e.key&&!ov.hidden)zu()});
var start=w.getAttribute("data-auf");
if(start){auf(start,true)}else if(breit()){var b=w.querySelector(".mxfn-k");if(b)auf(b.getAttribute("data-k"),true)}
if(mq){var um=function(){if(breit()){document.documentElement.style.overflow="";if(!akt){var b=w.querySelector(".mxfn-k");if(b)auf(b.getAttribute("data-k"),true)}}else if(akt&&!start){ov.hidden=true;w.querySelectorAll(".mxfn-k.on").forEach(function(x){x.classList.remove("on")});akt=""}};if(mq.addEventListener)mq.addEventListener("change",um);else if(mq.addListener)mq.addListener(um)}
})();
JS
		. '</script>';
}

// ---------------------------------------------------------------------------
// Seit 1.517.0: Mein Fortschritt wohnt in den Bereichen.
// Die eigene Seite und ihre Kachel in der Übersicht entfallen. Jeder Bereich zeigt eine Zeile „Mein Fortschritt“ (mxfn-ek) mit seiner wichtigsten Zahl,
// die dieselbe Karte wie bisher öffnet (Überblick, Zusammenhänge, Alles im Detail): überall als Karte über der Seite, am Handy von unten.
//  - Bereiche, die ihr Skript selbst zeichnen (Logbuch mit Ernährung, Selbsterkenntnis, Matrix & Realität, Nachtlabor), holen die Zeile mit window.mxfnEk( Schlüssel, Farbe ).
//  - Alle anderen (Relax, Ruhepol, 52 Wochen, Academy, Startseite, Konto & Settings) setzen sie mit mxfn_ek() oder einem eigenen Element mit data-mxfn="Schlüssel".
// Ohne eigenen Bereich: Meine Woche, Wochenchallenge, Meine Zähler und Level & Abzeichen stehen auf der Startseite (modules/47-app.php), Level zusätzlich in Konto & Settings.
// Alte Links auf ?ansicht=bereich landen im passenden Bereich und öffnen dort die Karte (mxfn_ziel).
// ---------------------------------------------------------------------------
// Wohin eine Karte gehört: Adresse des Bereichs, die Karte geht dort von selbst auf (?mxfn=Schlüssel)
function mxfn_ziel( $k ) {
	$start = function_exists( 'mxa_start_url' ) ? mxa_start_url() : mxco_url();
	$m = array( 'logbuch' => array( 'ansicht' => 'privat' ), 'essen' => array( 'ansicht' => 'privat' ), 'selbst' => array( 'ansicht' => 'selbsterkenntnis' ), 'matrix' => array( 'ansicht' => 'matrix' ), 'nacht' => array( 'ansicht' => 'nachtlabor' ),
		'relax' => array( 'ansicht' => 'zaehler' ), 'ruhepol' => array( 'ansicht' => 'zaehler', 'z' => 'stress' ), 'woche' => array( 'ansicht' => 'woche' ), 'academy' => array( 'ansicht' => 'academy' ) );
	$u = isset( $m[ $k ] ) ? mxco_url( $m[ $k ] ) : $start;
	return '' !== (string) $k ? add_query_arg( 'mxfn', $k, $u ) : $u;
}
add_action( 'template_redirect', function () {
	if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) || ! is_user_logged_in() || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || 'bereich' !== ( $_GET['ansicht'] ?? '' ) ) { return; }
	$k = mxfn_alias( sanitize_key( wp_unslash( (string) ( $_GET['k'] ?? '' ) ) ) ); if ( 'analyse' === $k ) { return; } // Meine Analyse leitet modules/47-app.php ins Mentor Portal
	try { $ks = mxfn_kacheln( get_current_user_id() ); } catch ( \Throwable $e ) { $ks = array(); }
	wp_safe_redirect( mxfn_ziel( isset( $ks[ $k ] ) ? $k : '' ) ); exit;
}, 5 );
// Die Kachel „Mein Fortschritt“ steht nicht mehr in Reitern, Leisten und auf der Startseite
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['bereich'] ); return $t; }, 9999 );

// Was außen auf der Zeile steht: array( Wert, Beschriftung, Richtung )
function mxfn_ek_zeile( $uid, $k ) {
	$ks = mxfn_kacheln( $uid ); if ( ! isset( $ks[ $k ] ) ) { return array( '', '', '' ); } $x = $ks[ $k ];
	if ( 'tag' === $k ) { $b = mxfn_blick( $uid ); return array( '🔥 ' . (int) $b['serie'], 1 === (int) $b['serie'] ? 'Tag in Folge' : 'Tage in Folge', '' ); }
	if ( 'b' !== $x[4] ) { return array( '', (string) $x[2], '' ); }
	try { $kn = mxfn_kenn( $uid, array( $k ) ); } catch ( \Throwable $e ) { $kn = array(); }
	$z = $kn[ $k ] ?? null; if ( ! $z || empty( $z[3] ) ) { return array( '', (string) $x[2], '' ); }
	return array( (string) $z[0], (string) $z[1], (string) $z[2] );
}
// Einmal je Seite: Gestaltung, Daten und Skript für Zeile und Karte
function mxfn_boot( $uid ) {
	static $da = false; $uid = (int) $uid; if ( $da || ! $uid || ! function_exists( 'mxco_url' ) ) { return ''; }
	try { $ks = mxfn_kacheln( $uid ); } catch ( \Throwable $e ) { return ''; }
	$da = true; $d = array(); foreach ( $ks as $k => $x ) { $d[ $k ] = array( 't' => 'b' === $x[4] ? $x[0] . ' Fortschritt: ' . $x[1] : $x[0] . ' ' . $x[1], 'c' => $x[3], 'l' => $x[2] ); } // Titel der Karte
	return mxfn_ek_css() . '<script>window.mxfnBoot=' . wp_json_encode( array( 'd' => $d, 'u' => mxco_url(), 'n' => wp_create_nonce( 'mxfn' ) ) ) . ';</script>' . mxfn_ek_js();
}
// Zahlen für Zeilen, die ein Bereich selbst zeichnet
function mxfn_ek_mehr( $uid, $keys ) {
	$o = array(); foreach ( (array) $keys as $k ) { $z = mxfn_ek_zeile( $uid, $k ); if ( '' !== $z[0] || '' !== $z[1] ) { $o[ $k ] = array( 'z' => $z[0], 's' => $z[1], 'r' => $z[2] ); } }
	return $o ? '<script>window.mxfnMehr&&window.mxfnMehr(' . wp_json_encode( $o ) . ');</script>' : '';
}
// Die Zeile als fertiges HTML. $kl: zusätzliche Klasse (dk = auf dunklem Grund), $titel: anderer Titel als „Mein Fortschritt“
function mxfn_ek( $uid, $k, $farbe = '', $kl = '', $titel = '' ) {
	$uid = (int) $uid; if ( ! $uid ) { return ''; }
	try {
		$ks = mxfn_kacheln( $uid ); if ( ! isset( $ks[ $k ] ) ) { return ''; } $x = $ks[ $k ]; $z = mxfn_ek_zeile( $uid, $k ); $c = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $farbe ) ? $farbe : $x[3];
		return mxfn_boot( $uid ) . '<button type="button" class="mxfn-ek' . ( '' !== $kl ? ' ' . esc_attr( $kl ) : '' ) . '" data-mxfn="' . esc_attr( $k ) . '" data-c="' . esc_attr( $c ) . '" style="--c:' . esc_attr( $c ) . ';--p:' . esc_attr( mxfn_hell( $c ) ) . '" aria-haspopup="dialog">'
			. '<i aria-hidden="true">📈</i><span class="tx"><b>' . esc_html( '' !== $titel ? $titel : 'Mein Fortschritt' ) . '</b><small>' . esc_html( $z[1] ) . '</small></span>'
			. ( '' !== $z[0] ? '<span class="kz">' . esc_html( $z[0] ) . ( 'up' === $z[2] ? '<em>▲</em>' : ( 'dn' === $z[2] ? '<em>▼</em>' : '' ) ) . '</span>' : '' ) . '<span class="ch" aria-hidden="true">›</span></button>';
	} catch ( \Throwable $e ) { return ''; }
}
// Bereiche, die ihr Skript selbst zeichnen, bekommen Daten und Skript vor ihren Inhalt gesetzt (auch wenn die Ansicht nachgeladen wird)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( ! is_string( $x ) || '' === $x || ! $uid ) { return $x; }
	$m = array( 'privat' => array( 'logbuch', 'essen' ), 'selbsterkenntnis' => array( 'selbst' ), 'matrix' => array( 'matrix' ), 'beobachter' => array( 'selbst', 'matrix' ), 'nachtlabor' => array( 'nacht' ) );
	if ( ! isset( $m[ $ans ] ) ) { return $x; }
	try { return mxfn_boot( $uid ) . mxfn_ek_mehr( $uid, $m[ $ans ] ) . $x; } catch ( \Throwable $e ) { return $x; }
}, 9999, 3 );

function mxfn_ek_css() {
	return '<style>' . <<<'CSS'
.mxfn-ek,.mxfn-ek:hover,.mxfn-ek:focus{all:unset;box-sizing:border-box!important;display:flex!important;align-items:center;gap:10px;width:100%!important;max-width:none!important;min-height:56px;margin:10px 0 0;padding:8px 12px!important;border-radius:14px!important;border:2px solid var(--c,#64748b)!important;background:var(--p,#f1f5f9)!important;color:#14112b!important;font-family:inherit;text-align:left;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer;-webkit-tap-highlight-color:transparent}
.mxfn-ek:focus-visible{outline:3px solid var(--c,#64748b);outline-offset:2px}
.mxfn-ek>i{flex:none;font-style:normal;font-size:24px;line-height:1}
.mxfn-ek .tx{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:1px}
.mxfn-ek .tx b{font-size:15px;line-height:1.2;font-weight:800;color:#14112b}
.mxfn-ek .tx small{font-size:12.5px;line-height:1.25;color:#4d4a68;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxfn-ek .kz{flex:none;font-size:18px;line-height:1.1;font-weight:800;color:#14112b;white-space:nowrap}.mxfn-ek .kz em{font-style:normal;font-size:11px;margin-left:4px;color:var(--c,#64748b)}
.mxfn-ek .ch{flex:none;font-size:22px;line-height:1;font-weight:700;color:var(--c,#64748b)}
.mxfn-ek.dk,.mxfn-ek.dk:hover,.mxfn-ek.dk:focus{background:rgba(255,255,255,.1)!important;border:1px solid rgba(255,255,255,.4)!important;color:#fff!important}.mxfn-ek.dk .tx b,.mxfn-ek.dk .kz,.mxfn-ek.dk .ch,.mxfn-ek.dk .kz em{color:#fff}.mxfn-ek.dk .tx small{color:#e3defa}
.mxfn-ek.rd{margin:10px 10px 0;width:calc(100% - 20px)!important}
.mxfn-ek.mxrx-fo,.mxfn-ek.mxac-fo{margin:12px 0}.mxfn-ek.mxco-fo{margin:0 0 12px}
.mxfg{position:fixed;inset:0;z-index:2147483100;display:flex;align-items:flex-end;justify-content:center;background:rgba(10,8,28,.6)}.mxfg[hidden]{display:none!important}
.mxfg-sh{display:flex;flex-direction:column;box-sizing:border-box;width:100%;max-width:900px;max-height:calc(100vh - 130px);max-height:calc(100dvh - 130px);border-radius:22px 22px 0 0;background:#fff;border:2px solid var(--c,#64748b);border-bottom:0;overflow:hidden;color:#14112b;text-align:left}
.mxfg-k{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 10px 10px 16px;background:var(--c,#64748b);color:#fff;flex:none}.mxfg-k b{font-size:17px;line-height:1.25;color:#fff}
.mxfg-k .mxfg-x,.mxfg-k .mxfg-x:hover,.mxfg-k .mxfg-x:focus{flex:none;width:40px;height:40px;min-height:0;margin:0;padding:0;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.22)!important;color:#fff!important;font-size:18px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxfg .mxfg-b{flex:1 1 auto;overflow:auto;-webkit-overflow-scrolling:touch;margin:0!important;max-height:none!important;min-height:0!important;padding:14px 14px calc(120px + env(safe-area-inset-bottom));background:#fff}
.mxfg-l{display:flex;align-items:center;justify-content:center;min-height:160px;margin:0;color:#5a567a;font-size:14px}
@media(min-width:700px){.mxfg{align-items:center;padding:20px}.mxfg-sh{border-radius:22px;border-bottom:2px solid var(--c,#64748b);max-height:88vh}.mxfg .mxfg-b{padding:18px 20px 20px}}
CSS
		. '</style>';
}
function mxfn_ek_js() {
	return '<script>' . <<<'JS'
(function(){var B=window.mxfnBoot||{};
if(window.mxfnAuf){if(window.mxfnMehr&&B.d)window.mxfnMehr(B.d);return}
var D=B.d||{},U=B.u,N=B.n,ov=null,sh,bd,tt,zr,cache={},akt="",vor="",css=0,von=null;
function hell(h,t){h=String(h||"").replace("#","");if(h.length!==6)return"#f6f5fa";var o="#";for(var i=0;i<6;i+=2){var v=parseInt(h.substr(i,2),16);o+=("0"+Math.round(v+(255-v)*(t||.9)).toString(16)).slice(-2)}return o}
function laufen(el){[].slice.call(el.querySelectorAll("script")).forEach(function(s){var n=document.createElement("script");n.text=s.textContent;s.parentNode.replaceChild(n,s)})}
function zeig(k,html){if(akt!==k)return;bd.innerHTML=html;bd.scrollTop=0;laufen(bd)}
function fehler(k){zeig(k,'<p class="mxfg-l">Das hat gerade nicht geklappt. Bitte tippe noch einmal.</p>')}
function lade(k){if(cache[k]){zeig(k,cache[k]);return}bd.innerHTML='<p class="mxfg-l">Lädt …</p>';var f=new FormData();f.append("mxfn_k",k);f.append("n",N);if(!css)f.append("c","1");
fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data&&j.data.html){if(j.data.css&&!css){css=1;document.head.insertAdjacentHTML("beforeend",j.data.css)}cache[k]=j.data.html;zeig(k,j.data.html)}else fehler(k)}).catch(function(){fehler(k)})}
function zu(){if(!ov||ov.hidden)return;ov.hidden=true;document.documentElement.style.overflow="";akt="";vor="";if(zr)zr.hidden=true;if(von&&von.focus){try{von.focus()}catch(e){}}von=null}
function bau(){if(ov)return;ov=document.createElement("div");ov.className="mxfg";ov.hidden=true;
ov.innerHTML='<div class="mxfg-sh mxfn-sh" role="dialog" aria-modal="true" aria-labelledby="mxfg-tt"><div class="mxfg-k"><button type="button" class="mxfg-zr" hidden>&#8249; Zurück</button><b id="mxfg-tt"></b><button type="button" class="mxfg-x" aria-label="Schließen">&#10005;</button></div><div class="mxfn mxfn-shb mxfg-b"></div></div>';
document.body.appendChild(ov);sh=ov.querySelector(".mxfg-sh");bd=ov.querySelector(".mxfg-b");tt=ov.querySelector("#mxfg-tt");zr=ov.querySelector(".mxfg-zr");
ov.addEventListener("click",function(e){var t=e.target;if(t===ov||t.closest(".mxfg-x")){zu();return}
if(t.closest(".mxfg-zr")){var v=vor;if(v)auf(v);return}
var gh=t.closest("[data-geh]");if(gh&&D[gh.getAttribute("data-geh")]){auf(gh.getAttribute("data-geh"),null,null,akt);return}
var k2=t.closest(".mxfn-k[data-k]");if(k2&&D[k2.getAttribute("data-k")]){auf(k2.getAttribute("data-k"),null,null,akt);return}
var tb=t.closest(".mxfn-tabs button");if(tb){var p=tb.getAttribute("data-t");tb.parentNode.querySelectorAll("button").forEach(function(x){var on=x===tb;x.classList.toggle("on",on);x.setAttribute("aria-pressed",on?"true":"false")});bd.querySelectorAll(".mxfn-tp").forEach(function(x){x.hidden=x.getAttribute("data-t")!==p});bd.scrollTop=0}});
ov.addEventListener("change",function(e){var t=e.target;if(!t||!t.classList||!t.classList.contains("mxfn-zsel"))return;bd.querySelectorAll(".mxfn-zd").forEach(function(x){x.hidden=x.getAttribute("data-z")!==t.value})})}
function auf(k,el,farbe,zur){var d=D[k];if(!d)return;bau();if(ov.parentNode!==document.body||ov!==document.body.lastChild)document.body.appendChild(ov);akt=k;var c=farbe||(el&&el.getAttribute&&el.getAttribute("data-c"))||d.c;
sh.style.setProperty("--c",c);sh.style.setProperty("--p",hell(c));bd.style.setProperty("--c",c);bd.style.setProperty("--p",hell(c));tt.textContent=d.t;vor=(zur&&zur!==k&&D[zur])?zur:"";zr.hidden=!vor;
var war=!ov.hidden;ov.hidden=false;document.documentElement.style.overflow="hidden";if(!war){von=el||null;try{ov.querySelector(".mxfg-x").focus()}catch(e){}}lade(k)}
document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-mxfn]");if(!b)return;var k=b.getAttribute("data-mxfn");if(!D[k])return;e.preventDefault();auf(k,b)});
document.addEventListener("keydown",function(e){if("Escape"===e.key&&ov&&!ov.hidden)zu()});
// „Jetzt mitmachen“ in der Challenge-Karte: erst die Karte schließen, dann öffnet der Link (auch wenn er selbst eine Karte aufmacht)
document.addEventListener("click",function(e){if(ov&&!ov.hidden&&e.target.closest&&e.target.closest(".mxfg .mxfn-mit")){delete cache.challenge;von=null;zu()}},true);
window.mxfnAuf=auf;
window.mxfnMehr=function(o){for(var k in o){if(!Object.prototype.hasOwnProperty.call(o,k))continue;if(!D[k])D[k]={};for(var q in o[k])D[k][q]=o[k][q]}};
window.mxfnHat=function(k){return !!(D[k]&&D[k].t)};
// Zeile für Bereiche, die ihr Skript selbst zeichnen: mxfnEk( Schlüssel, Farbe, zusätzliche Klasse )
window.mxfnEk=function(k,c,kl){var d=D[k];if(!d||!d.t)return null;c=c||d.c;var b=document.createElement("button");b.type="button";b.className="mxfn-ek"+(kl?" "+kl:"");b.setAttribute("data-mxfn",k);b.setAttribute("data-c",c);b.setAttribute("aria-haspopup","dialog");b.style.setProperty("--c",c);b.style.setProperty("--p",hell(c));
var e=function(t,cl,x){var n=document.createElement(t);if(cl)n.className=cl;if(x!=null)n.textContent=x;return n};var i=e("i","","📈");i.setAttribute("aria-hidden","true");b.appendChild(i);
var tx=e("span","tx");tx.appendChild(e("b","","Mein Fortschritt"));tx.appendChild(e("small","",d.s||d.l||""));b.appendChild(tx);
if(d.z){var kz=e("span","kz",d.z);if(d.r==="up"||d.r==="dn")kz.appendChild(e("em","",d.r==="up"?"▲":"▼"));b.appendChild(kz)}
var ch=e("span","ch","›");ch.setAttribute("aria-hidden","true");b.appendChild(ch);return b};
var m=/[?&]mxfn=([a-z]+)/.exec(location.search);if(m&&D[m[1]]){var los=function(){setTimeout(function(){auf(m[1])},250)};if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",los);else los()}
})();
JS
		. '</script>';
}
