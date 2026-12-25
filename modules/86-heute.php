<?php
/**
 * Heute für dich: alles Offene des Tages an einer Stelle (Tagesritual, Zähler, Logbuch, Nachtlabor,
 * Wandel, Klartraum, Übungsreihen). Erledigtes rutscht nach unten und wird grau.
 * Kachel in der App (oben), Kachel auf dem Desktop (ganz vorne).
 */
defined( 'ABSPATH' ) || exit;

function mxht_zk() { return array( 'Dankbar' => 'dankbarkeit', 'Bewusst' => 'bewusst', 'Reality' => 'reality' ); }

// Heute schon mit Alma oder Luna gearbeitet? Dann ist die Zeile von selbst abgehakt.
function mxht_alma_heute( $id ) {
	if ( ! function_exists( 'mxtf_sess' ) || ! function_exists( 'mxtf_prog' ) ) { return false; } $heute = current_time( 'Y-m-d' );
	$sess = mxtf_sess(); $z = $sess[ $id ] ?? null;
	if ( is_array( $z ) ) { foreach ( (array) ( $z['msgs'] ?? array() ) as $m ) { if ( ! empty( $m['ts'] ) && 'u' === ( $m['r'] ?? '' ) && wp_date( 'Y-m-d', (int) $m['ts'] ) === $heute ) { return true; } } }
	$p = mxtf_prog(); foreach ( (array) $p['done'] as $d ) { if ( ! empty( $d['ts'] ) && gmdate( 'Y-m-d', (int) $d['ts'] ) === $heute ) { return true; } }
	return false;
}
function mxht_luna_heute( $id ) {
	if ( ! function_exists( 'mxkt_chat' ) || ! function_exists( 'mxkt_prog' ) ) { return false; } $heute = current_time( 'Y-m-d' );
	foreach ( (array) mxkt_chat( $id ) as $m ) { if ( ! empty( $m['ts'] ) && 'u' === ( $m['r'] ?? '' ) && wp_date( 'Y-m-d', (int) $m['ts'] ) === $heute ) { return true; } }
	$p = mxkt_prog(); foreach ( (array) $p['done'] as $d ) { if ( ! empty( $d['ts'] ) && wp_date( 'Y-m-d', (int) $d['ts'] ) === $heute ) { return true; } }
	return false;
}
// Hat die Person heute schon einen Traum oder ein Stichwort im Traumprotokoll eingetragen? Dann gilt der Nachtlabor-Schritt "Traum aufgeschrieben" als erledigt.
function mxht_traum_heute( $uid ) {
	global $wpdb; if ( ! function_exists( 'mxtr_t' ) ) { return false; }
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND (tag=%s OR DATE(datum)=%s) LIMIT 1', $uid, current_time( 'Y-m-d' ), current_time( 'Y-m-d' ) ) );
}
// Hat die Person im Einschlaf-Ritual (Traumprotokoll) für heute Nacht eine Intention gesetzt?
function mxht_vorsatz_heute( $uid ) {
	global $wpdb; if ( ! function_exists( 'mxtr_t' ) ) { return false; } $tage = array( current_time( 'Y-m-d' ) ); if ( function_exists( 'mxtr_vorsatz_abend' ) ) { $tage[] = mxtr_vorsatz_abend(); }
	$tage = array_values( array_unique( $tage ) ); $ph = implode( ',', array_fill( 0, count( $tage ), '%s' ) );
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . " WHERE user_id=%d AND tag IN ($ph) LIMIT 1", array_merge( array( $uid ), $tage ) ) );
}
// Gruppen nach den Kacheln der Startseite. 'g' bleibt die alte Gruppe (gespeicherte Wahl, Abhaken, Durchlauf), 'gz' ist die Gruppe, in der der Punkt angezeigt wird.
function mxht_gruppen() { return array( 'Logbuch' => '📓', 'Beobachter' => '🎭', 'Nachtlabor' => '🌌', 'Relax' => '🌬', 'Mentor Portal' => '🧭', '52 Wochen' => '📅', 'Austausch & Beiträge' => '💬', 'FLUX' => '🔮', 'Zähler' => '🔢' ); }
function mxht_gz( $x ) {
	if ( ! empty( $x['gz'] ) ) { return (string) $x['gz']; }
	$sid = (string) ( $x['sid'] ?? '' ); $sl = (string) ( $x['sl'] ?? '' ); $g = (string) ( $x['g'] ?? '' );
	$nach = array( 'Logbuch geführt' => 'Logbuch', 'Wie geht es dir gerade?' => 'Logbuch', 'Dankbar gewesen' => 'Zähler', 'Bewusst geworden' => 'Zähler', 'Reality Check gemacht' => 'Zähler', 'Geatmet oder meditiert' => 'Relax', 'Entspannungsübung gemacht' => 'Relax', 'Traum eingetragen' => 'Nachtlabor', 'Wochen-Journal geschrieben' => '52 Wochen', 'Beitrag geschrieben' => 'Austausch & Beiträge' );
	if ( 0 === strpos( $sid, 'tr_' ) && isset( $nach[ $sl ] ) ) { return $nach[ $sl ]; }
	$m = array( 'as_start' => 'Beobachter', 'as_wechsel' => 'Beobachter', 'as_trigger' => 'Beobachter', 'rl_wechsel' => 'Beobachter', 'g_wandel' => 'Mentor Portal', 'g_satz' => 'Mentor Portal', 'g_klartraum' => 'Mentor Portal', 'g_astral' => 'Mentor Portal', 'g_dissoziation' => 'Mentor Portal', 'wb_gefuehrt' => 'Relax', 'wb_woche' => '52 Wochen', 'wb_lesen' => 'Austausch & Beiträge', 'wb_flux' => 'FLUX' );
	if ( isset( $m[ $sid ] ) ) { return $m[ $sid ]; }
	if ( 0 === strpos( $sid, 'nl_' ) ) { return 'Nachtlabor'; } if ( 0 === strpos( $sid, 'dy_' ) ) { return 'Logbuch'; } if ( 0 === strpos( $sid, 'zk_' ) ) { return 'Zähler'; }
	if ( in_array( $g, array( 'Wandel', 'Klartraum', 'Astralreisen', 'Spirituelle Dissoziation' ), true ) ) { return 'Mentor Portal'; }
	if ( 'Atemtraining' === $g ) { return 'Relax'; }
	return '' !== $g ? $g : 'Weitere Bereiche';
}
function mxht_gz_url( $g ) {
	$u = function ( $a, $x = array() ) { return function_exists( 'mxco_url' ) ? mxco_url( array_merge( array( 'ansicht' => $a ), $x ) ) : ''; };
	switch ( $g ) {
		case 'Logbuch': return function_exists( 'mxtb_url' ) ? mxtb_url() : $u( 'privat' );
		case 'Beobachter': return $u( 'selbsterkenntnis' );
		case 'Nachtlabor': return function_exists( 'mxnl_url' ) ? mxnl_url() : $u( 'nachtlabor' );
		case 'Relax': return $u( 'zaehler', array( 'z' => 'atem' ) );
		case 'Mentor Portal': return function_exists( 'mxp_url' ) ? mxp_url() : '';
		case '52 Wochen': return $u( 'woche' );
		case 'Austausch & Beiträge': return $u( 'lesen' );
		case 'FLUX': return $u( 'flux' );
		case 'Zähler': return $u( 'zaehler' );
	}
	return '';
}
// Eintraege: array( 'g' => Gruppe, 't' => Titel, 'ok' => bool, 'u' => Link, 'k' => Kurzname )
function mxht_items_roh( $uid ) {
	static $c = array(); $ck = (int) $uid . '-' . get_current_user_id(); if ( isset( $c[ $ck ] ) ) { return $c[ $ck ]; }
	$o = array(); $heute = current_time( 'Y-m-d' ); $rxda = array();
	if ( function_exists( 'mxtg_schritte' ) ) {
		foreach ( mxtg_schritte( $uid ) as $x ) { $o[] = array( 'g' => 'Tagesritual', 't' => $x[0], 'ok' => (bool) $x[1], 'u' => $x[2], 'k' => $x[3], 'sid' => 'tr_' . substr( md5( $x[0] ), 0, 6 ), 'sl' => $x[0] ); }
	}
	if ( function_exists( 'mxtf_ok' ) && mxtf_ok() && function_exists( 'mxtf_naechste' ) ) {
		$n = mxtf_naechste();
		if ( $n && ! empty( $n[0]['id'] ) ) { $s = $n[0]; $o[] = array( 'g' => 'Wandel', 't' => ( $n[1] ? 'Wiederholen: ' : 'Weitermachen: ' ) . ( $s['titel'] ?? $s['id'] ), 'ok' => mxht_alma_heute( $s['id'] ), 'u' => mxtf_url_sitzung( $s['id'] ), 'k' => '', 'sid' => 'g_wandel', 'sl' => 'Mein Thema mit Alma' ); }
	}
	if ( function_exists( 'mxen_satz_eigen' ) && get_current_user_id() === (int) $uid ) { // für alle: nur der selbst festgelegte Satz (seit 1.525.0 nie einer aus Meine Entwicklung, BaseCamp und Mentor Portal bleiben getrennt)
		$sz = mxen_satz_eigen(); $wd = false; // Mein tragender Satz des Tages
		if ( '' !== $sz ) { $o[] = array( 'g' => $wd ? 'Wandel' : 'Beobachter', 'gz' => $wd ? 'Mentor Portal' : 'Beobachter', 't' => ( function_exists( 'mxen_wsatz_woche' ) && mxen_wsatz_woche() ? 'Mein Satz der Woche: „' : 'Mein Satz heute: „' ) . $sz . '“', 'ok' => mxen_satz_ok_heute(), 'u' => $wd || ! function_exists( 'mxse_url' ) ? mxen_u( array( 'v' => 'weg', 'wt' => 'uebersicht' ) ) : mxse_url( array( 'k' => 'heute', 's' => 'satz' ) ), 'k' => '', 'sid' => 'g_satz', 'sl' => 'Mein tragender Satz des Tages' ); }
	}
	if ( function_exists( 'mxkt_ok' ) && mxkt_ok() && function_exists( 'mxkt_aktuell' ) ) {
		$it = mxkt_aktuell();
		if ( $it ) {
			if ( 'training' === $it['typ'] ) {
				$lg = mxkt_log(); $ok = isset( $lg[ $heute ][ $it['id'] ] );
				$o[] = array( 'g' => 'Klartraum', 't' => 'Check-in: ' . $it['titel'], 'ok' => $ok, 'u' => mxkt_url() . '#checkin', 'k' => '', 'sid' => 'g_klartraum', 'sl' => 'Klartraum: Check-in oder Luna' );
			} else {
				$o[] = array( 'g' => 'Klartraum', 't' => 'Weiter mit Luna: ' . $it['titel'], 'ok' => mxht_luna_heute( $it['id'] ), 'u' => mxkt_url( array( 'v' => 'gespraech', 'k' => $it['id'] ) ), 'k' => '', 'sid' => 'g_klartraum', 'sl' => 'Klartraum: Check-in oder Luna' );
			}
		}
	}
	if ( function_exists( 'mxp_ok' ) && mxp_ok() && function_exists( 'mxu_aktive_reihen' ) ) {
		$akt = mxu_aktive_reihen();
		foreach ( array( 'astral' => 'Astralreisen', 'dissoziation' => 'Spirituelle Dissoziation' ) as $k => $nm ) {
			if ( ! isset( $akt[ $k ] ) || ( function_exists( 'mxp_bald' ) && mxp_bald( $k ) ) ) { continue; }
			$x = mxu_pf_reihe( $uid, $k ); if ( empty( $x['start'] ) || ! empty( $x['pause'] ) ) { continue; }
			$st = mxu_schritte( $k ); $n = mxu_aktueller_schritt( $x, $st ); if ( ! $n || time() < mxu_offen_ab( $x, $n ) ) { continue; }
			$o[] = array( 'g' => $nm, 't' => 'Schritt ' . (int) $n . ': ' . ( $st[ $n ]['titel'] ?? '' ), 'ok' => false, 'u' => mxco_url( array( 'ansicht' => 'uebung', 'reihe' => $k, 'schritt' => $n ) ), 'k' => '', 'sid' => 'g_' . $k, 'sl' => 'Nächster Schritt: ' . $nm );
		}
	}
	// Logbuch: Tägliche Praxis (Daily), jeder Punkt einzeln
	if ( function_exists( 'mxtb_ok' ) && mxtb_ok() && function_exists( 'mxtb_set' ) && get_current_user_id() === (int) $uid ) {
		$st = mxtb_set();
		if ( mxtb_ein( 'praxis', $st ) ) {
			$e = mxtb_eintraege(); $f = (array) ( $e[ $heute ]['f'] ?? array() ); $sel = (array) ( $f['pr_tun'] ?? array() ); $cn = isset( $f['pr_n'] ) && is_array( $f['pr_n'] ) ? $f['pr_n'] : array();
			$bs = mxtb_bausteine(); $skip = array(); $u = mxtb_url();
			if ( function_exists( 'mxtb_pr_auto_werte' ) && function_exists( 'mxtb_pr_auto_alle' ) ) {
				$al = mxtb_pr_auto_alle();
				foreach ( mxtb_pr_auto_werte( $st, $heute ) as $sl => $w ) {
					$skip = array_merge( $skip, $al[ $sl ][2] );
					if ( 'reality' === $sl || ! mxz_c( $sl ) || 'eigen' === $sl ) { continue; } // Reality Check steht schon im Tagesritual; Zähler mit eigenem Speicher haben ihren eigenen Punkt
					$rxda[ $sl ] = 1;
					$o[] = array( 'g' => 'Daily', 'gz' => in_array( $sl, array( 'atem', 'meditation' ), true ) ? 'Relax' : 'Zähler', 'sid' => 'dy_' . substr( md5( $w['name'] ), 0, 6 ), 'sl' => $w['name'], 't' => $w['name'] . ( $w['g'] > 0 ? ' (' . (int) $w['n'] . ' von ' . (int) $w['g'] . ( $w['min'] ? ' Min.' : '' ) . ')' : '' ), 'ok' => $w['g'] > 0 ? $w['n'] >= $w['g'] : $w['n'] > 0, 'u' => function_exists( 'mxco_url' ) && mxz_c( $sl ) ? mxco_url( array( 'ansicht' => 'zaehler', 'z' => $sl ) ) : $u, 'k' => '', 'z' => $sl, 'zn' => (int) $w['n'], 'zg' => (int) $w['g'] ) + ( in_array( $sl, array( 'atem', 'meditation' ), true ) ? array( 'auto' => 1, 'av' => ( $w['g'] > 0 ? (int) $w['n'] . ' von ' . (int) $w['g'] : (string) (int) $w['n'] ) . ( $w['min'] ? ' Min.' : ( $w['g'] > 0 ? '' : '×' ) ) ) : array() );
				}
			}
			foreach ( mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $st ) as $nm ) {
				if ( in_array( mb_strtolower( $nm ), $skip, true ) ) { continue; }
				$g = (int) ( $st['prx'][ $nm ] ?? 0 );
				if ( $g >= 2 ) { $n = (int) ( $cn[ $nm ] ?? 0 ); $o[] = array( 'g' => 'Daily', 'sid' => 'dy_' . substr( md5( $nm ), 0, 6 ), 'sl' => $nm, 't' => $nm . ' (' . $n . ' von ' . $g . ')', 'ok' => $n >= $g, 'u' => $u, 'k' => '', 'pr' => $nm, 'zn' => $n, 'zg' => $g ); }
				else { $o[] = array( 'g' => 'Daily', 'sid' => 'dy_' . substr( md5( $nm ), 0, 6 ), 'sl' => $nm, 't' => $nm, 'ok' => in_array( $nm, $sel, true ), 'u' => $u, 'k' => '', 'pr' => $nm ); }
			}
		}
	}
	// Nachtlabor: Tages-Checkliste
	if ( function_exists( 'mxnl_plan' ) && function_exists( 'mxnl_ticks_heute' ) && get_current_user_id() === (int) $uid ) {
		$tk = mxnl_ticks_heute();
		foreach ( mxnl_plan() as $id => $t ) { if ( 't1' === $id ) { continue; } /* Reality Check steht schon im Tagesritual */ $tt = trim( preg_replace( '/^[^\p{L}]+/u', '', $t ) ); $o[] = array( 'g' => 'Nachtlabor', 'sid' => 'nl_' . $id, 'sl' => $tt, 't' => $tt, 'ok' => in_array( $id, $tk, true ) || ( 'm2' === $id && mxht_traum_heute( $uid ) ) || ( 'a5' === $id && mxht_vorsatz_heute( $uid ) ) || ( 'm1' === $id && function_exists( 'mxnl_aufw_heute' ) && mxnl_aufw_heute( $uid ) ), 'u' => mxnl_url(), 'k' => '' ); }
	}
	// Intention tagsüber wiederholen (10 Mal am Tag, zählt wie Dankbarkeit): kommt aus der Morgen-Runde (modules/105-morgenrunde.php)
	if ( function_exists( 'mxmr_iw_item' ) && get_current_user_id() === (int) $uid ) { $iw = mxmr_iw_item( $uid ); if ( $iw ) { $o[] = $iw; } }
	// Aspekte und Realität: Eintragen kann man hier nur, wenn man es in den Einstellungen anhakt (standardmäßig aus)
	if ( get_current_user_id() === (int) $uid && function_exists( 'mxbo_alle' ) && function_exists( 'mxco_url' ) ) {
		$bz = array(); foreach ( mxbo_alle( $uid ) as $b ) { if ( mxbo_tag( $b['ts'] ?? 0 ) === $heute ) { $bz[ $b['k'] ?? '' ] = 1; } }
		$bj = get_user_meta( $uid, 'mxbo_j', true ); $bu = mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ); $bm = mxco_url( array( 'ansicht' => 'matrix' ) ); // seit 1.1010.0 statt der alten Beobachter-Seite
		$o[] = array( 'g' => 'Aspekte', 'sid' => 'as_start', 'sl' => 'Start-Aspekt des Tages festlegen', 't' => 'Start-Aspekt festlegen', 'ok' => is_array( $bj ) && ! empty( $bj['w'] ) && mxbo_tag( $bj['ts'] ?? 0 ) === $heute, 'u' => function_exists( 'mxsa_url' ) ? mxsa_url() : $bu, 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Aspekte', 'sid' => 'as_wechsel', 'sl' => 'Aspektwechsel eintragen', 't' => 'Aspektwechsel eingetragen', 'ok' => isset( $bz['a'] ), 'u' => $bu, 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Aspekte', 'sid' => 'as_trigger', 'sl' => 'Trigger eintragen', 't' => 'Trigger eingetragen', 'ok' => function_exists( 'mxtb_eintraege' ) && ! empty( ( mxtb_eintraege()[ $heute ]['trig'] ?? array() ) ), 'u' => $bu, 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Realität', 'sid' => 'rl_wechsel', 'sl' => 'Reality Switch eintragen (mit Traumzeichen)', 't' => 'Reality Switch eingetragen', 'ok' => isset( $bz['b'] ) || isset( $bz['r'] ) || isset( $bz['s'] ) || isset( $bz['t'] ), 'u' => $bm, 'k' => '', 'aus' => 1 );
	}
	// Weitere Bereiche des BaseCamps: alles zum Eintragen oder Anklicken ist wählbar (standardmäßig aus; ohne eigene Erkennung hakt man selbst ab)
	if ( get_current_user_id() === (int) $uid && function_exists( 'mxco_url' ) ) {
		if ( function_exists( 'mxz_liste' ) ) {
			foreach ( mxz_liste() as $sl => $cz ) {
				if ( in_array( $sl, array( 'reality', 'bewusst', 'dankbarkeit', 'meditation', 'atem', 'einschlafen' ), true ) ) { continue; } // stehen schon im Tagesritual
				$st = function_exists( 'mxz_stand' ) ? mxz_stand( $uid, $cz ) : array( 'heute' => 0 );
				$o[] = array( 'g' => 'Zähler', 'sid' => 'zk_' . $sl, 'sl' => $cz['titel'] . ' (Zähler)', 't' => $cz['titel'], 'ok' => (int) ( $st['heute'] ?? 0 ) > 0, 'u' => mxco_url( array( 'ansicht' => 'zaehler', 'z' => $sl ) ), 'k' => '', 'z' => $sl, 'aus' => 1 );
			}
		}
		$gn = get_user_meta( $uid, 'mxg_nutz', true ); $gh = false; if ( is_array( $gn ) ) { foreach ( $gn as $zs ) { foreach ( (array) $zs as $t ) { if ( wp_date( 'Y-m-d', (int) $t ) === $heute ) { $gh = true; } } } }
		$o[] = array( 'g' => 'Weitere Bereiche', 'sid' => 'wb_gefuehrt', 'sl' => 'Geführte Meditation hören', 't' => 'Geführte Meditation gehört', 'ok' => $gh, 'u' => mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'meditation' ) ), 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Weitere Bereiche', 'sid' => 'wb_flux', 'sl' => 'Frage an FLUX stellen', 't' => 'Frage an FLUX gestellt', 'ok' => function_exists( 'mxcb_fq_eigene' ) && function_exists( 'mxcb_fq_woche' ) && ! empty( array_filter( mxcb_fq_eigene( $uid, 5 ), function ( $q ) { return get_post_meta( $q->ID, 'mxcb_fq_woche', true ) === mxcb_fq_woche(); } ) ), 'u' => mxco_url( array( 'ansicht' => 'flux' ) ), 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Weitere Bereiche', 'sid' => 'wb_lesen', 'sl' => 'Im Austausch lesen oder antworten', 't' => 'Im Austausch gelesen', 'ok' => false, 'u' => mxco_url( array( 'ansicht' => 'lesen' ) ), 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Weitere Bereiche', 'sid' => 'wb_woche', 'sl' => '52-Wochen-Programm: Wochenaufgabe, Journaleintrag gemacht', 't' => 'Wochenaufgabe: Journaleintrag gemacht', 'ok' => function_exists( 'mxco_t' ) && (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) ) > 0, 'u' => mxco_url( array( 'ansicht' => 'woche' ) ), 'k' => '', 'aus' => 1 );
		if ( function_exists( 'mxan_zugang' ) && mxan_zugang( (int) $uid ) ) { $o[] = array( 'g' => 'Weitere Bereiche', 'sid' => 'wb_analyse', 'sl' => 'Meine Analyse ansehen', 't' => 'Meine Analyse angesehen', 'ok' => false, 'u' => mxco_url( array( 'ansicht' => 'analyse' ) ), 'k' => '', 'aus' => 1 ); }
		if ( function_exists( 'mxp_url' ) && function_exists( 'mxp_hat_zugang' ) && mxp_hat_zugang( 'wissen', (int) $uid ) ) { $o[] = array( 'g' => 'Weitere Bereiche', 'sid' => 'wb_wissen', 'sl' => 'Matrixxer AI Mind (Wissens-KI) fragen', 't' => 'Matrixxer AI Mind gefragt', 'ok' => false, 'u' => mxp_url( 'wissen' ), 'k' => '', 'aus' => 1 ); }
	}
	// Neue Punkte und Anzeige-Gruppen (Kacheln der Startseite)
	global $wpdb; $ich = ( get_current_user_id() === (int) $uid ) || ( is_user_logged_in() && ! $uid );
	if ( $ich && function_exists( 'mxtb_url' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() && function_exists( 'mxtb_set' ) ) {
		$st2 = mxtb_set(); $lb2 = function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array();
		$o[] = array( 'g' => 'Logbuch', 'gz' => 'Logbuch', 'sid' => 'lb_tagebuch', 'sl' => 'Tagebuch geschrieben', 't' => 'Tagebuch geschrieben', 'ok' => ! empty( $lb2[ $heute ]['tx'] ), 'u' => mxtb_url(), 'k' => '', 'aus' => 1 );
		$o[] = array( 'g' => 'Logbuch', 'gz' => 'Logbuch', 'sid' => 'lb_lichtblick', 'sl' => 'Lichtblick ins Glas', 't' => 'Lichtblick ins Glas', 'ok' => function_exists( 'mxln_lb_n' ) && mxln_lb_n( (int) $uid, $heute ) > 0, 'u' => mxtb_url(), 'k' => '' );
		if ( mxtb_ein( 'sport', $st2 ) ) { $o[] = array( 'g' => 'Logbuch', 'gz' => 'Logbuch', 'sid' => 'lb_sport', 'sl' => 'Sport eingetragen', 't' => 'Sport eingetragen', 'ok' => ! empty( $lb2[ $heute ]['f']['sp_m'] ), 'u' => function_exists( 'mxln_url' ) ? mxln_url( array( 'p' => 'sport' ) ) : mxtb_url(), 'k' => '' ); }
		if ( mxtb_ein( 'ernaehrung', $st2 ) ) { $o[] = array( 'g' => 'Logbuch', 'gz' => 'Logbuch', 'sid' => 'lb_ernaehrung', 'sl' => 'Ernährung eingetragen', 't' => 'Ernährung eingetragen', 'ok' => ! empty( $lb2[ $heute ]['f']['ern_m'] ), 'u' => mxtb_url( array( 'p' => 'essen' ) ), 'k' => '', 'aus' => 1 ); }
		if ( mxtb_ein( 'zyklus', $st2 ) ) {
			// erledigt, sobald heute etwas zum Zyklus eingetragen ist: Periode, Ende, Eisprung, intim oder eine der Fragen (Beschwerden, Stimmung im Hintergrund, Lust, Harmonie); von Hand abhaken geht weiter
			$zok = false; foreach ( array( 'zyk', 'pe', 'ov', 'in' ) as $zk ) { if ( in_array( $heute, (array) ( $st2[ $zk ] ?? array() ), true ) ) { $zok = true; } }
			foreach ( (array) ( $lb2[ $heute ]['f'] ?? array() ) as $fk => $fv ) { if ( 0 === strpos( (string) $fk, 'zy_' ) && '' !== $fv && array() !== $fv && null !== $fv ) { $zok = true; } }
			$o[] = array( 'g' => 'Logbuch', 'gz' => 'Logbuch', 'sid' => 'lb_zyklus', 'sl' => 'Zyklus eingetragen', 't' => 'Zyklus eingetragen', 'ok' => $zok, 'u' => mxtb_url(), 'k' => '', 'aus' => 1 ); }
	}
	if ( $ich && function_exists( 'mxtr_t' ) ) {
		$zt = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND (art='tzeichen' OR eindruck LIKE %s)", $uid, $heute, '%"zeichen"%' ) );
		$o[] = array( 'g' => 'Nachtlabor', 'gz' => 'Nachtlabor', 'sid' => 'nl_zeichen', 'sl' => 'Traumzeichen notiert', 't' => 'Traumzeichen notiert', 'ok' => $zt > 0, 'u' => function_exists( 'mxnl_url' ) ? mxnl_url( 'heute' ) : mxco_url(), 'k' => '', 'aus' => 1 );
	}
	// Relax: Atmen und Meditieren einzeln, mit dem eigenen Tagesziel (falls nicht schon über das Logbuch-Daily da)
	if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_summen' ) && function_exists( 'mxz_ziel' ) ) {
		foreach ( array( 'atem' => 'Atmen', 'meditation' => 'Meditieren' ) as $sl => $nm ) {
			$cz = mxz_c( $sl ); if ( ! $cz || isset( $rxda[ $sl ] ) ) { continue; }
			$su = mxz_summen( $uid, $sl, 'a', $heute ); $n = (int) ( $su[ $heute ] ?? 0 ); $gz = (int) mxz_ziel( $uid, $cz ); if ( $gz < 1 && 'meditation' !== $sl ) { $gz = 1; }
			$o[] = array( 'g' => 'Relax', 'gz' => 'Relax', 'sid' => 'rx_' . $sl, 'sl' => $nm, 't' => $nm . ( $gz > 0 ? ' (' . $n . ' von ' . $gz . ( 'minuten' === $cz['art'] ? ' Min.' : '' ) . ')' : '' ), 'ok' => $gz > 0 ? $n >= $gz : $n > 0, 'u' => mxco_url( array( 'ansicht' => 'zaehler', 'z' => $sl ) ), 'k' => '', 'z' => $sl, 'zn' => $n, 'zg' => $gz );
		}
	}
	$n2 = array(); $rx = function_exists( 'mxz_c' ) && ( mxz_c( 'atem' ) || mxz_c( 'meditation' ) );
	foreach ( $o as $x ) {
		$sid = (string) ( $x['sid'] ?? '' ); $sl = (string) ( $x['sl'] ?? '' );
		if ( 'nl_m2' === $sid ) { continue; } // „Traum eingetragen“ steht schon im Nachtlabor
		if ( 'wb_woche' === $sid ) { continue; } // gleiche Erkennung wie „Wochen-Journal geschrieben“
		if ( $rx && 0 === strpos( $sid, 'tr_' ) && 'Geatmet oder meditiert' === $sl ) { continue; } // Atmen und Meditieren stehen einzeln in Relax
		$x['gz'] = mxht_gz( $x );
		if ( 0 === strpos( $sid, 'tr_' ) && 'Entspannungsübung gemacht' === $sl ) { $x['t'] = 'Hypnose-Entspannung gemacht'; $x['sl'] = 'Hypnose-Entspannung (Entspannungsübung) gemacht'; }
		elseif ( 'nl_a5' === $sid ) { $x['t'] = 'Intention gesetzt'; $x['sl'] = 'Intention für die Nacht gesetzt'; }
		elseif ( 'nl_n1' === $sid ) { $x['t'] = 'Wecker-Plan genutzt'; $x['sl'] = 'Wecker-Plan genutzt (selbst abhaken)'; }
		$n2[] = $x;
	}
	$o = $n2;
	return $c[ $ck ] = $o;
}
// Was die Person in den Einstellungen für ihre Liste gewählt hat (sid => 1/0). Nicht gewählt: Standard (neue Punkte aus, alle anderen an).
function mxht_wahl( $uid ) { $m = get_user_meta( $uid, 'mxht_sel', true ); return is_array( $m ) && is_array( $m['s'] ?? null ) ? $m['s'] : array(); }
function mxht_sichtbar( $x, $w ) { $sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid ) { return true; } if ( 'rl_wechsel' === $sid && ! isset( $w['rl_wechsel'] ) && ( isset( $w['rl_bruch'] ) || isset( $w['rl_sprung'] ) ) ) { return ! empty( $w['rl_bruch'] ) || ! empty( $w['rl_sprung'] ); } /* früher zwei Punkte, jetzt einer */ return isset( $w[ $sid ] ) ? (bool) $w[ $sid ] : empty( $x['aus'] ); }
// Punkte, die für den Rest der Woche aus der Liste verschwinden, sobald sie erledigt sind (die Frage an FLUX geht nur einmal pro Woche).
function mxht_weg( $x ) { return 'wb_flux' === (string) ( $x['sid'] ?? '' ) && ! empty( $x['ok'] ); }
function mxht_items( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$heute = current_time( 'Y-m-d' ); $w = mxht_wahl( $uid ); $o = array();
	foreach ( mxht_items_roh( $uid ) as $x ) { if ( mxht_sichtbar( $x, $w ) && ! mxht_weg( $x ) ) { $o[] = $x; } }
	$man = get_user_meta( $uid, 'mxht_man', true ); $man = is_array( $man ) ? (array) ( $man[ $heute ] ?? array() ) : array();
	foreach ( $o as $i => $x ) { $o[ $i ]['key'] = substr( md5( $x['g'] . '|' . $x['t'] ), 0, 10 ); $o[ $i ]['man'] = false; if ( ! $x['ok'] && isset( $man[ $o[ $i ]['key'] ] ) ) { $o[ $i ]['ok'] = true; $o[ $i ]['man'] = true; } }
	return $c[ $uid ] = apply_filters( 'mxht_items', $o, $uid );
}
// Stand aus „Tag durchgehen“: was dort auf „Heute nicht“ oder „Später“ steht, gilt hier genauso
function mxht_dl( $x, $uid = 0 ) {
	static $c = array(); $uid = $uid ? $uid : get_current_user_id(); if ( ! $uid || ! function_exists( 'mxdl_lauf' ) || ! empty( $x['ok'] ) ) { return ''; }
	if ( ! isset( $c[ $uid ] ) ) { $c[ $uid ] = mxdl_lauf( $uid ); } $id = mxdl_id( $x );
	if ( in_array( $id, $c[ $uid ]['nein'], true ) ) { return 'nein'; }
	return ( in_array( $id, $c[ $uid ]['lat'], true ) || in_array( $id, $c[ $uid ]['sp'], true ) ) ? 'sp' : '';
}
function mxht_tick( $x ) { return '<button type="button" class="mxht-tick" data-k="' . esc_attr( $x['key'] ?? '' ) . '" data-ok="' . ( $x['ok'] ? '1' : '0' ) . '" data-man="' . ( ! empty( $x['man'] ) ? '1' : '0' ) . '" aria-label="Abhaken">' . ( $x['ok'] ? '✅' : '⚪' ) . '</button>'; }
// Abhaken von Hand setzen oder zurücknehmen (gemeinsam genutzt von der Liste und vom Durchlauf)
function mxht_manuell( $uid, $k, $v ) {
	$k = preg_replace( '/[^a-f0-9]/', '', (string) $k ); if ( '' === $k ) { return false; }
	$d = current_time( 'Y-m-d' ); $m = get_user_meta( $uid, 'mxht_man', true ); $t = is_array( $m ) ? (array) ( $m[ $d ] ?? array() ) : array();
	if ( $v ) { $t[ $k ] = 1; } else { unset( $t[ $k ] ); }
	update_user_meta( $uid, 'mxht_man', array( $d => $t ) );
	foreach ( mxht_items( $uid ) as $x ) { if ( ( $x['key'] ?? '' ) === $k && isset( $x['pr'] ) ) { mxht_pr_schreiben( $uid, $x['pr'], $v ? 'tick' : 'untick' ); } }
	return true;
}
add_action( 'wp_ajax_mxht_tick', function () {
	check_ajax_referer( 'mxht', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	if ( ! mxht_manuell( $uid, $_POST['k'] ?? '', ! empty( $_POST['v'] ) ) ) { wp_send_json_error(); }
	wp_send_json_success();
} );
// Daily im Logbuch: Haken oder Zählstand von hier aus eintragen (gleiche Felder wie im Logbuch)
function mxht_pr_schreiben( $uid, $nm, $aktion ) {
	if ( ! function_exists( 'mxtb_set' ) ) { return 0; } $d = current_time( 'Y-m-d' ); $e = get_user_meta( $uid, 'mxtb_e', true ); $e = is_array( $e ) ? $e : array();
	$x = isset( $e[ $d ] ) && is_array( $e[ $d ] ) ? $e[ $d ] : array(); $x += array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array() ); $f = (array) $x['f']; $pt = (array) ( $f['pr_tun'] ?? array() ); $pn = isset( $f['pr_n'] ) && is_array( $f['pr_n'] ) ? $f['pr_n'] : array();
	$st = mxtb_set(); $g = (int) ( $st['prx'][ $nm ] ?? 0 ); $n = (int) ( $pn[ $nm ] ?? 0 );
	if ( 'plus' === $aktion ) { $n = min( 999, $n + 1 ); $pn[ $nm ] = $n; if ( $g >= 2 && $n >= $g && ! in_array( $nm, $pt, true ) ) { $pt[] = $nm; } }
	elseif ( 'tick' === $aktion ) { if ( ! in_array( $nm, $pt, true ) ) { $pt[] = $nm; } }
	else { $pt = array_values( array_diff( $pt, array( $nm ) ) ); }
	$f['pr_tun'] = array_values( $pt ); if ( $pn ) { $f['pr_n'] = $pn; } $x['f'] = $f; $e[ $d ] = $x; ksort( $e ); update_user_meta( $uid, 'mxtb_e', $e ); if ( function_exists( 'mxtb_cache_leer' ) ) { mxtb_cache_leer( $uid ); } return $n;
}
add_action( 'wp_ajax_mxht_plus', function () {
	check_ajax_referer( 'mxht', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$k = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['k'] ?? '' ) );
	foreach ( mxht_items( $uid ) as $x ) { if ( ( $x['key'] ?? '' ) === $k && isset( $x['pr'] ) && isset( $x['zg'] ) ) { wp_send_json_success( array( 'n' => mxht_pr_schreiben( $uid, $x['pr'], 'plus' ) ) ); } }
	wp_send_json_error();
} );
function mxht_js( $force = false ) {
	static $f = false; if ( $f && ! $force ) { return ''; } $f = true;
	return '<script>(function(){if(window.mxhtJs)return;window.mxhtJs=1;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxht' ) ) . ';function cnt(){var p=document.getElementById("mxht");if(!p)return;var all=p.querySelectorAll("ul li").length,d=p.querySelectorAll("ul li.ok").length,o=all-d,s=p.querySelector(".mxht-kopf span");if(s)s.textContent=d+" von "+all+" erledigt";var b=p.querySelector(".mxht-bar i");if(b)b.style.width=Math.round(100*d/Math.max(all,1))+"%";var n=document.querySelector(".mxht-k .n");if(n)n.textContent=o?o+" offen":"✅ Alles geschafft";document.querySelectorAll(".mxht-k small,.mxht-t small:first-of-type").forEach(function(e){e.innerHTML=e.innerHTML.replace(/\d+ von \d+/,d+" von "+all).replace(/^\d+ offen/,o+" offen")});var kb=document.querySelector(".mxht-k .mxht-bar i");if(kb)kb.style.width=Math.round(100*d/Math.max(all,1))+"%"}document.addEventListener("click",function(e){var pb=e.target.closest&&e.target.closest(".mxht-prp");if(pb){e.preventDefault();var li=pb.closest("li");if(!li)return;var g=+li.getAttribute("data-g")||0,nn=(+li.getAttribute("data-n")||0)+1;li.setAttribute("data-n",nn);var tt=li.querySelector(".tt");if(tt)tt.textContent=tt.textContent.replace(/\(\d+ von/,"("+nn+" von");if(g>0&&nn>=g&&!li.classList.contains("ok")){li.classList.add("ok");var ic=li.querySelector(".mxht-tick");if(ic){ic.textContent="✅";ic.setAttribute("data-ok","1")}cnt()}var f2=new FormData();f2.append("action","mxht_plus");f2.append("n",N);f2.append("k",pb.getAttribute("data-k"));fetch(U,{method:"POST",body:f2,credentials:"same-origin"}).catch(function(){});return}var b=e.target.closest&&e.target.closest(".mxht-tick");if(!b)return;e.preventDefault();var ok=b.getAttribute("data-ok")==="1",man=b.getAttribute("data-man")==="1";if(ok&&!man)return;var v=ok?0:1,k=b.getAttribute("data-k");document.querySelectorAll(".mxht-tick").forEach(function(t){if(t.getAttribute("data-k")!==k)return;t.setAttribute("data-ok",v);t.setAttribute("data-man",v?"1":"0");t.textContent=v?"✅":"⚪";var li=t.closest("li");if(li){li.classList.toggle("ok",!!v);if(v&&li.parentNode.classList.contains("mxht-mini")===false)li.parentNode.appendChild(li)}});cnt();var f=new FormData();f.append("action","mxht_tick");f.append("n",N);f.append("k",k);f.append("v",v);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})})})();</script>';
}
function mxht_zahlen( $uid ) { $m = 0; $ok = 0; foreach ( mxht_items( $uid ) as $x ) { $m++; if ( $x['ok'] ) { $ok++; } } return (array) apply_filters( 'mxht_zahlen', array( $ok, $m, $m - $ok ), $uid ); } // mit Check-in: Zeilen plus übrige Kacheln (modules/111-checkin.php)
// Abzeichen „Mein Tag“ in den Menüs: offene Punkte, dieselbe Zahl wie auf der Seite; dort hält es zaehl() (modules/99-dein-tag.php) beim Abhaken aktuell
function mxht_abzeichen( $uid ) {
	try { $n = max( 0, (int) ( mxht_zahlen( $uid )[2] ?? 0 ) ); } catch ( \Throwable $e ) { return ''; }
	return '<em data-mxtz' . ( $n ? '>' . $n : ' class="ok">&#10003;' ) . '</em>';
}

