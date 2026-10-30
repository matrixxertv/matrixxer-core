<?php
/**
 * Stress-Training (Reiter "Stress" in Relax): Stress-Check, persönlicher 4-Wochen-Plan (einmal von der KI geschrieben),
 * tägliche Mini-Routine zum Abhaken und wöchentliche Bewertung mit zwei Reglern. Zuerst nur für die Administratorin sichtbar.
 * Prefix mxst_
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxst_sichtbar() { return is_user_logged_in() && current_user_can( 'manage_options' ); }

function mxst_fragen() {
	return array(
		'a1' => array( '1. Was stresst dich am meisten?', array( 'gruebeln' => 'Ich grüble viel und mache mir zu viele Gedanken.', 'ueberfordert' => 'Ich fühle mich schnell überfordert.', 'konflikte' => 'Konflikte, Kritik und Erwartungen anderer.', 'zeitdruck' => 'Zeitdruck und Belastung durch Aufgaben.', 'unruhe' => 'Ich habe häufig innere Unruhe.' ) ),
		'a2' => array( '2. Wie reagierst du körperlich und emotional auf Stress?', array( 'anspannung' => 'Innere Unruhe und Anspannung.', 'herz' => 'Herzklopfen und körperliche Symptome.', 'reizbar' => 'Reizbarkeit und emotionale Reaktionen.', 'rueckzug' => 'Rückzug und Erschöpfung.', 'funktion' => 'Ich funktioniere, kann aber nicht abschalten.' ) ),
		'a3' => array( '3. Was möchtest du erreichen?', array( 'gelassen' => 'Gelassener bleiben, auch wenn viel passiert.', 'abschalten' => 'Weniger grübeln und besser abschalten.', 'stabil' => 'Emotional stabiler werden.', 'energie' => 'Mehr Energie und Belastbarkeit.' ) ),
	);
}
function mxst_lebensbereiche() { return array( '' => 'Bitte wählen', 'Beruf und Arbeit', 'Partnerschaft und Familie', 'Zwischenmenschliche Konflikte', 'Wenn mehrere Dinge gleichzeitig von mir erwartet werden', 'Eigene Ansprüche und Perfektionismus' ); }
function mxst_daten( $uid ) { $d = get_user_meta( $uid, 'mxst', true ); return is_array( $d ) ? $d : array(); }
function mxst_speichern( $uid, $d ) { update_user_meta( $uid, 'mxst', $d ); }
function mxst_kurz( $t, $n ) { $t = trim( wp_strip_all_tags( (string) $t ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }

// ---------------------------------------------------------------------------
// Plan von der KI (einmal pro 4 Wochen)
// ---------------------------------------------------------------------------
function mxst_prompt_antworten( $f ) {
	$q = mxst_fragen(); $o = array();
	foreach ( array( 'a1', 'a2', 'a3' ) as $k ) { $l = array(); foreach ( (array) ( $f[ $k ] ?? array() ) as $w ) { if ( isset( $q[ $k ][1][ $w ] ) ) { $l[] = $q[ $k ][1][ $w ]; } } $o[] = $q[ $k ][0] . ' ' . ( $l ? implode( ' | ', $l ) : '(nichts angegeben)' ); }
	if ( ! empty( $f['bereich'] ) ) { $o[] = 'Hier verliere ich am häufigsten meine Gelassenheit: ' . $f['bereich']; }
	if ( ! empty( $f['start_r'] ) ) { $o[] = 'Startwerte (1 bis 10, höher ist besser): Zurück zur Ruhe ' . (int) $f['start_r'] . ', Gelassenheit insgesamt ' . (int) $f['start_g']; }
	return implode( "\n", $o );
}
function mxst_system() {
	return "Du erstellst für eine Person einen persönlichen 4-Wochen-Plan für mehr Stressresistenz. Sie hat dir ihre Antworten aus einem Stress-Check gegeben. "
		. "Schreibe auf Deutsch, per Du, warm, klar und in einfachen Worten, im Ton von Nicki & Jonathan (Matrixxer: Bewusstsein, Beobachter-Haltung, Atmen, Meditation). Keine Diagnosen, keine Heilversprechen, keine Warnhinweise. "
		. "Der Plan soll zu den Antworten passen: Gewichte die Übungen nach dem, was die Person als größtes Problem und als Ziel angegeben hat. Alles muss alltagstauglich und kurz sein, insgesamt höchstens 20 Minuten pro Tag. "
		. "Nutze passend: ruhige Atmung mit längerer Ausatmung (4 Sekunden ein, 6 aus), die 90-Sekunden-Regel (ein Gefühl braucht etwa 90 Sekunden, bevor man reagiert), die Beobachter-Haltung (bemerken, welcher Anteil gerade reagiert), eine Aufgabe nach der anderen, Aufschreiben statt im Kopf behalten, Bewegung, Schlaf und echte Pausen. "
		. "Antworte NUR mit gültigem JSON, ohne Markdown und ohne Text davor oder danach, genau in dieser Form: "
		. '{"ziel":"1 bis 2 Sätze, was die Person in 4 Wochen erreichen kann","schwerpunkte":["3 kurze Fähigkeiten, die zu den Antworten passen"],'
		. '"woche":[{"titel":"kurz","punkte":["3 bis 4 kurze, machbare Punkte"],"ziel":"1 Satz"},{...},{...},{...}],'
		. '"routine":{"morgens":[{"min":3,"text":"..."}],"tagsueber":[{"min":1,"text":"..."}],"abends":[{"min":2,"text":"..."}]}} '
		. "Regeln: woche hat genau 4 Einträge. Woche 1: wahrnehmen statt automatisch reagieren. Woche 2: Ruhe unter Belastung trainieren. Woche 3: Belastbarkeit steigern. Woche 4: festigen und Gewohnheit machen. "
		. "routine.morgens hat 2 bis 3 Einträge (zusammen höchstens 10 Minuten), tagsueber 2 bis 3 sehr kurze Einträge, abends 2 bis 3 Einträge (zusammen höchstens 5 Minuten). Jeder Eintrag hat min (Zahl) und text (ein kurzer Satz).";
}
function mxst_plan_erstellen( $f ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv.' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 150 ); }
	list( $ok, $txt ) = mxw_claude( mxst_system(), array( array( 'role' => 'user', 'content' => mxst_prompt_antworten( $f ) ) ), 3000, 'stress' );
	if ( ! $ok ) { return array( false, (string) $txt ); }
	$a = strpos( $txt, '{' ); $b = strrpos( $txt, '}' );
	if ( false === $a || false === $b ) { return array( false, 'Der Plan kam nicht richtig an. Bitte versuche es noch einmal.' ); }
	$j = json_decode( substr( $txt, $a, $b - $a + 1 ), true );
	if ( ! is_array( $j ) || empty( $j['woche'] ) || count( (array) $j['woche'] ) < 4 || empty( $j['routine'] ) ) { return array( false, 'Der Plan kam nicht vollständig an. Bitte versuche es noch einmal.' ); }
	$p = array( 'ziel' => mxst_kurz( $j['ziel'] ?? '', 400 ), 'sw' => array(), 'woche' => array(), 'routine' => array() );
	foreach ( array_slice( (array) ( $j['schwerpunkte'] ?? array() ), 0, 3 ) as $s ) { $p['sw'][] = mxst_kurz( is_array( $s ) ? implode( ' ', $s ) : $s, 80 ); }
	foreach ( array_slice( array_values( (array) $j['woche'] ), 0, 4 ) as $w ) {
		$pk = array(); foreach ( array_slice( (array) ( $w['punkte'] ?? array() ), 0, 5 ) as $x ) { $pk[] = mxst_kurz( is_array( $x ) ? implode( ' ', $x ) : $x, 200 ); }
		$p['woche'][] = array( 't' => mxst_kurz( $w['titel'] ?? '', 80 ), 'p' => $pk, 'z' => mxst_kurz( $w['ziel'] ?? '', 200 ) );
	}
	foreach ( array( 'morgens' => 'm', 'tagsueber' => 't', 'abends' => 'a' ) as $k => $kz ) {
		$l = array(); foreach ( array_slice( (array) ( $j['routine'][ $k ] ?? array() ), 0, 3 ) as $x ) { if ( is_array( $x ) ) { $l[] = array( 'min' => max( 1, min( 15, (int) ( $x['min'] ?? 1 ) ) ), 'text' => mxst_kurz( $x['text'] ?? '', 200 ) ); } }
		$p['routine'][ $kz ] = $l;
	}
	return array( true, $p );
}

// ---------------------------------------------------------------------------
// Anzeige
// ---------------------------------------------------------------------------
function mxst_woche_nr( $d ) { if ( empty( $d['start'] ) ) { return 0; } return 1 + (int) floor( ( time() - (int) $d['start'] ) / WEEK_IN_SECONDS ); }
function mxst_css() {
	return '<style>#mxst .mxst-k{margin:0 0 12px}#mxst label.mxst-o{display:flex;gap:10px;align-items:flex-start;padding:9px 10px;margin:0 0 6px;border:1.5px solid rgba(124,77,255,.35);border-radius:12px;background:rgba(124,77,255,.06);font-size:15px;line-height:1.35;cursor:pointer}#mxst label.mxst-o input{margin-top:3px;flex:0 0 auto}#mxst .mxst-w{padding:12px 14px;border-radius:14px;background:rgba(124,77,255,.08);border:1px solid rgba(124,77,255,.3);margin:0 0 10px}#mxst .mxst-w h4{margin:0 0 6px}#mxst .mxst-w ul{margin:4px 0 8px 18px;padding:0}#mxst .mxst-r{margin:8px 0 14px}#mxst .mxst-r b{display:flex;justify-content:space-between}#mxst input[type=range]{width:100%}#mxst .mxst-gut{color:#1a7a3d;font-weight:700}#mxst .mxst-schl{color:#b3261e;font-weight:700}#mxst .mxst-min{display:inline-block;min-width:44px;text-align:center;padding:1px 8px;margin-right:6px;border-radius:99px;background:rgba(201,161,59,.22);font-size:13px}</style>';
}
function mxst_form_html() {
	$h = '<div class="mxk-card"><h3>🧘 Stress-Check</h3><p>Beantworte kurz diese Fragen. Danach schreibt dir die KI <b>einmal</b> einen persönlichen Plan für 4 Wochen. Du kannst bei jeder Frage mehrere Antworten wählen.</p>';
	foreach ( mxst_fragen() as $k => $q ) {
		$h .= '<div class="mxst-k"><p style="margin:0 0 6px"><b>' . esc_html( $q[0] ) . '</b></p>';
		foreach ( $q[1] as $v => $t ) { $h .= '<label class="mxst-o"><input type="checkbox" class="mxst-f" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"><span>' . esc_html( $t ) . '</span></label>'; }
		$h .= '</div>';
	}
	$h .= '<div class="mxst-k"><p style="margin:0 0 6px"><b>4. In welchem Lebensbereich verlierst du am häufigsten deine Gelassenheit?</b></p><select id="mxst-b" style="width:100%;padding:10px;font-size:16px">';
	foreach ( mxst_lebensbereiche() as $k => $t ) { $h .= '<option value="' . ( is_int( $k ) ? esc_attr( $t ) : '' ) . '">' . esc_html( $t ) . '</option>'; }
	$h .= '</select></div><p><b>5. Wo stehst du heute?</b> (1 = niedrig, 10 = hoch)</p>' . mxst_regler( 'mxst-sr', 'Wie schnell finde ich nach Stress zurück zur Ruhe?', 4 ) . mxst_regler( 'mxst-sg', 'Wie gelassen fühle ich mich insgesamt?', 4 )
		. '<p class="mxk-small" id="mxst-m"></p><button type="button" class="mxk-btn" data-a="plan">✨ Meinen Plan erstellen</button><p class="mxk-small" style="margin-top:10px">Das ist ein Training, keine Therapie. Wenn Stress dauerhaft stark ist oder deinen Alltag beeinträchtigt, sprich bitte mit einer Fachperson.</p></div>';
	return $h;
}
function mxst_regler( $id, $label, $wert ) { return '<div class="mxst-r"><b><span>' . esc_html( $label ) . '</span><span id="' . esc_attr( $id ) . '-v">' . (int) $wert . '/10</span></b><input type="range" min="1" max="10" step="1" id="' . esc_attr( $id ) . '" value="' . (int) $wert . '" data-o="' . esc_attr( $id ) . '-v"></div>'; }
function mxst_inner( $uid ) {
	$d = mxst_daten( $uid ); if ( empty( $d['plan'] ) ) { return mxst_form_html(); }
	$p = $d['plan']; $nr = mxst_woche_nr( $d ); $heute = wp_date( 'Y-m-d' ); $erl = (array) ( ( $d['tick'] ?? array() )[ $heute ] ?? array() );
	$h = '<div class="mxk-card"><h3>🧘 Dein Stress-Training</h3>';
	if ( ! empty( $p['ziel'] ) ) { $h .= '<p>' . esc_html( $p['ziel'] ) . '</p>'; }
	if ( ! empty( $p['sw'] ) ) { $h .= '<p class="mxk-small"><b>Schwerpunkte:</b> ' . esc_html( implode( ' · ', $p['sw'] ) ) . '</p>'; }
	if ( $nr > 4 ) { $h .= '<p class="mxk-msg"><b>🎉 Die 4 Wochen sind um.</b> Schau dir unten deinen Verlauf an. Du kannst jetzt einen neuen Check machen.</p>'; }
	$h .= '</div>';
	// Aktuelle Woche
	$ak = max( 1, min( 4, $nr ) ); $w = $p['woche'][ $ak - 1 ] ?? null;
	if ( $w ) { $h .= '<div class="mxk-card"><h3>Woche ' . (int) $ak . ' von 4: ' . esc_html( $w['t'] ) . '</h3><ul style="margin:4px 0 8px 18px">'; foreach ( $w['p'] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ul>' . ( $w['z'] ? '<p class="mxk-small"><b>Ziel:</b> ' . esc_html( $w['z'] ) . '</p>' : '' ) . '</div>'; }
	// Tagesroutine
	$h .= '<div class="mxk-card"><h3>✅ Heute</h3>';
	foreach ( array( 'm' => '🌅 Morgens', 't' => '☀️ Tagsüber', 'a' => '🌙 Abends' ) as $kz => $nm ) {
		if ( empty( $p['routine'][ $kz ] ) ) { continue; } $h .= '<p style="margin:10px 0 4px"><b>' . $nm . '</b></p>';
		foreach ( $p['routine'][ $kz ] as $i => $x ) { $key = $kz . $i; $h .= '<label class="mxst-o"><input type="checkbox" class="mxst-t" data-k="' . esc_attr( $key ) . '"' . ( in_array( $key, $erl, true ) ? ' checked' : '' ) . '><span><span class="mxst-min">' . (int) $x['min'] . ' Min.</span>' . esc_html( $x['text'] ) . '</span></label>'; }
	}
	$h .= '</div>';
	// Bewertung
	$wk = wp_date( 'o-\WW' ); $wb = (array) ( $d['wb'] ?? array() ); $cur = $wb[ $wk ] ?? array( 'r' => 4, 'g' => 4 ); $erst = reset( $wb ); if ( $erst ) { $cur = $wb[ $wk ] ?? end( $wb ); }
	$h .= '<div class="mxk-card"><h3>📊 Wie stehst du diese Woche?</h3><p class="mxk-small" style="margin:0 0 6px">Einmal pro Woche (1 = niedrig, 10 = hoch). Du kannst sie in der Woche noch ändern.</p>' . mxst_regler( 'mxst-wr', 'Wie schnell finde ich nach Stress zurück zur Ruhe?', (int) $cur['r'] ) . mxst_regler( 'mxst-wg', 'Wie gelassen fühle ich mich insgesamt?', (int) $cur['g'] )
		. '<p class="mxk-small" id="mxst-m"></p><button type="button" class="mxk-btn" data-a="wb">' . ( isset( $wb[ $wk ] ) ? 'Bewertung ändern' : 'Bewertung speichern' ) . '</button>';
	if ( $wb ) {
		ksort( $wb ); $f = reset( $wb ); $l = end( $wb );
		$dif = function ( $a, $b ) { $x = (int) $b - (int) $a; return '<span class="' . ( $x > 0 ? 'mxst-gut' : ( $x < 0 ? 'mxst-schl' : '' ) ) . '">' . ( $x > 0 ? '+' : '' ) . $x . '</span>'; };
		$h .= '<p style="margin:14px 0 4px"><b>Dein Verlauf</b></p>';
		if ( count( $wb ) > 1 ) { $h .= '<p class="mxk-small">Seit dem Start: Zurück zur Ruhe ' . (int) $f['r'] . ' → ' . (int) $l['r'] . ' (' . $dif( $f['r'], $l['r'] ) . '), Gelassenheit ' . (int) $f['g'] . ' → ' . (int) $l['g'] . ' (' . $dif( $f['g'], $l['g'] ) . ')</p>'; }
		foreach ( array_slice( array_reverse( $wb, true ), 0, 8, true ) as $k => $v ) { $h .= '<p class="mxk-small" style="margin:2px 0">' . esc_html( str_replace( '-W', ' · Woche ', $k ) ) . ': Ruhe <b>' . (int) $v['r'] . '</b> · Gelassenheit <b>' . (int) $v['g'] . '</b></p>'; }
	}
	$h .= '</div>';
	$h .= '<div class="mxk-card"><p class="mxk-small" style="margin:0 0 8px">Das ist ein Training, keine Therapie. Wenn Stress dauerhaft stark ist oder deinen Alltag beeinträchtigt, sprich bitte mit einer Fachperson.</p><button type="button" class="mxk-btn" style="background:#8a7bb8" data-a="neu">Neuen Stress-Check starten</button></div>';
	return $h;
}
function mxst_html( $uid ) {
	if ( ! mxst_sichtbar() ) { return ''; }
	return mxst_css() . '<div id="mxst" data-n="' . esc_attr( wp_create_nonce( 'mxst' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"><div id="mxst-in">' . mxst_inner( $uid ) . '</div></div>'
		. '<script>(function(){var R=document.getElementById("mxst");if(!R||R.getAttribute("data-js"))return;R.setAttribute("data-js","1");var I=document.getElementById("mxst-in"),sure=0;'
		. 'function msg(t){var m=document.getElementById("mxst-m");if(m)m.textContent=t||""}'
		. 'function ax(f,cb){var x=new FormData();for(var k in f){if(Array.isArray(f[k])){f[k].forEach(function(v){x.append(k+"[]",v)})}else x.append(k,f[k])}x.append("action","mxst");x.append("_ajax_nonce",R.getAttribute("data-n"));fetch(R.getAttribute("data-u"),{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{msg(j&&j.data?j.data:"Das hat nicht geklappt.");var b=R.querySelector("[data-a]");if(b)b.disabled=false}}).catch(function(){msg("Keine Verbindung. Bitte versuche es noch einmal.")})}'
		. 'R.addEventListener("input",function(e){var t=e.target;if(t.type==="range"){var o=document.getElementById(t.getAttribute("data-o"));if(o)o.textContent=t.value+"/10"}});'
		. 'R.addEventListener("change",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxst-t")){ax({do:"tick",k:t.getAttribute("data-k"),on:t.checked?1:0},function(){})}});'
		. 'R.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-a]"):null;if(!b)return;var a=b.getAttribute("data-a");'
		. 'if(a==="plan"){var f={do:"plan",a1:[],a2:[],a3:[],bereich:(document.getElementById("mxst-b")||{}).value||"",sr:document.getElementById("mxst-sr").value,sg:document.getElementById("mxst-sg").value};R.querySelectorAll(".mxst-f:checked").forEach(function(c){f[c.getAttribute("data-k")].push(c.value)});if(!f.a1.length&&!f.a2.length&&!f.a3.length){msg("Bitte wähle bei mindestens einer Frage eine Antwort.");return}b.disabled=true;msg("Die KI schreibt gerade deinen Plan … das dauert etwa eine Minute. Bitte diese Seite offen lassen.");ax(f,function(d){I.innerHTML=d.html;window.scrollTo(0,0)})}'
		. 'else if(a==="wb"){b.disabled=true;ax({do:"wb",r:document.getElementById("mxst-wr").value,g:document.getElementById("mxst-wg").value},function(d){I.innerHTML=d.html;msg("Gespeichert.")})}'
		. 'else if(a==="neu"){if(!sure){sure=1;b.textContent="Wirklich neu starten? Der alte Plan wird ersetzt. Nochmal tippen zum Bestätigen.";return}ax({do:"neu"},function(d){I.innerHTML=d.html;sure=0})}'
		. '})})();</script>';
}

add_action( 'wp_ajax_mxst', function () {
	check_ajax_referer( 'mxst' ); if ( ! mxst_sichtbar() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $d = mxst_daten( $uid ); $do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
	$wert = function ( $k ) { return max( 1, min( 10, (int) ( $_POST[ $k ] ?? 5 ) ) ); };
	if ( 'plan' === $do ) {
		$l = (int) get_user_meta( $uid, 'mxst_laeuft', true ); if ( $l && time() - $l < 3 * MINUTE_IN_SECONDS ) { wp_send_json_error( 'Der Plan wird schon geschrieben. Bitte kurz warten.' ); }
		$q = mxst_fragen(); $f = array();
		foreach ( array( 'a1', 'a2', 'a3' ) as $k ) { $f[ $k ] = array(); foreach ( (array) ( $_POST[ $k ] ?? array() ) as $v ) { $v = sanitize_key( wp_unslash( $v ) ); if ( isset( $q[ $k ][1][ $v ] ) ) { $f[ $k ][] = $v; } } }
		$f['bereich'] = in_array( wp_unslash( $_POST['bereich'] ?? '' ), mxst_lebensbereiche(), true ) ? sanitize_text_field( wp_unslash( $_POST['bereich'] ) ) : '';
		$f['start_r'] = $wert( 'sr' ); $f['start_g'] = $wert( 'sg' );
		update_user_meta( $uid, 'mxst_laeuft', time() );
		list( $ok, $p ) = mxst_plan_erstellen( $f ); delete_user_meta( $uid, 'mxst_laeuft' );
		if ( ! $ok ) { wp_send_json_error( (string) $p ); }
		$d = mxst_daten( $uid ); $d = array( 'f' => $f, 'plan' => $p, 'start' => time(), 'wb' => array( wp_date( 'o-\WW' ) => array( 'r' => $f['start_r'], 'g' => $f['start_g'] ) ), 'tick' => array() ) + $d;
		mxst_speichern( $uid, $d );
	} elseif ( 'wb' === $do ) {
		$d['wb'] = (array) ( $d['wb'] ?? array() ); $d['wb'][ wp_date( 'o-\WW' ) ] = array( 'r' => $wert( 'r' ), 'g' => $wert( 'g' ) ); ksort( $d['wb'] ); $d['wb'] = array_slice( $d['wb'], -30, 30, true ); mxst_speichern( $uid, $d );
	} elseif ( 'tick' === $do ) {
		$k = preg_replace( '/[^mta0-9]/', '', (string) wp_unslash( $_POST['k'] ?? '' ) ); $h = wp_date( 'Y-m-d' ); $t = (array) ( $d['tick'] ?? array() ); $l = (array) ( $t[ $h ] ?? array() );
		if ( ! empty( $_POST['on'] ) ) { $l[] = $k; } else { $l = array_diff( $l, array( $k ) ); } $t[ $h ] = array_values( array_unique( $l ) ); krsort( $t ); $d['tick'] = array_slice( $t, 0, 60, true ); mxst_speichern( $uid, $d );
		wp_send_json_success( array( 'ok' => 1 ) );
	} elseif ( 'neu' === $do ) {
		$alt = $d; unset( $d['plan'], $d['start'], $d['f'] ); $d['frueher'] = (array) ( $alt['frueher'] ?? array() ); if ( ! empty( $alt['plan'] ) ) { $d['frueher'][] = array( 'start' => (int) ( $alt['start'] ?? 0 ), 'ziel' => (string) ( $alt['plan']['ziel'] ?? '' ) ); } mxst_speichern( $uid, $d );
	}
	wp_send_json_success( array( 'html' => mxst_inner( $uid ) ) );
} );
