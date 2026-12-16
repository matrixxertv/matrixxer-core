<?php
/**
 * Die 12 Hauptaspekte (Grundkurs): die eine gemeinsame Quelle für Rad der Aspekte, Logbuch, Gefühle, Deep Dive, Alma und Matrixxer AI Mind.
 * Daten: data/hauptaspekte.php. Dieses Modul liefert die Liste und rechnet die bisherigen 16 Oberaspekte auf die 12 Hauptaspekte um.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxha_liste() {
	static $l = null; if ( null !== $l ) { return $l; }
	$f = defined( 'MXC_DIR' ) ? MXC_DIR . 'data/hauptaspekte.php' : dirname( __DIR__ ) . '/data/hauptaspekte.php';
	$d = file_exists( $f ) ? include $f : array(); $l = is_array( $d ) ? $d : array(); return $l;
}
function mxha_namen() { return array_values( array_map( function ( $a ) { return (string) $a['name']; }, mxha_liste() ) ); }
function mxha_gruppen() { return array( 'A' => 'Emotionsträger', 'B' => 'Handlungsorientiert', 'C' => 'Kognitiv / Selbstbild' ); }
// Ein Hauptaspekt nach Name oder Nummer
function mxha_get( $x ) { foreach ( mxha_liste() as $a ) { if ( (string) $a['name'] === (string) $x || (int) $a['nr'] === (int) $x ) { return $a; } } return null; }
// Bisheriger Oberaspekt -> Nummer des Hauptaspekts (Vorschlag, bis Nicki ihn bestätigt)
function mxha_alt_zu_nr() {
	return array( 'Der Wütende' => 2, 'Der Ängstliche' => 1, 'Der Optimist' => 9, 'Der Pessimist' => 4, 'Der Tollpatsch' => 8, 'Der Verliebte' => 5, 'Der Streber' => 6, 'Der Clown' => 9,
		'Der Schüchterne' => 8, 'Der Lügner' => 11, 'Der Helfer' => 5, 'Der Kontrollierende' => 1, 'Der Müde' => 7, 'Das Kind' => 3, 'Die Chef-Rolle' => 11, 'Die Partner-Rolle' => 5 );
}
// Beliebigen gespeicherten Aspektnamen (alt oder neu) auf den Namen des Hauptaspekts bringen; unbekannt bleibt unverändert
function mxha_norm( $name ) {
	$name = trim( (string) $name ); if ( '' === $name ) { return ''; }
	if ( mxha_get( $name ) && (string) mxha_get( $name )['name'] === $name ) { return $name; }
	$m = mxha_alt_zu_nr(); if ( isset( $m[ $name ] ) ) { $a = mxha_get( $m[ $name ] ); return $a ? (string) $a['name'] : $name; }
	return $name;
}