function mxht_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>.mxht-dl{font-style:normal;font-size:11px;font-weight:700;margin-left:6px;padding:1px 7px;border-radius:9px;background:#e7e2f6;color:#5a4a8f;white-space:nowrap}li.mxht-nein:not(.ok) .tt{opacity:.5;text-decoration:line-through}li.mxht-nein:not(.ok) .mxht-tick{opacity:.45}li.ok .mxht-dl{display:none}'
	. '.mxht{border:2px solid #7c4dff;border-radius:20px;background:#f5f3fb;color:#14112b;margin:0 0 14px;padding:14px 16px 8px;line-height:1.35}.mxht[hidden]{display:none}'
	. '.mxht-set{margin:8px 0 6px;text-align:center;font-size:13.5px}.mxht-set a{color:#4b2fd0;font-weight:700;text-decoration:none}'
	. '.mxht-kopf{display:flex;justify-content:space-between;align-items:baseline;gap:10px}.mxht-kopf b{font-size:18px}.mxht-kopf span{font-size:14px;font-weight:700;color:#4b2fd0}'
	. '.mxht-bar{display:block;height:8px;border-radius:99px;background:#e0d9f7;overflow:hidden;margin:8px 0 6px}.mxht-bar i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#c9a13b);transition:width .4s}'
	. '.mxht ul{list-style:none;margin:0;padding:0}.mxht li{display:flex;align-items:center;gap:8px;border-top:1px solid #e0d9f7;padding:0}'
	. '.mxht li a.mxht-a{display:flex;align-items:center;gap:10px;padding:11px 0;min-height:46px;color:#14112b!important;text-decoration:none!important;font-size:16px}'
	. '.mxht li .ic{flex:none;font-size:19px;line-height:1}.mxht li .tt{flex:1}.mxht li .tag{flex:none;font-size:11.5px;font-weight:700;color:#4b2fd0;background:#e6e0fa;border-radius:999px;padding:3px 9px;white-space:nowrap}'
	. '.mxht li.ok a.mxht-a{opacity:.55}.mxht li.ok .tt{text-decoration:line-through}.mxht li.ok .tag{background:#ece9f6;color:#6b6585}'
	. '.mxht li form{margin:0;flex:none}.mxht li form button{min-width:52px;min-height:38px;border-radius:12px;border:0;background:#7c4dff;color:#fff;font-weight:800;font-size:15px;cursor:pointer}'
	. '.mxht li .mxht-go{flex:none;display:flex;align-items:center;justify-content:center;width:36px;min-height:36px;border-radius:12px;background:#e6e0fa;color:#4b2fd0!important;font-size:22px;font-weight:800;text-decoration:none!important;line-height:1}.mxht li button.mxht-prp,.mxht li button.mxht-prp:hover,.mxht li button.mxht-prp:focus{display:block!important;flex:0 0 56px!important;width:56px!important;min-width:56px!important;max-width:56px!important;margin:0!important;padding:0!important;min-height:38px;border-radius:12px;border:0;background:#7c4dff!important;color:#fff!important;font-weight:800;font-size:15px;cursor:pointer;box-shadow:none}.mxht li a.mxht-a{flex:1 1 0!important;min-width:0!important}.mxht li .tt{min-width:0;overflow-wrap:break-word;word-break:normal}'
	. '.mxht-grp{margin:12px 0 0}.mxht .mxht-gk,.mxht .mxht-gk:hover{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 12px;border-radius:12px;background:#e6e0fa;color:#2a1670!important;text-decoration:none!important}.mxht .mxht-gk b{font-size:15px}.mxht .mxht-gk small{font-size:12.5px;font-weight:700;color:#4b2fd0}.mxht a.mxht-gk:after{content:"\\203A";font-size:20px;font-weight:800;margin-left:6px}.mxht-grp>ul{margin-top:2px!important}.mxht:not(.voll) .mxht-gok{display:none}'
	. '.mxht-leer{margin:8px 0 10px;font-weight:700}.mxht-alle,.mxht-alle:hover,.mxht-alle:focus{display:block;width:100%;margin:6px 0 8px;min-height:40px;border-radius:12px;border:1px solid #b9a6f5!important;background:#fff!important;color:#4b2fd0!important;font-weight:700;font-size:15px;cursor:pointer;box-shadow:none!important}'
	. '.mxa .mxa-gruss,.mxht-gruss{padding:12px 18px;border-radius:18px;background:radial-gradient(260px 100px at 95% 0,rgba(124,77,255,.45),transparent 70%),#0b0720;border:1px solid rgba(255,255,255,.14);color:#fff;margin:0 0 12px;font-size:16px;line-height:1.3}.mxa-gruss b,.mxht-gruss b{color:#fff;font-size:18px}.mxa-gruss span,.mxht-gruss span{color:#cfc8ff}'
	. '.mxht-t{display:block;border:2px solid #7c4dff;border-radius:16px;background:#f5f3fb;color:#14112b!important;padding:10px 12px;min-width:0;box-sizing:border-box}.mxht-t b{display:block;font-size:16px}.mxht-t small{display:block;font-size:13px;color:#4b2fd0;font-weight:700;margin:2px 0}.mxht-t ul{list-style:none;margin:6px 0 0;padding:0}.mxht-t li{font-size:14px;padding:3px 0;border-top:1px solid #e0d9f7}.mxht-t li a{color:#14112b!important;text-decoration:none!important}.mxht-t button{margin-top:6px;width:100%;min-height:38px;border-radius:12px;border:0;background:#7c4dff;color:#fff;font-weight:700;cursor:pointer}'
	. '@media(min-width:900px){.mxtg-g.mxtg-g3{grid-template-columns:repeat(5,minmax(0,1fr));gap:5px}.mxtg-g.mxtg-g3>:first-child{grid-column:span 3}.mxtg-g.mxtg-g3>.mxtg-rs{grid-column:span 2;gap:5px}.mxtg-g3 .mxht-t{padding:6px 10px}.mxtg-g3 .mxht-t small{margin:0}.mxtg-g3 .mxht-t ul{margin:3px 0 0}.mxtg-g3 .mxht-t li{padding:2px 0;font-size:13.5px}.mxht-t li{display:flex;align-items:center;gap:4px}.mxht-t li a{flex:1;min-width:0;color:#14112b!important;text-decoration:none!important}.mxht-t li.ok a{opacity:.55;text-decoration:line-through!important}.mxht-t .mxht-tick,.mxht-t .mxht-tick:hover,.mxht-t .mxht-tick:focus,.mxht-t .mxht-tick:active{font-size:16px!important;width:26px!important;min-width:26px!important;max-width:26px!important;flex:0 0 26px!important;height:24px!important;padding:0!important}.mxtg-g3 .mxht-t button{margin-top:6px;padding:6px 10px;min-height:0;font-size:14px}.mxtg-g3 .mxtg-kompakt{padding:6px 10px}.mxtg-g3 .mxtg-kk .mxk-btn{min-height:30px;margin:3px 0 0;padding:4px 8px}.mxtg-g3 .mxtg-ch .mxtg-mb{margin:3px 0 1px}.mxtg-rs{gap:6px}}@media(max-width:899px){.mxtg-g3>.mxht-t,.mxtg-g3>.mxtg-rs{grid-column:1/-1}}'
	. '.mxht-k .t{font-size:13px;font-weight:700;color:#cfc8ff}.mxht-k .n{font-size:22px!important}.mxht-k .mxht-bar{display:block;width:100%;height:7px;border-radius:6px;background:rgba(255,255,255,.18);overflow:hidden;margin-top:4px}.mxht-k .mxht-bar i{display:block;height:100%;background:#f3d27a}.mxht-pf{position:absolute;top:10px;right:10px;width:30px;height:30px;border-radius:50%;background:#f3d27a;color:#0b0720;font-size:18px;font-weight:800;display:flex;align-items:center;justify-content:center;transition:transform .2s}.mxht-pf:before{content:"";width:9px;height:9px;border-right:3px solid #0b0720;border-bottom:3px solid #0b0720;transform:rotate(45deg);margin-top:-4px}.mxht-k.auf .mxht-pf{transform:rotate(180deg)}.mxht-tx{font-size:13px;font-weight:700;color:#f3d27a;margin-top:4px}.mxht-zu{display:block;margin:12px auto 0;padding:10px 18px;border-radius:14px;border:2px solid #f3d27a;background:#fff;color:#0b0720;font-weight:700;font-size:15px;cursor:pointer;font-family:inherit}'
	. '.mxht-k{justify-content:center;align-items:flex-start;border-radius:22px;border:2px solid #f3d27a;background:radial-gradient(160px 80px at 95% 0,rgba(124,77,255,.5),transparent 70%),#0b0720;color:#fff;width:100%;font-family:inherit}.mxht-k b{font-size:16px;color:#fff;line-height:1.2}.mxht-k small{font-size:13px;color:#cfc8ff}.mxht-k .n{font-size:26px;font-weight:800;color:#f3d27a;line-height:1}'
	. '.mxht-hi{display:flex;flex-direction:column;justify-content:center;gap:4px;padding:14px;border-radius:22px;background:radial-gradient(200px 90px at 95% 0,rgba(124,77,255,.5),transparent 70%),#0b0720;border:1px solid rgba(255,255,255,.14);color:#fff;box-sizing:border-box}.mxht-hi b{font-size:22px;line-height:1.15;color:#fff}.mxht-hi span{font-size:14px;color:#cfc8ff}.mxht-k{display:flex;flex-direction:column;align-items:stretch;gap:3px;padding:10px 12px;position:relative;cursor:default;text-align:left}.mxht-kb{display:flex;flex-direction:column;align-items:flex-start;gap:1px;background:none;border:0;padding:0;margin:0;color:inherit;font-family:inherit;text-align:left;cursor:pointer;width:100%}.mxht-kb .n{font-size:20px!important;font-weight:800;line-height:1.1}.mxht-kb small{font-size:12px}.mxht-k .mxht-tick,.mxht .mxht-tick,.mxht-tick,.mxht-tick:hover,.mxht-tick:focus,.mxht-tick:active{display:inline-flex!important;align-items:center;justify-content:center;width:34px!important;max-width:34px!important;min-width:34px!important;flex:0 0 34px!important;height:36px!important;box-sizing:border-box!important;font-size:22px!important;line-height:1!important;letter-spacing:0;text-indent:0;overflow:visible;background:none!important;border:0!important;box-shadow:none!important;outline:none!important;padding:0 6px 0 0!important;margin:0!important;font-size:22px;line-height:1;min-width:34px;min-height:36px;cursor:pointer;color:inherit!important;-webkit-tap-highlight-color:transparent}.mxht-k .mxht-mini .mxht-tick,.mxht-k .mxht-mini .mxht-tick:hover,.mxht-k .mxht-mini .mxht-tick:focus,.mxht-k .mxht-mini .mxht-tick:active{font-size:17px!important;width:26px!important;max-width:26px!important;min-width:26px!important;flex:0 0 26px!important;height:26px!important}.mxht-k ul.mxht-mini li>a{flex:1 1 auto!important;min-width:0!important;width:auto!important;display:flex!important}.mxht-k ul.mxht-mini li>a b{display:block!important;min-width:0}.mxht li.ok .mxht-tick{opacity:.7}.mxht-k ul.mxht-mini{list-style:none!important;margin:4px 0 0!important;padding:0!important;width:100%}.mxht-k ul.mxht-mini li{list-style:none!important;margin:0!important;padding:0!important}.mxht-k ul.mxht-mini li:before,.mxht-k ul.mxht-mini li::marker{content:none!important}.mxht-k .mxht-kb,.mxht-k .mxht-kb:hover,.mxht-k .mxht-kb:focus,.mxht-k .mxht-kb:active,.mxht-k .mxht-tx,.mxht-k .mxht-tx:hover,.mxht-k .mxht-tx:focus,.mxht-k .mxht-tx:active{background:none!important;box-shadow:none!important;outline:none!important;-webkit-tap-highlight-color:transparent}.mxht-k .mxht-kb,.mxht-k .mxht-kb:hover,.mxht-k .mxht-kb:focus,.mxht-k .mxht-kb:active{color:inherit!important}.mxht-k .mxht-tx,.mxht-k .mxht-tx:hover,.mxht-k .mxht-tx:focus{color:#8a6410!important}.mxht-mini li{display:flex;align-items:center;gap:6px;border-top:1px solid rgba(27,21,51,.1);min-height:30px}.mxht-mini a{flex:1;min-width:0;display:flex;align-items:center;gap:6px;color:#1b1533!important;text-decoration:none!important;font-size:13px;padding:3px 0}.mxht-mini a b{color:#1b1533!important;font-size:13px!important;line-height:1.3;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxht-mini form{margin:0;flex:none}.mxht-mini form button{min-width:40px;min-height:26px;border-radius:9px;border:0;background:#7c4dff;color:#fff;font-weight:800;font-size:13px;cursor:pointer}.mxht-k .mxht-tx{background:none;border:0;padding:4px 0 0;text-align:left;cursor:pointer;font-family:inherit}.mxtg-g>.mxht-k{height:100%;box-sizing:border-box;background:#fbf6e6;border:1px solid rgba(201,161,59,.6);border-radius:16px;color:#1b1533}.mxtg-g>.mxht-k .t{color:#1b1533}.mxtg-g>.mxht-k .n{color:#8a6410}.mxtg-g>.mxht-k small{color:#4b4560}.mxtg-g>.mxht-k .mxht-bar{background:rgba(27,21,51,.14)}.mxtg-g>.mxht-k .mxht-bar i{background:#c9a13b}.mxtg-g>.mxht-k .mxht-tx{color:#8a6410}.mxht-k .t{padding-right:38px}.mxa-top.mxht-top{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:10px;margin-bottom:14px;align-items:stretch}'
	. '</style>';
}

