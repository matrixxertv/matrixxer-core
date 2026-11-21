<?php
/**
 * Matrixxer Core: Konto & Einstellungen (?ansicht=einstellungen).
 * Oben „Schnell einrichten“, dann drei Bereiche mit farbigem Rahmen: Mein Konto (2×2), BaseCamp (2×2) und Mentor Portal
 * (nur für Mitglieder mit Zugang). Admin steht als Zeile ganz oben (nur für die Leitung), „Abmelden“ als Zeile unten im Bereich Mein Konto.
 * Jede Kachel zeigt ihren aktuellen Stand und öffnet eine Karte (am Handy von unten, am Desktop rechts neben den Kacheln).
 * Formulare, die nur aus Schaltern bestehen, speichern sofort. E-Mail und Passwort ändert man direkt in der Karte.
 */
defined( 'ABSPATH' ) || exit;

function mxse_url( $a = array() ) { if ( isset( $a['s'] ) ) { $a['sb'] = $a['s']; } unset( $a['s'] ); /* 's' ist in WordPress die Suche, darum heißt der Parameter 'sb' */ return mxco_url( array( 'ansicht' => 'einstellungen' ) + $a ); }

// Kachel bei den anderen (vor Admin)
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! is_user_logged_in() ) { return $t; }
	$e = array( 'Einstellungen', mxse_url() ); $n = array(); $drin = false;
	foreach ( $t as $k => $x ) { if ( 'admin' === $k && ! $drin ) { $n['einstellungen'] = $e; $drin = true; } $n[ $k ] = $x; }
	if ( ! $drin ) { $n['einstellungen'] = $e; }
	return $n;
}, 102 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'einstellungen' === $ans ? mxse_html( $uid ) : $x; }, 10, 3 );

// Formulare aus den Einstellungen kommen nach dem Speichern hierher zurück (mit der offenen Kachel)
add_filter( 'wp_redirect', function ( $loc ) {
	if ( ! is_admin() || ! isset( $_POST['zurueck'] ) || 'einstellungen' !== $_POST['zurueck'] || ! function_exists( 'mxco_url' ) ) { return $loc; }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) );
	return mxse_url( array_filter( array( 'k' => $k, 'gespeichert' => 1 ) ) );
}, 99 );

// Voreinstellungen fürs Teilen: Wochen-Journal mit dem BaseCamp, und für Alma und Luna je Traum, Tagebuch und Trigger
function mxse_typen() { return array( 'traum' => 'Träume', 'tagebuch' => 'Tagebucheinträge', 'trigger' => 'Trigger' ); }
// Standard fürs Zeigen von Erlebnissen und FLUX-Fragen: anonym statt mit Vornamen
function mxse_anon_std() { $s = get_user_meta( get_current_user_id(), 'mxse_std', true ); return is_array( $s ) && ! empty( $s['anon'] ); }
function mxse_zu_teilen() { wp_safe_redirect( mxse_url( array( 'k' => 'teilen', 'gespeichert' => 1 ) ) ); exit; }
add_action( 'admin_post_mxse_teilen', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_teilen' );
	$uid = get_current_user_id(); $s = get_user_meta( $uid, 'mxse_std', true ); $s = is_array( $s ) ? $s : array(); $blk = sanitize_key( wp_unslash( $_POST['block'] ?? '' ) );
	if ( 'alma' !== $blk ) { $s['woche'] = empty( $_POST['woche'] ) ? 0 : 1; $s['anon'] = empty( $_POST['anon'] ) ? 0 : 1; }
	if ( 'community' !== $blk ) { foreach ( array( 'alma', 'luna' ) as $w ) { foreach ( array_keys( mxse_typen() ) as $t ) { $s[ $w . '_' . $t ] = empty( $_POST[ $w . '_' . $t ] ) ? 0 : 1; } } }
	update_user_meta( $uid, 'mxse_std', $s );
	if ( 'alma' === $blk ) { wp_safe_redirect( mxse_url( array( 'k' => 'ki', 's' => 'al', 'gespeichert' => 1 ) ) ); exit; }
	mxse_zu_teilen();
} );

// Geteiltes zurücknehmen (nur eigene Einträge)
add_action( 'admin_post_mxse_zurueck', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_zurueck' ); global $wpdb;
	$uid = get_current_user_id(); $typ = sanitize_key( wp_unslash( $_POST['typ'] ?? '' ) ); $id = (int) ( $_POST['id'] ?? 0 ); if ( ! $id ) { mxse_zu_teilen(); }
	if ( 'woche' === $typ && function_exists( 'mxco_t' ) ) { $wpdb->update( mxco_t( 'eintrag' ), array( 'geteilt' => 0 ), array( 'id' => $id, 'user_id' => $uid ) ); }
	elseif ( 'erleb' === $typ && function_exists( 'mxer_t' ) && function_exists( 'mxax_t' ) ) {
		$z = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxer_t( 'teil' ) . ' WHERE id=%d AND user_id=%d', $id, $uid ) );
		if ( $z ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => (int) $z->post_id, 'user_id' => $uid ) ); $wpdb->delete( mxer_t( 'teil' ), array( 'id' => (int) $z->id ) ); }
	} elseif ( 'frage' === $typ ) { $p = get_post( $id ); if ( $p && 'mx_flux_woche' === $p->post_type && (int) $p->post_author === $uid ) { update_post_meta( $id, 'mxcb_fq_pub', 0 ); } }
	elseif ( 'beitrag' === $typ && function_exists( 'mxax_t' ) ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => $id, 'user_id' => $uid ) ); }
	mxse_zu_teilen();
} );

add_action( 'admin_post_mxse_amail', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_amail' );
	update_user_meta( get_current_user_id(), 'mxse_antwort_mail', empty( $_POST['an'] ) ? '0' : '1' );
	wp_safe_redirect( mxse_url( array( 'k' => 'mail', 'gespeichert' => 1 ) ) ); exit;
} );
function mxse_versteckt( $k ) { return '<input type="hidden" name="zurueck" value="einstellungen"><input type="hidden" name="k" value="' . esc_attr( $k ) . '">'; }
// Formulare anderer Bereiche auf diese Seite zurückleiten
function mxse_umleiten( $html, $k ) {
	$html = str_replace( 'name="zurueck" value="bereich"', 'name="zurueck" value="einstellungen"', $html );
	return preg_replace( '#(<form\b[^>]*>)#', '$1' . mxse_versteckt( $k ), $html );
}

