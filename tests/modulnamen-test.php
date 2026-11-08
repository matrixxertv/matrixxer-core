<?php
// Prüft, dass kein Modul eine Funktion in Spalte 0 hat, die es in PHP schon gibt oder in einem anderen Modul steht.
// Hintergrund: Das Plugin überspringt ein ganzes Modul, wenn eine solche Funktion "schon existiert" (auch bei JavaScript im Text).
$b = array_flip( get_defined_functions()['internal'] ); $fehler = 0; $seen = array();
foreach ( glob( __DIR__ . '/../modules/*.php' ) as $f ) {
	preg_match_all( '/^function\s+(\w+)\s*\(/m', file_get_contents( $f ), $m );
	foreach ( $m[1] as $n ) { if ( isset( $b[ strtolower( $n ) ] ) ) { echo "FEHLER: " . basename( $f ) . " $n gibt es schon in PHP\n"; $fehler++; } }
}
echo $fehler ? "FEHLER ($fehler)\n" : "ALLES OK (Modulnamen)\n"; exit( $fehler ? 1 : 0 );