function mxht_zeile( $x ) {
	$zk = mxht_zk(); $z = (string) ( $x['z'] ?? '' ); $cz = ( '' !== $z && function_exists( 'mxz_c' ) ) ? mxz_c( $z ) : null;
	$da = ( isset( $x['zg'] ) ? ' data-g="' . (int) $x['zg'] . '" data-n="' . (int) ( $x['zn'] ?? 0 ) . '"' : '' ) . ( $cz ? ' data-z="1"' : '' );
	$dl = mxht_dl( $x );
	$h = '<li class="' . ( $x['ok'] ? 'ok' : ( 'nein' === $dl ? 'mxht-nein' : '' ) ) . '"' . $da . '>' . mxht_tick( $x ) . '<a class="mxht-a" href="' . esc_url( $x['u'] ) . '"><span class="tt">' . esc_html( $x['t'] ) . '</span>' . ( '' !== $dl ? '<em class="mxht-dl">' . ( 'nein' === $dl ? 'heute nicht' : 'später' ) . '</em>' : '' ) . '</a>';
	$sl = $zk[ $x['k'] ] ?? '';
	if ( $cz && function_exists( 'mxz_form' ) && in_array( $cz['art'], array( 'tipp', 'minuten' ), true ) ) {
		$h .= mxz_form( 'mxz_plus', $cz, 'minuten' === $cz['art'] ? '+5 Min.' : '+1', '', array( 'art' => 'a', 'wert' => 5, 'zurueck' => home_url( add_query_arg( null, null ) ) ) );
	} elseif ( isset( $x['pr'], $x['zg'] ) ) {
		$h .= '<button type="button" class="mxht-prp" data-k="' . esc_attr( $x['key'] ) . '" aria-label="Eins hochzählen">+1</button>';
	} elseif ( '' !== $sl && ! $x['ok'] && function_exists( 'mxz_c' ) && function_exists( 'mxz_form' ) && ( $c = mxz_c( $sl ) ) && 'tipp' === $c['art'] ) {
		$h .= mxz_form( 'mxz_plus', $c, '+1', '', array( 'art' => 'a', 'zurueck' => home_url( add_query_arg( null, null ) ) ) );
	}
	return $h . '<a class="mxht-go" href="' . esc_url( $x['u'] ) . '" aria-label="Zum Bereich: ' . esc_attr( $x['t'] ) . '" title="Zum Bereich">&rsaquo;</a></li>';
}
// Punkte nach Bereichen (Kacheln der Startseite) in fester Reihenfolge: array( Gruppe => Punkte ), pro Gruppe zuerst Offenes
function mxht_gruppiert( $uid ) {
	$gr = array(); foreach ( mxht_items( $uid ) as $x ) { $gr[ mxht_gz( $x ) ][] = $x; }
	$o = array(); foreach ( array_keys( mxht_gruppen() ) as $g ) { if ( ! empty( $gr[ $g ] ) ) { $o[ $g ] = $gr[ $g ]; unset( $gr[ $g ] ); } }
	foreach ( $gr as $g => $l ) { $o[ $g ] = $l; }
	foreach ( $o as $g => $l ) { $off = array(); $nn = array(); $fer = array(); foreach ( $l as $x ) { if ( $x['ok'] ) { $fer[] = $x; } elseif ( 'nein' === mxht_dl( $x, $uid ) ) { $nn[] = $x; } else { $off[] = $x; } } $o[ $g ] = array_merge( $off, $nn, $fer ); }
	return $o;
}
function mxht_zeilen( $uid ) {
	$ic = mxht_gruppen(); $h = ''; $hf = ''; $alle = 0; $fertig = 0;
	foreach ( mxht_gruppiert( $uid ) as $g => $l ) {
		$ok = 0; foreach ( $l as $x ) { if ( $x['ok'] ) { $ok++; } } $alle += count( $l ); $u = mxht_gz_url( $g );
		$kopf = esc_html( ( $ic[ $g ] ?? '•' ) . ' ' . ( function_exists( 'mxdd_gname' ) ? mxdd_gname( $g ) : $g ) );
		$g_h = '<div class="mxht-grp' . ( $ok === count( $l ) ? ' mxht-gok' : '' ) . '"><' . ( '' !== $u ? 'a href="' . esc_url( $u ) . '"' : 'span' ) . ' class="mxht-gk"><b>' . $kopf . '</b><small>' . (int) $ok . ' von ' . count( $l ) . '</small></' . ( '' !== $u ? 'a' : 'span' ) . '><ul>';
		if ( $ok === count( $l ) ) { $fertig++; }
		foreach ( $l as $x ) { $g_h .= mxht_zeile( $x ); }
		$g_h .= '</ul></div>';
		if ( $ok === count( $l ) ) { $hf .= $g_h; } else { $h .= $g_h; }
	}
	if ( function_exists( 'mxse_url' ) ) { $h .= '<p class="mxht-set"><a href="' . esc_url( mxse_url( array( 'k' => 'heute' ) ) ) . '">⚙️ Was soll hier stehen?</a></p>'; }
	if ( $fertig > 0 ) { $h .= '<button type="button" class="mxht-alle" onclick="var p=this.closest(\'.mxht\');p.classList.toggle(\'voll\');this.textContent=p.classList.contains(\'voll\')?\'Erledigte Bereiche ausblenden\':\'Erledigte Bereiche anzeigen (' . (int) $fertig . ')\'">Erledigte Bereiche anzeigen (' . (int) $fertig . ')</button><div class="mxht-fb">' . $hf . '</div>'; }
	return $h;
}
function mxht_panel( $uid, $verborgen = false, $id = 'mxht' ) {
	list( $ok, $m, $offen ) = mxht_zahlen( $uid ); if ( ! $m ) { return ''; }
	$pct = $m ? (int) round( 100 * $ok / $m ) : 0;
	$js = '<script>(function(){var p=document.getElementById("' . $id . '");if(!p||p.getAttribute("data-js"))return;p.setAttribute("data-js","1");if(location.hash==="#mxht"){p.hidden=false}document.addEventListener("submit",function(e){var f=e.target;if(!f||!f.closest||!f.closest("#' . $id . ' li"))return;var li=f.closest("li");var cz=li.hasAttribute("data-z"),g=+li.getAttribute("data-g")||0,nn=(+li.getAttribute("data-n")||0),w=f.querySelector("[name=wert]");if(cz){nn+=(w&&w.value&&li.querySelector(".tt").textContent.indexOf("Min")>-1)?(+w.value||1):1;li.setAttribute("data-n",nn);var tt=li.querySelector(".tt");if(tt)tt.textContent=tt.textContent.replace(/\(\d+ von/,"("+nn+" von");if((g>0&&nn<g)||li.classList.contains("ok"))return}setTimeout(function(){li.classList.add("ok");var ic=li.querySelector(".mxht-tick");if(ic){ic.textContent="✅";ic.setAttribute("data-ok","1")}var fm=li.querySelector("form");if(fm&&!cz)fm.remove();var ul=li.parentNode;ul.appendChild(li);var all=ul.children.length,d=ul.querySelectorAll("li.ok").length;var s=p.querySelector(".mxht-kopf span");if(s)s.textContent=d+" von "+all+" erledigt";var b=p.querySelector(".mxht-bar i");if(b)b.style.width=Math.round(100*d/all)+"%"},350)},true)})();</script>';
	return mxht_css() . '<section class="mxht" id="' . esc_attr( $id ) . '"' . ( $verborgen ? ' hidden' : '' ) . '><div class="mxht-kopf"><b>Heute für dich</b><span>' . (int) $ok . ' von ' . (int) $m . ' erledigt</span></div><span class="mxht-bar"><i style="width:' . $pct . '%"></i></span>'
		. ( 0 === $offen ? '<p class="mxht-leer">Alles geschafft für heute. Schön!</p>' : '' ) . ( function_exists( 'mxdl_start_html' ) ? mxdl_start_html( $offen ) : '' ) . mxht_zeilen( $uid ) . '</section>' . $js . mxht_js();
}

