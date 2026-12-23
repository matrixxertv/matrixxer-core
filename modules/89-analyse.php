<?php
/**
 * Matrixxer Core: Persönliche Analyse (Praefix mxan_). Fuer alle Mitglieder, nur fuer die eigenen Daten und nur mit Haken je Datenquelle.
 * Alma liest die eigenen Daten der letzten 120 Tage (Träume auch ältere) und schreibt eine Auswertung (kein Chat). Per Knopf, auf Wunsch auch einmal pro Woche automatisch.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxan_ok() { return is_user_logged_in() && function_exists( 'mxw_claude' ); } // die KI ist da (Freigaben ansehen und abwählen darf jede Person)
// „Meine Analyse“ ansehen und schreiben lassen: gehört zum Mentor Portal (Paket oder ein Bereich außer Ruhepol).
// Bis zur Freigabe (Option mxp_frei_analyse = 1 oder ab 27.11.2026) kommt wie bei den anderen Bereichen nur die Leitung hinein.
function mxan_zugang( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( $uid < 1 || ! function_exists( 'mxw_claude' ) ) { return false; }
	if ( user_can( $uid, 'manage_options' ) ) { return true; }
	if ( ! function_exists( 'mxp_hat_zugang' ) || ! function_exists( 'mxp_gesperrt_keys' ) ) { return false; }
	if ( ! function_exists( 'mxp_freigaben' ) || ! in_array( 'analyse', mxp_freigaben(), true ) ) { return false; } // öffnet nur nach schriftlicher Freigabe
	if ( function_exists( 'mxp_hat_paket' ) && mxp_hat_paket( $uid ) ) { return true; }
	foreach ( mxp_gesperrt_keys() as $k ) { if ( mxp_hat_zugang( $k, $uid ) ) { return true; } }
	return false;
}
// Datenquellen, die die KI nutzen darf. Jede einzelne muss von der Person selbst angehakt werden (Einstellungen → KI-Analyse)
function mxan_quellen() {
	$q = array(
		'beo' => array( '🎭 Beobachter', 'Zähler, Aspekte, Wechselstellen, Reality Switches', function_exists( 'mxbo_alle' ) ),
		'glaub' => array( '💭 Glaubenssätze', 'Deine gesammelten Sätze mit Thema, Aspekt und Herkunft', function_exists( 'mxbo_alle' ) ),
		'trig' => array( '⚡ Trigger', 'Deine Trigger mit Auslöser, Reaktion und Aspekt', function_exists( 'mxbo_t_alle' ) ),
		'notiz' => array( '📝 Eigene Beobachtungen', 'Deine privaten Notizen im Beobachter', function_exists( 'mxbo_alle' ) ),
		'gesp' => array( '🤝 Gespräche mit Aspekten', 'Versöhnung und Führung', function_exists( 'mxbo_alle' ) ),
		'dl' => array( '🌀 Deep Dives und Heilungsverlauf', 'Deine Deep Dives im Beobachter und wie sich Belastung und Glaube verändert haben', function_exists( 'mxdk_laden' ) ),
		'traum' => array( '🌙 Traumjournal', 'Träume, Klarheit, Eindrücke und Schlafangaben', function_exists( 'mxtr_t' ) ),
		'vors' => array( '🌠 Intentionen für die Nacht', 'Deine Absichten vor dem Einschlafen', function_exists( 'mxtr_t' ) ),
		'zeichen' => array( '🔮 Traumzeichen', 'Wiederkehrende Symbole aus deinen Träumen', function_exists( 'mxtr_t' ) ),
		'nacht' => array( '🧪 Nachtlabor', 'An welchen Tagen du Übungen abgehakt hast', function_exists( 'mxnl_ticks' ) ),
		'stimm' => array( '😊 Stimmung und Tageseindrücke', 'Smileys tagsüber und abends', function_exists( 'mxtg_daten' ) ),
		'@logbuch' => array(),
		'wochen' => array( '📅 52-Wochen-Journal', 'Deine Journal-Einträge im Wochenprogramm', function_exists( 'mxco_t' ) ),
		'austausch' => array( '💬 Austausch und Antworten', 'Deine Beiträge und Antworten im BaseCamp', function_exists( 'mxax_t' ) || function_exists( 'mxco_t' ) ),
		'zaehl' => array( '🔢 Zähler und Atmen', 'Reality Check, Meditation, Atemübungen und Bestzeiten', function_exists( 'mxz_t' ) ),
		'ruhepol' => array( '🕊 Ruhepol', 'Dein Ruhepol-Wert, der Gesamt-Stress im Wochen-Check und wie oft du geübt hast (nur Zahlen)', function_exists( 'mxst_daten' ) ),
		'kurse' => array( '🎓 Kurse, Mediathek, Abzeichen', 'Erledigte Lektionen und erreichte Abzeichen', function_exists( 'mxk_t' ) || function_exists( 'mxcb_pruefe' ) ),
		'medial' => array( '👁 Medialität', 'Deine Übungen mit Ergebnis und Notiz', function_exists( 'mxme_liste' ) ),
		'schnell' => array( '⚡ Schnelleinträge', 'Erkenntnisse, Wahrnehmungen, Synchronizitäten, Erfolge und Notizen', function_exists( 'mxqe_eigene' ) ),
		'widerst' => array( '🧱 Widerstände', 'Wogegen du dich gewehrt hast und was sich gelöst hat', function_exists( 'mxbn_ws_liste' ) ),
		'deutung' => array( '🔎 Traumdeutungen', 'Deine gespeicherten Traumdeutungen', function_exists( 'mxtd_ablegen' ) ),
		'saetze' => array( '💛 Tragende Sätze und Stärken', 'Dein tragender Satz, alte und neue Sätze, deine Stärken', function_exists( 'mxen_zeilen' ) ),
		'themen' => array( '🧭 Meine Themen mit Alma', 'Deine Themen, ihr Stand und wie stark sie dich vorher und nachher belastet haben', function_exists( 'mxth_meine' ) ),
		'grundkurs' => array( '🎓 Grundkurs', 'Wo du stehst, deine Antworten und deine Übungen', function_exists( 'mxagk_ue_alle' ) ),
		'alma' => array( '🦋 Gespräche mit Alma', 'Almas Notizen und deine Nachrichten an sie', function_exists( 'mxtf_ok' ) ),
		'luna' => array( '🌙 Gespräche mit Luna', 'Lunas Notizen und deine Nachrichten an sie', function_exists( 'mxkt_ok' ) ),
		'frueher' => array( '📈 Deine früheren Analysen', 'Damit Alma sieht, was sich seit dem letzten Mal verändert hat', true ),
	);
	if ( function_exists( 'mxtb_bausteine' ) ) { // Logbuch: jeder Baustein einzeln, z. B. Beziehung
		$lb = array( 'lb_basis' => array( '📓 Logbuch: Stimmung, Energie und Freitext', 'Smiley-Stimmung, Energie und dein Text zum Tag', true ) );
		foreach ( mxtb_bausteine() as $bid => $b ) { if ( 'trigger' === $bid ) { continue; } $kurz = preg_split( '/(?<=[.?!])\s/u', (string) $b[2] ); $lb[ 'lb_' . $bid ] = array( $b[0] . ' Logbuch: ' . $b[1], trim( (string) ( $kurz[0] ?? '' ) ), true ); }
		if ( isset( $lb['lb_zyklus'] ) ) { $lb['lb_intim'] = array( '💞 Logbuch: Intimität', 'Tage mit Intimität und die Lust auf Sex. Eigener Haken, unabhängig vom Zyklus.', true ); }
		$lb['lb_eigen'] = array( '✏️ Logbuch: Eigene Felder', 'Felder, die du dir selbst im Logbuch angelegt hast', true );
		$neu = array(); foreach ( $q as $k => $x ) { if ( '@logbuch' === $k ) { $neu += $lb; } else { $neu[ $k ] = $x; } } $q = $neu;
	} else { unset( $q['@logbuch'] ); }
	return array_filter( $q, function ( $x ) { return ! empty( $x[2] ); } );
}
// Gespeicherte Freigaben der Person. Ohne gespeicherte Einstellung ist NICHTS erlaubt (nur die Administratorin hat vorab alles freigegeben)
function mxan_einst( $uid ) {
	$e = get_user_meta( $uid, 'mxan_ok', true );
	if ( is_array( $e ) && isset( $e['q'] ) ) { return $e + array( 'profil' => 0, 'auto' => 0 ); }
	if ( user_can( (int) $uid, 'manage_options' ) ) { return array( 'q' => array_keys( mxan_quellen() ), 'profil' => 1, 'auto' => 1, 'ts' => 0 ); }
	return array( 'q' => array(), 'profil' => 0, 'auto' => 0, 'ts' => 0 );
}
function mxan_erlaubt( $uid ) { $e = mxan_einst( $uid ); $v = array(); foreach ( array_keys( mxan_quellen() ) as $k ) { $v[ $k ] = in_array( $k, (array) $e['q'], true ); } return $v; }
// Logbuch-Eintraege auf die erlaubten Bausteine kuerzen
function mxan_lb_filter( $lb, $E ) {
	$map = array( 'ern_m' => 'ernaehrung', 'sp_m' => 'sport', 'mi_z' => 'mittel', 'pr_n' => 'praxis' );
	foreach ( mxtb_bausteine() as $bid => $b ) { foreach ( array_keys( $b[3] ) as $k ) { $map[ $k ] = $bid; } }
	$o = array();
	foreach ( $lb as $d => $x ) {
		if ( ! is_array( $x ) ) { continue; } $n = array();
		if ( $E( 'lb_basis' ) ) { foreach ( array( 'st', 'en', 'tx' ) as $k ) { if ( isset( $x[ $k ] ) ) { $n[ $k ] = $x[ $k ]; } } }
		if ( $E( 'trig' ) && ! empty( $x['trig'] ) ) { $n['trig'] = $x['trig']; }
		foreach ( (array) ( $x['f'] ?? array() ) as $k => $v ) {
			// Felder je Tageszeit tragen ein Suffix (z. B. da_text_morgen, be_stim_abend, en_mittag): fürs Zuordnen weglassen
			$bk = (string) $k; foreach ( array( 'morgen', 'mittag', 'abend', 'ganz' ) as $zs ) { $suf = '_' . $zs; if ( strlen( $bk ) > strlen( $suf ) && substr( $bk, -strlen( $suf ) ) === $suf ) { $bk = substr( $bk, 0, -strlen( $suf ) ); break; } }
			$bid = 'zy_lust' === $bk ? 'intim' : ( $map[ $bk ] ?? ( in_array( $bk, array( 'en', 'st' ), true ) ? 'basis' : ( 0 === strpos( $bk, 'tr_' ) ? 'trigger' : ( 0 === strpos( $bk, 'e_' ) ? 'eigen' : '' ) ) ) );
			if ( '' !== $bid && 'trigger' !== $bid && $E( 'lb_' . $bid ) ) { $n['f'][ $k ] = $v; }
		}
		if ( $n ) { $o[ $d ] = $n; }
	}
	return $o;
}
function mxan_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxan_kuerzen_rek( $x, $n ) { if ( is_array( $x ) ) { foreach ( $x as $k => $v ) { $x[ $k ] = mxan_kuerzen_rek( $v, $n ); } return $x; } return is_string( $x ) ? mxan_kurz( $x, $n ) : $x; }
function mxan_meta( $uid, $k ) { $v = get_user_meta( $uid, $k, true ); return is_array( $v ) ? $v : array(); }

// Ein Logbuch-Tag als lesbare Zeile statt als Rohdaten: „2026-12-20: Stimmung 4/5; Gefühle (morgens): Kreativ, Ruhig“
function mxan_lb_zeile( $d, $x, $lang = true ) {
	static $n = array( 'st' => 'Stimmung', 'en' => 'Energie', 'ern_m' => 'Mahlzeiten', 'ern_anz' => 'Mahlzeiten, Anzahl', 'ern_snack' => 'Snacks', 'ern_fasten' => 'Fasten', 'ern_tags' => 'Essen, Stichworte', 'ern_reakt' => 'Körper nach dem Essen', 'sp_m' => 'Sport', 'sp_art' => 'Sportart', 'mi_z' => 'Supplemente genommen', 'mi_tags' => 'Supplemente', 'mi_n' => 'Supplemente, Anzahl', 'mi_notiz' => 'Supplemente, Notiz', 'pr_n' => 'Praxis, Anzahl', 'pr_tun' => 'Praxis gemacht', 'da_text' => 'Lichtblick',
		'zy_besch' => 'Zyklus-Beschwerden', 'zy_hg' => 'im Hintergrund da', 'zy_hgs' => 'Stärke im Hintergrund', 'zy_lust' => 'Lust auf Sex', 'zy_harm' => 'Harmonie in der Beziehung', 'gf_tags' => 'Gefühle',
		'be_stim' => 'Beziehung', 'be_gedanken' => 'Beziehung, was da ist', 'be_koerper' => 'Beziehung, Körper', 'be_ich' => 'eigene Wirkung auf die Beziehung', 'be_ich_tags' => 'so war sie in der Beziehung', 'be_partner' => 'Wirkung des anderen auf die Beziehung', 'be_partner_tags' => 'so wirkte der andere', 'be_notiz' => 'Beziehung, Notiz',
		'ko_schlaf' => 'Schlafqualität', 'ko_dauer' => 'Schlafdauer', 'ko_genug' => 'genug Schlaf', 'ko_gesamt' => 'Körper gesamt', 'ko_besch' => 'Beschwerden', 'ko_frei' => 'Körper, eigene Worte' );
	$zs = array( 'morgen' => 'morgens', 'mittag' => 'tagsüber', 'abend' => 'abends', 'ganz' => '' ); $o = array();
	$flach = function ( $v ) use ( &$flach ) { if ( ! is_array( $v ) ) { return trim( (string) $v ); } $l = array(); foreach ( $v as $k => $w ) { $w = $flach( $w ); if ( '' !== $w ) { if ( 'auto' === $k || 'k' === $k ) { continue; } $l[] = is_int( $k ) || in_array( (string) $k, array( 'tx', 't', 'was' ), true ) ? $w : $k . ' ' . $w; } } return implode( ', ', $l ); };
	foreach ( array( 'st' => 'Stimmung', 'en' => 'Energie' ) as $k => $l ) { if ( ! empty( $x[ $k ] ) ) { $o[] = $l . ' ' . (int) $x[ $k ] . '/5'; } }
	if ( '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) { $o[] = 'Text: ' . mxan_kurz( $x['tx'], $lang ? 320 : 130 ); }
	foreach ( (array) ( $x['f'] ?? array() ) as $k => $v ) {
		$t = mxan_kurz( $flach( $v ), $lang ? 180 : 80 ); if ( '' === $t ) { continue; } $bk = (string) $k; $wann = '';
		foreach ( $zs as $s => $l ) { if ( substr( $bk, -strlen( $s ) - 1 ) === '_' . $s ) { $bk = substr( $bk, 0, -strlen( $s ) - 1 ); $wann = $l; break; } }
		$o[] = ( $n[ $bk ] ?? str_replace( '_', ' ', (string) preg_replace( '/^e_/', '', $bk ) ) ) . ( '' !== $wann ? ' (' . $wann . ')' : '' ) . ': ' . $t;
	}
	foreach ( (array) ( $x['trig'] ?? array() ) as $g ) {
		if ( ! is_array( $g ) ) { continue; } $p = array();
		foreach ( array( 'a' => 'Auslöser', 'was' => 'was', 're' => 'Reaktion', 'da' => 'darunter', 'asp' => 'Aspekt', 'wu' => 'Wurzel', 'st' => 'Stärke' ) as $k => $l ) { $t = mxan_kurz( $flach( $g[ $k ] ?? '' ), $lang ? 160 : 70 ); if ( '' !== $t && '0' !== $t ) { $p[] = $l . ' ' . $t; } }
		if ( $p ) { $o[] = 'TRIGGER' . ( ! empty( $g['z'] ) ? ' ' . $g['z'] . ' Uhr' : '' ) . ': ' . implode( ', ', $p ); }
	}
	return $o ? '- ' . $d . ': ' . implode( '; ', $o ) : '';
}
// Jeder Bereich bekommt seinen festen Platz: Wird es zu lang, werden die größten Bereiche am Ende (= älteste Einträge) gekürzt, kein Bereich fällt ganz heraus (seit 1.991.0).
// $o: Zeilen, dazwischen Marken "\x01Schlüssel", die einen neuen Bereich beginnen
function mxan_einteilen( $o, $max ) {
	$b = array( 'kopf' => '' ); $k = 'kopf';
	foreach ( $o as $z ) { $z = (string) $z; if ( '' !== $z && "\x01" === $z[0] ) { $k = substr( $z, 1 ); if ( ! isset( $b[ $k ] ) ) { $b[ $k ] = ''; } continue; } $b[ $k ] .= ( '' === $b[ $k ] ? '' : "\n" ) . $z; }
	$b = array_filter( $b, 'strlen' ); $len = array_map( 'mb_strlen', $b ); if ( array_sum( $len ) + count( $b ) <= $max ) { return implode( "\n", $b ); }
	$gew = array( 'logbuch' => 4, 'traum' => 3, 'alma' => 2, 'beo' => 2, 'dl' => 2 ); $rest = $max - count( $b ); $offen = $len; $platz = array();
	while ( $offen ) { // wer weniger braucht als seinen Anteil, bekommt alles; der Rest teilt sich den übrigen Platz nach Gewicht
		$g = 0; foreach ( $offen as $k => $l ) { $g += $gew[ $k ] ?? 1; } $fertig = false;
		foreach ( $offen as $k => $l ) { if ( $l <= $rest * ( $gew[ $k ] ?? 1 ) / $g ) { $platz[ $k ] = $l; $rest -= $l; unset( $offen[ $k ] ); $fertig = true; break; } }
		if ( ! $fertig ) { foreach ( $offen as $k => $l ) { $platz[ $k ] = (int) floor( $rest * ( $gew[ $k ] ?? 1 ) / $g ); } break; }
	}
	$r = array();
	foreach ( $b as $k => $t ) {
		if ( $len[ $k ] <= $platz[ $k ] ) { $r[] = $t; continue; }
		$t = mb_substr( $t, 0, max( 0, $platz[ $k ] - 24 ) ); $p = mb_strrpos( $t, "\n" ); if ( false === $p || $p < $platz[ $k ] * 0.6 ) { $p = mb_strrpos( $t, ' ' ); } if ( $p ) { $t = mb_substr( $t, 0, $p ); }
		$r[] = $t . "\n(ältere hier gekürzt)";
	}
	return implode( "\n", $r );
}
// Die eigenen Daten der letzten 120 Tage als kompakter Text, je Bereich ein Abschnitt, neueste zuerst. $max: höchstens so viele Zeichen
function mxan_sammeln( $uid, $mit_logbuch = true, $erl_ov = null, $ab_ts = 0, $max = 34000 ) {
	global $wpdb; $erl = null !== $erl_ov ? $erl_ov : mxan_erlaubt( $uid ); if ( (int) $ab_ts > 0 ) { $erl['alma'] = false; $erl['luna'] = false; $erl['kurse'] = false; $erl['zeichen'] = false; $erl['frueher'] = false; $erl['grundkurs'] = false; } $E = function ( $k ) use ( $erl ) { return ! empty( $erl[ $k ] ); }; $u = get_userdata( $uid ); $dabei = $u ? max( 1, (int) ceil( ( time() - strtotime( $u->user_registered . ' UTC' ) ) / DAY_IN_SECONDS ) ) : 60; $tage = min( 120, $dabei ); $nur_neu = (int) $ab_ts > 0; if ( $nur_neu ) { $tage = max( 1, min( 14, (int) ceil( ( time() - (int) $ab_ts ) / DAY_IN_SECONDS ) ) ); }
	$von = gmdate( 'Y-m-d', time() - $tage * DAY_IN_SECONDS ); $vts = time() - $tage * DAY_IN_SECONDS; $o = array();
	$o[] = $nur_neu ? 'ZEITRAUM: nur Neues seit der letzten Sitzung, ab ' . wp_date( 'j.n.Y, H:i', (int) $ab_ts ) . ' Uhr (höchstens ' . $tage . ' Tage), bis ' . current_time( 'Y-m-d H:i' ) : 'ZEITRAUM: ' . ( $dabei < 60 ? 'alle Daten seit Beginn, die Person ist erst seit ' . $dabei . ' Tagen dabei' : 'letzte 120 Tage' ) . ', bis ' . current_time( 'Y-m-d' );
	$o[] = "\x01beo";
	// Beobachter
	if ( $E( 'beo' ) && function_exists( 'mxbo_alle' ) ) {
		$e = array_filter( mxbo_alle( $uid ), function ( $x ) use ( $vts ) { return (int) $x['ts'] >= $vts; } ); $arten = mxbo_arten(); $z = array(); $asp = array(); $sit = array(); $std = array_fill( 0, 24, 0 ); $tagea = array();
		foreach ( $e as $x ) { $z[ $x['k'] ] = ( $z[ $x['k'] ] ?? 0 ) + 1; $tagea[ gmdate( 'Y-m-d', (int) $x['ts'] ) ] = 1; if ( 'a' === $x['k'] ) { $std[ (int) wp_date( 'G', (int) $x['ts'] ) ]++; if ( '' !== $x['w'] ) { $asp[ $x['w'] ] = ( $asp[ $x['w'] ] ?? 0 ) + 1; } foreach ( function_exists( 'mxbo_sit_teile' ) ? mxbo_sit_teile( $x['o'] ?? '' ) : array() as $sq ) { $sit[ $sq ] = ( $sit[ $sq ] ?? 0 ) + 1; } } }
		$l = array(); foreach ( $arten as $k => $a ) { $l[] = $a[1] . ': ' . (int) ( $z[ $k ] ?? 0 ); }
		$o[] = "BEOBACHTER (Zähler): " . implode( ', ', $l ) . '; an ' . count( $tagea ) . ' Tagen beobachtet';
		arsort( $asp ); arsort( $sit ); if ( $asp ) { $o[] = 'Häufigste Aspekte: ' . implode( ', ', array_map( function ( $k, $v ) { return "$k ($v)"; }, array_keys( array_slice( $asp, 0, 8, true ) ), array_slice( $asp, 0, 8, true ) ) ); }
		if ( $sit ) { $o[] = 'Wechselstellen (wo, mit wem, wann): ' . implode( ', ', array_map( function ( $k, $v ) { return "$k ($v)"; }, array_keys( array_slice( $sit, 0, 8, true ) ), array_slice( $sit, 0, 8, true ) ) ); }
		if ( array_sum( $std ) >= 5 ) { $b = array_keys( $std, max( $std ) ); $o[] = 'Meiste Aspektwechsel gegen ' . (int) $b[0] . ' Uhr'; }
		$br = array_filter( $e, function ( $x ) { return 'a' !== $x['k'] && ! empty( $x['t'] ); } ); $n = 0;
		foreach ( array_reverse( $br ) as $x ) { if ( ++$n > 12 ) { break; } $o[] = '- ' . wp_date( 'j.n.', (int) $x['ts'] ) . ' ' . $arten[ $x['k'] ][1] . ( '' !== $x['w'] ? ' (' . $x['w'] . ')' : '' ) . ': ' . mxan_kurz( $x['t'], 220 ); }
	}
	foreach ( array( 'mxbo_gs' => 'GLAUBENSSÄTZE', 'mxbo_n' => 'EIGENE BEOBACHTUNGEN (Aspekte und Sprünge)' ) as $k => $titel ) {
		if ( ( 'mxbo_gs' === $k && ! $E( 'glaub' ) ) || ( 'mxbo_n' === $k && ! $E( 'notiz' ) ) ) { continue; }
		$l = mxan_meta( $uid, $k ); if ( $nur_neu ) { $l = array_filter( $l, function ( $x ) use ( $vts ) { return is_array( $x ) && (int) ( $x['ts'] ?? 0 ) >= $vts; } ); } if ( ! $l ) { continue; } $o[] = "\x01" . $k; $o[] = $titel . ':'; $n = 0;
		foreach ( array_reverse( $l ) as $x ) { if ( ++$n > ( 'mxbo_gs' === $k ? 40 : 15 ) ) { break; } $o[] = '- ' . ( 'mxbo_gs' === $k ? ( ( $x['th'] ?? '' ) ? 'Thema ' . $x['th'] . ' | ' : '' ) . ( ( $x['w'] ?? '' ) ? '[Aspekt: ' . $x['w'] . '] ' : '' ) . mxan_kurz( $x['t'], 200 ) . ( mxan_traegt( $x ) ? ' (TRÄGT SIE: ein stärkender Satz, der bleibt, keine Blockade)' : '' ) . ( ! empty( $x['n'] ) ? ' → neuer Satz: ' . mxan_kurz( $x['n'], 150 ) : '' ) . ( ! empty( $x['q'] ) ? ' (von: ' . $x['q'] . ')' : '' ) . ( ! empty( $x['s'] ) ? ' (geglaubt ' . $x['s'] . '/5)' : '' ) : wp_date( 'j.n.', (int) $x['ts'] ) . ': ' . mxan_kurz( $x['t'], 250 ) ); }
	}
	$o[] = "\x01gesp";
	$v = $E( 'gesp' ) ? mxan_meta( $uid, 'mxbo_v' ) : array(); if ( $nur_neu ) { $v = array_filter( $v, function ( $x ) use ( $vts ) { return is_array( $x ) && (int) ( $x['ts'] ?? 0 ) >= $vts; } ); }
	if ( $v ) { $o[] = 'GESPRÄCHE MIT ASPEKTEN (Versöhnung und Führung):'; $n = 0; foreach ( array_reverse( $v ) as $x ) { if ( ++$n > 6 ) { break; } $o[] = '- ' . wp_date( 'j.n.', (int) $x['ts'] ) . ' ' . $x['w'] . ' | blockiert: ' . ( $x['was'] ?? '' ) . ' | wann: ' . ( $x['wann'] ?? '' ) . ' | will erreichen: ' . mxan_kurz( $x['a1'] ?? '', 150 ) . ' | Angst: ' . mxan_kurz( $x['a2'] ?? '', 150 ) . ' | braucht: ' . mxan_kurz( $x['a3'] ?? '', 150 ) . ' | Vereinbarung: ' . mxan_kurz( $x['ang'] ?? '', 200 ) . ' | danach: ' . ( $x['gef'] ?? '' ); } }
	if ( $E( 'gesp' ) && ! $nur_neu && function_exists( 'mxbn_profil_zeilen' ) ) { $pz = mxbn_profil_zeilen( $uid ); if ( $pz ) { $o[] = 'ASPEKT-PROFILE (wo sie mit dem Aspekt steht: fremd, erkannt, versöhnt, geführt, frei; sein Gegenpol; die Angst dahinter):'; foreach ( $pz as $zl ) { $o[] = $zl; } } }
	$o[] = "\x01dl";
	// Tiefengespräche (Durchläufe) und Heilungsverlauf
	if ( $E( 'dl' ) && function_exists( 'mxdk_laden' ) ) {
		$hl = array_filter( mxan_meta( $uid, 'mxdl_heil' ), function ( $x ) use ( $vts ) { return is_array( $x ) && (int) ( $x['ts'] ?? 0 ) >= $vts; } );
		if ( $hl ) { $o[] = 'HEILUNGSVERLAUF (Tiefengespräche, Belastung 0 bis 10 und Glaubensstärke vorher/nachher):'; $n = 0; foreach ( array_reverse( $hl, true ) as $x ) { if ( ++$n > 15 ) { break; } $o[] = '- ' . wp_date( 'j.n.', (int) ( $x['ts'] ?? 0 ) ) . ' ' . ( $x['asp'] ?? '' ) . ' | Thema: ' . ( $x['th'] ?? '' ) . ' | Satz: ' . ( $x['gl'] ?? '' ) . ' | Trigger: ' . ( $x['tr'] ?? '' ) . ' | Belastung ' . ( $x['sv'] ?? '' ) . ' → ' . ( $x['sn'] ?? '' ) . ' | Glaube ' . ( $x['gv'] ?? '' ) . ' → ' . ( $x['gn'] ?? '' ); } }
		$ch = array_filter( mxdk_laden( $uid ), function ( $x ) use ( $vts ) { return is_array( $x ) && (int) ( $x['upd'] ?? $x['ts'] ?? 0 ) >= $vts; } );
		if ( $ch ) { $o[] = 'TIEFENGESPRÄCHE (ihre Worte aus den Gesprächen im Beobachter, neueste zuerst):'; $n = 0;
			foreach ( $ch as $x ) { if ( ++$n > 6 ) { break; } $w = array(); foreach ( (array) ( $x['msgs'] ?? array() ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) && count( $w ) < 12 ) { $w[] = mxan_kurz( $m['t'] ?? '', 260 ); } }
				if ( $w ) { $o[] = '- ' . wp_date( 'j.n.', (int) ( $x['ts'] ?? 0 ) ) . ( ! empty( $x['fertig'] ) ? ' (abgeschlossen)' : ' (nicht abgeschlossen)' ) . ': ' . implode( ' / ', $w ); } } }
	}
	$o[] = "\x01traum";
	// Traumjournal
	if ( function_exists( 'mxtr_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, stimmung, tags, essenz, text, eindruck FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT ' . ( $nur_neu ? 40 : 150 ), $uid, $nur_neu ? $von : '2000-01-01' ) ); // alle bisherigen Träume (die neuesten ausführlich, ältere kürzer)
		if ( $E( 'traum' ) && $rows ) { $zt_n = 0; $o[] = 'TRAUMJOURNAL (' . count( $rows ) . ' Einträge; Art, Klarheit 1-5, Tags, Eindrücke, Schlaf):'; $arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
			foreach ( $rows as $r ) { $zt_n++; $ein = function_exists( 'mxtr_eindruck_lesen' ) ? mxtr_eindruck_lesen( $r->eindruck ) : array(); $o[] = '- ' . $r->tag . ' ' . ( $arten[ $r->art ] ?? $r->art ) . ( $r->klarheit ? ' Klarheit ' . $r->klarheit : '' ) . ( $r->tags ? ' [' . $r->tags . ']' : '' ) . ( $r->essenz ? ' Essenz ' . $r->essenz : '' ) . ( $ein ? ' Eindruck/Schlaf: ' . mxan_kurz( wp_json_encode( $ein, JSON_UNESCAPED_UNICODE ), 260 ) : '' ) . ( '' !== trim( (string) $r->text ) ? ' | ' . mxan_kurz( $r->text, $zt_n <= 25 ? 450 : 140 ) : '' ); } }
		$vs = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 20', $uid, $von ) );
		$o[] = "\x01vors"; if ( $E( 'vors' ) && $vs ) { $o[] = 'INTENTIONEN FÜR DIE NACHT:'; foreach ( $vs as $r ) { $o[] = '- ' . $r->tag . ' ' . $r->art . ': ' . mxan_kurz( $r->text, 160 ); } }
	}
	$o[] = "\x01wochen";
	// 52-Wochen-Programm (Tagebuch), eigene Beitraege im Austausch, Antworten, Kurse, Atmen, Abzeichen, Traumzeichen, Tageseindruecke
	if ( function_exists( 'mxco_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT woche, tag, text, geteilt FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 40', $uid, $von ) );
		if ( $E( 'wochen' ) && $rows ) { $o[] = '52-WOCHEN-PROGRAMM, Tagebuch (' . count( $rows ) . ' Einträge):'; foreach ( $rows as $r ) { $o[] = '- Woche ' . (int) $r->woche . ', ' . $r->tag . ( $r->geteilt ? ' (geteilt)' : '' ) . ': ' . mxan_kurz( $r->text, 300 ); } }
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT text, datum FROM ' . mxco_t( 'antwort' ) . ' WHERE user_id=%d AND datum>=%s ORDER BY datum DESC LIMIT 15', $uid, $von ) );
		if ( $E( 'austausch' ) && $rows ) { $o[] = 'EIGENE ANTWORTEN AUF BEITRÄGE:'; foreach ( $rows as $r ) { $o[] = '- ' . substr( $r->datum, 0, 10 ) . ': ' . mxan_kurz( $r->text, 200 ); } }
	}
	$o[] = "\x01austausch";
	if ( function_exists( 'mxax_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT thema, text, datum FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND geloescht IS NULL AND datum>=%s ORDER BY datum DESC LIMIT 15', $uid, $von ) );
		if ( $E( 'austausch' ) && $rows ) { $o[] = 'EIGENE BEITRÄGE IM AUSTAUSCH:'; foreach ( $rows as $r ) { $o[] = '- ' . substr( $r->datum, 0, 10 ) . ' [' . $r->thema . ']: ' . mxan_kurz( $r->text, 250 ); } }
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE user_id=%d AND geloescht IS NULL AND datum>=%s', $uid, $von ) ); if ( $E( 'austausch' ) && $n ) { $o[] = 'Antworten im Austausch geschrieben: ' . $n; }
	}
	$o[] = "\x01kurse";
	if ( function_exists( 'mxk_t' ) ) { $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxk_t( 'fortschritt' ) . ' WHERE user_id=%d', $uid ) ); $n2 = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxk_t( 'fortschritt' ) . ' WHERE user_id=%d AND datum>=%s', $uid, $von . ' 00:00:00' ) ); if ( $E( 'kurse' ) && $n ) { $o[] = 'KURSE UND MEDIATHEK: ' . $n . ' Lektionen erledigt, davon ' . $n2 . ' im Zeitraum'; } }
	$ab = array(); $mr = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key LIKE %s", $uid, $wpdb->esc_like( 'mxat_best_' ) . '%' ) ); foreach ( $mr as $r ) { if ( (int) $r->meta_value ) { $ab[] = str_replace( 'mxat_best_', '', $r->meta_key ) . ': ' . (int) $r->meta_value . ' Sek'; } }
	if ( $E( 'zaehl' ) && $ab ) { $o[] = 'ATMEN, beste Zeiten: ' . implode( ', ', $ab ); }
	$o[] = "\x01ruhepol";
	if ( $E( 'ruhepol' ) && function_exists( 'mxst_daten' ) ) {
		$rd = mxst_daten( $uid );
		if ( $rd ) {
			$z = array(); if ( isset( $rd['wert'] ) ) { $z[] = 'Ruhepol-Wert ' . (int) $rd['wert'] . ' von 100 (70 und mehr = in der Ruhe, unter 40 = Daueralarm)'; }
			$wk = (array) ( $rd['wk'] ?? array() ); ksort( $wk ); if ( function_exists( 'mxst_pss_wert' ) ) { foreach ( $wk as $wn => $wx ) { $z[] = ( 0 === (int) $wn ? 'Start' : 'Woche ' . (int) $wn ) . ': Gesamt-Stress ' . (int) mxst_pss_wert( (array) ( $wx['p'] ?? array() ) ) . ' von 20'; } }
			if ( $z ) { $o[] = 'RUHEPOL (Nervensystem, Stress): ' . implode( '; ', $z ); }
			if ( function_exists( 'mxst_statistik' ) ) { $rs = mxst_statistik( $rd ); $o[] = 'RUHEPOL-Übungen insgesamt: Meditation ' . (int) $rs['n']['m'] . ', Atmen ' . (int) $rs['n']['a'] . ', Bewegung ' . (int) $rs['n']['b']; }
		}
	}
	$o[] = "\x01kurse";
	$bd = mxan_meta( $uid, 'mxcb_badges' ); if ( $E( 'kurse' ) && $bd ) { $o[] = 'ABZEICHEN erreicht: ' . count( $bd ); }
	$zn = mxan_meta( $uid, 'mxnl_zeichen' ); if ( $E( 'zeichen' ) && $zn ) { $o[] = 'TRAUMZEICHEN (wiederkehrende Symbole): ' . mxan_kurz( implode( ', ', array_filter( array_map( function ( $x ) { return is_array( $x ) ? (string) ( $x['n'] ?? '' ) : ''; }, $zn ) ) ), 400 ); }
	$o[] = "\x01stimm"; if ( function_exists( 'mxtr_t' ) ) { $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, stimmung, tags FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 40', $uid, $von ) ); if ( $E( 'stimm' ) && $rows ) { $o[] = 'TAGESEINDRÜCKE (Stimmung 1-5, Tags):'; foreach ( $rows as $r ) { $o[] = '- ' . $r->tag . ' Stimmung ' . (int) $r->stimmung . ( $r->tags ? ' [' . $r->tags . ']' : '' ); } } }
	// Alma (Wandel) und Luna (Klartraum): Gedächtnis, Notizen und die eigenen Nachrichten der Person
	$nach = function ( $msgs, $max ) { $r = array(); foreach ( array_reverse( (array) $msgs ) as $m ) { if ( is_array( $m ) && 'u' === ( $m['r'] ?? '' ) && ! empty( $m['t'] ) ) { $r[] = '- ' . mxan_kurz( $m['t'], 220 ); if ( count( $r ) >= $max ) { break; } } } return array_reverse( $r ); };
	$o[] = "\x01alma";
	$ag = trim( (string) get_user_meta( $uid, 'mxtf_gedaechtnis', true ) ); if ( $E( 'alma' ) && '' !== $ag ) { $o[] = 'ALMA (Wandel-Begleiterin), Gedächtnis der Gespräche:' . "\n" . mxan_kurz( $ag, 3000 ); }
	$al = array(); $ge = array(); // alle Gespräche mit Alma: laufendes, freie und die zu den Themen, neueste zuerst
	if ( $E( 'alma' ) ) {
		$sam = function ( $msgs, $ts ) use ( &$ge ) { $l = 0; foreach ( (array) $msgs as $m ) { if ( is_array( $m ) ) { $l = max( $l, (int) ( $m['ts'] ?? 0 ) ); } } if ( $msgs ) { $ge[] = array( $l ?: (int) $ts, (array) $msgs ); } };
		$sam( mxan_meta( $uid, 'mxtf_chat' ), time() ); foreach ( array( 'mxtf_gespr', 'mxtf_arch', 'mxtf_sess' ) as $mk ) { foreach ( mxan_meta( $uid, $mk ) as $g ) { if ( is_array( $g ) ) { $sam( $g['msgs'] ?? array(), $g['ts'] ?? 0 ); } } }
		foreach ( mxan_meta( $uid, 'mxtf_chats' ) as $ru ) { if ( ! is_array( $ru ) ) { continue; } foreach ( isset( $ru['msgs'] ) ? array( $ru ) : $ru as $g ) { if ( is_array( $g ) ) { $sam( $g['msgs'] ?? array(), $g['ts'] ?? 0 ); } } }
		usort( $ge, function ( $x, $y ) { return $y[0] <=> $x[0]; } );
		foreach ( $ge as $g ) { if ( $g[0] && $g[0] < $vts ) { continue; } $nx = $nach( $g[1], 8 ); if ( $nx ) { $al[] = $g[0] ? 'Gespräch vom ' . wp_date( 'j.n.Y', $g[0] ) . ':' : 'Gespräch:'; $al = array_merge( $al, $nx ); } if ( count( $al ) >= 60 ) { break; } }
	}
	if ( $E( 'alma' ) && $al ) { $o[] = 'ALMA, eigene Nachrichten der Person (neueste Gespräche):' . "\n" . implode( "\n", array_slice( $al, 0, 60 ) ); }
	$o[] = "\x01luna";
	$lg = trim( (string) get_user_meta( $uid, 'mxkl_ged', true ) ); if ( $E( 'luna' ) && '' !== $lg ) { $o[] = 'LUNA (Klartraum-Lehrerin), Gedächtnis der Gespräche:' . "\n" . mxan_kurz( $lg, 3000 ); }
	$ln = mxan_meta( $uid, 'mxkl_notizen' ); if ( $E( 'luna' ) && $ln ) { $o[] = 'LUNA, Notizen (Erkenntnisse, Blockaden, Sätze):'; $n = 0; foreach ( $ln as $x ) { if ( ++$n > 40 ) { break; } $o[] = '- ' . ( $x['typ'] ?? '' ) . ': ' . mxan_kurz( $x['t'] ?? '', 220 ); } }
	$lc = array(); foreach ( mxan_meta( $uid, 'mxkl_archiv' ) as $g ) { if ( is_array( $g ) && (int) ( $g['ts'] ?? 0 ) >= $vts ) { $lc = array_merge( $lc, $nach( $g['msgs'] ?? array(), 6 ) ); } } foreach ( mxan_meta( $uid, 'mxkl_chat' ) as $k => $msgs ) { $lc = array_merge( $lc, $nach( $msgs, 6 ) ); }
	if ( $E( 'luna' ) && $lc ) { $o[] = 'LUNA, eigene Nachrichten der Person:' . "\n" . implode( "\n", array_reverse( array_slice( $lc, -40 ) ) ); }
	$o[] = "\x01zaehl";
	// Zähler
	if ( $E( 'zaehl' ) && function_exists( 'mxz_t' ) && function_exists( 'mxz_liste' ) ) {
		$zt = array(); foreach ( mxz_liste() as $c ) { $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND tag>=%s', $uid, $c['slug'], $von ) ); if ( $n ) { $zt[] = $c['titel'] . ': ' . $n; } }
		if ( $zt ) { $o[] = 'ZÄHLER (Einträge im Zeitraum): ' . implode( ', ', $zt ); }
	}
	$o[] = "\x01stimm";
	$nl = array_filter( mxan_meta( $uid, 'mxnl_tag' ), function ( $l, $d ) use ( $von ) { return $d >= $von && $l; }, ARRAY_FILTER_USE_BOTH );
	if ( $E( 'nacht' ) && $nl ) { $o[] = 'NACHTLABOR: an ' . count( $nl ) . ' Tagen Häkchen gesetzt'; }
	$tg = mxan_meta( $uid, 'mxtg_d' ); $st = array(); foreach ( $tg as $d => $x ) { if ( $d >= $von && ! empty( $x['c'] ) ) { foreach ( $x['c'] as $slot => $c ) { $st[] = $d . ' ' . $slot . ':' . (int) ( $c['s'] ?? 0 ); } } }
	if ( $E( 'stimm' ) && $st ) { rsort( $st ); $o[] = 'STIMMUNG (neueste zuerst, Datum Tageszeit:1 schlecht bis 5 sehr gut): ' . implode( ', ', array_slice( $st, 0, 360 ) ); }
	// Logbuch
	$lb = mxan_meta( $uid, 'mxtb_e' ); $lb = array_filter( $lb, function ( $x, $d ) use ( $von ) { return $d >= $von; }, ARRAY_FILTER_USE_BOTH );
	$lb = $lb ? mxan_lb_filter( $lb, $E ) : array();
	$o[] = "\x01logbuch";
	if ( $lb && $mit_logbuch ) { krsort( $lb ); $lz = array(); foreach ( $lb as $ld => $lx ) { $z = mxan_lb_zeile( $ld, $lx, count( $lz ) < 30 ); if ( '' !== $z ) { $lz[] = $z; } } /* die neuesten 30 Tage ausführlich, ältere kürzer */ if ( $lz ) { $o[] = 'LOGBUCH UND TRIGGER (' . count( $lz ) . ' Tage mit Einträgen, neueste zuerst; Skalen 1 bis 5):'; foreach ( $lz as $z ) { $o[] = $z; } } }
	$o[] = "\x01zyklus";
	if ( $E( 'lb_zyklus' ) || $E( 'lb_intim' ) ) {
		$zs = mxan_meta( $uid, 'mxtb_s' ); $zz = array(); $fe = ( $E( 'lb_zyklus' ) ? array( 'zyk' => 'Periodenbeginn', 'ov' => 'Eisprung', 'pe' => 'Periode' ) : array() ) + ( $E( 'lb_intim' ) ? array( 'in' => 'Intimität' ) : array() );
		foreach ( $fe as $k => $lab ) { $d = array_filter( array_map( 'strval', (array) ( $zs[ $k ] ?? array() ) ), function ( $x ) use ( $von ) { return $x >= $von; } ); rsort( $d ); if ( $d ) { $zz[] = $lab . ': ' . implode( ', ', array_slice( $d, 0, 40 ) ); } }
		if ( $zz ) { $o[] = ( $E( 'lb_zyklus' ) ? 'ZYKLUS' : 'INTIMITÄT' ) . ' (Daten, neueste zuerst):' . "\n" . implode( "\n", $zz ); }
	}
	foreach ( mxan_mehr( $uid, $E, $vts ) as $z ) { $o[] = $z; }
	return mxan_einteilen( $o, $max );
}
// Trägt der Glaubenssatz die Person? (als positiv eingeordnet oder in Meine Entwicklung als „trägt mich“ gemerkt) Solche Sätze bleiben, wie sie sind.
function mxan_traegt( $x ) { if ( 'pos' === (string) ( $x['pol'] ?? '' ) ) { return true; } return function_exists( 'mxen_pa_ist_trag' ) && mxen_pa_ist_trag( array( 'pol' => $x['pol'] ?? '', 'alt' => (string) ( $x['t'] ?? '' ) ) ); }
// Seit 1.991.0: Widerstände, Schnelleinträge, Medialität, Traumdeutungen, tragende Sätze und Stärken, Meine Themen, Grundkurs, frühere Analysen
function mxan_mehr( $uid, $E, $vts ) {
	$o = array(); $selbst = (int) $uid === get_current_user_id(); // einige Lesefunktionen kennen nur die angemeldete Person
	$neu = function ( $l ) use ( $vts ) { $l = array_filter( (array) $l, function ( $x ) use ( $vts ) { return is_array( $x ) && (int) ( $x['ts'] ?? 0 ) >= $vts; } ); usort( $l, function ( $a, $b ) { return (int) $b['ts'] <=> (int) $a['ts']; } ); return $l; };
	$dat = function ( $x ) { return '- ' . wp_date( 'j.n.', (int) $x['ts'] ) . ' '; };
	if ( $E( 'widerst' ) && function_exists( 'mxbn_ws_liste' ) && ( $l = $neu( mxbn_ws_liste( $uid ) ) ) ) {
		$g = mxbn_ws_gegen(); $f = mxbn_ws_formen(); $s = mxbn_ws_stand(); $o[] = "\x01widerst"; $o[] = 'WIDERSTÄNDE (' . count( $l ) . '; wogegen, wie sie ausweicht, Aspekt, Angst dahinter, Stand):';
		foreach ( array_slice( $l, 0, 40 ) as $x ) { $o[] = $dat( $x ) . implode( ' | ', array_filter( array( $g[ $x['g'] ?? '' ] ?? '', mxan_kurz( $x['tx'] ?? '', 220 ), isset( $f[ $x['aw'] ?? '' ] ) ? 'weicht aus: ' . $f[ $x['aw'] ][0] : '', ! empty( $x['as'] ) ? 'Aspekt: ' . mxan_kurz( $x['as'], 60 ) : '', ! empty( $x['an'] ) ? 'Angst: ' . mxan_kurz( $x['an'], 120 ) : '', $s[ $x['st'] ?? '' ] ?? '' ) ) ); }
	}
	if ( $E( 'schnell' ) && function_exists( 'mxqe_eigene' ) && ( $l = $neu( mxqe_eigene( $uid ) ) ) ) {
		$n = array( 'erk' => 'Erkenntnis', 'wahr' => 'Wahrnehmung', 'syn' => 'Synchronizität', 'erf' => 'Erfolg', 'notiz' => 'Notiz' ); $o[] = "\x01schnell"; $o[] = 'SCHNELLEINTRÄGE:';
		foreach ( array_slice( $l, 0, 50 ) as $x ) { $t = mxan_kurz( $x['tx'] ?? '', 260 ); if ( '' !== $t ) { $o[] = $dat( $x ) . ( $n[ $x['k'] ?? '' ] ?? 'Notiz' ) . ': ' . $t; } }
	}
	if ( $E( 'medial' ) && function_exists( 'mxme_liste' ) && ( $l = $neu( mxme_liste( $uid ) ) ) ) {
		$md = mxme_daten()['bereiche'] ?? array(); $o[] = "\x01medial"; $o[] = 'MEDIALITÄT (' . count( $l ) . ' Übungen):';
		foreach ( array_slice( $l, 0, 40 ) as $x ) { $ue = mxme_uebung( (string) ( $x['b'] ?? '' ), (int) ( $x['u'] ?? 0 ) ); $o[] = $dat( $x ) . implode( ' | ', array_filter( array( $md[ $x['b'] ?? '' ]['n'] ?? '', is_array( $ue ) ? (string) $ue[0] : '', ! empty( $x['n'] ) ? (int) ( $x['x'] ?? 0 ) . ' von ' . (int) $x['n'] . ' Treffer' : '', ! empty( $x['z'] ) ? 'Zielbild: ' . mxan_kurz( $x['z'], 60 ) : '', mxan_kurz( $x['t'] ?? '', 200 ) ) ) ); }
	}
	if ( $E( 'deutung' ) ) {
		$l = array(); foreach ( mxan_meta( $uid, 'mxtd_analysen' ) as $x ) { if ( is_array( $x ) ) { $x['ts'] = is_numeric( $x['ts'] ?? '' ) ? (int) $x['ts'] : (int) strtotime( (string) ( $x['ts'] ?? '' ) ); $l[] = $x; } } $l = $neu( $l );
		if ( $l ) { $o[] = "\x01deutung"; $o[] = 'TRAUMDEUTUNGEN (gespeichert):'; foreach ( array_slice( $l, 0, 8 ) as $i => $x ) { $o[] = $dat( $x ) . mxan_kurz( $x['titel'] ?? '', 80 ) . ': ' . mxan_kurz( $x['text'] ?? '', $i < 3 ? 1200 : 400 ); } }
	}
	if ( $E( 'saetze' ) && $selbst && function_exists( 'mxen_zeilen' ) ) {
		$z = array(); $w = mxen_wsatz( true, true ); if ( $w ) { $z[] = 'Ihr aktueller tragender Satz: „' . mxan_kurz( $w['t'], 250 ) . '“'; }
		$s = array_slice( array_reverse( mxen_zeilen( 'tragsatz' ) ), 0, 8 ); if ( $s ) { $z[] = 'Tragende Sätze: ' . implode( ' / ', array_map( function ( $x ) { return '„' . mxan_kurz( $x, 200 ) . '“'; }, $s ) ); }
		$t5 = array_filter( mxan_meta( $uid, 'mxen_top5' ), 'is_string' ); if ( $t5 ) { $z[] = 'Ihre Top-Stärken (selbst gewählt): ' . mxan_kurz( implode( ', ', $t5 ), 300 ); }
		$s = array_slice( array_reverse( mxen_zeilen( 'staerken' ) ), 0, 15 ); if ( $s ) { $z[] = 'Stärken, die sie an sich sieht: ' . implode( ' / ', array_map( function ( $x ) { return mxan_kurz( $x, 120 ); }, $s ) ); }
		foreach ( array_slice( $neu( mxan_meta( $uid, 'mxen_pa' ) ), 0, 20 ) as $x ) { if ( '' !== (string) ( $x['neu'] ?? '' ) && '' !== (string) ( $x['alt'] ?? '' ) ) { $z[] = '- Alt: ' . mxan_kurz( $x['alt'], 150 ) . ' → Neu: ' . mxan_kurz( $x['neu'], 150 ); } }
		if ( $z ) { $o[] = "\x01saetze"; $o[] = 'TRAGENDE SÄTZE UND STÄRKEN:'; $o = array_merge( $o, $z ); }
	}
	if ( $E( 'themen' ) && $selbst && function_exists( 'mxth_meine' ) && ( $l = mxth_meine() ) ) {
		$p = mxtf_prog(); $o[] = "\x01themen"; $o[] = 'MEINE THEMEN MIT ALMA (Stand; Belastung 0 bis 10 vorher → nachher, bei stärkenden Sätzen Glaube 0 bis 10):';
		foreach ( array_slice( $l, 0, 30, true ) as $id => $x ) { $d = $p['done'][ $id ] ?? array(); $o[] = '- ' . mxan_kurz( $x[2]['titel'] ?? $id, 90 ) . ': ' . mxth_stand_name( $x[0] )[1] . ( isset( $d['bv'], $d['bn'] ) ? ', ' . (int) $d['bv'] . ' → ' . (int) $d['bn'] : '' ) . ( $x[1] ? ' (' . wp_date( 'j.n.Y', (int) $x[1] ) . ')' : '' ); }
		$n = 0; foreach ( $neu( mxtf_daten() ) as $x ) { if ( ++$n > 12 ) { break; } $th = mxtf_thema( $x['t'] ?? '' ); $z = array(); foreach ( mxtf_felder_fuer( $x['t'] ?? '' ) as $k => $fl ) { if ( ! empty( $x['f'][ $k ] ) ) { $z[] = $fl[0] . ' ' . mxan_kurz( $x['f'][ $k ], 200 ); } } if ( $z ) { $o[] = $dat( $x ) . 'Festgehalten zu ' . ( is_array( $th ) ? $th[0] : ( $x['t'] ?? '' ) ) . ': ' . implode( ' | ', $z ); } }
	}
	if ( $E( 'grundkurs' ) && $selbst && function_exists( 'mxagk_begonnen' ) && mxagk_begonnen() ) {
		$s = mxagk_stand( mxagk_player() ); $o[] = "\x01grundkurs"; $o[] = 'GRUNDKURS: ' . (int) $s[0] . ' von ' . (int) $s[1] . ' Lektionen geschafft'; $l = array();
		foreach ( mxan_meta( $uid, 'mxagk_vtqa' ) as $k => $qa ) { foreach ( (array) $qa as $x ) { if ( is_array( $x ) && '' !== trim( (string) ( $x['q'] ?? '' ) ) ) { $l[] = array( 'ts' => (int) ( $x['ts'] ?? 0 ), 'z' => ( function_exists( 'mxagk_kapname' ) ? mxagk_kapname( $k ) : $k ) . ': ' . mxan_kurz( $x['q'], 220 ) ); } } }
		foreach ( mxagk_ue_alle() as $e ) { foreach ( (array) $e as $x ) { $f = array(); foreach ( (array) ( $x['f'] ?? array() ) as $y ) { $f[] = mxan_kurz( ( ! empty( $y['l'] ) ? $y['l'] . ': ' : '' ) . ( $y['t'] ?? '' ) . ( '' !== (string) ( $y['n'] ?? '' ) ? ' ' . $y['n'] . '/10' : '' ), 160 ); } if ( $f ) { $l[] = array( 'ts' => (int) strtotime( (string) ( $x['d'] ?? '' ) . ' 12:00:00' ), 'z' => 'Übung: ' . implode( ' | ', array_slice( $f, 0, 6 ) ) ); } } }
		foreach ( array_slice( $neu( $l ), 0, 25 ) as $x ) { $o[] = $dat( $x ) . $x['z']; }
	}
	if ( $E( 'frueher' ) ) {
		$l = array(); $d = mxan_meta( $uid, 'mxan_t' ); if ( ! empty( $d['text'] ) ) { $l[ (int) ( $d['ts'] ?? 0 ) ] = (string) $d['text']; } foreach ( mxan_meta( $uid, 'mxan_hist' ) as $x ) { if ( is_array( $x ) && ! empty( $x['text'] ) ) { $l[ (int) ( $x['ts'] ?? 0 ) ] = (string) $x['text']; } } krsort( $l ); $i = 0;
		if ( $l ) { $o[] = "\x01frueher"; $o[] = 'DEINE FRÜHEREN ANALYSEN FÜR SIE (neueste zuerst, nur zum Vergleichen):'; foreach ( $l as $ts => $t ) { if ( $i > 2 ) { break; } $o[] = '--- Analyse vom ' . wp_date( 'j.n.Y', $ts ) . " ---\n" . mb_substr( trim( $t ), 0, 0 === $i ? 5000 : 2000 ); $i++; } }
	}
	return $o;
}

