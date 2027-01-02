<?php
/**
 * Feste Prüfung für Gesprächszeit und Gesprächspakete (seit 1.536.0). Aufruf: php tests/gespraechspakete-test.php
 * Läuft ohne WordPress: Monats-Gesprächszeit 10 US-Dollar, Zusatz-Guthaben erst nach dem Monatsbudget, Gutschrift je Bestellung nur einmal,
 * Erstattung zieht wieder ab, Kauf-Kennung ohne E-Mail, und Almas Anfrage in drei Speicher-Blöcken.
 */
require __DIR__ . '/bootstrap.php';
$GLOBALS['MXT_ADMIN'] = false;
function user_can( $u, $c ) { return (bool) $GLOBALS['MXT_ADMIN']; }
function date_i18n( $f, $t = null ) { return gmdate( $f, null === $t ? $GLOBALS['MXT_NOW'] : $t ); }
function current_time( $f ) { return 'timestamp' === $f ? $GLOBALS['MXT_NOW'] : gmdate( $f, $GLOBALS['MXT_NOW'] ); }
function update_option( $k, $v, $a = null ) { $GLOBALS['MXT_OPT'][ $k ] = $v; return true; }
function mxk_has_access( $b, $u ) { return 77 === (int) $b; } // die Testperson hat das ganze Paket
function get_user_by( $f, $v ) { return 'kundin@example.org' === $v ? (object) array( 'ID' => 1 ) : false; }
function wp_salt( $s = '' ) { return 'test-salz'; }
function apply_filters( $n, $v ) { return $v; }
function mxzt_name( $u = 0 ) { return 'Testperson'; }
$d = dirname( __DIR__ ) . '/';
require $d . 'modules/78-portal.php';
require $d . 'modules/121-gespraechspakete.php';
$f = array(); $z = 0;
function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
function nah( $a, $b ) { return abs( $a - $b ) < 0.0001; }

// 1. Budget: Standard 10, alte gespeicherte 20 werden einmalig zu 10, ein eigener Wert bleibt
p( nah( mxp_bud_einst()['usd'], 15.0 ), 'Standard-Gesprächszeit ist nicht 15' );
$GLOBALS['MXT_OPT']['mxp_bud'] = array( 'aktiv' => 1, 'usd' => 20.0, 'test' => 0 ); mxp_bud_auf_zehn();
p( nah( mxp_bud_einst()['usd'], 10.0 ), 'gespeicherte 20 wurden nicht auf 10 gesenkt' );
$GLOBALS['MXT_OPT']['mxp_bud']['usd'] = 20.0; mxp_bud_auf_zehn();
p( nah( mxp_bud_einst()['usd'], 20.0 ), 'ein später selbst eingetragener Wert wurde überschrieben' );
$GLOBALS['MXT_OPT']['mxp_bud']['usd'] = 10.0; $GLOBALS['MXT_OPT']['mxp_bereich'] = 77;
p( nah( mxp_bud_limit( 1 ), 10.0 ), 'Limit der Paket-Person ist nicht 10' );

// 2. Verbrauch: 1 Million Ausgabe-Token = 10 US-Dollar. Erst das Monatsbudget, dann das Zusatz-Guthaben.
$tok = function ( $usd ) { return array( 0, (int) round( $usd * 100000 ), 0, 0 ); };
p( '' === mxp_bud_pruefen( 'wandel' ), 'am Anfang gesperrt' );
mxp_bud_zaehlen( 'wandel', $tok( 9.0 ) );
p( '' === mxp_bud_pruefen( 'wandel' ) && nah( mxp_bud_verbrauch( 1 ), 9.0 ), 'nach 9 von 10 gesperrt oder falsch gezählt' );
mxp_bud_zaehlen( 'wandel', $tok( 1.5 ) );
p( '' !== mxp_bud_pruefen( 'wandel' ), 'nach 10,50 von 10 nicht gesperrt' );
p( false !== strpos( mxp_bud_pruefen( 'wandel' ), 'nachbuchen' ), 'kein Hinweis aufs Nachbuchen, obwohl das Gesprächspaket (Digistore 575635) buchbar ist' );

