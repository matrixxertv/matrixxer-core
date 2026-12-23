<?php
/**
 * Feste Prüfung für die neue Logbuch-Ansicht (ohne WordPress). Aufruf: php tests/logbuch-neu-test.php
 * Geprüft wird das Rechnen: Tageszeit, Frage des Tages, Tageswerte, Serie, Farbteppich, Felder setzen (Tageswerte ableiten), Mein Experiment.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
function add_action() {} function add_filter() {}
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? strtotime( '2026-11-12 15:00:00' ) : $t ); }
require dirname( __DIR__ ) . '/modules/142-hauptaspekte.php';
require dirname( __DIR__ ) . '/modules/119-gefuehle.php';
require dirname( __DIR__ ) . '/modules/108-logbuch-neu.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

// Tageszeit
pruefe( array( 'mittag', 'abend' ) === array_keys( mxln_slots() ) && 'mittag' === mxln_slot_jetzt( 4 ) && 'mittag' === mxln_slot_jetzt( 10 ) && 'mittag' === mxln_slot_jetzt( 11 ) && 'mittag' === mxln_slot_jetzt( 16 ) && 'abend' === mxln_slot_jetzt( 17 ) && 'abend' === mxln_slot_jetzt( 23 ) && 'abend' === mxln_slot_jetzt( 0 ) && 'abend' === mxln_slot_jetzt( 3 ), 'Tageszeit: nur Tagsüber (4 bis 17 Uhr) und Abends' );

// Datum
pruefe( 'Do, 12.11.' === mxln_dlabel( '2026-11-12' ) && 'Mo, 2.3.2020' === mxln_dlabel( '2020-03-02' ), 'Datum kurz: ' . mxln_dlabel( '2026-11-12' ) );
pruefe( 'Donnerstag, 12. November' === mxln_dlang( '2026-11-12' ) && 'Sonntag, 1. März 2026' === mxln_dlang( '2026-03-01', true ), 'Datum lang: ' . mxln_dlang( '2026-03-01', true ) );
pruefe( '2026-11-11' === mxln_plus( '2026-11-12', -1 ) && '2026-03-01' === mxln_plus( '2026-02-28', 1 ) && '2025-12-31' === mxln_plus( '2026-01-01', -1 ), 'Tage rechnen' );
pruefe( '2026-11-12' === mxln_datum_ok( '2026-11-12' ) && '' === mxln_datum_ok( '2026-11-13' ) && '' === mxln_datum_ok( '12.11.2026' ) && '' === mxln_datum_ok( "2026-11-01' OR 1" ), 'Datum prüfen (keine Zukunft)' );

// Frage des Tages
$f = mxln_fragen(); pruefe( count( $f ) >= 28 && count( $f ) === count( array_unique( $f ) ), 'Fragen: genug und keine doppelt' );
foreach ( $f as $q ) { if ( '?' !== substr( $q, -1 ) || mb_strlen( $q ) > 70 ) { pruefe( false, 'Frage: ' . $q ); } }
pruefe( in_array( mxln_frage( '2026-11-12' ), $f, true ) && mxln_frage( '2026-11-12' ) !== mxln_frage( '2026-11-13' ) && mxln_frage( '2026-11-12' ) === mxln_frage( '2026-11-12' ), 'Frage je Tag' );
pruefe( mxln_frage_teile( "❓ Was war gut?\nDie Sonne\nund der Kaffee" ) === array( 'Was war gut?', "Die Sonne\nund der Kaffee" ), 'Frage zerlegen' );
pruefe( null === mxln_frage_teile( 'Normaler Eintrag ❓' ) && mxln_frage_teile( '❓ Nur die Frage?' ) === array( 'Nur die Frage?', '' ), 'Frage: normaler Eintrag' );
pruefe( 'Kurz' === mxln_kurz( "  Kurz \n " ) && 'abcde …' === mxln_kurz( 'abcdefgh', 5 ) && "a b" === mxln_kurz( "a\n\n b" ), 'Kürzen' );

// Tageswerte
pruefe( mxln_tagwert( array( 'st' => 2, 'en' => 4, 'f' => array( 'ko_schlaf' => 5 ) ), array( 'c' => array( 'morgen' => array( 's' => 3 ), 'abend' => array( 's' => 4 ) ) ) ) === array( 'st' => 3.5, 'en' => 4, 'sl' => 5, 'ko' => 0, 'be' => 0, 'lu' => 0 ), 'Tageswert: Stimmung aus den Tageszeiten' );
pruefe( mxln_tagwert( array( 'st' => 2 ), array() ) === array( 'st' => 2.0, 'en' => 0, 'sl' => 0, 'ko' => 0, 'be' => 0, 'lu' => 0 ) && 3 === mxln_tagwert( array( 'f' => array( 'zy_harm' => 3, 'zy_lust' => 2 ) ), array() )['be'] && 2 === mxln_tagwert( array( 'f' => array( 'be_stim' => 4, 'zy_harm' => 3, 'zy_lust' => 2 ) ), array() )['lu'] && 4 === mxln_tagwert( array( 'f' => array( 'ko_gesamt' => 4 ) ), array() )['ko'] && mxln_tagwert( array(), array() ) === array( 'st' => 0.0, 'en' => 0, 'sl' => 0, 'ko' => 0, 'be' => 0, 'lu' => 0 ), 'Tageswert: Rückfall und leer' );
$e = array( '2026-11-10' => array( 'en' => 4, 'f' => array( 'x' => 1 ) ), '2026-11-11' => array( 'tx' => 'Text', 'f' => array() ), '2026-11-08' => array( 'st' => 3 ), '2026-10-01' => array( 'en' => 1 ) );
$g = array( '2026-11-12' => array( 'c' => array( 'morgen' => array( 's' => 5 ) ) ), '2026-11-10' => array( 'c' => array( 'mittag' => array( 's' => 2 ) ) ), '2026-11-09' => array( 'k' => 1 ) );
$w = mxln_werte( $e, $g, '2026-11-01' );
pruefe( array_keys( $w ) === array( '2026-11-08', '2026-11-10', '2026-11-12' ) && $w['2026-11-10'] === array( 'st' => 2.0, 'en' => 4, 'sl' => 0, 'ko' => 0, 'be' => 0, 'lu' => 0 ) && 3 === mxln_tagwert( array( 'f' => array( 'zy_harm' => 3, 'zy_lust' => 2 ) ), array() )['be'] && 2 === mxln_tagwert( array( 'f' => array( 'be_stim' => 4, 'zy_harm' => 3, 'zy_lust' => 2 ) ), array() )['lu'] && 5.0 === $w['2026-11-12']['st'], 'Werte: ' . json_encode( $w ) );
$a = mxln_tage_aktiv( $e, $g ); pruefe( array_keys( $a ) == array( '2026-11-10', '2026-11-11', '2026-11-08', '2026-10-01', '2026-11-12' ) && ! isset( $a['2026-11-09'] ), 'Aktive Tage: ' . json_encode( array_keys( $a ) ) );
pruefe( 3 === mxln_serie( $a, '2026-11-12' ) && 2 === mxln_serie( $a, '2026-11-11' ) && 3 === mxln_serie( $a, '2026-11-13' ) && 0 === mxln_serie( $a, '2026-11-14' ) && 0 === mxln_serie( array(), '2026-11-12' ), 'Serie (heute oder gestern zählt)' );
pruefe( 3.3 === mxln_schnitt( $w, 'st', '2026-11-06', '2026-11-12' ) && 4.0 === mxln_schnitt( $w, 'en', '2026-11-06', '2026-11-12' ) && null === mxln_schnitt( $w, 'sl', '2026-11-06', '2026-11-12' ) && 3.0 === mxln_schnitt( $w, 'st', '2026-11-08', '2026-11-08' ), 'Durchschnitt: ' . json_encode( mxln_schnitt( $w, 'st', '2026-11-06', '2026-11-12' ) ) );

// Farbteppich: 12 Wochen ab Montag, Donnerstag 12.11. steht in Zeile 4 der letzten Spalte, danach Zukunft
$t = mxln_teppich_aus( $w, '2026-11-12' );
pruefe( 84 === count( $t ) && '2026-08-24' === $t[0]['d'] && 1 === (int) gmdate( 'N', strtotime( $t[0]['d'] ) ) && '2026-11-12' === $t[80]['d'] && 5.0 === $t[80]['st'] && null === $t[81] && null === $t[83] && '2026-11-10' === $t[78]['d'] && 4 === $t[78]['en'] && 0 === $t[79]['en'], 'Teppich: ' . json_encode( array( $t[0], $t[80], $t[81] ) ) );
// Farbteppich nach Monaten (seit 1.539.0): laufender Monat plus sechs davor, ein Wert pro Tag und Bereich
$mo = mxln_monate_aus( array( '2026-11-10' => array( 'st' => 2.4, 'en' => 4, 'sl' => 0, 'ko' => 5 ), '2026-10-31' => array( 'st' => 4.6, 'en' => 0, 'sl' => 9, 'ko' => 0 ), '2026-02-28' => array( 'st' => 1 ) ), '2026-11-12' );
pruefe( 7 === count( $mo ) && '2026-11' === $mo[0]['k'] && 'November 2026' === $mo[0]['n'] && 30 === $mo[0]['t'] && 12 === $mo[0]['h'] && 30 === count( $mo[0]['st'] ), 'Monate: laufender Monat zuerst, 30 Tage, heute markiert' );
pruefe( 2 === $mo[0]['st'][9] && 4 === $mo[0]['en'][9] && 5 === $mo[0]['ko'][9] && 0 === $mo[0]['sl'][9] && 0 === $mo[0]['st'][0], 'Monate: Werte am richtigen Tag, gerundet, leer = 0' );
pruefe( 'Okt' === $mo[1]['kn'] && 31 === $mo[1]['t'] && 0 === $mo[1]['h'] && 5 === $mo[1]['st'][30] && 5 === $mo[1]['sl'][30] && '2026-05' === $mo[6]['k'], 'Monate: Oktober mit 31 Tagen, Werte auf 5 begrenzt, sechs Monate zurück' );
$mj = mxln_monate_aus( array(), '2027-02-03' ); pruefe( '2027-02' === $mj[0]['k'] && 28 === $mj[0]['t'] && '2026-12' === $mj[2]['k'] && 'Dezember 2026' === $mj[2]['n'] && array() === mxln_monate_aus( array(), 'x' ), 'Monate: Jahreswechsel, Februar, ungültiges Datum' );
$t = mxln_teppich_aus( array(), '2026-11-15' ); pruefe( 84 === count( $t ) && '2026-11-15' === $t[83]['d'] && '2026-08-24' === $t[0]['d'], 'Teppich am Sonntag voll' );
$t = mxln_teppich_aus( array(), '2026-11-16' ); pruefe( '2026-11-16' === $t[77]['d'] && null === $t[78] && '2026-08-31' === $t[0]['d'], 'Teppich am Montag: neue Spalte' );

// Felder setzen: Energie als Durchschnitt, Gefühle des Tages als Vereinigung, leere Werte löschen
$x = mxln_felder( array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array( 'ko_schlaf' => 4 ) ), array( 'en_morgen' => 5 ) ); pruefe( 5 === $x['en'] && 5 === $x['f']['en_morgen'] && 4 === $x['f']['ko_schlaf'] && ! isset( $x['f']['gf_tags'] ), 'Felder: Energie morgens' );
$x = mxln_felder( $x, array( 'en_abend' => 2, 'gf_abend' => array( 'Kreativ', 'Müde' ) ) ); pruefe( 4 === $x['en'] && $x['f']['gf_tags'] === array( 'Kreativ', 'Müde' ), 'Felder: Durchschnitt und Gefühle: ' . json_encode( $x ) );
$x = mxln_felder( $x, array( 'gf_morgen' => array( 'Müde', 'Ruhig' ) ) ); pruefe( $x['f']['gf_tags'] === array( 'Müde', 'Ruhig', 'Kreativ' ) && 4 === $x['en'], 'Felder: Gefühle vereinigt: ' . json_encode( $x['f']['gf_tags'] ) );
$x = mxln_felder( $x, array( 'en_morgen' => 0, 'gf_abend' => array() ) ); pruefe( 2 === $x['en'] && ! isset( $x['f']['en_morgen'] ) && ! isset( $x['f']['gf_abend'] ) && $x['f']['gf_tags'] === array( 'Müde', 'Ruhig' ), 'Felder: löschen: ' . json_encode( $x ) );
$x = mxln_felder( $x, array( 'en_abend' => 0, 'gf_morgen' => array() ) ); pruefe( 0 === $x['en'] && ! isset( $x['f']['gf_tags'] ) && $x['f'] === array( 'ko_schlaf' => 4 ), 'Felder: alles weg, Fremdes bleibt: ' . json_encode( $x ) );
$x = mxln_felder( array( 'st' => 0, 'en' => 3, 'tx' => '', 'f' => array( 'gf_tags' => array( 'Alt' ) ) ), array( 'ko_schlaf' => 2 ) ); pruefe( 3 === $x['en'] && $x['f']['gf_tags'] === array( 'Alt' ), 'Felder: anderes Feld lässt Energie und Gefühle in Ruhe' );

// Mein Experiment
$werte = array(); foreach ( array( '2026-11-01' => 2, '2026-11-02' => 2, '2026-11-03' => 3, '2026-11-05' => 4, '2026-11-06' => 5, '2026-11-07' => 3, '2026-11-08' => 4 ) as $d => $v ) { $werte[ $d ] = array( 'st' => 3.0, 'en' => $v, 'sl' => 0 ); }
$s = mxln_x_stand( array( 't' => 'Kein Zucker', 'was' => 'en', 'tage' => 7, 'start' => '2026-11-05', 'ticks' => array( '2026-11-05', '2026-11-06', '2026-11-08', '2026-11-08', 7 ) ), $werte, '2026-11-08' );
pruefe( $s && 4 === $s['tag'] && 3 === $s['n'] && true === $s['heute'] && false === $s['fertig'] && 2.3 === $s['vor'] && 4.3 === $s['in'] && 'Energie' === $s['wasl'], 'Experiment läuft: ' . json_encode( $s ) );
$s = mxln_x_stand( array( 't' => 'X', 'was' => 'en', 'tage' => 7, 'start' => '2026-11-05', 'ticks' => array() ), $werte, '2026-11-12' ); pruefe( 7 === $s['tag'] && true === $s['fertig'] && null === $s['in'] && false === $s['heute'], 'Experiment fertig, nie gemacht' );
$s = mxln_x_stand( array( 't' => 'X', 'was' => 'gibtsnicht', 'tage' => 7, 'start' => '2026-11-11', 'ticks' => array() ), $werte, '2026-11-11' ); pruefe( 'st' === $s['was'] && 1 === $s['tag'] && false === $s['fertig'] && 3.0 === $s['vor'], 'Experiment: unbekannte Größe wird Stimmung' );
pruefe( null === mxln_x_stand( null, $werte, '2026-11-08' ) && null === mxln_x_stand( array( 't' => 'X' ), $werte, '2026-11-08' ), 'Kein Experiment' );

// Fäden: Treffer ohne Groß/Klein, Schnipsel rund um die Fundstelle
pruefe( mxln_faden_treffer( 'mutter', array( 'Nichts', 'Anruf von MUTTER heute' ) ) && ! mxln_faden_treffer( 'mutter', array( 'Vater', '' ) ) && ! mxln_faden_treffer( '', array( 'alles' ) ), 'Faden-Treffer' );
$lang = str_repeat( 'Wort ', 60 ) . 'dann kam die Mutter ins Zimmer und ' . str_repeat( 'mehr ', 60 ); $sn = mxln_faden_schnipsel( 'Mutter', $lang, 100 );
pruefe( false !== mb_strpos( $sn, 'Mutter' ) && 0 === mb_strpos( $sn, '… ' ) && mb_strlen( $sn ) <= 106, 'Faden-Schnipsel zeigt die Fundstelle: ' . $sn );
pruefe( 'Kurzer Text mit Mutter' === mxln_faden_schnipsel( 'Mutter', 'Kurzer Text mit Mutter' ) && 'abcde …' === mxln_faden_schnipsel( 'zzz', 'abcdefgh', 5 ), 'Faden-Schnipsel kurz' );

// Sport: Einträge im Format des bisherigen Logbuchs (sp_m mit a, m, kc), Sportarten werden mitgeführt
$x = mxln_sport_setzen( array( 'f' => array() ), array( array( 'z' => 'mittag', 'a' => 'Yoga', 'm' => 30, 'kc' => '', 'nt' => '' ), array( 'z' => 'abend', 'a' => 'Laufen', 'm' => 45, 'kc' => 300, 'nt' => '' ) ) );
pruefe( 2 === count( $x['f']['sp_m'] ) && array( 'Yoga', 'Laufen' ) === $x['f']['sp_art'], 'Sport: speichern mit Sportarten' );
$l = mxln_sport_liste( $x ); pruefe( 2 === count( $l ) && 'Laufen' === $l[1]['a'] && 45 === $l[1]['m'] && 300 === $l[1]['kc'] && 1 === $l[1]['i'], 'Sport: Liste des Tages' );
$y = mxln_sport_setzen( $x, array() ); pruefe( ! isset( $y['f']['sp_m'] ) && ! isset( $y['f']['sp_art'] ), 'Sport: alles entfernt' );

$zs = mxln_zyt_std(); pruefe( 28 === count( $zs ) && 'traurig, müde' === $zs[1][0] && 'Hochgefühl, lustvoll' === $zs[14][0] && '' === $zs[9][1] && false !== strpos( $zs[25][1], 'B6' ), 'Zyklus-Tabelle: Standardwerte' );
$zz = mxln_zyt_zeilen( '2026-01-01' ); pruefe( 28 === count( $zz['z'] ) && 'Periodentag 1' === $zz['z'][0]['l'] && 'Menstruation' === $zz['z'][4]['p'] && '1 Tag nach Periode' === $zz['z'][5]['l'] && 'Eisprung' === $zz['z'][13]['l'] && '1 Tag nach Eisprung' === $zz['z'][14]['l'] && 'Lutealphase' === $zz['z'][27]['p'] && 'angespannt, erschöpft' === $zz['z'][27]['s'], 'Zyklus-Tabelle: Zeilen im Standardzyklus' );

pruefe( 'Wütender Aspekt' === mxln_zy_hg_aspekt( 'Gereizt' ) && 'Depressiver Aspekt' === mxln_zy_hg_aspekt( 'Gedrückte Stimmung' ), 'Zyklus-Tabelle: Hauptaspekt aus der Stimmung' );

$alleW = array(); foreach ( mxln_gf_def() as $g ) { foreach ( $g[2] as $w ) { $alleW[] = $w; } }
$ohne = array(); foreach ( $alleW as $w ) { if ( '' === mxln_zy_hg_aspekt( $w ) && ! in_array( $w, array( 'Ehrfürchtig', 'Demütig', 'Erhaben', 'Hingegeben', 'Eins mit allem', 'Erwacht' ), true ) ) { $ohne[] = $w; } } // die sechs spirituellen Wörter sind bewusst keinem Aspekt zugeordnet (im Admin zuordenbar) pruefe( count( $alleW ) > 50 && ! $ohne, 'Jede Emotion hat einen Hauptaspekt: ' . implode( ', ', $ohne ) );
$zg = mxln_gf_gruppen( $alleW ); pruefe( 17 === count( $zg ) && 'Unruhig und angespannt' === $zg[4][1] && array( 'Gedrückt und schwer', 'Müde und antriebslos', 'Unzufrieden und frustriert', 'Abneigung und Ekel', 'Gereizt und wütend', 'Schuld und Scham' ) === array_column( array_slice( $zg, 6, 6 ), 1 ), 'Gefühle nach Gruppen für die Zyklus-Tabelle' );
// Seit 1.518.0: jedes Wort steht in genau einer Gruppe, jedes Wort der Standardliste hat eine Gruppe (nichts Festes in „Sonstige“), verschobene Wörter stehen am neuen Platz
pruefe( count( $alleW ) === count( array_unique( $alleW ) ), 'Gefühle: ein Wort steht in zwei Gruppen: ' . implode( ', ', array_keys( array_filter( array_count_values( $alleW ), function ( $n ) { return $n > 1; } ) ) ) );
if ( function_exists( 'mxtb_gf_std' ) ) { $fehlt = array_values( array_diff( mxtb_gf_std(), $alleW ) ); pruefe( ! $fehlt, 'Gefühle der Standardliste ohne Gruppe: ' . implode( ', ', $fehlt ) ); $nn = array_values( array_diff( mxtb_gf_neu_1518(), mxtb_gf_std() ) ); pruefe( ! $nn, 'neue Gefühle fehlen in der Standardliste: ' . implode( ', ', $nn ) ); }
$wo = array(); foreach ( mxln_gf_def() as $g ) { foreach ( $g[2] as $w ) { $wo[ $w ] = $g[1]; } }
pruefe( 'Müde und antriebslos' === $wo['Erschöpft'] && 'Gedrückt und schwer' === $wo['Niedergeschlagen'] && 'Müde und antriebslos' === $wo['Lethargisch'] && 'Unzufrieden und frustriert' === $wo['Unzufrieden'] && 'Schuld und Scham' === $wo['Beschämt'], 'Gefühle: Wörter stehen nicht in der vereinbarten Gruppe' );
pruefe( 'Fauler / Vermeidender Aspekt' === mxln_zy_hg_aspekt( 'Lethargisch' ) && 'Depressiver Aspekt' === mxln_zy_hg_aspekt( 'Bedrückt' ) && 'Wütender Aspekt' === mxln_zy_hg_aspekt( 'Frustriert' ) && 'Tollpatschiger / Unsicherer Aspekt' === mxln_zy_hg_aspekt( 'Beschämt' ) && 'Wütender Aspekt' === mxln_zy_hg_aspekt( 'Hass' ) && 'Kritischer / Urteils-Aspekt' === mxln_zy_hg_aspekt( 'Verachtung' ) && 'Kritischer / Urteils-Aspekt' === mxln_zy_hg_aspekt( 'Ekel' ) && 'Kritischer / Urteils-Aspekt' === mxln_zy_hg_aspekt( 'Abneigung' ), 'Gefühle: neue Wörter haben nicht den vereinbarten Hauptaspekt' );

// Mein tragender Satz im Logbuch (seit 1.516.0): aktiver Satz, Dauer und Sätze zum Übernehmen ohne Doppelte
if ( ! function_exists( 'mxen_wsatz' ) ) {
	pruefe( null === mxln_satz( 1 ), 'ohne das Modul für tragende Sätze gibt es keine Satz-Kachel' );
	function mxen_wsatz( $a = false ) { return $GLOBALS['WS'] ?? null; } function mxen_wsatz_setzen() { return true; } function mxen_wsatz_tage() { return 7; }
	function mxen_wsatz_tage_wahl() { return array( 1 => '1 Tag', 3 => '3 Tage', 7 => '7 Tage', 14 => '14 Tage' ); } function mxen_zeilen( $k ) { return array( 'Ich bin genug.', 'ich BIN genug.', 'Ich vertraue.' ); }
	$eig = ! function_exists( 'mxbo_liste' ); if ( $eig ) { function mxbo_liste( $k ) { return array( array( 'pol' => 'neg', 't' => 'Ich bin nichts wert', 'n' => 'Ich bin genug.' ), array( 'pol' => 'pos', 't' => 'Ich schaffe das', 'n' => '' ) ); } }
	$sz = mxln_satz( 1 ); pruefe( is_array( $sz ) && '' === $sz['t'] && 7 === $sz['tg'] && array( 14, '14 Tage' ) === $sz['wahl'][3], 'ohne aktiven Satz: leer, Dauer 7 Tage, vier Möglichkeiten' );
	$GLOBALS['WS'] = array( 't' => 'Ich schaffe das', 'rest' => 3 ); $sz = mxln_satz( 1 ); pruefe( 'Ich schaffe das' === $sz['t'] && 3 === $sz['rest'], 'aktiver Satz mit Resttagen' );
	pruefe( ! in_array( 'Ich vertraue.', $sz['gs'], true ) && 1 === count( array_keys( array_map( 'mb_strtolower', $sz['gs'] ), 'ich bin genug.' ) ), 'Sätze zum Übernehmen: ohne Doppelte und (seit 1.525.0) ohne Sätze aus Meine Entwicklung: ' . json_encode( $sz['gs'], JSON_UNESCAPED_UNICODE ) );
	pruefe( 0 === $sz['zl'] && array() === $sz['zw'], 'ohne die Funktion fürs Tagesziel gibt es keine Auswahl „Wie oft am Tag“' );
	$q108s = (string) file_get_contents( dirname( __DIR__ ) . '/modules/108-logbuch-neu.php' ); $q92s = (string) file_get_contents( dirname( __DIR__ ) . '/modules/92-entwicklung.php' );
	pruefe( false !== strpos( $q108s, "o:\"satzplus\"" ) && false !== strpos( $q108s, "'satzplus' === \$o" ) && false !== strpos( $q108s, 'Heute gesagt: ' ), 'Fenster „Mein tragender Satz“: Zähler „Heute gesagt: x von y“ mit + 1, zählt mit dem Zähler der Zähler-Karte' );
pruefe( false !== strpos( $q108s, 'Wie oft am Tag möchtest du ihn sagen?' ) && false !== strpos( $q108s, 'post({o:"satzziel",zl:v}' ) && false !== strpos( $q108s, "'satzziel' === \$o" ) && false !== strpos( $q92s, 'array( 3, 5, 10, 15, 20, 30, 50 )' ), 'Fenster „Mein tragender Satz“: wie oft am Tag wählbar (3 bis 50), speichert sofort' );
	if ( $eig ) { pruefe( array( 'Ich schaffe das', 'Ich bin genug.' ) === $sz['gs'] && ! in_array( 'Ich bin nichts wert', $sz['gs'], true ), 'aus den Glaubenssätzen kommen nur neue und stärkende Sätze' ); }
}

echo $fehler ? count( $fehler ) . " FEHLER:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Logbuch neu, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
