<?php
/**
 * Matrixxer Core: Beobachter, neue Ansicht (Funktionen mxbn_, Oberfläche mxbn-). Test, zuerst nur Administratoren.
 *
 * Drei Reiter statt Reiter plus Unterreiter, alles auf einer Seite, nur zum Antippen, gespeichert wird sofort:
 *   Jetzt     – wer ist am Steuer, Aspektwechsel mit einem Tipp, „Wann hast du es bemerkt?“ (Beobachter-Lücke), Tagesband, Reality Switch, Traumzeichen
 *   Mein Rad  – der Beobachter in der Mitte, die Aspekte außen (Größe = wie oft am Steuer), Profil je Aspekt mit Stufe (fremd, erkannt, versöhnt, geführt, frei),
 *               dazu „Der Gegenpol“ und „Die Angst dahinter“ (der Weg jedes Aspekts: erkennen, Beobachter, beide Seiten, hinter die Angst zur Freiheit),
 *               darin seine Trigger, Glaubenssätze und Gespräche
 *   Mein Weg  – die Kurve vom Mitspieler zum Beobachter, Zahlen, Wege zu Verlauf, Auswertung, Wissen, Werkzeugen und Deep Dive
 *
 * Die Daten bleiben, wo sie sind (modules/88-beobachter.php): Einträge in user_meta mxbo_e, Start-Aspekt mxbo_j/mxbo_js, Trigger im Logbuch (trig),
 * Glaubenssätze mxbo_gs, Gespräche mxbo_v, Hauptaspekt-Zuordnung mxoa_map. Neu sind nur: das Feld „bl“ am Aspektwechsel (danach, mitten, davor)
 * und user_meta mxbn_p (je Aspekt: Stufe und Steckbrief).
 * Die bisherige Ansicht bleibt mit ?alt=1 (oder ?tab=…) erreichbar. Für alle freigegeben. Wieder nur für Admins: Option mxbn_alle auf 0 setzen.
 */
defined( 'ABSPATH' ) || exit;

// Die drei Arten eines Reality Switch: Auswahl per Dropdown, je mit kurzer Erklärung. Alle zählen zusammen als Reality Switch.
function mxbn_rs_arten() {
	return array(
		array( 'k' => 's', 'n' => 'Reality Switch', 'e' => 'Die Wirklichkeit wechselt spürbar: eine ganze Szene, ein Ort oder ein Mensch ist plötzlich anders als eben noch.' ),
		array( 'k' => 'r', 'n' => 'Realitätsbruch', 'e' => 'Die Außenwelt passt nicht ins Bild: ein Gegenstand ist verschoben, weg oder wieder da, ein Detail stimmt nicht.' ),
		array( 'k' => 'b', 'n' => 'Bewusstseinsbruch', 'e' => 'Dein Erleben reißt kurz ab: ein Aussetzer, eine Zeitlücke, du bist plötzlich wieder da und weißt nicht, wo du eben warst.' ),
	);
}
function mxbn_rs_szenen() {
	$st = function ( $p ) { $o = ''; foreach ( $p as $q ) { $o .= '<path transform="translate(' . $q[0] . ' ' . $q[1] . ') scale(' . $q[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff" opacity="' . ( $q[3] ?? '.9' ) . '"/>'; } return $o; };
	$k = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice">';
	return array(
		't' => $k . '<defs><linearGradient id="a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a1670"/><stop offset=".55" stop-color="#7c4dff"/><stop offset="1" stop-color="#f6b98a"/></linearGradient></defs><rect width="400" height="240" fill="url(#a)"/><circle cx="300" cy="182" r="30" fill="#ffd98a"/><circle cx="92" cy="58" r="24" fill="#fff6d8"/><circle cx="103" cy="50" r="22" fill="#3a2390"/>'
			. $st( array( array( 170, 40, 1.3 ), array( 230, 78, .8, '.8' ), array( 330, 46, 1 ), array( 52, 120, .7, '.7' ), array( 200, 130, 1.6 ), array( 360, 110, .6, '.7' ) ) ) . '<path d="M0 200q80-46 170-14t230-22v76H0z" fill="#3b2a8a"/><path d="M0 222q110-30 220-8t180-12v38H0z" fill="#241457"/><path d="M186 240l10-44h8l10 44z" fill="#e9defc" opacity=".55"/></svg>',
		's' => $k . '<rect width="400" height="240" fill="#8fd3f4"/><circle cx="90" cy="64" r="26" fill="#ffe08a"/><path d="M0 170q70-50 150-18t120-30v118H0z" fill="#5fb37f"/><path d="M0 204q90-30 200-6v42H0z" fill="#3d8f5f"/><path d="M400 0H250L150 240h250z" fill="#1c1450"/>' . $st( array( array( 300, 40, 1 ), array( 350, 90, .7, '.8' ), array( 262, 84, .6, '.7' ), array( 372, 30, .6, '.7' ) ) ) . '<circle cx="330" cy="66" r="20" fill="#f3ecff"/><circle cx="340" cy="60" r="18" fill="#1c1450"/><path d="M178 172q60-46 110-14t112-28v110H150z" fill="#5a3fc0"/><path d="M162 210q100-28 238-4v34H150z" fill="#3a2390"/><path d="M250 0L150 240" stroke="#fff" stroke-width="5"/><path d="M172 108h56m-14-12 14 12-14 12" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'r' => $k . '<rect width="400" height="240" fill="#bfe6f2"/><circle cx="310" cy="62" r="26" fill="#ffe08a"/><path d="M0 176q90-56 190-20t210-30v114H0z" fill="#59b3a6"/><path d="M0 210q120-34 240-8t160-10v48H0z" fill="#2f8f86"/><rect x="60" y="120" width="70" height="60" rx="6" fill="#f4f1ea"/><path d="M52 124l43-34 43 34z" fill="#d9654f"/><rect x="86" y="146" width="18" height="34" fill="#7a5a44"/><rect x="0" y="92" width="400" height="26" fill="#bfe6f2"/><g transform="translate(26 0)"><rect x="0" y="92" width="400" height="26" fill="#bfe6f2"/><path d="M52 124l43-34 43 34z" fill="#d9654f" clip-path="inset(0)"/><rect x="-26" y="116" width="452" height="2" fill="#ff4fa3"/><rect x="-26" y="92" width="452" height="2" fill="#35e0e0"/></g><g transform="translate(-22 0)"><rect x="22" y="150" width="400" height="14" fill="#59b3a6"/><rect x="82" y="150" width="70" height="14" fill="#f4f1ea"/><rect x="108" y="150" width="18" height="14" fill="#7a5a44"/><rect x="22" y="163" width="400" height="2" fill="#35e0e0"/></g><path d="M214 0l-12 54 20 30-16 48 22 40-10 68" fill="none" stroke="#1c1450" stroke-width="4" stroke-linejoin="round"/></svg>',
		'b' => $k . '<defs><radialGradient id="b" cx=".5" cy=".42" r=".7"><stop offset="0" stop-color="#3fb7c4"/><stop offset="1" stop-color="#0b2f4a"/></radialGradient></defs><rect width="400" height="240" fill="url(#b)"/><path d="M200 44a52 52 0 0 1 52 52c0 22-12 38-24 48v20h-56v-20c-12-10-24-26-24-48a52 52 0 0 1 52-52z" fill="#0b2f4a" opacity=".85"/><path d="M120 240q0-62 80-62t80 62z" fill="#0b2f4a" opacity=".85"/><path d="M200 96m-4 0a4 4 0 1 0 8 0a12 12 0 1 0-20 9a22 22 0 1 0 34-22" fill="none" stroke="#bff3f7" stroke-width="4" stroke-linecap="round"/><g fill="#bff3f7"><circle cx="40" cy="198" r="6"/><circle cx="80" cy="198" r="6"/><circle cx="120" cy="198" r="6"/><circle cx="280" cy="198" r="6"/><circle cx="320" cy="198" r="6"/><circle cx="360" cy="198" r="6"/></g><path d="M40 198h80m160 0h80" stroke="#bff3f7" stroke-width="2"/><path d="M146 198h108" stroke="#bff3f7" stroke-width="2" stroke-dasharray="3 9" opacity=".6"/></svg>',
	);
}
// Bilder für die vier Karten bei Selbsterkenntnis (Am Desktop große Bild-Karten)
function mxbn_sl_szenen() {
	$sp = function ( $q ) { $o = ''; foreach ( $q as $a ) { $o .= '<path transform="translate(' . $a[0] . ' ' . $a[1] . ') scale(' . $a[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff" opacity="' . ( $a[3] ?? '.85' ) . '"/>'; } return $o; };
	$k = function ( $c1, $c2 ) { return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs><rect width="400" height="240" fill="url(#a)"/>'; };
	$o = array();
	$o['steuer'] = $k( '#ffe9d6', '#f2a36a' ) . '<circle cx="200" cy="120" r="92" fill="#fff" opacity=".22"/><circle cx="200" cy="120" r="64" fill="none" stroke="#c2410c" stroke-width="16"/><g stroke="#c2410c" stroke-width="12" stroke-linecap="round"><path d="M200 120V58M200 120l-54 32M200 120l54 32"/></g><circle cx="200" cy="120" r="20" fill="#c2410c"/><circle cx="200" cy="120" r="8" fill="#ffe9d6"/>' . $sp( array( array( 60, 54, 1.1 ), array( 342, 60, .9 ), array( 350, 190, 1.2, '.8' ), array( 58, 188, .8, '.7' ) ) ) . '</svg>';
	$o['trigger'] = $k( '#fde6ee', '#ef8fb0' ) . '<circle cx="200" cy="120" r="96" fill="#fff" opacity=".18"/><circle cx="200" cy="120" r="68" fill="#fff" opacity=".22"/><path d="M222 30 146 134h50l-18 78 78-108h-52z" fill="#fff3b0" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>' . $sp( array( array( 70, 70, 1.1 ), array( 336, 56, 1.3 ), array( 340, 188, .9, '.8' ), array( 64, 186, 1, '.7' ) ) ) . '</svg>';
	$o['gs'] = $k( '#e0f4f6', '#7fcfd6' ) . '<g fill="#fff"><ellipse cx="200" cy="108" rx="96" ry="52"/><circle cx="130" cy="96" r="42"/><circle cx="188" cy="74" r="48"/><circle cx="256" cy="92" r="42"/></g><circle cx="130" cy="176" r="12" fill="#fff"/><circle cx="104" cy="204" r="7" fill="#fff"/><g fill="#0e9aa7"><circle cx="160" cy="112" r="7"/><circle cx="200" cy="112" r="7"/><circle cx="240" cy="112" r="7"/></g>' . $sp( array( array( 334, 52, 1.1 ), array( 62, 56, .9 ), array( 340, 188, 1, '.8' ) ) ) . '</svg>';
	$o['rad'] = $k( '#fff3cf', '#e6c06a' ) . '<circle cx="200" cy="120" r="94" fill="none" stroke="#fff" stroke-width="3" opacity=".7"/><circle cx="200" cy="120" r="34" fill="#fff8e0" stroke="#b8860b" stroke-width="5"/>';
	$cols = array( '#b8860b', '#d6a53a', '#e0b040', '#c98a2b', '#d9a441', '#b8860b' );
	for ( $i = 0; $i < 12; $i++ ) { $a = deg2rad( $i * 30 - 90 ); $x = round( 200 + 94 * cos( $a ), 1 ); $y = round( 120 + 94 * sin( $a ), 1 ); $o['rad'] .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . ( 0 === $i % 3 ? 17 : 13 ) . '" fill="' . $cols[ $i % 6 ] . '" stroke="#fff" stroke-width="4"/>'; }
	$o['rad'] .= '</svg>';
	// Widerstände (Schieferblau): ein Schild, hinter dem das Herz liegt
	$o['ws'] = $k( '#e6ebf4', '#93a5c4' ) . '<circle cx="200" cy="120" r="98" fill="#fff" opacity=".2"/><path d="M200 36 270 62v56c0 48-34 76-70 92-36-16-70-44-70-92V62z" fill="#fff" opacity=".9" stroke="#3d5278" stroke-width="9" stroke-linejoin="round"/><path d="M200 158c-24-17-37-30-37-45a19 19 0 0 1 37-8 19 19 0 0 1 37 8c0 15-13 28-37 45z" fill="#51688f"/>' . $sp( array( array( 70, 60, 1.1 ), array( 336, 58, .9 ), array( 340, 186, 1.1, '.8' ), array( 62, 184, .8, '.7' ) ) ) . '</svg>';
	// Bilder für "Im Überblick" (grün)
	$o['ukurve'] = $k( '#e6f4e1', '#93c987' ) . '<path d="M30 190H370" stroke="#fff" stroke-width="4" opacity=".7"/><path d="M40 176C100 170 120 120 170 112 230 104 250 70 360 44" fill="none" stroke="#2f7a2a" stroke-width="10" stroke-linecap="round"/><g fill="#fff" stroke="#2f7a2a" stroke-width="5"><circle cx="40" cy="176" r="10"/><circle cx="170" cy="112" r="10"/><circle cx="360" cy="44" r="12"/></g>' . $sp( array( array( 80, 60, 1.1 ), array( 330, 150, .9, '.8' ) ) ) . '</svg>';
	$o['uzahl'] = $k( '#e6f4e1', '#93c987' ) . '<g fill="#2f7a2a"><rect x="64" y="130" width="44" height="64" rx="9" opacity=".7"/><rect x="128" y="96" width="44" height="98" rx="9" opacity=".85"/><rect x="192" y="116" width="44" height="78" rx="9" opacity=".75"/><rect x="256" y="62" width="44" height="132" rx="9"/></g><path d="M40 196H360" stroke="#fff" stroke-width="5" stroke-linecap="round"/>' . $sp( array( array( 330, 60, 1.1 ), array( 60, 70, .9, '.8' ) ) ) . '</svg>';
	$o['ustufen'] = $k( '#e6f4e1', '#93c987' ) . '<circle cx="200" cy="120" r="88" fill="none" stroke="#fff" stroke-width="16" opacity=".6"/><circle cx="200" cy="120" r="88" fill="none" stroke="#2f7a2a" stroke-width="16" stroke-linecap="round" stroke-dasharray="330 553" transform="rotate(-90 200 120)"/><circle cx="200" cy="120" r="52" fill="none" stroke="#fff" stroke-width="14" opacity=".6"/><circle cx="200" cy="120" r="52" fill="none" stroke="#4f9a45" stroke-width="14" stroke-linecap="round" stroke-dasharray="190 327" transform="rotate(-90 200 120)"/><circle cx="200" cy="120" r="16" fill="#fff"/>' . $sp( array( array( 62, 56, 1 ), array( 340, 188, 1.1, '.8' ) ) ) . '</svg>';
	$o['ualle'] = $k( '#e6f4e1', '#93c987' ) . '<g><rect x="96" y="36" width="208" height="46" rx="12" fill="#fff"/><rect x="84" y="94" width="232" height="46" rx="12" fill="#fff" opacity=".9"/><rect x="72" y="152" width="256" height="46" rx="12" fill="#fff" opacity=".8"/></g><g fill="#2f7a2a"><circle cx="124" cy="59" r="9"/><circle cx="112" cy="117" r="9"/><circle cx="100" cy="175" r="9"/></g><g stroke="#8cc67f" stroke-width="8" stroke-linecap="round"><path d="M146 59H270M134 117H286M122 175H300"/></g></svg>';
	foreach ( array( 'ualle' => 'olist', 'ustufen' => 'ostuf', 'uzahl' => 'ozahl' ) as $g => $n ) { $o[ $n ] = strtr( $o[ $g ], array( '#e6f4e1' => '#fdebd5', '#93c987' => '#f0b36e', '#2f7a2a' => '#b8620a', '#4f9a45' => '#d9822b', '#8cc67f' => '#f0b36e' ) ); }
	$o['omuster'] = $k( '#fdebd5', '#f0b36e' ) . '<path d="M40 190H360" stroke="#fff" stroke-width="4" opacity=".7"/><g fill="#b8620a"><circle cx="90" cy="166" r="16" opacity=".6"/><circle cx="160" cy="146" r="26" opacity=".75"/><circle cx="244" cy="116" r="38" opacity=".9"/><circle cx="326" cy="146" r="26" opacity=".7"/></g><circle cx="244" cy="116" r="14" fill="#fff"/>' . $sp( array( array( 70, 60, 1.1 ), array( 330, 52, 1 ), array( 60, 130, .8, '.7' ) ) ) . '</svg>';
	return $o;
}
function mxbn_sl_bild_css() {
	$css = '';
	foreach ( mxbn_sl_szenen() as $k => $svg ) { $css .= '.mxbn .mxbn-stk.bg-' . $k . ' .mxbn-pi,.mxbn .mxbn-ut.bg-' . $k . ' .mxbn-pi{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}'; }
	return '<style>' . $css . '</style>';
}
function mxbn_rs_bild_css() {
	$css = '';
	foreach ( mxbn_rs_szenen() as $k => $svg ) {
		$u = 'data:image/svg+xml,' . rawurlencode( $svg ); $f = defined( 'MXC_DIR' ) ? MXC_DIR . 'img/matrix/' . $k . '.jpg' : '';
		if ( '' !== $f && file_exists( $f ) && defined( 'MXC_FILE' ) && function_exists( 'plugins_url' ) ) { $u = plugins_url( 'img/matrix/' . $k . '.jpg', MXC_FILE ); }
		$css .= '.mxbn .mxbn-bk.bg-' . $k . ' span{background-image:url("' . $u . '")}';
	}
	return '<style>' . $css . '</style>';
}
function mxbn_ok() {
	return is_user_logged_in() && function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_aspekte' ) && ( current_user_can( 'manage_options' ) || '0' !== (string) get_option( 'mxbn_alle', '1' ) );
}
function mxbn_aktiv() { return mxbn_ok() && empty( $_GET['alt'] ) && empty( $_GET['tab'] ); }
function mxbn_url( $a = array() ) { return function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'beobachter' ) + $a ) : home_url( '/community/?ansicht=beobachter' ); }
function mxbn_stufen() { return array( 'fremd', 'erkannt', 'versöhnt', 'geführt', 'frei' ); }
// Was jede Stufe heißt (ein kurzer Satz, steht im Profil unter der Auswahl): der Weg jedes Aspekts bis hinter die Angst
function mxbn_stufen_text() { return array( 'Er steuert dich, ohne dass du es merkst.', 'Du bemerkst ihn als Beobachter.', 'Du kennst seine zwei Seiten und nimmst beide an.', 'Du entscheidest frei, wann er ans Steuer darf.', 'Du hast die Angst hinter ihm durchschaut.' ); }
function mxbn_stufe_max() { return count( mxbn_stufen() ) - 1; }
function mxbn_luecken() { return array( 'davor' => 'Bewusst gewählt', 'mitten' => 'Beim Wechsel', 'danach' => 'Nach dem Wechsel' ); }
function mxbn_ist_beob( $w ) { $w = (string) $w; return false !== mb_stripos( $w, 'beobachter' ) || false !== mb_stripos( $w, 'wahres selbst' ) || 0 === mb_strpos( $w, '👁' ); }
// Deep Dive: öffnet am 27. November 2026 oder sobald die Leitung es in der App für alle öffnet
function mxbn_dd_frei() { return function_exists( 'mxp_freigaben' ) && in_array( 'durchlauf', mxp_freigaben(), true ); } // kein Datum, kein Schalter: nur nach schriftlicher Freigabe (siehe mxp_freigaben)
function mxbn_map( $uid ) { $m = get_user_meta( $uid, 'mxoa_map', true ); return is_array( $m ) ? $m : array(); }
// Glaubenssätze kurz für den Überblick: Art (pos, neg, leer), Satz, Thema, Stärke, neuer Satz (die letzten 60, neueste zuerst)
// seit 1.968.0: alle Glaubenssätze (nicht mehr nur die neuesten 60), dazu Datum in der Zeit der Person, Aspekt, Quelle und Wahrheits-Prüfung zum Nachlesen
// Felder: 0 pol, 1 Satz, 2 Thema, 3 wie fest (1-5), 4 neuer Satz, 5 id, 6 Datum, 7 Jahr, 8 Monat, 9 Aspekt (wie eingetragen), 10 Hauptaspekt, 11 Quelle, 12 wahr? (ja/teils/nein)
function mxbn_gs_kurz() {
	$o = array(); if ( ! function_exists( 'mxbo_liste' ) ) { return $o; } $uid = get_current_user_id(); $v = mxbn_versatz( $uid ); $map = mxbn_map( $uid );
	foreach ( array_reverse( array_values( (array) mxbo_liste( 'mxbo_gs' ) ) ) as $g ) {
		if ( ! is_array( $g ) || count( $o ) >= 3000 ) { continue; } $ts = (int) ( $g['ts'] ?? 0 ); $u = $ts + $v; $w = trim( (string) ( $g['w'] ?? '' ) );
		$o[] = array( (string) ( $g['pol'] ?? '' ), (string) ( $g['t'] ?? '' ), (string) ( $g['th'] ?? '' ), (string) ( $g['s'] ?? '' ), (string) ( $g['n'] ?? '' ), (string) ( $g['id'] ?? '' ), $ts ? wp_date( 'd.m.Y', $u ) : '', $ts ? wp_date( 'Y', $u ) : '', $ts ? (int) wp_date( 'n', $u ) : 0, $w, '' !== $w ? mxbn_ober( $w, $map ) : '', (string) ( $g['q'] ?? '' ), (string) ( $g['wp'] ?? '' ) );
	}
	return $o;
}
// seit 1.968.0: alle festgehaltenen Trigger mit allen Angaben zum Nachlesen (Karte Trigger, Reiter „Meine Einträge“, und „Alles im Überblick“), neueste zuerst
function mxbn_tr_liste( $uid ) {
	$o = array(); if ( ! function_exists( 'mxbo_t_alle' ) ) { return $o; } $map = mxbn_map( $uid );
	foreach ( (array) mxbo_t_alle() as $x ) {
		if ( count( $o ) >= 1000 ) { break; } $t = (array) ( $x['t'] ?? array() ); $ts = strtotime( (string) ( $x['d'] ?? '' ) . ' 12:00:00 UTC' ); if ( ! $ts ) { continue; } // Datum und Uhrzeit stehen schon in der Zeit der Person
		$as = trim( (string) ( $t['asp'] ?? '' ) ); $a = $t['a'] ?? array();
		$o[] = array( 'tid' => (string) $x['d'] . '|' . mxbo_t_id( (string) $x['d'], $t ), 'd' => gmdate( 'd.m.Y', $ts ), 'y' => gmdate( 'Y', $ts ), 'm' => (int) gmdate( 'n', $ts ), 'wk' => gmdate( 'o-W', $ts ), 'z' => (string) ( $t['z'] ?? '' ), 'was' => (string) ( $t['was'] ?? '' ), 'a' => is_array( $a ) ? implode( ' · ', array_map( 'strval', $a ) ) : (string) $a, 're' => (string) ( $t['re'] ?? '' ), 'da' => (string) ( $t['da'] ?? '' ), 'wu' => (string) ( $t['wu'] ?? '' ), 'st' => (int) ( $t['st'] ?? 0 ), 'w' => $as, 'ob' => '' !== $as ? mxbn_ober( $as, $map ) : '' );
	}
	return $o;
}
// Hauptaspekt eines Namens (eigene Namen werden über die gemerkte Zuordnung zusammengefasst), der Beobachter steht für sich
function mxbn_gross( $w ) { return preg_replace_callback( '/(^|\s)(\p{Ll})/u', function ( $m ) { return $m[1] . mb_strtoupper( $m[2] ); }, trim( (string) $w ) ); } // „Der nüchterne“ und „Der Nüchterne“ sind derselbe eigene Aspekt
function mxbn_ober( $w, $map ) { $w = trim( (string) $w ); if ( '' === $w ) { return ''; } if ( mxbn_ist_beob( $w ) ) { return 'Beobachter'; } $o = function_exists( 'mxbo_ober' ) ? (string) mxbo_ober( $w, $map ) : $w; return $o === $w ? mxbn_gross( $w ) : $o; }
function mxbn_profile( $uid ) { $p = get_user_meta( $uid, 'mxbn_p', true ); return is_array( $p ) ? $p : array(); }
function mxbn_felder() { return array( 'angst' => 'Die Angst dahinter', 'will' => 'Wofür er dient: der Vorteil für dein Ego', 'pol' => 'Der Gegenpol', 'poldient' => 'Wofür der Gegenpol dient', 'stimme' => 'Stimme und Haltung', 'kostet' => 'Was er mich kostet', 'braucht' => 'Was er braucht', 'signal' => 'Mein Frühsignal', 'rat' => 'Sein Rat an mich', 'satz' => 'Mein Satz für beide Seiten', 'wahl' => 'Meine freie Entscheidung', 'zeigt' => 'Wie er sich zeigt', 'gewaehlt' => 'Wo ich schon frei gewählt habe', 'anders' => 'Was heute anders ist', 'ruhig' => 'Was mich früher getriggert hat und heute ruhig lässt' ); } // signal, rat, satz, wahl kommen aus dem Deep Dive (Die zwei Seiten, seit 1.980.1); zeigt, gewaehlt, anders seit 1.1027.0 (Formular nach Stufen)
// Die vier Felder des Wegs (stehen im Profil über dem Steckbrief und im Blatt „Die zwei Seiten“, jedes mit Überschrift): Schlüssel => Frage im leeren Feld
function mxbn_weg_felder() { return array( 'angst' => 'Welche Angst tarnt er?', 'will' => 'Warum nutzt du ihn? Welchen Vorteil hat dein Ego davon?', 'pol' => 'Die andere Seite der Münze: seine Stärke', 'poldient' => 'Was bringt dir diese Stärke?' ); }
// Seit 1.1027.0: das Profil-Formular nach den vier Stufen geordnet (kein Feld fällt weg). n = Stufe (Index in mxbn_stufen), f = Felder dieser Stufe
function mxbn_stufen_gruppen() {
	$tx = mxbn_stufen_text(); $st = mxbn_stufen(); $o = array();
	foreach ( array( 1 => array( 'zeigt', 'stimme' ), 2 => array( 'angst', 'will', 'kostet', 'pol', 'poldient', 'satz' ), 3 => array( 'signal', 'braucht', 'wahl', 'rat', 'gewaehlt' ), 4 => array( 'anders', 'ruhig' ) ) as $n => $f ) { $o[] = array( 'n' => $n, 't' => mb_strtoupper( mb_substr( $st[ $n ], 0, 1 ) ) . mb_substr( $st[ $n ], 1 ), 's' => $tx[ $n ], 'f' => $f ); }
	return $o;
}
// Die Frage im leeren Feld, je Profil-Feld (die vier Felder des Wegs behalten ihre Fragen aus mxbn_weg_felder)
function mxbn_feld_fragen() {
	return mxbn_weg_felder() + array( 'zeigt' => 'Woran erkennst du ihn? Gedanken, Gefühle, Verhalten, Körper', 'stimme' => 'Wie klingt er, welche Haltung hat er?', 'kostet' => 'Was kostet er dich, was verlierst du durch ihn?', 'satz' => 'Ein Satz, der beide Seiten hält', 'signal' => 'Woran merkst du als Erstes, dass er ans Steuer will?', 'braucht' => 'Was braucht er von dir?', 'wahl' => 'Wie entscheidest du dich beim nächsten Mal frei?', 'rat' => 'Was rät er dir aus seiner Stärke heraus?', 'gewaehlt' => 'Situationen, in denen du ihn kommen gesehen und frei gewählt hast', 'ruhig' => 'Eine Situation, die dich früher getriggert hat und dich heute ruhig lässt', 'anders' => 'Was ist heute anders, wo er früher übernommen hat?' );
}
// Mentor Portal (Aspektarbeit im Deep Dive): dort zählt die mit Alma geprüfte Stufe, im BaseCamp die eigene Einschätzung (seit 1.1027.0)
function mxbn_mp() { return ! empty( $GLOBALS['mxbn_mp'] ); }
// Seit 1.1030.0: die Kacheln der Aspektarbeit im Deep Dive (Rad & Mein Weg, Gespräch mit Alma, Selbst sprechen, Zwei Aspekte versöhnen)
function mxbn_akach( $uid ) {
	$off = 0; $ver = 0;
	if ( function_exists( 'mxsc_laden' ) ) { foreach ( mxsc_laden( $uid ) as $c ) { if ( ! is_array( $c ) ) { continue; } if ( 'check' === ( $c['art'] ?? '' ) && empty( $c['fertig'] ) && ! empty( $c['msgs'] ) && mxsc_nu( $c ) < mxsc_max_u( 'check' ) ) { $off++; } if ( 'vers' === ( $c['art'] ?? '' ) && ! empty( $c['fertig'] ) ) { $ver++; } } }
	return array( 'off' => $off, 'ver' => $ver, 'almaU' => function_exists( 'mxb_dd_url' ) ? mxb_dd_url( array( 'raum' => 'deepdive', 'dd' => 5 ) ) : '', 'almaP' => 'raum=deepdive&dd=5&los=1' );
}
// Seit 1.1028.0 (BaseCamp): eine Stufe ist geschafft, wenn alle Felder ihres Formulars mit ein paar echten Worten gefüllt sind (mindestens 8 Zeichen und zwei Wörter).
// Die Stufen gehen der Reihe nach. Eine früher selbst gewählte Stufe bleibt, höher geht es nur durch Ausfüllen. Im Mentor Portal bestätigt Alma die Stufe (modules/155-stufen-check.php).
function mxbn_feld_ok( $v ) { $v = trim( (string) $v ); return mb_strlen( $v ) >= 8 && preg_match_all( '/\p{L}{2,}/u', $v ) >= 2; }
// Seit 1.1029.0: Situationen als eigene Einträge, getrennt voneinander (BaseCamp und Mentor Portal). Je Art mindestens mxbn_sit_min() echte Situationen.
// e = Erkannt (wie er sich zeigt), g = Geführt (frei gewählt, über mindestens 7 Tage), f = Frei (alte Auslöser, die heute ruhig lassen). s ist der Kern jeder Situation.
function mxbn_sit_min() { return 6; }
function mxbn_sit_arten() {
	return array(
		'e' => array( 'n' => 1, 't' => 'Situationen, in denen er sich zeigt', 'k' => 'Jede Situation einzeln: was los war, was du gedacht, gefühlt und im Körper gespürt hast und was du getan hast. Je verschiedener die Situationen, desto klarer erkennst du ihn.', 'f' => array( 's' => 'Was war los? (Situation, Auslöser)', 'ged' => 'Was ging dir durch den Kopf?', 'gef' => 'Welche Gefühle waren da?', 'koe' => 'Was hast du im Körper gespürt?', 'ver' => 'Was hast du getan oder gesagt?' ) ),
		'g' => array( 'n' => 3, 't' => 'Situationen, in denen du frei gewählt hast', 'k' => 'Echte Situationen aus deinem Alltag, verteilt über mindestens 7 Tage: Du hast ihn kommen sehen und frei gewählt, ob er ans Steuer darf.', 'f' => array( 's' => 'Was war los?', 'sig' => 'Woran hast du ihn kommen sehen (Frühsignal)?', 'wahl' => 'Wie hast du frei gewählt, und was ist dann passiert?' ) ),
		'f' => array( 'n' => 4, 't' => 'Alte Auslöser, die dich heute ruhig lassen', 'k' => 'Situationen, die dich früher stark getriggert haben: Wie ist es heute damit?', 'f' => array( 's' => 'Was hat dich früher getriggert?', 'heute' => 'Wie ist es heute damit?' ) ),
	);
}
function mxbn_sit_art_fuer( $n ) { foreach ( mxbn_sit_arten() as $a => $x ) { if ( (int) $x['n'] === (int) $n ) { return $a; } } return ''; }
function mxbn_sit_gueltig( $e ) {
	$ar = mxbn_sit_arten(); $a = (string) ( $e['a'] ?? '' ); if ( ! isset( $ar[ $a ] ) || ! mxbn_feld_ok( $e['s'] ?? '' ) ) { return false; }
	foreach ( array_keys( $ar[ $a ]['f'] ) as $k ) { if ( mb_strlen( trim( (string) ( $e[ $k ] ?? '' ) ) ) < 2 ) { return false; } } return true;
}
function mxbn_sit_liste( $row, $a ) { $o = array(); foreach ( (array) ( $row['sit'] ?? array() ) as $e ) { if ( is_array( $e ) && ( $e['a'] ?? '' ) === $a ) { $o[] = $e; } } return $o; }
// Zählt die gültigen Situationen einer Art und die Tage zwischen der ersten und der letzten
function mxbn_sit_zahl( $row, $a ) {
	$n = 0; $d = array(); foreach ( mxbn_sit_liste( $row, $a ) as $e ) { if ( mxbn_sit_gueltig( $e ) ) { $n++; $t = strtotime( (string) ( $e['d'] ?? '' ) . ' 12:00:00' ); if ( $t ) { $d[] = $t; } } }
	return array( 'n' => $n, 'tage' => $d ? (int) round( ( max( $d ) - min( $d ) ) / DAY_IN_SECONDS ) : 0 );
}
// Was einer Stufe noch fehlt (leer = alles beisammen). $x['frei'] liefert für „frei“ die feste Grenze (vier Wochen ohne starken Trigger) oder ''.
function mxbn_gruppe_fehlt( $row, $n, $x = array() ) {
	$o = array(); $row = (array) $row;
	foreach ( mxbn_stufen_gruppen() as $g ) {
		if ( (int) $g['n'] !== (int) $n ) { continue; }
		if ( 2 === (int) $n ) { $ze = mxbn_sit_zahl( $row, 'e' ); if ( $ze['n'] < mxbn_sit_min() ) { $o[] = 'Erst die Erkannt-Seite: Situationen ' . $ze['n'] . ' von mindestens ' . mxbn_sit_min(); } } // „Versöhnt“ öffnet sich erst mit 6 Situationen bei „erkannt“, auch wenn er schon auf „erkannt“ steht (seit 1.1030.1)
		$v = 0; foreach ( $g['f'] as $k ) { if ( mxbn_feld_ok( $row[ $k ] ?? '' ) ) { $v++; } } if ( $v < count( $g['f'] ) ) { $o[] = 'Felder: ' . $v . ' von ' . count( $g['f'] ) . ' ausgefüllt'; }
		$a = mxbn_sit_art_fuer( $n );
		if ( '' !== $a ) { $z = mxbn_sit_zahl( $row, $a ); if ( $z['n'] < mxbn_sit_min() ) { $o[] = 'Situationen: ' . $z['n'] . ' von mindestens ' . mxbn_sit_min(); } if ( 'g' === $a && $z['tage'] < 7 ) { $o[] = 'Die Situationen über mindestens 7 Tage verteilt (bisher ' . $z['tage'] . ' Tage)'; } }
		if ( 4 === (int) $n && isset( $x['frei'] ) && is_callable( $x['frei'] ) ) { $sp = (string) call_user_func( $x['frei'] ); if ( '' !== $sp ) { $o[] = $sp; } }
		return $o;
	}
	return array( 'Unbekannte Stufe' );
}
function mxbn_gruppe_ok( $row, $n, $x = array() ) { return ! mxbn_gruppe_fehlt( $row, $n, $x ); }
function mxbn_form_stufe( $row, $basis, $x = array() ) { $s = max( 0, min( mxbn_stufe_max(), (int) $basis ) ); while ( $s < mxbn_stufe_max() && mxbn_gruppe_ok( (array) $row, $s + 1, $x ) ) { $s++; } return $s; }
// Feste Grenze für „frei“: vier Wochen ohne starken Trigger mit ihm (Stärke 4 oder 5)
function mxbn_sit_pub( $uid, $name ) { $p = mxbn_profile( $uid ); $o = array(); foreach ( array_reverse( (array) ( $p[ $name ]['sit'] ?? array() ) ) as $e ) { if ( is_array( $e ) ) { $e['ok'] = mxbn_sit_gueltig( $e ) ? 1 : 0; $o[] = $e; } } return $o; }
// Eine Situation anlegen. $quelle: selbst oder alma. Rückgabe: '' oder Fehlertext
function mxbn_sit_neu( $uid, $name, $a, $werte, $quelle = 'selbst', $datum = '' ) {
	$ar = mxbn_sit_arten(); if ( ! isset( $ar[ $a ] ) ) { return 'Unbekannte Art.'; }
	$ob = mxbn_ober( $name, mxbn_map( $uid ) ); if ( '' === $ob || 'Beobachter' === $ob ) { return 'Bitte öffne zuerst das Profil eines Aspekts.'; }
	$e = array( 'id' => substr( md5( $uid . microtime() . $a ), 0, 10 ), 'a' => $a, 'ts' => time(), 'd' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $datum ) ? (string) $datum : wp_date( 'Y-m-d' ), 'q' => 'alma' === $quelle ? 'alma' : 'selbst' );
	foreach ( array_keys( $ar[ $a ]['f'] ) as $k ) { $e[ $k ] = mb_substr( trim( sanitize_textarea_field( (string) ( $werte[ $k ] ?? '' ) ) ), 0, 600 ); }
	if ( '' === $e['s'] ) { return 'Bitte beschreib zuerst die Situation.'; }
	if ( ! mxbn_sit_gueltig( $e ) ) { return 'Bitte beantworte alle Fragen kurz, die Situation mit ein paar Worten. Dann zählt sie.'; }
	$p = mxbn_profile( $uid ); $x = is_array( $p[ $ob ] ?? null ) ? $p[ $ob ] : array(); $l = (array) ( $x['sit'] ?? array() ); $l[] = $e; $x['sit'] = array_slice( $l, -90 );
	$p[ $ob ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) ); mxbn_stufe_nachziehen( $uid, $ob ); return '';
}
function mxbn_frei_grenze( $uid, $name ) { return function () use ( $uid, $name ) { return function_exists( 'mxsc_sperrgrund' ) && function_exists( 'mxsc_zahlen' ) ? (string) mxsc_sperrgrund( 4, mxsc_zahlen( $uid, $name ) ) : ''; }; }
// Die geschaffte Stufe auch fest im Profil speichern, damit Fortschritt und Mein Tag sie sehen (steigt nur, fällt nie)
function mxbn_stufe_nachziehen( $uid, $name ) {
	$r = mxbn_rad( $uid ); $se = null; foreach ( (array) $r['l'] as $x ) { if ( $x['name'] === $name ) { $se = (int) $x['se']; } } if ( null === $se ) { return; }
	$p = mxbn_profile( $uid ); if ( ! isset( $p[ $name ] ) || ! is_array( $p[ $name ] ) ) { return; }
	if ( $se > (int) ( $p[ $name ]['stufe'] ?? -1 ) ) { $p[ $name ]['stufe'] = $se; update_user_meta( $uid, 'mxbn_p', $p ); }
}
// Vorschläge je Standard-Aspekt: die Angst, die er tarnt, wofür er dient (welchen Vorteil das Ego davon hat, warum man ihn gerade nutzt), sein Gegenpol (die Stärke derselben Münze) und wofür der Gegenpol dient.
// Die Vorschläge stehen NUR im Deep Dive (Reiter „Formular“), nicht im öffentlichen Beobachter des BaseCamp: dort trägt jede Person ihre eigenen Worte ein.
// Nur Vorschläge zum Übernehmen und Ändern, jede Person findet ihre eigenen Worte. Beispiel: Der Wütende Aspekt tarnt die Angst vor Verletzung, sein Gegenpol ist Entschlossenheit.
function mxbn_vorschlaege() {
	$v = array(
		'Der Wütende'         => array( 'Angst vor Verletzung und davor, schwach oder ausgeliefert zu sein', 'Er tarnt die Verletzlichkeit, verschafft dir Respekt und Abstand und gibt dir das Gefühl, stark und im Recht zu sein.', 'Entschlossenheit', 'Für dich einstehen, Grenzen klar setzen, Ziele anvisieren und zielstrebig umsetzen.' ),
		'Der Ängstliche'      => array( 'Angst, dass etwas Schlimmes passiert und du dem nicht gewachsen bist', 'Er hält dich aus Risiken heraus, andere nehmen Rücksicht und übernehmen für dich, und du musst dich nicht zeigen.', 'Umsicht', 'Gefahren früh und klar sehen, dich gut vorbereiten und dann trotzdem handeln.' ),
		'Der Optimist'        => array( 'Angst vor Enttäuschung, vor Schwere und davor, dass es keinen Ausweg gibt', 'Er hält die Stimmung oben, macht dich beliebt und erspart dir, Schweres anzusehen oder zu fühlen.', 'Vertrauen', 'Zuversichtlich bleiben, auch wenn du das Schwere ansiehst, und anderen Mut machen.' ),
		'Der Pessimist'       => array( 'Angst, wieder enttäuscht zu werden oder als naiv dazustehen', 'Er schützt vor Enttäuschung, lässt dich klug und realistisch wirken und behält am Ende recht.', 'Weitsicht', 'Risiken früh erkennen, nüchtern planen und vorbereitet sein, ohne die Hoffnung aufzugeben.' ),
		'Der Tollpatsch'      => array( 'Angst, zu versagen und dafür verantwortlich zu sein', 'Er wirkt niedlich und unschuldig: Niemand erwartet viel, niemand ist ihm böse, und andere helfen oder nehmen es ihm ab.', 'Leichtigkeit', 'Fehler machen dürfen, darüber lachen, daraus lernen und Neues unbefangen ausprobieren.' ),
		'Der Verliebte'       => array( 'Angst vor dem Alleinsein und davor, nicht liebenswert zu sein', 'Er verschafft dir Nähe, Bestätigung und ein Hochgefühl und lenkt von der eigenen Leere ab.', 'Hingabe', 'Dich ganz öffnen und lieben, Tiefe zulassen und dabei bei dir bleiben.' ),
		'Der Streber'         => array( 'Angst, nicht gut genug zu sein und ohne Leistung nichts wert zu sein', 'Er holt dir Lob, Anerkennung und einen sicheren Platz und lässt dich besser dastehen als andere.', 'Meisterschaft', 'Etwas aus Freude wirklich gut machen, dranbleiben und dein Können einbringen, ohne Beifall zu brauchen.' ),
		'Der Clown'           => array( 'Angst vor Ablehnung und davor, mit dem Ernsten nicht angenommen zu werden', 'Er macht dich beliebt, bringt dir Aufmerksamkeit und lenkt von Peinlichem, Ernstem und Schmerz ab.', 'Humor', 'Schweres leichter machen, Spannung lösen und Menschen verbinden, ohne dem Ernsten auszuweichen.' ),
		'Der Schüchterne'     => array( 'Angst, gesehen, bewertet und abgelehnt zu werden', 'Er hält dich aus der Schusslinie, wirkt bescheiden und harmlos, und andere kommen auf dich zu oder schonen dich.', 'Feingefühl', 'Genau wahrnehmen, gut zuhören und den richtigen Moment wählen, um dich zu zeigen.' ),
		'Der Lügner'          => array( 'Angst vor den Folgen der Wahrheit: Strafe, Ablehnung oder Gesichtsverlust', 'Er lässt dich besser dastehen, erspart dir Konflikte und Verantwortung und hält dein Bild aufrecht.', 'Vorstellungskraft', 'Möglichkeiten sehen, Geschichten erzählen und klug und taktvoll mit Worten umgehen.' ),
		'Der Helfer'          => array( 'Angst, nicht gebraucht und ohne Leistung nicht geliebt zu werden', 'Er macht dich unentbehrlich, bringt dir Dank und Zuneigung, lässt dich gut dastehen und lenkt von den eigenen Bedürfnissen ab.', 'Mitgefühl', 'Aus Fülle geben, wirklich für andere da sein und genauso annehmen und Nein sagen können.' ),
		'Der Kontrollierende' => array( 'Angst vor Kontrollverlust, Chaos und Ohnmacht', 'Er gibt dir Sicherheit und Überlegenheit: Du behältst recht, und nichts kann dich überraschen.', 'Verantwortung', 'Führen, ordnen und verlässlich sein, den Überblick halten und dabei loslassen können.' ),
		'Der Müde'            => array( 'Angst vor Überforderung und davor, den Erwartungen nicht zu genügen', 'Er entschuldigt dich: Niemand verlangt etwas von dir, und du musst dich nicht stellen oder entscheiden.', 'Ruhe', 'Rechtzeitig Pause machen, Kraft sammeln und aus der Stille heraus klar handeln.' ),
		'Das Kind'            => array( 'Angst, verlassen zu werden und allein nicht zurechtzukommen', 'Es bekommt Aufmerksamkeit, Schutz und Fürsorge, und andere übernehmen die Verantwortung.', 'Lebendigkeit', 'Staunen, spielen, neugierig sein und dem Leben vertrauen.' ),
		'Die Chef-Rolle'      => array( 'Angst, schwach zu wirken und die Achtung zu verlieren', 'Sie verschafft dir Respekt, Abstand und das letzte Wort, und niemand sieht deine Unsicherheit.', 'Führungskraft', 'Klar entscheiden, Richtung geben, andere stärken und Verantwortung tragen.' ),
		'Die Partner-Rolle'   => array( 'Angst, die Beziehung zu verlieren oder nicht zu genügen', 'Sie hält die Harmonie, sichert dir Zugehörigkeit und erspart dir Streit und eigene Entscheidungen.', 'Verbundenheit', 'Nah sein, dich einlassen, ein Wir gestalten und dabei du selbst bleiben.' ),
	);
	$o = array(); foreach ( $v as $n => $x ) { $o[ $n ] = array( 'angst' => $x[0], 'will' => $x[1], 'pol' => $x[2], 'poldient' => $x[3] ); }
	if ( function_exists( 'mxha_liste' ) && mxha_liste() ) { // seit 1.888.0: Vorschläge je Hauptaspekt aus dem gemeinsamen Modell (Angst, Vorteil, Gegenpol, wofür die Energie dient)
		$o = array();
		foreach ( mxha_liste() as $a ) { $o[ (string) $a['name'] ] = array( 'angst' => (string) ( $a['an'] ?? '' ), 'will' => (string) ( $a['wi'] ?? '' ), 'pol' => trim( (string) preg_split( '/[;,] Gewissheit/u', (string) $a['ke'] )[0] ), 'poldient' => (string) $a['nu'] ); }
	}
	return $o;
}
// Ein Profilfeld nur füllen, wenn es noch leer ist (zum Beispiel „Die Angst dahinter“ aus dem Gespräch mit dem Aspekt oder dem Deep Dive)
function mxbn_profil_merke( $uid, $name, $feld, $text ) {
	$ob = mxbn_ober( $name, mxbn_map( $uid ) ); $text = mb_substr( trim( (string) $text ), 0, 400 );
	if ( '' === $ob || 'Beobachter' === $ob || '' === $text || ! isset( mxbn_felder()[ $feld ] ) ) { return false; }
	$p = mxbn_profile( $uid ); $x = isset( $p[ $ob ] ) && is_array( $p[ $ob ] ) ? $p[ $ob ] : array();
	if ( '' !== trim( (string) ( $x[ $feld ] ?? '' ) ) ) { return false; }
	$x[ $feld ] = $text; $p[ $ob ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) ); return true;
}
// Stimmen in deinem Kopf: Wahrheit oder Lüge (Wissen im Überblick und eigener Knopf bei Selbsterkenntnis). Ein Weg in fünf Schritten, von Kennenlernen bis zum stillen Herzen.
// Die 12 Aspekte (Wissen): Einleitung mit Link steht im Wissen vor „Wissen zu Glaubenssätzen“, die Tabelle klappt ganz unten auf (seit 1.899.1). Daten wie im Grundkurs (Vertiefung Die 12 Hauptaspekte)
function mxbn_w12_teile() {
	$r = array( 'intro' => '', 'tab' => '' );
	if ( ! function_exists( 'mxagk_daten' ) || ! function_exists( 'mxagk_tabelle' ) ) { return $r; } $d = mxagk_daten(); $bl = (array) ( $d['haupt12']['bl'] ?? array() );
	foreach ( $bl as $b ) {
		if ( 'h' === $b[0] ) { break; } // ab der ersten Überschrift folgen die einzelnen Aspekte (stehen im Grundkurs)
		if ( 'p' === $b[0] ) { if ( '' === $r['tab'] ) { $r['intro'] .= '<p>' . esc_html( $b[1] ) . '</p>'; } else { $r['tab'] .= '<p>' . esc_html( $b[1] ) . '</p>'; } } elseif ( 'tab' === $b[0] ) { $r['tab'] .= function_exists( 'mxha_liste' ) && mxha_liste() ? mxbn_w12_profile() : mxagk_tabelle( $b[1], $b[2] ); }
	}
	if ( '' !== $r['tab'] ) { $r['tab'] = '<div class="mxbn-w12">' . $r['tab'] . '</div>'; }
	return $r;
}
// Die 12 Aspekte als ausklappbare Leisten mit Profil (seit 1.964.0): Gefühle, Handlungen, unbewusst, bewusst, Kehrseite, Angst, Vorteil, Beobachterfrage. Daten aus data/hauptaspekte.php
function mxbn_w12_profile() {
	$g = function_exists( 'mxha_gruppen' ) ? mxha_gruppen() : array(); $gf = function_exists( 'mxgf_nach_seite' ) ? mxbn_w12_gefuehle( $g ) : '';
	// seit 1.1015.0 zwei Reiter: Profile und Gefühle (welches Gefühl zu welchem Aspekt und zu welcher Seite gehört)
	$h = '<div class="mxbn-w12pf">' . ( '' !== $gf ? '<div class="mxbn-pftb" role="tablist"><button type="button" class="on" data-pft="p" role="tab" aria-selected="true">🎨 Profile</button><button type="button" data-pft="g" role="tab" aria-selected="false">💭 Gefühle</button></div><div data-pfp="p">' : '' );
	// seit 1.970.0 wie im PDF „Profil aller Aspekte“: Einführung „Zwei Seiten einer Münze“, „Auf einen Blick“ und je Aspekt seine integrierte Seite
	$ef = function_exists( 'mxha_einfuehrung' ) ? mxha_einfuehrung() : array();
	if ( $ef ) {
		$h .= '<div class="mxbn-pfe"><h4>' . esc_html( $ef['titel'] ) . '</h4><p class="mxbn-pfl">' . esc_html( $ef['lead'] ) . '</p>';
		foreach ( (array) $ef['bl'] as $x ) { $h .= '<div class="mxbn-pfeb"><b>' . esc_html( $x[0] ) . '</b><span>' . wp_kses( $x[1], array( 'b' => array() ) ) . '</span></div>'; }
		$h .= '<p class="mxbn-pfw">' . esc_html( $ef['weg'] ) . '</p></div>';
		$h .= '<div class="mxbn-pfe"><h4>Auf einen Blick</h4><p class="mxbn-pfl">Jeder Aspekt und der Name seiner integrierten Seite.</p><table class="mxbn-pfa"><thead><tr><th>Nr.</th><th>Aspekt</th><th>Integrierte Seite</th></tr></thead><tbody>';
		foreach ( $g as $gk => $gn ) {
			$h .= '<tr class="gr"><td colspan="3">' . esc_html( $gn ) . '</td></tr>';
			foreach ( mxha_liste() as $a ) { if ( (string) ( $a['gr'] ?? '' ) !== (string) $gk ) { continue; } $h .= '<tr><td>' . (int) $a['nr'] . '</td><td>' . esc_html( (string) $a['name'] ) . '</td><td><b>' . esc_html( (string) ( $a['in'] ?? '' ) ) . '</b></td></tr>'; }
		}
		$h .= '</tbody></table></div><h4 class="mxbn-pfh">Die 12 Aspekte im Einzelnen</h4>';
	}
	$z = function ( $t, $x, $k = '' ) { $x = trim( (string) $x ); return '' === $x ? '' : '<div class="mxbn-pfz' . ( $k ? ' ' . $k : '' ) . '"><b>' . esc_html( $t ) . '</b><span>' . esc_html( $x ) . '</span></div>'; };
	foreach ( mxha_liste() as $a ) {
		$gr = (string) ( $a['gr'] ?? '' );
		$h .= '<details class="mxbn-pf mxbn-pf' . esc_attr( strtolower( $gr ) ) . '"><summary><span class="mxbn-pfn">' . (int) $a['nr'] . '</span><span class="mxbn-pft">' . esc_html( (string) $a['name'] ) . ( '' !== (string) ( $a['in'] ?? '' ) ? '<small class="mxbn-pfi">✦ ' . esc_html( (string) $a['in'] ) . '</small>' : '' ) . '</span><span class="mxbn-pfg">' . esc_html( (string) ( $g[ $gr ] ?? $gr ) ) . '</span></summary><div class="mxbn-pfb">'
			. ( '' !== (string) ( $a['in'] ?? '' ) ? '<div class="mxbn-pfig"><small>Integrierte Seite</small><b>' . esc_html( (string) $a['in'] ) . '</b><span>' . esc_html( (string) ( $a['is'] ?? '' ) ) . '</span></div>' : '' )
			. $z( '💭 Gefühle', $a['em'] ?? '' ) . $z( '🏃 Handlungen', $a['ha'] ?? '' )
			. $z( '🌫️ Wenn er unbewusst steuert', $a['sch'] ?? '', 'un' ) . $z( '🌟 Wenn du ihn bewusst nutzt', $a['nu'] ?? '', 'be' )
			. $z( '🔄 Kehrseite (Gegenpol)', $a['ke'] ?? '' ) . $z( '😨 Die Angst dahinter', $a['an'] ?? '' ) . $z( '🎭 Vorteil fürs Ego', $a['wi'] ?? '' )
			. $z( '🔍 Beobachterfrage', $a['fr'] ?? '' ) . $z( '🫧 Weitere Gefühle', $a['fg'] ?? '' ) . '</div></details>';
	}
	return $h . ( '' !== $gf ? '</div><div data-pfp="g" hidden>' . $gf . '</div>' : '' ) . '</div>';
}
// Reiter „Gefühle“ (seit 1.1015.0): je Aspekt eine Leiste, darin die Gefühle der unbewussten Seite und der integrierten Seite. Daten aus der Gefühle-Liste (modules/119-gefuehle.php)
function mxbn_w12_gefuehle( $g ) {
	$ns = mxgf_nach_seite(); $sum = 0; foreach ( $ns as $k => $x ) { $sum += '' === $k ? count( $x ) : count( $x['a'] ) + count( $x['i'] ); }
	if ( ! $sum ) { return ''; }
	$l = function ( $ws ) { $k = function ( $w ) { return strtr( mb_strtolower( $w ), array( 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss' ) ); }; usort( $ws, function ( $x, $y ) use ( $k ) { return strcmp( $k( $x ), $k( $y ) ); } ); return esc_html( implode( ', ', $ws ) ); };
	$h = '<div class="mxbn-pfe"><h4>Welches Gefühl gehört wohin?</h4><p class="mxbn-pfl">Jedes Gefühl gehört zu einem Aspekt. Es zeigt entweder die Seite, die unbewusst steuert, oder die integrierte Seite, die du bewusst lenkst.</p></div>';
	foreach ( mxha_liste() as $a ) {
		$n = (string) $a['name']; $x = $ns[ $n ] ?? array( 'a' => array(), 'i' => array() ); if ( ! $x['a'] && ! $x['i'] ) { continue; }
		$gr = (string) ( $a['gr'] ?? '' ); $in = (string) ( $a['in'] ?? '' );
		$h .= '<details class="mxbn-pf mxbn-pf' . esc_attr( strtolower( $gr ) ) . '"><summary><span class="mxbn-pfn">' . (int) $a['nr'] . '</span><span class="mxbn-pft">' . esc_html( $n ) . ( '' !== $in ? '<small class="mxbn-pfi">✦ ' . esc_html( $in ) . '</small>' : '' ) . '</span><span class="mxbn-pfg">' . ( count( $x['a'] ) + count( $x['i'] ) ) . ' Gefühle</span></summary><div class="mxbn-pfb mxbn-gfs">'
			. ( $x['a'] ? '<div class="mxbn-pfz un"><b>🌫️ Wenn er unbewusst steuert</b><span>' . $l( $x['a'] ) . '</span></div>' : '' )
			. ( $x['i'] ? '<div class="mxbn-pfz be"><b>✦ ' . esc_html( '' !== $in ? $in : 'Integrierte Seite' ) . ' (integriert)</b><span>' . $l( $x['i'] ) . '</span></div>' : '' ) . '</div></details>';
	}
	if ( $ns[''] ) { $h .= '<details class="mxbn-pf"><summary><span class="mxbn-pfn">👁</span><span class="mxbn-pft">Beobachter<small class="mxbn-pfi">Kein Aspekt</small></span><span class="mxbn-pfg">' . count( $ns[''] ) . ' Gefühle</span></summary><div class="mxbn-pfb"><div class="mxbn-pfz"><b>Weit und verbunden</b><span>' . $l( $ns[''] ) . '</span></div></div></details>'; }
	return $h;
}
// Wissen-Inhalt mit dem Abschnitt „Die 12 Aspekte“ (Einleitung und Link) vor den Glaubenssätzen
function mxbn_wissen_mit_12( $h ) {
	$t = mxbn_w12_teile(); if ( '' === $t['intro'] ) { return $h; }
	$bl = '<h3 class="mxbo-wh" style="margin:30px 0 12px;padding:12px 16px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:18px;text-align:left">🎨 Die 12 Aspekte</h3><div class="mxbn-w12">' . $t['intro'] . '<p><a class="mxbn-lk mxbn-w12lk" href="#">Alle 12 Aspekte mit Profil ansehen ↓</a></p></div>';
	$st = function_exists( 'mxbn_stimmen_html' ) ? mxbn_stimmen_html() : ''; if ( '' !== $st ) { $bl .= '<h3 class="mxbo-wh" style="margin:30px 0 12px;padding:12px 16px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:18px;text-align:left">🗣️ Stimmen in deinem Kopf: Wahrheit oder Lüge</h3><div class="mxbn-wz">' . $st . '</div>'; }
	$n = preg_replace( '/<h3 class="mxbo-wh"[^>]*>💭 Wissen zu Glaubenssätzen/u', $bl . '$0', $h, 1, $c );
	return $c ? $n : $h . $bl;
}
function mxbn_stimmen_html() {
	$k = array(
		array( '1 · Die Stimmen kennenlernen', 'Du hörst den ganzen Tag Stimmen im Kopf: „Du schaffst das nicht“, „Reiß dich zusammen“, „Was denken die anderen?“. Schau sie dir zuerst nur an, ohne sie zu bewerten. Was sagt die Stimme genau? Wann taucht sie auf? Wie fühlt sich dein Körper dabei an? Jede Stimme gehört zu einem Aspekt, und jeder Glaubenssatz ist ein Satz, den eine dieser Stimmen immer wieder sagt.' ),
		array( '2 · Woher kommen sie?', 'Frag dich bei jeder Stimme: Seit wann kenne ich diesen Satz? Von wem habe ich ihn zum ersten Mal gehört? Meistens reicht er weit zurück, in die Kindheit, in Schule, Familie, Kultur. Und oft klingt die Stimme dein ganzes Leben lang gleich. Das ist ein wichtiger Hinweis.' ),
		array( '3 · Programm oder Eingabe?', 'Es gibt zwei Quellen. <b>Programme</b> sind Sätze, die du durch Erziehung und Leben angenommen und als Teil von dir selbst gehalten hast. <b>Eingaben</b> kommen von Archonten (Voladores), negativen Wesen, die dir Gedanken eingeben und sich von deiner Energie ernähren. Jeder Mensch hat solche Wesen, meistens die gleichen, ein Leben lang. Daher kommen so viele negative Gedanken. Spüre bei jeder Stimme, was sie ist: ein altes Programm oder eine Eingabe, die immer wieder laut, drängend und mit Angst, Schuld oder Scham auftaucht. Du musst es nicht glauben, du darfst es prüfen.' ),
		array( '4 · Wahrheit oder Lüge?', 'Programm oder Eingabe: Beides ist nicht wahr. Keine dieser Stimmen hat dir je etwas Wahres über dich gesagt. Sie kommen nicht von deinem wahren Selbst und können es nicht, denn dein wahres Selbst wurde nie programmiert und nie eingegeben. Alle Gedanken und Stimmen im Kopf sind entweder von diesen Wesen oder einfach programmierte Sätze. Erkenne das für jede Stimme einzeln.' ),
		array( '5 · Zurück ins Herz', 'Nimm nichts Programmiertes oder Eingegebenes mehr als wahr an. Wenn eine Stimme laut wird, erkenne sie und gehe mit deiner Aufmerksamkeit ins Herz. Fühle nur dein Herz. Es ist still.' ),
	);
	$h = '<p class="mxbo-lead">Die Stimmen in deinem Kopf: Wahrheit oder Lüge? In fünf Schritten, ohne Eile.</p>';
	foreach ( $k as $i => $z ) { $h .= '<details' . ( 0 === $i ? ' open' : '' ) . '><summary><b>' . esc_html( $z[0] ) . '</b></summary><p>' . wp_kses( $z[1], array( 'b' => array() ) ) . '</p></details>'; }
	return $h;
}
// Das große Bild: worum es bei der Aspektarbeit geht (Sicht der Academy), elf Punkte, je ein Stichwort und ein Satz. Steht hinter dem Knopf oben im Beobachter.
function mxbn_bild() {
	return array(
		array( 'Aspekte', 'In dir wirken viele Aspekte (Rollen). Immer einer ist gerade am Steuer.' ),
		array( 'Vorteil', 'Dein Ego nutzt jeden Aspekt, weil er ihm etwas bringt. Der Tollpatschige / Unsichere Aspekt wirkt niedlich und unschuldig.' ),
		array( 'Angst', 'Dabei tarnt jeder Aspekt eine Angst, die Wut zum Beispiel die Angst vor Verletzung. Auch der Ängstliche Aspekt ist nur ein Aspekt.' ),
		array( 'Zwei Seiten', 'Jeder Aspekt ist polar wie eine Münze. Der Gegenpol ist seine Stärke, z. B. Entschlossenheit.' ),
		array( 'Harmonie', 'Ziel ist, beide Seiten zu erkennen, anzunehmen und zu harmonisieren.' ),
		array( 'Urangst', 'Jede Angst beruht auf der Urangst, der Frequenz der Matrix.' ),
		array( 'Trennung', 'Die Urangst kommt aus der Trennung: Du erlebst dich als getrennt, von dir selbst und von der Welt.' ),
		array( 'Gefahr', 'Darum sieht jeder Aspekt alles im Außen als Gefahr. Alles. Sogar der Optimist.' ),
		array( 'Erkennen', 'Der Schlüssel: selbst erkennen, woher die Angst kommt. Dafür ist die Selbstbeobachtung da.' ),
		array( 'Beobachter', 'Er sieht alle Aspekte, ohne einer zu sein. Mit ihm entscheidest du frei.' ),
		array( 'Freiheit', 'Hinter Angst und Beobachter liegt die Freiheit. Dorthin führt dieser Weg.' ),
		array( 'Der Weg', 'Aspekte erkennen, Gegensätze harmonisieren, Aspekte zusammenführen und integrieren. So übernimmst du im Beobachter die Kontrolle und holst dir die Herrschaft über dich und deine Realität zurück.' ),
	);
}
// Angst, Zweck, Gegenpol und dessen Zweck je Aspekt, für die Kachel „Die zwei Seiten“ im Reiter Jetzt (nur Aspekte mit Angaben)
function mxbn_pf( $uid ) {
	$o = array();
	foreach ( mxbn_profile( $uid ) as $n => $x ) { if ( ! is_array( $x ) ) { continue; } $a = array(); foreach ( array_keys( mxbn_weg_felder() ) as $k ) { $a[ $k ] = trim( (string) ( $x[ $k ] ?? '' ) ); } if ( '' !== implode( '', $a ) ) { $o[ (string) $n ] = $a; } }
	return $o;
}
// Deep Dive 2: im Gespräch bestätigte Angaben ins Profil. $fest überschreibt, $leer füllt nur leere Felder, $stufe (Wort) hebt die Stufe, senkt sie aber nie. Rückgabe: true, wenn sich etwas geändert hat
function mxbn_profil_setze( $uid, $name, $fest, $leer = array(), $stufe = '' ) {
	$ob = mxbn_ober( $name, mxbn_map( $uid ) ); if ( '' === $ob || 'Beobachter' === $ob ) { return false; }
	$p = mxbn_profile( $uid ); $x = isset( $p[ $ob ] ) && is_array( $p[ $ob ] ) ? $p[ $ob ] : array(); $vor = $x; $fe = mxbn_felder();
	foreach ( (array) $fest as $k => $v ) { $v = mb_substr( trim( (string) $v ), 0, 400 ); if ( isset( $fe[ $k ] ) && '' !== $v ) { $x[ $k ] = $v; } }
	foreach ( (array) $leer as $k => $v ) { $v = mb_substr( trim( (string) $v ), 0, 400 ); if ( isset( $fe[ $k ] ) && '' !== $v && '' === trim( (string) ( $x[ $k ] ?? '' ) ) ) { $x[ $k ] = $v; } }
	$si = array_search( mb_strtolower( trim( (string) $stufe ) ), mxbn_stufen(), true ); if ( false !== $si && (int) $si > (int) ( $x['stufe'] ?? 0 ) ) { $x['stufe'] = (int) $si; }
	if ( $x === $vor ) { return false; }
	$p[ $ob ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) ); mxbn_stufe_nachziehen( $uid, $ob ); return true;
}
// Das Formular im Deep Dive (Reiter 4): setzt die vier Weg-Felder genau so, wie sie im Formular stehen (ein leeres Feld leert die Angabe)
function mxbn_profil_form( $uid, $name, $werte ) {
	$name = trim( (string) $name ); if ( '' === $name || 'Beobachter' === mxbn_ober( $name, mxbn_map( $uid ) ) ) { return false; }
	$p = mxbn_profile( $uid ); $x = isset( $p[ $name ] ) && is_array( $p[ $name ] ) ? $p[ $name ] : array();
	foreach ( array_keys( mxbn_weg_felder() ) as $k ) { if ( ! array_key_exists( $k, (array) $werte ) ) { continue; } $v = mb_substr( trim( (string) $werte[ $k ] ), 0, 400 ); if ( '' !== $v ) { $x[ $k ] = $v; } else { unset( $x[ $k ] ); } }
	$p[ $name ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) ); mxbn_stufe_nachziehen( $uid, $name ); return true;
}
// Für die KIs (Deep Dive, Alma, Auswertung): je Aspekt, wo die Person mit ihm steht, sein Gegenpol und die Angst dahinter (nur Aspekte mit Angaben)
function mxbn_profil_zeilen( $uid, $max = 16 ) {
	$st = mxbn_stufen(); $o = array();
	foreach ( mxbn_profile( $uid ) as $n => $x ) {
		if ( ! is_array( $x ) ) { continue; } $t = array();
		if ( isset( $x['sg'] ) && isset( $st[ (int) $x['sg'] ] ) ) { $t[] = 'Stufe ' . $st[ (int) $x['sg'] ] . ' (mit Alma geprüft)'; }
		if ( isset( $x['stufe'] ) && isset( $st[ (int) $x['stufe'] ] ) ) { $t[] = ( isset( $x['sg'] ) ? 'eigene Einschätzung ' : 'Stufe ' ) . $st[ (int) $x['stufe'] ] . ( isset( $x['sg'] ) ? '' : ' (eigene Einschätzung, nicht geprüft)' ); }
		foreach ( array( 'zeigt' => 'Wie er sich zeigt', 'angst' => 'Angst dahinter', 'will' => 'Vorteil für das Ego', 'pol' => 'Gegenpol', 'poldient' => 'Gegenpol dient dazu', 'signal' => 'Frühsignal', 'satz' => 'Satz für beide Seiten', 'gewaehlt' => 'Schon frei gewählt', 'anders' => 'Was heute anders ist' ) as $k => $l ) { $v = trim( (string) ( $x[ $k ] ?? '' ) ); if ( '' !== $v ) { $t[] = $l . ': ' . mb_substr( preg_replace( '/\s+/u', ' ', $v ), 0, 160 ); } }
		if ( $t ) { $o[] = '- ' . $n . ' | ' . implode( ' | ', $t ); }
	}
	return array_slice( $o, -1 * max( 1, (int) $max ) );
}

// Die häufigsten Standard-Aspekte zuerst (höchstens 6; selbst getippte Namen kommen nie in die Schnellauswahl), der Rest hinter „Alle“; der Beobachter hat seinen festen Platz
function mxbn_aspekte( $uid ) {
	$std = array_values( (array) mxbo_aspekte() ); $z = array(); $ab = time() - 120 * DAY_IN_SECONDS;
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		$w = is_array( $x ) ? trim( (string) ( $x['w'] ?? '' ) ) : '';
		if ( '' !== $w && 'a' === ( $x['k'] ?? '' ) && (int) ( $x['ts'] ?? 0 ) >= $ab && ! mxbn_ist_beob( $w ) ) { $z[ $w ] = ( $z[ $w ] ?? 0 ) + 1; }
	}
	$map = mxbn_map( $uid ); $z2 = array(); foreach ( $z as $w => $c ) { $ob = mxbn_ober( (string) $w, $map ); if ( in_array( $ob, $std, true ) ) { $z2[ $ob ] = ( $z2[ $ob ] ?? 0 ) + $c; } } arsort( $z2 ); $eigs = array_map( 'strval', array_keys( $z2 ) ); $top = array_slice( $eigs, 0, 6 ); // nur Hauptaspekte; eigene Namen zählen für ihren Hauptaspekt
	foreach ( $std as $a ) { if ( count( $top ) >= 6 ) { break; } if ( ! in_array( $a, $top, true ) ) { $top[] = $a; } }
	$rest = array(); foreach ( array_merge( array_slice( $eigs, 6 ), $std ) as $a ) { if ( ! in_array( $a, $top, true ) && ! in_array( $a, $rest, true ) ) { $rest[] = $a; } }
	return array( $top, $rest );
}
// Welche Aspektwechsel haben schon einen Trigger (Verknüpfung „aid“ im Trigger)
function mxbn_trigger_aids() {
	$o = array(); if ( ! function_exists( 'mxbo_t_alle' ) ) { return $o; }
	foreach ( (array) mxbo_t_alle() as $t ) { $a = (string) ( $t['t']['aid'] ?? '' ); if ( '' !== $a ) { $o[ $a ] = (string) ( $t['t']['was'] ?? '' ); } } // Kennung des Wechsels => Text des Triggers
	return $o;
}
// Reiter „Jetzt“: alles von heute
// Matrix & Realität im Überblick: Anzahl je Karte (t Traumzeichen, s Reality Switch, r Realitätsbruch, b Bewusstseinsbruch), Einträge der letzten 7 Tage und die letzten fünf
function mxbn_rs_orte() { return array( 'Zuhause', 'Bei der Arbeit', 'Unterwegs', 'In der Natur', 'Bei anderen Menschen', 'Öffentlicher Ort', 'Im Auto, Bus oder Zug', 'Anderes' ); }
// Unterschied zwischen Nutzerzeit und Website-Zeit in Sekunden (Uhrzeiten zeigt Matrix & Realität in der Zeit des Nutzers)
function mxbn_versatz( $uid ) { return function_exists( 'mxln_zeit_versatz' ) ? 60 * (int) mxln_zeit_versatz( $uid ) : 0; }
function mxbn_rs_ueb( $uid, $cap = 400 ) { // $cap: so viele jüngste Einträge kommen in die Liste (die Summen zählen immer alle)
	$n = array( 't' => 0, 's' => 0, 'r' => 0, 'b' => 0 ); $l = array(); $wo = 0; $ab = time() - 604800; $v = mxbn_versatz( $uid ); $orte = mxbn_rs_orte();
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) ) { continue; } $k = (string) ( $x['k'] ?? '' );
		if ( 't' === $k ) { $a = 't'; } elseif ( 's' === $k ) { $a = in_array( (string) ( $x['ak'] ?? '' ), array( 'b', 'r' ), true ) ? (string) $x['ak'] : 's'; } else { continue; }
		$ts = (int) ( $x['ts'] ?? 0 ); $n[ $a ]++; if ( $ts >= $ab ) { $wo++; } $u = $ts + $v;
		$oz = ! empty( $x['oz'] ) || ( ! isset( $x['oz'] ) && '12:00:00' === wp_date( 'H:i:s', $ts ) ); // nachgetragen ohne Uhrzeit
		$ort = (string) ( $x['wo'] ?? '' );
		$l[] = array( 'id' => (string) ( $x['id'] ?? '' ), 'ts' => $ts, 'd' => wp_date( 'd.m.Y', $u ), 'di' => wp_date( 'Y-m-d', $u ), 'y' => wp_date( 'Y', $u ), 'm' => wp_date( 'n', $u ), 'wk' => wp_date( 'o-W', $u ), 'z' => $oz ? '' : wp_date( 'H:i', $u ), 'a' => $a, 'w' => (string) ( $x['w'] ?? '' ), 't' => (string) ( $x['t'] ?? '' ), 'wo' => in_array( $ort, $orte, true ) ? $ort : '' );
	}
	usort( $l, function ( $p, $q ) { return $q['ts'] - $p['ts']; } );
	return array( 'n' => $n, 'wo' => $wo, 'l' => array_slice( $l, 0, max( 1, (int) $cap ) ) );
}
// „Wie lange war ich weg?“ (seit 1.733.0): zählt aus Aspekt- und Trigger-Einträgen, wie lange es bis zur Rückkehr zu sich dauerte. Vergleich: letzte 30 Tage gegen die 30 Tage davor.
function mxbn_wl_stand( $uid ) {
	$st = function_exists( 'mxqe_weg_stufen' ) ? array_keys( mxqe_weg_stufen() ) : array( 's', 'm', 'h', 't' ); $leer = array_fill_keys( $st, 0 ); $jetzt = array( 'a' => $leer, 'b' => $leer ); $alle = 0; $nu = time();
	$zaehle = function ( $ts, $k ) use ( &$jetzt, &$alle, $leer, $nu ) { if ( ! isset( $leer[ $k ] ) || $ts <= 0 ) { return; } $alle++; if ( $ts >= $nu - 30 * DAY_IN_SECONDS ) { $jetzt['a'][ $k ]++; } elseif ( $ts >= $nu - 60 * DAY_IN_SECONDS ) { $jetzt['b'][ $k ]++; } };
	foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && 'a' === (string) ( $x['k'] ?? '' ) && ! empty( $x['wl'] ) ) { $zaehle( (int) ( $x['ts'] ?? 0 ), (string) $x['wl'] ); } }
	if ( function_exists( 'mxbo_t_alle' ) ) { foreach ( mxbo_t_alle() as $y ) { $t = (array) ( $y['t'] ?? array() ); if ( ! empty( $t['wl'] ) ) { $ts = strtotime( (string) $y['d'] . ' ' . ( preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $t['z'] ?? '' ) ) ? $t['z'] : '12:00' ) ); $zaehle( (int) $ts, (string) $t['wl'] ); } } }
	return array( 'n' => $alle, 'a' => $jetzt['a'], 'b' => $jetzt['b'] );
}
function mxbn_sl_ueb( $uid ) {
	$map = mxbn_map( $uid ); $aids = mxbn_trigger_aids(); $l = array();
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) || 'a' !== (string) ( $x['k'] ?? '' ) || '' === trim( (string) ( $x['w'] ?? '' ) ) ) { continue; }
		$ts = (int) ( $x['ts'] ?? 0 ); $id = (string) ( $x['id'] ?? '' ); $bl = (string) ( $x['bl'] ?? '' );
		$u = $ts + mxbn_versatz( $uid ); /* Zeit der Person */ $l[] = array( 'ts' => $ts, 'd' => wp_date( 'd.m.Y', $u ), 'y' => wp_date( 'Y', $u ), 'm' => wp_date( 'n', $u ), 'wk' => wp_date( 'o-W', $u ), 'z' => wp_date( 'H:i', $u ), 'w' => (string) $x['w'], 'ob' => mxbn_ober( $x['w'], $map ), 'bl' => isset( mxbn_luecken()[ $bl ] ) ? $bl : '', 't' => (string) ( $x['t'] ?? '' ), 'tr' => isset( $aids[ $id ] ) );
	}
	usort( $l, function ( $p, $q ) { return $q['ts'] - $p['ts']; } );
	return array_slice( $l, 0, 400 );
}
// ---------------------------------------------------------------------------
// Widerstände (seit 1.520.0): fünfte Karte der Selbsterkenntnis, als breite Zeile unter den vier Bild-Karten. Für alle im BaseCamp.
// Leitsatz: Nur wer seine inneren Widerstände kennt, hört auf, gegen sie anzukämpfen. Grundlage ist die Kurs-Lektion „Widerstände und Angst“ (data/kurs-neu.json).
//   Festhalten: wogegen (bei „Gefühl“ ein Wort aus der Gefühle-Liste), wie ich ausweiche (Dropdown mit Erklärung), welcher Hauptaspekt sich wehrt, welche Angst dahinter steckt
//   Auflösen:   geführt in fünf Schritten (bewusst machen, fühlen, Verantwortung, loslassen, Herzöffnung), am Ende „Wie fühlt es sich jetzt an?“
//   Dazu:       noch offene Widerstände, „Meine Muster“ ab drei Einträgen, Verlauf mit Suche, Jahr und Monat
// Daten: user_meta mxbn_ws, je Eintrag id, ts, g (wogegen), gf (Gefühl), tx (worum es geht), aw (Ausweich-Form), as (Hauptaspekt), an (Angst dahinter), st ('' offen, fest, leichter, geloest), lt (Zeit des Auflösens).
// ---------------------------------------------------------------------------
function mxbn_ws_gegen() { return array( 'gefuehl' => 'Ein Gefühl', 'gedanke' => 'Ein Gedanke', 'situation' => 'Eine Situation', 'mensch' => 'Ein Mensch', 'aufgabe' => 'Eine Aufgabe', 'koerper' => 'Mein Körper' ); }
// Wie man ausweicht: Name und kurze Erklärung fürs Dropdown. Schlüssel nie ändern (stehen in den Einträgen), neue hinten anfügen.
function mxbn_ws_formen() {
	return array(
		'verdraengen' => array( 'Verdrängen', 'Du schiebst es weg und schaust nicht hin.' ),
		'leugnen' => array( 'Leugnen', 'Du tust so, als wäre da gar nichts.' ),
		'ablenken' => array( 'Ablenken', 'Du greifst zum Handy, zur Arbeit oder suchst dir Beschäftigung.' ),
		'betaeuben' => array( 'Betäuben', 'Du dämpfst das Gefühl mit Essen, Alkohol, Serien oder Ähnlichem.' ),
		'schoenreden' => array( 'Schönreden', 'Du stellst es dir besser dar, als es sich anfühlt.' ),
		'beschwichtigen' => array( 'Beschwichtigen', 'Du sagst dir, es sei nicht so schlimm.' ),
		'zerdenken' => array( 'Wegerklären', 'Du analysierst und erklärst, statt zu fühlen.' ),
		'gruebeln' => array( 'Grübeln', 'Du drehst dich im Kopf im Kreis, ohne beim Gefühl anzukommen.' ),
		'starktun' => array( 'Stark tun', 'Du überspielst es und zeigst dich unberührt.' ),
		'aufschieben' => array( 'Aufschieben', 'Du verschiebst es auf später.' ),
		'kaempfen' => array( 'Dagegen ankämpfen', 'Du stemmst dich dagegen und willst es weghaben.' ),
		'rueckzug' => array( 'Rückzug', 'Du ziehst dich zurück und machst dicht.' ),
		'schieben' => array( 'Auf andere schieben', 'Du suchst die Ursache oder die Schuld im Außen.' ),
		'auslassen' => array( 'An anderen auslassen', 'Du lädst es bei jemandem ab, der nichts dafür kann.' ),
	);
}
// Kurztext eines Widerstands: wogegen, dazu die eigenen Worte
function mxbn_ws_text( $x ) { $g = (string) ( $x['g'] ?? '' ); $gf = trim( (string) ( $x['gf'] ?? '' ) ); $tx = trim( (string) ( $x['tx'] ?? '' ) ); $kopf = 'gefuehl' === $g && '' !== $gf ? 'Gefühl: ' . $gf : (string) ( mxbn_ws_gegen()[ $g ] ?? '' ); return $kopf . ( '' !== $tx ? ( '' !== $kopf ? ' · ' : '' ) . $tx : '' ); }
function mxbn_ws_stand() { return array( 'fest' => 'Noch fest', 'leichter' => 'Leichter', 'geloest' => 'Aufgelöst' ); }
function mxbn_ws_liste( $uid ) { $l = get_user_meta( $uid, 'mxbn_ws', true ); return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array(); }
// Für die Seite: Einträge (neueste zuerst) und die Zahlen für die Karte
function mxbn_ws_daten( $uid ) {
	$v = mxbn_versatz( $uid ); $heute = mxbo_tag( time() + $v ); $l = array(); $h = 0; $hl = 0; $nl = 0; $fo = mxbn_ws_formen(); $ge = mxbn_ws_gegen(); $st = mxbn_ws_stand();
	foreach ( mxbn_ws_liste( $uid ) as $x ) {
		$ts = (int) ( $x['ts'] ?? 0 ); $g = (string) ( $x['g'] ?? '' ); $aw = (string) ( $x['aw'] ?? '' ); $qe = '' === $g && '' === $aw && '' !== trim( (string) ( $x['tx'] ?? '' ) ); /* aus dem Schnelleintrag (seit 1.528.0): nur der Satz, Wogegen und Ausweich-Form folgen beim Ergänzen */ if ( ! $ts || ( ! $qe && ( ! isset( $ge[ $g ] ) || ! isset( $fo[ $aw ] ) ) ) ) { continue; }
		$u = $ts + $v; $ih = mxbo_tag( $u ) === $heute; $s = isset( $st[ (string) ( $x['st'] ?? '' ) ] ) ? (string) $x['st'] : ''; $lt = (int) ( $x['lt'] ?? 0 );
		if ( $ih ) { $h++; } if ( 'geloest' === $s ) { $nl++; if ( $lt && mxbo_tag( $lt + $v ) === $heute ) { $hl++; } }
		$l[] = array( 'id' => (string) ( $x['id'] ?? '' ), 'ts' => $ts, 'd' => wp_date( 'd.m.Y', $u ), 'y' => wp_date( 'Y', $u ), 'm' => (int) wp_date( 'n', $u ), 'z' => wp_date( 'H:i', $u ), 'h' => $ih ? 1 : 0, 'g' => $g, 'gf' => (string) ( $x['gf'] ?? '' ), 'tx' => (string) ( $x['tx'] ?? '' ), 'aw' => $aw, 'as' => (string) ( $x['as'] ?? '' ), 'an' => (string) ( $x['an'] ?? '' ), 'st' => $s );
	}
	usort( $l, function ( $p, $q ) { return $q['ts'] - $p['ts']; } );
	return array( 'l' => array_slice( $l, 0, 400 ), 'n' => count( $l ), 'nl' => $nl, 'h' => $h, 'hl' => $hl );
}
function mxbn_jetzt( $uid ) {
	$v = mxbn_versatz( $uid ); /* Uhrzeiten und Tagesgrenze in der Zeit der Person, nicht der Website */ $heute = mxbo_tag( time() + $v ); $map = mxbn_map( $uid ); $aids = mxbn_trigger_aids(); $e = array(); $rs = 0; $tz = 0; $lm = 0; $lg = 0;
	$std = function_exists( 'mxbo_aspekte' ) ? array_map( 'strval', (array) mxbo_aspekte() ) : array(); $erk = array(); // für die Kachel „Mein Rad“: welche Aspekte schon einmal am Steuer waren
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( is_array( $x ) && 'a' === ( $x['k'] ?? '' ) && count( $erk ) < count( $std ) ) { $ob = mxbn_ober( $x['w'] ?? '', $map ); if ( in_array( $ob, $std, true ) ) { $erk[ $ob ] = 1; } }
		if ( ! is_array( $x ) || mxbo_tag( (int) ( $x['ts'] ?? 0 ) + $v ) !== $heute ) { continue; } $k = (string) ( $x['k'] ?? '' );
		if ( 's' === $k ) { $rs++; } elseif ( 't' === $k ) { $tz++; }
		elseif ( 'a' === $k && '' !== trim( (string) ( $x['w'] ?? '' ) ) ) {
			$bl = isset( mxbn_luecken()[ (string) ( $x['bl'] ?? '' ) ] ) ? (string) $x['bl'] : ''; if ( '' !== $bl ) { $lg++; if ( 'danach' !== $bl ) { $lm++; } }
			$e[] = array( 'id' => (string) ( $x['id'] ?? '' ), 'ts' => (int) $x['ts'], 'z' => wp_date( 'H:i', (int) $x['ts'] + $v ), 'di' => wp_date( 'Y-m-d', (int) $x['ts'] + $v ), 'w' => (string) $x['w'], 'ob' => mxbn_ober( $x['w'], $map ), 'bl' => $bl,
				'art' => (string) ( $x['art'] ?? '' ), 't' => (string) ( $x['t'] ?? '' ), 'o' => (string) ( $x['o'] ?? '' ), 'tr' => isset( $aids[ (string) ( $x['id'] ?? '' ) ] ), 'trw' => (string) ( $aids[ (string) ( $x['id'] ?? '' ) ] ?? '' ) );
		}
	}
	usort( $e, function ( $p, $q ) { return $p['ts'] - $q['ts']; } );
	$st = function_exists( 'mxbo_start_heute' ) ? mxbo_start_heute( $uid ) : null;
	$start = is_array( $st ) && '' !== (string) ( $st['w'] ?? '' ) ? array( 'w' => (string) $st['w'], 'ob' => mxbn_ober( $st['w'], $map ), 'ts' => (int) ( $st['ts'] ?? 0 ), 'z' => wp_date( 'H:i', (int) ( $st['ts'] ?? 0 ) + $v ) ) : null; // + $v seit 1.524.0: auch die Uhrzeit des Start-Aspekts in der Zeit der Person
	return array( 'start' => $start, 'e' => $e, 'rs' => $rs, 'tz' => $tz, 'ru' => mxbn_rs_ueb( $uid ), 'su' => mxbn_sl_ueb( $uid ), 'lu' => array( $lm, $lg ), 'now' => time(), 'plan' => mxbn_schick_heute( $uid ), 'ue' => mxbn_uebung( $uid )['s'], 'ws' => mxbn_ws_daten( $uid ),
		'kz' => array( 'gs' => count( (array) ( get_user_meta( $uid, 'mxbo_gs', true ) ?: array() ) ), 'ra' => count( $erk ), 'rg' => count( $std ) ) ); // Zahlen für die vier Kacheln der Selbsterkenntnis
}
// Übung der Woche: elf kleine Übungen aus den Werkzeugen, jede Woche die nächste, zum Abhaken je Tag (user_meta mxbn_ue: Woche, Nummer, Tage)
function mxbn_uebungen() {
	return array(
		array( 'Der 3-Sekunden-Stopp', 'Halte mehrmals am Tag kurz inne und frag dich: „Wer ist gerade am Steuer?“' ),
		array( '„Ich bemerke, dass …“', 'Sag dir innerlich: „Ich bemerke, dass ich wütend werde.“ Der kleine Zusatz schafft Abstand.' ),
		array( 'Sich beim Sprechen zuhören', 'Hör dir in einem Gespräch selbst zu: Wie klingt deine Stimme, wie bewegst du dich?' ),
		array( 'Gedanken wie Wolken', 'Fünf Minuten: Sieh deinen Gedanken zu, ohne sie zu stoppen oder zu bewerten.' ),
		array( 'Verlorener Faden', 'Wenn du den Faden verlierst: Bleib einen Moment in der kurzen Leere, statt sie sofort zu füllen.' ),
		array( 'Einen Menschen beobachten', 'Achte heute bei einem Menschen darauf, wie Stimme, Gesicht und Haltung je nach Gegenüber wechseln.' ),
		array( 'Die Wechselstellen finden', 'Wähle zwei Schwellen (Arbeit, Zuhause, Telefon) und zähle nur dort deine Wechsel.' ),
		array( 'Den Aspekt bewusst wählen', 'Überlege vor einer Situation, wer dir dort am meisten hilft, und tritt in die Rolle wie in ein Kostüm.' ),
		array( 'Die zwei Seiten eines Aspekts', 'Nimm einen Aspekt, der dich oft steuert: Was bringt er dir, was kostet er dich?' ),
		array( 'Zwei Seiten: Gegenpol und Angst', 'Nimm einen Aspekt, der dich oft steuert: Welche Angst tarnt er, und was ist sein Gegenpol?' ),
		array( 'Der Abend-Rückblick', 'Drei Minuten: Wer war heute am häufigsten am Steuer? Wen wählst du morgen bewusst?' ),
		array( 'Wo erlebe ich Trennung?', 'Spür heute, wann du dich getrennt fühlst, von dir oder der Welt, und das Außen als Gefahr siehst.' ),
	);
}
function mxbn_woche_tage( $heute ) { $t = strtotime( $heute . ' 12:00:00 UTC' ); $mo = $t - ( (int) gmdate( 'N', $t ) - 1 ) * DAY_IN_SECONDS; $o = array(); for ( $i = 0; $i < 7; $i++ ) { $o[] = gmdate( 'Y-m-d', $mo + $i * DAY_IN_SECONDS ); } return $o; }
function mxbn_uebung_aus( $m, $heute ) {
	$tage = mxbn_woche_tage( $heute ); $wk = $tage[0]; $ue = mxbn_uebungen(); $n = count( $ue ); $m = is_array( $m ) ? $m : array(); $alt = (string) ( $m['w'] ?? '' );
	if ( $alt !== $wk ) { // neue Woche: die nächste Übung (so viele weiter, wie Wochen vergangen sind)
		$wo = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $alt ) ? max( 1, (int) round( ( strtotime( $wk . ' 12:00:00 UTC' ) - strtotime( $alt . ' 12:00:00 UTC' ) ) / ( 7 * DAY_IN_SECONDS ) ) ) : 0;
		$m = array( 'w' => $wk, 'i' => $wo ? ( (int) ( $m['i'] ?? 0 ) + $wo ) % $n : ( (int) gmdate( 'W', strtotime( $wk . ' 12:00:00 UTC' ) ) ) % $n, 't' => array(), 'n' => array() );
	}
	$i = ( ( (int) $m['i'] % $n ) + $n ) % $n; $t = array_values( array_intersect( $tage, array_map( 'strval', (array) ( $m['t'] ?? array() ) ) ) ); $l = array( 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ); $d = array(); $no = array();
	foreach ( (array) ( $m['n'] ?? array() ) as $k => $x ) { if ( in_array( (string) $k, $tage, true ) && is_array( $x ) ) { $no[ (string) $k ] = $x; } }
	foreach ( $tage as $k => $x ) { $d[] = array( 'd' => $x, 'l' => $l[ $k ], 'an' => in_array( $x, $t, true ), 'heute' => $x === $heute, 'zu' => $x > $heute, 'no' => $no[ $x ] ?? null ); }
	$fe = mxbn_ue_felder( $i );
	return array( 'm' => array( 'w' => $wk, 'i' => $i, 't' => $t, 'n' => $no ), 's' => array( 'i' => $i, 'titel' => $ue[ $i ][0], 'text' => $ue[ $i ][1], 'tage' => $d, 'n' => count( $t ), 'f' => $fe[0], 'asp' => $fe[1] ) );
}
// Notizfelder je Übung: [Felder, Aspekt wählen?]. Die zwei Versionen von „Die zwei Seiten eines Aspekts“ (Nr. 9 und 10) schreiben ins Profil des Aspekts, die anderen bleiben Notiz der Woche
function mxbn_ue_ziel( $i ) { $z = array( 8 => array( 'n1' => 'will', 'n2' => 'kostet' ), 9 => array( 'n1' => 'angst', 'n2' => 'pol' ) ); return $z[ (int) $i ] ?? array(); }
function mxbn_ue_felder( $i ) {
	if ( 8 === (int) $i ) { return array( array( array( 'n1', 'Was bringt er dir?' ), array( 'n2', 'Was kostet er dich?' ) ), true ); }
	if ( 9 === (int) $i ) { return array( array( array( 'n1', 'Welche Angst tarnt er?' ), array( 'n2', 'Was ist sein Gegenpol?' ) ), true ); }
	if ( 7 === (int) $i ) { return array( array( array( 'n1', 'Wie war es?' ) ), true ); }
	return array( array( array( 'n1', 'Was ist dir aufgefallen?' ) ), false );
}
function mxbn_ue_profil( $uid, $ob, $alt, $neu, $ziel = null ) {
	if ( '' === $ob ) { return; } $ziel = is_array( $ziel ) && $ziel ? $ziel : array( 'n1' => 'will', 'n2' => 'kostet' );
	$p = mxbn_profile( $uid ); $x = isset( $p[ $ob ] ) && is_array( $p[ $ob ] ) ? $p[ $ob ] : array();
	foreach ( $ziel as $n => $k ) {
		$cur = (string) ( $x[ $k ] ?? '' ); $o = (string) ( $alt[ $n ] ?? '' ); $v = (string) ( $neu[ $n ] ?? '' );
		if ( '' !== $o && '' !== $cur ) { $cur = trim( str_replace( $o, '', $cur ), " ·\n" ); }
		if ( '' !== $v ) { $cur = '' === $cur ? $v : $cur . ' · ' . $v; }
		$cur = mb_substr( $cur, 0, 400 ); if ( '' !== $cur ) { $x[ $k ] = $cur; } else { unset( $x[ $k ] ); }
	}
	$p[ $ob ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) );
}
function mxbn_uebung( $uid ) { return mxbn_uebung_aus( get_user_meta( $uid, 'mxbn_ue', true ), mxbo_tag( time() ) ); }
// „Wen schicke ich rein?“: bewusst einen Aspekt für eine Situation wählen (user_meta mxbn_w), später antippen, wie es war
function mxbn_situationen() { return array( 'Gespräch', 'Arbeit', 'Konflikt', 'Familie', 'Entscheidung', 'Termin oder Amt', 'Etwas Kreatives', 'Zur Ruhe kommen' ); }
function mxbn_ergebnisse() { return array( 'ja' => 'Geklappt', 'teils' => 'Teils', 'nein' => 'Nicht geklappt' ); }
function mxbn_schick( $uid ) { $l = get_user_meta( $uid, 'mxbn_w', true ); return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array(); }
function mxbn_schick_heute( $uid ) {
	$h = mxbo_tag( time() ); $o = array();
	foreach ( mxbn_schick( $uid ) as $x ) { if ( mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) === $h ) { $o[] = array( 'id' => (string) ( $x['id'] ?? '' ), 'z' => wp_date( 'H:i', (int) $x['ts'] ), 'sit' => (string) ( $x['sit'] ?? '' ), 'w' => (string) ( $x['w'] ?? '' ), 'erg' => isset( mxbn_ergebnisse()[ (string) ( $x['erg'] ?? '' ) ] ) ? (string) $x['erg'] : '' ); } }
	return $o;
}
// Reiter „Mein Rad“: je Hauptaspekt, wie oft am Steuer (alle und letzte 90 Tage), Trigger, Glaubenssätze, Gespräche, Stufe
// Alle eigenen Namen ohne Hauptaspekt (aus Wechseln, Start-Aspekten, Triggern, Glaubenssätzen, Gesprächen)
function mxbn_offene_namen( $uid ) {
	$map = mxbn_map( $uid ); $o = array(); $add = function ( $w ) use ( &$o, $map ) { $w = trim( (string) $w ); if ( '' === $w || mxbn_ist_beob( $w ) ) { return; } $ob = function_exists( 'mxbo_ober' ) ? (string) mxbo_ober( $w, $map ) : $w; if ( $ob === $w && ! in_array( mb_strtolower( $w ), array_map( 'mb_strtolower', (array) mxbo_aspekte() ), true ) ) { $o[ mb_strtolower( $w ) ] = $w; } };
	foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && 'a' === ( $x['k'] ?? '' ) ) { $add( $x['w'] ?? '' ); } }
	if ( function_exists( 'mxbo_starts' ) ) { foreach ( (array) mxbo_starts( $uid ) as $x ) { if ( is_array( $x ) ) { $add( $x['w'] ?? '' ); } } }
	if ( function_exists( 'mxbo_t_alle' ) ) { foreach ( (array) mxbo_t_alle() as $t ) { $add( $t['t']['asp'] ?? '' ); } }
	foreach ( array( 'mxbo_gs', 'mxbo_v' ) as $mk ) { foreach ( (array) get_user_meta( $uid, $mk, true ) as $x ) { if ( is_array( $x ) ) { $add( $x['w'] ?? '' ); } } }
	return array_values( $o );
}
// Ordnet bisher nicht zugeordnete Namen automatisch einem Hauptaspekt zu (höchstens 4 pro Aufruf, jeder Name nur alle 12 Stunden neu versucht)
function mxbn_nachordnen( $uid ) {
	if ( ! function_exists( 'mxbo_oa_auto' ) ) { return; }
	$try = get_user_meta( $uid, 'mxbn_oatry', true ); $try = is_array( $try ) ? $try : array(); $n = 0; $jetzt = time();
	foreach ( mxbn_offene_namen( $uid ) as $w ) {
		if ( $n >= 4 ) { break; } $k = mb_strtolower( $w ); if ( isset( $try[ $k ] ) && $jetzt - (int) $try[ $k ] < 12 * HOUR_IN_SECONDS ) { continue; }
		$n++; $try[ $k ] = $jetzt; mxbo_oa_auto( $uid, $w );
	}
	if ( $n ) { update_user_meta( $uid, 'mxbn_oatry', array_slice( $try, -200, null, true ) ); }
}
function mxbn_rad( $uid ) {
	mxbn_nachordnen( $uid ); $map = mxbn_map( $uid ); $ab = time() - 90 * DAY_IN_SECONDS; $a = array(); $beob = 0;
	$neu = function ( $n ) use ( &$a ) { if ( ! isset( $a[ $n ] ) ) { $a[ $n ] = array( 'name' => $n, 'n' => 0, 'n90' => 0, 'ni' => 0, 'trig' => 0, 'gs' => 0, 'gesp' => 0 ); } };
	foreach ( (array) mxbo_aspekte() as $s ) { $neu( (string) $s ); }
	$zaehl = function ( $w, $ts ) use ( &$a, &$beob, $map, $ab, $neu ) { $ob = mxbn_ober( $w, $map ); if ( '' === $ob ) { return; } if ( 'Beobachter' === $ob ) { $beob++; return; } $neu( $ob ); $a[ $ob ]['n']++; if ( (int) $ts >= $ab ) { $a[ $ob ]['n90']++; } if ( function_exists( 'mxha_ist_int' ) && mxha_ist_int( $w ) ) { $a[ $ob ]['ni']++; } }; // ni: davon mit der integrierten Seite am Steuer (seit 1.970.0)
	foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && 'a' === ( $x['k'] ?? '' ) ) { $zaehl( $x['w'] ?? '', $x['ts'] ?? 0 ); } }
	if ( function_exists( 'mxbo_starts' ) ) { foreach ( (array) mxbo_starts( $uid ) as $x ) { if ( is_array( $x ) ) { $zaehl( $x['w'] ?? '', $x['ts'] ?? 0 ); } } }
	if ( function_exists( 'mxbo_t_alle' ) ) { foreach ( (array) mxbo_t_alle() as $t ) { $ob = mxbn_ober( $t['t']['asp'] ?? '', $map ); if ( '' !== $ob && 'Beobachter' !== $ob ) { $neu( $ob ); $a[ $ob ]['trig']++; } } }
	foreach ( array( 'mxbo_gs' => 'gs', 'mxbo_v' => 'gesp' ) as $mk => $f ) {
		foreach ( (array) get_user_meta( $uid, $mk, true ) as $x ) { $ob = is_array( $x ) ? mxbn_ober( $x['w'] ?? '', $map ) : ''; if ( '' !== $ob && 'Beobachter' !== $ob ) { $neu( $ob ); $a[ $ob ][ $f ]++; } }
	}
	$pr = mxbn_profile( $uid );
	foreach ( $a as $n => $x ) {
		$auto = $x['n'] > 0 || $x['trig'] > 0 || $x['gs'] > 0 || $x['gesp'] > 0 ? 1 : 0; $s = $pr[ $n ]['stufe'] ?? null; $g = $pr[ $n ]['sg'] ?? null;
		$a[ $n ]['se'] = mxbn_form_stufe( $pr[ $n ] ?? array(), null !== $s ? max( 0, min( mxbn_stufe_max(), (int) $s ) ) : $auto, array( 'frei' => mxbn_frei_grenze( $uid, $n ) ) ); // BaseCamp: früher gewählte Stufe, dann weiter durch Ausfüllen (seit 1.1028.0)
		$a[ $n ]['sg'] = max( $auto, null !== $g ? max( 0, min( mxbn_stufe_max(), (int) $g ) ) : 0 ); // mit Alma geprüft (Mentor Portal, seit 1.1027.0)
		$a[ $n ]['stufe'] = mxbn_mp() ? $a[ $n ]['sg'] : $a[ $n ]['se'];
	}
	$haupt = array_map( 'mb_strtolower', (array) mxbo_aspekte() ); foreach ( $a as $n => $x ) { $a[ $n ]['extra'] = in_array( mb_strtolower( $n ), $haupt, true ) ? 0 : 1; }
	$l = array_values( $a ); usort( $l, function ( $p, $q ) { if ( $p['extra'] !== $q['extra'] ) { return $p['extra'] - $q['extra']; } return ( $q['n90'] - $p['n90'] ) ?: ( ( $q['n'] - $p['n'] ) ?: ( ( $q['trig'] + $q['gs'] ) - ( $p['trig'] + $p['gs'] ) ) ); } );
	return array( 'l' => $l, 'beob' => $beob );
}
// Profil eines Aspekts: wann er auftaucht, Unteraspekte, letzte Trigger, Glaubenssätze, Gespräche, Steckbrief
function mxbn_profil( $uid, $name ) {
	$map = mxbn_map( $uid ); $un = array(); $ort = array(); $zeit = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 ); $n = 0;
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) || 'a' !== ( $x['k'] ?? '' ) || mxbn_ober( $x['w'] ?? '', $map ) !== $name ) { continue; } $n++;
		$w = trim( (string) $x['w'] ); if ( $w !== $name ) { $un[ $w ] = ( $un[ $w ] ?? 0 ) + 1; }
		foreach ( function_exists( 'mxbo_sit_teile' ) ? mxbo_sit_teile( $x['o'] ?? '' ) : array() as $o ) { $ort[ $o ] = ( $ort[ $o ] ?? 0 ) + 1; }
		$h = (int) wp_date( 'G', (int) $x['ts'] ); $zeit[ $h < 5 ? 'Nachts' : ( $h < 11 ? 'Morgens' : ( $h < 17 ? 'Mittags' : ( $h < 23 ? 'Abends' : 'Nachts' ) ) ) ]++;
	}
	if ( function_exists( 'mxbo_starts' ) ) { foreach ( (array) mxbo_starts( $uid ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $name ) { $n++; } } } // Start-Aspekte zählen wie im Rad mit
	arsort( $un ); arsort( $ort ); arsort( $zeit ); $tr = array(); $gs = array(); $ge = array();
	if ( function_exists( 'mxbo_t_alle' ) ) {
		foreach ( (array) mxbo_t_alle() as $t ) { if ( mxbn_ober( $t['t']['asp'] ?? '', $map ) === $name ) { $tr[] = array( 'd' => wp_date( 'j.n.', strtotime( $t['d'] . ' 12:00:00' ) ), 'was' => (string) ( $t['t']['was'] ?? '' ), 'st' => (int) ( $t['t']['st'] ?? 0 ) ); } }
	}
	foreach ( array_reverse( (array) get_user_meta( $uid, 'mxbo_gs', true ) ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $name ) { $gs[] = array( 't' => (string) ( $x['t'] ?? '' ), 'n' => (string) ( $x['n'] ?? '' ) ); } }
	foreach ( array_reverse( (array) get_user_meta( $uid, 'mxbo_v', true ) ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $name ) { $ge[] = array( 'd' => wp_date( 'j.n.Y', (int) ( $x['ts'] ?? 0 ) ), 'was' => (string) ( $x['was'] ?? '' ) ); } }
	$tm = array(); // Träume, in denen die Person dieser Aspekt war (Nachtlabor, „Wer warst du im Traum?“)
	if ( function_exists( 'mxnn_fig' ) && function_exists( 'mxnn_zeile' ) && function_exists( 'mxtr_t' ) ) {
		$ids = array(); foreach ( mxnn_fig( $uid ) as $sid => $fw ) { if ( mxbn_ober( $fw, $map ) === $name ) { $ids[] = (int) $sid; } }
		if ( $ids ) { global $wpdb; rsort( $ids ); foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id,tag,uhr,wann,art,klarheit,text,eindruck FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND id IN (' . implode( ',', array_slice( $ids, 0, 200 ) ) . ') ORDER BY tag DESC, id DESC', $uid ) ) as $r ) { $z = mxnn_zeile( $r ); $tm[] = array( 'd' => $z['lab'], 'was' => $z['titel'] ?: $z['sn'] ); } }
	}
	$wsl = array(); // Widerstände, bei denen sich dieser Aspekt wehrt (seit 1.522.0), neueste zuerst
	foreach ( array_reverse( mxbn_ws_liste( $uid ) ) as $x ) { if ( (string) ( $x['as'] ?? '' ) !== $name || ! isset( mxbn_ws_formen()[ (string) ( $x['aw'] ?? '' ) ] ) ) { continue; } $wsl[] = array( 'd' => wp_date( 'j.n.', (int) ( $x['ts'] ?? 0 ) + mxbn_versatz( $uid ) ), 'was' => mxbn_ws_text( $x ), 'aw' => mxbn_ws_formen()[ (string) $x['aw'] ][0], 'st' => (string) ( mxbn_ws_stand()[ (string) ( $x['st'] ?? '' ) ] ?? '' ) ); }
	$p = mxbn_profile( $uid )[ $name ] ?? array(); $fe = array(); foreach ( mxbn_felder() as $k => $l ) { $fe[ $k ] = (string) ( $p[ $k ] ?? '' ); }
	return array( 'name' => $name, 'n' => $n, 'unter' => array_slice( array_keys( $un ), 0, 8 ), 'orte' => array_slice( array_keys( $ort ), 0, 3 ), 'zeit' => $n ? (string) array_key_first( $zeit ) : '',
		'trig' => array_slice( $tr, 0, 3 ), 'trn' => count( $tr ), 'ws' => array_slice( $wsl, 0, 3 ), 'wsn' => count( $wsl ), 'gs' => array_slice( $gs, 0, 3 ), 'gsn' => count( $gs ), 'gesp' => array_slice( $ge, 0, 2 ), 'gen' => count( $ge ), 'f' => $fe, 'sit' => mxbn_sit_pub( $uid, $name ), 'frei' => call_user_func( mxbn_frei_grenze( $uid, $name ) ), 'stand' => mxbn_mp() && function_exists( 'mxsc_stand' ) ? mxsc_stand( $uid, $name ) : null, 'traum' => array_slice( $tm, 0, 3 ), 'trmn' => count( $tm ), 'nl' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'nachtlabor', 'nn' => 'traeume' ) ) : '' );
}
// Reiter „Mein Weg“: Beobachter-Lücke je Woche (letzte 8 Wochen) und Zahlen
function mxbn_weg( $uid ) {
	$wo = array(); $mo = strtotime( 'monday this week', strtotime( wp_date( 'Y-m-d' ) . ' 12:00:00' ) );
	for ( $i = 7; $i >= 0; $i-- ) { $t = $mo - $i * 7 * DAY_IN_SECONDS; $wo[ gmdate( 'Y-m-d', $t ) ] = array( 'l' => gmdate( 'j.n.', $t ), 'danach' => 0, 'mitten' => 0, 'davor' => 0, 'ohne' => 0 ); }
	$z = array( 'a' => 0, 's' => 0, 't' => 0 );
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) ) { continue; } $k = (string) ( $x['k'] ?? '' ); if ( isset( $z[ $k ] ) ) { $z[ $k ]++; } if ( 'a' !== $k ) { continue; }
		$w = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( mxbo_tag( (int) $x['ts'] ) . ' 12:00:00' ) ) ); if ( ! isset( $wo[ $w ] ) ) { continue; }
		$bl = (string) ( $x['bl'] ?? '' ); $wo[ $w ][ isset( mxbn_luecken()[ $bl ] ) ? $bl : 'ohne' ]++;
	}
	$st = array_fill( 0, count( mxbn_stufen() ), 0 ); foreach ( mxbn_rad( $uid )['l'] as $r ) { $st[ (int) $r['stufe'] ]++; }
	return array( 'wo' => array_values( $wo ), 'z' => $z, 'trig' => function_exists( 'mxbo_t_alle' ) ? count( (array) mxbo_t_alle() ) : 0, 'gs' => count( (array) get_user_meta( $uid, 'mxbo_gs', true ) ?: array() ),
		'gesp' => count( (array) get_user_meta( $uid, 'mxbo_v', true ) ?: array() ), 'st' => $st );
}

// ---------------------------------------------------------------------------
// Speichern (ein Aufruf je Tipp), nur eigene Daten
// ---------------------------------------------------------------------------
function mxbn_text( $k, $n ) { return mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, $n ); }
// Wann war es? Datum (höchstens ein Jahr zurück, nicht in der Zukunft) und freiwillige Uhrzeit in der Zeitzone der Seite. Ohne Angabe: jetzt. Früherer Tag ohne Uhrzeit: 12 Uhr.
function mxbn_wann( $d, $z, $jetzt, $v = 0, &$oz = null ) { // $v: Nutzerzeit minus Website-Zeit in Sekunden; $oz: nachgetragen ohne Uhrzeit
	$oz = false; if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) { return $jetzt; } $zo = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
	$hat = (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $z ); $heute = ( new DateTime( '@' . ( $jetzt + $v ) ) )->setTimezone( $zo )->format( 'Y-m-d' );
	if ( ! $hat && $d >= $heute ) { return $jetzt; }
	try { $t = ( new DateTime( $d . ' ' . ( $hat ? $z : '12:00' ) . ':00', $zo ) )->getTimestamp() - $v; } catch ( Exception $e ) { return $jetzt; }
	$oz = ! $hat; return max( $jetzt - 366 * DAY_IN_SECONDS, min( $jetzt, $t ) );
}
// Neuer Zeitpunkt für einen Aspektwechsel (seit 1.523.0): $zd leer = der Tag bleibt. Gibt einen Fehlertext zurück oder '' und setzt $nts.
function mxbn_wechsel_zeit( $uid, $alt, $zd, $zt, &$nts ) {
	if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $zt ) ) { return 'Bitte gib die Uhrzeit als Stunde und Minute an.'; }
	$vz = mxbn_versatz( $uid ); $jetzt = time(); $heute = wp_date( 'Y-m-d', $jetzt + $vz ); if ( '' === $zd ) { $zd = wp_date( 'Y-m-d', (int) $alt + $vz ); }
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $zd ) || ! checkdate( (int) substr( $zd, 5, 2 ), (int) substr( $zd, 8, 2 ), (int) substr( $zd, 0, 4 ) ) ) { return 'Bitte gib ein gültiges Datum an.'; }
	if ( $zd > $heute ) { return 'Dieses Datum liegt in der Zukunft.'; } if ( $zd < wp_date( 'Y-m-d', $jetzt + $vz - 366 * DAY_IN_SECONDS ) ) { return 'Das liegt zu weit zurück. Nachtragen geht bis zu einem Jahr.'; }
	$zo = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' ); try { $t = ( new DateTime( $zd . ' ' . $zt . ':00', $zo ) )->getTimestamp() - $vz; } catch ( Exception $ex ) { return 'Bitte gib ein gültiges Datum an.'; }
	if ( $t > $jetzt + 59 ) { return 'Diese Uhrzeit liegt in der Zukunft.'; } $t = min( $t, $jetzt );
	$st = $zd === $heute && function_exists( 'mxbo_start_heute' ) ? mxbo_start_heute( $uid ) : null;
	if ( is_array( $st ) && '' !== (string) ( $st['w'] ?? '' ) && $t < 60 * intdiv( (int) ( $st['ts'] ?? 0 ), 60 ) ) { return 'Das liegt vor deinem Start-Aspekt (' . wp_date( 'H:i', (int) $st['ts'] + $vz ) . ' Uhr). Ändere zuerst den Start-Aspekt.'; }
	$nts = $t; return '';
}
// Uhrzeit des Start-Aspekts von heute (seit 1.526.0): nicht in der Zukunft und nicht nach dem ersten Wechsel des Tages. Gibt einen Fehlertext zurück oder '' und setzt $nts.
function mxbn_start_zeit( $uid, $zt, &$nts ) {
	if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $zt ) ) { return 'Bitte gib die Uhrzeit als Stunde und Minute an.'; }
	$vz = mxbn_versatz( $uid ); $jetzt = time(); $heute = wp_date( 'Y-m-d', $jetzt + $vz ); $zo = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
	try { $t = ( new DateTime( $heute . ' ' . $zt . ':00', $zo ) )->getTimestamp() - $vz; } catch ( Exception $ex ) { return 'Bitte gib die Uhrzeit als Stunde und Minute an.'; }
	if ( $t > $jetzt + 59 ) { return 'Diese Uhrzeit liegt in der Zukunft.'; } $t = min( $t, $jetzt ); $erst = 0;
	foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && 'a' === ( $x['k'] ?? '' ) && wp_date( 'Y-m-d', (int) ( $x['ts'] ?? 0 ) + $vz ) === $heute && ( ! $erst || (int) $x['ts'] < $erst ) ) { $erst = (int) $x['ts']; } }
	if ( $erst && $t > $erst ) { return 'Der Start-Aspekt muss vor deinem ersten Wechsel liegen (' . wp_date( 'H:i', $erst + $vz ) . ' Uhr).'; }
	$nts = $t; return '';
}
// Gehört zu dem Wechsel ein Trigger, wandert er mit: neue Uhrzeit, bei anderem Datum auch der Tag im Logbuch (sonst stellt der Trigger-Abgleich die alte Zeit wieder her)
function mxbn_trigger_zeit( $aid, $nts ) {
	if ( '' === (string) $aid || ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_eintraege_save' ) ) { return false; }
	$e = mxtb_eintraege(); if ( ! is_array( $e ) ) { return false; } $nd = wp_date( 'Y-m-d', (int) $nts ); $nz = wp_date( 'H:i', (int) $nts );
	foreach ( $e as $d => $x ) {
		if ( ! is_array( $x ) || empty( $x['trig'] ) || ! is_array( $x['trig'] ) ) { continue; }
		foreach ( $x['trig'] as $i => $t ) {
			if ( ! is_array( $t ) || (string) ( $t['aid'] ?? '' ) !== (string) $aid ) { continue; } $t['z'] = $nz;
			if ( (string) $d === $nd ) { $e[ $d ]['trig'][ $i ] = $t; }
			else { unset( $e[ $d ]['trig'][ $i ] ); $e[ $d ]['trig'] = array_values( $e[ $d ]['trig'] ); if ( ! isset( $e[ $nd ] ) || ! is_array( $e[ $nd ] ) ) { $e[ $nd ] = array(); } $e[ $nd ]['trig'] = array_values( (array) ( $e[ $nd ]['trig'] ?? array() ) ); $e[ $nd ]['trig'][] = $t; }
			mxtb_eintraege_save( $e ); return true;
		}
	}
	return false;
}
function mxbn_heute_voll( $uid ) { $h = mxbo_tag( time() ); $n = 0; foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) === $h ) { $n++; } } return $n >= 150; }
add_action( 'wp_ajax_mxbn', function () {
	check_ajax_referer( 'mxbn', 'n' ); $uid = get_current_user_id(); if ( ! empty( $_POST['mp'] ) ) { $GLOBALS['mxbn_mp'] = 1; } // Aufruf aus dem Mentor Portal: geprüfte Stufen
	if ( ! $uid || ! mxbn_ok() ) { wp_send_json_error( 'Diese Ansicht ist gerade nicht verfügbar.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $r = array();
	$name = function ( $k ) { return mb_substr( trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, 200 ); };
	if ( 'j' === $o ) { wp_send_json_success( array( 'j' => mxbn_jetzt( $uid ) ) ); } // nur den Stand neu laden (nach einem Schnelleintrag, seit 1.528.0)
	if ( 'rad' === $o ) { wp_send_json_success( array( 'rad' => mxbn_rad( $uid ) ) ); }
	if ( 'weg' === $o ) { wp_send_json_success( array( 'weg' => mxbn_weg( $uid ) ) ); }
	if ( 'lis' === $o ) { wp_send_json_success( array( 'gsl' => mxbn_gs_kurz(), 'tl' => mxbn_tr_liste( $uid ), 'ws' => mxbn_ws_daten( $uid ) ) ); } // seit 1.968.0: frische Listen zum Nachlesen (auch nach einem Schnelleintrag)
	if ( 'profil' === $o ) { $nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); if ( '' === $nm ) { wp_send_json_error(); } wp_send_json_success( array( 'p' => mxbn_profil( $uid, $nm ) ) ); }
	if ( 'szu' === $o ) { update_user_meta( $uid, 'mxbn_szu', empty( $_POST['v'] ) ? 0 : 1 ); wp_send_json_success(); }
	if ( 'rszu' === $o ) { update_user_meta( $uid, 'mxbn_rszu', empty( $_POST['v'] ) ? 0 : 1 ); wp_send_json_success(); } // Matrix-Einführung: zugeklappt merken
	if ( 'bild' === $o ) { update_user_meta( $uid, 'mxbn_bild', 1 ); wp_send_json_success(); } // „Das große Bild“ wurde gesehen (öffnet beim ersten Besuch von selbst)
	if ( in_array( $o, array( 'wsneu', 'wslos', 'wsweg' ), true ) ) { // Widerstände: festhalten, Stand nach dem Auflösen, löschen
		$l = mxbn_ws_liste( $uid );
		if ( 'wsneu' === $o ) {
			$g = sanitize_key( wp_unslash( $_POST['g'] ?? '' ) ); $aw = sanitize_key( wp_unslash( $_POST['aw'] ?? '' ) );
			if ( ! isset( mxbn_ws_gegen()[ $g ] ) ) { wp_send_json_error( 'Bitte wähle aus, wogegen sich etwas in dir wehrt.' ); }
			if ( ! isset( mxbn_ws_formen()[ $aw ] ) ) { wp_send_json_error( 'Bitte wähle aus, wie du ausweichst.' ); }
			$as = $name( 'as' ); if ( '' !== $as ) { $as = mxbo_wahl( $as ); } // nur Hauptaspekte oder ihre integrierte Seite (seit 1.970.0)
			$nid = substr( md5( uniqid( (string) $uid, true ) ), 0, 12 );
			$l[] = array( 'id' => $nid, 'ts' => time(), 'g' => $g, 'gf' => 'gefuehl' === $g ? ( function_exists( 'mxtp_eins_sauber' ) ? mxtp_eins_sauber( 'gf', $name( 'gf' ) ) : mb_substr( $name( 'gf' ), 0, 60 ) ) : '', 'tx' => mxbn_text( 'tx', 300 ), 'aw' => $aw, 'as' => $as, 'an' => mxbn_text( 'an', 300 ), 'st' => '', 'lt' => 0 );
			$l = array_slice( $l, -600 ); $r['wsid'] = $nid;
		} else {
			$da = false;
			foreach ( $l as $i => $x ) {
				if ( '' === $id || (string) ( $x['id'] ?? '' ) !== $id ) { continue; } $da = true;
				if ( 'wsweg' === $o ) { unset( $l[ $i ] ); } else { $s = sanitize_key( wp_unslash( $_POST['st'] ?? '' ) ); if ( ! isset( mxbn_ws_stand()[ $s ] ) ) { wp_send_json_error(); } $l[ $i ]['st'] = $s; $l[ $i ]['lt'] = time(); }
				break;
			}
			if ( ! $da ) { wp_send_json_error( 'Diesen Eintrag gibt es nicht mehr.' ); }
		}
		update_user_meta( $uid, 'mxbn_ws', array_values( $l ) );
		wp_send_json_success( $r + array( 'j' => mxbn_jetzt( $uid ) ) );
	}
	if ( 'sitadd' === $o || 'sitdel' === $o ) { // Situationen als eigene Einträge (seit 1.1029.0)
		$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); if ( '' === $nm ) { wp_send_json_error(); }
		if ( 'sitadd' === $o ) {
			$a = sanitize_key( $_POST['a'] ?? '' ); $w = array(); foreach ( array_keys( (array) ( mxbn_sit_arten()[ $a ]['f'] ?? array() ) ) as $k ) { $w[ $k ] = wp_unslash( $_POST[ $k ] ?? '' ); }
			$f = mxbn_sit_neu( $uid, $nm, $a, $w, 'selbst', sanitize_text_field( wp_unslash( $_POST['d'] ?? '' ) ) ); if ( '' !== $f ) { wp_send_json_error( $f ); }
		} else {
			$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $p = mxbn_profile( $uid ); $ob = mxbn_ober( $nm, mxbn_map( $uid ) );
			if ( isset( $p[ $ob ] ) && is_array( $p[ $ob ] ) ) { $p[ $ob ]['sit'] = array_values( array_filter( (array) ( $p[ $ob ]['sit'] ?? array() ), function ( $e ) use ( $id ) { return ! is_array( $e ) || ( $e['id'] ?? '' ) !== $id; } ) ); update_user_meta( $uid, 'mxbn_p', $p ); }
		}
		wp_send_json_success( array( 'rad' => mxbn_rad( $uid ), 'sit' => mxbn_sit_pub( $uid, mxbn_ober( $nm, mxbn_map( $uid ) ) ) ) );
	}
	if ( 'psave' === $o ) { // Stufe und Steckbrief eines Aspekts
		$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); if ( '' === $nm ) { wp_send_json_error(); }
		$p = mxbn_profile( $uid ); $x = isset( $p[ $nm ] ) && is_array( $p[ $nm ] ) ? $p[ $nm ] : array();
		if ( isset( $_POST['stufe'] ) && ! mxbn_mp() ) { $x['stufe'] = max( 0, min( mxbn_stufe_max(), (int) $_POST['stufe'] ) ); } // im Mentor Portal setzt nur der Stufen-Check mit Alma die Stufe
		foreach ( mxbn_felder() as $k => $l ) { if ( isset( $_POST[ $k ] ) ) { $v = mxbn_text( $k, 400 ); if ( '' !== $v ) { $x[ $k ] = $v; } else { unset( $x[ $k ] ); } } }
		$p[ $nm ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) ); mxbn_stufe_nachziehen( $uid, $nm );
		wp_send_json_success( array( 'rad' => mxbn_rad( $uid ) ) );
	}
	if ( 'start' === $o || 'a' === $o ) { // Start-Aspekt des Tages oder Aspektwechsel: ein Tipp
		$w = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ); if ( '' === $w ) { wp_send_json_error( 'Bitte tippe einen Aspekt an oder schreib einen auf.' ); }
		if ( 'start' === $o ) { // seit 1.1009.0 über die eine Stelle (modules/153-start-aspekt.php): Uhrzeit bleibt beim Tauschen, Challenge und Verlauf stimmen
			if ( ! function_exists( 'mxsa_setzen' ) ) { wp_send_json_error( 'Der Start-Aspekt lässt sich gerade nicht eintragen.' ); }
			$sr = mxsa_setzen( $uid, $w, isset( $_POST['zt'] ) ? (string) wp_unslash( $_POST['zt'] ) : '' ); if ( '' !== $sr['f'] ) { wp_send_json_error( $sr['f'] ); }
		} else {
			if ( mxbn_heute_voll( $uid ) ) { wp_send_json_error( 'Für heute reicht es. Bis morgen!' ); }
			$e = mxbo_alle( $uid ); $r['id'] = substr( md5( $uid . microtime() ), 0, 10 ); $e[] = array( 'id' => $r['id'], 'ts' => time(), 'k' => 'a', 'w' => $w, 't' => '', 'o' => '' ); mxbo_speichern( $uid, $e );
		}
		if ( ! mxbn_ist_beob( $w ) && function_exists( 'mxbo_oa_auto' ) ) { $r['ob'] = mxbo_oa_auto( $uid, $w ); } // eigener Name: einem Hauptaspekt zuordnen (wie in der bisherigen Ansicht)
	} elseif ( 'u' === $o ) { // Einzelheiten zu einem Aspektwechsel
		$e = mxbo_alle( $uid ); $ix = -1; foreach ( $e as $i => $x ) { if ( is_array( $x ) && ( $x['id'] ?? '' ) === $id && 'a' === ( $x['k'] ?? '' ) ) { $ix = $i; break; } }
		if ( '' === $id || $ix < 0 ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); }
		$zneu = 0; // Uhrzeit und (seit 1.523.0) Datum des Wechsels ändern: nicht in der Zukunft, heute nicht vor dem Start-Aspekt
		if ( isset( $_POST['zt'] ) ) {
			$zf = mxbn_wechsel_zeit( $uid, (int) ( $e[ $ix ]['ts'] ?? time() ), isset( $_POST['zd'] ) ? (string) wp_unslash( $_POST['zd'] ) : '', (string) wp_unslash( $_POST['zt'] ), $zneu );
			if ( '' !== $zf ) { wp_send_json_error( $zf ); } $e[ $ix ]['ts'] = $zneu; unset( $e[ $ix ]['oz'] );
		}
		if ( isset( $_POST['bl'] ) ) { $bl = sanitize_key( wp_unslash( $_POST['bl'] ) ); if ( isset( mxbn_luecken()[ $bl ] ) ) { $e[ $ix ]['bl'] = $bl; } else { unset( $e[ $ix ]['bl'] ); } }
		if ( isset( $_POST['art'] ) ) { $art = sanitize_key( wp_unslash( $_POST['art'] ) ); if ( in_array( $art, array( 'rolle', 'ausgeloest' ), true ) ) { $e[ $ix ]['art'] = $art; } else { unset( $e[ $ix ]['art'] ); } }
		if ( isset( $_POST['t'] ) ) { $e[ $ix ]['t'] = mxbn_text( 't', 1000 ); }
		if ( isset( $_POST['ort'] ) ) { $e[ $ix ]['o'] = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['ort'] ) ) ), 0, 300 ); }
		mxbo_speichern( $uid, $e ); $neu = $e[ $ix ]; $tw = mxbn_text( 'tw', 600 ); if ( $zneu ) { mxbn_trigger_zeit( $id, $zneu ); }
		if ( 'ausgeloest' === ( $neu['art'] ?? '' ) && '' !== $tw && function_exists( 'mxbo_t_speichern' ) && function_exists( 'mxbo_t_ok' ) && mxbo_t_ok() && ! isset( mxbn_trigger_aids()[ $id ] ) ) {
			$beob = mxbn_ist_beob( $neu['w'] ); $st = (string) (int) ( $_POST['st'] ?? 0 );
			$rt = mxbo_t_speichern( $uid, wp_date( 'Y-m-d', (int) $neu['ts'] ), wp_date( 'H:i', (int) $neu['ts'] ), $tw, (string) ( $neu['o'] ?? '' ), '', '', $beob ? '' : (string) $neu['w'], $st, '', $beob ? array() : array( 'aid' => $id ) );
			if ( ! $rt[0] ) { wp_send_json_error( (string) $rt[1] ); }
			// Der Trigger-Abgleich schreibt Zeit und Notiz des Wechsels neu: Zeitpunkt, Notiz und Angaben von eben bleiben erhalten
			$e = mxbo_alle( $uid ); foreach ( $e as $i => $x ) { if ( is_array( $x ) && ( $x['id'] ?? '' ) === $id ) { $e[ $i ] = array_merge( $x, array( 'ts' => $neu['ts'], 'art' => 'ausgeloest', 'o' => (string) ( $neu['o'] ?? '' ) ), '' !== (string) ( $neu['t'] ?? '' ) ? array( 't' => $neu['t'] ) : array(), isset( $neu['bl'] ) ? array( 'bl' => $neu['bl'] ) : array() ); } }
			mxbo_speichern( $uid, $e );
		}
	} elseif ( 'd' === $o ) { // Eintrag löschen
		if ( isset( mxbn_trigger_aids()[ $id ] ) ) { wp_send_json_error( 'Zu diesem Wechsel gehört ein Trigger. Lösche bitte den Trigger, der Wechsel verschwindet dann mit: Karte „Trigger“, „Meine Einträge“.' ); }
		$e = array(); $weg = false; foreach ( mxbo_alle( $uid ) as $x ) { if ( '' !== $id && is_array( $x ) && ( $x['id'] ?? '' ) === $id ) { $weg = true; continue; } $e[] = $x; }
		if ( ! $weg ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } mxbo_speichern( $uid, $e );
	} elseif ( 's' === $o || 't' === $o ) { // Reality Switch oder Traumzeichen im Alltag
		$w = 's' === $o ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ) : ''; $tx = mxbn_text( 't', 1000 );
		if ( '' === $w && '' === $tx ) { wp_send_json_error( 's' === $o ? 'Bitte tippe an, was anders war, oder schreib es auf.' : 'Bitte schreib auf, was ungewöhnlich war.' ); }
		if ( mxbn_heute_voll( $uid ) ) { wp_send_json_error( 'Für heute reicht es. Bis morgen!' ); }
		$ak = 's' === $o ? sanitize_key( wp_unslash( $_POST['ak'] ?? '' ) ) : ''; $oz = false; $n = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => mxbn_wann( (string) wp_unslash( $_POST['d'] ?? '' ), (string) wp_unslash( $_POST['z'] ?? '' ), time(), mxbn_versatz( $uid ), $oz ), 'k' => $o, 'w' => $w, 't' => $tx, 'o' => '', 'oz' => $oz ? 1 : 0 ); if ( in_array( $ak, array( 'b', 'r' ), true ) ) { $n['ak'] = $ak; }
		$ort = sanitize_text_field( wp_unslash( $_POST['wo'] ?? '' ) ); if ( in_array( $ort, mxbn_rs_orte(), true ) ) { $n['wo'] = $ort; }
		$e = mxbo_alle( $uid ); $e[] = $n; mxbo_speichern( $uid, $e );
	} elseif ( 'rsu' === $o ) { // Eintrag in Matrix & Realität ändern
		$e = mxbo_alle( $uid ); $ix = -1; foreach ( $e as $i => $x ) { if ( is_array( $x ) && '' !== $id && ( $x['id'] ?? '' ) === $id && in_array( (string) ( $x['k'] ?? '' ), array( 's', 't' ), true ) ) { $ix = $i; break; } }
		if ( $ix < 0 ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } $rs = 's' === $e[ $ix ]['k'];
		$w = $rs ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ) : ''; $tx = mxbn_text( 't', 1000 );
		if ( '' === $w && '' === $tx ) { wp_send_json_error( $rs ? 'Bitte wähle, was anders war, oder schreib es auf.' : 'Bitte schreib auf, was ungewöhnlich war.' ); }
		$e[ $ix ]['w'] = $w; $e[ $ix ]['t'] = $tx; $ort = sanitize_text_field( wp_unslash( $_POST['wo'] ?? '' ) ); if ( in_array( $ort, mxbn_rs_orte(), true ) ) { $e[ $ix ]['wo'] = $ort; } else { unset( $e[ $ix ]['wo'] ); }
		$v = mxbn_versatz( $uid ); $d = (string) wp_unslash( $_POST['d'] ?? '' ); $z = (string) wp_unslash( $_POST['z'] ?? '' ); $alt = wp_date( 'Y-m-d', (int) $e[ $ix ]['ts'] + $v );
		if ( '' !== $z || $d !== $alt ) { $oz = false; $e[ $ix ]['ts'] = mxbn_wann( $d, $z, time(), $v, $oz ); $e[ $ix ]['oz'] = $oz ? 1 : 0; } // Tag gleich und keine Uhrzeit: Zeitpunkt bleibt
		mxbo_speichern( $uid, $e );
	} elseif ( 'trig' === $o ) { // Trigger kurz festhalten; mit Aspekt legt der Beobachter den passenden Wechsel selbst an
		if ( ! function_exists( 'mxbo_t_speichern' ) || ! function_exists( 'mxbo_t_ok' ) || ! mxbo_t_ok() ) { wp_send_json_error( 'Der Trigger lässt sich gerade nicht eintragen.' ); }
		$tw = mxbn_text( 'tw', 600 ); $w = $name( 'w' ); $st = (int) ( $_POST['st'] ?? 0 ); if ( '' === $tw ) { wp_send_json_error( 'Bitte schreib kurz auf, was dich getriggert hat.' ); }
		$td = preg_replace( '/[^0-9-]/', '', (string) ( $_POST['d'] ?? '' ) ); $tz = preg_replace( '/[^0-9:]/', '', (string) ( $_POST['z'] ?? '' ) ); $ta = implode( ' · ', array_slice( mxbo_sit_teile( mxbn_text( 'a', 600 ) ), 0, 12 ) );
		$rt = mxbo_t_speichern( $uid, '' !== $td ? $td : wp_date( 'Y-m-d' ), '' !== $tz ? $tz : wp_date( 'H:i' ), $tw, $ta, mxbn_text( 're', 600 ), mxbn_text( 'da', 600 ), mxbn_ist_beob( $w ) ? '' : $w, $st >= 1 && $st <= 5 ? (string) $st : '', mxbn_text( 'wu', 600 ) ); if ( empty( $rt[0] ) ) { wp_send_json_error( (string) ( $rt[1] ?? 'Das hat nicht geklappt.' ) ); }
	} elseif ( 'gsadd' === $o ) { // Glaubenssatz festhalten (gleiche Felder wie in der bisherigen Ansicht)
		$t = mxbn_text( 't', 300 ); if ( '' === $t ) { wp_send_json_error( 'Bitte schreib den Satz auf.' ); } $w = $name( 'w' ); $th = $name( 'th' ); $tx = mxbn_text( 'tx', 300 );
		$pl = sanitize_key( wp_unslash( $_POST['pol'] ?? '' ) ); $pl = in_array( $pl, array( 'pos', 'neg' ), true ) ? $pl : ''; $nn = 'neg' === $pl ? mxbn_text( 'neu', 300 ) : '';
		$g = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 't' => $t, 'th' => '' !== $th ? $th : 'Sonstiges', 'w' => $w, 'q' => $name( 'q' ), 's' => ( ( $sv0 = (int) ( $_POST['s'] ?? 0 ) ) >= 1 && $sv0 <= 5 ? (string) $sv0 : '' ), 'n' => $nn, 'k' => '', 'kc' => 0 ) + ( '' !== $pl ? array( 'pol' => $pl ) : array() );
		if ( '' !== $tx ) { $g['tl'] = array( array( 'd' => wp_date( 'Y-m-d' ), 'tx' => $tx ) ); }
		$l = mxbo_liste( 'mxbo_gs' ); $l[] = $g; update_user_meta( $uid, 'mxbo_gs', array_slice( $l, -1 * ( function_exists( 'mxbo_gs_max' ) ? mxbo_gs_max() : 3000 ) ) ); if ( '' !== $w && ! mxbn_ist_beob( $w ) && function_exists( 'mxbo_oa_auto' ) ) { mxbo_oa_auto( $uid, $w ); } $r['gid'] = $g['id'];
	} elseif ( 'gstrag' === $o ) { // neuen oder positiven Satz als tragenden Satz übernehmen (für die gewählte Dauer, 10× am Tag in Mein Tag und Check-in)
		$sz = mxbn_text( 'sz', 300 ); if ( '' === $sz || ! function_exists( 'mxen_wsatz_setzen' ) ) { wp_send_json_error( 'Das lässt sich gerade nicht übernehmen.' ); }
		mxen_wsatz_setzen( $sz, function_exists( 'mxen_wsatz_tage_merken' ) ? mxen_wsatz_tage_merken( (int) ( $_POST['tg'] ?? 0 ) ) : 7 ); // Dauer: 1, 3, 7 oder 14 Tage (wird gemerkt); bleibt im BaseCamp, seit 1.525.0 nicht mehr in Meine Entwicklung
	} elseif ( 'ddfrei' === $o ) { // Deep Dive für alle öffnen oder wieder sperren (nur Leitung)
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Das darf nur die Leitung.' ); } update_option( 'mxbn_dd_frei', ! empty( $_POST['v'] ) ? 1 : 0 );
	} elseif ( 'oaset' === $o ) { // eigenen Aspekt-Namen einem Hauptaspekt zuordnen (oder Zuordnung lösen)
		$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); $oa = trim( sanitize_text_field( wp_unslash( $_POST['oa'] ?? '' ) ) ); $mm = mxbn_map( $uid );
		if ( '' === $nm || ( '' !== $oa && ! in_array( $oa, (array) mxbo_aspekte(), true ) ) ) { wp_send_json_error( 'Ungültig.' ); }
		foreach ( array_keys( $mm ) as $k ) { if ( mb_strtolower( trim( (string) $k ) ) === mb_strtolower( $nm ) ) { unset( $mm[ $k ] ); } }
		if ( '' !== $oa ) { $mm[ $nm ] = $oa; } update_user_meta( $uid, 'mxoa_map', array_slice( $mm, -300, null, true ) );
	} elseif ( 'trweg' === $o ) { // Trigger löschen (seit 1.1014.0), der dazugehörige Aspektwechsel geht mit
		if ( ! function_exists( 'mxbo_t_loeschen' ) || ! mxbo_t_loeschen( $uid, (string) wp_unslash( $_POST['tid'] ?? '' ) ) ) { wp_send_json_error( 'Der Trigger wurde nicht gefunden.' ); }
	} elseif ( 'gsweg' === $o ) { // Glaubenssatz löschen (seit 1.1014.0)
		$l = mxbo_liste( 'mxbo_gs' ); $n = array_values( array_filter( $l, function ( $x ) use ( $id ) { return ! is_array( $x ) || '' === $id || ( $x['id'] ?? '' ) !== $id; } ) );
		if ( count( $n ) === count( $l ) ) { wp_send_json_error( 'Der Glaubenssatz wurde nicht gefunden.' ); } update_user_meta( $uid, 'mxbo_gs', $n );
	} elseif ( 'gspol' === $o ) { // Glaubenssatz nachträglich als positiv oder negativ einordnen
		$pl = sanitize_key( wp_unslash( $_POST['pol'] ?? '' ) ); $l = mxbo_liste( 'mxbo_gs' ); $da = false;
		if ( in_array( $pl, array( 'pos', 'neg' ), true ) ) { foreach ( $l as $i => $x ) { if ( '' !== $id && is_array( $x ) && ( $x['id'] ?? '' ) === $id ) { $l[ $i ]['pol'] = $pl; $da = true; } } }
		if ( ! $da ) { wp_send_json_error( 'Der Glaubenssatz wurde nicht gefunden.' ); } update_user_meta( $uid, 'mxbo_gs', $l );
	} elseif ( 'gsup' === $o ) { // Wahrheit prüfen: wie wahr, wie stark, neuer Satz
		$l = mxbo_liste( 'mxbo_gs' ); $da = false;
		foreach ( $l as $i => $x ) {
			if ( '' === $id || ! is_array( $x ) || ( $x['id'] ?? '' ) !== $id ) { continue; } $da = true;
			if ( isset( $_POST['s'] ) ) { $sv = (int) $_POST['s']; $l[ $i ]['s'] = $sv >= 1 && $sv <= 5 ? (string) $sv : ''; }
			if ( isset( $_POST['neu'] ) ) { $l[ $i ]['n'] = mxbn_text( 'neu', 300 ); }
			if ( isset( $_POST['wp'] ) ) { $wp = sanitize_key( wp_unslash( $_POST['wp'] ) ); if ( in_array( $wp, array( 'ja', 'teils', 'nein' ), true ) ) { $l[ $i ]['wp'] = $wp; } else { unset( $l[ $i ]['wp'] ); } }
		}
		if ( ! $da ) { wp_send_json_error( 'Der Glaubenssatz wurde nicht gefunden.' ); } update_user_meta( $uid, 'mxbo_gs', $l );
	} elseif ( 'vadd' === $o ) { // Gespräch mit dem Aspekt
		$w = $name( 'w' ); if ( '' === $w ) { wp_send_json_error( 'Bitte wähle zuerst den Aspekt aus.' ); }
		$v = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 'w' => $w, 'was' => $name( 'was' ), 'wann' => mb_substr( implode( ' · ', array_slice( mxbo_sit_teile( mxbn_text( 'wann', 300 ) ), 0, 12 ) ), 0, 300 ), 'a1' => mxbn_text( 'a1', 600 ), 'a2' => mxbn_text( 'a2', 600 ), 'a3' => mxbn_text( 'a3', 600 ), 'ang' => mxbn_text( 'ang', 600 ), 'gef' => $name( 'gef' ) );
		if ( '' === $v['a1'] . $v['a2'] . $v['a3'] . $v['ang'] . $v['was'] . $v['wann'] ) { wp_send_json_error( 'Bitte schreib mindestens eine Antwort auf.' ); }
		$l = mxbo_liste( 'mxbo_v' ); $l[] = $v; update_user_meta( $uid, 'mxbo_v', array_slice( $l, -100 ) );
		mxbn_profil_merke( $uid, $w, 'angst', $v['a2'] ); // „Wovor hast du Angst?“ wird zur „Angst dahinter“ im Profil, wenn dort noch nichts steht
	} elseif ( 'schick' === $o ) { // Wen schicke ich rein?
		$w = $name( 'w' ); $sit = mb_substr( $name( 'sit' ), 0, 80 ); if ( '' === $sit ) { wp_send_json_error( 'Bitte tippe an, welche Situation ansteht.' ); } if ( '' === $w ) { wp_send_json_error( 'Bitte tippe an, wen du schickst.' ); }
		$l = mxbn_schick( $uid ); $l[] = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 'sit' => $sit, 'w' => $w, 'erg' => '' ); update_user_meta( $uid, 'mxbn_w', array_slice( $l, -200 ) );
		if ( ! mxbn_ist_beob( $w ) && function_exists( 'mxbo_oa_auto' ) ) { mxbo_oa_auto( $uid, $w ); }
	} elseif ( 'schickerg' === $o ) { // … und wie es war (oder wieder löschen)
		$l = array(); $da = false; $erg = sanitize_key( wp_unslash( $_POST['erg'] ?? '' ) );
		foreach ( mxbn_schick( $uid ) as $x ) { if ( '' !== $id && ( $x['id'] ?? '' ) === $id ) { $da = true; if ( ! empty( $_POST['weg'] ) ) { continue; } $x['erg'] = isset( mxbn_ergebnisse()[ $erg ] ) ? $erg : ''; } $l[] = $x; }
		if ( ! $da ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } update_user_meta( $uid, 'mxbn_w', $l );
	} elseif ( 'tzl' === $o ) { // Traumzeichen aus dem Alltag in die eigene Traumzeichen-Liste (Nachtlabor) übernehmen
		$nm = mb_substr( $name( 'name' ), 0, 60 ); if ( '' === $nm || ! function_exists( 'mxtr_zeichen_aendern' ) ) { wp_send_json_error( 'Bitte schreib ein Wort für dein Traumzeichen auf.' ); } mxtr_zeichen_aendern( $uid, 'add', $nm, '' );
	} elseif ( 'ue' === $o || 'uenext' === $o ) { // Übung der Woche: Tag abhaken oder eine andere Übung nehmen
		$u = mxbn_uebung( $uid ); $m = $u['m'];
		if ( 'uenext' === $o ) { $m['i'] = ( $m['i'] + 1 ) % count( mxbn_uebungen() ); $m['t'] = array(); $m['n'] = array(); }
		else {
			$d = (string) wp_unslash( $_POST['d'] ?? '' ); if ( ! in_array( $d, mxbn_woche_tage( mxbo_tag( time() ) ), true ) || $d > mxbo_tag( time() ) ) { wp_send_json_error(); }
			$alt = isset( $m['n'][ $d ] ) && is_array( $m['n'][ $d ] ) ? $m['n'][ $d ] : array(); $zl = mxbn_ue_ziel( $m['i'] ); $prof = (bool) $zl;
			if ( 'aus' === (string) ( $_POST['mode'] ?? '' ) ) { // Haken zurücknehmen: Notiz und Profil-Eintrag verschwinden mit
				$m['t'] = array_values( array_diff( $m['t'], array( $d ) ) ); unset( $m['n'][ $d ] ); if ( $prof ) { mxbn_ue_profil( $uid, (string) ( $alt['ob'] ?? '' ), $alt, array(), $zl ); }
			} else {
				if ( ! in_array( $d, $m['t'], true ) ) { $m['t'][] = $d; }
				$w = $name( 'w' ); $ob = '' !== $w ? mxbn_ober( $w, mxbn_map( $uid ) ) : ''; $neu = array( 'n1' => mxbn_text( 'n1', 400 ), 'n2' => $prof ? mxbn_text( 'n2', 400 ) : '', 'ob' => $ob );
				if ( $prof && '' === $ob && ( '' !== $neu['n1'] || '' !== $neu['n2'] ) ) { wp_send_json_error( 'Bitte tippe zuerst an, welchen Aspekt du meinst.' ); }
				if ( $prof ) { mxbn_ue_profil( $uid, (string) ( $alt['ob'] ?? '' ), $alt, array(), $zl ); mxbn_ue_profil( $uid, $ob, array(), $neu, $zl ); }
				if ( '' !== $neu['n1'] || '' !== $neu['n2'] || '' !== $ob ) { $m['n'][ $d ] = $neu; } else { unset( $m['n'][ $d ] ); }
			}
		}
		update_user_meta( $uid, 'mxbn_ue', $m );
	} else { wp_send_json_error(); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	if ( in_array( $o, array( 'gsadd', 'gspol', 'gsup', 'gsweg' ), true ) ) { $r['gsl'] = mxbn_gs_kurz(); } // seit 1.968.0: neuer Glaubenssatz steht sofort in den Listen
	if ( 'trig' === $o || 'trweg' === $o ) { $r['tl'] = mxbn_tr_liste( $uid ); }
	wp_send_json_success( $r + array( 'j' => mxbn_jetzt( $uid ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche
// ---------------------------------------------------------------------------
function mxbn_html( $o = array() ) {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; } $slim = ! empty( $o['slim'] ); $rsonly = ! empty( $o['rsonly'] ); $mp = ! empty( $o['mp'] ); // mp: Ego & Aspekte im Mentor Portal, mit den Vertiefungs-Funktionen (seit 1.591.0)
	list( $top, $rest ) = mxbn_aspekte( $uid ); $sit = array();
	if ( function_exists( 'mxbo_sit_gruppen' ) ) { foreach ( (array) mxbo_sit_gruppen() as $n => $g ) { $sit[] = array( (string) $n, array_values( (array) ( $g[1] ?? array() ) ) ); } }
	$cfg = array( 'n' => wp_create_nonce( 'mxbn' ), 'u' => admin_url( 'admin-ajax.php' ), 'j' => mxbn_jetzt( $uid ), 'top' => $top, 'rest' => $rest, 'a12' => function_exists( 'mxmr_a12' ) ? mxmr_a12() : array(), 'int' => function_exists( 'mxha_int_js' ) ? mxha_int_js() : array(), 'std' => array_values( (array) mxbo_aspekte() ), 'sit' => $sit,
		'rszu' => (int) get_user_meta( get_current_user_id(), 'mxbn_rszu', true ), 'szu' => ! empty( $o['zu'] ) ? 1 : (int) get_user_meta( get_current_user_id(), 'mxbn_szu', true ), 'arten' => mxbn_rs_arten(), 'tzerk' => function_exists( 'mxbo_arten' ) ? (string) ( mxbo_arten()['t'][2] ?? '' ) : '', 'sprj' => function_exists( 'mxbo_sprung_arten_je' ) ? mxbo_sprung_arten_je() : array(), 'spr' => function_exists( 'mxbo_sprung_arten' ) ? array_values( (array) mxbo_sprung_arten() ) : array(), 'stufen' => mxbn_stufen(), 'stx' => mxbn_stufen_text(), 'grp' => mxbn_stufen_gruppen(), 'sita' => mxbn_sit_arten(), 'sitmin' => mxbn_sit_min(), 'ffr' => mxbn_feld_fragen(), 'sc' => $mp && function_exists( 'mxsc_cfg' ) ? mxsc_cfg( $uid ) : null, 'lu' => mxbn_luecken(), 'felder' => mxbn_felder(), 'wegf' => mxbn_weg_felder(), 'pf' => (object) mxbn_pf( $uid ), 'bild' => mxbn_bild(), 'bildneu' => get_user_meta( $uid, 'mxbn_bild', true ) ? 0 : 1, 'themen' => function_exists( 'mxbo_glaub_themen' ) ? array_values( (array) mxbo_glaub_themen() ) : array(),
		'gef' => function_exists( 'mxbo_fuehr_gef' ) ? array_values( (array) mxbo_fuehr_gef() ) : array(), 'tria' => function_exists( 'mxbo_t_optionen' ) ? array_values( (array) mxbo_t_optionen() ) : array(), 'quellen' => function_exists( 'mxbo_glaub_quellen' ) ? mxbo_glaub_quellen() : array(), 'blk' => function_exists( 'mxbo_fuehr_blk' ) ? mxbo_fuehr_blk() : array(), 'sitp' => function_exists( 'mxbo_situationen_plus' ) ? mxbo_situationen_plus() : array(), 'gn' => wp_create_nonce( 'mxbo' ), 'sits' => mxbn_situationen(), 'erg' => mxbn_ergebnisse(), 'trigok' => function_exists( 'mxbo_t_speichern' ) ? 1 : 0, 'tzok' => function_exists( 'mxtr_zeichen_aendern' ) ? 1 : 0,
		'wsneu' => 0, /* rotes „NEU“ an der Karte Widerstände: zwei Wochen nach dem Start (21.11.2026) */ 'wsg' => mxbn_ws_gegen(), 'wsf' => mxbn_ws_formen(), 'wss' => mxbn_ws_stand(), 'gfg' => function_exists( 'mxln_gf_def' ) ? array_values( array_filter( array_map( function ( $g ) { return $g[2] ? array( $g[0] . ' ' . $g[1], array_values( $g[2] ) ) : null; }, mxln_gf_def() ) ) ) : array(),
		'gsl' => mxbn_gs_kurz(), 'tl' => mxbn_tr_liste( $uid ), 'wls' => function_exists( 'mxqe_weg_wahl' ) ? mxqe_weg_wahl() : array(), 'wl' => mxbn_wl_stand( $uid ), 'np' => function_exists( 'mxnp_cfg' ) ? mxnp_cfg( $uid ) : array(), 'ex' => function_exists( 'mxex_cfg' ) ? mxex_cfg( $uid ) : array(), 'aw' => function_exists( 'mxaw_cfg' ) ? mxaw_cfg( $uid ) : array(), 'tragok' => function_exists( 'mxen_wsatz_setzen' ) ? 1 : 0, 'tragtg' => function_exists( 'mxen_wsatz_tage' ) ? mxen_wsatz_tage() : 7, 'tragw' => function_exists( 'mxen_wsatz_tage_wahl' ) ? mxen_wsatz_tage_wahl() : array( 7 => '7 Tage' ),
		'stm' => mxbn_stimmen_html(), 'w12' => mxbn_w12_teile()['tab'], 'wza' => function_exists( 'mxbo_a_werkzeug' ) && function_exists( 'mxbo_bal' ) ? mxbo_bal( mxbo_a_werkzeug() ) : '', 'wzs' => function_exists( 'mxbo_s_werkzeug' ) && function_exists( 'mxbo_bal' ) ? mxbo_bal( mxbo_s_werkzeug() ) : '', 'alt' => mxbn_url( array( 'alt' => 1 ) ), 'orte' => mxbn_rs_orte(), 'ddmx' => function_exists( 'mxdk_ok' ) && mxdk_ok() ? 1 : 0, 'dd' => function_exists( 'mxdk_ok' ) && mxdk_ok() && ( $mp || mxbn_dd_frei() ) ? 1 : 0, 'ddz' => ( $mp || mxbn_dd_frei() ) ? 0 : 1, 'mp' => $mp ? 1 : 0, 'modus' => isset( $o['modus'] ) ? (string) $o['modus'] : '', 'akach' => 'asp' === ( $o['modus'] ?? '' ) ? mxbn_akach( $uid ) : null, 'ddu' => $mp && function_exists( 'mxp_teil_url' ) ? mxp_teil_url( 'deepdive' ) : '', 'wia' => function_exists( 'mxbo_a_wissen' ) && function_exists( 'mxbo_bal' ) ? mxbn_wissen_mit_12( mxbo_bal( mxbo_a_wissen() ) ) : '', 'ddadm' => current_user_can( 'manage_options' ) ? 1 : 0, 'slim' => $slim ? 1 : 0, 'rsonly' => $rsonly ? 1 : 0, 'start' => ( ! $slim && isset( $_GET['bn'] ) && in_array( $_GET['bn'], array( 'rs', 'weg' ), true ) ) ? sanitize_key( $_GET['bn'] ) : 'asp' );
	return mxbn_css() . mxbn_rs_bild_css() . mxbn_sl_bild_css() . '<div class="mxbn" id="mxbn" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '">' . ( $rsonly ? '' : '' ) . ( $slim || $rsonly ? '' : '<div class="mxbn-kopf"><h2>🎭 Beobachter</h2><a class="mxbn-buch" href="' . esc_url( mxbn_url( array( 'alt' => 1, 'tab' => 'wissen' ) ) ) . '" aria-label="Wissen">📖</a></div>' )
		. ( $slim || $rsonly ? '' : '<button type="button" class="mxbn-bildk" id="mxbn-bildk"><span>⭐ Die Aspekte-Übung ist der Grundstein.</span><b>Das große Bild ›</b></button>' )
		. ( $slim || $rsonly ? '' : '<div class="mxbn-tabs" role="tablist"><button type="button" class="on" data-t="asp">Aspektarbeit</button><button type="button" data-t="rs">Reality Switch</button><button type="button" data-t="weg">Mein Weg</button></div>' )
		. '<div class="mxbn-pane" id="mxbn-pane"></div><p class="mxbn-fuss">🔒 Deine Einträge siehst nur du.</p></div>' . ( $mp && function_exists( 'mxsc_assets' ) ? mxsc_assets() : '' ) . mxbn_js() . ( function_exists( 'mxci_ov_assets' ) ? mxci_ov_assets() : '' );
}
// Unterseiten (Wissen, Verlauf …): oben ein Weg zurück
function mxbn_alt_leiste() { return '<p class="mxci-zur" style="margin:0 0 10px"><a href="' . esc_url( mxbn_url() ) . '" style="display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border-radius:999px;border:1.5px solid #cdbfff;background:#fff;color:#4b2fd0;font-weight:700;font-size:14px;text-decoration:none">‹ Beobachter</a></p>'; }

// Knöpfe und Links dieser Ansicht (für den Hover-Schutz, modules/110-hover-schutz.php)
function mxbn_klicks() { return array( 'mxbn-ekp', 'mxbn-rz', 'mxbn-mk', 'mxbn-dk', 'mxbn-ut', 'mxbn-eha', 'mxbn-ak', 'mxbn-akm', 'mxbn-aw', 'mxbn-dd', 'mxbn-ar', 'mxbn-bildk', 'mxbn-wtb', 'mxbn-lzr', 'mxbn-lzkb', 'mxbn-buch', 'mxbn-ddl', 'mxbn-chip', 'mxbn-fc', 'mxbn-gh', 'mxbn-hk', 'mxbn-kk', 'mxbn-kl', 'mxbn-kn', 'mxbn-lk', 'mxbn-mehr', 'mxbn-opt', 'mxbn-pr', 'mxbn-rot', 'mxbn-sw', 'mxbn-ut', 'mxbn-vb', 'mxbn-weg', 'mxbn-zs', 'mxbn-x', 'mxbn-z', 'mxbn-stk', 'mxbn-sgold', 'mxbn-bk', 'mxbn-wsk', 'mxbn-wsr', 'mxbn-wso', 'mxbn-wsv' ); }
function mxbn_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$css = <<<'CSS'
.mxbn{max-width:none;margin:0 auto 14px;color:#14112b;font-size:16px;line-height:1.4}.mxbn *,.mxbn-sh *{box-sizing:border-box}.mxbn [hidden],.mxbn-sh [hidden]{display:none!important}
.mxbn button,.mxbn-sh button{font-family:inherit;text-transform:none;letter-spacing:0;line-height:1.2;margin:0;box-shadow:none;-webkit-tap-highlight-color:transparent}
.mxbn-kopf{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 4px}.mxbn .mxbn-kopf h2{margin:0;padding:0;font-size:24px;font-weight:800;text-transform:none;letter-spacing:0}
.mxbn .mxbn-buch{display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;font-size:20px;text-decoration:none!important}
.mxbn-bildk{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;min-height:46px;margin:0 0 12px;padding:6px 14px;border-radius:14px;border:2px solid #b8860b;background:linear-gradient(135deg,#ffd75e,#f5a623);color:#3a2500;font-size:14px;font-weight:800;text-align:left;cursor:pointer;box-shadow:0 2px 10px rgba(245,166,35,.45)}.mxbn-bildk b{flex:none;font-weight:900;color:#fff;background:#c0392b;border-radius:999px;padding:5px 12px;white-space:nowrap}.mxbn-bp{display:grid;grid-template-columns:34px minmax(0,1fr);gap:10px;align-items:center;margin:0 0 8px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #e3ddf7}.mxbn-bp i{display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#2a1670;color:#f3d27a;font-style:normal;font-weight:800}.mxbn-bp p{margin:0;font-size:14.5px;line-height:1.35;color:#14112b}.mxbn-bp b{display:block;font-weight:800;color:#4b2fd0}.mxbn-bs{display:grid;grid-template-columns:86px minmax(0,1fr);gap:10px;align-items:center;margin:0 0 6px;font-size:14px;color:#14112b}.mxbn-bs span{display:flex;align-items:center;justify-content:center;min-height:30px;border-radius:99px;color:#fff;font-size:12.5px;font-weight:800}.mxbn-kn.mxbn-zs{position:relative;width:100%;margin:10px 0 0;padding:14px 62px 14px 16px;border-radius:18px;border:2px solid #0a7ea4!important;background:#eaf6fb!important;color:#075a75!important;box-shadow:none}.mxbn-zs b{font-size:15.5px;font-weight:800;line-height:1.2;color:#14112b}.mxbn-zs small{font-size:12.5px;font-weight:800;color:#075a75!important}.mxbn-zs .mxbn-hs{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;filter:none}.mxbn-sxw{margin:12px 0 0}.mxbn-sxw .mxbn-zs{margin:0 0 10px}.mxbn-zs.mxbn-bw{border-color:#b8860b!important;background:#fbf3df!important;color:#6b4e00!important}.mxbn-zs.mxbn-bw small{color:#6b4e00!important}.mxbn-zs.mxbn-bw:after{background:#b8860b}.mxbn-zs:after{content:"+";position:absolute;right:14px;top:50%;translate:0 -50%;width:34px;height:34px;border-radius:50%;background:#0a7ea4;color:#fff;font-size:24px;font-weight:800;line-height:32px;text-align:center}.mxbn-mz div{min-height:52px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:6px;border-radius:14px;background:#f3efff;border:2px solid #cdbfff;text-align:center;font-size:14.5px;font-weight:800;color:#14112b}.mxbn-mz div small{font-size:11.5px;font-weight:800;color:#6a6585}.mxbn-mz div.pol{background:#eaf6fb;border-color:#0a7ea4}.mxbn-mz>span{text-align:center;font-size:18px;font-weight:800;color:#6a6585}.mxbn-awz{display:grid;gap:10px;margin:10px 0 12px}.mxbn-awz>.mxbn-kn{margin:0!important}.mxbn-rw{display:flex;flex-direction:column}.mxbn-rw>.mxbn-rk{order:1}.mxbn-rw>.mxbn-rl{order:2}
.mxbn-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;margin:0 0 14px;padding:4px;border-radius:16px;background:#ece8fb}
.mxbn .mxbn-tabs button{min-height:46px;padding:0 6px;border:0;border-radius:12px;background:transparent;color:#4a3c8f;font-size:15px;font-weight:800;cursor:pointer}.mxbn .mxbn-tabs button.on{background:#2a1670;color:#f3d27a}
.mxbn-karte{margin:0 0 12px;padding:14px;border-radius:18px;background:#fff;border:1px solid #e3ddf7}.mxbn-lade{padding:30px 0;text-align:center;color:#6a6585}
.mxbn-kt{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxbn-kt small{font-size:12.5px;font-weight:700;color:#4b2fd0;white-space:nowrap}



.mxbn-bar{display:flex;height:22px;border-radius:99px;overflow:hidden;background:#e0d9f7}.mxbn-bar i{display:block;min-width:6px;height:100%}

.mxbn-leg{display:flex;flex-wrap:wrap;gap:4px 12px;font-size:12.5px;font-weight:700;color:#3b3660}.mxbn-leg span{display:inline-flex;align-items:center;gap:5px}.mxbn-leg i{display:block;width:10px;height:10px;border-radius:3px}
.mxbn-liste{display:grid;gap:6px;margin:12px 0 0}
.mxbn .mxbn-z{display:grid;grid-template-columns:max-content minmax(0,1fr) auto;align-items:center;gap:8px;width:100%;min-height:48px;padding:6px 10px;border-radius:14px;border:1px solid #e3ddf7;background:#faf9fe;color:#14112b;font-size:14.5px;text-align:left;cursor:pointer}
.mxbn-z .zt{min-width:40px;font-size:12.5px;font-weight:700;color:#6a6585;white-space:nowrap;font-variant-numeric:tabular-nums}.mxbn-z b{font-weight:800;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbn-z .st{cursor:default}
.mxbn .mxbn-sqh{display:flex;justify-content:space-between;align-items:baseline;gap:8px}.mxbn .mxbn-sq{display:grid;gap:5px;margin:10px 0 0;padding:10px 12px;border-radius:16px}.mxbn .mxbn-sq b{font-size:14px}.mxbn .mxbn-sq small{font-size:11.5px;color:#6a6585}.mxbn .mxbn-sq select{width:100%;min-height:42px}
.mxbn .mxbn-kompakt{padding:10px 12px}.mxbn .mxbn-kompakt .mxbn-kt{margin:0 0 6px;font-size:14px}.mxbn .mxbn-kompakt .mxbn-bar{height:10px}.mxbn .mxbn-kompakt .mxbn-leg{margin-top:6px;gap:2px 10px;font-size:11.5px}.mxbn .mxbn-kompakt .mxbn-leg i{width:8px;height:8px}.mxbn .mxbn-kompakt .mxbn-lz{color:#6a6585;font-weight:600}.mxbn .mxbn-kompakt .mxbn-liste{gap:4px;margin:8px 0 0}.mxbn .mxbn-kompakt .mxbn-z{min-height:34px;padding:3px 9px;border-radius:11px;font-size:13.5px;grid-template-columns:max-content minmax(0,1fr) auto}
.mxbn-pl{display:inline-flex;align-items:center;min-height:26px;padding:0 9px;border-radius:99px;font-size:11.5px;font-weight:800;white-space:nowrap;background:#ece5ff;color:#4b2fd0}.mxbn-pl.davor{background:#e8f7ec;color:#17692f}.mxbn-pl.mitten{background:#fbf0d2;color:#7a5600}.mxbn-pl.leer{background:transparent;border:1.5px dashed #cdbfff;color:#6a6585}
.mxbn-frage{margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxbn-frage small{display:block;margin-top:2px;font-size:13px;font-weight:600;color:#6a6585}
.mxbn-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 6px}
.mxbn .mxbn-ak,.mxbn-sh .mxbn-ak{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0;padding:0;border:0;background:transparent;color:#14112b;cursor:pointer}
.mxbn-ak i{display:flex;align-items:center;justify-content:center;width:60px;height:60px;border-radius:50%;border:2px solid #cdbfff;background:#fff;font-style:normal;font-size:26px;font-weight:800;line-height:1;color:#4b2fd0}
.mxbn-ak span{display:block;max-width:100%;font-size:12px;font-weight:700;line-height:1.2;text-align:center;overflow-wrap:break-word;-webkit-hyphens:auto;hyphens:auto}.mxbn-ak small{display:block;max-width:100%;margin-top:-2px;font-size:10.5px;font-weight:400;line-height:1.2;text-align:center;opacity:.72;overflow-wrap:break-word}.mxbn-ak.int i{border-color:#d9b95f;box-shadow:0 0 0 2px rgba(217,185,95,.35)}.mxbn-ak.int.on i{background:#d9b95f;border-color:#d9b95f;color:#1a1405}.mxbn-ish{margin:0 0 10px;font-size:12.5px;line-height:1.4;opacity:.85}
.mxbn-ak.on i{box-shadow:0 0 0 3px rgba(124,77,255,.3)}.mxbn-ak.beob i{border-color:#1a9a4a;background:#e3f6ea}.mxbn-ak.beob.on i{background:#1a9a4a;box-shadow:0 0 0 3px rgba(26,154,74,.3)}.mxbn-akm i{border-style:dashed;color:#6a6585}
.mxbn-alle{margin:14px 0 0;padding:12px;border-radius:16px;background:#f6f4fd;border:1px solid #e3ddf7}
.mxbn-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxbn-wlk{margin:10px 0;padding:10px 12px;border-radius:14px;background:#f1f8ee;border:1px solid #cfe5c8}.mxbn-wlk p{margin:6px 0 0;font-size:14px}.mxbn-wlz{display:grid;grid-template-columns:84px 1fr 28px;gap:8px;align-items:center;margin:6px 0;font-size:14px}.mxbn-wlz i{display:block;height:10px;border-radius:6px;background:#4f9a45;min-width:2px}.mxbn-wlz em{font-style:normal;text-align:right;font-weight:700}
.mxbn .mxbn-chip,.mxbn-sh .mxbn-chip{width:auto!important;max-width:100%;min-height:42px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}
.mxbn .mxbn-chip.on,.mxbn-sh .mxbn-chip.on{color:#fff}.mxbn .mxbn-mehr,.mxbn-sh .mxbn-mehr{border-style:dashed;color:#6a6585}
.mxbn-ez{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;margin:12px 0 0}
.mxbn .mxbn-in,.mxbn-sh .mxbn-in,.mxbn-sh .mxbn-sel{width:100%;box-sizing:border-box;margin:2px 0 6px;border:1.5px solid #cfc6f5;border-radius:12px;background:#fff;color:#1f1a3d;font:inherit;font-size:15px}.mxbn-ta{display:block;width:100%;max-width:none;margin:0;padding:12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4;box-shadow:none}.mxbn .mxbn-in,.mxbn-sh .mxbn-in{min-height:46px;padding:0 12px}.mxbn-sh .mxbn-ta{min-height:92px;resize:vertical}
.mxbn .mxbn-in:focus,.mxbn-sh .mxbn-in:focus,.mxbn-sh .mxbn-ta:focus{outline:0}
.mxbn .mxbn-pr,.mxbn-sh .mxbn-pr{min-height:48px;padding:0 16px;border-radius:999px;border:0;color:#fff;font-size:15.5px;font-weight:800;cursor:pointer}.mxbn .mxbn-pr:disabled,.mxbn-sh .mxbn-pr:disabled{opacity:.6}
.mxbn .mxbn-gh,.mxbn-sh .mxbn-gh{min-height:48px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center}
.mxbn-nach{margin:0 0 12px;padding:14px;border-radius:18px;background:#e8f7ec;border:1.5px solid #7fcf98}.mxbn-nach .ok{margin:0 0 8px;font-size:14.5px;font-weight:800;color:#17692f}.mxbn-nach .mxbn-frage{margin:0 0 8px}.mxbn-nach .mxbn-zt{display:inline-block;width:auto;min-height:34px;margin:0 2px;padding:2px 8px;border:1.5px solid #7fcf98;border-radius:10px;background:#fff;color:#17692f;font:inherit;font-size:15px;font-weight:800;vertical-align:middle;box-shadow:none}

.mxbn-zh{margin:4px 0 10px;font-size:12.5px;line-height:1.35;color:#6b6790}.mxbn-nach .mxbn-zh{margin:-2px 0 8px;color:#3d7a52}
.mxbn-stz{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:6px 0 10px;padding:8px 12px;border-radius:12px;background:#fff;border:1.5px solid #f0d9b5;font-weight:800;font-size:14px}.mxbn-stz .mxbn-gh{width:auto;min-height:36px;margin:0;padding:0 14px}.mxbn-vbk{grid-column:1/-1;margin:0 0 12px;border:2px solid #e8a33d;border-radius:16px;background:#fdf3e6}.mxbn-vbk{padding:8px 12px!important;margin-bottom:10px!important}.mxbn-vbt{display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin:0 0 5px!important;font-size:13.5px!important}.mxbn-vbt small{font-size:11px;font-weight:600;color:#6a6585}.mxbn-vbk .mxbn-bar{height:8px}.mxbn-vbk .mxbn-leg{margin-top:5px;gap:2px 10px;font-size:11px}.mxbn-vbk .mxbn-leg i{width:8px;height:8px}
.mxbn .mxbn-vbk .mxbn-vsel{display:block;width:100%;margin:8px 0 0;min-height:40px;font-size:15px}.mxbn-vbt{margin:0 0 8px;font-size:15px;font-weight:800;color:#7a3d12}.mxbn-abst{margin-top:18px!important}
.mxbn-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxbn-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.mxbn .mxbn-opt,.mxbn-sh .mxbn-opt{min-height:48px;padding:6px 8px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}.mxbn-dr2{align-items:start}.mxbn-dx{min-width:0}.mxbn-dx .mxbn-lb{margin:10px 0 6px}.mxbn-dx .mxbn-sel,.mxbn-dmw .mxbn-sel{width:100%;min-width:0}.mxbn-dmw .mxbn-ch{margin-top:8px}.mxbn .mxbn-g3 .mxbn-opt,.mxbn-sh .mxbn-g3 .mxbn-opt{font-size:clamp(12px,3.4vw,15px);padding-left:4px;padding-right:4px;overflow-wrap:normal;word-break:keep-all;hyphens:manual;min-width:0}.mxbn .mxbn-opt.on,.mxbn-sh .mxbn-opt.on{color:#fff}
.mxbn .mxbn-kn{display:flex;flex-direction:column;align-items:flex-start;gap:2px;min-height:64px;padding:10px 14px;border-radius:16px;font-size:15.5px;font-weight:800;text-align:left;cursor:pointer}.mxbn-kn small{font-size:12.5px;font-weight:700;color:#6a6585}
.mxbn-rad{display:block;width:100%;max-width:640px;height:auto;margin:0 auto}.mxbn-rad g{cursor:pointer}.mxbn-rad text{font-family:inherit;font-weight:700;fill:#14112b}
.mxbn-hin{margin:6px 0 10px;text-align:center;font-size:12.5px;color:#6a6585}
.mxbn-sl{display:flex;flex-wrap:wrap;justify-content:center;gap:6px 12px;margin:0 0 4px;font-size:12.5px;font-weight:700;color:#3b3660}.mxbn-sl span{display:inline-flex;align-items:center;gap:5px}.mxbn-sl i{display:block;width:11px;height:11px;border-radius:50%}
.mxbn .mxbn-ar{display:grid;grid-template-columns:40px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:58px;padding:8px 12px;border-radius:16px;border:1px solid #e3ddf7;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxbn-ar i{display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:#f3efff;font-style:normal;font-size:20px;font-weight:800;color:#4b2fd0}.mxbn-ar b{display:block;font-size:15px;font-weight:800}.mxbn-ar small{display:block;font-size:12.5px;color:#6a6585;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxbn-stf{display:inline-flex;align-items:center;min-height:26px;padding:0 10px;border-radius:99px;font-size:11.5px;font-weight:800;color:#fff;white-space:nowrap}
.mxbn-wo{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;align-items:end;height:140px}.mxbn-wo div{display:flex;flex-direction:column-reverse;height:100%;border-radius:8px;overflow:hidden;background:#f1eefb}.mxbn-wo i{display:block;width:100%}
.mxbn-wl{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;margin:5px 0 10px;text-align:center;font-size:10.5px;color:#6a6585}
.mxbn-zk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.mxbn-zk.v4{grid-template-columns:repeat(4,minmax(0,1fr))}.mxbn-zk.v5{grid-template-columns:repeat(5,minmax(0,1fr));gap:5px}.mxbn-zk.v5 div{padding:10px 2px}.mxbn-zk.v5 small{font-size:11.5px}
.mxbn-wege{display:grid;gap:8px}.mxbn .mxbn-weg{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:0 14px;border-radius:14px;border:1px solid #e3ddf7;background:#fff;color:#14112b!important;font-size:15px;font-weight:800;text-decoration:none!important}.mxbn-weg span{color:#7c4dff}
.mxbn-fuss{margin:14px 0 4px;text-align:center;font-size:13px;color:#6a6585}.mxbn-fuss a{color:#4b2fd0;font-weight:700}
html.mxbn-lock,html.mxbn-lock body{overflow:hidden!important}
.mxbn-sh{position:fixed;inset:0;z-index:2147483003;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62);font-size:16px;line-height:1.4;color:#14112b}
.mxbn-sc{position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:92%;background:#f5f3fb;border-radius:22px 22px 0 0}.mxbn-sc.mxbn-breit{max-width:760px}.mxbn .mxbn-ar.mxbn-abk{margin:14px 0 0;min-height:72px;border:2px solid #b8860b;background:#fbf4dc}.mxbn .mxbn-abk .mxbn-stf{background:#b8860b}
@media(min-width:700px){.mxbn-sh{align-items:center}.mxbn-sc{border-radius:22px;max-height:88vh;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxbn-kp2{display:grid;grid-template-columns:minmax(0,1fr) 44px;align-items:center;gap:8px;padding:14px 14px 8px 18px}.mxbn-kp2 b{display:block;font-size:19px;font-weight:800;line-height:1.25}.mxbn-kp2 small{display:block;margin-top:2px;font-size:13.5px;color:#6a6585}
.mxbn-sh .mxbn-x{width:44px;height:44px;padding:0;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:18px;font-weight:700;cursor:pointer}
.mxbn-sb{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:4px 18px 14px}.mxbn-lb{margin:16px 0 8px;font-size:13.5px;font-weight:800;color:#6a6585}.mxbn-sb .mxbn-lb:first-child{margin-top:4px}
.mxbn-sf{display:grid;grid-template-columns:1fr 1.5fr;gap:10px;padding:10px 16px calc(env(safe-area-inset-bottom,0px) + 14px);border-top:1px solid #e0d9f7}.mxbn-sf.ein{grid-template-columns:1fr}
.mxbn-sh .mxbn-rot{min-height:48px;padding:0 12px;border-radius:999px;border:2px solid #f1c3cf;background:#fff;color:#b4234a;font-size:15px;font-weight:800;cursor:pointer}
.mxbn-je{margin:8px 0 0;font-size:14px;font-weight:700;color:#b4234a}.mxbn-info{margin:0 0 6px;font-size:14.5px;color:#3b3660}
.mxbn-f5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;justify-items:center}.mxbn-sh .mxbn-fc{width:100%;max-width:56px;aspect-ratio:1/1;padding:0;border-radius:50%;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:20px;font-weight:800;cursor:pointer}
.mxbn-st4{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px}.mxbn-sh .mxbn-sw{min-height:48px;padding:4px 1px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:clamp(11px,3.2vw,13.5px);font-weight:800;cursor:pointer;overflow:hidden}.mxbn-stx{margin:6px 0 0;font-size:13px;font-weight:700;color:#3b3660;text-align:center}.mxbn-wegk{margin:0 0 8px;padding:10px 12px;border-radius:14px;background:#eaf6fb;border:2px solid #0a7ea4}.mxbn-gs{margin:0 0 8px;border-radius:12px;background:rgba(255,255,255,.55);border:1px solid rgba(0,0,0,.10)}.mxbn-gs:last-of-type{margin-bottom:0}.mxbn-gs>summary{list-style:none;cursor:pointer;padding:10px 12px;display:flex;flex-direction:column;gap:2px}.mxbn-gs>summary::-webkit-details-marker{display:none}.mxbn-gs>summary b{font-size:15px;font-weight:800;color:#1d1640}.mxbn-gs>summary small{font-size:12.5px;font-weight:600;color:#4a4566}.mxbn-gs.ok>summary b{color:#17692f}.mxbn-gs.jetzt{box-shadow:0 0 0 2px rgba(124,77,255,.35)}.mxbn-gsi{padding:0 12px 10px}.mxbn-sl{position:relative;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));margin:6px 0 0;padding:4px 0 2px;cursor:default;-webkit-tap-highlight-color:transparent}.mxbn-sl:before{content:"";position:absolute;left:10%;right:10%;top:14px;height:3px;border-radius:2px;background:#d6ccf5}.mxbn-sls{position:relative;display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0}.mxbn-sls i{display:block;width:14px;height:14px;margin-top:3px;border-radius:50%;background:#fff;border:2px solid #cdbfff;box-sizing:border-box}.mxbn-sls.ok i,.mxbn-sls.on i{border-color:transparent}.mxbn-sls.on i{width:20px;height:20px;margin-top:0}.mxbn-sls b{font-size:clamp(11px,3.1vw,13px);font-weight:700;color:#6a628f;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbn-sls.ok b{color:#3b3660}.mxbn-sls.on b{color:#241a52;font-weight:900}.mxbn-slh{display:none;margin:8px 0 0;padding:8px 12px;border-radius:12px;background:#f3eeff;border:1px solid #c9b8f5;color:#3d2b84;font-size:13px;font-weight:700;line-height:1.4;text-align:center}.mxbn-slh.on{display:block}.mxbn-stl{margin:6px 0 0}.mxbn-stn{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:2px;padding:6px;border-radius:16px;background:#1d1640;border:1px solid #3a2f6e}.mxbn-sh .mxbn-stb{display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0;min-height:58px;padding:7px 2px;border-radius:12px;border:1.5px solid transparent!important;background:transparent!important;color:#fff;-webkit-text-fill-color:#fff;cursor:pointer;text-align:center;font:inherit;box-shadow:none!important}.mxbn-stb i{display:block;flex:0 0 auto;width:14px;height:14px;border-radius:50%;background:transparent;border:2px solid #8f84bf;box-sizing:border-box}.mxbn-stb.ok i{border-color:transparent}.mxbn-stb span{display:block;min-width:0;max-width:100%}.mxbn-stb b{display:block;font-size:clamp(11px,3.1vw,13.5px);font-weight:800;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#fff;-webkit-text-fill-color:#fff}.mxbn-stb small{display:none;font-size:11.5px;font-weight:700;color:#cfc6ee;-webkit-text-fill-color:#cfc6ee}.mxbn-stb.zu{opacity:.55}.mxbn-sh .mxbn-stb.akt{background:rgba(255,255,255,.12)!important;border-color:#e0b040!important}.mxbn-sh .mxbn-stl.mp .mxbn-stb.akt{border-color:#b39bff!important}.mxbn-stb.jetzt small{color:#f3d27a;-webkit-text-fill-color:#f3d27a}.mxbn-stl.mp .mxbn-stb.jetzt small{color:#d4c5ff;-webkit-text-fill-color:#d4c5ff}.mxbn-stp{min-width:0;padding:4px 0 0}.mxbn-lvk{margin:12px 0 4px}.mxbn-lvk b{display:block;font-size:18px;font-weight:900;color:#14112b}.mxbn-lvk small{display:block;margin-top:2px;font-size:14px;font-weight:700;color:#4a4566}.mxbn-sti{margin:8px 0 4px;padding:9px 12px;border-radius:12px;background:#fff;border:1px solid #ddd3f5;font-size:14px;line-height:1.45;color:#2b2550}.mxbn-sti.ok{border-color:#9fd3ae;background:#f1faf3;color:#17692f;font-weight:800}.mxbn-sti.zu{background:#f1eff7;color:#4a4566}.mxbn-sh .mxbn-stw{display:block;width:100%;margin:10px 0 0}.mxbn-atg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 14px}.mxbn .mxbn-at{display:flex;flex-direction:column;align-items:stretch;min-width:0;margin:0;padding:0;overflow:hidden;border:2px solid var(--c);border-radius:18px;background:#fff;background:color-mix(in srgb,var(--c) 12%,#fff);color:#14112b;text-align:left;text-decoration:none;cursor:pointer;font:inherit;box-shadow:none}.mxbn .mxbn-at .mxbn-atb{display:block;height:118px;padding:12px;background:var(--c);box-sizing:border-box}.mxbn .mxbn-at>b{display:block;padding:10px 12px 0;font-size:16px;font-weight:800;line-height:1.2;color:#14112b;-webkit-text-fill-color:#14112b;overflow-wrap:anywhere}.mxbn .mxbn-at>small{display:block;padding:3px 12px 0;font-size:12.5px;font-weight:700;line-height:1.3;color:#4a4270;-webkit-text-fill-color:#4a4270}.mxbn .mxbn-ats{position:relative;display:block;margin:10px 12px 12px;padding:6px 10px;border-radius:12px;background:rgba(0,0,0,.07);overflow:hidden}.mxbn .mxbn-ats i{position:absolute;left:0;top:0;bottom:0;background:var(--c);opacity:.28}.mxbn .mxbn-ats em{position:relative;display:block;font-style:normal;font-size:12.5px;font-weight:800;line-height:1.3;color:#241a52;-webkit-text-fill-color:#241a52}@media(min-width:900px){.mxbn .mxbn-at .mxbn-atb{height:150px}}@media(max-width:480px){.mxbn .mxbn-atg{gap:8px}.mxbn .mxbn-at .mxbn-atb{height:96px}.mxbn .mxbn-at>b{font-size:14px}}.mxbn-sit{margin:6px 0 10px}.mxbn-sitk{margin:-4px 0 8px;font-size:13.5px;line-height:1.4;color:#4a4566}.mxbn-sitl{display:flex;flex-direction:column;gap:8px}.mxbn-sitc{padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #ddd3f5}.mxbn-sith{display:flex;align-items:center;gap:8px;margin:0 0 4px}.mxbn-sith b{flex:1;font-size:13.5px;font-weight:800;color:#241a52}.mxbn-sh .mxbn-sitx{width:34px;height:34px;padding:0;border-radius:50%;border:1px solid #d8cff2;background:#fff;color:#6a628f;font-size:14px;cursor:pointer}.mxbn-sitz{margin:4px 0 0;font-size:14px;line-height:1.4;color:#1d1640;white-space:pre-wrap;overflow-wrap:anywhere}.mxbn-sitz small{display:block;font-size:12px;font-weight:800;color:#6a628f}.mxbn-sh .mxbn-sitn{display:block;width:100%;margin:10px 0 0}.mxbn-sitf{margin:10px 0 0;padding:12px;border-radius:14px;background:#fff;border:1.5px solid #cdbfff}.mxbn-sitf .mxbn-lb{margin-top:8px}.mxbn-sitb{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 0}.mxbn-fh{margin-top:18px;font-size:15px;color:#241a52}@media(min-width:900px){.mxbn-stl{display:grid;grid-template-columns:200px minmax(0,1fr);gap:18px;align-items:start}.mxbn-stn{grid-template-columns:1fr;gap:4px;position:sticky;top:0;padding:8px}.mxbn-sh .mxbn-stb{flex-direction:row;align-items:center;gap:10px;min-height:52px;padding:8px 10px;text-align:left}.mxbn-stb b{font-size:15px}.mxbn-stb small{display:block}.mxbn-stp{padding:0}.mxbn-lvk{margin-top:2px}}.mxbn-wegk .mxbn-lb{margin:0 0 6px;color:#075a75}.mxbn-wegk .mxbn-ta:last-child{margin-bottom:0!important}.mxbn-sh .mxbn-sw.on{color:#fff;border-color:transparent}
.mxbn-pz{margin:0 0 6px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #e3ddf7;font-size:14.5px}.mxbn-pz small{display:block;font-size:12px;font-weight:700;color:#6a6585}.mxbn-pz em{display:block;margin-top:3px;font-style:normal;color:#17692f;font-weight:700}
.mxbn-dots{display:flex;justify-content:center;gap:6px;margin:0 0 12px}.mxbn-dots i{display:block;width:26px;height:6px;border-radius:99px;background:#dcd6f3}.mxbn-dots i.on{background:#e0b040}.mxbn-dots i.da{background:#7c4dff}
.mxbn-ue b{display:block;font-size:16.5px;font-weight:800;color:#2a1670}.mxbn-ue p{margin:4px 0 12px;font-size:14.5px;line-height:1.4;color:#3b3660}
.mxbn-un{margin:12px 0 0;padding:10px 12px;border-radius:12px;background:#f3efff}.mxbn-un p{margin:0 0 4px;font-size:13.5px;line-height:1.35;color:#3b3660}.mxbn-un b{color:#2a1670}
.mxbn-u7{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}.mxbn .mxbn-ut{min-width:0;font-size:11.5px;font-weight:700}
.mxbn-ut i{display:flex;align-items:center;justify-content:center;width:40px;height:40px;max-width:100%;border-radius:50%;border:2px solid #cdbfff;background:#fff;font-weight:800;color:#4b2fd0}.mxbn-ut.on i{border-color:#1a9a4a;background:#1a9a4a;color:#fff}.mxbn-ut.h i{box-shadow:0 0 0 3px rgba(124,77,255,.25)}.mxbn .mxbn-ut:disabled{opacity:.45;cursor:default}
.mxbn .mxbn-kl,.mxbn-sh .mxbn-kl{width:auto!important;min-height:0;margin:12px 0 0;padding:0;border:0;border-radius:0;background:transparent!important;box-shadow:none;color:#4b2fd0!important;font-size:13.5px;font-weight:700;text-decoration:underline;cursor:pointer}.mxbn-sh .mxbn-sel{display:block;width:100%;max-width:none;min-height:48px;margin:0;padding:0 12px;border:2px solid #cdbfff;border-radius:14px;background-color:#fff;color:#14112b;font:inherit;font-size:16px;font-weight:700;box-shadow:none}.mxbn-sh .mxbn-sel:focus{outline:0}.mxbn-sh .mxbn-vb{display:block;width:100%!important;min-height:44px;margin:10px 0 0;padding:6px 12px;border-radius:14px;border:2px solid #0a7ea4;background:#eaf6fb!important;color:#075a75!important;font-size:14.5px;font-weight:800;cursor:pointer;box-shadow:none}.mxbn-sh .mxbn-ta.k{min-height:84px;font-size:15.5px}.mxbn-ddl{display:block;margin:6px 0 0;padding:10px 40px 10px 12px;border-radius:12px;border:1.5px solid #b8860b;background:rgba(255,255,255,.8)!important;color:#2a1670!important;font-size:14.5px;font-weight:800;line-height:1.25;text-decoration:none!important;position:relative}.mxbn-ddl:after{content:"›";position:absolute;right:12px;top:50%;translate:0 -50%;font-size:22px;font-weight:800;color:#6a4a00}.mxbn div.mxbn-dd.mxbn-dd3{padding:14px;cursor:default}.mxbn-dd.mxbn-dd3:after{display:none}.mxbn-dd.mxbn-dd3 b{margin:0 0 4px}
.mxbn-sh .mxbn-lk{display:block;margin:12px 0 0;text-align:center;font-size:13.5px;font-weight:700;color:#4b2fd0}.mxbn-g2+.mxbn-g2{margin-top:10px}.mxbn .mxbn-hero{margin:0 0 10px}.mxbn-bg4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px;column-span:all;-webkit-column-span:all;grid-column:1 / -1}@media(min-width:900px){.mxbn-bg4{grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}}
.mxbn .mxbn-bk{display:flex;flex-direction:column;align-items:stretch;width:100%;margin:0;padding:0;overflow:hidden;border:2px solid var(--c);border-radius:18px;background:#fff;background:color-mix(in srgb,var(--c) 12%,#fff);color:#14112b;text-align:left;cursor:pointer}
.mxbn-bk em{display:block;padding:9px 12px;background:var(--c);color:#fff;font-style:normal;font-size:13.5px;font-weight:800;line-height:1.2}.mxbn-bk span{display:block;height:118px;background-color:var(--c);background-size:cover;background-position:center}.mxbn-bk b{display:block;padding:9px 12px 0;font-size:16px;font-weight:800;line-height:1.2;overflow-wrap:anywhere}.mxbn-bk small{display:block;padding:2px 12px 11px;font-size:12.5px;font-weight:700;line-height:1.25;color:#4a4270}@media(min-width:900px){.mxbn-bk span{height:150px}}
.mxbn-wann{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxbn-wann label{display:block;margin:0}.mxbn-wann span{display:block;margin:0 0 4px;font-size:12.5px;font-weight:700;color:#6a6585}.mxbn-wann input{width:100%}.mxbn .mxbn-hk{min-height:104px;justify-content:center;gap:3px;border:2px solid var(--hc);background:#fff;background:color-mix(in srgb,var(--hc) 12%,#fff);border-top-width:8px}.mxbn .mxbn-hk b{font-size:19px;line-height:1.2}.mxbn .mxbn-hk small{font-size:12.5px;font-weight:700;color:#4a4270}.mxbn .mxbn-hk small.mxbn-hs{color:var(--hc);filter:brightness(.7)}.mxbn .mxbn-hk.ha{--hc:#7c4dff}.mxbn .mxbn-hk.ha.beob{--hc:#2e9e5b}.mxbn .mxbn-hk.hr{--hc:#0e9aa7}.mxbn .mxbn-k3{margin:0 0 12px}.mxbn a.mxbn-dd,.mxbn div.mxbn-dd{position:relative;display:flex;flex-direction:column;gap:2px;margin:0 0 12px;padding:16px 56px 16px 16px;border-radius:18px;border:2px solid #b8860b;background:linear-gradient(135deg,#fff0b8,#f0c862)!important;color:#2a1670!important;text-decoration:none!important;box-shadow:0 4px 14px rgba(184,134,11,.35)}.mxbn-dd b{font-size:17px;font-weight:800;line-height:1.2;color:#2a1670}.mxbn .mxbn-dd small{font-size:12.5px;font-weight:800}.mxbn-dd:after{content:"›";position:absolute;right:14px;top:50%;translate:0 -50%;width:34px;height:34px;border-radius:50%;background:#2a1670;color:#f3d27a;font-size:26px;font-weight:800;line-height:32px;text-align:center}
.mxbn .mxbn-kn.mxbn-aw{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:2px;width:100%;margin:10px 0 0;padding:16px 56px 16px 16px;border-radius:18px;border:2px solid #f0c862!important;background:linear-gradient(135deg,#2a1670,#5b34d1)!important;color:#fff!important;text-align:left;cursor:pointer;box-shadow:0 4px 14px rgba(42,22,112,.35)}.mxbn-aw b{font-size:17px;font-weight:800;line-height:1.2;color:#fff}.mxbn .mxbn-aw small{font-size:12.5px;font-weight:700;color:#f3d27a!important}.mxbn-aw:after{content:"›";position:absolute;right:14px;top:50%;translate:0 -50%;width:34px;height:34px;border-radius:50%;background:#f0c862;color:#2a1670;font-size:26px;font-weight:800;line-height:32px;text-align:center}
.mxbn .mxbn-kk{min-height:56px;padding:8px 6px 8px 10px;font-size:12px;letter-spacing:-.2px;gap:1px;border-radius:14px;overflow:hidden}.mxbn-kk{overflow-wrap:normal;hyphens:manual}.mxbn .mxbn-kk small{font-size:11.5px}
.mxbn-ts{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 14px);z-index:2147483004;transform:translate(-50%,-8px);width:max-content;max-width:90%;padding:9px 16px;border-radius:99px;background:#17692f;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxbn-ts.on{opacity:1;transform:translate(-50%,0)}.mxbn-ts.bad{background:#b4234a;border-radius:16px}
.mxbn .mxbn-sgold{display:flex;align-items:center;justify-content:space-between;width:100%;margin:0 0 10px;padding:12px 16px;border-radius:16px;border:2px solid #b8860b;background:linear-gradient(135deg,#fff0b8,#f0c862);color:#2a1670;font-size:15px;cursor:pointer;text-align:left}.mxbn .mxbn-sgold span{font-size:24px;font-weight:800}
.mxbn-uw{column-span:all;grid-column:1 / -1;margin:4px 0 12px}.mxbn-ubar{margin:0 0 10px;padding:10px 16px;border-radius:12px;background:#e8913a;color:#fff;font-size:18px;font-weight:800}
.mxbn-sbar{display:flex;height:16px;border-radius:9px;overflow:hidden;background:#eceaf4;margin:4px 0 8px}.mxbn-sbar i{display:block;min-width:6px}.mxbn-sleg{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:13px;color:#4a4663}.mxbn-sleg span{display:inline-flex;align-items:center;gap:5px}.mxbn-sleg i{width:10px;height:10px;border-radius:50%;display:inline-block}
@keyframes mxbnglow{0%,100%{box-shadow:0 0 0 3px rgba(233,185,52,.18),0 0 10px rgba(233,185,52,.4)}50%{box-shadow:0 0 0 4px rgba(233,185,52,.35),0 0 22px rgba(233,185,52,.75)}}@media(prefers-reduced-motion:reduce){}
.mxbn-ug{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxbn-ug .mxbn-ut:last-child{grid-column:1 / -1}
.mxbn .mxbn-ut{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:3px;width:100%;min-height:92px;margin:0;padding:12px;box-sizing:border-box;border:2px solid #f0b36e;border-radius:18px;background:#fff4e6;color:#14112b!important;text-align:left;text-decoration:none!important;cursor:pointer}
.mxbn-ut i{font-style:normal;font-size:24px;line-height:1}.mxbn-ut b{display:block;font-size:15.5px;font-weight:800;color:#14112b}.mxbn-ut small{display:block;font-size:12.5px;font-weight:700;color:#8a5a2b}
.mxbn .mxbn-ueb .mxbn-ug.n3{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:8px}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut:last-child{grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut b{font-size:14px;line-height:1.2}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut small{font-size:11.5px;line-height:1.25}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxfn-ek.rd{background:color-mix(in srgb,var(--rc,#e8913a) 7%,#fff)!important;border-color:color-mix(in srgb,var(--rc,#e8913a) 40%,#fff)!important}.mxbn .mxbn-ug.n3 .mxfn-ek.rd{flex-direction:column!important;align-items:flex-start!important;justify-content:center!important;gap:3px!important;width:100%!important;min-height:92px!important;margin:0!important;padding:12px!important;border-radius:16px!important}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .tx{flex:none;width:100%}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .tx b{font-size:14px}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .tx small{font-size:11.5px;white-space:normal}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .ch{display:none}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .kz{font-size:15px}
@media(max-width:699px){.mxbn .mxbn-ueb .mxbn-ug.n3{gap:6px}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut,.mxbn .mxbn-ug.n3 .mxfn-ek.rd{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:flex-start!important;text-align:center!important;gap:4px!important;min-height:0!important;height:100%;padding:12px 4px 10px!important;min-width:0;overflow:hidden}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut i{font-size:26px;width:auto;height:auto;margin:0}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut b{width:100%;text-align:center}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut b,.mxbn .mxbn-ug.n3 .mxfn-ek.rd .tx b{font-size:12.5px!important;line-height:1.2;overflow-wrap:normal;word-break:normal;hyphens:none}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut small,.mxbn .mxbn-ug.n3 .mxfn-ek.rd .tx small{display:block!important;font-size:11.5px!important;line-height:1.25;text-align:center;white-space:normal!important;overflow:visible!important}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .tx{text-align:center}.mxbn .mxbn-ug.n3 .mxfn-ek.rd .kz{font-size:15px;margin-top:auto}}
@media(min-width:700px){.mxbn-ug{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.mxbn .mxbn-ueb .mxbn-ug.n3{gap:14px}.mxbn-ug .mxbn-ut:last-child{grid-column:auto}}
.mxbn-zk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxbn-zk div{padding:12px 6px;border-radius:14px;background:#f6f4fd;text-align:center}.mxbn-zk b{display:block;font-size:24px;font-weight:800;color:#4b2fd0;line-height:1.1}.mxbn-zk small{display:block;margin-top:3px;font-size:12px;font-weight:700;color:#6a6585}
.mxbn-rl.ko{grid-template-columns:minmax(0,1fr);gap:5px}.mxbn-rl.ko .mxbn-rw{min-width:0;max-width:100%}.mxbn .mxbn-rl.ko .mxbn-rz,.mxbn-sh .mxbn-rl.ko .mxbn-rz{max-width:100%;overflow:hidden}.mxbn-rl.ko .mxbn-rda{margin:0 0 6px;font-size:14px;font-weight:800;color:#14112b}.mxbn-rl.ko .mxbn-mh{margin:8px 0 0;font-size:13px;font-weight:800;color:#6a6585;text-transform:uppercase;letter-spacing:.03em}.mxbn-rl.ko .mxbn-mh:first-child{margin-top:0}.mxbn .mxbn-rl.ko .mxbn-rz,.mxbn-sh .mxbn-rl.ko .mxbn-rz{display:flex!important;align-items:center;gap:8px;min-height:0!important;padding:7px 12px!important;border-radius:12px!important}.mxbn-rl.ko .mxbn-rz .ik{flex:none;font-style:normal;font-size:16px;line-height:1}.mxbn-rl.ko .mxbn-rz .zt{flex:none;display:inline!important;margin:0!important;font-size:12.5px;font-weight:700;color:#6a6585;white-space:nowrap}.mxbn-rl.ko .mxbn-rz b{flex:1 1 auto;min-width:0;display:block;font-size:14px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbn-rl.ko .mxbn-rz.auf b{white-space:normal}.mxbn-fg .mxbn-sel{-webkit-appearance:none;appearance:none;padding-right:26px!important;background-image:url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2712%27 height=%277%27%3E%3Cpath d=%27M1 1l5 5 5-5%27 fill=%27none%27 stroke=%27%236a6585%27 stroke-width=%271.8%27/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 9px center}
.mxbn-rl{display:grid;gap:8px;margin:10px 0 0}.mxbn-sh .mxbn-rz,.mxbn .mxbn-rz{display:block;width:100%;box-sizing:border-box;margin:0;padding:10px 14px;border:1.5px solid #e3ddf7;border-radius:14px;background:#f6f4fd;color:#14112b!important;text-align:left;font-size:14.5px;line-height:1.35;cursor:pointer;box-shadow:none}.mxbn-fg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 10px}.mxbn-fg .mxbn-sel{min-height:44px;font-size:14px;padding:0 8px}.mxbn-rw{margin:0 0 8px}.mxbn-rd{margin:-4px 0 0;padding:12px 14px;border:1.5px solid #e3ddf7;border-top:0;border-radius:0 0 14px 14px;background:#fff}.mxbn-rw .auf{border-radius:14px 14px 0 0!important}.mxbn-rd p{margin:0 0 6px;overflow-wrap:anywhere}.mxbn-rdl{font-size:12px;font-weight:800;color:#4b2fd0;text-transform:uppercase;letter-spacing:.03em}.mxbn-rdt{font-size:15px;line-height:1.45;color:#14112b}
.mxbn-rak{display:flex;gap:8px;justify-content:flex-end;margin:8px 0 0}.mxbn .mxbn-rab,.mxbn .mxbn-rab:hover,.mxbn .mxbn-rab:focus{width:auto;flex:0 0 auto;min-height:34px;margin:0;padding:5px 12px;border:1.5px solid #e3ddf7;border-radius:999px;background:#fff;color:#4a4270;font-size:13px;font-weight:700;cursor:pointer;box-shadow:none}.mxbn-mz{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:4px 14px;align-items:baseline;margin:0 0 6px;padding:9px 12px;border:1.5px solid #f3dcc0;border-radius:12px;background:#fffaf3;font-size:13px;color:#4a4270}.mxbn-mz b{font-size:14px;font-weight:800;color:#14112b}.mxbn-mz i{font-style:normal;font-weight:800;font-size:15px;color:#b5651d}@media(max-width:640px){.mxbn-mz{grid-template-columns:1fr 1fr}.mxbn-mz b{grid-column:1/-1}}.mxbn-rz .zt{display:block;font-size:12px;font-weight:700;color:#6a6585}.mxbn-rz b{display:block;margin-top:2px;font-size:15px;font-weight:800;color:#14112b;overflow-wrap:anywhere}
.mxbn .mxbn-ekp{display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;margin:0 0 12px;border:0;background:transparent;color:#fff!important;cursor:pointer;box-shadow:none}
.mxbn .mxbn-ekp{position:relative;padding:0 46px!important;text-align:center}.mxbn-ekt{flex:1;text-align:center}.mxbn-eke{position:absolute;right:0;top:50%;margin-top:-26px;gap:8px;min-width:52px;padding:0 14px;box-sizing:border-box;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,.3)}.mxbn-eke i{font-style:normal;font-size:24px;line-height:1}.mxbn-eke span{white-space:nowrap}@media(max-width:560px){.mxbn .mxbn-ekp{padding:0 62px!important}.mxbn-eke span{display:none}.mxbn-eke{padding:0}.mxbn .mxbn-ekp{padding:0 62px!important}.mxbn-ekt{padding-left:0!important}.mxbn-ekt{padding-left:62px}}
.mxbn .mxbn-ekp .mxbn-eke{background:#fff!important;color:#4b2fd0!important;position:absolute;right:0;top:50%;margin-top:-26px;width:auto;height:52px;min-width:52px;padding:0 16px;border-radius:26px;display:flex;align-items:center;justify-content:center;gap:8px;font-size:15px;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,.35)}.mxbn .mxbn-ekp .mxbn-eke i{color:#4b2fd0!important;font-size:24px}.mxbn .mxbn-ekp .mxbn-eke span{color:#4b2fd0!important}@media(max-width:560px){.mxbn .mxbn-ekp .mxbn-eke{padding:0}}
.mxbn .mxbn-uw .mxbn-ut{display:grid!important;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;align-items:center;align-content:center;column-gap:12px;row-gap:2px}.mxbn .mxbn-uw .mxbn-ut i{grid-row:1 / 3;grid-column:1;display:flex;align-items:center;justify-content:center;width:auto;height:auto;border:0;border-radius:0;background:transparent;font-size:44px;line-height:1;box-shadow:none}.mxbn .mxbn-uw .mxbn-ut b{grid-column:2;grid-row:1;align-self:end}.mxbn .mxbn-uw .mxbn-ut small{grid-column:2;grid-row:2;align-self:start}@media(max-width:480px){.mxbn .mxbn-uw .mxbn-ut i{font-size:36px}.mxbn .mxbn-uw .mxbn-ut{column-gap:10px;padding:10px}}
@media(max-width:560px){.mxbn .mxbn-ekp,.mxbn .mxbn-ekp{padding:0!important}.mxbn-ekt{width:100%}.mxbn-ekt b{padding:0 54px;font-size:20px!important;white-space:nowrap}.mxbn-ekt small{font-size:13px!important;line-height:1.3}.mxbn .mxbn-ekp .mxbn-eke{top:-4px;right:-6px;margin-top:0;width:38px;height:38px;min-width:38px}.mxbn .mxbn-ekp .mxbn-eke i{font-size:17px}}
.mxbn .mxbn-rh{padding:0;border:3px solid var(--rc,#e8913a);border-radius:20px;overflow:hidden;background:#fff;margin:4px 0 14px}.mxbn .mxbn-rh>.mxbn-ubar{margin:0;border-radius:0;padding:11px 16px}.mxbn .mxbn-rh>.mxbn-ug,.mxbn .mxbn-rh>.mxbn-bg4{margin:0;padding:14px}.mxbn .mxbn-rh .mxbn-ut{background:#fffaf3!important;border-color:#f6d9b0!important}@media(max-width:480px){.mxbn .mxbn-rh>.mxbn-ug,.mxbn .mxbn-rh>.mxbn-bg4{padding:8px;gap:8px}.mxbn .mxbn-rh .mxbn-bk b{font-size:14px;letter-spacing:-.2px}}
.mxbn-eh.zu .mxbn-ekp{margin:0}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekp{padding:0 56px!important}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekp .mxbn-eke{top:0;margin-top:0;width:46px;height:46px;min-width:46px;padding:0}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-eke span{display:none}
.mxbn-ekt b{display:block;font-size:24px;font-weight:800;line-height:1.15;color:#fff}.mxbn-ekt small{display:block;margin-top:3px;font-size:14.5px;color:#d9ccff}.mxbn-eke{flex:none;display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.16);color:#fff;font-size:16px}.mxbn-eik[hidden]{display:none}
.mxbn-zk.rz{gap:10px}.mxbn-zk.rz div{display:flex;flex-direction:column;padding:0;background:#fff;border:2px solid #d5d7e0;border-radius:14px;overflow:hidden}.mxbn-zk.rz b{padding:12px 4px 8px;background:#e5f6ed;font-size:26px}.mxbn-zk.rz small{flex:1;display:flex;align-items:center;justify-content:center;overflow-wrap:anywhere;hyphens:auto;line-height:1.25;margin:0;padding:8px 2px;background:#f1f2f6;color:#4a4a63;font-size:11px;border-top:2px solid #d5d7e0}
@media(min-width:700px){}
.mxbn .mxbn-eh{margin:0 0 12px;padding:18px 16px;border-radius:20px;background:linear-gradient(135deg,#150b3d,#2a1670 55%,#4b2fd0);box-shadow:0 6px 18px rgba(42,22,112,.18)}
.mxbn-eh .mxbn-ehl{margin:0 0 6px;font-size:12.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#f3d27a}
.mxbn-eh .mxbn-ehp{margin:0 0 14px;font-size:15px;line-height:1.5;color:#efe9ff}
.mxbn-ehs{display:grid;gap:8px;margin:0 0 14px}.mxbn-ehs div{display:grid;grid-template-columns:28px minmax(0,1fr);gap:10px;align-items:center;padding:8px 10px;border-radius:14px;background:rgba(255,255,255,.1)}
.mxbn-ehs i{display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#f3d27a;color:#241457;font-style:normal;font-size:14px;font-weight:800}
.mxbn-ehs span{font-size:13.5px;line-height:1.35;color:#fff}.mxbn-ehs span b{display:block;font-size:14.5px;color:#fff}
.mxbn .mxbn-eha>div{flex:1 1 auto;min-width:0}.mxbn .mxbn-eha b{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxbn .mxbn-eha{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;min-height:60px;margin:0 0 10px;padding:8px 16px;border:0;border-radius:16px;background:linear-gradient(135deg,#f5a524,#e8590c);color:#fff!important;text-align:left;cursor:pointer;box-shadow:0 4px 14px rgba(232,89,12,.3)}
.mxbn-eha small{display:block;font-size:12.5px;font-weight:700;color:#fff!important;opacity:.92}.mxbn .mxbn-eh.mxr{padding:14px 14px 12px}.mxbn .mxbn-eh.mxr .mxbn-ehp{margin:0 0 9px;font-size:14.5px;line-height:1.42}.mxbn .mxbn-eh.mxr .mxbn-ehs{gap:6px;margin:0 0 4px}.mxbn .mxbn-eh.mxr .mxbn-ehs div{padding:6px 10px}.mxbn-m4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:10px 0 0}.mxbn .mxbn-m4k,.mxbn .mxbn-m4k:hover,.mxbn .mxbn-m4k:focus{display:grid;grid-template-columns:26px minmax(0,1fr);column-gap:8px;align-items:center;width:100%;min-height:50px;margin:0;padding:6px 10px;border:1px solid rgba(255,255,255,.3);border-left:5px solid var(--c,#0e8f9b);border-radius:12px;background:rgba(255,255,255,.94);color:#14112b;text-align:left;cursor:pointer;box-shadow:none}@media(max-width:640px){.mxbn .mxbn-m4k,.mxbn .mxbn-m4k:hover,.mxbn .mxbn-m4k:focus{grid-template-columns:20px minmax(0,1fr);column-gap:6px;padding:6px 7px}.mxbn .mxbn-m4k i{font-size:16px}.mxbn .mxbn-m4k b{font-size:11.3px;letter-spacing:-.3px}.mxbn .mxbn-m4k small{font-size:11px;white-space:normal;line-height:1.25}}.mxbn-m4k i{grid-row:1/span 2;font-style:normal;font-size:19px;text-align:center}.mxbn-m4k b{display:block;font-size:13.5px;font-weight:800;line-height:1.15;color:#14112b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbn-m4k small{display:block;font-size:11.5px;color:#5d5878;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxbn-eha b{display:block;font-size:19px;font-weight:800;color:#fff!important}.mxbn-eha span{font-size:26px;font-weight:800;color:#fff}
.mxbn-eh .mxbn-sgold{margin:0}.mxbn .mxbn-sg2 .mxbn-sgold{display:flex!important;align-items:center;justify-content:center;gap:8px}.mxbn .mxbn-sgi{display:inline-flex;flex:0 0 auto}.mxbn .mxbn-sgi svg{display:block}.mxbn .mxbn-bst{margin:4px 0 12px;padding:12px 14px;border-radius:14px;border:2px solid #b8932f;background:#f3ead2}.mxbn .mxbn-bst b,.mxbn .mxbn-bst p{color:#241a0a!important;-webkit-text-fill-color:#241a0a!important}.mxbn .mxbn-bst b{display:block;font-size:14.5px;margin:0 0 4px}.mxbn .mxbn-bst p{margin:0 0 10px;font-size:13.5px;line-height:1.4}.mxbn .mxbn-sg2{display:flex;gap:10px;width:100%;margin:2px 0 12px}.mxbn .mxbn-eh>.mxbn-sg2{margin:12px 0 0}.mxbn .mxbn-sg2 .mxbn-sgold{flex:1 1 0!important;min-width:0;width:auto!important;margin:0!important}.mxbn .mxbn-sg2 .mxbn-sgold b{white-space:normal!important;font-size:13.5px!important}.mxbn-wt{display:flex;gap:8px;margin:0 0 12px;flex-wrap:wrap}.mxbn .mxbn-wt .mxbn-wtb{flex:1 1 140px;padding:9px 12px;border-radius:12px;border:1px solid #6b5a30;background:#fff;color:#241a52;font-weight:700;font-size:13.5px;line-height:1.25;cursor:pointer}.mxbn .mxbn-wt .mxbn-wtb.on{background:#d9b95f;color:#1a1405;border-color:#d9b95f}
.mxbn-scard.st .mxbn-karte{background:#fff3e4;border:2px solid #f2a65a}.mxbn-scard.st .mxbn-kt{color:#8a3a06}
.mxbn-scard.st .mxbn-ak.on{border-color:#e8590c;background:#ffd9b0}

.mxbn-ueb .mxbn-wege{margin-top:12px}.mxbn-w12 p{margin:0 0 10px;font-size:15px;line-height:1.5}.mxbn-w12pf{margin:0 0 12px}.mxbn-w12pf .mxbn-pf{margin:0 0 8px;border-radius:14px;border:1px solid #d9b95f;background:#fffaf0;overflow:hidden}.mxbn-w12pf summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px;padding:11px 12px;color:#14112b}.mxbn-w12pf summary::-webkit-details-marker{display:none}.mxbn-w12pf summary::after{content:"\25BE";margin-left:auto;color:#6a5a30;flex:none}.mxbn-w12pf details[open]>summary::after{content:"\25B4"}.mxbn-w12pf .mxbn-pfn{flex:none;width:26px;height:26px;border-radius:50%;background:#241a5a;color:#f6e2a0;font-weight:800;font-size:13px;display:flex;align-items:center;justify-content:center}.mxbn-w12pf .mxbn-pft{font-weight:800;font-size:15px;line-height:1.25;min-width:0}.mxbn-w12pf .mxbn-pfg{display:none;font-size:12px;color:#6a5a30;white-space:nowrap}@media(min-width:700px){.mxbn-w12pf .mxbn-pfg{display:inline;margin-left:auto;padding-right:10px}.mxbn-w12pf summary::after{margin-left:0}}.mxbn-w12pf .mxbn-pfb{padding:2px 14px 12px;border-top:1px solid #e6d8a8}.mxbn-w12pf .mxbn-pfz{margin:10px 0 0;font-size:14.5px;line-height:1.45;color:#14112b}.mxbn-w12pf .mxbn-pfz b{display:block;font-size:13px;margin:0 0 2px;color:#4a3d12}.mxbn-w12pf .mxbn-pfz span{display:block}.mxbn-pfe{margin:0 0 14px;padding:14px 16px;border-radius:14px;border:1px solid #d9b95f;background:#fffaf0;color:#14112b}.mxbn-pfe h4{margin:0 0 6px;font-size:18px;font-weight:800;color:#6b5418}.mxbn-pfl{margin:0 0 10px;font-style:italic;font-size:14.5px;line-height:1.45;color:#3b3220}.mxbn-pfeb{margin:8px 0 0;font-size:14.5px;line-height:1.45}.mxbn-pfeb b{display:block;font-size:13px;color:#4a3d12;margin:0 0 2px}.mxbn-pfeb span{display:block}.mxbn-pfeb span b{display:inline;font-size:inherit;color:inherit}.mxbn-pfw{margin:12px 0 0;font-size:14px;line-height:1.45;color:#3b3220}.mxbn-pfa{width:100%;border-collapse:collapse;font-size:14px}.mxbn-pfa th{text-align:left;padding:6px 8px;font-size:11.5px;letter-spacing:.04em;text-transform:uppercase;color:#6b5418;border-bottom:1px solid #d9b95f}.mxbn-pfa td{padding:6px 8px;border-bottom:1px solid #eee2bd;vertical-align:top}.mxbn-pfa td:first-child{width:34px;color:#6b5418;font-weight:700}.mxbn-pfa tr.gr td{background:#f3e8c8;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#5a4520}.mxbn-pfh{margin:16px 0 8px;font-size:16px;font-weight:800;color:#6b5418}.mxbn-pfi{display:block;margin-top:2px;font-size:12.5px;font-weight:700;color:#8a6a1c}.mxbn-pfig{margin:12px 0 0;padding:10px 12px;border-radius:12px;background:#e9d29a;border:1px solid #cfae62;color:#1f1a14}.mxbn-pfig small{display:block;font-size:11px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#5a4520}.mxbn-pfig b{display:block;font-size:17px;margin:2px 0}.mxbn-pfig span{display:block;font-style:italic;font-size:14.5px;line-height:1.45}.mxbn-w12pf .mxbn-pfz.un{padding:8px 10px;border-radius:10px;background:#f3e6e2}.mxbn-w12pf .mxbn-pfz.be{padding:8px 10px;border-radius:10px;background:#e6f0e2}.mxbn-pftb{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}.mxbn-pftb button{min-height:42px;margin:0;padding:0 10px;border-radius:999px;border:1.5px solid #cfae62;background:#fffaf0;color:#3a2c08;font:inherit;font-size:14.5px;font-weight:800;text-transform:none;letter-spacing:0;box-shadow:none;cursor:pointer}.mxbn-pftb button.on{background:linear-gradient(135deg,#f6dc8c,#dcb04a);border-color:#b8902f;color:#2a1c00}@media(min-width:700px){.mxbn-gfs{display:grid;grid-template-columns:1fr 1fr;gap:0 12px;align-items:start}}.mxbn-w12 .agk-tab{overflow-x:auto;margin:0 0 12px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0}.mxbn-w12 .agk-tab table{border-collapse:collapse;width:100%;min-width:560px;font-size:.9rem}.mxbn-w12 .agk-tab th{background:#241a5a;color:#f6e2a0;text-align:left;padding:8px 10px}.mxbn-w12 .agk-tab td{padding:8px 10px;border-top:1px solid #e6d8a8;vertical-align:top;color:#14112b}@media(min-width:900px){.mxbn-sc.mxbn-sc-w{max-width:min(1000px,92vw)}}

.mxbn-bk small{padding-bottom:3px}.mxbn .mxbn-bk small.mxbn-bkn{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:8px 12px 12px;padding:6px 12px;border-radius:12px;background:var(--c);color:#fff;font-size:13px;font-weight:800}.mxbn .mxbn-bk small.mxbn-bkn b{display:inline;margin:0;padding:0;min-width:26px;text-align:center;border-radius:99px;background:#fff;color:var(--c);font-size:14px;line-height:1.6}.mxbn .mxbn-bk small.mxbn-bkn.leer{background:rgba(0,0,0,.08);color:#4a4270}.mxbn .mxbn-bk small.mxbn-bkn.leer b{background:#fff;color:#4a4270}.mxbn .mxbn-bk small.mxbn-bkn label{display:inline;padding:0;font-size:13px;color:inherit;cursor:pointer}@media(max-width:480px){.mxbn .mxbn-bk b{font-size:14px;overflow-wrap:break-word}.mxbn .mxbn-bk small.mxbn-bkn{margin:6px 10px 10px;padding:5px 10px}}
@media(min-width:700px){.mxbn-ueb .mxbn-liste{grid-template-columns:repeat(auto-fit,minmax(440px,1fr))}}

.mxbn-sb2 .mxbn-erkl{margin:0 0 12px;font-size:14.5px;line-height:1.45;color:#3b3466}
.mxbn-stk{min-height:104px;height:auto}.mxbn-stk small{line-height:1.25}.mxbn .mxbn-st{display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:8px;margin:0 0 10px}.mxbn .mxbn-stk{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:92px;padding:10px 4px;border-radius:16px;border:2px solid var(--tc);border-top-width:7px;background:#fff;background:color-mix(in srgb,var(--tc) 10%,#fff);cursor:pointer;text-align:center}.mxbn .mxbn-stk i{font-style:normal;font-size:22px}.mxbn .mxbn-stk{min-width:0;overflow:hidden}.mxbn .mxbn-stk b{max-width:100%;font-size:clamp(11.5px,3.2vw,13.5px);color:#2a1670;line-height:1.15;hyphens:manual;overflow-wrap:break-word}.mxbn .mxbn-stk small{max-width:100%;font-size:clamp(10px,2.9vw,11.5px);font-weight:700;color:#4a4270}.mxbn .mxbn-stk.on{background:var(--tc);background:color-mix(in srgb,var(--tc) 85%,#000)}.mxbn .mxbn-stk.on b,.mxbn .mxbn-stk.on small{color:#fff}.mxbn .mxbn-scard{border-radius:18px;border:2px solid var(--tc);background:#fff;overflow:hidden;margin:0 0 12px}.mxbn .mxbn-sh2{padding:10px 16px;background:var(--tc);background:color-mix(in srgb,var(--tc) 85%,#000);color:#fff;font-size:16px;font-weight:800}.mxbn .mxbn-sb2{padding:12px}.mxbn .mxbn-sb2>*{margin-left:0;margin-right:0}
@media(min-width:980px){.mxbn .mxbn-pane.sl{display:grid;column-count:auto;gap:16px;align-items:start}.mxbn .mxbn-pane.sl>*{break-inside:auto;margin:0}}
.mxbn .mxbn-stk .mxbn-pi{display:none}.mxbn .mxbn-stk:not(.on){background:linear-gradient(to right,color-mix(in srgb,var(--tc) 34%,#fff) var(--p,0%),color-mix(in srgb,var(--tc) 10%,#fff) var(--p,0%))}.mxbn-sh .mxbn-sh2{display:none}.mxbn .mxbn-ueb .mxbn-ut{background:color-mix(in srgb,var(--rc,#4f9a45) 7%,#fff)!important;border-color:color-mix(in srgb,var(--rc,#4f9a45) 40%,#fff)!important}.mxbn .mxbn-ueb .mxbn-ut small{color:#3f6a39}.mxbn .mxbn-ueb .mxbn-ug:not(.n3) .mxbn-ut:last-child{grid-column:auto}.mxbn .mxbn-ueb .mxbn-ug{grid-template-columns:repeat(2,minmax(0,1fr))}
.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk{display:flex!important;flex-direction:column;align-items:stretch;justify-content:flex-start;gap:0;min-height:0;padding:0;text-align:left;border-width:3px;overflow:visible}.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk .mxbn-pi{display:block;width:100%;height:92px;margin:0 0 9px;border-radius:15px 15px 0 0;background-size:cover;background-position:center}.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk i{display:none!important}.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk b{padding:0 12px;font-size:15.5px}.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk small{padding:2px 12px 12px;font-size:12.5px}@media(min-width:980px){.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk .mxbn-pi{height:150px}}.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk b,.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk small{text-align:left;align-self:stretch}
.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekt b{font-size:clamp(17px,5.2vw,24px)!important;white-space:normal!important;padding:0 52px!important}
@media(min-width:980px){.mxbn .mxbn-pane.sl{grid-template-columns:minmax(0,5fr) minmax(0,7fr);align-items:stretch}.mxbn .mxbn-pane.sl>.mxbn-ueb{grid-column:1/-1}.mxbn .mxbn-pane.sl>.mxbn-sr2{display:flex;flex-direction:column}.mxbn .sl .mxbn-st{flex:1}.mxbn .sl .mxbn-stk{overflow:visible;flex-direction:column;align-items:stretch;justify-content:flex-start;gap:0;min-height:0;padding:0;border-width:3px;border-top-width:3px;text-align:left}.mxbn .sl .mxbn-stk .mxbn-pi{flex:1;min-height:110px}.mxbn .sl .mxbn-stk i{display:none}.mxbn .mxbn-ueb .mxbn-ug{grid-template-columns:repeat(4,minmax(0,1fr))}}
.mxbn .mxbn-pr,.mxbn-sh .mxbn-pr{background:var(--sc,var(--tc,#0e8f9b))}.mxbn .mxbn-chip.on,.mxbn-sh .mxbn-chip.on,.mxbn .mxbn-opt.on,.mxbn-sh .mxbn-opt.on,.mxbn-sh .mxbn-fc.on,.mxbn-ak.on i{background:var(--sc,var(--tc,#0e8f9b));border-color:var(--sc,var(--tc,#0e8f9b))}.mxbn .mxbn-gh,.mxbn-sh .mxbn-gh,.mxbn-sh .mxbn-fc,.mxbn-ak i{border-color:color-mix(in srgb,var(--sc,var(--tc,#0e8f9b)) 45%,#fff);color:color-mix(in srgb,var(--sc,var(--tc,#0e8f9b)) 75%,#000)}.mxbn-ak.on i,.mxbn-sh .mxbn-fc.on{color:#fff}.mxbn-zk b,.mxbn-kt small,.mxbn-rdl,.mxbn-weg span,.mxbn-sh .mxbn-lk,.mxbn-fuss a,.mxbn-bp b{color:color-mix(in srgb,var(--sc,var(--tc,#0e8f9b)) 75%,#000)}.mxbn .mxbn-kl,.mxbn-sh .mxbn-kl{color:color-mix(in srgb,var(--sc,var(--tc,#0e8f9b)) 75%,#000)!important}.mxbn .mxbn-in:focus,.mxbn-sh .mxbn-in:focus,.mxbn-sh .mxbn-ta:focus,.mxbn-sh .mxbn-sel:focus{border-color:var(--sc,var(--tc,#0e8f9b))}.mxbn-zk.rz b{color:#1f8f5f}
@media(max-width:560px){}
.mxbn .sl .mxbn-st,.mxbn .sl .mxbn-bg4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px}.mxbn .sl .mxbn-stk{overflow:visible;flex-direction:column;align-items:stretch;justify-content:flex-start;gap:0;min-height:0;padding:0;border-width:3px;border-top-width:3px;text-align:left}.mxbn .sl .mxbn-stk .mxbn-pi{display:block;height:92px;margin:0 0 8px;border-radius:15px 15px 0 0;background-color:var(--tc);background-size:cover;background-position:center}.mxbn .sl .mxbn-stk i{display:none}.mxbn .sl .mxbn-stk b{padding:0 10px;font-size:14.5px;max-width:none}.mxbn .sl .mxbn-stk small{padding:2px 10px 10px;font-size:12px;max-width:none}.mxbn .sl .mxbn-bg4 .mxbn-bk{height:100%}
.mxbn .mxbn-ueb .mxbn-ut small{color:color-mix(in srgb,var(--rc,#4f9a45) 55%,#000)}.mxbn .mxbn-ueb .mxbn-ut.mxbn-pk .mxbn-pi{background-color:var(--rc,#93c987)}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut:last-child{grid-column:1/-1}
.mxbn .mxbn-ueb .mxbn-ug.n4{grid-template-columns:repeat(2,minmax(0,1fr))}.mxbn .mxbn-ueb .mxbn-ug.n4 .mxbn-ut:last-child{grid-column:auto}.mxbn .mxbn-ueb .mxbn-ug.n4 .mxbn-ut:nth-child(5):last-child{grid-column:1 / -1}@media(min-width:980px){.mxbn .mxbn-ueb .mxbn-ug.n4{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(min-width:980px){.mxbn .sl .mxbn-bg4{flex:1;grid-auto-rows:1fr;gap:14px;margin:0}.mxbn .sl .mxbn-bg4 .mxbn-bk span{flex:1;min-height:100px;height:auto}@media(min-width:980px){.mxbn .mxbn-pane.sl .mxbn-bg4{grid-template-columns:repeat(2,minmax(0,1fr))!important}}@media(min-width:760px){html body .mxbn .mxbn-ueb .mxbn-ug.n3:has(>:nth-child(4):last-child){grid-template-columns:repeat(4,minmax(0,1fr))!important}}@media(max-width:759px){html body .mxbn .mxbn-ueb .mxbn-ug.n3:has(>:nth-child(4):last-child){grid-template-columns:repeat(2,minmax(0,1fr))!important}}.mxbn .mxbn-ueb .mxbn-ug.n3,.mxbn .mxbn-ueb .mxbn-ug.n6{grid-template-columns:repeat(3,minmax(0,1fr))}.mxbn .mxbn-ueb .mxbn-ug.n4{grid-template-columns:repeat(4,minmax(0,1fr))}.mxbn .mxbn-ueb .mxbn-ug.n3 .mxbn-ut:last-child{grid-column:auto}}
@media(max-width:560px){.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekp{text-align:left!important;padding:0 56px 0 0!important}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekt,.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekt b,.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekt small{display:block;width:100%;text-align:left!important;padding-left:0!important;padding-right:0!important;white-space:nowrap;overflow:hidden;text-overflow:clip}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekt b{font-size:clamp(17px,5.2vw,22px)!important}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekt small{font-size:min(13px,2.8vw)!important}.mxbn .mxbn-eh:not(.mxbn-eh2) .mxbn-ekp{padding-right:50px!important}}
.mxbn .mxbn-eh>.mxbn-eha,.mxbn .mxbn-eh>.mxbn-sgold{margin:12px 0 0}.mxbn .mxbn-ear .mxbn-eha{flex:1 1 0!important;min-width:0;width:auto!important;margin:0!important;min-height:0;padding:8px 10px;gap:6px}.mxbn .mxbn-ear .mxbn-eha b{white-space:normal;overflow:visible;font-size:clamp(12.5px,3.6vw,15px);line-height:1.2}.mxbn .mxbn-ear .mxbn-eha small{font-size:11.5px}.mxbn .mxbn-ear .mxbn-eha span{font-size:20px}.mxbn .mxbn-eh>.mxbn-sgold b{text-wrap:balance}.mxbn .mxbn-sgold b{font-size:clamp(12.5px,3.6vw,15px);white-space:nowrap}
@media(max-width:480px){.mxbn .mxbn-ueb .mxbn-ut{grid-template-columns:32px minmax(0,1fr)!important;column-gap:9px!important;padding:9px!important}.mxbn .mxbn-ueb .mxbn-ut i{font-size:28px!important;width:32px!important}.mxbn .mxbn-ueb .mxbn-ut b{font-size:14px;overflow-wrap:normal;word-break:normal}.mxbn .mxbn-ueb .mxbn-ut small{font-size:12px}}
@media(max-width:560px){.mxbn .mxbn-ueb .mxbn-ug{grid-template-columns:minmax(0,1fr)!important;gap:8px}.mxbn .mxbn-ueb .mxbn-ug .mxbn-ut{grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug .mxbn-ut{min-height:0!important;padding:9px 14px!important;grid-template-columns:26px minmax(0,1fr)!important;column-gap:10px!important;row-gap:1px!important}.mxbn .mxbn-ueb .mxbn-ut i{grid-row:1!important;grid-column:1!important;font-size:22px!important;width:26px!important}.mxbn .mxbn-ueb .mxbn-ut b{grid-row:1!important;grid-column:2!important;font-size:15px!important;line-height:1.2;align-self:center!important}.mxbn .mxbn-ueb .mxbn-ut small{grid-row:2!important;grid-column:2!important;font-size:12.5px!important;line-height:1.25}}
@media(min-width:561px){.mxbn .mxbn-ueb .mxbn-ug.n8{grid-template-columns:repeat(4,minmax(0,1fr))!important}.mxbn .mxbn-ueb .mxbn-ug.n8 .mxbn-ut:last-child{grid-column:auto!important}}
@media(max-width:979px){.mxbn .mxbn-ueb .mxbn-ug.n8{grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:6px!important}.mxbn .mxbn-ueb .mxbn-ug.n8 .mxbn-ut{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;gap:3px!important;min-height:68px!important;padding:8px 2px!important;border-radius:14px!important}.mxbn .mxbn-ueb .mxbn-ug.n8 .mxbn-ut i{width:auto!important;font-size:22px!important;grid-row:auto!important;grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug.n8 .mxbn-ut b{width:100%;font-size:10.5px!important;line-height:1.15!important;hyphens:auto;overflow-wrap:anywhere;grid-row:auto!important;grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug.n8 .mxbn-ut small{display:none!important}}
.mxbn-sh .mxbn-mg{border:2px solid #cfe5c9;border-radius:16px;margin:0 0 10px;overflow:hidden;background:#fff}.mxbn-sh .mxbn-mk{display:flex!important;flex-wrap:wrap;align-items:center;gap:4px 10px;width:100%!important;box-sizing:border-box;margin:0!important;padding:11px 14px!important;border:0!important;border-radius:0!important;background:#eef7ec!important;color:#14112b!important;text-align:left;font:inherit;cursor:pointer;box-shadow:none!important}.mxbn-sh .mxbn-mk b{font-size:16px;font-weight:800;color:#14112b}.mxbn-sh .mxbn-mk small{font-size:12.5px;font-weight:700;color:#3d7a35}.mxbn-sh .mxbn-mp{margin-left:auto;font-size:13px;color:#3d7a35}.mxbn-sh .mxbn-mi{display:flex;flex-wrap:wrap;gap:5px;flex:1 1 100%}.mxbn-sh .mxbn-mi em{font-style:normal;font-size:13px;font-weight:700;padding:1px 8px;border-radius:99px;background:#fff;border:1px solid #cfe5c9;color:#14112b}.mxbn-sh .mxbn-mgb{display:grid;gap:8px;padding:10px;align-items:start}.mxbn-sh .mxbn-mgb[hidden]{display:none}.mxbn-sh .mxbn-dk{display:flex!important;align-items:center;gap:8px;width:100%!important;box-sizing:border-box;margin:0!important;padding:9px 12px!important;border:1px solid #dcebd8!important;border-radius:12px!important;background:#fafdf9!important;color:#14112b!important;text-align:left;font:inherit;cursor:pointer;box-shadow:none!important}.mxbn-sh .mxbn-dk b{font-size:14.5px;font-weight:800;color:#14112b}.mxbn-sh .mxbn-dk small{font-size:12.5px;font-weight:700;color:#3d7a35}.mxbn-sh .mxbn-art{margin:0 0 12px}
@media(min-width:700px){.mxbn-sc.mxbn-alles{max-width:900px}}
.mxbn-sh .mxbn-dom{margin:0 0 12px;padding:12px;border:2px solid #cfe5c9;border-radius:16px;background:#f3faf1}.mxbn-sh .mxbn-dml{margin:0 0 6px;font-size:12.5px;font-weight:800;color:#3d7a35;text-transform:uppercase;letter-spacing:.03em}.mxbn-sh .mxbn-dmt{margin:0 0 10px;font-size:15px;font-weight:800;line-height:1.35;color:#14112b}.mxbn-sh .mxbn-dmr{display:grid;grid-template-columns:minmax(0,170px) minmax(0,1fr) auto;gap:10px;align-items:center;margin:0 0 7px;font-size:14px;font-weight:700;color:#14112b}.mxbn-sh .mxbn-dmq{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbn-sh .mxbn-dmb{height:14px;border-radius:7px;background:#dcebd8;overflow:hidden}.mxbn-sh .mxbn-dmb i{display:block;height:100%;border-radius:7px;background:#9cc994;font-style:normal}.mxbn-sh .mxbn-dmr.top .mxbn-dmb i{background:#2f7d32}.mxbn-sh .mxbn-dmn{font-size:12.5px;white-space:nowrap;text-align:right;min-width:104px}.mxbn-sh .mxbn-dmn em{font-style:normal;font-weight:800}.mxbn-sh .mxbn-dmn .up{color:#2f7d32}.mxbn-sh .mxbn-dmn .dn{color:#b5651d}.mxbn-sh .mxbn-dmn .gl{color:#7a7690}.mxbn-sh .mxbn-dmh{margin:6px 0 0;font-size:12px;color:#6a6585}
@media(max-width:699px){.mxbn-sh .mxbn-dom{padding:10px}.mxbn-sh .mxbn-dmr{grid-template-columns:minmax(0,104px) minmax(0,1fr) auto;gap:6px;font-size:13px}.mxbn-sh .mxbn-dmn{min-width:84px;font-size:12px}.mxbn-sh .mxbn-dmt{font-size:14px}}
.mxbn-sh .mxbn-ez{display:block!important;width:100%;min-width:0;margin:0}.mxbn-sh .mxbn-ez .mxbn-rz{width:100%}.mxbn-sh .mxbn-ez .mxbn-rd{margin:6px 0 0}
@media(min-width:700px){.mxbn-sh .mxbn-mgb{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px;padding:12px}.mxbn-sh .mxbn-mgb .mxbn-ez.voll{grid-column:1/-1}}@media(max-width:699px){.mxbn-sh .mxbn-mgb{grid-template-columns:minmax(0,1fr)!important}}
@media(max-width:699px){.mxbn-sh .mxbn-art{flex-wrap:nowrap;overflow-x:auto;gap:6px;margin:0 -4px 10px;padding:2px 4px 6px;-webkit-overflow-scrolling:touch;scrollbar-width:none}.mxbn-sh .mxbn-art::-webkit-scrollbar{display:none}.mxbn-sh .mxbn-art .mxbn-chip{flex:0 0 auto;min-height:38px!important;padding:0 12px!important;font-size:13.5px!important;white-space:nowrap}.mxbn-sh .mxbn-fg{gap:6px!important}.mxbn-sh .mxbn-fg .mxbn-sel{min-height:40px!important;padding:0 8px!important;font-size:14px!important}.mxbn-sh .mxbn-mk{padding:9px 12px!important}.mxbn-sh .mxbn-mk b{font-size:15px}.mxbn-sh .mxbn-mi em{font-size:12px;padding:1px 6px}.mxbn-sh .mxbn-mgb{padding:8px 6px}.mxbn-sh .mxbn-mgb .mxbn-rz{padding:8px 12px!important;font-size:14px!important}.mxbn-sh .mxbn-mg{margin:0 0 8px}}
@media(max-width:560px){.mxbn .mxbn-ueb .mxbn-ug:is(.n4,.n6){grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important}.mxbn .mxbn-ueb .mxbn-ug:is(.n4,.n6) .mxbn-ut{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;gap:4px!important;min-height:92px!important;padding:10px 8px!important}.mxbn .mxbn-ueb .mxbn-ug:is(.n4,.n6) .mxbn-ut i{width:auto!important;font-size:26px!important;grid-row:auto!important;grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug:is(.n4,.n6) .mxbn-ut b{width:100%;font-size:14px!important;line-height:1.15!important;grid-row:auto!important;grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug:is(.n4,.n6) .mxbn-ut small{display:block!important;font-size:11.5px!important;line-height:1.2!important;grid-row:auto!important;grid-column:auto!important}}
.mxbn .mxbn-ueb .mxbn-ug.n6{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:14px}.mxbn .mxbn-ueb .mxbn-ug.n6 .mxbn-ut:last-child{grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug.n6 .mxbn-ut:last-child:nth-child(3n+2){grid-column:span 2!important}
@media(max-width:700px){.mxbn .mxbn-ueb .mxbn-ug.n6{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important}.mxbn .mxbn-ueb .mxbn-ug.n6 .mxbn-ut:last-child:nth-child(3n+2){grid-column:auto!important}.mxbn .mxbn-ueb .mxbn-ug.n6 .mxbn-ut:last-child:nth-child(odd){grid-column:1/-1!important}}
@media(min-width:980px){.mxbn .mxbn-pane.sl .mxbn-eh:not(.mxbn-eh2) .mxbn-eke{display:none!important}.mxbn .mxbn-pane.sl .mxbn-eh:not(.mxbn-eh2) .mxbn-ekp{padding:0!important;cursor:default}}
.mxbn-sh .mxbn-sel,.mxbn .mxbn-sel{border-color:color-mix(in srgb,var(--sc,var(--tc,#0e8f9b)) 45%,#fff)}
.mxbn-wz .mxbo-lead{margin:0 0 12px;font-size:15px;color:#5d5878}.mxbn-wz .mxbo-card,.mxbn-wz>details{margin:0 0 10px;padding:0;border-radius:14px;background:#fff;border:1px solid #e3e5ec;overflow:hidden}.mxbn-wz .mxbo-card>details,.mxbn-wz details{margin:0}.mxbn-wz .mxbo-card>details{border-top:1px solid #e3e5ec}.mxbn-wz .mxbo-card>details:first-child{border-top:0}.mxbn-wz summary{cursor:pointer;list-style:none;padding:13px 14px;font-weight:800;font-size:15.5px;color:#14112b;display:flex;justify-content:space-between;align-items:center;gap:10px}.mxbn-wz summary::-webkit-details-marker{display:none}.mxbn-wz summary::after{content:"\25BE";color:#6a6585;flex:none}.mxbn-wz details[open]>summary::after{content:"\25B4"}.mxbn-wz details>div{padding:0 14px 14px;font-size:14.5px;line-height:1.5}.mxbn-wz details>div p{margin:0 0 8px}.mxbn-wz .mxbo-steps{margin:0 0 8px;padding-left:20px}.mxbn-wz .mxbo-steps li{margin:0 0 5px}.mxbn-wz .mxbo-q{margin:8px 0 0;padding:9px 12px;border-radius:12px;background:#f1f2f6;font-size:14px;color:#5d5878}
.mxbn .sl .mxbn-st{grid-template-rows:1fr 1fr auto;grid-auto-rows:auto}
.mxbn .sl .mxbn-st .mxbn-stk.breit{grid-column:1/-1;flex-direction:row;align-items:stretch;min-height:78px}
.mxbn .sl .mxbn-st .mxbn-stk.breit .mxbn-pi{flex:none;width:32%;max-width:220px;height:auto;min-height:72px;margin:0;border-radius:13px 0 0 13px}
.mxbn .sl .mxbn-st .mxbn-stk.breit .tx{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:center;gap:2px;padding:8px 12px;text-align:left}
.mxbn .sl .mxbn-st .mxbn-stk.breit .tx b,.mxbn .sl .mxbn-st .mxbn-stk.breit .tx small{padding:0}
@media(max-width:979px){.mxbn .sl .mxbn-st .mxbn-stk:not(.breit) .mxbn-pi{height:76px}}
@media(min-width:980px){.mxbn .sl .mxbn-st .mxbn-stk:not(.breit) .mxbn-pi{min-height:84px}.mxbn .sl .mxbn-st .mxbn-stk.breit{min-height:96px}.mxbn .sl .mxbn-st .mxbn-stk.breit .tx b{font-size:17px}.mxbn .sl .mxbn-st .mxbn-stk.breit .tx small{font-size:13px}}
.mxbn .sl .mxbn-st .mxbn-stk.breit{position:relative}.mxbn .mxbn-stk .mxbn-neu{position:absolute;top:-9px;right:10px;padding:3px 9px;border-radius:999px;background:#d92d20;color:#fff;font-size:11px;line-height:1.2;font-weight:800;letter-spacing:.06em;box-shadow:0 2px 6px rgba(0,0,0,.25);border:2px solid #fff}
/* seit 1.1017.0: Erklärtexte auf den vier Bild-Karten der Selbsterkenntnis */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf{display:block!important;width:100%;box-sizing:border-box;margin:auto 0 0;padding:10px 6px 10px;border-top:1px solid color-mix(in srgb,var(--tc,#c9a74a) 45%,transparent);text-align:center}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf>span{display:block;margin:0 0 7px}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf>span:last-child{margin:0}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf em{display:block;font-style:normal;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;line-height:1.3;margin:0 0 2px;color:color-mix(in srgb,var(--tc,#c9a74a) 55%,#fff)!important;-webkit-text-fill-color:color-mix(in srgb,var(--tc,#c9a74a) 55%,#fff)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf em+span{display:block;font-size:12.5px;font-weight:500;line-height:1.4;color:#e9e3d6!important;-webkit-text-fill-color:#e9e3d6!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.breit .mxbn-sinf.mxbn-sinf{margin:6px 0 2px;padding:8px 0 4px;text-align:left}
/* seit 1.1017.5: am Desktop kompakter Kopf der vier Bild-Karten (Symbol links neben Titel und Zeile), damit rechts und links wieder etwa gleich hoch sind */
@media(min-width:980px){html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit){display:grid!important;grid-template-columns:48px minmax(0,1fr);grid-template-rows:auto auto 1fr;column-gap:12px!important;row-gap:2px!important;align-items:start!important;min-height:0!important;padding:14px 16px 16px!important;text-align:left!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>i{grid-column:1;grid-row:1/span 2;align-self:center;width:48px!important;height:48px!important;margin:0!important;font-size:26px!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>b{grid-column:2;grid-row:1;align-self:end;font-size:16px!important;text-align:left!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>small{grid-column:2;grid-row:2;align-self:start;text-align:left!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>.mxbn-sinf{grid-column:1/-1;grid-row:3;align-self:end;margin:10px 0 0!important;padding:9px 4px 6px!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>.mxbn-sinf>span{margin:0 0 5px!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>.mxbn-sinf>span:last-child{margin:0!important}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.sl .mxbn-st .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>.mxbn-sinf em+span{line-height:1.38!important}}
@media(max-width:979px){html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf{padding:8px 2px 8px;margin-top:6px}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf em+span{font-size:11.5px;line-height:1.35}html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-sinf em{font-size:9.5px}}
.mxbn .mxbn-eh .mxbn-eik>.mxbn-sgold{display:flex;width:100%;margin:2px 0 12px}
.mxbn-wsk{min-height:48px;padding:0 14px;border-radius:999px;border:2px solid #51688f;background:#fff;color:#33456a;font-size:15px;font-weight:800;cursor:pointer}
.mxbn-wsl{display:grid;gap:8px;margin:0 0 4px}
.mxbn-wsr{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:4px 10px;width:100%;min-height:52px;padding:8px 12px;border-radius:14px;border:1px solid #cfd8e8;background:#f3f6fb;color:#14112b;text-align:left;cursor:pointer;font:inherit}
.mxbn-wsr b{display:block;font-size:14.5px;line-height:1.25;color:#14112b;overflow-wrap:anywhere}.mxbn-wsr small{display:block;font-size:12.5px;line-height:1.3;color:#4d4a68;overflow-wrap:anywhere}
.mxbn-wsr em.vl{display:flex;flex-direction:column;align-items:flex-end;gap:1px}.mxbn-wsr em.vl small{font-size:11.5px;font-weight:700;color:#5a6a8a}
.mxbn-wsr em{font-style:normal;font-size:12.5px;font-weight:800;color:#33456a;white-space:nowrap}.mxbn-wsr em.ok{color:#1f7a4a}
.mxbn-wsm{display:grid;gap:6px;margin:0 0 4px;padding:10px 12px;border-radius:14px;background:#f3f6fb;border:1px solid #cfd8e8}
.mxbn-wsm div{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:baseline;font-size:13.5px;color:#4d4a68}.mxbn-wsm div b{font-size:14px;color:#14112b;text-align:right;overflow-wrap:anywhere}
.mxbn-wsv{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;min-height:46px;margin:14px 0 0;padding:0 12px;border-radius:12px;border:1px solid #cfd8e8;background:#fff;color:#33456a;font-size:14.5px;font-weight:800;cursor:pointer;text-align:left}
.mxbn-wsfi{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,1.2fr);gap:6px;margin:8px 0}
.mxbn-wsfi input,.mxbn-wsfi select{width:100%;min-width:0;box-sizing:border-box;min-height:44px;margin:0;padding:0 8px;border:1.5px solid #cfd8e8;border-radius:12px;background:#fff;color:#1f1a3d;font:inherit;font-size:14.5px}
.mxbn-wse{margin:2px 0 0;font-size:13px;line-height:1.35;color:#4d4a68}
.mxbn-wsn{margin:0 0 6px;font-size:12.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#51688f}
.mxbn-wst{margin:0 0 10px;font-size:20px;line-height:1.2;font-weight:800;color:#14112b}
.mxbn-wsp{margin:0 0 12px;font-size:16px;line-height:1.5;color:#14112b}
.mxbn-wsq span{display:block}.mxbn-wsq span+span{margin-top:9px}
.mxbn-wsq{margin:0 0 12px;padding:12px 14px;border-radius:14px;background:#eef2f9;border-left:5px solid #51688f;font-size:17px;line-height:1.4;font-weight:700;color:#24324f}
.mxbn-wsd{display:flex;gap:6px;margin:0 0 14px}.mxbn-wsd i{flex:1;height:6px;border-radius:3px;background:#d7deea}.mxbn-wsd i.an{background:#51688f}
.mxbn-wsog{display:grid;gap:8px}
.mxbn-wso{min-height:52px;padding:8px 14px;border-radius:14px;border:2px solid #51688f;background:#fff;color:#24324f;font-size:16px;font-weight:800;cursor:pointer;text-align:left}
.mxbn-wsdl{display:grid;gap:10px;margin:0}.mxbn-wsdl div b{display:block;font-size:12.5px;color:#51688f}.mxbn-wsdl div span{display:block;font-size:15px;line-height:1.4;color:#14112b;overflow-wrap:anywhere}
/* seit 1.959.0: Aspektarbeit ruhig und einheitlich (Sand mit feiner Goldkante, keine bunten Karten), alle 12 Aspekte in drei Spalten */
.mxbn .mxbn-kopf h2{color:#f3e3b0}
.mxbn .mxbn-karte,.mxbn .mxbn-kn,.mxbn .mxbn-dd,.mxbn .mxbn-nach,.mxbn .mxbn-sq,.mxbn .mxbn-scard .mxbn-karte{background:#efe6d0!important;border:1px solid #c9a45c!important;color:#2a2112!important;box-shadow:none!important}
.mxbn .mxbn-kn b,.mxbn .mxbn-kn small,.mxbn .mxbn-dd b,.mxbn .mxbn-dd small,.mxbn .mxbn-kt,.mxbn .mxbn-sq b{color:#2a2112!important}.mxbn .mxbn-kt small{color:#6b5a2e!important}
.mxbn .mxbn-karte .mxbn-frage{font-size:17px;font-weight:800;color:#2a2112}.mxbn .mxbn-karte .mxbn-frage small{display:block;margin-top:2px;font-size:13px;font-weight:600;color:#6b5a2e}
.mxbn .mxbn-g12{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px 8px;margin:10px 0}.mxbn .mxbn-g12 .mxbn-ak span{font-size:13.5px;font-weight:800;color:#2a2112}
.mxbn .mxbn-ing{margin:16px 0 0;padding:12px 0 0;border:0!important;border-top:1px solid #c9a45c!important;border-radius:0;background:transparent!important}
.mxbn-lzf{display:grid;grid-template-columns:minmax(0,1.6fr) repeat(3,minmax(0,1fr));gap:6px;margin:8px 0 10px}
.mxbn-lzf.n3{grid-template-columns:minmax(0,1.6fr) repeat(2,minmax(0,1fr))}.mxbn-lzf.n2{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}.mxbn-lzf.n1{grid-template-columns:1fr}
.mxbn-lzf.n5{grid-template-columns:minmax(0,1.6fr) repeat(4,minmax(0,1fr))}
@media(max-width:699px){.mxbn-lzf.n4{grid-template-columns:repeat(3,minmax(0,1fr))}.mxbn-lzf.n4 input{grid-column:1/-1}.mxbn-lzf.n5{grid-template-columns:minmax(0,1.6fr) repeat(2,minmax(0,1fr))}.mxbn-lzf.n5 select:nth-of-type(4){grid-column:2/4}}
.mxbn-lzf input,.mxbn-lzf select{width:100%;min-width:0;box-sizing:border-box;min-height:44px;margin:0;padding:0 8px;border:1.5px solid #cfd8e8;border-radius:12px;background:#fff;color:#1f1a3d;font:inherit;font-size:14px}
.mxbn-lz{display:block}.mxbn-lzl{display:grid;gap:6px;margin:0 0 4px}
.mxbn-lzr{display:flex;align-items:center;gap:10px;width:100%;min-height:52px;padding:8px 12px;border-radius:12px;border:1px solid #cfd8e8;background:#f3f6fb;color:#14112b;text-align:left;cursor:pointer;font:inherit;box-sizing:border-box}
.mxbn-lzr.on{border-color:#c9a45c;background:#fbf4e2;box-shadow:inset 3px 0 0 #c9a45c}
.mxbn-lzt{flex:1 1 auto;min-width:0}.mxbn-lzt small{display:block;font-size:12px;font-weight:700;line-height:1.3;color:#51688f;overflow-wrap:anywhere}.mxbn-lzt b{display:block;font-size:14.5px;line-height:1.3;color:#14112b;overflow-wrap:anywhere}
.mxbn-lzp{flex:none;font-size:15px;font-weight:800;color:#8a6d2a}
.mxbn-lzd{padding:14px;border-radius:14px;border:1px solid #cfd8e8;background:#fff;color:#14112b;box-sizing:border-box}.mxbn-lzd.ein{margin:-2px 0 4px;border-color:#c9a45c}
@media(min-width:900px){.mxbn-lz.zw{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:14px;align-items:start}.mxbn-lz.zw .mxbn-lzl{max-height:62vh;overflow:auto;padding-right:4px}.mxbn-lz.zw .mxbn-lzd{position:sticky;top:0;max-height:62vh;overflow:auto}}
.mxbn-lzk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:4px 0 0}
.mxbn-lzkb{display:flex;align-items:baseline;justify-content:center;gap:6px;min-height:44px;padding:6px;border-radius:12px;border:1px solid #cfd8e8;background:#f3f6fb;color:#14112b;cursor:pointer;font:inherit}
.mxbn-lzkb b{font-size:15px}.mxbn-lzkb small{font-size:12.5px;font-weight:700;color:#4d4a68}.mxbn-lzkb.on{background:#d9b95f;border-color:#d9b95f;color:#1a1405}.mxbn-lzkb.on small{color:#1a1405}
@media(max-width:560px){.mxbn-lzkb{flex-direction:column;align-items:center;gap:0}.mxbn-lzkb small{font-size:11.5px;text-align:center}}
CSS;
	return '<style>' . ( function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, mxbn_klicks() ) : $css ) . '@media(min-width:980px){.mxbn .mxbn-rw{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);grid-template-rows:auto 1fr;gap:12px;align-items:start}.mxbn .mxbn-rw>*{margin:0!important}.mxbn .mxbn-rw>.mxbn-dd{grid-column:2;grid-row:1}.mxbn .mxbn-rw>.mxbn-rl{grid-column:1;grid-row:1/span 2}.mxbn .mxbn-rw>.mxbn-rk{grid-column:2;grid-row:2}.mxbn .mxbn-rw>.mxbn-rk:nth-child(2){grid-row:1}.mxbn .mxbn-pane{column-count:2;column-gap:12px}.mxbn .mxbn-pane>*{break-inside:avoid;margin:0 0 12px}.mxbn .mxbn-pane>.mxbn-hero,.mxbn .mxbn-pane>.mxbn-k3,.mxbn .mxbn-pane>.mxbn-awz{column-span:all}.mxbn .mxbn-pane>.mxbn-awz{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.mxbn .mxbn-pane>.mxbn-rw{display:contents}.mxbn .mxbn-pane>.mxbn-rw>*{margin:0 0 12px!important;break-inside:avoid;grid-column:auto!important;grid-row:auto!important}.mxbn .mxbn-pane>.mxbn-lade,.mxbn .mxbn-pane>:only-child{column-span:all}}</style>';
}

function mxbn_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxbn");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 window.mxsaLive=true; // die Start-Aspekt-Karte meldet Änderungen mit „mx:schnell“, diese Seite lädt ihren Stand dann selbst neu
 var KT={},J=C.j||{e:[]},P=document.getElementById("mxbn-pane"),RAD=null,WEG=null,tab="asp",nach="",alleAuf=false,radAlle=false,radBl=false,RLS=null,TS=null,tt=0;
 var SF=["#b9b4cc","#e0b040","#7c4dff","#1a9a4a","#0a7ea4"],GRUEN="#1a9a4a",PAL=["#e4572e","#3a86c8","#f2b134","#6c7a89","#17a2b8","#e83e8c","#6f42c1","#fd7e14","#b565a7","#795548","#5c6bc0","#c0392b","#8d6e63","#ad1457","#1565c0","#ef6c00"];
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var DDU=C.mp&&C.ddu?C.ddu:(C.alt+"&tab=durchlauf"); // Weg in den Deep Dive: im Mentor Portal bleibt man im Mentor Portal
 var alle=function(n,q,f){[].forEach.call(n.querySelectorAll(q),f)};
 var beob=function(x){x=String(x||"").toLowerCase();return x.indexOf("beobachter")>-1||x.indexOf("wahres selbst")>-1};
 var IK=[["selbstmitleid","🥺"],["depress","🌧️"],["liebevoll","💗"],["fleißig","📚"],["faul","😴"],["tollpatschig","🙃"],["spielerisch","🎈"],["intellektuell","🧠"],["eitel","🪞"],["kritisch","🔍"],["wüt","🔥"],["ängst","😨"],["optim","☀️"],["pessim","🌧️"],["tollp","🙃"],["verlieb","💗"],["streb","📚"],["clown","🤡"],["schücht","🙈"],["lügn","🤥"],["helf","🤝"],["kontroll","🎛️"],["müd","😴"],["kind","🧸"],["chef","👔"],["partner","💞"],["beobacht","👁️"]];
 var ikon=function(x){if(INV&&intA(x))x=intA(x);var l=String(x||"").toLowerCase();for(var i=0;i<IK.length;i++){if(l.indexOf(IK[i][0])>-1)return IK[i][1]}return String(x||"?").replace(/^(Der|Die|Das)\s+/i,"").replace(/^[^A-Za-zÄÖÜäöü0-9]+/,"").charAt(0).toUpperCase()?"🎭":"🎭"};
 var KZ={"Wütende":"Wütend","Ängstliche":"Ängstlich","Kontrollierende":"Kontrolle","Schüchterne":"Schüchtern","Verliebte":"Verliebt"};
 var cap=function(x){x=String(x||"");return x.charAt(0).toUpperCase()+x.slice(1)};var nm=function(x){return cap(String(x||"").replace(/\s*\(Hauptaspekt\)$/,""))};
 var kurz=function(x){var k=String(x||"").replace(/^(Der|Die|Das)\s+/,"").replace(/\s*\(.*\)$/,"");return cap(KZ[k]||k)};
 // Integrierte Seite (seit 1.970.0): derselbe Aspekt, bewusst am Steuer. INT: Aspekt => [Name, Satz]; intA: Name der integrierten Seite => Aspekt
 var INT=C.int||{},INV={};for(var ik in INT){if(INT.hasOwnProperty(ik))INV[String(INT[ik][0]).toLowerCase()]=ik}
 var intA=function(w){return INV[String(w||"").replace(/\s*\(integriert\)$/i,"").trim().toLowerCase()]||""},ist=function(w){return !!intA(w)};
 var zg=function(x){return ist(x.w)?String(x.w):nm(x.ob||x.w)}; // gezeigter Name: die gewählte integrierte Seite, sonst der Aspekt
 var intS=false;try{intS=localStorage.getItem("mxbn_int")==="1"}catch(z){}
 var mitInt=function(l){var o=[],s={};(l||[]).forEach(function(x){if(ist(x)||s[x])return;s[x]=1;o.push(x);if(INT[x])o.push(INT[x][0])});return o}; // je Aspekt direkt danach seine integrierte Seite
 var opT=function(x){return ist(x)?"✦ "+x+" (integriert)":ikon(x)+" "+nm(x)};
 var A12E={};(C.a12||[]).forEach(function(q){A12E[q[0]]=q[1]});
 var erkT=function(x){if(!x||beob(x))return "";var a=intA(x);if(a)return "Integrierte Seite vom "+a+": "+INT[a][1];return A12E[x]?"Wenn er unbewusst steuert: "+A12E[x]:""};
 var erkZ=function(se){var p=el("p","mxbn-ish");p.hidden=true;var f=function(){var t=erkT(se.value);p.textContent=t;p.hidden=!t};se.addEventListener("change",f);setTimeout(f,0);return p}; // kurze Erklärung zur gewählten Option
 // kleine Zeile unter dem Namen (seit 1.970.1): beim Aspekt seine integrierte Seite, bei der integrierten Seite der Aspekt, aus dem sie kommt
 var unterZ=function(x){var a=intA(x);if(a)return "aus: "+String(a).split(" /")[0].replace(/[\s-]*Aspekt$/,"");return INT[x]?"integriert: "+INT[x][0]:""};
 var intSw=function(cb){if(!Object.keys(INT).length)return null;var sw=el("div","mxbn-wt mxbn-isw");sw.style.cssText="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 8px";[[0,"🎭 Aspekt"],[1,"✦ Integrierte Seite"]].forEach(function(q){var b=btn("mxbn-wtb"+(!!q[0]===intS?" on":""),q[1]);b.setAttribute("aria-pressed",!!q[0]===intS?"true":"false");b.onclick=function(){if(!!q[0]===intS)return;intS=!!q[0];try{localStorage.setItem("mxbn_int",intS?"1":"0")}catch(z){}cb()};sw.appendChild(b)});return sw};
 var beobLinie=function(pk,bis){var l=el("div","mxbn-bbl"),sum=0,ges=Math.max(bis-pk[0].ts,1);pk.forEach(function(x,i){var en=i+1<pk.length?pk[i+1].ts:bis,sp=el("i","");if(beob(x.ob||x.w)){sp.className="on";sum+=en-x.ts}sp.style.flex=Math.max(en-x.ts,1)+" 1 0";l.appendChild(sp)});var t=el("p","mxbn-bbt","👁️ Heute "+Math.round(sum/ges*100)+" % im Beobachter");l.title="Beobachter: die Ebene über den Aspekten";return{l:l,t:t}};
var farbe=function(ob){if(beob(ob))return GRUEN;var i=(C.std||[]).indexOf(ob);if(i<0){i=0;for(var k=0;k<ob.length;k++)i=(i*31+ob.charCodeAt(k))%997}return PAL[i%PAL.length]};
 var toast=function(x,bad){if(!TS){TS=el("div","mxbn-ts");document.body.appendChild(TS)}TS.textContent=x;TS.className="mxbn-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){TS.className="mxbn-ts"+(bad?" bad":"")},bad?3600:1300)};
 var post=function(p,cb){var f=new FormData(),k;f.append("action","mxbn");f.append("n",C.n);if(C.mp)f.append("mp","1");for(k in p){if(p.hasOwnProperty(k))f.append(k,p[k])}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success){var d=j.data||{};if(d.j){J=d.j;RAD=null;WEG=null}if(d.rad)RAD=d.rad;if(d.gsl)C.gsl=d.gsl;if(d.tl)C.tl=d.tl;if(d.ws)J.ws=d.ws;cb("",d)}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)
  }).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.",null)})};
 var sav=function(p,cb,still){post(p,function(er,d){if(er)toast(er,1);else if(!still)toast("✓ Gespeichert");if(cb)cb(er,d)})};
 var karte=function(t,r){var k=el("div","mxbn-karte");if(t){var h=el("div","mxbn-kt");h.appendChild(el("span","",t));if(r)h.appendChild(el("small","",r));k.appendChild(h)}return k};
 var jetztAm=function(){var e=J.e||[];return e.length?e[e.length-1]:(J.start||null)};

 // Fenster von unten
 var SC=null,blatt=function(titel,sub,onzu){var sc0=SC;SC=null;var m=el("div","mxbn-sh"),c=el("div","mxbn-sc"),k=el("div","mxbn-kp2"),kt=el("div",""),x=btn("mxbn-x","✕"),bd=el("div","mxbn-sb"),fu=el("div","mxbn-sf");if(sc0)m.style.setProperty("--sc",sc0);
  kt.appendChild(el("b","",titel));if(sub)kt.appendChild(el("small","",sub));k.appendChild(kt);k.appendChild(x);c.appendChild(k);c.appendChild(bd);c.appendChild(fu);m.appendChild(c);
  var zu=function(){if(m.parentNode)m.parentNode.removeChild(m);var rs=document.querySelectorAll(".mxbn-sh");if(rs.length)rs[rs.length-1].style.visibility="";if(!document.querySelector(".mxbn-sh"))document.documentElement.classList.remove("mxbn-lock");if(onzu){var f=onzu;onzu=null;f()}};
  x.setAttribute("aria-label","Schließen");x.onclick=zu;m.addEventListener("click",function(e){if(e.target===m)zu()});[].forEach.call(document.querySelectorAll(".mxbn-sh"),function(o){o.style.visibility="hidden"});document.body.appendChild(m);document.documentElement.classList.add("mxbn-lock");
  return {m:m,bd:bd,fu:fu,zu:zu,kt:kt}};
 var wahl=function(liste,sel,multi,cb,max){var w=el("div","mxbn-ch"),m=null;max=max||8;
  liste.forEach(function(x,n){var b=btn("mxbn-chip"+(sel.indexOf(x)>-1?" on":""),x);if(n>=max&&sel.indexOf(x)<0)b.hidden=true;b.setAttribute("data-v",x);
   b.onclick=function(){var i=sel.indexOf(x);if(multi){if(i>-1)sel.splice(i,1);else sel.push(x)}else{sel.length=0;if(i<0)sel.push(x)}alle(w,"[data-v]",function(y){y.classList.toggle("on",sel.indexOf(y.getAttribute("data-v"))>-1)});if(cb)cb()};w.appendChild(b)});
  if(w.querySelector("[hidden]")){m=btn("mxbn-chip mxbn-mehr","Mehr …");m.onclick=function(){alle(w,"[data-v]",function(y){y.hidden=false});m.hidden=true};w.appendChild(m)}
  return w};
 var dmw=function(liste,sel,ph){var w=el("div","mxbn-dmw"),se=el("select","mxbn-sel"),ch=el("div","mxbn-ch");
  var bau=function(){se.innerHTML="";var o0=el("option","",ph||"Auswählen …");o0.value="";se.appendChild(o0);liste.forEach(function(x){if(sel.indexOf(x)<0){var o=el("option","",x);o.value=x;se.appendChild(o)}});se.value="";ch.innerHTML="";sel.forEach(function(v){var b=btn("mxbn-chip on",v+" ✕");b.onclick=function(){sel.splice(sel.indexOf(v),1);bau()};ch.appendChild(b)});ch.hidden=!sel.length};
  se.onchange=function(){if(se.value)sel.push(se.value);bau()};bau();w.appendChild(se);w.appendChild(ch);return w};
 var luecke=function(e,cb){var g=el("div","mxbn-g3");Object.keys(C.lu||{}).forEach(function(k){var b=btn("mxbn-opt"+(e.bl===k?" on":""),C.lu[k]);b.onclick=function(){var neu=e.bl===k?"":k;sav({o:"u",id:e.id,bl:neu},function(er){if(!er&&cb)cb()})};g.appendChild(b)});return g};

 // Einzelheiten zu einem Aspektwechsel
 var detail=function(e){var B=blatt(nm(e.w),e.z+" Uhr · Aspektwechsel"),bd=B.bd,art=e.art||"",ort=e.o?e.o.split(" · "):[],st=0,er=el("p","mxbn-je","");er.hidden=true;
  var zw=el("div","mxbn-g2"),zdi=el("input","mxbn-in"),zti=el("input","mxbn-in");zdi.type="date";zdi.value=e.di||"";zdi.max=(J.e||[]).reduce(function(m,y){return y.di&&y.di>m?y.di:m},e.di||"");zdi.setAttribute("aria-label","Datum des Wechsels");zti.type="time";zti.value=e.z||"";zti.setAttribute("aria-label","Uhrzeit des Wechsels");
  if(e.di){bd.appendChild(el("p","mxbn-lb","Wann war es?"));zw.appendChild(zdi);zw.appendChild(zti);bd.appendChild(zw);bd.appendChild(el("p","mxbn-zh","Trägst du nach? Stell Datum und Uhrzeit ein, der Eintrag sortiert sich von selbst ein."))}
  var bl=e.bl||"",r2=el("div","mxbn-g2 mxbn-dr2"),fx=function(t,n){var x=el("div","mxbn-dx");x.appendChild(el("p","mxbn-lb",t));x.appendChild(n);r2.appendChild(x)};
  var sb=el("select","mxbn-sel"),so=el("option","","Bitte wählen …");so.value="";sb.appendChild(so);Object.keys(C.lu||{}).forEach(function(k){var o=el("option","",C.lu[k]);o.value=k;if(bl===k)o.selected=true;sb.appendChild(o)});sb.onchange=function(){bl=sb.value};fx("Wie war der Wechsel?",sb);
  var tw=el("div",""),ta=el("textarea","mxbn-ta");ta.maxLength=600;ta.placeholder="Was hat dich getriggert?";
  var sa=el("select","mxbn-sel"),sao=el("option","","Bitte wählen …");sao.value="";sa.appendChild(sao);[["rolle","Rolle oder Situation"],["ausgeloest","Trigger, plötzlich ausgelöst"]].forEach(function(a){var o=el("option","",a[1]);o.value=a[0];if(art===a[0])o.selected=true;sa.appendChild(o)});sa.onchange=function(){art=sa.value;tw.hidden=art!=="ausgeloest"||e.tr};fx("Was war es?",sa);bd.appendChild(r2);
  tw.appendChild(el("p","mxbn-lb","Trigger"));tw.appendChild(ta);tw.appendChild(el("p","mxbn-lb","Wie stark? (1 leicht, 5 sehr stark)"));var f5=el("div","mxbn-f5");
  [1,2,3,4,5].forEach(function(n){var b=btn("mxbn-fc",String(n));b.onclick=function(){st=st===n?0:n;alle(f5,"button",function(y){y.classList.toggle("on",y===b&&st===n)})};f5.appendChild(b)});tw.appendChild(f5);tw.hidden=art!=="ausgeloest"||e.tr;bd.appendChild(tw);
  if(e.tr){bd.appendChild(el("p","mxbn-info","⚡ Der Trigger dazu ist gespeichert. Du findest ihn in der Karte „Trigger“ unter „Meine Einträge“."));var nb=btn("mxbn-gh","🧵 Dem Trigger nachgehen");nb.style.cssText="width:100%;margin:0 0 4px";nb.onclick=function(){B.zu();faden({w:e.w,tw:e.trw||""})};bd.appendChild(nb)}
  var r3=el("div","mxbn-g2 mxbn-dr2");(C.sit||[]).forEach(function(g){var x=el("div","mxbn-dx");x.appendChild(el("p","mxbn-lb",g[0]+"?"));x.appendChild(dmw(g[1],ort,g[0]+" wählen …"));r3.appendChild(x)});bd.appendChild(r3);
  bd.appendChild(el("p","mxbn-lb","Notiz (freiwillig)"));var no=el("textarea","mxbn-ta");no.maxLength=1000;no.value=e.t||"";no.placeholder="Was hast du beobachtet?";bd.appendChild(no);bd.appendChild(er);
  var del=btn("mxbn-rot","Löschen"),ok=btn("mxbn-pr","Speichern");B.fu.appendChild(del);B.fu.appendChild(ok);
  ok.onclick=function(){var p={o:"u",id:e.id,bl:bl,art:art,t:no.value.trim(),ort:ort.join(" · ")};if(e.di&&(zdi.value!==e.di||zti.value!==e.z)){if(!zdi.value||!zti.value){er.textContent="Bitte gib Datum und Uhrzeit an.";er.hidden=false;return}p.zd=zdi.value;p.zt=zti.value}if(art==="ausgeloest"&&!e.tr){if(!ta.value.trim()){er.textContent="Bitte schreib kurz auf, was dich getriggert hat.";er.hidden=false;ta.focus();return}p.tw=ta.value.trim();p.st=st}
   ok.disabled=true;sav(p,function(f){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})};
  del.onclick=function(){if(del.getAttribute("data-s")!=="1"){del.setAttribute("data-s","1");del.textContent="Wirklich löschen?";return}del.disabled=true;sav({o:"d",id:e.id},function(f){del.disabled=false;if(f){er.textContent=f;er.hidden=false;return}if(nach===e.id)nach="";B.zu();zeichne()},1)}};

 // Aspekt-Kreise zum Auswählen (in einem Fenster)
 var kreise=function(cb,akt){var w=el("div",""),g=el("div","mxbn-g4"),al=el("div","mxbn-alle");al.hidden=true;
  var kr=function(x,kl){var b=btn("mxbn-ak"+(kl||"")+(akt===x?" on":"")+(ist(x)?" int":""),"");b.setAttribute("data-w",x);b.appendChild(el("i","",ikon(x)));b.appendChild(el("span","",kurz(x)));var u=unterZ(x);if(u)b.appendChild(el("small","",u));if(ist(x))b.title=x+": "+INT[intA(x)][1];b.onclick=function(){cb(x,b)};return b};
  var bau=function(){g.innerHTML="";(C.top||[]).slice(0,6).forEach(function(x){g.appendChild(kr(intS&&INT[x]?INT[x][0]:x))});g.appendChild(kr("Beobachter (Hauptaspekt)"," beob"));var ab=btn("mxbn-ak mxbn-akm","");ab.appendChild(el("i","","⋯"));ab.appendChild(el("span","","Alle"));ab.onclick=function(){al.hidden=!al.hidden};g.appendChild(ab)};
  var sw=intSw(function(){var n=kreise(cb,akt);w.parentNode&&w.parentNode.replaceChild(n,w)});if(sw)w.appendChild(sw);bau();w.appendChild(g); // Umschalter Aspekt | Integrierte Seite (seit 1.970.0)
  var sl=el("select","mxbn-sel"),s0=document.createElement("option");s0.value="";s0.textContent="Weitere Aspekte …";sl.appendChild(s0);mitInt(C.rest||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=opT(x);sl.appendChild(o)});sl.onchange=function(){if(sl.value){cb(sl.value,sl);sl.value=""}};al.appendChild(sl);w.appendChild(al);return w};
 var zahlen5=function(v,cb){var g=el("div","mxbn-f5");[1,2,3,4,5].forEach(function(n){var b=btn("mxbn-fc"+(v===n?" on":""),String(n));b.onclick=function(){v=v===n?0:n;alle(g,"button",function(y,i){y.classList.toggle("on",i+1===v)});cb(v)};g.appendChild(b)});return g};

 // Der rote Faden: Glaubenssatz festhalten, Wahrheit prüfen, Gespräch mit dem Aspekt (jeder Schritt speichert für sich und lässt sich überspringen)
 var faden=function(ctx,nur){var B=ctx.ziel?bz(ctx.ziel,"#b8860b"):blatt(nur&&nur[0]==="gespr"?"🤝 Gespräch mit meinem Aspekt":"🧵 Dem nachgehen",ctx.w?nm(ctx.w):""),bd=B.bd,gid="",ix=0,getan=0,schritte=(nur||["gs","wahr"].concat(ctx.w&&!beob(ctx.w)?["gespr"]:[])).filter(function(s){return s!=="wahr"});
  var schluss=function(){B.zu();RAD=null;if(ctx.profil)profil(ctx.w);else zeichne()};
  var ende=function(){bd.innerHTML="";B.fu.innerHTML="";B.fu.className="mxbn-sf ein";bd.appendChild(el("p","mxbn-frage",getan?"✓ Festgehalten":"Nichts eingetragen"));if(ctx.trag&&C.tragok){var tb=el("div","mxbn-pz");tb.appendChild(el("small","",ctx.pol==="pos"?"Dein positiver Satz":"Dein neuer, hilfreicher Satz"));tb.appendChild(document.createTextNode("„"+ctx.trag+"“"));bd.appendChild(tb);bd.appendChild(el("p","mxbn-info",(ctx.st&&ctx.st<=3?"Du glaubst ihn erst "+ctx.st+" von 5. ":"")+"Mach ihn stärker: als tragenden Satz erscheint er in Mein Tag und im Check-in, und du sprichst ihn 10× am Tag."));var tl=el("label","mxbn-info"),ts=document.createElement("select");tl.style.cssText="display:flex;align-items:center;justify-content:space-between;gap:10px;font-weight:700";tl.appendChild(document.createTextNode("Wie lange soll er bleiben?"));ts.style.cssText="min-height:44px;min-width:120px;font-size:16px;border-radius:10px";ts.setAttribute("aria-label","Dauer");Object.keys(C.tragw||{}).forEach(function(k){var o=document.createElement("option");o.value=k;o.textContent=C.tragw[k];if(String(C.tragtg)===String(k))o.selected=true;ts.appendChild(o)});tl.appendChild(ts);bd.appendChild(tl);var tg=btn("mxbn-pr","🌟 Als tragenden Satz übernehmen");tg.style.width="100%";tg.onclick=function(){tg.disabled=true;sav({o:"gstrag",sz:ctx.trag,tg:ts.value},function(f){if(f){tg.disabled=false;return}C.tragtg=ts.value;tg.textContent="✓ Übernommen";ts.disabled=true;ctx.trag=""})};bd.appendChild(tg)}if(getan&&ctx.w)bd.appendChild(el("p","mxbn-info","Du findest es im Profil von „"+nm(ctx.w)+"“ unter „Profil aller Aspekte“."));var zb=btn("mxbn-pr","Schließen");zb.onclick=schluss;B.fu.appendChild(zb)};
  var zeig=function(){if(schritte[ix]==="wahr"&&!gid)ix++;if(ix>=schritte.length){ende();return}bd.innerHTML="";B.fu.innerHTML="";B.fu.className="mxbn-sf";var k=schritte[ix],er=el("p","mxbn-je","");er.hidden=true;
   if(schritte.length>1){var dots=el("div","mxbn-dots");schritte.forEach(function(s,i){dots.appendChild(el("i",i===ix?"on":(i<ix?"da":""),""))});bd.appendChild(dots)}
   var weiter=function(){ix++;zeig()},ub=btn("mxbn-gh","Überspringen"),ok=btn("mxbn-pr",ix===schritte.length-1?"Speichern":"Speichern und weiter");ub.onclick=weiter;
   var fehl=function(t){er.textContent=t;er.hidden=false};
   if(k==="gs"){if(ctx.tw){var z=el("p","mxbn-pz");z.appendChild(el("small","","Der Trigger"));z.appendChild(document.createTextNode(ctx.tw));bd.appendChild(z)}
    var pol="",pg=el("div","mxbn-g2");bd.appendChild(el("p","mxbn-lb","Welche Art von Glaubenssatz?"));[["neg","Negativ (belastet mich)"],["pos","Positiv (stärkt mich)"]].forEach(function(a){var o=btn("mxbn-opt",a[1]);o.setAttribute("data-pol",a[0]);o.onclick=function(){pol=a[0];alle(pg,"button",function(y){y.classList.toggle("on",y===o)});nw.hidden=pol!=="neg"};pg.appendChild(o)});bd.appendChild(pg);
    var th=[],ts=el("select","mxbn-sel"),t0=document.createElement("option");t0.value="";t0.textContent="Thema wählen, z. B. Geld (freiwillig)";ts.appendChild(t0);(C.themen||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;ts.appendChild(o)});ts.onchange=function(){th[0]=ts.value};bd.appendChild(el("p","mxbn-lb","Zu welchem Thema?"));bd.appendChild(ts);var te=el("input","mxbn-in");te.type="text";te.maxLength=200;te.placeholder="Oder eigenes Thema eintragen";bd.appendChild(te);
    var fr=el("p","mxbn-frage mxbn-abst",ctx.tw?"Was hast du in dem Moment geglaubt?":(ctx.w?"Welchen Satz glaubt er?":"Welchen Satz glaubst du?"));fr.appendChild(el("small","","Über dich, über andere oder über die Welt."));bd.appendChild(fr);var ta=el("textarea","mxbn-ta");ta.maxLength=300;ta.placeholder="Zum Beispiel: Ich bin nicht gut genug";bd.appendChild(ta);
    var st0=0;bd.appendChild(el("p","mxbn-lb","Wie fest glaubst du ihn? (1 kaum, 5 fest)"));bd.appendChild(zahlen5(0,function(v){st0=v}));var nw=el("div",""),ni0=el("input","mxbn-in");nw.hidden=true;ni0.type="text";ni0.maxLength=300;ni0.placeholder="Was wäre wahr und tut dir gut?";nw.appendChild(el("p","mxbn-lb","Dein neuer, hilfreicher Glaubenssatz"));nw.appendChild(ni0);var kb=btn("mxbn-gh","💡 KI-Vorschlag"),km=el("p","mxbn-info","");kb.onclick=function(){var tx0=ta.value.trim();if(!tx0){km.textContent="Schreib zuerst deinen Glaubenssatz auf.";return}km.textContent="Die KI überlegt …";kb.disabled=true;var f=new FormData();f.append("action","mxbo_gki");f.append("n",C.gn);f.append("t",tx0);f.append("th",te.value.trim()||th[0]||"");f.append("w",ctx.w||(sw?sw.value:""));if(ni0.value)f.append("nochmal","1");fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){kb.disabled=false;if(j&&j.success&&j.data){ni0.value=j.data.v;km.textContent=j.data.rest>0?"Noch "+j.data.rest+(j.data.rest===1?" Vorschlag":" Vorschläge")+" für diesen Satz.":"Das war der letzte Vorschlag für diesen Satz."}else km.textContent=(j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt."}).catch(function(){kb.disabled=false;km.textContent="Keine Verbindung."})};nw.appendChild(kb);nw.appendChild(km);bd.appendChild(nw);
    var sw=null;if(!ctx.w){bd.appendChild(el("p","mxbn-lb","Welcher Aspekt glaubt ihn? (freiwillig)"));sw=el("select","mxbn-sel");var o0=document.createElement("option");o0.value="";o0.textContent="Bitte wählen …";sw.appendChild(o0);mitInt((C.top||[]).slice(0,6).concat(C.rest||[])).forEach(function(x){if(beob(x))return;var o=document.createElement("option");o.value=x;o.textContent=opT(x);sw.appendChild(o)});bd.appendChild(sw);bd.appendChild(erkZ(sw))}
    bd.appendChild(el("p","mxbn-lb","Woher kenne ich ihn? (freiwillig)"));var qs=el("select","mxbn-sel"),q0=document.createElement("option");q0.value="";q0.textContent="Auswählen …";qs.appendChild(q0);(C.quellen||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;qs.appendChild(o)});bd.appendChild(qs);var qe=el("input","mxbn-in");qe.type="text";qe.maxLength=200;qe.placeholder="Oder selbst eintragen";bd.appendChild(qe);
    bd.appendChild(er);
    ok.onclick=function(){var t=ta.value.trim();if(!pol){fehl("Bitte wähle zuerst: positiv oder negativ.");return}if(!t){fehl("Bitte schreib den Satz auf.");ta.focus();return}ok.disabled=true;sav({o:"gsadd",t:t,th:te.value.trim()||th[0]||"",q:qe.value.trim()||qs.value,w:ctx.w||(sw?sw.value:""),tx:ctx.tw||"",pol:pol,s:st0,neu:pol==="neg"?ni0.value.trim():""},function(f,d){ok.disabled=false;if(f){fehl(f);return}gid=d&&d.gid?d.gid:"";getan++;ctx.satz=t;ctx.pol=pol;ctx.st=st0;ctx.trag=pol==="pos"?t:ni0.value.trim();weiter()},1)}}
   else if(k==="wahr"){if(ctx.satz){var z2=el("p","mxbn-pz");z2.appendChild(el("small","","Der Satz"));z2.appendChild(document.createTextNode("„"+ctx.satz+"“"));bd.appendChild(z2)}
    bd.appendChild(el("p","mxbn-frage","Ist das wirklich wahr?"));var wp="",st=0,g=el("div","mxbn-g3");[["ja","Ja, immer"],["teils","Manchmal"],["nein","Nein"]].forEach(function(a){var o=btn("mxbn-opt",a[1]);o.setAttribute("data-wp",a[0]);o.onclick=function(){wp=wp===a[0]?"":a[0];alle(g,"button",function(y){y.classList.toggle("on",y===o&&wp===a[0])})};g.appendChild(o)});bd.appendChild(g);
    bd.appendChild(el("p","mxbn-lb","Wie fest glaubst du ihn? (1 kaum, 5 fest)"));bd.appendChild(zahlen5(0,function(v){st=v}));bd.appendChild(el("p","mxbn-lb","Dein neuer, hilfreicher Satz (freiwillig)"));var ni=el("input","mxbn-in");ni.type="text";ni.maxLength=300;ni.placeholder="Was wäre wahr und tut dir gut?";bd.appendChild(ni);bd.appendChild(er);
    ok.onclick=function(){if(!wp&&!st&&!ni.value.trim()){weiter();return}ok.disabled=true;sav({o:"gsup",id:gid,wp:wp,s:st,neu:ni.value.trim()},function(f){ok.disabled=false;if(f){fehl(f);return}weiter()},1)}}
   else{var fr2=el("p","mxbn-frage","Frag „"+kurz(ctx.w)+"“ und schreib auf, was er antwortet.");fr2.appendChild(el("small","","Bleib freundlich und neugierig. Er hat eine Absicht, auch wenn die Wirkung stört."));bd.appendChild(fr2);var fe={},bl=[""],bs=el("select","mxbn-sel"),b0=document.createElement("option");b0.value="";b0.textContent="Was blockiert er? (freiwillig)";bs.appendChild(b0);(C.blk||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;bs.appendChild(o)});bd.appendChild(el("p","mxbn-lb","Was blockiert er bei mir?"));bd.appendChild(bs);var be=el("input","mxbn-in");be.type="text";be.maxLength=200;be.placeholder="Oder selbst eintragen";bd.appendChild(be);
    var wa=[];bd.appendChild(el("p","mxbn-lb","Wann taucht er auf?"));bd.appendChild(dmw(C.sitp||[],wa,"Wann taucht er auf? (freiwillig)"));
    [["a1","Was willst du für mich erreichen?"],["a2","Wovor hast du Angst?"],["a3","Was brauchst du von mir?"],["ang","Meine Vereinbarung mit ihm"]].forEach(function(a){bd.appendChild(el("p","mxbn-lb",a[1]));var t=el("textarea","mxbn-ta");t.maxLength=600;t.rows=2;t.style.minHeight="70px";t.placeholder=a[0]==="ang"?"Zum Beispiel: Danke, dass du mich schützen willst. Ich übernehme jetzt die Führung.":"Seine Antwort …";fe[a[0]]=t;bd.appendChild(t)});
    var gf=[];bd.appendChild(el("p","mxbn-lb","Wie fühlst du dich danach?"));bd.appendChild(wahl(C.gef||[],gf,false,null,5));bd.appendChild(er);
    ok.onclick=function(){var q={o:"vadd",w:ctx.w,gef:gf[0]||"",was:be.value.trim()||bs.value,wann:wa.join(" · ")},leer=!(q.was||q.wann);Object.keys(fe).forEach(function(x){q[x]=fe[x].value.trim();if(q[x])leer=false});if(leer){fehl("Bitte schreib mindestens eine Antwort auf.");return}ok.disabled=true;sav(q,function(f){ok.disabled=false;if(f){fehl(f);return}getan++;weiter()},1)}}
   B.fu.appendChild(ub);B.fu.appendChild(ok);bd.scrollTop=0};zeig()};

 // Trigger kurz festhalten, danach auf Wunsch dem Trigger nachgehen
 var triggerNeu=function(){var B=blatt("⚡ Trigger festhalten","Es hat dich erwischt? Schreib auf, was war, solange es frisch ist."),bd=B.bd,st=0,asp=[""],aus=[],er=el("p","mxbn-je","");er.hidden=true;
  bd.appendChild(el("p","mxbn-lb","Was hat mich getriggert?"));var ta=el("textarea","mxbn-ta");ta.maxLength=600;ta.rows=3;ta.placeholder="Was ist passiert?";bd.appendChild(ta);
  var jetzt=new Date(),p2=function(n){return(n<10?"0":"")+n},zr=el("div","mxbn-g2"),di=el("input","mxbn-in"),ti=el("input","mxbn-in");di.type="date";di.max=jetzt.getFullYear()+"-"+p2(jetzt.getMonth()+1)+"-"+p2(jetzt.getDate());di.value=di.max;ti.type="time";ti.value=p2(jetzt.getHours())+":"+p2(jetzt.getMinutes());zr.appendChild(di);zr.appendChild(ti);bd.appendChild(el("p","mxbn-lb","Wann war es?"));bd.appendChild(zr);
  bd.appendChild(el("p","mxbn-lb","Auslöser"));bd.appendChild(dmw(C.tria||[],aus,"Auslöser wählen …"));var ae=el("input","mxbn-in");ae.type="text";ae.maxLength=200;ae.placeholder="Oder selbst eintragen";bd.appendChild(ae);
  bd.appendChild(el("p","mxbn-lb","Wie stark war es? (1 leicht, 5 sehr stark)"));bd.appendChild(zahlen5(0,function(v){st=v}));
  bd.appendChild(el("p","mxbn-lb","Welcher Aspekt kam? (freiwillig)"));var kw=kreise(function(x,b){asp[0]=asp[0]===x?"":x;alle(kw,".mxbn-ak,.mxbn-chip",function(y){y.classList.toggle("on",y===b&&asp[0]===x)})},"");bd.appendChild(kw);
  bd.appendChild(el("p","mxbn-lb","Wie habe ich reagiert?"));var re=el("textarea","mxbn-ta");re.maxLength=600;re.rows=2;re.placeholder="Was habe ich gedacht, gesagt oder getan?";bd.appendChild(re);
  bd.appendChild(el("p","mxbn-lb","Was lag darunter? (freiwillig)"));var da=el("textarea","mxbn-ta");da.maxLength=600;da.rows=2;da.placeholder="Angst, Verletzung, ein Bedürfnis …";bd.appendChild(da);
  bd.appendChild(el("p","mxbn-lb","Wie hätte ich gern reagiert? (freiwillig)"));bd.appendChild(el("small","mxbn-info","Wie würde ich reagieren, wenn ich mein wahres Selbst wäre?"));var wu=el("textarea","mxbn-ta");wu.maxLength=600;wu.rows=3;wu.placeholder="Ruhig, klar, liebevoll … was würde ich sagen oder tun?";bd.appendChild(wu);
  bd.appendChild(er);var ok=btn("mxbn-pr","Speichern");B.fu.className="mxbn-sf ein";B.fu.appendChild(ok);
  ok.onclick=function(){var t=ta.value.trim();if(!t){er.textContent="Bitte schreib kurz auf, was dich getriggert hat.";er.hidden=false;ta.focus();return}ok.disabled=true;var al=aus.slice();if(ae.value.trim())al.push(ae.value.trim());
   sav({o:"trig",tw:t,st:st,w:asp[0],d:di.value,z:ti.value,a:al.join(" · "),re:re.value.trim(),da:da.value.trim(),wu:wu.value.trim()},function(f){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}zeichne();
    bd.innerHTML="";B.fu.innerHTML="";B.fu.className="mxbn-sf";bd.appendChild(el("p","mxbn-frage","✓ Trigger festgehalten"));bd.appendChild(el("p","mxbn-info","Magst du ihm jetzt nachgehen? Was hast du in dem Moment geglaubt, und ist das wirklich wahr?"));
     var wb=btn("mxbn-wsk","🛡️ Da war Widerstand");wb.style.width="100%";wb.style.marginTop="12px";wb.onclick=function(){B.zu();wsNeu({g:"situation",tx:t.slice(0,300),as:(C.std||[]).indexOf(asp[0])>-1?asp[0]:"",an:da.value.trim().slice(0,300)})};bd.appendChild(wb);bd.appendChild(el("p","mxbn-wse","Hat sich etwas in dir gewehrt? Halte es fest, der Trigger ist schon eingetragen."));
    var z1=btn("mxbn-gh","Fertig"),z2=btn("mxbn-pr","Dem nachgehen");z1.onclick=B.zu;z2.onclick=function(){B.zu();faden({w:asp[0],tw:t})};B.fu.appendChild(z1);B.fu.appendChild(z2)},1)}};

 // Wen schicke ich rein? Bewusst wählen, wer ans Steuer geht
 var schicken=function(){var B=blatt("🎯 Wen schicke ich rein?","Du wählst, wer ans Steuer geht."),bd=B.bd,sit=[],er=el("p","mxbn-je","");er.hidden=true;B.fu.className="mxbn-sf ein";
  bd.appendChild(el("p","mxbn-lb","Welche Situation steht an?"));bd.appendChild(wahl(C.sits||[],sit,false,null,8));var inp=el("input","mxbn-in");inp.type="text";inp.maxLength=80;inp.placeholder="Oder eigene Situation";inp.style.marginTop="8px";bd.appendChild(inp);
  bd.appendChild(el("p","mxbn-lb","Wen schickst du rein? Ein Tipp speichert."));bd.appendChild(kreise(function(x){var s=inp.value.trim()||sit[0]||"";if(!s){er.textContent="Bitte tippe zuerst an, welche Situation ansteht.";er.hidden=false;bd.scrollTop=0;return}sav({o:"schick",sit:s,w:x},function(f){if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})},""));bd.insertBefore(er,bd.firstChild)};
 var schickBlatt=function(x){var B=blatt("🎯 "+x.sit,kurz(x.w)+" · "+x.z+" Uhr"),g=el("div","mxbn-g3");B.bd.appendChild(el("p","mxbn-frage","Wie war es?"));
  Object.keys(C.erg||{}).forEach(function(k){var o=btn("mxbn-opt"+(x.erg===k?" on":""),C.erg[k]);o.setAttribute("data-e",k);o.onclick=function(){sav({o:"schickerg",id:x.id,erg:x.erg===k?"":k},function(f){if(!f){B.zu();zeichne()}})};g.appendChild(o)});B.bd.appendChild(g);
  var del=btn("mxbn-rot","Löschen");B.fu.className="mxbn-sf ein";del.onclick=function(){if(del.getAttribute("data-s")!=="1"){del.setAttribute("data-s","1");del.textContent="Wirklich löschen?";return}sav({o:"schickerg",id:x.id,weg:1},function(f){if(!f){B.zu();zeichne()}},1)};B.fu.appendChild(del)};

 // Reality Switch und Traumzeichen im Alltag
 var sprung=function(k,fest,alt){var rs=k==="s",fa=null;(C.arten||[]).forEach(function(a){if(rs&&fest&&a.k===fest)fa=a});var B=blattC(rs?"#0e8f9b":"#b8368c",rs?"🔀 "+(fa?fa.n:"Reality Switch"):"✨ Traumzeichen im Alltag",rs?"Etwas ist plötzlich anders oder passt nicht ins Bild.":"Hier geht es darum, im Alltag luzid zu werden."),sel=[],er=el("p","mxbn-je","");er.hidden=true;
  var art=fa?fa.k:"s";
  if(rs){var ar=C.arten||[],as=el("select","mxbn-sel"),ae=el("p","mxbn-info","");if(fa){as.hidden=true}else B.bd.appendChild(el("p","mxbn-lb","Welche Art war es?"));
   ar.forEach(function(a){var o=document.createElement("option");o.value=a.k;o.textContent=a.n;as.appendChild(o)});as.onchange=function(){art=as.value;ar.forEach(function(a){if(a.k===art)ae.textContent=a.e})};if(fa){as.value=fa.k;ae.textContent=fa.e}else if(ar[0])ae.textContent=ar[0].e;B.bd.appendChild(as);B.bd.appendChild(ae);
   B.bd.appendChild(el("p","mxbn-lb","Was war anders?"));var ws=el("select","mxbn-sel"),w0=document.createElement("option");w0.value="";w0.textContent="Bitte wählen …";ws.appendChild(w0);var fu=function(){ws.innerHTML="";ws.appendChild(w0);((C.sprj||{})[art]||C.spr||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;ws.appendChild(o)});ws.value="";sel.length=0};fu();ws.onchange=function(){sel.length=0;if(ws.value)sel.push(ws.value)};as.addEventListener("change",fu);B.bd.appendChild(ws)}
  else B.bd.appendChild(el("p","mxbn-info",C.tzerk||"Was war ungewöhnlich? Schreib es auf und lass es erst einmal unerklärt stehen."));
  B.bd.appendChild(el("p","mxbn-lb",rs?"Was ist passiert? (freiwillig)":"Was hast du bemerkt?"));var ta=el("textarea","mxbn-ta");ta.maxLength=1000;B.bd.appendChild(ta);
  var p2=function(n){return (n<10?"0":"")+n},jz=new Date(),hd=jz.getFullYear()+"-"+p2(jz.getMonth()+1)+"-"+p2(jz.getDate()),wz=el("div","mxbn-wann"),wd=el("input","mxbn-in"),wu=el("input","mxbn-in"),l1=el("label",""),l2=el("label","");wd.type="date";wd.value=hd;wd.max=hd;wu.type="time";l1.appendChild(el("span","","Datum"));l1.appendChild(wd);l2.appendChild(el("span","","Uhrzeit (freiwillig)"));l2.appendChild(wu);wz.appendChild(l1);wz.appendChild(l2);B.bd.appendChild(el("p","mxbn-lb","Wann war es?"));B.bd.appendChild(wz);
  var os=el("select","mxbn-sel"),o0=document.createElement("option");o0.value="";o0.textContent="Bitte wählen …";os.appendChild(o0);(C.orte||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;os.appendChild(o)});B.bd.appendChild(el("p","mxbn-lb","Wo war es? (freiwillig)"));B.bd.appendChild(os);B.bd.appendChild(er);
  if(alt){ta.value=alt.t||"";if(alt.di)wd.value=alt.di;wu.value=alt.z||"";os.value=alt.wo||"";if(rs&&alt.w){var da=false;alle(ws,"option",function(o){if(o.value===alt.w)da=true});if(!da){var ox=document.createElement("option");ox.value=alt.w;ox.textContent=alt.w;ws.appendChild(ox)}ws.value=alt.w;sel.length=0;sel.push(alt.w)}}
  var ok=btn("mxbn-pr","Speichern");B.fu.className="mxbn-sf ein";B.fu.appendChild(ok);
  ok.onclick=function(){ok.disabled=true;sav({o:alt?"rsu":k,id:alt?alt.id:"",w:sel[0]||"",ak:art,t:ta.value.trim(),d:wd.value||hd,z:wu.value||"",wo:os.value||""},function(f){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}zeichne();if(rs||alt||!C.tzok){B.zu();return}
    B.bd.innerHTML="";B.fu.innerHTML="";B.fu.className="mxbn-sf";B.bd.appendChild(el("p","mxbn-frage","✓ Notiert. In deine Traumzeichen-Liste übernehmen?"));B.bd.appendChild(el("p","mxbn-info","Dann taucht es im Nachtlabor als Zeichen des Tages auf und du kannst es bei Träumen antippen."));
    var zi=el("input","mxbn-in");zi.type="text";zi.maxLength=60;zi.placeholder="Ein Wort, zum Beispiel: Grashalme";B.bd.appendChild(zi);var n1=btn("mxbn-gh","Nein"),n2=btn("mxbn-pr","Übernehmen");n1.onclick=B.zu;
    n2.onclick=function(){var n=zi.value.trim();if(!n){zi.focus();return}n2.disabled=true;sav({o:"tzl",name:n},function(g){n2.disabled=false;if(!g)B.zu()})};B.fu.appendChild(n1);B.fu.appendChild(n2)})}};

 // Das große Bild: worum es geht, in sieben kurzen Punkten, darunter der Weg jedes Aspekts in fünf Stufen
 var bild=function(){var B=blatt("🧭 Das große Bild","Worum es bei der Aspektarbeit geht"),bd=B.bd;B.fu.className="mxbn-sf ein";
  (C.bild||[]).forEach(function(a,i){var z=el("div","mxbn-bp"),t=el("p","");z.appendChild(el("i","",String(i+1)));t.appendChild(el("b","",a[0]));t.appendChild(document.createTextNode(a[1]));z.appendChild(t);bd.appendChild(z);
   if(i===8&&C.stm){var sk=el("div","mxbn-bst"),sb=btn("mxbn-pr","Stimmen im Kopf ansehen ›");sk.appendChild(el("b","","🗣️ Die Stimmen in deinem Kopf: Wahrheit oder Lüge"));sk.appendChild(el("p","","Woher kommen deine Gedanken wirklich? Erkenne in fünf Schritten, was Programm ist, was Eingabe, und warum nichts davon wahr ist."));sb.onclick=function(){B.zu();stimBlatt()};sk.appendChild(sb);bd.appendChild(sk)}});
  bd.appendChild(el("p","mxbn-lb","Dein Weg mit jedem Aspekt"));(C.stufen||[]).forEach(function(s,i){var z=el("div","mxbn-bs"),n=el("span","",s);n.style.background=SF[i]||SF[0];z.appendChild(n);z.appendChild(document.createTextNode((C.stx||[])[i]||""));bd.appendChild(z)});
  var zuB=btn("mxbn-pr","Verstanden");zuB.onclick=B.zu;B.fu.appendChild(zuB);if(C.bildneu){C.bildneu=0;post({o:"bild"},function(){})}};
 // Die zwei Seiten eines Aspekts und die Angst dahinter: immer direkt eintragbar (Kachel im Reiter Jetzt), landet im Profil des Aspekts
 var seiten=function(vor){var B=blatt("⚖️ Die zwei Seiten","und die Angst dahinter"),bd=B.bd,sel=vor||"",pf=C.pf||{},VO=C.vor||{},WF=C.wegf||{},FK=Object.keys(WF),fe={},er=el("p","mxbn-je","");er.hidden=true;B.fu.className="mxbn-sf";
  bd.appendChild(el("p","mxbn-info","Dein Ego nutzt jeden Aspekt, weil er ihm etwas bringt. Dabei tarnt er eine Angst. Sein Gegenpol ist seine Stärke."));
  var li=(C.std||[]).slice();Object.keys(pf).forEach(function(x){if(li.indexOf(x)<0)li.push(x)});if(sel&&li.indexOf(sel)<0)li.unshift(sel);
  var sl=el("select","mxbn-sel"),o0=el("option","","Aspekt wählen …");o0.value="";sl.appendChild(o0);sl.setAttribute("aria-label","Aspekt wählen");
  li.forEach(function(x){var o=el("option","",ikon(x)+" "+nm(x));o.value=x;if(x===sel)o.selected=true;sl.appendChild(o)});bd.appendChild(sl);
  var mz=el("div","mxbn-mz"),m1=el("div",""),m2=el("div","pol"),vb=btn("mxbn-vb","💡 Vorschläge übernehmen");
  var zeig=function(){m1.innerHTML="";m2.innerHTML="";m1.appendChild(el("small","","Die eine Seite"));m1.appendChild(document.createTextNode(sel?ikon(sel)+" "+kurz(sel):"?"));m2.appendChild(el("small","","Der Gegenpol"));m2.appendChild(document.createTextNode((fe.pol&&fe.pol.value.trim())||"?"))};
  var fuell=function(){var x=pf[sel]||{},v=VO[sel]||null;FK.forEach(function(k){fe[k].value=x[k]||"";fe[k].placeholder=v&&v[k]?"Vorschlag: "+v[k]:WF[k]});vb.hidden=!v;zeig()};
  mz.appendChild(m1);mz.appendChild(el("span","","⇄"));mz.appendChild(m2);bd.appendChild(mz);bd.appendChild(vb);
  FK.forEach(function(k){bd.appendChild(el("p","mxbn-lb",(C.felder||{})[k]||k));var t=el("textarea","mxbn-ta k");t.rows=k==="pol"?1:3;if(k==="pol")t.style.minHeight="48px";t.maxLength=400;if(k==="pol")t.oninput=zeig;fe[k]=t;bd.appendChild(t)});bd.appendChild(er);
  sl.onchange=function(){sel=sl.value;er.hidden=true;fuell()};
  vb.onclick=function(){var v=VO[sel];if(!v)return;FK.forEach(function(k){if(!fe[k].value.trim()&&v[k])fe[k].value=v[k]});zeig()};
  var bl=btn("mxbn-kl","Das große Bild ›");bl.onclick=function(){B.zu();bild()};bd.appendChild(bl);
  var ab=btn("mxbn-gh","Abbrechen"),ok=btn("mxbn-pr","Speichern");ab.onclick=B.zu;B.fu.appendChild(ab);B.fu.appendChild(ok);
  ok.onclick=function(){if(!sel){er.textContent="Bitte wähle zuerst den Aspekt aus.";er.hidden=false;return}var q={o:"psave",name:sel},x={},voll=false;FK.forEach(function(k){x[k]=fe[k].value.trim();q[k]=x[k];if(x[k])voll=true});ok.disabled=true;
   sav(q,function(f,d){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}if(voll)pf[sel]=x;else delete pf[sel];C.pf=pf;if(d&&d.rad)RAD=d.rad;B.zu();zeichne()})};
  fuell()};

 // Eigene Namen ohne Hauptaspekt: jedem einen der 16 zuordnen
 var zuordnen=function(fr){var B=blatt("🧩 Eigene Namen zuordnen","Zu welchem Hauptaspekt gehört der Name?"),bd=B.bd;B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=function(){B.zu();WEG=null;zeichne()};B.fu.appendChild(f);
  var std=(C.top||[]).concat(C.rest||[]);fr.forEach(function(x){var z=el("div","mxbn-pz");z.appendChild(el("b","",x.name));var s2=el("select","mxbn-sel"),o0=el("option","","Hauptaspekt wählen …");o0.value="";s2.appendChild(o0);std.forEach(function(a){var q=el("option","",a);q.value=a;s2.appendChild(q)});
   s2.onchange=function(){if(!s2.value)return;s2.disabled=true;sav({o:"oaset",name:x.name,oa:s2.value},function(er){s2.disabled=false;if(er)return;z.remove();post({o:"rad"},function(e2,d2){if(!e2&&d2&&d2.rad)RAD=d2.rad;WEG=null;if(!bd.querySelector(".mxbn-pz")){B.zu();zeichne()}})})};z.appendChild(s2);bd.appendChild(z)})};
 // Profil eines Aspekts
 var profil=function(name){var B=blatt(ikon(name)+" "+name,"Profil"),bd=B.bd;B.fu.className="mxbn-sf ein";bd.appendChild(el("p","mxbn-lade","Lädt …"));
  var zuB=btn("mxbn-gh","Schließen");zuB.onclick=function(){B.zu();if(tab==="asp")zeichne()};B.fu.appendChild(zuB);
  post({o:"profil",name:name},function(er,d){bd.innerHTML="";if(er||!d||!d.p){bd.appendChild(el("p","mxbn-je",er||"Das Profil lässt sich gerade nicht laden."));return}var p=d.p,r=null;((RAD||{}).l||[]).forEach(function(x){if(x.name===name)r=x});var stufe=r?r.stufe:0;
   // Seit 1.1028.0: fünf Stufen klar getrennt. Oben (Desktop links) die Stufenleiste zum Anschauen, daneben immer nur die Seite einer Stufe.
   // BaseCamp: eine Stufe ist geschafft, wenn ihr Formular ausgefüllt ist (der Reihe nach). Mentor Portal: Alma bestätigt die Stufe im Stufen-Check.
   var sc0=B.m.querySelector(".mxbn-sc");if(sc0)sc0.classList.add("mxbn-sc-w");
   if(C.mp&&r&&r.sg!==undefined)stufe=r.sg;
   var ST=C.stufen||[],SX=C.stx||[],MX=ST.length-1,hatCheck=!!(C.mp&&C.sc&&window.mxsc&&!beob(name)),cap=function(x){x=String(x||"");return x.charAt(0).toUpperCase()+x.slice(1)};
   var fok=function(v){v=String(v||"").trim();return v.length>=8&&(v.match(/\p{L}{2,}/gu)||[]).length>=2};
   if(r&&r.extra){bd.appendChild(el("p","mxbn-lb","Gehört zu welchem Hauptaspekt?"));var oz=el("select","mxbn-sel"),oo=el("option","","Eigener Aspekt, noch keinem zugeordnet");oo.value="";oz.appendChild(oo);var std=[].concat((C.top||[]),(C.rest||[])).filter(function(a){return(RAD.l||[]).every(function(q){return q.name!==a||!q.extra})});std.forEach(function(a){var q=document.createElement("option");q.value=a;q.textContent=a;oz.appendChild(q)});
    oz.onchange=function(){if(!oz.value)return;oz.disabled=true;sav({o:"oaset",name:name,oa:oz.value},function(f){oz.disabled=false;if(f)return;post({o:"rad"},function(e2,d2){if(!e2&&d2&&d2.rad)RAD=d2.rad;WEG=null;B.zu();zeichne()})})};bd.appendChild(oz)}
   var SA0=C.sita||{},SM0=C.sitmin||6,erkN=(p.sit||[]).filter(function(e){var a=SA0[e.a];return e.a==="e"&&a&&fok(e.s)&&Object.keys(a.f).every(function(k){return String(e[k]||"").trim().length>=2})}).length,erkSp=stufe===1&&erkN<SM0,arb=erkSp?1:stufe+1; // seit 1.1030.1: „Versöhnt“ erst mit 6 Situationen bei „erkannt“
   var lay=el("div","mxbn-stl"+(C.mp?" mp":"")),nav=el("div","mxbn-stn"),pgs=el("div","mxbn-stps"),pages=[],navb=[];nav.setAttribute("role","tablist");nav.setAttribute("aria-label","Stufen");
   var zeige=function(i){pages.forEach(function(pg,n){pg.hidden=n!==i});navb.forEach(function(b,n){b.classList.toggle("akt",n===i);b.setAttribute("aria-selected",n===i?"true":"false")});if(lay.offsetTop<bd.scrollTop)bd.scrollTop=Math.max(0,lay.offsetTop-6)};
   ST.forEach(function(s,i){var zst=i<=stufe?"ok":(i===arb?"jetzt":"zu"),b=btn("mxbn-stb "+zst,""),d=el("i",""),tx=el("span","");b.setAttribute("role","tab");if(i<=stufe)d.style.background=SF[i];b.appendChild(d);
    tx.appendChild(el("b","",(i<=stufe&&i>0?"✓ ":"")+cap(s)));tx.appendChild(el("small","",i===0?"Startpunkt":(erkSp&&i===1?"Situationen fehlen":(i<=stufe?(C.mp?"erreicht":"geschafft"):(i===arb?"jetzt dran":"kommt danach")))));b.appendChild(tx);b.onclick=function(){zeige(i)};nav.appendChild(b);navb.push(b)});
   var kopf=function(i){var k=el("div","mxbn-lvk");k.appendChild(el("b","",(i>0?i+" · ":"")+cap(ST[i])));k.appendChild(el("small","",SX[i]||""));return k};
   var fe={},wf=C.wegf||{},FF=C.ffr||{},vo=(C.vor||{})[name]||null,drin={},fld=function(k,zu,ph){var t=el("textarea","mxbn-ta");t.rows=2;t.style.minHeight="64px";t.style.marginBottom="8px";t.maxLength=400;t.placeholder=ph||C.felder[k];t.value=(p.f||{})[k]||"";fe[k]=t;zu.appendChild(t);return t};
   var wann=[];if(p.zeit)wann.push("meist "+p.zeit.toLowerCase());if(p.orte&&p.orte.length)wann.push(p.orte.join(", "));
   var speichern=function(knopf){var q={o:"psave",name:name};Object.keys(fe).forEach(function(k){q[k]=fe[k].value.trim()});knopf.disabled=true;sav(q,function(f,d2){knopf.disabled=false;if(f)return;var pf=C.pf||{},x={},voll=false;Object.keys(wf).forEach(function(k){x[k]=q[k]||"";if(x[k])voll=true});if(voll)pf[name]=x;else delete pf[name];C.pf=pf;
     var r2=null;((d2&&d2.rad||{}).l||[]).forEach(function(y){if(y.name===name)r2=y});if(d2&&d2.rad){RAD=d2.rad;WEG=null}
     if(!C.mp&&r2&&r2.se>stufe){toast("✓ Stufe „"+cap(ST[r2.se])+"“ geschafft");B.zu();if(tab==="asp")zeichne();profil(name)}})};
   // Seite 0: Fremd, der Startpunkt mit dem Überblick
   var p0=el("div","mxbn-stp");p0.appendChild(kopf(0));p0.appendChild(el("p","mxbn-sti","Hier beginnt jeder Aspekt: Solange du ihn noch nicht kennst, steuert er dich unbemerkt. Hier siehst du, was du schon über ihn weißt."));
   var zk=el("div","mxbn-zk v4");[[p.n,"Mal am Steuer"],[p.trn,"Trigger"],[p.gsn,"Glaubens­sätze"],[p.gen,"Gespräche"]].forEach(function(a){var z=el("div","");z.appendChild(el("b","",String(a[0])));z.appendChild(el("small","",a[1]));zk.appendChild(z)});
   p0.appendChild(el("p","mxbn-lb","In Zahlen"));p0.appendChild(zk);
   if(wann.length){p0.appendChild(el("p","mxbn-lb","Wann er auftaucht"));p0.appendChild(el("p","mxbn-pz",wann.join(" · ")))}
   if(p.unter&&p.unter.length){p0.appendChild(el("p","mxbn-lb","Deine Namen für ihn"));p0.appendChild(el("p","mxbn-pz",p.unter.join(", ")))}
   if(p.trig&&p.trig.length){p0.appendChild(el("p","mxbn-lb","Letzte Trigger"));p.trig.forEach(function(t){var z=el("p","mxbn-pz");z.appendChild(el("small","",t.d+(t.st?" · Stärke "+t.st:"")));z.appendChild(document.createTextNode(t.was||"ohne Text"));p0.appendChild(z)})}
   (C.grp||[]).forEach(function(g){g.f.forEach(function(k){drin[k]=1})});var rest=Object.keys(C.felder||{}).filter(function(k){return!drin[k]});
   if(rest.length){var rb=btn("mxbn-pr","Speichern");rest.forEach(function(k){p0.appendChild(el("p","mxbn-lb",C.felder[k]));fld(k,p0,FF[k])});rb.style.width="100%";rb.onclick=function(){speichern(rb)};p0.appendChild(rb)}
   var w0=btn(stufe===0?"mxbn-pr mxbn-stw":"mxbn-gh mxbn-stw","Weiter zu „"+cap(ST[1])+"“");w0.onclick=function(){zeige(1)};p0.appendChild(w0);pages.push(p0);pgs.appendChild(p0);
   // Seiten 1 bis 4: je Stufe ihr eigenes Formular
   // Seit 1.1029.0: Situationen als eigene Einträge, getrennt voneinander (Erkannt, Geführt, Frei), je Art mindestens C.sitmin
   var SIT=(p.sit||[]).slice(),SA=C.sita||{},SMIN=C.sitmin||6,ZL=[],artFuer=function(i){var r0="";Object.keys(SA).forEach(function(a){if(SA[a].n===i)r0=a});return r0};
   var sitOk=function(e){var a=SA[e.a];if(!a||!fok(e.s))return false;return Object.keys(a.f).every(function(k){return String(e[k]||"").trim().length>=2})};
   var sitZahl=function(a){var n=0,d=[];SIT.forEach(function(e){if(e.a===a&&sitOk(e)){n++;var t=Date.parse((e.d||"")+"T12:00:00");if(t)d.push(t)}});return {n:n,tage:d.length?Math.round((Math.max.apply(null,d)-Math.min.apply(null,d))/864e5):0}};
   var heute=function(){var d=new Date(),z=function(x){return(x<10?"0":"")+x};return d.getFullYear()+"-"+z(d.getMonth()+1)+"-"+z(d.getDate())};
   var fmtD=function(x){var m=String(x||"").match(/^(\d{4})-(\d{2})-(\d{2})$/);return m?(+m[3])+"."+(+m[2])+"."+m[1]:""};
   var nachSit=function(d2){if(!d2)return;if(d2.sit)SIT=d2.sit;var r2=null;((d2.rad||{}).l||[]).forEach(function(y){if(y.name===name)r2=y});if(d2.rad){RAD=d2.rad;WEG=null}
     if(!C.mp&&r2&&r2.se>stufe){toast("✓ Stufe „"+cap(ST[r2.se])+"“ geschafft");B.zu();if(tab==="asp")zeichne();profil(name);return}if(erkSp&&sitZahl("e").n>=SMIN){toast("✓ „Versöhnt“ ist jetzt offen");profil(name);return}ZL.forEach(function(f){f()})};
   var sitBlock=function(a,host,offen){var x=SA[a];if(!x)return;var w=el("div","mxbn-sit"),li=el("div","mxbn-sitl"),ti=el("p","mxbn-lb","");w.appendChild(ti);w.appendChild(el("p","mxbn-sitk",x.k));w.appendChild(li);
     var neu=function(){var mine=SIT.filter(function(e){return e.a===a}),z=sitZahl(a);ti.textContent=x.t+" ("+z.n+" von mindestens "+SMIN+")";li.innerHTML="";if(!mine.length)li.appendChild(el("p","mxbn-pz","Noch keine Situation festgehalten."));
      mine.forEach(function(e,k){var c=el("div","mxbn-sitc"),h=el("div","mxbn-sith");h.appendChild(el("b","",(mine.length-k)+". Situation"+(e.d?" · "+fmtD(e.d):"")+(e.q==="alma"?" · mit Alma":"")));
       if(offen){var dx=btn("mxbn-sitx","✕");dx.setAttribute("aria-label","Situation löschen");dx.onclick=function(){if(!window.confirm("Diese Situation löschen?"))return;sav({o:"sitdel",name:name,id:e.id},function(f,d2){if(!f)nachSit(d2)},1)};h.appendChild(dx)}c.appendChild(h);
       Object.keys(x.f).forEach(function(q){if(!e[q])return;var zz=el("p","mxbn-sitz");zz.appendChild(el("small","",x.f[q]));zz.appendChild(document.createTextNode(e[q]));c.appendChild(zz)});li.appendChild(c)})};
     ZL.push(neu);neu();
     if(offen){var nb=btn("mxbn-gh mxbn-sitn","+ Neue Situation festhalten"),fm=el("div","mxbn-sitf"),fx={},dl=el("p","mxbn-lb","Wann war das?"),di=document.createElement("input");fm.hidden=true;di.type="date";di.className="mxbn-sel";di.value=heute();di.max=heute();fm.appendChild(dl);fm.appendChild(di);
      Object.keys(x.f).forEach(function(q){fm.appendChild(el("p","mxbn-lb",x.f[q]));var t=el("textarea","mxbn-ta");t.rows=2;t.maxLength=600;t.style.minHeight="60px";fx[q]=t;fm.appendChild(t)});
      var fs2=el("div","mxbn-sitb"),ok=btn("mxbn-pr","Situation speichern"),ab=btn("mxbn-gh","Abbrechen");fs2.appendChild(ab);fs2.appendChild(ok);fm.appendChild(fs2);
      nb.onclick=function(){fm.hidden=false;nb.hidden=true;fx.s.focus()};ab.onclick=function(){fm.hidden=true;nb.hidden=false};
      ok.onclick=function(){var q={o:"sitadd",name:name,a:a,d:di.value};Object.keys(fx).forEach(function(k){q[k]=fx[k].value.trim()});ok.disabled=true;sav(q,function(f,d2){ok.disabled=false;if(f)return;Object.keys(fx).forEach(function(k){fx[k].value=""});di.value=heute();fm.hidden=true;nb.hidden=false;nachSit(d2)})};
      w.appendChild(nb);w.appendChild(fm)}
     host.appendChild(w)};
   var offenTeile=function(i,tas){var o=[],fv=tas.filter(function(t){return fok(t.value)}).length,von=tas.length,a=artFuer(i);if(fv<von)o.push("Felder: "+fv+" von "+von+" ausgefüllt");if(a){var z=sitZahl(a);if(z.n<SMIN)o.push("Situationen: "+z.n+" von mindestens "+SMIN);if(a==="g"&&z.tage<7)o.push("über mindestens 7 Tage verteilt (bisher "+z.tage+" Tage)")}if(i===4&&p.frei)o.push(p.frei);return o};
   (C.grp||[]).forEach(function(g){var i=g.n,pg=el("div","mxbn-stp"),fs=g.f.filter(function(k){return(C.felder||{})[k]}),art=artFuer(i);pg.appendChild(kopf(i));
    if(i>stufe+1||(erkSp&&i===2)){pg.appendChild(el("p","mxbn-sti zu",erkSp&&i===2?"„Versöhnt“ öffnet sich, sobald auf der Erkannt-Seite mindestens "+SMIN+" Situationen stehen. Bisher: "+erkN+".":"Diese Stufe öffnet sich, wenn „"+cap(ST[i-1])+"“ "+(C.mp?"mit Alma geprüft":"geschafft")+" ist."));fs.forEach(function(k){var v=((p.f||{})[k]||"").trim();if(!v)return;pg.appendChild(el("p","mxbn-lb",C.felder[k]));pg.appendChild(el("p","mxbn-pz",v))});if(art&&SIT.some(function(e){return e.a===art}))sitBlock(art,pg,false);pages.push(pg);pgs.appendChild(pg);return}
    var info=el("p","mxbn-sti"+(i<=stufe?" ok":""));pg.appendChild(info);
    if(C.mp&&i===arb&&hatCheck)mxsc.stand(pg,{name:name,st:p.stand||{},sg:stufe,se:r&&r.se!==undefined?r.se:stufe,neu:function(){RAD=null;WEG=null;B.zu();post({o:"rad"},function(e2,d2){if(!e2&&d2&&d2.rad)RAD=d2.rad;if(tab==="asp")zeichne();profil(name)})},geaendert:function(){RAD=null;WEG=null}});
    if(art&&i!==3)sitBlock(art,pg,true);
    var tas=[];if(fs.length)pg.appendChild(el("p","mxbn-lb mxbn-fh",i===1?"Was du daraus über ihn erkennst":"Dein Formular"));fs.forEach(function(k){pg.appendChild(el("p","mxbn-lb",C.felder[k]));tas.push(fld(k,pg,vo&&vo[k]?"Vorschlag: "+vo[k]:(FF[k]||wf[k]||C.felder[k])))});
    if(i===1&&wann.length){pg.appendChild(el("p","mxbn-lb","Wann er auftaucht"));pg.appendChild(el("p","mxbn-pz",wann.join(" · ")))}
    var sb=btn("mxbn-pr","Formular speichern");sb.style.width="100%";sb.onclick=function(){speichern(sb)};pg.appendChild(sb);
    if(art&&i===3)sitBlock(art,pg,true);
    var zaehl=function(){var o=offenTeile(i,tas);
     if(erkSp&&i===1)info.textContent="✓ Erkannt hast du ihn schon. Damit sich „Versöhnt“ öffnet, trag hier noch Situationen ein: "+sitZahl("e").n+" von mindestens "+SMIN+"."+(C.mp?" Alma hilft dir in der Stufen-Arbeit dabei.":"");
     else if(i<=stufe)info.textContent=C.mp?"✓ Diese Stufe hast du erreicht.":"✓ Diese Stufe hast du geschafft.";
     else if(C.mp)info.textContent=(o.length?"Noch offen: "+o.join(" · ")+".":"Alles beisammen.")+" Die Stufe bestätigt Alma in der Stufen-Arbeit mit dir.";
     else info.textContent=o.length?"Noch offen: "+o.join(" · ")+".":"Alles beisammen. Speichere das Formular, dann ist die Stufe geschafft."};
    tas.forEach(function(t){t.addEventListener("input",zaehl)});ZL.push(zaehl);zaehl();
    if(i<MX&&i<=stufe&&!(erkSp&&i===1)){var wn=btn("mxbn-gh mxbn-stw","Weiter zu „"+cap(ST[i+1])+"“");wn.onclick=function(){zeige(i+1)};pg.appendChild(wn)}
    pages.push(pg);pgs.appendChild(pg)});
   lay.appendChild(nav);lay.appendChild(pgs);bd.appendChild(lay);zeige(Math.min(MX,arb));
   if(p.ws&&p.ws.length){bd.appendChild(el("p","mxbn-lb","Wogegen er sich wehrt"+(p.wsn>p.ws.length?" ("+p.wsn+")":"")));p.ws.forEach(function(t){var z=el("p","mxbn-pz");z.appendChild(el("small","",t.d+" · "+t.aw+(t.st?" · "+t.st:"")));z.appendChild(document.createTextNode(t.was||"ohne Text"));bd.appendChild(z)})}
   if(p.gs&&p.gs.length){bd.appendChild(el("p","mxbn-lb","Glaubenssätze"));p.gs.forEach(function(g){var z=el("p","mxbn-pz");z.appendChild(document.createTextNode("„"+g.t+"“"));if(g.n)z.appendChild(el("em","","Neu: "+g.n));bd.appendChild(z)})}
   if(p.gesp&&p.gesp.length&&!C.slim){bd.appendChild(el("p","mxbn-lb","Gespräche mit ihm"));p.gesp.forEach(function(g){var z=el("p","mxbn-pz");z.appendChild(el("small","",g.d));z.appendChild(document.createTextNode(g.was||"Gespräch"));bd.appendChild(z)})}
   if(p.traum&&p.traum.length){bd.appendChild(el("p","mxbn-lb","Träume als dieser Aspekt"+(p.trmn>p.traum.length?" ("+p.trmn+")":"")));p.traum.forEach(function(t){var z=el("p","mxbn-pz");z.appendChild(el("small","",t.d));z.appendChild(document.createTextNode(t.was||"Traum"));bd.appendChild(z)});if(p.nl){var tl=el("a","mxbn-lk","Zu meinen Träumen");tl.href=p.nl;tl.style.margin="4px 0 0";bd.appendChild(tl)}}
   bd.appendChild(el("p","mxbn-lb","Weiter mit ihm"));var wg=el("div","mxbn-wege");
   [["💭 Glaubenssatz festhalten",["gs","wahr"]]].concat(C.slim&&!C.mp?[]:[["🤝 Gespräch mit ihm führen",["gespr"]]]).forEach(function(a){var l=btn("mxbn-gh",a[0]);l.onclick=function(){B.zu();faden({w:name,profil:1},a[1])};wg.appendChild(l)});
   if(C.dd&&(!C.slim||C.mp)&&!C.modus){var dl=el("a","mxbn-gh",C.mp?"🧭 Mit diesem Aspekt in den Deep Dive":"🧭 Deep Dive starten");dl.href=DDU+(C.mp&&!beob(name)?"&dd=2&asp="+encodeURIComponent(name):"");wg.appendChild(dl)}bd.appendChild(wg);
   if(!C.slim){var al=el("a","mxbn-lk","Alle Glaubenssätze und Gespräche (bisherige Ansicht)");al.href=C.alt+"&tab=aspekte";bd.appendChild(al)}})};

 // Reiter „Jetzt“
  // Übung der Woche: Tag antippen, kleines Blatt mit freiwilliger Notiz (bei Aspekt-Übungen erst den Aspekt antippen)
  var ueBlatt=function(ue,t){var o=t.no||{},B=blatt(ue.titel,t.l+(t.heute?" · heute":"")),bd=B.bd,fe=ue.f||[],wv=o.ob?[o.ob]:[],ti=[],er=el("p","mxbn-je","");er.hidden=true;
   if(ue.asp){bd.appendChild(el("p","mxbn-lb","Welcher Aspekt?"));var ch=el("div","mxbn-ch");var li=(C.top||[]).slice(0,6).concat(C.rest||[]);var seen={};li.forEach(function(x){if(seen[x])return;seen[x]=1;var b=btn("mxbn-chip"+(x===o.ob||x===o.w?" on":""),kurz(x));b.setAttribute("data-v",x);b.onclick=function(){wv.length=0;wv.push(x);alle(ch,"[data-v]",function(y){y.classList.toggle("on",y===b)})};ch.appendChild(b)});bd.appendChild(ch)}
   fe.forEach(function(f){bd.appendChild(el("p","mxbn-lb",f[1]+" (freiwillig)"));var a=el("textarea","mxbn-ta");a.maxLength=400;a.value=o[f[0]]||"";ti.push([f[0],a]);bd.appendChild(a)});bd.appendChild(er);
   var ok=btn("mxbn-pr","Speichern"),ohne=btn("mxbn-gh","Ohne Notiz abhaken");
   var senden=function(leer){var p={o:"ue",d:t.d,w:wv[0]||""};ti.forEach(function(a){p[a[0]]=leer?"":a[1].value.trim()});if(leer)p.w=wv[0]||"";ok.disabled=ohne.disabled=true;sav(p,function(f){ok.disabled=ohne.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()},1)};
   ok.onclick=function(){senden(false)};ohne.onclick=function(){senden(true)};B.fu.appendChild(ohne);B.fu.appendChild(ok);
   if(t.an){var zur=btn("mxbn-gh","Haken zurücknehmen");zur.style.cssText="width:100%;margin-top:10px";zur.onclick=function(){sav({o:"ue",d:t.d,mode:"aus"},function(f){if(!f){B.zu();zeichne()}},1)};bd.appendChild(zur)}};
 var aspekt=function(){var am=jetztAm(),e=J.e||[],st=J.start;
  // Oben gleichwertig: Aspektwechsel und Reality Switch als zwei gleich große Kacheln, darunter die kleinen Werkzeuge
  var hero=el("div","mxbn-g2 mxbn-hero"),ha=btn("mxbn-kn mxbn-hk ha"+(am&&beob(am.w)?" beob":""),"");hero.style.gridTemplateColumns="minmax(0,1fr)";
  ha.appendChild(el("b","","🎭 Aspekt"));ha.appendChild(el("small","",am?"Am Steuer: "+ikon(am.ob||am.w)+" "+zg(am):"Wer ist am Steuer?"));ha.appendChild(el("small","mxbn-hs",am?(e.length===1?"1 Wechsel heute · + wechseln":e.length+" Wechsel heute · + wechseln"):"+ Start-Aspekt wählen"));
  ha.onclick=function(){try{gk.scrollIntoView({block:"start",behavior:"smooth"})}catch(z){}};
  hero.appendChild(ha);if(!C.slim)P.appendChild(hero);
  var k3=el("div","mxbn-g3 mxbn-k3"),trn0=e.filter(function(x){return x.tr}).length,pl0=(J.plan||[]).length;
  [["⚡ Trigger",trn0?trn0+" heute":"+ festhalten",triggerNeu,C.trigok],C.slim?["💭 Glaubenssatz","+ festhalten",function(){faden({w:""},["gs","wahr"])},1]:["🎯 Bewusst wählen",pl0?pl0+" heute":"+ wählen",schicken,1]].forEach(function(q){if(!q[3])return;var b=btn("mxbn-kn mxbn-kk","");b.appendChild(document.createTextNode(q[0]));b.appendChild(el("small","",q[1]));b.onclick=q[2];k3.appendChild(b)});
  if(k3.children.length<3)k3.style.gridTemplateColumns="repeat("+k3.children.length+",minmax(0,1fr))";if(!C.slim)P.appendChild(k3);
  var aw=btn("mxbn-kn mxbn-aw","");aw.appendChild(el("small","","🧭 Aspektarbeit"));aw.appendChild(el("b","","Erkennen, harmonisieren, integrieren"));aw.appendChild(el("small","mxbn-hs","Angst · Urangst · Trennung · Freiheit: das große Bild ›"));
  aw.onclick=bild;var awz=el("div","mxbn-awz");awz.appendChild(aw);if(!C.slim)P.appendChild(awz);
  var zn=am&&!beob(am.w)?(am.ob||am.w):"",zp=zn?(C.pf||{})[zn]:null,zs=btn("mxbn-kn mxbn-zs","");zs.appendChild(el("small","","⚖️ Die zwei Seiten"));zs.appendChild(el("b","",(zn?kurz(zn)+": ":"")+"Gegenpol und Angst dahinter"));
  zs.appendChild(el("small","mxbn-hs",zp&&(zp.pol||zp.angst)?[zp.angst,zp.pol].filter(function(v){return !!v}).join(" ⇄ "):"+ direkt eintragen"));zs.onclick=function(){seiten(zn)};awz.appendChild(zs);
  if(nach){var ne=null;e.forEach(function(x){if(x.id===nach)ne=x});if(ne){var nk=el("div","mxbn-nach");nk.appendChild(el("p","ok","✓ Gezählt: "+nm(ne.w)+(ne.ob&&nm(ne.ob)!==nm(ne.w)?" → "+nm(ne.ob):"")+" · "));var zok=nk.lastChild,zi=el("input","mxbn-zt");zi.type="time";zi.value=ne.z;zi.setAttribute("aria-label","Uhrzeit des Wechsels ändern");zi.onchange=function(){if(!zi.value||zi.value===ne.z)return;sav({o:"u",id:ne.id,zt:zi.value},function(er){if(er){zi.value=ne.z;return}zeichne()})};zok.appendChild(zi);zok.appendChild(document.createTextNode(" Uhr"));nk.appendChild(el("p","mxbn-zh","Uhrzeit ändern: einfach antippen."));
    if(!ne.bl){nk.appendChild(el("p","mxbn-frage","Wie war der Wechsel?"));nk.appendChild(luecke(ne,zeichne))}
    var md=btn("mxbn-gh","Mehr dazu");md.style.cssText="margin-top:10px;width:100%";md.onclick=function(){detail(ne)};nk.appendChild(md);P.appendChild(nk)}}
  var hat=!!(st||e.length),gk=karte("",""),fr=el("p","mxbn-frage",hat?"Wer ist jetzt da?":"Wer ist heute am Steuer?");fr.appendChild(el("small","",hat?"Ein Tipp zählt den Wechsel.":"Dein Start-Aspekt. Ein Tipp genügt."));if(!C.slim)gk.appendChild(fr);if(st){var sr=el("div","mxbn-stz"),sx=el("span","","🌅 Start-Aspekt: "+ikon(st.ob||st.w)+" "+zg(st)),sb=btn("mxbn-gh","Ändern");sb.setAttribute("data-mxsa","1");sr.appendChild(sx);sr.appendChild(sb);gk.appendChild(sr)} // seit 1.1009.0: Ändern, Uhrzeit und Löschen in der einen Start-Aspekt-Karte (modules/153-start-aspekt.php)
  var g=el("div","mxbn-g4 mxbn-g12"),al=el("div","mxbn-alle");al.hidden=false;var kn=function(x){return String(x).split(" /")[0].replace(/[\s-]*Aspekt$/,"")};
  var tipp=function(x){if(am&&am.w===x){toast(kurz(x)+" ist schon am Steuer.",1);return}sav({o:hat?"a":"start",w:x},function(er,d){if(er)return;if(d&&d.ob&&nm(d.ob)!==nm(x))toast("✓ "+nm(x)+" → Hauptaspekt: "+nm(d.ob));nach=d&&d.id?d.id:"";zeichne();try{W.scrollIntoView({block:"start",behavior:"smooth"})}catch(z){}},hat)};
  var kreis=function(x,kl){var b=btn("mxbn-ak"+(kl||"")+(am&&am.w===x?" on":""),"");b.appendChild(el("i","",ikon(x)));b.appendChild(el("span","",kn(x)));var u=unterZ(x);if(u)b.appendChild(el("small","",u));b.onclick=function(){tipp(x)};return b};
  if(window.mxaf)window.mxaf.bau(gk,{pick:tipp,root:gk}); // seit 1.1016.0: Aspekt per Gefühl finden (modules/154-aspekt-finden.php)
  var sw0=intSw(zeichne);if(sw0){gk.appendChild(sw0);gk.appendChild(el("p","mxbn-ish",intS?"Derselbe Aspekt, erkannt und bewusst am Steuer. Er zählt beim Aspekt mit.":"Die Seite, die unbewusst steuert und eine Angst tarnt."))}
  ((C.a12&&C.a12.length)?C.a12.map(function(q){return q[0]}):(C.top||[]).slice(0,7)).forEach(function(x){var k=kreis(intS&&INT[x]?INT[x][0]:x);if(intS&&INT[x]){k.className+=" int";k.title=INT[x][0]+": "+INT[x][1]}g.appendChild(k)});
  var bb=btn("mxbn-bbz"+(am&&beob(am.w)?" on":""),""),bbt=el("span","");bb.appendChild(el("i","","👁️"));bbt.appendChild(el("b","","Beobachter"));bbt.appendChild(el("small","",am&&beob(am.w)?"Du beobachtest gerade. Kein Aspekt: du schaust von oben zu.":"Kein Aspekt: du schaust von oben zu."));bb.appendChild(bbt);bb.onclick=function(){tipp("Beobachter (Hauptaspekt)")};
  var ab=btn("mxbn-ak mxbn-akm","");ab.appendChild(el("i","","⋯"));ab.appendChild(el("span","","Alle"));ab.onclick=function(){alleAuf=!alleAuf;al.hidden=!alleAuf};gk.appendChild(g);gk.appendChild(bb);
  var sl=el("select","mxbn-sel"),s0=document.createElement("option");s0.value="";s0.textContent="Weitere Aspekte …";sl.appendChild(s0);mitInt(C.rest||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=opT(x);sl.appendChild(o)});
  // seit 1.970.1 kein Feld „Oder eigener Name“ mehr: gewählt wird nur noch einer der 12 Aspekte oder seine integrierte Seite (alte Einträge mit eigenem Namen bleiben)
  if(al.firstChild)gk.appendChild(al);P.appendChild(gk);
  if(st||e.length){var lu=J.lu||[0,0],bk=karte("Wer war heute am Steuer?",lu[1]?"Im Moment bemerkt: "+lu[0]+" von "+lu[1]:""),seg=[],now=J.now||Math.floor(Date.now()/1000),pk=[];
   if(st)pk.push({w:st.w,ob:st.ob,ts:st.ts,z:st.z});e.forEach(function(x){pk.push(x)});pk.sort(function(a,b){return a.ts-b.ts});
   var von=pk[0].ts,bis=Math.max(now,von+3600),bar=el("div","mxbn-bar"),lg=el("div","mxbn-leg"),ges={};
   pk.forEach(function(x,i){var en=i+1<pk.length?pk[i+1].ts:bis,sp=el("i","");sp.style.background=farbe(x.ob);if(beob(x.ob))sp.className="bo";sp.style.flex=Math.max(en-x.ts,1)+" 1 0";sp.title=x.w;bar.appendChild(sp);if(!ges[x.ob]&&!beob(x.ob)){ges[x.ob]=1;var l=el("span","");var d=el("i","");d.style.background=farbe(x.ob);l.appendChild(d);l.appendChild(document.createTextNode(kurz(x.ob)));lg.appendChild(l)}});
   var uhr=function(t){var d=new Date(t*1000);return pk[0].z&&t===von?pk[0].z:("0"+d.getHours()).slice(-2)+":"+("0"+d.getMinutes()).slice(-2)};
   var bl=beobLinie(pk,bis);bk.appendChild(bl.l);bk.appendChild(bar);var lz=el("span","mxbn-lz",pk[0].z+" Uhr bis jetzt");lg.insertBefore(lz,lg.firstChild);bk.appendChild(lg);bk.appendChild(bl.t);bk.className+=" mxbn-kompakt";
   var li=el("div","mxbn-liste");if(st){var sr=btn("mxbn-z st","");sr.setAttribute("data-mxsa","1");sr.title="Start-Aspekt ändern";sr.appendChild(el("span","zt",st.z));sr.appendChild(el("b","",ikon(st.ob||st.w)+" "+zg(st)+(ist(st.w)?" ✦":"")));sr.appendChild(el("span","mxbn-pl","Start"));li.appendChild(sr)}
   e.forEach(function(x){var r=btn("mxbn-z","");r.appendChild(el("span","zt",x.z));r.appendChild(el("b","",(x.tr||x.art==="ausgeloest"?"⚡ ":"")+ikon(x.ob||x.w)+" "+zg(x)+(ist(x.w)?" ✦":(x.ob&&nm(x.ob)!==nm(x.w)?" · "+nm(x.w):""))));r.appendChild(el("span","mxbn-pl "+(x.bl||"leer"),x.bl?C.lu[x.bl]:"Wann bemerkt?"));r.onclick=function(){detail(x)};li.appendChild(r)});
   bk.appendChild(li);bk.classList.add("mxbn-ing");gk.appendChild(bk)}
  // seit 1.1010.0 auch in Selbsterkenntnis (Karte „Am Steuer“): „Die zwei Seiten“, „Bewusst wählen“, „Heute bewusst gewählt“ und „Übung der Woche“, die es bisher nur auf der alten Beobachter-Seite gab
  if(C.slim){var sxw=el("div","mxbn-sxw"),bw=btn("mxbn-kn mxbn-zs mxbn-bw","");bw.appendChild(el("small","","🎯 Bewusst wählen"));bw.appendChild(el("b","","Wen schickst du in die nächste Situation?"));bw.appendChild(el("small","mxbn-hs",pl0?(pl0===1?"1 heute gewählt":pl0+" heute gewählt")+" · + wählen":"+ wählen"));bw.onclick=schicken;sxw.appendChild(zs);sxw.appendChild(bw);P.appendChild(sxw)}
  var plan=J.plan||[];if(plan.length){var pk=karte("Heute bewusst gewählt",""),pl=el("div","mxbn-liste");pl.style.marginTop="0";plan.forEach(function(x){var r=btn("mxbn-z","");r.appendChild(el("span","zt",x.z));r.appendChild(el("b","",x.sit+" → "+kurz(x.w)));r.appendChild(el("span","mxbn-pl "+(x.erg==="ja"?"davor":(x.erg==="teils"?"mitten":(x.erg?"":"leer"))),x.erg?C.erg[x.erg]:"Wie war es?"));r.onclick=function(){schickBlatt(x)};pl.appendChild(r)});pk.appendChild(pl);P.appendChild(pk)}
  var ue=J.ue;if(ue){var uk=karte("Übung der Woche",ue.n+" von 7"),ub=el("div","mxbn-ue"),u7=el("div","mxbn-u7");uk.style.marginTop="12px";ub.appendChild(el("b","",ue.titel));ub.appendChild(el("p","",ue.text));
   (ue.tage||[]).forEach(function(t){var b=btn("mxbn-ut"+(t.an?" on":"")+(t.heute?" h":""),"");b.appendChild(el("i","",t.an?"✓":t.l));b.setAttribute("aria-label",t.l);b.disabled=!!t.zu;b.setAttribute("data-d",t.d);b.onclick=function(){ueBlatt(ue,t)};u7.appendChild(b)});ub.appendChild(u7);
   var nl=el("div","mxbn-un");(ue.tage||[]).forEach(function(t){var o=t.no;if(!o||(!o.n1&&!o.n2))return;var r=el("p","");r.appendChild(el("b","",t.l+": "));r.appendChild(document.createTextNode((o.ob?nm(o.ob)+" · ":"")+(o.n1||"")+(o.n2?" · "+o.n2:"")));nl.appendChild(r)});if(nl.firstChild)ub.appendChild(nl);
   var an=btn("mxbn-kl","Andere Übung");an.onclick=function(){sav({o:"uenext"},function(f){if(!f)zeichne()},1)};ub.appendChild(an);uk.appendChild(ub);P.appendChild(uk)}};

 // Reiter „Mein Rad“
 var rad=function(mode){if(!RAD){P.appendChild(el("p","mxbn-lade","Lädt …"));post({o:"rad"},function(er,d){if(tab!=="asp")return;if(er||!d){P.appendChild(el("p","mxbn-je",er));return}zeichne()});return}
  var l=RAD.l||[],ring=l.filter(function(x){return !x.extra});
  var mx=1;ring.forEach(function(x){mx=Math.max(mx,x.n90||x.n)});var NS="http://www.w3.org/2000/svg",sv=document.createElementNS(NS,"svg"),k=karte(C.slim?"":"Rad der Aspekte","");sv.setAttribute("viewBox","0 0 620 500");sv.setAttribute("class","mxbn-rad");sv.setAttribute("role","img");sv.setAttribute("aria-label","Rad der Aspekte");
  var mk=function(t,a){var n=document.createElementNS(NS,t);for(var q in a){if(a.hasOwnProperty(q))n.setAttribute(q,a[q])}return n},tx=function(x,y,s,gr,f){var t=mk("text",{x:x,y:y,"text-anchor":"middle","font-size":gr});if(f)t.setAttribute("fill",f);t.textContent=s;return t};
  var schm=window.innerWidth<700,fs=schm?18:12.5,VW=schm?720:620,CY=250,RR=schm?165:178,zeilen=function(s){s=kurz(s);var i=s.indexOf(" / ");if(i>0)return [s.slice(0,i+2),s.slice(i+3)];i=s.lastIndexOf(" ");return i>0&&s.length>12?[s.slice(0,i),s.slice(i+1)]:[s]},halb=0;ring.forEach(function(x,i){var co=Math.cos(-Math.PI/2+i*2*Math.PI/ring.length),r=18+11*((x.n90||x.n)/mx),b=Math.max.apply(null,zeilen(x.name).map(function(z){return z.length}))*fs*0.62;halb=Math.max(halb,(RR+r+8)*Math.abs(co)+(Math.abs(co)>0.3?b:b/2))});VW=Math.max(VW,Math.ceil(2*halb+12));var CX=VW/2;sv.setAttribute("viewBox","0 0 "+VW+" 500");
  sv.appendChild(mk("circle",{cx:CX,cy:CY,r:RR,fill:"none",stroke:"#e0d9f7","stroke-width":1.5}));
  ring.forEach(function(x,i){var w=-Math.PI/2+i*2*Math.PI/ring.length,co=Math.cos(w),si=Math.sin(w),cx=CX+RR*co,cy=CY+RR*si,r=18+11*((x.n90||x.n)/mx),g=mk("g",{tabindex:0,role:"button","aria-label":x.name});
   g.appendChild(mk("circle",{cx:cx,cy:cy,r:r,fill:"#fff",stroke:SF[x.stufe]||SF[0],"stroke-width":5}));g.appendChild(tx(cx,cy+r*0.32,ikon(x.name),r*0.95));
   var zn=zeilen(x.name),ly=cy+(r+8)*si+(si>0.35?fs*0.8:(si<-0.35?-2:fs*0.35))-(zn.length>1?(si>0.35?0:(si<-0.35?fs*1.1:fs*0.55)):0);zn.forEach(function(z,zi){var lt=tx(cx+(r+8)*co,ly+zi*fs*1.1,z,fs);lt.setAttribute("text-anchor",co>0.3?"start":(co<-0.3?"end":"middle"));g.appendChild(lt)});
   g.addEventListener("click",function(){profil(x.name)});sv.appendChild(g)});
  sv.appendChild(mk("circle",{cx:CX,cy:CY,r:62,fill:"#e3f6ea",stroke:GRUEN,"stroke-width":4}));sv.appendChild(tx(CX,CY-4,"Beobachter",15,"#0f5f2c"));sv.appendChild(tx(CX,CY+16,RAD.beob?RAD.beob+" Mal am Steuer":"über allen",12,"#0f5f2c"));
  k.appendChild(sv);var h1=el("p","mxbn-hin","Größe: wie oft am Steuer (90 Tage). Farbe: wo du mit ihm stehst. Tippen öffnet das Profil."),h2=el("p","mxbn-hin","Der Weg jedes Aspekts: erkennen, beide Seiten annehmen, frei entscheiden, hinter die Angst schauen.");if(!C.slim){k.appendChild(h1);k.appendChild(h2)}
  var sl=el("div","mxbn-sl");(C.stufen||[]).forEach(function(s,i){var a=el("span","");var d=el("i","");d.style.background=SF[i];a.appendChild(d);a.appendChild(document.createTextNode(s));sl.appendChild(a)});k.appendChild(sl);
  var lk=karte("🧭 Aspektarbeit",""),ls=el("div","mxbn-wege"),leer=0;lk.appendChild(el("p","mxbn-hin",C.slim?"Tippe einen Aspekt an: Stufe setzen, deinen Weg mit ihm eintragen und einen Glaubenssatz festhalten.":"Tippe einen Aspekt an: Profil, Glaubenssatz festhalten, Gespräch mit ihm führen, Deep Dive."));
  var fr=l.filter(function(x){return x.extra});l=l.filter(function(x){return !x.extra});
  l.forEach(function(x){var b=btn("mxbn-ar",""),m=el("span",""),t=[];b.appendChild(el("i","",ikon(x.name)));m.appendChild(el("b","",x.name));if(x.n)t.push(x.n+" Mal am Steuer"+(x.ni?", davon "+x.ni+"× integriert":""));if(x.trig)t.push(x.trig+" Trigger");if(x.gs)t.push(x.gs+(x.gs===1?" Glaubenssatz":" Glaubenssätze"));if(x.gesp)t.push(x.gesp+(x.gesp===1?" Gespräch":" Gespräche"));
   m.appendChild(el("small","",(x.extra?"Eigener Aspekt, nicht im Rad · ":"")+(t.join(" · ")||"noch nicht eingetragen")));b.appendChild(m);var sf=el("span","mxbn-stf",(C.stufen||[])[x.stufe]||"");sf.style.background=SF[x.stufe]||SF[0];b.appendChild(sf);b.onclick=function(){profil(x.name)};if(!t.length&&!radAlle){b.hidden=true;leer++}ls.appendChild(b)});
  if(fr.length){var zb=btn("mxbn-ar mxbn-abk","");zb.appendChild(el("i","","🧩"));var zm=el("span","");zm.appendChild(el("b","","Eigene Namen zuordnen"));zm.appendChild(el("small","",fr.length+(fr.length===1?" Name":" Namen")+" ohne Hauptaspekt"));zb.appendChild(zm);zb.appendChild(el("span","mxbn-stf","Zuordnen ›"));zb.onclick=function(){zuordnen(fr)};ls.appendChild(zb)}
  if(leer){var mb=btn("mxbn-gh",leer===1?"1 weiteren Aspekt zeigen":leer+" weitere Aspekte zeigen");mb.onclick=function(){radAlle=true;zeichne()};ls.appendChild(mb)}
  if(C.slim&&mode==="w"){P.appendChild(k);h1.style.marginTop="14px";P.appendChild(h1);P.appendChild(h2);return}
  if(C.slim&&mode==="l"){lk.appendChild(ls);lk.style.cssText="border:0;padding:0;margin:0;background:transparent";var lh0=lk.querySelector(".mxbn-kt");if(lh0)lh0.style.display="none";P.appendChild(lk);return}
  if(C.slim){lk.appendChild(ls);P.appendChild(k);
   if(window.matchMedia&&window.matchMedia("(min-width:980px)").matches){ // Desktop: die lange Liste öffnet als Karte, damit die Seite kurz bleibt
    var ab=btn("mxbn-ar mxbn-abk",""),am=el("span","");ab.appendChild(el("i","","🧭"));am.appendChild(el("b","","Aspektarbeit"));am.appendChild(el("small","","Hier eintragen, um deine Aspekte zu integrieren."));ab.appendChild(am);ab.appendChild(el("span","mxbn-stf","Öffnen ›"));ab.onclick=function(){radBl=true;zeichne()};P.appendChild(ab);
    if(radBl){if(!RLS){RLS=blatt("🧭 Aspektarbeit","Tippe einen Aspekt an, um mit ihm zu arbeiten",function(){RLS=null;radBl=false});RLS.m.firstChild.classList.add("mxbn-breit");RLS.bd.classList.add("mxbn");RLS.bd.style.margin="0";RLS.fu.className="mxbn-sf ein";var rf=btn("mxbn-pr","Fertig");rf.onclick=function(){if(RLS)RLS.zu()};RLS.fu.appendChild(rf)}
     var rs0=RLS.bd.scrollTop;RLS.bd.innerHTML="";lk.style.cssText="border:0;padding:0;margin:0;background:transparent";var lh=lk.querySelector(".mxbn-kt");if(lh)lh.style.display="none";RLS.bd.appendChild(lk);RLS.bd.scrollTop=rs0}
   }else{lk.style.marginTop="12px";P.appendChild(lk)}
   h1.style.marginTop="14px";P.appendChild(h1);P.appendChild(h2);return}
  var rw=el("div","mxbn-rw");if(C.dd){var dd=el("div","mxbn-dd mxbn-dd3");dd.appendChild(el("small","","🧭 Deep Dive"));dd.appendChild(el("b","","Drei geführte Gespräche in die Tiefe"));["1 · Trigger verarbeiten","2 · Die zwei Seiten und die Angst dahinter","3 · Alle Glaubenssätze finden","4 · Formular mit Vorschlägen zu jedem Aspekt"].forEach(function(t,i){var a=el("a","mxbn-ddl",t);a.href=DDU+"&dd="+(i+1);dd.appendChild(a)});rw.appendChild(dd)}
  lk.classList.add("mxbn-rl");k.classList.add("mxbn-rk");lk.appendChild(ls);rw.appendChild(lk);rw.appendChild(k);P.appendChild(rw)};

 // Reiter „Mein Weg“
 var wegBau=function(T,w){var al=w==="alle";
  if(al||w==="kurve"){
  var wo=WEG.wo||[],sum=0,jetztW=wo[wo.length-1]||{danach:0,mitten:0,davor:0};wo.forEach(function(w){sum+=w.danach+w.mitten+w.davor});
  var k=karte("Vom Mitspieler zum Beobachter",sum?"diese Woche: "+(jetztW.mitten+jetztW.davor)+" von "+(jetztW.danach+jetztW.mitten+jetztW.davor)+" im Moment":"");try{var kh=k.firstChild;kh.style.flexWrap="wrap";kh.firstChild.style.whiteSpace="nowrap";if(kh.children[1])kh.children[1].style.flex="0 0 100%"}catch(e){}
  if(!sum){k.appendChild(el("p","mxbn-info","Die Kurve wächst ab deinem nächsten Eintrag: Tippe nach einem Wechsel an, wann du ihn bemerkt hast (danach, mittendrin oder davor)."))}
  var gw=el("div","mxbn-wo"),gl=el("div","mxbn-wl");wo.forEach(function(w){var s=el("div",""),t=w.danach+w.mitten+w.davor;[["danach","#b9b4cc"],["mitten","#e0b040"],["davor",GRUEN]].forEach(function(a){if(!t||!w[a[0]])return;var i=el("i","");i.style.background=a[1];i.style.height=(100*w[a[0]]/t)+"%";i.title=C.lu[a[0]]+": "+w[a[0]];s.appendChild(i)});gw.appendChild(s);gl.appendChild(el("span","",w.l))});
  k.appendChild(gw);k.appendChild(gl);var lg=el("div","mxbn-sl");[["Nach dem Wechsel","#b9b4cc"],["Beim Wechsel","#e0b040"],["Bewusst gewählt",GRUEN]].forEach(function(a){var x=el("span","");var d=el("i","");d.style.background=a[1];x.appendChild(d);x.appendChild(document.createTextNode(a[0]));lg.appendChild(x)});k.appendChild(lg);T.appendChild(k);
  }
  if(al||w==="zahl"){
  var z=WEG.z||{},zk=karte("In Zahlen",""),zg=el("div","mxbn-zk");[[z.a||0,"Aspekt­wechsel"],[WEG.trig||0,"Trigger"],[WEG.gs||0,"Glaubens­sätze"],[WEG.gesp||0,"Gespräche"],[z.s||0,"Reality Switch"],[z.t||0,"Traum­zeichen"]].forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));zg.appendChild(d)});zk.appendChild(zg);
   var stv=(WEG.st||[]),stn=0;stv.forEach(function(v){stn+=v||0});var sb=el("div","mxbn-sbar"),sl=el("div","mxbn-sleg");sb.title="Rad der Aspekte in Stufen";
   (C.stufen||[]).forEach(function(sn,i){var v=stv[i]||0,sg=el("i","");sg.style.background=SF[i]||"#cfcbe0";sg.style.flex=(stn?v:1)+" 1 0";if(stn&&!v)sg.style.display="none";sb.appendChild(sg);var l=el("span",""),d=el("i","");d.style.background=SF[i]||"#cfcbe0";l.appendChild(d);l.appendChild(document.createTextNode(sn+" "));l.appendChild(el("b","",String(v)));sl.appendChild(l)});
   zk.appendChild(el("p","mxbn-lb","🎡 Rad in Stufen"));var sg2=el("div","mxbn-zk v"+((C.stufen||[]).length||4));(C.stufen||[]).forEach(function(sn,i){var d=el("div",""),b=el("b","",String(stv[i]||0));b.style.color=i?SF[i]:"#6a6585";d.appendChild(b);d.appendChild(el("small","",sn));sg2.appendChild(d)});zk.appendChild(sg2);zk.appendChild(sb);T.appendChild(zk);
  }
  if(al){
  var wk=karte("Mehr",""),wg=el("div","mxbn-wege");[["Alle Einträge und Verlauf","aspekte"],["Wissen","wissen"],["Werkzeuge und Übungen","werkzeug"]].concat(C.dd?[["🧭 Deep Dive","durchlauf"]]:[]).forEach(function(a){
   // seit 1.1026.7: in der Selbsterkenntnis öffnen sich die Karten direkt hier, statt auf die alte Beobachter-Seite zu springen
   var hier=C.slim?{aspekte:function(){slAlles("as")},wissen:wwBlatt,werkzeug:function(){wwBlatt("z")}}[a[1]]:null,l;
   if(hier){l=btn("mxbn-weg",a[0]);l.onclick=function(){var x=T.closest?T.closest(".mxfn-weg"):null,o=x;while(o&&getComputedStyle(o).position!=="fixed")o=o.parentElement;var zu=o&&[].filter.call(o.querySelectorAll("button"),function(b){return b.textContent.trim()==="✕"})[0];if(zu)zu.click();hier()}}
   else{l=el("a","mxbn-weg",a[0]);l.href=C.alt+"&tab="+a[1]}
   l.appendChild(el("span","","›"));wg.appendChild(l)});wk.appendChild(wg);T.appendChild(wk)}};
 var weg=function(){if(!WEG){P.appendChild(el("p","mxbn-lade","Lädt …"));post({o:"weg"},function(er,d){if(tab!=="weg")return;if(er||!d||!d.weg){P.innerHTML="";P.appendChild(el("p","mxbn-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;zeichne()});return}wegBau(P,"alle")};
 var blattC=function(c,t,sb,z){SC=c;return blatt(t,sb,z)};
 var wiaBlatt=function(){var B=blattC("#4f9a45","📖 Wissen","Aspekte und Stimmen im Kopf"),bd=B.bd;B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f);
  var tb=el("div","mxbn-wt"),d=el("div","mxbn-wz"),T=[["Aspekte",C.wia],["Stimmen in deinem Kopf: Wahrheit oder Lüge",C.stm]],bs=[];
  T.forEach(function(t,i){var b=btn("mxbn-wtb",t[0]);b.onclick=function(){bs.forEach(function(x,j){x.className="mxbn-wtb"+(j===i?" on":"")});d.innerHTML=t[1]||""};bs.push(b);tb.appendChild(b)});
  bd.appendChild(tb);bd.appendChild(d);bs[0].onclick()};
 // seit 1.898.2: Wissen und Werkzeuge in einer Karte mit zwei Reitern
 var wwBlatt=function(st){var B=blattC("#4f9a45","📖 Wissen & Werkzeuge","Aspekte verstehen, Übungen für den Alltag"),bd=B.bd;B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f);var sc9=bd.closest?bd.closest(".mxbn-sc"):null;if(sc9)sc9.classList.add("mxbn-sc-w");
  var tb=el("div","mxbn-wt"),a=el("div",""),T=[],bs=[];if(C.wia&&!C.mp)T.push(["📖 Wissen","w"]);if(C.wza)T.push(["🧰 Werkzeuge","z"]);tb.style.cssText="display:grid;grid-template-columns:repeat("+Math.max(1,T.length)+",minmax(0,1fr));gap:8px";
  var zeig=function(k){a.innerHTML="";if(k==="z"){var d=el("div","mxbn-wz");d.innerHTML=C.wza||"";a.appendChild(d);return}
   var d1=el("div","mxbn-wz");d1.innerHTML=C.wia||"";a.appendChild(d1);
   if(C.w12){var s12=btn("mxbn-wtb","🎨 Alle 12 Aspekte mit Profil ▾"),d12=el("div","mxbn-wz");d12.innerHTML=C.w12;d12.hidden=true;s12.style.cssText="width:100%;margin-top:12px";s12.onclick=function(){d12.hidden=!d12.hidden;s12.textContent="🎨 Alle 12 Aspekte mit Profil "+(d12.hidden?"▾":"▴")};a.appendChild(s12);a.appendChild(d12);var lk=d1.querySelector(".mxbn-w12lk");if(lk)lk.onclick=function(e){e.preventDefault();if(d12.hidden)s12.onclick();var sc=function(){try{s12.scrollIntoView({behavior:"smooth",block:"start"})}catch(x){s12.scrollIntoView()}};sc();setTimeout(sc,60)}}};
  T.forEach(function(t,i){var b=btn("mxbn-wtb",t[0]);b.onclick=function(){bs.forEach(function(x,j){x.className="mxbn-wtb"+(j===i?" on":"")});zeig(t[1])};bs.push(b);tb.appendChild(b)});
  bd.appendChild(tb);bd.appendChild(a);if(bs.length)bs[st==="z"?bs.length-1:0].onclick()};
 var stimBlatt=function(){var B=blattC("#4f9a45","🗣️ Die Stimmen im Kopf","Wahrheit oder Lüge"),bd=B.bd;B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f);var d=el("div","mxbn-wz");d.innerHTML=C.stm||"";bd.appendChild(d)};
 if(!window.mxbnPft){window.mxbnPft=1;document.addEventListener("click",function(e){var b=e.target&&e.target.closest?e.target.closest(".mxbn-pftb button[data-pft]"):null;if(!b)return;var w=b.closest(".mxbn-w12pf");if(!w)return;var t=b.getAttribute("data-pft");Array.prototype.forEach.call(b.parentNode.children,function(x){var on=x===b;x.classList.toggle("on",on);x.setAttribute("aria-selected",on?"true":"false")});Array.prototype.forEach.call(w.querySelectorAll(":scope>[data-pfp]"),function(p){p.hidden=p.getAttribute("data-pfp")!==t})})} // Reiter Profile | Gefühle im Profil aller Aspekte (seit 1.1015.0)
 var wzBlatt=function(ti,h,c){var B=blattC(c,ti,""),bd=B.bd;B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f);var d=el("div","mxbn-wz");d.innerHTML=h;bd.appendChild(d)};
 var wegBlatt=function(w,ti){var B=blattC("#4f9a45",ti,""),bd=B.bd;B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f);var fuell=function(){bd.innerHTML="";wegBau(bd,w)};
  if(WEG){fuell();return}bd.appendChild(el("p","mxbn-lade","Lädt …"));post({o:"weg"},function(er,d){if(er||!d||!d.weg){bd.innerHTML="";bd.appendChild(el("p","mxbn-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;fuell()})};
 window.mxbnWegIn=function(o){var f=function(){o.innerHTML="";wegBau(o,"alle")};if(WEG){f();return}post({o:"weg"},function(er,d){if(er||!d||!d.weg){o.innerHTML="";o.appendChild(el("p","mxbn-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;f()})};if(!window.mxbnWegK){window.mxbnWegK=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest('.mxfn-tabs button[data-t="w"]');if(!b)return;var c=b.parentNode.parentNode,o=c&&c.querySelector(".mxfn-weg");if(o&&!o._f){o._f=1;window.mxbnWegIn(o)}})}

 var breit2=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:980px)").matches)};
 var rsAuf=breit2()||!C.rszu;
 var rsTab=function(){var ru=J.ru||{n:{},l:[],wo:0},NM={t:"Traumzeichen",s:"Reality Switch",r:"Realitätsbruch",b:"Bewusstseinsbruch"},IK={t:"✨",s:"🔀",r:"🧩",b:"⏳"};
  var ein=el("div","mxbn-eh"),LK=el("div","mxbn-sl2"),RK=el("div","mxbn-sr2"),kp=btn("mxbn-ekp",""),kt=el("span","mxbn-ekt"),ke=el("span","mxbn-eke",""),ik=el("div","mxbn-eik");kt.appendChild(el("b","","🌀 Matrix & Realität"));kt.appendChild(el("small","","Halte fest, wenn die Wirklichkeit anders wirkt."));kp.appendChild(kt);kp.appendChild(ke);kp.setAttribute("aria-expanded",rsAuf?"true":"false");ein.appendChild(kp);ein.appendChild(ik);ik.hidden=!rsAuf;ke.innerHTML=rsAuf?"<i>▲</i><span>Zuklappen</span>":"<i>▼</i><span>Aufklappen</span>";ein.classList.toggle("zu",!rsAuf);
  kp.onclick=function(){if(breit2())return;rsAuf=!rsAuf;ik.hidden=!rsAuf;ke.innerHTML=rsAuf?"<i>▲</i><span>Zuklappen</span>":"<i>▼</i><span>Aufklappen</span>";ein.classList.toggle("zu",!rsAuf);kp.setAttribute("aria-expanded",rsAuf?"true":"false");post({o:"rszu",v:rsAuf?0:1},function(){})};
  ik.appendChild(el("p","mxbn-ehl","Worum geht es hier?"));
  ik.appendChild(el("p","mxbn-ehp","Manchmal wirkt die Wirklichkeit nicht ganz so, wie sie sollte: Ein Gegenstand liegt woanders, ein Ort ist plötzlich anders, ein Moment setzt kurz aus. Hier hältst du solche Momente fest, ohne sie erklären oder deuten zu müssen."));
  ik.appendChild(el("p","mxbn-ehl","Wozu das Ganze?"));
  ik.appendChild(el("p","mxbn-ehp","Wer solche Momente bemerkt, wird im Alltag wacher und kann luzid werden. Du erkennst, dass dein Erleben formbarer ist, als es scheint, und siehst mit der Zeit Muster: wann, wo und in welchem Zustand sie auftreten."));
  var s3=el("div","mxbn-ehs");[["1","Karte wählen","Tippe die, die zu deinem Erlebnis passt"],["2","Aufschreiben","Ein Satz genügt, dazu Datum und Uhrzeit"],["3","Muster erkennen","Im Überblick siehst du alle Einträge"]].forEach(function(q){var d=el("div","");d.appendChild(el("i","",q[0]));var sp=el("span","");sp.appendChild(el("b","",q[1]));sp.appendChild(document.createTextNode(q[2]));d.appendChild(sp);s3.appendChild(d)});ik.appendChild(s3);ein.classList.add("mxr");
  // Seit 1.484.0: kleiner Überblick über die vier Bereiche direkt in der lila Kachel (wie „Gerade am Steuer“ in Selbsterkenntnis)
  var m4=el("div","mxbn-m4"),seit=Math.floor(Date.now()/1000)-604800,w7={t:0,s:0,r:0,b:0};(ru.l||[]).forEach(function(x){if(x.ts>=seit&&w7[x.a]!==undefined)w7[x.a]++});
  [["t","✨","Traumzeichen","#b8368c"],["s","🔀","Reality Switch","#0e8f9b"],["r","🧩","Realitätsbruch","#0e8f9b"],["b","⏳","Bewusstseinsbruch","#0e8f9b"]].forEach(function(q){var n=(ru.n||{})[q[0]]||0,t=btn("mxbn-m4k","");t.style.setProperty("--c",q[3]);t.appendChild(el("i","",q[1]));t.appendChild(el("b","",q[2]));t.appendChild(el("small","",w7[q[0]]+" in 7 Tagen · "+n+" gesamt"));t.onclick=function(){if(q[0]==="t")sprung("t");else sprung("s",q[0])};m4.appendChild(t)});
  ein.appendChild(m4);P.classList.add("sl");LK.appendChild(ein);
  var g=el("div","mxbn-bg4"),bk=function(c,kat,bg,ti,sub,fn){var t=btn("mxbn-bk bg-"+bg,""),n=(ru.n||{})[bg]||0;t.style.setProperty("--c",c);t.appendChild(el("em","",kat));t.appendChild(el("span",""));t.appendChild(el("b","",ti));t.appendChild(el("small","",sub));var bn=el("small","mxbn-bkn"+(n?"":" leer"));bn.appendChild(el("label","","Einträge insgesamt"));bn.appendChild(el("b","",String(n)));t.appendChild(bn);t.onclick=fn;g.appendChild(t)};
  bk("#b8368c","✨ Luzid im Alltag","t","Traumzeichen","Wenn dir etwas Ungewöhnliches auffällt, wie im Traum.",function(){sprung("t")});
  var su={s:"Wenn ein Ort, eine Szene oder ein Mensch plötzlich anders ist.",r:"Wenn ein Gegenstand oder Detail nicht ins Bild passt.",b:"Wenn dein Erleben kurz abreißt oder eine Lücke bleibt."};(C.arten||[]).forEach(function(a){bk("#0e8f9b","🔀 Reality Switch",a.k,a.n,su[a.k]||"",function(){sprung("s",a.k)})});
  var hb=0;RK.appendChild(g);P.appendChild(LK);P.appendChild(RK);
  var uw=el("div","mxbn-uw mxbn-rh mxbn-ueb"),ub=el("div","mxbn-ubar","Im Überblick"),ug=el("div","mxbn-ug"),tot=0;["t","s","r","b"].forEach(function(k){tot+=(ru.n||{})[k]||0});
  var ut=function(ic,ti,su,fn,href,bg){var t=href?el("a","mxbn-ut"):btn("mxbn-ut","");if(href)t.href=href;if(bg){t.className+=" mxbn-pk bg-"+bg;t.appendChild(el("span","mxbn-pi"))}t.appendChild(el("i","",ic));t.appendChild(el("b","",ti));t.appendChild(el("small","",su));if(fn)t.onclick=fn;ug.appendChild(t)};
  ut("🗂️","Nach Bereich","Alle Einträge",function(){rsListe(ru,NM,IK,"alle")});
  if(C.wzs)ut("🧰","Werkzeuge","Zum Festhalten",function(){wzBlatt("🧰 Werkzeuge: Reality Switch",C.wzs,"#0e8f9b")});
  var uf=window.mxfnEk?window.mxfnEk("matrix","#e8913a","rd"):null;if(uf){var kz0=uf.querySelector(".kz"),sm0=uf.querySelector(".tx small"),n0=kz0?parseInt(kz0.textContent,10):NaN;if(sm0&&!isNaN(n0)){sm0.textContent="Deine Auswertung";if(kz0)kz0.style.display="none"}ug.insertBefore(uf,ug.firstChild)}if(ug.children.length===3)ug.className+=" n3";
  uw.style.setProperty("--rc","#e8913a");uw.appendChild(ub);uw.appendChild(ug);P.appendChild(uw)};
 var rsListe=function(ru,NM,IK,modus){var ga=modus==="alle",B=blattC("#e8913a",ga?"🗂️ Einträge nach Bereich":"📅 Letzte Einträge",ga?"Tippe einen Eintrag an, um alles zu lesen.":"Deine letzten 5 Einträge mit allen Angaben"),bd=B.bd,fl="",fy="",fm="",fw="",lb=el("div","mxbn-rl"),MN=["","Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
  var zeig=function(){lb.innerHTML="";var l=(ru.l||[]).filter(function(x){return (!fl||x.a===fl)&&(!fy||x.y===fy)&&(!fm||x.m===fm)&&(!fw||x.wk===fw)});if(!ga)l=l.slice(0,5);if(!l.length){lb.appendChild(el("p","mxbn-info",ga&&(fl||fy||fm||fw)?"Dazu gibt es keinen Eintrag.":"Noch keine Einträge. Tippe auf eine Karte, dann erscheint er hier."));return}
   var lm="";if(ga)lb.className="mxbn-rl ko";l.forEach(function(x){if(ga){var mk=x.y+"-"+x.m;if(mk!==lm){lm=mk;lb.appendChild(el("p","mxbn-mh",MN[+x.m]+" "+x.y))}}var w=el("div","mxbn-rw"),r=btn("mxbn-rz",""),tx=(x.w||x.t||"").replace(/\s+/g," "),de=el("div","mxbn-rd");if(tx.length>70)tx=tx.slice(0,70)+" …";if(ga){r.appendChild(el("i","ik",IK[x.a]));r.appendChild(el("span","zt",String(x.d||"").replace(/\.\d{4}$/,".")+(x.z?" "+x.z:"")));r.appendChild(el("b","",NM[x.a]+(tx?" · "+tx:"")))}else{r.appendChild(el("span","zt",x.d+(x.z?" · "+x.z+" Uhr":"")+(x.wo?" · "+x.wo:"")));r.appendChild(el("b","",IK[x.a]+" "+NM[x.a]))}
    de.hidden=ga;if(ga)de.appendChild(el("p","mxbn-rda",IK[x.a]+" "+NM[x.a]));if(x.w){de.appendChild(el("p","mxbn-rdl","Was war anders?"));de.appendChild(el("p","mxbn-rdt",x.w))}if(x.t){de.appendChild(el("p","mxbn-rdl",x.a==="t"?"Was war ungewöhnlich?":"Meine Notiz"));de.appendChild(el("p","mxbn-rdt",x.t))}if(!x.w&&!x.t)de.appendChild(el("p","mxbn-rdt","Ohne Notiz gespeichert."));
    if(x.id){var ak=el("div","mxbn-rak"),ae=btn("mxbn-rab","✏️ Ändern"),ad=btn("mxbn-rab","🗑️ Löschen");ae.onclick=function(){B.zu();sprung(x.a==="t"?"t":"s",x.a==="t"?null:x.a,x)};ad.onclick=function(){if(ad.getAttribute("data-s")!=="1"){ad.setAttribute("data-s","1");ad.textContent="Wirklich löschen?";return}ad.disabled=true;sav({o:"d",id:x.id},function(f){ad.disabled=false;if(!f){B.zu();zeichne()}})};ak.appendChild(ae);ak.appendChild(ad);de.appendChild(ak)}
    if(ga){r.onclick=function(){de.hidden=!de.hidden;r.classList.toggle("auf",!de.hidden)}}else{r.classList.add("auf");r.style.cursor="default"}w.appendChild(r);w.appendChild(de);lb.appendChild(w)})};
  if(ga){var ch=el("div","mxbn-ch");[["","Alle "+(ru.l||[]).length]].concat(["t","s","r","b"].map(function(k){return [k,IK[k]+" "+((ru.l||[]).filter(function(x){return x.a===k}).length)]})).forEach(function(q){var c=btn("mxbn-chip"+(q[0]===fl?" on":""),q[1]);if(q[0]){c.title=NM[q[0]];c.setAttribute("aria-label",NM[q[0]])}c.onclick=function(){fl=q[0];alle(ch,"button",function(y){y.classList.toggle("on",y===c)});zeig()};ch.appendChild(c)});bd.appendChild(ch);
   var sl=function(ph,werte,set){var se=el("select","mxbn-sel"),o0=el("option","",ph);o0.value="";se.appendChild(o0);werte.forEach(function(v){var o=el("option","",v[1]);o.value=v[0];se.appendChild(o)});se.onchange=function(){set(se.value);zeig()};return se},
    uni=function(f){var m={},a=[];(ru.l||[]).forEach(function(x){var k=f(x);if(k&&!m[k[0]]){m[k[0]]=1;a.push(k)}});return a},fg=el("div","mxbn-fg");
   fg.appendChild(sl("Alle Jahre",uni(function(x){return [x.y,x.y]}),function(v){fy=v}));fg.appendChild(sl("Alle Monate",uni(function(x){return [x.m,MN[+x.m]]}).sort(function(a,b){return a[0]-b[0]}),function(v){fm=v}));fg.appendChild(sl("Alle Wochen",uni(function(x){return [x.wk,"Woche "+(+x.wk.split("-")[1])+" · "+x.wk.split("-")[0]]}),function(v){fw=v}));bd.appendChild(fg)}
  bd.appendChild(lb);zeig();B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)};
 // Selbsterkenntnis (schlank): Kacheln, jede öffnet genau eine Karte darunter
 var sel=null,SSH=null;
 var bz=function(z,f,t,u){if(!z)return blattC(f,t,u);z.innerHTML="";var b=el("div",""),fo=el("div","mxbn-sf ein");z.appendChild(b);z.appendChild(fo);return {m:null,bd:b,fu:fo,zu:function(){},kt:null}};
 // seit 1.968.0: Einträge zum Nachlesen. Am Desktop Liste links und der gewählte Eintrag rechts, am Handy und in der App klappt der Eintrag unter seiner Zeile auf.
 var MNX=["","Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
 var liZwei=function(ziel,l,zeile,inhalt,leer){var zw=!!(window.matchMedia&&window.matchMedia("(min-width:900px)").matches),w=el("div","mxbn-lz"+(zw?" zw":"")),li=el("div","mxbn-lzl"),dt=el("div","mxbn-lzd"),akt=null;ziel.appendChild(w);w.appendChild(li);
  if(!l.length){li.appendChild(el("p","mxbn-info",leer));return}if(zw)w.appendChild(dt);
  l.forEach(function(x,i){var r=btn("mxbn-lzr",""),de=null,pf=el("span","mxbn-lzp",zw?"›":"▾");zeile(x,r);r.appendChild(pf);li.appendChild(r);
   r.onclick=function(){if(zw){if(akt)akt.classList.remove("on");akt=r;r.classList.add("on");dt.innerHTML="";inhalt(x,dt);return}
    if(de){if(de.parentNode)de.parentNode.removeChild(de);de=null;r.classList.remove("on");pf.textContent="▾";return}
    de=el("div","mxbn-lzd ein");inhalt(x,de);li.insertBefore(de,r.nextSibling);r.classList.add("on");pf.textContent="▴"};
   if(zw&&i===0)r.onclick()})};
 // Suche, Jahr, Monat (und weitere Auswahlen) in einer Zeile über der Liste; f: [Schlüssel, Name, Wert(x) -> [Wert, Text], Sortierung]
 var lzSicht=function(ziel,L,o){var q="",F={},SE={},fi=el("div","mxbn-lzf"),ar=el("div",""),su=el("input","");su.type="search";su.placeholder="Suchen …";su.setAttribute("aria-label","Suchen");fi.appendChild(su);
  var fd=function(k){var d=null;(o.f||[]).forEach(function(y){if(y[0]===k)d=y});return d};
  (o.f||[]).forEach(function(d){var m={},a=[];L.forEach(function(x){var k=d[2](x);if(k&&k[0]!==""&&k[0]!==0&&!m[k[0]]){m[k[0]]=1;a.push(k)}});if(d[3])a.sort(d[3]);if(!a.length)return;
   var se=el("select","");se.setAttribute("aria-label",d[1]);var o0=document.createElement("option");o0.value="";o0.textContent=d[1];se.appendChild(o0);a.forEach(function(v){var op=document.createElement("option");op.value=v[0];op.textContent=v[1];se.appendChild(op)});
   se.onchange=function(){F[d[0]]=se.value;if(o.neu)o.neu(d[0],se.value);fuell()};SE[d[0]]=se;fi.appendChild(se)});
  var fuell=function(){ar.innerHTML="";var ql=q.toLowerCase(),tr=L.filter(function(x){for(var k in F){if(F.hasOwnProperty(k)&&F[k]){var d=fd(k),v=d?d[2](x):null;if(!v||String(v[0])!==String(F[k]))return false}}return !ql||o.such(x).toLowerCase().indexOf(ql)>-1});
   if(L.length&&!tr.length){ar.appendChild(el("p","mxbn-info","Dazu gibt es keinen Eintrag."));return}
   liZwei(ar,tr.slice(0,300),o.zeile,o.inhalt,o.leer);if(tr.length>300)ar.appendChild(el("p","mxbn-info","Hier stehen die neuesten 300. Mit Jahr und Monat findest du ältere."))};
  su.oninput=function(){q=su.value;fuell()};if(L.length){fi.classList.add("n"+fi.children.length);ziel.appendChild(fi)}ziel.appendChild(ar);fuell();
  return {setze:function(k,v){F[k]=v;if(SE[k])SE[k].value=v;fuell()}}};
 // Zeilen im Detail: Überschrift und Text untereinander
 var lzDl=function(){var dl=el("div","mxbn-wsdl");return {dl:dl,z:function(t,v){if(!v)return;var d=el("div","");d.appendChild(el("b","",t));d.appendChild(el("span","",v));dl.appendChild(d)}}};
 // holt die Listen frisch vom Server (z. B. nach einem Schnelleintrag) und zeichnet nur neu, wenn sich etwas geändert hat
 var lisFrisch=function(k,mal,noch){var sig=function(){return JSON.stringify(k==="gs"?C.gsl||[]:(k==="tr"?C.tl||[]:((J.ws||{}).l||[])))},vor=sig();post({o:"lis"},function(er){if(!er&&noch()&&sig()!==vor)mal()})};
 // „Löschen“ unter einem Eintrag: erster Tipp fragt nach, zweiter löscht (seit 1.1014.0)
 var lzWeg=function(ziel,p,danach){var fu=el("div",""),b=btn("mxbn-rot","Löschen");fu.style.marginTop="12px";b.onclick=function(){if(b.getAttribute("data-s")!=="1"){b.setAttribute("data-s","1");b.textContent="Wirklich löschen?";return}b.disabled=true;sav(p,function(f){if(f){b.disabled=false;return}danach()},1)};fu.appendChild(b);ziel.appendChild(fu)};
 // Meine Trigger (seit 1.968.0): jeder festgehaltene Trigger mit allen Angaben, auch ohne Aspekt
 var trListe=function(ziel){var ziel0=ziel,B=bz(ziel,"#d6336c","⚡ Meine Trigger","Alle Trigger, die du festgehalten hast"),bd=B.bd,L=C.tl||[];
  lzSicht(bd,L,{leer:"Noch kein Trigger. Unter „Neu festhalten“ hältst du den ersten fest.",such:function(x){return [x.was,x.a,x.re,x.da,x.wu,x.w,x.ob,x.d].join(" ")},
   f:[["y","Jahr",function(x){return [x.y,x.y]},function(a,b){return b[0]-a[0]}],["m","Monat",function(x){return [x.m,MNX[x.m]]},function(a,b){return a[0]-b[0]}],["wk","Woche",function(x){return x.wk?[x.wk,"Woche "+(+x.wk.split("-")[1])+" · "+x.wk.split("-")[0]]:null},function(a,b){return a[0]<b[0]?1:-1}]],
   zeile:function(x,r){var t=el("span","mxbn-lzt");t.appendChild(el("small","",x.d+(x.z?" · "+x.z+" Uhr":"")+(x.ob?" · "+ikon(x.ob)+" "+nm(x.ob):"")+(x.st?" · Stärke "+x.st:"")));t.appendChild(el("b","",x.was||x.a||"Trigger"));r.appendChild(t)},
   inhalt:function(x,ziel){var D=lzDl();D.z("Wann",x.d+(x.z?" · "+x.z+" Uhr":""));D.z("Was hat mich getriggert?",x.was);D.z("Auslöser",x.a);D.z("Wie stark war es?",x.st?x.st+" von 5":"");
    D.z("Welcher Aspekt kam?",x.ob?ikon(x.ob)+" "+nm(x.ob)+(x.w&&nm(x.w)!==nm(x.ob)?" ("+x.w+")":""):"");D.z("Wie habe ich reagiert?",x.re);D.z("Was lag darunter?",x.da);D.z("Wie hätte ich gern reagiert?",x.wu);ziel.appendChild(D.dl);if(x.tid)lzWeg(ziel,{o:"trweg",tid:x.tid},function(){zeichne();if(!ziel0){B.zu();trListe()}else if(document.body.contains(ziel0))trListe(ziel0)})}});
  if(!ziel){B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)}};
 var slListe=function(md,ziel){var l0=(J.su||[]).filter(function(x){return md==="tr"?!!x.tr:!x.tr}),B=bz(ziel,"#4f9a45",md==="tr"?"⚡ Meine Trigger":"🎭 Meine Aspekte","Filtere nach Jahr, Monat oder Woche. Tippe einen Eintrag an, um alles zu lesen."),bd=B.bd,fl="",fy="",fm="",fw="",lb=el("div","mxbn-rl"),dm=el("div","mxbn-dom"),MN=["","Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
  var dom=function(){dm.innerHTML="";if(md==="tr")return;var nw=new Date(),cy=nw.getFullYear(),cm=nw.getMonth()+1,mode,Y=0,M=0,lab,fi,vm=null;
   if(fw){mode="w";lab="Woche "+(+fw.split("-")[1])+" · "+fw.split("-")[0];fi=function(x){return x.wk===fw}}
   else if(fy&&!fm){mode="y";lab=String(fy);fi=function(x){return +x.y===+fy}}
   else{mode="m";Y=+fy||cy;M=+fm||cm;lab=MN[M]+" "+Y;fi=function(x){return +x.y===Y&&+x.m===M};var pm=M===1?12:M-1,py=M===1?Y-1:Y;vm=function(x){return +x.y===py&&+x.m===pm}}
   var cn=function(fn){var c={},ci={},t=0;l0.forEach(function(x){if(fn(x)){var q=x.ob||x.w;c[q]=(c[q]||0)+1;if(ist(x.w))ci[q]=(ci[q]||0)+1;t++}});return {c:c,ci:ci,t:t}},ak=cn(fi),vo=vm?cn(vm):null;
   dm.appendChild(el("p","mxbn-dml","📊 Wer dominiert? · "+lab));
   var ks=Object.keys(ak.c).sort(function(a,b){return ak.c[b]-ak.c[a]});
   if(!ks.length){dm.appendChild(el("p","mxbn-info","In diesem Zeitraum gibt es noch keine Einträge."));return}
   var t0=ks[0];dm.appendChild(el("p","mxbn-dmt","Am häufigsten am Steuer: "+ikon(t0)+" "+nm(t0)+" ("+ak.c[t0]+" von "+ak.t+" Einträgen, "+Math.round(ak.c[t0]*100/ak.t)+" %)"));
   var mx=ak.c[t0];ks.forEach(function(q,i){var n=ak.c[q],r=el("div","mxbn-dmr"+(i===0?" top":"")),bb=el("div","mxbn-dmb"),fu=el("i",""),tx=el("span","mxbn-dmq",ikon(q)+" "+nm(q)),z=el("span","mxbn-dmn",n+"× · "+Math.round(n*100/ak.t)+" %"+(ak.ci[q]?" · davon "+ak.ci[q]+"× integriert":""));
    fu.style.width=Math.max(4,Math.round(n*100/mx))+"%";bb.appendChild(fu);r.appendChild(tx);r.appendChild(bb);
    if(vo){var d=n-(vo.c[q]||0),ar=el("em",d>0?"up":(d<0?"dn":"gl"),d>0?"▲ +"+d:(d<0?"▼ "+d:"＝"));z.appendChild(document.createTextNode(" "));z.appendChild(ar)}
    r.appendChild(z);dm.appendChild(r)});
   if(vo)dm.appendChild(el("p","mxbn-dmh","Der Pfeil zeigt den Unterschied zum Vormonat in Einträgen."))};
  var zeig=function(){dom();lb.innerHTML="";var l=l0.filter(function(x){return (!fl||(fl==="tr"?x.tr:!!x.t))&&(!fy||x.y===fy)&&(!fm||x.m===fm)&&(!fw||x.wk===fw)});
   if(!l.length){lb.appendChild(el("p","mxbn-info",l0.length?"Dazu gibt es keinen Eintrag.":"Noch keine Einträge. Tippe bei „Am Steuer“ einen Aspekt an, dann erscheint er hier."));return}
   var zl=function(x,ziel){var w=el("div","mxbn-ez"),r=btn("mxbn-rz",""),de=el("div","mxbn-rd");r.appendChild(el("span","zt",x.d+" · "+x.z+" Uhr"));r.appendChild(el("b","",(x.tr?"⚡ ":"")+ikon(x.ob||x.w)+" "+zg(x)+(ist(x.w)?" ✦":"")));
    de.hidden=true;if(x.tr){de.appendChild(el("p","mxbn-rdl","Art"));de.appendChild(el("p","mxbn-rdt","Trigger"))}
    if(x.bl&&C.lu&&C.lu[x.bl]){de.appendChild(el("p","mxbn-rdl","Bemerkt"));de.appendChild(el("p","mxbn-rdt",C.lu[x.bl]))}
    if(x.t){de.appendChild(el("p","mxbn-rdl","Meine Notiz"));de.appendChild(el("p","mxbn-rdt",x.t))}
    if(!x.t&&!x.bl&&!x.tr)de.appendChild(el("p","mxbn-rdt","Ohne Notiz gespeichert."));
    r.onclick=function(){de.hidden=!de.hidden;r.classList.toggle("auf",!de.hidden);w.classList.toggle("voll",!de.hidden)};w.appendChild(r);w.appendChild(de);ziel.appendChild(w)};
   // seit 1.544.0: nach Monat gruppiert (aktueller Monat offen), darin je Tag eine Zeile
   var mg=[],mi={},ofen=!!(fy||fm||fw);l.forEach(function(x){var k=x.y+"-"+x.m;if(!mi[k]){mi[k]={y:x.y,m:x.m,t:[]};mg.push(mi[k])}mi[k].t.push(x)});
   var zahl=function(n){return n+(n===1?" Eintrag":" Einträge")},sym=function(arr){var cn={};arr.forEach(function(x){var q=x.ob||x.w;cn[q]=(cn[q]||0)+1});return Object.keys(cn).sort(function(a,b){return cn[b]-cn[a]}).slice(0,5).map(function(q){return [q,cn[q]]})};
   mg.forEach(function(g,gi){var ma=el("div","mxbn-mg"),kb=btn("mxbn-mk",""),bo=el("div","mxbn-mgb"),offen=gi===0||ofen;bo.hidden=!offen;
    kb.appendChild(el("b","",(MN[+g.m]||"")+" "+g.y));kb.appendChild(el("small","",zahl(g.t.length)));kb.appendChild(el("span","mxbn-mp",offen?"▴":"▾"));var ic=el("span","mxbn-mi");sym(g.t).forEach(function(q){ic.appendChild(el("em","",ikon(q[0])+" "+kurz(q[0])+" · "+q[1]+"×"))});kb.appendChild(ic);
    kb.onclick=function(){bo.hidden=!bo.hidden;kb.querySelector(".mxbn-mp").textContent=bo.hidden?"▾":"▴"};
    g.t.forEach(function(x){zl(x,bo)});
    ma.appendChild(kb);ma.appendChild(bo);lb.appendChild(ma)})};
  var ch=el("div","mxbn-ch");[["","Alle"],["no","📝 Mit Notiz"]].forEach(function(q){var c=btn("mxbn-chip"+(q[0]===fl?" on":""),q[1]);c.onclick=function(){fl=q[0];alle(ch,"button",function(y){y.classList.toggle("on",y===c)});zeig()};ch.appendChild(c)});bd.appendChild(ch);
  var sl=function(ph,werte,set){var se=el("select","mxbn-sel"),o0=el("option","",ph);o0.value="";se.appendChild(o0);werte.forEach(function(v){var o=el("option","",v[1]);o.value=v[0];se.appendChild(o)});se.onchange=function(){set(se.value);zeig()};return se},
   uni=function(f){var m={},a=[];l0.forEach(function(x){var k=f(x);if(k&&!m[k[0]]){m[k[0]]=1;a.push(k)}});return a},fg=el("div","mxbn-fg");
  fg.appendChild(sl("Jahr",uni(function(x){return [x.y,x.y]}),function(v){fy=v}));fg.appendChild(sl("Monat",uni(function(x){return [x.m,MN[+x.m]]}).sort(function(a,b){return a[0]-b[0]}),function(v){fm=v}));fg.appendChild(sl("Woche",uni(function(x){return [x.wk,"Woche "+(+x.wk.split("-")[1])+" · "+x.wk.split("-")[0]]}),function(v){fw=v}));bd.appendChild(fg);
  bd.appendChild(dm);bd.appendChild(lb);zeig();if(!ziel){B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)}};
 var gsUeb=function(gl,ziel){var B=bz(ziel,"#0e9aa7","💭 Glaubenssätze","Positiv, negativ und noch nicht zugeordnet"),bd=B.bd,ART={pos:"➕ Positiv",neg:"➖ Negativ",off:"❔ Nicht zugeordnet"},art=function(x){return x[0]==="pos"||x[0]==="neg"?x[0]:"off"},WP={ja:"Ja, immer",teils:"Manchmal",nein:"Nein"},cur="",kb={},S=null;
  // seit 1.968.0: die Liste steht sofort da; die drei Zähler oben filtern nach der Art, Art und Thema auch per Auswahl
  var kz=el("div","mxbn-lzk"),marke=function(){Object.keys(kb).forEach(function(k){kb[k].classList.toggle("on",k===cur)})};
  ["pos","neg","off"].forEach(function(a){var n=gl.filter(function(x){return art(x)===a}).length,b=btn("mxbn-lzkb","");b.appendChild(el("b","",String(n)));b.appendChild(el("small","",ART[a].slice(2)));b.onclick=function(){cur=cur===a?"":a;marke();if(S)S.setze("a",cur)};kb[a]=b;kz.appendChild(b)});
  if(gl.length)bd.appendChild(kz);
  S=lzSicht(bd,gl,{leer:"Noch kein Glaubenssatz. Unter „Neu festhalten“ hältst du den ersten fest.",such:function(x){return [x[1],x[2],x[4],x[9],x[10],x[11],x[6]].join(" ")},neu:function(k,v){if(k==="a"){cur=v;marke()}},
   f:[["y","Jahr",function(x){return x[7]?[x[7],x[7]]:null},function(a,b){return b[0]-a[0]}],["m","Monat",function(x){return x[8]?[x[8],MNX[x[8]]]:null},function(a,b){return a[0]-b[0]}],["a","Art",function(x){var a=art(x);return [a,ART[a]]},function(a,b){return ["pos","neg","off"].indexOf(a[0])-["pos","neg","off"].indexOf(b[0])}],["th","Thema",function(x){var t=x[2]||"Sonstiges";return [t,t]},function(a,b){return a[1].localeCompare(b[1])}]],
   zeile:function(x,r){var t=el("span","mxbn-lzt");t.appendChild(el("small","",(x[6]?x[6]+" · ":"")+ART[art(x)].slice(2)+" · "+(x[2]||"Sonstiges")));t.appendChild(el("b","","„"+x[1]+"“"));r.appendChild(t)},
   inhalt:function(x,ziel){var D=lzDl();D.z("Der Satz","„"+x[1]+"“");D.z("Art",ART[art(x)]);D.z("Thema",x[2]||"Sonstiges");D.z("Welcher Aspekt glaubt ihn?",x[10]?ikon(x[10])+" "+nm(x[10])+(x[9]&&nm(x[9])!==nm(x[10])?" ("+x[9]+")":""):"");D.z("Woher kommt er?",x[11]);
    D.z("Wie fest glaubst du ihn?",x[3]?x[3]+" von 5":"");D.z("Ist er wirklich wahr?",WP[x[12]]||"");D.z("Dein neuer, hilfreicher Satz",x[4]?"„"+x[4]+"“":"");D.z("Festgehalten am",x[6]);ziel.appendChild(D.dl);
    if(art(x)==="off"&&x[5]){ziel.appendChild(el("p","mxbn-lb","Jetzt zuordnen"));var rw=el("div","mxbn-g2");[["pos","➕ Positiv"],["neg","➖ Negativ"]].forEach(function(a){var b=btn("mxbn-opt",a[1]);b.onclick=function(){b.disabled=true;sav({o:"gspol",id:x[5],pol:a[0]},function(f){if(f){b.disabled=false;return}x[0]=a[0];zeichne();if(ziel0&&document.body.contains(ziel0))gsUeb(C.gsl||[],ziel0)})};rw.appendChild(b)});ziel.appendChild(rw)}
    if(x[5])lzWeg(ziel,{o:"gsweg",id:x[5]},function(){zeichne();if(!ziel0){B.zu();gsUeb(C.gsl||[])}else if(document.body.contains(ziel0))gsUeb(C.gsl||[],ziel0)})}});
  var ziel0=ziel;if(!ziel){B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)}};
 var ddSperre=function(){var B=blattC("#d9a21b","🧭 Deep Dive","Öffnet am 27. November"),bd=B.bd;B.fu.className="mxbn-sf ein";bd.appendChild(el("p","mxbn-frage","Bald ist es so weit"));bd.appendChild(el("p","mxbn-info","Drei geführte Gespräche in die Tiefe: Trigger verarbeiten, die zwei Seiten und die Angst dahinter, alle Glaubenssätze finden. Am 27. November öffnet sich Deep Dive."));
  if(C.ddadm){var ob=btn("mxbn-pr","Jetzt für alle öffnen");ob.onclick=function(){ob.disabled=true;sav({o:"ddfrei",v:1},function(f){ob.disabled=false;if(f)return;C.dd=C.ddmx?1:0;C.ddz=0;B.zu();zeichne()})};B.fu.appendChild(ob);if(C.ddmx){var an=btn("mxbn-gh","Für mich ansehen");an.onclick=function(){B.zu();ddBlatt()};B.fu.insertBefore(an,ob)}}
  else{var zb=btn("mxbn-pr","Alles klar");zb.onclick=B.zu;B.fu.appendChild(zb)}};
 // Nachprüfung der Deep-Dive-Funde (seit 1.734.0): nach 14 und 28 Tagen, dazu der Wochen-Check der Vereinbarung
 var npKarten=function(ct,nach){var N=C.np||{l:[]};ct.innerHTML="";if(!(N.l||[]).length){ct.appendChild(el("p","mxbn-info","✓ Gerade ist nichts fällig. Die nächste Nachprüfung meldet sich von selbst."));return}
  N.l.forEach(function(f){var k=el("div","mxbn-wlk"),w=f.t==="w",ti=w?"📜 Hat er sich gehalten?":"🔁 Hält es? Nachprüfung nach "+f.tage+" Tagen";k.appendChild(el("b","",ti));
   k.appendChild(el("p","",(f.asp?f.asp+" · ":"")+(f.tr||f.gl||"Dein Deep Dive")));if(f.vb)k.appendChild(el("p","","Eure Vereinbarung: „"+f.vb+"“"));
   var sb=null,sv=null,je=el("p","mxbn-info");
   if(!w){var o0=function(sel,t){var o=document.createElement("option");o.value="";o.textContent=t;sel.appendChild(o)};sb=el("select","mxbn-sel");o0(sb,"Wie stark belastet es dich heute? (0 bis 10)");for(var i=0;i<=10;i++){var o=document.createElement("option");o.value=String(i);o.textContent=i+(i===0?" · gar nicht":(i===10?" · extrem":""));sb.appendChild(o)}k.appendChild(sb);if(f.sn)k.appendChild(el("small","","Direkt nach dem Deep Dive: "+f.sn+" von 10"))}
   if(w||f.vb){sv=el("select","mxbn-sel");var p0=document.createElement("option");p0.value="";p0.textContent=w?"Hat er sich an die Vereinbarung gehalten?":"Hat er sich an die Vereinbarung gehalten? (freiwillig)";sv.appendChild(p0);(N.v||[]).forEach(function(x){var o=document.createElement("option");o.value=x[0];o.textContent=x[1]+" – "+x[2];sv.appendChild(o)});k.appendChild(sv)}
   k.appendChild(je);var go=btn("mxbn-pr","Speichern");go.onclick=function(){go.disabled=true;je.textContent="";var fd=new FormData();fd.append("action","mxnp");fd.append("n",N.n);fd.append("id",f.id);fd.append("b",sb?sb.value:"");fd.append("v",sv?sv.value:"");
    fetch(C.u,{method:"POST",credentials:"same-origin",body:fd}).then(function(r){return r.json()}).then(function(j){go.disabled=false;if(!j||!j.success){je.textContent=(j&&j.data)||"Das hat nicht geklappt.";return}N.l=j.data.l||[];npKarten(ct,nach);if(nach)nach(N.l.length)}).catch(function(){go.disabled=false;je.textContent="Keine Verbindung. Bitte versuche es gleich noch einmal."})};k.appendChild(go);ct.appendChild(k)})};
 var npBlatt=function(){var B=blattC("#4f9a45","🔁 Nachprüfung","Hält, was du im Deep Dive verändert hast?"),bd=B.bd,ct=el("div","");bd.appendChild(el("p","mxbn-erkl","Nach 14 und 28 Tagen schaust du kurz nach: Wie stark belastet dich das Thema heute, und hat sich der Aspekt an eure Vereinbarung gehalten? So siehst du, was wirklich hält."));bd.appendChild(ct);npKarten(ct);B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)};
 var ddBlatt=function(){var B=blattC("#4f9a45","🧭 Deep Dive","Geführt in die Tiefe"),bd=B.bd;[["💭","Glaubenssätze ändern","Alle Sätze finden und neu formulieren",3],["⚡","Trigger integrieren","Trigger verarbeiten und loslassen",1],["🎭","Aspekte bekannt machen und integrieren","Die zwei Seiten und die Angst dahinter",2]].forEach(function(a){var l=el("a","mxbn-gh");l.href=DDU+"&dd="+a[3];l.style.cssText="display:block;margin:8px 0;text-align:left;text-decoration:none";l.appendChild(el("b","",a[0]+" "+a[1]));l.appendChild(el("small","",a[2])).style.display="block";bd.appendChild(l)});
  if((C.np&&C.np.l||[]).length){var nc=el("div","");bd.insertBefore(nc,bd.firstChild);npKarten(nc)}B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Schließen");f.onclick=B.zu;B.fu.appendChild(f)};
 // Experiment-Karte (seit 1.735.0): einen Glaubenssatz im Alltag prüfen, mit WOOP-Plan und Auswertung
 var exAlle=function(ziel){var X=C.ex||{l:[],w:[],p:[]};ziel.innerHTML="";
  var sende=function(f,cb){var fd=new FormData();fd.append("action","mxex");fd.append("n",X.n);for(var k in f)fd.append(k,f[k]);fetch(C.u,{method:"POST",credentials:"same-origin",body:fd}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){cb((j&&j.data)||"Das hat nicht geklappt.");return}X.l=j.data.l||[];X.f=j.data.f||0;cb("")}).catch(function(){cb("Keine Verbindung. Bitte versuche es gleich noch einmal.")})};
  var wahl=function(box,lab,opts,ph){box.appendChild(el("label","mxbn-lb",lab));var s=el("select","mxbn-sel"),o0=document.createElement("option");o0.value="";o0.textContent=ph;s.appendChild(o0);opts.forEach(function(x){var o=document.createElement("option");o.value=x[0];o.textContent=x[1]+(x[2]?" – "+x[2]:"");s.appendChild(o)});box.appendChild(s);return s};
  var feld=function(box,lab,ph){box.appendChild(el("label","mxbn-lb",lab));var t=el("textarea","mxbn-ta");t.rows=2;t.placeholder=ph||"";box.appendChild(t);return t};
  var form=function(){ziel.innerHTML="";var bx=el("div","mxbn-wlk"),F={};bx.appendChild(el("b","","🧪 Neues Experiment"));bx.appendChild(el("p","mxbn-erkl","Du prüfst einen Satz im Alltag, statt nur darüber nachzudenken. Erst sagst du voraus, was passiert, dann schaust du, was wirklich geschieht."));
   var gs=(C.gsl||[]).filter(function(g){return g[5]&&g[1]}).map(function(g){return [g[5],g[1].length>70?g[1].slice(0,69)+"…":g[1],""]});
   if(!gs.length){bx.appendChild(el("p","mxbn-info","Dafür brauchst du zuerst einen Glaubenssatz (zum Beispiel aus dem Deep Dive oder im Schnelleintrag)."));ziel.appendChild(bx);return}
   F.g=wahl(bx,"Welchen Glaubenssatz prüfst du?",gs,"Satz wählen …");F.ha=feld(bx,"Was probierst du aus? (ein kleiner Schritt)","Zum Beispiel: Ich sage heute Nein zu einer Bitte.");F.bf=feld(bx,"Was wird deiner Meinung nach dann passieren?","Zum Beispiel: Sie wird sauer und mag mich nicht mehr.");F.sv=wahl(bx,"Wie sicher bist du dir, dass das passiert?",X.p,"Auswählen …");
   bx.appendChild(el("p","mxbn-erkl","Dein Plan (WOOP): Wunsch, bestes Ergebnis, Hindernis und Wenn-dann."));F.wu=feld(bx,"Was wünschst du dir, und was wäre das beste Ergebnis?");F.hi=feld(bx,"Was könnte dich innerlich stoppen?","Zum Beispiel: Ich kriege Herzklopfen und gebe nach.");F.pl=feld(bx,"Wenn das Hindernis kommt, dann …","Wenn ich Herzklopfen spüre, dann atme ich einmal aus und sage meinen Satz.");F.wn=wahl(bx,"Wann probierst du es aus?",X.w,"Auswählen …");
   var je=el("p","mxbn-info");bx.appendChild(je);var go=btn("mxbn-pr","Experiment speichern");go.onclick=function(){go.disabled=true;je.textContent="";var gt="";(C.gsl||[]).forEach(function(g){if(g[5]===F.g.value)gt=g[1]});sende({o:"neu",gid:F.g.value,gt:gt,ha:F.ha.value,bf:F.bf.value,sv:F.sv.value,wu:F.wu.value,hi:F.hi.value,pl:F.pl.value,wann:F.wn.value},function(er){go.disabled=false;if(er){je.textContent=er;return}exAlle(ziel)})};bx.appendChild(go);
   var zu=btn("mxbn-gh","Abbrechen");zu.onclick=function(){exAlle(ziel)};bx.appendChild(zu);ziel.appendChild(bx)};
  var neu=btn("mxbn-pr","➕ Neues Experiment");neu.onclick=form;ziel.appendChild(neu);
  if(!(X.l||[]).length)ziel.appendChild(el("p","mxbn-info","Noch kein Experiment. Ein Glaubenssatz wird stärker oder schwächer, wenn du ihn im Alltag testest."));
  (X.l||[]).forEach(function(x){var k=el("div","mxbn-wlk");k.appendChild(el("b","",(x.ok?"✓ ":(x.fa?"⏰ ":"🧪 "))+"„"+x.gt+"“"));k.appendChild(el("p","","Ich probiere: "+x.ha));k.appendChild(el("p","","Ich erwarte: "+x.bf+" ("+x.sv+" % sicher)"));
   if(x.pl)k.appendChild(el("p","","Wenn-dann: "+x.pl));
   if(x.ok){k.appendChild(el("p","","Wirklich passiert: "+x.re));k.appendChild(el("p","mxbn-frage","Sicherheit: "+x.sv+" % → "+x.sn+" %"+(parseInt(x.sn,10)<parseInt(x.sv,10)?" · der Satz wackelt":"")));if(x.le)k.appendChild(el("p","","Erkenntnis: "+x.le))}
   else{k.appendChild(el("small","",(x.fa?"Jetzt dran (geplant "+x.d+")":"Geplant für "+x.d)));var je=el("p","mxbn-info"),bx=el("div",""),an=btn("mxbn-pr","Auswerten");
    an.onclick=function(){an.style.display="none";var f2={};f2.re=feld(bx,"Was ist wirklich passiert?");f2.sn=wahl(bx,"Wie sicher bist du dir jetzt, dass es so kommt?",X.p,"Auswählen …");f2.le=feld(bx,"Was nimmst du daraus mit? (freiwillig)");var s2=btn("mxbn-pr","Speichern");s2.onclick=function(){s2.disabled=true;sende({o:"fertig",id:x.id,re:f2.re.value,sn:f2.sn.value,le:f2.le.value},function(er){s2.disabled=false;if(er){je.textContent=er;return}exAlle(ziel)})};bx.appendChild(s2)};
    var wg=btn("mxbn-gh","Löschen");wg.onclick=function(){if(!window.confirm("Dieses Experiment wirklich löschen?"))return;sende({o:"weg",id:x.id},function(er){if(er){je.textContent=er;return}exAlle(ziel)})};k.appendChild(bx);k.appendChild(je);k.appendChild(an);k.appendChild(wg)}
   ziel.appendChild(k)})};
 // Anfälligkeits-Wetter (seit 1.739.0): wann werde ich leichter getriggert? Nur aus den eigenen Daten.
 var awAlle=function(ziel){var A=C.aw||{};ziel.innerHTML="";var ik={ruhig:"☀️",empfindlich:"⛅",hoch:"🌧️",offen:"🌫️"},ti={ruhig:"Ruhig",empfindlich:"Empfindlich",hoch:"Hohe Anfälligkeit",offen:"Noch nicht genug Daten"};var st=A.stufe||"offen",k=el("div","mxbn-wlk");
  k.appendChild(el("b","","Heute: "+(ik[st]||"")+" "+(ti[st]||"")));
  if(st==="offen")k.appendChild(el("p","","Dafür braucht es etwa zwei Wochen Logbuch (Schlaf, Energie, Stimmung) und ein paar Trigger-Einträge. Bisher passende Tage: "+(A.tage||0)+"."));
  else if(st==="ruhig")k.appendChild(el("p","","Nichts in deinen eigenen Mustern deutet heute auf einen empfindlichen Tag hin."));
  else{k.appendChild(el("p","","Weil du "+(A.gruende||[]).join(" und ")+", wirst du erfahrungsgemäß leichter getriggert."));k.appendChild(el("p","","Das ist keine Vorhersage, sondern ein Hinweis: Plane heute etwas mehr Luft ein und achte darauf, wer gerade am Steuer ist."))}
  ziel.appendChild(k);
  var sb=el("div","mxbn-wlk");sb.appendChild(el("b","","🔬 Deine Mini-Studien"));
  if(!(A.studien||[]).length)sb.appendChild(el("p","","Noch kein klarer Zusammenhang gefunden. Je mehr du im Logbuch und bei den Triggern einträgst, desto genauer wird es."));
  (A.studien||[]).forEach(function(x){sb.appendChild(el("p","","• "+x.text+" ("+x.n+" Tage)"))});
  ziel.appendChild(sb)};
// Alles im Überblick (seit 1.544.1): eine Karte mit Reitern für alle Einträge
 var slAlles=function(st){var B=blattC("#4f9a45","📚 Alles im Überblick","Aspekte, Trigger, Glaubenssätze, Widerstände und Rad"),bd=B.bd,ct=el("div",""),ch=el("div","mxbn-ch mxbn-art"),cs=[],R=[["as","🎭 Aspekte"],["tr","⚡ Trigger"],["gs","💭 Glaubenssätze"],["ws","🛡️ Widerstände"],["rd","🎡 Rad der Aspekte"]];if((C.aw||{}).stufe)R.splice(4,0,["aw","🌦 Anfälligkeit"]);if((C.ex||{}).n)R.splice(4,0,["ex","🧪 Experimente"+(C.ex.f?" ("+C.ex.f+" fällig)":"")]);B.m.firstChild.classList.add("mxbn-alles");
  var akt="",zeig=function(k){akt=k;cs.forEach(function(c){c[1].classList.toggle("on",c[0]===k)});ct.innerHTML="";
   var lis={tr:function(){trListe(ct)},gs:function(){gsUeb(C.gsl||[],ct)},ws:function(){wsAlle(ct)}};if(lis[k]){lis[k]();lisFrisch(k,lis[k],function(){return akt===k&&document.body.contains(ct)});return}
   if(k==="as")slListe(k,ct);else if(k==="ex")exAlle(ct);else if(k==="aw")awAlle(ct);
   else{var ra=function(){ct.innerHTML="";var P0=P;P=ct;try{rad("w")}finally{P=P0}};if(RAD)ra();else{ct.appendChild(el("p","mxbn-lade","Lädt …"));post({o:"rad"},function(er){if(er){ct.innerHTML="";ct.appendChild(el("p","mxbn-info",er));return}ra()})}}};
  R.forEach(function(q){var c=btn("mxbn-chip",q[1]);c.onclick=function(){zeig(q[0])};cs.push([q[0],c]);ch.appendChild(c)});bd.appendChild(ch);bd.appendChild(ct);B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f);zeig(st||"as")};
 // Wie lange war ich weg? (seit 1.733.0): wie schnell kehre ich zu mir zurück, letzte 30 Tage gegen die 30 Tage davor
 var wlBlatt=function(){var B=blattC("#4f9a45","⏱️ Wie lange war ich weg?","Wie schnell kommst du nach einem Aspekt oder Trigger zu dir zurück?"),bd=B.bd,W=C.wl||{n:0,a:{},b:{}},L=C.wls||[],GW={s:1,m:2,h:3,t:4};
  bd.appendChild(el("p","mxbn-erkl","Bei einem Aspekt- oder Trigger-Eintrag wählst du, wie lange du „weg“ warst. Wichtig ist nicht, dass es nie passiert, sondern dass du immer schneller zurückkommst."));
  var sum=function(o){var n=0;L.forEach(function(x){n+=o[x[0]]||0});return n},mit=function(o){var n=sum(o),t=0;L.forEach(function(x){t+=(o[x[0]]||0)*(GW[x[0]]||1)});return n?t/n:0};
  var tab=function(t,o){var k=el("div","mxbn-wlk");k.appendChild(el("b","",t));var n=sum(o);if(!n){k.appendChild(el("p","","Noch keine Einträge."));return k}L.forEach(function(x){var z=o[x[0]]||0,r=el("div","mxbn-wlz"),b=el("i","");b.style.width=Math.round(100*z/n)+"%";r.appendChild(el("span","",x[1]));r.appendChild(b);r.appendChild(el("em","",String(z)));k.appendChild(r)});return k};
  var na=sum(W.a||{}),nb=sum(W.b||{}),tx;
  if(!W.n)tx="Noch keine Angaben. Wähle bei deinem nächsten Aspekt- oder Trigger-Eintrag aus, wie lange du weg warst.";
  else if(na<2||nb<2)tx="Sammle weiter: ab zwei Einträgen in beiden Zeiträumen zeige ich dir den Vergleich.";
  else{var d=mit(W.a)-mit(W.b);tx=d<-0.15?"✓ Du kommst schneller zu dir zurück als in den 30 Tagen davor.":(d>0.15?"Du warst zuletzt länger weg als davor. Das ist eine Information, kein Fehler: Was war in letzter Zeit anders?":"Deine Rückkehr-Zeit ist ungefähr gleich geblieben.")}
  bd.appendChild(el("p","mxbn-frage",tx));bd.appendChild(tab("Letzte 30 Tage",W.a||{}));bd.appendChild(tab("30 Tage davor",W.b||{}));B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)};
 var slUeb=function(){var uw=el("div","mxbn-uw mxbn-rh mxbn-ueb"),ub=el("div","mxbn-ubar","Im Überblick"),ug=el("div","mxbn-ug n6");
  var ut=function(ic,ti,su,fn,href,bg){var t=href?el("a","mxbn-ut"):btn("mxbn-ut","");if(href)t.href=href;if(bg){t.className+=" mxbn-pk bg-"+bg;t.appendChild(el("span","mxbn-pi"))}t.appendChild(el("i","",ic));t.appendChild(el("b","",ti));t.appendChild(el("small","",su));if(fn)t.onclick=fn;ug.appendChild(t);return t};
  var sA=(J.su||[]).filter(function(x){return !x.tr}).length,sT=(J.su||[]).length-sA;
  ut("📚","Alles im Überblick","Aspekte · Trigger · Glaubenssätze · Widerstände · Rad",function(){slAlles("as")});
  if(C.wza||(C.wia&&!C.mp))ut("📖","Wissen & Werkzeuge","Aspekte verstehen, Übungen für den Alltag",wwBlatt);
  // seit 1.544.0: Mein Fortschritt ist eine Kachel im Raster (4 × 2)
  var ft=null;if(window.mxfnHat&&window.mxfnAuf&&window.mxfnHat("selbst")){ft=ut("📈","Mein Fortschritt","Vom Mitspieler zum Beobachter",function(){window.mxfnAuf("selbst")});if(ft){ug.insertBefore(ft,ug.querySelector(".mxbn-dg"))}}
  var uz=ug.children.length;if(uz===4||uz===3||uz===8)ug.className="mxbn-ug n"+uz;uw.style.setProperty("--rc","#4f9a45");ub.style.background="#4f9a45";uw.appendChild(ub);var uf=(window.mxfnEk&&!ft)?window.mxfnEk("selbst","#4f9a45","rd"):null;if(uf)uw.appendChild(uf);uw.appendChild(ug);if(C.mp){var gesprWahl=function(){var B=blatt("🤝 Gespräch mit einem Aspekt","Wähle den Aspekt, mit dem du sprechen möchtest."),bd=B.bd,sl=el("select","mxbn-sel"),o0=document.createElement("option");o0.value="";o0.textContent="Aspekt wählen …";sl.appendChild(o0);(C.top||[]).concat(C.rest||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=ikon(x)+" "+nm(x);sl.appendChild(o)});bd.appendChild(el("p","mxbn-erkl","Für den Aspekt, der gerade querschießt oder dich blockiert. Du sprichst mit ihm, hältst seine Antworten fest und übernimmst danach die Führung."));bd.appendChild(sl);B.fu.className="mxbn-sf ein";var go=btn("mxbn-pr","Gespräch beginnen");go.onclick=function(){if(!sl.value){sl.focus();return}B.zu();faden({w:sl.value},["gespr"])};B.fu.appendChild(go)};var mw=el("div","mxbn-uw mxbn-rh mxbn-ueb mxbn-mpx"),mg=el("div","mxbn-ug mxbn-mpg"),mt=function(ic,ti,su,fn,href){var t=href?el("a","mxbn-ut"):btn("mxbn-ut","");if(href)t.href=href;t.appendChild(el("i","",ic));t.appendChild(el("b","",ti));t.appendChild(el("small","",su));if(fn)t.onclick=fn;mg.appendChild(t)};mt("🤝","Gespräch mit einem Aspekt","Mit ihm sprechen, die Führung übernehmen",gesprWahl);if(C.dd)mt("🧭","Deep Dive","Trigger, zwei Seiten, Glaubenssätze",null,DDU);if(C.dd&&(C.np&&C.np.l||[]).length)mt("🔁","Nachprüfung",C.np.l.length+" fällig: Hält es?",npBlatt);mw.appendChild(el("div","mxbn-ubar","Vertiefung im Mentor Portal"));mw.appendChild(mg);P.appendChild(mw)}P.appendChild(uw)};
 // Verlauf des Tages: wer war wann am Steuer (immer ganz oben auf der Seite sichtbar)
 var tagesBalken=function(){var st=J.start,e=J.e||[],pk=[];if(st)pk.push({w:st.w,ob:st.ob||st.w,ts:st.ts,z:st.z});e.forEach(function(x){pk.push(x)});if(!pk.length)return null;pk.sort(function(a,b){return a.ts-b.ts});
  var k=el("div","mxbn-vbk"),h=el("p","mxbn-vbt","Wer war heute am Steuer?"),now=J.now||Math.floor(Date.now()/1000),von=pk[0].ts,bis=Math.max(now,von+3600),bar=el("div","mxbn-bar"),lg=el("div","mxbn-leg"),ges={};
  k.appendChild(h);pk.forEach(function(x,i){var en=i+1<pk.length?pk[i+1].ts:bis,sp=el("i","");sp.style.background=farbe(x.ob||x.w);if(beob(x.ob||x.w))sp.className="bo";sp.style.flex=Math.max(en-x.ts,1)+" 1 0";sp.title=zg(x);bar.appendChild(sp);var kk=x.ob||x.w;if(!ges[kk]&&!beob(kk)){ges[kk]=1;var l=el("span",""),d=el("i","");d.style.background=farbe(kk);l.appendChild(d);l.appendChild(document.createTextNode(kurz(kk)));lg.appendChild(l)}});
  h.appendChild(el("small","",(pk[0].z||"")+" Uhr bis jetzt"));var bl=beobLinie(pk,bis);lg.appendChild(bl.t);k.appendChild(bl.l);k.appendChild(bar);k.appendChild(lg);return k};
  // Widerstände (seit 1.520.0): festhalten, geführt auflösen, Muster und Verlauf. Farbe Schieferblau.
  var WSC="#51688f",wsVerl=0,wsSu="",wsJ="",wsM="";
  var wsText=function(x){var g=x.g==="gefuehl"&&x.gf?"Gefühl: "+x.gf:((C.wsg||{})[x.g]||"");return g+(x.tx?(g?" · ":"")+x.tx:"")};
  var wsForm=function(k){var f=(C.wsf||{})[k];return f?f[0]:""};
  var wsStand=function(x){return x.st?((C.wss||{})[x.st]||""):"Offen"};
  var wsLos=function(x){
   // Jeder Schritt hat Sätze zum innerlich Sagen: Schritt 1 und 5 wörtlich aus der Lektion, Schritt 2 bis 4 fest vorgegeben (seit 1.521.1), je Satz eine Zeile
   var S=[["Bewusst machen","Sag dir innerlich:","Da ist ein Widerstand. Ich nehme ihn bewusst wahr.","Allein das nimmt ihm die erste gebundene Energie."],
    ["Fühlen","Fühle den Widerstand, so tief es heute geht. Du musst nichts verändern. Sag dir innerlich:","Ich fühle den Widerstand.\nEs ist mein Widerstand.\nIch fühle das Gefühl des Widerstands.\nMein Widerstand darf da sein.","Lass alles hochkommen und da sein, wie es ist. Bewerte es nicht. Bleib neutraler Beobachter und identifiziere dich nicht."],
    ["Verantwortung übernehmen","Übernimm die Verantwortung dafür. Sag dir innerlich:","Ich erkenne mich als Schöpfer des Widerstands.\nIch erkenne mich als Schöpfer dieses Gefühls.\nIch erkenne mich als Schöpfer, der dies erschaffen hat, um etwas zu lernen.\nIch übernehme die Verantwortung für diesen Widerstand und dieses Gefühl.","Mach dir klar, dass du dich selbst, bewusst oder unbewusst, in diese Situation oder dieses Gefühl gebracht hast."],
    ["Loslassen","Während du wahrnimmst, fühlst und die Verantwortung trägst, beginnt der Widerstand sich zu lösen. Sag dir innerlich:","Ich darf endlich loslassen.\nIch lasse den Widerstand los.\nIch entscheide mich für eine neue Realität.\nIch lasse den Widerstand frei.","Spüre, wie das Gefühl leichter wird und zu fließen beginnt. Lass es zu, lass los, entspanne dich und vertraue darauf, dass alles gut und richtig ist, wie es ist."],
    ["Herzöffnung","Setze die Absicht:","Mein Herz ist JETZT ganz offen und weit.","Lass die gelöste Energie, gesehen oder gefühlt, in dein offenes Herz fließen. Dort wird sie zu neutraler, reiner Energie."]];
   var B=blattC(WSC,"🕊️ Widerstand auflösen",wsText(x)),bd=B.bd,i=0;
   var zeig=function(){bd.innerHTML="";B.fu.innerHTML="";bd.scrollTop=0;
    var pk=el("div","mxbn-wsd");for(var k=0;k<=S.length;k++)pk.appendChild(el("i",k<=i?"an":""));bd.appendChild(pk);
    if(i<S.length){var q=S[i];bd.appendChild(el("p","mxbn-wsn","Schritt "+(i+1)+" von "+S.length));bd.appendChild(el("p","mxbn-wst",q[0]));bd.appendChild(el("p","mxbn-wsp",q[1]));if(q[2]){var qq=el("p","mxbn-wsq");("„"+q[2]+"“").split("\n").forEach(function(z){qq.appendChild(el("span","",z))});bd.appendChild(qq)}bd.appendChild(el("p","mxbn-wsp",q[3]));
     B.fu.className="mxbn-sf";var zb=btn("mxbn-wsk",i?"Zurück":"Später"),wb=btn("mxbn-pr","Weiter");zb.onclick=function(){if(!i){B.zu();return}i--;zeig()};wb.onclick=function(){i++;zeig()};B.fu.appendChild(zb);B.fu.appendChild(wb);return}
    bd.appendChild(el("p","mxbn-wsn","Zum Schluss"));bd.appendChild(el("p","mxbn-wst","Wie fühlt es sich jetzt an?"));bd.appendChild(el("p","mxbn-wsp","Jede Antwort ist richtig. Ein Widerstand darf sich auch in mehreren Anläufen lösen, jedes Mal ein Stück mehr."));
    var og=el("div","mxbn-wsog");[["fest","Noch fest"],["leichter","Leichter"],["geloest","Aufgelöst"]].forEach(function(o){var b=btn("mxbn-wso",o[1]);b.onclick=function(){alle(og,"button",function(y){y.disabled=true});sav({o:"wslos",id:x.id,st:o[0]},function(er){if(er){alle(og,"button",function(y){y.disabled=false});return}B.zu();zeichne()})};og.appendChild(b)});bd.appendChild(og);
    B.fu.className="mxbn-sf ein";var z2=btn("mxbn-wsk","Zurück");z2.onclick=function(){i--;zeig()};B.fu.appendChild(z2)};
   zeig()};
  var wsNeu=function(vor){vor=vor&&typeof vor.g==="string"?vor:null; // vor: Vorbelegung, wenn man vom Trigger kommt
   var B=blattC(WSC,"🛡️ Widerstand festhalten","Wogegen wehrt sich gerade etwas in dir?"),bd=B.bd,er=el("p","mxbn-je","");er.hidden=true;
   var sl=function(ph){var s=el("select","mxbn-sel"),o=document.createElement("option");o.value="";o.textContent=ph;s.appendChild(o);return s},op=function(s,v,t){var o=document.createElement("option");o.value=v;o.textContent=t;s.appendChild(o)};
   bd.appendChild(el("p","mxbn-lb","Wogegen?"));var sg=sl("Bitte wählen …"),k;for(k in C.wsg||{})op(sg,k,C.wsg[k]);bd.appendChild(sg);
   var gw=el("div","");gw.hidden=true;gw.appendChild(el("p","mxbn-lb","Welches Gefühl?"));var sf={value:""};if(window.mxTipp){window.mxTipp(gw,{art:"gf",ein:1,sel:"",chg:function(v,cb){sf.value=v||"";cb(0)}})}else{sf=sl("Gefühl wählen …");(C.gfg||[]).forEach(function(g){var og=document.createElement("optgroup");og.label=g[0];g[1].forEach(function(w){op(og,w,w)});sf.appendChild(og)});gw.appendChild(sf)}bd.appendChild(gw);
   sg.onchange=function(){gw.hidden=sg.value!=="gefuehl"||(!window.mxTipp&&!(C.gfg||[]).length)};
   bd.appendChild(el("p","mxbn-lb","Worum geht es? (freiwillig)"));var tx=el("input","mxbn-in");tx.type="text";tx.maxLength=300;tx.placeholder="Ein paar Worte genügen";bd.appendChild(tx);
   bd.appendChild(el("p","mxbn-lb","Wie weiche ich aus?"));var sa=sl("Bitte wählen …");for(k in C.wsf||{})op(sa,k,C.wsf[k][0]);bd.appendChild(sa);var ae=el("p","mxbn-wse","");ae.hidden=true;bd.appendChild(ae);
   sa.onchange=function(){var f=(C.wsf||{})[sa.value];ae.textContent=f?f[1]:"";ae.hidden=!f};
   bd.appendChild(el("p","mxbn-lb","Welcher Aspekt wehrt sich? (freiwillig)"));var ss=sl("Aspekt wählen …");mitInt(C.std||[]).forEach(function(a){op(ss,a,opT(a))});bd.appendChild(ss);bd.appendChild(erkZ(ss));
   bd.appendChild(el("p","mxbn-lb","Welche Angst steckt dahinter? (freiwillig)"));var an=el("textarea","mxbn-ta");an.rows=2;an.maxLength=300;an.placeholder="Wovor schützt dich dieser Widerstand?";an.style.minHeight="64px";bd.appendChild(an);bd.appendChild(er);
   if(vor){sg.value=vor.g;tx.value=vor.tx||"";if(vor.as)ss.value=vor.as;an.value=vor.an||""}
   var los=function(auf,b1,b2){er.hidden=true;if(!sg.value){er.textContent="Bitte wähle aus, wogegen sich etwas in dir wehrt.";er.hidden=false;sg.focus();return}if(!sa.value){er.textContent="Bitte wähle aus, wie du ausweichst.";er.hidden=false;sa.focus();return}
    b1.disabled=b2.disabled=true;sav({o:"wsneu",g:sg.value,gf:sg.value==="gefuehl"?sf.value:"",tx:tx.value,aw:sa.value,as:ss.value,an:an.value},function(e2,d){if(e2){b1.disabled=b2.disabled=false;return}B.zu();zeichne();if(auf){var n=((J.ws||{}).l||[]).filter(function(y){return y.id===(d||{}).wsid})[0];if(n)wsLos(n)}})};
   B.fu.className="mxbn-sf";var b1=btn("mxbn-wsk","Nur festhalten"),b2=btn("mxbn-pr","Festhalten und auflösen");b1.onclick=function(){los(0,b1,b2)};b2.onclick=function(){los(1,b1,b2)};B.fu.appendChild(b1);B.fu.appendChild(b2)};
  var wsInhalt=function(x,ziel,zu){var D=lzDl();D.z("Wann",x.d+" · "+x.z+" Uhr");D.z("Wogegen",wsText(x));D.z("Wie ich ausweiche",wsForm(x.aw)?wsForm(x.aw)+(((C.wsf||{})[x.aw]||[])[1]?": "+C.wsf[x.aw][1]:""):"⚡ Schnelleintrag, noch ergänzen");D.z("Aspekt, der sich wehrt",x.as?ikon(x.as)+" "+nm(x.as):"");D.z("Die Angst dahinter",x.an);D.z("Stand",x.st==="geloest"?"✓ Aufgelöst":wsStand(x));ziel.appendChild(D.dl);
   var fu=el("div","mxbn-g2"),lb=btn("mxbn-wsk","Löschen"),ab=btn("mxbn-pr",x.st?"Noch einmal auflösen":"Auflösen");fu.style.marginTop="12px";
   lb.onclick=function(){if(!window.confirm("Diesen Widerstand wirklich löschen?"))return;lb.disabled=true;sav({o:"wsweg",id:x.id},function(er){if(er){lb.disabled=false;return}if(zu)zu(1);else zeichne()})};ab.onclick=function(){if(zu)zu(0);wsLos(x)};fu.appendChild(lb);fu.appendChild(ab);ziel.appendChild(fu)};
  var wsDetail=function(x){var B=blattC(WSC,"🛡️ Widerstand",x.d+" · "+x.z);wsInhalt(x,B.bd,function(neu){B.zu();if(neu)zeichne()})};
  var wsZeile=function(x,mitDatum){var r=btn("mxbn-wsr",""),t=el("span","");t.appendChild(el("b","",wsText(x)));t.appendChild(el("small","",(mitDatum?x.d+" · ":"")+(wsForm(x.aw)||"⚡ Schnelleintrag, noch ergänzen")+(x.as?" · "+kurz(x.as):"")));r.appendChild(t);// seit 1.521.2: oben („Noch nicht aufgelöst“) führt der Tipp ins Auflösen; im Verlauf steht nur der Stand und der Tipp öffnet die Details
   var em=el("em",x.st==="geloest"?"ok":"");if(mitDatum){em.classList.add("vl");em.appendChild(el("span","",x.st==="geloest"?"✓ Aufgelöst":wsStand(x)));em.appendChild(el("small","","Details ›"))}else em.textContent=x.st?wsStand(x)+" ›":"Auflösen ›";r.appendChild(em);r.onclick=function(){if(mitDatum)wsDetail(x);else wsLos(x)};return r};
  var wsAlle=function(ziel){var L=(J.ws||{}).l||[],B=bz(ziel,WSC,"🛡️ Meine Widerstände","Alle Einträge, auch die aufgelösten. Tippe einen an, um Details zu lesen."),bd=B.bd;
   bd.appendChild(el("p","mxbn-info","Alle deine Widerstände, auch die aufgelösten. Tippe einen an, um alles zu lesen."));
   lzSicht(bd,L,{leer:"Noch keine Widerstände. Unter „Neu festhalten“ hältst du den ersten fest.",such:function(x){return [wsText(x),wsForm(x.aw),x.as,x.an,x.d].join(" ")},
    f:[["y","Jahr",function(x){return x.y?[x.y,x.y]:null},function(a,b){return b[0]-a[0]}],["m","Monat",function(x){return x.m?[x.m,MNX[x.m]]:null},function(a,b){return a[0]-b[0]}]],
    zeile:function(x,r){var t=el("span","mxbn-lzt");t.appendChild(el("small","",x.d+" · "+(x.st==="geloest"?"✓ Aufgelöst":(wsStand(x)||"Noch offen"))+(x.as?" · "+kurz(x.as):"")));t.appendChild(el("b","",wsText(x)));r.appendChild(t)},
    inhalt:function(x,de){wsInhalt(x,de,function(neu){if(neu){zeichne();if(ziel&&document.body.contains(ziel))wsAlle(ziel)}})}});
   if(!ziel){B.fu.className="mxbn-sf ein";var f=btn("mxbn-pr","Fertig");f.onclick=B.zu;B.fu.appendChild(f)}};
  var wsKarte=function(inh){
   var L=(J.ws||{}).l||[],nb=btn("mxbn-pr","🛡️ Widerstand festhalten");nb.style.width="100%";nb.onclick=wsNeu;inh.appendChild(nb);
   var of=L.filter(function(x){return x.st!=="geloest"}).slice(0,5);
   if(of.length){inh.appendChild(el("p","mxbn-lb","Noch nicht aufgelöst"));var ol=el("div","mxbn-wsl");of.forEach(function(x){ol.appendChild(wsZeile(x,0))});inh.appendChild(ol)}
   if(L.length>=3){var top=function(f){var z={},b="",n=0;L.forEach(function(x){var k=f(x);if(!k)return;z[k]=(z[k]||0)+1;if(z[k]>n){n=z[k];b=k}});return b?[b,n]:null};
    var m=el("div","mxbn-wsm"),mz=function(t,v){if(!v)return;var d=el("div","");d.appendChild(el("span","",t));d.appendChild(el("b","",v));m.appendChild(d)};
    var a=top(function(x){return wsForm(x.aw)}),g=top(function(x){return x.g==="gefuehl"&&x.gf?x.gf:((C.wsg||{})[x.g]||"")}),s=top(function(x){return x.as}),gl=L.filter(function(x){return x.st==="geloest"}).length;
    mz("So weichst du am häufigsten aus",a?a[0]+" ("+a[1]+"×)":"");mz("Am häufigsten wehrst du dich gegen",g?g[0]+" ("+g[1]+"×)":"");mz("Dieser Aspekt wehrt sich am meisten",s?ikon(s[0])+" "+kurz(s[0])+" ("+s[1]+"×)":"");mz("Aufgelöst",gl+" von "+L.length);
    inh.appendChild(el("p","mxbn-lb","Meine Muster"));inh.appendChild(m)}
   if(L.length){var vb=btn("mxbn-wsv","");vb.appendChild(el("span","","📜 Verlauf meiner Widerstände ("+L.length+")"));vb.appendChild(el("span","",wsVerl?"▴":"▾"));vb.setAttribute("aria-expanded",wsVerl?"true":"false");vb.onclick=function(){wsVerl=wsVerl?0:1;zeichne()};inh.appendChild(vb);
    if(wsVerl){inh.appendChild(el("p","mxbn-wse","Alle deine Widerstände, auch die aufgelösten."));var fi=el("div","mxbn-wsfi"),su=el("input","");su.type="search";su.placeholder="Suchen …";su.value=wsSu;su.setAttribute("aria-label","Im Verlauf suchen");var sj=el("select",""),sm=el("select",""),o1=function(s,v,t,c){var o=document.createElement("option");o.value=v;o.textContent=t;if(String(c)===String(v))o.selected=true;s.appendChild(o)};
     sj.setAttribute("aria-label","Jahr");sm.setAttribute("aria-label","Monat");o1(sj,"","Jahr",wsJ);var js={};L.forEach(function(x){js[x.y]=1});Object.keys(js).sort().reverse().forEach(function(y){o1(sj,y,y,wsJ)});o1(sm,"","Monat",wsM);["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"].forEach(function(t,k){o1(sm,k+1,t,wsM)});
     fi.appendChild(su);fi.appendChild(sj);fi.appendChild(sm);inh.appendChild(fi);var vl=el("div","mxbn-wsl");inh.appendChild(vl);
     var fuell=function(){vl.innerHTML="";var q=wsSu.toLowerCase(),tr=L.filter(function(x){if(wsJ&&String(x.y)!==String(wsJ))return false;if(wsM&&String(x.m)!==String(wsM))return false;return !q||(wsText(x)+" "+wsForm(x.aw)+" "+x.as+" "+x.an).toLowerCase().indexOf(q)>-1});if(!tr.length){vl.appendChild(el("p","mxbn-wse","Dazu gibt es keinen Eintrag."));return}tr.slice(0,200).forEach(function(x){vl.appendChild(wsZeile(x,1))})};
     su.oninput=function(){wsSu=su.value;fuell()};sj.onchange=function(){wsJ=sj.value;fuell()};sm.onchange=function(){wsM=sm.value;fuell()};fuell()}}};
  // Seit 1.1030.0: die Aspektarbeit als vier Bild-Kacheln (2×2 in App, Handy und Desktop). Jede öffnet als Karte auf derselben Seite, nichts fällt weg.
  var RADB=null;
  var radFuellen=function(bd){bd.innerHTML="";var k1=karte("🎡 Rad der Aspekte",""),c1=el("div","");k1.appendChild(c1);bd.appendChild(k1);var k2=karte("🎭 Alle Aspekte","Tippe einen an: Profil mit den 5 Stufen und der Stufen-Arbeit"),c2=el("div","");k2.appendChild(c2);bd.appendChild(k2);
   var P0=P;P=c1;try{rad("w")}finally{P=P0}if(RAD){P=c2;try{rad("l")}finally{P=P0}}};
  var aspLade=0,aspSeite=function(){if(!RAD&&!aspLade){aspLade=1;post({o:"rad"},function(e0,d0){if(!e0&&d0&&d0.rad){RAD=d0.rad;zeichne()}})}var A=C.akach||{},L=(RAD&&RAD.l)||[],ST=C.stufen||[],nz=[0,0,0,0,0],sum=0,ges=0;L.forEach(function(x){var st=Math.max(0,Math.min(4,+x.stufe||0));nz[st]++;sum+=st;ges+=(+x.gesp||0)});
   if(RADB&&RADB.m.parentNode)radFuellen(RADB.bd);
   var g=el("div","mxbn-atg"),kach=function(c,bild,ti,sub,stand,anteil,fn,link){var t=link?el("a","mxbn-at"):btn("mxbn-at","");t.style.setProperty("--c",c);if(link){t.href=link.u||"#";t.setAttribute("data-p",link.p)}
    var bi=el("span","mxbn-atb");bi.innerHTML=bild;t.appendChild(bi);t.appendChild(el("b","",ti));t.appendChild(el("small","",sub));var sf=el("span","mxbn-ats"),fi=el("i","");fi.style.width=Math.round(Math.max(0,Math.min(1,anteil))*100)+"%";sf.appendChild(fi);sf.appendChild(el("em","",stand));t.appendChild(sf);
    t.onclick=function(e){if(link){if(window.mxbNav){e.preventDefault();window.mxbNav(link.p)}return}fn()};g.appendChild(t)};
   var svg=function(inner){return '<svg viewBox="0 0 120 80" width="100%" height="100%" preserveAspectRatio="xMidYMid meet" aria-hidden="true">'+inner+'</svg>'};
   var wegT=L.length?[1,2,3,4].filter(function(i){return nz[i]||i===1}).map(function(i){return nz[i]+" "+ST[i]}).join(" · "):"Noch keine Aspekte";if(A.off)wegT+=" · "+A.off+" in Arbeit";
   kach("#b8860b",svg('<circle cx="60" cy="40" r="26" fill="none" stroke="#fff" stroke-width="3" opacity=".9"/><circle cx="60" cy="40" r="9" fill="#fff"/><g fill="#fff"><circle cx="60" cy="10" r="5"/><circle cx="86" cy="25" r="5"/><circle cx="86" cy="55" r="5"/><circle cx="60" cy="70" r="5"/><circle cx="34" cy="55" r="5"/><circle cx="34" cy="25" r="5"/></g>'),"Rad & Mein Weg","Deine Aspekte, ihre 5 Stufen und die Stufen-Arbeit mit Alma",wegT,L.length?sum/(L.length*4):0,function(){var B=blatt("🎡 Rad & Mein Weg","Tippe einen Aspekt an: Profil mit den 5 Stufen",function(){RADB=null});var sc0=B.m.querySelector(".mxbn-sc");if(sc0)sc0.classList.add("mxbn-sc-w");RADB=B;radFuellen(B.bd);var zb=btn("mxbn-gh","Schließen");zb.onclick=B.zu;B.fu.appendChild(zb)});
   kach("#6d4fc8",svg('<path d="M60 40c-8-14-28-20-36-8s6 26 36 8zM60 40c8-14 28-20 36-8s-6 26-36 8z" fill="#fff" opacity=".92"/><path d="M60 40c-6 10-20 22-28 16s4-14 28-16zM60 40c6 10 20 22 28 16s-4-14-28-16z" fill="#fff" opacity=".7"/><rect x="58" y="26" width="4" height="30" rx="2" fill="#fff"/>'),"Gespräch mit Alma","Alma führt dich im Gespräch mit einem Aspekt bis zu eurer Vereinbarung",ges?ges+" Gespräche mit Aspekten":"Noch kein Gespräch",Math.min(1,ges/6),null,A.almaP?{u:A.almaU,p:A.almaP}:null);
   kach("#2f8f83",svg('<rect x="18" y="16" width="52" height="34" rx="10" fill="#fff" opacity=".92"/><path d="M30 50l-6 12 16-12z" fill="#fff" opacity=".92"/><rect x="52" y="34" width="50" height="30" rx="10" fill="#fff" opacity=".7"/><path d="M90 64l6 10-16-10z" fill="#fff" opacity=".7"/>'),"Selbst mit einem Aspekt sprechen","Ohne Alma, in deinem Tempo: Du hältst seine Antworten fest","Für den Aspekt, der gerade querschießt",0,function(){var B=blatt("🤝 Selbst mit einem Aspekt sprechen","Für den Aspekt, der gerade querschießt oder dich blockiert"),c3=B.bd;
    var sl=el("select","mxbn-sel"),o0=document.createElement("option");o0.value="";o0.textContent="Aspekt wählen …";sl.appendChild(o0);mitInt((C.top||[]).concat(C.rest||[])).forEach(function(x){if(beob(x))return;var o=document.createElement("option");o.value=x;o.textContent=opT(x);sl.appendChild(o)});
    c3.appendChild(el("p","mxbn-erkl","Du sprichst mit dem Aspekt, hältst seine Antworten fest und übernimmst danach die Führung."));c3.appendChild(sl);c3.appendChild(erkZ(sl));
    var go=btn("mxbn-pr","Gespräch beginnen");go.style.width="100%";go.style.marginTop="10px";go.onclick=function(){if(!sl.value){sl.focus();return}c3.innerHTML="";faden({w:sl.value,ziel:c3},["gespr"])};c3.appendChild(go);var zb=btn("mxbn-gh","Schließen");zb.onclick=B.zu;B.fu.appendChild(zb)});
   kach("#a0566b",svg('<path d="M24 46c8-6 16-6 22 0l14 12c4 4 10 4 14 0l22-20" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="30" cy="28" r="9" fill="#fff" opacity=".9"/><circle cx="90" cy="28" r="9" fill="#fff" opacity=".9"/>'),"Zwei Aspekte versöhnen","Zwei Aspekte ziehen gegeneinander: Alma lässt beide zu Wort kommen",A.ver?A.ver+" Versöhnungen":"Noch keine Versöhnung",Math.min(1,(A.ver||0)/3),function(){var B=blatt("🕊️ Zwei Aspekte versöhnen","Beiden aus dem Beobachter heraus ihren Platz geben");B.bd.appendChild(el("p","mxbn-erkl","Zwei Aspekte ziehen in dir gegeneinander? Alma lässt beide zu Wort kommen, stellt ihre Sätze gegenüber und hilft dir, beiden aus dem Beobachter heraus ihren Platz zu geben."));var h=el("div","");B.bd.appendChild(h);if(window.mxsc&&window.mxsc.versKarte)window.mxsc.versKarte(h);else h.appendChild(el("p","mxbn-pz","Dieser Teil gehört zum Mentor Portal."));var zb=btn("mxbn-gh","Schließen");zb.onclick=B.zu;B.fu.appendChild(zb)});
   P.appendChild(g)};
  var slimSeite=function(){
  if(C.modus==="asp"){aspSeite();return}
  if(C.modus==="ws"){var wk=karte("🛡️ Meine Widerstände","");P.appendChild(wk);wsKarte(wk);return}
  var am=jetztAm(),e=J.e||[],trn=e.filter(function(x){return x.tr}).length,wd=true,nk=breit2();
  
  var kopf=el("div","mxbn-eh"),szAuf=nk||!C.szu,kp=btn("mxbn-ekp",""),kt=el("span","mxbn-ekt"),ke=el("span","mxbn-eke",""),ik=el("div","mxbn-eik"),LK=el("div","mxbn-sl2"),RK=el("div","mxbn-sr2");P.classList.add("sl");kt.appendChild(el("b","","🪞 Selbsterkenntnis"));kt.appendChild(el("small","","Erkenne, wer in dir gerade lenkt."));kp.appendChild(kt);kp.appendChild(ke);ke.innerHTML=szAuf?"<i>▲</i><span>Zuklappen</span>":"<i>▼</i><span>Aufklappen</span>";ik.hidden=!szAuf;kopf.classList.toggle("zu",!szAuf);kp.setAttribute("aria-expanded",szAuf?"true":"false");kp.onclick=function(){if(nk)return;szAuf=!szAuf;ik.hidden=!szAuf;goldPlatz();ke.innerHTML=szAuf?"<i>▲</i><span>Zuklappen</span>":"<i>▼</i><span>Aufklappen</span>";kopf.classList.toggle("zu",!szAuf);kp.setAttribute("aria-expanded",szAuf?"true":"false");post({o:"szu",v:szAuf?0:1},function(){})};kopf.appendChild(kp);kopf.appendChild(ik);
  ik.appendChild(el("p","mxbn-ehl","Worum geht es hier?"));
  ik.appendChild(el("p","mxbn-ehp","In dir leben viele Aspekte, zum Beispiel der Optimist, der Kontrollierende oder das Kind. Immer einer sitzt am Steuer, meist ohne dass du es merkst. Hier lernst du, sie zu erkennen, und wirst so vom Mitspieler zum Beobachter."));
  var st3=el("div","mxbn-ehs");[["1","Erkennen","Wer sitzt gerade am Steuer?"],["2","Festhalten","Was dich triggert und welche Sätze du glaubst"],["3","Verstehen","Dein Rad zeigt dir deine Muster"]].forEach(function(q){var d=el("div","");d.appendChild(el("i","",q[0]));var sp=el("span","");sp.appendChild(el("b","",q[1]));sp.appendChild(document.createTextNode(q[2]));d.appendChild(sp);st3.appendChild(d)});ik.appendChild(st3);
  var amB=!!(am&&beob(am.ob||am.w)),ea=btn("mxbn-eha"+(amB?" beob":""),"");var et=el("div","");et.appendChild(el("small","",amB?"Über den Aspekten":(am?"Gerade am Steuer":"Noch kein Aspekt gewählt")));et.appendChild(el("b","",amB?"👁️ Du beobachtest gerade":(am?ikon(am.ob||am.w)+" "+zg(am):"Jetzt wählen")));ea.appendChild(et);ea.appendChild(el("span","","›"));ea.onclick=function(){sel="steuer";zeichne()};var ear=el("div","mxbn-sg2 mxbn-ear");ear.appendChild(ea);if(C.w12){var pfb=btn("mxbn-sgold","");var pfi=el("span","mxbn-sgi");pfi.innerHTML='<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="#1a1405" stroke-width="2"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="#1a1405" stroke-width="2" stroke-linecap="round"/></svg>';pfb.appendChild(pfi);pfb.appendChild(el("b","","Profil aller Aspekte"));pfb.appendChild(el("span","","›"));pfb.onclick=function(){wzBlatt("🎨 Profil aller Aspekte",C.w12,"#b8860b")};ear.appendChild(pfb)}kopf.appendChild(ear);var eaFit=function(){var b=et.querySelector("b");if(!b||!b.offsetParent)return;var z=15;b.style.fontSize=z+"px";while(b.scrollWidth>b.clientWidth+1&&z>10){z-=0.5;b.style.fontSize=z+"px"}};setTimeout(eaFit,0);setTimeout(eaFit,400);
  var gold=btn("mxbn-sgold","");var sgi=function(h){var i=el("span","mxbn-sgi");i.innerHTML=h;return i};gold.appendChild(sgi('<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7S18.5 19 12 19 1.5 12 1.5 12z" fill="none" stroke="#1a1405" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="12" r="3.6" fill="#1a1405"/></svg>'));gold.appendChild(el("b","","Das große Bild"));gold.appendChild(el("span","","›"));gold.onclick=bild;
  var gold2=btn("mxbn-sgold","");gold2.appendChild(sgi('<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 4h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-8l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z" fill="none" stroke="#1a1405" stroke-width="2" stroke-linejoin="round"/><circle cx="8" cy="10.5" r="1.4" fill="#1a1405"/><circle cx="12" cy="10.5" r="1.4" fill="#1a1405"/><circle cx="16" cy="10.5" r="1.4" fill="#1a1405"/></svg>'));gold2.appendChild(el("b","","Die Stimmen im Kopf"));gold2.appendChild(el("span","","›"));gold2.onclick=stimBlatt;var gw=el("div","mxbn-sg2");gw.appendChild(gold);gw.appendChild(gold2);
  // seit 1.520.1: „Das große Bild“ steht direkt unter dem Einleitungstext, über „1 Erkennen“. Ist die Einführung zugeklappt (Handy), bleibt es darunter sichtbar.
  var goldPlatz=function(){if(szAuf)ik.insertBefore(gw,st3);else kopf.appendChild(gw)};goldPlatz();LK.appendChild(kopf);
  var reihe=el("div","mxbn-st");
  var KN=J.kz||{},wn=e.length,gsn=+KN.gs||0,ra=+KN.ra||0,rg=+KN.rg||0;
  var SLINF={steuer:["Du hältst fest, welcher Aspekt gerade lenkt, und jeden Wechsel im Lauf des Tages.","Was du bemerkst, lenkt dich nicht mehr unbemerkt. Mit jedem Erkennen trittst du einen Schritt zurück in den Beobachter."],
   trigger:["Du hältst Momente fest, in denen dich etwas plötzlich stark reagieren lässt.","Ein Trigger zeigt dir, wo eine alte Angst oder ein alter Schmerz sitzt. Aus unserer Erfahrung verliert er seine Kraft, sobald du ihn verstehst."],
   gs:["Du schreibst die Sätze auf, die du über dich und die Welt für wahr hältst.","Diese Sätze formen deine Realität. Erst wenn du einen erkennst, kannst du ihn durch einen hilfreichen ersetzen."],
   rad:["Du lernst jeden deiner 12 Aspekte kennen, mit seiner Angst und seiner integrierten Seite.","Ein Aspekt, den du kennst, muss nicht mehr gegen dich arbeiten. Schritt für Schritt wird er von fremd zu erkannt, versöhnt, geführt und frei."]};
  [["steuer","🎭","Am Steuer",am?"Gerade: "+kurz(am.ob||am.w)+(wn?" · "+wn+" Wechsel"+" heute":""):"Wer lenkt dich gerade?","#e8590c",am?100:0],["trigger","⚡","Trigger",trn?trn+" heute festgehalten":"Heute noch keiner","#d6336c",trn?100:0],["gs","💭","Glaubens\u00ADsätze",gsn?gsn+(gsn===1?" Satz erkannt":" Sätze erkannt"):"Welche Sätze steuern dich?","#0e9aa7",Math.min(100,gsn*10)],["rad","🧭","Aspektarbeit",rg?ra+" von "+rg+" Aspekten erkannt":"Hier eintragen, um Aspekte zu integrieren","#b8860b",rg?Math.round(100*ra/rg):0]].forEach(function(t){
   if(t[0]==="trigger"&&!C.trigok)return;
   var b=btn("mxbn-stk bg-"+t[0]+(sel===t[0]?" on":""),"");b.style.setProperty("--tc",t[4]);b.appendChild(el("span","mxbn-pi"));b.appendChild(el("i","",t[1]));b.appendChild(el("b","",t[2]));b.appendChild(el("small","",t[3]));
   // seit 1.1017.0: Erklärtexte unten auf der Karte, „Wozu“ und „Warum wichtig“ (seit 1.1017.2 auch in App und Handy, dort etwas kleiner)
   var inf=SLINF[t[0]];if(inf){var ib=el("span","mxbn-sinf");[["wz","Wozu",inf[0]],["ww","Warum wichtig",inf[1]]].forEach(function(q){var z=el("span","mxbn-si-"+q[0]);z.appendChild(el("em","",q[1]));z.appendChild(el("span","",q[2]));ib.appendChild(z)});b.appendChild(ib)}b.style.setProperty("--p",t[5]+"%");
   b.onclick=function(){sel=t[0];zeichne()};reihe.appendChild(b)});
  // fünfte Karte, breit über die ganze Zeile: Widerstände
  var WS=J.ws||{},wsb=btn("mxbn-stk breit bg-ws"+(sel==="ws"?" on":""),""),wst=el("span","tx");wsb.style.setProperty("--tc",WSC);wsb.appendChild(el("span","mxbn-pi"));wst.appendChild(el("b","","Widerstände"));if(C.wsneu){var wn=el("span","mxbn-neu","NEU");wn.setAttribute("aria-label","Neu");wsb.appendChild(wn)}
  wst.appendChild(el("small","",WS.h?WS.h+" heute erkannt"+(WS.hl?" · "+WS.hl+" aufgelöst":""):(WS.n?"Heute noch keiner · "+WS.nl+" von "+WS.n+" aufgelöst":"Wogegen wehrt sich etwas in dir?")));var wsi=el("span","mxbn-sinf");[["wz","Wozu","Du hältst fest, wogegen sich etwas in dir wehrt, und löst es in fünf Schritten auf."],["ww","Warum wichtig","Nur wer seine inneren Widerstände kennt, hört auf, dagegen anzukämpfen. So kannst du deine Gefühle annehmen, und sie dürfen sich lösen."]].forEach(function(q){var z=el("span","mxbn-si-"+q[0]);z.appendChild(el("em","",q[1]));z.appendChild(el("span","",q[2]));wsi.appendChild(z)});wst.appendChild(wsi);/* seit 1.1017.4: Erklärtexte auch auf der Karte Widerstände */wsb.appendChild(wst);wsb.style.setProperty("--p",(WS.h?(WS.hl>=WS.h?100:50):0)+"%");wsb.onclick=function(){sel="ws";zeichne()};reihe.appendChild(wsb);
  var vb=tagesBalken();if(vb)LK.appendChild(vb);
  if(wd)RK.appendChild(reihe);else LK.appendChild(reihe);
  var sq=el("div","mxbn-sq"),sqs=el("select","mxbn-sel"),sq0=document.createElement("option"),hat0=!!(J.start||e.length);var sqh=el("div","mxbn-sqh");sqh.appendChild(el("b","","⚡ Schnelleintrag"));sqh.appendChild(el("small","","Ein Tipp zählt einen Wechsel."));sq.appendChild(sqh);sq0.value="";sq0.textContent=am?"⚡ Wer ist jetzt da? Aspekt wählen …":"⚡ Wer ist heute am Steuer? Aspekt wählen …";sqs.appendChild(sq0);
  var sqb=document.createElement("option");sqb.value="Beobachter (Hauptaspekt)";sqb.textContent="👁️ Beobachter (über den Aspekten)";sqs.appendChild(sqb);var sqt=document.createElement("option");sqt.disabled=true;sqt.textContent="── Aspekte ──";sqs.appendChild(sqt);
  mitInt((C.top||[]).concat(C.rest||[])).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=opT(x);sqs.appendChild(o)});
  sqs.onchange=function(){var x=sqs.value;if(!x)return;if(am&&am.w===x){toast(kurz(x)+" ist schon am Steuer.",1);sqs.value="";return}sav({o:hat0?"a":"start",w:x},function(er){if(er){sqs.value="";return}toast("✓ "+nm(x)+" gezählt");zeichne()},hat0)};
  if(vb){sqs.classList.add("mxbn-vsel");vb.appendChild(sqs)}else{sq.appendChild(sqs);LK.appendChild(sq)}P.appendChild(LK);P.appendChild(RK);
  if(!sel){if(SSH){var s0=SSH;SSH=null;s0.stumm=1;s0.zu()}slUeb();return}
  var cd=el("div","mxbn-scard"),farbe0={steuer:"#e8590c",trigger:"#d6336c",gs:"#0e9aa7",rad:"#b8860b",radw:"#b8860b",ws:WSC};cd.style.setProperty("--tc",farbe0[sel]||"#7c4dff");if(sel==="steuer")cd.classList.add("st");
  var titel={steuer:"Wer ist gerade am Steuer?",trigger:"Trigger festhalten",gs:"Glaubenssätze erkennen",rad:"Aspektarbeit",radw:"Rad der Aspekte",ws:"Meine Widerstände"};
  cd.appendChild(el("div","mxbn-sh2",titel[sel]||""));var inh=el("div","mxbn-sb2");cd.appendChild(inh);if(!wd)RK.appendChild(cd);
  var erkl={steuer:"Dein Ego wählt immer den Aspekt, in dem du dich gerade befindest. Wie fühlst du dich, wie denkst und reagierst du? Tippe den Aspekt an, der am besten passt. Jeder Tipp zählt einen Wechsel, und wer ihn bemerkt, ist schon der Beobachter.",trigger:"Ein Trigger ist ein Moment, in dem dich etwas aus der Ruhe bringt. Er zeigt dir, wo ein Aspekt am Steuer sitzt, meist mit einer alten Angst dahinter. Halte ihn kurz fest, dann musst du ihn nicht mit dir herumtragen. Mit der Zeit erkennst du Muster: welche Situationen, welche Aspekte, welche Angst. Und wer einen Trigger bemerkt, ist schon Beobachter und steckt nicht mehr mittendrin.",gs:"Jeder Aspekt glaubt bestimmte Sätze, zum Beispiel „Ich muss alles im Griff haben“. Du hältst sie meist für die Wahrheit, dabei sind es nur Annahmen eines Teils von dir. Schreib sie auf und prüfe, ob sie wirklich wahr sind. So verlieren sie an Macht, und du entscheidest freier, statt automatisch zu reagieren.",rad:"So sieht dein Rad aus: Die Größe zeigt, wie oft ein Aspekt am Steuer war, die Farbe, wie weit du mit ihm bist. Tippe einen Aspekt an, um ihn näher kennenzulernen.",ws:"Nur wer seine inneren Widerstände kennt, hört auf, gegen sie anzukämpfen. Gefühle unterdrücken, verdrängen oder schönreden ist Widerstand, und Widerstand ist die Tarnung für die Angst dahinter. Halte fest, wogegen sich etwas in dir wehrt, und löse es Schritt für Schritt."};
  // seit 1.968.0: Trigger, Glaubenssätze und Widerstände haben zwei Reiter, „Neu festhalten“ und „Meine Einträge“ zum Nachlesen
  var kR9=sel==="trigger"||sel==="gs"||sel==="ws",kT9=kR9?(KT[sel]||"neu"):"";
  if(kR9){var rt9=el("div","mxbn-wt mxbn-kr");rt9.style.cssText="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px";
   [["neu",{trigger:"⚡",gs:"💭",ws:"🛡️"}[sel]+" Neu festhalten"],["ein","📖 Meine Einträge"]].forEach(function(q){var b=btn("mxbn-wtb"+(q[0]===kT9?" on":""),q[1]);b.setAttribute("aria-pressed",q[0]===kT9?"true":"false");b.onclick=function(){if(kT9===q[0])return;KT[sel]=q[0];zeichne()};rt9.appendChild(b)});inh.appendChild(rt9)}
  if(erkl[sel]&&kT9!=="ein")inh.appendChild(el("p","mxbn-erkl",erkl[sel]));
  var n0=P.children.length;
  if(sel==="steuer"){aspekt()}
  else if(kT9==="ein"){var lz9=el("div","mxbn-kein"),lk9={trigger:"tr",gs:"gs",ws:"ws"}[sel],mal9=function(){if(lk9==="tr")trListe(lz9);else if(lk9==="gs")gsUeb(C.gsl||[],lz9);else wsAlle(lz9)};inh.appendChild(lz9);mal9();lisFrisch(lk9,mal9,function(){return document.body.contains(lz9)})}
  else if(sel==="trigger"){
   var tb=btn("mxbn-pr","⚡ Trigger festhalten");tb.style.width="100%";tb.onclick=triggerNeu;inh.appendChild(tb);
   var tl=e.filter(function(x){return x.tr});if(tl.length){inh.appendChild(el("p","mxbn-lb","Heute"));var li=el("div","mxbn-liste");tl.forEach(function(x){var r=btn("mxbn-z","");r.appendChild(el("span","zt",x.z));r.appendChild(el("b","","⚡ "+ikon(x.ob||x.w)+" "+zg(x)));r.onclick=function(){detail(x)};li.appendChild(r)});inh.appendChild(li)}if(C.mp&&C.dd){var td=el("a","mxbn-gh mxbn-ddw","🧭 Trigger im Deep Dive verarbeiten");td.href=DDU+"&dd=1";inh.appendChild(td)}}
  else if(sel==="gs"){
   var gb=btn("mxbn-pr","💭 Glaubenssatz festhalten");gb.style.width="100%";gb.onclick=function(){faden({w:""},["gs","wahr"])};inh.appendChild(gb)}
  else if(sel==="ws"){wsKarte(inh)}
  else if(sel==="radw"){rad("w")}
  else{rad("l")}
  // alles, was aspekt() oder rad() an P angehängt haben, wandert in die Karte
  var neuK=[];for(var i=n0;i<P.children.length;i++)neuK.push(P.children[i]);neuK.forEach(function(k){inh.appendChild(k)});
  if(wd){if(!SSH){var S={stumm:0};var B=blattC(farbe0[sel]||"#0e8f9b",titel[sel]||"","",function(){if(S.stumm)return;SSH=null;sel=null;KT={};zeichne()});S.bd=B.bd;S.zu=B.zu;B.bd.classList.add("mxbn");B.bd.style.margin="0";B.fu.className="mxbn-sf ein";var fe=btn("mxbn-pr","Fertig");fe.onclick=function(){B.zu()};B.fu.appendChild(fe);SSH=S}
   var st0=SSH.bd.scrollTop;SSH.bd.innerHTML="";SSH.bd.appendChild(cd);SSH.bd.scrollTop=st0;var sc8=SSH.bd.closest?SSH.bd.closest(".mxbn-sc"):null;if(sc8)sc8.classList.toggle("mxbn-alles",kT9==="ein")}
  slUeb();
 };
 var zeichne=function(){P.innerHTML="";if(C.slim){slimSeite();return}if(tab==="rs")rsTab();else if(tab==="weg")weg();else{aspekt();rad()}};
 var tl0=W.querySelector(".mxbn-tabs");if(tl0)tl0.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-t]"):null;if(!b)return;tab=b.getAttribute("data-t");alle(W,".mxbn-tabs button",function(x){x.classList.toggle("on",x===b)});zeichne()});
 W.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("a[href]"):null;if(a&&(a.getAttribute("href")||"").indexOf("alt=1")>-1){try{sessionStorage.setItem("mxbn_zur",tab)}catch(x){}}});
 try{var zr=sessionStorage.getItem("mxbn_zur");if(zr){sessionStorage.removeItem("mxbn_zur");if(zr==="rad"||zr==="weg"||zr==="rs"){tab=zr==="rad"?"asp":zr;alle(W,".mxbn-tabs button",function(x){x.classList.toggle("on",x.getAttribute("data-t")===tab)})}}}catch(x){}
 document.addEventListener("mx:schnell",function(){post({o:"j"},function(er){if(!er)zeichne()})}); // Schnelleintrag (modules/120-schnelleintrag.php): Stand der Seite neu laden
 if(C.rsonly)tab="rs";else if(C.slim)tab="asp";else if(C.start==="rs"||C.start==="weg"){tab=C.start;alle(W,".mxbn-tabs button",function(x){x.classList.toggle("on",x.getAttribute("data-t")===tab)})}
 var bk=document.getElementById("mxbn-bildk");if(bk)bk.onclick=bild;
 zeichne();
 if(C.bildneu)setTimeout(bild,500); // beim allerersten Besuch öffnet sich das große Bild von selbst
})();
JS . '</script>';
}

// Seit 1.1010.0: Die alte, lange Beobachter-Seite (?ansicht=beobachter) leitet weiter, damit niemand mehr dort landet:
// Reality Switch (bn=rs) nach Matrix & Realität, alles andere nach Selbsterkenntnis. Die Seite selbst bleibt erhalten (mit alt=1 oder tab erreichbar).
function mxbn_weiter_ziel( $get ) {
	if ( 'beobachter' !== (string) ( $get['ansicht'] ?? '' ) || ! empty( $get['alt'] ) || ! empty( $get['tab'] ) ) { return null; }
	$a = array(); foreach ( (array) $get as $k => $v ) { $k = sanitize_key( $k ); if ( '' !== $k && ! in_array( $k, array( 'ansicht', 'bn' ), true ) && is_scalar( $v ) ) { $a[ $k ] = sanitize_text_field( wp_unslash( (string) $v ) ); } }
	return array( 'ansicht' => 'rs' === sanitize_key( (string) ( $get['bn'] ?? '' ) ) ? 'matrix' : 'selbsterkenntnis' ) + $a;
}
add_action( 'template_redirect', function () {
	if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ! function_exists( 'mxco_url' ) || ! mxbn_ok() ) { return; }
	$z = mxbn_weiter_ziel( $_GET ); if ( null === $z ) { return; } // phpcs:ignore WordPress.Security.NonceVerification
	wp_safe_redirect( mxco_url( $z ), 302 ); exit;
}, 5 );

// Selbsterkenntnis (BaseCamp, für alle): schlanke Fassung des Beobachters in Kacheln und Karten.
// Aufruf: /community/?ansicht=selbsterkenntnis. Der bisherige Beobachter bleibt unverändert.
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'selbsterkenntnis' !== $ans || ! function_exists( 'mxbn_ok' ) || ! mxbn_ok() || ! function_exists( 'mxbn_html' ) ) { return $x; }
	return mxbn_html( array( 'slim' => 1 ) );
}, 11, 3 );

// Matrix & Realität (BaseCamp, für alle): Reality Switch und Traumzeichen festhalten, die drei Arten unterscheiden lernen.
// Die Vertiefung (Verlauf, Auswertung, Gespräch) liegt im Mentor Portal (Ego & Aspekte / Matrix & Realität).
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'matrix' !== $ans || ! function_exists( 'mxbn_ok' ) || ! mxbn_ok() || ! function_exists( 'mxbn_html' ) ) { return $x; }
	return mxbn_html( array( 'rsonly' => 1 ) );
}, 11, 3 );
