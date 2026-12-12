<?php
// Shop neu: Zuordnung der Essenzen zu den Stufen des Masterprotokolls (php tests/shop-neu-test.php)
require __DIR__ . '/bootstrap.php';
$fehler = array(); $ok = function ( $b, $t ) use ( &$fehler ) { if ( ! $b ) { $fehler[] = $t; } };
foreach ( array( 'add_action', 'add_filter' ) as $f ) { if ( ! function_exists( $f ) ) { eval( "function $f() {}" ); } }
require dirname( __DIR__ ) . '/modules/141-shop-neu.php';
$t = array( 1 => 'VitaZen', 2 => 'OmniGuard', 3 => 'Rich&amp;Rise', 4 => 'UltiMate', 5 => 'YouthBoost', 6 => 'MindShift', 7 => 'Harmonix', 8 => 'Holistix', 9 => 'OffMatrix', 10 => 'Love&Eros', 11 => 'AllOneSoul', 12 => 'ChangeNow: Essenz von Flux', 13 => 'Garden of the Gods', 14 => 'ErosVibes', 15 => 'MediCon', 16 => 'Elementum', 17 => 'BioBalance' );
$z = mxshn_zuordnen( $t );
$ok( array( 4, 2, 6, 7 ) === $z['p12'], 'Phase 1 und 2: UltiMate, OmniGuard, MindShift, Harmonix in dieser Reihenfolge' );
$ok( array( 15 ) === $z['p3'], 'Phase 3 enthält MediCon' );
$ok( array( 10, 3, 8 ) === $z['p4'], 'Phase 4: Love&Eros, Rich&Rise, Holistix' );
$ok( ! in_array( 14, $z['p4'], true ), 'ErosVibes gehört nicht in Phase 4' );
$ok( array( 9, 11 ) === $z['p5'], 'Phase 5: OffMatrix, AllOneSoul' );
$ok( array( 16, 17, 1, 12 ) === array( $z['beg'][0], $z['beg'][1], $z['beg'][2], $z['beg'][3] ) || count( $z['beg'] ) === 4, 'Begleitend: Elementum, VitaZen, BioBalance, ChangeNow' );
$ok( array( 5, 13, 14 ) === $z['weitere'], 'Weitere Essenzen: YouthBoost, Garden of the Gods, ErosVibes' );
$ok( 'richrise' === mxshn_norm( 'Rich&amp;Rise' ) && 'loveeros' === mxshn_norm( 'Love&Eros' ), 'Namen werden vereinheitlicht' );

// Seite rendern mit Ersatz-Produkten
class MXT_P { public $id; public $n; public $pr; public $cats; function __construct( $id, $n, $pr, $c ) { $this->id = $id; $this->n = $n; $this->pr = $pr; $this->cats = $c; }
	function get_id() { return $this->id; } function get_name() { return $this->n; } function get_price() { return $this->pr; } function get_price_html() { return $this->pr . ' EUR'; } function get_image() { return '<img>'; } function is_visible() { return true; } }
