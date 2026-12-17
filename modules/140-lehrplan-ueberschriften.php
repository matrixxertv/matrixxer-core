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
		$k = array(); foreach ( mxkt_plan() as $mid => $m ) { if ( function_exists( 'mxkt_alt_klassen' ) && in_array( $mid, mxkt_alt_klassen(), true ) ) { continue; } $l = array(); foreach ( $m['items'] as $it ) { $l[] = (string) $it[2]; } $k[] = array( (string) $m['titel'], $l ); }
		if ( function_exists( 'mxkt_ausblick' ) ) { foreach ( mxkt_ausblick() as $c ) { $k[] = array( $c[0], $c[1] ); } }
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
		$o['erwachen'] = array(); $kn = 0;
		foreach ( mxew_ordnung() as $ki => $k ) { $o['erwachen'][] = array( 0 === $ki ? 'Startwoche (7 Tage)' : 'Kapitel ' . ( ++$kn ) . ': ' . $k[0], $t( $k[1] ) ); }
		$o['erwachen'][] = array( 'Runde 4: Meisterrunde (öffnet nach Abschluss aller Kapitel und Runden)', array() );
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
