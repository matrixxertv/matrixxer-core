<?php
/* Matrixxer Core – Modul: Shop neu (Übersicht, Masterprotokoll, Bereiche) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: neuer Shop (deutsch).
 *
 * Shop-Übersicht (/shop/), von oben nach unten:
 *   1. Basic: die wichtigsten Produkte für den Einstieg (Reihenfolge und Auswahl im Produkt unter Allgemein,
 *      Feld "Shop-Kopf (Basic): Position"; einmal automatisch vorbelegt: VitaZen, UltiMate, Harmonix,
 *      Mentor Portal, Fragen an FLUX, Ruhepol)
 *   2. Neueste Produkte (automatisch, ohne die Basic-Produkte und ohne kostenlose)
 *   3. Alle Bereiche als Kacheln (Essenzen, Transmissionen, Kurse, Coaching, Kostenlos, Masterprotokoll)
 *   4. Je ein Bereich nur mit seinen Produkten: Essenzen, Transmissionen, Kurse, Coaching, Kostenlos
 *
 * Essenzen-Seite (/produkt-kategorie/energie-essenzen/): die Essenzen stehen in den Stufen des
 * Masterprotokolls (Phase 1 und 2, Phase 3, Phase 4, Phase 5, Begleitend), alle übrigen unter "Weitere Essenzen".
 * Alle anderen Kategorie-Seiten zeigen ihre Produkte im selben Kachel-Stil.
 *
 * Die Registerkarten oben (Modul 29) und die Produktseiten bleiben unverändert. Englischer Shop: unverändert.
 */

/* ---------- Hilfen ---------- */

function mxshn_norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' );
	if ( function_exists( 'remove_accents' ) ) { $s = remove_accents( $s ); }
	return preg_replace( '/[^a-z0-9]/', '', strtolower( $s ) );
}

/* Stufen des Masterprotokolls: Schlüssel => array( Überschrift, Zeile, Namen (normalisiert), Farbe, Pastell ) */
function mxshn_protokoll() {
	return array(
		'p12' => array( 'Phase 1 und 2 nach Masterprotokoll', 'Einführung und Integration, Woche 1 bis 8', array( 'ultimate', 'omniguard', 'mindshift', 'harmonix' ), '#7c5cc4', '#f3effb' ),
		'p3'  => array( 'Phase 3 nach Masterprotokoll', 'Seelencodierung und Persönlichkeit, ab Monat 3', array( 'medicon', 'chakrastar', 'selfmastery', 'cosmiclove', 'goddessglow' ), '#3f6fb5', '#ecf2fa' ),
		'p4'  => array( 'Phase 4 nach Masterprotokoll', 'Spezialmodule', array( 'loveeros', 'psychicpower', 'speechcraft', 'richrise', 'holistix', 'holistics' ), '#2a8c8c', '#e9f5f5' ),
		'p5'  => array( 'Phase 5 nach Masterprotokoll', 'Abschluss, wenn du dich bereit fühlst', array( 'offmatrix', 'allonesoul' ), '#b05d7e', '#f9edf2' ),
		'beg' => array( 'Begleitend nach Masterprotokoll', 'Jederzeit, zu jeder Phase', array( 'elementum', 'vitazen', 'biobalance', 'changenow' ), '#c9a24a', '#fbf6e8' ),
	);
}

/* Ordnet Essenzen (id => Titel) den Stufen zu. Rückgabe: array( 'p12' => array(ids), ..., 'weitere' => array(ids) ) */
function mxshn_zuordnen( $titel_nach_id ) {
	$out    = array();
	$benutzt = array();
	foreach ( mxshn_protokoll() as $k => $def ) {
		$out[ $k ] = array();
		foreach ( $def[2] as $key ) {
			foreach ( $titel_nach_id as $id => $t ) {
				if ( isset( $benutzt[ $id ] ) ) { continue; }
				if ( false !== strpos( mxshn_norm( $t ), $key ) ) {
					$out[ $k ][]    = $id;
					$benutzt[ $id ] = 1;
					break;
				}
			}
		}
	}
	$out['weitere'] = array();
	foreach ( $titel_nach_id as $id => $t ) {
		if ( ! isset( $benutzt[ $id ] ) ) { $out['weitere'][] = $id; }
	}
	return $out;
}

