<?php
/**
 * Matrixxer Core: Hover-Schutz für die neuen Ansichten (Funktionen mxhs_).
 * Manche Themes färben Buttons beim Darüberfahren oder Antippen (Hintergrund, Rundung, Innenabstand). Damit die Kacheln, Zeilen und Chips der neuen
 * Ansichten dabei lesbar bleiben, bekommt jede Regel für einen Knopf (oder Link) dieselben Eigenschaften noch einmal für :hover, :focus und :active.
 * Die Spezifität liegt dadurch über der des Themes, das Aussehen ändert sich nicht.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxhs_guard( $css, $klassen ) {
	$klassen = array_values( array_filter( (array) $klassen ) ); if ( ! $klassen ) { return $css; }
	$alt = implode( '|', array_map( function ( $k ) { return preg_quote( $k, '/' ); }, $klassen ) );
	return preg_replace_callback( '/([^{}]+)\{([^{}]*)\}/', function ( $m ) use ( $alt ) {
		if ( false !== strpos( $m[1], '@' ) ) { return $m[0]; }
		$neu = array();
		foreach ( explode( ',', $m[1] ) as $s ) {
			$s = trim( $s ); if ( '' === $s || false !== strpos( $s, ':' ) ) { continue; }
			if ( preg_match( '/(?:^|[\s>+~])(?:button|a)?(?:\.[a-z0-9_-]+)*\.(?:' . $alt . ')(?:\.[a-z0-9_-]+)*$/i', $s ) ) { $neu[] = $s . ':hover'; $neu[] = $s . ':focus'; $neu[] = $s . ':active'; }
		}
		return $neu ? $m[0] . implode( ',', $neu ) . '{' . $m[2] . '}' : $m[0];
	}, $css );
}
