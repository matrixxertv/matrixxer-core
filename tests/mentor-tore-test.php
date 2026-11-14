<?php
// Mentor Portal: fünf individuelle Portale und drei Nebenpunkte, in der Übersicht anstelle von „Heute noch offen“ und auf der Portal-Startseite
$p = file_get_contents( __DIR__ . '/../modules/78-portal.php' ); $a = file_get_contents( __DIR__ . '/../modules/47-app.php' ); $fehler = 0;
function pruef( $b, $t ) { global $fehler; if ( $b ) { echo "ok: $t\n"; } else { echo "FEHLER: $t\n"; $fehler++; } }
foreach ( array( "'wandel' === \$k", "'klartraum' === \$k", "'wissen' === \$k", "'astral' === \$k" ) as $x ) { pruef( false !== strpos( $p, $x ), "eigenes Tor: $x" ); }
foreach ( array( 'Deep Dive', 'Ruhepol', 'Traumdeutung' ) as $x ) { pruef( false !== strpos( $p, "array( '$x'," ), "Nebenpunkt $x" ); }
pruef( false !== strpos( $p, 'mxp_tore_schloss' ), 'alle fünf Portale mit Schloss, solange nicht verkauft' );
pruef( false !== strpos( $p, 'return $h . mxp_tore_html( true );' ) && false === strpos( $p, 'mxp-or' ), 'Portal-Startseite zeigt die Tore statt des Orbits' );
pruef( false === strpos( $a, '$h .= mxht_offen_kachel(' ) && 2 === substr_count( $a, 'mxp_tore_html()' ), 'Übersicht: Tore statt „Heute noch offen“ (Test- und Normalansicht)' );
echo $fehler ? "FEHLER: $fehler\n" : "ALLES OK\n";