/* Bereiche der Übersicht: Schlüssel => array( Name, Kategorie-Slugs, Farbe, Pastell, Zeile ) */
function mxshn_bereiche() {
	return array(
		'essenzen'       => array( 'Essenzen', array( 'energie-essenzen' ), '#7c5cc4', '#f3effb', 'Nach Masterprotokoll geordnet' ),
		'transmissionen' => array( 'Transmissionen', array( 'flux-transmissionen' ), '#2a8c8c', '#e9f5f5', 'Direkt von FLUX' ),
		'kurse'          => array( 'Kurse', array( 'onlinekurse' ), '#3f6fb5', '#ecf2fa', 'Seminare und Onlinekurse' ),
		'coaching'       => array( 'Coaching', array( 'coaching-astralreisen', 'coaching-training', 'coaching-und-training' ), '#b05d7e', '#f9edf2', 'Mentor Portal, Ruhepol, Beratung' ),
		'kostenlos'      => array( 'Kostenlos', array( 'free-kostenlose' ), '#4a9a62', '#ecf6ef', 'Zum Reinschnuppern' ),
	);
}

function mxshn_masterprotokoll_url() { return home_url( '/essenzen-masterprotokoll/' ); }

function mxshn_term_url( $slugs ) {
	foreach ( (array) $slugs as $s ) {
		$t = get_term_by( 'slug', $s, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			$l = get_term_link( $t );
			if ( ! is_wp_error( $l ) ) { return $l; }
		}
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
}

function mxshn_gratis( $p ) {
	return '' !== $p->get_price() && 0.0 === (float) $p->get_price();
}

/* Alle deutschen, sichtbaren Produkte, neueste zuerst (einmal pro Aufruf) */
function mxshn_alle() {
	static $c = null;
	if ( null !== $c ) { return $c; }
	$excl = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$c    = wc_get_products( array(
		'status'     => 'publish',
		'limit'      => -1,
		'orderby'    => 'date',
		'order'      => 'DESC',
		'visibility' => 'catalog',
		'exclude'    => $excl,
	) );
	return is_array( $c ) ? $c : array();
}

function mxshn_in( $p, $slugs ) {
	return has_term( $slugs, 'product_cat', $p->get_id() );
}

/* Basic-Produkte in der eingestellten Reihenfolge */
function mxshn_basic() {
	$ids = get_posts( array(
		'post_type'   => 'product',
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_key'    => '_mxshn_basic',
		'orderby'     => 'meta_value_num',
		'order'       => 'ASC',
		'meta_query'  => array( array( 'key' => '_mxshn_basic', 'value' => '', 'compare' => '!=' ) ),
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( $p && $p->is_visible() ) { $out[] = $p; }
	}
	return $out;
}

/* ---------- Kacheln und Bereiche (HTML) ---------- */

function mxshn_karte( $p ) {
	$preis = mxshn_gratis( $p ) ? 'Kostenlos' : $p->get_price_html();
	return '<a class="mxshn-c" href="' . esc_url( get_permalink( $p->get_id() ) ) . '">'
		. '<span class="mxshn-i">' . $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) . '</span>'
		. '<span class="mxshn-t">' . esc_html( $p->get_name() ) . '</span>'
		. '<span class="mxshn-p">' . $preis . '</span></a>';
}

function mxshn_sektion( $id, $titel, $zeile, $farbe, $pastell, $produkte, $link = '' ) {
	if ( ! $produkte ) { return ''; }
	$h  = '<section class="mxshn-s" id="' . esc_attr( $id ) . '" style="--c:' . esc_attr( $farbe ) . ';--t:' . esc_attr( $pastell ) . '">';
	$h .= '<header><h2>' . esc_html( $titel ) . '</h2>';
	if ( $zeile ) { $h .= '<span class="mxshn-u">' . esc_html( $zeile ) . '</span>'; }
	if ( $link ) { $h .= '<span class="mxshn-l">' . $link . '</span>'; }
	$h .= '</header><div class="mxshn-g">';
	foreach ( $produkte as $p ) { $h .= mxshn_karte( $p ); }
	return $h . '</div></section>';
}

function mxshn_link( $url, $text ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . ' &rarr;</a>';
}

function mxshn_css() {
	return '<style>'
	. '.mxshn{max-width:1200px;margin:0 auto;padding:8px 12px 30px;font-size:15px;color:#1c1830}.mxshn *{box-sizing:border-box}'
	. '.mxshn-s{background:#fff;border:1px solid var(--c);border-top:6px solid var(--c);border-radius:16px;margin:0 0 22px;padding:16px 16px 18px;box-shadow:0 2px 10px rgba(20,16,46,.06)}'
	. '.mxshn-s>header{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 12px;margin:0 0 12px}'
	. '.mxshn-s h2{margin:0;font-size:22px;line-height:1.2;color:#1c1830}'
	. '.mxshn-u{color:#5a5670;font-size:14px}'
	. '.mxshn-l{margin-left:auto;font-weight:600;font-size:14px}.mxshn-l a{color:#3b2f7a!important;text-decoration:none!important}.mxshn-l a:hover{text-decoration:underline!important}'
	. '.mxshn-g{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}'
	. '.mxshn-c{display:flex;flex-direction:column;background:var(--t);border:1px solid var(--c);border-radius:12px;overflow:hidden;text-decoration:none!important;color:#1c1830!important;transition:transform .15s,box-shadow .15s}'
	. '.mxshn-c:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(20,16,46,.14)}'
	. '.mxshn-i{display:block;aspect-ratio:1/1;background:#fff;overflow:hidden}.mxshn-i img{width:100%;height:100%;object-fit:cover;display:block;margin:0}'
	. '.mxshn-t{padding:9px 10px 2px;font-weight:700;font-size:14px;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.9em}'
	. '.mxshn-p{padding:2px 10px 10px;font-size:14px;color:#3b3560;margin-top:auto}.mxshn-p .woocommerce-Price-amount{font-weight:700}'
	. '.mxshn-bg{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin:0 0 22px}'
	. '.mxshn-b{display:flex;flex-direction:column;gap:3px;background:var(--t);border:1px solid var(--c);border-top:6px solid var(--c);border-radius:12px;padding:12px 12px 14px;text-decoration:none!important;color:#1c1830!important;transition:transform .15s,box-shadow .15s}'
	. '.mxshn-b:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(20,16,46,.14)}'
	. '.mxshn-b b{font-size:16px;line-height:1.2}.mxshn-b span{font-size:13px;color:#5a5670;line-height:1.3}.mxshn-b em{font-style:normal;font-size:13px;font-weight:600;color:#3b2f7a}'
	. '.mxshn-n{margin:0 0 16px;font-size:14px;color:#5a5670}.mxshn-n a{color:#3b2f7a!important;font-weight:600}'
	. 'body.mxshn-on ul.products,body.mxshn-on .woocommerce-pagination,body.mxshn-on .woocommerce-result-count,body.mxshn-on .woocommerce-ordering{display:none!important}'
	. '@media(max-width:1000px){.mxshn-g,.mxshn-bg{grid-template-columns:repeat(3,minmax(0,1fr))}}'
	. '@media(max-width:600px){.mxshn{padding:6px 8px 24px}.mxshn-g,.mxshn-bg{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxshn-s{padding:12px 10px 14px}.mxshn-s h2{font-size:19px}.mxshn-l{margin-left:0;width:100%}}'
	. '</style>';
}

/* ---------- Übersicht ---------- */

function mxshn_uebersicht() {
	$alle  = mxshn_alle();
	$h     = '';
	$bs    = mxshn_basic();
	$bids  = array();
	foreach ( $bs as $p ) { $bids[ $p->get_id() ] = 1; }

	// 1. Basic
	$h .= mxshn_sektion( 'basic', 'Basic: dein Einstieg', 'Die wichtigsten Essenzen und Begleitung für den Start', '#c9a24a', '#fbf6e8', $bs );

	// 2. Neueste Produkte
	$neu = array();
	foreach ( $alle as $p ) {
		if ( isset( $bids[ $p->get_id() ] ) || mxshn_gratis( $p ) ) { continue; }
		$neu[] = $p;
		if ( count( $neu ) >= 6 ) { break; }
	}
	$h .= mxshn_sektion( 'neu', 'Neueste Produkte', '', '#d4745e', '#fcefe9', $neu );

	// Bereiche einordnen
	$bereiche = mxshn_bereiche();
	$liste    = array();
	foreach ( $bereiche as $k => $b ) { $liste[ $k ] = array(); }
	foreach ( $alle as $p ) {
		if ( mxshn_gratis( $p ) || mxshn_in( $p, $bereiche['kostenlos'][1] ) ) { $liste['kostenlos'][] = $p; continue; }
		foreach ( array( 'essenzen', 'transmissionen', 'kurse', 'coaching' ) as $k ) {
			if ( mxshn_in( $p, $bereiche[ $k ][1] ) ) { $liste[ $k ][] = $p; break; }
		}
	}

	// 3. Kacheln: alle Bereiche
	$h .= '<div class="mxshn-bg">';
	foreach ( $bereiche as $k => $b ) {
		$n  = count( $liste[ $k ] );
		$h .= '<a class="mxshn-b" style="--c:' . esc_attr( $b[2] ) . ';--t:' . esc_attr( $b[3] ) . '" href="' . esc_url( mxshn_term_url( $b[1] ) ) . '">'
			. '<b>' . esc_html( $b[0] ) . '</b><span>' . esc_html( $b[4] ) . '</span><em>' . (int) $n . ( 1 === $n ? ' Produkt' : ' Produkte' ) . '</em></a>';
	}
	$h .= '<a class="mxshn-b" style="--c:#c9a24a;--t:#fbf6e8" href="' . esc_url( mxshn_masterprotokoll_url() ) . '"><b>Masterprotokoll</b><span>Die Essenzen in der richtigen Reihenfolge</span><em>Zum Protokoll</em></a>';
	$h .= '</div>';

	// 4. Je Bereich nur seine Produkte
	foreach ( array( 'essenzen', 'transmissionen', 'kurse', 'coaching', 'kostenlos' ) as $k ) {
		$b    = $bereiche[ $k ];
		$prod = $liste[ $k ];
		$n    = count( $prod );
		$link = mxshn_link( mxshn_term_url( $b[1] ), 'Alle ' . $n . ' ansehen' );
		if ( 'essenzen' === $k ) {
			$prod = array_slice( $prod, 0, 6 );
			$link = mxshn_link( mxshn_term_url( $b[1] ), 'Alle ' . $n . ' Essenzen nach Masterprotokoll' );
		}
		$h .= mxshn_sektion( 'bereich-' . $k, $b[0], $b[4], $b[2], $b[3], $prod, $link );
	}
	return $h;
}

/* ---------- Kategorie-Seiten ---------- */

function mxshn_kategorie() {
	$term = get_queried_object();
	if ( ! $term || empty( $term->slug ) ) { return ''; }
	$bereiche = mxshn_bereiche();
	$farbe    = '#c9a24a';
	$pastell  = '#fbf6e8';
	foreach ( $bereiche as $b ) {
		if ( in_array( $term->slug, $b[1], true ) ) { $farbe = $b[2]; $pastell = $b[3]; }
	}
	$prod = array();
	foreach ( mxshn_alle() as $p ) {
		if ( has_term( $term->term_id, 'product_cat', $p->get_id() ) ) { $prod[] = $p; }
	}
	if ( ! $prod ) { return ''; }

	// Essenzen: Stufen des Masterprotokolls
	if ( 'energie-essenzen' === $term->slug ) {
		$titel = array();
		$nach  = array();
		foreach ( $prod as $p ) { $titel[ $p->get_id() ] = $p->get_name(); $nach[ $p->get_id() ] = $p; }
		$z = mxshn_zuordnen( $titel );
		$h = '<p class="mxshn-n">Die Essenzen stehen in den Stufen des Masterprotokolls. <a href="' . esc_url( mxshn_masterprotokoll_url() ) . '">Zum Masterprotokoll &rarr;</a></p>';
		foreach ( mxshn_protokoll() as $k => $def ) {
			$p_liste = array();
			foreach ( $z[ $k ] as $id ) { $p_liste[] = $nach[ $id ]; }
			$h .= mxshn_sektion( 'stufe-' . $k, $def[0], $def[1], $def[3], $def[4], $p_liste, mxshn_link( mxshn_masterprotokoll_url(), 'Zum Masterprotokoll' ) );
		}
		$w = array();
		foreach ( $z['weitere'] as $id ) { $w[] = $nach[ $id ]; }
		$h .= mxshn_sektion( 'stufe-weitere', 'Weitere Essenzen', 'Nicht im Masterprotokoll', '#6b7a8f', '#eff2f6', $w );
		return $h;
	}

	return mxshn_sektion( 'bereich', $term->name, '', $farbe, $pastell, $prod );
}

/* ---------- Einhängen ---------- */

function mxshn_modus() {
	if ( is_admin() || ! function_exists( 'is_shop' ) || ! function_exists( 'wc_get_products' ) ) { return ''; }
	if ( function_exists( 'mxsh_is_en_product_context' ) && mxsh_is_en_product_context() ) { return ''; }
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) { return ''; }
	if ( is_shop() && ! is_search() ) { return 'uebersicht'; }
	if ( is_product_category() ) { return 'kategorie'; }
	return '';
}

