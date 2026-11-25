<?php
/**
 * Matrixxer Core: Finden & Verstehen (Archiv & Auswertung), Präfix mxfv_.
 * Kachel „Finden & Verstehen“ auf der Startseite (neben Konto & Settings) und im „Mehr“-Fenster der App. Sie öffnet eine Karte
 * mit Reitern. Der erste Reiter ist die Suche über alles, was die Person selbst aufgeschrieben hat; weitere Reiter (z. B. „Auswertung“)
 * kommen später über den Filter mxfv_reiter dazu. Solange es nur einen Reiter gibt, steht keine Reiterleiste da.
 *
 * Die Suche ist privat: sie liest nur die Daten der angemeldeten Person (Logbuch, Trigger, Träume, Alma, Durchlauf, Aspekte,
 * Glaubenssätze, Widerstände, Reality Switch, Schnelleinträge, Meine Entwicklung, 52 Wochen, eigene Talk-Beiträge).
 * Was sie kann:
 *   - ein Feld für alles, Treffer nach Bereichen sortiert, jeder Bereich in seiner Farbe, Treffer klappen auf der Karte auf
 *   - Tippfehler, Wortformen (Angst/Ängste), Wortteile (Verlustangst), verwandte Wörter (Kopfschmerz = Migräne = Kopfweh)
 *   - Zeitangaben in der Suche: „heute“, „letzte Woche“, „im Oktober“, „vor 3 Tagen“, „15.11.“, „2025“, „letzte 30 Tage“
 *   - Anführungszeichen für genaue Wortgruppen, „Meintest du …“ bei keinem Treffer, zuletzt gesucht
 * Die Such-Logik (mxfv_norm … mxfv_suche) kommt ohne WordPress aus und wird in tests/finden-test.php geprüft.
 */
defined( 'ABSPATH' ) || exit;

define( 'MXFV_FARBE', '#9c6b4a' ); // Farbe der Karte (kommt sonst nirgends vor)

