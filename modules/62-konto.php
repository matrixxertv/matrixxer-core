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
	$uid = get_current_user_id(); $vor = mxkonto_vorname( $uid );
	$hat = mxkonto_hat();
	$kach = function ( $t, $txt, $url ) { return '<a class="mxkonto-kachel" href="' . esc_url( $url ) . '"><strong>' . esc_html( $t ) . '</strong><span>' . esc_html( $txt ) . '</span></a>'; };
	$k = '';
	if ( $hat['kurse'] ) { $k .= $kach( 'Meine Kurse', 'Deine gebuchten Kurse ansehen', mxkonto_endpoint_url( 'meine-kurse' ) ); }
	if ( $hat['bereiche'] ) { $k .= $kach( 'Meine Mitgliederbereiche', 'Deine Zugänge öffnen', add_query_arg( 'nur', 'bereiche', mxkonto_endpoint_url( 'meine-zugaenge' ) ) ); }
	if ( $hat['flux'] ) { $k .= $kach( 'Fragen an FLUX', 'Deine Fragen und Antworten', add_query_arg( 'nur', 'flux', mxkonto_endpoint_url( 'meine-zugaenge' ) ) ); }
	$k .= $kach( 'Meine Community', 'Austausch, Beiträge und Meine Woche', home_url( '/community/' ) );
	$desk = '<div class="mxkonto-desk mxk"><h2 class="mxkonto-hallo">Hallo' . ( $vor ? ' ' . esc_html( $vor ) : '' ) . '</h2><p class="mxkonto-sub">Schön, dass du da bist. Das hier ist dein Konto.</p><div class="mxkonto-kacheln">' . $k . '</div>' . '</div>';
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
	$z .= $item( 'Community', home_url( '/community/' ), ' mxkonto-lang' );
	$h .= '<div class="mxkonto-grp"><span class="mxkonto-gt">Meine Zugänge</span>' . $z . '</div>';
	$h .= '<div class="mxkonto-fuss"><a class="mxkonto-del" href="' . esc_url( mxkonto_endpoint_url( 'delete-account' ) ) . '">Konto löschen</a><a class="mxkonto-out" href="' . esc_url( wc_logout_url() ) . '">Abmelden</a></div></nav></div>';
	return $h;
}

// Der Programm-Block (Community-Startseite und App-Startseite)
function mxkonto_programm_block() {
	$pr = mxkonto_programm( get_current_user_id() );
	$proz = $pr['akt'] ? min( 100, round( $pr['akt'] / $pr['gesamt'] * 100 ) ) : 0;
	$h = '<style>.mxprog{max-width:1040px;margin:26px auto 10px;padding:24px 26px;border-radius:20px;background:linear-gradient(135deg,#7c4dff,#5b35d6);color:#fff;box-sizing:border-box}.mxprog h3{margin:0 0 10px;font-size:22px;color:#fff}.mxprog p{margin:0 0 14px;line-height:1.6;color:#efe9ff}.mxprog .mxprog-st{font-size:14px;margin:0 0 8px;color:#e6defc}.mxprog i{display:block;height:8px;border-radius:99px;background:rgba(255,255,255,.28);overflow:hidden;margin-bottom:18px}.mxprog i b{display:block;height:100%;background:#fff;border-radius:99px}.mxprog a.mxprog-btn{display:inline-block;padding:12px 26px;border-radius:999px;background:#fff;color:#4a2bbd;font-weight:700;text-decoration:none}</style>';
	$h .= '<section class="mxprog"><h3>Dein 52-Wochen-Programm</h3>';
	$h .= '<p>Echte Veränderung entsteht nicht durch einen einzigen großen Moment, sondern durch kleine Schritte, die du regelmäßig gehst. Deshalb begleiten wir dich ein Jahr lang, Woche für Woche.</p><p>Jede Woche bekommst du einen <b>Impuls</b>, der dich zu einem Thema einstimmt, eine kleine <b>Aufgabe</b> für deinen Alltag und eine <b>Frage</b>, mit der du in dich hineinspürst.</p><p>Die Themen bauen aufeinander auf: Wer im Alltag wach wird, seine Träume erinnert und innere Blockaden löst, erlebt Bewusstseinsreisen und spirituelle Erfahrungen leichter, klarer und tiefer. Deshalb lohnt es sich, auch bei Themen dabeizubleiben, die dich nicht sofort ansprechen.</p>';
	if ( $pr['akt'] ) { $h .= '<p class="mxprog-st">Woche ' . (int) $pr['akt'] . ' von ' . (int) $pr['gesamt'] . '</p><i><b style="width:' . (int) $proz . '%"></b></i>'; }
	$h .= '<a class="mxprog-btn" href="' . esc_url( $pr['url'] ) . '">' . ( $pr['akt'] ? 'Weiter mit Woche ' . (int) $pr['akt'] : 'Mit Woche 1 starten' ) . '</a></section>';
	return $h;
}

