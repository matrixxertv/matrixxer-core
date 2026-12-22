<?php
// php tests/zugaenge-produkte-test.php – Digistore-Zuordnung und Produktnamen in „Meine Zugänge“ (nur die betroffenen Funktionen)
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
$fehler = 0; function pruef( $t, $ok ) { global $fehler; echo ( $ok ? 'ok   ' : 'FEHLER ' ) . $t . "\n"; if ( ! $ok ) { $fehler++; } }
$ds = file_get_contents( __DIR__ . '/../modules/03-digistore-woocommerce.php' );
foreach ( array( 575886 => 28729, 575755 => 28730, 575753 => 20345, 575793 => 16441, 575643 => 21912, 410297 => 27410 ) as $d => $w ) { pruef( "Digistore $d -> $w", 1 === preg_match_all( "/^\s*'$d'\s*=> $w,/m", $ds ) ); }
preg_match_all( "/^\s*'(\d+)'\s*=> \d+,/m", $ds, $m ); pruef( 'keine Digistore-Nummer doppelt', count( $m[1] ) === count( array_unique( $m[1] ) ) );

$src = file_get_contents( __DIR__ . '/../modules/37-kursbereich.php' );
foreach ( array( 'mxk_kurse_fuer_produkt', 'mxk_kurzname', 'mxk_gekauft_je_bereich', 'mxk_account_courses_html' ) as $f ) { preg_match( '/^function ' . $f . '\(.*?^}/ms', $src, $x ); eval( $x[0] ); }
class It { function __construct( public $p, public $n ) {} function get_product_id() { return $this->p; } function get_name() { return $this->n; } }
class Ord { function __construct( public $i ) {} function get_items() { return $this->i; } }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); } function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); } function esc_url( $s ) { return $s; }
function has_term( $c, $t, $p ) { return 'flux-transmissionen' === $c ? in_array( $p, array( 28729, 28730, 28749 ), true ) : in_array( $p, array( 20793, 20345 ), true ); }
function mxac_typ_von_produkt( $p ) { return has_term( 'flux-transmissionen', '', $p ) ? 'transmission' : ( has_term( 'energie-essenzen', '', $p ) ? 'essenz' : null ); }
function get_option( $k, $d ) { return array( 20793 => array( 38656 ), 24278 => array( 38656 ), 28749 => array( 38658 ), 28729 => array( 38660 ), 28730 => array( 38660 ), 38790 => array( 39487 ), 39562 => array( 39487 ) ); }
function wc_get_orders( $a ) { return 7 === $a['customer_id'] ? array( new Ord( array( new It( 28729, 'Instant Release – emotionale &amp; mentale Befreiung durch FLUX' ), new It( 39562, 'Matrixxer Mentor Portal' ) ) ), new Ord( array( new It( 28730, 'Flux Tages-Reset &#8211; Tägliche Befreiung' ), new It( 20345, 'Axonix: Nerven, Muskeln' ), new It( 28729, 'Instant Release – x' ), new It( 28749, 'FLUX Light Reset – y' ) ) ) ) : array(); }
function get_current_user_id() { return $GLOBALS['U']; } function mxk_my_courses( $u ) { return array( 38660, 38656, 38658, 39487 ); }
function get_post_type( $k ) { return 'mx_bereich'; } function get_post_meta() { return ''; } function mxk_progress() { return array( 'total' => 0, 'done' => 0, 'pct' => 0 ); } function get_the_title( $k ) { return "B$k"; } function get_permalink( $k ) { return "/$k"; }
$GLOBALS['U'] = 7; $h = mxk_account_courses_html( false, 'mx_bereich' );
pruef( 'Transmissionen mit Namen, ohne Doppelte', str_contains( $h, '<strong>B38660</strong><p class="mxk-small mxk-gekauft">Instant Release, Flux Tages-Reset</p>' ) );
pruef( 'neue Essenz ohne eigene Zeile landet im Essenzen-Bereich', str_contains( $h, '<strong>B38656</strong><p class="mxk-small mxk-gekauft">Axonix</p>' ) );
pruef( 'Light Reset und Portal ohne Zusatz', str_contains( $h, '<strong>B38658</strong><p><a' ) && str_contains( $h, '<strong>B39487</strong><p><a' ) );
$GLOBALS['U'] = 8; pruef( 'ohne Bestellung kein Zusatz', ! str_contains( mxk_account_courses_html( false, 'mx_bereich' ), 'mxk-gekauft' ) );
pruef( '„Flux: Name“ bleibt ganz', 'Flux: Herzchakra Deep Healing' === mxk_kurzname( 'Flux: Herzchakra Deep Healing' ) );
exit( $fehler ? 1 : 0 );
