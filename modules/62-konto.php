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
	if ( '' === $cur ) { $cur = 'dashboard'; }
	$item = function ( $label, $url, $active = false, $extra = '' ) {
		return '<a class="mxkonto-item' . $extra . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $url ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	};
	$app = function_exists( 'mxa_ist_app' ) && mxa_ist_app();
	$h = '<nav class="mxkonto-nav" aria-label="Kontobereich">';
	$h .= '<a class="mxkonto-item' . ( 'dashboard' === $cur ? ' is-active' : '' ) . '" href="' . esc_url( mxkonto_endpoint_url( 'dashboard' ) ) . '"' . ( 'dashboard' === $cur ? ' aria-current="page"' : '' ) . '><span class="mxkonto-d">Übersicht</span><span class="mxkonto-m">← Mein Konto</span></a>';
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>'
		. $item( 'Meine Kurse', mxkonto_endpoint_url( 'meine-kurse' ), 'meine-kurse' === $cur, ' mxkonto-lang' )
		. $item( $app ? 'Meine Zugänge' : 'Mitgliederbereiche & Fragen an FLUX', mxkonto_endpoint_url( 'meine-zugaenge' ), 'meine-zugaenge' === $cur, ' mxkonto-lang' ) . '</div>';
	if ( function_exists( 'mxco_url' ) && mxco_page_id() ) {
		$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Community</span>'
			. $item( 'Meine Woche', mxco_url() ) . $item( $app ? 'Beiträge lesen' : 'Beiträge der Community lesen', mxco_url( array( 'ansicht' => 'lesen' ) ) ) . $item( 'Mein Tagebuch', mxco_url( array( 'ansicht' => 'tagebuch' ) ) ) . '</div>';
	}
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Mein Konto</span>'
		. $item( 'Bestellungen', mxkonto_endpoint_url( 'orders' ), in_array( $cur, array( 'orders', 'view-order' ), true ) )
		. $item( 'Kontodetails & Passwort', mxkonto_endpoint_url( 'edit-account' ), 'edit-account' === $cur )
		. $item( 'Adressen', mxkonto_endpoint_url( 'edit-address' ), 'edit-address' === $cur ) . '</div>';
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del' . ( 'delete-account' === $cur ? ' is-active' : '' ) . '" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav>';
	echo $h; // phpcs:ignore WordPress.Security.EscapeOutput
}

