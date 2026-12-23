<?php
// Test für „Entdecken“ (läuft ohne WordPress):  php tests/entdecken-test.php
// Für die Browser-Prüfung (tests/entdecken-browser.js):  php tests/entdecken-test.php seite [a=seminar l=703]  |  json a=… [l=…] [teil=…] [mxr=1]  |  done l=… [undo=1]
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
define( 'ABSPATH', '/test/' ); define( 'MXT_BASIS', getenv( 'MXT_BASIS' ) ?: 'http://t.example' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'MXC_FILE', '/p/matrixxer-core/matrixxer-core.php' );

$GLOBALS['opt'] = array( 'mxk_produkte' => array( 27811 => array( 501 ), 28749 => array( 502 ), 25799 => array( 503 ) ) );
$GLOBALS['hooks'] = array(); $GLOBALS['grants'] = array(); $GLOBALS['um'] = array(); $GLOBALS['uid'] = 7; $GLOBALS['json'] = null;
// 501 Seminar (Kurs mit 6 Lektionen), 502 Light Reset, 503 ChangeNow (Bereiche), 504 Mediathek, 600 Bereich Entdecken, 777/778 fremder Kurs
$GLOBALS['typen'] = array( 501 => 'mx_kurs', 502 => 'mx_bereich', 503 => 'mx_bereich', 504 => 'mx_kurs', 600 => 'mx_bereich', 777 => 'mx_kurs', 778 => 'mx_lektion' );
$GLOBALS['kurs_von'] = array( 778 => 777 ); $GLOBALS['titel'] = array( 501 => 'Was ist die Matrix', 502 => 'Light Reset', 503 => 'ChangeNow' ); $GLOBALS['abs'] = array(); $GLOBALS['video'] = array();
foreach ( array( 'Willkommen im Seminar', 'Die Illusion der Trennung', 'Das Ego und seine Aspekte', 'Der Beobachter', 'Realität gestalten', 'Der Weg hinaus' ) as $i => $t ) { $id = 701 + $i; $GLOBALS['typen'][ $id ] = 'mx_lektion'; $GLOBALS['kurs_von'][ $id ] = 501; $GLOBALS['titel'][ $id ] = $t; $GLOBALS['abs'][ $id ] = $i < 3 ? 'Teil 1: Grundlagen' : 'Teil 2: Praxis'; $GLOBALS['video'][ $id ] = 'https://www.youtube.com/watch?v=abcdefghi' . sprintf( '%02d', $i ); }
foreach ( array( 'Eröffnung des Kongresses', 'Bewusstsein und Realität', 'Astralreisen im Alltag', 'Luzides Träumen', 'Die Zirbeldrüse', 'Abschlussrunde mit allen Sprechern und einem langen Titel' ) as $i => $t ) { $id = 801 + $i; $GLOBALS['typen'][ $id ] = 'mx_lektion'; $GLOBALS['kurs_von'][ $id ] = 504; $GLOBALS['titel'][ $id ] = $t; $GLOBALS['abs'][ $id ] = 'Global Awakening Onlinekongress'; $GLOBALS['video'][ $id ] = 'https://vimeo.com/90000' . $i; }
foreach ( array( 'Interview: Raus aus der Matrix', 'Interview: Dissoziation', 'Interview: FLUX' ) as $i => $t ) { $id = 811 + $i; $GLOBALS['typen'][ $id ] = 'mx_lektion'; $GLOBALS['kurs_von'][ $id ] = 504; $GLOBALS['titel'][ $id ] = $t; $GLOBALS['abs'][ $id ] = 'Matrixxer Interviews'; $GLOBALS['video'][ $id ] = 'https://youtu.be/ABCDEFGHIJ' . $i; }
$GLOBALS['done'] = array( 501 => array( 701, 702 ), 504 => array( 801 ) );