// Weitere Mail-Schalter (standardmäßig an): Funktion, die es geben muss, Titel, Text
function mxse_mailsw() { return array(
	'geschenk' => array( 'mxcx_geschenk_mail', '🎁 Geschenk zum Meilenstein', 'Eine Mail, wenn du 3, 6 oder 12 Monate im BaseCamp geschafft hast.' ),
	'flux'     => array( 'mxcb_fq_mail_antwort', '🔮 FLUX hat deine Frage beantwortet', 'Eine Mail, sobald FLUX auf deine Frage der Woche geantwortet hat.' ),
); }
function mxse_mail_an( $uid, $w ) { return '0' !== (string) get_user_meta( $uid, 'mxse_mail_' . $w, true ); }
add_action( 'admin_post_mxse_mailsw', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_mailsw' ); $w = sanitize_key( wp_unslash( $_POST['w'] ?? '' ) );
	if ( isset( mxse_mailsw()[ $w ] ) ) { update_user_meta( get_current_user_id(), 'mxse_mail_' . $w, empty( $_POST['an'] ) ? '0' : '1' ); }
	wp_safe_redirect( mxse_url( array( 'k' => 'mail', 'gespeichert' => 1 ) ) ); exit;
} );
// Eine Mail-Zeile als Schalter (speichert sofort): Text links, Schalter rechts
function mxse_schalter( $form ) {
	$an = false !== strpos( $form, 'Ist an' ); $feld = false !== strpos( $form, 'value="mxtr_einst"' ) ? 'mail' : 'an';
	$form = str_replace( '<input type="hidden" name="' . $feld . '" value="1">', '', $form );
	$form = preg_replace( '#<button\b[^>]*>.*?</button>#s', '<label class="mxse-sw"><input type="checkbox" name="' . $feld . '" value="1"' . ( $an ? ' checked' : '' ) . '><span class="screen-reader-text"></span></label><button class="mxk-btn">Speichern</button>', $form, 1 );
	return $form;
}
// ---------------------------------------------------------------------------
// Kachel „Zähler“ (seit 1.497.0): alles, was mit Zählern zu tun hat, an einer Stelle, mit vier Reitern.
// In jedem Reiter stehen alle Zähler der Zähler-Karte: Zähler-Karte (anzeigen), Mein Tag (als Punkt in der Liste),
// Logbuch (in der Daily-Karte, hakt sich von selbst ab, dazu die eigenen Einträge) und Tagesziele.
// ---------------------------------------------------------------------------
// Punkt in „Mein Tag“ je Zähler: array( Kürzel des Punkts, Standard an (1) oder aus (0) ); null = es gibt keinen Punkt
function mxse_zk_tag_sid( $uid, $k ) {
	$tr = function ( $t ) { return 'tr_' . substr( md5( $t ), 0, 6 ); };
	$m = array( 'reality' => array( $tr( 'Reality Check gemacht' ), 1 ), 'bewusst' => array( $tr( 'Bewusst geworden' ), 1 ), 'dankbarkeit' => array( $tr( 'Dankbar gewesen' ), 1 ), 'atem' => array( $tr( 'Geatmet oder meditiert' ), 1 ), 'meditation' => array( $tr( 'Geatmet oder meditiert' ), 1 ),
		'x_int' => array( 'nl_iw', 1 ), 'x_satz' => array( 'g_satz', 1 ), 'bo_a' => array( 'as_wechsel', 0 ), 'bo_s' => array( 'rl_wechsel', 0 ) );
	if ( 'eigen' === $k ) { $e = function_exists( 'mxz_eigen_c' ) ? mxz_eigen_c( $uid ) : null; return $e && ! empty( $e['pr'] ) ? array( 'dy_' . substr( md5( (string) $e['pr'] ), 0, 6 ), 1 ) : null; }
	return $m[ $k ] ?? null;
}
// Alle Punkte von „Mein Tag“, die zu einem Zähler gehören (sie stehen nicht mehr in „Meine Liste“)
function mxse_zk_tag_sids( $uid ) { $o = array(); if ( function_exists( 'mxa_zk_alle' ) ) { foreach ( array_keys( mxa_zk_alle( $uid ) ) as $k ) { $x = mxse_zk_tag_sid( $uid, $k ); if ( $x ) { $o[ $x[0] ] = 1; } } } return array_keys( $o ); }
function mxse_zk_zurueck( $s ) { wp_safe_redirect( mxse_url( array( 'k' => 'zaehler', 's' => $s, 'gespeichert' => 1 ) ) ); exit; }
function mxse_zk_w() { return preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) wp_unslash( $_POST['w'] ?? '' ) ) ); }
// Reiter Zähler-Karte: welche Zähler in der Zähler-Karte und in der Leiste oben stehen
add_action( 'admin_post_mxse_zk', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_zk' ); $uid = get_current_user_id(); $w = mxse_zk_w();
	if ( function_exists( 'mxa_zk_alle' ) && isset( mxa_zk_alle( $uid )[ $w ] ) ) { $aus = mxa_zk_aus( $uid ); if ( empty( $_POST['an'] ) ) { $aus[ $w ] = 1; } else { unset( $aus[ $w ] ); } update_user_meta( $uid, 'mxa_zk_aus', array_keys( $aus ) ); }
	mxse_zk_zurueck( 'karte' );
} );
// Reiter Mein Tag: ob der Zähler als Punkt in „Mein Tag“ steht
add_action( 'admin_post_mxse_zk_tag', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_zk' ); $uid = get_current_user_id(); $x = mxse_zk_tag_sid( $uid, mxse_zk_w() );
	if ( $x ) {
		$m = get_user_meta( $uid, 'mxht_sel', true ); $m = is_array( $m ) ? $m : array(); foreach ( array( 's', 'g', 'd' ) as $f ) { if ( ! isset( $m[ $f ] ) || ! is_array( $m[ $f ] ) ) { $m[ $f ] = array(); } }
		$m['s'][ $x[0] ] = empty( $_POST['an'] ) ? 0 : 1; if ( ! isset( $m['g'][ $x[0] ] ) ) { $m['g'][ $x[0] ] = ''; } if ( ! isset( $m['d'][ $x[0] ] ) ) { $m['d'][ $x[0] ] = (int) $x[1]; } $m['ts'] = time();
		update_user_meta( $uid, 'mxht_sel', $m );
	}
	mxse_zk_zurueck( 'tag' );
} );
// Reiter Logbuch: ob der Zähler in der Daily-Karte im Logbuch steht (hakt sich von selbst ab)
add_action( 'admin_post_mxse_zk_lb', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_zk' ); $w = mxse_zk_w();
	if ( function_exists( 'mxtb_pr_auto_alle' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() && isset( mxtb_pr_auto_alle()[ $w ] ) ) {
		$s = mxtb_set(); $a = array_fill_keys( mxtb_pr_auto( $s ), 1 ); if ( empty( $_POST['an'] ) ) { unset( $a[ $w ] ); } else { $a[ $w ] = 1; }
		$s['auto'] = array_values( array_intersect( array_keys( mxtb_pr_auto_alle() ), array_keys( $a ) ) ); mxtb_set_save( $s );
	}
	mxse_zk_zurueck( 'logbuch' );
} );
// Reiter Tagesziele: die Zähler, die ihr Ziel nicht über die Zähler-Tabelle speichern (eigener Zähler, Intention, tragender Satz, Aspektwechsel, Reality Switch)
function mxse_zk_ziel_wahl( $k ) { return in_array( $k, array( 'bo_a', 'bo_s' ), true ) ? array( 0, 1, 2, 3, 5, 10 ) : ( 'eigen' === $k ? array( 1, 2, 3, 5, 8, 10, 15, 20, 30 ) : array( 3, 5, 10, 15, 20, 30 ) ); }
function mxse_zk_ziel( $uid, $k ) {
	if ( 'x_int' === $k ) { return function_exists( 'mxmr_iw_ziel' ) ? (int) mxmr_iw_ziel() : null; }
	if ( 'x_satz' === $k ) { return function_exists( 'mxen_satz_ziel' ) ? (int) mxen_satz_ziel() : null; }
	if ( 'bo_a' === $k || 'bo_s' === $k ) { return function_exists( 'mxbo_ziel' ) ? (int) mxbo_ziel( 'bo_a' === $k ? 'a' : 's', $uid ) : null; }
	if ( 'eigen' === $k ) { $e = function_exists( 'mxz_eigen_c' ) ? mxz_eigen_c( $uid ) : null; return $e ? (int) $e['ziel'] : null; }
	return null;
}
add_action( 'admin_post_mxse_zk_ziel', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_zk' ); $uid = get_current_user_id(); $w = mxse_zk_w(); $z = (int) ( $_POST['ziel'] ?? -1 );
	if ( null !== mxse_zk_ziel( $uid, $w ) && $z >= ( in_array( $w, array( 'bo_a', 'bo_s' ), true ) ? 0 : 1 ) && $z <= 99 ) {
		if ( 'x_int' === $w ) { update_user_meta( $uid, 'mxmr_iw_ziel', $z ); }
		elseif ( 'x_satz' === $w ) { update_user_meta( $uid, 'mxen_satz_ziel', $z ); }
		elseif ( 'bo_a' === $w || 'bo_s' === $w ) { update_user_meta( $uid, 'mxbo_ziel_' . ( 'bo_a' === $w ? 'a' : 's' ), $z ); }
		elseif ( 'eigen' === $w ) {
			$m = get_user_meta( $uid, 'mxz_eigen', true );
			if ( is_array( $m ) ) {
				$m['ziel'] = $z; update_user_meta( $uid, 'mxz_eigen', $m );
				// zählt der eigene Zähler eine tägliche Praxis aus dem Logbuch, steht das Ziel dort (ab 2 wird gezählt)
				if ( ! empty( $m['pr'] ) && $z >= 2 && function_exists( 'mxtb_set' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() ) { $s = mxtb_set(); if ( isset( $s['prx'][ $m['pr'] ] ) ) { $s['prx'][ $m['pr'] ] = $z; mxtb_set_save( $s ); } }
			}
		}
	}
	mxse_zk_zurueck( 'ziele' );
} );
// Eine Schalter-Zeile (speichert sofort); $an = null: für diesen Zähler gibt es das nicht, dann steht dort $hinweis
function mxse_zk_zeile( $aktion, $k, $t, $an, $hinweis = '' ) {
	if ( null === $an ) { return '<div class="mxm-r mxse-zx"><div><b>' . esc_html( $t ) . '</b><span class="mxk-small">' . esc_html( $hinweis ) . '</span></div></div>'; }
	return mxse_schalter( '<form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '"><input type="hidden" name="w" value="' . esc_attr( $k ) . '">' . wp_nonce_field( 'mxse_zk', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
		. '<div><b>' . esc_html( $t ) . '</b>' . ( '' !== $hinweis ? '<span class="mxk-small">' . esc_html( $hinweis ) . '</span>' : '' ) . '</div><button class="mxk-btn">' . ( $an ? 'Ist an' : 'Einschalten' ) . '</button></form>' );
}
// Zähler einstellen als Karte in „Mein Tag“ (seit 1.516.0): dieselbe Karte mit denselben vier Reitern wie in Konto & Einstellungen, ohne die Seite zu verlassen.
// Das Skript dazu steht in modules/99-dein-tag.php (Schalter und Tagesziele speichern sofort, Reiter wechseln, Formulare ohne Neuladen).
function mxse_zk_karte_html( $uid, $s = '' ) {
	if ( ! $uid || ! function_exists( 'mxse_zaehler' ) ) { return ''; }
	$rl = function_exists( 'mxfz_relax_einst' ) ? str_replace( '<h3 style="margin-top:0">🎯 Tagesziele der Zähler</h3><p class="mxk-small" style="margin:0 0 10px">Tippe ein Ziel an, es wird sofort gespeichert.</p>', '', (string) mxfz_relax_einst( $uid, mxse_url( array( 'k' => 'zaehler', 's' => 'ziele', 'gespeichert' => 1 ) ) ) ) : '';
	$z = (string) mxse_zaehler( $uid, $rl, in_array( $s, array( 'karte', 'tag', 'logbuch', 'ziele' ), true ) ? $s : 'karte' ); if ( '' === $z ) { return ''; }
	return ( function_exists( 'mxse_css' ) ? mxse_css() : '' ) . '<style>.mxse-zkk form.mxm-r button.mxk-btn{display:none!important}.mxse-zkk .mxse-p{display:block!important}</style><div class="mxse-w mxse-zkk"><div class="mxse-p sw" data-k="zaehler" style="--kc:#0f9d94">' . $z . '</div></div>';
}
add_action( 'wp_ajax_mxse_zk_karte', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$h = mxse_zk_karte_html( $uid, sanitize_key( wp_unslash( $_POST['s'] ?? '' ) ) ); if ( '' === $h ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => $h ) );
} );
// Die Karte mit ihren vier Reitern; $rl = die Tagesziele der Zähler aus der Zähler-Tabelle (fertiges HTML), $s = welcher Reiter offen ist
function mxse_zaehler( $uid, $rl = '', $s = '' ) {
	if ( ! function_exists( 'mxa_zk_alle' ) ) { return ''; } $alle = mxa_zk_alle( $uid ); if ( ! $alle ) { return ''; } $aus = mxa_zk_aus( $uid );
	$karte = function ( $p, $z ) { return '<p class="mxk-small" style="margin:0 0 10px">' . esc_html( $p ) . '</p><div class="mxk-card mxse-mz">' . $z . '</div>'; };
	// 1. Zähler-Karte
	$z = ''; foreach ( $alle as $k => $t ) { $z .= mxse_zk_zeile( 'mxse_zk', $k, $t, ! isset( $aus[ $k ] ) ); }
	$GLOBALS['mxse_zk_stand'] = array( count( $alle ) - count( array_intersect_key( $aus, $alle ) ), count( $alle ) );
	$r = array( 'karte' => array( 'Zähler-Karte', $karte( 'Schalter an = der Zähler steht in deiner Zähler-Karte. Ausgeblendete Zähler behalten ihre Zahlen.', $z ) ) );
	// 2. Mein Tag
	if ( function_exists( 'mxht_wahl' ) && function_exists( 'mxht_sichtbar' ) ) {
		$w = mxht_wahl( $uid ); $z = '';
		foreach ( $alle as $k => $t ) {
			if ( 'meditation' === $k && isset( $alle['atem'] ) ) { continue; } // Atmen und Meditieren sind in „Mein Tag“ ein gemeinsamer Punkt
			$x = mxse_zk_tag_sid( $uid, $k ); $gem = 'atem' === $k && isset( $alle['meditation'] );
			$z .= mxse_zk_zeile( 'mxse_zk_tag', $k, $gem ? '🌬 Atmen und 🧘 Meditieren' : $t, $x ? mxht_sichtbar( array( 'sid' => $x[0], 'aus' => $x[1] ? 0 : 1 ), $w ) : null, $x ? ( $gem ? 'Ein gemeinsamer Punkt: Geatmet oder meditiert' : '' ) : 'Hat keinen Punkt in „Mein Tag“' );
		}
		$r['tag'] = array( 'Mein Tag', $karte( 'Schalter an = der Zähler steht als Punkt in „Mein Tag“ und hakt sich ab, wenn du gezählt hast.', $z ) );
	}
	// 3. Logbuch: Daily-Karte
	if ( function_exists( 'mxtb_ok' ) && mxtb_ok() && function_exists( 'mxtb_pr_auto_alle' ) && function_exists( 'mxtb_set' ) ) {
		$st = mxtb_set();
		if ( ! mxtb_ein( 'praxis', $st ) ) { $lb = '<p class="mxk-small" style="margin:0">Die Daily-Karte im Logbuch ist ausgeschaltet. Schalte in der Kachel „Logbuch“ den Baustein „Tägliche Praxis“ an, dann kannst du hier wählen, welche Zähler dort stehen.</p>'; }
		else {
			$al = mxtb_pr_auto_alle(); $an = array_fill_keys( mxtb_pr_auto( $st ), 1 ); $z = '';
			foreach ( $alle as $k => $t ) { $z .= mxse_zk_zeile( 'mxse_zk_lb', $k, $t, isset( $al[ $k ] ) ? isset( $an[ $k ] ) : null, isset( $al[ $k ] ) ? '' : ( 'eigen' === $k ? 'Steht schon als eigener Eintrag in der Daily-Karte' : 'Gibt es im Logbuch nicht' ) ); }
			$lb = $karte( 'Schalter an = der Zähler steht in der Daily-Karte im Logbuch und hakt sich von selbst ab, sobald das Tagesziel erreicht ist.', $z );
			// Eigene Einträge der Daily-Karte (früher Logbuch, „Tägliche Praxis“)
			$bs = mxtb_bausteine(); $ei = '';
			foreach ( mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $st ) as $nm ) {
				$g = (int) ( $st['prx'][ $nm ] ?? 0 ); $kk = mxtb_pr_key( $nm );
				$ei .= '<div class="mxse-er"><input type="text" name="prn[' . esc_attr( $kk ) . ']" maxlength="40" value="' . esc_attr( $nm ) . '" aria-label="Name"><input type="number" name="prg[' . esc_attr( $kk ) . ']" min="2" max="99" value="' . ( $g >= 2 ? $g : '' ) . '" placeholder="Ziel" aria-label="Ziel pro Tag"><label class="mxse-del" title="Löschen"><input type="checkbox" name="prd[' . esc_attr( $kk ) . ']" value="1"><span>🗑</span></label></div>';
			}
			$lb .= '<h4 class="mxse-zh">Eigene Einträge</h4><p class="mxk-small" style="margin:0 0 10px">Deine eigenen täglichen Punkte, zum Beispiel Dehnen oder Powermoves. Ohne Zahl hakst du den Punkt ab. Mit Zahl (ab 2) zählst du hoch, bis das Ziel erreicht ist.</p>'
				. '<form method="post" class="mxse-zef" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_einst"><input type="hidden" name="nur_praxis" value="1">' . wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . $ei
				. '<div class="mxse-er"><input type="text" name="prneu" maxlength="200" placeholder="＋ Neu, mehrere mit Komma (z. B. Dehnen, Powermoves)" aria-label="Neuer Eintrag"></div><p style="margin:10px 0 0"><button class="mxk-btn">Speichern</button></p></form>';
		}
		$r['logbuch'] = array( 'Logbuch', $lb );
	}
	// 4. Tagesziele: alle Zähler
	$zf = '';
	foreach ( $alle as $k => $t ) {
		$akt = mxse_zk_ziel( $uid, $k ); if ( null === $akt ) { continue; } $wahl = mxse_zk_ziel_wahl( $k ); if ( ! in_array( $akt, $wahl, true ) ) { $wahl[] = $akt; sort( $wahl ); }
		$opt = ''; foreach ( $wahl as $zz ) { $opt .= '<option value="' . (int) $zz . '"' . ( (int) $zz === $akt ? ' selected' : '' ) . '>' . ( $zz ? (int) $zz : 'Kein Ziel' ) . '</option>'; }
		$zf .= '<form method="post" class="mxfz-zf" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_zk_ziel"><input type="hidden" name="w" value="' . esc_attr( $k ) . '">' . wp_nonce_field( 'mxse_zk', '_wpnonce', true, false ) . '<label><span>' . esc_html( $t ) . '</span><select name="ziel" aria-label="Tagesziel ' . esc_attr( wp_strip_all_tags( $t ) ) . '">' . $opt . '</select></label></form>';
	}
	if ( '' !== $rl || '' !== $zf ) {
		if ( '' !== $rl ) { $p = strrpos( $rl, '</div>' ); $zi = false === $p ? $rl . $zf : substr( $rl, 0, $p ) . $zf . substr( $rl, $p ); }
		else { $zi = '<style>.mxfz-zf{margin:0 0 8px}.mxfz-zf label{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:12px;background:#fbf2ee;border:1px solid #ecd3c9;font-weight:600}.mxfz-zf select{min-width:110px;min-height:42px;font-size:16px;border-radius:10px}</style><div class="mxk-card">' . $zf . '</div>'; }
		$r['ziele'] = array( 'Tagesziele', '<p class="mxk-small" style="margin:0 0 10px">Wie oft oder wie lange am Tag. Wähle ein Ziel, es wird sofort gespeichert.</p>' . $zi
			. '<style>.mxse-zp .mxfz-zf{margin:0 0 8px}.mxse-zp .mxfz-zf label{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:12px;background:#fbf2ee;border:1px solid #ecd3c9;font-weight:600}.mxse-zp .mxfz-zf select{min-width:110px;min-height:42px;font-size:16px;border-radius:10px}</style>' );
	}
	$auf = isset( $r[ $s ] ) ? $s : 'karte'; $tb = ''; $pn = '';
	foreach ( $r as $k => $x ) { $on = $k === $auf; $tb .= '<button type="button" data-zt="' . $k . '" class="' . ( $on ? 'on' : '' ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">' . esc_html( $x[0] ) . '</button>'; $pn .= '<div class="mxse-zp" data-zt="' . $k . '"' . ( $on ? '' : ' hidden' ) . '>' . $x[1] . '</div>'; }
	return '<div class="mxse-zt" role="group" aria-label="Bereich der Zähler">' . $tb . '</div>' . $pn;
}
function mxse_mails( $uid ) {
	$h = function_exists( 'mxa_bereich_mails_html' ) ? mxa_bereich_mails_html( $uid ) : ''; $z = array();
	if ( preg_match_all( '#<form\b.*?</form>#s', $h, $m ) ) { foreach ( $m[0] as $f ) { $z[] = mxse_schalter( $f ); } }
	$an = function_exists( 'mxco_antwort_mail_an' ) ? mxco_antwort_mail_an( $uid ) : true;
	$z[] = mxse_schalter( '<form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_amail">' . wp_nonce_field( 'mxse_amail', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
		. '<div><b>💬 Antwort auf meinen Beitrag</b><span class="mxk-small">Wenn jemand auf deinen Beitrag oder Wochen-Eintrag antwortet.</span></div><button class="mxk-btn">' . ( $an ? 'Ist an' : 'Einschalten' ) . '</button></form>' );
	foreach ( mxse_mailsw() as $w => $x ) {
		if ( ! function_exists( $x[0] ) ) { continue; } $an = mxse_mail_an( $uid, $w );
		$z[] = mxse_schalter( '<form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_mailsw"><input type="hidden" name="w" value="' . esc_attr( $w ) . '">' . wp_nonce_field( 'mxse_mailsw', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
			. '<div><b>' . esc_html( $x[1] ) . '</b><span class="mxk-small">' . esc_html( $x[2] ) . '</span></div><button class="mxk-btn">' . ( $an ? 'Ist an' : 'Einschalten' ) . '</button></form>' );
	}
	// Stand für die Kachel: wie viele Mails sind an
	$GLOBALS['mxse_mail_stand'] = array( substr_count( implode( '', $z ), 'class="mxse-sw"><input type="checkbox" name="an" value="1" checked' ) + substr_count( implode( '', $z ), 'class="mxse-sw"><input type="checkbox" name="mail" value="1" checked' ), count( $z ) );
	// Alle auf einmal ausschalten (früher unter „Daten & Abmelden“)
	$aus = function_exists( 'mxds_sammeln' ) ? '<form method="post" class="mxse-alle" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'' . esc_js( 'Alle Mails ausschalten? Mails zu Bestellungen und deinem Konto kommen weiter.' ) . '\')"><input type="hidden" name="action" value="mxds_mails_aus">' . wp_nonce_field( 'mxds', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Alle Mails ausschalten</button></form>' : '';
	return mxse_umleiten( '<p class="mxk-small" style="margin:0 0 10px">Wichtige Mails zu Bestellungen und deinem Konto kommen immer.</p><div class="mxk-card mxse-mz">' . implode( '', $z ) . '</div>', 'mail' ) . $aus;
}

// BaseCamp: was andere Mitglieder sehen (Voreinstellungen fürs Teilen) und was gerade geteilt ist
function mxse_teilen( $uid ) {
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name; $wo = function_exists( 'mxco_teilen_std' ) && mxco_teilen_std(); $an = mxse_anon_std();
	$h = '<div class="mxk-card mxse-info"><p>🔒 <b>Nur du:</b> Träume, Logbuch, Tagebuch, Intentionen, Zähler, Auswertungen.</p><p>👥 <b>BaseCamp:</b> nur, was du selbst teilst.</p></div>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_teilen">' . wp_nonce_field( 'mxse_teilen', '_wpnonce', true, false )
		. '<input type="hidden" name="block" value="community"><div class="mxk-card"><p class="mxse-fh">📅 52-Wochen-Journal: neuer Eintrag</p>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="0"' . ( $wo ? '' : ' checked' ) . '> <span>Nicht geteilt, ich entscheide selbst</span></label>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="1"' . ( $wo ? ' checked' : '' ) . '> <span>Zum Teilen vorgehakt</span></label>'
		. '<p class="mxse-fh" style="margin-top:16px">🌍 Erlebnisse &amp; FLUX-Fragen: so zeigen wir dich</p>'
		. '<label class="mxse-c"><input type="radio" name="anon" value="0"' . ( $an ? '' : ' checked' ) . '> <span>👤 Mit Vornamen (' . esc_html( $name ) . ')</span></label>'
		. '<label class="mxse-c"><input type="radio" name="anon" value="1"' . ( $an ? ' checked' : '' ) . '> <span>🎭 Anonym</span></label>'
		. '<p class="mxk-small" style="margin:8px 0 0">Nur die Voreinstellung, bei jedem Beitrag änderbar.</p><button class="mxk-btn">Speichern</button></div></form>';
	return $h . mxse_geteilt_html( $uid );
}

// Mentor Portal: Darf die Person die Karte „Was die KI lesen darf“ sehen? Mit Zugang immer; ohne Zugang nur, solange sie der KI-Analyse noch etwas freigegeben hat (damit sie es abwählen kann)
function mxse_ana_frei( $uid ) {
	if ( ! function_exists( 'mxan_ok' ) || ! mxan_ok() || ! function_exists( 'mxan_einst_html' ) ) { return false; }
	if ( function_exists( 'mxp_hat_zugang' ) && mxp_hat_zugang( '', (int) $uid ) ) { return true; }
	$e = get_user_meta( $uid, 'mxan_ok', true );
	return is_array( $e ) && ! empty( $e['q'] );
}
// Alles, was eine KI lesen darf, in einer Karte: Alma und Luna, Deep Dive und Traumdeutung, Meine Analyse. $s = Abschnitt, der offen sein soll
function mxse_ki( $uid, $s = '', $ana = false ) {
	$t = array();
	$al = ( function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok() ) || ( function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok() );
	if ( $al ) {
		$hatA = mxtr_alma_ok(); $hatL = mxtr_luna_ok(); $std = function ( $w, $x ) { return function_exists( 'mxtr_teilen_std' ) ? mxtr_teilen_std( $w, $x ) : 'luna' === $w; };
		$sp = array(); if ( $hatA ) { $sp['alma'] = array( '🦋', 'Alma' ); } if ( $hatL ) { $sp['luna'] = array( '🌙', 'Luna' ); }
		$a = function_exists( 'mxan_al_html' ) ? (string) mxan_al_html( $uid ) : '';
		$a .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_teilen">' . wp_nonce_field( 'mxse_teilen', '_wpnonce', true, false )
			. '<input type="hidden" name="block" value="alma"><div class="mxk-card"><h3 style="margin-top:0">Einzelne Einträge</h3><p class="mxk-small">Bei einem neuen Eintrag ist das schon angehakt. Du kannst es bei jedem Eintrag ändern.</p><table class="mxse-t"><thead><tr><th></th>';
		foreach ( $sp as $x ) { $a .= '<th>' . $x[0] . ' ' . $x[1] . '</th>'; }
		$a .= '</tr></thead><tbody>';
		foreach ( mxse_typen() as $ty => $l ) {
			$a .= '<tr><th scope="row">' . esc_html( $l ) . '</th>';
			foreach ( $sp as $w => $x ) { $a .= '<td><label class="mxse-ck"><input type="checkbox" name="' . $w . '_' . $ty . '" value="1"' . ( $std( $w, $ty ) ? ' checked' : '' ) . ' aria-label="' . esc_attr( $l . ' mit ' . $x[1] . ' teilen' ) . '"></label></td>'; }
			$a .= '</tr>';
		}
		// Wer nur eine der beiden hat, behält für die andere den bisherigen Wert
		foreach ( array( 'alma' => $hatA, 'luna' => $hatL ) as $w => $hat ) { if ( ! $hat ) { foreach ( array_keys( mxse_typen() ) as $ty ) { if ( $std( $w, $ty ) ) { $a .= '<input type="hidden" name="' . $w . '_' . $ty . '" value="1">'; } } } }
		$a .= '</tbody></table><button class="mxk-btn" style="margin-top:8px">Speichern</button></div></form>';
		$t['al'] = array( '🦋 🌙', 'Alma und Luna', 'Was sie von dir wissen dürfen', $a );
	}
	if ( function_exists( 'mxlb_ok' ) && mxlb_ok() && function_exists( 'mxlb_einst_html' ) ) { $t['lb'] = array( '🧭', 'Deep Dive und Traumdeutung', 'Kurzer Auszug aus deinen anderen Bereichen', '<div class="mxk-card">' . mxlb_einst_html( $uid ) . '</div>' ); }
	if ( $ana ) { $t['ana'] = array( '🧠', 'Meine Analyse', 'Welche Daten in die Auswertung einfließen', mxan_einst_html( $uid ) ); }
	if ( ! $t ) { return ''; }
	if ( ! isset( $t[ $s ] ) ) { $s = 1 === count( $t ) ? (string) key( $t ) : ''; }
	$h = '<p class="mxk-small" style="margin:0 0 10px">Hier legst du für jede KI fest, was sie von dir lesen darf. Ohne Freigabe liest sie nichts. Tippe einen Abschnitt an.</p>';
	foreach ( $t as $k => $x ) {
		$h .= '<details class="mxse-d" data-s="' . esc_attr( $k ) . '"' . ( $k === $s ? ' open' : '' ) . '><summary><span class="i">' . $x[0] . '</span><span><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></span></summary><div class="mxse-di">' . $x[3] . '</div></details>';
	}
	return $h;
}

// Rechtliches: Seiten der Website (nur die, die es wirklich gibt). Einmal am Tag nachgesehen
function mxse_recht() {
	$c = function_exists( 'get_transient' ) ? get_transient( 'mxse_recht2' ) : false; if ( is_array( $c ) ) { return $c; }
	$o = array(); if ( ! function_exists( 'get_page_by_path' ) ) { return $o; }
	$ds = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	foreach ( array( 'Impressum' => array( 'impressum' ), 'Datenschutz' => array( 'datenschutz', 'datenschutzerklaerung' ), 'AGB' => array( 'agb' ), 'Widerruf' => array( 'widerrufsbelehrung', 'widerruf', 'widerrufsrecht' ) ) as $t => $pf ) {
		$pg = 'Datenschutz' === $t && $ds ? get_post( $ds ) : null; if ( $pg && 'publish' !== $pg->post_status ) { $pg = null; }
		foreach ( $pf as $pfad ) { if ( $pg ) { break; } $x = get_page_by_path( $pfad ); if ( $x && 'publish' === $x->post_status ) { $pg = $x; } }
		if ( $pg ) { $o[ $t ] = array( 'id' => (int) $pg->ID, 'u' => (string) get_permalink( $pg ) ); }
	}
	if ( function_exists( 'set_transient' ) ) { set_transient( 'mxse_recht2', $o, DAY_IN_SECONDS ); }
	return $o;
}
// Ein Abschnitt, dessen Inhalt erst beim Aufklappen geholt wird (Bestellungen, rechtliche Seiten): nichts öffnet eine andere Seite
function mxse_lade( $was, $i, $t, $z ) {
	return '<details class="mxse-d" data-lade="' . esc_attr( $was ) . '"><summary><span class="i">' . $i . '</span><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $z ) . '</small></span></summary><div class="mxse-di mxse-rt"></div></details>';
}
// Bestellungen der Person (nur ansehen): Nummer, Datum, Status, Artikel, Summe
function mxse_bestellungen_html( $uid ) {
	if ( ! function_exists( 'wc_get_orders' ) ) { return '<p class="mxk-small">Bestellungen sind gerade nicht verfügbar.</p>'; }
	$os = wc_get_orders( array( 'customer_id' => (int) $uid, 'limit' => 30, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ) );
	if ( ! $os ) { return '<p class="mxk-small" style="margin:0">Du hast noch keine Bestellung.</p>'; }
	$h = '<ul class="mxse-bl">';
	foreach ( $os as $o ) {
		$d = $o->get_date_created(); $art = array();
		foreach ( $o->get_items() as $it ) { $q = (int) $it->get_quantity(); $art[] = ( $q > 1 ? $q . ' × ' : '' ) . $it->get_name(); }
		$h .= '<li><div class="k"><b>Nr. ' . esc_html( $o->get_order_number() ) . '</b><span>' . wp_kses_post( $o->get_formatted_order_total() ) . '</span></div>'
			. '<small>' . esc_html( ( $d ? date_i18n( 'j. M Y', $d->getOffsetTimestamp() ) . ' · ' : '' ) . wc_get_order_status_name( $o->get_status() ) ) . '</small>'
			. ( $art ? '<p>' . esc_html( implode( ', ', $art ) ) . '</p>' : '' ) . '</li>';
	}
	return $h . '</ul>' . ( count( $os ) >= 30 ? '<p class="mxk-small" style="margin:8px 0 0">Gezeigt werden die letzten 30 Bestellungen.</p>' : '' );
}
add_action( 'wp_ajax_mxse_laden', function () {
	check_ajax_referer( 'mxse_laden', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$was = sanitize_text_field( wp_unslash( (string) ( $_POST['was'] ?? '' ) ) );
	if ( 'bestellungen' === $was ) { wp_send_json_success( array( 'html' => mxse_bestellungen_html( $uid ) ) ); }
	if ( 'kurse' === $was || 'zugaenge' === $was ) { // gleicher Inhalt wie unter „Mein Konto“ auf der Website
		ob_start(); do_action( 'kurse' === $was ? 'woocommerce_account_meine-kurse_endpoint' : 'woocommerce_account_meine-zugaenge_endpoint' ); $in = trim( (string) ob_get_clean() );
		wp_send_json_success( array( 'html' => '' !== $in ? $in : '<p class="mxk-small" style="margin:0">' . ( 'kurse' === $was ? 'Du bist aktuell in keinem Kurs eingeschrieben.' : 'Du hast aktuell noch keine freigeschalteten Inhalte.' ) . '</p>' ) );
	}
	if ( 0 === strpos( $was, 'recht:' ) ) {
		$r = mxse_recht(); $t = substr( $was, 6 ); if ( ! isset( $r[ $t ] ) ) { wp_send_json_error(); }
		$pg = get_post( $r[ $t ]['id'] ); if ( ! $pg || 'publish' !== $pg->post_status ) { wp_send_json_error(); }
		$in = trim( (string) apply_filters( 'the_content', $pg->post_content ) );
		if ( '' === trim( wp_strip_all_tags( $in ) ) ) { $in = '<p><a href="' . esc_url( $r[ $t ]['u'] ) . '">' . esc_html( $t ) . ' auf der Website öffnen</a></p>'; }
		wp_send_json_success( array( 'html' => $in ) );
	}
	wp_send_json_error();
} );
// Rechnungsadresse: Felder und Speichern (WooCommerce legt sie beim Konto ab)
function mxse_adr_felder() { return array( 'first_name' => array( 'Vorname', 1, 'given-name' ), 'last_name' => array( 'Nachname', 1, 'family-name' ), 'company' => array( 'Firma (freiwillig)', 0, 'organization' ), 'address_1' => array( 'Straße und Hausnummer', 1, 'address-line1' ), 'address_2' => array( 'Adresszusatz (freiwillig)', 0, 'address-line2' ), 'postcode' => array( 'Postleitzahl', 1, 'postal-code' ), 'city' => array( 'Ort', 1, 'address-level2' ), 'country' => array( 'Land', 1, 'country' ) ); }
function mxse_laender() { return function_exists( 'WC' ) && WC() && ! empty( WC()->countries ) ? (array) WC()->countries->get_allowed_countries() : array(); }
add_action( 'admin_post_mxse_adresse', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_adresse' ); $uid = get_current_user_id(); $w = array(); $la = mxse_laender();
	foreach ( mxse_adr_felder() as $k => $f ) {
		$v = mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST[ 'adr_' . $k ] ?? '' ) ) ), 0, 120 );
		if ( 'country' === $k && $la && ! isset( $la[ $v ] ) ) { $v = ''; }
		if ( $f[1] && '' === $v ) { mxse_zu_konto( 'adr_fehlt', 'shipping' === sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ) ? 'liefer' : 'adresse' ); }
		$w[ $k ] = $v;
	}
	$art = 'shipping' === sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ) ? 'shipping' : 'billing'; // Rechnungs- oder Lieferadresse
	foreach ( $w as $k => $v ) { update_user_meta( $uid, $art . '_' . $k, $v ); }
	mxse_zu_konto( 'adr_ok', 'shipping' === $art ? 'liefer' : 'adresse' );
} );
// Hilfe und Ideen: eine Nachricht an uns (gleicher Weg wie „Deine Idee für die Community“) und die rechtlichen Seiten
function mxse_hilfe() {
	$re = ''; $ic = array( 'Impressum' => '🏢', 'Datenschutz' => '🔒', 'AGB' => '📄', 'Widerruf' => '↩️' );
	foreach ( mxse_recht() as $t => $x ) { $re .= mxse_lade( 'recht:' . $t, $ic[ $t ] ?? '📄', $t, 'Hier lesen' ); }
	if ( '' !== $re ) { $re = '<p class="mxse-fh" style="margin:14px 0 8px">⚖️ Rechtliches</p>' . $re; }
	if ( ! function_exists( 'mxid_senden' ) ) { return $re; }
	return '<div class="mxk-card" id="mxse-hf"><h3 style="margin-top:0">💬 Schreib uns</h3><p class="mxk-small" style="margin:0 0 10px">Du brauchst Hilfe, etwas funktioniert nicht oder du hast eine Idee? Schreib es uns hier.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxid_senden"><input type="hidden" name="_mxid" value="' . esc_attr( wp_create_nonce( 'mxid' ) ) . '">'
		. '<div class="mxse-art"><label class="mxse-c"><input type="radio" name="mxid_art" value="hilfe" checked> 🙋 Ich brauche Hilfe</label><label class="mxse-c"><input type="radio" name="mxid_art" value="idee"> 💡 Ich habe eine Idee</label></div>'
		. '<textarea name="mxid_text" rows="4" maxlength="1500" required placeholder="Schreib uns, worum es geht …" aria-label="Deine Nachricht" style="width:100%;box-sizing:border-box;min-height:110px;padding:10px 12px;border:1px solid #cdd5dc;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px;resize:vertical"></textarea>'
		. '<input type="text" name="mxid_website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">'
		. '<button type="submit" class="mxk-btn" style="margin-top:8px">Senden</button><p class="mxse-hm" style="margin:8px 0 0;font-weight:600;min-height:1.4em"></p></form></div>'
		. '<script>(function(){var w=document.getElementById("mxse-hf");if(!w||!window.fetch||!window.FormData)return;var f=w.querySelector("form"),m=w.querySelector(".mxse-hm");f.addEventListener("submit",function(e){e.preventDefault();var d=new FormData(f);d.append("ajax","1");var b=f.querySelector("button");b.disabled=true;fetch(f.getAttribute("action"),{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){var t={ok:"Danke! Deine Nachricht ist bei uns angekommen.",leer:"Bitte schreib ein paar Worte.",zuviel:"Für heute hast du schon mehrere Nachrichten geschickt. Morgen gerne wieder."};m.style.color=j.ok?"#1a7f37":"#b8302f";m.textContent=t[j.code]||"Das hat leider nicht geklappt. Bitte versuche es noch einmal.";if(j.ok)f.querySelector("textarea").value="";b.disabled=false}).catch(function(){b.disabled=false;m.style.color="#b8302f";m.textContent="Das hat leider nicht geklappt. Bitte versuche es noch einmal."})})})();</script>' . $re;
}

