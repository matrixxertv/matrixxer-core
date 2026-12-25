<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * Tippfeld statt Auswahlliste (seit 1.538.0).
 *
 * Überall, wo früher eine Liste aufging (Gefühle, Körper-Beschwerden, Zyklus-Beschwerden, „Was ist gerade da?“, Reaktion aufs Essen,
 * Trigger „Wodurch?“, Beziehung), steht nur noch ein Feld zum Tippen. Beim Tippen erscheinen ein paar passende Wörter.
 * Die bisherigen Listen bleiben im Hintergrund der Sortierschlüssel: Jedes Wort wird seiner Kategorie zugeordnet, Gefühle zusätzlich ihrem Hauptaspekt.
 * Tippfehler und andere Schreibweisen werden dem richtigen Wort zugeordnet. Ein unbekanntes Wort sortiert die KI einmal ein;
 * es steht dann im Admin (Posteingang, Neue Wörter) unter „Neu, bitte prüfen“. Andere Mitglieder sehen ein neues Wort erst als Vorschlag, wenn es dort übernommen wurde.
 *
 * Gespeichert: Option mxtp_auto = array( Art => array( Schlüssel => array( w Wort, g Kategorie, a Hauptaspekt, gl gleichbedeutendes Listenwort, ok 0 offen / 1 übernommen / -1 abgelehnt, ki 0/1, ts, u ) ) ).
 */

// Arten: Schlüssel => array( Name im Admin, Platzhalter im Feld )
function mxtp_arten() {
	return array(
		'gf'          => array( 'Gefühl', 'Gefühl eintippen …' ),
		'ko_besch'    => array( 'Körper', 'z. B. Kopfschmerz' ),
		'zy_besch'    => array( 'Zyklus', 'z. B. Krämpfe' ),
		'ern_reakt'   => array( 'Reaktion aufs Essen', 'z. B. Blähbauch' ),
		'tr_ausl'     => array( 'Trigger', 'z. B. Kritik' ),
		'be_gedanken' => array( 'Beziehung: was da ist', 'z. B. Sehnsucht' ),
		'be_koerper'  => array( 'Beziehung: Körper', 'z. B. Anspannung' ),
		'be_rolle'    => array( 'Beziehung: wie jemand ist', 'z. B. liebevoll' ),
	);
}
// Feld des Logbuchs -> Art ('' = dieses Feld bleibt eine Auswahl)
function mxtp_art_von( $feld ) {
	$m = array( 'gf_tags' => 'gf', 'zy_hg' => 'gf', 'be_ich_tags' => 'be_rolle', 'be_partner_tags' => 'be_rolle' );
	if ( isset( $m[ $feld ] ) ) { return $m[ $feld ]; }
	return isset( mxtp_arten()[ $feld ] ) && 'gf' !== $feld ? (string) $feld : '';
}
function mxtp_klein( $s ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $s ) : strtolower( (string) $s ); }
function mxtp_kurz( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $s, 0, $n ) : substr( (string) $s, 0, $n ); }
// Schlüssel zum Vergleichen: klein, Umlaute aufgelöst, nur Buchstaben und Ziffern
function mxtp_norm( $s ) {
	$s = strtr( mxtp_klein( $s ), array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'à' => 'a' ) );
	return (string) preg_replace( '/[^a-z0-9]+/', '', $s );
}
// Ein getipptes Wort säubern: keine Sonderzeichen, die in Listen eine Bedeutung haben, höchstens 40 Zeichen, erster Buchstabe groß
function mxtp_wort( $s ) {
	$s = function_exists( 'sanitize_text_field' ) ? sanitize_text_field( (string) $s ) : trim( strip_tags( (string) $s ) );
	$s = trim( (string) preg_replace( '/\s+/u', ' ', (string) preg_replace( '/[:~,;|=+<>"\\\\]+/u', ' ', $s ) ) );
	$s = trim( mxtp_kurz( $s, 40 ) ); if ( '' === $s ) { return ''; }
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 ) : ucfirst( $s );
}
function mxtp_auto() { $o = function_exists( 'get_option' ) ? get_option( 'mxtp_auto', array() ) : array(); return is_array( $o ) ? $o : array(); }
function mxtp_auto_save( $o ) { foreach ( $o as $art => $l ) { if ( count( (array) $l ) > 1500 ) { $o[ $art ] = array_slice( (array) $l, -1500, null, true ); } } update_option( 'mxtp_auto', $o, false ); $GLOBALS['mxtp_cache'] = array(); }

// Kategorien einer Art: array( array( Symbol, Name, Wörter ) ). Übernommene neue Wörter stehen in ihrer Kategorie.
function mxtp_gruppen( $art ) {
	if ( isset( $GLOBALS['mxtp_cache'][ 'g' . $art ] ) ) { return $GLOBALS['mxtp_cache'][ 'g' . $art ]; }
	$o = array();
	if ( 'gf' === $art ) { $o = function_exists( 'mxgf_def' ) ? mxgf_def() : array(); }
	elseif ( isset( mxtp_arten()[ $art ] ) ) {
		$d = function_exists( 'mxtb_gruppen_def' ) ? ( mxtb_gruppen_def()[ $art ] ?? array() ) : array();
		foreach ( (array) $d as $n => $g ) { $o[] = array( (string) $g[0], (string) $n, array_values( (array) $g[1] ) ); }
		if ( in_array( $art, array( 'zy_besch', 'ko_besch' ), true ) && function_exists( 'mxtb_bausteine' ) ) { /* seit 1.540.0 stehen die Zyklus-Beschwerden auch bei „Was meldet dein Körper?“ als Vorschläge */ $o[] = array( '🌙', 'Rund um den Zyklus', array_values( (array) ( mxtb_bausteine()['zyklus'][3]['zy_besch'][2] ?? array() ) ) ); }
		$da = array(); foreach ( $o as $g ) { foreach ( $g[2] as $w ) { $da[ mxtp_norm( $w ) ] = 1; } }
		foreach ( (array) ( mxtp_auto()[ $art ] ?? array() ) as $n => $x ) {
			if ( 1 !== (int) ( $x['ok'] ?? 0 ) || '' !== (string) ( $x['gl'] ?? '' ) || isset( $da[ $n ] ) ) { continue; } $drin = false;
			foreach ( $o as $i => $g ) { if ( $g[1] === (string) ( $x['g'] ?? '' ) ) { $o[ $i ][2][] = (string) $x['w']; $drin = true; break; } }
			if ( ! $drin ) { $o[] = array( '✏️', '' !== (string) ( $x['g'] ?? '' ) ? (string) $x['g'] : 'Weitere', array( (string) $x['w'] ) ); } // seit 1.727.1 auch eigene neue Kategorien
		}
	}
	return $GLOBALS['mxtp_cache'][ 'g' . $art ] = $o;
}
// Nachschlage-Tabelle einer Art: Schlüssel => array( Wort, Kategorie mit Symbol )
function mxtp_index( $art ) {
	if ( isset( $GLOBALS['mxtp_cache'][ 'i' . $art ] ) ) { return $GLOBALS['mxtp_cache'][ 'i' . $art ]; }
	$o = array(); foreach ( mxtp_gruppen( $art ) as $g ) { foreach ( $g[2] as $w ) { $n = mxtp_norm( $w ); if ( '' !== $n && ! isset( $o[ $n ] ) ) { $o[ $n ] = array( (string) $w, trim( $g[0] . ' ' . $g[1] ) ); } } }
	return $GLOBALS['mxtp_cache'][ 'i' . $art ] = $o;
}
function mxtp_gruppe_label( $art, $name ) { foreach ( mxtp_gruppen( $art ) as $g ) { if ( $g[1] === $name ) { return trim( $g[0] . ' ' . $g[1] ); } } return (string) $name; }
function mxtp_aspekt( $art, $wort ) { if ( 'gf' !== $art || ! function_exists( 'mxgf_zuordnung' ) ) { return ''; } return (string) ( mxgf_zuordnung()[ $wort ] ?? '' ); }
function mxtp_treffer( $art, $x ) { return array( 'w' => (string) $x[0], 'g' => (string) $x[1], 'a' => mxtp_aspekt( $art, (string) $x[0] ), 'neu' => 0, 'bek' => 1 ); }

/*
 * Seit 1.1012.0: aus eingetippten Sätzen das Kernwort machen und vorhandene Wörter auch in anderen Feldern finden.
 * „Habe Kopfschmerzen“ unter Gefühl wird so zu „Kopfschmerz“ (Körper) und landet nicht mehr in „Neue Wörter“.
 */