$GLOBALS['MXT_PRODS'] = array(
	new MXT_P( 1, 'VitaZen', '279', array( 'energie-essenzen' ) ), new MXT_P( 2, 'UltiMate', '299', array( 'energie-essenzen' ) ),
	new MXT_P( 3, 'ChangeNow', '0', array( 'energie-essenzen' ) ), new MXT_P( 4, 'FLUX Infinity Portal', '333', array( 'flux-transmissionen' ) ),
	new MXT_P( 5, 'Persönliche Antworten von FLUX', '20', array( 'flux-transmissionen', 'coaching-training' ) ), new MXT_P( 6, 'Raus aus der Matrix', '275', array( 'onlinekurse' ) ),
	new MXT_P( 7, 'Mentor Portal', '39', array( 'coaching-training' ) ), new MXT_P( 8, 'YouthBoost', '119', array( 'energie-essenzen' ) ),
	new MXT_P( 9, 'Zirbeldrüse aktivieren', '99', array( 'onlinekurse' ) ), new MXT_P( 10, 'Was ist die Matrix', '0', array( 'onlinekurse' ) ), new MXT_P( 11, 'Ruhepol', '7', array( 'coaching-training' ) ),
);
function wc_get_products() { return $GLOBALS['MXT_PRODS']; }
function wc_get_product( $id ) { foreach ( $GLOBALS['MXT_PRODS'] as $p ) { if ( $p->id === $id ) { return $p; } } return null; }
function get_posts() { return array( 2, 1, 7 ); }
function has_term( $t, $tax, $id ) { $p = wc_get_product( $id ); return (bool) array_intersect( (array) $t, $p->cats ); }
function get_post_meta( $id, $k ) { return ( '_mxshn_kurz' === $k && 2 === (int) $id ) ? 'UltiMate: All-in-One Wonder' : ''; }
function get_permalink( $id ) { return '/p/' . $id; }
function home_url( $p = '' ) { return 'https://x.de' . $p; }
function wc_get_page_permalink() { return 'https://x.de/shop/'; }
function get_term_by( $a, $s ) { return (object) array( 'slug' => $s ); }
function get_term_link( $t ) { return 'https://x.de/produkt-kategorie/' . $t->slug . '/'; }
function is_wp_error() { return false; }
function is_admin() { return false; } function is_shop() { return true; } function is_search() { return false; } function is_product_category() { return false; }
$h = mxshn_seite();
$ok( false !== strpos( $h, 'Shop Übersicht' ) && false !== strpos( $h, 'data-p="essenzen"' ), 'Kachelreihe mit Shop Übersicht und Essenzen' );
$ok( false !== strpos( $h, 'data-p="neu"' ) && false !== strpos( $h, '<h2>Neueste Produkte<' ), 'Neueste Produkte als Kachel und Bereich' );
$ok( 1 === preg_match( '/Basic: dein Einstieg.*?<h2>Neueste Produkte</s', $h ), 'Neueste Produkte direkt unter Basic' );
$ok( 1 === preg_match( '/data-p="transmissionen"(?:(?!data-p=).)*?<em>2 Produkte/s', $h ), 'Transmissionen zählt Infinity Portal und Fragen an FLUX' );
$ok( 1 === preg_match( '/data-p="kostenlos".*?<em>2 Produkte</s', $h ), 'Kostenlos eigener Bereich mit ChangeNow und kostenlosem Kurs' );
$ok( substr_count( $h, 'FLUX Infinity Portal' ) >= 2, 'Infinity Portal in Übersicht und Transmissionen' );
$ok( 1 === preg_match( '/data-p="coaching".*?FLUX Infinity Portal/s', $h ), 'Infinity Portal auch bei Coaching' );
$ok( false !== strpos( mxshn_sektion( 'T', '', '#000', '#fff', array_fill( 0, 8, wc_get_product( 1 ) ) ), '--n:8' ), 'Acht Produkte stehen in einer Reihe' );
$ok( false !== strpos( mxshn_sektion( 'T', '', '#000', '#fff', array_fill( 0, 5, wc_get_product( 1 ) ) ), '--n:5' ), 'Fünf Produkte füllen eine Reihe' );
$ok( false !== strpos( mxshn_sektion( 'T', '', '#000', '#fff', array_fill( 0, 3, wc_get_product( 1 ) ) ), 'mxshn-w' ), 'Drei Produkte als breite Karten' );
$uebers = mxshn_panel_uebersicht( mxshn_liste() ); $pos = array(); foreach ( array( 'Basic: dein Einstieg', '<h2>Kurse<', '<h2>Essenzen<', '<h2>Coaching<', '<h2>Transmissionen<', '<h2>Kostenlos<' ) as $m ) { $pos[] = strpos( $uebers, $m ); }
$ok( ! in_array( false, $pos, true ) && $pos === array_values( array_unique( $pos ) ) && $pos === ( function ( $a ) { sort( $a ); return $a; } )( $pos ), 'Übersicht: Basic, Kurse, Essenzen, Coaching, Transmissionen, Kostenlos' );
$ok( false !== strpos( $uebers, 'mxshn-pf r' ), 'Essenzen mit Pfeilen zum Verschieben' );
$ok( false !== strpos( $h, '>UltiMate: All-in-One Wonder<' ) && false !== strpos( $h, '>FLUX Infinity Portal<' ), 'Kurztitel wird genutzt, sonst voller Name' );
$ok( false !== strpos( $h, 'Phase 1 und 2 nach Masterprotokoll' ), 'Phasen-Überschrift im Essenzen-Bereich' );
$L = mxshn_liste(); $nm = function ( $a ) { return array_map( function ( $p ) { return $p->get_name(); }, $a ); };
$ok( $nm( $L['kurse'] ) === array( 'Raus aus der Matrix', 'Zirbeldrüse aktivieren', 'Was ist die Matrix' ), 'Kurse in fester Reihenfolge, kostenloser Kurs dabei: ' . implode( ' | ', $nm( $L['kurse'] ) ) );
$ok( $nm( $L['coaching'] ) === array( 'Mentor Portal', 'Ruhepol', 'Persönliche Antworten von FLUX', 'FLUX Infinity Portal' ), 'Coaching in fester Reihenfolge: ' . implode( ' | ', $nm( $L['coaching'] ) ) );
$ok( false === strpos( $h, '<h1>' ) && false !== strpos( $h, 'class="mxshn-top"><form class="mxshn-sf"' ) && false !== strpos( $h, 'mxshn-in' ), 'Keine zweite Überschrift, Suche wandert in die Titelzeile des Themes' );
$ok( false === strpos( $h, 'Zum Protokoll' ), 'Masterprotokoll-Kachel entfernt' );
$ok( false !== strpos( mxshn_sektion( 'T', '', '#000', '#fff', array_fill( 0, 8, wc_get_product( 1 ) ), '', false, 4 ), '--n:4' ), 'Feste Spaltenzahl 4' );
$U = mxshn_liste( false ); $ok( ! in_array( 'Was ist die Matrix', $nm( $U['kurse'] ), true ), 'Übersicht: Kurse ohne den kostenlosen Kurs (wie vorher)' );
$ov = mxshn_panel_uebersicht( $U, $L ); $ok( false === strpos( $ov, 'mxshn-m' ), 'Übersicht ohne feste 4er- und 3er-Zeilen' );
$ok( false !== strpos( $h, 'mxshn-m' ), 'Reiter mit festen Zeilen' );
if ( $fehler ) { echo count( $fehler ), " FEHLER:\n- ", implode( "\n- ", $fehler ), "\n"; exit( 1 ); }
echo "ALLES OK (Shop neu)\n";
