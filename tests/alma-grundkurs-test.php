<?php
/** Test Grundkurs in Wandel mit Alma: php tests/alma-grundkurs-test.php */
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $s ) { return (string) $s; } }
if ( ! function_exists( 'mxtf_url' ) ) { function mxtf_url( $q = array() ) { return '/alma/?' . http_build_query( $q ); } }
if ( ! function_exists( 'mxtf_name' ) ) { function mxtf_name() { return 'Alma'; } }
require dirname( __DIR__ ) . '/modules/141-alma-grundkurs.php';
$f = 0; $t = function ( $ok, $n ) use ( &$f ) { if ( ! $ok ) { $f++; echo "FEHLER: $n\n"; } };
$d = mxagk_daten();
foreach ( mxagk_reihenfolge() as $k ) { $t( isset( $d[ $k ] ), "Seite $k fehlt" ); }
foreach ( mxagk_teil1() as $k ) { $t( 4 === count( $d[ $k ]['ex'] ) && 6 === count( $d[ $k ]['pr'] ), "Modul $k: 4 Übungen, 6 Prompts" ); }
$t( 10 === count( $d['werkzeuge']['tools'] ), '10 Werkzeuge' );
$o = mxagk_html(); $t( 5 === substr_count( $o, 'class="agk-k"' ), 'Übersicht: 5 Kacheln' );
foreach ( array_merge( mxagk_reihenfolge(), array( 'teil1', 'teil3' ) ) as $k ) { $h = mxagk_html( $k ); $t( strlen( $h ) > 400 && false === stripos( $h, 'ärztlich' ), "Render $k" ); }
$t( false !== strpos( mxagk_menu_html(), 'gk=m8' ), 'Menü enthält Modul 8' );
foreach ( array( 'm1','m2','m3','m4','m5','m6','m7','m8','modul9','sonder','aspekte','beobachter','theorie' ) as $k ) { $t( ! empty( $d[ $k ]['tx'] ), "Theorie $k" ); }
foreach ( mxagk_teil1() as $k ) { $t( ! empty( $d[ $k ]['kern'] ) && false !== strpos( mxagk_html( $k ), 'Kernaussage' ), "Kernaussage $k" ); }
// Geführte Lektion (Alma): Schritte, Zustände, Abläufe
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
$st = mxagk_les_schritte( 'm1' ); $t( 11 === count( $st ), 'Lektion Modul 1: 11 Schritte (3 Theorie, Kernaussage, Vertiefung, 4 Übungen, 2 Werkzeuge)' );
$o = mxagk_html( 'm1' ); $t( false !== strpos( $o, 'Lektion beginnen' ) && false !== strpos( $o, 'Zum Nachlesen' ) && false === strpos( $o, 'KI-Prompts' ), 'Startkarte, Nachlesen, keine Prompts im Lehrtext' );
$GLOBALS['MXT_META'][1]['mxagk_les'] = array( 'm1' => array( 'step' => 1, 'gest' => 1, 'done' => 0, 'msgs' => array() ) );
$o = mxagk_html( 'm1' ); $t( false !== strpos( $o, 'Schritt 2 von 11' ) && false !== strpos( $o, 'Verstanden, weiter' ), 'Lektion läuft: Schritt 2' );
$GLOBALS['MXT_META'][1]['mxagk_les']['m1']['done'] = 1; $o = mxagk_html( 'm1' ); $t( false !== strpos( $o, 'Lektion beendet' ) && 6 === substr_count( $o, 'class="agk-ul"' ), 'Abschlusskarte mit 6 Übungen und Werkzeugen' );
$GLOBALS['MXT_META'] = array();
$lauf = function ( $a, $post ) { $_POST = $post; try { foreach ( $GLOBALS['MXT_HOOKS'][ 'wp_ajax_' . $a ] as $cb ) { $cb(); } } catch ( MxtStop $e ) { return $e->payload; } return null; };
$r = $lauf( 'mxagk_start', array( 'k' => 'm1' ) ); $t( ! empty( $r['success'] ), 'Start' );
$r = $lauf( 'mxagk_weiter', array( 'k' => 'm1' ) ); $t( 1 === (int) $GLOBALS['MXT_META'][1]['mxagk_les']['m1']['step'], 'Weiter: Schritt 2' );
$r = $lauf( 'mxagk_senden', array( 'k' => 'm1', 'msg' => 'Was heißt das?' ) ); $t( ! empty( $r['success'] ) && 2 === count( $GLOBALS['MXT_META'][1]['mxagk_les']['m1']['msgs'] ), 'Zwischenfrage wird gespeichert und beantwortet' );
for ( $q = 0; $q < 10; $q++ ) { $lauf( 'mxagk_weiter', array( 'k' => 'm1' ) ); } $t( ! empty( $GLOBALS['MXT_META'][1]['mxagk_les']['m1']['done'] ), 'Lektion lässt sich abschließen' );
$lauf( 'mxagk_neu', array( 'k' => 'm1' ) ); $t( 0 === (int) $GLOBALS['MXT_META'][1]['mxagk_les']['m1']['step'] && empty( $GLOBALS['MXT_META'][1]['mxagk_les']['m1']['done'] ), 'Noch einmal durchgehen setzt zurück' );
// Lektionen für alle Module und Teil III, Mitleid-Abschnitt
$GLOBALS['MXT_META'] = array();
foreach ( mxagk_teil1() as $kk ) { $n = count( mxagk_les_schritte( $kk ) ); $t( $n > 0, "Lektion $kk hat Schritte ($n)" ); $o = mxagk_html( $kk ); $t( false !== strpos( $o, 'Lektion beginnen' ), "Lektion $kk: Startkarte" ); }
$t( count( mxagk_les_schritte( 'e1' ) ) > 0 && ! mxagk_les_schritte( 'ego' ), 'Einstieg und Kapitel 6–8 als Lektion, Rest zum Lesen' );
$t( false === strpos( mxagk_html( 'm1' ), 'KI-Fragen' ) && false !== strpos( mxagk_wissen(), 'Persönliche Fragen' ), 'KI-Fragen nicht sichtbar, aber bei Alma' );
$m3 = array_map( function ( $x ) { return $x[1]; }, mxagk_les_schritte( 'm3' ) ); $t( in_array( 'Auch die anderen sind Schöpfer – Mitleid und Anerkennung', $m3, true ), 'Modul 3 enthält den Abschnitt Mitleid und Anerkennung' );
$t( false !== strpos( mxagk_html( 'm5' ), 'Auch die anderen sind Schöpfer' ) && false === strpos( mxagk_wissen(), 'ärztlich' ), 'Hinweis in Modul 5 vorhanden' );
$t( false !== strpos( mxagk_wissen(), 'Mitleid' ), 'Wissens-KI kennt den Mitleid-Abschnitt' );
echo $f ? "$f Fehler\n" : "Alle Tests bestanden\n";
exit( $f ? 1 : 0 );
