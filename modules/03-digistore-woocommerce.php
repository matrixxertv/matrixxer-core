<?php
/* Matrixxer Core – Modul: Digistore24 → WooCommerce */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Digistore24 (direkter Webhook) -> WooCommerce: Bestellung automatisch
 * anlegen, damit der Kauf im Kundenkonto ("Mein Konto" -> Bestellungen)
 * auftaucht. Kein Zapier, kein kostenpflichtiges Plugin noetig.
 *
 * EINRICHTUNG BEI DIGISTORE24:
 *   Verkaeufer-Ansicht -> Einstellungen -> Integrationen (IPN)
 *   -> "Neue Verbindung hinzufuegen" -> Karte "Webhook"
 *   - Fuer Produkte: die betroffenen Produkte auswaehlen (oder "Alle")
 *   - Sende Benachrichtigungen fuer: "on_payment" (erfolgreiche Zahlung)
 *   - Webhook-URL: https://matrixxer.com/wp-json/matrixxer/v1/digistore-woo-order?secret=DEIN_SCHLUESSEL
 *   - Danach "Verbindung testen" klicken
 */

add_action( 'rest_api_init', function () {
	register_rest_route(
		'matrixxer/v1',
		'/digistore-woo-order',
		array(
			'methods'             => array( 'GET', 'POST' ),
			'callback'            => 'matrixxer_digistore_create_woo_order',
			'permission_callback' => 'matrixxer_digistore_woo_check_secret',
		)
	);
} );

function matrixxer_digistore_woo_check_secret( $request ) {
	$secret_key = defined( 'MX_DS_WEBHOOK_SECRET' ) ? MX_DS_WEBHOOK_SECRET : '';
	$provided   = $request->get_param( 'secret' );

	if ( empty( $provided ) || ! hash_equals( $secret_key, (string) $provided ) ) {
		return new WP_Error( 'forbidden', 'Ungueltiger oder fehlender Secret-Key.', array( 'status' => 403 ) );
	}
	return true;
}

/**
 * Digistore24 verschickt selbst schon eine Kauf-/Zahlungsbestaetigung.
 * Deshalb unterdruecken wir WooCommerces eigene automatische Bestell-E-Mails.
 */
add_filter( 'woocommerce_email_enabled_new_order', '__return_false' );
add_filter( 'woocommerce_email_enabled_customer_processing_order', '__return_false' );
add_filter( 'woocommerce_email_enabled_customer_completed_order', '__return_false' );
add_filter( 'woocommerce_email_enabled_customer_invoice', '__return_false' );

