<?php
/* Matrixxer Core – Modul: Shop-Kategorieleiste & Empfehlungen */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Navigationsleiste auf Produktseiten im neuen Design
 *
 * Zeigt über dem Produkt eine schmale Leiste mit "Zurück zum Shop" und den Kategorien
 * (Essenzen, Transmissionen, Kurse, Coaching bzw. die englischen Entsprechungen).
 * Erscheint nur bei Produkten, deren Beschreibung das neue Design (class="mxh") enthält.
 * Die Kategorie, in der das Produkt liegt, ist hervorgehoben.
 * Im Kopfbereich der Seite (über dem Bestell-Button) erscheinen automatisch Sterne, Bewertungen und Preis, live aus WooCommerce.
 *   Optional manuell platzieren mit dem Shortcode [mx_produkt_info]. Steht er im Text, wird nichts automatisch eingefügt.
 * Die Bestell-Box (Button, Checkout-Siegel, Affiliate-Feld, Essenz-Finder) wird unter dem Seiteninhalt wieder eingeblendet.
 * In dieselbe Karte kommen der Affiliate-Link-Generator (Funktion matrixxer_affiliate_promolink_generator) und der Haftungshinweis für Essenzen/Transmissionen.
 * Unten erscheint zusätzlich der Block "Das könnte dich auch interessieren" mit bis zu 4 Produkten derselben Kategorie.
 *
 * WPCode: PHP-Snippet, "Überall ausführen". Braucht kein weiteres Plugin.
 * Kategorien ändern: unten in mxpn_items() Einträge ergänzen oder entfernen.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function mxpn_is_en() {
	return function_exists( 'mx_is_english_page' ) && mx_is_english_page();
}

/* Kategorien: Anzeigename => array( mögliche Slugs, mögliche Namen ) */
function mxpn_items( $en ) {
	if ( $en ) {
		return array(
			'Essences'      => array( array( 'energy-essences' ), array( 'Energy Essences' ) ),
			'Transmissions' => array( array( 'flux-transmissions' ), array( 'FLUX Transmissions' ) ),
			'Courses'       => array( array( 'online-courses' ), array( 'Online Courses' ) ),
			'Free'          => array( array( 'free-kostenlose', 'free-products', 'free' ), array( 'FREE', 'Free' ) ),
		);
	}
	return array(
		'Essenzen'      => array( array( 'energie-essenzen' ), array( 'Energie Essenzen' ) ),
		'Transmissionen'=> array( array( 'flux-transmissionen' ), array( 'Flux Transmissionen' ) ),
		'Kurse'         => array( array( 'onlinekurse' ), array( 'Onlinekurse' ) ),
		'Coaching'      => array( array( 'coaching-training', 'coaching-und-training' ), array( 'Coaching & Training' ) ),
		'Kostenlos'     => array( array( 'free-kostenlose', 'free' ), array( 'FREE', 'Free' ) ),
	);
}

function mxpn_term( $slugs, $names ) {
	foreach ( $slugs as $s ) {
		$t = get_term_by( 'slug', $s, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) return $t;
	}
	foreach ( $names as $n ) {
		$t = get_term_by( 'name', $n, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) return $t;
	}
	return null;
}

function mxpn_shop_url( $en ) {
	if ( $en ) {
		$p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => 'mx_english_products', 'numberposts' => 1 ) );
		if ( $p ) return get_permalink( $p[0] );
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
}

