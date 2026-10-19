<?php
/* Matrixxer Core – Modul: Newsletter (Hostinger Reach) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Newsletter-Anmeldungen -> Hostinger Reach (kombiniert)
 *
 * Ein zentrales Snippet für beide Wege, wie ein Kontakt bei
 * Hostinger Reach landet:
 *
 *  1) LifterLMS-Registrierung (kostenlose Kurse) – nur wenn die
 *     Newsletter-Checkbox beim Registrieren aktiv angehakt wurde.
 *     -> Tag "Website Subscriber"
 *
 *  2) Digistore24-Bestellung (Webhook) – für jede Bestellung.
 *     -> Tags "woocommerce" + "Website Subscriber"
 */

// ---------------------------------------------------------------
// Gemeinsame Konfiguration
// ---------------------------------------------------------------

if ( ! defined( 'MATRIXXER_REACH_API_TOKEN' ) ) {
	if ( ! defined( 'MATRIXXER_REACH_API_TOKEN' ) ) { define( 'MATRIXXER_REACH_API_TOKEN', '' ); };
}

if ( ! defined( 'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER' ) ) {
	if ( ! defined( 'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER' ) ) { define( 'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER', '' ); };
}

if ( ! defined( 'MATRIXXER_REACH_TAG_WOOCOMMERCE' ) ) {
	if ( ! defined( 'MATRIXXER_REACH_TAG_WOOCOMMERCE' ) ) { define( 'MATRIXXER_REACH_TAG_WOOCOMMERCE', '' ); };
}

if ( ! defined( 'MATRIXXER_DIGISTORE_SECRET_KEY' ) ) {
	if ( ! defined( 'MATRIXXER_DIGISTORE_SECRET_KEY' ) ) { define( 'MATRIXXER_DIGISTORE_SECRET_KEY', '' ); };
}

/**
 * Legt/aktualisiert einen Kontakt in Hostinger Reach an.
 *
 * @param string $email      E-Mail-Adresse des Kontakts.
 * @param string $first_name Vorname.
 * @param string $last_name  Nachname.
 * @param array  $tag_uuids  Liste der Tag-UUIDs, die zugeordnet werden sollen.
 * @param string $log_option Options-Name, unter dem die letzte Antwort gespeichert wird
 *                            (zur Fehlersuche, wie in den Original-Snippets).
 *
 * @return array|WP_Error Die Antwort von wp_remote_post().
 */
function matrixxer_reach_add_contact( $email, $first_name, $last_name, array $tag_uuids, $log_option ) {

	$body = array(
		'email'     => $email,
		'name'      => $first_name,
		'surname'   => $last_name,
		'tag_uuids' => $tag_uuids,
	);

	$response = wp_remote_post( 'https://developers.hostinger.com/api/reach/v1/contacts', array(
		'headers' => array(
			'Authorization' => 'Bearer ' . MATRIXXER_REACH_API_TOKEN,
			'Content-Type'  => 'application/json',
		),
		'body'    => wp_json_encode( $body ),
		'timeout' => 15,
	) );

	update_option( $log_option, is_wp_error( $response )
		? $response->get_error_message()
		: wp_remote_retrieve_body( $response )
	);

	return $response;
}

// ---------------------------------------------------------------
// 1) LifterLMS-Registrierung (kostenlose Kurse)
// ---------------------------------------------------------------

add_action( 'lifterlms_created_person', 'matrixxer_lifterlms_reach_signup', 20, 1 );

function matrixxer_lifterlms_reach_signup( $person_id ) {

	// Nur fortfahren, wenn die Checkbox beim Absenden aktiv angehakt wurde
	if ( empty( $_POST['llms_newsletter_optin'] ) || 'yes' !== $_POST['llms_newsletter_optin'] ) {
		return;
	}

	$user = get_userdata( $person_id );
	if ( ! $user || empty( $user->user_email ) || ! is_email( $user->user_email ) ) {
		return;
	}

	matrixxer_reach_add_contact(
		$user->user_email,
		$user->first_name,
		$user->last_name,
		array( MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER ),
		'matrixxer_lifterlms_reach_last_response'
	);
}

// ---------------------------------------------------------------
// 2) Digistore24-Bestellung (Webhook)
// ---------------------------------------------------------------

add_action( 'rest_api_init', function () {

	register_rest_route(
		'matrixxer/v1',
		'/digistore-reach-signup',
		array(
			'methods'             => array( 'GET', 'POST' ),
			'callback'            => 'matrixxer_digistore_reach_signup',
			'permission_callback' => 'matrixxer_digistore_reach_check_secret',
		)
	);

	// Debug-Route: https://matrixxer.com/wp-json/matrixxer/v1/digistore-reach-debug?secret=(Schlüssel aus Zugangsdaten)
	register_rest_route(
		'matrixxer/v1',
		'/digistore-reach-debug',
		array(
			'methods'             => 'GET',
			'callback'            => function () {
				return new WP_REST_Response(
					array(
						'letzte_requests'      => get_option( 'matrixxer_digistore_request_log', array() ),
						'letzte_reach_antwort' => get_option( 'matrixxer_reach_last_response', '' ),
					),
					200
				);
			},
			'permission_callback' => 'matrixxer_digistore_reach_check_secret',
		)
	);
} );

function matrixxer_digistore_reach_check_secret( $request ) {

	$provided = $request->get_param( 'secret' );

	if ( empty( $provided ) || ! hash_equals( MATRIXXER_DIGISTORE_SECRET_KEY, (string) $provided ) ) {
		return new WP_Error( 'forbidden', 'Ungueltiger oder fehlender Secret-Key.', array( 'status' => 403 ) );
	}
	return true;
}

function matrixxer_digistore_reach_signup( WP_REST_Request $request ) {

	// Zur Fehlersuche: die letzten 8 eingehenden Requests von Digistore24 speichern
	// (mit Zeitstempel), damit wir auch getrennte/verzoegerte Webhook-Aufrufe sehen.
	$log = get_option( 'matrixxer_digistore_request_log', array() );
	array_unshift( $log, array(
		'zeit'   => current_time( 'mysql' ),
		'params' => $request->get_params(),
	) );
	$log = array_slice( $log, 0, 8 );
	update_option( 'matrixxer_digistore_request_log', $log );

	$event      = sanitize_text_field( (string) $request->get_param( 'event' ) );
	$email      = sanitize_email( $request->get_param( 'email' ) );
	$first_name = sanitize_text_field( $request->get_param( 'first_name' ) );
	$last_name  = sanitize_text_field( $request->get_param( 'last_name' ) );

	if ( 'connection_test' === $event ) {
		return new WP_REST_Response( array( 'success' => true, 'message' => 'Verbindungstest erfolgreich.' ), 200 );
	}

	if ( empty( $email ) || ! is_email( $email ) ) {
		return new WP_REST_Response( array( 'success' => true, 'skipped' => true, 'message' => 'Keine gueltige E-Mail, uebersprungen.' ), 200 );
	}

	$response = matrixxer_reach_add_contact(
		$email,
		$first_name,
		$last_name,
		array( MATRIXXER_REACH_TAG_WOOCOMMERCE, MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER ),
		'matrixxer_reach_last_response'
	);

	if ( is_wp_error( $response ) ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => $response->get_error_message() ), 500 );
	}

	$status = wp_remote_retrieve_response_code( $response );

	return new WP_REST_Response(
		array(
			'success'        => $status >= 200 && $status < 300,
			'reach_status'   => $status,
			'reach_response' => json_decode( wp_remote_retrieve_body( $response ), true ),
		),
		200
	);
}

