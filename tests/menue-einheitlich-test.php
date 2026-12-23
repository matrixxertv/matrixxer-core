<?php
/**
 * Einheitliches Menü (modules/124-menue-einheitlich.php), ohne WordPress:
 *   php tests/menue-einheitlich-test.php             prüft Aufbau, Ziele, gesperrte Bereiche und die Verdrahtung mit den alten Leisten
 *   MXUM_SEITE=/tmp/menue.html php tests/menue-einheitlich-test.php   schreibt dazu eine Testseite (für Bildschirmfotos in Chrome; ?o=atlas, tools, mp, mp2 öffnet eine Karte)
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL & ~E_DEPRECATED ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/x/' );
$GLOBALS['H'] = array(); $GLOBALS['ADMIN'] = true; $GLOBALS['ZUGANG'] = true;
function add_filter( $n, $cb, $p = 10, $a = 1 ) { $GLOBALS['H'][ $n ][] = $cb; } function add_action( $n, $cb, $p = 10, $a = 1 ) { $GLOBALS['H'][ $n ][] = $cb; }
function did_action( $n ) { return 1; } function is_user_logged_in() { return true; } function wp_doing_ajax() { return false; }
function current_user_can( $c ) { return $GLOBALS['ADMIN']; } function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } function wp_unslash( $s ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); } function esc_url( $s ) { return (string) $s; }
function esc_js( $s ) { return addslashes( (string) $s ); }
function home_url( $p = '' ) { return 'https://x.test' . $p; }
function mxco_url( $a = array() ) { return 'https://x.test/community/' . ( $a ? '?' . http_build_query( $a ) : '' ); }
function mxco_is_page() { return true; } function mxco_tabs_liste() { return array( 'woche' => array( '52 Wochen', mxco_url( array( 'ansicht' => 'woche' ) ) ), 'atmen' => array( 'Relax', mxco_url( array( 'ansicht' => 'atmen' ) ) ) ); }
function mxz_liste() { return array(); } function mxa_zk_zeilen( $u, $s = false ) { return '<div class="mxn-zs">ZAEHLER</div>'; } function mxa_zk_karte() { return '<div id="mxzk-ov" hidden>ZK</div>'; } function mxa_labor_sheet() { return '<div id="mxl-ov" hidden>LABOR</div>'; }
function mxa_ist_app() { return false; } function mxa_start_url() { return 'https://x.test/app/'; }
function mxdl_url() { return mxco_url( array( 'ansicht' => 'durchlauf' ) ); } function mxdl_plan( $u ) { return array( 'tot' => 19, 'ok' => 4, 'nein' => array( 1 ) ); } function mxht_abzeichen( $u ) { return '<em>14</em>'; } function mxht_items() { return array(); } function mxdl_ov_assets() { return '<script>/*mein-tag-fenster*/</script>'; }
function mxqe_ok() { return true; } function mxqe_hier() { return true; }
function mxfn_ziel( $k ) { return 'https://x.test/app/?mxfn=' . $k; } function mxfn_url() { return mxco_url( array( 'ansicht' => 'bereich' ) ); } function mxfv_kachel_link() { return mxco_url( array( 'finden' => 1 ) ); }
function mxacd_url() { return mxco_url( array( 'ansicht' => 'academy' ) ); }
function mxfrei_alle( $u ) { return array( array( '&#128302;', 'FLUX', 'Deine Frage der Woche an FLUX', '#a78bfa', 'https://x.test/flux', '' ), array( '&#129517;', 'Funktionen &amp; Neues <em class="dkb">+1</em>', 'Was es gibt und was neu ist', '#5ff0a4', '#', '' ) ); }
function mxp_ansichten() { return array( 'uebung', 'transformation', 'klartraum', 'wissen', 'analyse' ); } function mxp_ok() { return $GLOBALS['ZUGANG']; }
function mxp_menue_roh() { return array( array( '🧭', 'Übersicht', 'Alle Portale auf einen Blick', mxco_url( array( 'ansicht' => 'uebung' ) ) ), array( '🦋', 'Wandel mit Alma', 'Gespräche', mxco_url( array( 'ansicht' => 'transformation' ) ) ), array( '🌌', 'Klartraum mit Luna', 'Klartraum-Begleitung', mxco_url( array( 'ansicht' => 'klartraum' ) ) ), array( '🧠', 'AI-Mind', 'Fragen', mxco_url( array( 'ansicht' => 'wissen' ) ) ), array( '🤿', 'Deep Dive', 'Geführtes Gespräch', 'https://x.test/dd' ), array( '🔮', 'Traumdeutung', 'Träume deuten', 'https://x.test/td' ), array( '📈', 'Meine Analyse', 'Auswertung mit KI', mxco_url( array( 'ansicht' => 'analyse' ) ) ), array( '🚀', 'Astralreisen', 'Übungsreihe', 'https://x.test/as' ), array( '🌀', 'Dissoziation', 'Übungsreihe', 'https://x.test/di' ), array( '🧘', 'Ruhepol', 'Nervensystem beruhigen', 'https://x.test/ruhepol' ) ); }
function mxp_menue() { return mxp_menue_roh(); }
function mxst_voll() { return false; } function mxst_url() { return 'https://x.test/ruhepol'; }

