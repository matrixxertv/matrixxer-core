<?php
/**
 * Persönliche Aktivierungscodes für Essenzen und FLUX Transmissionen.
 * Pro Bestellung und Produkt entsteht einmalig ein Code (z. B. KLM-777-CLS). Gespeichert in der Bestellung.
 * Anzeige im Tab mit [mx_aktivierungscode typ="essenz"] oder [mx_aktivierungscode typ="transmission"].
 * Alte Bestellungen bekommen ihren Code beim ersten Aufruf (oder beim Öffnen der Bestellung im Admin).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxac_typen() { return array( 'essenz' => 'energie-essenzen', 'transmission' => 'flux-transmissionen' ); }

// Zufälliger Code im Muster LLL-DDD-LLL, DDD-LLL-LLL oder LLL-LLL-DDD. Buchstaben ohne Vokale, Zahl dreimal dieselbe Ziffer.
function mxac_neuer_code() {
	$b = 'BCDFGHJKLMNPQRSTVWXZ'; $benutzt = get_option( 'mxac_benutzt', array() ); $benutzt = is_array( $benutzt ) ? $benutzt : array();
	for ( $i = 0; $i < 50; $i++ ) {
		$l = function () use ( $b ) { $s = ''; for ( $k = 0; $k < 3; $k++ ) { $s .= $b[ random_int( 0, strlen( $b ) - 1 ) ]; } return $s; };
		$d = str_repeat( (string) random_int( 1, 9 ), 3 ); $m = random_int( 0, 2 );
		$c = 0 === $m ? $l() . '-' . $d . '-' . $l() : ( 1 === $m ? $d . '-' . $l() . '-' . $l() : $l() . '-' . $l() . '-' . $d );
		if ( ! isset( $benutzt[ $c ] ) ) { $benutzt[ $c ] = 1; update_option( 'mxac_benutzt', $benutzt, false ); return $c; }
	}
	return '';
}

// Zu welchem Typ gehört ein Produkt (oder null)
function mxac_typ_von_produkt( $pid ) {
	foreach ( mxac_typen() as $typ => $slug ) { if ( has_term( $slug, 'product_cat', (int) $pid ) ) { return $typ; } }
	return null;
}

// Liste der Codes einer Bestellung. Legt fehlende an. Rückgabe: [ item_id => [ 'code','name','typ','pid' ] ]
function mxac_bestellung( $order, $anlegen = true ) {
	if ( ! $order || ! is_object( $order ) ) { return array(); }
	$codes = $order->get_meta( '_mxac_codes' ); $codes = is_array( $codes ) ? $codes : array(); $neu = false; $out = array();
	foreach ( $order->get_items() as $iid => $item ) {
		$pid = (int) $item->get_product_id(); $typ = mxac_typ_von_produkt( $pid ); if ( ! $typ ) { continue; }
		if ( empty( $codes[ $iid ] ) ) { if ( ! $anlegen ) { continue; } $c = mxac_neuer_code(); if ( '' === $c ) { continue; } $codes[ $iid ] = $c; $neu = true; }
		$out[ $iid ] = array( 'code' => $codes[ $iid ], 'name' => trim( (string) $item->get_name() ), 'typ' => $typ, 'pid' => $pid );
	}
	if ( $neu ) { $order->update_meta_data( '_mxac_codes', $codes ); $order->save(); }
	return $out;
}
add_action( 'woocommerce_order_status_changed', function ( $id, $von, $zu, $order ) {
	if ( in_array( $zu, array( 'completed', 'processing' ), true ) ) { mxac_bestellung( $order ); }
}, 30, 4 );

function mxac_voller_name( $order, $u ) {
	$n = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
	if ( '' === $n && $u ) { $n = trim( $u->first_name . ' ' . $u->last_name ); }
	return '' !== $n ? $n : ( $u ? $u->display_name : '' );
}

function mxac_html( $typ ) {
	if ( ! is_user_logged_in() ) { return '<div class="mxac"><p>Bitte melde dich an, dann siehst du hier deinen persönlichen Code.</p></div>'; }
	if ( ! function_exists( 'wc_get_orders' ) ) { return ''; }
	$u = wp_get_current_user(); $alle = array();
	foreach ( array( $u->ID, $u->user_email ) as $k ) {
		foreach ( wc_get_orders( array( 'customer' => $k, 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) { $alle[ $o->get_id() ] = $o; }
	}
	krsort( $alle ); $zeilen = '';
	foreach ( $alle as $o ) {
		$nm = mxac_voller_name( $o, $u );
		foreach ( mxac_bestellung( $o ) as $z ) {
			if ( $z['typ'] !== $typ ) { continue; }
			$voll = $z['name'] . ' ' . $nm . ' ' . $z['code'];
			$zeilen .= '<div class="mxac-z"><span class="mxac-t">' . esc_html( $voll ) . '</span><button type="button" class="mxac-k" data-c="' . esc_attr( $voll ) . '">Kopieren</button></div>';
		}
	}
	// Light Reset und ChangeNow sind kostenlos im BaseCamp: wer sie ohne Bestellung freigeschaltet hat, bekommt seinen persönlichen Code direkt (einmalig, im Konto gespeichert)
	if ( '' === $zeilen ) {
		$ak = isset( $_GET['a'] ) ? sanitize_key( wp_unslash( $_GET['a'] ) ) : '';
		$frei = array( 'lightreset' => array( 'transmission', 28749, 'FLUX Light Reset' ), 'changenow' => array( 'essenz', 25799, 'ChangeNow: Essenz von Flux' ) );
		if ( isset( $frei[ $ak ] ) && $frei[ $ak ][0] === $typ ) {
			$mk = '_mxac_frei_' . $ak; $c = (string) get_user_meta( $u->ID, $mk, true );
			if ( '' === $c ) { $c = mxac_neuer_code(); if ( '' !== $c ) { update_user_meta( $u->ID, $mk, $c ); } }
			if ( '' !== $c ) {
				$pt = get_the_title( $frei[ $ak ][1] ); $nm = trim( $u->first_name . ' ' . $u->last_name ); if ( '' === $nm ) { $nm = $u->display_name; }
				$voll = ( '' !== $pt ? $pt : $frei[ $ak ][2] ) . ' ' . $nm . ' ' . $c;
				$zeilen = '<div class="mxac-z"><span class="mxac-t">' . esc_html( $voll ) . '</span><button type="button" class="mxac-k" data-c="' . esc_attr( $voll ) . '">Kopieren</button></div>';
			}
		}
	}
	if ( '' === $zeilen ) { return '<div class="mxac"><p>Zu deinem Konto haben wir noch keine Bestellung gefunden. Schreib uns bitte, dann klären wir das.</p></div>'; }
	return '<style>.mxac{margin:14px 0}.mxac-z{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:8px 0;padding:12px 14px;border:1px solid #d9d2f5;border-radius:14px;background:#faf8ff}.mxac-t{font-weight:700;font-size:1.05rem;word-break:break-word;flex:1 1 220px}.mxac-k{border:0;border-radius:999px;padding:8px 16px;background:#5b34d1;color:#fff;font-weight:600;cursor:pointer}</style>'
		. '<div class="mxac"><p>Dein persönlicher Code (Name + Vor- und Nachname + dein Code):</p>' . $zeilen . '</div>'
		. '<script>document.querySelectorAll(".mxac-k").forEach(function(b){b.addEventListener("click",function(){var t=b.getAttribute("data-c");(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){b.textContent="Kopiert"}).catch(function(){var a=document.createElement("textarea");a.value=t;document.body.appendChild(a);a.select();try{document.execCommand("copy");b.textContent="Kopiert"}catch(e){}a.remove()})})});</script>';
}
add_shortcode( 'mx_aktivierungscode', function ( $a ) {
	$a = shortcode_atts( array( 'typ' => 'essenz' ), $a ); $typ = 'transmission' === $a['typ'] ? 'transmission' : 'essenz';
	nocache_headers(); do_action( 'litespeed_control_set_nocache', 'Persönlicher Code' ); if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	return mxac_html( $typ );
} );

// Admin: Codes in der Bestellung sehen und bei Bedarf neu erzeugen
add_action( 'add_meta_boxes', function () {
	if ( ! function_exists( 'wc_get_page_screen_id' ) ) { return; }
	foreach ( array( wc_get_page_screen_id( 'shop-order' ), 'shop_order' ) as $sc ) {
		add_meta_box( 'mxac_box', 'Aktivierungscodes', function ( $p ) {
			$o = $p instanceof WP_Post ? wc_get_order( $p->ID ) : $p; if ( ! $o ) { return; }
			$z = mxac_bestellung( $o ); if ( ! $z ) { echo '<p>In dieser Bestellung ist keine Essenz und keine Transmission.</p>'; return; }
			$nm = mxac_voller_name( $o, get_userdata( (int) $o->get_customer_id() ) );
			foreach ( $z as $iid => $x ) {
				echo '<p><b>' . esc_html( $x['name'] . ' ' . $nm . ' ' . $x['code'] ) . '</b><br><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mxac_neu&o=' . (int) $o->get_id() . '&i=' . (int) $iid ), 'mxac_neu' ) ) . '" onclick="return confirm(\'Neuen Code für diese Position erzeugen? Der alte Code gilt dann nicht mehr.\')">Neuen Code erzeugen</a></p>';
			}
		}, $sc, 'side', 'default' );
	}
} );
add_action( 'admin_post_mxac_neu', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxac_neu' ); $o = wc_get_order( (int) ( $_GET['o'] ?? 0 ) ); $i = (int) ( $_GET['i'] ?? 0 );
	if ( $o ) { $c = $o->get_meta( '_mxac_codes' ); $c = is_array( $c ) ? $c : array(); $n = mxac_neuer_code(); if ( '' !== $n && isset( $o->get_items()[ $i ] ) ) { $c[ $i ] = $n; $o->update_meta_data( '_mxac_codes', $c ); $o->save(); } }
	wp_safe_redirect( wp_get_referer() ?: admin_url() ); exit;
} );
