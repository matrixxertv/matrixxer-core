<?php
/** Prüfung für Alma trainieren. Aufruf: php tests/alma-training-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return false; } }
require __DIR__ . '/../modules/67a-ai-mind-kern.php';
require __DIR__ . '/../modules/67b-alma-training.php';
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

// Ohne Eingaben bleibt der Prompt unverändert, ohne Schutz
$o = $GLOBALS['MXT_OPT'] ?? array();
$basis = mxat_zusatz( 'BASIS', 'alma', false );
pruefe( 'BASIS' === $basis, 'Ohne Eingaben darf nichts angehängt werden' );
// Wissen, Stil, Regeln
$GLOBALS['MXT_OPT']['mxat_wissen'] = 'Mein Wissen XY'; $GLOBALS['MXT_OPT']['mxat_stil'] = 'Beispiel ABC'; $GLOBALS['MXT_OPT']['mxat_regeln'] = '- weniger erklären';
$v = mxat_zusatz( 'BASIS', 'alma', false ); $k = mxat_zusatz( 'BASIS', 'alma', true );
pruefe( false !== strpos( $v, 'Mein Wissen XY' ) && false !== strpos( $v, 'Beispiel ABC' ) && false !== strpos( $v, 'weniger erklären' ), 'Voller Prompt enthält Wissen, Stil, Regeln' );
pruefe( false === strpos( $k, 'Mein Wissen XY' ) && false === strpos( $k, 'Beispiel ABC' ) && false !== strpos( $k, 'weniger erklären' ), 'Kurzer Prompt nur mit Regeln' );
pruefe( 'BASIS' === mxat_zusatz( 'BASIS', 'luna', false ), 'Andere Bereiche bleiben unberührt' );
// Schutz-Schalter
pruefe( false === strpos( $v, 'SCHUTZREGELN' ), 'Schutz standardmäßig aus' );
$GLOBALS['MXT_OPT']['mxat_schutz'] = 1;
$s = mxat_zusatz( 'BASIS', 'alma', true );
foreach ( array( 'selbst erschaffen', 'Heilversprechen', 'Substanzen', 'erden', 'ärztlich', 'Zitate' ) as $w ) { pruefe( false !== strpos( $s, $w ), "Schutzregel fehlt: $w" ); }
pruefe( false !== strpos( mxat_zusatz( 'BASIS', 'alma', false ), 'SCHUTZREGELN' ), 'Schutz auch im vollen Prompt' );
// Längenbegrenzung
$GLOBALS['MXT_OPT']['mxat_wissen'] = str_repeat( 'a', 30000 );
pruefe( mb_strlen( mxat_text( 'mxat_wissen', 20000 ) ) === 20000, 'Wissen wird auf 20000 Zeichen begrenzt' );
// Hooks und Quelltext
$src = file_get_contents( __DIR__ . '/../modules/67b-alma-training.php' );
foreach ( array( 'wp_ajax_mxat_fb', 'admin_post_mxat_speichern', 'admin_post_mxat_schutz', 'admin_post_mxat_fb_aktion', 'admin_menu', 'wp_footer' ) as $h ) { pruefe( false !== strpos( $src, $h ), "Hook fehlt: $h" ); }
pruefe( substr_count( $src, 'check_admin_referer' ) >= 3 && false !== strpos( $src, "check_ajax_referer( 'mxat_fb' )" ), 'Nonce-Prüfungen vorhanden' );
pruefe( substr_count( $src, "current_user_can( 'manage_options' )" ) >= 5, 'Nur Admins' );
// Version und modules.php
$mod = file_get_contents( __DIR__ . '/../modules.php' );
pruefe( false !== strpos( $mod, 'modules/67b-alma-training.php' ), 'modules.php enthält das Modul' );
$h = file_get_contents( __DIR__ . '/../matrixxer-core.php' );
preg_match( '/Version:\s*([\d.]+)/', $h, $a ); preg_match( "/MXC_VERSION', '([\d.]+)'/", $h, $b );
pruefe( $a[1] === $b[1] && '1.361.0' === $a[1], 'Version gleich und 1.360.0' );
// Lerne-Befehl
if ( ! function_exists( 'update_option' ) ) { function update_option( $k, $v, $a = null ) { $GLOBALS['MXT_OPT'][ $k ] = $v; return true; } }
$GLOBALS['MXT_OPT']['mxat_lehre'] = '';
pruefe( null === mxat_lerne_erkennen( 'Ich habe heute gelernt, dass' ), 'Normale Nachricht ist kein Befehl' );
pruefe( 'Wir heilen kein inneres Kind. Vergangenes ist nicht fix.' === mxat_lerne_erkennen( "Lerne: Wir heilen kein inneres Kind.\nVergangenes ist nicht fix." ), 'Lerne: wird erkannt, Zeilenumbrüche geglättet' );
pruefe( 'Zweite Ansicht' === mxat_lerne_erkennen( '  merk dir - Zweite Ansicht' ), 'Merk dir wird erkannt' );
mxat_lerne_erkennen( 'LERNE: Zweite Ansicht' );
pruefe( 2 === count( mxat_lehre_zeilen( 8000 ) ), 'Zwei Lehrsätze, kein Duplikat' );
$p = mxat_zusatz( 'BASIS', 'alma', false );
pruefe( 0 === strpos( $p, 'UNSERE SICHT' ) && false !== strpos( $p, 'inneres Kind' ) && false !== strpos( $p, 'Vorrang vor allen Quellen' ), 'Lehrsätze stehen ganz oben mit Vorrang' );
pruefe( 0 === strpos( mxat_zusatz( 'BASIS', 'alma', true ), 'UNSERE SICHT' ), 'Auch im kurzen Prompt' );
pruefe( false !== strpos( mxat_lerne_auftrag( 'X' ), 'wende es schon in diesem Gespräch an' ), 'Auftrag: sofort umsetzen' );
for ( $i = 0; $i < 30; $i++ ) { mxat_lerne_erkennen( 'Lerne: ' . str_repeat( 'x', 500 ) . $i ); }
pruefe( mb_strlen( get_option( 'mxat_lehre' ) ) <= 8000, 'Lehrsätze auf 8000 Zeichen begrenzt, älteste fallen weg' );
$f = file_get_contents( __DIR__ . '/../modules/71-transformation.php' ); $w = file_get_contents( __DIR__ . '/../modules/72-transformation-weg.php' );
pruefe( false !== strpos( $f, 'mxat_lerne_erkennen' ) && false !== strpos( $w, 'mxat_lerne_erkennen' ), 'Beide Chats prüfen den Befehl' );
pruefe( false !== strpos( $w, 'if ( ! $lern ) { $z[\'ans\']' ), 'Lerne-Nachricht zählt nicht als Schrittantwort' );
$b = mxat_lehre_block( 'KOPF' );
pruefe( 0 === strpos( $b, 'KOPF:' ) && false !== strpos( $b, 'xxxx' ), 'Lehre-Block mit eigener Überschrift' );
$GLOBALS['MXT_OPT']['mxat_lehre'] = ''; pruefe( '' === mxat_lehre_block( 'KOPF' ), 'Ohne Lehrsätze kein Block' );
$wi = file_get_contents( __DIR__ . '/../modules/68-wissen.php' );
pruefe( false !== strpos( $wi, "function_exists( 'mxat_lehre_block' )" ), 'AI Mind (mxw_system) bindet die Lehrsätze ein' );
if ( $fehler ) { echo "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Alma trainieren, $zahl Prüfungen)\n";