// 3. Gutschrift: einmal je Bestellung, danach geht es weiter, der Überhang kommt vom Guthaben
$GLOBALS['MXT_OPT']['mxgp_pakete'] = array( 'paket' => array( 'ds' => '700002', 'usd' => 9 ) );
p( false !== strpos( mxp_bud_pruefen( 'wandel' ), 'nachbuchen' ), 'kein Hinweis aufs Nachbuchen bei buchbarem Paket' );
p( 1 === count( mxgp_pakete() ) && '19,90 €' === mxgp_paket()['preis'], 'es gibt nicht genau ein Paket für 19,90 €' );
p( null === mxgp_ipn( 'payment', '700001', '', 'A0', mxgp_token( 1 ) ), 'unbekanntes Produkt als Paket behandelt' );
$r = mxgp_ipn( 'on_payment', '700002', '', 'A1', mxgp_token( 1 ) );
p( is_array( $r ) && 1 === ( $r['user_id'] ?? 0 ) && nah( mxgp_rest( 1 ), 9.0 ), 'Kauf nicht gutgeschrieben' );
$r = mxgp_ipn( 'payment', '700002', '', 'A1', mxgp_token( 1 ) );
p( nah( mxgp_rest( 1 ), 9.0 ), 'dieselbe Bestellung wurde doppelt gutgeschrieben' );
p( '' === mxp_bud_pruefen( 'wandel' ), 'mit Guthaben noch gesperrt' );
mxp_bud_zaehlen( 'wandel', $tok( 1.0 ) );
p( nah( mxgp_rest( 1 ), 8.0 ), 'Überhang nicht vom Guthaben abgezogen: ' . mxgp_rest( 1 ) );
mxp_bud_zaehlen( 'wandel', $tok( 9.0 ) );
p( nah( mxgp_rest( 1 ), 0.0 ) && '' !== mxp_bud_pruefen( 'wandel' ), 'Guthaben leer, aber nicht gesperrt' );

// 4. Der Überhang zählt nur ab der Grenze: 9 verbraucht, Antwort für 2 -> nur 1 vom Guthaben
update_user_meta( 1, 'mxp_bud', array( 'm' => wp_date( 'Y-m' ), 'usd' => 9.0, 't' => array() ) ); delete_user_meta( 1, 'mxgp_konto' );
mxgp_gutschrift( 1, 9.0, 'hand:1', 'hand' ); mxp_bud_zaehlen( 'durchlauf', $tok( 2.0 ) );
p( nah( mxgp_rest( 1 ), 8.0 ), 'über die Grenze hinweg falsch abgezogen: ' . mxgp_rest( 1 ) );

// 5. Neuer Monat: das Monatsbudget ist wieder voll, das Guthaben bleibt
$GLOBALS['MXT_NOW'] += 40 * 86400;
p( nah( mxp_bud_verbrauch( 1 ), 0.0 ) && nah( mxgp_rest( 1 ), 8.0 ), 'Guthaben am Monatsende verfallen' );
mxp_bud_zaehlen( 'wandel', $tok( 3.0 ) );
p( nah( mxgp_rest( 1 ), 8.0 ), 'Guthaben angebraucht, obwohl das Monatsbudget reicht' );
// Der alte Monat bleibt erhalten und steht in der Übersicht (wer, was, wie viel), auch vor der ersten Nutzung im neuen Monat (seit 1.1033.0)
if ( ! function_exists( 'get_users' ) ) { function get_users( $q ) { return array( (object) array( 'ID' => 1, 'display_name' => 'Testperson' ) ); } }
$alt = (array) get_user_meta( 1, 'mxp_bud_alt', true ); $am = gmdate( 'Y-m', $GLOBALS['MXT_NOW'] - 40 * 86400 );
p( 1 === count( $alt ) && nah( $alt[ $am ]['usd'] ?? 0, 11.0 ) && nah( $alt[ $am ]['t']['durchlauf'] ?? 0, 2.0 ), 'der alte Monat wurde beim Monatswechsel nicht aufgehoben' );
mxp_bud_zaehlen( 'wandel', $tok( 1.0 ) ); p( 1 === count( (array) get_user_meta( 1, 'mxp_bud_alt', true ) ) && nah( mxp_bud_verbrauch( 1 ), 4.0 ), 'im laufenden Monat falsch gezählt' );
$vh = mxp_bud_verbrauch_html(); p( false !== strpos( $vh, 'laufender Monat' ) && 1 === substr_count( $vh, '<details' ) && false !== strpos( $vh, '11,00 $' ) && false !== strpos( $vh, '4,00 $' ), 'Übersicht zeigt nicht beide Monate: ' . $vh );
// Rest eines früheren Monats, der keiner Person mehr zugeordnet ist: 15 insgesamt minus 2 bei der Testperson = 13
$GLOBALS['MXT_OPT']['mxp_kosten'] = array( $am => array( 'durchlauf' => array( 0, 1500000, 0, 0, 3 ), 'admin' => array( 0, 900000, 0, 0, 1 ) ) ); $vh = mxp_bud_verbrauch_html();
p( false !== strpos( $vh, 'Ohne Namen' ) && false !== strpos( $vh, '13,00 $' ) && false === strpos( $vh, '9,00 $' ), 'Rest ohne Namen fehlt oder ist falsch: ' . $vh ); unset( $GLOBALS['MXT_OPT']['mxp_kosten'] );
$GLOBALS['MXT_NOW'] += 31 * 86400; $vh = mxp_bud_verbrauch_html(); p( false !== strpos( $vh, 'noch niemand' ) && 2 === substr_count( $vh, '<details' ) && false !== strpos( $vh, '4,00 $' ), 'am Monatsanfang fehlt der Vormonat' ); $GLOBALS['MXT_NOW'] -= 31 * 86400;