function add_action( $n, $f, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $n ][] = $f; }
function add_filter( $n, $f, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $n ][] = $f; }
function add_shortcode( $n, $f ) { $GLOBALS['hooks'][ 'sc_' . $n ] = $f; }
function apply_filters( $n, $v ) { $a = func_get_args(); if ( 'mxco_ansicht' === $n && 'flux' === $a[2] ) { return '<div class="mxfq">[FLUX]<form method="post" action="' . MXT_BASIS . '/wp-admin/admin-post.php"><textarea name="frage"></textarea><button>Senden</button></form>' . ( isset( $_GET['meld'] ) ? '[MELD ' . $_GET['meld'] . ']' : '' ) . '</div>'; } return $v; }
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opt'][ $k ] = $v; return true; }
function get_post_status( $id ) { return isset( $GLOBALS['typen'][ (int) $id ] ) ? 'publish' : false; }
function get_post_type( $id ) { return $GLOBALS['typen'][ (int) $id ] ?? false; }
function get_post_meta( $id, $k, $s = true ) { $id = (int) $id; if ( '_mxk_kurs' === $k ) { return $GLOBALS['kurs_von'][ $id ] ?? ''; } if ( '_mxk_abschnitt' === $k ) { return $GLOBALS['abs'][ $id ] ?? ''; } if ( '_mxk_video' === $k ) { return $GLOBALS['video'][ $id ] ?? ''; } if ( '_mxfrei_bild' === $k ) { return 806 === $id ? ( $GLOBALS['bildmeta'] ?? '' ) : array( 'u' => $GLOBALS['video'][ $id ] ?? '', 'b' => '', 't' => time() ); } return ''; }
function update_post_meta( $id, $k, $v ) { if ( '_mxfrei_bild' === $k ) { $GLOBALS['bildmeta'] = $v; } return true; }
function wp_remote_get( $u, $a = array() ) { $GLOBALS['netz'][] = $u; return array( 'c' => 200, 'b' => '{"thumbnail_url":"https://i.vimeocdn.com/video/806_640"}' ); }
function is_wp_error( $x ) { return false; } function wp_remote_retrieve_response_code( $r ) { return $r['c']; } function wp_remote_retrieve_body( $r ) { return $r['b']; }
function get_post( $id ) { $id = is_object( $id ) ? $id->ID : (int) $id; return (object) array( 'ID' => $id, 'post_type' => get_post_type( $id ), 'post_status' => 'publish', 'post_content' => 'INHALT' . $id, 'post_title' => $GLOBALS['titel'][ $id ] ?? 'Titel' . $id ); }
function get_the_title( $p ) { return get_post( $p )->post_title; }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function get_permalink( $id ) { return MXT_BASIS . '/p/' . ( is_object( $id ) ? $id->ID : $id ) . '/'; }
function post_type_exists( $t ) { return true; }
function is_user_logged_in() { return (bool) $GLOBALS['uid']; }
function get_current_user_id() { return $GLOBALS['uid']; }
function current_user_can( $c ) { return false; }
function get_user_meta( $u, $k, $s = true ) { return $GLOBALS['um'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['um'][ $u ][ $k ] = $v; }
function add_query_arg( $k, $v, $u ) { $t = explode( '#', $u, 2 ); return $t[0] . ( false === strpos( $t[0], '?' ) ? '?' : '&' ) . $k . '=' . $v . ( isset( $t[1] ) ? '#' . $t[1] : '' ); }
function esc_url( $u ) { return $u; } function esc_url_raw( $u ) { return $u; } function esc_html( $s ) { return $s; } function esc_attr( $s ) { return $s; }
function home_url( $p = '' ) { return MXT_BASIS . $p; }
function admin_url( $p = '' ) { return MXT_BASIS . '/wp-admin/' . $p; }
function plugins_url( $p, $f ) { return MXT_BASIS . '/wp-content/plugins/matrixxer-core/' . $p; }
function wp_create_nonce( $a ) { return 'nonce'; }
function check_ajax_referer( $a, $q = false ) { return true; }
function wp_send_json( $x ) { $GLOBALS['json'] = $x; throw new Exception( 'json' ); }
function wp_send_json_success( $x = null ) { wp_send_json( array( 'success' => true, 'data' => $x ) ); }
function wp_send_json_error( $x = null ) { wp_send_json( array( 'success' => false ) ); }
function nocache_headers() {}
function is_singular( $t = '' ) { return false; }
function has_post_thumbnail( $id ) { return false; }
function mxk_grant( $u, $k, $q = '' ) { $GLOBALS['grants'][] = array( $u, $k, $q ); return true; }
function mxk_has_access( $k, $u = 0 ) { return true; }
function mxk_can_view_lektion( $l ) { return true; }
function mxk_lektionen( $k ) { $o = array(); foreach ( $GLOBALS['kurs_von'] as $l => $kk ) { if ( $kk === (int) $k ) { $o[] = array( 'id' => $l, 'title' => $GLOBALS['titel'][ $l ] ?? 'Titel' . $l, 'abschnitt' => $GLOBALS['abs'][ $l ] ?? '', 'reihe' => 0, 'vorschau' => false ); } } return $o; }
function mxk_done_ids( $u, $k ) { return $GLOBALS['done'][ (int) $k ] ?? array(); }
function mxk_set_done( $u, $l, $d = true ) { $k = $GLOBALS['kurs_von'][ $l ]; $x = array_diff( $GLOBALS['done'][ $k ] ?? array(), array( $l ) ); if ( $d ) { $x[] = $l; } $GLOBALS['done'][ $k ] = array_values( $x ); }
function mxk_next_open( $k, $u ) { foreach ( mxk_lektionen( $k ) as $l ) { if ( ! in_array( $l['id'], mxk_done_ids( $u, $k ), true ) ) { return $l['id']; } } $a = mxk_lektionen( $k ); return $a ? $a[0]['id'] : 0; }
function mxk_embed( $u ) { return $u ? '<div class="mxk-video"><iframe src="https://www.youtube.com/embed/x?feature=oembed" data-von="' . $u . '"></iframe></div>' : ''; }
function mxk_render_kurs( $p, $c ) { return '[KURS ' . $p->ID . ' ' . $c . ']'; }
function mxk_render_bereich( $p, $c ) { return '<div class="mxk mxk-bereich"><div class="mxk-body">[BEREICH ' . $p->ID . ' ' . $c . ']<p>Hier steht der Inhalt des Geschenks mit Audio und Erklärung.</p></div></div>'; }
function mxmd_aktiv_id() { return 504; }
function mxmd_basis_url() { return ! empty( $GLOBALS['mxfrei_bc'] ) ? mxfrei_bc_url( 'mediathek' ) : MXT_BASIS . '/mediathek/'; }
function mxmd_teile() { return array( 'kongress' => array( '🌅', 'Awakening Kongress', 'x', array( 'Onlinekongress', 'Kongress' ) ), 'interviews' => array( '🎙', 'Interviews', 'x', array( 'Interviews', 'Interview' ) ), 'zoom' => array( '🎥', 'Live-Meetings', 'x', array( 'Zoom', 'Live' ) ), 'frequenzen' => array( '🔊', 'Frequenzen', 'x', array() ) ); }
function mxmd_abschnitt_treffer( $n, $keys ) { foreach ( (array) $keys as $k ) { if ( '' !== $k && false !== mb_stripos( (string) $n, $k ) ) { return true; } } return false; }
function mxmd_lektionen_fuer( $teil ) { $t = mxmd_teile(); $o = array(); if ( empty( $t[ $teil ][3] ) ) { return $o; } foreach ( mxk_lektionen( 504 ) as $l ) { if ( mxmd_abschnitt_treffer( $l['abschnitt'], $t[ $teil ][3] ) ) { $o[] = get_post( $l['id'] ); } } return $o; }
function mxfq_html( $u ) { return '[FREQUENZEN' . ( isset( $_GET['kat'] ) ? ' kat=' . $_GET['kat'] : '' ) . ']<div class="mxfq-chips"><a href="' . add_query_arg( 'kat', 'theta', add_query_arg( 'teil', 'frequenzen', mxmd_basis_url() ) ) . '">Theta</a></div>'; }
function mxcb_fq_html( $u ) { return ''; }
function mxco_url( $a = array() ) { return MXT_BASIS . '/community/' . ( $a ? '?' . http_build_query( $a ) : '' ); }
function mxtg_heute() { return '2026-11-18'; } function mxtg_karte( $d ) { return array( 'nr' => 1 ); }
function mxht_karte_btn( $u ) { return '<button type="button" id="mxht-kb" onclick="window.mxTK=1">Tageskarte</button>'; }
function mxnw_kachel() { return array( '<button type="button" id="mxnw-f" onclick="window.mxNF=1">F</button><button type="button" id="mxnw-k">N</button>', '<div id="mxnw-p" hidden></div>' ); }
function mxnw_ungesehen() { return 1; } function mxnw_funktionen_liste( $o = false, $n = "" ) { return array(); }

require __DIR__ . '/../modules/103-entdecken.php';

function json_von( $f ) { $GLOBALS['json'] = null; try { $f(); } catch ( Exception $e ) {} return $GLOBALS['json']; }
// Aufrufe für die Browser-Prüfung
if ( isset( $argv[1] ) ) {
	$arg = array(); foreach ( array_slice( $argv, 2 ) as $x ) { $t = explode( '=', $x, 2 ); $arg[ $t[0] ] = $t[1] ?? ''; }
	if ( isset( $arg['z'] ) ) { foreach ( explode( ',', $arg['z'] ) as $i => $e ) { $t = explode( ':', $e ); if ( 3 === count( $t ) ) { $GLOBALS['um'][7]['mxfrei_zuletzt'][ $t[0] . ':' . $t[1] ] = array( 'l' => (int) $t[2], 't' => 1000 - $i ); } elseif ( 2 === count( $t ) ) { $GLOBALS['um'][7]['mxfrei_zuletzt'][ $t[0] ] = array( 'l' => (int) $t[1], 't' => 1000 - $i ); } } unset( $arg['z'] ); }
	if ( isset( $arg['erl'] ) ) { foreach ( array_filter( explode( ',', $arg['erl'] ) ) as $l ) { mxk_set_done( 7, (int) $l, true ); } unset( $arg['erl'] ); }
	if ( 'seite' === $argv[1] ) { $_GET = $arg; echo mxfrei_view( 7 ); exit; }
	if ( 'json' === $argv[1] ) { $_GET = $arg + array( 'ansicht' => 'entdecken', 'mxb' => '1' ); echo json_encode( json_von( function () { foreach ( $GLOBALS['hooks']['template_redirect'] as $f ) { $f(); } } ) ); exit; }
	if ( 'done' === $argv[1] ) { $_POST = $arg; echo json_encode( json_von( $GLOBALS['hooks']['wp_ajax_mxfrei_done'][0] ) ); exit; }
	exit( 1 );
}

$fehler = 0; $n = 0;
function pruefe( $ok, $text ) { global $fehler, $n; $n++; if ( ! $ok ) { $fehler++; echo "FEHLER: $text\n"; } }
function ansicht( $get ) { $_GET = $get; unset( $GLOBALS['mxfrei_bc'] ); return mxfrei_view( 7 ); }
function offen( $h ) { return false !== strpos( $h, 'id="mxen-po" hidden' ) && false === strpos( $h, 'id="mxen-of" hidden' ); }
$B = 'http://t.example/community/?ansicht=entdecken';

// 1) Ziele werden aus „Produkte → Zugang“ gelesen
$a = mxfrei_angebote();
pruefe( 4 === count( $a ), 'vier Angebote' );
pruefe( array( 501, 502, 503, 504 ) === array_map( function ( $x ) { return $x[4]; }, $a ), 'Ziel-IDs Seminar, Light Reset, ChangeNow, Mediathek' );

// 2) Vergabe: Bereich „Entdecken“ + alle vier Ziele, Quelle community
$GLOBALS['opt']['mxfrei_bereich'] = 600;
mxfrei_vergeben( 7 );
$ids = array_values( array_unique( array_map( function ( $g ) { return $g[1]; }, $GLOBALS['grants'] ) ) ); sort( $ids );
pruefe( array( 501, 502, 503, 504, 600 ) === $ids, 'Zugang zu Bereich und vier Zielen: ' . implode( ',', $ids ) );
pruefe( 'community' === $GLOBALS['grants'][0][2], 'Quelle community' );
pruefe( (int) MXFREI_STAND === $GLOBALS['um'][7]['mxfrei_stand'], 'Stand wird beim Mitglied gemerkt' );

// 3) Die eine Seite: Bühne zu (Startbild), Regale in fester Reihenfolge, jede Karte führt auf dieselbe Seite
$h = ansicht( array() );
pruefe( false !== strpos( $h, 'id="mxen-of" hidden' ) && false === strpos( $h, 'id="mxen-po" hidden' ), 'ohne Angebot: Bühne zeigt das Startbild' );
$pos = array(); foreach ( array( 'mxen-med', 'mxen-ges', 'mxen-neu' ) as $id ) { $pos[] = strpos( $h, 'id="' . $id . '"' ); }
$sort = $pos; sort( $sort ); pruefe( ! in_array( false, $pos, true ) && $pos === $sort, 'Bereiche links: Mediathek (mit Seminar), Geschenke von FLUX, Funktionen' );
pruefe( 1 === substr_count( $h, 'data-k="weiter"' ) && strpos( $h, 'id="mxen-med"' ) < strpos( $h, 'data-k="weiter"' ), 'Weiter ansehen steht einmal in der Mediathek' );
pruefe( 1 === preg_match( '#href="' . preg_quote( $B, '#' ) . '&a=seminar&l=703"[^>]*data-k="seminar"#', $h ), 'Seminar: eine Kachel, sie führt in die nächste offene Lektion' );
pruefe( false !== strpos( $h, '2 von 6 erledigt' ), 'Seminar: Fortschritt im Regal' );
pruefe( false !== strpos( $h, 'href="' . $B . '&a=seminar&l=703"' ) && false !== strpos( $h, 'Lektion 3 von 6' ), 'Startbild führt direkt in die nächste offene Lektion' );
foreach ( array( 'Light Reset', 'ChangeNow', 'Frage an FLUX', 'Tageskarte', 'Binaurale Beats', 'Awakening Kongress', 'Interviews', 'Funktionen' ) as $t ) { pruefe( false !== strpos( $h, $t ), "auf der Seite: $t" ); }
pruefe( false === strpos( $h, 'Zoom Meetings' ), 'Mediathek-Bereich ohne Videos wird nicht gezeigt' );
foreach ( array( 'kongress' => '6 Videos', 'interviews' => '3 Videos', 'frequenzen' => 'Frequenzen' ) as $te => $su ) { pruefe( 1 === preg_match( '#data-k="mediathek" data-te="' . $te . '".*?<small>' . $su . '</small>#', $h ), "Mediathek: Kachel $te mit $su" ); }
pruefe( 'https://i.ytimg.com/vi/abcdefghi00/mqdefault.jpg' === mxfrei_thumb( 701 ) && false !== strpos( mxfrei_thumb( 811 ), 'https://i.ytimg.com/vi/ABCDEFGHIJ' ), 'Vorschaubilder der Videos' );
foreach ( array( 'lightreset', 'changenow', 'flux' ) as $k ) { pruefe( false !== strpos( $h, 'data-k="' . $k . '"' ), "Geschenke von FLUX: Kachel $k" ); }
pruefe( false === strpos( $h, 't.example/p/' ) && false === strpos( $h, 't.example/mediathek/' ), 'kein Link auf eigene Kurs-, Lektions- oder Mediathek-Seiten' );
pruefe( false === strpos( $h, 'uebersicht' ) && false === strpos( $h, '[KURS' ), 'keine Kursübersicht' );

// 4) Ohne Zuordnung: Ausweichadresse (alte Produktseite), nichts bricht
$GLOBALS['opt']['mxk_produkte'] = array();
$a2 = mxfrei_angebote();
pruefe( 0 === $a2[0][4] && false !== strpos( mxfrei_url( $a2[0], 7 ), '/courses/was-ist-die-matrix' ), 'Ausweichadresse beim Seminar' );
$h = ansicht( array() );
pruefe( false !== strpos( $h, '/courses/was-ist-die-matrix' ) && false !== strpos( $h, 'id="mxen-ges"' ), 'auch ohne Zuordnung steht die Seite' );
pruefe( null === mxfrei_buehne( 7, array( 'a' => 'seminar', 'l' => 0, 'teil' => '' ) ), 'ohne Zuordnung öffnet nichts auf der Bühne' );
$GLOBALS['opt']['mxk_produkte'] = array( 27811 => array( 501 ), 28749 => array( 502 ), 25799 => array( 503 ) );

// 5) Besucher ohne Anmeldung: nur der Hinweis mit Anmelde-Knopf
$GLOBALS['uid'] = 0;
$hv = mxfrei_html( 0 );
pruefe( false === strpos( $hv, 'mxen-c' ) && false !== strpos( $hv, 'community' ), 'Besucher sehen nur den Anmelde-Hinweis' );
$GLOBALS['uid'] = 7;

// 6) Kachel und Ansicht sind eingehängt
$t = null; foreach ( $GLOBALS['hooks']['mxco_tabs'] as $f ) { $t = $f( array( 'woche' => array( 'x', 'y' ) ) ); }
pruefe( isset( $t['entdecken'] ) && 'Entdecken' === $t['entdecken'][0], 'Kachel Entdecken in der Liste' );
$_GET = array();
$x = null; foreach ( $GLOBALS['hooks']['mxco_ansicht'] as $f ) { $x = $f( null, 'entdecken', 7 ); }
pruefe( is_string( $x ) && false !== strpos( $x, 'id="mxen"' ), 'Ansicht entdecken zeigt die Seite' );
pruefe( null === $f( null, 'woche', 7 ), 'andere Ansichten bleiben unberührt' );

// 7) Zuordnung Beitrag → Angebot
pruefe( 'seminar' === mxfrei_key_fuer( 501 ) && 'seminar' === mxfrei_key_fuer( 701 ), 'Seminar-Kurs und -Lektion' );
pruefe( 'lightreset' === mxfrei_key_fuer( 502 ) && 'changenow' === mxfrei_key_fuer( 503 ), 'Light Reset und ChangeNow' );
pruefe( 'mediathek' === mxfrei_key_fuer( 802 ) && 'mediathek' === mxfrei_key_fuer( 504 ), 'Mediathek-Kurs und -Video' );
pruefe( '' === mxfrei_key_fuer( 777 ) && '' === mxfrei_key_fuer( 778 ) && '' === mxfrei_key_fuer( 999 ), 'fremde Kurse und Lektionen gehören zu keinem Angebot' );
pruefe( 'kongress' === mxfrei_teil_von( 802 ) && 'interviews' === mxfrei_teil_von( 811 ) && '' === mxfrei_teil_von( 701 ), 'Video → Teil der Mediathek' );

// 8) Links der Kurs-, Lektions- und Bereichsseiten zeigen auf die Entdecken-Seite, solange ein Angebot angezeigt wird
$pl = $GLOBALS['hooks']['post_type_link'][0];
$P = function ( $id ) { return (object) array( 'ID' => $id, 'post_type' => get_post_type( $id ) ); };
unset( $GLOBALS['mxfrei_bc'] );
pruefe( 'ORIG' === $pl( 'ORIG', $P( 701 ) ), 'ohne Anzeige bleiben Links unverändert' );
$GLOBALS['mxfrei_bc'] = 1;
pruefe( $B . '&a=seminar&l=701' === $pl( 'ORIG', $P( 701 ) ) && $B . '&a=seminar' === $pl( 'ORIG', $P( 501 ) ) && $B . '&a=lightreset' === $pl( 'ORIG', $P( 502 ) ), 'Lektion, Kurs, Bereich → Entdecken' );
pruefe( 'ORIG' === $pl( 'ORIG', $P( 777 ) ) && 'ORIG' === $pl( 'ORIG', $P( 778 ) ), 'fremde Kurse und Lektionen unverändert' );
unset( $GLOBALS['mxfrei_bc'] );

// 9) Adresse mit Angebot (auch alte Links): dieselbe Seite, die Bühne ist schon geöffnet, und zwar direkt mit dem Inhalt
$h = ansicht( array( 'a' => 'seminar' ) );
pruefe( offen( $h ) && false !== strpos( $h, 'INHALT703' ) && false === strpos( $h, '[KURS' ), 'Seminar öffnet direkt die nächste offene Lektion, nicht die Kursübersicht' );
pruefe( false !== strpos( $h, 'id="mxen-med"' ) && false !== strpos( $h, 'id="mxen-ges"' ) && false !== strpos( $h, 'class="mxen-nt an"' ), 'die Bereiche bleiben stehen, das Offene ist markiert (dieselbe Seite)' );
pruefe( false !== strpos( $h, 'Lektion 3 von 6 · Was ist die Matrix' ), 'Kopfzeile der Bühne' );
pruefe( false !== strpos( $h, 'data-b="1" href="' . $B . '&a=seminar&l=702">&larr; Vorherige' ) && false !== strpos( $h, 'data-b="1" href="' . $B . '&a=seminar&l=704">Nächste' ), 'Vorherige und Nächste bleiben auf der Bühne' );
pruefe( false !== strpos( $h, 'data-done="703">&#10003; Erledigt, weiter' ), 'Erledigt-Knopf ohne Formular' );
pruefe( false !== strpos( $h, 'Teil 1: Grundlagen' ) && false !== strpos( $h, 'class="mxen-li cur"' ) && 2 === substr_count( $h, 'class="mxen-li done"' ), 'Liste aller Lektionen mit Abschnitten, aktueller und erledigten' );
pruefe( ! empty( $GLOBALS['mxfrei_bc'] ), 'Links im Inhalt bleiben auf der Entdecken-Seite' );
$h = ansicht( array( 'a' => 'seminar', 'l' => '701' ) );
pruefe( offen( $h ) && false !== strpos( $h, 'INHALT701' ) && false !== strpos( $h, 'data-undo="1">Als unerledigt markieren' ), 'bestimmte Lektion, schon erledigt' );
$h = ansicht( array( 'a' => 'seminar', 'l' => '802' ) );
pruefe( false !== strpos( $h, 'INHALT703' ) && false === strpos( $h, 'INHALT802' ), 'Lektion eines anderen Angebots wird nicht gezeigt' );
$h = ansicht( array( 'a' => 'lightreset' ) );
pruefe( offen( $h ) && false !== strpos( $h, '[BEREICH 502 INHALT502]' ), 'Light Reset auf der Bühne' );
$h = ansicht( array( 'a' => 'changenow' ) );
pruefe( offen( $h ) && false !== strpos( $h, '[BEREICH 503 INHALT503]' ), 'ChangeNow auf der Bühne' );
$h = ansicht( array( 'a' => 'flux' ) );
pruefe( offen( $h ) && false !== strpos( $h, '[FLUX]' ), 'Frage an FLUX auf der Bühne' );
$h = ansicht( array( 'a' => 'mediathek', 'l' => '803' ) );
pruefe( offen( $h ) && false !== strpos( $h, 'INHALT803' ) && false !== strpos( $h, 'Video 3 von 6 · Awakening Kongress' ) && false !== strpos( $h, 'data-teil="kongress"' ), 'Video der Mediathek direkt auf der Bühne' );
$b = mxfrei_buehne( 7, array( 'a' => 'mediathek', 'l' => 803, 'teil' => '' ) );
pruefe( false === strpos( $b['h'], 'l=811' ) && 6 === substr_count( $b['h'], 'class="mxen-li' ), 'Liste auf der Bühne: nur die sechs Videos des Kongresses' );
$h = ansicht( array( 'a' => 'mediathek', 'teil' => 'interviews' ) );
pruefe( offen( $h ) && false !== strpos( $h, 'INHALT811' ), 'Mediathek-Bereich (alte Adresse) öffnet gleich das erste Video' );
$h = ansicht( array( 'a' => 'mediathek', 'teil' => 'kongress' ) );
pruefe( false !== strpos( $h, 'INHALT803' ), 'Mediathek-Bereich öffnet das zuletzt gesehene Video' );
$h = ansicht( array( 'a' => 'mediathek', 'teil' => 'frequenzen', 'kat' => 'theta' ) );
pruefe( offen( $h ) && false !== strpos( $h, '[FREQUENZEN kat=theta]' ) && false !== strpos( $h, $B . '&a=mediathek&teil=frequenzen&kat=theta' ), 'Binaurale Beats auf der Bühne, Filter bleiben auf der Seite' );
foreach ( array( array( 'a' => 'mediathek' ), array( 'a' => 'gibtsnicht' ), array( 'a' => 'mediathek', 'teil' => 'zoom' ) ) as $g ) { $h = ansicht( $g ); pruefe( ! offen( $h ) && false !== strpos( $h, 'id="mxen-med"' ), 'nichts zu öffnen: Seite mit Startbild (' . implode( ',', $g ) . ')' ); }

// 10) Weiter ansehen: das Neueste, als erste Kachel der Mediathek und im Startbild
$z = $GLOBALS['um'][7]['mxfrei_zuletzt'];
pruefe( isset( $z['seminar'], $z['med:kongress'], $z['med:interviews'] ) && 803 === $z['med:kongress']['l'], 'zuletzt Geöffnetes wird gemerkt' );
$GLOBALS['um'][7]['mxfrei_zuletzt'] = array( 'med:kongress' => array( 'l' => 803, 't' => 300 ), 'seminar' => array( 'l' => 701, 't' => 200 ), 'med:zoom' => array( 'l' => 999, 't' => 400 ) );
$h = ansicht( array() );
pruefe( 1 === preg_match( '#href="' . preg_quote( $B, '#' ) . '&a=mediathek&l=803"[^>]*data-k="weiter"#', $h ) && strpos( $h, 'data-k="weiter"' ) < strpos( $h, 'data-k="seminar"' ), 'Kachel Weiter ansehen steht oben und führt zum Neuesten' );
pruefe( false !== strpos( $h, 'class="mxen-btn" data-b="1" href="' . $B . '&a=mediathek&l=803"' ), 'Startbild: das zuletzt Geöffnete' );
pruefe( false !== strpos( $h, 'Awakening Kongress · Video 3 von 6' ), 'Startbild nennt Bereich und Video' );

// 11) Öffnen ohne Neuladen: Daten für die Bühne
$j = json_von( function () { $_GET = array( 'ansicht' => 'entdecken', 'mxb' => '1', 'a' => 'seminar', 'l' => '704' ); foreach ( $GLOBALS['hooks']['template_redirect'] as $f ) { $f(); } } );
pruefe( is_array( $j ) && 'seminar' === $j['b']['k'] && 'Der Beobachter' === $j['b']['t'] && false !== strpos( $j['b']['h'], 'INHALT704' ) && $B . '&a=seminar&l=704' === $j['b']['u'] && ! isset( $j['r'] ), 'Bühnen-Daten für eine Lektion' );
pruefe( '#2b8a9a' === $j['b']['f'], 'die Bühne bekommt die Farbe des Regals' );
$j = json_von( function () { $_GET = array( 'ansicht' => 'entdecken', 'mxb' => '1', 'mxr' => '1' ); foreach ( $GLOBALS['hooks']['template_redirect'] as $f ) { $f(); } } );
pruefe( is_array( $j ) && null === $j['b'] && false !== strpos( $j['r'], 'id="mxen-med"' ) && false !== strpos( $j['p'], 'mxen-btn' ), 'beim Schließen kommen Startbild und Regale frisch' );
$j = json_von( function () { $_GET = array( 'ansicht' => 'woche', 'mxb' => '1' ); foreach ( $GLOBALS['hooks']['template_redirect'] as $f ) { $f(); } } );
pruefe( null === $j, 'andere Ansichten liefern keine Bühnen-Daten' );

// 12) Erledigt ohne Neuladen: Stand merken, nächste Lektion kommt gleich mit
$erl = $GLOBALS["hooks"]["wp_ajax_mxfrei_done"][0];
$j = json_von( function () use ( $erl ) { $_POST = array( 'l' => '703' ); $erl(); } );
pruefe( ! empty( $j['success'] ) && in_array( 703, $GLOBALS['done'][501], true ) && false !== strpos( $j['data']['b']['h'], 'INHALT704' ) && false !== strpos( $j['data']['r'], '3 von 6 erledigt' ), 'Erledigt: weiter zur nächsten Lektion, Regal zeigt den neuen Stand' );
$j = json_von( function () use ( $erl ) { $_POST = array( 'l' => '703', 'undo' => '1' ); $erl(); } );
pruefe( ! empty( $j['success'] ) && ! in_array( 703, $GLOBALS['done'][501], true ) && false !== strpos( $j['data']['b']['h'], 'INHALT703' ), 'Als unerledigt markieren bleibt bei der Lektion' );
$GLOBALS['done'][501] = array( 701, 702, 703, 704, 705 );
$j = json_von( function () use ( $erl ) { $_POST = array( 'l' => '706' ); $erl(); } );
pruefe( ! empty( $j['success'] ) && false !== strpos( $j['data']['m'], 'Glückwunsch' ) && false !== strpos( $j['data']['b']['h'], 'INHALT706' ), 'letzte Lektion: Glückwunsch, keine andere Seite' );
$j = json_von( function () use ( $erl ) { $_POST = array( 'l' => '778' ); $erl(); } );
pruefe( empty( $j['success'] ), 'fremde Lektionen lassen sich hier nicht abhaken' );

// 13) Vorschaubilder von Vimeo: beim Aufbau der Seite wird nie nachgefragt, das fehlende Bild kommt danach im Hintergrund und ist dann gemerkt
$GLOBALS['netz'] = array(); unset( $GLOBALS['bildmeta'], $GLOBALS['mxfrei_offen'] );
$GLOBALS['um'][7]['mxfrei_zuletzt'] = array( 'med:kongress' => array( 'l' => 806, 't' => 900 ) );
$h = ansicht( array() );
pruefe( array() === $GLOBALS['netz'] && 1 === substr_count( $h, 'data-bl="806"' ) && 1 === preg_match( '#class="mxen-pi"[^>]* data-bl="806"#', $h ) && false !== strpos( mxfrei_js(), '.mxen-pi[data-bl]' ), 'Seite fragt nicht nach, merkt aber das fehlende Bild vor' );
$bi = $GLOBALS['hooks']['wp_ajax_mxfrei_bilder'][0];
$j = json_von( function () use ( $bi ) { $_POST = array( 'ids' => '806,778,abc' ); $bi(); } );
pruefe( ! empty( $j['success'] ) && array( 806 => 'https://i.vimeocdn.com/video/806_640' ) === $j['data'] && 1 === count( $GLOBALS['netz'] ), 'Bild wird im Hintergrund geholt, fremde Lektionen nicht' );
unset( $GLOBALS['mxfrei_offen'] ); $h = ansicht( array() );
pruefe( false === strpos( $h, 'data-bl="806"' ) && false !== strpos( $h, 'https://i.vimeocdn.com/video/806_640' ) && 1 === count( $GLOBALS['netz'] ), 'danach ist das Bild gemerkt' );

// 14) Liste für Atlas und Startseite: jeder Eintrag führt direkt auf die Entdecken-Seite
$al = mxfrei_alle( 7 ); $u = array(); foreach ( $al as $x ) { $u[ strip_tags( $x[1] ) ] = $x[4]; }
pruefe( $B . '&a=seminar' === $u['Was ist die Matrix'] && $B . '&a=flux' === $u['FLUX'] && $B . '#mxen-med' === $u['Mediathek'], 'Atlas-Einträge öffnen direkt' );

echo $fehler ? "FEHLER ($fehler von $n)\n" : "ALLES OK (Entdecken, $n Prüfungen)\n"; exit( $fehler ? 1 : 0 );
