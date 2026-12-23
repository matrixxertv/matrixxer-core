<?php
/**
 * Schlaf zentral (seit 1.1001.0)
 * Schlafdauer und Erholung einer Nacht gibt es nur einmal. Maßgeblich ist das Logbuch (ko_dauer, ko_schlaf); Mein Tag (mxmr_d) und die
 * Nacht-Einträge im Traumtagebuch (sl_dauer, sl_erholt) werden bei jeder Änderung angeglichen. Die letzte Änderung zählt, für jeden Tag.
 * Leere Felder löschen nichts; nur wer einen Wert ausdrücklich wegnimmt, entfernt ihn überall. Mittagsschlaf hat seine eigenen Angaben.
 * Auch die Klartraum-Angaben „Unter 6 Stunden geschlafen“ und „Nachts wach geworden“ richten sich danach.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxsz_ok( $uid ) { return $uid && get_current_user_id() === (int) $uid && function_exists( 'mxtb_eintraege' ) && function_exists( 'mxmr_logbuch' ) && function_exists( 'mxmr_dauer' ); }
// Logbuch-Text => Schlüssel im Traumtagebuch; $merk löst die beiden groben Angaben von früher auf („Unter 4 Stunden“, „Über 8 Stunden“)
function mxsz_key( $text, $merk = '' ) {
	$text = trim( (string) ( is_array( $text ) ? reset( $text ) : $text ) ); if ( '' === $text ) { return ''; }
	foreach ( array_keys( mxmr_dauer() ) as $k ) { if ( mxmr_dauer_logbuch( $k ) === $text ) { return (string) $k; } }
	$alt = array( 'Unter 4 Stunden' => array( 'u3', '3' ), 'Über 8 Stunden' => array( '8', '9', 'u10' ) );
	return isset( $alt[ $text ] ) && in_array( (string) $merk, $alt[ $text ], true ) ? (string) $merk : '';
}
// Der eine Stand einer Nacht: dauer (Schlüssel oder ''), erholt (0 bis 5), text (was im Logbuch steht)
function mxsz_stand( $uid, $tag, $e = null, $m = null ) {
	$e = null === $e ? mxtb_eintraege() : $e; $m = null === $m ? mxmr_meta( $uid ) : $m; $f = (array) ( $e[ $tag ]['f'] ?? array() ); $sl = (array) ( $m[ $tag ]['sl'] ?? array() );
	$t = $f['ko_dauer'] ?? ''; $t = trim( (string) ( is_array( $t ) ? reset( $t ) : $t ) );
	return array( 'dauer' => mxsz_key( $t, (string) ( $sl['dauer'] ?? '' ) ), 'erholt' => max( 0, min( 5, (int) ( is_scalar( $f['ko_schlaf'] ?? 0 ) ? ( $f['ko_schlaf'] ?? 0 ) : 0 ) ) ), 'text' => $t );
}
// Vorbelegung fürs Traum-Formular: Tag => array( Dauer, Erholung )
function mxsz_karte( $uid, $tage = 120 ) {
	if ( ! mxsz_ok( $uid ) ) { return array(); } $ab = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' 12:00:00 UTC' ) - $tage * DAY_IN_SECONDS ); $o = array(); $e = mxtb_eintraege(); $m = mxmr_meta( $uid );
	foreach ( array_keys( $e ) as $d ) { if ( (string) $d < $ab ) { continue; } $s = mxsz_stand( $uid, $d, $e, $m ); if ( '' !== $s['dauer'] || $s['erholt'] ) { $o[ $d ] = array( $s['dauer'], $s['erholt'] ? (string) $s['erholt'] : '' ); } }
	return $o;
}
function mxsz_sperre( $an = null ) { static $z = false; if ( null !== $an ) { $z = (bool) $an; } return $z; }
function mxsz_wert( $k, $v ) { $v = (string) $v; return 'dauer' === $k ? ( isset( mxmr_dauer()[ $v ] ) ? $v : '' ) : ( (int) $v >= 1 && (int) $v <= 5 ? (string) (int) $v : '' ); }
function mxsz_zeile_speichern( $id, $e ) { global $wpdb; $wpdb->update( mxtr_t( 'seq' ), array( 'eindruck' => $e ? wp_json_encode( $e, JSON_UNESCAPED_UNICODE ) : '' ), array( 'id' => (int) $id ) ); }

// Überall setzen. $neu: nur die geänderten Angaben, z. B. array( 'dauer' => '6' ); '' nimmt den Wert überall weg
function mxsz_setzen( $uid, $tag, $neu ) {
	if ( ! mxsz_ok( $uid ) || mxsz_sperre() ) { return; } $n = array(); foreach ( array( 'dauer', 'erholt' ) as $k ) { if ( array_key_exists( $k, $neu ) ) { $n[ $k ] = mxsz_wert( $k, $neu[ $k ] ); } } $w = 'w' === ( $neu['dauer'] ?? '' ); /* „Weiß ich nicht“ gibt es nur im Traum: dort bleibt es stehen, sonst heißt es keine Angabe */ if ( ! $n ) { return; }
	mxsz_sperre( true );
	try {
		$st = mxsz_stand( $uid, $tag ); $lf = array();
		if ( isset( $n['dauer'] ) ) { $t = '' !== $n['dauer'] ? mxmr_dauer_logbuch( $n['dauer'] ) : ''; if ( $t !== $st['text'] ) { $lf['ko_dauer'] = $t; } }
		if ( isset( $n['erholt'] ) && (int) $n['erholt'] !== $st['erholt'] ) { $lf['ko_schlaf'] = (int) $n['erholt']; }
		if ( $lf ) { mxmr_logbuch( $tag, $lf ); }
		$m = (array) ( mxmr_meta( $uid )[ $tag ]['sl'] ?? array() ); $m2 = array_filter( array_merge( $m, $n ), 'strlen' );
		if ( $m2 !== $m ) { mxmr_meta_set( $uid, $tag, 'sl', $m2 ? $m2 : null ); }
		$rows = mxmr_naechte( $uid, $tag ); $ge = false; $es = array(); foreach ( $rows as $r ) { $es[] = mxmr_eindruck( $r->eindruck ); } $vor = $es;
		foreach ( $n as $k => $v ) {
			if ( 'dauer' === $k && $w ) { $v = 'w'; }
			$hat = false; foreach ( $es as $i => $e ) { if ( isset( $e[ 'sl_' . $k ] ) ) { $hat = true; if ( '' === $v ) { unset( $es[ $i ][ 'sl_' . $k ] ); } else { $es[ $i ][ 'sl_' . $k ] = $v; } } }
			if ( ! $hat && '' !== $v && $es ) { $es[0][ 'sl_' . $k ] = $v; }
		}
		foreach ( $es as $i => $e ) { if ( $e !== $vor[ $i ] ) { mxsz_zeile_speichern( $rows[ $i ]->id, $e ); $ge = true; } }
		if ( $ge && function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $tag ); }
		mxsz_faktoren_log( $uid, $tag );
	} finally { mxsz_sperre( false ); }
}
// Lücken füllen: fehlt der Schlaf im Traum, kommt er aus dem Logbuch, und umgekehrt. Vorhandenes bleibt. true = Traum-Eintrag geändert
function mxsz_fuellen( $uid, $tag ) {
	if ( ! mxsz_ok( $uid ) || mxsz_sperre() ) { return false; } mxsz_sperre( true ); $ge = false;
	try {
		$rows = mxmr_naechte( $uid, $tag );
		if ( $rows ) {
			$st = mxsz_stand( $uid, $tag ); $e0 = mxmr_eindruck( $rows[0]->eindruck ); $e = $e0; $lf = array();
			foreach ( array( 'dauer', 'erholt' ) as $k ) {
				$da = ''; foreach ( $rows as $r ) { $da = mxsz_wert( $k, mxmr_eindruck( $r->eindruck )[ 'sl_' . $k ] ?? '' ); if ( '' !== $da ) { break; } }
				$z = 'dauer' === $k ? $st['dauer'] : ( $st['erholt'] ? (string) $st['erholt'] : '' );
				if ( '' === $da && '' !== $z ) { $e[ 'sl_' . $k ] = $z; }
				elseif ( '' !== $da && '' === $z && ( 'dauer' !== $k || '' === $st['text'] ) ) { $lf[ 'dauer' === $k ? 'ko_dauer' : 'ko_schlaf' ] = 'dauer' === $k ? mxmr_dauer_logbuch( $da ) : (int) $da; }
			}
			if ( $e !== $e0 ) { mxsz_zeile_speichern( $rows[0]->id, $e ); $ge = true; } if ( $lf ) { mxmr_logbuch( $tag, $lf ); }
		}
		mxsz_faktoren_log( $uid, $tag );
	} finally { mxsz_sperre( false ); }
	return $ge;
}
// Traum auf einen anderen Tag verschoben: dort gilt, was für diese Nacht schon eingetragen ist
function mxsz_angleichen( $uid, $tag ) { if ( ! mxsz_ok( $uid ) ) { return; } $s = mxsz_stand( $uid, $tag ); $n = array(); if ( '' !== $s['dauer'] ) { $n['dauer'] = $s['dauer']; } if ( $s['erholt'] ) { $n['erholt'] = $s['erholt']; } if ( $n ) { mxsz_setzen( $uid, $tag, $n ); } }
// Nach jedem Speichern im Logbuch (auch „Alles eintragen“): geänderte Nächte weitergeben. Verschwundene Werte löschen woanders nichts
function mxsz_logbuch_neu( $alt, $e ) {
	$uid = get_current_user_id(); if ( ! mxsz_ok( $uid ) || mxsz_sperre() ) { return; } $alt = is_array( $alt ) ? $alt : array();
	foreach ( $e as $d => $x ) {
		$f = (array) ( $x['f'] ?? array() ); $a = (array) ( $alt[ $d ]['f'] ?? array() ); $n = array();
		if ( ! empty( $f['ko_dauer'] ) && $f['ko_dauer'] !== ( $a['ko_dauer'] ?? '' ) ) { $k = mxsz_key( $f['ko_dauer'] ); if ( '' !== $k ) { $n['dauer'] = $k; } }
		if ( ! empty( $f['ko_schlaf'] ) && (int) $f['ko_schlaf'] !== (int) ( $a['ko_schlaf'] ?? 0 ) ) { $n['erholt'] = (int) $f['ko_schlaf']; }
		if ( $n ) { mxsz_setzen( $uid, (string) $d, $n ); }
	}
}

