<?php
// Orbit-Startseite: Labor-Planet mit drei Symbol-Monden, Fenster mit drei Kacheln, Ruhepol/Mentor Portal im Orbit, Labor-Knopf in den Unterseiten
$f = __DIR__ . '/../modules/47-app.php'; $s = file_get_contents( $f ); $fehler = 0;
function pruef( $b, $t ) { global $fehler; if ( $b ) { echo "ok: $t\n"; } else { echo "FEHLER: $t\n"; $fehler++; } }
pruef( false !== strpos( $s, "'labor' => array( '&#128300;', 'Labor', 'g3' )" ), 'Labor ist Planet g3' );
pruef( false !== strpos( $s, "'portal' => array( '&#128760;', 'Mentor Portal', 'g2' )" ), 'Mentor Portal ist Planet g2' );
pruef( false !== strpos( $s, "'ruhepol' => array( '&#129496;', 'Ruhepol', 'g6' )" ), 'Ruhepol ist Planet g6' );
pruef( false === strpos( $s, "'ansicht=beobachter' => array(" ) && false === strpos( $s, "'ansicht=nachtlabor' => array( '&#128300;'" ) && false === strpos( $s, "'Logbuch', 'g6'" ), 'Beobachter, Nachtlabor, Logbuch sind keine Planeten mehr' );
pruef( 3 === substr_count( $s, '<u class="mo m' ), 'drei Monde' );
foreach ( array( 'Beobachter', 'Nachtjournal', 'Logbuch' ) as $n ) { pruef( false !== strpos( $s, "'$n'" ), "Kachel $n im Labor-Fenster" ); }
pruef( false !== strpos( $s, 'function mxa_labor_sheet' ) && false !== strpos( $s, '$orb . mxa_labor_sheet()' ), 'Fenster wird auf der Startseite ausgegeben' );
pruef( false !== strpos( $s, "if ( false && function_exists( 'mxu_name' ) )" ), 'Mentor Portal nicht mehr in der Symbolleiste' );
pruef( false !== strpos( $s, "'labor' => 1" ) && false !== strpos( $s, 'data-labor="1" role="button"' ) && false !== strpos( $s, "array( 'todo', 'woche', 'labor', 'atmen', 'academy'," ), 'Unterseiten zeigen nur Labor' );
pruef( false !== strpos( $s, '.mxn-todo{display:none!important}' ), 'Heute-noch-offen am Handy aus' );
echo $fehler ? "FEHLER: $fehler\n" : "ALLES OK\n";
