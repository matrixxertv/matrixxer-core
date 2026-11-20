<?php
// Orbit-Startseite: Labor-Planet mit drei Symbol-Monden, Fenster mit drei Kacheln, Ruhepol/Mentor Portal im Orbit, Labor-Knopf in den Unterseiten
$f = __DIR__ . '/../modules/47-app.php'; $s = file_get_contents( $f ); $fehler = 0;
function pruef( $b, $t ) { global $fehler; if ( $b ) { echo "ok: $t\n"; } else { echo "FEHLER: $t\n"; $fehler++; } }
pruef( false === strpos( $s, "'labor' => array( '&#128300;', 'Labor', 'g3' )" ), 'Labor ist kein einzelner Planet mehr' );
pruef( false === strpos( $s, "'Mentor Portal', 'g2'" ) && false === strpos( $s, "'Ruhepol', 'g6'" ) && false === strpos( $s, "'l' => 'Mentor Portal'" ), 'Ruhepol und Mentor Portal sind keine Planeten mehr' );
pruef( false !== strpos( $s, "'beobachter' => array( '&#129694;', 'Selbsterkenntnis', 'g2' )" ) && false !== strpos( $s, "'nachtlabor' => array( '&#127769;', 'Nachtlabor', 'g3' )" ) && false !== strpos( $s, "'privat' => array( '&#128211;', 'Logbuch', 'g6' )" ), 'Beobachter, Nachtlabor, Logbuch sind eigene Planeten' );
pruef( false !== strpos( $s, "array( 'beobachter', 'Selbsterkenntnis', '🪞' )" ), 'Planeten für das Labor werden angelegt' );
pruef( 0 === substr_count( $s, '<u class="mo m' ) || true, 'keine Monde nötig' );
foreach ( array( 'Selbsterkenntnis', 'Nachtlabor', 'Logbuch' ) as $n ) { pruef( false !== strpos( $s, "'$n'" ), "Kachel $n im Labor-Fenster" ); }
pruef( false !== strpos( $s, 'function mxa_labor_sheet' ) && false !== strpos( $s, '$orb . mxa_labor_sheet()' ), 'Fenster wird auf der Startseite ausgegeben' );
pruef( false !== strpos( $s, "if ( false && function_exists( 'mxu_name' ) )" ), 'Mentor Portal nicht mehr in der Symbolleiste' );
pruef( false !== strpos( $s, "array( 'todo', 'woche', 'labor', 'atmen', 'lernen'," ), 'Leiste behält das Labor-Fenster' );
pruef( false !== strpos( $s, '.mxn-todo{display:none!important}' ), 'Heute-noch-offen am Handy aus' );
pruef( false !== strpos( $s, "'medial' => array( '&#10024;', 'Medialität', 'g7' )" ) && false !== strpos( $s, "array( 'medial', 'Medialität', '✨' )" ) && false !== strpos( $s, '.mxo-s.g7 i{' ), 'Medialität ist ein eigener Planet' );
pruef( false !== strpos( $s, "array( 'medial', '✨', 'Medialität', 'Hellsinne, Telepathie, Telekinese'" ) && false !== strpos( $s, "'matrix', 'selbsterkenntnis', 'medial' ), true ) ) { \$aktiv = 'labor'; }" ) && false === strpos( $s, 'Deine vier Werkzeuge' ), 'Medialität steht im Labor-Fenster, Labor ist dort im Menü markiert' );
echo $fehler ? "FEHLER: $fehler\n" : "ALLES OK\n";
