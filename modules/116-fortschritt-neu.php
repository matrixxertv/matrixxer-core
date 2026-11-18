<?php
/**
 * Matrixxer Core: Mein Fortschritt, neu aufgebaut (Funktionen mxfn_, Oberfläche mxfn-).
 *
 * Aufbau: oben die Erklärkachel und „Auf einen Blick“ (vier Zahlen, immer sichtbar). Darunter gleich große Kacheln, jede in ihrer Farbe.
 * Eine Kachel öffnet ihre Karte: am Handy und in der App von unten, am Desktop rechts neben den Kacheln. Keine Unterseiten.
 * Jede Karte wird erst beim Antippen geladen (ein Aufruf der Seite selbst mit mxfn_k), damit die Seite schnell da ist.
 *
 * Jede Auswertung steht nur noch an einer Stelle:
 *  - Mein Tag & Serie   zählt dasselbe wie „Mein Tag“ (früher: Statistik mit der alten Tagesritual-Liste)
 *  - Level & Abzeichen  (früher: Meine Reise)
 *  - 52 Wochen          (früher: Meine Woche und die Wochen aus Meine Reise)
 *  - Logbuch            mit Lichtblick-Glas (früher eigene Kachel Dankbarkeit), Sport und Zyklus
 *  - Ernährung, Selbsterkenntnis, Matrix & Realität, Nachtlabor: dieselben Zahlen wie „Im Überblick“ im jeweiligen Bereich
 *  - Relax & Atmen      (früher: Meine Übungen und Atmen)
 * Die Daten bleiben, wo sie sind; hier wird nur angezeigt. Ohne dieses Modul erscheint die alte Seite (modules/47-app.php, mxa_bereich_html).
 */
defined( 'ABSPATH' ) || exit;