// Übersicht: was ist gerade geteilt, mit Zurücknehmen
function mxse_zu_form( $typ, $id, $btn, $conf ) {
	return '<form method="post" class="mxse-gf" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'' . esc_js( $conf ) . '\')"><input type="hidden" name="action" value="mxse_zurueck"><input type="hidden" name="typ" value="' . esc_attr( $typ ) . '"><input type="hidden" name="id" value="' . (int) $id . '">' . wp_nonce_field( 'mxse_zurueck', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">' . esc_html( $btn ) . '</button></form>';
}
function mxse_kurz( $t ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); return function_exists( 'mb_strlen' ) && mb_strlen( $t ) > 90 ? mb_substr( $t, 0, 90 ) . '…' : $t; }
function mxse_geteilt_html( $uid ) {
	global $wpdb; $gr = array(); $max = 40;
	if ( function_exists( 'mxco_t' ) && $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( mxco_t( 'eintrag' ) ) . "'" ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, woche, tag, text FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND geteilt=1 ORDER BY datum DESC LIMIT ' . $max, $uid ) ) as $r ) {
			$gr['woche'][] = array( '<small>' . esc_html( date_i18n( 'j. M Y', strtotime( $r->tag ) ) ) . ' · Woche ' . (int) $r->woche . '</small>', mxse_kurz( $r->text ), mxse_zu_form( 'woche', $r->id, 'Nicht mehr teilen', 'Diesen Eintrag nicht mehr mit dem BaseCamp teilen? Er bleibt in deinem Journal.' ) );
		}
	}
	if ( function_exists( 'mxer_t' ) && function_exists( 'mxax_t' ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT t.id, t.anon, t.datum, p.text FROM ' . mxer_t( 'teil' ) . ' t JOIN ' . mxax_t( 'post' ) . ' p ON p.id=t.post_id WHERE t.user_id=%d AND p.geloescht IS NULL ORDER BY t.datum DESC LIMIT ' . $max, $uid ) ) as $r ) {
			$gr['erleb'][] = array( '<small>' . esc_html( date_i18n( 'j. M Y', strtotime( $r->datum ) ) ) . ( $r->anon ? ' · anonym' : '' ) . '</small>', mxse_kurz( $r->text ), mxse_zu_form( 'erleb', $r->id, 'Zurücknehmen', 'Den Beitrag im Austausch entfernen? Dein Eintrag im Beobachter bleibt.' ) );
		}
	}
	foreach ( (array) get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'author' => $uid, 'numberposts' => $max, 'meta_key' => 'mxcb_fq_pub', 'meta_value' => '1' ) ) as $p ) {
		$gr['frage'][] = array( '<small>' . esc_html( get_the_date( 'j. M Y', $p ) ) . ( 'vorname' === get_post_meta( $p->ID, 'mxcb_fq_name', true ) ? '' : ' · anonym' ) . '</small>', mxse_kurz( $p->post_title ), mxse_zu_form( 'frage', $p->ID, 'Wieder nur für mich', 'Frage und Antwort wieder nur für dich sichtbar machen?' ) );
	}
	if ( function_exists( 'mxax_t' ) && $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( mxax_t( 'post' ) ) . "'" ) ) {
		$ohne = function_exists( 'mxer_t' ) ? ' AND id NOT IN (SELECT post_id FROM ' . mxer_t( 'teil' ) . ')' : '';
		$th = function_exists( 'mxax_themen' ) ? mxax_themen() : array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, thema, text, datum FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND geloescht IS NULL' . $ohne . ' ORDER BY datum DESC LIMIT ' . $max, $uid ) ) as $r ) {
			$gr['beitrag'][] = array( '<small>' . esc_html( date_i18n( 'j. M Y', strtotime( $r->datum ) ) . ' · ' . ( $th[ $r->thema ] ?? 'Austausch' ) ) . '</small>', mxse_kurz( $r->text ), mxse_zu_form( 'beitrag', $r->id, 'Entfernen', 'Diesen Beitrag im Austausch löschen? Antworten darunter verschwinden auch.' ) );
		}
	}
	$tit = array( 'woche' => '📅 52-Wochen-Journal', 'erleb' => '🌍 Erlebnisse im Austausch', 'frage' => '🔮 FLUX-Fragen', 'beitrag' => '💬 Beiträge im Austausch' );
	// Zugeklappt, zum Aufklappen: in der Zeile steht, wie viel gerade geteilt ist
	$n = 0; foreach ( $gr as $l ) { $n += count( $l ); }
	$h = '<details class="mxse-d mxse-b4" data-s="geteilt" style="margin-top:12px"><summary><span class="i">📋</span><span><b>Was habe ich geteilt?</b><small>' . ( $n ? $n . ( 1 === $n ? ' Eintrag' : ' Einträge' ) . ' im BaseCamp sichtbar' : 'Gerade nichts geteilt' ) . '</small></span></summary><div class="mxse-di">';
	if ( ! $gr ) { return $h . '<p class="mxk-small" style="margin:0">Im BaseCamp ist von dir gerade nichts geteilt.</p></div></details>'; }
	foreach ( $tit as $k => $t ) {
		if ( empty( $gr[ $k ] ) ) { continue; }
		$h .= '<p class="mxse-gt">' . esc_html( $t ) . ' <span>' . count( $gr[ $k ] ) . ( count( $gr[ $k ] ) >= $max ? '+' : '' ) . '</span></p><ul class="mxse-gl">';
		foreach ( $gr[ $k ] as $r ) { $h .= '<li><div>' . $r[0] . '<br>' . esc_html( $r[1] ) . '</div>' . $r[2] . '</li>'; }
		$h .= '</ul>';
	}
	return $h . '</div></details>';
}