// Startseite des Kontos
function mxkonto_dashboard() {
	$uid = get_current_user_id();
	$vor = mxkonto_vorname( $uid );
	$h = '<div class="mxkonto-desk"><div class="mxk mxkonto-dash"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2><p class="mxkonto-sub">Schön, dass du da bist. Hier findest du alles auf einen Blick.</p>' . mxkonto_zugaenge( $uid, function_exists( 'mxk_my_courses' ) ? mxk_my_courses( $uid ) : array() ) . '<div class="mxkonto-cards">';

	// 1) Weiter lernen
	$k = 0; $meine = function_exists( 'mxk_my_courses' ) ? mxk_my_courses( $uid ) : array();
	if ( $meine && function_exists( 'mxk_t' ) ) {
		global $wpdb;
		$last = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT kurs_id FROM ' . mxk_t( 'fortschritt' ) . ' WHERE user_id=%d ORDER BY datum DESC, id DESC LIMIT 1', $uid ) );
		$k = in_array( $last, $meine, true ) ? $last : (int) $meine[0];
	}
	$h .= '<div class="mxk-card mxkonto-card"><span class="mxkonto-tag">Weiter lernen</span>';
	if ( $k ) {
		$pr = function_exists( 'mxk_progress' ) ? mxk_progress( $uid, $k ) : array( 'total' => 0 );
		$h .= '<h3>' . esc_html( get_the_title( $k ) ) . '</h3>';
		if ( ! empty( $pr['total'] ) ) { $h .= mxk_bar( $pr['pct'] ) . '<p class="mxk-small">' . (int) $pr['done'] . ' von ' . (int) $pr['total'] . ' Lektionen</p>'; }
		$h .= '<p><a class="mxk-btn" href="' . esc_url( function_exists( 'mxk_ziel_url' ) ? mxk_ziel_url( $k, $uid ) : get_permalink( $k ) ) . '">Weiter</a></p>';
	} else {
		$h .= '<h3>Noch kein Kurs</h3><p class="mxk-small">Sobald du einen Kurs oder Bereich freigeschaltet hast, findest du ihn hier.</p>';
		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		$h .= '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( $shop ) . '">Zum Shop</a></p>';
	}
	$h .= '</div>';

	// 2) Community
	if ( function_exists( 'mxco_page_id' ) && mxco_page_id() ) {
		$s = function_exists( 'mxco_stand' ) ? mxco_stand( $uid ) : array();
		$h .= '<div class="mxk-card mxkonto-card"><span class="mxkonto-tag">Community</span>';
		if ( $s ) {
			$weeks = mxco_weeks(); $cur = count( $s ); $st = mxco_streak( $uid );
			$h .= '<h3>Woche ' . $cur . ( isset( $weeks[ $cur ] ) ? ': ' . esc_html( $weeks[ $cur ]['titel'] ) : '' ) . '</h3>';
			$h .= '<p class="mxk-small">' . ( $st >= 2 ? (int) $st . ' Tage in Folge dabei' : 'Schreibe heute in dein Tagebuch' ) . '</p>';
			$h .= '<p><a class="mxk-btn" href="' . esc_url( mxco_url() ) . '">Zur Woche</a> <a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'tagebuch' ) ) ) . '">Tagebuch</a></p><p class="mxk-small"><a href="' . esc_url( mxco_url( array( 'ansicht' => 'lesen' ) ) ) . '">Beiträge der Community lesen</a></p>';
		} else {
			$h .= '<h3>52 Wochen, ein Jahr</h3><p class="mxk-small">Jede Woche ein Impuls, eine Aufgabe und eine Frage. Kostenlos.</p><p><a class="mxk-btn" href="' . esc_url( mxco_url() ) . '">Jetzt starten</a></p>';
		}
		$h .= '</div>';
	}

	// 4) Letzte Bestellung
	if ( function_exists( 'wc_get_orders' ) ) {
		$o = wc_get_orders( array( 'customer_id' => $uid, 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
		if ( $o ) {
			$o = $o[0];
			$h .= '<div class="mxk-card mxkonto-card"><span class="mxkonto-tag">Letzte Bestellung</span><h3>Nr. ' . esc_html( $o->get_order_number() ) . '</h3><p class="mxk-small">' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . ' · ' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . '</p><p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxkonto_endpoint_url( 'orders' ) ) . '">Alle Bestellungen</a></p></div>';
		}
	}
	$h .= '</div>' . apply_filters( 'mxkonto_dashboard_extra', '', $uid ) . '<p class="mxkonto-quick"><a href="' . esc_url( mxkonto_endpoint_url( 'edit-account' ) ) . '">Kontodetails und Passwort</a> · <a href="' . esc_url( mxkonto_endpoint_url( 'edit-address' ) ) . '">Adressen</a></p></div></div>' . mxkonto_mobil( $uid, $vor );
	return $h;
}

// Handy und App: Mein Konto zuerst, danach nur, was die Person wirklich hat (Kurse, Mitgliederbereiche, Fragen an FLUX). Keine Community.
function mxkonto_mobil( $uid, $vor ) {
	$h = '<div class="mxkonto-mob mxk"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2>';
	$letzte = '';
	if ( function_exists( 'wc_get_orders' ) ) {
		$o = wc_get_orders( array( 'customer_id' => $uid, 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
		if ( $o ) { $letzte = '<small>Zuletzt Nr. ' . esc_html( $o[0]->get_order_number() ) . ' · ' . esc_html( wc_get_order_status_name( $o[0]->get_status() ) ) . '</small>'; }
	}
	$h .= '<div class="mxkonto-zb"><span class="mxkonto-tag">Mein Konto</span><div class="mxkonto-mk">'
		. '<a href="' . esc_url( mxkonto_endpoint_url( 'orders' ) ) . '"><b>Bestellungen</b>' . $letzte . '</a>'
		. '<a href="' . esc_url( mxkonto_endpoint_url( 'edit-account' ) ) . '"><b>Kontodetails & Passwort</b></a>'
		. '<a href="' . esc_url( mxkonto_endpoint_url( 'edit-address' ) ) . '"><b>Adressen</b></a></div>'
		. '<p class="mxkonto-mf"><a href="' . esc_url( wc_logout_url() ) . '" class="mxkonto-out">Abmelden</a> <a href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a></p></div>';
	$kurse = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( true, 'mx_kurs' ) : '';
	$bere  = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( false, 'mx_bereich' ) : '';
	$flux  = function_exists( 'mxff_account_html' ) ? mxff_account_html() : '';
	if ( '' !== trim( (string) $kurse ) ) { $h .= '<div class="mxkonto-zb"><span class="mxkonto-tag">Meine Kurse</span>' . $kurse . '</div>'; }
	if ( '' !== trim( (string) $bere ) ) { $h .= '<div class="mxkonto-zb"><span class="mxkonto-tag">Meine Mitgliederbereiche</span>' . $bere . '</div>'; }
	if ( '' !== trim( (string) $flux ) ) { $h .= '<div class="mxkonto-zb"><span class="mxkonto-tag">Fragen an FLUX</span>' . $flux . '</div>'; }
	return $h . '</div>';
}

// Alle Zugaenge direkt auf der Startseite (Kurse, Mitgliederbereiche, Community, Fragen an FLUX)
function mxkonto_zugaenge( $uid, $meine ) {
	$kurse = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( true, 'mx_kurs' ) : '';
	$bere  = function_exists( 'mxk_account_courses_html' ) ? mxk_account_courses_html( false, 'mx_bereich' ) : '';
	$flux  = function_exists( 'mxff_account_html' ) ? mxff_account_html() : '';
	$h = '<div class="mxkonto-zg"><h3 class="mxkonto-zt">Meine Zugänge</h3>';
	$any = false;
	if ( '' !== trim( (string) $kurse ) ) { $any = true; $h .= '<div class="mxkonto-zb" id="mx-kurse"><span class="mxkonto-tag">Meine Kurse</span>' . $kurse . '</div>'; }
	if ( '' !== trim( (string) $bere ) ) { $any = true; $h .= '<div class="mxkonto-zb" id="mx-zugaenge"><span class="mxkonto-tag">Meine Mitgliederbereiche</span>' . $bere . '</div>'; }
	if ( function_exists( 'mxco_page_id' ) && mxco_page_id() ) {
		$any = true;
		$s = function_exists( 'mxco_stand' ) ? mxco_stand( $uid ) : array();
		$h .= '<div class="mxkonto-zb"><span class="mxkonto-tag">Community</span><div class="mxk-card"><h3>52 Wochen Community</h3><p class="mxk-small">' . ( $s ? 'Du bist dabei, mach weiter mit deiner Woche.' : 'Jede Woche ein Impuls, eine Aufgabe und eine Frage. Kostenlos.' ) . '</p><p><a class="mxk-btn" href="' . esc_url( mxco_url() ) . '">' . ( $s ? 'Zur Community' : 'Jetzt starten' ) . '</a></p></div></div>';
	}
	if ( '' !== trim( (string) $flux ) ) { $any = true; $h .= '<div class="mxkonto-zb"><span class="mxkonto-tag">Fragen an FLUX</span>' . $flux . '</div>'; }
	if ( ! $any ) { return ''; }
	return $h . '</div>';
}