function mxfn_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'bereich' ) + $a ); }
// Helle Füllung zur Kachelfarbe (Super-Pastell derselben Farbe)
function mxfn_hell( $hex, $t = 0.9 ) {
	$h = ltrim( (string) $hex, '#' ); if ( 6 !== strlen( $h ) ) { return '#f6f5fa'; }
	$o = '#'; foreach ( array( 0, 2, 4 ) as $i ) { $v = hexdec( substr( $h, $i, 2 ) ); $o .= sprintf( '%02x', (int) round( $v + ( 255 - $v ) * $t ) ); }
	return $o;
}
function mxfn_zahl( $n ) { return number_format( (float) $n, 0, ',', '.' ); }
function mxfn_komma( $n, $st = 1 ) { return rtrim( rtrim( number_format( (float) $n, $st, ',', '.' ), '0' ), ',' ); }
function mxfn_datum( $d ) { $t = strtotime( $d . ' 12:00:00 UTC' ); return $t ? wp_date( 'j.n.', $t ) : (string) $d; }
function mxfn_wtag( $d ) { $n = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' ); return $n[ (int) gmdate( 'w', strtotime( $d . ' 12:00:00 UTC' ) ) ]; }
function mxfn_heute() { return function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' ); }
function mxfn_plus( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + (int) $n * DAY_IN_SECONDS ); }
function mxfn_logbuch( $uid ) { if ( function_exists( 'mxtb_eintraege' ) && (int) $uid === (int) get_current_user_id() ) { return (array) mxtb_eintraege(); } return function_exists( 'mxtb_eintraege_laden' ) ? (array) mxtb_eintraege_laden( $uid ) : array(); }

// ---------------------------------------------------------------------------
// Bausteine für die Karten
// ---------------------------------------------------------------------------
// Zahlen-Kacheln: array( Symbol, Wert, Beschriftung )
function mxfn_z( $l ) {
	$h = ''; foreach ( $l as $x ) { if ( ! $x ) { continue; } $h .= '<div><i aria-hidden="true">' . $x[0] . '</i><b>' . esc_html( (string) $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></div>'; }
	$n = substr_count( $h, '<div>' ); // Spalten am Desktop: bis 4 nebeneinander, 6 als 3 + 3, damit keine Kachel allein in einer Reihe steht
	return '' === $h ? '' : '<div class="mxfn-z s' . ( $n <= 4 ? $n : ( 0 === $n % 3 ? 3 : 4 ) ) . '">' . $h . '</div>';
}
function mxfn_s( $titel, $in, $hinweis = '' ) { return '' === trim( (string) $in ) ? '' : '<section class="mxfn-s"><h4>' . esc_html( $titel ) . '</h4>' . ( '' !== $hinweis ? '<p class="mxfn-h">' . esc_html( $hinweis ) . '</p>' : '' ) . $in . '</section>'; }
function mxfn_d( $titel, $sub, $in, $offen = false ) { return '' === trim( (string) $in ) ? '' : '<details class="mxfn-d"' . ( $offen ? ' open' : '' ) . '><summary><span><b>' . esc_html( $titel ) . '</b>' . ( '' !== $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</span></summary><div class="mxfn-di">' . $in . '</div></details>'; }
function mxfn_leer( $text ) { return '<p class="mxfn-leer">' . esc_html( $text ) . '</p>'; }
// Balken: array( Name => Zahl ), jeweils eine Zeile
function mxfn_balken( $l, $einheit = '' ) {
	$max = max( 1, max( array_map( 'floatval', $l ) ?: array( 1 ) ) ); $h = '';
	foreach ( $l as $n => $v ) { $h .= '<div class="mxfn-b"><span>' . esc_html( (string) $n ) . '</span><i><u style="width:' . (int) round( 100 * (float) $v / $max ) . '%"></u></i><b>' . esc_html( mxfn_komma( $v ) . $einheit ) . '</b></div>'; }
	return '<div class="mxfn-bs">' . $h . '</div>';
}
function mxfn_liste( $l ) { $h = ''; foreach ( $l as $x ) { $h .= '<li>' . $x . '</li>'; } return '' === $h ? '' : '<ul class="mxfn-l">' . $h . '</ul>'; }

// ---------------------------------------------------------------------------
// Auf einen Blick und die Kacheln
// ---------------------------------------------------------------------------
function mxfn_blick( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$o = array( 'serie' => 0, 'tage' => 0, 'level' => 0, 'lname' => '', 'woche' => 0, 'wmax' => 0 );
	if ( function_exists( 'mxtg_serie' ) ) { $o['serie'] = (int) mxtg_serie( $uid ); }
	if ( function_exists( 'mxtg_aktive_tage' ) ) { $o['tage'] = count( (array) mxtg_aktive_tage( $uid ) ); }
	if ( function_exists( 'mxtg_werte' ) && function_exists( 'mxtg_level' ) ) { $w = mxtg_werte( $uid ); $lv = mxtg_level( $w['punkte'] ); $o['level'] = (int) $lv['nr']; $o['lname'] = (string) $lv['name']; $o['w'] = $w; $o['lv'] = $lv; }
	if ( function_exists( 'mxco_stand' ) && function_exists( 'mxco_weeks' ) ) { $o['woche'] = count( (array) mxco_stand( $uid ) ); $o['wmax'] = count( (array) mxco_weeks() ); }
	return $c[ $uid ] = $o;
}
function mxfn_kacheln( $uid ) {
	$b = mxfn_blick( $uid ); $k = array();
	$k['tag'] = array( '☀️', 'Mein Tag & Serie', $b['serie'] >= 2 ? '🔥 ' . $b['serie'] . ' Tage in Folge' : 'Heute, 7 Tage, insgesamt', '#d07a2c' );
	if ( function_exists( 'mxtg_werte' ) ) { $k['level'] = array( '⭐', 'Level & Abzeichen', $b['level'] ? 'Level ' . $b['level'] . ' · ' . $b['lname'] : 'Punkte und Abzeichen', '#8c6b4f' ); }
	if ( function_exists( 'mxco_weeks' ) ) { $k['woche'] = array( '📅', '52 Wochen', $b['woche'] ? 'Woche ' . $b['woche'] . ' von ' . $b['wmax'] : 'Noch nicht gestartet', '#008f8c' ); }
	if ( function_exists( 'mxtg_ch_kachel_html' ) ) { $k['challenge'] = array( '🤝', 'Wochenchallenge', 'Diese und frühere', '#6d8f2f' ); }
	if ( function_exists( 'mxln_weg' ) || function_exists( 'mxtb_muster' ) ) { $k['logbuch'] = array( '📓', 'Logbuch', 'Stimmung, Lichtblicke, Sport', '#2f9d6e' ); }
	if ( function_exists( 'mxlm_rechne' ) && function_exists( 'mxtb_ein' ) && mxtb_ein( 'ernaehrung' ) ) { $k['essen'] = array( '🥗', 'Ernährung', 'Kalorien, Eiweiß, Tage', '#b5533c' ); }
	if ( function_exists( 'mxbn_weg' ) && function_exists( 'mxbo_alle' ) ) { $k['selbst'] = array( '🪞', 'Selbsterkenntnis', 'Aspekte, Trigger, Glaubenssätze', '#c2578a' ); }
	if ( function_exists( 'mxbn_rs_ueb' ) && function_exists( 'mxbo_alle' ) ) { $k['matrix'] = array( '🌐', 'Matrix & Realität', 'Reality Switch und Brüche', '#2f7fb8' ); }
	if ( function_exists( 'mxnn_weg' ) || function_exists( 'mxnl_kurve_html' ) ) { $k['nacht'] = array( '🌙', 'Nachtlabor', 'Träume, Klarträume, 28 Nächte', '#2f47a8' ); }
	if ( function_exists( 'mxz_statistik_html' ) || function_exists( 'mxat_verlauf_html' ) ) { $k['relax'] = array( '🌬', 'Relax & Atmen', 'Zähler, BOLT, Atem-Minuten', '#b8921c' ); }
	if ( function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_daten' ) && mxst_daten( $uid ) ) { $k['ruhepol'] = array( '🌿', 'Ruhepol', 'Wert, Serien, Verlauf', '#5f7f8f' ); }
	return $k;
}
// Alte Links (k=stat, k=reise …) landen bei der neuen Karte
function mxfn_alias( $k ) {
	$m = array( 'stat' => 'tag', 'reise' => 'level', 'dank' => 'logbuch', 'beobachter' => 'selbst', 'traum' => 'nacht', 'uebungen' => 'relax', 'atmen' => 'relax' );
	return $m[ $k ] ?? $k;
}

// ---------------------------------------------------------------------------
// Die Karten
// ---------------------------------------------------------------------------
// Mein Tag & Serie: dieselbe Liste und Zählung wie in „Mein Tag“
function mxfn_tag_liste( $uid ) {
	$o = array();
	if ( function_exists( 'mxht_gruppiert' ) && function_exists( 'mxdd_ok' ) ) {
		$gr = (array) mxht_gruppiert( $uid ); $satz = function_exists( 'mxdd_hat_satzzaehler' ) && mxdd_hat_satzzaehler( $gr );
		foreach ( $gr as $g => $l ) { foreach ( (array) $l as $x ) { $sid = (string) ( $x['sid'] ?? '' ); if ( 'st_heute' === $sid || ( 'g_satz' === $sid && $satz ) ) { continue; } $o[] = array( (string) ( $x['t'] ?? '' ), (bool) mxdd_ok( $x, $uid ), (string) $g ); } }
	} elseif ( function_exists( 'mxtg_schritte' ) ) { foreach ( (array) mxtg_schritte( $uid ) as $x ) { $o[] = array( (string) $x[0], (bool) $x[1], '' ); } }
	return $o;
}
function mxfn_serie_max( $akt ) {
	$tage = array_keys( (array) $akt ); sort( $tage ); $max = 0; $lauf = 0; $vor = '';
	foreach ( $tage as $t ) { $lauf = ( '' !== $vor && mxfn_plus( $vor, 1 ) === $t ) ? $lauf + 1 : 1; $max = max( $max, $lauf ); $vor = $t; }
	return $max;
}
function mxfn_k_tag( $uid ) {
	global $wpdb; $heute = mxfn_heute(); $b = mxfn_blick( $uid ); $akt = function_exists( 'mxtg_aktive_tage' ) ? (array) mxtg_aktive_tage( $uid ) : array();
	$tage7 = array(); for ( $i = 6; $i >= 0; $i-- ) { $tage7[] = mxfn_plus( $heute, -$i ); } $a7 = 0; foreach ( $tage7 as $t ) { if ( ! empty( $akt[ $t ] ) ) { $a7++; } }
	$max = max( mxfn_serie_max( $akt ), $b['serie'] ); $tg = array_keys( $akt ); sort( $tg );
	$h = mxfn_z( array( array( '🔥', $b['serie'], 1 === $b['serie'] ? 'Tag in Folge' : 'Tage in Folge' ), array( '🏅', $max, 'Längste Serie' ), array( '📆', $a7 . ' / 7', 'Diese Woche aktiv' ), array( '🌱', count( $akt ), 'Aktive Tage gesamt' ) ) );
	if ( ! $akt ) { $h .= mxfn_leer( 'Hier siehst du, an welchen Tagen du etwas für dich getan hast. Es beginnt mit deinem ersten Eintrag, zum Beispiel in „Mein Tag“.' ); }

	// Heute
	$li = mxfn_tag_liste( $uid ); $ok = 0; foreach ( $li as $x ) { if ( $x[1] ) { $ok++; } }
	$p1 = '';
	if ( $li ) {
		$pct = (int) round( 100 * $ok / count( $li ) ); $z = ''; usort( $li, function ( $p, $q ) { return (int) $q[1] - (int) $p[1]; } );
		foreach ( $li as $x ) { $z .= '<li class="' . ( $x[1] ? 'ok' : '' ) . '"><i aria-hidden="true">' . ( $x[1] ? '✅' : '⚪' ) . '</i><span>' . esc_html( $x[0] ) . '</span></li>'; }
		$p1 .= '<div class="mxfn-fort"><b>' . $ok . ' von ' . count( $li ) . ' erledigt</b><i><u style="width:' . $pct . '%"></u></i></div><ul class="mxfn-ck">' . $z . '</ul><p class="mxfn-h">Das ist deine Liste aus „Mein Tag“. Was dort steht, stellst du in Konto &amp; Settings ein.</p>';
	} else { $p1 .= mxfn_leer( 'Für heute steht nichts auf deiner Liste.' ); }
	if ( function_exists( 'mxtg_daten' ) && function_exists( 'mxtg_slots' ) && function_exists( 'mxtg_stimmungen' ) ) {
		$d = (array) mxtg_daten( $uid ); $c = (array) ( $d[ $heute ]['c'] ?? array() ); $st = mxtg_stimmungen(); $zz = '';
		foreach ( mxtg_slots() as $k => $x ) { $zz .= '<span><small>' . esc_html( $x[0] ) . '</small><b>' . ( isset( $c[ $k ] ) ? $st[ max( 1, min( 5, (int) $c[ $k ]['s'] ) ) ][0] : '–' ) . '</b></span>'; }
		$p1 .= mxfn_s( 'Wie es dir heute geht', '<div class="mxfn-st">' . $zz . '</div>' );
	}

	// 7 Tage
	$pk = ''; foreach ( $tage7 as $t ) { $pk .= '<span class="' . ( $t === $heute ? 'h' : '' ) . ( ! empty( $akt[ $t ] ) ? ' an' : '' ) . '"><i>' . ( ! empty( $akt[ $t ] ) ? '✓' : '' ) . '</i><small>' . esc_html( mxfn_wtag( $t ) ) . '</small></span>'; }
	$p2 = '<div class="mxfn-7">' . $pk . '</div>';
	if ( function_exists( 'mxtg_daten' ) && function_exists( 'mxtg_slots' ) && function_exists( 'mxtg_stimmungen' ) ) {
		$d = (array) mxtg_daten( $uid ); $st = mxtg_stimmungen(); $sum = array(); $anz = array();
		foreach ( $tage7 as $t ) { foreach ( (array) ( $d[ $t ]['c'] ?? array() ) as $sl => $c ) { $sum[ $sl ] = ( $sum[ $sl ] ?? 0 ) + (int) $c['s']; $anz[ $sl ] = ( $anz[ $sl ] ?? 0 ) + 1; } }
		if ( $anz ) { $zz = ''; foreach ( mxtg_slots() as $k => $x ) { if ( ! empty( $anz[ $k ] ) ) { $zz .= '<span><small>' . esc_html( $x[0] ) . '</small><b>' . $st[ max( 1, min( 5, (int) round( $sum[ $k ] / $anz[ $k ] ) ) ) ][0] . '</b></span>'; } } $p2 .= mxfn_s( 'Wie es dir ging (Durchschnitt)', '<div class="mxfn-st">' . $zz . '</div>' ); }
	}
	$ueb = array( 'reality' => array( '👁', 'Reality Checks', '' ), 'bewusst' => array( '🌟', 'Bewusste Momente', '' ), 'dankbarkeit' => array( '🙏', 'Dankbarkeit', '' ), 'meditation' => array( '🧘', 'Meditation', ' Min.' ), 'atem' => array( '🌬', 'Atmen', ' Min.' ) );
	if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_summen' ) ) {
		$z = array();
		foreach ( $ueb as $sl => $x ) { if ( ! mxz_c( $sl ) ) { continue; } $m = (array) mxz_summen( $uid, $sl, 'a', $tage7[0] ); $n = array_sum( $m ); $tn = count( array_filter( $m ) ); $z[] = $x[0] . ' ' . esc_html( $x[1] ) . ': <b>' . (int) $n . $x[2] . '</b> <small>an ' . (int) $tn . ( 1 === $tn ? ' Tag' : ' Tagen' ) . '</small>'; }
		$p2 .= mxfn_s( 'Geübt in 7 Tagen', mxfn_liste( $z ) );
	}

	// Insgesamt
	$p3 = $tg ? '<p class="mxfn-h">Dabei seit ' . esc_html( wp_date( 'j. F Y', strtotime( $tg[0] . ' 12:00:00' ) ) ) . '.</p>' : '';
	if ( function_exists( 'mxz_liste' ) && function_exists( 'mxz_stand' ) ) {
		$z = array(); foreach ( (array) mxz_liste() as $c ) { $s = mxz_stand( $uid, $c ); if ( (int) $s['gesamt'] <= 0 ) { continue; } $z[ $c['icon'] . ' ' . $c['titel'] ] = array( (int) $s['gesamt'], 'minuten' === $c['art'] ? ' Min.' : ( 'tagesmal' === $c['art'] ? ' Tage' : '' ) ); }
		if ( $z ) { $l = array(); foreach ( $z as $n => $v ) { $l[] = esc_html( $n ) . ': <b>' . mxfn_zahl( $v[0] ) . $v[1] . '</b>'; } $p3 .= mxfn_s( 'Gezählt', mxfn_liste( $l ) ); }
	}
	$ein = array(); $lb = mxfn_logbuch( $uid ); $nlb = 0; $nes = 0; $nsp = 0; $nli = 0;
	foreach ( $lb as $x ) { if ( ! is_array( $x ) ) { continue; } if ( ! empty( $x['tx'] ) || ! empty( $x['f'] ) || ! empty( $x['trig'] ) ) { $nlb++; } if ( ! empty( $x['f']['ern_m'] ) ) { $nes++; } if ( ! empty( $x['f']['sp_m'] ) ) { $nsp += count( (array) $x['f']['sp_m'] ); } }
	if ( function_exists( 'mxln_lichtblicke' ) ) { $nli = count( mxln_lichtblicke( $uid, $lb ) ); }
	$ntr = function_exists( 'mxtr_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . " WHERE user_id=%d AND art<>'nichts'", $uid ) ) : 0;
	$njo = function_exists( 'mxco_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) ) : 0;
	$nka = 0; $nsm = 0; if ( function_exists( 'mxtg_daten' ) ) { foreach ( (array) mxtg_daten( $uid ) as $e ) { if ( ! empty( $e['k'] ) ) { $nka++; } if ( ! empty( $e['c'] ) ) { $nsm++; } } }
	$nbo = array( 'a' => 0, 's' => 0, 't' => 0 ); if ( function_exists( 'mxbo_alle' ) ) { foreach ( (array) mxbo_alle( $uid ) as $x ) { $kk = is_array( $x ) ? (string) ( $x['k'] ?? '' ) : ''; if ( isset( $nbo[ $kk ] ) ) { $nbo[ $kk ]++; } } }
	foreach ( array( array( '📓 Logbuch', $nlb, ' Tage' ), array( '🙂 Stimmung', $nsm, ' Tage' ), array( '🌟 Lichtblicke', $nli, '' ), array( '🥗 Ernährung', $nes, ' Tage' ), array( '🏃 Sport', $nsp, ' Einheiten' ), array( '🌙 Träume', $ntr, '' ), array( '🎭 Aspektwechsel', $nbo['a'], '' ), array( '🔀 Reality Switches', $nbo['s'] + $nbo['t'], '' ), array( '📅 Wochen-Journal', $njo, ' Einträge' ), array( '🔮 Tageskarten', $nka, '' ) ) as $x ) {
		if ( $x[1] > 0 ) { $ein[] = esc_html( $x[0] ) . ': <b>' . mxfn_zahl( $x[1] ) . esc_html( $x[2] ) . '</b>'; }
	}
	$p3 .= mxfn_s( 'Eingetragen', mxfn_liste( $ein ) );
	if ( '' === trim( $p3 ) ) { $p3 = mxfn_leer( 'Noch nichts eingetragen.' ); }

	$bz = isset( $_REQUEST['bz'] ) ? sanitize_key( wp_unslash( $_REQUEST['bz'] ) ) : 'heute'; $bz = '7' === $bz ? '7' : ( 'alle' === $bz ? 'alle' : 'heute' );
	$tabs = array( 'heute' => array( 'Heute', $p1 ), '7' => array( '7 Tage', $p2 ), 'alle' => array( 'Insgesamt', $p3 ) ); $t = ''; $p = '';
	foreach ( $tabs as $k => $x ) { $t .= '<button type="button" data-t="' . esc_attr( $k ) . '" class="' . ( $k === $bz ? 'on' : '' ) . '" aria-pressed="' . ( $k === $bz ? 'true' : 'false' ) . '">' . esc_html( $x[0] ) . '</button>'; $p .= '<div class="mxfn-tp" data-t="' . esc_attr( $k ) . '"' . ( $k === $bz ? '' : ' hidden' ) . '>' . $x[1] . '</div>'; }
	return $h . '<div class="mxfn-tabs">' . $t . '</div>' . $p;
}

// Level & Abzeichen (mit dem Geschenk fürs Dabeibleiben)
function mxfn_k_level( $uid ) {
	$b = mxfn_blick( $uid ); if ( empty( $b['w'] ) ) { return mxfn_leer( 'Level und Abzeichen sind gerade nicht verfügbar.' ); }
	$w = $b['w']; $lv = $b['lv']; $items = array();
	foreach ( (array) mxtg_abzeichen( $w ) as $x ) { $items[] = array( $x[0], $x[1], $x[2], (bool) $x[3] ); }
	if ( function_exists( 'mxcb_defs' ) && function_exists( 'mxcb_pruefe' ) ) { $have = (array) mxcb_pruefe( $uid ); foreach ( mxcb_defs() as $k => $d ) { $t = $d[1]; if ( false !== strpos( $t, 'in Folge' ) ) { $t .= ' (Tagebuch)'; } $items[] = array( $d[0], $t, $d[2], isset( $have[ $k ] ) ); } }
	$ok = array_values( array_filter( $items, function ( $x ) { return $x[3]; } ) ); $offen = array_values( array_filter( $items, function ( $x ) { return ! $x[3]; } ) );
	$kachel = function ( $l ) { $o = ''; foreach ( $l as $a ) { $o .= '<div class="' . ( $a[3] ? 'an' : 'aus' ) . '"><em aria-hidden="true">' . $a[0] . '</em><b>' . esc_html( $a[1] ) . '</b><small>' . esc_html( $a[3] ? 'Geschafft' : wp_strip_all_tags( $a[2] ) ) . '</small></div>'; } return '<div class="mxfn-ab">' . $o . '</div>'; };
	$h = mxfn_z( array( array( '⭐', 'Level ' . (int) $lv['nr'], $lv['name'] ), array( '✨', mxfn_zahl( $w['punkte'] ), 'Punkte' ), array( '🏅', count( $ok ) . ' / ' . count( $items ), 'Abzeichen' ) ) );
	$h .= '<div class="mxfn-fort"><b>' . ( $lv['next'] ? 'Noch ' . mxfn_zahl( $lv['fehlt'] ) . ' Punkte bis „' . esc_html( $lv['next'] ) . '“' : 'Du hast das höchste Level erreicht' ) . '</b><i><u style="width:' . (int) $lv['pct'] . '%"></u></i></div>';
	// Abzeichen: erreichte, dann die nächsten
	$h .= mxfn_s( 'Deine Abzeichen', $ok ? $kachel( $ok ) : mxfn_leer( 'Dein erstes Abzeichen wartet schon. Unten siehst du, was als Nächstes kommt.' ) );
	if ( $offen ) { $h .= mxfn_s( 'Als Nächstes', $kachel( array_slice( $offen, 0, 6 ) ) ); if ( count( $offen ) > 6 ) { $h .= mxfn_d( 'Alle weiteren Abzeichen', ( count( $offen ) - 6 ) . ' noch offen', $kachel( array_slice( $offen, 6 ) ) ); } }
	// Level-Liste und Punkte
	$pl = '<ul class="mxfn-lv">'; foreach ( mxtg_level_liste() as $i => $x ) { $cl = ( $i + 1 ) === (int) $lv['nr'] ? 'am' : ( $w['punkte'] >= $x[0] ? 'ok' : '' ); $pl .= '<li class="' . $cl . '"><span>' . ( $w['punkte'] >= $x[0] ? '✅ ' : '' ) . ( $i + 1 ) . '. ' . esc_html( $x[1] ) . '</span><span>ab ' . mxfn_zahl( $x[0] ) . '</span></li>'; } $pl .= '</ul>';
	$h .= mxfn_d( 'Die ' . count( mxtg_level_liste() ) . ' Level', 'Du bist bei Level ' . (int) $lv['nr'], $pl );
	$h .= mxfn_d( 'So bekommst du Punkte', 'Was wie viel zählt', mxfn_liste( array( 'Jeder aktive Tag: <b>10</b>', 'Jeder Check-in, jede Tageskarte, jeder Trigger, jeder Glaubenssatz: <b>3</b>', 'Jeder Traum und jeder Tag mit eingetragenen Mahlzeiten: <b>2</b>', 'Jeder Like für deine Beiträge: <b>2</b>', 'Jeder Lichtblick und jede Ruhepol-Übung: <b>1</b>', 'Je 5 Einträge bei Atmen, Meditieren, Reality Check, Bewusst werden, Dankbarkeit, Aspektwechsel und Reality Switch: <b>1</b>' ) ) );
	// Geschenk
	if ( function_exists( 'mxcx_aktiv' ) && mxcx_aktiv() && function_exists( 'mxcx_stufen' ) ) {
		$st = mxcx_stufen(); $e = (array) mxcx_erreicht( $uid ); $tage = (int) mxcx_tage( $uid ); $n = null; $gw = function_exists( 'mxcx_gewaehlt' ) ? (array) mxcx_gewaehlt( $uid ) : array(); $wahl = false;
		foreach ( $st as $k => $x ) { if ( ! empty( $x['aktiv'] ) && '' !== $x['titel'] && ! isset( $e[ $k ] ) && null === $n ) { $n = $x; } if ( isset( $e[ $k ] ) && ! empty( $x['wahl'] ) && $x['kurse'] && ! isset( $gw[ $k ] ) ) { $wahl = true; } }
		$g = $n ? '<div class="mxfn-fort"><b>Nach ' . esc_html( $n['label'] ) . ': ' . esc_html( $n['titel'] ) . ' · ' . $tage . ' von ' . (int) $n['tage'] . ' Tagen</b><i><u style="width:' . (int) min( 100, round( 100 * $tage / max( 1, (int) $n['tage'] ) ) ) . '%"></u></i></div>' : '<p class="mxfn-h">Alle Geschenke sind freigeschaltet. Danke, dass du dabeibleibst!</p>';
		if ( $wahl ) { $g .= '<p><a class="mxk-btn" href="' . esc_url( mxco_url( array( 'ansicht' => 'geschenke' ) ) ) . '">Wähle jetzt deinen Kurs</a></p>'; }
		$h .= mxfn_s( '🎁 Mein Geschenk', $g );
	}
	return $h;
}

// 52 Wochen
function mxfn_k_woche( $uid ) {
	$s = function_exists( 'mxco_stand' ) ? (array) mxco_stand( $uid ) : array(); $weeks = function_exists( 'mxco_weeks' ) ? (array) mxco_weeks() : array();
	if ( ! $s || ! $weeks ) { return mxfn_leer( 'Du hast das 52-Wochen-Programm noch nicht gestartet. Sobald du Woche 1 beginnst, siehst du hier, wo du stehst.' ); }
	global $wpdb; $cur = count( $s ); $max = count( $weeks ); $wk = $weeks[ $cur ] ?? null; $pct = (int) round( 100 * $cur / max( 1, $max ) );
	$von = wp_date( 'Y-m-d', (int) $s[ $cur - 1 ] ); $tage = 0; $jo = 0;
	if ( function_exists( 'mxco_t' ) ) { $tage = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT tag) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s', $uid, $von ) ); $jo = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) ); }
	$streak = function_exists( 'mxco_streak' ) ? (int) mxco_streak( $uid ) : 0;
	$h = mxfn_z( array( array( '📅', $cur . ' / ' . $max, 'Woche' ), array( '✍️', min( 7, $tage ) . ' / 7', 'Tage diese Woche' ), array( '📖', mxfn_zahl( $jo ), 'Journal-Einträge' ), $streak >= 2 ? array( '🔥', $streak, 'Journal-Tage in Folge' ) : null ) );
	$h .= '<div class="mxfn-fort"><b>' . $pct . ' % vom Jahresweg</b><i><u style="width:' . $pct . '%"></u></i></div>';
	if ( $wk ) { $h .= mxfn_s( 'Deine Woche', mxfn_liste( array_filter( array( '<b>Aufgabe:</b> ' . esc_html( (string) $wk['titel'] ), ! empty( $wk['pfad'] ) ? '<b>Pfad ' . (int) $wk['pfad_nr'] . ':</b> ' . esc_html( (string) $wk['pfad'] ) : '' ) ) ) ); }
	$pw = '';
	foreach ( $weeks as $nr => $x ) { $cl = $nr < $cur ? 'd' : ( (int) $nr === $cur ? 'c' : '' ); $pw .= '<span class="' . $cl . ( in_array( (int) $nr, array( 4, 10, 26, $max ), true ) ? ' m' : '' ) . '" title="' . esc_attr( 'Woche ' . $nr . ': ' . $x['titel'] ) . '">' . (int) $nr . '</span>'; }
	$h .= mxfn_s( 'Alle Wochen', '<div class="mxfn-wo">' . $pw . '</div>', 'Gefüllt = geschafft, hell umrandet = hier bist du gerade.' );
	return $h;
}

// Wochenchallenge: diese und frühere
function mxfn_k_challenge( $uid ) {
	$h = function_exists( 'mxtg_ch_kachel_html' ) ? (string) mxtg_ch_kachel_html( $uid ) : '';
	return '' !== trim( $h ) ? '<div class="mxfn-alt">' . $h . '</div>' : mxfn_leer( 'Gerade läuft keine Wochenchallenge.' );
}

// Logbuch: dieselben Zahlen wie „Im Überblick“ im Logbuch, dazu Lichtblick-Glas (früher Dankbarkeit), Sport, Zyklus und „Was fällt auf?“
function mxfn_k_logbuch( $uid ) {
	$h = ''; $heute = mxfn_heute(); $lb = mxfn_logbuch( $uid ); $w = function_exists( 'mxln_weg' ) ? (array) mxln_weg( $uid ) : array();
	if ( ! empty( $w['z'] ) ) {
		$z = $w['z'];
		$h .= mxfn_z( array( array( '📓', (int) $z['tage'], 'Tage eingetragen' ), array( '🔥', (int) $z['serie'], 'Tage in Folge' ), array( '🙂', null === $z['st7'] ? '–' : mxfn_komma( $z['st7'] ), 'Stimmung (7 Tage, von 5)' ), array( '⚡', null === $z['en7'] ? '–' : mxfn_komma( $z['en7'] ), 'Energie (7 Tage, von 5)' ), array( '✍️', (int) $z['tb'], 'Tagebuch-Einträge' ), array( '🌟', (int) $z['lb'], 'Lichtblicke' ) ) );
		if ( ! (int) $z['tage'] ) { $h .= mxfn_leer( 'Trag im Logbuch ein, wie es dir geht. Nach ein paar Tagen siehst du hier, was dir guttut.' ); }
	}
	// Farbteppich: 12 Wochen Stimmung
	if ( ! empty( $w['tep'] ) ) {
		$f = array( 0 => '', 1 => '#c98a86', 2 => '#dcb48a', 3 => '#e2d595', 4 => '#a8cf98', 5 => '#5fae7e' ); $c = ''; $da = false;
		foreach ( (array) $w['tep'] as $x ) { if ( null === $x ) { $c .= '<i class="z"></i>'; continue; } $v = max( 0, min( 5, (int) round( (float) ( $x['st'] ?? 0 ) ) ) ); if ( $v ) { $da = true; } $c .= '<i' . ( $v ? ' style="background:' . $f[ $v ] . '"' : '' ) . ' title="' . esc_attr( ( $x['l'] ?? '' ) . ( $v ? ' · Stimmung ' . $v . ' von 5' : ' · kein Eintrag' ) ) . '"></i>'; }
		if ( $da ) { $leg = ''; foreach ( array( 1, 2, 3, 4, 5 ) as $v ) { $leg .= '<i style="background:' . $f[ $v ] . '"></i>'; } $h .= mxfn_s( 'Deine Stimmung in 12 Wochen', '<div class="mxfn-tep">' . $c . '</div><p class="mxfn-leg"><span>schwer</span>' . $leg . '<span>richtig gut</span></p>', 'Jedes Feld ist ein Tag, jede Spalte eine Woche (Montag oben).' ); }
	}
	// Sport in 30 Tagen
	$von = mxfn_plus( $heute, -29 ); $sp = array(); $spn = 0; $spm = 0;
	foreach ( $lb as $d => $x ) { if ( (string) $d < $von || ! is_array( $x ) ) { continue; } foreach ( (array) ( $x['f']['sp_m'] ?? array() ) as $s ) { if ( ! is_array( $s ) ) { continue; } $spn++; $m = (int) ( $s['m'] ?? 0 ); $spm += $m; $a = trim( (string) ( $s['a'] ?? '' ) ); $a = '' !== $a ? $a : 'Sport'; $sp[ $a ] = ( $sp[ $a ] ?? 0 ) + max( 1, $m ); } }
	if ( $spn ) { arsort( $sp ); $h .= mxfn_s( 'Sport in 30 Tagen', mxfn_z( array( array( '🏃', $spn, 1 === $spn ? 'Einheit' : 'Einheiten' ), array( '⏱', mxfn_zahl( $spm ), 'Minuten' ) ) ) . mxfn_balken( array_slice( $sp, 0, 6, true ), ' Min.' ) ); }
	// Zyklus (nur wer ihn eingeschaltet hat)
	if ( function_exists( 'mxln_zyklus' ) ) {
		$zy = mxln_zyklus( $heute );
		if ( $zy ) { $hg = function_exists( 'mxln_zy_hg_auswertung' ) && function_exists( 'mxtb_set' ) ? (string) mxln_zy_hg_auswertung( mxtb_set() ) : ''; $h .= mxfn_s( 'Zyklus', '<p class="mxfn-zy">🌙 ' . esc_html( $zy ) . '</p>' . mxfn_d( 'Zyklus und Hintergrund-Stimmung', 'Welcher Aspekt an welchem Zyklustag', $hg ) ); }
	}
	// Lichtblick-Glas
	$gl = (array) ( $w['glas']['l'] ?? array() );
	if ( ! $gl && function_exists( 'mxln_lichtblicke' ) ) { $gl = array_slice( mxln_lichtblicke( $uid, $lb ), 0, 60 ); }
	if ( $gl ) {
		$zl = function ( $l ) { $o = array(); foreach ( $l as $x ) { $o[] = '<small>' . esc_html( mxfn_datum( (string) $x['d'] ) ) . '</small> ' . esc_html( (string) $x['t'] ); } return mxfn_liste( $o ); };
		$h .= mxfn_s( '🌟 Lichtblick-Glas', '<div class="mxfn-glas">' . $zl( array_slice( $gl, 0, 6 ) ) . '</div>' . ( count( $gl ) > 6 ? mxfn_d( 'Weitere Lichtblicke', ( count( $gl ) - 6 ) . ' ältere', '<div class="mxfn-glas">' . $zl( array_slice( $gl, 6 ) ) . '</div>' ) : '' ), 'Alles Gute gesammelt: aus dem Logbuch und aus dem Zähler Dankbarkeit.' );
	}
	// Was fällt auf? (Zusammenhänge)
	if ( function_exists( 'mxtb_muster' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() ) {
		$m = (string) mxtb_muster();
		if ( '' !== trim( wp_strip_all_tags( $m ) ) ) { $h .= mxfn_d( '🔍 Was fällt auf?', 'Zusammenhänge aus deinen Einträgen', ( function_exists( 'mxtb_css' ) ? mxtb_css() : '' ) . '<div class="mxtb mxfn-alt">' . $m . '</div>' ); }
	}
	return '' !== trim( $h ) ? $h : mxfn_leer( 'Trag im Logbuch ein, wie es dir geht. Nach ein paar Tagen siehst du hier, was dir guttut.' );
}

// Ernährung: Tage, Durchschnitt und die letzten Tage gegen dein Tagesziel
function mxfn_essen_tag( $f ) {
	$s = array( 'en' => 0.0, 'pr' => 0.0, 'kh' => 0.0, 'ft' => 0.0 ); $da = false;
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $z ) {
		if ( ! is_array( $z ) ) { continue; }
		if ( isset( $z['it'] ) && is_array( $z['it'] ) ) { $r = (array) mxlm_rechne( $z['it'] ); foreach ( $s as $k => $v ) { if ( isset( $r[ $k ] ) ) { $s[ $k ] += (float) $r[ $k ]; $da = true; } } }
		else { foreach ( array( 'kc' => 'en', 'kh' => 'kh', 'ep' => 'pr', 'fe' => 'ft' ) as $a => $k ) { if ( '' !== (string) ( $z[ $a ] ?? '' ) ) { $s[ $k ] += (float) $z[ $a ]; $da = true; } } }
	}
	return $da ? $s : null;
}
function mxfn_k_essen( $uid ) {
	if ( ! function_exists( 'mxlm_rechne' ) ) { return mxfn_leer( 'Die Ernährung ist gerade nicht verfügbar.' ); }
	$lb = mxfn_logbuch( $uid ); $heute = mxfn_heute(); $tage = array(); $ges = 0;
	foreach ( $lb as $d => $x ) { if ( is_array( $x ) && ! empty( $x['f']['ern_m'] ) ) { $ges++; $tage[ (string) $d ] = $x['f']; } }
	if ( ! $ges ) { return mxfn_leer( 'Trag im Logbuch unter Ernährung ein, was du isst. Dann siehst du hier Kalorien, Eiweiß, Kohlenhydrate und Fett im Vergleich zu deinem Tagesziel.' ); }
	krsort( $tage ); $von7 = mxfn_plus( $heute, -6 ); $n7 = 0; $w = array(); foreach ( $tage as $d => $f ) { if ( $d >= $von7 ) { $n7++; } if ( count( $w ) < 7 ) { $t = mxfn_essen_tag( $f ); if ( $t ) { $w[ $d ] = $t; } } }
	$avg = array( 'en' => 0, 'pr' => 0, 'kh' => 0, 'ft' => 0 ); foreach ( $w as $t ) { foreach ( $avg as $k => $v ) { $avg[ $k ] += $t[ $k ]; } } if ( $w ) { foreach ( $avg as $k => $v ) { $avg[ $k ] = $v / count( $w ); } }
	$h = mxfn_z( array( array( '🥗', $ges, 'Tage eingetragen' ), array( '📆', $n7 . ' / 7', 'Diese Woche' ), $w ? array( '🔥', mxfn_zahl( $avg['en'] ), 'kcal im Schnitt' ) : null, $w ? array( '🥩', mxfn_zahl( $avg['pr'] ) . ' g', 'Eiweiß im Schnitt' ) : null ) );
	if ( ! $w ) { return $h . mxfn_leer( 'Für die Nährwerte fehlen noch Mengen. Trag bei den Mahlzeiten Lebensmittel mit Menge ein.' ); }
	$ziel = array(); if ( function_exists( 'mxlm_bedarf' ) ) { $bd = (array) mxlm_bedarf(); $ziel = (array) ( $bd['w'] ?? array() ); }
	$nm = array( 'en' => array( 'Kalorien', ' kcal', 0 ), 'pr' => array( 'Eiweiß', ' g', 0 ), 'kh' => array( 'Kohlenhydrate', ' g', 1 ), 'ft' => array( 'Fett', ' g', 0 ) ); $bz = '';
	foreach ( $nm as $k => $x ) {
		$z = (float) ( $ziel[ $k ] ?? 0 ); $v = (float) $avg[ $k ]; $pct = $z > 0 ? (int) min( 100, round( 100 * $v / $z ) ) : 0; $ueber = $x[2] && $z > 0 && $v > $z;
		$bz .= '<div class="mxfn-zb' . ( $ueber ? ' ue' : '' ) . '"><span><b>' . esc_html( $x[0] ) . '</b><small>' . mxfn_zahl( $v ) . $x[1] . ( $z > 0 ? ( $x[2] ? ' · höchstens ' : ' · Ziel ' ) . mxfn_zahl( $z ) . $x[1] : '' ) . '</small></span>' . ( $z > 0 ? '<i><u style="width:' . $pct . '%"></u></i>' : '' ) . '</div>';
	}
	$h .= mxfn_s( 'Durchschnitt der letzten ' . count( $w ) . ' eingetragenen Tage', $bz, $ziel ? 'Verglichen mit deinem Tagesziel aus „Mein Bedarf“.' : '' );
	$tb = '<table class="mxfn-t"><tr><th>Tag</th><th>kcal</th><th>Eiweiß</th><th>KH</th><th>Fett</th></tr>';
	foreach ( $w as $d => $t ) { $tb .= '<tr><td>' . esc_html( mxfn_wtag( $d ) . ' ' . mxfn_datum( $d ) ) . '</td><td>' . mxfn_zahl( $t['en'] ) . '</td><td>' . mxfn_zahl( $t['pr'] ) . ' g</td><td>' . mxfn_zahl( $t['kh'] ) . ' g</td><td>' . mxfn_zahl( $t['ft'] ) . ' g</td></tr>'; }
	$h .= mxfn_s( 'Tag für Tag', $tb . '</table>' );
	return $h;
}

// Auswertung aus dem Beobachter mit Zeitraum-Knöpfen (der Inhalt lädt in denselben Kasten nach)
function mxfn_bo_aus( $uid, $g ) {
	if ( ! function_exists( 'mxbo_auswertung_html' ) ) { return ''; }
	$in = (string) mxbo_auswertung_html( $uid, $g ); if ( '' === trim( wp_strip_all_tags( $in ) ) ) { return ''; }
	return ( function_exists( 'mxbo_css' ) ? mxbo_css() : '' ) . '<div class="mxbo mxfn-alt mxfn-aus" data-n="' . esc_attr( wp_create_nonce( 'mxbo' ) ) . '">' . ( function_exists( 'mxbo_bal' ) ? mxbo_bal( $in ) : $in ) . '</div>';
}
// Selbsterkenntnis: dieselben Zahlen wie „In Zahlen“ im Bereich, Rad in Stufen, wie früh du es bemerkst, dazu Aspekte und Trigger im Detail
function mxfn_k_selbst( $uid ) {
	if ( ! function_exists( 'mxbn_weg' ) ) { return mxfn_leer( 'Die Selbsterkenntnis ist gerade nicht verfügbar.' ); }
	$w = (array) mxbn_weg( $uid ); $z = (array) ( $w['z'] ?? array() ); $na = (int) ( $z['a'] ?? 0 );
	$h = mxfn_z( array( array( '🎭', $na, 'Aspektwechsel' ), array( '⚡', (int) ( $w['trig'] ?? 0 ), 'Trigger' ), array( '💭', (int) ( $w['gs'] ?? 0 ), 'Glaubenssätze' ), array( '💬', (int) ( $w['gesp'] ?? 0 ), 'Gespräche' ) ) );
	if ( ! $na && empty( $w['trig'] ) && empty( $w['gs'] ) ) { $h .= mxfn_leer( 'Sobald du in der Selbsterkenntnis einträgst, wer gerade am Steuer ist, siehst du hier deine Entwicklung.' ); }
	// Rad in Stufen
	$st = (array) ( $w['st'] ?? array() ); $nm = function_exists( 'mxbn_stufen' ) ? mxbn_stufen() : array(); $rb = array();
	foreach ( $nm as $i => $n ) { $rb[ ucfirst( $n ) ] = (int) ( $st[ $i ] ?? 0 ); }
	if ( array_sum( $rb ) > 0 ) { $h .= mxfn_s( 'Dein Rad der Aspekte in Stufen', mxfn_balken( $rb ), 'Von fremd (er steuert dich) bis frei: so viele Aspekte stehen auf jeder Stufe.' ); }
	// Vom Mitspieler zum Beobachter: 8 Wochen
	$wo = (array) ( $w['wo'] ?? array() ); $mx = 0; foreach ( $wo as $x ) { $mx = max( $mx, (int) $x['danach'] + (int) $x['mitten'] + (int) $x['davor'] + (int) $x['ohne'] ); }
	if ( $mx > 0 ) {
		$sp = ''; $fa = array( 'davor' => '#2f9d6e', 'mitten' => '#d9a441', 'danach' => '#c2578a', 'ohne' => '#c9c6d6' );
		foreach ( $wo as $x ) { $t = ''; foreach ( $fa as $k => $c ) { $n = (int) $x[ $k ]; if ( $n ) { $t .= '<u style="height:' . round( 100 * $n / $mx, 1 ) . '%;background:' . $c . '" title="' . $n . '"></u>'; } } $sp .= '<div><i>' . $t . '</i><small>' . esc_html( (string) $x['l'] ) . '</small></div>'; }
		$lk = function_exists( 'mxbn_luecken' ) ? mxbn_luecken() : array(); $leg = '';
		foreach ( array( 'davor', 'mitten', 'danach' ) as $k ) { $leg .= '<span><i style="background:' . $fa[ $k ] . '"></i>' . esc_html( $lk[ $k ] ?? $k ) . '</span>'; } $leg .= '<span><i style="background:' . $fa['ohne'] . '"></i>ohne Angabe</span>';
		$h .= mxfn_s( 'Vom Mitspieler zum Beobachter', '<div class="mxfn-sa">' . $sp . '</div><p class="mxfn-leg l">' . $leg . '</p>', 'Wie früh du einen Wechsel bemerkst, Woche für Woche. Je mehr Grün, desto bewusster wählst du.' );
	}
	$h .= mxfn_d( '🎭 Aspekte im Detail', 'Häufigste Aspekte, Situationen, Tageszeit', mxfn_bo_aus( $uid, 'a' ) );
	if ( function_exists( 'mxbo_t_aus_html' ) ) { $t = (string) mxbo_t_aus_html( $uid ); if ( '' !== trim( wp_strip_all_tags( $t ) ) ) { $h .= mxfn_d( '⚡ Trigger im Detail', 'Was dich auslöst', ( function_exists( 'mxbo_css' ) ? mxbo_css() : '' ) . '<div class="mxbo mxfn-alt">' . $t . '</div>' ); } }
	return $h;
}

// Matrix & Realität: Reality Switch, Realitätsbruch, Bewusstseinsbruch, Traumzeichen im Alltag
function mxfn_k_matrix( $uid ) {
	if ( ! function_exists( 'mxbn_rs_ueb' ) ) { return mxfn_leer( 'Matrix & Realität ist gerade nicht verfügbar.' ); }
	$r = (array) mxbn_rs_ueb( $uid ); $n = (array) ( $r['n'] ?? array() ); $nm = array( 's' => array( '🔀', 'Reality Switch' ), 'r' => array( '🧩', 'Realitätsbruch' ), 'b' => array( '⏳', 'Bewusstseinsbruch' ), 't' => array( '🌙', 'Traumzeichen im Alltag' ) );
	if ( function_exists( 'mxbn_rs_arten' ) ) { foreach ( mxbn_rs_arten() as $a ) { if ( isset( $nm[ $a['k'] ] ) ) { $nm[ $a['k'] ][1] = (string) $a['n']; } } }
	$z = array(); $tot = 0; foreach ( $nm as $k => $x ) { $v = (int) ( $n[ $k ] ?? 0 ); $tot += $v; $z[] = array( $x[0], $v, $x[1] ); }
	$h = mxfn_z( $z ); $wo = (int) ( $r['wo'] ?? 0 );
	if ( ! $tot ) { return $h . mxfn_leer( 'Halte in Matrix & Realität fest, wenn etwas plötzlich anders ist. Dann erkennst du hier deine Muster.' ); }
	$l = array(); foreach ( array_slice( (array) ( $r['l'] ?? array() ), 0, 5 ) as $x ) { $tx = trim( (string) ( '' !== (string) $x['t'] ? $x['t'] : $x['w'] ) ); $l[] = '<small>' . esc_html( $x['d'] . ' · ' . ( $nm[ $x['a'] ][1] ?? '' ) ) . '</small> ' . esc_html( function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $tx, 0, 140, ' …' ) : $tx ); }
	$h .= mxfn_s( 'Deine letzten Einträge', '<div class="mxfn-glas">' . mxfn_liste( $l ) . '</div>', $wo ? 'In den letzten 7 Tagen: ' . $wo . ( 1 === $wo ? ' Eintrag.' : ' Einträge.' ) : 'In den letzten 7 Tagen war nichts dabei.' );
	$h .= mxfn_d( '🔍 Reality Switch im Detail', 'Letzte 7 Tage und worum es ging', mxfn_bo_aus( $uid, 's' ) );
	return $h;
}

// Nachtlabor: Zahlen und die letzten 28 Nächte wie „Im Überblick“, dazu Traumkurve und was wirkt
function mxfn_k_nacht( $uid ) {
	$h = ''; $leer = false;
	if ( function_exists( 'mxnn_weg' ) && function_exists( 'mxtr_t' ) ) {
		$w = (array) mxnn_weg( $uid ); $z = (array) ( $w['z'] ?? array() );
		$h .= mxfn_z( array( array( '🌙', (int) ( $z['er'] ?? 0 ), 'Träume erinnert' ), array( '✨', (int) ( $z['klar'] ?? 0 ), 'Klarträume' ), array( '🌗', (int) ( $z['prae'] ?? 0 ), 'Fast klar (präluzid)' ), array( '🚀', (int) ( $z['astral'] ?? 0 ), 'Astralreisen' ), array( '🔥', (int) ( $z['jetzt'] ?? 0 ), 'Nächte in Folge' ), array( '📈', (int) ( $z['quote'] ?? 0 ) . ' %', 'Erinnert (30 Tage)' ) ) );
		if ( ! (int) ( $z['er'] ?? 0 ) ) { $leer = true; $h .= mxfn_leer( 'Hier erscheint deine Auswertung ab deinem ersten Traum: letzte 28 Nächte, Zahlen und was bei dir wirkt.' ); }
		$bd = ''; foreach ( (array) ( $w['band'] ?? array() ) as $x ) { $s = (string) ( $x['s'] ?? '' ); $bd .= '<i class="' . ( 'k' === $s ? 'k' : ( 'e' === $s ? 'e' : ( 'n' === $s ? 'n' : '' ) ) ) . '" title="' . esc_attr( $x['l'] . ' · ' . ( 'k' === $s ? 'Klartraum oder Astralreise' : ( 'e' === $s ? 'Traum erinnert' : ( 'n' === $s ? 'nichts erinnert' : 'kein Eintrag' ) ) ) ) . '"></i>'; }
		if ( ! $leer && '' !== $bd ) { $h .= mxfn_s( 'Letzte 28 Nächte', '<div class="mxfn-28">' . $bd . '</div><p class="mxfn-leg l"><span><i class="k"></i>Klartraum oder Astral</span><span><i class="e"></i>erinnert</span><span><i class="n"></i>nichts erinnert</span></p>' ); }
	}
	if ( ! $leer && function_exists( 'mxnl_kurve_html' ) ) {
		$GLOBALS['mxtr_aus_base'] = mxfn_url( array( 'k' => 'nacht' ) ); $k = (string) mxnl_kurve_html(); unset( $GLOBALS['mxtr_aus_base'] );
		if ( '' !== trim( wp_strip_all_tags( $k ) ) ) { $h .= mxfn_d( '📈 Traumkurve und was wirkt', 'Woche, Monat, Zusammenhänge', '<div class="mxfn-alt">' . $k . '</div>' ); }
	}
	return '' !== trim( $h ) ? $h : mxfn_leer( 'Hier erscheint deine Auswertung ab deinem ersten Traum.' );
}

// Relax & Atmen: BOLT, Atem-Minuten und alle Zähler im Verlauf
function mxfn_k_relax( $uid ) {
	$h = '';
	if ( function_exists( 'mxfz_atmen' ) ) { $a = (string) mxfz_atmen( $uid ); if ( '' !== trim( wp_strip_all_tags( $a ) ) ) { $h .= mxfn_s( '🌬 Atmen', '<div class="mxfn-alt">' . $a . '</div>' ); } }
	if ( function_exists( 'mxz_statistik_html' ) ) {
		$GLOBALS['mxz_ohne_dank'] = 1; $z = (string) mxz_statistik_html( $uid ); unset( $GLOBALS['mxz_ohne_dank'] );
		$z = (string) preg_replace( '#<div class="mxk-card"><h3>Meine Übungen</h3>.*?</div>#s', '', $z, 1 );
		if ( '' !== trim( wp_strip_all_tags( $z ) ) ) { $h .= mxfn_s( '🧘 Deine Zähler im Verlauf', '<div class="mxfn-alt">' . $z . '</div>', 'Serie, Woche und Gesamt für jeden Zähler.' ); }
	}
	return '' !== trim( $h ) ? $h : mxfn_leer( 'Sobald du atmest, meditierst oder einen Zähler antippst, siehst du hier deinen Verlauf.' );
}
function mxfn_k_ruhepol( $uid ) {
	$h = function_exists( 'mxfz_ruhepol' ) ? (string) mxfz_ruhepol( $uid ) : '';
	return '' !== trim( $h ) ? '<div class="mxfn-alt">' . $h . '</div>' : mxfn_leer( 'Mach im Ruhepol deinen ersten Check, dann siehst du hier deinen Wert und deinen Verlauf.' );
}

function mxfn_karte( $uid, $k ) {
	$ks = mxfn_kacheln( $uid ); if ( ! isset( $ks[ $k ] ) ) { return ''; }
	$fn = 'mxfn_k_' . $k; if ( ! function_exists( $fn ) ) { return ''; }
	// Fällt ein Bereich aus, bleibt die Seite stehen und nur diese Karte sagt Bescheid
	try { return (string) $fn( $uid ); } catch ( \Throwable $e ) { if ( function_exists( 'error_log' ) ) { error_log( 'Matrixxer Core, Mein Fortschritt, Karte ' . $k . ': ' . $e->getMessage() ); } return mxfn_leer( 'Diese Auswertung ist gerade nicht verfügbar. Bitte versuche es später noch einmal.' ); }
}
// Karte nachladen: die Seite selbst wird mit mxfn_k aufgerufen und liefert nur die Karte (so stimmen Adressen und Rechte wie auf der Seite)
add_action( 'template_redirect', function () {
	if ( empty( $_POST['mxfn_k'] ) || ! is_user_logged_in() ) { return; }
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) ( $_POST['n'] ?? '' ) ) ), 'mxfn' ) ) { wp_send_json_error( array( 'm' => 'abgelaufen' ) ); }
	$k = mxfn_alias( sanitize_key( wp_unslash( (string) $_POST['mxfn_k'] ) ) ); $uid = get_current_user_id();
	nocache_headers(); $h = mxfn_karte( $uid, $k );
	if ( '' === trim( $h ) ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => $h ) );
}, 0 );