add_action( 'woocommerce_before_single_product', function () {
	global $post;
	if ( ! $post || false === strpos( (string) $post->post_content, 'class="mxh' ) ) return;

	// Affiliate-Link-Generator: die Original-Position (Bildergalerie) ist im neuen Design ausgeblendet, daher dort entfernen und in der Bestell-Karte neu ausgeben
	remove_action( 'woocommerce_product_thumbnails', 'matrixxer_affiliate_promolink_generator', 30 );

	$en   = mxpn_is_en();
	$mine = wp_get_post_terms( $post->ID, 'product_cat', array( 'fields' => 'ids' ) );
	$mine = is_array( $mine ) ? $mine : array();

	/* Bestell-Karte wieder einblenden: Button, Checkout-Siegel, Essenz-Finder-Link
	   (plus Affiliate-Generator und Haftungshinweis, siehe unten). Eine Karte unter dem Seiteninhalt. */
	$h  = '<style>body.single-product:has(.mxh) div.product{display:flex!important;flex-direction:column!important}'
		. 'html body.single-product:has(.mxh) div.product .woocommerce-tabs{order:1!important}'
		. 'html body.single-product:has(.mxh) div.product div.summary.entry-summary{display:block!important;order:2!important;float:none!important;width:calc(100% - 24px)!important;max-width:1176px!important;align-self:center!important;margin:0 auto 24px!important;padding:24px 28px!important;box-sizing:border-box!important;background:#fff!important;border:1px solid #e4e0f2!important;border-radius:20px!important;color:#14112b!important}'
		. 'html body.single-product:has(.mxh) div.product div.summary .product_title,html body.single-product:has(.mxh) div.product div.summary p.price,html body.single-product:has(.mxh) div.product div.summary .woocommerce-product-rating,html body.single-product:has(.mxh) div.product div.summary .woocommerce-product-details__short-description,html body.single-product:has(.mxh) div.product div.summary .product_meta{display:none!important}'
		. 'html body.single-product:has(.mxh) .ast-single-entry-banner{display:none!important}'
		. 'html body.single-product:has(.mxh) div.product>.related.products,html body.single-product:has(.mxh) div.product>.upsells.products{order:5!important;width:calc(100% - 24px)!important;max-width:1176px!important;align-self:center!important;margin:0 auto 24px!important}'
		. 'html body.single-product:has(.mxh) div.product .mxsf-hint{order:3!important;display:block!important;width:calc(100% - 24px)!important;max-width:1176px!important;align-self:center!important;box-sizing:border-box!important;margin:0 auto 24px!important;padding:16px 28px!important;background:#fff!important;border:1px solid #e4e0f2!important;border-radius:20px!important;color:#14112b!important;text-align:center}'
		. 'html body.single-product:has(.mxh) div.product .mxsf-hint a{color:#8f2323!important;font-weight:700}'
		. '.mxsb-sec{margin-top:22px;padding-top:18px;border-top:1px solid #e4e0f2;clear:both}.mxsb-aff>div{margin-top:0!important}.mxsb-hint{margin:0;font-size:.9rem;line-height:1.6;color:#4d4a63}.mxsb-hint a{color:#8f2323;font-weight:700}</style>';
	$h .= '<style>.mxpn{max-width:1200px;margin:0 auto;padding:14px 12px 0;display:flex;flex-wrap:nowrap;gap:6px;align-items:flex-end;font-size:15px;overflow-x:auto;scrollbar-width:none;position:relative;z-index:1}.mxpn::-webkit-scrollbar{display:none}.mxpn a{flex:none;white-space:nowrap;display:inline-block;padding:12px 20px 13px;border-radius:14px 14px 0 0;text-decoration:none!important;font-weight:600;line-height:1.2;border:1px solid rgba(124,77,255,.35);border-bottom:0;background:#14102e;color:#c9c3ee!important;transition:background .15s,color .15s}.mxpn a:hover{background:#2a1d66;color:#fff!important}.mxpn a.mxpn-back{background:linear-gradient(135deg,#d03a38,#a62523);border-color:transparent;color:#fff!important}.mxpn a.mxpn-on{background:#0b0720;border-color:#7c4dff;color:#fff!important;box-shadow:inset 0 3px 0 #7c4dff}.mxpn .mxpn-sep{flex:1 1 20px}.mxpn .mxpn-sel{display:none}html body.single-product:has(.mxh) .mxh{padding-top:0!important}html body.single-product:has(.mxh) .mxh>section:first-child{margin-top:0!important;border-top-left-radius:0!important;border-top-right-radius:0!important}@media(max-width:700px){.mxpn{font-size:14px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);overflow:visible;gap:8px;padding:12px 12px 10px;align-items:stretch}.mxpn a{display:none}.mxpn a.mxpn-back{display:flex;align-items:center;justify-content:center;text-align:center;min-height:44px;padding:8px 10px;border-radius:14px;border-color:transparent}.mxpn .mxpn-sel{display:block;width:100%;min-height:44px;box-sizing:border-box;padding:8px 34px 8px 14px;border-radius:14px;border:1px solid rgba(124,77,255,.55);background:#14102e url("data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2214%22 height=%229%22 viewBox=%220 0 14 9%22%3E%3Cpath d=%22M1 1l6 6 6-6%22 fill=%22none%22 stroke=%22%23c9c3ee%22 stroke-width=%222%22 stroke-linecap=%22round%22/%3E%3C/svg%3E") no-repeat right 12px center;color:#fff;font:inherit;font-weight:600;-webkit-appearance:none;appearance:none}.mxpn .mxpn-sep{display:none}html body.single-product:has(.mxh) .mxh>section:first-child{border-top-left-radius:18px!important;border-top-right-radius:18px!important}}</style>';
	$h .= '<nav class="mxpn" aria-label="' . esc_attr( $en ? 'Shop navigation' : 'Shop-Navigation' ) . '">';
	$h .= '<a class="mxpn-back" href="' . esc_url( mxpn_shop_url( $en ) ) . '">&larr; ' . esc_html( $en ? 'Back to shop' : 'Zurück zum Shop' ) . '</a>';
	$h .= '<span class="mxpn-sep"></span>';
	$opts = '<option value="' . esc_url( mxpn_shop_url( $en ) ) . '">' . esc_html( $en ? 'Shop overview' : 'Shop Übersicht' ) . '</option>';
	foreach ( mxpn_items( $en ) as $label => $def ) {
		$t = mxpn_term( $def[0], $def[1] );
		if ( ! $t ) continue;
		$link = get_term_link( $t );
		if ( is_wp_error( $link ) ) continue;
		if ( $en ) {
			// Englisch: Reiter fuehren auf den englischen Shop und filtern dort (die Kategorie-Archive zeigen keine Produkte)
			$link = mxpn_shop_url( true ) . '#cat=' . $t->slug;
		}
		$on = in_array( (int) $t->term_id, array_map( 'intval', $mine ), true );
		$h .= '<a href="' . esc_url( $link ) . '"' . ( $on ? ' class="mxpn-on" aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
		$opts .= '<option value="' . esc_url( $link ) . '"' . ( $on ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
	}
	// Handy: ein Auswahlmenü statt mehrerer Reihen (am Computer ausgeblendet)
	$h .= '<select class="mxpn-sel" aria-label="' . esc_attr( $en ? 'Shop categories' : 'Shop-Bereiche' ) . '" onchange="if(this.value){location.href=this.value;}">' . $opts . '</select>';
	$h .= '</nav>';

	echo $h;
}, 5 );

/* ---- Unten: "Das könnte dich auch interessieren" ------------------ */
add_action( 'woocommerce_after_single_product', function () {
	global $post;
	if ( ! $post || false === strpos( (string) $post->post_content, 'class="mxh' ) || ! function_exists( 'wc_get_products' ) ) return;

	$en    = mxpn_is_en();
	$slugs = wp_get_post_terms( $post->ID, 'product_cat', array( 'fields' => 'slugs' ) );
	if ( empty( $slugs ) || is_wp_error( $slugs ) ) return;

	$list = wc_get_products( array(
		'status'  => 'publish',
		'limit'   => 12,
		'exclude' => array( $post->ID ),
		'category'=> $slugs,
		'orderby' => 'rand',
	) );
	$cards = array();
	foreach ( $list as $p ) {
		if ( ! $p->is_visible() ) continue;
		$img   = get_the_post_thumbnail_url( $p->get_id(), 'woocommerce_thumbnail' );
		$title = trim( explode( ':', html_entity_decode( wp_strip_all_tags( $p->get_name() ) ) )[0] );
		$short = wp_trim_words( wp_strip_all_tags( $p->get_short_description() ), 16, '…' );
		$price = wp_strip_all_tags( html_entity_decode( $p->get_price_html() ) );
		$cards[] = '<a class="mxpm-card" href="' . esc_url( get_permalink( $p->get_id() ) ) . '">'
			. ( $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $title ) . '" loading="lazy">' : '' )
			. '<span class="mxpm-b"><strong>' . esc_html( $title ) . '</strong>'
			. ( $short ? '<span class="mxpm-d">' . esc_html( $short ) . '</span>' : '' )
			. ( $price ? '<span class="mxpm-p">' . esc_html( $price ) . '</span>' : '' )
			. '<span class="mxpm-go">' . esc_html( $en ? 'View' : 'Ansehen' ) . ' &rarr;</span></span></a>';
		if ( count( $cards ) >= 4 ) break;
	}
	if ( ! $cards ) return;

	echo '<style>.mxpm{max-width:1200px;margin:30px auto 20px;padding:0 12px}.mxpm h2{color:#fff;font-size:clamp(22px,3vw,30px);margin:0 0 16px}.mxpm-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}.mxpm-card{display:flex;flex-direction:column;background:#fff;border:1px solid #e4e0f2;border-radius:18px;overflow:hidden;text-decoration:none!important;color:#14112b!important;box-shadow:0 4px 18px rgba(30,20,80,.12);transition:transform .15s,box-shadow .15s}.mxpm-card:hover{transform:translateY(-3px);box-shadow:0 10px 28px rgba(124,77,255,.35)}.mxpm-card img{width:100%;height:auto;display:block;aspect-ratio:1/1;object-fit:cover}.mxpm-b{display:flex;flex-direction:column;gap:6px;padding:14px 16px 16px;flex:1}.mxpm-b strong{font-size:1.05rem;line-height:1.25}.mxpm-d{font-size:.9rem;color:#4d4a63;line-height:1.4}.mxpm-p{font-weight:700;color:#8f2323}.mxpm-go{margin-top:auto;font-weight:700;color:#5b34d1}@media(max-width:900px){.mxpm-grid{grid-template-columns:repeat(2,1fr)}}@media(max-width:480px){.mxpm-grid{grid-template-columns:1fr}}</style>';
	echo '<section class="mxpm" aria-label="' . esc_attr( $en ? 'You might also like' : 'Das könnte dich auch interessieren' ) . '"><h2>' . esc_html( $en ? 'You might also like' : 'Das könnte dich auch interessieren' ) . '</h2><div class="mxpm-grid">' . implode( '', $cards ) . '</div></section>';
}, 20 );

/* ---- Sterne, Bewertungen und Preis im Kopfbereich (live aus WooCommerce) ---- */
function mxpn_info_html( $product_id ) {
	$pr = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
	if ( ! $pr ) return '';
	$en    = mxpn_is_en();
	$cnt   = (int) $pr->get_review_count();
	$avg   = (float) $pr->get_average_rating();
	$price = $pr->get_price_html();
	if ( $cnt < 1 && ! $price ) return '';

	$h  = '<style>.mxhi{margin:0 0 18px;color:#fff}.mxhi-r{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;font-size:1rem;margin:0 0 8px}.mxhi-r .star-rating{margin:0;float:none;color:#f5b301}.mxhi-p{font-size:clamp(24px,3.2vw,34px);font-weight:800;line-height:1.2}.mxhi-p *{color:#fff!important}.mxhi-p .preis-zusatz,.mxhi-p small{font-size:.45em;font-weight:500;color:#d8d3f5!important}.mxhi-p del{opacity:.6}.mxhi-p ins{text-decoration:none}</style>';
	$h .= '<div class="mxhi">';
	if ( $cnt > 0 ) {
		$h .= '<div class="mxhi-r">' . wc_get_rating_html( $avg, $cnt ) . '<span>' . esc_html( number_format_i18n( $avg, 1 ) ) . ' ' . esc_html( $en ? 'of 5' : 'von 5' ) . ' &ndash; ' . esc_html( $cnt ) . ' ' . esc_html( _n( $en ? 'review' : 'Bewertung', $en ? 'reviews' : 'Bewertungen', $cnt ) ) . '</span></div>';
	}
	if ( $price ) {
		$h .= '<div class="mxhi-p">' . $price . '</div>';
	}
	return $h . '</div>';
}

add_shortcode( 'mx_produkt_info', function () {
	return mxpn_info_html( get_the_ID() );
} );

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'product' ) || ! in_the_loop() || ! is_main_query() ) return $content;
	if ( false === strpos( $content, 'class="mxh' ) || false !== strpos( $content, '[mx_produkt_info]' ) ) return $content;
	$marker = '<p><a class="mxh-btn"';
	$pos    = strpos( $content, $marker );
	if ( false === $pos ) return $content;
	$info = mxpn_info_html( get_the_ID() );
	if ( '' === $info ) return $content;
	return substr( $content, 0, $pos ) . $info . substr( $content, $pos );
}, 9 );

