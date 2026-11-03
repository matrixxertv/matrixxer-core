<?php
/**
 * Matrixxer Core: Durchlauf (Präfix mxdl_), Test, nur für Administratoren.
 * Dritter Reiter in der Kachel Beobachter (neben Aspekte und Realitätssprünge): ein KI-geführtes Gespräch.
 * Sobald etwas auftaucht (Aspektwechsel, Trigger, Reaktion), führt die KI Schritt für Schritt durch Situation, Körper, Trigger,
 * Glaubenssatz, Selbsterkenntnis-Analyse, Themenzuordnung und Integration (sie simuliert das Gespräch mit dem Aspekt) bis zum Abschluss.
 * Alles wird getrennt im Protokoll gespeichert (Nutzer-Meta mxdl_chats). Auf Knopfdruck wird es zusätzlich in die normalen Reiter übernommen
 * (mxbo_add, mxbo_tadd, mxbo_gadd, mxbo_vadd und die Selbsterkenntnis-Felder), über dieselben Wege wie die einzelnen Formulare.
 */
defined( 'ABSPATH' ) || exit;

function mxdk_ok() {
	return is_user_logged_in() && current_user_can( 'manage_options' ) && function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_aspekte' ) && function_exists( 'mxbo_glaub_themen' ) && function_exists( 'mxw_claude' );
}
// Felder, die die KI aus dem Gespräch festhält (Schlüssel => [Beschriftung, maximale Länge])
function mxdk_felder() {
	return array(
		'staerke_vor' => array( '📈 Belastung am Anfang (0 bis 10)', 2 ), 'aspekt' => array( '🎭 Aspekt', 200 ), 'was' => array( '📝 Was ist passiert', 600 ), 'wo' => array( '📍 Wo, mit wem, wann', 300 ),
		'koerper' => array( '🫀 Im Körper', 200 ), 'ausloeser' => array( '⚡ Trigger (Auslöser)', 300 ), 'reaktion' => array( '↩️ Meine Reaktion', 600 ), 'darunter' => array( '🌊 Was darunter lag', 600 ),
		'glaubenssatz' => array( '💭 Glaubenssatz', 300 ), 'glaub_thema' => array( '🏷 Thema des Glaubenssatzes', 200 ), 'glaub_quelle' => array( '🌱 Woher ich ihn kenne', 200 ), 'glaub_staerke' => array( '💪 Wie stark ich ihn glaube (1 bis 5)', 1 ), 'glaub_neu' => array( '✨ Neuer, hilfreicher Satz', 300 ),
		'thema' => array( '🧩 Thema (Zuordnung)', 200 ), 'spiegel' => array( '🪞 Was mir das spiegelt', 600 ), 'warum' => array( '🌱 Warum ich es mir erschaffe', 600 ),
		'an_aspekt' => array( '🎭 Analyse: was der Aspekt wollte', 400 ), 'an_beobachter' => array( '👁 Analyse: Sicht des Beobachters', 400 ), 'an_wahres_selbst' => array( '✨ Analyse: gute Reaktion aus dem wahren Selbst', 400 ),
		'an_vergleich' => array( '🔎 Analyse: Vergleich', 500 ), 'an_rueckfrage' => array( '❓ Rückfrage', 400 ), 'an_uebung' => array( '🧪 Übung', 400 ),
		'blockiert' => array( '🚧 Was der Aspekt blockiert', 200 ), 'a1' => array( '🤝 Aspekt: Was willst du für mich erreichen?', 600 ), 'a2' => array( '🤝 Aspekt: Wovor hast du Angst?', 600 ), 'a3' => array( '🤝 Aspekt: Was brauchst du von mir?', 600 ),
		'vereinbarung' => array( '📜 Meine Vereinbarung mit ihm', 600 ), 'wahres_selbst' => array( '✨ Wie ich als wahres Selbst reagiere', 600 ), 'gefuehl' => array( '😌 Wie ich mich danach fühle', 200 ),
		'staerke_nach' => array( '📉 Belastung am Ende (0 bis 10)', 2 ), 'mitnehmen' => array( '🎁 Das nehme ich mit', 600 ), 'loslassen' => array( '🕊 Das darf ich loslassen', 300 ),
	);
}
// Abschnitte des Ablaufs (feste Reihenfolge) mit den Feldern, die jeweils festgehalten werden
function mxdk_sektionen() {
	return array(
		'aspekt' => array( '🎭 Aspekt', array( 'staerke_vor', 'aspekt', 'was', 'wo', 'koerper' ) ),
		'trigger' => array( '⚡ Trigger', array( 'ausloeser', 'reaktion', 'darunter' ) ),
		'glaub' => array( '💭 Glaubenssatz', array( 'glaubenssatz', 'glaub_thema', 'glaub_quelle', 'glaub_staerke', 'glaub_neu' ) ),
		'analyse' => array( '🔎 Analyse', array( 'thema', 'spiegel', 'warum', 'an_aspekt', 'an_beobachter', 'an_wahres_selbst', 'an_vergleich', 'an_rueckfrage', 'an_uebung' ) ),
		'integration' => array( '🤝 Integration', array( 'blockiert', 'a1', 'a2', 'a3', 'vereinbarung', 'wahres_selbst', 'gefuehl' ) ),
		'abschluss' => array( '✅ Abschluss', array( 'staerke_nach', 'mitnehmen', 'loslassen' ) ),
	);
}
// Grenzen gegen Missbrauch und hohe Kosten: Antworten pro Durchlauf, KI-Aufrufe und neue Durchläufe pro Tag, Länge einer Eingabe
function mxdk_max_u() { return 22; }
function mxdk_max_tag() { return 100; }
function mxdk_max_starts() { return 8; }
function mxdk_max_text() { return 600; }
function mxdk_tag_pruefen( $uid, $start ) {
	$t = get_user_meta( $uid, 'mxdl_tag', true ); $t = is_array( $t ) ? $t : array(); $h = wp_date( 'Y-m-d' ); $x = is_array( $t[ $h ] ?? null ) ? $t[ $h ] : array( 'c' => 0, 's' => 0 );
	if ( (int) $x['c'] >= mxdk_max_tag() ) { return 'Für heute ist das Limit an KI-Antworten erreicht. Du kannst alles bisher Festgehaltene weiterhin in deine Reiter übernehmen. Morgen geht es weiter.'; }
	if ( $start && (int) $x['s'] >= mxdk_max_starts() ) { return 'Für heute sind genug Durchläufe gestartet. Morgen geht es weiter.'; }
	return '';
}
function mxdk_tag_zaehlen( $uid, $start ) {
	$t = get_user_meta( $uid, 'mxdl_tag', true ); $t = is_array( $t ) ? $t : array(); $h = wp_date( 'Y-m-d' ); $x = is_array( $t[ $h ] ?? null ) ? $t[ $h ] : array( 'c' => 0, 's' => 0 );
	$x['c'] = (int) $x['c'] + 1; if ( $start ) { $x['s'] = (int) $x['s'] + 1; } $t[ $h ] = $x; update_user_meta( $uid, 'mxdl_tag', array_slice( $t, -3, null, true ) );
}
function mxdk_nu( $s ) { $n = 0; foreach ( (array) ( $s['msgs'] ?? array() ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { $n++; } } return $n; }
function mxdk_laden( $uid ) { $a = get_user_meta( $uid, 'mxdl_chats', true ); return is_array( $a ) ? $a : array(); }
function mxdk_sichern( $uid, $all ) { uasort( $all, function ( $p, $q ) { return (int) ( $q['upd'] ?? 0 ) - (int) ( $p['upd'] ?? 0 ); } ); update_user_meta( $uid, 'mxdl_chats', array_slice( $all, 0, 40, true ) ); }
function mxdk_titel( $s ) { $a = trim( (string) ( $s['daten']['aspekt'] ?? '' ) ); return ( '' !== $a ? $a : 'Neuer Durchlauf' ) . ' · ' . wp_date( 'j.n. H:i', (int) ( $s['ts'] ?? time() ) ); }
function mxdk_pub( $s ) {
	return array( 'id' => (string) $s['id'], 'msgs' => array_values( (array) ( $s['msgs'] ?? array() ) ), 'daten' => (object) (array) ( $s['daten'] ?? array() ), 'vs' => array_values( (array) ( $s['vs'] ?? array() ) ), 'fertig' => ! empty( $s['fertig'] ) ? 1 : 0, 'saved' => ! empty( $s['saved'] ) ? 1 : 0, 'titel' => mxdk_titel( $s ), 'ph' => isset( mxdk_sektionen()[ $s['ph'] ?? '' ] ) ? $s['ph'] : 'aspekt', 'rest' => max( 0, mxdk_max_u() - mxdk_nu( $s ) ) );
}
function mxdk_liste( $all ) {
	$o = array(); uasort( $all, function ( $p, $q ) { return (int) ( $q['upd'] ?? 0 ) - (int) ( $p['upd'] ?? 0 ); } );
	foreach ( $all as $s ) { $o[] = array( 'id' => (string) $s['id'], 'titel' => mxdk_titel( $s ), 'fertig' => ! empty( $s['fertig'] ) ? 1 : 0, 'saved' => ! empty( $s['saved'] ) ? 1 : 0, 'n' => count( array_filter( (array) ( $s['daten'] ?? array() ), function ( $v ) { return '' !== trim( (string) $v ); } ) ) ); }
	return $o;
}
function mxdk_antwort( $all, $id ) { return array( 'cur' => isset( $all[ $id ] ) ? mxdk_pub( $all[ $id ] ) : null, 'list' => mxdk_liste( $all ) ); }
function mxdk_aktuell( $all ) {
	foreach ( $all as $s ) { if ( empty( $s['saved'] ) && empty( $s['fertig'] ) && ( time() - (int) ( $s['upd'] ?? 0 ) ) < 3 * DAY_IN_SECONDS ) { return $s['id']; } }
	return '';
}

// ---- KI -------------------------------------------------------------------------------------------------------
function mxdk_system( $s, $uid ) {
	$f = mxdk_felder(); $fl = ''; foreach ( $f as $k => $d ) { $fl .= $k . ' = ' . trim( preg_replace( '/^\S+\s/u', '', $d[0] ) ) . ' (höchstens ' . $d[1] . ' Zeichen)' . "\n"; }
	$fix = "Du bist die einfühlsame, klare Begleitung im „Durchlauf“ der Matrixxer Academy. Eine Person hat gerade etwas erlebt (ein Aspektwechsel, ein Trigger, eine Reaktion) und will es SOFORT verarbeiten, damit sie es nicht mit sich herumschleppt, sondern weiterkommt. Du führst sie im Gespräch durch alles, damit alles festgehalten, verstanden und integriert wird.\n"
		. "Begriffe: Aspekte sind innere Anteile (zum Beispiel die Perfektionistin). Der Beobachter steht über allen Aspekten, nimmt wahr, ohne sich zu identifizieren, und wird nie einem Aspekt zugeordnet. Das wahre Selbst ist ruhig, klar und liebevoll.\n\n"
		. "Du bist ausschließlich für diesen Durchlauf da: kein allgemeines Gespräch, keine Beratung zu anderen Themen, keine langen Erklärungen. Wird etwas anderes gefragt, sage in einem Satz, dass du nur durch den Durchlauf führst, und kehre zur aktuellen Frage zurück. Jede Phase hat höchstens 2 bis 4 Austausche. Kommt ihr nicht voran, fasse kurz zusammen und gehe zur nächsten Phase.\n\nRegeln: Deutsch, per Du, warm, klar und konkret. Jede Antwort höchstens etwa 60 Wörter, nüchtern und sachlich. Immer nur EINE Frage auf einmal, nie ein Fragebogen. Gehe auf das ein, was sie schreibt, und frage nichts doppelt, was sie schon gesagt hat. Erfinde nichts, Vermutungen formulierst du als Möglichkeiten. Keine Diagnosen, keine Warnhinweise, keine Atemübungen. Zeigt sich eine akute Krise (zum Beispiel Gedanken, sich das Leben zu nehmen), beende den Durchlauf freundlich und ermutige sie dringend, sofort mit einem Menschen zu sprechen oder den Notruf zu wählen.\n\n"
		. "Ablauf in dieser festen Reihenfolge, damit sie jederzeit weiß, wo sie steht. Die Phasen heißen aspekt (Schritt 1 und 2), trigger (3), glaub (4), analyse (5), integration (6), abschluss (7). Innerhalb einer Phase klingt es wie ein Gespräch, nicht wie ein Formular:\n"
		. "1. Ankommen: Was ist aufgetaucht? Wie stark belastet es sie gerade von 0 bis 10 (staerke_vor)?\n"
		. "2. Aspekt: Welcher Aspekt war am Steuer? Ist es unklar, schlage 2 bis 3 passende Standardaspekte vor. Dazu Wo, mit wem oder wann, und wo im Körper sie es gespürt hat.\n"
		. "3. Trigger: Was genau hat es ausgelöst (ausloeser)? Wie hat sie reagiert (reaktion)? Was lag darunter (darunter)? Frage beim Aspekt immer nach dem Trigger.\n"
		. "4. Glaubenssatz: Schlage 2 bis 3 mögliche Glaubenssätze vor, die dieser Aspekt glaubt (als vorschlaege, so, wie der Aspekt sie sagen würde). Sie wählt oder ändert. Dazu Thema (aus der Themenliste oder ein eigenes), woher sie ihn kennt, wie stark sie ihn glaubt (1 bis 5) und ein neuer, hilfreicher Satz (mache Vorschläge).\n"
		. "5. Selbsterkenntnis wie in der Kurzanalyse: Zuerst sie selbst: Was spiegelt mir das? (spiegel) Warum erschaffe ich mir diese Situation? (warum). Danach deine Sicht (an_aspekt, an_beobachter, an_wahres_selbst, an_vergleich: würdige zuerst, was sie selbst erkannt hat, an_rueckfrage, an_uebung). Ordne alles einem Thema zu (thema). Zeigen die früheren Einträge unten ein Muster, nenne es als Möglichkeit.\n"
		. "6. Integration: SIMULIERE das Gespräch mit dem Aspekt. Du sprichst dann selbst als der Aspekt in Ich-Form (beginne die Zeile mit 🎭 und dem Aspektnamen) und beantwortest die drei Fragen: Was willst du für mich erreichen? Wovor hast du Angst? Was brauchst du von mir? Stütze dich nur auf das, was sie dir erzählt hat. Sie bestätigt oder korrigiert (a1, a2, a3 halten ihre bestätigte Fassung fest). Dann: Was blockiert dieser Aspekt (blockiert)? Mache 2 bis 3 Vorschläge für ihre Vereinbarung mit ihm (vereinbarung) und für die Reaktion aus dem wahren Selbst (wahres_selbst). Zuletzt: wie sie sich jetzt fühlt (gefuehl).\n"
		. "7. Abschluss: Frage erneut die Belastung von 0 bis 10 (staerke_nach), was sie mitnimmt (mitnehmen) und was sie loslassen darf (loslassen). Fasse in zwei bis drei Sätzen zusammen und setze fertig auf true. Sage ihr, dass sie unten auf „In meine Reiter übernehmen“ tippen kann.\n\n"
		. "Antwortformat: Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach: {\"antwort\": \"dein Text an sie\", \"vorschlaege\": [\"bis zu 4 kurze Antworten in Ich-Form, die sie antippen kann, oder leer\"], \"daten\": {\"feld\": \"Wert\"}, \"phase\": \"aspekt|trigger|glaub|analyse|integration|abschluss\", \"fertig\": false}\n"
		. "phase ist die Phase, in der ihr nach deiner Antwort seid. In daten stehen NUR Felder, die neu sind oder sich geändert haben, in ihren Worten (Zahlen als Text). Halte jede Angabe fest, sobald sie sie gemacht oder bestätigt hat. Erlaubte Felder:\n" . $fl;
	$var = 'Jetzt: ' . wp_date( 'l, j.n.Y H:i' ) . "\nStandardaspekte: " . implode( ' | ', mxbo_aspekte() ) . "\nThemen für Glaubenssätze: " . implode( ' | ', mxbo_glaub_themen() ) . "\nQuellen: " . implode( ' | ', mxbo_glaub_quellen() ) . "\n";
	if ( function_exists( 'mxse_alle' ) && function_exists( 'mxse_kurz' ) ) {
		$z = array(); foreach ( array_slice( mxse_alle( $uid ), 0, 10 ) as $r ) { $z[] = wp_date( 'j.n.', $r['ts'] ) . ' ' . ( 'a' === $r['typ'] ? 'Aspektwechsel' : 'Trigger' ) . ': ' . mxse_kurz( $r['titel'], 80 ); }
		if ( $z ) { $var .= "Frühere Einträge der Person (neueste zuerst):\n" . implode( "\n", $z ) . "\n"; }
	}
	$nu = mxdk_nu( $s ); $var .= 'Antworten der Person bisher: ' . $nu . ' von höchstens ' . mxdk_max_u() . ".\n" . ( $nu >= mxdk_max_u() - 5 ? "Führe jetzt zügig zum Abschluss, es bleiben nur noch wenige Antworten.\n" : '' ) . 'Aktuelle Phase: ' . ( $s['ph'] ?? 'aspekt' ) . ".\n";
	$var .= "Bisher in diesem Durchlauf festgehalten: " . wp_json_encode( (object) (array) ( $s['daten'] ?? array() ), JSON_UNESCAPED_UNICODE );
	return array( $fix, $var );
}
function mxdk_parse( $txt ) {
	$t = trim( (string) $txt ); $t = preg_replace( '/^```(?:json)?\s*|\s*```$/u', '', $t );
	$a = strpos( $t, '{' ); $b = strrpos( $t, '}' );
	if ( false !== $a && $b > $a ) { $j = json_decode( substr( $t, $a, $b - $a + 1 ), true ); if ( is_array( $j ) && isset( $j['antwort'] ) ) { return $j; } }
	if ( false !== $a && preg_match( '/"antwort"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/su', $t, $m ) ) { $x = json_decode( '"' . $m[1] . '"' ); if ( is_string( $x ) && '' !== $x ) { return array( 'antwort' => $x ); } }
	return array( 'antwort' => $t );
}
// Eine Runde: Nutzertext (leer beim Start) anhängen, KI fragen, Antwort und Daten übernehmen
function mxdk_runde( $uid, $s, $text ) {
	if ( '' !== $text && mxdk_nu( $s ) >= mxdk_max_u() ) { return array( false, 'Dieser Durchlauf hat seine Höchstlänge erreicht. Übernimm ihn jetzt in deine Reiter und starte bei Bedarf einen neuen.' ); }
	$lim = mxdk_tag_pruefen( $uid, '' === $text && empty( $s['msgs'] ) ); if ( '' !== $lim ) { return array( false, $lim ); }
	$msgs = (array) $s['msgs']; if ( '' !== $text ) { $msgs[] = array( 'r' => 'u', 't' => $text ); }
	$api = array( array( 'role' => 'user', 'content' => 'Ich möchte einen Durchlauf beginnen.' ) );
	foreach ( array_slice( $msgs, -14 ) as $m ) { $api[] = array( 'role' => 'u' === $m['r'] ? 'user' : 'assistant', 'content' => (string) $m['t'] ); }
	list( $ok, $out ) = mxw_claude( mxdk_system( $s, $uid ), $api, 1400, 'aspekte' );
	mxdk_tag_zaehlen( $uid, '' === $text && empty( $s['msgs'] ) );
	if ( ! $ok ) { return array( false, (string) $out ); }
	$j = mxdk_parse( $out ); $antwort = trim( (string) ( $j['antwort'] ?? '' ) ); if ( '' === $antwort ) { return array( false, 'Die KI hat nichts geantwortet. Bitte versuche es noch einmal.' ); }
	$msgs[] = array( 'r' => 'a', 't' => mb_substr( $antwort, 0, 3000 ) );
	$fl = mxdk_felder(); $d = (array) ( $s['daten'] ?? array() );
	foreach ( (array) ( $j['daten'] ?? array() ) as $k => $v ) {
		if ( ! isset( $fl[ $k ] ) || ! is_scalar( $v ) ) { continue; }
		$v = mb_substr( trim( sanitize_textarea_field( (string) $v ) ), 0, $fl[ $k ][1] ); if ( '' !== $v ) { $d[ $k ] = $v; }
	}
	$vs = array(); foreach ( (array) ( $j['vorschlaege'] ?? array() ) as $v ) { if ( is_string( $v ) && '' !== trim( $v ) ) { $vs[] = mb_substr( trim( sanitize_text_field( $v ) ), 0, 160 ); } }
	$ph = (string) ( $j['phase'] ?? '' ); if ( isset( mxdk_sektionen()[ $ph ] ) ) { $s['ph'] = $ph; }
	$s['msgs'] = $msgs; $s['daten'] = $d; $s['vs'] = array_slice( $vs, 0, 4 ); $s['upd'] = time(); if ( ! empty( $j['fertig'] ) ) { $s['fertig'] = 1; }
	return array( true, $s );
}

add_action( 'wp_ajax_mxdl', function () {
	check_ajax_referer( 'mxbo', 'n' ); if ( ! mxdk_ok() ) { wp_send_json_error( 'Dieser Bereich ist nur für Administratoren.' ); }
	$uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $all = mxdk_laden( $uid );
	if ( 'start' === $do ) {
		$s = array( 'id' => substr( md5( $uid . microtime() ), 0, 12 ), 'ts' => time(), 'upd' => time(), 'msgs' => array(), 'daten' => array(), 'vs' => array(), 'fertig' => 0, 'saved' => 0, 'ph' => 'aspekt' );
		$r = mxdk_runde( $uid, $s, '' ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		$all[ $r[1]['id'] ] = $r[1]; mxdk_sichern( $uid, $all ); wp_send_json_success( mxdk_antwort( $all, $r[1]['id'] ) );
	}
	if ( 'liste' === $do ) { wp_send_json_success( array( 'list' => mxdk_liste( $all ) ) ); }
	if ( 'del' === $do ) { unset( $all[ $id ] ); mxdk_sichern( $uid, $all ); wp_send_json_success( array( 'cur' => null, 'list' => mxdk_liste( $all ) ) ); }
	if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Dieses Gespräch finde ich nicht mehr.' ); }
	if ( 'open' === $do ) { wp_send_json_success( mxdk_antwort( $all, $id ) ); }
	if ( 'send' === $do ) {
		$text = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ), 0, mxdk_max_text() ); if ( '' === $text ) { wp_send_json_error( 'Bitte schreibe zuerst etwas.' ); }
		$r = mxdk_runde( $uid, $all[ $id ], $text ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		$all[ $id ] = $r[1]; mxdk_sichern( $uid, $all ); wp_send_json_success( mxdk_antwort( $all, $id ) );
	}
	if ( 'gespeichert' === $do ) {
		$aid = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['aid'] ?? '' ) ); $d = (array) ( $all[ $id ]['daten'] ?? array() );
		// Selbsterkenntnis-Felder und Kurzanalyse am Aspektwechsel ergänzen
		if ( '' !== $aid && function_exists( 'mxse_aendern' ) && function_exists( 'mxse_felder' ) ) {
			$fl = mxse_felder(); $g = function ( $k ) use ( $d ) { return trim( (string) ( $d[ $k ] ?? '' ) ); };
			$map = array( 'sp' => $g( 'spiegel' ), 'wa' => $g( 'warum' ), 'kp' => $g( 'koerper' ), 'sa' => trim( $g( 'a1' ) . ' ' . $g( 'a2' ) ), 'sw' => $g( 'wahres_selbst' ) );
			$ki = '' !== $g( 'an_vergleich' ) ? array( 'vg' => $g( 'an_vergleich' ), 'rf' => $g( 'an_rueckfrage' ), 'ue' => $g( 'an_uebung' ), 'tr' => '', 'ts' => time(), 'as' => $g( 'an_aspekt' ), 'be' => $g( 'an_beobachter' ), 'ws' => $g( 'an_wahres_selbst' ) ) : null;
			mxse_aendern( $uid, 'a:' . $aid, function ( $se ) use ( $map, $ki, $fl ) {
				foreach ( $map as $k => $v ) { $v = mb_substr( $v, 0, (int) $fl[ $k ] ); if ( '' !== $v ) { $se[ $k ] = $v; } }
				if ( empty( $se['t0'] ) && ( ! empty( $se['sp'] ) || ! empty( $se['wa'] ) ) ) { $se['t0'] = time(); }
				if ( $ki ) { $se['ki'] = $ki; } return $se;
			} );
		}
		$all[ $id ]['saved'] = 1; $all[ $id ]['upd'] = time(); mxdk_sichern( $uid, $all ); wp_send_json_success( mxdk_antwort( $all, $id ) );
	}
	wp_send_json_error();
} );

