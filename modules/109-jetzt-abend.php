<?php
/**
 * Matrixxer Core: „Was ist gerade?“ und Abend-Runde in „Dein Tag“ (Funktionen mxjz_, Oberfläche mxjz-). Test, zuerst nur Administratoren.
 *
 * Zwei Kacheln unter der Morgen-Runde, beide öffnen ein Fenster, alles zum Antippen, gespeichert wird sofort an der richtigen Stelle:
 *   ＋ Was ist gerade?  – tagsüber mit zwei Tipps festhalten: Aspektwechsel (mit „Wann hast du es bemerkt?“), Trigger, Reality Switch, Traumzeichen im Alltag
 *                         (alle → Beobachter), Stimmung jetzt, Notiz ins Tagebuch, Lichtblick (→ Logbuch), Essen (→ Ernährung)
 *   🌙 Abend-Runde      – fünf Schritte, jeder überspringbar: Mein Tag ansehen (Zeitstrahl), Stimmung und Energie abends, Frage des Tages, Lichtblick,
 *                         Intention für die Nacht (→ Nachtlabor)
 *
 * Eigene Daten gibt es fast keine: gespeichert wird über die Bausteine der neuen Ansichten (modules/106-beobachter-neu.php, 107-nachtlabor-neu.php,
 * 108-logbuch-neu.php) und den Zähler Dankbarkeit. Neu ist nur user_meta mxjz_d (an welchem Tag „Mein Tag“ in der Abend-Runde angesehen wurde).
 * Für alle freigegeben. Wieder nur für Admins: Option mxjz_alle auf 0 setzen (die Kacheln stehen in „Dein Tag“, das selbst noch im Test ist).
 */
defined( 'ABSPATH' ) || exit;

