<?php
/**
 * Essensplan (Reiter in „Ernährung und Supplemente“): ein Vorschlag, was man an einem Tag essen kann, um möglichst alle Vitamine, Mineralstoffe und
 * Spurenelemente zu decken. Beachtet Ernährungsform, Kalorien und Kohlenhydrat-Grenze aus „Mein Bedarf“, dazu Allergien, „Mag ich nicht“ und „Mag ich besonders“.
 *
 * Ohne KI: Die App rechnet selbst aus der festen Lebensmittel-Liste (data/lebensmittel.php) und den Merkmalen in data/essensplan.php.
 * Maßstab: das Minimum nach Berg (wie im Reiter Nährwerte). Daneben steht, ob auch die offiziellen Werte (DGE/ÖGE) gedeckt sind.
 * Natrium zählt nicht mit: Die Werte der Lebensmittel sind ungesalzen, Natrium kommt über das Salzen.
 *
 * Gespeichert wird: die Vorlieben in den Logbuch-Einstellungen ($s['ep']), der aktuelle Vorschlag in user_meta „mxep_plan“.
 * Gestaltung und Skript kommen über den Lader der Nährwerte (includes/naehrwerte.php).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__ ) . '/data/essensplan.php';

function mxep_mahlzeiten() { return array( 'Frühstück', 'Mittag', 'Abendbrot', 'Snack' ); }

// Merkmale eines Lebensmittels zerlegt: r Rolle, ma Mahlzeiten, m Menge, e Einheit, her Herkunft, al Allergene, fam Familie
function mxep_merkmal( $id ) {
	$roh = mxep_merkmale()[ $id ] ?? '';
	if ( '' === $roh ) { return null; }
	$t = array_pad( explode( '|', $roh ), 6, '' );
	$me = array_pad( explode( ' ', $t[2] ), 2, 'g' );
	return array( 'r' => $t[0], 'ma' => $t[1], 'm' => (float) $me[0], 'e' => (string) $me[1], 'her' => $t[3], 'al' => '' === $t[4] ? array() : explode( ',', $t[4] ), 'fam' => $t[5] );
}

// Vorlieben sauber lesen: al = was jemand meidet (Schlüssel aus mxep_meiden), nein = Mag ich nicht, selten = Nur selten, ja = Mag ich besonders (Schlüssel der Lebensmittel),
// mehr und wenig = Lebensmittel-Gruppen (Schlüssel aus mxep_gruppen), von denen jemand gern mehr oder nur wenig möchte,
// berg = Schalter „Nach Dr. Berg“, mz = Mahlzeiten, die der Plan haben soll (f Frühstück, m Mittag, a Abendbrot, s Snack; ohne Angabe alle)
function mxep_pref( $s ) {
	$p = isset( $s['ep'] ) && is_array( $s['ep'] ) ? $s['ep'] : array();
	$mk = mxep_merkmale();
	$liste = function ( $l ) use ( $mk ) {
		$o = array();
		foreach ( (array) $l as $k ) { $k = is_scalar( $k ) ? (string) $k : ''; if ( isset( $mk[ $k ] ) && ! in_array( $k, $o, true ) ) { $o[] = $k; } }
		return array_slice( $o, 0, 80 );
	};
	$str = function ( $l ) { return array_map( 'strval', array_filter( (array) $l, 'is_scalar' ) ); };
	$al = array_values( array_intersect( array_keys( mxep_meiden() ), $str( $p['al'] ?? array() ) ) );
	$nein = $liste( $p['nein'] ?? array() );
	$wenig = array_values( array_intersect( array_keys( mxep_gruppen() ), $str( $p['wenig'] ?? array() ) ) );
	$mehr = array_values( array_diff( array_intersect( array_keys( mxep_gruppen() ), $str( $p['mehr'] ?? array() ) ), $wenig ) );
	$selten = array_values( array_diff( $liste( $p['selten'] ?? array() ), $nein ) );
	$mz = array_values( array_intersect( array( 'f', 'm', 'a', 's' ), $str( $p['mz'] ?? array() ) ) );
	return array( 'al' => $al, 'nein' => $nein, 'ja' => array_values( array_diff( $liste( $p['ja'] ?? array() ), $nein, $selten ) ), 'mehr' => $mehr, 'wenig' => $wenig, 'selten' => $selten,
		'ok' => array_values( array_diff( $liste( $p['ok'] ?? array() ), $nein ) ), 'eine' => empty( $p['eine'] ) ? 0 : 1, 'einf' => empty( $p['einf'] ) ? 0 : 1, 'berg' => empty( $p['berg'] ) ? 0 : 1, 'mz' => $mz ?: array( 'f', 'm', 'a', 's' ) );
}
// „Nach Dr. Berg“ (Healthy Keto): kein Getreide, keine Kartoffeln, kein Mais, keine Hülsenfrüchte (Hummus bleibt), kein Rapsöl, Obst nur Beeren.
// Dazu viel Gemüse (siehe mxep_kandidaten) und kein Snack (der Schalter nimmt den Snack aus den Mahlzeiten). Die Kohlenhydrat-Grenze kommt weiter aus der Ernährungsform.
function mxep_berg_passt( $id, $m ) {
	if ( in_array( mxep_gruppe( $m ), array( 'gt', 'ka', 'hu' ), true ) || in_array( $id, array( 'mais', 'rapsoel' ), true ) ) { return false; }
	return ! ( 'o' === $m['r'] && 'beere' !== $m['fam'] );
}
// Gibt es in dieser Gruppe überhaupt noch etwas, wenn man abzieht, was jemand nicht isst? (Sonst wäre „gern mehr“ dafür sinnlos.)
function mxep_gruppe_moeglich( $gk, $al, $berg = 0 ) {
	foreach ( array_keys( mxep_merkmale() ) as $id ) { $m = mxep_merkmal( $id ); if ( $gk === mxep_gruppe( $m ) && ! array_intersect( $m['al'], $al ) && ( ! $berg || mxep_berg_passt( $id, $m ) ) ) { return true; } }
	return false;
}

// Offizielle Werte (DGE/ÖGE) für diese Person. Ohne Angabe zum Geschlecht gilt der höhere der beiden Werte.
function mxep_dge( $bd ) {
	$o = array();
	foreach ( mxep_dge_tabelle() as $k => $v ) { $o[ $k ] = (float) ( 'm' === $bd['g'] ? $v[0] : ( 'w' === $bd['g'] ? $v[1] : max( $v[0], $v[1] ) ) ); }
	if ( 'w' === $bd['g'] && ( ! empty( $bd['wj'] ) || $bd['alter'] >= 51 ) ) { $o['fe'] = 14.0; }
	return $o;
}

// Reihenfolge der Werte beim Rechnen: alle Stoffe der Lebensmittel-Liste, dazu „khn“ = Kohlenhydrate netto (ohne Ballaststoffe)
function mxep_keys() { static $k = null; if ( null === $k ) { $k = array_merge( mxlm_reihe(), array( 'khn' ) ); } return $k; }

// Ziele für den Plan: je Stoff Minimum nach Berg, offizieller Wert, Optimum und Grenze, dazu Energie und Hauptnährstoffe
function mxep_ziele( $s ) {
	$st = mxlm_stoffe_fuer( $s ); $bw = mxlm_bedarf( $s ); $dge = mxep_dge( mxlm_bd( $s ) ); $gr = mxlm_grenzen(); $pos = array_flip( mxep_keys() ); $z = array();
	foreach ( mxlm_reihe() as $k ) {
		if ( in_array( $k, array( 'en', 'pr', 'ft', 'kh', 'zk', 'gf', 'na' ), true ) || (float) $st[ $k ][2] <= 0 ) { continue; }
		$min = (float) ( $st[ $k ][7] ?? 0 ); $off = (float) ( $dge[ $k ] ?? 0 );
		if ( $min <= 0 && $off <= 0 ) { continue; }
		$z[ $k ] = array( 'n' => $st[ $k ][0], 'u' => $st[ $k ][1], 'min' => $min, 'dge' => $off, 'opt' => isset( $gr[ $k ] ) ? (float) $st[ $k ][2] : 0.0, 'max' => isset( $gr[ $k ] ) && null !== $gr[ $k ][1] ? (float) $gr[ $k ][1] : 0.0, 'b' => $st[ $k ][3], 'i' => $pos[ $k ] );
	}
	// Maßstab fürs Essen („ess“): das Minimum nach Berg. Ist es mit den erlaubten Lebensmitteln dieser Person nicht erreichbar (auch je anderthalb Portionen der sechs reichhaltigsten
	// Lebensmittel am selben Tag schaffen keine 75 %), dann ist Bergs Wert eine Supplement-Dosis: fürs Essen zählt dort der offizielle Wert („sup“), Berg bleibt das Ziel mit Supplement.
	$K = mxep_kandidaten( $s );
	foreach ( $z as $k => $x ) {
		$z[ $k ]['ess'] = $x['min']; $z[ $k ]['sup'] = 0;
		if ( $x['min'] <= 0 || $x['dge'] <= 0 || $x['dge'] >= $x['min'] ) { continue; }
		$l = array(); foreach ( $K as $id => $c ) { if ( 'w' === $c['r'] ) { continue; } $key = '' !== $c['fam'] ? $c['fam'] : $id; $l[ $key ] = max( $l[ $key ] ?? 0.0, $c['v'][ $x['i'] ] ); }
		rsort( $l );
		if ( 1.5 * array_sum( array_slice( $l, 0, 6 ) ) < 0.75 * $x['min'] ) { $z[ $k ]['ess'] = $x['dge']; $z[ $k ]['sup'] = 1; }
	}
	return array( 'z' => $z, 'en' => (float) $bw['w']['en'], 'pr' => (float) $bw['w']['pr'], 'pro' => (float) $bw['pro'], 'kh' => (float) $bw['w']['kh'], 'zk' => (float) $bw['w']['zk'], 'ft' => (float) $bw['w']['ft'], 'form' => $bw['form'], 'ks' => (int) mxlm_bd( $s )['ks'], 'prm' => 1.1 * (float) $bw['pro'] * ( 1 + (int) mxlm_bd( $s )['ks'] / 100 ) );
}

// Alle Lebensmittel, die für diese Person in Frage kommen, mit den Nährwerten ihrer üblichen Portion
function mxep_kandidaten( $s ) {
	$bd = mxlm_bd( $s ); $pf = mxep_pref( $s ); $a = mxlm_alle(); $keys = mxep_keys(); $n = count( $keys ) - 1; $form = $bd['form']; $o = array();
	foreach ( array_keys( mxep_merkmale() ) as $id ) {
		$m = mxep_merkmal( $id );
		if ( ! $m || '-' === $m['r'] || ! isset( $a[ $id ] ) ) { continue; }
		$tier = '' !== $m['her'];
		if ( 'vegan' === $form && $tier ) { continue; }
		if ( 'vegetarisch' === $form && false !== strpbrk( $m['her'], 'fi' ) ) { continue; }
		if ( 'carnivore' === $form && ( ! $tier || ! in_array( $m['r'], array( 'p', 'z', 'f', 'd' ), true ) ) ) { continue; }
		if ( array_intersect( $m['al'], $pf['al'] ) || in_array( $id, $pf['nein'], true ) ) { continue; }
		if ( 'sw' === $bd['pf'] && 'leber' === $m['fam'] ) { continue; } // Schwangerschaft und Stillzeit: keine Leber (Vitamin A)
		if ( $pf['berg'] && ! mxep_berg_passt( $id, $m ) && ! in_array( $id, $pf['ok'], true ) ) { continue; } // Ausnahmen von Berg („Doch erlauben“) gelten
		$g = mxlm_gramm( $id, $m['m'], $m['e'] );
		if ( $g <= 0 ) { continue; }
		$v = array();
		for ( $i = 0; $i < $n; $i++ ) { $v[ $i ] = (float) ( $a[ $id ][4][ $i ] ?? 0 ) * $g / 100; }
		$v[ $n ] = max( 0.0, $v[3] - min( $v[3], $v[4] ) );
		$gk = mxep_gruppe( $m );
		$o[ $id ] = $m + array( 'g' => $g, 'v' => $v, 'n' => (string) $a[ $id ][0], 'ja' => in_array( $id, $pf['ja'], true ) ? 1 : 0, 'gk' => $gk, 'gw' => in_array( $id, $pf['selten'], true ) || in_array( $gk, $pf['wenig'], true ) ? -1 : ( in_array( $gk, $pf['mehr'], true ) || ( $pf['berg'] && 'ge' === $gk ) ? 1 : 0 ) ); // „Nur selten“ wirkt wie „Davon nur wenig“, nur für ein einzelnes Lebensmittel
	}
	return $o;
}

// Aufbau eines Tages: Mahlzeit (0 bis 3), erlaubte Rollen, 1 = darf leer bleiben, 1 = freier Platz (Obst und Nüsse dürfen dort stehen, auch wenn sie sonst
// zu Frühstück oder Snack gehören). $mz = gewählte Mahlzeiten (f, m, a, s). Fallen Mahlzeiten weg, bekommen die übrigen mehr Plätze, damit der Tag satt macht.
function mxep_slots( $form, $mz = array( 'f', 'm', 'a', 's' ), $eine = 0, $einf = 0 ) {
	$ml = array( 'f', 'm', 'a', 's' ); $an = array(); foreach ( $ml as $i => $b ) { if ( in_array( $b, $mz, true ) ) { $an[] = $i; } }
	if ( ! $an ) { $an = array( 0, 1, 2, 3 ); }
	$haupt = count( array_diff( $an, array( 3 ) ) ); $snack = in_array( 3, $an, true ); $o = array();
	if ( $einf && 'carnivore' !== $form ) { // „Höchstens 4 Sachen pro Mahlzeit“: wenige, breite Plätze, der Rechner nimmt dafür größere Portionen
		foreach ( $an as $i ) {
			if ( 0 === $i ) { $o[] = array( 0, 'p', 0, 0 ); $o[] = array( 0, 'gfo', 1, 0 ); $o[] = array( 0, 'nkfo', 1, 1 ); $o[] = array( 0, 'gfd', 1, 0 ); }
			elseif ( 3 === $i ) { $o[] = array( 3, 'no', 1, 0 ); $o[] = array( 3, 'opg', 1, 0 ); }
			else { $o[] = array( $i, 'p', 0, 0 ); $o[] = array( $i, 'g', 0, 0 ); $o[] = array( $i, 'gfk', 1, 0 ); $o[] = array( $i, 'fon', 1, 1 ); }
		}
		return $o;
	}
	if ( 'carnivore' === $form ) {
		$alle = array( array( 0, 'p', 0 ), array( 0, 'z', 1 ), array( 0, 'f', 1 ), array( 1, 'p', 0 ), array( 1, 'z', 1 ), array( 1, 'f', 1 ), array( 2, 'p', 0 ), array( 2, 'z', 1 ), array( 2, 'f', 1 ), array( 3, 'pz', 1 ), array( 3, 'd', 1 ) );
	} else {
		$alle = array(
			array( 0, 'p', 0 ), array( 0, 'o', 1 ), array( 0, 'n', 1 ), array( 0, 'k', 1 ), array( 0, 'gfz', 1 ), array( 0, 'd', 1 ),
			array( 1, 'p', 0 ), array( 1, 'g', 0 ), array( 1, 'g', 1 ), array( 1, 'k', 1 ), array( 1, 'f', 1 ), array( 1, 'zn', 1 ), array( 1, 'w', 1 ),
			array( 2, 'p', 0 ), array( 2, 'g', 0 ), array( 2, 'g', 1 ), array( 2, 'kz', 1 ), array( 2, 'f', 1 ), array( 2, 'w', 1 ),
			array( 3, 'no', 1 ), array( 3, 'opg', 1 ),
		);
	}
	foreach ( $alle as $sl ) { if ( in_array( $sl[0], $an, true ) ) { $o[] = array( $sl[0], $sl[1], $sl[2], 0 ); } }
	foreach ( $an as $i ) {
		if ( 3 === $i ) { continue; }
		if ( 'carnivore' === $form ) { if ( $haupt < 3 && ! $einf ) { $o[] = array( $i, 'p', 1, 0 ); $o[] = array( $i, 'z', 1, 0 ); } continue; }
		if ( ! $snack ) { $o[] = array( $i, 'on', 1, 1 ); }                                             // ohne Snack: Obst oder Nüsse als Abschluss der Mahlzeit
		if ( $haupt < 3 ) { $o[] = array( $i, 'zf', 1, 0 ); $o[] = array( $i, 'on', 1, 1 ); $o[] = array( $i, 'pz', 1, 0 ); } // weniger Mahlzeiten: jede darf größer sein
		if ( $haupt < 2 ) { $o[] = array( $i, 'p', 1, 0 ); $o[] = array( $i, 'g', 1, 0 ); }
	}
	if ( $eine ) { // „Nur eine Eiweißquelle pro Mahlzeit“: Zusatz-Eiweiß (z) fällt aus den Plätzen heraus, Plätze nur für Eiweiß verschwinden
		$n = array(); foreach ( $o as $sl ) { $r = str_replace( 'z', '', $sl[1] ); if ( '' === $r || ( 'pz' === $sl[1] && ! in_array( $sl[0], array( 3 ), true ) ) || ( 'carnivore' === $form && 'z' === $sl[1] ) ) { continue; } $sl[1] = 'carnivore' === $form ? $sl[1] : $r; $n[] = $sl; } $o = $n;
	}
	return $o;
}

// Welche Vielfachen der üblichen Portion sinnvoll sind (ganze Eier und Scheiben, halbe Avocado, aber keine anderthalb Aprikosen)
function mxep_faktoren( $k ) {
	$f = array( 'p' => array( 1, 0.5, 1.5 ), 'g' => array( 1, 1.5, 2 ), 'o' => array( 1, 0.5 ), 'n' => array( 1, 1.5 ), 'f' => array( 1, 0.5, 2 ), 'k' => array( 1, 0.5, 1.5 ), 'z' => array( 1, 0.5 ), 'd' => array( 1 ), 'w' => array( 1 ) )[ $k['r'] ] ?? array( 1 );
	$o = array();
	foreach ( $f as $x ) {
		$m = $k['m'] * $x;
		if ( in_array( $k['e'], array( 'g', 'ml' ), true ) ) { $o[] = $x; continue; }
		if ( abs( $m * 2 - round( $m * 2 ) ) > 0.001 ) { continue; }
		if ( in_array( $k['e'], array( 'st', 'sc', 'bl' ), true ) && abs( $m - round( $m ) ) > 0.001 && $k['m'] > 1 ) { continue; }
		$o[] = $x;
	}
	if ( 'p' === $k['r'] && 'st' === $k['e'] ) { $o = array_values( array_filter( $o, function ( $x ) { return $x >= 1; } ) ); } // Eier: nie nur ein halbes Ei, mindestens die übliche Portion
	if ( ( $k['gw'] ?? 0 ) < 0 ) { $o = array_values( array_filter( $o, function ( $x ) { return $x <= 1; } ) ); } // „Davon nur wenig“: höchstens die übliche Portion
	return $o ?: array( 1 );
}
// Gruppen-Wunsch als Zu- oder Abschlag je Lebensmittel: „gern mehr“ zieht es in den Plan, „nur wenig“ hält es meist heraus
function mxep_gruppen_wert( $k ) { return ( $k['gw'] ?? 0 ) > 0 ? 0.7 : ( ( $k['gw'] ?? 0 ) < 0 ? -1.6 : 0.0 ); }

// Bewertung eines Tages: je Stoff die Deckung (halb Minimum nach Berg, halb offizieller Wert), abzüglich allem, was nicht passt
function mxep_wert( $t, $Z, $anz, $bonus ) {
	$w = (float) $bonus - 0.12 * $anz; $n = count( $t ) - 1;
	foreach ( $Z['z'] as $z ) {
		$v = $t[ $z['i'] ];
		$a = $z['min'] > 0 ? min( 1.0, $v / $z['min'] ) : -1.0; $b = $z['dge'] > 0 ? min( 1.0, $v / $z['dge'] ) : -1.0;
		$w += ( $a < 0 ? $b : ( $b < 0 ? $a : 0.7 * $a + 0.3 * $b ) ) + ( $a >= 0.9 ? 0.9 : 0 ) + ( $a >= 0.995 ? 0.1 : 0 ) + ( $b >= 0.995 ? 0.1 : 0 ); // Ziel: möglichst viele Stoffe mit mindestens 90 % vom Minimum nach Berg
		if ( $z['max'] > 0 && $v > $z['max'] ) { $w -= 3 + 20 * min( 2.0, $v / $z['max'] - 1 ); } elseif ( $z['opt'] > 0 && $v > $z['opt'] ) { $w -= 0.4 * min( 1.0, $v / $z['opt'] - 1 ); }
	}
	$ab = abs( $t[0] - $Z['en'] ) / $Z['en']; if ( $ab > 0.04 ) { $w -= 40 * ( $ab - 0.04 ); }
	if ( $t[ $n ] > $Z['kh'] ) { $w -= 2 + 50 * ( $t[ $n ] - $Z['kh'] ) / max( 20.0, $Z['kh'] ); }
	if ( $t[1] < $Z['pr'] ) { $w -= 10 * ( 1 - $t[1] / $Z['pr'] ); } elseif ( $t[1] > $Z['pro'] ) { $w -= 8 * ( $t[1] / $Z['pro'] - 1 ); }
	if ( $Z['zk'] > 0 && $t[5] > $Z['zk'] ) { $w -= 1.5 * min( 2.0, $t[5] / $Z['zk'] - 1 ); }
	return $w;
}

// „Mag ich besonders“: Das erste Lieblings-Lebensmittel im Plan zählt viel, jedes weitere halb so viel wie das davor (sonst bestünde der Tag nur aus Lieblingen)
function mxep_gern( $n ) { return $n > 0 ? 7.0 * ( 1 - pow( 0.5, $n ) ) : 0.0; }
// Kleiner Zufall je Lebensmittel und Vorschlag (immer gleich für dieselbe Zahl), damit „Anderer Vorschlag“ wirklich anders aussieht
function mxep_zufall( $seed, $id ) { return ( crc32( $seed . '|' . $id ) % 1000 ) / 1000; }

/**
 * Den Tag bauen. $alt = Lebensmittel der letzten Vorschläge als Schlüssel => Abzug (kommen seltener wieder).
 * Rückgabe: array( 'sl' => Liste der Plätze als array( Mahlzeit, Rollen, darf leer bleiben, Lebensmittel, Vielfaches, freier Platz ) )
 */