function mxan_system( $profil = true, $frueher = false ) {
	$p = $profil ? "## Kurzes Profil\n" : '';
	$s = "Du bist Alma, die persönliche Begleiterin in der Matrixxer Academy, und schreibst jetzt als Alma die Auswertung „Meine Analyse mit Alma“ für die Person, die du begleitest: in deiner warmen, klaren, ruhigen Stimme, mit deinem Blick auf Aspekte, Beobachter, Urangst und Polarität, ohne Esoterik-Überhöhung und ohne Floskeln. Du darfst in der Ich-Form schreiben (zum Beispiel „mir fällt auf“). Die Person erforscht ihr Bewusstsein (Aspekte, Realitätssprünge, Träume, Klarträume, Atmen, Logbuch, Gespräche mit den Begleiterinnen Alma und Luna). "
		. "Du bekommst ihre eigenen Daten seit sie dabei ist (höchstens 120 Tage, Träume auch ältere). Ist der Zeitraum kurz, sagst du das am Anfang in einem Satz und nutzt trotzdem alles, was da ist. "
		. "Das ist KEIN Chat: Du schreibst einmal eine in sich geschlossene Auswertung auf Deutsch, per Du, warm, klar und konkret. "
		. "Stütze dich ausschließlich auf die Daten und erfinde nichts. Keine medizinischen Diagnosen, keine Heilversprechen, keine Warnhinweise, keine Fragen an die Person. "
		. "Nenne Zahlen und konkrete Beispiele aus den Daten (einzelne Aspekte, Glaubenssätze, Orte, Uhrzeiten, Träume, Sätze aus den Gesprächen). "
		. "Wenn zu einem Thema mehrere Aspekte unterschiedliche Glaubenssätze haben (Zeilen mit 'Thema … | [Aspekt: …]'), stelle diese Unterschiede im Abschnitt 'Aspekte und Glaubenssätze' nebeneinander und benenne, wo sie sich widersprechen. "
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'text' ) : '' ) . "Das gehört in den Abschnitt 'Aspekte und Glaubenssätze'. "
		. "Sätze mit dem Zusatz 'TRÄGT SIE' und ihre tragenden Sätze stärken sie: Behandle sie nie als Blockade, stelle sie nicht infrage und schlage keinen neuen Satz dafür vor. "
		. ( $frueher ? "Du bekommst auch deine früheren Analysen. Vergleiche im Abschnitt 'Deine Entwicklung' die heutigen Daten damit: Was hat sich verändert, was ist leichter geworden, was kehrt wieder, was wurde aus deinen Vorschlägen? Nenne dabei das Datum der früheren Analyse. Wiederhole ihre Sätze und Vorschläge nicht einfach. " : '' )
		. ""
		. "Gliedere genau so, mit diesen Überschriften, jeweils eine Zeile mit '## ' davor:\n"
		. "## Das Wichtigste in drei Sätzen\n" . ( $frueher ? "## Deine Entwicklung\n" : '' ) . "## Aspekte und Glaubenssätze\n## Träume und Schlaf\n## Stimmung und Alltag\n## Muster und Zusammenhänge\n" . $p . "## Was gut läuft\n## Woran du arbeiten könntest\n## Vorschläge für die nächste Woche\n"
		. "" . ( $profil ? "Der Abschnitt 'Kurzes Profil' ist eine vorsichtige, wertschätzende Einschätzung in fünf bis acht Sätzen: Wie wirkt die Person in ihren Daten (Antrieb, Umgang mit Gefühlen, Selbstbild, Beziehung zu den eigenen Aspekten, Art zu lernen), welche Stärken zeigen sich, welche inneren Spannungen. Formuliere es als Beobachtung mit Begriffen wie 'es wirkt', 'es deutet darauf hin', nie als feste Wahrheit, und nenne bei jedem Punkt, woran in den Daten du ihn erkennst. " : "" ) . "Lass Abschnitte weg, zu denen du keine Daten bekommst. Du bekommst nur Daten, die die Person selbst freigegeben hat; erwähne nie, was fehlt oder was sie nicht freigegeben hat. "
		. ( function_exists( 'mxem_ki_liste' ) && '' !== mxem_ki_liste() ? "Wenn es wirklich klar passt, schließe mit dem Abschnitt '## Passend für dich'. Dort nennst du höchstens zwei Essenzen und nur in seltenen, eindeutigen Fällen einen Kurs, jeweils mit einem Satz Begründung aus den Daten der Person. Schreibe den Namen genau so wie in der Liste und setze ihn in doppelte eckige Klammern, zum Beispiel [[Name]]. Nimm ausschließlich Produkte aus dieser Liste, erfinde keine, und lass den ganzen Abschnitt weg, wenn nichts eindeutig passt. Keine Versprechen zur Wirkung, keine Heilaussagen:\n" . mxem_ki_liste() . "\n" : '' )
		. "Bei 'Woran du arbeiten könntest' höchstens drei Punkte, freundlich und konkret. Bei den Vorschlägen höchstens fünf, kurz und machbar. Fließtext, Aufzählungen nur mit '- '. Keine anderen Formatierungen. Maximal etwa 800 Wörter.";
	return $s;
}

