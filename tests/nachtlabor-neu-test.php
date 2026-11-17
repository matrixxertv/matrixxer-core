<?php
/**
 * Feste Prüfung für die neue Nachtlabor-Ansicht (ohne WordPress). Aufruf: php tests/nachtlabor-neu-test.php
 * Geprüft wird das Rechnen: Angaben zerlegen, Schlagworte und Traumzeichen mischen (Fremdes bleibt), Klartraum-Leiter, 28 Nächte, Traumatlas,
 * dazu das neue „Heute“: Tageszeit, Technik-Karten aus der Academy, Stand des Experiments.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
function add_action() {} function add_filter() {}
function mxtr_kat() {
	return array( 'bild' => array( 'Bilder', array( 'fliegen' => 'Fliegen', 'wasser' => 'Wasser', 'raeume' => 'Häuser und Räume' ) ), 'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe', 'freude' => 'Freude', 'angst' => 'Angst' ) ),
		'sinne' => array( 'Geruch, Klang, Körper', array( 'vibration' => 'Vibration' ) ) );
}
require dirname( __DIR__ ) . '/modules/107-nachtlabor-neu.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

// Angaben zerlegen
pruefe( mxnn_teile( 'Altes Haus, Keller und Garten; Meer · Wald' ) === array( 'Altes Haus', 'Keller', 'Garten', 'Meer', 'Wald' ), 'Teile: ' . json_encode( mxnn_teile( 'Altes Haus, Keller und Garten; Meer · Wald' ), JSON_UNESCAPED_UNICODE ) );
pruefe( mxnn_teile( '' ) === array() && mxnn_teile( ' , ' ) === array(), 'Teile leer' );
pruefe( mxnn_teile( 'Hund' ) === array( 'Hund' ) && mxnn_teile( 'Sandra und Tom' ) === array( 'Sandra', 'Tom' ) && mxnn_teile( 'Grund' ) === array( 'Grund' ), 'Teile und/Grund' );
pruefe( count( mxnn_teile( str_repeat( 'x', 60 ) ) ) === 0, 'zu lange Angabe ist kein Atlas-Eintrag' );

// Schlagworte: Gefühle und Bilder werden ersetzt, eigene (~) und andere Gruppen bleiben
pruefe( mxnn_tags_lesen( 'gefuehl:ruhe,bild:wasser,sinne:vibration,gefuehl:~Heimweh' ) === array( 'gefuehl' => array( 'ruhe' ), 'bild' => array( 'wasser' ) ), 'Tags lesen' );
pruefe( mxnn_tags_mix( 'gefuehl:ruhe,sinne:vibration,gefuehl:~Heimweh,bild:fliegen', array( 'freude' ), array( 'wasser' ) ) === 'sinne:vibration,gefuehl:~Heimweh,gefuehl:freude,bild:wasser', 'Tags mischen: ' . mxnn_tags_mix( 'gefuehl:ruhe,sinne:vibration,gefuehl:~Heimweh,bild:fliegen', array( 'freude' ), array( 'wasser' ) ) );
pruefe( mxnn_tags_mix( '', array( 'freude', 'freude', 'gibtsnicht', 'RUHE<script>' ), array() ) === 'gefuehl:freude', 'Tags: nur bekannte, keine doppelten: ' . mxnn_tags_mix( '', array( 'freude', 'freude', 'gibtsnicht', 'RUHE<script>' ), array() ) );
pruefe( mxnn_tags_mix( 'gefuehl:ruhe,bild:wasser', array(), array() ) === '', 'Tags: alles abgewählt' );
pruefe( mxnn_tags_mix( 'sinne:vibration', array(), array() ) === 'sinne:vibration', 'Tags: fremde bleiben' );

// Traumzeichen: freier Text bleibt, eigene Zeichen nach Auswahl
$liste = array( 'Wasser', 'Altes Haus', 'Fliegen' );
pruefe( mxnn_zeichen_mix( 'Ich konnte fliegen, dachte aber, das ist normal. · Wasser', array( 'altes haus' ), $liste ) === 'Ich konnte fliegen, dachte aber, das ist normal. · Altes Haus', 'Zeichen mischen: ' . mxnn_zeichen_mix( 'Ich konnte fliegen, dachte aber, das ist normal. · Wasser', array( 'altes haus' ), $liste ) );
pruefe( mxnn_zeichen_mix( '', array( 'Wasser', 'Wasser', 'Unbekannt' ), $liste ) === 'Wasser', 'Zeichen: nur eigene, keine doppelten' );
pruefe( mxnn_zeichen_mix( 'Wasser · Fliegen', array(), $liste ) === '', 'Zeichen: abgewählt' );
pruefe( mxnn_zeichen_teile( ' A · B ·  · C ' ) === array( 'A', 'B', 'C' ), 'Zeichen-Teile' );

// Klartraum-Leiter
$l = mxnn_leiter_aus( array() ); pruefe( 7 === count( $l['s'] ) && 0 === $l['dran'] && ! $l['s'][0]['ok'] && 0 === $l['s'][0]['n'] && 5 === $l['s'][0]['z'], 'Leiter leer' );
$l = mxnn_leiter_aus( array( 'er' => 8, 'serie' => 6, 'tz' => 3, 'rct' => 2, 'prae' => 0, 'klar' => 1 ) );
pruefe( $l['s'][0]['ok'] && 5 === $l['s'][0]['n'] && 1 === $l['dran'] && 6 === $l['s'][1]['n'] && $l['s'][2]['ok'] && ! $l['s'][3]['ok'] && $l['s'][4]['ok'] && $l['s'][5]['ok'] && ! $l['s'][6]['ok'] && 1 === $l['s'][6]['n'], 'Leiter gemischt: ' . json_encode( $l ) );
$l = mxnn_leiter_aus( array( 'er' => 50, 'serie' => 30, 'tz' => 9, 'rct' => 40, 'prae' => 3, 'klar' => 12 ) ); pruefe( -1 === $l['dran'] && 5 === $l['s'][6]['n'], 'Leiter fertig' );
$l = mxnn_leiter_aus( array( 'er' => 5, 'serie' => 7, 'tz' => 3, 'rct' => 7, 'prae' => 1, 'klar' => 0 ) ); pruefe( 5 === $l['dran'] && $l['s'][4]['ok'], 'Leiter: präluzid geschafft, Klartraum dran' );

// 28 Nächte
$r = function ( $tag, $art ) { return (object) array( 'tag' => $tag, 'art' => $art ); };
$b = mxnn_band_aus( array( $r( '2026-11-12', 'klar' ), $r( '2026-11-11', 'nichts' ), $r( '2026-11-10', 'traum' ), $r( '2026-11-08', 'astral' ), $r( '2026-10-01', 'traum' ) ), '2026-11-12' );
pruefe( 28 === count( $b ) && 'k' === $b[27]['s'] && 'n' === $b[26]['s'] && 'e' === $b[25]['s'] && '' === $b[24]['s'] && 'k' === $b[23]['s'] && '12.11.' === $b[27]['l'] && '16.10.' === $b[0]['l'] && '' === $b[0]['s'], '28 Nächte: ' . json_encode( array_slice( $b, -5 ) ) );
pruefe( 28 === count( mxnn_band_aus( array(), '2026-03-01' ) ) && '2.2.' === mxnn_band_aus( array(), '2026-03-01' )[0]['l'], '28 Nächte über den Monatswechsel' );

// Traumatlas
$t = function ( $text, $tags, $e ) { return (object) array( 'text' => $text, 'tags' => $tags, 'eindruck' => json_encode( $e, JSON_UNESCAPED_UNICODE ) ); };
$a = mxnn_atlas_aus( array(
	$t( 'Ich laufe durch ein altes Haus, überall Wasser.', 'gefuehl:ruhe,bild:wasser', array( 'orte' => 'Altes Haus, Keller', 'personen' => 'Oma' ) ),
	$t( 'Am Meer.', 'gefuehl:ruhe,gefuehl:freude,bild:wasser,sinne:vibration', array( 'orte' => 'meer, Meer', 'personen' => 'Oma und Thomas', 'zeichen' => 'Fliegen' ) ),
	$t( 'Wieder das alte Haus.', '', array( 'orte' => 'altes haus' ) ),
	$t( '', 'bild:~Einhorn', array() ),
), $liste );
pruefe( $a['zeichen'] === array( array( 'Wasser', 1 ), array( 'Altes Haus', 1 ), array( 'Fliegen', 1 ) ), 'Atlas Zeichen: ' . json_encode( $a['zeichen'], JSON_UNESCAPED_UNICODE ) );
pruefe( in_array( array( 'Altes Haus', 2 ), $a['orte'], true ) && in_array( array( 'Haus', 2 ), $a['orte'], true ) && in_array( array( 'meer', 1 ), $a['orte'], true ) && in_array( array( 'Keller', 1 ), $a['orte'], true ) && 4 === count( $a['orte'] ), 'Atlas Orte: ' . json_encode( $a['orte'], JSON_UNESCAPED_UNICODE ) );
pruefe( $a['personen'] === array( array( 'Oma', 2 ), array( 'Thomas', 1 ) ), 'Atlas Personen: ' . json_encode( $a['personen'], JSON_UNESCAPED_UNICODE ) );
pruefe( array( array( 'Ruhe', 2 ), array( 'Freude', 1 ) ) === $a['gefuehle'] && in_array( array( 'Wasser', 2 ), $a['bilder'], true ) && 4 === $a['n'], 'Atlas Gefühle/Bilder: ' . json_encode( array( $a['gefuehle'], $a['bilder'] ), JSON_UNESCAPED_UNICODE ) );
$viel = array(); for ( $i = 0; $i < 12; $i++ ) { $viel[] = $t( '', '', array( 'orte' => 'Ort' . $i ) ); } pruefe( 8 === count( mxnn_atlas_aus( $viel, array() )['orte'] ), 'Atlas: höchstens 8 je Gruppe' );
pruefe( mxnn_atlas_aus( array(), $liste ) === array( 'zeichen' => array(), 'orte' => array(), 'personen' => array(), 'gefuehle' => array(), 'bilder' => array(), 'n' => 0, 'vor' => array() ), 'Atlas leer' );

// Anzeige
pruefe( '✨' === mxnn_bild( 'klar' ) && '🌙' === mxnn_bild( 'traum' ) && '☀️' === mxnn_bild( 'traum', 'mittag' ) && '🌀' === mxnn_bild( 'hypno_s' ) && '💤' === mxnn_bild( 'nichts' ), 'Bild je Art' );
$j = gmdate( 'Y' ); $lab = mxnn_label( (object) array( 'tag' => '2020-03-02', 'wann' => 'mittag' ) ); pruefe( 'Mo, 2.3.2020 · Mittagsschlaf' === $lab, 'Label mit Jahr und Mittagsschlaf: ' . $lab );
pruefe( 0 === strpos( mxnn_label( (object) array( 'tag' => $j . '-01-05', 'wann' => 'hyp_abend' ) ), mxnn_label( (object) array( 'tag' => $j . '-01-05', 'wann' => 'nacht' ) ) ) && false !== strpos( mxnn_label( (object) array( 'tag' => $j . '-01-05', 'wann' => 'hyp_abend' ) ), 'Hypnagog' ), 'Label Hypnagog' );
pruefe( array_keys( mxnn_plan_kurz() ) === array( 'm1', 'm2', 't1', 'a5', 'n1' ), 'Schritte wie im bisherigen Plan' );

// Neues „Heute“: Tageszeit, Techniken, Experiment
pruefe( 'nacht' === mxnn_phase( 0 ) && 'nacht' === mxnn_phase( 3 ) && 'morgen' === mxnn_phase( 4 ) && 'morgen' === mxnn_phase( 10 ) && 'tag' === mxnn_phase( 11 ) && 'tag' === mxnn_phase( 16 ) && 'abend' === mxnn_phase( 17 ) && 'abend' === mxnn_phase( 23 ), 'Tageszeit im Nacht-Kreis' );
pruefe( 'mildabsichtsetzen' === mxnn_tid( 'MILD (Absicht setzen)' ) && 'zaehlenindentraum' === mxnn_tid( 'Zählen in den Traum' ) && '3draum' === mxnn_tid( '3D-Raum' ) && '' === mxnn_tid( ' – ' ), 'Technik-Kennung: ' . mxnn_tid( 'Zählen in den Traum' ) );
$tn = mxnn_tech_norm( array( array( 'Atem zählen', 'So geht es.', 'Tipp.' ), array( 'Atem zählen', 'doppelt' ), array( '', 'ohne Namen' ), array( 'Seil', 'Zieh dich hoch.' ) ) );
pruefe( 2 === count( $tn ) && array( 'id' => 'atemzaehlen', 'n' => 'Atem zählen', 'w' => 'So geht es.', 't' => 'Tipp.', 'g' => '' ) === $tn[0] && '' === $tn[1]['t'], 'Techniken säubern: ' . json_encode( $tn, JSON_UNESCAPED_UNICODE ) );
// Die Technik-Karten kommen aus der Academy: je Fokus eine volle Liste mit eindeutigen Kennungen
function is_user_logged_in() { return true; }
require dirname( __DIR__ ) . '/modules/90-academy.php';
$te = mxnn_techniken();
pruefe( array_keys( $te ) === array_keys( mxnn_fokusse() ) && count( $te['erinnern'] ) >= 5 && count( $te['klar'] ) >= 10 && 10 === count( $te['hypno'] ) && count( $te['astral'] ) >= 10, 'Techniken je Fokus: ' . json_encode( array_map( 'count', $te ) ) );
foreach ( $te as $f => $l ) { foreach ( $l as $x ) { if ( '' === $x['id'] || '' === trim( $x['n'] ) || '' === trim( $x['w'] ) ) { pruefe( false, "Technik unvollständig ($f): " . json_encode( $x, JSON_UNESCAPED_UNICODE ) ); } } }
pruefe( 'MILD (Absicht setzen)' === $te['klar'][0]['n'] && 'Projektionsmethode' === $te['astral'][0]['n'] && 'Atem zählen' === $te['hypno'][0]['n'], 'Erste Technik je Fokus wie in der Academy' );
// Stand des Experiments
$x = mxnn_exp_aus( array(), '2026-11-13', '2026-11-13', $te, 'klar' );
pruefe( 'klar' === $x['f'] && 'mildabsichtsetzen' === $x['tid'] && 0 === $x['n'] && 14 === $x['ziel'] && false === $x['an'] && false === $x['mi'] && false === $x['wach'] && '' === $x['vor'], 'Experiment leer: ' . json_encode( $x ) );
pruefe( 'erinnern' === mxnn_exp_aus( array(), '2026-11-13', '2026-11-13', $te )['f'] && 'erinnern' === mxnn_exp_aus( array( 'f' => 'gibtsnicht' ), '2026-11-13', '2026-11-13', $te, 'quatsch' )['f'], 'Fokus: unbekannt wird Erinnern' );
$m = mxnn_exp_nacht( array( 'f' => 'klar' ), '2026-11-11', 'klar', 'mildabsichtsetzen', true ); $m = mxnn_exp_nacht( $m, '2026-11-12', 'klar', 'mildabsichtsetzen', true ); $m = mxnn_exp_nacht( $m, '2026-11-10', 'klar', 'wildirektindentraum', true );
$x = mxnn_exp_aus( $m, '2026-11-13', '2026-11-13', $te, 'erinnern' );
pruefe( 2 === $x['n'] && false === $x['an'] && 'MILD (Absicht setzen)' === $x['vor'], 'Zwei Nächte mit MILD, heute noch offen, letzte Nacht MILD: ' . json_encode( $x, JSON_UNESCAPED_UNICODE ) );
$m = mxnn_exp_nacht( $m, '2026-11-13', 'klar', 'mildabsichtsetzen', true ); $x = mxnn_exp_aus( $m, '2026-11-13', '2026-11-13', $te );
pruefe( 3 === $x['n'] && true === $x['an'], 'Heute Nacht vorgenommen zählt mit' );
pruefe( '' === mxnn_exp_aus( $m, '2026-11-12', '2026-11-13', $te )['vor'] && true === mxnn_exp_aus( $m, '2026-11-12', '2026-11-13', $te )['an'], 'Vor 5 Uhr läuft noch die Nacht von gestern' );
$m = mxnn_exp_wach( $m, '2026-11-13', true ); pruefe( true === mxnn_exp_aus( $m, '2026-11-13', '2026-11-13', $te )['wach'] && 'mildabsichtsetzen' === $m['n']['2026-11-13']['t'], 'Wach gewesen, Technik bleibt' );
$m = mxnn_exp_nacht( $m, '2026-11-13', 'klar', 'mildabsichtsetzen', false ); pruefe( array( 'w' => 1 ) === $m['n']['2026-11-13'] && 2 === mxnn_exp_aus( $m, '2026-11-13', '2026-11-13', $te )['n'], 'Zurückgenommen: Wach-Haken bleibt' );
$m = mxnn_exp_wach( $m, '2026-11-13', false ); pruefe( ! isset( $m['n']['2026-11-13'] ), 'Leerer Tag wird entfernt' );
// Fokus Astral: eigene Technik, mittags geübt zählt, Klartraum-Nächte zählen nicht mit
$m['f'] = 'astral'; $m['t'] = array( 'astral' => 'seil', 'klar' => 'gibtsnichtmehr' ); $m = mxnn_exp_nacht( $m, '2026-11-13m', 'astral', 'seil', true ); $x = mxnn_exp_aus( $m, '2026-11-13', '2026-11-13', $te );
pruefe( 'astral' === $x['f'] && 'seil' === $x['tid'] && 1 === $x['n'] && true === $x['mi'] && false === $x['an'], 'Astral mittags: ' . json_encode( $x ) );
$m['f'] = 'klar'; pruefe( 'mildabsichtsetzen' === mxnn_exp_aus( $m, '2026-11-13', '2026-11-13', $te )['tid'], 'Gelöschte Technik fällt auf die erste zurück' );

// Mein Weg: Protokoll-Zahlen, vier Wege, Tage, welche Technik wirkt
$zr = function ( $tag, $art, $wann = 'nacht', $pr = '' ) { return (object) array( 'tag' => $tag, 'art' => $art, 'wann' => $wann, 'eindruck' => '' !== $pr ? json_encode( array( 'pr' => $pr ) ) : '' ); };
$pz = mxnn_pr_zahlen_aus( array( $zr( '2026-11-01', 'astral_v', 'mittag', 'a_schwere,a_vibration' ), $zr( '2026-11-02', 'astral_v', 'mittag', 'a_schwere' ), $zr( '2026-11-03', 'astral' ), $zr( '2026-11-04', 'hypno_s', 'hyp_abend' ), $zr( '2026-11-05', 'hypno', 'hyp_abend', 'h_farben,h_klang,quatsch' ), $zr( '2026-11-06', 'traum', 'hyp_mittag' ) ) );
pruefe( 2 === $pz['a_schwere'] && 1 === $pz['a_vibration'] && 0 === $pz['a_austritt'] && 1 === $pz['astral'] && 2 === $pz['astral_v'] && 1 === $pz['hs'] && 0 === $pz['hh'] && 1 === $pz['h_farben'] && 1 === $pz['h_klang'] && 3 === $pz['hypno'] && ! isset( $pz['quatsch'] ), 'Protokoll zählen: ' . json_encode( $pz ) );
$mm = array( 'n' => array( '2026-11-01' => array( 'f' => 'klar', 't' => 'a' ), '2026-11-02' => array( 'f' => 'klar', 't' => 'a' ), '2026-11-03' => array( 'f' => 'klar', 't' => 'b' ), '2026-11-03m' => array( 'f' => 'astral', 't' => 'seil' ), '2026-11-04' => array( 'w' => 1 ) ) );
pruefe( 2 === mxnn_exp_max( $mm, 'klar' ) && 1 === mxnn_exp_max( $mm, 'astral' ) && 0 === mxnn_exp_max( $mm, 'hypno' ) && 3 === mxnn_exp_anzahl( $mm, 'klar' ) && 0 === mxnn_exp_max( array(), 'klar' ), 'Nächte je Technik' );
$wg = mxnn_wege_aus( array( 'er' => 6, 'serie' => 3, 'n28' => 15, 'tz' => 3, 'rct' => 2, 'ia' => 9, 'tn' => 2, 'prae' => 0, 'klar' => 0, 'astral' => 1, 'au' => 3, 'p' => $pz ) );
pruefe( array_keys( $wg ) === array_keys( mxnn_fokusse() ) && 8 === count( $wg['erinnern']['s'] ) && 16 === count( $wg['klar']['s'] ) && 8 === count( $wg['hypno']['s'] ) && 13 === count( $wg['astral']['s'] ), 'Vier Wege mit 8, 16, 8 und 13 Stufen' );
$ok = function ( $w ) { return array_map( function ( $x ) { return $x['ok'] ? 1 : 0; }, $w['s'] ); };
pruefe( array( 1, 1, 0, 0, 0, 1, 0, 0 ) === $ok( $wg['erinnern'] ) && 2 === $wg['erinnern']['dran'] && 3 === $wg['erinnern']['s'][2]['n'] && 5 === $wg['erinnern']['s'][2]['z'], 'Erinnern: ' . json_encode( $ok( $wg['erinnern'] ) ) );
pruefe( array( 1, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0 ) === $ok( $wg['klar'] ) && 1 === $wg['klar']['dran'], 'Klartraum: ' . json_encode( $ok( $wg['klar'] ) ) );
pruefe( array( 1, 0, 0, 0, 0, 0, 0, 0 ) === $ok( $wg['hypno'] ) && 1 === $wg['hypno']['dran'], 'Hypnagog (Stufen müssen nicht der Reihe nach fallen): ' . json_encode( $ok( $wg['hypno'] ) ) );
pruefe( array( 0, 0, 0, 0, 0, 0, 0, 1, 1, 0, 0, 0, 0 ) === $ok( $wg['astral'] ) && 0 === $wg['astral']['dran'] && 3 === $wg['astral']['s'][0]['n'] && '' !== $wg['astral']['i'], 'Astral (Austritt über eine eingetragene Astralreise): ' . json_encode( $ok( $wg['astral'] ) ) );
$w2 = mxnn_wege_aus( array( 'serie' => 10, 'n28' => 28, 'er' => 40, 'tz' => 4, 'rct' => 9, 'ia' => 8, 'tt' => 14, 'tzt' => 5, 'prae' => 5, 'klar' => 3, 'as' => 7, 'au' => 9, 'astral' => 5, 'aw' => 5, 'ad' => 14, 'hw' => 10, 'hd' => 28, 'p' => array( 'hypno' => 4, 'a_klang' => 1, 'a_paralyse' => 1, 'a_schwere' => 1 ) ) );
pruefe( array( 1, 1, 1, 1, 0, 1, 1, 1 ) === $ok( $w2['erinnern'] ), 'Erinnern: 10 Tage in Folge und jede Nacht gezählt, 15 noch nicht: ' . json_encode( $ok( $w2['erinnern'] ) ) );
pruefe( array( 1, 1, 1, 0, 1, 1, 1, 1, 1, 0, 1, 1, 0, 0, 0, 0 ) === $ok( $w2['klar'] ), 'Klartraum: Technik-Nächte, Zeichen im Traum, präluzid und Klarträume: ' . json_encode( $ok( $w2['klar'] ) ) );
pruefe( array( 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 0, 0, 0 ) === $ok( $w2['astral'] ), 'Astral: in Folge, 5 mal wahrgenommen, jeden zweiten Tag, 5 Astralreisen, noch nicht täglich: ' . json_encode( $ok( $w2['astral'] ) ) );
pruefe( array( 1, 1, 0, 1, 1, 0, 1, 1 ) === $ok( $w2['hypno'] ), 'Hypnagog: wahrgenommen 1/5/10, jeden zweiten Tag und täglich: ' . json_encode( $ok( $w2['hypno'] ) ) );
$leer = mxnn_wege_aus( array() ); pruefe( 0 === $leer['klar']['dran'] && array( 0, 0, 0, 0, 0, 0, 0, 0 ) === $ok( $leer['hypno'] ), 'Wege ohne Daten' );
$tg = mxnn_tage_aus( array( $zr( '2026-11-02', 'klar' ), $zr( '2026-11-03', 'nichts' ), $zr( '2026-11-04', 'hypno_s', 'hyp_abend' ), $zr( '2026-11-05', 'astral_v', 'mittag', 'a_schwere' ), $zr( '2026-11-06', 'astral_v', 'mittag', 'a_schwere,a_vibration' ), $zr( '2026-11-07', 'traum' ), $zr( '2026-11-07', 'praeluzid' ) ) );
pruefe( array( 'er' => 1, 'kl' => 1, 'hy' => 0, 'as' => 0 ) === $tg['2026-11-02'] && ! isset( $tg['2026-11-03'] ) && array( 'er' => 0, 'kl' => 0, 'hy' => 1, 'as' => 0 ) === $tg['2026-11-04'] && 0 === $tg['2026-11-05']['as'] && 0 === $tg['2026-11-05']['er'] && 1 === $tg['2026-11-06']['as'] && 1 === $tg['2026-11-07']['kl'], 'Tage: ' . json_encode( $tg ) );
$nn = array( '2026-11-01' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ), '2026-11-02' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ), '2026-11-06' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ), '2026-11-06m' => array( 'f' => 'astral', 't' => 'seil' ),
	'2026-11-05m' => array( 'f' => 'astral', 't' => 'seil' ), '2026-11-13' => array( 'f' => 'klar', 't' => 'mildabsichtsetzen' ), '2026-11-13m' => array( 'f' => 'astral', 't' => 'seil' ), '2026-11-04' => array( 'w' => 1 ), '2026-11-03' => array( 'f' => 'klar', 't' => 'gibtsnicht' ) );
$tw = mxnn_tech_wirkt_aus( $nn, $tg, $te, '2026-11-13', '2026-11-13' );
pruefe( array( array( 'MILD (Absicht setzen)', 2, 3, 'Klartraum' ), array( 'Seil', 1, 2, 'Astral' ) ) === $tw, 'Welche Technik wirkt (laufende Nacht und heutiger Mittag zählen noch nicht): ' . json_encode( $tw, JSON_UNESCAPED_UNICODE ) );
pruefe( array() === mxnn_tech_wirkt_aus( array(), $tg, $te, '2026-11-13', '2026-11-13' ), 'Ohne Experimente keine Auswertung' );
// 28 Nächte: Klartraum, Astral und Hypnagog einzeln; eine Astral-Übung ist kein erinnerter Traum
$GLOBALS['mxnn_kat'] = array( '2026-11-08' => array( 'n' => 1, 'm' => 0, 'x' => 1, 'k' => 1, 'kl' => 1, 'a' => 0, 'y' => 1 ), '2026-11-07' => array( 'n' => 0, 'm' => 0, 'x' => 1, 'k' => 0, 'kl' => 0, 'a' => 1, 'y' => 0 ) );
$bb = mxnn_band_aus( array(), '2026-11-08' ); unset( $GLOBALS['mxnn_kat'] );
pruefe( 28 === count( $bb ) && 'n' === $bb[27]['c'] && 1 === $bb[27]['kl'] && 1 === $bb[27]['y'] && 0 === $bb[27]['a'] && '0' === $bb[26]['c'] && 1 === $bb[26]['a'] && 0 === $bb[25]['a'] && '' === $bb[25]['c'], '28 Nächte mit Astral und Hypnagog: ' . json_encode( array_slice( $bb, 25 ) ) );

// Mittagsschlaf-Traum: Knopf in der Karte Tag, immer sichtbarer "+ Traum" auf Heute, Formular mit vorgewählter Zeit (alle Ansichten)
$js = file_get_contents( dirname( __DIR__ ) . '/modules/107-nachtlabor-neu.php' );
pruefe( false !== strpos( $js, 'Mittagsschlaf-Traum eintragen' ) && false !== strpos( $js, 'traumForm(null,"mittag")' ), 'Knopf Mittagsschlaf-Traum eintragen öffnet das Formular mit Mittagsschlaf' );
pruefe( 1 === substr_count( $js, 'zb=btn("mxnn-pr","+ Traum eintragen")' ) && 1 === substr_count( $js, 'zb.appendChild(el("b","","+ Traum eintragen"))' ), '+ Traum eintragen steht oben auf Heute (neue und bisherige Ansicht)' );
pruefe( false === strpos( $js, 'band("Immer dabei"' ) && false !== strpos( $js, 'kachel(g1,fa[4],"💬","Meine Intention"' ) && false !== strpos( $js, 'kachel(g3,fa[4],"🌀","Hypnose"' ) && false !== strpos( $js, 'fk.appendChild(g3)' ) && false === strpos( $js, 'Mein Nacht-Kreis' ) && false === strpos( $js, 'Jetzt dran' ), 'Nachtlabor ohne Tageszeiten: Intention, Zeichen und Hypnose stehen in der Fokus-Karte, egal welcher Fokus' );
pruefe( false !== strpos( $js, 'kachel(g1,fa[4],"🪜","Meine Stufen"' ) && false !== strpos( $js, 'NK==="stufen"' ) && false !== strpos( $js, 'nacht2();weg2()}' ) && false !== strpos( $js, 'if(!MG)P.appendChild(g);' ), 'Die Stufen des gewählten Fokus stehen im Fokus-Block, die vier Wege-Kacheln unten entfallen' );
pruefe( false !== strpos( $js, '.mxnn-k3{grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}' ), 'Desktop: je Reihe drei gleich große Kacheln über die ganze Breite' );
pruefe( 2 === substr_count( $js, 'wn=[neu?(w0||"nacht"):(d.wann||"nacht")]' ) && false !== strpos( $js, 'traumForm2(d,w0,a0)' ) && false !== strpos( $js, 'traumForm(null,"","astral_v")' ), 'Beide Formulare übernehmen die vorgewählte Zeit' );
pruefe( 2 === substr_count( $js, 'mittag(b)' ), 'Karte Tag zeigt den Knopf in beiden Ansichten' );

pruefe( 2 === substr_count( $js, '"02:30","03:00"' ), 'Bettzeit für den Wecker-Plan reicht bis 03:00 (beide Auswahlen im Nachtlabor)' );
$fz = file_get_contents( dirname( __DIR__ ) . '/modules/112-fortschritt-zentral.php' ); pruefe( false !== strpos( $fz, "'02:30', '03:00'" ), 'Bettzeit im Fortschritt reicht bis 03:00' );
pruefe( false !== strpos( $js, 'select",\"mxnn-sel"),AR=' ) || false !== strpos( $js, 'sa=el("select","mxnn-sel"),AR=' ), 'Art ist ein Auswahlfeld (spart Platz)' );
pruefe( false !== strpos( $js, 'soon?"Bald verfügbar":"Frage dein Traumjournal"' ) && false !== strpos( $js, 'if(!breit()||!DEU)P.appendChild(deuKarte())' ), 'Deutung steht oben; ohne Admin-Zugang steht dort Bald verfügbar' );
pruefe( false !== strpos( $js, 'bd.appendChild(el("p","mxnn-lb","Überschrift (freiwillig)"));bd.appendChild(ti);' ) && false === strpos( $js, 'mw.appendChild(ti)' ) && false !== strpos( $js, 'if(!neu||ti.value.trim())p.titel=ti.value.trim();' ), 'Überschrift steht sichtbar im Traum-Formular und wird immer mitgeschickt' );
$mr = file_get_contents( __DIR__ . '/../modules/105-morgenrunde.php' );
pruefe( false !== strpos( $mr, 'function mxmr_titel_setzen' ) && false !== strpos( $mr, 'Überschrift (freiwillig)' ) && false !== strpos( $mr, "'titel' => \$ti" ) && false !== strpos( $mr, 'titel:tt2' ), 'Morgenrunde: Überschrift beim Traum eintragen und speichern' );
$wi = mxnn_wege_aus( array( 'ia' => 7, 'iwt' => 3 ) ); pruefe( $wi['klar']['s'][2]['ok'] && $wi['klar']['s'][3]['ok'] && 'Intention wiederholt' === $wi['klar']['s'][3]['t'], 'Stufe Intention 3 Tage 10 Mal wiederholt: ' . json_encode( $wi['klar']['s'][3] ) );
$nl = file_get_contents( __DIR__ . '/../modules/80-nachtlabor.php' );
pruefe( false !== strpos( $js, 'IN3.insertBefore(ir,IN3.querySelector(".mxnn-ib"))' ) && false === strpos( $js, 'mxnn-twh","✍️ Traum festhalten"' ) && false !== strpos( $js, '#mxnn-intro .mxnn-ir' ), 'Nachtlabor: die zwei Buttons sitzen in der Einführungskachel, außerhalb des Zuklapp-Teils' );
pruefe( false !== strpos( $js, '.mxnn .mxnn-rs{margin-bottom:12px}' ), 'Nachtlabor: Abstand zwischen Fokus wählen und Mein Fokus' );
pruefe( false !== strpos( $js, '"wk","📝","Wochenrückblick"' ) && false !== strpos( $js, 'wk:RWK' ) && false !== strpos( $js, 'id="mxnn-rb"' ) && false !== strpos( $js, 'zi.value="nn"' ), 'Nachtlabor: Wochenrückblick als Kachel im Überblick (Karte mit dem bestehenden Formular)' );
pruefe( false !== strpos( $nl, "'nn' => 'rb'" ) && false !== strpos( $nl, "'nn' === sanitize_key" ), 'Wochenrückblick: nach dem Speichern zurück ins neue Nachtlabor, Karte wieder offen' );
echo $fehler ? count( $fehler ) . " FEHLER:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Nachtlabor neu, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
