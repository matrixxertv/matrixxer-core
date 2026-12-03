<?php
// Mentor Portal: fünf individuelle Portale und drei Nebenpunkte, in der Übersicht anstelle von „Heute noch offen“ und auf der Portal-Startseite
$p = file_get_contents( __DIR__ . '/../modules/78-portal.php' ); $a = file_get_contents( __DIR__ . '/../modules/47-app.php' ); $fehler = 0;
function pruef( $b, $t ) { global $fehler; if ( $b ) { echo "ok: $t\n"; } else { echo "FEHLER: $t\n"; $fehler++; } }
foreach ( array( "'wandel' === \$k", "'klartraum' === \$k", "'wissen' === \$k", "'astral' === \$k", "'durchlauf' === \$k", "'matrix' === \$k", "'ego' === \$k" ) as $x ) { pruef( false !== strpos( $p, $x ), "eigenes Tor: $x" ); }
foreach ( array( 'Meine Analyse mit Alma', 'Ruhepol', 'Traumdeutung mit Luna' ) as $x ) { pruef( false !== strpos( $p, "array( '$x'," ), "Kachel $x" ); }
foreach ( array( "array( 'durchlauf', 'Deep Dive', 'Ego & Aspekte'", "'Dissozia&shy;tion', 'Matrix & Realität'" ) as $x ) { pruef( false !== strpos( $p, $x ), "Portal: $x" ); }
pruef( false === strpos( $p, "array( 'Deep Dive', \$dk" ) && false !== strpos( $p, 'Sechs Portale' ) && false !== strpos( $p, "array( 'astral', 'Astral" ) && false === strpos( $p, "array( 'ego'," ) && false === strpos( $p, "array( 'matrix'," ), 'sechs Portale: Ego bei Deep Dive, Matrix bei Dissoziation' );
pruef( false !== strpos( $p, "mxbn_html( array( 'rsonly' => 1 ) )" ) && false !== strpos( $p, "mxbn_html( array( 'slim' => 1 ) )" ) && false !== strpos( $p, 'function mxp_teil_html' ), 'Deep Dive enthält Ego & Aspekte, Dissoziation enthält Matrix & Realität' );
pruef( false !== strpos( $p, 'mxp_tore_schloss' ), 'alle fünf Portale mit Schloss, solange nicht verkauft' );
pruef( false !== strpos( $p, "mxp_tore_html( true ) . '</div>'" ) && false === strpos( $p, 'mxp-or' ), 'Portal-Startseite zeigt die Tore statt des Orbits' );
pruef( false === strpos( $a, '$h .= mxht_offen_kachel(' ) && 2 === substr_count( $a, 'mxp_tore_html()' ), 'Übersicht: Tore statt „Heute noch offen“ (Test- und Normalansicht)' );
echo $fehler ? "FEHLER: $fehler\n" : "ALLES OK\n";

// Obermenü neu und Umbenennung (1.378.0)
$m = file_get_contents( __DIR__ . '/../modules/47-app.php' ); $p = file_get_contents( __DIR__ . '/../modules/78-portal.php' ); $z = file_get_contents( __DIR__ . '/../modules/48-zaehler.php' );
foreach ( array(
	'Leiste auf Unterseiten' => false !== strpos( $m, 'function mxa_sub_leiste' ) && false !== strpos( $z, 'mxa_sub_leiste( $uid )' ),
	'Reihenfolge Desktop' => false !== strpos( $m, "array( 'todo', 'woche', 'labor', 'atmen', 'lernen', 'portal', 'lesen' )" ),
	'App ohne Reiter' => false !== strpos( $m, "return 'uebersicht' === \$aktiv ? \$h : '';" ),
	'Klartraum mit Luna' => false !== strpos( $p, "'Klartraum', 'mit Luna'" ) && false === strpos( $p, "'Klartraum', 'Unterricht'" ),
) as $n => $ok ) { echo ( $ok ? 'ok: ' : 'FEHLT: ' ) . $n . "\n"; if ( ! $ok ) { $fehl = true; } }
if ( ! empty( $fehl ) ) { exit( 1 ); }