require __DIR__ . '/../modules/124-menue-einheitlich.php';
$fehler = 0;
function pruef( $ok, $t ) { global $fehler; echo ( $ok ? 'ok: ' : 'FEHLER: ' ) . $t . "\n"; if ( ! $ok ) { $fehler++; } }
function zeile( $ans, $admin = true, $zugang = true ) { $_GET = array( 'ansicht' => $ans ); $GLOBALS['ADMIN'] = $admin; $GLOBALS['ZUGANG'] = $zugang; $r = new ReflectionFunction( 'mxum_html' ); $h = mxum_html_frisch( 1 ); return $h; }
// mxum_html merkt sich mit static, dass es schon lief; für jeden Prüffall in einem eigenen Prozess aufrufen
if ( isset( $argv[1] ) && 'fall' === $argv[1] ) {
	$_GET = array( 'ansicht' => $argv[2] ); $GLOBALS['ADMIN'] = '1' === $argv[3]; $GLOBALS['ZUGANG'] = '1' === $argv[4];
	echo mxum_html( 1 ); exit;
}
function fall( $ans, $admin = 1, $zugang = 1 ) { return (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' fall ' . escapeshellarg( $ans ) . " $admin $zugang" ); }

$h = fall( 'woche' );
$leiste = function ( $h ) { return preg_match( '/<nav [^>]*class="mxum .*?<\/nav>/s', $h, $m ) ? $m[0] : ''; };
$ringe = function ( $n ) { preg_match_all( '/class="mxum-i[^"]* on" aria-current="page".*?<span>([^<]*)<\/span>/s', $n, $m ); return implode( ',', $m[1] ); };
$nav = $leiste( $h );
pruef( false !== strpos( $nav, 'mxum-nl akt' ) && false !== strpos( $nav, '</span> BaseCamp</a>' ) && false !== strpos( $nav, 'Mentor Portal <span' ) && 9 === substr_count( $nav, 'class="mxum-i' ) && false !== strpos( $nav, '--mxn:9' ), 'neun Symbole in der Zeile, Schilder BaseCamp (aktiv) und Mentor Portal' );
$reihe = array( 'Zähler', 'Schnell', 'Mein Tag', 'Labor', 'Relax', 'Atlas', 'Tools', 'Stargates', 'Seelenportal' );
preg_match_all( '/<span>([^<]*)<\/span><\/(?:a|button)>/', $nav, $m ); pruef( $reihe === $m[1], 'Reihenfolge: ' . implode( ', ', $reihe ) . ' (ist: ' . implode( ', ', $m[1] ) . ')' );
pruef( 7 === substr_count( $nav, 'mxum-g' ) && 2 === substr_count( $nav, 'mxum-i mxum-m' ), 'sieben goldene und zwei lila Symbole' );
pruef( false !== strpos( $nav, 'data-mxzk="1"' ) && false !== strpos( $nav, 'data-mxqe="1"' ) && false !== strpos( $nav, 'data-labor="1"' ), 'Zähler, Blitz und Labor öffnen ihre bestehenden Karten' );
pruef( false !== strpos( $nav, 'data-mxqe-n hidden' ), 'der Blitz zeigt die Zahl der offenen Schnelleinträge' );
pruef( false !== strpos( $nav, '<em>14</em>' ), 'Mein Tag zeigt die Zahl der offenen Aufgaben' );
pruef( false !== strpos( $nav, 'href="https://x.test/community/?ansicht=atmen"' ), 'Relax öffnet direkt' );
foreach ( array( 'woche' => 'Atlas', 'lesen' => 'Atlas', 'atmen' => 'Relax', 'zaehler' => 'Relax', 'rc' => 'Relax', 'beobachter' => 'Labor', 'durchlauf' => 'Mein Tag', 'einstellungen' => 'Tools', 'transformation' => 'Stargates', 'wissen' => 'Seelenportal' ) as $ans => $wer ) { $ist = $ringe( $leiste( fall( $ans ) ) ); pruef( $wer === $ist, "Seite $ans: nur $wer ist markiert (ist: $ist)" ); }
pruef( false === strpos( $h, 'id="mxum-bc"' ) && false !== strpos( $h, 'id="mxum-atlas"' ) && false !== strpos( $h, 'id="mxum-tools"' ) && false !== strpos( $h, 'id="mxum-mp"' ) && false !== strpos( $h, 'id="mxum-mp2"' ), 'Karten Atlas, Tools, Stargates und Seelenportal sind da, die alte BaseCamp-Karte nicht mehr' );
$karte = function ( $h, $id ) { $i = strpos( $h, 'id="mxum-' . $id . '"' ); if ( false === $i ) { return ''; } $j = strpos( $h, 'class="mxum-ov', $i ); $k = strpos( $h, '<script', $i ); return substr( $h, $i, min( false === $j ? PHP_INT_MAX : $j, false === $k ? PHP_INT_MAX : $k ) - $i ); };
$at = $karte( $h, 'atlas' );
foreach ( array( '52 Wochen', 'Talk', 'Frage an FLUX', 'Academy' ) as $n ) { pruef( 1 === substr_count( $at, '<b>' . $n . '</b>' ), "Atlas: $n" ); }
pruef( false !== strpos( $at, 'href="https://x.test/community/?ansicht=lesen"' ) && false === strpos( $at, '<b>FLUX</b>' ), 'Atlas: Talk führt direkt zum Austausch, FLUX steht nicht doppelt' );
pruef( false !== strpos( $at, 'href="https://x.test/community/?ansicht=entdecken"' ), 'Atlas: Kacheln ohne eigenes Ziel führen zu Entdecken' );
preg_match( '/id="mxum-tools".*?<\/div><\/div><\/div>/s', $h, $m ); $tl = $m[0] ?? '';
foreach ( array( 'Meine Woche', 'Mein Fortschritt', 'Finden &amp; Verstehen', 'Konto &amp; Settings' ) as $n ) { pruef( false !== strpos( $tl, '<b>' . $n . '</b>' ), "Tools-Karte: $n" ); }
$mp = $karte( $h, 'mp' ); $se = $karte( $h, 'mp2' );
pruef( false !== strpos( $mp, '<b>Wandel mit Alma</b>' ) && false !== strpos( $mp, '<b>Klartraum mit Luna</b>' ) && false !== strpos( $se, '<b>Matrixxer AI Mind</b>' ) && false !== strpos( $se, '<b>Deep Dive mit Alma</b>' ) && false === strpos( $mp . $se, '<b>Übersicht</b>' ) && false === strpos( $mp . $se, 'mxum-t zu' ), 'mit Zugang: Stargates und Seelenportal richtig verteilt und offen' );
$h2 = fall( 'woche', 0, 0 ); $m2 = $karte( $h2, 'mp' ); $s2 = $karte( $h2, 'mp2' ); $z = function ( $x ) { return substr_count( $x, '<b>' ); };
pruef( substr_count( $m2 . $s2, 'mxum-t zu' ) === substr_count( $m2 . $s2, 'Ab 2027 verfügbar' ) && substr_count( $m2 . $s2, 'mxum-t zu' ) >= 7 && false === strpos( $m2 . $s2, '<b>Übersicht</b>' ), 'ohne Zugang: alle Bereiche außer Ruhepol gesperrt (Schloss, „Ab 2027 verfügbar“), keine Übersicht' );
pruef( false !== strpos( $s2, 'href="https://x.test/produkt/nervensystem-beruhigen-ruhepol/"' ) && false === strpos( $m2 . $s2, 'ansicht=transformation' ) && false === strpos( $m2 . $s2, 'ansicht=wissen' ), 'ohne Zugang: nur Ruhepol führt weiter, zur Produktseite' );
pruef( false === strpos( $leiste( $h2 ), 'href="https://x.test/community/?ansicht=uebung"' ) && false !== strpos( $leiste( $h2 ), '<button type="button" class="mxum-nm mxum-nr" data-mxum-open="mp"' ), 'ohne Zugang: das Schild Mentor Portal öffnet nur die Karte' );
$n3 = $leiste( fall( 'transformation' ) );
pruef( false !== strpos( $n3, 'class="mxum mp mxum-pw"' ) && false !== strpos( $n3, 'mxum-nr akt' ) && false === strpos( $n3, 'mxum-nl akt' ), 'im Mentor Portal ist das Schild Mentor Portal aktiv' );
pruef( false !== strpos( $h, 'class="mxsb-z"' ) && false !== strpos( $h, 'ZAEHLER' ) && false !== strpos( $h, 'id="mxzk-ov"' ) && false !== strpos( $h, 'id="mxl-ov"' ) && false !== strpos( $h, 'mein-tag-fenster' ), 'Zähler-Zeilen, Zähler-Karte, Labor-Karte und Mein-Tag-Fenster sind eingebunden' );
pruef( 9 === substr_count( $h, 'class="mxum-i' ) && 1 === substr_count( $h, 'window.mxumInit=1' ), 'Skript einmal, keine doppelten Symbole' );
$a = file_get_contents( __DIR__ . '/../modules/47-app.php' ); $z = file_get_contents( __DIR__ . '/../modules/48-zaehler.php' ); $k = file_get_contents( __DIR__ . '/../modules/124-menue-einheitlich.php' );
pruef( false !== strpos( $a, "'uebersicht' !== \$aktiv && function_exists( 'mxum_aktiv' ) && mxum_aktiv()" ) && false !== strpos( $a, "function_exists( 'mxum_aktiv' ) && mxum_aktiv() ) { return ''; } // das einheitliche Menü ersetzt" ), 'alte Kreis-Reihe, Mentor-Portal-Leiste und schlanke Leiste sind dort abgeschaltet' );
pruef( false !== strpos( $z, "'' !== \$a && function_exists( 'mxum_aktiv' ) && mxum_aktiv() ) { return \$h; }" ), 'die alte Zähler-Reihe auf Unterseiten ist abgeschaltet' );
pruef( false !== strpos( $k, "add_filter( 'mxco_oben'" ) && false !== strpos( $k, '}, 25, 2 );' ), 'das Menü steht nach den alten Teilen (Priorität 25)' );
$_GET = array(); pruef( false === mxum_aktiv(), 'auf der Startseite (ohne ansicht) bleibt alles wie es war' );

if ( getenv( 'MXUM_SEITE' ) ) {
	$kart = fall( 'woche' );
	$css = 'body{margin:0;padding:12px;background:#0d0826;font-family:system-ui,sans-serif;color:#fff}.w{max-width:1100px;margin:0 auto}.mxco-zt-wrap{margin:0 0 6px}.mxco-zt{display:inline-flex;min-height:34px;padding:0 14px;border-radius:999px;background:#e9cf86;color:#241800;text-decoration:none;align-items:center;font-weight:800;font-size:13px}.fl{margin-top:16px;padding:16px;border-radius:16px;background:#1b1240}';
	file_put_contents( getenv( 'MXUM_SEITE' ), '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>' . $css . '</style></head><body class="mxum-an"><div class="w"><div class="mxco-zt-wrap"><a class="mxco-zt" href="#">&larr; Zurück</a></div>' . $kart . '<div class="fl">Seiteninhalt</div></div><script>var o=(location.search.match(/[?&]o=(\w+)/)||[])[1];if(o)setTimeout(function(){window.mxumAuf(o)},50)</script></body></html>' );
}
echo $fehler ? "FEHLER: $fehler\n" : "ALLES OK (Menü)\n"; exit( $fehler ? 1 : 0 );
