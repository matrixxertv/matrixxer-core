<?php
/**
 * Matrixxer Core: Stufen-Check und „Zwei Aspekte versöhnen“ mit Alma (Funktionen mxsc_, Oberfläche mxsc-). Seit 1.1027.0.
 *
 * Stufen-Check (Mentor Portal, Aspektarbeit im Deep Dive): Im Profil eines Aspekts lässt sich die Stufe (fremd, erkannt, versöhnt, geführt, frei)
 * dort nicht mehr selbst anklicken. „Nächste Stufe prüfen“ startet ein kurzes Gespräch mit Alma (etwa 5 bis 8 Antworten). Alma prüft an den
 * eigenen Antworten der Person und an ihren Zahlen (nie an Inhalten aus Einträgen), ob die nächste Stufe wirklich erreicht ist.
 *   - Bestanden: die geprüfte Stufe (user_meta mxbn_p, Feld sg, dazu sgt = Zeitpunkt, sgq = Quelle) steigt um eins. Sie sinkt nie.
 *   - Noch nicht: die Stufe bleibt, Alma sagt freundlich, was fehlt, und nennt einen nächsten Schritt. Für geführt und frei frühestens nach 7 Tagen neu (sgv).
 *   - Für „versöhnt“: Lehnt die Person eine Seite noch ab, bietet Alma die Gegenüberstellung (Satz A, Satz B) direkt im Check an und prüft danach neu.
 *   - Was die Person in der Stufe neu sagt, füllt leere Felder ihres Profils (nie Überschreiben). Verlauf der Prüfungen im Profil (sgh, die letzten 10).
 *   Die eigene Einschätzung (Feld stufe) bleibt im BaseCamp wie bisher frei anklickbar und wird hier nicht verändert.
 *
 * Zwei Aspekte versöhnen (Mentor Portal, Aspektarbeit): zwei Aspekte, die gegeneinander ziehen (zum Beispiel der Fleißige und der Spielerische),
 * kommen mit Alma ins Gespräch: beide Stimmen, die Gegenüberstellung, das Gemeinsame, eine Vereinbarung und ein Satz für beide.
 * Am Ende stehen sie bei beiden Aspekten unter „Gespräche mit Aspekten“ (mxbo_v). Alle Gespräche: user_meta mxsc_c.
 *
 * Gesprächszeit und Kosten zählen wie beim Deep Dive (Bereich durchlauf).
 */
defined( 'ABSPATH' ) || exit;

function mxsc_ok() {
	return is_user_logged_in() && function_exists( 'mxdk_ok' ) && mxdk_ok() && function_exists( 'mxw_claude' ) && function_exists( 'mxbn_profile' ) && function_exists( 'mxbn_rad' );
}
function mxsc_max_u( $art ) { return 'vers' === $art ? 26 : 60; } // seit 1.1029.0 ist der Stufen-Check eine gründliche Stufen-Arbeit, die über mehrere Sitzungen gehen darf // Antworten der Person je Gespräch
function mxsc_tag_max() { return array( 's' => 10, 'k' => 90 ); } // neue Gespräche und KI-Aufrufe je Tag (Admins frei)
function mxsc_sperr_tage() { return 7; }
function mxsc_stufen_name( $i ) { $s = function_exists( 'mxbn_stufen' ) ? mxbn_stufen() : array(); return (string) ( $s[ (int) $i ] ?? '' ); }

// ---- Stand eines Aspekts ----------------------------------------------------------------------------------------
function mxsc_ober( $uid, $name ) { return function_exists( 'mxbn_ober' ) ? mxbn_ober( (string) $name, mxbn_map( $uid ) ) : (string) $name; }
function mxsc_rad_zeile( $uid, $ob ) { foreach ( (array) ( mxbn_rad( $uid )['l'] ?? array() ) as $x ) { if ( (string) ( $x['name'] ?? '' ) === $ob ) { return $x; } } return array( 'sg' => 0, 'se' => 0 ); }
function mxsc_versatz( $uid ) { return function_exists( 'mxbn_versatz' ) ? (int) mxbn_versatz( $uid ) : 0; }
// Wann die nächste Prüfung wieder geht (0 = jetzt)
function mxsc_sperre_bis( $x, $ziel ) {
	$v = is_array( $x['sgv'] ?? null ) ? $x['sgv'] : array(); if ( $ziel < 3 || (int) ( $v['z'] ?? 0 ) !== (int) $ziel ) { return 0; }
	$bis = (int) ( $v['ts'] ?? 0 ) + mxsc_sperr_tage() * DAY_IN_SECONDS; return $bis > time() ? $bis : 0;
}
function mxsc_stand( $uid, $name ) {
	$ob = mxsc_ober( $uid, $name ); $p = mxbn_profile( $uid ); $x = is_array( $p[ $ob ] ?? null ) ? $p[ $ob ] : array(); $r = mxsc_rad_zeile( $uid, $ob );
	$sg = (int) ( $r['sg'] ?? 0 ); $ziel = $sg < 4 ? $sg + 1 : 0; if ( 1 === $sg && function_exists( 'mxbn_sit_zahl' ) && mxbn_sit_zahl( $x, 'e' )['n'] < mxbn_sit_min() ) { $ziel = 1; } // steht er schon auf „erkannt“, fehlen aber die Situationen: erst die Erkannt-Seite erarbeiten (seit 1.1030.1)
	$sp = $ziel ? mxsc_sperre_bis( $x, $ziel ) : 0; $v = mxsc_versatz( $uid );
	$h = array(); foreach ( array_reverse( array_slice( (array) ( $x['sgh'] ?? array() ), -5 ) ) as $e ) { if ( is_array( $e ) ) { $h[] = array( 'd' => wp_date( 'j.n.Y', (int) ( $e['ts'] ?? 0 ) + $v ), 'z' => mxsc_stufen_name( (int) ( $e['z'] ?? 0 ) ), 'e' => 'ja' === ( $e['e'] ?? '' ) ? 'ja' : 'nein', 'f' => (string) ( $e['f'] ?? '' ), 'n' => (string) ( $e['n'] ?? '' ), 'q' => (string) ( $e['q'] ?? '' ) ); } }
	$of = ''; if ( $ziel ) { foreach ( array_reverse( mxsc_laden( $uid ) ) as $c ) { if ( is_array( $c ) && 'check' === ( $c['art'] ?? '' ) && ( $c['name'] ?? '' ) === $ob && (int) ( $c['ziel'] ?? 0 ) === $ziel && empty( $c['fertig'] ) && mxsc_nu( $c ) < mxsc_max_u( 'check' ) && ! empty( $c['msgs'] ) ) { $of = (string) $c['id']; break; } } }
	$fe = $ziel && function_exists( 'mxbn_gruppe_fehlt' ) ? mxbn_gruppe_fehlt( $x, $ziel, array( 'frei' => mxbn_frei_grenze( $uid, $ob ) ) ) : array();
	return array( 'sg' => $sg, 'se' => (int) ( $r['se'] ?? 0 ), 'offen' => $of, 'fehlt' => $fe, 'sgt' => ! empty( $x['sgt'] ) ? wp_date( 'j.n.Y', (int) $x['sgt'] + $v ) : '', 'sgq' => (string) ( $x['sgq'] ?? '' ), 'ziel' => $ziel, 'zn' => $ziel ? mxsc_stufen_name( $ziel ) : '', 'sperre' => $sp ? wp_date( 'j.n.Y', $sp + $v ) : '', 'h' => $h );
}
// Geprüfte Stufe heben (nie senken). $z = Index der Stufe. Rückgabe: true, wenn sie gestiegen ist
function mxsc_setze( $uid, $name, $z, $quelle = 'Stufen-Check' ) {
	$ob = mxsc_ober( $uid, $name ); if ( '' === $ob || 'Beobachter' === $ob ) { return false; }
	$z = max( 0, min( 4, (int) $z ) ); $alt = (int) ( mxsc_rad_zeile( $uid, $ob )['sg'] ?? 0 );
	$p = mxbn_profile( $uid ); $x = is_array( $p[ $ob ] ?? null ) ? $p[ $ob ] : array();
	if ( $z < $alt || $z <= (int) ( $x['sg'] ?? 0 ) ) { return false; } // gleiche Stufe nur, wenn sie bisher nicht mit Alma bestätigt war (erkannt nachgeholt)
	$x['sg'] = $z; $x['sgt'] = time(); $x['sgq'] = (string) $quelle; unset( $x['sgv'] );
	$p[ $ob ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) ); return true;
}
// Ein Eintrag im Verlauf der Prüfungen; bei „noch nicht“ für geführt und frei die Wartezeit merken
function mxsc_verlauf( $uid, $name, $z, $ja, $fehlt, $naechster, $quelle = 'Stufen-Check' ) {
	$ob = mxsc_ober( $uid, $name ); $p = mxbn_profile( $uid ); $x = is_array( $p[ $ob ] ?? null ) ? $p[ $ob ] : array();
	$h = (array) ( $x['sgh'] ?? array() ); $h[] = array( 'ts' => time(), 'z' => (int) $z, 'e' => $ja ? 'ja' : 'nein', 'f' => mb_substr( (string) $fehlt, 0, 300 ), 'n' => mb_substr( (string) $naechster, 0, 300 ), 'q' => (string) $quelle ); $x['sgh'] = array_slice( $h, -10 );
	if ( ! $ja && (int) $z >= 3 ) { $x['sgv'] = array( 'z' => (int) $z, 'ts' => time() ); }
	$p[ $ob ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) );
}
// Deep Dive 2 (Die zwei Seiten): Alma bestätigt dort höchstens „versöhnt“
function mxsc_aus_zwei_seiten( $uid, $name, $wort ) {
	$i = array_search( mb_strtolower( trim( (string) $wort ) ), function_exists( 'mxbn_stufen' ) ? mxbn_stufen() : array(), true ); if ( false === $i ) { return false; }
	return mxsc_setze( $uid, $name, min( 2, (int) $i ), 'Deep Dive: Die zwei Seiten' );
}

