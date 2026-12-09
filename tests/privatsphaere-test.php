<?php
/** Prüfung für die Privatsphäre-Regel. Aufruf: php tests/privatsphaere-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'update_option' ) ) { function update_option( $k, $v, $a = null ) { $GLOBALS['MXT_OPT'][ $k ] = $v; return true; } }
require __DIR__ . '/../modules/138-privatsphaere.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
pruefe( '' === mxpv_regel_fuer( 'lebensmittel' ) && '' === mxpv_regel_fuer( 'tippfeld' ) && '' === mxpv_regel_fuer( 'admin' ) && '' === mxpv_regel_fuer( 'finden' ), 'Hilfsaufrufe ohne Regel' );
foreach ( array( 'wandel', 'klartraum', 'dissoziation', 'wissen', 'durchlauf', 'aspekte', 'analyse', 'staerken' ) as $t ) { pruefe( false !== strpos( mxpv_regel_fuer( $t ), 'PRIVATSPHÄRE' ), "Regel fehlt bei $t" ); }
pruefe( (bool) mxpv_verdacht( 'Ich bin eifersüchtig auf Jonathan' ), 'Verdacht erkannt' );
pruefe( ! mxpv_verdacht( 'Hinter jedem Aspekt steht Angst.' ), 'Neutrale Lehre nicht markiert' );
pruefe( 2 === count( mxpv_teile( "a\n\nb\n\n", "\n\n" ) ) && 2 === count( mxpv_teile( "a\n \nb", "\n" ) ), 'Teilen' );
$q = file_get_contents( __DIR__ . '/../modules/68-wissen.php' );
pruefe( false !== strpos( $q, 'mxpv_regel_fuer( $tag )' ), 'mxw_claude hängt die Regel an' );
// Löschen einer Zeile (nur diese Zeile, Rest bleibt)
$GLOBALS['MXT_OPT']['mxat_lehre'] = "Satz eins\nIch bin eifersüchtig auf Jonathan\nSatz drei";
$en = mxpv_eintraege();
pruefe( 3 === count( $en['lehre'] ) && $en['lehre'][0][2], 'Markierter Eintrag steht zuerst' );
pruefe( true === mxpv_loesche( 'lehre', md5( 'Ich bin eifersüchtig auf Jonathan' ) ), 'Löschen meldet Erfolg' );
pruefe( "Satz eins\nSatz drei" === $GLOBALS['MXT_OPT']['mxat_lehre'], 'Nur die gewählte Zeile ist weg' );
pruefe( false === mxpv_loesche( 'lehre', md5( 'gibt es nicht' ) ), 'Unbekannte Zeile ändert nichts' );
pruefe( 0 === mxpv_zahl(), 'Zähl-Zeichen: nichts mehr markiert' );
$a = file_get_contents( __DIR__ . '/../modules/52-admin-app.php' );
pruefe( false !== strpos( $a, "'privat' === \$b && function_exists( 'mxpv_html' )" ) && false !== strpos( $a, "'meldung', 'privat', 'neuwort'" ), 'Reiter Privatsphäre im Posteingang' );
$p = file_get_contents( __DIR__ . '/../modules/138-privatsphaere.php' );
pruefe( false === strpos( $p, 'add_submenu_page' ) && false !== strpos( $p, 'mxap_ok()' ), 'Nicht mehr im WordPress-Admin, nur für Administratoren' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "OK ($zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
