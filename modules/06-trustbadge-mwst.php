<?php
/* Matrixxer Core – Modul: Trust-Badge, MwSt., Haftungshinweis */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Verschiedene Ergänzungen auf Produktseiten
 * (Digistore24 Trust-Badge, MwSt-Hinweis, Haftungshinweis für Essenzen/Transmissionen)
 * + KI-Hinweis unter Beiträgen der Kategorie "matrixxer-youtube-blog" (ID 145)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// --- Digistore24 Trust-Badge ---
add_action( 'wp_footer', function () {
    // In der Community (alle Karten, Fenster, Reiter) gibt es kein Trust-Badge
    if ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) {
        echo '<style>.ds24b-ribbon,[id^="ds24b-"],a[href*="digistore24.com/trusted-badge"]{display:none!important}</style>';
        return;
    }
    ?>
    <!-- Begin of Digistore24 Trusted Badge Code -->
    <script type="text/javascript">(function(){var u=navigator.userAgent||"";var app=/wpmobile|wpmobileapp|; wv\)/i.test(u)||(/(iPhone|iPad|iPod)/.test(u)&&!/Safari/.test(u))||window.navigator.standalone===true||/(^|\s)mxapp(\s|$)/.test(document.documentElement.className)||/[?&]app=1/.test(location.search);if(app){document.documentElement.className+=" mxapp";}else{document.write('<scr'+'ipt type="text/javascript" src="https://www.digistore24.com/trusted-badge/35064/sumE09nTs5fPKA3/salespage"></scr'+'ipt>');}})();</script>
    <!-- End of Digistore24 Trusted Badge Code -->
    <?php
} );

// --- "inkl. MwSt." hinter jedem Produktpreis ---
add_filter( 'woocommerce_get_price_html', 'matrixxer_preis_zusatz_mwst', 100, 2 );
function matrixxer_preis_zusatz_mwst( $price, $product ) {
    if ( ! is_admin() ) {
        $price .= ' <span class="preis-zusatz">inkl. MwSt.</span>';
    }
    return $price;
}

// --- Haftungshinweis unten auf Essenz- und Transmissions-Produkten ---
// Slug von "Flux Transmissionen" bitte unter Produkte > Kategorien prüfen.
// Seiten im neuen Design (class="mxh") zeigen den Hinweis in der Bestell-Karte (Snippet "Produkt-Navigation"),
// alte Produktseiten wie bisher.
add_filter( 'the_content', 'matrixxer_essenz_disclaimer' );
function matrixxer_essenz_disclaimer( $content ) {
    if ( is_singular( 'product' ) && in_the_loop() && is_main_query()
        && has_term( array( 'energie-essenzen', 'flux-transmissionen' ), 'product_cat' ) ) {

        $text  = '<strong>Wichtiger Hinweis:</strong> Unsere Essenzen und Transmissionen beruhen auf energetischer und spiritueller Arbeit. ';
        $text .= 'Sie sind keine Arzneimittel oder Medizinprodukte, versprechen keine Heilung und ersetzen keine ärztliche oder psychotherapeutische Behandlung. ';
        $text .= 'Erfahrungen sind subjektiv und von Mensch zu Mensch verschieden; bei Beschwerden wende dich bitte an Ärzt:innen. ';
        $text .= '<a href="/kundeninformationen/">Mehr dazu in den Kundeninformationen</a>.';

        if ( false !== strpos( $content, 'class="mxh' ) ) {
            // Neues Design: Der Hinweis steht in der Bestell-Karte (Snippet "Produkt-Navigation")
            return $content;
        } else {
            $content .= '<hr><p><em>' . $text . '</em></p>';
        }
    }
    return $content;
}

// --- KI-Hinweis unter Beiträgen der Kategorie "matrixxer-youtube-blog" (ID 145) ---
add_filter( 'the_content', 'matrixxer_ki_hinweis_youtube_blog' );
function matrixxer_ki_hinweis_youtube_blog( $content ) {
    if ( is_singular( 'post' ) && has_term( 145, 'category' ) ) {
        $hinweis  = '<p style="font-size:0.85em;color:#888;margin-top:32px;">';
        $hinweis .= 'Dieser Artikel wurde KI-gestützt aus dem Transkript unseres YouTube-Videos erstellt.';
        $hinweis .= '</p>';
        $content .= $hinweis;
    }
    return $content;
}
