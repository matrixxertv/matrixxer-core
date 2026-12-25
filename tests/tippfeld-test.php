<?php
/**
 * Prüfung des Tippfelds (modules/122-tippfeld.php), ohne WordPress. Aufruf: php tests/tippfeld-test.php
 * Geprüft: Nachschlagen in der Liste, Tippfehler, unbekannte Wörter über die KI (hier nachgestellt), Prüfliste im Admin, Speichern im Logbuch, Gruppen.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
define( 'MXC_DIR', dirname( __DIR__ ) . '/' );
if ( ! function_exists( 'update_option' ) ) { function update_option( $k, $v, $a = null ) { $GLOBALS['MXT_OPT'][ $k ] = $v; return true; } }
if ( ! function_exists( 'user_can' ) ) { function user_can( $u, $c ) { return ! empty( $GLOBALS['MXT_ADMIN'] ); } }
if ( ! function_exists( 'selected' ) ) { function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected' : ''; } }
if ( ! function_exists( 'mxap_form_kopf' ) ) { function mxap_form_kopf( $a, $i, $n ) { return '<form>'; } }
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
// Die KI ist hier nachgestellt: Antworten stehen in $GLOBALS['KI'], jeder Aufruf wird gezählt
$GLOBALS['KI'] = array(); $GLOBALS['KI_N'] = 0;
function mxw_claude( $sys, $msg, $max = 0, $tag = '' ) { $GLOBALS['KI_N']++; $GLOBALS['KI_SYS'] = $sys; $w = (string) $msg[0]['content']; return isset( $GLOBALS['KI'][ $w ] ) ? array( true, 'Hier: ' . json_encode( $GLOBALS['KI'][ $w ], JSON_UNESCAPED_UNICODE ) ) : array( false, 'aus' ); }
foreach ( array( '142-hauptaspekte', '119-gefuehle', '75-tagebuch-privat', '108-logbuch-neu', '122-tippfeld' ) as $m ) { require dirname( __DIR__ ) . '/modules/' . $m . '.php'; }
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

// Arten und Listen
pruefe( 'gf' === mxtp_art_von( 'gf_tags' ) && 'gf' === mxtp_art_von( 'zy_hg' ) && 'be_rolle' === mxtp_art_von( 'be_partner_tags' ) && 'ko_besch' === mxtp_art_von( 'ko_besch' ) && '' === mxtp_art_von( 'sp_art' ) && '' === mxtp_art_von( 'mi_tags' ) && '' === mxtp_art_von( 'zy_hgs' ), 'Feld -> Art (Sport, Supplemente und Stärke bleiben Auswahl)' );
foreach ( array_keys( mxtp_arten() ) as $art ) { pruefe( count( mxtp_gruppen( $art ) ) >= 1 && count( mxtp_index( $art ) ) >= 8, 'Liste vorhanden: ' . $art ); }
pruefe( count( mxtp_index( 'gf' ) ) >= 239, 'alle Gefühle im Nachschlagen' );

// Nachschlagen: genau, Groß/Klein, Umlaute, „sein“, Tippfehler
$f = mxtp_finden( 'gf', 'gereizt' ); pruefe( 'Gereizt' === $f['w'] && 'Wütender Aspekt' === $f['a'] && false !== strpos( $f['g'], 'Gereizt und wütend' ) && 1 === $f['bek'] && 0 === $f['neu'], 'gereizt -> Gereizt, Wütender Aspekt' );
pruefe( 'Müde' === mxtp_finden( 'gf', 'MUEDE' )['w'] && 'Müde' === mxtp_finden( 'gf', ' müde ' )['w'], 'Umlaute und Großschreibung' );
pruefe( 'Genervt' === mxtp_finden( 'gf', 'genervt sein' )['w'], '„genervt sein“ -> Genervt' );
pruefe( 'Erschöpft' === mxtp_finden( 'gf', 'erschöpt' )['w'] && 'Niedergeschlagen' === mxtp_finden( 'gf', 'niedergeschlagn' )['w'], 'Tippfehler werden zugeordnet' );
pruefe( 'Kopfschmerz' === mxtp_finden( 'ko_besch', 'kopfschmerz' )['w'] && false !== strpos( mxtp_finden( 'ko_besch', 'Migräne' )['g'], 'Kopf und Nerven' ) && '' === mxtp_finden( 'ko_besch', 'Migräne' )['a'], 'Körper: Wort und Kategorie, kein Hauptaspekt' );
pruefe( 'Krämpfe' === mxtp_finden( 'zy_besch', 'kraempfe' )['w'] && 'Blähbauch' === mxtp_finden( 'ern_reakt', 'blähbauch' )['w'] && 'Kritik' === mxtp_finden( 'tr_ausl', 'kritik' )['w'] && 'Liebevoll' === mxtp_finden( 'be_rolle', 'liebevoll' )['w'] && 'Sehnsucht' === mxtp_finden( 'be_gedanken', 'sehnsucht' )['w'], 'alle Arten finden ihre Wörter' );
$u = mxtp_finden( 'gf', 'zappelig' ); pruefe( 'Zappelig' === $u['w'] && 0 === $u['bek'] && 1 === $u['neu'] && '' === $u['g'], 'unbekanntes Wort: groß geschrieben, noch nicht einsortiert' );
pruefe( null === mxtp_finden( 'gf', '  ' ) && null === mxtp_finden( 'gibtsnicht', 'müde' ) && 40 === mb_strlen( mxtp_finden( 'gf', str_repeat( 'ä', 90 ) )['w'] ) && 'A b c' === mxtp_wort( 'a:b|c' ), 'leer, falsche Art, Länge, Sonderzeichen' );
pruefe( 0 === $GLOBALS['KI_N'], 'Nachschlagen fragt die KI nie' );

// Unbekanntes Wort: die KI sortiert es einmal ein, danach kennt es jeder
$GLOBALS['KI']['Zappelig'] = array( 'gleich' => '', 'kategorie' => 'Unruhig und angespannt', 'aspekt' => 'Ängstlicher Aspekt' );
$e = mxtp_einordnen( 'gf', 'zappelig' ); pruefe( 'Zappelig' === $e['w'] && 'Ängstlicher Aspekt' === $e['a'] && false !== strpos( $e['g'], 'Unruhig und angespannt' ) && 1 === $e['bek'] && 1 === $GLOBALS['KI_N'], 'KI sortiert ein: Kategorie und Hauptaspekt' );
pruefe( false !== strpos( $GLOBALS['KI_SYS'], 'Eitler / Selbstwert-Aspekt' ) && false !== strpos( $GLOBALS['KI_SYS'], 'Abneigung und Ekel' ), 'die KI bekommt Kategorien und Hauptaspekte' );
mxtp_einordnen( 'gf', 'ZAPPELIG' ); pruefe( 1 === $GLOBALS['KI_N'], 'zweites Mal ohne KI' );
pruefe( 'Ängstlicher Aspekt' === mxgf_zuordnung()['Zappelig'] && 'Unruhig und angespannt' === mxgf_kategorie( 'Zappelig' ) && 'Ängstlicher Aspekt' === mxln_zy_hg_aspekt( 'Zappelig' ), 'Hauptaspekt gilt überall (Zuordnung, Zyklus)' );
pruefe( ! in_array( 'Zappelig', mxgf_alle_woerter(), true ) && ! isset( mxtp_daten()['a']['gf'] ) || ! in_array( 'Zappelig', array_merge( ...array_column( mxtp_daten()['a']['gf'], 1 ) ), true ), 'ungeprüft ist es noch kein Vorschlag für andere' );
$gr = mxln_gf_gruppen( array( 'Zappelig', 'Müde', 'Quatschwort' ) ); $wo = array(); foreach ( $gr as $g ) { foreach ( $g[2] as $w ) { $wo[ $w ] = $g[1]; } }
pruefe( 'Unruhig und angespannt' === $wo['Zappelig'] && 'Müde und antriebslos' === $wo['Müde'] && 'Sonstige' === $wo['Quatschwort'], 'Logbuch-Gruppen: getipptes Wort steht in seiner Kategorie' );
// gleichbedeutend: wird zum Wort der Liste
$GLOBALS['KI']['Müdigkeit pur'] = array( 'gleich' => 'Müde', 'kategorie' => 'Müde und antriebslos', 'aspekt' => 'Fauler / Vermeidender Aspekt' );
pruefe( 'Müde' === mxtp_einordnen( 'gf', 'müdigkeit pur' )['w'] && 'Müde' === mxtp_finden( 'gf', 'Müdigkeit pur' )['w'], 'gleichbedeutend -> Wort der Liste' );
// KI nicht erreichbar: Wort bleibt, steht ohne Kategorie in der Prüfliste
$n0 = $GLOBALS['KI_N']; $e = mxtp_einordnen( 'ko_besch', 'Zehenkribbeln' ); pruefe( 'Zehenkribbeln' === $e['w'] && '' === $e['g'] && $GLOBALS['KI_N'] === $n0 + 1, 'KI aus: Wort bleibt erhalten' );
// Tageslimit für Mitglieder (Admins ohne Limit)
$GLOBALS['MXT_ADMIN'] = 0; update_user_meta( 1, 'mxtp_kn', array( gmdate( 'Y-m-d' ) => 25 ) ); $n0 = $GLOBALS['KI_N']; mxtp_einordnen( 'gf', 'Wunderlich' ); pruefe( $GLOBALS['KI_N'] === $n0 && 0 === mxtp_finden( 'gf', 'Wunderlich' )['bek'], 'Tageslimit: keine KI mehr, Wort bleibt' );
$GLOBALS['MXT_ADMIN'] = 1; $GLOBALS['KI']['Wunderlich'] = array( 'gleich' => '', 'kategorie' => 'Überrascht und verwirrt', 'aspekt' => 'Quatsch' ); mxtp_einordnen( 'gf', 'Wunderlich' ); $f = mxtp_finden( 'gf', 'Wunderlich' ); pruefe( 1 === $f['bek'] && '' === $f['a'] && false !== strpos( $f['g'], 'Überrascht' ), 'später holt die KI es nach, erfundener Hauptaspekt wird verworfen' );

// Speichern: Listen säubern
$l = mxtp_liste_sauber( 'gf', array( 'gereizt', 'GEREIZT', 'müde', 'Zappelig', 'ganz neu hier', '', array( 'x' ) ), 25 ); pruefe( array( 'Gereizt', 'Müde', 'Zappelig', 'Ganz neu hier' ) === $l, 'Liste säubern: ' . implode( '|', $l ) );
pruefe( isset( mxtp_auto()['gf']['ganzneuhier'] ) && 0 === mxtp_auto()['gf']['ganzneuhier']['ki'], 'Unbekanntes aus dem Speichern steht in der Prüfliste' );
pruefe( 2 === count( mxtp_liste_sauber( 'gf', array( 'a1', 'b2', 'c3' ), 2 ) ) && 'Kritik' === mxtp_eins_sauber( 'tr_ausl', 'kritik' ) && '' === mxtp_eins_sauber( 'gf', '' ), 'Höchstzahl und einzelnes Wort' );

// Logbuch: Felder tragen die Art, keine Liste mehr; Speichern nimmt Getipptes an
$GLOBALS['MXT_META'][1]['mxtb_s'] = array( 'an' => array( 'zyklus', 'koerper', 'beziehung', 'gefuehle' ) );
$def = mxln_bt_def(); $fl = array(); foreach ( $def as $b ) { foreach ( $b['f'] as $x ) { $fl[ $x['k'] ] = $x; } }
if ( isset( $fl['ko_besch'] ) ) {
	pruefe( 'ko_besch' === $fl['ko_besch']['art'] && array() === $fl['ko_besch']['o'] && empty( $fl['ko_besch']['g'] ), 'Körper-Feld: Art gesetzt, keine Liste an die Oberfläche' );
	pruefe( 'be_rolle' === ( $fl['be_ich_tags']['art'] ?? '' ) && 'be_gedanken' === ( $fl['be_gedanken']['art'] ?? '' ), 'Beziehung wird getippt' );
	// seit 1.540.0: im Zyklus nur noch die Lust; Beschwerden, Hintergrund-Stimmung, Stärke und Harmonie stehen in „Wie geht es mir?“
	pruefe( isset( $fl['zy_lust'] ) && ! isset( $fl['zy_hg'] ) && ! isset( $fl['zy_hgs'] ) && ! isset( $fl['zy_besch'] ) && ! isset( $fl['zy_harm'] ), 'Zyklus-Felder: nur noch Lust' );
	pruefe( 'Brustspannen' === mxtp_finden( 'ko_besch', 'brustspannen' )['w'] && 1 === mxtp_finden( 'ko_besch', 'Schmierblutung' )['bek'], 'Zyklus-Beschwerden sind Vorschläge beim Körper' );
	// Zyklus: typische Gefühle als Wörter der Liste, und die Marke des Tages folgt den Gefühlen aus „Wie geht es mir?“
	$GLOBALS['MXT_META'][1]['mxtb_s'] = array( 'an' => array( 'zyklus', 'koerper', 'beziehung', 'gefuehle' ), 'zyk' => array( '2026-11-08' ) ); if ( function_exists( 'mxtb_cache_leer' ) ) { mxtb_cache_leer( 1 ); }
	$zz = mxln_zyt_zeilen( '2026-11-08' ); pruefe( 1 === $zz['heute'] && array( 'Traurig', 'Müde' ) === $zz['z'][0]['tw'], 'Zyklustag 1: typische Gefühle als Listenwörter: ' . json_encode( $zz['z'][0]['tw'] ?? null, JSON_UNESCAPED_UNICODE ) );
	$setz = function ( $gf ) { $e = mxtb_eintraege(); $e['2026-11-08'] = array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => $gf ? array( 'gf_mittag' => $gf, 'gf_tags' => $gf ) : array( 'x' => 1 ), 'ts' => 1 ); mxtb_eintraege_save( $e ); mxln_zyt_gf_sync( 1, '2026-11-08' ); return mxln_zyt_marken( 1 )['2026-11-08'] ?? null; };
	$mk = $setz( array( 'Gereizt', 'Müde' ) ); pruefe( $mk && 2 === $mk['s'] && 'Gereizt' === $mk['t'] && 'Wütender Aspekt' === $mk['oa'], 'Gefühl eingetragen: Marke „eigene Stimmung“ mit Hauptaspekt' );
	$m0 = get_user_meta( 1, 'mxln_zyst', true ); $m0['2026-11-08']['st'] = 'Stark'; $m0['2026-11-08']['gp'] = 1; update_user_meta( 1, 'mxln_zyst', $m0 ); $mk = $setz( array( 'Gereizt' ) ); pruefe( 'Stark' === $mk['st'] && 1 === $mk['gp'], 'gleiches Gefühl: Stärke und Gegenpol bleiben' );
	$mk = $setz( array( 'Ängstlich' ) ); pruefe( 'Ängstlich' === $mk['t'] && 'Stark' === $mk['st'] && 0 === $mk['gp'], 'anderes Gefühl: Gegenpol beginnt neu' );
	$mk = $setz( array() ); pruefe( null === $mk, 'keine Gefühle mehr: Marke fällt weg' );
	update_user_meta( 1, 'mxln_zyst', array( '2026-11-08' => array( 's' => 1, 't' => '', 'st' => 'Leicht', 'gp' => 0, 'gv' => 0 ) ) ); $mk = $setz( array( 'Traurig', 'Müde' ) ); pruefe( 1 === $mk['s'] && 'Leicht' === $mk['st'], '„Passt bei mir“ bleibt stehen' );
} else { pruefe( false, 'Bausteine im Test nicht eingeschaltet: ' . implode( ',', array_keys( $def ) ) ); }

// Admin: Prüfliste, übernehmen, ablehnen
$off = mxtp_offen(); $w = array(); foreach ( $off as $x ) { $w[] = $x['w']; } pruefe( in_array( 'Zappelig', $w, true ) && in_array( 'Zehenkribbeln', $w, true ) && ! in_array( 'Müdigkeit pur', $w, true ), 'Prüfliste: neue Wörter, keine gleichbedeutenden' );
$h = mxtp_admin_html( 'n' ); pruefe( false !== strpos( $h, 'Neu, bitte prüfen' ) && false !== strpos( $h, 'Zappelig' ) && false !== strpos( $h, 'Übernehmen' ) && false !== strpos( $h, 'noch nicht einsortiert' ), 'Admin-Karte' );
$m = mxtp_admin_speichern( array( 'k' => array( 'gf|zappelig', 'ko_besch|zehenkribbeln', 'gf|ganzneuhier', 'gf|wunderlich' ), 'g' => array( 'Unruhig und angespannt', 'Kopf und Nerven', '', 'Überrascht und verwirrt' ), 'a' => array( 'Kritischer / Urteils-Aspekt', '', '', '' ), 't' => array( 'ja', 'ja', 'nein', '' ) ) );
pruefe( false !== strpos( $m, '2 Wörter übernommen' ) && false !== strpos( $m, '1 abgelehnt' ), 'Admin speichert: ' . $m );
pruefe( in_array( 'Zappelig', mxgf_alle_woerter(), true ) && 'Kritischer / Urteils-Aspekt' === mxgf_zuordnung()['Zappelig'] && ! isset( mxtp_auto()['gf']['zappelig'] ) && 0 === mxtp_finden( 'gf', 'zappelig' )['neu'], 'übernommenes Gefühl steht in der zentralen Liste, mit dem geänderten Hauptaspekt' );
$kn = array(); foreach ( mxtp_gruppen( 'ko_besch' ) as $g ) { if ( 'Kopf und Nerven' === $g[1] ) { $kn = $g[2]; } } pruefe( in_array( 'Zehenkribbeln', $kn, true ) && 1 === mxtp_finden( 'ko_besch', 'zehenkribbeln' )['bek'], 'übernommene Beschwerde steht in ihrer Kategorie' );
pruefe( -1 === mxtp_auto()['gf']['ganzneuhier']['ok'] && 'Ganz neu hier' === mxtp_eins_sauber( 'gf', 'ganz neu hier' ) && ! isset( mxgf_zuordnung()['Ganz neu hier'] ), 'abgelehnt: bleibt im Eintrag, ohne Zuordnung, nicht mehr in der Prüfliste' );
$w = array(); foreach ( mxtp_offen() as $x ) { $w[] = $x['w']; } pruefe( in_array( 'Wunderlich', $w, true ) && ! in_array( 'Zappelig', $w, true ) && ! in_array( 'Zehenkribbeln', $w, true ) && ! in_array( 'Ganz neu hier', $w, true ), 'offen bleibt nur, was offen gelassen wurde: ' . implode( '|', $w ) );
$gk = mxtb_gruppiere( 'ko_besch', array( 'Migräne', 'Zehenkribbeln', 'Irgendwas' ) ); $wo = array(); foreach ( $gk as $g ) { foreach ( $g[2] as $x ) { $wo[ $x ] = $g[0]; } } pruefe( 'Kopf und Nerven' === $wo['Zehenkribbeln'] && 'Eigene' === $wo['Irgendwas'], 'Körper-Gruppen' );

// Daten für die Oberfläche und das Formular-Feld
$d = mxtp_daten(); pruefe( 8 === count( $d['a'] ) && 'Wütender Aspekt' === $d['z']['Gereizt'] && ! isset( $d['z']['Eins mit allem'] ) && '' !== $d['ph']['gf'], 'Daten für das Feld' );
$h = mxtp_form_html( 'ern_reakt', 'mxem[ml][0][r]', array( 'Blähbauch', '' ) ); pruefe( 1 === substr_count( $h, 'type="hidden"' ) && false !== strpos( $h, 'data-art="ern_reakt"' ) && false !== strpos( $h, 'mxem[ml][0][r][]' ), 'Formular-Feld' );
pruefe( false !== strpos( mxtb_dd_html( 'f_gf_morgen', array( 'Müde' ), array( 'Müde' ), 'an_gf_morgen', 'gf_tags' ), 'mxtp-auto' ) && false === strpos( mxtb_dd_html( 'f_gf_morgen', array( 'Müde' ), array( 'Müde' ), '', 'gf_tags' ), 'checkbox' ) && false !== strpos( mxtb_dd_html( 'f_e_ab12', array( 'A', 'B' ), array() ), 'checkbox' ), 'bisherige Ansicht: Gefühle als Tippfeld, eigene Bausteine bleiben Auswahl' );

// Seit 1.1012.0: Kernwort ohne Füllwörter, Mehrzahl/Einzahl, vorhandene Wörter in anderen Feldern, Nachprüfen der Prüfliste, „Dem vorhandenen Wort zuordnen“
pruefe( 'Kopfschmerzen' === mxtp_kern( 'Habe Kopfschmerzen' ) && 'Müde' === mxtp_kern( 'ich bin total müde heute' ) && 'Leicht' === mxtp_kern( 'leicht' ) && 'Ganz neu hier' === mxtp_kern( 'ganz neu hier' ) && 'Nicht gut' === mxtp_kern( 'fühle mich nicht gut' ), 'Kernwort: Füllwörter fallen weg, ein Wort bleibt' );
pruefe( 'Kopfschmerz' === mxtp_finden( 'ko_besch', 'Kopfschmerzen' )['w'] && 'Kopfschmerz' === mxtp_finden( 'ko_besch', 'habe starke Kopfschmerzen' )['w'], 'Körper: Mehrzahl und Satz -> Kopfschmerz' );
$f = mxtp_finden( 'gf', 'Habe Kopfschmerzen' ); pruefe( 'Kopfschmerz' === $f['w'] && 'ko_besch' === ( $f['f'] ?? '' ) && 1 === $f['bek'] && 0 === $f['neu'] && false !== strpos( $f['g'], 'Kopf und Nerven · Körper' ) && '' === $f['a'], 'Gefühl: „Habe Kopfschmerzen“ -> vorhandenes Körperwort: ' . json_encode( $f, JSON_UNESCAPED_UNICODE ) );
pruefe( 'Müde' === mxtp_finden( 'gf', 'Ich bin müde' )['w'] && 'Gereizt' === mxtp_finden( 'gf', 'heute sehr gereizt' )['w'], 'Gefühl: Füllwörter weg -> Wort der Liste' );
$u = mxtp_finden( 'gf', 'Habe Zitterkram' ); pruefe( 'Zitterkram' === $u['w'] && 0 === $u['bek'], 'Unbekannt: weiter als Kernwort' );
pruefe( null === mxtp_vorhanden( 'gf', 'Zitterkram' ) && 'Kopfschmerz' === mxtp_vorhanden( 'gf', 'Kopfschmerzen' )['w'], 'vorhanden: nur echte vorhandene Wörter' );
$n0 = $GLOBALS['KI_N']; $e = mxtp_einordnen( 'gf', 'Ich habe heute total starke Kopfschmerzen' ); pruefe( 'Kopfschmerz' === $e['w'] && $GLOBALS['KI_N'] === $n0, 'langer Satz mit vorhandenem Kernwort: ohne KI zugeordnet' );
$l = mxtp_liste_sauber( 'gf', array( 'Habe Kopfschmerzen' ) ); pruefe( array( 'Kopfschmerz' ) === $l && ! isset( mxtp_auto()['gf']['habekopfschmerzen'] ) && ! isset( mxtp_auto()['gf']['kopfschmerz'] ), 'Speichern: vorhandenes Wort, nichts in der Prüfliste' );
// KI erkennt ein gleichbedeutendes Wort aus einem anderen Feld
$GLOBALS['KI']['Schädelbrummen'] = array( 'gleich' => 'Kopfschmerz', 'kategorie' => 'Unruhig und angespannt', 'aspekt' => 'Ängstlicher Aspekt' );
$e = mxtp_einordnen( 'gf', 'Schädelbrummen' ); pruefe( 'Kopfschmerz' === $e['w'] && 'ko_besch' === ( mxtp_auto()['gf']['schaedelbrummen']['ga'] ?? '' ) && '' === mxtp_auto()['gf']['schaedelbrummen']['a'], 'KI: gleichbedeutendes Wort im anderen Feld' );
pruefe( false !== strpos( $GLOBALS['KI_SYS'], 'Wörter aus anderen Feldern' ) && false !== strpos( $GLOBALS['KI_SYS'], 'Kernwort' ), 'KI bekommt Kernwort-Regel und die anderen Felder' );
// Alte Einträge in der Prüfliste werden nachgeprüft
$au = mxtp_auto(); $alt = array( 'g' => '', 'a' => '', 'gl' => '', 'ok' => 0, 'ki' => 1, 'ts' => 5, 'u' => 1 );
$au['gf']['habekopfschmerzen'] = array( 'w' => 'Habe Kopfschmerzen' ) + $alt; $au['gf']['habekopfweh'] = array( 'w' => 'Habe Kopfweh' ) + $alt; mxtp_auto_save( $au );
$w = array(); foreach ( mxtp_offen() as $x ) { $w[] = $x['w']; }
pruefe( ! in_array( 'Habe Kopfschmerzen', $w, true ) && 'Kopfschmerz' === mxtp_auto()['gf']['habekopfschmerzen']['gl'] && 'ko_besch' === mxtp_auto()['gf']['habekopfschmerzen']['ga'], 'Nachprüfen: „Habe Kopfschmerzen“ ordnet sich selbst zu' );
pruefe( in_array( 'Kopfweh', $w, true ) && ! isset( mxtp_auto()['gf']['habekopfweh'] ) && 'Kopfweh' === mxtp_finden( 'gf', 'Habe Kopfweh' )['w'], 'Nachprüfen: Satz wird auf das Kernwort gekürzt: ' . implode( '|', $w ) );
// Admin: „Gibt es schon“ und „Dem vorhandenen Wort zuordnen“
$au = mxtp_auto(); $au['gf']['kopfweh']['vh'] = 'Kopfschmerz'; $au['gf']['kopfweh']['vha'] = 'ko_besch'; mxtp_auto_save( $au );
$h = mxtp_admin_html( 'n' ); pruefe( false !== strpos( $h, 'Gibt es schon:</b> Kopfschmerz (Körper › Kopf und Nerven)' ) && false !== strpos( $h, '<option value="zu" selected>Dem vorhandenen Wort zuordnen: Kopfschmerz</option>' ), 'Admin zeigt „Gibt es schon“ und wählt „Zuordnen“ vor' );
$m = mxtp_admin_speichern( array( 'k' => array( 'gf|kopfweh' ), 'f' => array( 'gf' ), 'g' => array( '' ), 'a' => array( '' ), 'nk' => array( '' ), 't' => array( 'zu' ) ) );
$w = array(); foreach ( mxtp_offen() as $x ) { $w[] = $x['w']; }
pruefe( false !== strpos( $m, '1 Wort dem vorhandenen Wort zugeordnet' ) && 'Kopfschmerz' === mxtp_finden( 'gf', 'Kopfweh' )['w'] && 'Kopfschmerz' === mxtp_finden( 'gf', 'Habe Kopfweh' )['w'] && ! in_array( 'Kopfweh', $w, true ), 'Zuordnen: künftig automatisch das vorhandene Wort: ' . $m );
pruefe( 'Körper' === mxtp_daten()['fn']['ko_besch'] && false !== strpos( mxtp_js(), 'var kern=function' ) && false !== strpos( mxtp_js(), 'such(art,p)' ), 'Skript: Kernwort und Suche in allen Feldern' );

echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen, Tippfeld)\n"; exit( $fehler ? 1 : 0 );
