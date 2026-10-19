<?php
/* Matrixxer Core – Modul: Bewertungs-Slider (EN) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer – Bewertungs-Slider auf englischen Seiten auf Englisch.
 * WPCode: "PHP-Snippet", Ort: "Überall ausführen".
 * Übersetzt die festen Texte des Slider-Widgets (nicht die Texte der Kundenbewertungen selbst):
 * "Mehr anzeigen", "Verifizierter Käufer", "Anonym", "Rezensent", "vor 7 Tagen" ...
 * Voraussetzung: Menü-Snippet (liefert mx_is_english_page).
 */
if ( ! function_exists( 'mx_slider_to_english' ) ) {

	function mx_slider_to_english( $html ) {
		$html = str_replace(
			array( 'Mehr anzeigen', 'Weniger anzeigen', 'Verifizierter Käufer', 'Verifizierter Kauf', 'Anonym ', 'Anonym<', 'Rezensent', 'Alle Bewertungen', 'Bewertungen lesen' ),
			array( 'Show more', 'Show less', 'Verified buyer', 'Verified purchase', 'Anonymous ', 'Anonymous<', 'Reviewer', 'All reviews', 'Read the reviews' ),
			$html
		);

		// "vor 7 Tagen" -> "7 days ago"
		$units = array(
			'Minute' => 'minute', 'Minuten' => 'minutes', 'Stunde' => 'hour', 'Stunden' => 'hours',
			'Tag' => 'day', 'Tagen' => 'days', 'Woche' => 'week', 'Wochen' => 'weeks',
			'Monat' => 'month', 'Monaten' => 'months', 'Jahr' => 'year', 'Jahren' => 'years',
		);
		$html = preg_replace_callback(
			'/vor (\d+) (Minuten|Minute|Stunden|Stunde|Tagen|Tag|Wochen|Woche|Monaten|Monat|Jahren|Jahr)\b/u',
			function ( $m ) use ( $units ) {
				return $m[1] . ' ' . $units[ $m[2] ] . ' ago';
			},
			$html
		);
		$html = preg_replace(
			array( '/vor einer Minute/u', '/vor einer Stunde/u', '/vor einem Tag/u', '/vor einer Woche/u', '/vor einem Monat/u', '/vor einem Jahr/u', '/\bgestern\b/u' ),
			array( '1 minute ago', '1 hour ago', '1 day ago', '1 week ago', '1 month ago', '1 year ago', 'yesterday' ),
			$html
		);
		return $html;
	}

	add_action( 'template_redirect', function () {
		if ( is_admin() || is_feed() ) { return; }
		if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) {
			ob_start( 'mx_slider_to_english' );
		}
	}, 24 );
}
