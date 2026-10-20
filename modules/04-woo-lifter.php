<?php
/* Matrixxer Core – Modul: WooCommerce → LifterLMS */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Automatische Einschreibung in die passenden LifterLMS-Mitgliedschaften/Kurse
 * je nach gekauftem WooCommerce-Produkt.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function matrixxer_enroll_lifter_members( $order ) {
    if ( ! $order instanceof WC_Order ) {
        $order = wc_get_order( $order );
    }
    if ( ! $order ) return;
    // Neues Kurssystem hat Vorrang: sobald Produkte dort zugeordnet sind, kein LifterLMS mehr.
    if ( function_exists( 'mxk_order_paid' ) && (array) get_option( 'mxk_produkte', array() ) ) {
        return;
    }

    $paid_statuses = array( 'completed', 'processing' );
    if ( ! in_array( $order->get_status(), $paid_statuses, true ) ) return;

    if ( ! function_exists( 'llms_enroll_student' ) ) return;

    $user_id = $order->get_customer_id();
    if ( ! $user_id ) {
        $user    = get_user_by( 'email', $order->get_billing_email() );
        $user_id = $user ? $user->ID : 0;
    }
    if ( ! $user_id ) return;

    // --- Essenz-Produkte -> "Der neue Bonusbereich" ---
    $essenz_product_ids = array(
        20793, 24278, 20307, 21800, 21801, 23995, 16099, 21803, 20349, 21101,
        20336, 21266, 20331, 20774, 20323, 20773, 21646, 23999, 19784, 15932,
        15942, 20797, 27853,
    );
    $essenz_membership_id = 33411;

    // --- Light Reset / Change NOW / Lifetimer / Transmissionen / migrierte Kurse: je eigenes Ziel ---
    $product_to_membership = array(
        28749 => 33485, // Light Reset
        25799 => 33489, // Change NOW
        32762 => 33483, // Lifetimer (Flux Infinity Portal)

        // Flux-Transmissionen (fallback, falls Kategorie noch nicht gepflegt ist)
        28744 => 33492,
        28742 => 33492,
        28738 => 33492,
        28729 => 33492,
        28730 => 33492,

        // Kurse (MasterStudy -> LifterLMS Migration)
        26805 => 33601, // Online Campus
        27811 => 33529, // Kostenloser Kurs: Was ist die Matrix
        26829 => 33901, // Der Deep State
        26810 => 33850, // Zirbeldrüse aktivieren
        26822 => 33808, // Spirituelle Dissoziation
        26807 => 33723, // Raus aus der Matrix
        26819 => 33892, // Hinter den Kulissen der Matrix
        26826 => 33420, // Astralreisen 1 Monroe
        26824 => 33948, // Astralreisen 2 Carrol
    );

    // Zukünftige Transmissionen: über Produktkategorie erkannt
    $transmission_membership_id = 33492;
    $transmission_category_slug = 'transmission'; // ggf. an echten Slug anpassen

    $memberships_to_enroll = array();

    foreach ( $order->get_items() as $item ) {
        $product_id = (int) $item->get_product_id();

        if ( in_array( $product_id, $essenz_product_ids, true ) ) {
            $memberships_to_enroll[ $essenz_membership_id ] = true;
        }
        if ( isset( $product_to_membership[ $product_id ] ) ) {
            $memberships_to_enroll[ $product_to_membership[ $product_id ] ] = true;
        }
        if ( has_term( $transmission_category_slug, 'product_cat', $product_id ) ) {
            $memberships_to_enroll[ $transmission_membership_id ] = true;
        }
    }

    foreach ( array_keys( $memberships_to_enroll ) as $membership_id ) {
        llms_enroll_student( $user_id, $membership_id, 'digistore24_webhook' );
    }
}

add_action( 'woocommerce_new_order', function ( $order_id, $order = null ) {
    matrixxer_enroll_lifter_members( $order_id );
}, 10, 2 );

add_action( 'woocommerce_order_status_changed', function ( $order_id, $status_from, $status_to, $order ) {
    matrixxer_enroll_lifter_members( $order );
}, 10, 4 );
