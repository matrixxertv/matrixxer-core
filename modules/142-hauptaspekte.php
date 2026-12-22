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
	return "DAS MODELL DER ASPEKTE (gilt überall gleich, benutze diese Begriffe): Es gibt 12 Hauptaspekte, das gemeinsame Modell für alle: " . implode( ', ', $n ) . ". Die zwei bis vier Aspekte, mit denen sich ein Mensch persönlich identifiziert, heißen Lieblingsaspekte, sie sind bei jedem anders. Dazu kommen vier Traumaspekte, die nicht zum Alltag gehören und bei alten Verletzungen oder starken Bedrohungen aktiv werden. Im Alltag springt meist eine automatische Reaktion an, sie wählt den Aspekt, und das Ego identifiziert sich mit ihm. Der Beobachter ist kein Aspekt: Er sieht die Aspekte, denkt nicht und bewertet nicht. Sprich nicht von „Oberaspekten“, „Nebenaspekten“ oder den früheren 16 Oberaspekten, ordne alles den 12 Hauptaspekten zu. Nenne einen Aspekt immer mit dem Wort „Aspekt“ (zum Beispiel „der Wütende Aspekt“), damit Neue nichts falsch verstehen. " . mxha_int_text();
}
// Die integrierten Seiten als Text für alle KI-Gespräche (seit 1.970.0)
function mxha_int_text() {
	$t = array(); foreach ( mxha_liste() as $a ) { if ( '' !== (string) ( $a['in'] ?? '' ) ) { $t[] = (string) $a['name'] . ' = ' . (string) $a['in'] . ' (' . rtrim( (string) ( $a['is'] ?? '' ), '.' ) . ')'; } }
	if ( ! $t ) { return ''; }
	return "DIE INTEGRIERTE SEITE: Jeder Aspekt ist polar, wie eine Münze mit zwei Seiten. Die eine steuert unbewusst und tarnt eine Angst. Die andere ist seine Stärke, sie wird frei, wenn man den Aspekt erkennt, annimmt und bewusst nutzt. Diese bewusst gelenkte Seite heißt die integrierte Seite. Sie ist kein neuer Aspekt, sondern derselbe Aspekt, erkannt und an seinem richtigen Platz. Jede integrierte Seite hat einen Namen, damit man sie im Alltag leichter rufen kann. Der Name ist nur eine Hilfe zum Rufen, es bleibt derselbe Aspekt. Die Namen: " . implode( '; ', $t ) . ". Wer in seinen Einträgen eine integrierte Seite gewählt hat (zum Beispiel „Der Wächter“), hatte denselben Aspekt bewusst am Steuer: Würdige das als Fortschritt und zähle es beim Aspekt mit. Nutze die Namen der integrierten Seiten, wenn du zeigst, wohin ein Aspekt sich entwickeln darf. ";
}
function mxha_namen() { return array_values( array_map( function ( $a ) { return (string) $a['name']; }, mxha_liste() ) ); }

