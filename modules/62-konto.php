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
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Mein Konto</span>'
		. $item( 'Bestellungen', mxkonto_endpoint_url( 'orders' ), in_array( $cur, array( 'orders', 'view-order' ), true ) )
		. $item( 'Kontodetails', mxkonto_endpoint_url( 'edit-account' ), 'edit-account' === $cur && 'passwort' !== $teil )
		. $item( 'Passwort ändern', add_query_arg( 'teil', 'passwort', mxkonto_endpoint_url( 'edit-account' ) ), 'edit-account' === $cur && 'passwort' === $teil )
		. $item( 'Adressen', mxkonto_endpoint_url( 'edit-address' ), 'edit-address' === $cur ) . '</div>';
	$z = '';
	if ( $hat['kurse'] ) { $z .= $item( 'Meine Kurse', mxkonto_endpoint_url( 'meine-kurse' ), 'meine-kurse' === $cur ); }
	if ( $hat['bereiche'] ) { $z .= $item( 'Meine Mitgliederbereiche', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ), 'meine-zugaenge' === $cur && 'flux' !== $nur ); }
	if ( $hat['flux'] ) { $z .= $item( 'Fragen an FLUX', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ), 'meine-zugaenge' === $cur && 'flux' === $nur ); }
	$z .= $item( 'Community', home_url( '/community/' ) );
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>' . $z . '</div>';
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del' . ( 'delete-account' === $cur ? ' is-active' : '' ) . '" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav>';
	// Handy und App: nur ein Zurueck-Knopf auf Unterseiten (auf der Startseite zeigt die Seite selbst das Menue)
	if ( 'dashboard' !== $cur ) { $h .= '<nav class="mxkonto-nav mxkonto-back" aria-label="Kontobereich"><a class="mxkonto-item" href="' . esc_url( mxkonto_endpoint_url( 'dashboard' ) ) . '">← Mein Konto</a></nav>'; }
	echo $h; // phpcs:ignore WordPress.Security.EscapeOutput
}

// Startseite des Kontos: Computer = Begruessung in der Mitte (Menue links), Handy und App = kompaktes Menue
// 52-Wochen-Programm: wo steht die Person? (neu = Woche 1, sonst die aktuelle Woche)
function mxkonto_programm( $uid ) {
	$gesamt = 52; $akt = 0; $url = home_url( '/community/' );
	if ( function_exists( 'mxco_weeks' ) ) { $g = count( mxco_weeks() ); if ( $g ) { $gesamt = $g; } }
	if ( function_exists( 'mxco_stand' ) ) { $akt = count( (array) mxco_stand( $uid ) ); }
	if ( function_exists( 'mxco_url' ) ) { $url = $akt ? mxco_url( array( 'woche' => $akt ) ) : mxco_url(); }
	elseif ( $akt ) { $url = add_query_arg( 'woche', $akt, $url ); }
	return array( 'gesamt' => $gesamt, 'akt' => $akt, 'url' => $url );
}