// Füllwörter am Anfang (z. B. „habe“, „ich bin“, „fühle mich“, „sehr“) und am Ende („heute“, „sein“). Ein einzelnes Wort bleibt immer stehen. Gleiche Liste im Skript: FW, EW
function mxtp_fuell() {
	return array( 'ich', 'habe', 'hab', 'hatte', 'haette', 'bin', 'war', 'fuehle', 'fuehl', 'fuehlte', 'mich', 'mir', 'es', 'ist', 'etwas', 'bisschen', 'bissl', 'ein', 'eine', 'einen',
		'leicht', 'leichte', 'leichten', 'leichter', 'stark', 'starke', 'starken', 'starker', 'sehr', 'total', 'voll', 'richtig', 'extrem', 'mega', 'echt', 'heute', 'gerade', 'grade',
		'immer', 'noch', 'wieder', 'irgendwie', 'so', 'ziemlich', 'mal', 'schon', 'auch' );
}
function mxtp_fuell_ende() { return array( 'heute', 'gerade', 'grade', 'sein', 'haben', 'gehabt', 'gewesen', 'mal', 'wieder' ); }
function mxtp_kern( $w ) {
	$l = preg_split( '/\s+/u', trim( (string) $w ), -1, PREG_SPLIT_NO_EMPTY ); if ( ! $l ) { return ''; }
	$fa = array_flip( mxtp_fuell() ); $fe = array_flip( mxtp_fuell_ende() );
	while ( count( $l ) > 1 && isset( $fa[ mxtp_norm( $l[0] ) ] ) ) { array_shift( $l ); }
	while ( count( $l ) > 1 && isset( $fe[ mxtp_norm( $l[ count( $l ) - 1 ] ) ] ) ) { array_pop( $l ); }
	return mxtp_wort( implode( ' ', $l ) );
}
// Wortformen zum Vergleichen: Mehrzahl und Einzahl („Kopfschmerzen“ = „Kopfschmerz“). Gleiche Regel im Skript: formen()
function mxtp_formen( $n ) {
	$o = array( $n ); if ( strlen( $n ) < 4 ) { return $o; }
	foreach ( array( 'en', 'n', 'e', 's' ) as $e ) { $k = strlen( $n ) - strlen( $e ); if ( $k >= 4 && substr( $n, $k ) === $e ) { $o[] = substr( $n, 0, $k ); } }
	foreach ( array( 'en', 'n', 'e' ) as $e ) { $o[] = $n . $e; }
	return $o;
}
// Felder, in denen zusätzlich gesucht wird, wenn ein Wort im eigenen Feld fehlt (z. B. ein Körperwort unter Gefühl). Gleiche Liste im Skript: QU
function mxtp_quellen() { return array( 'gf', 'ko_besch', 'zy_besch', 'ern_reakt' ); }
// Ein vorhandenes Wort aus einem anderen Feld: Kategorie mit dem Namen des Felds („🧠 Kopf und Nerven · Körper“)
function mxtp_treffer_fremd( $f, $x ) { return array( 'w' => (string) $x[0], 'g' => trim( (string) $x[1] . ' · ' . ( mxtp_arten()[ $f ][0] ?? '' ) ), 'a' => '', 'neu' => 0, 'bek' => 1, 'f' => (string) $f ); }
// In einem Feld suchen: Liste mit Wortformen, dazu ein bereits zugeordnetes Wort (gl, auch in einem anderen Feld: ga)
function mxtp_suche_feld( $art, $n ) {
	$ix = mxtp_index( $art ); foreach ( mxtp_formen( $n ) as $k ) { if ( isset( $ix[ $k ] ) ) { return mxtp_treffer( $art, $ix[ $k ] ); } }
	$x = mxtp_auto()[ $art ][ $n ] ?? null; $gl = is_array( $x ) ? (string) ( $x['gl'] ?? '' ) : ''; if ( '' === $gl ) { return null; }
	if ( isset( $ix[ mxtp_norm( $gl ) ] ) ) { return mxtp_treffer( $art, $ix[ mxtp_norm( $gl ) ] ); }
	$ga = (string) ( $x['ga'] ?? '' ); if ( '' !== $ga && $ga !== $art && isset( mxtp_arten()[ $ga ] ) ) { $i2 = mxtp_index( $ga ); if ( isset( $i2[ mxtp_norm( $gl ) ] ) ) { return mxtp_treffer_fremd( $ga, $i2[ mxtp_norm( $gl ) ] ); } }
	return null;
}
// Ein vorhandenes Wort in den anderen Feldern (nur Liste und Wortformen, keine Tippfehler)
function mxtp_suche_fremd( $art, $n ) {
	foreach ( mxtp_quellen() as $f ) { if ( $f === $art || ! isset( mxtp_arten()[ $f ] ) ) { continue; } $ix = mxtp_index( $f ); foreach ( mxtp_formen( $n ) as $k ) { if ( isset( $ix[ $k ] ) ) { return mxtp_treffer_fremd( $f, $ix[ $k ] ); } } }
	return null;
}
// Gibt es das Wort schon (in diesem oder einem anderen Feld)? Rückgabe wie mxtp_finden oder null
function mxtp_vorhanden( $art, $roh ) { $f = mxtp_finden( $art, $roh, false ); return $f && 0 === (int) $f['neu'] ? $f : null; }

/*
 * Ein getipptes Wort nachschlagen (ohne KI). Rückgabe: array( w Wort, g Kategorie, a Hauptaspekt, neu 0/1, bek 0/1, f anderes Feld ).
 * Reihenfolge: Liste (mit Wortformen), „… sein“, Kernwort ohne Füllwörter, dasselbe Wort in einem anderen Feld, bekannte neue Wörter, Tippfehler (ein bis zwei Buchstaben daneben).
 * bek = 0: das Wort ist noch nirgends einsortiert; es wird dann als Kernwort („Habe Kopfweh“ → „Kopfweh“) weitergegeben.
 * $offen = false: nur vorhandene Wörter, keine neuen (für mxtp_vorhanden).
 */
function mxtp_finden( $art, $roh, $offen = true ) {
	$w = mxtp_wort( $roh ); if ( '' === $w || ! isset( mxtp_arten()[ $art ] ) ) { return null; }
	$n = mxtp_norm( $w ); $ix = mxtp_index( $art ); if ( '' === $n ) { return null; }
	$r = mxtp_suche_feld( $art, $n ); if ( $r ) { return $r; }
	foreach ( array( 'sein', 'gefuehl' ) as $end ) { $k = strlen( $n ) - strlen( $end ); if ( $k >= 4 && substr( $n, $k ) === $end && isset( $ix[ substr( $n, 0, $k ) ] ) ) { return mxtp_treffer( $art, $ix[ substr( $n, 0, $k ) ] ); } } // „genervt sein“
	$kw = mxtp_kern( $w ); $kn = mxtp_norm( $kw ); if ( '' === $kn ) { $kw = $w; $kn = $n; }
	if ( $kn !== $n ) { $r = mxtp_suche_feld( $art, $kn ); if ( $r ) { return $r; } }
	$r = mxtp_suche_fremd( $art, $kn ); if ( $r ) { return $r; }
	$au = (array) ( mxtp_auto()[ $art ] ?? array() );
	foreach ( $offen ? array_unique( array( $n, $kn ) ) : array() as $k0 ) {
		if ( ! isset( $au[ $k0 ] ) ) { continue; }
		$x = $au[ $k0 ]; $g = (string) ( $x['g'] ?? '' ); $bek = '' !== $g || ! empty( $x['ki'] ) || 0 !== (int) ( $x['ok'] ?? 0 ) ? 1 : 0;
		return array( 'w' => (string) $x['w'], 'g' => '' !== $g ? mxtp_gruppe_label( $art, $g ) : '', 'a' => 'gf' === $art ? (string) ( $x['a'] ?? '' ) : '', 'neu' => 1, 'bek' => $bek );
	}
	$len = strlen( $kn );
	if ( $len >= 4 ) { // Tippfehler: genau ein bester Treffer mit höchstens einem (ab 9 Buchstaben zwei) falschen Buchstaben
		$max = $len >= 9 ? 2 : 1; $best = null; $bd = 99; $gleich = 0;
		foreach ( $ix as $k => $x ) { if ( abs( strlen( $k ) - $len ) > $max || $k[0] !== $kn[0] ) { continue; } $d = levenshtein( $kn, $k ); if ( $d > $max ) { continue; } if ( $d < $bd ) { $bd = $d; $best = $x; $gleich = 1; } elseif ( $d === $bd ) { $gleich++; } }
		if ( $best && 1 === $gleich ) { return mxtp_treffer( $art, $best ); }
	}
	return $offen ? array( 'w' => $kw, 'g' => '', 'a' => '', 'neu' => 1, 'bek' => 0 ) : null;
}
// Für die Speicher-Funktionen: getippte Wörter in ihre gespeicherte Form bringen (ohne KI). Unbekanntes bleibt, wie es getippt wurde, und kommt in die Prüfliste.
function mxtp_liste_sauber( $art, $roh, $max = 25 ) {
	$o = array(); $neu = array();
	foreach ( (array) $roh as $r ) {
		if ( ! is_scalar( $r ) ) { continue; } $f = mxtp_finden( $art, (string) $r ); if ( ! $f || in_array( $f['w'], $o, true ) ) { continue; }
		$o[] = $f['w']; if ( ! $f['bek'] ) { $neu[] = $f['w']; } if ( count( $o ) >= $max ) { break; }
	}
	if ( $neu ) { mxtp_merken( $art, $neu ); }
	return $o;
}
// Dasselbe für ein einzelnes Wort ('' = nichts)
function mxtp_eins_sauber( $art, $roh ) { $l = mxtp_liste_sauber( $art, array( $roh ), 1 ); return $l ? $l[0] : ''; }
// Ganzer Satz statt eines Gefühls („Morgens traurig später richtig gut“)? Solche Einträge bleiben bei der Person, kommen aber nicht in die Prüfliste und nicht zur KI (seit 1.989.0). Gleiche Regel im Skript: satz()
function mxtp_satz( $art, $w ) {
	if ( 'gf' !== $art ) { return false; } $l = preg_split( '/\s+/u', trim( (string) $w ), -1, PREG_SPLIT_NO_EMPTY ); $n = count( (array) $l );
	return $n >= 5 || ( $n >= 3 && 1 === preg_match( '/(^|\s)(morgens|vormittags|mittags|nachmittags|abends|nachts|tagsüber|später|danach|dann|zuerst|anfangs)(\s|$)/iu', (string) $w ) );
}
// Unbekannte Wörter in die Prüfliste legen (noch ohne Kategorie)
function mxtp_merken( $art, $woerter ) {
	$a = mxtp_auto(); $da = false;
	foreach ( (array) $woerter as $w ) { $n = mxtp_norm( $w ); if ( '' === $n || isset( $a[ $art ][ $n ] ) || mxtp_satz( $art, $w ) ) { continue; } $a[ $art ][ $n ] = array( 'w' => (string) $w, 'g' => '', 'a' => '', 'gl' => '', 'ok' => 0, 'ki' => 0, 'ts' => time(), 'u' => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0 ); $da = true; }
	if ( $da ) { mxtp_auto_save( $a ); }
}
// Wort -> Hauptaspekt für die neuen Gefühle (für mxgf_zuordnung) und Wort -> Kategorie (für die Gruppen im Logbuch)
function mxtp_auto_zu() { $o = array(); foreach ( (array) ( mxtp_auto()['gf'] ?? array() ) as $x ) { if ( '' === (string) ( $x['gl'] ?? '' ) && -1 !== (int) ( $x['ok'] ?? 0 ) ) { $o[ (string) $x['w'] ] = (string) ( $x['a'] ?? '' ); } } return $o; }
function mxtp_auto_kat( $wort ) { $x = mxtp_auto()['gf'][ mxtp_norm( $wort ) ] ?? null; return is_array( $x ) ? (string) ( $x['g'] ?? '' ) : ''; }

