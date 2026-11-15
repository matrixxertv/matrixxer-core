<?php
/**
 * Landkarte für Deep Dive 3 „Alle Glaubenssätze“: feste Liste aller Oberthemen und Unterthemen, dazu der Fortschritt je Unterthema.
 *
 * - Jedes Gespräch nimmt EIN Unterthema (g_unter) und geht es mit festen Suchfragen („Sonden“) durch, bis nichts Neues mehr kommt.
 * - Fortschritt je Unterthema = gefundene Sätze / (gefundene + von der KI geschätzte offene Sätze). Fünf gefunden, fünf vermutet offen: 50 %.
 *   Erst wenn alle Suchfragen durch sind und die KI „ausgeschöpft“ meldet, steht das Unterthema auf 100 %. Vorher höchstens 95 %.
 * - Gefundene Sätze zählen an den Glaubenssätzen selbst (Feld 'ut' = Unterthema, 'th' = Oberthema). Gespeichert wird je Person nur die Schätzung
 *   und der Stand der Suchfragen: user_meta „mxgk_stand“ (Schlüssel „Oberthema|Unterthema“).
 * - Die Liste zum Ausklappen steht ganz unten in Deep Dive 3 (mxgk_html). Ein Tipp auf „Hier starten“ beginnt ein Gespräch zu diesem Unterthema.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Oberthema => Unterthemen (die Oberthemen sind die der Glaubenssatz-Liste, siehe mxbo_glaub_themen)
function mxgk_karte_fest() {
	return array(
		'Geld' => array( 'Geld verdienen', 'Geld ausgeben und genießen', 'Besitz und Reichtum', 'Schulden und Verlust', 'Sparen und Vorsorge', 'Geld und andere Menschen', 'Wert, Preise und Bezahlung', 'Was die Familie über Geld sagte' ),
		'Beziehung und Liebe' => array( 'Liebenswert sein', 'Nähe und Bindung', 'Verlassenwerden und Verlust', 'Vertrauen in den Partner', 'Körperlichkeit und Sexualität', 'Grenzen in der Beziehung', 'Treue und Eifersucht', 'Alleinsein', 'Rollen in der Partnerschaft' ),
		'Arbeit und Erfolg' => array( 'Leistung und Pflicht', 'Erfolg und Sichtbarkeit', 'Scheitern und Fehler', 'Chef und Autorität', 'Berufung und Sinn', 'Anerkennung und Lob', 'Konkurrenz und Vergleich', 'Selbstständigkeit und Risiko', 'Pause und Erholung' ),
		'Körper und Gesundheit' => array( 'Aussehen und Gewicht', 'Krankheit und Schmerz', 'Älterwerden und Tod', 'Essen und Kontrolle', 'Energie und Erschöpfung', 'Ärzte und Medizin', 'Schlaf und Ruhe', 'Dem Körper vertrauen' ),
		'Sicherheit' => array( 'Finanzielle Sicherheit', 'Sicherheit im Körper und Gesundheit', 'Sicherheit in Beziehungen', 'Zuhause und Ort', 'Zukunft und Planbarkeit', 'Kontrolle und Vorhersehbarkeit', 'Schutz vor Gefahr', 'Geborgenheit und Halt' ),
		'Eigener Wert' => array( 'Gut genug sein', 'Gesehen und wichtig sein', 'Fehler haben dürfen', 'Schuld und Scham', 'Vergleich mit anderen', 'Das eigene Aussehen', 'Lob und Komplimente annehmen', 'Die eigene Meinung und Stimme' ),
		'Familie' => array( 'Mutter', 'Vater', 'Geschwister', 'Meine Rolle in der Familie', 'Eigene Kinder und Elternschaft', 'Familienmuster und Erbe', 'Herkunft und Zugehörigkeit', 'Loyalität und Abgrenzung' ),
		'Freiheit' => array( 'Eigene Entscheidungen treffen', 'Nein sagen und Grenzen', 'Verpflichtung und Gebundensein', 'Anderen gefallen müssen', 'Zeit und Selbstbestimmung', 'Anders sein dürfen', 'Mut und Veränderung', 'Regeln und Autorität' ),
		'Konflikt und Streit' => array( 'Wut fühlen und zeigen', 'Streit vermeiden', 'Kritik bekommen', 'Recht haben und Nachgeben', 'Verletzt werden und Vergeben', 'Sich durchsetzen', 'Harmonie um jeden Preis', 'Wut und Aggression anderer' ),
		'Vertrauen' => array( 'Menschen vertrauen', 'Mir selbst vertrauen', 'Dem Leben vertrauen', 'Verraten werden', 'Hilfe annehmen', 'Loslassen und Kontrolle abgeben', 'Meiner Intuition vertrauen', 'Dem Unsichtbaren vertrauen' ),
	);
}
// Die Landkarte einer Person: die feste Liste plus Unterthemen, die die KI im Gespräch ergänzt hat (user_meta mxgk_extra: Oberthema => Namen)
function mxgk_extras( $uid = 0 ) {
	if ( ! $uid && function_exists( 'get_current_user_id' ) ) { $uid = (int) get_current_user_id(); }
	$e = $uid ? get_user_meta( $uid, 'mxgk_extra', true ) : array(); return is_array( $e ) ? $e : array();
}
function mxgk_karte( $uid = 0 ) {
	$k = mxgk_karte_fest(); foreach ( mxgk_extras( $uid ) as $o => $l ) { if ( isset( $k[ $o ] ) && is_array( $l ) ) { foreach ( $l as $u ) { if ( is_string( $u ) && ! in_array( $u, $k[ $o ], true ) ) { $k[ $o ][] = $u; } } } }
	return $k;
}
// Ein neues Unterthema anlegen (von der KI vorgeschlagen). Nur zu einem bekannten Oberthema, kein Doppeltes (auch nicht ähnlich geschrieben), höchstens 6 je Oberthema und 40 insgesamt.
function mxgk_anlegen( $uid, $o, $u ) {
	$o = trim( (string) $o ); $u = mb_substr( trim( preg_replace( '/\s+/u', ' ', (string) $u ), " \t\n\"„“'" ), 0, 60 );
	if ( ! isset( mxgk_karte_fest()[ $o ] ) || mb_strlen( $u ) < 4 ) { return false; }
	$norm = function ( $t ) { return preg_replace( '/[^\p{L}\p{N}]/u', '', mb_strtolower( (string) $t ) ); }; $nu = $norm( $u );
	foreach ( mxgk_karte( $uid )[ $o ] as $x ) { if ( $norm( $x ) === $nu ) { return false; } }
	$e = mxgk_extras( $uid ); $n = 0; foreach ( $e as $l ) { $n += is_array( $l ) ? count( $l ) : 0; }
	if ( $n >= 40 || count( (array) ( $e[ $o ] ?? array() ) ) >= 6 ) { return false; }
	$e[ $o ][] = $u; update_user_meta( $uid, 'mxgk_extra', $e ); return true;
}
// Die festen Suchfragen: Schlüssel => Name und Beispielfrage (die KI geht sie je Unterthema der Reihe nach durch)
function mxgk_sonden() {
	return array(
		'regeln' => array( 'Regeln', 'Was muss man hier immer? Was darf man auf keinen Fall?' ),
		'erwartung' => array( 'Erwartungen', 'Was passiert, wenn du es anders machst? Wenn …, dann …' ),
		'befuerchtung' => array( 'Schlimmste Befürchtung', 'Was ist das Schlimmste, das hier passieren könnte? Und was würde das über dich sagen?' ),
		'urteile' => array( 'Urteile über andere', 'Wie sind Menschen, die hier viel oder wenig haben, tun oder lassen?' ),
		'praegung' => array( 'Sätze von Eltern und Umfeld', 'Was haben Eltern, Lehrer oder andere dazu gesagt oder vorgelebt?' ),
		'selbstgespraech' => array( 'Selbstgespräch', 'Was sagst du dir, wenn hier etwas schiefgeht?' ),
		'koerper' => array( 'Körperreaktion', 'Wo im Körper regt sich etwas bei diesem Thema, und welcher Satz gehört dazu?' ),
		'vorteil' => array( 'Gegenteil und Vorteil', 'Was wäre schlimm daran, wenn es hier ganz leicht wäre? Was bringt dir der jetzige Zustand?' ),
		'vergleich' => array( 'Vergleich mit anderen', 'Wie steht es bei anderen? Was haben sie, was du nicht hast, oder umgekehrt?' ),
		'woerter' => array( 'Verräterische Wörter', 'immer, nie, muss, darf nicht, man, eigentlich, sowieso: In welchen Sätzen zu diesem Thema kommen sie bei dir vor?' ),
		'erinnerung' => array( 'Prägende Erinnerungen', 'Welche Erinnerung fällt dir zu diesem Thema als Erstes ein, und welchen Schluss hast du damals gezogen?' ),
		'verbote' => array( 'Verbotene Wünsche', 'Was wünschst du dir hier heimlich, erlaubst es dir aber nicht?' ),
	);
}

function mxgk_e( $t ) { return function_exists( 'esc_html' ) ? esc_html( (string) $t ) : htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function mxgk_a( $t ) { return function_exists( 'esc_attr' ) ? esc_attr( (string) $t ) : htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function mxgk_key( $o, $u ) { return $o . '|' . $u; }
// Gehört das Paar zur festen Liste? (Ein eigenes Unterthema ist erlaubt, braucht aber ein bekanntes Oberthema)
function mxgk_ober_ok( $o ) { return isset( mxgk_karte_fest()[ (string) $o ] ); }
function mxgk_unter_fest( $o, $u, $uid = 0 ) { return in_array( (string) $u, mxgk_karte( $uid )[ (string) $o ] ?? array(), true ); }

// Stand je Unterthema: 'o' geschätzte offene Sätze (null = noch keine Schätzung), 'aus' ausgeschöpft, 'sd' erledigte Suchfragen (Schlüssel), 'ts' zuletzt
function mxgk_stand( $uid ) { $s = get_user_meta( $uid, 'mxgk_stand', true ); return is_array( $s ) ? $s : array(); }
// Gefundene Sätze je Oberthema|Unterthema (aus den Glaubenssätzen selbst) und je Oberthema insgesamt
function mxgk_gefunden( $uid ) {
	$u = array(); $o = array();
	foreach ( (array) ( function_exists( 'mxbo_liste' ) ? mxbo_liste( 'mxbo_gs' ) : array() ) as $x ) {
		if ( ! is_array( $x ) ) { continue; } $th = (string) ( $x['th'] ?? '' ); $ut = (string) ( $x['ut'] ?? '' );
		$o[ $th ] = ( $o[ $th ] ?? 0 ) + 1; if ( '' !== $ut ) { $k = mxgk_key( $th, $ut ); $u[ $k ] = ( $u[ $k ] ?? 0 ) + 1; }
	}
	return array( $u, $o );
}
// Fortschritt in Prozent: gefunden / (gefunden + offen). Ohne Schätzung zählt ein Satz als Anfang (höchstens 10 %). Vor „ausgeschöpft“ nie über 95 %.
function mxgk_prozent( $gef, $st ) {
	if ( ! empty( $st['aus'] ) ) { return 100; }
	if ( $gef <= 0 ) { return 0; }
	if ( ! isset( $st['o'] ) || null === $st['o'] ) { return min( 10, 2 * $gef ); }
	return (int) min( 95, round( 100 * $gef / ( $gef + max( 1, (int) $st['o'] ) ) ) );
}
// Wie viele der festen Suchfragen sind in der Liste erledigter Schlüssel (kommagetrennt) enthalten?
function mxgk_sonden_fertig( $txt ) {
	$n = 0; $t = mb_strtolower( (string) $txt ); foreach ( array_keys( mxgk_sonden() ) as $k ) { if ( false !== strpos( $t, $k ) ) { $n++; } }
	return $n;
}
// Nach jeder Runde von Deep Dive 3: Schätzung, Suchfragen und „ausgeschöpft“ zum Unterthema dieses Gesprächs merken
function mxgk_merken( $uid, $d ) {
	$o = trim( (string) ( $d['g_thema'] ?? '' ) ); $u = trim( (string) ( $d['g_unter'] ?? '' ) );
	if ( '' === $o || '' === $u || ! mxgk_ober_ok( $o ) ) { return false; }
	$all = mxgk_stand( $uid ); $k = mxgk_key( $o, $u ); $x = isset( $all[ $k ] ) && is_array( $all[ $k ] ) ? $all[ $k ] : array( 'o' => null, 'aus' => 0, 'sd' => '', 'ts' => 0 );
	$off = trim( (string) ( $d['g_offen'] ?? '' ) ); if ( '' !== $off && preg_match( '/\d+/', $off, $m ) ) { $x['o'] = max( 0, min( 99, (int) $m[0] ) ); }
	$sd = trim( (string) ( $d['g_bereiche'] ?? '' ) ); if ( '' !== $sd ) { $x['sd'] = mb_substr( $sd, 0, 600 ); }
	$st = mb_strtolower( trim( (string) ( $d['g_stand'] ?? '' ) ) );
	// Ausgeschöpft gilt nur, wenn alle Suchfragen durch sind
	$x['aus'] = ( false !== strpos( $st, 'ausgesch' ) && mxgk_sonden_fertig( $x['sd'] ) >= count( mxgk_sonden() ) ) ? 1 : 0;
	$x['ts'] = time(); $all[ $k ] = $x; update_user_meta( $uid, 'mxgk_stand', $all );
	return true;
}

// Die Liste zum Ausklappen: je Oberthema ein Balken (Durchschnitt seiner Unterthemen), darin je Unterthema Anzahl, Balken und „Hier starten“
function mxgk_html( $uid ) {
	$st = mxgk_stand( $uid ); list( $gu, $go ) = mxgk_gefunden( $uid ); $kar = mxgk_karte( $uid ); $ext = mxgk_extras( $uid ); $farben = array( '#a86b00', '#0a7ea4', '#5b34d1', '#c2417a', '#1a7a4a', '#c2570a', '#2a6fc2', '#8a3fb8', '#b8860b', '#0e8a8a' );
	$tot = 0; $sum = 0; $i = 0; $zeilen = ''; $fertig = 0; $nu = 0;
	foreach ( $kar as $ober => $unter ) {
		$c = $farben[ $i % count( $farben ) ]; $i++; $ps = 0; $ug = 0; $rows = '';
		foreach ( $unter as $u ) {
			$k = mxgk_key( $ober, $u ); $g = (int) ( $gu[ $k ] ?? 0 ); $x = $st[ $k ] ?? array(); $p = mxgk_prozent( $g, $x ); $ps += $p; $ug += $g; $nu++; if ( $p >= 100 ) { $fertig++; }
			$rows .= '<div class="mxgk-u"><div class="mxgk-ut"><b>' . mxgk_e( $u ) . ( in_array( $u, (array) ( $ext[ $ober ] ?? array() ), true ) ? ' <span class="mxgk-n">✚ ergänzt</span>' : '' ) . '</b><small>' . ( $g ? $g . ( 1 === $g ? ' Satz' : ' Sätze' ) : 'noch nichts' ) . ( ! empty( $x['aus'] ) ? ' · ausgeschöpft ✓' : ( isset( $x['o'] ) && null !== $x['o'] && $g ? ' · vermutlich noch ca. ' . (int) $x['o'] . ' offen' : '' ) ) . '</small></div>'
				. '<i class="mxgk-bar"><b class="' . ( $p >= 100 ? 'f' : '' ) . '" style="width:' . max( 0, min( 100, $p ) ) . '%"></b></i><em>' . $p . ' %</em>'
				. '<button type="button" data-dl="gstart" data-ober="' . mxgk_a( $ober ) . '" data-unter="' . mxgk_a( $u ) . '">' . ( $g ? 'Weiter' : 'Hier starten' ) . '</button></div>';
		}
		$n = max( 1, count( $unter ) ); $po = (int) round( $ps / $n ); $sum += $po;
		$zeilen .= '<details class="mxgk-o" style="--c:' . $c . '"><summary><span class="mxgk-on"><b>' . mxgk_e( $ober ) . '</b><small>' . $ug . ' Sätze in ' . count( $unter ) . ' Unterthemen</small></span><i class="mxgk-bar"><b class="' . ( $po >= 100 ? 'f' : '' ) . '" style="width:' . $po . '%"></b></i><em>' . $po . ' %</em></summary><div class="mxgk-us">' . $rows . '</div></details>';
	}
	$ges = (int) round( $sum / max( 1, count( $kar ) ) );
	return '<details class="mxgk" id="mxgk-d"><summary><b>🗺 Meine Landkarte: alle Themen und Unterthemen</b><small>' . $fertig . ' von ' . $nu . ' Unterthemen ausgeschöpft · gesamt ' . $ges . ' %</small></summary>'
		. '<p class="mxgk-h">Der Balken zeigt, wie viel von einem Unterthema schon gefunden ist: gefundene Sätze im Verhältnis zu dem, was die KI noch vermutet. Voll wird er erst, wenn alle Suchfragen durch sind und nichts Neues mehr kommt.</p>' . $zeilen . '</details>';
}
function mxgk_css() {
	return '.mxgk{margin:14px 0 0;border:2px solid #5b34d1;border-radius:16px;background:#fff;overflow:hidden}.mxgk>summary{cursor:pointer;list-style:none;display:flex;flex-direction:column;gap:2px;padding:11px 14px;height:auto;min-height:0;background:#5b34d1;color:#fff}.mxgk summary::-webkit-details-marker{display:none}.mxgk summary::marker{content:""}.mxgk summary::before,.mxgk summary::after{content:none!important;display:none!important}.mxgk-n{display:inline-block;margin-left:4px;padding:1px 7px;border-radius:99px;background:#fff0dd;color:#8a4a08;font-size:11px;font-weight:800;vertical-align:middle}.mxgk>summary b{font-size:16px;color:#fff}.mxgk>summary small{font-size:12.5px;color:#fff;opacity:.92}'
		. '.mxgk-h{margin:10px 12px 4px!important;font-size:13.5px;line-height:1.4;color:#4d4a63}'
		. '.mxgk-o{--c:#5b34d1;margin:10px 12px;border:2px solid var(--c);border-radius:14px;background:#fff;overflow:hidden}.mxgk-o>summary{cursor:pointer;list-style:none;height:auto;min-height:0;display:grid;grid-template-columns:minmax(0,1fr) 90px 44px;gap:10px;align-items:center;padding:9px 12px;background:var(--c);color:#fff}'
		. '.mxgk-on{display:flex;flex-direction:column;min-width:0}.mxgk-on b{font-size:15.5px;color:#fff}.mxgk-on small{font-size:12px;color:#fff;opacity:.9}.mxgk-o>summary em{font-style:normal;font-weight:800;font-size:13px;color:#fff;text-align:right}'
		. '.mxgk-bar{display:block;height:9px;border-radius:99px;background:rgba(0,0,0,.13);overflow:hidden}.mxgk-bar b{display:block;height:100%;border-radius:99px;background:#2fb866}.mxgk-bar b.f{background:#1a9a4a}'
		. '.mxgk-us{padding:2px 12px 8px}.mxgk-u{display:grid;grid-template-columns:minmax(0,1fr) 80px 40px auto;gap:10px;align-items:center;padding:8px 0;border-top:1px solid #eee9fb}.mxgk-u:first-child{border-top:0}.mxgk-ut{display:flex;flex-direction:column;min-width:0}.mxgk-ut b{font-size:14.5px;color:#14112b;line-height:1.25;overflow-wrap:anywhere}.mxgk-ut small{font-size:12px;color:#5a567a}'
		. '.mxgk-u .mxgk-bar{background:#e8e3f7}.mxgk-u em{font-style:normal;font-weight:800;font-size:13px;color:#14112b;text-align:right}'
		. '.mxgk-u button{min-height:36px;width:auto!important;padding:0 12px!important;border:1.5px solid var(--c)!important;border-radius:99px!important;background:#fff!important;color:var(--c)!important;font-size:13px;font-weight:800;cursor:pointer;box-shadow:none!important;white-space:nowrap}'
		. '.mxgk-u em{white-space:nowrap}@media(max-width:560px){.mxgk-u{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"n p" "b s";gap:6px 10px}.mxgk-u .mxgk-ut{grid-area:n}.mxgk-u .mxgk-bar{grid-area:b}.mxgk-u em{grid-area:p}.mxgk-u button{grid-area:s;min-height:34px;padding:0 10px!important}.mxgk-o>summary{grid-template-columns:minmax(0,1fr) 64px 44px}}'
		. '@media(min-width:900px){.mxgk-us{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 28px}.mxgk-u:nth-child(2){border-top:0}}';
}

// Was die KI von Deep Dive 3 über die Landkarte der Person wissen muss (kurz): ohne Oberthema die Übersicht, mit Oberthema dessen Unterthemen, mit Unterthema sein Stand
function mxgk_prompt( $uid, $d ) {
	$kar = mxgk_karte( $uid ); $st = mxgk_stand( $uid ); list( $gu, $go ) = mxgk_gefunden( $uid ); $o = trim( (string) ( $d['g_thema'] ?? '' ) ); $u = trim( (string) ( $d['g_unter'] ?? '' ) );
	$zeile = function ( $ob, $un ) use ( $st, $gu ) { $k = mxgk_key( $ob, $un ); $g = (int) ( $gu[ $k ] ?? 0 ); $x = $st[ $k ] ?? array(); return $un . ' (' . $g . ' Sätze' . ( ! empty( $x['aus'] ) ? ', ausgeschöpft' : ( $g || ! empty( $x['sd'] ) ? ', begonnen' . ( isset( $x['o'] ) && null !== $x['o'] ? ', vermutet noch ' . (int) $x['o'] . ' offen' : '' ) : ', noch offen' ) ) . ')'; };
	$t = "LANDKARTE (feste Unterthemen je Oberthema, mit Stand):\n";
	if ( '' === $o || ! isset( $kar[ $o ] ) ) {
		foreach ( $kar as $ob => $un ) { $b = 0; foreach ( $un as $x ) { $k = mxgk_key( $ob, $x ); if ( ! empty( $gu[ $k ] ) || ! empty( $st[ $k ]['aus'] ) ) { $b++; } } $t .= $ob . ': ' . $b . ' von ' . count( $un ) . " Unterthemen begonnen, " . (int) ( $go[ $ob ] ?? 0 ) . " Sätze\n"; }
		return $t;
	}
	$t .= $o . ': ' . implode( '; ', array_map( function ( $x ) use ( $zeile, $o ) { return $zeile( $o, $x ); }, $kar[ $o ] ) ) . "\n";
	if ( '' !== $u ) {
		$k = mxgk_key( $o, $u ); $x = $st[ $k ] ?? array();
		$t .= 'Dieses Gespräch: Unterthema „' . $u . '“' . ( mxgk_unter_fest( $o, $u, $uid ) ? '' : ' (eigenes Unterthema der Person)' ) . '. Schon gefundene Sätze dazu: ' . (int) ( $gu[ $k ] ?? 0 ) . '. Schon durchgegangene Suchfragen aus früheren Gesprächen: ' . ( ! empty( $x['sd'] ) ? $x['sd'] : 'keine' ) . ".\n";
	}
	return $t;
}
