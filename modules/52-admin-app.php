<?php
/**
 * Matrixxer Core: Admin-Bereich fuer das Handy / die App (Praefix mxap_).
 * Reiter "Admin" im BaseCamp und in der App, nur fuer Administratoren (Recht manage_options).
 * Nutzt die vorhandenen Speicher- und Mail-Funktionen der Module (FLUX-Fragen, Wochenfragen, Support) und gibt Frequenzen frei.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxap_person_html( $p ) {
	$u = get_userdata( (int) $p->post_author ); if ( ! $u ) { return '<p class="mxk-small">Mitglied unbekannt</p>'; }
	$vn = trim( $u->first_name . ' ' . $u->last_name ); $zeig = function_exists( 'mxcb_fq_wer' ) ? mxcb_fq_wer( $p ) : '';
	$n = count( get_posts( array( 'post_type' => 'mx_flux_woche', 'author' => $u->ID, 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => 100 ) ) );
	$z = array( '<b>' . esc_html( '' !== $vn ? $vn : $u->display_name ) . '</b>' );
	if ( '' !== $vn && $u->display_name !== $vn ) { $z[] = 'Anzeigename: ' . esc_html( $u->display_name ); }
	$z[] = '<a href="mailto:' . esc_attr( $u->user_email ) . '">' . esc_html( $u->user_email ) . '</a>';
	$z[] = 'Benutzername: ' . esc_html( $u->user_login );
	$z[] = 'Mitglied seit ' . esc_html( wp_date( 'j.n.Y', strtotime( $u->user_registered ) ) );
	$z[] = $n . ( 1 === $n ? ' Frage' : ' Fragen' ) . ' insgesamt';
	if ( $zeig ) { $z[] = 'Im BaseCamp gezeigt als: ' . esc_html( $zeig ); }
	return '<p class="mxk-small" style="line-height:1.7;margin:4px 0 8px">' . implode( '<br>', $z ) . '</p>';
}
function mxap_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
// In den Einstellungen klappt der Admin-Bereich als Karte auf (k=admin); dann bleiben alle Links und Rücksprünge dort
// In Konto & Einstellungen öffnet der Admin-Bereich als Karte (am Desktop rechts): dann bleiben alle Links und Rücksprünge dort
function mxap_in_einst() { return function_exists( 'mxse_url' ) && isset( $_GET['ansicht'] ) && 'einstellungen' === $_GET['ansicht']; }
function mxap_url( $a = array() ) {
	if ( mxap_in_einst() ) { return mxse_url( array_merge( array( 'k' => 'admin' ), $a ) ); }
	return mxco_url( array_merge( array( 'ansicht' => 'admin' ), $a ) );
}
function mxap_antw() { return array( 'Ja' => 'Ja', 'Nein' => 'Nein', 'Vielleicht' => 'Vielleicht', 'Mehr oder weniger' => 'Mehr oder weniger', 'Keine Antwort' => 'Keine Antwort' ); }
function mxap_n( $uid ) { $k = 'mxap_m_' . $uid; $m = get_transient( $k ); if ( $m ) { delete_transient( $k ); } return $m ? (string) $m : ''; }
function mxap_melde( $uid, $txt ) { set_transient( 'mxap_m_' . $uid, $txt, 120 ); }

// Der Admin-Bereich steht jetzt als Kachel unter Einstellungen (Handy, App und Computer)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'admin' === $ans && mxap_ok() ? mxap_html( $uid ) : $x; }, 10, 3 );

// ---------------------------------------------------------------------------
// Aktionen (ueber die normale Seite, mit Weiterleitung zurueck)
// ---------------------------------------------------------------------------
// Update-Link für Admins: Wer angemeldet ist und den geheimen Schlüssel kennt, startet damit das Update per Tipp (zum Beispiel als Schnellknopf).
function mxap_upd_token() { $t = get_option( 'mxap_upd_token' ); if ( ! is_string( $t ) || strlen( $t ) < 32 ) { $t = wp_generate_password( 40, false, false ); update_option( 'mxap_upd_token', $t, false ); } return $t; }
function mxap_upd_link() { return add_query_arg( 'mxc_update', mxap_upd_token(), home_url( '/' ) ); }
add_action( 'init', function () {
	if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_GET['mxc_update'] ) || is_admin() ) { return; }
	if ( ! is_user_logged_in() || ! mxap_ok() || ! function_exists( 'mxc_upd_install' ) ) { return; }
	nocache_headers(); $uid = get_current_user_id();
	if ( ! hash_equals( mxap_upd_token(), sanitize_text_field( wp_unslash( $_GET['mxc_update'] ) ) ) ) { mxap_melde( $uid, 'Der Update-Link ist nicht gültig.' ); wp_safe_redirect( mxap_url() ); exit; }
	list( $ok, $txt ) = mxc_upd_install(); mxap_melde( $uid, ( $ok ? '' : 'Achtung: ' ) . $txt );
	wp_safe_redirect( mxap_url() ); exit;
}, 4 );
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxap_fe'] ) || is_admin() ) { return; }
	if ( ! mxap_ok() ) { return; }
	$uid = get_current_user_id();
	$P = wp_unslash( $_POST );
	if ( empty( $P['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( $P['_wpnonce'] ), 'mxap' ) ) { mxap_melde( $uid, 'Die Seite war zu lange offen. Bitte noch einmal versuchen.' ); wp_safe_redirect( mxap_url() ); exit; }
	$akt = sanitize_key( $P['akt'] ?? '' ); $id = (int) ( $P['id'] ?? 0 ); $ziel = mxap_url();
	if ( 'flux' === $akt && $id && 'mx_flux_frage' === get_post_type( $id ) ) {
		$ziel = mxap_url( array( 'bereich' => 'flux', 'id' => $id ) );
		$qs = (array) get_post_meta( $id, '_mxff_qs', true ); $as = array(); $ts = array();
		foreach ( $qs as $i => $q ) { $v = (string) ( $P['a'][ $i ] ?? '' ); if ( isset( mxap_antw()[ $v ] ) ) { $as[ $i ] = $v; } $t = trim( (string) ( $P['t'][ $i ] ?? '' ) ); if ( '' !== $t ) { $ts[ $i ] = $t; } }
		$senden = 'senden' === ( $P['modus'] ?? '' );
		delete_transient( 'mxff_err_' . $uid );
		$_POST = array( 'mxff_admin_nonce' => wp_create_nonce( 'mxff_admin' ), 'mxff_a' => wp_slash( $as ), 'mxff_t' => wp_slash( $ts ), 'mxff_note' => wp_slash( (string) ( $P['note'] ?? '' ) ), 'mxff_reply_email' => wp_slash( (string) ( $P['email'] ?? '' ) ) );
		$test = 'test' === ( $P['modus'] ?? '' );
		if ( $senden ) { $_POST['mxff_send'] = '1'; }
		if ( $test ) { $_POST['mxff_test'] = '1'; }
		do_action( 'save_post_mx_flux_frage', $id );
		$err = get_transient( 'mxff_err_' . $uid ); if ( $err ) { delete_transient( 'mxff_err_' . $uid ); }
		$ok = get_transient( 'mxff_ok_' . $uid ); if ( $ok ) { delete_transient( 'mxff_ok_' . $uid ); }
		mxap_melde( $uid, $err ? (string) $err : ( $test ? ( $ok ? (string) $ok : 'Gespeichert.' ) : ( $senden ? 'Gespeichert und an den Kunden gesendet.' : 'Gespeichert.' ) ) );
		wp_safe_redirect( $ziel ); exit;
	}
	if ( 'woche_aus' === $akt ) {
		// Alle bisher öffentlichen Fragen aus "Aus dem BaseCamp" ausblenden (bei den Mitgliedern bleiben sie sichtbar, jederzeit wieder einblendbar)
		$ids = get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => 'mxcb_fq_pub', 'value' => '1' ), array( 'key' => 'mxcb_fq_hide', 'compare' => 'NOT EXISTS' ) ) ) );
		foreach ( $ids as $i ) { update_post_meta( $i, 'mxcb_fq_hide', 1 ); }
		mxap_melde( $uid, count( $ids ) . ' öffentliche Fragen ausgeblendet. Bei den Mitgliedern bleiben sie unter „Deine Fragen“.' );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'woche' ) ) ); exit;
	}
	if ( 'woche_del' === $akt && $id && 'mx_flux_woche' === get_post_type( $id ) ) {
		wp_delete_post( $id, true );
		mxap_melde( $uid, 'Die Frage wurde gelöscht.' );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'woche' ) ) ); exit;
	}
	if ( 'woche' === $akt && $id && 'mx_flux_woche' === get_post_type( $id ) ) {
		$ziel = mxap_url( array( 'bereich' => 'woche' ) ) . '#mxap-w' . $id;
		$_POST = array( 'mxcb_fq_nonce' => wp_create_nonce( 'mxcb_fq_admin' ), 'mxcb_fq_a' => wp_slash( (string) ( $P['a'] ?? '' ) ), 'mxcb_fq_t' => wp_slash( (string) ( $P['t'] ?? '' ) ) );
		if ( ! empty( $P['hide'] ) ) { $_POST['mxcb_fq_hide'] = '1'; }
		do_action( 'save_post_mx_flux_woche', $id );
		mxap_melde( $uid, 'Gespeichert. Das Mitglied bekommt einmalig eine Mail, wenn eine Antwort dabei ist.' );
		wp_safe_redirect( $ziel ); exit;
	}
	if ( 'skopie' === $akt && $id && 'mx_support' === get_post_type( $id ) && function_exists( 'mxsp_kopie_mailen' ) ) {
		mxap_melde( $uid, mxsp_kopie_mailen( $id ) ? 'Die Nachricht wurde dir noch einmal per E-Mail geschickt.' : 'Die E-Mail konnte nicht gesendet werden.' );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'support', 'id' => $id ) ) ); exit;
	}
	if ( 'spentwurf' === $akt && $id && 'mx_support' === get_post_type( $id ) && function_exists( 'mxw_claude' ) ) {
		$p = get_post( $id ); $name = (string) get_post_meta( $id, 'mxsp_name', true );
		$sys = function_exists( 'mxw_system' ) ? mxw_system() : 'Du antwortest als Nicki und Jonathan, die Matrixxer, in der Du-Form.';
		$q = "Schreib eine Support-Antwort an " . ( $name ?: 'das Mitglied' ) . ". Nur den Antworttext, keine Anrede-Vorlage doppelt, nichts senden. Du-Form, wie wir sprechen. Keine FLUX-Antwort erfinden.\n\nNachricht:\n" . wp_strip_all_tags( (string) $p->post_content );
		$chunks = function_exists( 'mxw_suche' ) ? mxw_suche( mb_substr( (string) $p->post_content, 0, 400 ), 5 ) : array();
		$ctx = ''; $i = 1; foreach ( $chunks as $c ) { $ctx .= '[' . $i++ . '] ' . $c->titel . "\n" . $c->text . "\n\n"; }
		list( $ok, $txt ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => ( $ctx ? "TEXTAUSZÜGE:\n\n$ctx\n" : '' ) . $q ) ), 800, 'admin' );
		if ( $ok ) { $txt = trim( preg_replace( '/[ \t]*(\[\d+\])+/u', '', $txt ) ); set_transient( 'mxap_entwurf_' . $id, $txt, 600 ); mxap_melde( $uid, 'Entwurf liegt im Feld. Prüfen und erst dann senden.' ); }
		else { mxap_melde( $uid, $txt ?: 'Entwurf fehlgeschlagen.' ); }
		wp_safe_redirect( mxap_url( array( 'bereich' => 'support', 'id' => $id ) ) ); exit;
	}
	if ( 'spdel' === $akt && $id && 'mx_support' === get_post_type( $id ) ) { // seit 1.575.3: Support-Anfrage löschen (kommt in den Papierkorb, dort 30 Tage wiederherstellbar)
		wp_trash_post( $id ); mxap_melde( $uid, 'Anfrage gelöscht (liegt 30 Tage im Papierkorb).' );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'support' ) ) ); exit;
	}
	if ( 'support' === $akt && $id && 'mx_support' === get_post_type( $id ) ) {
		$ziel = mxap_url( array( 'bereich' => 'support', 'id' => $id ) );
		delete_transient( 'mxsp_err_' . $uid ); delete_transient( 'mxsp_ok_' . $uid );
		$_POST = array( 'mxsp_an' => wp_create_nonce( 'mxsp_antwort' ), 'mxsp_antwort' => wp_slash( (string) ( $P['text'] ?? '' ) ) );
		if ( 'senden' === ( $P['modus'] ?? '' ) ) { $_POST['mxsp_senden'] = '1'; } elseif ( 'erledigt' === ( $P['modus'] ?? '' ) ) { $_POST['mxsp_erledigt'] = '1'; }
		do_action( 'save_post_mx_support', $id );
		$m = get_transient( 'mxsp_err_' . $uid ) ?: get_transient( 'mxsp_ok_' . $uid ); delete_transient( 'mxsp_err_' . $uid ); delete_transient( 'mxsp_ok_' . $uid );
		mxap_melde( $uid, $m ? (string) $m : 'Gespeichert.' );
		wp_safe_redirect( $ziel ); exit;
	}
	if ( 'ytpub' === $akt && $id && 'post' === get_post_type( $id ) && '1' === (string) get_post_meta( $id, 'mxyb_neu', true ) ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) ); delete_post_meta( $id, 'mxyb_neu' ); mxap_melde( $uid, 'Veröffentlicht.' );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'yt' ) ) ); exit;
	}
	if ( 'yt' === $akt && $id && 'post' === get_post_type( $id ) && '1' === (string) get_post_meta( $id, 'mxyb_neu', true ) ) {
		delete_post_meta( $id, 'mxyb_neu' ); mxap_melde( $uid, 'Als erledigt markiert.' );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'yt' ) ) ); exit;
	}
	if ( 'zug' === $akt && $id && function_exists( 'mxk_grant' ) && get_userdata( $id ) ) {
		$ziel = mxap_url( array( 'bereich' => 'zug', 'id' => $id ) );
		if ( 'bestellungen' === ( $P['modus'] ?? '' ) ) {
			$n = 0; $u = get_userdata( $id );
			if ( function_exists( 'wc_get_orders' ) ) { foreach ( wc_get_orders( array( 'billing_email' => $u->user_email, 'status' => array( 'completed', 'processing' ), 'limit' => 20 ) ) as $o ) { if ( $o instanceof WC_Order ) { mxk_order_paid( $o ); $n++; } } }
			mxap_melde( $uid, $n ? 'Bezahlte Bestellungen (' . $n . ') neu geprüft. Zugänge sind jetzt freigeschaltet, soweit das Produkt einem Kurs zugeordnet ist.' : 'Keine bezahlten Bestellungen mit dieser E-Mail gefunden.' );
		} else {
			global $wpdb;
			$want = isset( $P['kurs'] ) && is_array( $P['kurs'] ) ? array_map( 'intval', array_keys( $P['kurs'] ) ) : array();
			$all = get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_bereich' ), 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) );
			$cur = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d', $id ) ) );
			foreach ( $all as $k ) {
				if ( in_array( $k, $want, true ) && ! in_array( $k, $cur, true ) ) { mxk_grant( $id, $k, 'manuell' ); }
				if ( ! in_array( $k, $want, true ) && in_array( $k, $cur, true ) ) { mxk_revoke( $id, $k ); }
			}
			mxap_melde( $uid, 'Gespeichert.' );
		}
		wp_safe_redirect( $ziel ); exit;
	}
	if ( 'codes' === $akt && $id && function_exists( 'mxac_admin_speichern' ) && get_userdata( $id ) ) { // Aktivierungscodes nachtragen, entfernen, ausblenden (73-aktivierungscodes.php)
		mxap_melde( $uid, mxac_admin_speichern( $id, $P ) ); wp_safe_redirect( mxap_url( array( 'bereich' => 'codes', 'id' => $id ) ) ); exit;
	}
	if ( 'bestellneu' === $akt && function_exists( 'wc_create_order' ) ) {
		$vn = sanitize_text_field( $P['vn'] ?? '' ); $nn = sanitize_text_field( $P['nn'] ?? '' ); $em = sanitize_email( $P['em'] ?? '' );
		$zeilen = array();
		foreach ( array( 1, 2, 3 ) as $i ) { $pid = (int) ( $P[ 'p' . $i ] ?? 0 ); $mg = max( 1, min( 50, (int) ( $P[ 'm' . $i ] ?? 1 ) ) ); if ( $pid && wc_get_product( $pid ) ) { $zeilen[] = array( $pid, $mg ); } }
		if ( ! is_email( $em ) || ! $zeilen || ( '' === $vn && '' === $nn ) ) { mxap_melde( $uid, 'Bitte Name, E-Mail und mindestens ein Produkt angeben. Es wurde nichts gespeichert.' ); wp_safe_redirect( mxap_url( array( 'bereich' => 'best', 'neu' => 1 ) ) ); exit; }
		$st = in_array( $P['status'] ?? '', array( 'completed', 'processing', 'on-hold' ), true ) ? $P['status'] : 'completed'; $mail = ! empty( $P['mail'] );
		$off = array( 'customer_completed_order', 'customer_processing_order', 'customer_on_hold_order', 'new_order', 'customer_invoice', 'customer_note', 'customer_new_account' ); $fx = array();
		if ( ! $mail ) { foreach ( $off as $e ) { $f = 'woocommerce_email_enabled_' . $e; add_filter( $f, '__return_false', 99 ); $fx[] = $f; } }
		$ku = get_user_by( 'email', $em ); $neukonto = false;
		if ( ! $ku && ! empty( $P['konto'] ) ) {
			$nid = function_exists( 'wc_create_new_customer' ) ? wc_create_new_customer( $em, '', wp_generate_password( 20 ) ) : 0;
			if ( $nid && ! is_wp_error( $nid ) ) { $ku = get_userdata( (int) $nid ); $neukonto = true; wp_update_user( array( 'ID' => (int) $nid, 'first_name' => $vn, 'last_name' => $nn, 'display_name' => trim( $vn . ' ' . $nn ) ) ); }
		}
		$o = wc_create_order( array( 'customer_id' => $ku ? $ku->ID : 0, 'created_via' => 'admin-app' ) );
		if ( is_wp_error( $o ) ) { mxap_melde( $uid, 'Die Bestellung konnte nicht angelegt werden.' ); wp_safe_redirect( mxap_url( array( 'bereich' => 'best' ) ) ); exit; }
		$o->set_billing_first_name( $vn ); $o->set_billing_last_name( $nn ); $o->set_billing_email( $em );
		foreach ( array( 'str' => 'address_1', 'plz' => 'postcode', 'ort' => 'city', 'land' => 'country' ) as $k => $f ) { $v = sanitize_text_field( $P[ $k ] ?? '' ); if ( '' !== $v ) { $o->{ 'set_billing_' . $f }( $v ); } }
		foreach ( $zeilen as $z ) { $o->add_product( wc_get_product( $z[0] ), $z[1] ); }
		$o->set_payment_method_title( 'Manuell nachgetragen' );
		$o->calculate_totals();
		$nt = sanitize_text_field( $P['notiz'] ?? '' );
		$o->add_order_note( 'Manuell nachgetragen über die Admin-App' . ( '' !== $nt ? ': ' . $nt : '.' ) );
		$o->update_meta_data( '_mxap_nachtrag', 1 );
		$o->set_status( $st ); $o->save();
		if ( function_exists( 'mxk_order_paid' ) ) { mxk_order_paid( $o ); }
		foreach ( $fx as $f ) { remove_filter( $f, '__return_false', 99 ); }
		$zg = array();
		if ( function_exists( 'mxk_t' ) && in_array( $st, array( 'completed', 'processing' ), true ) ) { global $wpdb; foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'zugang' ) . ' WHERE quelle=%s', 'order:' . $o->get_id() ) ) as $kid ) { $zg[] = get_the_title( (int) $kid ); } }
		$zt = in_array( $st, array( 'completed', 'processing' ), true ) ? ( $zg ? ' Eingetragen in: ' . implode( ', ', array_filter( $zg ) ) . '.' : ( $ku ? ' Dem Produkt ist kein Kurs oder Bereich zugeordnet, es wurde kein Zugang vergeben.' : ' Es gibt noch kein Konto mit dieser E-Mail, deshalb wurde noch kein Zugang vergeben.' ) ) : ' Der Zugang folgt, sobald die Bestellung bezahlt ist.';
		mxap_melde( $uid, 'Bestellung #' . $o->get_order_number() . ' für ' . trim( $vn . ' ' . $nn ) . ' nachgetragen.' . ( $neukonto ? ' Konto angelegt.' : '' ) . $zt . ' ' . ( $mail ? 'Eine E-Mail wurde gesendet.' : 'Es wurde keine E-Mail gesendet.' ) );
		wp_safe_redirect( mxap_url( array( 'bereich' => 'best', 'q' => $em ) ) ); exit;
	}
	if ( 'tppr' === $akt && function_exists( 'mxtp_admin_speichern' ) ) { $msg0 = mxtp_admin_speichern( $P ); $tk = sanitize_text_field( (string) ( $P['tpki'] ?? '' ) ); if ( '' !== $tk && function_exists( 'mxtp_recherche_lauf' ) ) { $msg0 = mxtp_recherche_lauf( $tk ); } mxap_melde( $uid, $msg0 ); wp_safe_redirect( mxap_url( array( 'bereich' => 'neuwort' ) ) ); exit; }
	if ( ( 'gfzu' === $akt || 'gfneu' === $akt ) && function_exists( 'mxgf_admin_speichern' ) ) {
		mxap_melde( $uid, mxgf_admin_speichern( $akt, $P ) ); wp_safe_redirect( mxap_url( array( 'bereich' => 'gefuehle' ) ) ); exit;
	}
	if ( in_array( $akt, array( 'chad', 'chplan', 'chzufall' ), true ) && function_exists( 'mxtg_admin_speichern' ) ) {
		mxap_melde( $uid, mxtg_admin_speichern( $P, $akt ) ); wp_safe_redirect( mxap_url( array( 'bereich' => 'challenge' ) ) ); exit;
	}
	if ( 'upd' === $akt && function_exists( 'mxc_upd_install' ) ) {
		list( $ok, $txt ) = mxc_upd_install(); mxap_melde( $uid, ( $ok ? '' : 'Achtung: ' ) . $txt );
		wp_safe_redirect( mxap_url() ); exit;
	}
	if ( 'frei' === $akt && $id && 'mx_freq' === get_post_type( $id ) ) {
		$ziel = mxap_url( array( 'bereich' => 'frei' ) );
		if ( 'ja' === ( $P['modus'] ?? '' ) ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) ); mxap_melde( $uid, 'Freigegeben.' ); }
		elseif ( 'nein' === ( $P['modus'] ?? '' ) ) { wp_trash_post( $id ); mxap_melde( $uid, 'Abgelehnt (liegt im Papierkorb und lässt sich dort wiederherstellen).' ); }
		wp_safe_redirect( $ziel ); exit;
	}
	wp_safe_redirect( $ziel ); exit;
}, 30 );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxap_css() {
	return '<style>.mxap,.mxap *{color:#14112b}.mxap .mxk-card{background:#f5f3fb}.mxap a.mxap-z{display:inline-block;margin:0 0 10px;font-weight:700;color:#5b34d1!important}.mxap-meld{background:#e7f6ec;border:1px solid #9bd3ad;border-radius:14px;padding:12px 16px;margin:0 0 16px;font-weight:700}'
		. '.mxap-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:0 0 18px}.mxap-k{display:block;padding:16px;border-radius:16px;background:#fff;border:1px solid #e4e0f2;text-decoration:none!important;box-shadow:0 3px 12px rgba(30,20,80,.06)}.mxap-k b{display:block;font-size:1.05rem}.mxap-k small{display:block;margin-top:4px;color:#4d4a63}'
		. '.mxap-b{display:inline-block;margin-left:8px;padding:2px 10px;border-radius:99px;font-size:.8rem;font-weight:800;color:#fff!important;background:#b8302f}.mxap-b.n{background:#1a7f37}'
		. '.mxap-opt{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}.mxap-opt label{cursor:pointer}.mxap-opt input{position:absolute;opacity:0;pointer-events:none}.mxap-opt span{display:inline-block;padding:10px 16px;border-radius:12px;border:2px solid #d6d0ee;background:#fff;font-weight:700}.mxap-opt input:checked+span{background:#6a3df0;border-color:#6a3df0;color:#fff!important}'
		. '.mxap textarea,.mxap input[type=text],.mxap input[type=email]{width:100%;padding:10px;border-radius:10px;border:1px solid #c9c2e6;background:#fff;font-size:16px}.mxap-f{border-top:1px solid #e4e0f2;padding:14px 0}.mxap-btn{box-sizing:border-box;max-width:100%;display:inline-block;margin:6px 8px 0 0;padding:13px 20px;border:0;border-radius:12px;font-weight:800;font-size:16px;cursor:pointer;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important}.mxap-btn.zw{background:#fff;border:2px solid #6a3df0;color:#4b2fd0!important}.mxap-btn.rot{background:#b8302f}'
		. '.mxap-k.on{border-color:#7c4dff;background:#f0eaff;box-shadow:0 0 0 2px #7c4dff inset}#mxap-panel{margin:0 0 18px;transition:opacity .15s}.mxap-g{grid-template-columns:repeat(2,1fr)!important}.mxap-gk{text-align:left;border:2px solid var(--c)!important;background:var(--bg)!important;box-shadow:none!important;padding:14px!important}.mxap-gk i{display:block;font-style:normal;font-size:26px;line-height:1;margin:0 0 6px}.mxap-gk b{color:var(--c)!important;font-size:1rem!important}.mxap-gk small{font-size:.8rem!important;line-height:1.3}.mxap-gk.on{background:var(--c)!important}.mxap-gk.on b,.mxap-gk.on small,.mxap-gk.on i{color:#fff!important}.mxap-gk .mxap-b{margin-left:6px}.mxap-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}.mxap-tabs a{padding:9px 14px;border-radius:99px;border:2px solid var(--c);font-weight:700;text-decoration:none!important;background:#fff;font-size:.9rem}.mxap-tabs a.on{background:var(--c);color:#fff!important}.mxap-tabs a.on .mxap-b{background:#fff;color:var(--c)!important}.mxap-upd .mxap-btn{padding:11px 18px}.mxap-ul{margin:10px 0 0}.mxap-ul summary{cursor:pointer;font-weight:700;font-size:.9rem}</style>';
}
function mxap_form_kopf( $akt, $id, $n ) { return '<form method="post" class="mxap-form"><input type="hidden" name="mxap_fe" value="1"><input type="hidden" name="akt" value="' . esc_attr( $akt ) . '"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( $n ) . '">'; }
function mxap_zaehl( $k ) { return function_exists( 'mxm_zaehler' ) ? mxm_zaehler( $k ) : null; }
function mxap_badge( $z ) { return null === $z ? '' : '<span class="mxap-b' . ( $z ? '' : ' n' ) . '">' . ( $z ? (int) $z . ' offen' : 'alles erledigt' ) . '</span>'; }
// $teil: '' = alles (eigene Admin-Seite); 'kacheln' = nur die vier Bereichs-Kacheln; 'karte' = Update-Karte und Inhalt ohne die Kacheln.
// In Konto & Einstellungen stehen die Kacheln links im Reiter Admin und der Inhalt öffnet rechts als Karte.
function mxap_html( $uid, $teil = '' ) {
	$n = wp_create_nonce( 'mxap' ); $b = isset( $_GET['bereich'] ) ? sanitize_key( wp_unslash( $_GET['bereich'] ) ) : ''; $id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
	$h = mxap_css() . '<div class="mxap">'; $m = mxap_n( $uid ); if ( $m ) { $h .= '<div class="mxap-meld">' . esc_html( $m ) . '</div>'; }
	$inh = '';
	if ( 'flux' === $b ) { $inh .= $id ? mxap_flux_detail( $id, $n ) : mxap_flux_liste(); }
	elseif ( 'woche' === $b ) { $inh .= mxap_woche( $n ); }
	elseif ( 'support' === $b ) { $inh .= $id ? mxap_support_detail( $id, $n ) : mxap_support_liste(); }
	elseif ( 'meldung' === $b && function_exists( 'mxmd_admin_liste' ) ) { $inh .= $id ? mxmd_admin_detail( $id, $n ) : mxmd_admin_liste(); }
	elseif ( 'privat' === $b && function_exists( 'mxpv_html' ) ) { $inh .= mxpv_html( $n ); }
	elseif ( 'wissen' === $b ) { $inh .= '<div class="mxk-card"><h3>Wissens-Assistent</h3><p class="mxk-small" style="margin:0">Fragen an euer Wissen aus Blog und Videos, in eurem Stil.</p><p class="mxk-small" style="margin:8px 0 0">Euer Blog: ' . ( function_exists( 'mxw_blog_status' ) ? mxw_blog_status() : '' ) . '<br>Jonathans Blog: ' . ( function_exists( 'mxw_ext_status' ) ? mxw_ext_status() : '' ) . '</p></div>' . mxw_chat_html(); }
	elseif ( 'empfehlung' === $b && function_exists( 'mxem_admin_html' ) ) { $inh .= mxem_admin_html(); }
	elseif ( 'neuwort' === $b && function_exists( 'mxtp_admin_html' ) ) { $inh .= mxtp_admin_html( $n ); }
	elseif ( 'gefuehle' === $b && function_exists( 'mxgf_admin_html' ) ) { $inh .= mxgf_admin_html( $n ); }
	elseif ( 'challenge' === $b && function_exists( 'mxtg_admin_html' ) ) { $inh .= mxtg_admin_html( $n ); }
	elseif ( 'kosten' === $b && function_exists( 'mxp_kosten_html' ) ) { $inh .= mxp_css() . mxp_kosten_html() . ( function_exists( 'mxlz_html' ) ? mxlz_html() : '' ); }
	elseif ( 'zeit' === $b && function_exists( 'mxgp_admin_html' ) ) { $inh .= ( function_exists( 'mxp_css' ) ? mxp_css() : '' ) . mxgp_admin_html(); }
	elseif ( 'zeitk' === $b && function_exists( 'mxgp_kunden_html' ) ) { $inh .= ( function_exists( 'mxp_css' ) ? mxp_css() : '' ) . mxgp_kunden_html(); }
	elseif ( 'stat' === $b ) { $inh .= mxap_stat(); }
	elseif ( 'statmp' === $b && function_exists( 'mxcs_mentor_html' ) ) { $inh .= mxap_stat_mp(); }
	elseif ( 'analyse' === $b && function_exists( 'mxan_karte_html' ) ) { $inh .= mxan_karte_html( mxap_url( array( 'bereich' => 'analyse' ) ) ); }
	elseif ( 'best' === $b ) { $inh .= mxap_bestell(); }
	elseif ( 'zug' === $b ) { $inh .= $id ? mxap_zug_detail( $id, $n ) : mxap_zug_suche( $n ); }
	elseif ( 'codes' === $b && function_exists( 'mxac_admin_kunde' ) ) { $inh .= $id ? mxac_admin_kunde( $id, $n ) : mxac_admin_suche(); }
	elseif ( 'yt' === $b ) { $inh .= $id ? mxap_yt_detail( $id, $n ) : mxap_yt( $n ); }
		$upd = '';
		if ( function_exists( 'mxc_upd_latest' ) ) {
			$li = mxc_upd_latest(); $neu = ! empty( $li['version'] ) && version_compare( $li['version'], MXC_VERSION, '>' );
			$upd = '<div class="mxk-card mxap-upd"><p style="margin:0 0 8px"><b>Matrixxer Core ' . esc_html( MXC_VERSION ) . '</b>' . ( $neu ? ' <span class="mxap-b">Neue Version ' . esc_html( $li['version'] ) . '</span>' : ' <span class="mxap-b n">aktuell</span>' ) . '</p>'
				. mxap_form_kopf( 'upd', 0, $n ) . '<button type="submit" class="mxap-btn" style="margin:0">' . ( $neu ? 'Jetzt aktualisieren' : 'Nach Updates suchen' ) . '</button></form><details class="mxap-ul"><summary>Mein Update-Link</summary><p class="mxk-small" style="margin:8px 0 0">Nur für dich, nicht weitergeben:<br><input type="text" readonly value="' . esc_attr( mxap_upd_link() ) . '" onclick="this.select()" style="width:100%;box-sizing:border-box;font-size:13px;padding:8px;border:1px solid #d9d2f2;border-radius:10px"></p></details></div>';
		}
	// Vier Bereiche statt acht Kacheln; die einzelnen Seiten sind Reiter im jeweiligen Bereich
	$tn = array( 'flux' => 'FLUX-Fragen', 'woche' => 'Wochenfragen', 'support' => 'Support', 'neuwort' => 'Neue Wörter', 'meldung' => 'Meldungen', 'privat' => 'Privatsphäre', 'yt' => 'YouTube', 'empfehlung' => 'Produkte', 'gefuehle' => 'Gefühle', 'challenge' => 'Challenges', 'stat' => 'Statistik', 'statmp' => 'Mentor Portal', 'kosten' => 'KI-Kosten', 'zeit' => 'Gesprächszeit', 'zeitk' => 'Gesprächszeit', 'best' => 'Bestellungen', 'zug' => 'Zugänge', 'codes' => 'Codes' );
	$da = array( 'flux' => true, 'woche' => true, 'support' => true, 'neuwort' => function_exists( 'mxtp_admin_html' ), 'meldung' => function_exists( 'mxmd_admin_liste' ), 'privat' => function_exists( 'mxpv_html' ), 'yt' => function_exists( 'mxyb_open_count' ), 'empfehlung' => function_exists( 'mxem_admin_html' ), 'gefuehle' => function_exists( 'mxgf_admin_html' ), 'challenge' => function_exists( 'mxtg_admin_html' ), 'stat' => function_exists( 'mxcs_daten' ), 'statmp' => function_exists( 'mxcs_mentor_html' ),
		'kosten' => function_exists( 'mxp_kosten_html' ), 'zeit' => function_exists( 'mxgp_admin_html' ), 'zeitk' => function_exists( 'mxgp_kunden_html' ), 'best' => function_exists( 'wc_get_orders' ), 'zug' => function_exists( 'mxk_grant' ), 'codes' => function_exists( 'mxac_admin_kunde' ) );
	$bz = array( 'flux' => 'flux', 'woche' => 'woche', 'support' => 'support', 'neuwort' => 'neuwort', 'meldung' => 'meldung', 'yt' => 'ytblog' );
	$gr = array(
		array( '📬', 'Posteingang', 'FLUX, Wochenfragen, Support, Meldungen, Privatsphäre, neue Wörter', array( 'flux', 'woche', 'support', 'meldung', 'privat', 'neuwort' ), '#b5543f', '#fbf1ee' ),
		array( '📝', 'Inhalte', 'YouTube-Beiträge, Produkte, Gefühle, Challenges', array( 'yt', 'empfehlung', 'gefuehle', 'challenge' ), '#2f7f7a', '#eef7f6' ),
		array( '📊', 'Zahlen', 'Statistik, Mentor Portal und KI-Kosten', array( 'stat', 'statmp', 'kosten', 'zeit' ), '#3f6fb5', '#eef3fa' ),
		array( '🔑', 'Kunden', 'Bestellungen, Zugänge, Codes und Gesprächszeit', array( 'best', 'zug', 'codes', 'zeitk' ), '#9a7414', '#fbf6e8' ),
	);
	$kg = ''; $tabs = ''; $cur = '';
	foreach ( $gr as $g ) {
		$li = array_values( array_filter( $g[3], function ( $k ) use ( $da ) { return ! empty( $da[ $k ] ); } ) );
		if ( ! $li ) { continue; }
		$sum = 0; foreach ( $li as $k ) { if ( isset( $bz[ $k ] ) ) { $sum += (int) mxap_zaehl( $bz[ $k ] ); } elseif ( 'privat' === $k && function_exists( 'mxpv_zahl' ) ) { $sum += (int) mxpv_zahl(); } }
		$on = in_array( $b, $li, true );
		$kg .= '<a class="mxap-k mxap-gk' . ( $on ? ' on' : '' ) . '"' . ( 'kacheln' === $teil ? ' data-fest="1"' : '' ) . ' style="--c:' . $g[4] . ';--bg:' . $g[5] . '" data-b="' . esc_attr( $li[0] ) . '" data-g="' . esc_attr( implode( ' ', $li ) ) . '" href="' . esc_url( mxap_url( array( 'bereich' => $li[0] ) ) ) . '"><i>' . $g[0] . '</i><b>' . esc_html( $g[1] ) . ( $sum ? '<span class="mxap-b">' . $sum . '</span>' : '' ) . '</b><small>' . esc_html( $g[2] ) . '</small></a>';
		if ( $on && count( $li ) > 1 ) {
			$tabs = '<div class="mxap-tabs" style="--c:' . $g[4] . '">';
			foreach ( $li as $k ) { $z = isset( $bz[ $k ] ) ? (int) mxap_zaehl( $bz[ $k ] ) : ( 'privat' === $k && function_exists( 'mxpv_zahl' ) ? (int) mxpv_zahl() : 0 ); $tabs .= '<a href="' . esc_url( mxap_url( array( 'bereich' => $k ) ) ) . '"' . ( $k === $b ? ' class="on"' : '' ) . '>' . esc_html( $tn[ $k ] ) . ( $z ? ' <span class="mxap-b">' . $z . '</span>' : '' ) . '</a>'; }
			$tabs .= '</div>';
		}
	}
	if ( 'kacheln' === $teil ) { return mxap_css() . '<div class="mxap"><div class="mxap-g" style="margin:0">' . $kg . '</div></div>'; }
	$h .= $upd . ( 'karte' === $teil ? '' : '<div class="mxap-g">' . $kg . '</div>' );
	$h .= '<div id="mxap-panel">' . $tabs . ( $b && $id ? '<a class="mxap-z" data-b="' . esc_attr( $b ) . '" href="' . esc_url( mxap_url( array( 'bereich' => $b ) ) ) . '">&larr; Zurück zur Liste</a>' : '' ) . $inh . '</div>';
	$h .= '<script>(function(){var P=document.getElementById("mxap-panel");if(!P)return;function ex(){P.querySelectorAll("script").forEach(function(o){var n=document.createElement("script");for(var i=0;i<o.attributes.length;i++){n.setAttribute(o.attributes[i].name,o.attributes[i].value)}n.text=o.text;o.parentNode.replaceChild(n,o)})}function mark(b){document.querySelectorAll(".mxap-k[data-b]").forEach(function(t){t.classList.toggle("on",(" "+(t.getAttribute("data-g")||t.getAttribute("data-b"))+" ").indexOf(" "+b+" ")>-1)})}function laden(u,b,zu){if(!window.fetch||!window.DOMParser){location.href=u;return}P.innerHTML="<div class=\"mxk-card\"><p style=\"margin:0\">Lädt …</p></div>";fetch(u,{credentials:"same-origin"}).then(function(r){return r.text()}).then(function(t){var d=new DOMParser().parseFromString(t,"text/html"),q=d.getElementById("mxap-panel");if(!q){location.href=u;return}P.innerHTML=q.innerHTML;P.style.opacity="";ex();mark(b);try{history.replaceState(null,"",u)}catch(e){}if(zu!==false)P.scrollIntoView({behavior:"smooth",block:"start"})}).catch(function(){location.href=u})}document.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("a[href]"):null;if(!a)return;var k=a.classList.contains("mxap-k")&&a.getAttribute("data-b");var inP=P.contains(a);if(!k&&!inP)return;var u=a.getAttribute("href");if(u.indexOf("bereich=")<0)return;var m=u.match(/bereich=(\w+)/),b=m?m[1]:"";if(a.classList.contains("mxap-k")&&a.classList.contains("on")&&!a.hasAttribute("data-fest")&&!/[?&]id=/.test(u)){e.preventDefault();P.innerHTML="";mark("");try{history.replaceState(null,"",u.replace(/([?&])bereich=\\w+&?/,"$1").replace(/[?&]$/,""))}catch(x){}return}e.preventDefault();laden(u,b)})})();</script>';
	return $h . '</div>';
}
function mxap_yt( $n ) {
	$q = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'draft', 'pending' ), 'numberposts' => 30, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => 'mxyb_neu', 'meta_value' => '1' ) );
	$h = '<div class="mxk-card"><h3>YouTube-Beiträge</h3><p class="mxk-small" style="margin:0">Neue Entwürfe aus Videos (deutsch und englisch). Beitrag antippen, lesen und veröffentlichen.</p></div>';
	if ( ! $q ) { return $h . '<p><b style="color:#1a7f37">Alles erledigt.</b> Es wartet kein neuer Beitrag auf Prüfung.</p>'; }
	foreach ( $q as $p ) {
		$en = (bool) get_post_meta( $p->ID, '_mxtr_source', true );
		$h .= '<div class="mxap-f"><b>' . ( $en ? 'EN' : 'DE' ) . ' · ' . esc_html( $p->post_title ?: '(ohne Titel)' ) . '</b><br>'
			. '<a class="mxap-btn" href="' . esc_url( mxap_url( array( 'bereich' => 'yt', 'id' => $p->ID ) ) ) . '">Lesen und veröffentlichen</a> '
			. mxap_form_kopf( 'yt', $p->ID, $n ) . '<button type="submit" class="mxap-btn">Als erledigt markieren</button></form></div>';
	}
	return $h;
}
function mxap_yt_detail( $id, $n ) {
	$p = get_post( $id );
	if ( ! $p || 'post' !== $p->post_type || '1' !== (string) get_post_meta( $id, 'mxyb_neu', true ) ) { return '<p>Nicht gefunden oder schon erledigt.</p>'; }
	$en = (bool) get_post_meta( $id, '_mxtr_source', true );
	$kw = (string) get_post_meta( $id, 'rank_math_focus_keyword', true ); $rt = (string) get_post_meta( $id, 'rank_math_title', true ); $rd = (string) get_post_meta( $id, 'rank_math_description', true );
	$cats = wp_get_post_categories( $id, array( 'fields' => 'names' ) );
	$h = '<div class="mxk-card"><h3>' . ( $en ? 'EN' : 'DE' ) . ' · ' . esc_html( $p->post_title ) . '</h3><p class="mxk-small" style="margin:0">Status: ' . esc_html( 'pending' === $p->post_status ? 'Zur Prüfung' : 'Entwurf' ) . ' · Kategorie: ' . esc_html( $cats ? implode( ', ', $cats ) : '–' ) . '<br>Fokus-Keyword: <b>' . esc_html( $kw ?: '–' ) . '</b><br>SEO-Titel: ' . esc_html( $rt ?: '–' ) . '<br>Beschreibung: ' . esc_html( $rd ?: '–' ) . '</p></div>';
	$h .= '<div class="mxap-f" style="overflow:auto;-webkit-overflow-scrolling:touch;margin:12px 0;padding:14px 16px;border-radius:16px;background:#e2dccb;border:1px solid #c9b98a;color:#2a2110;-webkit-text-fill-color:#2a2110;line-height:1.55">' . wp_kses_post( wpautop( strip_shortcodes( $p->post_content ) ) ) . '</div><style>.mxap-f :is(p,li,span,h1,h2,h3,h4,strong,em,b,div){color:#2a2110!important;-webkit-text-fill-color:#2a2110!important}.mxap-f a{color:#7a5c10!important;-webkit-text-fill-color:#7a5c10!important}</style>';
	$h .= mxap_form_kopf( 'ytpub', $id, $n ) . '<button type="submit" class="mxap-btn" onclick="return confirm(\'Diesen Beitrag jetzt veröffentlichen?\');">Veröffentlichen</button></form> '
		. mxap_form_kopf( 'yt', $id, $n ) . '<button type="submit" class="mxap-btn">Nur als erledigt markieren</button></form>';
	return $h;
}
// Seit 1.825.0 ohne die großen Knöpfe: Bestellungen und Zugänge sind schon Reiter oben im Bereich Kunden
function mxap_kz_tabs( $akt ) { return ''; }
function mxap_bestell() {
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; $seite = isset( $_GET['seite'] ) ? max( 1, (int) $_GET['seite'] ) : 1; $pro = 30;
	$h = mxap_kz_tabs( 'best' ) . '<div class="mxk-card"><h3>Bestellungen</h3><p class="mxk-small" style="margin:0 0 8px">Suche nach Name, E-Mail oder Produkt. Ohne Suche siehst du die neuesten Bestellungen.</p><form method="get" action="' . esc_url( mxap_url() ) . '">';
	foreach ( $_GET as $k => $v ) { if ( ! in_array( $k, array( 'q', 'seite' ), true ) && is_scalar( $v ) ) { $h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( (string) $v ) . '">'; } }
	$h .= '<input type="text" name="q" value="' . esc_attr( $q ) . '" placeholder="Name, E-Mail oder Produkt" autocomplete="off"> <button type="submit" class="mxap-btn">Suchen</button></form></div>';
	if ( ! function_exists( 'wc_get_orders' ) ) { return $h . '<p>WooCommerce ist nicht aktiv.</p>'; }
	$prods = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'status' => 'publish', 'limit' => 400, 'orderby' => 'title', 'order' => 'ASC', 'return' => 'objects' ) ) : array();
	$opt = '<option value="">– Produkt wählen –</option>'; foreach ( $prods as $pr ) { $opt .= '<option value="' . (int) $pr->get_id() . '">' . esc_html( $pr->get_name() ) . '</option>'; }
	$h .= '<details class="mxk-card"' . ( isset( $_GET['neu'] ) ? ' open' : '' ) . ' style="padding:10px 14px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:40px">+ Bestellung nachtragen</summary><p class="mxk-small" style="margin:6px 0 10px">Für einen Kauf, der nicht im System steht. Die Bestellung wird angelegt wie eine normale. Die Kundin wird automatisch in den passenden Kurs oder Bereich eingetragen und Codes werden freigeschaltet.</p>'
		. mxap_form_kopf( 'bestellneu', 0, wp_create_nonce( 'mxap' ) )
		. '<p style="display:flex;gap:8px"><input type="text" name="vn" placeholder="Vorname" autocomplete="off" style="flex:1;min-width:0"><input type="text" name="nn" placeholder="Nachname" autocomplete="off" style="flex:1;min-width:0"></p><p><input type="email" name="em" placeholder="E-Mail" autocomplete="off" style="width:100%"></p>';
	foreach ( array( 1, 2, 3 ) as $i ) { $h .= '<p style="display:flex;gap:8px;align-items:center"><select name="p' . $i . '" style="flex:1;min-width:0">' . $opt . '</select><input type="number" name="m' . $i . '" value="1" min="1" max="50" style="width:72px;flex:none" aria-label="Menge"></p>'; }
	$h .= '<p><select name="status" style="width:100%"><option value="completed">Bezahlt (Zugang und Code sofort)</option><option value="processing">Bezahlt, noch zu bearbeiten</option><option value="on-hold">Wartet auf Zahlung</option></select></p>'
		. '<p><input type="text" name="notiz" placeholder="Notiz (freiwillig)" style="width:100%"></p>'
		. '<details style="margin:0 0 10px"><summary style="cursor:pointer">Adresse (freiwillig)</summary><p><input type="text" name="str" placeholder="Straße und Nr." style="width:100%"></p><p><input type="text" name="plz" placeholder="PLZ" style="width:90px"> <input type="text" name="ort" placeholder="Ort"> <input type="text" name="land" placeholder="Land (z. B. DE)" style="width:110px"></p></details>'
		. '<p><label style="display:flex;gap:10px;align-items:center"><input type="checkbox" name="konto" value="1" checked style="width:22px;height:22px;position:static;opacity:1"> Konto anlegen, falls es noch keins gibt (nötig für den Zugang)</label></p>'
		. '<p><label style="display:flex;gap:10px;align-items:center"><input type="checkbox" name="mail" value="1" style="width:22px;height:22px;position:static;opacity:1"> Kundin per E-Mail benachrichtigen</label></p>'
		. '<p><button type="submit" class="mxap-btn" onclick="return confirm(\'Diese Bestellung jetzt anlegen?\');">Bestellung anlegen</button></p></form></details>';
	$arg = array( 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ), 'limit' => $pro + 1, 'paged' => $seite, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects' );
	if ( '' !== $q ) {
		$ids = function_exists( 'wc_order_search' ) ? array_map( 'intval', (array) wc_order_search( $q ) ) : array();
		if ( is_email( $q ) ) { $ids = array_unique( array_merge( $ids, array_map( 'intval', (array) wc_get_orders( array( 'billing_email' => $q, 'limit' => 200, 'return' => 'ids', 'status' => $arg['status'] ) ) ) ) ); }
		if ( ! $ids ) { return $h . '<p><b>Keine Bestellung gefunden.</b> Versuch es mit einem Teil des Namens oder nur mit der E-Mail-Adresse.</p>'; }
		$arg['post__in'] = $ids;
	}
	$o = wc_get_orders( $arg );
	if ( ! $o ) { return $h . '<p><b>Keine Bestellung gefunden.</b>' . ( '' !== $q ? ' Versuch es mit einem Teil des Namens oder nur mit der E-Mail-Adresse.' : '' ) . '</p>'; }
	$mehr = count( $o ) > $pro; $o = array_slice( $o, 0, $pro );
	$h .= '<details class="mxk-card"' . ( '' !== $q || $seite > 1 ? ' open' : '' ) . ' style="padding:10px 14px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:40px">' . ( '' !== $q ? 'Gefundene Bestellungen' : 'Letzte Bestellungen' ) . ' (zum Ausklappen)</summary><div style="margin-top:8px">';
	foreach ( $o as $b ) {
		if ( ! is_object( $b ) || ! method_exists( $b, 'get_items' ) ) { continue; }
		$name = trim( $b->get_billing_first_name() . ' ' . $b->get_billing_last_name() ); if ( '' === $name ) { $name = '(ohne Name)'; }
		$prod = array(); foreach ( $b->get_items() as $it ) { $prod[] = ( (int) $it->get_quantity() > 1 ? (int) $it->get_quantity() . ' × ' : '' ) . $it->get_name(); }
		$d = $b->get_date_created(); $st = wc_get_order_status_name( $b->get_status() );
		$h .= '<div class="mxap-f"><b>' . esc_html( $name ) . '</b> <span class="mxk-small">· ' . esc_html( $d ? $d->date_i18n( 'j. M Y, H:i' ) : '' ) . '</span><br><span class="mxk-small">' . esc_html( $b->get_billing_email() ) . '</span>'
			. '<p style="margin:6px 0 4px">' . ( $prod ? esc_html( implode( ', ', $prod ) ) : '<i>(keine Produkte)</i>' ) . '</p>'
			. '<span class="mxk-small">Bestellung #' . esc_html( $b->get_order_number() ) . ' · ' . esc_html( $st ) . ' · ' . wp_kses( $b->get_formatted_order_total(), array( 'span' => array( 'class' => true ), 'bdi' => array() ) ) . '</span></div>';
	}
	if ( $mehr ) { $h .= '<p><a class="mxap-btn" data-b="best" href="' . esc_url( mxap_url( array( 'bereich' => 'best', 'q' => $q, 'seite' => $seite + 1 ) ) ) . '">Weitere anzeigen</a></p>'; }
	if ( $seite > 1 ) { $h .= '<p><a class="mxap-btn" data-b="best" href="' . esc_url( mxap_url( array( 'bereich' => 'best', 'q' => $q, 'seite' => $seite - 1 ) ) ) . '">Zurück</a></p>'; }
	return $h . '</div></details>';
}
function mxap_zug_suche( $n ) {
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$h = mxap_kz_tabs( 'zug' ) . '<div class="mxk-card"><h3>Kurszugänge</h3><p class="mxk-small" style="margin:0 0 8px">E-Mail-Adresse, Name oder Benutzername eingeben.</p>'
		. '<form method="get" action="' . esc_url( mxap_url() ) . '">';
	foreach ( $_GET as $k => $v ) { if ( 'q' !== $k && is_scalar( $v ) ) { $h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( (string) $v ) . '">'; } }
	$h .= '<input type="text" name="q" value="' . esc_attr( $q ) . '" placeholder="E-Mail oder Name" autocomplete="off"> <button type="submit" class="mxap-btn">Suchen</button></form></div>';
	if ( '' === $q ) { return $h; }
	$users = get_users( array( 'search' => '*' . $q . '*', 'search_columns' => array( 'user_login', 'user_email', 'user_nicename', 'display_name' ), 'number' => 12, 'orderby' => 'registered', 'order' => 'DESC' ) );
	if ( ! $users ) {
		$h .= '<p><b>Kein Konto gefunden.</b></p>';
		if ( is_email( $q ) && function_exists( 'wc_get_orders' ) ) {
			$o = wc_get_orders( array( 'billing_email' => $q, 'limit' => 5 ) );
			if ( $o ) { $h .= '<p>Es gibt aber ' . count( $o ) . ' Bestellung(en) mit dieser E-Mail, nur kein Konto dazu. Bitte unter Benutzer nach einer anderen E-Mail-Adresse der Person suchen.</p>'; }
		}
		return $h;
	}
	foreach ( $users as $u ) {
		$h .= '<a class="mxap-k" style="margin:0 0 10px" href="' . esc_url( mxap_url( array( 'bereich' => 'zug', 'id' => $u->ID, 'q' => $q ) ) ) . '"><b>' . esc_html( $u->display_name ) . '</b><small>' . esc_html( $u->user_email ) . '</small></a>';
	}
	return $h;
}
function mxap_zug_detail( $uid, $n ) {
	global $wpdb;
	$u = get_userdata( $uid ); if ( ! $u ) { return '<p>Nicht gefunden.</p>'; }
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$has = array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d', $uid ) ) ) );
	$h = '<div class="mxk-card"><h3>' . esc_html( $u->display_name ) . '</h3><p class="mxk-small" style="margin:0">' . esc_html( $u->user_email ) . ( user_can( $u, 'manage_options' ) ? '<br><b>Administrator: sieht automatisch alle Kurse.</b>' : '' ) . '</p></div>';
	if ( function_exists( 'mxcs_ruhepol_person' ) ) { // Ruhepol: nur der Stand, keine Antworten; bleibt auch nach einer Rückgabe sichtbar
		$h .= '<div class="mxk-card"><h3>Ruhepol</h3>';
		foreach ( mxcs_ruhepol_person( $uid ) as $rk => $rv ) { $h .= '<p class="mxk-small" style="margin:0 0 4px"><b>' . esc_html( $rk ) . ':</b> ' . esc_html( $rv ) . '</p>'; }
		$h .= '</div>';
	}
	$h .= mxap_form_kopf( 'zug', $uid, $n ) . '<input type="hidden" name="modus" value="speichern">';
	foreach ( get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_bereich' ), 'numberposts' => -1, 'post_status' => 'any', 'orderby' => 'title', 'order' => 'ASC' ) ) as $k ) {
		$h .= '<label class="mxap-f" style="display:flex;gap:10px;align-items:center;cursor:pointer"><input type="checkbox" name="kurs[' . (int) $k->ID . ']" value="1"' . checked( isset( $has[ $k->ID ] ), true, false ) . ' style="width:22px;height:22px;position:static;opacity:1"><span>' . esc_html( $k->post_title ) . ( 'mx_bereich' === $k->post_type ? ' <small>(Bereich)</small>' : '' ) . '</span></label>';
	}
	$h .= '<p><button type="submit" class="mxap-btn">Speichern</button></p></form>';
	if ( function_exists( 'wc_get_orders' ) ) {
		$orders = wc_get_orders( array( 'billing_email' => $u->user_email, 'limit' => 8, 'orderby' => 'date', 'order' => 'DESC' ) );
		$h .= '<div class="mxk-card"><h3>Letzte Bestellungen</h3>';
		if ( ! $orders ) { $h .= '<p class="mxk-small" style="margin:0">Keine Bestellung mit dieser E-Mail-Adresse. Falls die Person mit einer anderen Adresse gekauft hat, dort suchen.</p>'; }
		foreach ( $orders as $o ) {
			if ( ! $o instanceof WC_Order ) { continue; }
			$names = array(); foreach ( $o->get_items() as $it ) { $names[] = $it->get_name(); }
			$h .= '<p class="mxk-small" style="margin:0 0 8px"><b>#' . (int) $o->get_id() . '</b> · ' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . ' · ' . esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'd.m.Y' ) : '' ) . '<br>' . esc_html( implode( ', ', $names ) ) . '</p>';
		}
		$h .= '</div>' . mxap_form_kopf( 'zug', $uid, $n ) . '<input type="hidden" name="modus" value="bestellungen"><button type="submit" class="mxap-btn">Bezahlte Bestellungen neu prüfen und Zugang freischalten</button></form>';
	}
	return $h . '<p><a class="mxap-z" href="' . esc_url( mxap_url( array( 'bereich' => 'zug', 'q' => $q ) ) ) . '">&larr; Zurück zur Suche</a></p>';
}
function mxap_kacheln( $liste ) {
	$h = '<div class="mxap-g">';
	foreach ( $liste as $k ) { $h .= '<div class="mxap-k" style="cursor:default"><b style="font-size:1.7rem">' . esc_html( (string) $k[0] ) . '</b><small>' . esc_html( $k[1] ) . '</small></div>'; }
	return $h . '</div>';
}
function mxap_tabelle( $kopf, $zeilen ) {
	$h = '<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.95rem"><thead><tr>';
	foreach ( $kopf as $c ) { $h .= '<th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e4e0f2">' . esc_html( $c ) . '</th>'; }
	$h .= '</tr></thead><tbody>';
	foreach ( $zeilen as $z ) { $h .= '<tr>'; foreach ( $z as $c ) { $h .= '<td style="padding:6px 8px;border-bottom:1px solid #eee9f8">' . esc_html( (string) $c ) . '</td>'; } $h .= '</tr>'; }
	return $h . '</tbody></table></div>';
}
function mxap_stat() {
	return mxcs_html( mxcs_daten_cache( ! empty( $_GET['neu'] ) ), mxap_url( array( 'bereich' => 'stat', 'neu' => 1 ) ) );
}
function mxap_stat_mp() {
	return mxcs_mentor_html( mxcs_daten_cache( ! empty( $_GET['neu'] ) ), mxap_url( array( 'bereich' => 'statmp', 'neu' => 1 ) ) );
}
function mxap_flux_liste() {
	$q = get_posts( array( 'post_type' => 'mx_flux_frage', 'post_status' => 'any', 'numberposts' => 80, 'orderby' => 'date', 'order' => 'DESC' ) );
	$o = array(); $f = array();
	foreach ( $q as $p ) { if ( ! get_post_meta( $p->ID, '_mxff_qs', true ) ) { continue; } if ( get_post_meta( $p->ID, '_mxff_sent', true ) ) { $f[] = $p; } else { $o[] = $p; } }
	$h = '<div class="mxk-card"><h3>20 Fragen an FLUX</h3><p class="mxk-small" style="margin:0">Offen: ' . count( $o ) . '</p></div>';
	$lg = function_exists( 'mxcb_fq_log' ) ? array_reverse( (array) get_option( 'mxcb_fq_log', array() ) ) : array();
	if ( $lg ) { $li = ''; foreach ( array_slice( $lg, 0, 12 ) as $e ) { $li .= '<p class="mxk-small" style="margin:4px 0">' . esc_html( ( $e['t'] ?? '' ) . ' · ' . ( $e['w'] ?? '' ) . ( ! empty( $e['q'] ) ? ' · „' . $e['q'] . '“' : '' ) ) . '</p>'; } $h .= '<details class="mxk-card"><summary style="cursor:pointer;font-weight:700">Letzte Sendeversuche</summary><div style="margin-top:8px">' . $li . '</div></details>'; }
	$hf = '';
	foreach ( array_merge( $o, $f ) as $p ) {
		$sent = get_post_meta( $p->ID, '_mxff_sent', true ); $name = (string) get_post_meta( $p->ID, '_mxff_name', true ); $mail = (string) get_post_meta( $p->ID, '_mxff_reply', true );
		$z = '<a class="mxap-k" style="margin:0 0 10px" href="' . esc_url( mxap_url( array( 'bereich' => 'flux', 'id' => $p->ID ) ) ) . '"><b>' . esc_html( $name ?: $p->post_title ) . ' <span class="mxap-b' . ( $sent ? ' n' : '' ) . '">' . ( $sent ? 'beantwortet' : 'offen' ) . '</span></b><small>' . esc_html( $mail . ' · ' . get_the_date( 'j. F Y', $p ) ) . '</small></a>';
		if ( $sent ) { $hf .= $z; } else { $h .= $z; }
	}
	if ( $hf ) { $h .= '<details class="mxk-card"><summary style="cursor:pointer;font-weight:700">Vergangene (' . count( $f ) . ')</summary><div style="margin-top:12px">' . $hf . '</div></details>'; }
	return $h ?: '';
}
function mxap_flux_detail( $id, $n ) {
	$p = get_post( $id ); if ( ! $p || 'mx_flux_frage' !== $p->post_type ) { return '<p>Nicht gefunden.</p>'; }
	$qs = (array) get_post_meta( $id, '_mxff_qs', true ); $as = (array) get_post_meta( $id, '_mxff_as', true ); $ts = (array) get_post_meta( $id, '_mxff_ts', true ); $sent = get_post_meta( $id, '_mxff_sent', true );
	$mail = (string) get_post_meta( $id, '_mxff_reply', true ); if ( ! $mail ) { $mail = (string) get_post_meta( $id, '_mxff_email', true ); }
	$h = '<div class="mxk-card"><h3>' . esc_html( (string) get_post_meta( $id, '_mxff_name', true ) ?: $p->post_title ) . '</h3><p class="mxk-small" style="margin:0">' . esc_html( $mail ) . ( $sent ? ' · <b style="color:#1a7f37">Gesendet am ' . esc_html( $sent ) . '</b>' : '' ) . '</p></div>';
	if ( ! $qs ) { return $h . '<p>Der Kunde hat noch keine Fragen abgesendet.</p>'; }
	$h .= mxap_form_kopf( 'flux', $id, $n );
	foreach ( $qs as $i => $q ) {
		$h .= '<div class="mxk-card mxap-fq"><p><b>' . (int) $i . '. ' . esc_html( $q ) . '</b></p><div class="mxap-opt">';
		foreach ( mxap_antw() as $v => $l ) { $h .= '<label><input type="radio" name="a[' . (int) $i . ']" value="' . esc_attr( $v ) . '"' . checked( $as[ $i ] ?? '', $v, false ) . '><span>' . esc_html( $l ) . '</span></label>'; }
		$h .= '</div><details' . ( ! empty( $ts[ $i ] ) ? ' open' : '' ) . '><summary>Eigene Worte von FLUX (optional)</summary><textarea name="t[' . (int) $i . ']" rows="2" maxlength="800">' . esc_textarea( $ts[ $i ] ?? '' ) . '</textarea></details></div>';
	}
	$h .= '<div class="mxk-card"><p><label>E-Mail des Kunden<br><input type="email" name="email" value="' . esc_attr( $mail ) . '"></label></p><p><label>Persönliche Nachricht an den Kunden (optional)<br><textarea name="note" rows="3">' . esc_textarea( (string) get_post_meta( $id, '_mxff_note', true ) ) . '</textarea></label></p>'
		. '<button class="mxap-btn zw" name="modus" value="speichern">Nur speichern</button><button class="mxap-btn zw" name="modus" value="test">✉ Testmail nur an mich</button><button class="mxap-btn" name="modus" value="senden" onclick="return confirm(\'Antworten jetzt an den Kunden senden? Es müssen alle Fragen beantwortet sein.\')">Speichern und an Kunden senden</button></div></form>';
	return $h;
}
function mxap_woche( $n ) {
	$q = get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'numberposts' => 40, 'orderby' => 'date', 'order' => 'DESC' ) );
	$o = array(); $f = array(); foreach ( $q as $p ) { if ( function_exists( 'mxcb_fq_beantwortet' ) && mxcb_fq_beantwortet( $p->ID ) ) { $f[] = $p; } else { $o[] = $p; } }
	$h = ( function_exists( 'mxfi_admin_html' ) ? mxfi_admin_html( $n ) : '' ) . '<div class="mxk-card"><h3>Wochenfragen an FLUX (BaseCamp)</h3><p class="mxk-small" style="margin:0">Offen: ' . count( $o ) . '</p></div>';
	$hf = '';
	foreach ( array_merge( $o, $f ) as $p ) {
		$a = (string) get_post_meta( $p->ID, 'mxcb_fq_a', true ); $t = (string) get_post_meta( $p->ID, 'mxcb_fq_t', true ); $fertig = in_array( $p, $f, true );
		$c = '<div class="mxk-card" id="mxap-w' . (int) $p->ID . '"><p class="mxk-small">' . esc_html( 'Gestellt am ' . get_the_date( 'j. F Y', $p ) ) . ' <span class="mxap-b' . ( $fertig ? ' n' : '' ) . '">' . ( $fertig ? 'beantwortet' : 'offen' ) . '</span></p>' . mxap_person_html( $p ) . '<p><b>' . esc_html( $p->post_title ) . '</b></p>'
			. mxap_form_kopf( 'woche', $p->ID, $n ) . '<div class="mxap-opt">';
		foreach ( mxap_antw() as $v => $l ) { $c .= '<label><input type="radio" name="a" value="' . esc_attr( $v ) . '"' . checked( $a, $v, false ) . '><span>' . esc_html( $l ) . '</span></label>'; }
		$c .= '</div><textarea name="t" rows="2" maxlength="1000" placeholder="Eigene Worte (optional)">' . esc_textarea( $t ) . '</textarea><p class="mxk-small"><label><input type="checkbox" name="hide" value="1"' . checked( (bool) get_post_meta( $p->ID, 'mxcb_fq_hide', true ), true, false ) . '> Nicht öffentlich anzeigen</label></p><button class="mxap-btn">Speichern</button></form>'
			. mxap_form_kopf( 'woche_del', $p->ID, $n ) . '<button class="mxap-btn zw" style="color:#b42318" onclick="return confirm(\'Diese Frage endgültig löschen? Sie verschwindet auch bei dem Mitglied und lässt sich nicht wiederherstellen.\')">🗑 Frage löschen</button></form></div>';
		if ( $fertig ) { $hf .= $c; } else { $h .= $c; }
	}
	if ( $hf ) { $h .= '<details class="mxk-card" style="background:#e8f6ee;border:1px solid #a8dfc2"><summary style="cursor:pointer;font-weight:700;color:#17652f">✅ Vergangene (' . count( $f ) . ')</summary><div style="margin-top:12px">' . $hf . '</div></details>'; }
	return $h;
}
function mxap_support_tabs( $akt ) {
	$ni = function_exists( 'mxid_anzahl' ) ? mxid_anzahl() : 0; $nm = (int) mxap_zaehl( 'support' );
	$t = function ( $k, $txt, $n ) use ( $akt ) { $on = $akt === $k; return '<a href="' . esc_url( mxap_url( array( 'bereich' => 'support', 'tab' => $k ) ) ) . '" style="flex:1;text-align:center;padding:11px 8px;border-radius:12px;font-weight:700;text-decoration:none;border:1px solid #cdbfff;' . ( $on ? 'background:#6d4aff;color:#fff!important' : 'background:#fff;color:#2a1670!important' ) . '">' . esc_html( $txt ) . ( $n ? ' (' . (int) $n . ')' : '' ) . '</a>'; };
	return '<div style="display:flex;gap:8px;margin:0 0 12px">' . $t( 'ideen', '💡 Ideen', $ni ) . $t( 'mails', '✉️ E-Mails offen', $nm ) . '</div>';
}
function mxap_ideen_liste() {
	$q = post_type_exists( 'mx_idee' ) ? get_posts( array( 'post_type' => 'mx_idee', 'post_status' => 'any', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC' ) ) : array();
	$h = '<div class="mxk-card"><h3>Ideen für die Community</h3><p class="mxk-small" style="margin:0">Nur Anzeige. Eingereicht über das Feld unten auf der BaseCamp-Startseite: ' . count( $q ) . '</p></div>';
	if ( ! $q ) { return $h . '<p class="mxk-small">Noch keine Ideen eingereicht.</p>'; }
	foreach ( $q as $p ) { $h .= '<div class="mxk-card" style="margin:0 0 10px"><p style="margin:0 0 6px;white-space:pre-wrap">' . esc_html( $p->post_content ) . '</p><p class="mxk-small" style="margin:0">' . esc_html( get_post_meta( $p->ID, 'mxid_name', true ) . ' · ' . get_the_date( 'j. F Y, H:i', $p ) ) . '</p></div>'; }
	return $h;
}
function mxap_support_liste() {
	$tab = isset( $_GET['tab'] ) && 'ideen' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'ideen' : 'mails';
	if ( 'ideen' === $tab ) { return mxap_support_tabs( 'ideen' ) . mxap_ideen_liste(); }
	$q = get_posts( array( 'post_type' => 'mx_support', 'post_status' => 'any', 'numberposts' => 80, 'orderby' => 'date', 'order' => 'DESC' ) );
	$o = array(); $f = array(); foreach ( $q as $p ) { if ( 'beantwortet' === get_post_meta( $p->ID, 'mxsp_status', true ) ) { $f[] = $p; } else { $o[] = $p; } }
	$h = mxap_support_tabs( 'mails' ) . '<div class="mxk-card"><h3>E-Mails</h3><p class="mxk-small" style="margin:0">Offen: ' . count( $o ) . '</p></div>';
	$hf = '';
	foreach ( array_merge( $o, $f ) as $p ) {
		$fertig = 'beantwortet' === get_post_meta( $p->ID, 'mxsp_status', true );
		$z = '<a class="mxap-k" style="margin:0 0 10px" href="' . esc_url( mxap_url( array( 'bereich' => 'support', 'id' => $p->ID ) ) ) . '"><b>' . esc_html( $p->post_title ) . ' <span class="mxap-b' . ( $fertig ? ' n' : '' ) . '">' . ( $fertig ? 'beantwortet' : 'offen' ) . '</span></b><small>' . esc_html( get_post_meta( $p->ID, 'mxsp_name', true ) . ' · ' . get_the_date( 'j. F Y', $p ) ) . '</small></a>';
		if ( $fertig ) { $hf .= $z; } else { $h .= $z; }
	}
	if ( $hf ) { $h .= '<details class="mxk-card"><summary style="cursor:pointer;font-weight:700">Vergangene (' . count( $f ) . ')</summary><div style="margin-top:12px">' . $hf . '</div></details>'; }
	return $h;
}
function mxap_support_detail( $id, $n ) {
	$p = get_post( $id ); if ( ! $p || 'mx_support' !== $p->post_type ) { return '<p>Nicht gefunden.</p>'; }
	$name = (string) get_post_meta( $id, 'mxsp_name', true ); $mail = (string) get_post_meta( $id, 'mxsp_mail', true ); $alt = (array) get_post_meta( $id, 'mxsp_antworten', true ); $fertig = 'beantwortet' === get_post_meta( $id, 'mxsp_status', true );
	$h = '<div class="mxk-card"><p class="mxk-small">' . esc_html( $name . ' · ' . $mail . ' · ' . get_the_date( 'j. F Y', $p ) ) . ' <span class="mxap-b' . ( $fertig ? ' n' : '' ) . '">' . ( $fertig ? 'beantwortet' : 'offen' ) . '</span></p><p style="white-space:pre-wrap;margin:0">' . esc_html( wp_strip_all_tags( $p->post_content ) ) . '</p></div>';
	foreach ( $alt as $a ) { if ( is_array( $a ) ) { $h .= '<div class="mxk-card" style="background:#e7f6ec"><p class="mxk-small">Deine Antwort am ' . esc_html( (string) ( $a['zeit'] ?? '' ) ) . '</p><p style="white-space:pre-wrap;margin:0">' . esc_html( (string) ( $a['text'] ?? '' ) ) . '</p></div>'; } }
	$del = mxap_form_kopf( 'spdel', $id, $n ) . '<button class="mxap-btn rot" onclick="return confirm(\'Diese Anfrage wirklich löschen?\')">🗑 Anfrage löschen</button></form>';
	if ( ! is_email( $mail ) ) { return $h . '<p>Keine gültige E-Mail-Adresse beim Absender.</p>' . $del; }
	$bs = function_exists( 'mxsp_bausteine' ) ? mxsp_bausteine() : array();
	$ent = (string) get_transient( 'mxap_entwurf_' . $id );
	$h .= '<div class="mxk-card">' . mxap_form_kopf( 'support', $id, $n );
	if ( $bs ) { $h .= '<p><select id="mxap-bs" style="width:100%;padding:10px;border-radius:10px;font-size:16px"><option value="">Textbaustein einfügen …</option>'; foreach ( $bs as $i => $x ) { $h .= '<option value="' . (int) $i . '">' . esc_html( $x[0] ) . '</option>'; } $h .= '</select></p>'; }
	$h .= '<textarea name="text" id="mxap-text" rows="7" placeholder="Deine Antwort an ' . esc_attr( $name ?: $mail ) . '">' . esc_textarea( $ent ) . '</textarea><button class="mxap-btn" name="modus" value="senden">Antwort senden</button><button class="mxap-btn zw" name="modus" value="erledigt">Als erledigt markieren</button></form>';
	if ( function_exists( 'mxsp_kopie_mailen' ) ) { $h .= mxap_form_kopf( 'skopie', $id, $n ) . '<button class="mxap-btn zw">Noch einmal an mich mailen</button></form>'; }
	if ( function_exists( 'mxw_claude' ) ) { $h .= mxap_form_kopf( 'spentwurf', $id, $n ) . '<button class="mxap-btn zw">Entwurf aus unserem Wissen</button></form>'; }
	$h .= $del . '</div>';
	if ( $bs ) { $h .= '<script>(function(){var s=document.getElementById("mxap-bs"),t=document.getElementById("mxap-text"),B=' . wp_json_encode( array_column( $bs, 1 ) ) . ',N=' . wp_json_encode( $name ) . ';if(!s||!t)return;s.addEventListener("change",function(){if(s.value==="")return;t.value=(t.value?t.value+"\n\n":"")+(B[s.value]||"").replace(/\{name\}/g,N||"");s.value=""})})();</script>'; }
	return $h;
}
function mxap_frei( $n ) {
	$q = get_posts( array( 'post_type' => 'mx_freq', 'post_status' => 'pending', 'numberposts' => 50 ) );
	$h = '<div class="mxk-card"><h3>Eingesendete Frequenzen</h3><p class="mxk-small" style="margin:0">' . ( $q ? count( $q ) . ' warten auf deine Freigabe.' : 'Nichts zur Freigabe offen.' ) . '</p></div>';
	foreach ( $q as $p ) {
		$l = (string) get_post_meta( $p->ID, 'mxfq_link', true ); $k = function_exists( 'mxfq_kats' ) ? ( mxfq_kats()[ get_post_meta( $p->ID, 'mxfq_kat', true ) ] ?? '' ) : '';
		$h .= '<div class="mxk-card"><p><b>' . esc_html( $p->post_title ) . '</b><br><span class="mxk-small">' . esc_html( $k . ' · von ' . get_the_author_meta( 'display_name', (int) $p->post_author ) ) . '</span></p><p>' . esc_html( $p->post_excerpt ) . '</p>'
			. ( $l ? '<p><a href="' . esc_url( $l ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $l ) . '</a></p>' : '' ) . mxap_form_kopf( 'frei', $p->ID, $n )
			. '<button class="mxap-btn" name="modus" value="ja">Freigeben</button><button class="mxap-btn rot" name="modus" value="nein" onclick="return confirm(\'Wirklich ablehnen?\')">Ablehnen</button></form></div>';
	}
	return $h;
}
