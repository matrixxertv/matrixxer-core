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
pruefe( $a['orte'][0] === array( 'Altes Haus', 2 ) && in_array( array( 'meer', 1 ), $a['orte'], true ) && in_array( array( 'Keller', 1 ), $a['orte'], true ) && 3 === count( $a['orte'] ), 'Atlas Orte: ' . json_encode( $a['orte'], JSON_UNESCAPED_UNICODE ) );
pruefe( $a['personen'] === array( array( 'Oma', 2 ), array( 'Thomas', 1 ) ), 'Atlas Personen: ' . json_encode( $a['personen'], JSON_UNESCAPED_UNICODE ) );
pruefe( $a['gefuehle'] === array( array( 'Ruhe', 2 ), array( 'Freude', 1 ) ) && $a['bilder'] === array( array( 'Wasser', 2 ) ) && 4 === $a['n'], 'Atlas Gefühle/Bilder: ' . json_encode( array( $a['gefuehle'], $a['bilder'] ), JSON_UNESCAPED_UNICODE ) );
$viel = array(); for ( $i = 0; $i < 12; $i++ ) { $viel[] = $t( '', '', array( 'orte' => 'Ort' . $i ) ); } pruefe( 8 === count( mxnn_atlas_aus( $viel, array() )['orte'] ), 'Atlas: höchstens 8 je Gruppe' );
pruefe( mxnn_atlas_aus( array(), $liste ) === array( 'zeichen' => array(), 'orte' => array(), 'personen' => array(), 'gefuehle' => array(), 'bilder' => array(), 'n' => 0 ), 'Atlas leer' );

// Anzeige
pruefe( '✨' === mxnn_bild( 'klar' ) && '🌙' === mxnn_bild( 'traum' ) && '☀️' === mxnn_bild( 'traum', 'mittag' ) && '🌀' === mxnn_bild( 'hypno_s' ) && '💤' === mxnn_bild( 'nichts' ), 'Bild je Art' );
$j = gmdate( 'Y' ); $lab = mxnn_label( (object) array( 'tag' => '2020-03-02', 'wann' => 'mittag' ) ); pruefe( 'Mo, 2.3.2020 · Mittagsschlaf' === $lab, 'Label mit Jahr und Mittagsschlaf: ' . $lab );
pruefe( 0 === strpos( mxnn_label( (object) array( 'tag' => $j . '-01-05', 'wann' => 'hyp_abend' ) ), mxnn_label( (object) array( 'tag' => $j . '-01-05', 'wann' => 'nacht' ) ) ) && false !== strpos( mxnn_label( (object) array( 'tag' => $j . '-01-05', 'wann' => 'hyp_abend' ) ), 'Hypnagog' ), 'Label Hypnagog' );
pruefe( array_keys( mxnn_plan_kurz() ) === array( 'm1', 'm2', 't1', 'a5', 'n1' ), 'Schritte wie im bisherigen Plan' );

// Neues „Heute“: Tageszeit, Techniken, Experiment
pruefe( 'nacht' === mxnn_phase( 0 ) && 'nacht' === mxnn_phase( 3 ) && 'morgen' === mxnn_phase( 4 ) && 'morgen' === mxnn_phase( 10 ) && 'tag' === mxnn_phase( 11 ) && 'tag' === mxnn_phase( 16 ) && 'abend' === mxnn_phase( 17 ) && 'abend' === mxnn_phase( 23 ), 'Tageszeit im Nacht-Kreis' );
pruefe( 'mildabsichtsetzen' === mxnn_tid( 'MILD (Absicht setzen)' ) && 'zaehlenindentraum' === mxnn_tid( 'Zählen in den Traum' ) && '3draum' === mxnn_tid( '3D-Raum' ) && '' === mxnn_tid( ' – ' ), 'Technik-Kennung: ' . mxnn_tid( 'Zählen in den Traum' ) );
$tn = mxnn_tech_norm( array( array( 'Atem zählen', 'So geht es.', 'Tipp.' ), array( 'Atem zählen', 'doppelt' ), array( '', 'ohne Namen' ), array( 'Seil', 'Zieh dich hoch.' ) ) );
pruefe( 2 === count( $tn ) && array( 'id' => 'atemzaehlen', 'n' => 'Atem zählen', 'w' => 'So geht es.', 't' => 'Tipp.' ) === $tn[0] && '' === $tn[1]['t'], 'Techniken säubern: ' . json_encode( $tn, JSON_UNESCAPED_UNICODE ) );
// Die Technik-Karten kommen aus der Academy: je Fokus eine volle Liste mit eindeutigen Kennungen
function is_user_logged_in() { return true; }
require dirname( __DIR__ ) . '/modules/90-academy.php';
$te = mxnn_techniken();
pruefe( array_keys( $te ) === array_keys( mxnn_fokusse() ) && 5 === count( $te['erinnern'] ) && 10 === count( $te['klar'] ) && 10 === count( $te['hypno'] ) && 10 === count( $te['astral'] ), 'Techniken je Fokus: ' . json_encode( array_map( 'count', $te ) ) );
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

echo $fehler ? count( $fehler ) . " FEHLER:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Nachtlabor neu, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
