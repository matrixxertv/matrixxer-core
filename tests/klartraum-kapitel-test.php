<?php
/**
 * Prüfung für Kapitel 1 (Parser, Ablauf, Fragenrunde, Nachlesen).
 * Klarheits-Nachtspur, Muster-Motor) und den umgebauten Lehrplan. Läuft ohne WordPress.
 *   php tests/klartraum-plus-test.php [Ordner für die HTML-Vorschau]
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$ziel = rtrim( (string) ( $argv[1] ?? sys_get_temp_dir() ), '/' ); $argv = array( 'x', $ziel, 'a' );
class WP_DB { public $prefix = 'wp_'; public $rows = array(); function prepare( $q ) { return $q; } function get_results( $q ) { return $this->rows; } }
$GLOBALS['wpdb'] = new WP_DB();
ob_start(); require __DIR__ . '/klartraum-heute-seite.php'; ob_end_clean();
function check_admin_referer() { return true; }
if ( ! function_exists( 'check_ajax_referer' ) ) { function check_ajax_referer() { return true; } }
if ( ! function_exists( 'wp_send_json' ) ) { function wp_send_json( $d ) { $GLOBALS['JSON'] = $d; throw new Exception( 'json' ); } }
if ( ! function_exists( 'wp_create_nonce' ) ) { function wp_create_nonce() { return 'n0'; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $p = '' ) { return 'https://matrixxer.com/wp-admin/' . $p; } }
function mxtr_t( $n ) { return 'seq'; } function mxtr_tag_label( $s ) { return ''; }
$GLOBALS['KI'] = null;
@unlink( "/tmp/kup/Gehirnkicker_LuziderTraum_SSL.mp3" );
function mxw_claude( $s, $m, $max = 1400, $tag = '' ) { $GLOBALS['SYS'] = $s; return $GLOBALS['KI']; }
// die echte Erkennung persönlicher Fragen aus dem Wissens-Modul (ohne das ganze Modul zu laden)
if ( ! function_exists( 'mxw_frage_persoenlich' ) && preg_match( '/^function mxw_frage_persoenlich\(.*?^}/ms', (string) file_get_contents( __DIR__ . '/../modules/68-wissen.php' ), $mm ) ) { eval( $mm[0] ); }
if ( ! function_exists( 'mxan_al_prompt' ) ) { function mxan_al_prompt( $w = 'Alma' ) { return 'DATENPAKET-DER-PERSON'; } }
function wp_upload_dir() { return array( 'basedir' => '/tmp/kup', 'baseurl' => 'https://matrixxer.com/wp-content/uploads' ); } function set_url_scheme( $u ) { return $u; } function media_handle_upload() { return 0; } function esc_url_raw( $s ) { return (string) $s; } function mxnl_zeichen() { return array( array( 'n' => 'Treppe', 'b' => '' ), array( 'n' => 'Wasser', 'b' => '' ) ); }
function delete_option( $k ) { unset( $GLOBALS['O'][ $k ] ); return true; }
function apply_filters( $n, $v = null ) { $a = func_get_args(); array_shift( $a ); foreach ( $GLOBALS['HOOK'][ $n ] ?? array() as $cb ) { $a[0] = call_user_func_array( $cb, $a ); } return $a[0]; }
require dirname( __DIR__ ) . '/modules/77c-klartraum-plus.php';

require dirname( __DIR__ ) . '/modules/77d-klartraum-kapitel.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
function wp_send_json_success( $d = null ) { $GLOBALS['JSON'] = array( 'success' => true, 'data' => $d ); throw new Exception( 'json' ); }
function wp_send_json_error( $d = null ) { $GLOBALS['JSON'] = array( 'success' => false, 'data' => $d ); throw new Exception( 'json' ); }
function ruf( $post ) { $_POST = $post + array( '_ajax_nonce' => 'n' ); $GLOBALS['JSON'] = null; try { call_user_func( $GLOBALS['HOOK']['wp_ajax_mxkt_kap'][0] ); } catch ( Exception $e ) { } return $GLOBALS['JSON']; }

$plan = mxkt_plan(); pruefe( isset( $plan['kapitel1'] ) && ! isset( $plan['diagnose'] ) && ! isset( $plan['grundlagen'] ), 'Plan hat Kapitel 1 statt Klasse 0 und 1' );
pruefe( array_merge( array_filter( array_keys( $plan['kapitel1']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l1_' ); } ), array_filter( array_keys( $plan['kapitel2']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l2_' ); } ), array_filter( array_keys( $plan['kapitel3']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l3_' ); } ), array_filter( array_keys( $plan['kapitel4']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l4_' ); } ), array_filter( array_keys( $plan['kapitel5']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l5_' ); } ), array_filter( array_keys( $plan['kapitel6']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l6_' ); } ), array_filter( array_keys( $plan['kapitel7']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l7_' ); } ), array_filter( array_keys( $plan['kapitel8']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l8_' ); } ), array_filter( array_keys( $plan['kapitel9']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l9_' ); } ), array_filter( array_keys( $plan['kapitel10']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l10_' ); } ), array_filter( array_keys( $plan['kapitel11']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l11_' ); } ) ) === mxkt_kap_ids(), 'Lektions-IDs stimmen' );
$erw = array( 'l1_1' => 7, 'l1_2' => 4, 'l1_3' => 7, 'l1_4' => 5, 'l1_5' => 5, 'l1_6' => 4, 'l1_7' => 8, 'l1_8' => 6, 'l1_9' => 4, 'l1_10' => 4, 'l1_11' => 4, 'l2_1' => 2, 'l2_2' => 5, 'l2_3' => 6, 'l2_8' => 6, 'l2_4' => 9, 'l2_5' => 6, 'l2_6' => 4, 'l2_7' => 3, 'l3_1' => 5, 'l3_2' => 4, 'l3_3' => 5, 'l3_4' => 6, 'l3_5' => 4, 'l3_6' => 4, 'l3_7' => 3, 'l3_8' => 3, 'l3_9' => 4, 'l3_10' => 4, 'l3_11' => 3, 'l3_12' => 3, 'l4_1' => 4, 'l4_2' => 4, 'l4_3' => 4, 'l4_4' => 4, 'l4_5' => 3, 'l4_6' => 4, 'l4_7' => 4, 'l4_8' => 4, 'l4_9' => 4, 'l4_10' => 4, 'l5_1' => 4, 'l5_2' => 4, 'l5_3' => 4, 'l5_4' => 4, 'l5_5' => 4, 'l5_6' => 4, 'l5_7' => 4, 'l5_8' => 4, 'l6_1' => 4, 'l6_2' => 4, 'l6_3' => 4, 'l6_4' => 4, 'l6_5' => 4, 'l7_1' => 4, 'l7_2' => 4, 'l7_3' => 4, 'l7_4' => 4, 'l7_5' => 4, 'l7_6' => 4, 'l7_7' => 4, 'l7_8' => 4, 'l7_9' => 4, 'l8_1' => 4, 'l8_2' => 4, 'l8_3' => 4, 'l8_4' => 4, 'l8_5' => 4, 'l8_6' => 4, 'l8_7' => 4, 'l8_8' => 4, 'l8_9' => 4, 'l9_1' => 4, 'l9_2' => 4, 'l9_3' => 4, 'l9_4' => 4, 'l9_5' => 4, 'l9_6' => 4, 'l9_7' => 4, 'l9_8' => 4, 'l9_9' => 4, 'l9_10' => 4, 'l9_11' => 4, 'l9_12' => 4, 'l9_13' => 4, 'l9_14' => 4, 'l9_15' => 3, 'l10_1' => 4, 'l10_2' => 4, 'l10_3' => 4, 'l10_4' => 4, 'l10_5' => 4, 'l10_6' => 4, 'l10_7' => 4, 'l10_8' => 4, 'l10_9' => 4, 'l10_10' => 4, 'l11_1' => 4, 'l11_2' => 4, 'l11_3' => 4, 'l11_4' => 4, 'l11_5' => 4 );
// Kapitel 3: alle 20 Checks stehen mit Titel in 3.3, die Folien-Begriffe stehen in den Lektionen
$t33 = file_get_contents( dirname( __DIR__ ) . '/data/klartraum-kap3/l3_3.txt' ); $it3 = mxkt_items();
foreach ( $it3 as $cid => $cx ) { if ( 'kapitel3' === $cx['modul'] && 'training' === $cx['typ'] && empty( $cx['eigen'] ) && 'check' === $cx['art'] && 'c0b' !== $cid ) { pruefe( false !== mb_stripos( $t33, '### ' . ( 'c9' === $cid ? 'Die kritische Frage nach Tholey' : $cx['titel'] ) ), 'Check ' . $cx['titel'] . ' steht in 3.3' ); } }
$alleK3 = ''; foreach ( array( 'l3_1', 'l3_2', 'l3_3', 'l3_4', 'l3_5', 'l3_6', 'l3_7', 'l3_8', 'l3_9', 'l3_10', 'l3_11', 'l3_12' ) as $lk ) { $alleK3 .= file_get_contents( dirname( __DIR__ ) . '/data/klartraum-kap3/' . $lk . '.txt' ) . "\n"; }
foreach ( array( 'Ego-Aktion', 'Ego-Rolle', 'Traumpersönlichkeitsaktion', 'Audielle Aktion', 'Zeitumgebung', 'Szenenveränderung', 'Objektveränderung', 'Objektplatzierung', 'Trübträumer', 'Enterprise', 'Märchenschloss', 'Zauberbohne', 'Hubschrauber', 'Kutte', 'Gaffen', 'Traumenergie', 'Fokusverschiebung', 'Fokusverlagerung', 'Schlittschuh', 'Simulationsübungen', 'Imaginationsübungen', 'Realitätstests', 'Kritisches Denken', 'Gaom Raom om. Bour bu mamapapa', 'Dynamite of the Dream State', 'Tholey', 'Mnemonic Induction', 'Wake Initiated' ) as $w ) { pruefe( false !== mb_stripos( $alleK3, $w ), 'Kapitel 3 enthält: ' . $w ); }
// Kapitel 3 öffnet nach Kapitel 2, Übungen blockieren die Lektionen nicht, Checks öffnen nach 3.3
$dn = array(); foreach ( array_merge( array_filter( array_keys( $plan['kapitel1']['items'] ), function ( $i ) { return 0 === strpos( $i, 'l1_' ); } ), array( 'g_p', 'l2_1', 'l2_2', 'l2_3', 'l2_8', 'l2_4', 'l2_5', 'l2_6', 'l2_7', 'e_p' ) ) as $x ) { $dn[ $x ] = array( 'ts' => time(), 'score' => null, 'res' => 'x' ); }
update_user_meta( get_current_user_id(), 'mxkl_prog', array( 'done' => $dn ) ); $ak = mxkt_aktuell(); pruefe( $ak && 'l3_6' === $ak['id'], 'Nach Kapitel 2 ist 3.1 dran, nicht eine Übung (' . ( $ak['id'] ?? '-' ) . ')' );
foreach ( array( 'l3_6', 'l3_1', 'l3_2', 'l3_3' ) as $x ) { $dn[ $x ] = array( 'ts' => time(), 'score' => null, 'res' => 'x' ); }
update_user_meta( get_current_user_id(), 'mxkl_prog', array( 'done' => $dn ) ); pruefe( mxkt_frei( 'c1' ) && mxkt_frei( 'c20' ) && mxkt_frei( 'c0b' ), 'Nach Stunde 3.3 sind alle Checks und die Traumprobe frei' );
pruefe( 'l3_4' === mxkt_aktuell()['id'], 'Nach 3.3 ist 3.4 dran' );
update_user_meta( get_current_user_id(), 'mxkl_prog', array() );
foreach ( $erw as $id => $nt ) {
	$d = mxkt_kap_lesen( $id ); pruefe( count( $d['teile'] ) === $nt, "$id hat $nt Teile (" . count( $d['teile'] ) . ')' );
	foreach ( $d['teile'] as $i => $t ) { pruefe( '' !== $t['frage'], "$id Teil $i hat Fragenrunde" ); pruefe( count( $t['abschnitte'] ) >= 1, "$id Teil $i hat Abschnitte" ); foreach ( $t['abschnitte'] as $a ) { pruefe( '' !== trim( $a['text'] ), "$id Teil $i: Abschnitt „{$a['h']}“ nicht leer" ); } }
	$roh = file_get_contents( mxkt_kap_dir( $id ) . $id . '.txt' ); pruefe( ! preg_match( '/ärztlich|Ärztin|zum Arzt|Arzt aufsuch|Untersuchung brauchst/iu', $roh ), "$id enthält keinen Arzt-Hinweis" );
}
pruefe( false !== strpos( mxkt_kap_minuten( 'l1_1' ), 'Minuten' ), 'Minutenangabe' );

// Ablauf von l2_1 (2 Teile), seit 1.951.0 ohne Fragenrunden: erst lesen, dann der Unterricht mit Luna
$GLOBALS['M']['mxkl_prog']['done'] = array(); $GLOBALS['M']['mxkl_kap'] = array(); $GLOBALS['M']['mxkl_chat'] = array(); $GLOBALS['M']['mxkl_unt'] = array();
$id = 'l2_1'; $GLOBALS['KI'] = null; $d = mxkt_kap_lesen( $id );
$h = mxkt_kap_html( $id ); pruefe( false !== strpos( $h, 'Los geht' ), 'Start zeigt „Los geht’s“' );
pruefe( false !== strpos( $h, 'data-p="lt"' ) && false !== strpos( $h, 'data-p="zus"' ) && false !== strpos( $h, 'data-p="ue"' ) && false === strpos( $h, 'data-p="tr"' ), 'Lektion: drei Kacheln Lehrtext, Zusammenfassung, Übungen' );
pruefe( false !== strpos( $h, 'id="mxu-p-lt">' ) && false !== strpos( $h, 'id="mxu-p-zus" hidden' ), 'Neue Lektion: nur der Lehrtext ist offen' );
$GLOBALS['MXT_ADMIN'] = false; $h = mxkt_kap_html( $id ); pruefe( false !== strpos( $h, 'Danach öffnet sich hier das Gespräch' ) && false === strpos( $h, 'Weiter: ' ), 'Nutzer: Unterricht erst nach dem Lesen, noch kein Weiter' ); unset( $GLOBALS['MXT_ADMIN'] );
$r = ruf( array( 'k' => $id, 'op' => 'frage', 'msg' => 'x' ) ); pruefe( ! $r['success'], 'Keine Fragenrunden mehr' );
$na = count( $d['teile'][0]['abschnitte'] );
$r = ruf( array( 'k' => $id, 'op' => 'weiter' ) ); pruefe( $r['success'], 'Weiter ok' ); foreach ( $d['teile'][0]['abschnitte'] as $a ) { pruefe( false !== strpos( $r['data']['html'], esc_html( $a['h'] ) ), 'Ein Klick bringt den ganzen Teil' ); }
pruefe( 1 === mxkt_kap_stand( $id )['t'] && 0 === mxkt_kap_stand( $id )['fr'], 'Nach dem letzten Abschnitt geht es ohne Fragenrunde zum nächsten Teil' );
pruefe( false === strpos( $r['data']['html'], 'Fragenrunde:' ), 'Keine Fragenrunde-Blase' );
pruefe( false !== strpos( $r['data']['html'], $d['teile'][0]['abschnitte'][ $na - 1 ]['h'] ), 'Fallback liefert festen Text (Überschrift)' );
$GLOBALS['MXT_ADMIN'] = false; $nach = mxkt_kap_nachlesen( $id, mxkt_kap_stand( $id ) ); pruefe( '' === $nach, 'Lehrtext nachlesen ist vor dem ersten Durchgang versteckt' ); unset( $GLOBALS['MXT_ADMIN'] );
$nach = mxkt_kap_nachlesen( $id, mxkt_kap_stand( $id ) ); $dl = end( $d['teile'] ); pruefe( false !== strpos( $nach, 'Admin' ) && false !== strpos( $nach, esc_html( $dl['abschnitte'][ count( $dl['abschnitte'] ) - 1 ]['h'] ) ) && false === strpos( $nach, 'Fragenrunde:' ), 'Admin liest den ganzen Lehrtext sofort, ohne Fragenrunden' );
foreach ( array( 'l11_5', 'l9_4', 'l2_8' ) as $ax ) { $GLOBALS['M']['mxkl_kap'] = $GLOBALS['M']['mxkl_kap'] ?? array(); $an = mxkt_kap_nachlesen( $ax, mxkt_kap_stand( $ax ) ); pruefe( '' !== $an && false !== strpos( $an, esc_html( mxkt_kap_lesen( $ax )['teile'][0]['titel'] ) ), "Admin: $ax ohne Durchgang lesbar" ); pruefe( '' !== mxkt_admin_lehrtext( $ax ), "Admin: Lehrtext auf der Startkarte von $ax" ); }
$GLOBALS['MXT_ADMIN'] = false; pruefe( '' === mxkt_admin_lehrtext( 'l11_5' ), 'Nutzer: kein Lehrtext auf der Startkarte' ); unset( $GLOBALS['MXT_ADMIN'] );
$lp = mxkt_lehrplan_tab_html(); pruefe( false !== strpos( $lp, 'k=l11_5' ), 'Admin: Lehrplan verlinkt die Lektionen' );
$GLOBALS['MXT_ADMIN'] = false; pruefe( false !== strpos( mxkt_lehrplan_tab_html(), 'k=l11_5' ), 'Nutzer: Lehrplan mit Links' ); unset( $GLOBALS['MXT_ADMIN'] );
pruefe( ! mxkt_kap_fertig( $id ), 'Noch nicht abgeschlossen' );
$d1 = count( $d['teile'][1]['abschnitte'] ); $r = ruf( array( 'k' => $id, 'op' => 'weiter' ) );
pruefe( ! mxkt_kap_fertig( $id ) && 2 === mxkt_kap_stand( $id )['t'] && false !== strpos( $r['data']['ui'], 'Lektion abschließen' ), 'Alles gelesen: Knopf zum Abschließen, ohne eigene Übungen' );
$r = ruf( array( 'k' => $id, 'op' => 'weiter' ) );
pruefe( $r['success'] && ! empty( $r['data']['ende'] ) && mxkt_kap_gesehen( $id ) && mxkt_kap_fertig( $id ) && false !== strpos( (string) $r['data']['go'], 'u=1' ), 'Gelesen: Lektion geschafft, der freiwillige Unterricht wird angeboten (seit 1.973.0)' );
$nach = mxkt_kap_nachlesen( $id, mxkt_kap_stand( $id ) ); pruefe( false !== strpos( $nach, esc_html( $d['teile'][0]['titel'] ) ) && false !== strpos( $nach, esc_html( $d['teile'][1]['titel'] ) ), 'Lehrtext nachlesen erscheint nach dem ersten Durchgang mit allen Teilen' );
pruefe( ! mxkt_ende_chat( mxkt_chat( $id ) ), 'Vor dem Unterricht noch kein Ende-Marker' );
$nach = mxkt_kap_nachlesen( $id, mxkt_kap_stand( $id ) ); pruefe( false !== strpos( $nach, esc_html( $d['teile'][1]['titel'] ) ), 'Nachlesen zeigt nach Abschluss alles' );
$r = ruf( array( 'k' => $id, 'op' => 'weiter' ) ); pruefe( $r['success'] && false !== strpos( (string) $r['data']['go'], 'u=1' ), 'Nach dem Lesen führt Weiter zum Unterricht' );
// Alter Stand mitten in einer Fragenrunde zählt als gelesen
update_user_meta( get_current_user_id(), 'mxkl_kap', array( 'l1_2' => array( 't' => 0, 'a' => 3, 'fr' => 1 ) ) ); $sn = mxkt_kap_norm( 'l1_2', mxkt_kap_stand( 'l1_2' ) ); pruefe( 1 === $sn['t'] && 0 === $sn['a'] && 0 === $sn['fr'], 'Alte Fragenrunde: weiter beim nächsten Teil' );
// Übungsanleitungen stehen unter „Übungen“, nicht im Vorlesen (nichts gelöscht)
pruefe( array( 0, 1, 2 ) === mxkt_kap_lese_idx( 'l1_1' ), 'l1_1: vorgelesen werden die Teile 1 bis 3' );
foreach ( mxkt_kap_ids() as $lx ) { pruefe( count( mxkt_kap_lese_idx( $lx ) ) >= 1, "$lx hat Teile zum Lesen" ); }
// seit 1.953.1: Übungstexte in voller Länge aus den Lehrtexten, nichts gekürzt
$uh = mxkt_unt_ue_html( 'l1_1' ); pruefe( false !== strpos( $uh, 'So geht die Probenacht' ) && false !== strpos( $uh, 'Häufige Fehler' ) && false !== strpos( $uh, 'Wie die vier Übungen zusammenwirken' ) && false === strpos( $uh, 'Mehr dazu aus der Lektion' ), 'Übungen: volle Anleitungen, nichts doppelt' );
foreach ( array( 'l1_1', 'l1_3' ) as $lx ) { $roh = ''; foreach ( mxkt_unt_fest( $lx )['ue'] as $x ) { $roh .= "\n" . $x['text']; }
	foreach ( mxkt_kap_lesen( $lx )['teile'] as $t ) { if ( ! mxkt_kap_uebteil( $t['titel'] ) ) { continue; } foreach ( $t['abschnitte'] as $a ) { foreach ( preg_split( '/\n{2,}/', $a['text'] ) as $pa ) { $pa = trim( str_replace( array( 'Im Reiter Heute findest du', 'Du findest sie im Reiter Heute.' ), array( 'Im Training findest du', 'Du findest sie im Training.' ), $pa ) ); if ( '' === $pa || 0 === strpos( $pa, 'Lerne, wie du' ) ) { continue; } pruefe( false !== strpos( $roh, $pa ), "$lx: Absatz vollständig im Übungstext: " . mb_substr( $pa, 0, 40 ) ); } } } }
pruefe( false === strpos( mxkt_unt_prompt( 'l1_1' ), '###' ), 'Prompt ohne Zwischenüberschriften' );
foreach ( array( 'l1_1', 'l1_3', 'l1_2' ) as $lx ) { pruefe( false !== strpos( mxkt_unt_prompt( $lx ), 'ÄNGSTE UND SORGEN' ) && false !== strpos( mxkt_unt_prompt( $lx ), 'nie mit einer Beruhigung ab' ), "$lx: Luna geht auf Ängste ein" ); }
// Helle Lesekarten: jede Schrift mit Farbe direkt am Element
$hl = mxkt_hell( '<p>A</p><h5>B</h5><span class="mxu-ar mxu-ar-immer">I</span><button type="button" class="mxkt-zuk">Z</button><a class="mxkt-eus" href="#">S</a>' );
pruefe( 0 === strpos( $hl, '<div class="mxu-hell" style="background:#f3ead6!important' ) && false !== strpos( $hl, '<p style="color:#2a2140!important' ) && false !== strpos( $hl, '<h5 style="color:#3b2a6a!important' ) && false !== strpos( $hl, '<span class="mxu-ar mxu-ar-immer" style="color:#ffffff!important' ) && false !== strpos( $hl, 'class="mxkt-zuk" style="display:inline-block;background:#d9b95f!important' ), 'Helle Lesekarte: Farben direkt am Element' );

pruefe( false === strpos( mxkt_kap_lehrtext( 'l1_1', array( 't' => 9, 'a' => 0, 'fr' => 0 ) ), 'Teil 4: Übung Stilles Aufwachen' ), 'Lehrtext ohne Übungsteile' );
// Feste Texte und Einordnung (Kapitel 1)
$f11 = mxkt_unt_fest( 'l1_1' ); pruefe( '' !== $f11['zus'] && 7 === count( $f11['ue'] ) && 'immer' === $f11['ue']['e1']['art'], 'Kapitel 1: feste Zusammenfassung und Übungen mit Einordnung' );
foreach ( mxkt_kap_ids() as $lx ) { if ( 0 !== strpos( $lx, 'l1_' ) ) { continue; } $fx = mxkt_unt_fest( $lx ); pruefe( '' !== $fx['zus'], "$lx hat eine feste Zusammenfassung" ); foreach ( mxkt_ue_der_lektion( $lx ) as $ux ) { pruefe( isset( $fx['ue'][ $ux ] ), "$lx: Übung $ux ist eingeordnet" ); } foreach ( array_keys( $fx['ue'] ) as $ux ) { pruefe( in_array( $ux, mxkt_ue_der_lektion( $lx ), true ), "$lx: $ux gehört zur Lektion" ); }
	$roh = file_get_contents( dirname( __DIR__ ) . '/data/klartraum-unterricht/' . $lx . '.txt' ); pruefe( ! preg_match( '/ärztlich|Arzt|nicht belegt|Hypothese|Teilnehmer beschreiben|viele berichten|Matrixxer-Lehre|unsere Lehre|Jonathan/iu', $roh ), "$lx: feste Texte im Kursstil" ); }
pruefe( 'abend' === mxkt_zeit( 'w1', mxkt_items()['w1'] ), 'Abendatem steht abends' );
pruefe( false !== strpos( mxkt_kap_zus_inhalt( 'l1_1' ), 'mxkap-zfest' ), 'Zusammenfassung: fester Text' );
// Der Unterricht nach der Lektion
if ( ! function_exists( 'mxp_hat_zugang' ) ) { function mxp_hat_zugang( $b ) { return true; } } // Kurs gekauft, aber kein Admin
function ruf_u( $post ) { $_POST = $post + array( '_ajax_nonce' => 'n' ); $GLOBALS['JSON'] = null; try { call_user_func( $GLOBALS['HOOK']['wp_ajax_mxkt_unt'][0] ); } catch ( Exception $e ) { } return $GLOBALS['JSON']; }
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['M']['mxkl_unt'] = array();
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'start' ) ); pruefe( ! $r['success'], 'Unterricht erst nach dem Lesen' );
mxkt_kap_gesehen_set( 'l1_1' ); $h = mxkt_kap_html( 'l1_1' );
pruefe( false !== strpos( $h, 'Lektion gelesen · Unterricht mit Luna freiwillig' ) && false === strpos( $h, '1 · Das Wichtigste der Lektion' ) && false !== strpos( $h, 'id="mxfr-q"' ) && false !== strpos( $h, 'Unterricht beginnen' ) && false === strpos( $h, 'Nein, danke' ) && false !== strpos( $h, 'In dieser Lektion hast du gesehen' ), 'Gelesen: Unterricht freiwillig, direkt das Gespräch, dazu Luna fragen' );
pruefe( false !== strpos( $h, 'mxu-ar-immer' ) && false !== strpos( $h, 'Weiter: ' ) && false !== strpos( $h, 'id="mxu-p-lt" hidden' ) && false !== strpos( $h, 'id="mxlu" open' ) && false !== strpos( $h, 'id="mxfr-q"' ) && false !== strpos( $h, 'id="mxu-ui"' ), 'Vor dem Unterricht: Einordnung, Unterricht offen, Weiter schon möglich (seit 1.981.0 zählt jede gelesene Lektion)' );
$GLOBALS['KI'] = array( true, 'Wie wachst du morgens meistens auf?' ); $GLOBALS['SYS'] = null;
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'start' ) ); pruefe( $r['success'] && false !== strpos( $r['data']['html'], 'Wie wachst du' ) && false !== strpos( $r['data']['ui'], 'Unterricht beenden' ), 'Unterricht beginnt mit Lunas Frage' );
pruefe( false === strpos( (string) $GLOBALS['SYS'], 'DATENPAKET-DER-PERSON' ) && false !== strpos( (string) $GLOBALS['SYS'], 'e2p |' ), 'Unterricht: kleines Paket mit den Übungen' );
$GLOBALS['KI'] = array( true, "Dann passt die dritte Einschlafhilfe gut.\n[[EMPF: k0b, zzz]]\n[[ENDE]]" );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'antwort', 'msg' => 'Mit dem Wecker, ziemlich müde.' ) );
$uu = mxkt_unt( 'l1_1' ); pruefe( $r['success'] && array( 'k0b' ) === $uu['empf'] && $uu['ende'] > 0 && false === strpos( $r['data']['html'], '[[' ) && false !== strpos( (string) $r['data']['reload'], 'u=1' ), 'Empfehlung gespeichert, Unterricht beendet' );
pruefe( mxkt_kap_fertig( 'l1_1' ) && mxkt_ende_chat( mxkt_chat( 'l1_1' ) ) && false !== strpos( mxkt_kap_html( 'l1_1' ), 'Weiter: ' ), 'Nach dem Unterricht ist die Lektion abgeschlossen, Weiter erscheint' );
$h = mxkt_kap_html( 'l1_1' ); pruefe( false !== strpos( $h, 'Unterricht nachlesen' ) && false !== strpos( $h, '⭐ Empfohlen' ) && false !== strpos( $h, '⭐ Von Luna empfohlen' ), 'Nach dem Ende: Unterricht nachlesen und Stern an der Übung' );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'antwort', 'msg' => 'x' ) ); pruefe( ! $r['success'], 'Beendeter Unterricht nimmt keine Antwort mehr' );
$GLOBALS['M']['mxkl_unt'] = array(); $pg = mxkt_prog(); unset( $pg['done']['l1_1'] ); mxkt_prog_save( $pg ); $GLOBALS['KI'] = array( false, 'Die KI ist gerade nicht erreichbar.' );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'start' ) ); pruefe( ! $r['success'] && mxkt_unt( 'l1_1' )['start'] > 0, 'KI-Störung beim Start: Fehler, Versuch bleibt möglich' );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'start' ) ); pruefe( ! $r['success'] && false === strpos( (string) $r['data'], 'läuft schon' ), 'Start lässt sich wiederholen' );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'ende' ) ); pruefe( $r['success'] && mxkt_kap_fertig( 'l1_1' ), 'Beenden klappt auch bei KI-Störung, die Lektion ist abgeschlossen' );
unset( $GLOBALS['MXT_ADMIN'] ); $GLOBALS['M']['mxkl_unt'] = array(); $pg = mxkt_prog(); unset( $pg['done']['l1_1'] ); mxkt_prog_save( $pg ); $GLOBALS['KI'] = null;
pruefe( false !== strpos( mxkt_kap_html( 'l1_2' ), 'Admin-Vorschau' ), 'Admin sieht den Unterricht schon vor dem Lesen' );
// Seit 1.952.0: Einführungsgespräch in 1.1, keine Auswahl ankündigen, wo alles „Immer“ ist, Zähler Kapitel und Lektion
pruefe( 'start' === mxkt_unt_modus( 'l1_1' ) && 'wahl' === mxkt_unt_modus( 'l1_3' ) && 'immer' === mxkt_unt_modus( 'l1_7' ) && 'immer' === mxkt_unt_modus( 'l1_2' ) && 'ohne' === mxkt_unt_modus( 'l1_4' ), 'Art des Unterrichts je Lektion' );
$u0 = array( 'm' => array(), 'empf' => array(), 'start' => 0, 'ende' => 0, 'aus' => 0 );
pruefe( false !== strpos( mxkt_unt_ui( 'l1_1', $u0 ), 'Startbild' ) && false === strpos( mxkt_unt_ui( 'l1_1', $u0 ), 'am besten zu dir passen' ), '1.1: Einführungsgespräch statt Auswahl' );
pruefe( false === strpos( mxkt_unt_ui( 'l1_7', $u0 ), 'am besten zu dir passen' ) && false !== strpos( mxkt_unt_ui( 'l1_7', $u0 ), 'gehören fest dazu' ), 'Nur Immer-Übungen: keine Auswahl angekündigt' );
pruefe( false !== strpos( mxkt_unt_ui( 'l1_3', $u0 ), 'am besten zu dir passen' ), 'Übungen zum Testen: Empfehlung angekündigt' );
$GLOBALS['M']['mxkl_ged'] = ''; pruefe( false === strpos( mxkt_unt_prompt( 'l1_7' ), '[[EMPF' ) && false !== strpos( mxkt_unt_prompt( 'l1_3' ), '[[EMPF' ) && false !== strpos( mxkt_unt_prompt( 'l1_1' ), '[[BILD]]' ), 'Prompt passt zur Art' );
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['M']['mxkl_unt'] = array(); mxkt_kap_gesehen_set( 'l1_1' );
$GLOBALS['KI'] = array( true, 'Schön, dass du da bist. Erinnerst du deine Träume?' ); $r = ruf_u( array( 'k' => 'l1_1', 'op' => 'start' ) );
$GLOBALS['KI'] = array( true, "Danke dir. Fang mit dem stillen Aufwachen an.\n[[BILD]]\n- Ziel: erster Klartraum, Wichtigkeit 9, Zuversicht 6\n- Bremst: wenig Zeit\n[[/BILD]]\n[[ENDE]]" );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'antwort', 'msg' => 'Kaum.' ) );
pruefe( $r['success'] && false !== strpos( mxkt_startbild(), 'Wichtigkeit 9' ) && false === strpos( $r['data']['html'], '[[' ) && false !== strpos( $r['data']['html'], 'Mein Startbild' ) && mxkt_kap_fertig( 'l1_1' ), 'Einführungsgespräch: Startbild gespeichert und gezeigt' );
pruefe( false !== strpos( mxkt_kap_html( 'l1_1' ), 'Mein Startbild' ) && false !== strpos( mxkt_unt_prompt( 'l1_3' ), 'Wichtigkeit 9' ), 'Startbild in 1.1 sichtbar und in späteren Stunden bei Luna' );
$uh = mxkt_kap_html( 'l1_1' ); pruefe( 0 === substr_count( $uh, 'class="mxu-uh"' ) && 0 === substr_count( $uh, 'data-uc="auf"' ) && 7 === substr_count( $uh, 'data-uc="zeig"' ) && false === strpos( mxkt_ue_wahl_html( 'l1_1' ), '<a href' ), 'Übungstexte im Chat der Karte und direkt in der Übungsliste, ohne Seitenwechsel' );
// Seit 1.954.3: in der ersten Lektion gibt es keinen Einzelunterricht, das Einführungsgespräch geht am Ende die Übungen durch
$uh = mxkt_kap_html( 'l1_1' ); pruefe( false === strpos( $uh, '4 · Einzelunterricht (freiwillig)' ) && false === strpos( $uh, 'data-uop="frei"' ) && false !== strpos( $uh, 'Weiter: ' ), 'Lektion 1.1: kein Einzelunterricht, Weiter da' );
$r = ruf_u( array( 'k' => 'l1_1', 'op' => 'frei', 'msg' => 'Hallo' ) ); pruefe( ! $r['success'], 'Lektion 1.1: Einzelunterricht abgelehnt' );
pruefe( false !== strpos( mxkt_unt_ablauf( 'l1_1' ), 'noch einmal mit ihr durch' ) && false !== strpos( mxkt_unt_ablauf( 'l1_1' ), 'ob sie noch Fragen zu den Übungen hat' ), 'Einführungsgespräch: Übungen am Ende noch einmal durchgehen, dann Startbild' );
// Seit 1.953.0: freiwilliger Einzelunterricht nach dem Unterricht (ab der zweiten Lektion), mit dem Datenpaket der Person; Weiter hängt nicht daran
mxkt_kap_gesehen_set( 'l1_3' ); $u3 = mxkt_unt( 'l1_3' ); $u3['start'] = time(); $u3['ende'] = time(); mxkt_unt_save( 'l1_3', $u3 ); $pg = mxkt_prog(); $pg['done']['l1_3'] = array( 'ts' => time(), 'score' => null, 'res' => '' ); mxkt_prog_save( $pg );
$uh = mxkt_kap_html( 'l1_3' ); pruefe( false === strpos( $uh, '4 · Einzelunterricht (freiwillig)' ) && false === strpos( $uh, 'data-uop="frei"' ) && false !== strpos( $uh, 'id="mxpl-wahl"' ) && 2 === substr_count( $uh, '>Weiter: ' ), 'Nach dem Unterricht: Übungen statt Einzelunterricht, Weiter da' );
$GLOBALS['KI'] = array( true, 'Wie schön, erzähl mir mehr davon. [[X]]' ); $GLOBALS['SYS'] = null;
$r = ruf_u( array( 'k' => 'l1_3', 'op' => 'frei', 'msg' => 'Ich hatte heute Nacht einen seltsamen Traum.' ) );
pruefe( $r['success'] && false !== strpos( $r['data']['html'], 'erzähl mir mehr' ) && false === strpos( $r['data']['html'], '[[' ) && 2 === count( mxkt_unt( 'l1_3' )['f'] ) && false !== strpos( json_encode( $GLOBALS['SYS'] ), 'DATENPAKET-DER-PERSON' ), 'Früherer Einzelunterricht: Antwort mit Traumtagebuch und Co. (Server bleibt)' );
$sj = json_encode( $GLOBALS['SYS'], JSON_UNESCAPED_UNICODE ); pruefe( false !== strpos( $sj, 'DU FÜHRST DAS GESPRÄCH' ) && false !== strpos( $sj, 'keine feste Länge' ) && false !== strpos( $sj, 'DAS KOMMT SPÄTER IM KURS' ) && false !== strpos( $sj, mxkt_items()['l1_4']['titel'] ) && false !== strpos( $sj, 'ÄNGSTE UND SORGEN' ), 'Einzelunterricht: ohne feste Länge, Luna führt und verweist auf später' );
$r = ruf_u( array( 'k' => 'l1_3', 'op' => 'frei_ende' ) ); pruefe( $r['success'] && 2 === (int) mxkt_unt( 'l1_3' )['fm'], 'Einzelunterricht beenden: Gedächtnis nachgezogen' );
// Seit 1.954.0: Luna hält eine persönliche Technik als Zusatzübung fest (nur nach Zustimmung, über die Zeile [[UEBUNG: …]])
$GLOBALS['KI'] = array( true, "Gern, das halte ich fest.\n[[UEBUNG: Abends klar erinnern | Jeden Abend vor dem Einschlafen sagst du dir den Satz in Ruhe. Achte darauf, ihn ohne Druck zu denken. | 5 | halten | weil es dir hilft, ruhig zu bleiben | abends]]" );
$r = ruf_u( array( 'k' => 'l1_3', 'op' => 'frei', 'msg' => 'Ja, halte das bitte fest.' ) ); $zs = mxkt_sonder_ids( 'l1_3' ); $zx = $zs ? mxkt_items()[ $zs[0] ] : array();
pruefe( $r['success'] && false === strpos( $r['data']['html'], '[[' ) && false !== strpos( $r['data']['html'], 'Neue Zusatzübung für dich: Abends klar erinnern' ) && 1 === count( $zs ) && 'abend' === mxkt_zeit( $zs[0], $zx ) && ! empty( $zx['frei'] ) && in_array( $zs[0], (array) mxkt_prog()['aktiv'], true ) && isset( mxkt_aktive()[ $zs[0] ] ), 'Zusatzübung: festgehalten, abends, läuft sofort im Training' );
$ak = mxkt_aktuell(); pruefe( ! $ak || $ak['id'] !== $zs[0], 'Zusatzübung hält keine Lektion auf' );
$r = ruf_u( array( 'k' => 'l1_3', 'op' => 'frei', 'msg' => 'Danke.' ) ); pruefe( 1 === count( mxkt_sonder_ids( 'l1_3' ) ), 'Zusatzübung nicht doppelt' );
$uh = mxkt_ue_wahl_html( 'l1_3' ); $zh = mxkt_zusatz_html(); pruefe( false !== strpos( $zh, '>Öffnen ›</a>' ) && false !== strpos( $zh, '<b style="display:block;font-size:1rem;color:#1b1530!important' ), 'Zusatzübungen: dunkle Schrift und Knopf Öffnen' ); pruefe( false !== strpos( $uh, 'Deine Zusatzübungen mit' ) && false !== strpos( $uh, 'Abends klar erinnern' ) && false !== strpos( $zh, 'Abends klar erinnern' ) && false !== strpos( $zh, 'Aus der Lektion' ), 'Zusatzübung: in der Lektion unter Übungen und im Reiter Übungen' );
pruefe( false !== strpos( mxkt_unt_prompt( 'l1_1' ), 'ZUSATZÜBUNGEN' ) && false !== strpos( mxkt_unt_prompt( 'l1_1' ), 'Soll ich das als Zusatzübung für dich festhalten?' ), 'Unterricht: Luna fragt vor dem Festhalten' );
$pg = mxkt_prog(); $pg['extra'] = array(); $pg['aktiv'] = array(); mxkt_prog_save( $pg ); $GLOBALS['KI'] = null;
$hk = mxkt_kap_html( 'l1_1' ); pruefe( false === strpos( $hk, 'class="mxk-card mxu-t' ) && false !== strpos( $hk, 'class="mxu-tt" style="color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;' ), 'Kacheln: weiße Schrift direkt am Element' );
$sh = mxkt_stufe_html( mxkt_items()['l1_3'] + array( 'id' => 'l1_3' ) ); pruefe( false !== strpos( $sh, 'Kapitel' ) && false !== strpos( $sh, '1 von 11' ) && false === strpos( $sh, 'Schritt im Modul' ) && false === strpos( $sh, 'Lehrplan' ), 'Zähler: Kapitel und Lektion statt Schritt im Modul und Lehrplan' );
unset( $GLOBALS['MXT_ADMIN'] ); $GLOBALS['M']['mxkl_unt'] = array(); $pg = mxkt_prog(); unset( $pg['done']['l1_1'] ); mxkt_prog_save( $pg ); $GLOBALS['KI'] = null;

// Vortrag ohne KI: fester Lehrtext, am Teilanfang mit festem Einstiegssatz, keine KI-Kosten
$GLOBALS['M']['mxkl_kap'] = array(); $GLOBALS['M']['mxkl_prog']['done'] = array();
$ab = $d['teile'][0]['abschnitte'][0]['text']; $ab2 = $d['teile'][0]['abschnitte'][1]['text'] ?? '';
$GLOBALS['KI'] = array( true, 'KI darf hier nicht gefragt werden.' );
list( $t, $ok ) = mxkt_kap_vortrag( $id, 0, 0 ); pruefe( ! $ok && false !== strpos( $t, $ab ) && false === strpos( $t, 'KI darf' ), 'Vortrag: Lehrtext unverändert, ohne KI' );
pruefe( 0 === strpos( $t, mxkt_kap_einstieg( 0 ) ), 'Vortrag: fester Einstiegssatz am Teilanfang' );
if ( '' !== $ab2 ) { list( $t2 ) = mxkt_kap_vortrag( $id, 0, 1 ); pruefe( $t2 === $ab2, 'Vortrag: weitere Abschnitte exakt der Lehrtext' ); }
// Seit 1.936.0: das große Datenpaket der Person geht in der Fragenrunde nur bei persönlichen Fragen mit
$GLOBALS['KI'] = array( true, 'Antwort.' ); $GLOBALS['SYS'] = null;
mxkt_kap_antwort( $id, 0, 'Wie mache ich einen Reality Check?' ); pruefe( false === strpos( json_encode( $GLOBALS['SYS'] ), 'DATENPAKET-DER-PERSON' ), 'Allgemeine Frage: ohne Datenpaket der Person' );
$GLOBALS['SYS'] = null; mxkt_kap_antwort( $id, 0, 'Bei mir klappt das nie, ich wache immer auf' ); pruefe( false !== strpos( json_encode( $GLOBALS['SYS'] ), 'DATENPAKET-DER-PERSON' ), 'Persönliche Frage: mit Datenpaket der Person' );
$GLOBALS['KI'] = array( true, 'Das ist eine Antwort.' ); $r = mxkt_kap_antwort( $id, 0, 'Frage?' ); pruefe( $r[0] && 'Das ist eine Antwort.' === $r[1], 'Freie Antwort in der Fragenrunde' );

// Seit 1.945.0: begonnener Stand in „Erinnerung steigern“ zieht in die neue Lektion um
update_user_meta( get_current_user_id(), 'mxkl_kap', array( 'l2_3' => array( 't' => 8, 'a' => 2, 'fr' => 0 ) ) ); $s3 = mxkt_kap_stand( 'l2_3' ); $s8 = mxkt_kap_stand( 'l2_8' );
pruefe( 5 === $s3['t'] && 1 === $s3['fr'] && 2 === $s8['t'] && 2 === $s8['a'], 'Begonnener Stand in Teil 9 zieht nach l2_8 Teil 3 um' );
update_user_meta( get_current_user_id(), 'mxkl_kap', array() ); 
// Seit 1.946.1: Reiter „Nachlesen“ zeigt bei Kapitel-Lektionen den Lehrtext statt nur Beginn und Ende
$GLOBALS['MXT_ADMIN'] = false;
$d13 = mxkt_kap_lesen( 'l1_3' ); $pg = mxkt_prog(); $pg['done']['l1_3'] = array( 'ts' => time(), 'score' => null, 'res' => '' ); mxkt_prog_save( $pg );
mxkt_chat_save( 'l1_3', array( array( 'r' => 's', 't' => 'Lektion begonnen', 'ts' => time() ), array( 'r' => 's', 't' => '✔ Die Stunde ist beendet.', 'ts' => time() ) ) );
mxkt_kap_qa_add( 'l1_3', 0, 'Testfrage zum Schlaf', 'Testantwort von Luna' );
if ( ! function_exists( 'mxtf_leiste' ) ) { function mxtf_leiste( $k, $pan ) { return implode( '', $pan ); } }
$kh = mxkt_kacheln( '' );
pruefe( false !== strpos( $kh, esc_html( $d13['teile'][0]['abschnitte'][0]['h'] ) ), 'Nachlesen: erster Abschnitt von l1_3 steht drin' );
pruefe( false !== strpos( $kh, esc_html( end( $d13['teile'] )['titel'] ) ), 'Nachlesen: letzter Teil von l1_3 steht drin' );
pruefe( false !== strpos( $kh, 'Testfrage zum Schlaf' ) && false !== strpos( $kh, 'Testantwort von Luna' ), 'Nachlesen: eigene Fragen und Antworten stehen drin' );
unset( $GLOBALS['MXT_ADMIN'] );
// Seit 1.947.0: Zusammenfassungen (je Teil die Kernaussage) und die Seiten Lehrtexte und Zusammenfassungen
$ohne = array(); foreach ( mxkt_items() as $zid => $zit ) { if ( 'lektion' !== $zit['typ'] || ! mxkt_kap_ist( $zid ) ) { continue; } foreach ( mxkt_kap_kern( $zid ) as $zx ) { if ( '' === $zx['kern'] ) { $ohne[] = $zid . ' ' . $zx['titel']; } } }
pruefe( ! $ohne, 'Jeder Teil hat eine Kernaussage für die Zusammenfassung' . ( $ohne ? ': ' . implode( ', ', array_slice( $ohne, 0, 8 ) ) : '' ) );
$za = mxkt_lehrtexte_tab_html( 'zus' ); $kern115 = mxkt_kap_kern( 'l11_5' );
pruefe( false !== strpos( $za, esc_html( $kern115[0]['kern'] ) ), 'Admin: Zusammenfassungen zeigen auch l11_5' );
$la = mxkt_lehrtexte_tab_html( 'lt' ); pruefe( false !== strpos( $la, 'data-k="l11_5"' ) && false !== strpos( $la, 'mxkt_nl' ), 'Admin: Lehrtexte laden l11_5 beim Aufklappen' );
$GLOBALS['MXT_ADMIN'] = false;
$zu = mxkt_lehrtexte_tab_html( 'zus' ); pruefe( false === strpos( $zu, esc_html( $kern115[0]['kern'] ) ) && false !== strpos( $zu, '🔒 Die Zusammenfassung' ), 'Nutzer: Zusammenfassung von l11_5 erst nach Abschluss' );
$k13 = mxkt_kap_kern( 'l1_3' ); pruefe( false !== strpos( $zu, esc_html( $k13[0]['kern'] ) ), 'Nutzer: Zusammenfassung der abgeschlossenen Lektion l1_3 steht da' );
$lu = mxkt_lehrtexte_tab_html( 'lt' ); pruefe( false === strpos( $lu, 'data-k="l11_5"' ) && false !== strpos( $lu, 'data-k="l1_3"' ), 'Nutzer: Lehrtext nur für vorgetragene Lektionen' );
pruefe( false !== strpos( $kh, 'Das Wichtigste' ), 'Nachlesen: Zusammenfassung bei abgeschlossener Lektion' );
unset( $GLOBALS['MXT_ADMIN'] );
// Seit 1.947.3: keine doppelte Teil-Überschrift, Zuklappen-Knopf
$GLOBALS['MXT_ADMIN'] = true; $lt13 = mxkt_kap_lehrtext( 'l1_3', mxkt_kap_stand( 'l1_3' ) ); unset( $GLOBALS['MXT_ADMIN'] );
pruefe( 1 === substr_count( $lt13, 'Beobachte es selbst' ), 'Lehrtext: Teil „Beobachte es selbst“ steht nur einmal' );
pruefe( false !== strpos( mxkt_lehrtexte_tab_html( 'zus' ), 'mxkt-zuk' ) && false !== strpos( mxkt_lehrtexte_tab_html( 'lt' ), 'window.mxktZuk' ), 'Zuklappen-Knopf in Lehrtexten und Zusammenfassungen' );
pruefe( false !== strpos( mxkt_lehrtexte_tab_html( 'lt' ), 'Zusammenfassung der Lektion' ), 'Lehrtexte: Knopf für die Zusammenfassung über Zuklappen' );
// Seit 1.948.0: Notizen „Verbesserung vorschlagen“ (nur Admin)
update_option( 'mxkt_vorschlaege', array( array( 'id' => 'a1', 'k' => 'l1_3', 't' => 1, 'text' => 'Testnotiz Schlafphasen', 'ts' => time(), 'done' => 0 ), array( 'id' => 'a2', 'k' => 'l2_2', 't' => -1, 'text' => 'Erledigte Notiz', 'ts' => time(), 'done' => time() ) ) );
$vl = mxkt_lehrtexte_tab_html( 'lt' );
pruefe( false !== strpos( $vl, 'Deine offenen Notizen (1)' ) && false !== strpos( $vl, 'Testnotiz Schlafphasen' ) && false === strpos( $vl, 'Erledigte Notiz' ), 'Notizen: Sammelliste zeigt nur offene' );
pruefe( false !== strpos( mxkt_vs_text(), '[l1_3]' ) && false !== strpos( mxkt_vs_text(), 'Teil 2' ), 'Notizen: Kopiertext nennt Lektion und Teil' );
pruefe( substr_count( $vl, 'class="mxvs-d"' ) === substr_count( $vl, 'data-k="' ) - 0 || substr_count( $vl, 'class="mxvs-d"' ) >= 102, 'Notizen: Feld unter jedem Lehrtext' );
$GLOBALS['MXT_ADMIN'] = false; $vu = mxkt_lehrtexte_tab_html( 'lt' ); pruefe( false === strpos( $vu, 'class="mxvs-d"' ) && false === strpos( $vu, 'mxvs-top' ), 'Notizen: Nutzer sehen kein Notizfeld' ); unset( $GLOBALS['MXT_ADMIN'] );
update_option( 'mxkt_vorschlaege', array() );
// Seit 1.950.0: Übungen kompakt, nummeriert unter ihrer Lektion, Menü markiert die offene Übung
$GLOBALS['MXT_ADMIN'] = true; $_GET = array(); $ue = mxkt_uebungen_nach_kapitel_html();
pruefe( substr_count( $ue, 'class="mxue-lk"' ) >= 40 && false === strpos( $ue, 'Weitere Übungen des Kapitels' ), 'Übungen: jede Übung steht unter ihrer Lektion' );
foreach ( array( 'Morgens', 'Tagsüber', 'Abends', 'Nachts' ) as $b ) { pruefe( false !== strpos( $ue, 'title="' . $b . '"' ), 'Übungen: Tageszeit ' . $b ); }
pruefe( false !== strpos( $ue, 'Übung 2: Stilles Aufwachen' ) && false !== strpos( $ue, 'T = Tage' ), 'Übungen: nummeriert mit Legende' );
pruefe( mxkt_ue_kap( 'e19' ) === mxkt_items()[ mxkt_ue_lek( 'e19' ) ]['modul'], 'Übungen: Kapitel ist das der Lektion' );
pruefe( 0 === strpos( mxkt_ue_kopf( 'w1' ), 'Kapitel 1 · Lektion 1.3 · Übung 1 · ' ), 'Übungen: Kopf Kapitel, Lektion, Übung' );
$zsx = mxkt_kern_zusatz_seite( 'zusatz' ); pruefe( 2 === substr_count( $zsx, '<button type="button" class="mxue-kb' ) && false !== strpos( $zsx, 'id="mxue-p-kap">' ) && false !== strpos( $zsx, 'id="mxue-p-z" hidden' ) && false !== strpos( $zsx, '.mxue-g{align-items:stretch}' ), 'Übungen: zwei gleich große Kacheln, Kapitel offen, Inhalt in voller Breite darunter' );
$_GET['z'] = 1; $zsx = mxkt_kern_zusatz_seite( 'zusatz' ); unset( $_GET['z'] ); pruefe( false !== strpos( $zsx, 'id="mxue-p-z">' ) && false !== strpos( $zsx, 'id="mxue-p-kap" hidden' ), 'Übungen: Zusatzübungen per Link offen' );
$_GET = array( 'k' => 'zusatz', 'u' => 'w1' ); $mn = mxkt_l_gespraeche( 'zusatz' );
pruefe( false !== strpos( $mn, 'mxlu-ue' ) && false !== strpos( $mn, mxkt_ue_name( 'w1' ) ), 'Menü: offene Übung steht unter ihrer Lektion' );
$mm = mxkt_l_mobil(); pruefe( false !== strpos( $mm, 'mxlm-ue' ), 'Menü Handy: offene Übung steht unter ihrer Lektion' );
$sk = mxkt_start_karte( mxkt_items()['w1'], 'w1' ); pruefe( false !== strpos( $sk, 'Übung starten' ) && false === strpos( $sk, 'Kapitel 1 · Lektion 1.3' ), 'Übungsstart: ein Knopf, Kopf nicht doppelt' );
pruefe( false !== strpos( mxkt_stufe_html( mxkt_items()['w1'] ), 'Kapitel 1 · Lektion 1.3' ), 'Übungsstart: Kopf oben' );
pruefe( false !== strpos( $mn, 'k=zusatz"' ) && false !== strpos( $mn, '>Übungen<' ) && false !== strpos( mxkt_l_mobil(), 'k=zusatz"' ), 'Menü: Eintrag Übungen wieder da (seit 1.954.0, mit den Zusatzübungen mit Luna)' );
pruefe( substr_count( $mn, 'mxlu-ue' ) === count( mxkt_ue_der_lektion( 'l1_3' ) ) && false !== strpos( $mn, 'mxlu-ue mxlu-an' ), 'Menü: alle Übungen der Lektion, die offene markiert' );
$_GET = array( 'k' => 'l1_1' ); pruefe( substr_count( mxkt_l_gespraeche( 'l1_1' ), 'mxlu-ue' ) === count( mxkt_ue_der_lektion( 'l1_1' ) ), 'Menü: offene Lektion zeigt ihre Übungen' );
$ek = mxkt_ende_karte( mxkt_items()['l1_1'], 'l1_1' ); pruefe( false !== strpos( $ek, 'Übungen (' ) && false !== strpos( $ek, '>Training</button>' ) && false !== strpos( $ek, '▶ Übung starten' ), 'Lektionsende: Knöpfe Übungen und Training' );
pruefe( false !== strpos( mxkt_system_roh( 'w1' ), 'ÜBUNG: In diesem Gespräch geht es nur um diese eine Übung' ), 'Übungsgespräch: kein persönlicher Rückblick' );
$_GET = array(); $lp = mxkt_lehrplan_tab_html(); pruefe( false !== strpos( $lp, 'mxlt-uel' ) && false !== strpos( $lp, 'Übung 1:' ), 'Lehrplan: Übungen nummeriert unter der Lektion' );
// Seit 1.949.3: Zweitknöpfe auf hellen Karten gut lesbar
pruefe( false !== strpos( mxkt_baukasten_css(), ':is(.mxkt-sk,.mxkt-ende,.mxue,.mxlt,.mxkt-zusd,.mxkt-nll) .mxk-btn.mxk-btn2{background:#fff8e6!important;color:#3a2a08!important' ), 'Lesbarkeit: Zweitknopf auf heller Karte dunkel' );
// Seit 1.950.2: kurze Übungsnamen im Menü
pruefe( 'Übung 7: Binaurale Beats' === mxkt_ue_menuname( 'k0b' ) && 'Übung 4: Achtsamkeit' === mxkt_ue_menuname( 'c0a' ), 'Menü: kurze Übungsnamen' );
$lang = 0; foreach ( mxkt_items() as $id => $x ) { if ( 'training' === $x['typ'] && empty( $x['eigen'] ) && mb_strlen( mxkt_ue_kurzname( $id ) ) > 22 ) { $lang++; } } pruefe( 0 === $lang, 'Menü: alle Kurznamen höchstens 22 Zeichen' );
// Seit 1.954.2: Übungsseite mit vollem Übungstext, Einordnung im Kopf, nur „Geübt“ als Zähler
$pg = mxkt_prog(); unset( $pg['done']['e2p'] ); mxkt_prog_save( $pg );
$sk = mxkt_start_karte( mxkt_items()['e2p'], 'e2p' ); $sh = mxkt_stufe_html( mxkt_items()['e2p'] );
pruefe( false !== strpos( $sk, '<details class="mxkt-uab" open><summary>So geht die Probenacht</summary>' ) && false !== strpos( $sk, 'Wie die vier Übungen zusammenwirken' ) && false === strpos( $sk, 'erklärt dir zuerst' ) && false === strpos( $sk, 'Sofort-Pfad' ) && false !== strpos( $sk, 'Übung starten' ), 'Übungsseite: voller Übungstext, Abschnitte zum Aufklappen' );
pruefe( false === strpos( $sh, 'Übungen im Kapitel' ) && false !== strpos( $sh, 'Geübt' ) && false !== strpos( mxkt_ue_kopf( 'e2p' ), '· Immer' ) && false !== strpos( mxkt_ue_kopf( 'w2' ), '· Zum Testen' ), 'Übungsseite: Kopf mit Einordnung, nur Geübt' );
// Seit 1.950.3: Lehrtext immer zugeklappt
pruefe( false === strpos( mxkt_kap_nachlesen( 'l1_1', mxkt_kap_stand( 'l1_1' ), true ), '<details class="mxk-card mxkap-d" open' ), 'Lehrtext: immer zugeklappt' );
// Seit 1.955.0: Mein Übungsplan mit Abhaken und Tagesgespräch mit Luna, alles auf der Lektionsseite
function ruf_p( $post ) { $_POST = $post + array( '_ajax_nonce' => 'n' ); $GLOBALS['JSON'] = null; try { call_user_func( $GLOBALS['HOOK']['wp_ajax_mxkt_uplan'][0] ); } catch ( Exception $e ) { } return $GLOBALS['JSON']; }
function ruf_t( $post ) { $_POST = $post + array( '_ajax_nonce' => 'n' ); $GLOBALS['JSON'] = null; try { call_user_func( $GLOBALS['HOOK']['wp_ajax_mxkt_tagg'][0] ); } catch ( Exception $e ) { } return $GLOBALS['JSON']; }
$pg = mxkt_prog(); $pg['aktiv'] = array(); $pg['pause'] = array(); mxkt_prog_save( $pg );
$imm = array_values( array_filter( mxkt_ue_der_lektion( 'l1_1' ), function ( $x ) { return 'immer' === mxkt_unt_art( 'l1_1', $x ) && ! isset( mxkt_prog()['done'][ $x ] ); } ) );
mxkt_uplan_lektion_auf( 'l1_1' ); $pl = mxkt_uplan_ids();
pruefe( $imm && ! array_diff( $imm, $pl ), 'Übungsplan: nach dem Unterricht stehen die Immer-Übungen im Plan' );
$id = array_values( array_diff( $imm, mxkt_dauer_ids() ) )[0]; $soll = max( 1, (int) mxkt_tage_soll( mxkt_items()[ $id ] ) ); $ph = mxkt_uplan_html();
pruefe( false !== strpos( $ph, 'Mein Übungsplan' ) && false !== strpos( $ph, 'data-plan="ja"' ) && false !== strpos( $ph, 'von ' . $soll ) && false === strpos( $ph, 'href=' ), 'Übungsplan: Zeile mit Abhaken und Tag x von y, kein Sprung auf eine andere Seite' );
$r = ruf_p( array( 'id' => $id, 'w' => 'ja' ) ); pruefe( $r['success'] && 'ja' === mxkt_uplan_heute( $id ) && 1 === mxkt_uplan_tage( $id ) && false !== strpos( $r['data']['plan'], 'Mein Übungsplan' ), 'Übungsplan: Abhaken zählt den Tag' );
$r = ruf_p( array( 'id' => $id, 'w' => 'weg' ) ); pruefe( $r['success'] && '' === mxkt_uplan_heute( $id ) && 0 === mxkt_uplan_tage( $id ), 'Übungsplan: Zurücknehmen löscht den Haken' );
$r = ruf_p( array( 'id' => $id, 'w' => 'nein' ) ); pruefe( $r['success'] && 'nein' === mxkt_uplan_heute( $id ) && 0 === mxkt_uplan_tage( $id ), 'Übungsplan: „Nicht heute“ zählt nicht' );
$l = mxkt_log(); for ( $i = 1; $i < $soll; $i++ ) { $l[ date( 'Y-m-d', strtotime( '-' . $i . ' days' ) ) ][ $id ] = array( 'g' => 'ja' ); } mxkt_log_save( $l );
$r = ruf_p( array( 'id' => $id, 'w' => 'ja' ) ); pruefe( $r['success'] && isset( mxkt_prog()['done'][ $id ] ) && ! in_array( $id, mxkt_uplan_ids(), true ), 'Übungsplan: sind alle Tage geschafft, ist die Übung fertig und fällt heraus' );
$r = ruf_p( array( 'id' => 'gibtsnicht', 'w' => 'ja' ) ); pruefe( ! $r['success'], 'Übungsplan: unbekannte Übung abgelehnt' );
$frei = ''; foreach ( mxkt_ue_der_lektion( 'l1_3' ) as $x ) { if ( ! in_array( $x, mxkt_uplan_ids(), true ) && ! isset( mxkt_prog()['done'][ $x ] ) ) { $frei = $x; break; } }
$r = ruf_p( array( 'id' => $frei, 'w' => 'auf', 'neu' => '1' ) ); pruefe( '' !== $frei && $r['success'] && in_array( $frei, mxkt_uplan_ids(), true ), 'Übungsplan: Übung aus der Lektion dazunehmen' );
$kh = mxkt_kap_html( 'l1_3' ); pruefe( false === strpos( $kh, 'class="mxk-card mxpl-box' ) && false === strpos( $kh, 'id="mxtg"' ) && false !== strpos( $kh, 'window.mxktPlan' ) && false === strpos( $kh, 'Übung starten</a>' ), 'Lektionsseite: Plan steht im Training, abhaken geht weiter hier, kein Sprung zur Übungsseite' );
$tp = mxkt_tagg_prompt(); pruefe( false !== strpos( $tp, 'TAGESGESPRÄCH' ) && false !== strpos( $tp, mxkt_ue_name( $frei ) ) && false !== strpos( $tp, 'ÄNGSTE UND SORGEN' ) && false !== strpos( $tp, '[[PAUSE: id]]' ), 'Tagesgespräch: kennt den Plan, Regeln zu Ängsten, Plan ändern nach Rückfrage' );
list( $t1, $i1 ) = mxkt_tagg_planaktion( 'Gut, ich pausiere sie. [[PAUSE: ' . $frei . ']]' ); pruefe( ! in_array( $frei, mxkt_uplan_ids(), true ) && false === strpos( $t1, '[[' ) && false !== strpos( $i1, 'Pausiert' ), 'Tagesgespräch: [[PAUSE]] nimmt die Übung aus dem Plan' );
list( $t2, $i2 ) = mxkt_tagg_planaktion( 'Dann wieder rein. [[START: ' . $frei . ']]' ); pruefe( in_array( $frei, mxkt_uplan_ids(), true ) && false !== strpos( $i2, 'Neu in deinem Plan' ), 'Tagesgespräch: [[START]] nimmt sie wieder auf' );
list( $t3, $i3 ) = mxkt_tagg_planaktion( '[[START: l11_1_gibtsnicht]]' ); pruefe( '' === $i3, 'Tagesgespräch: [[START]] nur für bekannte Übungen' );
$GLOBALS['KI'] = array( true, 'Schön, dass du es versucht hast. Was war schwer? [[X]]' ); $GLOBALS['SYS'] = null;
$r = ruf_t( array( 'op' => 'senden', 'msg' => 'Die Achtsamkeit klappte nur halb.' ) );
pruefe( $r['success'] && false !== strpos( $r['data']['html'], 'Was war schwer' ) && false === strpos( $r['data']['html'], '[[' ) && 2 === count( mxkt_tagg()['m'] ) && false !== strpos( json_encode( $GLOBALS['SYS'], JSON_UNESCAPED_UNICODE ), 'TAGESGESPRÄCH' ) && false !== strpos( $r['data']['ui'], 'Gespräch beenden' ), 'Tagesgespräch: Antwort, gespeichert, Plan im Prompt' );
$r = ruf_t( array( 'op' => 'ende' ) ); pruefe( $r['success'] && 2 === (int) mxkt_tagg()['fm'], 'Tagesgespräch beenden: Gedächtnis nachgezogen' );
// Seit 1.971.0: eine einzige Übungsansicht, die Sand-Karte in der Lektion, mit Gespräch in der Karte
$GLOBALS['MXT_ADMIN'] = false; $_GET = array();
$lk = mxkt_ue_link( 'e2p' ); pruefe( false !== strpos( $lk, 'k=l1_1' ) && false !== strpos( $lk, 'ue=e2p' ) && false !== strpos( $lk, '#mxue-e2p' ), 'Übung: Adresse führt zur Karte in ihrer Lektion' );
$_GET = array( 'k' => 'l1_1', 'ue' => 'e2p' ); $mn = mxkt_l_gespraeche( 'l1_1' );
pruefe( false !== strpos( $mn, 'mxlu-an' ) && false !== strpos( $mn, '#mxue-e2p' ) && false === strpos( $mn, 'k=zusatz&amp;u=' ) && false === strpos( mxkt_l_mobil(), 'k=zusatz&amp;u=' ), 'Menü: Übung markiert, Links führen zur Lektion' );
$kh = mxkt_kap_html( 'l1_1' );
pruefe( false !== strpos( $kh, 'id="mxu-p-ue">' ) && 1 === substr_count( $kh, 'id="mxue-e2p"' ) && 1 === substr_count( $kh, 'data-uc="zeig" aria-expanded="true"' ) && false !== strpos( $kh, 'mxuc-q' ) && false !== strpos( $kh, 'window.mxktUc' ), 'Lektion: angetippte Übung offen, mit Gespräch direkt dort' );
pruefe( false !== strpos( $kh, 'mxpl-neu' ) && 1 === substr_count( $kh, 'Deine Übungen zu dieser Lektion' ), 'Lektion: nur eine Übungsliste, mit Übungsplan' );
$_GET = array( 'v' => 'gespraech', 'k' => 'zusatz', 'u' => 'e2p' ); $ro = mxkt_html_roh();
pruefe( 'l1_1' === $_GET['k'] && 'e2p' === $_GET['ue'] && false !== strpos( $ro, 'data-uc="zeig" aria-expanded="true"' ), 'Alte Übungsadresse öffnet die Karte in der Lektion' );
$_GET = array( 'v' => 'gespraech', 'k' => 'e2p', 'los' => 1 ); $ro = mxkt_html_roh(); pruefe( 'l1_1' === $_GET['k'] && false !== strpos( $ro, 'data-uc="zeig" aria-expanded="true"' ), 'Alter Gesprächsstart einer Übung öffnet ebenfalls die Karte' );
$_GET = array(); mxkt_chat_save( 'e2p', array( array( 'r' => 'u', 't' => 'Wie lange wach bleiben?', 'ts' => time() ), array( 'r' => 'a', 't' => 'Etwa fünfzehn Minuten.', 'ts' => time() ) ) );
$uc = mxkt_uc_html( 'e2p' ); pruefe( false !== strpos( $uc, 'Etwa fünfzehn Minuten.' ) && false !== strpos( $uc, 'Gespräch mit' ) && false === strpos( $uc, '▶ Übung starten' ), 'Übungskarte: gespeichertes Gespräch bleibt lesbar' );
$_POST = array( 'k' => 'e2p' ); pruefe( 'e2p' === mxkt_kanal() && mxkt_ue_kanal_ok( 'e2p' ), 'Übungsgespräch läuft auf der Übung, nicht im Wochenrückblick' );
// Seit 1.971.1: Übungsgespräche nur zur Übung, ohne persönliche Analyse
$GLOBALS['M']['mxkl_ged'] = 'GEHEIM-GEDAECHTNIS'; $se = mxkt_system( 'e2p' ); $sl = mxkt_system( 'l1_3' );
pruefe( false === strpos( $se, 'GEHEIM-GEDAECHTNIS' ) && false === strpos( $se, 'Traumtagebuch (neueste zuerst)' ) && false === strpos( $se, 'IHR LOGBUCH' ) && false !== strpos( $se, 'Kein Rückblick, keine Analyse' ), 'Übungsgespräch: kein Gedächtnis, kein Traumtagebuch, kein Logbuch' );
pruefe( false !== strpos( $sl, 'GEHEIM-GEDAECHTNIS' ), 'Lektionen behalten Lunas Gedächtnis' );
mxkt_chat_save( 'k0b', array( array( 'r' => 'a', 't' => 'ALTER-RUECKBLICK seit 44 Tagen', 'ts' => time() ) ) ); $ucb = mxkt_uc_html( 'k0b' );
pruefe( false === strpos( $ucb, 'ALTER-RUECKBLICK' ) && false !== strpos( $ucb, '▶ Übung starten' ) && 1 === count( mxkt_chat( 'k0b' ) ), 'Übungskarte: alter automatischer Rückblick erscheint nicht, bleibt gespeichert' );
// Seit 1.971.2: auf der Karte nur 1 bis 2 Sätze, Luna geht die Übung mit dem fertigen Text durch, Fragen kosten Gesprächszeit
$_GET = array(); $uk = mxkt_ue_wahl_html( 'l1_1' ); $kz = mxkt_ue_kurz( 'l1_1', 'e2p' );
pruefe( '' !== $kz && false !== strpos( $uk, esc_html( $kz ) ) && false === strpos( $uk, '<h5>So geht die Probenacht</h5>' ) && false === strpos( mxkt_unt_uetext( 'l1_1', 'e2p' ), 'Kurz:' ), 'Übungskarte: nur Kurzfassung, voller Text nicht auf der Karte' );
$ok = true; foreach ( mxkt_ue_der_lektion( 'l1_1' ) as $x ) { $z = mxkt_ue_kurz( 'l1_1', $x ); if ( '' === $z || mb_strlen( $z ) > 330 || preg_match_all( '/[.!?](\s|$)/u', $z ) > 2 ) { $ok = false; } } pruefe( $ok, 'Kurzfassungen: höchstens zwei Sätze' );
$sc = mxkt_ue_schritte( 'e2p' ); $vt = implode( "\n", $sc );
pruefe( count( $sc ) >= 4 && false !== strpos( $vt, 'So geht die Probenacht' ) && false !== strpos( $vt, 'Wie die vier Übungen zusammenwirken' ) && false !== strpos( end( $sc ), 'kosten Gesprächszeit' ), 'Luna geht die ganze Übung Schritt für Schritt durch, Hinweis auf Gesprächszeit am Ende' );
$GLOBALS['M']['mxkl_chat'] = array(); mxkt_chat_save( 'e1', array() ); $u1 = mxkt_uc_html( 'e1' );
pruefe( false !== strpos( $u1, 'data-uc="weiter"' ) && false !== strpos( $u1, 'class="mxuc-frage" style="margin:0 0 12px" hidden' ) && 1 === substr_count( $u1, 'class="mxuc-sc">' ), 'Übung starten: erst der erste Schritt, Fragen erst danach' );
$se = mxkt_system( 'e2p' ); pruefe( false !== strpos( $se, 'DER ÜBUNGSTEXT' ) && false !== strpos( $se, 'So geht die Probenacht' ), 'Luna kennt beim Fragen den Übungstext' );
// Seit 1.972.1: Lunas Durchgang in einem Chatfenster mit fester Höhe, ein einziger Weiter-Knopf
mxkt_chat_save( 'e1', array() ); $u2 = mxkt_uc_html( 'e1' );
pruefe( false !== strpos( $u2, 'max-height:min(60vh,420px);overflow-y:auto' ) && 1 === substr_count( $u2, 'data-uc="weiter"' ) && substr_count( $u2, 'class="mxuc-sc" hidden' ) >= 3 && false !== strpos( $u2, '<b style="display:block' ), 'Übung starten: Chatfenster mit fester Höhe, Abschnitte als Nachrichten mit Überschrift' );
pruefe( false === strpos( mxkt_ue_volltext( 'e1' ), '###' ) && false !== strpos( mxkt_ue_volltext( 'e1' ), 'Häufige Fehler' ), 'Übungstext für Luna ohne Formatzeichen, vollständig' );
// Seit 1.973.0: alle Lektionen offen, empfohlene golden, Unterricht freiwillig, kein Quiz
$GLOBALS['MXT_ADMIN'] = false; $_GET = array();
pruefe( mxkt_frei( 'l11_1' ) && mxkt_frei( 'l5_3' ) && mxkt_frei( 'y_a' ), 'Alle Lektionen und Auswertungen sind jederzeit offen' );
$ak = mxkt_aktuell(); pruefe( $ak && ! mxkt_kap_gesehen( $ak['id'] ) && ! isset( mxkt_prog()['done'][ $ak['id'] ] ), 'Empfohlen ist die erste noch nicht gelesene Lektion' );
$mn = mxkt_l_gespraeche( 'l1_1' ); pruefe( false !== strpos( $mn, 'mxlu-emp' ) && false !== strpos( $mn, 'Empfohlen als Nächstes' ) && false !== strpos( mxkt_l_mobil(), ' emp"' ), 'Menü: empfohlene Lektion golden markiert (Desktop und Handy)' );
list( , $gz ) = mxkt_krit( 'g_p' ); pruefe( 2 === count( $gz ) && false !== strpos( $gz[0][1], 'Lektionen der Grundlagen gelesen' ), 'Meilenstein Kapitel 1: kein Quiz mehr, nur der Stand' );
$pr = 0; foreach ( mxkt_items() as $x ) { if ( 'pruefung' === $x['typ'] ) { $pr++; } } pruefe( 0 === $pr && 'Rückblick nach Woche 4' === mxkt_rueck_titel( 'meilenstein', 4 ), 'Seit 1.974.0: keine Meilenstein-Seiten, Gespräche nach Woche 4, 8, 12 heißen Rückblick' );
// Seit 1.975.1: feste Übungsdurchgänge auch für Kapitel 2 (immer mit Kurzfassung)
foreach ( array( 'kapitel1', 'kapitel2', 'kapitel3', 'kapitel4', 'kapitel5', 'kapitel6', 'kapitel7', 'kapitel8', 'kapitel9', 'kapitel10', 'kapitel11' ) as $km ) { $fe = array(); foreach ( mxkt_items() as $iu => $ix ) { if ( 'training' !== $ix['typ'] || ! empty( $ix['eigen'] ) || $km !== $ix['modul'] ) { continue; } $lk = mxkt_ue_karten_lek( $iu ); if ( '' === $lk ) { continue; } $fx = mxkt_unt_fest( $lk )['ue'][ $iu ] ?? array(); if ( ! mxkt_unt_ue_voll( $lk, $iu ) || '' === ( $fx['kurz'] ?? '' ) ) { $fe[] = $iu; } } pruefe( ! $fe, 'Feste Übungstexte mit Kurzfassung vollständig in ' . $km . ( $fe ? ' (fehlt: ' . implode( ', ', $fe ) . ')' : '' ) ); }
pruefe( 'immer' === mxkt_unt_art( 'l2_2', 'e2' ) && 'testen' === mxkt_unt_art( 'l2_2', 'e7' ) && false !== strpos( mxkt_ue_volltext( 'e5' ), 'Stichworte, die tragen' ), 'Kapitel 2: Einordnung und voller Text der Lektion' );
$lc = mxkt_l_css(); pruefe( false !== strpos( $lc, '.mxk-card.mxk-card>:is(.mxkap-pr,.mxtf-pro,p)' ) && false !== strpos( $lc, '.mxk-card.mxk-card .mxtf-chat>.mxtf-step' ) && false !== strpos( $lc, 'details.mxu-mehr>summary' ), 'Seit 1.976.4: Kopfzeile, Bisher gelesen, Zwischenüberschriften und Hinweis auf der dunklen Karte hell' );
// Seit 1.978.0: Übungen selbst in den Plan, freundlicher Hinweis ab 5, Pausieren
$GLOBALS['M']['mxkl_prog'] = array(); $nun = array(); foreach ( mxkt_kap_ids() as $lx ) { mxkt_uplan_lektion_auf( $lx ); foreach ( mxkt_ue_der_lektion( $lx ) as $ux ) { pruefe( false !== strpos( mxkt_ue_wahl_html( $lx ), 'data-id="' . $ux . '"' ), "$lx: Übung $ux steht in der Auswahl" ); } }
$pp = mxkt_prog(); $pp['aktiv'] = array( 'e2p', 'k0e', 'k0s', 'k0b', 'e1', 'e10', 'c0a', 'w1' ); mxkt_prog_save( $pp );
pruefe( 0 === mxkt_uplan_viele() && '' === mxkt_uplan_voll_html(), 'Drei laufende und fünf Dauerübungen: kein Hinweis' );
$pp['aktiv'][] = 'w5'; $pp['aktiv'][] = 'w2'; mxkt_prog_save( $pp ); pruefe( 5 === mxkt_uplan_viele() && false !== strpos( mxkt_uplan_html(), 'Gerade laufen 5 Übungen' ) && false !== strpos( mxkt_uplan_html(), 'data-plan="pause"' ), 'Ab 5 laufenden Übungen: Hinweis und Pausieren' );
// Seit 1.979.0: Luna fragen, ein Menüpunkt „Nachlesen“
pruefe( mxkt_ende_chat( array( array( 'r' => 's', 't' => '✔ Die Stunde ist beendet.' ) ) ) && mxkt_ende_chat( array( array( 'r' => 's', 't' => '✔ Das Gespräch ist beendet.' ) ) ), 'Alte und neue Endmarke werden erkannt' );
$lg = mxkt_l_gespraeche( 'l1_1' ) . mxkt_l_mobil(); pruefe( 2 === substr_count( $lg, 'Nachlesen' ) && false === strpos( $lg, 'Zusammenfassungen' ), 'Kursmenü: ein Punkt Nachlesen' );
// Seit 1.980.0: Luna fragt nach jedem Teil nach und fasst am Ende zusammen (feste Texte); Training mit drei Reitern
foreach ( mxkt_kap_ids() as $lx ) { foreach ( mxkt_kap_lese_idx( $lx ) as $ix ) { pruefe( '' !== mxkt_kap_nachfrage( $lx, $ix ) && false === strpos( mxkt_kap_nachfrage( $lx, $ix ), '**' ), "$lx Teil $ix: Nachfrage von Luna" ); } pruefe( mb_strlen( mxkt_unt_zus_text( $lx ) ) > 80 && false !== strpos( mxkt_kap_schluss_html( $lx ), 'Hast du noch Fragen zu dieser Lektion?' ), "$lx: Zusammenfassung und Frage am Ende" ); }
$tr = mxkt_training_seite( '<i>wz</i>' ); pruefe( 3 === substr_count( $tr, 'role="tab"' ) && 2 === preg_match_all( '/role="tabpanel"[^>]* hidden>/', $tr ) && false !== strpos( $tr, 'id="mxtg" open' ), 'Training: drei Reiter, einer offen, Tagesgespräch aufgeklappt' );
// Seit 1.981.0: Neustart, Wiederholen, Kapitel überspringen, letzter Haken, Wirkung und Rangliste, Lunas Anweisungen
if ( ! function_exists( 'delete_user_meta' ) ) { function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $k ] ); return true; } }
function ruf_a( $a, $post ) { $_POST = $post; try { call_user_func( $GLOBALS['HOOK'][ 'admin_post_' . $a ][0] ); } catch ( Exception $e ) { } }
function lesen_ganz( $k ) { for ( $i = 0; $i < 40; $i++ ) { $r = ruf( array( 'k' => $k, 'op' => 'weiter' ) ); if ( ! $r['success'] || ! empty( $r['data']['ende'] ) ) { break; } } return $i; }
$GLOBALS['MXT_ADMIN'] = false; $_GET = array(); $GLOBALS['M'] = array(); $GLOBALS['KI'] = array( true, 'Gut.' ); ob_start();
lesen_ganz( 'l1_1' ); ruf_a( 'mxkt_neustart', array( 'sicher' => 1 ) );
pruefe( ! mxkt_prog()['done'] && ! mxkt_kap_gesehen( 'l1_1' ) && ! empty( $GLOBALS['M']['mxkl_sicherung'][0]['daten']['mxkl_kapok']['l1_1'] ), 'Neustart: Lesestand leer und gesichert' );
pruefe( lesen_ganz( 'l1_1' ) > 1 && isset( mxkt_prog()['done']['l1_1'] ) && count( mxkt_uplan_ids() ) >= 7, 'Neustart: Lektion lässt sich neu lesen, zählt und füllt den Plan' );
ruf_a( 'mxkt_zurueck', array( 'id' => 'l1_1' ) ); pruefe( ! mxkt_kap_gesehen( 'l1_1' ), 'Lektion wiederholen: wieder ungelesen' ); lesen_ganz( 'l1_1' ); pruefe( isset( mxkt_prog()['done']['l1_1'] ), 'Lektion wiederholen: zählt wieder' );
ruf_a( 'mxkt_klasse_skip', array( 'modul' => 'kapitel2' ) ); $dx = mxkt_prog()['done']; pruefe( ! isset( $dx['e2p'] ) && ! isset( $dx['e1'] ) && ! isset( $dx['e10'] ) && ! isset( $dx['e18'] ) && ! isset( $dx['e19'] ) && isset( $dx['e2'], $dx['l2_1'] ), 'Kapitel 2 überspringen: Übungen aus Kapitel 1 bleiben' );
$l = mxkt_log(); foreach ( array( 1, 2 ) as $i ) { $l[ gmdate( 'Y-m-d', $GLOBALS['NOW'] - $i * 86400 ) ]['e1'] = array( 'g' => 'ja' ); } mxkt_log_save( $l );
$r = ruf_p( array( 'id' => 'e1', 'w' => 'ja' ) ); pruefe( isset( mxkt_prog()['done']['e1'] ) && false !== strpos( $r['data']['plan'], 'data-wirk="e1"' ) && false !== strpos( $r['data']['plan'], 'data-plan="weg" data-id="e1"' ), 'Letzter Haken: bleibt heute sichtbar, fragt nach der Wirkung' );
$r = ruf_p( array( 'id' => 'e1', 'w' => 'weg' ) ); pruefe( $r['success'] && ! isset( mxkt_prog()['done']['e1'] ) && in_array( 'e1', mxkt_uplan_ids(), true ) && 2 === mxkt_uplan_tage( 'e1' ), 'Letzter Haken: lässt sich zurücknehmen' );
ruf_p( array( 'id' => 'e1', 'w' => 'ja' ) ); $r = ruf_p( array( 'id' => 'e1', 'w' => 'wirk', 'v' => 9 ) ); pruefe( ! $r['success'], 'Wirkung: nur 1 bis 5' );
$r = ruf_p( array( 'id' => 'e1', 'w' => 'wirk', 'v' => 4, 'rang' => 'kapitel1' ) ); pruefe( $r['success'] && 4 === mxkt_prog()['done']['e1']['w'] && false !== strpos( $r['data']['rang'], 'Wirkung 4 von 5' ), 'Wirkung: gespeichert und in der Rangliste' );
ruf_a( 'mxkt_zurueck', array( 'id' => 'e1' ) ); pruefe( in_array( 'e1', mxkt_uplan_ids(), true ) && 0 === mxkt_uplan_tage( 'e1' ), 'Übung wiederholen: läuft wieder ab Tag 1' );
mxkt_kap_antwort( 'l1_2', 0, 'Warum?' ); $sx = implode( '', $GLOBALS['SYS'][0] ); pruefe( false === strpos( $sx, 'genau einer konkreten Frage' ) && false === strpos( $sx, 'höchstens 4 Sätze' ) && false === strpos( $sx, '[[UEBUNG' ) && false !== strpos( $sx, 'Ende ohne Gegenfrage' ), 'Luna, Frage zur Lektion: keine widersprüchlichen Regeln' );
ruf_t( array( 'op' => 'senden', 'msg' => 'Hallo' ) ); $sx = implode( '', $GLOBALS['SYS'][0] ); pruefe( 1 === substr_count( $sx, '[[UEBUNG:' ) && false === strpos( $sx, 'höchstens 4 Sätze' ), 'Luna, Tagesgespräch: keine widersprüchlichen Regeln' );
// Seit 1.982.0: Reihenfolge, Klartraum-Übungen, Pausiert, Tageszeiten, „So geht die Übung“ im Plan
$NW = $GLOBALS['NOW']; $GLOBALS['M'] = array(); lesen_ganz( 'l4_3' ); pruefe( array( 't4' ) === mxkt_uplan_ids(), 'Reihenfolge: zuerst nur Satz A' );
$r = ruf_p( array( 'id' => 't5', 'w' => 'auf' ) ); pruefe( ! $r['success'], 'Reihenfolge: Satz B lässt sich nicht vorziehen' );
for ( $i = 0; $i < 3; $i++ ) { ruf_p( array( 'id' => 't4', 'w' => 'ja' ) ); if ( $i < 2 ) { $GLOBALS['NOW'] += 86400; } } pruefe( ! mxkt_uplan_ids(), 'Reihenfolge: Satz B nicht am selben Tag' );
$GLOBALS['NOW'] += 86400; pruefe( array( 't5' ) === mxkt_uplan_ids(), 'Reihenfolge: Satz B am nächsten Tag von selbst' );
$GLOBALS['M'] = array(); lesen_ganz( 'l6_2' ); pruefe( array( 'p2' ) === mxkt_uplan_ids(), 'Reihenfolge: zuerst nur Woche 1' );
$GLOBALS['M'] = array(); lesen_ganz( 'l7_3' ); $ph = mxkt_uplan_html(); pruefe( in_array( 'h1', mxkt_uplan_ids(), true ) && array( 0, 0 ) === mxkt_uplan_stand() && false !== strpos( $ph, 'Im nächsten Klartraum' ) && false !== strpos( $ph, 'Im Klartraum gemacht' ), 'Klartraum-Übungen: warten und zählen nicht zum Tag' );
$l = mxkt_log(); $l[ gmdate( 'Y-m-d', $GLOBALS['NOW'] - 86400 ) ]['h1'] = array( 'kl' => 'kein' ); $l[ gmdate( 'Y-m-d', $GLOBALS['NOW'] - 172800 ) ]['h1'] = array( 'kl' => 'gemacht' ); mxkt_log_save( $l ); pruefe( 1 === mxkt_uplan_tage( 'h1' ), 'Klartraum-Übungen: zählen nur mit Klartraum' );
// Seit 1.1000.0: Dauerübungen laufen weiter, Traumtagebuch jeden Tag, Probenacht zweimal pro Woche, noch einmal üben, Serie
$NW2 = $GLOBALS['NOW']; $GLOBALS['M'] = array(); $ph = mxkt_uplan_html(); pruefe( false !== strpos( $ph, 'Erste Lektion beginnen' ) && false !== strpos( $ph, 'Traumtagebuch' ), 'Plan für Neue: Knopf zur ersten Lektion und Traumtagebuch' );
lesen_ganz( 'l1_1' ); $GLOBALS['NOW'] = strtotime( gmdate( 'Y-m-d', $GLOBALS['NOW'] ) . ' 08:00 UTC' ); while ( 1 !== (int) gmdate( 'N', $GLOBALS['NOW'] ) ) { $GLOBALS['NOW'] += 86400; }
for ( $i = 0; $i < 10; $i++ ) { foreach ( mxkt_uplan_ids() as $x ) { ruf_p( array( 'id' => $x, 'w' => 'ja' ) ); } $GLOBALS['NOW'] += 86400; }
pruefe( 5 === count( array_intersect( mxkt_dauer_ids(), mxkt_uplan_ids() ) ) && 5 === count( mxkt_uplan_ids() ), 'Nach 10 Tagen: alle fünf Dauerübungen laufen weiter, der Rest ist geschafft' );
pruefe( array( 0, 2 ) === mxkt_uplan_stand(), 'Dann zählen täglich nur Traumtagebuch und Achtsamkeit' );
$r = ruf_p( array( 'id' => 'tb', 'w' => 'ja' ) ); pruefe( $r['success'] && array( 1, 2 ) === mxkt_uplan_stand(), 'Traumtagebuch: „Im Heft notiert“ zählt' );
$r = ruf_p( array( 'id' => 'tb', 'w' => 'weg' ) ); pruefe( $r['success'] && array( 0, 2 ) === mxkt_uplan_stand(), 'Traumtagebuch: zurücknehmen' );
ruf_p( array( 'id' => 'e2p', 'w' => 'pause' ) ); $ph = mxkt_uplan_html(); pruefe( ! in_array( 'e2p', mxkt_uplan_ids(), true ) && false !== strpos( $ph, '⏸ Pausiert' ), 'Fertige Dauerübung lässt sich pausieren' );
ruf_p( array( 'id' => 'e2p', 'w' => 'auf' ) ); pruefe( in_array( 'e2p', mxkt_uplan_ids(), true ) && isset( mxkt_prog()['done']['e2p'] ), 'Und läuft danach weiter' );
while ( 1 !== (int) gmdate( 'N', $GLOBALS['NOW'] ) ) { $GLOBALS['NOW'] += 86400; } pruefe( 0 === mxkt_uplan_woche( 'e2p' ), 'Probenacht: montags beginnt die Woche neu' );
ruf_p( array( 'id' => 'e2p', 'w' => 'ja' ) ); $GLOBALS['NOW'] += 86400; ruf_p( array( 'id' => 'e2p', 'w' => 'ja' ) ); $GLOBALS['NOW'] += 86400; pruefe( 2 === mxkt_uplan_woche( 'e2p' ) && false !== strpos( mxkt_uplan_html(), 'Heute darfst du durchschlafen' ), 'Probenacht: nach 2 Nächten ist die Woche voll' );
$s1 = mxkt_serie(); $GLOBALS['NOW'] += 86400; ruf_p( array( 'id' => 'c0a', 'w' => 'nein' ) ); $s2 = mxkt_serie(); pruefe( ! $s2['heute'], 'Serie: „Nicht heute“ zählt nicht als Tag' );
$e = array_values( array_filter( mxkt_ue_der_lektion( 'l1_1' ), function ( $x ) { return isset( mxkt_prog()['done'][ $x ] ) && ! in_array( $x, mxkt_dauer_ids(), true ); } ) )[0] ?? ''; pruefe( '' !== $e && false !== strpos( mxkt_uplan_zeile( $e, true ), 'Noch einmal üben' ), 'Knopf „Noch einmal üben“' );
$r = ruf_p( array( 'id' => $e, 'w' => 'nochmal' ) ); pruefe( $r['success'] && in_array( $e, mxkt_uplan_ids(), true ) && 0 === mxkt_uplan_tage( $e ), 'Noch einmal üben: läuft wieder ab Tag 1' );
pruefe( "<b>🌙\u{2002}Titel</b><textarea>🌙 Traum</textarea>" === mxkt_symbol_luft( '<b>🌙 Titel</b><textarea>🌙 Traum</textarea>' ), 'Symbole: Luft zum Titel, Eingaben unberührt' );
$GLOBALS['NOW'] = $NW2;
$GLOBALS['M'] = array(); lesen_ganz( 'l1_1' ); ruf_p( array( 'id' => 'c0a', 'w' => 'pause' ) ); $ph = mxkt_uplan_html(); pruefe( false !== strpos( $ph, '⏸ Pausiert' ) && false !== strpos( $ph, 'Weitermachen' ), 'Pausierte Übungen stehen im Plan' );
mxkt_uplan_lektion_auf( 'l1_1' ); pruefe( ! in_array( 'c0a', mxkt_uplan_ids(), true ), 'Pause bleibt, bis man selbst weitermacht' );
pruefe( substr_count( $ph, 'So geht die Übung' ) >= 6 && 4 === substr_count( $ph, 'data-wz=' ), 'Plan: „So geht die Übung“ und Werkzeuge' );
lesen_ganz( 'l1_2' ); pruefe( in_array( 'c0h', mxkt_uplan_ids(), true ) && 'l1_2' === mxkt_ue_lek( 'c0h' ) && mxkt_unt_ue_voll( 'l1_2', 'c0h' ), 'Lektion 1.2: erster Reality Check' );
foreach ( array( 'e16' => 'abend', 'e14' => 'tag', 'k4j' => 'abend', 'k4k' => 'abend', 'k4l' => 'abend', 'v1' => 'tag', 'b4' => 'tag', 'v3' => 'abend', 'a11' => 'abend' ) as $ux => $zx ) { pruefe( $zx === mxkt_zeit( $ux, mxkt_items()[ $ux ] ), "Tageszeit $ux" ); }
ruf_a( 'mxkt_mail_ab', array( 'h' => 21 ) ); pruefe( 21 === $GLOBALS['M']['mxkl_mail_ab'], 'Abenderinnerung an' ); ruf_a( 'mxkt_mail_ab', array( 'h' => 0 ) ); pruefe( ! isset( $GLOBALS['M']['mxkl_mail_ab'] ), 'Abenderinnerung aus' );
$GLOBALS['NOW'] = $NW;
// Seit 1.984.0: Titel nur einmal, Lehrplan für alle anklickbar, vier Startkacheln, „Werkzeuge“
$GLOBALS['M'] = array(); lesen_ganz( 'l1_2' ); $_GET = array( 'v' => 'gespraech', 'k' => 'l1_2' ); $hx = mxkt_html_roh(); $rx = substr( $hx, strpos( $hx, 'class="mxlg-r"' ) );
pruefe( 1 === substr_count( $rx, '1.2 Was ist ein Klartraum?' ) && false !== strpos( $rx, 'Weiter: Lektion 1.3' ) && false !== strpos( $rx, 'Darum geht es:' ), 'Lektionsseite: Titel einmal, Weiter oben, Beschreibung bei der Zusammenfassung' );
$lp = mxkt_lehrplan_tab_html(); foreach ( mxkt_kap_ids() as $lx ) { pruefe( 1 === preg_match( '/<li><b><a href="[^"]*k=' . $lx . '"/', $lp ), "Lehrplan: $lx anklickbar" ); }
$_GET = array(); pruefe( 4 === substr_count( mxkt_html_roh(), '<a class="mxor-s ' ), 'Startseite: vier Kacheln' ); $tr = mxkt_training_seite( '' ); pruefe( false !== strpos( $tr, '<span>Werkzeuge</span>' ) && false === strpos( $tr, 'Training &amp; Werkzeuge' ), 'Training: Reiter heißt Werkzeuge' );
// Seit 1.985.0: eine Übungsliste je Lektion in der Kachel „Übungen“
$GLOBALS['M'] = array(); lesen_ganz( 'l3_3' ); $_GET = array( 'v' => 'gespraech', 'k' => 'l3_3', 'u' => 1 ); pruefe( mxkt_kap_gesehen( 'l3_3' ), 'l3_3 gelesen' ); $hu = mxkt_kap_html( 'l3_3' ); unset( $_GET['u'] ); $hz = mxkt_kap_html( 'l3_3' );
pruefe( false !== strpos( $hu, 'id="mxu-p-ue">' ) && false !== strpos( $hz, 'id="mxu-p-ue" hidden>' ), 'Übungen: nach dem Lesen offen, später zugeklappt' );
foreach ( mxkt_kap_ids() as $lx ) { $hl = mxkt_kap_html( $lx ); foreach ( mxkt_ue_der_lektion( $lx ) as $ux ) { if ( isset( mxkt_items()[ $ux ] ) ) { pruefe( 1 === substr_count( $hl, 'id="mxue-' . $ux . '"' ) && false !== strpos( $hl, esc_html( mxkt_ue_name( $ux ) ) ) && false !== strpos( $hl, esc_html( mxkt_ue_kurz( $lx, $ux ) ) ), "$lx: Übung $ux steht genau einmal, mit Name und Kurzfassung" ); } } }
$_GET = array();
ob_end_clean();
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
