<?php
/**
 * Matrixxer Core: „Dein Tag“ für Heute für dich (Funktionen mxdd_, Oberfläche mxdd-), Test, zuerst nur Administratoren.
 *
 * Wie die Tagesübersicht in Ruhepol: alle Aufgaben des Tages als Bildkacheln nach Bereichen.
 * Antippen macht es direkt auf der Seite: Abhaken, +1 zählen, Journal schreiben. Aufgaben mit eigener Seite öffnen als Fenster
 * über der Übersicht (klappt das Fenster nicht, zum Beispiel weil die App die Anmeldung nicht an den Rahmen weitergibt,
 * öffnet die Seite normal und „Zurück zum Durchlauf“ führt wieder hierher).
 *
 * Ersetzt den bisherigen Durchlauf nicht: Der bleibt mit ?alt=1 erreichbar (Link unten in der Ansicht).
 * Braucht modules/86-heute.php (Aufgaben) und modules/99-durchlauf.php (Seite „Durchlauf“, Aktionen, Zähler).
 * Für alle freischalten: Option mxdd_alle auf 1 setzen.
 */
defined( 'ABSPATH' ) || exit;

function mxdd_aktiv() {
	return is_user_logged_in() && function_exists( 'mxht_gruppiert' ) && function_exists( 'mxdl_art' ) && empty( $_GET['alt'] ) && '0' !== (string) get_option( 'mxdd_alle', '1' );
}
// Farbe und Zeichen je Bereich (die Kachel hat ein Farbverlauf-Bild mit einem großen Zeichen)
function mxdd_stil( $g ) {
	$m = array(
		'Logbuch' => array( '📓', '#5b4fb5' ), 'Beobachter' => array( '🎭', '#b5527a' ), 'Nachtlabor' => array( '🌌', '#2e4aa8' ), 'Relax' => array( '🌬', '#1f8fb5' ),
		'Mentor Portal' => array( '🧭', '#7c4dff' ), '52 Wochen' => array( '📅', '#2f8f6e' ), 'Austausch & Beiträge' => array( '💬', '#3c8aa8' ), 'FLUX' => array( '🔮', '#8a4fd0' ),
		'Zähler' => array( '🔢', '#c28a2b' ),
		'Tagebuch' => array( '📓', '#5b4fb5' ), 'Logbuch ' => array( '📋', '#2f7fc4' ), 'Ernährung' => array( '🍽️', '#3f9a5a' ), 'Daily' => array( '☀️', '#d08a1e' ), 'Zyklus' => array( '🌙', '#d6455d' ),
	);
	return $m[ $g ] ?? array( '•', '#7c4dff' );
}
// Zeichen je Aufgabe nach Stichwort im Titel (damit nicht alle Kacheln eines Bereichs gleich aussehen), sonst das Zeichen des Bereichs
function mxdd_icon( $t, $g ) {
	if ( 0 === mb_stripos( (string) $t, 'Mein Satz' ) ) { return '🌟'; } // tragender Satz: eigenes Symbol, nicht wie ein Gespräch
	$k = array( 'Meditation' => '🧘', 'Atem' => '🌬', 'Powermove' => '⚡', 'Reality' => '👁', 'Dankbar' => '🙏', 'Bewusst' => '✨', 'Traum' => '🌙', 'Klartraum' => '🌌', 'Luna' => '🌌', 'Alma' => '🦋', 'Wandel' => '🦋', 'Journal' => '✍️', 'Aspekt' => '🎭', 'Trigger' => '⚡', 'Stimmung' => '💭', 'Logbuch' => '📓', 'Lesen' => '📖', 'Beitrag' => '💬', 'FLUX' => '🔮', 'Flux' => '🔮', 'Woche' => '📅', 'Ernährung' => '🥗', 'Essen' => '🥗', 'Zyklus' => '🌙', 'Entspannung' => '🌿', 'Hypnose' => '🌀', 'Vorsatz' => '🎯', 'Gesicht' => '💆', 'Squat' => '🧎', 'Intention' => '🌙', 'Tragende' => '💎', 'Satz' => '💎', 'Sätze' => '💎' );
	foreach ( $k as $n => $i ) { if ( false !== mb_stripos( (string) $t, $n ) ) { return $i; } }
	return mxdd_stil( $g )[0];
}
// Kurze Erklärung für die Karte (nur wo wir eine haben): feste Texte nach Stichwort, sonst ein Treffer aus der Übungs-Bibliothek von Ruhepol
function mxdd_info( $x ) {
	$t = mb_strtolower( preg_replace( '/\s*\(\d+ von \d+[^)]*\)\s*$/u', '', (string) ( $x['sl'] ?? $x['pr'] ?? $x['t'] ) ) . ' ' . (string) $x['t'] );
	$k = array(
		'tagebuch' => 'Schreib auf, was dich heute beschäftigt hat. Ein paar Sätze reichen. Das Tagebuch ist privat.',
		'beitrag geschrieben' => 'Schreib einen Beitrag für die Community und wähl, in welche Kategorie er gehört. Er erscheint unter Talk & Austausch.',
		'start-aspekt' => 'Welcher Aspekt ist gerade am Steuer? Das ist dein Start für heute.',
		'still aufgewacht' => 'Beim Aufwachen nicht bewegen. 60 Sekunden lang fragen: Was war gerade? Das erste Bild oder Gefühl hältst du hier fest.',
		'traum oder stichwort' => 'Schreib auf, was du noch weißt, auch nur ein Stichwort. „Nichts erinnert“ zählt auch.',
		'traum eingetragen' => 'Schreib auf, was du noch weißt, auch nur ein Stichwort.',
		'traumzeichen' => 'Ein Traumzeichen ist etwas, das in deinen Träumen immer wiederkommt. Tippe eins an oder schreib ein neues auf, wenn es heute aufgetaucht ist.',
		'wecker' => 'Stell dir einen Wecker fürs Traumfenster oder notiere beim Aufwachen ein Stichwort. Hake ab, wenn du es gemacht hast.',
		'powermove' => 'Eine kurze, schnelle Bewegung (etwa 30 Sekunden), die Stress im Körper abbaut. Mach einen Powermove und tippe danach auf +1.',
		'nachtintention' => 'Wiederhole deine Intention tagsüber immer wieder, in Gedanken oder leise. Tippe jedes Mal +1.',
		'tragende s' => 'Sag dir deinen tragenden Satz in Gedanken oder laut und spür kurz nach. Tippe jedes Mal +1.',
		'reality' => 'Halte kurz inne, prüfe die Wirklichkeit (Hände, Text, Atem) und frag dich: Träume ich? Dann +1.',
		'dankbar' => 'Halte kurz inne und merke, wofür du gerade dankbar bist. Tippe dann auf +1.',
		'bewusst' => 'Hol dich kurz aus dem Autopiloten: Atem spüren, Körper spüren. Tippe dann +1.',
		'meditation' => 'Setz dich hin, atme ruhig und lass die Gedanken ziehen. Trage danach die Minuten ein.',
		'zyklus' => 'Trag ein, wo du in deinem Zyklus gerade bist. Es hilft dir, deine Muster zu erkennen.',
		'tagebuch' => 'Schreib kurz auf, was dich heute beschäftigt hat. Ein paar Sätze reichen.',
	);
	foreach ( $k as $n => $i ) { if ( false !== mb_strpos( $t, $n ) ) { return $i; } }
	if ( function_exists( 'mxsb_bib' ) ) {
		$nm = trim( preg_replace( '/^(powermove( im sitzen)?|atemübung): /u', '', mb_strtolower( preg_replace( '/\s*\(\d+ von \d+[^)]*\)\s*$/u', '', (string) $x['t'] ) ) ) );
		if ( '' !== $nm ) { foreach ( mxsb_bib() as $e ) { if ( isset( $e[1], $e[7] ) && is_array( $e[7] ) && $e[7] && false !== mb_strpos( mb_strtolower( (string) $e[1] ), $nm ) ) { return implode( ' ', array_slice( $e[7], 0, 3 ) ); } } }
	}
	return '';
}
// Der Text, den die Person selbst eingetragen hat (Intention für die Nacht, tragender Satz), damit er auf der Karte steht
function mxdd_eigen( $x, $uid ) {
	$t = mb_strtolower( (string) ( $x['sl'] ?? $x['pr'] ?? $x['t'] ) . ' ' . (string) $x['t'] );
	if ( false !== mb_strpos( $t, 'nachtintention' ) && function_exists( 'mxtr_t' ) && function_exists( 'mxtr_vorsatz_abend' ) ) {
		global $wpdb; $v = $wpdb->get_var( $wpdb->prepare( 'SELECT text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) );
		return (string) $v;
	}
	if ( false !== mb_strpos( $t, 'tragende s' ) && function_exists( 'mxen_satz_eigen' ) ) { return (string) mxen_satz_eigen(); }
	return '';
}
// Zyklus: die vier Ein-Tipp-Knöpfe des Logbuchs (gleiche Einträge wie dort) und wo man gerade ist
function mxdd_zyklus_daten() {
	$s = mxtb_set(); $d = wp_date( 'Y-m-d' );
	$def = array( 'start' => array( '🩸', 'Periode jetzt eintragen', 'zyk' ), 'ov' => array( '🌸', 'Eisprung jetzt eintragen', 'ov' ), 'ende' => array( '🩸', 'Ende der Periode eintragen', 'pe' ), 'in' => array( '💜', 'Intim gewesen', 'in' ) );
	$b = array(); foreach ( $def as $k => $v ) { $b[] = array( 'k' => $k, 'i' => $v[0], 't' => $v[1], 'da' => in_array( $d, (array) ( $s[ $v[2] ] ?? array() ), true ), 'x' => 'ende' === $k ); }
	$ph = ''; if ( function_exists( 'mxtb_phase' ) && function_exists( 'mxtb_phase_fach' ) && function_exists( 'mxtb_phasen' ) && mxtb_ein( 'zyklus', $s ) ) {
		$p = mxtb_phase( $d, $s ); if ( $p ) { $pn = mxtb_phasen(); $ph = 'Zyklustag ' . (int) $p['tag'] . ' · ' . ( mxtb_phase_fach()[ $p['phase'] ] ?? '' ) . ( isset( $pn[ $p['phase'] ] ) ? ' (' . $pn[ $p['phase'] ] . ')' : '' ); }
	}
	return array( 'n' => wp_create_nonce( 'mxtb_zyk' ), 'd' => $d, 'b' => $b, 'ph' => $ph );
}
// „Mein Satz heute“ ist doppelt, wenn es schon den Zähler „Tragende Sätze“ gibt (dessen Karte zeigt den Satz und zählt)
function mxdd_hat_satzzaehler( $gr ) {
	foreach ( $gr as $l ) { foreach ( $l as $x ) { if ( isset( $x['pr'], $x['zg'] ) && false !== mb_stripos( (string) $x['t'], 'tragende s' ) ) { return true; } } }
	return false;
}
// Von Hand wieder auf „offen“ gesetzte Punkte (gelten nur für heute)
function mxdd_offen_liste( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$m = get_user_meta( $uid, 'mxdd_offen', true ); $d = current_time( 'Y-m-d' );
	return $c[ $uid ] = is_array( $m ) && ( $m['d'] ?? '' ) === $d && is_array( $m['i'] ?? null ) ? array_values( $m['i'] ) : array();
}
function mxdd_ok( $x, $uid ) { return ! empty( $x['ok'] ) && ! in_array( mxdl_id( $x ), mxdd_offen_liste( $uid ), true ); }
// „Heute nicht“ an einer Kachel: der Punkt bekommt für heute den grünen Haken (wie von Hand abgehakt) und zählt überall als erledigt
add_action( 'wp_ajax_mxdd_pause', function () {
	check_ajax_referer( 'mxdd_pz', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxtg_pause_tage' ) ) { wp_send_json_error(); }
	$h = function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' ); $p = array_keys( mxtg_pause_tage( $uid ) ); $an = ! in_array( $h, $p, true );
	if ( $an ) { $p[] = $h; } else { $p = array_values( array_diff( $p, array( $h ) ) ); }
	sort( $p ); $p = array_slice( $p, -120 ); update_user_meta( $uid, 'mxtg_pause', $p );
	if ( $an ) { $m = get_user_meta( $uid, 'mxfn_tg', true ); if ( is_array( $m ) && isset( $m[ $h ] ) ) { unset( $m[ $h ] ); update_user_meta( $uid, 'mxfn_tg', $m ); } } // der gemerkte Stand von heute gilt nicht mehr als „offen geblieben“
	wp_send_json_success( array( 'an' => $an ? 1 : 0 ) );
} );
add_action( 'wp_ajax_mxdd_hn', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxht_items' ) || ! function_exists( 'mxht_manuell' ) ) { wp_send_json_error(); }
	$id = mxdl_id_rein( $_POST['i'] ?? '' ); $x = '' !== $id ? mxdl_finde( $uid, $id ) : null; if ( ! $x || empty( $x['key'] ) ) { wp_send_json_error(); }
	$l = array_values( array_diff( mxdd_offen_liste( $uid ), array( $id ) ) ); update_user_meta( $uid, 'mxdd_offen', array( 'd' => current_time( 'Y-m-d' ), 'i' => $l ) );
	mxht_manuell( $uid, (string) $x['key'], true ); wp_send_json_success( array( 'ok' => 1 ) );
} );
add_action( 'wp_ajax_mxdd_offen', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxht_items' ) ) { wp_send_json_error(); }
	$id = mxdl_id_rein( $_POST['i'] ?? '' ); if ( '' === $id ) { wp_send_json_error(); }
	$l = array_values( array_diff( mxdd_offen_liste( $uid ), array( $id ) ) );
	if ( ! empty( $_POST['v'] ) ) {
		$l[] = $id; $x = mxdl_finde( $uid, $id );
		if ( $x && ! empty( $x['key'] ) ) { mxht_manuell( $uid, (string) $x['key'], false ); }
		if ( function_exists( 'mxnl_ticks_setzen' ) && 0 === strpos( $id, 'nl_' ) ) { mxnl_ticks_setzen( array( substr( $id, 3 ) ), array() ); }
		if ( 'nl_m1' === $id && function_exists( 'mxnl_aufw_setzen' ) ) { mxnl_aufw_setzen( $uid, '' ); } // Stilles Aufwachen wieder offen: auch „Nicht geklappt“ gilt nicht mehr
	}
	update_user_meta( $uid, 'mxdd_offen', array( 'd' => current_time( 'Y-m-d' ), 'i' => array_values( array_unique( $l ) ) ) );
	wp_send_json_success( array( 'ok' => empty( $_POST['v'] ) ) );
} );
function mxdd_slotchip( $zt ) {
	$m = array( 'm' => '🌅 Morgens', 'mi' => '☀️ Mittags', 'a' => '🌙 Abends' );
	return $m[ (string) $zt ] ?? '';
}
// Das Logbuch ist in eigene Bereiche aufgeteilt: je Bereich eine Überschrift, eine Farbe und die passende Ansicht im Logbuch
// Name eines Bereichs, wie er in „Mein Tag“ steht (die Schlüssel bleiben die alten)
function mxdd_gname( $g ) { $m = array( 'Beobachter' => 'Selbsterkenntnis', 'Austausch & Beiträge' => 'Talk & Austausch' ); $g = trim( (string) $g ); return $m[ $g ] ?? $g; }
function mxdd_lb_teil( $x ) {
	$sid = (string) ( $x['sid'] ?? '' );
	if ( 'lb_tagebuch' === $sid ) { return array( 'Logbuch', 'tag', 0 ); }
	if ( 'lb_ernaehrung' === $sid ) { return array( 'Logbuch', 'essen', 2 ); }
	if ( 'lb_zyklus' === $sid ) { return array( 'Logbuch', 'zyklus', 3 ); }
	if ( 0 === strpos( $sid, 'dy_' ) ) { return array( 'Daily', 'daily', 0 ); }
	return array( 'Logbuch', 'log', 1 );
}
// Eine Kachel
function mxdd_kachel( $x, $uid, $jz ) {
	list( $art, $knopf, $zs ) = mxdl_art( $x );
	$art = 'fenster' === $art ? 'seite' : $art;
	$sid = (string) ( $x['sid'] ?? '' ); $uu = (string) ( $x['u'] ?? '' );
	if ( 'g_satz' === $sid && function_exists( 'mxen_satz_eigen' ) ) { $art = 'satz'; $knopf = 'Ansehen'; }
	elseif ( 'nl_a5' === $sid && function_exists( 'mxtr_vtypen' ) && function_exists( 'mxtr_vorsatz_abend' ) ) { $art = 'intention'; $knopf = 'Eintragen'; }
	elseif ( 'wb_flux' === $sid && function_exists( 'mxcb_fq_woche' ) && function_exists( 'mxcb_fq_persoenlich' ) ) { $art = 'eintrag'; $knopf = 'Eintragen'; }
	elseif ( 'lb_tagebuch' === $sid && function_exists( 'mxtb_eintraege' ) && function_exists( 'mxtb_tx_sync' ) ) { $art = 'eintrag'; $knopf = 'Eintragen'; }
	elseif ( 'Beitrag geschrieben' === ( $x['sl'] ?? '' ) && function_exists( 'mxax_t' ) && function_exists( 'mxax_themen' ) ) { $art = 'eintrag'; $knopf = 'Eintragen'; }
	elseif ( 'as_start' === $sid && function_exists( 'mxbo_aspekte' ) ) { $art = 'eintrag'; $knopf = 'Eintragen'; }
	elseif ( 'nl_n1' === $sid ) { $art = 'eintrag'; $knopf = 'Ansehen'; }
	elseif ( 0 === strpos( $sid, 'tr_' ) && 'Hypnose-Entspannung gemacht' === (string) ( $x['t'] ?? '' ) && function_exists( 'mxnl_entspannen_html' ) ) { $art = 'hypnose'; $knopf = 'Starten'; }
	elseif ( 0 === strpos( $sid, 'tr_' ) && 'Traum eingetragen' === ( $x['sl'] ?? '' ) && function_exists( 'mxtr_seq_add' ) && function_exists( 'mxtr_t' ) ) { $art = 'eintrag'; $knopf = 'Eintragen'; }
	elseif ( ! empty( $x['auto'] ) ) { $art = 'anzeige'; $knopf = ''; }
	elseif ( in_array( $sid, array( 'nl_m1', 'nl_m2', 'nl_zeichen' ), true ) && function_exists( 'mxtr_seq_add' ) && function_exists( 'mxtr_t' ) ) { $art = 'eintrag'; $knopf = 'Eintragen'; }
	elseif ( 'lb_zyklus' === $sid && function_exists( 'mxtb_set' ) && function_exists( 'mxtb_ein' ) ) { $art = 'zyklus'; $knopf = 'Eintragen'; }
	elseif ( ! empty( $x['ext'] ) ) { $art = 'ext'; $knopf = (string) ( $x['sub'] ?? 'Öffnen' ); } // ein anderes Modul öffnet die Karte (Ereignis „mxdd:ext“)
	elseif ( function_exists( 'mxat_html' ) && ( false !== strpos( $uu, 'ansicht=atmen' ) || ( false !== strpos( $uu, 'z=atem' ) && false !== strpos( $uu, 'ansicht=zaehler' ) ) ) ) { $art = 'atem'; $knopf = 'Starten'; }
	$id = mxdl_id( $x ); $g = isset( $x['dteil'] ) ? $x['dteil'] : mxht_gz( $x ); $st = mxdd_stil( $g ); $ok = mxdd_ok( $x, $uid ); $dl = mxht_dl( $x, $uid );
	$t = (string) $x['t']; $u = add_query_arg( 'dl', '1', (string) $x['u'] );
	$satz_txt = ''; if ( 'satz' === $art ) { $satz_txt = (string) mxen_satz_eigen(); $t = function_exists( 'mxen_wsatz_woche' ) && mxen_wsatz_woche() ? 'Mein Satz der Woche' : 'Mein Satz heute'; } // der Satz steht in der Karte, nicht in der Kopfzeile
	if ( 'plus_pr' === $art ) { $sub = '+1 · ' . (int) ( $x['zn'] ?? 0 ) . ' von ' . (int) ( $x['zg'] ?? 0 ); }
	elseif ( 'plus_z' === $art ) { $sub = $knopf; }
	elseif ( 'haken' === $art ) { $sub = 'Abhaken'; }
	elseif ( 'journal' === $art || 'intention' === $art ) { $sub = 'Eintragen'; }
	elseif ( 'satz' === $art ) { $sub = ( function_exists( 'mxen_satz_n' ) && mxen_satz_n() > 0 && ! $ok ) ? mxen_satz_n() . ' von ' . mxen_satz_ziel() : 'Ansehen'; }
	elseif ( 'atem' === $art ) { $sub = 'Starten'; }
	elseif ( 'zyklus' === $art || 'eintrag' === $art ) { $sub = 'Eintragen'; }
	elseif ( 'hypnose' === $art ) { $sub = 'Starten'; }
	elseif ( 'ext' === $art ) { $sub = $knopf; }
	elseif ( 'anzeige' === $art ) { $sub = '' !== (string) ( $x['av'] ?? '' ) ? 'heute ' . $x['av'] : 'heute'; $t = trim( preg_replace( '/\s*\(\d+ von \d+[^)]*\)\s*$/u', '', $t ) ); }
	else { $sub = mxdl_ansehen( $x ) ? 'Ansehen' : 'Öffnen'; }
	if ( 'plus_z' === $art && function_exists( 'mxz_c' ) && function_exists( 'mxz_stand' ) && ( $cz0 = mxz_c( $zs ) ) ) {
		$st0 = mxz_stand( $uid, $cz0 ); $n0 = (int) ( $st0['heute'] ?? 0 ); $g0 = (int) ( $st0['ziel'] ?? $cz0['ziel'] ?? 0 );
		$sub = '+1 · heute ' . $n0 . ( $g0 > 0 ? ' von ' . $g0 : '' ) . ( 'minuten' === $cz0['art'] ? ' Min.' : '' );
	}
	$sub0 = $sub; // „später“ und „heute nicht“ aus dem alten Durchlauf zählen hier nicht: offen bleibt offen (nicht ausgegraut)
	$at = ' data-art="' . esc_attr( $art ) . '" data-id="' . esc_attr( $id ) . '" data-u="' . esc_url( $u ) . '" data-ti="' . esc_attr( $t ) . '" data-sub0="' . esc_attr( $sub0 ) . '"'
		. ( in_array( $id, mxdd_offen_liste( $uid ), true ) ? ' data-offen="1"' : '' ) . ( mxdl_ansehen( $x ) ? ' data-v="1"' : '' ) . ( ! empty( $x['man'] ) ? ' data-man="1"' : '' );
	if ( 'plus_z' === $art && isset( $n0, $g0 ) ) { $at .= ' data-n="' . $n0 . '" data-g="' . $g0 . '"'; }
	if ( 'plus_z' === $art && function_exists( 'mxz_c' ) && ( $cz = mxz_c( $zs ) ) ) {
		$at .= ' data-z="' . esc_attr( $zs ) . '" data-zn="' . esc_attr( wp_create_nonce( 'mxz_plus' ) ) . '"' . ( 'minuten' === $cz['art'] ? ' data-zw="5"' : '' );
	}
	if ( in_array( $art, array( 'haken', 'plus_pr', 'plus_z' ), true ) ) {
		$eg = mxdd_eigen( $x, $uid ); if ( '' !== $eg ) { $at .= ' data-tx="' . esc_attr( $eg ) . '"'; }
		$in = mxdd_info( $x ); if ( '' !== $in ) { $at .= ' data-info="' . esc_attr( $in ) . '"'; }
		if ( 'plus_pr' === $art ) { $at .= ' data-n="' . (int) ( $x['zn'] ?? 0 ) . '" data-g="' . (int) ( $x['zg'] ?? 0 ) . '"'; }
	}
	if ( 'atem' === $art && ! empty( $x['ue'] ) ) { $at .= ' data-ue="' . esc_attr( preg_replace( '/[^a-z0-9_]/i', '', (string) $x['ue'] ) ) . '"'; }
	if ( 'eintrag' === $art ) {
		$ek = 'wb_flux' === $sid ? 'flux' : ( 'lb_tagebuch' === $sid ? 'tagebuch' : ( 'Beitrag geschrieben' === ( $x['sl'] ?? '' ) ? 'beitrag' : ( 'as_start' === $sid ? 'start' : ( 'nl_n1' === $sid ? 'wecker' : ( 'Traum eingetragen' === ( $x['sl'] ?? '' ) ? 'm2' : substr( $sid, 3 ) ) ) ) ) );
		$at .= ' data-ek="' . esc_attr( $ek ) . '"';
		if ( 'beitrag' === $ek ) { $at .= ' data-th="' . esc_attr( wp_json_encode( mxax_themen() ) ) . '"'; }
		$in = mxdd_info( $x ); if ( '' !== $in ) { $at .= ' data-info="' . esc_attr( $in ) . '"'; }
		if ( 'tagebuch' === $ek ) { $at .= ' data-i2="1"'; }
		if ( 'nl_zeichen' === $sid && function_exists( 'mxnl_zeichen' ) ) { $at .= ' data-zl="' . esc_attr( wp_json_encode( array_values( array_filter( array_map( function ( $z ) { return (string) ( $z['n'] ?? '' ); }, (array) mxnl_zeichen() ) ) ) ) ) . '"'; }
	}
	if ( in_array( $art, array( 'haken' ), true ) && 'nl_n1' === $sid ) { $in = mxdd_info( $x ); if ( '' !== $in && false === strpos( $at, 'data-info' ) ) { $at .= ' data-info="' . esc_attr( $in ) . '"'; } }
	if ( 'wb_analyse' === $sid ) { $at .= ' data-sk="analyse"'; }
	if ( 'ext' === $art ) { $at .= ' data-ext="' . esc_attr( sanitize_key( (string) $x['ext'] ) ) . '"'; }
	if ( 'zyklus' === $art ) { $at .= ' data-zy="' . esc_attr( wp_json_encode( mxdd_zyklus_daten() ) ) . '"'; }
	if ( 'satz' === $art ) { $at .= ' data-tx="' . esc_attr( mxen_satz_eigen() ) . '"'; $ww = function_exists( 'mxen_wsatz' ) ? mxen_wsatz( true ) : null; if ( $ww ) { $at .= ' data-w="' . (int) $ww['rest'] . '"'; } $at .= ' data-sn="' . (int) mxen_satz_n() . '"'; }
	$chip = ! empty( $x['zt'] ) ? mxdd_slotchip( $x['zt'] ) : '';
	return '<button type="button" class="mxdd-k' . ( $ok ? ' ok' : '' ) . ( ! $ok && $id === $jz ? ' jz' : '' ) . '" style="--c:' . esc_attr( $st[1] ) . '"' . $at . ' title="' . esc_attr( $t ) . '">'
		. ( '' !== $chip ? '<em>' . esc_html( $chip ) . '</em>' : '' ) . '<span' . ( '' !== $satz_txt ? ' class="mxdd-sz"' : '' ) . '>' . esc_html( '' !== $satz_txt ? '„' . $satz_txt . '“' : mxdd_icon( $t, $g ) ) . '</span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $ok ? '✓ erledigt' : $sub0 ) . '</small></button>';
}
// Die ganze Ansicht (ersetzt auf der Seite „Durchlauf“ die Schritt-für-Schritt-Karte)
// ---------------------------------------------------------------------------
// Stationen (seit 1.493.0): Mein Tag besteht aus sechs gleich großen Stationen. Ein Tipp öffnet die Station als Karte
// (am Handy an Ort und Stelle, am Desktop rechts daneben). Darin stehen die Zeilen des Check-ins und die Kacheln, die dazugehören.
// ---------------------------------------------------------------------------
// Schlüssel => Name, Zeichen, Farbe, Pastellton (jede Station eine eigene, ruhige Farbe, kein Lila)
function mxdd_stationen() {
	return array(
		'an' => array( 'Ankommen', '☀️', '#b9831f', '#fbf4e2' ),
		'na' => array( 'Nacht & Traum', '🌙', '#2f4a9c', '#e9edf8' ),
		'ko' => array( 'Körper', '🍃', '#3a8f55', '#e9f5ed' ),
		'sc' => array( 'Schreiben', '✍️', '#1f8585', '#e5f4f3' ),
		'ue' => array( 'Üben', '🎯', '#a3465a', '#f8e9ec' ),
		'be' => array( 'Begleitung', '🤝', '#55667f', '#edf0f5' ),
	);
}
// Zu welcher Station gehört eine Kachel? $g = Bereich der Kachel (Logbuch, Daily, Nachtlabor …)
function mxdd_station( $x, $g ) {
	$sid = (string) ( $x['sid'] ?? '' ); $g = trim( (string) $g );
	if ( in_array( $sid, array( 'lb_tagebuch', 'lb_lichtblick' ), true ) ) { return 'sc'; }
	if ( in_array( $sid, array( 'lb_ernaehrung', 'lb_zyklus', 'lb_sport' ), true ) ) { return 'ko'; }
	if ( 'g_satz' === $sid ) { return 'an'; }
	if ( 0 === strpos( $sid, 'dy_' ) || 'Daily' === $g ) { return 'ue'; }
	$m = array( 'Logbuch' => 'an', 'Beobachter' => 'an', 'Nachtlabor' => 'na', 'Relax' => 'ue', 'Zähler' => 'ue', '52 Wochen' => 'sc', 'Mentor Portal' => 'be', 'Austausch & Beiträge' => 'be', 'FLUX' => 'be', 'Ernährung' => 'ko', 'Zyklus' => 'ko', 'Tagebuch' => 'sc' );
	return $m[ $g ] ?? 'ue';
}
// $ci = fertiges HTML des Check-ins, $snk = Kacheln je Station
function mxdd_stationen_html( $ci, $snk ) {
	$t = ''; $kg = '';
	foreach ( mxdd_stationen() as $k => $d ) {
		$t .= '<button type="button" class="mxsn-t" data-s="' . esc_attr( $k ) . '" data-ic="' . esc_attr( $d[1] ) . '" data-nm="' . esc_attr( $d[0] ) . '" style="--sc:' . esc_attr( $d[2] ) . ';--sp:' . esc_attr( $d[3] ) . '"><i aria-hidden="true">' . esc_html( $d[1] ) . '</i><b>' . esc_html( $d[0] ) . '</b><small></small></button>';
		if ( ! empty( $snk[ $k ] ) ) { $kg .= '<div class="mxdd-ug mxsn-kg" data-sn="' . esc_attr( $k ) . '">' . $snk[ $k ] . '</div>'; }
	}
	return '<div class="mxsn" id="mxsn"><div class="mxsn-g">' . $t . '</div>'
		. '<div class="mxsn-p"><div class="mxsn-pk"><i aria-hidden="true"></i><b></b><small></small><button type="button" class="mxsn-x" aria-label="Schließen">✕</button></div>'
		. '<div class="mxsn-pb">' . $ci . $kg . '</div></div></div>';
}
function mxdd_stationen_js() {
	return '<script>' . <<<'JS'
(function(){var W=document.getElementById("mxsn");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var P=W.querySelector(".mxsn-p"),G=W.querySelector(".mxsn-g"),T=[].slice.call(G.querySelectorAll(".mxsn-t")),cur="",warte=0,
  MAP={st:"an",stimmung:"an",aspekt:"an",jetzt:"an",satz:"an",aufw:"na",traum:"na",schlaf:"na",intention_t:"na",intention:"na",ern:"ko",su:"ko",zy:"ko",tb:"sc",lb:"sc",frage:"sc"},
  von=function(k){k=String(k);return MAP[k]||(k.indexOf("ml")===0?"ko":(k.indexOf("wo")===0?"sc":"ue"))},
  breit=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:760px)").matches)},
  liste=function(){var h=document.getElementById("mxci-e");return h&&h.mxciL?h.mxciL:null},
  merk=function(){try{history.replaceState(history.state,"",location.pathname+location.search+(cur?"#b-"+cur:""))}catch(e){}}; // seit 1.1023.0: offener Bereich bleibt beim Neuladen offen
 cur=(/^#b-(an|na|ko|sc|ue|be)$/.exec(location.hash)||[])[1]||"";
 var JZ=null,jz=function(w){if(!JZ){JZ=document.createElement("div");JZ.className="mxsn-jz";G.appendChild(JZ)}if(w.parentNode!==JZ)JZ.appendChild(w)}; // seit 1.1024.0: „Was ist gerade?“ als eigener Streifen unter den sechs Bereichen
 function stand(){var o={},L=liste();T.forEach(function(t){o[t.getAttribute("data-s")]={n:0,v:0,da:0}});
  if(L&&L.stand)L.stand().forEach(function(r){if(r.k==="jetzt"){jz(r.w);return}var s=von(r.k);if(!o[s])s="ue";r.w.setAttribute("data-sn",s);o[s].da++;if(r.z){o[s].v++;if(r.ok)o[s].n++}if(!cur&&!breit()&&r.w.classList.contains("auf"))cur=s});
  [].forEach.call(W.querySelectorAll(".mxsn-kg .mxdd-k"),function(k){var s=k.parentNode.getAttribute("data-sn");if(!o[s])return;o[s].da++;o[s].v++;if(k.classList.contains("ok"))o[s].n++});return o}
 function zeig(){warte=0;var o=stand(),erst="",da=[];
  T.forEach(function(t){var s=t.getAttribute("data-s"),d=o[s];if(d.da){da.push(t);if(!erst&&!(d.v>0&&d.n>=d.v))erst=s}});
  if(cur&&!(o[cur]&&o[cur].da))cur="";if(!cur&&breit()&&da.length)cur=erst||da[0].getAttribute("data-s");
  T.forEach(function(t){var s=t.getAttribute("data-s"),d=o[s],voll=d.v>0&&d.n>=d.v;t.hidden=!d.da;t.classList.toggle("ok",voll);t.classList.toggle("on",s===cur);t.classList.remove("breit");
   t.querySelector("small").textContent=d.v?(voll?"erledigt":d.n+" von "+d.v):(d.da?"freiwillig":"");t.querySelector("i").textContent=voll?"✓":t.getAttribute("data-ic");
   if(s===cur){P.style.setProperty("--sc",t.style.getPropertyValue("--sc"));P.style.setProperty("--sp",t.style.getPropertyValue("--sp"));
    P.querySelector(".mxsn-pk i").textContent=t.getAttribute("data-ic");P.querySelector(".mxsn-pk b").textContent=t.getAttribute("data-nm");P.querySelector(".mxsn-pk small").textContent=d.v?(voll?"✓ erledigt":d.n+" von "+d.v):(d.da?"freiwillig":"")}});
  if(da.length%2)da[da.length-1].classList.add("breit");
  [].forEach.call(P.querySelectorAll("[data-sn]"),function(e){e.classList.toggle("mxsn-aus",e.getAttribute("data-sn")!==cur)});
  W.classList.toggle("auf",!!cur);W.classList.toggle("leer",!da.length&&!JZ)}
 function neu(){if(warte)return;warte=1;setTimeout(zeig,0)}
 function wahl(s){var L=liste(),los=function(){cur=s;zeig();merk();if(s&&!breit()){try{W.scrollIntoView({block:"start",behavior:"smooth"})}catch(e){}}};
  if(L&&L.zuAlle)L.zuAlle(function(er){if(!er)los()});else los()}
 G.addEventListener("click",function(e){var t=e.target.closest?e.target.closest(".mxsn-t"):null;if(!t)return;var s=t.getAttribute("data-s");if(s===cur&&breit())return;wahl(s)});
 P.querySelector(".mxsn-x").onclick=function(){wahl("")};
 document.addEventListener("mxsn:neu",neu);document.addEventListener("mxci:zahl",neu);window.addEventListener("resize",neu);
 zeig();setTimeout(zeig,150);setTimeout(zeig,600)})();
JS . '</script>';
}
// Seit 1.541.1: Zähler, die unten in „Mein Tag“ in der Zähler-Leiste stehen, erscheinen nicht noch einmal als Kachel in den Stationen (ausgeblendete Zähler bleiben als Kachel).
// seit 1.1025.0: In der Zähler-Leiste von Mein Tag stehen nur die Zähler, die man in Konto & Einstellungen ein- und ausschalten kann (wie in der Zähler-Karte)
function mxdd_zk_erlaubt( $uid, $slug ) {
	static $c = array(); if ( ! function_exists( 'mxa_zk_sichtbar' ) ) { return true; }
	if ( ! isset( $c[ $uid ] ) ) { $c[ $uid ] = (array) mxa_zk_sichtbar( $uid ); }
	return isset( $c[ $uid ][ (string) $slug ] );
}
function mxdd_panel_zaehler( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$r = array( 's' => array(), 't' => array() );
	if ( ! function_exists( 'mxz_liste' ) || ! function_exists( 'mxdd_zaehler_html' ) ) { return $c[ $uid ] = $r; }
	try {
		$aus = function_exists( 'mxa_zk_aus' ) ? mxa_zk_aus( $uid ) : array();
		foreach ( (array) mxz_liste() as $z ) { if ( isset( $aus[ (string) $z['slug'] ] ) || ! mxdd_zk_erlaubt( $uid, $z['slug'] ) ) { continue; } $r['s'][ (string) $z['slug'] ] = 1; $r['t'][ mb_strtolower( trim( (string) $z['titel'] ) ) ] = 1; }
		$ec = function_exists( 'mxz_eigen_c' ) ? mxz_eigen_c( $uid ) : null; // dein eigener Zähler (z. B. Powermoves) steht ebenfalls unten in der Leiste
		if ( $ec && ! isset( $aus['eigen'] ) && mxdd_zk_erlaubt( $uid, 'eigen' ) ) { $r['s']['eigen'] = 1; $r['t'][ mb_strtolower( trim( (string) ( $ec['titel'] ?? '' ) ) ) ] = 1; if ( ! empty( $ec['pr'] ) ) { $r['t'][ mb_strtolower( trim( (string) $ec['pr'] ) ) ] = 1; } }
		if ( function_exists( 'mxa_zk_extra' ) ) { foreach ( (array) mxa_zk_extra( $uid ) as $xz ) { if ( ! isset( $aus[ 'x_' . $xz[0] ] ) ) { $r['s'][ 'x_' . $xz[0] ] = 1; } } }
	} catch ( \Throwable $e ) { return $c[ $uid ] = array( 's' => array(), 't' => array() ); }
	return $c[ $uid ] = $r;
}
function mxdd_im_zaehler( $x, $uid ) {
	$pz = mxdd_panel_zaehler( $uid ); if ( ! $pz['s'] ) { return false; }
	if ( ! function_exists( 'mxdl_art' ) ) { return false; }
	$a = mxdl_art( $x );
	if ( 'plus_z' === $a[0] ) { $cz = function_exists( 'mxz_c' ) ? mxz_c( $a[2] ) : null; return $cz && 'tipp' === $cz['art'] && isset( $pz['s'][ (string) $a[2] ] ); }
	if ( 'plus_pr' === $a[0] ) { $n = mb_strtolower( trim( (string) ( $x['sl'] ?? '' ) ) ); return '' !== $n && isset( $pz['t'][ $n ] ); }
	if ( 'iw' === (string) ( $x['ext'] ?? '' ) ) { return isset( $pz['s']['x_int'] ); }
	return false;
}
// Die Punkte, die als Kachel in „Mein Tag“ stehen, nach Bereich. Seite, Startseite und Ring zählen alle über diese eine Liste (seit 1.988.0)
function mxdd_gruppen( $uid ) {
	$gr = (array) mxht_gruppiert( $uid );
	foreach ( $gr as $g => $l ) {
		$gr[ $g ] = array_values( array_filter( $l, function ( $x ) use ( $uid ) { return ! ( function_exists( 'mxci_deckt' ) && mxci_deckt( $x, $uid ) ) && ! mxdd_im_zaehler( $x, $uid ); } ) ); // steht schon als Zeile im Check-in oder in der Zähler-Leiste unten
		if ( ! $gr[ $g ] ) { unset( $gr[ $g ] ); }
	}
	return $gr;
}
// Kacheln zählen: array( erledigt, gesamt )
function mxdd_gruppen_zahl( $gr, $uid ) {
	$tot = 0; $ok = 0; $satz = mxdd_hat_satzzaehler( $gr );
	foreach ( $gr as $l ) { foreach ( $l as $x ) { if ( 'st_heute' === ( $x['sid'] ?? '' ) || ( 'g_satz' === ( $x['sid'] ?? '' ) && $satz ) ) { continue; } $tot++; if ( mxdd_ok( $x, $uid ) ) { $ok++; } } }
	return array( $ok, $tot );
}
function mxdd_html( $uid ) {
	delete_user_meta( $uid, 'mxdl_aktiv' );
	$gr = mxdd_gruppen( $uid ); list( $ok, $tot ) = mxdd_gruppen_zahl( $gr, $uid );
	$nonce = wp_create_nonce( 'mxdl' ); $heute = function_exists( 'mxa_start_url' ) ? mxa_start_url() : mxco_url();
	$wurzel = ' id="mxdd" data-az="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-n="' . esc_attr( $nonce ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-s="' . esc_url( mxdl_url() ) . '"';
	if ( function_exists( 'mxtr_vtypen' ) && function_exists( 'mxtr_vorsatz_abend' ) ) {
		global $wpdb; $ab = mxtr_vorsatz_abend(); $vt = function_exists( 'mxtr_t' ) ? $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, $ab ) ) : null;
		$wurzel .= ' data-vf="' . esc_attr( wp_json_encode( array( 'arten' => mxtr_vtypen(), 'art' => $vt ? (string) $vt->art : '', 'text' => $vt ? (string) $vt->text : '' ) ) ) . '"';
	}
	$set = function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'heute' ) ) : mxco_url();
	if ( ! $tot && ! ( function_exists( 'mxci_aktiv' ) && mxci_aktiv() ) ) { // mit Check-in bleibt die Seite stehen: seine Zeilen gibt es auch ohne Kacheln
		return mxdd_css() . '<div class="mxdd"' . $wurzel . '><div class="mxdd-top"><b>Mein Tag</b></div><p>Hier steht noch nichts für heute.</p><p class="mxdd-ft"><a href="' . esc_url( $set ) . '">⚙️ Was soll hier stehen?</a></p></div>';
	}
	$p = function_exists( 'mxdl_plan' ) ? mxdl_plan( $uid ) : array( 'jetzt' => array() );
	$jz = ! empty( $p['jetzt'][0] ) ? mxdl_id( $p['jetzt'][0] ) : '';
	$ic = mxht_gruppen(); $h = '';
	$teile = array();
	foreach ( $gr as $g => $l ) {
		$l = array_values( array_filter( $l, function ( $x ) use ( $gr ) { return 'st_heute' !== ( $x['sid'] ?? '' ) && ! ( 'g_satz' === ( $x['sid'] ?? '' ) && mxdd_hat_satzzaehler( $gr ) ); } ) );
		if ( ! $l ) { continue; }
		if ( 'Logbuch' !== $g ) { $teile[ $g ] = array( $l, '' ); continue; }
		foreach ( $l as $x ) {
			list( $tn, $pn, $rg ) = mxdd_lb_teil( $x ); $x['dteil'] = $tn; $x['rg'] = $rg; if ( 'log' === $pn && 'lb_sport' !== (string) ( $x['sid'] ?? '' ) ) { $x['t'] = 'Check-in'; }
			if ( function_exists( 'mxtb_url' ) ) { $x['u'] = mxtb_url( array( 'p' => $pn ) ); }
			if ( ! isset( $teile[ $tn ] ) ) { $teile[ $tn ] = array( array(), $pn ); }
			$teile[ $tn ][0][] = $x;
		}
	}
	if ( isset( $teile['Logbuch'] ) ) { usort( $teile['Logbuch'][0], function ( $a, $b ) { return (int) ( $a['rg'] ?? 0 ) - (int) ( $b['rg'] ?? 0 ); } ); }
	if ( isset( $teile['Logbuch'], $teile['Daily'] ) ) { $teile = array_merge( array_intersect_key( $teile, array( 'Logbuch' => 1 ) ), array_diff_key( $teile, array( 'Logbuch' => 1 ) ) ); }
	// Seit 1.493.0: sechs Stationen statt langer Liste. Jede Kachel gehört zu einer Station (mxdd_station), die Zeilen des Check-ins ordnet das Skript zu.
	$snk = array();
	foreach ( $teile as $g => $tl ) { foreach ( $tl[0] as $x ) { $sn = mxdd_station( $x, $g ); $snk[ $sn ] = ( $snk[ $sn ] ?? '' ) . mxdd_kachel( $x, $uid, $jz ); } }
	$ende = add_query_arg( 'dlende', '1', $heute );
	$pz = function_exists( 'mxtg_pause_heute' ) && mxtg_pause_heute( $uid );
	$bis = ''; if ( function_exists( 'mxln_bisher_html' ) ) { try { $bis = mxln_bisher_html( $uid ); } catch ( \Throwable $e ) { } } // „Mein Tag bisher“ steht seit 1.615.0 neben „Heute Pause“
	$top = '<div class="mxdd-top"><b>Mein Tag</b><span class="mxdd-n">' . (int) $ok . ' von ' . (int) $tot . ' erledigt</span></div>'
		. '<div class="mxdd-r2">' . ( function_exists( 'mxtg_pause_heute' ) ? '<button type="button" class="mxdd-pz' . ( $pz ? ' on' : '' ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxdd_pz' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">' . ( $pz ? '⏸ Pause-Tag ✓' : '⏸ Heute Pause' ) . '</button>' : '' ) . $bis . '</div>'
		. ( function_exists( 'mxtg_pause_heute' ) ? '<p class="mxdd-pzi"' . ( $pz ? '' : ' hidden' ) . '>⏸ Heute ist Pause. Offene Punkte zählen nicht als vergessen und deine Serie bleibt. Was du einträgst, zählt trotzdem. Zum Zurücknehmen nochmal auf den Knopf tippen.</p>' : '' )
		. '<span class="mxdd-bar"><i style="width:' . (int) round( 100 * $ok / max( 1, $tot ) ) . '%"></i></span>'
		. '<p class="mxdd-fertig" hidden>🎉 Alles geschafft für heute. Schön!</p>';
	$ci = (string) apply_filters( 'mxdd_oben', '', $uid ); // der Check-in (modules/111-checkin.php) mit seinen Bausteinen: steht in der Karte der Stationen
	if ( ! ( function_exists( 'mxci_aktiv' ) && mxci_aktiv() ) ) { $top .= $ci; $ci = ''; } // ohne Check-in bleiben die Streifen der Morgen- und Abend-Runde oben stehen
	$h = mxdd_stationen_html( $ci, $snk );
	$zkh = function_exists( 'mxdd_zaehler_html' ) ? mxdd_zaehler_html( $uid ) : ''; $zkh .= mxdd_pause_assets();
	$ft = '<p class="mxdd-ft"><a href="' . esc_url( $set ) . '">⚙️ Was soll hier stehen?</a>' . ( function_exists( 'mxse_url' ) ? '<a class="mxdd-zkb" target="_top" data-h="' . esc_url( mxse_url( array( 'k' => 'zaehler' ) ) ) . '" onclick="event.preventDefault();(window.top||window).location.href=this.getAttribute(\'data-h\')" href="' . esc_url( mxse_url( array( 'k' => 'zaehler' ) ) ) . '">🔢 Zähler einstellen</a>' : '' ) . '</p>';
	$tabs = '';
	if ( function_exists( 'mxst_voll' ) && function_exists( 'mxst_html' ) && mxst_voll() ) {
		$tabs = '<div class="mxdd-tabs"><button type="button" class="on" data-t="d">☀️ Daily ToDo</button><button type="button" data-t="r">🧘 Ruhepol</button></div>';
	}
	return mxdd_css() . mxdd_kompakt_css() . '<div class="mxdd-w">' . $tabs . '<div class="mxdd"' . $wurzel . '>' . $top . $h . $zkh . (string) apply_filters( 'mxdd_unten', '', $uid ) . $ft . '</div><div class="mxdd-rp" hidden></div></div>' . mxdd_js() . mxdd_stationen_js() . ( '' !== $tabs ? mxdd_tabs_js() : '' );
}
// Seit 1.534.0: die Zähler als kompakte Kacheln unten in „Mein Tag“, direkt zum Antippen (gleiche Auswahl wie die Zähler-Karte oben; ausgeblendete Zähler fehlen auch hier).
function mxdd_zaehler_html( $uid ) {
	if ( ! function_exists( 'mxz_liste' ) || ! function_exists( 'mxz_stand' ) ) { return ''; }
	$aus = function_exists( 'mxa_zk_aus' ) ? mxa_zk_aus( $uid ) : array(); $k = '';
	try {
		$zl = mxz_liste(); $ec = function_exists( 'mxz_eigen_c' ) ? mxz_eigen_c( $uid ) : null; if ( $ec ) { $zl['eigen'] = $ec; }
		foreach ( $zl as $c ) {
			if ( isset( $aus[ (string) $c['slug'] ] ) || ! mxdd_zk_erlaubt( $uid, $c['slug'] ) ) { continue; }
			$st = mxz_stand( $uid, $c ); $ziel = (int) ( $st['ziel'] ?? 0 ); $n = (int) ( $st['heute'] ?? 0 ); $min = 'minuten' === $c['art'];
			$stand = '<b data-zkn>' . $n . '</b>' . ( $ziel > 0 && ! $min ? '<small>/ ' . $ziel . '</small>' : ( $min ? '<small>Min</small>' : '' ) );
			$ic = trim( (string) ( $c['icon'] ?? '' ) ); $nm = '<span class="zn">' . ( '' !== $ic ? '<i aria-hidden="true">' . esc_html( $ic ) . '</i>' : '' ) . '<em>' . esc_html( (string) $c['titel'] ) . '</em></span>';
			if ( in_array( $c['art'], array( 'tipp', 'tagesmal' ), true ) ) {
				$k .= '<div class="mxdd-zc" data-zkc="' . esc_attr( (string) $c['slug'] ) . '">' . $nm . '<span class="zs">' . $stand . '</span><button type="button" class="zp" data-zk-z="' . esc_attr( (string) $c['slug'] ) . '" aria-label="' . esc_attr( (string) $c['titel'] . ': +1' ) . '">+</button></div>';
			} else {
				$url = function_exists( 'mxz_url' ) ? (string) mxz_url( $c ) : ''; $tag = '' !== $url ? 'a' : 'div';
				$k .= '<' . $tag . ' class="mxdd-zc zl"' . ( '' !== $url ? ' href="' . esc_url( $url ) . '"' : '' ) . '>' . $nm . '<span class="zs">' . $stand . '</span><span class="zp zg" aria-hidden="true">›</span></' . $tag . '>';
			}
		}
		if ( function_exists( 'mxa_zk_extra' ) ) {
			foreach ( mxa_zk_extra( $uid ) as $xz ) {
				if ( isset( $aus[ 'x_' . $xz[0] ] ) ) { continue; }
				$k .= '<div class="mxdd-zc" data-zkc="x_' . esc_attr( (string) $xz[0] ) . '"><span class="zn"><i aria-hidden="true">' . ( 'int' === $xz[0] ? '🎯' : '🌟' ) . '</i><em>' . esc_html( (string) $xz[1] ) . '</em></span><span class="zs"><b data-zkn>' . (int) $xz[2] . '</b>' . ( $xz[3] ? '<small>/ ' . (int) $xz[3] . '</small>' : '' ) . '</span><button type="button" class="zp" data-zk-x="' . esc_attr( (string) $xz[0] ) . '" aria-label="' . esc_attr( (string) $xz[1] . ': +1' ) . '">+</button></div>';
			}
		}
	} catch ( \Throwable $e ) { return ''; }
	if ( '' === $k ) { return ''; }
	$cfg = wp_json_encode( array( 'zp' => admin_url( 'admin-post.php' ), 'zn' => wp_create_nonce( 'mxz_plus' ), 'xu' => admin_url( 'admin-ajax.php' ), 'xn' => wp_create_nonce( 'mxa_zx' ) ) );
	$css = '<style>.mxdd-zk{margin:12px 0 0;border:3px solid #3f7f8c;border-radius:18px;overflow:hidden;background:#fff}.mxdd-zk>h4{margin:0;padding:7px 12px;background:#3f7f8c;color:#fff;font-size:14px;font-weight:800;line-height:1.2}.mxdd-zg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;padding:7px}@media(min-width:700px){.mxdd-zg{grid-template-columns:repeat(auto-fit,minmax(170px,1fr))}}'
		. '.mxdd-zc{display:grid;grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"n p" "s p";align-content:center;align-items:center;column-gap:4px;row-gap:1px;min-width:0;min-height:46px;padding:4px 6px 4px 9px;border:1.5px solid #cfe3e6;border-radius:12px;background:#f2f9fa;color:#14112b;text-decoration:none!important;box-sizing:border-box}.mxdd-zc .zn{grid-area:n;min-width:0;display:flex;align-items:center;gap:5px}.mxdd-zc .zn i{font-style:normal;font-size:14px;line-height:1;flex:none;width:18px;text-align:center}.mxdd-zc .zn em{font-style:normal;font-size:12px;font-weight:700;line-height:1.1;min-width:0;overflow-wrap:break-word}'
		. '.mxdd-zc .zs{grid-area:s;padding-left:23px;line-height:1.05;display:flex;align-items:baseline;gap:2px;white-space:nowrap}.mxdd-zc .zs b{font-size:14px;font-weight:800;color:#2f6470}.mxdd-zc .zs small{font-size:10.5px;color:#5d7f86}'
		. '.mxdd-zc .zp{grid-area:p;position:relative;display:flex;align-items:center;justify-content:center;width:28px;height:28px;margin:0;padding:0;border:0;border-radius:50%;background:#3f7f8c;color:#fff;font:inherit;font-size:20px;font-weight:800;line-height:1;cursor:pointer;box-shadow:none}.mxdd-zc button.zp:after{content:"";position:absolute;inset:-9px -7px}.mxdd-zc .zp:disabled{opacity:.5}.mxdd-zc .zg{background:transparent;color:#3f7f8c;font-size:22px}.mxdd-zc.zk{border-color:#3f7f8c}@media(max-width:699px){.mxdd-zk .mxdd-zg{grid-template-columns:repeat(6,minmax(0,1fr))}.mxdd-zk .mxdd-zc{grid-column:span 2;grid-template-columns:auto minmax(0,1fr) auto;grid-template-areas:"n n n" "i s p";grid-template-rows:1fr auto;row-gap:3px;column-gap:3px;padding:6px 6px 5px 8px}.mxdd-zk .mxdd-zc .zp.zp{width:26px;height:26px}.mxdd-zk .mxdd-zc .zs{gap:1px}.mxdd-zk .mxdd-zc:last-child:nth-child(3n+2),.mxdd-zk .mxdd-zc:nth-last-child(2):nth-child(3n+1),.mxdd-zk .mxdd-zc:nth-last-child(4):nth-child(3n+1),.mxdd-zk .mxdd-zc:nth-last-child(4):nth-child(3n+1)~.mxdd-zc{grid-column:span 3}.mxdd-zk .mxdd-zc:only-child{grid-column:1/-1}.mxdd-zk .mxdd-zc .zn{display:contents}.mxdd-zk .mxdd-zc .zn i{grid-area:i;width:auto}.mxdd-zk .mxdd-zc .zn em{grid-area:n}.mxdd-zk .mxdd-zc .zs{padding-left:0}}@media(max-width:384px){.mxdd-zk .mxdd-zc{padding-left:7px;padding-right:5px}.mxdd-zk .mxdd-zc .zn i{display:none}.mxdd-zk .mxdd-zc .zn em{font-size:11px}}</style>';
	$js = '<script>(function(){var C=' . $cfg . ',R=document;if(window.mxddZk)return;window.mxddZk=1;var set=function(b,n,z){var c=b.closest(".mxdd-zc"),e=c&&c.querySelector("[data-zkn]");if(e)e.textContent=n;if(c)c.classList.toggle("zk",z>0&&n>=z)};'
		. 'R.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxdd-zk button.zp");if(!b||b.disabled)return;e.preventDefault();b.disabled=true;var f=new FormData(),zx=b.getAttribute("data-zk-x"),u,fin=function(){b.disabled=false};'
		. 'if(zx){f.append("action","mxa_zx");f.append("k",zx);f.append("n",C.xn);u=C.xu}else{f.append("action","mxz_plus");f.append("mxz_fe","1");f.append("z",b.getAttribute("data-zk-z"));f.append("art","a");f.append("ajax","1");f.append("_wpnonce",C.zn);u=C.zp}'
		. 'fetch(u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){fin();if(!j||!j.success)return;var d=j.data||{},n=zx?+d.n:+d.heute;if(isNaN(n))return;set(b,n,+d.ziel||0);if(zx){try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:zx,n:n}}))}catch(x){}}}).catch(fin)});})();</script>';
	// seit 1.1025.0: Anordnung nach Zahl der eingeschalteten Zähler (1 bis 5): am Computer alle in einer Reihe, bei fünf auf mittelbreiten Bildschirmen 3 + 2
	$zn = substr_count( $k, 'class="mxdd-zc' );
	$css .= '<style>@media(min-width:700px){.mxdd-zk .mxdd-zg.mxdd-zg{grid-template-columns:repeat(var(--zn,3),minmax(0,1fr))}}@media(min-width:700px) and (max-width:999px){.mxdd-zk .mxdd-zg.mxdd-zg.zn5{grid-template-columns:repeat(6,minmax(0,1fr))}.mxdd-zk .mxdd-zg.zn5 .mxdd-zc{grid-column:span 2}.mxdd-zk .mxdd-zg.zn5 .mxdd-zc:nth-child(n+4){grid-column:span 3}}</style>';
	return $css . '<div class="mxdd-zk"><h4>🔢 Zähler · tippen zum Zählen</h4><div class="mxdd-zg zn' . $zn . '" style="--zn:' . ( $zn > 5 ? 3 : max( 1, $zn ) ) . '">' . $k . '</div></div>' . $js;
}
// Seit 1.615.0: Mein Tag kompakt (Titel und Zähler in einer Zeile, „Heute Pause“ neben „Mein Tag bisher“, flache Stationen-Kacheln, niedrige Reiter)
function mxdd_kompakt_css() {
	$w = 'html body .mxdd-w ';
	return '<style>'
	// seit 1.1023.0: Mein Tag als feste Seite (body.mxdd-seite): volle Breite, am Desktop Bereiche links (1 Teil), offener Bereich rechts (2 Teile), am Handy ohne Seitenrand
	. 'html body.mxdd-seite .mxdd-w,html body.mxdd-seite .mxdd{max-width:none!important;width:100%!important}'
	// seit 1.1024.0: Streifen „Was ist gerade?“ unter den sechs Bereichen: dunkel mit Gold wie die Bereichs-Kacheln, aufgeklappt Sand
	. 'html body .mxdd .mxsn .mxsn-jz{grid-column:1/-1;margin:2px 0 0;border:1px solid #dec892;border-radius:16px;overflow:hidden;background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#15161c,#08090c)}'
	. 'html body .mxdd .mxsn .mxsn-jz .mxci-r.mxci-r{margin:0!important;border:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important}'
	. 'html body .mxdd .mxsn .mxsn-jz .mxci-rk.mxci-rk{background:transparent!important;padding:10px 12px!important;min-height:58px}'
	. 'html body .mxdd .mxsn .mxsn-jz .mxci-rt.mxci-rt b{color:#ebd38f!important;font-size:15.5px!important}html body .mxdd .mxsn .mxsn-jz .mxci-r.mxci-r small{color:#f1ede4!important;white-space:normal!important;overflow:visible!important;text-overflow:clip!important}'
	. 'html body .mxdd .mxsn .mxsn-jz .mxci-ri.mxci-ri{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}html body .mxdd .mxsn .mxsn-jz .mxci-rc.mxci-rc{color:#ebd38f!important}'
	. 'html body .mxdd .mxsn .mxsn-jz .mxci-rb.mxci-rb{background:#e2dac6!important;padding:10px 12px 12px!important;border-top:1px solid rgba(222,200,146,.45)}'
	. '@media(min-width:1100px){html body.mxdd-seite .mxdd .mxsn{grid-template-columns:minmax(300px,1fr) minmax(0,2fr)!important;gap:18px!important}}'
	. '@media(max-width:700px){html body.mxdd-seite .mxk.mxco{padding:0!important;border-radius:0!important}html body.mxdd-seite .mxdd{padding:12px!important}}'
	. $w . '.mxdd .mxdd-top{display:flex!important;flex-wrap:nowrap!important;align-items:baseline!important;justify-content:space-between!important;gap:10px!important;margin:0 0 8px!important}'
	. $w . '.mxdd .mxdd-top b{font-size:20px!important;line-height:1.2!important}' . $w . '.mxdd .mxdd-top .mxdd-n{margin:0 0 0 auto!important;font-size:13px!important;white-space:nowrap}'
	. $w . '.mxdd .mxdd-r2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.5fr);gap:8px;align-items:stretch;margin:0 0 10px}' . $w . '.mxdd .mxdd-r2:not(:has(.mxdd-pz)){grid-template-columns:minmax(0,1fr)}'
	. $w . '.mxdd .mxdd-r2:has(.mxln-bisher[open]){display:block}' . $w . '.mxdd .mxdd-r2:has(.mxln-bisher[open]) .mxdd-pz{width:100%!important;margin:0 0 8px!important}'
	. $w . '.mxdd .mxdd-r2 .mxdd-pz{display:flex!important;align-items:center;justify-content:center;width:auto!important;margin:0!important;padding:6px 8px!important;min-height:0!important;font-size:13.5px!important;border-radius:16px!important;white-space:normal;text-align:center;line-height:1.2}'
	. $w . '.mxdd .mxdd-r2 .mxln-bisher{margin:0!important;border-radius:16px!important}' . $w . '.mxdd .mxdd-r2 .mxln-bisher>summary{min-height:0!important;padding:6px 10px!important;gap:8px!important}'
	. $w . '.mxdd .mxdd-r2 .mxln-bisher>summary>i{font-size:20px!important}' . $w . '.mxdd .mxdd-r2 .mxln-bisher>summary b{font-size:14px!important}' . $w . '.mxdd .mxdd-r2 .mxln-bisher>summary small{font-size:12px!important;line-height:1.25!important}' . $w . '.mxdd .mxdd-r2 .mxln-bisher>summary>em{font-size:20px!important}'
	. $w . '.mxdd-tabs{margin:0 0 8px!important;padding:3px!important}' . $w . '.mxdd-tabs button{min-height:0!important;padding:7px 8px!important;font-size:14px!important;line-height:1.2!important}'
	. $w . '.mxdd .mxsn-t[hidden]{display:none!important}' . $w . '.mxdd .mxsn-g{gap:8px}' . $w . '.mxdd .mxsn-t{display:grid!important;grid-template-columns:auto minmax(0,1fr);grid-template-areas:"i b" "i s";align-items:center;justify-items:start;column-gap:10px;row-gap:0;min-height:0!important;padding:10px 12px!important;text-align:left!important;border-radius:16px!important}'
	. $w . '.mxdd .mxsn-t i{grid-area:i;height:auto!important;font-size:28px!important}' . $w . '.mxdd .mxsn-t b{grid-area:b;font-size:clamp(13px,3.9vw,15px)!important;line-height:1.2!important;overflow-wrap:normal!important;word-break:normal!important;hyphens:manual!important;text-align:left}' . $w . '.mxdd .mxsn-t small{grid-area:s;min-height:0!important;font-size:13px!important;text-align:left}' . $w . '.mxdd .mxsn-t small:empty{display:none}'
	. $w . '.mxdd .mxsn-t:has(small:empty) i{grid-row:1/3}'
	. $w . '.mxdd .mxdd-ft{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px!important;margin:14px 0 0!important}' . $w . '.mxdd .mxdd-ft:not(:has(.mxdd-zkb)){grid-template-columns:minmax(0,1fr)}'
	. $w . '.mxdd .mxdd-ft a{display:flex!important;align-items:center;justify-content:center;min-height:44px;padding:6px 8px!important;box-sizing:border-box;white-space:nowrap;overflow:hidden;gap:6px;border-radius:999px;border:1px solid #dec892!important;background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;font-size:13px!important;font-weight:800;line-height:1.2;text-align:center;text-decoration:none!important}'
	. '</style>';
}
// „Heute Pause“ (seit 1.535.0): Aussehen und Klick des Knopfes oben in Mein Tag
function mxdd_pause_assets() {
	$css = '<style>.mxdd-top .mxdd-n{margin-left:auto}.mxdd-pz{display:inline-flex;align-items:center;gap:4px;margin:0;padding:5px 11px;border:1.5px solid #c9c3e6;border-radius:999px;background:#fff;color:#4b4670;font:inherit;font-size:12.5px;font-weight:700;line-height:1.2;cursor:pointer;white-space:nowrap;box-shadow:none;text-transform:none;letter-spacing:0}.mxdd-pz.on{background:#e8f3ee;border-color:#2fa36b;color:#1f6b46}.mxdd-pz:disabled{opacity:.6}.mxdd-pzi{margin:0 0 10px;padding:8px 12px;border-radius:12px;background:#eef6f2;color:#1f6b46;font-size:13px;line-height:1.4}.mxdd-pzi[hidden]{display:none}</style>';
	$js = '<script>(function(){if(window.mxddPz)return;window.mxddPz=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxdd-pz");if(!b||b.disabled)return;e.preventDefault();b.disabled=true;var f=new FormData();f.append("action","mxdd_pause");f.append("n",b.getAttribute("data-n"));fetch(b.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){b.disabled=false;if(!j||!j.success)return;var an=!!(j.data&&j.data.an),w=b.closest(".mxdd"),i=w&&w.querySelector(".mxdd-pzi");b.classList.toggle("on",an);b.textContent=an?"⏸ Pause-Tag ✓":"⏸ Heute Pause";if(i)i.hidden=!an}).catch(function(){b.disabled=false})})})();</script>';
	return $css . $js;
}
// Ajax: Ruhepol (tägliche Übersicht) in den zweiten Reiter laden
add_action( 'wp_ajax_mxdd_rp', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxst_html' ) || ! function_exists( 'mxst_voll' ) || ! mxst_voll() ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => mxst_html( $uid ) ) );
} );
function mxdd_tabs_js() {
	return '<script>(function(){var W=document.querySelector(".mxdd-w");if(!W)return;var B=W.querySelector(".mxdd-tabs"),D=W.querySelector(".mxdd"),R=W.querySelector(".mxdd-rp"),L=0;
 function zeige(t){[].forEach.call(B.querySelectorAll("button"),function(b){b.classList.toggle("on",b.getAttribute("data-t")===t)});D.hidden=t!=="d";R.hidden=t!=="r";if(t==="r"&&!L){L=1;R.innerHTML="<p class=\"mxdd-lade\">Lädt …</p>";var f=new FormData();f.append("action","mxdd_rp");f.append("n",D.getAttribute("data-n"));
 fetch(D.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){if(!d||!d.success){L=0;R.innerHTML="<p class=\"mxdd-lade\">Ruhepol ist gerade nicht erreichbar. Bitte später noch einmal.</p>";return}R.innerHTML=d.data.html;
 [].forEach.call(R.querySelectorAll("script"),function(sc){var c=document.createElement("script");c.text=sc.text;sc.parentNode.replaceChild(c,sc)})}).catch(function(){L=0;R.innerHTML="<p class=\"mxdd-lade\">Ruhepol ist gerade nicht erreichbar.</p>"})}}
 B.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-t]"):null;if(b)zeige(b.getAttribute("data-t"))})})();</script>';
}
// Ajax: von Hand abhaken oder zurücknehmen
add_action( 'wp_ajax_mxdd_tk', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxht_items' ) ) { wp_send_json_error(); }
	$x = mxdl_finde( $uid, mxdl_id_rein( $_POST['i'] ?? '' ) ); if ( ! $x ) { wp_send_json_error(); }
	$v = ! empty( $_POST['v'] ); mxht_manuell( $uid, (string) ( $x['key'] ?? '' ), $v );
	wp_send_json_success( array( 'ok' => $v ) );
} );
// Ajax: Zähler mit Ziel um eins erhöhen
add_action( 'wp_ajax_mxdd_plus', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxht_items' ) ) { wp_send_json_error(); }
	$x = mxdl_finde( $uid, mxdl_id_rein( $_POST['i'] ?? '' ) ); if ( ! $x || ! isset( $x['pr'], $x['zg'] ) ) { wp_send_json_error(); }
	$n = mxht_pr_schreiben( $uid, $x['pr'], 'plus' );
	wp_send_json_success( array( 'ok' => $n >= (int) $x['zg'], 't' => (string) preg_replace( '/\(\d+ von/', '(' . (int) $n . ' von', (string) $x['t'], 1 ), 'n' => (int) $n, 'zg' => (int) $x['zg'] ) );
} );