add_filter( 'body_class', function ( $c ) {
	if ( mxshn_modus() ) { $c[] = 'mxshn-on'; }
	return $c;
} );

// Die normale Produktliste braucht hier nicht mehr geladen zu werden (sie ist ausgeblendet)
add_filter( 'loop_shop_per_page', function ( $n ) {
	return mxshn_modus() ? 1 : $n;
}, 999 );

add_action( 'wp', function () {
	if ( ! mxshn_modus() ) { return; }
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', 'mxshn_ausgabe', 5 );
}, 20 );

function mxshn_ausgabe() {
	static $done = false;
	if ( $done ) { return; }
	$done = true;
	$m = mxshn_modus();
	if ( ! $m ) { return; }
	echo mxshn_css() . '<div class="mxshn">' . ( 'uebersicht' === $m ? mxshn_uebersicht() : mxshn_kategorie() ) . '</div>';
}

/* ---------- Auswahl im Produkt (Admin) ---------- */

add_action( 'woocommerce_product_options_general_product_data', function () {
	if ( ! function_exists( 'woocommerce_wp_text_input' ) ) { return; }
	woocommerce_wp_text_input( array(
		'id'                => '_mxshn_basic',
		'label'             => 'Shop-Kopf (Basic): Position',
		'type'              => 'number',
		'desc_tip'          => true,
		'description'       => 'Zahl eintragen (1 = ganz links), damit das Produkt oben in der Shop-Übersicht unter "Basic" steht. Leer lassen, wenn nicht.',
		'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
	) );
} );