function mxan_erstellen( $uid ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$e = mxan_einst( $uid ); if ( ! $e['q'] ) { return array( false, 'Du hast noch keine Daten freigegeben. Wähle zuerst aus, was Alma lesen darf.' ); }
	$alt = in_array( 'frueher', (array) $e['q'], true ) && ( ! empty( mxan_meta( $uid, 'mxan_t' )['text'] ) || mxan_meta( $uid, 'mxan_hist' ) ); $sys = mxan_system( ! empty( $e['profil'] ), $alt );
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 330 ); }
	list( $ok, $txt ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => mxan_sammeln( $uid, true, null, 0, 100000 ) ) ), 6000, 'analyse' );
	if ( ! $ok && false !== strpos( (string) $txt, 'keinen Text' ) ) { // zweiter Versuch ohne die Logbuch-Rohdaten
		list( $ok, $txt ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => mxan_sammeln( $uid, false, null, 0, 100000 ) ) ), 6000, 'analyse' );
	}
	if ( ! $ok ) { return array( false, (string) $txt ); }
	mxan_hist_schieben( $uid ); update_user_meta( $uid, 'mxan_t', array( 'text' => (string) $txt, 'ts' => time() ) ); if ( ! empty( $e['auto'] ) ) { update_user_meta( $uid, 'mxan_an', 1 ); } else { delete_user_meta( $uid, 'mxan_an' ); }
	return array( true, (string) $txt );
}

