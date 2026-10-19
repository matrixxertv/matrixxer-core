<?php
/* Matrixxer Core – Modul: Englisch: Kaufen-Button */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Matrixxer – Produktseiten: "Jetzt bestellen"-Buttons + englische Texte
 * WPCode: PHP-Snippet, "Überall ausführen".
 *
 * 1) Die Produktseiten im neuen Design haben Buttons mit href="#mx-kaufen".
 *    Ein Klick löst den Kaufbutton der Produktseite aus ("In den Warenkorb" / "Produkt kaufen" / "Buy product").
 *    Ist es ein Link (externes Produkt mit Digistore24-Link), geht es direkt dorthin.
 *    Ist es ein Button (Warenkorb), wird er ausgelöst. Gibt es keinen, scrollt die Seite zum Bestellbereich.
 *
 * 2) Auf ENGLISCHEN Produktseiten werden die deutschen Standardtexte unter dem Kaufbutton übersetzt
 *    (Bewertung, "Digitales Produkt, kein Versand ...", "Garantiert sicherer Checkout").
 *    Voraussetzung: Snippet "MENÜ DE EN" (mx_is_english_page).
 */
if ( ! defined( 'ABSPATH' ) ) { return; }

// ---------- 1) Buttons ----------
add_action( 'wp_footer', function () {
	if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) { return; }
	?>
<script>
(function(){
	document.addEventListener('click', function(e){
		var a = e.target.closest ? e.target.closest('a[href="#mx-kaufen"]') : null;
		if(!a){ return; }
		e.preventDefault();
		var b = document.querySelector('form.cart .single_add_to_cart_button, .single_add_to_cart_button');
		if(b){
			if(b.tagName === 'A' && b.href && b.href.slice(-1) !== '#'){ window.location.href = b.href; return; }
			b.click();
			return;
		}
		var f = document.querySelector('form.cart, .summary .price, .product-type-external');
		if(f){ f.scrollIntoView({behavior:'smooth', block:'center'}); }
	});
})();
</script>
	<?php
}, 99 );

// ---------- 2) Englische Texte ----------
function mx_en_product_texts( $html ) {
	$html = preg_replace( '/Bewertung:\s*([0-9]+),([0-9]+)\/5/u', 'Rating: $1.$2/5', $html );
	$html = preg_replace( '/\((\d+)\s*Rezensionen?\)/u', '($1 reviews)', $html );
	$map = array(
		'Digitales Produkt, kein Versand: Zugang per E-Mail, Inhalte direkt in deinem Konto.' => 'Digital product, no shipping: access by email, content directly in your account.',
		'Garantiert sicherer Checkout' => 'Guaranteed safe checkout',
		'Menge-Minus-Button'           => 'Decrease quantity',
		'Menge-Plus-Button'            => 'Increase quantity',
		'Produktmenge'                 => 'Product quantity',
	);
	return strtr( $html, $map );
}
add_action( 'template_redirect', function () {
	if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) { return; }
	if ( ! function_exists( 'mx_is_english_page' ) || ! mx_is_english_page() ) { return; }
	ob_start( 'mx_en_product_texts' );
}, 5 );
