<?php
/**
 * Matrixxer Core: Uebungsreihen (Praefix mxu_).
 * Bezahlte Reihen (Luzides Traeumen, Astralreisen, Dissoziation) als Reiter im BaseCamp.
 * Zugang ueber den bestehenden Kursbereich (Bereich/Kurs), Kopplung an das Buddy-System.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

// ---------------------------------------------------------------------------
// Grundlagen
// ---------------------------------------------------------------------------
function mxu_reihen() {
	return array(
		'luzid'  => array( 'titel' => 'Luzides Träumen', 'kurz' => 'Erkenne im Traum, dass du träumst, und gestalte ihn bewusst mit.', 'icon' => '&#127769;', 'sensibel' => false ),
		'astral' => array( 'titel' => 'Astralreisen', 'kurz' => 'Fünf Reihen von der tiefen Entspannung bis zum sicheren Reisen, Schritt für Schritt.', 'icon' => '&#127756;', 'sensibel' => false ),
		'dissoziation' => array( 'titel' => 'Dissoziation', 'kurz' => 'Lerne, dich sanft und bewusst vom Körpergefühl zu lösen und sicher zurückzukehren.', 'icon' => '&#128302;', 'sensibel' => true ),
	);
}
function mxu_opt( $k, $d = '' ) { $v = get_option( 'mxu_' . $k, $d ); return $v; }
function mxu_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n ) : substr( $s, 0, $n ); }
function mxu_schritte( $reihe ) {
	static $c = array();
	if ( isset( $c[ $reihe ] ) ) { return $c[ $reihe ]; }
	$o = array();
	foreach ( get_posts( array( 'post_type' => 'mx_uebung', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true, 'meta_key' => '_mxu_reihe', 'meta_value' => $reihe ) ) as $p ) {
		$n = (int) get_post_meta( $p->ID, '_mxu_nr', true ); if ( $n < 1 ) { continue; }
		$o[ $n ] = array( 'id' => $p->ID, 'titel' => $p->post_title, 'kurz' => (string) get_post_meta( $p->ID, '_mxu_kurz', true ), 'technik' => (string) get_post_meta( $p->ID, '_mxu_technik', true ), 'aufgabe' => (string) get_post_meta( $p->ID, '_mxu_aufgabe', true ), 'tipps' => (string) get_post_meta( $p->ID, '_mxu_tipps', true ), 'gruppe' => (string) get_post_meta( $p->ID, '_mxu_gruppe', true ) );
	}
	ksort( $o ); return $c[ $reihe ] = $o;
}
// Solange der Verkauf nicht eroeffnet ist, sieht nur der Admin die Reihe (Einstellungen: „Für Mitglieder freigegeben“)
function mxu_sichtbar( $k ) { return current_user_can( 'manage_options' ); } // vorerst nur Admin-Person
function mxu_aktive_reihen() {
	$o = array(); $aus = (array) mxu_opt( 'aus', array() );
	foreach ( mxu_reihen() as $k => $r ) { if ( ! in_array( $k, $aus, true ) && mxu_sichtbar( $k ) && mxu_schritte( $k ) ) { $o[ $k ] = $r; } }
	return $o;
}
function mxu_name() { $n = trim( (string) mxu_opt( 'name', '' ) ); return ( '' !== $n && 'Training' !== $n && 'Portal' !== $n && 'Matrixxer Portal' !== $n ) ? $n : 'Mentor Portal'; }
// Admin-Vorschau: Admin sieht den Bereich wie ein Mitglied ohne Zugang
function mxu_vorschau_aus( $uid ) { return $uid && (int) $uid === get_current_user_id() && user_can( $uid, 'manage_options' ) && get_user_meta( $uid, 'mxu_ohne', true ); }
function mxu_hat( $k, $uid ) {
	if ( ! $k || ! $uid ) { return false; }
	if ( mxu_vorschau_aus( $uid ) ) { global $wpdb; return function_exists( 'mxk_t' ) && (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d AND kurs_id=%d', $uid, $k ) ); }
	return function_exists( 'mxk_has_access' ) && mxk_has_access( $k, $uid );
}
function mxu_gesamt( $uid ) {
	if ( ! $uid || ! user_can( $uid, 'manage_options' ) ) { return false; } // vorerst nur Admin-Person
	if ( mxu_vorschau_aus( $uid ) ) { return mxu_hat( (int) mxu_opt( 'kurs', 0 ), $uid ); }
	if ( user_can( $uid, 'manage_options' ) || 'alle' === mxu_opt( 'modus', 'kurs' ) ) { return true; }
	return mxu_hat( (int) mxu_opt( 'kurs', 0 ), $uid );
}
function mxu_irgendwas( $uid ) { if ( mxu_gesamt( $uid ) ) { return true; } foreach ( mxu_reihen() as $k => $r ) { if ( mxu_zugang( $uid, $k ) ) { return true; } } return false; }
// Zugang zu einer Reihe: Gesamtpaket ODER der eigene Zugang dieser Reihe
function mxu_zugang( $uid, $reihe = '' ) {
	if ( mxu_gesamt( $uid ) ) { return true; }
	if ( ! $uid || '' === $reihe || ! user_can( $uid, 'manage_options' ) ) { return false; }
	return mxu_hat( (int) mxu_opt( 'kurs_' . $reihe, 0 ), $uid );
}
function mxu_pf( $uid ) { $p = get_user_meta( $uid, 'mxu_pf', true ); return is_array( $p ) ? $p : array(); }
function mxu_pf_reihe( $uid, $r ) { $p = mxu_pf( $uid ); $x = $p[ $r ] ?? array(); return $x + array( 'ok' => 0, 'start' => 0, 'fertig' => array(), 'tage' => array(), 'pause' => 0 ); }
function mxu_pf_save( $uid, $r, $x ) { $p = mxu_pf( $uid ); $p[ $r ] = $x; update_user_meta( $uid, 'mxu_pf', $p ); update_user_meta( $uid, 'mxu_zuletzt', $r ); }
// Ab wann ist Schritt $n offen? 0 = nicht gestartet, PHP_INT_MAX = noch nicht
function mxu_offen_ab( $x, $n ) {
	if ( ! $x['start'] ) { return PHP_INT_MAX; }
	if ( 1 === $n ) { return (int) $x['start']; }
	$vor = $x['fertig'][ $n - 1 ] ?? null; if ( ! $vor ) { return PHP_INT_MAX; }
	return max( (int) ( $vor['ts'] ?? 0 ), mxu_beginn( $x, $n - 1 ) + (int) mxu_opt( 'mintage', 5 ) * DAY_IN_SECONDS );
}
function mxu_aktueller_schritt( $x, $schritte ) {
	foreach ( $schritte as $n => $s ) { if ( ! isset( $x['fertig'][ $n ] ) ) { return $n; } }
	return 0;
}
function mxu_beginn( $x, $n ) { return 1 === $n ? (int) $x['start'] : (int) ( $x['fertig'][ $n - 1 ]['ts'] ?? 0 ); }

// ---------------------------------------------------------------------------
// Inhaltstyp: Uebungsschritt
// ---------------------------------------------------------------------------
add_action( 'init', function () {
	register_post_type( 'mx_uebung', array(
		'labels' => array( 'name' => 'Übungsschritte', 'singular_name' => 'Übungsschritt', 'add_new_item' => 'Neuen Übungsschritt anlegen', 'edit_item' => 'Übungsschritt bearbeiten', 'menu_name' => 'Übungsschritte' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=mx_woche', 'supports' => array( 'title' ), 'has_archive' => false, 'rewrite' => false, 'capability_type' => 'post',
	) );
} );
add_action( 'add_meta_boxes_mx_uebung', function () { add_meta_box( 'mxu_box', 'Inhalt des Schritts', 'mxu_box', 'mx_uebung', 'normal', 'high' ); } );
function mxu_box( $post ) {
	wp_nonce_field( 'mxu_box', 'mxu_nonce' ); $m = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, '_mxu_' . $k, true ); };
	echo '<p><label><b>Reihe</b><br><select name="mxu_reihe">'; foreach ( mxu_reihen() as $k => $r ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $m( 'reihe' ), $k, false ) . '>' . esc_html( $r['titel'] ) . '</option>'; } echo '</select></label> &nbsp; ';
	echo '<label><b>Nummer des Schritts</b> <input type="number" min="1" max="52" name="mxu_nr" value="' . esc_attr( $m( 'nr' ) ) . '" style="width:70px"></label></p>';
	echo '<p><label><b>Gruppe (Überschrift in der Übersicht, zum Beispiel „Reihe 2: Techniken für den Austritt“)</b><br><input type="text" name="mxu_gruppe" class="large-text" value="' . esc_attr( $m( 'gruppe' ) ) . '"></label></p>';
	foreach ( array( 'kurz' => array( 'Kurzbeschreibung (auch für Nicht-Mitglieder sichtbar)', 2 ), 'technik' => array( 'Die Technik', 8 ), 'aufgabe' => array( 'Aufgabe für die Woche', 6 ), 'tipps' => array( 'Tipps und häufige Hürden', 5 ) ) as $k => $d ) {
		echo '<p><label><b>' . esc_html( $d[0] ) . '</b><br><textarea name="mxu_' . esc_attr( $k ) . '" rows="' . (int) $d[1] . '" class="large-text">' . esc_textarea( $m( $k ) ) . '</textarea></label></p>';
	}
}
add_action( 'save_post_mx_uebung', function ( $id ) {
	if ( ! isset( $_POST['mxu_nonce'] ) || ! wp_verify_nonce( $_POST['mxu_nonce'], 'mxu_box' ) || ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
	$r = sanitize_key( $_POST['mxu_reihe'] ?? '' ); update_post_meta( $id, '_mxu_reihe', isset( mxu_reihen()[ $r ] ) ? $r : 'luzid' ); update_post_meta( $id, '_mxu_nr', max( 1, (int) ( $_POST['mxu_nr'] ?? 1 ) ) ); update_post_meta( $id, '_mxu_gruppe', sanitize_text_field( wp_unslash( $_POST['mxu_gruppe'] ?? '' ) ) );
	foreach ( array( 'kurz', 'technik', 'aufgabe', 'tipps' ) as $k ) { update_post_meta( $id, '_mxu_' . $k, wp_kses_post( wp_unslash( $_POST[ 'mxu_' . $k ] ?? '' ) ) ); }
} );
add_filter( 'manage_mx_uebung_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Titel', 'mxu_reihe' => 'Reihe', 'mxu_nr' => 'Schritt', 'date' => 'Datum' ); } );
add_action( 'manage_mx_uebung_posts_custom_column', function ( $col, $id ) {
	if ( 'mxu_reihe' === $col ) { $r = mxu_reihen(); $k = get_post_meta( $id, '_mxu_reihe', true ); echo esc_html( $r[ $k ]['titel'] ?? '' ); }
	if ( 'mxu_nr' === $col ) { echo (int) get_post_meta( $id, '_mxu_nr', true ); }
}, 10, 2 );

// ---------------------------------------------------------------------------
// Handler
// ---------------------------------------------------------------------------
function mxu_zurueck( $args = array() ) { mxco_back( array( 'ansicht' => 'uebung' ) + $args, '' ); }
function mxu_pruefen( $reihe = null ) {
	mxco_need_login(); $uid = get_current_user_id();
	$r = sanitize_key( wp_unslash( $_POST['reihe'] ?? '' ) );
	if ( ! isset( mxu_aktive_reihen()[ $r ] ) || ! mxu_zugang( $uid, $r ) ) { mxu_zurueck(); }
	return array( $uid, $r );
}
add_action( 'admin_post_mxu_start', function () {
	check_admin_referer( 'mxu_start' ); list( $uid, $r ) = mxu_pruefen();
	$def = mxu_reihen()[ $r ];
	if ( $def['sensibel'] && empty( $_POST['einverstanden'] ) ) { mxu_zurueck( array( 'reihe' => $r, 'meld' => 'zustimmung' ) ); }
	$x = mxu_pf_reihe( $uid, $r ); if ( ! $x['start'] ) { $x['start'] = time(); $x['ok'] = time(); }
	$x['pause'] = 0; mxu_pf_save( $uid, $r, $x ); mxu_zurueck( array( 'reihe' => $r, 'schritt' => 1 ) );
} );
add_action( 'admin_post_mxu_check', function () {
	check_admin_referer( 'mxu_check' ); list( $uid, $r ) = mxu_pruefen(); $n = (int) ( $_POST['schritt'] ?? 0 );
	$x = mxu_pf_reihe( $uid, $r ); $st = mxu_schritte( $r );
	if ( ! isset( $st[ $n ] ) || time() < mxu_offen_ab( $x, $n ) ) { mxu_zurueck(); }
	$d = current_time( 'Y-m-d' ); $x['tage'][ $n ] = isset( $x['tage'][ $n ] ) ? (array) $x['tage'][ $n ] : array();
	if ( ! in_array( $d, $x['tage'][ $n ], true ) ) { $x['tage'][ $n ][] = $d; }
	mxu_pf_save( $uid, $r, $x ); mxu_zurueck( array( 'reihe' => $r, 'schritt' => $n, 'meld' => 'check' ) );
} );
add_action( 'admin_post_mxu_fertig', function () {
	check_admin_referer( 'mxu_fertig' ); list( $uid, $r ) = mxu_pruefen(); $n = (int) ( $_POST['schritt'] ?? 0 );
	$x = mxu_pf_reihe( $uid, $r ); $st = mxu_schritte( $r );
	if ( ! isset( $st[ $n ] ) || isset( $x['fertig'][ $n ] ) || time() < mxu_offen_ab( $x, $n ) ) { mxu_zurueck(); }
	$checks = count( (array) ( $x['tage'][ $n ] ?? array() ) );
	if ( $checks < (int) mxu_opt( 'checks', 3 ) ) { mxu_zurueck( array( 'reihe' => $r, 'schritt' => $n, 'meld' => 'zuwenig' ) ); }
	$notiz = mxu_len( trim( sanitize_textarea_field( wp_unslash( $_POST['notiz'] ?? '' ) ) ), 600 );
	$x['fertig'][ $n ] = array( 'ts' => time(), 'notiz' => $notiz );
	mxu_pf_save( $uid, $r, $x ); if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	mxu_zurueck( array( 'reihe' => $r, 'schritt' => $n, 'meld' => 'fertig' ) );
} );
add_action( 'admin_post_mxu_pause', function () {
	check_admin_referer( 'mxu_pause' ); list( $uid, $r ) = mxu_pruefen();
	$x = mxu_pf_reihe( $uid, $r ); $x['pause'] = $x['pause'] ? 0 : 1; mxu_pf_save( $uid, $r, $x ); mxu_zurueck( array( 'reihe' => $r, 'meld' => $x['pause'] ? 'pause' : 'weiter' ) );
} );
add_action( 'admin_post_mxu_teilen', function () {
	check_admin_referer( 'mxu_teilen' ); list( $uid, $r ) = mxu_pruefen(); $n = (int) ( $_POST['schritt'] ?? 0 );
	$x = mxu_pf_reihe( $uid, $r ); $st = mxu_schritte( $r ); $f = $x['fertig'][ $n ] ?? null;
	if ( ! $f || ! function_exists( 'mxbd_partner' ) || 'aus' === mxbd_modus() ) { mxu_zurueck(); }
	$p = mxbd_partner( $uid ); if ( ! $p ) { mxu_zurueck( array( 'reihe' => $r, 'schritt' => $n, 'meld' => 'keinbuddy' ) ); }
	if ( ! mxbd_limit( $uid, 20 ) ) { mxu_zurueck( array( 'reihe' => $r, 'schritt' => $n, 'meld' => 'zuviel' ) ); }
	$t = mxbd_clean( 'Mein Ergebnis aus „' . mxu_reihen()[ $r ]['titel'] . ', Schritt ' . $n . ': ' . $st[ $n ]['titel'] . '“: ' . ( '' !== $f['notiz'] ? $f['notiz'] : 'Ich habe den Schritt abgeschlossen.' ) );
	global $wpdb; $wpdb->insert( mxbd_t(), array( 'paar' => mxbd_paar( $uid, $p ), 'von' => $uid, 'an' => $p, 'art' => 'ergebnis', 'text' => $t, 'erstellt' => gmdate( 'Y-m-d H:i:s' ) ) );
	mxbd_mail_hinweis( $p, 'Dein Buddy hat sein Ergebnis geteilt', 'Dein Buddy hat dir sein Ergebnis aus der Übungsreihe geschickt.' );
	mxu_zurueck( array( 'reihe' => $r, 'schritt' => $n, 'meld' => 'geteilt' ) );
} );

// ---------------------------------------------------------------------------
// Ansichten
// ---------------------------------------------------------------------------
function mxu_form( $aktion, $knopf, $felder, $klasse = 'mxk-btn', $confirm = '' ) {
	$h = '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( $aktion, '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $klasse ) . '">' . esc_html( $knopf ) . '</button></form>';
}
function mxu_kauf_btn( $reihe = '' ) {
	$g = trim( (string) mxu_opt( 'kauf', '' ) ); $e = '' !== $reihe ? trim( (string) mxu_opt( 'kauf_' . $reihe, '' ) ) : ''; $h = '';
	if ( $e ) { $h .= '<a class="mxk-btn" href="' . esc_url( $e ) . '">Diese Reihe freischalten</a> '; }
	if ( $g ) { $h .= '<a class="mxk-btn' . ( $e ? ' mxk-btn2' : '' ) . '" href="' . esc_url( $g ) . '">' . ( $e ? 'Alle Reihen: Gesamtpaket' : 'Mitgliedschaft ansehen' ) . '</a>'; }
	return $h ? '<p>' . $h . '</p>' : '';
}
function mxu_erdung_html() {
	return '<div class="mxk-card mxu-erdung"><h3>Zurückholen: so bist du gleich wieder ganz da</h3><p>Wenn sich etwas unangenehm, fremd oder zu viel anfühlt, höre sofort auf. Dann:</p><ol><li>Stelle beide Füße fest auf den Boden und spüre den Druck.</li><li>Nenne leise 5 Dinge, die du siehst, 4, die du spürst, 3, die du hörst, 2, die du riechst, 1, das du schmeckst.</li><li>Sage laut, wo du bist und welcher Tag heute ist.</li><li>Atme lang aus, länger als du einatmest. Trinke etwas.</li></ol><p class="mxk-small">Die Übungen sind keine Therapie und ersetzen keine ärztliche oder psychologische Hilfe. Wenn es dir nach dem Zurückholen nicht besser geht oder du dich länger belastet fühlst, hole dir bitte professionelle Hilfe. Telefonseelsorge: 142 (Österreich), 0800 111 0 111 (Deutschland), jeweils kostenlos.</p></div>';
}
function mxu_kacheln_html() {
	$k = array( array( 'astral', '🌌', 'Astralreisen', 'Fünf Reihen: von der tiefen Entspannung bis zum sicheren Reisen' ), array( 'luzid', '🌙', 'Luzides Träumen', 'Im Traum aufwachen und bewusst handeln' ), array( 'dissoziation', '🧘', 'Dissoziation', 'Innere Stille und der Weg zum wahren Selbst' ) );
	$h = '<style>.mxu-kg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:0 0 16px}.mxu-k,a.mxu-k{color:#fff!important}.mxu-k{background:#120c2e;border:1px solid rgba(255,255,255,.14);border-radius:20px;padding:24px 20px;color:#fff;min-height:170px;display:flex;flex-direction:column}.mxu-k .i{font-size:34px;line-height:1;margin-bottom:12px}.mxu-k b{font-size:1.25rem;margin-bottom:6px;color:#fff}.mxu-k span.t{color:#cfc9ee;font-size:.95rem;flex:1}.mxu-k em{font-style:normal;align-self:flex-start;margin-top:14px;font-size:.8rem;font-weight:700;padding:3px 12px;border-radius:99px;background:rgba(255,255,255,.12);color:#e7e3ff}@media(max-width:700px){.mxu-kg{grid-template-columns:1fr}}</style>';
	$h .= '<h2 class="mxco-titel">' . esc_html( mxu_name() ) . '</h2><p>Hier üben wir Schritt für Schritt, mit klarer Anleitung und einer Aufgabe pro Woche.</p><div class="mxu-kg">';
	$akt = mxu_aktive_reihen();
	foreach ( $k as $x ) {
		$an = isset( $akt[ $x[0] ] ); $n = $an ? count( mxu_schritte( $x[0] ) ) : 0;
		$in = '<span class="i">' . $x[1] . '</span><b>' . esc_html( $x[2] ) . '</b><span class="t">' . esc_html( $x[3] ) . '</span><em>' . ( $an ? (int) $n . ' Schritte · Öffnen' : 'Bald verfügbar' ) . '</em>';
		$h .= $an ? '<a class="mxu-k" style="text-decoration:none" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung', 'reihe' => $x[0] ) ) ) . '">' . $in . '</a>' : '<div class="mxu-k">' . $in . '</div>';
	}
	return $h . '</div>';
}
function mxu_html( $uid ) {
	if ( empty( $_GET['reihe'] ) && empty( $_GET['meld'] ) && ! apply_filters( 'mxu_alte_ansicht', false ) ) { return mxu_kacheln_html(); }
	$msg = array( 'zustimmung' => 'Bitte setze das Häkchen, bevor du startest.', 'check' => 'Notiert. Schön, dass du geübt hast.', 'fertig' => 'Schritt abgeschlossen. Gut gemacht.', 'zuwenig' => 'Du brauchst noch ein paar Übungstage, bevor du den Schritt abschließt.', 'pause' => 'Die Reihe ist pausiert. Du kannst jederzeit weitermachen.', 'weiter' => 'Willkommen zurück.', 'geteilt' => 'Dein Ergebnis wurde an deinen Buddy geschickt.', 'keinbuddy' => 'Du hast gerade keinen Buddy.', 'zuviel' => 'Zu viele Nachrichten. Bitte später noch einmal.' );
	$m = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$h = ''; if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'zustimmung', 'zuwenig', 'keinbuddy', 'zuviel' ), true ) ? 'fehl' : 'ok' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$reihen = mxu_aktive_reihen();
	$r = isset( $_GET['reihe'] ) ? sanitize_key( wp_unslash( $_GET['reihe'] ) ) : '';
	if ( ! $reihen ) { return $h . '<div class="mxk-card"><h3>' . esc_html( mxu_name() ) . '</h3><p>Dieser Bereich kommt bald.</p></div>'; }
	if ( ! isset( $reihen[ $r ] ) ) {
		$h .= mxu_vorschau_leiste( $uid );
		$kein = ! mxu_irgendwas( $uid );
		$h .= '<div class="mxk-card' . ( $kein ? ' mxu-zugang' : '' ) . '"><h3>' . esc_html( $kein ? 'Zugang zum ' . mxu_name() : mxu_name() ) . '</h3><p>Schritt für Schritt üben, mit klarer Anleitung, einer Aufgabe pro Woche und, wenn du magst, einem Buddy, der in einer anderen Reihe übt und sich mit dir austauscht.</p>' . ( mxu_gesamt( $uid ) ? '' : '<p>' . ( $kein ? 'Dieser Bereich ist für Mitglieder. Unten siehst du, was dich erwartet. ' : '' ) . 'Du kannst einzelne Reihen freischalten oder alle mit dem Gesamtpaket.</p>' . mxu_kauf_btn() ) . '</div>';
		foreach ( $reihen as $k => $d ) {
			$ok = mxu_zugang( $uid, $k ); $st = mxu_schritte( $k ); $x = mxu_pf_reihe( $uid, $k ); $fertig = count( $x['fertig'] );
			$h .= '<div class="mxk-card mxu-reihe"><div><h3>' . wp_kses( $d['icon'], array() ) . ' ' . esc_html( $d['titel'] ) . '</h3><p>' . esc_html( $d['kurz'] ) . '</p><p class="mxk-small">' . count( $st ) . ' Schritte' . ( $ok && $x['start'] ? ' · ' . (int) $fertig . ' geschafft' : '' ) . '</p></div><a class="mxk-btn' . ( $ok ? '' : ' mxk-btn2' ) . '" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung', 'reihe' => $k ) ) ) . '">' . ( $ok ? ( $x['start'] ? 'Weiter' : 'Ansehen' ) : 'Vorschau' ) . '</a></div>';
		}
		return $h;
	}
	$d = $reihen[ $r ]; $ok = mxu_zugang( $uid, $r ); $st = mxu_schritte( $r ); $x = mxu_pf_reihe( $uid, $r ); $n = isset( $_GET['schritt'] ) ? (int) $_GET['schritt'] : 0;
	$zur = '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung' ) ) ) . '">Alle Reihen</a></p>';
	if ( ! $ok ) {
		$h .= '<div class="mxk-card"><h3>' . esc_html( $d['titel'] ) . '</h3><p>' . esc_html( $d['kurz'] ) . '</p><p>Das erwartet dich:</p><ul>'; $lg = '';
		foreach ( $st as $i => $s ) { if ( '' !== $s['gruppe'] && $s['gruppe'] !== $lg ) { $lg = $s['gruppe']; $h .= '</ul><h4 style="margin:16px 0 6px">' . esc_html( $lg ) . '</h4><ul>'; } $h .= '<li><b>Schritt ' . (int) $i . ': ' . esc_html( $s['titel'] ) . '</b>' . ( '' !== trim( $s['kurz'] ) ? ' · ' . esc_html( wp_strip_all_tags( $s['kurz'] ) ) : '' ) . '</li>'; }
		return $h . '</ul>' . mxu_kauf_btn( $r ) . '</div>' . $zur;
	}
	if ( ! $x['start'] ) {
		$h .= '<div class="mxk-card"><h3>' . wp_kses( $d['icon'], array() ) . ' ' . esc_html( $d['titel'] ) . '</h3><p>' . esc_html( $d['kurz'] ) . '</p>';
		$form = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxu_start"><input type="hidden" name="reihe" value="' . esc_attr( $r ) . '">' . wp_nonce_field( 'mxu_start', '_wpnonce', true, false );
		if ( $d['sensibel'] ) { $form .= '<p class="mxk-small">Diese Reihe arbeitet mit dem Körpergefühl und kann intensiv sein. Sie ist nichts für Zeiten, in denen du dich instabil oder stark belastet fühlst, und kein Ersatz für Therapie. Bei Traumata, Psychosen oder wenn du in psychologischer Behandlung bist, sprich bitte vorher mit deiner Therapeutin oder deinem Therapeuten. Du kannst jederzeit pausieren, und bei jedem Schritt findest du eine Anleitung zum Zurückholen.</p><p class="mxk-small"><label><input type="checkbox" name="einverstanden" value="1" required> Ich habe das gelesen und übe auf eigene Verantwortung. Ich höre auf, sobald es sich nicht gut anfühlt.</label></p>'; }
		$h .= $form . '<p><button class="mxk-btn">Reihe starten</button></p></form></div>' . $zur;
		return $h;
	}
	$akt = mxu_aktueller_schritt( $x, $st );
	if ( $n < 1 || ! isset( $st[ $n ] ) ) {
		$h .= '<div class="mxk-card"><h3>' . wp_kses( $d['icon'], array() ) . ' ' . esc_html( $d['titel'] ) . '</h3><p class="mxk-small">' . (int) count( $x['fertig'] ) . ' von ' . count( $st ) . ' Schritten geschafft.</p>' . ( function_exists( 'mxk_bar' ) ? mxk_bar( (int) round( 100 * count( $x['fertig'] ) / max( 1, count( $st ) ) ) ) : '' )
			. ( $x['pause'] ? '<p>Diese Reihe ist pausiert.</p>' : '' ) . '<div class="mxbd-aktionen">' . mxu_form( 'mxu_pause', $x['pause'] ? 'Weitermachen' : 'Pausieren', array( 'reihe' => $r ), 'mxk-btn mxk-btn2' ) . '</div></div>';
		$lg = '';
		foreach ( $st as $i => $s ) {
			if ( '' !== $s['gruppe'] && $s['gruppe'] !== $lg ) { $lg = $s['gruppe']; $h .= '<h3 class="mxu-gr" style="margin:22px 0 8px">' . esc_html( $lg ) . '</h3>'; }
			$ab = mxu_offen_ab( $x, $i ); $off = time() >= $ab && ! $x['pause']; $fer = isset( $x['fertig'][ $i ] );
			$h .= '<div class="mxk-card mxu-reihe' . ( $off || $fer ? '' : ' mxe-zu' ) . '"><div><b>Schritt ' . (int) $i . ': ' . esc_html( $s['titel'] ) . '</b>' . ( $fer ? ' <span class="mxk-small">&#10003; geschafft</span>' : '' ) . ( ! $off && ! $fer ? '<br><span class="mxk-small">' . ( PHP_INT_MAX === $ab ? 'öffnet, wenn der Schritt davor geschafft ist' : 'ab ' . esc_html( date_i18n( 'j. F', $ab ) ) ) . '</span>' : '' ) . '</div>' . ( $off || $fer ? '<a class="mxk-btn ' . ( $i === $akt ? '' : 'mxk-btn2' ) . '" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung', 'reihe' => $r, 'schritt' => $i ) ) ) . '">' . ( $i === $akt ? 'Jetzt üben' : 'Ansehen' ) . '</a>' : '' ) . '</div>';
		}
		if ( $d['sensibel'] ) { $h .= mxu_erdung_html(); }
		return $h . $zur;
	}
	// Einzelner Schritt
	$s = $st[ $n ]; $ab = mxu_offen_ab( $x, $n ); $fer = $x['fertig'][ $n ] ?? null;
	if ( ! $fer && time() < $ab ) { return $h . '<div class="mxk-card"><h3>Noch nicht dran</h3><p>Dieser Schritt öffnet ' . ( PHP_INT_MAX === $ab ? 'sich, wenn du den Schritt davor geschafft hast.' : 'am ' . esc_html( date_i18n( 'j. F', $ab ) ) . '.' ) . '</p></div><p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung', 'reihe' => $r ) ) ) . '">Zurück</a></p>'; }
	if ( $x['pause'] ) { return $h . '<div class="mxk-card"><h3>Pausiert</h3><p>Diese Reihe ist pausiert.</p>' . mxu_form( 'mxu_pause', 'Weitermachen', array( 'reihe' => $r ) ) . '</div>'; }
	$checks = (array) ( $x['tage'][ $n ] ?? array() ); $need = (int) mxu_opt( 'checks', 3 ); $heute = in_array( current_time( 'Y-m-d' ), $checks, true );
	$h .= '<div class="mxk-card"><p class="mxk-small">' . esc_html( $d['titel'] ) . ' · Schritt ' . (int) $n . ' von ' . count( $st ) . '</p><h3>' . esc_html( $s['titel'] ) . '</h3>' . ( '' !== trim( $s['kurz'] ) ? wpautop( wp_kses_post( $s['kurz'] ) ) : '' ) . '</div>';
	if ( '' !== trim( $s['technik'] ) ) { $h .= '<div class="mxk-card"><h3>Die Technik</h3>' . wpautop( wp_kses_post( $s['technik'] ) ) . '</div>'; }
	if ( '' !== trim( $s['aufgabe'] ) ) { $h .= '<div class="mxk-card mxco-aufgabe"><h3>Aufgabe dieser Woche</h3>' . wpautop( wp_kses_post( $s['aufgabe'] ) ) . '</div>'; }
	if ( '' !== trim( $s['tipps'] ) ) { $h .= '<div class="mxk-card"><h3>Tipps und Hürden</h3>' . wpautop( wp_kses_post( $s['tipps'] ) ) . '</div>'; }
	if ( $d['sensibel'] ) { $h .= mxu_erdung_html(); }
	$h .= '<div class="mxk-card"><h3>Dein Fortschritt</h3><p>' . (int) count( $checks ) . ' von ' . $need . ' Übungstagen' . ( $fer ? ' · geschafft' : '' ) . '</p>';
	if ( ! $fer ) {
		$h .= ( $heute ? '<p><b>&#10003; Heute notiert</b></p>' : mxu_form( 'mxu_check', 'Heute geübt', array( 'reihe' => $r, 'schritt' => $n ) ) );
		if ( count( $checks ) >= $need ) { $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxu_fertig"><input type="hidden" name="reihe" value="' . esc_attr( $r ) . '"><input type="hidden" name="schritt" value="' . (int) $n . '">' . wp_nonce_field( 'mxu_fertig', '_wpnonce', true, false ) . '<p class="mxk-small mxtr-lab">Dein Ergebnis in ein paar Sätzen (optional, nur für dich, du kannst es später mit deinem Buddy teilen)</p><textarea name="notiz" rows="3" maxlength="600"></textarea><p><button class="mxk-btn">Schritt abschließen</button></p></form>'; }
	} else {
		if ( '' !== $fer['notiz'] ) { $h .= '<p class="mxk-small">Dein Ergebnis: ' . esc_html( $fer['notiz'] ) . '</p>'; }
		if ( function_exists( 'mxbd_partner' ) && 'aus' !== mxbd_modus() && mxbd_partner( $uid ) ) { $h .= mxu_form( 'mxu_teilen', 'Ergebnis mit meinem Buddy teilen', array( 'reihe' => $r, 'schritt' => $n ), 'mxk-btn mxk-btn2', 'Dein Ergebnis an deinen Buddy schicken?' ); }
	}
	$h .= '</div><p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung', 'reihe' => $r ) ) ) . '">Zur Übersicht der Reihe</a></p>';
	return $h;
}
function mxu_vorschau_leiste( $uid ) {
	if ( ! user_can( $uid, 'manage_options' ) ) { return ''; }
	$aus = mxu_vorschau_aus( $uid );
	return '<div class="mxk-card mxu-admin"><p class="mxk-small">' . ( $aus ? 'Admin-Vorschau: Du siehst gerade, was ein Mitglied ohne Zugang sieht.' : 'Du siehst als Admin alles. Mitglieder ohne Zugang sehen eine Vorschau mit Kaufknopf.' ) . '</p>' . mxu_form( 'mxu_vorschau', $aus ? 'Zurück zur Admin-Ansicht' : 'Als Mitglied ohne Zugang ansehen', array(), 'mxk-btn mxk-btn2' ) . '</div>';
}
add_action( 'admin_post_mxu_vorschau', function () {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxu_vorschau' ); $u = get_current_user_id();
	if ( get_user_meta( $u, 'mxu_ohne', true ) ) { delete_user_meta( $u, 'mxu_ohne' ); } else { update_user_meta( $u, 'mxu_ohne', 1 ); }
	wp_safe_redirect( mxco_url( array( 'ansicht' => 'uebung' ) ) ); exit;
} );
add_filter( 'mxco_tabs', function ( $t ) { if ( mxu_aktive_reihen() || current_user_can( 'manage_options' ) ) { $u = get_current_user_id(); $t['uebung'] = array( mxu_name() . ( $u && mxu_irgendwas( $u ) ? '' : ' · Zugang' ), mxco_url( array( 'ansicht' => 'uebung' ) ) ); } return $t; } );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'uebung' === $ans ? mxu_html( $uid ) : $x; }, 10, 3 );

// ---------------------------------------------------------------------------
// Statistik fuer Abzeichen
// ---------------------------------------------------------------------------
function mxu_stats( $uid ) {
	$sch = 0; $rei = 0;
	foreach ( mxu_pf( $uid ) as $r => $x ) {
		if ( ! is_array( $x ) ) { continue; } $sch += count( (array) ( $x['fertig'] ?? array() ) );
		$all = mxu_schritte( $r ); if ( $all && count( (array) $x['fertig'] ) >= count( $all ) ) { $rei++; }
	}
	return array( 'u_schritte' => $sch, 'u_reihen' => $rei );
}

// ---------------------------------------------------------------------------
// Buddy-Kopplung: Gegenseitig sehen, was geuebt wird, und Reihen-Tausch bevorzugen
// ---------------------------------------------------------------------------
function mxu_fokus( $uid ) {
	$z = (string) get_user_meta( $uid, 'mxu_zuletzt', true ); $reihen = mxu_reihen(); if ( ! isset( $reihen[ $z ] ) || ! mxu_zugang( $uid, $z ) ) { return null; }
	$st = mxu_schritte( $z ); $x = mxu_pf_reihe( $uid, $z ); if ( ! $x['start'] || ! $st ) { return null; }
	$n = mxu_aktueller_schritt( $x, $st ); if ( ! $n ) { return null; }
	return array( 'reihe' => $z, 'reihe_titel' => $reihen[ $z ]['titel'], 'schritt' => $n, 'titel' => $st[ $n ]['titel'] );
}
add_filter( 'mxbd_score', function ( $d, $uid, $c ) {
	$a = mxu_fokus( $uid ); $b = mxu_fokus( $c );
	return ( $a && $b && $a['reihe'] !== $b['reihe'] ) ? $d - 0.5 : $d;
}, 10, 3 );
add_filter( 'mxbd_extra', function ( $h, $uid, $p ) {
	$a = mxu_fokus( $uid ); $b = mxu_fokus( $p ); if ( ! $a && ! $b ) { return $h; }
	$o = '<div class="mxk-card mxu-duo"><h3>Wo steht ihr gerade?</h3>';
	$o .= '<p><b>Du:</b> ' . ( $a ? esc_html( $a['reihe_titel'] . ', Schritt ' . $a['schritt'] . ': ' . $a['titel'] ) : 'noch nichts gestartet' ) . '</p>';
	$o .= '<p><b>' . esc_html( mxbd_anzeige( $p ) ) . ':</b> ' . ( $b ? esc_html( $b['reihe_titel'] . ', Schritt ' . $b['schritt'] . ': ' . $b['titel'] ) : 'noch nichts gestartet' ) . '</p>';
	if ( $a && $b && $a['reihe'] !== $b['reihe'] ) { $o .= '<p class="mxk-small">Ihr übt verschiedene Dinge. Das ist perfekt zum Tauschen: Erzählt euch am Ende der Woche, was bei euch funktioniert hat. Mit „Ergebnis mit meinem Buddy teilen“ im Schritt schickst du deine Notiz direkt hierher.</p>'; }
	return $h . $o . '</div>';
}, 10, 3 );

// ---------------------------------------------------------------------------
// Admin
// ---------------------------------------------------------------------------
function mxu_starter() {
	return array(
		'luzid' => array(
			array( 'Traumerinnerung stärken', 'Ohne Erinnerung kein luzider Traum. Diese Woche baust du das Fundament.', "Schreibe jeden Morgen sofort nach dem Aufwachen auf, was du erinnerst, auch Fetzen. Bleibe vorher einen Moment still liegen.", "Lege dir Stift oder Handy bereit. Wiederhole abends: „Ich erinnere mich an meine Träume.“ Nutze das Traumprotokoll im BaseCamp.", "Du erinnerst dich an nichts? Das ist normal. Schreibe „nichts erinnert“ auf. Mit der Zeit kommt die Erinnerung." ),
			array( 'Realitätschecks', 'Du lernst, im Alltag zu prüfen, ob du träumst, damit die Gewohnheit in den Traum wandert.', "Wähle zwei Realitätschecks, zum Beispiel: Hände genau anschauen und zählen, Text lesen, wegschauen und noch einmal lesen, Nase zuhalten und versuchen zu atmen. Frage dich dabei jedes Mal ehrlich: „Träume ich gerade?“", "Mache die Checks 8 bis 10 Mal am Tag, immer wenn etwas Besonderes passiert: Türschwelle, Handy in der Hand, Spiegel.", "Wichtig ist die ehrliche Frage, nicht der Handgriff. Wer nur mechanisch prüft, merkt es im Traum nicht." ),
			array( 'Absicht beim Einschlafen', 'Mit einer klaren Absicht steigt die Chance, im Traum aufzuwachen.', "Sage dir beim Einschlafen mehrmals: „Das nächste Mal, wenn ich träume, erkenne ich, dass ich träume.“ Stelle dir dabei einen früheren Traum vor und wie du darin erkennst, dass er ein Traum ist.", "Mache es zu einem kleinen Ritual. Nach dem Aufwachen mitten in der Nacht kannst du es wiederholen.", "Schlafe nicht verkrampft ein. Je entspannter, desto besser." ),
			array( 'Den Traum stabilisieren', 'Wenn es klappt, hilft es, den Traum zu halten.', "Reibe im Traum die Hände aneinander, spüre die Textur, drehe dich langsam, sage dir laut: „Ich träume, alles ist klar.“", "Bleibe ruhig und neugierig. Starke Aufregung weckt dich meist auf.", "Verlierst du den Traum, bleibe still liegen und schreibe auf, was du erlebt hast." ),
		),
		'astral' => array(
			array( 'Tiefe Entspannung', 'Die Basis jeder Astralreise ist ein ruhiger Körper bei wachem Geist.', "Lege dich bequem hin, entspanne Körperteil für Körperteil und beobachte deinen Atem. Bleibe wach, während sich der Körper schwer anfühlt.", "Übe täglich 15 bis 20 Minuten, am besten nachmittags oder früh am Morgen.", "Einschlafen ist kein Fehler. Komm beim nächsten Mal etwas aufrechter oder übe nach dem Aufwachen." ),
		array( 'Zwischenzustand und Vibration', 'Du lernst, den Bereich zwischen Wachsein und Schlaf zu erkennen.', "Beobachte beim Entspannen Bilder, Geräusche, ein Kribbeln oder Vibrieren, ohne einzugreifen. Bleibe neugierig und gelassen.", "Wenn es kribbelt, atme ruhig weiter. Angst lässt den Zustand meist verschwinden.", "Die Vibration ist kein Muss. Manche spüren sie nie und erleben trotzdem etwas." ),
		array( 'Erste Austrittstechnik', 'Du probierst eine sanfte Technik aus.', "Stelle dir vor, du rollst dich langsam zur Seite aus dem Körper, oder du lässt dich in Gedanken aus dem Körper aufsteigen. Wähle eine Technik und bleibe eine Woche dabei.", "Beginne mit einer Mini-Bewegung in der Vorstellung und mache sie größer, sobald es sich vertraut anfühlt.", "Bewege den echten Körper nicht. Es geht um die Vorstellung." ),
		array( 'Orientierung und Rückkehr', 'Sicher ankommen ist genauso wichtig wie der Austritt.', "Setze dir vor jeder Übung die Absicht, wohin du gehst und dass du jederzeit mit einem Atemzug zurückkommst. Kehre am Ende bewusst zurück: Füße spüren, Hände bewegen, tief atmen.", "Notiere danach deine Eindrücke im Traumprotokoll.", "Fühlst du dich benommen, trinke etwas und bewege dich." ),
		),
		'dissoziation' => array(
			array( 'Erdung und Sicherheit', 'Bevor du dich löst, lernst du, dich sicher zu verankern.', "Spüre bewusst deine Füße am Boden, deinen Sitz oder deine Auflage, deine Hände. Nenne laut 5 Dinge, die du siehst. Übe das drei Mal am Tag kurz.", "Mache es zur Gewohnheit. Du brauchst die Erdung später, um sicher zurückzukehren.", "Fühlt sich schon das unangenehm an, bleibe bei diesem Schritt und hole dir Unterstützung." ),
			array( 'Die Beobachterperspektive', 'Du übst, deine Gedanken und Empfindungen von außen zu betrachten.', "Setze dich ruhig hin und beobachte Gedanken wie Wolken, die vorbeiziehen. Sage dir: „Ich bemerke, dass ich denke …“. Beginne mit 5 Minuten.", "Bleibe freundlich zu dir. Du musst nichts bewerten.", "Wird es unangenehm, öffne die Augen und nutze die Erdungsübung." ),
			array( 'Sanftes Lösen', 'Du lernst, das Körpergefühl kurz in den Hintergrund treten zu lassen.', "Lege dich entspannt hin. Lasse das Körpergefühl bei jedem Ausatmen ein kleines Stück weiter weg rücken, wie ein Regler, den du leiser stellst. Bleibe nur wenige Minuten dabei.", "Beginne mit 5 Minuten und nur dann, wenn du dich sicher und ausgeruht fühlst.", "Wenn sich etwas zu stark oder fremd anfühlt: sofort Zurückholen (siehe unten)." ),
			array( 'Integration und Rückkehr', 'Du schließt ab, indem du alles bewusst zurückholst.', "Beende jede Übung gleich: Füße spüren, Hände bewegen, tief ausatmen, Datum und Ort laut nennen. Schreibe danach auf, was du erlebt hast.", "Plane nach der Übung ein paar ruhige Minuten ein.", "Bleibt ein Gefühl von Ferne zurück, bewege dich, iss oder trink etwas und sprich mit jemandem." ),
		),
	);
}
add_action( 'admin_menu', function () { add_submenu_page( 'edit.php?post_type=mx_woche', 'Übungsreihen', 'Übungsreihen: Einstellungen', 'manage_options', 'mxu-admin', 'mxu_admin_page' ); } );
add_action( 'admin_post_mxu_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxu_admin' ); $was = sanitize_key( $_POST['was'] ?? '' );
	if ( 'einst' === $was ) {
		update_option( 'mxu_name', mxu_len( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 40 ), false );
		update_option( 'mxu_modus', 'alle' === ( $_POST['modus'] ?? '' ) ? 'alle' : 'kurs', false ); update_option( 'mxu_kurs', (int) ( $_POST['kurs'] ?? 0 ), false );
		update_option( 'mxu_kauf', esc_url_raw( wp_unslash( $_POST['kauf'] ?? '' ) ), false );
		foreach ( mxu_reihen() as $k => $r ) { update_option( 'mxu_kurs_' . $k, (int) ( $_POST['kurs_' . $k] ?? 0 ), false ); update_option( 'mxu_kauf_' . $k, esc_url_raw( wp_unslash( $_POST['kauf_' . $k] ?? '' ) ), false ); } update_option( 'mxu_mintage', max( 0, min( 30, (int) ( $_POST['mintage'] ?? 5 ) ) ), false ); update_option( 'mxu_checks', max( 1, min( 14, (int) ( $_POST['checks'] ?? 3 ) ) ), false );
		$aus = array(); $offen = array(); foreach ( mxu_reihen() as $k => $r ) { if ( empty( $_POST['an'][ $k ] ) ) { $aus[] = $k; } if ( ! empty( $_POST['offen'][ $k ] ) ) { $offen[] = $k; } } update_option( 'mxu_aus', $aus, false ); update_option( 'mxu_offen', $offen, false );
	} elseif ( 'astral' === $was ) {
		$f = MXC_DIR . 'data/portal-astral.json'; $d = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : null;
		if ( is_array( $d ) && $d ) {
			foreach ( get_posts( array( 'post_type' => 'mx_uebung', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxu_reihe', 'meta_value' => 'astral', 'fields' => 'ids', 'suppress_filters' => true ) ) as $old ) { wp_trash_post( $old ); }
			foreach ( $d as $i => $x ) {
				$id = wp_insert_post( wp_slash( array( 'post_type' => 'mx_uebung', 'post_status' => 'draft', 'post_title' => $x['titel'] ) ) );
				if ( ! $id || is_wp_error( $id ) ) { continue; }
				update_post_meta( $id, '_mxu_reihe', 'astral' ); update_post_meta( $id, '_mxu_nr', $i + 1 ); update_post_meta( $id, '_mxu_gruppe', $x['gruppe'] );
				foreach ( array( 'kurz', 'technik', 'aufgabe', 'tipps' ) as $k ) { update_post_meta( $id, '_mxu_' . $k, wp_slash( (string) ( $x[ $k ] ?? '' ) ) ); }
			}
		}
	} elseif ( 'starter' === $was ) {
		foreach ( mxu_starter() as $reihe => $liste ) {
			if ( get_posts( array( 'post_type' => 'mx_uebung', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_mxu_reihe', 'meta_value' => $reihe, 'fields' => 'ids' ) ) ) { continue; }
			foreach ( $liste as $i => $s ) {
				$id = wp_insert_post( array( 'post_type' => 'mx_uebung', 'post_status' => 'draft', 'post_title' => $s[0] ) );
				if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, '_mxu_reihe', $reihe ); update_post_meta( $id, '_mxu_nr', $i + 1 ); update_post_meta( $id, '_mxu_kurz', $s[1] ); update_post_meta( $id, '_mxu_technik', $s[2] ); update_post_meta( $id, '_mxu_aufgabe', $s[3] ); update_post_meta( $id, '_mxu_tipps', $s[4] ); }
			}
		}
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxu-admin&ok=1' ) ); exit;
} );
function mxu_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$kurse = array(); foreach ( array( 'mx_bereich', 'mx_kurs' ) as $pt ) { if ( post_type_exists( $pt ) ) { foreach ( get_posts( array( 'post_type' => $pt, 'post_status' => 'any', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) { $kurse[ $p->ID ] = $p->post_title . ' (' . ( 'mx_bereich' === $pt ? 'Bereich' : 'Kurs' ) . ')'; } } }
	$aus = (array) mxu_opt( 'aus', array() );
	echo '<div class="wrap"><h1>Übungsreihen</h1>'; if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxu_admin"><input type="hidden" name="was" value="einst">'; wp_nonce_field( 'mxu_admin' );
	$sel = function ( $name, $cur ) use ( $kurse ) { $o = '<select name="' . esc_attr( $name ) . '"><option value="0">– nicht gewählt –</option>'; foreach ( $kurse as $id => $t ) { $o .= '<option value="' . (int) $id . '"' . selected( (int) $cur, $id, false ) . '>' . esc_html( $t ) . '</option>'; } return $o . '</select>'; };
	echo '<h2>Name</h2><p><input type="text" name="name" maxlength="40" value="' . esc_attr( mxu_name() ) . '" placeholder="Mentor Portal"> <span class="description">So heißt der Reiter im BaseCamp. Ideen: Training, Akademie, Reisen, Pfade, Meisterweg.</span></p>';
	echo '<h2>Zugang</h2><p class="description" style="max-width:760px">Lege im Kursbereich pro Reihe und für das Gesamtpaket je einen Bereich an und verknüpfe dort dein Digistore24-Produkt, so wie bei deinen anderen Produkten. Wer den Bereich hat, bekommt hier Zugang. Das Gesamtpaket öffnet alle Reihen, auch neue. Admins haben immer Zugang.</p>';
	echo '<p><label><input type="radio" name="modus" value="kurs"' . checked( mxu_opt( 'modus', 'kurs' ), 'kurs', false ) . '> Nur mit Zugang</label> &nbsp; <label><input type="radio" name="modus" value="alle"' . checked( mxu_opt( 'modus', 'kurs' ), 'alle', false ) . '> Für alle BaseCamp-Mitglieder offen (nur zum Testen)</label></p><p class="description" style="max-width:760px">Admins sehen immer alles. Zum Prüfen gibt es im BaseCamp, im Reiter, oben den Knopf „Als Mitglied ohne Zugang ansehen“.</p>';
	echo '<table class="form-table" style="max-width:900px"><tr><th>Gesamtpaket</th><td>' . $sel( 'kurs', mxu_opt( 'kurs', 0 ) ) . '<br><input type="url" name="kauf" placeholder="Kauflink (Digistore24)" value="' . esc_attr( (string) mxu_opt( 'kauf', '' ) ) . '" class="large-text"></td></tr>';
	foreach ( mxu_reihen() as $k => $r ) { echo '<tr><th>' . esc_html( $r['titel'] ) . '</th><td>' . $sel( 'kurs_' . $k, mxu_opt( 'kurs_' . $k, 0 ) ) . '<br><input type="url" name="kauf_' . esc_attr( $k ) . '" placeholder="Kauflink nur für diese Reihe (optional)" value="' . esc_attr( (string) mxu_opt( 'kauf_' . $k, '' ) ) . '" class="large-text"></td></tr>'; }
	echo '</table>';
	echo '<h2>Ablauf</h2><p><label>Mindestens <input type="number" name="mintage" min="0" max="30" value="' . (int) mxu_opt( 'mintage', 5 ) . '" style="width:60px"> Tage, bevor der nächste Schritt öffnet</label></p><p><label>Übungstage, die zum Abschließen eines Schritts nötig sind: <input type="number" name="checks" min="1" max="14" value="' . (int) mxu_opt( 'checks', 3 ) . '" style="width:60px"></label></p>';
	echo '<h2>Reihen anzeigen</h2><p class="description" style="max-width:760px">„Angezeigt“ heißt: die Reihe ist eingeschaltet. Solange „Für Mitglieder freigegeben“ nicht angehakt ist, sieht nur du als Admin die Reihe. Erst mit dem Haken können Mitglieder sie sehen (Vorschau mit Kaufknopf) und Käufer sie nutzen.</p>'; $offen_l = (array) mxu_opt( 'offen', array() ); foreach ( mxu_reihen() as $k => $r ) { $n = count( mxu_schritte( $k ) ); echo '<p><label><input type="checkbox" name="an[' . esc_attr( $k ) . ']" value="1"' . checked( ! in_array( $k, $aus, true ), true, false ) . '> ' . esc_html( $r['titel'] ) . '</label> <span class="description">' . (int) $n . ' veröffentlichte Schritte' . ( $n ? '' : ' (ohne Schritt bleibt die Reihe unsichtbar)' ) . '</span> &nbsp; <label style="margin-left:14px"><input type="checkbox" name="offen[' . esc_attr( $k ) . ']" value="1"' . checked( in_array( $k, $offen_l, true ), true, false ) . '> Für Mitglieder freigegeben</label></p>'; }
	echo '<p><button class="button button-primary">Speichern</button></p></form>';
	echo '<h2>Astralreisen: 22 Schritte in 5 Reihen</h2><p style="max-width:760px">Legt die komplette Reihe Astralreisen als <b>Entwurf</b> an (Reihe 1 bis 5, je mit Technik, Aufgabe und Tipps). Bereits vorhandene Astralreise-Schritte kommen dabei in den Papierkorb. Lies die Entwürfe unter „Übungsschritte“, passe sie an und veröffentliche sie erst dann (Mehrfachauswahl → Bearbeiten → Status: Veröffentlicht).</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Astralreisen-Schritte jetzt neu als Entwurf anlegen? Vorhandene Astralreise-Schritte kommen in den Papierkorb.\')"><input type="hidden" name="action" value="mxu_admin"><input type="hidden" name="was" value="astral">' . wp_nonce_field( 'mxu_admin', '_wpnonce', true, false ) . '<button class="button button-primary">Astralreisen-Reihen anlegen</button></form>';
	echo '<h2>Startentwürfe</h2><p style="max-width:760px">Legt für jede Reihe vier Schritte als <b>Entwurf</b> an (nur, wenn es für die Reihe noch nichts gibt). Das sind Textvorschläge von mir. Bitte lies und überarbeite sie unter „Übungsschritte“ und veröffentliche sie erst, wenn sie zu eurer Methode passen.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxu_admin"><input type="hidden" name="was" value="starter">'; wp_nonce_field( 'mxu_admin' ); echo '<button class="button">Startentwürfe anlegen</button></form>';
	echo '<p style="margin-top:14px"><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=mx_uebung' ) ) . '">Zu den Übungsschritten</a></p></div>';
}