// ===========================================================================
// 1) Such-Logik (ohne WordPress)
// ===========================================================================
function mxfv_h( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function mxfv_norm( $s ) {
	$s = mb_strtolower( (string) $s, 'UTF-8' );
	return strtr( $s, array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'í' => 'i', 'ì' => 'i', 'ó' => 'o', 'ò' => 'o', 'ú' => 'u', 'ù' => 'u', 'ñ' => 'n', 'ç' => 'c', '’' => "'" ) );
}
// Schlüssel eines Wortes: kleingeschrieben, Umlaute vereinfacht (Ängste und Angste und Aengste werden gleich)
function mxfv_key( $w ) { return str_replace( array( 'ae', 'oe', 'ue' ), array( 'a', 'o', 'u' ), mxfv_norm( $w ) ); }
function mxfv_stamm( $k ) {
	$n = strlen( $k );
	foreach ( array( 'ungen', 'heiten', 'keiten', 'ung', 'heit', 'keit', 'lich', 'isch', 'ern', 'ens', 'est', 'em', 'en', 'er', 'es', 'e', 'n' ) as $suf ) {
		$l = strlen( $suf );
		if ( $n - $l >= 4 && substr( $k, -$l ) === $suf ) { return substr( $k, 0, $n - $l ); }
	}
	return $k;
}
function mxfv_woerter( $norm ) {
	$o = preg_split( '/[^a-z0-9]+/', (string) $norm, -1, PREG_SPLIT_NO_EMPTY );
	return is_array( $o ) ? $o : array();
}
function mxfv_stopwoerter() {
	static $s = null;
	if ( null === $s ) {
		$s = array_flip( array( 'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'einer', 'und', 'oder', 'aber', 'ich', 'mich', 'mir', 'mein', 'meine', 'meinen', 'meiner', 'meinem', 'du', 'wir', 'sie', 'er', 'es', 'wann', 'wo', 'was', 'wie', 'wer', 'warum', 'wieso', 'hatte', 'hab', 'habe', 'haben', 'hat', 'war', 'waren', 'ist', 'sind', 'bin', 'mit', 'von', 'vom', 'in', 'im', 'am', 'an', 'auf', 'zu', 'zum', 'zur', 'bei', 'nach', 'vor', 'ueber', 'fuer', 'um', 'aus', 'als', 'auch', 'noch', 'mal', 'dann', 'denn', 'doch', 'so', 'nicht', 'kein', 'keine', 'zuletzt', 'letzte', 'letzten', 'letztes', 'letzter', 'finde', 'finden', 'suche', 'zeige', 'zeig', 'alles', 'alle', 'etwas', 'eintrag', 'eintraege', 'geschrieben', 'aufgeschrieben', 'notiert' ) );
	}
	return $s;
}
// Verwandte Wörter (jede Gruppe gilt als „ungefähr dasselbe“)
function mxfv_synonyme() {
	static $g = null;
	if ( null === $g ) {
		$roh = array(
			'angst aengste furcht panik sorge sorgen beklemmung bange unruhe nervoes nervositaet',
			'wut zorn aerger aggression wuetend genervt gereizt frust frustriert',
			'trauer traurig traurigkeit kummer weinen traenen',
			'muede muedigkeit erschoepft erschoepfung kraftlos antriebslos schlapp energielos',
			'kopfschmerz kopfschmerzen kopfweh migraene',
			'streit konflikt auseinandersetzung zoff krach',
			'schlaf schlafen einschlafen durchschlafen schlaflos schlaflosigkeit',
			'traum traeume klartraum klartraeume luzid',
			'astralreise astralreisen astral ake ausserkoerperlich oobe projektion',
			'mutter mama mami',
			'vater papa papi',
			'partner ehemann ehefrau freund freundin beziehung',
			'chef chefin boss vorgesetzter vorgesetzte',
			'arbeit job beruf arbeitsplatz buero kollegen',
			'geld finanzen finanziell einkommen gehalt schulden',
			'freude glueck gluecklich froh begeistert',
			'dankbar dankbarkeit danke lichtblick',
			'einsam einsamkeit allein alleinsein',
			'scham schuld schuldgefuehl peinlich',
			'verlust verlustangst verlassen trennung abschied',
			'meditation meditieren achtsamkeit',
			'atem atmen atmung atemuebung',
			'periode zyklus menstruation regel eisprung',
			'bauchschmerz bauchschmerzen bauchweh magen verdauung blaehbauch',
			'ruecken rueckenschmerz rueckenschmerzen verspannung nacken',
			'realitaetssprung realitaetswechsel switch glitch mandela',
			'trigger ausloeser getriggert',
			'glaubenssatz glaubenssaetze ueberzeugung',
			'kontrolle kontrollverlust ohnmacht hilflos hilflosigkeit',
			'depression depressiv niedergeschlagen gedrueckt schwermut',
			'stress ueberfordert ueberforderung druck hektik',
			'hass abneigung ekel groll',
			'essen mahlzeit ernaehrung fruehstueck',
			'hitze schwitzen hitzewallung hitzewallungen',
			'liebe verliebt zuneigung naehe',
		);
		$g = array();
		foreach ( $roh as $z ) { $g[] = array_map( 'mxfv_key', explode( ' ', $z ) ); }
	}
	return $g;
}
function mxfv_monate() { return array( 'januar' => 1, 'februar' => 2, 'maerz' => 3, 'april' => 4, 'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'dezember' => 12 ); }
function mxfv_monatsname( $m ) { $n = array( 1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April', 5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember' ); return $n[ (int) $m ] ?? ''; }
function mxfv_tag_plus( $ymd, $n ) { return gmdate( 'Y-m-d', strtotime( $ymd . ' 12:00:00 UTC' ) + (int) $n * 86400 ); }
function mxfv_dkurz( $ymd ) { return (int) substr( $ymd, 8, 2 ) . '.' . (int) substr( $ymd, 5, 2 ) . '.'; }
function mxfv_dlang( $ymd ) { return mxfv_dkurz( $ymd ) . substr( $ymd, 0, 4 ); }

/**
 * Zeitangabe in der Suche erkennen. Gibt array( von, bis, Beschriftung, Rest ) zurück ('' wenn keine Zeit gefunden); Rest = Suche ohne die Zeitangabe.
 * $q muss schon normalisiert sein (mxfv_norm), $heute ist 'Y-m-d' (Gerätezeit).
 */
function mxfv_zeit( $q, $heute ) {
	$q = ' ' . $q . ' '; $ts = strtotime( $heute . ' 12:00:00 UTC' ); $jahr = (int) substr( $heute, 0, 4 ); $mon = (int) substr( $heute, 5, 2 );
	$ok = function ( $von, $bis, $lab, $re ) { return array( $von, $bis, $lab, trim( preg_replace( '/\s+/', ' ', $re ) ) ); };
	$wt = (int) gmdate( 'N', $ts ); // 1 = Montag
	$mo = mxfv_tag_plus( $heute, 1 - $wt );
	// letzte N Tage / Wochen / Monate
	if ( preg_match( '/\s(?:letzte[nrms]?|vergangene[nrms]?|vorige[nrms]?)\s+(\d{1,3})\s+(tage?n?|wochen?|monate?n?)\s/', $q, $m ) ) {
		$n = max( 1, (int) $m[1] ); $e = $m[2][0];
		$tage = 't' === $e ? $n : ( 'w' === $e ? 7 * $n : 30 * $n );
		return $ok( mxfv_tag_plus( $heute, -$tage ), $heute, 'letzte ' . $n . ( 't' === $e ? ( 1 === $n ? ' Tag' : ' Tage' ) : ( 'w' === $e ? ( 1 === $n ? ' Woche' : ' Wochen' ) : ( 1 === $n ? ' Monat' : ' Monate' ) ) ), str_replace( $m[0], ' ', $q ) );
	}
	// vor N Tagen / Wochen / Monaten
	if ( preg_match( '/\svor\s+(\d{1,3})\s+(tagen|tag|wochen|woche|monaten|monat)\s/', $q, $m ) ) {
		$n = max( 1, (int) $m[1] ); $e = $m[2][0]; $re = str_replace( $m[0], ' ', $q );
		if ( 't' === $e ) { $d = mxfv_tag_plus( $heute, -$n ); return $ok( $d, $d, 'vor ' . $n . ( 1 === $n ? ' Tag' : ' Tagen' ) . ' (' . mxfv_dkurz( $d ) . ')', $re ); }
		$c = 'w' === $e ? 7 * $n : 30 * $n; $r = 'w' === $e ? 3 : 15;
		return $ok( mxfv_tag_plus( $heute, -$c - $r ), mxfv_tag_plus( $heute, -$c + $r ), 'vor etwa ' . $n . ( 'w' === $e ? ( 1 === $n ? ' Woche' : ' Wochen' ) : ( 1 === $n ? ' Monat' : ' Monaten' ) ), $re );
	}
	if ( preg_match( '/\s(vorgestern)\s/', $q, $m ) ) { $d = mxfv_tag_plus( $heute, -2 ); return $ok( $d, $d, 'vorgestern (' . mxfv_dkurz( $d ) . ')', str_replace( $m[0], ' ', $q ) ); }
	if ( preg_match( '/\s(gestern)\s/', $q, $m ) ) { $d = mxfv_tag_plus( $heute, -1 ); return $ok( $d, $d, 'gestern (' . mxfv_dkurz( $d ) . ')', str_replace( $m[0], ' ', $q ) ); }
	if ( preg_match( '/\s(heute)\s/', $q, $m ) ) { return $ok( $heute, $heute, 'heute', str_replace( $m[0], ' ', $q ) ); }
	// diese / letzte Woche, Monat, Jahr
	if ( preg_match( '/\s(diese[rnms]?|letzte[rnms]?|vergangene[rnms]?|vorige[rnms]?)\s+(woche|monat|jahr)\s/', $q, $m ) ) {
		$jetzt = 0 === strpos( $m[1], 'diese' ); $re = str_replace( $m[0], ' ', $q );
		if ( 'woche' === $m[2] ) { $von = $jetzt ? $mo : mxfv_tag_plus( $mo, -7 ); $bis = mxfv_tag_plus( $von, 6 ); return $ok( $von, $bis, ( $jetzt ? 'diese Woche' : 'letzte Woche' ) . ' (' . mxfv_dkurz( $von ) . ' bis ' . mxfv_dkurz( $bis ) . ')', $re ); }
		if ( 'monat' === $m[2] ) { $y = $jahr; $mm = $mon; if ( ! $jetzt ) { $mm--; if ( $mm < 1 ) { $mm = 12; $y--; } } return $ok( sprintf( '%04d-%02d-01', $y, $mm ), gmdate( 'Y-m-t', gmmktime( 0, 0, 0, $mm, 1, $y ) ), ( $jetzt ? 'dieser Monat' : 'letzter Monat' ) . ' (' . mxfv_monatsname( $mm ) . ')', $re ); }
		$y = $jetzt ? $jahr : $jahr - 1; return $ok( $y . '-01-01', $y . '-12-31', ( $jetzt ? 'dieses Jahr' : 'letztes Jahr' ) . ' (' . $y . ')', $re );
	}
	// am / letzten Wochentag
	if ( preg_match( '/\s(am|letzten|letzte|vergangenen)\s+(montag|dienstag|mittwoch|donnerstag|freitag|samstag|sonntag)\s/', $q, $m ) ) {
		$z = array( 'montag' => 1, 'dienstag' => 2, 'mittwoch' => 3, 'donnerstag' => 4, 'freitag' => 5, 'samstag' => 6, 'sonntag' => 7 ); $diff = $wt - $z[ $m[2] ];
		if ( $diff < 0 || ( 0 === $diff && 'am' !== $m[1] ) ) { $diff += 7; }
		$d = mxfv_tag_plus( $heute, -$diff ); return $ok( $d, $d, ucfirst( $m[2] ) . ' (' . mxfv_dkurz( $d ) . ')', str_replace( $m[0], ' ', $q ) );
	}
	// ISO-Datum und 15.11. / 15.11.2026
	if ( preg_match( '/\s(\d{4})-(\d{2})-(\d{2})\s/', $q, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) { $d = $m[1] . '-' . $m[2] . '-' . $m[3]; return $ok( $d, $d, mxfv_dlang( $d ), str_replace( $m[0], ' ', $q ) ); }
	if ( preg_match( '/\s(\d{1,2})\.\s?(\d{1,2})\.(\d{2,4})?(?=\s|$)/', $q, $m ) && checkdate( (int) $m[2], (int) $m[1], 2000 ) ) {
		$y = isset( $m[3] ) && '' !== $m[3] ? (int) $m[3] : 0; if ( $y && $y < 100 ) { $y += 2000; }
		if ( ! $y ) { $y = $jahr; if ( sprintf( '%04d-%02d-%02d', $y, $m[2], $m[1] ) > $heute ) { $y--; } }
		if ( checkdate( (int) $m[2], (int) $m[1], $y ) ) { $d = sprintf( '%04d-%02d-%02d', $y, $m[2], $m[1] ); return $ok( $d, $d, mxfv_dlang( $d ), str_replace( $m[0], ' ', $q ) ); }
	}
	// Monat (mit Jahr)
	$mn = mxfv_monate();
	if ( preg_match( '/\s(?:im\s+|in\s+)?(januar|februar|maerz|april|mai|juni|juli|august|september|oktober|november|dezember)(?:\s+((?:19|20)\d{2}))?\s/', $q, $m ) ) {
		$mm = $mn[ $m[1] ]; $y = ! empty( $m[2] ) ? (int) $m[2] : ( $mm <= $mon ? $jahr : $jahr - 1 );
		return $ok( sprintf( '%04d-%02d-01', $y, $mm ), gmdate( 'Y-m-t', gmmktime( 0, 0, 0, $mm, 1, $y ) ), mxfv_monatsname( $mm ) . ' ' . $y, str_replace( $m[0], ' ', $q ) );
	}
	// nur ein Jahr
	if ( preg_match( '/\s((?:19|20)\d{2})\s/', $q, $m ) ) { return $ok( $m[1] . '-01-01', $m[1] . '-12-31', 'Jahr ' . $m[1], str_replace( $m[0], ' ', $q ) ); }
	return array( '', '', '', trim( preg_replace( '/\s+/', ' ', $q ) ) );
}

/** Suchwörter und genaue Wortgruppen aus der (normalisierten) Suche ohne Zeitangabe. */
function mxfv_terme( $rest ) {
	$phr = array();
	if ( preg_match_all( '/"([^"]{2,80})"|„([^“]{2,80})“/u', $rest, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) { $p = trim( ( $x[1] ?? '' ) . ( $x[2] ?? '' ) ); if ( '' !== $p ) { $phr[] = $p; } }
		$rest = preg_replace( '/"[^"]*"|„[^“]*“/u', ' ', $rest );
	}
	$alle = array(); $gut = array(); $stop = mxfv_stopwoerter();
	foreach ( mxfv_woerter( $rest ) as $w ) {
		if ( strlen( $w ) < 2 && ! ctype_digit( $w ) ) { continue; }
		$k = mxfv_key( $w ); $alle[ $k ] = 1;
		if ( ! isset( $stop[ $w ] ) && ! isset( $stop[ $k ] ) ) { $gut[ $k ] = 1; }
	}
	$t = $gut ? array_keys( $gut ) : ( $phr ? array() : array_keys( $alle ) );
	return array( array_slice( $t, 0, 6 ), array_slice( $phr, 0, 3 ) );
}

/** Welche Wörter aus dem Wortschatz passen zu einem Suchwort? Gibt array( Wort => Gewicht ) und ob Tippfehler-Suche nötig war. */
function mxfv_passend( $q, $vok, $fuzzy = true ) {
	$sq = mxfv_stamm( $q ); $len = strlen( $q ); $out = array();
	foreach ( $vok as $w => $v ) {
		$wt = 0;
		if ( $w === $q ) { $wt = 3; }
		elseif ( $len >= 3 && $v['s'] === $sq ) { $wt = 2.6; }
		elseif ( strlen( $sq ) >= 4 && 0 === strpos( $w, $sq ) ) { $wt = 2.2; }
		elseif ( $len >= 5 && false !== strpos( $w, $q ) ) { $wt = 1.8; }
		elseif ( strlen( $w ) >= 5 && $len >= 8 && false !== strpos( $q, $w ) ) { $wt = 1.4; }
		if ( $wt ) { $out[ $w ] = $wt; }
	}
	$fz = false;
	if ( ! $out && $fuzzy && $len >= 5 ) {
		$maxd = $len >= 8 ? 2 : 1;
		foreach ( $vok as $w => $v ) {
			if ( abs( strlen( $w ) - $len ) > $maxd && abs( strlen( $v['s'] ) - strlen( $sq ) ) > $maxd ) { continue; }
			$d = min( levenshtein( $q, (string) $w ), levenshtein( $sq, (string) $v['s'] ) ); if ( $d <= $maxd ) { $out[ $w ] = 1.3 - 0.15 * $d; $fz = true; }
		}
	}
	return array( $out, $fz );
}
function mxfv_erweitere( $q, $vok ) {
	list( $out, $fz ) = mxfv_passend( $q, $vok, true );
	$syn = false; $basis = array( $q ); if ( $fz ) { $basis = array_merge( $basis, array_keys( $out ) ); } // bei einem Tippfehler zählen die gefundenen richtigen Wörter
	foreach ( mxfv_synonyme() as $g ) {
		$drin = false;
		foreach ( $basis as $bq ) {
			$sq = mxfv_stamm( $bq );
			foreach ( $g as $m ) { if ( $m === $bq || mxfv_stamm( $m ) === $sq || ( strlen( $sq ) >= 4 && 0 === strpos( $m, $sq ) ) ) { $drin = true; break 2; } }
		}
		if ( ! $drin ) { continue; }
		foreach ( $g as $m ) {
			list( $p ) = mxfv_passend( $m, $vok, false );
			foreach ( $p as $w => $wt ) { $x = min( 1.6, $wt * 0.55 ); if ( ! isset( $out[ $w ] ) ) { $out[ $w ] = $x; $syn = true; } }
		}
	}
	return array( $out, $fz, $syn );
}

/**
 * Die Suche. $items: array( array( b (Bereich), t (Art), ts, d (Y-m-d), x (Text), u ) ), $opt: heute, von, bis (Zeitfilter aus der Auswahl), b (Bereich).
 * Rückgabe: treffer (nach Treffer-Güte sortiert, mit Bereich und Güte), zeit (Beschriftung), terme, hits (Wörter zum Markieren), fuzzy, syn, alle (Zahl je Bereich), idee (Vorschlag bei null Treffern)
 */
function mxfv_suche( $items, $q, $opt = array() ) {
	$heute = $opt['heute'] ?? gmdate( 'Y-m-d' );
	$qn = mxfv_norm( trim( (string) $q ) );
	list( $von, $bis, $zl, $rest ) = mxfv_zeit( $qn, $heute );
	$zeit = $zl;
	if ( '' === $von && ! empty( $opt['von'] ) ) { $von = $opt['von']; $bis = $opt['bis'] ?? $heute; }
	list( $terme, $phr ) = mxfv_terme( $rest );
	$res = array( 'treffer' => array(), 'zeit' => $zeit, 'terme' => $terme, 'hits' => array(), 'fuzzy' => false, 'syn' => false, 'alle' => array(), 'idee' => '', 'phrasen' => $phr, 'von' => $von, 'bis' => $bis );
	if ( ! $terme && ! $phr && '' === $von ) { return $res; }
	// Wortschatz und Wortmengen der Einträge (nur Einträge im Zeitraum)
	$vok = array(); $sets = array(); $tsets = array(); $kand = array();
	foreach ( $items as $i => $it ) {
		if ( '' !== $von && ( '' === $it['d'] || $it['d'] < $von || $it['d'] > $bis ) ) { continue; }
		$kand[] = $i; $set = array();
		foreach ( mxfv_woerter( mxfv_norm( $it['t'] . ' ' . ( $it['bn'] ?? '' ) . ' ' . $it['x'] ) ) as $w ) {
			$k = mxfv_key( $w ); $set[ $k ] = 1;
			if ( ! isset( $vok[ $k ] ) ) { $vok[ $k ] = array( 's' => mxfv_stamm( $k ), 'df' => 0 ); }
			$vok[ $k ]['df']++;
		}
		$sets[ $i ] = $set; $tsets[ $i ] = array(); foreach ( mxfv_woerter( mxfv_norm( $it['t'] ) ) as $w ) { $tsets[ $i ][ mxfv_key( $w ) ] = 1; }
	}
	$ex = array(); $hits = array();
	foreach ( $terme as $t ) {
		list( $e, $fz, $sy ) = mxfv_erweitere( $t, $vok );
		$ex[ $t ] = $e; $res['fuzzy'] = $res['fuzzy'] || $fz; $res['syn'] = $res['syn'] || $sy;
		foreach ( $e as $w => $wt ) { $hits[ $w ] = 1; }
	}
	foreach ( $phr as $p ) { foreach ( mxfv_woerter( $p ) as $w ) { $hits[ mxfv_key( $w ) ] = 1; } }
	$res['hits'] = $hits;
	$nt = count( $terme ); $tr = array(); $nahe = $heute;
	foreach ( $kand as $i ) {
		$it = $items[ $i ]; $set = $sets[ $i ]; $sum = 0; $gef = 0;
		foreach ( $terme as $t ) { $best = 0; $imtitel = false; foreach ( $ex[ $t ] as $w => $wt ) { if ( $wt > $best && isset( $set[ $w ] ) ) { $best = $wt; } if ( $wt >= 0.8 && isset( $tsets[ $i ][ $w ] ) ) { $imtitel = true; } } if ( $best > 0 ) { $gef++; $sum += $best + ( $imtitel ? 6 : 0 ); } } // Wort steckt in der Art des Eintrags (zum Beispiel „Hypnagog: etwas gesehen“): deutlich weiter oben
		if ( $phr ) {
			$nx = mxfv_norm( $it['x'] ); $ok = true;
			foreach ( $phr as $p ) { if ( false === strpos( $nx, $p ) ) { $ok = false; break; } }
			if ( ! $ok ) { continue; } $sum += 4 * count( $phr );
		}
		if ( $nt ) {
			if ( 0 === $gef ) { continue; }
			if ( $gef < $nt && ( $nt < 2 || $gef < (int) ceil( $nt / 2 ) ) ) { continue; }
		}
		$alter = $it['ts'] ? max( 0, ( strtotime( $nahe . ' 12:00:00 UTC' ) - $it['ts'] ) / 86400 ) : 1500;
		$score = $sum + ( $gef === $nt ? 5 : 0 ) + max( 0, 0.4 * ( 1 - min( $alter, 1000 ) / 1000 ) );
		$tr[] = array( 'i' => $i, 'g' => $score, 'voll' => ( ! $nt || $gef === $nt ) ? 1 : 0 );
	}
	usort( $tr, function ( $a, $b ) { return $a['voll'] !== $b['voll'] ? $b['voll'] - $a['voll'] : $b['g'] <=> $a['g']; } );
	if ( ! $terme && ! $phr ) { usort( $tr, function ( $a, $b ) use ( $items ) { return $items[ $b['i'] ]['ts'] <=> $items[ $a['i'] ]['ts']; } ); }
	foreach ( $tr as $x ) { $b = $items[ $x['i'] ]['b']; $res['alle'][ $b ] = ( $res['alle'][ $b ] ?? 0 ) + 1; }
	$bf = $opt['b'] ?? '';
	foreach ( $tr as $x ) { if ( '' !== $bf && $items[ $x['i'] ]['b'] !== $bf ) { continue; } $res['treffer'][] = array( 'item' => $items[ $x['i'] ], 'g' => $x['g'], 'voll' => $x['voll'] ); }
	if ( ! $tr && $terme ) { // Meintest du …
		$bestw = ''; $bestd = 99; $bestdf = 0;
		foreach ( $terme as $t ) {
			if ( strlen( $t ) < 4 ) { continue; }
			foreach ( $vok as $w => $v ) {
				if ( abs( strlen( $w ) - strlen( $t ) ) > 2 || strlen( $w ) < 4 ) { continue; }
				$d = levenshtein( $t, (string) $w ); if ( $d <= 2 && ( $d < $bestd || ( $d === $bestd && $v['df'] > $bestdf ) ) ) { $bestd = $d; $bestw = $w; $bestdf = $v['df']; }
			}
		}
		$res['idee'] = $bestw;
	}
	return $res;
}

/** Text mit <mark> an den Treffer-Wörtern (HTML, sicher maskiert). $hits: array( Schlüssel => 1 ) */
function mxfv_markiere( $text, $hits ) {
	$out = ''; $pos = 0;
	if ( preg_match_all( '/[\p{L}\p{N}]+/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $x ) {
			$out .= mxfv_h( substr( $text, $pos, $x[1] - $pos ) );
			$out .= isset( $hits[ mxfv_key( $x[0] ) ] ) ? '<mark>' . mxfv_h( $x[0] ) . '</mark>' : mxfv_h( $x[0] );
			$pos = $x[1] + strlen( $x[0] );
		}
	}
	return $out . mxfv_h( substr( $text, $pos ) );
}
/** Kurzer Ausschnitt um den ersten Treffer (reiner Text) */
function mxfv_ausschnitt( $text, $hits, $max = 150 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( mb_strlen( $text ) <= $max ) { return $text; }
	$start = 0;
	if ( $hits && preg_match_all( '/[\p{L}\p{N}]+/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $x ) { if ( isset( $hits[ mxfv_key( $x[0] ) ] ) ) { $start = max( 0, mb_strlen( substr( $text, 0, $x[1] ) ) - 45 ); break; } }
	}
	$s = mb_substr( $text, $start, $max );
	if ( $start > 0 ) { $s = '…' . ltrim( $s ); }
	return $start + $max < mb_strlen( $text ) ? rtrim( $s ) . '…' : $s;
}

// ===========================================================================
// 2) Bereiche (Farbe, Symbol, Link) und die Daten der Person
// ===========================================================================
function mxfv_bereiche() {
	return array(
		'lo' => array( 'Logbuch', '📓', '#b8860b', 'Tagebuch, Gefühle, Körper, Ernährung', array( 'ansicht' => 'privat' ) ),
		'se' => array( 'Selbsterkenntnis', '🪞', '#b0527a', 'Aspekte, Trigger, Glaubenssätze, Widerstände', array( 'ansicht' => 'selbsterkenntnis' ) ),
		'ma' => array( 'Matrix & Realität', '🌀', '#3f7f8c', 'Reality Switch, Traumzeichen', array( 'ansicht' => 'matrix' ) ),
		'tr' => array( 'Träume', '🌙', '#2f5f9e', 'Träume, Hypnagogie, Mittagsschlaf, Astralreisen und Vorsätze für die Nacht', array( 'ansicht' => 'traum' ) ),
		'nl' => array( 'Nachtlabor', '🌌', '#5f7f9c', 'Traumzeichen und Traumdeutung', array( 'ansicht' => 'nachtlabor' ) ),
		'lu' => array( 'Luna (Mentor Portal)', '🌠', '#4f8a8b', 'Gespräche mit Luna, Notizen und Klartraum-Training', array( 'ansicht' => 'klartraum' ) ),
		'we' => array( 'Wahrnehmungen & Erkenntnisse', '✨', '#1f8a63', 'Erkenntnisse, Wahrnehmungen, Synchronizitäten', array( 'ansicht' => 'medial' ) ),
		'me' => array( 'Medialität', '👁️', '#a35d4f', 'Hellsehen, Hellfühlen, Telekinese, Drittes Auge', array( 'ansicht' => 'medial' ) ),
		'al' => array( 'Alma & Gespräche', '🦋', '#8a8f3a', 'Gespräche mit Alma, Durchlauf, Wandel', array() ),
		'en' => array( 'Meine Entwicklung', '📈', '#6b8f71', 'Tragende Sätze, Muster, Verlauf', array() ),
		'co' => array( 'Community', '💬', '#5a86c8', '52 Wochen und deine Beiträge im Talk', array( 'ansicht' => 'lesen' ) ),
		'no' => array( 'Sonstige Notizen', '📝', '#6b6880', 'Einträge ohne eigenen Bereich', array() ),
	);
}
/** Alle Texte (ohne Kennungen und reine Zahlen) aus einem verschachtelten Wert einsammeln */
function mxfv_flach( $v, $tiefe = 0 ) {
	static $skip = array( 'id' => 1, 'ref' => 1, 'ts' => 1, 'upd' => 1, 'k' => 1, 'ak' => 1, 'u' => 1, 'st' => 1, 'lt' => 1, 'kc' => 1, 'qe' => 1, 'r' => 1, 'z' => 1, 'seq' => 1, 'schlaf' => 1 );
	$o = array();
	if ( $tiefe > 6 ) { return $o; }
	if ( is_array( $v ) ) { foreach ( $v as $k => $x ) { if ( is_string( $k ) && isset( $skip[ $k ] ) ) { continue; } $o = array_merge( $o, mxfv_flach( $x, $tiefe + 1 ) ); } }
	elseif ( is_string( $v ) ) {
		$s = trim( $v );
		if ( strlen( $s ) >= 3 && ! preg_match( '/^[a-f0-9]{8,32}$/', $s ) && ! preg_match( '/^[\d\.\-:\/ ]+$/', $s ) ) { $o[] = $s; }
	}
	return $o;
}
function mxfv_ts_aus( $a ) { foreach ( array( 'upd', 'ts', 'start', 'ende' ) as $k ) { if ( is_array( $a ) && ! empty( $a[ $k ] ) && is_numeric( $a[ $k ] ) ) { return (int) $a[ $k ]; } } return 0; }
function mxfv_liste_meta( $uid, $k ) { $l = get_user_meta( $uid, $k, true ); return is_array( $l ) ? $l : array(); }
/** Direkter Link auf einen Tag im Logbuch */
function mxfv_tag_url( $d ) { return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) && function_exists( 'mxln_url' ) ? mxln_url( array( 'd' => (string) $d ) ) : ''; }
function mxfv_url( $b, $extra = array() ) {
	$B = mxfv_bereiche(); if ( ! function_exists( 'mxco_url' ) || empty( $B[ $b ][4] ) ) { return ''; }
	return mxco_url( $extra + $B[ $b ][4] );
}

function mxfv_q_logbuch( $uid, $add ) {
	$e = function_exists( 'mxtb_eintraege_laden' ) ? mxtb_eintraege_laden( $uid ) : get_user_meta( $uid, 'mxtb_e', true );
	if ( ! is_array( $e ) ) { return; }
	$lab = array( 'gf_tags' => 'Gefühle', 'ko_besch' => 'Körper', 'ko_frei' => 'Körper', 'be_notiz' => 'Beziehung', 'be_ich_tags' => 'Ich in der Beziehung', 'be_partner_tags' => 'Partner', 'da_text' => 'Lichtblick', 'zy_besch' => 'Zyklus', 'zy_hg' => 'Im Hintergrund', 'ern_m' => 'Ernährung', 'ern_reakt' => 'Reaktion aufs Essen', 'ern_tags' => 'Ernährung', 'sp_art' => 'Sport', 'mi_tags' => 'Supplemente', 'mi_notiz' => 'Supplemente' );
	foreach ( $e as $d => $x ) {
		if ( ! is_array( $x ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ) { continue; }
		if ( ! empty( $x['txl'] ) && is_array( $x['txl'] ) ) {
			foreach ( $x['txl'] as $en ) { if ( is_array( $en ) && '' !== trim( (string) ( $en['tx'] ?? '' ) ) ) { $add( 'lo', 'Tagebuch', 0, (string) $d, $en['tx'], mxfv_tag_url( $d ) ); } }
		} elseif ( '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) { $add( 'lo', 'Tagebuch', 0, (string) $d, $x['tx'], mxfv_tag_url( $d ) ); }
		foreach ( (array) ( $x['trig'] ?? array() ) as $tg ) {
			if ( ! is_array( $tg ) ) { continue; }
			$t = array( (string) ( $tg['was'] ?? '' ), ! empty( $tg['a'] ) ? 'Auslöser: ' . implode( ', ', array_map( 'strval', (array) $tg['a'] ) ) : '', ! empty( $tg['re'] ) ? 'Reaktion: ' . $tg['re'] : '', (string) ( $tg['da'] ?? '' ) );
			$add( 'se', 'Trigger', 0, (string) $d, implode( "\n", array_filter( $t ) ), mxfv_tag_url( $d ) );
		}
		$z = array();
		foreach ( (array) ( $x['f'] ?? array() ) as $k => $v ) {
			if ( 0 === strpos( (string) $k, 'tr_' ) ) { continue; }
			$tx = mxfv_flach( $v ); if ( $tx ) { $z[] = ( isset( $lab[ $k ] ) ? $lab[ $k ] . ': ' : '' ) . implode( ', ', array_slice( $tx, 0, 40 ) ); }
		}
		foreach ( $x as $k => $v ) {
			if ( in_array( $k, array( 'f', 'txl', 'tx', 'trig', 'alma', 'luna', 'st', 'id' ), true ) ) { continue; }
			$tx = mxfv_flach( $v ); if ( $tx ) { $z[] = implode( ', ', array_slice( $tx, 0, 20 ) ); }
		}
		if ( $z ) { $add( 'lo', 'Logbuch-Eintrag', 0, (string) $d, implode( "\n", $z ), mxfv_tag_url( $d ) ); }
	}
}
function mxfv_q_traeume( $uid, $add ) {
	global $wpdb; if ( ! function_exists( 'mxtr_t' ) ) { return; }
	$seen = array(); $st = $wpdb->suppress_errors( true ); $arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
	$u = function_exists( 'mxnl_url' ) ? mxnl_url( 'traum' ) : mxfv_url( 'nl' );
	foreach ( array( 'seq', 'eintrag' ) as $tb ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,tag,art,tags,essenz,text,eindruck FROM ' . mxtr_t( $tb ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 4000', $uid ), ARRAY_A );
		foreach ( (array) $rows as $r ) {
			$k = md5( $r['tag'] . '|' . mb_substr( (string) $r['text'], 0, 160 ) ); if ( isset( $seen[ $k ] ) ) { continue; } $seen[ $k ] = 1;
			$typ = isset( $arten[ $r['art'] ] ) ? trim( preg_replace( '/\s*\(.*$/u', '', html_entity_decode( strip_tags( (string) $arten[ $r['art'] ] ), ENT_QUOTES, 'UTF-8' ) ) ) : 'Traum';
			$z = array( (string) $r['text'] );
			if ( '' !== trim( (string) $r['essenz'] ) ) { $z[] = 'Essenz: ' . $r['essenz']; }
			if ( function_exists( 'mxtr_tags_text' ) && '' !== (string) $r['tags'] ) { $tt = mxtr_tags_text( $r['tags'] ); if ( '' !== $tt ) { $z[] = 'Stichworte: ' . $tt; } }
			if ( '' !== trim( (string) $r['eindruck'] ) ) {
				$ei = function_exists( 'mxtr_eindruck_lesen' ) ? mxtr_eindruck_lesen( $r['eindruck'] ) : json_decode( (string) $r['eindruck'], true );
				if ( is_array( $ei ) ) { foreach ( $ei as $ek => $ev ) { if ( in_array( $ek, array( 'schlaf', 'seq' ), true ) ) { continue; } $tx = mxfv_flach( $ev ); if ( $tx ) { $z[] = implode( ' · ', $tx ); } } }
			}
			$add( 'tr', $typ ?: 'Traum', 0, (string) $r['tag'], implode( "\n", $z ), 'seq' === $tb && ! empty( $r['id'] ) && function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'traum', 'sid' => (int) $r['id'] ) ) . '#traumform' : $u );
		}
	}
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag,text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 1000', $uid ), ARRAY_A );
	foreach ( (array) $rows as $r ) { $add( 'tr', 'Vorsatz für die Nacht', 0, (string) $r['tag'], (string) $r['text'], $u ); }
	$wpdb->suppress_errors( $st );
}
function mxfv_q_alma( $uid, $add ) {
	$u = function_exists( 'mxtf_url' ) && function_exists( 'mxtf_ok' ) && mxtf_ok() ? mxtf_url() : '';
	$c = mxfv_liste_meta( $uid, 'mxtf_chat' ); $tage = array();
	foreach ( $c as $m ) {
		if ( ! is_array( $m ) || 's' === ( $m['r'] ?? '' ) ) { continue; }
		$t = trim( (string) ( $m['t'] ?? '' ) ); if ( '' === $t ) { continue; }
		$ts = (int) ( $m['ts'] ?? 0 ); $d = $ts ? wp_date( 'Y-m-d', $ts ) : '';
		$tage[ $d ][] = ( 'u' === ( $m['r'] ?? '' ) ? 'Du: ' : 'Alma: ' ) . $t;
	}
	foreach ( $tage as $d => $z ) {
		$blk = ''; foreach ( $z as $l ) { if ( '' !== $blk && mb_strlen( $blk ) + mb_strlen( $l ) > 4500 ) { $add( 'al', 'Alma-Gespräch', 0, (string) $d, $blk, $u ); $blk = ''; } $blk .= ( '' === $blk ? '' : "\n\n" ) . $l; }
		if ( '' !== $blk ) { $add( 'al', 'Alma-Gespräch', 0, (string) $d, $blk, $u ); }
	}
	foreach ( mxfv_liste_meta( $uid, 'mxtf_sess' ) as $sk => $s ) { $tx = mxfv_flach( $s ); if ( $tx ) { $add( 'al', 'Wandel-Sitzung', mxfv_ts_aus( $s ), '', implode( "\n", array_slice( $tx, 0, 80 ) ), is_string( $sk ) && '' !== $u && function_exists( 'mxtf_url_sitzung' ) ? mxtf_url_sitzung( $sk ) : $u ); } }
	$du = function_exists( 'mxdl_url' ) ? mxdl_url() : '';
	foreach ( mxfv_liste_meta( $uid, 'mxdl_chats' ) as $s ) { $tx = mxfv_flach( $s ); if ( $tx ) { $add( 'al', 'Durchlauf-Gespräch', mxfv_ts_aus( $s ), '', implode( "\n", array_slice( $tx, 0, 80 ) ), $du ); } }
	foreach ( mxfv_liste_meta( $uid, 'mxdl_heil' ) as $s ) { $tx = mxfv_flach( $s ); if ( $tx ) { $add( 'al', 'Durchlauf', mxfv_ts_aus( $s ), '', implode( "\n", $tx ), $du ); } }
}
function mxfv_q_beobachter( $uid, $add ) {
	$arten = array( 'a' => array( 'se', 'Aspektwechsel' ), 's' => array( 'ma', 'Reality Switch' ), 'b' => array( 'ma', 'Reality Switch' ), 'r' => array( 'ma', 'Reality Switch' ), 't' => array( 'ma', 'Traumzeichen' ) );
	foreach ( mxfv_liste_meta( $uid, 'mxbo_e' ) as $x ) {
		if ( ! is_array( $x ) ) { continue; } $a = $arten[ $x['k'] ?? '' ] ?? array( 'se', 'Beobachter' ); $tx = mxfv_flach( $x );
		if ( $tx ) { $add( $a[0], $a[1], (int) ( $x['ts'] ?? 0 ), '', implode( "\n", $tx ), mxfv_url( $a[0] ) ); }
	}
	foreach ( array( 'mxbo_n' => 'Aspekt-Notiz', 'mxbo_gs' => 'Glaubenssatz', 'mxbn_ws' => 'Widerstand', 'mxbo_v' => 'Trigger' ) as $meta => $typ ) {
		foreach ( mxfv_liste_meta( $uid, $meta ) as $x ) {
			if ( ! is_array( $x ) ) { continue; } $tx = mxfv_flach( $x );
			if ( $tx ) { $add( 'se', $typ, (int) ( $x['ts'] ?? 0 ), '', implode( "\n", $tx ), mxfv_url( 'se' ) ); }
		}
	}
	$qa = array( 'erk' => array( 'we', 'Erkenntnis' ), 'wahr' => array( 'we', 'Wahrnehmung' ), 'syn' => array( 'we', 'Synchronizität' ), 'erf' => array( 'lo', 'Erfolg' ), 'notiz' => array( 'no', 'Notiz' ) );
	foreach ( mxfv_liste_meta( $uid, 'mxqe_e' ) as $x ) {
		if ( ! is_array( $x ) || '' === trim( (string) ( $x['tx'] ?? '' ) ) ) { continue; } $a = $qa[ $x['k'] ?? '' ] ?? array( 'no', 'Notiz' );
		$add( $a[0], $a[1], (int) ( $x['ts'] ?? 0 ), '', (string) $x['tx'], mxfv_url( $a[0] ) );
	}
}
function mxfv_q_entwicklung( $uid, $add ) {
	$m = get_user_meta( $uid, 'mxen_muster', true ); if ( is_array( $m ) && '' !== trim( (string) ( $m['text'] ?? '' ) ) ) { $add( 'en', 'Muster (Alma)', (int) ( $m['ts'] ?? 0 ), '', (string) $m['text'] ); }
	foreach ( array( 'mxen_pa' => 'Meine Entwicklung', 'mxen_d' => 'Meine Entwicklung' ) as $meta => $typ ) {
		foreach ( mxfv_liste_meta( $uid, $meta ) as $x ) { $tx = mxfv_flach( $x ); if ( $tx ) { $add( 'en', $typ, mxfv_ts_aus( $x ), '', implode( "\n", array_slice( $tx, 0, 30 ) ) ); } }
	}
}
function mxfv_q_community( $uid, $add ) {
	global $wpdb; $st = $wpdb->suppress_errors( true );
	if ( function_exists( 'mxco_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT woche,tag,text FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 2000', $uid ), ARRAY_A );
		foreach ( (array) $rows as $r ) { $add( 'co', '52 Wochen · Woche ' . (int) $r['woche'], 0, (string) $r['tag'], (string) $r['text'], function_exists( 'mxco_url' ) ? mxco_url( array( 'woche' => (int) $r['woche'] ) ) : '' ); }
	}
	if ( function_exists( 'mxax_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT text,datum FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND geloescht IS NULL ORDER BY datum DESC LIMIT 1000', $uid ), ARRAY_A );
		foreach ( (array) $rows as $r ) { $add( 'co', 'Talk-Beitrag', (int) strtotime( (string) $r['datum'] ), '', (string) $r['text'], mxfv_url( 'co' ) ); }
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT text,datum FROM ' . mxax_t( 'antw' ) . ' WHERE user_id=%d AND geloescht IS NULL ORDER BY datum DESC LIMIT 1000', $uid ), ARRAY_A );
		foreach ( (array) $rows as $r ) { $add( 'co', 'Talk-Antwort', (int) strtotime( (string) $r['datum'] ), '', (string) $r['text'], mxfv_url( 'co' ) ); }
	}
	$wpdb->suppress_errors( $st );
}
/** Alle durchsuchbaren Einträge der Person (nur die eigenen, nur lesen) */
/** Gesprächs-Nachrichten (Rolle r: u = du, a/q = Mentorin oder Alma, s = Systemzeile) zu einem Text zusammenfassen, je Tag ein Block */
function mxfv_msgs_bloecke( $msgs, $ich, $sie ) {
	$tage = array();
	foreach ( (array) $msgs as $m ) {
		if ( ! is_array( $m ) || 's' === ( $m['r'] ?? '' ) ) { continue; }
		$t = trim( (string) ( $m['t'] ?? '' ) ); if ( '' === $t ) { continue; }
		$ts = (int) ( $m['ts'] ?? 0 ); $d = $ts ? wp_date( 'Y-m-d', $ts ) : '';
		$tage[ $d ][] = ( 'u' === ( $m['r'] ?? '' ) ? $ich : $sie ) . ': ' . $t;
	}
	return $tage;
}
function mxfv_gespraech_add( $add, $b, $typ, $tage, $ts, $u ) {
	foreach ( $tage as $d => $z ) {
		$blk = '';
		foreach ( $z as $l ) { if ( '' !== $blk && mb_strlen( $blk ) + mb_strlen( $l ) > 4500 ) { $add( $b, $typ, $ts, (string) $d, $blk, $u ); $blk = ''; } $blk .= ( '' === $blk ? '' : "\n\n" ) . $l; }
		if ( '' !== $blk ) { $add( $b, $typ, $ts, (string) $d, $blk, $u ); }
	}
}
/** Klartraum mit Luna: Gespräche, Archiv, Notizen und Check-ins */
function mxfv_q_luna( $uid, $add ) {
	$u = function_exists( 'mxkt_url' ) ? mxkt_url() : '';
	foreach ( mxfv_liste_meta( $uid, 'mxkl_chat' ) as $msgs ) { mxfv_gespraech_add( $add, 'lu', 'Gespräch mit Luna', mxfv_msgs_bloecke( $msgs, 'Du', 'Luna' ), 0, $u ); }
	foreach ( mxfv_liste_meta( $uid, 'mxkl_archiv' ) as $a ) { if ( is_array( $a ) ) { mxfv_gespraech_add( $add, 'lu', 'Gespräch mit Luna', mxfv_msgs_bloecke( $a['msgs'] ?? array(), 'Du', 'Luna' ), (int) ( $a['ts'] ?? 0 ), $u ); } }
	$typen = array( 'satz' => 'Tragender Satz', 'frage' => 'Frage an Luna', 'idee' => 'Idee', 'erkenntnis' => 'Erkenntnis' );
	foreach ( mxfv_liste_meta( $uid, 'mxkl_notizen' ) as $x ) {
		if ( ! is_array( $x ) || '' === trim( (string) ( $x['t'] ?? '' ) ) ) { continue; }
		$d = is_string( $x['ts'] ?? null ) && preg_match( '/^\d{4}-\d{2}-\d{2}/', $x['ts'] ) ? substr( $x['ts'], 0, 10 ) : '';
		$add( 'lu', $typen[ $x['typ'] ?? '' ] ?? 'Notiz zu Klartraum', is_numeric( $x['ts'] ?? null ) ? (int) $x['ts'] : 0, $d, (string) $x['t'], $u );
	}
	foreach ( mxfv_liste_meta( $uid, 'mxkl_log' ) as $d => $zeile ) {
		if ( ! is_array( $zeile ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ) { continue; }
		foreach ( $zeile as $k => $x ) { if ( is_array( $x ) && '' !== trim( (string) ( $x['n'] ?? '' ) ) && '_' !== substr( (string) $k, 0, 1 ) ) { $add( 'lu', 'Klartraum-Training', 0, (string) $d, (string) $x['n'], $u ); } }
	}
}
/** Alma-Archiv: alle abgeschlossenen Runden, ältere Gespräche, eigene Themen und gespeicherte Traumdeutungen */
function mxfv_q_alma_archiv( $uid, $add ) {
	$u = function_exists( 'mxtf_url' ) && function_exists( 'mxtf_ok' ) && mxtf_ok() ? mxtf_url() : '';
	foreach ( mxfv_liste_meta( $uid, 'mxtf_chats' ) as $runden ) {
		if ( ! is_array( $runden ) ) { continue; }
		if ( isset( $runden['msgs'] ) ) { $runden = array( $runden ); }
		foreach ( $runden as $r ) { if ( is_array( $r ) ) { mxfv_gespraech_add( $add, 'al', 'Wandel-Gespräch', mxfv_msgs_bloecke( $r['msgs'] ?? array(), 'Du', 'Alma' ), (int) ( $r['ts'] ?? 0 ), $u ); } }
	}
	foreach ( array( 'mxtf_arch' ) as $meta ) { foreach ( mxfv_liste_meta( $uid, $meta ) as $r ) { if ( is_array( $r ) ) { mxfv_gespraech_add( $add, 'al', 'Wandel-Gespräch', mxfv_msgs_bloecke( $r['msgs'] ?? array(), 'Du', 'Alma' ), (int) ( $r['ts'] ?? 0 ), $u ); } } }
	foreach ( mxfv_liste_meta( $uid, 'mxtf_gespr' ) as $r ) { if ( is_array( $r ) ) { mxfv_gespraech_add( $add, 'al', 'Alma-Gespräch', mxfv_msgs_bloecke( $r['msgs'] ?? array(), 'Du', 'Alma' ), (int) ( $r['ts'] ?? 0 ), $u ); } }
	foreach ( mxfv_liste_meta( $uid, 'mxtf_d' ) as $x ) { if ( is_array( $x ) ) { $tx = array_merge( array( (string) ( $x['t'] ?? '' ) ), mxfv_flach( $x['f'] ?? array() ) ); $tx = array_filter( array_map( 'trim', $tx ) ); if ( $tx ) { $add( 'al', 'Wandel-Notiz', (int) ( $x['ts'] ?? 0 ), '', implode( "\n", $tx ), $u ); } } }
	foreach ( mxfv_liste_meta( $uid, 'mxtf_eigen' ) as $n ) { if ( is_string( $n ) && '' !== trim( $n ) ) { $add( 'al', 'Eigenes Wandel-Thema', 0, '', $n, $u ); } }
	foreach ( mxfv_liste_meta( $uid, 'mxtd_analysen' ) as $a ) {
		if ( ! is_array( $a ) ) { continue; }
		$ts = is_string( $a['ts'] ?? null ) ? (int) strtotime( $a['ts'] ) : (int) ( $a['ts'] ?? 0 );
		$add( 'nl', 'Traumdeutung', $ts, '', trim( (string) ( $a['titel'] ?? '' ) . "\n" . (string) ( $a['frage'] ?? '' ) . "\n" . (string) ( $a['text'] ?? '' ) ), function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'nachtlabor' ) ) : '' );
	}
}
/** Medialität: Übungen mit Notiz und Zielbild */
function mxfv_q_medialitaet( $uid, $add ) {
	$u = function_exists( 'mxme_url' ) ? mxme_url() : '';
	foreach ( mxfv_liste_meta( $uid, 'mxme_e' ) as $x ) {
		if ( ! is_array( $x ) ) { continue; }
		$tx = array_filter( array( trim( (string) ( $x['z'] ?? '' ) ), trim( (string) ( $x['t'] ?? '' ) ) ) );
		if ( $tx ) { $add( 'me', 'Medialität-Übung', (int) ( $x['ts'] ?? 0 ), is_string( $x['d'] ?? null ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $x['d'] ) ? $x['d'] : '', implode( "\n", $tx ), $u ); }
	}
}
/** Nachtlabor: Traumzeichen */
function mxfv_q_nacht_mehr( $uid, $add ) {
	$u = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'nachtlabor' ) ) : '';
	foreach ( mxfv_liste_meta( $uid, 'mxnl_zeichen' ) as $x ) { if ( is_array( $x ) && '' !== trim( (string) ( $x['n'] ?? '' ) ) ) { $add( 'nl', 'Traumzeichen', 0, '', (string) $x['n'], $u ); } }
}
/** Zähler-Notizen (Tabelle), eigener Zähler und Tageskarten-Check-ins */
function mxfv_q_zaehler_tag( $uid, $add ) {
	global $wpdb;
	if ( function_exists( 'mxz_t' ) && isset( $wpdb ) && is_object( $wpdb ) ) {
		$namen = array(); if ( function_exists( 'mxz_liste' ) ) { foreach ( (array) mxz_liste() as $c ) { $namen[ $c['slug'] ?? '' ] = (string) ( $c['titel'] ?? '' ); } }
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT zaehler, tag, notiz FROM ' . mxz_t() . " WHERE user_id=%d AND notiz IS NOT NULL AND notiz<>'' ORDER BY tag DESC LIMIT 1500", $uid ) );
		foreach ( (array) $rows as $r ) { $add( 'lo', 'Zähler-Notiz' . ( ! empty( $namen[ $r->zaehler ] ) ? ' (' . $namen[ $r->zaehler ] . ')' : '' ), 0, (string) $r->tag, (string) $r->notiz, mxfv_tag_url( (string) $r->tag ) ?: mxfv_url( 'lo' ) ); }
	}
	$e = get_user_meta( $uid, 'mxz_eigen', true );
	if ( is_array( $e ) && '' !== trim( (string) ( $e['name'] ?? '' ) ) ) { $add( 'lo', 'Eigener Zähler', 0, '', (string) $e['name'], mxfv_url( 'lo' ) ); }
	foreach ( mxfv_liste_meta( $uid, 'mxtg_d' ) as $d => $x ) {
		if ( ! is_array( $x ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ) { continue; }
		foreach ( (array) ( $x['c'] ?? array() ) as $c ) { if ( is_array( $c ) && '' !== trim( (string) ( $c['t'] ?? '' ) ) ) { $add( 'lo', 'Tageskarte', 0, (string) $d, (string) $c['t'], mxfv_tag_url( $d ) ); } }
	}
}
/** Meine Entwicklung: Notizen zu Aspekten (Anfangs-/Endstand) */
function mxfv_q_entwicklung_mehr( $uid, $add ) {
	foreach ( mxfv_liste_meta( $uid, 'mxen_gs' ) as $rows ) {
		if ( ! is_array( $rows ) ) { continue; }
		foreach ( $rows as $x ) { if ( is_array( $x ) && '' !== trim( (string) ( $x['nt'] ?? '' ) ) ) { $add( 'en', 'Glaubenssatz-Verlauf', (int) ( $x['ts'] ?? 0 ), '', (string) $x['nt'], '' ); } }
	}
}
function mxfv_korpus( $uid, $nur = array() ) { // $nur: nur diese Quellen lesen (zum Beispiel nur die Träume für die Liste im Nachtlabor)
	static $cache = array(); $ck = $uid . '|' . implode( ',', (array) $nur ); if ( isset( $cache[ $ck ] ) ) { return $cache[ $ck ]; }
	$it = array(); $B = mxfv_bereiche(); $gesehen = array();
	$add = function ( $b, $typ, $ts, $d, $text, $u = '' ) use ( &$it, &$gesehen, $B ) {
		$text = trim( preg_replace( "/[ \t]+/u", ' ', preg_replace( '/(\r?\n){3,}/', "\n\n", strip_tags( (string) $text ) ) ) );
		if ( mb_strlen( $text ) < 2 || count( $it ) >= 15000 ) { return; }
		$h = md5( mb_strtolower( $text ) ); if ( isset( $gesehen[ $h ] ) ) { return; } $gesehen[ $h ] = 1;
		if ( '' === $d && $ts ) { $d = wp_date( 'Y-m-d', (int) $ts ); }
		if ( ! $ts && '' !== $d ) { $ts = (int) strtotime( $d . ' 12:00:00 UTC' ); }
		$it[] = array( 'b' => isset( $B[ $b ] ) ? $b : 'no', 'bn' => $B[ $b ][0] ?? '', 't' => $typ, 'ts' => (int) $ts, 'd' => (string) $d, 'x' => mb_substr( $text, 0, 6000 ), 'u' => $u );
	};
	foreach ( array( 'mxfv_q_logbuch', 'mxfv_q_traeume', 'mxfv_q_alma', 'mxfv_q_beobachter', 'mxfv_q_entwicklung', 'mxfv_q_community', 'mxfv_q_luna', 'mxfv_q_alma_archiv', 'mxfv_q_medialitaet', 'mxfv_q_nacht_mehr', 'mxfv_q_zaehler_tag', 'mxfv_q_entwicklung_mehr' ) as $fn ) {
		if ( $nur && ! in_array( $fn, (array) $nur, true ) ) { continue; }
		try { $fn( $uid, $add ); } catch ( \Throwable $e ) { /* eine kaputte Quelle darf die Suche nicht stoppen */ }
	}
	return $cache[ $ck ] = $it;
}

// ===========================================================================
// 3) Antwort der Suche (HTML) und Ajax
// ===========================================================================
function mxfv_datum_text( $d ) { return '' === $d ? '' : wp_date( 'D j.n.Y', (int) strtotime( $d . ' 12:00:00' ) ); }
function mxfv_treffer_html( $t, $hits, $ver ) {
	$it = $t['item']; $B = mxfv_bereiche()[ $it['b'] ];
	$o = '<details class="mxfv-i"><summary><span class="mxfv-m">' . ( '' !== $it['d'] ? '<span class="mxfv-d">' . mxfv_h( mxfv_datum_text( $it['d'] ) ) . '</span>' : '' ) . '<span class="mxfv-t">' . ( $ver ? '<i>' . $B[1] . '</i> ' : '' ) . mxfv_h( $it['t'] ) . '</span></span><span class="mxfv-s">' . mxfv_markiere( mxfv_ausschnitt( $it['x'], $hits, 150 ), $hits ) . '</span></summary>';
	$o .= '<div class="mxfv-x">' . nl2br( mxfv_markiere( mb_substr( $it['x'], 0, 2500 ) . ( mb_strlen( $it['x'] ) > 2500 ? ' …' : '' ), $hits ), false ) . '</div>';
	$u = '' !== $it['u'] ? $it['u'] : mxfv_url( $it['b'] );
	if ( '' !== $u ) { $o .= '<a class="mxfv-o" href="' . esc_url( $u ) . '" target="_blank" rel="noopener">Im Bereich öffnen (neuer Tab) &rarr;</a>'; }
	return $o . '</details>';
}
/** Knopf „Diese Träume links in der Liste anzeigen und auswählen“ (nur auf der Seite Nachtlabor sichtbar, dort steht window.mxnnZeige bereit) */
function mxfv_zl_bar( $items ) {
	$n = 0; foreach ( (array) $items as $it ) { if ( 'tr' === ( $it['b'] ?? '' ) && preg_match( '/sid=\d+/', (string) ( $it['u'] ?? '' ) ) ) { $n++; } }
	return $n ? '<div class="mxfv-zl" hidden><button type="button" class="mxfv-zlb">📋 Diese Träume links in der Liste anzeigen und auswählen</button></div>' : '';
}
function mxfv_ergebnis_html( $res, $bf ) {
	$B = mxfv_bereiche(); $hits = $res['hits']; $o = '';
	$ver = array();
	if ( $res['terme'] ) { $ver[] = 'Gesucht: <b>' . mxfv_h( implode( ' · ', $res['terme'] ) ) . '</b>'; }
	if ( ! empty( $res['phrasen'] ) ) { $ver[] = 'Genau: <b>„' . mxfv_h( implode( '“, „', $res['phrasen'] ) ) . '“</b>'; }
	if ( '' !== $res['zeit'] ) { $ver[] = 'Zeitraum: <b>' . mxfv_h( $res['zeit'] ) . '</b>'; }
	elseif ( '' !== $res['von'] ) { $ver[] = 'Zeitraum: <b>' . mxfv_h( mxfv_dlang( $res['von'] ) . ' bis ' . mxfv_dlang( $res['bis'] ) ) . '</b>'; }
	if ( $res['fuzzy'] ) { $ver[] = 'Tippfehler wurden ausgeglichen'; }
	if ( $res['syn'] ) { $ver[] = 'ähnliche Wörter sind mit dabei'; }
	if ( $ver ) { $o .= '<p class="mxfv-v">' . implode( ' &middot; ', $ver ) . '</p>'; }
	$tr = $res['treffer']; $gesamt = count( $tr );
	$zlb = mxfv_zl_bar( array_map( function ( $t ) { return $t['item']; }, $tr ) );
	if ( ! $tr ) {
		$o .= '<div class="mxfv-n"><b>Dazu habe ich nichts gefunden.</b><span>Versuche ein kürzeres oder ähnliches Wort, oder nimm den Zeitraum und den Bereich heraus.</span>';
		if ( '' !== $res['idee'] ) { $o .= '<button type="button" class="mxfv-ch" data-q="' . esc_attr( $res['idee'] ) . '">Meintest du: ' . mxfv_h( $res['idee'] ) . '?</button>'; }
		return $o . '</div>';
	}
	$voll = array(); $teil = array(); $cb = array();
	foreach ( $tr as $t ) { $bb = $t['item']['b']; $cb[ $bb ] = ( $cb[ $bb ] ?? 0 ) + 1; if ( $cb[ $bb ] > 150 ) { continue; } if ( $t['voll'] ) { $voll[ $bb ][] = $t; } elseif ( count( $teil ) < 150 ) { $teil[] = $t; } } // je Bereich bis 150 Treffer (vorher 120 insgesamt: die Zahl in der Überschrift stimmte dann nicht mit der Auswahl überein)
	$o .= $zlb;
	foreach ( $voll as $b => $l ) {
		$o .= '<section class="mxfv-g" style="--dc:' . esc_attr( $B[ $b ][2] ) . '"><h4><span><i>' . $B[ $b ][1] . '</i> ' . mxfv_h( $B[ $b ][0] ) . '</span><em>' . count( $l ) . '</em></h4><div class="mxfv-l">';
		foreach ( $l as $n => $t ) { $o .= ( 5 === $n ? '<div class="mxfv-mz" hidden>' : '' ) . mxfv_treffer_html( $t, $hits, false ); }
		if ( count( $l ) > 5 ) { $o .= '</div><button type="button" class="mxfv-mb">Weitere ' . ( count( $l ) - 5 ) . ' anzeigen</button>'; }
		$o .= '</div></section>';
	}
	if ( $teil ) {
		$o .= '<section class="mxfv-g mxfv-tg" style="--dc:#6b6880"><h4><span>Passt nur teilweise</span><em>' . count( $teil ) . '</em></h4><div class="mxfv-l">';
		foreach ( $teil as $n => $t ) { $o .= ( 5 === $n ? '<div class="mxfv-mz" hidden>' : '' ) . mxfv_treffer_html( $t, $hits, true ); }
		if ( count( $teil ) > 5 ) { $o .= '</div><button type="button" class="mxfv-mb">Weitere ' . ( count( $teil ) - 5 ) . ' anzeigen</button>'; }
		$o .= '</div></section>';
	}
	if ( $gesamt > 120 ) { $o .= '<p class="mxfv-v">Es gibt noch ' . ( $gesamt - 120 ) . ' weitere Treffer. Grenze mit Wörtern, Zeitraum oder Bereich ein.</p>'; }
	return $o;
}
/** Alle Einträge eines Zeitraums, nach Tagen geordnet (neueste zuerst) */
function mxfv_liste_html( $res ) {
	$tr = $res['treffer']; $o = '<p class="mxfv-v">Alle Einträge von <b>' . mxfv_h( mxfv_dlang( $res['von'] ) ) . '</b> bis <b>' . mxfv_h( mxfv_dlang( $res['bis'] ) ) . '</b>: <b>' . count( $tr ) . '</b></p>';
	if ( ! $tr ) { return $o . '<div class="mxfv-n"><b>In diesem Zeitraum gibt es keine Einträge.</b><span>Wähle einen anderen Zeitraum oder einen anderen Bereich.</span></div>'; }
	$tage = array(); $n = 0; foreach ( $tr as $t ) { if ( ++$n > 400 ) { break; } $tage[ $t['item']['d'] ][] = $t; }
	krsort( $tage );
	foreach ( $tage as $d => $l ) {
		$o .= '<section class="mxfv-g" style="--dc:' . esc_attr( MXFV_FARBE ) . '"><h4><span>' . mxfv_h( mxfv_datum_text( (string) $d ) ) . '</span><em>' . count( $l ) . '</em></h4><div class="mxfv-l">';
		foreach ( $l as $t ) { $o .= mxfv_treffer_html( $t, array(), true ); }
		$o .= '</div></section>';
	}
	if ( count( $tr ) > 400 ) { $o .= '<p class="mxfv-v">Es gibt noch ' . ( count( $tr ) - 400 ) . ' ältere Einträge. Verkürze den Zeitraum, um sie zu sehen.</p>'; }
	return $o;
}
function mxfv_bereich_optionen( $alle, $bf ) {
	$B = mxfv_bereiche(); $n = array_sum( $alle ); $o = '<option value="">Alle Bereiche' . ( $n ? ' (' . $n . ')' : '' ) . '</option>';
	foreach ( $B as $k => $b ) { if ( ! empty( $alle[ $k ] ) || $k === $bf ) { $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $bf, $k, false ) . '>' . esc_html( html_entity_decode( $b[0], ENT_QUOTES, 'UTF-8' ) . ' (' . (int) ( $alle[ $k ] ?? 0 ) . ')' ) . '</option>'; } }
	return $o;
}
add_action( 'wp_ajax_mxfv_suche', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	check_ajax_referer( 'mxfv', 'n' );
	$uid = get_current_user_id(); $heute = current_time( 'Y-m-d' );
	$q = mb_substr( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['q'] ?? '' ) ) ) ), 0, 120 );
	$bf = sanitize_key( wp_unslash( (string) ( $_POST['b'] ?? '' ) ) ); if ( ! isset( mxfv_bereiche()[ $bf ] ) ) { $bf = ''; }
	$z = sanitize_key( wp_unslash( (string) ( $_POST['z'] ?? '' ) ) ); $opt = array( 'heute' => $heute, 'b' => $bf );
	if ( '7' === $z ) { $opt['von'] = mxfv_tag_plus( $heute, -7 ); $opt['bis'] = $heute; }
	elseif ( '30' === $z ) { $opt['von'] = mxfv_tag_plus( $heute, -30 ); $opt['bis'] = $heute; }
	elseif ( 'jahr' === $z ) { $opt['von'] = substr( $heute, 0, 4 ) . '-01-01'; $opt['bis'] = $heute; }
	elseif ( 'eigen' === $z ) {
		$vo = sanitize_text_field( wp_unslash( (string) ( $_POST['von'] ?? '' ) ) ); $bi = sanitize_text_field( wp_unslash( (string) ( $_POST['bis'] ?? '' ) ) );
		$ok = function ( $x ) { return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $x ) && false !== strtotime( $x ); };
		if ( ! $ok( $vo ) ) { wp_send_json_success( array( 'html' => '<div class="mxfv-n"><b>Wähle das Datum „Von“.</b><span>Dann zeige ich dir alle Einträge bis zum Datum „Bis“ (ohne Angabe bis heute).</span></div>', 'opt' => mxfv_bereich_optionen( array(), $bf ), 'leer' => 0 ) ); }
		if ( ! $ok( $bi ) || $bi > $heute ) { $bi = $heute; } if ( $bi < $vo ) { $t0 = $vo; $vo = $bi; $bi = $t0; }
		$opt['von'] = $vo; $opt['bis'] = $bi;
	}
	$res = mxfv_suche( mxfv_korpus( $uid ), $q, $opt );
	$aw = sanitize_key( wp_unslash( (string) ( $_POST['aw'] ?? '' ) ) ); $vg = sanitize_key( wp_unslash( (string) ( $_POST['vg'] ?? '' ) ) ); $awh = mxfv_aw_fuer( $uid, $res, $aw, $vg, $heute );
	if ( 'eigen' === $z && ! $res['terme'] && empty( $res['phrasen'] ) ) { wp_send_json_success( array( 'html' => $awh . mxfv_liste_html( $res ), 'opt' => mxfv_bereich_optionen( $res['alle'], $bf ), 'leer' => 0 ) ); }
	if ( ! $res['terme'] && empty( $res['phrasen'] ) && '' === $res['von'] ) { wp_send_json_success( array( 'html' => '' !== $aw ? $awh : '', 'opt' => mxfv_bereich_optionen( array(), $bf ), 'leer' => '' === $aw ? 1 : 0 ) ); }
	wp_send_json_success( array( 'html' => $awh . mxfv_ergebnis_html( $res, $bf ), 'opt' => mxfv_bereich_optionen( $res['alle'], $bf ), 'leer' => 0 ) );
} );
// Letzte Suchen merken (nur wenn die Person einen Treffer öffnet)
add_action( 'wp_ajax_mxfv_merk', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_ajax_referer( 'mxfv', 'n' ); $uid = get_current_user_id();
	$q = mb_substr( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['q'] ?? '' ) ) ) ), 0, 80 ); if ( mb_strlen( $q ) < 2 ) { wp_send_json_success(); }
	$l = array_values( array_filter( mxfv_liste_meta( $uid, 'mxfv_zuletzt' ), function ( $x ) use ( $q ) { return is_string( $x ) && mb_strtolower( $x ) !== mb_strtolower( $q ); } ) );
	array_unshift( $l, $q ); update_user_meta( $uid, 'mxfv_zuletzt', array_slice( $l, 0, 8 ) ); wp_send_json_success();
} );