// ---- Zahlen für Alma (nur Zahlen und ausgefüllt/leer, nie Inhalte aus Einträgen) -----------------------------------
function mxsc_zahlen( $uid, $ob ) {
	$map = mxbn_map( $uid ); $jetzt = time(); $ab = $jetzt - 30 * DAY_IN_SECONDS;
	$z = array( 'n' => 0, 'n30' => 0, 'bew30' => 0, 'int30' => 0, 'tn' => 0, 't30' => 0, 'st30' => 0, 'stark' => null, 'gesp' => 0, 'vb' => 0, 'np' => array() );
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) || 'a' !== ( $x['k'] ?? '' ) || mxbn_ober( $x['w'] ?? '', $map ) !== $ob ) { continue; }
		$z['n']++; if ( (int) ( $x['ts'] ?? 0 ) >= $ab ) { $z['n30']++; if ( 'davor' === ( $x['bl'] ?? '' ) ) { $z['bew30']++; } if ( function_exists( 'mxha_ist_int' ) && mxha_ist_int( $x['w'] ?? '' ) ) { $z['int30']++; } }
	}
	if ( function_exists( 'mxbo_t_alle' ) ) {
		$s30 = array();
		foreach ( (array) mxbo_t_alle() as $t ) {
			if ( mxbn_ober( $t['t']['asp'] ?? '', $map ) !== $ob ) { continue; } $z['tn']++; $ts = strtotime( (string) $t['d'] . ' 12:00:00' ); $st = (int) ( $t['t']['st'] ?? 0 );
			if ( $ts >= $ab ) { $z['t30']++; if ( $st > 0 ) { $s30[] = $st; } }
			if ( $st >= 4 && ( null === $z['stark'] || $ts > $z['stark'] ) ) { $z['stark'] = $ts; }
		}
		$z['st30'] = $s30 ? round( array_sum( $s30 ) / count( $s30 ), 1 ) : 0;
	}
	foreach ( (array) get_user_meta( $uid, 'mxbo_v', true ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $ob ) { $z['gesp']++; if ( '' !== trim( (string) ( $x['ang'] ?? '' ) ) ) { $z['vb']++; } } }
	if ( function_exists( 'mxnp_laden' ) ) {
		foreach ( mxnp_laden( $uid ) as $e ) {
			if ( ! is_array( $e ) || mxbn_ober( (string) ( $e['asp'] ?? '' ), $map ) !== $ob ) { continue; }
			$ja = 0; $teils = 0; $nein = 0; $b = ''; foreach ( (array) ( $e['erg'] ?? array() ) as $r ) { $v = (string) ( $r['v'] ?? '' ); if ( 'ja' === $v ) { $ja++; } elseif ( 'teils' === $v ) { $teils++; } elseif ( 'nein' === $v ) { $nein++; } if ( 'n' === ( $r['t'] ?? '' ) && '' !== (string) ( $r['b'] ?? '' ) ) { $b = (string) $r['b']; } }
			$z['np'][] = array( 'sv' => (string) ( $e['sv'] ?? '' ), 'sn' => (string) ( $e['sn'] ?? '' ), 'b' => $b, 'ja' => $ja, 'teils' => $teils, 'nein' => $nein );
		}
	}
	$z['tage_stark'] = null === $z['stark'] ? null : (int) floor( ( $jetzt - $z['stark'] ) / DAY_IN_SECONDS );
	return $z;
}
function mxsc_zahlen_text( $z ) {
	$o = '- Mal am Steuer: ' . $z['n'] . ' insgesamt, ' . $z['n30'] . ' in den letzten 30 Tagen (davon ' . $z['bew30'] . ' bewusst gewählt, ' . $z['int30'] . ' als integrierte Seite)' . "\n";
	$o .= '- Trigger mit ihm: ' . $z['tn'] . ' insgesamt, ' . $z['t30'] . ' in den letzten 30 Tagen' . ( $z['st30'] ? ' (Stärke im Schnitt ' . $z['st30'] . ' von 5)' : '' ) . "\n";
	$o .= '- Letzter starker Trigger (Stärke 4 oder 5): ' . ( null === $z['tage_stark'] ? 'keiner eingetragen' : 'vor ' . $z['tage_stark'] . ' Tagen' ) . "\n";
	$o .= '- Gespräche mit ihm: ' . $z['gesp'] . ', davon mit Vereinbarung: ' . $z['vb'] . "\n";
	foreach ( array_slice( $z['np'], -3 ) as $e ) { $o .= '- Nachprüfung eines Deep Dive: Belastung vorher ' . ( $e['sv'] ?: '?' ) . ', danach ' . ( $e['sn'] ?: '?' ) . ( '' !== $e['b'] ? ', zuletzt ' . $e['b'] : '' ) . ' (von 10); Vereinbarung gehalten: ' . $e['ja'] . '× ja, ' . $e['teils'] . '× teilweise, ' . $e['nein'] . '× nein' . "\n"; }
	return $o;
}
// Feste Grenzen, die Alma nicht überstimmen kann. Rückgabe: '' oder der Grund, warum die Stufe heute noch nicht gehen kann
function mxsc_sperrgrund( $ziel, $z ) {
	if ( 4 === (int) $ziel && null !== $z['tage_stark'] && $z['tage_stark'] < 28 ) { return 'Der letzte starke Trigger mit ihm (Stärke 4 oder 5) ist erst ' . $z['tage_stark'] . ' Tage her. Für „frei“ braucht es mindestens vier ruhige Wochen ohne starken Trigger mit ihm.'; }
	return '';
}

