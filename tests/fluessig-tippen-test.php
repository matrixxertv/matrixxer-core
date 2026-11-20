<?php
// Flüssig tippen (modules/118-fluessig-tippen.php): beim Tippen ruhen Animationen und Unschärfe der Startseite, die zwei Beobachter arbeiten gebündelt.
//   php tests/fluessig-tippen-test.php
if ( PHP_SAPI !== 'cli' ) { exit; }
define( 'ABSPATH', '/x/' ); $fehler = 0; function p( $b, $t ) { global $fehler; if ( ! $b ) { echo "FEHLER: $t\n"; $fehler++; } }
function add_action() {} function is_user_logged_in() { return true; } function is_admin() { return false; }
require __DIR__ . '/../modules/118-fluessig-tippen.php';
$c = mxft_css(); $j = mxft_js();
p( false !== strpos( $c, 'html.mx-tippt:not(#mxft):not(#mxft2) .mxa *' ) && false !== strpos( $c, 'animation-play-state:paused' ) && false !== strpos( $c, 'backdrop-filter:none' ), 'Animationen und Unschärfe ruhen nur unter html.mx-tippt und nur auf der Startseite (.mxa)' );
p( false === strpos( $c, 'html.mx-tippt *' ) && false === strpos( $c, 'html.mx-tippt body' ), 'Karten und Fenster außerhalb der Startseite behalten ihre Animation (sie öffnen sich sonst nur halb)' );
p( false !== strpos( $j, 'focusin' ) && false !== strpos( $j, 'focusout' ) && false !== strpos( $j, 'mx-tippt' ) && ! preg_match( '/^function /m', $j ), 'Skript setzt und löst die Klasse, kein „function“ am Zeilenanfang' );
$a = file_get_contents( __DIR__ . '/../modules/11-barrierefreiheit.php' ); p( false === strpos( $a, 'new MutationObserver(runAllFixes)' ) && false !== strpos( $a, 'new MutationObserver(mxSpaeter)' ), 'Barrierefreiheits-Prüfungen laufen gebündelt' );
$e = file_get_contents( __DIR__ . '/../modules/95-entwurf.php' ); p( false === strpos( $e, 'new MutationObserver(function(){alle()})' ) && false !== strpos( $e, 'at=setTimeout(function(){at=0;alle()},300)' ), 'Entwurf-Sicherung sucht Formulare gebündelt' );
echo $fehler ? "FEHLER: $fehler\n" : "ALLES OK (Flüssig tippen)\n"; exit( $fehler ? 1 : 0 );