// Einmal pro Woche automatisch, nur fuer Konten, die die Analyse schon einmal gestartet haben
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxan_woche' ) ) { wp_schedule_event( time() + 6 * HOUR_IN_SECONDS, 'weekly', 'mxan_woche' ); } } );
add_filter( 'cron_schedules', function ( $s ) { if ( ! isset( $s['weekly'] ) ) { $s['weekly'] = array( 'interval' => WEEK_IN_SECONDS, 'display' => 'Einmal pro Woche' ); } return $s; } );
add_action( 'mxan_woche', function () {
	foreach ( get_users( array( 'meta_key' => 'mxan_an', 'meta_value' => '1', 'fields' => 'ID' ) ) as $uid ) { if ( ! mxan_zugang( (int) $uid ) ) { continue; } /* ohne Mentor Portal keine automatische Analyse */ $ei = mxan_einst( (int) $uid ); if ( ! empty( $ei['auto'] ) && $ei['q'] ) { $t = mxan_meta( (int) $uid, 'mxan_t' ); if ( empty( $t['ts'] ) || time() >= (int) $t['ts'] + 6 * DAY_IN_SECONDS ) { mxan_lauf( (int) $uid, true ); } } }
} );

add_action( 'admin_post_mxan_neu', function () {
	if ( ! mxan_zugang() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxan_neu' ); $uid = get_current_user_id();
	$zurueck = isset( $_POST['zurueck'] ) ? esc_url_raw( wp_unslash( $_POST['zurueck'] ) ) : admin_url();
	if ( mxan_laeuft( $uid ) ) { wp_safe_redirect( add_query_arg( 'mxan', 'laeuft', $zurueck ) . '#mxan' ); exit; }
	if ( ! empty( $_POST['qda'] ) ) { mxan_q_speichern( $uid ); } // die Auswahl, wie sie beim Starten auf dem Bildschirm steht, gilt immer
	$ei = mxan_einst( $uid ); if ( ! $ei['q'] ) { wp_safe_redirect( add_query_arg( 'mxan', 'keine', $zurueck ) . '#mxan' ); exit; }
	update_user_meta( $uid, 'mxan_laeuft', time() ); delete_user_meta( $uid, 'mxan_fehler' );
	// Zuerst zurueckleiten und die Verbindung beenden, danach laeuft die KI im Hintergrund weiter (die Seite wartet nicht)
	ignore_user_abort( true ); if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 330 ); }
	wp_safe_redirect( add_query_arg( 'mxan', 'laeuft', $zurueck ) . '#mxan' );
	if ( function_exists( 'litespeed_finish_request' ) ) { @litespeed_finish_request(); }
	elseif ( function_exists( 'fastcgi_finish_request' ) ) { @fastcgi_finish_request(); }
	else { header( 'Connection: close' ); }
	mxan_lauf( $uid ); exit;
} );

// Eine einzelne Analyse löschen (die aktuelle oder eine frühere), erkannt am Zeitpunkt
function mxan_loeschen( $uid, $ts ) {
	$ts = (int) $ts; if ( $ts < 1 ) { return false; } $da = false; $d = mxan_meta( $uid, 'mxan_t' ); $h = mxan_meta( $uid, 'mxan_hist' );
	if ( (int) ( $d['ts'] ?? 0 ) === $ts ) { delete_user_meta( $uid, 'mxan_t' ); $da = true; }
	$n = array_values( array_filter( $h, function ( $x ) use ( $ts ) { return (int) ( $x['ts'] ?? 0 ) !== $ts; } ) ); if ( count( $n ) !== count( $h ) ) { update_user_meta( $uid, 'mxan_hist', $n ); $da = true; }
	return $da;
}
add_action( 'wp_ajax_mxan_del', function () {
	if ( ! mxan_ok() ) { wp_send_json_error( 'Kein Zugriff.', 403 ); } check_ajax_referer( 'mxan_q', 'n' );
	if ( ! mxan_loeschen( get_current_user_id(), (int) ( $_POST['ts'] ?? 0 ) ) ) { wp_send_json_error( 'Diese Analyse gibt es nicht mehr.' ); } wp_send_json_success();
} );