function mxep_bauen( $s, $seed, $alt = array() ) {
	// Mehrere Anläufe mit leicht anderem Zufall, genommen wird der Tag mit den meisten Stoffen ab 90 % vom Minimum nach Berg (bei Gleichstand der mit der besseren Bewertung)
	$Z = mxep_ziele( $s ); $best = null; $bz = -1; $bw = -1e9;
	for ( $j = 0; $j < 12; $j++ ) {
		$p = mxep_bauen1( $s, 0 === $j ? $seed : $seed * 31 + $j * 7919, $alt ); $t = mxep_summe( $p ); $n = 0;
		foreach ( $Z['z'] as $k => $z ) { if ( $z['min'] > 0 && $t[ $k ] >= 0.9 * $z['min'] ) { $n++; } }
		$ok = abs( $t['en'] - $Z['en'] ) <= 0.09 * $Z['en'] && $t['khn'] <= $Z['kh'] + 1.5 && $t['pr'] >= 0.95 * $Z['pr'] && $t['pr'] <= 1.05 * $Z['pro'];
		foreach ( $Z['z'] as $k => $z ) { if ( $z['max'] > 0 && $t[ $k ] > $z['max'] ) { $ok = false; } }
		$w = $ok ? $n : $n - 100;
		if ( null === $best || $w > $bz ) { $best = $p; $bz = $w; }
	}
	return $best;
}
function mxep_bauen1( $s, $seed, $alt = array() ) {
	$K = mxep_kandidaten( $s ); $Z = mxep_ziele( $s ); $slots = mxep_slots( $Z['form'], mxep_pref( $s )['mz'], mxep_pref( $s )['eine'], mxep_pref( $s )['einf'] ); $ml = array( 'f', 'm', 'a', 's' ); $nk = count( mxep_keys() );
	$bon = array(); $fak = array();
	foreach ( $K as $id => $k ) {
		$b = 0.6 * mxep_zufall( $seed, $id ) - (float) ( $alt[ $id ] ?? 0 ) + mxep_gruppen_wert( $k );
		if ( 'mediterran' === $Z['form'] && ( 'i' === $k['her'] || in_array( $id, array( 'olivenoel', 'oliven', 'feta', 'tomate', 'aubergine', 'zucchini', 'paprika_rot', 'linsen_gekocht', 'kichererbsen_gekocht', 'rucola' ), true ) ) ) { $b += 0.25; }
		$bon[ $id ] = $b; $fak[ $id ] = mxep_faktoren( $k );
	}
	// Wer passt auf welchen Platz
	$pass = array();
	foreach ( $slots as $i => $sl ) {
		$pass[ $i ] = array();
		foreach ( $K as $id => $k ) { if ( false !== strpos( $sl[1], $k['r'] ) && ( $sl[3] || false !== strpos( $k['ma'], $ml[ $sl[0] ] ) ) ) { $pass[ $i ][] = $id; } }
	}
	$bel = array_fill( 0, count( $slots ), null ); $tot = array_fill( 0, $nk, 0.0 ); $anz = 0; $bsum = 0.0; $gern = 0;
	$frei = function ( $id, $i ) use ( &$bel, $K ) {
		foreach ( $bel as $j => $b ) {
			if ( $j === $i || ! $b ) { continue; }
			if ( $b[0] === $id || ( '' !== $K[ $id ]['fam'] && $K[ $b[0] ]['fam'] === $K[ $id ]['fam'] ) ) { return false; }
		}
		return true;
	};
	// Bester Inhalt für einen Platz, wenn alle anderen bleiben, wie sie sind. $nur1 = nur die übliche Portion, $sperre = Lebensmittel, die nicht in Frage kommen
	$best = function ( $i, $nur1 = false, $sperre = array() ) use ( &$bel, &$tot, &$anz, &$bsum, &$gern, $K, $Z, $slots, $pass, $bon, $fak, $frei, $nk ) {
		$cur = $bel[ $i ]; $t0 = $tot; $a0 = $anz; $b0 = $bsum; $g0 = $gern;
		if ( $cur ) { $v = $K[ $cur[0] ]['v']; for ( $q = 0; $q < $nk; $q++ ) { $t0[ $q ] -= $v[ $q ] * $cur[1]; } $a0--; $b0 -= $bon[ $cur[0] ]; $g0 -= $K[ $cur[0] ]['ja']; }
		$bw = $slots[ $i ][2] ? mxep_wert( $t0, $Z, $a0, $b0 + mxep_gern( $g0 ) ) : -1e9; $bx = null;
		foreach ( $pass[ $i ] as $id ) {
			if ( in_array( $id, $sperre, true ) || ! $frei( $id, $i ) ) { continue; }
			$v = $K[ $id ]['v'];
			foreach ( $nur1 ? array( 1 ) : $fak[ $id ] as $x ) {
				$t = $t0; for ( $q = 0; $q < $nk; $q++ ) { $t[ $q ] += $v[ $q ] * $x; }
				$w = mxep_wert( $t, $Z, $a0 + 1, $b0 + $bon[ $id ] + mxep_gern( $g0 + $K[ $id ]['ja'] ) ) - ( 1 == $x ? 0 : 0.05 );
				if ( $w > $bw + 1e-9 ) { $bw = $w; $bx = array( $id, $x ); }
			}
		}
		return array( $bx, $bw );
	};
	$setze = function ( $i, $neu ) use ( &$bel, &$tot, &$anz, &$bsum, &$gern, $K, $bon, $nk ) {
		$cur = $bel[ $i ];
		if ( $cur ) { $v = $K[ $cur[0] ]['v']; for ( $q = 0; $q < $nk; $q++ ) { $tot[ $q ] -= $v[ $q ] * $cur[1]; } $anz--; $bsum -= $bon[ $cur[0] ]; $gern -= $K[ $cur[0] ]['ja']; }
		if ( $neu ) { $v = $K[ $neu[0] ]['v']; for ( $q = 0; $q < $nk; $q++ ) { $tot[ $q ] += $v[ $q ] * $neu[1]; } $anz++; $bsum += $bon[ $neu[0] ]; $gern += $K[ $neu[0] ]['ja']; }
		$bel[ $i ] = $neu;
	};
	// 1. Grundgerüst: erst die Eiweißquellen, dann das Gemüse, dann der Rest
	$folge = array();
	foreach ( array( 'p', 'g', '' ) as $r ) { foreach ( $slots as $i => $sl ) { if ( ! in_array( $i, $folge, true ) && ( '' === $r || ( $r === $sl[1] && ! $sl[2] ) ) ) { $folge[] = $i; } } }
	foreach ( $folge as $i ) { $x = $best( $i, true ); $setze( $i, $x[0] ); }
	// 2. Verbessern: jeden Platz neu prüfen (anderes Lebensmittel, andere Menge, weglassen), bis sich nichts mehr bessert
	for ( $runde = 0; $runde < 14; $runde++ ) {
		$neu = false;
		foreach ( $folge as $i ) {
			$cur = $bel[ $i ]; $x = $best( $i );
			if ( $x[0] !== $cur && ! ( $x[0] && $cur && $x[0][0] === $cur[0] && $x[0][1] == $cur[1] ) ) {
				$jetzt = mxep_wert( $tot, $Z, $anz, $bsum + mxep_gern( $gern ) ) - ( $cur && 1 != $cur[1] ? 0.05 : 0 );
				if ( $x[1] > $jetzt + 1e-6 ) { $setze( $i, $x[0] ); $neu = true; }
			}
		}
		if ( ! $neu ) { break; }
	}
	$o = array();
	foreach ( $slots as $i => $sl ) { $o[] = array( $sl[0], $sl[1], $sl[2], $bel[ $i ] ? $bel[ $i ][0] : '', $bel[ $i ] ? (float) $bel[ $i ][1] : 0.0, $sl[3] ); }
	return array( 'sl' => $o );
}

// Ein Lebensmittel im Plan tauschen: das nächstbeste für denselben Platz, alles andere bleibt. Rückgabe: neuer Plan oder null, wenn es keinen Ersatz gibt.
function mxep_tauschen( $s, $plan, $i ) {
	$K = mxep_kandidaten( $s ); $Z = mxep_ziele( $s ); $ml = array( 'f', 'm', 'a', 's' ); $nk = count( mxep_keys() );
	$sl = $plan['sl'][ $i ] ?? null;
	if ( ! $sl || '' === $sl[3] ) { return null; }
	$sperre = array_merge( array( $sl[3] ), (array) ( $plan['no'][ $i ] ?? array() ) );
	$tot = array_fill( 0, $nk, 0.0 ); $anz = 0; $fam = array(); $ids = array(); $gern = 0;
	foreach ( $plan['sl'] as $j => $x ) {
		if ( $j === $i || '' === $x[3] || ! isset( $K[ $x[3] ] ) ) { continue; }
		for ( $q = 0; $q < $nk; $q++ ) { $tot[ $q ] += $K[ $x[3] ]['v'][ $q ] * $x[4]; }
		$anz++; $ids[] = $x[3]; $gern += $K[ $x[3] ]['ja']; if ( '' !== $K[ $x[3] ]['fam'] ) { $fam[] = $K[ $x[3] ]['fam']; }
	}
	$bw = -1e9; $bx = null;
	foreach ( $K as $id => $k ) {
		if ( false === strpos( $sl[1], $k['r'] ) || ( empty( $sl[5] ) && false === strpos( $k['ma'], $ml[ $sl[0] ] ) ) || in_array( $id, $sperre, true ) || in_array( $id, $ids, true ) || ( '' !== $k['fam'] && in_array( $k['fam'], $fam, true ) ) ) { continue; }
		foreach ( mxep_faktoren( $k ) as $x ) {
			$t = $tot; for ( $q = 0; $q < $nk; $q++ ) { $t[ $q ] += $k['v'][ $q ] * $x; }
			$w = mxep_wert( $t, $Z, $anz + 1, mxep_gern( $gern + $k['ja'] ) + mxep_gruppen_wert( $k ) ) - ( 1 == $x ? 0 : 0.05 );
			if ( $w > $bw ) { $bw = $w; $bx = array( $id, $x ); }
		}
	}
	if ( ! $bx ) { return null; }
	$plan['no'][ $i ] = array_slice( $sperre, -12 );
	$plan['sl'][ $i ][3] = $bx[0]; $plan['sl'][ $i ][4] = (float) $bx[1];
	return $plan;
}

// Summen eines Plans: Stoff => Menge (dazu khn), nur Lebensmittel, die es noch gibt
function mxep_summe( $plan ) {
	$a = mxlm_alle(); $keys = mxep_keys(); $n = count( $keys ) - 1; $t = array_fill_keys( $keys, 0.0 );
	foreach ( (array) ( $plan['sl'] ?? array() ) as $x ) {
		$m = '' !== $x[3] ? mxep_merkmal( $x[3] ) : null;
		if ( ! $m || ! isset( $a[ $x[3] ] ) ) { continue; }
		$g = mxlm_gramm( $x[3], $m['m'] * $x[4], $m['e'] );
		for ( $i = 0; $i < $n; $i++ ) { $t[ $keys[ $i ] ] += (float) ( $a[ $x[3] ][4][ $i ] ?? 0 ) * $g / 100; }
		$t['khn'] += max( 0.0, (float) ( $a[ $x[3] ][4][3] ?? 0 ) - min( (float) ( $a[ $x[3] ][4][3] ?? 0 ), (float) ( $a[ $x[3] ][4][4] ?? 0 ) ) ) * $g / 100;
	}
	return $t;
}

// ---------------------------------------------------------------------------------------------------------------------------------------------
// Wochenplan: 7 Tage zusammen geplant. Das Ziel gilt für die Woche (mindestens 75 % vom Minimum nach Berg je Stoff, wenn möglich mehr), nicht für jeden Tag.
// Ein Tag darf also viel Omega 3 haben und der nächste keins. Kalorien dürfen bis zu 50 % über dem Ziel liegen, wenn dadurch mehr Stoffe die Woche schaffen.
// Allergien, „Mag ich nicht“ und Berg-Regeln gelten wie im Tagesplan: Wer nicht in mxep_kandidaten steht, kommt nie vor.
// ---------------------------------------------------------------------------------------------------------------------------------------------
// Anteil eines Tages: Kalorien-Rahmen, Eiweiß, Kohlenhydrate, Höchstwerte je Tag und ein wenig Gleichmäßigkeit (damit ein Tag nicht ganz leer ausgeht)
function mxep_woche_tag( $t, $Z, $anz, $bonus ) {
	$w = (float) $bonus - 0.5 * $anz; $n = count( $t ) - 1; // je weniger Zutaten am Tag, desto einfacher
	foreach ( $Z['z'] as $z ) {
		$v = $t[ $z['i'] ];
		if ( $z['ess'] > 0 ) { $w += 0.3 * min( 1.0, $v / $z['ess'] ); }
		if ( $z['max'] > 0 && $v > $z['max'] ) { $w -= 3 + 20 * min( 2.0, $v / $z['max'] - 1 ); } elseif ( $z['opt'] > 0 && $v > $z['opt'] ) { $w -= 0.3 * min( 1.0, $v / $z['opt'] - 1 ); }
	}
	$r = $t[0] / $Z['en']; $hi = max( 1.04, 1 + $Z['ks'] / 100 );
	if ( $r < 0.97 ) { $w -= 40 * ( 0.97 - $r ); } elseif ( $r > $hi ) { $w -= 40 * ( $r - $hi ); } elseif ( $r > 1.04 ) { $w -= 0.08 * ( $r - 1.04 ); }
	if ( $t[ $n ] > $Z['kh'] ) { $w -= 2 + 50 * ( $t[ $n ] - $Z['kh'] ) / max( 20.0, $Z['kh'] ); }
	if ( $t[1] < $Z['pr'] ) { $w -= 25 * ( 1 - $t[1] / $Z['pr'] ); } elseif ( $t[1] > $Z['prm'] ) { $w -= 25 * ( $t[1] / $Z['prm'] - 1 ); } // Eiweiß-Deckel wächst mit dem Kalorien-Spielraum, sonst könnten die zusätzlichen Kalorien nur aus Fett kommen
	if ( $Z['zk'] > 0 && $t[5] > $Z['zk'] ) { $w -= 1.5 * min( 2.0, $t[5] / $Z['zk'] - 1 ); }
	return $w;
}
// Anteil der Woche: je Stoff die Deckung der Wochensumme (7 Tage), mit Sprung bei 75 % und kleinerem bei 90 %
function mxep_woche_wo( $W, $Z ) {
	$w = 0.0;
	foreach ( $Z['z'] as $z ) {
		$v = $W[ $z['i'] ] / 7;
		$a = $z['ess'] > 0 ? $v / $z['ess'] : -1.0; $b = $z['dge'] > 0 ? $v / $z['dge'] : -1.0;
		$x = $a < 0 ? min( 1.0, $b ) : ( $b < 0 ? min( 1.0, $a ) : 0.7 * min( 1.0, $a ) + 0.3 * min( 1.0, $b ) );
		$w += 2.0 * ( $x + ( $a >= 0.75 ? 1.0 : 0 ) + ( $a >= 0.9 ? 0.35 : 0 ) + ( $a >= 0.995 ? 0.1 : 0 ) );
	}
	return $w;
}
// Einfach halten: Jedes Lebensmittel, das in der Woche vorkommt, kostet etwas (so wiederholen sich dieselben wenigen Lebensmittel an mehreren Tagen), Leber höchstens 2-mal
function mxep_woche_vid( $fam, $c ) { return ( $c > 0 ? 0.8 : 0.0 ) + ( $c > 9 ? 0.3 * ( $c - 9 ) : 0.0 ) + ( 'leber' === $fam && $c > 2 ? 3.0 * ( $c - 2 ) : 0.0 ); }
function mxep_woche_vfam( $fam, $fc ) { return 0.0; }

function mxep_woche_bauen( $s, $seed ) {
	$K = mxep_kandidaten( $s ); $Z = mxep_ziele( $s ); $nk = count( mxep_keys() ); $ml = array( 'f', 'm', 'a', 's' );
	$K = array_filter( $K, function ( $k ) { return 'w' !== $k['r']; } ); // keine Kräuter und Gewürze in Gramm-Mengen: im Hotel nicht umsetzbar
	$slots = mxep_slots( $Z['form'], mxep_pref( $s )['mz'], mxep_pref( $s )['eine'], mxep_pref( $s )['einf'] ); $ns = count( $slots ); $T = 7;
	// Start: sieben Tagespläne, jeder meidet, was die Tage davor hatten
	$bel = array(); $alt = array(); $tt = array(); $W = array_fill( 0, $nk, 0.0 ); $anz = array(); $bs = array(); $gn = array(); $cnt = array(); $fcnt = array();
	$bon = array(); $fak = array();
	foreach ( $K as $id => $k ) { $fak[ $id ] = mxep_faktoren( $k ); if ( 'p' === $k['r'] && ! in_array( 2, $fak[ $id ] ) && ! in_array( $k['e'], array( 'st', 'sc' ), true ) ) { $fak[ $id ][] = 2; } } // Eiweiß darf auch doppelt kommen (2 Portionen Rinderhack)
	for ( $d = 0; $d < $T; $d++ ) {
		$p = mxep_bauen1( $s, $seed * 13 + $d * 977, $alt ); $bel[ $d ] = array(); $tt[ $d ] = array_fill( 0, $nk, 0.0 ); $anz[ $d ] = 0; $gn[ $d ] = 0; $bs[ $d ] = 0.0;
		foreach ( $K as $id => $k ) {
			$b = 0.6 * mxep_zufall( $seed . 'd' . $d, $id ) + mxep_gruppen_wert( $k ) + ( ! empty( $k['ja'] ) ? 0.9 : 0.0 );
			if ( 'mediterran' === $Z['form'] && ( 'i' === $k['her'] || in_array( $id, array( 'olivenoel', 'oliven', 'feta', 'tomate', 'aubergine', 'zucchini', 'paprika_rot', 'linsen_gekocht', 'kichererbsen_gekocht', 'rucola' ), true ) ) ) { $b += 0.25; }
			$bon[ $d ][ $id ] = $b;
		}
		foreach ( $p['sl'] as $i => $x ) {
			if ( '' === $x[3] || ! isset( $K[ $x[3] ] ) ) { $bel[ $d ][ $i ] = null; continue; }
			$bel[ $d ][ $i ] = array( $x[3], (float) $x[4] ); $v = $K[ $x[3] ]['v'];
			for ( $q = 0; $q < $nk; $q++ ) { $tt[ $d ][ $q ] += $v[ $q ] * $x[4]; $W[ $q ] += $v[ $q ] * $x[4]; }
			$anz[ $d ]++; $bs[ $d ] += $bon[ $d ][ $x[3] ]; $gn[ $d ] += $K[ $x[3] ]['ja'];
			$cnt[ $x[3] ] = ( $cnt[ $x[3] ] ?? 0 ) + 1; $f = $K[ $x[3] ]['fam']; if ( '' !== $f ) { $fcnt[ $f ] = ( $fcnt[ $f ] ?? 0 ) + 1; }
			$alt[ $x[3] ] = 0.5;
		}
	}
	$pass = array();
	foreach ( $slots as $i => $sl ) {
		$pass[ $i ] = array();
		foreach ( $K as $id => $k ) { if ( false !== strpos( $sl[1], $k['r'] ) && ( $sl[3] || false !== strpos( $k['ma'], $ml[ $sl[0] ] ) ) ) { $pass[ $i ][] = $id; } }
	}
	$dw = array(); foreach ( $bel as $d => $_ ) { $dw[ $d ] = mxep_woche_tag( $tt[ $d ], $Z, $anz[ $d ], $bs[ $d ] + mxep_gern( $gn[ $d ] ) ); }
	$frei = function ( $d, $id, $i ) use ( &$bel, $K ) {
		foreach ( $bel[ $d ] as $j => $b ) {
			if ( $j === $i || ! $b ) { continue; }
			if ( $b[0] === $id || ( '' !== $K[ $id ]['fam'] && $K[ $b[0] ]['fam'] === $K[ $id ]['fam'] ) ) { return false; }
		}
		return true;
	};
	// Verbessern: jeden Platz jedes Tages neu prüfen, wenn die Woche dadurch besser wird (Wochensumme, Tagesrahmen, Abwechslung)
	for ( $runde = 0; $runde < 7; $runde++ ) {
		$neu = false; $wo0 = mxep_woche_wo( $W, $Z );
		for ( $d = 0; $d < $T; $d++ ) {
			foreach ( $slots as $i => $sl ) {
				$cur = $bel[ $d ][ $i ]; $t0 = $tt[ $d ]; $W0 = $W; $a0 = $anz[ $d ]; $b0 = $bs[ $d ]; $g0 = $gn[ $d ]; $vs = 0.0;
				if ( $cur ) {
					$v = $K[ $cur[0] ]['v']; for ( $q = 0; $q < $nk; $q++ ) { $t0[ $q ] -= $v[ $q ] * $cur[1]; $W0[ $q ] -= $v[ $q ] * $cur[1]; }
					$a0--; $b0 -= $bon[ $d ][ $cur[0] ]; $g0 -= $K[ $cur[0] ]['ja'];
				}
				// Abwechslung ohne den aktuellen Inhalt dieses Platzes
				$c0 = $cnt; $f0 = $fcnt;
				if ( $cur ) { $c0[ $cur[0] ]--; $ff = $K[ $cur[0] ]['fam']; if ( '' !== $ff ) { $f0[ $ff ]--; } }
				$vj = 0.0; $vr = 0.0;
				if ( $cur ) {
					$cf = $K[ $cur[0] ]['fam'];
					$vj = mxep_woche_vid( $cf, $cnt[ $cur[0] ] ) + mxep_woche_vfam( $cf, '' !== $cf ? $fcnt[ $cf ] : 0 );
					$vr = mxep_woche_vid( $cf, $c0[ $cur[0] ] ) + mxep_woche_vfam( $cf, '' !== $cf ? $f0[ $cf ] : 0 );
				}
				$bw = $dw[ $d ] + $wo0 - $vj + 1e-6; $bx = null;
				if ( $sl[2] && $cur ) { $w = mxep_woche_tag( $t0, $Z, $a0, $b0 + mxep_gern( $g0 ) ) + mxep_woche_wo( $W0, $Z ) - $vr; if ( $w > $bw ) { $bw = $w; $bx = false; } }
				foreach ( $pass[ $i ] as $id ) {
					if ( ! $frei( $d, $id, $i ) ) { continue; }
					$k = $K[ $id ]; $v = $k['v']; $fm = $k['fam'];
					$cn = $c0[ $id ] ?? 0; $fn = '' !== $fm ? ( $f0[ $fm ] ?? 0 ) : 0;
					$vv = $vr + mxep_woche_vid( $fm, $cn + 1 ) - mxep_woche_vid( $fm, $cn ) + ( '' !== $fm ? mxep_woche_vfam( $fm, $fn + 1 ) - mxep_woche_vfam( $fm, $fn ) : 0.0 );
					foreach ( $fak[ $id ] as $x ) {
						if ( $cur && $cur[0] === $id && abs( $cur[1] - $x ) < 1e-9 ) { continue; }
						$t = $t0; $Wn = $W0; for ( $q = 0; $q < $nk; $q++ ) { $y = $v[ $q ] * $x; $t[ $q ] += $y; $Wn[ $q ] += $y; }
						$w = mxep_woche_tag( $t, $Z, $a0 + 1, $b0 + $bon[ $d ][ $id ] + mxep_gern( $g0 + $k['ja'] ) ) - ( 1 == $x ? 0 : 0.05 ) + mxep_woche_wo( $Wn, $Z ) - $vv;
						if ( $w > $bw ) { $bw = $w; $bx = array( $id, $x ); }
					}
				}
				if ( null === $bx ) { continue; }
				// übernehmen
				if ( $cur ) { $cnt[ $cur[0] ]--; $ff = $K[ $cur[0] ]['fam']; if ( '' !== $ff ) { $fcnt[ $ff ]--; } $anz[ $d ]--; $bs[ $d ] -= $bon[ $d ][ $cur[0] ]; $gn[ $d ] -= $K[ $cur[0] ]['ja']; }
				$tt[ $d ] = $t0; $W = $W0;
				if ( $bx ) {
					$v = $K[ $bx[0] ]['v']; for ( $q = 0; $q < $nk; $q++ ) { $tt[ $d ][ $q ] += $v[ $q ] * $bx[1]; $W[ $q ] += $v[ $q ] * $bx[1]; }
					$anz[ $d ]++; $bs[ $d ] += $bon[ $d ][ $bx[0] ]; $gn[ $d ] += $K[ $bx[0] ]['ja']; $cnt[ $bx[0] ] = ( $cnt[ $bx[0] ] ?? 0 ) + 1;
					$ff = $K[ $bx[0] ]['fam']; if ( '' !== $ff ) { $fcnt[ $ff ] = ( $fcnt[ $ff ] ?? 0 ) + 1; }
					$bel[ $d ][ $i ] = array( $bx[0], (float) $bx[1] );
				} else { $bel[ $d ][ $i ] = null; }
				$dw[ $d ] = mxep_woche_tag( $tt[ $d ], $Z, $anz[ $d ], $bs[ $d ] + mxep_gern( $gn[ $d ] ) ); $wo0 = mxep_woche_wo( $W, $Z ); $neu = true;
			}
		}
		if ( ! $neu ) { break; }
	}
	$tage = array();
	for ( $d = 0; $d < $T; $d++ ) {
		$o = array();
		foreach ( $slots as $i => $sl ) { $b = $bel[ $d ][ $i ]; $o[] = array( $sl[0], $sl[1], $sl[2], $b ? $b[0] : '', $b ? (float) $b[1] : 0.0, $sl[3] ); }
		$tage[] = array( 'sl' => $o );
	}
	return array( 'tage' => $tage );
}