// ---------------------------------------------------------------------------
// Die Seite
// ---------------------------------------------------------------------------
function mxfn_html( $uid ) {
	$uid = (int) $uid; $ks = mxfn_kacheln( $uid ); $b = mxfn_blick( $uid );
	$auf = mxfn_alias( isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : '' ); if ( ! isset( $ks[ $auf ] ) ) { $auf = ''; }
	$kh = ''; $n = count( $ks ); $i = 0;
	foreach ( $ks as $k => $x ) {
		$i++; $br = ( $n % 2 && $i === $n ) ? ' br' : '';
		$kh .= '<button type="button" class="mxfn-k' . $br . '" data-k="' . esc_attr( $k ) . '" data-t="' . esc_attr( $x[0] . ' ' . $x[1] ) . '" style="--c:' . esc_attr( $x[3] ) . ';--p:' . esc_attr( mxfn_hell( $x[3] ) ) . '" aria-haspopup="dialog"><span class="i" aria-hidden="true">' . $x[0] . '</span><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small><span class="ch" aria-hidden="true">›</span></button>';
	}
	$neu = ! $b['tage'];
	$bl = mxfn_z( array( array( '🔥', $b['serie'], 1 === $b['serie'] ? 'Tag in Folge' : 'Tage in Folge' ), array( '🌱', mxfn_zahl( $b['tage'] ), 'Aktive Tage' ), array( '⭐', $b['level'] ? $b['level'] : '–', $b['lname'] ? 'Level · ' . $b['lname'] : 'Level' ), array( '📅', $b['woche'] ? $b['woche'] . ' / ' . $b['wmax'] : '–', $b['woche'] ? 'Woche' : '52 Wochen: noch nicht gestartet' ) ) );
	return mxfn_css() . '<div class="mxfn" id="mxfn" data-u="' . esc_url( mxfn_url() ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxfn' ) ) . '" data-auf="' . esc_attr( $auf ) . '" data-bz="' . esc_attr( isset( $_GET['bz'] ) ? sanitize_key( wp_unslash( $_GET['bz'] ) ) : '' ) . '" data-bo="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">'
		. '<div class="mxfn-top"><div class="mxfn-intro"><h2>📈 Mein Fortschritt</h2><p>' . ( $neu ? 'Hier sammelt sich alles, was du einträgst. Mach heute deinen ersten Eintrag, dann füllen sich die Zahlen.' : 'Alle deine Auswertungen an einem Ort. Tippe eine Kachel an.' ) . '</p></div>'
		. '<div class="mxfn-blick"><span class="mxfn-bt">Auf einen Blick</span>' . $bl . '</div></div>'
		. '<div class="mxfn-2"><div class="mxfn-ks">' . $kh . '</div>'
		. '<div class="mxfn-ov" hidden><div class="mxfn-sh" role="dialog" aria-modal="true" aria-labelledby="mxfn-tt"><div class="mxfn-shk"><b id="mxfn-tt"></b><button type="button" class="mxfn-x" aria-label="Schließen">&#10005;</button></div><div class="mxfn-shb"></div></div></div></div>'
		. '</div>' . mxfn_js();
}
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'bereich' === $ans && function_exists( 'mxco_url' ) ? mxfn_html( $uid ) : $x; }, 20, 3 );