/* ---- In die Bestell-Karte: Affiliate-Link-Generator und Haftungshinweis ---- */
add_action( 'woocommerce_single_product_summary', function () {
	global $post;
	if ( ! $post || false === strpos( (string) $post->post_content, 'class="mxh' ) ) return;

	if ( function_exists( 'matrixxer_affiliate_promolink_generator' ) ) {
		ob_start();
		matrixxer_affiliate_promolink_generator();
		$aff = ob_get_clean();
		if ( '' !== trim( $aff ) ) echo '<div class="mxsb-sec mxsb-aff">' . $aff . '</div>';
	}

	if ( has_term( array( 'energie-essenzen', 'flux-transmissionen' ), 'product_cat', $post->ID ) ) {
		echo '<div class="mxsb-sec"><p class="mxsb-hint"><strong>Wichtiger Hinweis:</strong> Unsere Essenzen und Transmissionen beruhen auf energetischer und spiritueller Arbeit. Sie sind keine Arzneimittel oder Medizinprodukte, versprechen keine Heilung und ersetzen keine ärztliche oder psychotherapeutische Behandlung. Erfahrungen sind subjektiv und von Mensch zu Mensch verschieden; bei Beschwerden wende dich bitte an Ärzt:innen. <a href="/kundeninformationen/">Mehr dazu in den Kundeninformationen</a>.</p></div>';
	}
}, 100 );