// Ajax: Hypnose-Entspannung als Fenster nachladen
add_action( 'wp_ajax_mxdd_ent', function () {
	check_ajax_referer( 'mxdl', 'n' ); if ( ! get_current_user_id() || ! function_exists( 'mxnl_entspannen_html' ) ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => mxnl_entspannen_html() ) );
} );
// Ajax: Atem-Ansicht nachladen (Atemübung als Fenster, ohne die Seite zu verlassen)
add_action( 'wp_ajax_mxdd_atem', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxat_html' ) ) { wp_send_json_error(); }
	wp_send_json_success( array( 'atem' => mxat_html( $uid ) ) );
} );
// Ajax: eine Seite der Community direkt als Inhalt liefern (Logbuch, Nachtlabor …), damit sie im Fenster ohne Rahmen und ohne Seitenwechsel offen ist
// „Zähler einstellen“ in Mein Tag (seit 1.516.0): der Knopf unten öffnet die Zähler-Einstellungen als Karte (Inhalt: mxse_zk_karte_html in modules/87-einstellungen.php).
// Schalter und Tagesziele speichern sofort. Wurde etwas geändert, lädt Mein Tag beim Schließen neu, damit die Liste stimmt.
add_action( 'wp_ajax_mxdd_seite', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	if ( 'analyse' === sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ) && function_exists( 'mxan_karte_html' ) ) { $a = mxan_karte_html( function_exists( 'mxp_url' ) ? mxp_url( 'analyse' ) : home_url( '/' ) ); if ( '' !== $a ) { wp_send_json_success( array( 'html' => $a ) ); } }
	$u = esc_url_raw( wp_unslash( $_POST['u'] ?? '' ) ); $p = wp_parse_url( $u ); $h = wp_parse_url( home_url() );
	if ( empty( $p['host'] ) || empty( $h['host'] ) || strtolower( $p['host'] ) !== strtolower( $h['host'] ) ) { wp_send_json_error(); }
	$q = array(); if ( ! empty( $p['query'] ) ) { parse_str( $p['query'], $q ); }
	$ans = sanitize_key( (string) ( $q['ansicht'] ?? '' ) ); if ( '' === $ans ) { wp_send_json_error(); }
	foreach ( $q as $k => $v ) { if ( is_string( $v ) ) { $_GET[ $k ] = $_REQUEST[ $k ] = wp_slash( $v ); } }
	ob_start(); $x = apply_filters( 'mxco_ansicht', null, $ans, $uid );
	if ( ! is_string( $x ) && function_exists( 'mxco_shortcode' ) ) { $x = mxco_shortcode(); } // Seiten wie Austausch/Lesen liefert die Community-Seite selbst
	ob_end_clean();
	if ( ! is_string( $x ) || '' === trim( $x ) ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => $x ) );
} );
// Ajax: Nachtlabor-Einträge direkt machen (Aufwach-Moment, Traum/Stichwort, Traumzeichen)
add_action( 'wp_ajax_mxdd_eintrag', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxtr_seq_add' ) || ! function_exists( 'mxtr_t' ) ) { wp_send_json_error( 'Der Eintrag ist gerade nicht möglich.' ); }
	if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { wp_send_json_error( 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); $tx = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $tx = function_exists( 'mxtr_len' ) ? mxtr_len( $tx, 5000 ) : mb_substr( $tx, 0, 5000 ); $tag = current_time( 'Y-m-d' );
	if ( 'zeichen' === $k ) {
		if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib das Traumzeichen auf oder tippe eins an.' ); }
		mxtr_seq_add( $uid, $tag, array( 'wann' => 'nacht', 'art' => 'tzeichen', 'text' => mb_substr( $tx, 0, 200 ) ) );
	} elseif ( 'm1' === $k || 'm2' === $k ) {
		if ( 'm2' === $k && '' === $tx && ! empty( $_POST['nichts'] ) ) {
			mxtr_seq_add( $uid, $tag, array( 'wann' => 'nacht', 'art' => 'nichts' ) );
		} elseif ( 'm2' === $k && '' === $tx ) { wp_send_json_error( 'Bitte schreib kurz auf, was du noch weißt.' ); }
		if ( '' !== $tx ) { mxtr_seq_add( $uid, $tag, array( 'wann' => 'nacht', 'art' => 'traum', 'text' => $tx ) ); }
		if ( 'm1' === $k && function_exists( 'mxnl_aufw_setzen' ) ) { mxnl_aufw_setzen( $uid, 'ja', '', $tx ); } elseif ( 'm1' === $k && function_exists( 'mxnl_ticks_setzen' ) ) { mxnl_ticks_setzen( array( 'm1' ), array( 'm1' ) ); }
	} elseif ( 'flux' === $k && function_exists( 'mxcb_fq_woche' ) && function_exists( 'mxcb_fq_speichern' ) ) {
		$q = trim( preg_replace( '/\s+/u', ' ', $tx ) ); $q = mb_substr( $q, 0, 200 );
		if ( mb_strlen( $q ) < 8 ) { wp_send_json_error( 'Bitte schreib deine Frage etwas ausführlicher (mindestens 8 Zeichen).' ); }
		$wk = mxcb_fq_woche();
		foreach ( mxcb_fq_eigene( $uid, 5 ) as $e0 ) { if ( get_post_meta( $e0->ID, 'mxcb_fq_woche', true ) === $wk ) { wp_send_json_error( 'Du hast FLUX diese Woche schon eine Frage gestellt. Nächste Woche kannst du wieder fragen.' ); } }
		if ( mxcb_fq_persoenlich( $q ) ) { wp_send_json_error( 'Persönliche Fragen und Fragen zur Wirkung beantwortet FLUX nicht. Bitte stell eine allgemeine Frage zu einem Thema.' ); }
		$id = mxcb_fq_speichern( $uid, $q, false, 'anonym', 'Mein Tag' );
		if ( ! $id ) { wp_send_json_error( 'Das Senden hat nicht geklappt. Bitte versuch es noch einmal.' ); }
	} elseif ( 'tagebuch' === $k && function_exists( 'mxtb_eintraege' ) ) {
		if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib kurz auf, was dich beschäftigt.' ); }
		$e = mxtb_eintraege(); $x = isset( $e[ $tag ] ) && is_array( $e[ $tag ] ) ? $e[ $tag ] : array(); $x += array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array() );
		$x['txl'] = isset( $x['txl'] ) && is_array( $x['txl'] ) ? array_values( $x['txl'] ) : array();
		if ( ! $x['txl'] && '' !== trim( (string) $x['tx'] ) ) { $x['txl'][] = array( 'id' => 'alt', 'ts' => 0, 'tx' => (string) $x['tx'], 'alma' => 0, 'luna' => 0 ); }
		$x['txl'][] = array( 'id' => wp_generate_password( 8, false ), 'ts' => current_time( 'timestamp' ), 'tx' => $tx, 'alma' => 0, 'luna' => 0 );
		mxtb_tx_sync( $x ); $e[ $tag ] = $x; mxtb_eintraege_save( $e );
	} elseif ( 'beitrag' === $k && function_exists( 'mxax_t' ) && function_exists( 'mxax_themen' ) ) {
		if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib deinen Beitrag auf.' ); }
		$th = sanitize_key( wp_unslash( $_POST['thema'] ?? '' ) ); if ( ! isset( mxax_themen()[ $th ] ) ) { $th = 'sonst'; }
		global $wpdb; $wpdb->insert( mxax_t( 'post' ), array( 'user_id' => $uid, 'thema' => $th, 'text' => mb_substr( $tx, 0, 2000 ), 'datum' => current_time( 'mysql' ) ) );
	} elseif ( 'start' === $k && function_exists( 'mxsa_setzen' ) ) { // seit 1.1009.0 über die eine Stelle (die Kachel öffnet die Start-Aspekt-Karte)
		$sr = mxsa_setzen( $uid, sanitize_text_field( wp_unslash( $_POST['text'] ?? '' ) ) ); if ( '' !== $sr['f'] ) { wp_send_json_error( $sr['f'] ); }
	} else { wp_send_json_error(); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( array( 'ok' => true ) );
} );
// Ajax: tragenden Satz als gesagt abhaken
add_action( 'wp_ajax_mxdd_satz', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxen_satz_eigen' ) || '' === (string) mxen_satz_eigen() ) { wp_send_json_error(); }
	if ( ! function_exists( 'mxen_satz_plus' ) ) { update_user_meta( $uid, 'mxen_satz_ok', current_time( 'Y-m-d' ) ); wp_send_json_success( array( 'ok' => true, 'n' => 10, 'fertig' => 1 ) ); }
	$n = mxen_satz_plus(); wp_send_json_success( array( 'ok' => true, 'n' => $n, 'fertig' => $n >= mxen_satz_ziel() ? 1 : 0, 'ziel' => mxen_satz_ziel() ) );
} );
// Ajax: Satz der Woche setzen (7 Tage) oder loslassen, direkt aus dem Fenster „Mein Satz heute“
add_action( 'wp_ajax_mxdd_wsatz', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxen_wsatz_setzen' ) ) { wp_send_json_error(); } $tg = function_exists( 'mxen_wsatz_tage' ) ? mxen_wsatz_tage() : 7; // so lange, wie die Person es eingestellt hat
	if ( 'aus' === ( $_POST['was'] ?? '' ) ) { delete_user_meta( $uid, 'mxen_wsatz' ); wp_send_json_success( array( 'ok' => true ) ); }
	$satz = trim( sanitize_text_field( wp_unslash( $_POST['satz'] ?? '' ) ) ); if ( ! mxen_wsatz_setzen( $satz, $tg ) ) { wp_send_json_error(); }
	wp_send_json_success( array( 'ok' => true, 't' => mb_substr( $satz, 0, 600 ), 'w' => $tg ) );
} );
// Ajax: Intention für die Nacht setzen (wie das Formular im Nachtlabor)
add_action( 'wp_ajax_mxdd_vorsatz', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxtr_vtypen' ) || ! function_exists( 'mxtr_t' ) ) { wp_send_json_error(); }
	global $wpdb; $tag = mxtr_vorsatz_abend();
	$art = sanitize_key( wp_unslash( $_POST['vart'] ?? '' ) ); if ( ! isset( mxtr_vtypen()[ $art ] ) ) { wp_send_json_error( 'Bitte wähle, wofür die Intention ist.' ); }
	$text = trim( sanitize_text_field( wp_unslash( $_POST['vtext'] ?? '' ) ) ); $text = function_exists( 'mxtr_len' ) ? mxtr_len( $text, 400 ) : mb_substr( $text, 0, 400 ); if ( '' === $text ) { wp_send_json_error( 'Bitte schreib deine Intention auf.' ); }
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'vorsatz' ), array( 'art' => $art, 'text' => $text ), array( 'id' => $id ) ); }
	else { $wpdb->insert( mxtr_t( 'vorsatz' ), array( 'user_id' => $uid, 'tag' => $tag, 'art' => $art, 'text' => $text, 'datum' => current_time( 'mysql' ) ) ); }
	if ( function_exists( 'mxz_t' ) ) {
		$z = mxz_t(); $da = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $z WHERE user_id=%d AND zaehler='einschlafen' AND tag=%s AND art='a' LIMIT 1", $uid, $tag ) );
		if ( ! $da ) { $wpdb->insert( $z, array( 'user_id' => $uid, 'zaehler' => 'einschlafen', 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
	}
	wp_send_json_success( array( 'ok' => true ) );
} );

function mxdd_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>' . <<<'CSS'
.mxdd{max-width:none;margin:0 auto 14px;padding:16px;background:#fff;border:1px solid #e3ddf7;border-radius:18px;color:#14112b;line-height:1.35}.mxdd *{box-sizing:border-box}
.mxdd-bar{display:none!important}.mxdd-top{justify-content:space-between}.mxdd-top{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 8px}.mxdd-top b{font-size:22px;font-weight:800;color:#14112b}.mxdd-n{font-size:14px;font-weight:700;color:#4b2fd0}

.mxdd-bar{display:block;height:8px;border-radius:99px;background:#e0d9f7;overflow:hidden;margin:0 0 12px}.mxdd-bar i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#c9a13b);transition:width .4s}

.mxdd-fertig[hidden]{display:none}
.mxdd-fertig{margin:0 0 4px;padding:12px 16px;border-radius:18px;background:#e8f7ec;color:#17692f;font-weight:800;text-align:center}
.mxdd-tabs{display:flex;gap:6px;margin:0 0 12px;padding:4px;border-radius:16px;background:#ece8fb}.mxdd-tabs button{flex:1;border:0;border-radius:12px;padding:11px 8px;font-size:15px;font-weight:800;background:transparent;color:#4a3c8f;cursor:pointer}.mxdd-tabs button.on{background:#2a1670;color:#f3d27a}.mxdd-rp[hidden],.mxdd[hidden]{display:none}.mxdd-lade{text-align:center;color:#6a6585;padding:24px 0}

.mxdd-ug{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
@media(min-width:640px){.mxdd-ug{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(min-width:960px){.mxdd-ug{grid-template-columns:repeat(4,minmax(0,1fr))}}
.mxdd .mxdd-k .mxdd-hn{position:absolute;top:60px;right:6px;z-index:3;order:9;padding:3px 9px;border-radius:999px;background:rgba(255,255,255,.93);color:#3a2a80;font-style:normal;font-size:11.5px;font-weight:800;line-height:1.3;box-shadow:0 1px 4px rgba(0,0,0,.25);cursor:pointer}
.mxdd .mxdd-k{position:relative;display:flex;flex-direction:column;align-items:stretch;min-width:0;margin:0;padding:0;border:0;overflow:hidden;text-align:left;font-family:inherit;color:#fff;background:#241457;aspect-ratio:1/1.18;border-radius:18px;cursor:pointer;box-shadow:0 2px 8px rgba(36,20,87,.18);-webkit-tap-highlight-color:transparent;text-transform:none;letter-spacing:0}
.mxdd .mxdd-k span.mxdd-sz{padding:10px 12px;font-size:13.5px;font-weight:700;line-height:1.35;text-align:center;overflow:hidden;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:7;align-items:unset}
.mxdd .mxdd-k b{order:1;display:flex;align-items:center;height:54px;padding:6px 10px;background:#241457;color:#fff;font-size:14px;font-weight:800;line-height:1.2;overflow:hidden}
.mxdd .mxdd-k span{order:2;flex:1 1 auto;min-height:0;display:flex;align-items:center;justify-content:center;font-size:42px;line-height:1;background:radial-gradient(circle at 30% 18%,rgba(255,255,255,.3),transparent 58%),linear-gradient(160deg,var(--c),#241457 140%)}
.mxdd .mxdd-k small{order:3;display:block;padding:8px 40px 8px 10px;background:#241457;color:#fff;font-size:12.5px;font-weight:600;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxdd .mxdd-k em{position:absolute;top:61px;left:7px;z-index:1;font-style:normal;font-size:10.5px;font-weight:700;line-height:1;padding:4px 8px;border-radius:99px;background:rgba(20,12,60,.6);color:#fff}
.mxdd .mxdd-k::after{content:"▶";position:absolute;right:7px;bottom:4px;width:26px;height:26px;border-radius:50%;background:#e0b040;color:#241457;font-size:10px;line-height:26px;text-align:center}
.mxdd .mxdd-k[data-art=haken]::after{content:"✓";font-size:14px;font-weight:800}.mxdd .mxdd-k[data-art=plus_pr]::after,.mxdd .mxdd-k[data-art=plus_z]::after{content:"+";font-size:18px;font-weight:800}.mxdd .mxdd-k[data-art=journal]::after{content:"✎";font-size:14px}
.mxdd .mxdd-k.ok{background:#8b88a0;box-shadow:none}.mxdd .mxdd-k.ok b,.mxdd .mxdd-k.ok small{background:#8b88a0;color:#f1f0f6}.mxdd .mxdd-k.ok span{filter:grayscale(1);opacity:.45;background:linear-gradient(160deg,#a9a6bb,#8b88a0)}.mxdd .mxdd-k.ok em{background:rgba(60,56,90,.45)}
.mxdd .mxdd-k.ok::after{content:"✓";width:32px;height:32px;right:6px;bottom:3px;border-radius:50%;background:#1a9a4a;color:#fff;font-size:18px;line-height:32px;font-weight:800;box-shadow:0 0 0 2px #fff}
.mxdd .mxdd-k.jz{box-shadow:0 0 0 3px #e0b040}.mxdd .mxdd-k.dim{opacity:.6}.mxdd .mxdd-k.wait{pointer-events:none;opacity:.7}
.mxsn{margin:12px 0 0}.mxsn [hidden]{display:none!important}.mxsn .mxsn-aus{display:none!important}.mxsn.leer{display:none}
.mxsn-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.mxdd .mxsn-t[hidden]{display:none!important}
.mxdd .mxsn-t{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-width:0;min-height:120px;margin:0;padding:12px 8px;border:2px solid var(--sc);border-radius:18px;background:var(--sp);color:#14112b;font:inherit;text-align:center;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0;-webkit-tap-highlight-color:transparent}
.mxsn-t i{display:flex;align-items:center;justify-content:center;height:44px;font-style:normal;font-size:34px;line-height:1}.mxsn-t b{font-size:16px;font-weight:800;line-height:1.2;color:var(--sc)}.mxsn-t small{min-height:17px;font-size:13px;font-weight:700;line-height:1.3;color:#4a4670}
.mxdd .mxsn-t.breit{grid-column:1/-1}
.mxdd .mxsn-t.ok{border-color:#1a9a4a;background:#e8f7ec}.mxsn-t.ok b,.mxsn-t.ok small{color:#17692f}.mxsn-t.ok i{width:44px;border-radius:50%;background:#1a9a4a;color:#fff;font-size:24px;font-weight:800}
.mxdd .mxsn-t.on{box-shadow:0 0 0 3px var(--sc)}.mxdd .mxsn-t.on.ok{box-shadow:0 0 0 3px #1a9a4a}
.mxsn-p{display:none;border:2px solid var(--sc,#55667f);border-radius:20px;overflow:hidden;background:var(--sp,#f5f5f8)}
.mxsn.auf .mxsn-p{display:block;animation:mxsnr .2s ease-out}.mxsn.auf .mxsn-g{display:none}@keyframes mxsnr{from{transform:translateY(14px);opacity:.4}to{transform:none;opacity:1}}
.mxsn-pk{display:flex;align-items:center;gap:10px;min-height:56px;padding:8px 10px 8px 16px;background:var(--sc,#55667f);color:#fff}.mxsn-pk i{font-style:normal;font-size:22px;line-height:1}.mxsn-pk b{font-size:18px;font-weight:800;line-height:1.2;color:#fff}.mxsn-pk small{margin-left:auto;font-size:13.5px;font-weight:700;color:#fff}
.mxdd .mxsn-x{flex:0 0 auto;width:40px;height:40px;margin:0;padding:0;border:0;border-radius:50%;background:#fff;color:#14112b;font:inherit;font-size:17px;font-weight:700;line-height:1;cursor:pointer;box-shadow:none;text-transform:none}
.mxsn-pb{padding:12px}.mxsn .mxci{margin:0}.mxsn .mxci1-k{display:none}.mxsn .mxci-pn{grid-template-columns:minmax(0,1fr)}.mxsn .mxci-pn .mxci-r.auf{grid-column:auto}
.mxsn-pb .mxsn-kg{margin-top:10px}
.mxsn .mxdd-k{aspect-ratio:1/1.3}.mxsn .mxdd-k b{height:72px;padding:5px 8px;font-size:12.5px;line-height:1.2;overflow-wrap:anywhere}.mxsn .mxdd-k em{top:79px}.mxsn .mxdd-k .mxdd-hn{top:78px}.mxsn .mxdd-k small{padding-right:38px;font-size:12px}.mxsn-pb .mxci-pn:empty+*{margin-top:0}
/* seit 1.1020.1: Kacheln in den Stationen (z. B. Sport, Wecker, Daily-Übungen) als Zeile wie Ernährung und Zyklus statt als große Bild-Karte; Tippen öffnet wie bisher, „Heute nicht“ bleibt */
html body .mxdd .mxsn .mxsn-kg:not(.mxsn-aus){display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:8px!important}html body .mxdd .mxsn .mxsn-kg.mxsn-aus{display:none!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k{display:grid!important;grid-template-columns:40px minmax(0,1fr) auto auto!important;grid-template-areas:"i e h p" "i b h p" "i s h p" "z z z z"!important;align-items:center!important;column-gap:12px!important;row-gap:0!important;aspect-ratio:auto!important;width:100%!important;height:auto!important;min-height:60px!important;padding:9px 12px!important;border-radius:14px!important;background:#efe6d0!important;border:1px solid rgba(184,144,47,.45)!important;box-shadow:none!important;color:#1a1530!important;overflow:visible!important;text-align:left!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k span:not(.mxdd-sz){grid-area:i!important;order:0!important;display:flex!important;align-items:center!important;justify-content:center!important;width:40px!important;height:40px!important;min-height:0!important;border-radius:50%!important;font-size:21px!important;line-height:1!important;background:#fff8e6!important;border:1px solid rgba(184,144,47,.35)!important;filter:none!important;opacity:1!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k b{grid-area:b!important;order:0!important;display:block!important;height:auto!important;padding:0!important;background:transparent!important;color:#1a1530!important;font-size:15.5px!important;font-weight:800!important;line-height:1.25!important;overflow:hidden!important;white-space:nowrap!important;text-overflow:ellipsis!important;overflow-wrap:normal!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k small{grid-area:s!important;order:0!important;display:block!important;padding:0!important;background:transparent!important;color:#5d5878!important;font-size:13px!important;font-weight:600!important;line-height:1.3!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k em{grid-area:e!important;position:static!important;justify-self:start!important;margin:0 0 2px!important;padding:2px 7px!important;font-size:10.5px!important;background:#fff8e6!important;color:#6e5212!important;border:1px solid rgba(184,144,47,.35)!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k span.mxdd-sz{grid-area:z!important;display:block!important;margin:6px 0 0!important;padding:0!important;background:transparent!important;color:#3b3660!important;font-size:13.5px!important;text-align:left!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k .mxdd-hn{grid-area:h!important;position:static!important;align-self:center!important;margin:0!important;padding:5px 10px!important;border:1px solid #d8d2ee!important;box-shadow:none!important;background:#fff!important;color:#5d5878!important;font-size:12px!important;white-space:nowrap!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k::after{grid-area:p!important;position:static!important;align-self:center!important;width:28px!important;height:28px!important;line-height:28px!important;border-radius:50%!important;background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;box-shadow:none!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k.ok{background:#e8f7ec!important;border-color:#7fcf98!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k.ok b{color:#17692f!important}html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k.ok small{color:#2d7a47!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k.ok::after{width:28px!important;height:28px!important;line-height:28px!important;font-size:15px!important;background:#1a9a4a!important;color:#fff!important}
html body .mxdd .mxsn .mxsn-kg .mxdd-k.mxdd-k.jz{box-shadow:0 0 0 2px #dcb04a!important}
@media(min-width:760px){.mxsn{display:grid;grid-template-columns:minmax(0,340px) minmax(0,1fr);gap:14px;align-items:start}.mxsn.auf .mxsn-g{display:grid}.mxdd .mxsn-x{display:none}.mxsn-pk small{margin-right:8px}.mxsn .mxsn-kg{grid-template-columns:repeat(3,minmax(0,1fr))}}
.mxdd-ft{display:flex;flex-wrap:wrap;gap:6px 18px;margin:18px 0 0;font-size:13.5px}.mxdd-ft a{color:#4b2fd0!important;font-weight:700;text-decoration:none!important}
html.mxdd-lock,html.mxdd-lock body{overflow:hidden!important}html.mxdd-lock{overscroll-behavior:none}
.mxdd-sh{position:fixed;inset:0;z-index:2147483000;display:flex;justify-content:center;align-items:stretch;background:rgba(15,11,43,.6)}
.mxdd-sc{position:relative;display:flex;flex-direction:column;width:100%;max-width:820px;height:100%;background:#f5f3fb}
.mxdd-sb{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:8px;padding:calc(env(safe-area-inset-top,0px) + 8px) 10px 8px;background:#f5f3fb;border-bottom:1px solid #e0d9f7}
.mxdd-sb b{text-align:center;font-size:15px;color:#14112b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxdd .mxdd-sb button,.mxdd-sb button{min-height:44px;padding:0 14px;border-radius:999px;border:1.5px solid #cdbfff;background:#fff;color:#4b2fd0;font-family:inherit;font-weight:700;font-size:15px;line-height:1;cursor:pointer;margin:0;text-transform:none;letter-spacing:0}.mxdd-sb button.p{background:#e8f7ec;border-color:#7fcf98;color:#17692f}
.mxdd-sf{position:relative;flex:1;min-height:0;background:#fff}.mxdd-fr{position:absolute;inset:0;width:100%;height:100%;border:0;background:#fff}.mxdd-sl{margin:30px 0;text-align:center;color:#4b2fd0;font-weight:700}
@media(min-width:700px){.mxdd-sh{align-items:center}.mxdd-sc{height:90vh;border-radius:22px;overflow:hidden;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxdd-jm{position:fixed;inset:0;z-index:2147483001;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.6)}
.mxdd-jb{width:100%;max-width:560px;max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;box-sizing:border-box;padding:16px 16px calc(env(safe-area-inset-bottom,0px) + 16px);background:#f5f3fb;border-radius:22px 22px 0 0;color:#14112b}.mxdd-jb b{display:block;margin:0 0 10px;font-size:17px}
.mxdd-jb textarea{display:block;width:100%;min-height:130px;padding:12px;border:1px solid #af8e3f;border-radius:14px;font:inherit;font-size:16px;line-height:1.4;background:#fff;color:#14112b;resize:vertical}
.mxdd-jb label{display:block;margin:10px 0;font-size:14px;color:#4b2fd0}.mxdd-jb label input{margin-right:8px;transform:scale(1.2)}.mxdd-je{margin:0 0 8px;font-size:14px;font-weight:700;color:#b4234a}.mxdd-je[hidden]{display:none}
.mxdd-ja{display:grid;grid-template-columns:1fr 1fr;gap:10px}.mxdd-ja button{min-height:50px;border-radius:999px;border:1px solid #af8e3f;background:#fff;color:#14112b;font-family:inherit;font-weight:800;font-size:16px;line-height:1.2;cursor:pointer}.mxdd-ja button.p{background:linear-gradient(135deg,#7c4dff,#4b2fd0);border-color:transparent;color:#fff}
@media(min-width:700px){.mxdd-jm{align-items:center}.mxdd-jb{border-radius:22px}}
.mxdd-bh{display:flex;align-items:flex-start;gap:12px;margin:0 0 10px}.mxdd-bh>div{flex:1;min-width:0}.mxdd-bh b{display:block;margin:0;font-size:19px;line-height:1.25}.mxdd-bh small{display:block;margin-top:3px;color:#6a6585;font-size:14px}
.mxdd-jb .mxdd-ok{flex:0 0 auto;width:52px;height:52px;border-radius:50%;border:3px solid #cdbfff;background:#fff;color:#7c4dff;font-size:26px;line-height:1;cursor:pointer;padding:0}.mxdd-jb .mxdd-ok:hover{background:#e8f7ec;border-color:#1a9a4a;color:#1a9a4a}
.mxdd-sw{margin:4px 0 0;padding-top:12px;border-top:1px solid #e3dcfa}.mxdd-sw p{margin:0 0 8px;font-size:14px;color:#4a4670}.mxdd-sw button{display:block;width:100%;margin:0 0 8px;padding:11px 12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#2a1670;font:inherit;font-size:14.5px;font-weight:700;text-align:left;cursor:pointer;white-space:normal}.mxdd-sw input{display:block;width:100%;box-sizing:border-box;margin:0 0 8px;padding:12px;border:1px solid #af8e3f;border-radius:14px;font:inherit;font-size:16px}.mxdd-sz10{margin:0 0 12px;font-weight:800;color:#17692f}.mxdd-sz10 button{display:block;width:100%;padding:14px 12px;border:0;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font:inherit;font-size:16px;font-weight:800;cursor:pointer}.mxdd-satz.lang{font-size:17px;line-height:1.45}.mxdd-satz{margin:6px 0 14px;font-size:22px;line-height:1.4;font-weight:700;color:#2a1670}.mxdd-jb select,.mxdd-jb input[type=text]{display:block;width:100%;margin:0 0 10px;padding:12px;border:1px solid #af8e3f;border-radius:14px;font:inherit;font-size:16px;background:#fff;color:#14112b}
.mxdd-info{margin:4px 0 14px;font-size:16px;line-height:1.5;color:#2b2650}.mxdd-zl{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:6px 14px;margin:0 0 10px;padding:14px;border-radius:18px;background:#fff;border:2px solid #e3ddf7}
.mxdd-zl .zn{font-size:34px;font-weight:800;color:#4b2fd0;line-height:1}.mxdd-zl .zn small{font-size:15px;font-weight:700;color:#6a6585;margin-left:6px}.mxdd-zl .zb{grid-column:1/-1;height:9px;border-radius:99px;background:#e0d9f7;overflow:hidden}.mxdd-zl .zb i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#c9a13b);transition:width .35s}
.mxdd-zl .zp{min-width:84px;min-height:56px;border-radius:999px;border:0;background:linear-gradient(135deg,#e0b040,#c9a13b);color:#241457;font-family:inherit;font-weight:800;font-size:22px;line-height:1;cursor:pointer;padding:0 18px}.mxdd-zl .zp:disabled{opacity:.6}.mxdd-zl.puls .zn{animation:mxddp .4s}@keyframes mxddp{50%{transform:scale(1.25)}}
.mxdd-jb .mxdd-ok.on{background:#1a9a4a;border-color:#1a9a4a;color:#fff}
.mxdd-zg{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 10px}.mxdd-zq{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:92px;padding:10px 8px;border-radius:18px;border:2px solid #cdbfff;background:#fff;color:#2a1670;font-family:inherit;font-weight:700;font-size:14px;line-height:1.2;cursor:pointer;text-align:center}.mxdd-zq i{font-style:normal;font-size:28px;line-height:1}.mxdd-zq em{display:none;position:absolute;top:6px;right:8px;font-style:normal;color:#1a9a4a;font-weight:800;font-size:18px}.mxdd-zq.da{background:#e8f7ec;border-color:#7fcf98}.mxdd-zq.da em{display:block}.mxdd-zq:disabled{opacity:.6}
.mxdd-ch{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 10px}.mxdd-ch button{min-height:40px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#2a1670;font-family:inherit;font-weight:700;font-size:15px;line-height:1;cursor:pointer}.mxdd-ch button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}
.mxdd .mxdd-k[data-art=anzeige]{cursor:default}.mxdd .mxdd-k[data-art=anzeige]:not(.ok)::after{display:none}.mxdd-wk{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;margin:8px 0 10px}.mxdd-wk div{background:#f3efff;border-radius:12px;padding:8px 4px}.mxdd-wk b{display:block;font-size:19px}.mxdd-wk small{font-size:12.5px;color:#6a6585}
.mxdd-in{position:absolute;inset:0;overflow:auto;-webkit-overflow-scrolling:touch;padding:12px 12px 40px;background:#f5f3fb}.mxdd-in img{max-width:100%;height:auto}
.mxdd-ao{position:fixed;inset:0;z-index:2147483002;background:#0b0720;overflow-y:auto;-webkit-overflow-scrolling:touch}.mxdd-ai{max-width:560px;margin:0 auto;padding:calc(env(safe-area-inset-top,0px) + 12px) 12px 28px}
.mxdd-ao .mxdd-ax{display:block;margin:0 0 10px auto;min-height:44px;padding:0 18px;border-radius:99px;border:1px solid rgba(255,255,255,.4);background:rgba(255,255,255,.1);color:#fff;font-size:15px;font-weight:700;cursor:pointer}.mxdd-ao .mxdd-al{color:#fff;text-align:center;padding:60px 0;font-size:16px}
CSS . '</style>';
}

function mxdd_js() {
	return '<script>' . <<<'JS'
(function(){var R=document.getElementById("mxdd");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");
var U=R.getAttribute("data-u"),N=R.getAttribute("data-n"),S=R.getAttribute("data-s"),busy=0,SH=null;
 function fd(p){var f=new FormData();for(var k in p){if(p.hasOwnProperty(k))f.append(k,p[k])}return f}
 function post(p,cb){fetch(U,{method:"POST",body:fd(p),credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){cb(j&&j.success?(j.data||{}):null)}).catch(function(){cb(null)})}
 function tiles(){return [].slice.call(R.querySelectorAll(".mxdd-k"))}
 function byId(id){return tiles().filter(function(t){return t.getAttribute("data-id")===id})[0]}
 function sub(t,x){var s=t.querySelector("small");if(s)s.textContent=x}
 function zaehl(){var a=tiles(),o=a.filter(function(t){return t.classList.contains("ok")}).length,n=R.querySelector(".mxdd-n"),b=R.querySelector(".mxdd-bar i"),ze=(window.mxci&&window.mxci.zahlE)||[0,0];
 if(n)n.textContent=(o+ze[0])+" von "+(a.length+ze[1])+" erledigt";if(b)b.style.width=Math.round(100*o/Math.max(a.length,1))+"%";
 var of=Math.max(0,a.length+ze[1]-o-ze[0]);[].forEach.call(document.querySelectorAll("[data-mxtz]"),function(m){m.textContent=of||"✓";m.classList.toggle("ok",!of)});
 R.querySelectorAll(".mxdd-g").forEach(function(g){var l=[].slice.call(g.querySelectorAll(".mxdd-k")),k=l.filter(function(t){return t.classList.contains("ok")}).length,s=g.querySelector("h5 small");if(s)s.textContent=k+" von "+l.length});
 try{document.dispatchEvent(new CustomEvent("mxsn:neu"))}catch(sx){}
 a.forEach(function(t){t.classList.remove("jz")});
 var j=a.filter(function(t){return !t.classList.contains("ok")&&!t.classList.contains("dim")})[0],nx=R.querySelector(".mxdd-next"),al=R.querySelector(".mxdd-fertig");
 if(j){j.classList.add("jz");if(nx){nx.hidden=false;nx.setAttribute("data-id",j.getAttribute("data-id"));nx.querySelector("span").textContent=j.getAttribute("data-ti")}if(al)al.hidden=true}else{if(nx)nx.hidden=true;if(al)al.hidden=!(a.length+ze[1]>0&&o+ze[0]>=a.length+ze[1])}}
 function hnBau(){[].forEach.call(document.querySelectorAll(".mxdd .mxdd-k"),function(t){var h=t.querySelector(".mxdd-hn");if(t.classList.contains("ok")){if(h)t.removeChild(h);return}if(h||!t.getAttribute("data-id"))return;h=document.createElement("i");h.className="mxdd-hn";h.setAttribute("role","button");h.setAttribute("aria-label","Heute nicht");h.textContent="Heute nicht";t.appendChild(h)})}
 document.addEventListener("click",function(e){var h=e.target.closest?e.target.closest(".mxdd-hn"):null;if(!h)return;e.preventDefault();e.stopPropagation();if(e.stopImmediatePropagation)e.stopImmediatePropagation();var t=h.closest(".mxdd-k");if(!t||h.getAttribute("data-w"))return;h.setAttribute("data-w","1");post({action:"mxdd_hn",n:N,i:t.getAttribute("data-id")},function(d){h.removeAttribute("data-w");if(d){fertig(t,1)}})},true);
 setTimeout(hnBau,0);document.addEventListener("click",function(){setTimeout(hnBau,450)});
 function fertig(t,v){if(v&&t.getAttribute("data-offen")==="1"){t.removeAttribute("data-offen");post({action:"mxdd_offen",n:N,i:t.getAttribute("data-id"),v:0},function(){})}t.classList.toggle("ok",!!v);t.setAttribute("data-ok",v?"1":"0");if(v){t.classList.remove("dim");if(t.getAttribute("data-art")==="haken")t.setAttribute("data-man","1")}sub(t,v?"✓ erledigt":(t.getAttribute("data-sub0")||""));zaehl();hnBau()}
 function los(t,f){busy=1;t.classList.add("wait");f(function(){busy=0;t.classList.remove("wait")})}
 function toggle(t){var v=t.classList.contains("ok")?0:1;los(t,function(end){post({action:"mxdd_tk",n:N,i:t.getAttribute("data-id"),v:v},function(d){end();if(d)fertig(t,d.ok)})})}
 function plusPr(t,cb){los(t,function(end){post({action:"mxdd_plus",n:N,i:t.getAttribute("data-id")},function(d){end();if(!d){if(cb)cb(null);return}var b=t.querySelector("b");if(b&&d.t)b.textContent=d.t;if(d.t){t.setAttribute("data-ti",d.t);t.title=d.t}t.setAttribute("data-n",d.n);t.setAttribute("data-sub0","+1 · "+d.n+" von "+d.zg);if(d.ok){fertig(t,1)}else{sub(t,t.getAttribute("data-sub0"));zaehl()}if(cb)cb({n:d.n,g:d.zg,ok:d.ok})})})}
 function plusZ(t,cb){los(t,function(end){var f=new FormData();f.append("mxz_fe","1");f.append("action","mxz_plus");f.append("z",t.getAttribute("data-z"));f.append("_wpnonce",t.getAttribute("data-zn"));f.append("art","a");var w=t.getAttribute("data-zw");if(w)f.append("wert",w);f.append("ajax","1");
 fetch(R.getAttribute("data-az"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success)throw 0;post({action:"mxdl_status",n:N,i:t.getAttribute("data-id")},function(d){end();if(!d){if(cb)cb(null);return}var b=t.querySelector("b");if(b&&d.t){b.textContent=d.t;t.setAttribute("data-ti",d.t);t.title=d.t}var m=/\((\d+) von (\d+)/.exec(d.t||"");if(d.ok){fertig(t,1)}else{zaehl()}if(cb)cb({n:m?+m[1]:(j.data&&j.data.heute),g:m?+m[2]:0,ok:!!d.ok})})}).catch(function(){end();if(cb)cb(null)})})}
 function karte(t){if(document.querySelector(".mxdd-jm"))return;var a=t.getAttribute("data-art"),b=sheetBox(t),info=t.getAttribute("data-info")||"",eg=t.getAttribute("data-tx")||"";b.sm.textContent=a==="haken"?"Abhaken":"Zähler";
 if(eg){var q=document.createElement("p");q.className="mxdd-satz";q.textContent="„"+eg+"“";b.bd.appendChild(q)}
 if(info){var p=document.createElement("p");p.className="mxdd-info";p.textContent=info;b.bd.appendChild(p)}
 var er=document.createElement("p");er.className="mxdd-je";er.hidden=true;er.textContent="Das hat leider nicht geklappt. Bitte noch einmal tippen.";
 if(a!=="plus_z"){b.ok.hidden=false;b.ok.classList.toggle("on",t.classList.contains("ok"));b.ok.onclick=function(){var ok=t.classList.contains("ok");if(ok&&t.getAttribute("data-man")!=="1"&&a==="haken")return;b.ok.disabled=true;post({action:"mxdd_tk",n:N,i:t.getAttribute("data-id"),v:ok?0:1},function(d){b.ok.disabled=false;if(d){fertig(t,d.ok);if(d.ok)b.zu();else b.ok.classList.remove("on")}else er.hidden=false})}}
 if(a!=="haken"){var m=/\((\d+) von (\d+)/.exec(t.getAttribute("data-ti")||""),n=+(t.getAttribute("data-n")||(m?m[1]:0)),g=+(t.getAttribute("data-g")||(m?m[2]:0)),mi=!!t.getAttribute("data-zw");
 var z=document.createElement("div");z.className="mxdd-zl";z.innerHTML='<div class="zn"><span></span><small></small></div><button type="button" class="zp"></button><div class="zb"><i></i></div>';b.bd.appendChild(z);
 var zn=z.querySelector(".zn span"),zg=z.querySelector(".zn small"),zi=z.querySelector(".zb i"),zp=z.querySelector(".zp");zp.textContent=mi?"+5 Min.":"+1";
 var anz=function(){zn.textContent=n;zg.textContent=g?"von "+g+(mi?" Min.":""):"heute";zi.style.width=g?Math.min(100,Math.round(100*n/g))+"%":"0%"};anz();
 zp.onclick=function(){zp.disabled=true;er.hidden=true;(a==="plus_pr"?plusPr:plusZ)(t,function(d){zp.disabled=false;if(!d){er.hidden=false;return}if(d.n!=null)n=+d.n;if(d.g)g=+d.g;anz();z.classList.remove("puls");void z.offsetWidth;z.classList.add("puls");if(d.ok&&mi===false&&g&&n>=g){setTimeout(b.zu,700)}})}}
 b.bd.appendChild(er)}
 function journal(t){if(document.querySelector(".mxdd-jm"))return;var m=document.createElement("div");m.className="mxdd-jm";
 m.innerHTML='<div class="mxdd-jb"><b></b><textarea rows="6" maxlength="5000" placeholder="Dein Journaleintrag für heute …"></textarea><label><input type="checkbox"> Mit dem BaseCamp teilen</label><p class="mxdd-je" hidden>Das hat leider nicht geklappt. Bitte noch einmal tippen.</p><div class="mxdd-ja"><button type="button" data-j="zu">Abbrechen</button><button type="button" class="p" data-j="ok">Speichern</button></div></div>';
 m.querySelector("b").textContent=t.getAttribute("data-ti");document.body.appendChild(m);document.documentElement.classList.add("mxdd-lock");var ta=m.querySelector("textarea");setTimeout(function(){ta.focus()},60);
 function zu(){if(m.parentNode)m.parentNode.removeChild(m);document.documentElement.classList.remove("mxdd-lock")}
 m.addEventListener("click",function(e){if(e.target===m){zu();return}var b=e.target.closest?e.target.closest("[data-j]"):null;if(!b)return;if(b.getAttribute("data-j")==="zu"){zu();return}var tx=ta.value.trim();if(!tx){ta.focus();return}b.disabled=true;
 post({action:"mxdl_journal",n:N,i:t.getAttribute("data-id"),text:tx,geteilt:m.querySelector("input").checked?1:0},function(d){b.disabled=false;if(d){zu();fertig(t,1)}else{m.querySelector(".mxdd-je").hidden=false}})})}
 function sheetBox(t,inner){var m=document.createElement("div");m.className="mxdd-jm";m.innerHTML='<div class="mxdd-jb"><div class="mxdd-bh"><div><b></b><small></small></div><button type="button" class="mxdd-ok" aria-label="Erledigt" hidden>✓</button></div><div class="mxdd-bd"></div><div class="mxdd-ja" style="margin-top:12px"><button type="button" data-j="zu" style="grid-column:1/-1">Schließen</button></div></div>';
 m.querySelector("b").textContent=t.getAttribute("data-ti");document.body.appendChild(m);document.documentElement.classList.add("mxdd-lock");
 var zu=function(){if(m.parentNode)m.parentNode.removeChild(m);document.documentElement.classList.remove("mxdd-lock")};
 m.addEventListener("click",function(e){if(e.target===m||(e.target.closest&&e.target.closest("[data-j=zu]")))zu()});return {m:m,zu:zu,bd:m.querySelector(".mxdd-bd"),ok:m.querySelector(".mxdd-ok"),sm:m.querySelector("small")}}
 function satz(t){if(document.querySelector(".mxdd-jm"))return;var b=sheetBox(t),p=document.createElement("p");p.className="mxdd-satz"+((t.getAttribute("data-tx")||"").length>140?" lang":"");p.textContent="„"+t.getAttribute("data-tx")+"“";b.bd.appendChild(p);b.sm.textContent="Mein tragender Satz";
 var Z=document.createElement("div");Z.className="mxdd-sz10";b.bd.appendChild(Z);
 if(t.classList.contains("ok")){Z.textContent="✓ Heute 10x gesagt"}
 else{var zn=parseInt(t.getAttribute("data-sn")||"0",10)||0,zk=document.createElement("button");zk.type="button";var zt=function(){zk.textContent="+1 gesagt · "+zn+" von 10"};zt();
  zk.onclick=function(){zk.disabled=true;post({action:"mxdd_satz",n:N},function(d){zk.disabled=false;if(!d)return;zn=d.n||zn+1;t.setAttribute("data-sn",String(zn));zt();var sm=t.querySelector("small");if(d.fertig){b.zu();fertig(t,1)}else if(sm)sm.textContent=zn+" von 10"})};Z.appendChild(zk)}
 var W=t.getAttribute("data-w"),tx=t.getAttribute("data-tx")||"",h=document.createElement("div");h.className="mxdd-sw";
 var neu=function(satz,eigen){post({action:"mxdd_wsatz",n:N,satz:satz,eigen:eigen?1:0},function(d){if(d&&d.t){t.setAttribute("data-tx",d.t);t.setAttribute("data-w",String(d.w||7));var sp=t.querySelector("span"),bb=t.querySelector("b");if(sp)sp.textContent="„"+d.t+"“";if(bb)bb.textContent="Mein Satz der Woche";b.zu()}})};
 var kn=function(txt,fn){var k=document.createElement("button");k.type="button";k.textContent=txt;k.onclick=fn;h.appendChild(k);return k};
 var ti=function(x){var e=document.createElement("p");e.textContent=x;h.appendChild(e)};
 if(W){ti("Dein Satz der Woche · noch "+W+(W==="1"?" Tag":" Tage"));kn("Loslassen",function(){post({action:"mxdd_wsatz",n:N,was:"aus"},function(d){if(d){b.zu();location.reload()}})})}
 else{var tl=(tx.match(/[^.!?]+[.!?]+/g)||[tx]).map(function(x){return x.trim()}).filter(function(x){return x.length>2});
  ti("Soll dich dieser Satz eine Woche tragen?");kn(tl.length>1?"Alles 7 Tage behalten":"Für 7 Tage behalten",function(){neu(tx,0)});
  if(tl.length>1){ti("Oder nur einen Teil davon:");tl.slice(0,8).forEach(function(x){kn("„"+x+"“",function(){neu(x,0)})})}}
 ti(W?"Oder wechsle zu einem eigenen Satz:":"Oder dein eigener Satz, der dich gerade trägt:");
 var ei=document.createElement("input");ei.type="text";ei.maxLength=240;ei.placeholder="Mein Satz …";h.appendChild(ei);
 kn("Eigenen Satz für 7 Tage",function(){var v=ei.value.trim();if(!v){ei.focus();return}neu(v,1)});
 b.bd.appendChild(h)}
 function intention(t){if(document.querySelector(".mxdd-jm"))return;var cfg={};try{cfg=JSON.parse(R.getAttribute("data-vf")||"{}")}catch(x){}var b=sheetBox(t);b.sm.textContent="Für heute Nacht";
 var sel=document.createElement("select"),o=document.createElement("option");o.value="";o.textContent="Wofür? Bitte wählen …";sel.appendChild(o);var ar=cfg.arten||{};for(var k in ar){if(ar.hasOwnProperty(k)){var op=document.createElement("option");op.value=k;op.textContent=ar[k];if(k===cfg.art)op.selected=true;sel.appendChild(op)}}
 var tx=document.createElement("input");tx.type="text";tx.maxLength=400;tx.placeholder="Deine Intention in eigenen Worten";tx.value=cfg.text||"";var er=document.createElement("p");er.className="mxdd-je";er.hidden=true;
 var sv=document.createElement("button");sv.type="button";sv.className="mxdd-sv";sv.textContent="Intention gesetzt";sv.style.cssText="display:block;width:100%;min-height:50px;border-radius:999px;border:0;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;font-family:inherit;font-weight:800;font-size:16px;line-height:1.2;cursor:pointer";
 b.bd.appendChild(sel);b.bd.appendChild(tx);b.bd.appendChild(er);b.bd.appendChild(sv);
 sv.onclick=function(){if(!sel.value||!tx.value.trim()){er.textContent=!sel.value?"Bitte wähle, wofür die Intention ist.":"Bitte schreib deine Intention auf.";er.hidden=false;return}sv.disabled=true;
 fetch(U,{method:"POST",body:fd({action:"mxdd_vorsatz",n:N,vart:sel.value,vtext:tx.value.trim()}),credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){sv.disabled=false;if(j&&j.success){cfg.art=sel.value;cfg.text=tx.value.trim();R.setAttribute("data-vf",JSON.stringify(cfg));b.zu();fertig(t,1)}else{er.textContent=(j&&j.data)||"Das hat leider nicht geklappt.";er.hidden=false}}).catch(function(){sv.disabled=false;er.textContent="Das hat leider nicht geklappt.";er.hidden=false})}}
 function zyklus(t){if(document.querySelector(".mxdd-jm"))return;var cfg={};try{cfg=JSON.parse(t.getAttribute("data-zy")||"{}")}catch(x){}var b=sheetBox(t);b.sm.textContent="Heute eintragen";
 if(cfg.ph){var p=document.createElement("p");p.className="mxdd-info";p.style.fontWeight="700";p.textContent=cfg.ph;b.bd.appendChild(p)}
 var g=document.createElement("div");g.className="mxdd-zg";var er=document.createElement("p");er.className="mxdd-je";er.hidden=true;
 (cfg.b||[]).forEach(function(x){var bt=document.createElement("button");bt.type="button";bt.className="mxdd-zq"+(x.da?" da":"");bt.innerHTML='<i></i><span></span><em>✓</em>';bt.querySelector("i").textContent=x.i;bt.querySelector("span").textContent=x.t;
 bt.onclick=function(){bt.disabled=true;er.hidden=true;fetch(U,{method:"POST",body:fd({action:"mxtb_zyk_jetzt",_ajax_nonce:cfg.n,zq:x.k,d:cfg.d}),credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){bt.disabled=false;if(j&&j.success){bt.classList.toggle("da");if(bt.classList.contains("da")){post({action:"mxdd_tk",n:N,i:t.getAttribute("data-id"),v:1},function(d){if(d)fertig(t,1)})}}else{er.textContent=(j&&j.data)||"Das hat leider nicht geklappt.";er.hidden=false}}).catch(function(){bt.disabled=false;er.textContent="Das hat leider nicht geklappt.";er.hidden=false})};g.appendChild(bt)});
 b.bd.appendChild(g);b.bd.appendChild(er);b.ok.hidden=false;b.ok.classList.toggle("on",t.classList.contains("ok"));b.ok.onclick=function(){post({action:"mxdd_tk",n:N,i:t.getAttribute("data-id"),v:1},function(d){if(d){fertig(t,1);b.zu()}})}}
 function eintrag(t){if(document.querySelector(".mxdd-jm"))return;var k=t.getAttribute("data-ek");if(k==="start"){if(window.mxsa)window.mxsa.auf();return} // seit 1.1009.0: die eine Start-Aspekt-Karte (modules/153-start-aspekt.php)
 var b=sheetBox(t),info=t.getAttribute("data-info")||"";b.sm.textContent=k==="wecker"?"Ansehen":"Heute eintragen";
 if(info){var p=document.createElement("p");p.className="mxdd-info";p.textContent=info;b.bd.appendChild(p)}
 if(k==="wecker"){var lb=document.createElement("label");lb.className="mxdd-info";lb.innerHTML='Bett um <input type="time" value="23:00" style="padding:6px 8px;border-radius:10px;border:2px solid #cdbfff;font:inherit;font-size:16px">';var wk=document.createElement("div");wk.className="mxdd-wk";b.bd.appendChild(lb);b.bd.appendChild(wk);var ti=lb.querySelector("input");
 var pz=function(n){return(n<10?"0":"")+n},rw=function(){var v=ti.value.split(":");if(v.length<2){wk.textContent="";return}var m=parseInt(v[0],10)*60+parseInt(v[1],10)+15,h="";[[4.5,"3 Zyklen"],[6,"4 Zyklen"],[7.5,"5 Zyklen"]].forEach(function(x){var u=Math.round(m+x[0]*60)%1440;h+="<div><b>"+pz(Math.floor(u/60))+":"+pz(u%60)+"</b><small>"+x[1]+"</small></div>"});wk.innerHTML=h};ti.oninput=rw;rw();
 var ok=document.createElement("button");ok.type="button";ok.textContent="✓ Gemacht";ok.style.cssText="display:block;width:100%;min-height:50px;border-radius:999px;border:0;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;font-family:inherit;font-weight:800;font-size:16px;line-height:1.2;cursor:pointer";ok.onclick=function(){ok.disabled=true;post({action:"mxdd_tk",n:N,i:t.getAttribute("data-id"),v:1},function(d){ok.disabled=false;if(d){fertig(t,1);b.zu()}})};b.bd.appendChild(ok);return}
 var zl=[],th={};try{zl=JSON.parse(t.getAttribute("data-zl")||"[]");th=JSON.parse(t.getAttribute("data-th")||"{}")}catch(x){}var sel=null,chip=k==="zeichen",ta=document.createElement(chip?"input":"textarea");
 if(k==="beitrag"){sel=document.createElement("select");var o0=document.createElement("option");o0.value="sonst";o0.textContent="In welcher Kategorie?";sel.appendChild(o0);for(var q in th){if(th.hasOwnProperty(q)){var op=document.createElement("option");op.value=q;op.textContent=th[q];sel.appendChild(op)}}
 sel.style.cssText="display:block;width:100%;margin:0 0 10px;padding:12px;border:1px solid #af8e3f;border-radius:14px;font:inherit;font-size:16px;background:#fff;color:#14112b;box-sizing:border-box";b.bd.appendChild(sel)}
 if(chip){ta.type="text";ta.maxLength=200;ta.placeholder="Traumzeichen, z. B. Wasser, Treppe";
 if(zl.length){var ch=document.createElement("div");ch.className="mxdd-ch";zl.forEach(function(n){var c=document.createElement("button");c.type="button";c.textContent=n;c.onclick=function(){ta.value=n;ch.querySelectorAll("button").forEach(function(y){y.classList.toggle("on",y===c)})};ch.appendChild(c)});b.bd.appendChild(ch)}}
 else{ta.rows=5;ta.maxLength=k==="beitrag"?2000:(k==="flux"?200:5000);ta.placeholder=k==="m1"?"Was war gerade? (Stichwort, optional)":(k==="flux"?"Deine Frage an FLUX …":k==="tagebuch"?"Was beschäftigt dich heute? …":(k==="beitrag"?"Dein Beitrag …":"Traum oder Stichwort …"))}
 ta.style.cssText="display:block;width:100%;margin:0 0 10px;padding:12px;border:1px solid #af8e3f;border-radius:14px;font:inherit;font-size:16px;line-height:1.4;background:#fff;color:#14112b;box-sizing:border-box";
 var msg={flux:"Bitte schreib deine Frage an FLUX auf.",zeichen:"Bitte schreib das Traumzeichen auf oder tippe eins an.",tagebuch:"Bitte schreib kurz auf, was dich beschäftigt.",beitrag:"Bitte schreib deinen Beitrag auf."};
 var er=document.createElement("p");er.className="mxdd-je";er.hidden=true;var sv=document.createElement("button");sv.type="button";sv.textContent=k==="m1"?"Gemacht, eintragen":(k==="beitrag"?"Beitrag posten":(k==="flux"?"Frage an FLUX senden":"Eintragen"));sv.style.cssText="display:block;width:100%;min-height:50px;border-radius:999px;border:0;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;font-family:inherit;font-weight:800;font-size:16px;line-height:1.2;cursor:pointer";
 b.bd.appendChild(ta);b.bd.appendChild(er);b.bd.appendChild(sv);var nn=null;if(k==="m2"){nn=document.createElement("button");nn.type="button";nn.textContent="Nichts erinnert";nn.style.cssText="display:block;width:100%;min-height:50px;margin-top:10px;border-radius:999px;border:1px solid #af8e3f;background:#fff;color:#14112b;font-family:inherit;font-weight:800;font-size:16px;line-height:1.2;cursor:pointer";nn.onclick=function(){nn.disabled=true;sv.disabled=true;er.hidden=true;fetch(U,{method:"POST",body:fd({action:"mxdd_eintrag",n:N,k:"m2",nichts:1,text:""}),credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){nn.disabled=false;sv.disabled=false;if(j&&j.success){b.zu();fertig(t,1)}else{er.textContent=(j&&j.data)||"Das hat leider nicht geklappt.";er.hidden=false}}).catch(function(){nn.disabled=false;sv.disabled=false;er.textContent="Das hat leider nicht geklappt.";er.hidden=false});};b.bd.appendChild(nn)}if(!chip)setTimeout(function(){try{ta.focus()}catch(x){}},80);
 sv.onclick=function(){if(k!=="m1"&&!ta.value.trim()){er.textContent=msg[k]||"Bitte schreib kurz auf, was du noch weißt.";er.hidden=false;return}sv.disabled=true;er.hidden=true;var f={action:"mxdd_eintrag",n:N,k:k,text:ta.value.trim()};if(sel)f.thema=sel.value;var sv0=sv.textContent;if(k==="flux")sv.textContent="Wird gesendet …";
 fetch(U,{method:"POST",body:fd(f),credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){sv.disabled=false;sv.textContent=sv0;if(j&&j.success){if(k==="flux"){while(b.bd.firstChild)b.bd.removeChild(b.bd.firstChild);var fo=document.createElement("p");fo.textContent="✓ Deine Frage ist bei FLUX angekommen.";fo.style.cssText="margin:6px 0 6px;padding:14px;border-radius:14px;background:#e8f7ee;border:2px solid #2e9e5b;color:#10301c;font-size:17px;font-weight:800;line-height:1.35";var fi=document.createElement("p");fi.textContent="Sobald sie beantwortet ist, bekommst du eine Mail. Du findest sie auch unter Atlas, Frage an FLUX.";fi.style.cssText="margin:0 0 14px;font-size:14.5px;line-height:1.4;color:#3b3660";var fb=document.createElement("button");fb.type="button";fb.textContent="Fertig";fb.style.cssText=sv.style.cssText;fb.onclick=function(){b.zu()};b.bd.appendChild(fo);b.bd.appendChild(fi);b.bd.appendChild(fb);fertig(t,1);return}b.zu();fertig(t,1);if(k==="m1"||k==="m2"){var m2=tiles().filter(function(y){return y.getAttribute("data-ek")==="m2"})[0];if(m2&&ta.value.trim())fertig(m2,1)}}else{er.textContent=(j&&j.data)||"Das hat leider nicht geklappt.";er.hidden=false}}).catch(function(){sv.disabled=false;sv.textContent=sv0;er.textContent="Das hat leider nicht geklappt. Bitte prüfe deine Verbindung und versuch es noch einmal.";er.hidden=false})}}
 function hypnose(t){if(document.querySelector(".mxdd-ao"))return;var u=t.getAttribute("data-u"),id=t.getAttribute("data-id"),ov=document.createElement("div");ov.className="mxdd-ao";ov.innerHTML='<div class="mxdd-ai"><button type="button" class="mxdd-ax">✕ Schließen</button><div class="mxdd-ab"><p class="mxdd-al">Lädt …</p></div></div>';document.body.appendChild(ov);document.documentElement.classList.add("mxdd-lock");var bx=ov.querySelector(".mxdd-ab");
 var zu=function(){var x=ov.querySelector("#mxe-x");try{if(x)x.click()}catch(e){}if(ov.parentNode)ov.parentNode.removeChild(ov);document.documentElement.classList.remove("mxdd-lock");setTimeout(function(){post({action:"mxdl_status",n:N,i:id},function(d){if(d&&d.ok)fertig(t,1)})},900)};
 ov.addEventListener("click",function(e){if(e.target.closest&&e.target.closest(".mxdd-ax"))zu()});
 post({action:"mxdd_ent",n:N},function(d){if(!d||!d.html){zu();location.href=u;return}bx.innerHTML=d.html;bx.querySelectorAll("script").forEach(function(sc){var c=document.createElement("script");c.text=sc.text;sc.parentNode.replaceChild(c,sc)})})}
 function atem(t){if(document.querySelector(".mxdd-ao"))return;var u=t.getAttribute("data-u"),id=t.getAttribute("data-id"),ov=document.createElement("div"),byp=false;ov.className="mxdd-ao";ov.innerHTML='<div class="mxdd-ai"><button type="button" class="mxdd-ax">✕ Schließen</button><div class="mxdd-ab"><p class="mxdd-al">Lädt …</p></div></div>';document.body.appendChild(ov);document.documentElement.classList.add("mxdd-lock");var b=ov.querySelector(".mxdd-ab");
 var zu=function(){var en=ov.querySelector("#mxat-ende");byp=true;try{if(en&&en.textContent==="Beenden")en.click();if(en)en.click()}catch(x){}byp=false;if(ov.parentNode)ov.parentNode.removeChild(ov);document.documentElement.classList.remove("mxdd-lock");setTimeout(function(){post({action:"mxdl_status",n:N,i:id},function(d){if(d&&d.ok)fertig(t,1)})},900)};
 ov.addEventListener("click",function(e){var x=e.target;if(x.closest&&x.closest(".mxdd-ax")){zu();return}var en=x.closest?x.closest("#mxat-ende"):null;if(en&&!byp&&en.textContent!=="Beenden"){e.stopPropagation();e.preventDefault();zu()}},true);
 post({action:"mxdd_atem",n:N},function(d){if(!d||!d.atem){zu();location.href=u;return}b.innerHTML=d.atem;b.querySelectorAll("script").forEach(function(sc){var c=document.createElement("script");c.text=sc.text;sc.parentNode.replaceChild(c,sc)});
 var ue=t.getAttribute("data-ue");if(ue){var k=b.querySelector('[data-mxat="'+ue+'"]'),bu=b.querySelector("#mxat-buehne");if(k&&bu){var st=b.querySelector("#mxat-start");if(st)st.style.display="none";k.click();if(!bu.classList.contains("an")&&st)st.style.display=""}}})}
 function seite(t){if(SH||busy)return;var u=t.getAttribute("data-u"),id=t.getAttribute("data-id"),ans=t.getAttribute("data-v")==="1";
 los(t,function(end){post({action:"mxdd_seite",n:N,u:u,k:t.getAttribute("data-sk")||""},function(d){end();if(!d||!d.html){seiteR(t);return}
 var sh=document.createElement("div");sh.className="mxdd-sh";sh.setAttribute("role","dialog");sh.setAttribute("aria-modal","true");
 sh.innerHTML='<div class="mxdd-sc"><div class="mxdd-sb"><button type="button" data-s="zu">‹ Zurück</button><b></b><button type="button" class="p" data-s="ok">✓ Fertig</button></div><div class="mxdd-sf"><div class="mxdd-in"></div></div></div>';
 sh.querySelector(".mxdd-sb b").textContent=t.getAttribute("data-ti");if(ans)sh.querySelector("[data-s=ok]").hidden=true;
 var bx=sh.querySelector(".mxdd-in");bx.innerHTML=d.html;SH=sh;document.body.appendChild(sh);document.documentElement.classList.add("mxdd-lock");
 bx.querySelectorAll("script").forEach(function(sc){var c=document.createElement("script");c.text=sc.text;sc.parentNode.replaceChild(c,sc)});
 bx.addEventListener("submit",function(e){var f=e.target;if(e.defaultPrevented||!f||!f.action||!window.FormData)return;e.preventDefault();var fd=new FormData(f),sb=e.submitter;if(sb&&sb.name)fd.append(sb.name,sb.value);var ti=sh.querySelector(".mxdd-sb b"),t0=ti.textContent;ti.textContent="Speichert …";
 window.mxddSQ=(window.mxddSQ||Promise.resolve()).then(function(){return fetch(f.getAttribute("action"),{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){ti.textContent=r.ok?"Gespeichert ✓":"Speichern hat nicht geklappt"}).catch(function(){ti.textContent="Speichern hat nicht geklappt"}).then(function(){setTimeout(function(){ti.textContent=t0},1800)})})});
 function schliesse(){if(sh.parentNode)sh.parentNode.removeChild(sh);SH=null;document.documentElement.classList.remove("mxdd-lock")}
 function zu(){schliesse();post({action:"mxdl_status",n:N,i:id},function(x){if(x&&x.ok)fertig(t,1)})}
 if(ans){post({action:"mxdl_akt",n:N,w:"ansehen",i:id},function(){fertig(t,1)})}
 sh.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-s]"):null;if(e.target===sh){zu();return}if(!b)return;if(b.getAttribute("data-s")==="zu"){zu();return}
 post({action:"mxdd_tk",n:N,i:id,v:1},function(x){if(x){fertig(t,1);schliesse()}})})})})}
 function seiteR(t){if(SH)return;var u=t.getAttribute("data-u"),id=t.getAttribute("data-id"),ans=t.getAttribute("data-v")==="1",done=0,timer=0;
 var sh=document.createElement("div");sh.className="mxdd-sh";sh.setAttribute("role","dialog");sh.setAttribute("aria-modal","true");
 sh.innerHTML='<div class="mxdd-sc"><div class="mxdd-sb"><button type="button" data-s="zu">‹ Zurück</button><b></b><button type="button" class="p" data-s="ok">✓ Fertig</button></div><div class="mxdd-sf"><p class="mxdd-sl">Lädt …</p></div></div>';
 sh.querySelector(".mxdd-sb b").textContent=t.getAttribute("data-ti");if(ans)sh.querySelector("[data-s=ok]").hidden=true;
 var f=document.createElement("iframe");f.className="mxdd-fr";f.title=t.getAttribute("data-ti");f.setAttribute("src",u.replace(/([?&])dl=1/,"$1dl=1")+(u.indexOf("?")>-1?"&":"?")+"dlf=1");
 sh.addEventListener("touchmove",function(e){if(e.target!==f&&e.cancelable)e.preventDefault()},{passive:false}); SH=sh;document.body.appendChild(sh);document.documentElement.classList.add("mxdd-lock");sh.querySelector(".mxdd-sf").appendChild(f);
 function schliesse(){clearTimeout(timer);if(sh.parentNode)sh.parentNode.removeChild(sh);SH=null;document.documentElement.classList.remove("mxdd-lock")}
 function aus(){if(done)return;done=1;clearTimeout(timer);try{navigator.sendBeacon(U,fd({action:"mxdl_akt",n:N,w:ans?"ansehen":"weg",i:id}))}catch(x){}location.href=u}
 function zu(){schliesse();post({action:"mxdl_status",n:N,i:id},function(d){if(d&&d.ok)fertig(t,1)})}
 timer=setTimeout(aus,9000);
 f.addEventListener("load",function(){if(done)return;var b=null;try{b=f.contentDocument&&f.contentDocument.body}catch(x){}
 if(!b||!/mxdt-schlank/.test(b.className)||!/logged-in/.test(b.className)){aus();return}
 clearTimeout(timer);var l=sh.querySelector(".mxdd-sl");if(l&&l.parentNode)l.parentNode.removeChild(l);
 setTimeout(function(){if(done||!SH)return;try{var d2=f.contentDocument;if(!d2||!d2.body||(d2.body.innerText||"").trim().length<20)aus()}catch(x){aus()}},2500);
 if(ans){post({action:"mxdl_akt",n:N,w:"ansehen",i:id},function(){fertig(t,1)})}else{post({action:"mxdl_status",n:N,i:id},function(d){if(d&&d.ok){fertig(t,1);setTimeout(function(){if(SH===sh)schliesse()},700)}})}});
 sh.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-s]"):null;if(e.target===sh){zu();return}if(!b)return;if(b.getAttribute("data-s")==="zu"){zu();return}
 post({action:"mxdd_tk",n:N,i:id,v:1},function(d){if(d){fertig(t,1);schliesse()}})})}
 function oeffne(t){var a=t.getAttribute("data-art");
 if(a==="haken"||a==="plus_pr"||a==="plus_z"){karte(t)}
 else if(a==="journal"){journal(t)}
 else if(a==="satz"){satz(t)}
 else if(a==="zyklus"){zyklus(t)}
 else if(a==="eintrag"){eintrag(t)}
 else if(a==="hypnose"){hypnose(t)}
 else if(a==="anzeige"){return}
 else if(a==="intention"){intention(t)}
 else if(a==="atem"){atem(t)}
 else if(a==="ext"){try{R.dispatchEvent(new CustomEvent("mxdd:ext",{detail:{t:t,ext:t.getAttribute("data-ext")}}))}catch(x){}}
 else{seite(t)}}
 function erledigt(t){if(document.querySelector(".mxdd-jm"))return;var b=sheetBox(t);b.sm.textContent="✓ Erledigt";var bd=b.bd,p=document.createElement("p");p.className="mxdd-info";p.textContent="Das ist für heute als erledigt eingetragen.";bd.appendChild(p);
 var er=document.createElement("p");er.className="mxdd-je";er.hidden=true;er.textContent="Das hat leider nicht geklappt.";
 var re=document.createElement("button");re.type="button";re.textContent="↩ Wieder auf offen setzen";re.style.cssText="display:block;width:100%;min-height:50px;margin:0 0 10px;border-radius:999px;border:0;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;font-family:inherit;font-weight:800;font-size:16px;line-height:1.2;cursor:pointer";
 re.onclick=function(){re.disabled=true;post({action:"mxdd_offen",n:N,i:t.getAttribute("data-id"),v:1},function(d){re.disabled=false;if(!d){er.hidden=false;return}t.classList.remove("ok");t.setAttribute("data-offen","1");t.setAttribute("data-ok","0");sub(t,t.getAttribute("data-sub0")||"");zaehl();b.zu()})};
 var op=document.createElement("button");op.type="button";op.textContent="Trotzdem öffnen";op.style.cssText="display:block;width:100%;min-height:46px;margin:0 0 10px;border-radius:999px;border:1px solid rgba(222,200,146,.6);background:linear-gradient(180deg,#15161c,#08090c);color:#ebd38f;font-family:inherit;font-weight:800;font-size:15px;line-height:1.2;cursor:pointer";
 op.onclick=function(){b.zu();oeffne(t)};bd.appendChild(re);if(t.getAttribute("data-art")!=="anzeige")bd.appendChild(op);bd.appendChild(er)}
R.addEventListener("click",function(e){var n=e.target.closest?e.target.closest(".mxdd-next"):null;if(n&&!n.hidden){var nt=byId(n.getAttribute("data-id"));if(nt)nt.click();return}
 var t=e.target.closest?e.target.closest(".mxdd-k"):null;if(!t||busy)return;var a=t.getAttribute("data-art");if(a==="anzeige")return;if(t.classList.contains("ok")){erledigt(t);return}oeffne(t)});
R.addEventListener("mxdd:stand",function(e){var d=e.detail||{},t=byId(d.id);if(!t)return;var b=t.querySelector("b");if(d.titel){if(b)b.textContent=d.titel;t.setAttribute("data-ti",d.titel);t.title=d.titel}if(d.sub)t.setAttribute("data-sub0",d.sub);
 if(d.ok){if(!t.classList.contains("ok"))fertig(t,1)}else if(!t.classList.contains("ok")){sub(t,t.getAttribute("data-sub0")||"");zaehl()}});
R.addEventListener("mxdd:ok",function(e){(e.detail||[]).forEach(function(id){var t=byId(id);if(t&&!t.classList.contains("ok")&&t.getAttribute("data-offen")!=="1")fertig(t,1)})});
document.addEventListener("mxci:zahl",zaehl);zaehl()})();
JS . '</script>';
}
