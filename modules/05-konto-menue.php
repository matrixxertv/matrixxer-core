<?php
/* Matrixxer Core – Modul: Mein-Konto-Menü */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: "Mein Konto" - eigene Tabs für Bonusbereich, Lifter-Kurse und Konto löschen,
 * plus feste Reihenfolge des Kontomenüs.
 * Der Reiter "Mein Mitglieder Portal" zeigt jetzt auch die Pakete "Fragen an FLUX".
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Eigene Endpoints registrieren
add_action( 'init', function () {
    add_rewrite_endpoint( 'delete-account', EP_ROOT | EP_PAGES );
    add_rewrite_endpoint( 'meine-zugaenge', EP_ROOT | EP_PAGES );
    add_rewrite_endpoint( 'meine-kurse', EP_ROOT | EP_PAGES );
} );

// Menüreihenfolge im Kontobereich festlegen
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
    return array(
        'dashboard'       => __( 'Dashboard', 'woocommerce' ),
        'edit-account'    => __( 'Account details', 'woocommerce' ),
        'orders'          => __( 'Meine Bestellungen', 'woocommerce' ),
        'meine-zugaenge'  => 'Mein Mitglieder Portal',
        'meine-kurse'     => 'Meine Kurse',
        'edit-address'    => __( 'Edit address', 'woocommerce' ),
        'delete-account'  => 'Konto löschen',
        'lost-password'   => __( 'Lost password', 'woocommerce' ),
        'customer-logout' => __( 'Log out', 'woocommerce' ),
    );
}, 999 );

// Tab: "Konto löschen"
add_action( 'woocommerce_account_delete-account_endpoint', function () {

    if (
        isset( $_POST['matrixxer_delete_account_confirm'], $_POST['matrixxer_delete_account_nonce'] )
        && wp_verify_nonce( $_POST['matrixxer_delete_account_nonce'], 'matrixxer_delete_account' )
    ) {
        $user_id = get_current_user_id();

        // Sicherheitshalber: Admins können sich hierüber nicht selbst löschen
        if ( $user_id && ! user_can( $user_id, 'manage_options' ) ) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
            wp_delete_user( $user_id );

            wp_logout();
            wp_safe_redirect( home_url( '/?konto-geloescht=1' ) );
            exit;
        }
    }
    ?>
    <div class="matrixxer-delete-account">
        <p><strong>Achtung:</strong> Wenn du dein Konto löschst, werden dein Zugang und dein Benutzerkonto dauerhaft entfernt. Das kann nicht rückgängig gemacht werden.</p>
        <form method="post">
            <?php wp_nonce_field( 'matrixxer_delete_account', 'matrixxer_delete_account_nonce' ); ?>
            <p>
                <label>
                    <input type="checkbox" name="matrixxer_delete_account_confirm" value="1" required>
                    Ich möchte mein Konto unwiderruflich löschen.
                </label>
            </p>
            <button type="submit" class="button" onclick="return confirm('Bist du sicher? Diese Aktion kann nicht rückgängig gemacht werden.');">
                Konto endgültig löschen
            </button>
        </form>
    </div>
    <?php
} );

// Tab: "Mein Mitglieder Portal" - LifterLMS-Mitgliedschaften + Fragen an FLUX
add_action( 'woocommerce_account_meine-zugaenge_endpoint', function () {
    if ( function_exists( 'mxabo_html' ) ) { echo mxabo_html(); }
    $flux = function_exists( 'mxff_account_html' ) ? mxff_account_html() : '';
    $mxk  = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( false, 'mx_bereich' ) : '';
    $nur  = isset( $_GET['nur'] ) ? sanitize_key( wp_unslash( $_GET['nur'] ) ) : '';
    if ( 'bereiche' === $nur ) { $flux = ''; } elseif ( 'flux' === $nur ) { $mxk = ''; }

    $membership_ids = array();
    if ( function_exists( 'llms_get_student' ) ) {
        $student = llms_get_student( get_current_user_id() );
        if ( $student ) {
            $result         = $student->get_enrollments( 'membership', array( 'status' => 'enrolled', 'limit' => 500 ) );
            $membership_ids = isset( $result['results'] ) ? $result['results'] : $result;
        }
    }

    if ( empty( $membership_ids ) && '' === $flux && '' === $mxk ) {
        echo '<p>Du hast aktuell noch keine freigeschalteten Inhalte.</p>';
        return;
    }

    echo $mxk;
    if ( ! empty( $membership_ids ) && '' === $mxk && '' === $nur ) {
        echo '<table class="woocommerce-orders-table"><thead><tr><th>Inhalt</th><th></th></tr></thead><tbody>';
        foreach ( $membership_ids as $membership_id ) {
            printf(
                '<tr><td>%1$s</td><td><a class="button" href="%2$s">Öffnen</a></td></tr>',
                esc_html( get_the_title( $membership_id ) ),
                esc_url( get_permalink( $membership_id ) )
            );
        }
        echo '</tbody></table>';
    }

    echo $flux;
} );

// Tab: "Meine Lifter Kurse" - LifterLMS-Kurse
add_action( 'woocommerce_account_meine-kurse_endpoint', function () {
    if ( function_exists( 'mxk_account_courses_html' ) ) {
        $mxk = mxk_account_courses_html( true, 'mx_kurs' );
        if ( '' !== $mxk ) { echo $mxk; return; }
    }
    if ( ! function_exists( 'llms_get_student' ) ) {
        echo '<p>Du bist aktuell in keinem Kurs eingeschrieben.</p>';
        return;
    }
    $student = llms_get_student( get_current_user_id() );
    if ( ! $student ) {
        echo '<p>Du bist aktuell in keinem Kurs eingeschrieben.</p>';
        return;
    }
    $result     = $student->get_enrollments( 'course', array( 'status' => 'enrolled', 'limit' => 500 ) );
    $course_ids = isset( $result['results'] ) ? $result['results'] : $result;
    if ( empty( $course_ids ) ) {
        echo '<p>Du bist aktuell in keinem Kurs eingeschrieben.</p>';
        return;
    }
    echo '<table class="woocommerce-orders-table"><thead><tr><th>Kurs</th><th></th></tr></thead><tbody>';
    foreach ( $course_ids as $course_id ) {
        printf(
            '<tr><td>%1$s</td><td><a class="button" href="%2$s">Zum Kurs</a></td></tr>',
            esc_html( get_the_title( $course_id ) ),
            esc_url( get_permalink( $course_id ) )
        );
    }
    echo '</tbody></table>';
} );
