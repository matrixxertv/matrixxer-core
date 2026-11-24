<?php
/** Prüft die Zuordnung: Digistore 575883 = Mentor Portal (WooCommerce 39562), 575635 = Gesprächspaket. Aufruf: php tests/portal-zuordnung-test.php */
require __DIR__ . '/bootstrap.php';
function user_can( $u, $c ) { return false; }
function update_option( $k, $v, $a = null ) { $GLOBALS['MXT_OPT'][ $k ] = $v; return true; }
require dirname( __DIR__ ) . '/modules/78-portal.php';
$f = array(); $z = 0;
function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
p( '575883' === mxp_produkt_digistore() && 39562 === mxp_produkt_woo(), 'Nummern des Mentor Portals falsch' );
$GLOBALS['MXT_OPT']['mxp_nur_paket'] = '1';
p( 39562 === mxp_plan_woo( '575883', '' ), 'Kauf ohne Zahlungsplan öffnet das Portal nicht' );
p( 39562 === mxp_plan_woo( '575883', '987654' ), 'Kauf mit unbekanntem Zahlungsplan öffnet das Portal nicht' );
p( null === mxp_plan_woo( '575635', '' ), 'Gesprächspaket darf kein Portal-Produkt sein' );
p( null === mxp_plan_woo( '123', '5' ), 'fremdes Produkt wird als Portal behandelt' );
$GLOBALS['MXT_OPT']['mxp_nur_paket'] = '0';
p( 0 === mxp_plan_woo( '575883', '987654' ), 'ohne Paket-Modus muss ein unbekannter Plan gesperrt bleiben' );
echo $f ? "FEHLER (" . count( $f ) . " von $z):\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK ($z Prüfungen, Portal-Zuordnung)\n";
exit( $f ? 1 : 0 );