// ===========================================================================
// 3c) Auswertung im gewählten Zeitraum: Stimmung, Energie, Schlaf, Körper, häufigste Gefühle und Beschwerden, mit Vergleich davor oder danach
// ===========================================================================
function mxfv_aw_arten() { return array( 'alles' => 'Alles', 'st' => 'Stimmung', 'en' => 'Energie', 'sl' => 'Schlaf', 'ko' => 'Körpergefühl', 'gf' => 'Häufigste Gefühle', 'kb' => 'Häufigste Beschwerden' ); }
/** Tageswerte aus dem Logbuch und den Check-ins: Datum => st, en, sl, ko (je 1 bis 5, 0 = nichts eingetragen), gf und kb (Wortlisten) */
function mxfv_tage_daten( $uid ) {
	$e = function_exists( 'mxtb_eintraege_laden' ) ? mxtb_eintraege_laden( $uid ) : get_user_meta( $uid, 'mxtb_e', true ); $e = is_array( $e ) ? $e : array();
	$g = function_exists( 'mxtg_daten' ) ? mxtg_daten( $uid ) : array(); $g = is_array( $g ) ? $g : array(); $o = array();
	foreach ( array_unique( array_merge( array_keys( $e ), array_keys( $g ) ) ) as $d ) {
		$d = (string) $d; if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) { continue; }
		$x = is_array( $e[ $d ] ?? null ) ? $e[ $d ] : array(); $f = is_array( $x['f'] ?? null ) ? $x['f'] : array();
		$sl = array(); foreach ( (array) ( $g[ $d ]['c'] ?? array() ) as $c ) { if ( is_array( $c ) && ! empty( $c['s'] ) ) { $sl[] = (int) $c['s']; } }
		$st = $sl ? array_sum( $sl ) / count( $sl ) : (float) ( $x['st'] ?? 0 );
		$r = array( 'st' => round( $st, 1 ), 'en' => (int) ( $x['en'] ?? 0 ), 'sl' => (int) ( $f['ko_schlaf'] ?? 0 ), 'ko' => (int) ( $f['ko_gesamt'] ?? 0 ), 'gf' => array(), 'kb' => array() );
		foreach ( $f as $k => $v ) {
			$k = (string) $k; $t = 0 === strpos( $k, 'gf_tags' ) ? 'gf' : ( 0 === strpos( $k, 'ko_besch' ) || 0 === strpos( $k, 'ko_frei' ) ? 'kb' : '' );
			if ( '' !== $t ) { foreach ( mxfv_flach( $v ) as $w ) { $r[ $t ][ mb_strtolower( $w ) ] = $w; } }
		}
		if ( $r['st'] || $r['en'] || $r['sl'] || $r['ko'] || $r['gf'] || $r['kb'] ) { $o[ $d ] = $r; }
	}
	ksort( $o ); return $o;
}
/** Kennzahlen eines Zeitraums: je Wert Durchschnitt, Tage, bester und schwächster Tag, und die Häufigkeiten der Wörter */
function mxfv_aw_rechne( $tage, $von, $bis ) {
	$o = array( 'n' => 0 ); foreach ( array( 'st', 'en', 'sl', 'ko' ) as $k ) { $o[ $k ] = array( 'avg' => 0, 'n' => 0, 'best' => null, 'schwach' => null, 'tage' => array() ); }
	$o['gf'] = array(); $o['kb'] = array();
	foreach ( $tage as $d => $r ) {
		if ( $d < $von || $d > $bis ) { continue; } $o['n']++;
		foreach ( array( 'st', 'en', 'sl', 'ko' ) as $k ) {
			$v = (float) $r[ $k ]; if ( $v <= 0 ) { continue; } $a = &$o[ $k ]; $a['n']++; $a['avg'] += $v; $a['tage'][ $d ] = $v;
			if ( null === $a['best'] || $v > $a['best'][1] ) { $a['best'] = array( $d, $v ); } if ( null === $a['schwach'] || $v < $a['schwach'][1] ) { $a['schwach'] = array( $d, $v ); } unset( $a );
		}
		foreach ( array( 'gf', 'kb' ) as $k ) { foreach ( $r[ $k ] as $lk => $w ) { $o[ $k ][ $lk ] = array( $w, ( $o[ $k ][ $lk ][1] ?? 0 ) + 1 ); } }
	}
	foreach ( array( 'st', 'en', 'sl', 'ko' ) as $k ) { if ( $o[ $k ]['n'] ) { $o[ $k ]['avg'] = round( $o[ $k ]['avg'] / $o[ $k ]['n'], 1 ); } }
	foreach ( array( 'gf', 'kb' ) as $k ) { uasort( $o[ $k ], function ( $a, $b ) { return $b[1] <=> $a[1]; } ); }
	return $o;
}
function mxfv_aw_farbe( $v ) { $f = array( 1 => '#a35d4f', 2 => '#c4803f', 3 => '#c2b04a', 4 => '#7fa05a', 5 => '#2f8f63' ); return $f[ max( 1, min( 5, (int) round( $v ) ) ) ]; }
function mxfv_aw_zahl( $v ) { return str_replace( '.', ',', (string) $v ); }
/** Die Auswertung als HTML. $was = Schlüssel aus mxfv_aw_arten, $vg = '', 'davor' oder 'danach' */
function mxfv_aw_html( $tage, $von, $bis, $was, $vg, $heute ) {
	$arten = mxfv_aw_arten(); if ( ! isset( $arten[ $was ] ) ) { return ''; }
	$len = max( 1, (int) round( ( strtotime( $bis . ' 12:00:00 UTC' ) - strtotime( $von . ' 12:00:00 UTC' ) ) / 86400 ) + 1 );
	$a = mxfv_aw_rechne( $tage, $von, $bis ); $b = null; $vl = '';
	if ( 'davor' === $vg ) { $bv = mxfv_tag_plus( $von, -1 ); $b = mxfv_aw_rechne( $tage, mxfv_tag_plus( $bv, -( $len - 1 ) ), $bv ); $vl = mxfv_dkurz( mxfv_tag_plus( $bv, -( $len - 1 ) ) ) . ' bis ' . mxfv_dkurz( $bv ); }
	elseif ( 'danach' === $vg ) { $vv = mxfv_tag_plus( $bis, 1 ); $be = min( $heute, mxfv_tag_plus( $vv, $len - 1 ) ); if ( $vv <= $heute ) { $b = mxfv_aw_rechne( $tage, $vv, $be ); $vl = mxfv_dkurz( $vv ) . ' bis ' . mxfv_dkurz( $be ); } }
	$o = '<section class="mxfv-g mxfv-aw" style="--dc:' . esc_attr( MXFV_FARBE ) . '"><h4><span>Auswertung ' . mxfv_h( mxfv_dkurz( $von ) . ' bis ' . mxfv_dlang( $bis ) ) . '</span><em>' . $a['n'] . ' Tage</em></h4><div class="mxfv-l">';
	if ( ! $a['n'] ) { return $o . '<p class="mxfv-v" style="margin:0">In diesem Zeitraum hast du nichts im Logbuch oder in den Check-ins eingetragen.</p></div></section>'; }
	if ( $vg && ! $b ) { $o .= '<p class="mxfv-v" style="margin:0">' . ( 'danach' === $vg ? 'Danach gibt es noch keinen Zeitraum zum Vergleichen.' : 'Davor gibt es keinen Vergleich.' ) . '</p>'; }
	elseif ( $b ) { $o .= '<p class="mxfv-v" style="margin:0">Vergleich mit ' . ( 'danach' === $vg ? 'danach' : 'davor' ) . ': <b>' . mxfv_h( $vl ) . '</b></p>'; }
	$zeile = function ( $k, $name ) use ( $a, $b, $len, $von ) {
		$x = $a[ $k ]; if ( ! $x['n'] ) { return '<div class="mxfv-ak"><b>' . mxfv_h( $name ) . '</b><span>nichts eingetragen</span></div>'; }
		$h = '<div class="mxfv-ak"><b>' . mxfv_h( $name ) . '</b><span><i style="color:' . mxfv_aw_farbe( $x['avg'] ) . '">Ø ' . mxfv_aw_zahl( $x['avg'] ) . ' von 5</i> an ' . $x['n'] . ' Tagen</span>';
		if ( $b && $b[ $k ]['n'] ) { $dl = round( $x['avg'] - $b[ $k ]['avg'], 1 ); $h .= '<span class="mxfv-vgl">' . ( $dl > 0 ? '▲ +' : ( $dl < 0 ? '▼ ' : '= ' ) ) . mxfv_aw_zahl( $dl ) . ' gegenüber Ø ' . mxfv_aw_zahl( $b[ $k ]['avg'] ) . '</span>'; }
		elseif ( $b ) { $h .= '<span class="mxfv-vgl">im Vergleich nichts eingetragen</span>'; }
		$h .= '<span>Bester Tag: ' . mxfv_h( mxfv_dkurz( $x['best'][0] ) ) . ' (' . mxfv_aw_zahl( $x['best'][1] ) . ') · schwächster: ' . mxfv_h( mxfv_dkurz( $x['schwach'][0] ) ) . ' (' . mxfv_aw_zahl( $x['schwach'][1] ) . ')</span>';
		if ( $len <= 62 ) { $t = $x['tage']; $h .= '<span class="mxfv-bar">'; for ( $i = 0; $i < $len; $i++ ) { $d = mxfv_tag_plus( $von, $i ); $h .= '<u style="background:' . ( isset( $t[ $d ] ) ? mxfv_aw_farbe( $t[ $d ] ) : 'rgba(255,255,255,.12)' ) . '" title="' . esc_attr( mxfv_dkurz( $d ) . ( isset( $t[ $d ] ) ? ' ' . mxfv_aw_zahl( $t[ $d ] ) : '' ) ) . '"></u>'; } $h .= '</span><span class="mxfv-bd"><span>' . mxfv_h( mxfv_dkurz( $von ) ) . '</span><span>' . mxfv_h( mxfv_dkurz( mxfv_tag_plus( $von, $len - 1 ) ) ) . '</span></span>'; }
		return $h . '</div>';
	};
	$liste = function ( $k, $name ) use ( $a, $b, $vg ) {
		$h = '<div class="mxfv-ak"><b>' . mxfv_h( $name ) . '</b>'; if ( ! $a[ $k ] ) { return $h . '<span>nichts eingetragen</span></div>'; }
		$h .= '<span class="mxfv-ch2">'; foreach ( array_slice( $a[ $k ], 0, 10, true ) as $lk => $w ) { $h .= '<em>' . mxfv_h( $w[0] ) . ' <strong>' . (int) $w[1] . '×</strong>' . ( $b ? ' <small>' . ( 'danach' === $vg ? 'danach' : 'davor' ) . ' ' . (int) ( $b[ $k ][ $lk ][1] ?? 0 ) . '×</small>' : '' ) . '</em>'; } return $h . '</span></div>';
	};
	foreach ( array( 'st', 'en', 'sl', 'ko' ) as $k ) { if ( 'alles' === $was || $was === $k ) { $o .= $zeile( $k, $arten[ $k ] ); } }
	foreach ( array( 'gf', 'kb' ) as $k ) { if ( 'alles' === $was || $was === $k ) { $o .= $liste( $k, $arten[ $k ] ); } }
	if ( ! in_array( $was, array( 'gf', 'kb' ), true ) ) {
		$leg = ''; for ( $i = 1; $i <= 5; $i++ ) { $leg .= '<span class="mxfv-lg"><u style="background:' . mxfv_aw_farbe( $i ) . '"></u>' . $i . '</span>'; }
		$o .= '<div class="mxfv-leg"><b>So liest du die Farben</b><span class="mxfv-lgr">' . $leg . '</span><span>1 = niedrig, 5 = hoch. Jedes Feld in der Leiste ist ein Tag, von links nach rechts. <span class="mxfv-lg"><u style="background:rgba(255,255,255,.18)"></u>grau</span> = an dem Tag nichts eingetragen.</span></div>';
	}
	return $o . '</div></section>';
}
/** Auswertung für das Ergebnis der Suche (nur wenn eine Auswertung gewählt und ein Zeitraum bekannt ist) */
function mxfv_aw_fuer( $uid, $res, $aw, $vg, $heute ) {
	if ( '' === $aw || ! isset( mxfv_aw_arten()[ $aw ] ) ) { return ''; }
	if ( '' === $res['von'] ) { return '<p class="mxfv-v">Für die Auswertung brauche ich einen Zeitraum. Wähle ihn oben aus oder schreibe zum Beispiel „letzte Woche“ oder „im Oktober“ ins Suchfeld.</p>'; }
	return mxfv_aw_html( mxfv_tage_daten( $uid ), $res['von'], min( $res['bis'] ?: $heute, $heute ), $aw, in_array( $vg, array( 'davor', 'danach' ), true ) ? $vg : '', $heute );
}
// ===========================================================================
// 3b) KI-Suche „Fragen“: die KI versteht den ganzen Satz und sortiert die Treffer klüger.
//     Sie schreibt keine eigene Antwort, angezeigt werden nur deine eigenen Einträge.
//     Nur Mentor Portal (oder Admin), mit Tageslimit. Die normale Suche bleibt unbegrenzt.
// ===========================================================================
function mxfv_ki_limit() { return 15; }
function mxfv_ki_zugang( $uid = 0 ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return false; }
	if ( function_exists( 'mxtf_ok' ) ) { return (bool) mxtf_ok(); }
	return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
}
function mxfv_ki_heute( $uid ) { $z = (array) get_user_meta( $uid, 'mxfv_kn', true ); return (int) ( $z[ current_time( 'Y-m-d' ) ] ?? 0 ); }
function mxfv_ki_zaehlen( $uid ) { $d = current_time( 'Y-m-d' ); update_user_meta( $uid, 'mxfv_kn', array( $d => mxfv_ki_heute( $uid ) + 1 ) ); }
function mxfv_ki_json( $out ) { $j = preg_match( '/\{.*\}/s', (string) $out, $m ) ? json_decode( $m[0], true ) : null; return is_array( $j ) ? $j : null; }
/** Schritt 1: Die KI zerlegt die Frage in Suchwörter, Zeitraum und Bereich. Rückgabe: array( begriffe, zeit, bereich ) oder null. */
function mxfv_ki_verstehen( $frage ) {
	$B = mxfv_bereiche(); $liste = array(); foreach ( $B as $k => $b ) { $liste[] = $k . ' = ' . $b[0] . ' (' . $b[3] . ')'; }
	$sys = "Du hilfst, in den eigenen Tagebuch- und Gesprächseinträgen einer Person etwas wiederzufinden. Sie stellt eine Frage in ganzen Sätzen.\n"
		. "Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n{\"begriffe\":[],\"zeit\":\"\",\"bereich\":\"\"}\n\n"
		. "begriffe: 3 bis 8 einzelne Wörter, die in so einem Eintrag stehen könnten: die wichtigsten Wörter der Frage, ihre Grundformen und verwandte Wörter oder Umschreibungen (zum Beispiel für Streit auch Ärger, Wut, Konflikt). Keine Füllwörter, keine Namen erfinden.\n"
		. "zeit: nur wenn die Frage einen Zeitraum nennt, in kurzer deutscher Form wie „letzte Woche“, „im Oktober“, „gestern“, „letzten Monat“, „vor 3 Tagen“, „2025“. Sonst leer.\n"
		. "bereich: nur wenn die Frage eindeutig zu einem Bereich gehört, genau dessen Kürzel aus dieser Liste, sonst leer:\n" . implode( "\n", $liste );
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => mb_substr( $frage, 0, 300 ) ) ), 220, 'finden' );
	if ( ! $ok ) { return array( 'fehler' => (string) $out ); }
	$j = mxfv_ki_json( $out ); if ( ! $j ) { return null; }
	$beg = array(); foreach ( (array) ( $j['begriffe'] ?? array() ) as $w ) { if ( is_string( $w ) ) { $w = trim( preg_replace( '/[^\p{L}\p{N}\- ]+/u', ' ', $w ) ); if ( mb_strlen( $w ) >= 2 && mb_strlen( $w ) <= 30 && count( $beg ) < 8 ) { $beg[] = $w; } } }
	$zeit = is_string( $j['zeit'] ?? null ) ? mb_substr( trim( preg_replace( '/[^\p{L}\p{N}\. ]+/u', ' ', $j['zeit'] ) ), 0, 40 ) : '';
	$be = is_string( $j['bereich'] ?? null ) ? sanitize_key( $j['bereich'] ) : ''; if ( ! isset( $B[ $be ] ) ) { $be = ''; }
	return array( 'begriffe' => $beg, 'zeit' => $zeit, 'bereich' => $be );
}
/** Kandidaten sammeln: die ganze Frage, alle Begriffe zusammen und jeder Begriff einzeln, zusammengeführt ohne Dubletten. */
function mxfv_ki_kandidaten( $items, $frage, $v, $heute, $max = 30 ) {
	$zeit = $v['zeit'] ?? ''; $be = $v['bereich'] ?? ''; $beg = $v['begriffe'] ?? array(); $opt = array( 'heute' => $heute, 'b' => $be );
	$laeufe = array( $frage ); if ( $beg ) { $laeufe[] = implode( ' ', $beg ) . ' ' . $zeit; foreach ( array_slice( $beg, 0, 6 ) as $w ) { $laeufe[] = $w . ' ' . $zeit; } }
	$alle = array(); $hits = array(); $gew = array( 1.0, 1.0 );
	foreach ( $laeufe as $n => $q ) {
		$r = mxfv_suche( $items, trim( $q ), $opt ); if ( 1 === $n && $r['hits'] ) { $hits = $r['hits']; } elseif ( ! $hits && $r['hits'] ) { $hits = $r['hits']; }
		foreach ( $r['treffer'] as $t ) {
			$k = md5( $t['item']['ts'] . '|' . $t['item']['b'] . '|' . mb_substr( $t['item']['x'], 0, 80 ) );
			$g = $t['g'] * ( $t['voll'] ? 1.5 : 1 ) * ( $gew[ $n ] ?? 0.6 );
			if ( ! isset( $alle[ $k ] ) ) { $alle[ $k ] = array( 'item' => $t['item'], 'g' => 0, 'voll' => 0 ); }
			$alle[ $k ]['g'] += $g; $alle[ $k ]['voll'] = max( $alle[ $k ]['voll'], $t['voll'] );
		}
	}
	uasort( $alle, function ( $a, $b ) { return $b['g'] <=> $a['g']; } );
	return array( array_values( array_slice( $alle, 0, $max ) ), $hits );
}
/** Schritt 2: Die KI bekommt kurze Ausschnitte und nennt die Nummern der wirklich passenden, beste zuerst. */
function mxfv_ki_sortieren( $frage, $kand ) {
	$B = mxfv_bereiche(); $z = array();
	foreach ( $kand as $i => $t ) { $it = $t['item']; $z[] = ( $i + 1 ) . ' | ' . $B[ $it['b'] ][0] . ( '' !== (string) $it['t'] ? ' (' . $it['t'] . ')' : '' ) . ' | ' . ( '' !== $it['d'] ? $it['d'] : 'ohne Datum' ) . ' | ' . mb_substr( preg_replace( '/\s+/u', ' ', $it['x'] ), 0, 240 ); }
	$sys = "Du sortierst Einträge aus dem eigenen Tagebuch und den Gesprächen einer Person nach ihrer Frage.\nAntworte NUR mit einem JSON-Objekt, ohne Text davor oder danach: {\"nummern\":[]}\n"
		. "nummern: die Nummern der Einträge, die die Frage wirklich beantworten oder genau dazu passen, der beste zuerst, höchstens 12. Lass Einträge weg, die nur zufällig ein Wort teilen. Steht hinter dem Bereich in Klammern die Art des Eintrags und die Frage nennt eine Art (zum Beispiel hypnagog, Klartraum, Astralreise), nimm nur Einträge dieser Art und lass Träume weg, in denen das Wort nur im Text vorkommt. Passt keiner, gib eine leere Liste.\nDie Einträge stehen als: Nummer | Bereich | Datum | Text.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Frage: ' . mb_substr( $frage, 0, 300 ) . "\n\nEinträge:\n" . implode( "\n", $z ) ) ), 160, 'finden' );
	if ( ! $ok ) { return null; }
	$j = mxfv_ki_json( $out ); if ( ! $j || ! isset( $j['nummern'] ) || ! is_array( $j['nummern'] ) ) { return null; }
	$o = array(); foreach ( $j['nummern'] as $n ) { $n = (int) $n; if ( $n >= 1 && $n <= count( $kand ) && ! in_array( $n - 1, $o, true ) ) { $o[] = $n - 1; } }
	return array_slice( $o, 0, 12 );
}
function mxfv_ki_key( $item ) { return md5( $item['ts'] . '|' . $item['b'] . '|' . mb_substr( $item['x'], 0, 80 ) ); }
function mxfv_kc_laden( $uid ) { $c = mxfv_liste_meta( $uid, 'mxfv_kc' ); $alt = time() - 3 * 86400; foreach ( $c as $k => $x ) { if ( ! is_array( $x ) || (int) ( $x['ts'] ?? 0 ) < $alt ) { unset( $c[ $k ] ); } } return $c; }
function mxfv_kc_key( $q ) { return md5( implode( ' ', mxfv_woerter( mxfv_norm( $q ) ) ) ); }
function mxfv_kc_speichern( $uid, $q, $v, $best_keys ) {
	$c = mxfv_kc_laden( $uid ); $c[ mxfv_kc_key( $q ) ] = array( 'q' => mb_substr( $q, 0, 300 ), 'ts' => time(), 'v' => $v, 'b' => array_values( $best_keys ) );
	uasort( $c, function ( $a, $b ) { return (int) $b['ts'] <=> (int) $a['ts']; } ); update_user_meta( $uid, 'mxfv_kc', array_slice( $c, 0, 20, true ) );
}
/** Ergebnis der KI-Suche als HTML: oben „Passt am besten“, darunter „Weitere mögliche“ */
function mxfv_ki_html( $kand, $best, $hits, $v ) {
	$o = ''; $ver = array();
	if ( ! empty( $v['begriffe'] ) ) { $ver[] = 'Ich habe nach diesen Wörtern gesucht: <b>' . mxfv_h( implode( ' · ', $v['begriffe'] ) ) . '</b>'; }
	if ( ! empty( $v['zeit'] ) ) { $ver[] = 'Zeitraum: <b>' . mxfv_h( $v['zeit'] ) . '</b>'; }
	if ( ! empty( $v['bereich'] ) ) { $ver[] = 'Bereich: <b>' . mxfv_h( mxfv_bereiche()[ $v['bereich'] ][0] ) . '</b>'; }
	if ( $ver ) { $o .= '<p class="mxfv-v">' . implode( ' &middot; ', $ver ) . '</p>'; }
	$o .= mxfv_zl_bar( array_map( function ( $t ) { return $t['item']; }, $kand ) );
	$rest = array(); foreach ( $kand as $i => $t ) { if ( ! in_array( $i, $best, true ) ) { $rest[] = $i; } }
	$kart = function ( $liste, $titel, $farbe ) use ( $kand, $hits ) {
		if ( ! $liste ) { return ''; }
		$h = '<section class="mxfv-g" style="--dc:' . esc_attr( $farbe ) . '"><h4><span>' . mxfv_h( $titel ) . '</span><em>' . count( $liste ) . '</em></h4><div class="mxfv-l">';
		foreach ( $liste as $n => $i ) { $h .= ( 5 === $n ? '<div class="mxfv-mz" hidden>' : '' ) . mxfv_treffer_html( $kand[ $i ], $hits, true ); }
		if ( count( $liste ) > 5 ) { $h .= '</div><button type="button" class="mxfv-mb">Weitere ' . ( count( $liste ) - 5 ) . ' anzeigen</button>'; }
		return $h . '</div></section>';
	};
	if ( ! $best ) { $o .= '<div class="mxfv-n"><b>Genau dazu habe ich nichts gefunden.</b><span>Unten stehen Einträge, die zumindest ein paar deiner Wörter enthalten.</span></div>'; }
	$o .= $kart( $best, 'Passt am besten', MXFV_FARBE ) . $kart( array_slice( $rest, 0, 15 ), $best ? 'Weitere mögliche' : 'Mögliche Einträge', '#6b6880' );
	return $o;
}
add_action( 'wp_ajax_mxfv_frage', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	check_ajax_referer( 'mxfv', 'n' ); $uid = get_current_user_id(); $heute = current_time( 'Y-m-d' );
	if ( ! mxfv_ki_zugang( $uid ) ) { wp_send_json_error( 'Die KI-Suche gibt es im Mentor Portal.' ); }
	$q = mb_substr( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['q'] ?? '' ) ) ) ), 0, 300 );
	if ( mb_strlen( $q ) < 6 ) { wp_send_json_success( array( 'html' => '<div class="mxfv-n"><b>Schreib deine Frage als ganzen Satz.</b><span>Zum Beispiel: Wann ging es mir nach dem Streit mit meiner Mutter schlecht?</span></div>' ) ); }
	$items = mxfv_korpus( $uid ); $cache = mxfv_kc_laden( $uid ); $ck = mxfv_kc_key( $q ); $treffer_cache = isset( $cache[ $ck ] ) && is_array( $cache[ $ck ]['v'] ?? null ) ? $cache[ $ck ] : null;
	if ( $treffer_cache ) { // gleiche Frage in den letzten 3 Tagen: ohne KI und ohne Kosten, nur neu zusammengestellt
		list( $kand, $hits ) = mxfv_ki_kandidaten( $items, $q, $treffer_cache['v'], $heute );
		$best = array(); foreach ( (array) $treffer_cache['b'] as $bk ) { foreach ( $kand as $i => $t ) { if ( mxfv_ki_key( $t['item'] ) === $bk ) { $best[] = $i; } } }
		wp_send_json_success( array( 'html' => '<p class="mxfv-v">Gemerkt aus deiner letzten Frage, das kostet nichts.</p>' . mxfv_ki_html( $kand, $best, $hits, $treffer_cache['v'] ), 'rest' => max( 0, mxfv_ki_limit() - mxfv_ki_heute( $uid ) ) ) );
	}
	if ( ! user_can( $uid, 'manage_options' ) && mxfv_ki_heute( $uid ) >= mxfv_ki_limit() ) { wp_send_json_success( array( 'html' => '<div class="mxfv-n"><b>Für heute sind deine ' . mxfv_ki_limit() . ' Fragen aufgebraucht.</b><span>Morgen geht es weiter. Die normale Suche kannst du jederzeit nutzen.</span></div>' ) ); }
	mxfv_ki_zaehlen( $uid );
	$v = mxfv_ki_verstehen( $q );
	if ( ! $v || isset( $v['fehler'] ) ) {
		$res = mxfv_suche( $items, $q, array( 'heute' => $heute ) ); $h = '<p class="mxfv-v">' . ( isset( $v['fehler'] ) && '' !== $v['fehler'] ? mxfv_h( $v['fehler'] ) : 'Die KI ist gerade nicht erreichbar.' ) . ' Hier ist die normale Suche:</p>';
		wp_send_json_success( array( 'html' => $h . mxfv_ergebnis_html( $res, '' ) ) );
	}
	list( $kand, $hits ) = mxfv_ki_kandidaten( $items, $q, $v, $heute );
	if ( ! $kand ) { wp_send_json_success( array( 'html' => '<div class="mxfv-n"><b>Dazu habe ich nichts gefunden.</b><span>Versuche es mit anderen Worten oder ohne Zeitraum.</span></div>' ) ); }
	$best = mxfv_ki_sortieren( $q, $kand );
	if ( null !== $best ) { mxfv_kc_speichern( $uid, $q, $v, array_map( function ( $i ) use ( $kand ) { return mxfv_ki_key( $kand[ $i ]['item'] ); }, $best ) ); } else { $best = array(); }
	wp_send_json_success( array( 'html' => mxfv_ki_html( $kand, $best, $hits, $v ), 'rest' => max( 0, mxfv_ki_limit() - mxfv_ki_heute( $uid ) ) ) );
} );
function mxfv_fragen_html() {
	$uid = get_current_user_id(); $rest = max( 0, mxfv_ki_limit() - mxfv_ki_heute( $uid ) ); $adm = user_can( $uid, 'manage_options' );
	$st = '<div class="mxfv-st">'; $zk = array_values( mxfv_kc_laden( $uid ) );
	if ( $zk ) { $st .= '<p>Zuletzt gefragt (kostet nicht noch einmal)</p><div class="mxfv-chs">'; foreach ( array_slice( $zk, 0, 6 ) as $x ) { $st .= '<button type="button" class="mxfv-ch mxfv-fch" data-q="' . esc_attr( $x['q'] ) . '">' . esc_html( mb_strimwidth( $x['q'], 0, 70, '…' ) ) . '</button>'; } $st .= '</div>'; }
	$st .= '<p>Zum Beispiel</p><div class="mxfv-chs">';
	foreach ( array( 'Wann ging es mir nach einem Streit schlecht?', 'Was habe ich zuletzt über meine Mutter geschrieben?', 'Welche Träume hatte ich mit Wasser?' ) as $x ) { $st .= '<button type="button" class="mxfv-ch mxfv-fch" data-q="' . esc_attr( $x ) . '">' . esc_html( $x ) . '</button>'; }
	$st .= '</div><p class="mxfv-fh">Die KI versteht deinen ganzen Satz und sortiert die passendsten Einträge nach oben. Dafür werden kurze Ausschnitte deiner Einträge zur Auswertung an die KI gesendet. Sie schreibt keine eigene Antwort, du siehst nur deine eigenen Einträge.' . ( $adm ? '' : ' Heute noch <b class="mxfv-rest">' . (int) $rest . '</b> Fragen.' ) . '</p></div>';
	return '<form class="mxfv-f mxfv-ff" onsubmit="return false"><input type="search" class="mxfv-q mxfv-fq" placeholder="Stell deine Frage als Satz" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="300" aria-label="Frage"><button type="button" class="mxfv-go mxfv-fgo">Fragen</button></form>'
		. '<div class="mxfv-r mxfv-fr" aria-live="polite" style="margin-top:12px">' . $st . '</div>';
}
add_filter( 'mxfv_reiter', function ( $r ) { if ( mxfv_ki_zugang() ) { $r['fragen'] = array( '✨', 'Fragen', 'mxfv_fragen_html' ); } return $r; } );
function mxfv_js_fragen() {
	return '<script>(function(){var ov=document.getElementById("mxfv-ov");if(!ov||ov.getAttribute("data-fr"))return;var q=ov.querySelector(".mxfv-fq");if(!q)return;ov.setAttribute("data-fr","1");var R=ov.querySelector(".mxfv-fr"),go=ov.querySelector(".mxfv-fgo"),start=R.innerHTML,aj=ov.getAttribute("data-aj"),nn=ov.getAttribute("data-n"),busy=0;'
	. 'function run(){var v=q.value.trim();if(busy||v.length<6){if(v.length<6)R.innerHTML=start;return}busy=1;go.disabled=true;R.innerHTML="<p class=\"mxfv-v\">Die KI liest deine Einträge … das dauert ein paar Sekunden.</p>";var f=new FormData();f.append("action","mxfv_frage");f.append("n",nn);f.append("q",v);'
	. 'fetch(aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){busy=0;go.disabled=false;if(!j||!j.success){R.innerHTML="<div class=\"mxfv-n\"><b>"+((j&&j.data)||"Bitte lade die Seite neu.")+"</b></div>";return}R.innerHTML=j.data.html;R.scrollTop=0}).catch(function(){busy=0;go.disabled=false;R.innerHTML="<div class=\"mxfv-n\"><b>Das hat gerade nicht geklappt.</b><span>Bitte versuche es gleich noch einmal.</span></div>"})}'
	. 'go.addEventListener("click",run);q.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();q.blur();run()}});'
	. 'ov.addEventListener("click",function(e){var c=e.target.closest&&e.target.closest(".mxfv-fch");if(c){e.stopPropagation();q.value=c.getAttribute("data-q");run()}},true);})();</script>';
}

