<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/130b-dissoziation-uebungen-daten.php';
/**
 * Dissoziation, Reiter Übungen und Werkzeuge (1.748.0).
 * Speicherung pro Mitglied in 'mxdu_t': z = Gedanken-Zähler-Messungen, zei = Zeichen-Atlas, ang = Angst-Regler, st = Startpunkt,
 * ue = geübte Übungen, az = Auszeit bis, fl = FLUX-Stille, stp = Stichproben je Tag, ab = Abruf-Zeiten.
 * Die Oberfläche hängt am Kurs (130-dissoziation-kurs.php): Reiter Übungen, Karten im Start, Knopf Zurückholen.
 */
function mxdu_t() {
	$t = get_user_meta( get_current_user_id(), 'mxdu_t', true ); $t = is_array( $t ) ? $t : array();
	foreach ( array( 'z', 'zei', 'ang', 'st', 'ue', 'fl', 'stp', 'ab' ) as $k ) { if ( ! isset( $t[ $k ] ) || ! is_array( $t[ $k ] ) ) { $t[ $k ] = array(); } }
	$t['az'] = isset( $t['az'] ) ? (int) $t['az'] : 0;
	return $t;
}
function mxdu_t_set( $t ) { update_user_meta( get_current_user_id(), 'mxdu_t', $t ); }
/** Die Stufe, ab der der Kurs für dieses Mitglied offen ist (aus dem Startpunkt), 0 = keine Angabe */
function mxdu_start() { $t = mxdu_t(); return isset( $t['st']['start'] ) ? (int) $t['st']['start'] : 0; }
function mxdu_zeit_stufe( $zeit ) { $m = array( 'kaum' => 1, '30' => 2, '60' => 4, '180' => 5, 'mehr' => 6 ); return isset( $m[ $zeit ] ) ? $m[ $zeit ] : 1; }
function mxdu_datum() {
	$dt = sanitize_text_field( wp_unslash( $_POST['d'] ?? '' ) ); $ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dt ) ? strtotime( $dt . ' 12:00:00 UTC' ) : 0;
	return ( $ts && abs( $ts - time() ) <= 2 * DAY_IN_SECONDS ) ? $dt : gmdate( 'Y-m-d' );
}
function mxdu_leiter() {
	return array(
		array( 'm1', '60 Sekunden am Stück, dreimal' ),
		array( 'm2', '3 Minuten reine Zeit' ),
		array( 'm3', 'Die Glocke erlebt' ),
		array( 'm4', '10 Minuten am Stück' ),
		array( 'm5', 'Abruf in unter 30 Sekunden' ),
	);
}
function mxdu_zeitleiter() {
	return array(
		array( '1 Minute', 'Der Speicher beginnt sich zu füllen. Erste Ruhe im Kopf.' ),
		array( '2 Minuten', 'Erinnerungen an frühere Inkarnationen können auftauchen.' ),
		array( '3 Minuten', 'Die Zurücknahme beginnt, alternative Realitäten werden wahrnehmbar. Im Bett löst sich der Astralkörper.' ),
		array( '10 Minuten', 'Ein Switch: Danach rufst du die Dissoziation in Sekunden ab, auch spontan im Alltag.' ),
		array( '11 Minuten', 'Alternative Realitäten betreten: derselbe, aber nicht der gleiche.' ),
		array( '15 Minuten', 'Dort bleiben können. Zugriff auf Gestaltwandlung und Teleportation.' ),
	);
}
/** Auswertung für Anzeige und Cognitus */
function mxdu_view( $t, $heute = '' ) {
	$heute = '' !== $heute ? $heute : gmdate( 'Y-m-d' );
	$glas = 0; $best = 0; $n60 = 0; foreach ( $t['z'] as $s ) { $g = (int) ( $s['g'] ?? 0 ); $glas += $g; $best = max( $best, $g ); if ( $g >= 60 ) { $n60++; } }
	$abs = array(); foreach ( $t['ab'] as $a ) { $abs[] = (int) ( $a['s'] ?? 0 ); } $abbest = $abs ? min( $abs ) : null;
	$ok = array( 'm1' => $n60 >= 3, 'm2' => $best >= 180, 'm3' => isset( $t['zei']['glocke'] ), 'm4' => $best >= 600, 'm5' => null !== $abbest && $abbest <= 30 );
	$lt = array(); foreach ( mxdu_leiter() as $l ) { $lt[] = array( 'k' => $l[0], 't' => $l[1], 'ok' => ! empty( $ok[ $l[0] ] ) ); }
	$z = array_values( $t['z'] ); $cnt = count( $z );
	$stp = isset( $t['stp'][ $heute ] ) && is_array( $t['stp'][ $heute ] ) ? array_map( 'intval', array_pad( $t['stp'][ $heute ], 3, 0 ) ) : array( 0, 0, 0 );
	$w = 0; $b = 0; foreach ( $t['stp'] as $d => $c ) { if ( strtotime( $d . ' 12:00:00 UTC' ) >= strtotime( $heute . ' 12:00:00 UTC' ) - 6 * DAY_IN_SECONDS && is_array( $c ) ) { $c = array_pad( $c, 3, 0 ); $w += array_sum( array_map( 'intval', $c ) ); $b += (int) $c[2]; } }
	$gs = get_option( 'mxdu_gs', array() ); $gsn = is_array( $gs ) && isset( $gs[ $heute ] ) && is_array( $gs[ $heute ] ) ? count( $gs[ $heute ] ) : 0;
	$ich = isset( $gs[ $heute ][ get_current_user_id() ] );
	return array( 'glas' => round( $glas / 60, 1 ), 'best' => $best, 'n' => $cnt, 'leiter' => $lt, 'last' => $cnt ? $z[ $cnt - 1 ] : null, 'prev' => $cnt > 1 ? $z[ $cnt - 2 ] : null,
		'hist' => array_slice( $z, -8 ), 'abbest' => $abbest, 'abn' => count( $abs ), 'stpheute' => $stp, 'beob7' => $w ? (int) round( 100 * $b / $w ) : null, 'stp7n' => $w, 'gs' => $gsn, 'gsich' => $ich ? 1 : 0, 'woche' => gmdate( 'o-\WW', strtotime( $heute . ' 12:00:00 UTC' ) ) );
}
/** Der Stand für Cognitus */
function mxdu_stand() {
	$t = mxdu_t(); $v = mxdu_view( $t ); $o = array();
	$typ = array( 'wort' => 'in Worten (innere Stimme)', 'bild' => 'in Bildern', 'koerper' => 'in Gefühlen und Körperempfindungen', 'weiss' => 'weiß es noch nicht' );
	$zeit = array( 'kaum' => 'kaum Sekunden', '30' => 'bis 30 Sekunden', '60' => 'bis 1 Minute', '180' => '1 bis 3 Minuten', 'mehr' => 'mehr als 3 Minuten' );
	if ( ! empty( $t['st']['typ'] ) && isset( $typ[ $t['st']['typ'] ] ) ) { $o[] = 'Sie denkt meistens ' . $typ[ $t['st']['typ'] ] . '. Passe die Übungen daran an.'; }
	if ( ! empty( $t['st']['zeit'] ) && isset( $zeit[ $t['st']['zeit'] ] ) ) { $o[] = 'Zum Start hielt sie ohne Wort und Bild ' . $zeit[ $t['st']['zeit'] ] . ' durch.'; }
	if ( $v['n'] ) {
		$l = $v['last']; $o[] = 'Gedanken-Zähler: ' . (int) $v['n'] . ' Messungen, beste Lücke (reine Zeit) ' . (int) $v['best'] . ' Sekunden, insgesamt ' . $v['glas'] . ' Minuten reine Zeit gesammelt. Letzte Messung: ' . (int) $l['n'] . ' Gedanken in ' . (int) $l['dur'] . ' Sekunden, längste Lücke ' . (int) $l['g'] . ' Sekunden.';
		if ( $v['prev'] ) { $o[] = 'Messung davor: ' . (int) $v['prev']['n'] . ' Gedanken in ' . (int) $v['prev']['dur'] . ' Sekunden, Lücke ' . (int) $v['prev']['g'] . ' Sekunden.'; }
	}
	if ( null !== $v['abbest'] ) { $o[] = 'Schnellster Abruf der Stille: ' . (int) $v['abbest'] . ' Sekunden.'; }
	$mz = array(); foreach ( mxdu_zeichen() as $z ) { if ( isset( $t['zei'][ $z[1] ] ) ) { $mz[] = $z[2] . ' (Tiefe ' . $z[0] . ')'; } }
	if ( $mz ) { $o[] = 'Schon erlebte Zeichen im Atlas: ' . implode( '; ', $mz ) . '.'; }
	$an = $t['ang'] ? end( $t['ang'] ) : null; if ( $an && (int) $an['v'] >= 7 ) { $o[] = 'Zuletzt gab sie Angst mit ' . (int) $an['v'] . ' von 10 an. Dann zuerst erden und die Dosis senken.'; }
	if ( $t['az'] > time() ) { $o[] = 'Sie hat eine Auszeit bis ' . gmdate( 'd.m.Y', $t['az'] ) . ' genommen. Dränge nicht zu Dissoziationsübungen.'; }
	if ( ! empty( $t['fl']['tag'] ) || ( isset( $t['fl']['tag'] ) && 0 === (int) $t['fl']['tag'] && ! empty( $t['fl']['woche'] ) ) ) { $tage = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ); $o[] = 'Ihre FLUX-Stille liegt in dieser Woche am ' . $tage[ (int) $t['fl']['tag'] % 7 ] . '.'; }
	$eu = array(); foreach ( $t['ue'] as $id => $dd ) { if ( is_array( $dd ) && $dd ) { $e = mxdu_find( $id ); if ( $e ) { $eu[ $e['t'] ] = count( $dd ); } } } arsort( $eu );
	if ( $eu ) { $s = array(); foreach ( array_slice( $eu, 0, 5, true ) as $k => $n ) { $s[] = $k . ' (' . $n . ' Mal)'; } $o[] = 'Am häufigsten geübt: ' . implode( '; ', $s ) . '.'; }
	if ( null !== $v['beob7'] ) { $o[] = 'Stichproben der letzten 7 Tage: ' . (int) $v['beob7'] . ' Prozent im Beobachter.'; }
	return $o ? "\n\nSTAND VON {{NAME}} AUS DEN WERKZEUGEN (nutze ihn still, nenne Zahlen nur, wenn es hilft; frag nach den Messungen, wenn sie fehlen):\n- " . implode( "\n- ", $o ) : '';
}
function mxdu_wissen() {
	return "\n\nNEUE WEGE, TIEFEN UND WERKZEUGE (im Reiter Übungen findet {{NAME}} alle Übungen einzeln mit Timer; verweise darauf):\n"
		. "TIEFEN STATT STUFEN: Die fünf Phänomene der Dissoziation (Selbstbeobachtung und Distanz, Blockade und Angst, Aspekte und Beobachter, Inkarnationen und Membran, aus der Hülle) nennst du TIEFE 1 bis 5. Der Kurs hat neun STUFEN. Verwechsle beides nie und sag immer den Begriff davor: Stufe des Kurses, Tiefe der Dissoziation.\n"
		. "ÜBEN IM ALLTAG: Zu Fuß beim Spazieren, beim Einkaufen und im Café ist der optimale Raum zum Üben, weil Augen, Ohren, Haut und Gleichgewicht belegt sind und der Verstand keinen Platz für Geschichten findet. Nur beim Autofahren übt man nicht, weil dort die Aufmerksamkeit gebraucht wird. Sonst ist alles erlaubt.\n"
		. "GEGENSTAND FOKUSSIEREN: eine Tasse auf dem Tisch, einen Vorhang oder einen Stein fünf bis zehn Minuten extrem genau ansehen (Farbe, Kanten, Schatten, Spiegelungen), nichts benennen, die Aufmerksamkeit bei ihm halten und sanft zurückbringen. Danach wirkt er oft tiefer oder fremd. Gut für Menschen, die in Bildern oder im Körper denken.\n"
		. "VOM STOPPEN ZUM LASSEN: Das Stoppen übt, das Lassen vollendet. Zu viel Druck bringt Gedanken stärker zurück. Erst eine Minute stoppen, dann die Hände innerlich öffnen, die Aufmerksamkeit auf Raum oder Körper legen, Gedanken ziehen lassen. Stirn und Kiefer sind das Warnzeichen für Verkrampfung.\n"
		. "WEITERE TECHNIKEN: Wort-Sättigung (ein Wort 30 bis 60 Sekunden wiederholen, bis es nur noch Klang ist, danach Ich oder den Namen). Weiter Blick nach Open Focus (Aufmerksamkeit auf den Raum zwischen den Dingen und im Kopf). Zwischenräume sehen (Castaneda: auf die Lücken zwischen den Blättern schauen). Gehen mit weichem Blick (Gang der Kraft). Kopflos-Blick nach Harding (zeig auf dein Gesicht und sieh, was dort ist). Phat, der innere Knall aus dem Dzogchen. Defusion (Ich habe den Gedanken, dass). Aufmerksamkeit teilen nach Gurdjieff. Pendeln und Dosieren, wenn die Angst zu groß wird. Troxler-Effekt, Gummihand und das fremde Gesicht im Spiegel (Caputo) als Erlebnisse, dass Wahrnehmung gebaut wird. Ganzfeld (halbe Tischtennisbälle über den Augen, rotes Licht, Rauschen, 15 bis 20 Minuten). Das Mischpult: eine neue Methode von Matrixxer, noch im Test: Raum, Geräusche, Körper und Atem nacheinander aufziehen, der Wort-Regler wird nie angefasst; sammle ihre Erfahrungen dazu.\n"
		. "WACH ODER WEGGEDÄMMERT: Stille ist klar und weit, Wörter sind scharf, wenn man sie ruft. Dämmern ist weich und verschwommen. Wach-Check: Kann sie danach sagen, was sie gesehen und gehört hat?\n"
		. "DER ANGST-REGLER: 0 bis 10. Bis 6 geht sie weiter (benennen, ganz fühlen, Verantwortung übernehmen, Herz öffnen). Ab 7 wird geerdet (Zurückholen: 5-4-3-2-1, Füße, Hände, Datum und Ort), nicht weitergemacht, und morgen mit kleinerer Dosis wieder hingegangen. Das ist Hindurchgehen ohne Überflutung. Auch bei Pendeln und Dosieren.\n"
		. "FEHLERSUCHE: Ständig Gedanken: kürzer starten (eine Minute), Blinzeln oder Gegenstand. Verkrampft: Lassen, Weiter Blick, Mischpult. Müde: andere Tageszeit, Augen offen, aufrecht. Langeweile: Tarnung, kurze Einheiten. Kopfkino: Lichtpunkt, Zielkreuz, Gegenstand; wer keine inneren Bilder sieht, nimmt die Wahrnehmungs-Übungen. Nach Wochen nichts spürbar: Zeichen-Atlas prüfen, Technik wechseln, feste Uhrzeit, steigern.\n"
		. "WERKZEUGE: Gedanken-Zähler (Tippen bei jedem Gedanken: Dichte und längste Lücke, die Lücke ist die reine Zeit), Stille-Sitzung mit ausblendender Führung, Abruf-Zeit, Zeichen-Atlas, Stichprobe (im Gedankenstrom, im Körper, im Beobachter), Gemeinsame Stille täglich, FLUX-Stille einmal pro Woche, Zurückholen (geführte Erdung), Zeitleiter (1 Minute bis 15 Minuten). Frag nach ihren Messwerten und passe die nächste Übung an: Gedankendichte sinkt, auch wenn die Lücke noch kurz ist, das ist Fortschritt.\n"
		. mxdu_stand();
}
add_action( 'wp_ajax_mxdu', function () {
	check_ajax_referer( 'mxdu' ); if ( ! mxdz_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$t = mxdu_t(); $act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $d = mxdu_datum(); $msg = '';
	$idv = function () { return sanitize_key( wp_unslash( $_POST['id'] ?? '' ) ); };
	if ( 'z' === $act ) {
		$dur = (int) ( $_POST['dur'] ?? 0 ); $n = (int) ( $_POST['n'] ?? -1 ); $g = (int) ( $_POST['g'] ?? -1 );
		if ( $dur < 30 || $dur > 900 || $n < 0 || $n > 500 || $g < 0 || $g > $dur ) { wp_send_json_error( 'Ungültige Messung.' ); }
		$t['z'][] = array( 'd' => $d, 'dur' => $dur, 'n' => $n, 'g' => $g ); $t['z'] = array_slice( $t['z'], -60 );
	} elseif ( 'abruf' === $act ) {
		$s = (int) ( $_POST['s'] ?? 0 ); if ( $s < 1 || $s > 600 ) { wp_send_json_error( 'Ungültige Zeit.' ); }
		$t['ab'][] = array( 'd' => $d, 's' => $s ); $t['ab'] = array_slice( $t['ab'], -30 );
	} elseif ( 'zei' === $act ) {
		$id = $idv(); $ok = false; foreach ( mxdu_zeichen() as $z ) { if ( $z[1] === $id ) { $ok = true; } } if ( ! $ok ) { wp_send_json_error( 'Unbekanntes Zeichen.' ); }
		if ( ! empty( $_POST['on'] ) ) { if ( ! isset( $t['zei'][ $id ] ) ) { $t['zei'][ $id ] = $d; } } else { unset( $t['zei'][ $id ] ); }
	} elseif ( 'ang' === $act ) {
		$v = (int) ( $_POST['v'] ?? -1 ); if ( $v < 0 || $v > 10 ) { wp_send_json_error( 'Ungültiger Wert.' ); }
		$t['ang'][] = array( 'd' => $d, 'v' => $v ); $t['ang'] = array_slice( $t['ang'], -30 );
	} elseif ( 'st' === $act ) {
		$typ = sanitize_key( wp_unslash( $_POST['typ'] ?? '' ) ); $zeit = sanitize_key( wp_unslash( $_POST['zeit'] ?? '' ) );
		if ( ! in_array( $typ, array( 'wort', 'bild', 'koerper', 'weiss' ), true ) || ! in_array( $zeit, array( 'kaum', '30', '60', '180', 'mehr' ), true ) ) { wp_send_json_error( 'Bitte beides auswählen.' ); }
		$t['st'] = array( 'typ' => $typ, 'zeit' => $zeit, 'start' => mxdu_zeit_stufe( $zeit ), 'emp' => mxdu_empfehlung( $typ, $zeit ), 'd' => $d );
	} elseif ( 'ue' === $act ) {
		$e = mxdu_find( $idv() ); if ( ! $e || $e['tool'] ) { wp_send_json_error( 'Unbekannte Übung.' ); }
		$l = isset( $t['ue'][ $e['id'] ] ) && is_array( $t['ue'][ $e['id'] ] ) ? $t['ue'][ $e['id'] ] : array(); $l[] = $d; $t['ue'][ $e['id'] ] = array_slice( $l, -30 );
		if ( $e['stufe'] > 0 ) { $S = mxdz_state(); if ( isset( $S[ $e['stufe'] ] ) && mxdz_offen( $e['stufe'], $S ) && ! in_array( $d, $S[ $e['stufe'] ]['d'], true ) ) { $S[ $e['stufe'] ]['d'][] = $d; update_user_meta( get_current_user_id(), 'mxdz_s', $S ); $msg = 'Zählt als Praxis-Tag für Stufe ' . (int) $e['stufe'] . '.'; } }
	} elseif ( 'az' === $act ) {
		$tage = (int) ( $_POST['tage'] ?? 0 ); if ( $tage < 0 || $tage > 3 ) { wp_send_json_error( 'Ungültig.' ); }
		$t['az'] = $tage ? time() + $tage * DAY_IN_SECONDS : 0;
	} elseif ( 'stp' === $act ) {
		$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); $i = array( 'w' => 0, 'k' => 1, 'b' => 2 ); if ( ! isset( $i[ $k ] ) ) { wp_send_json_error( 'Ungültig.' ); }
		$c = isset( $t['stp'][ $d ] ) && is_array( $t['stp'][ $d ] ) ? array_pad( array_map( 'intval', $t['stp'][ $d ] ), 3, 0 ) : array( 0, 0, 0 ); $c[ $i[ $k ] ]++; $t['stp'][ $d ] = $c;
		krsort( $t['stp'] ); $t['stp'] = array_slice( $t['stp'], 0, 30, true );
	} elseif ( 'gs' === $act ) {
		$gs = get_option( 'mxdu_gs', array() ); $gs = is_array( $gs ) ? $gs : array(); $gs[ $d ][ get_current_user_id() ] = 1; krsort( $gs ); $gs = array_slice( $gs, 0, 3, true );
		update_option( 'mxdu_gs', $gs, false );
	} elseif ( 'fl' === $act ) {
		$tag = (int) ( $_POST['tag'] ?? -1 ); if ( $tag < 0 || $tag > 6 ) { wp_send_json_error( 'Ungültiger Tag.' ); }
		$wo = gmdate( 'o-\WW', strtotime( $d . ' 12:00:00 UTC' ) );
		if ( isset( $t['fl']['woche'] ) && $t['fl']['woche'] === $wo ) { wp_send_json_error( 'Diese Woche hast du schon einen Tag gewählt.' ); }
		$t['fl'] = array( 'tag' => $tag, 'woche' => $wo );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	mxdu_t_set( $t );
	wp_send_json_success( array( 't' => mxdu_pub( $t ), 'v' => mxdu_view( $t, $d ), 'msg' => $msg ) );
} );
function mxdu_pub( $t ) {
	$ue = array(); foreach ( $t['ue'] as $id => $l ) { $ue[ $id ] = is_array( $l ) ? count( $l ) : 0; }
	return array( 'zei' => (object) $t['zei'], 'ang' => array_slice( array_values( $t['ang'] ), -7 ), 'st' => (object) $t['st'], 'ue' => (object) $ue, 'az' => (int) $t['az'], 'fl' => (object) $t['fl'] );
}
function mxdu_chips( $e ) {
	$g = mxdu_gruppen(); $h = '<span>' . esc_html( $g[ $e['g'] ] ) . '</span>';
	if ( $e['stufe'] > 0 ) { $h .= '<span>Stufe ' . (int) $e['stufe'] . ' im Kurs</span>'; }
	if ( $e['neu'] ) { $h .= '<span class="n">Neu</span>'; }
	foreach ( $e['m'] as $m ) { $h .= '<span class="m">' . (int) $m . ' Min.</span>'; }
	return $h;
}
function mxdu_kopf() { return '<button type="button" class="mxdu-zb" data-zur="1">&#10226; Zurückholen</button>'; }
function mxdu_tab() { return '<button type="button" data-t="lp">Lehrplan</button><button type="button" data-t="ue">Übungen</button>'; }
function mxdu_start_html() {
	$h = '<div class="mxdz-c mxdu-sc"><div class="mxdu-az" data-az hidden></div><h3>Dein Vorrat an reiner Zeit</h3><p>Jede reine Minute füllt das Glas. Der Gedanken-Zähler zeigt dir, wie es wächst, auch bevor die erste ganze Minute klappt.</p>'
		. '<div class="mxdu-glas"><i data-v="glasbar"></i></div><p class="mxdu-zl"><b data-v="glas">0</b> Minuten reine Zeit gesammelt · beste Lücke <b data-v="best">0</b> s · <b data-v="n">0</b> Messungen</p><ul class="mxdu-lt">';
	foreach ( mxdu_leiter() as $l ) { $h .= '<li data-lt="' . esc_attr( $l[0] ) . '"><span>○</span>' . esc_html( $l[1] ) . '</li>'; }
	$h .= '</ul><button type="button" class="mxdz-b" data-ugo="zaehler">Gedanken-Zähler starten</button><button type="button" class="mxdz-b s" data-ugo="sitzung">Stille-Sitzung</button><button type="button" class="mxdz-b s" data-ugo="startpunkt">Dein Startpunkt</button></div>';
	return $h;
}
function mxdu_detail( $e, $stufen ) {
	$h = '<div class="mxdz-d mxdu-d" data-ud="' . esc_attr( $e['id'] ) . '"><div class="mxdz-c"><h3>' . esc_html( $e['t'] ) . '</h3><p class="mxdu-chips">' . mxdu_chips( $e ) . '</p><p>' . esc_html( $e['k'] ) . '</p>';
	if ( $e['tool'] ) { return $h . mxdu_tool_html( $e['tool'] ) . '</div></div>'; }
	$h .= '<div class="ub"><b>So geht es</b><ol>'; foreach ( $e['s'] as $s ) { $h .= '<li>' . esc_html( $s ) . '</li>'; } $h .= '</ol></div>';
	if ( '' !== $e['tipp'] ) { $h .= '<p class="mxdu-tipp"><b>Tipp:</b> ' . esc_html( $e['tipp'] ) . '</p>'; }
	if ( $e['m'] || $e['ph'] ) { $h .= '<div class="mxdu-tm" data-tm="' . esc_attr( $e['id'] ) . '"></div>'; }
	$h .= '<div class="mxdu-act"><button type="button" class="mxdz-b" data-uli="' . esc_attr( $e['id'] ) . '">Als geübt eintragen</button>';
	if ( $e['zur'] ) { $h .= '<button type="button" class="mxdz-b s" data-zur="1">Zurückholen starten</button>'; }
	if ( $e['stufe'] > 0 ) { $h .= '<button type="button" class="mxdz-b s" data-go="weg:' . (int) $e['stufe'] . '">Zu Stufe ' . (int) $e['stufe'] . ' im Lehrplan</button>'; }
	$h .= '<button type="button" class="mxdz-b s" data-go="sp:' . ( $e['stufe'] > 0 ? (int) $e['stufe'] : 'f' ) . '">Mit Cognitus darüber sprechen</button></div><p class="mxdu-hn" data-uldone="' . esc_attr( $e['id'] ) . '"></p></div></div>';
	return $h;
}
function mxdu_tool_html( $tool ) {
	$h = '';
	if ( 'zaehler' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Wähl die Dauer und starte. Sitz still, Augen offen oder zu.</li><li>Tipp bei jedem Wort und jedem inneren Bild auf den großen Knopf.</li><li>Am Ende siehst du die Gedankendichte pro Minute und die längste Lücke. Die längste Lücke ist deine reine Zeit.</li></ol></div>'
			. '<div data-z="setup" class="mxdu-row"><label>Dauer <select data-z="dur"><option value="60">1 Minute</option><option value="180" selected>3 Minuten</option><option value="300">5 Minuten</option></select></label><button type="button" class="mxdz-b" data-z="go">Starten</button></div>'
			. '<div data-z="run" hidden><div class="mxdu-big" data-z="time">03:00</div><button type="button" class="mxdu-tap" data-z="tap">Gedanke</button><p class="mxdu-hn"><span data-z="n">0</span> Gedanken</p><button type="button" class="mxdz-b s" data-z="stop">Abbrechen</button></div>'
			. '<div data-z="res" class="mxdu-res" hidden></div><h4>Dein Verlauf</h4><div data-z="hist" class="mxdu-hist"></div>';
	} elseif ( 'sitzung' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Wähl die Dauer. Ein Gong startet die Sitzung.</li><li>Am Anfang führt dich Cognitus oft mit einem Satz, dann immer seltener. Zuletzt bleibt nur die Stille.</li><li>Ein Gong beendet die Sitzung. Dann kommt die Rückkehr.</li></ol></div>'
			. '<div data-s="setup" class="mxdu-row"><label>Dauer <select data-s="dur"><option value="3">3 Minuten</option><option value="5">5 Minuten</option><option value="10" selected>10 Minuten</option><option value="15">15 Minuten</option><option value="20">20 Minuten</option></select></label><button type="button" class="mxdz-b" data-s="go">Starten</button></div>'
			. '<div data-s="run" hidden><div class="mxdu-big" data-s="time">10:00</div><p class="mxdu-fuehr" data-s="line"></p><div class="mxdu-bar"><i data-s="bar"></i></div><button type="button" class="mxdz-b s" data-s="stop">Beenden</button></div><p class="mxdu-hn" data-s="done"></p>';
	} elseif ( 'abruf' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Tipp „Jetzt beginnen“ und geh in die Stille.</li><li>Sobald du drin bist (kein Wort, kein Bild, die Glocke), tipp „Ich bin drin“.</li><li>Die Zeit dazwischen ist deine Abruf-Zeit. Das Ziel: unter 30 Sekunden.</li></ol></div>'
			. '<div class="mxdu-row"><button type="button" class="mxdz-b" data-a="go">Jetzt beginnen</button><button type="button" class="mxdz-b" data-a="in" hidden>Ich bin drin</button></div><p class="mxdu-big" data-a="time" hidden>0 s</p><p class="mxdu-hn" data-a="res"></p>';
	} elseif ( 'zeichen' === $tool ) {
		$h = '<p class="mxdu-hn">Hak an, was du erlebt hast. Alle Wahrnehmungen in der Dissoziation sind korrekt. Eine Tiefe ist erreicht, wenn die Zeichen auftauchen. Nicht alles tritt bei jedem auf, die Reihenfolge kann variieren.</p>';
		$tt = array( 1 => 'Tiefe 1: Selbstbeobachtung und Distanz', 2 => 'Tiefe 2: Blockade, Druck, Bedrohung', 3 => 'Tiefe 3: Aspekte, Beobachter, Wissen', 4 => 'Tiefe 4: Inkarnationen und Membran', 5 => 'Tiefe 5: aus der Hülle heraus' ); $c = 0;
		foreach ( mxdu_zeichen() as $z ) { if ( $z[0] !== $c ) { $c = $z[0]; $h .= '<h4>' . esc_html( $tt[ $c ] ) . '</h4>'; } $h .= '<label class="mxdu-zi"><input type="checkbox" data-zi="' . esc_attr( $z[1] ) . '"><span><b>' . esc_html( $z[2] ) . '</b><small>' . esc_html( $z[3] ) . '</small></span><em data-zd="' . esc_attr( $z[1] ) . '"></em></label>'; }
	} elseif ( 'angst' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Wie stark ist die Angst gerade, von 0 bis 10?</li><li>Bis 6 gehst du hindurch: benennen, ganz fühlen, Verantwortung übernehmen, Herz öffnen, weitermachen.</li><li>Ab 7 erdest du: Zurückholen, atmen, und gehst morgen mit einer kleineren Dosis wieder hin.</li></ol></div>'
			. '<div class="mxdu-ar"><input type="range" min="0" max="10" value="0" data-ar="v"><b data-ar="zahl">0</b></div><p class="mxdu-zone" data-ar="zone"></p><div class="mxdu-row"><button type="button" class="mxdz-b" data-ar="save">Eintragen</button><button type="button" class="mxdz-b s" data-zur="1">Zurückholen</button></div><p class="mxdu-hn" data-ar="hist"></p>';
	} elseif ( 'fehler' === $tool ) {
		foreach ( mxdu_fehler() as $f ) { $h .= '<div class="mxdu-fe"><b>' . esc_html( $f[0] ) . '</b><span><i>Was dahintersteckt:</i> ' . esc_html( $f[1] ) . '</span><span><i>Was du ändern kannst:</i> ' . esc_html( $f[2] ) . '</span></div>'; }
	} elseif ( 'startpunkt' === $tool ) {
		$h = '<div class="mxdu-row"><label>Wie denkst du meistens?<select data-sp="typ"><option value="">Bitte wählen</option><option value="wort">In Worten: eine innere Stimme spricht</option><option value="bild">In Bildern: ich sehe innere Bilder</option><option value="koerper">In Gefühlen und Körperempfindungen</option><option value="weiss">Weiß ich nicht</option></select></label>'
			. '<label>Wie lange schaffst du ohne Wort und Bild?<select data-sp="zeit"><option value="">Bitte wählen</option><option value="kaum">Kaum Sekunden</option><option value="30">Bis 30 Sekunden</option><option value="60">Bis 1 Minute</option><option value="180">1 bis 3 Minuten</option><option value="mehr">Mehr als 3 Minuten</option></select></label></div>'
			. '<button type="button" class="mxdz-b" data-sp="save">Startpunkt speichern</button><div class="mxdu-res" data-sp="res" hidden></div>';
	} elseif ( 'stich' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Stell dir drei Wecker am Tag oder nutze Wartezeiten.</li><li>Wenn du dran denkst, frag dich: Wo war ich gerade?</li><li>Tipp die Antwort an. Du siehst, wie oft du im Beobachter warst.</li></ol></div>'
			. '<div class="mxdu-row"><button type="button" class="mxdz-b s" data-st="w">Im Gedankenstrom</button><button type="button" class="mxdz-b s" data-st="k">Im Körper oder Raum</button><button type="button" class="mxdz-b s" data-st="b">Im Beobachter</button></div><p class="mxdu-hn" data-st="res"></p>';
	} elseif ( 'gemeinsam' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Such dir jeden Tag dieselbe Zeit, am besten 20 Uhr deiner Zeit.</li><li>Starte die Stille-Sitzung mit zehn Minuten und tipp danach „Ich war dabei“.</li><li>Du siehst, wie viele heute mit dir geübt haben.</li></ol></div>'
			. '<div class="mxdu-row"><button type="button" class="mxdz-b s" data-ugo="sitzung">Stille-Sitzung starten</button><button type="button" class="mxdz-b" data-gs="go">Ich war dabei</button></div><p class="mxdu-hn" data-gs="res"></p>';
	} elseif ( 'flux' === $tool ) {
		$h = '<div class="ub"><b>So geht es</b><ol><li>Such dir einen Tag in dieser Woche aus. Du kannst ihn nur einmal pro Woche wählen.</li><li>An diesem Tag übst du die Stille-Sitzung und richtest deine Absicht an FLUX.</li><li>Schreib danach in den Erkenntnissen auf, was passiert ist.</li></ol></div>'
			. '<div class="mxdu-row"><label>Dein Tag<select data-fl="tag"><option value="1">Montag</option><option value="2">Dienstag</option><option value="3">Mittwoch</option><option value="4">Donnerstag</option><option value="5">Freitag</option><option value="6">Samstag</option><option value="0">Sonntag</option></select></label><button type="button" class="mxdz-b" data-fl="go">Tag wählen</button></div><p class="mxdu-hn" data-fl="res"></p>';
	}
	return $h;
}
function mxdu_css() {
	return '<style>'
		. '.mxdz-k{flex-wrap:wrap}.mxdu-zb{margin-left:auto;padding:9px 14px;border-radius:12px;border:1px solid #7fb98a;background:#0f2a1a;color:#cfe9d4;font:inherit;font-weight:800;font-size:.9rem;cursor:pointer}'
		. '.mxdu-gl{margin:8px 2px 2px;font-size:.72rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#bcc9f5}.mxdu-l{max-height:78vh;overflow:auto}.mxdu-l button em.emp{background:#d9b95f;border-color:#d9b95f;color:#1a1405}.mxdu-l button small.neu{color:#d9b95f;font-weight:800}'
		. '.mxdu-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px!important}.mxdu-chips span{padding:2px 10px;border-radius:99px;background:#fff;border:1px solid #bcc9f5;color:#3b4fa0;font-size:.78rem;font-weight:700}.mxdu-chips span.n{background:#d9b95f;border-color:#d9b95f;color:#1a1405}'
		. '.mxdu-d .ub ol{margin:4px 0 0 18px;padding:0}.mxdu-d .ub li{margin:0 0 5px;line-height:1.45}.mxdu-tipp{margin:8px 0!important;font-size:.92rem}.mxdu-hn{font-size:.85rem;color:#3b4fa0;margin:6px 0 0!important}'
		. '.mxdu-tm{margin:10px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.mxdu-tm select,.mxdu-row select{padding:8px 10px;border-radius:10px;border:1px solid #8aa0d8;background:#fff;color:#1a1740;font:inherit}'
		. '.mxdu-big{font-size:2.6rem;font-weight:800;color:#2b3a86;text-align:center;margin:6px 0;font-variant-numeric:tabular-nums}.mxdu-lab{flex:1 1 100%;text-align:center;color:#3b4fa0;font-weight:700;min-height:1.3em}.mxdu-bar{flex:1 1 100%;height:10px;border-radius:99px;background:#e8edff;border:1px solid #bcc9f5;overflow:hidden}.mxdu-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#8aa0d8,#d9b95f)}'
		. '.mxdu-tm .mxdu-big{flex:1 1 100%;margin:0}.mxdu-act{margin:8px 0 0}.mxdu-row{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;margin:8px 0}.mxdu-row label{display:flex;flex-direction:column;gap:4px;font-size:.85rem;color:#3b4fa0;font-weight:700}'
		. '.mxdu-tap{display:block;width:100%;min-height:130px;margin:8px 0;border-radius:18px;border:2px solid #d9b95f;background:#120c2e;color:#fff;font:inherit;font-size:1.6rem;font-weight:800;cursor:pointer;touch-action:manipulation}.mxdu-tap:active{background:#2b1f6e}'
		. '.mxdu-res{margin:10px 0;padding:12px;border-radius:12px;background:#fff;border:1px solid #7fb98a;line-height:1.5}.mxdu-hist{display:grid;gap:4px;font-size:.88rem}.mxdu-hist div{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:6px;padding:5px 8px;border-radius:8px;background:#fff;border:1px solid #bcc9f5}.mxdu-hist div.h{background:none;border:0;font-weight:800;color:#3b4fa0}'
		. '.mxdu-fuehr{min-height:2.6em;text-align:center;font-size:1.1rem;color:#2b3a86;font-weight:700;transition:opacity 1.5s}.mxdu-zi{display:flex;gap:10px;align-items:flex-start;padding:8px 10px;margin:0 0 5px;border-radius:10px;background:#fff;border:1px solid #bcc9f5;cursor:pointer}.mxdu-zi input{margin-top:4px;flex:none;width:20px;height:20px}.mxdu-zi span{flex:1}.mxdu-zi b{display:block}.mxdu-zi small{display:block;color:#3b4fa0}.mxdu-zi em{flex:none;font-style:normal;font-size:.75rem;color:#3b4fa0}'
		. '.mxdu-ar{display:flex;align-items:center;gap:12px;margin:8px 0}.mxdu-ar input{flex:1;height:34px}.mxdu-ar b{font-size:2rem;color:#2b3a86;min-width:2ch;text-align:center}.mxdu-zone{padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;font-weight:700}.mxdu-zone.g{border-color:#7fb98a}.mxdu-zone.o{border-color:#d9b95f}.mxdu-zone.r{border-color:#c0504d}'
		. '.mxdu-fe{padding:10px 12px;margin:0 0 8px;border-radius:12px;background:#fff;border:1px solid #bcc9f5}.mxdu-fe b{display:block;color:#2b3a86}.mxdu-fe span{display:block;margin-top:3px;line-height:1.45}.mxdu-fe i{font-style:normal;font-weight:700;color:#3b4fa0}'
		. '.mxdu-sc .mxdu-glas{height:14px;border-radius:99px;background:#fff;border:1px solid #bcc9f5;overflow:hidden;margin:6px 0}.mxdu-sc .mxdu-glas i{display:block;height:100%;width:0;background:linear-gradient(90deg,#8aa0d8,#d9b95f)}.mxdu-zl{font-size:.92rem}.mxdu-lt{list-style:none;margin:8px 0;padding:0;display:grid;gap:4px}.mxdu-lt li{display:flex;gap:8px;padding:5px 10px;border-radius:10px;background:#fff;border:1px solid #bcc9f5;font-size:.92rem}.mxdu-lt li.ok{border-color:#7fb98a;background:#eaf6ec}.mxdu-lt li span{flex:none;width:1.2em;text-align:center}'
		. '.mxdu-az{padding:8px 12px;margin:0 0 8px;border-radius:12px;background:#fff7e0;border:1px solid #d9b95f;font-weight:700}.mxdu-zl2{margin:8px 0 0}.mxdu-zl2 div{display:flex;gap:10px;padding:3px 0;font-size:.9rem}.mxdu-zl2 b{flex:none;width:6.5em;color:#2b3a86}'
		. '.mxdu-ov{position:fixed;inset:0;z-index:99999;background:rgba(5,3,15,.92);display:flex;align-items:center;justify-content:center;padding:14px}.mxdu-ov[hidden]{display:none}.mxdu-ov .box{width:min(560px,100%);max-height:94vh;overflow:auto;padding:22px 20px;border-radius:22px;background:#0b0818;border:1.5px solid #7fb98a;color:#fff;text-align:center}.mxdu-ov h3{margin:0 0 6px;color:#9fe0ad}.mxdu-ov .sch{font-size:1.5rem;font-weight:800;margin:14px 0}.mxdu-ov .tx{font-size:1.05rem;line-height:1.5;color:#e8edff}.mxdu-ov .bt{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:16px}'
		. '@media(max-width:760px){.mxdz-p[data-p=lp] .mxdz-l{flex-direction:column;overflow:visible}.mxdz-p[data-p=lp] .mxdz-2>div:last-child{display:none}.mxdz-p[data-p=lp].dt .mxdz-2>div:last-child{display:block}.mxdz-p[data-p=lp].dt .mxdz-l{display:none}.mxdz-p[data-p=lp].dt .mxdu-back{display:inline-block;margin:0 0 10px}.mxdz-p[data-p=ue] .mxdz-l{flex-direction:column;overflow:visible}.mxdz-p[data-p=ue] .mxdz-l button{flex:1 1 auto}.mxdz-p[data-p=ue] .mxdz-2>div:last-child{display:none}.mxdz-p[data-p=ue].dt .mxdz-2>div:last-child{display:block}.mxdz-p[data-p=ue].dt .mxdz-l{display:none}.mxdz-p[data-p=ue] .mxdu-back{display:none}.mxdz-p[data-p=ue].dt .mxdu-back{display:inline-block;margin:0 0 10px}.mxdu-zb{padding:7px 10px;font-size:.8rem}}'
		. '.mxdu-back{display:none}@media(min-width:761px){.mxdu-l{position:sticky;top:8px}}</style>';
}
function mxdu_panel_html() {
	$g = mxdu_gruppen(); $kat = mxdu_katalog(); $h = mxdu_css() . '<div class="mxdz-p" data-p="ue"><div class="mxdz-2"><div class="mxdz-l mxdu-l" data-ul="1">';
	$cur = '';
	foreach ( $kat as $e ) {
		if ( $e['g'] !== $cur ) { $cur = $e['g']; $h .= '<div class="mxdu-gl">' . esc_html( $g[ $cur ] ) . '</div>'; }
		$h .= '<button type="button" data-ue="' . esc_attr( $e['id'] ) . '"><em>&bull;</em><span class="t">' . esc_html( $e['t'] ) . '</span><small data-uc="' . esc_attr( $e['id'] ) . '"' . ( $e['neu'] ? ' class="neu">Neu' : '>' ) . '</small></button>';
	}
	$h .= '</div><div><button type="button" class="mxdz-b s mxdu-back" data-uback="1">&larr; Alle Übungen</button>';
	$first = true; foreach ( $kat as $e ) { $h .= str_replace( 'class="mxdz-d mxdu-d"', 'class="mxdz-d mxdu-d' . ( $first ? ' an' : '' ) . '"', mxdu_detail( $e, 0 ) ); $first = false; }
	return $h . '</div></div></div>';
}
function mxdu_zeitleiter_html() {
	$h = '<div class="mxdz-c"><h3>Die Zeitleiter</h3><p>Was mit der reinen Zeit passiert, aus unserer Erfahrung:</p><div class="mxdu-zl2">';
	foreach ( mxdu_zeitleiter() as $z ) { $h .= '<div><b>' . esc_html( $z[0] ) . '</b><span>' . esc_html( $z[1] ) . '</span></div>'; }
	return $h . '</div></div>';
}
function mxdu_script() {
	$c = array(); foreach ( mxdu_katalog() as $e ) { $c[ $e['id'] ] = array( 'm' => $e['m'], 'ph' => $e['ph'], 's' => $e['stufe'], 'tool' => $e['tool'], 'tags' => $e['tags'] ); }
	$tt = mxdu_t(); $d = array( 'aj' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxdu' ), 'c' => $c, 't' => mxdu_pub( $tt ), 'v' => mxdu_view( $tt ), 'start0' => mxdu_start(), 'zeich' => array_map( function ( $z ) { return $z[1]; }, mxdu_zeichen() ) );
	$ov = '<div class="mxdu-ov" id="mxdu-ov" hidden><div class="box"><h3>Zurückholen</h3><div class="sch" data-ov="sch"></div><div class="tx" data-ov="tx"></div><div class="bt" data-ov="bt"></div></div></div>';
	return $ov . '<script>' . str_replace( '__D__', wp_json_encode( $d ), mxdu_js() ) . '</script>';
}
function mxdu_js() {
	return <<<'JS'
(function(){
var R=document.getElementById("mxdz");if(!R||R.mu)return;R.mu=1;
var D=__D__;
function $$(s,e){return Array.prototype.slice.call((e||R).querySelectorAll(s))}
function q(s,e){return (e||R).querySelector(s)}
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function ymd(){var d=new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}
function fmt(s){s=Math.max(0,Math.round(s));return ("0"+Math.floor(s/60)).slice(-2)+":"+("0"+(s%60)).slice(-2)}
function mob(){return window.matchMedia("(max-width:760px)").matches}
function post(o){var f=new FormData();f.append("action","mxdu");f.append("_ajax_nonce",D.n);f.append("d",ymd());for(var k in o)f.append(k,o[k]);return fetch(D.aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}
function save(o,cb){return post(o).then(function(j){if(j&&j.success){D.t=j.data.t;D.v=j.data.v;render();if(cb)cb(j.data)}else{alert(j&&j.data?j.data:"Das hat nicht geklappt.")}}).catch(function(){alert("Keine Verbindung. Bitte noch einmal.")})}
var P=q("[data-p=ue]");
function sel(id,open){$$("[data-ue]").forEach(function(b){b.classList.toggle("an",b.dataset.ue===id)});$$("[data-ud]").forEach(function(d){d.classList.toggle("an",d.dataset.ud===id)});if(open&&mob()&&P){P.classList.add("dt");R.scrollIntoView({block:"start"})}}
function W(id){return q('[data-ud="'+id+'"]')}
var tabb=q('.mxdz-t [data-t="ue"]');if(tabb)tabb.addEventListener("click",function(){if(P)P.classList.remove("dt")});
$$("[data-ue]").forEach(function(b){b.addEventListener("click",function(){sel(b.dataset.ue,true)})});
$$("[data-uback]").forEach(function(b){b.addEventListener("click",function(){if(P)P.classList.remove("dt");R.scrollIntoView({block:"start"})})});
$$("[data-ugo]").forEach(function(b){b.addEventListener("click",function(){if(tabb)tabb.click();sel(b.dataset.ugo,true);R.scrollIntoView({behavior:"smooth",block:"start"})})});
/* Klang und Timer */
var AC=null,run=null;
function ctx(){try{if(!AC){var C=window.AudioContext||window.webkitAudioContext;if(C)AC=new C()}if(AC&&AC.state==="suspended")AC.resume()}catch(e){}return AC}
function gong(n){var a=ctx();if(!a)return;n=n||1;for(var i=0;i<n;i++){(function(i){var t0=a.currentTime+i*1.8;[196,392,590].forEach(function(f,j){var o=a.createOscillator(),g=a.createGain();o.type="sine";o.frequency.value=f;g.gain.setValueAtTime(0.0001,t0);g.gain.exponentialRampToValueAtTime(j?0.08:0.25,t0+0.03);g.gain.exponentialRampToValueAtTime(0.0001,t0+(j?2.2:4));o.connect(g);g.connect(a.destination);o.start(t0);o.stop(t0+4.2)})})(i)}}
function stopRun(done){if(!run)return;clearInterval(run.iv);try{if(run.wl)run.wl.release()}catch(e){}var r=run;run=null;r.ui.start.hidden=false;r.ui.stop.hidden=true;if(done){gong(2);r.ui.lab.textContent="Fertig. Komm langsam zurück: Füße spüren, Hände bewegen, tief ausatmen.";r.ui.time.textContent="00:00";r.ui.bar.style.width="100%";if(r.fin)r.fin()}else{r.ui.lab.textContent="";r.ui.bar.style.width="0"}}
function runTimer(ui,total,ph,fin,tick){if(run)stopRun(false);ctx();var t0=Date.now(),pi=-1,bounds=[],acc=0;if(ph&&ph.length){ph.forEach(function(p){acc+=p[1];bounds.push(acc)});total=acc}run={ui:ui,fin:fin,iv:0,wl:null};try{if(navigator.wakeLock){navigator.wakeLock.request("screen").then(function(w){if(run)run.wl=w;else w.release()}).catch(function(){})}}catch(e){}ui.start.hidden=true;ui.stop.hidden=false;gong(1);
function upd(){var e=(Date.now()-t0)/1000;if(e>=total){stopRun(true);return}ui.time.textContent=fmt(total-e);ui.bar.style.width=(e/total*100)+"%";if(ph&&ph.length){var i=0;while(i<bounds.length&&e>=bounds[i])i++;if(i!==pi){if(pi>=0)gong(1);pi=i;ui.lab.textContent=ph[i][0]}}if(tick)tick(e)}
upd();run.iv=setInterval(upd,250)}
/* Timer für die Übungen */
$$("[data-tm]").forEach(function(box){var id=box.dataset.tm,c=D.c[id]||{},m=c.m||[],ph=c.ph||[],sl=null;if(!m.length&&!ph.length)return;
if(!ph.length&&m.length>1){sl=el("select");m.forEach(function(x){var o=el("option","",x+" Minuten");o.value=x;sl.appendChild(o)});box.appendChild(sl)}
var st=el("button","mxdz-b",ph.length?"Timer mit Phasen starten":(m.length===1?"Timer starten ("+m[0]+" Min.)":"Timer starten"));st.type="button";var sp=el("button","mxdz-b s","Beenden");sp.type="button";sp.hidden=true;
var tm=el("div","mxdu-big",""),lab=el("div","mxdu-lab",""),bar=el("div","mxdu-bar"),bi=el("i");bar.appendChild(bi);
box.appendChild(st);box.appendChild(sp);box.appendChild(tm);box.appendChild(lab);box.appendChild(bar);
var tot0=ph.length?ph.reduce(function(a,p){return a+p[1]},0):(m[0]||0)*60;tm.textContent=fmt(tot0);
if(sl)sl.addEventListener("change",function(){tm.textContent=fmt(+sl.value*60)});
st.addEventListener("click",function(){var tot=ph.length?0:(sl?+sl.value:m[0])*60;runTimer({start:st,stop:sp,lab:lab,time:tm,bar:bi},tot,ph,null)});
sp.addEventListener("click",function(){stopRun(false)})});
$$("[data-uli]").forEach(function(b){b.addEventListener("click",function(){var id=b.dataset.uli;save({act:"ue",id:id},function(d){var n=q('[data-uldone="'+id+'"]');if(n)n.textContent="Eingetragen."+(d.msg?" "+d.msg:"")})})});
/* Gedanken-Zähler */
(function(){var Wz=W("zaehler");if(!Wz)return;var g=function(n){return q('[data-z="'+n+'"]',Wz)};var pts=[],T=0,iv=0,t0=0,act=false;
function tick(){var e=(Date.now()-t0)/1000;if(e>=T){fin(true);return}g("time").textContent=fmt(T-e)}
function fin(done){clearInterval(iv);if(!act)return;act=false;g("run").hidden=true;g("setup").hidden=false;if(!done)return;gong(2);var a=[0].concat(pts,[T]),mx=0;for(var i=1;i<a.length;i++){if(a[i]-a[i-1]>mx)mx=a[i]-a[i-1]}var n=pts.length,gp=Math.round(mx);
var prev=D.v.last;save({act:"z",dur:T,n:n,g:gp},function(){var r=g("res");r.hidden=false;var s="Gedanken: "+n+" · pro Minute: "+(n/(T/60)).toFixed(1)+" · längste Lücke: "+gp+" Sekunden.";if(prev){var dp=prev.n/(prev.dur/60),dn=n/(T/60);s+=" Letztes Mal: "+prev.n+" Gedanken in "+prev.dur+" s, Lücke "+prev.g+" s. "+(dn<dp?"Weniger Gedanken pro Minute: Das ist Fortschritt.":(gp>prev.g?"Die Lücke ist länger geworden.":"Bleib dran, es schwankt von Tag zu Tag."))}r.textContent=s})}
g("go").addEventListener("click",function(){ctx();T=+g("dur").value;pts=[];act=true;t0=Date.now();g("setup").hidden=true;g("run").hidden=false;g("res").hidden=true;g("n").textContent="0";g("time").textContent=fmt(T);gong(1);iv=setInterval(tick,250)});
g("tap").addEventListener("click",function(){if(!act)return;pts.push((Date.now()-t0)/1000);g("n").textContent=pts.length});
g("stop").addEventListener("click",function(){fin(false)});
document.addEventListener("keydown",function(e){if(act&&e.code==="Space"&&Wz.classList.contains("an")){e.preventDefault();g("tap").click()}})})();
/* Stille-Sitzung mit ausblendender Führung */
(function(){var Ws=W("sitzung");if(!Ws)return;var g=function(n){return q('[data-s="'+n+'"]',Ws)};
var L=[[0,"Setz dich aufrecht hin. Augen offen oder geschlossen. Kein Wort, kein Bild."],[20,"Kommt ein Gedanke, blinzle ihn weg und bleib in der Weite."],[60,"Nicht kämpfen. Weite im Blick, Weite im Kopf."],[140,"Spür den ganzen Körper auf einmal."],[300,"Bleib."],[600,"Bleib."]];
var shown=-1,hide=0;
g("go").addEventListener("click",function(){var T=+g("dur").value*60;g("setup").hidden=true;g("run").hidden=false;g("done").textContent="";shown=-1;
runTimer({start:g("go"),stop:g("stop"),lab:el("i"),time:g("time"),bar:g("bar")},T,null,function(){g("setup").hidden=false;g("run").hidden=true;g("line").textContent="";g("done").textContent="Fertig. Komm langsam zurück: Füße spüren, Hände bewegen, Datum und Ort sagen."},function(e){var i=-1;for(var k=0;k<L.length;k++){if(e>=L[k][0]&&L[k][0]<T-25)i=k}if(i>shown){shown=i;g("line").style.opacity=1;g("line").textContent=L[i][1];clearTimeout(hide);hide=setTimeout(function(){g("line").style.opacity=0},9000)}})});
g("stop").addEventListener("click",function(){stopRun(false);g("setup").hidden=false;g("run").hidden=true;g("line").textContent=""});
g("go").hidden=false})();
/* Abruf-Zeit */
(function(){var Wa=W("abruf");if(!Wa)return;var g=function(n){return q('[data-a="'+n+'"]',Wa)},t0=0,iv=0;
g("go").addEventListener("click",function(){t0=Date.now();g("go").hidden=true;g("in").hidden=false;g("time").hidden=false;g("res").textContent="";iv=setInterval(function(){g("time").textContent=Math.round((Date.now()-t0)/1000)+" s"},250)});
g("in").addEventListener("click",function(){clearInterval(iv);var s=Math.max(1,Math.round((Date.now()-t0)/1000));g("go").hidden=false;g("in").hidden=true;g("time").hidden=true;save({act:"abruf",s:s},function(){g("res").textContent="Abruf-Zeit: "+s+" Sekunden. Dein Bestwert: "+D.v.abbest+" Sekunden. Das Ziel ist unter 30."})})})();
/* Zeichen-Atlas */
$$("[data-zi]").forEach(function(c){c.addEventListener("change",function(){save({act:"zei",id:c.dataset.zi,on:c.checked?1:0})})});
/* Angst-Regler */
(function(){var Wr=W("angst");if(!Wr)return;var g=function(n){return q('[data-ar="'+n+'"]',Wr)};
function zone(v){var z=g("zone");if(v<=3){z.className="mxdu-zone g";z.textContent="Ruhig. Übe weiter."}else if(v<=6){z.className="mxdu-zone o";z.textContent="Spürbar. Das ist der Anker: benennen, ganz fühlen, Verantwortung übernehmen, Herz öffnen, weitermachen."}else{z.className="mxdu-zone r";z.textContent="Zu viel auf einmal. Jetzt erden, nicht weitermachen. Morgen gehst du mit einer kleineren Dosis wieder hin."}}
g("v").addEventListener("input",function(){g("zahl").textContent=g("v").value;zone(+g("v").value)});zone(0);
g("save").addEventListener("click",function(){var v=+g("v").value;save({act:"ang",v:v},function(){if(v>=7)zur()})})})();
/* Startpunkt */
(function(){var Wp=W("startpunkt");if(!Wp)return;var g=function(n){return q('[data-sp="'+n+'"]',Wp)};
g("save").addEventListener("click",function(){var ty=g("typ").value,ze=g("zeit").value;if(!ty||!ze){alert("Bitte beides auswählen.");return}save({act:"st",typ:ty,zeit:ze},function(d){if(d.t.st&&d.t.st.start>D.start0){var r=g("res");r.hidden=false;r.textContent="Gespeichert. Die Stufen bis "+d.t.st.start+" sind für dich geöffnet. Die Seite lädt neu."; setTimeout(function(){location.reload()},1800)}})})})();
/* Stichprobe, Gemeinsame Stille, FLUX */
$$("[data-st]").forEach(function(b){if(b.dataset.st==="res")return;b.addEventListener("click",function(){save({act:"stp",k:b.dataset.st})})});
(function(){var Wg=W("gemeinsam");if(!Wg)return;q('[data-gs="go"]',Wg).addEventListener("click",function(){save({act:"gs"})})})();
(function(){var Wf=W("flux");if(!Wf)return;q('[data-fl="go"]',Wf).addEventListener("click",function(){save({act:"fl",tag:q('[data-fl="tag"]',Wf).value})})})();
/* Zurückholen */
var OV=document.getElementById("mxdu-ov");
var TG=["Sonntag","Montag","Dienstag","Mittwoch","Donnerstag","Freitag","Samstag"],MO=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
function zur(){var S=[["Füße spüren","Drück beide Füße fest auf den Boden. Spür den Boden und den Sitz unter dir."],["Fünf Dinge sehen","Nenne laut fünf Dinge, die du siehst."],["Vier Dinge fühlen","Nenne vier Dinge, die du fühlst: Kleidung, Hände, Luft, Sitz."],["Drei Dinge hören","Nenne drei Dinge, die du hörst."],["Zwei Dinge riechen","Nenne zwei Dinge, die du riechst. Mit der Hand an der Nase."],["Eins schmecken","Trink einen Schluck Wasser oder iss etwas. Schmeck es."],["Hände und Atem","Beweg die Hände und die Zehen. Atme lang aus, länger als ein."],["Datum und Ort","Sag laut, wo du bist und welcher Tag heute ist."]];var i=0;
function show(){var b=q('[data-ov="bt"]',OV),s=q('[data-ov="sch"]',OV),t=q('[data-ov="tx"]',OV);b.innerHTML="";OV.hidden=false;
if(i<S.length){s.textContent=(i+1)+" von "+S.length+": "+S[i][0];var tx=S[i][1];if(i===S.length-1){var d=new Date();tx+=" Heute ist "+TG[d.getDay()]+", der "+d.getDate()+". "+MO[d.getMonth()]+" "+d.getFullYear()+"."}t.textContent=tx;var w=el("button","mxdz-b","Weiter");w.type="button";w.onclick=function(){i++;show()};b.appendChild(w)}
else{s.textContent="Du bist zurück.";t.textContent="Bleib noch einen Moment sitzen. Wenn es heftig war, nimm dir eine Auszeit von der Dissoziation.";[["1 Tag",1],["2 Tage",2],["3 Tage",3]].forEach(function(a){var x=el("button","mxdz-b s","Auszeit: "+a[0]);x.type="button";x.onclick=function(){save({act:"az",tage:a[1]},function(){OV.hidden=true})};b.appendChild(x)});var c=el("button","mxdz-b","Fertig");c.type="button";c.onclick=function(){OV.hidden=true};b.appendChild(c);var cg=el("button","mxdz-b s","Mit Cognitus sprechen");cg.type="button";cg.onclick=function(){OV.hidden=true;var bb=q('.mxdz-t [data-t="sp"]');if(bb)bb.click()};b.appendChild(cg)}}
show()}
$$("[data-zur]").forEach(function(b){b.addEventListener("click",zur)});
/* Lehrplan: Kapitel und Lektionen */
(function(){var L=q("[data-p=lp]");if(!L)return;var tb=q('.mxdz-t [data-t="lp"]');if(tb)tb.addEventListener("click",function(){L.classList.remove("dt")});
$$("[data-lp]",L).forEach(function(b){b.addEventListener("click",function(){$$("[data-lp]",L).forEach(function(x){x.classList.toggle("an",x===b)});$$("[data-lpd]",L).forEach(function(d){d.classList.toggle("an",d.dataset.lpd===b.dataset.lp)});if(mob()){L.classList.add("dt");R.scrollIntoView({block:"start"})}})});
$$("[data-lpback]",L).forEach(function(b){b.addEventListener("click",function(){L.classList.remove("dt");R.scrollIntoView({block:"start"})})})})();
/* Anzeige aus den Daten */
function render(){var v=D.v,t=D.t,i;
$$("[data-v=glas]").forEach(function(e){e.textContent=v.glas});$$("[data-v=best]").forEach(function(e){e.textContent=v.best});$$("[data-v=n]").forEach(function(e){e.textContent=v.n});
$$("[data-v=glasbar]").forEach(function(e){e.style.width=Math.min(100,v.glas/60*100)+"%"});
v.leiter.forEach(function(l){$$('[data-lt="'+l.k+'"]').forEach(function(e){e.classList.toggle("ok",!!l.ok);e.firstChild.textContent=l.ok?"✓":"○"})});
var az=q("[data-az]");if(az){var rest=t.az*1000-Date.now();if(t.az&&rest>0){var d=new Date(t.az*1000);az.hidden=false;az.textContent="Auszeit bis "+d.getDate()+"."+(d.getMonth()+1)+". Die Übungen pausieren, bis du wieder bereit bist. ";var b=el("button","mxdz-b s","Auszeit beenden");b.type="button";b.onclick=function(){save({act:"az",tage:0})};az.appendChild(b)}else{az.hidden=true}}
var h=q('[data-z="hist"]');if(h){h.innerHTML="";if(!v.hist.length){h.textContent="Noch keine Messung."}else{var hd=el("div","h");["Datum","Dauer","Gedanken","Längste Lücke"].forEach(function(x){hd.appendChild(el("span","",x))});h.appendChild(hd);v.hist.slice().reverse().forEach(function(s){var r=el("div");[s.d.slice(8)+"."+s.d.slice(5,7)+".",Math.round(s.dur/60*10)/10+" Min.",s.n+" ("+(s.n/(s.dur/60)).toFixed(1)+"/Min.)",s.g+" s"].forEach(function(x){r.appendChild(el("span","",x))});h.appendChild(r)})}}
$$("[data-zi]").forEach(function(c){var id=c.dataset.zi;c.checked=!!t.zei[id];var e=q('[data-zd="'+id+'"]');if(e)e.textContent=t.zei[id]?t.zei[id].slice(8)+"."+t.zei[id].slice(5,7)+".":""});
var ah=q('[data-ar="hist"]');if(ah)ah.textContent=t.ang.length?"Zuletzt eingetragen: "+t.ang.map(function(a){return a.v}).join(", "):"";
var sr=q('[data-st="res"]');if(sr){var s=v.stpheute;sr.textContent="Heute: "+s[0]+" im Gedankenstrom, "+s[1]+" im Körper oder Raum, "+s[2]+" im Beobachter."+(v.beob7!==null?" Letzte 7 Tage: "+v.beob7+" Prozent im Beobachter.":"")}
var gr=q('[data-gs="res"]');if(gr)gr.textContent=v.gs?"Heute haben "+v.gs+(v.gs===1?" Person":" Personen")+" im Kurs mit geübt."+(v.gsich?" Du warst dabei.":""):"Heute hat noch niemand eingetragen. Sei die erste Stille.";
var fr=q('[data-fl="res"]');if(fr){if(t.fl&&t.fl.woche===v.woche){fr.textContent="Diese Woche: "+TG[t.fl.tag]+". Du kannst erst nächste Woche neu wählen."}else{fr.textContent="Diese Woche hast du noch keinen Tag gewählt."}}
var ar=q('[data-a="res"]');if(ar&&v.abbest!==null&&!ar.textContent)ar.textContent="Dein Bestwert: "+v.abbest+" Sekunden ("+v.abn+" Messungen).";
var sp=W("startpunkt");if(sp&&t.st&&t.st.typ){q('[data-sp="typ"]',sp).value=t.st.typ;q('[data-sp="zeit"]',sp).value=t.st.zeit}
var em=(t.st&&t.st.emp)||[];$$("[data-ue]").forEach(function(b){var id=b.dataset.ue,e=b.querySelector("em"),sm=b.querySelector("small");var isE=em.indexOf(id)>=0;e.textContent=isE?"★":"•";e.className=isE?"emp":"";var n=t.ue[id];if(n){sm.textContent="✓ "+n+"×";sm.className=""}else if(sm.dataset.uc&&D.c[id]&&D.c[id].neu){}})
var rp=q('[data-sp="res"]',sp||R);if(sp&&rp&&t.st&&t.st.typ&&rp.hidden&&em.length){rp.hidden=false;rp.textContent="Für dich empfohlen (mit ★ markiert): "+em.map(function(id){var b=q('[data-ue="'+id+'"] .t');return b?b.textContent:id}).join(", ")+". Dein Einstieg: Stufe "+t.st.start+"."}}
render();
})();
JS;
}

/** Zusätze zu den Übungstexten der Kurs-Stufen (Index = Stufe) */
function mxdu_zusatz() {
	return array(
		1 => 'Wo du nicht übst: nicht beim Autofahren und nicht an Maschinen. Zu Fuß beim Spazieren, beim Einkaufen und im Café ist dagegen der optimale Raum, weil alle Sinne belegt sind.',
		3 => 'Wird es zäh oder verkrampft, wechsle zum Lassen: Stopp eine Minute, dann öffnest du innerlich die Hände und bleibst in der Weite.',
		5 => 'Klappt das Wegblinzeln nicht, probiere Wort-Sättigung, Phat oder den Gegenstand (Reiter Übungen).',
		8 => 'Alternative ohne Lichtpunkt: einen Gegenstand fokussieren, zum Beispiel eine Tasse auf dem Tisch oder einen Vorhang, fünf bis zehn Minuten extrem genau ansehen (Reiter Übungen).',
	);
}
/** Reiter Lehrplan: nur Kapitel und Lektionen der Academy, rechts eine Infokarte (worum es geht), keine Links */
function mxdu_lehrplan_panel() {
	if ( ! function_exists( 'mxacd_c_dissoziation' ) ) { return ''; }
	$c = mxacd_c_dissoziation(); if ( empty( $c['gruppen'] ) || ! is_array( $c['gruppen'] ) ) { return ''; }
	$l = ''; $d = ''; $n = 0;
	foreach ( $c['gruppen'] as $g ) {
		$l .= '<div class="mxdu-gl">' . esc_html( $g[0] ) . '</div>';
		foreach ( $g[1] as $x ) {
			$n++; $p = ( ! empty( $x['p'][0] ) ) ? $x['p'][0] : '';
			$l .= '<button type="button" data-lp="' . $n . '"' . ( 1 === $n ? ' class="an"' : '' ) . '><em>' . $n . '</em><span class="t">' . esc_html( $x['t'] ) . '</span></button>';
			$d .= '<div class="mxdz-d' . ( 1 === $n ? ' an' : '' ) . '" data-lpd="' . $n . '"><div class="mxdz-c"><p class="mxdu-chips"><span>' . esc_html( $g[0] ) . '</span><span>Lektion ' . $n . '</span></p><h3>' . esc_html( $x['t'] ) . '</h3><p>' . esc_html( $p ) . '</p></div></div>';
		}
	}
	return '<div class="mxdz-p" data-p="lp"><div class="mxdz-2"><div class="mxdz-l mxdu-l">' . $l . '</div><div><button type="button" class="mxdz-b s mxdu-back" data-lpback="1">&larr; Alle Lektionen</button>' . $d . '</div></div></div>';
}
