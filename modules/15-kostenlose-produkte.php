<?php
/* Matrixxer Core – Modul: Kostenlose Produkte & Login-Hinweise */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Kostenlose Produkte (Button-Text) + Hilfetext auf der Login-Seite.
 * Als PHP-Snippet in WPCode einfuegen (Ort: Ueberall ausfuehren).
 * Hinweis: Die Box mit Bewertung und "3 Schritten" ueber dem Button wurde entfernt,
 * weil die neuen Produktseiten diese Infos selbst enthalten.
 */

// Ab hier: Support-E-Mail fuer den Hilfetext (Standard: die Admin-E-Mail der Website). Bei Bedarf austauschen.
function mx_support_mail() {
	return get_option( 'admin_email' );
}

// Ist das Produkt kostenlos (Preis 0)?
function mx_is_free_product( $product ) {
	return $product && '' !== $product->get_price() && 0.0 === (float) $product->get_price();
}

// 1) Button-Text: "Produkt kaufen" -> "Jetzt kostenlos starten" (nur bei kostenlosen Produkten)
add_filter( 'woocommerce_product_single_add_to_cart_text', function ( $text, $product ) {
	return mx_is_free_product( $product ) ? 'Jetzt kostenlos starten' : $text;
}, 20, 2 );

add_filter( 'woocommerce_product_add_to_cart_text', function ( $text, $product ) {
	return mx_is_free_product( $product ) ? 'Kostenlos starten' : $text;
}, 20, 2 );

// Sicherheitsnetz, falls ein Plugin den Button-Text selbst setzt und den Filter umgeht.
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! mx_is_free_product( $product ) ) {
		return;
	}
	echo '<script>document.querySelectorAll(".single_add_to_cart_button").forEach(function(b){if(/kaufen/i.test(b.textContent)){b.textContent="Jetzt kostenlos starten";}});</script>';
} );

// 2) Hilfetext auf der Login-Seite, UNTERHALB des Anmeldeformulars (nur sichtbar, wenn man NICHT eingeloggt ist)
add_action( 'woocommerce_after_customer_login_form', function () {
	$mail = mx_support_mail();
	?>
	<div class="mx-login-help" style="border:1px solid #d3b574;background:rgba(211,181,116,.12);border-radius:8px;padding:14px 18px;margin:24px 0 0;">
		<p style="margin:0 0 8px;font-weight:bold;">Zugang zu deinen Kursen und Inhalten</p>
		<ul style="margin:0 0 0 18px;padding:0;">
			<li>Nach deiner Bestellung bekommst du eine E-Mail mit deinen Zugangsdaten (bitte auch im Spam-Ordner nachsehen). Melde dich hier mit der E-Mail-Adresse an, mit der du bestellt hast.</li>
			<li>Passwort vergessen? Nutze den Link &bdquo;Passwort vergessen?&ldquo; unter dem Anmeldeformular.</li>
			<li>Keinen Zugang erhalten? Schreib uns kurz an <a href="mailto:<?php echo esc_attr( $mail ); ?>"><?php echo esc_html( $mail ); ?></a> mit der E-Mail-Adresse deiner Bestellung.</li>
		</ul>
	</div>
	<?php
} );