// ---- Eine fertige Woche gezielt ändern (ein Lebensmittel an einem Tag tauschen, ein Lebensmittel an der besten Stelle einfügen), ohne die Woche neu zu rechnen ----
// Lage der Woche zum Weiterrechnen: Kandidaten, Ziele, Summen je Tag und der Woche, Anzahl und Boni je Tag
function mxep_woche_kz( $s ) { return array( array_filter( mxep_kandidaten( $s ), function ( $k ) { return 'w' !== $k['r']; } ), mxep_ziele( $s ) ); }
function mxep_woche_lage( $s, $wp, $kz = null ) {
	list( $K, $Z ) = $kz ? $kz : mxep_woche_kz( $s ); $nk = count( mxep_keys() );
	$tt = array(); $W = array_fill( 0, $nk, 0.0 ); $anz = array(); $bs = array(); $gn = array();
	foreach ( (array) ( $wp['tage'] ?? array() ) as $d => $p ) {
		$tt[ $d ] = array_fill( 0, $nk, 0.0 ); $anz[ $d ] = 0; $bs[ $d ] = 0.0; $gn[ $d ] = 0;
		foreach ( (array) $p['sl'] as $x ) {
			if ( '' === $x[3] || ! isset( $K[ $x[3] ] ) ) { continue; }
			$k = $K[ $x[3] ]; for ( $q = 0; $q < $nk; $q++ ) { $y = $k['v'][ $q ] * $x[4]; $tt[ $d ][ $q ] += $y; $W[ $q ] += $y; }
			$anz[ $d ]++; $bs[ $d ] += mxep_gruppen_wert( $k ); $gn[ $d ] += $k['ja'];
		}
	}
	return array( $K, $Z, $tt, $W, $anz, $bs, $gn );
}
// Passt ein Lebensmittel auf diesen Platz des Tages (Rolle, Mahlzeit, nicht doppelt am selben Tag)?
function mxep_woche_passt( $K, $sls, $i, $id ) {
	$ml = array( 'f', 'm', 'a', 's' ); $sl = $sls[ $i ]; $k = $K[ $id ];
	if ( false === strpos( (string) $sl[1], $k['r'] ) || ( empty( $sl[5] ) && false === strpos( $k['ma'], $ml[ (int) $sl[0] ] ) ) ) { return false; }
	foreach ( $sls as $j => $b ) {
		if ( $j === $i || '' === $b[3] || ! isset( $K[ $b[3] ] ) ) { continue; }
		if ( $b[3] === $id || ( '' !== $k['fam'] && $K[ $b[3] ]['fam'] === $k['fam'] ) ) { return false; }
	}
	return true;
}
function mxep_woche_fak( $k ) { $f = mxep_faktoren( $k ); if ( 'p' === $k['r'] && ! in_array( 2, $f ) && ! in_array( $k['e'], array( 'st', 'sc' ), true ) ) { $f[] = 2; } return $f; }
// Bester Inhalt für einen Platz. $nur = nur dieses Lebensmittel, $ohne = diese nicht. Rückgabe: array( id, Faktor, Gewinn gegenüber jetzt ) oder null
function mxep_woche_platz( $L, $wp, $d, $i, $nur = '', $ohne = array() ) {
	list( $K, $Z, $tt, $W, $anz, $bs, $gn ) = $L; $sls = $wp['tage'][ $d ]['sl']; $cur = $sls[ $i ]; $nk = count( $W );
	$t0 = $tt[ $d ]; $W0 = $W; $a0 = $anz[ $d ]; $b0 = $bs[ $d ]; $g0 = $gn[ $d ];
	if ( '' !== $cur[3] && isset( $K[ $cur[3] ] ) ) { $k = $K[ $cur[3] ]; for ( $q = 0; $q < $nk; $q++ ) { $y = $k['v'][ $q ] * $cur[4]; $t0[ $q ] -= $y; $W0[ $q ] -= $y; } $a0--; $b0 -= mxep_gruppen_wert( $k ); $g0 -= $k['ja']; }
	$best = null; $bw = -1e18;
	foreach ( ( '' !== $nur ? array( $nur ) : array_keys( $K ) ) as $id ) {
		if ( ! isset( $K[ $id ] ) || in_array( $id, $ohne, true ) || ! mxep_woche_passt( $K, $sls, $i, $id ) ) { continue; }
		$k = $K[ $id ];
		foreach ( mxep_woche_fak( $k ) as $x ) {
			$t = $t0; $Wn = $W0; for ( $q = 0; $q < $nk; $q++ ) { $y = $k['v'][ $q ] * $x; $t[ $q ] += $y; $Wn[ $q ] += $y; }
			$w = mxep_woche_tag( $t, $Z, $a0 + 1, $b0 + mxep_gruppen_wert( $k ) + mxep_gern( $g0 + $k['ja'] ) ) + mxep_woche_wo( $Wn, $Z );
			if ( $w > $bw ) { $bw = $w; $best = array( $id, (float) $x ); }
		}
	}
	if ( null === $best ) { return null; }
	return array( $best[0], $best[1], $bw - mxep_woche_tag( $tt[ $d ], $Z, $anz[ $d ], $bs[ $d ] + mxep_gern( $gn[ $d ] ) ) - mxep_woche_wo( $W, $Z ) );
}
// 🔄 Ein Lebensmittel nur an diesem Tag gegen den besten anderen Vorschlag tauschen. Wer mehrmals tippt, bekommt jedes Mal etwas Neues. Rückgabe: array( Woche, alt, neu ) oder null
function mxep_woche_tauschen( $s, $wp, $d, $i ) {
	$alt = (string) ( $wp['tage'][ $d ]['sl'][ $i ][3] ?? '' ); if ( '' === $alt ) { return null; }
	$L = mxep_woche_lage( $s, $wp ); $K = $L[0]; $key = $d . '-' . $i; $fam = isset( $K[ $alt ] ) ? (string) $K[ $alt ]['fam'] : '';
	$gleich = array( $alt ); if ( '' !== $fam ) { foreach ( $K as $id => $k ) { if ( $k['fam'] === $fam ) { $gleich[] = $id; } } }
	$tx = array_values( array_unique( array_merge( (array) ( $wp['tx'][ $key ] ?? array() ), array( $alt ) ) ) );
	$r = mxep_woche_platz( $L, $wp, $d, $i, '', array_merge( $tx, $gleich ) );
	if ( ! $r && count( $tx ) > 1 ) { $tx = array( $alt ); $r = mxep_woche_platz( $L, $wp, $d, $i, '', $gleich ); } // einmal durch: von vorn
	if ( ! $r ) { return null; }
	$wp['tage'][ $d ]['sl'][ $i ][3] = $r[0]; $wp['tage'][ $d ]['sl'][ $i ][4] = $r[1]; $wp['tx'][ $key ] = $tx;
	return array( $wp, $alt, $r[0] );
}
// ＋ Ein Lebensmittel gezielt in die Woche setzen: an den Tag und Platz, an dem es am besten passt. Rückgabe: array( Woche, Tag, Platz, was dort vorher stand ) oder null
function mxep_woche_einfuegen( $s, $wp, $id, $kz = null ) {
	$L = mxep_woche_lage( $s, $wp, $kz ); if ( ! isset( $L[0][ $id ] ) ) { return null; } $best = null;
	if ( 'leber' === $L[0][ $id ]['fam'] ) { $nl = 0; foreach ( (array) $wp['tage'] as $p ) { foreach ( (array) $p['sl'] as $x ) { if ( '' !== $x[3] && isset( $L[0][ $x[3] ] ) && 'leber' === $L[0][ $x[3] ]['fam'] ) { $nl++; } } } if ( $nl >= 2 ) { return null; } } // Leber höchstens 2-mal in der Woche
	foreach ( (array) $wp['tage'] as $d => $p ) {
		foreach ( (array) $p['sl'] as $i => $x ) {
			if ( $x[3] === $id ) { continue 2; } // steht an diesem Tag schon
		}
		foreach ( (array) $p['sl'] as $i => $x ) {
			$r = mxep_woche_platz( $L, $wp, $d, $i, $id ); if ( ! $r ) { continue; }
			$g = $r[2] + ( '' === $x[3] ? 0.4 : 0.0 ); // lieber einen freien Platz nehmen als etwas zu verdrängen
			if ( null === $best || $g > $best[4] ) { $best = array( $d, $i, $r, (string) $x[3], $g ); }
		}
	}
	if ( null === $best ) { return null; }
	$wp['tage'][ $best[0] ]['sl'][ $best[1] ][3] = $best[2][0]; $wp['tage'][ $best[0] ]['sl'][ $best[1] ][4] = $best[2][1];
	return array( $wp, $best[0], $best[1], $best[3] );
}
// Güte einer Woche: Stoffe ab 75 %, wie nah die übrigen dran sind, und wie oft eine Grenze gerissen wird (Obergrenze eines Stoffs, Kalorien, Kohlenhydrate, Eiweiß)
function mxep_woche_guete( $L ) {
	list( $K, $Z, $tt, $W ) = $L; $n = 0; $nah = 0.0; $bad = 0; $ln = count( $W ) - 1; $hi = max( 1.04, 1 + $Z['ks'] / 100 );
	foreach ( $Z['z'] as $z ) { if ( $z['ess'] > 0 ) { $q = $W[ $z['i'] ] / 7 / $z['ess']; if ( $q >= 0.75 ) { $n++; } else { $nah += $q / 0.75; } } }
	foreach ( $tt as $t ) {
		foreach ( $Z['z'] as $z ) { if ( $z['max'] > 0 && $t[ $z['i'] ] > $z['max'] ) { $bad++; } }
		if ( $t[0] > $Z['en'] * $hi ) { $bad++; } if ( $t[ $ln ] > 1.05 * $Z['kh'] ) { $bad++; } if ( $t[1] > 1.02 * $Z['prm'] ) { $bad++; }
	}
	return array( $n, $nah, $bad );
}
// Oberste Regel: so viele Stoffe wie möglich über das Essen auf 75 % bringen. Nach dem Rechnen der Woche werden die offenen Stoffe gezielt nachgebessert:
// die reichhaltigsten erlaubten Lebensmittel kommen an den am besten passenden Tag, solange dadurch mehr Stoffe gedeckt sind (oder ein offener näher rückt) und keine Grenze reißt.
function mxep_woche_nachbessern( $s, $wp, $runden = 30 ) {
	$kz = mxep_woche_kz( $s ); list( $K, $Z ) = $kz;
	for ( $r = 0; $r < $runden; $r++ ) {
		$L = mxep_woche_lage( $s, $wp, $kz ); list( $n0, $nah0, $bad0 ) = mxep_woche_guete( $L ); $W = $L[3]; $off = array();
		foreach ( $Z['z'] as $k => $z ) { if ( $z['ess'] > 0 ) { $q = $W[ $z['i'] ] / 7 / $z['ess']; if ( $q < 0.75 ) { $off[ $k ] = $q; } } }
		if ( ! $off ) { break; } arsort( $off ); $neu = null;
		foreach ( array_keys( $off ) as $k ) {
			$i = $Z['z'][ $k ]['i']; $l = array(); foreach ( $K as $id => $c ) { if ( $c['v'][ $i ] > 0 ) { $l[ $id ] = $c['v'][ $i ]; } } arsort( $l );
			foreach ( array_slice( array_keys( $l ), 0, 6 ) as $id ) {
				$e = mxep_woche_einfuegen( $s, $wp, $id, $kz ); if ( ! $e ) { continue; }
				list( $n1, $nah1, $bad1 ) = mxep_woche_guete( mxep_woche_lage( $s, $e[0], $kz ) );
				if ( $bad1 <= $bad0 && ( $n1 > $n0 || ( $n1 === $n0 && $nah1 > $nah0 + 0.01 ) ) ) { $neu = $e[0]; break 2; }
			}
		}
		if ( null === $neu ) { break; } $wp = $neu;
	}
	return $wp;
}
function mxep_woche_tagname( $wp, $d ) { $t = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ); return $t[ (int) gmdate( 'w', strtotime( ( $wp['d'] ?? wp_date( 'Y-m-d' ) ) . ' 12:00 UTC' ) + (int) $d * 86400 ) ]; }

// Summen der Woche: je Tag und zusammen
function mxep_woche_summe( $wp ) {
	$W = array_fill_keys( mxep_keys(), 0.0 ); $tg = array();
	foreach ( (array) ( $wp['tage'] ?? array() ) as $p ) { $t = mxep_summe( $p ); $tg[] = $t; foreach ( $t as $k => $v ) { $W[ $k ] += $v; } }
	return array( 'W' => $W, 'tage' => $tg );
}
// Wie viele Stoffe die Woche schafft: ab 75 % und ab 90 % vom Minimum nach Berg (Durchschnitt je Tag)
function mxep_woche_zaehlen( $wp, $Z ) {
	$S = mxep_woche_summe( $wp ); $n75 = 0; $n90 = 0; $nb = 0; $bad = 0;
	foreach ( $Z['z'] as $k => $z ) {
		if ( $z['ess'] > 0 ) { $nb++; $q = $S['W'][ $k ] / 7 / $z['ess']; if ( $q >= 0.75 ) { $n75++; } if ( $q >= 0.9 ) { $n90++; } }
		if ( $z['max'] > 0 ) { foreach ( $S['tage'] as $t ) { if ( $t[ $k ] > $z['max'] ) { $bad++; } } }
	}
	$ke = $S['W']['en'] / 7 / $Z['en'];
	return array( 'n75' => $n75, 'n90' => $n90, 'nb' => $nb, 'ok' => 0 === $bad && $ke >= 0.95 && $ke <= max( 1.05, 1 + $Z['ks'] / 100 ) && $S['W']['pr'] / 7 >= 0.85 * $Z['pr'] );
}
// Mehrere Anläufe, genommen wird die Woche mit den meisten Stoffen ab 75 %, dann ab 90 %
function mxep_woche_plan_bauen( $s, $seed ) {
	$Z = mxep_ziele( $s ); $best = null; $bz = -1;
	for ( $j = 0; $j < 3; $j++ ) {
		$wp = mxep_woche_bauen( $s, 0 === $j ? $seed : $seed * 31 + $j * 7919 ); $c = mxep_woche_zaehlen( $wp, $Z );
		$z = ( $c['ok'] ? 10000 : 0 ) + 100 * $c['n75'] + $c['n90'];
		if ( null === $best || $z > $bz ) { $best = $wp; $bz = $z; }
	}
	return mxep_woche_nachbessern( $s, $best );
}
// Gespeicherte Woche holen: sie gilt 7 Tage ab dem Tag, an dem sie gerechnet wurde, oder bis sich die Angaben ändern
function mxep_woche_plan( $s, $neu = false ) {
	$uid = get_current_user_id(); $p = get_user_meta( $uid, 'mxep_woche', true ); $heute = wp_date( 'Y-m-d' ); $st = mxep_stand( $s );
	$alt = is_array( $p ) && ! empty( $p['tage'] ) && ! empty( $p['d'] ) ? ( strtotime( $heute . ' 12:00 UTC' ) - strtotime( $p['d'] . ' 12:00 UTC' ) ) / 86400 : 99;
	if ( ! $neu && $alt >= 0 && $alt < 7 && ( $p['h'] ?? '' ) === $st ) { return $p; }
	$seed = function_exists( 'wp_rand' ) ? wp_rand( 1, 999999 ) : mt_rand( 1, 999999 );
	$p = mxep_woche_plan_bauen( $s, $seed ) + array( 'd' => $heute, 'h' => $st, 'seed' => $seed );
	update_user_meta( $uid, 'mxep_woche', $p );
	return $p;
}

// Umschalter Tag / Woche (steht über beiden Ansichten)
function mxep_umschalter( $woche ) {
	return '<div class="mxep-tg" role="tablist"><button type="button" data-v="tag" class="' . ( $woche ? '' : 'on' ) . '" aria-pressed="' . ( $woche ? 'false' : 'true' ) . '">🥗 Ein Tag</button><button type="button" data-v="woche" class="' . ( $woche ? 'on' : '' ) . '" aria-pressed="' . ( $woche ? 'true' : 'false' ) . '">📅 Ganze Woche</button></div>';
}

// Erklärung in einfachen Worten, mit Beispiel aus dem echten Plan
function mxep_erklaerung( $Z, $W ) {
	$bsp = null; foreach ( $Z['z'] as $k => $z ) { if ( $z['min'] > 0 && empty( $z['sup'] ) && 'mg' === $z['u'] && $W[ $k ] > 0 ) { $bsp = array( $z, $W[ $k ] / 7 ); break; } }
	$e = '<p><b>Wofür ist der Balken?</b> Dein Körper braucht jeden Tag eine Mindestmenge an Vitaminen und Mineralstoffen. Dr. Berg nennt diese Menge das <b>Minimum</b>. Der Balken zeigt, wie viel davon dein Essen im Schnitt pro Tag liefert.</p>'
		. '<p><b>Was heißt „ab 75 %“?</b> Der Stoff ist mindestens zu drei Vierteln gedeckt. Beispiel: Liegt das Minimum bei 100 mg, dann sind 75 mg am Tag „geschafft“. Weniger als 75 % gilt als Lücke. Der Plan rechnet über die ganze Woche: ein Tag mit viel gleicht einen Tag mit wenig aus.</p>';
	if ( $bsp ) { $e .= '<p><b>Dein Beispiel ' . esc_html( $bsp[0]['n'] ) . ':</b> Minimum ' . esc_html( mxep_zahl( $bsp[0]['min'] ) . ' ' . $bsp[0]['u'] ) . ', 75 % davon sind ' . esc_html( mxep_zahl( 0.75 * $bsp[0]['min'] ) . ' ' . $bsp[0]['u'] ) . '. Dein Plan liefert im Schnitt ' . esc_html( mxep_zahl( $bsp[1] ) . ' ' . $bsp[0]['u'] ) . ' am Tag, das sind ' . (int) round( 100 * $bsp[1] / $bsp[0]['min'] ) . ' %.</p>'; }
	return '<details class="mxep-er"><summary>❓ So liest du die Liste (einfach erklärt)</summary><div>' . $e . '<p><b>„17 von 27“</b> heißt: Bei 17 von 27 Stoffen schafft dein Wochenplan mindestens 75 % vom Minimum. Die übrigen sind Lücken, unten steht, womit du sie schließen kannst.</p><p><b>💊 Berg</b> steht bei Stoffen, bei denen das Minimum nach Berg mit deinen Lebensmitteln gar nicht erreichbar ist (zum Beispiel Vitamin B12). Dort zählt fürs Essen der offizielle Wert, und Bergs Wert erreichst du nur mit einem Supplement.</p><p><b>DGE</b> ist die offizielle Empfehlung der Deutschen Gesellschaft für Ernährung. Sie liegt oft niedriger als Berg und steht rechts als zweiter Wert.</p></div></details>';
}

