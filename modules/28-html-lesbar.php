<?php
/* Matrixxer Core – Modul: HTML-Code lesbarer machen */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Lesbarer Code auf Seiten im neuen Design
 * WPCode: "PHP-Snippet", Ort: "Überall ausführen".
 *
 * WordPress fügt sonst in HTML mit Zeilenumbrüchen automatisch <p>- und <br>-Tags ein
 * und zerschießt damit das Design. Dieses Snippet schaltet das automatische Formatieren
 * (wpautop) nur bei Inhalten ab, die das neue Design enthalten (class="mxh").
 * Dort darf der Code in der Code-Ansicht mit Zeilenumbrüchen und Einrückungen stehen.
 * Alle anderen Seiten und Produkte bleiben unverändert.
 * Bereits vorhandene einzeilige Seiten sehen exakt gleich aus wie vorher.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_filter( 'the_content', function ( $content ) {
	if ( false !== strpos( (string) $content, 'class="mxh' ) ) {
		remove_filter( 'the_content', 'wpautop' );
		remove_filter( 'the_content', 'wptexturize' );
	}
	return $content;
}, 9 );

/* Nach dem Inhalt die Formatierung für alle folgenden Inhalte wieder einschalten (z. B. Beiträge in Widgets) */
add_filter( 'the_content', function ( $content ) {
	if ( ! has_filter( 'the_content', 'wpautop' ) ) {
		add_filter( 'the_content', 'wpautop' );
	}
	if ( ! has_filter( 'the_content', 'wptexturize' ) ) {
		add_filter( 'the_content', 'wptexturize' );
	}
	return $content;
}, 9999 );
