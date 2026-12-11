<?php
/* Matrixxer Core – Modul: Lehrplan als reine Überschriftenliste (Kapitel und Lektionen) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Knopf „📋 Lehrplan“ in der Kopfzeile von Klartraum mit Luna, Astralreisen mit Luna, Wandel mit Alma und Erwachen mit Cognitus.
 * Er öffnet eine Karte mit allen Kapiteln und Lektionen, nur die Überschriften. Dissoziation hat die Liste schon im Reiter „Lehrplan“.
 * Die Daten kommen aus den Bereichen selbst, es steht nichts doppelt im Code.
 */
function mxlp_daten() {
	$o = array();
	if ( function_exists( 'mxkt_ok' ) && mxkt_ok() && function_exists( 'mxkt_plan' ) ) {
		$k = array(); foreach ( mxkt_plan() as $m ) { $l = array(); foreach ( $m['items'] as $it ) { $l[] = (string) $it[2]; } $k[] = array( (string) $m['titel'], $l ); }
		$o['klartraum'] = $k;
	}
	if ( function_exists( 'mxas_ok' ) && mxas_ok() && function_exists( 'mxas_klassen' ) ) {
		$k = array(); foreach ( mxas_klassen() as $kid => $m ) { if ( 'ke' === $kid ) { continue; } $l = array(); foreach ( $m[2] as $it ) { $l[] = (string) $it[1]; } $k[] = array( (string) $m[0], $l ); }
		$o['astral'] = $k;
	}
	if ( function_exists( 'mxdz_ok' ) && mxdz_ok() && function_exists( 'mxacd_c_dissoziation' ) ) {
		$c = mxacd_c_dissoziation(); $k = array();
		foreach ( (array) ( $c['gruppen'] ?? array() ) as $g ) { $l = array(); foreach ( $g[1] as $x ) { $l[] = (string) $x['t']; } $k[] = array( (string) $g[0], $l ); }
		if ( $k ) { $o['dissoziation'] = $k; }
	}
	if ( function_exists( 'mxtf_ok' ) && mxtf_ok() && function_exists( 'mxtf_programm' ) ) {
		$k = array(); foreach ( mxtf_programm() as $m ) { $l = array(); foreach ( $m['sitzungen'] as $s ) { $l[] = (string) $s['titel']; } $k[] = array( (string) $m['titel'], $l ); }
		$o['wandel'] = $k;
	}
	if ( function_exists( 'mxew_ok' ) && mxew_ok() && function_exists( 'mxew_stufen' ) ) {
		$s = mxew_stufen(); $t = function ( $a ) use ( $s ) { $l = array(); foreach ( $a as $i ) { if ( isset( $s[ $i ] ) ) { $l[] = (string) $s[ $i ][0]; } } return $l; };
		$o['erwachen'] = array(
			array( 'Kapitel 1: Ankommen', $t( array( 1, 2, 3, 4 ) ) ),
			array( 'Kapitel 2: Das Ich erkennen', $t( array( 5, 6 ) ) ),
			array( 'Kapitel 3: Beobachten und erkennen', $t( array( 7, 8, 9, 10 ) ) ),
			array( 'Kapitel 4: Die Welt und das Loslassen', $t( array( 11, 12 ) ) ),
			array( 'Kapitel 5: Im Alltag', $t( array( 13 ) ) ),
			array( 'Kapitel 6: Anker und die drei Hintertüren', $t( array( 14, 15, 16, 17 ) ) ),
			array( 'Kapitel 7: Nicht mehr nähren und stabil bleiben', $t( array( 18, 19 ) ) ),
		);
	}
	return $o;
}
// Reine Liste: Kapitel, eingerückt darunter die Lektionen (nur Überschriften)
function mxlp_liste_html( $key ) {
	$d = mxlp_daten(); if ( empty( $d[ $key ] ) ) { return ''; }
	$h = '<style>.mxlp-l{background:#fbf7ec;color:#1b1530;border:1px solid #c9a94f;border-radius:16px;padding:14px 18px;margin:0 0 14px;box-sizing:border-box}.mxlp-l h3{margin:0 0 8px;font-size:1.1rem;color:#1b1530}'
		. '.mxlp-l ul{list-style:none;margin:0;padding:0}.mxlp-l>ul>li{margin:0 0 10px;font-weight:700;color:#1b1530}.mxlp-l>ul>li>ul{margin:4px 0 0 22px}.mxlp-l>ul>li>ul>li{font-weight:400;margin:0 0 2px;font-size:.95em;color:#2b2540;list-style:disc;display:list-item}</style>'
		. '<div class="mxlp-l"><h3>📋 Lehrplan kompakt</h3><ul>';
	foreach ( $d[ $key ] as $c ) {
		$h .= '<li>' . esc_html( $c[0] ) . '<ul>';
		foreach ( $c[1] as $l ) { $h .= '<li>' . esc_html( $l ) . '</li>'; }
		$h .= '</ul></li>';
	}
	return $h . '</ul></div>';
}
