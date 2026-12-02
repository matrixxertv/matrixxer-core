<?php
/** Prüfung für das Muster „links Liste, rechts Anzeige“ in Meine Entwicklung. Aufruf: php tests/entwicklung-md-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../modules/92-entwicklung.php';
$f = array(); $z = 0;
function pruefe( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
pruefe( '' === mxen_md( array() ), 'leere Liste gibt nichts aus' );
$h = mxen_md( array( array( 't' => 'Heute', 'g' => 'Dezember 2026', 'h' => '<p>A</p>' ), array( 't' => 'Di, 1. Dezember', 's' => 'x', 'g' => 'Dezember 2026', 'h' => '<p>B</p>' ), array( 't' => 'Mo, 30. November', 'g' => 'November 2026', 'h' => '<p>C</p>' ) ) );
pruefe( 3 === substr_count( $h, 'class="mxen-mdb' ), 'drei Listeneinträge' );
pruefe( 3 === substr_count( $h, 'class="mxen-mdp' ), 'drei Anzeigen' );
pruefe( 2 === substr_count( $h, 'class="mxen-mdg"' ), 'zwei Monatsüberschriften' );
pruefe( 1 === substr_count( $h, 'mxen-mdp on' ) && 1 === substr_count( $h, 'mxen-mdb on' ), 'nur der erste ist offen' );
pruefe( false !== strpos( $h, '<select class="mxen-mds"' ) && 3 === substr_count( $h, '<option' ), 'Dropdown für das Handy' );
$h2 = mxen_md( array( array( 't' => 'Z', 'h' => '<p>D</p>' ) ) );
pruefe( false === strpos( $h2, '<style>' ) && false === strpos( $h2, '<script>' ), 'Stil und Skript nur einmal' );
pruefe( false === strpos( $h, '<details' ), 'keine Aufklapp-Zeilen' );
echo $z - count( $f ) . ' von ' . $z . ' OK' . "\n"; foreach ( $f as $x ) { echo "FEHLER: $x\n"; } exit( $f ? 1 : 0 );