function mxkonto_dashboard() {
	$uid = get_current_user_id(); $vor = mxkonto_vorname( $uid ); $hat = mxkonto_hat();
	$b = function ( $t, $url ) { return '<a class="mxkd-b" href="' . esc_url( $url ) . '">' . esc_html( $t ) . '</a>'; };
	$t = function ( $titel, $txt, $url, $cls = '' ) { return '<a class="mxkd-k ' . $cls . '" href="' . esc_url( $url ) . '"><strong>' . esc_html( $titel ) . '</strong><span>' . esc_html( $txt ) . '</span></a>'; };
	$css = '<style>body.mxkonto-dash-seite.woocommerce-account .woocommerce{display:block!important}body.mxkonto-dash-seite .mxkonto-nav.mxkonto-side,body.mxkonto-dash-seite .mxkonto-nav.mxkonto-back,body.mxkonto-dash-seite .mxkonto-sub{display:none!important}'
		. '.mxkd{max-width:760px}.mxkd .mxkonto-hallo{margin:0 0 14px;font-size:28px;color:#14112b;font-weight:800}'
		. '.mxkd-det{padding:14px;border-radius:22px;background:#f4f2fc;border:1px solid #e4e0f2;margin:0 0 16px}.mxkd-g{display:grid;grid-template-columns:1fr 1fr;gap:8px}'
		. 'a.mxkd-b{display:flex;align-items:center;justify-content:center;text-align:center;min-height:48px;padding:10px 8px;border-radius:14px;background:#fff;border:1px solid #e4e0f2;color:#14112b!important;font-weight:700;font-size:15px;text-decoration:none!important}'
		. '.mxkd-f{display:flex;justify-content:space-between;gap:12px;margin-top:10px;padding-top:10px;border-top:1px solid #e4e0f2}.mxkd-f a{font-size:14px;text-decoration:none!important;color:#7a76a0!important}.mxkd-f a.mxkd-out{color:#a62523!important;font-weight:700}'
		. '.mxkd-t{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 12px}.mxkd-t a.mxkd-k:last-child:nth-child(odd){grid-column:1/-1}'
		. 'a.mxkd-k{display:flex;flex-direction:column;justify-content:center;gap:4px;min-height:110px;padding:18px 16px;border-radius:20px;text-decoration:none!important;color:#fff!important;background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 6px 16px rgba(43,22,112,.28)}'
		. 'a.mxkd-k strong{font-size:18px;line-height:1.25;color:#fff}a.mxkd-k span{font-size:13.5px;line-height:1.35;opacity:.85;color:#fff}'
		. 'a.mxkd-k.mxkd-lang{min-height:84px;background:linear-gradient(135deg,#8a6414,#c9a13b);box-shadow:0 6px 16px rgba(138,100,20,.3)}a.mxkd-k.mxkd-lang strong,a.mxkd-k.mxkd-lang span{color:#1d1400}'
		. '@media(max-width:420px){a.mxkd-k{padding:16px 12px}a.mxkd-k strong{font-size:16px}}</style>';
	$k = '';
	if ( $hat['kurse'] ) { $k .= $t( 'Meine Kurse', 'Deine gebuchten Kurse', mxkonto_endpoint_url( 'meine-kurse' ) ); }
	if ( $hat['bereiche'] ) { $k .= $t( 'Meine Zugänge', 'Deine Mitgliederbereiche', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ) ); }
	if ( $hat['flux'] ) { $k .= $t( 'Fragen an FLUX', 'Deine Fragen und Antworten', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ) ); }
	return $css . '<div class="mxkd"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2>'
		. '<div class="mxkd-det"><div class="mxkd-g">' . $b( 'Bestellungen', mxkonto_endpoint_url( 'orders' ) ) . $b( 'Kontodetails', mxkonto_endpoint_url( 'edit-account' ) ) . $b( 'Passwort ändern', add_query_arg( 'teil', 'passwort', mxkonto_endpoint_url( 'edit-account' ) ) ) . $b( 'Adressen', mxkonto_endpoint_url( 'edit-address' ) ) . '</div>'
		. '<div class="mxkd-f"><a href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkd-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></div>'
		. ( $k ? '<div class="mxkd-t">' . $k . '</div>' : '' )
		. $t( 'Community', 'Austausch, Beiträge und Meine Woche', home_url( '/community/' ), 'mxkd-lang' ) . '</div>';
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
	$z .= $item( 'Community', home_url( '/community/' ), ' mxkonto-lang' );
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>' . $z . '</div>';
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav></div>';
	return $h;
}

// ---------------------------------------------------------------------------
// 52-Wochen-Programm: auffaellige Kachel vor "Woche" und eigene Seite (?ansicht=programm)
// ---------------------------------------------------------------------------
// Kachel/Reiter "52 Wochen Programm" entfaellt: Start und Programm stehen im 52 Wochen Programm (Woche). Die Seite ?ansicht=programm bleibt fuer alte Links.
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['programm'] ); return $t; }, 200 );

add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'programm' !== $ans || ! function_exists( 'mxco_info_html' ) ) { return $x; }
	$weeks = mxco_weeks(); $pr = mxkonto_programm( $uid );
	$h = '<div class="mxco-zwei">' . mxco_info_html( $weeks ) . '<div class="mxk-card mxco-gate mxco-anm"><h3>Schön, dass du da bist, ' . esc_html( mxco_name( $uid ) ) . '</h3>';
	if ( $pr['akt'] ) {
		$h .= '<p>Du bist in Woche ' . (int) $pr['akt'] . ' von ' . (int) $pr['gesamt'] . ' und gehst in deinem eigenen Tempo weiter.</p><p><a class="mxk-btn" href="' . esc_url( $pr['url'] ) . '">Weiter mit Woche ' . (int) $pr['akt'] . '</a></p>';
	} else {
		$h .= '<p>Du startest mit Woche 1 und gehst in deinem eigenen Tempo weiter.</p>' . mxco_form( 'mxco_start', array(), 'Mit Woche 1 starten', 'mxk-btn', '<p class="mxk-small"><label><input type="checkbox" name="mxcx_mail" value="1"> Ich möchte einmal pro Woche eine Erinnerung per E-Mail mit meiner aktuellen Woche (jederzeit abbestellbar).</label></p>' );
	}
	$h .= '</div></div>';
	// Handy und App: wer schon dabei ist, sieht oben eine kleine Karte mit dem Weiter-Knopf (der lange Text folgt darunter)
	if ( $pr['akt'] && function_exists( 'mxa_ist_app' ) && mxa_ist_app() ) {
		$top = '<div class="mxk-card" style="padding:14px 16px;margin:0 0 14px"><b style="font-size:16px">Dein 52-Wochen-Programm</b><p style="margin:4px 0 10px;font-size:14.5px;line-height:1.45">Jede Woche bekommst du einen Impuls, eine kleine Aufgabe und eine Frage. Du bist in <b>Woche ' . (int) $pr['akt'] . ' von ' . (int) $pr['gesamt'] . '</b>.</p><a class="mxk-btn" style="text-decoration:none;margin:0;padding:10px 22px;font-size:15px;min-height:0;line-height:1.2" href="' . esc_url( $pr['url'] ) . '">Weiter mit Woche ' . (int) $pr['akt'] . '</a></div>';
		return $top . $h;
	}
	return $h;
}, 10, 3 );