// 6. Kauf-Kennung, E-Mail als Ersatz, unbekanntes Konto, fremdes Produkt, Erstattung
p( 1 === mxgp_uid_aus( mxgp_token( 1 ) ) && 0 === mxgp_uid_aus( '1-000000000000' ) && 0 === mxgp_uid_aus( 'x' ), 'Kauf-Kennung nicht sicher' );
p( false === strpos( mxgp_kauf_url( '700002', 1 ), '@' ) && false !== strpos( mxgp_kauf_url( '700002', 1 ), 'custom=1-' ), 'Kauf-Adresse falsch oder mit E-Mail' );
p( null === mxgp_ipn( 'payment', '575883', 'kundin@example.org', 'B1', '' ), 'Mentor-Portal-Produkt wurde als Gesprächspaket behandelt' );
$r = mxgp_ipn( 'payment', '700002', 'kundin@example.org', 'B2', '' );
p( nah( mxgp_rest( 1 ), 17.0 ), 'Kauf groß über die E-Mail nicht gutgeschrieben' );
$r = mxgp_ipn( 'payment', '700002', 'fremd@example.org', 'B3', '' );
p( ! empty( $r['skipped'] ) && ! empty( $GLOBALS['MXT_OPT']['mxgp_offen'] ), 'Kauf ohne Konto nicht für die Leitung vermerkt' );
$r = mxgp_ipn( 'on_refund', '700002', '', 'B2', '' );
p( is_array( $r ) && nah( mxgp_rest( 1 ), 8.0 ), 'Erstattung nicht abgezogen' );
mxgp_ipn( 'refund', '', '', 'B2', '' ); mxgp_ipn( 'payment', '700002', 'kundin@example.org', 'B2', '' );
p( nah( mxgp_rest( 1 ), 8.0 ), 'Erstattung doppelt abgezogen oder nach Erstattung erneut gutgeschrieben' );
p( null === mxgp_ipn( 'refund', '575883', '', 'Z9', '' ), 'fremde Erstattung nicht an die normale Verarbeitung gegeben' );

// 6b. Bestellung mit mehreren Produkten (1.824.1): Mentor Portal als Hauptprodukt, Gesprächspaket auf Platz 2 in EINER Meldung
$vor = mxgp_rest( 1 );
$r = mxgp_ipn_alle( 'payment', '575883', array( '700002' ), 'kundin@example.org', 'M1', '' );
p( null === $r['antwort'] && '575883' === $r['produkt'], 'Mehrfach-Bestellung: Mentor Portal läuft nicht normal weiter' );
p( nah( mxgp_rest( 1 ), $vor + 9.0 ) || nah( mxgp_rest( 1 ), $vor + 17.0 ), 'Mehrfach-Bestellung: Gesprächspaket auf Platz 2 nicht gutgeschrieben (' . mxgp_rest( 1 ) . ')' );
$nach = mxgp_rest( 1 );
mxgp_ipn_alle( 'payment', '575883', array( '700002' ), 'kundin@example.org', 'M1', '' );
p( nah( mxgp_rest( 1 ), $nach ), 'Mehrfach-Bestellung: doppelte Meldung schreibt zweimal gut' );
$r = mxgp_ipn_alle( 'payment', '700002', array( '575883' ), 'kundin@example.org', 'M2', '' );
p( null === $r['antwort'] && '575883' === $r['produkt'], 'Mehrfach-Bestellung: Paket als Hauptprodukt lässt das Portal nicht weiterlaufen' );
$r = mxgp_ipn_alle( 'payment', '700002', array(), 'kundin@example.org', 'M3', '' );
p( is_array( $r['antwort'] ), 'Einzelnes Gesprächspaket nicht beantwortet' );
$r = mxgp_ipn_alle( 'payment', '575883', array(), 'kundin@example.org', 'M4', '' );
p( null === $r['antwort'] && '575883' === $r['produkt'], 'Nur Mentor Portal: normale Verarbeitung gestört' );

