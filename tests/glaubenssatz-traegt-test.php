<?php
// Test: Sätze, die die Person tragen, landen nicht in „Noch ohne neuen Satz“
define( 'ABSPATH', '/' ); $GLOBALS['m'] = array();
function add_action() {} function add_filter() {} function get_current_user_id() { return 1; }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['m'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['m'][ $k ] = $v; }
function mxbo_liste( $k ) { return $GLOBALS['m'][ $k ] ?? array(); }
function wp_strip_all_tags( $t ) { return strip_tags( $t ); }
function mb_strimwidth_x() {}
$src = file_get_contents( __DIR__ . '/../modules/92-entwicklung.php' );
$ex = function ( $name ) use ( $src ) { $i = strpos( $src, 'function ' . $name . '(' ); $d = 0; $st = false; for ( $k = strpos( $src, '{', $i ); $k < strlen( $src ); $k++ ) { if ( '{' === $src[ $k ] ) { $d++; } elseif ( '}' === $src[ $k ] ) { $d--; if ( 0 === $d ) { return substr( $src, $i, $k - $i + 1 ); } } } };
foreach ( array( 'mxen_norm', 'mxen_pa_k', 'mxen_pa_gleich', 'mxen_pa', 'mxen_pa_trag_liste', 'mxen_pa_ist_trag', 'mxen_paare_sammeln' ) as $f ) { eval( $ex( $f ) ); }
$ok = 0; $f = 0; $t = function ( $c, $n ) use ( &$ok, &$f ) { if ( $c ) { $ok++; } else { $f++; echo "FAIL: $n\n"; } };
$GLOBALS['m']['mxbo_gs'] = array(
	array( 'id' => 'a1', 'ts' => 5, 't' => 'Ich glaube an vollkommene Heilung', 'th' => 'Körper', 'pol' => 'pos' ),
	array( 'id' => 'a2', 'ts' => 4, 't' => 'Ich bin nicht genug', 'th' => 'Wert', 'pol' => 'neg' ),
	array( 'id' => 'a3', 'ts' => 3, 't' => 'Er ist der Eine. Ich darf vertrauen', 'th' => 'Glaube' ),
	array( 'id' => 'a4', 'ts' => 2, 't' => 'Ich bin gut', 'th' => 'Wert', 'n' => 'Ich bin genug', 'pol' => 'neg' ),
);
list( $p, $o, $tr ) = mxen_paare_sammeln();
$t( 1 === count( $p ), 'ein Paar' ); $t( 1 === count( $tr ) && 'Ich glaube an vollkommene Heilung' === $tr[0]['alt'], 'positiver Satz trägt' );
$t( 2 === count( $o ), 'zwei offen' );
// Satz ohne Markierung per „trägt mich“ merken
$GLOBALS['m']['mxen_pa_trag'] = array( md5( mxen_norm( 'Er ist der Eine. Ich darf vertrauen' ) ) );
list( $p, $o, $tr ) = mxen_paare_sammeln();
$t( 2 === count( $tr ), 'gemerkter Satz trägt' ); $t( 1 === count( $o ) && 'Ich bin nicht genug' === $o[0]['alt'], 'nur der bremsende bleibt offen' );
echo "$ok OK, $f Fehler\n"; exit( $f ? 1 : 0 );
