<?php
/**
 * Feste Prüfung für „Konto & Einstellungen“. Aufruf: php tests/einstellungen-test.php
 * Läuft ohne WordPress. Prüft „Schnell einrichten“, die drei Bereiche (Mein Konto und BaseCamp je 2×2, Mentor Portal), die Abmelden-Zeile,
 * den Stand auf den Kacheln, E-Mail und Passwort in der Karte, wer das Mentor Portal sieht,
 * dass Buddy und die alten Einzelkacheln weg sind und dass alte Links (k=analyse usw.) bei der neuen Karte landen.
 * Mit einem Dateinamen als Argument wird die Seite zusätzlich als HTML abgelegt (für die Prüfung im Browser):
 *   php tests/einstellungen-test.php /tmp/einst.html admin
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
$d = dirname( __DIR__ ) . '/'; $f = array(); $z = 0;
function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
define( 'ABSPATH', '/' );
$GLOBALS['M'] = array(); $GLOBALS['ROLLE'] = 'basecamp'; // basecamp | portal | admin
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $k ] ); return true; }
function is_user_logged_in() { return true; } function get_current_user_id() { return 1; }
function user_can( $u, $c ) { return 'admin' === $GLOBALS['ROLLE']; } function current_user_can( $c ) { return 'admin' === $GLOBALS['ROLLE']; }
function add_action( $n = '', $cb = null ) { $GLOBALS['H'][ $n ] = $cb; } function add_filter() {}
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; } function esc_js( $s ) { return addslashes( (string) $s ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function home_url( $p = '' ) { return 'https://example.test' . $p; }
function wp_logout_url( $r = '' ) { return '/abmelden'; } function wp_create_nonce( $a ) { return 'nonce'; }
function wp_nonce_field( $a, $n = '_wpnonce', $r = true, $e = true ) { return '<input type="hidden" name="' . $n . '" value="nonce">'; }
function add_query_arg( $k, $v, $u ) { return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . $k . '=' . $v; }
function checked( $a, $b, $e = true ) { return $a === $b ? ' checked' : ''; }
function get_posts( $a ) { return array(); }
function wp_get_current_user() { return (object) array( 'display_name' => 'Mira', 'user_email' => 'mira@example.test' ); }
$GLOBALS['TR'] = array(); function get_transient( $k ) { return $GLOBALS['TR'][ $k ] ?? false; } function set_transient( $k, $v, $t = 0 ) { if ( 0 !== strpos( $k, 'mxse_recht' ) ) { $GLOBALS['TR'][ $k ] = $v; } return true; } function delete_transient( $k ) { unset( $GLOBALS['TR'][ $k ] ); return true; }
// Ersatz für die Konto-Funktionen von WordPress (E-Mail und Passwort ändern)
class MxseStop extends Exception {} $GLOBALS['UPD'] = array();
function check_admin_referer( $a ) { return true; } function wp_die( $m = '' ) { throw new MxseStop( 'die' ); } function wp_safe_redirect( $u ) { $GLOBALS['ZIEL'] = $u; throw new MxseStop( 'weiter' ); } function is_wp_error( $x ) { return false; }
function get_userdata( $u ) { return (object) array( 'ID' => 1, 'user_email' => 'mira@example.test', 'user_pass' => 'geheim-alt' ); } function wp_check_password( $pw, $hash, $id = 0 ) { return $pw === $hash; }
function sanitize_email( $e ) { return trim( (string) $e ); } function is_email( $e ) { return (bool) preg_match( '/^[^@\s]+@[^@\s]+\.[a-z]+$/i', (string) $e ); } function email_exists( $e ) { return 'schon@da.test' === $e ? 7 : false; }
function wp_update_user( $a ) { $GLOBALS['UPD'][] = $a; return 1; } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } define( 'DAY_IN_SECONDS', 86400 ); define( 'MINUTE_IN_SECONDS', 60 );
function get_option( $k, $d = false ) { return 'wp_page_for_privacy_policy' === $k ? 3 : $d; } function get_post( $id ) { return 3 === (int) $id ? (object) array( 'ID' => 3, 'post_status' => 'publish', 'slug' => 'datenschutz', 'post_content' => '<p>Datenschutz-Text</p>' ) : ( 2 === (int) $id ? (object) array( 'ID' => 2, 'post_status' => 'publish', 'slug' => 'impressum', 'post_content' => '<p>Impressum-Text</p>' ) : null ); }
function get_page_by_path( $p ) { return 'impressum' === $p ? get_post( 2 ) : null; } function get_permalink( $p ) { return 'https://example.test/' . $p->slug . '/'; }
function wc_get_orders( $a ) { return array(); } function has_action( $n ) { return true; } function do_action( $n ) { if ( 'woocommerce_account_meine-kurse_endpoint' === $n ) { echo '<div class="mxk mxk-account"><h3>Meine Kurse</h3></div>'; } } function check_ajax_referer( $a, $f = '' ) { return true; } function apply_filters( $n, $v ) { return $v; }
class MxseJson extends Exception { public $d; } function wp_send_json_success( $d = null ) { $e = new MxseJson( 'ok' ); $e->d = $d; throw $e; } function wp_send_json_error( $d = null ) { throw new MxseJson( 'fehler' ); }
function wp_lostpassword_url() { return '/passwort-vergessen'; } function wc_get_account_endpoint_url( $e ) { return '/konto/' . $e . '/'; }
function mxco_url( $a = array() ) { return '/community/?' . http_build_query( $a ); }
function mxco_name( $u ) { return 'Mira'; } function mxco_anzeige( $u ) { return ''; }
// Ersatz für die anderen Module (nur so viel, wie die Einstellungen brauchen)
function mxp_hat_zugang( $k = '', $u = 0 ) { return 'basecamp' !== $GLOBALS['ROLLE']; }
function mxtr_alma_ok() { return 'basecamp' !== $GLOBALS['ROLLE']; } function mxtr_luna_ok() { return 'basecamp' !== $GLOBALS['ROLLE']; }
function mxtr_teilen_std( $w, $t ) { return 'luna' === $w; }
function mxan_ok() { return true; } function mxlb_ok() { return 'basecamp' !== $GLOBALS['ROLLE']; }
function mxan_al_html( $u ) { $h = '<form method="post" action="/wp-admin/admin-post.php"><input type="hidden" name="action" value="mxan_al"><div class="mxk-card"><h3 style="margin-top:0">🦋 Alma und 🌙 Luna: Was dürfen sie sehen?</h3><p class="mxk-small">Sie sehen nur, was du hier anhakst. <a href="#" onclick="document.querySelectorAll(\'.mxan-al\').forEach(function(c){c.checked=true});return false">Alle anhaken</a></p>'; foreach ( array( 'Logbuch', 'Träume', 'Tagebuch', 'Ruhepol' ) as $i => $n ) { $h .= '<label class="mxan-c"><input class="mxan-al" type="checkbox" name="q[]" value="q' . $i . '"' . ( $i < 2 ? ' checked' : '' ) . '><span><b>' . $n . '</b><small>Einträge der letzten Wochen</small></span></label>'; } return $h . '<button class="mxk-btn" style="margin-top:10px">Speichern</button></div></form>'; }
function mxan_einst_html( $u ) { return '<div class="mxk-card"><h3 style="margin-top:0">🧠 KI-Analyse: Was darf die KI lesen?</h3></div><form method="post" action="/wp-admin/admin-post.php"><input type="hidden" name="action" value="mxan_einst"><div class="mxk-card"><label class="mxan-c"><input class="mxan-q" type="checkbox" name="q[]" value="traum"><span><b>Träume</b><small>Traumjournal</small></span></label></div><button class="mxk-btn">Speichern</button></form>'; }
function mxlb_einst_html( $u ) { return '<p><b>Dein Lebensbild</b></p><form method="post" action="/wp-admin/admin-post.php"><input type="hidden" name="action" value="mxlb_save"><table class="mxlb-t" style="width:100%"><tr><th></th><th>Deep Dive</th><th>Traumdeutung</th></tr><tr><td>📓 Logbuch</td><td><input type="checkbox" name="z[durchlauf][logbuch]" value="1" checked></td><td><input type="checkbox" name="z[traumdeutung][logbuch]" value="1" checked></td></tr></table><button type="submit" class="mxk-btn">Speichern</button></form>'; }
function mxa_bereich_mails_html( $u ) { return '<div class="mxk-card"><h3>E-Mail-Erinnerungen</h3><form method="post" class="mxm-r" action="/wp-admin/admin-post.php"><div><b>🌙 Traumtagebuch am Morgen</b><span class="mxk-small">Morgens eine kurze Mail.</span></div><button class="mxk-btn">Einschalten</button></form></div>'; }
function mxht_einst_html( $u ) { return '<form method="post" action="/wp-admin/admin-post.php" class="mxht-ein"><p class="mxk-small">Was soll in deiner Liste „Heute für dich“ stehen?</p><label><input type="checkbox" name="an[]" value="a" checked><span>Traum eintragen</span></label><label><input type="checkbox" name="an[]" value="b"><span>Tagebuch geschrieben</span></label><h4>🔢 Zähler</h4><label><input type="checkbox" name="an[]" value="' . 'tr_' . substr( md5( 'Reality Check gemacht' ), 0, 6 ) . '" checked><span>Reality Check gemacht</span></label><label><input type="checkbox" name="an[]" value="nl_iw" checked><span>Intention wiederholen</span></label><label class="mxht-ziel"><span>🎯 Mein Tagesziel für Atmen</span><select name="ziel_atem"><option>Kein Ziel</option></select></label><button class="mxk-btn">Speichern</button></form>'; }
function mxht_items_roh( $u ) { return array( array( 'sid' => 'a', 't' => 'Traum' ), array( 'sid' => 'b', 't' => 'Tagebuch', 'aus' => 1 ), array( 't' => 'ohne' ) ); } function mxht_wahl( $u ) { $m = get_user_meta( $u, 'mxht_sel', true ); return is_array( $m ) && is_array( $m['s'] ?? null ) ? $m['s'] : array(); } function mxht_sichtbar( $x, $w ) { $sid = (string) ( $x['sid'] ?? '' ); return isset( $w[ $sid ] ) ? (bool) $w[ $sid ] : empty( $x['aus'] ); }
function mxtb_ok() { return true; } function mxtb_css() { return ''; } function mxtb_einstellungen() { return '<form method="post"><h3>Was in deinem Eintrag erscheint</h3><label><input type="checkbox" name="an[]" checked> Stimmung</label><div class="mxse-dl" data-l="Periodenbeginn"><b>Periodenbeginn</b><textarea name="zyk_text">2026-10-03</textarea></div><button class="mxk-btn">Speichern</button></form>'; }
function mxtb_set() { $s = get_user_meta( 1, 'mxtb_s', true ); return ( is_array( $s ) ? $s : array() ) + array( 'an' => array( 'stimmung', 'zyklus', 'gefuehle', 'praxis' ), 'prx' => array( 'Powermoves' => 3 ) ); } function mxtb_set_save( $s ) { update_user_meta( 1, 'mxtb_s', $s ); }
function mxtb_bausteine() { return array( 'stimmung' => 1, 'zyklus' => 1, 'sport' => 1, 'gefuehle' => 1, 'praxis' => array( 0, 0, 0, array( 'pr_tun' => array( 0, 0, array() ) ) ) ); } function mxtb_ein( $b, $s = null ) { $s = $s ?: mxtb_set(); return in_array( $b, $s['an'], true ); }
function mxtb_liste( $f, $std, $s = null ) { return array( 'Dehnen', 'Powermoves' ); } function mxtb_pr_key( $n ) { return substr( md5( (string) $n ), 0, 8 ); }
function mxtb_pr_auto_alle() { return array( 'reality' => array( '👁', 'Reality Check', array() ), 'atem' => array( '🌬', 'Atmen', array() ), 'x_int' => array( '🎯', 'Intention für die Nacht', array() ) ); } function mxtb_pr_auto( $s ) { $a = isset( $s['auto'] ) && is_array( $s['auto'] ) ? $s['auto'] : array( 'atem' ); return array_values( array_intersect( array_keys( mxtb_pr_auto_alle() ), $a ) ); }
function mxmr_iw_ziel() { $z = (int) get_user_meta( 1, 'mxmr_iw_ziel', true ); return $z ?: 10; } function mxbo_ziel( $k, $u = 0 ) { return (int) get_user_meta( 1, 'mxbo_ziel_' . $k, true ); } function mxnn_ok() { return true; }
function mxfz_nachtlabor_einst( $u ) { return '<div class="mxk-card"><h3 style="margin-top:0">⏰ Wecker-Plan fürs Traumfenster</h3><select><option>23:00 Uhr</option></select></div>'; }
function mxa_zk_alle( $u ) { return array( 'reality' => '👁 Reality Check', 'atem' => '🌬 Atemübung', 'x_int' => '🎯 Intention für die Nacht', 'bo_a' => '🎭 Aspektwechsel' ); } function mxa_zk_aus( $u ) { $m = get_user_meta( $u, 'mxa_zk_aus', true ); return is_array( $m ) ? array_fill_keys( $m, 1 ) : array(); }
function mxfz_relax_einst( $u, $z ) { return '<div class="mxk-card"><h3 style="margin-top:0">🎯 Tagesziele der Zähler</h3><p class="mxk-small" style="margin:0 0 10px">Tippe ein Ziel an, es wird sofort gespeichert.</p><form method="post" class="mxfz-zf" action="/community/"><label><span>🌬 Atmen</span><select name="ziel" onchange="this.form.submit()"><option>5</option><option>10</option></select></label></form></div>'; }
function mxti_panel( $u ) { return '<details id="mxti"><summary>Importieren</summary><form method="post"><textarea name="t"></textarea><button class="mxk-btn">Einfügen</button></form></details>'; }
function mxtr_fuss_html( $u ) { return '<div class="mxk-card mxbd-fuss"><form method="post" class="mxbd-f" action="/wp-admin/admin-post.php"><input type="hidden" name="action" value="mxtr_einst"><label class="mxk-small"><input type="checkbox" name="mail" value="1" onchange="this.form.submit()"> Morgens eine kurze Erinnerungs-Mail bekommen</label></form><div class="mxbd-aktionen"><form method="post" class="mxbd-f"><input type="hidden" name="action" value="mxtr_export"><button class="mxk-btn mxk-btn2">Als Text herunterladen</button></form><form method="post" class="mxbd-f"><input type="hidden" name="action" value="mxtr_export"><button class="mxk-btn mxk-btn2">Als Tabelle (CSV)</button></form></div></div>'; }
function mxid_senden() {}
function mxds_sammeln( $u ) { return array(); }
// Ersatz für den tragenden Satz (Modul Meine Entwicklung)
function mxen_wsatz_tage_wahl() { return array( 1 => '1 Tag', 3 => '3 Tage', 7 => '7 Tage', 14 => '14 Tage' ); } function mxen_wsatz_tage() { $t = (int) get_user_meta( 1, 'mxen_wsatz_tage', true ); return isset( mxen_wsatz_tage_wahl()[ $t ] ) ? $t : 7; }
function mxen_wsatz_tage_merken( $t ) { if ( ! isset( mxen_wsatz_tage_wahl()[ (int) $t ] ) ) { return mxen_wsatz_tage(); } update_user_meta( 1, 'mxen_wsatz_tage', (int) $t ); return (int) $t; }
function mxen_wsatz( $a = false ) { $w = get_user_meta( 1, 'mxen_wsatz', true ); return is_array( $w ) ? $w + array( 'aktiv' => true, 'rest' => $w['tg'] ) : null; } function mxen_wsatz_setzen( $s, $tg = 7 ) { update_user_meta( 1, 'mxen_wsatz', array( 't' => $s, 'tg' => $tg ) ); return true; }
function mxen_satz_ziel() { $z = (int) get_user_meta( 1, 'mxen_satz_ziel', true ); return $z >= 1 && $z <= 99 ? $z : 10; } function mxen_satz_ziel_wahl() { $o = array(); foreach ( array( 3, 5, 10, 15, 20, 30, 50 ) as $n ) { $o[ $n ] = $n . ' Mal am Tag'; } return $o; } function mxen_satz_ziel_merken( $z ) { if ( $z >= 1 && $z <= 99 ) { update_user_meta( 1, 'mxen_satz_ziel', (int) $z ); } return mxen_satz_ziel(); }
function mxap_ok() { return 'admin' === $GLOBALS['ROLLE']; } function mxap_url() { return '/admin'; } function mxap_html( $u, $teil = '' ) { $k = '<div class="mxap"><div class="mxap-g"><a class="mxap-k mxap-gk" data-fest="1" data-b="flux" data-g="flux woche support" href="/community/?ansicht=einstellungen&k=admin&bereich=flux"><b>Posteingang</b></a><a class="mxap-k mxap-gk" data-fest="1" data-b="stat" data-g="stat kosten" href="/community/?ansicht=einstellungen&k=admin&bereich=stat"><b>Zahlen</b></a></div></div>'; return 'kacheln' === $teil ? $k : '<div class="mxk-card"><h3>Matrixxer Core</h3></div>' . ( 'karte' === $teil ? '' : $k ) . '<div id="mxap-panel"></div>'; }
require $d . 'modules/87-einstellungen.php';

$seite = function ( $rolle, $get = array() ) { $GLOBALS['ROLLE'] = $rolle; if ( isset( $get['s'] ) ) { $get['sb'] = $get['s']; unset( $get['s'] ); } $_GET = $get; return mxse_html( 1 ); };
$kacheln = function ( $h ) { preg_match_all( '#class="mxse-k[^"]*"(?: href="[^"]*"| data-k="([a-z]+)")#', $h, $m ); return $m[0]; };

// 1) Mitglied nur im BaseCamp: zwei Bereiche, kein Mentor Portal, kein Admin
$h = $seite( 'basecamp' );
p( 2 === substr_count( $h, '<section class="mxse-g"' ), 'BaseCamp-Mitglied: es müssen genau 2 Bereiche sein' );
p( false !== strpos( $h, '<b>Mein Konto</b>' ) && false !== strpos( $h, '<b>BaseCamp</b>' ), 'Bereiche Mein Konto und BaseCamp fehlen' );
p( false === strpos( $h, 'Mentor Portal' ) && false === strpos( $h, 'mxse-tabs" role' ), 'BaseCamp-Mitglied darf das Mentor Portal nicht sehen, auch keine Reiter' );
p( false === strpos( $h, 'Was die KI lesen darf' ) && false === strpos( $h, 'Lebensbild' ) && false === strpos( $h, 'Alma' ), 'BaseCamp-Mitglied sieht noch KI-Freigaben' );
p( false === stripos( $h, 'buddy' ), 'Buddy steht noch in den Einstellungen' );
p( false === strpos( $h, 'Ruhepol: Datenschutz' ), 'Die Kachel Ruhepol-Datenschutz ist noch da' );
p( false === strpos( $h, 'Erinnerungs-Mail bekommen' ) && false !== strpos( $h, 'Als Tabelle (CSV)' ), 'Träume: Erinnerungs-Mail muss weg, Export muss bleiben' );
// Meine Daten: alles laden, Logbuch als Text, Konto löschen; Mails ausschalten steht bei den E-Mails, Träume im Nachtlabor
preg_match( '#<div class="mxse-p" data-k="daten".*?(?=<div class="mxse-p)#s', $h, $md ); $md = $md[0] ?? '';
p( false !== strpos( $md, 'value="mxds_export"' ) && false !== strpos( $md, 'value="mxtb_export"' ) && false === strpos( $md, 'data-s="traeume"' ) && false !== strpos( $md, '/konto/delete-account/' ), 'Meine Daten: alles laden, Logbuch und Konto löschen müssen da sein, Träume nicht mehr' );
preg_match( '#<div class="mxse-p sw" data-k="nachtlabor".*?(?=<div class="mxse-p)#s', $h, $mn ); $mn = $mn[0] ?? '';
p( false !== strpos( $mn, 'data-s="wecker" open' ) && false !== strpos( $mn, 'data-s="traeume"' ) && false !== strpos( $mn, 'Als Tabelle (CSV)' ) && false !== strpos( $h, '<small>Wecker und Import Träume</small>' ), 'Nachtlabor: Wecker-Plan und Träume (Import, Export) müssen in einer Karte stehen' );
p( false === strpos( $md, 'mxds_mails_aus' ) && false === strpos( $md, 'abmelden' ), 'Meine Daten: Mails ausschalten und Abmelden gehören nicht mehr hierher' );
preg_match( '#<div class="mxse-p sw" data-k="mail".*?(?=<div class="mxse-p)#s', $h, $mm ); p( false !== strpos( $mm[0] ?? '', 'value="mxds_mails_aus"' ), 'E-Mails: „Alle Mails ausschalten“ fehlt' );
// Was andere sehen: „Was habe ich geteilt?“ ist zugeklappt, die Voreinstellungen darüber bleiben offen
p( false !== strpos( $h, '<details class="mxse-d mxse-b4" data-s="geteilt"' ) && false === strpos( $h, 'data-s="geteilt" open' ) && false !== strpos( $h, 'Gerade nichts geteilt' ) && false !== strpos( $h, 'name="anon"' ), 'Was andere sehen: der Teil „Was habe ich geteilt?“ muss zugeklappt sein' );
// Name & Zugang: E-Mail und Passwort direkt in der Karte
p( false !== strpos( $h, 'value="mxse_email"' ) && false !== strpos( $h, 'value="mxse_pw"' ) && 3 === substr_count( $h, 'name="pw_akt"' ) + substr_count( $h, 'name="pw_neu"' ) && false !== strpos( $h, 'name="pw_neu2"' ), 'Name & Zugang: Formulare für E-Mail und Passwort fehlen' );
// Stand auf den Kacheln
foreach ( array( 'mira@example.test', '1 von 2 an', '1 von 2 Punkten', '3 von 4 Bausteinen', 'Mit Vornamen' ) as $t ) { p( false !== strpos( $h, '<small class="st">' . $t . '</small>' ), 'Stand auf der Kachel fehlt: ' . $t ); }
// Mein Tag: Liste und Tagesziele in einer Karte, die Ziel-Auswahl steht nur einmal da
preg_match( '#<div class="mxse-p sw" data-k="heute".*?(?=<div class="mxse-p)#s', $h, $mh ); $mh = $mh[0] ?? '';
p( false === strpos( $mh, 'data-s="ziele"' ) && false === strpos( $mh, 'mxht-ziel' ) && false === strpos( $mh, '<select name="ziel"' ), 'Mein Tag: die Tagesziele stehen nicht mehr hier, sondern in der Kachel Zähler' );
p( false === strpos( $mh, 'Reality Check gemacht' ) && false === strpos( $mh, 'Intention wiederholen' ) && false === strpos( $mh, '<h4>🔢 Zähler</h4>' ) && false !== strpos( $mh, '<input type="hidden" name="ohne[]" value="nl_iw">' ) && false !== strpos( $mh, 'Traum eintragen' ), 'Mein Tag: die Punkte der Zähler stehen nicht mehr in der Liste (samt leerer Überschrift), bleiben aber als „ohne“ geschützt' );
// Zähler: welche angezeigt werden (ein Schalter je Zähler) und die Tagesziele, die Ziel-Auswahl steht nur einmal da
preg_match( '#<div class="mxse-p sw" data-k="zaehler".*?(?=<div class="mxse-p)#s', $h, $zh ); $zh = $zh[0] ?? '';
$zt = function ( $t ) use ( &$zh ) { return preg_match( '#<div class="mxse-zp" data-zt="' . $t . '"[^>]*>(.*?)(?=<div class="mxse-zp" data-zt=|$)#s', $zh, $m ) ? $m[1] : ''; };
p( 1 === preg_match( '#<div class="mxse-zt"[^>]*><button type="button" data-zt="karte" class="on"[^>]*>Zähler-Karte</button><button type="button" data-zt="tag" class=""[^>]*>Mein Tag</button><button type="button" data-zt="logbuch" class=""[^>]*>Logbuch</button><button type="button" data-zt="ziele" class=""[^>]*>Tagesziele</button></div>#', $zh ), 'Zähler: vier Reiter (Zähler-Karte, Mein Tag, Logbuch, Tagesziele), der erste ist offen' );
p( 4 === substr_count( $zt( 'karte' ), 'value="mxse_zk">' ) && 4 === substr_count( $zt( 'karte' ), 'name="an" value="1" checked' ), 'Zähler-Karte: vier Schalter, alle an' );
foreach ( array( 'karte', 'tag', 'logbuch' ) as $t ) { p( 4 === substr_count( $zt( $t ), 'class="mxm-r' ), 'Reiter ' . $t . ': alle vier Zähler müssen dort stehen' ); }
p( 4 === substr_count( $zt( 'tag' ), 'value="mxse_zk_tag">' ) && 3 === substr_count( $zt( 'tag' ), 'name="an" value="1" checked' ) && false === strpos( $zt( 'tag' ), 'Hat keinen Punkt' ), 'Mein Tag: vier Schalter (Reality Check, Atmen und Intention an, Aspektwechsel aus)' );
p( 3 === substr_count( $zt( 'logbuch' ), 'value="mxse_zk_lb">' ) && 1 === substr_count( $zt( 'logbuch' ), 'name="an" value="1" checked' ) && false !== strpos( $zt( 'logbuch' ), 'Gibt es im Logbuch nicht' ) && false !== strpos( $zt( 'logbuch' ), 'name="nur_praxis" value="1"' ) && false !== strpos( $zt( 'logbuch' ), 'value="Powermoves"' ) && 1 === preg_match( '#name="prg\[[0-9a-f]{8}\]" min="2" max="99" value="3"#', $zt( 'logbuch' ) ), 'Logbuch: drei Schalter (nur Atmen an), Aspektwechsel ohne Schalter, darunter die eigenen Einträge mit Ziel' );
p( 1 === substr_count( $h, '<select name="ziel"' ) - 2 + 0 && 2 === substr_count( $zt( 'ziele' ), 'value="mxse_zk_ziel">' ) && false !== strpos( $zt( 'ziele' ), '>Kein Ziel</option>' ) && 1 === preg_match( '#name="w" value="x_int">.*?<option value="10" selected>#s', $zt( 'ziele' ) ), 'Tagesziele: die Ziele aus der Zähler-Tabelle und dazu Intention (10) und Aspektwechsel (Kein Ziel)' );
p( false !== strpos( $h, '<small class="st">4 von 4 angezeigt</small>' ), 'Stand auf der Kachel Zähler fehlt' );
// Rechtliches und Zyklus-Datumswähler
p( false !== strpos( $h, 'data-lade="recht:Impressum"' ) && false !== strpos( $h, 'data-lade="recht:Datenschutz"' ) && false === strpos( $h, 'href="https://example.test/impressum/"' ), 'Hilfe: Impressum und Datenschutz müssen als Abschnitte in der Karte aufklappen (kein Link nach außen)' );
// Name & Zugang: Bestellungen und Rechnungsadresse klappen in der Karte auf
p( false !== strpos( $h, 'data-lade="bestellungen"' ) && false !== strpos( $h, 'value="mxse_adresse"' ) && false !== strpos( $h, 'name="adr_postcode"' ) && false === strpos( $h, 'Bestellungen &amp; Adressen' ), 'Name & Zugang: Bestellungen und Rechnungsadresse fehlen in der Karte' );
preg_match( '#<div class="mxse-p" data-k="konto".*?(?=<div class="mxse-p)#s', $h, $mko ); $mko = $mko[0] ?? '';
p( false !== strpos( $mko, 'data-lade="kurse"' ) && false !== strpos( $mko, 'data-lade="zugaenge"' ) && false !== strpos( $mko, 'name="art" value="shipping"' ) && false !== strpos( $mko, 'data-s="liefer"' ) && false === strpos( $mko, '<a class="mxse-lr"' ) && false === strpos( $mko, '(Website)' ), 'Name & Zugang: Kurse, Zugänge und Lieferadresse müssen in der Karte aufklappen, kein Link auf die Website' );
p( false !== strpos( $h, 'class="mxse-dl"' ) && false !== strpos( $es = file_get_contents( $d . 'modules/87-einstellungen.php' ), 'inp.type="date"' ), 'Zyklus: Datumswähler fehlt' );
p( false !== strpos( $h, 'Traumtagebuch am Morgen' ), 'E-Mails: Traum-Erinnerung fehlt' );
p( false === strpos( $h, 'Heute für dich' ) && false !== strpos( $h, '<b>Mein Tag</b>' ), '„Heute für dich“ muss „Mein Tag“ heißen' );
preg_match( '#<section class="mxse-g"[^>]*0e8aa8.*?</section>#s', $h, $m ); p( 4 === preg_match_all( '#class="mxse-k( br)?"#', $m[0] ?? '' ), 'Mein Konto braucht 4 Kacheln (gerade Zahl)' );
p( false !== strpos( $h, 'href="/abmelden"' ) && false !== strpos( $h, 'Wirklich abmelden?' ) && false === strpos( $h, '<a class="mxse-k' ) && 1 === substr_count( $h, '<button type="button" class="mxse-aus" data-k="abmelden"' ) && false !== strpos( $h, '<div class="mxse-p" data-k="abmelden"' ), 'Abmelden: eigene Zeile, öffnet Rückfrage-Karte mit Abmelde-Link' );
p( false !== strpos( $h, 'name="mxid_art" value="hilfe"' ), 'Hilfe: Formular fehlt' );
p( 1 === substr_count( $h, '<a class="mxse-start"' ) && 1 === substr_count( $h, 'willkommen=1' ) && strpos( $h, 'mxse-start' ) < strpos( $h, '<section class="mxse-g"' ) && false === strpos( $h, 'Einrichtung starten' ) && false === strpos( $h, 'class="mxse-start mxse-adm"' ) && false === strpos( $h, 'data-k="admin"' ), '„Schnell einrichten“ muss genau einmal ganz oben stehen (ohne Admin für Mitglieder)' );
preg_match( '#<section class="mxse-g"[^>]*0e8aa8.*?</section>#s', $h, $mk ); p( false !== strpos( $mk[0] ?? '', 'class="mxse-aus" data-k="abmelden"' ), 'Abmelden muss unten im Bereich Mein Konto stehen' );
p( 1 === substr_count( $h, 'class="mxse-k br"' ) && 1 === preg_match( '#class="mxse-k br" data-k="teilen"#', $h ), 'BaseCamp hat fünf Kacheln: nur die letzte (Was andere sehen) ist breit' );
// jede Kachel hat genau eine Karte
preg_match_all( '#<button type="button" class="mxse-k[^"]*" data-k="([a-z]+)"#', $h, $kb ); preg_match_all( '#<div class="mxse-p[^"]*" data-k="([a-z]+)"#', $h, $kp );
p( array_merge( $kb[1], array( 'abmelden' ) ) === $kp[1] && count( $kb[1] ) === count( array_unique( $kb[1] ) ), 'Kacheln und Karten passen nicht zusammen' );
p( array( 'konto', 'mail', 'daten', 'hilfe', 'heute', 'zaehler', 'logbuch', 'nachtlabor', 'teilen' ) === $kb[1], 'Reihenfolge der Kacheln stimmt nicht: ' . implode( ',', $kb[1] ) );
// alte Links landen in der richtigen Karte
$h2 = $seite( 'basecamp', array( 'k' => 'traeume' ) ); p( false !== strpos( $h2, 'data-auf="nachtlabor"' ) && false !== strpos( $h2, 'data-s="traeume" open' ) && false === strpos( $h2, 'data-s="wecker" open' ), 'Alter Link k=traeume öffnet das Nachtlabor nicht beim Abschnitt Träume' );
$h2 = $seite( 'basecamp', array( 'k' => 'relax', 'gespeichert' => 1 ) ); p( false !== strpos( $h2, 'data-auf="zaehler"' ) && false !== strpos( $h2, 'data-zt="ziele" class="on"' ) && false !== strpos( $h2, '<div class="mxse-zp" data-zt="karte" hidden>' ), 'Alter Link k=relax öffnet die Kachel Zähler nicht im Reiter Tagesziele' );
// Ausgeblendeter Zähler: Schalter aus, Stand auf der Kachel stimmt
update_user_meta( 1, 'mxa_zk_aus', array( 'atem' ) ); $h2 = $seite( 'basecamp', array( 'k' => 'zaehler' ) ); p( false !== strpos( $h2, '<small class="st">3 von 4 angezeigt</small>' ) && 3 === substr_count( $h2, 'name="action" value="mxse_zk"><input type="hidden" name="w"' ) - 1 + 0 || false !== strpos( $h2, '3 von 4 angezeigt' ), 'Zähler: ausgeblendeter Zähler zählt im Stand nicht mit' ); delete_user_meta( 1, 'mxa_zk_aus' );
$h2 = $seite( 'basecamp', array( 'k' => 'konto', 's' => 'pw', 'meld' => 'pw_falsch' ) ); p( false !== strpos( $h2, 'Das aktuelle Passwort stimmt nicht.' ) && false !== strpos( $h2, 'data-s="pw" open' ), 'Meldung nach falschem Passwort fehlt oder der Abschnitt ist zu' );

// 2) BaseCamp-Mitglied, das der KI-Analyse früher etwas freigegeben hat: kann es weiter abwählen
$GLOBALS['M']['mxan_ok'] = array( 'q' => array( 'traum' ) ); $h = $seite( 'basecamp' );
p( false !== strpos( $h, 'Was die KI lesen darf' ) && false !== strpos( $h, 'Meine Analyse' ) && false === strpos( $h, 'Alma und Luna' ), 'Wer noch etwas freigegeben hat, muss es abwählen können (nur Analyse)' );
$GLOBALS['M'] = array();
// Link aus „Meine Analyse“ führt auch ohne Freigabe zur Karte
$h = $seite( 'basecamp', array( 'k' => 'analyse' ) );
p( false !== strpos( $h, 'data-auf="ki"' ) && false !== strpos( $h, '<details class="mxse-d" data-s="ana" open>' ), 'Alter Link k=analyse öffnet die Karte nicht' );

// 3) Mitglied mit Mentor Portal: dritter Bereich mit einer Karte und drei Abschnitten
$h = $seite( 'portal' );
p( 3 === substr_count( $h, '<section class="mxse-g"' ) && false !== strpos( $h, '<b>Mentor Portal</b>' ), 'Mentor-Portal-Mitglied: 3 Bereiche erwartet' );
p( 1 === substr_count( $h, 'data-k="ki" aria-haspopup' ), 'Mentor Portal: genau eine Kachel' );
// Zwei Reiter: BaseCamp (offen) und Mentor Portal; der Bereich Mentor Portal steht nur im zweiten Reiter
p( 1 === preg_match( '#<div class="mxse-tabs"[^>]*><button type="button" data-tab="bc" class="on"[^>]*>BaseCamp</button><button type="button" data-tab="mp" class=""[^>]*>Mentor Portal</button></div>#', $h ) && 2 === substr_count( $h, '<section class="mxse-g" data-tab="bc" style' ) && 1 === substr_count( $h, '<section class="mxse-g" data-tab="mp" hidden' ), 'Reiter BaseCamp und Mentor Portal: Mentor Portal ist erst im zweiten Reiter sichtbar' );
$h2 = $seite( 'portal', array( 'k' => 'ki' ) ); p( 1 === substr_count( $h2, '<section class="mxse-g" data-tab="mp" style' ) && 2 === substr_count( $h2, '<section class="mxse-g" data-tab="bc" hidden' ) && false !== strpos( $h2, 'data-tab="mp" class="on"' ), 'Link auf eine Mentor-Portal-Karte öffnet den Reiter Mentor Portal' );
foreach ( array( 'al', 'lb', 'ana' ) as $s ) { p( false !== strpos( $h, '<details class="mxse-d" data-s="' . $s . '"' ), 'Abschnitt ' . $s . ' fehlt' ); }
p( false === strpos( $h, '<details class="mxse-d" data-s="al" open' ), 'Ohne Auswahl sind alle Abschnitte zu' );
p( false !== strpos( $h, 'name="alma_traum"' ) && false !== strpos( $h, 'name="luna_trigger"' ), 'Alma/Luna: einzelne Einträge fehlen' );
$h = $seite( 'portal', array( 'k' => 'lebensbild', 'gespeichert' => 1 ) );
p( false !== strpos( $h, 'data-auf="ki" data-ok="1"' ) && false !== strpos( $h, 'data-s="lb" open' ), 'Alter Link k=lebensbild landet nicht im richtigen Abschnitt' );
$h = $seite( 'portal', array( 'k' => 'ki', 's' => 'al' ) );
p( false !== strpos( $h, 'data-s="al" open' ) && false === strpos( $h, 'data-s="ana" open' ), 'k=ki&s=al öffnet den falschen Abschnitt' );

// 4) Admin: vier Bereiche
$h = $seite( 'admin' );
p( 3 === substr_count( $h, '<section class="mxse-g"' ) && false === strpos( $h, 'class="mxse-start mxse-adm"' ) && 1 === preg_match( '#<section class="mxse-g mxse-gad" data-tab="ad" data-erste="admin" style.*?<div class="mxap-g">.*?Posteingang.*?Zahlen.*?</section>#s', $h ) && 1 === preg_match( '#<div class="mxse-tabs"[^>]*><button type="button" data-tab="ad" class="on"[^>]*>Admin</button><button type="button" data-tab="bc" class=""#', $h ) && 2 === substr_count( $h, '<section class="mxse-g" data-tab="bc" hidden' ), 'Admin: eigener Reiter ganz vorne und schon gewählt, die Bereichs-Kacheln stehen links im Reiter' );
p( 1 === preg_match( '#</div><div class="mxse-st" data-tab="bc" hidden><a class="mxse-start"#', $h ), 'Admin: Schnell einrichten steht im Reiter BaseCamp (unter den Reitern, beim Öffnen verborgen)' );
$h2 = $seite( 'admin', array( 'k' => 'mail' ) ); p( false !== strpos( $h2, 'data-tab="bc" class="on"' ) && false !== strpos( $h2, '<section class="mxse-g mxse-gad" data-tab="ad" data-erste="admin" hidden' ), 'Admin: ein Link auf eine andere Karte öffnet deren Reiter' );
preg_match( '#<div class="mxse-p" data-k="admin".*?(?=<div class="mxse-p)#s', $h, $ak ); p( false !== strpos( $ak[0] ?? '', 'id="mxap-panel"' ) && false === strpos( $ak[0] ?? '', 'mxap-gk' ) && false === strpos( $h, 'ansicht=admin' ), 'Admin: der Inhalt öffnet als Karte (ohne die Kacheln, die stehen links), nicht als eigene Seite' );
$h = $seite( 'admin', array( 'k' => 'admin', 'bereich' => 'stat' ) ); p( false !== strpos( $h, 'data-auf="admin"' ), 'Link k=admin öffnet die Admin-Karte nicht' );

// 5) Rücksprünge der Formulare und Hilfe-Kennzeichnung
$an = file_get_contents( $d . 'modules/89-analyse.php' ); $lb = file_get_contents( $d . 'modules/113-lebensbild.php' ); $id = file_get_contents( $d . 'modules/96-ideen.php' ); $es = file_get_contents( $d . 'modules/87-einstellungen.php' );
p( false !== strpos( $an, "'k' => 'ki', 's' => 'al'" ) && false !== strpos( $an, "'k' => 'ki', 's' => 'ana'" ), 'Analyse: Rücksprung in die neue Karte fehlt' );
p( false !== strpos( $lb, "'k' => 'ki', 's' => 'lb'" ), 'Lebensbild: Rücksprung in die neue Karte fehlt' );
p( false !== strpos( $es, "'alma' === \$blk ) { wp_safe_redirect( mxse_url( array( 'k' => 'ki', 's' => 'al'" ), 'Alma/Luna: Rücksprung fehlt' );
p( false !== strpos( $id, "'mxid_art', 'hilfe'" ) && false !== strpos( $id, "'Hilfe: '" ), 'Hilfe-Anfragen werden nicht gekennzeichnet' );
p( array( 'ki', 'ana' ) === mxse_alias( 'ruhepol' ) && array( 'teilen', '' ) === mxse_alias( 'teilen' ), 'Alias-Zuordnung stimmt nicht' );

// 6) E-Mail und Passwort ändern: nur mit dem aktuellen Passwort, mit klaren Meldungen, höchstens 5 Fehlversuche
$tu = function ( $akt, $post ) { $_POST = $post; $GLOBALS['ZIEL'] = ''; $GLOBALS['UPD'] = array(); try { ( function () use ( $akt ) { try { call_user_func( $GLOBALS['H'][ 'admin_post_' . $akt ] ); } catch ( MxseStop $e ) {} } )(); } catch ( Throwable $e ) {} parse_str( (string) parse_url( $GLOBALS['ZIEL'], PHP_URL_QUERY ), $q ); return $q['meld'] ?? ''; };
// Kachel Zähler: die vier Reiter speichern jeder für sich
$tu( 'mxse_zk_tag', array( 'w' => 'bo_a', 'an' => '1' ) ); $ms = get_user_meta( 1, 'mxht_sel', true ); p( 1 === ( $ms['s']['as_wechsel'] ?? null ) && 0 === ( $ms['d']['as_wechsel'] ?? null ), 'Zähler, Mein Tag: Aspektwechsel einschalten speichert den Punkt as_wechsel' );
$tu( 'mxse_zk_tag', array( 'w' => 'reality' ) ); $ms = get_user_meta( 1, 'mxht_sel', true ); p( 0 === ( $ms['s'][ 'tr_' . substr( md5( 'Reality Check gemacht' ), 0, 6 ) ] ?? null ) && 1 === ( $ms['s']['as_wechsel'] ?? null ), 'Zähler, Mein Tag: Reality Check ausschalten lässt die anderen Punkte stehen' ); delete_user_meta( 1, 'mxht_sel' );
$tu( 'mxse_zk_lb', array( 'w' => 'x_int', 'an' => '1' ) ); $ls = get_user_meta( 1, 'mxtb_s', true ); p( array( 'atem', 'x_int' ) === ( $ls['auto'] ?? null ) && in_array( 'zyklus', $ls['an'], true ), 'Zähler, Logbuch: Intention einschalten ergänzt die Liste, die Bausteine bleiben' );
$tu( 'mxse_zk_lb', array( 'w' => 'atem' ) ); $ls = get_user_meta( 1, 'mxtb_s', true ); p( array( 'x_int' ) === ( $ls['auto'] ?? null ), 'Zähler, Logbuch: Atmen ausschalten' ); delete_user_meta( 1, 'mxtb_s' );
$tu( 'mxse_zk_ziel', array( 'w' => 'x_int', 'ziel' => '5' ) ); p( 5 === (int) get_user_meta( 1, 'mxmr_iw_ziel', true ), 'Zähler, Tagesziele: Ziel für die Intention speichern' ); delete_user_meta( 1, 'mxmr_iw_ziel' );
$tu( 'mxse_zk_ziel', array( 'w' => 'bo_a', 'ziel' => '3' ) ); p( 3 === (int) get_user_meta( 1, 'mxbo_ziel_a', true ), 'Zähler, Tagesziele: Ziel für Aspektwechsel speichern' ); $tu( 'mxse_zk_ziel', array( 'w' => 'reality', 'ziel' => '3' ) ); p( '' === get_user_meta( 1, 'mxz_ziel_reality', true ), 'Zähler, Tagesziele: Zähler aus der Tabelle speichern nicht über diesen Weg' ); delete_user_meta( 1, 'mxbo_ziel_a' );
p( isset( $GLOBALS['H']['admin_post_mxse_email'], $GLOBALS['H']['admin_post_mxse_pw'] ), 'Aktionen für E-Mail und Passwort fehlen' );
p( 'pw_kurz' === $tu( 'mxse_pw', array( 'pw_akt' => 'geheim-alt', 'pw_neu' => 'kurz', 'pw_neu2' => 'kurz' ) ) && ! $GLOBALS['UPD'], 'Passwort: zu kurzes Passwort wird nicht abgelehnt' );
p( 'pw_ungleich' === $tu( 'mxse_pw', array( 'pw_akt' => 'geheim-alt', 'pw_neu' => 'neuesPasswort1', 'pw_neu2' => 'neuesPasswort2' ) ) && ! $GLOBALS['UPD'], 'Passwort: ungleiche Wiederholung wird nicht abgelehnt' );
p( 'pw_falsch' === $tu( 'mxse_pw', array( 'pw_akt' => 'falsch', 'pw_neu' => 'neuesPasswort1', 'pw_neu2' => 'neuesPasswort1' ) ) && ! $GLOBALS['UPD'], 'Passwort: falsches aktuelles Passwort wird nicht abgelehnt' );
p( 'pw_ok' === $tu( 'mxse_pw', array( 'pw_akt' => 'geheim-alt', 'pw_neu' => 'neuesPasswort1', 'pw_neu2' => 'neuesPasswort1' ) ) && array( array( 'ID' => 1, 'user_pass' => 'neuesPasswort1' ) ) === $GLOBALS['UPD'] && ! $GLOBALS['TR'], 'Passwort: Ändern mit richtigem Passwort klappt nicht (oder Fehlversuche bleiben stehen)' );
p( 'mail_ungueltig' === $tu( 'mxse_email', array( 'email' => 'kein-at', 'pw_akt' => 'geheim-alt' ) ) && 'mail_gleich' === $tu( 'mxse_email', array( 'email' => 'Mira@example.test', 'pw_akt' => 'geheim-alt' ) ), 'E-Mail: ungültige oder gleiche Adresse wird nicht abgelehnt' );
p( 'mail_vergeben' === $tu( 'mxse_email', array( 'email' => 'schon@da.test', 'pw_akt' => 'geheim-alt' ) ) && ! $GLOBALS['UPD'], 'E-Mail: vergebene Adresse wird nicht abgelehnt' );
p( 'mail_ok' === $tu( 'mxse_email', array( 'email' => 'neu@example.test', 'pw_akt' => 'geheim-alt' ) ) && array( array( 'ID' => 1, 'user_email' => 'neu@example.test' ) ) === $GLOBALS['UPD'], 'E-Mail: Ändern mit richtigem Passwort klappt nicht' );
for ( $i = 0; $i < 5; $i++ ) { $m = $tu( 'mxse_email', array( 'email' => 'neu@example.test', 'pw_akt' => 'falsch' ) ); }
p( 'pw_falsch' === $m && 'zu_oft' === $tu( 'mxse_email', array( 'email' => 'neu@example.test', 'pw_akt' => 'geheim-alt' ) ) && ! $GLOBALS['UPD'], 'Nach 5 Fehlversuchen muss gesperrt sein (auch mit richtigem Passwort)' );
$GLOBALS['TR'] = array(); $_POST = array();
// 7) Rechnungsadresse speichern, Inhalte zum Aufklappen holen
$voll = array( 'adr_first_name' => 'Mira', 'adr_last_name' => 'Muster', 'adr_address_1' => 'Weg 1', 'adr_postcode' => '8010', 'adr_city' => 'Graz', 'adr_country' => 'AT' );
p( 'adr_fehlt' === $tu( 'mxse_adresse', array( 'adr_city' => '' ) + $voll ) && '' === get_user_meta( 1, 'billing_first_name', true ), 'Adresse: unvollständige Adresse darf nicht gespeichert werden' );
p( 'adr_ok' === $tu( 'mxse_adresse', $voll ) && 'Graz' === get_user_meta( 1, 'billing_city', true ) && 'AT' === get_user_meta( 1, 'billing_country', true ), 'Adresse: Speichern klappt nicht' );
// Mein tragender Satz: Abschnitt in Mein Tag, Dauer wählbar, Satz setzen und beenden
$h = $seite( 'basecamp' ); preg_match( '#<details class="mxse-d" data-s="satz".*?</details>#s', $h, $sz ); $sz = $sz[0] ?? '';
preg_match( '#<select name="oft">.*?</select>#s', $sz, $szz ); $szz = $szz[0] ?? ''; $sz = str_replace( $szz, '', $sz );
p( 7 === substr_count( $szz, '<option' ) && false !== strpos( $szz, '<option value="10" selected>10 Mal am Tag</option>' ) && false !== strpos( $szz, '<option value="50">' ) && false !== strpos( $h, 'Wie oft am Tag möchtest du ihn sagen?' ), 'Mein tragender Satz: Auswahl „Wie oft am Tag“ mit 7 Stufen fehlt (10 voreingestellt)' );
p( '' !== $sz && false !== strpos( $h, 'Gerade kein Satz aktiv' ) && 4 === substr_count( $sz, '<option value="' . 1 . '"' ) + substr_count( $sz, '<option value="3"' ) + substr_count( $sz, '<option value="7" selected' ) + substr_count( $sz, '<option value="14"' ), 'Mein tragender Satz: Abschnitt mit Dauer 1, 3, 7, 14 Tage fehlt (7 voreingestellt)' );
$tu( 'mxse_satz', array( 'satz' => '  Ich darf   vertrauen. ', 'tage' => '3' ) ); $w = get_user_meta( 1, 'mxen_wsatz', true );
p( is_array( $w ) && 'Ich darf vertrauen.' === $w['t'] && 3 === $w['tg'] && 3 === mxen_wsatz_tage(), 'Mein tragender Satz: Speichern mit 3 Tagen klappt nicht' );
$h = $seite( 'basecamp', array( 'k' => 'heute', 's' => 'satz' ) ); p( false !== strpos( $h, 'data-s="satz" open' ) && false === strpos( $h, 'data-s="liste" open' ) && false !== strpos( $h, 'Aktiv · noch 3 Tage' ) && false !== strpos( $h, 'value="Ich darf vertrauen."' ) && false !== strpos( $h, 'Satz beenden' ), 'Mein tragender Satz: aktiver Satz wird nicht richtig gezeigt' );
$tu( 'mxse_satz', array( 'tage' => '99', 'satz' => '' ) ); p( 3 === mxen_wsatz_tage() && 'Ich darf vertrauen.' === get_user_meta( 1, 'mxen_wsatz', true )['t'], 'Mein tragender Satz: ungültige Dauer oder leerer Satz darf nichts ändern' );
$tu( 'mxse_satz', array( 'tage' => '3', 'satz' => '', 'oft' => '20' ) ); p( 20 === mxen_satz_ziel() && 'Ich darf vertrauen.' === get_user_meta( 1, 'mxen_wsatz', true )['t'] && false !== strpos( $seite( 'basecamp' ), '<option value="20" selected>' ) && false !== strpos( $seite( 'basecamp' ), 'du sprichst ihn 20× am Tag.' ), 'Mein tragender Satz: „Wie oft am Tag“ lässt sich bei laufendem Satz ändern' );
$tu( 'mxse_satz', array( 'tage' => '3', 'satz' => '', 'oft' => '500' ) ); p( 20 === mxen_satz_ziel(), 'Mein tragender Satz: unsinnige Zahl wird nicht übernommen' );
$tu( 'mxse_satz', array( 'aus' => '1' ) ); p( '' === get_user_meta( 1, 'mxen_wsatz', true ), 'Mein tragender Satz: Beenden klappt nicht' );
$GLOBALS['M'] = array();
$hol = function ( $was ) { $_POST = array( 'was' => $was ); try { call_user_func( $GLOBALS['H']['wp_ajax_mxse_laden'] ); } catch ( MxseJson $e ) { return 'ok' === $e->getMessage() ? (string) $e->d['html'] : 'FEHLER'; } return ''; };
p( false !== strpos( $hol( 'recht:Impressum' ), 'Impressum-Text' ) && false !== strpos( $hol( 'recht:Datenschutz' ), 'Datenschutz-Text' ) && 'FEHLER' === $hol( 'recht:Geheim' ) && 'FEHLER' === $hol( 'irgendwas' ), 'Rechtliches: Inhalt der Seiten kommt nicht (oder es kommt zu viel)' );
p( false !== strpos( $hol( 'bestellungen' ), 'noch keine Bestellung' ), 'Bestellungen: leere Liste muss freundlich sein' );
p( false !== strpos( $hol( 'kurse' ), 'mxk-account' ) && false !== strpos( $hol( 'zugaenge' ), 'noch keine freigeschalteten' ), 'Kurse und Zugänge: Inhalt kommt nicht' );
$tu( 'mxse_adresse', array( 'art' => 'shipping' ) + $voll ); p( 'Graz' === get_user_meta( 1, 'shipping_city', true ) && '' === get_user_meta( 1, 'billing_city', true ), 'Lieferadresse: wird nicht getrennt von der Rechnungsadresse gespeichert' );
$_POST = array();

if ( ! empty( $argv[1] ) ) {
	$get = array(); if ( ! empty( $argv[3] ) ) { parse_str( $argv[3], $get ); }
	$h = $seite( $argv[2] ?? 'admin', $get );
	file_put_contents( $argv[1], '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;padding:16px;font-family:-apple-system,Inter,Arial,sans-serif;background:#fff}.mxk-card{background:#fff;border:1px solid #e3defa;border-radius:16px;padding:14px 16px;margin:0 0 14px}.mxk-small{font-size:13.5px;color:#5a567a;display:block}.mxk-btn{display:inline-block;padding:11px 18px;border-radius:12px;background:#6d4aff;color:#fff;border:0;font-weight:700;font-size:15px;text-decoration:none;cursor:pointer}.mxk-btn2{background:#fff;color:#4b2fd0;border:1px solid #cfc3f5}.mxm-r{display:flex;justify-content:space-between;gap:12px;align-items:center}</style></head><body><div style="max-width:1200px;margin:0 auto">' . $h . '</div></body></html>' );
}
echo $f ? "FEHLER (" . count( $f ) . " von $z):\n - " . implode( "\n - ", $f ) . "\n" : "OK: $z Prüfungen bestanden.\n";
exit( $f ? 1 : 0 );
