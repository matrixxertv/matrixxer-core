<?php
/** Prüfung für AI Mind trainieren. Aufruf: php tests/ai-mind-training-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
foreach ( array( 'get_posts' => 'return array();', 'get_post_meta' => 'return "";', 'get_the_title' => 'return "T";', 'wp_strip_all_tags' => 'return strip_tags( $s );', 'update_option' => '$GLOBALS["MXT_OPT"][$k]=$v; return true;', 'delete_option' => 'unset($GLOBALS["MXT_OPT"][$k]); return true;' ) as $f => $c ) {
	if ( function_exists( $f ) ) { continue; }
	$args = array( 'get_posts' => '$a', 'get_post_meta' => '$i,$k=0,$s=0', 'get_the_title' => '$p', 'wp_strip_all_tags' => '$s', 'update_option' => '$k,$v,$a=null', 'delete_option' => '$k' );
	eval( "function $f( {$args[$f]} ) { $c }" );
}
$GLOBALS['MXT_CLAUDE'] = '';
function mxw_claude( $s, $m, $max = 0, $tag = '' ) { return array( true, $GLOBALS['MXT_CLAUDE'] ); }
require __DIR__ . '/../modules/68a-ai-mind-training.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

// Fragen erzeugen: JSON aus der KI-Antwort lesen, begrenzen, Müll abfangen
$GLOBALS['MXT_CLAUDE'] = "Hier:\n{\"fragen\":[\"Was ist die Matrix?\",\"  \",\"Ist das nur Esoterik?\",\"Dritte\"]}";
$f = mxar_fragen_erzeugen( 2 );
pruefe( is_array( $f ) && 2 === count( $f ) && 'Was ist die Matrix?' === $f[0], 'Fragen werden gelesen, leere übersprungen, auf n begrenzt' );
$GLOBALS['MXT_CLAUDE'] = 'kein json'; pruefe( is_string( mxar_fragen_erzeugen( 5 ) ), 'Ohne JSON kommt eine Fehlermeldung' );
$GLOBALS['MXT_CLAUDE'] = '{"fragen":[]}'; pruefe( is_string( mxar_fragen_erzeugen( 5 ) ), 'Leere Liste ist ein Fehler' );

// Speichern: höchstens 60
$l = array(); for ( $i = 0; $i < 80; $i++ ) { $l[] = array( 'id' => "i$i", 'q' => "q$i", 'a' => '', 't' => 1 ); }
mxar_speichern( $l ); pruefe( 60 === count( mxar_items() ), 'Höchstens 60 Einträge' );

// Quelltext: Hooks, Nonces, Rechte
$src = file_get_contents( __DIR__ . '/../modules/68a-ai-mind-training.php' );
foreach ( array( 'admin_post_mxar_neu', 'admin_post_mxar_aktion', 'wp_ajax_mxar_antwort', 'admin_menu' ) as $h ) { pruefe( false !== strpos( $src, $h ), "Hook fehlt: $h" ); }
pruefe( substr_count( $src, "check_admin_referer( 'mxar' )" ) >= 2 && false !== strpos( $src, "check_ajax_referer( 'mxar' )" ), 'Nonce-Prüfungen' );
pruefe( substr_count( $src, "current_user_can( 'manage_options' )" ) >= 4, 'Nur Admins' );
pruefe( false !== strpos( $src, "'status' => 'gut' === \$was ? 1 : 2" ), 'Gut = Status 1, korrigiert = Status 2 (wie die bestehende Korrektur-Schleife)' );
pruefe( false !== strpos( $src, '11 KI-Aufrufe' ), 'Kosten (Anzahl Aufrufe) stehen vor dem Start da' );

// AI Mind: Antwortlogik ausgelagert, Chat nutzt sie, ähnliche Beispiele
$w = file_get_contents( __DIR__ . '/../modules/68-wissen.php' );
pruefe( false !== strpos( $w, 'function mxw_beantworten(' ) && false !== strpos( $w, 'mxw_beantworten( $q, $msgs, $letzte, $uid, true )' ), 'Chat nutzt mxw_beantworten' );
pruefe( false !== strpos( $w, 'function mxw_aehnliche_beispiele(' ) && false !== strpos( $w, 'mxw_aehnliche_beispiele( $q )' ), 'Ähnliche Beispiele im Antwort-Auftrag' );
pruefe( false !== strpos( $w, 'if ( $log ) { mxw_log_add( $q, $txt ); }' ), 'Training schreibt nicht in die Besucher-Fragenliste' );
$m = file_get_contents( __DIR__ . '/../modules.php' ); pruefe( false !== strpos( $m, 'modules/68a-ai-mind-training.php' ), 'modules.php enthält das Modul' );
$h = file_get_contents( __DIR__ . '/../matrixxer-core.php' ); preg_match( '/Version:\s*([\d.]+)/', $h, $a ); preg_match( "/MXC_VERSION', '([\d.]+)'/", $h, $b );
pruefe( $a[1] === $b[1] && '1.361.0' === $a[1], 'Version gleich und 1.361.0' );
if ( $fehler ) { echo "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (AI Mind trainieren, $zahl Prüfungen)\n";