function matrixxer_digistore_create_woo_order( WP_REST_Request $request ) {

	update_option( 'matrixxer_digistore_last_request', wp_json_encode( $request->get_params() ) );

	// Digistore24-Produkt-ID => WooCommerce-Produkt-ID.
	$product_to_wc_map = array(

		// Essenzen
		'575743' => 20793, // SelfMastery
		'575639' => 24278, // Rich&Rise
		'575788' => 20307, // Love&Eros
		'575648' => 21800, // PsychicPower
		'575646' => 21801, // SpeechCraft
		'575641' => 23995, // WarriorVibe
		'575794' => 16099, // VitaZen
		'575644' => 21803, // Sedona
		'575752' => 20349, // YouthBoost
		'575739' => 21101, // OffMatrix
		'575756' => 20336, // MediCon
		'575738' => 21266, // Harmonix
		'575758' => 20331, // GoddessGlow
		'575750' => 20774, // GenoSync
		'575787' => 20323, // ErosVibes
		'575751' => 20773, // Elementum
		'575730' => 21646, // CosmicLove
		'575885' => 23999, // AllOneSoul
		'575790' => 19784, // Ultimate
		'575650' => 15932, // OmniGuard
		'575651' => 15942, // MindShift
		'575742' => 20797, // Holistix
		'575636' => 27853, // Garden of the Gods
		'575732' => 21684, // ChakraStar

		// Light Reset / Change NOW / Lifetimer
		'575633' => 28749, // Flux Light Reset
		'575797' => 25799, // Change NOW
		'575649' => 32762, // Flux Infinity Portal (früher: Flux LifeTimer)
		'746600' => 37171, // FLUX Infinity Portal (englisch)

		// Matrixxer Portal (Zugang zu Matrixxer AI Mind, Wandel, Klartraum, Ruhepol, Academy)
		'575545' => 39514, // Ruhepol (eigenes Produkt)
		'575883' => 39562, // Matrixxer Mentor Portal (575635 = Gesprächspaket, läuft über mxgp_ipn)

		// Fragen an FLUX (20 Ja/Nein-Fragen)
		'575399' => 38210, // Persönliche Antworten von FLUX

		// Flux-Transmissionen: Digistore24-Produkt-ID steht noch aus (Produkte noch nicht angelegt).
		// Sobald angelegt, hier ergänzen (Woo-ID ist schon bekannt):
		// 'DIGISTORE_ID_HIER' => 28744,
		// 'DIGISTORE_ID_HIER' => 28742,
		// 'DIGISTORE_ID_HIER' => 28738,
		// 'DIGISTORE_ID_HIER' => 28729,
		// 'DIGISTORE_ID_HIER' => 28730,

		// Kurse (MasterStudy -> LifterLMS Migration)
		'575395' => 26805, // Online Campus
		'575400' => 27811, // Kostenloser Kurs: Was ist die Matrix
		'575394' => 26829, // Der Deep State
		'575388' => 26810, // Zirbeldrüse aktivieren
		'575390' => 26822, // Spirituelle Dissoziation
		'575389' => 26807, // Raus aus der Matrix
		'575393' => 26819, // Hinter den Kulissen der Matrix
		'575386' => 26826, // Astralreisen 1 Monroe
		'575387' => 26824, // Astralreisen 2 Carrol

		// Coaching
		'575398' => 11558, // Dein Astralreisen Reiseservice
		'575396' => 11551, // Lebensberatung Wohlbefinden (Woo-Produkt derzeit Entwurf)
	);

	if ( function_exists( 'mxds_map' ) ) { $product_to_wc_map = mxds_map() + $product_to_wc_map; }
	$order_status = 'completed';

	$event       = sanitize_text_field( (string) $request->get_param( 'event' ) );
	$event       = preg_replace( '/^on_/', '', strtolower( $event ) );
	$email       = sanitize_email( $request->get_param( 'email' ) );
	$product_id  = sanitize_text_field( (string) $request->get_param( 'product_id' ) );
	$ds_order_id = sanitize_text_field( (string) $request->get_param( 'order_id' ) );
	$first_name  = sanitize_text_field( $request->get_param( 'first_name' ) );
	$last_name   = sanitize_text_field( $request->get_param( 'last_name' ) );

	$address_1 = sanitize_text_field( $request->get_param( 'street' ) );
	$city      = sanitize_text_field( $request->get_param( 'city' ) );
	$postcode  = sanitize_text_field( $request->get_param( 'zipcode' ) );
	$country   = sanitize_text_field( $request->get_param( 'country_code' ) );

	if ( 'connection_test' === $event ) {
		return new WP_REST_Response( array( 'success' => true, 'message' => 'Verbindungstest erfolgreich.' ), 200 );
	}

	// Gesprächspakete (Mentor Portal): Zusatz-Gesprächszeit gutschreiben oder bei Erstattung wieder abziehen, ohne WooCommerce-Bestellung
	// Seit 1.824.1 werden auch weitere Produkte derselben Bestellung (product_id_2, product_id_3 ...) angesehen
	if ( function_exists( 'mxgp_ipn_alle' ) ) {
		$weitere = array(); for ( $i = 2; $i <= 9; $i++ ) { $w = sanitize_text_field( (string) $request->get_param( 'product_id_' . $i ) ); if ( '' !== $w ) { $weitere[] = $w; } }
		$gp = mxgp_ipn_alle( $event, $product_id, $weitere, $email, $ds_order_id, sanitize_text_field( (string) $request->get_param( 'custom' ) ) );
		if ( is_array( $gp['antwort'] ) ) { return new WP_REST_Response( $gp['antwort'], 200 ); }
		$product_id = (string) $gp['produkt'];
	} elseif ( function_exists( 'mxgp_ipn' ) ) {
		$gp = mxgp_ipn( $event, $product_id, $email, $ds_order_id, sanitize_text_field( (string) $request->get_param( 'custom' ) ) );
		if ( is_array( $gp ) ) { return new WP_REST_Response( $gp, 200 ); }
	}

	if ( ! empty( $event ) && 'payment' !== $event ) {
		if ( function_exists( 'mxds_event' ) ) { return mxds_event( $event, $request, $ds_order_id ); }
		return new WP_REST_Response( array( 'success' => true, 'skipped' => true, 'message' => 'Ereignis "' . $event . '" wird ignoriert (kein payment).' ), 200 );
	}

	if ( empty( $email ) || ! is_email( $email ) ) {
		return new WP_REST_Response( array( 'success' => true, 'skipped' => true, 'message' => 'Keine gueltige E-Mail in der Anfrage, uebersprungen.' ), 200 );
	}

	// Matrixxer Portal: ein Digistore-Produkt, mehrere Zahlungspläne (payplan_id) -> je Plan ein WooCommerce-Produkt
	if ( function_exists( 'mxp_plan_woo' ) ) {
		$pw = mxp_plan_woo( $product_id, (string) $request->get_param( 'payplan_id' ) );
		if ( 0 === $pw ) { return new WP_REST_Response( array( 'success' => true, 'skipped' => true, 'message' => 'Portal: Zahlungsplan nicht zugeordnet, nichts freigeschaltet.' ), 200 ); }
		if ( null !== $pw ) { $product_to_wc_map[ $product_id ] = $pw; }
	}
	if ( empty( $product_id ) || ! isset( $product_to_wc_map[ $product_id ] ) ) {
		return new WP_REST_Response( array( 'success' => true, 'skipped' => true, 'message' => 'Produkt-ID nicht in der WooCommerce-Zuordnung, uebersprungen.' ), 200 );
	}

	$wc_product_id = (int) $product_to_wc_map[ $product_id ];
	$product       = wc_get_product( $wc_product_id );

	if ( ! $product ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => 'WooCommerce-Produkt ' . $wc_product_id . ' existiert nicht.' ), 400 );
	}

	if ( ! empty( $ds_order_id ) ) {
		$existing = wc_get_orders( array(
			'meta_key'   => '_digistore24_order_id',
			'meta_value' => $ds_order_id,
			'limit'      => 1,
		) );
		if ( ! empty( $existing ) ) {
			$order = $existing[0];
			if ( function_exists( 'mxds_zahlung_bestehend' ) ) { mxds_zahlung_bestehend( $order ); }
			return new WP_REST_Response( array( 'success' => true, 'order_id' => $order->get_id(), 'message' => 'Bestellung existierte bereits.' ), 200 );
		}
	}

	$user = get_user_by( 'email', $email );
	if ( ! $user ) {
		$username = sanitize_user( current( explode( '@', $email ) ), true );
		if ( username_exists( $username ) ) {
			$username = $username . '_' . wp_generate_password( 4, false );
		}
		$user_id = wc_create_new_customer( $email, $username, wp_generate_password( 24 ) );
		if ( is_wp_error( $user_id ) ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'Kunde konnte nicht angelegt werden: ' . $user_id->get_error_message() ), 500 );
		}
		if ( ! empty( $first_name ) ) update_user_meta( $user_id, 'first_name', $first_name );
		if ( ! empty( $last_name ) ) update_user_meta( $user_id, 'last_name', $last_name );
		wp_new_user_notification( $user_id, null, 'user' );
	} else {
		$user_id = $user->ID;
	}

	$order = wc_create_order( array( 'customer_id' => $user_id ) );
	$order->add_product( $product, 1 );

	$order->set_billing_email( $email );
	if ( ! empty( $first_name ) ) $order->set_billing_first_name( $first_name );
	if ( ! empty( $last_name ) ) $order->set_billing_last_name( $last_name );
	if ( ! empty( $address_1 ) ) $order->set_billing_address_1( $address_1 );
	if ( ! empty( $city ) ) $order->set_billing_city( $city );
	if ( ! empty( $postcode ) ) $order->set_billing_postcode( $postcode );
	if ( ! empty( $country ) ) $order->set_billing_country( $country );

	if ( ! empty( $ds_order_id ) ) {
		$order->update_meta_data( '_digistore24_order_id', $ds_order_id );
	}

	$order->set_created_via( 'digistore24' );
	$order->set_payment_method( 'digistore24' );
	$order->set_payment_method_title( 'Digistore24' );

	$order->calculate_totals();
	$order->set_status( $order_status );
	$order->save();
	if ( function_exists( 'mxp_fr_markieren' ) ) { mxp_fr_markieren( $order, (string) $request->get_param( 'payplan_id' ) ); }

	// Fragen an FLUX: Paket und persönlichen Link automatisch anlegen
	// (braucht das Snippet "Fragen an FLUX", Version 2)
	if ( 38210 === $wc_product_id && ! empty( $ds_order_id ) && function_exists( 'mxff_find' ) && ! mxff_find( $ds_order_id ) ) {
		mxff_create( $ds_order_id, $first_name, $email );
	}

	return new WP_REST_Response( array( 'success' => true, 'user_id' => $user_id, 'order_id' => $order->get_id() ), 200 );
}

// Debug-Hilfsroute: https://matrixxer.com/wp-json/matrixxer/v1/digistore-debug?secret=DEIN_SCHLUESSEL
add_action( 'rest_api_init', function () {
	register_rest_route(
		'matrixxer/v1',
		'/digistore-debug',
		array(
			'methods'             => 'GET',
			'callback'            => 'matrixxer_digistore_debug_view',
			'permission_callback' => 'matrixxer_digistore_woo_check_secret',
		)
	);
} );

function matrixxer_digistore_debug_view( WP_REST_Request $request ) {
	$log = get_option( 'matrixxer_digistore_last_request', '' );
	return new WP_REST_Response( array( 'letzte_anfrage' => json_decode( $log, true ) ), 200 );
}