// ---- Gespräche speichern --------------------------------------------------------------------------------------
function mxsc_laden( $uid ) { $a = get_user_meta( $uid, 'mxsc_c', true ); return is_array( $a ) ? $a : array(); }
function mxsc_sichern( $uid, $a ) { uasort( $a, function ( $p, $q ) { return (int) ( $p['ts'] ?? 0 ) - (int) ( $q['ts'] ?? 0 ); } ); update_user_meta( $uid, 'mxsc_c', array_slice( $a, -60, null, true ) ); }
function mxsc_nu( $c ) { $n = 0; foreach ( (array) ( $c['msgs'] ?? array() ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { $n++; } } return $n; }
function mxsc_tag( $uid, $start, $zaehlen ) {
	if ( current_user_can( 'manage_options' ) ) { return ''; }
	$d = wp_date( 'Y-m-d' ); $t = get_user_meta( $uid, 'mxsc_tag', true ); $t = is_array( $t ) && ( $t['d'] ?? '' ) === $d ? $t : array( 'd' => $d, 's' => 0, 'k' => 0 ); $mx = mxsc_tag_max();
	if ( ! $zaehlen ) { if ( $start && $t['s'] >= $mx['s'] ) { return 'Für heute sind genug Gespräche dieser Art begonnen. Morgen geht es weiter.'; } if ( $t['k'] >= $mx['k'] ) { return 'Für heute ist das Gesprächs-Kontingent hier erreicht. Morgen geht es weiter.'; } return ''; }
	$t['k']++; if ( $start ) { $t['s']++; } update_user_meta( $uid, 'mxsc_tag', $t ); return '';
}
// Was die Oberfläche bekommt
function mxsc_pub( $c ) {
	$m = array(); foreach ( (array) ( $c['msgs'] ?? array() ) as $x ) { $m[] = array( 'r' => (string) $x['r'], 't' => (string) $x['t'] ); }
	return array( 'id' => (string) $c['id'], 'art' => (string) $c['art'], 'name' => (string) ( $c['name'] ?? '' ), 'a' => (string) ( $c['a'] ?? '' ), 'b' => (string) ( $c['b'] ?? '' ), 'ziel' => (int) ( $c['ziel'] ?? 0 ), 'zn' => mxsc_stufen_name( (int) ( $c['ziel'] ?? 0 ) ),
		'msgs' => $m, 'vs' => array_values( (array) ( $c['vs'] ?? array() ) ), 'ph' => (string) ( $c['ph'] ?? '' ), 'fertig' => empty( $c['fertig'] ) ? 0 : 1, 'erg' => (string) ( $c['erg'] ?? '' ), 'fehlt' => (string) ( $c['fehlt'] ?? '' ), 'naechster' => (string) ( $c['naechster'] ?? '' ),
		'vor' => mxsc_vor_pub( $c ), 'nu' => mxsc_nu( $c ), 'max' => mxsc_max_u( (string) $c['art'] ), 'd' => (object) (array) ( $c['daten'] ?? array() ), 'datum' => wp_date( 'j.n.Y', (int) ( $c['ts'] ?? 0 ) ) );
}
// Vorschläge von Alma, die die Person erst bestätigt (Formularfelder und Situationen), mit Beschriftung für die Oberfläche
function mxsc_vor_pub( $c ) {
	$o = array(); $fe = function_exists( 'mxbn_felder' ) ? mxbn_felder() : array(); $ar = function_exists( 'mxbn_sit_arten' ) ? mxbn_sit_arten() : array();
	foreach ( (array) ( $c['vor'] ?? array() ) as $v ) {
		if ( 'feld' === ( $v['typ'] ?? '' ) ) { $o[] = array( 'id' => (string) $v['id'], 'typ' => 'feld', 'l' => (string) ( $fe[ $v['k'] ] ?? $v['k'] ), 'f' => array( array( 't', (string) ( $fe[ $v['k'] ] ?? $v['k'] ), (string) $v['t'] ) ) ); }
		elseif ( 'sit' === ( $v['typ'] ?? '' ) && isset( $ar[ $v['k'] ] ) ) { $f = array(); foreach ( $ar[ $v['k'] ]['f'] as $k => $l ) { $f[] = array( $k, $l, (string) ( $v['d'][ $k ] ?? '' ) ); } $o[] = array( 'id' => (string) $v['id'], 'typ' => 'sit', 'l' => 'Situation festhalten', 'f' => $f ); }
	}
	return $o;
}
function mxsc_vers_liste( $uid ) {
	$o = array(); foreach ( array_reverse( mxsc_laden( $uid ) ) as $c ) { if ( is_array( $c ) && 'vers' === ( $c['art'] ?? '' ) && ( mxsc_nu( $c ) > 0 || ! empty( $c['fertig'] ) ) ) { $o[] = array( 'id' => (string) $c['id'], 'a' => (string) $c['a'], 'b' => (string) $c['b'], 'datum' => wp_date( 'j.n.Y', (int) ( $c['ts'] ?? 0 ) ), 'fertig' => empty( $c['fertig'] ) ? 0 : 1, 'satz' => (string) ( $c['daten']['satz'] ?? '' ) ); } if ( count( $o ) >= 20 ) { break; } }
	return $o;
}

// ---- Felder, die Alma festhalten darf -------------------------------------------------------------------------------
function mxsc_felder( $art ) {
	if ( 'vers' === $art ) {
		return array( 'situation' => 300, 'spannung_vor' => 2, 'a_will' => 400, 'a_angst' => 300, 'b_will' => 400, 'b_angst' => 300, 'satz_a' => 200, 'satz_b' => 200, 'merk' => 500, 'gemeinsam' => 400, 'vereinbarung' => 500, 'satz' => 300, 'spannung_nach' => 2, 'mitnehmen' => 400 );
	}
	$o = array(); foreach ( function_exists( 'mxbn_felder' ) ? array_keys( mxbn_felder() ) : array() as $k ) { $o[ $k ] = 400; } return $o;
}
function mxsc_phasen( $art ) { return 'vers' === $art ? array( 'ankommen', 'stimmen', 'gegenueber', 'gemeinsam', 'vereinbarung', 'abschluss' ) : array( 'erarbeiten', 'gegenueber', 'pruefen', 'ergebnis' ); }

// ---- Anweisungen an Alma --------------------------------------------------------------------------------------------
function mxsc_regeln() {
	return "Regeln: Deutsch, per Du, warm, klar und konkret, in deiner ruhigen Stimme. Jede Antwort höchstens etwa 70 Wörter. Immer nur EINE Frage auf einmal, nie ein Fragebogen. Gehe auf das ein, was sie schreibt, und frage nichts doppelt. Erfinde nichts über ihr Leben. Keine Diagnosen, keine Warnhinweise. Zeigt sich eine akute Krise (zum Beispiel Gedanken, sich das Leben zu nehmen), beende das Gespräch freundlich und ermutige sie dringend, sofort mit einem Menschen zu sprechen oder den Notruf zu wählen.\n"
		. "Du ziehst nie Persönliches aus früheren Einträgen oder Namen anderer Menschen ins Gespräch. Du kennst nur ihre Zahlen (siehe unten) und das, was sie dir hier schreibt.\n"
		. ( function_exists( 'mxdk_pegel_regel' ) ? mxdk_pegel_regel() : '' );
}
function mxsc_stufen_kriterien() {
	$m = function_exists( 'mxbn_sit_min' ) ? mxbn_sit_min() : 6;
	return "DIE STUFEN UND WAS IHR GEMEINSAM ERARBEITET (jede Stufe baut auf der vorigen auf, das ist die Hauptarbeit, keine Nebenbei-Arbeit):\n"
		. "- fremd: Er steuert sie, ohne dass sie es merkt.\n"
		. "- erkannt: Sie erkennt ihn wirklich. Geht mindestens " . $m . " VERSCHIEDENE echte Situationen durch, eine nach der anderen, möglichst aus verschiedenen Lebensbereichen, mit verschiedenen Menschen und verschiedenen Gefühlen. Zu JEDER Situation: Was war los, was hat ihn ausgelöst? Was ging ihr durch den Kopf (seine Stimme, seine Sätze)? Welche Gefühle waren da (benenne sie genau, frag nach dem Gefühl unter dem ersten Gefühl)? Was hat sie im Körper gespürt? Was hat sie getan oder gesagt? Wenn eine Situation rund ist, schlage sie in situation zum Festhalten vor. Nach mehreren Situationen sucht ihr gemeinsam das Muster: Woran erkennt sie ihn (zeigt), wie klingt er, welche Haltung hat er (stimme)?\n"
		. "- versöhnt: Sie kennt seine zwei Seiten und nimmt beide an. Geht an ihren Situationen in die Tiefe: Welche Angst steckt dahinter? Frag behutsam weiter („Und wenn das passiert, was wäre dann?“), bis die Angst darunter sichtbar wird, oft bis zur Urangst der Trennung (angst). Wofür dient er ihr, welchen Vorteil hat ihr Ego davon (will)? Was kostet er sie (kostet)? Was ist sein Gegenpol, seine Stärke (pol), und wofür dient diese Stärke (poldient)? Dann die GEGENÜBERSTELLUNG (siehe unten) und ein Satz, der beide Seiten hält (satz). Versöhnt ist erst erreicht, wenn sie keine der beiden Seiten mehr loswerden, bekämpfen, verurteilen oder sich für sie schämen will.\n"
		. "- geführt: Sie entscheidet frei, wann er ans Steuer darf. Erarbeitet sein Frühsignal (signal), was er von ihr braucht (braucht), ihre freie Entscheidung für das nächste Mal (wahl) und seinen Rat aus seiner Stärke (rat). Dann übt sie im Alltag: Mindestens " . $m . " echte Situationen, verteilt über mindestens 7 Tage, in denen sie ihn kommen sah und frei gewählt hat. Gehe jede einzeln durch (Was war los? Woran hast du ihn kommen sehen? Wie hast du gewählt, und was ist dann passiert?) und schlage sie in situation vor. Gute Vorsätze reichen nicht. Fasse am Ende zusammen, wo sie schon frei gewählt hat (gewaehlt).\n"
		. "- frei: Sie hat die Angst hinter ihm durchschaut. Geht mindestens " . $m . " alte Auslöser durch, die sie früher stark getriggert haben: Wie ist es heute damit? Was ist anders, und woher weiß sie das? Schlage jede in situation vor. Halte fest, was heute anders ist (anders) und was sie früher getriggert hat und heute ruhig lässt (ruhig). Seit mindestens vier Wochen gab es keinen starken Trigger mit ihm (Stärke 4 oder 5, siehe Zahlen).\n";
}
function mxsc_gegenueber_text() {
	return "DIE GEGENÜBERSTELLUNG (zwei gelebte Wahrheiten nebeneinanderstellen, bis der innere Widerspruch spürbar wird): Formuliere aus ihren eigenen Worten zwei kurze Ich-Sätze und lass sie bestätigen oder ändern: Satz A aus der Sicht der einen Seite („Ich brauche …, weil …“) und Satz B aus der Sicht der anderen Seite („Ich will …, und das ist mir wichtig“). Dann die Schleife, in kleinen Schritten, jeder Schritt eine eigene Nachricht: „Sag dir innerlich Satz A und spür kurz nach, wo im Körper und im Gefühl.“ Dann ebenso Satz B. Dann wieder A, dann wieder B. Zwei bis drei Durchgänge genügen. Frage nach jedem Wechsel nur: „Was merkst du, wenn du von A zu B gehst?“ Gib keine Deutung vor und werte nicht. Meist taucht ein Zug, eine Spannung oder eine Erkenntnis auf („Beides ist wahr“). Wird es ihr zu viel, brich die Schleife ruhig ab.\n";
}
function mxsc_format( $art ) {
	$f = implode( ', ', array_keys( mxsc_felder( $art ) ) ); $ph = implode( '|', mxsc_phasen( $art ) );
	$ex = 'vers' === $art ? '"bereit": false' : '"situation": {}, "ergebnis": "", "naechster": ""';
	return "Antwortformat: Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach: {\"antwort\": \"dein Text an sie\", \"vorschlaege\": [\"bis zu 4 kurze Antworten in Ich-Form, die sie antippen kann, oder leer\"], \"daten\": {\"feld\": \"Wert\"}, \"phase\": \"" . $ph . "\", " . $ex . "}\n"
		. "In daten stehen NUR Angaben, die sie in diesem Gespräch neu gemacht oder bestätigt hat, in ihren Worten, kurz. Erlaubte Felder: " . $f . ".\n"
		. ( 'vers' === $art ? '' : mxsc_format_sit() );
}
function mxsc_format_sit() {
	$o = "Formularfelder in daten sind VORSCHLÄGE: Die Person sieht sie unter deiner Antwort und bestätigt oder ändert sie selbst. Schlage ein Feld erst vor, wenn sie es in eigenen Worten gesagt hat, und nur für Felder, die laut Profil noch leer sind.\n"
		. "situation: Wenn eine Situation rund durchgesprochen ist, schlage sie zum Festhalten vor, in ihren Worten, sonst {}. Die Person bestätigt oder ändert sie selbst. Schlüssel je Zielstufe: ";
	foreach ( function_exists( 'mxbn_sit_arten' ) ? mxbn_sit_arten() : array() as $a => $x ) { $o .= mxsc_stufen_name( (int) $x['n'] ) . ' = {' . implode( ', ', array_map( function ( $k, $l ) { return '"' . $k . '": ' . $l; }, array_keys( $x['f'] ), $x['f'] ) ) . '}; '; }
	return $o . "Bei versöhnt gibt es keine Situationen zum Festhalten.\n";
}
function mxsc_sys_check( $c, $uid ) {
	$fe = function_exists( 'mxbn_felder' ) ? mxbn_felder() : array(); $fl = ''; foreach ( $fe as $k => $l ) { $fl .= $k . ' = ' . $l . '; '; }
	$fix = "Du bist Alma, die einfühlsame, klare Begleitung in der „Stufen-Arbeit“ der Aspektarbeit (Matrixxer Academy). Jeder Aspekt geht einen Weg in fünf Stufen: fremd, erkannt, versöhnt, geführt, frei. Mit der Person erarbeitest du gründlich die nächste Stufe eines Aspekts. Das ist die Grundlage jeder spirituellen und persönlichen Entwicklung, darum nehmt ihr euch Zeit: Die Arbeit darf über mehrere Sitzungen gehen, alles bleibt gespeichert. Sie soll sich wirklich selbst erkennen und den Aspekt wirklich integrieren. Du schaust genau und ehrlich hin, fragst nach, wenn etwas vage bleibt, und lobst nichts herbei. Du bist eine Begleiterin, keine Prüferin.\n"
		. "Begriffe: Aspekte sind innere Anteile, der Beobachter steht über allen Aspekten. Jeder Aspekt ist polar wie eine Münze: Er tarnt eine Angst, und sein Gegenpol ist seine Stärke (seine integrierte Seite).\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'deepdive' ) : '' ) . "\n"
		. mxsc_stufen_kriterien() . "\n" . mxsc_gegenueber_text() . "\n"
		. "ABLAUF (Phasen erarbeiten, gegenueber, pruefen, ergebnis):\n"
		. "1. erarbeiten: Beim ersten Mal begrüße sie in einem Satz und sage, welche Stufe ihr erarbeitet, was sie heißt und dass ihr euch Zeit nehmt. Kommt sie zurück, knüpfe kurz an den Stand an (siehe Stand unten). Dann arbeitet ihr Schritt für Schritt nach den Vorgaben der Zielstufe, immer nur eine Frage. Halte Formularfelder in daten und fertige Situationen in situation als Vorschläge fest.\n"
		. "2. gegenueber: Bei versöhnt, wenn sie eine Seite noch ablehnt: Frage zuerst, ob sie die Gegenüberstellung jetzt machen möchte, und führe sie dann durch.\n"
		. "3. pruefen: Erst wenn laut Stand alles beisammen ist (alle Felder der Stufe und genug Situationen), prüfst du ehrlich, ob ihre Antworten die Stufe wirklich zeigen. Frag nach, wo es dünn wirkt.\n"
		. "4. ergebnis: Zeigen ihre Antworten die Stufe wirklich und ist laut Stand alles beisammen, setze ergebnis auf \"bestanden\", würdige ihren Weg in zwei Sätzen und sage in naechster in einem Satz, was auf der nächsten Stufe wartet. Stelle danach keine Frage mehr. Sonst lass ergebnis leer und arbeitet weiter. Ist für heute genug, sag ihr, dass sie jederzeit mit „Weiter mit Alma“ an derselben Stelle weitermachen kann.\n\n"
		. mxsc_regeln() . "\n" . mxsc_format( 'check' );
	$z = mxsc_zahlen( $uid, (string) $c['name'] ); $ziel = (int) $c['ziel']; $p = mxbn_profile( $uid ); $x = is_array( $p[ $c['name'] ] ?? null ) ? $p[ $c['name'] ] : array();
	$gr = array(); foreach ( function_exists( 'mxbn_stufen_gruppen' ) ? mxbn_stufen_gruppen() : array() as $g ) { if ( (int) $g['n'] <= $ziel ) { foreach ( $g['f'] as $k ) { $gr[] = $k . ' (' . ( $fe[ $k ] ?? $k ) . '): ' . ( '' !== trim( (string) ( $x[ $k ] ?? '' ) ) ? 'ausgefüllt' : 'leer' ) . ' [Stufe ' . mxsc_stufen_name( (int) $g['n'] ) . ']'; } } }
	$ar = function_exists( 'mxbn_sit_art_fuer' ) ? mxbn_sit_art_fuer( $ziel ) : ''; $stand = '';
	if ( '' !== $ar ) { $sz = mxbn_sit_zahl( $x, $ar ); $stand .= '- Festgehaltene Situationen dieser Stufe: ' . $sz['n'] . ' von mindestens ' . mxbn_sit_min() . ( 'g' === $ar ? ', verteilt über ' . $sz['tage'] . ' Tage (nötig: mindestens 7)' : '' ) . "\n"; }
	$offen = function_exists( 'mxbn_gruppe_fehlt' ) ? mxbn_gruppe_fehlt( $x, $ziel, array( 'frei' => mxbn_frei_grenze( $uid, (string) $c['name'] ) ) ) : array();
	$stand .= '- ' . ( $offen ? 'Noch offen für diese Stufe: ' . implode( '; ', $offen ) : 'Alles beisammen: Felder und Situationen dieser Stufe sind vollständig. Jetzt kannst du prüfen.' ) . "\n";
	$nv = count( (array) ( $c['vor'] ?? array() ) ); if ( $nv ) { $stand .= '- Vorschläge, die sie noch nicht bestätigt hat: ' . $nv . "\n"; }
	$var = 'Jetzt: ' . wp_date( 'l, j.n.Y H:i' ) . "\nAspekt: " . $c['name'] . ( function_exists( 'mxha_int_name' ) && '' !== mxha_int_name( $c['name'] ) ? ' (integrierte Seite: ' . mxha_int_name( $c['name'] ) . ')' : '' ) . "\nGeprüfte Stufe bisher: " . mxsc_stufen_name( $ziel - 1 ) . "\nZIELSTUFE DIESER PRÜFUNG: " . mxsc_stufen_name( $ziel ) . "\n"
		. "Ihre Zahlen zu diesem Aspekt:\n" . mxsc_zahlen_text( $z ) . "Ihr Profil zu diesem Aspekt (nur ausgefüllt oder leer, die Inhalte kennst du nicht):\n- " . implode( "\n- ", $gr ) . "\nSTAND DER STUFEN-ARBEIT:\n" . $stand;
	$sg = mxsc_sperrgrund( $ziel, $z ); if ( '' !== $sg ) { $var .= "WICHTIG, FESTE GRENZE: " . $sg . " Die Stufe kann deshalb heute noch nicht bestätigt werden. Sag ihr das freundlich, würdige, wo sie steht, und arbeitet trotzdem an den alten Auslösern weiter.\n"; }
	$nu = mxsc_nu( $c ); $var .= 'Antworten der Person bisher: ' . $nu . ' von höchstens ' . mxsc_max_u( 'check' ) . ".\n" . ( $nu >= mxsc_max_u( 'check' ) - 3 ? "Dieses Gespräch ist bald voll. Fasse den Stand zusammen und sag ihr, dass sie mit „Mit Alma erarbeiten“ eine neue Runde beginnen kann, alles Festgehaltene bleibt.\n" : '' ) . 'Aktuelle Phase: ' . ( $c['ph'] ?? 'erarbeiten' ) . "\nIn diesem Gespräch festgehalten: " . wp_json_encode( (object) (array) ( $c['daten'] ?? array() ), JSON_UNESCAPED_UNICODE );
	if ( ! empty( $c['hint'] ) ) { $var .= "\nWICHTIG: " . $c['hint']; }
	return array( $fix, $var );
}
function mxsc_sys_vers( $c, $uid ) {
	$fix = "Du bist Alma, die einfühlsame, klare Begleitung in der Übung „Zwei Aspekte versöhnen“ der Aspektarbeit (Matrixxer Academy). Zwei Aspekte der Person ziehen gegeneinander (zum Beispiel will der eine leisten und der andere spielen). Beide sind innere Anteile, beide haben ihre Angst und ihre Stärke, keiner ist ein Feind. Das Ziel: Beide kommen zu Wort, die Person spürt den inneren Widerspruch, erkennt, was beide eigentlich für sie wollen, und gibt beiden aus dem Beobachter heraus ihren Platz. Alles wird laufend gespeichert, sie muss nichts tun.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'deepdive' ) : '' ) . "\n" . mxsc_gegenueber_text() . "\n"
		. "ABLAUF in dieser festen Reihenfolge (Phasen ankommen, stimmen, gegenueber, gemeinsam, vereinbarung, abschluss), innerhalb einer Phase klingt es wie ein Gespräch:\n"
		. "1. ankommen: In welcher Situation ziehen die beiden gegeneinander (situation, kurz)? Wie stark ist die innere Spannung gerade, 0 bis 10 (spannung_vor)? Bitte sie, einen Schritt zurückzutreten: Sie ist der Beobachter und sieht beide.\n"
		. "2. stimmen: Erst spricht Aspekt A in der Ich-Form, sie antwortet AUS IHM HERAUS: Was willst du für sie (a_will)? Wovor hast du Angst (a_angst)? Dann ebenso Aspekt B (b_will, b_angst). Jede Frage einzeln, frag einmal nach, wenn es oberflächlich bleibt.\n"
		. "3. gegenueber: Die Gegenüberstellung mit Satz A aus der Sicht von Aspekt A (satz_a) und Satz B aus der Sicht von Aspekt B (satz_b), in ihren Worten. Halte am Ende in merk fest, was sie zwischen den beiden Sätzen bemerkt.\n"
		. "4. gemeinsam: Was wollen beide eigentlich für sie, was schützen beide? Oft steht hinter beiden dieselbe tiefere Angst oder dasselbe Bedürfnis. Frage, behaupte nicht (gemeinsam).\n"
		. "5. vereinbarung: Aus dem Beobachter heraus gibt sie beiden ihren Platz: Wann darf A, wann darf B, und woran merkt sie, wer gerade dran ist? Konkret und machbar, 2 bis 3 Vorschläge aus dem Gehörten (vereinbarung). Dann ein kurzer Satz in Ich-Form, der beide hält (satz, 2 bis 3 Vorschläge).\n"
		. "6. abschluss: Wie stark ist die Spannung jetzt, 0 bis 10 (spannung_nach)? Was nimmt sie mit (mitnehmen)? Fasse in zwei bis drei Sätzen zusammen und sage ihr, dass die Versöhnung bei beiden Aspekten unter den Gesprächen mit Aspekten steht. Beende mit einem kurzen körperlichen Ausklang (drei Mal langsam durch die Nase einatmen, beim Ausatmen Schultern, Kiefer und Bauch sinken lassen) und frage, ob es sich rund anfühlt. Setze bereit erst auf true, wenn sie es bestätigt.\n\n"
		. mxsc_regeln() . "\n" . mxsc_format( 'vers' );
	$nu = mxsc_nu( $c );
	$var = 'Jetzt: ' . wp_date( 'l, j.n.Y H:i' ) . "\nAspekt A: " . $c['a'] . "\nAspekt B: " . $c['b'] . "\nAntworten der Person bisher: " . $nu . ' von höchstens ' . mxsc_max_u( 'vers' ) . ".\n" . ( $nu >= mxsc_max_u( 'vers' ) - 4 ? "Führe jetzt zügig und sanft zum Abschluss.\n" : '' ) . 'Aktuelle Phase: ' . ( $c['ph'] ?? 'ankommen' ) . "\nIn diesem Gespräch festgehalten: " . wp_json_encode( (object) (array) ( $c['daten'] ?? array() ), JSON_UNESCAPED_UNICODE );
	return array( $fix, $var );
}
function mxsc_parse( $t ) {
	if ( function_exists( 'mxdk_parse' ) ) { return mxdk_parse( $t ); }
	$t = trim( (string) $t ); $a = strpos( $t, '{' ); $b = strrpos( $t, '}' ); if ( false !== $a && $b > $a ) { $j = json_decode( substr( $t, $a, $b - $a + 1 ), true ); if ( is_array( $j ) ) { return $j; } }
	return array( 'antwort' => $t );
}

// ---- Eine Runde -----------------------------------------------------------------------------------------------------
function mxsc_runde( $uid, $c, $text ) {
	$art = (string) $c['art']; $start = '' === $text && empty( $c['msgs'] );
	if ( '' !== $text && ! empty( $c['fertig'] ) ) { return array( false, 'Dieses Gespräch ist abgeschlossen.' ); }
	if ( '' !== $text && mxsc_nu( $c ) >= mxsc_max_u( $art ) ) { return array( false, 'Dieses Gespräch hat seine Höchstlänge erreicht. Alles bis hierher ist gespeichert.' ); }
	$lim = mxsc_tag( $uid, $start, false ); if ( '' !== $lim ) { return array( false, $lim ); }
	$msgs = (array) ( $c['msgs'] ?? array() ); if ( '' !== $text ) { $msgs[] = array( 'r' => 'u', 't' => $text ); }
	$los = 'vers' === $art ? 'Ich möchte den ' . $c['a'] . ' und den ' . $c['b'] . ' miteinander versöhnen.' : 'Ich möchte mit dem ' . $c['name'] . ' gründlich die Stufe „' . mxsc_stufen_name( (int) $c['ziel'] ) . '“ erarbeiten.';
	$api = array( array( 'role' => 'user', 'content' => $los ) );
	$fen = array_slice( $msgs, -24 ); while ( $fen && 'u' === $fen[0]['r'] && count( $fen ) < count( $msgs ) ) { array_shift( $fen ); } // das Fenster beginnt mit Almas Antwort, damit sich Person und Alma abwechseln
	foreach ( $fen as $m ) { $api[] = array( 'role' => 'u' === $m['r'] ? 'user' : 'assistant', 'content' => 'u' === $m['r'] ? (string) $m['t'] : wp_json_encode( array( 'antwort' => (string) $m['t'], 'phase' => (string) ( $m['p'] ?? '' ) ), JSON_UNESCAPED_UNICODE ) ); }
	$sys = 'vers' === $art ? mxsc_sys_vers( $c, $uid ) : mxsc_sys_check( $c, $uid );
	list( $ok, $out ) = mxw_claude( $sys, $api, 1400, 'durchlauf' ); mxsc_tag( $uid, $start, true );
	if ( ! $ok ) { return array( false, (string) $out ); }
	$j = mxsc_parse( $out ); $antwort = trim( (string) ( $j['antwort'] ?? '' ) ); if ( '' === $antwort ) { return array( false, 'Alma hat gerade nicht geantwortet. Bitte versuche es noch einmal.' ); }
	$fe = mxsc_felder( $art ); $d = (array) ( $c['daten'] ?? array() ); $neu = array();
	foreach ( (array) ( $j['daten'] ?? array() ) as $k => $v ) { if ( ! isset( $fe[ $k ] ) || ! is_scalar( $v ) ) { continue; } $v = mb_substr( trim( sanitize_textarea_field( (string) $v ) ), 0, $fe[ $k ] ); if ( '' !== $v ) { $d[ $k ] = $v; $neu[ $k ] = $v; } }
	$vs = array(); foreach ( (array) ( $j['vorschlaege'] ?? array() ) as $v ) { if ( is_string( $v ) && '' !== trim( $v ) ) { $vs[] = mb_substr( trim( sanitize_text_field( $v ) ), 0, 160 ); } }
	$ph = (string) ( $j['phase'] ?? '' ); $alle = mxsc_phasen( $art ); $ci = (int) array_search( (string) ( $c['ph'] ?? $alle[0] ), $alle, true ); $ni = array_search( $ph, $alle, true );
	if ( false !== $ni ) { $ni = (int) $ni; if ( 'vers' === $art && $ni > $ci + 1 ) { $ni = $ci + 1; } if ( 'vers' === $art && $ni < $ci ) { $ni = $ci; } $c['ph'] = $alle[ $ni ]; }
	$c['hint'] = '';
	if ( 'check' === $art ) {
		// Seit 1.1029.0: Felder und Situationen sind Vorschläge, die Person bestätigt oder ändert sie selbst (nie überschreiben, was schon im Profil steht)
		$pr = mxbn_profile( $uid ); $row = is_array( $pr[ $c['name'] ] ?? null ) ? $pr[ $c['name'] ] : array(); $vor = (array) ( $c['vor'] ?? array() );
		foreach ( $neu as $k => $v ) { if ( ! isset( mxbn_felder()[ $k ] ) || '' !== trim( (string) ( $row[ $k ] ?? '' ) ) ) { continue; } $vor = array_values( array_filter( $vor, function ( $q ) use ( $k ) { return ! ( 'feld' === $q['typ'] && $q['k'] === $k ); } ) ); $vor[] = array( 'id' => substr( md5( microtime() . $k ), 0, 8 ), 'typ' => 'feld', 'k' => $k, 't' => mb_substr( $v, 0, 400 ) ); }
		$sa = mxbn_sit_art_fuer( (int) $c['ziel'] ); $sj = is_array( $j['situation'] ?? null ) ? $j['situation'] : array();
		if ( '' !== $sa && '' !== trim( (string) ( $sj['s'] ?? '' ) ) ) { $dd = array(); foreach ( array_keys( mxbn_sit_arten()[ $sa ]['f'] ) as $k ) { $dd[ $k ] = mb_substr( trim( sanitize_textarea_field( (string) ( is_scalar( $sj[ $k ] ?? '' ) ? $sj[ $k ] : '' ) ) ), 0, 600 ); } $vor[] = array( 'id' => substr( md5( microtime() . 'sit' ), 0, 8 ), 'typ' => 'sit', 'k' => $sa, 'd' => $dd ); }
		$c['vor'] = array_slice( $vor, -8 );
		$e = (string) ( $j['ergebnis'] ?? '' ); $nu = mxsc_nu( array( 'msgs' => $msgs ) );
		if ( 'bestanden' === $e ) {
			$of = mxbn_gruppe_fehlt( $row, (int) $c['ziel'], array( 'frei' => mxbn_frei_grenze( $uid, (string) $c['name'] ) ) );
			if ( $nu < 6 ) { $of[] = 'mehr Austausch mit Alma (bisher ' . $nu . ' Antworten)'; }
			if ( ! empty( $c['vor'] ) ) { $of[] = 'die Vorschläge unter Almas Antworten bestätigen oder verwerfen'; }
			if ( $of ) { $of = array_map( function ( $q ) { return rtrim( (string) $q, '. ' ); }, $of );
				$c['hint'] = 'Die Stufe ist noch nicht bestätigt, es fehlt: ' . implode( '; ', $of ) . '. Arbeitet daran weiter, setze ergebnis erst, wenn laut Stand alles beisammen ist.';
				$antwort = 'Wir sind schon weit gekommen. Damit „' . mxsc_stufen_name( (int) $c['ziel'] ) . '“ wirklich gilt, fehlt noch: ' . implode( '; ', $of ) . '. Lass uns daran weiterarbeiten.';
			} else {
				$c['fehlt'] = ''; $c['naechster'] = mb_substr( trim( sanitize_text_field( (string) ( $j['naechster'] ?? '' ) ) ), 0, 300 );
				mxsc_setze( $uid, (string) $c['name'], (int) $c['ziel'], 'Stufen-Arbeit mit Alma' ); mxsc_verlauf( $uid, (string) $c['name'], (int) $c['ziel'], true, '', $c['naechster'], 'Stufen-Arbeit mit Alma' );
				$c['erg'] = 'ja'; $c['fertig'] = 1; $c['ph'] = 'ergebnis'; $vs = array(); $c['vor'] = array();
			}
		}
	} else {
		if ( 'abschluss' === ( $c['ph'] ?? '' ) && ! empty( $j['bereit'] ) && '' !== $text ) { $c['fertig'] = 1; $c['erg'] = 'fertig'; $vs = array(); }
	}
	$msgs[] = array( 'r' => 'a', 't' => mb_substr( $antwort, 0, 3000 ), 'p' => (string) ( $c['ph'] ?? '' ) );
	$c['msgs'] = $msgs; $c['daten'] = $d; $c['vs'] = array_slice( $vs, 0, 4 ); $c['upd'] = time();
	if ( 'vers' === $art && ! empty( $c['fertig'] ) && empty( $c['gesp'] ) ) { $c['gesp'] = mxsc_vers_ablegen( $uid, $c ); }
	return array( true, $c );
}
// Fertige Versöhnung: bei beiden Aspekten unter „Gespräche mit Aspekten“ (mxbo_v)
function mxsc_vers_ablegen( $uid, $c ) {
	$d = (array) ( $c['daten'] ?? array() ); $l = get_user_meta( $uid, 'mxbo_v', true ); $l = is_array( $l ) ? $l : array();
	foreach ( array( array( $c['a'], $c['b'], 'a' ), array( $c['b'], $c['a'], 'b' ) ) as $x ) {
		$l[] = array( 'id' => substr( md5( $uid . microtime() . $x[0] ), 0, 10 ), 'ts' => time(), 'w' => (string) $x[0], 'was' => mb_substr( 'Versöhnung mit dem ' . $x[1], 0, 200 ), 'wann' => mb_substr( (string) ( $d['situation'] ?? '' ), 0, 300 ), 'a1' => mb_substr( (string) ( $d[ $x[2] . '_will' ] ?? '' ), 0, 600 ), 'a2' => mb_substr( (string) ( $d[ $x[2] . '_angst' ] ?? '' ), 0, 600 ), 'a3' => mb_substr( (string) ( $d['gemeinsam'] ?? '' ), 0, 600 ), 'ang' => mb_substr( (string) ( $d['vereinbarung'] ?? '' ), 0, 600 ), 'gef' => mb_substr( (string) ( $d['satz'] ?? '' ), 0, 200 ), 'sc' => (string) $c['id'] );
	}
	update_user_meta( $uid, 'mxbo_v', array_slice( $l, -100 ) ); return 1;
}

// ---- Ajax ----------------------------------------------------------------------------------------------------------
add_action( 'wp_ajax_mxsc', function () {
	check_ajax_referer( 'mxsc', 'n' ); if ( ! mxsc_ok() ) { wp_send_json_error( 'Dieser Bereich gehört zum Mentor Portal.' ); }
	$GLOBALS['mxbn_mp'] = 1; $uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $all = mxsc_laden( $uid );
	$txt = function ( $k, $n = 200 ) { return mb_substr( trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, $n ); };
	$std = array_values( (array) mxbo_aspekte() );
	if ( 'stand' === $do ) { $nm = $txt( 'name' ); if ( '' === $nm ) { wp_send_json_error(); } wp_send_json_success( array( 'st' => mxsc_stand( $uid, $nm ) ) ); }
	if ( 'liste' === $do ) { wp_send_json_success( array( 'l' => mxsc_vers_liste( $uid ) ) ); }
	if ( 'get' === $do ) { if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Dieses Gespräch gibt es nicht mehr.' ); } wp_send_json_success( array( 'c' => mxsc_pub( $all[ $id ] ) ) ); }
	if ( 'start' === $do ) {
		$art = 'vers' === sanitize_key( $_POST['art'] ?? '' ) ? 'vers' : 'check';
		$c = array( 'id' => substr( md5( $uid . microtime() . 'sc' ), 0, 12 ), 'art' => $art, 'ts' => time(), 'upd' => time(), 'msgs' => array(), 'daten' => array(), 'vs' => array(), 'fertig' => 0 );
		if ( 'check' === $art ) {
			$nm = mxsc_ober( $uid, $txt( 'name' ) ); if ( '' === $nm || 'Beobachter' === $nm ) { wp_send_json_error( 'Bitte öffne zuerst das Profil eines Aspekts.' ); }
			$st = mxsc_stand( $uid, $nm ); if ( ! $st['ziel'] ) { wp_send_json_error( 'Er ist schon frei. Darüber gibt es keine Stufe mehr.' ); }
			if ( '' !== $st['sperre'] ) { wp_send_json_error( 'Eine neue Prüfung für „' . $st['zn'] . '“ geht ab dem ' . $st['sperre'] . '. Bis dahin hast du Zeit, es im Alltag zu üben.' ); }
			if ( '' !== $st['offen'] && isset( $all[ $st['offen'] ] ) ) { wp_send_json_success( array( 'c' => mxsc_pub( $all[ $st['offen'] ] ) ) ); } // eine offene Stufen-Arbeit geht an derselben Stelle weiter
			$c['name'] = $nm; $c['ziel'] = (int) $st['ziel']; $c['ph'] = 'erarbeiten';
		} else {
			$a = $txt( 'a' ); $b = $txt( 'b' ); if ( ! in_array( $a, $std, true ) || ! in_array( $b, $std, true ) ) { wp_send_json_error( 'Bitte wähle zwei Aspekte aus.' ); } if ( $a === $b ) { wp_send_json_error( 'Bitte wähle zwei verschiedene Aspekte.' ); }
			$c['a'] = $a; $c['b'] = $b; $c['ph'] = 'ankommen';
		}
		$r = mxsc_runde( $uid, $c, '' ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		$all[ $r[1]['id'] ] = $r[1]; mxsc_sichern( $uid, $all ); wp_send_json_success( array( 'c' => mxsc_pub( $r[1] ) ) );
	}
	if ( 'ueb' === $do || 'weg' === $do ) { // einen Vorschlag von Alma übernehmen (auch geändert) oder verwerfen
		if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Dieses Gespräch gibt es nicht mehr.' ); } $c = $all[ $id ]; $pid = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['pid'] ?? '' ) ); $v = null;
		foreach ( (array) ( $c['vor'] ?? array() ) as $q ) { if ( $q['id'] === $pid ) { $v = $q; } } if ( ! $v ) { wp_send_json_error( 'Diesen Vorschlag gibt es nicht mehr.' ); }
		if ( 'ueb' === $do ) {
			if ( 'feld' === $v['typ'] ) {
				$t = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? $v['t'] ) ) ), 0, 400 ); if ( '' === $t ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); }
				$pr = mxbn_profile( $uid ); if ( '' !== trim( (string) ( $pr[ $c['name'] ][ $v['k'] ] ?? '' ) ) ) { wp_send_json_error( 'Dort steht schon etwas. Du kannst es im Formular ändern.' ); }
				mxbn_profil_setze( $uid, (string) $c['name'], array(), array( $v['k'] => $t ) );
			} else {
				$w = array(); foreach ( array_keys( mxbn_sit_arten()[ $v['k'] ]['f'] ) as $k ) { $w[ $k ] = wp_unslash( $_POST[ $k ] ?? ( $v['d'][ $k ] ?? '' ) ); }
				$f = mxbn_sit_neu( $uid, (string) $c['name'], (string) $v['k'], $w, 'alma' ); if ( '' !== $f ) { wp_send_json_error( $f ); }
			}
		}
		$c['vor'] = array_values( array_filter( (array) $c['vor'], function ( $q ) use ( $pid ) { return $q['id'] !== $pid; } ) ); $all[ $id ] = $c; mxsc_sichern( $uid, $all ); wp_send_json_success( array( 'c' => mxsc_pub( $c ) ) );
	}
	if ( 'send' === $do ) {
		if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Dieses Gespräch gibt es nicht mehr.' ); }
		$t = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ), 0, 800 ); if ( '' === $t ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); }
		$r = mxsc_runde( $uid, $all[ $id ], $t ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		$all[ $id ] = $r[1]; mxsc_sichern( $uid, $all ); wp_send_json_success( array( 'c' => mxsc_pub( $r[1] ) ) );
	}
	wp_send_json_error();
} );