function mxjz_ok() {
	if ( ! is_user_logged_in() || ! function_exists( 'mxln_heute' ) || ! function_exists( 'mxln_save_check' ) || ! function_exists( 'mxln_tb_neu' ) || ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtg_daten' ) ) { return false; }
	return current_user_can( 'manage_options' ) || '0' !== (string) get_option( 'mxjz_alle', '1' );
}
// Tagebuch-Zeile nur, wenn „Tagebuch geschrieben“ in Mein Tag angeschaltet ist (standardmäßig aus)
function mxjz_tb_an( $uid ) { if ( ! function_exists( 'mxht_wahl' ) ) { return true; } $w = mxht_wahl( $uid ); return isset( $w['lb_tagebuch'] ) && ! empty( $w['lb_tagebuch'] ); }
function mxjz_schritte() { return array( 'tag' => 'Mein Tag', 'stimmung' => 'Stimmung und Energie', 'frage' => 'Frage des Tages', 'lb' => 'Lichtblick', 'intention' => 'Intention' ); }
function mxjz_gesehen( $uid ) { $m = get_user_meta( $uid, 'mxjz_d', true ); return is_array( $m ) ? $m : array(); }
function mxjz_intention( $uid ) {
	if ( ! function_exists( 'mxtr_t' ) || ! function_exists( 'mxtr_vorsatz_abend' ) ) { return null; }
	global $wpdb; $v = $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) );
	return $v && '' !== trim( (string) $v->text ) ? array( 'art' => (string) $v->art, 'text' => (string) $v->text ) : null;
}
// Welche Schritte der Abend-Runde sind erledigt (auch wenn es an anderer Stelle eingetragen wurde)
function mxjz_ok_aus( $c, $frage, $lb, $int, $gesehen ) {
	$ab = (array) ( $c['abend'] ?? array() );
	return array( 'tag' => (bool) $gesehen, 'stimmung' => ! empty( $ab['st'] ) || ! empty( $ab['en'] ), 'frage' => '' !== trim( (string) ( $frage['a'] ?? '' ) ), 'lb' => count( (array) $lb ) > 0, 'intention' => is_array( $int ) && '' !== trim( (string) ( $int['text'] ?? '' ) ) );
}
function mxjz_stand( $uid ) {
	$h = mxln_heute( $uid ); $tag = (string) $h['tag']; $int = mxjz_intention( $uid ); $ok = mxjz_ok_aus( $h['c'], $h['frage'], $h['lb'], $int, ! empty( mxjz_gesehen( $uid )[ $tag ] ) ); $start = false; $am = '';
	if ( function_exists( 'mxbn_jetzt' ) && function_exists( 'mxbo_alle' ) ) { $j = mxbn_jetzt( $uid ); $start = ! empty( $j['start'] ) || ! empty( $j['e'] ); $l = $j['e'] ? end( $j['e'] ) : $j['start']; $am = is_array( $l ) ? (string) ( $l['w'] ?? '' ) : ''; }
	$tbn = 0; foreach ( (array) ( $h['tb'] ?? array() ) as $en ) { if ( '' === (string) ( $en['q'] ?? '' ) ) { $tbn++; } } $es = null; foreach ( (array) ( $h['bt'] ?? array() ) as $b ) { if ( 'essen' === ( $b['id'] ?? '' ) ) { $es = array( 's' => (string) ( $b['s'] ?? '' ), 'ok' => ! empty( $b['ok'] ) ); } }
	$jn = array( 'm' => 0, 't' => 0, 'a' => 0 ); $bk = function ( $hh ) { return $hh < 11 ? 'm' : ( $hh < 17 ? 't' : 'a' ); }; // Einträge aus „Was ist gerade?“ heute, nach Tageszeit
	if ( function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_tag' ) ) { foreach ( (array) mxbo_alle( $uid ) as $bx ) { if ( is_array( $bx ) && mxbo_tag( (int) ( $bx['ts'] ?? 0 ) ) === $tag ) { $jn[ $bk( (int) wp_date( 'G', (int) $bx['ts'] ) ) ]++; } } }
	foreach ( (array) ( mxtb_eintraege()[ $tag ]['trig'] ?? array() ) as $tr ) { if ( is_array( $tr ) ) { $jn[ preg_match( '/^(\d{1,2}):/', (string) ( $tr['z'] ?? '' ), $mm ) ? $bk( (int) $mm[1] ) : $bk( (int) current_time( 'G' ) ) ]++; } }
	$sn = false; $ml = array(); $su = array( 'morgen' => 0, 'mittag' => 0, 'abend' => 0 ); $fx = (array) ( mxtb_eintraege()[ $tag ]['f'] ?? array() );
	if ( function_exists( 'mxtb_ein' ) && mxtb_ein( 'ernaehrung' ) ) { // Was heute zu Frühstück (0), Mittag (1) und Abendbrot (2) eingetragen ist
		foreach ( (array) ( $fx['ern_m'] ?? array() ) as $z ) {
			if ( ! is_array( $z ) ) { continue; } $mk = (int) ( $z['k'] ?? -1 ); if ( 3 === $mk ) { $sn = true; continue; } if ( $mk < 0 || $mk > 2 ) { continue; }
			$ns = array(); foreach ( (array) ( $z['it'] ?? array() ) as $li ) { if ( is_array( $li ) && ! empty( $li['n'] ) ) { $ns[] = (string) $li['n']; } }
			if ( ! $ns && '' !== trim( (string) ( $z['tx'] ?? '' ) ) ) { $ns[] = trim( (string) $z['tx'] ); }
			if ( $ns ) { $ml[ $mk ] = array_merge( (array) ( $ml[ $mk ] ?? array() ), $ns ); }
		}
		foreach ( $ml as $mk => $ns ) { $ml[ $mk ] = mb_substr( implode( ', ', array_slice( $ns, 0, 4 ) ), 0, 70 ); }
	}
	if ( function_exists( 'mxtb_ein' ) && mxtb_ein( 'mittel' ) && function_exists( 'mxtb_mittel_heim' ) ) { foreach ( (array) ( $fx['mi_z'] ?? array() ) as $zk => $l ) { $sl = mxtb_mittel_heim( (string) $zk ); if ( isset( $su[ $sl ] ) ) { $su[ $sl ] += count( (array) $l ); } } }
	return array( 'tag' => $tag, 'ml' => (object) $ml, 'sn' => $sn, 'jn' => $jn, 'nm' => (object) ( ( is_array( $nm0 = get_user_meta( $uid, 'mxjz_nm', true ) ) && isset( $nm0[ $tag ] ) && is_array( $nm0[ $tag ] ) ) ? $nm0[ $tag ] : array() ), 'su' => $su, 'slot' => $h['slot'], 'c' => $h['c'], 'frage' => $h['frage'], 'lb' => $h['lb'], 'zs' => $h['zs'], 'int' => $int, 'ok' => $ok, 'n' => count( array_filter( $ok ) ), 'start' => $start, 'am' => $am, 'tbn' => $tbn, 'essen' => $es );
}
function mxjz_ok_ids( $uid ) {
	if ( function_exists( 'mxmr_ok_ids' ) ) { return mxmr_ok_ids( $uid ); }
	if ( ! function_exists( 'mxht_items' ) || ! function_exists( 'mxdl_id' ) ) { return array(); }
	$o = array(); foreach ( (array) mxht_items( $uid ) as $x ) { if ( ! empty( $x['ok'] ) && empty( $x['man'] ) ) { $o[] = mxdl_id( $x ); } } return array_values( array_unique( $o ) );
}
add_action( 'wp_ajax_mxjz', function () {
	check_ajax_referer( 'mxjz', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxjz_ok() ) { wp_send_json_error( 'Das ist gerade nicht verfügbar.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $tag = mxln_tag(); $f = '';
	if ( 'stand' === $o ) { $f = ''; }
	elseif ( 'lbneu' === $o ) { $t = mxln_len( trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( $_POST['tx'] ?? '' ) ) ) ), 200 ); if ( '' === $t ) { $f = 'Bitte schreib zuerst etwas.'; } elseif ( ! mxln_lb_neu( $uid, $tag, $t ) ) { $f = 'Für heute sind es genug Einträge.'; } }
	elseif ( 'gesehen' === $o ) { $m = mxjz_gesehen( $uid ); $m[ $tag ] = 1; krsort( $m ); update_user_meta( $uid, 'mxjz_d', array_slice( $m, 0, 60, true ) ); }
	elseif ( 'check' === $o ) { $f = mxln_save_check( $uid, $tag ); }
	elseif ( 'frage' === $o ) { $f = mxln_save_frage( $uid, $tag, mxln_text( 'tx', 5000 ) ); }
	elseif ( 'tb' === $o ) {
		$tx = mxln_text( 'tx', 20000 ); if ( 0 === strpos( $tx, '❓' ) ) { $tx = ltrim( substr( $tx, strlen( '❓' ) ) ); }
		if ( '' === $tx ) { $f = 'Bitte schreib zuerst etwas.'; } elseif ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { $f = 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.'; } elseif ( '' === mxln_tb_neu( $tag, $tx ) ) { $f = 'Für heute sind es genug Einträge.'; }
	} elseif ( 'int' === $o ) { $f = function_exists( 'mxnn_save_intention' ) ? mxnn_save_intention( $uid ) : ( function_exists( 'mxmr_save_intention' ) ? mxmr_save_intention( $uid ) : 'Die Intention lässt sich gerade nicht eintragen.' ); }
	elseif ( 'trig' === $o ) {
		if ( ! function_exists( 'mxbo_t_speichern' ) || ! function_exists( 'mxbo_t_ok' ) || ! mxbo_t_ok() ) { wp_send_json_error( 'Der Trigger lässt sich gerade nicht eintragen.' ); }
		$was = mxln_len( trim( sanitize_text_field( wp_unslash( $_POST['was'] ?? '' ) ) ), 600 ); $asp = mxln_len( trim( sanitize_text_field( wp_unslash( $_POST['asp'] ?? '' ) ) ), 200 ); $st = (int) ( $_POST['st'] ?? 0 );
		if ( '' === $was ) { $f = 'Bitte schreib kurz auf, was dich getriggert hat.'; } else { $r = mxbo_t_speichern( $uid, $tag, wp_date( 'H:i' ), $was, '', '', '', $asp, $st >= 1 && $st <= 5 ? (string) $st : '', '' ); if ( empty( $r[0] ) ) { $f = (string) ( $r[1] ?? 'Das hat nicht geklappt.' ); } }
	} elseif ( 'nm' === $o ) { // „Nichts gegessen“ je Mahlzeit ein- und ausschalten
		$mk = (int) ( $_POST['k'] ?? -1 ); if ( $mk < 0 || ( $mk > 2 && ( $mk < 10 || $mk > 12 ) ) ) { wp_send_json_error(); }
		$m = get_user_meta( $uid, 'mxjz_nm', true ); $m = is_array( $m ) ? $m : array(); $t = isset( $m[ $tag ] ) && is_array( $m[ $tag ] ) ? $m[ $tag ] : array();
		if ( ! empty( $t[ $mk ] ) ) { unset( $t[ $mk ] ); } else { $t[ $mk ] = 1; }
		if ( $t ) { $m[ $tag ] = $t; } else { unset( $m[ $tag ] ); } krsort( $m ); update_user_meta( $uid, 'mxjz_nm', array_slice( $m, 0, 30, true ) );
	} elseif ( 'satz' === $o ) { // tragenden Satz einmal gesagt (10× am Tag)
		if ( ! function_exists( 'mxen_satz_plus' ) ) { wp_send_json_error(); } mxen_satz_plus();
	} elseif ( 'zyk' === $o ) { // Zyklus-Eintrag aus dem Check-in: die Kachel „Zyklus eingetragen“ in Dein Tag selbst abhaken
		if ( function_exists( 'mxht_items' ) && function_exists( 'mxht_manuell' ) ) { foreach ( (array) mxht_items( $uid ) as $it ) { if ( 'lb_zyklus' === (string) ( $it['sid'] ?? '' ) ) { mxht_manuell( $uid, (string) ( $it['key'] ?? '' ), true ); break; } } }
	} else { wp_send_json_error(); }
	if ( '' !== (string) $f ) { wp_send_json_error( (string) $f ); }
	if ( function_exists( 'mxcb_pruefe' ) && 'stand' !== $o ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( array( 'stand' => mxjz_stand( $uid ), 'ok' => mxjz_ok_ids( $uid ), 'sz' => mxjz_sz( $uid ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche: zwei Kacheln oben in „Dein Tag“, die Fenster baut das Skript
// ---------------------------------------------------------------------------
function mxjz_cfg( $uid, $st ) {
	$sm = array(); foreach ( mxln_stimmungen() as $n => $x ) { $sm[] = array( (int) $n, $x[0], $x[1] ); } list( $gft, $gfr ) = mxln_gefuehle( mxtb_eintraege() ); $vt = array(); if ( function_exists( 'mxtr_vtypen' ) ) { foreach ( mxtr_vtypen() as $k => $l ) { $vt[] = array( (string) $k, (string) $l ); } }
	$bn = function_exists( 'mxbn_ok' ) && mxbn_ok() && function_exists( 'mxbn_aspekte' ); $top = array(); $rest = array(); if ( $bn ) { list( $top, $rest ) = mxbn_aspekte( $uid ); }
	$sl = array(); foreach ( mxln_slots() as $k => $x ) { $sl[ $k ] = $x[1] . ' ' . $x[0]; }
	return array( 'jt' => mxjz_jt( $uid ) ? 1 : 0, 'jtl' => mxjz_jt_namen( $uid ), 'sz' => mxjz_sz( $uid ), 'su' => function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'heute', 's' => 'satz' ) ) : '', 'n' => wp_create_nonce( 'mxjz' ), 'u' => admin_url( 'admin-ajax.php' ), 'zp' => admin_url( 'admin-post.php' ), 'zn' => wp_create_nonce( 'mxz_plus' ), 'bn' => $bn ? wp_create_nonce( 'mxbn' ) : '', 'stand' => $st, 'sm' => $sm, 'sl' => $sl, 'gft' => $gft, 'gfr' => $gfr, 'gfg' => function_exists( 'mxln_gf_gruppen' ) ? mxln_gf_gruppen( array_merge( (array) $gft, (array) $gfr ) ) : array(),
		'top' => $top, 'rest' => $rest, 'int' => function_exists( 'mxha_int_js' ) ? mxha_int_js() : array(), 'lu' => $bn && function_exists( 'mxbn_luecken' ) ? mxbn_luecken() : array(), 'arten' => function_exists( 'mxbn_rs_arten' ) ? mxbn_rs_arten() : array(), 'sprj' => function_exists( 'mxbo_sprung_arten_je' ) ? mxbo_sprung_arten_je() : array(), 'spr' => function_exists( 'mxbo_sprung_arten' ) ? array_values( (array) mxbo_sprung_arten() ) : array(),
		'trig' => function_exists( 'mxbo_t_speichern' ) ? 1 : 0, 'lbok' => function_exists( 'mxln_lb_an' ) && mxln_lb_an( $uid ) ? 1 : 0, 'vt' => $vt, 'sae' => function_exists( 'mxnn_saetze' ) ? mxnn_saetze() : ( function_exists( 'mxmr_saetze' ) ? mxmr_saetze() : array() ),
		'zul' => function_exists( 'mxmr_intention_zuletzt' ) ? mxmr_intention_zuletzt( $uid ) : array(), 'intok' => function_exists( 'mxnn_save_intention' ) || function_exists( 'mxmr_save_intention' ) ? 1 : 0,
		'essen' => function_exists( 'mxtb_ein' ) && function_exists( 'mxtb_url' ) && ( mxtb_ein( 'ernaehrung' ) || mxtb_ein( 'mittel' ) ) ? mxtb_url( array( 'p' => 'essen' ) ) : '', 'ern' => function_exists( 'mxtb_ein' ) && mxtb_ein( 'ernaehrung' ) ? 1 : 0, 'mit' => function_exists( 'mxtb_ein' ) && mxtb_ein( 'mittel' ) ? 1 : 0,
		'essenu' => function_exists( 'mxln_url' ) ? array( 'm0' => mxln_url( array( 'p' => 'essen', 'mz' => 0 ) ), 'm1' => mxln_url( array( 'p' => 'essen', 'mz' => 1 ) ), 'm2' => mxln_url( array( 'p' => 'essen', 'mz' => 2 ) ), 'm3' => mxln_url( array( 'p' => 'essen', 'mz' => 'sn' ) ), 's' => mxln_url( array( 'p' => 'essen', 'mz' => 's' ) ) ) : array(),
		'zy' => function_exists( 'mxdd_zyklus_daten' ) && function_exists( 'mxtb_ein' ) && mxtb_ein( 'zyklus' ) ? mxdd_zyklus_daten() : null, 'tbs' => mxjz_tb_an( $uid ) ? 1 : 0, 'stz' => function_exists( 'mxtb_sz' ) ? mxtb_sz() : 'beide', 'gfoff' => function_exists( 'mxtb_nz' ) && mxtb_nz( 'gf' ) ? 1 : 0, 'zl' => function_exists( 'mxci_zeilen' ) ? mxci_zeilen( $uid ) : null, 'schritte' => mxjz_schritte() );
}
// „Was ist gerade?“ steht im Check-in nur, wenn in „Mein Tag“ mindestens einer dieser Punkte angeschaltet ist: Aspektwechsel, Trigger, Reality Switch
// Mein tragender Satz im Check-in: nur wenn „Mein tragender Satz des Tages“ in Mein Tag angeschaltet ist
function mxjz_sz( $uid ) {
	if ( ! function_exists( 'mxen_satz_eigen' ) ) { return null; }
	if ( function_exists( 'mxht_items_roh' ) && function_exists( 'mxht_wahl' ) && function_exists( 'mxht_sichtbar' ) ) { $w = mxht_wahl( $uid ); $an = false; foreach ( mxht_items_roh( $uid ) as $x ) { if ( 'g_satz' === (string) ( $x['sid'] ?? '' ) && mxht_sichtbar( $x, $w ) ) { $an = true; } } if ( ! $an ) { return null; } }
	$t = (string) mxen_satz_eigen(); if ( '' === $t ) { return null; }
	return array( 't' => $t, 'n' => function_exists( 'mxen_satz_n' ) ? mxen_satz_n() : 0, 'z' => function_exists( 'mxen_satz_ziel' ) ? mxen_satz_ziel() : 10 );
}
function mxjz_jt( $uid ) {
	if ( ! function_exists( 'mxht_items_roh' ) || ! function_exists( 'mxht_wahl' ) || ! function_exists( 'mxht_sichtbar' ) ) { return true; }
	$w = mxht_wahl( $uid );
	foreach ( mxht_items_roh( $uid ) as $x ) { if ( in_array( (string) ( $x['sid'] ?? '' ), array( 'as_wechsel', 'as_trigger', 'rl_wechsel' ), true ) && mxht_sichtbar( $x, $w ) ) { return true; } }
	return false;
}
// Seit 1.1020.5: Namen der eingeschalteten Punkte in der Zeile „Was ist gerade?“ (Aspektwechsel, Trigger, Reality Switch, dazu immer Traumzeichen), damit man sieht, was darin steckt
function mxjz_jt_namen( $uid ) {
	$o = array(); $nm = array( 'as_wechsel' => 'Aspektwechsel', 'as_trigger' => 'Trigger', 'rl_wechsel' => 'Reality Switch' );
	if ( function_exists( 'mxht_items_roh' ) && function_exists( 'mxht_wahl' ) && function_exists( 'mxht_sichtbar' ) ) { $w = mxht_wahl( $uid ); foreach ( mxht_items_roh( $uid ) as $x ) { $sid = (string) ( $x['sid'] ?? '' ); if ( isset( $nm[ $sid ] ) && mxht_sichtbar( $x, $w ) ) { $o[ $sid ] = $nm[ $sid ]; } } }
	$o = array_values( array_intersect_key( $nm, $o ) ); if ( ! $o ) { $o = array_values( $nm ); } $o[] = 'Traumzeichen';
	return implode( ', ', $o );
}
function mxjz_banner_html( $uid ) {
	if ( function_exists( 'mxci_aktiv' ) && mxci_aktiv() ) { return mxjz_css() . '<div id="mxjz" data-inl="1" data-c="' . esc_attr( wp_json_encode( mxjz_cfg( $uid, mxjz_stand( $uid ) ) ) ) . '"></div>' . mxjz_js(); } // Check-in: Tag und Abend stehen als Zeilen (modules/111-checkin.php)
	$st = mxjz_stand( $uid ); $von = count( mxjz_schritte() ); $n = (int) $st['n']; $ok = $n >= $von; $dots = ''; foreach ( array_keys( mxjz_schritte() ) as $k ) { $dots .= '<i' . ( ! empty( $st['ok'][ $k ] ) ? ' class="on"' : '' ) . '></i>'; }
	return mxjz_css() . '<div id="mxjz" data-c="' . esc_attr( wp_json_encode( mxjz_cfg( $uid, $st ) ) ) . '"><div class="mxjz-r">'
		. '<button type="button" class="mxjz-k mxjz-plus"><span class="mxjz-ki" aria-hidden="true">＋</span><span class="mxjz-kt"><b>Was ist gerade?</b><small>festhalten</small></span></button>'
		. '<button type="button" class="mxjz-k mxjz-abend' . ( $ok ? ' ok' : '' ) . '"><span class="mxjz-ki" aria-hidden="true">🌙</span><span class="mxjz-kt"><b>Abend-Runde</b><small><em>' . ( $ok ? '✓ erledigt' : $n . ' von ' . $von ) . '</em><span class="mxjz-bp">' . $dots . '</span></small></span></button>'
		. '</div></div>' . mxjz_js();
}
add_filter( 'mxdd_oben', function ( $h, $uid = 0 ) { return mxjz_ok() && $uid ? $h . mxjz_banner_html( (int) $uid ) : $h; }, 20, 2 );

// Knöpfe und Links dieser Ansicht (für den Hover-Schutz, modules/110-hover-schutz.php)
function mxjz_klicks() { return array( 'mxjz-abend', 'mxjz-ak', 'mxjz-akm', 'mxjz-chip', 'mxjz-fc', 'mxjz-gh', 'mxjz-k', 'mxjz-mehr', 'mxjz-mk', 'mxjz-opt', 'mxjz-plus', 'mxjz-pr', 'mxjz-x', 'mxjz-zq' ); }
function mxjz_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$css = <<<'CSS'
#mxjz{margin:8px 0 4px}.mxjz-r{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.mxdd .mxjz-k,.mxjz-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;width:100%;min-height:96px;margin:0;padding:12px 8px;border:1.5px solid #cdbfff;border-radius:18px;background:#fff;color:#14112b;font:inherit;text-align:center;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0;-webkit-tap-highlight-color:transparent}
.mxjz-ki{display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:22px;font-weight:800;line-height:1}.mxjz-abend .mxjz-ki{background:#2a1670;font-size:19px}
.mxjz-kt{min-width:0;max-width:100%}.mxjz-kt b{display:block;font-size:15px;font-weight:800;line-height:1.2;color:#14112b;white-space:nowrap}.mxjz-kt small{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:3px;font-size:12px;font-weight:700;color:#6a6585;white-space:nowrap;overflow:hidden}
.mxjz-kt em{font-style:normal;color:#4b2fd0}.mxjz-bp{display:flex;gap:3px}.mxjz-bp i{display:block;width:7px;height:7px;border-radius:50%;background:#dcd6f3}.mxjz-bp i.on{background:#e0b040}
.mxdd .mxjz-k.ok,.mxjz-k.ok{background:#e8f7ec;border-color:#7fcf98}.mxjz-k.ok .mxjz-ki{background:#1a9a4a}.mxjz-k.ok em{color:#17692f}.mxjz-k.ok .mxjz-bp i.on{background:#1a9a4a}
html.mxjz-lock,html.mxjz-lock body{overflow:hidden!important}
.mxjz-sh{position:fixed;inset:0;z-index:2147483003;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62);font-size:16px;line-height:1.4;color:#14112b}.mxjz-sh *{box-sizing:border-box}.mxjz-sh [hidden]{display:none!important}
.mxjz-sh button{font-family:inherit;text-transform:none;letter-spacing:0;line-height:1.2;margin:0;box-shadow:none;-webkit-tap-highlight-color:transparent}
.mxjz-sc{position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:94%;min-height:60%;background:#f5f3fb;border-radius:22px 22px 0 0}
@media(min-width:700px){.mxjz-sh{align-items:center}.mxjz-sc{border-radius:22px;max-height:90vh;min-height:0;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxjz-sk{display:grid;grid-template-columns:44px minmax(0,1fr) 44px;align-items:center;gap:8px;padding:12px 12px 8px}.mxjz-sk b{display:block;font-size:18px;font-weight:800;line-height:1.25;text-align:center}.mxjz-sk small{display:block;margin-top:1px;font-size:12.5px;font-weight:700;color:#6a6585;text-align:center}
.mxjz-sh .mxjz-x{width:44px;height:44px;padding:0;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:18px;font-weight:700;cursor:pointer}
.mxjz-dots{display:flex;justify-content:center;gap:6px;padding:0 0 8px}.mxjz-dots i{display:block;width:26px;height:6px;border-radius:99px;background:#dcd6f3}.mxjz-dots i.on{background:#e0b040}.mxjz-dots i.da{background:#7c4dff}
.mxjz-sb{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:4px 18px 14px}
.mxjz-sf{display:grid;grid-template-columns:1fr 1.5fr;gap:10px;padding:10px 16px calc(env(safe-area-inset-bottom,0px) + 14px);border-top:1px solid #e0d9f7}.mxjz-sf.ein{grid-template-columns:1fr}.mxjz-sf:empty{display:none}
.mxjz-ok{margin:0 0 10px;padding:9px 12px;border-radius:12px;background:#e8f7ec;font-size:14.5px;font-weight:800;color:#17692f;text-align:center}
.mxjz-m{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.mxjz-sh .mxjz-mk{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:92px;padding:10px 6px;border-radius:18px;border:1.5px solid #e3ddf7;background:#fff;color:#14112b!important;text-align:center;text-decoration:none!important;cursor:pointer}
.mxjz-sh .mxjz-mk{line-height:1.2}.mxjz-mk i{display:block;font-style:normal;font-size:28px;line-height:1.15;height:34px}.mxjz-mk b{font-size:15px;font-weight:800}.mxjz-mk small{font-size:12px;font-weight:700;color:#6a6585}
.mxjz-frage{margin:0 0 10px;font-size:17px;font-weight:800;line-height:1.3;color:#14112b}.mxjz-frage small{display:block;margin-top:3px;font-size:13.5px;font-weight:600;color:#6a6585}
.mxjz-lb{margin:14px 0 8px;font-size:13.5px;font-weight:800;color:#6a6585}.mxjz-sb>.mxjz-lb:first-child{margin-top:4px}
.mxjz-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 6px}
.mxjz-sh .mxjz-ak{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0;padding:0;border:0;background:transparent;color:#14112b;cursor:pointer}
.mxjz-ak i{display:flex;align-items:center;justify-content:center;width:60px;height:60px;border-radius:50%;border:2px solid #cdbfff;background:#fff;font-style:normal;font-size:26px;font-weight:800;line-height:1;color:#4b2fd0}
.mxjz-ak span{display:block;max-width:100%;font-size:12px;font-weight:700;line-height:1.2;text-align:center;overflow-wrap:break-word}.mxjz-ak small{display:block;max-width:100%;margin-top:-2px;font-size:10.5px;font-weight:400;line-height:1.2;text-align:center;opacity:.72;overflow-wrap:break-word}.mxjz-ak.int i{border-color:#d9b95f;box-shadow:0 0 0 2px rgba(217,185,95,.35)}.mxjz-ak.int.on i{background:#d9b95f;border-color:#d9b95f;color:#1a1405}.mxjz-ish{margin:0 0 10px;font-size:12.5px;line-height:1.4;opacity:.85}.mxjz-ak.on i{border-color:#7c4dff;background:#7c4dff;color:#fff}.mxjz-ak.beob i{border-color:#1a9a4a;background:#e3f6ea}.mxjz-akm i{border-style:dashed;color:#6a6585}
.mxjz-alle{margin:14px 0 0;padding:12px;border-radius:16px;background:#fff;border:1px solid #e3ddf7}
.mxjz-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxjz-sh .mxjz-chip{min-height:42px;padding:0 14px;border-radius:999px;border:2px solid #d9c290;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}.mxjz-sh .mxjz-chip.on{background:linear-gradient(135deg,#f6dc8c,#dcb04a);border-color:#b8902f;color:#2a1c00}.mxjz-sh .mxjz-mehr{border-style:dashed;color:#6a6585}
.mxjz-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxjz-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.mxjz-sh .mxjz-opt{min-height:52px;padding:6px 8px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}.mxjz-sh .mxjz-opt.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxjz-sh .mxjz-opt.li{text-align:left;padding:10px 14px}
.mxjz-f5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}
.mxjz-sh .mxjz-fc{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;width:100%;min-height:62px;padding:4px 2px;border-radius:16px;border:2px solid #cdbfff;background:#fff;color:#14112b;cursor:pointer}
.mxjz-fc i{font-style:normal;font-size:26px;line-height:1}.mxjz-fc span{font-size:11.5px;font-weight:700;color:#6a6585}.mxjz-fc.z i{font-size:20px;font-weight:800;color:#4b2fd0}.mxjz-sh .mxjz-fc.on{border-color:#7c4dff;background:#7c4dff}.mxjz-fc.on span,.mxjz-fc.on.z i{color:#fff}
.mxjz-f5l{display:flex;justify-content:space-between;margin:5px 2px 0;font-size:11.5px;color:#6a6585}
.mxjz-sh .mxjz-sel{display:block;width:100%;min-height:46px;margin:8px 0 0;padding:0 12px;border:2px solid #cdbfff;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px}
.mxjz-sh .mxjz-in,.mxjz-sh .mxjz-ta{display:block;width:100%;max-width:none;margin:0;padding:12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4;box-shadow:none}
.mxjz-sh .mxjz-in{min-height:46px;padding:0 12px}.mxjz-sh .mxjz-ta{min-height:120px;resize:vertical}.mxjz-sh .mxjz-in:focus,.mxjz-sh .mxjz-ta:focus{outline:0;border-color:#7c4dff}
.mxjz-ez{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px}
.mxjz-sh .mxjz-pr{min-height:50px;padding:0 16px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:15.5px;font-weight:800;cursor:pointer}.mxjz-sh .mxjz-pr:disabled{opacity:.6}
.mxjz-sh .mxjz-gh{min-height:50px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:15px;font-weight:800;cursor:pointer}
.mxjz-je{margin:8px 0 0;font-size:14px;font-weight:700;color:#b4234a}.mxjz-info{margin:0 0 8px;font-size:14.5px;color:#3b3660}
.mxjz-zs{position:relative;display:grid}.mxjz-zi{display:grid;grid-template-columns:50px 34px minmax(0,1fr);align-items:start;gap:8px;padding:7px 0}
.mxjz-zi time{padding-top:8px;font-size:12px;font-weight:700;color:#6a6585;text-align:right}.mxjz-zi i{position:relative;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#fff;border:1px solid #e3ddf7;font-style:normal;font-size:17px;z-index:1}
.mxjz-zi b{display:block;font-size:12.5px;font-weight:800;color:#4b2fd0}.mxjz-zi span span{display:block;font-size:14.5px;line-height:1.35;overflow-wrap:break-word}.mxjz-zs:before{content:"";position:absolute;left:74px;top:14px;bottom:14px;width:2px;background:#e3ddf7}
.mxjz-lbl{display:grid;gap:6px;margin:10px 0 0}.mxjz-lbl p{margin:0;padding:9px 12px;border-radius:12px;background:#fbf4dc;font-size:14.5px;color:#4a3800}

.mxjz-vi{padding:16px;border-radius:16px;background:linear-gradient(135deg,#241457,#3a22a0);color:#fff}.mxjz-vi small{display:block;font-size:12.5px;font-weight:700;color:#f3d27a}.mxjz-vi b{display:block;margin:3px 0 0;font-size:17px;font-weight:800;line-height:1.3;color:#fff}
.mxjz-end{padding:10px 0 0;text-align:center}.mxjz-end i{display:block;font-style:normal;font-size:44px;line-height:1.1}.mxjz-end b{display:block;margin:6px 0 14px;font-size:22px;font-weight:800}
.mxjz-el{display:grid;gap:6px;text-align:left}.mxjz-el p{display:grid;grid-template-columns:26px minmax(0,1fr);align-items:center;gap:8px;margin:0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #e3ddf7;font-size:14.5px;font-weight:700}.mxjz-el p.ok{background:#e8f7ec;border-color:#bfe6cb;color:#17692f}
.mxjz-ts{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 14px);z-index:2147483004;transform:translate(-50%,-8px);width:max-content;max-width:90%;padding:9px 16px;border-radius:99px;background:#17692f;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxjz-ts.on{opacity:1;transform:translate(-50%,0)}.mxjz-ts.bad{background:#b4234a;border-radius:16px}
.mxjz-zg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:8px 0 0}.mxjz-zg .mxjz-zq{display:grid;position:relative;grid-template-columns:22px minmax(0,1fr);align-items:center;gap:4px;min-height:58px;padding:6px 18px 6px 6px;text-decoration:none!important;box-sizing:border-box;border:1.5px solid #cfc2fb;border-radius:14px;background:#fff;color:#4b2fd0;font-size:14px;font-weight:700;line-height:1.25;text-align:left;cursor:pointer}.mxjz-zg .mxjz-zq span{white-space:nowrap;overflow:hidden;text-decoration:none!important;font-size:clamp(11px,3.1vw,14px)}
.mxjz-zg .mxjz-zq i{font-style:normal;font-size:20px;text-align:center}.mxjz-zg .mxjz-zq em{position:absolute;right:6px;top:50%;transform:translateY(-50%);font-style:normal;visibility:hidden;color:#fff}.mxjz-zg .mxjz-zq.da{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxjz-zg .mxjz-zq.da em{visibility:visible}
CSS;
	return '<style>' . ( function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, mxjz_klicks() ) : $css ) . '</style>';
}

function mxjz_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxjz");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 var S=C.stand||{ok:{},c:{},lb:[],zs:[]},R=document.getElementById("mxdd"),ST=Object.keys(C.schritte||{}),F=null,TS=null,tt=0,IL={},inl=function(){};
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var alle=function(n,q,f){[].forEach.call(n.querySelectorAll(q),f)};
 var toast=function(x,bad){if(!TS){TS=el("div","mxjz-ts");document.body.appendChild(TS)}TS.textContent=x;TS.className="mxjz-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){TS.className="mxjz-ts"+(bad?" bad":"")},bad?3600:1300)};
 var IK=[["selbstmitleid","🥺"],["depress","🌧️"],["liebevoll","💗"],["fleißig","📚"],["faul","😴"],["tollpatschig","🙃"],["spielerisch","🎈"],["intellektuell","🧠"],["eitel","🪞"],["kritisch","🔍"],["wüt","🔥"],["ängst","😨"],["optim","☀️"],["pessim","🌧️"],["tollp","🙃"],["verlieb","💗"],["streb","📚"],["clown","🤡"],["schücht","🙈"],["lügn","🤥"],["helf","🤝"],["kontroll","🎛️"],["müd","😴"],["kind","🧸"],["chef","👔"],["partner","💞"],["beobacht","👁️"]];
 // Integrierte Seite (seit 1.970.0): INT Aspekt => [Name, Satz], intA Name => Aspekt; ein Umschalter wählt Aspekt oder integrierte Seite
 var INT=C.int||{},INV={};for(var ik in INT){if(INT.hasOwnProperty(ik))INV[String(INT[ik][0]).toLowerCase()]=ik}
 var intA=function(w){return INV[String(w||"").replace(/\s*\(integriert\)$/i,"").trim().toLowerCase()]||""},ist=function(w){return !!intA(w)};
 var intS=false;try{intS=localStorage.getItem("mxbn_int")==="1"}catch(z){}
 var mitInt=function(l){var o=[],s={};(l||[]).forEach(function(x){if(ist(x)||s[x])return;s[x]=1;o.push(x);if(INT[x])o.push(INT[x][0])});return o};
 var intSw=function(cb){if(!Object.keys(INT).length)return null;var sw=el("div","mxjz-ch mxjz-isw");sw.style.cssText="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 6px";[[0,"🎭 Aspekt"],[1,"✦ Integrierte Seite"]].forEach(function(q){var b=btn("mxjz-chip"+(!!q[0]===intS?" on":""),q[1]);b.setAttribute("aria-pressed",!!q[0]===intS?"true":"false");b.style.justifyContent="center";b.onclick=function(){if(!!q[0]===intS)return;intS=!!q[0];try{localStorage.setItem("mxbn_int",intS?"1":"0")}catch(z){}cb()};sw.appendChild(b)});return sw};
 var unterZ=function(x){var a=intA(x);if(a)return "aus: "+kurz(a).split(" /")[0].replace(/[\s-]*Aspekt$/,"");return INT[x]?"integriert: "+INT[x][0]:""}; // kleine Zeile unter dem Namen (seit 1.970.1)
 var ikon=function(x){if(intA(x))x=intA(x);var l=String(x||"").toLowerCase();for(var i=0;i<IK.length;i++){if(l.indexOf(IK[i][0])>-1)return IK[i][1]}return String(x||"?").charAt(0).toUpperCase()};
 var KZ={"Wütende":"Wütend","Ängstliche":"Ängstlich","Kontrollierende":"Kontrolle","Schüchterne":"Schüchtern","Verliebte":"Verliebt"};
 var kurz=function(x){var k=String(x||"").replace(/^(Der|Die|Das)\s+/,"").replace(/\s*\(.*\)$/,"");return KZ[k]||k};
 var banner=function(){inl();var b=W.querySelector(".mxjz-abend");if(!b)return;var n=0,d=b.querySelectorAll(".mxjz-bp i");ST.forEach(function(k,i){var o=!!(S.ok&&S.ok[k]);if(o)n++;if(d[i])d[i].className=o?"on":""});var v=n>=ST.length,e=b.querySelector("em");b.classList.toggle("ok",v);if(e)e.textContent=v?"✓ erledigt":n+" von "+ST.length};
 var senden=function(act,nonce,p,cb){var f=new FormData(),k;f.append("action",act);f.append("n",nonce);for(k in p){if(p.hasOwnProperty(k)){if(p[k] instanceof Array){p[k].forEach(function(v){f.append(k+"[]",v)})}else f.append(k,p[k])}}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)cb("",j.data||{});else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)}).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.",null)})};
 // eigener Speicherweg: bringt den neuen Stand mit und hakt die Kacheln in „Dein Tag“ ab
 var jz=function(p,cb){senden("mxjz",C.n,p,function(er,d){if(!er&&d){if(d.stand)S=d.stand;if(d.hasOwnProperty("sz"))C.sz=d.sz;banner();if(d.ok&&R){try{R.dispatchEvent(new CustomEvent("mxdd:ok",{detail:d.ok}))}catch(x){}}}if(er)toast(er,1);if(cb)cb(er,d)})};
 document.addEventListener("mx:schnell",function(e){if((e.detail||{}).a==="start")jz({o:"stand"})}); // Start-Aspekt-Karte (modules/153-start-aspekt.php): „Wer ist am Steuer?“ und die Kacheln in Mein Tag neu laden
 var bn=function(p,cb){senden("mxbn",C.bn,p,function(er,d){if(er){toast(er,1);cb(er,d);return}jz({o:"stand"},function(){cb("",d)})})};
 var glas=function(t,cb){jz({o:"lbneu",tx:t},function(er){cb(er?"x":"")})};

 // Fenster mit wechselndem Inhalt
 var fenster=function(){if(F)F.zu();var m=el("div","mxjz-sh"),c=el("div","mxjz-sc"),k=el("div","mxjz-sk"),zb=btn("mxjz-x","‹"),kt=el("div",""),x=btn("mxjz-x","✕"),dots=el("div","mxjz-dots"),bd=el("div","mxjz-sb"),fu=el("div","mxjz-sf");
  zb.setAttribute("aria-label","Zurück");x.setAttribute("aria-label","Schließen");k.appendChild(zb);k.appendChild(kt);k.appendChild(x);c.appendChild(k);c.appendChild(dots);c.appendChild(bd);c.appendChild(fu);m.appendChild(c);dots.hidden=true;
  var o={m:m,bd:bd,fu:fu,dots:dots,zu:function(){if(m.parentNode)m.parentNode.removeChild(m);document.documentElement.classList.remove("mxjz-lock");if(F===o)F=null;if(W.getAttribute("data-inl"))setTimeout(function(){jz({o:"stand"})},400)},
   kopf:function(t,s,zurueck){kt.innerHTML="";kt.appendChild(el("b","",t));if(s)kt.appendChild(el("small","",s));zb.style.visibility=zurueck?"visible":"hidden";zb.onclick=zurueck||null;bd.innerHTML="";fu.innerHTML="";fu.className="mxjz-sf";bd.scrollTop=0}};
  x.onclick=o.zu;m.addEventListener("click",function(e){if(e.target===m)o.zu()});document.body.appendChild(m);document.documentElement.classList.add("mxjz-lock");F=o;return o};
 var f5=function(v,cb){var g=el("div","mxjz-f5");[1,2,3,4,5].forEach(function(n){var b=btn("mxjz-fc z"+(v===n?" on":""),"");b.setAttribute("data-en",n);b.appendChild(el("i","",String(n)));b.onclick=function(){v=v===n?0:n;alle(g,"button",function(y,i){y.classList.toggle("on",i+1===v)});cb(v)};g.appendChild(b)});return g};
 var f5l=function(a,b){var l=el("div","mxjz-f5l");l.appendChild(el("span","",a));l.appendChild(el("span","",b));return l};
 var smileys=function(v,cb){var g=el("div","mxjz-f5");(C.sm||[]).forEach(function(a){var b=btn("mxjz-fc"+(v===a[0]?" on":""),"");b.setAttribute("data-st",a[0]);b.appendChild(el("i","",a[1]));b.appendChild(el("span","",a[2]));b.onclick=function(){v=v===a[0]?0:a[0];alle(g,"button",function(y){y.classList.toggle("on",String(v)===y.getAttribute("data-st"))});cb(v)};g.appendChild(b)});return g};
 // Stimmung, Energie und (wenn gewünscht) Gefühle für eine Tageszeit; jeder Tipp speichert
 var checkBau=function(bd,slot,mitGf){var c=(S.c||{})[slot]||{st:0,en:0,gf:[]};bd.appendChild(el("p","mxjz-lb","Stimmung"));bd.appendChild(smileys(c.st,function(v){jz({o:"check",slot:slot,st:v})}));
  bd.appendChild(el("p","mxjz-lb","Energie"));bd.appendChild(f5(c.en,function(v){jz({o:"check",slot:slot,en:v})}));bd.appendChild(f5l("leer","voll"));
  if(W.getAttribute("data-inl")&&window.mxci&&window.mxci.btRows)window.mxci.btRows(bd,slot);
  if(C.gfoff||!mitGf)return;bd.appendChild(el("p","mxjz-lb","Gefühle"));
  if(window.mxTipp){window.mxTipp(bd,{art:"gf",max:20,sel:c.gf||[],chg:function(v,cb){jz({o:"check",slot:slot,gfda:1,gf:v},function(er){cb(er)})}});return}
  if(W.getAttribute("data-inl")&&window.mxci&&window.mxci.mehr){var alle1=(C.gft||[]).concat(C.gfr||[]);(c.gf||[]).forEach(function(q){if(alle1.indexOf(q)<0)alle1.push(q)});
   window.mxci.mehr(bd,{opts:alle1,grp:C.gfg,sel:c.gf||[],ph:"Gefühle wählen",chg:function(v,cb){jz({o:"check",slot:slot,gfda:1,gf:v},function(er){cb(er)})}});return}
  var ch=el("div","mxjz-ch"),sel=(c.gf||[]).slice(),auf=false;
  var bau=function(){ch.innerHTML="";var li=(C.gft||[]).slice();(C.gfr||[]).forEach(function(q){if(auf||sel.indexOf(q)>-1)li.push(q)});
   li.forEach(function(q){var b=btn("mxjz-chip"+(sel.indexOf(q)>-1?" on":""),q);b.onclick=function(){var i=sel.indexOf(q);if(i>-1)sel.splice(i,1);else sel.push(q);b.classList.toggle("on",i<0);jz({o:"check",slot:slot,gfda:1,gf:sel})};ch.appendChild(b)});
   if(!auf&&(C.gfr||[]).length){var mb=btn("mxjz-chip mxjz-mehr","Alle …");mb.onclick=function(){auf=true;bau()};ch.appendChild(mb)}};bau();bd.appendChild(ch)};
 var zeitstrahl=function(bd){var zs=S.zs||[];if(!zs.length){bd.appendChild(el("p","mxjz-info","Für heute ist noch nichts eingetragen. Das macht nichts: Die nächsten Schritte füllen deinen Tag."));return}
  var zl=el("div","mxjz-zs");zs.forEach(function(x){var r=el("div","mxjz-zi"),m=el("span","");r.appendChild(el("time","",x.z||""));r.appendChild(el("i","",x.ic));m.appendChild(el("b","",x.t));m.appendChild(el("span","",x.s));r.appendChild(m);zl.appendChild(r)});bd.appendChild(zl)};
 var intentionBau=function(bd,fertig){var art="",neu=!S.int;
  var bau=function(){bd.innerHTML="";if(S.int&&!neu){var v=el("div","mxjz-vi");v.appendChild(el("small","","Deine Intention für heute Nacht"));v.appendChild(el("b","","„"+S.int.text+"“"));bd.appendChild(v);var ae=btn("mxjz-gh","Ändern");ae.style.cssText="margin-top:10px;width:100%";ae.onclick=function(){neu=true;art=S.int.art;bau()};bd.appendChild(ae);return}
   bd.appendChild(el("p","mxjz-frage","Wofür ist deine Intention heute Nacht?"));var g=el("div","mxjz-g2");(C.vt||[]).forEach(function(a){var o=btn("mxjz-opt"+(art===a[0]?" on":""),a[1]);o.setAttribute("data-v",a[0]);o.onclick=function(){art=art===a[0]?"":a[0];bau()};g.appendChild(o)});bd.appendChild(g);
   if(!art)return;bd.appendChild(el("p","mxjz-lb","Dein Satz. Ein Tipp speichert."));var sw=el("div",""),da={};sw.style.cssText="display:grid;gap:8px";
   var sp=function(t,b){if(b)b.disabled=true;jz({o:"int",vart:art,vtext:t},function(er){if(b)b.disabled=false;if(er)return;neu=false;toast("✓ Gespeichert");if(fertig)fertig();else bau()})};
   var satz=function(t){if(da[t])return;da[t]=1;var s=btn("mxjz-opt li",t);s.onclick=function(){sp(t,s)};sw.appendChild(s)};(C.zul||[]).forEach(function(q){if(q[0]===art)satz(q[1])});((C.sae||{})[art]||[]).forEach(satz);bd.appendChild(sw);
   var ez=el("div","mxjz-ez"),ii=el("input","mxjz-in"),ib=btn("mxjz-pr","Speichern");ez.style.marginTop="10px";ii.type="text";ii.maxLength=400;ii.placeholder="Oder dein eigener Satz";if(S.int&&S.int.art===art)ii.value=S.int.text;ib.onclick=function(){var t=ii.value.trim();if(!t){ii.focus();return}sp(t,ib)};ez.appendChild(ii);ez.appendChild(ib);bd.appendChild(ez)};bau()};

 // ＋ Was ist gerade?
 var plus=function(meld){var B=F||fenster();B.dots.hidden=true;B.kopf("Was ist gerade?","Zwei Tipps genügen.",null);if(meld)B.bd.appendChild(el("p","mxjz-ok",meld));
  var g=el("div","mxjz-m"),k=function(ic,t,s,fn,href){var b=href?el("a","mxjz-mk"):btn("mxjz-mk","");if(href)b.href=href;else b.onclick=fn;b.appendChild(el("i","",ic));b.appendChild(el("b","",t));b.appendChild(el("small","",s));g.appendChild(b)};
  if(C.bn)k("🎭","Aspektwechsel",S.am?"jetzt: "+kurz(S.am):"Wer ist da?",pAspekt);if(C.trig)k("⚡","Trigger","Was hat getriggert?",pTrigger);
  if(C.bn){k("🔀","Reality Switch","Etwas war anders",function(){pSprung("s")});k("✨","Traumzeichen","Ungewöhnliches",function(){pSprung("t")})}
  k("🙂","Stimmung jetzt","und Energie",pStimmung);k("📓","Notiz","ins Tagebuch",pNotiz);if(C.lbok)k("🌟","Lichtblick","ins Glas",pLicht);if(C.essen)k("🍽️","Essen","eintragen",null,C.essen);B.bd.appendChild(g)};
 var zurueck=function(){plus("")};
 var pAspekt=function(){var B=F;B.kopf(S.start?"Wer ist jetzt da?":"Wer ist heute am Steuer?",S.start?"Ein Tipp zählt den Wechsel.":"Dein Start-Aspekt.",zurueck);var g=el("div","mxjz-g4"),al=el("div","mxjz-alle");al.hidden=true;
  var tipp=function(x){if(S.am&&S.am===x){toast(kurz(x)+" ist schon am Steuer.",1);return}var st=!S.start;bn({o:st?"start":"a",w:x},function(er,d){if(er)return;var obt=d&&d.ob&&kurz(d.ob)!==kurz(x)?" → "+kurz(d.ob):"";if(st||!d||!d.id){plus("✓ "+kurz(x)+obt+(st?" ist dein Start-Aspekt.":" gezählt."));return}pLuecke(x,d.id)})};
  var kreis=function(x,kl){var b=btn("mxjz-ak"+(kl||"")+(S.am===x?" on":"")+(ist(x)?" int":""),"");b.appendChild(el("i","",ikon(x)));b.appendChild(el("span","",ist(x)?x:kurz(x)));var u=unterZ(x);if(u)b.appendChild(el("small","",u));if(ist(x))b.title=x+": "+INT[intA(x)][1];b.onclick=function(){tipp(x)};return b};
  if(window.mxaf)window.mxaf.bau(B.bd,{pick:tipp,root:B.bd}); // seit 1.1016.0: Aspekt per Gefühl finden (modules/154-aspekt-finden.php)
  var sw=intSw(pAspekt);if(sw){B.bd.appendChild(sw);B.bd.appendChild(el("p","mxjz-ish",intS?"Derselbe Aspekt, erkannt und bewusst am Steuer. Er zählt beim Aspekt mit.":"Die Seite, die unbewusst steuert und eine Angst tarnt."))}
  (C.top||[]).slice(0,6).forEach(function(x){g.appendChild(kreis(intS&&INT[x]?INT[x][0]:x))});g.appendChild(kreis("Beobachter (Hauptaspekt)"," beob"));var ab=btn("mxjz-ak mxjz-akm","");ab.appendChild(el("i","","⋯"));ab.appendChild(el("span","","Alle"));ab.onclick=function(){al.hidden=!al.hidden};g.appendChild(ab);B.bd.appendChild(g);
  var sl=el("select","mxjz-sel"),s0=document.createElement("option");s0.value="";s0.textContent="Weitere Aspekte …";sl.appendChild(s0);mitInt(C.rest||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=ist(x)?"✦ "+x+" (integriert)":x;sl.appendChild(o)});sl.onchange=function(){if(sl.value)tipp(sl.value)};al.appendChild(sl);B.bd.appendChild(al)}; // seit 1.970.1 kein Feld „Eigener Aspekt“ mehr
 var pLuecke=function(x,id){var B=F;B.kopf("✓ "+kurz(x)+" gezählt","",zurueck);B.bd.appendChild(el("p","mxjz-frage","Wie war der Wechsel?"));var g=el("div","mxjz-g3");Object.keys(C.lu||{}).forEach(function(k){var o=btn("mxjz-opt",C.lu[k]);o.setAttribute("data-bl",k);o.onclick=function(){o.disabled=true;bn({o:"u",id:id,bl:k},function(er){o.disabled=false;if(!er)plus("✓ "+kurz(x)+" gezählt: "+C.lu[k].toLowerCase()+".")})};g.appendChild(o)});B.bd.appendChild(g);
  var w=btn("mxjz-gh","Überspringen");B.fu.className="mxjz-sf ein";w.onclick=function(){plus("✓ "+kurz(x)+" gezählt.")};B.fu.appendChild(w)};
 var pTrigger=function(){var B=F,st=0,asp=[],er=el("p","mxjz-je","");er.hidden=true;B.kopf("⚡ Trigger","Halte ihn fest, dann musst du ihn nicht tragen.",zurueck);var ta=el("textarea","mxjz-ta");ta.maxLength=600;ta.placeholder="Was hat dich getriggert?";B.bd.appendChild(ta);
  B.bd.appendChild(el("p","mxjz-lb","Wie stark? (1 leicht, 5 sehr stark)"));B.bd.appendChild(f5(0,function(v){st=v}));
  if(C.bn&&(C.top||[]).length){B.bd.appendChild(el("p","mxjz-lb","Welcher Aspekt kam? (freiwillig)"));var ch=el("div","mxjz-ch");var chBau=function(){ch.innerHTML="";(C.top||[]).concat(C.rest||[]).slice(0,10).forEach(function(x0){var x=intS&&INT[x0]?INT[x0][0]:x0,c=btn("mxjz-chip"+(asp[0]===x?" on":""),(ist(x)?"✦ ":"")+kurz(x));c.onclick=function(){asp[0]=asp[0]===x?"":x;alle(ch,"button",function(y){y.classList.toggle("on",y===c&&asp[0]===x)})};ch.appendChild(c)})};var swW=el("div",""),swBau=function(){swW.innerHTML="";var s=intSw(function(){swBau();chBau()});if(s)swW.appendChild(s)};swBau();chBau();B.bd.appendChild(swW);B.bd.appendChild(ch)}
  B.bd.appendChild(er);var ok=btn("mxjz-pr","Speichern");B.fu.className="mxjz-sf ein";B.fu.appendChild(ok);ok.onclick=function(){var t=ta.value.trim();if(!t){er.textContent="Bitte schreib kurz auf, was dich getriggert hat.";er.hidden=false;ta.focus();return}ok.disabled=true;jz({o:"trig",was:t,st:st,asp:asp[0]||""},function(f){ok.disabled=false;if(!f)plus("✓ Trigger festgehalten.")})}};
 var pSprung=function(k){var B=F,rs=k==="s",sel=[],er=el("p","mxjz-je","");er.hidden=true;B.kopf(rs?"🔀 Reality Switch":"✨ Traumzeichen im Alltag",rs?"Etwas ist plötzlich anders oder passt nicht ins Bild.":"Was war ungewöhnlich? Lass es unerklärt stehen.",zurueck);
  var art="s";if(rs){var ar=C.arten||[],as=el("select","mxjz-in"),ae=el("p","mxjz-lb","");ae.style.fontWeight="400";B.bd.appendChild(el("p","mxjz-lb","Welche Art war es?"));
   ar.forEach(function(a){var o=document.createElement("option");o.value=a.k;o.textContent=a.n;as.appendChild(o)});as.onchange=function(){art=as.value;ar.forEach(function(a){if(a.k===art)ae.textContent=a.e})};if(ar[0])ae.textContent=ar[0].e;B.bd.appendChild(as);B.bd.appendChild(ae);
   B.bd.appendChild(el("p","mxjz-lb","Was war anders?"));var ws=el("select","mxjz-in"),w0=document.createElement("option");w0.value="";w0.textContent="Bitte wählen …";ws.appendChild(w0);var fu=function(){ws.innerHTML="";ws.appendChild(w0);((C.sprj||{})[art]||C.spr||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;ws.appendChild(o)});ws.value="";sel[0]=""};fu();ws.onchange=function(){sel[0]=ws.value};as.addEventListener("change",fu);B.bd.appendChild(ws)}
  B.bd.appendChild(el("p","mxjz-lb",rs?"Was ist passiert? (freiwillig)":"Was hast du bemerkt?"));var ta=el("textarea","mxjz-ta");ta.maxLength=1000;B.bd.appendChild(ta);B.bd.appendChild(er);var ok=btn("mxjz-pr","Speichern");B.fu.className="mxjz-sf ein";B.fu.appendChild(ok);
  ok.onclick=function(){var t=ta.value.trim();if(!t&&!(rs&&sel[0])){er.textContent=rs?"Bitte tippe an, was anders war, oder schreib es auf.":"Bitte schreib auf, was ungewöhnlich war.";er.hidden=false;return}ok.disabled=true;bn({o:k,w:sel[0]||"",ak:art,t:t},function(f){ok.disabled=false;if(!f)plus(rs?"✓ Reality Switch notiert.":"✓ Traumzeichen notiert.")})}};
 var pStimmung=function(){var B=F;B.kopf("🙂 Stimmung jetzt",(C.sl||{})[S.slot]||"",zurueck);checkBau(B.bd,S.slot||"abend",false);var ok=btn("mxjz-pr","Fertig");B.fu.className="mxjz-sf ein";B.fu.appendChild(ok);ok.onclick=function(){var c=(S.c||{})[S.slot]||{};plus(c.st||c.en?"✓ Stimmung eingetragen.":"")}};
 var pNotiz=function(){var B=F;B.kopf("📓 Notiz","Sie steht danach in deinem Tagebuch.",zurueck);var ta=el("textarea","mxjz-ta");ta.maxLength=20000;ta.placeholder="Was ist gerade da?";B.bd.appendChild(ta);var ok=btn("mxjz-pr","Speichern");B.fu.className="mxjz-sf ein";B.fu.appendChild(ok);
  ok.onclick=function(){var t=ta.value.trim();if(!t){ta.focus();return}ok.disabled=true;jz({o:"tb",tx:t},function(f){ok.disabled=false;if(!f)plus("✓ Notiz im Tagebuch.")})};setTimeout(function(){try{ta.focus()}catch(e){}},60)};
 var lichtBau=function(bd,danach){var ez=el("div","mxjz-ez"),inp=el("input","mxjz-in"),ok=btn("mxjz-pr","Ins Glas"),l=el("div","mxjz-lbl");inp.type="text";inp.maxLength=200;inp.placeholder="Was war heute gut?";
  var liste=function(){l.innerHTML="";(S.lb||[]).forEach(function(t){l.appendChild(el("p","",t))})};ok.onclick=function(){var t=inp.value.trim();if(!t){inp.focus();return}ok.disabled=true;glas(t,function(f){ok.disabled=false;if(f)return;inp.value="";toast("✓ Im Glas");liste();if(danach)danach()})};
  inp.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();ok.onclick()}});ez.appendChild(inp);ez.appendChild(ok);bd.appendChild(ez);liste();bd.appendChild(l)};
 var pLicht=function(){var B=F;B.kopf("🌟 Lichtblick","Was war heute gut?",zurueck);lichtBau(B.bd,function(){plus("✓ Lichtblick im Glas.")})};

 // 🌙 Abend-Runde
 var abend=function(ix){var B=F||fenster(),k=ST[ix],letzte=ix>=ST.length;B.dots.hidden=false;B.dots.innerHTML="";ST.forEach(function(s,i){B.dots.appendChild(el("i",i===ix?"on":((S.ok||{})[s]?"da":""),""))});
  var vor=ix>0?function(){abend(ix-1)}:null,weiter=function(){abend(ix+1)};
  if(letzte){B.kopf("Abend-Runde","",function(){abend(ST.length-1)});var e=el("div","mxjz-end"),li=el("div","mxjz-el");e.appendChild(el("i","","🌙"));e.appendChild(el("b","","Gute Nacht."));ST.forEach(function(s){var o=!!(S.ok||{})[s],p=el("p",o?"ok":"");p.appendChild(el("span","",o?"✓":"○"));p.appendChild(el("span","",C.schritte[s]));li.appendChild(p)});e.appendChild(li);B.bd.appendChild(e);
   var zu=btn("mxjz-pr","Schließen");B.fu.className="mxjz-sf ein";zu.onclick=B.zu;B.fu.appendChild(zu);return}
  B.kopf(C.schritte[k],"Schritt "+(ix+1)+" von "+ST.length,vor);var wb=btn("mxjz-pr","Weiter");B.fu.className="mxjz-sf ein";wb.onclick=weiter;
  if(k==="tag"){B.bd.appendChild(el("p","mxjz-frage","So war dein Tag."));zeitstrahl(B.bd);if(!(S.ok||{}).tag)jz({o:"gesehen"},function(){alle(B.dots,"i",function(d,i){if(i!==ix)d.className=(S.ok||{})[ST[i]]?"da":""})})}
  else if(k==="stimmung"){B.bd.appendChild(el("p","mxjz-frage","Wie geht es dir jetzt am Abend?"));checkBau(B.bd,"abend",true)}
  else if(k==="frage"){var fr=S.frage||{q:"",a:""};B.bd.appendChild(el("p","mxjz-frage",fr.q));var ta=el("textarea","mxjz-ta");ta.maxLength=5000;ta.placeholder="Ein Satz genügt.";ta.value=fr.a||"";B.bd.appendChild(ta);
   wb.textContent=fr.a?"Weiter":"Speichern und weiter";wb.onclick=function(){var t=ta.value.trim();if(!t||t===(fr.a||"")){weiter();return}wb.disabled=true;jz({o:"frage",tx:t},function(f){wb.disabled=false;if(!f)weiter()})};ta.addEventListener("input",function(){wb.textContent=ta.value.trim()&&ta.value.trim()!==(fr.a||"")?"Speichern und weiter":"Weiter"});
   if(!fr.a){var ub=btn("mxjz-gh","Überspringen");ub.onclick=weiter;B.fu.className="mxjz-sf";B.fu.appendChild(ub)}}
  else if(k==="lb"){B.bd.appendChild(el("p","mxjz-frage","Was war heute gut?"));if(C.lbok)lichtBau(B.bd,null);else B.bd.appendChild(el("p","mxjz-info","Lichtblick ist ausgeschaltet."))}
  else if(k==="intention"){var ib=el("div","");B.bd.appendChild(ib);if(C.intok)intentionBau(ib,weiter);else ib.appendChild(el("p","mxjz-info","Die Intention lässt sich gerade nicht eintragen."));wb.textContent="Fertig"}
  B.fu.appendChild(wb)};
 var erster=function(){for(var i=0;i<ST.length;i++){if(!(S.ok||{})[ST[i]])return i}return ST.length};
 // Check-in in „Dein Tag“ (modules/111-checkin.php): dieselben Bausteine als Zeilen direkt auf der Seite
 var wrap=function(bd){var sh=el("div","mxjz-sh mxjz-inl"),b=el("div","mxjz-sb");sh.appendChild(b);bd.appendChild(sh);return b};
 var smName=function(v){var o="";(C.sm||[]).forEach(function(a){if(+a[0]===+v)o=a[2]});return o};
 var sWert=function(c){var o=[];if(c&&c.st)o.push(smName(c.st));if(c&&c.en)o.push("Energie "+c.en);if(c&&c.gf&&c.gf.length)o.push(c.gf.length===1?c.gf[0]:c.gf.length+" Gefühle");return o.join(" · ")||"noch offen"};
 var cs=function(sl){return (S.c||{})[sl||S.slot]||{}};
 var tbWeg=function(ta,key){ta.value="";try{localStorage.removeItem(key)}catch(e){}};
 var tbBau=function(bd){var key="mxjz_tb_"+(S.tag||""),ta=el("textarea","mxjz-ta"),ok=btn("mxjz-pr","Speichern");ta.maxLength=20000;ta.placeholder="Was beschäftigt dich? Ein paar Sätze reichen.";try{ta.value=localStorage.getItem(key)||""}catch(e){}
  ta.addEventListener("input",function(){try{localStorage.setItem(key,ta.value)}catch(e){}});ok.style.cssText="margin-top:10px;width:100%";bd.appendChild(ta);bd.appendChild(ok);
  var spar=function(cb){var t=ta.value.trim();if(!t){cb("");return}jz({o:"tb",tx:t},function(f){if(!f){tbWeg(ta,key);toast("✓ Im Tagebuch")}cb(f)})};
  ok.onclick=function(){if(!ta.value.trim()){ta.focus();return}ok.disabled=true;spar(function(){ok.disabled=false})};return {flush:spar}};
 var frageBau=function(bd){var fr=S.frage||{q:"",a:""},ta=el("textarea","mxjz-ta"),ok=btn("mxjz-pr","Speichern");bd.appendChild(el("p","mxjz-frage",fr.q));ta.maxLength=5000;ta.placeholder="Ein Satz genügt.";ta.value=fr.a||"";bd.appendChild(ta);
  var spar=function(cb){var t=ta.value.trim();if(!t||t===(fr.a||"")){cb("");return}jz({o:"frage",tx:t},function(f){if(!f){fr=S.frage||fr;toast("✓ Gespeichert")}cb(f)})};
  ok.style.cssText="margin-top:10px;width:100%";ok.onclick=function(){ok.disabled=true;spar(function(){ok.disabled=false})};bd.appendChild(ok);return {flush:spar}};
 var ok=function(k){return !!(S.ok&&S.ok[k])};
 var alleNeu=function(){if(window.mxci.eNeu)window.mxci.eNeu()};
 // Zeilen, die in allen drei Reitern stehen: Stimmung und Energie, Tagebuch, Zyklus, „Was ist gerade?“
 var lichtZeile=function(){return {k:"lb",ic:"🌟",t:"Lichtblick",fertig:false,mehr:"noch einen eintragen",wert:function(){return (S.lb||[]).length?(S.lb||[]).length+" im Glas":"noch offen"},ok:function(){return (S.lb||[]).length>0},bau:function(bd){lichtBau(wrap(bd),null);return null}}};
 var tbZeile=function(z){return {k:"tb",ic:"📓",t:"Tagebuch",fertig:false,zaehlt:z,mehr:"noch einen schreiben",wert:function(){var n=+S.tbn||0;return n?(n===1?"1 Eintrag heute":n+" Einträge heute"):"noch offen"},ok:function(){return (+S.tbn||0)>0},bau:function(bd){return tbBau(wrap(bd))}}};
 var jetztZeile=function(g){var k=({m:10,t:11,a:12})[g],nm=function(){return !!(S.nm&&S.nm[k])};var jtl=C.jtl||"Aspektwechsel, Trigger, Reality Switch, Traumzeichen";return {k:"jetzt",ic:"＋",t:"Was ist gerade?",fertig:false,zaehlt:false,sub:jtl,wert:function(){var n=(S.jn||{})[g]||0;return jtl+(n?" · "+n+(n===1?" Eintrag":" Einträge"):(nm()?" · nichts Besonderes":""))},ok:function(){return nm()||((S.jn||{})[g]||0)>0},mehr:"noch etwas eintragen",
  bau:function(bd){var b=wrap(bd),gr=el("div","mxjz-zg"),e=btn("mxjz-zq",""),n=btn("mxjz-zq"+(nm()?" da":""),"");
   e.appendChild(el("i","","＋"));e.appendChild(el("span","","Jetzt eintragen"));e.appendChild(el("em",""));e.onclick=function(){fenster();plus("")};
   n.appendChild(el("i","","🌿"));n.appendChild(el("span","","Nichts Besonderes"));n.appendChild(el("em","","✓"));n.onclick=function(){n.disabled=true;jz({o:"nm",k:k},function(er){n.disabled=false;if(!er){n.classList.toggle("da",nm());alleNeu()}})};
   gr.appendChild(e);gr.appendChild(n);b.appendChild(gr);return null}}};
 var zyZeile=function(){var Z=C.zy;return {k:"zy",ic:"🌙",t:"Zyklus",fertig:false,wert:function(){var d=(Z.b||[]).some(function(x){return x.da})||(window.mxci.zyHat&&window.mxci.zyHat());return Z.ph||(d?"heute eingetragen":"Periode, Eisprung … eintragen")},ok:function(){return (Z.b||[]).some(function(x){return x.da})||!!(window.mxci.zyHat&&window.mxci.zyHat())},
  bau:function(bd){var b=wrap(bd),g=el("div","mxjz-zg");if(Z.ph)b.appendChild(el("p","mxjz-info",Z.ph));
   (Z.b||[]).forEach(function(x){var q=btn("mxjz-zq"+(x.da?" da":""),""),i=el("i","",x.i),t=el("span","",({start:"Periode",ov:"Eisprung",ende:"Periode vorbei","in":"Intim"})[x.k]||x.t),h=el("em","","✓");q.appendChild(i);q.appendChild(t);q.appendChild(h);
    q.onclick=function(){q.disabled=true;var f=new FormData();f.append("action","mxtb_zyk_jetzt");f.append("_ajax_nonce",Z.n);f.append("zq",x.k);f.append("d",Z.d);
     fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){q.disabled=false;if(j&&j.success){x.da=!x.da;q.classList.toggle("da",x.da);toast(x.da?"✓ Eingetragen":"✓ Zurückgenommen");if(x.da)jz({o:"zyk"});alleNeu()}else toast((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt.",1)}).catch(function(){q.disabled=false;toast("Keine Verbindung.",1)})};g.appendChild(q)});
   b.appendChild(g);if(window.mxci.zyFelder)window.mxci.zyFelder(b);return null}}};
 // Mahlzeit: öffnet das Essen-Fenster als Karte, gleich bei der richtigen Mahlzeit
 var mahlZeile=function(k,ic,t){var nm=function(){return !!(S.nm&&S.nm[k])};return {k:"ml"+k,ic:ic,t:t,fertig:false,mehr:"noch etwas eintragen",wert:function(){return (S.ml&&S.ml[k])||(nm()?"nichts gegessen":(k===1&&S.sn?"Snack eingetragen":"noch nichts"))},ok:function(){return !!(S.ml&&S.ml[k])||nm()||(k===1&&!!S.sn)},
  bau:function(bd){var b=wrap(bd),g=el("div","mxjz-zg"),u=(C.essenu||{})["m"+k],e=el("a","mxjz-zq"),n=btn("mxjz-zq"+(nm()?" da":""),""),sn=el("a","mxjz-zq");
   e.href=u;e.appendChild(el("i","","✏️"));e.appendChild(el("span","","Eintragen"));e.appendChild(el("em",""));
   n.appendChild(el("i","","🚫"));n.appendChild(el("span","","Nichts gegessen"));n.appendChild(el("em","","✓"));n.onclick=function(){n.disabled=true;jz({o:"nm",k:k},function(er){n.disabled=false;if(!er){n.classList.toggle("da",nm());alleNeu()}})};
   sn.href=(C.essenu||{}).m3||u;sn.appendChild(el("i","","🍪"));sn.appendChild(el("span","","Snack eintragen"));sn.appendChild(el("em",""));
   g.appendChild(e);g.appendChild(n);g.appendChild(sn);b.appendChild(g);return null}}};
 var suppZeile=function(sl){return {k:"su",ic:"💊",t:"Supplemente",u:(C.essenu||{}).s,zaehlt:false,mehr:"noch eins eintragen",wert:function(){var n=(S.su||{})[sl]||0;return n?n+" eingetragen":"noch nichts"},ok:function(){return ((S.su||{})[sl]||0)>0}}};
 var stZeile=function(sl,key,txt){return {k:key,ic:"🙂",t:"Stimmung und Energie"+(txt?" · "+txt:""),wert:function(){return sWert(key==="stimmung"?(S.c||{}).abend:cs(sl))},ok:function(){if(key==="stimmung")return ok("stimmung");var c=cs(sl);return !!(c.st||c.en)},bau:function(bd){checkBau(wrap(bd),sl,true);return null}}};
 var rowsMorgen=function(){var r=[];if(C.ern)r.push(mahlZeile(0,"🍳","Frühstück"));r.push(jetztZeile("m"));return r};
 var stT=C.stz!=="abend",stA=C.stz!=="mittag";var rowsTag=function(){var r=stT?[stZeile("mittag","st")]:[];
  if(C.lbok)r.push(lichtZeile());
  if(C.ern)r.push(mahlZeile(1,"🍝","Mittagessen"));
  r.push(jetztZeile("t"));return r};
 var rowsAbend=function(){var r=(stA?[stZeile("abend","stimmung")]:[]).concat([
  {k:"frage",ic:"❓",t:"Frage des Tages",fertig:false,wert:function(){var a=(S.frage||{}).a;return a||((S.frage||{}).q||"noch offen")},ok:function(){return ok("frage")},bau:function(bd){return frageBau(wrap(bd))}}]);
  if(C.lbok)r.push(lichtZeile());
  var mrI=document.getElementById("mxmr");if(!(mrI&&mrI.getAttribute("data-inl")&&(!C.zl||C.zl.intention)))r.push({k:"intention",ic:"🎯",t:"Intention für die Nacht",fertig:false,wert:function(){return S.int?S.int.text:"noch offen"},ok:function(){return ok("intention")},bau:function(bd){var b=wrap(bd);if(C.intok)intentionBau(b,null);else b.appendChild(el("p","mxjz-info","Die Intention lässt sich gerade nicht eintragen."));return null}});
  if(C.ern)r.push(mahlZeile(2,"🥗","Abendbrot"));
  if(C.tbs)r.push(tbZeile(false));if(C.zy)r.push(zyZeile());r.push(jetztZeile("a"));return r};
 var szZeile=function(){return {k:"satz",ic:"🌟",t:"Mein tragender Satz",fertig:false,wert:function(){var q=C.sz;return q?(q.n+" von "+q.z+" gesagt"):""},ok:function(){var q=C.sz;return !!q&&q.n>=q.z},halb:function(){var q=C.sz;return !!q&&q.n>0&&q.n<q.z},bau:function(bd){var b=wrap(bd),q=C.sz;if(!q)return null;var p=el("p","mxjz-frage",q.t),g=btn("mxjz-pr","");var an=function(){q=C.sz||q;g.textContent=q.n>=q.z?"✓ Heute "+q.z+"× gesagt":"Gesagt ("+q.n+" von "+q.z+")";g.disabled=q.n>=q.z};an();g.onclick=function(){g.disabled=true;jz({o:"satz"},function(er){if(er){g.disabled=false;return}an();if(window.mxci)inl();try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:"satz",n:(C.sz||q).n}}))}catch(zx){}})};b.appendChild(p);b.appendChild(el("p","mxjz-info","Sprich ihn über den Tag verteilt laut oder innerlich aus. Jeder Tipp zählt einmal."));b.appendChild(g);if(C.su){var sl=el("a","mxjz-sl","⚙️ Tragenden Satz anpassen oder ändern …");sl.href=C.su;b.appendChild(sl)}return null}}};
 document.addEventListener("mx:zahl",function(e){var d=e.detail||{},n=+d.n;if(d.k!=="satz"||isNaN(n)||!C.sz||C.sz.n===n)return;C.sz.n=n;try{if(window.mxci)inl()}catch(x){}});
 var suN=function(){var n=0,k;for(k in (S.su||{}))n+=+S.su[k]||0;return n};
 var ernZeile=function(){return {k:"ern",ic:"🍽️",t:"Ernährung",fertig:false,mehr:"noch etwas eintragen",wert:function(){var n=0,su=suN();[0,1,2].forEach(function(k){if(S.ml&&S.ml[k])n++});var t=n?n+(n===1?" Mahlzeit":" Mahlzeiten")+(S.sn?" · Snack":""):(S.sn?"Snack eingetragen":"");if(su)t+=(t?" · ":"")+"Supplemente";return t||"noch nichts"},
  ok:function(){return [0,1,2].some(function(k){return !!(S.ml&&S.ml[k])||!!(S.nm&&S.nm[k])})||!!S.sn||suN()>0},
  bau:function(bd){var b=wrap(bd),g=el("div","mxjz-zg");(C.ern?[["m0","🍳","Frühstück"],["m1","🍝","Mittagessen"],["m2","🥗","Abendbrot"],["m3","🍪","Snack"]]:[]).forEach(function(x){var e=el("a","mxjz-zq");e.href=(C.essenu||{})[x[0]]||"#";e.appendChild(el("i","",x[1]));e.appendChild(el("span","",x[2]));e.appendChild(el("em",""));g.appendChild(e)});
   if(C.mit&&(C.essenu||{}).s){var su=el("a","mxjz-zq");su.href=C.essenu.s;su.style.gridColumn="1/-1";su.appendChild(el("i","","💊"));su.appendChild(el("span","","Supplemente"));su.appendChild(el("em",""));g.appendChild(su)}
   b.appendChild(g);return null}}};
 if(W.getAttribute("data-inl")&&window.mxci){var HE=document.getElementById("mxci-e");
  if(HE){var h1=new Date().getHours(),sl1=h1<17?"mittag":"abend",ra=rowsAbend(),get=function(k){return ra.filter(function(r){return r.k===k})[0]},ee=[],zl0=C.zl||{};if(stT&&zl0.st!==false)ee.push(stZeile("mittag","st",stA?"Tagsüber":""));if(stA&&zl0.stimmung!==false)ee.push(stZeile("abend","stimmung",stT?"Abends":""));
   var ZL=C.zl||{lb:1,intention:1};if((C.ern||C.mit)&&ZL.ern!==false&&ZL.ern!==0)ee.push(ernZeile());if(C.lbok&&ZL.lb)ee.push(get("lb"));if(C.jt)ee.push(jetztZeile(h1<17?"t":"a"));if(C.zy&&ZL.zy!==false&&ZL.zy!==0)ee.push(zyZeile());if(C.sz)ee.push(szZeile());if(C.tbs)ee.push(tbZeile(true));if(ZL.frage!==false)ee.push(get("frage"));if(ZL.intention)ee.push(get("intention"));
   ee=ee.filter(Boolean);IL.e=window.mxci.liste(HE,ee)}
  inl=alleNeu;inl()}
 var pb=W.querySelector(".mxjz-plus"),ab=W.querySelector(".mxjz-abend");if(pb)pb.onclick=function(){fenster();plus("")};if(ab)ab.onclick=function(){fenster();abend(erster())};
 try{var q=location.search;if(W.getAttribute("data-inl")){}else if(/[?&]jz=1/.test(q)){fenster();plus("")}else if(/[?&]ar=1/.test(q)){fenster();abend(erster())}}catch(e){}
})();
JS . '</script>';
}
