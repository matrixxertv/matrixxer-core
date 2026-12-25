<?php
/**
 * Feste Prüfung für die neue Beobachter-Ansicht (ohne WordPress). Aufruf: php tests/beobachter-neu-test.php
 * Geprüft wird das Rechnen: Hauptaspekte, häufigste Aspekte, Mein Rad (Zählung, Stufen), Jetzt (Beobachter-Lücke), Mein Weg (Wochen).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['MXT_META'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }
function get_option( $k, $d = false ) { return $d; }
function is_user_logged_in() { return true; }
function current_user_can( $c ) { return true; }
function get_current_user_id() { return 1; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function add_action() {} function add_filter() {}
function mxbo_t_id( $d, $t ) { return substr( md5( $d . "|" . ( $t["z"] ?? "" ) . "|" . ( $t["was"] ?? "" ) . "|" . ( $t["re"] ?? "" ) . "|" . ( $t["da"] ?? "" ) ), 0, 10 ); }
function mxbo_aspekte() { return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Helfer', 'Der Kontrollierende' ); }
function mxbo_alle( $u ) { $e = get_user_meta( $u, 'mxbo_e', true ); return is_array( $e ) ? $e : array(); }
function mxbo_tag( $ts ) { return wp_date( 'Y-m-d', (int) $ts ); }
function mxbo_starts( $u ) { $s = get_user_meta( $u, 'mxbo_js', true ); return is_array( $s ) ? $s : array(); }
function mxbo_start_heute( $u ) { $j = get_user_meta( $u, 'mxbo_j', true ); return is_array( $j ) && mxbo_tag( $j['ts'] ) === mxbo_tag( time() ) ? $j : null; }
function mxbo_sit_teile( $o ) { return array_values( array_filter( array_map( 'trim', explode( ' · ', (string) $o ) ), function ( $v ) { return '' !== $v; } ) ); }
function mxbo_t_alle() { return $GLOBALS['MXT_TRIG']; }
function mxbo_ober( $w, $map ) {
	$w = trim( (string) $w ); if ( '' === $w ) { return ''; }
	foreach ( mxbo_aspekte() as $a ) { if ( mb_strtolower( $a ) === mb_strtolower( $w ) ) { return $a; } }
	foreach ( (array) $map as $k => $v ) { if ( mb_strtolower( trim( (string) $k ) ) === mb_strtolower( $w ) && '' !== (string) $v ) { return (string) $v; } }
	return $w;
}
function mxbo_aspekte_alle() { return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Schüchterne', 'Der Lügner', 'Der Helfer', 'Der Kontrollierende', 'Der Müde', 'Das Kind', 'Die Chef-Rolle', 'Die Partner-Rolle' ); }
require dirname( __DIR__ ) . '/modules/106-beobachter-neu.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$j = time(); $a = function ( $w, $tage, $bl = '', $id = '' ) use ( $j ) { static $n = 0; $n++; return array( 'id' => $id ?: 'e' . $n, 'ts' => $j - $tage * DAY_IN_SECONDS - 60 * $n, 'k' => 'a', 'w' => $w, 't' => '', 'o' => 'Zuhause · Partner' ) + ( $bl ? array( 'bl' => $bl ) : array() ); };
$GLOBALS['MXT_META'][1] = array(
	'mxoa_map' => array( 'Die Perfektionistin' => 'Der Kontrollierende' ),
	'mxbo_e' => array( $a( 'Der Kontrollierende', 3, 'danach' ), $a( 'Die Perfektionistin', 2, 'mitten' ), $a( 'Die Perfektionistin', 100 ), $a( 'Der Helfer', 1, 'davor' ), $a( 'Beobachter (Hauptaspekt)', 1, 'davor' ),
		$a( 'Meine Eigene', 5 ), array( 'id' => 's1', 'ts' => $j - 4000, 'k' => 's', 'w' => 'Déjà-vu', 't' => 'x', 'o' => '' ), array( 'id' => 't1', 'ts' => $j - 200 * DAY_IN_SECONDS, 'k' => 't', 'w' => '', 't' => 'y', 'o' => '' ),
		$a( 'Der Clown', 0, 'mitten', 'heute1' ), $a( 'Der Helfer', 0, '', 'heute2' ) ),
	'mxbo_js' => array( array( 'w' => 'Der Helfer', 'ts' => $j - 2 * DAY_IN_SECONDS ) ),
	'mxbo_gs' => array( array( 'id' => 'g1', 'w' => 'Die Perfektionistin', 't' => 'Ich muss perfekt sein', 'n' => '' ) ),
	'mxbo_v' => array( array( 'id' => 'v1', 'ts' => $j, 'w' => 'Der Helfer', 'was' => 'Gespräch' ) ),
);
$GLOBALS['MXT_TRIG'] = array( array( 'd' => gmdate( 'Y-m-d', $j ), 't' => array( 'asp' => 'Der Clown', 'was' => 'Witz', 'st' => 3, 'aid' => 'heute1' ) ) );

// 1) Hauptaspekte
$map = mxbn_map( 1 );
pruefe( 'Der Kontrollierende' === mxbn_ober( 'Die Perfektionistin', $map ) && 'Beobachter' === mxbn_ober( 'Beobachter (Hauptaspekt)', $map ) && 'Meine Eigene' === mxbn_ober( 'Meine Eigene', $map ) && '' === mxbn_ober( ' ', $map ), 'Hauptaspekt-Zuordnung' );
pruefe( mxbn_ist_beob( 'Mein wahres Selbst' ) && ! mxbn_ist_beob( 'Der Helfer' ), 'Beobachter erkennen' );

// 2) Häufigste Aspekte: 6 vorne, ohne Beobachter, nichts doppelt
list( $top, $rest ) = mxbn_aspekte( 1 );
pruefe( 6 === count( $top ) && ! array_intersect( $top, $rest ) && ! in_array( 'Beobachter (Hauptaspekt)', array_merge( $top, $rest ), true ), 'Aspekt-Auswahl: ' . implode( ', ', $top ) );
pruefe( in_array( $top[0], array( 'Der Kontrollierende', 'Der Helfer' ), true ) && ! in_array( 'Meine Eigene', $top, true ) && ! in_array( 'Meine Eigene', $rest, true ), 'Nur Hauptaspekte in der Schnellauswahl und in Alle: ' . implode( ', ', $top ) );
pruefe( count( array_merge( $top, $rest ) ) === count( mxbo_aspekte() ) && ! in_array( 'Meine Eigene', array_merge( $top, $rest ), true ) && ! in_array( 'Die Perfektionistin', array_merge( $top, $rest ), true ), 'Auswahl: nur die Hauptaspekte, keine eigenen Namen' );

// 3) Mein Rad
$r = mxbn_rad( 1 ); $n = array(); foreach ( $r['l'] as $x ) { $n[ $x['name'] ] = $x; }
pruefe( 3 === $n['Der Kontrollierende']['n'] && 2 === $n['Der Kontrollierende']['n90'] && 1 === $n['Der Kontrollierende']['gs'], 'Kontrollierende: eigene Namen zählen mit, alte nur gesamt' );
pruefe( 3 === $n['Der Helfer']['n'] && 1 === $n['Der Helfer']['gesp'], 'Helfer: Start-Aspekt zählt mit (3), ist ' . $n['Der Helfer']['n'] );
pruefe( 1 === $n['Der Clown']['trig'] && 1 === $r['beob'] && ! isset( $n['Beobachter'] ), 'Trigger und Beobachter in der Mitte' );
pruefe( 1 === $n['Der Clown']['stufe'] && 0 === $n['Der Optimist']['stufe'] && isset( $n['Meine Eigene'] ), 'Stufen von selbst: erkannt sobald eingetragen, sonst fremd' );
pruefe( $r['l'][0]['n90'] >= $r['l'][1]['n90'] && count( $r['l'] ) === count( mxbo_aspekte() ) + 1, 'Sortierung und Vollständigkeit' );
update_user_meta( 1, 'mxbn_p', array( 'Der Optimist' => array( 'stufe' => 3 ), 'Der Clown' => array( 'stufe' => 0, 'will' => 'Leichtigkeit' ) ) );
$r = mxbn_rad( 1 ); foreach ( $r['l'] as $x ) { $n[ $x['name'] ] = $x; }
pruefe( 3 === $n['Der Optimist']['stufe'] && 0 === $n['Der Clown']['stufe'], 'Selbst gesetzte Stufe gilt' );

// 4) Profil
$p = mxbn_profil( 1, 'Der Kontrollierende' );
pruefe( 3 === $p['n'] && array( 'Die Perfektionistin' ) === $p['unter'] && 1 === $p['gsn'] && in_array( 'Zuhause', $p['orte'], true ), 'Profil Kontrollierende' );
$p = mxbn_profil( 1, 'Der Clown' ); pruefe( 1 === $p['trn'] && 'Witz' === $p['trig'][0]['was'] && 'Leichtigkeit' === $p['f']['will'], 'Profil Clown mit Trigger und Steckbrief' );
pruefe( 3 === mxbn_profil( 1, 'Der Helfer' )['n'], 'Profil zählt wie das Rad (mit Start-Aspekt)' );

// 5) Jetzt
$jt = mxbn_jetzt( 1 );
pruefe( 2 === count( $jt['e'] ) && $jt['e'][0]['ts'] <= $jt['e'][1]['ts'] && null === $jt['start'], 'Heute: zwei Wechsel, nach Zeit sortiert' );
$m = array(); foreach ( $jt['e'] as $x ) { $m[ $x['id'] ] = $x; }
pruefe( true === $m['heute1']['tr'] && false === $m['heute2']['tr'] && 'mitten' === $m['heute1']['bl'] && '' === $m['heute2']['bl'] && array( 1, 1 ) === $jt['lu'] && 1 === $jt['rs'] && 0 === $jt['tz'], 'Lücke, Trigger-Verknüpfung, Zähler' );

pruefe( isset( $jt['kz']['gs'], $jt['kz']['ra'], $jt['kz']['rg'] ) && $jt['kz']['ra'] <= $jt['kz']['rg'], 'Zahlen für die vier Kacheln (Glaubenssätze, erkannte Aspekte) kommen mit: ' . json_encode( $jt['kz'] ?? null ) );
$srcU = file_get_contents( dirname( __DIR__ ) . '/modules/106-beobachter-neu.php' ); pruefe( false !== strpos( $srcU, "isset( \$_POST['zt'] )" ) && false !== strpos( $srcU, 'mxbn-zt' ), 'Uhrzeit eines Wechsels lässt sich ändern' );
// Seit 1.523.0: Datum und Uhrzeit eines Wechsels ändern (nachtragen), der Trigger dazu wandert mit
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }
pruefe( isset( $jt['e'][0]['di'] ) && gmdate( 'Y-m-d' ) === $jt['e'][0]['di'], 'Einträge von heute bringen ihr Datum mit' );
$zj = time(); $zh = gmdate( 'Y-m-d', $zj ); $zg = gmdate( 'Y-m-d', $zj - 86400 ); $zn = 0; $altj = $GLOBALS['MXT_META'][1]['mxbo_j'] ?? null; unset( $GLOBALS['MXT_META'][1]['mxbo_j'] );
pruefe( '' === mxbn_wechsel_zeit( 1, $zj, $zg, '09:30', $zn ) && gmdate( 'Y-m-d H:i', $zn ) === $zg . ' 09:30', 'Wechsel auf gestern 09:30 nachtragen' );
$zn = 0; pruefe( '' === mxbn_wechsel_zeit( 1, $zj - 86400, '', '00:00', $zn ) && gmdate( 'Y-m-d H:i', $zn ) === $zg . ' 00:00', 'ohne Datum bleibt der Tag des Eintrags' );
$zn = 0; pruefe( false !== strpos( mxbn_wechsel_zeit( 1, $zj, gmdate( 'Y-m-d', $zj + 86400 ), '09:30', $zn ), 'Zukunft' ) && ( '23:59' === gmdate( 'H:i', $zj ) || false !== strpos( mxbn_wechsel_zeit( 1, $zj, $zh, '23:59', $zn ), 'Zukunft' ) ) && 0 === $zn, 'Zukunft wird abgelehnt (Datum und Uhrzeit)' );
pruefe( '' !== mxbn_wechsel_zeit( 1, $zj, '2026-02-31', '09:30', $zn ) && '' !== mxbn_wechsel_zeit( 1, $zj, $zh, '25:00', $zn ) && false !== strpos( mxbn_wechsel_zeit( 1, $zj, gmdate( 'Y-m-d', $zj - 400 * 86400 ), '09:30', $zn ), 'zu weit' ), 'ungültiges Datum, ungültige Uhrzeit und mehr als ein Jahr zurück werden abgelehnt' );
if ( (int) gmdate( 'G', $zj ) >= 1 ) {
	$GLOBALS['MXT_META'][1]['mxbo_j'] = array( 'w' => 'Der Pessimist', 'ts' => $zj - 1800 ); $zn = 0;
	pruefe( false !== strpos( mxbn_wechsel_zeit( 1, $zj, $zh, gmdate( 'H:i', $zj - 3000 ), $zn ), 'vor deinem Start-Aspekt' ) && '' === mxbn_wechsel_zeit( 1, $zj, $zh, gmdate( 'H:i', $zj - 1800 ), $zn ) && '' === mxbn_wechsel_zeit( 1, $zj, $zh, gmdate( 'H:i', $zj - 600 ), $zn ) && '' === mxbn_wechsel_zeit( 1, $zj, $zg, '03:00', $zn ), 'heute nicht vor dem Start-Aspekt, ab seiner Minute und an anderen Tagen ja' );
}
// Seit 1.526.0: Uhrzeit des Start-Aspekts nachtragen
if ( (int) gmdate( 'G', $zj ) >= 2 ) {
	$alte = $GLOBALS['MXT_META'][1]['mxbo_e'] ?? null; $GLOBALS['MXT_META'][1]['mxbo_e'] = array( array( 'id' => 'sz1', 'ts' => $zj - 1800, 'k' => 'a', 'w' => 'Der Optimist' ), array( 'id' => 'sz2', 'ts' => $zj - 600, 'k' => 'a', 'w' => 'Der Helfer' ), array( 'id' => 'sz0', 'ts' => $zj - 86400, 'k' => 'a', 'w' => 'Der Helfer' ) ); $sn = 0;
	pruefe( '' === mxbn_start_zeit( 1, gmdate( 'H:i', $zj - 3600 ), $sn ) && gmdate( 'Y-m-d H:i', $sn ) === gmdate( 'Y-m-d H:i', $zj - 3600 ), 'Start-Aspekt: Uhrzeit von heute nachtragen' );
	$sn = 0; pruefe( false !== strpos( mxbn_start_zeit( 1, gmdate( 'H:i', $zj - 900 ), $sn ), 'vor deinem ersten Wechsel liegen (' . gmdate( 'H:i', $zj - 1800 ) ) && 0 === $sn, 'Start-Aspekt: nicht nach dem ersten Wechsel des Tages' );
	pruefe( ( '23:59' === gmdate( 'H:i', $zj ) || false !== strpos( mxbn_start_zeit( 1, '23:59', $sn ), 'Zukunft' ) || false !== strpos( mxbn_start_zeit( 1, '23:59', $sn ), 'ersten Wechsel' ) ) && '' !== mxbn_start_zeit( 1, '7:5', $sn ), 'Start-Aspekt: Zukunft und ungültige Uhrzeit werden abgelehnt' );
	$GLOBALS['MXT_META'][1]['mxbo_e'] = array(); pruefe( false !== strpos( mxbn_start_zeit( 1, gmdate( 'H:i', $zj + 1800 ), $sn ), 'Zukunft' ) || (int) gmdate( 'G', $zj ) >= 23, 'Start-Aspekt ohne Wechsel: Zukunft wird abgelehnt' );
	if ( null === $alte ) { unset( $GLOBALS['MXT_META'][1]['mxbo_e'] ); } else { $GLOBALS['MXT_META'][1]['mxbo_e'] = $alte; }
}
$srcS = file_get_contents( dirname( __DIR__ ) . '/modules/153-start-aspekt.php' ); pruefe( false !== strpos( $srcS, 'Uhrzeit des Start-Aspekts' ) && false !== strpos( $srcS, 'mxbn_start_zeit( $uid, (string) $zt, $nts )' ) && false !== strpos( $srcU, 'sb.setAttribute("data-mxsa","1")' ) && false !== strpos( $srcU, "mxsa_setzen( \$uid, \$w," ) && false === strpos( $srcU, 'stAend' ), 'Start-Aspekt: „Ändern“ öffnet die eine Karte mit Uhrzeit, Speichern über mxsa_setzen mit Uhrzeit-Prüfung' );
if ( null === $altj ) { unset( $GLOBALS['MXT_META'][1]['mxbo_j'] ); } else { $GLOBALS['MXT_META'][1]['mxbo_j'] = $altj; }
if ( ! function_exists( 'mxtb_eintraege' ) ) { function mxtb_eintraege() { return $GLOBALS['MXT_LB']; } function mxtb_eintraege_save( $e ) { $GLOBALS['MXT_LB'] = $e; } }
$GLOBALS['MXT_LB'] = array( $zh => array( 'tx' => 'Text', 'trig' => array( array( 'was' => 'A', 'z' => '10:00' ), array( 'was' => 'B', 'z' => '11:00', 'aid' => 'w77' ) ) ) );
pruefe( true === mxbn_trigger_zeit( 'w77', strtotime( $zh . ' 08:15:00 UTC' ) ) && '08:15' === $GLOBALS['MXT_LB'][ $zh ]['trig'][1]['z'] && 2 === count( $GLOBALS['MXT_LB'][ $zh ]['trig'] ), 'Trigger zum Wechsel bekommt die neue Uhrzeit' );
pruefe( true === mxbn_trigger_zeit( 'w77', strtotime( $zg . ' 21:40:00 UTC' ) ) && 1 === count( $GLOBALS['MXT_LB'][ $zh ]['trig'] ) && 'A' === $GLOBALS['MXT_LB'][ $zh ]['trig'][0]['was'] && 'Text' === $GLOBALS['MXT_LB'][ $zh ]['tx'] && 'B' === $GLOBALS['MXT_LB'][ $zg ]['trig'][0]['was'] && '21:40' === $GLOBALS['MXT_LB'][ $zg ]['trig'][0]['z'] && 'w77' === $GLOBALS['MXT_LB'][ $zg ]['trig'][0]['aid'], 'bei anderem Datum wandert der Trigger im Logbuch auf den neuen Tag, der Rest bleibt' );
pruefe( false === mxbn_trigger_zeit( 'gibtsnicht', $zj ) && false === mxbn_trigger_zeit( '', $zj ), 'ohne verknüpften Trigger passiert nichts' );
pruefe( false !== strpos( $srcU, 'p.zd=zdi.value;p.zt=zti.value' ) && false !== strpos( $srcU, 'Wann war es?' ) && false !== strpos( $srcU, 'Uhrzeit ändern: einfach antippen.' ) && false !== strpos( $srcU, 'mxbn_trigger_zeit( $id, $zneu )' ), 'Fenster hat Datum und Uhrzeit, der Hinweis steht bei „Gezählt“' );
// 6) Mein Weg
$w = mxbn_weg( 1 ); $sum = array( 'danach' => 0, 'mitten' => 0, 'davor' => 0, 'ohne' => 0 ); foreach ( $w['wo'] as $x ) { foreach ( $sum as $k => $v ) { $sum[ $k ] += $x[ $k ]; } }
pruefe( 8 === count( $w['wo'] ) && 8 === $w['z']['a'] && 1 === $w['z']['s'] && 1 === $w['z']['t'], 'Wochen und Zahlen: ' . wp_json_encode_ersatz( $w['z'] ) );
pruefe( 1 === $sum['danach'] && 2 === $sum['mitten'] && 2 === $sum['davor'] && 2 === $sum['ohne'], 'Lücke je Woche (alter Eintrag außerhalb der 8 Wochen): ' . wp_json_encode_ersatz( $sum ) );
pruefe( array_sum( $w['st'] ) === count( $r['l'] ) && 1 === $w['trig'] && 1 === $w['gs'] && 1 === $w['gesp'], 'Stufen-Verteilung und Summen' );
function wp_json_encode_ersatz( $x ) { return json_encode( $x ); }

// 7) Kein Skript-Text darf wie eine PHP-Funktion in Spalte 0 aussehen
preg_match_all( '/^function\s+(\w+)\s*\(/m', file_get_contents( dirname( __DIR__ ) . '/modules/106-beobachter-neu.php' ), $mm );
foreach ( $mm[1] as $fn ) { pruefe( 0 === strpos( $fn, 'mxbn_' ), "Funktion in Spalte 0 ohne mxbn_: $fn" ); }

// Übung der Woche: jede Woche die nächste, Tage nur aus der laufenden Woche
pruefe( mxbn_woche_tage( '2026-11-12' ) === array( '2026-11-09', '2026-11-10', '2026-11-11', '2026-11-12', '2026-11-13', '2026-11-14', '2026-11-15' ) && '2026-11-09' === mxbn_woche_tage( '2026-11-15' )[0] && '2026-11-16' === mxbn_woche_tage( '2026-11-16' )[0], 'Woche: Montag bis Sonntag' );
$nu = count( mxbn_uebungen() ); pruefe( 12 === $nu, 'Zwölf Übungen' ); foreach ( mxbn_uebungen() as $u ) { pruefe( 2 === count( $u ) && mb_strlen( $u[0] ) <= 32 && mb_strlen( $u[1] ) <= 110, 'Übung kurz genug: ' . $u[0] ); }
$u = mxbn_uebung_aus( '', '2026-11-12' ); pruefe( '2026-11-09' === $u['m']['w'] && $u['m']['i'] === 46 % $nu && array() === $u['m']['t'] && 7 === count( $u['s']['tage'] ) && 0 === $u['s']['n'] && true === $u['s']['tage'][3]['heute'] && true === $u['s']['tage'][4]['zu'] && false === $u['s']['tage'][3]['zu'] && 'Do' === $u['s']['tage'][3]['l'], 'Übung ohne Stand: ' . json_encode( $u['m'] ) );
$u = mxbn_uebung_aus( array( 'w' => '2026-11-09', 'i' => 3, 't' => array( '2026-11-10', '2026-11-12', '2026-11-01', 'x' ) ), '2026-11-12' ); pruefe( 3 === $u['m']['i'] && $u['m']['t'] === array( '2026-11-10', '2026-11-12' ) && 2 === $u['s']['n'] && true === $u['s']['tage'][1]['an'] && false === $u['s']['tage'][0]['an'] && $u['s']['titel'] === mxbn_uebungen()[3][0], 'Übung laufende Woche: ' . json_encode( $u['m'] ) );
$u = mxbn_uebung_aus( array( 'w' => '2026-11-09', 'i' => 3, 't' => array( '2026-11-10' ) ), '2026-11-17' ); pruefe( '2026-11-16' === $u['m']['w'] && 4 === $u['m']['i'] && array() === $u['m']['t'], 'Übung nächste Woche: die nächste, Haken leer' );
$u = mxbn_uebung_aus( array( 'w' => '2026-11-09', 'i' => 9, 't' => array() ), '2026-12-02' ); pruefe( '2026-11-30' === $u['m']['w'] && 0 === $u['m']['i'], 'Übung nach drei Wochen: drei weiter, am Ende von vorn: ' . $u['m']['i'] );
$u = mxbn_uebung_aus( array( 'w' => 'kaputt', 'i' => 99, 't' => 'x' ), '2026-11-12' ); pruefe( $u['m']['i'] >= 0 && $u['m']['i'] < $nu && array() === $u['m']['t'], 'Übung: kaputter Stand' );
pruefe( 8 === count( mxbn_situationen() ) && array_keys( mxbn_ergebnisse() ) === array( 'ja', 'teils', 'nein' ), 'Situationen und Ergebnisse' );

// Übung: Notizen je Tag, Profil-Eintrag bei „Die zwei Seiten eines Aspekts“
$u = mxbn_uebung_aus( array( 'w' => '2026-11-09', 'i' => 8, 't' => array( '2026-11-10' ), 'n' => array( '2026-11-10' => array( 'n1' => 'Ruhe', 'n2' => 'Nähe', 'ob' => 'Kontrolle' ), '2026-10-01' => array( 'n1' => 'alt' ) ) ), '2026-11-12' );
pruefe( 2 === count( $u['s']['f'] ) && true === $u['s']['asp'] && 'Ruhe' === $u['s']['tage'][1]['no']['n1'] && ! isset( $u['m']['n']['2026-10-01'] ), 'Übung 9: zwei Felder, Aspektwahl, Notiz bleibt, alte Woche fällt weg' );
$u = mxbn_uebung_aus( array( 'w' => '2026-11-02', 'i' => 3, 't' => array(), 'n' => array( '2026-11-03' => array( 'n1' => 'x' ) ) ), '2026-11-12' ); pruefe( array() === $u['m']['n'] && 1 === count( $u['s']['f'] ) && false === $u['s']['asp'], 'Neue Woche: Notizen leer, normale Übung hat ein Feld ohne Aspektwahl' );
mxbn_ue_profil( 1, 'Kontrolle', array(), array( 'n1' => 'Sicherheit', 'n2' => 'Leichtigkeit' ) ); mxbn_ue_profil( 1, 'Kontrolle', array(), array( 'n1' => 'Ordnung' ) );
$pf = mxbn_profile( 1 )['Kontrolle']; pruefe( 'Sicherheit · Ordnung' === $pf['will'] && 'Leichtigkeit' === $pf['kostet'], 'Profil: Notizen werden angehängt' );
mxbn_ue_profil( 1, 'Kontrolle', array( 'n1' => 'Ordnung' ), array( 'n1' => 'Halt' ) );
$pf = mxbn_profile( 1 )['Kontrolle']; pruefe( 'Sicherheit · Halt' === $pf['will'], 'Profil: geänderte Notiz ersetzt die alte' );
mxbn_ue_profil( 1, 'Kontrolle', array( 'n1' => 'Sicherheit · Halt' ), array() ); mxbn_ue_profil( 1, 'Kontrolle', array( 'n2' => 'Leichtigkeit' ), array() );
pruefe( ! isset( mxbn_profile( 1 )['Kontrolle']['will'] ) && ! isset( mxbn_profile( 1 )['Kontrolle']['kostet'] ), 'Profil: Notiz zurücknehmen entfernt sie' );

// 5) Der Weg: fünf Stufen bis „frei“, Gegenpol und Angst dahinter im Profil
pruefe( array( 'fremd', 'erkannt', 'versöhnt', 'geführt', 'frei' ) === mxbn_stufen() && 4 === mxbn_stufe_max() && count( mxbn_stufen_text() ) === count( mxbn_stufen() ), 'Fünf Stufen mit je einem Satz' );
pruefe( array( 'angst', 'will', 'pol', 'poldient' ) === array_keys( mxbn_weg_felder() ) && array( 'angst', 'will', 'pol', 'poldient' ) === array_slice( array_keys( mxbn_felder() ), 0, 4 ), 'Angst, Zweck, Gegenpol und sein Zweck stehen im Profil vorn' );
update_user_meta( 1, 'mxbn_p', array( 'Der Optimist' => array( 'stufe' => 4 ), 'Der Clown' => array( 'stufe' => 9 ) ) );
$r = mxbn_rad( 1 ); foreach ( $r['l'] as $x ) { $n[ $x['name'] ] = $x; }
pruefe( 4 === $n['Der Optimist']['stufe'] && 4 === $n['Der Clown']['stufe'], 'Stufe frei (4) gilt, höhere Werte werden begrenzt' );
pruefe( 5 === count( mxbn_weg( 1 )['st'] ) && 2 === mxbn_weg( 1 )['st'][4], 'Mein Weg zählt fünf Stufen' );
pruefe( true === mxbn_profil_merke( 1, 'Der Wütende', 'angst', 'nicht gehört zu werden' ) && 'nicht gehört zu werden' === mxbn_profile( 1 )['Der Wütende']['angst'], 'Angst aus dem Gespräch landet im Profil' );
pruefe( false === mxbn_profil_merke( 1, 'Der Wütende', 'angst', 'etwas anderes' ) && 'nicht gehört zu werden' === mxbn_profile( 1 )['Der Wütende']['angst'], 'Eigene Angabe wird nie überschrieben' );
pruefe( false === mxbn_profil_merke( 1, '👁 Beobachter', 'angst', 'x' ) && false === mxbn_profil_merke( 1, 'Der Helfer', 'gibtesnicht', 'x' ) && false === mxbn_profil_merke( 1, 'Der Helfer', 'angst', ' ' ), 'Beobachter, fremde Felder und leerer Text werden nicht gemerkt' );
mxbn_profil_merke( 1, 'Der Wütende', 'pol', 'der Sanfte' ); $pz = implode( "\n", mxbn_profil_zeilen( 1 ) );
pruefe( false !== strpos( $pz, 'Der Wütende | Angst dahinter: nicht gehört zu werden | Gegenpol: der Sanfte' ) && false === strpos( $pz, 'dient dazu:' ) && false !== strpos( $pz, 'Der Optimist | Stufe frei' ), 'Profil-Zeilen für die KIs: ' . $pz );
pruefe( 'der Sanfte' === mxbn_profil( 1, 'Der Wütende' )['f']['pol'], 'Profil liefert den Gegenpol' );

// 6) Das große Bild und die Kachel „Die zwei Seiten“
$bt = ''; foreach ( mxbn_bild() as $b ) { pruefe( 2 === count( $b ) && mb_strlen( $b[1] ) <= 200, 'Großes Bild: ein Stichwort und ein kurzer Satz (' . $b[0] . ')' ); $bt .= implode( ' ', $b ) . ' '; }
pruefe( 12 === count( mxbn_bild() ) && array( 'Aspekte', 'Vorteil', 'Angst', 'Zwei Seiten', 'Harmonie', 'Urangst', 'Trennung', 'Gefahr', 'Erkennen', 'Beobachter', 'Freiheit', 'Der Weg' ) === array_column( mxbn_bild(), 0 ), 'Großes Bild: zwölf Punkte in der Reihenfolge des Wegs, mit Trennung' );
foreach ( array( 'Die Urangst kommt aus der Trennung', 'getrennt, von dir selbst und von der Welt', 'alles im Außen als Gefahr', 'Sogar der Optimist', 'selbst erkennen, woher die Angst kommt' ) as $w ) { pruefe( false !== strpos( implode( ' ', array_column( mxbn_bild(), 1 ) ), $w ), "Großes Bild (Trennung): es fehlt $w" ); }
foreach ( array( 'Aspekte', 'Gegenpol', 'Entschlossenheit', 'harmonisieren', 'Dein Ego nutzt jeden Aspekt', 'niedlich und unschuldig', 'tarnt jeder Aspekt eine Angst', 'Auch der Ängstliche Aspekt ist nur ein Aspekt', 'Urangst', 'Frequenz der Matrix', 'Beobachter', 'Freiheit' ) as $w ) { pruefe( false !== strpos( $bt, $w ), "Großes Bild: es fehlt $w" ); }
$pf = mxbn_pf( 1 ); pruefe( array( 'angst' => 'nicht gehört zu werden', 'will' => '', 'pol' => 'der Sanfte', 'poldient' => '' ) === $pf['Der Wütende'] && ! isset( $pf['Der Optimist'] ), 'Kurzdaten: nur Aspekte mit Angaben' );
$src = file_get_contents( dirname( __DIR__ ) . '/modules/106-beobachter-neu.php' );
pruefe( false !== strpos( $src, 'id="mxbn-bildk"' ) && false !== strpos( $src, 'var seiten=function' ) && false !== strpos( $src, 'var bild=function' ) && false !== strpos( $src, '.mxbn-rw>.mxbn-rk{order:1}' ), 'Knopf Großes Bild, Blatt Zwei Seiten und Rad vor der Liste am Handy' );
pruefe( false !== strpos( $src, 'DDU+"&dd="+(i+1)' ) && false !== strpos( $src, 'var DDU=C.mp&&C.ddu?C.ddu:(C.alt+"&tab=durchlauf")' ) && false !== strpos( $src, 'el("select","mxbn-sel")' ), 'Aspektarbeit: jeder Deep Dive hat seinen eigenen Knopf, Aspekt-Auswahl als Dropdown' );

// 7) Vorschläge je Aspekt und die zweite Version der Übung
$vo = mxbn_vorschlaege(); pruefe( array_keys( $vo ) === array_values( mxbo_aspekte_alle() ), 'Vorschläge für alle Standard-Aspekte, in derselben Reihenfolge' );
foreach ( $vo as $n => $x ) { pruefe( array( 'angst', 'will', 'pol', 'poldient' ) === array_keys( $x ) && 0 === mb_strpos( $x['angst'], 'Angst' ) && mb_strlen( $x['angst'] ) <= 90 && mb_strlen( $x['pol'] ) <= 20 && false === strpos( $x['pol'], ' ' ) && mb_strlen( $x['will'] ) >= 60 && mb_strlen( $x['will'] ) <= 150 && mb_strlen( $x['poldient'] ) >= 50 && mb_strlen( $x['poldient'] ) <= 120, "Vorschlag $n ausgearbeitet: Angst, Vorteil fürs Ego, Gegenpol als ein Wort, sein Nutzen" ); }
pruefe( 0 === strpos( $vo['Der Wütende']['angst'], 'Angst vor Verletzung' ) && 'Entschlossenheit' === $vo['Der Wütende']['pol'] && false !== strpos( $vo['Der Wütende']['poldient'], 'Ziele anvisieren und zielstrebig umsetzen' ) && false !== strpos( $vo['Der Wütende']['poldient'], 'Für dich einstehen' ), 'Beispiel von Nicki: Der Wütende, Angst vor Verletzung, Entschlossenheit (einstehen und Ziele zielstrebig umsetzen)' );
pruefe( false !== strpos( $vo['Der Tollpatsch']['will'], 'niedlich und unschuldig' ) && false !== strpos( mxbn_felder()['will'], 'Vorteil für dein Ego' ) && false !== strpos( mxbn_weg_felder()['will'], 'Welchen Vorteil hat dein Ego' ), 'Vorteil fürs Ego: Der Tollpatsch wirkt niedlich und unschuldig, das Feld fragt danach' );
pruefe( array( 'n1' => 'will', 'n2' => 'kostet' ) === mxbn_ue_ziel( 8 ) && array( 'n1' => 'angst', 'n2' => 'pol' ) === mxbn_ue_ziel( 9 ) && array() === mxbn_ue_ziel( 3 ) && true === mxbn_ue_felder( 9 )[1] && 2 === count( mxbn_ue_felder( 9 )[0] ), 'Übung in zwei Versionen: Nutzen und Preis, Gegenpol und Angst' );
mxbn_ue_profil( 1, 'Der Clown', array(), array( 'n1' => 'Angst vor Ablehnung', 'n2' => 'Humor' ), mxbn_ue_ziel( 9 ) ); $pc = mxbn_profile( 1 )['Der Clown'];
pruefe( 'Angst vor Ablehnung' === $pc['angst'] && 'Humor' === $pc['pol'], 'Übung Version 2 schreibt Angst und Gegenpol ins Profil' );

// 8) Vorschläge nur im Deep Dive (Formular), nicht im öffentlichen Beobachter; das Formular schreibt die vier Felder genau so ins Profil
pruefe( false === strpos( $src, "'vor' => mxbn_vorschlaege()" ) && false !== strpos( $src, 'var seiten=function' ), 'BaseCamp: Blatt Die zwei Seiten bleibt, aber ohne Vorschläge' );
update_user_meta( 1, 'mxbn_p', array( 'Der Streber' => array( 'stufe' => 2, 'stimme' => 'laut', 'angst' => 'alt', 'pol' => 'alt' ) ) );
pruefe( true === mxbn_profil_form( 1, 'Der Streber', array( 'angst' => 'Angst, nicht zu genügen', 'will' => 'Lob', 'pol' => '', 'poldient' => 'Freude am Können' ) ), 'Formular speichert' ); $ps = mxbn_profile( 1 )['Der Streber'];
pruefe( 'Angst, nicht zu genügen' === $ps['angst'] && 'Lob' === $ps['will'] && ! isset( $ps['pol'] ) && 'Freude am Können' === $ps['poldient'] && 2 === $ps['stufe'] && 'laut' === $ps['stimme'], 'Formular: vier Felder wie eingetragen, leeres Feld geleert, Stufe und Steckbrief bleiben' );
pruefe( false === mxbn_profil_form( 1, '', array( 'pol' => 'x' ) ) && false === mxbn_profil_form( 1, 'Beobachter', array( 'pol' => 'x' ) ), 'Formular: ohne Aspekt und für den Beobachter wird nichts gespeichert' );

$ar = mxbn_rs_arten(); pruefe( array( 's', 'r', 'b' ) === array_column( $ar, 'k' ) && '' !== $ar[1]['e'] && '' !== $ar[2]['e'], 'Reality Switch: drei Arten mit Erklärung' );
$src = file_get_contents( dirname( __DIR__ ) . '/modules/106-beobachter-neu.php' ); pruefe( false !== strpos( $src, 'Welche Art war es?' ) && false !== strpos( $src, 'ak:art' ) && false !== strpos( $src, 'array( \'b\', \'r\' ), true ) ) { $n[\'ak\']' ), 'Reality Switch: Art per Dropdown und gespeichert' );
$src2 = file_get_contents( dirname( __DIR__ ) . '/modules/109-jetzt-abend.php' ); pruefe( false !== strpos( $src2, 'Welche Art war es?' ) && false !== strpos( $src2, 'ak:art' ), 'Reality Switch (Was ist gerade?): Art per Dropdown' );

// Widerstände (seit 1.520.0): 14 Ausweich-Formen mit Erklärung, sechs „Wogegen“, Zahlen für die Karte, kaputte Einträge fallen heraus
$wf = mxbn_ws_formen(); pruefe( 14 === count( $wf ) && 14 === count( array_filter( $wf, function ( $x ) { return is_array( $x ) && '' !== trim( (string) $x[0] ) && '' !== trim( (string) $x[1] ); } ) ) && isset( $wf['verdraengen'], $wf['ablenken'], $wf['schoenreden'], $wf['betaeuben'], $wf['schieben'] ), 'Widerstände: 14 Ausweich-Formen, jede mit Name und Erklärung' );
pruefe( array( 'gefuehl', 'gedanke', 'situation', 'mensch', 'aufgabe', 'koerper' ) === array_keys( mxbn_ws_gegen() ) && array( 'fest', 'leichter', 'geloest' ) === array_keys( mxbn_ws_stand() ), 'Widerstände: Auswahl „Wogegen“ und Stand nach dem Auflösen' );
$wd0 = mxbn_ws_daten( 1 ); pruefe( array() === $wd0['l'] && 0 === $wd0['n'] && 0 === $wd0['h'], 'Widerstände: ohne Einträge ist alles leer' );
$jz = time(); $GLOBALS['MXT_META'][1]['mxbn_ws'] = array(
	array( 'id' => 'aaa111aaa111', 'ts' => $jz - 60, 'g' => 'gefuehl', 'gf' => 'Traurig', 'tx' => 'Telefonat', 'aw' => 'ablenken', 'as' => 'Der Optimist', 'an' => 'nicht genügen', 'st' => '', 'lt' => 0 ),
	array( 'id' => 'bbb222bbb222', 'ts' => $jz - 3 * 86400, 'g' => 'aufgabe', 'gf' => '', 'tx' => 'Steuer', 'aw' => 'aufschieben', 'as' => '', 'an' => '', 'st' => 'geloest', 'lt' => $jz - 30 ),
	array( 'id' => 'ccc333ccc333', 'ts' => $jz - 9 * 86400, 'g' => 'mensch', 'gf' => '', 'tx' => '', 'aw' => 'rueckzug', 'as' => '', 'an' => '', 'st' => 'geloest', 'lt' => $jz - 8 * 86400 ),
	array( 'id' => 'kaputt', 'ts' => $jz, 'g' => 'gibtesnicht', 'aw' => 'ablenken' ), array( 'id' => 'kaputt2', 'ts' => $jz, 'g' => 'gefuehl', 'aw' => 'gibtesnicht' ), 'kein Eintrag',
);
$wd = mxbn_ws_daten( 1 ); pruefe( 3 === $wd['n'] && 3 === count( $wd['l'] ) && 'aaa111aaa111' === $wd['l'][0]['id'] && 'ccc333ccc333' === $wd['l'][2]['id'], 'Widerstände: nur gültige Einträge, neueste zuerst' );
pruefe( 1 === $wd['h'] && 1 === $wd['hl'] && 2 === $wd['nl'], 'Widerstände: heute erkannt 1, heute aufgelöst 1, insgesamt aufgelöst 2 (' . $wd['h'] . '/' . $wd['hl'] . '/' . $wd['nl'] . ')' );
pruefe( 1 === $wd['l'][0]['h'] && 'Traurig' === $wd['l'][0]['gf'] && '' === $wd['l'][0]['st'] && 'geloest' === $wd['l'][1]['st'] && 1 === preg_match( '/^\d\d\.\d\d\.\d{4}$/', $wd['l'][0]['d'] ), 'Widerstände: Felder eines Eintrags für die Seite' );
pruefe( isset( mxbn_jetzt( 1 )['ws']['l'] ) && 3 === mxbn_jetzt( 1 )['ws']['n'], 'Widerstände stehen im Stand der Seite (kommen nach jedem Speichern frisch mit)' );
// Seit 1.522.0: Kurztext, Aspekt-Profil („Wogegen er sich wehrt“), Knopf nach dem Trigger
pruefe( 'Gefühl: Traurig · Telefonat' === mxbn_ws_text( $GLOBALS['MXT_META'][1]['mxbn_ws'][0] ) && 'Eine Aufgabe · Steuer' === mxbn_ws_text( $GLOBALS['MXT_META'][1]['mxbn_ws'][1] ), 'Widerstände: Kurztext (' . mxbn_ws_text( $GLOBALS['MXT_META'][1]['mxbn_ws'][1] ) . ')' );
$wp = mxbn_profil( 1, 'Der Optimist' ); pruefe( 1 === $wp['wsn'] && 'Ablenken' === $wp['ws'][0]['aw'] && 'Gefühl: Traurig · Telefonat' === $wp['ws'][0]['was'] && 0 === mxbn_profil( 1, 'Der Helfer' )['wsn'], 'Aspekt-Profil zeigt, wogegen sich der Aspekt wehrt' );
$q106 = (string) file_get_contents( dirname( __DIR__ ) . '/modules/106-beobachter-neu.php' );
pruefe( false !== strpos( $q106, 'Da war Widerstand' ) && false !== strpos( $q106, 'wsNeu({g:"situation"' ) && false !== strpos( $q106, 'Wogegen er sich wehrt' ), 'Trigger führt zum vorbelegten Widerstand, Profil hat den Abschnitt' );
$q108 = (string) file_get_contents( dirname( __DIR__ ) . '/modules/108-logbuch-neu.php' ); $q60 = (string) file_get_contents( dirname( __DIR__ ) . '/modules/60-community-statistik.php' );
pruefe( false !== strpos( $q108, "'t' => 'Widerstand aufgelöst'" ) && false !== strpos( $q108, "'t' => 'Widerstand'," ) && false !== strpos( $q60, "\$add( 'Selbsterkenntnis', 'Widerstände', \$se_wid );" ), 'Widerstände stehen in „Mein Tag bisher“ und in der Admin-Statistik' );
unset( $GLOBALS['MXT_META'][1]['mxbn_ws'] );

// 1.968.0: Meine Einträge – alle Trigger mit allen Angaben, alle Glaubenssätze (nicht nur 60) mit Datum, frische Listen nach dem Speichern
$tl = mxbn_tr_liste( 1 ); pruefe( 1 === count( $tl ) && 'Witz' === $tl[0]['was'] && 'Der Clown' === $tl[0]['ob'] && 3 === $tl[0]['st'] && gmdate( 'd.m.Y', $j ) === $tl[0]['d'], 'Meine Trigger: Trigger mit Text, Aspekt, Stärke und Datum' );
if ( ! function_exists( 'mxbo_liste' ) ) { function mxbo_liste( $k ) { $n = get_user_meta( 1, $k, true ); return is_array( $n ) ? $n : array(); } }
$gsx = array(); for ( $i = 0; $i < 75; $i++ ) { $gsx[] = array( 'id' => 'g' . $i, 'ts' => $j - $i * 60, 't' => 'Satz ' . $i, 'th' => 'Geld', 'w' => 'Die Perfektionistin', 'pol' => 0 === $i % 2 ? 'neg' : '', 'wp' => 'teils', 'q' => 'Eltern oder Familie' ); }
$GLOBALS['MXT_META'][1]['mxbo_gs'] = $gsx; $gk = mxbn_gs_kurz();
pruefe( 75 === count( $gk ), 'Glaubenssätze: alle stehen in der Liste, nicht nur die neuesten 60' );
pruefe( 'Satz 74' === $gk[0][1] && 'Der Kontrollierende' === $gk[0][10] && 'Die Perfektionistin' === $gk[0][9] && 'teils' === $gk[0][12] && '' !== $gk[0][6], 'Glaubenssatz: Datum, Aspekt mit Hauptaspekt und Wahrheits-Prüfung zum Nachlesen' );
unset( $GLOBALS['MXT_META'][1]['mxbo_gs'] );
$q106 = (string) file_get_contents( dirname( __DIR__ ) . '/modules/106-beobachter-neu.php' );
pruefe( false !== strpos( $q106, "if ( 'lis' === \$o )" ) && false !== strpos( $q106, "\$r['gsl'] = mxbn_gs_kurz();" ) && false !== strpos( $q106, 'if(d.gsl)C.gsl=d.gsl;' ), 'Neuer Glaubenssatz erscheint sofort ohne Neuladen' );
pruefe( false !== strpos( $q106, '"📖 Meine Einträge"' ) && false !== strpos( $q106, 'trListe(lz9)' ), 'Karten Trigger, Glaubenssätze, Widerstände: Reiter Meine Einträge' );

// seit 1.1010.0: die alte Beobachter-Seite leitet weiter, die drei Teile stehen in Selbsterkenntnis
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $s ) { return $s; } }
pruefe( array( 'ansicht' => 'selbsterkenntnis' ) === mxbn_weiter_ziel( array( 'ansicht' => 'beobachter' ) ) && array( 'ansicht' => 'matrix' ) === mxbn_weiter_ziel( array( 'ansicht' => 'beobachter', 'bn' => 'rs' ) ), 'Alte Beobachter-Seite leitet nach Selbsterkenntnis bzw. Matrix & Realität weiter' );
pruefe( null === mxbn_weiter_ziel( array( 'ansicht' => 'beobachter', 'alt' => '1' ) ) && null === mxbn_weiter_ziel( array( 'ansicht' => 'beobachter', 'tab' => 'aspekte' ) ) && null === mxbn_weiter_ziel( array( 'ansicht' => 'selbsterkenntnis' ) ), 'Bisherige Ansicht (alt, tab) und andere Seiten bleiben' );
pruefe( array( 'ansicht' => 'selbsterkenntnis', 'x' => 'y' ) === mxbn_weiter_ziel( array( 'ansicht' => 'beobachter', 'x' => 'y' ) ), 'Weitere Angaben in der Adresse bleiben beim Weiterleiten' );
pruefe( false !== strpos( $q106, 'bw.onclick=schicken;sxw.appendChild(zs);sxw.appendChild(bw);' ) && false !== strpos( $q106, '  var plan=J.plan||[];' ) && false !== strpos( $q106, '  var ue=J.ue;if(ue){' ), 'Selbsterkenntnis: Die zwei Seiten, Bewusst wählen, Heute bewusst gewählt und Übung der Woche' );
echo $fehler ? count( $fehler ) . " FEHLER von $zahl:\n - " . implode( "\n - ", $fehler ) . "\n" : "ALLES OK (Beobachter neu, $zahl Prüfungen)\n"; exit( $fehler ? 1 : 0 );