// ---- Oberfläche ------------------------------------------------------------------------------------------------------
function mxsc_cfg( $uid ) {
	$asp = array(); foreach ( (array) mxbo_aspekte() as $a ) { $h = function_exists( 'mxha_get' ) ? mxha_get( $a ) : null; $asp[] = array( 'n' => (string) $a, 'an' => is_array( $h ) ? (string) ( $h['an'] ?? '' ) : '', 'in' => is_array( $h ) ? (string) ( $h['in'] ?? '' ) : '' ); }
	return array( 'u' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxsc' ), 'asp' => $asp, 'st' => function_exists( 'mxbn_stufen' ) ? mxbn_stufen() : array(), 'stx' => function_exists( 'mxbn_stufen_text' ) ? mxbn_stufen_text() : array(), 'sp' => mxsc_sperr_tage() );
}
function mxsc_css() {
	return '<style id="mxsc-css">'
		. '.mxsc-st{margin:10px 0 4px;padding:12px;border-radius:14px;background:rgba(255,255,255,.6);border:1px solid #b9a6f2}.mxsc-st p{margin:0 0 6px;font-size:14px;line-height:1.4;color:#241a52}.mxsc-st p.k{font-weight:800}.mxsc-st small{display:block;font-size:12.5px;color:#4a4566}'
		. '.mxsc-b{display:block;width:100%;min-height:46px;margin:8px 0 0;padding:10px 16px;border-radius:999px;border:0;background:#7459c0;color:#fff;-webkit-text-fill-color:#fff;font-size:15px;font-weight:800;cursor:pointer;text-align:center}.mxsc-b:disabled{opacity:.55;cursor:default}.mxsc-b.zw{background:transparent;color:#4b3a9a;-webkit-text-fill-color:#4b3a9a;border:1.5px solid #9a85f0}'
		. '.mxsc-st details{margin:8px 0 0}.mxsc-st summary{cursor:pointer;font-size:13px;font-weight:800;color:#4b3a9a}.mxsc-h{margin:6px 0 0;padding:8px 10px;border-radius:10px;background:#fff;font-size:13px;color:#241a52}.mxsc-h b{color:#17692f}.mxsc-h.nein b{color:#8a5a00}'
		. '.mxsc-chat{display:flex;flex-direction:column;gap:8px}.mxsc-kopf{margin:0 0 4px;padding:10px 12px;border-radius:12px;background:#3b2a7a;color:#fff;font-size:14px;font-weight:800}.mxsc-kopf small{display:block;font-weight:600;opacity:.85}'
		. '.mxsc-chat .mxsc-kopf,.mxsc-chat .mxsc-kopf *,.mxsc-pk,.mxsc-pk b,.mxsc-pk small,.mxsc-pk button,.mxsc-m.u,.mxsc-m.u *{color:#fff!important;-webkit-text-fill-color:#fff!important}.mxsc-chat .mxsc-kopf small{opacity:1!important;font-size:13px;color:#e4dcff!important;-webkit-text-fill-color:#e4dcff!important}'
		. '.mxsc-m.a,.mxsc-m.a *,.mxsc-end,.mxsc-end *,.mxsc-st,.mxsc-st *:not(.mxsc-b),.mxsc-vs button,.mxsc-in textarea,.mxsc-vw select,.mxsc-vl button,.mxsc-vl button *{-webkit-text-fill-color:currentColor}.mxsc-m.a{color:#1d1640!important}.mxsc-m.a small{color:#5b3fb0!important}.mxsc-in textarea::placeholder{color:#7a7396;-webkit-text-fill-color:#7a7396}.mxsc-n{color:#4a4566!important}'
		. '.mxsc-log{display:flex;flex-direction:column;gap:8px}.mxsc-m{max-width:92%;padding:10px 12px;border-radius:14px;font-size:15px;line-height:1.45;white-space:pre-wrap;overflow-wrap:anywhere}.mxsc-m.a{align-self:flex-start;background:#fff;color:#1d1640;border:1px solid #d9cff7;border-left:4px solid #7459c0}.mxsc-m.a small{display:block;margin:0 0 3px;font-size:11.5px;font-weight:800;color:#7459c0}.mxsc-m.u{align-self:flex-end;background:#7459c0;color:#fff}.mxsc-m.w{opacity:.7;font-style:italic}'
		. '.mxsc-vb{display:flex;flex-direction:column;gap:8px}.mxsc-vk{padding:12px;border-radius:14px;background:#fffdf5;border:1.5px solid #d9b85a}.mxsc-vk b{display:block;margin:0 0 6px;font-size:14px;color:#5a4300}.mxsc-vk p{margin:0 0 6px;font-size:14.5px;line-height:1.4;color:#241a52;white-space:pre-wrap}.mxsc-vk p small{display:block;font-size:12px;font-weight:800;color:#6a628f}.mxsc-vk label{display:block;margin:6px 0 3px;font-size:12.5px;font-weight:800;color:#3b2a7a}.mxsc-vk textarea{width:100%;min-height:52px;padding:8px 10px;border-radius:10px;border:1.5px solid #9a85f0;background:#fff;color:#1d1640;font-size:14.5px;box-sizing:border-box}.mxsc-vkb{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.mxsc-vkb .mxsc-b{margin:4px 0 0;padding:8px 6px;font-size:14px;min-height:42px}'
		. '.mxsc-vs{display:flex;flex-wrap:wrap;gap:6px}.mxsc-vs button{padding:8px 12px;border-radius:999px;border:1.5px solid #9a85f0;background:#fff;color:#3b2a7a;font-size:13.5px;font-weight:700;cursor:pointer;text-align:left}'
		. '.mxsc-in{display:flex;gap:8px;align-items:flex-end}.mxsc-in textarea{flex:1;min-height:52px;max-height:160px;padding:10px 12px;border-radius:14px;border:1.5px solid #9a85f0;background:#fff;color:#1d1640;font-size:15px;line-height:1.4;resize:vertical;box-sizing:border-box}.mxsc-in .mxsc-b{width:auto;margin:0;flex:0 0 auto}'
		. '.mxsc-er{margin:0;color:#b4234a;font-size:14px;font-weight:700}.mxsc-n{margin:0;font-size:12px;color:#4a4566;text-align:right}'
		. '.mxsc-end{padding:12px;border-radius:14px;background:#fff;border:2px solid #1a9a4a}.mxsc-end.nein{border-color:#c79a2a}.mxsc-end b{display:block;margin:0 0 6px;font-size:16px;color:#17692f}.mxsc-end.nein b{color:#8a5a00}.mxsc-end p{margin:0 0 6px;font-size:14.5px;line-height:1.4;color:#241a52}.mxsc-end p small{display:block;font-size:12px;font-weight:800;color:#4a4566}'
		. '.mxsc-ov{position:fixed;inset:0;z-index:2147483005;display:flex;align-items:center;justify-content:center;padding:12px;background:rgba(8,5,20,.82)}.mxsc-pn{width:100%;max-width:680px;max-height:92vh;display:flex;flex-direction:column;border-radius:20px;overflow:hidden;background:#efe8ff;border:1px solid #9a85f0;box-shadow:0 0 0 1px rgba(179,136,255,.35),0 18px 50px rgba(0,0,0,.55)}'
		. '.mxsc-pk{display:flex;align-items:center;gap:10px;padding:14px 16px;background:#2a1d5c;color:#fff}.mxsc-pk b{flex:1;font-size:17px}.mxsc-pk button{width:42px;height:42px;border-radius:50%;border:1.5px solid #b9a6f2;background:transparent;color:#fff;font-size:18px;cursor:pointer}.mxsc-pb{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:14px 16px calc(env(safe-area-inset-bottom,0px) + 16px)}'
		. '.mxsc-vw label{display:block;margin:10px 0 4px;font-size:13.5px;font-weight:800;color:#3b2a7a}.mxsc-vw select{width:100%;min-height:46px;padding:8px 10px;border-radius:12px;border:1.5px solid #9a85f0;background:#fff;color:#1d1640;font-size:15px}.mxsc-vw small{display:block;margin:4px 0 0;font-size:12.5px;line-height:1.35;color:#4a4566}'
		. '.mxsc-vl{margin:12px 0 0}.mxsc-vl p{margin:0 0 6px;font-size:13.5px;font-weight:800;color:#3b2a7a}.mxsc-vl button{display:block;width:100%;margin:0 0 6px;padding:10px 12px;border-radius:12px;border:1px solid #d9cff7;background:#fff;color:#1d1640;text-align:left;font-size:14px;cursor:pointer}.mxsc-vl button small{display:block;font-size:12px;color:#4a4566}'
		. '@media(max-width:600px){.mxsc-ov{padding:0;align-items:stretch}.mxsc-pn{max-width:none;max-height:none;height:100%;border-radius:0}}'
		. '</style>';
}
function mxsc_js() {
	return <<<'JS'
<script>(function(){if(window.mxsc&&window.mxsc.v===1)return;var C=window.MXSC_C||{};
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined&&x!==null)e.textContent=x;return e}
function bt(c,x){var b=el("button",c,x);b.type="button";return b}
function ax(d,cb){var f=new FormData(),k,fe=false,tm=null,ac=window.AbortController?new AbortController():null;var fin=function(a,b){if(fe)return;fe=true;clearTimeout(tm);cb(a,b)};f.append("action","mxsc");f.append("n",C.n);for(k in d)if(d.hasOwnProperty(k)&&d[k]!==undefined)f.append(k,d[k]);tm=setTimeout(function(){if(ac)ac.abort();fin("Alma hat gerade zu lange gebraucht. Bitte versuche es noch einmal.",null)},170000);fetch(C.u,{method:"POST",body:f,credentials:"same-origin",signal:ac?ac.signal:undefined}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)fin("",j.data||{});else fin((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte versuche es noch einmal.",null)}).catch(function(){fin("Keine Verbindung. Bitte versuche es noch einmal.",null)})}
function sn(i){return (C.st||[])[i]||""}
// Ein Gespräch mit Alma in host (Stufen-Check oder Versöhnung)
function chat(host,o){host.innerHTML="";var w=el("div","mxsc-chat"),kopf=el("div","mxsc-kopf"),log=el("div","mxsc-log"),vs=el("div","mxsc-vs"),vb=el("div","mxsc-vb"),er=el("p","mxsc-er"),inn=el("div","mxsc-in"),ta=el("textarea"),sb=bt("mxsc-b","Senden"),nz=el("p","mxsc-n"),end=el("div"),C0=null,busy=false;
 er.hidden=true;ta.placeholder="Deine Antwort …";ta.maxLength=800;ta.rows=2;inn.appendChild(ta);inn.appendChild(sb);
 if(o.art==="check"){kopf.textContent="🪜 Stufen-Arbeit mit Alma";kopf.appendChild(el("small","",o.name))}else{kopf.textContent="🤝 Zwei Aspekte versöhnen";kopf.appendChild(el("small","",(o.a||"")+" und "+(o.b||"")))}
 [kopf,log,vb,vs,er,inn,nz,end].forEach(function(x){w.appendChild(x)});if(o.art==="check"&&o.zurueck){var pz=bt("mxsc-b zw mxsc-pause","Pause: zurück zum Profil");pz.onclick=function(){o.zurueck()};w.appendChild(pz)}host.appendChild(w);
 var fehl=function(t){er.textContent="⚠️ "+t;er.hidden=false};
 var unten=function(){var sc=host.closest(".mxbn-sb,.mxsc-pb");if(sc)sc.scrollTop=sc.scrollHeight};
 var zeig=function(c){C0=c;if(o.art==="vers"&&c.a){kopf.lastChild.textContent=c.a+" und "+c.b}if(o.art==="check"&&c.zn){kopf.firstChild.textContent="🪜 Stufen-Arbeit mit Alma: „"+c.zn+"“"}
  log.innerHTML="";c.msgs.forEach(function(m){var b=el("div","mxsc-m "+(m.r==="u"?"u":"a"));if(m.r!=="u")b.appendChild(el("small","","🦋 Alma"));b.appendChild(document.createTextNode(m.t));log.appendChild(b)});
  vor(c);vs.innerHTML="";(c.vs||[]).forEach(function(v){var b=bt("",v);b.onclick=function(){if(!busy){ta.value=v;send()}};vs.appendChild(b)});
  nz.textContent=c.fertig?"":"Antwort "+(c.nu+1)+" von höchstens "+c.max;end.innerHTML="";
  if(c.fertig){inn.hidden=true;vs.innerHTML="";var pp=w.querySelector(".mxsc-pause");if(pp)pp.hidden=true;ende(c)}else inn.hidden=false;setTimeout(unten,30)};
 // Vorschläge von Alma (Formularfelder, Situationen): die Person übernimmt, ändert oder verwirft sie selbst
 var vor=function(c){vb.innerHTML="";(c.vor||[]).forEach(function(v){var k=el("div","mxsc-vk"),fx={},inh=el("div","");k.appendChild(el("b","",v.typ==="sit"?"📝 Situation festhalten?":"📝 Für dein Formular: "+v.l));
   var zeigeT=function(){inh.innerHTML="";v.f.forEach(function(f){if(!f[2]&&v.typ==="sit")return;var p=el("p","");if(v.typ==="sit")p.appendChild(el("small","",f[1]));p.appendChild(document.createTextNode(f[2]));inh.appendChild(p)})};zeigeT();k.appendChild(inh);
   var bz=el("div","mxsc-vkb"),ub=bt("mxsc-b","Übernehmen"),an=bt("mxsc-b zw","Ändern"),wg=bt("mxsc-b zw","Verwerfen");
   an.onclick=function(){inh.innerHTML="";v.f.forEach(function(f){var l=el("label","",f[1]),t=el("textarea");t.rows=2;t.maxLength=600;t.value=f[2];fx[f[0]]=t;inh.appendChild(l);inh.appendChild(t)});an.hidden=true};
   var los=function(d){if(busy)return;busy=true;ub.disabled=an.disabled=wg.disabled=true;ax(d,function(f,r){busy=false;ub.disabled=an.disabled=wg.disabled=false;if(f){fehl(f);return}er.hidden=true;if(d.do==="ueb"&&o.geaendert)o.geaendert();zeig(r.c)})};
   ub.onclick=function(){var d={do:"ueb",id:C0.id,pid:v.id};Object.keys(fx).forEach(function(q){d[q]=fx[q].value.trim()});los(d)};wg.onclick=function(){los({do:"weg",id:C0.id,pid:v.id})};
   bz.appendChild(ub);bz.appendChild(an);bz.appendChild(wg);k.appendChild(bz);vb.appendChild(k)})};
 var ende=function(c){var b;if(c.art==="check"){var ja=c.erg==="ja";b=el("div","mxsc-end"+(ja?"":" nein"));b.appendChild(el("b","",ja?"✓ Geprüft: „"+c.zn+"“":"Noch nicht „"+c.zn+"“"));
   if(!ja&&c.fehlt){var p=el("p");p.appendChild(el("small","","Was noch fehlt"));p.appendChild(document.createTextNode(c.fehlt));b.appendChild(p)}
   if(c.naechster){var q=el("p");q.appendChild(el("small","",ja?"Was als Nächstes wartet":"Dein nächster Schritt"));q.appendChild(document.createTextNode(c.naechster));b.appendChild(q)}
   if(ja&&o.geaendert)o.geaendert()}
  else{var d=c.d||{};b=el("div","mxsc-end");b.appendChild(el("b","","✓ Versöhnung festgehalten"));[["satz","Dein Satz für beide"],["vereinbarung","Eure Vereinbarung"],["gemeinsam","Was beide für dich wollen"]].forEach(function(z){if(d[z[0]]){var p=el("p");p.appendChild(el("small","",z[1]));p.appendChild(document.createTextNode(d[z[0]]));b.appendChild(p)}});b.appendChild(el("p","","Sie steht bei beiden Aspekten unter den Gesprächen mit Aspekten."))}
  end.appendChild(b);var zb=bt("mxsc-b",o.zurueckText||"Zurück");zb.onclick=function(){if(o.zurueck)o.zurueck()};end.appendChild(zb)};
 var warte=function(t){var b=el("div","mxsc-m a w"),x=document.createTextNode(t||"Alma schreibt …");b.appendChild(el("small","","🦋 Alma"));b.appendChild(x);log.appendChild(b);unten();var z=setTimeout(function(){if(b.parentNode)x.textContent="Alma denkt noch nach, das dauert manchmal einen Moment …"},12000);b.remove=function(){clearTimeout(z);if(b.parentNode)b.parentNode.removeChild(b)};return b};
 var send=function(){if(busy||!C0)return;var t=ta.value.trim();if(!t){ta.focus();return}busy=true;er.hidden=true;sb.disabled=true;vs.innerHTML="";var u=el("div","mxsc-m u",t);log.appendChild(u);ta.value="";var wb=warte();
  ax({do:"send",id:C0.id,text:t},function(f,d){busy=false;sb.disabled=false;wb.remove();if(f){u.remove();ta.value=t;fehl(f);return}zeig(d.c)})};
 sb.onclick=send;ta.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.metaKey||e.ctrlKey)){e.preventDefault();send()}});
 var wb0=warte("Alma ist gleich da …");busy=true;
 ax(o.id?{do:"get",id:o.id}:{do:"start",art:o.art,name:o.name,a:o.a,b:o.b},function(f,d){busy=false;wb0.remove();if(f){fehl(f);inn.hidden=true;var zb=bt("mxsc-b zw",o.zurueckText||"Zurück");zb.onclick=function(){if(o.zurueck)o.zurueck()};end.appendChild(zb);return}zeig(d.c)})}
// Stand im Profil (Mentor Portal): geprüft, eigene Einschätzung, Knopf „Nächste Stufe prüfen“
function stand(bd,o){var st=o.st||{},w=el("div","mxsc-st");
 if(st.sgt)w.appendChild(el("p","k","✓ Mit Alma geprüft am "+st.sgt+(st.sgq&&st.sgq!=="Stufen-Check"?" ("+st.sgq+")":"")));else w.appendChild(el("p","k","Noch nicht mit Alma geprüft"));
 if((o.se||0)>(o.sg||0))w.appendChild(el("small","","Deine eigene Einschätzung im BaseCamp: "+sn(o.se)));
 if(!st.ziel){w.appendChild(el("p","","Er ist frei. Darüber gibt es keine Stufe mehr."))}
 else if(st.sperre){w.appendChild(el("p","","Eine neue Prüfung für „"+st.zn+"“ geht ab dem "+st.sperre+". Bis dahin übst du es im Alltag."));var b0=bt("mxsc-b","Nächste Stufe prüfen: "+st.zn);b0.disabled=true;w.appendChild(b0)}
 else{w.appendChild(el("small","",st.offen?"Eure Stufen-Arbeit ist gespeichert. Du machst genau dort weiter, wo ihr aufgehört habt.":"Alma erarbeitet die Stufe gründlich mit dir: verschiedene Situationen, Gefühle, Gedanken und Körper. Das darf über mehrere Sitzungen gehen, alles bleibt gespeichert."));var b=bt("mxsc-b",(st.offen?"Weiter mit Alma: ":"Mit Alma erarbeiten: ")+st.zn);b.onclick=function(){bd.scrollTop=0;var sc=bd.closest(".mxbn-sb");if(sc)sc.scrollTop=0;chat(bd,{id:st.offen||"",art:"check",name:o.name,zurueck:o.neu,zurueckText:"Zurück zum Profil",geaendert:o.geaendert})};w.appendChild(b)}
 if(st.h&&st.h.length){var d=document.createElement("details"),s=document.createElement("summary");s.textContent="Bisherige Prüfungen ("+st.h.length+")";d.appendChild(s);st.h.forEach(function(h){var z=el("div","mxsc-h"+(h.e==="ja"?"":" nein"));z.appendChild(el("b","",h.d+" · "+h.z+": "+(h.e==="ja"?"geprüft ✓":"noch nicht")));if(h.e!=="ja"&&h.f)z.appendChild(el("div","",h.f));if(h.e!=="ja"&&h.n)z.appendChild(el("div","","Nächster Schritt: "+h.n));d.appendChild(z)});w.appendChild(d)}
 bd.appendChild(w)}
// Eigenes Fenster (für die Versöhnung): fast deckend, dunkler Kopf, helle Fläche
function fenster(titel,onzu){var ov=el("div","mxsc-ov"),pn=el("div","mxsc-pn"),pk=el("div","mxsc-pk"),x=bt("","✕"),pb=el("div","mxsc-pb");x.setAttribute("aria-label","Schließen");pk.appendChild(el("b","",titel));pk.appendChild(x);pn.appendChild(pk);pn.appendChild(pb);ov.appendChild(pn);document.body.appendChild(ov);var alt=document.body.style.overflow;document.body.style.overflow="hidden";
 var zu=function(){ov.remove();document.body.style.overflow=alt;if(onzu)onzu()};x.onclick=zu;ov.addEventListener("click",function(e){if(e.target===ov)zu()});return{bd:pb,zu:zu}}
// Karte „Zwei Aspekte versöhnen“ in der Aspektarbeit: zwei Auswahlen, Start, frühere Versöhnungen
function versKarte(host){if(!host||host._mxsc)return;host._mxsc=1;var liste=el("div","mxsc-vl"),b=bt("mxsc-b","Zwei Aspekte auswählen");host.appendChild(b);host.appendChild(liste);
 var laden=function(){ax({do:"liste"},function(f,d){liste.innerHTML="";if(f||!d||!d.l||!d.l.length)return;liste.appendChild(el("p","","Deine Versöhnungen"));d.l.forEach(function(v){var x=bt("");x.appendChild(document.createTextNode(v.a+" und "+v.b));x.appendChild(el("small","",v.datum+(v.fertig?" · festgehalten":" · angefangen, weitermachen")+(v.satz?" · „"+v.satz+"“":"")));x.onclick=function(){oeffne({id:v.id,a:v.a,b:v.b})};liste.appendChild(x)})})};
 var oeffne=function(q){var F=fenster("🤝 Zwei Aspekte versöhnen",laden);chat(F.bd,{art:"vers",id:q.id,a:q.a,b:q.b,zurueck:F.zu,zurueckText:"Fertig"})};
 b.onclick=function(){var F=fenster("🤝 Zwei Aspekte versöhnen",laden),bd=F.bd,w=el("div","mxsc-vw");
  w.appendChild(el("p","","Zwei Aspekte ziehen in dir gegeneinander, zum Beispiel will der eine leisten und der andere spielen? Alma lässt beide zu Wort kommen, stellt ihre Sätze gegenüber und hilft dir, beiden ihren Platz zu geben."));
  var sel=function(lab,nr){var l=el("label","",lab),s=el("select"),o0=el("option","","Bitte wählen");o0.value="";s.appendChild(o0);(C.asp||[]).forEach(function(a){var op=el("option","",a.n);op.value=a.n;s.appendChild(op)});var h=el("small","","");s.onchange=function(){var a=null;(C.asp||[]).forEach(function(y){if(y.n===s.value)a=y});h.textContent=a?(a.an?"Tarnt oft die Angst: "+a.an+". ":"")+(a.in?"Integrierte Seite: "+a.in+".":""):""};w.appendChild(l);w.appendChild(s);w.appendChild(h);return s};
  var sa=sel("Der erste Aspekt"),sb2=sel("Der zweite Aspekt"),er=el("p","mxsc-er");er.hidden=true;w.appendChild(er);var go=bt("mxsc-b","Versöhnung mit Alma beginnen");w.appendChild(go);bd.appendChild(w);
  go.onclick=function(){if(!sa.value||!sb2.value){er.textContent="Bitte wähle beide Aspekte aus.";er.hidden=false;return}if(sa.value===sb2.value){er.textContent="Bitte wähle zwei verschiedene Aspekte.";er.hidden=false;return}chat(bd,{art:"vers",a:sa.value,b:sb2.value,zurueck:F.zu,zurueckText:"Fertig"})}};
 laden()}
window.mxsc={v:1,chat:chat,stand:stand,versKarte:versKarte,fenster:fenster};
document.querySelectorAll("[data-mxsc-vers]").forEach(versKarte)})();</script>
JS;
}
function mxsc_assets() {
	static $da = false; $uid = get_current_user_id(); if ( $da || ! $uid || ! mxsc_ok() ) { return ''; } $da = true;
	return mxsc_css() . '<script>window.MXSC_C=' . wp_json_encode( mxsc_cfg( $uid ) ) . ';</script>' . mxsc_js();
}
// Karte in der Aspektarbeit (Deep Dive im Mentor Portal), unter „Mit Alma sprechen“
function mxsc_vers_html() {
	if ( ! mxsc_ok() ) { return ''; }
	return '<div class="mxb-alk"><div class="mxb-alh">🤝 Zwei Aspekte versöhnen</div><div class="mxb-alb"><p>Zwei Aspekte ziehen in dir gegeneinander? Alma lässt beide zu Wort kommen, stellt ihre Sätze gegenüber und hilft dir, beiden aus dem Beobachter heraus ihren Platz zu geben.</p><div data-mxsc-vers="1"></div></div></div>'
		. mxsc_assets() . '<script>(function(){if(window.mxsc)document.querySelectorAll("[data-mxsc-vers]").forEach(window.mxsc.versKarte)})();</script>';
}