// Computer-Testansicht der Startseite: große Kachel mit allen offenen Punkten des Tages, nach Bereichen, direkt sichtbar (nichts zum Aufklappen)
function mxht_offen_kachel( $uid, $max = 0 ) {
	list( $ok, $m, $offen ) = mxht_zahlen( $uid ); if ( ! $m ) { return ''; }
	$ic = mxht_gruppen(); $g_h = ''; $nein = 0;
	foreach ( mxht_gruppiert( $uid ) as $g => $l ) {
		if ( $max > 0 && 'Zähler' === $g ) { continue; } $off = array(); $n_off = 0; foreach ( $l as $x ) { if ( ! $x['ok'] ) { if ( 'nein' === mxht_dl( $x, $uid ) ) { $nein++; } else { $off[] = $x; $n_off++; } } } if ( ! $off ) { continue; }
		$u = mxht_gz_url( $g ); $kopf = '<b>' . esc_html( ( $ic[ $g ] ?? '•' ) . ' ' . $g ) . '</b><small>' . ( $n_off ? $n_off . ' offen' : 'heute nicht' ) . '</small>';
		$g_h .= '<div class="mxt-g">' . ( '' !== $u ? '<a class="mxt-gk" href="' . esc_url( $u ) . '">' . $kopf . '</a>' : '<span class="mxt-gk">' . $kopf . '</span>' ) . '<ul>';
		$mehr = 0; // alle offenen Punkte zeigen, kein „+ n weitere“-Link mehr (der führte von der Übersicht weg); lange Listen scrollen in der Spalte
		foreach ( $off as $x ) { $g_h .= mxht_zeile( $x ); }
		if ( $mehr > 0 ) { $g_h .= '<li class="mxt-mehr">' . ( '' !== $u ? '<a href="' . esc_url( $u ) . '">+ ' . $mehr . ' weitere</a>' : '+ ' . $mehr . ' weitere' ) . '</li>'; }
		$g_h .= '</ul></div>';
	}
	$pct = (int) round( 100 * $ok / max( 1, $m ) );
	$h = '<section class="mxn-todo" id="mxn-todo" data-m="' . (int) $m . '" data-ok0="' . (int) $ok . '"><div class="mxt-kopf"><b>&#128203; Heute noch offen</b><span class="mxt-n">' . (int) $ok . ' von ' . (int) $m . ' erledigt' . ( $nein ? ' · ' . (int) $nein . ' heute nicht' : '' ) . '</span>' . ( $max > 0 ? '<span class="mxt-pg"><button type="button" data-d="-1" aria-label="zurück">&lsaquo;</button><button type="button" data-d="1" aria-label="weiter">&rsaquo;</button></span>' : '' ) . '</div><span class="mxt-bar"><i style="width:' . $pct . '%"></i></span>'
		. ( '' !== $g_h ? '<div class="mxt-liste">' . $g_h . '</div>' : '<p class="mxt-leer">Alles geschafft für heute. Schön!</p>' ) . '</section>';
	$js = '<script>(function(){var t=document.getElementById("mxn-todo");if(!t||t.getAttribute("data-js"))return;t.setAttribute("data-js","1");var m=+t.getAttribute("data-m"),o0=+t.getAttribute("data-ok0");function z(){var d=o0+t.querySelectorAll("li.ok").length,nn=t.querySelectorAll("li.mxht-nein:not(.ok)").length,n=t.querySelector(".mxt-n"),b=t.querySelector(".mxt-bar i");if(n)n.textContent=d+" von "+m+" erledigt"+(nn?" · "+nn+" heute nicht":"");if(b)b.style.width=Math.round(100*d/Math.max(m,1))+"%"}document.addEventListener("click",function(e){if(e.target.closest&&(e.target.closest(".mxht-tick")||e.target.closest(".mxht-prp")))setTimeout(z,80)})})();</script>';
	$pg = $max > 0 ? '<script>(function(){var T=document.getElementById("mxn-todo");if(!T)return;var L=T.querySelector(".mxt-liste"),B=T.querySelectorAll(".mxt-pg button"),P=T.querySelector(".mxt-pg");if(!L)return;var seiten=[],cur=0;function mob(){return window.innerWidth<1000}function pn(){if(!P)return;var q=P.querySelector(".mxt-pn");if(!q){q=document.createElement("span");q.className="mxt-pn";P.insertBefore(q,P.querySelectorAll("button")[1])}var w=L.clientWidth+16,n=Math.max(1,Math.round((L.scrollWidth+16)/w)),c=Math.min(n,Math.round(L.scrollLeft/w)+1);P.style.display=n>1?"":"none";q.textContent=c+" / "+n}function spalten(){L.querySelectorAll(".mxt-cont").forEach(function(x){x.remove()});for(var it=0;it<8;it++){var cw=(L.clientWidth-16)/2+16,ins=0,last=null;var lis=L.querySelectorAll(".mxt-g li");for(var i=0;i<lis.length;i++){var li=lis[i];if(li.classList.contains("mxt-cont"))continue;var g=li.closest(".mxt-g"),c=Math.round(li.offsetLeft/cw);if(last&&last.g===g&&c!==last.c){var pv=li.previousElementSibling;if(!pv||!pv.classList.contains("mxt-cont")){var k=document.createElement("li");k.className="mxt-cont";var gk=g.querySelector(".mxt-gk b");k.textContent="\u21b3 "+(gk?gk.textContent:"")+" (weiter)";li.parentNode.insertBefore(k,li);ins=1;break}}last={g:g,c:c}}if(!ins)break}pn()}function bauen(){seiten=[];if(!mob()){L.classList.remove("mxt-s");T.querySelectorAll(".mxt-g").forEach(function(g){g.classList.remove("on")});spalten();return}L.classList.add("mxt-s");var gs=[].slice.call(T.querySelectorAll(".mxt-g"));gs.forEach(function(g){g.classList.add("on")});var s=[],sum=0;gs.forEach(function(g){var h=1+g.querySelectorAll("li").length;if(s.length&&sum+h>15){seiten.push(s);s=[];sum=0}s.push(g);sum+=h});if(s.length)seiten.push(s);if(cur>=seiten.length)cur=0;zeig()}function zeig(){T.querySelectorAll(".mxt-g").forEach(function(g){g.classList.remove("on")});(seiten[cur]||[]).forEach(function(g){g.classList.add("on")});if(P){P.style.display=seiten.length>1?"":"none";var q=P.querySelector(".mxt-pn");if(!q){q=document.createElement("span");q.className="mxt-pn";P.insertBefore(q,P.querySelectorAll("button")[1])}q.textContent=(cur+1)+" / "+seiten.length}}B.forEach(function(b){b.addEventListener("click",function(e){e.preventDefault();var d=+b.getAttribute("data-d");if(mob()){if(seiten.length>1){cur=(cur+d+seiten.length)%seiten.length;zeig()}}else{L.scrollBy({left:d*(L.clientWidth+16),behavior:"smooth"});setTimeout(pn,450)}})});bauen();setTimeout(bauen,400);window.addEventListener("resize",bauen);window.addEventListener("load",bauen);var tm;L.addEventListener("scroll",function(){clearTimeout(tm);tm=setTimeout(pn,120)})})();</script>' : '';
	$zu = '<script>(function(){var T=document.getElementById("mxn-todo");if(!T||T.getAttribute("data-zu"))return;T.setAttribute("data-zu","1");var K=T.querySelector(".mxt-kopf");if(!K)return;function lies(){try{return localStorage.getItem("mxt_zu")!=="0"}catch(e){return true}}function setze(z){T.classList.toggle("mxt-zu",z);K.setAttribute("aria-expanded",z?"false":"true");try{localStorage.setItem("mxt_zu",z?"1":"0")}catch(e){}}K.setAttribute("role","button");K.setAttribute("tabindex","0");K.addEventListener("click",function(e){if(e.target.closest(".mxt-pg"))return;setze(!T.classList.contains("mxt-zu"))});K.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();setze(!T.classList.contains("mxt-zu"))}});setze(lies())})();</script>';
	return mxht_css() . $h . $js . $pg . $zu . mxht_js( true );
}
// App und Handy: kleine Kachel oben, das Feld klappt darunter über die ganze Breite auf (standardmäßig offen)
function mxht_mini( $uid, $max = 3 ) {
	$o = array(); foreach ( mxht_items( $uid ) as $x ) { if ( ! $x['ok'] && 'nein' !== mxht_dl( $x, $uid ) ) { $o[] = $x; } }
	$h = '<ul class="mxht-mini">';
	foreach ( array_slice( $o, 0, $max ) as $x ) {
		$h .= '<li>' . mxht_tick( $x ) . '<a href="' . esc_url( $x['u'] ) . '"><b>' . esc_html( $x['t'] ) . '</b></a>';
		$sl = mxht_zk()[ $x['k'] ] ?? '';
		if ( '' !== $sl && function_exists( 'mxz_c' ) && function_exists( 'mxz_form' ) && ( $c = mxz_c( $sl ) ) && 'tipp' === $c['art'] ) {
			$h .= mxz_form( 'mxz_plus', $c, '+1', '', array( 'art' => 'a', 'zurueck' => home_url( add_query_arg( null, null ) ) ) );
		}
		$h .= '</li>';
	}
	return $h . '</ul>';
}
// App und Handy: helle Kachel (Kopf, die ersten offenen Punkte zum Abhaken), die Liste klappt darunter über die ganze Breite auf
function mxht_kachel( $uid ) {
	list( $ok, $m, $offen ) = mxht_zahlen( $uid ); if ( ! $m ) { return array( '', '' ); }
	$pct = $m ? (int) round( 100 * $ok / $m ) : 0;
	$se = function_exists( 'mxtg_serie' ) ? (int) mxtg_serie( $uid ) : 0;
	$k = '<div class="mxht-k" id="mxht-k" aria-expanded="false"><button type="button" class="mxht-kb" aria-controls="mxht"><span class="mxht-pf" aria-hidden="true"></span><span class="t">📋 Mein Tag</span><span class="n">' . ( $offen ? (int) $offen . ' offen' : '✅ Alles geschafft' ) . '</span><small>' . (int) $ok . ' von ' . (int) $m . ' erledigt</small></button><span class="mxht-bar"><i style="width:' . $pct . '%"></i></span>' . ( $offen ? mxht_mini( $uid, 3 ) . ( function_exists( 'mxdl_start_html' ) ? mxdl_start_html( $offen, true ) : '' ) : '' ) . '<button type="button" class="mxht-tx">Liste öffnen ▾</button></div>';
	$p = str_replace( '</section>', '<button type="button" class="mxht-zu">▴ Liste zuklappen</button></section>', mxht_panel( $uid, true, 'mxht' ) ) . '<script>(function(){var k=document.getElementById("mxht-k"),p=document.getElementById("mxht");if(!k||!p)return;var tx=k.querySelector(".mxht-tx");function st(){var o=!p.hidden;k.setAttribute("aria-expanded",o?"true":"false");k.classList.toggle("auf",o);var mi=k.querySelector("ul.mxht-mini"),dl=k.querySelector(".mxdl-start");if(mi)mi.style.display=o?"none":"";if(dl&&dl.parentNode)dl.parentNode.style.display=o?"none":"";if(tx)tx.textContent=o?"Liste schließen ▴":"Liste öffnen ▾"}function tg(){p.hidden=!p.hidden;st()}var kb=k.querySelector(".mxht-kb");if(kb)kb.addEventListener("click",tg);if(tx)tx.addEventListener("click",tg);var z=p.querySelector(".mxht-zu");if(z)z.addEventListener("click",function(){p.hidden=true;st();k.scrollIntoView({block:"center"})});k.addEventListener("submit",function(e){var li=e.target.closest&&e.target.closest("li");if(!li)return;setTimeout(function(){li.style.opacity=".45";var sp=li.querySelector("span");if(sp)sp.textContent="✅";var f=li.querySelector("form");if(f)f.remove()},350)},true);st()})();</script>';
	return array( mxht_css() . $k, $p );
}
function mxht_hallo( $uid ) {
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name;
	return mxht_css() . '<div class="mxht-hi"><b>Hallo ' . esc_html( $name ) . '</b><span>Schön, dass du da bist.</span>' . mxht_karte_btn( $uid ) . '</div>';
}
// Tageskarte als kleiner Knopf in der Hallo-Kachel; die Karte öffnet als Fenster darüber, die Kachel wird nicht größer
function mxht_karte_btn( $uid ) {
	if ( ! function_exists( 'mxtg_karte' ) || ! function_exists( 'mxtg_heute' ) ) { return ''; }
	$kk = mxtg_karte( mxtg_heute() ); if ( ! $kk ) { return ''; }
	$ed = function_exists( 'mxtg_daten' ) ? mxtg_daten( $uid ) : array(); $auf = ! empty( $ed[ mxtg_heute() ]['k'] );
	$css = '<style>.mxht-hi .mxht-kb,.mxht-gruss .mxht-kb{all:unset;box-sizing:border-box;align-self:flex-start;display:inline-block;margin:2px 0 0;padding:6px 13px;min-height:30px;border-radius:999px;border:1px solid rgba(201,161,59,.9);background:rgba(201,161,59,.22);color:#f3e2ab;font-family:inherit;font-weight:700;font-size:13px;line-height:1.2;cursor:pointer;white-space:nowrap;-webkit-tap-highlight-color:transparent}.mxht-hi .mxht-kb.neu:after,.mxht-gruss .mxht-kb.neu:after{content:"";display:inline-block;width:8px;height:8px;margin-left:7px;border-radius:50%;background:#e9cf86;vertical-align:middle}.mxht-kf{position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(8,5,24,.72)}.mxht-kf.on{display:flex}.mxht-kf>div{position:relative;width:100%;max-width:420px;max-height:84vh;overflow:auto;padding:20px 18px 18px;border-radius:22px;background:#fbf6e8;color:#1b1533;border:1px solid #c9a13b;box-shadow:0 12px 40px rgba(0,0,0,.5)}.mxht-kf .nr{font-size:12.5px;color:#7a5f1c;font-weight:700;margin:0 0 4px}.mxht-kf h3{margin:0 0 8px;font-size:20px;color:#1b1533}.mxht-kf p{margin:0 0 10px;color:#1b1533;font-size:16px;line-height:1.5}.mxht-kf .aufg{padding:10px 12px;border-radius:12px;background:#f1e3b4;color:#1b1533;font-size:15px}.mxht-kf .zu{position:absolute;right:10px;top:10px;width:36px;height:36px;border:0;border-radius:50%;background:#e9cf86;color:#1b1533;font-size:18px;cursor:pointer;box-shadow:none;padding:0}</style>';
	$m = '<div class="mxht-kf" id="mxht-kf" role="dialog" aria-label="Tageskarte"><div><button type="button" class="zu" aria-label="Schließen">✕</button><div class="nr">Tageskarte ' . (int) $kk['nr'] . ' von ' . ( function_exists( 'mxtg_karten' ) ? count( mxtg_karten() ) : 366 ) . ' · ' . esc_html( $kk['k'] ) . '</div><h3>' . esc_html( $kk['t'] ) . '</h3><p>' . esc_html( $kk['x'] ) . '</p><div class="aufg"><b>Zum Ausprobieren:</b> ' . esc_html( $kk['a'] ) . '</div></div></div>';
	$js = '<script>(function(){var b=document.getElementById("mxht-kb");if(!b||b.getAttribute("data-js"))return;b.setAttribute("data-js","1");var m=document.getElementById("mxht-kf"),auf=b.getAttribute("data-auf")==="1";document.body.appendChild(m);function zu(){m.classList.remove("on")}b.addEventListener("click",function(e){e.preventDefault();e.stopPropagation();m.classList.add("on");if(!auf&&typeof fetch==="function"){auf=true;b.classList.remove("neu");var f=new FormData();f.append("mxtg_fe","1");f.append("mxtg_a","karte");f.append("ajax","1");f.append("_mxtg",b.getAttribute("data-n"));fetch(b.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})}});m.addEventListener("click",function(e){if(e.target===m||e.target.closest(".zu"))zu()});document.addEventListener("keydown",function(e){if(e.key==="Escape")zu()})})();</script>';
	return $css . '<button type="button" class="mxht-kb' . ( $auf ? '' : ' neu' ) . '" id="mxht-kb" data-auf="' . ( $auf ? '1' : '0' ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxtg' ) ) . '" data-u="' . esc_url( function_exists( 'mxtg_post_url' ) ? mxtg_post_url() : '' ) . '">🔮 Tageskarte</button>' . $m . $js;
}
function mxht_gruss( $uid ) {
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name;
	return mxht_css() . '<style>.mxht-gruss{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px}.mxht-gruss .mxht-kb{margin:0 0 0 auto!important}</style><div class="mxa-gruss mxht-gruss"><b>Hallo ' . esc_html( $name ) . '</b> <span>· Schön, dass du da bist.</span>' . mxht_karte_btn( $uid ) . '</div>';
}

// Desktop (BaseCamp-Startseite): Gruß ganz oben und die Kachel ganz vorne in der Check-in-Reihe
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' !== $a || ! $uid || ! empty( $GLOBALS['mxht_app'] ) ) { return $h; }
	return mxht_gruss( $uid ) . $h; // die Liste steht unter den Kacheln (mxtg_g_nach)
}, 11, 2 );
add_filter( 'mxtg_g_nach', function ( $h, $uid = 0 ) {
	if ( ! empty( $GLOBALS['mxht_app'] ) ) { return $h . (string) ( $GLOBALS['mxht_p'] ?? '' ); }
	if ( ! $uid || ! mxht_zahlen( $uid )[1] ) { return $h; }
	// Desktop: die volle Liste klappt unter den Kacheln auf und lässt sich wieder zuklappen
	return $h . str_replace( '</section>', '<button type="button" class="mxht-zu" id="mxht-zu">▴ Liste zuklappen</button></section>', mxht_panel( $uid, true, 'mxht' ) )
		. '<script>(function(){var p=document.getElementById("mxht"),b=document.getElementById("mxht-tb"),z=document.getElementById("mxht-zu");if(!p)return;var t=b?b.textContent:"";function st(){if(b)b.textContent=p.hidden?t:"▴ Liste schließen"}if(b)b.addEventListener("click",function(){p.hidden=!p.hidden;st();if(!p.hidden)p.scrollIntoView({behavior:"smooth",block:"start"})});if(z)z.addEventListener("click",function(){p.hidden=true;st();var k=document.querySelector(".mxht-t");if(k)k.scrollIntoView({behavior:"smooth",block:"center"})});st()})();</script>';
}, 10, 2 );
add_filter( 'mxtg_g_vor', function ( $h, $uid ) {
	if ( ! empty( $GLOBALS['mxht_app'] ) ) { return $h . (string) ( $GLOBALS['mxht_k'] ?? '' ); }
	$m = mxht_zahlen( $uid ); if ( ! $m[1] ) { return $h; }
	$off = array(); foreach ( mxht_items( $uid ) as $x ) { if ( ! $x['ok'] ) { $off[] = $x; } }
	$l = '<ul>'; foreach ( array_slice( $off, 0, 5 ) as $x ) { $l .= '<li>' . mxht_tick( $x ) . '<a href="' . esc_url( $x['u'] ) . '">' . esc_html( $x['t'] ) . '</a></li>'; } $l .= '</ul>';
	$mehr = '';
	return '<div class="mxht-t"><b>Heute für dich</b><small>' . ( $m[2] ? (int) $m[2] . ' offen' : 'Alles geschafft ✅' ) . ' · ' . (int) $m[0] . ' von ' . (int) $m[1] . ( function_exists( 'mxtg_serie' ) && ( $se = (int) mxtg_serie( $uid ) ) >= 1 ? ' · 🔥' . $se : '' ) . '</small>' . ( $m[2] ? $l . $mehr : '' ) . '<button type="button" id="mxht-tb">Alle ' . (int) $m[1] . ' anzeigen ▾</button></div>' . mxht_css();
}, 10, 2 );