add_action( 'woocommerce_process_product_meta', function ( $id ) {
	if ( ! isset( $_POST['_mxshn_basic'] ) ) { return; }
	$v = (int) trim( (string) wp_unslash( $_POST['_mxshn_basic'] ) );
	if ( $v < 1 ) { delete_post_meta( $id, '_mxshn_basic' ); } else { update_post_meta( $id, '_mxshn_basic', $v ); }
} );

/* Einmalige Vorbelegung: VitaZen, UltiMate, Harmonix, Mentor Portal, Fragen an FLUX, Ruhepol */
add_action( 'init', function () {
	if ( get_option( 'mxshn_basic_seed' ) || ! function_exists( 'wc_get_products' ) ) { return; }
	$excl = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$prods = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'exclude' => $excl ) );
	if ( ! $prods ) { return; }
	$want = array( 'vitazen', 'ultimate', 'harmonix', 'mentorportal', 'antwortenvonflux', 'ruhepol' );
	foreach ( $want as $i => $key ) {
		$best = null;
		foreach ( $prods as $p ) {
			$n = mxshn_norm( $p->get_name() );
			if ( false === strpos( $n, $key ) ) { continue; }
			if ( ! $best || strlen( $n ) < strlen( mxshn_norm( $best->get_name() ) ) ) { $best = $p; }
		}
		if ( $best ) { update_post_meta( $best->get_id(), '_mxshn_basic', $i + 1 ); }
	}
	update_option( 'mxshn_basic_seed', 1 );
}, 30 );
