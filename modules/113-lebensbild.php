<?php
/**
 * Lebensbild: Deep Dive, Traumdeutung und Ruhepol greifen ineinander.
 * Die KI-Bereiche bekommen einen kurzen, begrenzten Auszug aus den anderen Bereichen der Person (Logbuch, Nachtjournal, Beobachter, Deep Dive, Ruhepol),
 * damit sie nicht jedes Mal bei null anfangen. Jede Person schaltet pro KI-Bereich und pro Quelle selbst ein oder aus (Standard: an).
 * Der Auszug ist klein gehalten (Zeichenbudget), damit die Gesprächszeit nicht unnötig aufgebraucht wird.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Quellen: Schlüssel => array( Name, Symbol )
function mxlb_quellen() {
	return array(
		'logbuch'      => array( 'Logbuch', '📓' ),
		'nachtjournal' => array( 'Nachtjournal', '🌙' ),
		'beobachter'   => array( 'Beobachter', '👁' ),
		'durchlauf'    => array( 'Deep Dive', '🧭' ),
		'ruhepol'      => array( 'Ruhepol', '🌿' ),
		'alma'         => array( 'Gespräche mit Alma', '🦋' ), // seit 1.998.0, nur für die Traumdeutung
	);
}
// KI-Bereiche, die ein Lebensbild bekommen: Schlüssel => array( Name, Quellen, die dieser Bereich NICHT bekommt, weil er sie schon selbst nutzt )
function mxlb_ki() {
	return array(
		// Der Deep Dive bekommt seit 1.990.0 kein Lebensbild mehr: Er beginnt immer ohne frühere Einträge
		'traumdeutung' => array( 'Traumdeutung', array( 'nachtjournal' ) ),
		'astral' => array( 'Astralreisen mit Luna', array( 'alma' ) ),
	);
}
function mxlb_ok( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( $uid < 1 || ! function_exists( 'mxp_hat_zugang' ) ) { return false; }
	return mxp_hat_zugang( 'durchlauf', $uid ) || mxp_hat_zugang( 'traumdeutung', $uid );
}
function mxlb_einst( $uid ) { $m = get_user_meta( (int) $uid, 'mxlb', true ); return is_array( $m ) ? $m : array(); }
// Darf der KI-Bereich $fuer die Quelle $q sehen? Ohne Eintrag: ja.
function mxlb_ein( $uid, $fuer, $q ) {
	$ki = mxlb_ki(); if ( ! isset( $ki[ $fuer ] ) || ! isset( mxlb_quellen()[ $q ] ) || in_array( $q, $ki[ $fuer ][1], true ) ) { return false; }
	$m = mxlb_einst( $uid ); if ( 'alma' === $q && isset( $m[ $fuer ] ) && ! isset( $m[ $fuer ][ $q ] ) ) { return false; } // wer seine Haken schon gesetzt hat, entscheidet über die neue Quelle selbst
	return ! isset( $m[ $fuer ][ $q ] ) || ! empty( $m[ $fuer ][ $q ] );
}
function mxlb_kurz( $s, $n ) { $s = trim( (string) preg_replace( '/\s+/u', ' ', (string) $s ) ); return mb_strlen( $s ) > $n ? mb_substr( $s, 0, $n - 1 ) . '…' : $s; }
function mxlb_dat( $d ) { $t = strtotime( (string) $d . ' 12:00:00 UTC' ); return $t ? gmdate( gmdate( 'Y', $t ) === gmdate( 'Y' ) ? 'j.n.' : 'j.n.Y', $t ) : (string) $d; }
// Liegt der Tag höchstens $n Tage neben einem der Tage?
function mxlb_nah( $d, $tage, $n = 3 ) { $t = strtotime( $d . ' 12:00:00 UTC' ); foreach ( (array) $tage as $x ) { if ( abs( $t - strtotime( $x . ' 12:00:00 UTC' ) ) <= $n * DAY_IN_SECONDS + 7200 ) { return true; } } return false; }

// Ein Abschnitt je Quelle (leer, wenn nichts da ist). $tage = Tage, um die es geht (z. B. ein alter Traum): was dort herum steht, kommt zusätzlich mit
function mxlb_teil( $uid, $q, $tage = array() ) {
	$z = array(); $von = gmdate( 'Y-m-d', time() - 21 * DAY_IN_SECONDS );
	try {
		if ( 'logbuch' === $q && function_exists( 'mxtb_eintraege_laden' ) ) {
			$e = mxtb_eintraege_laden( $uid ); krsort( $e );
			if ( $tage ) { $n = 0; foreach ( $e as $d => $x ) { if ( $d >= $von || ! mxlb_nah( $d, $tage ) ) { continue; } $t = mxlb_kurz( $x['tx'] ?? '', 220 ); if ( '' !== $t ) { $z[] = 'Um den Traum herum, ' . mxlb_dat( $d ) . ': ' . $t; if ( ++$n >= 5 ) { break; } } } }
			$vorher = count( $z );
			foreach ( $e as $d => $x ) { if ( $d < $von || count( $z ) - $vorher >= 8 ) { break; } $t = mxlb_kurz( $x['tx'] ?? '', 220 ); if ( '' !== $t ) { $z[] = mxlb_dat( $d ) . ': ' . $t; } }
		} elseif ( 'nachtjournal' === $q && function_exists( 'mxtd_suche' ) ) {
			list( $rows ) = mxtd_suche( $uid, array( 'von' => $von ), true, 10 );
			foreach ( array_slice( (array) $rows, 0, 8 ) as $r ) { $t = mxlb_kurz( $r->text, 240 ); if ( '' !== $t ) { $z[] = mxlb_dat( $r->tag ) . ( 0 === strpos( (string) $r->art, 'hypno' ) ? ' (hypnagog)' : '' ) . ': ' . $t; } }
		} elseif ( 'beobachter' === $q ) {
			if ( function_exists( 'mxse_alle' ) ) { $al = mxse_alle( $uid ); $l = array_slice( $al, 0, 8 ); if ( $tage ) { $l = array_merge( array_slice( array_filter( array_slice( $al, 8 ), function ( $r ) use ( $tage ) { return mxlb_nah( wp_date( 'Y-m-d', (int) $r['ts'] ), $tage ); } ), 0, 5 ), $l ); }
				foreach ( $l as $r ) { $z[] = mxlb_dat( wp_date( 'Y-m-d', (int) $r['ts'] ) ) . ' ' . ( 'a' === $r['typ'] ? 'Aspektwechsel' : 'Trigger' ) . ': ' . mxlb_kurz( $r['titel'], 90 ); } }
			$gs = get_user_meta( $uid, 'mxbo_gs', true ); $gs = is_array( $gs ) ? array_slice( array_reverse( $gs ), 0, 5 ) : array();
			foreach ( $gs as $x ) { if ( is_array( $x ) && '' !== trim( (string) ( $x['t'] ?? '' ) ) ) { $z[] = 'Glaubenssatz' . ( ! empty( $x['th'] ) ? ' (' . $x['th'] . ')' : '' ) . ': „' . mxlb_kurz( $x['t'], 90 ) . '“'; } }
		} elseif ( 'durchlauf' === $q ) {
			$h = get_user_meta( $uid, 'mxdl_heil', true ); $h = is_array( $h ) ? array_slice( array_reverse( $h, true ), 0, 5 ) : array();
			foreach ( $h as $x ) { if ( is_array( $x ) ) { $z[] = mxlb_dat( wp_date( 'Y-m-d', (int) ( $x['ts'] ?? 0 ) ) ) . ' ' . mxlb_kurz( ( $x['asp'] ?? '' ) . ' / ' . ( $x['tr'] ?? '' ), 90 ) . ': Belastung ' . ( $x['sv'] ?? '?' ) . ' → ' . ( $x['sn'] ?? '?' ); } }
		} elseif ( 'ruhepol' === $q && function_exists( 'mxst_daten' ) ) {
			$d = mxst_daten( $uid ); if ( isset( $d['wert'] ) ) { $z[] = 'Ruhepol-Wert ' . (int) $d['wert'] . ' von 100 (je höher, desto ruhiger das Nervensystem)' . ( ! empty( $d['plan'] ) ? ', hat einen 4-Wochen-Plan' : '' ); }
		} elseif ( 'alma' === $q ) { $z = mxlb_alma( $uid, $von, $tage ); }
	} catch ( \Throwable $ex ) { return ''; }
	return $z ? implode( "\n", $z ) : '';
}

// Gespräche mit Alma: ihre Notizen und die letzten eigenen Nachrichten der Person, mit Datum
function mxlb_alma( $uid, $von, $tage ) {
	$z = array(); $ge = array(); $m = function ( $k ) use ( $uid ) { $v = get_user_meta( $uid, $k, true ); return is_array( $v ) ? $v : array(); };
	if ( ! function_exists( 'mxan_merken_ok' ) || mxan_merken_ok( $uid ) ) { $g = mxlb_kurz( (string) get_user_meta( $uid, 'mxtf_gedaechtnis', true ), 450 ); if ( '' !== $g ) { $z[] = 'Almas Notizen: ' . $g; } }
	$sam = function ( $msgs, $ts ) use ( &$ge ) { foreach ( (array) $msgs as $x ) { if ( is_array( $x ) && 'u' === ( $x['r'] ?? '' ) && is_string( $x['t'] ?? null ) && mb_strlen( $x['t'] ) > 25 ) { $ge[] = array( (int) ( $x['ts'] ?? $ts ), $x['t'] ); } } };
	$sam( $m( 'mxtf_chat' ), time() ); foreach ( array( 'mxtf_gespr', 'mxtf_arch', 'mxtf_sess' ) as $k ) { foreach ( $m( $k ) as $g ) { if ( is_array( $g ) ) { $sam( $g['msgs'] ?? array(), $g['ts'] ?? 0 ); } } }
	foreach ( $m( 'mxtf_chats' ) as $r ) { if ( is_array( $r ) ) { foreach ( isset( $r['msgs'] ) ? array( $r ) : $r as $g ) { if ( is_array( $g ) ) { $sam( $g['msgs'] ?? array(), $g['ts'] ?? 0 ); } } } }
	usort( $ge, function ( $a, $b ) { return $b[0] <=> $a[0]; } ); $n = 0;
	foreach ( $ge as $g ) { if ( $g[0] < 1 ) { continue; } $d = wp_date( 'Y-m-d', $g[0] ); if ( $d < $von && ! mxlb_nah( $d, $tage ) ) { continue; } $z[] = mxlb_dat( $d ) . ': ' . mxlb_kurz( $g[1], 180 ); if ( ++$n >= 6 ) { break; } }
	return $z;
}

// Das Lebensbild als Text für die KI ($fuer = KI-Bereich). Leer, wenn nichts freigegeben oder nichts vorhanden ist.
function mxlb_kontext( $uid, $fuer, $budget = 4500, $tage = array() ) {
	$uid = (int) $uid; if ( $uid < 1 || ! isset( mxlb_ki()[ $fuer ] ) ) { return ''; }
	$o = array(); $n = max( 1, count( mxlb_quellen() ) ); $je = (int) floor( $budget / $n );
	foreach ( mxlb_quellen() as $q => $d ) {
		if ( ! mxlb_ein( $uid, $fuer, $q ) ) { continue; }
		$t = mxlb_teil( $uid, $q, $tage ); if ( '' === $t ) { continue; }
		$o[] = '## ' . $d[0] . "\n" . mb_substr( $t, 0, $je );
	}
	if ( ! $o ) { return ''; }
	return "LEBENSBILD DER PERSON (kurzer Auszug aus ihren anderen Bereichen, von ihr für dich freigegeben). Nutze ihn nur als Hintergrund, um Zusammenhänge zwischen Tagen, Träumen, Gefühlen, Triggern und Stress zu erkennen. Erfinde nichts dazu, zitiere Privates nicht ungefragt wörtlich, dränge keine Zusammenhänge auf und sage ehrlich, wenn etwas nicht aus dem Lebensbild hervorgeht. Er ersetzt nie ihre aktuelle Frage:\n\n" . implode( "\n\n", $o );
}

// ---- Einstellungen: was darf die KI aus anderen Bereichen sehen? ------------------------------------------------
function mxlb_einst_html( $uid ) {
	$q = mxlb_quellen(); $h = '<style>.mxlb-t{width:100%;border-collapse:collapse;margin:10px 0}.mxlb-t th,.mxlb-t td{padding:8px 6px;text-align:center;border-bottom:1px solid #e4def7;font-size:.92rem}.mxlb-t th:first-child,.mxlb-t td:first-child{text-align:left}.mxlb-t input{width:22px;height:22px;accent-color:#7c5cff}.mxlb-t .x{color:#b9b2d6}</style>'
		. '<p style="margin:0 0 6px"><b>Dein Lebensbild</b></p><p class="mxk-small" style="margin:0 0 8px">Traumdeutung und Astralreisen können einen kurzen Auszug aus deinen anderen Bereichen lesen, damit sie Zusammenhänge zwischen deinen Tagen, Träumen, Gefühlen und deinem Stress erkennen. Du bestimmst, was sie sehen dürfen. Nur kleine Auszüge werden mitgeschickt, aus den letzten Wochen und bei älteren Träumen aus den Tagen davor und danach, nichts wird veröffentlicht oder geteilt.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxlb_save">' . wp_nonce_field( 'mxlb_save', '_wpnonce', true, false )
		. '<table class="mxlb-t"><tr><th></th>';
	foreach ( mxlb_ki() as $k => $d ) { $h .= '<th>' . esc_html( $d[0] ) . '</th>'; }
	$h .= '</tr>';
	foreach ( $q as $qk => $qd ) {
		$h .= '<tr><td>' . $qd[1] . ' ' . esc_html( $qd[0] ) . '</td>';
		foreach ( mxlb_ki() as $k => $d ) {
			if ( in_array( $qk, $d[1], true ) ) { $h .= '<td class="x" title="Nutzt dieser Bereich ohnehin selbst">·</td>'; continue; }
			$h .= '<td><input type="checkbox" name="z[' . esc_attr( $k ) . '][' . esc_attr( $qk ) . ']" value="1"' . ( mxlb_ein( $uid, $k, $qk ) ? ' checked' : '' ) . ' aria-label="' . esc_attr( $qd[0] . ' für ' . $d[0] ) . '"></td>';
		}
		$h .= '</tr>';
	}
	return $h . '</table><p class="mxk-small" style="margin:0 0 10px">Ein Punkt bedeutet: Dieser Bereich nutzt die Quelle ohnehin selbst.</p><button type="submit" class="mxk-btn">Speichern</button></form>';
}
add_action( 'admin_post_mxlb_save', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxlb_save' );
	$uid = get_current_user_id(); $z = isset( $_POST['z'] ) && is_array( $_POST['z'] ) ? wp_unslash( $_POST['z'] ) : array(); $m = array();
	foreach ( mxlb_ki() as $k => $d ) { foreach ( array_keys( mxlb_quellen() ) as $q ) { if ( ! in_array( $q, $d[1], true ) ) { $m[ $k ][ $q ] = ! empty( $z[ $k ][ $q ] ) ? 1 : 0; } } }
	update_user_meta( $uid, 'mxlb', $m );
	wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'ki', 's' => 'lb', 'gespeichert' => 1 ) ) : home_url( '/community/' ) ); exit;
} );