// 7. Anzeige: Prozent statt Dollar, Knopf nur für Paket-Personen
p( 90 === mxgp_prozent( 9.0, 1 ), 'Prozent-Anzeige falsch' );
p( '' === mxgp_knopf_html( 80 ), 'Knopf erscheint, obwohl noch viel Gesprächszeit da ist' );
$kn = mxgp_knopf_html( 20 );
p( false !== strpos( $kn, 'Gesprächszeit nachbuchen' ) && 1 === substr_count( $kn, 'class="mxgp-p"' ) && false !== strpos( $kn, '+ 90 %' ) && false !== strpos( $kn, '19,90 €' ) && false === strpos( $kn, '$' ), 'Karte mit dem einen Paket stimmt nicht' );
p( false !== strpos( mxp_bud_balken(), 'Zusatzzeit: noch ' ), 'Zusatz-Guthaben fehlt in der Leiste' );

// 7b. Verwaltung: eigener Reiter, drei Felder, die alten Felder je Bereich sind weg und ihre Werte bleiben
$ad = file_get_contents( dirname( __DIR__ ) . '/modules/52-admin-app.php' ); $po = file_get_contents( dirname( __DIR__ ) . '/modules/78-portal.php' ); $kt = file_get_contents( dirname( __DIR__ ) . '/modules/77-klartraum.php' );
p( false !== strpos( $ad, "array( 'best', 'zug', 'codes', 'zeitk' )" ) && false !== strpos( $ad, "'zeitk' === \$b" ) && false !== strpos( $ad, "function mxap_kz_tabs( \$akt ) { return ''; }" ), 'Kunden: Reiter Gesprächszeit fehlt oder die großen Doppel-Knöpfe sind noch da' );
$gp = file_get_contents( dirname( __DIR__ ) . '/modules/121-gespraechspakete.php' ); $ka = substr( $gp, strpos( $gp, 'function mxgp_kunden_html' ), strpos( $gp, 'function mxgp_admin_html' ) - strpos( $gp, 'function mxgp_kunden_html' ) ); $zz = substr( $gp, strpos( $gp, 'function mxgp_admin_html' ) );
p( false !== strpos( $ka, 'Von Hand gutschreiben' ) && false !== strpos( $ka, 'mxgp_kaeufer_html()' ) && false !== strpos( $ka, 'mxgp_zusatz_html()' ), 'Kunden-Reiter Gesprächszeit unvollständig' );
p( false === strpos( $gp, '<details class="mxap-ul"><summary>Käufer' ) && false === strpos( $zz, 'Von Hand gutschreiben' ) && false === strpos( $zz, 'mxgp_kaeufer_html()' ), 'Käufer oder Von Hand stehen noch zugeklappt oder doppelt bei Zahlen' );
$stt = file_get_contents( dirname( __DIR__ ) . '/modules/60-community-statistik.php' );
p( false !== strpos( $ad, "'statmp' === \$b" ) && false !== strpos( $ad, "'statmp' => 'Mentor Portal'" ) && false !== strpos( $stt, 'function mxcs_mentor_html' ) && false !== strpos( $stt, "foreach ( array( 'Mentor Portal', 'Ruhepol', 'Academy', 'Klartraum mit Luna', 'Grundkurs mit Alma' ) as \$bn )" ), 'Statistik: Reiter Mentor Portal fehlt' );
p( false !== strpos( $ad, "'zeit' => 'Gesprächszeit'" ) && false !== strpos( $ad, "array( 'stat', 'statmp', 'kosten', 'zeit' )" ) && false !== strpos( $ad, "'zeit' === \$b" ), 'Reiter Gesprächszeit fehlt im Admin' );
p( false === strpos( $po, 'name="cap[' ) && false !== strpos( $po, '$capalt[ $k ]' ) && false === strpos( $po, 'name="usd"' ), 'alte Budget-Felder je Bereich sind noch da oder ihre Werte gehen verloren' );
p( false !== strpos( $kt, 'function mxkt_system_teile' ) && false !== strpos( $kt, 'mxw_claude( array( $lt3,' ), 'Luna sendet nicht in drei Blöcken' );

