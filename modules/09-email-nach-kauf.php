<?php
/* Matrixxer Core – Modul: E-Mail nach Kauf */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Hinweis auf "Mein Konto" oben in die "Bestellung abgeschlossen"-E-Mail
 * einfügen, statt nur ganz unten im Feld "Zusätzlicher Inhalt" (das dort kaum
 * jemand liest).
 *
 * Erscheint direkt unter dem E-Mail-Header/Logo, noch vor dem eigentlichen Text
 * ("Danke für deine Bestellung..." usw.).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'woocommerce_email_header', function ( $email_heading, $email ) {

	if ( ! is_a( $email, 'WC_Email' ) || 'customer_completed_order' !== $email->id ) {
		return;
	}

	$account_url = function_exists( 'wc_get_page_permalink' )
		? wc_get_page_permalink( 'myaccount' )
		: home_url( '/mein-konto/' );

	if ( ! $account_url ) {
		return;
	}

	echo '<p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#333333;font-family:Arial,sans-serif;">
		🌸 Liebe Seele, den Zugang zu Deinen Inhalten wie Onlinekurse, Aktivierungscodes für Transmissionen, Essenzen und LifeTimer und alle wichtigen Informationen findest Du in <a href="' . esc_url( $account_url ) . '" style="color:#a94438;font-weight:bold;text-decoration:underline;">Deinem Konto</a>. 🌸
	</p>';

}, 15, 2 );
