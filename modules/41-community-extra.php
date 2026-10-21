<?php
/**
 * Matrixxer Core: Community Extra (Abzeichen und Erfolgsgeschichten).
 * Haengt sich per Filter in die Community ein. Praefix mxcb_.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

// ===========================================================================
// 1) Abzeichen
// ===========================================================================
function mxcb_defs() {
	return array(
		'erster'  => array( '&#127793;', 'Erster Eintrag', 'Du hast deinen ersten Tagebucheintrag geschrieben.' ),
		't10'     => array( '&#128211;', '10 Tage geschrieben', 'An 10 verschiedenen Tagen etwas ins Tagebuch geschrieben.' ),
		's7'      => array( '&#128293;', '7 Tage in Folge', 'Sieben Tage hintereinander ins Tagebuch geschrieben.' ),
		's30'     => array( '&#9889;', '30 Tage in Folge', 'Dreißig Tage hintereinander ins Tagebuch geschrieben.' ),
		'geteilt' => array( '&#128172;', 'Erster geteilter Beitrag', 'Du hast etwas mit der Community geteilt.' ),
		'antwort' => array( '&#129309;', 'Erste Antwort', 'Du hast jemand anderem geantwortet.' ),
		'flux'    => array( '&#128302;', 'Erste Frage an FLUX', 'Du hast FLUX deine erste Wochenfrage gestellt.' ),
		'buddy'   => array( '&#129309;', 'Erster Buddy', 'Du hast in der Community einen Buddy gefunden.' ),
		'tr1'     => array( '&#128564;', 'Erstes Traumprotokoll', 'Du hast deinen ersten Traum- oder Erlebniseintrag gemacht.' ),
		'tr7'     => array( '&#128173;', '7 Tage Traumprotokoll', 'Sieben Tage hintereinander ins Traumprotokoll eingetragen.' ),
		'klar1'   => array( '&#127752;', 'Erster Klartraum', 'Du hast einen Klartraum festgehalten.' ),
		'astral1' => array( '&#127756;', 'Erste Astralreise', 'Du hast eine Astralreise festgehalten.' ),
		'einstieg' => array( '&#128302;', 'Erster Astralreise-Test', 'Du hast den 7-Tage-Einstieg zum Astralreise-Test abgeschlossen.' ),
		'u1'      => array( '&#127919;', 'Erster Übungsschritt', 'Du hast deinen ersten Schritt in einer Übungsreihe geschafft.' ),
		'ureihe'  => array( '&#127941;', 'Reihe abgeschlossen', 'Du hast eine ganze Übungsreihe abgeschlossen.' ),
		'w4'      => array( '&#127769;', 'Woche 4 erreicht', 'Du bist in Woche 4 angekommen.' ),
		'w10'     => array( '&#11088;', 'Woche 10 erreicht', 'Du bist in Woche 10 angekommen.' ),
		'w26'     => array( '&#127775;', 'Halbzeit: Woche 26', 'Du hast die Hälfte des Jahres erreicht.' ),
		'w52'     => array( '&#127942;', 'Woche 52 erreicht', 'Du hast das ganze Jahr durchgehalten.' ),
	);
}
function mxcb_stats( $uid ) {
	global $wpdb;
	$te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
	$days = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT tag FROM $te WHERE user_id=%d ORDER BY tag ASC LIMIT 1500", $uid ) );
	$best = 0; $run = 0; $prev = '';
	foreach ( $days as $d ) {
		$run = ( $prev && gmdate( 'Y-m-d', strtotime( $prev . ' +1 day' ) ) === $d ) ? $run + 1 : 1;
		if ( $run > $best ) { $best = $run; } $prev = $d;
	}
	$tr = function_exists( 'mxtr_stats' ) ? mxtr_stats( $uid ) : array( 'tr' => 0, 'trserie' => 0, 'klar' => 0, 'astral' => 0 );
	$tr += function_exists( 'mxu_stats' ) ? mxu_stats( $uid ) : array( 'u_schritte' => 0, 'u_reihen' => 0 );
	return $tr + array(
		'tage'    => count( $days ),
		'serie'   => $best,
		'geteilt' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $te WHERE user_id=%d AND geteilt=1", $uid ) ),
		'antwort' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $ta a JOIN $te e ON e.id=a.eintrag_id WHERE a.user_id=%d AND e.user_id<>%d", $uid, $uid ) ),
		'flux'    => (int) count( get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'author' => $uid, 'numberposts' => 1, 'fields' => 'ids' ) ) ),
		'woche'   => count( mxco_stand( $uid ) ),
		'buddy'   => (int) get_user_meta( $uid, 'mxbd_je', true ),
		'einstieg' => (int) get_user_meta( $uid, 'mxe_fertig', true ),
	);
}
function mxcb_pruefe( $uid ) {
	static $done = array();
	$have = get_user_meta( $uid, 'mxcb_badges', true ); if ( ! is_array( $have ) ) { $have = array(); }
	if ( isset( $done[ $uid ] ) ) { return $have; }
	$done[ $uid ] = true;
	$s = mxcb_stats( $uid );
	$ok = array(
		'erster' => $s['tage'] >= 1, 't10' => $s['tage'] >= 10, 's7' => $s['serie'] >= 7, 's30' => $s['serie'] >= 30,
		'geteilt' => $s['geteilt'] >= 1, 'antwort' => $s['antwort'] >= 1, 'flux' => $s['flux'] >= 1, 'buddy' => $s['buddy'] >= 1, 'u1' => $s['u_schritte'] >= 1, 'ureihe' => $s['u_reihen'] >= 1, 'einstieg' => $s['einstieg'] >= 1,
		'tr1' => $s['tr'] >= 1, 'tr7' => $s['trserie'] >= 7, 'klar1' => $s['klar'] >= 1, 'astral1' => $s['astral'] >= 1,
		'w4' => $s['woche'] >= 4, 'w10' => $s['woche'] >= 10, 'w26' => $s['woche'] >= 26, 'w52' => $s['woche'] >= 52,
	);
	$neu = array();
	foreach ( $ok as $k => $v ) { if ( $v && ! isset( $have[ $k ] ) ) { $have[ $k ] = time(); $neu[] = $k; } }
	if ( $neu ) {
		update_user_meta( $uid, 'mxcb_badges', $have );
		$n = get_user_meta( $uid, 'mxcb_neu', true ); $n = is_array( $n ) ? $n : array();
		update_user_meta( $uid, 'mxcb_neu', array_values( array_unique( array_merge( $n, $neu ) ) ) );
	}
	return $have;
}
add_action( 'mxco_gespeichert', 'mxcb_pruefe' );

function mxcb_html( $uid, $titel = 'Deine Abzeichen' ) {
	$have = mxcb_pruefe( $uid ); $defs = mxcb_defs();
	$h = '<div class="mxk-card mxcb-card"><h3>' . esc_html( $titel ) . ' <span class="mxk-small">' . count( $have ) . ' von ' . count( $defs ) . '</span></h3><div class="mxcb-grid">';
	foreach ( $defs as $k => $d ) {
		$on = isset( $have[ $k ] );
		$h .= '<div class="mxcb-b' . ( $on ? ' on' : '' ) . '" title="' . esc_attr( $d[2] ) . '"><span class="mxcb-i" aria-hidden="true">' . ( $on ? $d[0] : '&#128274;' ) . '</span><span class="mxcb-t">' . esc_html( $d[1] ) . '</span></div>';
	}
	return $h . '</div></div>';
}
add_filter( 'mxco_aside', function ( $h, $uid ) { return $h . mxcb_html( $uid ); }, 10, 2 );
add_filter( 'mxkonto_dashboard_extra', function ( $h, $uid ) { return $h . '<div class="mxkonto-zg">' . mxcb_html( $uid, 'Deine Abzeichen' ) . '</div>'; }, 10, 2 );
// Hinweis bei neuem Abzeichen (einmalig)
add_filter( 'mxco_oben', function ( $h, $uid ) {
	if ( ! empty( $_GET['ansicht'] ) ) { return $h; } // Meldung nur auf der Uebersicht
	mxcb_pruefe( $uid );
	$n = get_user_meta( $uid, 'mxcb_neu', true );
	if ( ! is_array( $n ) || ! $n ) { return $h; }
	delete_user_meta( $uid, 'mxcb_neu' );
	$defs = mxcb_defs(); $t = array();
	foreach ( $n as $k ) { if ( isset( $defs[ $k ] ) ) { $t[] = $defs[ $k ][0] . ' ' . esc_html( $defs[ $k ][1] ); } }
	return $t ? $h . '<div class="mxk-card mxcb-neu"><b>Neues Abzeichen!</b> ' . implode( ' &nbsp; ', $t ) . '</div>' : $h;
}, 10, 2 );

// ===========================================================================
// 2) Erfolgsgeschichten
// ===========================================================================
add_action( 'init', function () {
	register_post_type( 'mx_geschichte', array(
		'labels' => array( 'name' => 'Erfolgsgeschichten', 'singular_name' => 'Erfolgsgeschichte', 'edit_item' => 'Geschichte prüfen', 'all_items' => 'Erfolgsgeschichten' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=mx_woche', 'supports' => array( 'title', 'editor' ), 'capability_type' => 'post', 'has_archive' => false, 'rewrite' => false,
	) );
}, 7 );
add_action( 'add_meta_boxes_mx_geschichte', function () {
	add_meta_box( 'mxcb_info', 'Einreichung', function ( $p ) {
		$u = get_userdata( (int) $p->post_author );
		echo '<p><b>Von:</b> ' . esc_html( $u ? $u->display_name . ' (' . $u->user_email . ')' : 'unbekannt' ) . '</p><p><b>Anzeige:</b> ' . ( 'vorname' === get_post_meta( $p->ID, 'mxcb_name', true ) ? 'mit Vorname' : 'anonym' ) . '</p><p><b>Woche beim Einreichen:</b> ' . (int) get_post_meta( $p->ID, 'mxcb_woche', true ) . '</p><p><b>Einverständnis:</b> ' . ( get_post_meta( $p->ID, 'mxcb_ok', true ) ? esc_html( date_i18n( 'j.n.Y H:i', (int) get_post_meta( $p->ID, 'mxcb_ok', true ) ) ) : 'fehlt' ) . '</p><p class="description">Zum Freigeben oben rechts auf „Veröffentlichen“ klicken. Bitte Heilversprechen und medizinische Aussagen vorher herausnehmen.</p>';
	}, 'mx_geschichte', 'side', 'high' );
} );

function mxcb_darf_einreichen( $uid ) {
	if ( count( mxco_stand( $uid ) ) >= 4 ) { return true; }
	return function_exists( 'mxcx_erreicht' ) && (bool) mxcx_erreicht( $uid );
}
function mxcb_eigene( $uid ) {
	return get_posts( array( 'post_type' => 'mx_geschichte', 'post_status' => array( 'pending', 'publish' ), 'author' => $uid, 'numberposts' => 10, 'orderby' => 'date', 'order' => 'DESC' ) );
}
add_action( 'admin_post_mxcb_senden', function () {
	mxco_need_login(); check_admin_referer( 'mxcb_senden' );
	$uid = get_current_user_id(); $zu = array( 'ansicht' => 'geschichten' );
	if ( ! mxcb_darf_einreichen( $uid ) ) { mxco_back( $zu + array( 'meld' => 'nochnicht' ) ); }
	if ( empty( $_POST['einverstanden'] ) ) { mxco_back( $zu + array( 'meld' => 'zustimmung' ) ); }
	$titel = sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) );
	$text  = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
	$text  = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1800 ) : substr( $text, 0, 1800 );
	$titel = function_exists( 'mb_substr' ) ? mb_substr( $titel, 0, 90 ) : substr( $titel, 0, 90 );
	if ( strlen( $text ) < 40 ) { mxco_back( $zu + array( 'meld' => 'kurz' ) ); }
	if ( ! mxco_limit( $uid, 10 ) ) { mxco_back( $zu + array( 'meld' => 'zuviel' ) ); }
	foreach ( mxcb_eigene( $uid ) as $x ) { if ( 'pending' === $x->post_status ) { mxco_back( $zu + array( 'meld' => 'offen' ) ); } }
	$id = wp_insert_post( array( 'post_type' => 'mx_geschichte', 'post_status' => 'pending', 'post_author' => $uid, 'post_title' => '' !== $titel ? $titel : 'Meine Erfahrung', 'post_content' => $text ), true );
	if ( is_wp_error( $id ) || ! $id ) { mxco_back( $zu + array( 'meld' => 'fehler' ) ); }
	update_post_meta( $id, 'mxcb_name', isset( $_POST['anzeige'] ) && 'vorname' === $_POST['anzeige'] ? 'vorname' : 'anonym' );
	update_post_meta( $id, 'mxcb_woche', count( mxco_stand( $uid ) ) );
	update_post_meta( $id, 'mxcb_ok', time() );
	wp_mail( get_option( 'admin_email' ), 'Neue Erfolgsgeschichte zur Freigabe', "Es wartet eine neue Erfolgsgeschichte in der Community auf Freigabe:\n\n" . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
	mxco_back( $zu + array( 'meld' => 'gesendet' ) );
} );
add_action( 'admin_post_mxcb_zurueck', function () {
	mxco_need_login(); check_admin_referer( 'mxcb_zurueck' );
	$uid = get_current_user_id(); $p = get_post( (int) ( $_POST['id'] ?? 0 ) );
	if ( $p && 'mx_geschichte' === $p->post_type && (int) $p->post_author === $uid ) { wp_delete_post( $p->ID, true ); mxco_back( array( 'ansicht' => 'geschichten', 'meld' => 'zurueck' ) ); }
	mxco_back( array( 'ansicht' => 'geschichten' ) );
} );

function mxcb_geschichten_html( $uid ) {
	$msg = array(
		'gesendet' => 'Danke! Deine Geschichte ist angekommen. Wir lesen sie durch und geben sie frei.', 'zurueck' => 'Deine Geschichte wurde gelöscht.', 'zustimmung' => 'Bitte setze das Häkchen bei der Einverständniserklärung.',
		'kurz' => 'Bitte schreibe etwas mehr (mindestens ein paar Sätze).', 'offen' => 'Deine letzte Geschichte wartet noch auf Freigabe.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'nochnicht' => 'Du kannst ab Woche 4 oder nach deinem ersten Geschenk eine Geschichte einreichen.', 'fehler' => 'Das hat leider nicht geklappt.',
	);
	$m = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$h = '<div class="mxk-card"><h3>Erfolgsgeschichten</h3><p>Hier erzählen Mitglieder, was sie erlebt haben. Das kann Mut machen, wenn du gerade am Anfang stehst.</p></div>';
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'gesendet', 'zurueck' ), true ) ? 'ok' : 'fehl' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$eig = mxcb_eigene( $uid ); $offen = false;
	foreach ( $eig as $x ) { if ( 'pending' === $x->post_status ) { $offen = true; } }
	foreach ( $eig as $x ) {
		$h .= '<div class="mxk-card mxcb-eigen"><p class="mxk-small"><b>Deine Geschichte „' . esc_html( $x->post_title ) . '“</b> · ' . ( 'pending' === $x->post_status ? 'wartet auf Freigabe' : 'veröffentlicht' ) . '</p>'
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Diese Geschichte wirklich löschen?\')"><input type="hidden" name="action" value="mxcb_zurueck"><input type="hidden" name="id" value="' . (int) $x->ID . '">' . wp_nonce_field( 'mxcb_zurueck', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Löschen</button></form></div>';
	}
	if ( ! $offen ) {
		if ( mxcb_darf_einreichen( $uid ) ) {
			$h .= '<div class="mxk-card"><h3>Deine Geschichte teilen</h3><p class="mxk-small">Was hat sich für dich verändert? Was hast du erlebt? Bitte schreibe nur von deinen eigenen Erfahrungen und keine medizinischen Versprechen oder Heilaussagen. Wir lesen jede Geschichte, bevor sie erscheint, und können sie behutsam kürzen.</p>'
				. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxcb_senden">' . wp_nonce_field( 'mxcb_senden', '_wpnonce', true, false )
				. '<p><label>Überschrift (optional)<br><input type="text" name="titel" maxlength="90"></label></p>'
				. '<p><label>Deine Geschichte<br><textarea name="text" rows="6" maxlength="1800" required></textarea></label></p>'
				. '<p class="mxk-small"><b>Wie sollen wir dich zeigen?</b><br><label><input type="radio" name="anzeige" value="vorname" checked> Mit meinem Vornamen</label><br><label><input type="radio" name="anzeige" value="anonym"> Anonym (als „Mitglied“)</label></p>'
				. '<p class="mxk-small"><label><input type="checkbox" name="einverstanden" value="1" required> Ich bin einverstanden, dass meine Geschichte nach Prüfung für Mitglieder der Matrixxer Community sichtbar veröffentlicht wird. Ich kann sie jederzeit hier selbst löschen.</label></p>'
				. '<p><button class="mxk-btn">Geschichte einsenden</button></p></form></div>';
		} else {
			$h .= '<div class="mxk-card"><p class="mxk-small">Eigene Geschichten kannst du ab Woche 4 oder nach deinem ersten Geschenk einreichen. Du bist jetzt in Woche ' . (int) count( mxco_stand( $uid ) ) . '.</p></div>';
		}
	}
	$q = get_posts( array( 'post_type' => 'mx_geschichte', 'post_status' => 'publish', 'numberposts' => 40, 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( $q ) {
		$h .= '<div class="mxcb-liste">';
		foreach ( $q as $p ) {
			$wer = 'vorname' === get_post_meta( $p->ID, 'mxcb_name', true ) ? mxco_name( (int) $p->post_author ) : 'Mitglied';
			$wk = (int) get_post_meta( $p->ID, 'mxcb_woche', true );
			$h .= '<div class="mxk-card mxcb-story"><h4>' . esc_html( $p->post_title ) . '</h4>' . wpautop( wp_kses_post( $p->post_content ) ) . '<p class="mxk-small">' . esc_html( $wer ) . ( $wk ? ' · in Woche ' . $wk . ' geschrieben' : '' ) . '</p></div>';
		}
		$h .= '</div>';
	} else {
		$h .= '<div class="mxk-card"><p class="mxk-small">Hier erscheinen bald die ersten Geschichten.</p></div>';
	}
	return $h;
}
add_filter( 'mxco_tabs', function ( $t ) { $t['geschichten'] = array( 'Erfolgsgeschichten', mxco_url( array( 'ansicht' => 'geschichten' ) ) ); return $t; } );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'geschichten' === $ans ? mxcb_geschichten_html( $uid ) : $x; }, 10, 3 );

// ===========================================================================
// 3) Frage der Woche an FLUX (eine kostenlose Frage pro Woche und Mitglied)
// ===========================================================================
function mxcb_fq_antworten() { return array( 'Ja' => 'Ja', 'Nein' => 'Nein', 'Vielleicht' => 'Vielleicht', 'Mehr oder weniger' => 'Mehr oder weniger', 'Keine Antwort' => 'Dazu gibt FLUX keine Antwort' ); }
function mxcb_fq_woche() { return current_time( 'o-\WW' ); }
add_action( 'init', function () {
	register_post_type( 'mx_flux_woche', array(
		'labels' => array( 'name' => 'Fragen der Woche', 'singular_name' => 'Frage der Woche', 'edit_item' => 'Frage beantworten', 'all_items' => 'Fragen der Woche an FLUX', 'not_found' => 'Noch keine Fragen' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=mx_woche', 'supports' => array( 'title' ), 'capability_type' => 'post', 'has_archive' => false, 'rewrite' => false,
	) );
}, 7 );
function mxcb_fq_antwort_html( $id ) {
	$a = (string) get_post_meta( $id, 'mxcb_fq_a', true ); $t = (string) get_post_meta( $id, 'mxcb_fq_t', true );
	if ( '' === $a && '' === $t ) { return ''; }
	$map = mxcb_fq_antworten(); $o = '<div class="mxcb-fa"><span class="mxcb-fl">FLUX antwortet</span>';
	if ( '' !== $a ) { $o .= '<b class="mxcb-fb">' . esc_html( isset( $map[ $a ] ) ? ( 'Keine Antwort' === $a ? 'Dazu gibt FLUX keine Antwort' : $a ) : $a ) . '</b>'; }
	if ( '' !== $t ) { $o .= '<p>' . nl2br( esc_html( $t ) ) . '</p>'; }
	return $o . '</div>';
}
function mxcb_fq_beantwortet( $id ) { return '' !== (string) get_post_meta( $id, 'mxcb_fq_a', true ) || '' !== (string) get_post_meta( $id, 'mxcb_fq_t', true ); }
function mxcb_fq_eigene( $uid, $n = 30 ) {
	return get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'author' => $uid, 'numberposts' => $n, 'orderby' => 'date', 'order' => 'DESC' ) );
}
function mxcb_fq_wer( $p ) { return 'vorname' === get_post_meta( $p->ID, 'mxcb_fq_name', true ) ? mxco_name( (int) $p->post_author ) : 'Mitglied'; }

add_action( 'admin_post_mxcb_fq_senden', function () {
	mxco_need_login(); check_admin_referer( 'mxcb_fq_senden' );
	$uid = get_current_user_id(); $zu = array( 'ansicht' => 'flux' );
	$q = trim( sanitize_textarea_field( wp_unslash( $_POST['frage'] ?? '' ) ) ); $q = trim( preg_replace( '/\s+/u', ' ', $q ) );
	$q = function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 200 ) : substr( $q, 0, 200 );
	if ( strlen( $q ) < 8 ) { mxco_back( $zu + array( 'meld' => 'kurz' ) ); }
	if ( ! mxco_limit( $uid, 10 ) ) { mxco_back( $zu + array( 'meld' => 'zuviel' ) ); }
	$wk = mxcb_fq_woche();
	foreach ( mxcb_fq_eigene( $uid, 5 ) as $x ) { if ( get_post_meta( $x->ID, 'mxcb_fq_woche', true ) === $wk ) { mxco_back( $zu + array( 'meld' => 'schon' ) ); } }
	$id = wp_insert_post( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'post_author' => $uid, 'post_title' => $q ), true );
	if ( is_wp_error( $id ) || ! $id ) { mxco_back( $zu + array( 'meld' => 'fehler' ) ); }
	update_post_meta( $id, 'mxcb_fq_woche', $wk );
	update_post_meta( $id, 'mxcb_fq_pub', ! empty( $_POST['oeffentlich'] ) ? 1 : 0 );
	update_post_meta( $id, 'mxcb_fq_name', isset( $_POST['anzeige'] ) && 'vorname' === $_POST['anzeige'] ? 'vorname' : 'anonym' );
	update_post_meta( $id, 'mxcb_fq_woche_nr', count( mxco_stand( $uid ) ) );
	mxcb_pruefe( $uid );
	if ( apply_filters( 'mxcb_fq_admin_mail', true ) ) {
		wp_mail( get_option( 'admin_email' ), 'Neue Frage an FLUX (Community)', "Neue Frage der Woche:\n\n" . $q . "\n\nBeantworten: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
	}
	mxco_back( $zu + array( 'meld' => 'gesendet' ) );
} );
add_action( 'admin_post_mxcb_fq_aktion', function () {
	mxco_need_login(); check_admin_referer( 'mxcb_fq_aktion' );
	$uid = get_current_user_id(); $p = get_post( (int) ( $_POST['id'] ?? 0 ) ); $zu = array( 'ansicht' => 'flux' );
	if ( ! $p || 'mx_flux_woche' !== $p->post_type || (int) $p->post_author !== $uid ) { mxco_back( $zu ); }
	$do = sanitize_key( $_POST['do'] ?? '' );
	if ( 'del' === $do ) { wp_delete_post( $p->ID, true ); mxco_back( $zu + array( 'meld' => 'weg' ) ); }
	if ( 'pub' === $do && mxcb_fq_beantwortet( $p->ID ) ) { update_post_meta( $p->ID, 'mxcb_fq_pub', 1 ); update_post_meta( $p->ID, 'mxcb_fq_name', isset( $_POST['anzeige'] ) && 'vorname' === $_POST['anzeige'] ? 'vorname' : 'anonym' ); mxco_back( $zu + array( 'meld' => 'pub' ) ); }
	if ( 'priv' === $do ) { update_post_meta( $p->ID, 'mxcb_fq_pub', 0 ); mxco_back( $zu + array( 'meld' => 'priv' ) ); }
	mxco_back( $zu );
} );

function mxcb_fq_html( $uid ) {
	$msg = array( 'gesendet' => 'Deine Frage ist bei FLUX angekommen. Sobald sie beantwortet ist, bekommst du eine Mail.', 'kurz' => 'Bitte schreibe deine Frage etwas ausführlicher.', 'schon' => 'Du hast diese Woche schon eine Frage gestellt. Ab Montag kannst du die nächste stellen.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'fehler' => 'Das hat leider nicht geklappt.', 'weg' => 'Deine Frage wurde gelöscht.', 'pub' => 'Deine Frage und die Antwort sind jetzt für die Community sichtbar.', 'priv' => 'Deine Frage ist wieder nur für dich sichtbar.' );
	$m = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$h = '<div class="mxk-card"><h3>Frage an FLUX</h3><p>Jede Woche kannst du <b>eine Frage</b> an FLUX stellen, kostenlos. Stelle sie so, dass man sie mit <b>Ja oder Nein</b> beantworten kann. FLUX antwortet meist mit Ja oder Nein, manchmal mit Vielleicht, Mehr oder weniger oder ein paar eigenen Worten. Die Antwort ist ein Impuls und eine Orientierung und ersetzt keine ärztliche, rechtliche oder finanzielle Beratung.</p></div>';
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'gesendet', 'weg', 'pub', 'priv' ), true ) ? 'ok' : 'fehl' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$eig = mxcb_fq_eigene( $uid ); $wk = mxcb_fq_woche(); $diese = null;
	foreach ( $eig as $x ) { if ( get_post_meta( $x->ID, 'mxcb_fq_woche', true ) === $wk ) { $diese = $x; break; } }
	if ( ! $diese ) {
		$h .= '<div class="mxk-card"><h3>Deine Frage für diese Woche</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxcb_fq_senden">' . wp_nonce_field( 'mxcb_fq_senden', '_wpnonce', true, false )
			. '<p><label>Deine Frage (höchstens 200 Zeichen)<br><textarea name="frage" rows="4" maxlength="200" required class="mxcb-frage" placeholder="Zum Beispiel: Ist es gut für mich, diese Woche mit der Essenz zu beginnen?"></textarea></label></p>'
			. '<p class="mxk-small"><label><input type="checkbox" name="oeffentlich" value="1"> Meine Frage darf sofort in der Community gezeigt werden (die Antwort erscheint dort, sobald FLUX geantwortet hat).</label></p>'
			. '<p class="mxk-small"><b>Falls öffentlich, wie sollen wir dich zeigen?</b><br><label><input type="radio" name="anzeige" value="vorname" checked> Mit Vornamen</label> &nbsp; <label><input type="radio" name="anzeige" value="anonym"> Anonym</label></p>'
			. '<p><button class="mxk-btn">Frage an FLUX senden</button></p></form></div>';
	} else {
		$h .= '<div class="mxk-card"><p class="mxk-small">Du hast diese Woche schon gefragt. Ab Montag kannst du die nächste Frage stellen.</p></div>';
	}
	if ( $eig ) {
		$h .= '<h3 class="mxcb-zt">Deine Fragen</h3>';
		foreach ( $eig as $x ) {
			$ok = mxcb_fq_beantwortet( $x->ID ); $pub = (int) get_post_meta( $x->ID, 'mxcb_fq_pub', true );
			$h .= '<div class="mxk-card mxcb-fq"><p class="mxk-small">' . esc_html( get_the_date( 'j. F Y', $x ) ) . ' · ' . ( $ok ? 'beantwortet' : 'wartet auf Antwort' ) . ( $pub ? ' · öffentlich' : ' · nur für dich' ) . '</p><p class="mxcb-fqq"><b>' . esc_html( $x->post_title ) . '</b></p>' . ( $ok ? mxcb_fq_antwort_html( $x->ID ) : '' );
			$f = function ( $do, $label, $cls = 'mxk-btn mxk-btn2', $extra = '', $conf = '' ) use ( $x ) {
				return '<form class="mxcb-fqf" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $conf ? ' onsubmit="return confirm(\'' . esc_js( $conf ) . '\')"' : '' ) . '><input type="hidden" name="action" value="mxcb_fq_aktion"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $x->ID . '">' . wp_nonce_field( 'mxcb_fq_aktion', '_wpnonce', true, false ) . $extra . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
			};
			$h .= '<div class="mxcb-fqa">';
			if ( $ok && ! $pub ) { $h .= $f( 'pub', 'Frage und Antwort veröffentlichen', 'mxk-btn', '<label class="mxk-small"><input type="radio" name="anzeige" value="vorname" checked> Mit Vornamen</label> <label class="mxk-small"><input type="radio" name="anzeige" value="anonym"> Anonym</label> ' ); }
			if ( $pub ) { $h .= $f( 'priv', 'Wieder nur für mich' ); }
			$h .= $f( 'del', 'Löschen', 'mxk-btn mxk-btn2', '', 'Diese Frage wirklich löschen?' ) . '</div></div>';
		}
	}
	$q = get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'numberposts' => 400, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => array( array( 'key' => 'mxcb_fq_pub', 'value' => '1' ), array( 'key' => 'mxcb_fq_hide', 'compare' => 'NOT EXISTS' ) ) ) );
	if ( $q ) {
		$gr = array();
		foreach ( $q as $p ) { $gr[ get_the_date( 'o-W', $p ) ][] = $p; }
		$h .= '<h3 class="mxcb-zt">Aus der Community</h3><p class="mxk-small">Tippe auf eine Woche, um die Fragen und Antworten zu lesen.</p><div class="mxcb-wk">';
		$erste = true;
		foreach ( $gr as $key => $ps ) {
			list( $jj, $ww ) = array_map( 'intval', explode( '-', $key ) );
			$von = ( new DateTime() )->setISODate( $jj, $ww, 1 ); $bis = ( new DateTime() )->setISODate( $jj, $ww, 7 );
			$h .= '<details class="mxcb-wkk"' . ( $erste ? ' open' : '' ) . '><summary><span><b>Woche ' . $ww . '</b> <small>' . esc_html( $jj ) . ' · ' . esc_html( wp_date( 'j.n.', $von->getTimestamp() ) . ' bis ' . wp_date( 'j.n.', $bis->getTimestamp() ) ) . '</small></span><em>' . count( $ps ) . ( 1 === count( $ps ) ? ' Frage' : ' Fragen' ) . '</em></summary>';
			foreach ( $ps as $p ) {
				$h .= '<div class="mxk-card mxcb-fq"><p class="mxk-small">' . esc_html( mxcb_fq_wer( $p ) ) . ' · ' . esc_html( get_the_date( 'j. F Y', $p ) ) . '</p><p class="mxcb-fqq"><b>' . esc_html( $p->post_title ) . '</b></p>' . ( mxcb_fq_beantwortet( $p->ID ) ? mxcb_fq_antwort_html( $p->ID ) : '<p class="mxk-small">Wartet auf die Antwort von FLUX.</p>' ) . '</div>';
			}
			$h .= '</details>'; $erste = false;
		}
		$h .= '</div><style>.mxcb-wkk{margin:8px 0}.mxcb-wkk>summary{display:flex;justify-content:space-between;align-items:center;gap:10px;cursor:pointer;list-style:none;padding:14px 16px;border:1px solid #d9d2f5;border-radius:16px;background:#faf8ff;color:#14112b}.mxcb-wkk>summary::-webkit-details-marker{display:none}.mxcb-wkk>summary b{font-size:1.05rem}.mxcb-wkk>summary small{color:#5a567a;margin-left:6px}.mxcb-wkk>summary em{font-style:normal;font-weight:600;color:#5b34d1;background:#ece6ff;border-radius:999px;padding:3px 12px;white-space:nowrap}.mxcb-wkk>summary::after{content:"";width:9px;height:9px;border-right:2.5px solid #5b34d1;border-bottom:2.5px solid #5b34d1;transform:rotate(45deg);flex:none}.mxcb-wkk[open]>summary::after{transform:rotate(-135deg)}.mxcb-wkk>.mxk-card{margin:8px 0 0 8px}</style><script>(function(){var d=document.querySelectorAll(".mxcb-wkk");d.forEach(function(x){x.addEventListener("toggle",function(){if(x.open)d.forEach(function(y){if(y!==x)y.open=false})})})})();</script>';
	}
	return $h;
}
add_filter( 'mxco_tabs', function ( $t ) { $t['flux'] = array( 'Frage an FLUX', mxco_url( array( 'ansicht' => 'flux' ) ) ); return $t; } );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'flux' === $ans ? mxcb_fq_html( $uid ) : $x; }, 10, 3 );

function mxcb_fq_mail_antwort( $id, $a, $t ) {
	if ( '' === $a && '' === $t ) { return; }
	if ( get_post_meta( $id, 'mxcb_fq_mail', true ) ) { return; }
		$p = get_post( $id ); $u = $p ? get_userdata( (int) $p->post_author ) : null;
	if ( $u && is_email( $u->user_email ) ) {
		update_post_meta( $id, 'mxcb_fq_mail', time() );
		$h = '<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#14112b;line-height:1.6"><p>Hallo ' . esc_html( mxco_name( $u->ID ) ) . ',</p><p><b>FLUX hat deine Frage beantwortet.</b></p><div style="background:#f5f3fb;border:1px solid #e4e0f2;border-radius:14px;padding:16px 18px;margin:14px 0"><p style="margin:0 0 8px"><b>' . esc_html( $p->post_title ) . '</b></p>' . ( '' !== $a ? '<p style="margin:0 0 6px;font-size:18px"><b>' . esc_html( 'Keine Antwort' === $a ? 'Dazu gibt FLUX keine Antwort' : $a ) . '</b></p>' : '' ) . ( '' !== $t ? '<p style="margin:0">' . nl2br( esc_html( $t ) ) . '</p>' : '' ) . '</div><p>Du kannst Frage und Antwort in der Community auch mit anderen teilen.</p><p><a href="' . esc_url( mxco_url( array( 'ansicht' => 'flux' ) ) ) . '" style="display:inline-block;background:#b8302f;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px">Zur Community</a></p><p style="font-size:13px;color:#6b6786">Die Antwort ist ein Impuls und eine Orientierung und ersetzt keine ärztliche, rechtliche oder finanzielle Beratung.</p><p>Herzlich,<br>Nicki &amp; Jonathan</p></div>';
		wp_mail( $u->user_email, 'FLUX hat deine Frage beantwortet', $h, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
}
// Admin: Frage beantworten
add_action( 'add_meta_boxes_mx_flux_woche', function () {
	add_meta_box( 'mxcb_fqbox', 'Antwort von FLUX', function ( $p ) {
		$u = get_userdata( (int) $p->post_author ); $a = (string) get_post_meta( $p->ID, 'mxcb_fq_a', true ); $t = (string) get_post_meta( $p->ID, 'mxcb_fq_t', true );
		wp_nonce_field( 'mxcb_fq_admin', 'mxcb_fq_nonce' );
		echo '<p><b>Von:</b> ' . esc_html( $u ? $u->display_name . ' (' . $u->user_email . ')' : 'unbekannt' ) . ' · Woche ' . esc_html( (string) get_post_meta( $p->ID, 'mxcb_fq_woche', true ) ) . ' · ' . ( get_post_meta( $p->ID, 'mxcb_fq_pub', true ) ? 'öffentlich' : 'privat' ) . ' · Anzeige: ' . ( 'vorname' === get_post_meta( $p->ID, 'mxcb_fq_name', true ) ? 'mit Vorname' : 'anonym' ) . '</p>';
		echo '<p><select name="mxcb_fq_a"><option value="">– noch offen –</option>';
		foreach ( mxcb_fq_antworten() as $v => $l ) { echo '<option value="' . esc_attr( $v ) . '"' . selected( $a, $v, false ) . '>' . esc_html( $l ) . '</option>'; }
		echo '</select></p><p><textarea name="mxcb_fq_t" rows="4" maxlength="1000" style="width:100%;max-width:700px" placeholder="Eigene Antwort in Worten (optional, auch ohne Auswahl möglich)">' . esc_textarea( $t ) . '</textarea></p>';
		echo '<p><label><input type="checkbox" name="mxcb_fq_hide" value="1"' . checked( (bool) get_post_meta( $p->ID, 'mxcb_fq_hide', true ), true, false ) . '> Nicht öffentlich anzeigen (auch wenn das Mitglied es veröffentlicht hat)</label></p>';
		echo '<p class="description">Beim Speichern mit Antwort bekommt das Mitglied einmalig eine Mail.' . ( get_post_meta( $p->ID, 'mxcb_fq_mail', true ) ? ' Mail wurde bereits gesendet.' : '' ) . '</p>';
	}, 'mx_flux_woche', 'normal', 'high' );
} );
add_action( 'save_post_mx_flux_woche', function ( $id ) {
	if ( ! isset( $_POST['mxcb_fq_nonce'] ) || ! wp_verify_nonce( $_POST['mxcb_fq_nonce'], 'mxcb_fq_admin' ) ) { return; }
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	$a = sanitize_text_field( wp_unslash( $_POST['mxcb_fq_a'] ?? '' ) ); if ( ! isset( mxcb_fq_antworten()[ $a ] ) ) { $a = ''; }
	$t = trim( sanitize_textarea_field( wp_unslash( $_POST['mxcb_fq_t'] ?? '' ) ) ); $t = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 1000 ) : substr( $t, 0, 1000 );
	update_post_meta( $id, 'mxcb_fq_a', $a ); update_post_meta( $id, 'mxcb_fq_t', $t );
	if ( ! empty( $_POST['mxcb_fq_hide'] ) ) { update_post_meta( $id, 'mxcb_fq_hide', 1 ); } else { delete_post_meta( $id, 'mxcb_fq_hide' ); }
	mxcb_fq_mail_antwort( $id, $a, $t );
} );
add_filter( 'manage_mx_flux_woche_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Frage', 'mxcb_von' => 'Von', 'mxcb_st' => 'Status', 'mxcb_pub' => 'Öffentlich', 'date' => 'Eingegangen' ); } );
add_action( 'manage_mx_flux_woche_posts_custom_column', function ( $col, $id ) {
	if ( 'mxcb_von' === $col ) { $u = get_userdata( (int) get_post_field( 'post_author', $id ) ); echo esc_html( $u ? $u->display_name : '?' ); }
	if ( 'mxcb_st' === $col ) { echo mxcb_fq_beantwortet( $id ) ? '<b style="color:#1a7f37">Beantwortet</b>' : '<b style="color:#b8302f">Offen</b>'; }
	if ( 'mxcb_pub' === $col ) { echo get_post_meta( $id, 'mxcb_fq_pub', true ) ? ( get_post_meta( $id, 'mxcb_fq_hide', true ) ? 'versteckt' : 'ja' ) : 'nein'; }
}, 10, 2 );

// ---------------------------------------------------------------------------
// Wochenuebersicht im Admin: alle Fragen einer Woche, alle auf einmal beantworten
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Wochenübersicht Fragen', 'Fragen: Wochenübersicht', 'edit_posts', 'mxcb-fragen', 'mxcb_fq_admin_page' );
} );
function mxcb_fq_wochen() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT m.meta_value AS wk, COUNT(*) AS n FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key='mxcb_fq_woche' AND p.post_type='mx_flux_woche' AND p.post_status='publish' GROUP BY m.meta_value ORDER BY m.meta_value DESC LIMIT 60" );
	return $rows ? $rows : array();
}
function mxcb_fq_wk_label( $wk ) {
	if ( ! preg_match( '/^(\d{4})-W(\d{2})$/', $wk, $m ) ) { return $wk; }
	$d = new DateTime(); $d->setISODate( (int) $m[1], (int) $m[2], 1 ); $e = clone $d; $e->modify( '+6 days' );
	return 'Woche ' . (int) $m[2] . '/' . $m[1] . ' (' . $d->format( 'd.m.' ) . ' bis ' . $e->format( 'd.m.Y' ) . ')';
}
add_action( 'admin_post_mxcb_fq_wochen_save', function () {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxcb_fq_wochen' );
	$wk = sanitize_text_field( wp_unslash( $_POST['wk'] ?? '' ) ); $n = 0; $mails = 0;
	$aw = isset( $_POST['a'] ) && is_array( $_POST['a'] ) ? wp_unslash( $_POST['a'] ) : array();
	$tx = isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array();
	$hd = isset( $_POST['h'] ) && is_array( $_POST['h'] ) ? wp_unslash( $_POST['h'] ) : array();
	$send = ! empty( $_POST['senden'] );
	foreach ( $aw as $id => $a ) {
		$id = (int) $id; $p = get_post( $id );
		if ( ! $p || 'mx_flux_woche' !== $p->post_type || get_post_meta( $id, 'mxcb_fq_woche', true ) !== $wk ) { continue; }
		$a = sanitize_text_field( $a ); if ( ! isset( mxcb_fq_antworten()[ $a ] ) ) { $a = ''; }
		$t = trim( sanitize_textarea_field( isset( $tx[ $id ] ) ? $tx[ $id ] : '' ) ); $t = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 1000 ) : substr( $t, 0, 1000 );
		update_post_meta( $id, 'mxcb_fq_a', $a ); update_post_meta( $id, 'mxcb_fq_t', $t );
		if ( ! empty( $hd[ $id ] ) ) { update_post_meta( $id, 'mxcb_fq_hide', 1 ); } else { delete_post_meta( $id, 'mxcb_fq_hide' ); }
		if ( '' !== $a || '' !== $t ) { $n++; if ( $send && ! get_post_meta( $id, 'mxcb_fq_mail', true ) ) { mxcb_fq_mail_antwort( $id, $a, $t ); $mails++; } }
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxcb-fragen&wk=' . rawurlencode( $wk ) . '&ok=' . (int) $n . '&mails=' . (int) $mails ) ); exit;
} );
function mxcb_fq_admin_page() {
	if ( ! current_user_can( 'edit_posts' ) ) { return; }
	$wochen = mxcb_fq_wochen(); $cur = mxcb_fq_woche();
	$wk = isset( $_GET['wk'] ) ? sanitize_text_field( wp_unslash( $_GET['wk'] ) ) : '';
	if ( '' === $wk ) { $wk = $wochen ? $wochen[0]->wk : $cur; }
	echo '<div class="wrap"><h1>Fragen an FLUX: Wochenübersicht</h1>';
	if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert. ' . (int) $_GET['ok'] . ' Antworten eingetragen' . ( isset( $_GET['mails'] ) ? ', ' . (int) $_GET['mails'] . ' Mails gesendet' : '' ) . '.</p></div>'; }
	echo '<form method="get" style="margin:12px 0"><input type="hidden" name="post_type" value="mx_woche"><input type="hidden" name="page" value="mxcb-fragen"><label>Woche: <select name="wk" onchange="this.form.submit()">';
	$seen = false;
	foreach ( $wochen as $w ) { if ( $w->wk === $wk ) { $seen = true; } echo '<option value="' . esc_attr( $w->wk ) . '"' . selected( $w->wk, $wk, false ) . '>' . esc_html( mxcb_fq_wk_label( $w->wk ) . ' · ' . (int) $w->n . ' Fragen' . ( $w->wk === $cur ? ' · laufende Woche' : '' ) ) . '</option>'; }
	if ( ! $seen ) { echo '<option value="' . esc_attr( $wk ) . '" selected>' . esc_html( mxcb_fq_wk_label( $wk ) . ' · 0 Fragen' ) . '</option>'; }
	echo '</select></label> <noscript><button class="button">Anzeigen</button></noscript></form>';
	$ps = get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'date', 'order' => 'ASC', 'meta_key' => 'mxcb_fq_woche', 'meta_value' => $wk ) );
	if ( ! $ps ) { echo '<p>In dieser Woche gibt es noch keine Fragen.</p></div>'; return; }
	$offen = 0; foreach ( $ps as $p ) { if ( ! mxcb_fq_beantwortet( $p->ID ) ) { $offen++; } }
	echo '<p><b>' . esc_html( mxcb_fq_wk_label( $wk ) ) . '</b>: ' . count( $ps ) . ' Fragen, davon <b>' . (int) $offen . ' offen</b>.' . ( $wk === $cur ? ' Die Woche läuft noch, es können weitere Fragen kommen.' : '' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxcb_fq_wochen_save"><input type="hidden" name="wk" value="' . esc_attr( $wk ) . '">'; wp_nonce_field( 'mxcb_fq_wochen' );
	echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th style="width:150px">Von</th><th>Frage</th><th style="width:300px">Antwort von FLUX</th><th style="width:90px">Öffentlich</th></tr></thead><tbody>';
	foreach ( $ps as $p ) {
		$u = get_userdata( (int) $p->post_author ); $a = (string) get_post_meta( $p->ID, 'mxcb_fq_a', true ); $t = (string) get_post_meta( $p->ID, 'mxcb_fq_t', true );
		$pub = get_post_meta( $p->ID, 'mxcb_fq_pub', true );
		echo '<tr><td>' . esc_html( $u ? ( trim( $u->first_name . ' ' . $u->last_name ) ?: $u->display_name ) : '?' ) . ( $u && trim( $u->first_name . ' ' . $u->last_name ) && $u->display_name !== trim( $u->first_name . ' ' . $u->last_name ) ? ' (' . esc_html( $u->display_name ) . ')' : '' ) . '<br><span class="description">' . esc_html( $u ? $u->user_email : '' ) . '</span>' . ( get_post_meta( $p->ID, 'mxcb_fq_mail', true ) ? '<br><span style="color:#1a7f37">Mail gesendet</span>' : '' ) . '</td><td style="font-size:14px"><b>' . esc_html( $p->post_title ) . '</b></td><td><select name="a[' . (int) $p->ID . ']" style="width:100%"><option value="">– noch offen –</option>';
		foreach ( mxcb_fq_antworten() as $v => $l ) { echo '<option value="' . esc_attr( $v ) . '"' . selected( $a, $v, false ) . '>' . esc_html( $l ) . '</option>'; }
		echo '</select><textarea name="t[' . (int) $p->ID . ']" rows="2" maxlength="1000" style="width:100%;margin-top:4px" placeholder="Eigene Antwort (optional)">' . esc_textarea( $t ) . '</textarea></td><td>' . ( $pub ? 'ja' : 'nein' ) . '<br><label style="font-size:12px"><input type="checkbox" name="h[' . (int) $p->ID . ']" value="1"' . checked( (bool) get_post_meta( $p->ID, 'mxcb_fq_hide', true ), true, false ) . '> verstecken</label></td></tr>';
	}
	echo '</tbody></table><p><label><input type="checkbox" name="senden" value="1" checked> Beim Speichern allen Mitgliedern mit neuer Antwort die Mail schicken (jeder bekommt sie nur einmal)</label></p><p><button class="button button-primary button-large">Alle Antworten speichern</button></p></form></div>';
}

// ===========================================================================
// 4) Meine Reise: Sternenweg als Landkarte durch die 52 Wochen
// ===========================================================================
function mxcb_kurz( $t, $n = 34 ) { return function_exists( 'mb_strimwidth' ) ? mb_strimwidth( (string) $t, 0, $n, '…', 'UTF-8' ) : substr( (string) $t, 0, $n ); }
function mxcb_reise_html( $uid ) {
	$weeks = mxco_weeks(); $s = mxco_stand( $uid ); $cur = count( $s ); $max = count( $weeks );
	if ( ! $weeks || ! $cur ) { return ''; }
	$pts = array(); $labels = array(); $y = 78; $last = null; $k = 0;
	foreach ( $weeks as $n => $x ) {
		if ( $x['pfad_nr'] !== $last ) { if ( null !== $last ) { $y += 40; } $labels[ $n ] = array( (int) $x['pfad_nr'], (string) $x['pfad'] ); $last = $x['pfad_nr']; }
		$pts[ $n ] = array( round( 180 + 100 * sin( $k * 0.62 ), 1 ), $y ); $y += 34; $k++;
	}
	$H = $y + 50; $keys = array_keys( $weeks ); $meil = array( 4, 10, 26, $max );
	$seed = 11; $bg = '';
	for ( $i = 0; $i < 90; $i++ ) { $seed = ( $seed * 1103515245 + 12345 ) & 0x7fffffff; $sx = $seed % 360; $seed = ( $seed * 1103515245 + 12345 ) & 0x7fffffff; $sy = $seed % (int) $H; $bg .= '<circle cx="' . $sx . '" cy="' . $sy . '" r="' . ( 0.5 + ( $i % 3 ) * 0.4 ) . '" class="mxcb-bgs' . ( 0 === $i % 4 ? ' tw' : '' ) . '"/>'; }
	$svg = '<svg class="mxcb-karte" viewBox="0 0 360 ' . (int) $H . '" role="group" aria-label="Dein Sternenweg durch die ' . (int) $max . ' Wochen" xmlns="http://www.w3.org/2000/svg">' . $bg;
	for ( $i = 0; $i < count( $keys ) - 1; $i++ ) {
		$a = $pts[ $keys[ $i ] ]; $b = $pts[ $keys[ $i + 1 ] ];
		$svg .= '<line x1="' . $a[0] . '" y1="' . $a[1] . '" x2="' . $b[0] . '" y2="' . $b[1] . '" class="mxcb-seg' . ( $keys[ $i + 1 ] <= $cur ? ' on' : '' ) . '"/>';
	}
	foreach ( $labels as $n => $l ) {
		$t = 'Pfad ' . $l[0] . ': ' . mxcb_kurz( $l[1], 32 ); $w = 7 * strlen( utf8_decode( $t ) ) + 26; $py = $pts[ $n ][1] - 36;
		$svg .= '<g class="mxcb-pfad"><rect x="' . round( 180 - $w / 2, 1 ) . '" y="' . ( $py - 13 ) . '" width="' . round( $w, 1 ) . '" height="26" rx="13"/><text x="180" y="' . ( $py + 4 ) . '" text-anchor="middle">' . esc_html( $t ) . '</text></g>';
	}
	foreach ( $weeks as $n => $x ) {
		$p = $pts[ $n ]; $cls = $n < $cur ? 'done' : ( $n === $cur ? 'cur' : 'fut' ); $big = in_array( $n, $meil, true ); $r = $big ? 15 : 11;
		$tip = 'Woche ' . $n . ': ' . $x['titel'];
		$svg .= '<a href="' . esc_url( mxco_url( array( 'woche' => $n ) ) ) . '" class="mxcb-n ' . $cls . ( $big ? ' big' : '' ) . '" aria-label="' . esc_attr( $tip . ( 'cur' === $cls ? ' (du bist hier)' : ( 'fut' === $cls ? ' (noch nicht geöffnet)' : '' ) ) ) . '"><title>' . esc_html( $tip ) . '</title>';
		if ( 'cur' === $cls ) { $svg .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . ( $r + 8 ) . '" class="mxcb-puls"/>'; }
		$svg .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . $r . '" class="mxcb-c"/><text x="' . $p[0] . '" y="' . ( $p[1] + 3.5 ) . '" text-anchor="middle" class="mxcb-t">' . ( $big && $n === $max ? '&#9733;' : (int) $n ) . '</text>';
		if ( 'cur' === $cls ) { $lx = $p[0] > 180 ? $p[0] - $r - 10 : $p[0] + $r + 10; $svg .= '<text x="' . $lx . '" y="' . ( $p[1] + 4 ) . '" text-anchor="' . ( $p[0] > 180 ? 'end' : 'start' ) . '" class="mxcb-hier">Du bist hier</text>'; }
		$svg .= '</a>';
	}
	$svg .= '</svg>';
	$pct = (int) round( 100 * $cur / $max );
	$h = '<div class="mxk-card mxcb-rk"><h3>Meine Reise</h3><p>Du bist in <b>Woche ' . (int) $cur . ' von ' . (int) $max . '</b>. Jede Woche, die du erreichst, bringt einen neuen Stern zum Leuchten. Tippe auf einen Stern, um die Woche zu öffnen.</p>' . ( function_exists( 'mxk_bar' ) ? mxk_bar( $pct ) : '' )
		. '<p class="mxcb-sh"><button type="button" class="mxk-btn" data-cur="' . (int) $cur . '" data-max="' . (int) $max . '" data-name="' . esc_attr( mxco_name( $uid ) ) . '">Als Bild teilen</button> <span class="mxk-small mxcb-shm"></span></p></div>'
		. '<div class="mxcb-wrap">' . $svg . '</div>' . mxcb_reise_js();
	return $h;
}
function mxcb_reise_js() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<script>(function(){var b=document.querySelector(".mxcb-sh button");if(!b)return;var m=document.querySelector(".mxcb-shm");
b.addEventListener("click",function(){var cur=+b.getAttribute("data-cur"),max=+b.getAttribute("data-max"),W=1080,H=1350,c=document.createElement("canvas");c.width=W;c.height=H;var x=c.getContext("2d");
var g=x.createLinearGradient(0,0,0,H);g.addColorStop(0,"#0b0720");g.addColorStop(1,"#2a1a6e");x.fillStyle=g;x.fillRect(0,0,W,H);
var s=7;for(var i=0;i<140;i++){s=(s*16807)%2147483647;var px=s%W;s=(s*16807)%2147483647;var py=s%H;x.fillStyle="rgba(255,255,255,"+(0.25+(i%4)*0.15)+")";x.beginPath();x.arc(px,py,1+(i%3),0,7);x.fill();}
x.textAlign="center";x.fillStyle="#cdb8ff";x.font="600 38px Arial,sans-serif";x.fillText("MEINE REISE",W/2,150);
x.fillStyle="#fff";x.font="700 110px Arial,sans-serif";x.fillText("Woche "+cur,W/2,300);x.fillStyle="#d9d3f5";x.font="400 46px Arial,sans-serif";x.fillText("von "+max+" in der Matrixxer Community",W/2,370);
var cols=13,rows=Math.ceil(max/cols),gx=(W-160)/(cols-1),gy=150,oy=520,pts=[];
for(var n=0;n<max;n++){var r=Math.floor(n/cols),cc=n%cols;if(r%2)cc=cols-1-cc;pts.push([80+cc*gx,oy+r*gy]);}
x.lineWidth=5;for(var n=1;n<max;n++){x.strokeStyle=n<cur?"rgba(255,206,110,.9)":"rgba(255,255,255,.18)";x.beginPath();x.moveTo(pts[n-1][0],pts[n-1][1]);x.lineTo(pts[n][0],pts[n][1]);x.stroke();}
for(var n=0;n<max;n++){var on=n<cur,isc=n===cur-1;x.beginPath();x.arc(pts[n][0],pts[n][1],isc?20:13,0,7);if(on){x.shadowColor="#ffce6e";x.shadowBlur=isc?40:18;x.fillStyle=isc?"#fff":"#ffce6e";}else{x.shadowBlur=0;x.fillStyle="rgba(255,255,255,.22)";}x.fill();x.shadowBlur=0;}
x.fillStyle="#fff";x.font="600 44px Arial,sans-serif";x.fillText("Jeder Tag zählt.",W/2,H-190);x.fillStyle="#cdb8ff";x.font="400 38px Arial,sans-serif";x.fillText("matrixxer.com/community",W/2,H-120);
c.toBlob(function(bl){if(!bl)return;var f=null;try{f=new File([bl],"meine-reise.png",{type:"image/png"});}catch(e){}
if(f&&navigator.canShare&&navigator.canShare({files:[f]})){navigator.share({files:[f],title:"Meine Reise in der Matrixxer Community"}).catch(function(){});}
else{var a=document.createElement("a");a.href=URL.createObjectURL(bl);a.download="meine-reise.png";document.body.appendChild(a);a.click();a.remove();if(m)m.textContent="Das Bild wurde gespeichert.";}});});})();</script>';
}
add_filter( 'mxco_tabs', function ( $t ) { $n = array(); foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'tagebuch' === $k ) { $n['reise'] = array( 'Meine Reise', mxco_url( array( 'ansicht' => 'reise' ) ) ); } } return isset( $n['reise'] ) ? $n : $t + array( 'reise' => array( 'Meine Reise', mxco_url( array( 'ansicht' => 'reise' ) ) ) ); } );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'reise' === $ans ? mxcb_reise_html( $uid ) : $x; }, 10, 3 );
