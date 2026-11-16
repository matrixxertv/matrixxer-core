<?php
// Test für „Entdecken: Kostenlose Angebote“ (läuft ohne WordPress):  php tests/entdecken-test.php
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
define( 'ABSPATH', '/test/' );

$GLOBALS['opt'] = array( 'mxk_produkte' => array( 27811 => array( 501 ), 28749 => array( 502 ), 25799 => array( 503 ) ) );
$GLOBALS['hooks'] = array(); $GLOBALS['grants'] = array(); $GLOBALS['um'] = array(); $GLOBALS['uid'] = 7;
$GLOBALS['typen'] = array( 501 => 'mx_kurs', 502 => 'mx_bereich', 503 => 'mx_bereich', 504 => 'mx_kurs', 600 => 'mx_bereich', 701 => 'mx_lektion', 702 => 'mx_lektion', 777 => 'mx_kurs', 778 => 'mx_lektion' );
$GLOBALS['kurs_von'] = array( 701 => 501, 702 => 504, 778 => 777 );
function add_action( $n, $f, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $n ][] = $f; }
function add_filter( $n, $f, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $n ][] = $f; }
function add_shortcode( $n, $f ) { $GLOBALS['hooks'][ 'sc_' . $n ] = $f; }
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opt'][ $k ] = $v; return true; }
function get_post_status( $id ) { return isset( $GLOBALS['typen'][ (int) $id ] ) ? 'publish' : false; }
function get_post_type( $id ) { return $GLOBALS['typen'][ (int) $id ] ?? false; }
function get_post_meta( $id, $k, $s = true ) { return '_mxk_kurs' === $k ? ( $GLOBALS['kurs_von'][ (int) $id ] ?? '' ) : ''; }
function get_post( $id ) { return (object) array( 'ID' => (int) $id, 'post_type' => get_post_type( $id ), 'post_content' => 'INHALT' . (int) $id, 'post_title' => 'Titel' . (int) $id ); }
function get_the_title( $p ) { return $p->post_title; }
function apply_filters( $n, $v ) { return $v; }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function get_permalink( $id ) { return 'https://t.example/p/' . ( is_object( $id ) ? $id->ID : $id ) . '/'; }
function post_type_exists( $t ) { return true; }
function is_user_logged_in() { return (bool) $GLOBALS['uid']; }
function get_current_user_id() { return $GLOBALS['uid']; }
function get_user_meta( $u, $k, $s = true ) { return $GLOBALS['um'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['um'][ $u ][ $k ] = $v; }
function mxk_grant( $u, $k, $q = '' ) { $GLOBALS['grants'][] = array( $u, $k, $q ); return true; }
function mxk_ziel_url( $k, $u ) { return get_permalink( $k ); }
function mxmd_aktiv_id() { return 504; }
function mxmd_basis_url() { return 'https://t.example/mediathek/'; }
function mxco_url( $a = array() ) { return 'https://t.example/community/' . ( $a ? '?' . http_build_query( $a ) : '' ); }
function mxco_zurueck( $u ) { return '[ZURUECK ' . $u . ']'; }
function mxk_render_kurs( $p, $c ) { return '[KURS ' . $p->ID . ' ' . $c . ']'; }
function mxk_render_bereich( $p, $c ) { return '[BEREICH ' . $p->ID . ' ' . $c . ']'; }
function mxk_render_lektion( $p, $c ) { return '[LEKTION ' . $p->ID . ' ' . $c . ']'; }
function mxmd_html( $u ) { return '[MEDIATHEK]'; }
function esc_url( $u ) { return $u; }
function esc_html( $s ) { return $s; }
function home_url( $p = '' ) { return 'https://t.example' . $p; }

require __DIR__ . '/../modules/103-entdecken.php';

$fehler = 0; $n = 0;
function pruefe( $ok, $text ) { global $fehler, $n; $n++; if ( ! $ok ) { $fehler++; echo "FEHLER: $text\n"; } }
function ansicht( $get ) { $_GET = $get; return mxfrei_view( 7 ); }

// 1) Ziele werden aus „Produkte → Zugang“ gelesen
$a = mxfrei_angebote();
pruefe( 4 === count( $a ), 'vier Angebote' );
pruefe( array( 501, 502, 503, 504 ) === array_map( function ( $x ) { return $x[4]; }, $a ), 'Ziel-IDs Seminar, Light Reset, ChangeNow, Mediathek' );

// 2) Vergabe: Bereich „Entdecken“ + alle vier Ziele, einmal je ID, Quelle community
$GLOBALS['opt']['mxfrei_bereich'] = 600;
mxfrei_vergeben( 7 );
$ids = array_map( function ( $g ) { return $g[1]; }, $GLOBALS['grants'] );
sort( $ids );
pruefe( array( 501, 502, 503, 504, 600 ) === $ids, 'Zugang zu Bereich und vier Zielen: ' . implode( ',', $ids ) );
pruefe( 'community' === $GLOBALS['grants'][0][2], 'Quelle community' );
pruefe( (int) MXFREI_STAND === $GLOBALS['um'][7]['mxfrei_stand'], 'Stand wird beim Mitglied gemerkt' );

// 3) Übersicht: vier gleich aufgebaute Kacheln, alle führen in BaseCamp (nicht auf andere Seiten)
$h = mxfrei_html( 7 );
pruefe( 4 === substr_count( $h, 'class="mxfrei-k" style="--dc:#e7d29a"' ), 'vier Kacheln in der Anzeige' );
foreach ( array( 'Was ist die Matrix', 'Light Reset', 'ChangeNow', 'Mediathek' ) as $t ) { pruefe( false !== strpos( $h, $t ), "Kachel $t" ); }
foreach ( array( 'seminar', 'lightreset', 'changenow', 'mediathek' ) as $k ) { pruefe( false !== strpos( $h, 'href="https://t.example/community/?ansicht=entdecken&a=' . $k . '"' ), "Kachel $k bleibt in BaseCamp" ); }
pruefe( false === strpos( $h, 't.example/p/' ) && false === strpos( $h, 't.example/mediathek/' ), 'kein Link auf eigene Kurs- oder Mediathek-Seiten' );

// 4) Ohne Zuordnung: Ausweichadresse (alte Produktseite), nichts bricht
$GLOBALS['opt']['mxk_produkte'] = array();
$a2 = mxfrei_angebote();
pruefe( 0 === $a2[0][4] && false !== strpos( mxfrei_url( $a2[0], 7 ), '/courses/was-ist-die-matrix' ), 'Ausweichadresse beim Seminar' );
pruefe( 4 === substr_count( mxfrei_html( 7 ), 'class="mxfrei-k" style="--dc:#e7d29a"' ), 'auch ohne Zuordnung vier Kacheln' );
$GLOBALS['opt']['mxk_produkte'] = array( 27811 => array( 501 ), 28749 => array( 502 ), 25799 => array( 503 ) );

// 5) Besucher ohne Anmeldung: nur der Hinweis mit Anmelde-Knopf, keine Kacheln
$GLOBALS['uid'] = 0;
$hv = mxfrei_html( 0 );
pruefe( 0 === substr_count( $hv, 'class="mxfrei-k"' ) && false !== strpos( $hv, 'community' ), 'Besucher sehen nur den Anmelde-Hinweis' );

// 6) Kachel und Ansicht sind eingehängt
$GLOBALS['uid'] = 7;
$t = null; foreach ( $GLOBALS['hooks']['mxco_tabs'] as $f ) { $t = $f( array( 'woche' => array( 'x', 'y' ) ) ); }
pruefe( isset( $t['entdecken'] ) && 'Entdecken' === $t['entdecken'][0], 'Kachel Entdecken in der Liste' );
$_GET = array();
$x = null; foreach ( $GLOBALS['hooks']['mxco_ansicht'] as $f ) { $x = $f( null, 'entdecken', 7 ); }
pruefe( is_string( $x ) && false !== strpos( $x, 'mxfrei-k' ), 'Ansicht entdecken zeigt die Kacheln' );
pruefe( null === $f( null, 'woche', 7 ), 'andere Ansichten bleiben unberührt' );

// 7) Zuordnung Beitrag → Angebot
pruefe( 'seminar' === mxfrei_key_fuer( 501 ), 'Seminar-Kurs' );
pruefe( 'seminar' === mxfrei_key_fuer( 701 ), 'Seminar-Lektion' );
pruefe( 'lightreset' === mxfrei_key_fuer( 502 ) && 'changenow' === mxfrei_key_fuer( 503 ), 'Light Reset und ChangeNow' );
pruefe( 'mediathek' === mxfrei_key_fuer( 702 ) && 'mediathek' === mxfrei_key_fuer( 504 ), 'Mediathek-Kurs und -Lektion' );
pruefe( '' === mxfrei_key_fuer( 777 ) && '' === mxfrei_key_fuer( 778 ) && '' === mxfrei_key_fuer( 999 ), 'fremde Kurse und Lektionen gehören zu keinem Angebot' );

// 8) Links der Kurs-, Lektions- und Bereichsseiten zeigen in BaseCamp, solange ein Angebot angezeigt wird
$pl = $GLOBALS['hooks']['post_type_link'][0];
$P = function ( $id ) { return (object) array( 'ID' => $id, 'post_type' => get_post_type( $id ) ); };
unset( $GLOBALS['mxfrei_bc'] );
pruefe( 'ORIG' === $pl( 'ORIG', $P( 701 ) ), 'ohne Anzeige in BaseCamp bleiben Links unverändert' );
$GLOBALS['mxfrei_bc'] = 1;
pruefe( 'https://t.example/community/?ansicht=entdecken&a=seminar&l=701' === $pl( 'ORIG', $P( 701 ) ), 'Lektion → BaseCamp' );
pruefe( 'https://t.example/community/?ansicht=entdecken&a=seminar' === $pl( 'ORIG', $P( 501 ) ), 'Kurs → BaseCamp' );
pruefe( 'https://t.example/community/?ansicht=entdecken&a=lightreset' === $pl( 'ORIG', $P( 502 ) ), 'Bereich → BaseCamp' );
pruefe( 'ORIG' === $pl( 'ORIG', $P( 777 ) ) && 'ORIG' === $pl( 'ORIG', $P( 778 ) ), 'fremde Kurse und Lektionen unverändert' );
unset( $GLOBALS['mxfrei_bc'] );

// 9) Anzeige in BaseCamp je Angebot
$h = ansicht( array( 'a' => 'seminar' ) );
pruefe( false !== strpos( $h, '[KURS 501 INHALT501]' ) && false !== strpos( $h, '[ZURUECK https://t.example/community/?ansicht=entdecken]' ), 'Seminar: Kurs mit Zurück zu Entdecken' );
pruefe( ! empty( $GLOBALS['mxfrei_bc'] ), 'Links bleiben während der Anzeige in BaseCamp' );
unset( $GLOBALS['mxfrei_bc'] );
$h = ansicht( array( 'a' => 'lightreset' ) );
pruefe( false !== strpos( $h, '[BEREICH 502 INHALT502]' ), 'Light Reset: Bereich' );
$h = ansicht( array( 'a' => 'changenow' ) );
pruefe( false !== strpos( $h, '[BEREICH 503 INHALT503]' ), 'ChangeNow: Bereich' );
$h = ansicht( array( 'a' => 'mediathek' ) );
pruefe( false !== strpos( $h, '[MEDIATHEK]' ) && false !== strpos( $h, '[ZURUECK' ), 'Mediathek-Übersicht mit Zurück zu Entdecken' );
$h = ansicht( array( 'a' => 'mediathek', 'teil' => 'kongress' ) );
pruefe( false !== strpos( $h, '[MEDIATHEK]' ) && false === strpos( $h, '[ZURUECK' ), 'Mediathek-Unterseite bringt ihren eigenen Zurück-Knopf mit' );
$h = ansicht( array( 'a' => 'seminar', 'l' => '701' ) );
pruefe( false !== strpos( $h, '[LEKTION 701 INHALT701]' ), 'Lektion des Seminars in BaseCamp' );
$h = ansicht( array( 'a' => 'mediathek', 'l' => '702' ) );
pruefe( false !== strpos( $h, '[LEKTION 702 INHALT702]' ), 'Video der Mediathek in BaseCamp' );
$h = ansicht( array( 'a' => 'seminar', 'l' => '702' ) );
pruefe( false === strpos( $h, '[LEKTION' ) && false !== strpos( $h, '[KURS 501' ), 'Lektion eines anderen Angebots wird nicht gezeigt' );
$h = ansicht( array( 'a' => 'gibtsnicht' ) );
pruefe( 4 === substr_count( $h, 'class="mxfrei-k" style="--dc:#e7d29a"' ), 'unbekanntes Angebot: Übersicht' );
$h = ansicht( array() );
pruefe( 4 === substr_count( $h, 'class="mxfrei-k" style="--dc:#e7d29a"' ), 'ohne Angebot: Übersicht' );

echo $fehler ? "FEHLER ($fehler von $n)\n" : "ALLES OK (Entdecken, $n Prüfungen)\n"; exit( $fehler ? 1 : 0 );