// ---------------------------------------------------------------------------
// Shop: neue Produkte (aus den letzten 3 Monaten) stehen ganz vorne, das neueste zuerst.
// Gilt für die Shop-Seite, die Kategorien und eingebettete Produktlisten, solange niemand selbst eine Sortierung wählt.
// ---------------------------------------------------------------------------
function mxpn_neu_tage() { return (int) apply_filters( 'mxpn_neu_tage', 92 ); }
add_action( 'woocommerce_product_query', function ( $q ) {
	if ( is_admin() || isset( $_GET['orderby'] ) || $q->is_search() ) { return; }
	$q->set( 'mx_neu_vorn', 1 );
}, 30 );
add_filter( 'woocommerce_shortcode_products_query', function ( $args, $atts = array(), $type = '' ) {
	if ( ! in_array( $type, array( 'products', 'product_category', 'product' ), true ) || ! empty( $atts['ids'] ) || ! empty( $atts['skus'] ) ) { return $args; }
	if ( function_exists( 'is_product' ) && is_product() ) { return $args; }
	$args['mx_neu_vorn'] = 1;
	return $args;
}, 30, 3 );
add_filter( 'posts_clauses', function ( $c, $q ) {
	if ( ! $q->get( 'mx_neu_vorn' ) ) { return $c; }
	global $wpdb;
	$ab  = gmdate( 'Y-m-d H:i:s', time() - mxpn_neu_tage() * DAY_IN_SECONDS );
	$neu = $wpdb->prepare( "( {$wpdb->posts}.post_date_gmt >= %s )", $ab );
	$c['orderby'] = "$neu DESC, CASE WHEN $neu THEN {$wpdb->posts}.post_date_gmt END DESC" . ( '' !== trim( (string) $c['orderby'] ) ? ', ' . $c['orderby'] : '' );
	return $c;
}, 30, 2 );

// Sprungmarke "#kaufen": Die Knöpfe "Mentor Portal sichern" in der Produktbeschreibung springen zur Bestell-Karte (nur Seiten im neuen Design)
add_action( 'woocommerce_single_product_summary', function () {
	global $post;
	if ( ! $post || false === strpos( (string) $post->post_content, 'class="mxh' ) ) return;
	echo '<span id="kaufen" style="display:block;height:0;scroll-margin-top:90px"></span>';
}, 1 );