// ---------------------------------------------------------------------------
// KI: ein unbekanntes Wort einsortieren (einmal je Wort, das Ergebnis gilt danach für alle)
// ---------------------------------------------------------------------------
function mxtp_ki_frei( $uid ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return false; }
	if ( function_exists( 'user_can' ) && user_can( $uid, 'manage_options' ) ) { return true; }
	$z = (array) get_user_meta( $uid, 'mxtp_kn', true ); return (int) ( $z[ gmdate( 'Y-m-d' ) ] ?? 0 ) < 25;
}
// Was das Wort beschreibt (Text für die KI), je Feld
function mxtp_was() {
	return array( 'gf' => 'ein Gefühl oder eine Stimmung', 'ko_besch' => 'eine körperliche Beschwerde oder ein Körpergefühl', 'zy_besch' => 'eine Beschwerde rund um den Zyklus', 'ern_reakt' => 'eine Reaktion des Körpers auf das Essen',
		'tr_ausl' => 'einen Auslöser für einen Trigger (wodurch sich jemand getriggert fühlt)', 'be_gedanken' => 'etwas, das in einer Beziehung gerade da ist (Gefühl, Gedanke, Körper)', 'be_koerper' => 'eine Reaktion des Körpers in der Beziehung', 'be_rolle' => 'wie jemand gerade in der Beziehung ist' );
}
// Wörter der anderen Felder für die KI (nur zum Erkennen eines vorhandenen Worts, seit 1.1012.0)
function mxtp_fremd_text( $art, $je = 40 ) {
	$t = array(); foreach ( mxtp_quellen() as $f ) { if ( $f === $art || ! isset( mxtp_arten()[ $f ] ) ) { continue; } $l = array(); foreach ( mxtp_gruppen( $f ) as $g ) { foreach ( array_slice( (array) $g[2], 0, $je ) as $w ) { $l[] = (string) $w; } } if ( $l ) { $t[] = '- ' . mxtp_arten()[ $f ][0] . ': ' . implode( ', ', array_values( array_unique( $l ) ) ); } }
	return implode( "\n", $t );
}
// Ein von der KI genanntes vorhandenes Wort: array( Wort, Feld ) oder null. Erst im eigenen Feld, dann in den anderen.
function mxtp_ki_wort( $art, $roh ) {
	$n = is_scalar( $roh ) ? mxtp_norm( (string) $roh ) : ''; if ( '' === $n ) { return null; }
	$ix = mxtp_index( $art ); if ( isset( $ix[ $n ] ) ) { return array( $ix[ $n ][0], $art ); }
	foreach ( mxtp_quellen() as $f ) { if ( $f === $art || ! isset( mxtp_arten()[ $f ] ) ) { continue; } $i2 = mxtp_index( $f ); if ( isset( $i2[ $n ] ) ) { return array( $i2[ $n ][0], $f ); } }
	return null;
}
function mxtp_ki( $art, $wort ) {
	$gr = mxtp_gruppen( $art ); if ( ! $gr || ! function_exists( 'mxw_claude' ) ) { return null; }
	$uid = get_current_user_id(); $heute = gmdate( 'Y-m-d' ); $z = (array) get_user_meta( $uid, 'mxtp_kn', true ); update_user_meta( $uid, 'mxtp_kn', array( $heute => (int) ( $z[ $heute ] ?? 0 ) + 1 ) );
	$kat = array(); foreach ( $gr as $g ) { $kat[] = '- ' . $g[1] . ': ' . implode( ', ', $g[2] ); }
	$was = mxtp_was();
	$sys = 'Du sortierst ein einzelnes Wort ein, das jemand in ein Tagebuch getippt hat. Es beschreibt ' . ( $was[ $art ] ?? 'einen Eintrag' ) . ".\n"
		. "Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n" . ( 'gf' === $art ? '{"gleich":"","kategorie":"","aspekt":""}' : '{"gleich":"","kategorie":""}' ) . "\n\n"
		. "Die Kategorien und ihre Wörter:\n" . implode( "\n", $kat ) . "\n\n"
		. "Bilde zuerst das Kernwort: Lass Füllwörter wie „habe“, „ich bin“, „fühle mich“, „etwas“, „sehr“ oder „heute“ weg (aus „Habe Kopfweh“ wird „Kopfweh“).\n"
		. "gleich: Nur wenn das Kernwort dasselbe meint wie ein vorhandenes Wort und nur anders geschrieben, gebeugt oder ein gleichbedeutendes Wort ist (zum Beispiel ein Hauptwort statt des Eigenschaftsworts, Mehrzahl, ein Tippfehler, mit „sehr“ oder „total“ davor, Kopfweh = Kopfschmerz), trage hier genau dieses vorhandene Wort ein. Erlaubt sind die Wörter der Kategorien unten und die Wörter aus den anderen Feldern. Sonst leer lassen. Ein verwandtes, aber eigenes Wort ist NICHT gleich.\n"
		. "kategorie: genau der Name der Kategorie, in die das Wort am besten passt. Passt das Wort in keine Kategorie oder ist es kein sinnvoller Eintrag, leer lassen.\n"
		. ( 'gf' === $art ? 'aspekt: der innere Anteil (Hauptaspekt), zu dem das Gefühl am ehesten gehört. Erlaubt ist genau einer von: ' . implode( '; ', function_exists( 'mxgf_ober' ) ? mxgf_ober() : array() ) . ". Orientiere dich daran, welchem Hauptaspekt ähnliche Gefühle zugeordnet sind. Ruhige, weite oder spirituelle Zustände ohne inneren Anteil: leer lassen.\n" : '' );
	if ( 'gf' === $art && function_exists( 'mxgf_zuordnung' ) ) { $bsp = array(); foreach ( array_slice( mxgf_zuordnung(), 0, 400, true ) as $w => $a ) { if ( '' !== $a ) { $bsp[ $a ][] = $w; } } $t = array(); foreach ( $bsp as $a => $l ) { $t[] = '- ' . $a . ': ' . implode( ', ', array_slice( $l, 0, 14 ) ); } $sys .= "\nBeispiele für die Zuordnung:\n" . implode( "\n", $t ); }
	$ft = mxtp_fremd_text( $art ); if ( '' !== $ft ) { $sys .= "\n\nWörter aus anderen Feldern (nur für gleich; trifft eines zu, lass kategorie und aspekt leer):\n" . $ft; }
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $wort ) ), 120, 'tippfeld' );
	if ( ! $ok ) { return null; }
	$j = preg_match( '/\{.*\}/s', (string) $out, $m ) ? json_decode( $m[0], true ) : null; if ( ! is_array( $j ) ) { return null; }
	$vw = mxtp_ki_wort( $art, $j['gleich'] ?? '' ); $gl = $vw ? (string) $vw[0] : ''; $ga = $vw && $vw[1] !== $art ? (string) $vw[1] : '';
	$g = ''; $k = isset( $j['kategorie'] ) && is_scalar( $j['kategorie'] ) ? trim( (string) $j['kategorie'] ) : ''; foreach ( $gr as $x ) { if ( 0 === strcasecmp( $x[1], $k ) ) { $g = $x[1]; } }
	$a = ''; if ( 'gf' === $art && function_exists( 'mxgf_ober' ) ) { $w0 = isset( $j['aspekt'] ) && is_scalar( $j['aspekt'] ) ? trim( (string) $j['aspekt'] ) : ''; foreach ( mxgf_ober() as $x ) { if ( 0 === strcasecmp( $x, $w0 ) ) { $a = $x; } } }
	if ( '' !== $ga ) { $g = ''; $a = ''; }
	return array( 'gl' => $gl, 'ga' => $ga, 'g' => $g, 'a' => $a );
}
// Nachschlagen und, wenn nötig und erlaubt, per KI einsortieren. Rückgabe wie mxtp_finden.
function mxtp_einordnen( $art, $roh, $mit_ki = true ) {
	$f = mxtp_finden( $art, $roh ); if ( ! $f || $f['bek'] || mxtp_satz( $art, $f['w'] ) ) { return $f; }
	$uid = get_current_user_id(); $n = mxtp_norm( $f['w'] ); $r = $mit_ki && mxtp_ki_frei( $uid ) ? mxtp_ki( $art, $f['w'] ) : null;
	$a = mxtp_auto(); $alt = (array) ( $a[ $art ][ $n ] ?? array() );
	$a[ $art ][ $n ] = array( 'w' => $f['w'], 'g' => $r ? $r['g'] : '', 'a' => $r ? $r['a'] : '', 'gl' => $r ? $r['gl'] : '', 'ga' => $r ? (string) ( $r['ga'] ?? '' ) : '', 'ok' => $r && '' !== $r['gl'] ? 1 : 0, 'ki' => $r ? 1 : 0, 'ts' => (int) ( $alt['ts'] ?? time() ), 'u' => (int) ( $alt['u'] ?? $uid ) );
	mxtp_auto_save( $a );
	return mxtp_finden( $art, $f['w'] );
}

