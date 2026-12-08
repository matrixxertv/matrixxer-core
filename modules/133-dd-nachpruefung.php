<?php
/**
 * Matrixxer Core: Nachprüfung der Deep-Dive-Funde (Präfix mxnp_), seit 1.734.0.
 * Wer einen Deep Dive abgeschlossen hat, wird nach 14 Tagen und nach weiteren 28 Tagen kurz gefragt: „Wie stark belastet dich das heute?“
 * und, wenn es eine Vereinbarung mit dem Aspekt gibt: „Hat er sich daran gehalten?“. Dazu kommt wöchentlich der 30-Sekunden-Check zur Vereinbarung
 * (bis zu acht Wochen). Das Ergebnis steht in der Auswertung („Dein Heilungsverlauf“) als Beweis und Stand: so sieht man, ob etwas hält.
 * Daten: user_meta mxnp_l, je Deep Dive (Kennung) ts, due (nächste Nachprüfung), k (0 bis 2 erledigt), asp, gl, tr, sv, sn, vb, wk (letzter Wochen-Check), erg (Antworten).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxnp_laden( $uid ) { $l = get_user_meta( $uid, 'mxnp_l', true ); return is_array( $l ) ? $l : array(); }
function mxnp_sichern( $uid, $l ) { update_user_meta( $uid, 'mxnp_l', array_slice( $l, -60, null, true ) ); }
function mxnp_kurz( $s, $n ) { $s = trim( (string) preg_replace( '/\s+/u', ' ', (string) $s ) ); return mb_strlen( $s ) > $n ? mb_substr( $s, 0, $n - 1 ) . '…' : $s; }
// Antworten auf „Hat er sich an die Vereinbarung gehalten?“ (Schlüssel nie ändern)
function mxnp_vstufen() { return array( 'ja' => array( 'Ja', 'Er hat sich gehalten.' ), 'teils' => array( 'Teilweise', 'Manchmal ja, manchmal nein.' ), 'nein' => array( 'Nein', 'Er hat die Führung wieder übernommen.' ), 'kein' => array( 'Kein Anlass', 'Es gab die Situation nicht.' ) ); }

// Wird nach dem Heilungsverlauf des Deep Dive aufgerufen: legt die Nachprüfung an, sobald „Belastung danach“ feststeht
function mxnp_anlegen( $uid, $sid, $x, $vb ) {
	if ( ! is_array( $x ) || '' === (string) ( $x['sn'] ?? '' ) || '' === (string) $sid ) { return; }
	$l = mxnp_laden( $uid ); $ts = (int) ( $x['ts'] ?? 0 ); if ( $ts <= 0 ) { $ts = time(); }
	$alt = (array) ( $l[ $sid ] ?? array() );
	$l[ $sid ] = array( 'ts' => $ts, 'due' => isset( $alt['due'] ) ? (int) $alt['due'] : $ts + 14 * DAY_IN_SECONDS, 'k' => (int) ( $alt['k'] ?? 0 ), 'asp' => (string) ( $x['asp'] ?? '' ), 'gl' => mxnp_kurz( $x['gl'] ?? '', 120 ), 'tr' => mxnp_kurz( $x['tr'] ?? '', 80 ), 'sv' => (string) ( $x['sv'] ?? '' ), 'sn' => (string) $x['sn'], 'vb' => mxnp_kurz( '' !== trim( (string) $vb ) ? $vb : ( $alt['vb'] ?? '' ), 300 ), 'wk' => (int) ( $alt['wk'] ?? 0 ), 'erg' => (array) ( $alt['erg'] ?? array() ) );
	mxnp_sichern( $uid, $l );
}
add_action( 'mxdk_heil_gespeichert', 'mxnp_anlegen', 10, 4 );

// Was ist jetzt fällig? t = n (Nachprüfung nach 14 bzw. 28 Tagen) oder w (Wochen-Check der Vereinbarung)
function mxnp_faellig( $uid, $jetzt = 0 ) {
	$jetzt = $jetzt ? (int) $jetzt : time(); $o = array();
	foreach ( mxnp_laden( $uid ) as $id => $e ) {
		if ( ! is_array( $e ) ) { continue; } $f = array( 'id' => (string) $id, 'asp' => (string) ( $e['asp'] ?? '' ), 'gl' => (string) ( $e['gl'] ?? '' ), 'tr' => (string) ( $e['tr'] ?? '' ), 'vb' => (string) ( $e['vb'] ?? '' ), 'sv' => (string) ( $e['sv'] ?? '' ), 'sn' => (string) ( $e['sn'] ?? '' ), 'tage' => (int) floor( ( $jetzt - (int) ( $e['ts'] ?? $jetzt ) ) / DAY_IN_SECONDS ) );
		if ( (int) ( $e['k'] ?? 0 ) < 2 && (int) ( $e['due'] ?? 0 ) > 0 && (int) $e['due'] <= $jetzt ) { $o[] = $f + array( 't' => 'n' ); }
		elseif ( '' !== (string) ( $e['vb'] ?? '' ) && $jetzt - (int) ( $e['ts'] ?? 0 ) <= 56 * DAY_IN_SECONDS && $jetzt - max( (int) ( $e['wk'] ?? 0 ), (int) ( $e['ts'] ?? 0 ) ) >= 7 * DAY_IN_SECONDS ) { $o[] = $f + array( 't' => 'w' ); }
	}
	return $o;
}
function mxnp_antwort( $uid, $id, $b, $v ) {
	$l = mxnp_laden( $uid ); if ( ! isset( $l[ $id ] ) || ! is_array( $l[ $id ] ) ) { return 'Dieser Deep Dive wurde nicht gefunden.'; } $e = $l[ $id ]; $jetzt = time();
	$art = ''; foreach ( mxnp_faellig( $uid, $jetzt ) as $f ) { if ( $f['id'] === $id ) { $art = $f['t']; } } if ( '' === $art ) { return 'Hier ist gerade nichts fällig.'; }
	$v = isset( mxnp_vstufen()[ $v ] ) ? $v : '';
	if ( 'n' === $art ) {
		if ( ! preg_match( '/^(10|[0-9])$/', (string) $b ) ) { return 'Bitte wähle aus, wie stark dich das heute belastet.'; }
		$e['erg'][] = array( 'd' => wp_date( 'Y-m-d', $jetzt ), 't' => 'n', 'b' => (string) $b, 'v' => '' !== (string) $e['vb'] ? $v : '' ); $e['k'] = (int) $e['k'] + 1; $e['due'] = $e['k'] >= 2 ? 0 : $jetzt + 28 * DAY_IN_SECONDS;
		if ( '' !== $v ) { $e['wk'] = $jetzt; }
	} else {
		if ( '' === $v ) { return 'Bitte wähle aus, ob er sich gehalten hat.'; } $e['erg'][] = array( 'd' => wp_date( 'Y-m-d', $jetzt ), 't' => 'w', 'b' => '', 'v' => $v ); $e['wk'] = $jetzt;
	}
	$e['erg'] = array_slice( $e['erg'], -20 ); $l[ $id ] = $e; mxnp_sichern( $uid, $l ); return '';
}
add_action( 'wp_ajax_mxnp', function () {
	check_ajax_referer( 'mxnp', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $b = preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['b'] ?? '' ) ); $v = sanitize_key( wp_unslash( $_POST['v'] ?? '' ) );
	$f = mxnp_antwort( $uid, $id, $b, $v ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	wp_send_json_success( array( 'l' => mxnp_faellig( $uid ) ) );
} );
// Für die Oberfläche (Beobachter): Fälliges, Antworten und Nonce
function mxnp_cfg( $uid ) {
	$v = array(); foreach ( mxnp_vstufen() as $k => $x ) { $v[] = array( (string) $k, (string) $x[0], (string) $x[1] ); }
	return array( 'n' => wp_create_nonce( 'mxnp' ), 'l' => mxnp_faellig( $uid ), 'v' => $v );
}
// Beweis und Stand in der Auswertung
function mxnp_html( $uid ) {
	$l = mxnp_laden( $uid ); $z = ''; $n = 0; uasort( $l, function ( $p, $q ) { return (int) ( $q['ts'] ?? 0 ) - (int) ( $p['ts'] ?? 0 ); } );
	foreach ( $l as $e ) {
		if ( ! is_array( $e ) || empty( $e['erg'] ) || ++$n > 6 ) { continue; }
		$reihe = array(); foreach ( array( $e['sv'] ?? '', $e['sn'] ?? '' ) as $w ) { if ( '' !== (string) $w ) { $reihe[] = (string) $w; } } foreach ( (array) $e['erg'] as $r ) { if ( 'n' === ( $r['t'] ?? '' ) && '' !== (string) ( $r['b'] ?? '' ) ) { $reihe[] = (string) $r['b']; } }
		$ja = 0; $ges = 0; foreach ( (array) $e['erg'] as $r ) { $vv = (string) ( $r['v'] ?? '' ); if ( '' !== $vv && 'kein' !== $vv ) { $ges++; if ( 'ja' === $vv ) { $ja++; } } }
		$z .= '<p class="mxbo-aus-s"><small>' . esc_html( wp_date( 'j.n.', (int) ( $e['ts'] ?? 0 ) ) ) . ( '' !== (string) ( $e['asp'] ?? '' ) ? ' · ' . esc_html( $e['asp'] ) : '' ) . '</small><br><b>Belastung ' . esc_html( implode( ' → ', $reihe ) ) . '</b>' . ( $ges ? '<br>📜 Vereinbarung gehalten: <b>' . $ja . ' von ' . $ges . '</b> Mal' : '' ) . ( '' !== (string) ( $e['tr'] ?? '' ) ? '<br><i>' . esc_html( $e['tr'] ) . '</i>' : '' ) . '</p>';
	}
	if ( '' === $z ) { return ''; }
	return '<style>.mxbo-sec.s-np{--c1:#1f7344;--c2:#a9d9bb;--c3:#e8f7ec}</style><section class="mxbo-sec s-np"><div class="sh">🔁 Hält es? Nachprüfung nach 14 und 28 Tagen</div><div class="sb"><p class="mxbo-q">Belastung: nach dem Deep Dive und nach der Nachprüfung (0 bis 10).</p>' . $z . '</div></section>';
}
add_filter( 'mxbo_auswertung_extra', function ( $h, $uid = 0 ) { return $h . mxnp_html( (int) ( $uid ?: get_current_user_id() ) ); }, 11, 2 );
