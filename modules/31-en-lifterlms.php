<?php
/* Matrixxer Core – Modul: Englisch: LifterLMS */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: LifterLMS-Kurse auf Englisch
 *
 * Zeigt auf englischen Kurs- und Lektionsseiten (und Kontoseiten, wenn sie als englisch erkannt werden)
 * alle Oberflaechentexte von LifterLMS, Astra, WooCommerce und WordPress auf Englisch,
 * z. B. "Lesson 1 of 10" statt "Lektion 1 von 10", "Join Now", "Leave a comment".
 * Ohne Uebersetzungsdatei: es wird einfach der englische Originaltext benutzt.
 *
 * Voraussetzung: Snippet "MENÜ DE EN" (liefert mx_is_english_page). WPCode: PHP-Snippet, "Überall ausführen".
 *
 * Englische Kurse: unten bei mxl_english_course_ids() die Beitrags-ID des englischen Kurses eintragen
 * (im Kurs-Editor in der Adresszeile: post=36963). Seine Lektionen werden dann automatisch englisch.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function mxl_english_course_ids() {
	return array( 36963 ); // What is the Matrix – Free Beginner Seminar; weitere englische Kurse hier mit Komma ergänzen
}

function mxl_is_english() {
	static $r = null;
	if ( null !== $r ) return $r;
	if ( is_admin() || ! did_action( 'wp' ) ) return false; // zu frueh: nichts zwischenspeichern
	$r = false;
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) {
		$r = true;
	} elseif ( is_singular( array( 'course', 'lesson', 'llms_quiz' ) ) ) {
		$id = (int) get_queried_object_id();
		$course = (int) get_post_meta( $id, '_llms_parent_course', true );
		if ( ! $course ) $course = $id;
		$r = in_array( $course, mxl_english_course_ids(), true );
	}
	return $r;
}

function mxl_en_domain( $d ) {
	return in_array( $d, array( 'lifterlms', 'astra', 'woocommerce', 'default' ), true );
}

add_filter( 'gettext', function ( $translated, $text, $domain ) {
	return ( mxl_en_domain( $domain ) && mxl_is_english() ) ? $text : $translated;
}, 10, 3 );

add_filter( 'gettext_with_context', function ( $translated, $text, $context, $domain ) {
	return ( mxl_en_domain( $domain ) && mxl_is_english() ) ? $text : $translated;
}, 10, 4 );

add_filter( 'ngettext', function ( $translated, $single, $plural, $number, $domain ) {
	return ( mxl_en_domain( $domain ) && mxl_is_english() ) ? ( 1 === (int) $number ? $single : $plural ) : $translated;
}, 10, 5 );

add_filter( 'ngettext_with_context', function ( $translated, $single, $plural, $number, $context, $domain ) {
	return ( mxl_en_domain( $domain ) && mxl_is_english() ) ? ( 1 === (int) $number ? $single : $plural ) : $translated;
}, 10, 6 );
