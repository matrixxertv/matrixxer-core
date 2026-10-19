<?php
/* Matrixxer Core – Modul: Top-Leiste */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer – schmale Top-Leiste (Version 5: haengt direkt unter dem Header (ein zusammenhaengender Block), Newsletter-Knopf ersetzt durch "Kostenlos starten", am Handy/Tablet ausgeblendet).
 * WPCode: "PHP-Snippet", Ort: "Überall ausführen".
 * Ersetzt Version 2/3/4 (die alte bitte deaktivieren!).
 *
 * Erscheint oberhalb des Inhalts auf:
 *  - allen Seiten im neuen Design (Klasse "mxh")
 *  - Blog-Artikeln, Blog-Übersicht und Kategorie-Seiten (deutsch)
 *  - Produktseiten, Shop und Produkt-Kategorien (deutsch)
 * Nicht auf: englischen Inhalten, Warenkorb, Kasse, Konto, Rechtsseiten, Kursen.
 */
add_action( 'astra_content_before', 'mx_topbar_render' );

function mx_topbar_is_english_term_context() {
	$en_cat  = array( 'english', 'flux-channeling-english', 'ufos-aliens-english', 'matrixxer-youtube-blog-english' );
	$en_pcat = array( 'energy-essences', 'flux-transmissions' );

	if ( is_singular( 'post' ) && has_term( $en_cat, 'category' ) ) { return true; }
	if ( is_singular( 'product' ) && has_term( $en_pcat, 'product_cat' ) ) { return true; }
	if ( is_category( $en_cat ) ) { return true; }
	if ( is_tax( 'product_cat', $en_pcat ) ) { return true; }
	return false;
}

function mx_topbar_should_show() {

	if ( is_admin() || is_404() || is_feed() ) { return false; }
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) { return false; }
	if ( mx_topbar_is_english_term_context() ) { return false; }
	// Englische Seiten (Erkennung aus dem Menue-Snippet): keine Top-Leiste.
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) { return false; }

	// Seiten: nur im neuen Design (Klasse mxh), nicht englisch.
	if ( is_page() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		if ( preg_match( '/(^|-)en$/', $slug ) ) { return false; }
		$content = get_post_field( 'post_content', get_queried_object_id() );
		return ( false !== strpos( $content, 'class="mxh"' ) ) || ( function_exists( 'is_shop' ) && is_shop() );
	}

	// Blog: Artikel, Übersicht, Kategorien, Tags, Suche, Archive.
	if ( is_singular( 'post' ) || is_home() || is_category() || is_tag() || is_author() || is_date() || is_search() ) {
		return true;
	}

	// Shop: Produktseiten, Shop-Übersicht, Produkt-Kategorien.
	if ( is_singular( 'product' ) || is_post_type_archive( 'product' ) || is_tax( array( 'product_cat', 'product_tag' ) ) ) {
		return true;
	}

	return false;
}

function mx_topbar_render() {

	if ( ! mx_topbar_should_show() ) { return; }

	// Name, Adresse, Hervorgehoben (true = rote Schaltfläche)
	$items = array(
		array( 'Kostenlos starten', home_url( '/kostenlose-angebote/' ),             true ),
		array( 'Blog',           home_url( '/blog-2/' ),                              false ),
		array( 'Matrix Wissen',  home_url( '/matrix-wissen/' ),                       false ),
		array( 'Lernvideos',     home_url( '/matrixxer-youtube-videos-uebersicht/' ), false ),
		array( 'Essenzen',       home_url( '/matrixxer-energie-essenzen/' ),          false ),
		array( 'Essenz-Test',    home_url( '/welche-essenz-passt-zu-mir/' ),          false ),
		array( 'Masterprotokoll', home_url( '/essenzen-masterprotokoll/' ),           false ),
		array( 'Geld verdienen', home_url( '/partner-anmeldung/' ),                   false ),
	);

	$here = trailingslashit( strtok( ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ), '?' ) );

	echo '<style>'
	. '.mxtb{width:100%;max-width:1200px;margin:0 auto;padding:0 12px;box-sizing:border-box}'
	. '.mxtb-in{display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;padding:10px 14px 12px;border-radius:0 0 24px 24px;background:radial-gradient(500px 120px at 90% 0,rgba(124,77,255,.4),transparent 70%),#0b0720;border-top:1px solid rgba(255,255,255,.1)}'
	. '@media(min-width:922px){body:has(.mxtb) .ast-primary-header-bar{border-radius:0!important}}'
	. '.mxtb .mxtb-a{display:inline-block;flex:0 0 auto;padding:8px 16px;border-radius:999px;color:#e6e1ff!important;font-size:14px;font-weight:600;text-decoration:none!important;line-height:1.2;transition:background .15s}'
	. '.mxtb .mxtb-a:hover{background:rgba(255,255,255,.12)}'
	. '.mxtb .mxtb-a.is-here{background:rgba(255,255,255,.16);color:#fff!important}'
	. '.mxtb .mxtb-cta{background:linear-gradient(135deg,#d03a38,#a62523);color:#fff!important;margin-right:6px}'
	. '.mxtb .mxtb-cta:hover{filter:brightness(1.1);background:linear-gradient(135deg,#d03a38,#a62523)}'
	. '@media(max-width:921px){.mxtb{display:none!important}}'
	. '@media(max-width:640px){.mxtb-in{gap:4px;padding:8px}.mxtb .mxtb-a{padding:7px 12px;font-size:13px}.mxtb .mxtb-cta{margin-right:0}}'
	. '</style>';

	echo '<nav class="mxtb" aria-label="Schnellzugriff"><div class="mxtb-in">';
	foreach ( $items as $it ) {
		$cls = 'mxtb-a';
		if ( $it[2] ) { $cls .= ' mxtb-cta'; }
		if ( trailingslashit( $it[1] ) === $here ) { $cls .= ' is-here'; }
		echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>';
	}
	echo '</div></nav>';
}