// Ansicht „Ganze Woche“: sieben Tageskarten plus Wochen-Karte, darunter die Deckung der Woche
// Internationale Einheiten (IE) für die drei Vitamine, bei denen sie üblich sind: Vitamin D 1 µg = 40 IE, Vitamin A 1 µg (Retinol) = 3,33 IE, Vitamin E 1 mg (natürlich) = 1,49 IE
function mxep_ie( $k, $v ) {
	$f = array( 'vd' => 40.0, 'va' => 3.33, 've' => 1.49 ); if ( ! isset( $f[ $k ] ) || $v <= 0 ) { return ''; }
	$x = $v * $f[ $k ]; return ' ≈ ' . number_format( $x, $x >= 100 ? 0 : 1, ',', '.' ) . ' IE';
}
// Warum steht ein Lebensmittel nicht im Plan? Kurzer Grund, und ob man es per Knopf doch erlauben kann (nur bei den Berg-Regeln, nie bei Allergien)
function mxep_grund( $id, $m, $pf, $form ) {
	if ( array_intersect( $m['al'], $pf['al'] ) ) { return array( 'Passt nicht zu deinen Allergien.', false ); }
	if ( in_array( $id, $pf['nein'], true ) ) { return array( 'Steht bei „Mag ich nicht“.', false ); }
	if ( $pf['berg'] && ! mxep_berg_passt( $id, $m ) ) {
		$gk = mxep_gruppe( $m ); $w = array( 'gt' => 'Getreide', 'ka' => 'Kartoffeln und Knollen', 'hu' => 'Hülsenfrüchte' ); $t = $w[ $gk ] ?? ( in_array( $id, array( 'mais', 'rapsoel' ), true ) ? 'Mais und Rapsöl' : 'Obst außer Beeren' );
		return array( 'Wegen der Berg-Regel „kein ' . $t . '“.', true );
	}
	return array( 'Passt nicht zu deiner Ernährungsform.', false );
}
// Höchstens ein Lebensmittel je Art (Ei, Spiegelei und gekochtes Ei zählen als eine Art), damit die Liste nicht dreimal dasselbe zeigt
function mxep_eine_je_art( $l, $max ) {
	$o = array(); $seen = array(); foreach ( $l as $x ) { $key = '' !== $x['fam'] ? $x['fam'] : $x['id']; if ( isset( $seen[ $key ] ) ) { continue; } $seen[ $key ] = 1; $o[] = $x; if ( count( $o ) >= $max ) { break; } } return $o;
}
// Vorschlag für einen Stoff, den die Woche nicht schafft. Eigene Liste: die 2 reichhaltigsten erlaubten Lebensmittel, und ob 1 bis 3 Portionen am Tag reichen.
// Allgemein: die 3 reichhaltigsten, die NICHT in ihrer Liste stehen (Ernährungsform, Regeln nach Berg, Mag ich nicht), nur ohne ihre Allergene.
function mxep_luecke_vorschlag( $s, $Z, $k, $K ) {
	$keys = mxep_keys(); $ix = array_search( $k, $keys, true ); $a = mxlm_alle(); $pf = mxep_pref( $s ); $z = $Z['z'][ $k ];
	if ( false === $ix || $z['min'] <= 0 ) { return array( array(), array(), false, '' ); }
	$kost = function ( $id, $m ) use ( $a, $ix ) { $g = mxlm_gramm( $id, $m['m'], $m['e'] ); return array( 'fam' => (string) ( $m['fam'] ?? '' ), 'n' => (string) $a[ $id ][0], 'v' => (float) ( $a[ $id ][4][ $ix ] ?? 0 ) * $g / 100, 'men' => mxep_menge( $m['m'], $m['e'] ) . ( in_array( $m['e'], array( 'g', 'ml' ), true ) ? '' : ' · ' . number_format( $g, 0, ',', '.' ) . ' g' ), 'id' => $id, 'ma' => (string) ( $m['ma'] ?? '' ) ); };
	$eig = array(); foreach ( $K as $id => $m ) { if ( 'w' === $m['r'] ) { continue; } $x = $kost( $id, $m ); if ( $x['v'] > 0 ) { $eig[] = $x; } }
	usort( $eig, function ( $p, $q ) { return $q['v'] <=> $p['v']; } ); $eig = mxep_eine_je_art( $eig, 6 ); $sum6 = 0.0; foreach ( $eig as $x ) { $sum6 += $x['v']; } $eig = array_slice( $eig, 0, 5 );
	$all = array();
	foreach ( array_keys( mxep_merkmale() ) as $id ) {
		$m = mxep_merkmal( $id ); if ( ! $m || '-' === $m['r'] || 'w' === $m['r'] || ! isset( $a[ $id ] ) || isset( $K[ $id ] ) || array_intersect( $m['al'], $pf['al'] ) || mxlm_gramm( $id, $m['m'], $m['e'] ) <= 0 ) { continue; }
		$x = $kost( $id, $m ); if ( $x['v'] > 0 ) { $all[] = $x; }
	}
	usort( $all, function ( $p, $q ) { return $q['v'] <=> $p['v']; } ); $all = mxep_eine_je_art( $all, 4 );
	$need = 0.75 * $z['ess']; $v1 = $eig[0]['v'] ?? 0.0; $v2 = $eig[1]['v'] ?? 0.0; $plan = '';
	if ( $v1 >= $need ) { $plan = '1× ' . $eig[0]['n']; }
	elseif ( 2 * $v1 >= $need ) { $plan = '2× ' . $eig[0]['n']; }
	elseif ( $v2 > 0 && $v1 + $v2 >= $need ) { $plan = '1× ' . $eig[0]['n'] . ' + 1× ' . $eig[1]['n']; }
	elseif ( $v2 > 0 && 2 * $v1 + $v2 >= $need ) { $plan = '2× ' . $eig[0]['n'] . ' + 1× ' . $eig[1]['n']; }
	return array( $eig, $all, '' !== $plan, $plan, 1.5 * $sum6 >= $need ); // letzte Stelle: mit mehreren Lebensmitteln am Tag zusammen erreichbar
}

function mxep_woche_html( $s, $wp, $hinweis = '', $rueck = false ) {
	$a = mxlm_alle(); $Z = mxep_ziele( $s ); $S = mxep_woche_summe( $wp ); $W = $S['W']; $namen = mxep_mahlzeiten(); $z0 = function ( $v ) { return number_format( (float) $v, 0, ',', '.' ); };
	$form = 'lowcarb' === $Z['form'] ? 'Low Carb' : strtok( mxlm_formen()[ $Z['form'] ], ' ' ); $c = mxep_woche_zaehlen( $wp, $Z );
	list( $sup, $wann ) = mxep_supplemente( $s );
	$tage = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ); $start = strtotime( ( $wp['d'] ?? wp_date( 'Y-m-d' ) ) . ' 12:00 UTC' );
	$chip = function ( $w, $l ) { return '<span><b>' . $w . '</b><small>' . $l . '</small></span>'; };
	$h = mxep_umschalter( true ) . '<div class="mxep-kopf"><div class="mxep-kt"><b>📅 Dein Wochenplan</b><small>7 Tage zusammen geplant · ' . esc_html( $form ) . ( mxep_pref( $s )['berg'] ? ' · nach Dr. Berg' : '' ) . '</small></div><div class="mxep-zs">'
		. $chip( $z0( $W['en'] / 7 ), 'kcal je Tag (Ziel ' . $z0( $Z['en'] ) . ')' ) . $chip( $z0( $W['pr'] / 7 ) . ' g', 'Eiweiß je Tag' ) . $chip( $c['n75'] . ' von ' . $c['nb'], 'Stoffe ab 75 %' ) . $chip( $c['n90'], 'davon ab 90 %' ) . '</div>'
		. '<div class="mxep-kb"><button type="button" class="mxep-wneu">🔄 Neue Woche</button><button type="button" class="mxep-pfb">⚙ Allergien &amp; Vorlieben</button></div></div>'
		. ( '' !== $hinweis ? '<p class="mxep-hint">' . esc_html( $hinweis ) . ( $rueck ? ' <button type="button" class="mxep-wrk">↩ Rückgängig</button>' : '' ) . '</p>' : '' );
	// Tageskarten
	$k8 = '';
	foreach ( (array) $wp['tage'] as $d => $p ) {
		$m = array( '', '', '', '' ); $ke = 0.0;
		foreach ( (array) $p['sl'] as $i => $x ) {
			$mm = '' !== $x[3] ? mxep_merkmal( $x[3] ) : null;
			if ( ! $mm || ! isset( $a[ $x[3] ] ) ) { continue; }
			$me = $mm['m'] * $x[4]; $g = mxlm_gramm( $x[3], $me, $mm['e'] ); $ke += (float) $a[ $x[3] ][4][0] * $g / 100;
			$m[ (int) $x[0] ] .= '<li data-id="' . esc_attr( $x[3] ) . '" data-d="' . (int) $d . '" data-i="' . (int) $i . '"><span><b>' . esc_html( $a[ $x[3] ][0] ) . '</b><small>' . esc_html( mxep_menge( $me, $mm['e'] ) . ( in_array( $mm['e'], array( 'g', 'ml' ), true ) ? '' : ' · ' . $z0( $g ) . ' g' ) ) . '</small></span><button type="button" class="mxep-wtx" aria-label="' . esc_attr( $a[ $x[3] ][0] ) . ' nur an diesem Tag tauschen" title="Nur an diesem Tag tauschen">🔄</button><button type="button" class="mxep-wx" aria-label="' . esc_attr( $a[ $x[3] ][0] ) . ' nicht mehr im Plan" title="Mag ich nicht / nicht im Plan">🚫</button></li>';
		}
		$li = ''; foreach ( $namen as $k => $nm ) { if ( '' !== $m[ $k ] ) { $li .= '<li class="mh">' . esc_html( $nm ) . '</li>' . $m[ $k ]; } }
		$tn = $tage[ (int) gmdate( 'w', $start + $d * 86400 ) ];
		$k8 .= '<div class="mxep-wt w' . $d . '"><div class="mxep-wh"><b>' . esc_html( $tn ) . '</b><small>' . $z0( $ke ) . ' kcal</small></div><ul>' . $li . '</ul></div>';
	}
	// Wochen-Karte (die achte Kachel, damit die Reihen voll sind)
	$luecke = array(); $mit75 = 0;
	foreach ( $Z['z'] as $k => $z ) {
		if ( $z['ess'] <= 0 ) { continue; }
		$q = $W[ $k ] / 7 / $z['ess']; $qm = ( $W[ $k ] / 7 + (float) ( $sup[ $k ] ?? 0 ) ) / $z['min'];
		if ( $q < 0.75 ) { $luecke[] = array( $q, $k, $qm ); }
		if ( $qm >= 0.75 ) { $mit75++; }
	}
	usort( $luecke, function ( $x, $y ) { return $x[0] <=> $y[0]; } );
	$off = array(); foreach ( $luecke as $l ) { $off[] = esc_html( $Z['z'][ $l[1] ]['n'] ); }
	$k8 .= '<div class="mxep-wt w7"><div class="mxep-wh"><b>Die Woche</b><small>' . $z0( $W['en'] ) . ' kcal</small></div><div class="mxep-wf"><p><b>' . $c['n75'] . ' von ' . $c['nb'] . '</b> Vitamine und Mineralstoffe sind über das Essen zu mindestens 75 % gedeckt.</p>'
		. ( $off ? '<p class="o">Offen bleibt: ' . implode( ', ', $off ) . '.</p>' : '<p class="g">Alles ist gedeckt.</p>' )
		. ( $sup ? '<p class="s">💊 Mit deinen Supplementen ' . ( 'heute' === $wann ? 'von heute' : 'zuletzt' ) . ': ' . $mit75 . ' von ' . $c['nb'] . '.</p>' : '' ) . '</div></div>';
	$h .= '<div class="mxep-wg">' . $k8 . '</div>';
	// Deckung der Woche
	$nb = 0; $ob = 0; $gr = array( 'v' => '', 's' => '', 'm' => '' );
	foreach ( $Z['z'] as $k => $z ) {
		$v = (float) $W[ $k ] / 7; $pm = $z['ess'] > 0 ? 100 * $v / $z['ess'] : -1; $pd = $z['dge'] > 0 ? 100 * $v / $z['dge'] : -1; $pb = $z['min'] > 0 ? 100 * $v / $z['min'] : -1;
		$p = $pm >= 0 ? $pm : $pd; $voll = $p >= 75;
		$gr[ 'm' === $z['b'] ? 's' : $z['b'] ] .= '<li><span>' . esc_html( $z['n'] ) . '<small>Ø ' . esc_html( mxep_zahl( $v ) . ' ' . $z['u'] . mxep_ie( $k, $v ) ) . ' je Tag</small></span><i><b class="' . ( $voll ? 'ok' : '' ) . '" style="width:' . max( 2, min( 100, (int) round( $p ) ) ) . '%"></b></i><em>' . ( $p >= 100 ? '✓' : (int) round( $p ) . ' %' ) . '</em>'
			. ( ! empty( $z['sup'] ) ? '<u class="sp" title="Das Minimum nach Berg ist mit deinen Lebensmitteln nicht erreichbar. Fürs Essen zählt hier der offizielle Wert.">💊 Berg ' . ( $pb > 0 && $pb < 1 ? '&lt;1' : (int) round( $pb ) ) . ' %</u>' : '<u class="' . ( $pd >= 100 ? 'ok' : '' ) . '" title="Offizieller Wert (DGE)">' . ( $pd < 0 ? '' : ( $pd >= 100 ? 'DGE ✓' : 'DGE ' . (int) round( $pd ) . ' %' ) ) . '</u>' ) . '</li>';
	}
	$h .= '<div class="mxep-d"><div class="mxep-dh"><b>Deckung der Woche</b></div>' . mxep_erklaerung( $Z, $W ) . '<div class="mxep-db"><span class="' . ( $c['n75'] === $c['nb'] ? 'ok' : '' ) . '"><b>' . $c['n75'] . ' von ' . $c['nb'] . '</b><small>ab 75 % gedeckt</small></span><span class="' . ( $c['n90'] === $c['nb'] ? 'ok' : '' ) . '"><b>' . $c['n90'] . ' von ' . $c['nb'] . '</b><small>ab 90 % gedeckt</small></span></div>'
		. '<div class="mxep-dg"><div><h5 class="v">Vitamine</h5><ul>' . $gr['v'] . '</ul></div><div><h5 class="s">Mineralstoffe und Spurenelemente</h5><ul>' . $gr['s'] . '</ul></div></div></div>';
	if ( $luecke ) {
		$li = ''; $KK = mxep_kandidaten( $s ); $pfm = mxep_pref( $s )['mz']; $mzn = array_combine( array( 'f', 'm', 'a', 's' ), $namen );
		$tgz = array(); foreach ( (array) $wp['tage'] as $p ) { $da = array(); foreach ( (array) $p['sl'] as $x ) { if ( '' !== $x[3] ) { $da[ $x[3] ] = 1; } } foreach ( $da as $id => $e ) { $tgz[ $id ] = ( $tgz[ $id ] ?? 0 ) + 1; } } // an wie vielen Tagen steht ein Lebensmittel schon im Plan
		foreach ( $luecke as $l ) {
			$z = $Z['z'][ $l[1] ]; $mit = 100 * $l[2];
			list( $eg, $al, $mach, $plan, $weit ) = mxep_luecke_vorschlag( $s, $Z, $l[1], $KK ); $kk = $l[1]; $ist = (float) $W[ $kk ] / 7; $ziel = 0.75 * $z['ess'];
			$gr = function ( $id ) use ( $s ) { $m = mxep_merkmal( $id ); return $m ? mxep_grund( $id, $m, mxep_pref( $s ), mxlm_bd( $s )['form'] ) : array( '', false ); };
			$passt = function ( $ma ) use ( $pfm, $mzn ) { $o = array(); foreach ( $pfm as $b ) { if ( false !== strpos( (string) $ma, $b ) ) { $o[] = $mzn[ $b ]; } } return $o ? 'Passt zu: ' . implode( ', ', $o ) : ''; };
			$ch = function ( $L, $btn = false ) use ( $z, $kk, $gr, $passt, $tgz ) { $o = ''; foreach ( $L as $x ) { $pz = $btn ? $passt( $x['ma'] ?? '' ) : ''; $o .= '<span class="ch"><b>' . esc_html( $x['n'] ) . '</b><small>' . esc_html( $x['men'] ) . '</small><i>' . esc_html( mxep_zahl( $x['v'] ) . ' ' . $z['u'] . mxep_ie( $kk, $x['v'] ) ) . '</i>' . ( '' !== $pz ? '<small class="pz">' . esc_html( $pz ) . '</small>' : '' ) . ( $btn ? ( ( $tgz[ $x['id'] ] ?? 0 ) >= 7 ? '<small class="pz">✓ Steht schon jeden Tag im Plan</small>' : ( ( $tgz[ $x['id'] ] ?? 0 ) > 0 ? '<small class="pz">Schon an ' . (int) $tgz[ $x['id'] ] . ( 1 === (int) $tgz[ $x['id'] ] ? ' Tag' : ' Tagen' ) . ' im Plan</small>' : '' ) . '<button type="button" class="mxep-wre" data-id="' . esc_attr( $x['id'] ) . '" data-k="' . esc_attr( $kk ) . '">＋ In den Plan</button>' ) : ( ( $g = $gr( $x['id'] ) ) && '' !== $g[0] ? '<em>' . esc_html( $g[0] ) . '</em>' . ( $g[1] ? '<button type="button" class="mxep-wok" data-id="' . esc_attr( $x['id'] ) . '">✓ Doch erlauben</button>' : '' ) : '' ) ) . '</span>'; } return $o; };
			$vh = '<p class="vs z">Dein Essen: <b>' . esc_html( mxep_zahl( $ist ) . ' ' . $z['u'] . mxep_ie( $kk, $ist ) ) . '</b> am Tag · Ziel: <b>' . esc_html( mxep_zahl( $ziel ) . ' ' . $z['u'] . mxep_ie( $kk, $ziel ) ) . '</b> · es fehlen <b>' . esc_html( mxep_zahl( max( 0, $ziel - $ist ) ) . ' ' . $z['u'] ) . '</b>' . ( ! empty( $z['sup'] ) ? '<br><small>Ziel ist hier der offizielle Wert. Das Minimum nach Berg (' . esc_html( mxep_zahl( $z['min'] ) . ' ' . $z['u'] . mxep_ie( $kk, $z['min'] ) ) . ') geht nur mit Supplement.</small>' : '' ) . '</p>'
				. ( $mach ? '<p class="vs ja">✅ <b>So reicht es:</b> täglich ' . esc_html( $plan ) . '.</p>' : ( $weit ? '<p class="vs ja">✅ Mit mehreren dieser Lebensmittel am Tag zu schaffen. Setz sie mit ＋ gezielt in den Plan.</p>' : '<p class="vs nein">💊 Mit deinen Lebensmitteln nicht zu schaffen. Die Vorschläge unten bringen dich näher heran, der Rest geht nur mit Supplement.</p>' ) )
				. ( $eg ? '<p class="vs t">🍽 Aus deiner Liste (je 1 Portion)</p><div class="chs">' . $ch( $eg, true ) . '</div>' : '<p class="vs t">🍽 Aus deiner Liste gibt es dafür nichts Sinnvolles.</p>' )
				. ( $al ? '<p class="vs t">🔎 Besonders reich, steht aber nicht in deiner Liste</p><div class="chs">' . $ch( $al ) . '</div>' : '' );
			$li .= '<li class="lz"><details><summary><span>' . esc_html( $z['n'] ) . '</span><em>Essen ' . ( $l[0] > 0 && $l[0] < 0.01 ? '&lt;1' : (int) floor( 100 * $l[0] ) ) . ' %</em>' . ( $mach || $weit ? '<u class="ok">🍽 machbar</u>' : '<u class="off">💊 Supplement</u>' ) . '</summary>'
				. $vh . ( $sup && isset( $sup[ $l[1] ] ) ? '<p class="vs">💊 Mit deinen Supplementen: ' . (int) round( $mit ) . ' % vom Minimum nach Berg.</p>' : '' ) . '</details></li>';
		}
		$h .= '<div class="mxep-d mxep-lu"><div class="mxep-dh"><b>Noch offen: ' . count( $luecke ) . ( 1 === count( $luecke ) ? ' Stoff' : ' Stoffe' ) . '</b></div><p class="mxk-small">Tippe einen Stoff an: Du siehst, welche Lebensmittel helfen und zu welcher Mahlzeit sie passen. „＋ In den Plan“ setzt eins gezielt an die Tage, an denen es am besten passt, und rechnet alles neu.</p><ul>' . $li . '</ul><p class="mxk-small">'
			. ( $sup ? '💊 Deine ' . ( 'heute' === $wann ? 'Supplemente von heute' : 'zuletzt eingetragenen Supplemente' ) . ' zählen mit.' : '💊 Trag deine Supplemente im Reiter Supplemente ein, dann zählen sie hier mit.' ) . '</p></div>';
	}
	return $h . '<p class="mxk-small mxep-fn">Der Plan rechnet die Woche zusammen: Ein Tag darf viel von einem Stoff haben und der nächste wenig, wichtig ist der Durchschnitt. ' . ( $Z['ks'] > 0 ? 'Die Kalorien dürfen bis zu ' . (int) $Z['ks'] . ' % über deinem Ziel liegen, wenn dadurch mehr Stoffe gedeckt werden (einstellbar bei Mein Bedarf).' : 'Die Kalorien bleiben bei deinem Ziel (bei Mein Bedarf einstellbar).' ) . ' Wo das Minimum nach Berg mit deinen Lebensmitteln nicht erreichbar ist (💊), zählt fürs Essen der offizielle Wert. Salz zählt nicht mit.</p>';
}

// Stand der Angaben, von denen der Plan abhängt: ändert sich etwas, wird neu gerechnet
function mxep_stand( $s ) { return md5( wp_json_encode( array( mxlm_bd( $s ), mxep_pref( $s ), 6 ) ) ); }

// Gespeicherten Plan holen. Fehlt er, ist er von gestern oder haben sich die Angaben geändert, entsteht ein neuer.
function mxep_plan( $s, $neu = false ) {
	$uid = get_current_user_id(); $p = get_user_meta( $uid, 'mxep_plan', true ); $heute = wp_date( 'Y-m-d' ); $st = mxep_stand( $s );
	$ok = is_array( $p ) && ! empty( $p['sl'] ) && ( $p['d'] ?? '' ) === $heute && ( $p['h'] ?? '' ) === $st;
	if ( $ok && ! $neu ) { return $p; }
	// Was in den letzten beiden Vorschlägen stand, kommt seltener wieder (der letzte zählt stärker)
	$war = array(); $alt = array();
	if ( is_array( $p ) && ! empty( $p['sl'] ) ) { foreach ( $p['sl'] as $x ) { if ( '' !== ( $x[3] ?? '' ) ) { $war[] = (string) $x[3]; $alt[ (string) $x[3] ] = 0.8; } } }
	if ( is_array( $p ) ) { foreach ( (array) ( $p['war'] ?? array() ) as $id ) { if ( ! isset( $alt[ (string) $id ] ) ) { $alt[ (string) $id ] = 0.4; } } }
	$seed = function_exists( 'wp_rand' ) ? wp_rand( 1, 999999 ) : mt_rand( 1, 999999 );
	$p = mxep_bauen( $s, $seed, $alt ) + array( 'd' => $heute, 'h' => $st, 'seed' => $seed, 'no' => array(), 'war' => $war );
	update_user_meta( $uid, 'mxep_plan', $p );
	return $p;
}