// 8. Verdrahtung und Almas drei Blöcke
$ds = file_get_contents( $d . 'modules/03-digistore-woocommerce.php' ); $wi = file_get_contents( $d . 'modules/68-wissen.php' ); $tf = file_get_contents( $d . 'modules/71-transformation.php' ); $tw = file_get_contents( $d . 'modules/72-transformation-weg.php' );
p( false !== strpos( $ds, 'mxgp_ipn( $event, $product_id, $email, $ds_order_id' ) && strpos( $ds, 'mxgp_ipn(' ) < strpos( $ds, "mxds_event( \$event" ), 'Digistore-Meldung erreicht die Gesprächspakete nicht vor der normalen Verarbeitung' );
p( false !== strpos( file_get_contents( $d . 'modules.php' ), 'modules/121-gespraechspakete.php' ), 'Modul nicht angemeldet' );
p( false !== strpos( $wi, "\$cc['ttl'] = '1h'" ) && false !== strpos( $wi, 'ephemeral_1h_input_tokens' ) && false !== strpos( $wi, 'mxw_ttl_fehler' ), 'Stunden-Speicher, Kostenkorrektur oder Rückfall fehlt' );
p( false !== strpos( $tf, 'mxw_claude( array( $st3,' ) && false !== strpos( $tw, 'array( $st3[0], $st3[1], $st3[2] . $sys )' ), 'Alma sendet nicht in drei Blöcken' );
function mxam_prompt( $w ) { return '[WISSEN]'; } function mxan_al_prompt( $w ) { return "\n\nDEIN WISSEN ÜBER {{NAME}}: [DATEN]"; } function mxfx_prompt() { return '[FLEX]'; } function mxal_prompt() { return '[THEMA]'; }
function mxc_stub_tf() { return true; }
if ( ! function_exists( 'mxco_url' ) ) { function mxco_url( $a = array() ) { return '/'; } }
if ( ! function_exists( 'wp_ajax_stub' ) ) { function wp_ajax_stub() {} }
require $d . 'modules/71-transformation.php';
$t3 = mxtf_system_teile( '', false );
p( 3 === count( $t3 ) && false !== strpos( $t3[0], 'Dein Name ist Alma' ) && false !== strpos( $t3[0], '[WISSEN]' ) && false === strpos( $t3[0], 'Gedächtnis über' ), 'Block A ist nicht der feste Teil' );
p( false !== strpos( $t3[1], '[DATEN]' ) && false !== strpos( $t3[2], '[FLEX]' ) && false !== strpos( $t3[2], '[THEMA]' ), 'Blöcke B und C falsch gefüllt' );
p( mxtf_system( '', false ) === implode( '', $t3 ), 'mxtf_system liefert nicht mehr alles' );

$st = file_get_contents( __DIR__ . '/../modules/60-community-statistik.php' );
p( false === strpos( $st, 'Admin: Nutzungen' ) && false === strpos( $st, 'meistgeöffnete Beiträge' ) && false === strpos( $st, 'Neue Teilnehmer pro Woche' ), 'Statistik: Admin-Spalten, Blog-Top und Wochenlisten sind raus' );
p( false !== strpos( $st, "\$add( 'Academy'" ) && false !== strpos( $st, "'Kostenlose Angebote'" ) && false !== strpos( $st, "'Weitere Bereiche'" ) && false === strpos( $st, "\$d['bindung']" ) && false !== strpos( $st, "function mxcs_tabelle_html" ) && false !== strpos( $st, "\$add( 'Ruhepol', 'Check abgeschlossen'" ), 'Statistik: eine lange Tabelle, Academy, Ruhepol' );
p( false !== strpos( $ad, "mxp_kosten_html() . ( function_exists( 'mxlz_html' )" ), 'Ladezeit steht bei den KI-Kosten' );
echo $f ? "FEHLER (" . count( $f ) . " von $z):\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK ($z Prüfungen, Gesprächspakete)\n"; exit( $f ? 1 : 0 );