// 52-Wochen-Programm: Block auf der Startseite der Community, direkt unter den Kacheln (vor dem Ideen-Kasten)
add_filter( 'the_content', function ( $c ) {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! in_the_loop() || ! is_main_query() || ! is_user_logged_in() ) { return $c; }
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) || ! empty( $_GET['woche'] ) ) { return $c; }
	$h = mxkonto_programm_block();
	return $c . $h;
}, 98 );

// Handy und App: breite Kachel zum 52-Wochen-Programm mit Kurzfassung und Fortschritt
function mxkonto_programm_mob( $uid ) {
	$pr = mxkonto_programm( $uid );
	$proz = $pr['akt'] ? min( 100, round( $pr['akt'] / $pr['gesamt'] * 100 ) ) : 0;
	return '<a class="mxkonto-progmob" href="' . esc_url( $pr['url'] ) . '"><strong>Dein 52-Wochen-Programm</strong><em>Echte Veränderung entsteht durch kleine Schritte, die du regelmäßig gehst. Ein Jahr lang, Woche für Woche: ein Impuls, eine kleine Aufgabe und eine Frage.</em><span>' . ( $pr['akt'] ? 'Woche ' . (int) $pr['akt'] . ' von ' . (int) $pr['gesamt'] . ' · weiter' : 'Mit Woche 1 starten' ) . '</span>' . ( $pr['akt'] ? '<i><b style="width:' . (int) $proz . '%"></b></i>' : '' ) . '</a>';
}

// Kompakte 52-Wochen-Kachel auf der Community-Startseite, direkt unter den Zaehlern (zwei Spalten breit, nur so hoch wie eine Kachel)
add_filter( 'mxco_oben', function ( $h, $uid ) {
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) || ! empty( $_GET['woche'] ) ) { return $h; }
	$pr = mxkonto_programm( $uid );
	$proz = $pr['akt'] ? min( 100, round( $pr['akt'] / $pr['gesamt'] * 100 ) ) : 0;
	$css = '<style>a.mxprog-k{display:block;box-sizing:border-box;width:50%;min-width:280px;margin:0 0 14px;padding:16px 20px;border-radius:18px;background:linear-gradient(135deg,#7c4dff,#5b35d6);color:#fff!important;text-decoration:none!important;min-height:110px}a.mxprog-k strong{display:block;font-size:17px;color:#fff}a.mxprog-k em{display:block;font-style:normal;margin:4px 0 8px;font-size:13.5px;line-height:1.4;color:#efe9ff}a.mxprog-k span{display:block;font-size:13px;font-weight:700;color:#fff;margin-bottom:6px}a.mxprog-k i{display:block;height:6px;border-radius:99px;background:rgba(255,255,255,.28);overflow:hidden}a.mxprog-k i b{display:block;height:100%;background:#fff;border-radius:99px}@media(max-width:700px){a.mxprog-k{width:100%}}.mxapp .mxprog{display:none!important}@media(max-width:860px){.mxprog{display:none!important}}</style>';
	return $h . $css . '<a class="mxprog-k" href="' . esc_url( $pr['url'] ) . '"><strong>Dein 52-Wochen-Programm</strong><em>Kleine Schritte, regelmäßig gegangen: ein Jahr lang, Woche für Woche.</em><span>' . ( $pr['akt'] ? 'Woche ' . (int) $pr['akt'] . ' von ' . (int) $pr['gesamt'] . ' · weiter' : 'Mit Woche 1 starten' ) . '</span>' . ( $pr['akt'] ? '<i><b style="width:' . (int) $proz . '%"></b></i>' : '' ) . '</a>';
}, 21, 2 );