// Supplemente, die mitzählen: die von heute, sonst die zuletzt eingetragenen (höchstens 14 Tage zurück). Rückgabe: array( Stoff => Menge, 'heute' | 'zuletzt' | '' )
function mxep_supplemente( $s ) {
	if ( ! function_exists( 'mxtb_eintraege' ) ) { return array( array(), '' ); }
	$e = mxtb_eintraege(); $heute = wp_date( 'Y-m-d' );
	for ( $i = 0; $i < 15; $i++ ) {
		$d = gmdate( 'Y-m-d', strtotime( $heute . ' 12:00 UTC' ) - $i * 86400 );
		$f = isset( $e[ $d ]['f'] ) && is_array( $e[ $d ]['f'] ) ? $e[ $d ]['f'] : array();
		if ( ! empty( $f['mi_z'] ) ) { $m = mxlm_mittel_summe( $f, $s ); if ( $m ) { return array( $m, 0 === $i ? 'heute' : 'zuletzt' ); } }
	}
	return array( array(), '' );
}

function mxep_zahl( $v ) { return $v >= 100 ? number_format( $v, 0, ',', '.' ) : ( $v >= 10 ? rtrim( rtrim( number_format( $v, 1, ',', '.' ), '0' ), ',' ) : rtrim( rtrim( number_format( $v, 2, ',', '.' ), '0' ), ',' ) ); }
// Menge lesbar: „2 Stück“, „½ Stück“, „1½ Portionen“, „150 g“
function mxep_menge( $m, $e ) {
	if ( in_array( $e, array( 'g', 'ml' ), true ) ) { return number_format( round( $m ), 0, ',', '.' ) . ' ' . $e; }
	$g = (int) floor( $m + 0.001 ); $halb = abs( $m - $g - 0.5 ) < 0.01;
	$z = $halb ? ( $g ? $g . '½' : '½' ) : ( abs( $m - round( $m ) ) < 0.01 ? (string) (int) round( $m ) : str_replace( '.', ',', (string) round( $m, 2 ) ) );
	$ein = mxlm_einheiten()[ $e ] ?? $e; $mehr = array( 'Scheibe' => 'Scheiben', 'Portion' => 'Portionen', 'Blatt' => 'Blätter', 'Glas' => 'Gläser', 'Tasse' => 'Tassen' );
	return $z . ' ' . ( $m > 1.01 && isset( $mehr[ $ein ] ) ? $mehr[ $ein ] : $ein );
}

// Der Inhalt des Reiters: Vorschlag je Mahlzeit, Summe, Deckung und was Essen allein nicht schafft
function mxep_html( $s, $plan, $hinweis = '', $rk = false ) {
	$a = mxlm_alle(); $Z = mxep_ziele( $s ); $t = mxep_summe( $plan ); $namen = mxep_mahlzeiten(); $z0 = function ( $v ) { return number_format( (float) $v, 0, ',', '.' ); };
	$form = 'lowcarb' === $Z['form'] ? 'Low Carb' : strtok( mxlm_formen()[ $Z['form'] ], ' ' );
	$chip = function ( $w, $l, $kl = '' ) { return '<span' . ( $kl ? ' class="' . $kl . '"' : '' ) . '><b>' . $w . '</b><small>' . $l . '</small></span>'; };
	$h = mxep_umschalter( false ) . '<div class="mxep-kopf"><div class="mxep-kt"><b>🥗 Dein Essensplan</b><small>Vorschlag für einen Tag · ' . esc_html( $form ) . ( mxep_pref( $s )['berg'] ? ' · nach Dr. Berg' : '' ) . '</small></div><div class="mxep-zs">'
		. $chip( $z0( $t['en'] ), 'von ' . $z0( $Z['en'] ) . ' kcal' ) . $chip( $z0( $t['pr'] ) . ' g', 'Eiweiß' ) . $chip( $z0( $t['khn'] ) . ' g', 'KH (max. ' . $z0( $Z['kh'] ) . ')', $t['khn'] > $Z['kh'] + 0.5 ? 'ue' : '' ) . $chip( $z0( $t['ft'] ) . ' g', 'Fett' ) . '</div>'
		. '<div class="mxep-kb"><button type="button" class="mxep-neu">🔄 Anderer Vorschlag</button><button type="button" class="mxep-pfb">⚙ Allergien &amp; Vorlieben</button></div></div>';
	if ( '' !== $hinweis ) { $h .= '<p class="mxep-hin"><span>' . esc_html( $hinweis ) . '</span>' . ( $rk ? '<button type="button" class="mxep-rk">Rückgängig</button>' : '' ) . '</p>'; }
	// Mahlzeiten
	$mz = array( '', '', '', '' ); $ms = array(); $leer = true;
	foreach ( (array) $plan['sl'] as $i => $x ) {
		$m = '' !== $x[3] ? mxep_merkmal( $x[3] ) : null;
		if ( ! $m || ! isset( $a[ $x[3] ] ) ) { continue; }
		$leer = false; $menge = $m['m'] * $x[4]; $g = mxlm_gramm( $x[3], $menge, $m['e'] ); $v = $a[ $x[3] ][4]; $k = (int) $x[0];
		$kc = (float) $v[0] * $g / 100; $ms[ $k ] = ( $ms[ $k ] ?? 0 ) + $kc;
		$mz[ $k ] .= '<li data-i="' . (int) $i . '" data-k="' . $k . '" data-id="' . esc_attr( $x[3] ) . '" data-m="' . esc_attr( (string) round( $menge, 2 ) ) . '" data-e="' . esc_attr( $m['e'] ) . '" data-n="' . esc_attr( $a[ $x[3] ][0] ) . '"><span><b>' . esc_html( $a[ $x[3] ][0] ) . '</b><small>'
			. esc_html( mxep_menge( $menge, $m['e'] ) . ( in_array( $m['e'], array( 'g', 'ml' ), true ) ? '' : ' · ' . $z0( $g ) . ' g' ) . ' · ' . $z0( $kc ) . ' kcal' ) . '</small></span><button type="button" class="mxep-t" aria-label="' . esc_attr( $a[ $x[3] ][0] ) . ' tauschen" title="Tauschen">🔁</button><button type="button" class="mxep-x" aria-label="' . esc_attr( $a[ $x[3] ][0] ) . ': mag ich nicht oder kann ich nicht essen" title="Mag ich nicht, kommt nie mehr vor">🚫</button></li>';
	}
	if ( $leer ) { return $h . '<p class="mxep-hin">Mit diesen Angaben bleibt nichts für einen Plan übrig. Nimm unter „Allergien &amp; Vorlieben“ etwas heraus.</p>'; }
	$anz = 0; foreach ( $namen as $k => $nm ) { if ( '' !== $mz[ $k ] ) { $anz++; } }
	$h .= '<div class="mxep-mg mxep-n' . $anz . '">';
	foreach ( $namen as $k => $nm ) {
		if ( '' === $mz[ $k ] ) { continue; }
		$h .= '<div class="mxep-m m' . $k . '"><div class="mxep-mh"><b>' . esc_html( $nm ) . '</b><small>' . $z0( $ms[ $k ] ?? 0 ) . ' kcal</small><button type="button" class="mxep-um" data-k="' . $k . '">＋ Übernehmen</button></div><ul class="mxep-l">' . $mz[ $k ] . '</ul></div>';
	}
	$h .= '</div><button type="button" class="mxep-ua">Alles in Mahlzeiten übernehmen</button><p class="mxep-msg" aria-live="polite"></p>';
	// Deckung
	list( $sup, $wann ) = mxep_supplemente( $s );
	$nb = 0; $ob = 0; $no = 0; $oo = 0; $gr = array( 'v' => '', 's' => '', 'm' => '' ); $luecke = array();
	foreach ( $Z['z'] as $k => $z ) {
		$v = (float) $t[ $k ]; $pm = $z['ess'] > 0 ? 100 * $v / $z['ess'] : -1; $pd = $z['dge'] > 0 ? 100 * $v / $z['dge'] : -1;
		if ( $pm >= 0 ) { $nb++; if ( $pm >= 99.5 ) { $ob++; } else { $luecke[] = array( $pm, $k ); } }
		if ( $pd >= 0 ) { $no++; if ( $pd >= 99.5 ) { $oo++; } }
		$p = $pm >= 0 ? $pm : $pd; $voll = $p >= 99.5;
		$gr[ 'm' === $z['b'] ? 's' : $z['b'] ] .= '<li><span>' . esc_html( $z['n'] ) . '<small>' . esc_html( mxep_zahl( $v ) . ' ' . $z['u'] ) . '</small></span><i><b class="' . ( $voll ? 'ok' : '' ) . '" style="width:' . max( 2, min( 100, (int) round( $p ) ) ) . '%"></b></i><em>' . ( $voll ? '✓' : (int) round( $p ) . ' %' ) . '</em>'
			. '<u class="' . ( $pd >= 99.5 ? 'ok' : '' ) . '" title="Offizieller Wert (DGE)">' . ( $pd < 0 ? '' : ( $pd >= 99.5 ? 'DGE ✓' : 'DGE ' . (int) round( $pd ) . ' %' ) ) . '</u></li>';
	}
	$h .= '<div class="mxep-d"><div class="mxep-dh"><b>Deckung aus dem Essen</b></div><div class="mxep-db"><span class="' . ( $ob === $nb ? 'ok' : '' ) . '"><b>' . $ob . ' von ' . $nb . '</b><small>Minimum nach Berg</small></span><span class="' . ( $oo === $no ? 'ok' : '' ) . '"><b>' . $oo . ' von ' . $no . '</b><small>Offizielle Werte (DGE)</small></span></div>'
		. '<div class="mxep-dg"><div><h5 class="v">Vitamine</h5><ul>' . $gr['v'] . '</ul></div><div><h5 class="s">Mineralstoffe und Spurenelemente</h5><ul>' . $gr['s'] . '</ul></div></div></div>';
	// Was Essen allein nicht schafft
	if ( $luecke ) {
		usort( $luecke, function ( $x, $y ) { return $x[0] <=> $y[0]; } ); $li = ''; $nie = array();
		foreach ( $luecke as $l ) {
			$z = $Z['z'][ $l[1] ]; $mit = isset( $sup[ $l[1] ] ) ? 100 * ( (float) $t[ $l[1] ] + (float) $sup[ $l[1] ] ) / $z['min'] : -1;
			if ( in_array( $l[1], array( 'b1', 'bz', 'bi' ), true ) ) { $nie[] = $z['n']; }
			$li .= '<li><span>' . esc_html( $z['n'] ) . '</span><em>Essen ' . ( $l[0] > 0 && $l[0] < 1 ? '&lt;1' : (int) round( $l[0] ) ) . ' %</em>' . ( $mit >= 99.5 ? '<u class="ok">💊 gedeckt</u>' : ( $mit >= 0 ? '<u>💊 ' . (int) round( $mit ) . ' %</u>' : '<u class="off">💊 offen</u>' ) ) . '</li>';
		}
		$h .= '<div class="mxep-d mxep-lu"><div class="mxep-dh"><b>Das schafft Essen allein nicht</b></div><ul>' . $li . '</ul><p class="mxk-small">'
			. ( 'heute' === $wann ? '💊 = mit deinen Supplementen von heute.' : ( 'zuletzt' === $wann ? '💊 = mit deinen zuletzt eingetragenen Supplementen.' : '💊 Trag deine Supplemente im Reiter Supplemente ein, dann zählen sie hier mit.' ) )
			. ( $nie ? ' ' . esc_html( implode( ', ', $nie ) ) . ': Das Minimum nach Berg ist mit normalem Essen nicht erreichbar.' : '' ) . '</p></div>';
	}
	return $h . '<p class="mxk-small mxep-fn">Gemessen am Minimum nach Berg. Wo das mit deinen Lebensmitteln nicht erreichbar ist, zählt der offizielle Wert. „DGE“ zeigt die offiziellen Werte (DGE/ÖGE 2025, Omega-3 nach EFSA). Durchschnittswerte. Salz zählt nicht mit (Natrium, bei Jodsalz auch Jod).</p>';
}

