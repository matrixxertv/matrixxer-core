<?php
/* Matrixxer Core – Modul: Englisch: Cookie-Banner */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Englischer Cookie-Banner (Plugin "GDPR Cookie Compliance")
 *
 * Uebersetzt den Cookie-Banner und das Einstellungsfenster auf englischen Seiten.
 * Auf deutschen Seiten bleibt alles unveraendert.
 *
 * Voraussetzung: Das Snippet "MENÜ DE EN" (v2) ist aktiv (liefert mx_is_english_page).
 */

function mx_cookie_banner_to_english( $html ) {
	$start = strpos( $html, 'id="moove_gdpr_cookie_info_bar"' );
	if ( false === $start ) {
		return $html;
	}
	$head = substr( $html, 0, $start );
	$tail = substr( $html, $start );

	$tail = str_replace(
		array(
			// Banner
			'Wir verwenden Cookies, um Dir die bestmögliche Erfahrung auf unserer Website zu bieten und damit die Seite richtig funktioniert für Deinen spirituellen Aufstieg. ;-)',
			'<p>In den <button',
			'kannst du erfahren, welche Cookies wir verwenden oder sie ausschalten.',
			'GDPR Cookie-Banner schließen',
			'GDPR Cookie-Banner',
			'aria-label="Zustimmen">Zustimmen<',
			'aria-label="Ablehnen">Ablehnen<',
			'aria-label="Zustimmen"',
			'aria-label="Ablehnen"',
			'aria-label="Einstellungen">Einstellungen<',
			'aria-label="Einstellungen"',
			'>Einstellungen<',
			// Einstellungsfenster
			'GDPR Cookie-Einstellungen schließen',
			'Datenschutz-Übersicht',
			'Diese Website verwendet Cookies, damit diese Webseite vernünftig funktioniert. Wenn Du die Cookies ablehnst, können Probleme auftauchen. Außerdem werden Cookie-Informationen in deinem Browser gespeichert und führen Funktionen aus, wie das Wiedererkennen von dir, wenn du auf unsere Website zurückkehrst, und hilft unserem Team zu verstehen, welche Abschnitte der Website für dich am interessantesten und nützlichsten sind und speichern Deine Zugangsdaten.',
			'Unbedingt notwendige Cookies sollten jederzeit aktiviert sein, damit wir deine Einstellungen für die Cookie-Einstellungen speichern können.',
			'Unbedingt notwendige Cookies',
			'Mehr Informationen über unsere',
			'Cookie-Richtlinien',
			'Cookie-Richtlinie',
			'Alle aktivieren',
			'Alle ablehnen',
			'Änderungen speichern',
			'>Aktiviert<',
			'>Deaktiviert<',
			'Zustimmen',
			'Ablehnen',
		),
		array(
			'We use cookies to give you the best possible experience on our website and to make sure the site works properly for your spiritual ascension. ;-)',
			'<p>In the <button',
			'you can find out which cookies we use or switch them off.',
			'Close GDPR cookie banner',
			'GDPR cookie banner',
			'aria-label="Accept">Accept<',
			'aria-label="Decline">Decline<',
			'aria-label="Accept"',
			'aria-label="Decline"',
			'aria-label="Settings">Settings<',
			'aria-label="Settings"',
			'>Settings<',
			'Close GDPR cookie settings',
			'Privacy overview',
			'This website uses cookies so that it works properly. If you decline cookies, problems may occur. Cookie information is also stored in your browser and performs functions such as recognising you when you return to our website, and helps our team understand which sections of the website you find most interesting and useful, and it saves your login details.',
			'Strictly necessary cookies should always be enabled so that we can save your cookie settings.',
			'Strictly necessary cookies',
			'More information about our',
			'Cookie Policy',
			'Cookie Policy',
			'Enable all',
			'Decline all',
			'Save changes',
			'>Enabled<',
			'>Disabled<',
			'Accept',
			'Decline',
		),
		$tail
	);

	// Link zur Cookie-/Datenschutzerklaerung: englische Seite
	$tail = str_replace(
		array(
			'https://matrixxer.com/datenschutzerklaerung/',
			'https://www.matrixxer.com/datenschutzerklaerung/',
		),
		home_url( '/privacy-policy/' ),
		$tail
	);

	return $head . $tail;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || ! function_exists( 'mx_is_english_page' ) || ! mx_is_english_page() ) {
		return;
	}
	ob_start( 'mx_cookie_banner_to_english' );
}, 23 );
