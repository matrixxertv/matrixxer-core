<?php
/**
 * Matrixxer Core: Talk & Austausch als eine Ansicht (Präfix mxtk_).
 * Eine Liste für alles (Austausch und geteilte Einträge aus den 52 Wochen), Themen als Auswahl mit Anzahl,
 * nach Monaten gegliedert (neuester Monat offen, je Monat zuerst 6 Beiträge, dann "Mehr anzeigen"),
 * der Beitrag öffnet als Karte (am Computer rechts neben der Liste, am Handy anstelle der Liste).
 * Schreiben, Antworten, Liken, Bearbeiten, Löschen und Melden laufen ohne Neuladen der Seite.
 * Die Daten bleiben, wo sie sind: Tabellen aus modules/83-austausch.php und modules/39-community.php.
 * Ist dieses Modul aus, zeigt 83-austausch.php wieder die frühere Ansicht.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxtk_symbol( $k ) {
	$ic = array( '' => '📚', 'traum' => '🌙', 'frage' => '❓', 'erfolg' => '🏆', 'aspekt' => '🎭', 'erlebt' => '🌌', 'sonst' => '💬', 'woche52' => '📅' );
	return $ic[ $k ] ?? '💬';
}
function mxtk_hat_a() { return function_exists( 'mxax_t' ) && get_option( 'mxax_db' ) === '2'; }
function mxtk_filter_ok( $f ) { return '' === $f || 'woche52' === $f || isset( mxax_themen()[ $f ] ); }
function mxtk_kurz( $t, $n ) {
	$t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) );
	if ( function_exists( 'mb_strimwidth' ) ) { return mb_strimwidth( $t, 0, $n, '…' ); }
	return strlen( $t ) > $n ? substr( $t, 0, $n ) . '…' : $t;
}
function mxtk_datum( $ts ) {
	$heute = strtotime( gmdate( 'Y-m-d', current_time( 'timestamp' ) ) ); $t = strtotime( gmdate( 'Y-m-d', $ts ) );
	if ( $t >= $heute ) { return 'heute'; }
	if ( $t >= $heute - 86400 ) { return 'gestern'; }
	return date_i18n( gmdate( 'Y', $ts ) === gmdate( 'Y', $heute ) ? 'j. M' : 'j. M Y', $ts );
}
function mxtk_zahl( $n ) { return (int) $n . ( 1 === (int) $n ? ' Beitrag' : ' Beiträge' ); }

// ---------------------------------------------------------------------------
// Gelesen und neu (gleiche Merkliste wie bisher, damit nichts als neu zurückkommt)
// ---------------------------------------------------------------------------
function mxtk_gesehen( $uid ) { $x = get_user_meta( $uid, 'mxfd_s', true ); return is_array( $x ) ? $x : array(); }
function mxtk_grenze( $uid, $key, $sub ) {
	if ( function_exists( 'mxfd_grenze' ) ) { return mxfd_grenze( $uid, $key, $sub ); }
	$b = function_exists( 'mxlk_basis' ) ? mxlk_basis( $uid ) : '0000-00-00 00:00:00'; $s = mxtk_gesehen( $uid );
	$g = isset( $s[ $key ] ) && (string) $s[ $key ] > $b ? (string) $s[ $key ] : $b;
	if ( function_exists( 'mxlk_grenze' ) && '' !== (string) $sub ) { $o = 'w' === $key[0] ? mxlk_grenze( $uid, 'w', (int) $sub ) : mxlk_grenze( $uid, 'a', (string) $sub ); if ( (string) $o > $g ) { $g = (string) $o; } }
	return $g;
}
function mxtk_merke( $uid, $key ) {
	$s = mxtk_gesehen( $uid ); unset( $s[ $key ] ); $s[ $key ] = current_time( 'mysql' );
	update_user_meta( $uid, 'mxfd_s', array_slice( $s, -400, 400, true ) ); unset( $GLOBALS['mxtk_neu_c'] );
}
function mxtk_alles_gelesen( $uid ) {
	$jetzt = current_time( 'mysql' ); unset( $GLOBALS['mxtk_neu_c'] );
	if ( function_exists( 'mxlk_seen' ) ) {
		$sa = mxlk_seen( 'a' ); foreach ( array_keys( mxax_themen() ) as $t ) { $sa[ $t ] = $jetzt; }
		global $wpdb; if ( mxtk_hat_a() ) { foreach ( (array) $wpdb->get_col( 'SELECT DISTINCT thema FROM ' . mxax_t( 'post' ) ) as $t ) { $sa[ (string) $t ] = $jetzt; } }
		update_user_meta( $uid, 'mxlk_sa', $sa );
		$sw = mxlk_seen( 'w' ); for ( $w = 1; $w <= 60; $w++ ) { $sw[ $w ] = $jetzt; } update_user_meta( $uid, 'mxlk_sw', $sw );
	} else { update_user_meta( $uid, 'mxlk_base', $jetzt ); }
}
// Alles Neue von anderen in einem Durchgang: Schlüssel => array( 'f' => Thema, 'm' => Monat des Beitrags, 'n' => Anzahl )
function mxtk_neu_alle( $uid ) {
	if ( isset( $GLOBALS['mxtk_neu_c'][ $uid ] ) ) { return $GLOBALS['mxtk_neu_c'][ $uid ]; }
	global $wpdb; $o = array(); $themen = mxax_themen(); $b = function_exists( 'mxlk_basis' ) ? mxlk_basis( $uid ) : '0000-00-00 00:00:00';
	$zu = function ( $key, $sub, $f, $pd, $datum ) use ( &$o, $uid ) {
		if ( (string) $datum <= mxtk_grenze( $uid, $key, $sub ) ) { return; }
		if ( ! isset( $o[ $key ] ) ) { $o[ $key ] = array( 'f' => $f, 'm' => substr( (string) $pd, 0, 7 ), 'n' => 0 ); } $o[ $key ]['n']++;
	};
	if ( mxtk_hat_a() ) {
		$tp = mxax_t( 'post' ); $tn = mxax_t( 'antw' );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, thema, datum FROM $tp WHERE geloescht IS NULL AND user_id<>%d AND datum>%s", $uid, $b ) ) as $r ) { $zu( 'a' . (int) $r->id, (string) $r->thema, isset( $themen[ $r->thema ] ) ? $r->thema : 'sonst', $r->datum, $r->datum ); }
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.id AS pid, p.thema AS thema, p.datum AS pd, a.datum AS datum FROM $tn a JOIN $tp p ON p.id=a.post_id WHERE a.geloescht IS NULL AND p.geloescht IS NULL AND a.user_id<>%d AND a.datum>%s", $uid, $b ) ) as $r ) { $zu( 'a' . (int) $r->pid, (string) $r->thema, isset( $themen[ $r->thema ] ) ? $r->thema : 'sonst', $r->pd, $r->datum ); }
	}
	$te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, woche, datum FROM $te WHERE geteilt=1 AND user_id<>%d AND datum>%s", $uid, $b ) ) as $r ) { $zu( 'w' . (int) $r->id, (int) $r->woche, 'woche52', $r->datum, $r->datum ); }
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT e.id AS eid, e.woche AS woche, e.datum AS pd, a.datum AS datum FROM $ta a JOIN $te e ON e.id=a.eintrag_id WHERE e.geteilt=1 AND a.user_id<>%d AND a.datum>%s", $uid, $b ) ) as $r ) { $zu( 'w' . (int) $r->eid, (int) $r->woche, 'woche52', $r->pd, $r->datum ); }
	$GLOBALS['mxtk_neu_c'][ $uid ] = $o; return $o;
}
// Je Auswahl: array( Anzahl Beiträge, davon neu ). Schlüssel: '' = alle, Themen, 'woche52'.
function mxtk_zahlen( $uid ) {
	global $wpdb; $themen = mxax_themen(); $z = array( '' => array( 0, 0 ) );
	foreach ( $themen as $k => $n ) { $z[ $k ] = array( 0, 0 ); }
	$z['woche52'] = array( 0, 0 );
	if ( mxtk_hat_a() ) { foreach ( (array) $wpdb->get_results( 'SELECT thema, COUNT(*) AS n FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NULL GROUP BY thema' ) as $r ) { $k = isset( $themen[ $r->thema ] ) ? $r->thema : 'sonst'; $z[ $k ][0] += (int) $r->n; } }
	$z['woche52'][0] = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE geteilt=1' );
	foreach ( mxtk_neu_alle( $uid ) as $x ) { if ( isset( $z[ $x['f'] ] ) ) { $z[ $x['f'] ][1] += $x['n']; } }
	foreach ( $z as $k => $v ) { if ( '' !== $k ) { $z[''][0] += $v[0]; $z[''][1] += $v[1]; } }
	return $z;
}

// ---------------------------------------------------------------------------
// Beiträge laden
// ---------------------------------------------------------------------------
function mxtk_roh_a( $e ) {
	$themen = mxax_themen(); $t = isset( $themen[ $e->thema ] ) ? (string) $e->thema : 'sonst';
	return array( 'k' => 'a', 'id' => (int) $e->id, 'key' => 'a' . (int) $e->id, 'own' => (int) $e->user_id, 'thema' => $t, 'sub' => (string) $e->thema, 'wo' => 0, 'label' => $themen[ $t ], 'text' => (string) $e->text, 'datum' => (string) $e->datum, 'akt' => (string) ( $e->akt ?? $e->datum ), 'gemeldet' => ! empty( $e->gemeldet ), 'bearb' => ! empty( $e->bearbeitet ) );
}
function mxtk_roh_w( $e ) {
	return array( 'k' => 'w', 'id' => (int) $e->id, 'key' => 'w' . (int) $e->id, 'own' => (int) $e->user_id, 'thema' => 'woche52', 'sub' => (int) $e->woche, 'wo' => (int) $e->woche, 'label' => 'Woche ' . (int) $e->woche, 'text' => (string) $e->text, 'datum' => (string) $e->datum, 'akt' => (string) ( $e->akt ?? $e->datum ), 'gemeldet' => false, 'bearb' => false );
}
// Antworten, Namen, "neu" und Likes für eine Reihe Beiträge in wenigen Abfragen
function mxtk_fuellen( $uid, $items ) {
	global $wpdb; $ida = array(); $idw = array(); $rep = array();
	foreach ( $items as $x ) { if ( 'a' === $x['k'] ) { $ida[] = (int) $x['id']; } else { $idw[] = (int) $x['id']; } }
	if ( $ida ) { foreach ( (array) $wpdb->get_results( 'SELECT id, post_id AS pid, user_id, text, datum, bearbeitet FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id IN (' . implode( ',', $ida ) . ') ORDER BY datum ASC, id ASC' ) as $r ) { $rep[ 'a' . (int) $r->pid ][] = $r; } }
	if ( $idw ) { foreach ( (array) $wpdb->get_results( 'SELECT id, eintrag_id AS pid, user_id, text, datum FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id IN (' . implode( ',', $idw ) . ') ORDER BY datum ASC, id ASC' ) as $r ) { $rep[ 'w' . (int) $r->pid ][] = $r; } }
	$lk = function_exists( 'mxlk_map' ); $la = $lk ? mxlk_map( 'ap' ) : array(); $lw = $lk ? mxlk_map( 'e' ) : array();
	foreach ( $items as $i => $x ) {
		$a = 'a' === $x['k']; $mine = (int) $x['own'] === (int) $uid;
		$x['anon'] = $a && function_exists( 'mxer_ist_anon' ) && mxer_ist_anon( $x['id'] );
		$x['name'] = $mine ? 'Du' : ( $x['anon'] ? 'Anonym' : mxco_name( $x['own'] ) );
		$gr = mxtk_grenze( $uid, $x['key'], $x['sub'] ); $x['rep'] = $rep[ $x['key'] ] ?? array();
		$x['pneu'] = ! $mine && $x['datum'] > $gr; $neu = $x['pneu'] ? 1 : 0;
		foreach ( $x['rep'] as $r ) { $r->neu = (int) $r->user_id !== (int) $uid && (string) $r->datum > $gr; if ( $r->neu ) { $neu++; } }
		$x['neu'] = $neu; $x['n'] = count( $x['rep'] ); $x['likes'] = count( ( $a ? $la : $lw )[ $x['id'] ] ?? array() );
		$items[ $i ] = $x;
	}
	return $items;
}
// Welche Austausch-Beiträge gehören zur Auswahl? array( SQL-Bedingung, Werte )
function mxtk_wo( $f ) {
	$wo = 'p.geloescht IS NULL'; $arg = array();
	if ( 'sonst' === $f ) { $and = array_diff( array_keys( mxax_themen() ), array( 'sonst' ) ); $wo .= " AND p.thema NOT IN ('" . implode( "','", array_map( 'sanitize_key', $and ) ) . "')"; }
	elseif ( '' !== $f ) { $wo .= ' AND p.thema=%s'; $arg[] = $f; }
	return array( $wo, $arg );
}
// Monate der Auswahl, neueste zuerst: 'JJJJ-MM' => array( Anzahl Beiträge, davon neu )
function mxtk_monate( $uid, $f ) {
	global $wpdb; $m = array();
	if ( '' === $f || 'woche52' === $f ) { foreach ( (array) $wpdb->get_results( 'SELECT SUBSTR(datum,1,7) AS m, COUNT(*) AS n FROM ' . mxco_t( 'eintrag' ) . ' WHERE geteilt=1 GROUP BY SUBSTR(datum,1,7)' ) as $r ) { $m[ $r->m ] = array( (int) $r->n, 0 ); } }
	if ( 'woche52' !== $f && mxtk_hat_a() ) {
		list( $wo, $arg ) = mxtk_wo( $f ); $q = 'SELECT SUBSTR(p.datum,1,7) AS m, COUNT(*) AS n FROM ' . mxax_t( 'post' ) . " p WHERE $wo GROUP BY SUBSTR(p.datum,1,7)";
		foreach ( (array) $wpdb->get_results( $arg ? $wpdb->prepare( $q, $arg ) : $q ) as $r ) { if ( ! isset( $m[ $r->m ] ) ) { $m[ $r->m ] = array( 0, 0 ); } $m[ $r->m ][0] += (int) $r->n; }
	}
	foreach ( mxtk_neu_alle( $uid ) as $x ) { if ( ( '' === $f || $x['f'] === $f ) && isset( $m[ $x['m'] ] ) ) { $m[ $x['m'] ][1] += $x['n']; } }
	krsort( $m ); return $m;
}
function mxtk_pro_seite() { return 6; }
// Beiträge eines Monats (zuletzt Aktives zuerst)
function mxtk_monat_items( $uid, $f, $mon, $seite ) {
	global $wpdb; $items = array(); if ( ! preg_match( '/^[0-9]{4}-[0-9]{2}$/', (string) $mon ) ) { return $items; }
	$lim = mxtk_pro_seite() * max( 1, min( 60, (int) $seite ) ); $von = $mon . '-01 00:00:00'; $bis = gmdate( 'Y-m', strtotime( $mon . '-01 +1 month' ) ) . '-01 00:00:00';
	if ( '' === $f || 'woche52' === $f ) {
		$te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT e.id, e.user_id, e.woche, e.text, e.datum, COALESCE((SELECT MAX(a.datum) FROM $ta a WHERE a.eintrag_id=e.id), e.datum) AS akt FROM $te e WHERE e.geteilt=1 AND e.datum>=%s AND e.datum<%s ORDER BY akt DESC, e.id DESC LIMIT %d", $von, $bis, $lim ) ) as $e ) { $items[] = mxtk_roh_w( $e ); }
	}
	if ( 'woche52' !== $f && mxtk_hat_a() ) {
		$tp = mxax_t( 'post' ); $tn = mxax_t( 'antw' ); list( $wo, $arg ) = mxtk_wo( $f ); $arg[] = $von; $arg[] = $bis; $arg[] = $lim;
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.id, p.user_id, p.thema, p.text, p.datum, p.gemeldet, p.bearbeitet, COALESCE((SELECT MAX(a.datum) FROM $tn a WHERE a.geloescht IS NULL AND a.post_id=p.id), p.datum) AS akt FROM $tp p WHERE $wo AND p.datum>=%s AND p.datum<%s ORDER BY akt DESC, p.id DESC LIMIT %d", $arg ) ) as $e ) { $items[] = mxtk_roh_a( $e ); }
	}
	usort( $items, function ( $a, $b ) { $c = strcmp( $b['akt'], $a['akt'] ); return $c ? $c : strcmp( $b['key'], $a['key'] ); } );
	return mxtk_fuellen( $uid, array_slice( $items, 0, $lim ) );
}
// Die Liste: je Monat eine Zeile mit Anzahl, offene Monate zeigen ihre Beiträge. $auf: 'JJJJ-MM' => Seiten (je 6 Beiträge)
function mxtk_liste_html( $uid, $f, $auf = array(), $zeig = '' ) {
	$mon = mxtk_monate( $uid, $f ); if ( ! $mon ) { return '<p class="mxtk-leer">Noch nichts hier. Schreib den ersten Beitrag!</p>'; }
	$auf = array_intersect_key( (array) $auf, $mon );
	if ( $zeig && ( $x = mxtk_einer( $uid, $zeig ) ) ) { $zm = substr( $x['datum'], 0, 7 ); if ( isset( $mon[ $zm ] ) && ! isset( $auf[ $zm ] ) ) { $auf[ $zm ] = 1; } }
	if ( ! $auf ) { $auf = array( (string) array_key_first( $mon ) => 1 ); }
	$h = '';
	foreach ( $mon as $m => $z ) {
		$m = (string) $m; $offen = isset( $auf[ $m ] ); $s = $offen ? max( 1, (int) $auf[ $m ] ) : 0;
		$h .= '<div class="mxtk-mo' . ( $offen ? ' auf' : '' ) . '" data-m="' . esc_attr( $m ) . '" data-s="' . (int) $s . '"><button type="button" class="mxtk-mh" data-akt="monat" aria-expanded="' . ( $offen ? 'true' : 'false' ) . '"><span class="mxtk-mn2">' . esc_html( date_i18n( 'F Y', strtotime( $m . '-01' ) ) ) . '</span>' . ( $z[1] ? '<span class="mxtk-neu">' . (int) $z[1] . ' neu</span>' : '' ) . '<span class="mxtk-oz">' . (int) $z[0] . '</span><span class="mxtk-ddp" aria-hidden="true"></span></button><div class="mxtk-mb">';
		if ( $offen ) {
			$items = mxtk_monat_items( $uid, $f, $m, $s ); foreach ( $items as $x ) { $h .= mxtk_karte( $x ); }
			$rest = $z[0] - count( $items ); if ( $rest > 0 ) { $h .= '<button type="button" class="mxtk-mehr" data-akt="mehr">Mehr anzeigen (' . (int) $rest . ( 1 === $rest ? ' weiterer' : ' weitere' ) . ')</button>'; }
		}
		$h .= '</div></div>';
	}
	return $h;
}
function mxtk_auf_lesen( $t ) {
	$o = array(); foreach ( explode( ',', (string) $t ) as $x ) { if ( preg_match( '/^([0-9]{4}-[0-9]{2}):([0-9]{1,2})$/', trim( $x ), $m ) ) { $o[ $m[1] ] = max( 1, (int) $m[2] ); } }
	return array_slice( $o, 0, 24, true );
}
function mxtk_einer( $uid, $key ) {
	global $wpdb; if ( ! preg_match( '/^([aw])([0-9]+)$/', (string) $key, $m ) ) { return null; }
	if ( 'a' === $m[1] ) {
		if ( ! mxtk_hat_a() ) { return null; }
		$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', (int) $m[2] ) );
		if ( ! $e ) { return null; } $x = mxtk_roh_a( $e );
	} else {
		$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxco_t( 'eintrag' ) . ' WHERE id=%d AND geteilt=1', (int) $m[2] ) );
		if ( ! $e ) { return null; } $x = mxtk_roh_w( $e );
	}
	$l = mxtk_fuellen( $uid, array( $x ) ); return $l[0];
}

// ---------------------------------------------------------------------------
// Bausteine der Anzeige
// ---------------------------------------------------------------------------
function mxtk_karte( $x ) {
	$warn = $x['gemeldet'] && current_user_can( 'manage_options' );
	return '<button type="button" class="mxtk-c' . ( $x['neu'] ? ' n' : '' ) . '" data-k="' . esc_attr( $x['key'] ) . '">'
		. '<span class="mxtk-c1"><b>' . esc_html( $x['name'] ) . '</b><i>' . esc_html( mxtk_datum( strtotime( $x['datum'] ) ) ) . '</i><em>' . mxtk_symbol( $x['thema'] ) . ' ' . esc_html( $x['label'] ) . '</em></span>'
		. '<span class="mxtk-c2">' . esc_html( mxtk_kurz( $x['text'], 220 ) ) . '</span>'
		. '<span class="mxtk-c3"><span>❤ ' . (int) $x['likes'] . '</span><span>💬 ' . (int) $x['n'] . '</span>' . ( $warn ? '<span class="mxtk-warn">⚠ gemeldet</span>' : '' ) . ( $x['neu'] ? '<span class="mxtk-neu">+' . (int) $x['neu'] . ' neu</span>' : '' ) . '</span></button>';
}
function mxtk_like( $typ, $obj, $owner, $uid ) {
	if ( ! function_exists( 'mxlk_map' ) ) { return ''; }
	$ids = mxlk_map( $typ )[ (int) $obj ] ?? array(); $mine = (int) $owner === (int) $uid;
	if ( $mine && ! $ids ) { return ''; }
	$on = in_array( (int) $uid, $ids, true );
	return '<div class="mxtk-lk" data-t="' . esc_attr( $typ ) . '" data-o="' . (int) $obj . '"><button type="button" class="mxtk-lb' . ( $on ? ' on' : '' ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '"' . ( $mine ? ' disabled' : '' ) . ' aria-label="Gefällt mir">❤ <em>' . count( $ids ) . '</em></button><span class="mxtk-ln">' . esc_html( mxlk_namen( $ids, $uid ) ) . '</span></div>';
}
function mxtk_themen_wahl( $aktiv, $cls ) {
	$h = '<select class="' . esc_attr( $cls ) . '">';
	foreach ( mxax_themen() as $k => $n ) { $h .= '<option value="' . esc_attr( $k ) . '"' . ( $k === $aktiv ? ' selected' : '' ) . '>' . mxtk_symbol( $k ) . ' ' . esc_html( $n ) . '</option>'; }
	return $h . '</select>';
}
// Der geöffnete Beitrag mit Antworten
function mxtk_detail( $uid, $x ) {
	$admin = current_user_can( 'manage_options' ); $mine = (int) $x['own'] === (int) $uid; $a = 'a' === $x['k']; $titel = $x['label'];
	if ( ! $a && function_exists( 'mxco_weeks' ) ) { $ws = mxco_weeks(); if ( isset( $ws[ $x['wo'] ]['titel'] ) ) { $titel .= ': ' . $ws[ $x['wo'] ]['titel']; } }
	$mn = array();
	if ( $a && $mine ) { $mn[] = array( 'bearb-auf', '✏️ Bearbeiten' ); }
	if ( ! $a && $mine ) { $mn[] = array( 'frage-teilen', '🔒 Nicht mehr teilen' ); }
	if ( $mine || ( $a && $admin ) ) { $mn[] = array( 'frage-loeschen', '🗑 Löschen' ); }
	if ( $a && ! $mine ) { $mn[] = array( 'melden', '⚑ Melden' ); }
	if ( $a && $admin && $x['gemeldet'] ) { $mn[] = array( 'frei', '✓ Meldung aufheben' ); }
	$h = '<div class="mxtk-d" data-k="' . esc_attr( $x['key'] ) . '"><div class="mxtk-dh"><button type="button" class="mxtk-zu" data-akt="zu">‹ Zurück</button><span class="mxtk-dt">' . mxtk_symbol( $x['thema'] ) . ' ' . esc_html( $titel ) . '</span>'
		. ( $mn ? '<button type="button" class="mxtk-me" data-akt="menu" aria-label="Mehr">⋯</button>' : '' ) . '</div>';
	if ( $mn ) { $h .= '<div class="mxtk-mn" hidden>'; foreach ( $mn as $b ) { $h .= '<button type="button" data-akt="' . esc_attr( $b[0] ) . '">' . esc_html( $b[1] ) . '</button>'; } $h .= '</div>'; }
	$h .= '<div class="mxtk-db">';
	if ( $mine || ( $a && $admin ) ) { $h .= '<div class="mxtk-fr" data-fr="loeschen" hidden><p>' . ( $a ? 'Diesen Beitrag wirklich löschen? Alle Antworten darunter verschwinden dann auch.' : 'Diesen Eintrag wirklich löschen? Er verschwindet dann auch aus deinem Journal.' ) . '</p><button type="button" class="mxtk-b1 rot" data-akt="loeschen">Ja, löschen</button><button type="button" class="mxtk-b2" data-akt="ab">Abbrechen</button></div>'; }
	if ( ! $a && $mine ) { $h .= '<div class="mxtk-fr" data-fr="teilen" hidden><p>Nicht mehr teilen? Der Eintrag bleibt in deinem Journal, andere sehen ihn dann nicht mehr.</p><button type="button" class="mxtk-b1" data-akt="teilen">Ja, nicht mehr teilen</button><button type="button" class="mxtk-b2" data-akt="ab">Abbrechen</button></div>'; }
	$h .= '<p class="mxtk-m"><b>' . esc_html( $x['name'] ) . '</b> · ' . esc_html( mxtk_datum( strtotime( $x['datum'] ) ) ) . ( $x['bearb'] ? ' · bearbeitet' : '' ) . ( $x['pneu'] ? ' <span class="mxtk-neu">neu</span>' : '' ) . ( $x['gemeldet'] && $admin ? ' <span class="mxtk-warn">⚠ gemeldet</span>' : '' ) . '</p>';
	$h .= '<p class="mxtk-tx">' . mxco_fmt_text( $x['text'] ) . '</p>';
	if ( $a && $mine ) { $h .= '<div class="mxtk-ef" hidden><label class="mxtk-lab">Thema' . mxtk_themen_wahl( $x['thema'], 'mxtk-et' ) . '</label><textarea class="mxtk-ex" rows="6" maxlength="2000">' . esc_textarea( $x['text'] ) . '</textarea><div class="mxtk-zl"><button type="button" class="mxtk-b1" data-akt="bearb">Speichern</button><button type="button" class="mxtk-b2" data-akt="ab">Abbrechen</button></div></div>'; }
	$h .= mxtk_like( $a ? 'ap' : 'e', $x['id'], $x['own'], $uid );
	$h .= '<h4 class="mxtk-ah">' . ( $x['n'] ? (int) $x['n'] . ( 1 === $x['n'] ? ' Antwort' : ' Antworten' ) : 'Noch keine Antwort' ) . '</h4>';
	foreach ( $x['rep'] as $r ) {
		$rm = (int) $r->user_id === (int) $uid; $rn = $rm ? 'Du' : ( $x['anon'] && (int) $r->user_id === (int) $x['own'] ? 'Anonym' : mxco_name( $r->user_id ) );
		$ed = $a && $rm; $del = $rm || $admin || ( ! $a && $mine );
		$h .= '<div class="mxtk-r" data-id="' . (int) $r->id . '"><p class="mxtk-m"><b>' . esc_html( $rn ) . '</b> · ' . esc_html( mxtk_datum( strtotime( $r->datum ) ) ) . ( ! empty( $r->bearbeitet ) ? ' · bearbeitet' : '' ) . ( ! empty( $r->neu ) ? ' <span class="mxtk-neu">neu</span>' : '' ) . '</p><p class="mxtk-tx">' . mxco_fmt_text( $r->text ) . '</p>';
		$h .= '<div class="mxtk-rz">' . mxtk_like( $a ? 'aa' : 'ea', $r->id, $r->user_id, $uid ) . ( $ed || $del ? '<span class="mxtk-ra">' . ( $ed ? '<button type="button" data-akt="a-bearb-auf">Bearbeiten</button>' : '' ) . ( $del ? '<button type="button" data-akt="a-frage">Löschen</button>' : '' ) . '</span>' : '' ) . '</div>';
		if ( $ed ) { $h .= '<div class="mxtk-ef" hidden><textarea class="mxtk-ex" rows="4" maxlength="1000">' . esc_textarea( $r->text ) . '</textarea><div class="mxtk-zl"><button type="button" class="mxtk-b1" data-akt="abearb">Speichern</button><button type="button" class="mxtk-b2" data-akt="ab">Abbrechen</button></div></div>'; }
		if ( $del ) { $h .= '<div class="mxtk-fr" hidden><p>Diese Antwort wirklich löschen?</p><button type="button" class="mxtk-b1 rot" data-akt="aloeschen">Ja, löschen</button><button type="button" class="mxtk-b2" data-akt="ab">Abbrechen</button></div>'; }
		$h .= '</div>';
	}
	$st = function_exists( 'mxco_stand' ) ? (array) mxco_stand( $uid ) : array(); $darf = $a || ( $st && $x['wo'] <= count( $st ) );
	$h .= $darf ? '<div class="mxtk-af"><textarea class="mxtk-ax" rows="3" maxlength="' . ( $a ? 1000 : 1500 ) . '" placeholder="Deine Antwort ..."></textarea><button type="button" class="mxtk-b1" data-akt="antwort">Antwort senden</button></div>'
		: '<p class="mxtk-hinw">Diese Woche ist für dich noch nicht geöffnet. Antworten kannst du, sobald du dort bist.</p>';
	return $h . '</div></div>';
}
function mxtk_papierkorb_zahl() {
	global $wpdb; if ( ! mxtk_hat_a() ) { return 0; }
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NOT NULL' ) + (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' a JOIN ' . mxax_t( 'post' ) . ' p ON p.id=a.post_id WHERE a.geloescht IS NOT NULL AND p.geloescht IS NULL' );
}
function mxtk_papierkorb() {
	global $wpdb; $th = mxax_themen();
	$p = (array) $wpdb->get_results( 'SELECT * FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NOT NULL ORDER BY geloescht DESC LIMIT 30' );
	$a = (array) $wpdb->get_results( 'SELECT a.* FROM ' . mxax_t( 'antw' ) . ' a JOIN ' . mxax_t( 'post' ) . ' p ON p.id=a.post_id WHERE a.geloescht IS NOT NULL AND p.geloescht IS NULL ORDER BY a.geloescht DESC LIMIT 30' );
	$h = '<div class="mxtk-d"><div class="mxtk-dh"><button type="button" class="mxtk-zu" data-akt="zu">‹ Zurück</button><span class="mxtk-dt">🗑 Papierkorb</span></div><div class="mxtk-db"><p class="mxtk-hinw">Nur für dich sichtbar. Nach 30 Tagen ist Gelöschtes endgültig weg.</p>';
	if ( ! $p && ! $a ) { $h .= '<p class="mxtk-leer">Der Papierkorb ist leer.</p>'; }
	foreach ( $p as $e ) { $h .= '<div class="mxtk-r"><p class="mxtk-m"><b>Beitrag von ' . esc_html( mxco_name( $e->user_id ) ) . '</b> · ' . esc_html( $th[ $e->thema ] ?? 'Sonstiges' ) . ' · gelöscht ' . esc_html( date_i18n( 'j. M, H:i', strtotime( $e->geloescht ) ) ) . '</p><p class="mxtk-tx">' . esc_html( mxtk_kurz( $e->text, 160 ) ) . '</p><button type="button" class="mxtk-b2" data-akt="wieder" data-art="p" data-id="' . (int) $e->id . '">Wiederherstellen</button></div>'; }
	foreach ( $a as $e ) { $h .= '<div class="mxtk-r"><p class="mxtk-m"><b>Antwort von ' . esc_html( mxco_name( $e->user_id ) ) . '</b> · gelöscht ' . esc_html( date_i18n( 'j. M, H:i', strtotime( $e->geloescht ) ) ) . '</p><p class="mxtk-tx">' . esc_html( mxtk_kurz( $e->text, 160 ) ) . '</p><button type="button" class="mxtk-b2" data-akt="wieder" data-art="a" data-id="' . (int) $e->id . '">Wiederherstellen</button></div>'; }
	return $h . '</div></div>';
}
// Zeile über der Liste: Themen-Auswahl mit Anzahl, "Alles gelesen", Papierkorb (nur Admin)
function mxtk_leiste( $uid, $f ) {
	$z = mxtk_zahlen( $uid ); $namen = array( '' => 'Alle Themen' ) + mxax_themen() + array( 'woche52' => '52 Wochen' );
	$h = '<div class="mxtk-dd"><button type="button" class="mxtk-ddb" data-akt="wahl" aria-haspopup="listbox" aria-expanded="false"><span class="mxtk-ddi">' . mxtk_symbol( $f ) . '</span><span class="mxtk-ddn"><small>Thema</small><b>' . esc_html( $namen[ $f ] ) . '</b></span><span class="mxtk-ddz">' . esc_html( mxtk_zahl( $z[ $f ][0] ) ) . '</span><span class="mxtk-ddp" aria-hidden="true"></span></button>';
	$h .= '<div class="mxtk-ddl" role="listbox" hidden>';
	foreach ( $namen as $k => $n ) {
		$h .= '<button type="button" role="option" class="mxtk-o' . ( $k === $f ? ' on' : '' ) . '" data-akt="thema" data-f="' . esc_attr( $k ) . '" aria-selected="' . ( $k === $f ? 'true' : 'false' ) . '"><span class="mxtk-oi">' . mxtk_symbol( $k ) . '</span><span class="mxtk-on">' . esc_html( $n ) . '</span>' . ( $z[ $k ][1] ? '<span class="mxtk-neu">' . (int) $z[ $k ][1] . ' neu</span>' : '' ) . '<span class="mxtk-oz">' . (int) $z[ $k ][0] . '</span></button>';
	}
	$h .= '</div></div>';
	$pk = current_user_can( 'manage_options' ) ? mxtk_papierkorb_zahl() : 0;
	if ( $z[''][1] || $pk ) {
		$h .= '<div class="mxtk-lz">' . ( $z[''][1] ? '<span class="mxtk-neu">' . (int) $z[''][1] . ' neu</span><button type="button" class="mxtk-tl" data-akt="gelesen">✓ Alles gelesen</button>' : '' ) . ( $pk ? '<button type="button" class="mxtk-tl mxtk-pk" data-akt="papierkorb">🗑 Papierkorb (' . (int) $pk . ')</button>' : '' ) . '</div>';
	}
	return $h;
}

// ---------------------------------------------------------------------------
// Aussehen
// ---------------------------------------------------------------------------
function mxtk_css() {
	$b = function ( $s ) { return ".mxtk $s,.mxtk $s:hover,.mxtk $s:focus,.mxtk $s:active"; };
	return '<style>.mxtk{--tk:#3b6ea5;--tkd:#1f4168;--tkp:#eef4fa;--tkm:#cfdff0;margin:0 0 18px;border:2px solid var(--tk);border-radius:20px;overflow:hidden;background:#fff;color:#14112b;line-height:1.5;text-align:left}.mxtk *{box-sizing:border-box}.mxtk [hidden]{display:none!important}'
		. '.mxtk-kopf{display:flex;align-items:center;gap:10px;padding:10px 14px;background:var(--tk);color:#fff}.mxtk-kopf h2{flex:1;margin:0!important;padding:0!important;font-size:18px!important;line-height:1.25!important;font-weight:800!important;color:#fff!important}'
		. $b( '.mxtk-nb' ) . '{flex:none;width:auto!important;min-height:42px;margin:0!important;padding:8px 16px!important;border:0!important;border-radius:999px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:15px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}'
		. '.mxtk-msg{margin:12px 14px 0;padding:10px 14px;border-radius:12px;background:#e7f4ea;color:#1e5a2c;font-size:14.5px;font-weight:700}.mxtk-msg.f{background:#fdeaea;color:#8f1d1d}'
		. '.mxtk-in{padding:14px}.mxtk-de{display:none}.mxtk.offen .mxtk-li{display:none}.mxtk.offen .mxtk-de{display:block}'
		. '.mxtk-dd{position:relative;margin:0 0 10px}'
		. $b( '.mxtk-ddb' ) . '{display:flex;align-items:center;gap:10px;width:100%!important;max-width:none!important;min-height:54px;margin:0!important;padding:8px 14px!important;border:2px solid var(--tk)!important;border-radius:14px!important;background:#fff!important;color:#14112b!important;font:inherit;text-align:left;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}'
		. '.mxtk-ddi{flex:none;font-size:22px;line-height:1}.mxtk-ddn{flex:1;min-width:0;display:flex;flex-direction:column;line-height:1.2}.mxtk-ddn small{font-size:11.5px;font-weight:700;color:var(--tk)}.mxtk-ddn b{font-size:16.5px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxtk-ddz{flex:none;font-size:13.5px;font-weight:700;color:var(--tkd);padding:3px 10px;border-radius:999px;background:var(--tkp)}'
		. '.mxtk-ddp{flex:none;width:9px;height:9px;margin:-4px 4px 0 2px;border-right:2.5px solid var(--tk);border-bottom:2.5px solid var(--tk);transform:rotate(45deg)}.mxtk-ddb[aria-expanded=true] .mxtk-ddp{transform:rotate(-135deg);margin-top:4px}'
		. '.mxtk-ddl{margin:6px 0 0;padding:6px;border:2px solid var(--tk);border-radius:14px;background:#fff}'
		. $b( '.mxtk-o' ) . '{display:flex;align-items:center;gap:10px;width:100%!important;max-width:none!important;min-height:44px;margin:0!important;padding:6px 10px!important;border:0!important;border-radius:10px!important;background:#fff!important;color:#14112b!important;font:inherit;font-size:15.5px!important;font-weight:700!important;text-align:left;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}'
		. '.mxtk .mxtk-o:hover,.mxtk .mxtk-o.on{background:var(--tkp)!important}.mxtk .mxtk-o.on{color:var(--tkd)!important}.mxtk-oi{flex:none;width:26px;text-align:center;font-size:19px}.mxtk-on{flex:1;min-width:0}.mxtk-oz{flex:none;min-width:34px;text-align:center;font-size:13.5px;font-weight:700;color:var(--tkd);padding:2px 9px;border-radius:999px;background:var(--tkp)}.mxtk .mxtk-o.on .mxtk-oz{background:#fff}'
		. '.mxtk-neu{display:inline-block;flex:none;padding:1px 9px;border-radius:999px;background:#d03a38;color:#fff;font-size:12px;font-weight:800;line-height:1.6;font-style:normal;white-space:nowrap}.mxtk-warn{color:#a65a00;font-weight:800;font-size:12.5px}'
		. '.mxtk-lz{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 10px}'
		. $b( '.mxtk-tl' ) . '{width:auto!important;min-height:36px;margin:0!important;padding:5px 14px!important;border:1.5px solid var(--tkm)!important;border-radius:999px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:13.5px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}.mxtk-pk{margin-left:auto!important}'
		. '.mxtk-liste{display:grid;gap:8px}.mxtk-mb{display:none;gap:8px;padding:8px 0 4px}.mxtk-mo.auf>.mxtk-mb{display:grid}.mxtk-mo.auf>.mxtk-mh .mxtk-neu{display:none}.mxtk-mn2{flex:1;min-width:0}.mxtk-mo.auf>.mxtk-mh .mxtk-ddp{transform:rotate(-135deg);margin-top:4px}'
		. $b( '.mxtk-mh' ) . '{display:flex;align-items:center;gap:10px;width:100%!important;max-width:none!important;min-height:46px;margin:0!important;padding:6px 14px!important;border:1.5px solid var(--tk)!important;border-radius:12px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:15.5px!important;font-weight:800!important;text-align:left;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}.mxtk .mxtk-mo.auf>.mxtk-mh{background:var(--tk)!important;color:#fff!important}.mxtk .mxtk-mo.auf>.mxtk-mh .mxtk-ddp{border-color:#fff}.mxtk .mxtk-mh .mxtk-oz{background:var(--tkp)}'
		. $b( '.mxtk-c' ) . '{display:flex;flex-direction:column;gap:5px;width:100%!important;max-width:none!important;margin:0!important;padding:11px 14px!important;border:1.5px solid var(--tkm)!important;border-radius:14px!important;background:var(--tkp)!important;color:#14112b!important;font:inherit;text-align:left;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer;white-space:normal}'
		. '.mxtk .mxtk-c:hover{border-color:var(--tk)!important}.mxtk .mxtk-c.on{border:2px solid var(--tk)!important;background:#dfeaf6!important;padding:10.5px 13.5px!important}.mxtk .mxtk-c.n{border-color:#d03a38!important}'
		. '.mxtk-c1{display:flex;align-items:baseline;gap:8px;font-size:13px;color:#4a5a70;min-width:0}.mxtk-c1 b{font-size:15px;font-weight:800;color:#14112b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxtk-c1 i{font-style:normal;flex:none}.mxtk-c1 em{margin-left:auto;flex:none;font-style:normal;font-size:12.5px;font-weight:700;color:var(--tkd);white-space:nowrap}'
		. '.mxtk-c2{font-size:15px;font-weight:400;line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}.mxtk-c3{display:flex;align-items:center;gap:14px;font-size:13px;font-weight:700;color:#4a5a70}.mxtk-c3 .mxtk-neu{margin-left:auto}'
		. '.mxtk-leer{margin:0;padding:22px 14px;text-align:center;border:1.5px dashed var(--tkm);border-radius:14px;color:#4a5a70;font-size:15px}'
		. $b( '.mxtk-mehr' ) . '{display:block;width:100%!important;max-width:none!important;min-height:46px;margin:0!important;padding:8px!important;border:1.5px solid var(--tkm)!important;border-radius:999px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:14.5px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}'
		. '.mxtk-d{border:2px solid var(--tk);border-radius:16px;background:#fff;overflow:hidden}.mxtk-dh{display:flex;align-items:center;gap:8px;min-height:50px;padding:6px 10px;background:var(--tkp);border-bottom:1.5px solid var(--tkm)}.mxtk-dt{flex:1;min-width:0;font-size:14.5px;font-weight:800;color:var(--tkd);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
		. $b( '.mxtk-zu' ) . ',' . $b( '.mxtk-me' ) . '{flex:none;width:auto!important;min-width:44px;min-height:40px;margin:0!important;padding:6px 14px!important;border:1.5px solid var(--tk)!important;border-radius:999px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:14.5px!important;font-weight:800!important;line-height:1.2!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}.mxtk .mxtk-me{font-size:20px!important;padding:2px 12px!important}'
		. '.mxtk-mn{display:flex;flex-wrap:wrap;gap:8px;padding:10px;background:var(--tkp);border-bottom:1.5px solid var(--tkm)}'
		. $b( '.mxtk-mn button' ) . ',' . $b( '.mxtk-b2' ) . '{width:auto!important;min-height:40px;margin:0!important;padding:7px 16px!important;border:1.5px solid var(--tk)!important;border-radius:999px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:14.5px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}'
		. $b( '.mxtk-b1' ) . '{width:auto!important;min-height:44px;margin:0!important;padding:9px 20px!important;border:0!important;border-radius:999px!important;background:var(--tk)!important;color:#fff!important;font:inherit;font-size:15.5px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}.mxtk .mxtk-b1.rot{background:#b3262b!important}.mxtk button[disabled]{opacity:.6;cursor:default}'
		. '.mxtk-db{padding:14px 16px 16px}.mxtk-m{margin:0 0 4px!important;font-size:13px;color:#4a5a70}.mxtk-m b{font-size:15px;color:#14112b}.mxtk-tx{margin:0 0 10px!important;font-size:16px;line-height:1.55;overflow-wrap:anywhere}.mxtk-d.ed>.mxtk-db>.mxtk-tx,.mxtk-r.ed>.mxtk-tx,.mxtk-r.ed>.mxtk-rz{display:none}'
		. '.mxtk-fr{margin:0 0 12px;padding:12px;border-radius:12px;background:#fdf3e3;border:1.5px solid #e2b45c;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.mxtk-fr p{flex:1 1 100%;margin:0!important;font-size:14.5px;font-weight:700;color:#5a3b00}'
		. '.mxtk textarea,.mxtk select{display:block;width:100%!important;max-width:none!important;margin:0 0 8px!important;padding:11px 12px!important;border:1.5px solid var(--tkm)!important;border-radius:12px!important;background:#fff!important;color:#14112b!important;font:inherit!important;font-size:16px!important;line-height:1.45!important;box-shadow:none!important;height:auto}.mxtk textarea:focus,.mxtk select:focus{border-color:var(--tk)!important;outline:0}.mxtk-lab{display:block;margin:0 0 2px;font-size:12.5px;font-weight:800;color:var(--tk)}.mxtk-zl{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 10px}'
		. '.mxtk-lk{display:flex;align-items:center;gap:10px;margin:0 0 4px}'
		. $b( '.mxtk-lb' ) . '{display:inline-flex;align-items:center;gap:6px;width:auto!important;min-height:34px;margin:0!important;padding:3px 13px!important;border:1.5px solid var(--tkm)!important;border-radius:999px!important;background:#fff!important;color:var(--tkd)!important;font:inherit;font-size:14px!important;font-weight:800!important;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}.mxtk .mxtk-lb.on{background:#ffe9ee!important;border-color:#d03a38!important;color:#b3262b!important}.mxtk-lb em{font-style:normal}.mxtk-ln{font-size:12.5px;color:#4a5a70}'
		. '.mxtk-ah{margin:16px 0 8px!important;padding:10px 0 0!important;border-top:1.5px solid var(--tkm);font-size:14px!important;font-weight:800!important;color:var(--tkd)!important}'
		. '.mxtk-r{margin:0 0 8px;padding:10px 12px;border-radius:12px;background:var(--tkp)}.mxtk-r .mxtk-tx{font-size:15px;margin-bottom:6px!important}.mxtk-rz{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.mxtk-rz .mxtk-lk{margin:0}.mxtk-ra{margin-left:auto;display:flex;gap:4px}'
		. $b( '.mxtk-ra button' ) . '{width:auto!important;min-height:34px;margin:0!important;padding:4px 8px!important;border:0!important;border-radius:8px!important;background:none!important;color:var(--tkd)!important;font:inherit;font-size:13px!important;font-weight:700!important;text-decoration:underline;text-transform:none!important;letter-spacing:0!important;box-shadow:none!important;cursor:pointer}'
		. '.mxtk-af{margin:12px 0 0}.mxtk-hinw{margin:0 0 10px!important;font-size:13.5px;color:#4a5a70}.mxtk-hint{margin:0;padding:40px 14px;text-align:center;border:1.5px dashed var(--tkm);border-radius:16px;color:#4a5a70}'
		. '@media(min-width:980px){.mxtk-in{display:grid;grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:16px;align-items:start}.mxtk.offen .mxtk-li,.mxtk-li{display:block}.mxtk-de,.mxtk.offen .mxtk-de{display:block;position:sticky;top:12px}.mxtk .mxtk-zu{display:none!important}.mxtk-d{display:flex;flex-direction:column;max-height:calc(100vh - 24px)}.mxtk-db{overflow-y:auto;overscroll-behavior:contain}}'
		. '@media(max-width:979px){.mxtk-hint{display:none}}@media(max-width:520px){.mxtk-in{padding:10px}.mxtk-kopf{padding:8px 10px}.mxtk-kopf h2{font-size:15.5px!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxtk .mxtk-nb{padding:7px 12px!important;font-size:13.5px!important;white-space:nowrap}.mxtk .mxtk-tl{padding:5px 11px!important;font-size:13px!important}.mxtk-lz{gap:6px}.mxtk-db{padding:12px}}</style>';
}

// ---------------------------------------------------------------------------
// Die ganze Ansicht
// ---------------------------------------------------------------------------
function mxtk_html( $uid ) {
	$f = isset( $_GET['thema'] ) ? sanitize_key( wp_unslash( $_GET['thema'] ) ) : ''; if ( ! mxtk_filter_ok( $f ) ) { $f = ''; }
	$h = mxtk_css() . '<div class="mxtk" id="mxax" data-f="' . esc_attr( $f ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxtk' ) ) . '" data-ln="' . esc_attr( wp_create_nonce( 'mxlk' ) ) . '"' . ( isset( $_GET['neu'] ) ? ' data-neu="1"' : '' ) . '>';
	$h .= '<div class="mxtk-kopf"><h2>💬 Talk &amp; Austausch</h2>' . ( mxtk_hat_a() ? '<button type="button" class="mxtk-nb" data-akt="schreiben">✍ Neuer Beitrag</button>' : '' ) . '</div>';
	$h .= '<p class="mxtk-msg" role="status" hidden></p><div class="mxtk-in"><div class="mxtk-li"><div class="mxtk-lei">' . mxtk_leiste( $uid, $f ) . '</div><div class="mxtk-liste">' . mxtk_liste_html( $uid, $f ) . '</div></div>';
	$h .= '<div class="mxtk-de"><p class="mxtk-hint">Tippe links einen Beitrag an, dann öffnet er sich hier.</p><div class="mxtk-box"></div>';
	if ( mxtk_hat_a() ) {
		$h .= '<div class="mxtk-d mxtk-sf" hidden><div class="mxtk-dh"><button type="button" class="mxtk-zu" data-akt="zu">‹ Zurück</button><span class="mxtk-dt">✍ Neuer Beitrag</span></div><div class="mxtk-db"><p class="mxtk-hinw">Frag etwas, erzähl von einem Erlebnis oder teile, was dir gerade hilft. Alle im BaseCamp können lesen und antworten. Bitte bleib freundlich.</p>'
			. '<label class="mxtk-lab">Thema' . mxtk_themen_wahl( isset( mxax_themen()[ $f ] ) ? $f : '', 'mxtk-nt' ) . '</label><textarea class="mxtk-nx" rows="7" maxlength="2000" placeholder="Was möchtest du teilen oder fragen?"></textarea><button type="button" class="mxtk-b1" data-akt="neu">Veröffentlichen</button></div></div>';
	}
	$h .= '</div></div></div>';
	if ( function_exists( 'mxem_karte' ) ) { $h .= mxem_karte( 'austausch' ); }
	return $h . mxtk_js();
}
function mxtk_js() {
	$js = <<<'JS'
	(function(){
		var R=document.querySelector(".mxtk");if(!R||R.getAttribute("data-an"))return;R.setAttribute("data-an","1");
		var U=R.getAttribute("data-u"),N=R.getAttribute("data-n"),LN=R.getAttribute("data-ln");
		var LEI=R.querySelector(".mxtk-lei"),LI=R.querySelector(".mxtk-liste"),BOX=R.querySelector(".mxtk-box"),SF=R.querySelector(".mxtk-sf"),HI=R.querySelector(".mxtk-hint"),MSG=R.querySelector(".mxtk-msg");
		var st={f:R.getAttribute("data-f")||"",offen:"",y:0,hist:false},mq=window.matchMedia("(min-width:980px)"),mt=0;
		var breit=function(){return mq.matches};
		var meld=function(t,fehler){if(!t){MSG.hidden=true;return}MSG.textContent=t;MSG.classList.toggle("f",!!fehler);MSG.hidden=false;clearTimeout(mt);mt=setTimeout(function(){MSG.hidden=true},6000)};
		var api=function(d,cb,btn){var fd=new FormData();fd.append("action","mxtk");fd.append("_ajax_nonce",N);fd.append("f",st.f);for(var k in d){fd.append(k,d[k])}if(btn)btn.disabled=true;
			fetch(U,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(btn)btn.disabled=false;if(j&&j.success){cb(j.data||{})}else{meld((j&&typeof j.data==="string"&&j.data)||"Das hat nicht geklappt. Bitte versuche es noch einmal.",1)}}).catch(function(){if(btn)btn.disabled=false;meld("Keine Verbindung. Bitte versuche es noch einmal.",1)})};
		var karte=function(k){return k?LI.querySelector('.mxtk-c[data-k="'+k+'"]'):null};
		var markiere=function(){[].forEach.call(LI.querySelectorAll(".mxtk-c.on"),function(c){c.classList.remove("on")});var c=karte(st.offen);if(c)c.classList.add("on")};
		var auf=function(){if(!R.classList.contains("offen")){st.y=window.pageYOffset||0;R.classList.add("offen");if(!breit()){try{history.pushState({mxtk:1},"");st.hist=true}catch(e){}}}HI.hidden=true;if(!breit()){R.scrollIntoView({block:"start"})}};
		var zeige=function(html,key){BOX.innerHTML=html;if(SF)SF.hidden=true;st.offen=key||"";markiere();auf()};
		var zu=function(){var war=R.classList.contains("offen");R.classList.remove("offen");BOX.innerHTML="";if(SF)SF.hidden=true;st.offen="";markiere();HI.hidden=false;if(war&&!breit()){window.scrollTo(0,st.y)}};
		var schliesse=function(){if(st.hist&&!breit()){history.back()}else{st.hist=false;zu();if(breit())erste()}};
		window.addEventListener("popstate",function(){if(st.hist){st.hist=false;zu()}});
		var oeffne=function(key){st.offen=key;markiere();api({"do":"detail",key:key},function(d){if(!d.detail){meld("Diesen Beitrag gibt es nicht mehr.",1);var c=karte(key);if(c)c.remove();if(st.offen===key){st.offen=""}return}zeige(d.detail,key);ersetze(d);if(d.lei)LEI.innerHTML=d.lei})};
		var erste=function(){var c=LI.querySelector(".mxtk-c");if(c&&breit()&&!st.offen)oeffne(c.getAttribute("data-k"))};
		var ersetze=function(d){var c=karte(d.key);if(c&&d.karte){c.insertAdjacentHTML("afterend",d.karte);c.remove();markiere()}};
		var zust=function(){return [].map.call(LI.querySelectorAll(".mxtk-mo.auf"),function(m){return m.getAttribute("data-m")+":"+(m.getAttribute("data-s")||1)}).join(",")};
		var liste=function(dann,btn,o){o=o||{};api({"do":o.gelesen?"gelesen":"liste",auf:o.frisch?"":zust(),zeig:o.zeig||""},function(d){LI.innerHTML=d.html;LEI.innerHTML=d.lei;markiere();if(dann)dann()},btn)};
		var nach=function(d){if(d.msg)meld(d.msg);if(d.lei)LEI.innerHTML=d.lei;
			if(d.weg){var c=karte(d.weg);if(c)c.remove();if(st.hist&&!breit()){history.back();liste()}else{st.hist=false;zu();liste(erste)}return}
			if(d.detail){BOX.innerHTML=d.detail}ersetze(d)};
		R.addEventListener("click",function(e){
			var lb=e.target.closest(".mxtk-lb");
			if(lb){if(lb.disabled)return;var w=lb.closest(".mxtk-lk"),fd=new FormData();fd.append("action","mxlk");fd.append("_ajax_nonce",LN);fd.append("t",w.getAttribute("data-t"));fd.append("o",w.getAttribute("data-o"));lb.disabled=true;
				fetch(U,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){lb.disabled=false;if(!j||!j.success)return;lb.classList.toggle("on",!!j.data.on);lb.setAttribute("aria-pressed",j.data.on?"true":"false");lb.querySelector("em").textContent=j.data.n;w.querySelector(".mxtk-ln").textContent=j.data.namen}).catch(function(){lb.disabled=false});return}
			var c=e.target.closest(".mxtk-c");if(c){oeffne(c.getAttribute("data-k"));return}
			var b=e.target.closest("[data-akt]");if(!b)return;var a=b.getAttribute("data-akt"),D=b.closest(".mxtk-d"),key=D?D.getAttribute("data-k"):"",r=b.closest(".mxtk-r"),ta;
			if(a==="wahl"){var l=LEI.querySelector(".mxtk-ddl"),o=l.hidden;l.hidden=!o;b.setAttribute("aria-expanded",o?"true":"false");return}
			if(a==="thema"){st.f=b.getAttribute("data-f")||"";if(st.offen&&breit()){BOX.innerHTML="";st.offen=""}liste(erste,null,{frisch:1});return}
			if(a==="monat"){var mo=b.closest(".mxtk-mo");if(mo.classList.contains("auf")){mo.classList.remove("auf");b.setAttribute("aria-expanded","false")}else{mo.classList.add("auf");b.setAttribute("aria-expanded","true");if(!mo.querySelector(".mxtk-c")){mo.setAttribute("data-s","1");liste(null,b)}}return}
			if(a==="mehr"){var mm=b.closest(".mxtk-mo");mm.setAttribute("data-s",(parseInt(mm.getAttribute("data-s"),10)||1)+1);liste(null,b);return}
			if(a==="gelesen"){liste(function(){meld("Alles als gelesen markiert.")},b,{gelesen:1});return}
			if(a==="papierkorb"){api({"do":"papierkorb"},function(d){zeige(d.detail,"")},b);return}
			if(a==="wieder"){api({"do":"wieder",art:b.getAttribute("data-art"),id:b.getAttribute("data-id")},function(d){BOX.innerHTML=d.detail;meld(d.msg);liste()},b);return}
			if(a==="schreiben"){if(!SF)return;BOX.innerHTML="";st.offen="";markiere();var s=SF.querySelector(".mxtk-nt");if(s&&st.f&&s.querySelector('option[value="'+st.f+'"]'))s.value=st.f;SF.hidden=false;auf();return}
			if(a==="zu"){schliesse();return}
			if(a==="neu"){ta=SF.querySelector(".mxtk-nx");if(!ta.value.trim()){meld("Bitte schreibe zuerst etwas.",1);return}
				api({"do":"neu",text:ta.value,thema:SF.querySelector(".mxtk-nt").value},function(d){ta.value="";var fr=st.f&&st.f!==d.thema;if(fr)st.f="";meld(d.msg);liste(function(){zeige(d.detail,d.key)},null,{zeig:d.key,frisch:fr})},b);return}
			if(a==="menu"){var m=D.querySelector(".mxtk-mn");m.hidden=!m.hidden;return}
			if(a==="ab"){[].forEach.call(D.querySelectorAll(".mxtk-fr,.mxtk-ef,.mxtk-mn"),function(x){x.hidden=true});D.classList.remove("ed");[].forEach.call(D.querySelectorAll(".mxtk-r.ed"),function(x){x.classList.remove("ed")});return}
			if(a==="bearb-auf"){D.querySelector(".mxtk-mn").hidden=true;D.classList.add("ed");D.querySelector(".mxtk-db>.mxtk-ef").hidden=false;return}
			if(a==="frage-loeschen"||a==="frage-teilen"){D.querySelector(".mxtk-mn").hidden=true;[].forEach.call(D.querySelectorAll(".mxtk-db>.mxtk-fr"),function(x){x.hidden=x.getAttribute("data-fr")!==a.slice(6)});return}
			if(a==="a-bearb-auf"){r.classList.add("ed");r.querySelector(".mxtk-ef").hidden=false;return}
			if(a==="a-frage"){r.querySelector(".mxtk-fr").hidden=false;return}
			if(a==="antwort"){ta=D.querySelector(".mxtk-ax");if(!ta.value.trim()){meld("Bitte schreibe zuerst etwas.",1);return}api({"do":"antwort",key:key,text:ta.value},nach,b);return}
			if(a==="bearb"){ta=D.querySelector(".mxtk-db>.mxtk-ef .mxtk-ex");if(!ta.value.trim()){meld("Bitte schreibe zuerst etwas.",1);return}api({"do":"bearb",key:key,text:ta.value,thema:D.querySelector(".mxtk-et").value},function(d){nach(d);if(st.f&&st.f!=="sonst"&&d.thema&&d.thema!==st.f)liste()},b);return}
			if(a==="abearb"){ta=r.querySelector(".mxtk-ex");if(!ta.value.trim()){meld("Bitte schreibe zuerst etwas.",1);return}api({"do":"abearb",key:key,id:r.getAttribute("data-id"),text:ta.value},nach,b);return}
			if(a==="aloeschen"){api({"do":"aloeschen",key:key,id:r.getAttribute("data-id")},nach,b);return}
			if(a==="loeschen"||a==="teilen"||a==="melden"||a==="frei"){api({"do":a,key:key},nach,b);return}
		});
		var h=(location.hash||"").match(/^#([pe])(\d+)$/);
		if(h){oeffne((h[1]==="p"?"a":"w")+h[2])}else if(R.getAttribute("data-neu")&&SF){SF.hidden=false;auf()}else{erste()}
	})();
JS;
	return '<script>' . $js . '</script>';
}

// ---------------------------------------------------------------------------
// Alles, was ohne Neuladen läuft
// ---------------------------------------------------------------------------
function mxtk_text( $max ) {
	$t = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $max ) : substr( $t, 0, $max );
}
add_action( 'wp_ajax_mxtk', function () {
	check_ajax_referer( 'mxtk' ); global $wpdb; $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$do = sanitize_key( $_POST['do'] ?? '' ); $f = sanitize_key( $_POST['f'] ?? '' ); if ( ! mxtk_filter_ok( $f ) ) { $f = ''; }
	$admin = current_user_can( 'manage_options' ); $jetzt = current_time( 'mysql' ); $key = (string) wp_unslash( $_POST['key'] ?? '' ); $id = (int) ( $_POST['id'] ?? 0 );
	$art = ''; $pid = 0; if ( preg_match( '/^([aw])([0-9]+)$/', $key, $m ) ) { $art = $m[1]; $pid = (int) $m[2]; } else { $key = ''; }
	if ( 'a' === $art && ! mxtk_hat_a() ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	$lst = function () use ( $uid, $f ) { $zeig = (string) wp_unslash( $_POST['zeig'] ?? '' ); wp_send_json_success( array( 'html' => mxtk_liste_html( $uid, $f, mxtk_auf_lesen( wp_unslash( $_POST['auf'] ?? '' ) ), preg_match( '/^[aw][0-9]+$/', $zeig ) ? $zeig : '' ), 'lei' => mxtk_leiste( $uid, $f ) ) ); };
	// Antwort nach einer Aktion: der Beitrag frisch (oder "weg", wenn es ihn nicht mehr gibt) und die Zeile mit den Zahlen
	$fertig = function ( $key, $o = array() ) use ( $uid, $f ) {
		$x = mxtk_einer( $uid, $key ); if ( $x ) { mxtk_merke( $uid, $key ); $x = mxtk_einer( $uid, $key ); }
		wp_send_json_success( array( 'key' => $key, 'detail' => $x ? mxtk_detail( $uid, $x ) : '', 'karte' => $x ? mxtk_karte( $x ) : '', 'weg' => $x ? '' : $key, 'lei' => mxtk_leiste( $uid, $f ) ) + $o );
	};
	$leer = 'Bitte schreibe zuerst etwas.';

	if ( 'liste' === $do ) { $lst(); }
	if ( 'gelesen' === $do ) { mxtk_alles_gelesen( $uid ); $lst(); }
	if ( 'detail' === $do ) {
		$x = $key ? mxtk_einer( $uid, $key ) : null; if ( ! $x ) { wp_send_json_success( array( 'key' => $key, 'detail' => '' ) ); }
		$d = mxtk_detail( $uid, $x ); mxtk_merke( $uid, $key ); $x['neu'] = 0;
		wp_send_json_success( array( 'key' => $key, 'detail' => $d, 'karte' => mxtk_karte( $x ), 'lei' => mxtk_leiste( $uid, $f ) ) );
	}
	if ( 'papierkorb' === $do && $admin && mxtk_hat_a() ) { wp_send_json_success( array( 'detail' => mxtk_papierkorb() ) ); }
	if ( 'wieder' === $do && $admin && $id && mxtk_hat_a() ) {
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . mxax_t( 'a' === sanitize_key( $_POST['art'] ?? '' ) ? 'antw' : 'post' ) . ' SET geloescht=NULL WHERE id=%d', $id ) );
		wp_send_json_success( array( 'detail' => mxtk_papierkorb(), 'msg' => 'Wiederhergestellt.' ) );
	}
	if ( 'neu' === $do && mxtk_hat_a() ) {
		$t = mxtk_text( 2000 ); $nt = sanitize_key( $_POST['thema'] ?? 'sonst' ); if ( ! isset( mxax_themen()[ $nt ] ) ) { $nt = 'sonst'; }
		if ( '' === $t ) { wp_send_json_error( $leer ); }
		if ( ! mxco_limit( $uid, 20 ) ) { wp_send_json_error( 'Das waren gerade sehr viele Beiträge. Bitte versuche es später noch einmal.' ); }
		$wpdb->insert( mxax_t( 'post' ), array( 'user_id' => $uid, 'thema' => $nt, 'text' => $t, 'datum' => $jetzt ) ); $nid = (int) $wpdb->insert_id;
		if ( ! $nid ) { wp_send_json_error( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ); }
		$fertig( 'a' . $nid, array( 'msg' => 'Dein Beitrag ist veröffentlicht.', 'thema' => $nt ) );
	}
	if ( ! $key ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	$te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
	$e = 'a' === $art ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', $pid ) ) : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $te WHERE id=%d AND geteilt=1", $pid ) );
	if ( ! $e ) { wp_send_json_success( array( 'key' => $key, 'weg' => $key, 'detail' => '', 'karte' => '', 'lei' => mxtk_leiste( $uid, $f ), 'msg' => 'Diesen Beitrag gibt es nicht mehr.' ) ); }
	$mine = (int) $e->user_id === $uid;

	if ( 'antwort' === $do ) {
		$t = mxtk_text( 'a' === $art ? 1000 : 1500 ); if ( '' === $t ) { wp_send_json_error( $leer ); }
		if ( ! mxco_limit( $uid, 40 ) ) { wp_send_json_error( 'Das waren gerade ziemlich viele Antworten. Bitte warte einen Moment.' ); }
		if ( 'a' === $art ) {
			$wpdb->insert( mxax_t( 'antw' ), array( 'post_id' => $pid, 'user_id' => $uid, 'text' => $t, 'datum' => $jetzt ) );
			if ( function_exists( 'mxco_antwort_mail' ) ) { mxco_antwort_mail( (int) $e->user_id, $uid, 'a' . $pid, $t, mxax_url() . '#p' . $pid ); }
		} else {
			$s = (array) mxco_stand( $uid ); if ( ! $s || (int) $e->woche > count( $s ) ) { wp_send_json_error( 'Diese Woche ist für dich noch nicht geöffnet. Antworten kannst du, sobald du dort bist.' ); }
			$wpdb->insert( $ta, array( 'eintrag_id' => $pid, 'user_id' => $uid, 'text' => $t, 'datum' => $jetzt ) );
			if ( function_exists( 'mxco_antwort_mail' ) ) { mxco_antwort_mail( (int) $e->user_id, $uid, 'w' . $pid, $t, mxax_url() . '#e' . $pid ); }
		}
		if ( ! (int) $wpdb->insert_id ) { wp_send_json_error( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ); }
		$fertig( $key );
	}
	if ( 'bearb' === $do && 'a' === $art && $mine ) {
		$t = mxtk_text( 2000 ); if ( '' === $t ) { wp_send_json_error( $leer ); }
		$nt = sanitize_key( $_POST['thema'] ?? '' ); $d = array( 'text' => $t, 'bearbeitet' => $jetzt ); if ( isset( mxax_themen()[ $nt ] ) ) { $d['thema'] = $nt; }
		$wpdb->update( mxax_t( 'post' ), $d, array( 'id' => $pid ) );
		$fertig( $key, array( 'msg' => 'Gespeichert.', 'thema' => $d['thema'] ?? (string) $e->thema ) );
	}
	if ( 'abearb' === $do && 'a' === $art && $id ) {
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id, post_id FROM ' . mxax_t( 'antw' ) . ' WHERE id=%d AND geloescht IS NULL', $id ) ); $t = mxtk_text( 1000 );
		if ( $r && (int) $r->user_id === $uid && (int) $r->post_id === $pid ) {
			if ( '' === $t ) { wp_send_json_error( $leer ); }
			$wpdb->update( mxax_t( 'antw' ), array( 'text' => $t, 'bearbeitet' => $jetzt ), array( 'id' => $id ) ); $fertig( $key, array( 'msg' => 'Gespeichert.' ) );
		}
		$fertig( $key );
	}
	if ( 'aloeschen' === $do && $id ) {
		if ( 'a' === $art ) {
			$r = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id, post_id FROM ' . mxax_t( 'antw' ) . ' WHERE id=%d', $id ) );
			if ( $r && (int) $r->post_id === $pid && ( $admin || (int) $r->user_id === $uid ) ) { $wpdb->update( mxax_t( 'antw' ), array( 'geloescht' => $jetzt ), array( 'id' => $id ) ); $fertig( $key, array( 'msg' => 'Antwort gelöscht.' ) ); }
		} else {
			$r = $wpdb->get_row( $wpdb->prepare( "SELECT user_id, eintrag_id FROM $ta WHERE id=%d", $id ) );
			if ( $r && (int) $r->eintrag_id === $pid && ( $admin || $mine || (int) $r->user_id === $uid ) ) { $wpdb->delete( $ta, array( 'id' => $id ) ); $fertig( $key, array( 'msg' => 'Antwort gelöscht.' ) ); }
		}
		$fertig( $key );
	}
	if ( 'loeschen' === $do ) {
		if ( 'a' === $art && ( $mine || $admin ) ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => $jetzt ), array( 'id' => $pid ) ); $fertig( $key, array( 'msg' => 'Gelöscht. Falls das ein Versehen war, kann die Administratorin es 30 Tage lang wiederherstellen.' ) ); }
		if ( 'w' === $art && $mine ) { $wpdb->delete( $ta, array( 'eintrag_id' => $pid ) ); $wpdb->delete( $te, array( 'id' => $pid ) ); $fertig( $key, array( 'msg' => 'Gelöscht.' ) ); }
		$fertig( $key );
	}
	if ( 'teilen' === $do && 'w' === $art && $mine ) { $wpdb->update( $te, array( 'geteilt' => 0 ), array( 'id' => $pid ) ); $fertig( $key, array( 'msg' => 'Der Eintrag ist wieder privat. Du findest ihn in deinem Journal.' ) ); }
	if ( 'melden' === $do && 'a' === $art && ! $mine ) {
		$wpdb->update( mxax_t( 'post' ), array( 'gemeldet' => 1 ), array( 'id' => $pid ) );
		if ( ! get_transient( 'mxax_mail' ) ) { set_transient( 'mxax_mail', 1, HOUR_IN_SECONDS ); wp_mail( get_option( 'admin_email' ), 'Beitrag im Austausch gemeldet', "Ein Mitglied hat einen Beitrag im Austausch gemeldet:\n" . mxax_url() . '#p' . $pid ); }
		$fertig( $key, array( 'msg' => 'Danke, wir schauen uns den Beitrag an.' ) );
	}
	if ( 'frei' === $do && 'a' === $art && $admin ) { $wpdb->update( mxax_t( 'post' ), array( 'gemeldet' => 0 ), array( 'id' => $pid ) ); $fertig( $key, array( 'msg' => 'Meldung aufgehoben.' ) ); }
	$fertig( $key );
} );