// Klartraum-Check-in, „Nacht und Traum“: was aus den Schlafangaben folgt, wird übernommen; ohne Angabe bleibt die eigene Auswahl
function mxsz_faktoren( $uid, $tag, $l ) {
	if ( ! mxsz_ok( $uid ) ) { return $l; } $s = mxsz_stand( $uid, $tag ); $kurz = null; $wach = null;
	if ( '' !== $s['dauer'] ) { $kurz = in_array( $s['dauer'], array( 'u3', '3', '4', '5' ), true ); } elseif ( '' !== $s['text'] ) { $kurz = 'Unter 4 Stunden' === $s['text']; }
	foreach ( mxmr_naechte( $uid, $tag ) as $r ) { $u = (string) ( mxmr_eindruck( $r->eindruck )['sl_unterbr'] ?? '' ); if ( '' !== $u ) { $wach = 'keine' !== $u; break; } }
	foreach ( array( 'kurz' => $kurz, 'wach' => $wach ) as $k => $v ) { if ( null === $v ) { continue; } $l = array_values( array_diff( $l, array( $k ) ) ); if ( $v ) { $l[] = $k; } }
	return $l;
}
function mxsz_faktoren_log( $uid, $tag ) {
	if ( ! function_exists( 'mxkt_log' ) || ! function_exists( 'mxkt_log_save' ) ) { return; } $l = mxkt_log(); if ( ! isset( $l[ $tag ]['_f'] ) ) { return; }
	$a = (array) $l[ $tag ]['_f']; $n = mxsz_faktoren( $uid, $tag, $a ); $s1 = $a; $s2 = $n; sort( $s1 ); sort( $s2 ); if ( $s1 !== $s2 ) { $l[ $tag ]['_f'] = $n; mxkt_log_save( $l ); }
}