// ---------------------------------------------------------------------------
// Einstellungen: Was steht in meiner Liste "Heute für dich"? (jeder Punkt einzeln wählbar)
// ---------------------------------------------------------------------------
add_action( 'admin_post_mxht_einst', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxht_einst' ); $uid = get_current_user_id();
	$an = isset( $_POST['an'] ) && is_array( $_POST['an'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['an'] ) ) : array();
	$s = array(); $g = array(); $d = array();
	// Punkte, die nicht in diesem Formular stehen (die Zähler: sie werden in Konto & Einstellungen, Zähler, Mein Tag geschaltet), behalten ihre Wahl
	$ohne = isset( $_POST['ohne'] ) && is_array( $_POST['ohne'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['ohne'] ) ) : array(); $vor = mxht_wahl( $uid );
	foreach ( mxht_items_roh( $uid ) as $x ) { $sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid ) { continue; } $g[ $sid ] = (string) $x['g']; $d[ $sid ] = empty( $x['aus'] ) ? 1 : 0; $s[ $sid ] = in_array( $sid, $ohne, true ) ? ( isset( $vor[ $sid ] ) ? (int) $vor[ $sid ] : $d[ $sid ] ) : ( in_array( $sid, $an, true ) ? 1 : 0 ); }
	if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_ziel_wahl' ) ) { foreach ( array( 'atem', 'meditation', 'reality', 'bewusst', 'dankbarkeit' ) as $zs ) { $cz = mxz_c( $zs ); if ( $cz && isset( $_POST[ 'ziel_' . $zs ] ) ) { $zm = (int) $_POST[ 'ziel_' . $zs ]; if ( in_array( $zm, mxz_ziel_wahl( $cz ), true ) ) { update_user_meta( $uid, 'mxz_ziel_' . $zs, $zm ); } } } }
	$alt = get_user_meta( $uid, 'mxht_sel', true ); // Punkte, die heute nicht in der Liste sind, behalten ihre Wahl
	if ( is_array( $alt ) ) { foreach ( (array) ( $alt['s'] ?? array() ) as $k => $v ) { if ( ! isset( $s[ $k ] ) ) { $s[ $k ] = (int) $v; $g[ $k ] = (string) ( $alt['g'][ $k ] ?? '' ); $d[ $k ] = (int) ( $alt['d'][ $k ] ?? 1 ); } } }
	if ( ! empty( $_POST['ci'] ) && function_exists( 'mxci_feste_speichern' ) ) { $s = mxci_feste_speichern( $uid, $s, $an, $vor ); foreach ( $s as $k => $v ) { if ( ! isset( $g[ $k ] ) ) { $g[ $k ] = ''; } if ( ! isset( $d[ $k ] ) ) { $d[ $k ] = 1; } } }
	update_user_meta( $uid, 'mxht_sel', array( 's' => $s, 'g' => $g, 'd' => $d, 'ts' => time() ) );
	wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'heute', 'gespeichert' => 1 ) ) : home_url( '/' ) ); exit;
} );
function mxht_einst_html( $uid ) {
	$w = mxht_wahl( $uid ); $gr = array();
	foreach ( mxht_items_roh( $uid ) as $x ) { if ( ! empty( $x['sid'] ) ) { $gr[ mxht_gz( $x ) ][ $x['sid'] ] = $x; } }
	// Mit Check-in: ein Schalter je Punkt in „Mein Tag“, was dort nicht als eigener Punkt steht, behält still seine Wahl
	$lp = function_exists( 'mxci_listenpunkte' ) ? mxci_listenpunkte( $uid ) : null; $versteckt = ''; $kopf = '';
	if ( is_array( $lp ) ) {
		foreach ( $gr as $l ) { foreach ( $l as $sid => $x ) { if ( ! isset( $lp[ $sid ] ) ) { $versteckt .= '<input type="hidden" name="ohne[]" value="' . esc_attr( $sid ) . '">'; } } }
		$gr = array(); foreach ( $lp as $sid => $x ) { $gr[ $x['g'] ][ $sid ] = $x; } $zn = mxci_listenzahl( $uid );
		$versteckt .= '<input type="hidden" name="ci" value="1">'; $kopf = '<p class="mxht-lz" role="status" style="margin:0 0 6px;font-size:17px;font-weight:800">' . ( 1 === $zn ? '1 Punkt' : (int) $zn . ' Punkte' ) . ' ausgewählt</p>';
	}
	if ( ! $gr ) { return '<p class="mxk-small">Noch nichts in deiner Liste.</p>'; }
	$ord = array_keys( mxht_gruppen() ); $ic = mxht_gruppen() + array( 'Weitere Bereiche' => '➕' );
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxht-ein"><input type="hidden" name="action" value="mxht_einst">' . wp_nonce_field( 'mxht_einst', '_wpnonce', true, false )
		. '<style>.mxht-ein label{display:flex!important;flex-direction:row!important;justify-content:flex-start!important;gap:10px;align-items:flex-start!important;margin:6px 0!important;line-height:1.4;font-size:15px;text-align:left!important;width:100%!important;padding:0!important}.mxht-ein label>span{flex:1 1 auto;text-align:left!important}.mxht-ein input[type=checkbox]{width:22px!important;height:22px!important;flex:none!important;margin:1px 0 0 0!important;float:none!important;position:static!important}.mxht-ein h4{margin:14px 0 2px;font-size:16px}.mxht-ein .mxht-nb{display:flex;gap:8px;margin:8px 0}</style>'
		. $versteckt . $kopf . '<p class="mxk-small" style="margin:0 0 6px">Was soll in deiner Liste „Heute für dich“ stehen? Mit Haken steht es in der Liste, ohne Haken nicht. Punkte mit „neu“ sind erstmal aus. Alles, wo du etwas eintragen oder anklicken kannst, lässt sich hier wählen.</p>'
		. '<div class="mxht-nb"><button type="button" class="mxk-btn mxk-btn2" onclick="this.closest(\'form\').querySelectorAll(\'input[type=checkbox]\').forEach(function(c){c.checked=true})">Alle an</button><button type="button" class="mxk-btn mxk-btn2" onclick="this.closest(\'form\').querySelectorAll(\'input[type=checkbox]\').forEach(function(c){c.checked=false})">Alle aus</button></div>';
	foreach ( array_merge( $ord, array_diff( array_keys( $gr ), $ord ) ) as $g ) {
		if ( empty( $gr[ $g ] ) ) { continue; }
		if ( 'Zähler' === $g && ! is_array( $lp ) ) { foreach ( $gr[ $g ] as $sid => $x ) { $h .= '<input type="hidden" name="ohne[]" value="' . esc_attr( $sid ) . '">'; } continue; } // die Zähler stehen immer unten in der Zähler-Leiste, keine Auswahl mehr nötig; ihre bisherige Wahl bleibt erhalten
		$gu = mxht_gz_url( $g ); $h .= '<h4>' . ( '' !== $gu ? '<a href="' . esc_url( $gu ) . '" style="color:inherit;text-decoration:none">' : '' ) . esc_html( ( $ic[ $g ] ?? '•' ) . ' ' . ( function_exists( 'mxdd_gname' ) ? mxdd_gname( $g ) : $g ) ) . ( '' !== $gu ? ' &rsaquo;</a>' : '' ) . '</h4>';
		foreach ( $gr[ $g ] as $sid => $x ) {
			$an = is_array( $lp ) ? $x['an'] : ( isset( $w[ $sid ] ) ? (bool) $w[ $sid ] : empty( $x['aus'] ) ); $neu = is_array( $lp ) ? $x['neu'] : ! empty( $x['aus'] ) && ! isset( $w[ $sid ] ); $weg = is_array( $lp ) && ! $x['z'];
			$h .= '<label><input type="checkbox" name="an[]" value="' . esc_attr( $sid ) . '"' . ( $an ? ' checked' : '' ) . ( $weg ? ' data-z="0"' : '' ) . '><span>' . esc_html( $x['sl'] ?? $x['t'] ) . ( $neu ? ' <small>(neu)</small>' : '' ) . ( $weg ? ' <small>(diese Woche schon erledigt)</small>' : '' ) . '</span></label>';
		}
		if ( in_array( $g, array( 'Relax', 'Zähler' ), true ) && function_exists( 'mxz_c' ) && function_exists( 'mxz_ziel' ) && function_exists( 'mxz_ziel_wahl' ) ) {
			foreach ( ( 'Relax' === $g ? array( 'atem' => 'Atmen', 'meditation' => 'Meditieren' ) : array( 'reality' => 'Reality Check', 'bewusst' => 'Bewusst werden', 'dankbarkeit' => 'Dankbarkeit' ) ) as $zs => $zn ) {
				$cz = mxz_c( $zs ); if ( ! $cz || ! in_array( $cz['art'], array( 'minuten', 'tipp' ), true ) ) { continue; } $cur = (int) mxz_ziel( $uid, $cz ); $op = '';
				foreach ( mxz_ziel_wahl( $cz ) as $m ) { $op .= '<option value="' . (int) $m . '"' . ( $cur === (int) $m ? ' selected' : '' ) . '>' . ( $m ? (int) $m . ( 'minuten' === $cz['art'] ? ' Min. pro Tag' : ' Mal pro Tag' ) : 'Kein Ziel' ) . '</option>'; }
				$h .= '<label class="mxht-ziel"><span>🎯 Mein Tagesziel für ' . esc_html( $zn ) . '</span><select name="ziel_' . esc_attr( $zs ) . '" style="font-size:16px">' . $op . '</select></label>';
			}
		}
	}
	$pr = ''; if ( current_user_can( 'manage_options' ) ) { $nl = 0; foreach ( $gr['Logbuch'] ?? array() as $q => $x ) { if ( 0 === strpos( $q, 'lb_' ) ) { $nl++; } } $pr = '<p class="mxk-small" style="opacity:.7;margin-top:10px">Prüfung (nur Admin): Nutzer ' . (int) $uid . ', angemeldet als ' . get_current_user_id() . ', mxtb_ok ' . ( function_exists( 'mxtb_ok' ) && mxtb_ok() ? 'ja' : 'nein' ) . ', Logbuch-Punkte ' . $nl . ', Modul-Fehler: ' . esc_html( (string) ( get_option( 'mxc_errors', array() )['tagebuch-privat'] ?? 'keiner' ) ) . ', Doppelt: ' . esc_html( (string) ( $GLOBALS['mxc_dups']['tagebuch-privat'] ?? 'nein' ) ) . ', Status: ' . esc_html( (string) ( get_option( 'mxc_state', array() )['tagebuch-privat'] ?? 'ohne' ) ) . ', Ersatzdatei: ' . ( is_readable( ( defined( 'MXC_CUSTOM_DIR' ) ? MXC_CUSTOM_DIR : '' ) . 'override/75-tagebuch-privat.php' ) ? 'ja' : 'nein' ) . '</p>'; }
	return $h . '<button class="mxk-btn" style="margin-top:12px">Speichern</button></form>' . $pr;
}