function mxfn_css() {
	return '<style>' . <<<'CSS'
.mxfn{color:#14112b;margin:0 0 18px}.mxfn *{box-sizing:border-box}
.mxfn-top{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin:0 0 14px}
.mxfn-intro{padding:14px 16px;border-radius:20px;background:#7c5cff;color:#fff}.mxfn-intro h2{margin:0 0 2px;font-size:21px;line-height:1.2;color:#fff!important;text-align:left}.mxfn-intro p{margin:0;font-size:14px;line-height:1.4;color:#fff!important;opacity:.95;text-align:left}
.mxfn-blick{padding:10px 12px 12px;border-radius:20px;background:#fff;border:2px solid #64748b}.mxfn-bt{display:block;margin:0 0 8px;font-size:12.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#475569}
.mxfn-z{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px}.mxfn-blick .mxfn-z{margin:0}
.mxfn-z>div{display:grid;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;column-gap:8px;align-items:center;padding:9px 10px;border-radius:14px;background:var(--p,#f1f5f9);border:1px solid rgba(20,17,43,.1)}
.mxfn-z i{grid-row:1/3;font-style:normal;font-size:22px;line-height:1}.mxfn-z b{font-size:19px;line-height:1.15;color:#14112b;overflow-wrap:anywhere}.mxfn-z small{font-size:12px;line-height:1.25;color:#5a567a}
@media(max-width:699px){.mxfn-z>div:last-child:nth-child(odd){grid-column:1/-1}}
@media(min-width:700px){.mxfn-z{grid-template-columns:repeat(4,minmax(0,1fr))}.mxfn-z.s3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxfn-z.s2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxfn-z.s1{grid-template-columns:minmax(0,1fr)}.mxfn-z.s4>div:last-child:nth-child(4n+1),.mxfn-z.s3>div:last-child:nth-child(3n+1){grid-column:1/-1}}
@media(min-width:1000px){.mxfn-top{grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:18px;align-items:stretch}.mxfn-intro{display:flex;flex-direction:column;justify-content:center;padding:18px 22px}.mxfn-intro h2{font-size:24px}}
.mxfn-ks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-content:start}
.mxfn-ks .mxfn-k,.mxfn-ks .mxfn-k:hover,.mxfn-ks .mxfn-k:focus{position:relative;display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:3px;min-height:112px;width:100%;margin:0;padding:12px 26px 12px 14px;border-radius:16px!important;border:1.5px solid var(--c)!important;border-top:7px solid var(--c)!important;background:var(--p)!important;color:#14112b!important;text-align:left;font:inherit;cursor:pointer;box-shadow:none!important;-webkit-tap-highlight-color:transparent;text-transform:none;letter-spacing:0}
.mxfn-ks .mxfn-k:focus-visible{outline:3px solid var(--c);outline-offset:2px}
.mxfn-k .i{font-size:26px;line-height:1.1}.mxfn-k b{font-size:15.5px;line-height:1.2;color:#14112b}.mxfn-k small{font-size:12.5px;line-height:1.3;color:#4d4a68;font-weight:400}
.mxfn-k .ch{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:22px;line-height:1;color:var(--c);font-weight:700}
.mxfn-k.br{grid-column:1/-1;min-height:84px}
.mxfn-ks .mxfn-k.on{background:#fff!important;box-shadow:0 0 0 3px var(--c)!important}
.mxfn-ov{position:fixed;inset:0;z-index:99999;display:flex;align-items:flex-end;justify-content:center;background:rgba(10,8,28,.6)}.mxfn-ov[hidden]{display:none!important}
.mxfn-sh{display:flex;flex-direction:column;width:100%;max-width:820px;max-height:calc(100vh - 130px);max-height:calc(100dvh - 130px);border-radius:22px 22px 0 0;background:#fff;border:2px solid var(--c,#64748b);border-bottom:0;overflow:hidden;color:#14112b}
.mxfn-shk{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 10px 10px 16px;background:var(--c,#64748b);color:#fff;flex:none}.mxfn-shk b{font-size:17px;line-height:1.25;color:#fff}
.mxfn-shk .mxfn-x,.mxfn-shk .mxfn-x:hover,.mxfn-shk .mxfn-x:focus{flex:none;width:40px;height:40px;padding:0;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.22)!important;color:#fff!important;font-size:18px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxfn-shb{flex:1 1 auto;overflow:auto;-webkit-overflow-scrolling:touch;padding:14px 14px calc(120px + env(safe-area-inset-bottom));background:#fff}
@media(min-width:700px){.mxfn-ov{align-items:center;padding:20px}.mxfn-sh{border-radius:22px;border-bottom:2px solid var(--c,#64748b);max-height:88vh}.mxfn-shb{padding:18px 20px 20px}}
@media(min-width:1000px){.mxfn-2{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:18px;align-items:start}
.mxfn-ov,.mxfn-ov[hidden]{position:sticky;top:90px;inset:auto;z-index:1;display:block!important;padding:0;background:none}.mxfn-sh{max-width:none;max-height:none;border-radius:20px}.mxfn-shb{max-height:calc(100vh - 190px);min-height:420px}.mxfn-x{display:none!important}.mxfn-shk{padding:11px 16px}}
.mxfn-lade{display:flex;align-items:center;justify-content:center;gap:10px;min-height:160px;color:#5a567a;font-size:14px}.mxfn-lade:before{content:"";width:22px;height:22px;border-radius:50%;border:3px solid var(--p,#e5e7eb);border-top-color:var(--c,#64748b);animation:mxfn-d .8s linear infinite}@keyframes mxfn-d{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.mxfn-lade:before{animation:none}}
.mxfn-shb .mxfn-z>div{background:var(--p)}
.mxfn-leer{margin:0 0 12px;padding:14px;border-radius:14px;background:var(--p,#f1f5f9);border:1px dashed var(--c,#64748b);font-size:14.5px;line-height:1.45;color:#14112b}
.mxfn-s{margin:0 0 14px}.mxfn-s>h4{margin:0 0 8px;padding:0 0 0 10px;border-left:5px solid var(--c,#64748b);font-size:15.5px;line-height:1.3;color:#14112b!important}
.mxfn-h{margin:0 0 8px;font-size:13px;line-height:1.4;color:#5a567a!important}
.mxfn-d{margin:0 0 10px;border:1.5px solid var(--c,#64748b);border-radius:14px;background:#fff;overflow:hidden}.mxfn-d>summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 14px;background:var(--p,#f1f5f9);cursor:pointer;list-style:none}.mxfn-d>summary::-webkit-details-marker{display:none}
.mxfn-d>summary span{display:flex;flex-direction:column;min-width:0}.mxfn-d>summary b{font-size:15px;line-height:1.25;color:#14112b}.mxfn-d>summary small{font-size:12.5px;line-height:1.3;color:#5a567a}
.mxfn-d>summary:after{content:"";flex:none;width:9px;height:9px;border-right:2.5px solid var(--c,#64748b);border-bottom:2.5px solid var(--c,#64748b);transform:rotate(45deg);margin:-4px 4px 0 0;transition:transform .15s}.mxfn-d[open]>summary:after{transform:rotate(225deg);margin-top:4px}
.mxfn-di{padding:12px 14px}.mxfn-di>:last-child{margin-bottom:0}
.mxfn-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:0 0 12px;padding:4px;border-radius:14px;background:var(--p,#f1f5f9)}
.mxfn-tabs button,.mxfn-tabs button:hover,.mxfn-tabs button:focus{min-height:42px;margin:0;padding:6px 4px;border-radius:11px!important;border:0!important;background:transparent!important;color:#14112b!important;font:inherit;font-weight:700;font-size:14.5px;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}
.mxfn-tabs button.on,.mxfn-tabs button.on:hover,.mxfn-tabs button.on:focus{background:var(--c,#64748b)!important;color:#fff!important}
.mxfn-tp[hidden]{display:none!important}
.mxfn-fort{margin:0 0 12px}.mxfn-fort b{display:block;margin:0 0 5px;font-size:14.5px;color:#14112b}.mxfn-fort i,.mxfn-zb i,.mxfn-b i{display:block;height:10px;border-radius:6px;background:rgba(20,17,43,.1);overflow:hidden}.mxfn-fort u,.mxfn-zb u,.mxfn-b u{display:block;height:100%;border-radius:6px;background:var(--c,#64748b);text-decoration:none}
.mxfn-ck,.mxfn-l,.mxfn-lv{list-style:none!important;margin:0 0 10px!important;padding:0!important}
.mxfn-ck li{display:flex;gap:9px;align-items:flex-start;margin:0;padding:8px 0;border-top:1px solid rgba(20,17,43,.08);font-size:14.5px;line-height:1.35;color:#14112b}.mxfn-ck li:first-child{border-top:0}.mxfn-ck li i{font-style:normal;flex:none}.mxfn-ck li.ok span{color:#5a567a}
.mxfn-l li{margin:0;padding:7px 0;border-top:1px solid rgba(20,17,43,.08);font-size:14.5px;line-height:1.4;color:#14112b;overflow-wrap:anywhere}.mxfn-l li:first-child{border-top:0}.mxfn-l small{color:#5a567a;font-size:12.5px}
.mxfn-glas .mxfn-l li{padding:9px 12px;margin:0 0 6px;border:0;border-radius:12px;background:var(--p,#f1f5f9)}.mxfn-glas .mxfn-l small{display:block}
.mxfn-st{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxfn-st span{display:flex;flex-direction:column;align-items:center;gap:2px;padding:8px 4px;border-radius:12px;background:var(--p,#f1f5f9)}.mxfn-st small{font-size:12px;color:#5a567a}.mxfn-st b{font-size:24px;line-height:1.1}
.mxfn-7{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;margin:0 0 14px}.mxfn-7 span{display:flex;flex-direction:column;align-items:center;gap:4px}.mxfn-7 i{display:flex;align-items:center;justify-content:center;width:100%;max-width:40px;aspect-ratio:1;border-radius:50%;border:2px solid rgba(20,17,43,.18);font-style:normal;font-weight:800;color:#fff}.mxfn-7 .an i{background:var(--c,#64748b);border-color:var(--c,#64748b)}.mxfn-7 small{font-size:12px;color:#5a567a}.mxfn-7 .h small{font-weight:800;color:#14112b}
.mxfn-bs{display:grid;gap:7px}.mxfn-b{display:grid;grid-template-columns:minmax(0,34%) minmax(0,1fr) auto;gap:8px;align-items:center;font-size:14px}.mxfn-b span{overflow-wrap:anywhere;color:#14112b}.mxfn-b b{min-width:26px;text-align:right;color:#14112b}
.mxfn-zb{margin:0 0 10px}.mxfn-zb span{display:flex;justify-content:space-between;gap:8px;align-items:baseline;margin:0 0 4px}.mxfn-zb b{font-size:14.5px;color:#14112b}.mxfn-zb small{font-size:12.5px;color:#5a567a;text-align:right}.mxfn-zb.ue u{background:#b3261e}
.mxfn-t{width:100%;border-collapse:collapse;font-size:13.5px}.mxfn-t th,.mxfn-t td{padding:7px 4px;text-align:right;border-bottom:1px solid rgba(20,17,43,.1);color:#14112b;background:none}.mxfn-t th:first-child,.mxfn-t td:first-child{text-align:left}.mxfn-t th{font-size:12.5px;color:#5a567a;font-weight:700}
.mxfn-ab{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:8px}.mxfn-ab>div{text-align:center;padding:10px 6px;border-radius:14px;border:1px solid rgba(20,17,43,.14);background:#fff;font-size:12px;line-height:1.3}.mxfn-ab em{display:block;font-style:normal;font-size:26px;line-height:1.1;margin:0 0 4px}.mxfn-ab b{display:block;font-size:13px;color:#14112b;margin:0 0 2px}.mxfn-ab small{display:block;color:#5a567a}
.mxfn-ab .an{border-color:var(--c,#64748b);background:var(--p,#f1f5f9)}.mxfn-ab .aus em{filter:grayscale(1);opacity:.55}
.mxfn-lv li{display:flex;justify-content:space-between;gap:10px;margin:0;padding:7px 9px;border-radius:9px;font-size:14px;color:#14112b}.mxfn-lv li.am{background:var(--p,#f1f5f9);font-weight:700;box-shadow:inset 0 0 0 1.5px var(--c,#64748b)}.mxfn-lv li.ok{color:#5a567a}
.mxfn-wo{display:flex;flex-wrap:wrap;gap:5px}.mxfn-wo span{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;padding:0 4px;border-radius:14px;font-size:11.5px;border:1px solid rgba(20,17,43,.25);color:#5a567a}.mxfn-wo .d{background:var(--c,#64748b);border-color:var(--c,#64748b);color:#fff}.mxfn-wo .c{background:var(--p,#f1f5f9);border:2.5px solid var(--c,#64748b);color:#14112b;font-weight:800}.mxfn-wo .m{border-style:double;border-width:3px}
.mxfn-tep{display:grid;grid-auto-flow:column;grid-template-rows:repeat(7,1fr);gap:3px;max-width:420px}.mxfn-tep i{display:block;aspect-ratio:1;border-radius:4px;background:rgba(20,17,43,.08)}.mxfn-tep i.z{background:none}
.mxfn-leg{display:flex;align-items:center;gap:5px;margin:8px 0 0;font-size:12px;color:#5a567a!important}.mxfn-leg i{display:inline-block;width:14px;height:14px;border-radius:4px}.mxfn-leg.l{flex-wrap:wrap;gap:6px 14px}.mxfn-leg.l span{display:inline-flex;align-items:center;gap:5px}
.mxfn-28{display:grid;grid-template-columns:repeat(14,minmax(0,1fr));gap:4px}.mxfn-28 i,.mxfn-leg i.k,.mxfn-leg i.e,.mxfn-leg i.n{background:#fff;border:1.5px solid rgba(20,17,43,.18)}.mxfn-28 i{display:block;aspect-ratio:1;border-radius:6px}
.mxfn-28 i.k,.mxfn-leg i.k{background:#e2b93b;border-color:#b98f12}.mxfn-28 i.e,.mxfn-leg i.e{background:var(--c,#2f47a8);border-color:var(--c,#2f47a8)}.mxfn-28 i.n,.mxfn-leg i.n{background:rgba(20,17,43,.12);border-color:rgba(20,17,43,.12)}
.mxfn-sa{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:6px;align-items:end}.mxfn-sa>div{display:flex;flex-direction:column;align-items:center;gap:4px}.mxfn-sa i{display:flex;flex-direction:column-reverse;justify-content:flex-start;width:100%;max-width:34px;height:110px;border-radius:6px;background:rgba(20,17,43,.06);overflow:hidden}.mxfn-sa u{display:block;width:100%;text-decoration:none}.mxfn-sa small{font-size:11px;color:#5a567a}
.mxfn-zy{margin:0 0 8px;padding:10px 12px;border-radius:12px;background:var(--p,#f1f5f9);font-size:14.5px;color:#14112b!important}
.mxfn-alt{color:#14112b}.mxfn-alt .mxk-card,.mxfn-alt .mxa-ber-sec,.mxfn-alt .mxbo-card,.mxfn-alt .mxst-card{background:#fff!important;color:#14112b!important;border:1px solid rgba(20,17,43,.14)!important;border-radius:14px!important;box-shadow:none!important;margin:0 0 10px!important}
.mxfn-alt h3,.mxfn-alt h4,.mxfn-alt p,.mxfn-alt li,.mxfn-alt td,.mxfn-alt th,.mxfn-alt span,.mxfn-alt b,.mxfn-alt small,.mxfn-alt .mxk-small{color:#14112b}.mxfn-alt h3{font-size:16px;margin-top:0}.mxfn-alt .mxk-small,.mxfn-alt small{color:#5a567a!important}
.mxfn-alt .mxkf-zu{display:none}
CSS
		. '</style>';
}
function mxfn_js() {
	return '<script>' . <<<'JS'
(function(){var w=document.getElementById("mxfn");if(!w||w.getAttribute("data-i"))return;w.setAttribute("data-i","1");
var ov=w.querySelector(".mxfn-ov"),sh=w.querySelector(".mxfn-sh"),bd=w.querySelector(".mxfn-shb"),tt=document.getElementById("mxfn-tt"),U=w.getAttribute("data-u"),N=w.getAttribute("data-n"),BO=w.getAttribute("data-bo"),BZ=w.getAttribute("data-bz")||"",cache={},akt="",von=null;
var mq=window.matchMedia?window.matchMedia("(min-width:1000px)"):null;function breit(){return !!(mq&&mq.matches)}
// Skripte aus nachgeladenen Karten laufen lassen
function laufen(el){[].slice.call(el.querySelectorAll("script")).forEach(function(s){var n=document.createElement("script");n.text=s.textContent;s.parentNode.replaceChild(n,s)})}
function zeig(k,html){if(akt!==k)return;bd.innerHTML=html;bd.scrollTop=0;laufen(bd)}
function fehler(k){zeig(k,'<p class="mxfn-leer">Das hat gerade nicht geklappt. Bitte tippe die Kachel noch einmal an.</p>')}
function lade(k){if(cache[k]){zeig(k,cache[k]);return}bd.innerHTML='<div class="mxfn-lade">Lädt …</div>';var f=new FormData();f.append("mxfn_k",k);f.append("n",N);if(BZ&&k==="tag")f.append("bz",BZ);
fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data&&j.data.html){cache[k]=j.data.html;zeig(k,j.data.html)}else fehler(k)}).catch(function(){fehler(k)})}
function auf(k,ohne){var b=w.querySelector('.mxfn-k[data-k="'+k+'"]');if(!b)return;akt=k;var c=b.style.getPropertyValue("--c"),p=b.style.getPropertyValue("--p");sh.style.setProperty("--c",c);sh.style.setProperty("--p",p);tt.textContent=b.getAttribute("data-t");
w.querySelectorAll(".mxfn-k").forEach(function(x){x.classList.toggle("on",x===b)});ov.hidden=false;
if(breit()){sh.setAttribute("aria-modal","false")}else{sh.setAttribute("aria-modal","true");document.documentElement.style.overflow="hidden";if(!ohne){von=b;w.querySelector(".mxfn-x").focus()}}lade(k)}
function zu(){if(breit())return;ov.hidden=true;document.documentElement.style.overflow="";w.querySelectorAll(".mxfn-k.on").forEach(function(x){x.classList.remove("on")});akt="";if(von){von.focus();von=null}}
w.addEventListener("click",function(e){var t=e.target;
var k=t.closest(".mxfn-k");if(k&&w.contains(k)){auf(k.getAttribute("data-k"));return}
if(t.closest(".mxfn-x")||t===ov){zu();return}
var tb=t.closest(".mxfn-tabs button");if(tb){var p=tb.getAttribute("data-t");tb.parentNode.querySelectorAll("button").forEach(function(x){var on=x===tb;x.classList.toggle("on",on);x.setAttribute("aria-pressed",on?"true":"false")});bd.querySelectorAll(".mxfn-tp").forEach(function(x){x.hidden=x.getAttribute("data-t")!==p});return}
// Zeitraum-Knöpfe der Beobachter-Auswertung: der Inhalt lädt im selben Kasten nach
var ab=t.closest('.mxfn-aus button[data-act="aus"]');if(ab&&!ab.disabled){e.preventDefault();var box=ab.closest(".mxfn-aus"),f=new FormData();f.append("action","mxbo_aus");f.append("p",ab.getAttribute("data-p"));f.append("o",ab.getAttribute("data-o"));f.append("n",box.getAttribute("data-n"));
fetch(BO,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){var z=box.querySelector("[id=mxbo-aus-in]");if(z)z.innerHTML=j.data.html}})}});
document.addEventListener("keydown",function(e){if("Escape"===e.key&&!ov.hidden)zu()});
var start=w.getAttribute("data-auf");
if(start){auf(start,true)}else if(breit()){var b=w.querySelector(".mxfn-k");if(b)auf(b.getAttribute("data-k"),true)}
if(mq){var um=function(){if(breit()){document.documentElement.style.overflow="";if(!akt){var b=w.querySelector(".mxfn-k");if(b)auf(b.getAttribute("data-k"),true)}}else if(akt&&!start){ov.hidden=true;w.querySelectorAll(".mxfn-k.on").forEach(function(x){x.classList.remove("on")});akt=""}};if(mq.addEventListener)mq.addEventListener("change",um);else if(mq.addListener)mq.addListener(um)}
})();
JS
		. '</script>';
}
