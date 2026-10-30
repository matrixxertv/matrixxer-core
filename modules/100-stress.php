<?php
/**
 * Stress-Training (Reiter "Stress" in Relax): Stress-Check, persönlicher 4-Wochen-Plan (einmal von der KI geschrieben),
 * tägliche Mini-Routine zum Abhaken und wöchentliche Bewertung mit zwei Reglern. Zuerst nur für die Administratorin sichtbar.
 * Prefix mxst_
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxst_sichtbar() { return is_user_logged_in() && current_user_can( 'manage_options' ); }

function mxst_fragen() {
	// typ: m = Mehrfachauswahl, e = eine Antwort
	return array(
		'q1' => array( 'Auslöser', 'Was löst bei dir am häufigsten Stress aus?', 'm', array( 'zeitdruck' => 'Zeitdruck und Termine', 'viel' => 'Viele Aufgaben gleichzeitig', 'konflikt' => 'Konflikte und Kritik', 'erwartung' => 'Erwartungen anderer', 'anspruch' => 'Eigene Ansprüche und Perfektionismus', 'gruebeln' => 'Grübeln und Gedankenkreisen', 'sorgen' => 'Sorgen (Geld, Zukunft, Gesundheit)', 'reiz' => 'Reizüberflutung (Lärm, Handy, Menschen)', 'kontrolle' => 'Unsicherheit und Kontrollverlust', 'ploetzlich' => 'Unerwartete oder plötzlich auftauchende Situationen und Ereignisse' ) ),
		'q2' => array( 'Auslöser', 'Wann ist es am stärksten?', 'e', array( 'morgens' => 'Morgens', 'tags' => 'Tagsüber', 'abends' => 'Abends', 'nachts' => 'Nachts und beim Einschlafen', 'wechselt' => 'Das wechselt' ) ),
		'q3' => array( 'Auslöser', 'Wie oft gerätst du in Stress?', 'e', array( 'selten' => 'Ein- bis zweimal pro Woche', 'mehrmals' => 'Mehrmals pro Woche', 'taeglich' => 'Fast täglich', 'dauer' => 'Eigentlich dauerhaft' ) ),
		'q4' => array( 'Deine Reaktion', 'Wie zeigt sich Stress in deinem Körper?', 'm', array( 'herz' => 'Herzklopfen', 'atem' => 'Schnelle oder flache Atmung', 'verspannt' => 'Verspannungen (Nacken, Kiefer, Schultern)', 'magen' => 'Magen und Verdauung', 'kopf' => 'Kopfschmerzen', 'schlaf' => 'Schlafprobleme', 'erschoepft' => 'Erschöpfung', 'nichts' => 'Kaum körperlich' ) ),
		'q5' => array( 'Deine Reaktion', 'Wie reagierst du in Gefühlen und Verhalten?', 'm', array( 'reizbar' => 'Reizbar und gereizt', 'blockiert' => 'Überfordert oder wie blockiert', 'rueckzug' => 'Rückzug und Abschotten', 'unruhe' => 'Innere Unruhe, ich kann nicht abschalten', 'wut' => 'Wut', 'traurig' => 'Traurigkeit oder Weinen', 'funktion' => 'Ich funktioniere und spüre mich kaum' ) ),
		'q6' => array( 'Deine Reaktion', 'Wie lange brauchst du, um dich nach Stress zu beruhigen?', 'e', array( 'min' => 'Wenige Minuten', 'std' => 'Ein bis zwei Stunden', 'tag' => 'Den Rest des Tages', 'tage' => 'Mehrere Tage' ) ),
		'q7' => array( 'Dein Plan', 'Wie viel Zeit hast du pro Tag für dich?', 'e', array( '5' => 'Etwa 5 Minuten', '10' => 'Etwa 10 Minuten', '20' => 'Etwa 20 Minuten', '30' => '30 Minuten oder mehr' ) ),
		'q8' => array( 'Dein Plan', 'Was magst du? (nur das kommt in deinen Plan)', 'm', array( 'atmen' => 'Atemübungen', 'meditation' => 'Meditation', 'bewegung' => 'Bewegung (Spaziergang, Dehnen, Powermoves)', 'schreiben' => 'Schreiben im Logbuch', 'alltag' => 'Kleine Übungen im Alltag' ) ),
		'q9' => array( 'Dein Plan', 'Soll Bewegung oder Training im Plan sein?', 'e', array( 'ja' => 'Ja, gern auch richtiges Training', 'leicht' => 'Nur leicht (Spaziergang, Dehnen)', 'nein' => 'Nein, lieber ohne' ) ),
	);
}
function mxst_regler_liste() { return array( 'u' => 'Wie gut behalte ich bei Druck den Überblick?', 'e' => 'Wie gut kann ich meine Emotionen regulieren?', 'r' => 'Wie schnell finde ich nach Stress zurück zur Ruhe?', 'g' => 'Wie gelassen fühle ich mich insgesamt?' ); }
function mxst_lebensbereiche() { return array( 'Beruf und Arbeit', 'Partnerschaft und Familie', 'Zwischenmenschliche Konflikte', 'Wenn mehrere Dinge gleichzeitig von mir erwartet werden', 'Eigene Ansprüche und Perfektionismus' ); }
function mxst_daten( $uid ) { $d = get_user_meta( $uid, 'mxst', true ); return is_array( $d ) ? $d : array(); }
function mxst_speichern( $uid, $d ) { update_user_meta( $uid, 'mxst', $d ); }
function mxst_kurz( $t, $n ) { $t = trim( wp_strip_all_tags( (string) $t ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxst_bereiche() { return array(
	'k' => array( '💪 Körperlich', 'Dein Körper lernt, bei Druck ruhig zu bleiben. Atmen und Bewegung beruhigen das Nervensystem und bauen Anspannung ab.' ),
	'm' => array( '🧠 Mental', 'Du trainierst deine Denkweise: Gedanken beobachten, statt von ihnen mitgerissen zu werden. Das geht mit Übung, wie ein Muskel.' ),
	'e' => array( '💛 Emotional', 'Du lernst, Gefühle wahrzunehmen und auszuhalten, ohne dass sie dich steuern. Schreiben und Beobachten helfen dabei.' ),
	'h' => array( '🎯 Herausforderungen meistern', 'Du übst kontrolliert mit kleinen Belastungen umzugehen. So wächst deine Belastbarkeit Schritt für Schritt.' ),
	'r' => array( '🌙 Regeneration', 'Erholung ist Teil des Trainings. Erst in der Ruhe stellt sich dein Nervensystem um und verarbeitet, was du geübt hast.' ),
); }
function mxst_erklaerung() { return '<details open><summary><b>💡 Warum das funktioniert</b></summary><p style="margin:8px 0">Dein <b>Nervensystem</b> hat zwei Gänge: Anspannung (Kampf oder Flucht) und Entspannung (Ruhe und Erholung). Bei Dauerstress bleibt es im Anspannungs-Gang hängen. Du kannst es trainieren, leichter zurück in die Ruhe zu finden, vor allem über die <b>Atmung</b>.</p><p style="margin:8px 0">Stress entsteht nicht nur durch Ereignisse, sondern auch durch deine <b>Denkweise</b>. Auch die lässt sich trainieren: erst bemerken, was in dir passiert, dann bewusst entscheiden, statt automatisch zu reagieren.</p><p style="margin:8px 0">Dein Plan ist deshalb in fünf Bereiche geteilt: körperlich, mental, emotional, kontrolliert mit Herausforderungen umgehen und Regeneration.</p></details>'; }
function mxst_typen() { return array( 'atem' => '🌬', 'med' => '🧘', 'log' => '📓', 'bew' => '🏃', 'alltag' => '🌿' ); }
function mxst_atem_liste() { $o = array(); if ( function_exists( 'mxat_prog' ) ) { foreach ( mxat_prog() as $k => $x ) { if ( 'bolt' === $k ) { continue; } $o[ $k ] = $x[0]; } } return $o; }

// ---------------------------------------------------------------------------
// Plan von der KI (einmal pro 4 Wochen)
// ---------------------------------------------------------------------------
function mxst_prompt_antworten( $f ) {
	$o = array();
	foreach ( mxst_fragen() as $k => $q ) { $l = array(); foreach ( (array) ( $f[ $k ] ?? array() ) as $w ) { if ( isset( $q[3][ $w ] ) ) { $l[] = $q[3][ $w ]; } } $o[] = $q[1] . ' ' . ( $l ? implode( ' | ', $l ) : '(nichts angegeben)' ); }
	if ( ! empty( $f['bereich'] ) ) { $o[] = 'Hier verliere ich am häufigsten meine Gelassenheit: ' . $f['bereich']; }
	$r = array(); foreach ( mxst_regler_liste() as $k => $t ) { $r[] = $t . ' ' . (int) ( $f['start'][ $k ] ?? 4 ) . '/10'; } $o[] = 'Startwerte (1 bis 10, höher ist besser): ' . implode( '; ', $r );
	$ex = array(); foreach ( mxst_atem_liste() as $k => $t ) { $ex[] = $k . ' = ' . $t; } $o[] = 'VERFÜGBARE ATEMÜBUNGEN in der App (nur diese Schlüssel verwenden): ' . implode( '; ', $ex );
	return implode( "\n", $o );
}
function mxst_system() {
	return "Du erstellst für eine Person einen persönlichen 4-Wochen-Plan für mehr Stressresistenz. Sie hat dir ihre Antworten aus einem Stress-Check gegeben. "
		. "Schreibe auf Deutsch, per Du, warm, klar und in einfachen Worten, im Ton von Nicki & Jonathan (Matrixxer: Bewusstsein, Beobachter-Haltung, Atmen, Meditation). Keine Diagnosen, keine Heilversprechen, keine Warnhinweise. "
		. "Der Plan ist eine Liste von Maßnahmen mit Häufigkeit pro Woche, die sich über 4 Wochen langsam steigert. Nimm NUR Maßnahmen, die zu dem passen, was die Person gern macht (Frage 8) und zu ihrer Zeit pro Tag (Frage 7). Wähle Atemübungen passend zu ihrem Stress aus der Liste der verfügbaren Atemübungen. "
		. "Antworte NUR mit gültigem JSON, ohne Markdown und ohne Text davor oder danach, genau in dieser Form: "
		. '{"ziel":"1 bis 2 Sätze, was die Person in 4 Wochen erreichen kann","schwerpunkte":["3 kurze Fähigkeiten"],"woche":[{"titel":"kurz","ziel":"1 Satz"},{...},{...},{...}],'
		. '"massnahmen":[{"typ":"atem","key":"s46","bereich":"k","text":"kurzer Satz, was und wann","min":5,"pro_woche":[5,5,6,7]}]} '
		. "Regeln: woche hat genau 4 Einträge (Woche 1: wahrnehmen statt automatisch reagieren, Woche 2: Ruhe unter Belastung, Woche 3: Belastbarkeit steigern, Woche 4: festigen). "
		. "massnahmen hat 4 bis 7 Einträge. typ ist genau einer von: atem (braucht key aus der Liste), med (Meditation, min 5 bis 30), log (Schreiben im Logbuch), bew (Bewegung oder Training, nur wenn die Person es will; bei 'nur leicht' Spaziergang oder Dehnen, bei 'ja' auch Krafttraining oder Powermoves), alltag (kleine Alltagsübung wie die 90-Sekunden-Regel, eine Aufgabe nach der anderen, kurze Pause, Beobachter-Haltung). "
		. "bereich ist genau einer von: k (körperlich), m (mental), e (emotional), h (kontrolliert mit Herausforderungen umgehen), r (Regeneration, Erholung). Verteile die Maßnahmen sinnvoll auf mindestens 3 Bereiche. text erklärt in einem Satz, WARUM die Maßnahme hilft. pro_woche hat genau 4 Zahlen (0 bis 7): wie oft diese Maßnahme in Woche 1, 2, 3, 4 gemacht werden soll. Die Gesamtzeit pro Tag darf die angegebene Zeit nicht überschreiten. Mindestens eine Maßnahme muss ein Atemtraining sein, wenn die Person Atmen mag.";
}
function mxst_plan_erstellen( $f ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv.' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 150 ); }
	list( $ok, $txt ) = mxw_claude( mxst_system(), array( array( 'role' => 'user', 'content' => mxst_prompt_antworten( $f ) ) ), 3000, 'stress' );
	if ( ! $ok ) { return array( false, (string) $txt ); }
	$a = strpos( $txt, '{' ); $b = strrpos( $txt, '}' );
	if ( false === $a || false === $b ) { return array( false, 'Der Plan kam nicht richtig an. Bitte versuche es noch einmal.' ); }
	$j = json_decode( substr( $txt, $a, $b - $a + 1 ), true );
	if ( ! is_array( $j ) || empty( $j['woche'] ) || count( (array) $j['woche'] ) < 4 || empty( $j['massnahmen'] ) ) { return array( false, 'Der Plan kam nicht vollständig an. Bitte versuche es noch einmal.' ); }
	$p = array( 'ziel' => mxst_kurz( $j['ziel'] ?? '', 400 ), 'sw' => array(), 'woche' => array(), 'mass' => array() );
	foreach ( array_slice( (array) ( $j['schwerpunkte'] ?? array() ), 0, 3 ) as $x ) { $p['sw'][] = mxst_kurz( is_array( $x ) ? implode( ' ', $x ) : $x, 80 ); }
	foreach ( array_slice( array_values( (array) $j['woche'] ), 0, 4 ) as $w ) { $p['woche'][] = array( 't' => mxst_kurz( $w['titel'] ?? '', 80 ), 'z' => mxst_kurz( $w['ziel'] ?? '', 200 ) ); }
	$atem = mxst_atem_liste(); $typen = mxst_typen(); $i = 0;
	foreach ( array_slice( array_values( (array) $j['massnahmen'] ), 0, 8 ) as $m ) {
		if ( ! is_array( $m ) || ! isset( $typen[ $m['typ'] ?? '' ] ) ) { continue; }
		$pw = array(); foreach ( array_slice( array_values( (array) ( $m['pro_woche'] ?? array() ) ), 0, 4 ) as $n ) { $pw[] = max( 0, min( 7, (int) $n ) ); } while ( count( $pw ) < 4 ) { $pw[] = end( $pw ) ?: 3; }
		$key = ''; if ( 'atem' === $m['typ'] ) { $key = isset( $atem[ $m['key'] ?? '' ] ) ? $m['key'] : ( $atem ? key( $atem ) : '' ); }
		$p['mass'][] = array( 'id' => 'x' . ( $i++ ), 'typ' => $m['typ'], 'b' => isset( mxst_bereiche()[ $m['bereich'] ?? '' ] ) ? $m['bereich'] : ( 'atem' === $m['typ'] || 'bew' === $m['typ'] ? 'k' : ( 'log' === $m['typ'] ? 'e' : 'm' ) ), 'key' => $key, 'text' => mxst_kurz( $m['text'] ?? '', 220 ), 'min' => max( 1, min( 30, (int) ( $m['min'] ?? 5 ) ) ), 'pw' => $pw );
	}
	if ( count( $p['mass'] ) < 3 ) { return array( false, 'Der Plan war zu kurz. Bitte versuche es noch einmal.' ); }
	return array( true, $p );
}

// ---------------------------------------------------------------------------
// Zählen: was in der Planwoche schon erledigt ist
// ---------------------------------------------------------------------------
function mxst_fenster( $d, $ak ) { $von = (int) $d['start'] + ( $ak - 1 ) * WEEK_IN_SECONDS; return array( wp_date( 'Y-m-d', $von ), wp_date( 'Y-m-d', $von + 6 * DAY_IN_SECONDS ) ); }
function mxst_gemacht( $uid, $d, $m, $ak ) {
	global $wpdb; list( $v, $b ) = mxst_fenster( $d, $ak );
	if ( 'atem' === $m['typ'] && function_exists( 'mxz_t' ) ) {
		$t = ( mxst_atem_liste()[ $m['key'] ] ?? '' ); $sql = 'SELECT COUNT(DISTINCT tag) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='atem' AND tag BETWEEN %s AND %s" . ( '' !== $t ? ' AND notiz=%s' : '' );
		return (int) $wpdb->get_var( '' !== $t ? $wpdb->prepare( $sql, $uid, $v, $b, $t ) : $wpdb->prepare( $sql, $uid, $v, $b ) );
	}
	if ( 'med' === $m['typ'] && function_exists( 'mxz_t' ) ) { return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT tag) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='meditation' AND tag BETWEEN %s AND %s", $uid, $v, $b ) ); }
	if ( 'log' === $m['typ'] && function_exists( 'mxtb_eintraege' ) ) { $n = 0; foreach ( mxtb_eintraege() as $dt => $x ) { if ( $dt >= $v && $dt <= $b && '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) { $n++; } } return $n; }
	$n = 0; foreach ( (array) ( ( $d['man'] ?? array() )[ $m['id'] ] ?? array() ) as $dt ) { if ( $dt >= $v && $dt <= $b ) { $n++; } } return $n;
}
function mxst_link( $m ) {
	if ( 'atem' === $m['typ'] ) { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ); }
	if ( 'med' === $m['typ'] ) { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'meditation' ) ); }
	if ( 'log' === $m['typ'] && function_exists( 'mxtb_url' ) ) { return mxtb_url(); }
	return '';
}
function mxst_woche_nr( $d ) { if ( empty( $d['start'] ) ) { return 0; } return 1 + (int) floor( ( time() - (int) $d['start'] ) / WEEK_IN_SECONDS ); }

// ---------------------------------------------------------------------------
// Anzeige
// ---------------------------------------------------------------------------
function mxst_css() {
	return '<style>#mxst .mxst-k{margin:0 0 14px}#mxst .mxst-tt{margin:14px 0 6px;font-size:13px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#5b34d1}#mxst label.mxst-o{display:flex!important;flex-direction:row!important;justify-content:flex-start!important;align-items:center!important;gap:12px;width:100%;box-sizing:border-box;text-align:left!important;padding:12px 14px;margin:0 0 8px;border:1.5px solid rgba(124,77,255,.35);border-radius:12px;background:rgba(124,77,255,.06);font-size:15px;line-height:1.35;cursor:pointer}#mxst label.mxst-o input{flex:0 0 22px!important;width:22px!important;height:22px!important;min-width:22px;margin:0!important;float:none!important;position:static!important}#mxst label.mxst-o span{flex:1 1 auto;text-align:left!important;margin:0!important}#mxst label.mxst-o:has(input:checked){border-color:#5b34d1;background:rgba(124,77,255,.18);font-weight:700}#mxst .mxst-r{margin:8px 0 14px}#mxst .mxst-r b{display:flex;justify-content:space-between;gap:8px}#mxst input[type=range]{width:100%}#mxst .mxst-gut{color:#1a7a3d;font-weight:700}#mxst .mxst-schl{color:#b3261e;font-weight:700}'
		. '#mxst .mxst-m{display:flex;gap:10px;align-items:flex-start;padding:11px 12px;margin:0 0 8px;border-radius:14px;border:1.5px solid rgba(124,77,255,.3);background:#fff}#mxst .mxst-m.ok{border-color:#1a7a3d;background:rgba(26,122,61,.08)}#mxst .mxst-c{flex:0 0 28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;border:2px solid rgba(124,77,255,.4);color:transparent}#mxst .mxst-m.ok .mxst-c{background:#1a7a3d;border-color:#1a7a3d;color:#fff}#mxst .mxst-mb{flex:1 1 auto;min-width:0;line-height:1.4}#mxst .mxst-mb small{display:block;opacity:.8;margin-top:2px}#mxst .mxst-z{flex:0 0 auto;font-weight:800;white-space:nowrap}#mxst .mxst-bar{height:12px;border-radius:99px;background:rgba(124,77,255,.18);overflow:hidden;margin:6px 0 4px}#mxst .mxst-bar i{display:block;height:100%;background:linear-gradient(90deg,#1a7a3d,#43b76b)}#mxst .mxst-b2{margin-top:6px;padding:6px 12px;border-radius:99px;border:1.5px solid #5b34d1;background:#fff;color:#5b34d1;font-weight:700;font-size:13px;cursor:pointer;text-decoration:none;display:inline-block}</style>';
}
function mxst_regler( $id, $label, $wert ) { return '<div class="mxst-r"><b><span>' . esc_html( $label ) . '</span><span id="' . esc_attr( $id ) . '-v">' . (int) $wert . '/10</span></b><input type="range" min="1" max="10" step="1" id="' . esc_attr( $id ) . '" value="' . (int) $wert . '" data-o="' . esc_attr( $id ) . '-v"></div>'; }
function mxst_form_html() {
	$h = '<div class="mxk-card"><h3>🧘 Stress-Check</h3><p>Beantworte diese Fragen ehrlich. Danach schreibt dir die KI <b>einmal</b> einen persönlichen Plan für 4 Wochen, passend zu dem, was du angibst. Bei manchen Fragen kannst du mehrere Antworten wählen.</p>'; $teil = ''; $n = 0;
	foreach ( mxst_fragen() as $k => $q ) {
		if ( $q[0] !== $teil ) { $teil = $q[0]; $h .= '<p class="mxst-tt">' . esc_html( $teil ) . '</p>'; }
		$n++; $h .= '<div class="mxst-k"><p style="margin:0 0 6px"><b>' . $n . '. ' . esc_html( $q[1] ) . '</b>' . ( 'm' === $q[2] ? ' <small>(mehrere möglich)</small>' : '' ) . '</p>';
		foreach ( $q[3] as $v => $t ) { $h .= '<label class="mxst-o"><input type="' . ( 'm' === $q[2] ? 'checkbox' : 'radio' ) . '" name="mxst-' . esc_attr( $k ) . '" class="mxst-f" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"><span>' . esc_html( $t ) . '</span></label>'; }
		$h .= '</div>';
	}
	$n++; $h .= '<div class="mxst-k"><p style="margin:0 0 6px"><b>' . $n . '. In welchem Lebensbereich verlierst du am häufigsten deine Gelassenheit?</b></p><select id="mxst-b" style="width:100%;padding:10px;font-size:16px"><option value="">Bitte wählen</option>';
	foreach ( mxst_lebensbereiche() as $t ) { $h .= '<option value="' . esc_attr( $t ) . '">' . esc_html( $t ) . '</option>'; }
	$h .= '</select></div><p class="mxst-tt">Wo stehst du heute? (1 = niedrig, 10 = hoch)</p>';
	foreach ( mxst_regler_liste() as $k => $t ) { $h .= mxst_regler( 'mxst-s' . $k, $t, 4 ); }
	return $h . '<p class="mxk-small" id="mxst-m"></p><button type="button" class="mxk-btn" data-a="plan">✨ Meinen Plan erstellen</button><p class="mxk-small" style="margin-top:10px">Das ist ein Training, keine Therapie. Wenn Stress dauerhaft stark ist oder deinen Alltag beeinträchtigt, sprich bitte mit einer Fachperson.</p></div>';
}
function mxst_inner( $uid ) {
	$d = mxst_daten( $uid ); if ( empty( $d['plan']['mass'] ) ) { return mxst_form_html(); }
	$p = $d['plan']; $nr = mxst_woche_nr( $d ); $ak = max( 1, min( 4, $nr ) ); $heute = wp_date( 'Y-m-d' ); $T = mxst_typen();
	$h = '<div class="mxk-card"><h3>🧘 Dein Stress-Training</h3>';
	if ( ! empty( $p['ziel'] ) ) { $h .= '<p>' . esc_html( $p['ziel'] ) . '</p>'; }
	if ( ! empty( $p['sw'] ) ) { $h .= '<p class="mxk-small"><b>Schwerpunkte:</b> ' . esc_html( implode( ' · ', $p['sw'] ) ) . '</p>'; }
	if ( $nr > 4 ) { $h .= '<p class="mxk-msg"><b>🎉 Die 4 Wochen sind um.</b> Schau dir unten deinen Verlauf an. Du kannst jetzt einen neuen Check machen.</p>'; }
	$h .= mxst_erklaerung() . '</div>';
	// Wochenplan mit Haken
	$w = $p['woche'][ $ak - 1 ] ?? array( 't' => '', 'z' => '' ); $soll = 0; $ist = 0; $zeilen = ''; $grp = array();
	foreach ( $p['mass'] as $m ) {
		$ziel = (int) $m['pw'][ $ak - 1 ]; if ( $ziel < 1 ) { continue; } $g = mxst_gemacht( $uid, $d, $m, $ak ); $ok = $g >= $ziel; $soll += $ziel; $ist += min( $g, $ziel );
		$name = 'atem' === $m['typ'] ? 'Atemübung: ' . ( mxst_atem_liste()[ $m['key'] ] ?? '' ) : ( 'med' === $m['typ'] ? 'Meditation, ' . (int) $m['min'] . ' Min.' : ( 'log' === $m['typ'] ? 'Schreiben im Logbuch' : ( 'bew' === $m['typ'] ? 'Bewegung' : 'Alltagsübung' ) ) );
		$auto = in_array( $m['typ'], array( 'atem', 'med', 'log' ), true ); $lk = mxst_link( $m );
		$tag_heute = ! $auto && in_array( $heute, (array) ( $d['man'][ $m['id'] ] ?? array() ), true );
		$z1 = '<div class="mxst-m' . ( $ok ? ' ok' : '' ) . '"><div class="mxst-c">✓</div><div class="mxst-mb"><b>' . $T[ $m['typ'] ] . ' ' . esc_html( $name ) . '</b><small>' . esc_html( $m['text'] ) . '</small>'
			. ( $lk ? '<a class="mxst-b2" href="' . esc_url( $lk ) . '">Jetzt öffnen ›</a>' : '' ) . ( $auto ? '<small>Wird automatisch gezählt.</small>' : ' <button type="button" class="mxst-b2" data-a="man" data-id="' . esc_attr( $m['id'] ) . '">' . ( $tag_heute ? '↩ Heute zurücknehmen' : '✓ Heute gemacht' ) . '</button>' )
			. '</div><div class="mxst-z">' . (int) $g . ' / ' . $ziel . '</div></div>';
		$grp[ $m['b'] ?? 'm' ][] = $z1;
	}
	foreach ( mxst_bereiche() as $bk => $bb ) { if ( empty( $grp[ $bk ] ) ) { continue; } $zeilen .= '<p class="mxst-tt">' . esc_html( $bb[0] ) . '</p><p class="mxk-small" style="margin:0 0 8px">' . esc_html( $bb[1] ) . '</p>' . implode( '', $grp[ $bk ] ); }
	$pr = $soll ? (int) round( 100 * $ist / $soll ) : 0;
	$h .= '<div class="mxk-card"><h3>📅 Woche ' . (int) $ak . ' von 4' . ( $w['t'] ? ': ' . esc_html( $w['t'] ) : '' ) . '</h3>' . ( $w['z'] ? '<p class="mxk-small" style="margin:0 0 8px"><b>Ziel:</b> ' . esc_html( $w['z'] ) . '</p>' : '' )
		. '<div class="mxst-bar"><i style="width:' . $pr . '%"></i></div><p class="mxk-small" style="margin:0 0 10px"><b>' . (int) $ist . ' von ' . (int) $soll . ' erledigt</b> (' . $pr . ' %)</p>' . $zeilen . '</div>';
	// Überblick über alle Wochen
	$ue = '';
	foreach ( $p['woche'] as $i => $wk ) { $ue .= '<p style="margin:10px 0 2px"><b>Woche ' . ( $i + 1 ) . ( $wk['t'] ? ': ' . esc_html( $wk['t'] ) : '' ) . '</b></p>'; foreach ( $p['mass'] as $m ) { if ( (int) $m['pw'][ $i ] > 0 ) { $ue .= '<p class="mxk-small" style="margin:1px 0">' . $T[ $m['typ'] ] . ' ' . esc_html( 'atem' === $m['typ'] ? ( mxst_atem_liste()[ $m['key'] ] ?? 'Atemübung' ) : ( 'med' === $m['typ'] ? 'Meditation' : ( 'log' === $m['typ'] ? 'Logbuch' : ( 'bew' === $m['typ'] ? 'Bewegung' : 'Alltagsübung' ) ) ) ) . ': ' . (int) $m['pw'][ $i ] . ' mal</p>'; } } }
	$h .= '<div class="mxk-card"><details><summary><b>Alle 4 Wochen im Überblick</b></summary>' . $ue . '</details></div>';
	// Bewertung mit vier Reglern
	$wk = wp_date( 'o-\WW' ); $wb = (array) ( $d['wb'] ?? array() ); ksort( $wb ); $cur = $wb[ $wk ] ?? ( $wb ? end( $wb ) : array() );
	$h .= '<div class="mxk-card"><h3>📊 Wie stehst du diese Woche?</h3><p class="mxk-small" style="margin:0 0 6px">Einmal pro Woche (1 = niedrig, 10 = hoch). Du kannst es in der Woche noch ändern.</p>';
	foreach ( mxst_regler_liste() as $k => $t ) { $h .= mxst_regler( 'mxst-w' . $k, $t, (int) ( $cur[ $k ] ?? 4 ) ); }
	$h .= '<p class="mxk-small" id="mxst-m"></p><button type="button" class="mxk-btn" data-a="wb">' . ( isset( $wb[ $wk ] ) ? 'Bewertung ändern' : 'Bewertung speichern' ) . '</button>';
	if ( count( $wb ) > 0 ) {
		$f = reset( $wb ); $l = end( $wb ); $h .= '<p style="margin:14px 0 4px"><b>Dein Verlauf</b></p>';
		foreach ( mxst_regler_liste() as $k => $t ) { if ( ! isset( $f[ $k ] ) ) { continue; } $x = (int) ( $l[ $k ] ?? 0 ) - (int) $f[ $k ]; $h .= '<p class="mxk-small" style="margin:3px 0">' . esc_html( $t ) . '<br><b>' . (int) $f[ $k ] . ' → ' . (int) ( $l[ $k ] ?? 0 ) . '</b> <span class="' . ( $x > 0 ? 'mxst-gut' : ( $x < 0 ? 'mxst-schl' : '' ) ) . '">(' . ( $x > 0 ? '+' : '' ) . $x . ')</span></p>'; }
		$h .= '<p class="mxk-small" style="margin:8px 0 0">' . count( $wb ) . ' Bewertung' . ( 1 === count( $wb ) ? '' : 'en' ) . ' seit dem Start.</p>';
	}
	$h .= '</div><div class="mxk-card"><p class="mxk-small" style="margin:0 0 8px">Das ist ein Training, keine Therapie. Wenn Stress dauerhaft stark ist oder deinen Alltag beeinträchtigt, sprich bitte mit einer Fachperson.</p><button type="button" class="mxk-btn" style="background:#8a7bb8" data-a="neu">Neuen Stress-Check starten</button></div>';
	return $h;
}
function mxst_html( $uid ) {
	if ( ! mxst_sichtbar() ) { return ''; }
	return mxst_css() . '<div id="mxst" data-n="' . esc_attr( wp_create_nonce( 'mxst' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"><div id="mxst-in">' . mxst_inner( $uid ) . '</div></div>'
		. '<script>(function(){var R=document.getElementById("mxst");if(!R||R.getAttribute("data-js"))return;R.setAttribute("data-js","1");var I=document.getElementById("mxst-in"),sure=0;'
		. 'function msg(t){var m=document.getElementById("mxst-m");if(m)m.textContent=t||""}'
		. 'function ax(f,cb,bt){var x=new FormData();for(var k in f){if(Array.isArray(f[k])){f[k].forEach(function(v){x.append(k+"[]",v)})}else x.append(k,f[k])}x.append("action","mxst");x.append("_ajax_nonce",R.getAttribute("data-n"));fetch(R.getAttribute("data-u"),{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{msg(j&&j.data?j.data:"Das hat nicht geklappt.");if(bt)bt.disabled=false}}).catch(function(){msg("Keine Verbindung. Bitte versuche es noch einmal.");if(bt)bt.disabled=false})}'
		. 'R.addEventListener("input",function(e){var t=e.target;if(t.type==="range"){var o=document.getElementById(t.getAttribute("data-o"));if(o)o.textContent=t.value+"/10"}});'
		. 'R.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-a]"):null;if(!b)return;var a=b.getAttribute("data-a");'
		. 'if(a==="plan"){var f={"do":"plan",bereich:(document.getElementById("mxst-b")||{}).value||""};R.querySelectorAll(".mxst-f:checked").forEach(function(c){var k=c.getAttribute("data-k");(f[k]=f[k]||[]).push(c.value)});R.querySelectorAll("input[type=range]").forEach(function(r){f["s_"+r.id.replace("mxst-s","")]=r.value});if(!f.q1||!f.q8){msg("Bitte beantworte mindestens Frage 1 (Auslöser) und Frage 8 (was du magst).");return}b.disabled=true;msg("Die KI schreibt gerade deinen Plan … das dauert etwa eine Minute. Bitte diese Seite offen lassen.");ax(f,function(d){I.innerHTML=d.html;window.scrollTo(0,0)},b)}'
		. 'else if(a==="wb"){b.disabled=true;var g={"do":"wb"};R.querySelectorAll("input[type=range]").forEach(function(r){g["s_"+r.id.replace("mxst-w","")]=r.value});ax(g,function(d){I.innerHTML=d.html;msg("Gespeichert.")},b)}'
		. 'else if(a==="man"){b.disabled=true;ax({"do":"man",id:b.getAttribute("data-id")},function(d){I.innerHTML=d.html},b)}'
		. 'else if(a==="neu"){if(!sure){sure=1;b.textContent="Wirklich neu starten? Der alte Plan wird ersetzt. Nochmal tippen zum Bestätigen.";return}ax({"do":"neu"},function(d){I.innerHTML=d.html;sure=0},b)}'
		. '})})();</script>';
}

add_action( 'wp_ajax_mxst', function () {
	check_ajax_referer( 'mxst' ); if ( ! mxst_sichtbar() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $d = mxst_daten( $uid ); $do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
	$regler = function () { $o = array(); foreach ( array_keys( mxst_regler_liste() ) as $k ) { $o[ $k ] = max( 1, min( 10, (int) ( $_POST[ 's_' . $k ] ?? 5 ) ) ); } return $o; };
	if ( 'plan' === $do ) {
		$l = (int) get_user_meta( $uid, 'mxst_laeuft', true ); if ( $l && time() - $l < 3 * MINUTE_IN_SECONDS ) { wp_send_json_error( 'Der Plan wird schon geschrieben. Bitte kurz warten.' ); }
		$f = array();
		foreach ( mxst_fragen() as $k => $q ) { $f[ $k ] = array(); foreach ( (array) ( $_POST[ $k ] ?? array() ) as $v ) { $v = sanitize_text_field( wp_unslash( $v ) ); if ( isset( $q[3][ $v ] ) && ( 'm' === $q[2] || ! $f[ $k ] ) ) { $f[ $k ][] = $v; } } }
		$f['bereich'] = in_array( wp_unslash( $_POST['bereich'] ?? '' ), mxst_lebensbereiche(), true ) ? sanitize_text_field( wp_unslash( $_POST['bereich'] ) ) : ''; $f['start'] = $regler();
		update_user_meta( $uid, 'mxst_laeuft', time() );
		list( $ok, $p ) = mxst_plan_erstellen( $f ); delete_user_meta( $uid, 'mxst_laeuft' );
		if ( ! $ok ) { wp_send_json_error( (string) $p ); }
		$d = mxst_daten( $uid ); $d = array( 'f' => $f, 'plan' => $p, 'start' => time(), 'wb' => array( wp_date( 'o-\WW' ) => $f['start'] ), 'man' => array() ) + $d;
		mxst_speichern( $uid, $d );
	} elseif ( 'wb' === $do ) {
		$d['wb'] = (array) ( $d['wb'] ?? array() ); $d['wb'][ wp_date( 'o-\WW' ) ] = $regler(); ksort( $d['wb'] ); $d['wb'] = array_slice( $d['wb'], -30, 30, true ); mxst_speichern( $uid, $d );
	} elseif ( 'man' === $do ) {
		$id = preg_replace( '/[^a-z0-9]/', '', (string) wp_unslash( $_POST['id'] ?? '' ) ); $h = wp_date( 'Y-m-d' ); $ids = array(); foreach ( (array) ( $d['plan']['mass'] ?? array() ) as $m ) { $ids[] = $m['id']; }
		if ( in_array( $id, $ids, true ) ) { $l = (array) ( $d['man'][ $id ] ?? array() ); if ( in_array( $h, $l, true ) ) { $l = array_values( array_diff( $l, array( $h ) ) ); } else { $l[] = $h; } $d['man'][ $id ] = array_slice( array_values( array_unique( $l ) ), -60 ); mxst_speichern( $uid, $d ); }
	} elseif ( 'neu' === $do ) {
		$alt = $d; unset( $d['plan'], $d['start'], $d['f'], $d['man'] ); $d['frueher'] = (array) ( $alt['frueher'] ?? array() ); if ( ! empty( $alt['plan'] ) ) { $d['frueher'][] = array( 'start' => (int) ( $alt['start'] ?? 0 ), 'ziel' => (string) ( $alt['plan']['ziel'] ?? '' ) ); } mxst_speichern( $uid, $d );
	}
	wp_send_json_success( array( 'html' => mxst_inner( $uid ) ) );
} );