// ===========================================================================
// 4) Die Karte (Reiter) und die Kachel
// ===========================================================================
/** Reiter der Karte: Schlüssel => array( Symbol, Name, Funktion die den Inhalt liefert ). Weitere Reiter (z. B. Auswertung) kommen über diesen Filter dazu. */
function mxfv_reiter() { return apply_filters( 'mxfv_reiter', array( 'suche' => array( '🔎', 'Suche', 'mxfv_such_html' ) ) ); }
function mxfv_such_html() {
	$uid = get_current_user_id(); $z = mxfv_liste_meta( $uid, 'mxfv_zuletzt' ); $st = '<div class="mxfv-st">';
	if ( $z ) { $st .= '<p>Zuletzt gesucht</p><div class="mxfv-chs">'; foreach ( array_slice( $z, 0, 6 ) as $x ) { if ( is_string( $x ) ) { $st .= '<button type="button" class="mxfv-ch" data-q="' . esc_attr( $x ) . '">' . esc_html( $x ) . '</button>'; } } $st .= '</div>'; }
	$st .= '<p>Zum Beispiel</p><div class="mxfv-chs">';
	foreach ( array( 'Kopfschmerzen letzte Woche', 'Streit im Oktober', 'Angst Traum' ) as $x ) { $st .= '<button type="button" class="mxfv-ch" data-q="' . esc_attr( $x ) . '">' . esc_html( $x ) . '</button>'; }
	$st .= '</div></div>';
	return '<form class="mxfv-f" onsubmit="return false"><input type="search" class="mxfv-q" placeholder="Wonach suchst du?" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" maxlength="120" aria-label="Suchen"><button type="button" class="mxfv-go">Suchen</button></form>'
		. '<div class="mxfv-fl"><label><span>Bereich</span><select class="mxfv-b">' . mxfv_bereich_optionen( array(), '' ) . '</select></label><label><span>Zeitraum</span><select class="mxfv-z"><option value="">Alle Zeit</option><option value="7">Letzte 7 Tage</option><option value="30">Letzte 30 Tage</option><option value="jahr">Dieses Jahr</option><option value="eigen">Von – bis (alle Einträge)</option></select></label></div>'
		. '<div class="mxfv-dr" hidden><label><span>Von</span><input type="date" class="mxfv-von" max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label><label><span>Bis</span><input type="date" class="mxfv-bis" max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label></div>'
		. '<div class="mxfv-fl"><label><span>Auswertung</span><select class="mxfv-aw"><option value="">Keine</option>' . implode( '', array_map( function ( $k, $v ) { return '<option value="' . $k . '">' . $v . '</option>'; }, array_keys( mxfv_aw_arten() ), mxfv_aw_arten() ) ) . '</select></label><label><span>Vergleich</span><select class="mxfv-vg"><option value="">Ohne Vergleich</option><option value="davor">Mit davor</option><option value="danach">Mit danach</option></select></label></div>'
		. '<div class="mxfv-r" aria-live="polite">' . $st . '</div>';
}
function mxfv_css() {
	$c = MXFV_FARBE;
	return '<style>#mxfv-ov .mxfv-zl{margin:0 0 12px}#mxfv-ov .mxfv-zlb{width:100%;min-height:46px;padding:8px 14px;border-radius:14px;border:2px solid var(--fc);background:var(--fc);color:#fff;font:inherit;font-weight:800;font-size:14.5px;cursor:pointer}#mxfv-ov{--fc:' . $c . ';position:fixed;inset:0;z-index:2147483000;background:rgba(5,3,15,.78);display:flex;align-items:flex-end;justify-content:center;font-family:inherit}#mxfv-ov[hidden]{display:none!important}'
	. '#mxfv-ov .mxfv-c{width:100%;max-width:760px;height:94vh;height:94dvh;display:flex;flex-direction:column;box-sizing:border-box;border-radius:22px 22px 0 0;border:1.5px solid var(--fc);border-bottom:0;background:#120d33;color:#fff;overflow:hidden}'
	. '@media(min-width:700px){#mxfv-ov{align-items:center}#mxfv-ov .mxfv-c{height:min(86vh,860px);border-radius:22px;border-bottom:1.5px solid var(--fc)}}'
	. '#mxfv-ov .mxfv-k{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 14px 13px 18px;background:var(--fc);color:#fff;flex:none}#mxfv-ov .mxfv-k b{display:block;font-size:1.15rem;line-height:1.15;white-space:nowrap}#mxfv-ov .mxfv-k small{display:block;font-size:.8rem;opacity:.95;white-space:nowrap}'
	. '#mxfv-ov .mxfv-cl{flex:none;width:38px;height:38px;border-radius:50%;border:1px solid rgba(255,255,255,.45);background:rgba(255,255,255,.14);color:#fff;font-size:16px;cursor:pointer}'
	. '#mxfv-ov .mxfv-tabs{display:flex;gap:8px;padding:10px 14px 0;flex:none}#mxfv-ov .mxfv-tabs button{flex:1;min-height:40px;border-radius:12px;border:1.5px solid var(--fc);background:rgba(255,255,255,.05);color:#fff;font:700 .95rem/1.1 inherit;cursor:pointer}#mxfv-ov .mxfv-tabs button.on{background:var(--fc)}'
	. '#mxfv-ov .mxfv-p{flex:1;min-height:0;display:flex;flex-direction:column;padding:12px 14px calc(14px + env(safe-area-inset-bottom))}#mxfv-ov .mxfv-p[hidden]{display:none}'
	. '#mxfv-ov form.mxfv-f{display:flex!important;flex-direction:row!important;flex-wrap:nowrap!important;align-items:center!important;gap:8px!important;flex:none;margin:0!important;padding:0!important;width:100%!important;box-sizing:border-box!important}#mxfv-ov form.mxfv-f input.mxfv-q{display:block!important;flex:1 1 0!important;width:100%!important;min-width:0!important;max-width:none!important;box-sizing:border-box!important;height:46px!important;margin:0!important;padding:0 14px!important;border-radius:14px!important;border:1.5px solid var(--fc)!important;background:rgba(255,255,255,.08)!important;color:#fff!important;font-size:16px!important;-webkit-appearance:none;appearance:none}#mxfv-ov .mxfv-q::placeholder{color:#cfc8ea}'
	. '#mxfv-ov form.mxfv-f button.mxfv-go{display:block!important;flex:0 0 auto!important;width:auto!important;min-width:0!important;max-width:96px!important;height:46px!important;margin:0!important;padding:0 14px!important;border-radius:14px!important;border:0!important;background:var(--fc)!important;color:#fff!important;font:800 .9rem/1 inherit!important;cursor:pointer;white-space:nowrap}'
	. '#mxfv-ov .mxfv-fl{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 8px;flex:none}#mxfv-ov .mxfv-fl label{display:flex;flex-direction:column;gap:3px;min-width:0}#mxfv-ov .mxfv-fl span{font-size:.74rem;font-weight:700;color:#e3defa}#mxfv-ov .mxfv-fl select{width:100%;min-width:0;box-sizing:border-box;height:42px;padding:0 8px;border-radius:12px;border:1px solid rgba(255,255,255,.35);background:#1d1650;color:#fff;font-size:15px}'
	. '#mxfv-ov .mxfv-dr{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 8px;flex:none}#mxfv-ov .mxfv-dr[hidden]{display:none}#mxfv-ov .mxfv-dr label{display:flex;flex-direction:column;gap:3px;min-width:0}#mxfv-ov .mxfv-dr span{font-size:.74rem;font-weight:700;color:#e3defa}#mxfv-ov .mxfv-dr input{width:100%;min-width:0;box-sizing:border-box;height:42px;padding:0 8px;border-radius:12px;border:1px solid rgba(255,255,255,.35);background:#1d1650;color:#fff;font-size:15px;color-scheme:dark}'
	. '#mxfv-ov .mxfv-r{flex:1;min-height:0;overflow:auto;-webkit-overflow-scrolling:touch;padding-bottom:6px}'
	. '#mxfv-ov .mxfv-st p{margin:10px 0 6px;font-size:.82rem;font-weight:700;color:#e3defa}#mxfv-ov .mxfv-chs{display:flex;flex-wrap:wrap;gap:8px}'
	. '#mxfv-ov .mxfv-ch{min-height:38px;padding:6px 14px;border-radius:999px;border:1px solid var(--fc);background:rgba(255,255,255,.07);color:#fff;font:600 .9rem/1.2 inherit;cursor:pointer;text-align:left}'
	. '#mxfv-ov .mxfv-v{margin:2px 0 10px;font-size:.8rem;line-height:1.4;color:#e3defa}#mxfv-ov .mxfv-v b{color:#fff}'
	. '#mxfv-ov .mxfv-n{display:flex;flex-direction:column;gap:8px;align-items:flex-start;padding:6px 2px}#mxfv-ov .mxfv-n span{font-size:.9rem;color:#e3defa}'
	. '#mxfv-ov .mxfv-g{margin:0 0 14px;border:1.5px solid var(--dc);border-radius:16px;overflow:hidden;background:color-mix(in srgb,var(--dc) 8%,rgba(255,255,255,.02))}'
	. '#mxfv-ov .mxfv-g h4{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0;padding:9px 12px;background:var(--dc);color:#fff;font-size:.95rem;font-weight:800;line-height:1.2}#mxfv-ov .mxfv-g h4 i{font-style:normal}#mxfv-ov .mxfv-g h4 em{font-style:normal;min-width:24px;padding:1px 8px;border-radius:999px;background:rgba(0,0,0,.25);text-align:center;font-size:.8rem}'
	. '#mxfv-ov .mxfv-l{display:flex;flex-direction:column;gap:8px;padding:10px}#mxfv-ov .mxfv-mz{display:flex;flex-direction:column;gap:8px}#mxfv-ov .mxfv-mz[hidden]{display:none}'
	. '#mxfv-ov .mxfv-i{border:1px solid color-mix(in srgb,var(--dc) 60%,transparent);border-radius:12px;background:color-mix(in srgb,var(--dc) 14%,rgba(255,255,255,.04));overflow:hidden}'
	. '#mxfv-ov .mxfv-i summary{list-style:none;cursor:pointer;display:flex;flex-direction:column;gap:4px;padding:9px 11px}#mxfv-ov .mxfv-i summary::-webkit-details-marker{display:none}'
	. '#mxfv-ov .mxfv-m{display:flex;flex-wrap:wrap;gap:6px;align-items:center}#mxfv-ov .mxfv-d{font-size:.76rem;font-weight:700;color:#f3e2ab}#mxfv-ov .mxfv-t{font-size:.72rem;font-weight:800;padding:1px 8px;border-radius:999px;border:1px solid color-mix(in srgb,var(--dc) 70%,transparent);background:rgba(0,0,0,.2)}'
	. '#mxfv-ov .mxfv-s{font-size:.9rem;line-height:1.4;color:#fff;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}#mxfv-ov .mxfv-i[open] .mxfv-s{display:none}'
	. '#mxfv-ov .mxfv-x{padding:0 11px 8px;font-size:.92rem;line-height:1.5;color:#fff;overflow-wrap:anywhere}#mxfv-ov .mxfv-o{display:inline-block;margin:0 11px 10px;font-size:.82rem;font-weight:700;color:#f3e2ab!important;text-decoration:none!important}'
	. '#mxfv-ov mark{background:rgba(240,200,98,.38);color:#fff;border-radius:3px;padding:0 2px}'
	. '#mxfv-ov .mxfv-mb{margin:0 10px 10px;min-height:40px;border-radius:12px;border:1px dashed var(--dc);background:transparent;color:#fff;font:700 .88rem/1 inherit;cursor:pointer;width:calc(100% - 20px)}'
	. '#mxfv-ov .mxfv-aw .mxfv-l{gap:12px}#mxfv-ov .mxfv-ak{display:flex;flex-direction:column;gap:4px;padding:10px 11px;border:1px solid color-mix(in srgb,var(--dc) 60%,transparent);border-radius:12px;background:color-mix(in srgb,var(--dc) 14%,rgba(255,255,255,.04))}#mxfv-ov .mxfv-ak b{font-size:.95rem}#mxfv-ov .mxfv-ak span{font-size:.86rem;line-height:1.4;color:#e3defa}#mxfv-ov .mxfv-ak i{font-style:normal;font-weight:800;font-size:1rem}#mxfv-ov .mxfv-vgl{color:#f3e2ab!important;font-weight:700}#mxfv-ov .mxfv-bar{display:flex!important;gap:2px;margin-top:2px}#mxfv-ov .mxfv-bar u{flex:1;min-width:3px;height:16px;border-radius:3px;text-decoration:none}#mxfv-ov .mxfv-bd{display:flex!important;justify-content:space-between;font-size:.72rem!important;color:#cfc8ea!important}#mxfv-ov .mxfv-leg{display:flex;flex-direction:column;gap:6px;padding:10px 11px;border:1px dashed color-mix(in srgb,var(--dc) 70%,transparent);border-radius:12px;font-size:.82rem;line-height:1.45;color:#e3defa}#mxfv-ov .mxfv-leg b{color:#fff}#mxfv-ov .mxfv-lgr{display:flex;gap:10px;flex-wrap:wrap}#mxfv-ov .mxfv-lg{display:inline-flex;align-items:center;gap:5px;color:#fff}#mxfv-ov .mxfv-lg u{display:inline-block;width:16px;height:16px;border-radius:4px;text-decoration:none}#mxfv-ov .mxfv-ch2{display:flex!important;flex-wrap:wrap;gap:6px}#mxfv-ov .mxfv-ch2 em{font-style:normal;padding:3px 10px;border-radius:999px;border:1px solid color-mix(in srgb,var(--dc) 70%,transparent);background:rgba(0,0,0,.2);color:#fff}#mxfv-ov .mxfv-ch2 strong{color:#f3e2ab}#mxfv-ov .mxfv-ch2 small{opacity:.8;font-size:.72rem}'
	. '#mxfv-ov .mxfv-fh{margin:14px 0 0!important;font-size:.8rem!important;line-height:1.45;font-weight:400!important;color:#cfc8ea!important}#mxfv-ov .mxfv-fh b{color:#fff}#mxfv-ov .mxfv-fgo:disabled{opacity:.6}'
	. 'html.mxfv-an,html.mxfv-an body{overflow:hidden!important}</style>';
}
function mxfv_js() {
	return '<script>(function(){if(window.mxfvInit)return;window.mxfvInit=1;var ov=document.getElementById("mxfv-ov");if(!ov)return;var q=ov.querySelector(".mxfv-q"),sb=ov.querySelector(".mxfv-b"),sz=ov.querySelector(".mxfv-z"),vi=ov.querySelector(".mxfv-von"),bi=ov.querySelector(".mxfv-bis"),dr=ov.querySelector(".mxfv-dr"),aw=ov.querySelector(".mxfv-aw"),vg=ov.querySelector(".mxfv-vg"),R=ov.querySelector(".mxfv-r"),go=ov.querySelector(".mxfv-go");var start=R?R.innerHTML:"",tm=0,ac=null,gemerkt="";var aj=ov.getAttribute("data-aj"),nn=ov.getAttribute("data-n");'
	. 'function post(a,d,cb){var f=new FormData();f.append("action",a);f.append("n",nn);for(var k in d){f.append(k,d[k])}var o={method:"POST",body:f,credentials:"same-origin"};if(window.AbortController){if(ac&&a==="mxfv_suche")ac.abort();if(a==="mxfv_suche"){ac=new AbortController();o.signal=ac.signal}}fetch(aj,o).then(function(r){return r.json()}).then(cb).catch(function(e){if(e&&e.name==="AbortError")return;if(a==="mxfv_suche"&&R)R.innerHTML="<div class=\"mxfv-n\"><b>Die Suche ist gerade nicht erreichbar.</b><span>Bitte versuche es gleich noch einmal.</span></div>"})}'
	. 'function run(){if(!q)return;var v=q.value.trim();if(v.length<2&&!sz.value&&!(aw&&aw.value)){if(ac)ac.abort();R.innerHTML=start;return}R.innerHTML="<p class=\"mxfv-v\">Ich suche …</p>";post("mxfv_suche",{q:v,b:sb.value,z:sz.value,von:vi?vi.value:"",bis:bi?bi.value:"",aw:aw?aw.value:"",vg:vg?vg.value:""},function(j){if(!j||!j.success){R.innerHTML="<div class=\"mxfv-n\"><b>Bitte lade die Seite neu.</b></div>";return}if(j.data.opt)sb.innerHTML=j.data.opt;R.innerHTML=j.data.leer?start:j.data.html;R.scrollTop=0})}'
	. 'function later(){clearTimeout(tm);tm=setTimeout(run,380)}'
	. 'function open(b){if(ov.parentNode!==document.body)document.body.appendChild(ov);ov.hidden=false;if(b&&sb){sb.value=b;if(q.value.trim()||sz.value)run()}document.documentElement.classList.add("mxfv-an");try{if(q)q.focus()}catch(e){}}'
	. 'function close(){ov.hidden=true;document.documentElement.classList.remove("mxfv-an");try{var u=new URL(location.href);if(u.searchParams.has("finden")){u.searchParams.delete("finden");history.replaceState(null,"",u.toString())}}catch(e){}}'
	. 'document.addEventListener("click",function(e){var t=e.target.closest&&e.target.closest("a[data-mxfv]");if(t){e.preventDefault();open(t.getAttribute("data-mxfv-b")||"");return}},true);'
	. 'ov.addEventListener("click",function(e){var x=e.target;var zl=x.closest&&x.closest(".mxfv-zlb");if(zl){var ids=[],sn={};zl.parentNode.parentNode.querySelectorAll("a.mxfv-o").forEach(function(a){var m=/sid=(\\d+)/.exec(a.getAttribute("href")||"");if(m&&!sn[m[1]]){sn[m[1]]=1;ids.push(parseInt(m[1],10))}});if(ids.length&&window.mxnnZeige){close();window.mxnnZeige(ids)}return}if(x===ov||(x.closest&&x.closest(".mxfv-cl"))){close();return}var c=x.closest&&x.closest(".mxfv-ch");if(c){q.value=c.getAttribute("data-q");sb.value="";run();return}var m=x.closest&&x.closest(".mxfv-mb");if(m){var z=m.parentNode.querySelector(".mxfv-mz");if(z)z.hidden=false;m.remove();return}var g=x.closest&&x.closest(".mxfv-go:not(.mxfv-fgo)");if(g){clearTimeout(tm);run();return}var tb=x.closest&&x.closest(".mxfv-tabs button");if(tb){var k=tb.getAttribute("data-t");[].forEach.call(ov.querySelectorAll(".mxfv-tabs button"),function(b){b.classList.toggle("on",b===tb)});[].forEach.call(ov.querySelectorAll(".mxfv-p"),function(p){p.hidden=p.getAttribute("data-t")!==k})}});'
	. 'ov.addEventListener("toggle",function(e){var d=e.target;if(d&&d.classList&&d.classList.contains("mxfv-i")&&d.open){var v=q.value.trim();if(v&&v!==gemerkt){gemerkt=v;post("mxfv_merk",{q:v},function(){})}}},true);'
	. 'if(q){q.addEventListener("input",later);q.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();clearTimeout(tm);run();q.blur()}})}if(sb)sb.addEventListener("change",run);if(sz)sz.addEventListener("change",function(){if(dr)dr.hidden=sz.value!=="eigen";run()});if(aw)aw.addEventListener("change",run);if(vg)vg.addEventListener("change",run);if(vi)vi.addEventListener("change",run);if(bi)bi.addEventListener("change",run);'
	. 'document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!ov.hidden)close()});'
	. 'try{new MutationObserver(function(){if(window.mxnnZeige)ov.querySelectorAll(".mxfv-zl[hidden]").forEach(function(b){b.hidden=false})}).observe(ov,{childList:true,subtree:true})}catch(e){}'
	. 'if(/[?&]finden=1/.test(location.search)){if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",open);else open()}'
	. '})();</script>';
}
/** Die Karte (nur einmal pro Seite) */
function mxfv_karte() {
	static $da = false; if ( $da || ! is_user_logged_in() || ! function_exists( 'mxco_url' ) ) { return ''; } $da = true;
	$re = mxfv_reiter(); $tabs = ''; $pan = ''; $i = 0;
	foreach ( $re as $k => $r ) {
		$inhalt = is_callable( $r[2] ) ? (string) call_user_func( $r[2] ) : '';
		$pan .= '<div class="mxfv-p" data-t="' . esc_attr( $k ) . '"' . ( $i ? ' hidden' : '' ) . '>' . $inhalt . '</div>';
		$tabs .= '<button type="button" data-t="' . esc_attr( $k ) . '"' . ( $i ? '' : ' class="on"' ) . '>' . $r[0] . ' ' . esc_html( $r[1] ) . '</button>'; $i++;
	}
	return mxfv_css() . '<div id="mxfv-ov" hidden data-aj="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxfv' ) ) . '"><div class="mxfv-c" role="dialog" aria-label="Finden &amp; Verstehen"><div class="mxfv-k"><div><b>Finden &amp; Verstehen</b><small>Archiv &amp; Auswertung</small></div><button type="button" class="mxfv-cl" aria-label="Schließen">&#10005;</button></div>'
		. ( count( $re ) > 1 ? '<div class="mxfv-tabs">' . $tabs . '</div>' : '' ) . $pan . '</div></div>' . mxfv_js() . ( isset( $re['fragen'] ) ? mxfv_js_fragen() : '' );
}
/** Die Kachel für die Startseite (gleicher Aufbau wie die anderen Kacheln der Gruppe) */
function mxfv_kachel_link() { return function_exists( 'mxco_url' ) ? mxco_url( array( 'finden' => 1 ) ) : '#'; }
// Auf allen anderen BaseCamp-Seiten (zum Beispiel aus dem „Mehr“-Fenster der App) öffnet ?finden=1 dieselbe Karte
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() || empty( $_GET['finden'] ) || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() ) { return; }
	echo mxfv_karte(); // phpcs:ignore WordPress.Security.EscapeOutput
}, 20 );
