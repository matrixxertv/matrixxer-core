<?php
/* Matrixxer Core – Modul: Englisch: Footer */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Englischer Footer
 *
 * Uebersetzt auf englischen Seiten den Footer automatisch (Texte, Links, Beschriftungen).
 * Deutsche Seiten bleiben unveraendert. Der Footer im Astra-Builder muss NICHT geaendert werden.
 *
 * Voraussetzung: Das Snippet "MENÜ DE EN" (matrixxer-menu-und-sprache-v2) ist aktiv,
 * denn von dort kommt die Erkennung "ist das eine englische Seite?" (mx_is_english_page).
 *
 * Neue englische Zielseiten eintragen: unten in mx_footer_link_map() die leere URL ('') fuellen.
 * Eintraege mit leerer URL werden im englischen Footer ausgeblendet, bis es die Seite gibt.
 */

// Deutscher Pfad => englische Seite (url) und englische Beschriftung (label)
function mx_footer_link_map() {
	return array(
		// "Unsere Themen" -> "Our Topics"
		'/matrix-verlassen-unser-weg-aus-der-simulation/'    => array( 'url' => '/leaving-the-matrix-our-way-out-of-the-simulation/', 'label' => 'Leaving the Matrix' ),
		'/astralreisen-erfahrungen-techniken-hintergruende/' => array( 'url' => '/astral-projection-experiences-techniques-background/', 'label' => 'Astral Projection' ),
		'/luzides-traeumen/'                                 => array( 'url' => '/lucid-dreaming-techniques-experiences-dream-work/', 'label' => 'Lucid Dreaming' ),
		'/spirituelle-dissoziation/'                         => array( 'url' => '/spiritual-dissociation-our-experiences-perspective/', 'label' => 'Spiritual Dissociation' ),
		'/flux-channeling/'                                  => array( 'url' => '/channeling-experiences-with-flux-contact-with-the-spirit-world/', 'label' => 'FLUX & Channeling' ),
		'/erwachen-bewusstsein/'                             => array( 'url' => '/spiritual-awakening-understanding-consciousness/', 'label' => 'Awakening & Consciousness' ),
		'/geheimnisse-der-erde/'                             => array( 'url' => '/power-places-of-the-earth-mysteries-vortexes-myths/', 'label' => 'Secrets of the Earth' ),
		'/ufos-aliens/'                                      => array( 'url' => '/ufos-and-aliens-sightings-contacts-theories/', 'label' => 'UFOs & Aliens' ),
		// Rechtliches / Footer-Menue
		'/kundeninformationen/'                              => array( 'url' => '/customer-information/', 'label' => 'Customer Information' ),
		'/impressum/'                                        => array( 'url' => '/legal-notice-disclaimer/', 'label' => 'Legal Notice & Disclaimer' ),
		'/agb/'                                              => array( 'url' => '/terms-and-conditions-and-right-of-withdrawal/', 'label' => 'Terms and Conditions and Right of Withdrawal' ),
		'/datenschutzerklaerung/'                            => array( 'url' => '/privacy-policy/', 'label' => 'Privacy Policy' ),
		'/app-privacy-policy-datenschutz/'                   => array( 'url' => '/app-privacy-policy/', 'label' => 'App Privacy Policy' ),
		'/partner-anmeldung/'                                => array( 'url' => '/digistore-24-partner-signup/', 'label' => 'Digistore 24 – Partner Signup' ),
	);
}

