<?php
/**
 * Matrixxer Konto: uebersichtlicher "Mein Konto"-Bereich.
 * Menue links in vier Gruppen (Uebersicht, Meine Zugaenge, Community, Mein Konto), Startseite mit Karten.
 * Baut auf dem Modul "Mein-Konto-Menü" auf (Endpoints meine-kurse, meine-zugaenge, delete-account).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Das WooCommerce-Standardmenue (Pillen) durch das gruppierte Menue ersetzen
add_action( 'wp', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_user_logged_in() ) { return; }
	remove_action( 'woocommerce_account_navigation', 'woocommerce_account_navigation' );
	add_action( 'woocommerce_account_navigation', 'mxkonto_nav' );
}, 20 );

// Eigene Startseite statt des WooCommerce-Standardtexts
add_filter( 'woocommerce_locate_template', function ( $template, $name ) {
	if ( 'myaccount/dashboard.php' === $name && is_user_logged_in() ) { return MXC_DIR . 'data/konto-dashboard.php'; }
	return $template;
}, 20, 2 );

add_filter( 'body_class', function ( $c ) {
	if ( function_exists( 'is_account_page' ) && is_account_page() && is_user_logged_in() ) {
		$c[] = 'mxkonto-seite'; global $wp; $ep = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
		foreach ( array( 'meine-kurse', 'meine-zugaenge', 'delete-account' ) as $own ) { if ( isset( $wp->query_vars[ $own ] ) ) { $ep = $own; } }
		if ( '' === $ep ) { $c[] = 'mxkonto-dash-seite'; }
	}
	return $c;
} );

function mxkonto_vorname( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) { return ''; }
	$n = trim( (string) $u->first_name );
	if ( '' === $n ) { $p = preg_split( '/\s+/', trim( (string) $u->display_name ) ); $n = $p ? (string) $p[0] : ''; }
	return false === strpos( $n, '@' ) ? $n : '';
}

function mxkonto_endpoint_url( $ep ) { return wc_get_account_endpoint_url( $ep ); }

function mxkonto_nav() {
	$cur = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
	global $wp;
	foreach ( array( 'meine-kurse', 'meine-zugaenge', 'delete-account' ) as $own ) { if ( isset( $wp->query_vars[ $own ] ) ) { $cur = $own; } }
	if ( '' === $cur || 'dashboard' === $cur ) { return; } // Auf der Startseite zeigt die Seite selbst das Menue
	echo '<nav class="mxkonto-nav mxkonto-back" aria-label="Kontobereich"><a class="mxkonto-item" href="' . esc_url( mxkonto_endpoint_url( 'dashboard' ) ) . '"><span class="mxkonto-m">← Mein Konto</span></a></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

// Startseite des Kontos: Hallo und ein kompaktes Menue (Handy, App und Computer gleich)
function mxkonto_dashboard() {
	$uid = get_current_user_id();
	return mxkonto_mobil( $uid, mxkonto_vorname( $uid ) );
}

// Hallo und ein kompaktes Menue. Mein Konto zuerst, danach nur, was die Person wirklich hat. Keine Community.
function mxkonto_mobil( $uid, $vor ) {
	$kurse = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( true, 'mx_kurs' ) : '';
	$bere  = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( false, 'mx_bereich' ) : '';
	$flux  = function_exists( 'mxff_account_html' ) ? mxff_account_html() : '';
	$item = function ( $label, $url, $extra = '' ) { return '<a class="mxkonto-item' . $extra . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>'; };
	$h = '<div class="mxkonto-mob"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2><nav class="mxkonto-nav mxkonto-mnav" aria-label="Mein Konto">';
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Mein Konto</span>'
		. $item( 'Bestellungen', mxkonto_endpoint_url( 'orders' ) )
		. $item( 'Kontodetails & Passwort', mxkonto_endpoint_url( 'edit-account' ) )
		. $item( 'Adressen', mxkonto_endpoint_url( 'edit-address' ), ' mxkonto-lang' ) . '</div>';
	$z = '';
	if ( '' !== trim( (string) $kurse ) ) { $z .= $item( 'Meine Kurse', mxkonto_endpoint_url( 'meine-kurse' ), ' mxkonto-lang' ); }
	if ( '' !== trim( (string) $bere ) ) { $z .= $item( 'Meine Mitgliederbereiche', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ), ' mxkonto-lang' ); }
	if ( '' !== trim( (string) $flux ) ) { $z .= $item( 'Fragen an FLUX', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ), ' mxkonto-lang' ); }
	if ( '' !== $z ) { $h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>' . $z . '</div>'; }
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav></div>';
	return $h;
}