// ---------------------------------------------------------------------------
// Die integrierte Seite (seit 1.970.0, wie im PDF „Profil aller Aspekte“): derselbe Aspekt, erkannt und bewusst gelenkt.
// Ihr Name ist nur eine Hilfe zum Rufen. Gewählt werden kann immer beides: der Aspekt oder seine integrierte Seite.
// Gespeichert wird der gewählte Name (zum Beispiel „Der Wächter“), gezählt wird beim Aspekt (Ängstlicher Aspekt).
// ---------------------------------------------------------------------------
function mxha_int_name( $a ) { $a = is_array( $a ) ? $a : mxha_get( $a ); return $a ? (string) ( $a['in'] ?? '' ) : ''; }
// Name der integrierten Seite => Name des Aspekts
function mxha_int_map() {
	static $m = null; if ( null !== $m ) { return $m; }
	$m = array(); foreach ( mxha_liste() as $a ) { if ( '' !== (string) ( $a['in'] ?? '' ) ) { $m[ (string) $a['in'] ] = (string) $a['name']; } }
	return $m;
}
// Ist $w der Name einer integrierten Seite? Dann kommt der Name des Aspekts zurück, sonst ''. Auch „Der Wächter (integriert)“ und klein geschrieben.
function mxha_int_zu( $w ) {
	$w = trim( preg_replace( '/\s*\((integriert|integrierte Seite)\)\s*$/iu', '', trim( (string) $w ) ) ); if ( '' === $w ) { return ''; }
	foreach ( mxha_int_map() as $i => $a ) { if ( mb_strtolower( $i ) === mb_strtolower( $w ) ) { return $a; } }
	return '';
}
function mxha_ist_int( $w ) { return '' !== mxha_int_zu( $w ); }
// Sauberer Name einer integrierten Seite (so, wie er in den Daten steht), sonst ''
function mxha_int_sauber( $w ) { $a = mxha_int_zu( $w ); return '' === $a ? '' : mxha_int_name( $a ); }
// Darf $w als Wahl gespeichert werden? Einer der 12 Aspekte oder eine ihrer integrierten Seiten
function mxha_wahl_ok( $w ) { $w = (string) $w; return in_array( $w, mxha_namen(), true ) || '' !== mxha_int_sauber( $w ); }
// Alle Wahlmöglichkeiten in fester Reihenfolge, je Aspekt direkt danach seine integrierte Seite (für Dropdowns):
// array( w => gespeicherter Name, a => Aspekt, i => 1 bei integrierter Seite, l => Beschriftung, e => kurze Erklärung, nr, gr )
function mxha_wahl_liste() {
	$o = array();
	foreach ( mxha_liste() as $a ) {
		$o[] = array( 'w' => (string) $a['name'], 'a' => (string) $a['name'], 'i' => 0, 'l' => (string) $a['name'], 'e' => 'Wenn er unbewusst steuert: ' . (string) ( $a['em'] ?? '' ), 'nr' => (int) $a['nr'], 'gr' => (string) ( $a['gr'] ?? '' ) );
		if ( '' !== (string) ( $a['in'] ?? '' ) ) { $o[] = array( 'w' => (string) $a['in'], 'a' => (string) $a['name'], 'i' => 1, 'l' => (string) $a['in'] . ' (integriert)', 'e' => 'Integrierte Seite vom ' . (string) $a['name'] . ': ' . (string) ( $a['is'] ?? '' ), 'nr' => (int) $a['nr'], 'gr' => (string) ( $a['gr'] ?? '' ) ); }
	}
	return $o;
}
// Kurze Form für die Oberflächen (JavaScript): Aspekt => array( integrierte Seite, Satz )
function mxha_int_js() { $o = array(); foreach ( mxha_liste() as $a ) { if ( '' !== (string) ( $a['in'] ?? '' ) ) { $o[ (string) $a['name'] ] = array( (string) $a['in'], (string) ( $a['is'] ?? '' ) ); } } return $o; }
// Die Einführung aus dem PDF „Profil aller Aspekte“ (Zwei Seiten einer Münze): Lead, vier Blöcke (Titel, Text, HTML erlaubt nur <b>), Weg
function mxha_einfuehrung() {
	return array(
		'titel' => 'Zwei Seiten einer Münze',
		'lead'  => 'In dir wirken viele Aspekte, wie Rollen in einem Theaterstück. Immer einer sitzt gerade am Steuer, meist ohne dass du es merkst.',
		'bl'    => array(
			array( 'Jeder Aspekt ist polar', 'Wie eine Münze hat jeder Aspekt zwei Seiten. Die eine steuert dich unbewusst und tarnt eine Angst. Die andere ist seine Stärke: Sie wird frei, wenn du den Aspekt erkennst, annimmst und bewusst nutzt.' ),
			array( 'Die integrierte Seite', 'So nennen wir die Seite des Aspekts, die du bewusst lenkst. Sie ist kein neuer Aspekt, sondern derselbe Aspekt, erkannt und an seinem richtigen Platz. In diesem Profil hat jede integrierte Seite einen eigenen Namen, damit du sie im Alltag leichter rufen kannst. <b>Der Name ist nur eine Hilfe zum Rufen. Es bleibt derselbe Aspekt.</b>' ),
			array( 'Der Beobachter', 'Er sieht alle Aspekte, ohne selbst einer zu sein. Aus ihm heraus entscheidest du frei, welche Seite gerade am Steuer sitzt.' ),
			array( 'Die drei Gruppen', 'Emotionsträger zeigen sich vor allem im Fühlen, handlungsorientierte Aspekte im Tun und Lassen, kognitive Aspekte im Denken und im Bild, das du von dir selbst hast.' ),
		),
		'weg'   => 'Aus unserer Erfahrung geht der Weg so: Aspekte erkennen, Gegensätze harmonisieren, Aspekte zusammenführen und integrieren. So übernimmst du im Beobachter die Kontrolle und holst dir die Herrschaft über dich und deine Realität zurück.',
	);
}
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
	if ( function_exists( 'mxha_int_zu' ) && '' !== mxha_int_zu( $name ) ) { return mxha_int_zu( $name ); } // integrierte Seite zählt beim Aspekt (seit 1.970.0)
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
