<?php
/**
 * Matrixxer Core: Digistore24 Plus (Praefix mxds_).
 * 1) Zuordnung Digistore24-Produkt -> WooCommerce-Produkt im Admin pflegbar.
 * 2) Ereignisse: Kuendigung, letzter bezahlter Tag, Erstattung, Rueckbuchung entziehen den Zugang.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxds_map() {
	$m = get_option( 'mxds_map', array() ); $o = array();
	if ( is_array( $m ) ) { foreach ( $m as $ds => $wc ) { $ds = preg_replace( '/\D/', '', (string) $ds ); if ( '' !== $ds && (int) $wc > 0 ) { $o[ $ds ] = (int) $wc; } } }
	return $o;
}
function mxds_bestellung( $ds_order_id ) {
	if ( '' === (string) $ds_order_id || ! function_exists( 'wc_get_orders' ) ) { return null; }
	$o = wc_get_orders( array( 'meta_key' => '_digistore24_order_id', 'meta_value' => $ds_order_id, 'limit' => 1 ) );
	return $o ? $o[0] : null;
}
// Ereignisse ausser "payment"
function mxds_event( $event, $request, $ds_order_id ) {
	$ok = function ( $msg, $extra = array() ) { return new WP_REST_Response( array( 'success' => true, 'message' => $msg ) + $extra, 200 ); };
	$event = sanitize_key( str_replace( 'on_', '', (string) $event ) );
	if ( ! in_array( $event, array( 'refund', 'chargeback', 'rebill_cancelled', 'last_paid_day', 'rebill_resumed', 'payment_missed' ), true ) ) { return $ok( 'Ereignis "' . $event . '" wird ignoriert.', array( 'skipped' => true ) ); }
	$order = mxds_bestellung( $ds_order_id );
	if ( ! $order ) { return $ok( 'Keine passende Bestellung gefunden.', array( 'skipped' => true ) ); }
	$id = $order->get_id();
	switch ( $event ) {
		case 'refund':
		case 'chargeback':
			$order->add_order_note( 'Digistore24: ' . ( 'refund' === $event ? 'Erstattung' : 'Rückbuchung' ) . '. Zugang wurde entzogen.' );
			$order->update_status( 'refunded' );
			if ( function_exists( 'mxk_order_refunded' ) ) { mxk_order_refunded( $id ); }
			return $ok( 'Zugang entzogen (' . $event . ').', array( 'order_id' => $id ) );
		case 'last_paid_day':
			$order->add_order_note( 'Digistore24: letzter bezahlter Tag erreicht. Zugang wurde entzogen.' );
			$order->update_status( 'cancelled' );
			if ( function_exists( 'mxk_order_refunded' ) ) { mxk_order_refunded( $id ); }
			return $ok( 'Zugang beendet (letzter bezahlter Tag).', array( 'order_id' => $id ) );
		case 'rebill_cancelled':
			$order->update_meta_data( '_mxds_gekuendigt', time() ); $order->save();
			$order->add_order_note( 'Digistore24: Abo gekündigt. Der Zugang bleibt bis zum Ende der bezahlten Zeit.' );
			return $ok( 'Kündigung vermerkt.', array( 'order_id' => $id ) );
		case 'rebill_resumed':
			$order->delete_meta_data( '_mxds_gekuendigt' ); $order->save();
			mxds_zahlung_bestehend( $order );
			return $ok( 'Abo wieder aktiv.', array( 'order_id' => $id ) );
		case 'payment_missed':
			$order->add_order_note( 'Digistore24: eine Folgezahlung ist ausgeblieben. Der Zugang bleibt, bis Digistore24 meldet, dass die bezahlte Zeit endet.' );
			return $ok( 'Vermerkt.', array( 'order_id' => $id ) );
	}
	return $ok( 'ok' );
}
// Neue Zahlung zu einer schon bekannten Bestellung (Folgezahlung): Zugang wieder oeffnen, falls entzogen
function mxds_zahlung_bestehend( $order ) {
	if ( ! $order || ! in_array( $order->get_status(), array( 'cancelled', 'refunded', 'failed' ), true ) ) { return; }
	$order->add_order_note( 'Digistore24: neue Zahlung. Zugang wurde wieder geöffnet.' );
	$order->update_status( 'completed' );
	if ( function_exists( 'mxk_order_paid' ) ) { mxk_order_paid( $order ); }
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'options-general.php', 'Digistore24-Zuordnung', 'Digistore24-Zuordnung', 'manage_options', 'mxds-admin', 'mxds_admin_page' );
} );
add_action( 'admin_post_mxds_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxds_save' ); $m = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) wp_unslash( $_POST['map'] ?? '' ) ) as $l ) {
		if ( preg_match( '/^\s*(\d+)\s*[:=,;\s]\s*(\d+)/', $l, $x ) ) { $m[ $x[1] ] = (int) $x[2]; }
	}
	update_option( 'mxds_map', $m, false ); wp_safe_redirect( admin_url( 'options-general.php?page=mxds-admin&ok=1' ) ); exit;
} );
function mxds_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	if ( false === get_option( 'mxds_map', false ) ) { update_option( 'mxds_map', array( '575635' => 38790 ), false ); }
	$lines = ''; foreach ( mxds_map() as $ds => $wc ) { $t = function_exists( 'get_the_title' ) ? get_the_title( $wc ) : ''; $lines .= $ds . ': ' . $wc . ( $t ? '   # ' . $t : '' ) . "\n"; }
	echo '<div class="wrap"><h1>Digistore24-Zuordnung</h1>'; if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	echo '<p style="max-width:780px">Hier legst du fest, welches Digistore24-Produkt zu welchem WooCommerce-Produkt gehört. Eine Zeile pro Produkt: <code>Digistore24-ID: WooCommerce-ID</code>. Alles nach einem <code>#</code> ist nur deine Notiz. Diese Einträge gelten zusätzlich zur bisherigen festen Liste und haben Vorrang.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxds_save">'; wp_nonce_field( 'mxds_save' );
	echo '<textarea name="map" rows="10" style="width:100%;max-width:700px;font-family:monospace">' . esc_textarea( $lines ) . '</textarea><p><button class="button button-primary">Speichern</button></p></form>';
	echo '<h2>Einstellung bei Digistore24</h2><p style="max-width:780px">Damit auch Kündigungen und Erstattungen ankommen, hake in deiner Webhook-Verbindung bei Digistore24 zusätzlich diese Ereignisse an: Zahlung (on_payment), Erstattung (on_refund), Rückbuchung (on_chargeback), Abo-Kündigung (on_rebill_cancelled), Folgezahlung fehlt (on_payment_missed), Abo wieder aktiv (on_rebill_resumed) und letzter bezahlter Tag (on_last_paid_day). Der Zugang endet bei „letzter bezahlter Tag“, „Erstattung“ und „Rückbuchung“.</p></div>';
}