// Zeilen „So esse ich“, „Das esse ich nicht“ und „Vorlieben“ im Reiter Mein Bedarf (zum Aufklappen, speichert von selbst). Kurztexte dazu:
function mxep_pref_kurz( $s ) {
	$pf = mxep_pref( $s ); $bd = mxlm_bd( $s ); $md = mxep_meiden(); $mzn = array_combine( array( 'f', 'm', 'a', 's' ), mxep_mahlzeiten() );
	$essen = array( 'lowcarb' === $bd['form'] ? 'Low Carb' : strtok( mxlm_formen()[ $bd['form'] ], ' ' ) ); if ( $pf['berg'] ) { $essen[] = 'nach Dr. Berg'; } if ( $pf['einf'] ) { $essen[] = 'einfach'; }
	$essen[] = implode( ', ', array_map( function ( $b ) use ( $mzn ) { return $mzn[ $b ]; }, $pf['mz'] ) );
	$vl = array(); foreach ( array( 'mehr' => 'gern mehr', 'wenig' => 'nur wenig', 'nein' => 'mag ich nicht', 'selten' => 'nur selten', 'ja' => 'besonders gern' ) as $k => $l ) { if ( $pf[ $k ] ) { $vl[] = count( $pf[ $k ] ) . ' ' . $l; } }
	return array( 'essen' => implode( ' · ', $essen ), 'nicht' => $pf['al'] ? implode( ', ', array_map( function ( $k ) use ( $md ) { return $md[ $k ]; }, $pf['al'] ) ) : 'Nichts ausgeschlossen', 'vorl' => $vl ? implode( ' · ', $vl ) : 'Noch nichts eingetragen' );
}
// Zeile „Sag es in deinen Worten“ (nur wenn die KI dafür freigeschaltet ist)
function mxep_ki_zeile() {
	if ( ! mxep_ki_ok() ) { return ''; }
	return mxlm_zeile( 'ki', '✨', 'Sag es in deinen Worten', 'Schreib frei, die App sortiert es für dich ein', '<div class="mxep-ki"><textarea class="mxep-kit" rows="3" maxlength="900" placeholder="Zum Beispiel: Low Carb, vor allem Tierisches, wenig Getreide und Reis, keine Pflanzenöle, höchstens mal Olivenöl, kein Rosenkohl" aria-label="Sag es in deinen Worten"></textarea><button type="button" class="mxep-kib">Einsortieren</button><div class="mxep-kiv" aria-live="polite"></div></div>' );
}
// Lebensmittel-Gruppen, aus denen wegen „Das esse ich nicht“ gar nichts mehr übrig bleibt
function mxep_gruppen_weg( $pf ) { $o = array(); foreach ( array_keys( mxep_gruppen() ) as $k ) { if ( ! mxep_gruppe_moeglich( $k, $pf['al'] ) ) { $o[] = $k; } } return $o; }
function mxep_pref_html( $s ) {
	$pf = mxep_pref( $s ); $a = mxlm_alle(); $kz = mxep_pref_kurz( $s ); $bd = mxlm_bd( $s );
	$h = '<div class="mxep-pf">';
	$of = ''; foreach ( mxlm_formen() as $k => $l ) { $of .= '<option value="' . esc_attr( $k ) . '"' . ( $k === $bd['form'] ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
	$e = '<div class="mxes-bf"><label class="b"><span>Ernährungsform</span><select class="mxes-bo">' . $of . '</select></label></div>'
		. '<p class="mxep-pt">Ausrichtung</p><div class="mxep-bg"><button type="button" aria-pressed="' . ( $pf['berg'] ? 'true' : 'false' ) . '"' . ( $pf['berg'] ? ' class="on"' : '' ) . '>Nach Dr. Berg</button><small>Kein Getreide, keine Kartoffeln, keine Hülsenfrüchte, kein Rapsöl, Obst nur Beeren, viel Gemüse, kein Snack.</small></div>'
		. '<p class="mxep-pt">Einfach essen</p><div class="mxep-bg mxep-eb"><button type="button" aria-pressed="' . ( $pf['eine'] ? 'true' : 'false' ) . '"' . ( $pf['eine'] ? ' class="on"' : '' ) . '>Pro Mahlzeit nur eine Eiweißquelle</button><small>Zum Beispiel abends nur eine Fleischsorte statt mehrerer.</small></div>'
		. '<div class="mxep-bg mxep-ef" style="margin-top:8px"><button type="button" aria-pressed="' . ( $pf['einf'] ? 'true' : 'false' ) . '"' . ( $pf['einf'] ? ' class="on"' : '' ) . '>Höchstens 4 Sachen pro Mahlzeit</button><small>Wenige Lebensmittel, dafür größere Portionen.</small></div>'
		. '<p class="mxep-pt">Meine Mahlzeiten</p><div class="mxep-mz">';
	foreach ( array( 'f', 'm', 'a', 's' ) as $i => $b ) { $on = in_array( $b, $pf['mz'], true ); $e .= '<button type="button" data-k="' . $b . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? ' class="on"' : '' ) . '>' . esc_html( mxep_mahlzeiten()[ $i ] ) . '</button>'; }
	$h .= mxlm_zeile( 'essen', '🥩', 'So esse ich', $kz['essen'], $e . '</div>' );
	$n = '<p class="mxk-small" style="margin:0 0 8px">Tippe an, was du nicht verträgst oder gar nicht isst. Es kommt im Essensplan nie vor.</p><div class="mxep-al">';
	foreach ( mxep_meiden() as $k => $l ) { $on = in_array( $k, $pf['al'], true ); $n .= '<button type="button" data-k="' . esc_attr( $k ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? ' class="on"' : '' ) . '>' . str_replace( array( 'Meeresfrüchte', 'Schweinefleisch', 'Pflanzenöle', 'Olivenöl' ), array( 'Meeres&shy;früchte', 'Schweine&shy;fleisch', 'Pflanzen&shy;öle', 'Oliven&shy;öl' ), esc_html( $l ) ) . '</button>'; } // Trennstellen, damit lange Namen in der schmalen Spalte sauber umbrechen
	$h .= mxlm_zeile( 'nicht', '🚫', 'Das esse ich nicht', $kz['nicht'], $n . '</div>' );
	$v = ''; $wg = mxep_gruppen_weg( $pf ); // Gruppen, die über „Das esse ich nicht“ ganz ausgeschlossen sind, stehen hier nicht mehr zur Wahl
	foreach ( array( 'mehr' => 'Davon gern mehr', 'wenig' => 'Davon nur wenig' ) as $w => $l ) {
		$v .= '<p class="mxep-pt">' . esc_html( $l ) . '</p><div class="mxep-gr" data-w="' . $w . '">';
		foreach ( mxep_gruppen() as $k => $nm ) { $weg = in_array( $k, $wg, true ); $on = ! $weg && in_array( $k, $pf[ $w ], true ); $v .= '<button type="button" data-k="' . esc_attr( $k ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? ' class="on"' : '' ) . ( $weg ? ' hidden' : '' ) . '>' . esc_html( $nm ) . '</button>'; }
		$v .= '</div>';
	}
	foreach ( array( 'nein' => array( 'Mag ich nicht', 'z. B. Rosenkohl' ), 'selten' => array( 'Nur selten', 'z. B. Olivenöl' ), 'ja' => array( 'Mag ich besonders', 'z. B. Lachs' ) ) as $w => $l ) {
		$v .= '<p class="mxep-pt">' . esc_html( $l[0] ) . '</p><div class="mxep-fl" data-w="' . $w . '">';
		foreach ( $pf[ $w ] as $id ) { if ( isset( $a[ $id ] ) ) { $v .= '<span class="mxep-chip" data-id="' . esc_attr( $id ) . '">' . esc_html( $a[ $id ][0] ) . '<button type="button" aria-label="' . esc_attr( $a[ $id ][0] ) . ' entfernen">×</button></span>'; } }
		$v .= '<span class="mxep-in"><input type="text" list="mxep-dl" maxlength="60" autocomplete="off" enterkeyhint="done" placeholder="' . esc_attr( $l[1] ) . '" aria-label="' . esc_attr( $l[0] ) . '"><button type="button" class="mxep-plus" aria-label="Hinzufügen">＋</button></span></div>';
	}
	if ( $pf['ok'] ) { $v .= '<p class="mxep-pt">Ausnahmen von den Berg-Regeln (doch erlaubt)</p><div class="mxep-fl" data-w="ok">'; foreach ( $pf['ok'] as $id ) { if ( isset( $a[ $id ] ) ) { $v .= '<span class="mxep-chip" data-id="' . esc_attr( $id ) . '">' . esc_html( $a[ $id ][0] ) . '<button type="button" aria-label="' . esc_attr( $a[ $id ][0] ) . ' entfernen">×</button></span>'; } } $v .= '</div>'; }
	$h .= mxlm_zeile( 'vorl', '❤️', 'Vorlieben', $kz['vorl'], $v . '<p class="mxep-ps" aria-live="polite"></p>' );
	$h .= '<datalist id="mxep-dl">';
	foreach ( array_keys( mxep_merkmale() ) as $id ) { if ( isset( $a[ $id ] ) ) { $h .= '<option value="' . esc_attr( $a[ $id ][0] ) . '" data-id="' . esc_attr( $id ) . '">'; } }
	return $h . '</datalist></div>';
}

// „Sag es in deinen Worten“: Die KI sortiert einen freien Text in die vorhandenen Einstellungen ein. Zunächst nur für Admins (später: Option mxep_ki_alle).
function mxep_ki_ok() { return is_user_logged_in() && function_exists( 'mxw_claude' ) && ( current_user_can( 'manage_options' ) || get_option( 'mxep_ki_alle' ) ); }
// Was die KI vorschlagen darf, auf das Erlaubte zurechtgestutzt: form, berg, mz, al, mehr, wenig, nein, selten, ja, offen (was sich nicht einordnen lässt)
function mxep_ki_sauber( $j ) {
	$j = is_array( $j ) ? $j : array();
	$pf = mxep_pref( array( 'ep' => array( 'al' => $j['al'] ?? array(), 'mehr' => $j['mehr'] ?? array(), 'wenig' => $j['wenig'] ?? array(), 'nein' => $j['nein'] ?? array(), 'selten' => $j['selten'] ?? array(), 'ja' => $j['ja'] ?? array() ) ) );
	$form = (string) ( $j['form'] ?? '' ); $offen = array();
	foreach ( array_slice( (array) ( $j['offen'] ?? array() ), 0, 12 ) as $t ) { $t = mb_substr( trim( sanitize_text_field( (string) ( is_scalar( $t ) ? $t : '' ) ) ), 0, 160 ); if ( '' !== $t ) { $offen[] = $t; } }
	// berg und mz nur, wenn die KI sie nennt: mz leer heißt „dazu wurde nichts gesagt“
	$pf['berg'] = ! empty( $j['berg'] ) && 'false' !== $j['berg'] ? 1 : 0; $pf['eine'] = ! empty( $j['eine'] ) && 'false' !== $j['eine'] ? 1 : 0;
	$pf['mz'] = array_values( array_intersect( array( 'f', 'm', 'a', 's' ), array_map( 'strval', array_filter( (array) ( $j['mz'] ?? array() ), 'is_scalar' ) ) ) );
	return $pf + array( 'form' => isset( mxlm_formen()[ $form ] ) ? $form : '', 'offen' => $offen );
}
// Freien Text einsortieren lassen. Rückgabe: array( 'v' => Vorschlag ) oder array( 'fehler' => Text )
function mxep_ki_holen( $text ) {
	$text = mb_substr( trim( (string) $text ), 0, 900 );
	if ( mb_strlen( $text ) < 3 ) { return array( 'fehler' => 'Schreib kurz auf, wie du essen möchtest.' ); }
	$uid = get_current_user_id(); $heute = gmdate( 'Y-m-d' ); $z = (array) get_user_meta( $uid, 'mxep_kn', true );
	if ( ! user_can( $uid, 'manage_options' ) && (int) ( $z[ $heute ] ?? 0 ) >= 5 ) { return array( 'fehler' => 'Für heute ist das Einsortieren per Text aufgebraucht. Morgen geht es weiter.' ); }
	update_user_meta( $uid, 'mxep_kn', array( $heute => (int) ( $z[ $heute ] ?? 0 ) + 1 ) );
	$a = mxlm_alle(); $paar = function ( $l ) { $o = array(); foreach ( $l as $k => $n ) { $o[] = $k . ' = ' . $n; } return implode( '; ', $o ); };
	$lm = array(); foreach ( array_keys( mxep_merkmale() ) as $id ) { if ( isset( $a[ $id ] ) ) { $lm[ $id ] = $a[ $id ][0]; } }
	$sys = "Du sortierst die Essens-Wünsche einer Person in die Einstellungen einer Ernährungs-App ein. Du bekommst einen freien Text auf Deutsch.\n"
		. "Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n"
		. '{"form":"","berg":false,"eine":false,"mz":[],"al":[],"mehr":[],"wenig":[],"nein":[],"selten":[],"ja":[],"offen":[]}' . "\n\n"
		. "form: Ernährungsform, nur wenn die Person eine nennt, sonst leer. Erlaubt: " . $paar( mxlm_formen() ) . "\n"
		. "berg: true, wenn die Person sich nach Dr. Berg, Eric Berg oder Healthy Keto ernähren möchte, sonst false. Das ist ein eigener Schalter und gehört NICHT in offen.\n"
		. "eine: true, wenn die Person pro Mahlzeit nur eine Eiweißquelle möchte (zum Beispiel nur eine Fleischsorte pro Abendessen, nicht mehrere Fleisch- oder Fischsorten zusammen), sonst false. Das ist ein eigener Schalter und gehört NICHT in offen.\n"
		. "mz: die Mahlzeiten, die die Person isst, nur wenn sie klar sagt, welche. Erlaubt: f = Frühstück; m = Mittag; a = Abendbrot; s = Snack. Beispiele: kein Frühstück = m,a,s. Keine Snacks = f,m,a. Nur mittags und abends = m,a. Sagt sie nur eine Zahl (zwei Mahlzeiten), ohne welche: mz leer lassen und den Wunsch in offen.\n"
		. "al: Gruppen, die die Person gar nicht isst oder nicht verträgt. Erlaubt: " . $paar( mxep_meiden() ) . "\n"
		. "mehr und wenig: Lebensmittel-Gruppen, von denen die Person gern mehr oder nur wenig möchte. Erlaubt: " . $paar( mxep_gruppen() ) . "\n"
		. "nein, selten, ja: einzelne Lebensmittel, die die Person nie, nur selten oder besonders gern isst. Erlaubt sind nur diese Schlüssel: " . $paar( $lm ) . "\n"
		. "offen: jeder Wunsch, der sich mit diesen Feldern nicht ausdrücken lässt, als kurzer Satz in den Worten der Person (zum Beispiel Uhrzeiten, Zahl der Mahlzeiten, Mengen, Zubereitung, Kalorien, Lebensmittel, die nicht in der Liste stehen).\n\n"
		. "Regeln:\n- Verwende nur die Schlüssel links vom Gleichheitszeichen, nie die Namen.\n- Trage nur ein, was die Person wirklich sagt. Nichts dazudenken, nichts aus Gewohnheit ergänzen.\n"
		. "- Nie, kein, vertrage ich nicht, allergisch: passt eine Gruppe aus al genau, nimm sie, sonst die einzelnen Lebensmittel in nein. Bei einer ganzen Gruppe aus mehr/wenig, die jemand gar nicht isst, trage alle passenden Lebensmittel in nein ein.\n"
		. "- Wenig, selten, höchstens mal, ab und zu: eine ganze Gruppe in wenig, ein einzelnes Lebensmittel in selten.\n- Viel, vor allem, gern, am liebsten: eine ganze Gruppe in mehr, ein einzelnes Lebensmittel in ja.\n"
		. "- Tierische Produkte oder Tierisches = fl, fi, ei, mi. Kohlenhydrat-Beilagen wie Getreide, Reis, Brot, Nudeln = gt.\n- „Keine Pflanzenöle, höchstens Olivenöl“ = al oe und selten olivenoel. „Gar kein Öl“ = al oe und nein olivenoel.\n"
		. "- Unverträglichkeit, Intoleranz, Allergie: immer die passende Gruppe in al. Histaminintoleranz, Histamin-Intoleranz, HIT, histaminarm = al hi. Laktoseintoleranz = al la. Glutenunverträglichkeit, Zöliakie = al gl.\n"
		. "- Schlage in mehr und ja nie etwas vor, das die Person nicht verträgt oder nicht isst. Bei Histamin (al hi) gehören Fisch und Meeresfrüchte (fi), Hülsenfrüchte (hu) und Soja (so) nie in mehr. „Tierisches“ heißt dann nur fl, ei, mi.\n"
		. "- Jeder Wunsch landet genau einmal: entweder in einem Feld oder in offen. Ist nichts zum Essen im Text, antworte mit leeren Listen.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $text ) ), 900, 'lebensmittel' );
	if ( ! $ok ) { return array( 'fehler' => is_string( $out ) && '' !== $out ? $out : 'Gerade nicht erreichbar. Bitte gleich noch einmal.' ); }
	$j = preg_match( '/\{.*\}/s', (string) $out, $m ) ? json_decode( $m[0], true ) : null;
	if ( ! is_array( $j ) ) { return array( 'fehler' => 'Das habe ich nicht verstanden. Schreib es bitte etwas einfacher.' ); }
	return array( 'v' => mxep_ki_sauber( $j ) );
}
// Vorschlag der KI in die bestehenden Vorlieben einfügen: Neues ergänzt, bei Widerspruch gilt das Neue. Rückgabe: neue Vorlieben
function mxep_ki_mischen( $pf, $v ) {
	$pf['al'] = array_merge( $pf['al'], $v['al'] );
	foreach ( array( 'mehr' => 'wenig', 'wenig' => 'mehr' ) as $x => $y ) { $pf[ $x ] = array_merge( array_diff( $pf[ $x ], $v[ $y ] ), $v[ $x ] ); }
	foreach ( array( 'nein', 'selten', 'ja' ) as $x ) { $andere = array(); foreach ( array( 'nein', 'selten', 'ja' ) as $y ) { if ( $y !== $x ) { $andere = array_merge( $andere, $v[ $y ] ); } } $pf[ $x ] = array_merge( array_diff( $pf[ $x ], $andere ), $v[ $x ] ); }
	if ( ! empty( $v['mz'] ) ) { $pf['mz'] = $v['mz']; }
	if ( ! empty( $v['eine'] ) ) { $pf['eine'] = 1; }
	if ( ! empty( $v['berg'] ) ) { if ( empty( $pf['berg'] ) && empty( $v['mz'] ) ) { $pf['mz'] = array_values( array_diff( $pf['mz'], array( 's' ) ) ); } $pf['berg'] = 1; } // Berg heißt: kein Snack, außer es wurde ausdrücklich anders gesagt
	// „Gern mehr“ für etwas, das die Person gar nicht isst oder verträgt, ergibt keinen Sinn und fällt weg
	$pf = mxep_pref( array( 'ep' => $pf ) );
	$pf['mehr'] = array_values( array_filter( $pf['mehr'], function ( $g ) use ( $pf ) { return mxep_gruppe_moeglich( $g, $pf['al'], $pf['berg'] ); } ) );
	return $pf;
}
// Vorschau: was die KI verstanden hat (Neues farbig, schon Eingestelltes grau mit Haken), was nicht passt, was sich nicht einordnen lässt, Knöpfe
function mxep_ki_html( $s, $v ) {
	$pf = mxep_pref( $s ); $neu = mxep_ki_mischen( $pf, $v ); $a = mxlm_alle(); $bd = mxlm_bd( $s ); $z = ''; $n = 0; $mzn = array_combine( array( 'f', 'm', 'a', 's' ), mxep_mahlzeiten() );
	// $liste = was die KI nennt, $alt = was schon eingestellt ist: Neues zählt, schon Eingestelltes steht grau dabei
	$zeile = function ( $titel, $liste, $alt, $map, $kl ) use ( &$z, &$n ) {
		if ( ! $liste ) { return; }
		$t = '';
		foreach ( $liste as $k ) { $nm = is_array( $map[ $k ] ?? '' ) ? $map[ $k ][0] : (string) ( $map[ $k ] ?? $k ); $da = in_array( $k, $alt, true ); if ( ! $da ) { $n++; } $t .= '<b class="' . ( $da ? 'da' : $kl ) . '">' . ( $da ? '✓ ' : '' ) . esc_html( $nm ) . '</b>'; }
		$z .= '<p class="mxep-kz"><span>' . esc_html( $titel ) . '</span>' . $t . '</p>';
	};
	if ( '' !== $v['form'] ) { $zeile( 'Ernährungsform', array( $v['form'] ), array( $bd['form'] ), mxlm_formen(), 'f' ); }
	if ( ! empty( $v['eine'] ) ) { $zeile( 'Regel', array( 'eine' ), $pf['eine'] ? array( 'eine' ) : array(), array( 'eine' => 'Pro Mahlzeit nur eine Eiweißquelle' ), 'f' ); }
	if ( $v['berg'] ) { $zeile( 'Ausrichtung', array( 'berg' ), $pf['berg'] ? array( 'berg' ) : array(), array( 'berg' => 'Nach Dr. Berg' ), 'f' ); }
	if ( $neu['mz'] !== $pf['mz'] ) { $n++; $z .= '<p class="mxep-kz"><span>Meine Mahlzeiten</span>'; foreach ( $neu['mz'] as $b ) { $z .= '<b class="f">' . esc_html( $mzn[ $b ] ) . '</b>'; } $z .= '</p>'; }
	$weg = array_values( array_diff( $v['mehr'], $neu['mehr'] ) ); // passt nicht zu dem, was die Person nicht isst
	$zeile( 'Das esse ich nicht', $v['al'], $pf['al'], mxep_meiden(), 'r' ); $zeile( 'Davon gern mehr', array_values( array_diff( $v['mehr'], $weg ) ), $pf['mehr'], mxep_gruppen(), 'g' ); $zeile( 'Davon nur wenig', $v['wenig'], $pf['wenig'], mxep_gruppen(), 'o' );
	$zeile( 'Mag ich nicht', $v['nein'], $pf['nein'], $a, 'r' ); $zeile( 'Nur selten', $v['selten'], $pf['selten'], $a, 'o' ); $zeile( 'Mag ich besonders', $v['ja'], $pf['ja'], $a, 'g' );
	$h = '<div class="mxep-kv"><p class="mxep-pt">Das habe ich verstanden</p>' . ( '' !== $z ? $z : '<p class="mxk-small">' . ( $v['offen'] ? 'Nichts davon passt in die Einstellungen.' : 'Dazu habe ich nichts gefunden, was sich einstellen lässt.' ) . '</p>' );
	if ( '' !== $z && ! $n ) { $h .= '<p class="mxk-small">✓ Das steht alles schon in deinen Einstellungen.</p>'; }
	if ( $weg ) { $g = mxep_gruppen(); $h .= '<p class="mxep-kw">Nicht übernommen, weil es nicht zu „Das esse ich nicht“ passt: gern mehr ' . esc_html( implode( ', ', array_map( function ( $k ) use ( $g ) { return $g[ $k ]; }, $weg ) ) ) . '.</p>'; }
	if ( $v['offen'] ) { $h .= '<p class="mxep-pt">Dafür gibt es keinen Bereich</p><ul class="mxep-ko">'; foreach ( $v['offen'] as $t ) { $h .= '<li>' . esc_html( $t ) . '</li>'; } $h .= '</ul>'; }
	$dat = $v; unset( $dat['offen'] );
	return $h . '<div class="mxep-kk">' . ( $n ? '<button type="button" class="mxep-kok" data-v="' . esc_attr( wp_json_encode( $dat ) ) . '">Übernehmen</button>' : '' ) . '<button type="button" class="mxep-kx">' . ( $n ? 'Verwerfen' : 'Schließen' ) . '</button></div></div>';
}

// Platzhalter im Reiter: der Plan wird erst gerechnet, wenn jemand den Reiter öffnet
function mxep_reiter_html() { return '<div class="mxep" data-l="0"><p class="mxk-small">Lädt …</p></div>'; }

if ( function_exists( 'add_action' ) ) {
	add_action( 'wp_ajax_mxep', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_set' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		wp_send_json_success( mxep_aktion( sanitize_key( wp_unslash( (string) ( $_POST['op'] ?? '' ) ) ) ) );
	} );
}
// Aktionen des Reiters: zeigen, neu (anderer Vorschlag), woche (Ansicht Ganze Woche), wneu (neue Woche), tausch (ein Lebensmittel), nein (🚫 ein Lebensmittel kommt nie mehr vor), zurueck (das rückgängig machen),
// pref (Allergien und Vorlieben speichern), ki (freien Text einsortieren lassen, nur Vorschau), ki_ok (Vorschau übernehmen)
function mxep_aktion( $op ) {
	$s = mxtb_set();
	if ( 'pref' === $op ) {
		$teile = function ( $k ) { return array_filter( array_map( 'sanitize_key', explode( ',', (string) wp_unslash( $_POST[ $k ] ?? '' ) ) ) ); };
		$s['ep'] = mxep_pref( array( 'ep' => array( 'al' => $teile( 'al' ), 'nein' => $teile( 'nein' ), 'ja' => $teile( 'ja' ), 'mehr' => $teile( 'mehr' ), 'wenig' => $teile( 'wenig' ), 'selten' => $teile( 'selten' ), 'ok' => $teile( 'ok' ), 'eine' => ! empty( $_POST['eine'] ) ? 1 : 0, 'einf' => ! empty( $_POST['einf'] ) ? 1 : 0, 'berg' => ! empty( $_POST['berg'] ) ? 1 : 0, 'mz' => $teile( 'mz' ) ) ) );
		mxtb_set_save( $s );
		return array( 'ok' => 1, 'pref' => $s['ep'], 'weg' => mxep_gruppen_weg( $s['ep'] ), 'kurz' => function_exists( 'mxes_kurz' ) ? mxes_kurz( $s ) : mxep_pref_kurz( $s ) );
	}
	if ( 'ki' === $op ) {
		if ( ! mxep_ki_ok() ) { return array( 'kiv' => '<p class="mxep-kf">Das ist noch nicht freigeschaltet.</p>' ); }
		$r = mxep_ki_holen( sanitize_textarea_field( wp_unslash( (string) ( $_POST['text'] ?? '' ) ) ) );
		return array( 'kiv' => isset( $r['v'] ) ? mxep_ki_html( $s, $r['v'] ) : '<p class="mxep-kf">' . esc_html( (string) ( $r['fehler'] ?? 'Das hat nicht geklappt.' ) ) . '</p>' );
	}
	if ( 'ki_ok' === $op ) {
		// Übernehmen: der Vorschlag kommt aus der Vorschau zurück und wird hier noch einmal geprüft. Die Ernährungsform speichert der Browser danach über „Mein Bedarf“.
		if ( ! mxep_ki_ok() ) { return array( 'ok' => 0 ); }
		$v = mxep_ki_sauber( json_decode( (string) wp_unslash( $_POST['v'] ?? '' ), true ) );
		$s['ep'] = mxep_ki_mischen( mxep_pref( $s ), $v ); mxtb_set_save( $s );
		return array( 'ok' => 1, 'pf' => mxep_pref_html( $s ), 'form' => $v['form'] !== mxlm_bd( $s )['form'] ? $v['form'] : '' );
	}
	if ( 'nein' === $op ) {
		// Das Lebensmittel kommt in „Mag ich nicht“ und wird an seinem Platz ersetzt. Der Rest des Plans bleibt, wie er ist.
		$plan = mxep_plan( $s ); $i = (int) ( $_POST['i'] ?? -1 ); $id = (string) ( $plan['sl'][ $i ][3] ?? '' ); $a = mxlm_alle();
		if ( '' === $id ) { return array( 'html' => mxep_html( $s, $plan ) ); }
		$pf = mxep_pref( $s ); $pf['nein'][] = $id; $s['ep'] = mxep_pref( array( 'ep' => $pf ) ); mxtb_set_save( $s );
		$mult = (float) $plan['sl'][ $i ][4]; $neu = mxep_tauschen( $s, $plan, $i );
		if ( ! $neu ) { $neu = $plan; $neu['sl'][ $i ][3] = ''; $neu['sl'][ $i ][4] = 0.0; }
		$neu['h'] = mxep_stand( $s ); $neu['rk'] = array( $i, $id, $mult );
		update_user_meta( get_current_user_id(), 'mxep_plan', $neu );
		return array( 'html' => mxep_html( $s, $neu, '„' . ( $a[ $id ][0] ?? $id ) . '“ kommt nicht mehr vor.', true ), 'pf' => mxep_pref_html( $s ) );
	}
	if ( 'zurueck' === $op ) {
		$plan = get_user_meta( get_current_user_id(), 'mxep_plan', true ); $rk = is_array( $plan ) ? ( $plan['rk'] ?? null ) : null;
		if ( ! is_array( $rk ) || ! isset( $plan['sl'][ (int) $rk[0] ] ) ) { return array( 'html' => mxep_html( $s, mxep_plan( $s ) ) ); }
		$pf = mxep_pref( $s ); $pf['nein'] = array_values( array_diff( $pf['nein'], array( (string) $rk[1] ) ) ); $s['ep'] = mxep_pref( array( 'ep' => $pf ) ); mxtb_set_save( $s );
		$plan['sl'][ (int) $rk[0] ][3] = (string) $rk[1]; $plan['sl'][ (int) $rk[0] ][4] = (float) $rk[2]; $plan['h'] = mxep_stand( $s ); unset( $plan['rk'] );
		update_user_meta( get_current_user_id(), 'mxep_plan', $plan );
		return array( 'html' => mxep_html( $s, $plan ), 'pf' => mxep_pref_html( $s ) );
	}
	if ( 'tausch' === $op ) {
		$plan = mxep_plan( $s ); $neu = mxep_tauschen( $s, $plan, (int) ( $_POST['i'] ?? -1 ) );
		if ( ! $neu ) { return array( 'html' => mxep_html( $s, $plan, 'Dafür gibt es gerade keinen passenden Ersatz.' ) ); }
		update_user_meta( get_current_user_id(), 'mxep_plan', $neu );
		return array( 'html' => mxep_html( $s, $neu ) );
	}
	if ( 'wok' === $op ) {
		$wp = get_user_meta( get_current_user_id(), 'mxep_woche', true ); $a = mxlm_alle(); $id = (string) ( $_POST['id'] ?? '' );
		if ( ! is_array( $wp ) || empty( $wp['tage'] ) || '' === $id || ! isset( $a[ $id ] ) ) { return array( 'html' => mxep_woche_html( $s, mxep_woche_plan( $s ) ) ); }
		$pf = mxep_pref( $s ); $pf['ok'] = array_values( array_unique( array_merge( $pf['ok'], array( $id ) ) ) ); $pf['ja'] = array_values( array_unique( array_merge( $pf['ja'], array( $id ) ) ) );
		$s['ep'] = mxep_pref( array( 'ep' => $pf ) ); mxtb_set_save( $s );
		$np = mxep_woche_plan_bauen( $s, (int) ( $wp['seed'] ?? 1 ) ) + array( 'd' => $wp['d'] ?? wp_date( 'Y-m-d' ), 'h' => mxep_stand( $s ), 'seed' => (int) ( $wp['seed'] ?? 1 ) );
		update_user_meta( get_current_user_id(), 'mxep_woche', $np );
		return array( 'html' => mxep_woche_html( $s, $np, '„' . $a[ $id ][0] . '“ ist jetzt trotz Berg-Regel erlaubt und kommt im Plan vor. Rückgängig unter „Allergien & Vorlieben“.' ), 'pf' => mxep_pref_html( $s ) );
	}
	if ( 'wja' === $op ) {
		$wp = get_user_meta( get_current_user_id(), 'mxep_woche', true ); $a = mxlm_alle(); $id = (string) ( $_POST['id'] ?? '' );
		if ( ! is_array( $wp ) || empty( $wp['tage'] ) || '' === $id || ! isset( $a[ $id ] ) ) { return array( 'html' => mxep_woche_html( $s, mxep_woche_plan( $s ) ) ); }
		$pf = mxep_pref( $s ); $pf['ja'] = array_values( array_unique( array_merge( $pf['ja'], array( $id ) ) ) ); $pf['nein'] = array_values( array_diff( $pf['nein'], array( $id ) ) ); $pf['selten'] = array_values( array_diff( $pf['selten'], array( $id ) ) );
		$s['ep'] = mxep_pref( array( 'ep' => $pf ) ); mxtb_set_save( $s );
		$np = mxep_woche_plan_bauen( $s, (int) ( $wp['seed'] ?? 1 ) ) + array( 'd' => $wp['d'] ?? wp_date( 'Y-m-d' ), 'h' => mxep_stand( $s ), 'seed' => (int) ( $wp['seed'] ?? 1 ) );
		update_user_meta( get_current_user_id(), 'mxep_woche', $np );
		return array( 'html' => mxep_woche_html( $s, $np, '„' . $a[ $id ][0] . '“ steht jetzt bei „Mag ich besonders“ und kommt im Plan öfter vor.' ), 'pf' => mxep_pref_html( $s ) );
	}
	if ( 'wtausch' === $op || 'wrein' === $op ) {
		$wp = get_user_meta( get_current_user_id(), 'mxep_woche', true ); $a = mxlm_alle(); $nm = function ( $id ) use ( $a ) { return (string) ( $a[ $id ][0] ?? $id ); };
		if ( ! is_array( $wp ) || empty( $wp['tage'] ) || ( $wp['h'] ?? '' ) !== mxep_stand( $s ) ) { return array( 'html' => mxep_woche_html( $s, mxep_woche_plan( $s ) ) ); }
		if ( 'wtausch' === $op ) {
			$d = (int) ( $_POST['d'] ?? -1 ); $r = mxep_woche_tauschen( $s, $wp, $d, (int) ( $_POST['i'] ?? -1 ) );
			if ( ! $r ) { return array( 'html' => mxep_woche_html( $s, $wp, 'Dafür gibt es an diesem Tag gerade keinen passenden Ersatz.' ) ); }
			update_user_meta( get_current_user_id(), 'mxep_woche', $r[0] );
			return array( 'html' => mxep_woche_html( $s, $r[0], mxep_woche_tagname( $wp, $d ) . ': „' . $nm( $r[1] ) . '“ getauscht gegen „' . $nm( $r[2] ) . '“. Nochmal 🔄 bringt einen weiteren Vorschlag.' ) );
		}
		$id = sanitize_key( wp_unslash( (string) ( $_POST['id'] ?? '' ) ) ); $k = sanitize_key( wp_unslash( (string) ( $_POST['k'] ?? '' ) ) );
		$kz = mxep_woche_kz( $s ); $zi = $kz[1]['z'][ $k ] ?? null; $cur = $wp; $wo = array(); $grenze = false;
		$quote = function ( $p ) use ( $s, $kz, $zi ) { if ( ! $zi || $zi['ess'] <= 0 ) { return 0.0; } $L = mxep_woche_lage( $s, $p, $kz ); return $L[3][ $zi['i'] ] / 7 / $zi['ess']; }; $q0 = $quote( $wp );
		for ( $n = 0; $n < 3; $n++ ) { // bis zu 3 Tage je Tipp, bis der Stoff 75 % erreicht
			$e = mxep_woche_einfuegen( $s, $cur, $id, $kz ); if ( ! $e ) { break; }
			if ( mxep_woche_guete( mxep_woche_lage( $s, $e[0], $kz ) )[2] > mxep_woche_guete( mxep_woche_lage( $s, $cur, $kz ) )[2] ) { $grenze = true; break; } // würde Kalorien, Kohlenhydrate, Eiweiß oder eine Obergrenze reißen
			$cur = $e[0]; $wo[] = mxep_woche_tagname( $wp, $e[1] ) . ' (' . ( mxep_mahlzeiten()[ (int) $cur['tage'][ $e[1] ]['sl'][ $e[2] ][0] ] ?? '' ) . ( '' !== $e[3] ? ', statt ' . $nm( $e[3] ) : '' ) . ')';
			if ( ! $zi || $quote( $cur ) >= 0.75 ) { break; }
		}
		if ( ! $wo ) { return array( 'html' => mxep_woche_html( $s, $wp, '„' . $nm( $id ) . '“ ' . ( $grenze ? 'passt nicht mehr hinein, ohne Kalorien, Kohlenhydrate oder Eiweiß zu überschreiten.' : 'steht schon an jedem Tag oder passt auf keinen Platz.' ) ) ); }
		update_user_meta( get_current_user_id(), 'mxep_woche', $cur );
		return array( 'html' => mxep_woche_html( $s, $cur, '„' . $nm( $id ) . '“ eingeplant: ' . implode( ', ', $wo ) . '.' . ( $zi ? ' ' . $zi['n'] . ': ' . (int) floor( 100 * $q0 ) . ' % → ' . (int) floor( 100 * $quote( $cur ) ) . ' %.' : '' ) . ' Alles ist neu berechnet.' ) );
	}
	if ( 'wnein' === $op || 'wzurueck' === $op ) {
		$wp = get_user_meta( get_current_user_id(), 'mxep_woche', true ); $a = mxlm_alle();
		if ( ! is_array( $wp ) || empty( $wp['tage'] ) ) { return array( 'html' => mxep_woche_html( $s, mxep_woche_plan( $s ) ) ); }
		$pf = mxep_pref( $s ); $id = (string) ( 'wnein' === $op ? ( $_POST['id'] ?? '' ) : ( $wp['rk'] ?? '' ) );
		if ( '' === $id || ! isset( $a[ $id ] ) ) { return array( 'html' => mxep_woche_html( $s, $wp ) ); }
		$pf['nein'] = 'wnein' === $op ? array_values( array_unique( array_merge( $pf['nein'], array( $id ) ) ) ) : array_values( array_diff( $pf['nein'], array( $id ) ) );
		$s['ep'] = mxep_pref( array( 'ep' => $pf ) ); mxtb_set_save( $s );
		$np = mxep_woche_plan_bauen( $s, (int) ( $wp['seed'] ?? 1 ) ) + array( 'd' => $wp['d'] ?? wp_date( 'Y-m-d' ), 'h' => mxep_stand( $s ), 'seed' => (int) ( $wp['seed'] ?? 1 ) );
		if ( 'wnein' === $op ) { $np['rk'] = $id; }
		update_user_meta( get_current_user_id(), 'mxep_woche', $np );
		return array( 'html' => mxep_woche_html( $s, $np, 'wnein' === $op ? '„' . $a[ $id ][0] . '“ kommt nicht mehr vor, der Plan ist neu gerechnet.' : '', 'wnein' === $op ), 'pf' => mxep_pref_html( $s ) );
	}
	if ( 'woche' === $op || 'wneu' === $op ) { return array( 'html' => mxep_woche_html( $s, mxep_woche_plan( $s, 'wneu' === $op ) ) ); }
	return array( 'html' => mxep_html( $s, mxep_plan( $s, 'neu' === $op ) ) );
}

