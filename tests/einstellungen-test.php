<?php
/**
 * Feste Prüfung für „Konto & Einstellungen“. Aufruf: php tests/einstellungen-test.php
 * Läuft ohne WordPress. Prüft die drei Bereiche (Mein Konto, BaseCamp, Mentor Portal), wer das Mentor Portal sieht,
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
function add_action() {} function add_filter() {}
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
function wp_get_current_user() { return (object) array( 'display_name' => 'Mira' ); }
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
function mxht_einst_html( $u ) { return '<form method="post" action="/wp-admin/admin-post.php" class="mxht-ein"><p class="mxk-small">Was soll in deiner Liste „Heute für dich“ stehen?</p><label><input type="checkbox" name="an[]" value="a" checked><span>Traum eintragen</span></label><select name="ziel_atem"><option>Kein Ziel</option></select><button class="mxk-btn">Speichern</button></form>'; }
function mxtb_ok() { return true; } function mxtb_css() { return ''; } function mxtb_einstellungen() { return '<form method="post"><h3>Was in deinem Eintrag erscheint</h3><label><input type="checkbox" name="b[]" checked> Stimmung</label><textarea name="l"></textarea><button class="mxk-btn">Einstellungen speichern</button></form>'; }
function mxfz_nachtlabor_einst( $u ) { return '<div class="mxk-card"><h3 style="margin-top:0">⏰ Wecker-Plan fürs Traumfenster</h3><select><option>23:00 Uhr</option></select></div>'; }
function mxfz_relax_einst( $u, $z ) { return '<div class="mxk-card"><h3 style="margin-top:0">🎯 Tagesziele der Zähler</h3></div>'; }
function mxfz_ruhepol_datenschutz( $u ) { return '<div class="mxk-card"><h3>🕊 Ruhepol: Datenschutz</h3></div>'; }
function mxti_panel( $u ) { return '<details id="mxti"><summary>Importieren</summary><form method="post"><textarea name="t"></textarea><button class="mxk-btn">Einfügen</button></form></details>'; }
function mxtr_fuss_html( $u ) { return '<div class="mxk-card mxbd-fuss"><form method="post" class="mxbd-f" action="/wp-admin/admin-post.php"><input type="hidden" name="action" value="mxtr_einst"><label class="mxk-small"><input type="checkbox" name="mail" value="1" onchange="this.form.submit()"> Morgens eine kurze Erinnerungs-Mail bekommen</label></form><div class="mxbd-aktionen"><form method="post" class="mxbd-f"><input type="hidden" name="action" value="mxtr_export"><button class="mxk-btn mxk-btn2">Als Text herunterladen</button></form><form method="post" class="mxbd-f"><input type="hidden" name="action" value="mxtr_export"><button class="mxk-btn mxk-btn2">Als Tabelle (CSV)</button></form></div></div>'; }
function mxbd_modus() { return 'an'; } function mxbd_teilen_liste( $u ) { return array(); } function mxbd_pruefe_zugang() { return true; }
function mxid_senden() {}
function mxds_html() { return '<div class="mxk-card">Meine Daten</div>'; }
function mxap_ok() { return 'admin' === $GLOBALS['ROLLE']; } function mxap_url() { return '/admin'; } function mxap_html( $u ) { return '<div class="mxk-card"><h3>Admin</h3><label><input type="checkbox"> Freigabe</label></div>'; }
require $d . 'modules/87-einstellungen.php';

$seite = function ( $rolle, $get = array() ) { $GLOBALS['ROLLE'] = $rolle; $_GET = $get; return mxse_html( 1 ); };
$kacheln = function ( $h ) { preg_match_all( '#class="mxse-k[^"]*"(?: href="[^"]*"| data-k="([a-z]+)")#', $h, $m ); return $m[0]; };

// 1) Mitglied nur im BaseCamp: zwei Bereiche, kein Mentor Portal, kein Admin
$h = $seite( 'basecamp' );
p( 2 === substr_count( $h, '<section class="mxse-g"' ), 'BaseCamp-Mitglied: es müssen genau 2 Bereiche sein' );
p( false !== strpos( $h, '<b>Mein Konto</b>' ) && false !== strpos( $h, '<b>BaseCamp</b>' ), 'Bereiche Mein Konto und BaseCamp fehlen' );
p( false === strpos( $h, 'Mentor Portal' ), 'BaseCamp-Mitglied darf das Mentor Portal nicht sehen' );
p( false === strpos( $h, 'Was die KI lesen darf' ) && false === strpos( $h, 'Lebensbild' ) && false === strpos( $h, 'Alma' ), 'BaseCamp-Mitglied sieht noch KI-Freigaben' );
p( false === stripos( $h, 'buddy' ), 'Buddy steht noch in den Einstellungen' );
p( false === strpos( $h, 'Ruhepol: Datenschutz' ), 'Die Kachel Ruhepol-Datenschutz ist noch da' );
p( false === strpos( $h, 'Erinnerungs-Mail bekommen' ) && false !== strpos( $h, 'Als Tabelle (CSV)' ), 'Träume: Erinnerungs-Mail muss weg, Export muss bleiben' );
p( false !== strpos( $h, 'Traumtagebuch am Morgen' ), 'E-Mails: Traum-Erinnerung fehlt' );
p( false === strpos( $h, 'Heute für dich' ) && false !== strpos( $h, '<b>Mein Tag</b>' ), '„Heute für dich“ muss „Mein Tag“ heißen' );
preg_match( '#<section class="mxse-g"[^>]*0e8aa8.*?</section>#s', $h, $m ); p( 4 === preg_match_all( '#class="mxse-k( br)?"#', $m[0] ?? '' ), 'Mein Konto braucht 4 Kacheln (gerade Zahl)' );
p( false !== strpos( $h, 'href="/abmelden"' ) && false !== strpos( $h, 'Wirklich abmelden?' ) && false === strpos( $h, '<a class="mxse-k' ), 'Abmelden: Kachel öffnet Rückfrage-Karte mit Abmelde-Link' );
p( false !== strpos( $h, 'name="mxid_art" value="hilfe"' ) && false !== strpos( $h, 'willkommen=1' ), 'Hilfe: Formular oder Einführung fehlt' );
p( false === strpos( $h, 'class="mxse-k br"' ), 'BaseCamp-Mitglied: alle Reihen müssen voll sein (keine einzelne breite Kachel)' );
// jede Kachel hat genau eine Karte
preg_match_all( '#<button type="button" class="mxse-k[^"]*" data-k="([a-z]+)"#', $h, $kb ); preg_match_all( '#<div class="mxse-p[^"]*" data-k="([a-z]+)"#', $h, $kp );
p( $kb[1] === $kp[1] && count( $kb[1] ) === count( array_unique( $kb[1] ) ), 'Kacheln und Karten passen nicht zusammen' );
p( array( 'konto', 'mail', 'hilfe', 'daten', 'heute', 'logbuch', 'nachtlabor', 'relax', 'teilen', 'traeume' ) === $kb[1], 'Reihenfolge der Kacheln stimmt nicht: ' . implode( ',', $kb[1] ) );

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
foreach ( array( 'al', 'lb', 'ana' ) as $s ) { p( false !== strpos( $h, '<details class="mxse-d" data-s="' . $s . '"' ), 'Abschnitt ' . $s . ' fehlt' ); }
p( false === strpos( $h, '<details class="mxse-d" data-s="al" open' ), 'Ohne Auswahl sind alle Abschnitte zu' );
p( false !== strpos( $h, 'name="alma_traum"' ) && false !== strpos( $h, 'name="luna_trigger"' ), 'Alma/Luna: einzelne Einträge fehlen' );
$h = $seite( 'portal', array( 'k' => 'lebensbild', 'gespeichert' => 1 ) );
p( false !== strpos( $h, 'data-auf="ki" data-ok="1"' ) && false !== strpos( $h, 'data-s="lb" open' ), 'Alter Link k=lebensbild landet nicht im richtigen Abschnitt' );
$h = $seite( 'portal', array( 'k' => 'ki', 's' => 'al' ) );
p( false !== strpos( $h, 'data-s="al" open' ) && false === strpos( $h, 'data-s="ana" open' ), 'k=ki&s=al öffnet den falschen Abschnitt' );

// 4) Admin: vier Bereiche
$h = $seite( 'admin' );
p( 4 === substr_count( $h, '<section class="mxse-g"' ) && false !== strpos( $h, 'data-k="admin"' ), 'Admin: 4 Bereiche erwartet' );
p( 1 === preg_match( '#<div class="mxse-p" data-k="admin"#', $h ), 'Admin-Karte darf keine Schalter-Optik bekommen' );

// 5) Rücksprünge der Formulare und Hilfe-Kennzeichnung
$an = file_get_contents( $d . 'modules/89-analyse.php' ); $lb = file_get_contents( $d . 'modules/113-lebensbild.php' ); $id = file_get_contents( $d . 'modules/96-ideen.php' ); $es = file_get_contents( $d . 'modules/87-einstellungen.php' );
p( false !== strpos( $an, "'k' => 'ki', 's' => 'al'" ) && false !== strpos( $an, "'k' => 'ki', 's' => 'ana'" ), 'Analyse: Rücksprung in die neue Karte fehlt' );
p( false !== strpos( $lb, "'k' => 'ki', 's' => 'lb'" ), 'Lebensbild: Rücksprung in die neue Karte fehlt' );
p( false !== strpos( $es, "'alma' === \$blk ) { wp_safe_redirect( mxse_url( array( 'k' => 'ki', 's' => 'al'" ), 'Alma/Luna: Rücksprung fehlt' );
p( false !== strpos( $id, "'mxid_art', 'hilfe'" ) && false !== strpos( $id, "'Hilfe: '" ), 'Hilfe-Anfragen werden nicht gekennzeichnet' );
p( array( 'ki', 'ana' ) === mxse_alias( 'ruhepol' ) && array( 'teilen', '' ) === mxse_alias( 'teilen' ), 'Alias-Zuordnung stimmt nicht' );

if ( ! empty( $argv[1] ) ) {
	$get = array(); if ( ! empty( $argv[3] ) ) { parse_str( $argv[3], $get ); }
	$h = $seite( $argv[2] ?? 'admin', $get );
	file_put_contents( $argv[1], '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;padding:16px;font-family:-apple-system,Inter,Arial,sans-serif;background:#fff}.mxk-card{background:#fff;border:1px solid #e3defa;border-radius:16px;padding:14px 16px;margin:0 0 14px}.mxk-small{font-size:13.5px;color:#5a567a;display:block}.mxk-btn{display:inline-block;padding:11px 18px;border-radius:12px;background:#6d4aff;color:#fff;border:0;font-weight:700;font-size:15px;text-decoration:none;cursor:pointer}.mxk-btn2{background:#fff;color:#4b2fd0;border:1px solid #cfc3f5}.mxm-r{display:flex;justify-content:space-between;gap:12px;align-items:center}</style></head><body><div style="max-width:1200px;margin:0 auto">' . $h . '</div></body></html>' );
}
echo $f ? "FEHLER (" . count( $f ) . " von $z):\n - " . implode( "\n - ", $f ) . "\n" : "OK: $z Prüfungen bestanden.\n";
exit( $f ? 1 : 0 );
