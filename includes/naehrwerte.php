<?php
/**
 * Logbuch Ernährung: Lebensmittel einzeln mit Menge, Vorlagen für Mahlzeiten, Nährwerte und Anteil am Tagesbedarf,
 * Inhaltsstoffe der Mittel. Wird vom Logbuch (modules/75-tagebuch-privat.php) geladen.
 * Feste Liste: data/lebensmittel.php (USDA SR28). Unbekannte Lebensmittel schlägt die KI einmal nach, das Ergebnis gilt danach für alle (Option mxlm_ki).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Stoffe: Schlüssel => array( Name, Einheit, Tagesbedarf (Vitamine und Mineralstoffe: von Nicki am 10.11.2026 festgelegte Werte; Hauptnährstoffe: EU-Referenzmengen; 0 = keiner), Bereich (m Makro, v Vitamin, s Mineralstoff), in der Lebensmittel-Liste enthalten )
// Zielbereiche (von, bis) für einzelne Vitamine und Mineralstoffe, von Nicki am 10.11.2026 festgelegt
function mxlm_bereiche() { return array(); } // Nicki möchte feste Werte statt von-bis (10.11.2026)
function mxlm_stoffe() {
	return array(
		'en' => array( 'Energie', 'kcal', 2000, 'm', 1 ), 'pr' => array( 'Eiweiß', 'g', 50, 'm', 1 ), 'ft' => array( 'Fett', 'g', 70, 'm', 1 ), 'kh' => array( 'Kohlenhydrate', 'g', 260, 'm', 1 ),
		'bs' => array( 'Ballaststoffe', 'g', 30, 'm', 1 ), 'zk' => array( 'davon Zucker', 'g', 90, 'm', 1 ), 'gf' => array( 'davon gesättigtes Fett', 'g', 20, 'm', 1 ),
		'va' => array( 'Vitamin A', 'µg', 850, 'v', 1 ), 'b1' => array( 'Vitamin B1', 'mg', 20, 'v', 1 ), 'b2' => array( 'Vitamin B2', 'mg', 2, 'v', 1 ), 'b3' => array( 'Niacin (B3)', 'mg', 20, 'v', 1 ),
		'b5' => array( 'Pantothensäure (B5)', 'mg', 10, 'v', 1 ), 'b6' => array( 'Vitamin B6', 'mg', 5, 'v', 1 ), 'fo' => array( 'Folat', 'µg', 400, 'v', 1 ), 'bz' => array( 'Vitamin B12', 'µg', 500, 'v', 1 ),
		'vc' => array( 'Vitamin C', 'mg', 200, 'v', 1 ), 'vd' => array( 'Vitamin D', 'µg', 250, 'v', 1 ), 've' => array( 'Vitamin E', 'mg', 15, 'v', 1 ), 'vk' => array( 'Vitamin K', 'µg', 100, 'v', 1 ),
		'ca' => array( 'Calcium', 'mg', 1000, 's', 1 ), 'mg' => array( 'Magnesium', 'mg', 400, 's', 1 ), 'kl' => array( 'Kalium', 'mg', 4700, 's', 1 ), 'na' => array( 'Natrium', 'mg', 5000, 's', 1 ),
		'ph' => array( 'Phosphor', 'mg', 550, 's', 1 ), 'fe' => array( 'Eisen', 'mg', 15, 's', 1 ), 'zn' => array( 'Zink', 'mg', 15, 's', 1 ), 'cu' => array( 'Kupfer', 'mg', 1.5, 's', 1 ),
		'mn' => array( 'Mangan', 'mg', 5, 's', 1 ), 'se' => array( 'Selen', 'µg', 200, 's', 1 ),
		'bi' => array( 'Biotin', 'µg', 150, 'v', 1 ), 'jo' => array( 'Jod', 'µg', 150, 's', 1 ), 'cr' => array( 'Chrom', 'µg', 100, 's', 1 ), 'mo' => array( 'Molybdän', 'µg', 100, 's', 1 ), 'om' => array( 'Omega-3 (EPA und DHA)', 'mg', 1000, 's', 1 ),
		'ch' => array( 'Cholin', 'mg', 800, 'v', 0 ), 'al' => array( 'Alpha-Linolensäure (ALA)', 'g', 3, 'm', 0 ), 'o6' => array( 'Omega-6', 'g', 10, 'm', 0 ),
	);
}
// Grenzen je Stoff: array( Berg-Obergrenze, offizielle US-Grenze (IOM/NIH, tolerable Höchstmenge, bei Natrium der CDRR-Wert) ); null = keine. Nur Grenzen, die auch für Lebensmittel gelten.
function mxlm_grenzen() {
	return array(
		'zk' => array( 30, null ), 'va' => array( 1500, 3000 ), 'b1' => array( 50, null ), 'b2' => array( 3, null ), 'b3' => array( 30, null ), 'b5' => array( 10, null ), 'b6' => array( 5, 100 ), 'fo' => array( 600, null ),
		'bz' => array( 500, null ), 'vc' => array( 500, 2000 ), 'vd' => array( 250, 100 ), 've' => array( 30, null ), 'vk' => array( 300, null ), 'bi' => array( 300, null ),
		'ca' => array( 1000, 2500 ), 'mg' => array( 600, null ), 'na' => array( 3000, 2300 ), 'ph' => array( 1200, 4000 ), 'fe' => array( 18, 45 ), 'zn' => array( 30, 40 ), 'cu' => array( 2, 10 ),
		'mn' => array( 5, 11 ), 'se' => array( 200, 400 ), 'jo' => array( 300, 1100 ), 'cr' => array( 50, null ), 'mo' => array( 100, 2000 ), 'om' => array( 3000, null ),
		'ch' => array( 800, 3500 ), 'al' => array( 2, null ), 'o6' => array( 10, null ),
	);
}
// Der Wert nach Berg je Stoff (derselbe Wert steht in mxlm_stoffe); bei Spannen die untere Zahl. Eiweiß kommt aus mxlm_bedarf. Eisen und Calcium: Frauen nach den Wechseljahren und Männer, siehe dort.
function mxlm_minima() {
	return array( 'bs' => 30, 'va' => 850, 'b1' => 20, 'b2' => 2, 'b3' => 20, 'b5' => 10, 'b6' => 5, 'fo' => 400, 'bz' => 500, 'vc' => 200, 'vd' => 250, 've' => 15, 'vk' => 100, 'bi' => 150,
		'ca' => 1000, 'mg' => 400, 'kl' => 4700, 'na' => 3000, 'ph' => 550, 'fe' => 15, 'zn' => 15, 'cu' => 1.5, 'mn' => 5, 'se' => 200, 'jo' => 150, 'cr' => 100, 'mo' => 100, 'om' => 1000, 'ch' => 500, 'al' => 2 );
}
// Mein Bedarf: Ernährungsformen und Aktivität, daraus der persönliche Bedarf an Energie und Hauptnährstoffen
function mxlm_formen() { return array( 'normal' => 'Normal (ausgewogen)', 'mediterran' => 'Mediterran', 'lowcarb' => 'Low Carb', 'keto' => 'Keto', 'carnivore' => 'Carnivore', 'vegetarisch' => 'Vegetarisch', 'vegan' => 'Vegan' ); }
function mxlm_aktiv() { return array( 1 => array( 'Wenig Bewegung (meist sitzen)', 1.2 ), 2 => array( 'Etwas Bewegung im Alltag', 1.4 ), 3 => array( 'Viel Bewegung oder Sport', 1.6 ), 4 => array( 'Sehr viel Bewegung, körperliche Arbeit', 1.8 ) ); }
// Eine Zeile zum Aufklappen in „Mein Bedarf“: zugeklappt steht unter dem Namen, was eingestellt ist
function mxlm_zeile( $a, $ic, $nm, $kurz, $inhalt ) {
	return '<details class="mxes-ak" data-a="' . esc_attr( $a ) . '"><summary><span class="ic">' . $ic . '</span><span class="tx"><b>' . esc_html( $nm ) . '</b><small class="mxes-az">' . esc_html( $kurz ) . '</small></span></summary><div class="mxes-ab">' . $inhalt . '</div></details>';
}
// Alltag nach Dr. Berg: Fragen in „Mein Bedarf“ mit je drei Stufen (0, 1, 2). Stelle 2: Aufschlag aufs Minimum in Prozent je Stufe, Stelle 3: fester Aufschlag je Stufe (mg).
// Welche Stoffe betroffen sind, folgt Dr. Berg (Stress: Magnesium, Zink, B1, Kalium, B5, Vitamin C; Schwitzen: Natrium, Kalium, Magnesium; Kaffee, Tee, Alkohol: B1). Wie stark, ist eine vorsichtige Schätzung. Nie über das Optimum.
function mxlm_alltag() {
	return array(
		'kt' => array( 'Krafttraining', array( 'Nein', '1 bis 2 mal pro Woche', '3 mal und mehr' ), array(), array() ), // hebt das Eiweiß-Minimum: 1,6 / 1,8 / 2,0 g je kg
		'st' => array( 'Stress', array( 'Wenig', 'Mittel', 'Viel' ), array( 'mg' => 15, 'b1' => 25, 'b5' => 15, 'vc' => 15, 'zn' => 10, 'kl' => 5 ), array() ),
		'sl' => array( 'Schlaf', array( 'Gut', 'Mittel', 'Schlecht' ), array( 'mg' => 10, 'b1' => 10 ), array() ),
		'sw' => array( 'Schwitzen, Sauna, Hitze', array( 'Kaum', 'Regelmäßig', 'Stark, täglich' ), array(), array( 'na' => 500, 'kl' => 200, 'mg' => 20 ) ),
		'so' => array( 'Sonne auf der Haut', array( 'Kaum', 'Etwas', 'Viel' ), array( 'vd' => -25 ), array() ),
		'kf' => array( 'Kaffee, schwarzer Tee', array( 'Kaum', '2 bis 3 Tassen', '4 und mehr' ), array( 'b1' => 10, 'mg' => 5 ), array() ),
		'ak' => array( 'Alkohol', array( 'Selten oder nie', 'Mehrmals pro Woche', 'Täglich' ), array( 'b1' => 25, 'mg' => 10, 'zn' => 10, 'fo' => 10 ), array() ),
	);
}
// Gespeicherte Angaben sauber lesen (g = w oder m, alter, kg, cm, akt 1 bis 4, form, pf = Eiweiß-Faktor kraft oder sw, pk = eigener Eiweißwert in g je kg)
function mxlm_bd( $s ) {
	$b = isset( $s['bd'] ) && is_array( $s['bd'] ) ? $s['bd'] : array();
	$g = (string) ( $b['g'] ?? '' ); $f = (string) ( $b['form'] ?? 'normal' ); $a = (int) ( $b['akt'] ?? 2 );
	$alter = (int) ( $b['alter'] ?? 0 ); $kg = round( (float) ( $b['kg'] ?? 0 ), 1 ); $cm = (int) ( $b['cm'] ?? 0 );
	$o = array( 'g' => in_array( $g, array( 'w', 'm' ), true ) ? $g : '', 'alter' => $alter >= 14 && $alter <= 110 ? $alter : 0, 'kg' => $kg >= 30 && $kg <= 300 ? $kg : 0, 'cm' => $cm >= 120 && $cm <= 230 ? $cm : 0,
		'akt' => isset( mxlm_aktiv()[ $a ] ) ? $a : 2, 'form' => isset( mxlm_formen()[ $f ] ) ? ( ! empty( $s['ep']['berg'] ) && in_array( $f, array( 'normal', 'mediterran' ), true ) ? 'lowcarb' : $f ) : ( ! empty( $s['ep']['berg'] ) ? 'lowcarb' : 'normal' ), // „Nach Dr. Eric Berg“ rechnet mit Low Carb
		'pf' => 'sw' === (string) ( $b['pf'] ?? '' ) ? 'sw' : '', 'zl' => in_array( (string) ( $b['zl'] ?? '' ), array( 'ab', 'auf' ), true ) ? (string) $b['zl'] : '', 'wj' => ! empty( $b['wj'] ) ? 1 : 0, 'eh' => in_array( (int) ( $b['eh'] ?? 0 ), array( 0, 1, 2 ), true ) ? (int) ( $b['eh'] ?? 0 ) : 0, 'ks' => in_array( (int) ( $b['ks'] ?? 50 ), array( 0, 10, 20, 30, 50 ), true ) ? (int) ( $b['ks'] ?? 50 ) : 50,
		'pk' => round( (float) ( $b['pk'] ?? 0 ), 1 ) >= 0.8 && round( (float) ( $b['pk'] ?? 0 ), 1 ) <= 3.0 ? round( (float) $b['pk'], 1 ) : 0 );
	foreach ( array_keys( mxlm_alltag() ) as $k ) { $o[ $k ] = max( 0, min( 2, (int) ( $b[ $k ] ?? 0 ) ) ); }
	return $o;
}
// Bedarf an Energie und Hauptnährstoffen als feste Tagesziele, nach Nickis Vorgabe vom 10.11.2026:
// gerechnet für rund 70 kg und 2.000 kcal, Kohlenhydrate netto (ohne Ballaststoffe). Eiweiß wächst mit dem Körpergewicht, Fett mit der Energie.
// Energie: Grundumsatz nach Mifflin-St Jeor mal Aktivität, ohne Angaben 2.000 kcal.
function mxlm_bedarf( $s = null ) {
	$s = is_array( $s ) ? $s : ( function_exists( 'mxtb_set' ) ? mxtb_set() : array() );
	$b = mxlm_bd( $s ); $st = mxlm_stoffe();
	$pers = $b['g'] && $b['alter'] && $b['kg'] && $b['cm'];
	$kcal = 2000.0; $kg = $b['kg'] ? (float) $b['kg'] : 70.0;
	if ( $pers ) { $kcal = ( 10 * $b['kg'] + 6.25 * $b['cm'] - 5 * $b['alter'] + ( 'm' === $b['g'] ? 5 : -161 ) ) * mxlm_aktiv()[ $b['akt'] ][1]; $kcal = max( 1200, min( 4500, round( $kcal / 10 ) * 10 ) ); if ( 'ab' === $b['zl'] ) { $kcal = max( 1200, round( $kcal * 0.8 / 10 ) * 10 ); } elseif ( 'auf' === $b['zl'] ) { $kcal = min( 4500, round( $kcal * 1.1 / 10 ) * 10 ); } }
	// Kohlenhydrate netto höchstens (feste Obergrenze je Form), Eiweiß = Faktor mal Körpergewicht, Fett = der Rest der Energie.
	$khm = array( 'normal' => 100, 'keto' => 20, 'lowcarb' => 50, 'mediterran' => 50, 'vegetarisch' => 50, 'vegan' => 50, 'carnivore' => 5 )[ $b['form'] ];
	$fk = $b['pk'] ? (float) $b['pk'] : array( 1.6, 1.8, 2.0 )[ $b['kt'] ]; $fo = $b['pk'] ? (float) $b['pk'] : 2.2; // Eiweiß: Minimum 1,6 g je kg (mit Krafttraining 1,8 oder 2,0), Optimum 2,2 g je kg (oder eigener Wert)
	$pr = round( $fk * $kg ); $mn = mxlm_minima(); $mn['pr'] = (float) $pr;
	$ber = array();
	$w = array( 'en' => (float) $kcal, 'pr' => (float) $pr, 'ft' => (float) max( 20, round( ( $kcal - 4 * $pr - 4 * $khm ) / 9 ) ), 'kh' => (float) $khm, 'bs' => 'carnivore' === $b['form'] ? 0.0 : (float) $st['bs'][2], 'zk' => (float) min( $khm, 25 ), 'gf' => 0.0 );
	// Eisen und Calcium: Männer und Frauen nach den Wechseljahren (ab 51 oder angegeben) brauchen weniger Eisen, Frauen danach mehr Calcium (D-A-CH, NIH)
	$nach = 'w' === $b['g'] && ( $b['wj'] || $b['alter'] >= 51 );
	if ( 'm' === $b['g'] || $nach ) { $w['fe'] = 10.0; $mn['fe'] = 8.0; }
	if ( $nach ) { $w['ca'] = 1200.0; $mn['ca'] = 1200.0; }
	if ( 'sw' === $b['pf'] ) { $w['va'] = 3000.0; $mn['va'] = min( 1500.0, 3000.0 ); } // Schwangerschaft und Stillzeit: Vitamin A höchstens 3.000 µg
	// Alltag: Aufschläge aufs Minimum zusammenzählen (höchstens +60 %, Sonne höchstens -50 %), dann bei der Berg-Obergrenze deckeln
	$pz = array(); $fest = array(); $anp = array();
	foreach ( mxlm_alltag() as $k => $x ) {
		if ( ! $b[ $k ] ) { continue; }
		foreach ( $x[2] as $q => $v ) { $pz[ $q ] = ( $pz[ $q ] ?? 0 ) + $v * $b[ $k ]; }
		foreach ( $x[3] as $q => $v ) { $fest[ $q ] = ( $fest[ $q ] ?? 0 ) + $v * $b[ $k ]; }
	}
	foreach ( array_unique( array_merge( array_keys( $pz ), array_keys( $fest ) ) ) as $q ) {
		$alt = (float) ( $mn[ $q ] ?? 0 ); if ( $alt <= 0 ) { continue; }
		$gz = mxlm_grenzen(); $deck = max( (float) ( $w[ $q ] ?? $st[ $q ][2] ), (float) ( $gz[ $q ][0] ?? 0 ), 1.2 * $alt ); // Aufschlag höchstens bis zur Berg-Obergrenze (ohne Grenze 20 % über dem Wert)
		$neu = min( $deck, $alt * ( 1 + max( -50, min( 60, $pz[ $q ] ?? 0 ) ) / 100 ) + ( $fest[ $q ] ?? 0 ) );
		$neu = $neu >= 100 ? round( $neu / 10 ) * 10 : ( $neu >= 10 ? round( $neu ) : round( $neu, 1 ) );
		if ( abs( $neu - $alt ) > 1e-6 ) { $mn[ $q ] = (float) $neu; $anp[ $q ] = array( $alt, (float) $neu ); }
	}
	return array( 'w' => $w, 'b' => $ber, 'max' => array( 'kh', 'zk', 'o6' ), 'fk' => $fk, 'mn' => $mn, 'anp' => $anp, 'pro' => (float) round( $fo * $kg ), 'pers' => (bool) $pers, 'form' => $b['form'], 'kg' => $kg );
}
// Hinweis, wofür gerechnet wird
function mxlm_bedarf_hinweis( $b ) {
	return 'Gerechnet für ' . ( $b['pers'] ? '' : 'ca. ' ) . rtrim( rtrim( number_format( (float) $b['kg'], 1, ',', '.' ), '0' ), ',' ) . ' kg und ' . number_format( (float) $b['w']['en'], 0, ',', '.' ) . ' kcal am Tag ('
		. ( 'lowcarb' === $b['form'] ? 'Low Carb' : strtok( mxlm_formen()[ $b['form'] ], ' ' ) ) . '). Eiweiß ' . rtrim( rtrim( number_format( (float) $b['fk'], 1, ',', '' ), '0' ), ',' ) . ' g je kg mindestens.' . "\n\n" . 'Kohlenhydrate netto, also ohne Ballaststoffe.' . "\n\n" . 'Zielwerte orientiert nach Dr. Eric Berg.';
}
// Stoffe mit dem persönlichen Bedarf; bei Obergrenzen steht an Stelle 5 „max“, bei Bereichen an Stelle 6 array( von, bis )
function mxlm_stoffe_fuer( $s = null ) {
	$st = mxlm_stoffe(); $b = mxlm_bedarf( $s );
	foreach ( $b['w'] as $k => $v ) { $st[ $k ][2] = $v; }
	$st['pr'][2] = $b['pro'];
	foreach ( $st as $k => $x ) { $st[ $k ][5] = in_array( $k, $b['max'], true ) ? 'max' : ''; $st[ $k ][6] = $b['b'][ $k ] ?? ( mxlm_bereiche()[ $k ] ?? null ); $st[ $k ][7] = (float) ( $b['mn'][ $k ] ?? 0 ); if ( 'pr' !== $k && 'max' !== $st[ $k ][5] && $st[ $k ][7] > 0 && $st[ $k ][2] > 0 ) { $st[ $k ][2] = $st[ $k ][7]; } } // ein Wert nach Berg je Stoff (nur Eiweiß hat Minimum und Optimum)
	$st['kh'][0] = 'Kohlenhydrate (netto)';
	return $st;
}
// Reihenfolge der Werte in der Lebensmittel-Liste
function mxlm_reihe() {
	return array( 'en', 'pr', 'ft', 'kh', 'bs', 'zk', 'gf', 'va', 'b1', 'b2', 'b3', 'b5', 'b6', 'fo', 'bz', 'vc', 'vd', 've', 'vk', 'ca', 'mg', 'kl', 'na', 'ph', 'fe', 'zn', 'cu', 'mn', 'se', 'om', 'bi', 'jo', 'cr', 'mo' ); // om: EPA + DHA aus der USDA-Liste; Biotin, Jod, Chrom und Molybdän: Richtwerte, Mittel aus mehreren Ländertabellen
}
function mxlm_einheiten() { return array( 'st' => 'Stück', 'sc' => 'Scheibe', 'bl' => 'Blatt', 'hv' => 'Handvoll', 'po' => 'Portion', 'ta' => 'Tasse', 'gl' => 'Glas', 'g' => 'g', 'ml' => 'ml', 'el' => 'EL', 'tl' => 'TL' ); }
// Größe je Zeile: klein, normal, groß (gilt für Stück, Scheibe, Blatt, Handvoll, Portion, Glas; nicht für g, ml, EL, TL)
function mxlm_groessen() { return array( '' => array( 'normal', 1.0 ), 'k' => array( 'klein', 0.7 ), 'g' => array( 'groß', 1.4 ) ); }
// Übliche Einheiten, die in der erzeugten Liste fehlen (Gramm je Einheit). Die erste Einheit ist die Vorauswahl.
function mxlm_einheit_extra() {
	$n = array( 'hv' => 25, 'po' => 25 );
	$b = array( 'hv' => 40, 'po' => 125 );
	return array(
		'tomate' => array( 'st' => 120, 'sc' => 20 ), 'gurke' => array( 'sc' => 7, 'st' => 400 ), 'zwiebel' => array( 'st' => 100, 'sc' => 12 ), 'zitrone' => array( 'sc' => 8, 'st' => 60 ),
		'kopfsalat' => array( 'bl' => 8, 'po' => 50 ), 'eisbergsalat' => array( 'bl' => 15, 'po' => 50 ), 'romanasalat' => array( 'bl' => 12, 'po' => 50 ), 'pak_choi' => array( 'bl' => 20, 'po' => 100 ), 'spinat' => array( 'hv' => 30, 'po' => 100 ), 'rucola' => array( 'hv' => 20, 'po' => 30 ),
		'pizza' => array( 'st' => 50, 'po' => 400 ), 'ruehrkuchen' => array( 'st' => 80, 'sc' => 40 ),
		'mandeln' => $n, 'walnuesse' => $n, 'cashewkerne' => $n, 'haselnuesse' => $n, 'erdnuesse' => $n, 'pistazien' => $n, 'macadamia' => $n, 'pekannuesse' => $n, 'paranuesse' => array( 'st' => 5, 'hv' => 25 ),
		'sonnenblumenkerne' => array( 'hv' => 20 ), 'kuerbiskerne' => array( 'hv' => 20 ), 'rosinen' => array( 'hv' => 30 ),
		'erdbeeren' => array( 'hv' => 60, 'st' => 12, 'po' => 150 ), 'heidelbeeren' => $b, 'himbeeren' => $b, 'brombeeren' => $b, 'weintrauben' => array( 'hv' => 60, 'po' => 125 ), 'kirschen' => array( 'hv' => 50, 'po' => 125 ),
		'kartoffelchips' => array( 'hv' => 20, 'po' => 30 ), 'gummibaerchen' => array( 'hv' => 20, 'st' => 2, 'po' => 25 ), 'apfel' => array( 'st' => 180, 'sc' => 15 ), 'orange' => array( 'st' => 150, 'sc' => 15 ),
		'mozzarella' => array( 'st' => 125, 'sc' => 15 ), 'wassermelone' => array( 'sc' => 250, 'po' => 250 ), 'honigmelone' => array( 'sc' => 120, 'po' => 200 ), 'ananas' => array( 'sc' => 80, 'po' => 150 ),
	);
}
function mxlm_gruppen() { return array( 'xp' => 'Protein', 'xk' => 'Gesunde Kohlenhydrate', 'xu' => 'Ungesunde Kohlenhydrate', 'xf' => 'Fett & Gemüse', 'xs' => 'Sonstiges' ); }
function mxlm_slug( $n ) {
	$n = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $n ) : strtolower( (string) $n );
	$n = str_replace( array( 'ä', 'ö', 'ü', 'ß' ), array( 'ae', 'oe', 'ue', 'ss' ), $n );

	return trim( (string) preg_replace( '/[^a-z0-9]+/', '_', $n ), '_' );
}
// Feste Liste plus alles, was die KI schon nachgeschlagen hat
function mxlm_alle( $neu = false ) {
	static $a = null;
	if ( null !== $a && ! $neu ) { return $a; }
	require_once dirname( __DIR__ ) . '/data/lebensmittel.php';
	$a = mxlm_liste();
	foreach ( mxlm_einheit_extra() as $k => $u ) { if ( isset( $a[ $k ] ) ) { $a[ $k ][3] = $u + (array) $a[ $k ][3]; } }
	$ki = function_exists( 'get_option' ) ? get_option( 'mxlm_ki', array() ) : array();
	foreach ( (array) $ki as $k => $e ) {
		if ( ! isset( $a[ $k ] ) && is_array( $e ) && isset( $e[4] ) ) { $a[ $k ] = $e; }
	}
	// Getränke: Tasse und Glas statt Stück und Portion (auch bei Einträgen der KI)
	foreach ( $a as $k => $e ) {
		$nm = mb_strtolower( (string) $e[0] . ' ' . (string) $k );
		if ( ! ( preg_match( '/(?<![a-zäöüß])(kaffee|cappuccino|latte|espresso|macchiato|cola|limonade|smoothie|shake|kakao|getränk|brühe|drink|tee|mineralwasser|wasser(?!melone|kastanie))/u', $nm ) || preg_match( '/(saft|schorle|milch|wein|bier|sekt|tee)(?![a-zäöüß])/u', $nm ) ) || preg_match( '/schokolade|joghurt|quark|käse|pudding|spinat|eis(?!tee)/u', $nm ) ) { continue; }
		$u = (array) $e[3]; $tasse = (bool) preg_match( '/kaffee|cappuccino|latte|espresso|macchiato|tee|kakao|brühe/u', $nm );
		if ( ! isset( $u['ta'] ) && $tasse ) { $u = array( 'ta' => ( preg_match( '/espresso/u', $nm ) ? 40 : 200 ) ) + $u; }
		if ( ! isset( $u['gl'] ) ) { $u['gl'] = 250; }
		unset( $u['st'] ); if ( ! $tasse ) { unset( $u['po'] ); }
		$a[ $k ][3] = $tasse ? $u : array( 'gl' => $u['gl'] ) + $u;
	}
	// Geschnittenes: ein Stück ist ein Stück vom Ganzen, nicht die ganze Pizza oder der ganze Kuchen (auch bei Einträgen der KI)
	foreach ( $a as $k => $e ) {
		if ( preg_match( '/pizza|flammkuchen/', (string) $k ) ) { $a[ $k ][3] = array( 'st' => 50, 'po' => 400 ); }
		elseif ( preg_match( '/quiche|torte|kuchen/', (string) $k ) && ! preg_match( '/pfannkuchen|eierkuchen|reibekuchen|lebkuchen|kuchenteig/', (string) $k ) ) {
			$st = (float) ( $e[3]['st'] ?? 0 );
			if ( $st <= 0 || $st > 200 ) { $a[ $k ][3] = array( 'st' => 100 ) + (array) $e[3]; }
		}
	}

	return $a;
}
function mxlm_norm( $n ) { return trim( (string) preg_replace( '/\s+/u', ' ', function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $n ) : strtolower( (string) $n ) ) ); }
// Lebensmittel zu einem eingegebenen Namen finden (Name oder Suchwort, genau)
function mxlm_finde( $name ) {
	$n = mxlm_norm( $name );
	if ( '' === $n ) { return ''; }
	$a = mxlm_alle();
	foreach ( $a as $k => $e ) { if ( mxlm_norm( $e[0] ) === $n ) { return (string) $k; } }
	foreach ( $a as $k => $e ) { foreach ( explode( ',', (string) $e[1] ) as $w ) { if ( '' !== trim( $w ) && mxlm_norm( $w ) === $n ) { return (string) $k; } } }

	return '';
}
function mxlm_gramm( $id, $menge, $einheit, $gr = '' ) {
	$m = (float) $menge;
	if ( $m <= 0 ) { return 0.0; }
	if ( 'g' === $einheit || 'ml' === $einheit ) { return $m; }
	if ( 'el' === $einheit ) { return $m * 15; }
	if ( 'tl' === $einheit ) { return $m * 5; }
	$a = mxlm_alle();
	$m *= (float) ( mxlm_groessen()[ (string) $gr ][1] ?? 1 );
	$u = isset( $a[ $id ] ) ? (array) $a[ $id ][3] : array();
	$std = array( 'bl' => 10, 'hv' => 30, 'st' => (float) ( $u['po'] ?? ( $u['sc'] ?? ( $u['gl'] ?? 50 ) ) ), 'sc' => 30, 'po' => (float) ( $u['st'] ?? ( $u['gl'] ?? 100 ) ), 'gl' => 200 );

	return $m * (float) ( $u[ $einheit ] ?? ( $std[ $einheit ] ?? 0 ) );
}
// Nährwerte einer Liste von Einträgen (jeder: id, m Menge, e Einheit). Rückgabe: Stoff => Menge, dazu '_ohne' = Zahl der Einträge ohne Werte
function mxlm_rechne( $items ) {
	$a = mxlm_alle();
	$r = mxlm_reihe();
	$o = array( '_ohne' => 0 );
	foreach ( (array) $items as $it ) {
		$id = (string) ( $it['id'] ?? '' );
		$g = mxlm_gramm( $id, $it['m'] ?? 0, (string) ( $it['e'] ?? 'g' ), (string) ( $it['gr'] ?? '' ) );
		if ( ! isset( $a[ $id ] ) || $g <= 0 ) { $o['_ohne']++; continue; }
		foreach ( $r as $i => $k ) {
			$v = $a[ $id ][4][ $i ] ?? null;
			if ( null !== $v ) { $o[ $k ] = ( $o[ $k ] ?? 0 ) + (float) $v * $g / 100; }
		}
	}

	return $o;
}
// Einträge einer Mahlzeit aus dem Formular lesen und prüfen
function mxlm_post_items( $roh ) {
	$o = array();
	$eh = mxlm_einheiten();
	$gr = mxlm_gruppen();
	$a = mxlm_alle();
	foreach ( array_slice( (array) $roh, 0, 25 ) as $z ) {
		if ( ! is_array( $z ) ) { continue; }
		$n = mb_substr( trim( sanitize_text_field( wp_unslash( (string) ( $z['n'] ?? '' ) ) ) ), 0, 60 );
		if ( '' === $n ) { continue; }
		$id = sanitize_key( wp_unslash( (string) ( $z['id'] ?? '' ) ) );
		if ( ! isset( $a[ $id ] ) ) { $id = mxlm_finde( $n ); }
		$m = str_replace( ',', '.', trim( (string) wp_unslash( $z['m'] ?? '' ) ) );
		$m = is_numeric( $m ) ? round( max( 0, min( 5000, (float) $m ) ), 1 ) : 0;
		$e = sanitize_key( wp_unslash( (string) ( $z['e'] ?? 'g' ) ) );
		$g = sanitize_key( wp_unslash( (string) ( $z['g'] ?? '' ) ) );
		$gr1 = sanitize_key( wp_unslash( (string) ( $z['gr'] ?? '' ) ) );
		$o[] = array( 'gr' => in_array( $gr1, array( 'k', 'g' ), true ) ? $gr1 : '', 'n' => $n, 'id' => $id, 'm' => $m > 0 ? $m : '', 'e' => isset( $eh[ $e ] ) ? $e : 'g', 'g' => isset( $gr[ $g ] ) ? $g : ( isset( $a[ $id ] ) ? $a[ $id ][2] : 'xs' ) );
	}

	return $o;
}
// Ältere Mahlzeit (nur Namen in den Gruppen oder ein Text) als Einträge ohne Menge
function mxlm_aus_alt( $x ) {
	$o = array();
	$a = mxlm_alle();
	$da = false;
	foreach ( array( 'xp', 'xk', 'xu', 'xf', 'xs' ) as $g ) {
		foreach ( (array) ( $x[ $g ] ?? array() ) as $n ) {
			$n = trim( (string) $n );
			if ( '' === $n ) { continue; }
			$da = true;
			$id = mxlm_finde( $n );
			$o[] = array( 'n' => $n, 'id' => $id, 'm' => '', 'e' => 'g', 'g' => $g );
		}
	}
	if ( ! $da && '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) {
		foreach ( preg_split( '/[,\n;]+/', (string) $x['tx'] ) as $n ) {
			$n = mb_substr( trim( $n ), 0, 60 );
			if ( '' === $n ) { continue; }
			$id = mxlm_finde( $n );
			$o[] = array( 'n' => $n, 'id' => $id, 'm' => '', 'e' => 'g', 'g' => isset( $a[ $id ] ) ? $a[ $id ][2] : 'xs' );
		}
	}

	return array_slice( $o, 0, 25 );
}
function mxlm_zeile_html( $p, $i, $it ) {
	$a = mxlm_alle();
	$id = (string) ( $it['id'] ?? '' );
	$u = isset( $a[ $id ] ) ? array_keys( (array) $a[ $id ][3] ) : array();
	$ge = isset( $u['ta'] ) || isset( $u['gl'] );
	$u = array_values( array_unique( array_merge( $ge ? array() : array( 'st' ), $u, $ge ? array() : array( 'po' ), array( 'g', 'ml', 'el', 'tl' ) ) ) );
	$e = in_array( (string) ( $it['e'] ?? '' ), $u, true ) ? (string) $it['e'] : ( isset( $a[ $id ] ) ? (string) ( array_keys( (array) $a[ $id ][3] )[0] ?? 'st' ) : 'st' );
	$halb = in_array( $e, array( 'g', 'ml' ), true ) ? 'any' : '0.5';
	$g = (string) ( $it['g'] ?? 'xs' );
	$b = $p . '[it][' . $i . ']';
	$h = '<li class="mxlm-r" data-id="' . esc_attr( $id ) . '"><b>' . esc_html( (string) $it['n'] ) . '</b><button type="button" class="mxlm-x" aria-label="Entfernen">×</button>'
		. '<button type="button" class="mxlm-s" data-s="-" aria-label="Weniger">−</button><input type="number" inputmode="decimal" min="0" step="' . $halb . '" name="' . esc_attr( $b ) . '[m]" value="' . esc_attr( (string) ( $it['m'] ?? '' ) ) . '" placeholder="Menge" aria-label="Menge"><button type="button" class="mxlm-s" data-s="+" aria-label="Mehr">＋</button><select name="' . esc_attr( $b ) . '[e]" aria-label="Einheit">';
	foreach ( mxlm_einheiten() as $k => $l ) {
		if ( in_array( $k, $u, true ) ) { $h .= '<option value="' . $k . '"' . ( $k === $e ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
	}

	$fest = in_array( $e, array( 'g', 'ml', 'el', 'tl' ), true );
	$h .= '</select><select class="mxlm-gr" name="' . esc_attr( $b ) . '[gr]" aria-label="Größe"' . ( $fest ? ' disabled' : '' ) . '>';
	foreach ( mxlm_groessen() as $k => $l ) { $h .= '<option value="' . $k . '"' . ( $k === (string) ( $it['gr'] ?? '' ) ? ' selected' : '' ) . '>' . esc_html( $l[0] ) . '</option>'; }

	return $h . '</select><span class="kc"></span><input type="hidden" name="' . esc_attr( $b ) . '[g]" value="' . esc_attr( $g ) . '"><input type="hidden" name="' . esc_attr( $b ) . '[n]" value="' . esc_attr( (string) $it['n'] ) . '"><input type="hidden" name="' . esc_attr( $b ) . '[id]" value="' . esc_attr( $id ) . '"></li>';
}
// Eingabe-Block einer Mahlzeit: Lebensmittel hinzufügen, Liste mit Menge, Summe, Vorlagen
function mxlm_block_html( $p, $x, $vl ) {
	$items = isset( $x['it'] ) && is_array( $x['it'] ) ? $x['it'] : mxlm_aus_alt( $x );
	$h = '<div class="mxlm" data-p="' . esc_attr( $p ) . '"><div class="mxlm-in"><input type="text" class="mxlm-n" list="mxlm-dl" maxlength="60" autocomplete="off" placeholder="Lebensmittel, z. B. Ei"><button type="button" class="mxk-btn mxlm-add" aria-label="Hinzufügen">＋</button></div><ul class="mxlm-l">';
	foreach ( array_values( $items ) as $i => $it ) { $h .= mxlm_zeile_html( $p, 'a' . $i, $it ); }
	$h .= '</ul><p class="mxlm-sum mxk-small"></p><details class="mxlm-vd"><summary>⭐ Vorlagen</summary><div class="mxlm-vl"><select class="mxlm-vs" aria-label="Vorlagen">' . mxlm_vl_optionen( $vl ) . '</select><button type="button" class="mxk-btn mxk-btn2 mxlm-vsave">⭐ Als Vorlage speichern</button></div></details></div>';

	return $h;
}
function mxlm_vl_optionen( $vl ) {
	$h = '<option value="">⭐ Vorlage einfügen …</option>';
	foreach ( array_keys( (array) $vl ) as $n ) { $h .= '<option value="+' . esc_attr( $n ) . '">' . esc_html( $n ) . '</option>'; }
	foreach ( array_keys( (array) $vl ) as $n ) { $h .= '<option value="-' . esc_attr( $n ) . '">🗑 ' . esc_html( $n ) . ' löschen</option>'; }

	return $h;
}
function mxlm_vorlagen( $s = null ) {
	$s = is_array( $s ) ? $s : ( function_exists( 'mxtb_set' ) ? mxtb_set() : array() );

	return isset( $s['ern_vl'] ) && is_array( $s['ern_vl'] ) ? $s['ern_vl'] : array();
}
// Einmal pro Seite: Suchliste, Daten für das Skript, Gestaltung und Skript
function mxlm_kopf_html() {
	// Kleiner Lader in jedem Block: Die Ansicht wird mehrfach vorbereitet und nur ein Teil davon landet auf der Seite. Der Lader holt Daten, Gestaltung und Skript genau einmal nach.
	return '<script>(function(){if(window.mxLMl)return;window.mxLMl=1;var s=document.createElement("script");s.src=' . wp_json_encode( admin_url( 'admin-ajax.php?action=mxlm_kopf' ) ) . ';document.head.appendChild(s)})();</script>';
}
// Antwort des Laders als Skript: Daten setzen, Suchliste und Gestaltung einfügen, Skript starten
function mxlm_kopf_js() {
	$h = mxlm_kopf_inhalt();
	$js = '';
	if ( preg_match_all( '~<script>(.*?)</script>~s', $h, $m ) ) { $js = implode( "\n", $m[1] ); }
	$rest = preg_replace( '~<script>.*?</script>~s', '', $h );

	return 'document.body.insertAdjacentHTML("beforeend",' . wp_json_encode( $rest ) . ");\n" . $js;
}
function mxlm_kopf_inhalt() {
	$a = mxlm_alle();
	$js = array();
	$dl = '<datalist id="mxlm-dl">';
	foreach ( $a as $k => $e ) {
		$js[ $k ] = array( $e[0], $e[1], $e[2], (object) $e[3], array_slice( (array) $e[4], 0, 5 ) );
		$dl .= '<option value="' . esc_attr( $e[0] ) . '">';
	}
	$st = array();
	foreach ( mxlm_stoffe() as $k => $x ) { if ( 'm' !== $x[3] || 'pr' === $k ) { $st[ $k ] = array( $x[0], $x[1] ); } }
	$s = function_exists( 'mxtb_set' ) ? mxtb_set() : array();
	$c = array( 'u' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxlm' ), 'ki' => function_exists( 'mxw_claude' ) ? 1 : 0 );

	return $dl . '</datalist><script>window.mxLM=' . wp_json_encode( $js ) . ';window.mxVL=' . wp_json_encode( (object) mxlm_vorlagen( $s ) ) . ';window.mxINH=' . wp_json_encode( (object) ( isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array() ) )
		. ';window.mxST=' . wp_json_encode( $st ) . ';window.mxLMc=' . wp_json_encode( $c ) . ';</script>' . mxlm_css() . ( function_exists( 'mxes_css' ) ? mxes_css() : '' ) . ( function_exists( 'mxep_css' ) ? mxep_css() : '' )
		. ( function_exists( 'mxes_js_inner' ) ? str_replace( '/*MXEM*/', mxes_js_inner() . ( function_exists( 'mxep_js_inner' ) ? mxep_js_inner() : '' ), mxlm_js() ) : mxlm_js() );
}
function mxlm_css() {
	return <<<'HTML'
<style>
.mxtb .mxlm{margin:0 0 8px}
.mxtb .mxlm-in{display:grid;grid-template-columns:minmax(0,1fr) 52px;gap:8px;margin:0 0 8px}
.mxtb .mxlm-in input{min-height:48px;font-size:16px}
.mxtb .mxlm-add{min-height:48px;padding:0;font-size:22px;line-height:1}
.mxtb .mxlm-l{list-style:none;margin:0;padding:0}
.mxtb .mxlm-r{position:relative;display:grid;grid-template-columns:40px 56px 40px minmax(0,1fr);gap:6px;align-items:center;margin:0 0 8px;padding:10px;border:1px solid #ece6fb;border-radius:16px;background:#f8f5ff;list-style:none}
.mxtb .mxlm-r>b{grid-column:1/5;grid-row:1;min-width:0;font-size:15.5px;line-height:1.25;overflow-wrap:anywhere;color:#241457;padding-right:40px;min-height:30px;display:flex;align-items:center}
.mxtb .mxlm-r .mxlm-x{position:absolute;right:8px;top:8px}
.mxtb .mxlm-r .kc{grid-column:1/5;grid-row:3;line-height:1.4;font-size:12.5px;color:#5b34d1;font-weight:700}
.mxtb .mxlm-r>select.mxlm-gr{grid-column:3/5;grid-row:4}
.mxtb .mxlm-r>select[disabled]{opacity:.45}
.mxtb .mxlm-x{width:34px;height:34px;border-radius:50%!important;border:0!important;background:#efe9ff!important;color:#4b2fd0!important;font-size:20px;line-height:1;cursor:pointer;padding:0!important;justify-self:end;box-shadow:none!important}
.mxtb .mxlm-s{width:40px;height:40px;border-radius:50%!important;border:0!important;background:#e6dcff!important;color:#3a2594!important;font-size:20px;font-weight:700;line-height:1;cursor:pointer;padding:0!important;box-shadow:none!important}
.mxtb .mxlm-r>input[type=number],.mxtb .mxlm-r>select{min-height:42px;min-width:0;width:100%;box-sizing:border-box;font-size:15px;padding:4px 6px;margin:0;border-radius:12px}
.mxtb .mxlm-r>input[type=number]{text-align:center;font-weight:700;-moz-appearance:textfield}
.mxtb .mxlm-r>input[type=number]::-webkit-outer-spin-button,.mxtb .mxlm-r>input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
@media (min-width:700px){.mxtb .mxlm-r{grid-template-columns:minmax(0,1fr) 40px 64px 40px 130px 110px 34px;padding:10px 14px}.mxtb .mxlm-r>b{grid-column:1;grid-row:1;padding-right:0;min-height:0}.mxtb .mxlm-r .kc{grid-column:1;grid-row:2}.mxtb .mxlm-r>.mxlm-s,.mxtb .mxlm-r>input[type=number],.mxtb .mxlm-r>select{grid-row:1/3}.mxtb .mxlm-r>select.mxlm-gr{grid-column:6;grid-row:1/3}.mxtb .mxlm-r .mxlm-x{position:static;grid-column:7;grid-row:1/3}.mxtb .mxlm-in{max-width:560px}.mxtb .mxlm-vl{max-width:560px}}
.mxtb details.mxlm-vd{margin:0;border:0;background:none;padding:0}
.mxtb details.mxlm-vd>summary{cursor:pointer;font-size:13px;font-weight:700;color:#5b34d1;padding:6px 0;list-style:none}
.mxtb details.mxlm-vd>summary::-webkit-details-marker{display:none}
.mxtb .mxlm-mn{margin:8px 0 0;display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:6px 10px}.mxtb .mxlm-mn p{grid-column:1/-1}
.mxtb .mxlm-mn:empty{display:none}
.mxtb .mxlm-mn label{display:grid;grid-template-columns:minmax(0,1fr) 64px;gap:6px;align-items:center;margin:0;font-size:14px;background:#f6f3ff;border-radius:10px;padding:4px 4px 4px 10px}.mxtb .mxlm-mn label span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxtb .mxlm-mn input{min-height:42px;width:100%;box-sizing:border-box;font-size:15px;padding:4px 8px;margin:0}
.mxtb .mxlm-mn p{margin:0 0 4px;font-size:13px;font-weight:700;color:#5b34d1}
.mxtb .mxlm-sum{margin:2px 0 8px;font-weight:700;color:#2b1b6e}
.mxtb .mxlm-sum:empty{display:none}
.mxtb .mxlm-vl{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.mxtb .mxlm-vl select,.mxtb .mxlm-vl button{min-height:44px;min-width:0;width:100%;box-sizing:border-box;font-size:14px}
.mxtb details.mxlm-tag{margin:14px 0 4px;border:0;border-radius:16px;background:#f6f2ff;padding:0;overflow:hidden;box-shadow:0 2px 8px rgba(91,52,209,.18)}
.mxtb details.mxlm-tag>summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:52px;padding:8px 16px;background:linear-gradient(135deg,#2a1670,#5b34d1 55%,#e0b040);color:#fff!important;font-size:17px;font-weight:800}
.mxtb details.mxlm-tag>summary::-webkit-details-marker{display:none}
.mxtb details.mxlm-tag>summary::after{content:"▾";font-size:18px}
.mxtb details.mxlm-tag[open]>summary::after{content:"▴"}
.mxtb details.mxlm-tag>p,.mxtb details.mxlm-tag>.mxlm-tb{margin-left:14px;margin-right:14px}
.mxtb details.mxlm-tag>.mxlm-tb{padding-bottom:12px}
.mxtb .mxlm-tb table{width:100%;border-collapse:collapse;font-size:14px}
.mxtb .mxlm-tb h5{margin:14px 0 4px;padding:6px 10px;border-radius:10px;font-size:14.5px;color:#fff}
.mxtb .mxlm-tb h5.a{background:#2a1670}
.mxtb .mxlm-fw{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin-top:8px}@media (min-width:760px){.mxtb .mxlm-fw{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}}
.mxtb .mxlm-gz{border-radius:14px;padding:10px 12px;margin:10px 0;background:#fdecec;border:1px solid #f3c6c6;font-size:13px}.mxtb .mxlm-gz summary{font-weight:700;cursor:pointer}.mxtb .mxlm-gz ul{margin:6px 0 0;padding:0;list-style:none}.mxtb .mxlm-gz li{margin:2px 0}.mxtb .mxlm-gz li span{font-weight:700}
.mxtb .mxlm-fe{border-radius:14px;padding:10px 12px;background:#fff4e2;border:1px solid #f6e3c2}.mxtb .mxlm-fe.g{background:#f1ebff;border-color:#ded2fb}
.mxtb .mxlm-fe>summary{display:flex;justify-content:space-between;align-items:baseline;gap:8px;font-size:14.5px;font-weight:700;color:#241457;cursor:pointer}.mxtb .mxlm-fe[open]>summary{margin-bottom:6px}.mxtb .mxlm-fe>summary small{font-size:11.5px;font-weight:700;color:#6b6786;white-space:nowrap}
.mxtb .mxlm-fe>b{display:flex;justify-content:space-between;align-items:baseline;gap:8px;font-size:14.5px;color:#241457;margin-bottom:6px}.mxtb .mxlm-fe>b small{font-size:11.5px;font-weight:700;color:#6b6786;white-space:nowrap}
.mxtb .mxlm-fe ul{list-style:none!important;margin:0!important;padding:0!important}.mxtb .mxlm-fe li{display:grid;grid-template-columns:minmax(0,1fr) 70px 46px;gap:8px;align-items:center;padding:4px 0!important;margin:0!important;border-top:1px solid rgba(0,0,0,.06);font-size:13.5px;list-style:none!important}
.mxtb .mxlm-fe li::before{content:none!important}.mxtb .mxlm-fe li i{display:block;height:6px;border-radius:99px;background:rgba(0,0,0,.08);overflow:hidden}.mxtb .mxlm-fe li i b{display:block;height:100%;border-radius:99px;background:#e0962a}.mxtb .mxlm-fe.g li i b{background:#7c4dff}
.mxtb .mxlm-fe li em{font-style:normal;font-weight:800;text-align:right;white-space:nowrap}.mxtb .mxlm-fe p{margin:0;font-size:13.5px;font-weight:700;color:#1a7a3d}
.mxtb .mxlm-tb h5.m{background:#5b34d1}.mxtb .mxlm-tb h5.v{background:#d9710f}.mxtb .mxlm-tb h5.s{background:#0e8a8a}
.mxtb .mxlm-tb table{border:0!important;margin:0!important;background:none!important}.mxtb .mxlm-tb tr{background:none!important}.mxtb .mxlm-tb td{padding:5px 4px!important;border:0!important;border-bottom:1px solid #efeaff!important;vertical-align:middle;background:none!important}
.mxtb .mxlm-tb td.w{text-align:right;white-space:nowrap;font-weight:700}
.mxtb .mxlm-tb td.e{width:78px;padding:5px 8px!important;background:#fff4e2!important;border-bottom:1px solid #f6e3c2!important;text-align:right;white-space:nowrap}
.mxtb .mxlm-tb td.e span.kd{font-size:10.5px;font-weight:600;color:#a08860;white-space:normal;line-height:1.15;margin:0}
.mxtb .mxlm-tb td.e span{display:block;font-size:13px;font-weight:700;color:#7a4a00;margin-bottom:3px}
.mxtb .mxlm-tb td.e i{display:block;height:6px;border-radius:99px;background:#f3dfbb;overflow:hidden}.mxtb .mxlm-tb td.e i b{display:block;height:100%;border-radius:99px;background:#e0962a}.mxtb .mxlm-tb td.e i b.voll{background:#1a7a3d}.mxtb .mxlm-tb td.e i b.ueber{background:#c0392b}
.mxtb .mxlm-tb tr.kz td{font-size:11px;font-weight:800;color:#6b6786;padding:4px 8px!important;white-space:nowrap}.mxtb .mxlm-tb tr.kz td.e{color:#7a4a00;border-radius:8px 8px 0 0;text-align:center}.mxtb .mxlm-tb tr.kz td.p{text-align:right}
@media (max-width:600px){.mxtb .mxlm-tb tr.kz~tr td.p{width:58px}.mxtb .mxlm-tb tr.kz~tr .mxlm-bar{flex-direction:column-reverse;align-items:stretch;gap:3px}.mxtb .mxlm-tb tr.kz~tr .mxlm-bar i{flex:none;height:6px}.mxtb .mxlm-tb tr.kz~tr .mxlm-bar span{min-width:0}.mxtb .mxlm-tb td.e{width:58px;padding:5px 5px!important}.mxtb .mxlm-tb tr.kz td{font-size:10px;padding:4px 3px!important}}
.mxtb .mxlm-tb td.w small{display:block;font-weight:400;font-size:11.5px;color:#6b6786}
.mxtb .mxlm-tb td.w small{white-space:normal;max-width:128px;margin-left:auto;line-height:1.25}.mxtb .mxlm-tb td.w small.t{color:#5b34d1;font-weight:700;white-space:normal}
.mxtb .mxlm-tb td.p{width:38%}
.mxtb .mxlm-bar{display:flex;align-items:center;gap:6px}
.mxtb .mxlm-bar i{flex:1;height:8px;border-radius:99px;background:#eee9fb;overflow:hidden;display:block}
.mxtb .mxlm-bar i b{display:block;height:100%;border-radius:99px;background:#7c4dff}
.mxtb .mxlm-bar i{position:relative}.mxtb .mxlm-bar i u{position:absolute;top:0;bottom:0;width:2px;background:#241457;opacity:.55;text-decoration:none}.mxtb .mxlm-bar i b.mid{background:#6fbf73}
.mxtb .mxlm-bar i b.voll{background:#1a7a3d}.mxtb .mxlm-bar i b.ueber{background:#c0392b}
.mxtb .mxlm-bar span{flex:0 0 auto;min-width:46px;white-space:nowrap;text-align:right;font-weight:700;font-size:13px}.mxtb .mxlm-bar span.z{min-width:74px;font-size:12px}.mxtb .mxlm-zn{white-space:pre-line;margin:0 0 4px;padding:8px 10px;border-radius:10px;background:#f1ebff;color:#241457;font-size:12.5px;font-weight:700}
.mxtb .mxlm-ii{display:grid;grid-template-columns:minmax(0,1fr) 90px 34px 36px;gap:6px;align-items:center;margin:0 0 6px}
.mxtb .mxlm-ii:has(.eu){grid-template-columns:minmax(0,1fr) 80px 62px 36px}.mxtb .mxlm-ii .eu{padding:4px 2px!important}
.mxtb .mxlm-ii:has(.xu){grid-template-columns:minmax(0,1fr) 76px 84px 36px}
.mxtb .mxlm-ii select,.mxtb .mxlm-ii input{min-height:44px;min-width:0;width:100%;box-sizing:border-box;font-size:15px;padding:4px 8px}
.mxtb .mxlm-im{min-height:46px;width:100%;box-sizing:border-box;font-size:16px;margin:0 0 8px}
.mxtb .mxlm-ib{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:6px}
@media (max-width:420px){.mxtb .mxlm-vl{grid-template-columns:1fr}}
</style>
HTML;
}
function mxlm_js() {
	return <<<'HTML'
<script>(function(){if(window.mxLMi)return;window.mxLMi=1;
var DB=window.mxLM||{},VL=window.mxVL||{},INH=window.mxINH||{},ST=window.mxST||{},C=window.mxLMc||{},N=0,
UL={g:"g",ml:"ml",st:"Stück",sc:"Scheibe",bl:"Blatt",hv:"Handvoll",po:"Portion",ta:"Tasse",gl:"Glas",el:"EL",tl:"TL"},UO=["st","sc","bl","hv","po","ta","gl","g","ml","el","tl"],GF={"":1,k:0.7,g:1.4},
GL={xp:"Protein",xk:"Gesunde Kohlenhydrate",xu:"Ungesunde Kohlenhydrate",xf:"Fett & Gemüse",xs:"Sonstiges"};
function esc(s){return String(s==null?"":s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c]})}
function norm(s){return String(s).toLowerCase().replace(/\s+/g," ").trim()}
function find(n){n=norm(n);if(!n)return"";var k,a,i;for(k in DB){if(norm(DB[k][0])===n)return k}for(k in DB){a=DB[k][1]?String(DB[k][1]).split(","):[];for(i=0;i<a.length;i++){if(norm(a[i])===n)return k}}return""}
function units(id){var u=id&&DB[id]?DB[id][3]:{},no=!(u.ta||u.gl);return UO.filter(function(k){return(k!=="sc"&&k!=="gl"&&k!=="bl"&&k!=="hv"&&k!=="ta"&&k!=="st"&&k!=="po")||u[k]||((k==="st"||k==="po")&&no)})}
function fest(e){return e==="g"||e==="ml"||e==="el"||e==="tl"}
function erste(id){var u=id&&DB[id]?DB[id][3]:{},k;for(k in u)return k;return"st"}
function stp(e){return e==="g"||e==="ml"?"any":"0.5"}
function gramm(id,m,e,gr){m=parseFloat(String(m).replace(",","."));if(!(m>0))return 0;if(e==="g"||e==="ml")return m;if(e==="el")return m*15;if(e==="tl")return m*5;var u=id&&DB[id]?DB[id][3]:{};return m*(GF[gr||""]||1)*(u[e]||({st:u.po||u.sc||u.gl||50,sc:30,bl:10,hv:30,po:u.st||u.gl||100,gl:200}[e]||0))}
function row(p,it){var id=it.id&&DB[it.id]?it.id:"",us=units(id),e=it.e&&us.indexOf(it.e)>=0?it.e:erste(id),g=it.g&&GL[it.g]?it.g:(id?DB[id][2]:"xs"),b=p+"[it][n"+(N++)+"]",
h="<li class=\"mxlm-r\" data-id=\""+esc(id)+"\"><b>"+esc(it.n)+"</b><button type=\"button\" class=\"mxlm-x\" aria-label=\"Entfernen\">×</button><button type=\"button\" class=\"mxlm-s\" data-s=\"-\" aria-label=\"Weniger\">−</button><input type=\"number\" inputmode=\"decimal\" min=\"0\" step=\""+stp(e)+"\" name=\""+b+"[m]\" value=\""+esc(it.m)+"\" placeholder=\"Menge\" aria-label=\"Menge\"><button type=\"button\" class=\"mxlm-s\" data-s=\"+\" aria-label=\"Mehr\">＋</button><select name=\""+b+"[e]\" aria-label=\"Einheit\">";
us.forEach(function(u){h+="<option value=\""+u+"\""+(u===e?" selected":"")+">"+UL[u]+"</option>"});
h+="</select><select class=\"mxlm-gr\" name=\""+b+"[gr]\" aria-label=\"Größe\""+(fest(e)?" disabled":"")+">";[["","normal"],["k","klein"],["g","groß"]].forEach(function(x){h+="<option value=\""+x[0]+"\""+(x[0]===(it.gr||"")?" selected":"")+">"+x[1]+"</option>"});
return h+"</select><span class=\"kc\"></span><input type=\"hidden\" name=\""+b+"[g]\" value=\""+g+"\"><input type=\"hidden\" name=\""+b+"[n]\" value=\""+esc(it.n)+"\"><input type=\"hidden\" name=\""+b+"[id]\" value=\""+esc(id)+"\"></li>"}
function upd(box){var s=[0,0,0,0],oh=0,n=0;box.querySelectorAll(".mxlm-r").forEach(function(r){n++;var id=r.getAttribute("data-id"),m=r.querySelector("input[type=number]").value,e=r.querySelector("select").value,gs=r.querySelector(".mxlm-gr"),gr=gramm(id,m,e,gs&&!gs.disabled?gs.value:""),kc=r.querySelector(".kc");
if(id&&DB[id]&&gr>0){var v=DB[id][4],i;for(i=0;i<4;i++)s[i]+=(v[i]||0)*gr/100;s[3]-=Math.min((v[3]||0),(v[4]||0))*gr/100;var f=gr/100,kh=Math.max(0,(v[3]||0)-Math.min((v[3]||0),(v[4]||0)))*f;kc.textContent=Math.round((v[0]||0)*f)+" kcal"+(e==="g"||e==="ml"?"":" · "+Math.round(gr)+" g")+" · KH "+Math.round(kh*10)/10+" g · Eiweiß "+Math.round((v[1]||0)*f*10)/10+" g · Fett "+Math.round((v[2]||0)*f*10)/10+" g"}else{oh++;kc.textContent=id&&DB[id]?"Menge fehlt":"ohne Nährwerte"}});
var o=box.querySelector(".mxlm-sum");if(o)o.textContent=n&&oh<n?("Diese Mahlzeit: "+Math.round(s[0])+" kcal · "+Math.round(s[1])+" g Eiweiß · "+Math.round(s[3])+" g Kohlenhydrate · "+Math.round(s[2])+" g Fett"+(oh?" ("+oh+" ohne Werte)":"")):""}
function add(box,it){var l=box.querySelector(".mxlm-l");l.insertAdjacentHTML("beforeend",row(box.getAttribute("data-p"),it));upd(box);return l.lastElementChild}
function post(f,cb){var d=new FormData(),k;for(k in f)d.append(k,f[k]);d.append("_ajax_nonce",C.n);fetch(C.u,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){cb(j&&j.success?j.data:null,j&&!j.success?j.data:"")}).catch(function(){cb(null,"Keine Verbindung.")})}
function neu(box){var inp=box.querySelector(".mxlm-n"),n=inp.value.trim().slice(0,60),bt=box.querySelector(".mxlm-add");if(!n||bt.disabled)return;
var fin=function(id){var u=id&&DB[id]?DB[id][3]:{},it={n:id?DB[id][0]:n,id:id,m:1},r=add(box,it);inp.value="";var m=r.querySelector("input[type=number]");if(m){m.focus();try{m.select()}catch(x){}}},id=find(n);
if(id||!C.ki){fin(id);return}bt.disabled=true;bt.textContent="…";post({action:"mxlm_ki",name:n},function(d){bt.disabled=false;bt.textContent="＋";if(d&&d.id&&d.e){DB[d.id]=d.e;fin(d.id)}else fin("")})}
function items(box){var o=[];box.querySelectorAll(".mxlm-r").forEach(function(r){o.push({n:r.querySelector("b").textContent,id:r.getAttribute("data-id"),m:r.querySelector("input[type=number]").value,e:r.querySelector("select").value,gr:r.querySelector(".mxlm-gr").disabled?"":r.querySelector(".mxlm-gr").value,g:r.querySelector("input[type=hidden]").value})});return o}
function vlsync(){var h="<option value=\"\">⭐ Vorlage einfügen …</option>",k;for(k in VL)h+="<option value=\"+"+esc(k)+"\">"+esc(k)+"</option>";for(k in VL)h+="<option value=\"-"+esc(k)+"\">🗑 "+esc(k)+" löschen</option>";document.querySelectorAll(".mxlm-vs").forEach(function(s){s.innerHTML=h})}
function mn(z){var o=z.querySelector(".mxlm-mn");if(!o)return;var k=o.getAttribute("data-k"),alt={},h="",i=0;o.querySelectorAll("label").forEach(function(l){alt[l.getAttribute("data-n")]=l.querySelector("input[type=number]").value});z.querySelectorAll(".mxtb-mzc input[type=checkbox]:checked").forEach(function(c){var n=c.value;h+="<label data-n=\""+esc(n)+"\"><span>"+esc(n)+"</span><input type=\"number\" inputmode=\"decimal\" min=\"0\" step=\"any\" name=\"mzn["+k+"]["+i+"][v]\" value=\""+esc(alt[n]||1)+"\" aria-label=\"Anzahl\"><input type=\"hidden\" name=\"mzn["+k+"]["+(i++)+"][n]\" value=\""+esc(n)+"\"></label>"});o.innerHTML=h?"<p>Wie viele habe ich genommen?</p>"+h:""}
function mnall(){document.querySelectorAll(".mxtb-mz").forEach(mn)}
function rat(n){n=String(n).toLowerCase();var R=[[/d3.*k2|k2.*d3/,["vd","vk"]],[/magnesium/,["mg"]],[/kalium/,["kl"]],[/zin[kc]/,["zn"]],[/selen/,["se"]],[/kupfer|copper/,["cu"]],[/jod|iod/,["jo"]],[/biotin/,["bi"]],[/b ?12|cobalamin/,["bz"]],[/b ?1(?!\d)|thiamin|benfotiamin/,["b1"]],[/b ?2(?!\d)|riboflavin/,["b2"]],[/b ?3(?!\d)|niacin/,["b3"]],[/b ?5(?!\d)|pantothen/,["b5"]],[/b ?6(?!\d)/,["b6"]],[/fol(at|s)/,["fo"]],[/vitamin ?d|d3/,["vd"]],[/vitamin ?k|k2/,["vk"]],[/vitamin ?e/,["ve"]],[/vitamin ?c|ascorb/,["vc"]],[/vitamin ?a/,["va"]],[/cod liver|lebertran/,["va","vd","om"]],[/omega|fisch.l|krill|algen.l|epa|dha/,["om"]],[/calcium|kalzium/,["ca"]],[/eisen|iron/,["fe"]],[/mangan/,["mn"]],[/chrom/,["cr"]],[/molybd/,["mo"]]],i,o=[];for(i=0;i<R.length;i++)if(R[i][0].test(n)){R[i][1].forEach(function(k){if(ST[k])o.push(k)});break}return o}
function exS(){return {epa:["EPA (Omega-3)","mg"],dha:["DHA (Omega-3)","mg"],x:["Menge (anderer Stoff)","mg"]}}
var XU=[];function uNorm(u){u=String(u||"").trim().slice(0,12);return /^(mcg|ug|µg|μg)$/i.test(u)?"µg":u}
function exU(akt){var o=["mg","µg","g","IE","ml"],n,add=function(u){u=uNorm(u);if(u&&o.indexOf(u)<0)o.push(u)};for(n in INH)if(INH[n]&&INH[n].xu)add(INH[n].xu);XU.forEach(add);add(akt);return o}
function uF(u){return {"µg":1e-6,"mg":1e-3,"g":1}[u]||0}
function uOpt(k){var b=ST[k]?ST[k][1]:"",o=uF(b)?["µg","mg","g"]:[b];if(k==="vd")o.push("IE");return o}
function uRd(x){return parseFloat(Number(x).toPrecision(9))}
function uZu(k,v,u){var b=ST[k]?ST[k][1]:"";if(!u||u===b||!(v>0))return v;if(u==="IE")return uRd(v*40*uF(b)/1e-6);return uF(u)?uRd(v*uF(b)/uF(u)):v}
function uVon(k,v,u){var b=ST[k]?ST[k][1]:"";if(!u||u===b)return v;if(u==="IE")return uRd(v/40*1e-6/uF(b));return uF(u)?uRd(v*uF(u)/uF(b)):v}
function irow(k,v,d){var EX=exS(),ek,us="",xu=d&&d.xu,eu=d&&d.eu&&d.eu[k];if(ST[k]&&uOpt(k).length>1){us="<select class=\"u eu\" aria-label=\"Einheit\">";uOpt(k).forEach(function(q){us+="<option"+(q===(eu||ST[k][1])?" selected":"")+">"+q+"</option>"});us+="</select>";if(eu&&v>0)v=uZu(k,v,eu)}if(k==="x"){us="<select class=\"u xu\" aria-label=\"Einheit\">";exU(xu).forEach(function(q){us+="<option"+(q===(xu||"mg")?" selected":"")+">"+esc(q)+"</option>"});us+="<option value=\"__neu\">＋ eigene …</option></select>"}var h="<div class=\"mxlm-ii\"><select>",x;for(ek in EX)h+="<option value=\""+ek+"\""+(k===ek?" selected":"")+">"+EX[ek][0]+"</option>";for(x in ST)h+="<option value=\""+x+"\""+(x===k?" selected":"")+">"+esc(ST[x][0])+"</option>";return h+"</select><input type=\"number\" inputmode=\"decimal\" min=\"0\" step=\"any\" value=\""+esc(v)+"\" placeholder=\"Menge\">"+(us||"<span class=\"u\">"+esc(ST[k]?ST[k][1]:(EX[k]?"mg":""))+"</span>")+"<button type=\"button\" class=\"mxlm-x mxlm-ix\" aria-label=\"Entfernen\">×</button></div>"}
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var box=t.closest(".mxlm"),w=t.closest(".mxlm-inh");if(t.closest(".mxtb-all")){var za=t.closest(".mxtb-mz");setTimeout(function(){if(za)mn(za)},60)}
if(box){if(t.closest(".mxlm-add")){e.preventDefault();neu(box)}
else if(t.closest(".mxlm-x")){var r=t.closest(".mxlm-r");if(r){r.parentNode.removeChild(r);upd(box)}}
else if(t.closest(".mxlm-vsave")){e.preventDefault();var it=items(box);if(!it.length){alert("Füge zuerst Lebensmittel hinzu.");return}var nm=prompt("Name der Vorlage, zum Beispiel Frühstück");if(!nm||!nm.trim())return;post({action:"mxlm_vl",name:nm.trim().slice(0,40),items:JSON.stringify(it)},function(d,er){if(d){VL=d.vl||{};vlsync();alert("Vorlage gespeichert.")}else alert(er||"Das hat nicht geklappt.")})}}
else if(w){if(t.closest(".mxlm-iadd")){e.preventDefault();var first="",fk;for(fk in ST){if(fk!=="pr"){first=fk;break}}w.querySelector(".mxlm-ir").insertAdjacentHTML("beforeend",irow(first,""))}
else if(t.closest(".mxlm-ix")){var ir=t.closest(".mxlm-ii");ir.parentNode.removeChild(ir)}
else if(t.closest(".mxlm-isave")){e.preventDefault();var mn=w.querySelector(".mxlm-im").value,msg=w.querySelector(".mxlm-imsg"),o={};if(!mn){msg.textContent="Wähle zuerst ein Supplement.";return}w.querySelectorAll(".mxlm-ii").forEach(function(r){var v=parseFloat(String(r.querySelector("input").value).replace(",","."));if(v>0){var sk=r.querySelector("select").value,es=r.querySelector(".eu");if(es&&ST[sk]&&es.value!==ST[sk][1]){v=uVon(sk,v,es.value);(o.eu=o.eu||{})[sk]=es.value}o[sk]=v;if(sk==="x"){var xs=r.querySelector(".xu");if(xs&&xs.value&&xs.value!=="__neu")o.xu=uNorm(xs.value)}}});var leer=true,q;for(q in o){leer=false;break}if(leer&&!INH[mn]){msg.textContent="Trag bei mindestens einem Stoff die Menge ein.";return}
msg.textContent="Speichert …";post({action:"mxlm_inh",name:mn,w:JSON.stringify(o)},function(d,er){if(d){INH=d.inh||{};msg.textContent="✓ Gespeichert";mnall();if(typeof emInh==="function"&&w.classList.contains("mxes-sh"))emInh()}else msg.textContent=er||"Das hat nicht geklappt."})}}});
document.addEventListener("keydown",function(e){if(e.key==="Enter"&&e.target.classList&&e.target.classList.contains("mxlm-n")){e.preventDefault();var b=e.target.closest(".mxlm");if(b)neu(b)}});
document.addEventListener("input",function(e){var t=e.target;if(!t.closest)return;var b=t.closest(".mxlm");if(b&&t.closest(".mxlm-r"))upd(b)});
document.addEventListener("change",function(e){var t=e.target;if(!t.closest)return;var b=t.closest(".mxlm"),w=t.closest(".mxlm-inh");
if(b&&t.classList.contains("mxlm-n")){if(t.value.trim())neu(b);return}
if(t.type==="checkbox"&&t.closest(".mxtb-mzc")){mn(t.closest(".mxtb-mz"));return}
if(b&&t.classList.contains("mxlm-vs")){var v=t.value,nm=v.slice(1);t.value="";if(v.charAt(0)==="+"&&VL[nm]){VL[nm].forEach(function(it){add(b,it)})}else if(v.charAt(0)==="-"&&VL[nm]&&confirm("Vorlage „"+nm+"“ löschen?")){post({action:"mxlm_vl",name:nm,del:1},function(d){if(d){VL=d.vl||{};vlsync()}})}}
else if(b&&t.closest(".mxlm-r")){if(t.tagName==="SELECT"&&!t.classList.contains("mxlm-gr")){var ni=t.parentNode.querySelector("input[type=number]"),gq=t.parentNode.querySelector(".mxlm-gr");if(ni)ni.step=stp(t.value);if(gq)gq.disabled=fest(t.value)}upd(b)}
else if(w&&t.classList.contains("mxlm-im")){var R=w.querySelector(".mxlm-ir"),d=INH[t.value]||{},k,h="",g;for(k in d)if(k!=="xu"&&k!=="eu")h+=irow(k,d[k],d);if(!h&&t.value){g=rat(t.value);g.forEach(function(x){h+=irow(x,"")})}R.innerHTML=h;w.querySelector(".mxlm-imsg").textContent=t.value&&!h?"Kein Stoff erkannt. Mit ＋ Stoff fügst du einen hinzu.":"";var fi=R.querySelector("input");if(fi&&!fi.value)fi.focus()}
else if(w&&t.classList.contains("xu")){if(t.value==="__neu"){var nu=uNorm(prompt("Eigene Einheit, zum Beispiel FIP-E oder Mrd. KBE")||"");if(nu){XU.push(nu);var ri=t.parentNode,rw=ri.querySelector("input").value;ri.insertAdjacentHTML("afterend",irow("x",rw,{xu:nu}));ri.parentNode.removeChild(ri)}else t.value="mg"}}
else if(w&&t.closest(".mxlm-ii")&&t.tagName==="SELECT"&&!t.classList.contains("xu")&&!t.classList.contains("eu")){var ro=t.parentNode,rv=ro.querySelector("input").value;ro.insertAdjacentHTML("afterend",irow(t.value,rv));ro.parentNode.removeChild(ro)}});
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var kb=t.closest(".mxes-kib"),ku=t.closest(".mxes-kiu"),kx=t.closest(".mxes-kix");
if(kb){e.preventDefault();var c=kb.closest(".mxes-ki"),ta=c.querySelector(".mxes-kit"),pv=c.querySelector(".mxes-kiv");if(!ta.value.trim())return;kb.disabled=true;kb.textContent="Wird ausgewertet …";pv.innerHTML="";
post({action:"mxlm_text",text:ta.value},function(d,er){kb.disabled=false;kb.textContent="Auswerten";if(!d){pv.innerHTML="<p class=\"mxes-kie\">"+esc(er||"Das hat nicht geklappt.")+"</p>";return}var k;for(k in d.db)DB[k]=d.db[k];c.kiItems=d.items||[];kiShow(c,d.unklar||[])})}
else if(kx){var cx=kx.closest(".mxes-ki");if(cx&&cx.kiItems){cx.kiItems.splice(parseInt(kx.getAttribute("data-i"),10),1);kiShow(cx,cx.kiUn||[])}}
else if(ku){e.preventDefault();var cu=ku.closest(".mxes-ki"),its=cu.kiItems||[],hat=0;its.forEach(function(it){var z=document.querySelector(".mxes-c[data-zk=\""+it.k+"\"]"),bx=z?z.querySelector(".mxlm"):null;if(!bx&&z&&it.k==="snack"){var sb=z.querySelector(".mxes-sn");if(sb){sb.click();bx=z.querySelector(".mxlm")}}if(!bx)return;var r=add(bx,{n:it.n,id:it.id,m:it.m,e:it.e});hat++;var ni=r&&r.querySelector("input[type=number]");if(ni)ni.dispatchEvent(new Event("change",{bubbles:true}))});
cu.kiItems=[];cu.querySelector(".mxes-kiv").innerHTML="<p class=\"mxes-kiok\">✓ "+hat+" Einträge übernommen. Du kannst sie unten in den Mahlzeiten noch ändern.</p>";cu.querySelector(".mxes-kit").value=""}});
var KIM={frueh:"Frühstück",mittag:"Mittag",abendbrot:"Abendbrot",snack:"Snack"};
function kiShow(c,un){c.kiUn=un;var pv=c.querySelector(".mxes-kiv"),its=c.kiItems||[],h="";if(!its.length){pv.innerHTML="<p class=\"mxes-kie\">"+(un.length?"Das konnte ich nicht zuordnen: "+esc(un.join(", "))+". Schreib es bitte anders oder trag es unten von Hand ein.":"Ich habe nichts Essbares erkannt.")+"</p>";return}
var s=[0,0,0,0];h="<ul class=\"mxes-kil\">";its.forEach(function(it,i){var g=gramm(it.id,it.m,it.e,""),v=DB[it.id]?DB[it.id][4]:[],f=g/100,kh=Math.max(0,(v[3]||0)-Math.min(v[3]||0,v[4]||0))*f;s[0]+=(v[0]||0)*f;s[1]+=(v[1]||0)*f;s[2]+=(v[2]||0)*f;s[3]+=kh;
h+="<li><span class=\"m\">"+esc(KIM[it.k]||"Snack")+"</span><b>"+esc(it.n)+"</b><i>"+esc(String(it.m).replace(".",","))+" "+esc(UL[it.e]||it.e)+(fest(it.e)?"":" · "+Math.round(g)+" g")+"</i><small>"+Math.round((v[0]||0)*f)+" kcal · KH "+Math.round(kh*10)/10+" g · Eiweiß "+Math.round((v[1]||0)*f*10)/10+" g · Fett "+Math.round((v[2]||0)*f*10)/10+" g</small><button type=\"button\" class=\"mxes-kix\" data-i=\""+i+"\" aria-label=\"Entfernen\">×</button></li>"});
h+="</ul><p class=\"mxes-kis\">Zusammen: "+Math.round(s[0])+" kcal · KH "+Math.round(s[3])+" g · Eiweiß "+Math.round(s[1])+" g · Fett "+Math.round(s[2])+" g</p>"+(un.length?"<p class=\"mxes-kie\">Nicht erkannt: "+esc(un.join(", "))+"</p>":"")+"<button type=\"button\" class=\"mxes-kiu\">Alles übernehmen</button>";pv.innerHTML=h}

/*MXEM*/
document.addEventListener("toggle",function(e){var t=e.target;if(!t.classList||!t.classList.contains("mxlm-tag")||!t.open)return;var o=t.querySelector(".mxlm-tb");o.innerHTML="<p class=\"mxk-small\">Lädt …</p>";var fm=t.closest("form"),fd=fm?fm.querySelector("input[name=d]"):null;post({action:"mxlm_tag",d:fd&&fd.value?fd.value:t.getAttribute("data-d")},function(d,er){o.innerHTML=d&&d.html?d.html:"<p class=\"mxk-small\">"+esc(er||"Das hat nicht geklappt.")+"</p>"})},true);
function init(){document.querySelectorAll(".mxlm").forEach(upd);mnall()}if(document.readyState!=="loading")init();document.addEventListener("DOMContentLoaded",init);
})();</script>
HTML;
}

// Ältere KI-Einträge kennen die neuen Stoffe (Omega-3, Biotin, Jod, Chrom, Molybdän) noch nicht: beim Speichern eines Tages wird je Aufruf einer nachgeholt
function mxlm_ki_auffrischen( $f ) {
	if ( ! function_exists( 'get_option' ) ) { return false; }
	$ki = (array) get_option( 'mxlm_ki', array() ); $soll = count( mxlm_reihe() );
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) {
		foreach ( (array) ( $z['it'] ?? array() ) as $it ) {
			$id = (string) ( $it['id'] ?? '' );
			if ( '' === $id || ! isset( $ki[ $id ] ) || ! is_array( $ki[ $id ] ) || count( (array) ( $ki[ $id ][4] ?? array() ) ) >= $soll ) { continue; }
			$nm = (string) ( $ki[ $id ][0] ?? '' );
			if ( '' === $nm || mxlm_slug( $nm ) !== $id ) { continue; }
			if ( '' !== mxlm_ki_holen( $nm ) ) { mxlm_alle( true ); return true; }
			return false;
		}
	}
	return false;
}
// Unbekanntes Lebensmittel einmal von der KI nachschlagen lassen. Ergebnis gilt danach für alle. Rückgabe: Schlüssel oder ''.
function mxlm_ki_holen( $name ) {
	$name = mb_substr( trim( (string) $name ), 0, 60 );
	$k = mxlm_slug( $name );
	if ( '' === $k || ! function_exists( 'mxw_claude' ) ) { return ''; }
	$ki = (array) get_option( 'mxlm_ki', array() );
	if ( isset( $ki[ $k ] ) && ( ! is_array( $ki[ $k ] ) || ( count( (array) ( $ki[ $k ][4] ?? array() ) ) >= count( mxlm_reihe() ) && isset( $ki[ $k ][5] ) ) ) ) { return is_array( $ki[ $k ] ) ? $k : ''; } // false = schon gefragt, kein Lebensmittel; ältere Einträge ohne die neuen Stoffe werden einmal neu nachgeschlagen
	$uid = get_current_user_id();
	$heute = gmdate( 'Y-m-d' );
	$z = (array) get_user_meta( $uid, 'mxlm_kn', true );
	if ( ! user_can( $uid, 'manage_options' ) && (int) ( $z[ $heute ] ?? 0 ) >= 12 ) { return ''; }
	update_user_meta( $uid, 'mxlm_kn', array( $heute => (int) ( $z[ $heute ] ?? 0 ) + 1 ) );
	$r = mxlm_reihe();
	$st = mxlm_stoffe();
	$felder = array();
	foreach ( $r as $x ) { $felder[] = $x . ' = ' . $st[ $x ][0] . ' in ' . $st[ $x ][1]; }
	$sys = "Du bist eine Nährwert-Datenbank. Du bekommst den Namen eines Lebensmittels oder Gerichts auf Deutsch und gibst die üblichen Durchschnittswerte je 100 g zurück (verzehrfertig, so wie man es normalerweise isst).\n"
		. "Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n"
		. '{"ok":true,"name":"sauberer deutscher Name","gruppe":"xp|xk|xu|xf","stueck_g":Gramm eines Stücks oder null,"einheiten":{"Kürzel":Gramm},"portion_g":Gramm einer üblichen Portion,"w":{' . implode( ',', array_map( function ( $x ) { return '"' . $x . '":Zahl'; }, $r ) ) . "}}\n"
		. "einheiten: 2 bis 4 passende Haushaltseinheiten für dieses Lebensmittel mit Gramm (bei Getränken gilt 1 ml = 1 g). Kürzel: st Stück (ein einzelnes Stück, zum Beispiel eine einzelne Pommes, ein Apfel), sc Scheibe, bl Blatt, hv Handvoll, po Portion, ta Tasse, gl Glas. Die erste Einheit ist die natürlichste für dieses Lebensmittel (Kaffee: ta, Pommes: st).\n"
		. "stueck_g: bei Geschnittenem (Pizza, Kuchen, Torte, Quiche, Brot) das Gewicht EINES geschnittenen Stücks oder einer Scheibe, nie das Ganze.\n"
		. "Gruppe: xp = vor allem Eiweiß, xk = gesunde Kohlenhydrate (Vollkorn, Obst, Kartoffeln, Hülsenfrüchte), xu = ungesunde Kohlenhydrate (Zucker, Weißmehl, Süßes, Frittiertes, Alkohol), xf = Fett oder Gemüse.\n"
		. 'Felder in w: ' . implode( '; ', $felder ) . ". Gib für JEDES Feld eine Zahl an (üblicher Richtwert, 0 wenn nichts enthalten ist), nie null.\n"
		. 'Ist die Eingabe kein Lebensmittel, antworte genau mit {"ok":false}.';
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Lebensmittel: ' . $name ) ), 900, 'lebensmittel' );
	$e = $ok ? mxlm_ki_lesen( (string) $out, $name ) : null;
	if ( ! $ok ) { return ''; }
	$ki = (array) get_option( 'mxlm_ki', array() );
	if ( count( $ki ) > 3000 ) { $ki = array_slice( $ki, -2500, null, true ); }
	if ( ! $e && isset( $ki[ $k ] ) && is_array( $ki[ $k ] ) ) { return $k; } // Auffrischen misslungen: den alten Eintrag behalten
	$ki[ $k ] = $e ? $e : false;
	update_option( 'mxlm_ki', $ki, false );

	return $e ? $k : '';
}
// Freitext: "Was hattest du?" in einzelne Einträge zerlegen (Mahlzeit, Lebensmittel, Menge). Nährwerte kommen aus der Liste, die KI liefert nur Lebensmittel und Mengen.
function mxlm_text_ok() {
	return is_user_logged_in() && function_exists( 'mxw_claude' ) && ( current_user_can( 'manage_options' ) || get_option( 'mxlm_text_alle' ) );
}
function mxlm_text_holen( $text ) {
	$text = mb_substr( trim( (string) $text ), 0, 900 );
	if ( mb_strlen( $text ) < 3 ) { return array( 'fehler' => 'Schreib kurz auf, was du gegessen oder getrunken hast.' ); }
	$uid = get_current_user_id(); $heute = gmdate( 'Y-m-d' );
	$z = (array) get_user_meta( $uid, 'mxlm_tn', true );
	if ( ! user_can( $uid, 'manage_options' ) && (int) ( $z[ $heute ] ?? 0 ) >= 12 ) { return array( 'fehler' => 'Für heute sind die Eingaben per Text aufgebraucht. Morgen geht es weiter.' ); }
	update_user_meta( $uid, 'mxlm_tn', array( $heute => (int) ( $z[ $heute ] ?? 0 ) + 1 ) );
	$sys = "Du hilfst bei einem Ernährungstagebuch. Du bekommst einen freien Text auf Deutsch, was jemand heute gegessen oder getrunken hat, und zerlegst ihn in einzelne Lebensmittel.\n"
		. "Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n"
		. '{"items":[{"mahlzeit":"frueh|mittag|abendbrot|snack","name":"einfacher deutscher Name des Lebensmittels","menge":Zahl,"einheit":"st|sc|ta|gl|po|el|tl|g|ml","gramm":Gramm der gesamten Menge}]}' . "\n"
		. "Regeln: Ein Lebensmittel pro Eintrag, Gerichte in ihre Bestandteile zerlegen, wenn die Teile genannt werden (Käsebrot = Brot und Käse). Name einfach und allgemein (Ei, Zucchini, Cappuccino, Pommes frites, Olivenöl), ohne Mengen und Adjektive im Namen.\n"
		. "mahlzeit: frueh = Frühstück oder morgens, mittag = Mittagessen, abendbrot = Abendessen oder abends, snack = alles Zwischendurch, nachmittags oder ohne klare Zeit. Ohne Zeitangabe nimm die Mahlzeit des davor genannten Eintrags, sonst snack.\n"
		. "menge und einheit: so, wie die Person es sagt (2 Eier = 2 st, 5 Scheiben = 5 sc, 1 Cappuccino = 1 ta, 1 Glas Milch = 1 gl, 2 EL Öl = 2 el, 150 g Reis = 150 g).\n"
		. "gramm: deine realistische Schätzung des Gesamtgewichts dieser Menge in Gramm (bei Getränken 1 ml = 1 g). Beachte Wörter wie klein, groß, dünn, dick, halb, ein Stück. Beispiele: eine einzelne Pommes etwa 8 bis 10 g, eine dünne Zucchinischeibe etwa 10 bis 15 g, ein Ei etwa 55 g, ein Cappuccino etwa 150 bis 200 g.\n"
		. "Gib nur Dinge aus, die gegessen oder getrunken wurden. Höchstens 25 Einträge. Ist nichts Essbares im Text, antworte {\"items\":[]}.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $text ) ), 1800, 'lebensmittel' );
	if ( ! $ok ) { return array( 'fehler' => is_string( $out ) && '' !== $out ? $out : 'Gerade nicht erreichbar. Bitte gleich noch einmal.' ); }
	if ( ! preg_match( '/\{.*\}/s', (string) $out, $m ) ) { return array( 'fehler' => 'Das habe ich nicht verstanden. Schreib es bitte etwas einfacher.' ); }
	$j = json_decode( $m[0], true );
	if ( ! is_array( $j ) || ! isset( $j['items'] ) || ! is_array( $j['items'] ) ) { return array( 'fehler' => 'Das habe ich nicht verstanden. Schreib es bitte etwas einfacher.' ); }
	$o = array(); $unklar = array(); $db = array(); $ein = array( 'st', 'sc', 'ta', 'gl', 'po', 'el', 'tl', 'g', 'ml', 'bl', 'hv' );
	foreach ( array_slice( $j['items'], 0, 25 ) as $x ) {
		if ( ! is_array( $x ) ) { continue; }
		$n = mb_substr( trim( sanitize_text_field( (string) ( $x['name'] ?? '' ) ) ), 0, 60 );
		if ( '' === $n ) { continue; }
		$id = mxlm_finde( $n );
		if ( '' === $id ) { $id = mxlm_ki_holen( $n ); }
		$a = '' !== $id ? ( mxlm_alle()[ $id ] ?? ( (array) get_option( 'mxlm_ki', array() ) )[ $id ] ?? null ) : null;
		if ( ! is_array( $a ) ) { $unklar[] = $n; continue; }
		$mz = in_array( (string) ( $x['mahlzeit'] ?? '' ), array( 'frueh', 'mittag', 'abendbrot', 'snack' ), true ) ? (string) $x['mahlzeit'] : 'snack';
		$menge = is_numeric( $x['menge'] ?? null ) && (float) $x['menge'] > 0 ? min( 5000.0, (float) $x['menge'] ) : 1.0;
		$e = in_array( (string) ( $x['einheit'] ?? '' ), $ein, true ) ? (string) $x['einheit'] : 'st';
		$gk = is_numeric( $x['gramm'] ?? null ) && (float) $x['gramm'] > 0 ? min( 5000.0, (float) $x['gramm'] ) : 0.0;
		$u = (array) $a[3]; $fest = in_array( $e, array( 'g', 'ml', 'el', 'tl' ), true );
		$gr = $fest ? mxlm_gramm( $id, $menge, $e ) : ( isset( $u[ $e ] ) ? $menge * (float) $u[ $e ] : 0.0 );
		// Ohne passende Einheit für dieses Lebensmittel, oder wenn Liste und Schätzung der KI weit auseinander liegen: in Gramm eintragen
		if ( $gk > 0 && ( $gr <= 0 || $gr > 1.7 * $gk || $gr < $gk / 1.7 ) ) { $e = 'g'; $menge = round( $gk ); }
		elseif ( $gr <= 0 ) { $e = 'g'; $menge = $gk > 0 ? round( $gk ) : 100; }
		$o[] = array( 'k' => $mz, 'n' => (string) $a[0], 'id' => $id, 'm' => $menge, 'e' => $e, 'g' => (string) $a[2] );
		$db[ $id ] = array( $a[0], $a[1], $a[2], (object) $a[3], array_slice( (array) $a[4], 0, 5 ) );
	}

	return array( 'items' => $o, 'unklar' => $unklar, 'db' => (object) $db );
}
// Antwort der KI prüfen und in die Form der Liste bringen
function mxlm_ki_lesen( $out, $name ) {
	if ( ! preg_match( '/\{.*\}/s', $out, $m ) ) { return null; }
	$j = json_decode( $m[0], true );
	if ( ! is_array( $j ) || empty( $j['ok'] ) || ! is_array( $j['w'] ?? null ) ) { return null; }
	$max = array( 'en' => 900, 'pr' => 100, 'ft' => 100, 'kh' => 100, 'bs' => 100, 'zk' => 100, 'gf' => 100 );
	$w = array();
	foreach ( mxlm_reihe() as $x ) {
		$v = $j['w'][ $x ] ?? null;
		$w[] = is_numeric( $v ) && (float) $v >= 0 && (float) $v <= ( $max[ $x ] ?? 100000 ) ? round( (float) $v, 2 ) : null;
	}
	if ( null === $w[0] ) { return null; }
	$u = array();
	foreach ( (array) ( $j['einheiten'] ?? array() ) as $uk => $ug ) { if ( in_array( (string) $uk, array( 'st', 'sc', 'bl', 'hv', 'po', 'ta', 'gl' ), true ) && is_numeric( $ug ) && (float) $ug >= 1 && (float) $ug <= 2000 ) { $u[ (string) $uk ] = (int) round( (float) $ug ); } }
	if ( ! isset( $u['st'] ) && is_numeric( $j['stueck_g'] ?? null ) && (float) $j['stueck_g'] >= 1 && (float) $j['stueck_g'] <= 2000 ) { $u['st'] = (int) round( (float) $j['stueck_g'] ); }
	if ( ! isset( $u['po'] ) && ! isset( $u['ta'] ) && ! isset( $u['gl'] ) ) { $u['po'] = is_numeric( $j['portion_g'] ?? null ) && (float) $j['portion_g'] >= 1 && (float) $j['portion_g'] <= 2000 ? (int) round( (float) $j['portion_g'] ) : 100; }
	$g = in_array( (string) ( $j['gruppe'] ?? '' ), array( 'xp', 'xk', 'xu', 'xf' ), true ) ? (string) $j['gruppe'] : 'xs';
	$nm = mb_substr( trim( sanitize_text_field( (string) ( $j['name'] ?? '' ) ) ), 0, 60 );

	return array( '' !== $nm ? $nm : $name, mxlm_norm( $name ) === mxlm_norm( $nm ) ? '' : str_replace( ',', ' ', $name ), $g, $u, $w, 2 );
}

// Inhaltsstoffe der abgehakten Mittel eines Tages
function mxlm_mittel_summe( $f, $s ) {
	$inh = isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array();
	$o = array();
	foreach ( (array) ( $f['mi_z'] ?? array() ) as $zk => $l ) {
		foreach ( (array) $l as $n ) {
			$anz = (float) ( $f['mi_n'][ $zk ][ (string) $n ] ?? 1 );
			$mi = (array) ( $inh[ (string) $n ] ?? array() );
			if ( isset( $mi['epa'] ) || isset( $mi['dha'] ) ) { $mi['om'] = max( (float) ( $mi['om'] ?? 0 ), (float) ( $mi['epa'] ?? 0 ) + (float) ( $mi['dha'] ?? 0 ) ); unset( $mi['epa'], $mi['dha'] ); } /* EPA und DHA zählen zusammen als Omega-3; steht die Summe zusätzlich da, zählt sie nicht doppelt */
			foreach ( $mi as $k => $v ) { if ( 'x' === $k || 'xu' === $k || 'eu' === $k ) { continue; } /* eigene Menge: nur Anzeige, kein Nährwert */ $o[ $k ] = ( $o[ $k ] ?? 0 ) + (float) $v * $anz; }
		}
	}

	return $o;
}
// Tabelle "Nährwerte des Tages": Essen plus Mittel, mit Anteil an der Referenzmenge
function mxlm_tag_html( $f, $s ) {
	$sum = array();
	$ohne = 0;
	$mahl = 0;
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) {
		if ( ! is_array( $z ) ) { continue; }
		$mahl++;
		if ( isset( $z['it'] ) && is_array( $z['it'] ) ) {
			$r = mxlm_rechne( $z['it'] );
			$ohne += (int) $r['_ohne'];
			unset( $r['_ohne'] );
			foreach ( $r as $k => $v ) { $sum[ $k ] = ( $sum[ $k ] ?? 0 ) + $v; }
		} else {
			$alt = false;
			foreach ( array( 'kc' => 'en', 'kh' => 'kh', 'ep' => 'pr', 'fe' => 'ft' ) as $a => $k ) {
				if ( '' !== (string) ( $z[ $a ] ?? '' ) ) { $sum[ $k ] = ( $sum[ $k ] ?? 0 ) + (float) $z[ $a ]; $alt = true; }
			}
			if ( ! $alt ) { $ohne++; }
		}
	}
	$mi = mxlm_mittel_summe( $f, $s );
	if ( ! $sum && ! $mi ) {
		return '<p class="mxk-small">Noch keine Werte für diesen Tag. Trag bei den Mahlzeiten Lebensmittel mit Menge ein und speichere.</p>';
	}
	$st = mxlm_stoffe_fuer( $s ); $bdf = mxlm_bedarf( $s );
	$h0 = '<p class="mxlm-zn">🎯 ' . esc_html( mxlm_bedarf_hinweis( $bdf ) ) . '</p>';
	$kopf = array( 'm' => 'Energie und Hauptnährstoffe', 'v' => 'Vitamine', 's' => 'Mineralstoffe und Spurenelemente' );
	$zahl = function ( $v ) { return $v >= 100 ? number_format( $v, 0, ',', '.' ) : ( $v >= 10 ? rtrim( rtrim( number_format( $v, 1, ',', '.' ), '0' ), ',' ) : rtrim( rtrim( number_format( $v, 2, ',', '.' ), '0' ), ',' ) ); };
	$h = $h0; $fehl_e = array(); $fehl_g = array(); $grenz = array();
	$kl2 = function ( $val, $max, $x ) { $o = (float) $x[2]; $m = (float) ( $x[7] ?? 0 ); if ( $o <= 0 ) { return ''; } if ( $max ) { return $val > $o ? ' class="ueber"' : ''; } if ( $val >= $o ) { return ' class="voll"'; } return $m > 0 && $val >= $m ? ' class="mid"' : ''; };
	foreach ( $kopf as $b => $titel ) {
		$t = '';
		foreach ( $st as $k => $x ) {
			if ( $x[3] !== $b ) { continue; }
			$v = (float) ( $sum[ $k ] ?? 0 ) + (float) ( $mi[ $k ] ?? 0 );
			if ( 'kh' === $k ) { $v = max( 0, $v - (float) ( $sum['bs'] ?? 0 ) ); } // netto: ohne Ballaststoffe
			if ( $sum && $x[4] && $x[2] > 0 && 'max' !== ( $x[5] ?? '' ) && 'en' !== $k && empty( $x[6] ) ) { // Auswertung: was unter 75 % des Tagesziels bleibt
				$lim = ( $x[7] ?? 0 ) > 0 ? (float) $x[7] : 0.75 * $x[2]; // unter dem Wert nach Berg (ohne Wert: unter 75 % des Ziels)
				$p_e = 100 * (float) ( $sum[ $k ] ?? 0 ) / $lim; $p_g = 100 * $v / $lim;
				if ( $p_e < 100 ) { $fehl_e[] = array( $p_e, $x[0] ); } if ( $p_g < 100 ) { $fehl_g[] = array( $p_g, $x[0] ); }
			}
			$gr = mxlm_grenzen()[ $k ] ?? null;
			if ( $gr && $x[4] && $v > 0 ) {
				$ub = 'max' === ( $x[5] ?? '' ) && $x[2] > 0 && $v > (float) $x[2]; $uu = null !== $gr[1] && $v > $gr[1];
				if ( $ub && $uu ) { $grenz[] = array( $x[0], 'Grenze überschritten (Berg und USDA)' ); } elseif ( $uu ) { $grenz[] = array( $x[0], 'Obergrenze laut USDA überschritten' ); } elseif ( $ub ) { $grenz[] = array( $x[0], 'Grenze nach Berg überschritten' ); }
			}
			if ( 'va' === $k && 'sw' === ( mxlm_bd( $s )['pf'] ?? '' ) && $v > 3000 ) { $grenz[] = array( $x[0], 'in Schwangerschaft und Stillzeit nicht über 3.000 µg' ); }
			if ( $v <= 0 && ( ! $x[4] || ! $sum ) ) { continue; }
			$zus = ! empty( $mi[ $k ] ) ? '<small class="t">Essen ' . esc_html( $zahl( (float) ( $sum[ $k ] ?? 0 ) ) ) . ' + 💊 ' . esc_html( $zahl( (float) $mi[ $k ] ) ) . '</small>' : '';
			$nm = '<tr><td>' . esc_html( $x[0] ) . ( ! empty( $mi[ $k ] ) ? ' <span title="mit Supplementen">💊</span>' : '' ) . '</td><td class="w">' . esc_html( $zahl( $v ) . ' ' . $x[1] );
			if ( ! empty( $x[6] ) ) { // Bereich von bis: Balken bis zur Obergrenze, daneben steht, was noch fehlt oder wie viel es drüber ist
				list( $lo, $hi ) = $x[6]; $kl = $v > $hi ? 'ueber' : ( $v >= $lo ? 'voll' : '' );
				$tx = $v > $hi ? '+' . $zahl( round( $v - $hi ) ) . ' ' . $x[1] : ( $v >= $lo ? '✓ im Ziel' : 'noch ' . $zahl( round( $lo - $v ) ) . ' ' . $x[1] );
				$t .= $nm . '<small>Ziel ' . esc_html( $zahl( $lo ) . ' bis ' . $zahl( $hi ) . ' ' . $x[1] ) . '</small>' . $zus . '</td><td class="p"><div class="mxlm-bar"><i><b' . ( $kl ? ' class="' . $kl . '"' : '' ) . ' style="width:' . ( $hi > 0 ? min( 100, (int) round( 100 * $v / $hi ) ) : 100 ) . '%"></b></i><span class="z">' . esc_html( $tx ) . '</span></div></td></tr>';
				continue;
			}
			// Der Balken misst gegen den Wert nach Berg: ist er erreicht, steht der Balken bei 100 %. Ohne Wert (und bei Obergrenzen) zählt weiter das Ziel.
			$ref = ( $x[7] ?? 0 ) > 0 && $x[2] > 0 && 'max' !== ( $x[5] ?? '' ) ? (float) $x[7] : (float) $x[2];
			$pz = $ref > 0 ? (int) round( 100 * $v / $ref ) : -1;
			$ve = (float) ( $sum[ $k ] ?? 0 ); if ( 'kh' === $k ) { $ve = max( 0, $ve - (float) ( $sum['bs'] ?? 0 ) ); }
			$pe = $ref > 0 ? (int) round( 100 * $ve / $ref ) : -1; $emax = 'max' === ( $x[5] ?? '' );
			$kd = ! in_array( $k, mxlm_reihe(), true ); $tk = '';
			$pl = function ( $p ) { return $p > 100 ? '✓ 100 %' : $p . ' %'; };
			$ess = $mi ? '<td class="e">' . ( $kd ? '<span class="kd" title="Für diesen Stoff gibt es keine Werte in der Lebensmittel-Liste">keine Daten</span>' : '' ) . ( $pe >= 0 && ! $kd ? '<span>' . ( 0 === $pe && $ve > 0 ? '&lt;1 %' : $pl( $pe ) ) . '</span><i><b' . $kl2( $ve, $emax, $x ) . ' style="width:' . min( 100, $pe ) . '%"></b>' . $tk . '</i>' : '' ) . '</td>' : '';
			$t .= $nm . ( $x[2] > 0 ? '<small>' . ( ( $x[7] ?? 0 ) > 0 && 'max' !== ( $x[5] ?? '' ) ? ( abs( (float) $x[7] - (float) $x[2] ) < 1e-9 ? 'Ziel ' : 'Min ' . esc_html( $zahl( (float) $x[7] ) ) . ' · Optimal ' ) : ( 'max' === ( $x[5] ?? '' ) ? 'höchstens ' : 'von ' ) ) . esc_html( $zahl( (float) $x[2] ) . ' ' . $x[1] ) . '</small>' : '' ) . $zus . '</td>' . $ess . '<td class="p">'
				. ( $pz >= 0 ? '<div class="mxlm-bar"><i><b' . $kl2( $v, 'max' === ( $x[5] ?? '' ), $x ) . ' style="width:' . min( 100, $pz ) . '%"></b>' . $tk . '</i><span>' . $pl( $pz ) . '</span></div>' : '' ) . '</td></tr>';
		}
		if ( '' !== $t ) { $h .= '<h5 class="' . $b . '">' . esc_html( $titel ) . '</h5><table>' . ( $mi ? '<tr class="kz"><td></td><td></td><td class="e">🍽️ Essen</td><td class="p">mit 💊</td></tr>' : '' ) . $t . '</table>'; }
	}

	if ( ( (float) ( $sum['o6'] ?? 0 ) ) > 0 && ( (float) ( $sum['om'] ?? 0 ) / 1000 + (float) ( $sum['al'] ?? 0 ) ) > 0 ) {
		$h .= '<p class="mxk-small">Omega-6 zu Omega-3: ' . esc_html( rtrim( rtrim( number_format( (float) $sum['o6'] / ( (float) ( $sum['om'] ?? 0 ) / 1000 + (float) ( $sum['al'] ?? 0 ) ), 1, ',', '' ), '0' ), ',' ) ) . ' : 1 (Berg: etwa 1 : 1 bis 2 : 1)</p>';
	}
	if ( $sum ) {
		$liste = function ( $l, $titel, $kl ) {
			usort( $l, function ( $a, $b ) { return $a[0] <=> $b[0]; } ); $o = '';
			foreach ( $l as $z ) { $pz = (int) round( $z[0] ); $o .= '<li><span>' . esc_html( $z[1] ) . '</span><i><b style="width:' . max( 2, min( 100, $pz ) ) . '%"></b></i><em>' . ( 0 === $pz && $z[0] > 0 ? '&lt;1' : $pz ) . ' %</em></li>'; }
			return '<details class="mxlm-fe ' . $kl . '"><summary>' . $titel . '<small>' . ( $l ? count( $l ) . ' unter dem Ziel' : '✓ alles im Ziel' ) . '</small></summary>' . ( $l ? '<ul>' . $o . '</ul>' : '<p>✓ Alles erreicht.</p>' ) . '</details>';
		};
		$h .= '<h5 class="a">Was heute zu kurz kommt</h5><div class="mxlm-fw">' . $liste( $fehl_e, '🍽️ Nur aus dem Essen', 'e' ) . ( $mi ? $liste( $fehl_g, '💊 Mit Supplementen', 'g' ) : '' ) . '</div>';
	}
	if ( $grenz ) {
		$h .= '<details class="mxlm-gz"><summary>⚠️ Grenzen überschritten (' . count( $grenz ) . ')</summary><ul>';
		foreach ( $grenz as $g ) { $h .= '<li><span>' . esc_html( $g[0] ) . '</span> ' . esc_html( $g[1] ) . '</li>'; }
		$h .= '</ul></details>';
	}
	return $h . '<p class="mxk-small" style="margin:10px 0 0">Unter jedem Wert steht dein Ziel nach Dr. Berg, der Balken zeigt den Anteil davon: bei 100 % ist es erreicht (nur beim Eiweiß gibt es Minimum und Optimum). Die Werte der Lebensmittel sind Durchschnittswerte, Biotin, Jod, Chrom und Molybdän sind Richtwerte aus mehreren Ländern. ' . esc_html( mxlm_bedarf_hinweis( $bdf ) )
		. ( $ohne ? ' ' . (int) $ohne . ( 1 === $ohne ? ' Eintrag ist' : ' Einträge sind' ) . ' ohne Menge oder ohne Nährwerte und zählt hier nicht mit.' : '' )
		. ( $mi ? ' 💊 = mit Supplementen.' : '' ) . '</p>';
}
function mxlm_tag_details( $d ) {
	return '<details class="mxtb-det mxlm-tag" data-d="' . esc_attr( $d ) . '"><summary>📊 Nährwerte des Tages</summary><div class="mxlm-tb"></div></details>';
}
// Mittel: Anzahl je abgehaktem Mittel (nur für Mittel mit eingetragenen Inhaltsstoffen), das Skript hält die Liste aktuell
function mxlm_mn_html( $zk, $sel, $f, $s ) {
	$inh = isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array();
	$h = '';
	$i = 0;
	foreach ( (array) $sel as $n ) {
		$v = (float) ( $f['mi_n'][ $zk ][ (string) $n ] ?? 1 );
		$h .= '<label data-n="' . esc_attr( $n ) . '"><span>' . esc_html( $n ) . '</span><input type="number" inputmode="decimal" min="0" step="any" name="mzn[' . esc_attr( $zk ) . '][' . $i . '][v]" value="' . esc_attr( (string) $v ) . '" aria-label="Anzahl"><input type="hidden" name="mzn[' . esc_attr( $zk ) . '][' . $i++ . '][n]" value="' . esc_attr( $n ) . '"></label>';
	}

	return '<div class="mxlm-mn" data-k="' . esc_attr( $zk ) . '">' . ( '' !== $h ? '<p>Wie viele habe ich genommen?</p>' . $h : '' ) . '</div>';
}
// Anzahl aus dem Formular: Zeit => Name => Anzahl (nur was abgehakt ist und nicht 1 ist)
function mxlm_mn_post( $roh, $mz ) {
	$o = array();
	foreach ( (array) $roh as $zk => $l ) {
		$zk = sanitize_key( (string) $zk );
		foreach ( array_slice( (array) $l, 0, 80 ) as $z ) {
			if ( ! is_array( $z ) ) { continue; }
			$n = sanitize_text_field( wp_unslash( (string) ( $z['n'] ?? '' ) ) );
			$v = str_replace( ',', '.', trim( (string) wp_unslash( $z['v'] ?? '' ) ) );
			if ( ! in_array( $n, (array) ( $mz[ $zk ] ?? array() ), true ) || ! is_numeric( $v ) ) { continue; }
			$v = round( max( 0, min( 50, (float) $v ) ), 2 );
			if ( 1.0 !== $v ) { $o[ $zk ][ $n ] = $v; }
		}
	}

	return $o;
}
// Mittel: einmal eintragen, was in einer Einnahme steckt
function mxlm_inh_html( $namen ) {
	if ( ! $namen ) { return ''; }
	$h = '<details class="mxtb-det mxlm-inh"><summary>🧪 Inhaltsstoffe meiner Supplemente</summary><p class="mxk-small" style="margin:6px 0 8px">Wähle ein Supplement und trag ein, was in <b>einer</b> Kapsel, Tablette oder Portion steckt (steht auf dem Etikett). Dann zählt es bei den Nährwerten des Tages mit. Vitamin D: 1 µg = 40 IE.</p><select class="mxlm-im"><option value="">Supplement wählen …</option>';
	foreach ( $namen as $n ) { $h .= '<option value="' . esc_attr( $n ) . '">' . esc_html( $n ) . '</option>'; }

	return $h . '</select><div class="mxlm-ir"></div><div class="mxlm-ib"><button type="button" class="mxk-btn mxk-btn2 mxlm-iadd">＋ Stoff</button><button type="button" class="mxk-btn mxlm-isave">Speichern</button><span class="mxk-small mxlm-imsg"></span></div></details>';
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'wp_ajax_mxlm_kopf', function () {
		if ( ! is_user_logged_in() ) { status_header( 403 ); exit; }
		nocache_headers();
		header( 'Content-Type: application/javascript; charset=utf-8' );
		echo mxlm_kopf_js(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	} );
	add_action( 'wp_ajax_mxlm_ki', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Kein Zugriff.' ); }
		$n = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 60 );
		$id = mxlm_finde( $n );
		if ( '' === $id ) { $id = mxlm_ki_holen( $n ); }
		if ( '' === $id ) { wp_send_json_error( 'Keine Werte gefunden.' ); }
		$a = (array) get_option( 'mxlm_ki', array() );
		$e = mxlm_alle()[ $id ] ?? ( $a[ $id ] ?? null );
		if ( ! is_array( $e ) ) { wp_send_json_error( 'Keine Werte gefunden.' ); }
		wp_send_json_success( array( 'id' => $id, 'e' => array( $e[0], $e[1], $e[2], (object) $e[3], array_slice( (array) $e[4], 0, 5 ) ) ) );
	} );
	add_action( 'wp_ajax_mxlm_text', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! mxlm_text_ok() ) { wp_send_json_error( 'Das ist gerade nicht möglich.' ); }
		if ( function_exists( 'mxco_limit' ) && ! mxco_limit( get_current_user_id(), 30 ) ) { wp_send_json_error( 'Zu viele Eingaben in kurzer Zeit. Bitte kurz warten.' ); }
		$r = mxlm_text_holen( wp_unslash( $_POST['text'] ?? '' ) );
		if ( isset( $r['fehler'] ) ) { wp_send_json_error( $r['fehler'] ); }
		wp_send_json_success( $r );
	} );
	add_action( 'wp_ajax_mxlm_vl', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_set' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		$s = mxtb_set();
		$vl = mxlm_vorlagen( $s );
		$n = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 40 );
		if ( '' === $n ) { wp_send_json_error( 'Gib der Vorlage einen Namen.' ); }
		if ( ! empty( $_POST['del'] ) ) {
			unset( $vl[ $n ] );
		} else {
			$it = mxlm_post_items( json_decode( (string) wp_unslash( $_POST['items'] ?? '' ), true ) );
			if ( ! $it ) { wp_send_json_error( 'Die Vorlage ist leer.' ); }
			if ( ! isset( $vl[ $n ] ) && count( $vl ) >= 30 ) { wp_send_json_error( 'Du hast schon 30 Vorlagen. Lösche zuerst eine.' ); }
			$vl[ $n ] = $it;
		}
		$s['ern_vl'] = $vl;
		mxtb_set_save( $s );
		wp_send_json_success( array( 'vl' => (object) $vl ) );
	} );
	add_action( 'wp_ajax_mxlm_inh', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_set' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		$s = mxtb_set();
		$inh = isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array();
		$n = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 40 );
		if ( '' === $n ) { wp_send_json_error( 'Wähle zuerst ein Supplement.' ); }
		$st = mxlm_stoffe();
		$w = array();
		foreach ( (array) json_decode( (string) wp_unslash( $_POST['w'] ?? '' ), true ) as $k => $v ) {
			$k = sanitize_key( (string) $k );
			if ( ( isset( $st[ $k ] ) || in_array( $k, array( 'x', 'epa', 'dha' ), true ) ) && is_numeric( $v ) && (float) $v > 0 ) { $w[ $k ] = round( min( 10000000, (float) $v ), 4 ); }
		}
		$roh = json_decode( (string) wp_unslash( $_POST['w'] ?? '' ), true ); $eu = array();
		foreach ( (array) ( is_array( $roh ) ? ( $roh['eu'] ?? array() ) : array() ) as $k => $u ) { $k = sanitize_key( (string) $k ); if ( isset( $w[ $k ], $st[ $k ] ) && in_array( $u, array( 'µg', 'mg', 'g', 'IE' ), true ) && $u !== $st[ $k ][1] ) { $eu[ $k ] = $u; } }
		if ( $eu ) { $w['eu'] = $eu; } // Anzeige in der gewählten Einheit, gerechnet wird in der Grundeinheit
		$xu = (string) ( json_decode( (string) wp_unslash( $_POST['w'] ?? '' ), true )['xu'] ?? '' );
		$xu = mb_substr( trim( sanitize_text_field( $xu ) ), 0, 12 ); if ( preg_match( '/^(mcg|ug|µg|μg)$/iu', $xu ) ) { $xu = 'µg'; }
		if ( isset( $w['x'] ) && '' !== $xu && 'mg' !== $xu ) { $w['xu'] = $xu; } // eigene Einheit, Standard ist mg
		if ( $w ) { $inh[ $n ] = $w; } else { unset( $inh[ $n ] ); }
		$s['mi_inh'] = array_slice( $inh, 0, 80, true );
		mxtb_set_save( $s );
		wp_send_json_success( array( 'inh' => (object) $s['mi_inh'] ) );
	} );
	add_action( 'wp_ajax_mxlm_tag', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_eintraege' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		$d = mxtb_datum( $_POST['d'] ?? '' );
		$e = mxtb_eintraege();
		wp_send_json_success( array( 'html' => mxlm_tag_html( (array) ( $e[ $d ]['f'] ?? array() ), mxtb_set() ) ) );
	} );
}