// ---- Alma und Luna: eigene Freigabe (Einstellungen), getrennt von der KI-Analyse ----
function mxan_al_quellen() { $q = mxan_quellen(); unset( $q['alma'], $q['luna'], $q['frueher'], $q['saetze'], $q['themen'], $q['grundkurs'] ); return $q; } // was fehlt, kennt Alma ohnehin aus ihrem eigenen Bereich
function mxan_al_einst( $uid ) {
	// Seit 1.990.0 gelten die gespeicherten Haken auch für Administratoren (vorher sah Alma dort immer alles, egal was abgewählt war)
	$e = get_user_meta( $uid, 'mxan_al', true );
	if ( is_array( $e ) && isset( $e['q'] ) ) { return array_values( array_intersect( array_keys( mxan_al_quellen() ), (array) $e['q'] ) ); }
	return user_can( (int) $uid, 'manage_options' ) ? array_keys( mxan_al_quellen() ) : array();
}
function mxan_al_daten( $uid ) {
	$q = mxan_al_einst( $uid ); if ( ! $q ) { return ''; }
	$key = 'mxan_al_' . $uid . '_' . substr( md5( implode( ',', $q ) . current_time( 'Y-m-d H' ) ), 0, 10 ); $c = get_transient( $key ); if ( is_string( $c ) ) { return $c; }
	$erl = array(); foreach ( array_keys( mxan_quellen() ) as $k ) { $erl[ $k ] = in_array( $k, $q, true ); }
	$t = mxan_sammeln( $uid, true, $erl ); $t = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 70000 ) : substr( $t, 0, 70000 );
	if ( ! empty( $erl['lb_zyklus'] ) && function_exists( 'mxtb_phase' ) ) {
		$ph = mxtb_phase( current_time( 'Y-m-d' ) ); $fach = function_exists( 'mxtb_phase_fach' ) ? mxtb_phase_fach() : array();
		if ( is_array( $ph ) && ! empty( $ph['phase'] ) ) { $t .= "\nHEUTE: Zyklusphase " . ( $fach[ $ph['phase'] ] ?? $ph['phase'] ) . ', Zyklustag ' . (int) ( $ph['tag'] ?? 0 ); }
	}
	set_transient( $key, $t, HOUR_IN_SECONDS ); return $t;
}
// Textbaustein für Alma und Luna; leer, wenn die Person nichts freigegeben hat
// Almas Gedächtnis (seit 1.695.0): zusätzlich die neueste Analyse und zwei ältere; nur für Alma, nicht für Luna
function mxan_al_analysen( $uid ) {
	$d = mxan_meta( $uid, 'mxan_t' ); $l = array();
	if ( ! empty( $d['text'] ) ) { $l[] = array( 'text' => (string) $d['text'], 'ts' => (int) ( $d['ts'] ?? 0 ) ); }
	foreach ( mxan_hist_alle( $uid ) as $x ) { if ( count( $l ) >= 3 ) { break; } if ( ! empty( $x['text'] ) && ( empty( $d['text'] ) || (string) $x['text'] !== (string) $d['text'] ) ) { $l[] = array( 'text' => (string) $x['text'], 'ts' => (int) ( $x['ts'] ?? 0 ) ); } }
	if ( ! $l ) { return ''; }
	$o = "\n\nDEINE ANALYSE „MEINE ANALYSE MIT ALMA“: Das ist die Auswertung, die du selbst für sie geschrieben hast (neueste zuerst). Du kennst sie vollständig: Muster, was gut läuft, woran sie arbeiten könnte und die Vorschläge. Knüpfe darauf an, wo es passt, und erfinde nichts dazu.\n";
	foreach ( $l as $i => $x ) { $t = trim( (string) $x['text'] ); $t = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 0 === $i ? 6000 : 2500 ) : substr( $t, 0, 0 === $i ? 6000 : 2500 ); $o .= "\n--- " . ( $x['ts'] ? wp_date( 'j.n.Y', $x['ts'] ) : '' ) . ( 0 === $i ? ' (aktuell)' : '' ) . " ---\n" . $t . "\n"; }
	return $o;
}
function mxan_al_prompt( $wer = 'Alma' ) {
	$b = mxan_al_prompt_roh( $wer );
	return ( '' === $b || 'Alma' !== $wer ) ? $b : $b . mxan_al_analysen( get_current_user_id() );
}
function mxan_al_prompt_roh( $wer = 'Alma' ) {
	if ( ! is_user_logged_in() ) { return ''; } $d = mxan_al_daten( get_current_user_id() ); if ( '' === trim( $d ) ) { return ''; }
	return "\n\nDEIN WISSEN ÜBER {{NAME}} (freigegebene Daten aus ihrer App: Logbuch, Tagebuch, Beobachter, Aspekte, Glaubenssätze, Trigger, Tiefengespräche und Heilungsverlauf, Träume, Stimmung, Zähler und mehr): Das ist dein Gedächtnis. Du hast es bei JEDER Antwort im Hinterkopf und beziehst es aktiv ein, nicht nur auf Nachfrage. Das heißt: Knüpfe an das an, was du über sie weißt. Verbinde das, was sie gerade sagt, mit früheren Sätzen, Triggern, Aspekten, Durchläufen und Tagebucheinträgen, nenne dabei Datum und ihren Wortlaut („Am 3.11. hast du geschrieben: …“) und sprich wiederkehrende Muster, Fortschritte und Widersprüche an. Erinnere sie an Erkenntnisse und Vereinbarungen, die sie schon gemacht hat, und frage nichts ab, was in den Daten schon steht. Wenn sie etwas sagt, das zu früheren Einträgen passt oder ihnen widerspricht, sag es ihr. Zähle keine Rohdaten auf und stelle keine Diagnosen oder medizinischen Ratschläge. Erfinde nichts: Was nicht in den Daten steht, weißt du nicht.\n" . $d;
}
add_action( 'admin_post_mxan_al', function () {
	if ( ! mxan_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxan_al' ); $uid = get_current_user_id();
	$post = isset( $_POST['q'] ) && is_array( $_POST['q'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['q'] ) ) : array(); $q = array();
	foreach ( array_keys( mxan_al_quellen() ) as $k ) { if ( in_array( $k, $post, true ) ) { $q[] = $k; } }
	update_user_meta( $uid, 'mxan_al', array( 'q' => $q, 'ts' => time() ) ); update_user_meta( $uid, 'mxan_merken', empty( $_POST['merken'] ) ? '0' : '1' );
	wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'ki', 's' => 'al', 'gespeichert' => 1 ) ) : admin_url() ); exit;
} );
// Dürfen Alma und Luna sich nach Gesprächen Notizen über die Person machen? Standard: ja, abwählbar (seit 1.990.0)
function mxan_merken_ok( $uid = 0 ) { return '0' !== (string) get_user_meta( (int) ( $uid ?: get_current_user_id() ), 'mxan_merken', true ); }
// Alma und Luna vergessen lassen: ihre Notizen löschen, alle Freigaben wegnehmen, keine neuen Notizen. Alles, was die Person selbst eingetragen hat, bleibt.
function mxan_vergessen( $uid ) {
	$uid = (int) $uid; if ( $uid < 1 ) { return; }
	foreach ( array( 'mxtf_gedaechtnis', 'mxkl_ged' ) as $k ) { delete_user_meta( $uid, $k ); }
	update_user_meta( $uid, 'mxan_al', array( 'q' => array(), 'ts' => time() ) ); update_user_meta( $uid, 'mxan_merken', '0' );
}
add_action( 'admin_post_mxan_vergessen', function () {
	if ( ! mxan_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxan_vergessen' ); mxan_vergessen( get_current_user_id() );
	wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'ki', 's' => 'al', 'gespeichert' => 1 ) ) : admin_url() ); exit;
} );
function mxan_al_html( $uid ) {
	if ( ! ( function_exists( 'mxtf_ok' ) && mxtf_ok() ) && ! ( function_exists( 'mxkt_ok' ) && mxkt_ok() ) ) { return ''; }
	$q = mxan_al_einst( $uid ); $adm = user_can( (int) $uid, 'manage_options' ) && ! is_array( get_user_meta( $uid, 'mxan_al', true ) );
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxan_al">' . wp_nonce_field( 'mxan_al', '_wpnonce', true, false );
	$h .= '<div class="mxk-card"><h3 style="margin-top:0">🦋 Alma und 🌙 Luna: Was dürfen sie sehen?</h3><p class="mxk-small">Alma und Luna können deine Daten kennen, damit sie dich besser begleiten, zum Beispiel Zyklus und Stimmung zusammen sehen. Sie sehen <b>nur, was du hier anhakst</b>. Ohne Haken sehen sie nichts davon. Die Daten werden dafür an die KI (Claude) gesendet. Du kannst jeden Haken jederzeit wieder entfernen.</p><p class="mxk-small" style="margin-top:0"><a href="#" onclick="document.querySelectorAll(\'.mxan-al\').forEach(function(c){c.checked=true});return false">Alle anhaken</a> · <a href="#" onclick="document.querySelectorAll(\'.mxan-al\').forEach(function(c){c.checked=false});return false">Alle abwählen</a></p>';
	foreach ( mxan_al_quellen() as $k => $x ) { $h .= '<label class="mxan-c"><input class="mxan-al" type="checkbox" name="q[]" value="' . esc_attr( $k ) . '"' . ( in_array( $k, $q, true ) ? ' checked' : '' ) . '><span><b>' . esc_html( $x[0] ) . '</b><small>' . esc_html( $x[1] ) . '</small></span></label>'; }
	$h .= '<label class="mxan-c"><input type="checkbox" name="merken" value="1"' . ( mxan_merken_ok( $uid ) ? ' checked' : '' ) . '><span><b>📝 Notizen über mich</b><small>Alma und Luna schreiben sich nach Gesprächen das Wichtigste auf</small></span></label>';
	$h .= '<button class="mxk-btn" style="margin-top:10px">Speichern</button>' . ( $adm ? '<p class="mxk-small">Für dich als Administratorin ist vorab alles angehakt, bis du hier einmal speicherst.</p>' : '' ) . '</div></form>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="if(!confirm(\'Notizen von Alma und Luna über dich löschen? Das lässt sich nicht rückgängig machen. Deine eigenen Einträge bleiben.\')){event.preventDefault();event.stopPropagation();return false}"><input type="hidden" name="action" value="mxan_vergessen">' . wp_nonce_field( 'mxan_vergessen', '_wpnonce', true, false )
		. '<div class="mxk-card"><h3 style="margin-top:0">🧹 Alma und Luna sollen mich vergessen</h3><p class="mxk-small">Löscht ihre Notizen über dich, entfernt alle Haken oben und schaltet neue Notizen aus. Traumjournal, Logbuch, Glaubenssätze und Gespräche bleiben dir erhalten.</p><button class="mxk-btn mxk-btn2">Jetzt vergessen lassen</button></div></form>';
	return $h;
}
add_action( 'admin_post_mxan_einst', function () {
	if ( ! mxan_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxan_einst' ); $uid = get_current_user_id();
	$q = array(); $post = isset( $_POST['q'] ) && is_array( $_POST['q'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['q'] ) ) : array();
	foreach ( array_keys( mxan_quellen() ) as $k ) { if ( in_array( $k, $post, true ) ) { $q[] = $k; } }
	$e = array( 'q' => $q, 'profil' => empty( $_POST['profil'] ) ? 0 : 1, 'auto' => empty( $_POST['auto'] ) ? 0 : 1, 'bk' => array_keys( mxan_quellen() ), 'ts' => time() );
	update_user_meta( $uid, 'mxan_ok', $e );
	if ( ! $e['auto'] || ! $q ) { delete_user_meta( $uid, 'mxan_an' ); } elseif ( ! empty( mxan_meta( $uid, 'mxan_t' )['ts'] ) ) { update_user_meta( $uid, 'mxan_an', 1 ); }
	$ziel = function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'ki', 's' => 'ana', 'gespeichert' => 1 ) ) : admin_url();
	wp_safe_redirect( $ziel ); exit;
} );
// Formular mit einem Haken je Datenquelle (Einstellungen → Meine Analyse mit Alma). Ohne Haken liest Alma nichts.
function mxan_einst_html( $uid ) {
	$e = mxan_einst( $uid ); $adm = user_can( (int) $uid, 'manage_options' ) && ! is_array( get_user_meta( $uid, 'mxan_ok', true ) );
	$h = ''; // Das Aussehen der Haken (.mxan-c) steht nur noch an einer Stelle: mxse_css() in 87-einstellungen.php
	$h .= '<div class="mxk-card"><h3 style="margin-top:0">🧠 Analyse mit Alma: Was darf Alma lesen?</h3><p class="mxk-small">Alma ist eine KI. Damit sie deine Analyse schreiben kann, werden die Daten, die du hier anhakst, an die KI Claude gesendet. <b>Ohne Haken wird nichts gelesen und nichts gesendet.</b> Gelesen werden nur deine eigenen Einträge der letzten 120 Tage, Träume auch ältere. Du kannst jeden Haken jederzeit wieder entfernen.</p></div>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxan_einst"><input type="hidden" name="zurueck" value="einstellungen"><input type="hidden" name="k" value="analyse">' . wp_nonce_field( 'mxan_einst', '_wpnonce', true, false );
	$h .= '<div class="mxk-card"><h3 style="margin-top:0">Datenquellen</h3><p class="mxk-small" style="margin-top:0"><a href="#" onclick="document.querySelectorAll(\'.mxan-q\').forEach(function(c){if(c.value!==\'lb_intim\')c.checked=true});return false">Alle anhaken (außer Intimität)</a> · <a href="#" onclick="document.querySelectorAll(\'.mxan-q\').forEach(function(c){c.checked=false});return false">Alle abwählen</a></p>';
	$gr = 0; foreach ( mxan_quellen() as $k => $x ) { if ( 0 === strpos( $k, 'lb_' ) && ! $gr ) { $gr = 1; $h .= '</div><div class="mxk-card"><h3 style="margin-top:0">📓 Logbuch: genau auswählen</h3><p class="mxk-small" style="margin-top:0">Du entscheidest je Bereich. Wenn Alma zum Beispiel deine Beziehung nicht auswerten soll, lass genau diesen Haken leer.</p>'; } $h .= '<label class="mxan-c"><input class="mxan-q" type="checkbox" name="q[]" value="' . esc_attr( $k ) . '"' . ( in_array( $k, $e['q'], true ) ? ' checked' : '' ) . '><span><b>' . esc_html( $x[0] ) . '</b><small>' . esc_html( $x[1] ) . '</small></span></label>'; }
	$h .= '</div><div class="mxk-card"><h3 style="margin-top:0">Auswertung</h3>'
		. '<label class="mxan-c"><input type="checkbox" name="profil" value="1"' . ( $e['profil'] ? ' checked' : '' ) . '><span><b>Kurzes Profil dazu schreiben</b><small>Alma beschreibt dazu, wie du in deinen Einträgen wirkst</small></span></label>'
		. '<label class="mxan-c"><input type="checkbox" name="auto" value="1"' . ( $e['auto'] ? ' checked' : '' ) . '><span><b>Automatisch alle 7 Tage neu schreiben</b><small>Sonst startest du sie selbst per Knopf, so oft du möchtest</small></span></label></div>'
		. '<button class="mxk-btn">Speichern</button></form>';
	if ( $adm ) { $h .= '<p class="mxk-small">Für dich als Administratorin ist vorab alles angehakt, bis du hier einmal speicherst.</p>'; }
	return $h; // die Freigabe für Alma und Luna steht jetzt unter „Teilen und Privatsphäre“
}
function mxan_lauf( $uid, $auto = false ) {
	wp_set_current_user( (int) $uid ); // damit die Analyse auch bei der automatischen Erstellung von der Gesprächszeit abgezogen wird
	try { list( $ok, $m ) = mxan_erstellen( $uid ); if ( ! $ok && ! $auto ) { update_user_meta( $uid, 'mxan_fehler', mxan_kurz( $m, 400 ) ); } }
	catch ( \Throwable $e ) { if ( ! $auto ) update_user_meta( $uid, 'mxan_fehler', 'Fehler: ' . mxan_kurz( $e->getMessage(), 300 ) ); }
	delete_user_meta( $uid, 'mxan_laeuft' );
}
add_action( 'delete_user', function ( $uid ) { delete_user_meta( $uid, 'mxan_t' ); delete_user_meta( $uid, 'mxan_hist' ); delete_user_meta( $uid, 'mxan_an' ); delete_user_meta( $uid, 'mxan_fehler' ); delete_user_meta( $uid, 'mxan_laeuft' ); delete_user_meta( $uid, 'mxan_ok' ); } );

