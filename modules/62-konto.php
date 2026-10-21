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
		if ( 'edit-account' === $ep ) { $c[] = ( isset( $_GET['teil'] ) && 'passwort' === $_GET['teil'] ) ? 'mxkonto-teil-pw' : 'mxkonto-teil-det'; }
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

// Welche Zugaenge hat die Person? (nur die werden im Menue gezeigt)
function mxkonto_hat() {
	static $r = null; if ( null !== $r ) { return $r; }
	$k = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( true, 'mx_kurs' ) : '';
	$b = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( false, 'mx_bereich' ) : '';
	$f = function_exists( 'mxff_account_html' ) ? mxff_account_html() : '';
	$r = array( 'kurse' => '' !== trim( (string) $k ), 'bereiche' => '' !== trim( (string) $b ), 'flux' => '' !== trim( (string) $f ) );
	return $r;
}

function mxkonto_nav() {
	$cur = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
	global $wp;
	foreach ( array( 'meine-kurse', 'meine-zugaenge', 'delete-account' ) as $own ) { if ( isset( $wp->query_vars[ $own ] ) ) { $cur = $own; } }
	if ( '' === $cur ) { $cur = 'dashboard'; }
	$teil = isset( $_GET['teil'] ) ? sanitize_key( wp_unslash( $_GET['teil'] ) ) : '';
	$nur = isset( $_GET['nur'] ) ? sanitize_key( wp_unslash( $_GET['nur'] ) ) : '';
	$item = function ( $label, $url, $active = false ) { return '<a class="mxkonto-item' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $url ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>'; };
	$hat = mxkonto_hat();
	// Computer: Seitenmenue links
	$h = '<nav class="mxkonto-nav mxkonto-side" aria-label="Kontobereich">' . $item( 'Übersicht', mxkonto_endpoint_url( 'dashboard' ), 'dashboard' === $cur );
	$h .= '<div class="mxkonto-grp">' . $item( 'Community', home_url( '/community/' ) ) . '</div>';
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Mein Konto</span>'
		. $item( 'Bestellungen', mxkonto_endpoint_url( 'orders' ), in_array( $cur, array( 'orders', 'view-order' ), true ) )
		. $item( 'Kontodetails', mxkonto_endpoint_url( 'edit-account' ), 'edit-account' === $cur && 'passwort' !== $teil )
		. $item( 'Passwort ändern', add_query_arg( 'teil', 'passwort', mxkonto_endpoint_url( 'edit-account' ) ), 'edit-account' === $cur && 'passwort' === $teil )
		. $item( 'Adressen', mxkonto_endpoint_url( 'edit-address' ), 'edit-address' === $cur ) . '</div>';
	$z = '';
	if ( $hat['kurse'] ) { $z .= $item( 'Meine Kurse', mxkonto_endpoint_url( 'meine-kurse' ), 'meine-kurse' === $cur ); }
	if ( $hat['bereiche'] ) { $z .= $item( 'Meine Mitgliederbereiche', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ), 'meine-zugaenge' === $cur && 'flux' !== $nur ); }
	if ( $hat['flux'] ) { $z .= $item( 'Fragen an FLUX', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ), 'meine-zugaenge' === $cur && 'flux' === $nur ); }
	if ( '' !== $z ) { $h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>' . $z . '</div>'; }
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del' . ( 'delete-account' === $cur ? ' is-active' : '' ) . '" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav>';
	// Handy und App: nur ein Zurueck-Knopf auf Unterseiten (auf der Startseite zeigt die Seite selbst das Menue)
	if ( 'dashboard' !== $cur ) { $h .= '<nav class="mxkonto-nav mxkonto-back" aria-label="Kontobereich"><a class="mxkonto-item" href="' . esc_url( mxkonto_endpoint_url( 'dashboard' ) ) . '">← Mein Konto</a></nav>'; }
	echo $h; // phpcs:ignore WordPress.Security.EscapeOutput
}

// Startseite des Kontos: Computer = Begruessung in der Mitte (Menue links), Handy und App = kompaktes Menue
function mxkonto_dashboard() {
	$uid = get_current_user_id(); $vor = mxkonto_vorname( $uid );
	$hat = mxkonto_hat();
	$kach = function ( $t, $txt, $url ) { return '<a class="mxkonto-kachel" href="' . esc_url( $url ) . '"><strong>' . esc_html( $t ) . '</strong><span>' . esc_html( $txt ) . '</span></a>'; };
	$k = '';
	if ( $hat['kurse'] ) { $k .= $kach( 'Meine Kurse', 'Deine gebuchten Kurse ansehen', mxkonto_endpoint_url( 'meine-kurse' ) ); }
	if ( $hat['bereiche'] ) { $k .= $kach( 'Meine Mitgliederbereiche', 'Deine Zugänge öffnen', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ) ); }
	if ( $hat['flux'] ) { $k .= $kach( 'Fragen an FLUX', 'Deine Fragen und Antworten', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ) ); }
	$k .= $kach( 'Meine Community', 'Austausch, Beiträge und Meine Woche', home_url( '/community/' ) );
	$desk = '<div class="mxkonto-desk mxk"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2><p class="mxkonto-sub">Schön, dass du da bist. Das hier ist dein Konto.</p><div class="mxkonto-kacheln">' . $k . '</div></div>';
	return $desk . mxkonto_mobil( $uid, $vor );
}

// Hallo und ein kompaktes Menue. Mein Konto zuerst, danach nur, was die Person wirklich hat. Keine Community.
function mxkonto_mobil( $uid, $vor ) {
	$hat = mxkonto_hat();
	$item = function ( $label, $url, $extra = '' ) { return '<a class="mxkonto-item' . $extra . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>'; };
	$h = '<div class="mxkonto-mob"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2><nav class="mxkonto-nav mxkonto-mnav" aria-label="Mein Konto">';
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Mein Konto</span>'
		. $item( 'Bestellungen', mxkonto_endpoint_url( 'orders' ) )
		. $item( 'Kontodetails', mxkonto_endpoint_url( 'edit-account' ) )
		. $item( 'Passwort ändern', add_query_arg( 'teil', 'passwort', mxkonto_endpoint_url( 'edit-account' ) ) )
		. $item( 'Adressen', mxkonto_endpoint_url( 'edit-address' ) ) . '</div>';
	$z = '';
	if ( $hat['kurse'] ) { $z .= $item( 'Meine Kurse', mxkonto_endpoint_url( 'meine-kurse' ), ' mxkonto-lang' ); }
	if ( $hat['bereiche'] ) { $z .= $item( 'Meine Mitgliederbereiche', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ), ' mxkonto-lang' ); }
	if ( $hat['flux'] ) { $z .= $item( 'Fragen an FLUX', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ), ' mxkonto-lang' ); }
	if ( '' !== $z ) { $h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>' . $z . '</div>'; }
	$h .= '<div class="mxkonto-grp">' . $item( 'Community', home_url( '/community/' ), ' mxkonto-lang' ) . '</div>';
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav></div>';
	return $h;
}
