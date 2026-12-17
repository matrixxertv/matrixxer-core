<?php
// Vorab-Prüfung vor jedem Release: Syntaxfehler und doppelte Funktions-/Klassennamen in den PHP-Dateien.
// Ein doppelter Name würde die ganze Website abstürzen lassen. Ruft man: php tools/pruefen.php
$root = dirname( __DIR__ ); $fehler = array(); $seen = array();
$dateien = array_merge( array( $root . '/matrixxer-core.php' ), glob( $root . '/modules/*.php' ), glob( $root . '/includes/*.php' ), glob( $root . '/data/*.php' ) );
foreach ( $dateien as $f ) {
	$code = file_get_contents( $f ); $rel = substr( $f, strlen( $root ) + 1 );
	try { token_get_all( $code, TOKEN_PARSE ); } catch ( ParseError $e ) { $fehler[] = "Syntaxfehler in $rel Zeile " . $e->getLine() . ': ' . $e->getMessage(); continue; }
	$t = token_get_all( $code ); $n = count( $t ); $methode = array(); $d = 0; $kl = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$x = $t[ $i ];
		if ( '{' === $x || ( is_array( $x ) && in_array( $x[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) { $d++; continue; }
		if ( '}' === $x ) { $d--; while ( $kl && end( $kl ) > $d ) { array_pop( $kl ); } continue; }
		if ( ! is_array( $x ) ) { continue; }
		if ( in_array( $x[0], array( T_CLASS, T_INTERFACE, T_TRAIT ), true ) ) {
			$j = $i + 1; while ( is_array( $t[ $j ] ) && T_WHITESPACE === $t[ $j ][0] ) { $j++; }
			if ( is_array( $t[ $j ] ) && T_STRING === $t[ $j ][0] ) { $seen[ strtolower( $t[ $j ][1] ) ][] = "$rel:" . $x[2]; $kl[] = $d + 1; }
		}
		if ( T_FUNCTION === $x[0] && ! $kl ) {
			$j = $i + 1; while ( is_array( $t[ $j ] ) && T_WHITESPACE === $t[ $j ][0] ) { $j++; }
			if ( is_array( $t[ $j ] ) && T_STRING === $t[ $j ][0] ) { $seen[ 'f:' . strtolower( $t[ $j ][1] ) ][] = "$rel:" . $x[2]; }
		}
	}
}
foreach ( $seen as $name => $orte ) { if ( count( $orte ) > 1 ) { $fehler[] = 'Doppelter Name ' . $name . ' in: ' . implode( ', ', $orte ); } }
if ( $fehler ) { foreach ( $fehler as $z ) { fwrite( STDERR, "FEHLER: $z\n" ); } exit( 1 ); }
echo 'Prüfung ok: ' . count( $dateien ) . " PHP-Dateien, keine Syntaxfehler, keine doppelten Namen.\n";