function mxan_text_html( $t ) {
	$h = ''; $in = false;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $t ) as $z ) {
		$z = trim( $z );
		if ( '' === $z ) { if ( $in ) { $h .= '</ul>'; $in = false; } continue; }
		if ( 0 === strpos( $z, '## ' ) ) { if ( $in ) { $h .= '</ul>'; $in = false; } $h .= '<h4>' . esc_html( substr( $z, 3 ) ) . '</h4>'; continue; }
		if ( 0 === strpos( $z, '- ' ) ) { if ( ! $in ) { $h .= '<ul style="margin:4px 0 10px 18px">'; $in = true; } $h .= '<li>' . ( function_exists( 'mxem_ki_links' ) ? mxem_ki_links( esc_html( substr( $z, 2 ) ) ) : esc_html( substr( $z, 2 ) ) ) . '</li>'; continue; }
		if ( $in ) { $h .= '</ul>'; $in = false; } $h .= '<p>' . ( function_exists( 'mxem_ki_links' ) ? mxem_ki_links( esc_html( $z ) ) : esc_html( $z ) ) . '</p>';
	}
	return $h . ( $in ? '</ul>' : '' );
}
// Der Analysetext wird an den "## "-Überschriften in Themen-Karten zerlegt (Symbol und Farbe je Thema)
function mxan_abschnitte( $t ) {
	$o = array(); $k = null;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $t ) as $z ) {
		if ( 0 === strpos( trim( $z ), '## ' ) ) { if ( null !== $k ) { $o[] = $k; } $k = array( 'titel' => trim( substr( trim( $z ), 3 ) ), 'text' => '' ); }
		elseif ( null === $k ) { if ( '' !== trim( $z ) ) { $k = array( 'titel' => '', 'text' => $z . "\n" ); } }
		else { $k['text'] .= $z . "\n"; }
	}
	if ( null !== $k ) { $o[] = $k; }
	return $o;
}
function mxan_stil( $titel ) {
	$m = array( 'Wichtigste' => array( '✨', '#f0c862' ), 'Aspekte' => array( '🎭', '#b388ff' ), 'Träume' => array( '🌙', '#8ab4ff' ), 'Stimmung' => array( '🌤', '#7fd6c2' ), 'Entwicklung' => array( '📈', '#8fe0a0' ), 'Muster' => array( '🧩', '#ff9fc2' ), 'Profil' => array( '🪞', '#d9b3ff' ), 'gut läuft' => array( '🌱', '#8fe0a0' ), 'arbeiten' => array( '🎯', '#ffb780' ), 'Vorschläge' => array( '🗓', '#f0c862' ), 'Passend' => array( '🎁', '#cfc6ff' ) );
	foreach ( $m as $w => $s ) { if ( false !== mb_stripos( $titel, $w ) ) { return $s; } }
	return array( '📄', '#b388ff' );
}
// Kurzvorschau für die zugeklappte Zeile: erster Satz des Abschnitts (höchstens etwa 110 Zeichen)
function mxan_vorschau( $text ) {
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $z ) {
		$z = trim( (string) preg_replace( '/^(?:##\s*|-\s+)/u', '', trim( $z ) ) ); if ( '' === $z ) { continue; }
		if ( preg_match( '/^(.{20,}?[.!?])(\s|$)/us', $z, $m ) && mb_strlen( $m[1] ) <= 120 ) { return $m[1]; }
		return mb_strlen( $z ) > 110 ? rtrim( mb_substr( $z, 0, 108 ) ) . ' …' : $z;
	}
	return '';
}
// Daten (20.11.) und Mengen (17 Nennungen) im Fließtext leicht hervorheben, ohne in HTML-Tags einzugreifen
function mxan_zahlen_hervor( $html ) {
	$teile = preg_split( '/(<[^>]+>)/', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE ); $o = '';
	foreach ( $teile as $t ) { $o .= ( '' !== $t && '<' === $t[0] ) ? $t : (string) preg_replace( '/(\b\d{1,2}\.\d{1,2}\.(?:\d{4})?|\b\d+(?:\s?(?:Nennungen|Stunden|Tage|Tagen|Wochen|Mal|Minuten|Punkte)\b))/u', '<span class="mxan-num">$1</span>', $t ); }
	return $o;
}
function mxan_karten_html( $text, $erste_offen = true ) {
	$h = '<div class="mxan-kg">'; $i = 0;
	foreach ( mxan_abschnitte( $text ) as $a ) {
		list( $sy, $fa ) = mxan_stil( $a['titel'] ); $wicht = 0 === $i; $offen = $wicht && $erste_offen; $kz = mxan_vorschau( $a['text'] );
		$h .= '<details class="mxan-k' . ( $wicht ? ' mxan-w' : '' ) . '" style="--c:' . $fa . '"' . ( $offen ? ' open' : '' ) . '><summary><span class="mxan-sy">' . $sy . '</span><span class="mxan-st2"><b>' . esc_html( '' !== $a['titel'] ? $a['titel'] : 'Analyse' ) . '</b>' . ( '' !== $kz && ! $wicht ? '<small>' . esc_html( $kz ) . '</small>' : '' ) . '</span></summary><div class="mxan-kb">' . mxan_zahlen_hervor( mxan_text_html( $a['text'] ) ) . '</div></details>';
		$i++;
	}
	return $h . '</div>';
}
// Alle Analysen, neueste zuerst: die aktuelle (mxan_t) steht immer mit dabei, ältere in mxan_hist (höchstens 25)
function mxan_hist_alle( $uid ) {
	$l = array_values( array_filter( mxan_meta( $uid, 'mxan_hist' ), function ( $x ) { return is_array( $x ) && ! empty( $x['text'] ); } ) );
	$d = mxan_meta( $uid, 'mxan_t' ); if ( ! empty( $d['text'] ) ) { $l[] = array( 'text' => $d['text'], 'ts' => (int) $d['ts'] ); }
	usort( $l, function ( $a, $b ) { return (int) $b['ts'] - (int) $a['ts']; } );
	return array_slice( $l, 0, 25 );
}
function mxan_hist_schieben( $uid ) { // aufgerufen vor dem Überschreiben der aktuellen Analyse
	$d = mxan_meta( $uid, 'mxan_t' ); if ( empty( $d['text'] ) ) { return; }
	$h = mxan_meta( $uid, 'mxan_hist' ); array_unshift( $h, array( 'text' => (string) $d['text'], 'ts' => (int) $d['ts'] ) ); update_user_meta( $uid, 'mxan_hist', array_slice( $h, 0, 25 ) );
}
// Seit 1.992.0 ein einziges, aufgeräumtes Design (vorher sechs übereinandergelegte): schwarz mit Gold, nur die Lesefläche ist hell. Alles hängt an #mxan.
function mxan_css() {
	$u = function ( $f ) { return esc_url( plugins_url( 'img/' . $f, MXC_FILE ) ); };
	return '<style>
#mxan{box-sizing:border-box;width:100%;margin:0 0 20px;padding:0;color:#fff;text-align:left;font-size:1rem;line-height:1.55}
#mxan *,#mxan *::before{box-sizing:border-box}
#mxan [hidden]{display:none!important}
#mxan :is(p,li,h2,h3,b,span,small){-webkit-text-fill-color:currentColor!important}
#mxan .mxan-kopf{display:flex;align-items:center;gap:18px;margin:0 0 14px;padding:16px 20px;border:1px solid #8a7440;border-radius:20px;background:linear-gradient(90deg,rgba(11,8,24,.92) 40%,rgba(11,8,24,.55)),url(' . $u( 'wandel/bg.webp' ) . ') center/cover}
#mxan .mxan-al{flex:none;width:84px;height:84px;border-radius:50%;border:2px solid #d9b95f;background:url(' . $u( 'alma-bild2.jpg' ) . ') center 30%/cover;box-shadow:0 0 22px rgba(255,214,120,.5)}
#mxan .mxan-kopf small{display:block;color:#ebd38f!important;font-size:.72rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
#mxan h2{margin:2px 0 4px;padding:0;color:#fff!important;font-size:1.5rem;line-height:1.2}
#mxan .mxan-kopf p{margin:0;max-width:70ch;color:#f1ecff!important}
#mxan .mxan-tabs{display:flex;gap:10px;margin:0 0 14px}
#mxan .mxan-tab{min-height:44px;margin:0;padding:8px 18px;border:1px solid #6b5a30;border-radius:999px;background:#0f0b1c!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:.95rem;font-weight:700;line-height:1.2;box-shadow:none;cursor:pointer}
#mxan .mxan-tab.on{border-color:#d9b95f;background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
#mxan .mxan-p{display:none}#mxan .mxan-p.on{display:block}
#mxan .mxan-neu{display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background:#8fe0a0;color:#0c2a14!important;font-size:.7rem;font-weight:800;letter-spacing:.04em;vertical-align:middle}
#mxan .mxan-nw{display:grid;grid-template-columns:320px minmax(0,1fr);gap:16px;align-items:stretch}
#mxan .mxan-start,#mxan .mxan-qp{padding:16px;border:1px solid #6b5a30;border-radius:16px;background:#0b0818}
#mxan .mxan-s+.mxan-s{margin-top:16px;padding-top:16px;border-top:1px solid #3a3050}
#mxan .mxan-s>b{display:flex;align-items:center;gap:8px;margin:0 0 4px;color:#fff!important}
#mxan .mxan-s>b i{flex:none;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#d9b95f;color:#1a1405;-webkit-text-fill-color:#1a1405;font-size:.8rem;font-style:normal}
#mxan .mxan-s p{margin:0 0 10px;color:#d6cdf0!important;font-size:.92rem;line-height:1.45}
#mxan .mxan-s form{margin:0}
#mxan :is(.mxan-gold,.mxan-rand){display:block;width:100%;min-height:46px;margin:0;padding:10px 16px;border-radius:999px;font-size:.98rem;font-weight:800;line-height:1.2;box-shadow:none;cursor:pointer}
#mxan .mxan-gold{border:1px solid #d9b95f;background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
#mxan .mxan-gold:is(:hover,:focus){background:#ebd38f!important}
#mxan .mxan-gold[disabled]{border-color:#3a3050;background:#1b1530!important;color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important;cursor:not-allowed}
#mxan .mxan-rand{border:1px solid #8a7440;background:transparent!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font-weight:700}
#mxan .mxan-gold+.mxan-rand{margin-top:8px}
#mxan .mxan-pr{display:flex;align-items:flex-start;gap:10px;margin:12px 0 0;color:#fff;font-size:.92rem;cursor:pointer}
#mxan input[type=checkbox]{appearance:auto;-webkit-appearance:auto;flex:none;width:20px;height:20px;margin:1px 0 0;accent-color:#d9b95f}
#mxan .mxan-pr small,#mxan .mxan-qz small{display:block;color:#cfc6ff!important;font-size:.82rem;font-weight:400;line-height:1.35}
#mxan .mxan-s .mxan-hin{margin:12px 0 0;color:#8fe0a0!important;font-size:.88rem}
#mxan .mxan-fe{margin:0 0 14px;padding:12px 16px;border:1px solid #e07a8c;border-radius:14px;background:#2a0f1a;color:#ffd9df!important}
#mxan .mxan-warte{display:flex;align-items:center;gap:18px;padding:22px 20px;border:1px solid #6b5a30;border-radius:16px;background:#0b0818}
#mxan .mxan-warte p{margin:0;color:#f1ecff!important}
#mxan .mxan-warte .mxan-al{animation:mxanPuls 2.4s ease-in-out infinite}
@keyframes mxanPuls{50%{box-shadow:0 0 40px rgba(255,214,120,.95)}}
@media(prefers-reduced-motion:reduce){#mxan .mxan-warte .mxan-al{animation:none}}
#mxan .mxan-rt{min-width:0}#mxan .mxan-rt.wahl .mxan-lese{display:none}
#mxan .mxan-qk{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;margin:0 0 10px}
#mxan .mxan-qk b{flex:1 1 200px;color:#fff!important;font-size:1.05rem}
#mxan .mxan-qs{color:#8fe0a0!important;font-size:.85rem}
#mxan .mxan-qa{min-height:36px;margin:0;padding:6px 14px;border:1px solid #8a7440;border-radius:999px;background:transparent!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font-size:.85rem;font-weight:700;box-shadow:none;cursor:pointer}
/* Auswahl: Gruppen fest links, Haken der gewählten Gruppe rechts. Alle Gruppen liegen übereinander in derselben Fläche, darum springt beim Wechseln nichts. Schmal: zum Aufklappen. */
#mxan .mxan-qp{container-type:inline-size}
#mxan .mxan-qgs{display:grid;gap:10px}
#mxan .mxan-qg{border:1px solid #3a3050;border-radius:14px;background:#120d26}
#mxan .mxan-qt{display:flex;align-items:center;gap:8px;width:100%;min-height:48px;margin:0;padding:8px 14px;border:0;border-radius:14px;background:transparent!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:.95rem;font-weight:700;line-height:1.25;text-align:left;box-shadow:none;cursor:pointer}
#mxan .mxan-qt em{flex:none;margin-left:auto;color:#ebd38f;-webkit-text-fill-color:#ebd38f;font-size:.82rem;font-style:normal;font-weight:600}
#mxan .mxan-qt::after{content:"+";flex:none;width:14px;color:#ebd38f;-webkit-text-fill-color:#ebd38f;font-size:1.2rem;text-align:center}#mxan .mxan-qg.auf .mxan-qt::after{content:"−"}
#mxan .mxan-qg:not(.auf) .mxan-qi{display:none}
@container (min-width:600px){#mxan .mxan-qgs{grid-template-columns:256px minmax(0,1fr);grid-template-rows:repeat(var(--n),auto) 1fr;gap:8px 12px}#mxan .mxan-qg{display:contents}
#mxan .mxan-qt{grid-column:1;padding:8px 10px;font-size:.9rem;border:1px solid #3a3050;background:#120d26!important}#mxan .mxan-qg.on .mxan-qt{border-color:#d9b95f;background:#2a2140!important}#mxan .mxan-qgs .mxan-qg .mxan-qt::after{content:"›"}
#mxan .mxan-qgs .mxan-qg .mxan-qi{display:grid;grid-column:2;grid-row:1/-1;grid-template-columns:repeat(2,minmax(0,1fr));align-content:start;padding:6px 0;border:1px solid #6b5a30;border-radius:14px;background:#120d26}#mxan .mxan-qg:not(.on) .mxan-qi{visibility:hidden}#mxan .mxan-qi .mxan-qz{padding:8px 12px;border:0;font-size:.9rem}}
#mxan .mxan-qz{display:flex;align-items:flex-start;gap:10px;margin:0;padding:9px 14px;border-top:1px solid #2a2342;color:#fff;font-size:.95rem;font-weight:600;line-height:1.35;cursor:pointer}
#mxan .mxan-lese{min-width:0;padding:16px;border-radius:16px;background:#e4dcf8;color:#241a52}
#mxan .mxan-dk{display:flex;align-items:center;gap:8px;margin:0 0 12px}
#mxan .mxan-dk b{flex:1;color:#241a52!important;font-size:1.05rem}
#mxan .mxan-dk button{flex:none;min-height:38px;margin:0;padding:6px 14px;border:1px solid #8f7cc4;border-radius:999px;background:#f6f2ff!important;color:#3d2a80!important;-webkit-text-fill-color:#3d2a80!important;font-size:.85rem;font-weight:700;box-shadow:none;cursor:pointer}
#mxan .mxan-x{display:none}
#mxan .mxan-kg{display:grid;gap:8px}
#mxan details.mxan-k{overflow:hidden;border:1px solid #cfc4ee;border-left:4px solid #8a6a1c;border-radius:14px;background:#f8f5ff}
#mxan details.mxan-k>summary{display:grid;grid-template-columns:28px minmax(0,1fr) 18px;align-items:center;gap:10px;padding:12px 16px;list-style:none;cursor:pointer}
#mxan details.mxan-k>summary::-webkit-details-marker{display:none}
#mxan details.mxan-k>summary::after{content:"+";color:#241a52;font-size:1.25rem;text-align:center}#mxan details.mxan-k[open]>summary::after{content:"−"}
#mxan details.mxan-k[open]>summary{border-bottom:1px solid #e0d8f5;background:#efe8fd}
#mxan .mxan-sy{font-size:1.25rem}
#mxan .mxan-st2{display:flex;flex-direction:column;min-width:0}
#mxan .mxan-st2 b{color:#4f3a08!important;font-size:1.03rem;line-height:1.3}
#mxan .mxan-st2 small{overflow:hidden;color:#544887!important;font-size:.86rem;white-space:nowrap;text-overflow:ellipsis}#mxan details.mxan-k[open] .mxan-st2 small{display:none}
#mxan .mxan-kb{max-width:84ch;padding:14px 20px 8px 54px;line-height:1.7}
#mxan .mxan-kb :is(p,li,span){color:#241a52!important}#mxan .mxan-kb p{margin:0 0 12px}#mxan .mxan-kb ul{margin:4px 0 12px 18px!important;padding:0}#mxan .mxan-kb li{margin:0 0 6px}#mxan .mxan-kb a{color:#4a2b9a!important;font-weight:700;text-decoration:underline}
#mxan .mxan-num{font-weight:700}
#mxan .mxan-lese .mxmd-b{margin:0 0 12px 54px;border-color:#8a6a1c;background:#fff6dc!important;color:#5a4208!important;opacity:1}
#mxan .mxan-vor h3{margin:0 0 4px;color:#4f3a08!important;font-size:1.1rem}#mxan .mxan-vor p{margin:0 0 12px;color:#241a52!important}
#mxan .mxan-vor ul{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0;padding:0;list-style:none}
#mxan .mxan-vor li{margin:0;padding:10px 12px;border-radius:12px;background:#f8f5ff;color:#241a52!important;font-size:.92rem;line-height:1.35}#mxan .mxan-vor li b{display:block;color:#4f3a08!important}
#mxan .mxan-split{display:grid;grid-template-columns:320px minmax(0,1fr);gap:16px;align-items:stretch}
#mxan .mxan-ls{display:grid;align-content:start;gap:8px;min-height:100%;height:0;overflow:auto;padding:10px;border:1px solid #6b5a30;border-radius:16px}
#mxan .mxan-z{display:block;width:100%;height:auto;min-height:0;margin:0;padding:10px 12px;border:1px solid #3a3050;border-radius:12px;background:#120d26!important;color:#fff!important;-webkit-text-fill-color:#fff!important;text-align:left;box-shadow:none;cursor:pointer}
#mxan .mxan-z.on{border-color:#ebd38f;background:#2a2140!important}
#mxan .mxan-z b{display:block;color:#fff!important;font-size:.95rem}#mxan .mxan-z small{display:-webkit-box;overflow:hidden;margin-top:2px;color:#e8e0f6!important;font-size:.82rem;font-weight:400;line-height:1.35;-webkit-line-clamp:2;-webkit-box-orient:vertical}
#mxan .mxan-dt{display:none}#mxan .mxan-dt.on{display:block}
#mxan .mxan-leer{margin:0;padding:18px;border:1px solid #6b5a30;border-radius:16px;color:#e8e0f6!important}
#mxan .mxan-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:stretch}
#mxan .mxan-info .mxan-lese{padding:18px 20px}#mxan .mxan-info .breit{grid-column:1/-1}
#mxan .mxan-info h3{margin:0 0 8px;color:#4f3a08!important;font-size:1.08rem}
#mxan .mxan-info :is(p,li){margin:0 0 8px;color:#241a52!important}#mxan .mxan-info :is(ul,ol){margin:0;padding:0 0 0 20px}#mxan .mxan-info ul.mxan-vt{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 24px;padding:0;list-style:none}
@media(max-width:900px){#mxan :is(.mxan-nw,.mxan-split,.mxan-info,.mxan-info ul.mxan-vt){grid-template-columns:minmax(0,1fr)}#mxan .mxan-ls{height:auto;min-height:0}
#mxan .mxan-det{display:none}#mxan .mxan-split.zu .mxan-det{display:block;position:fixed;inset:0;z-index:2147481000;overflow:auto;padding:0 14px calc(env(safe-area-inset-bottom,0px) + 90px);border-radius:0;-webkit-overflow-scrolling:touch}
#mxan .mxan-split.zu .mxan-dk{position:sticky;top:0;z-index:2;margin:0 -14px 12px;padding:calc(env(safe-area-inset-top,0px) + 10px) 14px 10px;background:#e4dcf8;box-shadow:0 2px 10px rgba(36,26,82,.18)}#mxan .mxan-split.zu .mxan-x{display:inline-block}}
@media(max-width:600px){#mxan .mxan-kopf{gap:12px;padding:12px 14px}#mxan .mxan-al{width:60px;height:60px}#mxan h2{font-size:1.2rem}#mxan .mxan-kopf p{font-size:.92rem;line-height:1.4}
#mxan .mxan-tabs{gap:6px}#mxan .mxan-tab{flex:1 1 auto;padding:8px 6px;font-size:.86rem}#mxan .mxan-tab i{display:none}#mxan .mxan-lese{padding:12px}#mxan .mxan-kb{padding:12px 14px 6px}#mxan .mxan-lese .mxmd-b{margin-left:14px}#mxan details.mxan-k>summary{padding:12px}#mxan .mxan-vor ul{grid-template-columns:minmax(0,1fr)}#mxan .mxan-dk b{font-size:.98rem}}
</style>';
}
// Datenquellen direkt auf der Seite an- und abwählen (gleiche Freigaben wie in den Einstellungen, wird sofort gespeichert)
function mxan_q_gruppen() {
	return array(
		'🎭 Beobachter und Aspekte' => array( 'beo', 'glaub', 'trig', 'notiz', 'gesp', 'dl', 'widerst', 'saetze' ),
		'🌙 Nacht und Träume' => array( 'traum', 'vors', 'zeichen', 'nacht', 'deutung' ),
		'📓 Logbuch' => array( 'stimm', 'lb_*', 'schnell' ),
		'🔢 Praxis und Fortschritt' => array( 'zaehl', 'ruhepol', 'medial', 'grundkurs', 'wochen', 'kurse', 'austausch' ),
		'🦋 Alma und Luna' => array( 'alma', 'luna', 'themen', 'frueher' ),
	);
}
function mxan_q_panel( $qs, $erl, $neu = array() ) {
	$vergeben = array(); $gr = array();
	foreach ( mxan_q_gruppen() as $t => $keys ) {
		foreach ( $qs as $k => $x ) {
			foreach ( $keys as $m ) { if ( $m === $k || ( '*' === substr( $m, -1 ) && 0 === strpos( $k, substr( $m, 0, -1 ) ) ) ) { $gr[ $t ][] = $k; $vergeben[ $k ] = 1; break; } }
		}
	}
	$rest = array_diff( array_keys( $qs ), array_keys( $vergeben ) ); if ( $rest ) { $gr['➕ Weitere'] = $rest; }
	$h = '<div class="mxan-qp" hidden><div class="mxan-qk"><b>Was darf Alma lesen?</b><span class="mxan-qs" aria-live="polite"></span><button type="button" class="mxan-qa" data-all="1">Alles</button><button type="button" class="mxan-qa" data-all="0">Nichts</button><button type="button" class="mxan-qa" data-qzu="1">Fertig</button></div><div class="mxan-qgs" style="--n:' . count( $gr ) . '">';
	$nr = 0; foreach ( $gr as $t => $keys ) {
		$n = 0; $z = ''; $nn = 0;
		foreach ( $keys as $k ) {
			$on = ! empty( $erl[ $k ] ); $n += $on ? 1 : 0; $ist = in_array( $k, $neu, true ); $nn += $ist ? 1 : 0;
			$z .= '<label class="mxan-qz"><input type="checkbox" class="mxan-qb" value="' . esc_attr( $k ) . '"' . ( $on ? ' checked' : '' ) . '><span>' . esc_html( str_replace( 'Logbuch: ', '', $qs[ $k ][0] ) ) . ( $ist ? '<span class="mxan-neu">NEU</span>' : '' ) . '<small>' . esc_html( $qs[ $k ][1] ) . '</small></span></label>';
		}
		$h .= '<div class="mxan-qg' . ( 0 === $nr++ ? ' on' : '' ) . '"><button type="button" class="mxan-qt" aria-expanded="false">' . esc_html( $t ) . ( $nn ? '<span class="mxan-neu">NEU</span>' : '' ) . '<em><span class="mxan-qgn">' . $n . '</span> von ' . count( $keys ) . '</em></button><div class="mxan-qi">' . $z . '</div></div>';
	}
	return $h . '</div></div>';
}
// Bereiche, die es bei der letzten Auswahl der Person noch nicht gab (nur als Hinweis, freigegeben wird nie von selbst)
function mxan_neue_quellen( $uid ) {
	$e = get_user_meta( $uid, 'mxan_ok', true ); if ( ! is_array( $e ) || empty( $e['q'] ) ) { return array(); }
	$alt = isset( $e['bk'] ) ? (array) $e['bk'] : array_diff( array_keys( mxan_quellen() ), array( 'lb_intim', 'medial', 'schnell', 'widerst', 'deutung', 'saetze', 'themen', 'grundkurs', 'alma', 'luna', 'frueher' ) );
	return array_values( array_diff( array_keys( mxan_quellen() ), $alt, (array) $e['q'] ) );
}
// Die mitgeschickte Auswahl speichern (Seite und Startknopf). Rückgabe: die gespeicherten Quellen
function mxan_q_speichern( $uid ) {
	$post = isset( $_POST['q'] ) && is_array( $_POST['q'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['q'] ) ) : array(); $q = array();
	foreach ( array_keys( mxan_quellen() ) as $k ) { if ( in_array( $k, $post, true ) ) { $q[] = $k; } }
	$o = mxan_einst( $uid ); $e = array( 'q' => $q, 'profil' => isset( $_POST['profil'] ) ? (int) ( '1' === (string) $_POST['profil'] ) : ( ! empty( $o['profil'] ) ? 1 : 0 ), 'auto' => ! empty( $o['auto'] ) ? 1 : 0, 'bk' => array_keys( mxan_quellen() ), 'ts' => time() );
	update_user_meta( $uid, 'mxan_ok', $e );
	if ( ! $e['auto'] || ! $q ) { delete_user_meta( $uid, 'mxan_an' ); } elseif ( ! empty( mxan_meta( $uid, 'mxan_t' )['ts'] ) ) { update_user_meta( $uid, 'mxan_an', 1 ); }
	return $q;
}
add_action( 'wp_ajax_mxan_q', function () {
	if ( ! mxan_ok() ) { wp_send_json_error( 'Kein Zugriff.', 403 ); } check_ajax_referer( 'mxan_q', 'n' ); $uid = get_current_user_id();
	$q = mxan_q_speichern( $uid );
	wp_send_json_success( array( 'n' => count( $q ) ) );
} );
// Verständliche Meldung statt technischer Fehlertexte. Meldungen zur Gesprächszeit und zu Freigaben sind schon verständlich und bleiben.
function mxan_fehler_text( $m ) {
	$m = trim( (string) $m ); if ( '' === $m ) { return ''; }
	if ( ! preg_match( '/HTTP \d|Overloaded|Keine Verbindung|keinen Text|API-Key|KI-Verbindung|^Fehler:/iu', $m ) ) { return $m; }
	return 'Alma ist gerade nicht erreichbar. Bitte versuche es in ein paar Minuten noch einmal.' . ( current_user_can( 'manage_options' ) ? ' (Nur für dich als Leitung: ' . mxan_kurz( $m, 160 ) . ')' : '' );
}
// Läuft gerade eine Analyse? Nach sechs Minuten gilt sie als abgebrochen.
function mxan_laeuft( $uid ) { wp_cache_delete( $uid, 'user_meta' ); $l = (int) get_user_meta( $uid, 'mxan_laeuft', true ); return $l > 0 && time() - $l < 6 * MINUTE_IN_SECONDS; }
// Starten, ohne die Seite zu verlassen: die Antwort kommt sofort, Alma schreibt im Hintergrund weiter
add_action( 'wp_ajax_mxan_start', function () {
	if ( ! mxan_zugang() ) { wp_send_json_error( 'Kein Zugriff.', 403 ); } check_ajax_referer( 'mxan_q', 'n' ); $uid = get_current_user_id();
	if ( mxan_laeuft( $uid ) ) { wp_send_json_success(); }
	if ( ! mxan_q_speichern( $uid ) ) { wp_send_json_error( 'Es ist noch nichts freigegeben. Wähle zuerst aus, was Alma lesen darf.' ); }
	update_user_meta( $uid, 'mxan_laeuft', time() ); delete_user_meta( $uid, 'mxan_fehler' );
	ignore_user_abort( true ); if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 330 ); }
	if ( ! headers_sent() ) { header( 'Content-Type: application/json; charset=UTF-8' ); } echo '{"success":true}';
	if ( function_exists( 'litespeed_finish_request' ) ) { @litespeed_finish_request(); } elseif ( function_exists( 'fastcgi_finish_request' ) ) { @fastcgi_finish_request(); }
	mxan_lauf( $uid ); exit;
} );
// Stand abfragen; mit voll=1 kommt die ganze Seite neu (nach dem Schreiben)
add_action( 'wp_ajax_mxan_stand', function () {
	if ( ! mxan_zugang() ) { wp_send_json_error( 'Kein Zugriff.', 403 ); } check_ajax_referer( 'mxan_q', 'n' ); $uid = get_current_user_id(); nocache_headers();
	if ( ! empty( $_POST['voll'] ) ) { wp_send_json_success( array( 'html' => mxan_karte_html( esc_url_raw( wp_unslash( $_POST['z'] ?? '' ) ), ! empty( $_POST['bud'] ) ) ) ); }
	wp_send_json_success( array( 'laeuft' => mxan_laeuft( $uid ) ? 1 : 0, 'ts' => (int) ( mxan_meta( $uid, 'mxan_t' )['ts'] ?? 0 ), 'fe' => mxan_fehler_text( get_user_meta( $uid, 'mxan_fehler', true ) ) ) );
} );
// Die Seite „Meine Analyse mit Alma“: Kopfkachel, drei Reiter. $zurueck: Adresse nach dem Starten ohne JavaScript. $bud: Gesprächszeit im Rahmen zeigen.
function mxan_karte_html( $zurueck, $bud = false ) {
	if ( ! mxan_zugang() ) { return ''; }
	$uid = get_current_user_id(); $d = mxan_meta( $uid, 'mxan_t' ); $laeuft = mxan_laeuft( $uid ); $fe = mxan_fehler_text( get_user_meta( $uid, 'mxan_fehler', true ) );
	if ( ! $laeuft && '' === $fe && (int) get_user_meta( $uid, 'mxan_laeuft', true ) ) { $fe = 'Die letzte Analyse wurde unterbrochen, bevor sie fertig war. Bitte starte sie noch einmal.'; delete_user_meta( $uid, 'mxan_laeuft' ); }
	if ( '' !== $fe && ! $laeuft ) { delete_user_meta( $uid, 'mxan_fehler' ); } // eine Meldung erscheint nur einmal
	if ( '' === $fe && 'keine' === ( isset( $_GET['mxan'] ) ? sanitize_key( wp_unslash( $_GET['mxan'] ) ) : '' ) ) { $fe = 'Es ist noch nichts freigegeben. Wähle zuerst aus, was Alma lesen darf.'; }
	$da = ! empty( $d['text'] ); $neu = $da && empty( $d['seen'] ) && empty( $d['arch'] ); if ( $neu && ! $laeuft ) { $d2 = $d; $d2['seen'] = 1; update_user_meta( $uid, 'mxan_t', $d2 ); }
	$qs = mxan_quellen(); $erl = mxan_erlaubt( $uid ); $nq = count( array_filter( $erl ) ); $nn = mxan_neue_quellen( $uid ); $hist = mxan_hist_alle( $uid );
	$gesp = get_user_meta( $uid, 'mxan_ok', true ); $profil = is_array( $gesp ) ? ! empty( $gesp['profil'] ) : true;
	$dat = function ( $ts ) { return esc_html( wp_date( 'j. F Y', (int) $ts ) ); };
	$h = mxan_css() . '<div class="mxan-f" id="mxan" data-aj="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxan_q' ) ) . '" data-ts="' . (int) ( $d['ts'] ?? 0 ) . '" data-laeuft="' . ( $laeuft ? 1 : 0 ) . '" data-bud="' . ( $bud ? 1 : 0 ) . '" data-z="' . esc_url( $zurueck ) . '">'
		. '<div class="mxan-kopf"><div class="mxan-al" role="img" aria-label="Alma"></div><div><small>Im Mentor Portal</small><h2>Meine Analyse mit Alma</h2><p>Alma liest, was du eingetragen hast, und schreibt dir auf, was sich zeigt, was sich wiederholt und was sich verändert.</p></div></div>'
		. '<div class="mxan-tabs" role="tablist"><button type="button" class="mxan-tab on" data-t="neu"><i style="font-style:normal">✨ </i>Analyse</button><button type="button" class="mxan-tab" data-t="alt"><i style="font-style:normal">📚 </i>Vergangene (<span class="mxan-hn">' . count( $hist ) . '</span>)</button><button type="button" class="mxan-tab" data-t="info"><i style="font-style:normal">ℹ️ </i>So geht’s</button></div>';
	// Reiter 1: Analyse
	$h .= '<div class="mxan-p on" data-p="neu"><p class="mxan-fe"' . ( '' === $fe || $laeuft ? ' hidden' : '' ) . ' role="alert">' . esc_html( $fe ) . '</p>'
		. '<div class="mxan-warte"' . ( $laeuft ? '' : ' hidden' ) . ' aria-live="polite"><div class="mxan-al" aria-hidden="true"></div><p><b>Alma liest gerade deine Einträge und schreibt.</b><br>Das dauert etwa eine Minute. Du kannst in Ruhe weitermachen: Deine Analyse erscheint hier von selbst und wartet auf dich, auch wenn du die Seite schließt.</p></div>'
		. '<div class="mxan-ruhe"' . ( $laeuft ? ' hidden' : '' ) . '><div class="mxan-nw"><div class="mxan-start">';
	$h .= '<div class="mxan-s"><b><i>1</i>Freigeben</b><p>Alma liest nur, was du ihr erlaubst.</p><div class="mxan-q0"' . ( $nq ? ' hidden' : '' ) . '><button type="button" class="mxan-gold" data-alles="1">Alles freigeben</button><p style="margin:8px 0">Intimität bleibt dabei aus, bis du sie selbst anhakst.</p></div>'
		. '<p class="mxan-q1"' . ( $nq ? '' : ' hidden' ) . '>🔒 <b class="mxan-qn">' . (int) $nq . '</b> von ' . count( $qs ) . ' Bereichen freigegeben</p><button type="button" class="mxan-rand" data-chips="1">Einzeln auswählen</button>'
		. ( $nn ? '<p class="mxan-hin">✨ ' . ( 1 === count( $nn ) ? 'Ein neuer Bereich' : count( $nn ) . ' neue Bereiche' ) . ' zum Freigeben, zum Beispiel ' . esc_html( trim( (string) preg_replace( '/^[^\p{L}]+(Logbuch: )?/u', '', $qs[ current( array_diff( $nn, array( 'lb_intim' ) ) ?: $nn ) ][0] ) ) ) . '.</p>' : '' ) . '</div>';
	$h .= '<div class="mxan-s"><b><i>2</i>Starten</b><p class="mxan-erst"' . ( $nq ? ' hidden' : '' ) . '>Sobald etwas freigegeben ist, kannst du starten.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxan_neu"><input type="hidden" name="zurueck" value="' . esc_url( $zurueck ) . '">' . wp_nonce_field( 'mxan_neu', '_wpnonce', true, false )
		. '<button class="mxan-gold mxan-go"' . ( $nq ? '' : ' disabled' ) . '>' . ( $da || $hist ? '✨ Neue Analyse starten' : '✨ Analyse starten' ) . '</button></form><label class="mxan-pr"><input type="checkbox" class="mxan-prof"' . ( $profil ? ' checked' : '' ) . '><span>🪞 Mit kurzem Profil<small>Alma beschreibt dazu, wie du in deinen Einträgen wirkst</small></span></label></div></div><div class="mxan-rt">' . mxan_q_panel( $qs, $erl, $nn );
	if ( $da ) { $h .= '<div class="mxan-lese mxan-akt"><div class="mxan-dk"><b>Deine Analyse vom ' . $dat( $d['ts'] ) . ( $neu ? '<span class="mxan-neu">NEU</span>' : '' ) . '</b></div>' . mxan_karten_html( $d['text'] ) . '</div>'; }
	else {
		$h .= '<div class="mxan-lese mxan-vor"><h3>' . ( $hist ? 'Deine früheren Analysen stehen unter „Vergangene“' : 'Das bekommst du von Alma' ) . '</h3><p>' . ( $hist ? 'Eine neue Analyse erscheint hier, sobald Alma sie geschrieben hat.' : 'Einen Text nur für dich, in Karten zum Aufklappen. Er bleibt hier stehen, bis du eine neue Analyse startest.' ) . '</p><ul>'
			. '<li><b>✨ Das Wichtigste</b>in drei Sätzen</li><li><b>🎭 Aspekte und Glaubenssätze</b>wer sich zeigt und was dahintersteckt</li><li><b>🌙 Träume und Schlaf</b>was wiederkehrt</li><li><b>🌤 Stimmung und Alltag</b>was dich trägt und was dich zieht</li><li><b>🧩 Muster</b>wie alles zusammenhängt</li><li><b>🌱 Was gut läuft</b>deine Stärken</li><li><b>🎯 Woran du arbeiten könntest</b>höchstens drei Punkte</li><li><b>🗓 Die nächste Woche</b>kleine, machbare Vorschläge</li></ul></div>';
	}
	$h .= '</div></div></div></div>';
	// Reiter 2: Vergangene, Liste links, Analyse rechts (am Handy als Karte)
	$h .= '<div class="mxan-p" data-p="alt">';
	$li = ''; $de = ''; $i = 0;
	foreach ( $hist as $x ) {
		$ab = mxan_abschnitte( $x['text'] ); $ak = $da && (int) $x['ts'] === (int) $d['ts'];
		$li .= '<button type="button" class="mxan-z' . ( 0 === $i ? ' on' : '' ) . '" data-i="' . $i . '"><b>' . $dat( $x['ts'] ) . ( $ak ? ' · aktuell' : '' ) . '</b><small>' . esc_html( $ab ? mxan_kurz( $ab[0]['text'], 90 ) . ' …' : '' ) . '</small></button>';
		$de .= '<div class="mxan-dt' . ( 0 === $i ? ' on' : '' ) . '" data-i="' . $i . '"><div class="mxan-dk"><b>' . esc_html( wp_date( 'j. F Y, H:i', (int) $x['ts'] ) ) . ' Uhr</b><button type="button" class="mxan-del" data-ts="' . (int) $x['ts'] . '">🗑 Löschen</button><button type="button" class="mxan-x">✕ Schließen</button></div>' . mxan_karten_html( $x['text'] ) . '</div>'; $i++;
	}
	$h .= $hist ? '<div class="mxan-split"><div class="mxan-ls">' . $li . '</div><div class="mxan-det mxan-lese">' . $de . '</div></div>' : '';
	$h .= '<p class="mxan-leer"' . ( $hist ? ' hidden' : '' ) . '>Noch keine Analyse. Hier sammeln sich deine Analysen, damit du sie vergleichen kannst. Die letzten 25 bleiben gespeichert.</p></div>';
	// Reiter 3: So geht's (hier steht auch die Einführung, die früher über der Seite stand)
	$h .= '<div class="mxan-p" data-p="info"><div class="mxan-info">'
		. '<div class="mxan-lese breit"><h3>🧭 Worum geht es hier?</h3><p>Du trägst mit der Zeit viel ein: Träume, Stimmung, Trigger, Aspekte. Alma liest alles, was du ihr freigibst, im Zusammenhang und schreibt dir auf, was sie darin sieht. Es ist kein Gespräch, sondern ein Text nur für dich, den du in Ruhe lesen kannst.</p></div>'
		. '<div class="mxan-lese breit"><h3>✨ Das bringt dir die Analyse</h3><ul class="mxan-vt">'
		. '<li><b>🔍 Muster sehen:</b> Was sich in Wochen und Monaten wiederholt, erkennst du im Alltag kaum. Alma legt es offen.</li>'
		. '<li><b>🎭 Aspekte verstehen:</b> Du siehst, welche Aspekte sich zeigen, welche Glaubenssätze dahinterstecken und wo sie sich widersprechen.</li>'
		. '<li><b>🌙 Träume und Schlaf verbinden:</b> Du siehst, wie Träume, Schlaf, Stimmung und Energie zusammenhängen.</li>'
		. '<li><b>📈 Entwicklung erkennen:</b> Alma vergleicht mit deinen früheren Analysen und zeigt dir, was sich verändert hat, auch das, was dir selbst nicht mehr auffällt.</li>'
		. '<li><b>🌱 Stärken benennen:</b> Du erfährst, was bei dir gut läuft und was dir guttut.</li>'
		. '<li><b>🎯 Konkret weiterkommen:</b> Höchstens drei Punkte zum Dranbleiben und kurze, machbare Vorschläge für die nächste Woche.</li>'
		. '<li><b>🧭 Klarer Fokus:</b> Statt alles auf einmal zu machen, weißt du, womit du als Nächstes anfängst.</li>'
		. '<li><b>📚 Verlauf behalten:</b> Die letzten 25 Analysen bleiben gespeichert, damit du vergleichen kannst.</li></ul></div>'
		. '<div class="mxan-lese"><h3>👣 So geht’s</h3><ol><li><b>Freigeben:</b> Du wählst direkt auf der Seite aus, was Alma lesen darf.</li><li><b>Starten:</b> Ein Tipp auf den goldenen Knopf. Alma braucht etwa eine Minute.</li><li><b>Lesen:</b> „Das Wichtigste“ steht oben, die übrigen Karten klappst du auf.</li><li><b>Dranbleiben:</b> Eine neue Analyse kannst du jederzeit starten. Am meisten siehst du nach ein bis zwei Wochen mit neuen Einträgen.</li></ol></div>'
		. '<div class="mxan-lese"><h3>🔒 Deine Daten</h3><p>Alma ist eine KI. Damit sie schreiben kann, werden genau die Bereiche, die du freigibst, an die KI Claude gesendet, sonst nichts. Gelesen werden Einträge der letzten 120 Tage, Träume auch ältere.</p><p>Andere Mitglieder sehen deine Analysen nicht. Du kannst jede Freigabe zurücknehmen und jede Analyse löschen.</p><p>Eine Analyse wird von deiner Gesprächszeit abgezogen.</p></div>'
		. '<div class="mxan-lese breit"><h3>💡 Kurz erklärt</h3><p style="margin:0"><b>Aspekt</b> = ein innerer Anteil von dir, zum Beispiel der Ängstliche. <b>Glaubenssatz</b> = ein Satz, den du für wahr hältst. <b>Tragender Satz</b> = ein Satz, der dich stärkt. <b>Trigger</b> = etwas, das dich plötzlich heftig reagieren lässt.</p></div></div></div>';
	return $h . ( $bud && function_exists( 'mxp_bud_balken' ) ? '<div class="mxan-bud">' . mxp_bud_balken( true ) . '</div>' : '' ) . '</div>' . mxanl_js();
}
function mxanl_js() {
	return '<script>' . <<<'JS'
(function(){
if(!window.mxanInit){
 window.mxanInit=function(){
  var r=document.getElementById("mxan");if(!r||r.getAttribute("data-js"))return;r.setAttribute("data-js","1");
  var q=function(s){return r.querySelector(s)},a=function(s){return Array.prototype.slice.call(r.querySelectorAll(s))};
  var post=function(akt,w){var f=new FormData();f.append("action",akt);f.append("n",r.getAttribute("data-n"));(w||[]).forEach(function(x){f.append(x[0],x[1])});return fetch(r.getAttribute("data-aj"),{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()})};
  var reiter=function(t){a(".mxan-tab").forEach(function(x){var o=x.getAttribute("data-t")===t;x.classList.toggle("on",o);x.setAttribute("aria-selected",o?"true":"false")});a(".mxan-p").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-p")===t)})};
  a(".mxan-tab").forEach(function(b){b.onclick=function(){reiter(b.getAttribute("data-t"))}});
  // Freigaben: jede Änderung wird gleich gespeichert; beim Starten geht die Auswahl vom Bildschirm noch einmal mit
  var qp=q(".mxan-qp"),bs=a(".mxan-qb"),st=q(".mxan-qs"),go=q(".mxan-go"),prof=q(".mxan-prof"),ch=q("[data-chips]"),tm=0,klein=function(){return matchMedia("(max-width:900px)").matches};
  var wahl=function(){var w=[["profil",prof&&prof.checked?"1":"0"]];bs.forEach(function(x){if(x.checked)w.push(["q[]",x.value])});return w};
  var stand=function(){var n=bs.filter(function(x){return x.checked}).length;q(".mxan-qn").textContent=n;q(".mxan-q0").hidden=n>0;q(".mxan-q1").hidden=!n;q(".mxan-erst").hidden=n>0;go.disabled=!n;a(".mxan-qg").forEach(function(g){g.querySelector(".mxan-qgn").textContent=g.querySelectorAll(".mxan-qb:checked").length});return n};
  var sichern=function(){clearTimeout(tm);stand();st.textContent="Speichert …";tm=setTimeout(function(){post("mxan_q",wahl()).then(function(j){st.textContent=j&&j.success?"Gespeichert ✓":"Nicht gespeichert"}).catch(function(){st.textContent="Nicht gespeichert"})},250)};
  var panel=function(auf){qp.hidden=!auf;ch.textContent=auf?"Auswahl schließen":"Einzeln auswählen";qp.parentNode.classList.toggle("wahl",auf);if(auf){grAria()}if(auf&&klein())qp.scrollIntoView({block:"start",behavior:"smooth"})};
  var gr=a(".mxan-qg"),grAria=function(){var nb=getComputedStyle(gr[0]).display==="contents";gr.forEach(function(g){g.firstChild.setAttribute("aria-expanded",g.classList.contains(nb?"on":"auf")?"true":"false")})};
  gr.forEach(function(g){g.firstChild.onclick=function(){gr.forEach(function(x){x.classList.toggle("on",x===g)});g.classList.toggle("auf");grAria()}});
  var alle=function(o){bs.forEach(function(b){b.checked=o&&(b.value!=="lb_intim"||b.checked)});sichern()};
  bs.forEach(function(b){b.onchange=sichern});if(prof)prof.onchange=sichern;
  a(".mxan-qa[data-all]").forEach(function(b){b.onclick=function(){alle(b.getAttribute("data-all")==="1")}});
  ch.onclick=function(){panel(qp.hidden)};q("[data-qzu]").onclick=function(){panel(false);q(".mxan-start").scrollIntoView({block:klein()?"center":"nearest"})};q("[data-alles]").onclick=function(){alle(true)};
  // Starten und warten, ohne die Seite zu verlassen
  var warte=q(".mxan-warte"),ruhe=q(".mxan-ruhe"),fe=q(".mxan-fe"),leer=0;
  var zeige=function(w,m){warte.hidden=!w;ruhe.hidden=w;fe.hidden=!m;if(m)fe.textContent=m};
  var lebt=function(){return document.body.contains(r)};
  var fertig=function(){post("mxan_stand",[["voll","1"],["bud",r.getAttribute("data-bud")],["z",r.getAttribute("data-z")]]).then(function(j){
    if(!j||!j.success||!j.data.html||!lebt())return;var on=q(".mxan-tab.on"),t=on?on.getAttribute("data-t"):"neu",d=document.createElement("div");d.innerHTML=j.data.html;var n=d.querySelector("#mxan");if(!n)return;
    if(q(".mxan-split.zu"))zu(true);r.replaceWith(n);window.mxanInit();var tb=n.querySelector(".mxan-tab[data-t=neu]");if(t!=="neu"){n.querySelector(".mxan-tab[data-t="+t+"]").click();tb.insertAdjacentHTML("beforeend",'<span class="mxan-neu">NEU</span>')}
    else{var k=n.querySelector(".mxan-akt");if(k&&k.getBoundingClientRect().top>innerHeight*.5)k.scrollIntoView({block:"start",behavior:"smooth"})}}).catch(function(){})};
  var frage=function(){if(!lebt())return;post("mxan_stand").then(function(j){if(!j||!j.success)throw 0;var x=j.data;
    if(x.ts&&String(x.ts)!==r.getAttribute("data-ts")){fertig();return}
    if(x.fe&&!x.laeuft){zeige(false,x.fe);return}
    if(!x.laeuft&&++leer>2){zeige(false,"Das hat nicht geklappt. Bitte versuche es noch einmal.");return}
    setTimeout(frage,4000)}).catch(function(){setTimeout(frage,8000)})};
  go.closest("form").addEventListener("submit",function(e){e.preventDefault();clearTimeout(tm);leer=0;zeige(true,"");panel(false);var k=q(".mxan-tabs");if(k.getBoundingClientRect().top<0)k.scrollIntoView({block:"start"});
    post("mxan_start",wahl()).then(function(j){if(j&&!j.success){leer=99;zeige(false,typeof j.data==="string"?j.data:"Das Starten hat nicht geklappt. Lade die Seite bitte neu.")}}).catch(function(){});setTimeout(frage,5000)});
  if(r.getAttribute("data-laeuft")==="1")setTimeout(frage,3000);
  // Vergangene: am Handy geht die Analyse als Karte auf, die Zurück-Taste schließt sie
  var sp=q(".mxan-split");
  var zu=function(still){if(!sp||!sp.classList.contains("zu"))return;sp.classList.remove("zu");document.documentElement.style.overflow="";if(!still&&history.state&&history.state.mxan)history.back()};
  window.mxanZu=function(){zu(true)};
  a(".mxan-z").forEach(function(b){b.onclick=function(){a(".mxan-z").forEach(function(x){x.classList.toggle("on",x===b)});a(".mxan-dt").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-i")===b.getAttribute("data-i"))});
    if(klein()&&!sp.classList.contains("zu")){sp.classList.add("zu");q(".mxan-det").scrollTop=0;document.documentElement.style.overflow="hidden";try{history.pushState({mxan:1},"")}catch(e){}}}});
  a(".mxan-x").forEach(function(b){b.onclick=function(){zu()}});
  a(".mxan-del").forEach(function(b){b.onclick=function(){if(!confirm("Diese Analyse löschen? Das lässt sich nicht rückgängig machen."))return;b.disabled=true;var ts=b.getAttribute("data-ts");
    post("mxan_del",[["ts",ts]]).then(function(j){if(!j||!j.success)throw 0;zu();var d=b.closest(".mxan-dt"),z=q('.mxan-z[data-i="'+d.getAttribute("data-i")+'"]'),w=z.nextElementSibling||z.previousElementSibling;d.remove();z.remove();
      var n=a(".mxan-z").length;q(".mxan-hn").textContent=n;if(!n){sp.remove();q(".mxan-leer").hidden=false}else if(w&&!klein())w.click();
      if(ts===r.getAttribute("data-ts")){r.setAttribute("data-ts","0");var k=q(".mxan-akt");if(k)k.innerHTML='<div class="mxan-dk"><b>Diese Analyse ist gelöscht.</b></div>'}
    }).catch(function(){b.disabled=false;alert("Das Löschen hat nicht geklappt. Bitte versuche es noch einmal.")})}});
 };
 addEventListener("popstate",function(){if(window.mxanZu)window.mxanZu()});
}
window.mxanInit();
})();
JS
	. '</script>';
}

add_action( 'admin_menu', function () {
	$cb = function () { echo '<div class="wrap"><h1>Meine Analyse</h1><style>.wrap .mxk-card{background:#fff;border-radius:12px;padding:16px 20px;max-width:820px;margin-top:14px}.wrap .mxk-btn{background:#5b34d1;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-size:15px;cursor:pointer}.wrap .mxk-msg{color:#1a7f37}.wrap .mxk-fehler{color:#b32d2e}.wrap .mxk-small{color:#50575e}</style>' . ( mxan_ok() ? mxan_karte_html( admin_url( 'admin.php?page=mxan' ) ) : '<p>Dafür fehlt die KI-Verbindung (Modul Wissens-Assistent).</p>' ) . '</div>'; };
	if ( post_type_exists( 'mx_woche' ) ) { add_submenu_page( 'edit.php?post_type=mx_woche', 'Meine Analyse', 'Meine Analyse', 'manage_options', 'mxan', $cb ); }
	else { add_management_page( 'Meine Analyse', 'Meine Analyse', 'manage_options', 'mxan', $cb ); }
}, 31 );