add_action( 'wp_ajax_mxtp', function () {
	check_ajax_referer( 'mxtp', 'n' );
	if ( ! is_user_logged_in() ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$art = sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ); if ( ! isset( mxtp_arten()[ $art ] ) ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	$ki = empty( $_POST['nk'] ); $l = array(); $teile = preg_split( '/[,;\n]+/u', (string) wp_unslash( $_POST['t'] ?? '' ) );
	foreach ( array_slice( (array) $teile, 0, $ki ? 8 : 40 ) as $t ) {
		$t = trim( (string) $t ); if ( '' === $t ) { continue; } $f = $ki ? mxtp_einordnen( $art, $t ) : mxtp_finden( $art, $t ); if ( ! $f ) { continue; }
		$l[] = array( 'r' => $t, 'w' => $f['w'], 'g' => $f['g'], 'a' => $f['a'], 'neu' => (int) $f['neu'] );
	}
	wp_send_json_success( array( 'l' => $l ) );
} );

// ---------------------------------------------------------------------------
// Recherche für die Admin-Prüfliste: die KI schlägt das Wort im Internet nach, erklärt es kurz und schlägt Kategorie (und Hauptaspekt) vor.
// Rückgabe: array( true, array( bed, g, a, grund, q ) ) oder array( false, Fehlertext ).
// ---------------------------------------------------------------------------
function mxtp_recherche( $art, $wort, $suche = true, $fremd = true ) {
	$gr = mxtp_gruppen( $art ); if ( ! $gr ) { return array( false, 'Dieses Feld kenne ich nicht.' ); }
	if ( function_exists( 'mxp_bud_pruefen' ) ) { $bm = mxp_bud_pruefen( 'tippfeld' ); if ( '' !== $bm ) { return array( false, $bm ); } }
	$s = get_option( 'ytab_settings', array() ); $key = is_array( $s ) && ! empty( $s['claude_api_key'] ) ? $s['claude_api_key'] : '';
	if ( '' === $key && defined( 'MX_CLAUDE_API_KEY' ) ) { $key = trim( (string) MX_CLAUDE_API_KEY ); }
	if ( '' === $key ) { return array( false, 'Es fehlt der Claude-API-Key (Matrixxer Core → Zugangsdaten).' ); }
	$kat = array(); foreach ( $gr as $g ) { $kat[] = '- ' . $g[1] . ': ' . implode( ', ', array_slice( (array) $g[2], 0, 25 ) ); }
	$was = mxtp_was(); $ober = 'gf' === $art && function_exists( 'mxgf_ober' ) ? mxgf_ober() : array();
	$sys = 'Du hilfst der Betreiberin einer Selbsterkenntnis-App, ein Wort einzusortieren, das ein Mitglied in sein Tagebuch getippt hat. Es beschreibt ' . ( $was[ $art ] ?? 'einen Eintrag' ) . ". Die Betreiberin kennt das Wort oft selbst nicht.\n"
		. "Schlage das Wort bei Bedarf im Internet nach (Fachwort, Abkürzung wie „Li.“ für links, Redewendung, Beschwerde, Gefühl). Suche nur so viel wie nötig.\n"
		. "Antworte am Ende NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n" . '{"bedeutung":"","vorhanden":"","feld":"","kategorie":"","neue_kategorie":"","aspekt":"","grund":""}' . "\n\n"
		. "bedeutung: ein bis zwei einfache Sätze auf Deutsch (Du-Form nicht nötig): Was bedeutet das Wort?\n"
		. "vorhanden: Oft ist es ein ganzer Satz („Habe Kopfweh“). Bilde das Kernwort ohne Füllwörter. Meint es dasselbe wie ein vorhandenes Wort (unten in den Kategorien oder in den anderen Feldern, auch gleichbedeutend oder in anderer Form, z. B. Kopfweh = Kopfschmerz), trage genau dieses vorhandene Wort ein. Sonst leer lassen.\n"
		. ( $fremd ? 'feld: der Schlüssel des Feldes, in das das Wort wirklich gehört. Das Mitglied hat es unter „' . $art . '“ getippt, vielleicht aber im falschen Feld (z. B. eine Körperempfindung unter Gefühl). Erlaubt: ' . implode( '; ', array_map( function ( $k, $v ) { return $k . ' = ' . $v; }, array_keys( $was ), $was ) ) . ". Passt das aktuelle Feld, gib dessen Schlüssel an. Die Kategorie unten gilt nur für das aktuelle Feld; gehört das Wort in ein anderes Feld, lass kategorie, neue_kategorie und aspekt leer.\n" : '' )
		. "kategorie: genau der Name der Kategorie, in die das Wort am besten passt (unten). Passt keine, leer lassen.\n"
		. ( 'gf' === $art ? '' : "neue_kategorie: nur wenn wirklich keine bestehende Kategorie passt: ein kurzer neuer Kategoriename (höchstens 3 Wörter, wie die vorhandenen). Sonst leer lassen.\n" )
		. ( $ober ? 'aspekt: der innere Anteil (Hauptaspekt), zu dem das Gefühl am ehesten gehört. Erlaubt ist genau einer von: ' . implode( '; ', $ober ) . ". Passt keiner, leer lassen.\n" : '' )
		. "grund: ein Satz: Warum passt das Wort in diese Kategorie" . ( $ober ? ' und zu diesem Hauptaspekt' : '' ) . "?\n"
		. "Schreibe keine Hinweise wie „ärztlich abklären“ oder „sprich mit einem Arzt“.\n\n"
		. "Die Kategorien und ihre Wörter:\n" . implode( "\n", $kat ) . "\n";
	$ft = mxtp_fremd_text( $art, 25 ); if ( '' !== $ft ) { $sys .= "\nWörter aus anderen Feldern (nur für vorhanden):\n" . $ft . "\n"; }
	if ( $ober && function_exists( 'mxgf_zuordnung' ) ) { $bsp = array(); foreach ( array_slice( mxgf_zuordnung(), 0, 400, true ) as $w => $a ) { if ( '' !== $a ) { $bsp[ $a ][] = $w; } } $t = array(); foreach ( $bsp as $a => $l ) { $t[] = '- ' . $a . ': ' . implode( ', ', array_slice( $l, 0, 14 ) ); } $sys .= "\nBeispiele, wie Gefühle den Hauptaspekten zugeordnet sind:\n" . implode( "\n", $t ) . "\n"; }
	$body = array( 'model' => 'claude-sonnet-5', 'max_tokens' => 1500, 'system' => $sys, 'messages' => array( array( 'role' => 'user', 'content' => $wort ) ),
		'thinking' => array( 'type' => 'disabled' ) ); if ( $suche ) { $body['tools'] = array( array( 'type' => 'web_search_20250305', 'name' => 'web_search', 'max_uses' => 3 ) ); }
	$post = function ( $b ) use ( $key ) { return wp_remote_post( 'https://api.anthropic.com/v1/messages', array( 'timeout' => 100, 'headers' => array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' ), 'body' => wp_json_encode( $b ) ) ); };
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 150 ); } // phpcs:ignore
	$res = $post( $body );
	if ( ! is_wp_error( $res ) && 400 === (int) wp_remote_retrieve_response_code( $res ) && false !== stripos( (string) wp_remote_retrieve_body( $res ), 'thinking' ) ) { unset( $body['thinking'] ); $body['max_tokens'] = 6000; $res = $post( $body ); }
	if ( is_wp_error( $res ) ) { return array( false, 'Keine Verbindung zu Claude: ' . $res->get_error_message() ); }
	$code = (int) wp_remote_retrieve_response_code( $res ); $b = json_decode( wp_remote_retrieve_body( $res ), true ); $msg = is_array( $b ) ? (string) ( $b['error']['message'] ?? '' ) : '';
	if ( 200 !== $code ) { return array( false, ( false !== stripos( $msg, 'web_search' ) || false !== stripos( $msg, 'web search' ) ? 'Die Websuche ist im Anthropic-Konto wohl noch nicht freigeschaltet (in der Anthropic Console die Websuche aktivieren). ' : '' ) . 'Claude antwortete mit HTTP ' . $code . ( '' !== $msg ? ': ' . $msg : '' ) ); }
	if ( function_exists( 'mxp_kosten_log' ) && ! empty( $b['usage'] ) ) { mxp_kosten_log( 'tippfeld', (array) $b['usage'] ); }
	$txt = ''; $q = array();
	foreach ( (array) ( $b['content'] ?? array() ) as $blk ) {
		if ( 'text' === ( $blk['type'] ?? '' ) ) { $txt .= (string) ( $blk['text'] ?? '' ); }
		elseif ( 'web_search_tool_result' === ( $blk['type'] ?? '' ) && is_array( $blk['content'] ?? null ) ) { foreach ( $blk['content'] as $r ) { if ( ! empty( $r['url'] ) && count( $q ) < 3 ) { $q[] = array( mb_substr( (string) ( $r['title'] ?? $r['url'] ), 0, 80 ), esc_url_raw( (string) $r['url'] ) ); } } }
	}
	$j = null; if ( preg_match_all( '/\{[^{}]*\}/s', $txt, $mm ) ) { foreach ( array_reverse( $mm[0] ) as $c ) { $d = json_decode( $c, true ); if ( is_array( $d ) && isset( $d['kategorie'] ) ) { $j = $d; break; } } }
	if ( ! is_array( $j ) ) { return array( false, 'Die KI hat keine verwertbare Antwort geliefert. Bitte noch einmal versuchen.' ); }
	$k = isset( $j['kategorie'] ) && is_scalar( $j['kategorie'] ) ? trim( (string) $j['kategorie'] ) : ''; $g = ''; foreach ( $gr as $x ) { if ( 0 === strcasecmp( $x[1], $k ) ) { $g = $x[1]; } }
	$ng = ''; if ( '' === $g && 'gf' !== $art && isset( $j['neue_kategorie'] ) && is_scalar( $j['neue_kategorie'] ) ) { $ng = mxtp_wort( (string) $j['neue_kategorie'] ); foreach ( $gr as $x ) { if ( 0 === strcasecmp( $x[1], $ng ) ) { $g = $x[1]; $ng = ''; } } }
	$a0 = isset( $j['aspekt'] ) && is_scalar( $j['aspekt'] ) ? trim( (string) $j['aspekt'] ) : ''; $a = ''; foreach ( $ober as $x ) { if ( 0 === strcasecmp( $x, $a0 ) ) { $a = $x; } }
	$f = $fremd && isset( $j['feld'] ) && is_scalar( $j['feld'] ) ? sanitize_key( (string) $j['feld'] ) : '';
	$vw = mxtp_ki_wort( $art, $j['vorhanden'] ?? '' );
	$erg = array( 'bed' => mb_substr( trim( (string) ( $j['bedeutung'] ?? '' ) ), 0, 500 ), 'g' => $g, 'ng' => $ng, 'a' => $a, 'grund' => mb_substr( trim( (string) ( $j['grund'] ?? '' ) ), 0, 400 ), 'q' => $q, 'f' => '', 'vh' => $vw ? (string) $vw[0] : '', 'vha' => $vw ? (string) $vw[1] : '' );
	if ( '' !== $f && $f !== $art && isset( mxtp_arten()[ $f ] ) ) { // falsches Feld: im richtigen Feld noch einmal einordnen (ohne neue Suche)
		$erg['f'] = $f; $erg['g'] = ''; $erg['ng'] = ''; $erg['a'] = '';
		list( $ok2, $r2 ) = mxtp_recherche( $f, $wort, false, false );
		if ( $ok2 ) { $erg['g'] = $r2['g']; $erg['ng'] = $r2['ng']; $erg['a'] = $r2['a']; if ( '' !== $r2['grund'] ) { $erg['grund'] = $r2['grund']; } if ( '' === $erg['vh'] && '' !== $r2['vh'] ) { $erg['vh'] = $r2['vh']; $erg['vha'] = $r2['vha']; } }
	}
	return array( true, $erg );
}
// Einen Eintrag der Prüfliste in ein anderes Feld verschieben. Im alten Feld bleibt eine Markierung („nur im Eintrag der Person“), damit das Wort dort nicht wieder auftaucht.
function mxtp_verschieben( &$a, $art, $n, $ziel, $x ) {
	if ( ! isset( $a[ $ziel ][ $n ] ) ) { $x['ok'] = 0; $a[ $ziel ][ $n ] = $x; }
	$a[ $art ][ $n ] = array( 'w' => (string) $x['w'], 'g' => '', 'a' => '', 'gl' => '', 'ok' => -1, 'ki' => 1, 'ts' => (int) ( $x['ts'] ?? time() ), 'u' => (int) ( $x['u'] ?? 0 ), 'mv' => $ziel );
}
// Recherche ausführen und in der Prüfliste ablegen. $key = 'art|wort' oder 'alle' (dann bis zu 3 Wörter ohne Recherche). Rückgabe: Meldung.
function mxtp_recherche_lauf( $key ) {
	$key = (string) $key; $liste = array();
	if ( 'alle' === $key ) { foreach ( mxtp_offen() as $x ) { if ( empty( $x['rg'] ) ) { $liste[] = array( $x['art'], $x['n'] ); } } $rest = max( 0, count( $liste ) - 3 ); $liste = array_slice( $liste, 0, 3 ); }
	else { list( $art, $n ) = array_pad( explode( '|', $key, 2 ), 2, '' ); $liste[] = array( $art, $n ); $rest = 0; }
	$a = mxtp_auto(); $fertig = 0; $fehler = '';
	foreach ( $liste as $l ) {
		list( $art, $n ) = $l; if ( ! isset( $a[ $art ][ $n ] ) || ! isset( mxtp_arten()[ $art ] ) ) { continue; }
		list( $ok, $r ) = mxtp_recherche( $art, (string) $a[ $art ][ $n ]['w'] );
		if ( ! $ok ) { $fehler = (string) $r; break; }
		$x = $a[ $art ][ $n ]; $x['rg'] = $r['bed']; $x['rgr'] = $r['grund']; $x['rq'] = $r['q']; $x['ki'] = 1; $x['ng'] = $r['ng']; $x['vh'] = $r['vh']; $x['vha'] = $r['vha'];
		if ( '' !== $r['f'] && $r['f'] !== $art ) { $x['von'] = $art; $x['g'] = $r['g']; $x['a'] = 'gf' === $r['f'] ? $r['a'] : ''; mxtp_verschieben( $a, $art, $n, $r['f'], $x ); $fertig++; continue; }
		if ( '' !== $r['g'] ) { $x['g'] = $r['g']; } if ( 'gf' === $art && '' !== $r['a'] ) { $x['a'] = $r['a']; }
		$a[ $art ][ $n ] = $x; $fertig++;
	}
	if ( $fertig ) { mxtp_auto_save( $a ); }
	if ( $fehler ) { return ( $fertig ? $fertig . ' recherchiert. ' : '' ) . $fehler; }
	if ( ! $fertig ) { return 'Das Wort wurde nicht gefunden.'; }
	return $fertig . ( 1 === $fertig ? ' Wort' : ' Wörter' ) . ' recherchiert. Prüfe die Einordnung unter dem Wort.' . ( $rest ? ' Noch ' . $rest . ' ohne Recherche, tippe noch einmal auf „Alle recherchieren“.' : '' );
}

// ---------------------------------------------------------------------------
// Admin (Posteingang, Reiter „Neue Wörter“): „Neu, bitte prüfen“
// ---------------------------------------------------------------------------
// Offene Wörter nachprüfen (seit 1.1012.0, je Aufruf nur, wenn sich die Prüfliste geändert hat): Gibt es das Wort inzwischen (auch als Kernwort, in anderer Form oder in einem anderen Feld),
// wird es diesem Wort zugeordnet und verschwindet aus der Prüfliste. Sonst wird ein ganzer Satz auf sein Kernwort gekürzt („Habe Kopfweh“ → „Kopfweh“).
function mxtp_nachpruefen() {
	$a = mxtp_auto(); $sig = md5( serialize( $a ) ); if ( ( $GLOBALS['mxtp_np'] ?? '' ) === $sig ) { return; } $GLOBALS['mxtp_np'] = $sig; $da = false;
	foreach ( $a as $art => $l ) {
		if ( ! isset( mxtp_arten()[ $art ] ) ) { continue; }
		foreach ( (array) $l as $n => $x ) {
			if ( ! is_array( $x ) || 0 !== (int) ( $x['ok'] ?? 0 ) || '' !== (string) ( $x['gl'] ?? '' ) ) { continue; }
			$w = (string) ( $x['w'] ?? '' ); $v = mxtp_vorhanden( $art, $w );
			if ( $v ) { $a[ $art ][ $n ]['gl'] = (string) $v['w']; $a[ $art ][ $n ]['ga'] = (string) ( $v['f'] ?? '' ); $a[ $art ][ $n ]['ok'] = 1; $da = true; continue; }
			$k = mxtp_kern( $w ); $kn = mxtp_norm( $k ); if ( '' === $kn || $kn === (string) $n ) { continue; }
			if ( ! isset( $a[ $art ][ $kn ] ) ) { $x['w'] = $k; $a[ $art ][ $kn ] = $x; }
			unset( $a[ $art ][ $n ] ); $da = true;
		}
	}
	if ( $da ) { mxtp_auto_save( $a ); }
}
function mxtp_offen() { mxtp_nachpruefen(); $o = array(); foreach ( mxtp_auto() as $art => $l ) { if ( ! isset( mxtp_arten()[ $art ] ) ) { continue; } $ix = mxtp_index( $art ); foreach ( (array) $l as $n => $x ) { if ( isset( $ix[ $n ] ) && 0 === (int) ( $x['ok'] ?? 0 ) ) { continue; } /* steht inzwischen in der festen Liste */ if ( 0 === (int) ( $x['ok'] ?? 0 ) && '' === (string) ( $x['gl'] ?? '' ) ) { $o[] = array( 'art' => (string) $art, 'n' => (string) $n ) + (array) $x; } } } usort( $o, function ( $a, $b ) { return (int) ( $b['ts'] ?? 0 ) <=> (int) ( $a['ts'] ?? 0 ); } ); return $o; }
function mxtp_admin_html( $n ) {
	$off = mxtp_offen(); if ( ! function_exists( 'mxap_form_kopf' ) ) { return ''; }
	$h = '<details class="mxk-card" style="border:2px solid #b8860b;padding:0 14px" open><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:44px;display:flex;align-items:center;gap:8px;color:#8a6500">Neu, bitte prüfen <span class="mxap-b' . ( $off ? '' : ' n' ) . '">' . count( $off ) . '</span></summary>';
	if ( ! $off ) { return $h . '<p class="mxk-small">Gerade ist nichts zu prüfen. Tippt jemand ein Wort, das es noch nicht gibt, sortiert die KI es ein und es erscheint hier.</p></details>'; }
	$ohne = 0; foreach ( $off as $x0 ) { if ( empty( $x0['rg'] ) ) { $ohne++; } }
	$alle = $ohne ? '<p style="margin:0 0 10px"><button type="submit" class="mxap-btn zw" data-w="alle" onclick="this.form.elements.tpki.value=this.getAttribute(\'data-w\')">🔎 Alle recherchieren (' . $ohne . ')</button> <span class="mxk-small">Die KI schlägt die Wörter im Internet nach, je 3 auf einmal.</span></p>' : '';
	$h .= '<p class="mxk-small" style="margin:0 0 6px">Diese Wörter haben Mitglieder neu eingetippt. Die KI hat sie einsortiert. Weißt du nicht, was ein Wort bedeutet, tippe auf „KI recherchieren“. Prüfe Kategorie und Hauptaspekt und wähle „Übernehmen“: Dann sehen alle das Wort als Vorschlag. „Ablehnen“: Das Wort bleibt nur im Eintrag der Person.</p>' . mxap_form_kopf( 'tppr', 0, $n ) . '<input type="hidden" name="tpki" value="">' . $alle . '<div style="padding:4px 0 10px">';
	$ober = function_exists( 'mxgf_ober' ) ? mxgf_ober() : array(); $arten = mxtp_arten(); $st = 'flex:1 1 150px;min-width:0;padding:10px;border-radius:10px;border:1px solid #c9c2e6;font-size:16px';
	foreach ( array_slice( $off, 0, 60 ) as $x ) {
		$art = $x['art']; $fo = ''; foreach ( $arten as $fk => $fv ) { $fo .= '<option value="' . esc_attr( $fk ) . '"' . selected( $art, $fk, false ) . '>Feld: ' . esc_html( $fv[0] ) . '</option>'; } $kat = '<option value="">Ohne Kategorie</option>'; $ng = (string) ( $x['ng'] ?? '' ); if ( '' !== $ng && '' === (string) ( $x['g'] ?? '' ) ) { $kat .= '<option value="__neu__" selected>➕ Neue Kategorie</option>'; } foreach ( mxtp_gruppen( $art ) as $g ) { $kat .= '<option value="' . esc_attr( $g[1] ) . '"' . selected( (string) ( $x['g'] ?? '' ), $g[1], false ) . '>' . esc_html( trim( $g[0] . ' ' . $g[1] ) ) . '</option>'; }
		$asp = ''; if ( 'gf' === $art ) { $asp = '<select name="a[]" aria-label="Hauptaspekt" style="' . $st . '"><option value="">Keinem Hauptaspekt</option>'; foreach ( $ober as $a ) { $asp .= '<option value="' . esc_attr( $a ) . '"' . selected( (string) ( $x['a'] ?? '' ), $a, false ) . '>' . esc_html( $a ) . '</option>'; } $asp .= '</select>'; } else { $asp = '<input type="hidden" name="a[]" value="">'; }
		$rech = '<span style="flex:1 1 100%;display:flex;flex-direction:column;gap:6px">'; if ( ! empty( $x['rg'] ) ) { $qs = ''; foreach ( (array) ( $x['rq'] ?? array() ) as $q ) { $qs .= ' <a href="' . esc_url( (string) $q[1] ) . '" target="_blank" rel="noopener">' . esc_html( (string) $q[0] ) . '</a>'; } $rech .= '<span style="display:block;padding:8px 10px;border-radius:10px;background:#f5efe0;border:1px solid rgba(175,142,63,.35);font-size:14px;line-height:1.4">' . ( ! empty( $x['von'] ) && isset( $arten[ $x['von'] ] ) ? '<b>📍 Eingetippt unter „' . esc_html( $arten[ $x['von'] ][0] ) . '“, gehört aber eher zu „' . esc_html( $arten[ $art ][0] ) . '“.</b> Deshalb steht es jetzt dort.<br>' : '' ) . '<b>🔎 Bedeutung:</b> ' . esc_html( (string) $x['rg'] ) . ( '' !== (string) ( $x['rgr'] ?? '' ) ? '<br><b>Warum diese Einordnung:</b> ' . esc_html( (string) $x['rgr'] ) : '' ) . ( $qs ? '<br><span class="mxk-small">Quellen:' . $qs . '</span>' : '' ) . '</span>'; }
		$vh = mxtp_ki_wort( (string) ( $x['vha'] ?? $art ) ?: $art, (string) ( $x['vh'] ?? '' ) ); $vh_l = '';
		if ( $vh ) { $vi = mxtp_index( $vh[1] )[ mxtp_norm( $vh[0] ) ] ?? null; $vh_l = trim( ( $arten[ $vh[1] ][0] ?? '' ) . ( $vi ? ' › ' . preg_replace( '/^\S+\s+/u', '', (string) $vi[1] ) : '' ) ); $rech .= '<span style="display:block;padding:8px 10px;border-radius:10px;background:#eef6ea;border:1px solid rgba(70,130,60,.35);font-size:14px;line-height:1.4"><b>✅ Gibt es schon:</b> ' . esc_html( $vh[0] ) . ( '' !== $vh_l ? ' (' . esc_html( $vh_l ) . ')' : '' ) . '. Mit „Dem vorhandenen Wort zuordnen“ wird es künftig automatisch dazu.</span>'; }
		$rech .= '<span><button type="submit" class="mxap-btn zw" data-w="' . esc_attr( $art . '|' . $x['n'] ) . '" onclick="this.form.elements.tpki.value=this.getAttribute(\'data-w\')">' . ( empty( $x['rg'] ) ? '🔎 KI recherchieren' : '🔎 Noch einmal recherchieren' ) . '</button></span></span>';
		$h .= '<div class="mxap-f" style="padding:8px 0;display:flex;flex-wrap:wrap;gap:6px 10px;align-items:center"><span style="flex:1 1 100%;min-width:0"><b>' . esc_html( (string) $x['w'] ) . '</b> <span class="mxk-small">· ' . esc_html( $arten[ $art ][0] ) . ( empty( $x['ki'] ) ? ' · noch nicht einsortiert' : '' ) . '</span></span>'
			. $rech
			. '<input type="hidden" name="k[]" value="' . esc_attr( $art . '|' . $x['n'] ) . '"><select name="f[]" aria-label="Feld" style="' . $st . '">' . $fo . '</select>' . ( '' !== $ng ? '<input type="text" name="nk[]" value="' . esc_attr( $ng ) . '" maxlength="40" aria-label="Name der neuen Kategorie" style="' . $st . ';background:#fff;color:#14112b">' : '<input type="hidden" name="nk[]" value="">' ) . '<select name="g[]" aria-label="Kategorie" style="' . $st . '">' . $kat . '</select>' . $asp
			. '<select name="t[]" aria-label="Was soll passieren?" style="' . $st . '"><option value="">Noch offen lassen</option>' . ( $vh ? '<option value="zu" selected>Dem vorhandenen Wort zuordnen: ' . esc_html( $vh[0] ) . '</option>' : '' ) . '<option value="ja">Übernehmen</option><option value="nein">Ablehnen</option><option value="weg">Löschen (ganz entfernen)</option></select></div>';
	}
	return $h . '</div><button type="submit" class="mxap-btn" style="margin:0 0 14px">Speichern</button></form></details>';
}
function mxtp_admin_speichern( $P ) {
	$a = mxtp_auto(); $ja = 0; $nein = 0; $weg = 0; $zuo = 0; $ober = function_exists( 'mxgf_ober' ) ? mxgf_ober() : array();
	$ks = array_values( (array) ( $P['k'] ?? array() ) ); $gs = array_values( (array) ( $P['g'] ?? array() ) ); $as = array_values( (array) ( $P['a'] ?? array() ) ); $ts = array_values( (array) ( $P['t'] ?? array() ) ); $nks = array_values( (array) ( $P['nk'] ?? array() ) ); $fs = array_values( (array) ( $P['f'] ?? array() ) ); $mv = 0;
	foreach ( $ks as $i => $k ) {
		list( $art, $n ) = array_pad( explode( '|', (string) $k, 2 ), 2, '' ); if ( ! isset( $a[ $art ][ $n ] ) || ! isset( mxtp_arten()[ $art ] ) ) { continue; }
		$x = $a[ $art ][ $n ]; $g = ''; foreach ( mxtp_gruppen( $art ) as $gr ) { if ( $gr[1] === (string) ( $gs[ $i ] ?? '' ) ) { $g = $gr[1]; } } if ( '__neu__' === (string) ( $gs[ $i ] ?? '' ) && 'gf' !== $art ) { $nn = mxtp_wort( (string) ( $nks[ $i ] ?? '' ) ); if ( '' !== $nn ) { $g = $nn; foreach ( mxtp_gruppen( $art ) as $gr ) { if ( 0 === strcasecmp( $gr[1], $nn ) ) { $g = $gr[1]; } } } } $as0 = in_array( (string) ( $as[ $i ] ?? '' ), $ober, true ) ? (string) $as[ $i ] : ''; $t = (string) ( $ts[ $i ] ?? '' );
		if ( 'zu' === $t ) { // seit 1.1012.0: dem vorhandenen Wort zuordnen (auch in einem anderen Feld)
			$vh = mxtp_ki_wort( (string) ( $x['vha'] ?? $art ) ?: $art, (string) ( $x['vh'] ?? '' ) ); if ( ! $vh ) { continue; }
			$x['gl'] = (string) $vh[0]; $x['ga'] = $vh[1] !== $art ? (string) $vh[1] : ''; $x['ok'] = 1; $x['g'] = ''; $x['a'] = ''; unset( $x['ng'] ); $a[ $art ][ $n ] = $x; $zuo++; continue;
		}
		$fn = sanitize_key( (string) ( $fs[ $i ] ?? '' ) ); if ( '' !== $fn && $fn !== $art && isset( mxtp_arten()[ $fn ] ) && 'weg' !== $t ) { $x['von'] = $art; $x['g'] = ''; $x['a'] = ''; unset( $x['ng'] ); mxtp_verschieben( $a, $art, $n, $fn, $x ); $mv++; continue; } // seit 1.728.0: Feld geändert
		if ( 'weg' === $t ) { unset( $a[ $art ][ $n ] ); $weg++; continue; } // seit 1.575.4: Wort ganz aus der Prüfliste entfernen
		$x['g'] = $g; $x['a'] = 'gf' === $art ? $as0 : ''; $x['ki'] = 1; if ( '' !== $g ) { unset( $x['ng'] ); }
		if ( 'nein' === $t ) { $x['ok'] = -1; $x['g'] = ''; $x['a'] = ''; $nein++; }
		elseif ( 'ja' === $t ) {
			if ( '' === $g ) { continue; } $ja++;
			if ( 'gf' === $art ) { // in die zentrale Gefühle-Liste übernehmen
				$eig = function_exists( 'mxgf_eigen' ) ? mxgf_eigen() : array(); $eig[ $g ][] = (string) $x['w']; $eig[ $g ] = array_values( array_unique( $eig[ $g ] ) ); update_option( 'mxgf_eigen', $eig, false );
				$zu = function_exists( 'mxgf_zu_opt' ) ? mxgf_zu_opt() : array(); $zu[ (string) $x['w'] ] = '' === $as0 ? '-' : $as0; update_option( 'mxgf_zu', $zu, false ); update_option( 'mxgf_ver', ( function_exists( 'mxgf_ver' ) ? mxgf_ver() : 0 ) + 1, false );
				unset( $a[ $art ][ $n ] ); continue;
			}
			$x['ok'] = 1;
		}
		$a[ $art ][ $n ] = $x;
	}
	mxtp_auto_save( $a );
	return $ja || $nein || $weg || $mv || $zuo ? trim( ( $zuo ? $zuo . ( 1 === $zuo ? ' Wort' : ' Wörter' ) . ' dem vorhandenen Wort zugeordnet. ' : '' ) . ( $mv ? $mv . ( 1 === $mv ? ' Wort' : ' Wörter' ) . ' in ein anderes Feld verschoben. Wähle dort die Kategorie. ' : '' ) . ( $ja ? $ja . ( 1 === $ja ? ' Wort' : ' Wörter' ) . ' übernommen.' : '' ) . ( $nein ? ' ' . $nein . ' abgelehnt.' : '' ) . ( $weg ? ' ' . $weg . ' gelöscht.' : '' ) ) : 'Gespeichert.';
}

// ---------------------------------------------------------------------------
// Ausgabe: Daten, Aussehen und das Feld selbst (window.mxTipp)
// ---------------------------------------------------------------------------
function mxtp_daten() {
	$a = array(); $ph = array(); foreach ( mxtp_arten() as $art => $x ) { $ph[ $art ] = $x[1]; $l = array(); foreach ( mxtp_gruppen( $art ) as $g ) { if ( $g[2] ) { $l[] = array( trim( $g[0] . ' ' . $g[1] ), array_values( array_map( 'strval', $g[2] ) ) ); } } $a[ $art ] = $l; }
	$z = array(); if ( function_exists( 'mxgf_zuordnung' ) ) { foreach ( mxgf_zuordnung() as $w => $as ) { if ( '' !== (string) $as ) { $z[ (string) $w ] = (string) $as; } } }
	$fn = array(); foreach ( mxtp_arten() as $art => $x ) { $fn[ $art ] = $x[0]; }
	return array( 'u' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxtp' ), 'a' => $a, 'z' => $z, 'ph' => $ph, 'fn' => $fn );
}
// Für Formulare, die der Server baut (Essen, bisherige Logbuch-Ansicht): Das Skript macht daraus das Tippfeld und pflegt die versteckten Felder NAME[].
function mxtp_form_html( $art, $name, $sel ) {
	$sel = array_values( array_filter( array_map( 'strval', (array) $sel ), 'strlen' ) ); $h = '';
	foreach ( $sel as $w ) { $h .= '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $w ) . '">'; }
	return '<div class="mxtp-auto" data-art="' . esc_attr( $art ) . '" data-name="' . esc_attr( $name ) . '" data-sel="' . esc_attr( wp_json_encode( $sel ) ) . '">' . $h . '</div>';
}
function mxtp_hier() {
	if ( ! is_user_logged_in() || is_admin() ) { return false; }
	return ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) || ( function_exists( 'mxa_seite_hat' ) && mxa_seite_hat() );
}
function mxtp_html() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return mxtp_css() . '<script>window.mxTippD=' . wp_json_encode( mxtp_daten() ) . ';</script>' . mxtp_js();
}
add_action( 'wp_head', function () { if ( mxtp_hier() ) { echo mxtp_html(); } }, 30 ); // phpcs:ignore WordPress.Security.EscapeOutput

function mxtp_css() {
	$css = <<<'HTML'
<style id="mxtp-css">
.mxtp{display:flex;flex-direction:column;gap:8px;margin:0 0 8px;min-width:0;max-width:100%;text-align:left;box-sizing:border-box}
.mxtp-z{display:grid!important;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:stretch;min-width:0;width:100%;box-sizing:border-box}
.mxtp .mxtp-z input.mxtp-in{display:block!important;float:none!important;width:100%!important;min-width:0!important;max-width:none!important;height:auto!important;min-height:46px!important;margin:0!important;box-sizing:border-box!important;padding:10px 12px!important;border:2px solid #cdbfff!important;border-radius:14px!important;background:#fff!important;color:#14112b!important;font:inherit;font-size:16px!important;font-weight:600;line-height:1.3!important;box-shadow:none!important}
.mxtp .mxtp-z input.mxtp-in:focus{outline:2px solid #14112b;outline-offset:1px}
.mxtp button{font:inherit;margin:0!important;box-shadow:none!important;text-transform:none!important;letter-spacing:0!important;cursor:pointer;float:none!important;box-sizing:border-box!important;line-height:1.2!important}
.mxtp .mxtp-add{display:block!important;width:auto!important;min-width:0!important;max-width:none!important;height:auto!important;min-height:46px!important;padding:0 14px!important;border:0!important;border-radius:14px!important;background:#14112b!important;color:#fff!important;font-size:14.5px!important;font-weight:800!important;white-space:nowrap}
.mxtp .mxtp-add:disabled{opacity:.5}
.mxtp-vs{display:flex;flex-wrap:wrap;gap:6px}
.mxtp-vs:empty,.mxtp-st:empty,.mxtp-aus:empty{display:none}
.mxtp .mxtp-v{display:inline-block!important;width:auto!important;min-width:0!important;max-width:100%!important;height:auto!important;min-height:40px!important;padding:4px 14px!important;border:2px solid #cdbfff!important;border-radius:999px!important;background:#fff!important;color:#14112b!important;font-size:14.5px!important;font-weight:700!important}
.mxtp-st{margin:0;font-size:13.5px;color:#3b3660}
.mxtp-st.f{color:#a3271f;font-weight:700}
.mxtp-hw{margin:0!important;padding:9px 12px;border-radius:10px;border:1px solid #b8923f;background:#f6e9c4!important;font-size:14px;line-height:1.4;font-weight:600;color:#1a1530!important;-webkit-text-fill-color:#1a1530}.mxtp-hw:empty,.mxtp-hw[hidden]{display:none}
.mxtp-aus{display:flex;flex-direction:column;gap:6px}
.mxtp-e{display:flex;align-items:center;gap:8px;min-height:44px;padding:4px 4px 4px 12px;border-radius:12px;background:#fff;border:1px solid #cdbfff;color:#14112b;box-sizing:border-box;max-width:100%}
.mxtp-e>span{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;line-height:1.25}
.mxtp-e b{font-size:15px;font-weight:800;overflow-wrap:anywhere;color:#14112b}
.mxtp-e small{font-size:12.5px;color:#3b3660;overflow-wrap:anywhere}
.mxtp .mxtp-x{display:block!important;flex:0 0 40px!important;width:40px!important;min-width:40px!important;max-width:40px!important;height:40px!important;min-height:0!important;padding:0!important;border:0!important;border-radius:10px!important;background:transparent!important;color:#14112b!important;font-size:16px!important;font-weight:800!important}
.mxtp-l{display:flex;flex-direction:column;gap:8px;margin:2px 0 0}
.mxtp-lh{margin:0;font-size:13.5px;font-weight:700;color:#3b3660}
.mxtp-lz{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
.mxtp .mxtp-sl{display:block!important;width:100%!important;max-width:none!important;min-height:46px!important;height:auto!important;margin:0!important;padding:10px 12px!important;border:2px solid #cdbfff!important;border-radius:14px!important;background:#fff!important;color:#14112b!important;-webkit-text-fill-color:#14112b!important;font:inherit;font-size:16px!important;font-weight:600!important;box-shadow:none!important;box-sizing:border-box!important}
.mxtp .mxtp-sl:disabled{opacity:.6}
@media(min-width:700px){.mxtp-lz{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}}
@media(min-width:700px){.mxtp-aus{flex-direction:row;flex-wrap:wrap}.mxtp-e{flex:0 1 auto;max-width:100%}}
</style>
HTML;
	// Themes färben und verbreitern Knöpfe beim Antippen: dieselben Regeln gelten auch für :hover, :focus und :active (modules/110-hover-schutz.php)
	return function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, array( 'mxtp-add', 'mxtp-v', 'mxtp-x' ) ) : $css;
}
function mxtp_js() {
	return <<<'HTML'
<script>(function(){
if(window.mxTipp)return;
var D=window.mxTippD||{},A=D.a||{},Z=D.z||{},IDX={},INFO={};
var el=function(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e};
var norm=function(s){return String(s||"").toLowerCase().replace(/ä/g,"ae").replace(/ö/g,"oe").replace(/ü/g,"ue").replace(/ß/g,"ss").replace(/[^a-z0-9]+/g,"")};
var gross=function(s){s=String(s||"").replace(/[:~,;|=+<>"\\]+/g," ").replace(/\s+/g," ").trim().slice(0,40).trim();return s?s.charAt(0).toUpperCase()+s.slice(1):""};
var idx=function(art){if(IDX[art])return IDX[art];var o={l:[],m:{}};(A[art]||[]).forEach(function(g){(g[1]||[]).forEach(function(w){var n=norm(w);if(!n||o.m[n])return;o.m[n]={w:w,g:g[0],a:art==="gf"?(Z[w]||""):""};o.l.push([n,w])})});IDX[art]=o;return o};
var hole=function(art,txt,nk,cb){var f=new FormData();f.append("action","mxtp");f.append("n",D.n||"");f.append("art",art);f.append("t",txt);if(nk)f.append("nk","1");
 fetch(D.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){cb(j&&j.success&&j.data?(j.data.l||[]):null)}).catch(function(){cb(null)})};
var TZ=/(^|\s)(morgens|vormittags|mittags|nachmittags|abends|nachts|tagsüber|später|danach|dann|zuerst|anfangs)(\s|$)/i;
var satz=function(art,s){if(art!=="gf")return false;s=String(s||"").trim();var n=s.split(/\s+/).length;return n>=5||(n>=3&&TZ.test(s))};
/* seit 1.1012.0: Kernwort ohne Füllwörter („Habe Kopfschmerzen“ → „Kopfschmerzen“), Mehrzahl/Einzahl und vorhandene Wörter aus anderen Feldern. Gleiche Regeln im PHP: mxtp_kern, mxtp_formen, mxtp_quellen */
var FN=D.fn||{},QU=["gf","ko_besch","zy_besch","ern_reakt"],FW={},EW={};
"ich habe hab hatte haette bin war fuehle fuehl fuehlte mich mir es ist etwas bisschen bissl ein eine einen leicht leichte leichten leichter stark starke starken starker sehr total voll richtig extrem mega echt heute gerade grade immer noch wieder irgendwie so ziemlich mal schon auch".split(" ").forEach(function(x){FW[x]=1});
"heute gerade grade sein haben gehabt gewesen mal wieder".split(" ").forEach(function(x){EW[x]=1});
var kern=function(s){var l=String(s||"").trim().split(/\s+/).filter(Boolean);while(l.length>1&&FW[norm(l[0])])l.shift();while(l.length>1&&EW[norm(l[l.length-1])])l.pop();return gross(l.join(" "))};
var formen=function(n){var o=[n];if(n.length<4)return o;["en","n","e","s"].forEach(function(e){if(n.length-e.length>=4&&n.slice(-e.length)===e)o.push(n.slice(0,-e.length))});["en","n","e"].forEach(function(e){o.push(n+e)});return o};
var inArt=function(a,n){var m=idx(a).m,f=formen(n);for(var i=0;i<f.length;i++){if(m[f[i]])return m[f[i]]}return null};
var such=function(art,t){var n=norm(t);if(!n)return null;var h=idx(art).m[n];if(h)return h;var k=norm(kern(t))||n;h=inArt(art,n)||inArt(art,k);if(h)return h;for(var i=0;i<QU.length;i++){var a=QU[i];if(a===art||!A[a])continue;h=inArt(a,k);if(h)return {w:h.w,g:h.g+(FN[a]?" · "+FN[a]:""),a:"",f:a}}return null};
/* o: art (Art der Wörter), sel (gewählt: Liste, bei ein:1 ein Wort), chg(Wert, cb(fehler)) speichert, ein = nur ein Wort, max = Höchstzahl, ph = eigener Platzhalter */
window.mxTipp=function(bd,o){
 var art=A[o.art]?o.art:"gf",ein=!!o.ein,max=o.max||25,I=idx(art),sel=ein?(o.sel?[String(o.sel)]:[]):(o.sel||[]).map(String),gut=sel.slice(),laeuft=0,wartet=null,nach=0;
 var w=el("div","mxtp"),zl=el("div","mxtp-z"),inp=el("input","mxtp-in"),add=el("button","mxtp-add","Eintragen"),vs=el("div","mxtp-vs"),st=el("p","mxtp-st"),hw=el("p","mxtp-hw"),aus=el("div","mxtp-aus");
 inp.type="text";inp.maxLength=120;inp.autocomplete="off";inp.setAttribute("autocapitalize","sentences");inp.setAttribute("enterkeyhint","done");inp.placeholder=o.tph||(D.ph||{})[art]||"Eintippen …";inp.setAttribute("aria-label",inp.placeholder);add.type="button";st.setAttribute("aria-live","polite");
 var info=function(q){var h=I.m[norm(q)];if(h&&h.w===q)return h;return INFO[art+"|"+q]||null};
 var sag=function(t,f){st.textContent=t||"";st.classList.toggle("f",!!f)};
 var wert=function(){return ein?(sel[0]||""):sel.slice()};
 var sende=function(){var v=wert(),merk=sel.slice();if(laeuft){wartet=1;return}laeuft=1;
  o.chg(v,function(er){laeuft=0;if(er){sel=gut.slice();wartet=null;zeige();return}gut=merk;if(wartet){wartet=null;sende()}})};
 var zeige=function(){aus.innerHTML="";sel.forEach(function(q){var r=el("div","mxtp-e"),sp=el("span",""),x=el("button","mxtp-x","✕"),i=info(q),t=[];sp.appendChild(el("b","",q));
   if(i){if(i.g)t.push(i.g);if(art==="gf"&&i.a)t.push("Hauptaspekt: "+i.a)}else if(i===null&&nach===2&&!satz(art,q))t.push("Wird noch einsortiert");
   if(t.length)sp.appendChild(el("small","",t.join(" · ")));x.type="button";x.setAttribute("aria-label",q+" entfernen");
   x.onclick=function(){var k=sel.indexOf(q);if(k<0)return;sel.splice(k,1);zeige();sende()};r.appendChild(sp);r.appendChild(x);aus.appendChild(r)});
  if(!nach){var un=sel.filter(function(q){return !info(q)});if(un.length){nach=1;hole(art,un.join(","),1,function(l){nach=2;(l||[]).forEach(function(r){if(r.g||r.a)INFO[art+"|"+r.r]={w:r.r,g:r.g,a:r.a}});zeige()})}else nach=2}if(typeof ws==="function")ws()};
 var passend=function(q){var a=[],b=[];if(q.length<2)return [a,b];I.l.forEach(function(x){if(sel.indexOf(x[1])>-1)return;var p=x[0].indexOf(q);if(p===0)a.push(x[1]);else if(p>0)b.push(x[1])});
  if(!a.length&&!b.length&&q.length>=4)QU.forEach(function(f){if(f===art||!A[f])return;idx(f).l.forEach(function(x){if(sel.indexOf(x[1])>-1||a.indexOf(x[1])>-1)return;if(x[0].indexOf(q)===0)a.push(x[1])})});return [a,b]};
 /* Angefangenes Wort beim Abschicken: Enter nimmt den ersten Vorschlag, der so beginnt. Beim Verlassen des Felds nur, wenn es genau einen gibt; ein sehr kurzer Rest bleibt sonst im Feld stehen. */
 var fertigTeil=function(t,enter){var q=norm(t);if(!q||I.m[q])return t;var h=such(art,t);if(h)return h.w;q=norm(kern(t))||q;var a=passend(q)[0];if(a.length&&(enter||a.length===1))return a[0];if(!enter&&q.length<4)return null;return t};
 var vorschlag=function(){vs.innerHTML="";var teile=inp.value.split(/[,;]/),q=norm(kern(teile[teile.length-1])),ab=passend(q),a=ab[0],b=ab[1];
  a.concat(b).slice(0,4).forEach(function(q2){var v=el("button","mxtp-v",q2);v.type="button";v.onmousedown=function(e){e.preventDefault()};
   v.onclick=function(){teile[teile.length-1]=q2;inp.value=teile.join(",");los(1);try{inp.focus()}catch(e){}};vs.appendChild(v)})};
 /* enter = 0: das Feld wurde verlassen (oft, weil gerade ein Knopf wie „Speichern“ getippt wird). Die Auswahl gilt sofort, gezeichnet wird einen Moment später, damit sich unter dem Finger nichts verschiebt. */
 var los=function(enter){var roh=inp.value.split(/[,;\n]+/).map(gross).filter(Boolean),teile=[],rest="",mal=enter?function(f){f()}:function(f){setTimeout(f,260)};roh.forEach(function(t,i){var f=i===roh.length-1?fertigTeil(t,enter):t;if(f===null)rest=t;else teile.push(f)});inp.value=rest;mal(function(){vs.innerHTML=""});if(!teile.length)return;
  var sz=teile.filter(function(p){return !such(art,p)&&satz(art,kern(p))});mal(function(){hw.hidden=!sz.length;hw.textContent=sz.length?"Bitte einzelne Gefühle eintragen."+(sz.some(function(p){return TZ.test(p)})?" War es tagsüber anders als abends? Dann trag beides getrennt ein.":""):""});mal(function(){sag("")});
  var offen=[],neu=0,voll=0;
  teile.forEach(function(p){var h=such(art,p),q=h?h.w:p;if(h&&h.f)INFO[art+"|"+h.w]={w:h.w,g:h.g,a:""};if(!h&&!INFO[art+"|"+p]&&sz.indexOf(p)<0)offen.push(p);if(ein){if(sel[0]!==q){sel=[q];neu++}return}if(sel.indexOf(q)>-1)return;if(sel.length>=max){voll=1;return}sel.push(q);neu++});
  if(voll)mal(function(){sag("Mehr als "+max+" gehen hier nicht.",1)});
  mal(zeige);if(!neu)return;sende();
  if(!offen.length)return;mal(function(){sag("Wird einsortiert …")});
  hole(art,offen.join(","),0,function(l){mal(function(){sag(l?"":"Gespeichert. Einsortiert wird es, sobald wieder Verbindung da ist.")});if(!l)return;var anders=0;
   l.forEach(function(r){var roh=gross(r.r),k=sel.indexOf(roh);INFO[art+"|"+r.w]={w:r.w,g:r.g,a:r.a};if(k<0||r.w===roh)return;anders=1;if(sel.indexOf(r.w)>-1)sel.splice(k,1);else sel[k]=r.w});
   mal(zeige);if(anders)sende();else if(o.nach)o.nach()})};
 inp.oninput=vorschlag;
 inp.onkeydown=function(e){if(e.key==="Enter"){e.preventDefault();los(1)}};
 inp.onblur=function(){if(inp.value.trim().length>1)los(0);else vs.innerHTML=""};
 add.onmousedown=function(e){e.preventDefault()};add.onclick=function(){los(1);inp.focus()};
 /* alle Arten (Gefühle, Körper, Zyklus, Essen, Trigger, Beziehung): zusätzlich die Liste mit allen Kategorien als zwei Auswahlfelder (seit 1.696.0, für alle Arten seit 1.697.0): erst die Kategorie, dann das Gefühl; selbst eintippen geht weiter */
 var ws=null,ll=null;
 if((A[art]||[]).length){var lk=el("p","mxtp-lh","Oder aus der Liste wählen:"),rz=el("div","mxtp-lz"),sk=el("select","mxtp-sl"),sw=el("select","mxtp-sl");ll=el("div","mxtp-l");
  sk.setAttribute("aria-label","Kategorie wählen");sw.setAttribute("aria-label",(art==="gf"?"Gefühl wählen":"Eintrag wählen"));
  var opt=function(s,v,t){var o=document.createElement("option");o.value=v;o.textContent=t;s.appendChild(o)};
  opt(sk,"","Kategorie wählen …");A[art].forEach(function(g,i){opt(sk,String(i),g[0])});
  ws=function(){var k=sk.value;sw.innerHTML="";sw.disabled=k==="";opt(sw,"",k===""?"Erst eine Kategorie wählen":(art==="gf"?"Gefühl wählen …":"Eintrag wählen …"));if(k==="")return;(A[art][+k][1]||[]).forEach(function(q){if(sel.indexOf(q)>-1)return;opt(sw,q,q)})};
  sk.onchange=function(){ws();try{sw.focus()}catch(e){}};
  sw.onchange=function(){var q=sw.value;if(!q)return;if(ein)sel=[q];else{if(sel.length>=max){sag("Mehr als "+max+" gehen hier nicht.",1);sw.value="";return}sel.push(q)}sag("");zeige();sende()};
  ws();rz.appendChild(sk);rz.appendChild(sw);ll.appendChild(lk);ll.appendChild(rz)}
 zl.appendChild(inp);zl.appendChild(add);w.appendChild(zl);w.appendChild(vs);w.appendChild(st);w.appendChild(hw);w.appendChild(aus);if(ll)w.appendChild(ll);bd.appendChild(w);zeige();
 return {el:w,wert:wert,setze:function(v){sel=ein?(v?[String(v)]:[]):(v||[]).map(String);gut=sel.slice();zeige()},fertig:function(){if(inp.value.trim().length>1)los(0);return wert()}};
};
var auto=function(){[].forEach.call(document.querySelectorAll(".mxtp-auto:not([data-an])"),function(c){var nm=c.getAttribute("data-name")||"",jn=c.getAttribute("data-join");if(nm.indexOf("__")>-1||(c.closest&&c.closest("template")))return;c.setAttribute("data-an","1");
  var sel=[],T=null,eigen=0;try{sel=JSON.parse(c.getAttribute("data-sel")||"[]")}catch(e){}
  if(jn!==null){ /* ein verstecktes Feld, Wörter mit Trennzeichen (das Feld gehört dem Formular und behält Namen und Kennung) */
   var h=c.querySelector("input[type=hidden]");if(!h)return;var teile=function(v){return String(v||"").split(jn).map(function(x){return x.trim()}).filter(Boolean)},d=Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,"value");
   T=window.mxTipp(c,{art:c.getAttribute("data-art"),max:12,sel:teile(h.value),chg:function(v,cb){eigen=1;h.value=v.join(jn);eigen=0;cb(0);try{h.dispatchEvent(new Event("change",{bubbles:true}))}catch(e){}}});
   try{Object.defineProperty(h,"value",{configurable:true,get:function(){return d.get.call(h)},set:function(v){d.set.call(h,v);if(!eigen)T.setze(teile(v))}})}catch(e){}return}
  [].slice.call(c.querySelectorAll("input[type=hidden]")).forEach(function(i){i.parentNode.removeChild(i)});var hid=el("div","");hid.hidden=true;c.appendChild(hid);
  var setz=function(v){hid.innerHTML="";v.forEach(function(q){var i=document.createElement("input");i.type="hidden";i.name=nm+"[]";i.value=q;hid.appendChild(i)})};setz(sel);
  window.mxTipp(c,{art:c.getAttribute("data-art"),sel:sel,chg:function(v,cb){setz(v);cb(0);try{c.dispatchEvent(new Event("change",{bubbles:true}))}catch(e){}}})})};
var warte=0,spaeter=function(){if(warte)return;warte=setTimeout(function(){warte=0;auto()},40)};
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",auto);else auto();
document.addEventListener("DOMContentLoaded",function(){try{new MutationObserver(function(ms){for(var i=0;i<ms.length;i++){if(ms[i].addedNodes&&ms[i].addedNodes.length){spaeter();return}}}).observe(document.body,{childList:true,subtree:true})}catch(e){}});
})();</script>
HTML;
}
