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
// Das Modell als Text für alle KI-Gespräche (Alma, Deep Dive, AI Mind, Traumdeutung, Analyse): eine Sprache überall
function mxha_modell_text() {
	$n = mxha_namen(); if ( ! $n ) { return ''; }
	return "DAS MODELL DER ASPEKTE (gilt überall gleich, benutze diese Begriffe): Es gibt 12 Hauptaspekte, das gemeinsame Modell für alle: " . implode( ', ', $n ) . ". Die zwei bis vier Aspekte, mit denen sich ein Mensch persönlich identifiziert, heißen Lieblingsaspekte, sie sind bei jedem anders. Dazu kommen vier Traumaspekte, die nicht zum Alltag gehören und bei alten Verletzungen oder starken Bedrohungen aktiv werden. Im Alltag springt meist eine automatische Reaktion an, sie wählt den Aspekt, und das Ego identifiziert sich mit ihm. Der Beobachter ist kein Aspekt: Er sieht die Aspekte, denkt nicht und bewertet nicht. Sprich nicht von „Oberaspekten“, „Nebenaspekten“ oder den früheren 16 Oberaspekten, ordne alles den 12 Hauptaspekten zu. Nenne einen Aspekt immer mit dem Wort „Aspekt“ (zum Beispiel „der Wütende Aspekt“), damit Neue nichts falsch verstehen. ";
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

// ---------------------------------------------------------------------------
// Einmalige Umstellung der gespeicherten Daten einer Person: die 16 bisherigen Oberaspekte werden zu den 12 Hauptaspekten (seit 1.888.0)
// Es werden nur Werte und Schlüssel ersetzt, die GENAU einem alten Namen entsprechen (Freitext bleibt unberührt). Die alten Werte bleiben gesichert (Meta mxha_sicherung).
// ---------------------------------------------------------------------------
function mxha_ersetzen( $v, &$n ) {
	$m = mxha_alt_zu_nr();
	if ( is_string( $v ) ) { if ( isset( $m[ $v ] ) ) { $n++; return mxha_norm( $v ); } return $v; }
	if ( ! is_array( $v ) ) { return $v; }
	$o = array();
	foreach ( $v as $k => $x ) {
		$nk = is_string( $k ) && isset( $m[ $k ] ) ? mxha_norm( $k ) : $k; if ( $nk !== $k ) { $n++; }
		$nx = mxha_ersetzen( $x, $n );
		if ( $nk !== $k && array_key_exists( $nk, $o ) ) { // zwei alte Aspekte landen im selben Hauptaspekt: zusammenführen
			$a = $o[ $nk ];
			$nx = mxha_zusammen( $a, $nx );
		}
		$o[ $nk ] = $nx;
	}
	return $o;
}
// Zwei Werte zusammenführen: Zahlen addieren, Listen aneinanderhängen, Felder ergänzen (bei Streit gilt der erste)
function mxha_zusammen( $a, $b ) {
	if ( is_numeric( $a ) && is_numeric( $b ) ) { return $a + $b; }
	if ( is_array( $a ) && is_array( $b ) ) {
		if ( array_values( $a ) === $a && array_values( $b ) === $b ) { return array_merge( $a, $b ); }
		foreach ( $b as $k => $x ) { $a[ $k ] = array_key_exists( $k, $a ) ? mxha_zusammen( $a[ $k ], $x ) : $x; }
		return $a;
	}
	return '' === (string) $a ? $b : $a;
}
function mxha_migriert( $uid ) { return '' !== (string) get_user_meta( (int) $uid, 'mxha_mig', true ); }
function mxha_migrieren( $uid ) {
	$uid = (int) $uid; if ( $uid < 1 || mxha_migriert( $uid ) ) { return 0; }
	update_user_meta( $uid, 'mxha_mig', '1' ); // zuerst setzen, damit nichts doppelt läuft
	$alle = get_user_meta( $uid, '', true ); if ( ! is_array( $alle ) ) { return 0; }
	$sich = array(); $zahl = 0;
	foreach ( $alle as $k => $w ) {
		$k = (string) $k; if ( 0 !== strpos( $k, 'mx' ) || 0 === strpos( $k, 'mxha_' ) ) { continue; }
		$roh = is_array( $w ) ? ( $w[0] ?? '' ) : $w; $v = function_exists( 'maybe_unserialize' ) ? maybe_unserialize( $roh ) : $roh;
		if ( ! is_array( $v ) && ! is_string( $v ) ) { continue; }
		$n = 0; $neu = mxha_ersetzen( $v, $n ); if ( ! $n ) { continue; }
		$sich[ $k ] = $v; update_user_meta( $uid, $k, $neu ); $zahl += $n;
	}
	if ( $sich ) { update_user_meta( $uid, 'mxha_sicherung', array( 'ts' => time(), 'werte' => $sich ) ); }
	return $zahl;
}
// Wer angemeldet ist, wird beim ersten Seitenaufruf umgestellt; die Beobachter-Daten rufen es zusätzlich selbst auf (mxbo_alle)
add_action( 'init', function () { if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) { mxha_migrieren( get_current_user_id() ); } }, 6 );