function mx_footer_to_english( $html ) {
	if ( ! preg_match( '#<footer\b.*?</footer>#si', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		return $html;
	}
	$footer = $m[0][0];
	$map    = mx_footer_link_map();
	$home   = wp_parse_url( home_url(), PHP_URL_HOST );

	$path_of = function ( $href ) use ( $home ) {
		$parts = wp_parse_url( html_entity_decode( $href ) );
		if ( ! $parts ) {
			return null;
		}
		if ( ! empty( $parts['host'] ) && $parts['host'] !== $home && 'www.' . $parts['host'] !== $home && $parts['host'] !== 'www.' . $home ) {
			return null;
		}
		$path = isset( $parts['path'] ) ? $parts['path'] : '/';
		return trailingslashit( $path );
	};

	// 1) Listeneintraege ausblenden, deren englische Seite es noch nicht gibt
	$footer = preg_replace_callback(
		'#<li\b[^>]*>\s*<a\b[^>]*href="([^"]*)"[^>]*>.*?</a>\s*</li>\s*#is',
		function ( $mm ) use ( $map, $path_of ) {
			$path = $path_of( $mm[1] );
			if ( $path && isset( $map[ $path ] ) && '' === $map[ $path ]['url'] ) {
				return '';
			}
			return $mm[0];
		},
		$footer
	);

	// 2) Links und Beschriftungen tauschen
	$footer = preg_replace_callback(
		'#<a\b([^>]*?)href="([^"]*)"([^>]*)>(.*?)</a>#is',
		function ( $mm ) use ( $map, $path_of ) {
			$path  = $path_of( $mm[2] );
			$href  = $mm[2];
			$inner = $mm[4];
			if ( $path && isset( $map[ $path ] ) && '' !== $map[ $path ]['url'] ) {
				$href = home_url( $map[ $path ]['url'] );
				// Beschriftung nur tauschen, wenn der Link reinen Text enthaelt (kein Bild)
				if ( false === strpos( $inner, '<' ) ) {
					$decoded = trim( html_entity_decode( $inner ) );
					if ( 'HIER' === $decoded ) {
						$inner = 'here';
					} else {
						$inner = esc_html( $map[ $path ]['label'] );
					}
				}
			}
			return '<a' . $mm[1] . 'href="' . $href . '"' . $mm[3] . '>' . $inner . '</a>';
		},
		$footer
	);

	// 3) Externe Links (deutsche Blog-Domain -> englische)
	$footer = str_replace(
		array(
			'https://www.matrixblogger.de/luzides-traeumen-astralreisen-und-die-zirbeldruese/',
			'https://www.matrixblogger.de/',
		),
		array(
			home_url( '/jonathans-spiritual-books/' ),
			'https://www.matrixblogger.com/',
		),
		$footer
	);

	// 4) Newsletter: Geschenk-Satz ("Tanja Träumt") komplett entfernen, Links auf die englische Seite
	$footer = preg_replace(
		'#<span\b[^>]*>\s*<a\b[^>]*>\s*„Tanja Träumt.*?E-Book\s*</a>\s*</span>#us',
		'',
		$footer
	);
	$footer = preg_replace(
		'#href="https?://(?:www\.)?matrixxer\.com/newsletter/?"#i',
		'href="' . esc_url( home_url( '/newsletter-en/' ) ) . '"',
		$footer
	);

	// 5) Texte
	$footer = str_replace(
		array(
			'Unsere Themen',
			'Newsletter anmelden und Geschenk sichern:',
			'Newsletter anmelden und Geschenk sichern',
			'Affiliate werden',
			'Gehirnkicker – Shop für binaurale Beats',
			'onathans spirituelle Bücher',
		),
		array(
			'Our Topics',
			'Subscribe to our newsletter',
			'Subscribe to our newsletter',
			'Become an affiliate',
			'Gehirnkicker – Shop for binaural beats',
			'Jonathan\'s spiritual books',
		),
		$footer
	);

	$footer = preg_replace(
		'#©\s*Matrixxer LLC, 2018 Spiritualität.*?Kundeninformationen#us',
		'© Matrixxer LLC, 2018 Spirituality, Leaving the Matrix and Expanding Consciousness. Also on YouTube. Payments and taxation are handled by Digistore24. Our products are not medicines and do not replace medical treatment. Customer information',
		$footer
	);

	return substr_replace( $html, $footer, $m[0][1], strlen( $m[0][0] ) );
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || ! function_exists( 'mx_is_english_page' ) || ! mx_is_english_page() ) {
		return;
	}
	ob_start( 'mx_footer_to_english' );
}, 20 );
