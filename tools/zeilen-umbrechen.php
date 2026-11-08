<?php
/**
 * Bricht sehr lange Code-Zeilen sicher um. Es ändert NUR Leerzeichen und Zeilenumbrüche, nie den Code.
 * Aufruf:  php tools/zeilen-umbrechen.php modules/75-tagebuch-privat.php [Grenze=160]
 * Danach wird automatisch geprüft, dass die Befehle vorher und nachher exakt gleich sind (sonst bleibt die Datei unverändert).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$datei = $argv[1] ?? ''; $grenze = (int) ( $argv[2] ?? 160 );
if ( ! is_file( $datei ) ) { fwrite( STDERR, "Datei nicht gefunden\n" ); exit( 1 ); }
$alt = file_get_contents( $datei );
$tok = PhpToken::tokenize( $alt );

// Zeilen, die zu lang sind und nur normalen Code enthalten
$zeilen = explode( "\n", $alt ); $lang = array(); $sperr = array();
foreach ( $tok as $t ) {
	if ( in_array( $t->id, array( T_INLINE_HTML, T_CLOSE_TAG, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO ), true ) ) { $sperr[ $t->line ] = 1; }
	if ( in_array( $t->id, array( T_START_HEREDOC, T_END_HEREDOC, T_ENCAPSED_AND_WHITESPACE ), true ) ) { $sperr[ $t->line ] = 1; }
}
foreach ( $zeilen as $i => $z ) { if ( mb_strlen( $z ) > $grenze && empty( $sperr[ $i + 1 ] ) ) { $lang[ $i + 1 ] = 1; } }

$out = ''; $pstack = 0; $bstack = array(); $base = 0; $delta = 0; $letzte = 0; $skipws = false; $n = count( $tok );
$ind = function ( $extra = 0 ) use ( &$base, &$delta ) { return str_repeat( "\t", max( 0, $base + $delta + $extra ) ); };
$nl = function ( $extra = 0 ) use ( &$out, &$ind ) {
	$out = rtrim( $out, " \t" );
	if ( "\n" !== substr( $out, -1 ) ) { $out .= "\n"; }
	$out .= $ind( $extra );
};
$next = function ( $i ) use ( $tok, $n ) { for ( $j = $i + 1; $j < $n; $j++ ) { if ( T_WHITESPACE !== $tok[ $j ]->id ) { return $tok[ $j ]; } } return null; };
$curlen = function () use ( &$out ) { $p = strrpos( $out, "\n" ); return mb_strlen( false === $p ? $out : substr( $out, $p + 1 ) ); };

for ( $i = 0; $i < $n; $i++ ) {
	$t = $tok[ $i ]; $x = $t->text; $id = $t->id; $auf = isset( $lang[ $t->line ] );
	// Beginn einer langen Zeile: Einrückung merken
	if ( $auf && $t->line !== $letzte && T_WHITESPACE !== $id ) {
		$letzte = $t->line; preg_match( '/^\t*/', $zeilen[ $t->line - 1 ], $m ); $base = strlen( $m[0] ); $delta = 0;
	}
	if ( T_WHITESPACE === $id ) {
		if ( $skipws && false === strpos( $x, "\n" ) ) { $skipws = false; continue; }
		$skipws = false;
		if ( false !== strpos( $x, "\n" ) ) { $out = rtrim( $out, " \t" ); if ( "\n" === substr( $out, -1 ) ) { $x = substr( $x, strpos( $x, "\n" ) + 1 ); } }
		$out .= $x; continue;
	}
	$skipws = false;
	// Klammern und Schachtelung verfolgen (auch in langen Zeilen)
	$block = false;
	if ( '(' === $x || '[' === $x ) { $pstack++; }
	elseif ( ')' === $x || ']' === $x ) { $pstack--; }
	elseif ( T_CURLY_OPEN === $id || T_DOLLAR_OPEN_CURLY_BRACES === $id ) { $bstack[] = 'i'; }
	elseif ( '{' === $x ) { $bstack[] = 'b'; $block = true; }
	elseif ( '}' === $x ) { $was = array_pop( $bstack ); if ( 'b' === $was ) { $block = true; } }
	if ( ! $auf ) { $out .= $x; continue; }

	if ( '}' === $x && $block ) { $delta--; $nl(); $out .= $x; $nx = $next( $i ); if ( $nx && ! in_array( $nx->text, array( 'else', 'elseif', 'catch', 'finally', ')', ',', ';', '.', ']', '?', ':', 'while', '}' ), true ) ) { $nl(); $skipws = true; } continue; }
	if ( '.' === $x && $curlen() > 110 ) { $nl( 1 ); $out .= $x; continue; }
	$out .= $x;
	if ( '{' === $x && $block ) { $delta++; $nx = $next( $i ); if ( $nx && '}' !== $nx->text ) { $nl(); $skipws = true; } }
	elseif ( ';' === $x && 0 === $pstack ) { $nx = $next( $i ); if ( $nx && T_COMMENT !== $nx->id ) { $nl(); $skipws = true; } }
	elseif ( ',' === $x && $pstack > 0 && $curlen() > 130 ) { $nl( 1 ); $skipws = true; }
}
$neu = $out;

// Prüfung: vorher und nachher müssen exakt dieselben Befehle sein (nur Leerzeichen dürfen anders sein)
$a = array_map( function ( $t ) { return $t->id . ':' . $t->text; }, array_values( array_filter( PhpToken::tokenize( $alt ), function ( $t ) { return T_WHITESPACE !== $t->id; } ) ) );
$b = array_map( function ( $t ) { return $t->id . ':' . $t->text; }, array_values( array_filter( PhpToken::tokenize( $neu ), function ( $t ) { return T_WHITESPACE !== $t->id; } ) ) );
if ( $a !== $b ) { fwrite( STDERR, "ABBRUCH: Der Code würde sich ändern. Datei bleibt unverändert.\n" ); exit( 2 ); }
file_put_contents( $datei, $neu );
$z2 = explode( "\n", $neu ); $rest = 0; foreach ( $z2 as $z ) { if ( mb_strlen( $z ) > $grenze ) { $rest++; } }
echo 'Fertig. Zeilen vorher: ' . count( $zeilen ) . ', nachher: ' . count( $z2 ) . '. Noch über ' . $grenze . ' Zeichen: ' . $rest . "\n";
