<?php
/** Kompletter Deep Dive am Stück (seit 1.996.0): Bekanntes wird übernommen, kein Feld geht verloren, einzelne Stationen bleiben unverändert. Aufruf: php tests/deep-dive-faden-test.php */
if ( PHP_SAPI !== 'cli' ) { exit; }
$t = (string) file_get_contents( __DIR__ . '/deep-dive-test.php' ); eval( substr( $t, 5, strpos( $t, '// Die KI: nimmt' ) - 5 ) );
function mxw_claude( $sys, $api, $max, $tag ) { $GLOBALS['KI_SYS'][] = $sys; $a = array_shift( $GLOBALS['KI'] ); return array( null !== $a, json_encode( $a, JSON_UNESCAPED_UNICODE ) ); }
$R = dirname( __DIR__ ); require_once $R . '/includes/glaubenskarte.php'; require_once $R . '/modules/98-durchlauf.php';
$fehler = array(); $zahl = 0; if ( ! function_exists( 'pruefe' ) ) { function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } } }
$z = time(); $g = function ( $teil, $d, $ref = array() ) use ( &$z ) { $z++; return array( 'id' => 'a' . $teil, 'teil' => $teil, 'lauf' => 'abc', 'ts' => $z, 'daten' => $d, 'ref' => $ref, 'fertig' => 1 ); };
$t1 = $g( 1, array( 'aspekt' => 'Der Schüchterne', 'aspekt_name' => 'Der Stille', 'reaktion' => 'Ich habe geschwiegen', 'koerper' => 'Hals', 'glaubenssatz' => 'Ich zähle nicht', 'glaub_thema' => 'Eigener Wert', 'a1' => 'Ich will dich schützen', 'a2' => 'Dass es weh tut', 'a3' => 'Zeit', 'vereinbarung' => 'Ich sage einen Satz', 'wo' => 'Café' ), array( 'vid' => 'vvv' ) );
list( $k, $v ) = mxdk_faden_bekannt( array( $t1 ), 'abc', 0, 2 );
$d2 = mxdk_faden_daten( 2, $k ); pruefe( 'Der Stille' === $d2['aspekt_name'] && 'Ich will dich schützen' === $d2['p_dient'] && 'Dass es weh tut' === $d2['p_angst'] && 'Ich habe geschwiegen' === $d2['p_zeigt'], 'Zwei Seiten beginnt mit dem, was der Trigger ergeben hat' );
$d3 = mxdk_faden_daten( 3, $k ); pruefe( 'Eigener Wert' === $d3['g_thema'] && 'Ich zähle nicht' === $d3['g_kern'], 'Glaubenssätze beginnt beim Kernsatz' );
$d5 = mxdk_faden_daten( 5, $k ); pruefe( 'vvv' === $v && 'Ich sage einen Satz' === $d5['vereinbarung'] && 'Zeit' === $d5['a3'], 'Aspektarbeit führt dasselbe Gespräch weiter' );
list( $k2 ) = mxdk_faden_bekannt( array( $t1, $g( 2, array( 'p_angst_tief' => 'Allein zu sein' ) ) ), 'abc', 0, 6 ); pruefe( 'Allein zu sein' === mxdk_faden_daten( 6, $k2 )['w_angst'], 'Widerstände bekommt die tiefste Angst' );
pruefe( array() === mxdk_faden_daten( 5, array() ) && array() === mxdk_faden_daten( 1, $k ), 'Ohne Vorwissen und beim Trigger wird nichts vorausgefüllt' );
$ka = mxdk_faden_daten( 3, array( 'glaub_thema' => 'Etwas Eigenes' ) ); pruefe( ! isset( $ka['g_thema'] ), 'Ein unbekanntes Oberthema wird nicht übernommen' );
// Kein Feld verschwindet: jedes Feld ist entweder übernommen oder steht als „noch leer“ im Auftrag
foreach ( array( 1, 2, 3, 5, 6 ) as $tl ) {
	$d = mxdk_faden_daten( $tl, $k ); $a = mxdk_faden_auftrag( $tl, $k, $d ); preg_match( '/Noch leer: ([^.]*)\./u', $a, $m ); $leer = explode( ', ', $m[1] ); $fehlt = array();
	foreach ( array_keys( mxdk_felder_teil( $tl ) ) as $f ) { if ( 'spaeter' !== $f && empty( $d[ $f ] ) && ! in_array( $f, $leer, true ) ) { $fehlt[] = $f; } }
	pruefe( ! $fehlt && false !== strpos( $a, 'AUFTRAG DIESER STATION' ) && isset( mxdk_felder_teil( $tl )['spaeter'] ), "Teil $tl: kein Feld geht verloren" );
}
pruefe( false !== strpos( mxdk_faden_auftrag( 5, $k, $d5 ), 'drei Fragen stellst du nicht noch einmal' ) && false !== strpos( mxdk_faden_auftrag( 5, array(), array() ), 'Führe es vollständig' ), 'Aspektarbeit: vollständig, wenn es das Gespräch noch nicht gab' );
// Phasen: am Stück darf eine schon gefüllte Phase übersprungen werden, einzeln nicht
$lauf5 = function ( $kd ) use ( $d5 ) { $s = array( 'id' => 'b' . $kd, 'lauf' => 'abc', 'ts' => time(), 'upd' => 0, 'msgs' => array(), 'daten' => $d5, 'vs' => array(), 'fertig' => 0, 'ph' => 'ankommen', 'ref' => array(), 'teil' => 5, 'gs' => array() ) + ( $kd ? array( 'kd' => 1 ) : array() ); $GLOBALS['KI'] = array( array( 'antwort' => 'Weiter?', 'phase' => 'vereinbarung', 'daten' => array() ) ); return mxdk_runde( 1, $s, '' )[1]['ph']; };
pruefe( 'vereinbarung' === $lauf5( 1 ) && 'gespraech' === $lauf5( 0 ), 'Phasen: nur am Stück und nur wenn alles darin steht' );
// Zahlen
pruefe( '4' === mxdk_zahl( 'glaub_staerke', 'Eine 4. Dafür spricht viel' ) && '' === mxdk_zahl( 'glaub_staerke', '9' ) && '25' === mxdk_zahl( 'annahme_nach', 'Noch 25 Prozent' ) && '' === mxdk_zahl( 'was', '4' ) && '' === mxdk_zahl( 'p_vor', 'weiß nicht' ), 'Zahlen aus der Antwort' );
$s = array( 'id' => 'c', 'lauf' => 'x', 'ts' => time(), 'upd' => 0, 'msgs' => array( array( 'r' => 'a', 't' => 'Wie stark?', 'j' => array( 'z' => 'glaub_staerke', 'p' => 'ursprung' ) ) ), 'daten' => array( 'aspekt' => 'Der Schüchterne' ), 'vs' => array(), 'fertig' => 0, 'ph' => 'ursprung', 'ref' => array(), 'teil' => 1, 'gs' => array() );
$GLOBALS['KI'] = array( array( 'antwort' => 'Danke.', 'phase' => 'ursprung', 'daten' => array( 'beweis_dagegen' => 'Kolleginnen' ), 'frage' => '' ) ); $r = mxdk_runde( 1, $s, 'Eine 4. Dagegen sprechen meine Kolleginnen' );
pruefe( '4' === $r[1]['daten']['glaub_staerke'], 'Eine übersehene Zahl wird nachgetragen' );
// Seit 1.996.2: Antworten auf eine gezielte Frage gehen nicht verloren, der Anfangswert bleibt, keine Rücksprünge, eigenes Tageslimit
$runde = function ( $daten, $ph, $frage, $ki, $text ) { $GLOBALS['KI'] = array( $ki + array( 'antwort' => 'Danke dir.', 'daten' => array() ) ); $s = array( 'id' => 'd', 'lauf' => 'x', 'kd' => 1, 'ts' => time(), 'upd' => 0, 'msgs' => array( array( 'r' => 'a', 't' => 'Frage?', 'j' => array( 'z' => $frage, 'p' => $ph ) ) ), 'daten' => $daten + array( 'aspekt' => 'Der Schüchterne' ), 'vs' => array(), 'fertig' => 0, 'ph' => $ph, 'ref' => array(), 'teil' => 1, 'gs' => array() ); return mxdk_runde( 1, $s, $text )[1]; };
$r = $runde( array(), 'muster', 'spiegel', array( 'phase' => 'muster', 'frage' => 'warum' ), 'Dass ich strenger mit anderen bin als mit mir.' ); pruefe( 'Dass ich strenger mit anderen bin als mit mir.' === ( $r['daten']['spiegel'] ?? '' ) && 'warum' === end( $r['msgs'] )['j']['z'], 'Nicht eingetragene Antwort wird übernommen' );
foreach ( array( 'Ja, genau so ist es', 'Weiß nicht so recht', 'Ich weiß es nicht', 'Was meinst du damit?', 'Kurz' ) as $x ) { pruefe( '' === mxdk_antwort_fuer( 'spiegel', $x ), 'Keine echte Antwort: ' . $x ); }
pruefe( '' === mxdk_antwort_fuer( 'aspekt', 'Das war der Wütende in mir' ) && '' === mxdk_antwort_fuer( 'w_form', 'Ich lenke mich immer ab' ), 'Feste Listen werden nie wörtlich gefüllt' );
$r = $runde( array( 'spiegel' => 'Alt' ), 'muster', 'spiegel', array( 'phase' => 'muster' ), 'Etwas ganz anderes heute' ); pruefe( 'Alt' === $r['daten']['spiegel'], 'Vorhandenes wird nicht überschrieben' );
$r = $runde( array( 'glaub_staerke' => '4' ), 'ursprung', '', array( 'phase' => 'ursprung', 'daten' => array( 'glaub_staerke' => '2' ) ), 'Jetzt nur noch 40 Prozent' ); pruefe( '4' === $r['daten']['glaub_staerke'] && '2' === $r['daten']['glaub_staerke_nach'], 'Der Wert vom Anfang bleibt' );
$r = $runde( array( 'staerke_vor' => '4' ), 'ankommen', '', array( 'phase' => 'ankommen', 'daten' => array( 'staerke_vor' => '7' ) ), 'Ich habe mich vertan, es sind 7' ); pruefe( '7' === $r['daten']['staerke_vor'], 'Eine Verbesserung gilt' );
$r = $runde( array(), 'integration', '', array( 'phase' => 'muster' ), 'Ruhig' ); pruefe( 'integration' === $r['ph'], 'Kein Rücksprung in der Schrittanzeige' );
$b = mxdk_beantwortet( $r ); pruefe( false !== strpos( mxdk_beantwortet( array( 'teil' => 1, 'ph' => 'muster', 'daten' => array( 'spiegel' => 'x' ) ) ), 'SCHON BEANTWORTET (frage danach nicht noch einmal, auch nicht mit anderen Worten): spiegel.' ), 'Alma bekommt die Liste des Beantworteten' );
update_user_meta( 1, 'mxdl_tag', array( wp_date( 'Y-m-d' ) => array( 'c' => 130, 's' => 9 ) ) ); pruefe( '' !== mxdk_tag_pruefen( 1, false ) && '' === mxdk_tag_pruefen( 1, false, true ) && '' === mxdk_tag_pruefen( 1, true, true ), 'Der komplette Durchlauf bricht nicht am Tageslimit ab' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen, roter Faden)\n"; exit( $fehler ? 1 : 0 );