// ---- Darstellung -----------------------------------------------------------------------------------------------
function mxdk_css() {
	return '<style>.mxdl-badge{display:inline-block;margin:0 0 10px;padding:4px 10px;border-radius:999px;background:#fff7e0;border:1px solid #ecd48a;color:#4a3b05;font-size:12.5px;font-weight:700}'
		. '.mxdl-kopf{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:0 0 8px}.mxdl-kopf b{font-size:18px;color:#14112b}.mxdl-hint{font-size:14px;color:#5a567a;margin:0 0 8px!important}.mxdl-m{font-size:14px;margin:0 0 8px;color:#2d1b69}'
		. '.mxdl-go{display:block;width:100%;min-height:48px;border:0;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:17px;font-weight:800;cursor:pointer;margin:0 0 10px;box-shadow:none;padding:6px 10px;line-height:1.2}.mxdl-go.zw{background:#efe9ff;color:#4b2fd0}.mxdl-go.gruen{background:linear-gradient(135deg,#2e9d5f,#1f7344)}.mxdl-go:disabled{opacity:.6}.mxdl-go.mxdl-sm{display:inline-block;width:auto;min-height:38px;font-size:14px;padding:6px 12px;margin:0}'
		. '#mxdl-chat{margin:0 0 8px}.mxdl-b{max-width:94%;padding:10px 13px;border-radius:16px;margin:0 0 8px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:16px;line-height:1.5}.mxdl-b.a{background:#fff;border:1px solid #ddd5f6;color:#14112b;border-bottom-left-radius:4px}.mxdl-b.u{background:#7c4dff;color:#fff;margin-left:auto;border-bottom-right-radius:4px}.mxdl-b.d{opacity:.7;font-style:italic}'
		. '#mxdl-vs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}#mxdl-vs button{border:1px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:14px;padding:8px 12px;font-size:14.5px;font-weight:600;cursor:pointer;text-align:left;box-shadow:none;width:auto;line-height:1.3}'
		. '#mxdl-t{min-height:64px}.mxdl-phs{display:flex;flex-wrap:wrap;gap:4px;margin:0 0 6px}.mxdl-pc{border:1px solid #cfc3f5;background:#fff;color:#6b6585;border-radius:999px;padding:4px 9px;font-size:12.5px;font-weight:700}.mxdl-pc.on{background:#7c4dff;color:#fff;border-color:#7c4dff}.mxdl-pc.ok{background:#e4f5ea;color:#1f7344;border-color:#a9d9bb}.mxdl-sec{border-left:5px solid #cfc3f5;padding:2px 0 2px 10px;margin:0 0 10px}.mxdl-sec.on{border-left-color:#7c4dff;background:#f5f3fb}.mxdl-sec>b{font-size:15px;color:#2a1670}.mxdl-leer{color:#8a7fb5;font-size:13.5px!important;font-style:italic}.mxdl-fest{margin:8px 0}.mxdl-fest>summary{cursor:pointer;font-weight:700;color:#4b2fd0;padding:6px 0}.mxdl-fest p{margin:0 0 6px;font-size:14.5px}.mxdl-fest small{color:#5a567a;display:block}'
		. '.mxdl-li{display:flex;gap:8px;align-items:center;border-top:1px solid #e6e0fa;padding:9px 0}.mxdl-li:first-child{border-top:0}.mxdl-li span{flex:1;min-width:0;overflow-wrap:anywhere}.mxdl-li small{display:block;color:#5a567a}'
		. '@media(max-width:480px){.mxbo-nav button{font-size:13px;overflow-wrap:anywhere;hyphens:auto}}</style>';
}
function mxdk_js( $init ) {
	$js = <<<'JS'
<script>(function(){if(window.mxdlJ)return;window.mxdlJ=1;var U=__U__,N=__N__,L=__L__,I=__I__;
var C=I.cur||null,LIST=I.list||[],busy=false;
function $(i){return document.getElementById(i)}
function P(){return document.querySelector('.mxbo-pane[data-t="durchlauf"]')}
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function ax(f,cb,er){var x=new FormData();if(!f.action)f.action="mxdl";for(var k in f)x.append(k,f[k]);x.append("n",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{if(er)er();alert(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.")}}).catch(function(){if(er)er();alert("Keine Verbindung. Bitte versuche es gleich noch einmal.")})}
function DK(id){return "mxdl_done_"+id}
function getDone(id){try{return JSON.parse(sessionStorage.getItem(DK(id))||"{}")||{}}catch(e){return{}}}
function setDone(id,d){try{sessionStorage.setItem(DK(id),JSON.stringify(d))}catch(e){}}
function s5(v){v=parseInt(v,10);if(isNaN(v))return"";return String(Math.max(1,Math.min(5,Math.ceil(v/2))))}
function bubble(r,t,extra){var b=el("div","mxdl-b "+r+(extra?" "+extra:""),t);return b}
function render(){var chat=$("mxdl-chat");if(!chat)return;chat.innerHTML="";
var has=!!(C&&C.msgs&&C.msgs.length);$("mxdl-intro").style.display=has?"none":"block";$("mxdl-in").style.display=has&&!(C.rest===0)?"block":"none";
if(has){C.msgs.forEach(function(m){chat.appendChild(bubble(m.r,m.t))})}
if(busy){chat.appendChild(bubble("a","Die KI überlegt …","d"))}
var vs=$("mxdl-vs");vs.innerHTML="";if(has&&!busy&&C.vs){C.vs.forEach(function(t){var b=el("button","",t);b.type="button";b.setAttribute("data-dl","chip");vs.appendChild(b)})}
var ph=$("mxdl-ph");ph.innerHTML="";var pi=-1;if(has){L.forEach(function(g,i){if(g[0]===C.ph)pi=i});var ps=el("div","mxdl-phs");L.forEach(function(g,i){var c=el("span","mxdl-pc"+(i===pi&&!C.fertig?" on":"")+(i<pi||C.fertig?" ok":""),g[1]);ps.appendChild(c)});ph.appendChild(ps);ph.appendChild(el("p","mxdl-hint",(C.fertig?"Abschluss erreicht.":"Schritt "+(pi+1)+" von "+L.length+": "+(L[pi]?L[pi][1]:""))+(typeof C.rest==="number"?" · noch "+C.rest+" Antworten möglich":"")))}
var fb=$("mxdl-fest-b"),n=0;fb.innerHTML="";if(C&&C.daten){L.forEach(function(g,i){var box=el("div","mxdl-sec"+(i===pi&&!C.fertig?" on":""));box.appendChild(el("b",null,g[1]));var k=0;g[2].forEach(function(f){var v=C.daten[f[0]];if(v){n++;k++;var p=el("p");p.appendChild(el("small",null,f[1]));p.appendChild(document.createTextNode(v));box.appendChild(p)}});if(!k)box.appendChild(el("p","mxdl-leer","noch offen"));fb.appendChild(box)})}
$("mxdl-fest-n").textContent="("+n+")";$("mxdl-fest").style.display=has?"block":"none";
var ub=$("mxdl-ue"),d=(C&&C.daten)||{},kann=has&&!C.saved&&(d.aspekt||d.ausloeser||d.glaubenssatz||d.a1);ub.style.display=kann?"block":"none";
var sm=$("mxdl-sv");sm.textContent=has&&C.saved?"✅ Dieser Durchlauf ist in deine Reiter übernommen. Er bleibt zusätzlich im Protokoll.":"";
var li=$("mxdl-liste");if(li){li.innerHTML="";if(!LIST.length){li.appendChild(el("p","mxdl-hint","Noch kein Durchlauf gespeichert."))}LIST.forEach(function(x){var r=el("div","mxdl-li"),s=el("span",null,x.titel),sm2=el("small",null,(x.saved?"✅ übernommen":x.fertig?"abgeschlossen":"begonnen")+" · "+x.n+" Angaben");s.appendChild(sm2);r.appendChild(s);var o=el("button","mxdl-go zw mxdl-sm","Öffnen");o.type="button";o.setAttribute("data-dl","open");o.setAttribute("data-id",x.id);r.appendChild(o);var dd=el("button","mxdl-go zw mxdl-sm","🗑");dd.type="button";dd.setAttribute("data-dl","del");dd.setAttribute("data-id",x.id);dd.setAttribute("aria-label","Durchlauf löschen");r.appendChild(dd);li.appendChild(r)})}
try{chat.lastChild&&chat.lastChild.scrollIntoView({block:"nearest"})}catch(e){}}
function zeig(){var p=P(),b=p&&p.querySelector('.mxbo-sub button[data-s="eintragen"]');if(b)b.click()}
function start(){if(busy)return;busy=true;C={id:"",msgs:[],vs:[],daten:{}};render();$("mxdl-intro").style.display="none";$("mxdl-in").style.display="block";ax({do:"start"},function(d){busy=false;C=d.cur;LIST=d.list;render();zeig()},function(){busy=false;C=null;render()})}
function senden(){if(busy||!C||!C.id)return;var t=$("mxdl-t"),v=t.value.trim();if(!v){return}busy=true;var vor=v;C.msgs.push({r:"u",t:v});t.value="";render();ax({do:"send",id:C.id,text:v},function(d){busy=false;C=d.cur;LIST=d.list;render()},function(){busy=false;C.msgs.pop();t.value=vor;render()})}
function uebernehmen(b){var d=C.daten||{},id=C.id,D=getDone(id),S=[];
S.push({k:"a",ok:!!d.aspekt,mk:function(){var t=[d.was,d.koerper?"Körper: "+d.koerper:""].filter(Boolean).join(" · ");return{action:"mxbo_add",k:"a",w:d.aspekt,t:t,o:d.wo||""}},after:function(r){D.aid=r.nid||"";D.d=r.nd||"";D.z=r.nz||""}});
S.push({k:"t",ok:!!(d.ausloeser||d.reaktion),mk:function(){return{action:"mxbo_tadd",td:D.d||"",tz:D.z||"",tw:d.ausloeser||d.was||"",ta:"",tr:d.reaktion||"",tu:d.darunter||"",tp:d.aspekt||"",ts:s5(d.staerke_vor),tx:d.wahres_selbst||""}}});
S.push({k:"g",ok:!!d.glaubenssatz,mk:function(){return{action:"mxbo_gadd",th:d.glaub_thema||d.thema||"Sonstiges",t:d.glaubenssatz,w:d.aspekt||"",q:d.glaub_quelle||"",s:d.glaub_staerke||"",neu:d.glaub_neu||""}}});
S.push({k:"v",ok:!!(d.aspekt&&(d.a1||d.a2||d.a3||d.vereinbarung)),mk:function(){return{action:"mxbo_vadd",w:d.aspekt,was:d.blockiert||"",wann:d.wo||"",a1:d.a1||"",a2:d.a2||"",a3:d.a3||"",ang:d.vereinbarung||"",gef:d.gefuehl||""}}});
b.disabled=true;b.textContent="Wird übernommen …";
function run(i){if(i>=S.length){ax({do:"gespeichert",id:id,aid:D.aid||""},function(r){C=r.cur;LIST=r.list;b.disabled=false;b.textContent="✅ In meine Reiter übernehmen";render()},function(){b.disabled=false;b.textContent="✅ In meine Reiter übernehmen"});return}
var s=S[i];if(!s.ok||D[s.k]){run(i+1);return}
ax(s.mk(),function(r){D[s.k]=1;if(s.after)s.after(r);setDone(id,D);run(i+1)},function(){b.disabled=false;b.textContent="✅ In meine Reiter übernehmen (erneut versuchen)"})}
run(0)}
document.addEventListener("click",function(e){var t=e.target;if(!t||!t.closest)return;var p=P();if(!p)return;var b=t.closest("[data-dl]");if(!b||!p.contains(b))return;e.preventDefault();var a=b.getAttribute("data-dl");
if(a==="neu"||a==="start"){if(a==="neu"&&C&&C.msgs&&C.msgs.length&&!C.saved&&!confirm("Der aktuelle Durchlauf bleibt im Protokoll. Einen neuen beginnen?"))return;start()}
else if(a==="senden"){senden()}
else if(a==="chip"){var ta=$("mxdl-t");ta.value=(ta.value?ta.value+" ":"")+b.textContent;ta.focus()}
else if(a==="uebernehmen"){uebernehmen(b)}
else if(a==="open"){ax({do:"open",id:b.getAttribute("data-id")},function(d){C=d.cur;LIST=d.list;render();zeig()})}
else if(a==="del"){if(confirm("Diesen Durchlauf aus dem Protokoll löschen? Was schon in deine Reiter übernommen wurde, bleibt dort.")){ax({do:"del",id:b.getAttribute("data-id")},function(d){if(C&&C.id===b.getAttribute("data-id"))C=null;LIST=d.list;render()})}}
});
document.addEventListener("keydown",function(e){if(e.target&&e.target.id==="mxdl-t"&&e.key==="Enter"&&(e.ctrlKey||e.metaKey)){e.preventDefault();senden()}});
render();
})();</script>
JS;
	$fl = mxdk_felder(); $L = array(); foreach ( mxdk_sektionen() as $k => $sk ) { $fs = array(); foreach ( $sk[1] as $f ) { $fs[] = array( $f, $fl[ $f ][0] ); } $L[] = array( $k, $sk[0], $fs ); }
	$j = function ( $x ) { return wp_json_encode( $x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); };
	return str_replace( array( '__U__', '__N__', '__L__', '__I__' ), array( $j( admin_url( 'admin-ajax.php' ) ), $j( wp_create_nonce( 'mxbo' ) ), $j( $L ), $j( $init ) ), $js );
}
function mxdk_pane( $uid ) {
	$all = mxdk_laden( $uid ); $cid = mxdk_aktuell( $all ); $init = array( 'cur' => $cid ? mxdk_pub( $all[ $cid ] ) : null, 'list' => mxdk_liste( $all ) );
	$sub = '<div class="mxbo-sub mxdl-sub"><button type="button" data-s="eintragen">💬 Gespräch</button><button type="button" data-s="protokoll">📜 Protokoll</button></div>';
	$chat = '<div class="mxbo-card"><div class="mxdl-kopf"><b>🧭 Durchlauf</b><button type="button" class="mxdl-go zw mxdl-sm" data-dl="neu">＋ Neu</button></div>'
		. '<div id="mxdl-intro"><p class="mxdl-hint">Ist gerade etwas aufgetaucht, ein Trigger oder ein Aspektwechsel? Dann verarbeite es jetzt, damit du es nicht mit dir herumträgst. Die KI führt dich im Gespräch durch alles: Situation, Trigger, Glaubenssatz, Analyse, Thema und die Integration mit deinem Aspekt. Du antwortest einfach, die KI hält alles fest.</p><button type="button" class="mxdl-go" data-dl="start">Jetzt verarbeiten</button></div>'
		. '<div id="mxdl-ph"></div><div id="mxdl-chat"></div><div id="mxdl-vs"></div>'
		. '<div id="mxdl-in" style="display:none"><textarea id="mxdl-t" rows="3" maxlength="600" placeholder="Deine Antwort … (tippe oben einen Vorschlag an, um ihn zu übernehmen)" aria-label="Deine Antwort"></textarea><button type="button" class="mxdl-go" data-dl="senden">Senden</button></div>'
		. '<details class="mxdl-fest" id="mxdl-fest" style="display:none" open><summary>📌 Das ist festgehalten <span id="mxdl-fest-n"></span></summary><div id="mxdl-fest-b"></div></details>'
		. '<button type="button" class="mxdl-go gruen" id="mxdl-ue" data-dl="uebernehmen" style="display:none">✅ In meine Reiter übernehmen</button><p class="mxdl-m" id="mxdl-sv"></p>'
		. '<p class="mxdl-hint">Alles wird automatisch im Protokoll gespeichert. Mit „In meine Reiter übernehmen“ landet es zusätzlich bei Aspekte, Trigger, Glaubenssätzen, Integration und Selbsterkenntnis.</p></div>';
	$prot = '<div class="mxbo-card"><div class="mxdl-kopf"><b>📜 Meine Durchläufe</b></div><div id="mxdl-liste"></div></div>';
	return mxdk_css() . '<div class="mxbo-pane" data-t="durchlauf"><span class="mxdl-badge">🔒 Test: nur für Administratoren sichtbar</span>' . $sub
		. '<div class="mxbo-sp" data-s="eintragen">' . $chat . '</div><div class="mxbo-sp" data-s="protokoll">' . $prot . '</div></div>' . mxdk_js( $init );
}
add_filter( 'mxbo_nav_extra', function ( $h, $uid = 0 ) { return mxdk_ok() ? $h . '<button type="button" data-t="durchlauf">🧭 Durchlauf</button>' : $h; }, 10, 2 );
add_filter( 'mxbo_panes_extra', function ( $h, $uid = 0 ) { return mxdk_ok() ? $h . mxdk_pane( (int) $uid ) : $h; }, 10, 2 );