function mxse_logbuch() {
	if ( ! function_exists( 'mxtb_einstellungen' ) || ! function_exists( 'mxtb_ok' ) || ! mxtb_ok() ) { return ''; }
	$GLOBALS['mxtb_einst_zurueck'] = 'einstellungen';
	$h = ( function_exists( 'mxtb_css' ) ? mxtb_css() : '' ) . '<div class="mxtb">' . mxtb_einstellungen() . '</div>';
	unset( $GLOBALS['mxtb_einst_zurueck'] );
	return $h;
}

// Anzeigename: so heißt das Mitglied in Community, Austausch, App und Mails (der Name im Konto bleibt unverändert)
add_action( 'admin_post_mxse_name', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_name' );
	$uid = get_current_user_id(); $n = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( (string) ( $_POST['anzeige'] ?? '' ) ) ) ) ); $n = mb_substr( str_replace( '@', '', $n ), 0, 30 );
	if ( '' === $n ) { delete_user_meta( $uid, 'mx_anzeigename' ); } else { update_user_meta( $uid, 'mx_anzeigename', $n ); }
	if ( '' !== $n ) { wp_update_user( array( 'ID' => $uid, 'display_name' => $n ) ); } // überall, wo WordPress den Anzeigenamen nutzt
	wp_safe_redirect( mxse_url( array( 'k' => 'konto', 'gespeichert' => 1 ) ) ); exit;
} );
// Aktuelles Passwort prüfen. Höchstens 5 Fehlversuche in 15 Minuten. Rückgabe: '' (stimmt) oder Meldung
function mxse_pw_pruefen( $uid ) {
	$k = 'mxse_pwf_' . (int) $uid; $n = (int) get_transient( $k ); if ( $n >= 5 ) { return 'zu_oft'; }
	$u = get_userdata( $uid ); $pw = isset( $_POST['pw_akt'] ) ? (string) $_POST['pw_akt'] : ''; // phpcs:ignore -- Passwörter wie bei der Anmeldung unverändert prüfen
	if ( $u && '' !== $pw && wp_check_password( $pw, $u->user_pass, $u->ID ) ) { delete_transient( $k ); return ''; }
	set_transient( $k, $n + 1, 15 * MINUTE_IN_SECONDS ); return 'pw_falsch';
}
function mxse_zu_konto( $m, $s = '' ) { wp_safe_redirect( mxse_url( array_filter( array( 'k' => 'konto', 's' => $s, 'meld' => $m ) ) ) ); exit; }
// E-Mail-Adresse ändern (mit aktuellem Passwort). WordPress schickt dazu selbst einen Hinweis an die alte Adresse
add_action( 'admin_post_mxse_email', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_email' ); $uid = get_current_user_id();
	$neu = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) ); $u = get_userdata( $uid );
	if ( '' === $neu || ! is_email( $neu ) ) { mxse_zu_konto( 'mail_ungueltig', 'mail' ); }
	if ( $u && strtolower( $neu ) === strtolower( $u->user_email ) ) { mxse_zu_konto( 'mail_gleich', 'mail' ); }
	$f = mxse_pw_pruefen( $uid ); if ( '' !== $f ) { mxse_zu_konto( $f, 'mail' ); }
	$da = email_exists( $neu ); if ( $da && (int) $da !== $uid ) { mxse_zu_konto( 'mail_vergeben', 'mail' ); }
	$r = wp_update_user( array( 'ID' => $uid, 'user_email' => $neu ) );
	mxse_zu_konto( is_wp_error( $r ) ? 'fehler' : 'mail_ok', is_wp_error( $r ) ? 'mail' : '' );
} );
// Passwort ändern (mit aktuellem Passwort). Die Person bleibt auf diesem Gerät angemeldet
add_action( 'admin_post_mxse_pw', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_pw' ); $uid = get_current_user_id();
	$p1 = isset( $_POST['pw_neu'] ) ? (string) $_POST['pw_neu'] : ''; $p2 = isset( $_POST['pw_neu2'] ) ? (string) $_POST['pw_neu2'] : ''; // phpcs:ignore -- Passwörter wie bei der Anmeldung unverändert übernehmen
	if ( strlen( $p1 ) < 8 ) { mxse_zu_konto( 'pw_kurz', 'pw' ); }
	if ( $p1 !== $p2 ) { mxse_zu_konto( 'pw_ungleich', 'pw' ); }
	$f = mxse_pw_pruefen( $uid ); if ( '' !== $f ) { mxse_zu_konto( $f, 'pw' ); }
	$r = wp_update_user( array( 'ID' => $uid, 'user_pass' => $p1 ) ); // meldet die Person auf diesem Gerät gleich wieder an
	mxse_zu_konto( is_wp_error( $r ) ? 'fehler' : 'pw_ok', is_wp_error( $r ) ? 'pw' : '' );
} );
function mxse_meldungen() { return array(
	'mail_ok' => array( 1, 'Deine E-Mail-Adresse ist geändert.' ), 'pw_ok' => array( 1, 'Dein Passwort ist geändert.' ),
	'pw_falsch' => array( 0, 'Das aktuelle Passwort stimmt nicht.' ), 'zu_oft' => array( 0, 'Zu viele Versuche. Bitte warte 15 Minuten.' ),
	'mail_ungueltig' => array( 0, 'Bitte gib eine gültige E-Mail-Adresse ein.' ), 'mail_gleich' => array( 0, 'Das ist schon deine E-Mail-Adresse.' ), 'mail_vergeben' => array( 0, 'Diese E-Mail-Adresse gehört schon zu einem anderen Konto.' ),
	'adr_ok' => array( 1, 'Deine Adresse ist gespeichert.' ), 'adr_fehlt' => array( 0, 'Bitte fülle alle Felder aus (Firma und Adresszusatz sind freiwillig).' ),
	'pw_kurz' => array( 0, 'Das neue Passwort braucht mindestens 8 Zeichen.' ), 'pw_ungleich' => array( 0, 'Die beiden neuen Passwörter sind nicht gleich.' ), 'fehler' => array( 0, 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ),
); }
function mxse_konto( $s = '' ) {
	$post = esc_url( admin_url( 'admin-post.php' ) );
	$uid = get_current_user_id(); $an = function_exists( 'mxco_anzeige' ) ? mxco_anzeige( $uid ) : ''; $u = wp_get_current_user(); $em = (string) ( $u->user_email ?? '' );
	$md = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : ''; $M = mxse_meldungen(); $mh = '';
	if ( isset( $M[ $md ] ) ) { $mh = '<p class="mxse-md' . ( $M[ $md ][0] ? ' ok' : '' ) . '" role="status">' . ( $M[ $md ][0] ? '✓ ' : '⚠️ ' ) . esc_html( $M[ $md ][1] ) . '</p>'; }
	$nm = '<div class="mxk-card"><form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxse_name">' . wp_nonce_field( 'mxse_name', '_wpnonce', true, false )
		. '<p style="margin:0 0 2px"><b>👋 Wie sollen wir dich nennen?</b></p><p class="mxk-small" style="margin:0 0 8px">So siehst du im BaseCamp und in Mails aus. Leer = dein Vorname.</p>'
		. '<div class="mxse-nr"><input type="text" name="anzeige" maxlength="30" value="' . esc_attr( $an ) . '" placeholder="' . esc_attr( function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '' ) . '" aria-label="Anzeigename"><button class="mxk-btn">Speichern</button></div></form></div>';
	$fe = function ( $l, $n, $typ, $ac ) { return '<label class="mxse-fl"><span>' . esc_html( $l ) . '</span><input type="' . $typ . '" name="' . $n . '" required autocomplete="' . $ac . '"' . ( 'password' === $typ ? ' autocapitalize="off" spellcheck="false"' : '' ) . '></label>'; };
	$auf = function ( $key, $i, $t, $z, $in ) use ( $s ) { return '<details class="mxse-d" data-s="' . $key . '"' . ( $key === $s ? ' open' : '' ) . '><summary><span class="i">' . $i . '</span><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $z ) . '</small></span></summary><div class="mxse-di">' . $in . '</div></details>'; };
	$lp = function_exists( 'wp_lostpassword_url' ) ? wp_lostpassword_url() : '';
	$ml = $auf( 'mail', '✉️', 'E-Mail ändern', '' !== $em ? $em : 'Deine Adresse zum Anmelden', '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxse_email">' . wp_nonce_field( 'mxse_email', '_wpnonce', true, false )
		. $fe( 'Neue E-Mail-Adresse', 'email', 'email', 'email' ) . $fe( 'Dein aktuelles Passwort', 'pw_akt', 'password', 'current-password' ) . '<button class="mxk-btn">E-Mail ändern</button></form>' );
	$pw = $auf( 'pw', '🔒', 'Passwort ändern', 'Mindestens 8 Zeichen', '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxse_pw">' . wp_nonce_field( 'mxse_pw', '_wpnonce', true, false )
		. $fe( 'Dein aktuelles Passwort', 'pw_akt', 'password', 'current-password' ) . $fe( 'Neues Passwort', 'pw_neu', 'password', 'new-password' ) . $fe( 'Neues Passwort wiederholen', 'pw_neu2', 'password', 'new-password' )
		. '<label class="mxse-zg"><input type="checkbox" onchange="var f=this.form;[\'pw_akt\',\'pw_neu\',\'pw_neu2\'].forEach(function(n){f.elements[n].type=event.target.checked?\'text\':\'password\'})"> Passwörter anzeigen</label>'
		. '<button class="mxk-btn">Passwort ändern</button>' . ( '' !== $lp ? '<p class="mxk-small" style="margin:10px 0 0"><a href="' . esc_url( $lp ) . '">Passwort vergessen?</a></p>' : '' ) . '</form>' );
	// Käufe, Kurse und Adressen klappen hier auf, nichts führt auf eine andere Seite
	$be = ''; $ad = ''; $zw = function ( $t ) { return '<p class="mxse-fh" style="margin:16px 0 8px">' . $t . '</p>'; };
	if ( function_exists( 'wc_get_orders' ) ) {
		$be = mxse_lade( 'bestellungen', '🧾', 'Meine Bestellungen', 'Nummer, Datum, Status, Summe' );
		$la = mxse_laender();
		foreach ( array( 'billing' => array( 'adresse', '🏠', 'Rechnungsadresse' ), 'shipping' => array( 'liefer', '📦', 'Lieferadresse' ) ) as $art => $ax ) {
			$af = '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxse_adresse"><input type="hidden" name="art" value="' . $art . '">' . wp_nonce_field( 'mxse_adresse', '_wpnonce', true, false ); $ort = array();
			foreach ( mxse_adr_felder() as $fk => $f ) {
				$v = (string) get_user_meta( $uid, $art . '_' . $fk, true ); if ( in_array( $fk, array( 'postcode', 'city' ), true ) && '' !== $v ) { $ort[] = $v; }
				if ( 'country' === $fk && $la ) {
					$op = '<option value="">Bitte wählen</option>'; foreach ( $la as $lc => $ln ) { $op .= '<option value="' . esc_attr( $lc ) . '"' . ( $lc === $v ? ' selected' : '' ) . '>' . esc_html( $ln ) . '</option>'; }
					$af .= '<label class="mxse-fl"><span>' . esc_html( $f[0] ) . '</span><select name="adr_country" required autocomplete="' . $art . ' country">' . $op . '</select></label>';
				} else { $af .= '<label class="mxse-fl"><span>' . esc_html( $f[0] ) . '</span><input type="text" name="adr_' . $fk . '" maxlength="120" value="' . esc_attr( $v ) . '"' . ( $f[1] ? ' required' : '' ) . ' autocomplete="' . $art . ' ' . $f[2] . '"></label>'; }
			}
			$ad .= $auf( $ax[0], $ax[1], $ax[2], $ort ? implode( ' ', $ort ) : 'Noch nicht eingetragen', $af . '<button class="mxk-btn">Adresse speichern</button></form>' );
		}
	}
	$ku = has_action( 'woocommerce_account_meine-kurse_endpoint' ) ? mxse_lade( 'kurse', '🎓', 'Meine Kurse', 'Deine gebuchten Kurse' ) : '';
	$zu = has_action( 'woocommerce_account_meine-zugaenge_endpoint' ) ? mxse_lade( 'zugaenge', '🗝', 'Meine Zugänge', 'Deine Mitgliederbereiche' ) : '';
	return $mh . $nm . $ml . $pw . ( '' !== $be . $ku . $zu ? $zw( '🛍 Käufe & Kurse' ) . $be . $ku . $zu : '' ) . ( '' !== $ad ? $zw( '📮 Adressen' ) . $ad : '' );
}
// Meine Daten: alles laden, Logbuch als Text, Konto löschen
function mxse_daten( $uid ) {
	$post = esc_url( admin_url( 'admin-post.php' ) );
	$zf = function ( $akt, $nonce, $i, $t, $z ) use ( $post ) { return '<form method="post" action="' . $post . '" class="mxse-dz"><input type="hidden" name="action" value="' . esc_attr( $akt ) . '">' . wp_nonce_field( $nonce, '_wpnonce', true, false )
		. '<button class="mxse-db"><span class="i">' . $i . '</span><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $z ) . '</small></span><span class="mxse-ch">⬇</span></button></form>'; };
	$h = '<p class="mxk-small" style="margin:0 0 10px">🔒 Deine Daten gehören dir. Hier lädst du sie herunter oder löschst alles.</p><div class="mxk-card mxse-dk">';
	if ( function_exists( 'mxds_sammeln' ) ) { $h .= $zf( 'mxds_export', 'mxds', '📦', 'Alle meine Daten laden', 'Eine Datei mit allem, was du eingetragen hast' ); }
	if ( function_exists( 'mxtb_ok' ) && mxtb_ok() ) { $h .= $zf( 'mxtb_export', 'mxtb', '📓', 'Logbuch als Text laden', 'Alle Logbuch-Einträge zum Lesen' ); }
	$h .= '</div>'; // Träume einfügen und herunterladen stehen in der Karte „Nachtlabor“
	$del = function_exists( 'wc_get_account_endpoint_url' ) ? (string) wc_get_account_endpoint_url( 'delete-account' ) : '';
	if ( '' !== $del ) { $h .= '<div class="mxk-card mxse-dk" style="margin-top:12px"><a class="mxse-db rot" href="' . esc_url( $del ) . '"><span class="i">🗑</span><span><b>Konto und alle Daten löschen</b><small>Endgültig, mit Nachfrage</small></span><span class="mxse-ch">›</span></a></div>'; }
	return $h;
}
// Abmelden: erst nachfragen
function mxse_abmelden() {
	return '<div class="mxk-card" style="text-align:center"><p style="margin:0 0 6px;font-size:18px"><b>Wirklich abmelden?</b></p><p class="mxk-small" style="margin:0 0 14px">Du wirst auf diesem Gerät abgemeldet. Deine Daten bleiben gespeichert, du kannst dich jederzeit wieder anmelden.</p>'
		. '<div class="mxse-ab"><a class="mxk-btn" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Ja, abmelden</a><button type="button" class="mxk-btn mxk-btn2 mxse-x">Abbrechen</button></div></div>';
}

// Träume: Import und Export (die Erinnerungs-Mail steht nur noch unter „E-Mails“)
function mxse_traeume( $uid ) {
	$h = '';
	if ( function_exists( 'mxti_panel' ) ) {
		$im = (string) mxti_panel( $uid );
		if ( '' !== $im ) {
			$im = str_replace( array( 'border:2px solid #5b34d1;margin:16px 0', '#7c3aed', 'rows="10"' ), array( 'margin:0', 'var(--c,#d2694c)', 'rows="5"' ), $im );
			$im = preg_replace( '#<p class="mxk-small">Tabellen \(CSV.*?</p>#s', '<p class="mxk-small">CSV, Excel, JSON, Word, PDF oder Text. Spalten „Datum“ und „Text“.</p>', $im, 1 );
			$im = preg_replace( '#<p class="mxk-small" style="margin:6px 0">So wird gespeichert:.*?</p>#s', '<p class="mxk-small" style="margin:6px 0">Vor dem Speichern siehst du eine Vorschau.</p>', $im, 1 );
			$im = preg_replace( '#<p class="mxk-small" style="margin:8px 0 0">Möglich:.*?</p>#s', '<p class="mxk-small" style="margin:8px 0 0">Auch mehrere Dateien. PDF nur mit Text, keine Scans.</p>', $im, 1 );
			$im = preg_replace( '#(<form\b[^>]*>)#', '$1<input type="hidden" name="mxti_ziel" value="einstellungen">', $im ); $h .= preg_replace( '#<details id="mxti"(?![^>]* open)#', '<details id="mxti" open', $im, 1 ); }
	}
	if ( function_exists( 'mxtr_fuss_html' ) ) {
		$ex = (string) preg_replace( '#<form\b(?:(?!</form>).)*name="action" value="mxtr_einst"(?:(?!</form>).)*</form>#s', '', (string) mxtr_fuss_html( $uid ), 1 );
		$h .= '<div class="mxk-card"><h3 style="margin-top:0">📤 Exportieren</h3><p class="mxk-small" style="margin:0">Lade alle deine Träume als Datei herunter.</p>' . mxse_umleiten( $ex, 'traeume' ) . '</div>';
	}
	if ( '' === $h ) { return ''; }
	return '<style>.mxse-tr #mxti .mxti-h,.mxse-tr #mxti .mxti-pf{display:none}.mxse-tr #mxti>summary{pointer-events:none;list-style:none}.mxse-tr #mxti>summary::-webkit-details-marker{display:none}.mxse-tr .mxbd-fuss{display:block;background:none;border:0;padding:0;margin:0}.mxse-tr .mxbd-aktionen{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 0}.mxse-tr .mxbd-aktionen form{margin:0}.mxse-tr .mxbd-aktionen .mxk-btn{width:100%;min-height:46px}</style><div class="mxse-tr">' . $h . '</div>';
}

// Farben der Bereiche: Rahmen und Balken kräftig, Kacheln in Super-Pastell derselben Farbe
function mxse_farben() { return array( 'start' => array( '#2f8f6b', '#edf7f2' ), 'konto' => array( '#0e8aa8', '#eef7fa' ), 'basecamp' => array( '#d2694c', '#fbf2ee' ), 'portal' => array( '#7c5cff', '#f3efff' ), 'admin' => array( '#64748b', '#f1f4f7' ), 'aus' => array( '#8a6d3b', '#f8f4ec' ) ); }
// Frühere Kachel-Namen (Links aus anderen Bereichen und gespeicherte Rücksprünge) auf die neuen Karten umleiten: array( Karte, Abschnitt )
function mxse_alias( $k, $s = '' ) {
	$a = array( 'analyse' => array( 'ki', 'ana' ), 'lebensbild' => array( 'ki', 'lb' ), 'ruhepol' => array( 'ki', 'ana' ), 'relax' => array( 'zaehler', 'ziele' ), 'traeume' => array( 'nachtlabor', 'traeume' ) );
	return isset( $a[ $k ] ) ? $a[ $k ] : array( $k, $s );
}
// Aktueller Stand je Kachel (eine kurze Zeile), damit man nicht jede Karte öffnen muss
function mxse_stand( $uid ) {
	$o = array(); $u = wp_get_current_user(); $em = (string) ( $u->user_email ?? '' ); if ( '' !== $em ) { $o['konto'] = $em; }
	$ms = $GLOBALS['mxse_mail_stand'] ?? null; if ( is_array( $ms ) && $ms[1] ) { $o['mail'] = $ms[0] . ' von ' . $ms[1] . ' an'; }
	if ( function_exists( 'mxht_items_roh' ) && function_exists( 'mxht_sichtbar' ) && function_exists( 'mxht_wahl' ) ) {
		$w = mxht_wahl( $uid ); $n = 0; $ids = array(); $zsid = array_fill_keys( mxse_zk_tag_sids( $uid ), 1 );
		foreach ( (array) mxht_items_roh( $uid ) as $x ) { $sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid || isset( $ids[ $sid ] ) || isset( $zsid[ $sid ] ) ) { continue; } $ids[ $sid ] = 1; if ( mxht_sichtbar( $x, $w ) ) { $n++; } }
		if ( $ids ) { $o['heute'] = $n . ' von ' . count( $ids ) . ' Punkten'; }
	}
	if ( function_exists( 'mxtb_ok' ) && mxtb_ok() && function_exists( 'mxtb_set' ) && function_exists( 'mxtb_bausteine' ) ) {
		$st = mxtb_set(); $bs = array_diff( array_keys( (array) mxtb_bausteine() ), array( 'trigger', 'gefuehle', 'mittel' ) );
		if ( $bs ) { $o['logbuch'] = count( array_intersect( $bs, (array) ( $st['an'] ?? array() ) ) ) . ' von ' . count( $bs ) . ' Bausteinen'; }
	}
	$zs = $GLOBALS['mxse_zk_stand'] ?? null; if ( is_array( $zs ) && $zs[1] ) { $o['zaehler'] = $zs[0] . ' von ' . $zs[1] . ' angezeigt'; }
	$o['teilen'] = mxse_anon_std() ? 'Anonym' : 'Mit Vornamen';
	return $o;
}
// Mein tragender Satz: Satz, Dauer (1, 3, 7 oder 14 Tage) und Beenden. Rückgabe: array( Zeile für den Kopf, Inhalt ) oder null
add_action( 'admin_post_mxse_satz', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_satz' ); $uid = get_current_user_id();
	if ( function_exists( 'mxen_wsatz_setzen' ) && function_exists( 'mxen_wsatz_tage_merken' ) ) {
		if ( ! empty( $_POST['aus'] ) ) { delete_user_meta( $uid, 'mxen_wsatz' ); }
		else {
			if ( isset( $_POST['oft'] ) && function_exists( 'mxen_satz_ziel_merken' ) ) { mxen_satz_ziel_merken( (int) $_POST['oft'] ); } // gilt auch für den laufenden Satz
			$tg = mxen_wsatz_tage_merken( (int) ( $_POST['tage'] ?? 0 ) ); $sz = mb_substr( trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( (string) ( $_POST['satz'] ?? '' ) ) ) ) ), 0, 300 );
			if ( '' !== $sz ) { // der Satz läuft ab heute für die gewählte Dauer und kommt in die eigene Liste der tragenden Sätze
				mxen_wsatz_setzen( $sz, $tg );
				if ( function_exists( 'mxen_zeilen' ) && function_exists( 'mxen_add' ) && ! in_array( mb_strtolower( $sz ), array_map( 'mb_strtolower', (array) mxen_zeilen( 'tragsatz' ) ), true ) ) { $a = function_exists( 'mxen_aktuell' ) ? mxen_aktuell( 'tragsatz' ) : null; mxen_add( 'tragsatz', ( $a ? rtrim( (string) $a['t'] ) . "\n" : '' ) . $sz, 'selbst', 'Einstellungen' ); }
			}
		}
	}
	wp_safe_redirect( mxse_url( array( 'k' => 'heute', 's' => 'satz', 'gespeichert' => 1 ) ) ); exit;
} );
function mxse_satz( $uid ) {
	if ( ! function_exists( 'mxen_wsatz_setzen' ) || ! function_exists( 'mxen_wsatz' ) || ! function_exists( 'mxen_wsatz_tage' ) || ! function_exists( 'mxen_wsatz_tage_wahl' ) ) { return null; }
	$w = mxen_wsatz( true ); $tg = mxen_wsatz_tage(); $op = '';
	foreach ( mxen_wsatz_tage_wahl() as $k => $l ) { $op .= '<option value="' . (int) $k . '"' . ( (int) $k === $tg ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
	$oz = ''; if ( function_exists( 'mxen_satz_ziel_wahl' ) ) { $zz = (int) mxen_satz_ziel(); foreach ( mxen_satz_ziel_wahl() as $k => $l ) { $oz .= '<option value="' . (int) $k . '"' . ( (int) $k === $zz ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; } } // wie oft am Tag (seit 1.524.0)
	$kopf = $w ? 'Aktiv · noch ' . (int) $w['rest'] . ( 1 === (int) $w['rest'] ? ' Tag' : ' Tage' ) : 'Gerade kein Satz aktiv';
	$h = '<p class="mxk-small" style="margin:0 0 10px">Ein Satz, der dich trägt. Er steht in Mein Tag und im Check-in, du sprichst ihn ' . ( function_exists( 'mxen_satz_ziel' ) ? (int) mxen_satz_ziel() : 10 ) . '× am Tag. Du übernimmst ihn aus deinen Glaubenssätzen (Selbsterkenntnis) oder schreibst ihn hier.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_satz">' . wp_nonce_field( 'mxse_satz', '_wpnonce', true, false )
		. '<label class="mxse-fl"><span>Mein Satz</span><input type="text" name="satz" maxlength="300" value="' . esc_attr( $w ? (string) $w['t'] : '' ) . '" placeholder="Zum Beispiel: Ich darf vertrauen."></label>'
		. '<label class="mxse-fl"><span>Wie lange soll er bleiben?</span><select name="tage">' . $op . '</select></label>'
		. ( '' !== $oz ? '<label class="mxse-fl"><span>Wie oft am Tag möchtest du ihn sagen?</span><select name="oft">' . $oz . '</select></label>' : '' )
		. '<p class="mxk-small" style="margin:0 0 10px">Beim Speichern läuft der Satz ab heute für die gewählte Dauer. Danach wählst du einen neuen.</p>'
		. '<div class="mxse-sb"><button class="mxk-btn">Speichern</button>' . ( $w ? '<button class="mxk-btn mxk-btn2" name="aus" value="1" formnovalidate>Satz beenden</button>' : '' ) . '</div></form>';
	return array( $kopf, $h );
}
// Die Bereiche mit ihren Kacheln. Jede Kachel: k, i (Symbol), t (Titel), s (Zeile), h (Inhalt der Karte) oder u (Link)
function mxse_bereiche( $uid, $auf = '', $s = '' ) {
	$nl = function_exists( 'mxfz_nachtlabor_einst' ) ? (string) mxfz_nachtlabor_einst( $uid ) : ''; $tr = (string) mxse_traeume( $uid );
	// Nachtlabor: Wecker-Plan und darunter Träume einfügen und herunterladen (Import und Export)
	if ( '' !== $tr ) {
		$nb = function ( $key, $i, $t, $z, $in, $offen ) { return '<details class="mxse-d" data-s="' . $key . '"' . ( $offen ? ' open' : '' ) . '><summary><span class="i">' . $i . '</span><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $z ) . '</small></span></summary><div class="mxse-di">' . $in . '</div></details>'; };
		$nl = ( '' !== $nl ? $nb( 'wecker', '⏰', 'Wecker-Plan', 'Deine Bettzeit', $nl, 'traeume' !== $s || 'nachtlabor' !== $auf ) : '' ) . $nb( 'traeume', '📥', 'Träume einfügen & herunterladen', 'Import aus Datei oder Text, Export als Datei', $tr, '' === $nl || ( 'traeume' === $s && 'nachtlabor' === $auf ) );
	}
	$rl = function_exists( 'mxfz_relax_einst' ) ? str_replace( '<h3 style="margin-top:0">🎯 Tagesziele der Zähler</h3><p class="mxk-small" style="margin:0 0 10px">Tippe ein Ziel an, es wird sofort gespeichert.</p>', '', (string) mxfz_relax_einst( $uid, mxse_url( array( 'k' => 'zaehler', 's' => 'ziele', 'gespeichert' => 1 ) ) ) ) : '';
	$ht = function_exists( 'mxht_einst_html' ) ? str_replace( array( 'in deiner Liste „Heute für dich“', ' Mit Haken steht es in der Liste, ohne Haken nicht. Punkte mit „neu“ sind erstmal aus. Alles, wo du etwas eintragen oder anklicken kannst, lässt sich hier wählen.' ), array( 'in „Mein Tag“', ' Schalter an = steht in der Liste. „neu“ ist erstmal aus.' ), (string) mxht_einst_html( $uid ) ) : '';
	// Mein Tag: die Liste (nur Schalter, speichert sofort) und der tragende Satz. Die Tagesziele stehen seit 1.496.0 in der Kachel „Zähler“.
	$sa = mxse_satz( $uid ); $ab = function ( $key, $i, $t, $z, $in, $offen ) { return '<details class="mxse-d" data-s="' . $key . '"' . ( $offen ? ' open' : '' ) . '><summary><span class="i">' . $i . '</span><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $z ) . '</small></span></summary><div class="mxse-di">' . $in . '</div></details>'; };
	if ( '' !== $ht ) {
		if ( '' !== $rl ) { $ht = (string) preg_replace( '#<label class="mxht-ziel">.*?</label>#s', '', $ht ); }
		// Die Punkte der Zähler stehen in der Kachel „Zähler“ (Reiter Mein Tag); beim Speichern dieser Liste behalten sie ihre Wahl
		$ohne = '';
		foreach ( mxse_zk_tag_sids( $uid ) as $zs ) { $ht = (string) preg_replace( '#<label><input type="checkbox" name="an\\[\\]" value="' . preg_quote( $zs, '#' ) . '"[^>]*>.*?</label>#s', '', $ht ); $ohne .= '<input type="hidden" name="ohne[]" value="' . esc_attr( $zs ) . '">'; }
		if ( '' !== $ohne ) { $ht = (string) preg_replace( '#<h4>(?:(?!</h4>).)*</h4>(?=\\s*(?:<h4>|<button class="mxk-btn"))#s', '', str_replace( 'class="mxht-ein">', 'class="mxht-ein">' . $ohne, $ht ) ); }
		if ( $sa ) { $ht = $ab( 'liste', '☀️', 'Meine Liste', 'Was jeden Tag in „Mein Tag“ steht', $ht, 'satz' !== $s ) . $ab( 'satz', '🌟', 'Mein tragender Satz', $sa[0], $sa[1], 'satz' === $s ); }
	} elseif ( $sa ) { $ht = $ab( 'satz', '🌟', 'Mein tragender Satz', $sa[0], $sa[1], 'satz' === $s ); }
	// Zähler: eine Karte mit Reitern (Zähler-Karte, Mein Tag, Logbuch, Tagesziele)
	$zh = mxse_zaehler( $uid, $rl, 'zaehler' === $auf ? ( 'zeigen' === $s ? 'karte' : $s ) : '' ); if ( '' === $zh ) { $zh = $rl; }
	$ki = mxse_ki( $uid, $s, mxse_ana_frei( $uid ) || ( 'ki' === $auf && 'ana' === $s && function_exists( 'mxan_ok' ) && mxan_ok() && function_exists( 'mxan_einst_html' ) ) );
	$lvz = 'Punkte und Abzeichen'; if ( function_exists( 'mxfn_ek_zeile' ) ) { try { $lz = mxfn_ek_zeile( $uid, 'level' ); if ( '' !== $lz[1] ) { $lvz = $lz[1]; } } catch ( \Throwable $e ) { $lvz = 'Punkte und Abzeichen'; } }
	$b = array(
		'konto' => array( 'Mein Konto', 'Name, Zugang, E-Mails, Daten und Hilfe', array(
			array( 'k' => 'konto', 'i' => '👤', 't' => 'Name & Zugang', 's' => 'Name, Passwort, Käufe, Adressen', 'h' => mxse_konto( 'konto' === $auf ? $s : '' ) ),
			array( 'k' => 'mail', 'i' => '✉️', 't' => 'E-Mails', 's' => 'Welche Mails du bekommst', 'h' => mxse_mails( $uid ) ),
			array( 'k' => 'daten', 'i' => '🛡️', 't' => 'Meine Daten', 's' => 'Herunterladen, Konto löschen', 'h' => mxse_daten( $uid ) ),
			array( 'k' => 'hilfe', 'i' => '💬', 't' => 'Hilfe & Ideen', 's' => 'Schreib uns, Rechtliches', 'h' => mxse_hilfe() ),
			array( 'k' => 'level', 'i' => '⭐', 't' => 'Level & Abzeichen', 's' => $lvz, 'mxfn' => function_exists( 'mxfn_boot' ) && function_exists( 'mxtg_werte' ) ? 'level' : '' ), // seit 1.517.0: öffnet die Karte aus Mein Fortschritt
		) ),
		'basecamp' => array( 'BaseCamp', 'Passe deine Bereiche an', array(
			array( 'k' => 'heute', 'i' => '☀️', 't' => 'Mein Tag', 's' => 'Deine Liste für jeden Tag', 'h' => $ht ),
			array( 'k' => 'zaehler', 'i' => '🔢', 't' => 'Zähler', 's' => 'Anzeige, Mein Tag, Logbuch, Ziele', 'h' => $zh ),
			array( 'k' => 'logbuch', 'i' => '📓', 't' => 'Logbuch', 's' => 'Bausteine, Praxis, Zyklus', 'h' => (string) mxse_logbuch() ),
			array( 'k' => 'nachtlabor', 'i' => '🌙', 't' => 'Nachtlabor', 's' => 'Wecker und Import Träume', 'h' => $nl ),
			array( 'k' => 'teilen', 'i' => '🔒', 't' => 'Was andere sehen', 's' => 'Teilen und Privatsphäre', 'h' => mxse_teilen( $uid ) ),
		) ),
		'portal' => array( 'Mentor Portal', 'Deine KI-Begleiter', array(
			array( 'k' => 'ki', 'i' => '🧠', 't' => 'Was die KI lesen darf', 's' => 'Alma, Luna, Deep Dive, Traumdeutung, Analyse', 'h' => $ki ),
		) ),
	);
	$st = mxse_stand( $uid ); // erst jetzt: die Karten oben haben ihre Zahlen schon gezählt
	foreach ( $b as $bk => $x ) {
		$b[ $bk ][2] = array_values( array_filter( $x[2], function ( $q ) { return ! empty( $q['u'] ) || ! empty( $q['mxfn'] ) || '' !== trim( (string) ( $q['h'] ?? '' ) ); } ) );
		foreach ( $b[ $bk ][2] as $n => $q ) { if ( isset( $st[ $q['k'] ] ) ) { $b[ $bk ][2][ $n ]['z'] = $st[ $q['k'] ]; } }
		if ( ! $b[ $bk ][2] ) { unset( $b[ $bk ] ); }
	}
	return $b;
}

function mxse_html( $uid ) {
	list( $auf, $s ) = mxse_alias( isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : '', isset( $_GET['sb'] ) ? sanitize_key( wp_unslash( $_GET['sb'] ) ) : '' );
	$b = mxse_bereiche( $uid, $auf, $s ); $F = mxse_farben(); $gs = ''; $ps = '';
	// Reiter (seit 1.496.0): BaseCamp, Mentor Portal (nur wenn es dort etwas einzustellen gibt) und Admin (nur für die Leitung)
	$adm = function_exists( 'mxap_ok' ) && mxap_ok() && function_exists( 'mxap_url' ) && function_exists( 'mxap_html' );
	$hatmp = isset( $b['portal'] ); $zwei = $hatmp || $adm; $rt = 'bc'; if ( $hatmp ) { foreach ( $b['portal'][2] as $q ) { if ( $q['k'] === $auf ) { $rt = 'mp'; } } }
	if ( $adm && ( 'admin' === $auf || '' === $auf ) ) { $rt = 'ad'; } // für die Leitung steht Admin vorne und ist beim Öffnen schon gewählt (außer ein Link zeigt auf eine andere Karte)
	$tb = function ( $k, $t, $c ) use ( $rt ) { return '<button type="button" data-tab="' . $k . '" class="' . ( $k === $rt ? 'on' : '' ) . '" aria-pressed="' . ( $k === $rt ? 'true' : 'false' ) . '" style="--c:' . $c . '">' . $t . '</button>'; };
	$tabs = $zwei ? '<div class="mxse-tabs" role="group" aria-label="Bereich">' . ( $adm ? $tb( 'ad', 'Admin', $F['admin'][0] ) : '' ) . $tb( 'bc', 'BaseCamp', $F['basecamp'][0] ) . ( $hatmp ? $tb( 'mp', 'Mentor Portal', $F['portal'][0] ) : '' ) . '</div>' : '';
	foreach ( $b as $bk => $x ) {
		$f = $F[ $bk ]; $n = count( $x[2] ); $ks = '';
		foreach ( $x[2] as $i => $q ) {
			// Zeile unter dem Titel: der aktuelle Stand, sonst die kurze Beschreibung
			$in = '<span class="i" aria-hidden="true">' . $q['i'] . '</span><b>' . esc_html( $q['t'] ) . '</b>' . ( isset( $q['z'] ) ? '<small class="st">' . esc_html( $q['z'] ) . '</small>' : '<small>' . esc_html( $q['s'] ) . '</small>' ); $br = ( $n % 2 && $i === $n - 1 ) ? ' br' : '';
			if ( ! empty( $q['u'] ) ) { $ks .= '<a class="mxse-k' . $br . '" href="' . esc_url( $q['u'] ) . '">' . $in . '</a>'; continue; }
			if ( ! empty( $q['mxfn'] ) ) { $ks .= '<button type="button" class="mxse-k' . $br . '" data-mxfn="' . esc_attr( $q['mxfn'] ) . '" data-c="' . esc_attr( $f[0] ) . '" aria-haspopup="dialog">' . $in . '</button>'; continue; } // Karte aus Mein Fortschritt (Level & Abzeichen)
			$ks .= '<button type="button" class="mxse-k' . $br . '" data-k="' . esc_attr( $q['k'] ) . '" aria-haspopup="dialog">' . $in . '</button>';
			$ps .= '<div class="mxse-p' . ( in_array( $q['k'], array( 'admin', 'konto', 'daten' ), true ) ? '' : ' sw' ) . '" data-k="' . esc_attr( $q['k'] ) . '" data-t="' . esc_attr( $q['i'] . ' ' . $q['t'] ) . '" data-c="' . esc_attr( $f[0] ) . '" data-p="' . esc_attr( $f[1] ) . '" hidden>' . $q['h'] . '</div>';
		}
		// Abmelden steht unten im Bereich „Mein Konto“, als eigene Zeile mit Nachfrage
		$ab = 'konto' === $bk ? '<button type="button" class="mxse-aus" data-k="abmelden" aria-haspopup="dialog"><span class="i" aria-hidden="true">🚪</span><b>Abmelden</b><span class="mxse-ch" aria-hidden="true">›</span></button>' : '';
		$tab = 'portal' === $bk ? 'mp' : 'bc';
		$gs .= '<section class="mxse-g" data-tab="' . $tab . '"' . ( $zwei && $tab !== $rt ? ' hidden' : '' ) . ' style="--c:' . $f[0] . ';--p:' . $f[1] . '"><header><b>' . esc_html( $x[0] ) . '</b><small>' . esc_html( $x[1] ) . '</small></header><div class="mxse-ks">' . $ks . '</div>' . $ab . '</section>';
	}
	// Schnell einrichten (der Fragen-Durchlauf) steht oben im Reiter BaseCamp. Admin (nur für die Leitung sichtbar) hat den eigenen Reiter.
	$fd = $F['admin'];
	$admin = $adm ? (string) mxap_html( $uid, 'kacheln' ) : ''; // die vier Bereiche stehen links, der Inhalt öffnet rechts als Karte
	if ( $adm ) { $ps .= '<div class="mxse-p" data-k="admin" data-t="🛠 Admin" data-c="' . esc_attr( $fd[0] ) . '" data-p="' . esc_attr( $fd[1] ) . '" hidden>' . mxap_html( $uid, 'karte' ) . '</div>'; } // öffnet als Karte (am Desktop rechts), nicht als eigene Seite
	$su = function_exists( 'mxa_start_url' ) ? mxa_start_url() : ( function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' ) ); $fs = $F['start']; $fa = $F['aus'];
	$start = '<a class="mxse-start" style="--c:' . $fs[0] . ';--p:' . $fs[1] . '" href="' . esc_url( add_query_arg( 'willkommen', 1, $su ) ) . '"><span class="i" aria-hidden="true">✨</span><span><b>Schnell einrichten</b><small>Ein paar einfache Fragen, und alles stellt sich passend für dich ein</small></span><span class="mxse-ch" aria-hidden="true">›</span></a>';
	$ps .= '<div class="mxse-p" data-k="abmelden" data-t="🚪 Abmelden" data-c="' . esc_attr( $fa[0] ) . '" data-p="' . esc_attr( $fa[1] ) . '" hidden>' . mxse_abmelden() . '</div>';
	return ( function_exists( 'mxfn_boot' ) ? mxfn_boot( $uid ) : '' ) . mxse_css() . '<div class="mxse-w" id="mxse-w" data-auf="' . esc_attr( $auf ) . '" data-ok="' . ( isset( $_GET['gespeichert'] ) ? '1' : '' ) . '" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxse_laden' ) ) . '">'
		. '<h2 class="mxse-h">⚙️ Konto &amp; Einstellungen</h2><p class="mxse-l">Tippe eine Kachel an. Schalter speichern sofort.</p>'
		. '<div class="mxse-2"><div class="mxse-li">' . $tabs . '<div class="mxse-st" data-tab="bc"' . ( $zwei && 'bc' !== $rt ? ' hidden' : '' ) . '>' . $start . '</div><div class="mxse-gs">' . ( $adm ? '<section class="mxse-g mxse-gad" data-tab="ad" data-erste="admin"' . ( 'ad' !== $rt ? ' hidden' : '' ) . ' style="--c:' . $fd[0] . ';--p:' . $fd[1] . '"><header><b>Admin</b><small>Nur für dich sichtbar</small></header><div class="mxse-ada">' . $admin . '</div></section>' : '' ) . $gs . '</div></div>'
		. '<div class="mxse-ov" hidden><div class="mxse-sh" role="dialog" aria-modal="true" aria-labelledby="mxse-tt"><div class="mxse-shk"><b id="mxse-tt"></b><button type="button" class="mxse-x" aria-label="Schließen">&#10005;</button></div><div class="mxse-shb">' . $ps . '</div></div></div></div>'
		. '<div class="mxse-toast" role="status" aria-live="polite" hidden></div></div>' . mxse_js();
}
function mxse_css() {
	return '<style>.mxse-tabs{display:flex;gap:4px;margin:0 0 12px;padding:4px;border-radius:14px;background:rgba(20,17,43,.07)}.mxse-w .mxse-tabs button,.mxse-w .mxse-tabs button:hover,.mxse-w .mxse-tabs button:focus{flex:1 1 0;min-width:0;min-height:44px;margin:0;padding:6px 8px;border:0!important;border-radius:11px!important;background:none!important;color:#3a3655!important;font:inherit;font-size:15px;font-weight:700;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}.mxse-w .mxse-tabs button.on{background:var(--c)!important;color:#fff!important}.mxse-w .mxse-tabs button:focus-visible{outline:3px solid var(--c);outline-offset:2px}.mxse-g[hidden],.mxse-st[hidden],.mxse-zp[hidden]{display:none!important}.mxse-zt{display:flex;gap:4px;margin:0 0 12px;padding:4px;border-radius:14px;background:rgba(20,17,43,.07)}.mxse-w .mxse-zt button,.mxse-w .mxse-zt button:hover,.mxse-w .mxse-zt button:focus{flex:1 1 auto;min-width:0;min-height:42px;margin:0;padding:6px 4px;border:0!important;border-radius:11px!important;background:none!important;color:#3a3655!important;font:inherit;font-size:13.5px;font-weight:700;white-space:nowrap;cursor:pointer;box-shadow:none!important;text-transform:none;letter-spacing:0}.mxse-w .mxse-zt button.on{background:var(--kc,#d2694c)!important;color:#fff!important}.mxse-zx{opacity:.75}.mxse-zh{margin:18px 0 4px!important;font-size:16px!important}.mxse-ada{padding:12px}.mxse-ada .mxse-start{margin:0!important}' . <<<'CSS'
.mxse-ul{margin:0;padding-left:0;list-style:none}.mxse-ul li{margin:0 0 8px;line-height:1.45}.mxse-ul li:last-child{margin:0}
.mxse-c{display:flex;gap:10px;align-items:center;margin:8px 0;padding:12px;border-radius:12px;background:var(--p,#f3efff);border:1px solid rgba(20,17,43,.12);font-weight:600;cursor:pointer}.mxse-c input{width:20px;height:20px;margin:0;flex:none}.mxse-c small{font-weight:400;opacity:.75;margin-left:4px}
.mxse-b{display:flex;flex-wrap:wrap;gap:8px}
.mxse-t{width:100%;border-collapse:separate;border-spacing:0 8px;table-layout:fixed}.mxse-t th{text-align:center;font-size:14px;padding:4px}.mxse-t thead th:first-child,.mxse-t tbody th{width:44%}.mxse-t tbody th{text-align:left;font-weight:700}.mxse-t td{text-align:center}.mxse-ck{display:inline-flex;align-items:center;justify-content:center;padding:6px;cursor:pointer}
.mxse-gt{margin:14px 0 4px;font-weight:700}.mxse-di>.mxse-gt:first-child{margin-top:0}.mxse-gt span{font-weight:400;opacity:.65;font-size:13px}.mxse-gl{list-style:none;margin:0;padding:0}.mxse-gl li{display:flex;gap:10px;align-items:center;justify-content:space-between;padding:9px 0;border-top:1px solid rgba(20,17,43,.1);line-height:1.35}.mxse-gl li>div{min-width:0;overflow-wrap:anywhere}.mxse-gl small{opacity:.7}.mxse-gf{margin:0;flex:none}
.mxan-c{display:flex;gap:10px;align-items:flex-start;margin:6px 0;padding:11px 12px;border-radius:12px;background:var(--p,#f3efff);border:1px solid rgba(20,17,43,.12);cursor:pointer;line-height:1.35}.mxan-c input{width:20px;height:20px;margin:1px 0 0;flex:none}.mxan-c small{display:block;font-weight:400;opacity:.75}.mxan-c b{font-weight:600}
.mxse-w{color:#14112b}.mxse-h{margin:0 0 4px;font-size:22px;line-height:1.2;color:#14112b}.mxse-l{margin:0 0 14px;font-size:14px;line-height:1.4;color:#5a567a}
.mxse-gs{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}
@media(min-width:1000px){.mxse-gs{grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:stretch}}
.mxse-g{margin:0;border:2px solid var(--c);border-radius:20px;background:#fff;overflow:hidden}
.mxse-g>header{display:flex;flex-direction:column;gap:1px;padding:9px 14px 10px;background:var(--c);color:#fff}.mxse-g>header b{font-size:17px;line-height:1.2;color:#fff}.mxse-g>header small{font-size:12.5px;line-height:1.25;color:#fff;opacity:.92}
.mxse-ks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:12px}
.mxse-ks .mxse-k,.mxse-ks .mxse-k:hover,.mxse-ks .mxse-k:focus{display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:3px;min-height:108px;width:100%;box-sizing:border-box;margin:0;padding:12px 12px 12px 14px;border-radius:16px!important;border:1.5px solid var(--c)!important;background:var(--p)!important;color:#14112b!important;text-align:left;text-decoration:none!important;font:inherit;cursor:pointer;box-shadow:none!important;-webkit-tap-highlight-color:transparent}
.mxse-ks .mxse-k:focus-visible{outline:3px solid var(--c);outline-offset:2px}
.mxse-k .i{font-size:26px;line-height:1.1}.mxse-k b{font-size:15.5px;line-height:1.2;color:#14112b}.mxse-k small{font-size:12.5px;line-height:1.3;color:#5a567a;font-weight:400}
.mxse-k.br{grid-column:1/-1;min-height:76px}
.mxse-ov{position:fixed;inset:0;z-index:99999;display:flex;align-items:flex-end;justify-content:center;background:rgba(10,8,28,.6)}.mxse-ov[hidden]{display:none!important}
.mxse-sh{display:flex;flex-direction:column;width:100%;max-width:820px;max-height:92vh;max-height:92dvh;box-sizing:border-box;border-radius:22px 22px 0 0;background:#fff;border:2px solid var(--c,#7c5cff);border-bottom:0;overflow:hidden;color:#14112b}
.mxse-shk{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 10px 10px 16px;background:var(--c,#7c5cff);color:#fff;flex:none}.mxse-shk b{font-size:17px;line-height:1.25;color:#fff}
.mxse-shk .mxse-x,.mxse-shk .mxse-x:hover,.mxse-shk .mxse-x:focus{flex:none;width:40px;height:40px;padding:0;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.22)!important;color:#fff!important;font-size:18px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxse-shb{flex:1 1 auto;overflow:auto;-webkit-overflow-scrolling:touch;padding:14px 14px calc(18px + env(safe-area-inset-bottom))}
@media(max-width:699px){.mxse-sh{max-height:calc(100vh - 130px);max-height:calc(100dvh - 130px)}.mxse-shb{padding-bottom:calc(120px + env(safe-area-inset-bottom))}}
@media(min-width:700px){.mxse-ov{align-items:center;padding:20px}.mxse-sh{border-radius:22px;border-bottom:2px solid var(--c,#7c5cff);max-height:88vh}.mxse-shb{padding:18px 20px 20px}}
.mxse-p[hidden]{display:none!important}.mxse-p .mxk-card{margin:0 0 12px;border-radius:14px}.mxse-p .mxk-card:last-child{margin-bottom:0}.mxse-p h3{font-size:16px}
.mxse-p.sw input[type=checkbox]{-webkit-appearance:none;appearance:none;position:relative;flex:none;width:46px!important;height:26px!important;margin:0!important;border-radius:26px;border:0;background:#c9c6d6;cursor:pointer;transition:background .15s;vertical-align:middle}
.mxse-p.sw input[type=checkbox]:before{content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.3);transition:transform .15s}
.mxse-p.sw input[type=checkbox]:checked{background:var(--c,#7c5cff)}.mxse-p.sw input[type=checkbox]:checked:before{transform:translateX(20px)}.mxse-p.sw input[type=checkbox]:disabled{opacity:.55}
.mxse-p.sw input[type=checkbox]:focus-visible{outline:3px solid var(--c,#7c5cff);outline-offset:2px}
.mxse-p.sw input[type=radio]{accent-color:var(--c,#7c5cff)}
.mxse-p form.mxse-auto button[type=submit],.mxse-p form.mxse-auto button:not([type]){display:none!important}
.mxse-d{margin:0 0 10px;border:1.5px solid var(--c,#7c5cff);border-radius:16px;background:#fff;overflow:hidden}.mxse-d:last-child{margin:0}
.mxse-d>summary{display:flex;align-items:center;gap:12px;padding:12px 40px 12px 14px;background:var(--p,#f3efff);cursor:pointer;list-style:none;position:relative}.mxse-d>summary::-webkit-details-marker{display:none}
.mxse-d>summary .i{font-size:22px;flex:none}.mxse-d>summary b{display:block;font-size:15.5px;line-height:1.2}.mxse-d>summary small{display:block;font-size:12.5px;line-height:1.3;color:#5a567a}
.mxse-d>summary:after{content:"";position:absolute;right:16px;top:50%;width:8px;height:8px;margin-top:-7px;border-right:2.5px solid var(--c,#7c5cff);border-bottom:2.5px solid var(--c,#7c5cff);transform:rotate(45deg);transition:transform .15s}.mxse-d[open]>summary:after{transform:rotate(225deg);margin-top:-2px}
.mxse-di{padding:12px}.mxse-di .mxk-card{box-shadow:none}
.mxse-art{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 8px}.mxse-art .mxse-c{margin:0;font-size:14px}
.mxse-nr{display:flex;gap:8px;align-items:stretch}.mxse-nr input{flex:1 1 auto;min-width:0;margin:0!important;font-size:16px;box-sizing:border-box}.mxse-nr .mxk-btn{flex:none;width:auto;margin:0}
.mxse-lz .mxse-lr{display:flex;align-items:center;gap:12px;padding:12px 2px;border-top:1px solid rgba(20,17,43,.1);color:#14112b!important;text-decoration:none!important;font-size:16px}.mxse-lz .mxse-lr:first-of-type{margin-top:4px}.mxse-lr .i{font-size:20px;flex:none}.mxse-lr b{flex:1 1 auto;font-weight:600}.mxse-ch{font-size:22px;color:var(--c,#0e8aa8);line-height:1}
.mxse-mz{padding-top:4px;padding-bottom:4px}.mxse-mz .mxm-r{display:flex;flex-wrap:nowrap;align-items:center;justify-content:space-between;gap:14px;margin:0;padding:12px 0;border-bottom:1px solid rgba(20,17,43,.1)}.mxse-mz .mxm-r:last-child{border:0}.mxse-mz .mxm-r>div{flex:1 1 auto;min-width:0}.mxse-mz .mxm-r b{display:block;font-size:15.5px;line-height:1.25}.mxse-mz .mxm-r .mxk-small{display:block;margin-top:2px;font-size:13px;line-height:1.35}.mxse-sw{flex:none;display:inline-flex;margin:0}
.mxse-ab{display:flex;flex-direction:column;gap:10px}.mxse-ab .mxk-btn{width:100%;margin:0;text-align:center;box-sizing:border-box}
.mxse-info p{margin:0 0 6px;font-size:14.5px;line-height:1.4}.mxse-info p:last-child{margin:0}.mxse-fh{margin:0 0 6px;font-weight:700;font-size:15px}
.mxse-c{padding:10px 12px;margin:6px 0;font-size:15px;font-weight:600}.mxse-c span{flex:1 1 auto}
.mxse-tr #mxti>summary{display:none}.mxse-tr #mxti{border:0!important;padding:0!important;background:none!important;box-shadow:none!important}.mxse-tr #mxti details>summary{font-size:15px}
.mxse-p .mxht-ein label{flex-direction:row-reverse!important;justify-content:space-between!important;align-items:center!important;margin:0!important;padding:9px 0!important;border-bottom:1px solid rgba(20,17,43,.08);font-size:15px!important}
.mxse-p .mxht-ein label>span{flex:1 1 auto}
.mxse-p.sw .mxht-ein input[type=checkbox]{position:relative!important;margin:0!important;flex:none!important}
.mxse-p .mxht-ein h4{margin:16px 0 2px;padding:0 0 4px;font-size:13px;letter-spacing:.05em;text-transform:uppercase;color:var(--c);border-bottom:2px solid var(--c)}
.mxse-p .mxht-ein .mxht-nb{margin:6px 0 4px}.mxse-p .mxht-ein .mxht-nb .mxk-btn{flex:1;width:auto;min-height:38px;padding:6px 12px;font-size:14px;margin:0}
.mxse-p .mxht-ein label.mxht-ziel select{min-height:38px;min-width:130px}
.mxse-p .mxfz-zf{margin:0}.mxse-p .mxfz-zf label{padding:8px 0;border:0;border-bottom:1px solid rgba(20,17,43,.08);border-radius:0;background:transparent;font-size:15px}.mxse-p .mxfz-zf select{min-width:96px;min-height:38px}
.mxse-p .mxse-er{display:flex;gap:8px;align-items:center;margin:0 0 8px}.mxse-p .mxse-er input[type=text]{flex:1 1 auto;min-width:0;height:44px!important;margin:0!important}.mxse-p .mxse-er input[type=number]{flex:0 0 74px;width:74px!important;max-width:74px!important;height:44px!important;margin:0!important;padding:0 8px!important;text-align:center}.mxse-p .mxse-del{flex:0 0 44px;width:44px;height:44px;display:flex!important;align-items:center;justify-content:center;border-radius:12px;border:1px solid rgba(20,17,43,.15)!important;background:#fff;cursor:pointer;margin:0!important;padding:0!important}.mxse-p .mxse-del input{display:none!important}.mxse-p .mxse-del:has(input:checked){background:#fbe3e0;border-color:#c0392b!important}.mxse-p .mxse-del span{font-size:18px}.mxse-p .mxse-zr{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 8px}.mxse-p .mxse-zr label{margin:0!important;font-weight:600}.mxse-p .mxse-zr input{width:84px!important;max-width:84px!important;height:44px!important;margin:0!important;text-align:center}.mxse-p .mxse-di .mxtb-l{margin:10px 0 4px!important;font-size:14px!important}
.mxse-p .mxse-di .mxtb-chk{display:block!important;gap:0!important}.mxse-p .mxse-di .mxtb-chk small{display:none!important}.mxse-p .mxse-di .mxtb-chk label{display:flex!important;flex-direction:row-reverse!important;align-items:center!important;justify-content:space-between!important;gap:12px;width:100%!important;box-sizing:border-box;margin:0!important;padding:10px 2px!important;border:0!important;border-bottom:1px solid rgba(20,17,43,.08)!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;font-size:15px}.mxse-p .mxse-di .mxtb-chk label>span{flex:1 1 auto;min-width:0}.mxse-p .mxse-di .mxtb-chk label b{font-weight:600}.mxse-p.sw .mxse-di .mxtb-chk input[type=checkbox]{position:relative!important;width:46px!important;min-width:46px!important;height:26px!important;flex:none!important;margin:0!important}
.mxse-k small.st{color:var(--c);font-weight:700;overflow-wrap:anywhere}
.mxse-li{min-width:0}
.mxse-w .mxse-start,.mxse-w .mxse-start:hover,.mxse-w .mxse-start:focus{display:flex;align-items:center;gap:12px;width:100%;margin:0 0 14px;padding:13px 14px;border-radius:18px!important;border:2px solid var(--c)!important;background:var(--p)!important;color:#14112b!important;text-decoration:none!important;box-sizing:border-box;font:inherit;text-align:left;cursor:pointer;box-shadow:none!important}
.mxse-w .mxse-adm.on{box-shadow:0 0 0 3px var(--c)!important}
.mxse-start .i{font-size:28px;flex:none;line-height:1}.mxse-start>span:nth-child(2){flex:1 1 auto;min-width:0}.mxse-start b{display:block;font-size:16.5px;line-height:1.2;color:#14112b}.mxse-start small{display:block;margin-top:2px;font-size:12.5px;line-height:1.3;color:#5a567a}.mxse-start .mxse-ch{flex:none;color:var(--c);font-size:26px}
.mxse-w .mxse-aus,.mxse-w .mxse-aus:hover,.mxse-w .mxse-aus:focus{display:flex;align-items:center;gap:12px;width:calc(100% - 24px);box-sizing:border-box;margin:0 12px 12px;padding:11px 14px;min-height:48px;border-radius:16px!important;border:1.5px solid #c9b998!important;background:#f8f4ec!important;color:#14112b!important;font:inherit;text-align:left;cursor:pointer;box-shadow:none!important}
.mxse-aus .i{font-size:22px;flex:none}.mxse-aus b{flex:1 1 auto;font-size:15.5px}.mxse-aus .mxse-ch{color:#8a6d3b}
.mxse-ks .mxse-k.on,.mxse-w .mxse-aus.on{box-shadow:0 0 0 3px var(--c,#8a6d3b)!important}
.mxse-md{margin:0 0 12px;padding:10px 12px;border-radius:12px;background:#fbe9e7;border:1px solid #e3a59c;color:#8f2218;font-weight:700;font-size:14.5px;line-height:1.35}.mxse-md.ok{background:#e8f6ee;border-color:#9fd3b3;color:#17663a}
.mxse-fl{display:block;margin:0 0 10px}.mxse-fl span{display:block;margin:0 0 4px;font-size:13.5px;font-weight:700;color:#14112b}.mxse-fl input{width:100%!important;box-sizing:border-box;height:46px!important;margin:0!important;padding:0 12px!important;border:1px solid #cdd5dc!important;border-radius:12px!important;background:#fff!important;color:#14112b!important;font-size:16px!important}
.mxse-zg{display:flex;align-items:center;gap:8px;margin:0 0 12px;font-size:14px;cursor:pointer}.mxse-zg input{width:20px;height:20px;margin:0;flex:none;accent-color:var(--c,#0e8aa8)}
.mxse-dk{padding-top:2px;padding-bottom:2px}.mxse-dz{margin:0}
.mxse-p .mxse-db,.mxse-p .mxse-db:hover,.mxse-p .mxse-db:focus{display:flex;align-items:center;gap:12px;width:100%;box-sizing:border-box;margin:0;padding:12px 2px;border:0!important;border-bottom:1px solid rgba(20,17,43,.08)!important;border-radius:0!important;background:transparent!important;color:#14112b!important;text-align:left;text-decoration:none!important;font:inherit;cursor:pointer;box-shadow:none!important}
.mxse-dk>:last-child .mxse-db,.mxse-dk>a.mxse-db:last-child{border-bottom:0!important}
.mxse-db .i{font-size:22px;flex:none}.mxse-db>span:nth-child(2){flex:1 1 auto;min-width:0}.mxse-db b{display:block;font-size:15px;line-height:1.25}.mxse-db small{display:block;font-size:12.5px;line-height:1.3;color:#5a567a}.mxse-db .mxse-ch{flex:none;font-size:18px;color:var(--c,#0e8aa8)}.mxse-db.rot b{color:#b8302f}.mxse-db.rot .mxse-ch{font-size:22px;color:#b8302f}
.mxse-fl select{width:100%!important;box-sizing:border-box;height:46px!important;margin:0!important;padding:0 10px!important;border:1px solid #cdd5dc!important;border-radius:12px!important;background:#fff!important;color:#14112b!important;font-size:16px!important}
.mxse-rt .mxk-account h3{margin:12px 0 8px;font-size:15px}.mxse-rt .mxk-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}.mxse-rt .mxk-card{margin:0;padding:12px 14px}.mxse-rt .mxk-card p{margin:8px 0 0}.mxse-rt table{width:100%;border-collapse:collapse}.mxse-rt td,.mxse-rt th{padding:8px 4px;text-align:left;border-bottom:1px solid rgba(20,17,43,.1)}
.mxse-rt{font-size:14.5px;line-height:1.55;overflow-wrap:anywhere}.mxse-rt h1,.mxse-rt h2,.mxse-rt h3,.mxse-rt h4{margin:14px 0 6px;font-size:16px;line-height:1.3;color:#14112b}.mxse-rt>:first-child{margin-top:0}.mxse-rt p{margin:0 0 10px}.mxse-rt img,.mxse-rt table{max-width:100%;height:auto}
.mxse-bl{list-style:none;margin:0;padding:0}.mxse-bl li{padding:10px 0;border-bottom:1px solid rgba(20,17,43,.1)}.mxse-bl li:first-child{padding-top:0}.mxse-bl li:last-child{border:0;padding-bottom:0}.mxse-bl .k{display:flex;justify-content:space-between;gap:10px;font-size:15px}.mxse-bl .k span{font-weight:700;white-space:nowrap}.mxse-bl small{display:block;color:#5a567a;font-size:13px}.mxse-bl p{margin:4px 0 0;font-size:14px;line-height:1.4}
.mxse-sb{display:flex;gap:8px;flex-wrap:wrap}.mxse-sb .mxk-btn{flex:1 1 140px;margin:0}
.mxse-alle{margin:12px 0 0;text-align:center}.mxse-alle .mxk-btn{width:100%;margin:0;box-sizing:border-box}
.mxse-dl{margin:0 0 12px}.mxse-dl>b{display:block;margin:0 0 6px;font-size:14px}.mxse-dl textarea{display:none!important}
.mxse-dl ul{list-style:none;margin:0 0 8px;padding:0;display:flex;flex-wrap:wrap;gap:6px}.mxse-dl li{display:inline-flex;align-items:center;gap:6px;padding:5px 6px 5px 11px;border-radius:999px;background:var(--p,#fbf2ee);border:1px solid var(--c,#d2694c);font-size:14px;font-weight:600}
.mxse-p .mxse-dl li button,.mxse-p .mxse-dl li button:hover{width:26px;height:26px;min-height:0;margin:0;padding:0;border-radius:50%!important;border:0!important;background:rgba(20,17,43,.1)!important;color:#14112b!important;font-size:13px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxse-dl .leer{margin:0 0 8px;font-size:13.5px;color:#5a567a}.mxse-dl .zu{display:flex;gap:8px;align-items:stretch}.mxse-dl .zu input{flex:1 1 auto;min-width:0;height:44px!important;margin:0!important;font-size:16px!important;box-sizing:border-box}.mxse-dl .zu .mxk-btn{flex:none;width:auto;margin:0;min-height:44px}
@media(min-width:1000px){
.mxse-2{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:22px;align-items:start}
.mxse-gs{grid-template-columns:minmax(0,1fr);gap:14px}
.mxse-ks .mxse-k,.mxse-ks .mxse-k:hover,.mxse-ks .mxse-k:focus{min-height:88px}
.mxse-ov,.mxse-ov[hidden]{position:sticky;top:70px;inset:auto;top:70px;z-index:1;display:block!important;padding:0;background:none}
.mxse-sh{max-width:none;max-height:calc(100vh - 110px);border-radius:20px}
.mxse-shk{padding:12px 16px}.mxse-shk .mxse-x{display:none!important}
}
.mxse-toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom));transform:translateX(-50%);z-index:100000;padding:10px 18px;border-radius:999px;background:#14112b;color:#fff;font-weight:700;font-size:15px;box-shadow:0 6px 20px rgba(0,0,0,.25)}.mxse-toast[hidden]{display:none!important}.mxse-toast.f{background:#b8302f}
CSS
	. '</style>';
}
function mxse_js() {
	return '<script>' . <<<'JS'
(function(){var w=document.getElementById("mxse-w");if(!w)return;var ov=w.querySelector(".mxse-ov"),sh=w.querySelector(".mxse-sh"),tt=document.getElementById("mxse-tt"),to=w.querySelector(".mxse-toast"),von=null,tz=0;
// Am Desktop steht die Karte rechts neben den Kacheln (kein Fenster über der Seite), am Handy kommt sie von unten
var mq=window.matchMedia?window.matchMedia("(min-width:1000px)"):null;function breit(){return !!(mq&&mq.matches)}
function toast(t,f){to.textContent=t;to.classList.toggle("f",!!f);to.hidden=false;clearTimeout(tz);tz=setTimeout(function(){to.hidden=true},f?4000:1800)}
function auf(k,ohne){var p=w.querySelector('.mxse-p[data-k="'+k+'"]');if(!p)return false;w.querySelectorAll(".mxse-p").forEach(function(x){x.hidden=x!==p});sh.style.setProperty("--c",p.getAttribute("data-c"));sh.style.setProperty("--p",p.getAttribute("data-p"));tt.textContent=p.getAttribute("data-t");ov.hidden=false;
w.querySelectorAll("button[data-k]").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-k")===k)});w.querySelector(".mxse-shb").scrollTop=0;
if(breit()){sh.setAttribute("aria-modal","false");return true}sh.setAttribute("aria-modal","true");document.documentElement.style.overflow="hidden";if(!ohne){von=w.querySelector('button[data-k="'+k+'"]');w.querySelector(".mxse-x").focus()}return true}
function zu(){if(breit())return;ov.hidden=true;document.documentElement.style.overflow="";w.querySelectorAll("button[data-k].on").forEach(function(b){b.classList.remove("on")});if(von){von.focus();von=null}}
function erste(){var g=w.querySelector(".mxse-g:not([hidden])[data-erste]");if(g){auf(g.getAttribute("data-erste"),true);return}var b=w.querySelector(".mxse-g:not([hidden]) button[data-k]")||w.querySelector("button.mxse-k[data-k]");if(b)auf(b.getAttribute("data-k"),true)}
w.addEventListener("click",function(e){var b=e.target.closest("button[data-k]");if(b&&w.contains(b)){auf(b.getAttribute("data-k"));return}if(e.target.closest(".mxse-x")||e.target===ov){zu()}});
w.querySelectorAll(".mxse-tabs button").forEach(function(b){b.addEventListener("click",function(){var t=b.getAttribute("data-tab");w.querySelectorAll(".mxse-tabs button").forEach(function(x){var on=x===b;x.classList.toggle("on",on);x.setAttribute("aria-pressed",on?"true":"false")});w.querySelectorAll(".mxse-g[data-tab],.mxse-st[data-tab]").forEach(function(g){g.hidden=g.getAttribute("data-tab")!==t});if(breit())erste()})});w.addEventListener("click",function(e){var a=e.target.closest?e.target.closest(".mxse-gad a.mxap-k"):null;if(a)auf("admin")});w.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".mxse-zt button"):null;if(!b)return;var t=b.getAttribute("data-zt"),p=b.closest(".mxse-p");p.querySelectorAll(".mxse-zt button").forEach(function(x){var on=x===b;x.classList.toggle("on",on);x.setAttribute("aria-pressed",on?"true":"false")});p.querySelectorAll(".mxse-zp").forEach(function(x){x.hidden=x.getAttribute("data-zt")!==t})});document.addEventListener("keydown",function(e){if("Escape"===e.key&&!ov.hidden)zu()});
// Formulare, die nur aus Schaltern bestehen, speichern sofort (ohne Knopf)
function senden(f,dann){fetch(f.getAttribute("action")||location.href,{method:"POST",body:new FormData(f),credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;toast("✓ Gespeichert");if(dann)dann()}).catch(function(){toast("Das hat nicht geklappt. Bitte versuche es noch einmal.",1)})}
w.querySelectorAll(".mxse-p.sw form").forEach(function(f){if(f.hasAttribute("onsubmit")||f.closest("#mxse-hf")||f.closest(".mxse-tr"))return;var el=[].slice.call(f.elements),wahl=0,sub=0,ok=true;el.forEach(function(x){var t=(x.type||"").toLowerCase();if("checkbox"===t||"radio"===t){wahl++;if(x.hasAttribute("onchange"))ok=false}else if("submit"===t){sub++}else if("hidden"!==t&&"button"!==t&&"fieldset"!==t){ok=false}});if(!ok||!wahl||1!==sub)return;f.classList.add("mxse-auto");var z=0;function spaeter(){clearTimeout(z);z=setTimeout(function(){senden(f,function(){stand(f)})},350)}f.addEventListener("change",spaeter);f.addEventListener("click",function(e){if(e.target.closest("a[onclick],button[type=button]"))setTimeout(spaeter,30)});});
// Stand auf der Kachel gleich mitziehen (ohne neu zu laden)
function kz(k){var s=w.querySelector('button.mxse-k[data-k="'+k+'"] small.st');return s}
function stand(f){var p=f.closest(".mxse-p");if(!p)return;var k=p.getAttribute("data-k"),s=kz(k);if(!s)return;
if("mail"===k){var a=p.querySelectorAll(".mxse-sw input"),n=0;a.forEach(function(x){if(x.checked)n++});s.textContent=n+" von "+a.length+" an"}
else if("heute"===k){var b=p.querySelectorAll('.mxht-ein input[type=checkbox]'),m=0;b.forEach(function(x){if(x.checked)m++});s.textContent=m+" von "+b.length+" Punkten"}
else if("zaehler"===k){var c=p.querySelectorAll('.mxse-zp[data-zt="karte"] .mxse-sw input'),q=0;c.forEach(function(x){if(x.checked)q++});s.textContent=q+" von "+c.length+" angezeigt"}
else if("teilen"===k){var r=p.querySelector('input[name=anon]:checked');if(r)s.textContent="1"===r.value?"Anonym":"Mit Vornamen"}}
// Logbuch: Schalter speichern sofort (das ganze Formular), Textfelder weiter mit „Speichern“
var lb=w.querySelector('.mxse-p[data-k="logbuch"] form');if(lb){var lz=0;lb.addEventListener("change",function(e){if(e.target.type!=="checkbox")return;clearTimeout(lz);lz=setTimeout(function(){senden(lb,function(){var s=kz("logbuch"),c=lb.querySelectorAll('input[name="an[]"]'),n=0;c.forEach(function(x){if(x.checked)n++});if(s&&c.length)s.textContent=n+" von "+c.length+" Bausteinen"})},350)})}
// Tagesziele der Zähler: beim Auswählen speichern, ohne die Seite neu zu laden
w.querySelectorAll(".mxse-p .mxfz-zf select").forEach(function(x){x.removeAttribute("onchange");x.onchange=null;x.addEventListener("change",function(){senden(x.form)})});
// Zyklus nachtragen: Datum wählen statt tippen. Das Textfeld bleibt (versteckt) die Quelle, gespeichert wird sofort
w.querySelectorAll(".mxse-dl").forEach(function(d){var ta=d.querySelector("textarea");if(!ta)return;var ul=document.createElement("ul"),leer=document.createElement("p"),zu=document.createElement("div"),inp=document.createElement("input"),ok=document.createElement("button");leer.className="leer";leer.textContent="Noch nichts eingetragen.";zu.className="zu";inp.type="date";inp.max=new Date().toISOString().slice(0,10);inp.setAttribute("aria-label",(d.getAttribute("data-l")||"Datum")+" hinzufügen");ok.type="button";ok.className="mxk-btn mxk-btn2";ok.textContent="＋ Hinzufügen";zu.appendChild(inp);zu.appendChild(ok);d.appendChild(ul);d.appendChild(leer);d.appendChild(zu);
function liste(){return ta.value.split(/\s+/).filter(function(x){return /^\d{4}-\d{2}-\d{2}$/.test(x)}).sort().reverse()}
function schoen(x){var t=new Date(x+"T12:00:00");return isNaN(t)?x:t.toLocaleDateString("de-DE",{day:"numeric",month:"short",year:"numeric"})}
function mal(){var l=liste();ul.innerHTML="";leer.hidden=l.length>0;l.forEach(function(x){var li=document.createElement("li"),b=document.createElement("button");li.appendChild(document.createTextNode(schoen(x)));b.type="button";b.textContent="✕";b.setAttribute("aria-label",schoen(x)+" entfernen");b.onclick=function(){setze(liste().filter(function(y){return y!==x}))};li.appendChild(b);ul.appendChild(li)})}
function setze(l){ta.value=l.slice().sort().join("\n");mal();if(ta.form)senden(ta.form)}
ok.onclick=function(){var v=inp.value;if(!/^\d{4}-\d{2}-\d{2}$/.test(v)){inp.focus();return}var l=liste();if(l.indexOf(v)<0)l.push(v);inp.value="";setze(l)};mal()});
// Abschnitte, die ihren Inhalt erst beim Aufklappen holen (Bestellungen, rechtliche Seiten)
w.querySelectorAll("details[data-lade]").forEach(function(d){d.addEventListener("toggle",function(){if(!d.open||d.getAttribute("data-da"))return;d.setAttribute("data-da","1");var z=d.querySelector(".mxse-di"),f=new FormData();f.append("action","mxse_laden");f.append("was",d.getAttribute("data-lade"));f.append("n",w.getAttribute("data-n"));z.innerHTML='<p class="mxk-small" style="margin:0">Lädt …</p>';
fetch(w.getAttribute("data-ajax"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success)throw 0;z.innerHTML=j.data.html}).catch(function(){d.removeAttribute("data-da");z.innerHTML='<p class="mxk-small" style="margin:0">Das hat nicht geklappt. Bitte klappe den Abschnitt noch einmal auf.</p>'})})});
w.querySelectorAll(".mxse-shk .mxse-x").forEach(function(x){x.addEventListener("click",function(e){e.stopPropagation();zu()})});
var k=w.getAttribute("data-auf");if(!(k&&auf(k,true))&&breit())erste();if(w.getAttribute("data-ok"))toast("✓ Gespeichert");
if(mq){var um=function(){if(breit()){document.documentElement.style.overflow="";if(ov.hidden)erste()}else{ov.hidden=true;w.querySelectorAll("button[data-k].on").forEach(function(b){b.classList.remove("on")})}};if(mq.addEventListener)mq.addEventListener("change",um);else if(mq.addListener)mq.addListener(um)}
})();
JS
	. '</script>';
}