function mxep_css() {
	return <<<'HTML'
<style>
.mxtb .mxep{margin:0}
.mxtb .mxep-kopf{border:2px solid #1f7a4d;border-radius:20px;background:#f1faf5;padding:0 0 12px;margin:0 0 12px;overflow:hidden}
.mxtb .mxep-kt{display:flex;align-items:baseline;justify-content:space-between;gap:8px;flex-wrap:wrap;background:#1f7a4d;color:#fff;padding:10px 14px;margin:0 0 12px}
.mxtb .mxep-kt b{font-size:17px;color:#fff}.mxtb .mxep-kt small{font-size:12.5px;color:#fff;opacity:.9}
.mxtb .mxep-zs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;padding:0 12px}
.mxtb .mxep-zs span{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;min-width:0;padding:8px 2px;border-radius:12px;background:#fff;border:1px solid #cfe9db}
.mxtb .mxep-zs b{font-size:15px;color:#14112b;white-space:nowrap}.mxtb .mxep-zs small{font-size:10.5px;line-height:1.2;color:#4d5a53}
.mxtb .mxep-zs span.ue{border-color:#e3b4b4;background:#fdecec}.mxtb .mxep-zs span.ue b{color:#a33}
.mxtb .mxep-kb{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:10px 12px 0}
.mxtb .mxep-kb button,.mxtb .mxep-ua{min-height:46px;border-radius:99px!important;font-size:14.5px;font-weight:800;cursor:pointer;box-shadow:none!important;padding:0 10px!important;line-height:1.2}
.mxtb .mxep-neu,.mxtb .mxep-ua{border:0!important;background:linear-gradient(135deg,#2a9a63,#1f7a4d)!important;color:#fff!important}
.mxtb .mxep-pfb{border:1.5px solid #9fd3b8!important;background:#fff!important;color:#17603c!important}
.mxtb .mxep-ua{display:block;width:100%;margin:0 0 6px;font-size:16px;min-height:50px}
.mxtb .mxep button:disabled{opacity:.55}
.mxtb .mxep-hin{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 12px;padding:10px 12px;border-radius:12px;background:#fff4e2;border:1px solid #f6e3c2;color:#5a3a00;font-size:14px;font-weight:700}
.mxtb .mxep-l .mxep-x{background:#fdecec!important;font-size:16px}.mxtb .mxep-l li{gap:6px}.mxtb .mxep-rk{flex:0 0 auto;min-height:38px;padding:0 14px!important;border:1.5px solid #c98a2b!important;border-radius:99px!important;background:#fff!important;color:#5a3a00!important;font-size:13.5px;font-weight:800;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-msg{margin:0 0 12px;font-size:14px;font-weight:700;color:#1a7a3d;text-align:center}.mxtb .mxep-msg:empty{display:none}
.mxtb .mxep-mg{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin:0 0 12px}
.mxtb .mxep-m{--c:#d9710f;border:2px solid var(--c);border-radius:18px;background:#fff;overflow:hidden}
.mxtb .mxep-m.m1{--c:#0e8a8a}.mxtb .mxep-m.m2{--c:#5b34d1}.mxtb .mxep-m.m3{--c:#c2417a}
.mxtb .mxep-mh{display:flex;align-items:center;gap:8px;background:var(--c);color:#fff;padding:6px 6px 6px 14px;min-height:48px}
.mxtb .mxep-mh b{flex:0 1 auto;min-width:0;font-size:16px;color:#fff}.mxtb .mxep-mh small{flex:1 0 auto;font-size:12.5px;color:#fff;opacity:.92;white-space:nowrap}.mxtb .mxep-mh .mxep-um{flex:0 0 auto;width:auto!important;max-width:none;margin:0 0 0 auto!important}
.mxtb .mxep-um{min-height:38px;border:1.5px solid rgba(255,255,255,.7)!important;border-radius:99px!important;background:rgba(255,255,255,.16)!important;color:#fff!important;font-size:13px;font-weight:800;padding:0 12px!important;cursor:pointer;box-shadow:none!important;white-space:nowrap}
.mxtb .mxep-l{list-style:none!important;margin:0!important;padding:4px 8px 6px 14px!important}
.mxtb .mxep-l li{display:flex;align-items:center;gap:8px;margin:0!important;padding:6px 0!important;border-top:1px solid #efeaf7;list-style:none!important}.mxtb .mxep-l li:first-child{border-top:0}.mxtb .mxep-l li::before{content:none!important}
.mxtb .mxep-l span{flex:1;min-width:0;display:flex;flex-direction:column;line-height:1.25}.mxtb .mxep-l b{font-size:15.5px;color:#14112b;overflow-wrap:anywhere}.mxtb .mxep-l small{font-size:12.5px;color:#5a567a}
.mxtb .mxep-t,.mxtb .mxep-x{flex:0 0 42px;width:42px;height:42px;border:0!important;border-radius:50%!important;background:#f3eefe!important;font-size:17px;line-height:1;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-d{border:2px solid #2a1670;border-radius:18px;background:#fff;overflow:hidden;margin:0 0 12px}
.mxtb .mxep-dh{background:#2a1670;color:#fff;padding:10px 14px}.mxtb .mxep-dh b{font-size:16px;color:#fff}
.mxtb .mxep-db{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:12px 12px 0}
.mxtb .mxep-db span{display:flex;flex-direction:column;align-items:center;text-align:center;padding:8px 4px;border-radius:12px;background:#fff4e2;border:1px solid #f6e3c2}
.mxtb .mxep-db span.ok{background:#eefaf2;border-color:#bfe6cc}.mxtb .mxep-db b{font-size:17px;color:#14112b}.mxtb .mxep-db small{font-size:11.5px;color:#4d4a63}
.mxtb .mxep-dg{display:grid;grid-template-columns:minmax(0,1fr);gap:0 18px;padding:0 12px 10px}
.mxtb .mxep-dg h5{margin:12px 0 4px;padding:6px 10px;border-radius:10px;font-size:14px;color:#fff;background:#d9710f}.mxtb .mxep-dg h5.s{background:#0e8a8a}
.mxtb .mxep-dg ul,.mxtb .mxep-lu ul{list-style:none!important;margin:0!important;padding:0!important}
.mxtb .mxep-dg li{display:grid;grid-template-columns:minmax(0,1fr) 64px 40px 74px;gap:8px;align-items:center;margin:0!important;padding:5px 0!important;border-top:1px solid #f0ecf9;font-size:13.5px;list-style:none!important}.mxtb .mxep-dg li::before,.mxtb .mxep-lu li::before{content:none!important}
.mxtb .mxep-dg li span{min-width:0;font-weight:700;color:#14112b;line-height:1.2}.mxtb .mxep-dg li small{display:block;font-weight:400;font-size:11.5px;color:#6b6786}
.mxtb .mxep-dg li i{display:block;height:8px;border-radius:99px;background:#eee9fb;overflow:hidden}.mxtb .mxep-dg li i b{display:block;height:100%;border-radius:99px;background:#e0962a}.mxtb .mxep-dg li i b.ok{background:#1a7a3d}
.mxtb .mxep-dg li em{font-style:normal;font-weight:800;font-size:13px;text-align:right;white-space:nowrap}
.mxtb .mxep-dg li u,.mxtb .mxep-lu li u{text-decoration:none;font-size:11px;font-weight:700;text-align:center;white-space:nowrap;padding:3px 4px;border-radius:99px;background:#fff4e2;color:#7a4a00}
.mxtb .mxep-dg li u.ok,.mxtb .mxep-lu li u.ok{background:#e3f5ea;color:#17603c}.mxtb .mxep-dg li u:empty{background:none}
.mxtb .mxep-lu{border-color:#c2570a}.mxtb .mxep-lu .mxep-dh{background:#c2570a}
.mxtb .mxep-lu ul{padding:6px 12px 0!important}
.mxtb .mxep-lu li{display:grid;grid-template-columns:minmax(0,1fr) auto 92px;gap:8px;align-items:center;margin:0!important;padding:6px 0!important;border-top:1px solid #f6e9dc;font-size:14px;list-style:none!important}.mxtb .mxep-lu li:first-child{border-top:0}
.mxtb .mxep-lu li span{font-weight:700;color:#14112b}.mxtb .mxep-lu li em{font-style:normal;font-size:13px;color:#7a4a00;white-space:nowrap}.mxtb .mxep-lu li u{font-size:12px;background:#f1ebff;color:#3a2594}.mxtb .mxep-lu li u.off{background:#f3f1f8;color:#6b6786}
.mxtb .mxep-lu p{margin:8px 12px 12px}.mxtb .mxep-lu li .vs{grid-column:1/-1;margin:2px 0 0;font-size:13px;line-height:1.45;color:#3b3558}.mxtb .mxep-lu li .vs.ja{color:#17603c}.mxtb .mxep-lu li .vs.nein{color:#8a3b00}.mxtb .mxep-lu li .vs small{font-size:12px;color:#6b6585}.mxtb .mxep-lu li .vs.z{padding:6px 10px;border-radius:10px;background:#f6f3ff}.mxtb .mxep-lu li .vs.t{font-weight:800;margin-top:6px}.mxtb .mxep-lu li .chs{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:6px}.mxtb .mxep-lu li .ch{display:flex;flex-direction:column;padding:6px 10px;border-radius:10px;border:1px solid #e0d9f7;background:#fff;line-height:1.25;min-width:0}.mxtb .mxep-lu li .ch em{font-style:normal;font-size:11.5px;color:#8a4a08;margin-top:2px}.mxtb .mxep-lu li .ch .mxep-wok{margin-top:4px;border:1.5px solid #1f7a4d!important;background:#e3f5ea!important;color:#17603c!important;border-radius:99px!important;padding:3px 10px!important;font-size:12px;font-weight:700;cursor:pointer}.mxtb .mxep-lu li .ch .mxep-wja{margin-top:4px;border:1.5px solid #4a2fa8!important;background:#f3eefe!important;color:#4a2fa8!important;border-radius:99px!important;padding:3px 10px!important;font-size:12px;font-weight:700;cursor:pointer}.mxtb .mxep-lu li .ch b{font-size:13px;color:#14112b}.mxtb .mxep-lu li .ch small{font-size:11.5px;color:#6b6585}.mxtb .mxep-lu li .ch i{font-style:normal;font-size:12.5px;font-weight:800;color:#17603c}
.mxtb .mxep-wt li[data-id]{display:flex;flex-direction:row;align-items:center;gap:6px}.mxtb .mxep-wt li[data-id]>span{flex:1;min-width:0;display:flex;flex-direction:column;text-align:left}.mxtb .mxep-wx{flex:0 0 28px;width:28px;height:28px;border:0!important;border-radius:50%!important;background:#fdecec!important;font-size:13px;padding:0!important;cursor:pointer;line-height:1}
.mxtb .mxep-hint{margin:8px 0;padding:8px 12px;border-radius:10px;background:#fff6e5;color:#7a4a00;font-size:14px}.mxtb .mxep-hint button{margin-left:6px;border:1.5px solid #c98a2b!important;background:#fff!important;border-radius:99px!important;padding:3px 12px!important;font-weight:700;cursor:pointer}
.mxtb .mxep-er{margin:0 12px 8px;font-size:14px;line-height:1.5}.mxtb .mxep-er summary{cursor:pointer;font-weight:800;padding:8px 0;color:#4a2fa8}.mxtb .mxep-er p{margin:6px 0}.mxtb .mxep-fn{margin:0 2px 4px}
.mxtb .mxep-pf{border:2px solid #1f7a4d}.mxtb .mxep-pf .mxes-ch .ic{background:#e3f5ea}.mxtb .mxep-ps{font-weight:700;color:#1a7a3d}.mxtb .mxep-ps.f{color:#a8442e}
.mxtb .mxep-ki{margin:10px 0 4px;padding:2px 12px 12px;border-radius:16px;background:#f1faf5;border:1px solid #cfe9db}
.mxtb .mxep-kit{display:block;width:100%;box-sizing:border-box;min-height:84px;padding:12px 14px;border:1px solid #9fd3b8;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4;resize:vertical;margin:0}
.mxtb .mxep-kib,.mxtb .mxep-kok{display:block;width:100%;margin:10px 0 0;min-height:48px;border:0!important;border-radius:99px!important;background:linear-gradient(135deg,#2a9a63,#1f7a4d)!important;color:#fff!important;font-size:16px;font-weight:800;cursor:pointer;box-shadow:none!important}.mxtb .mxep-ki button:disabled{opacity:.6}
.mxtb .mxep-kv{margin:12px 0 0;padding:2px 12px 12px;border-radius:14px;background:#fff;border:2px solid #1f7a4d}.mxtb .mxep-kz{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0 0 8px}.mxtb .mxep-kz span{flex:0 0 100%;font-size:12.5px;font-weight:700;color:#5a567a}
.mxtb .mxep-kz b{padding:5px 12px;border-radius:99px;font-size:14px;background:#f1ebff;color:#241457}.mxtb .mxep-kz b.r{background:#fdecec;color:#8a2a20}.mxtb .mxep-kz b.g{background:#e3f5ea;color:#17603c}.mxtb .mxep-kz b.o{background:#fff0dd;color:#8a4a08}
.mxtb .mxep-ko{margin:0!important;padding:0!important;list-style:none!important}.mxtb .mxep-ko li{margin:0 0 6px!important;padding:8px 12px!important;border-radius:12px;background:#f3f1f8;color:#3b3857;font-size:14px;list-style:none!important}.mxtb .mxep-ko li::before{content:none!important}
.mxtb .mxep-kk{display:grid;grid-template-columns:1.4fr 1fr;gap:8px;margin:12px 0 0}.mxtb .mxep-kk .mxep-kok{margin:0}.mxtb .mxep-kk .mxep-kx:only-child{grid-column:1/3}
.mxtb .mxep-kx{min-height:48px;border:1.5px solid #cfc2fb!important;border-radius:99px!important;background:#fff!important;color:#4b2fd0!important;font-size:15px;font-weight:700;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-kf{margin:10px 0 0;font-size:14px;font-weight:700;color:#a8442e}
.mxtb .mxep-kz b.da{background:#f3f1f8;color:#6b6786;font-weight:700}.mxtb .mxep-kw{margin:0 0 8px;padding:8px 12px;border-radius:12px;background:#fff4e2;border:1px solid #f6e3c2;color:#5a3a00;font-size:13.5px;font-weight:700}
.mxtb .mxep-bg{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}.mxtb .mxep-bg small{flex:1 1 200px;font-size:12.5px;line-height:1.35;color:#5a567a}.mxtb .mxep-mz{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}@media(max-width:560px){.mxtb .mxep-mz{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxtb .mxep-mz button{white-space:nowrap}
.mxtb .mxep-bg button,.mxtb .mxep-mz button{min-height:42px;padding:0 14px!important;border:1.5px solid #d9cffa!important;border-radius:99px!important;background:#fff!important;color:#3a2594!important;font-size:14.5px;font-weight:700;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-mz button{padding:0 2px!important;font-size:13.5px;min-width:0}.mxtb .mxep-bg button.on,.mxtb .mxep-mz button.on{background:#1f7a4d!important;border-color:#1f7a4d!important;color:#fff!important}.mxtb .mxep-bg button.on::before{content:"✓ "}
.mxtb .mxep-pt{margin:12px 0 6px;font-size:14px;font-weight:800;color:#14112b}
.mxtb .mxep-al,.mxtb .mxep-gr{display:flex;flex-wrap:wrap;gap:8px}
.mxtb .mxep-al button,.mxtb .mxep-gr button{min-height:42px;padding:0 14px!important;border:1.5px solid #d9cffa!important;border-radius:99px!important;background:#fff!important;color:#3a2594!important;font-size:14.5px;font-weight:700;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-al button.on{background:#c0392b!important;border-color:#c0392b!important;color:#fff!important}.mxtb .mxep-al button.on::before{content:"✕ "}
.mxtb .mxep-gr[data-w=mehr] button.on{background:#1f7a4d!important;border-color:#1f7a4d!important;color:#fff!important}.mxtb .mxep-gr[data-w=mehr] button.on::before{content:"▲ "}.mxtb .mxep-gr[data-w=wenig] button.on{background:#c2570a!important;border-color:#c2570a!important;color:#fff!important}.mxtb .mxep-gr[data-w=wenig] button.on::before{content:"▼ "}
.mxtb .mxep-fl{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.mxtb .mxep-chip{display:inline-flex;align-items:center;gap:2px;min-height:40px;padding:0 4px 0 14px;border-radius:99px;background:#f1ebff;color:#241457;font-size:14.5px;font-weight:700}
.mxtb .mxep-fl[data-w=nein] .mxep-chip{background:#fdecec;color:#8a2a20}.mxtb .mxep-fl[data-w=selten] .mxep-chip{background:#fff0dd;color:#8a4a08}.mxtb .mxep-fl[data-w=ok] .mxep-chip{background:#e8f0fe;color:#1f3f8f}.mxtb .mxep-fl[data-w=ja] .mxep-chip{background:#e3f5ea;color:#17603c}
.mxtb .mxep-chip button{width:34px;height:34px;border:0!important;border-radius:50%!important;background:none!important;color:inherit!important;font-size:19px;line-height:1;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-in{display:flex;gap:6px;flex:1 1 220px;min-width:0}
.mxtb .mxep-in input{flex:1;min-width:0;min-height:44px;border-radius:99px!important;border:1px solid #d9cffa!important;background:#faf8ff!important;padding:0 14px!important;font-size:16px;box-sizing:border-box;margin:0}
.mxtb .mxep-plus{flex:0 0 44px;height:44px;border:0!important;border-radius:50%!important;background:linear-gradient(135deg,#2a9a63,#1f7a4d)!important;color:#fff!important;font-size:20px;font-weight:700;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxep-tg{display:grid;grid-template-columns:1fr 1fr;gap:6px;padding:5px;margin:0 0 12px;border-radius:99px;background:#eaf6ef;border:1px solid #cfe9db}
.mxtb .mxep-tg button{min-height:44px;border:0!important;border-radius:99px!important;background:transparent!important;color:#17603c!important;font-size:15px;font-weight:800;cursor:pointer;box-shadow:none!important;padding:0 8px!important}
.mxtb .mxep-tg button.on{background:linear-gradient(135deg,#2a9a63,#1f7a4d)!important;color:#fff!important}
.mxtb .mxep-wneu{border:0!important;background:linear-gradient(135deg,#2a9a63,#1f7a4d)!important;color:#fff!important}
.mxtb .mxep-wtx{flex:0 0 28px;width:28px;height:28px;border:0!important;border-radius:50%!important;background:#e8f0fe!important;font-size:13px;padding:0!important;cursor:pointer;line-height:1;box-shadow:none!important}
.mxtb .mxep-lu li.lz{display:block;padding:0!important}.mxtb .mxep-lu li.lz>details>summary{display:grid;grid-template-columns:minmax(0,1fr) auto auto 14px;gap:6px;align-items:center;min-height:44px;padding:4px 0;cursor:pointer;list-style:none}.mxtb .mxep-lu li.lz>details>summary::-webkit-details-marker{display:none}.mxtb .mxep-lu li.lz>details>summary::after{content:"▾";color:#c2570a;font-size:16px;transition:transform .15s}.mxtb .mxep-lu li.lz>details[open]>summary::after{transform:rotate(180deg)}
.mxtb .mxep-lu li.lz>details[open]{padding:0 0 12px}.mxtb .mxep-lu li.lz>details>summary>span{overflow-wrap:anywhere;line-height:1.2}.mxtb .mxep-lu li.lz>details>summary>u{padding:3px 8px}.mxtb .mxep-lu li.lz .vs{margin:6px 0 0}.mxtb .mxep-lu li.lz .chs{margin:6px 0 0}.mxtb .mxep-lu li.lz .ch{flex:1 1 150px}.mxtb .mxep-lu li.lz .ch .pz{color:#17603c;font-weight:700}.mxtb .mxep-lu li u.off{background:#f1ebff;color:#3a2594}.mxtb .mxep-lu>p.mxk-small:first-of-type{margin:10px 12px 0}
.mxtb .mxep-wre{margin-top:6px;min-height:36px;border:0!important;border-radius:99px!important;background:#1f7a4d!important;color:#fff!important;font-size:13px;font-weight:800;padding:0 12px!important;cursor:pointer;box-shadow:none!important}.mxtb .mxep-wre:disabled{opacity:.6}.mxtb .mxep-lu .mxep-hint{margin:10px 12px 0}.mxtb .mxep{overflow-anchor:none}.mxtb .mxep-dg li u.sp{background:#f1ebff;color:#3a2594}
.mxtb .mxep-wg{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin:0 0 12px}
.mxtb .mxep-wt{--c:#d9710f;border:2px solid var(--c);border-radius:18px;background:#fff;overflow:hidden;display:flex;flex-direction:column;min-width:0}
.mxtb .mxep-wt.w1{--c:#0e8a8a}.mxtb .mxep-wt.w2{--c:#5b34d1}.mxtb .mxep-wt.w3{--c:#c2417a}.mxtb .mxep-wt.w4{--c:#2a8f3f}.mxtb .mxep-wt.w5{--c:#b8860b}.mxtb .mxep-wt.w6{--c:#2a6fc2}.mxtb .mxep-wt.w7{--c:#2a1670}
.mxtb .mxep-wh{display:flex;align-items:baseline;justify-content:space-between;gap:8px;background:var(--c);color:#fff;padding:9px 14px;min-height:44px;box-sizing:border-box}.mxtb .mxep-wh b{font-size:16px;color:#fff}.mxtb .mxep-wh small{font-size:12.5px;color:#fff;opacity:.92}
.mxtb .mxep-wt ul{list-style:none!important;margin:0!important;padding:4px 12px 8px!important;flex:1}
.mxtb .mxep-wt li{display:flex;flex-direction:column;margin:0!important;padding:4px 0!important;border-top:1px solid #efeaf7;list-style:none!important;line-height:1.25}.mxtb .mxep-wt li::before{content:none!important}
.mxtb .mxep-wt li.mh{border-top:0;padding:8px 0 2px!important;font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:var(--c)}.mxtb .mxep-wt li.mh:first-child{padding-top:4px!important}
.mxtb .mxep-wt li b{font-size:14.5px;color:#14112b;overflow-wrap:anywhere}.mxtb .mxep-wt li small{font-size:12px;color:#5a567a}
.mxtb .mxep-wf{padding:10px 14px 12px;flex:1;background:#f6f3ff}.mxtb .mxep-wf p{margin:0 0 8px;font-size:14px;line-height:1.4;color:#14112b}.mxtb .mxep-wf p.o{color:#7a4a00}.mxtb .mxep-wf p.g{color:#17603c;font-weight:700}.mxtb .mxep-wf p.s{color:#3a2594;font-weight:700}
@media (min-width:760px){.mxtb .mxep-wg{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (min-width:1150px){.mxtb .mxep-wg{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media (min-width:760px){.mxtb .mxep-kopf{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);align-items:center}.mxtb .mxep-kt{grid-column:1/3}.mxtb .mxep-kb{padding:0 12px 0 0}.mxtb .mxep-mg{grid-template-columns:repeat(2,minmax(0,1fr))}.mxtb .mxep-dg{grid-template-columns:repeat(2,minmax(0,1fr))}.mxtb .mxep-lu ul{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 24px;align-items:start}.mxtb .mxep-lu li:nth-child(2){border-top:0}.mxtb .mxep-ua{max-width:420px;margin-left:auto;margin-right:auto}}
@media (min-width:760px){.mxtb .mxep-mg.mxep-n1{grid-template-columns:minmax(0,1fr)}.mxtb .mxep-mg.mxep-n3>:last-child{grid-column:1/-1}}
@media (min-width:900px){.mxtb .mxep-mg.mxep-n3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxtb .mxep-mg.mxep-n3>:last-child{grid-column:auto}}
@media (min-width:1150px){.mxtb .mxep-mg{grid-template-columns:repeat(4,minmax(0,1fr))}.mxtb .mxep-mg.mxep-n2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxtb .mxep-mg.mxep-n3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxtb .mxep-mg.mxep-n1{grid-template-columns:minmax(0,1fr)}.mxtb .mxep-um{padding:0 8px!important;font-size:12px}}
@media (max-width:520px){.mxtb .mxes-tabs{gap:3px;padding:4px}.mxtb .mxes-tabs button{font-size:10px;letter-spacing:-.3px;padding:8px 1px!important}.mxtb .mxes-tabs button span{white-space:normal;overflow:visible;text-overflow:clip;text-align:center;hyphens:manual;line-height:1.15}.mxln .mxln-ek .mxes-tabs button{font-size:10px!important;letter-spacing:-.35px!important}}
@media (max-width:380px){.mxtb .mxep-dg li{grid-template-columns:minmax(0,1fr) 44px 38px 70px;gap:6px}.mxtb .mxep-kb{grid-template-columns:1fr}}
</style>
HTML;
}

// Skript: läuft im selben Rahmen wie das Skript der Nährwerte und von Essen & Supplemente (nutzt post, esc, add, emTab, emW)
function mxep_js_inner() {
	return <<<'HTML'

var epK=["frueh","mittag","abendbrot","snack"];
function epP(w){return w?w.querySelector(".mxep"):null}
function epRoll(el){var x=el?el.parentNode:null;while(x&&x!==document.body&&x.nodeType===1){var o=getComputedStyle(x).overflowY;if((o==="auto"||o==="scroll")&&x.scrollHeight>x.clientHeight+2)return x;x=x.parentNode}return null}
function epHalt(find,y){var k=0,f=function(){var el=find();if(el){var d=el.getBoundingClientRect().top-y;if(Math.abs(d)>2){var r=epRoll(el);if(r)r.scrollTop+=d;else window.scrollBy(0,d)}}if(++k<14)requestAnimationFrame(f)};f()}
document.addEventListener("click",function(e){var s=e.target&&e.target.closest?e.target.closest("summary"):null;if(!s||!s.closest(".mxes"))return;var y=s.getBoundingClientRect().top;requestAnimationFrame(function(){epHalt(function(){return s},y)})},true);
var epSc=0;function epSet(w,h){var p=epP(w);if(p){var o=[];p.querySelectorAll(".mxep-lu details[open]>summary>span").forEach(function(x){o.push(x.textContent)});p.innerHTML=h;p.setAttribute("data-l","1");p.querySelectorAll(".mxep-lu details>summary>span").forEach(function(x){if(o.indexOf(x.textContent)>=0)x.parentNode.parentNode.open=true});if(epSc){epSc=0;var hi=p.querySelector(".mxep-hint"),lu=p.querySelector(".mxep-lu ul");if(hi&&lu)lu.parentNode.insertBefore(hi.cloneNode(true),lu)}}}
function epPfSet(w,h){var c=w.querySelector(".mxep-pf");if(!c||!h)return;var o=[];c.querySelectorAll("details[open]").forEach(function(x){o.push(x.getAttribute("data-a"))});c.outerHTML=h;c=w.querySelector(".mxep-pf");o.forEach(function(a){var x=c?c.querySelector('details[data-a="'+a+'"]'):null;if(x)x.open=true})}
function epAlt(w){var p=epP(w);if(p)p.setAttribute("data-l","0")}
function epLad(w){var p=epP(w);if(!p||p.getAttribute("data-l")==="1")return;p.setAttribute("data-l","1");p.innerHTML='<p class="mxk-small">Dein Plan wird gerechnet …</p>';
post({action:"mxep",op:"zeigen"},function(d,er){if(d&&d.html){epSet(w,d.html)}else{p.setAttribute("data-l","0");p.innerHTML='<p class="mxk-small">'+esc(er||"Das hat nicht geklappt.")+"</p>"}})}
function epOp(w,f,bt,anc){var p=epP(w);if(!p||p.getAttribute("data-b"))return;p.setAttribute("data-b","1");if(bt)bt.disabled=true;f.action="mxep";var a0=anc?anc(p):null,y0=a0?a0.getBoundingClientRect().top:0;
post(f,function(d,er){p.removeAttribute("data-b");if(bt)bt.disabled=false;if(d&&d.html){epSet(w,d.html);epPfSet(w,d.pf);if(a0)epHalt(function(){return anc(p)},y0)}else{var m=p.querySelector(".mxep-msg");if(m)m.textContent=er||"Das hat nicht geklappt."}})}
function epUeb(w,k,bt){var n=0;w.querySelectorAll(".mxep-l li").forEach(function(li){var mk=li.getAttribute("data-k");if(k!==null&&mk!==k)return;var z=w.querySelector('.mxes-c[data-zk="'+epK[mk]+'"]'),bx=z?z.querySelector(".mxlm"):null;
if(!bx&&z&&mk==="3"){var sb=z.querySelector(".mxes-sn");if(sb){sb.click();bx=z.querySelector(".mxlm")}}if(!bx)return;
var r=add(bx,{n:li.getAttribute("data-n"),id:li.getAttribute("data-id"),m:li.getAttribute("data-m"),e:li.getAttribute("data-e")});n++;var ni=r&&r.querySelector("input[type=number]");if(ni)ni.dispatchEvent(new Event("change",{bubbles:true}))});
var m=w.querySelector(".mxep-msg");if(m)m.textContent=n?"✓ "+n+(n===1?" Eintrag":" Einträge")+" übernommen. Du findest sie im Reiter Mahlzeiten und kannst sie dort ändern.":"Das hat nicht geklappt.";
if(n&&bt){bt.disabled=true;bt.textContent="✓ Übernommen";if(k===null)w.querySelectorAll(".mxep-um").forEach(function(b){b.disabled=true})}}
function epPf(w){var c=w.querySelector(".mxep-pf");if(!c)return;var al=[],mz=[],l={ja:[],nein:[],selten:[],ok:[]},g={mehr:[],wenig:[]},bgb=c.querySelector(".mxep-bg:not(.mxep-eb):not(.mxep-ef) button"),egb=c.querySelector(".mxep-eb button"),efb=c.querySelector(".mxep-ef button"),st=c.querySelector(".mxep-ps");c.querySelectorAll(".mxep-mz button.on").forEach(function(b){mz.push(b.getAttribute("data-k"))});c.querySelectorAll(".mxep-gr").forEach(function(r){r.querySelectorAll("button.on").forEach(function(b){g[r.getAttribute("data-w")].push(b.getAttribute("data-k"))})});c.querySelectorAll(".mxep-al button.on").forEach(function(b){al.push(b.getAttribute("data-k"))});
c.querySelectorAll(".mxep-fl").forEach(function(f){f.querySelectorAll(".mxep-chip").forEach(function(x){l[f.getAttribute("data-w")].push(x.getAttribute("data-id"))})});var hb=w.querySelector(".mxes-bm");st.className="mxep-ps";st.textContent="";if(hb)hb.textContent="Speichert …";
post({action:"mxep",op:"pref",al:al.join(","),ja:l.ja.join(","),nein:l.nein.join(","),selten:l.selten.join(","),mehr:g.mehr.join(","),wenig:g.wenig.join(","),mz:mz.join(","),berg:bgb&&bgb.classList.contains("on")?"1":"",eine:egb&&egb.classList.contains("on")?"1":"",einf:efb&&efb.classList.contains("on")?"1":""},function(d,er){st.className="mxep-ps"+(d?"":" f");st.textContent=d?"":"⚠ "+(er||"Nicht gespeichert");if(hb)hb.textContent=d?"✓ Gespeichert":"⚠ "+(er||"Nicht gespeichert");if(d){epAlt(w);if(typeof emKurz==="function")emKurz(w,d.kurz);if(d.weg)c.querySelectorAll(".mxep-gr button").forEach(function(b){var x=d.weg.indexOf(b.getAttribute("data-k"))>=0;b.hidden=x;if(x){b.classList.remove("on");b.setAttribute("aria-pressed","false")}})}})}
function epNeu(inp,teil){var fl=inp.closest(".mxep-fl"),w=inp.closest(".mxes"),c=inp.closest(".mxep-pf"),n=inp.value.replace(/\s+/g," ").trim().toLowerCase(),st=c.querySelector(".mxep-ps"),id="",nm="";if(!n)return;
c.querySelectorAll("#mxep-dl option").forEach(function(o){if(!id&&o.value.toLowerCase()===n){id=o.getAttribute("data-id");nm=o.value}});
if(!id&&teil){c.querySelectorAll("#mxep-dl option").forEach(function(o){if(!id&&o.value.toLowerCase().indexOf(n)===0){id=o.getAttribute("data-id");nm=o.value}})}
if(!id){st.className="mxep-ps f";st.textContent="„"+inp.value.trim()+"“ steht nicht in der Liste.";return}inp.value="";
c.querySelectorAll('.mxep-chip[data-id="'+id+'"]').forEach(function(x){x.parentNode.removeChild(x)});
inp.parentNode.insertAdjacentHTML("beforebegin",'<span class="mxep-chip" data-id="'+esc(id)+'">'+esc(nm)+'<button type="button" aria-label="'+esc(nm)+' entfernen">×</button></span>');epPf(w)}
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var w=t.closest(".mxes");if(!w)return;var b;
if((b=t.closest(".mxep-kib"))){e.preventDefault();var kc=b.closest(".mxep-ki"),kt=kc.querySelector(".mxep-kit"),kv=kc.querySelector(".mxep-kiv");if(!kt.value.trim())return;b.disabled=true;b.textContent="Wird einsortiert …";kv.innerHTML="";
post({action:"mxep",op:"ki",text:kt.value},function(d,er){b.disabled=false;b.textContent="Einsortieren";kv.innerHTML=d&&d.kiv?d.kiv:'<p class="mxep-kf">'+esc(er||"Das hat nicht geklappt.")+"</p>"});return}
if(t.closest(".mxep-kx")){e.preventDefault();t.closest(".mxep-kiv").innerHTML="";return}
if((b=t.closest(".mxep-kok"))){e.preventDefault();b.disabled=true;post({action:"mxep",op:"ki_ok",v:b.getAttribute("data-v")},function(d,er){if(!d||!d.ok){b.disabled=false;var kf=b.closest(".mxep-kiv");kf.insertAdjacentHTML("beforeend",'<p class="mxep-kf">'+esc(er||"Das hat nicht geklappt.")+"</p>");return}
epPfSet(w,d.pf);epAlt(w);var st=w.querySelector(".mxes-bm");if(st)st.textContent="✓ Übernommen";if(d.form){var fo=w.querySelector(".mxes-bo");if(fo){fo.value=d.form;emBd(w)}}});return}
if((b=t.closest(".mxep-tg button"))){e.preventDefault();if(b.classList.contains("on"))return;epOp(w,{op:b.getAttribute("data-v")==="woche"?"woche":"zeigen"},b);return}
if((b=t.closest(".mxep-wok"))){e.preventDefault();epOp(w,{op:"wok",id:b.getAttribute("data-id")},b);return}
if((b=t.closest(".mxep-wja"))){e.preventDefault();epOp(w,{op:"wja",id:b.getAttribute("data-id")},b);return}
if((b=t.closest(".mxep-wtx"))){e.preventDefault();var tl=b.closest("li"),td=tl.getAttribute("data-d"),ti=tl.getAttribute("data-i");epOp(w,{op:"wtausch",d:td,i:ti},b,function(p){return p.querySelector('.mxep-wt li[data-d="'+td+'"][data-i="'+ti+'"]')});return}
if((b=t.closest(".mxep-wre"))){e.preventDefault();epSc=1;var wn=b.closest("details").querySelector("summary>span").textContent;epOp(w,{op:"wrein",id:b.getAttribute("data-id"),k:b.getAttribute("data-k")||""},b,function(p){var r=null;p.querySelectorAll(".mxep-lu details>summary>span").forEach(function(x){if(x.textContent===wn)r=x});return r||p.querySelector(".mxep-lu")});return}
if((b=t.closest(".mxep-wx"))){e.preventDefault();epOp(w,{op:"wnein",id:b.closest("li").getAttribute("data-id")},b);return}
if((b=t.closest(".mxep-wrk"))){e.preventDefault();epOp(w,{op:"wzurueck"},b);return}
if((b=t.closest(".mxep-wneu"))){e.preventDefault();epOp(w,{op:"wneu"},b);return}
if((b=t.closest(".mxep-neu"))){e.preventDefault();epOp(w,{op:"neu"},b);return}
if((b=t.closest(".mxep-t"))){e.preventDefault();epOp(w,{op:"tausch",i:b.closest("li").getAttribute("data-i")},b);return}
if((b=t.closest(".mxep-x"))){e.preventDefault();epOp(w,{op:"nein",i:b.closest("li").getAttribute("data-i")},b);return}
if((b=t.closest(".mxep-rk"))){e.preventDefault();epOp(w,{op:"zurueck"},b);return}
if((b=t.closest(".mxep-um"))){e.preventDefault();epUeb(w,b.getAttribute("data-k"),b);return}
if((b=t.closest(".mxep-ua"))){e.preventDefault();epUeb(w,null,b);return}
if(t.closest(".mxep-pfb")){e.preventDefault();emTab(w,"ich");var c=w.querySelector('.mxes-ak[data-a="nicht"]');if(c){c.open=true;try{c.scrollIntoView({block:"start",behavior:"smooth"})}catch(x){}}return}
if((b=t.closest(".mxep-al button"))){e.preventDefault();var on=!b.classList.contains("on");b.classList.toggle("on",on);b.setAttribute("aria-pressed",on?"true":"false");epPf(w);return}
if((b=t.closest(".mxep-ef button"))){e.preventDefault();var fo2=!b.classList.contains("on");b.classList.toggle("on",fo2);b.setAttribute("aria-pressed",fo2?"true":"false");epPf(w);return}
if((b=t.closest(".mxep-eb button"))){e.preventDefault();var eo=!b.classList.contains("on");b.classList.toggle("on",eo);b.setAttribute("aria-pressed",eo?"true":"false");epPf(w);return}
if((b=t.closest(".mxep-bg button"))){e.preventDefault();var bo=!b.classList.contains("on");b.classList.toggle("on",bo);b.setAttribute("aria-pressed",bo?"true":"false");if(bo){var sn=b.closest(".mxep-pf").querySelector('.mxep-mz button[data-k="s"]');if(sn&&b.closest(".mxep-pf").querySelectorAll(".mxep-mz button.on").length>1){sn.classList.remove("on");sn.setAttribute("aria-pressed","false")}}epPf(w);return}
if((b=t.closest(".mxep-mz button"))){e.preventDefault();var mo=!b.classList.contains("on");if(!mo&&b.parentNode.querySelectorAll("button.on").length<2)return;b.classList.toggle("on",mo);b.setAttribute("aria-pressed",mo?"true":"false");epPf(w);return}
if((b=t.closest(".mxep-gr button"))){e.preventDefault();var an=!b.classList.contains("on"),k2=b.getAttribute("data-k");if(an){b.closest(".mxep-pf").querySelectorAll('.mxep-gr button[data-k="'+k2+'"]').forEach(function(o){o.classList.remove("on");o.setAttribute("aria-pressed","false")})}b.classList.toggle("on",an);b.setAttribute("aria-pressed",an?"true":"false");epPf(w);return}
if((b=t.closest(".mxep-chip button"))){e.preventDefault();var ch=b.parentNode;ch.parentNode.removeChild(ch);epPf(w);return}
if((b=t.closest(".mxep-plus"))){e.preventDefault();epNeu(b.parentNode.querySelector("input"),1);return}});
document.addEventListener("change",function(e){var t=e.target;if(t.closest&&t.closest(".mxep-in")&&t.tagName==="INPUT")epNeu(t)});
document.addEventListener("keydown",function(e){var t=e.target;if(e.key==="Enter"&&t.closest&&t.closest(".mxep-in")&&t.tagName==="INPUT"){e.preventDefault();epNeu(t,1)}});
HTML;
}
