<?php
/**
 * Matrixxer Core: Mein Abo (Praefix mxabo_), seit 1.746.0.
 * 1) Im Konto steht eine Karte "Mein Abo": Status und Knopf "Abo kuendigen". Die Kuendigung laeuft ueber die Digistore24-API (stopRebilling).
 * 2) Zugaenge, deren Bestellung geloescht, erstattet, storniert oder fehlgeschlagen ist, verschwinden aus "Meine Zugaenge".
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---- 2) Aufraeumen ----
function mxabo_bestellung_weg( $order_id ) {
	global $wpdb; if ( ! function_exists( 'mxk_t' ) ) { return; }
	$wpdb->delete( mxk_t( 'zugang' ), array( 'quelle' => 'order:' . (int) $order_id ) );
}
function mxabo_bereinigen( $uid ) {
	static $fertig = array(); global $wpdb;
	$uid = (int) $uid; if ( $uid < 1 || isset( $fertig[ $uid ] ) || ! function_exists( 'mxk_t' ) || ! function_exists( 'wc_get_order' ) ) { return; }
	$fertig[ $uid ] = 1;
	$q = $wpdb->get_results( $wpdb->prepare( 'SELECT DISTINCT quelle FROM ' . mxk_t( 'zugang' ) . " WHERE user_id=%d AND quelle LIKE 'order:%%'", $uid ) );
	foreach ( (array) $q as $r ) {
		$oid = (int) substr( (string) $r->quelle, 6 ); if ( $oid < 1 ) { continue; }
		$o = wc_get_order( $oid );
		if ( ! $o || in_array( $o->get_status(), array( 'trash', 'cancelled', 'refunded', 'failed' ), true ) ) {
			$wpdb->delete( mxk_t( 'zugang' ), array( 'user_id' => $uid, 'quelle' => $r->quelle ) );
		}
	}
}
add_action( 'woocommerce_before_delete_order', 'mxabo_bestellung_weg' );
add_action( 'woocommerce_trash_order', 'mxabo_bestellung_weg' );
add_action( 'before_delete_post', function ( $id ) { if ( in_array( get_post_type( $id ), array( 'shop_order', 'shop_order_placehold' ), true ) ) { mxabo_bestellung_weg( $id ); } } );
add_action( 'wp_trash_post', function ( $id ) { if ( in_array( get_post_type( $id ), array( 'shop_order', 'shop_order_placehold' ), true ) ) { mxabo_bestellung_weg( $id ); } } );

// ---- 1) Abo ----
function mxabo_liste( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); $out = array();
	if ( $uid < 1 || ! function_exists( 'wc_get_orders' ) ) { return $out; }
	$bid = function_exists( 'mxp_bereich_id' ) ? (int) mxp_bereich_id() : 0;
	$os = wc_get_orders( array( 'customer_id' => $uid, 'status' => array( 'completed', 'processing' ), 'limit' => 50, 'meta_key' => '_digistore24_order_id', 'meta_compare' => 'EXISTS' ) );
	foreach ( (array) $os as $o ) {
		$ds = (string) $o->get_meta( '_digistore24_order_id' ); if ( '' === $ds ) { continue; }
		$name = ''; $map = (array) get_option( 'mxk_produkte', array() ); $ist = false;
		foreach ( $o->get_items() as $it ) {
			$z = function_exists( 'mxk_kurse_fuer_produkt' ) ? mxk_kurse_fuer_produkt( (int) $it->get_product_id(), $map ) : array();
			if ( $bid && in_array( $bid, array_map( 'intval', (array) $z ), true ) ) { $ist = true; $name = $it->get_name(); }
		}
		if ( $ist ) { $out[] = array( 'id' => $o->get_id(), 'ds' => $ds, 'name' => $name ?: 'Mentor Portal', 'gek' => (int) $o->get_meta( '_mxds_gekuendigt' ), 'wunsch' => (int) $o->get_meta( '_mxabo_wunsch' ) ); }
	}
	return $out;
}
function mxabo_html() {
	if ( ! is_user_logged_in() ) { return ''; }
	$l = mxabo_liste(); if ( ! $l ) { return ''; }
	$fb = 'https://www.digistore24.com/page/cancellation';
	$h = '<style>.mxabo{margin:0 0 16px;padding:16px;border-radius:20px;background:#f4f2fc;border:1px solid #e4e0f2;max-width:760px;box-sizing:border-box}.mxabo h3{margin:0 0 8px;font-size:18px;color:#14112b}.mxabo p{margin:4px 0;font-size:14.5px;color:#3b3763}.mxabo .st{display:inline-block;padding:2px 10px;border-radius:99px;font-size:13px;font-weight:700;background:#e3f4e8;color:#1b6b34}.mxabo .st.g{background:#fdeaea;color:#a62523}.mxabo button{margin-top:10px;width:100%;min-height:48px;border:0;border-radius:14px;background:#a62523;color:#fff;font-size:15px;font-weight:700;cursor:pointer}.mxabo button[disabled]{opacity:.6}.mxabo .m{margin-top:8px;font-size:14px}</style>';
	foreach ( $l as $a ) {
		$h .= '<div class="mxabo" data-o="' . (int) $a['id'] . '"><h3>Mein Abo</h3><p><b>' . esc_html( $a['name'] ) . '</b> <span class="st' . ( $a['gek'] ? ' g' : '' ) . '">' . ( $a['gek'] ? 'gekündigt' : ( $a['wunsch'] ? 'Kündigung eingegangen' : 'aktiv' ) ) . '</span></p>';
		if ( ! $a['gek'] && $a['wunsch'] ) { $h .= '<p>Deine Kündigung ist am ' . esc_html( wp_date( 'd.m.Y', $a['wunsch'] ) ) . ' bei uns eingegangen. Wir kümmern uns darum und bestätigen es dir per E-Mail. Dein Zugang bleibt bis zum Ende der bezahlten Zeit.</p><button type="button" class="mxabo-b">Kündigung jetzt automatisch abschließen</button>'; }
		elseif ( $a['gek'] ) { $h .= '<p>Gekündigt am ' . esc_html( wp_date( 'd.m.Y', $a['gek'] ) ) . '. Dein Zugang bleibt bis zum Ende der bezahlten Zeit.</p>'; }
		else { $h .= '<p>Es läuft monatlich weiter, bis du kündigst. Dein Zugang bleibt danach bis zum Ende der bezahlten Zeit.</p><button type="button" class="mxabo-b">Abo kündigen</button>'; }
		$h .= '<p class="m" hidden></p><p class="m"><a href="' . esc_url( $fb ) . '" target="_blank" rel="noopener">Kündigung direkt bei Digistore24</a></p></div>';
	}
	$aj = esc_js( admin_url( 'admin-ajax.php' ) ); $n = esc_js( wp_create_nonce( 'mxabo' ) );
	return $h . '<script>(function(){if(window.mxaboI)return;window.mxaboI=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxabo-b");if(!b)return;var c=b.closest(".mxabo"),m=c.querySelector("p.m");if(!confirm("Möchtest du dein Abo wirklich kündigen? Dein Zugang bleibt bis zum Ende der bezahlten Zeit."))return;b.disabled=true;b.textContent="Einen Moment …";var f=new FormData();f.append("action","mxabo_kuendigen");f.append("n","' . $n . '");f.append("o",c.getAttribute("data-o"));fetch("' . $aj . '",{method:"POST",credentials:"same-origin",body:f}).then(function(r){return r.json()}).then(function(j){m.hidden=false;if(j&&j.success){m.textContent=j.data.msg;b.remove();var s=c.querySelector(".st");if(j.data.wunsch){s.textContent="Kündigung eingegangen"}else{s.textContent="gekündigt";s.className="st g"}}else{m.textContent=(j&&j.data&&j.data.msg)||"Das hat nicht geklappt. Bitte nutze den Link unten.";b.disabled=false;b.textContent="Erneut versuchen"}}).catch(function(){m.hidden=false;m.textContent="Keine Verbindung. Bitte versuche es gleich noch einmal.";b.disabled=false;b.textContent="Abo kündigen"})})})();</script>';
}
add_action( 'wp_ajax_mxabo_kuendigen', function () {
	check_ajax_referer( 'mxabo', 'n' ); $uid = get_current_user_id(); $oid = (int) ( $_POST['o'] ?? 0 );
	$ok = false; $ds = '';
	foreach ( mxabo_liste( $uid ) as $a ) { if ( (int) $a['id'] === $oid ) { $ok = true; $ds = $a['ds']; } }
	if ( ! $ok || '' === $ds ) { wp_send_json_error( array( 'msg' => 'Dieses Abo wurde nicht gefunden.' ) ); }
	$nokey = ! defined( 'MX_DIGISTORE_API_KEY' ) || ! MX_DIGISTORE_API_KEY || 'HIER_DEIN_DIGISTORE24_API_KEY' === MX_DIGISTORE_API_KEY;
	$r = $nokey ? new WP_Error( 'kein_schluessel', 'Der Digistore24-API-Schlüssel ist nicht eingetragen.' ) : wp_remote_post( 'https://www.digistore24.com/api/call/stopRebilling', array( 'headers' => array( 'X-DS-API-KEY' => MX_DIGISTORE_API_KEY, 'Accept' => 'application/json' ), 'body' => array( 'purchase_id' => $ds, 'ignore_refund_possibility' => 'true' ), 'timeout' => 20 ) );
	$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
	$o = wc_get_order( $oid );
	$code = is_array( $j ) ? (string) ( $j['data']['code'] ?? '' ) : '';
	if ( is_array( $j ) && isset( $j['result'] ) && 'success' === $j['result'] && ( '' === $code || 0 === strpos( $code, 'stopped' ) ) ) {
		if ( $o ) { $o->update_meta_data( '_mxds_gekuendigt', time() ); $o->delete_meta_data( '_mxabo_wunsch' ); $o->save(); $o->add_order_note( 'Abo vom Kunden im Konto gekündigt (Digistore24 stopRebilling). Der Zugang bleibt bis zum Ende der bezahlten Zeit.' ); }
		wp_send_json_success( array( 'msg' => 'Dein Abo ist gekündigt. Dein Zugang bleibt bis zum Ende der bezahlten Zeit.' ) );
	}
	if ( $o ) { $o->add_order_note( 'Kündigung im Konto fehlgeschlagen: ' . ( is_wp_error( $r ) ? $r->get_error_message() : substr( wp_remote_retrieve_body( $r ), 0, 300 ) ) ); }
	$grund = is_wp_error( $r ) ? $r->get_error_message() : trim( (string) ( $j['message'] ?? $j['data']['note'] ?? substr( wp_remote_retrieve_body( $r ), 0, 200 ) ) );
	// Die Kündigung darf nie am Schlüssel scheitern: Wunsch vermerken, Admin und Kunde bekommen eine E-Mail.
	if ( $o ) {
		$o->update_meta_data( '_mxabo_wunsch', time() ); $o->save();
		$o->add_order_note( 'KÜNDIGUNGSWUNSCH des Kunden im Konto. Bitte in Digistore24 das Abo beenden (Bestellnummer ' . $ds . '). Grund, warum es nicht automatisch ging: ' . mb_substr( $grund, 0, 200 ) );
		$u = get_userdata( $uid ); $mail = $u ? $u->user_email : $o->get_billing_email();
		wp_mail( get_option( 'admin_email' ), 'Kündigungswunsch Mentor Portal', "Eine Kündigung wurde im Konto angefordert.\n\nKunde: " . $mail . "\nDigistore24-Bestellnummer: " . $ds . "\nWooCommerce-Bestellung: " . $oid . "\n\nBitte in Digistore24 das Abo beenden.\nAntwort der Schnittstelle: " . mb_substr( $grund, 0, 300 ) );
		if ( $mail ) { wp_mail( $mail, 'Deine Kündigung ist eingegangen', "Hallo,\n\ndeine Kündigung für das Mentor Portal ist bei uns eingegangen. Wir beenden dein Abo und bestätigen es dir. Dein Zugang bleibt bis zum Ende der bezahlten Zeit.\n\nMatrixxer" ); }
		wp_send_json_success( array( 'msg' => 'Deine Kündigung ist bei uns eingegangen. Wir beenden dein Abo und bestätigen es dir per E-Mail. Dein Zugang bleibt bis zum Ende der bezahlten Zeit.', 'wunsch' => 1 ) );
	}
	wp_send_json_error( array( 'msg' => 'Die Kündigung hat hier nicht geklappt. Bitte nutze den Link „Kündigung direkt bei Digistore24“.' . ( '' !== $grund ? ' (Antwort von Digistore24: ' . mb_substr( $grund, 0, 200 ) . ')' : '' ) ) );
} );
