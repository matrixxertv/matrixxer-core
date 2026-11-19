<?php
/** Feste Prüfung: Stationen in „Mein Tag“ (seit 1.493.0). Jede Kachel landet in einer der sechs Stationen, die Seite enthält alle sechs Knöpfe und den Check-in in der Karte. Aufruf: php tests/stationen-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); define( 'ABSPATH', '/test/' );
function add_action() {} function add_filter() {} function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
require dirname( __DIR__ ) . '/modules/99-dein-tag.php';
$f = array(); $st = mxdd_stationen();
if ( 6 !== count( $st ) ) { $f[] = 'Es müssen sechs Stationen sein'; }
$farben = array(); foreach ( $st as $d ) { $farben[] = $d[2]; } if ( count( array_unique( $farben ) ) !== count( $farben ) ) { $f[] = 'Jede Station braucht eine eigene Farbe'; }
$soll = array(
	array( array( 'sid' => 'lb_tagebuch' ), 'Logbuch', 'sc' ), array( array( 'sid' => 'lb_ernaehrung' ), 'Logbuch', 'ko' ), array( array( 'sid' => 'lb_zyklus' ), 'Logbuch', 'ko' ),
	array( array( 'sid' => 'lb_stimmung' ), 'Logbuch', 'an' ), array( array( 'sid' => 'dy_1' ), 'Daily', 'ue' ), array( array( 'sid' => 'as_wechsel' ), 'Beobachter', 'an' ),
	array( array( 'sid' => 'nl_zeichen' ), 'Nachtlabor', 'na' ), array( array( 'sid' => 'zk_rc' ), 'Zähler', 'ue' ), array( array( 'sid' => 'wb_woche' ), '52 Wochen', 'ue' ),
	array( array( 'sid' => 'g_wandel' ), 'Mentor Portal', 'be' ), array( array( 'sid' => 'g_satz' ), 'Mentor Portal', 'an' ), array( array( 'sid' => 'wb_flux' ), 'FLUX', 'be' ),
	array( array( 'sid' => 'wb_lesen' ), 'Austausch & Beiträge', 'be' ), array( array( 'sid' => 'neu_x' ), 'Unbekannt', 'ue' ),
);
foreach ( $soll as $s ) { $ist = mxdd_station( $s[0], $s[1] ); if ( $ist !== $s[2] ) { $f[] = $s[0]['sid'] . ' (' . $s[1] . ') gehört zu ' . $s[2] . ', ist aber ' . $ist; } if ( ! isset( $st[ $ist ] ) ) { $f[] = 'Unbekannte Station: ' . $ist; } }
$h = mxdd_stationen_html( '<div id="mxci"></div>', array( 'ue' => '<button class="mxdd-k"></button>', 'xx' => 'darf nicht erscheinen' ) );
if ( 6 !== substr_count( $h, 'class="mxsn-t"' ) ) { $f[] = 'Sechs Stations-Knöpfe erwartet'; }
if ( false === strpos( $h, 'id="mxci"' ) || strpos( $h, 'id="mxci"' ) < strpos( $h, 'mxsn-pb' ) ) { $f[] = 'Der Check-in muss in der Karte stehen'; }
if ( 1 !== substr_count( $h, 'mxsn-kg' ) || false !== strpos( $h, 'darf nicht erscheinen' ) ) { $f[] = 'Kachel-Gruppen nur für bekannte Stationen mit Kacheln'; }
echo $f ? "FEHLER:\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK (Stationen in Mein Tag)\n"; exit( $f ? 1 : 0 );
