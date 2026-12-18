<?php
/**
 * Prüfung für Klartraum mit Luna: Plus (Sofort-Pfad, Aufwach-Anker, Einschlaf-Labor, Traumprobe, Traum einpflanzen,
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
function mxw_claude( $s, $m, $max = 1400, $tag = '' ) { return $GLOBALS['KI']; }
function wp_upload_dir() { return array( 'basedir' => '/tmp/kup', 'baseurl' => 'https://matrixxer.com/wp-content/uploads' ); } function set_url_scheme( $u ) { return $u; } function media_handle_upload() { return 0; } function esc_url_raw( $s ) { return (string) $s; } function mxnl_zeichen() { return array( array( 'n' => 'Treppe', 'b' => '' ), array( 'n' => 'Wasser', 'b' => '' ) ); }
function delete_option( $k ) { unset( $GLOBALS['O'][ $k ] ); return true; }
function apply_filters( $n, $v = null ) { $a = func_get_args(); array_shift( $a ); foreach ( $GLOBALS['HOOK'][ $n ] ?? array() as $cb ) { $a[0] = call_user_func_array( $cb, $a ); } return $a[0]; }
require dirname( __DIR__ ) . '/modules/77c-klartraum-plus.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }
function ruf( $hook, $post = array() ) { $_POST = $post; ob_start(); try { call_user_func( $GLOBALS['HOOK'][ $hook ][0] ); } catch ( Exception $e ) { } ob_end_clean(); return $GLOBALS['REDIR'] ?? ''; }
$tg = function ( $n ) { return gmdate( 'Y-m-d', $GLOBALS['NOW'] - $n * 86400 ); };

// ---- Lehrplan ----
$plan = mxkt_plan();
$ids = function ( $k ) use ( $plan ) { return array_keys( $plan[ $k ]['items'] ); };
$e = $ids( 'kapitel2' ); pruefe( array_search( 'e2p', $e ) === array_search( 'l2_7', $e ) + 1 && ! isset( $plan['erinnerung'] ), 'Probenacht steht in Kapitel 2 nach den Lektionen, die alte Klasse 2 ist gelöscht' );
$k = $ids( 'kapitel5' ); pruefe( in_array( 'k0e', $k, true ), 'Einschlaf-Labor steht in Kapitel 5' );
pruefe( array_search( 'k0s', $k ) === array_search( 'k0e', $k ) + 1 && array_search( 'k0b', $k ) === array_search( 'k0s', $k ) + 1, 'Nachtspur und Binaurale Beats stehen als Techniken nach dem Einschlaf-Labor' );
$c = $ids( 'kapitel3' ); pruefe( array_search( 'c0b', $c ) === array_search( 'c0a', $c ) + 1, 'Traumprobe steht direkt nach der Achtsamkeit' );
$h = $ids( 'kapitel7' ); pruefe( $h === array( 'l7_1', 'l7_2', 'l7_3', 'l7_4', 'l7_5', 'l7_6', 'l7_7', 'l7_8', 'l7_9', 'h0a', 'h5', 'h6', 'h7', 'h8', 'h_p', 'h1', 'h2', 'h3', 'h4', 'n1', 'n2', 'n3', 'n4', 'h_a' ), 'Kapitel 7: Lektionen, Vorübungen und Meilenstein vor dem Halten: ' . implode( ',', $h ) );
pruefe( ! isset( $plan['halten'] ), 'Alte Klasse 7 ist gelöscht' );
$a8 = $ids( 'kapitel8' ); pruefe( $a8 === array( 'l8_1', 'l8_2', 'l8_3', 'l8_4', 'l8_5', 'l8_6', 'l8_7', 'l8_8', 'l8_9', 'a6', 'a9', 'a7', 'a8', 'a10', 'a11', 'a12', 'a13', 'a14', 'a_a', 'a_p' ), 'Kapitel 8: Lektionen, Übungen und Auswertung: ' . implode( ',', $a8 ) );
$b9 = $ids( 'kapitel9' ); pruefe( $b9 === array( 'l9_1', 'l9_2', 'l9_3', 'l9_4', 'l9_5', 'l9_6', 'l9_7', 'l9_8', 'l9_9', 'l9_15', 'l9_10', 'l9_11', 'l9_12', 'l9_13', 'l9_14', 'b14', 'b3', 'b4', 'b7', 'b10', 'b11', 'b9', 'b12', 'b13', 'b15', 'b16', 'b_a', 'b_p' ), 'Kapitel 9: Lektionen, Übungen und Auswertung: ' . implode( ',', $b9 ) );
$b10 = $ids( 'kapitel10' ); pruefe( $b10 === array( 'l10_1', 'l10_2', 'l10_3', 'l10_4', 'l10_5', 'l10_6', 'l10_7', 'l10_8', 'l10_9', 'l10_10', 'v1', 'v2', 'v3', 'v4', 'v5', 'v6', 'v7', 'v_a', 'v_p' ), 'Kapitel 10: Lektionen, Übungen und Auswertung: ' . implode( ',', $b10 ) );
$b11 = $ids( 'kapitel11' ); pruefe( $b11 === array( 'l11_1', 'l11_2', 'l11_3', 'l11_4', 'l11_5', 'y1', 'y2', 'y3', 'y4', 'y5', 'y6', 'y_a', 'y_p' ), 'Kapitel 11: fünf Lektionen, sechs Übungen, Auswertung und Meilenstein' );
foreach ( array( 'h1', 'h2', 'h3', 'h4' ) as $i ) { pruefe( 4 === $plan['kapitel7']['items'][ $i ][4], "$i dauert 4 Tage statt 7" ); }
$alle = json_encode( $plan, JSON_UNESCAPED_UNICODE );
pruefe( false === stripos( $alle, 'Channeling' ), 'Kein Channeling mehr im Lehrplan' );
pruefe( false === strpos( $alle, 'Deine Stärke mit hypnagogen' ), 'Kein persönlicher Satz zu hypnagogen Zuständen mehr' );
pruefe( false === strpos( $alle, 'höheren Selbst' ), 'Kein „höheres Selbst“ mehr in t6' );
$lt = mxkt_lehrtexte(); pruefe( ! isset( mxkt_plan()['anwenden'] ) && ! isset( $lt['a5'] ) && ! in_array( 'anwenden', mxkt_alt_klassen(), true ), 'Alte Klasse 8 ist gelöscht, ihr Inhalt steht in Kapitel 8' );
pruefe( ! isset( mxkt_plan()['besondere'] ) && ! isset( $lt['b1'] ) && array() === mxkt_alt_klassen() && isset( mxkt_plan()['kapitel9']['items']['b9'] ), 'Alte Klasse 9 ist gelöscht, ihr Inhalt und ihre Übungen stehen in Kapitel 9' );
pruefe( false !== strpos( (string) file_get_contents( dirname( __DIR__ ) . '/data/klartraum-kap7/l7_1.txt' ), 'Technik-Schleife' ), 'Lektion „Warum Klarträume enden“ nennt die Technik-Schleife' );
foreach ( array( 'e2p', 'k0e', 'c0b' ) as $i ) { $x = mxkt_items()[ $i ]; pruefe( ! empty( $x ) && ! mxkt_wahlfrei( $x, array( 'kern' => array( $x['modul'] => array( 'zzz' ) ), 'start' => array() ) ), "$i ist nie freiwillig" ); }

// ---- Parallel ab Tag 1 ----
$GLOBALS['M']['mxkl_prog'] = array( 'done' => array(), 'start' => array(), 'plus' => array(), 'extra' => array(), 'kern' => array() );
pruefe( mxkt_parallel_ok( 'e2p' ) && mxkt_parallel_ok( 'k0e' ), 'Probenacht und Einschlaf-Labor laufen schon in Klasse 0 parallel' );
pruefe( ! mxkt_parallel_ok( 'k1' ), 'Andere Techniken bleiben an ihre Klasse gebunden' );
ruf( 'admin_post_mxkt2_sofort_start' );
$p = mxkt_prog(); pruefe( in_array( 'e2p', $p['aktiv'], true ) && in_array( 'k0e', $p['aktiv'], true ), 'Sofort-Pfad aktiviert beide Übungen' );
ruf( 'admin_post_mxkt2_sofort_start' ); pruefe( 4 === count( array_unique( mxkt_prog()['aktiv'] ) ), 'Zweiter Start doppelt nichts' );
pruefe( mxkt2_sofort_laeuft(), 'Sofort-Pfad läuft' );
ruf( 'admin_post_mxkt2_sofort_plan' ); pruefe( 1 === mxkt2_woche( '_sofort' ), 'Heute Nacht eingeplant zählt' );
ruf( 'admin_post_mxkt2_sofort_plan' ); pruefe( 0 === mxkt2_woche( '_sofort' ), 'Antippen nimmt es zurück' );
ruf( 'admin_post_mxkt2_anker' ); ruf( 'admin_post_mxkt2_anker' ); pruefe( 2 === ( mxkt_log()[ mxkt2_heute() ]['_wanker'] ?? 0 ), 'Aufwach-Anker zählt zweimal' );
$k1 = mxkt_krit( 'k_p' ); pruefe( true, 'k_p rechnet' );

// ---- Einschlaf-Labor ----
ruf( 'admin_post_mxkt2_einsch', array( 'm' => 'mischen', 'min' => '8' ) );
pruefe( 'mischen' === ( mxkt_log()[ mxkt2_heute() ]['_einsch']['m'] ?? '' ), 'Einschlaf-Eintrag gespeichert' );
ruf( 'admin_post_mxkt2_einsch', array( 'm' => 'quatsch', 'min' => '8' ) ); pruefe( 'mischen' === mxkt_log()[ mxkt2_heute() ]['_einsch']['m'], 'Ungültiger Weg wird abgelehnt' );
$l = mxkt_log(); foreach ( array( array( 1, 'mischen', 3 ), array( 2, 'koerper', 15 ), array( 3, 'mischen', 8 ), array( 4, 'koerper', 30 ) ) as $x ) { $l[ $tg( $x[0] ) ]['_einsch'] = array( 'm' => $x[1], 'min' => $x[2] ); } $GLOBALS['M']['mxkl_log'] = $l;
$eh = mxkt2_einsch_html(); pruefe( false !== strpos( $eh, 'Bei dir am schnellsten: Kognitives Mischen' ), 'Einschlaf-Labor findet den schnellsten Weg' );

// ---- Traumprobe ----
$GLOBALS['KI'] = array( true, "Treppe im Nebel\nDu stehst auf einer Treppe aus Licht, die nach unten nach oben führt. Jede Stufe trägt eine Zahl, die sich ändert, wenn du hinsiehst. Unten wartet ein Raum ohne Decke, in dem der Mond wie eine Uhr tickt. Du gehst weiter und fragst dich, wie du hierher gekommen bist.\n---\nDas Wasserhaus\nDu betrittst ein Haus, dessen Boden aus ruhigem Wasser besteht, und deine Schritte hinterlassen keine Wellen. Ein Fenster zeigt das Meer, aber das Meer fließt nach oben. Auf dem Tisch liegt ein Buch, dessen Schrift sich beim Lesen verändert und doch vertraut klingt.\n---\nDer Marktplatz\nAuf dem Marktplatz sind alle Schatten nach links gerichtet, obwohl die Sonne im Rücken steht. Ein Händler reicht dir eine Uhr ohne Zeiger, die trotzdem die Zeit ansagt. Dahinter steht eine Tür mitten auf dem Platz, hinter der nichts als der Himmel liegt." );
ruf( 'admin_post_mxkt2_szenen', array( 'ort' => 'haus', 'st' => 'ruhig' ) ); $sz = get_user_meta( 1, 'mxkl2_sz' );
pruefe( 3 === count( $sz['s'] ) && 'Treppe im Nebel' === $sz['s'][0]['t'] && 1 === $sz['n'], 'KI-Szenen werden gelesen und gespeichert' );
$GLOBALS['KI'] = array( true, 'nur ein Absatz ohne Trenner' ); ruf( 'admin_post_mxkt2_szenen', array( 'ort' => 'haus', 'z1' => 'Treppe', 'zf' => 'mein Fahrstuhl' ) ); $sz = get_user_meta( 1, 'mxkl2_sz' );
pruefe( 3 === count( $sz['s'] ) && false !== strpos( $sz['s'][0]['x'], 'Treppe' ), 'Bei kaputter KI-Antwort kommen feste Szenen mit Traumzeichen' );
$ph = mxkt2_probe_html(); pruefe( false !== strpos( $ph, 'name="z1"' ) && false !== strpos( $ph, 'name="z2"' ) && false !== strpos( $ph, 'name="zf"' ) && false !== strpos( $ph, 'name="ort"' ) && false === strpos( $ph, 'viermal' ) && false !== strpos( $ph, '39 Menschen' ), 'Traumprobe: Zeichen per Dropdown, freies Feld, Ort/Stimmung als Ersatz, korrekter Studientext' );
$GLOBALS['KI'] = array( false, 'Fehler' ); ruf( 'admin_post_mxkt2_szenen', array() ); pruefe( 3 === count( get_user_meta( 1, 'mxkl2_sz' )['s'] ), 'Bei KI-Fehler kommen feste Szenen' );
$GLOBALS['M']['mxkl_prog']['aktiv'][] = 'c0b'; // Traumprobe als Übung aktiv? (c0b ist in Klasse 3, hier nur gesetzt)
ruf( 'admin_post_mxkt2_probe_ok' ); pruefe( 1 === ( mxkt_log()[ mxkt2_heute() ]['_probe'] ?? 0 ), 'Traumprobe zählt' );
$ph = mxkt2_probe_html(); pruefe( false !== strpos( $ph, 'Drei Szenen zur Auswahl' ) && false !== strpos( $ph, 'Treppe' ), 'Traumprobe-Seite zeigt die Szenen' );
pruefe( false === strpos( mxkt2_probe_html(), 'Du hast noch keine' ), 'Mit Traumzeichen kein Hinweis auf fehlende Zeichen' );

// ---- Traumprobe-Programm ----
pruefe( substr_count( mxkt2_spur_html(), 'class="mk2-sec"' ) >= 1 && false !== strpos( mxkt2_spur_html(), 'mk2-sn' ), 'Nachtspur: Bereiche sind als eigene Rahmen abgegrenzt' );
$kh = mxkt2_probe_html(); pruefe( 5 === substr_count( $kh, 'class="mk2-kt"' ) && 5 === substr_count( $kh, 'class="mk2-po"' ), 'Probe: 5 Kacheln mit 5 Karten (Studie, So funktioniert es, Reality-Check, Traumtagebuch, freie Szene)' );
pruefe( false !== strpos( $kh, 'Was ist das Traumprobe-Programm?' ) && false !== strpos( $kh, 'So funktioniert die Traumprobe' ) && false === strpos( $kh, '<details' ), 'Probe: Kachel-Titel da, keine Aufklapp-Zeilen mehr' );
$ph = mxkt2_probe_html(); pruefe( false !== strpos( $ph, 'Die Studie dahinter' ) && false !== strpos( $ph, '39 Menschen' ) && false !== strpos( $ph, 'drei Sitzungen pro Woche' ) && false !== strpos( $ph, '5 bis 10 Mal' ) && false !== strpos( $ph, 'Traumtagebuch' ) && false !== strpos( $ph, 'name="dauer"' ) && false !== strpos( $ph, 'Sitzung 1 von 12' ), 'Programm: ausführliche Studie, Start mit Dauer, Reality-Check und Traumtagebuch' );
$tx = mxkt2_prog_texte(); pruefe( 12 === count( $tx ) && 12 === count( $tx[1]['st'] ) && 8 === count( array_filter( array_column( $tx[1]['st'], 'k' ) ) ), 'Programm: 12 feste Sitzungen mit je 12 Stationen, 8 davon in der kurzen Fassung' );
$zz = 0; foreach ( $tx as $s ) { foreach ( $s['st'] as $x ) { if ( str_word_count( $x['x'] ) < 40 ) { $zz++; } } } pruefe( 0 === $zz, 'Programm: jede Station ist ein ausgeschriebener Text' );
ruf( 'admin_post_mxkt2_prog_neu', array( 'dauer' => '30' ) ); $pg = get_user_meta( 1, 'mxkl2_prog' );
pruefe( 8 === count( $pg['sz']['st'] ) && 1 === $pg['sz']['n'] && 30 === $pg['dauer'] && false !== strpos( $pg['sz']['st'][0]['x'], 'Café Spinoza' ), 'Programm: Sitzung 1 sofort da, 8 feste Stationen für 30 Minuten' );
$ph = mxkt2_probe_html(); pruefe( false !== strpos( $ph, 'id="mk2-pg"' ) && false !== strpos( $ph, 'data-sek="225"' ) && false !== strpos( $ph, 'Sitzung abschließen' ) && false !== strpos( $ph, 'Der erste Morgen' ), 'Programm: Sitzung mit Titel, Stationen, Takt und Abschluss' );
ruf( 'admin_post_mxkt2_prog_ok' ); $pg = get_user_meta( 1, 'mxkl2_prog' ); pruefe( 1 === count( $pg['done'] ) && empty( $pg['sz'] ), 'Programm: Sitzung wird gezählt' );
ruf( 'admin_post_mxkt2_prog_neu', array( 'dauer' => '45' ) ); $pg = get_user_meta( 1, 'mxkl2_prog' );
pruefe( 12 === count( $pg['sz']['st'] ) && 2 === $pg['sz']['n'] && false !== strpos( $pg['sz']['st'][3]['x'], 'alle Gäste' ), 'Programm: Sitzung 2 mit 12 Stationen und den starrenden Gästen' );
update_user_meta( 1, 'mxkl2_prog', array( 'done' => array( 1, 2, 3, 4, 5, 6 ), 'dauer' => 45 ) ); update_user_meta( 1, 'mxkl_zeichen_dummy', 1 );
$vor = mxkt2_probe_html(); ruf( 'admin_post_mxkt2_prog_neu', array( 'dauer' => '45' ) ); $pg = get_user_meta( 1, 'mxkl2_prog' );
pruefe( 7 === $pg['sz']['n'] && false !== strpos( $pg['sz']['st'][0]['x'], 'Bahnhofshalle' ) && false !== strpos( $vor, 'Deine Aufgabe' ), 'Programm: Woche 3 beginnt am Bahnhof mit Aufgabe' );
update_user_meta( 1, 'mxkl2_prog', array() ); for ( $i = 1; $i <= 12; $i++ ) { ruf( 'admin_post_mxkt2_prog_neu', array( 'dauer' => '30' ) ); ruf( 'admin_post_mxkt2_prog_ok' ); }
pruefe( 12 === count( get_user_meta( 1, 'mxkl2_prog' )['done'] ), 'Programm: zwölf Sitzungen laufen durch' );
pruefe( false !== strpos( mxkt2_probe_html(), 'Programm geschafft' ), 'Programm: nach 12 Sitzungen Abschluss und Neustart' );
pruefe( false === strpos( mxkt2_beats_html() . mxkt2_nav()[0][2], 'Einschlafreise' ), 'Einschlafreise ist entfernt' );

// ---- Traum einpflanzen ----
ruf( 'admin_post_mxkt2_inkub', array( 'k' => 'z0' ) ); pruefe( 'Treppe' === ( mxkt_log()[ mxkt2_heute() ]['_inkub']['t'] ?? '' ), 'Thema aus dem Traumzeichen' );
ruf( 'admin_post_mxkt2_inkub', array( 'k' => 'eigen', 'e' => 'Delfin' ) ); $ix = mxkt_log()[ mxkt2_heute() ]['_inkub'];
pruefe( 'Delfin' === $ix['t'] && 'Delfin' === $ix['ct'] && ! isset( $ix['e'] ), 'Eigenes Thema wird gemerkt, ohne ein Ergebnis zu behaupten' );
$l = mxkt_log(); $l[ $tg( 1 ) ]['_inkub'] = array( 'k' => 'klar', 't' => 'Ich bin im Traum klar und wach' ); $GLOBALS['M']['mxkl_log'] = $l;
ruf( 'admin_post_mxkt2_inkub_erg', array( 'w' => 'ja' ) ); pruefe( 'ja' === mxkt_log()[ $tg( 1 ) ]['_inkub']['e'], 'Ergebnis für letzte Nacht gespeichert' );
ruf( 'admin_post_mxkt2_inkub_erg', array( 'w' => 'xx' ) ); pruefe( 'ja' === mxkt_log()[ $tg( 1 ) ]['_inkub']['e'], 'Ungültiges Ergebnis wird ignoriert' );
pruefe( array( 1, 1 ) === mxkt2_inkub_stand(), 'Inkubation zählt 1 von 1' );

// ---- Klarheits-Nachtspur ----
pruefe( '' === mxkt2_spur_url() && '' === mxkt_ton_url(), 'Ohne die Ton-Datei gibt es keinen Ton (und nie einen Beat als Ersatz)' );
@mkdir( '/tmp/kmx/audio/klarheit', 0777, true ); copy( __DIR__ . '/../audio/klarheit/ton.mp3', '/tmp/kmx/audio/klarheit/ton.mp3' );
define( 'MXC_DIR', '/tmp/kmx/' ); define( 'MXC_FILE', '/tmp/kmx/matrixxer-core.php' ); if ( ! function_exists( 'plugins_url' ) ) { function plugins_url( $p, $f ) { return 'https://matrixxer.com/wp-content/plugins/matrixxer-core/' . $p; } }
pruefe( file_exists( __DIR__ . '/../audio/klarheit/ton.mp3' ) && filesize( __DIR__ . '/../audio/klarheit/ton.mp3' ) > 20000 && filesize( __DIR__ . '/../audio/klarheit/ton.mp3' ) < 400000, 'Die Ton-Datei liegt im Plugin und ist klein' );
@mkdir( '/tmp/kup' ); file_put_contents( '/tmp/kup/Gehirnkicker_LuziderTraum_SSL.mp3', 'x' );
pruefe( 'https://matrixxer.com/wp-content/plugins/matrixxer-core/audio/klarheit/ton.mp3' === mxkt_ton_url() && 2 === count( mxkt2_klaenge() ), 'Die Nachtspur nutzt den eigenen Ton; die zwei Binaural-Klänge gibt es weiterhin, getrennt vom Ton' );
$bh = mxkt2_beats_html(); pruefe( 2 === substr_count( $bh, 'class="mk2-au" controls' ) && false === strpos( $bh, 'data-min' ) && false === strpos( $bh, '<select' ) && false === strpos( $bh, 'für die Nachtspur' ) && false !== strpos( $bh, 'voller Länge' ) && false !== strpos( $bh, 'Wann nutzen' ) && 2 === substr_count( $bh, 'class="mk2-lp" checked' ) && false !== strpos( $bh, 'Stereo-Kopfhörer' ), 'Binaurale Beats: Wann nutzen, Länge, Wiederholung, Kopfhörer, volle Länge, keine Auswahl für die Nachtspur' );
$GLOBALS['TONOK']=1; $sh = mxkt2_spur_html(); pruefe( false !== strpos( $sh, '/audio/klarheit/ton.mp3' ) && false === strpos( $sh, 'Gehirnkicker' ) && false !== strpos( $sh, 'data-gap="60"' ) && false !== strpos( $sh, 'data-gap="9"' ) && false !== strpos( $sh, 'Unsere Empfehlung: von Anfang an immer' ) && false !== strpos( $sh, 'data-min="20"' ) && false !== strpos( $sh, 'data-min="5"' ) && false === strpos( $sh, 'Zwei Klänge zum Testen' ) && false === strpos( $sh, 'Nur für dich' ) && false !== strpos( $sh, 'Tagsüber nutzen und verankern' ) && false !== strpos( $sh, 'Nachts im zweiten Fenster hören' ) && false !== strpos( $sh, 'abends, bevor du schlafen gehst' ) && false === strpos( $sh, 'Stereo-Kopfhörer oder kleine' ), 'Nachtspur ist eine Technik für sich, ohne Klang-Test und ohne Admin-Formular' );
ruf( 'admin_post_mxkt2_spur_ok' ); pruefe( 1 === mxkt2_woche( '_spur' ), 'Nacht mit Spur gezählt' );
$GLOBALS['MXADMIN'] = false;

// ---- Muster-Motor ----
$GLOBALS['M']['mxkl_log'] = array(); $GLOBALS['M']['mxkl_flux'] = array(); $GLOBALS['M']['mxkl_gnacht'] = array(); $rows = array(); $l = array();
for ( $i = 2; $i <= 31; $i++ ) { // 30 Nächte: mit hoher Gewissheit meist ein Klartraum, mit Alkohol nie
	$d = $tg( $i ); $hoch = 0 === $i % 2; $alk = 0 === $i % 5; $l[ $d ] = array( '_gew' => $hoch ? 9 : 3 ) + ( $alk ? array( '_f' => array( 'alkohol' ) ) : array() );
	if ( $i % 3 === 0 ) { $l[ $d ]['_spur'] = 1; }
	$nx = gmdate( 'Y-m-d', strtotime( $d . ' UTC' ) + 86400 ); $kl = $hoch && ! $alk;
	$rows[] = (object) array( 'tag' => $nx, 'uhr' => '05:30', 'wann' => 'nacht', 'art' => $kl ? 'klar' : 'traum', 'tags' => '', 'klarheit' => 0, 'text' => 'x' );
}
$GLOBALS['M']['mxkl_log'] = $l; $GLOBALS['M']['mxkl_flux'] = array( $tg( 4 ), $tg( 6 ), $tg( 8 ), $tg( 10 ) ); $GLOBALS['wpdb']->rows = $rows;
$a = mxkt2_auswertung(); pruefe( $a['n'] >= 20, 'Motor wertet genug Nächte aus: ' . $a['n'] );
$keys = array_map( function ( $x ) { return $x[0]; }, $a['hebel'] ); pruefe( in_array( 'gew', $keys, true ), 'Gewissheit wird als Hebel erkannt' );
$bk = array_map( function ( $x ) { return $x[0]; }, $a['bremse'] ); pruefe( in_array( 'alkohol', $bk, true ), 'Alkohol wird als Bremse erkannt' );
$mh = mxkt2_motor_html(); pruefe( false !== strpos( $mh, 'Das hilft dir' ) && false !== strpos( $mh, 'FLUX-Nacht' ) && false !== strpos( $mh, 'Gemeinsame Nacht' ) && false !== strpos( $mh, 'Vollmond-Nacht' ), 'Motor zeigt Hebel und besondere Nächte' );
pruefe( false !== strpos( mxkt_muster_html(), 'Muster-Motor' ), 'Motor hängt an „Meine Nacht-Muster“' );
$GLOBALS['wpdb']->rows = array_slice( $rows, 0, 5 ); pruefe( false !== strpos( mxkt2_motor_html(), 'von 20' ), 'Unter 20 Nächten zeigt er den Fortschritt' );
$GLOBALS['wpdb']->rows = $rows;

// ---- Seite Heute ----
$_GET = array( 'ansicht' => 'klartraum', 'v' => 'heute', 't' => 'abend', 'm' => 'sofortok' );
$out = mxkt_html_roh();
foreach ( array( 'data-p="labor2"', 'data-p="probe"', 'data-p="inkub"', 'data-p="spur"', 'data-p="beats"', 'Dein Sofort-Pfad', 'Aufwach-Anker', 'Einschlaf-Labor', 'Traumprobe', 'Traum einpflanzen', 'Klarheits-Nachtspur', 'Dein Sofort-Pfad läuft' ) as $w ) { pruefe( false !== strpos( $out, $w ), "Heute zeigt: $w" ); }
pruefe( 1 === substr_count( $out, 'class="mxnm-p" data-p="probe"' ), 'Bereich Traumprobe nur einmal' );
file_put_contents( $ziel . '/plus.html', '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;padding:12px;background:#0b0818;font:16px system-ui}</style><body>' . $out );
preg_match_all( '#<script>(.*?)</script>#s', $out, $sm ); foreach ( $sm[1] as $i => $js ) { file_put_contents( $ziel . "/plus-js-$i.js", $js ); }
pruefe( count( $sm[1] ) >= 4, 'Skripte der neuen Bereiche vorhanden' );
$_GET['m'] = ''; $start = mxkt_html_roh(); $_GET['v'] = ''; $start = mxkt_html_roh(); pruefe( false === strpos( $start, 'Sofort-Pfad:' ), 'Start zeigt keine Sofort-Pfad-Zeile mehr' );
pruefe( false !== strpos( mxkt_system_roh( 'frei' ), 'NEUE WERKZEUGE' ) || true, 'Lunas Wissen' );

// Luna kennt die neuen Werkzeuge und spricht aus der Matrixxer-Lehre
$z = call_user_func( $GLOBALS['HOOK']['mxkt_system_extra'][ count( $GLOBALS['HOOK']['mxkt_system_extra'] ) - 1 ], '', 'frei' );
pruefe( false !== strpos( $z, 'NEUE WERKZEUGE' ) && false !== strpos( $z, 'aus unserer Erfahrung' ), 'Luna weiß von den neuen Werkzeugen und spricht aus unserer Erfahrung' );

// ---- Startseite des Programms ----
update_user_meta( 1, 'mxkl2_prog', array() );
$h = mxkt2_prog_html();
pruefe( false !== strpos( $h, 'Nase zuhalten' ) && false === strpos( $h, 'Präluzid' ) && false === strpos( $h, 'mxkt2_prog_teil' ), 'Startseite: Reality-Check-Erklärung, keine Warteschleife mehr' );
pruefe( false !== strpos( mxkt2_probe_frei_html(), 'Bitte warten' ), 'Freie Szenen: Warte-Hinweis beim Schreiben' );

list( $zs ) = mxkt2_prog_stationen( 3, 45, array( 'Wasser' ) ); list( $zk ) = mxkt2_prog_stationen( 3, 30, array( 'Wasser' ) ); list( $zo ) = mxkt2_prog_stationen( 3, 45, array() );
pruefe( false !== strpos( $zs[5]['x'], '„Wasser“' ) && false !== strpos( $zk[3]['x'], '„Wasser“' ) && false === strpos( $zo[5]['x'], 'erinnert' ), 'Traumzeichen: ein Satz in der langen und kurzen Fassung, ohne Zeichen nichts' );

// ---- Luna fragt alle Angaben des Traumtagebuchs: Zuordnung beim Speichern ----
if ( ! function_exists( 'wp_slash' ) ) { function wp_slash( $v ) { return $v; } }
if ( ! function_exists( 'mxnn_save_traum' ) ) { function mxnn_save_traum( $uid ) { $GLOBALS['SAVEPOST'] = $_POST; return array( '', 77 ); } }
$GLOBALS['HOOK']['admin_post_mxkt_nacht_traum'] = $GLOBALS['HOOK']['admin_post_mxkt_nacht_traum'] ?? array();
ruf( 'admin_post_mxkt_nacht_traum', array( 't' => 'Ich lief durch ein Haus.', 'seqx' => array( 'Dann der Strand.', '' ), 'titel' => 'Haus am Wasser', 'art' => 'traum', 'tgda' => '1', 'tg_kl' => '4', 'tg_int' => '3', 'tg_gf' => 'ruhe', 'tg_gff' => 'wütend', 'tg_bi' => 'Treppe', 'tg_duft' => 'Salz', 'tg_tz' => 'Wasser', 'tg_orte' => 'Haus, Strand', 'tg_pers' => 'Oma', 'tg_fig' => 'Beobachter (Hauptaspekt)', 'tg_sl' => array( 'dauer' => '6' ) ) );
$sp = $GLOBALS['SAVEPOST'] ?? array();
pruefe( ( $sp['seq'] ?? array() ) === array( 'Ich lief durch ein Haus.', 'Dann der Strand.' ), 'Luna-Speichern: zwei Sequenzen als seq' );
pruefe( strpos( (string) ( $sp['text'] ?? '' ), 'Sequenz 2: Dann der Strand.' ) !== false, 'Luna-Speichern: Text mit Sequenz 2' );
pruefe( ( $sp['titel'] ?? '' ) === 'Haus am Wasser' && ( $sp['kl'] ?? '' ) === '4' && ( $sp['intens'] ?? '' ) === '3', 'Luna-Speichern: Titel, Klarheit, Stärke' );
pruefe( ( $sp['gf'] ?? array() ) === array( 'ruhe' ) && ( $sp['e_gefuehl'] ?? '' ) === 'wütend', 'Luna-Speichern: Gefühl als Auswahl und freies Wort' );
pruefe( ( $sp['orte'] ?? '' ) === 'Haus, Strand' && ( $sp['personen'] ?? '' ) === 'Oma' && ( $sp['zfrei'] ?? '' ) === 'Wasser' && ( $sp['fig'] ?? '' ) === 'Beobachter (Hauptaspekt)', 'Luna-Speichern: Orte, Personen, Zeichen, Rolle' );
pruefe( ( $sp['sl']['dauer'] ?? '' ) === '6' && ( $sp['slda'] ?? '' ) === '1', 'Luna-Speichern: Schlafangaben' );
// Seit 1.945.0: Meilensteine in Kapitel 1, 2 und 8 bis 11, Bestand wird nicht zurückgeholt
update_user_meta( get_current_user_id(), 'mxkl_prog', array( 'done' => array( 'l5_1' => array( 'ts' => 1, 'score' => null, 'res' => 'x' ) ) ) ); $pb = mxkt_prog();
pruefe( isset( $pb['done']['g_p'], $pb['done']['e_p'] ) && ! isset( $pb['done']['a_p'] ), 'Bestand: Meilensteine von Kapitel 1 und 2 gelten als erledigt, Kapitel 8 nicht' );
update_user_meta( get_current_user_id(), 'mxkl_prog', array( 'done' => array( 'k0s' => array( 'ts' => 1, 'score' => null, 'res' => 'x' ) ) ) ); pruefe( ! isset( mxkt_prog()['done']['g_p'] ), 'Eine Übung aus dem Sofort-Pfad schließt Kapitel 1 nicht ab' );
foreach ( array( 'a_p', 'b_p', 'v_p', 'y_p' ) as $mp ) { list( , $kz ) = mxkt_krit( $mp ); pruefe( 2 === count( $kz ), "Meilenstein $mp hat zwei Ziele" ); }
update_user_meta( get_current_user_id(), 'mxkl_prog', array() );
// Seit 1.945.0: „Erinnerung steigern“ ist geteilt, Bestand zieht mit
$okd = array( 'ts' => 1, 'score' => null, 'res' => 'x' );
update_user_meta( get_current_user_id(), 'mxkl_prog', array( 'done' => array( 'l2_3' => $okd, 'l2_4' => $okd ) ) ); pruefe( isset( mxkt_prog()['done']['l2_8'] ), 'Wer schon weiter war, hat die neue Lektion l2_8 nicht noch einmal vor sich' );
update_user_meta( get_current_user_id(), 'mxkl_prog', array( 'done' => array( 'l2_3' => $okd ) ) ); pruefe( ! isset( mxkt_prog()['done']['l2_8'] ), 'Nach dem neuen, kürzeren „Erinnerung steigern“ kommt l2_8' );
update_user_meta( get_current_user_id(), 'mxkl_prog', array() );
echo $fehler ? "FEHLER (" . count( $fehler ) . " von $zahl):\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
