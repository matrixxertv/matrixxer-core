<?php
/**
 * Stress-Training (Reiter "Stress" in Relax). Prefix mxst_
 * Ablauf: Start mit Ziel, Check Frage für Frage, persönlicher 4-Wochen-Plan aus einer Übungs-Bibliothek (data/stress-bibliothek.php),
 * Tagesansicht mit drei Blöcken (Morgens, Tagsüber, Abends), Stress-Notbremse, Anbindung an den Atem-Wochenplan (mxat_plan) und "Heute für dich".
 * Der Plan wird von einer festen Regel aus der Bibliothek gewählt. Die KI schreibt nur das persönliche Ziel (mit festem Ersatztext).
 * Zuerst nur für die Administratorin sichtbar.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__ ) . '/data/stress-bibliothek.php';

function mxst_sichtbar() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
function mxst_daten( $uid ) { $d = get_user_meta( $uid, 'mxst', true ); return is_array( $d ) ? $d : array(); }
function mxst_speichern( $uid, $d ) { update_user_meta( $uid, 'mxst', $d ); }
function mxst_kurz( $t, $n ) { $t = trim( wp_strip_all_tags( (string) $t ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxst_heute() { return wp_date( 'Y-m-d' ); }
function mxst_plan_ok( $d ) { return ! empty( $d['plan']['t'] ) && 2 === (int) ( $d['plan']['v'] ?? 0 ) && ! empty( $d['start_d'] ); }
function mxst_atem_url() { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ); }
function mxst_url() { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'stress' ) ); }
// Plan-Woche (1 = erste Woche) und Wochentag (1 = Montag) für ein Datum (Y-m-d), unabhängig von der Zeitzone
function mxst_woche_nr( $d, $datum = null ) { if ( empty( $d['start_d'] ) ) { return 0; } $datum = $datum ?: mxst_heute(); return 1 + (int) floor( ( strtotime( $datum . ' 12:00:00 UTC' ) - strtotime( $d['start_d'] . ' 12:00:00 UTC' ) ) / WEEK_IN_SECONDS ); }
function mxst_dow( $datum ) { return (int) gmdate( 'N', strtotime( $datum . ' 12:00:00 UTC' ) ); }

// ---------------------------------------------------------------------------
// Profil und Planregel
// ---------------------------------------------------------------------------
function mxst_tags( $f ) { $t = array(); foreach ( array( 'q1', 'q3', 'q4' ) as $k ) { foreach ( (array) ( $f[ $k ] ?? array() ) as $v ) { $t[ $v ] = 1; } } return $t; }
function mxst_profil( $f ) {
	$tags = mxst_tags( $f ); $pref = array_flip( (array) ( $f['q7'] ?? array() ) ); $minuten = (int) ( ( (array) ( $f['q6'] ?? array() ) )[0] ?? 10 ); $tier = 5 >= $minuten ? 0 : ( 10 >= $minuten ? 1 : ( 20 >= $minuten ? 2 : 3 ) );
	$w = array( 'k' => 1.0, 'm' => 1.0, 'e' => 1.0, 's' => 1.0, 'r' => 1.0, 'h' => 0.4 );
	$map = array( 'herz' => 'k', 'atem' => 'k', 'verspannt' => 'k', 'magen' => 'k', 'kopf' => 'k', 'erschoepft' => 'r', 'schlaf' => 'r', 'reiz' => 'r', 'reizbar' => 'e', 'wut' => 'e', 'traurig' => 'e', 'rueckzug' => 'e', 'funktion' => 'e', 'unruhe' => 'm', 'blockiert' => 'm', 'gruebeln' => 'm', 'sorgen' => 'm', 'anspruch' => 's', 'zeitdruck' => 'm', 'viel' => 'm', 'konflikt' => 'e', 'erwartung' => 's' );
	foreach ( $tags as $t => $_ ) { if ( isset( $map[ $t ] ) ) { $w[ $map[ $t ] ] += 0.7; } }
	if ( isset( $pref['bewegung'] ) || isset( $pref['powermoves'] ) ) { $w['k'] += 0.5; }
	if ( isset( $pref['alltag'] ) ) { $w['m'] += 0.4; $w['s'] += 0.3; }
	return array( 'tags' => $tags, 'pref' => $pref, 'tier' => $tier, 'w' => $w, 'umfeld' => (string) ( ( (array) ( $f['q5'] ?? array() ) )[0] ?? 'gemischt' ), 'nachts' => in_array( 'nachts', (array) ( $f['q2'] ?? array() ), true ) );
}
function mxst_erlaubt( $id, $x, $p ) {
	$art = $x[8]; $pf = $p['pref'];
	if ( 'pm' === $art ) { return isset( $pf['powermoves'] ) || isset( $pf['bewegung'] ); }
	if ( 'med' === $art ) { return isset( $pf['meditation'] ); }
	if ( 'log' === $art ) { return isset( $pf['schreiben'] ); }
	if ( 'satz' === $art ) { return false; }
	if ( in_array( $id, array( 'gehen', 'muskeln', 'kalt' ), true ) && ! isset( $pf['bewegung'] ) && ! isset( $pf['alltag'] ) ) { return false; }
	return true;
}
function mxst_punkte( $id, $x, $p, $w, $blk, $benutzt ) {
	$s = $p['w'][ $x[0] ] ?? 1; foreach ( $x[5] as $t ) { if ( isset( $p['tags'][ $t ] ) ) { $s += 2; } }
	if ( $x[6] === $w ) { $s += 0.5; }
	if ( 't' === $blk && 'buero' === $p['umfeld'] ) { $s += $x[9] ? 1.5 : -2; }
	if ( isset( $p['pref']['schreiben'] ) && in_array( $id, array( 'dump', 'dank', 'grueb', 'sorgen_sort' ), true ) ) { $s += 0.6; }
	$s -= 2.5 * (int) ( $benutzt[ $id ] ?? 0 );
	return $s;
}
// Wählt eine Übung: passend zu Tageszeit und Woche, höchstens $max Minuten, mit leichter Abwechslung pro Tag
function mxst_waehle( $p, $w, $d, $blk, $max, &$benutzt, $nicht = array(), $art = null ) {
	$best = ''; $bs = -999;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( in_array( $id, $nicht, true ) || ! in_array( $blk, $x[4], true ) || $x[6] > $w || $x[3] > $max || ! mxst_erlaubt( $id, $x, $p ) ) { continue; }
		if ( null !== $art ? $x[8] !== $art : ( 'pm' === $x[8] || 'med' === $x[8] || 'log' === $x[8] ) ) { continue; }
		if ( null === $art && 'h' === $x[0] ) { continue; }
		$s = mxst_punkte( $id, $x, $p, $w, $blk, $benutzt ) + ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		if ( $s > $bs ) { $bs = $s; $best = $id; }
	}
	if ( '' !== $best ) { $benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1; }
	return $best;
}
function mxst_waehle_h( $p, $w, $d, $blk, &$benutzt ) {
	$best = ''; $bs = -999;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( 'h' !== $x[0] || $x[6] > $w || ! in_array( $blk, $x[4], true ) ) { continue; }
		$s = mxst_punkte( $id, $x, $p, $w, $blk, $benutzt ) + ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100; if ( $s > $bs ) { $bs = $s; $best = $id; }
	}
	if ( '' !== $best ) { $benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1; }
	return $best;
}
function mxst_plan_bauen( $f, $ziel_ki = '' ) {
	$p = mxst_profil( $f ); $t0 = $p['tier']; $plan = array( 'v' => 2, 't' => array() ); $pmw = array( 1 => 2, 2 => 3, 3 => 4, 4 => 4 );
	for ( $w = 1; $w <= 4; $w++ ) {
		$tier = max( 0, min( 3, 1 === $w ? $t0 - 1 : $t0 ) ); $benutzt = array();
		for ( $d = 1; $d <= 7; $d++ ) {
			$m = array( 'satz_m' ); $t = array(); $a = array(); $heute = array();
			if ( $tier >= 1 ) { $x = mxst_waehle( $p, $w, $d, 'm', $tier >= 2 ? 5 : 3, $benutzt, $heute ); if ( $x ) { $m[] = $x; $heute[] = $x; } }
			if ( $tier >= 3 ) { $x = mxst_waehle( $p, $w, $d, 'm', 5, $benutzt, $heute ); if ( $x ) { $m[] = $x; $heute[] = $x; } }
			if ( isset( $p['pref']['powermoves'] ) || isset( $p['pref']['bewegung'] ) ) { $x = mxst_waehle( $p, $w, $d, 't', 1, $benutzt, array(), 'pm' ); if ( $x ) { $t[] = 'pm:' . $x; } }
			if ( $tier >= 2 ) { $x = mxst_waehle( $p, $w, $d, 't', 5, $benutzt, $heute ); if ( $x ) { $t[] = $x; $heute[] = $x; } }
			if ( $w >= 2 && $tier >= 1 && in_array( $d, 2 === $w ? array( 3, 6 ) : array( 2, 4, 6 ), true ) ) { $x = mxst_waehle_h( $p, $w, $d, 't', $benutzt ); if ( ! $x ) { $x = mxst_waehle_h( $p, $w, $d, 'm', $benutzt ); } if ( $x && ! in_array( $x, $heute, true ) ) { $t[] = $x; $heute[] = $x; } }
			if ( $tier >= 2 ) { $a[] = 'satz_a'; }
			$x = mxst_waehle( $p, $w, $d, 'a', $tier >= 2 ? 10 : 5, $benutzt, $heute ); if ( $x ) { $a[] = $x; $heute[] = $x; }
			if ( $tier >= 3 ) { $x = mxst_waehle( $p, $w, $d, 'a', 5, $benutzt, $heute ); if ( $x ) { $a[] = $x; $heute[] = $x; } }
			if ( isset( $p['pref']['meditation'] ) && $tier >= 1 && in_array( $d, $w >= 2 ? array( 1, 3, 5, 7 ) : array( 1, 3, 5 ), true ) ) { $a[] = ( $w >= 2 && $tier >= 2 ) ? 'med10' : 'med5'; }
			if ( isset( $p['pref']['schreiben'] ) && in_array( $d, array( 2, 5, 7 ), true ) && ! in_array( 'log', $heute, true ) ) { $a[] = 'log'; }
			$plan['t'][ $w ][ $d ] = array( 'm' => $m, 't' => $t, 'a' => $a );
		}
	}
	$s = mxsb_saeulen(); $rang = $p['w']; arsort( $rang ); $sw = array(); foreach ( array_slice( array_keys( $rang ), 0, 3 ) as $k ) { $sw[] = $s[ $k ][1] . ' ' . $s[ $k ][0]; }
	$ausl = array(); $q1 = mxsb_fragen()['q1'][2]; foreach ( (array) ( $f['q1'] ?? array() ) as $v ) { if ( isset( $q1[ $v ] ) ) { $ausl[] = trim( preg_replace( '/^[^\p{L}]+/u', '', $q1[ $v ] ) ); } }
	$plan['ziel'] = '' !== $ziel_ki ? $ziel_ki : 'In 4 Wochen erkennst du Stress früher, findest schneller zurück zur Ruhe und bleibst auch unter Druck handlungsfähig.' . ( $ausl ? ' Dein Plan setzt bei „' . $ausl[0] . '“ an.' : '' );
	$plan['sw'] = $sw;
	return $plan;
}
function mxst_ziel_ki( $f ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return ''; }
	$tx = array(); foreach ( mxsb_fragen() as $k => $q ) { $l = array(); foreach ( (array) ( $f[ $k ] ?? array() ) as $v ) { if ( isset( $q[2][ $v ] ) ) { $l[] = trim( preg_replace( '/^[^\p{L}\d]+/u', '', $q[2][ $v ] ) ); } } $tx[] = $q[0] . ' ' . ( $l ? implode( ' | ', $l ) : '-' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 90 ); }
	list( $ok, $t ) = mxw_claude( 'Du schreibst für eine Person ein persönliches Ziel für ihr 4-Wochen-Stress-Training, in genau 2 kurzen Sätzen, auf Deutsch, per Du, warm und klar, im Ton von Nicki & Jonathan (Matrixxer: Bewusstsein, Beobachter-Haltung, Atmen). Keine Diagnosen, keine Heilversprechen, keine Warnhinweise, keine Aufzählung. Antworte NUR mit den 2 Sätzen.', array( array( 'role' => 'user', 'content' => implode( "\n", $tx ) ) ), 300, 'stress' );
	if ( ! $ok ) { return ''; }
	$t = mxst_kurz( $t, 400 ); return strlen( $t ) > 40 ? $t : '';
}

// ---------------------------------------------------------------------------
// Atem-Wochenplan: eine Quelle (mxat_plan). Vorschlag aus dem Profil, nie ungefragt überschreiben.
// ---------------------------------------------------------------------------
function mxst_atem_vorschlag( $f, $w ) {
	if ( ! function_exists( 'mxat_prog' ) || ! in_array( 'atmen', (array) ( $f['q7'] ?? array() ), true ) ) { return array(); }
	$pr = mxat_prog(); $p = mxst_profil( $f ); $tags = $p['tags']; $n = max( 1, min( 3, $p['tier'] + ( 1 === $w ? 0 : 1 ) ) );
	$abend = ( ! empty( $tags['schlaf'] ) || $p['nachts'] || ! empty( $tags['unruhe'] ) ) && $w >= 2 ? 's483' : ( $w >= 3 ? 'herz' : 's46' );
	$mittag = $w >= 3 ? 'resi' : 'sofort'; $morgen = ! empty( $tags['erschoepft'] ) ? 'aktiv' : ( $w >= 2 ? 'herz' : 's46' );
	$slots = array( 'a' => array( $abend, range( 1, 7 ) ), 'mi' => array( $mittag, 1 === $w ? array( 1, 3, 5 ) : range( 1, 7 ) ), 'm' => array( $morgen, 2 === $w ? range( 1, 5 ) : range( 1, 7 ) ) );
	$plan = array(); foreach ( array_slice( array_keys( $slots ), 0, $n ) as $sl ) { list( $k, $tage ) = $slots[ $sl ]; if ( ! isset( $pr[ $k ] ) ) { continue; } foreach ( $tage as $dd ) { $plan[ $dd ][ $sl ] = $k; } }
	return $plan;
}
function mxst_atem_text( $plan ) {
	if ( ! $plan ) { return ''; } $pr = function_exists( 'mxat_prog' ) ? mxat_prog() : array(); $o = array(); $sl = function_exists( 'mxat_slots' ) ? mxat_slots() : array( 'm' => 'Morgens', 'mi' => 'Mittags', 'a' => 'Abends' ); $z = array();
	foreach ( $plan as $dd => $s ) { foreach ( $s as $k => $v ) { $z[ $k ][ $v ] = ( $z[ $k ][ $v ] ?? 0 ) + 1; } }
	foreach ( $sl as $k => $nm ) { foreach ( (array) ( $z[ $k ] ?? array() ) as $v => $c ) { $o[] = $nm . ': ' . ( $pr[ $v ][0] ?? $v ) . ( 7 === $c ? ', täglich' : ', ' . $c . ' Tage' ); } }
	return implode( ' · ', $o );
}
function mxst_atem_slots( $uid, $dow ) {
	if ( ! function_exists( 'mxat_plan' ) || ! function_exists( 'mxat_prog' ) ) { return array(); }
	$pl = mxat_plan( $uid ); $pr = mxat_prog(); $o = array();
	foreach ( (array) ( $pl[ $dow ] ?? array() ) as $sl => $k ) { if ( isset( $pr[ $k ] ) ) { $o[ $sl ] = $k; } }
	return $o;
}

// ---------------------------------------------------------------------------
// Tag: Zeilen, Erledigt-Stand
// ---------------------------------------------------------------------------
function mxst_auto( $uid, $datum ) {
	global $wpdb; $r = array( 'med' => false, 'log' => false, 'atem' => array() );
	if ( function_exists( 'mxz_t' ) ) {
		$t = mxz_t();
		$r['med'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id=%d AND zaehler='meditation' AND tag=%s", $uid, $datum ) ) > 0;
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT notiz FROM $t WHERE user_id=%d AND zaehler='atem' AND tag=%s", $uid, $datum ) ) as $n ) { $r['atem'][ $n ] = ( $r['atem'][ $n ] ?? 0 ) + 1; }
	}
	if ( function_exists( 'mxtb_eintraege' ) && get_current_user_id() === (int) $uid ) { $e = mxtb_eintraege(); $x = $e[ $datum ] ?? null; $r['log'] = is_array( $x ) && '' !== trim( (string) ( $x['tx'] ?? '' ) ); }
	return $r;
}
function mxst_satz( $d, $art, $datum ) {
	$tags = mxst_tags( (array) ( $d['f'] ?? array() ) ); $max = -1; $c = array();
	foreach ( mxsb_saetze() as $s ) { if ( $s[2] !== $art ) { continue; } $n = 0; foreach ( $s[1] as $t ) { if ( isset( $tags[ $t ] ) ) { $n++; } } if ( $n > $max ) { $max = $n; $c = array(); } if ( $n === $max ) { $c[] = $s[0]; } }
	return $c ? $c[ crc32( $datum . $art ) % count( $c ) ] : '';
}
function mxst_zeilen( $uid, $d, $datum = null ) {
	$datum = $datum ?: mxst_heute(); $ak = max( 1, min( 4, mxst_woche_nr( $d, $datum ) ) ); $dow = mxst_dow( $datum );
	$ids = $d['plan']['t'][ $ak ][ $dow ] ?? array( 'm' => array(), 't' => array(), 'a' => array() ); $bib = mxsb_bib(); $ers = (array) ( $d['ers'][ $datum ] ?? array() ); $erl = (array) ( $d['done'][ $datum ] ?? array() ); $au = mxst_auto( $uid, $datum );
	$bl = array( 'm' => array(), 't' => array(), 'a' => array() ); $sb = array( 'm' => 'm', 'mi' => 't', 'a' => 'a' ); $pr = function_exists( 'mxat_prog' ) ? mxat_prog() : array(); $pmz = array( 1 => 2, 2 => 3, 3 => 4, 4 => 4 );
	foreach ( mxst_atem_slots( $uid, $dow ) as $sl => $k ) {
		$tt = $pr[ $k ][0]; $c = (int) ( $au['atem'][ $tt ] ?? 0 );
		$bl[ $sb[ $sl ] ][] = array( 'key' => $sb[ $sl ] . ':atem:' . $sl, 'typ' => 'atem', 'ex' => array( 'k', 'Atemübung: ' . $tt, '', 0, array(), array(), 1, array(), 'atem', false ), 'ok' => $c > 0, 'link' => mxst_atem_url() );
	}
	foreach ( array( 'm', 't', 'a' ) as $b ) {
		foreach ( (array) $ids[ $b ] as $id0 ) {
			$key = $b . ':' . $id0;
			if ( 0 === strpos( $id0, 'pm:' ) ) {
				$mv = $ers[ $key ] ?? substr( $id0, 3 ); if ( ! isset( $bib[ $mv ] ) ) { continue; } $n = (int) ( $d['pm'][ $datum ] ?? 0 ); $z = $pmz[ $ak ];
				$bl[ $b ][] = array( 'key' => $key, 'typ' => 'pm', 'id' => $mv, 'ex' => $bib[ $mv ], 'ok' => $n >= $z, 'n' => $n, 'ziel' => $z ); continue;
			}
			$id = $ers[ $key ] ?? $id0; if ( ! isset( $bib[ $id ] ) ) { continue; } $x = $bib[ $id ]; $ok = ! empty( $erl[ $key ] ) || ( 'med' === $x[8] && $au['med'] ) || ( 'log' === $x[8] && $au['log'] );
			$link = 'med' === $x[8] ? mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'meditation' ) ) : ( 'log' === $x[8] && function_exists( 'mxtb_url' ) ? mxtb_url() : '' );
			$bl[ $b ][] = array( 'key' => $key, 'typ' => $x[8], 'id' => $id, 'ex' => $x, 'ok' => $ok, 'link' => $link, 'satz' => 'satz' === $x[8] ? mxst_satz( $d, 'satz_a' === $id ? 'a' : 'm', $datum ) : '' );
		}
	}
	$soll = 0; $ist = 0; foreach ( $bl as $z ) { foreach ( $z as $r ) { $soll++; if ( $r['ok'] ) { $ist++; } } }
	return array( 'ak' => $ak, 'dow' => $dow, 'bl' => $bl, 'soll' => $soll, 'ist' => $ist );
}
// "Heute für dich": Stand des Tages
add_filter( 'mxht_items', function ( $o, $uid ) {
	if ( ! mxst_sichtbar() || get_current_user_id() !== (int) $uid ) { return $o; }
	$d = mxst_daten( $uid ); if ( ! mxst_plan_ok( $d ) ) { return $o; }
	$z = mxst_zeilen( $uid, $d ); if ( ! $z['soll'] ) { return $o; }
	$g = 'Stress-Training'; $tt = 'Stress-Training: heutige Übungen';
	$o[] = array( 'g' => $g, 't' => $tt, 'ok' => $z['ist'] >= $z['soll'], 'u' => mxst_url(), 'k' => '', 'sid' => 'st_heute', 'key' => substr( md5( $g . '|' . $tt ), 0, 10 ), 'man' => false );
	return $o;
}, 25, 2 );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxst_css() {
	return <<<'HTML'
<style>
#mxst [hidden]{display:none!important}
#mxst .mxst-card{background:#fff;border:1px solid #e3ddf7;border-radius:18px;padding:16px;margin:0 0 14px}
#mxst h3{margin:0 0 8px}
#mxst .mxst-hero{background:linear-gradient(135deg,#2a1670,#5b34d1);color:#fff;border:0}
#mxst .mxst-hero *{color:#fff!important}
#mxst .mxst-hero h3{font-size:20px}
#mxst .mxst-schritte{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:14px 0}
#mxst .mxst-schritte div{background:rgba(255,255,255,.14);border-radius:14px;padding:12px 6px;text-align:center;font-size:13px;line-height:1.3}
#mxst .mxst-schritte b{display:block;font-size:26px;margin-bottom:4px}
#mxst .mxst-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:54px;padding:10px 16px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;font-weight:800;font-size:17px;cursor:pointer;text-decoration:none!important;box-sizing:border-box}
#mxst .mxst-hero .mxst-btn{background:#fff;color:#2a1670!important}
#mxst .mxst-btn.zw{background:#f1ecff;color:#4b2fd0!important}
#mxst .mxst-btn[disabled]{opacity:.55}
#mxst .mxst-nav{display:grid;grid-template-columns:1fr 2fr;gap:10px;margin-top:14px}
#mxst .mxst-pb{height:8px;border-radius:99px;background:#e8e2fb;overflow:hidden;margin:6px 0 10px}
#mxst .mxst-pb i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#c9a13a);border-radius:99px}
#mxst .mxst-pl{font-size:13px;font-weight:700;color:#5b34d1;margin:0}
#mxst .mxst-q h3{font-size:19px;margin:6px 0 12px}
#mxst label.mxst-o{display:flex;align-items:center;gap:12px;width:100%;min-height:54px;box-sizing:border-box;margin:0 0 8px;padding:10px 14px;border-radius:14px;border:2px solid #d9cffb;background:#fff;font-size:16px;line-height:1.3;cursor:pointer}
#mxst label.mxst-o:has(input:checked){border-color:#7c4dff;background:#f1ecff;font-weight:700}
#mxst label.mxst-o input{flex:0 0 22px;width:22px;height:22px;margin:0}
#mxst .mxst-sl{width:100%;margin:10px 0}
#mxst .mxst-grosz{font-size:42px;font-weight:800;color:#5b34d1;text-align:center;margin:6px 0}
#mxst .mxst-kopf small{display:block;opacity:.9}
#mxst .mxst-satz{display:block;margin:10px 0;padding:10px 14px;border-radius:14px;background:rgba(255,255,255,.16);font-style:italic;font-size:16px}
#mxst .mxst-woche{display:flex;justify-content:space-between;gap:4px;margin:12px 0 0}
#mxst .mxst-woche span{flex:1;text-align:center;font-size:12px}
#mxst .mxst-woche i{display:block;width:26px;height:26px;margin:0 auto 3px;border-radius:50%;border:2px solid rgba(255,255,255,.5);box-sizing:border-box}
#mxst .mxst-woche .v i{background:#fff}
#mxst .mxst-woche .t i{background:rgba(255,255,255,.45)}
#mxst .mxst-woche .h i{border-color:#ffd97a;border-width:3px}
#mxst .mxst-blk{padding:0;overflow:hidden}
#mxst .mxst-bk{display:flex;justify-content:space-between;align-items:center;padding:11px 16px;color:#fff;font-weight:800;font-size:16px}
#mxst .mxst-bk em{font-style:normal;font-size:12px;background:rgba(255,255,255,.28);padding:3px 10px;border-radius:99px}
#mxst .mxst-bk.m{background:linear-gradient(135deg,#e8a33a,#d9710f)}
#mxst .mxst-bk.t{background:linear-gradient(135deg,#3f8ee8,#2f6fd1)}
#mxst .mxst-bk.a{background:linear-gradient(135deg,#4b2fd0,#26307a)}
#mxst .mxst-z{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border-top:1px solid #efeaff}
#mxst .mxst-z.ok{background:#eefaf1}
#mxst .mxst-ic{flex:0 0 44px;height:44px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px}
#mxst .mxst-zb{flex:1;min-width:0}
#mxst .mxst-zb b{display:block;font-size:16px;line-height:1.25}
#mxst .mxst-zb small{display:block;color:#6b6b80;margin:2px 0 4px}
#mxst .mxst-zb details{margin:4px 0}
#mxst .mxst-zb summary{cursor:pointer;color:#5b34d1;font-weight:700;font-size:14px}
#mxst .mxst-zb ol{margin:6px 0 4px 20px;padding:0;font-size:14px;line-height:1.45}
#mxst .mxst-q2{display:block;margin:6px 0;padding:8px 12px;border-radius:12px;background:#f6f2ff;font-style:italic}
#mxst .mxst-za{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
#mxst .mxst-sb{display:inline-flex;align-items:center;min-height:40px;padding:6px 14px;border-radius:99px;border:2px solid #d9cffb;background:#fff;color:#4b2fd0!important;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none!important}
#mxst .mxst-ck{flex:0 0 48px;width:48px;height:48px;border-radius:50%;border:2px solid #b9aaf0;background:#fff;color:#b9aaf0;font-size:22px;font-weight:800;cursor:pointer;padding:0}
#mxst .mxst-z.ok .mxst-ck{background:#1a7a3d;border-color:#1a7a3d;color:#fff}
#mxst .mxst-pl2{flex:0 0 auto;display:flex;flex-direction:column;align-items:center;gap:6px}
#mxst .mxst-pl2 b{font-size:14px}
#mxst .mxst-nb summary{list-style:none;cursor:pointer;font-weight:800;font-size:17px;color:#a02020;display:flex;align-items:center;gap:8px;min-height:44px}
#mxst .mxst-nbk{margin:10px 0;padding:12px 14px;border-radius:14px;background:#fff4f4;border:1px solid #f3caca}
#mxst .mxst-nbk b{display:block;margin-bottom:2px}
#mxst .mxst-bars{display:flex;gap:8px;align-items:flex-end;height:70px;margin:10px 0}
#mxst .mxst-bars div{flex:1;text-align:center;font-size:12px}
#mxst .mxst-bars i{display:block;margin:0 auto 3px;width:70%;background:#7c4dff;border-radius:6px 6px 0 0;min-height:4px}
#mxst .mxst-gut{color:#1a7a3d;font-weight:800}
#mxst .mxst-schl{color:#a02020;font-weight:800}
#mxst .mxst-m2{font-size:13px;color:#6b6b80;margin:6px 0 0}
</style>
HTML;
}
function mxst_intro_html() {
	$h = '<div class="mxst-card mxst-hero"><h3>🧘 Stress-Training</h3><p style="margin:0 0 4px;font-size:17px"><b>In 4 Wochen ruhiger und belastbarer werden.</b></p><p style="margin:0">Mit kleinen Übungen, die in deinen Alltag passen: ein paar Minuten am Tag, Schritt für Schritt.</p>'
		. '<div class="mxst-schritte"><div><b>📝</b>1. Check<br>2 Minuten</div><div><b>🗓</b>2. Dein Plan<br>persönlich für dich</div><div><b>✅</b>3. Täglich<br>kurz abhaken</div></div>'
		. '<button type="button" class="mxst-btn" data-a="start">Los geht’s: Check starten</button></div>';
	return $h;
}
function mxst_form_html() {
	$fr = mxsb_fragen(); $n = count( $fr ) + 1; $i = 0;
	$h = '<div class="mxst-card" id="mxst-form" hidden><p class="mxst-pl">Frage 1 von ' . (int) $n . '</p><div class="mxst-pb"><i style="width:' . (int) round( 100 / $n ) . '%"></i></div>';
	foreach ( $fr as $k => $q ) {
		$h .= '<div class="mxst-q" data-k="' . esc_attr( $k ) . '" data-t="' . esc_attr( $q[1] ) . '"' . ( $i++ ? ' hidden' : '' ) . '><h3>' . esc_html( $q[0] ) . '</h3>' . ( 'm' === $q[1] ? '<p class="mxst-m2" style="margin:-6px 0 10px">Mehrere möglich</p>' : '' );
		foreach ( $q[2] as $v => $t ) { $h .= '<label class="mxst-o"><input type="' . ( 'm' === $q[1] ? 'checkbox' : 'radio' ) . '" name="mxst-' . esc_attr( $k ) . '" class="mxst-f" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"><span>' . esc_html( $t ) . '</span></label>'; }
		$h .= '</div>';
	}
	$h .= '<div class="mxst-q" data-k="s0" data-t="s" hidden><h3>Wie gestresst fühlst du dich im Moment?</h3><div class="mxst-grosz" id="mxst-s0-v">5</div><input type="range" class="mxst-sl" min="1" max="10" step="1" value="5" id="mxst-s0" data-o="mxst-s0-v"><p class="mxst-m2" style="display:flex;justify-content:space-between"><span>1 = ganz ruhig</span><span>10 = sehr gestresst</span></p></div>'
		. '<p class="mxst-m2" id="mxst-m"></p><div class="mxst-nav"><button type="button" class="mxst-btn zw" data-a="zu" style="visibility:hidden">‹ Zurück</button><button type="button" class="mxst-btn" data-a="weiter">Weiter ›</button><button type="button" class="mxst-btn" data-a="plan" hidden>✨ Meinen Plan erstellen</button></div></div>';
	return $h;
}
function mxst_zeile_html( $r, $a ) {
	$S = mxsb_saeulen(); $x = $r['ex']; $s = $S[ $x[0] ] ?? array( '', '•', '#7c4dff', '' ); $typ = $r['typ']; $key = esc_attr( $r['key'] );
	$icon = 'atem' === $typ ? '🌬' : ( 'pm' === $typ ? '⚡' : ( 'med' === $typ ? '🧘' : $s[1] ) ); $farbe = 'atem' === $typ ? '#3b6fd1' : ( 'pm' === $typ ? '#e8590c' : $s[2] );
	$meta = 'atem' === $typ ? 'Aus deinem Atem-Wochenplan' : ( 'pm' === $typ ? '30 Sekunden · ' . esc_html( $s[0] ) : esc_html( $x[2] . ' · ' . $s[0] ) );
	$h = '<div class="mxst-z' . ( $r['ok'] ? ' ok' : '' ) . '"><div class="mxst-ic" style="background:' . esc_attr( $farbe ) . '22">' . $icon . '</div><div class="mxst-zb"><b>' . esc_html( $x[1] ) . '</b><small>' . $meta . '</small>';
	if ( ! empty( $r['satz'] ) ) { $h .= '<span class="mxst-q2">„' . esc_html( $r['satz'] ) . '“</span>'; }
	if ( $x[7] ) { $h .= '<details><summary>So geht’s</summary><ol>'; foreach ( $x[7] as $st ) { $h .= '<li>' . esc_html( $st ) . '</li>'; } $h .= '</ol></details>'; }
	$h .= '<div class="mxst-za">';
	if ( ! empty( $r['link'] ) ) { $h .= '<a class="mxst-sb" href="' . esc_url( $r['link'] ) . '">' . ( 'atem' === $typ ? 'Starten ›' : ( 'med' === $typ ? 'Meditation öffnen ›' : 'Logbuch öffnen ›' ) ) . '</a>'; }
	if ( 'atem' === $typ ) { $h .= '<a class="mxst-sb" href="' . esc_url( $r['link'] ) . '">Plan ändern</a>'; }
	elseif ( in_array( $typ, array( 'u', 'pm' ), true ) ) { $h .= '<button type="button" class="mxst-sb" data-a="swap" data-k="' . $key . '">⟳ Andere</button>'; }
	$h .= '</div></div>';
	if ( 'pm' === $typ ) { $h .= '<div class="mxst-pl2"><button type="button" class="mxst-ck" data-a="pm" data-v="1" aria-label="Einen Powermove eintragen">+1</button><b>' . (int) $r['n'] . ' / ' . (int) $r['ziel'] . '</b>' . ( $r['n'] > 0 ? '<button type="button" class="mxst-sb" style="min-height:32px;padding:2px 10px" data-a="pm" data-v="-1" aria-label="Einen zurücknehmen">−1</button>' : '' ) . '</div>'; }
	else { $h .= '<button type="button" class="mxst-ck" data-a="done" data-k="' . $key . '" aria-label="Erledigt">✓</button>'; }
	return $h . '</div>';
}
function mxst_inner( $uid ) {
	$d = mxst_daten( $uid ); if ( ! mxst_plan_ok( $d ) ) { return mxst_intro_html() . mxst_form_html(); }
	$p = $d['plan']; $heute = mxst_heute(); $nr = mxst_woche_nr( $d ); $z = mxst_zeilen( $uid, $d ); $ak = $z['ak']; $W = mxsb_wochen()[ $ak - 1 ]; $pr = $z['soll'] ? (int) round( 100 * $z['ist'] / $z['soll'] ) : 0;
	$std = (int) wp_date( 'G' ); $jetzt = $std < 11 ? 'm' : ( $std < 17 ? 't' : 'a' );
	// Kopf
	$h = '<div class="mxst-card mxst-hero mxst-kopf"><h3>Woche ' . (int) $ak . ' von 4: ' . esc_html( $W[0] ) . '</h3><p style="margin:0 0 8px">' . esc_html( $W[1] ) . '</p><span class="mxst-satz">„' . esc_html( $W[3] ) . '“</span><p style="margin:0 0 10px"><b>Wochenaufgabe:</b> ' . esc_html( $W[2] ) . '</p>'
		. '<p style="margin:0"><b>Heute: ' . (int) $z['ist'] . ' von ' . (int) $z['soll'] . ' erledigt</b></p><div class="mxst-pb" style="background:rgba(255,255,255,.25)"><i style="width:' . $pr . '%;background:#fff"></i></div>';
	$ds = array( 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' ); $h .= '<div class="mxst-woche">';
	for ( $i = 0; $i < 7; $i++ ) {
		$dt = gmdate( 'Y-m-d', strtotime( $d['start_d'] . ' 12:00:00 UTC' ) + ( ( $ak - 1 ) * 7 + $i ) * DAY_IN_SECONDS ); $dw = mxst_dow( $dt ); $geplant = 0; foreach ( (array) ( $p['t'][ $ak ][ $dw ] ?? array() ) as $l ) { $geplant += count( (array) $l ); }
		$getan = count( (array) ( $d['done'][ $dt ] ?? array() ) ) + ( ( (int) ( $d['pm'][ $dt ] ?? 0 ) ) > 0 ? 1 : 0 ); $k = $dt > $heute ? '' : ( $geplant && $getan >= 0.7 * $geplant ? 'v' : ( $getan > 0 ? 't' : '' ) );
		$h .= '<span class="' . $k . ( $dt === $heute ? ' h' : '' ) . '"><i></i>' . esc_html( $ds[ $dw ] ) . '</span>';
	}
	$h .= '</div></div>';
	if ( $nr > 4 ) { $h .= '<div class="mxst-card"><b>🎉 Die 4 Wochen sind um.</b><p class="mxst-m2" style="margin:4px 0 0">Du kannst mit dem Plan der Woche 4 weitermachen oder unten einen neuen Check starten.</p></div>'; }
	// Atem-Vorschlag
	$vor = mxst_atem_vorschlag( (array) ( $d['f'] ?? array() ), $ak ); $mein = function_exists( 'mxat_plan' ) ? mxat_plan( $uid ) : array(); $ent = $d['atem_ent'][ $ak ] ?? '';
	if ( $vor && ! $ent ) {
		$neu = ! $mein; $aend = $mein && ! empty( $d['atem_von_uns'] ) && (int) $d['atem_von_uns'] < $ak && md5( wp_json_encode( $mein ) ) === ( $d['atem_hash'] ?? '' ) && $vor !== $mein;
		if ( $neu || $aend ) {
			$h .= '<div class="mxst-card"><b>🌬 ' . ( $neu ? 'Atem-Wochenplan vorschlagen' : 'Neuer Atemplan für Woche ' . (int) $ak ) . '</b><p class="mxst-m2" style="margin:6px 0 10px">' . esc_html( mxst_atem_text( $vor ) ) . '</p><div class="mxst-nav" style="grid-template-columns:1fr 1fr"><button type="button" class="mxst-btn" data-a="atem_ok">Übernehmen</button><button type="button" class="mxst-btn zw" data-a="atem_nein">' . ( $neu ? 'Nein danke' : 'Meinen behalten' ) . '</button></div></div>';
		}
	}
	// Drei Blöcke
	$bn = array( 'm' => array( '🌅 Morgens', 'ausrichten' ), 't' => array( '☀️ Tagsüber', 'kleine Impulse' ), 'a' => array( '🌙 Abends', 'runterfahren' ) );
	foreach ( $bn as $b => $nm ) {
		if ( empty( $z['bl'][ $b ] ) ) { continue; }
		$h .= '<div class="mxst-card mxst-blk"><div class="mxst-bk ' . $b . '"><span>' . $nm[0] . ' · ' . $nm[1] . '</span>' . ( $b === $jetzt ? '<em>jetzt</em>' : '' ) . '</div>';
		foreach ( $z['bl'][ $b ] as $r ) { $h .= mxst_zeile_html( $r, $d ); }
		$h .= '</div>';
	}
	// Notbremse
	$h .= '<div class="mxst-card"><details class="mxst-nb"><summary>🆘 Stress-Notbremse: wenn es gerade zu viel ist</summary>';
	$ns = mxst_satz( $d, 'n', $heute ); if ( $ns ) { $h .= '<p class="mxst-q2" style="margin:10px 0">Dein Notfall-Satz: „' . esc_html( $ns ) . '“</p>'; }
	foreach ( mxsb_notbremse() as $n ) { $h .= '<div class="mxst-nbk"><b>' . esc_html( $n[0] ) . ' · ' . esc_html( $n[1] ) . '</b><ol style="margin:6px 0 6px 20px;padding:0;line-height:1.45">'; foreach ( $n[2] as $st ) { $h .= '<li>' . esc_html( $st ) . '</li>'; } $h .= '</ol><a class="mxst-sb" href="' . esc_url( mxst_atem_url() ) . '">Atemübung öffnen ›</a></div>'; }
	$h .= '</details></div>';
	// Wochenbewertung
	$wb = (array) ( $d['wb'] ?? array() ); $start = (int) ( $d['f']['s0'] ?? 5 ); $cur = (int) ( $wb[ $ak ] ?? ( $wb ? end( $wb ) : $start ) );
	$h .= '<div class="mxst-card"><h3>📊 Wie gestresst fühlst du dich diese Woche?</h3><div class="mxst-grosz" id="mxst-w-v">' . $cur . '</div><input type="range" class="mxst-sl" min="1" max="10" step="1" id="mxst-w" value="' . $cur . '" data-o="mxst-w-v"><p class="mxst-m2" style="display:flex;justify-content:space-between;margin:0 0 10px"><span>1 = ganz ruhig</span><span>10 = sehr gestresst</span></p><p class="mxst-m2" id="mxst-m"></p><button type="button" class="mxst-btn" data-a="wb">' . ( isset( $wb[ $ak ] ) ? 'Bewertung ändern' : 'Bewertung speichern' ) . '</button>';
	$vw = array( 'Start' => $start ); foreach ( $wb as $k => $v ) { $vw[ 'W' . $k ] = (int) $v; }
	if ( count( $vw ) > 1 ) {
		$h .= '<div class="mxst-bars">'; foreach ( $vw as $k => $v ) { $h .= '<div><i style="height:' . (int) ( $v * 6 ) . 'px"></i>' . (int) $v . '<br>' . esc_html( $k ) . '</div>'; } $h .= '</div>';
		$l = end( $vw ); $df = $l - $start; $h .= '<p class="mxst-m2">Seit dem Start: <span class="' . ( $df < 0 ? 'mxst-gut' : ( $df > 0 ? 'mxst-schl' : '' ) ) . '">' . ( $df > 0 ? '+' : '' ) . (int) $df . '</span> (weniger ist besser)</p>';
	}
	$h .= '</div><div class="mxst-card"><button type="button" class="mxst-btn zw" data-a="neu">Neuen Stress-Check starten</button></div>';
	return $h;
}
function mxst_js() {
	return <<<'HTML'
<script>(function(){var R=document.getElementById("mxst");if(!R||R.getAttribute("data-js"))return;R.setAttribute("data-js","1");var I=document.getElementById("mxst-in"),sure=0,qi=0;
 function msg(t){var m=document.getElementById("mxst-m");if(m)m.textContent=t||""}
 function ax(f,cb,bt){var x=new FormData();for(var k in f){if(!f.hasOwnProperty(k))continue;if(Array.isArray(f[k])){f[k].forEach(function(v){x.append(k+"[]",v)})}else x.append(k,f[k])}x.append("action","mxst");x.append("_ajax_nonce",R.getAttribute("data-n"));if(bt)bt.disabled=true;
fetch(R.getAttribute("data-u"),{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(bt){bt.disabled=false;if(bt.getAttribute("data-t0"))bt.textContent=bt.getAttribute("data-t0")}if(!j||!j.success){msg((j&&j.data)||"Das hat nicht geklappt. Bitte noch einmal.");return}cb(j.data)}).catch(function(){if(bt){bt.disabled=false;if(bt.getAttribute("data-t0"))bt.textContent=bt.getAttribute("data-t0")}msg("Keine Verbindung. Bitte noch einmal.")})}
 function panels(){return R.querySelectorAll(".mxst-q")}
 function show(i){var q=panels();if(!q.length)return;qi=Math.max(0,Math.min(q.length-1,i));q.forEach(function(p,n){p.hidden=n!==qi});var pb=R.querySelector(".mxst-pb i");if(pb)pb.style.width=Math.round(100*(qi+1)/q.length)+"%";var lb=R.querySelector(".mxst-pl");if(lb)lb.textContent="Frage "+(qi+1)+" von "+q.length;var zu=R.querySelector("[data-a=zu]");if(zu)zu.style.visibility=qi?"visible":"hidden";var w=R.querySelector("[data-a=weiter]");if(w)w.hidden=qi===q.length-1;var pl=R.querySelector("[data-a=plan]");if(pl)pl.hidden=qi!==q.length-1;msg("");try{R.scrollIntoView({block:"start"})}catch(x){}}
 function weiter(){var q=panels()[qi];if(q&&q.getAttribute("data-t")!=="s"&&!q.querySelector(".mxst-f:checked")){msg("Bitte wähle etwas aus.");return}show(qi+1)}
R.addEventListener("input",function(e){var t=e.target;if(t.type==="range"){var o=document.getElementById(t.getAttribute("data-o"));if(o)o.textContent=t.value}});
R.addEventListener("change",function(e){var t=e.target;if(t.type==="radio"&&t.classList.contains("mxst-f")){setTimeout(weiter,220)}});
R.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-a]"):null;if(!b||!R.contains(b))return;var a=b.getAttribute("data-a");
if(a==="start"){var it=R.querySelector(".mxst-hero"),fm=document.getElementById("mxst-form");if(it)it.hidden=true;if(fm)fm.hidden=false;show(0)}
else if(a==="weiter"){weiter()}
else if(a==="zu"){show(qi-1)}
else if(a==="plan"){var f={"do":"plan"};R.querySelectorAll(".mxst-f:checked").forEach(function(c){var k=c.getAttribute("data-k");(f[k]=f[k]||[]).push(c.value)});var s=document.getElementById("mxst-s0");f.s0=s?s.value:5;b.setAttribute("data-t0",b.textContent);b.textContent="Dein Plan wird geschrieben …";ax(f,function(d){I.innerHTML=d.html;try{R.scrollIntoView({block:"start"})}catch(x){}},b)}
else if(a==="done"){ax({"do":"done",k:b.getAttribute("data-k")},function(d){I.innerHTML=d.html},b)}
else if(a==="pm"){ax({"do":"pm",v:b.getAttribute("data-v")},function(d){I.innerHTML=d.html},b)}
else if(a==="swap"){ax({"do":"swap",k:b.getAttribute("data-k")},function(d){I.innerHTML=d.html},b)}
else if(a==="wb"){var w=document.getElementById("mxst-w");ax({"do":"wb",s:w?w.value:5},function(d){I.innerHTML=d.html;msg("Gespeichert.")},b)}
else if(a==="atem_ok"||a==="atem_nein"){ax({"do":a},function(d){I.innerHTML=d.html},b)}
else if(a==="neu"){if(!sure){sure=1;b.textContent="Wirklich neu starten? Der alte Plan wird ersetzt. Nochmal tippen zum Bestätigen.";return}ax({"do":"neu"},function(d){I.innerHTML=d.html;sure=0},b)}
})})();</script>
HTML;
}
function mxst_html( $uid ) {
	if ( ! mxst_sichtbar() ) { return ''; }
	return mxst_css() . '<div id="mxst" data-n="' . esc_attr( wp_create_nonce( 'mxst' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"><div id="mxst-in">' . mxst_inner( $uid ) . '</div></div>' . mxst_js();
}

add_action( 'wp_ajax_mxst', function () {
	check_ajax_referer( 'mxst' ); if ( ! mxst_sichtbar() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $d = mxst_daten( $uid ); $do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); $heute = mxst_heute();
	if ( 'plan' === $do ) {
		$l = (int) get_user_meta( $uid, 'mxst_laeuft', true ); if ( $l && time() - $l < 2 * MINUTE_IN_SECONDS ) { wp_send_json_error( 'Der Plan wird schon geschrieben. Bitte kurz warten.' ); }
		$f = array();
		foreach ( mxsb_fragen() as $k => $q ) { $f[ $k ] = array(); foreach ( (array) ( $_POST[ $k ] ?? array() ) as $v ) { $v = sanitize_text_field( wp_unslash( $v ) ); if ( isset( $q[2][ $v ] ) && ( 'm' === $q[1] || ! $f[ $k ] ) ) { $f[ $k ][] = $v; } } }
		$f['s0'] = max( 1, min( 10, (int) ( $_POST['s0'] ?? 5 ) ) );
		update_user_meta( $uid, 'mxst_laeuft', time() ); $ziel = mxst_ziel_ki( $f ); $plan = mxst_plan_bauen( $f, $ziel ); delete_user_meta( $uid, 'mxst_laeuft' );
		$alt = $d; $d = array( 'f' => $f, 'plan' => $plan, 'start' => time(), 'start_d' => $heute, 'wb' => array(), 'done' => array(), 'pm' => array(), 'ers' => array(), 'atem_ent' => array() );
		if ( ! empty( $alt['frueher'] ) ) { $d['frueher'] = $alt['frueher']; }
		mxst_speichern( $uid, $d );
	} elseif ( ! mxst_plan_ok( $d ) ) {
		wp_send_json_success( array( 'html' => mxst_inner( $uid ) ) );
	} elseif ( 'done' === $do ) {
		$k = (string) wp_unslash( $_POST['k'] ?? '' ); if ( preg_match( '/^[mta]:[a-z0-9_:]{1,40}$/', $k ) ) {
			$l = (array) ( $d['done'][ $heute ] ?? array() ); if ( isset( $l[ $k ] ) ) { unset( $l[ $k ] ); } else { $l[ $k ] = 1; }
			$d['done'][ $heute ] = $l; $d['done'] = array_slice( (array) $d['done'], -40, null, true ); mxst_speichern( $uid, $d );
		}
	} elseif ( 'pm' === $do ) {
		$v = (int) ( $_POST['v'] ?? 1 ) < 0 ? -1 : 1; $d['pm'][ $heute ] = max( 0, min( 20, (int) ( $d['pm'][ $heute ] ?? 0 ) + $v ) ); $d['pm'] = array_slice( (array) $d['pm'], -40, null, true ); mxst_speichern( $uid, $d );
	} elseif ( 'swap' === $do ) {
		$k = (string) wp_unslash( $_POST['k'] ?? '' );
		if ( preg_match( '/^([mta]):([a-z0-9_:]{1,40})$/', $k, $mm ) ) {
			$z = mxst_zeilen( $uid, $d ); $blk = $mm[1]; $p = mxst_profil( (array) ( $d['f'] ?? array() ) ); $bib = mxsb_bib(); $nicht = array(); $akt = '';
			foreach ( $z['bl'][ $blk ] as $r ) { if ( ! empty( $r['id'] ) ) { $nicht[] = $r['id']; if ( $r['key'] === $k ) { $akt = $r['id']; } } }
			if ( '' !== $akt ) {
				$art = 'pm' === $bib[ $akt ][8] ? 'pm' : null; $maxmin = max( 3, (int) ceil( $bib[ $akt ][3] ) + 2 ); $be = array(); $neu = mxst_waehle( $p, $z['ak'], (int) gmdate( 'z' ) + (int) wp_date( 'G' ), $blk, 'pm' === $art ? 1 : $maxmin, $be, $nicht, $art );
				if ( '' !== $neu ) { $d['ers'][ $heute ][ $k ] = $neu; $d['ers'] = array_slice( (array) $d['ers'], -10, null, true ); unset( $d['done'][ $heute ][ $k ] ); mxst_speichern( $uid, $d ); }
			}
		}
	} elseif ( 'wb' === $do ) {
		$ak = max( 1, mxst_woche_nr( $d ) ); $d['wb'][ min( $ak, 4 ) ] = max( 1, min( 10, (int) ( $_POST['s'] ?? 5 ) ) ); ksort( $d['wb'] ); mxst_speichern( $uid, $d );
	} elseif ( 'atem_ok' === $do || 'atem_nein' === $do ) {
		$ak = max( 1, min( 4, mxst_woche_nr( $d ) ) );
		if ( 'atem_ok' === $do ) { $vor = mxst_atem_vorschlag( (array) ( $d['f'] ?? array() ), $ak ); if ( $vor ) { update_user_meta( $uid, 'mxat_plan', $vor ); $d['atem_von_uns'] = $ak; $d['atem_hash'] = md5( wp_json_encode( mxat_plan( $uid ) ) ); } }
		$d['atem_ent'][ $ak ] = 'atem_ok' === $do ? 'ok' : 'nein'; mxst_speichern( $uid, $d );
	} elseif ( 'neu' === $do ) {
		$alt = $d; $d = array( 'frueher' => (array) ( $alt['frueher'] ?? array() ) ); if ( ! empty( $alt['plan'] ) ) { $d['frueher'][] = array( 'start' => (int) ( $alt['start'] ?? 0 ), 'ziel' => (string) ( $alt['plan']['ziel'] ?? '' ), 'wb' => (array) ( $alt['wb'] ?? array() ) ); } mxst_speichern( $uid, $d );
	}
	wp_send_json_success( array( 'html' => mxst_inner( $uid ) ) );
} );
