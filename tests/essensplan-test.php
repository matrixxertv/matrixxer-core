<?php
/**
 * Feste Prüfung für den Essensplan (includes/essensplan.php, data/essensplan.php): Merkmale der Lebensmittel, Rechner, Anzeige, Speichern.
 * Aufruf: php tests/essensplan-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
foreach ( array( 'current_time' => function ( $t ) { return 1794300000; }, 'user_can' => function () { return true; }, 'sanitize_textarea_field' => function ( $s ) { return trim( strip_tags( (string) $s ) ); }, 'esc_js' => function ( $s ) { return $s; }, 'number_format_i18n' => function ( $n, $d = 0 ) { return number_format( $n, $d, ',', '.' ); }, 'esc_textarea' => function ( $s ) { return htmlspecialchars( (string) $s ); } ) as $fn => $cb ) {
	if ( ! function_exists( $fn ) ) { eval( 'function ' . $fn . '( ...$a ) { return call_user_func_array( $GLOBALS["MXT_FN"]["' . $fn . '"], $a ); }' ); $GLOBALS['MXT_FN'][ $fn ] = $cb; }
}
// Ersatz für die KI: gibt zurück, was der Test vorgibt, und merkt sich, was gefragt wurde
$GLOBALS['MXT_KI'] = array( 'antwort' => '', 'rufe' => array() );
function mxw_claude( $system, $messages, $max = 1400, $tag = 'wissen' ) { $GLOBALS['MXT_KI']['rufe'][] = array( $system, $messages, $tag ); return false === $GLOBALS['MXT_KI']['antwort'] ? array( false, 'Gerade nicht erreichbar.' ) : array( true, $GLOBALS['MXT_KI']['antwort'] ); }
require_once dirname( __DIR__ ) . '/modules/75-tagebuch-privat.php';
$f = array(); $n = 0;
$ok = function ( $b, $t ) use ( &$f, &$n ) { $n++; if ( ! $b ) { $f[] = $t; } };
$a = mxlm_alle(); $mk = mxep_merkmale(); $ein = mxlm_einheiten(); $meiden = mxep_meiden();

// 1. Merkmale: jedes Lebensmittel gibt es, Rolle, Mahlzeiten, Menge, Einheit und Allergene sind gültig
$ok( count( $mk ) >= 150, 'Zu wenige Lebensmittel mit Merkmalen: ' . count( $mk ) );
foreach ( $mk as $id => $roh ) {
	$m = mxep_merkmal( $id );
	$ok( isset( $a[ $id ] ), "Merkmal für unbekanntes Lebensmittel: $id" );
	if ( ! isset( $a[ $id ] ) ) { continue; }
	$ok( 5 === substr_count( $roh, '|' ) && 1 === strlen( $m['r'] ) && false !== strpos( 'pgoknfzdw', $m['r'] ), "$id: Rolle oder Aufbau falsch" );
	$ok( '' !== $m['ma'] && '' === trim( $m['ma'], 'fmas' ), "$id: Mahlzeiten falsch" );
	$ok( $m['m'] > 0 && isset( $ein[ $m['e'] ] ) && ( in_array( $m['e'], array( 'g', 'ml', 'el', 'tl', 'st', 'po' ), true ) || isset( mxlm_alle()[ $id ][3][ $m['e'] ] ) ), "$id: Einheit {$m['e']} gibt es bei diesem Lebensmittel nicht" );
	$g = mxlm_gramm( $id, $m['m'], $m['e'] ); $ok( $g >= 5 && $g <= 400, "$id: Portion von $g g ist unplausibel" );
	$ok( '' === trim( $m['her'], 'fime' ), "$id: Herkunft falsch" );
	foreach ( $m['al'] as $al ) { $ok( isset( $meiden[ $al ] ), "$id: unbekanntes Allergen $al" ); }
	$ok( 'xu' !== $a[ $id ][2], "$id: ungesunde Kohlenhydrate gehören nicht in den Plan" );
	foreach ( mxep_faktoren( $m ) as $x ) { $mm = $m['m'] * $x; $ok( in_array( $m['e'], array( 'g', 'ml' ), true ) || abs( $mm * 2 - round( $mm * 2 ) ) < 0.001, "$id: Menge $mm lässt sich bei den Mahlzeiten nicht eintragen" ); }
}
// Stichproben: was tierisch ist und was Allergene hat, muss gekennzeichnet sein
foreach ( array( 'lachs' => 'fi', 'garnelen' => 'kr', 'ei' => 'ei', 'ruehrei' => 'mi', 'joghurt_natur' => 'la', 'gouda' => 'mi', 'butter' => 'mi', 'mandeln' => 'nu', 'erdnuesse' => 'er', 'tofu' => 'so', 'tahin' => 'se', 'hummus' => 'se', 'haferflocken' => 'gl', 'vollkornbrot' => 'gl', 'bulgur_gekocht' => 'gl', 'staudensellerie' => 'sl', 'sauerkraut' => 'hi', 'speck' => 'sw', 'rinderleber' => 'le', 'kimchi' => 'fi', 'rapsoel' => 'oe', 'kokosoel' => 'oe', 'leinoel' => 'oe' ) as $id => $al ) {
	$ok( in_array( $al, mxep_merkmal( $id )['al'], true ), "$id muss als $al gekennzeichnet sein" );
}
foreach ( $mk as $id => $roh ) {
	$m = mxep_merkmal( $id ); $nm = $id;
	if ( preg_match( '/lachs|forelle|kabeljau|hering|makrele|thunfisch|sardinen/', $nm ) ) { $ok( 'i' === $m['her'] && in_array( 'fi', $m['al'], true ), "$id: Fisch nicht gekennzeichnet" ); }
	if ( preg_match( '/haehnchen|pute|rind|schwein|lamm|ente|speck|schinken/', $nm ) ) { $ok( 'f' === $m['her'], "$id: Fleisch nicht gekennzeichnet" ); }
	if ( preg_match( '/milch$|joghurt|quark|kaese|gouda|emmentaler|cheddar|mozzarella|feta|parmesan|camembert|butter|sahne/', $nm ) && ! preg_match( '/kokos|erdnuss/', $nm ) ) { $ok( false !== strpos( $m['her'], 'm' ) && in_array( 'mi', $m['al'], true ), "$id: Milch nicht gekennzeichnet" ); }
	if ( preg_match( '/nuesse|mandeln|cashew|pistazien|macadamia/', $nm ) && ! preg_match( '/erdnu|kokos/', $nm ) ) { $ok( in_array( 'nu', $m['al'], true ), "$id: Nüsse nicht gekennzeichnet" ); }
}

// 2. Rechner: für jede Ernährungsform entsteht ein Tag, der die Vorgaben einhält
$person = function ( $bd, $ep = array() ) { $s = mxtb_set(); $s['bd'] = mxlm_bd( array( 'bd' => $bd ) ); $s['ep'] = mxep_pref( array( 'ep' => $ep ) ); return $s; };
$ids = function ( $p ) { $o = array(); foreach ( $p['sl'] as $x ) { if ( '' !== $x[3] ) { $o[] = $x[3]; } } return $o; };
foreach ( array_keys( mxlm_formen() ) as $form ) {
	foreach ( array( 3, 77, 4711 ) as $seed ) {
		$s = $person( array( 'form' => $form ) ); $p = mxep_bauen( $s, $seed ); $Z = mxep_ziele( $s ); $t = mxep_summe( $p ); $l = $ids( $p ); $nm = "$form/$seed";
		$ok( count( $l ) >= 6 && count( $l ) <= 21 && count( $l ) === count( array_unique( $l ) ), "$nm: Zahl der Lebensmittel unplausibel oder doppelt (" . count( $l ) . ')' );
		$ok( abs( $t['en'] - $Z['en'] ) <= 0.09 * $Z['en'], "$nm: Kalorien daneben (" . round( $t['en'] ) . ' statt ' . round( $Z['en'] ) . ')' );
		$ok( $t['khn'] <= $Z['kh'] + 1.5, "$nm: zu viele Kohlenhydrate (" . round( $t['khn'], 1 ) . ' statt höchstens ' . $Z['kh'] . ')' );
		$ok( $t['pr'] >= ( 'vegan' === $form ? 0.75 : 0.95 ) * $Z['pr'] && $t['pr'] <= 1.12 * $Z['pro'], "$nm: Eiweiß daneben (" . round( $t['pr'] ) . ', Ziel ' . $Z['pr'] . ' bis ' . $Z['pro'] . ')' );
		foreach ( $Z['z'] as $k => $z ) { $ok( $z['max'] <= 0 || $t[ $k ] <= $z['max'] * 1.001, "$nm: {$z['n']} über der Grenze (" . round( $t[ $k ] ) . ' > ' . $z['max'] . ')' ); }
		$fam = array(); foreach ( $l as $id ) { $m = mxep_merkmal( $id ); if ( '' !== $m['fam'] ) { $ok( ! isset( $fam[ $m['fam'] ] ), "$nm: Familie {$m['fam']} doppelt" ); $fam[ $m['fam'] ] = 1; } }
		foreach ( $p['sl'] as $x ) { if ( '' !== $x[3] ) { $m = mxep_merkmal( $x[3] ); $ok( false !== strpos( $x[1], $m['r'] ) && false !== strpos( $m['ma'], 'fmas'[ $x[0] ] ), "$nm: {$x[3]} steht an der falschen Stelle" ); } }
		foreach ( $l as $id ) {
			$m = mxep_merkmal( $id );
			if ( 'vegan' === $form ) { $ok( '' === $m['her'], "$nm: $id ist nicht vegan" ); }
			if ( 'vegetarisch' === $form ) { $ok( false === strpbrk( $m['her'], 'fi' ), "$nm: $id ist nicht vegetarisch" ); }
			if ( 'carnivore' === $form ) { $ok( '' !== $m['her'], "$nm: $id ist pflanzlich" ); }
		}
		if ( in_array( $form, array( 'normal', 'lowcarb' ), true ) ) { $o = 0; $nn = 0; foreach ( $Z['z'] as $k => $z ) { $nn++; if ( $t[ $k ] >= 0.995 * $z['min'] ) { $o++; } } $ok( $o >= $nn - 8, "$nm: Werte nach Berg nur $o von $nn gedeckt" ); }
	}
}
$s = $person( array( 'form' => 'normal' ) ); $ok( $ids( mxep_bauen( $s, 5 ) ) === $ids( mxep_bauen( $s, 5 ) ) && $ids( mxep_bauen( $s, 5 ) ) !== $ids( mxep_bauen( $s, 6 ) ), 'Gleiche Zahl muss denselben Plan geben, eine andere einen anderen' );
// Eigener Bedarf: kleine Person, wenig Kalorien
$s = $person( array( 'g' => 'w', 'alter' => 43, 'kg' => 48, 'cm' => 160, 'akt' => 2, 'form' => 'lowcarb' ) ); $Z = mxep_ziele( $s ); $t = mxep_summe( mxep_bauen( $s, 9 ) );
$ok( $Z['en'] < 1700 && abs( $t['en'] - $Z['en'] ) <= 0.09 * $Z['en'] && $t['khn'] <= 51.5, 'Plan für kleine Person passt nicht (' . round( $t['en'] ) . ' kcal)' );
$ok( 15.0 === mxep_ziele( $s )['z']['fe']['min'] && 500.0 === mxep_ziele( $s )['z']['bz']['min'] && 200.0 === mxep_ziele( $s )['z']['vc']['min'] && 4700.0 === mxep_ziele( $s )['z']['kl']['min'] && ! isset( mxep_ziele( $s )['z']['fe']['dge'] ), 'Werte nach Berg je Person stimmen nicht' );
$ok( ! isset( mxep_ziele( $s )['z']['na'] ) && isset( mxep_ziele( $s )['z']['bz'] ) && ! isset( mxep_ziele( $person( array( 'form' => 'carnivore' ) ) )['z']['bs'] ), 'Natrium zählt nicht mit, Ballaststoffe bei Carnivore nicht' );

// 3. Allergien und Vorlieben
$alle = array_keys( $meiden );
foreach ( $alle as $al ) {
	$s = $person( array( 'form' => 'normal' ), array( 'al' => array( $al ) ) );
	foreach ( array( 1, 2, 3 ) as $seed ) { foreach ( $ids( mxep_bauen( $s, $seed ) ) as $id ) { $ok( ! in_array( $al, mxep_merkmal( $id )['al'], true ), "Trotz „{$meiden[ $al ]}“ steht $id im Plan" ); } }
}
$s = $person( array( 'form' => 'normal' ), array( 'al' => array( 'gl', 'mi', 'la', 'ei', 'nu', 'er', 'so', 'fi', 'kr', 'hi' ) ) ); $p = mxep_bauen( $s, 8 ); $t = mxep_summe( $p );
$ok( count( $ids( $p ) ) >= 6 && $t['en'] > 1700, 'Mit vielen Allergien entsteht kein brauchbarer Plan' );
foreach ( $ids( $p ) as $id ) { $ok( ! array_intersect( mxep_merkmal( $id )['al'], array( 'gl', 'mi', 'la', 'ei', 'nu', 'er', 'so', 'fi', 'kr', 'hi' ) ), "Viele Allergien: $id passt nicht" ); }
$s = $person( array( 'form' => 'normal' ), array( 'nein' => array( 'makrele', 'brokkoli', 'schweinefilet', 'ei' ), 'ja' => array( 'lachs', 'spinat', 'makrele', 'gibtsnicht' ) ) ); $pf = mxep_pref( $s );
$ok( array( 'lachs', 'spinat' ) === $pf['ja'] && 4 === count( $pf['nein'] ), 'Vorlieben werden nicht sauber gelesen' );
$drin = 0; foreach ( array( 1, 2, 3, 4 ) as $seed ) { $l = $ids( mxep_bauen( $s, $seed ) ); $ok( ! array_intersect( $l, $pf['nein'] ), 'Etwas aus „Mag ich nicht“ steht im Plan' ); if ( in_array( 'lachs', $l, true ) || in_array( 'spinat', $l, true ) ) { $drin++; } }
$ok( 4 === $drin, "Lieblings-Lebensmittel kommen zu selten vor ($drin von 4)" );
$ok( ! in_array( 'rinderleber', array_keys( mxep_kandidaten( $person( array( 'form' => 'normal', 'pf' => 'sw' ) ) ) ), true ) && isset( mxep_kandidaten( $person( array( 'form' => 'normal' ) ) )['rinderleber'] ), 'Leber in Schwangerschaft und Stillzeit nicht gesperrt' );

// 3b. Lebensmittel-Gruppen: „Davon gern mehr“ und „Davon nur wenig“
foreach ( $mk as $id => $roh ) { $gk = mxep_gruppe( mxep_merkmal( $id ) ); $ok( '' === $gk || isset( mxep_gruppen()[ $gk ] ), "$id: unbekannte Gruppe $gk" ); }
foreach ( array( 'lachs' => 'fi', 'garnelen' => 'fi', 'rindersteak' => 'fl', 'speck' => 'fl', 'rinderleber' => 'fl', 'ei' => 'ei', 'omelett' => 'ei', 'gouda' => 'mi', 'joghurt_natur' => 'mi', 'butter' => '', 'kimchi' => 'ge', 'brokkoli' => 'ge', 'apfel' => 'ob', 'mandeln' => 'nu', 'linsen_gekocht' => 'hu', 'kidneybohnen' => 'hu', 'tofu' => 'so', 'edamame' => 'so', 'reis_gekocht' => 'gt', 'vollkornbrot' => 'gt', 'haferflocken' => 'gt', 'kartoffeln_gekocht' => 'ka', 'suesskartoffel' => 'ka', 'olivenoel' => '', 'petersilie' => '' ) as $id => $gk ) {
	$ok( $gk === mxep_gruppe( mxep_merkmal( $id ) ), "$id gehört in Gruppe „{$gk}“, nicht „" . mxep_gruppe( mxep_merkmal( $id ) ) . '“' );
}
$pf = mxep_pref( array( 'ep' => array( 'mehr' => array( 'fl', 'gt', 'quatsch' ), 'wenig' => array( 'gt', 'ka' ) ) ) ); $ok( array( 'fl' ) === $pf['mehr'] && array( 'gt', 'ka' ) === $pf['wenig'], 'Gruppen werden nicht sauber gelesen (eine Gruppe kann nicht mehr und wenig zugleich sein)' );
$zaehle = function ( $s, $gruppen ) use ( $ids ) { $n = 0; foreach ( array( 1, 2, 3, 4, 5, 6 ) as $seed ) { foreach ( $ids( mxep_bauen( $s, $seed ) ) as $id ) { if ( in_array( mxep_gruppe( mxep_merkmal( $id ) ), $gruppen, true ) ) { $n++; } } } return $n; };
$s0 = $person( array( 'form' => 'normal' ) ); $s1 = $person( array( 'form' => 'normal' ), array( 'wenig' => array( 'gt', 'ka', 'hu' ) ) ); $s2 = $person( array( 'form' => 'normal' ), array( 'mehr' => array( 'fl', 'fi', 'ei' ), 'wenig' => array( 'gt', 'ka', 'hu' ) ) );
$g0 = $zaehle( $s0, array( 'gt', 'ka', 'hu' ) ); $g1 = $zaehle( $s1, array( 'gt', 'ka', 'hu' ) ); $ok( $g0 >= 6 && $g1 <= 4 && $g1 * 3 <= $g0, "„Nur wenig“ wirkt nicht: Getreide, Kartoffeln, Hülsenfrüchte $g0 mal ohne und $g1 mal mit Wunsch" );
$t0 = $zaehle( $s0, array( 'fl', 'fi', 'ei' ) ); $t2 = $zaehle( $s2, array( 'fl', 'fi', 'ei' ) ); $ok( $t2 > $t0, "„Gern mehr“ wirkt nicht: Tierisches $t0 mal ohne und $t2 mal mit Wunsch" );
foreach ( array( 1, 2, 3 ) as $seed ) { $p = mxep_bauen( $s2, $seed ); $Z = mxep_ziele( $s2 ); $t = mxep_summe( $p ); $ok( abs( $t['en'] - $Z['en'] ) <= 0.09 * $Z['en'] && $t['khn'] <= $Z['kh'] + 1.5 && $t['pr'] <= 1.12 * $Z['pro'], "Mit Gruppen-Wünschen passt der Tag nicht mehr ($seed)" ); }
foreach ( $ids( mxep_bauen( $person( array( 'form' => 'normal' ), array( 'wenig' => array( 'ge' ) ) ), 3 ) ) as $id ) { $k = mxep_kandidaten( $person( array( 'form' => 'normal' ), array( 'wenig' => array( 'ge' ) ) ) )[ $id ]; $ok( $k['gw'] >= 0 || max( mxep_faktoren( $k ) ) <= 1, "$id: von „nur wenig“ gibt es mehr als die übliche Portion" ); }

// 3c. Pflanzenöle und „Nur selten“
$ok( ! in_array( 'oe', mxep_merkmal( 'olivenoel' )['al'], true ) && isset( $meiden['oe'] ), 'Olivenöl darf nicht zu den abwählbaren Pflanzenölen zählen' );
$so = $person( array( 'form' => 'lowcarb' ), array( 'al' => array( 'oe' ), 'selten' => array( 'olivenoel' ), 'nein' => array( 'butter' ), 'ja' => array( 'olivenoel', 'lachs' ) ) ); $pf = mxep_pref( $so );
$ok( array( 'olivenoel' ) === $pf['selten'] && array( 'lachs' ) === $pf['ja'], '„Nur selten“ wird nicht sauber gelesen (selten geht vor besonders)' );
$oel = 0; $oliv = 0; foreach ( array( 1, 2, 3, 4, 5, 6, 7, 8 ) as $seed ) { $l = $ids( mxep_bauen( $so, $seed ) ); if ( array_intersect( $l, array( 'rapsoel', 'kokosoel', 'leinoel' ) ) ) { $oel++; } if ( in_array( 'olivenoel', $l, true ) ) { $oliv++; } }
$sn = $person( array( 'form' => 'lowcarb' ), array( 'al' => array( 'oe' ), 'nein' => array( 'butter' ) ) ); $oliv0 = 0; foreach ( array( 1, 2, 3, 4, 5, 6, 7, 8 ) as $seed ) { if ( in_array( 'olivenoel', $ids( mxep_bauen( $sn, $seed ) ), true ) ) { $oliv0++; } }
$ok( 0 === $oel && $oliv < $oliv0 && $oliv <= 3, "Öle: andere Pflanzenöle $oel mal, Olivenöl $oliv mal mit „Nur selten“ und $oliv0 mal ohne" );
$ok( max( mxep_faktoren( mxep_kandidaten( $so )['olivenoel'] ) ) <= 1, 'Von „Nur selten“ gibt es mehr als die übliche Portion' );

// 3d. „Sag es in deinen Worten“: Antwort der KI prüfen, Vorschau, Übernehmen
$v = mxep_ki_sauber( array( 'form' => 'lowcarb', 'al' => array( 'oe', 'unsinn', array( 'x' ) ), 'mehr' => array( 'fl', 'fi', 'ei', 'gt' ), 'wenig' => array( 'gt', 'ka' ), 'nein' => array( 'rosenkohl', 'Rosenkohl', 'gibtsnicht' ), 'selten' => 'olivenoel', 'ja' => array( 'lachs', 'rosenkohl' ), 'offen' => array( 'abends keine <b>Kohlenhydrate</b>', '', array( 'x' ), str_repeat( 'a', 400 ) ), 'fremd' => 'x' ) );
$ok( 'lowcarb' === $v['form'] && array( 'oe' ) === $v['al'] && array( 'fl', 'fi', 'ei' ) === $v['mehr'] && array( 'gt', 'ka' ) === $v['wenig'] && array( 'rosenkohl' ) === $v['nein'] && array( 'olivenoel' ) === $v['selten'] && array( 'lachs' ) === $v['ja'] && 2 === count( $v['offen'] ) && 'abends keine Kohlenhydrate' === $v['offen'][0] && 160 === mb_strlen( $v['offen'][1] ) && ! isset( $v['fremd'] ), 'Antwort der KI wird nicht sauber zurechtgestutzt: ' . json_encode( $v ) );
$ok( '' === mxep_ki_sauber( array( 'form' => 'paleo' ) )['form'] && array() === mxep_ki_sauber( 'kaputt' )['al'], 'Unsinnige Antwort der KI wird nicht abgefangen' );
$alt = mxep_pref( array( 'ep' => array( 'al' => array( 'gl' ), 'mehr' => array( 'gt', 'ob' ), 'wenig' => array( 'fl' ), 'nein' => array( 'lachs', 'tofu' ), 'ja' => array( 'rosenkohl', 'spinat' ), 'selten' => array( 'butter' ) ) ) ); $mi = mxep_ki_mischen( $alt, $v );
$ok( array( 'gl', 'oe' ) === $mi['al'] && array( 'fl', 'fi', 'ei', 'ob' ) === $mi['mehr'] && array( 'gt', 'ka' ) === $mi['wenig'] && array( 'tofu', 'rosenkohl' ) === $mi['nein'] && array( 'butter', 'olivenoel' ) === $mi['selten'] && array( 'spinat', 'lachs' ) === $mi['ja'], 'Mischen: Neues muss ergänzen und bei Widerspruch gewinnen: ' . json_encode( $mi ) );
$sk = mxtb_set(); $sk['an'] = array_values( array_unique( array_merge( (array) $sk['an'], array( 'ernaehrung', 'mittel' ) ) ) ); $sk['bd'] = mxlm_bd( array( 'bd' => array( 'form' => 'normal' ) ) ); $sk['ep'] = mxep_pref( array( 'ep' => array( 'al' => array( 'gl' ), 'nein' => array( 'tofu' ) ) ) ); update_user_meta( 1, 'mxtb_s', $sk );
$kcall = function ( $post ) { $_POST = $post; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxep'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { return $e->payload['data']; } } return null; };
$GLOBALS['MXT_KI']['antwort'] = 'Gern! {"form":"lowcarb","al":["oe","gl"],"mehr":["fl","fi","ei","mi"],"wenig":["gt"],"nein":["rosenkohl","tofu"],"selten":["olivenoel"],"ja":[],"offen":["abends keine Kohlenhydrate","nur zwei Mahlzeiten am Tag"]} Viel Erfolg.';
$r = $kcall( array( 'op' => 'ki', 'text' => 'Low Carb, vor allem Tierisches, wenig Getreide und Reis, keine Pflanzenöle, höchstens mal Olivenöl, kein Rosenkohl, abends keine Kohlenhydrate, nur zwei Mahlzeiten' ) ); $kv = $r['kiv'] ?? '';
$ruf = end( $GLOBALS['MXT_KI']['rufe'] );
$ok( 'lebensmittel' === $ruf[2] && false !== strpos( $ruf[0], 'olivenoel = Olivenöl' ) && false !== strpos( $ruf[0], 'oe = Pflanzenöle (außer Olivenöl)' ) && false !== strpos( $ruf[0], 'gt = Getreide und Reis' ) && false !== strpos( $ruf[0], 'lowcarb = Low Carb' ) && false !== strpos( $ruf[1][0]['content'], 'höchstens mal Olivenöl' ) && false === strpos( $ruf[0], 'zucker = ' ), 'Anweisung an die KI enthält nicht die erlaubten Schlüssel' );
$ok( false !== strpos( $kv, 'Das habe ich verstanden' ) && false !== strpos( $kv, '<b class="f">Low Carb</b>' ) && false !== strpos( $kv, '<b class="r">Pflanzenöle (außer Olivenöl)</b>' ) && false === strpos( $kv, '<b class="r">Gluten</b>' ) && false === strpos( $kv, '>Tofu<' ) && false !== strpos( $kv, '<b class="g">Fleisch</b>' ) && false !== strpos( $kv, '<b class="o">Getreide und Reis</b>' ) && false !== strpos( $kv, '<b class="r">Rosenkohl</b>' ) && false !== strpos( $kv, '<b class="o">Olivenöl</b>' ), 'Vorschau zeigt nicht genau das Neue' );
$ok( false !== strpos( $kv, 'Dafür gibt es keinen Bereich' ) && false !== strpos( $kv, '<li>abends keine Kohlenhydrate</li>' ) && false !== strpos( $kv, '<li>nur zwei Mahlzeiten am Tag</li>' ) && false !== strpos( $kv, 'class="mxep-kok"' ) && false !== strpos( $kv, 'Verwerfen' ), 'Vorschau: nicht Einordenbares oder Knöpfe fehlen' );
$ok( array( 'gl' ) === mxep_pref( mxtb_set() )['al'] && 'normal' === mxlm_bd( mxtb_set() )['form'], 'Die Vorschau darf noch nichts speichern' );
preg_match( '/class="mxep-kok" data-v="([^"]*)"/', $kv, $dv ); $r = $kcall( array( 'op' => 'ki_ok', 'v' => html_entity_decode( $dv[1] ?? '', ENT_QUOTES ) ) ); $pf = mxep_pref( mxtb_set() );
$ok( ! empty( $r['ok'] ) && 'lowcarb' === $r['form'] && array( 'gl', 'oe' ) === $pf['al'] && array( 'fl', 'fi', 'ei', 'mi' ) === $pf['mehr'] && array( 'gt' ) === $pf['wenig'] && array( 'tofu', 'rosenkohl' ) === $pf['nein'] && array( 'olivenoel' ) === $pf['selten'] && false !== strpos( $r['pf'], 'class="mxep-chip" data-id="olivenoel"' ), 'Übernehmen speichert nicht richtig: ' . json_encode( $pf ) );
$r = $kcall( array( 'op' => 'ki_ok', 'v' => '{"al":["hi","boese"],"nein":["<script>"],"form":"hack"}' ) ); $pf = mxep_pref( mxtb_set() ); $ok( array( 'gl', 'hi', 'oe' ) === $pf['al'] && '' === $r['form'] && 2 === count( $pf['nein'] ), 'Übernehmen prüft die Daten aus dem Browser nicht noch einmal' );
$GLOBALS['MXT_KI']['antwort'] = '{"form":"","al":["gl"],"mehr":[],"wenig":[],"nein":[],"selten":[],"ja":[],"offen":[]}'; $kv = $kcall( array( 'op' => 'ki', 'text' => 'kein Gluten' ) )['kiv'];
$ok( false !== strpos( $kv, 'steht alles schon in deinen Einstellungen' ) && false !== strpos( $kv, '<b class="da">✓ Gluten</b>' ) && false === strpos( $kv, 'mxep-kok' ) && false !== strpos( $kv, 'Schließen' ), 'Ohne Neues darf es nichts zu übernehmen geben, schon Eingestelltes steht mit Haken da' );
$GLOBALS['MXT_KI']['antwort'] = '{"form":"","al":[],"mehr":[],"wenig":[],"nein":[],"selten":[],"ja":[],"offen":["erst ab 12 Uhr essen"]}'; $kv = $kcall( array( 'op' => 'ki', 'text' => 'erst ab 12 Uhr essen' ) )['kiv'];
$ok( false !== strpos( $kv, 'Nichts davon passt' ) && false !== strpos( $kv, '<li>erst ab 12 Uhr essen</li>' ) && false === strpos( $kv, 'mxep-kok' ), 'Nur nicht Einordenbares wird falsch angezeigt' );
$GLOBALS['MXT_KI']['antwort'] = 'Tut mir leid, das verstehe ich nicht.'; $ok( false !== strpos( $kcall( array( 'op' => 'ki', 'text' => 'blabla' ) )['kiv'], 'nicht verstanden' ), 'Antwort ohne Daten wird nicht abgefangen' );
$GLOBALS['MXT_KI']['antwort'] = false; $ok( false !== strpos( $kcall( array( 'op' => 'ki', 'text' => 'kein Fisch' ) )['kiv'], 'nicht erreichbar' ), 'Ausfall der KI wird nicht gemeldet' );
$nr = count( $GLOBALS['MXT_KI']['rufe'] ); $ok( false !== strpos( $kcall( array( 'op' => 'ki', 'text' => ' x ' ) )['kiv'], 'Schreib kurz auf' ) && $nr === count( $GLOBALS['MXT_KI']['rufe'] ), 'Leerer Text darf die KI nicht aufrufen' );
// Grenze für Mitglieder: 5 am Tag (Admins ohne Grenze)
$GLOBALS['MXT_KI']['antwort'] = '{"al":[]}'; $GLOBALS['MXT_FN']['user_can'] = function () { return false; }; delete_user_meta( 1, 'mxep_kn' ); $zu = 0;
for ( $i = 0; $i < 7; $i++ ) { if ( isset( mxep_ki_holen( 'kein Fisch bitte' )['fehler'] ) ) { $zu++; } } $ok( 2 === $zu, "Tagesgrenze greift nicht (abgelehnt: $zu von 7)" );
$GLOBALS['MXT_FN']['user_can'] = function () { return true; }; update_user_meta( 1, 'mxtb_s', $s ); mxtb_cache_leer( 1 );

// 3e. Histamin streng: aller Fisch, alle Meeresfrüchte, Hülsenfrüchte, Soja, Pilze und die übrigen kritischen Lebensmittel sind gesperrt
$kh = mxep_kandidaten( $person( array( 'form' => 'normal' ), array( 'al' => array( 'hi' ) ) ) );
foreach ( $mk as $id => $roh ) { $m = mxep_merkmal( $id ); if ( 'i' === $m['her'] || in_array( mxep_gruppe( $m ), array( 'fi', 'hu', 'so' ), true ) ) { $ok( in_array( 'hi', $m['al'], true ) && ! isset( $kh[ $id ] ), "$id muss bei Histamin gesperrt sein" ); } }
foreach ( array( 'lachs', 'forelle', 'kabeljau', 'tintenfisch', 'champignons', 'rucola', 'himbeeren', 'guave', 'rinderleber', 'joghurt_natur', 'griechischer_joghurt', 'saure_sahne', 'hummus', 'cashewkerne', 'erbsen', 'tomate', 'spinat', 'avocado', 'sauerkraut', 'gouda', 'speck' ) as $id ) { $ok( ! isset( $kh[ $id ] ), "$id steht trotz Histamin zur Auswahl" ); }
foreach ( array( 'rindersteak', 'haehnchenbrust', 'ei', 'butter', 'brokkoli', 'heidelbeeren', 'mandeln', 'olivenoel', 'magerquark' ) as $id ) { $ok( isset( $kh[ $id ] ), "$id fehlt bei Histamin, obwohl es verträglich gilt" ); }
foreach ( array( 'lowcarb', 'normal', 'keto' ) as $form ) { $sh = $person( array( 'form' => $form ), array( 'al' => array( 'hi' ) ) ); $p = mxep_bauen( $sh, 4 ); $Z = mxep_ziele( $sh ); $t = mxep_summe( $p ); $ok( count( $ids( $p ) ) >= 6 && abs( $t['en'] - $Z['en'] ) <= 0.09 * $Z['en'] && $t['khn'] <= $Z['kh'] + 1.5, "Histamin/$form: kein brauchbarer Tag (" . round( $t['en'] ) . ' kcal)' ); }
$ok( ! mxep_gruppe_moeglich( 'fi', array( 'hi' ) ) && ! mxep_gruppe_moeglich( 'hu', array( 'hi' ) ) && mxep_gruppe_moeglich( 'fl', array( 'hi' ) ) && mxep_gruppe_moeglich( 'fi', array( 'gl' ) ) && ! mxep_gruppe_moeglich( 'gt', array(), 1 ) && mxep_gruppe_moeglich( 'ob', array(), 1 ), 'Ob eine Gruppe noch möglich ist, wird falsch erkannt' );

// 3f. Schalter „Nach Dr. Berg“
$sb = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1 ) ); $kb = mxep_kandidaten( $sb ); $ok( 1 === mxep_pref( $sb )['berg'] && 0 === mxep_pref( $person( array() ) )['berg'], 'Berg-Schalter wird nicht gelesen' );
foreach ( $kb as $id => $k ) { $ok( ! in_array( $k['gk'], array( 'gt', 'ka', 'hu', 'so' ), true ) && ! in_array( $id, array( 'mais', 'rapsoel', 'tofu', 'tempeh', 'edamame' ), true ) && ( 'o' !== $k['r'] || 'beere' === $k['fam'] ), "Berg: $id dürfte nicht zur Auswahl stehen" ); }
foreach ( array( 'hummus', 'kokosoel', 'olivenoel', 'butter', 'avocado', 'heidelbeeren', 'lachs', 'rindersteak', 'ei', 'brokkoli', 'gouda' ) as $id ) { $ok( isset( $kb[ $id ] ), "Berg: $id fehlt" ); }
$ok( 1 === $kb['brokkoli']['gw'] && 0 === $kb['rindersteak']['gw'] && -1 === mxep_kandidaten( $person( array(), array( 'berg' => 1, 'wenig' => array( 'ge' ) ) ) )['brokkoli']['gw'], 'Berg: viel Gemüse greift nicht (eigene Angabe geht vor)' );
foreach ( array( 2, 3 ) as $seed ) { $p = mxep_bauen( $sb, $seed ); $Z = mxep_ziele( $sb ); $t = mxep_summe( $p ); $gem = 0; foreach ( $ids( $p ) as $id ) { if ( 'ge' === mxep_gruppe( mxep_merkmal( $id ) ) ) { $gem++; } } $ok( $gem >= 3 && abs( $t['en'] - $Z['en'] ) <= 0.09 * $Z['en'] && $t['khn'] <= $Z['kh'] + 1.5, "Berg: Tag passt nicht ($gem Gemüse, " . round( $t['en'] ) . ' kcal)' ); }
$ok( false !== strpos( mxep_html( $sb, mxep_bauen( $sb, 2 ) ), 'Low Carb · nach Dr. Berg' ) && false === strpos( mxep_html( $person( array() ), mxep_bauen( $person( array() ), 2 ) ), 'nach Dr. Berg' ), 'Kopfzeile nennt Berg nicht' );

// 3g. Mahlzeiten wählbar
$ok( array( 'f', 'm', 'a', 's' ) === mxep_pref( array() )['mz'] && array( 'm', 'a' ) === mxep_pref( array( 'ep' => array( 'mz' => array( 'a', 'x', 'm' ) ) ) )['mz'] && array( 'f', 'm', 'a', 's' ) === mxep_pref( array( 'ep' => array( 'mz' => array( 'quatsch' ) ) ) )['mz'], 'Mahlzeiten werden nicht sauber gelesen (ohne gültige Angabe alle)' );
foreach ( array( array( 'f', 'm', 'a' ), array( 'm', 'a' ), array( 'f', 'a' ), array( 'a' ), array( 'm', 's' ) ) as $mzw ) {
	foreach ( array( 'lowcarb', 'carnivore' ) as $form ) {
		$sm = $person( array( 'g' => 'w', 'alter' => 43, 'kg' => 48, 'cm' => 160, 'akt' => 2, 'form' => $form ), array( 'mz' => $mzw ) ); $p = mxep_bauen( $sm, 6 ); $Z = mxep_ziele( $sm ); $t = mxep_summe( $p ); $nm = $form . '/' . implode( '', $mzw );
		foreach ( $p['sl'] as $x ) { $ok( in_array( 'fmas'[ $x[0] ], $mzw, true ), "$nm: Platz in einer nicht gewählten Mahlzeit" ); if ( '' !== $x[3] ) { $m = mxep_merkmal( $x[3] ); $ok( false !== strpos( $x[1], $m['r'] ) && ( $x[5] || false !== strpos( $m['ma'], 'fmas'[ $x[0] ] ) ) && ( ! $x[5] || in_array( $m['r'], array( 'o', 'n' ), true ) ), "$nm: {$x[3]} steht an der falschen Stelle" ); } }
		$ok( count( $ids( $p ) ) === count( array_unique( $ids( $p ) ) ) && abs( $t['en'] - $Z['en'] ) <= ( 1 === count( $mzw ) || 'carnivore' === $form ? 0.2 : 0.1 ) * $Z['en'] && $t['khn'] <= $Z['kh'] + 1.5, "$nm: Tag passt nicht (" . round( $t['en'] ) . ' von ' . round( $Z['en'] ) . ' kcal)' );
	}
}
$sm = $person( array( 'form' => 'lowcarb' ), array( 'mz' => array( 'm', 'a' ) ) ); $p = mxep_bauen( $sm, 6 ); $fr = -1; foreach ( $p['sl'] as $i => $x ) { if ( $x[5] && '' !== $x[3] ) { $fr = $i; break; } }
$ok( $fr >= 0, 'Ohne Snack steht kein Obst und keine Nuss als Abschluss einer Mahlzeit im Plan' );
if ( $fr >= 0 ) { $p2 = mxep_tauschen( $sm, $p, $fr ); $ok( is_array( $p2 ) && in_array( mxep_merkmal( $p2['sl'][ $fr ][3] )['r'], array( 'o', 'n' ), true ) && $p2['sl'][ $fr ][3] !== $p['sl'][ $fr ][3], 'Tauschen auf einem freien Platz bringt keinen passenden Ersatz' ); }
$hm = mxep_html( $sm, $p ); $ok( false === strpos( $hm, 'class="mxep-m m0"' ) && false === strpos( $hm, 'class="mxep-m m3"' ) && false !== strpos( $hm, 'class="mxep-m m1"' ) && false !== strpos( $hm, 'class="mxep-m m2"' ), 'Nicht gewählte Mahlzeiten erscheinen im Plan' );

// 3h. KI: Berg, Mahlzeiten, Histamin und was schon eingestellt ist
$v = mxep_ki_sauber( array( 'berg' => true, 'mz' => array( 'a', 'm', 'x' ), 'al' => array( 'hi' ), 'mehr' => array( 'fl', 'fi', 'ei', 'mi' ) ) ); $ok( 1 === $v['berg'] && array( 'm', 'a' ) === $v['mz'] && 0 === mxep_ki_sauber( array( 'berg' => 'false' ) )['berg'] && array() === mxep_ki_sauber( array() )['mz'], 'Berg und Mahlzeiten aus der KI-Antwort werden nicht sauber gelesen' );
$mi = mxep_ki_mischen( mxep_pref( array( 'ep' => array( 'mehr' => array( 'ob' ) ) ) ), mxep_ki_sauber( array( 'berg' => true, 'al' => array( 'hi' ), 'mehr' => array( 'fl', 'fi', 'ei', 'mi', 'hu' ) ) ) );
$ok( 1 === $mi['berg'] && array( 'f', 'm', 'a' ) === $mi['mz'] && array( 'hi' ) === $mi['al'] && array( 'fl', 'ei', 'mi', 'ob' ) === $mi['mehr'], 'Mischen: Berg nimmt den Snack heraus, „gern mehr“ für Unverträgliches fällt weg: ' . json_encode( $mi ) );
$mi = mxep_ki_mischen( mxep_pref( array( 'ep' => array( 'berg' => 1, 'mz' => array( 'f', 'm', 'a', 's' ) ) ) ), mxep_ki_sauber( array( 'berg' => true ) ) ); $ok( array( 'f', 'm', 'a', 's' ) === $mi['mz'], 'Wer Berg schon hat und den Snack wieder eingeschaltet hat, behält ihn' );
$mi = mxep_ki_mischen( mxep_pref( array() ), mxep_ki_sauber( array( 'berg' => true, 'mz' => array( 'm', 's' ) ) ) ); $ok( array( 'm', 's' ) === $mi['mz'], 'Ausdrücklich genannte Mahlzeiten gehen vor' );
$sk2 = mxtb_set(); $sk2['bd'] = mxlm_bd( array( 'bd' => array( 'form' => 'lowcarb' ) ) ); $sk2['ep'] = mxep_pref( array( 'ep' => array( 'al' => array( 'hi' ), 'mehr' => array( 'fl', 'ei' ) ) ) ); update_user_meta( 1, 'mxtb_s', $sk2 );
$GLOBALS['MXT_KI']['antwort'] = '{"form":"lowcarb","berg":true,"mz":[],"al":["oe","hi"],"mehr":["fl","fi","ei","mi"],"wenig":[],"nein":["vollmilch"],"selten":["olivenoel"],"ja":[],"offen":[]}';
$kv = $kcall( array( 'op' => 'ki', 'text' => 'Low Carb, vorrangig nach Dr. Eric Berg, viel Tierisches. Keine Pflanzenöle außer mal Olivenöl. Histamin Intoleranz muss berücksichtigt werden.' ) )['kiv']; $ruf = end( $GLOBALS['MXT_KI']['rufe'] );
$ok( false !== strpos( $ruf[0], '"berg":false' ) && false !== strpos( $ruf[0], 'Dr. Berg, Eric Berg oder Healthy Keto' ) && false !== strpos( $ruf[0], 'Histaminintoleranz' ) && false !== strpos( $ruf[0], 's = Snack' ), 'Anweisung an die KI kennt Berg, Histamin oder die Mahlzeiten nicht' );
$ok( false !== strpos( $kv, '<b class="f">Nach Dr. Berg</b>' ) && false !== strpos( $kv, '<b class="da">✓ Low Carb</b>' ) && false !== strpos( $kv, '<b class="da">✓ Histamin</b>' ) && false !== strpos( $kv, '<b class="r">Pflanzenöle (außer Olivenöl)</b>' ) && false !== strpos( $kv, '<b class="da">✓ Fleisch</b>' ) && false !== strpos( $kv, '<b class="g">Milchprodukte</b>' ), 'Vorschau: Berg, Neues und schon Eingestelltes werden nicht richtig gezeigt' );
$ok( false === strpos( $kv, '>Fisch und Meeresfrüchte</b>' ) && false !== strpos( $kv, 'Nicht übernommen, weil es nicht zu „Das esse ich nicht“ passt: gern mehr Fisch und Meeresfrüchte.' ) && false !== strpos( $kv, '<span>Meine Mahlzeiten</span><b class="f">Frühstück</b><b class="f">Mittag</b><b class="f">Abendbrot</b></p>' ), 'Vorschau: Fisch trotz Histamin oder Mahlzeiten ohne Snack fehlen' );
preg_match( '/class="mxep-kok" data-v="([^"]*)"/', $kv, $dv ); $r = $kcall( array( 'op' => 'ki_ok', 'v' => html_entity_decode( $dv[1] ?? '', ENT_QUOTES ) ) ); $pf = mxep_pref( mxtb_set() );
$ok( 1 === $pf['berg'] && array( 'f', 'm', 'a' ) === $pf['mz'] && array( 'hi', 'oe' ) === $pf['al'] && array( 'fl', 'ei', 'mi' ) === $pf['mehr'] && '' === $r['form'] && false !== strpos( $r['pf'], 'aria-pressed="true" class="on">Nach Dr. Eric Berg' ), 'Übernehmen mit Berg speichert nicht richtig: ' . json_encode( $pf ) );
foreach ( array( 1, 2, 3 ) as $seed ) { foreach ( $ids( mxep_bauen( mxtb_set(), $seed ) ) as $id ) { $m = mxep_merkmal( $id ); $ok( 'i' !== $m['her'] && ! in_array( 'hi', $m['al'], true ) && ! in_array( 'oe', $m['al'], true ) && mxep_berg_passt( $id, $m ) && 'vollmilch' !== $id, "Ihr Fall (Berg, Histamin, keine Pflanzenöle): $id dürfte nicht im Plan stehen" ); } }
$r = $kcall( array( 'op' => 'pref', 'al' => 'hi', 'berg' => '1', 'mz' => 'a,m' ) ); $pf = mxep_pref( mxtb_set() ); $ok( 1 === $pf['berg'] && array( 'm', 'a' ) === $pf['mz'], 'Berg und Mahlzeiten werden von Hand nicht gespeichert' );
$r = $kcall( array( 'op' => 'pref', 'al' => 'hi' ) ); $pf = mxep_pref( mxtb_set() ); $ok( 0 === $pf['berg'] && array( 'f', 'm', 'a', 's' ) === $pf['mz'], 'Berg lässt sich nicht wieder ausschalten' );
update_user_meta( 1, 'mxtb_s', $s ); mxtb_cache_leer( 1 );

// 4. Speichern, Anzeige und Aktionen
$call = function ( $post ) { $_POST = $post; foreach ( $GLOBALS['MXT_HOOKS']['wp_ajax_mxep'] as $cb ) { try { $cb(); } catch ( MxtStop $e ) { return $e->payload; } } return null; };
$s = mxtb_set(); $s['an'] = array_values( array_unique( array_merge( (array) $s['an'], array( 'ernaehrung', 'mittel' ) ) ) ); $s['mi_inh'] = array( 'B-Komplex' => array( 'b1' => 50, 'bz' => 500 ) ); update_user_meta( 1, 'mxtb_s', $s );
$d = wp_date( 'Y-m-d' ); update_user_meta( 1, 'mxtb_e', array( $d => array( 'st' => 0, 'en' => 0, 'tx' => '', 'ts' => 1, 'f' => array( 'mi_z' => array( 'frueh' => array( 'B-Komplex' ) ) ) ) ) ); mxtb_cache_leer( 1 );
$r = $call( array( 'op' => 'zeigen' ) ); $h = $r['data']['html'] ?? ''; $p1 = get_user_meta( 1, 'mxep_plan', true );
$ok( ! empty( $r['success'] ) && is_array( $p1 ) && $d === $p1['d'] && count( $ids( $p1 ) ) >= 6, 'Plan wird nicht angelegt' );
$ok( false !== strpos( $h, 'Dein Essensplan' ) && false !== strpos( $h, 'class="mxep-neu"' ) && false !== strpos( $h, 'class="mxep-ua"' ) && substr_count( $h, 'class="mxep-t"' ) === count( $ids( $p1 ) ) && false !== strpos( $h, 'Wert nach Berg erreicht' ) && false === strpos( $h, 'DGE' ), 'Anzeige unvollständig' );
$ok( false !== strpos( $h, 'Das schafft Essen allein nicht' ) && false === strpos( $h, 'Supplement' ) && false === strpos( $h, '💊' ) && false === strpos( $h, 'offizielle' ), 'Lücken fehlen oder Supplemente zählen noch mit' );
$ok( false === strpos( $h, 'Natrium</' ) && 27 === preg_match_all( '#<li><span>[^<]*<small>[^<]*</small></span><i><b#', $h ), 'Deckung zeigt nicht genau die 27 Stoffe' );
preg_match_all( '/<li data-i="(\d+)" data-k="(\d)" data-id="([a-z_]+)" data-m="([0-9.]+)" data-e="([a-z]+)" data-n="[^"]+">/', $h, $mm, PREG_SET_ORDER );
$ok( count( $mm ) === count( $ids( $p1 ) ), 'Zeilen tragen nicht alle Angaben zum Übernehmen' );
foreach ( $mm as $z ) { $ok( $p1['sl'][ (int) $z[1] ][3] === $z[3] && mxlm_gramm( $z[3], (float) $z[4], $z[5] ) > 0, "Zeile {$z[3]} passt nicht zum gespeicherten Plan" ); }
$r2 = $call( array( 'op' => 'zeigen' ) ); $ok( $ids( get_user_meta( 1, 'mxep_plan', true ) ) === $ids( $p1 ), 'Plan ändert sich beim erneuten Öffnen' );
// Tauschen: genau ein Platz ändert sich, das alte Lebensmittel kommt dort nicht gleich wieder
$i0 = (int) $mm[1][1]; $alt = $p1['sl'][ $i0 ][3]; $call( array( 'op' => 'tausch', 'i' => (string) $i0 ) ); $p2 = get_user_meta( 1, 'mxep_plan', true ); $anders = 0;
foreach ( $p1['sl'] as $i => $x ) { if ( $x[3] !== $p2['sl'][ $i ][3] ) { $anders++; } }
$ok( 1 === $anders && $p2['sl'][ $i0 ][3] !== $alt && in_array( $alt, $p2['no'][ $i0 ], true ) && count( $ids( $p2 ) ) === count( array_unique( $ids( $p2 ) ) ), 'Tauschen ändert nicht genau ein Lebensmittel' );
$call( array( 'op' => 'tausch', 'i' => (string) $i0 ) ); $p3 = get_user_meta( 1, 'mxep_plan', true ); $ok( ! in_array( $p3['sl'][ $i0 ][3], array( $alt, $p2['sl'][ $i0 ][3] ), true ), 'Zweimal tauschen bringt etwas schon Abgelehntes zurück' );
$r = $call( array( 'op' => 'tausch', 'i' => '999' ) ); $ok( false !== strpos( $r['data']['html'], 'keinen passenden Ersatz' ), 'Tauschen an falscher Stelle meldet nichts' );
// 🚫: Das Lebensmittel kommt in „Mag ich nicht“, nur dieser Platz ändert sich, „Rückgängig“ stellt beides wieder her
$pv = get_user_meta( 1, 'mxep_plan', true ); $ix = -1; foreach ( $pv['sl'] as $i => $x ) { if ( '' !== $x[3] && $i !== $i0 ) { $ix = $i; break; } } $weg = $pv['sl'][ $ix ][3]; $wm = $pv['sl'][ $ix ][4];
$r = $call( array( 'op' => 'nein', 'i' => (string) $ix ) ); $pn = get_user_meta( 1, 'mxep_plan', true ); $anders = 0; foreach ( $pv['sl'] as $i => $x ) { if ( $x[3] !== $pn['sl'][ $i ][3] ) { $anders++; } }
$ok( 1 === $anders && ! in_array( $weg, $ids( $pn ), true ) && in_array( $weg, mxep_pref( mxtb_set() )['nein'], true ) && $pn['h'] === mxep_stand( mxtb_set() ), '🚫 ändert nicht genau einen Platz oder merkt sich das Lebensmittel nicht' );
$ok( false !== strpos( $r['data']['html'], 'kommt nicht mehr vor' ) && false !== strpos( $r['data']['html'], 'class="mxep-rk"' ) && false !== strpos( $r['data']['pf'], 'class="mxep-chip" data-id="' . $weg . '"' ) && substr_count( $r['data']['html'], 'class="mxep-x"' ) === count( $ids( $pn ) ), 'Hinweis, Rückgängig oder die Karte Vorlieben fehlen nach 🚫' );
$call( array( 'op' => 'zeigen' ) ); $ok( $ids( get_user_meta( 1, 'mxep_plan', true ) ) === $ids( $pn ), 'Nach 🚫 wird der ganze Plan neu gerechnet statt nur ein Platz' );
$r = $call( array( 'op' => 'zurueck' ) ); $pz = get_user_meta( 1, 'mxep_plan', true );
$ok( $ids( $pz ) === $ids( $pv ) && $pz['sl'][ $ix ][4] == $wm && ! in_array( $weg, mxep_pref( mxtb_set() )['nein'], true ) && ! isset( $pz['rk'] ) && false === strpos( $r['data']['pf'], 'class="mxep-chip" data-id="' . $weg . '"' ) && false === strpos( $r['data']['html'], 'mxep-rk' ), 'Rückgängig stellt Plan und Liste nicht wieder her' );
$call( array( 'op' => 'zeigen' ) ); $ok( $ids( get_user_meta( 1, 'mxep_plan', true ) ) === $ids( $pv ), 'Nach Rückgängig wird der Plan neu gerechnet' );
$r = $call( array( 'op' => 'nein', 'i' => '999' ) ); $ok( ! empty( $r['data']['html'] ) && $ids( get_user_meta( 1, 'mxep_plan', true ) ) === $ids( $pv ), '🚫 an falscher Stelle verändert etwas' );
$p3 = get_user_meta( 1, 'mxep_plan', true );
// Anderer Vorschlag: deutlich anders
$call( array( 'op' => 'neu' ) ); $p4 = get_user_meta( 1, 'mxep_plan', true ); $ok( count( array_diff( $ids( $p4 ), $ids( $p3 ) ) ) >= 5 && $ids( $p3 ) === $p4['war'], 'Anderer Vorschlag ist kaum anders' );
// Vorlieben speichern: Plan wird beim nächsten Öffnen neu gerechnet
$r = $call( array( 'op' => 'pref', 'al' => 'fi,quatsch,la', 'nein' => 'brokkoli,<b>', 'ja' => 'spinat,brokkoli', 'mehr' => 'ei,gt', 'wenig' => 'gt,unsinn' ) ); $pf = mxep_pref( mxtb_set() );
$ok( ! empty( $r['data']['ok'] ) && array( 'la', 'fi' ) === $pf['al'] && array( 'brokkoli' ) === $pf['nein'] && array( 'spinat' ) === $pf['ja'] && array( 'ei' ) === $pf['mehr'] && array( 'gt' ) === $pf['wenig'], 'Vorlieben werden nicht gespeichert: ' . json_encode( $pf ) );
$call( array( 'op' => 'zeigen' ) ); $p5 = get_user_meta( 1, 'mxep_plan', true ); $ok( $p5['h'] !== $p4['h'] && ! in_array( 'brokkoli', $ids( $p5 ), true ), 'Nach neuen Vorlieben wird nicht neu gerechnet' );
foreach ( $ids( $p5 ) as $id ) { $ok( ! array_intersect( array( 'fi', 'la' ), mxep_merkmal( $id )['al'] ), "Nach dem Speichern steht $id trotz Fisch/Laktose im Plan" ); }
// Mein Bedarf geändert: neuer Plan
$_POST = array( 'd' => $d, 'form' => 'keto', 'g' => 'm', 'alter' => '40', 'kg' => '80', 'cm' => '180', 'akt' => '2' ); mxes_bedarf_speichern(); $call( array( 'op' => 'zeigen' ) ); $p6 = get_user_meta( 1, 'mxep_plan', true );
$ok( $p6['h'] !== $p5['h'] && mxep_summe( $p6 )['khn'] <= 21.5, 'Nach geändertem Bedarf wird nicht neu gerechnet' );
// Neuer Tag: neuer Vorschlag
$p6['d'] = '2026-01-01'; update_user_meta( 1, 'mxep_plan', $p6 ); $p7 = mxep_plan( mxtb_set() ); $ok( $d === $p7['d'] && $ids( $p7 ) !== $ids( $p6 ), 'Am neuen Tag kommt kein neuer Vorschlag' );
// Vorlieben: ganz ausgeschlossene Gruppen stehen nicht mehr zur Wahl
$hw = mxep_pref_html( array( 'ep' => array( 'al' => array( 'fi', 'kr', 'so' ), 'mehr' => array( 'fi', 'fl' ) ) ) ); $ok( in_array( 'fi', mxep_gruppen_weg( mxep_pref( array( 'ep' => array( 'al' => array( 'fi', 'kr' ) ) ) ) ), true ) && array() === mxep_gruppen_weg( mxep_pref( array() ) ) && 2 === preg_match_all( '/data-k="fi" aria-pressed="false" hidden>/', $hw ) && 1 === preg_match( '/data-k="fl" aria-pressed="true" class="on">/', $hw ), 'Ausgeschlossene Gruppen stehen noch bei den Vorlieben' );
// Wochenplan: der Eiweiß-Deckel wächst mit dem Kalorien-Spielraum
$zz0 = mxep_ziele( array( 'bd' => array( 'ks' => 0 ) ) ); $zz5 = mxep_ziele( array( 'bd' => array( 'ks' => 50 ) ) ); $zz2 = mxep_ziele( array( 'bd' => array( 'ks' => 50, 'eh' => 2 ) ) ); $zz1 = mxep_ziele( array( 'bd' => array( 'ks' => 50, 'eh' => 1 ) ) ); $ok( abs( $zz0['prm'] - 1.1 * $zz0['pro'] ) < 1e-6 && abs( $zz5['prm'] - 1.1 * $zz5['pro'] ) < 1e-6 && abs( $zz2['prm'] - 1.65 * $zz2['pro'] ) < 1e-6 && abs( $zz1['prm'] - $zz1['pro'] ) < 1e-6, 'Eiweiß-Deckel passt nicht zur Einstellung „Eiweiß höchstens“' );
// Karte Allergien und Vorlieben, Reiter im Bereich
$h = mxep_pref_html( mxtb_set() );
$ok( count( $meiden ) + 2 * count( mxep_gruppen() ) + 7 === substr_count( $h, 'aria-pressed=' ) && false !== strpos( $h, 'class="mxep-bg mxep-ef"' ) && 8 === substr_count( $h, 'class="on"' ) && false !== strpos( $h, 'class="mxep-bg" hidden><button type="button" aria-pressed="false">Nach Dr. Eric Berg' ) && 1 === preg_match( '/class="mxep-mz">(<button type="button" data-k="[fmas]" aria-pressed="true" class="on">[^<]+<\/button>){4}<\/div>/u', $h ) && 2 === substr_count( $h, 'class="mxep-gr"' ) && 3 === substr_count( $h, 'class="mxep-fl"' ) && false !== strpos( $h, 'data-w="selten"' ) && false !== strpos( mxep_ki_zeile(), 'class="mxep-kit"' ) && 1 === preg_match( '/data-w="mehr">.*?data-k="ei" aria-pressed="true" class="on".*?data-w="wenig">.*?data-k="gt" aria-pressed="true" class="on"/s', $h ) && false !== strpos( $h, 'data-id="spinat"' ) && false !== strpos( $h, 'data-id="brokkoli"' ) && false !== strpos( $h, '<datalist id="mxep-dl">' ) && false !== strpos( $h, '<option value="Lachs" data-id="lachs">' ), 'Karte Allergien und Vorlieben unvollständig' );
$h = mxes_html( array(), mxtb_set(), $d );
$ok( false !== strpos( $h, 'data-t="ep"' ) && false !== strpos( $h, 'class="mxep" data-l="0"' ) && strpos( $h, 'data-t="nw"' ) < strpos( $h, 'data-t="ep"' ) && strpos( $h, '<button type="button" role="tab" data-t="ep"' ) < strpos( $h, '<button type="button" role="tab" data-t="ich"' ), 'Reiter Essensplan fehlt oder steht falsch' );
$ok( 'ohne' === 'ohne' && '2 Stück' === mxep_menge( 2, 'st' ) && '½ Stück' === mxep_menge( 0.5, 'st' ) && '1½ Portionen' === mxep_menge( 1.5, 'po' ) && '3 Scheiben' === mxep_menge( 3, 'sc' ) && '150 g' === mxep_menge( 150, 'g' ) && '1 EL' === mxep_menge( 1, 'el' ), 'Mengen werden falsch geschrieben' );
// Skript: gültig und im Lader enthalten
$kopf = mxlm_kopf_js(); $ok( false !== strpos( $kopf, 'function epLad(' ) && false !== strpos( $kopf, 'if(k==="ep"&&typeof epLad==="function")epLad(w)' ) && false !== strpos( $kopf, '.mxtb .mxep-kopf' ), 'Skript oder Gestaltung fehlen im Lader' );
file_put_contents( sys_get_temp_dir() . '/mxep-kopf.js', $kopf ); exec( 'command -v node >/dev/null && node --check ' . escapeshellarg( sys_get_temp_dir() . '/mxep-kopf.js' ) . ' 2>&1', $o3, $c3 ); $ok( 0 === $c3, 'Skript im Lader ist fehlerhaft: ' . implode( ' ', $o3 ) );
// Tempo: ein Plan muss schnell gerechnet sein
$t0 = microtime( true ); mxep_bauen( $person( array( 'form' => 'normal' ) ), 99 ); $ok( microtime( true ) - $t0 < 1.5, 'Der Rechner ist zu langsam' );

// Wochenplan: sieben Tage, Wochenziel 75 %, Ausschlüsse gelten, Höchstwerte je Tag, Anzeige, Umschalter
foreach ( array( 'normal', 'lowcarb', 'vegan', 'carnivore' ) as $wf ) {
	$sw = $person( array( 'form' => $wf ), array( 'al' => array( 'nuss' ), 'nein' => array( 'lachs' ) ) ); $Zw = mxep_ziele( $sw );
	$t0 = microtime( true ); $wp = mxep_woche_plan_bauen( $sw, 7 ); $dt = microtime( true ) - $t0; $K = mxep_kandidaten( $sw );
	$ok( 7 === count( $wp['tage'] ), "Woche $wf: nicht sieben Tage" );
	$ok( $dt < 6, "Woche $wf: zu langsam (" . round( $dt, 1 ) . ' s)' );
	$c = mxep_woche_zaehlen( $wp, $Zw ); $S = mxep_woche_summe( $wp );
	$ok( $c['ok'], "Woche $wf: Kalorien, Eiweiß oder Höchstwert außerhalb" );
	$ok( 'vegan' === $wf ? $c['n75'] >= 14 : ( 'carnivore' === $wf ? $c['n75'] >= 10 : $c['n75'] >= 18 ), "Woche $wf: nur {$c['n75']} Stoffe ab 75 %" );
	$bad = 0; foreach ( $wp['tage'] as $tag ) { foreach ( $tag['sl'] as $x ) { if ( '' !== $x[3] && ! isset( $K[ $x[3] ] ) ) { $bad++; } } }
	$ok( 0 === $bad, "Woche $wf: Lebensmittel, die ausgeschlossen sind (Allergie, Mag ich nicht, Ernährungsform)" );
	$l = 0; foreach ( $wp['tage'] as $tag ) { foreach ( $tag['sl'] as $x ) { if ( 'rinderleber' === $x[3] || ( '' !== $x[3] && 'leber' === ( $K[ $x[3] ]['fam'] ?? '' ) ) ) { $l++; } } }
	$ok( $l <= 3, "Woche $wf: Leber $l-mal in der Woche" );
}
$sw = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1 ) ); $wp = mxep_woche_plan_bauen( $sw, 11 ); $hw = mxep_woche_html( $sw, $wp );
$ok( 8 === substr_count( $hw, 'class="mxep-wt ' ) && false !== strpos( $hw, 'Deckung der Woche' ) && false !== strpos( $hw, 'class="mxep-tg"' ) && false !== strpos( $hw, 'mxep-wneu' ), 'Wochenansicht: Karten, Deckung oder Schalter fehlen' );
$ok( false !== strpos( mxep_html( $sw, mxep_bauen( $sw, 5 ) ), 'class="mxep-tg"' ) && false !== strpos( mxep_html( $sw, mxep_bauen( $sw, 5 ) ), 'data-v="woche"' ), 'Tagesansicht: Umschalter fehlt' );
$ok( false === strpos( $hw, 'Rapsöl' ), 'Berg-Woche enthält Rapsöl' );
$jw = mxep_js_inner(); $ok( false !== strpos( $jw, 'op:b.getAttribute("data-v")==="woche"' ) && false !== strpos( $jw, '.mxep-wneu' ), 'Skript: Umschalter oder Neue Woche fehlen' );
$ok( substr_count( $hw, 'class="mxep-wx"' ) > 20 && false !== strpos( $hw, 'data-id="' ), 'Wochenansicht: 🚫-Knöpfe an den Lebensmitteln fehlen' );
$ok( false !== strpos( $hw, 'So liest du die Liste' ) && false !== strpos( $hw, 'drei Viertel' ) && false !== strpos( $hw, 'Dein Beispiel' ), 'Wochenansicht: Erklärung für Einsteiger fehlt' );
$lw = false !== strpos( $hw, 'Noch offen: ' ); $ok( ( ! $lw || ( ( false !== strpos( $hw, '🍽 machbar' ) || false !== strpos( $hw, 'schwer erreichbar' ) ) && false !== strpos( $hw, '<li class="lz"><details><summary>' ) && false !== strpos( $hw, 'Aus deiner Liste' ) && false !== strpos( $hw, 'es fehlen' ) && false !== strpos( $hw, 'class="chs"' ) ) ) && false !== strpos( $hw, 'class="mxep-wtx"' ) && 1 === preg_match( '/<li data-id="[a-z0-9_]+" data-d="0" data-i="\d+">/', $hw ), 'Wochenansicht: Vorschläge je Lücke oder Tauschen fehlen' );
$ok( false !== strpos( $jw, 'op:"wnein"' ) && false !== strpos( $jw, 'op:"wzurueck"' ), 'Skript: Abwählen oder Rückgängig fehlen' );
$Kw = mxep_kandidaten( $sw ); $Zw = mxep_ziele( $sw ); $lk = null; foreach ( $Zw['z'] as $k => $z ) { if ( $z['min'] > 0 ) { $lk = $k; break; } }
list( $eg, $al ) = mxep_luecke_vorschlag( $sw, $Zw, $lk, $Kw ); $ok( count( $eg ) <= 5 && count( $al ) <= 4 && count( $eg ) + count( $al ) > 0 && isset( ( $eg ?: $al )[0]['ma'] ), 'Vorschlag: höchstens 5 eigene und 4 allgemeine, mit Mahlzeit' );

// Abwählen in der Woche: Lebensmittel fliegt raus, steht in „Mag ich nicht“, Rückgängig holt es zurück
$GLOBALS['M'] = array(); $sa = mxtb_set(); $sa['bd'] = mxlm_bd( array( 'bd' => array( 'form' => 'lowcarb' ) ) ); $sa['ep'] = mxep_pref( array( 'ep' => array( 'al' => array(), 'berg' => 1 ) ) );
if ( function_exists( 'mxtb_set_save' ) && function_exists( 'mxep_aktion' ) ) {
	try {
		mxtb_set_save( $sa ); $w0 = mxep_woche_plan( $sa, true ); $id0 = ''; foreach ( $w0['tage'][0]['sl'] as $x ) { if ( '' !== $x[3] ) { $id0 = $x[3]; break; } }
		$_POST = array( 'op' => 'wnein', 'id' => $id0 ); $r = mxep_aktion( 'wnein' ); $s2 = mxtb_set();
		$ok( '' !== $id0 && in_array( $id0, mxep_pref( $s2 )['nein'], true ) && false === strpos( $r['html'], 'data-id="' . $id0 . '"' ) && false !== strpos( $r['html'], 'Rückgängig' ), 'Abwählen: Lebensmittel ist weg und steht in „Mag ich nicht“' );
		$r = mxep_aktion( 'wzurueck' ); $ok( ! in_array( $id0, mxep_pref( mxtb_set() )['nein'], true ), 'Rückgängig: Lebensmittel ist wieder erlaubt' );
	} catch ( \Throwable $e ) { $ok( false, 'Abwählen: ' . $e->getMessage() ); }
}
$kok = true; foreach ( array( 0, 10, 20, 30, 50 ) as $v ) { if ( mxlm_bd( array( 'bd' => array( 'ks' => $v ) ) )['ks'] !== $v ) { $kok = false; } }
$ok( $kok && 50 === mxlm_bd( array() )['ks'] && 50 === mxlm_bd( array( 'bd' => array( 'ks' => 77 ) ) )['ks'], 'Kalorien-Spielraum: erlaubte Werte, Standard 50' );
$z10 = mxep_ziele( $person( array( 'form' => 'lowcarb', 'ks' => 10 ), array( 'berg' => 1 ) ) ); $ok( 10 === $z10['ks'], 'Kalorien-Spielraum fließt in die Ziele' );
$s10 = $person( array( 'form' => 'lowcarb', 'ks' => 10 ), array( 'berg' => 1 ) ); $w10 = mxep_woche_summe( mxep_woche_plan_bauen( $s10, 7 ) ); $ok( $w10['W']['en'] / 7 <= 2000 * 1.16 || $w10['W']['en'] / 7 <= mxep_ziele( $s10 )['en'] * 1.16, 'Kalorien-Spielraum 10 %: Wochenschnitt bleibt nahe am Ziel' );
$ok( ( ! $lw || false !== strpos( $hw, 'mxep-wre' ) ) && false !== strpos( mxep_js_inner(), 'op:"wrein"' ) && false !== strpos( mxep_js_inner(), 'op:"wtausch"' ), 'Lücken: „In den Plan“ und Tauschen vorhanden' );
// Nachbessern: die Woche wird dadurch nie schlechter, und es reißt keine zusätzliche Grenze
$sn = $person( array( 'form' => 'lowcarb', 'ks' => 50 ), array( 'berg' => 1, 'al' => array( 'fi', 'kr', 'nu', 'la', 'hi' ), 'mz' => array( 'f', 'a' ) ) ); $kzn = mxep_woche_kz( $sn );
$roh = mxep_woche_bauen( $sn, 77 ); $nb = mxep_woche_nachbessern( $sn, $roh ); $g0 = mxep_woche_guete( mxep_woche_lage( $sn, $roh, $kzn ) ); $g1 = mxep_woche_guete( mxep_woche_lage( $sn, $nb, $kzn ) );
$ok( $g1[0] >= $g0[0] && $g1[2] <= $g0[2] && ( $g1[0] > $g0[0] || $g1[1] >= $g0[1] ), 'Nachbessern verschlechtert die Woche: ' . json_encode( array( $g0, $g1 ) ) );
$hl = mxep_woche_html( $sn, $nb + array( 'd' => wp_date( 'Y-m-d' ), 'h' => mxep_stand( $sn ) ) );
$ok( false !== strpos( $hl, 'Noch offen: ' ) && false !== strpos( $hl, '<li class="lz"><details><summary>' ) && 1 === preg_match( '/class="mxep-wre" data-id="[a-z0-9_]+" data-k="[a-z0-9]+"/', $hl ) && false !== strpos( $hl, 'Passt zu: ' ) && false !== strpos( $hl, 'schwer erreichbar' ) && false === strpos( $hl, '💊' ), 'Lücken-Liste der Woche unvollständig' );
// Ein Wert nach Berg je Stoff: B12 500 µg, Calcium 1.000 mg, kein DGE-Wert mehr.
$zm = mxep_ziele( $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1 ) ) )['z']; $ok( 500.0 === $zm['bz']['min'] && ! isset( $zm['bz']['sup'], $zm['bz']['dge'], $zm['bz']['ess'] ) && 1000.0 === $zm['ca']['min'], 'Wert nach Berg stimmt nicht' );
$sbk = mxep_kandidaten( $person( array( 'form' => 'normal' ), array( 'berg' => 1 ) ) ); $ok( ! isset( $sbk['tofu'] ) && ! isset( $sbk['tempeh'] ) && ! isset( $sbk['edamame'] ) && ! mxep_berg_passt( 'tofu', mxep_merkmal( 'tofu' ) ) && mxep_berg_passt( 'rindersteak', mxep_merkmal( 'rindersteak' ) ), 'Berg: kein Soja' );
// Dropdown: „Nach Dr. Eric Berg“ als Ernährungsform, rechnet mit Low Carb
$sb = $person( array( 'form' => 'normal' ), array( 'berg' => 1 ) ); $hb = mxep_pref_html( $sb ); $sn2 = $person( array( 'form' => 'normal' ), array( 'berg' => 0 ) ); $hn = mxep_pref_html( $sn2 );
$ok( 'lowcarb' === mxlm_bd( $sb )['form'] && 'normal' === mxlm_bd( $sn2 )['form'] && 1 === preg_match( '#<option value="berg" selected>Nach Dr. Eric Berg</option>#', $hb ) && 1 === preg_match( '#<option value="normal" selected>#', $hn ) && false !== strpos( $hn, '<option value="berg">' ) && false !== strpos( $hb, '<p class="mxep-bgx"><b>Nach Dr. Eric Berg:</b>' ) && false !== strpos( $hn, '<p class="mxep-bgx" hidden>' ), 'Dropdown Nach Dr. Eric Berg stimmt nicht' );
// Gezielt einplanen (＋ In den Plan): der Stoff steigt bei jedem Schritt, nie sinkt er
$gz_s = $person( array( 'form' => 'lowcarb', 'ks' => 50 ), array( 'berg' => 1 ) ); $gz_k = mxep_woche_kz( $gz_s ); $gz_sink = 0; $gz_n = 0;
foreach ( array( 1, 2, 3 ) as $gz_sd ) { $gz_w = mxep_woche_plan_bauen( $gz_s, $gz_sd ); foreach ( array( 'mg' => 'kuerbiskerne', 'ca' => 'pak_choi' ) as $gz_kk => $gz_id ) { if ( ! isset( $gz_k[1]['z'][ $gz_kk ], $gz_k[0][ $gz_id ] ) ) { continue; } $gz_i = $gz_k[1]['z'][ $gz_kk ]['i']; $gz_c = $gz_w; for ( $gz_m = 0; $gz_m < 7; $gz_m++ ) { $gz_e = mxep_woche_einfuegen( $gz_s, $gz_c, $gz_id, $gz_k, $gz_i ); if ( ! $gz_e ) { break; } $gz_n++; if ( mxep_woche_lage( $gz_s, $gz_e[0], $gz_k )[3][ $gz_i ] <= mxep_woche_lage( $gz_s, $gz_c, $gz_k )[3][ $gz_i ] ) { $gz_sink++; } $gz_c = $gz_e[0]; } } }
$ok( 0 === $gz_sink, 'Gezielt einplanen verschlechtert den Stoff (' . $gz_sink . ' von ' . $gz_n . ' Schritten)' );
// Höchstens 4 Sachen pro Mahlzeit
foreach ( array( array( 'f', 'm', 'a', 's' ), array( 'f', 'a' ) ) as $mzt ) { $je = array(); foreach ( mxep_slots( 'lowcarb', $mzt, 1, 1 ) as $sl ) { $je[ $sl[0] ] = ( $je[ $sl[0] ] ?? 0 ) + 1; } $ok( max( $je ) <= 4 && count( $je ) === count( $mzt ), 'Einfache Mahlzeiten haben mehr als 4 Plätze' ); }
$se = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1, 'einf' => 1, 'mz' => array( 'f', 'a' ) ) ); $ok( 1 === mxep_pref( $se )['einf'], 'Schalter „einfach“ wird nicht gespeichert' );
$we = mxep_woche_plan_bauen( $se, 5 ); foreach ( $we['tage'] as $tg ) { $je = array(); foreach ( $tg['sl'] as $x ) { if ( '' !== $x[3] ) { $je[ $x[0] ] = ( $je[ $x[0] ] ?? 0 ) + 1; } } $ok( $je && max( $je ) <= 4, 'Einfache Woche: mehr als 4 Sachen in einer Mahlzeit' ); }
// Tauschen an einem Tag: anderes Lebensmittel, andere Tage bleiben; nochmal tauschen bringt wieder etwas anderes
$we['d'] = wp_date( 'Y-m-d' ); $ti = -1; foreach ( $we['tage'][2]['sl'] as $i => $x ) { if ( '' !== $x[3] && false !== strpos( $x[1], 'g' ) ) { $ti = $i; break; } }
$t1 = mxep_woche_tauschen( $se, $we, 2, $ti ); $ok( $ti >= 0 && $t1 && $t1[1] === $we['tage'][2]['sl'][ $ti ][3] && $t1[2] !== $t1[1] && $t1[0]['tage'][2]['sl'][ $ti ][3] === $t1[2] && $t1[0]['tage'][1] === $we['tage'][1] && $t1[0]['tage'][5] === $we['tage'][5], 'Tauschen an einem Tag klappt nicht' );
$t2 = $t1 ? mxep_woche_tauschen( $se, $t1[0], 2, $ti ) : null; $ok( $t2 && $t2[2] !== $t1[2] && $t2[2] !== $t1[1], 'Zweites Tauschen bringt nichts Neues' );
// Gezielt einfügen: das Lebensmittel steht danach an einem Tag mehr, höchstens ein Platz ändert sich
$zaehl = function ( $wp, $id ) { $n = 0; foreach ( $wp['tage'] as $tg ) { foreach ( $tg['sl'] as $x ) { if ( $x[3] === $id ) { $n++; } } } return $n; };
$ke = array_keys( array_filter( mxep_kandidaten( $se ), function ( $k ) { return 'p' === $k['r']; } ) ); $eid = ''; foreach ( $ke as $c ) { if ( $zaehl( $we, $c ) < 7 ) { $eid = $c; break; } }
$e1 = mxep_woche_einfuegen( $se, $we, $eid ); $diff = 0; if ( $e1 ) { foreach ( $we['tage'] as $dd => $tg ) { foreach ( $tg['sl'] as $ii => $x ) { if ( $x[3] !== $e1[0]['tage'][ $dd ]['sl'][ $ii ][3] ) { $diff++; } } } }
$ok( '' !== $eid && $e1 && $zaehl( $e1[0], $eid ) === $zaehl( $we, $eid ) + 1 && 1 === $diff && null === mxep_woche_einfuegen( $se, $we, 'gibt_es_nicht' ), 'Gezieltes Einfügen klappt nicht' );
$sb = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1 ) ); $kb = mxep_kandidaten( $sb ); $sb2 = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1, 'ok' => array( 'suesskartoffel' ) ) ); $kb2 = mxep_kandidaten( $sb2 );
$ok( ! isset( $kb['suesskartoffel'] ) && isset( $kb2['suesskartoffel'] ), 'Berg-Ausnahme: Süßkartoffel erst nach „Doch erlauben“ im Plan' );
$sb3 = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1, 'ok' => array( 'suesskartoffel' ), 'nein' => array( 'suesskartoffel' ) ) ); $ok( ! isset( mxep_kandidaten( $sb3 )['suesskartoffel'] ), 'Berg-Ausnahme: „Mag ich nicht“ gewinnt immer' );
$gm = mxep_grund( 'suesskartoffel', mxep_merkmal( 'suesskartoffel' ), mxep_pref( $sb ), 'lowcarb' ); $ok( $gm[1] && false !== strpos( $gm[0], 'Berg' ), 'Grund und Knopf bei Berg-gesperrten Lebensmitteln' );
$ok( false !== strpos( mxep_js_inner(), 'op:"wok"' ) && false !== strpos( mxep_pref_html( $sb2 ), 'Ausnahmen von den Berg-Regeln' ), 'Ausnahmen: Knopf, Skript und Anzeige vorhanden' );
$se = $person( array( 'form' => 'lowcarb' ), array( 'berg' => 1, 'eine' => 1 ) ); $okz = true; foreach ( mxep_slots( 'lowcarb', array( 'f', 'm', 'a' ), 1 ) as $sl ) { if ( false !== strpos( $sl[1], 'z' ) ) { $okz = false; } }
$ok( $okz && 1 === mxep_pref( $se )['eine'] && 0 === mxep_pref( $sb )['eine'], 'Eine Eiweißquelle: Plätze für Zusatz-Eiweiß fallen weg' );
$we = mxep_woche_plan_bauen( $se, 5 ); $viel = 0; foreach ( $we['tage'] as $tg ) { $pro = array(); foreach ( $tg['sl'] as $x ) { if ( '' === $x[3] ) { continue; } $mm = mxep_merkmal( $x[3] ); if ( $mm && in_array( $mm['r'], array( 'p', 'z' ), true ) && '' !== $mm['her'] ) { $pro[ (int) $x[0] ] = ( $pro[ (int) $x[0] ] ?? 0 ) + 1; } } foreach ( $pro as $mzl => $c ) { if ( 2 === (int) $mzl && $c > 1 ) { $viel++; } } }
$ok( 0 === $viel, 'Eine Eiweißquelle: abends höchstens ein Fleisch oder Fisch (' . $viel . ' Tage mit mehr)' );
echo $f ? count( $f ) . " FEHLER:\n- " . implode( "\n- ", array_slice( $f, 0, 40 ) ) . "\n" : "ALLES OK (Essensplan, $n Prüfungen)\n";
exit( $f ? 1 : 0 );
