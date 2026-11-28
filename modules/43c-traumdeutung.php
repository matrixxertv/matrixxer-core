<?php
/**
 * Traumdeutung: Fragen an das eigene Traumjournal (Administratorin und Personen mit Zugang zum Bereich Traumdeutung im Mentor Portal).
 * Ablauf: Frage -> KI-Suchhilfe macht daraus Suchbegriffe/Filter -> passende Traeume werden ausgewaehlt -> KI deutet und antwortet.
 * Die Traeume bleiben privat; zur Beantwortung werden die ausgewaehlten Auszuege an die Claude-API gesendet.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxtd_ok() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_hat_zugang' ) && mxp_hat_zugang( 'traumdeutung' ) ) ) && function_exists( 'mxw_claude' ) && function_exists( 'mxtr_t' ); }

/** Sucht passende Traeume. $f: begriffe[], von, bis, art ('', 'hypno', 'traum'). Rueckgabe: array( Zeilen, Gesamtzahl der Treffer ). */
function mxtd_suche( $uid, $f, $alle = false, $limit = 3000 ) {
	global $wpdb; $w = 'user_id=%d'; $a = array( (int) $uid );
	if ( ! empty( $f['von'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['von'] ) ) { $w .= ' AND tag>=%s'; $a[] = $f['von']; }
	if ( ! empty( $f['bis'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['bis'] ) ) { $w .= ' AND tag<=%s'; $a[] = $f['bis']; }
	$art = (string) ( $f['art'] ?? '' );
	if ( 'hypno' === $art ) { $w .= " AND (art LIKE 'hypno%' OR wann LIKE 'hyp\\_%')"; } elseif ( 'traum' === $art ) { $w .= " AND art NOT LIKE 'hypno%' AND wann NOT LIKE 'hyp\\_%'"; }
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, wann, art, essenz, tags, text FROM ' . mxtr_t( 'seq' ) . ' WHERE ' . $w . ' ORDER BY tag DESC, id DESC LIMIT ' . (int) $limit, $a ) );
	$terms = array(); foreach ( (array) ( $f['begriffe'] ?? array() ) as $t ) { $t = trim( (string) $t ); if ( mb_strlen( $t ) >= 2 && count( $terms ) < 30 ) { $terms[] = $t; } }
	if ( $alle || ! $terms ) { return array( $rows, count( $rows ) ); }
	$out = array();
	foreach ( $rows as $r ) {
		$hay = $r->text . ' ' . $r->essenz . ' ' . $r->tags; $hit = false;
		foreach ( $terms as $t ) {
			if ( mb_strlen( $t ) <= 3 ) { if ( preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $t, '/' ) . '(?![\p{L}\p{N}])/iu', $hay ) ) { $hit = true; break; } }
			elseif ( false !== mb_stripos( $hay, $t ) ) { $hit = true; break; }
		}
		if ( $hit ) { $out[] = $r; }
	}
	return array( $out, count( $out ) );
}

/** Baut den Material-Block fuer die KI mit Zeichenbudget. Rueckgabe: array( Text, Anzahl gezeigt ). */
function mxtd_block( $rows, $budget = 70000 ) {
	$n = count( $rows ); if ( ! $n ) { return array( '', 0 ); }
	$je = (int) max( 500, min( 3500, floor( $budget / $n ) ) ); $max = (int) floor( $budget / $je ); $rows = array_slice( $rows, 0, $max ); $rows = array_reverse( $rows ); // zeitlich aufsteigend
	$wl = function_exists( 'mxtr_wann' ) ? mxtr_wann() : array(); $o = array();
	foreach ( $rows as $r ) {
		$t = strtotime( $r->tag . ' 12:00:00 UTC' ); $kop = ( $t ? gmdate( 'j.n.Y', $t ) : $r->tag ) . ' · ' . ( $wl[ $r->wann ] ?? $r->wann ) . ( 0 === strpos( (string) $r->art, 'hypno' ) ? ' · Hypnagog' : '' ) . ( '' !== (string) $r->essenz ? ' · Essenz: ' . $r->essenz : '' );
		$o[] = '[' . $kop . "]\n" . mb_substr( trim( (string) $r->text ), 0, $je );
	}
	return array( implode( "\n\n---\n\n", $o ), count( $rows ) );
}

/** KI-Aufruf mit bis zu 2 Wiederholungen, wenn Claude kurz ueberlastet ist (HTTP 503/529). */
function mxtd_ki( $sys, $msgs, $max ) {
	$res = array( false, '' );
	for ( $i = 0; $i < 3; $i++ ) {
		$res = mxw_claude( $sys, $msgs, $max, 'traumdeutung' );
		if ( $res[0] || ! preg_match( '/\b(503|529|502|504)\b|overload|temporarily/i', (string) $res[1] ) ) { break; }
		if ( $i < 2 ) { sleep( 3 + $i * 3 ); }
	}
	if ( ! $res[0] && preg_match( '/\b(503|529|502|504)\b|overload|temporarily/i', (string) $res[1] ) ) { $res[1] = 'Die KI ist gerade kurz überlastet (Claude meldet HTTP 503). Das liegt nicht an deinen Träumen: bitte in ein bis zwei Minuten noch einmal auf „Fragen“ tippen.'; }
	return $res;
}

function mxtd_json( $s ) { if ( preg_match( '/\{.*\}/s', (string) $s, $m ) ) { $j = json_decode( $m[0], true ); if ( is_array( $j ) ) { return $j; } } return array(); }

add_action( 'wp_ajax_mxtd_glossar', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Nur für Administratoren.' ); }
	update_user_meta( get_current_user_id(), 'mxtd_glossar', mb_substr( sanitize_textarea_field( wp_unslash( $_POST['g'] ?? '' ) ), 0, 3000 ) ); wp_send_json_success();
} );

function mxtd_sys() {
	return "Du bist Traum-Deuterin und Gesprächspartnerin für {{NAME}}, die seit vielen Jahren Bewusstseinsforschung betreibt (Klarträume, Hypnagogie, Astralreisen; Matrixxer Academy). Du bekommst Auszüge aus {{NAME}}s privatem Traumjournal und eine Frage dazu.\n"
		. "Regeln:\n- Antworte auf Deutsch, in der Du-Form, warm, klar und differenziert, ohne esoterische Überhöhung und ohne Floskeln.\n"
		. "- Beziehe dich konkret auf die gelieferten Träume (Datum nennen, kurz zitieren). Erfinde nichts, was nicht in den Auszügen steht.\n"
		. "- Deutungen sind Angebote, keine Tatsachen: nenne bei Bedarf 2 bis 3 mögliche Lesarten (symbolisch, emotional, im Kontext von {{NAME}}s Leben und eigenen Begriffen) und frage am Ende höchstens eine passende Rückfrage.\n"
		. "- Bei Fragen nach Mustern, Häufigkeit oder Entwicklung (z. B. Beziehungsstatus, Gefühle, wiederkehrende Personen oder Symbole): ordne zeitlich, benenne Veränderungen und Wiederholungen und sage ehrlich, wenn die Auswahl dafür zu klein oder zu begrenzt ist.\n"
		. "- " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'traum' ) : '' )
		. "- Wenn unten ein LEBENSBILD steht (Auszug aus Logbuch, Beobachter, Deep Dive oder Ruhepol), verbinde die Träume behutsam mit dem, was gerade in ihrem Leben los ist: Gefühle, Trigger, Stress, Tage rund um den Traum. Benenne Zusammenhänge als Möglichkeit, nicht als Tatsache, und erfinde nichts, was dort nicht steht.\n"
		. "- Keine medizinischen oder psychiatrischen Diagnosen, keine Vorhersagen der Zukunft.\n- Halte dich kompakt (höchstens etwa 450 Wörter), kurze Absätze, wenige Listen, und schließe die Antwort immer vollständig ab. Nenne keine Nummern oder IDs, nur Datumsangaben.";
}
/** Ausgewählte Träume (Auswahl in Träume & Deutung): nur eigene Einträge, wie mxtd_suche als Objekte */
function mxtd_rows_ids( $uid, $ids ) {
	global $wpdb; $ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) ); $ids = array_slice( $ids, 0, 60 ); if ( ! $ids ) { return array( array(), 0 ); }
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, wann, art, essenz, tags, text FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND id IN (' . implode( ',', $ids ) . ') ORDER BY tag DESC, id DESC', (int) $uid ) );
	return array( $rows, count( $rows ) );
}
function mxtd_arbeit( $uid, $q, $hraw, $kurz = false, $ids = array() ) {
	$hist = json_decode( (string) $hraw, true ); $hist = is_array( $hist ) ? array_slice( $hist, -8 ) : array(); $msgs = array();
	foreach ( $hist as $m ) { $r = ( $m['r'] ?? '' ) === 'a' ? 'assistant' : 'user'; $t = trim( mb_substr( (string) ( $m['t'] ?? '' ), 0, 4000 ) ); if ( '' !== $t ) { if ( $msgs && $msgs[ count( $msgs ) - 1 ]['role'] === $r ) { continue; } $msgs[] = array( 'role' => $r, 'content' => $t ); } }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	if ( $msgs && 'user' === $msgs[ count( $msgs ) - 1 ]['role'] ) { array_pop( $msgs ); }
	$glossar = (string) get_user_meta( $uid, 'mxtd_glossar', true ); $heute = current_time( 'Y-m-d' ); 
	// Schritt 1: Suchhilfe
	$s1 = "Du bist eine Suchhilfe für ein privates Traumjournal. Heute ist der $heute. Mache aus der Frage Suchparameter. Antworte NUR mit JSON, ohne Text drumherum:\n"
		. '{"begriffe":["..."],"von":"JJJJ-MM-TT oder leer","bis":"JJJJ-MM-TT oder leer","art":"hypno | traum | leer","alle":true/false,"folge":true/false}' . "\n"
		. "begriffe: Wörter, nach denen im Traumtext gesucht wird (Namen, Orte, Symbole): immer auch Kürzel, Schreibvarianten, Vor- und Nachnamen und Beugungen, laut Glossar. Maximal 25.\n"
		. "alle=true, wenn die Frage alle Träume betrifft (Gesamtmuster, Entwicklung, ohne bestimmte Person oder bestimmtes Thema); dann begriffe leer lassen.\n"
		. "folge=true, wenn die Frage nur eine Nachfrage zu den zuletzt gezeigten Träumen ist (\"was könnte das bedeuten?\", \"und der zweite?\"), ohne neue Suche.\n"
		. "von/bis nur setzen, wenn ein Zeitraum genannt wird. art nur setzen, wenn ausdrücklich nur Hypnagog-Erlebnisse oder nur normale Träume gemeint sind.\n"
		. ( '' !== trim( $glossar ) ? "Glossar der Person (eigene Kürzel und Begriffe):\n" . $glossar : '' );
	$ckey = 'mxtd_ctx_' . $uid; $ctx = ( $msgs || $kurz ) ? get_transient( $ckey ) : false;
	if ( $kurz && ( ! is_array( $ctx ) || empty( $ctx['msgs'] ) ) ) { return array( 'ok' => false, 'd' => 'Für eine Kurzfassung brauche ich zuerst ein Gespräch. Bitte stelle erst eine Frage.' ); }
	if ( $kurz ) { $f = array( 'folge' => true ); }
	elseif ( $ids ) { $f = array(); } // ausgewählte Träume: keine Suchhilfe nötig
	else {
		$m1 = array_slice( $msgs, -2 ); if ( $m1 && 'user' !== $m1[0]['role'] ) { array_shift( $m1 ); } $m1[] = array( 'role' => 'user', 'content' => $q );
	list( $ok1, $o1 ) = mxtd_ki( $s1, $m1, 500 ); if ( ! $ok1 ) { return array( 'ok' => false, 'd' => is_string( $o1 ) ? $o1 : 'Die KI ist gerade nicht erreichbar.' ); }
		$f = mxtd_json( $o1 );
	}
	$folge = ! empty( $f['folge'] ) && is_array( $ctx ) && ! empty( $ctx['msgs'] );
	if ( $folge ) { // Nachfrage: dasselbe Gespraech wird fortgesetzt, die Traeume stehen schon darin (und werden von der KI aus dem Zwischenspeicher gelesen, nicht neu durchgesehen)
		$m2 = $ctx['msgs']; $m2[] = array( 'role' => 'user', 'content' => $q );
		list( $okf, $of ) = mxtd_ki( array( mxtd_sys(), (string) $ctx['var'] ), $m2, 3200 ); if ( ! $okf ) { return array( 'ok' => false, 'd' => is_string( $of ) ? $of : 'Die KI ist gerade nicht erreichbar.' ); }
		$m2[] = array( 'role' => 'assistant', 'content' => (string) $of ); if ( count( $m2 ) > 13 ) { $m2 = array_merge( array( $m2[0] ), array_slice( $m2, -10 ) ); }
		$ctx['msgs'] = $m2; set_transient( $ckey, $ctx, 3 * HOUR_IN_SECONDS );
		return array( 'ok' => true, 'd' => array( 'a' => (string) $of, 'info' => (string) $ctx['info'] . ' (wie zuvor)' ) );
	}
	list( $rows, $gesamt ) = $ids ? mxtd_rows_ids( $uid, $ids ) : mxtd_suche( $uid, $f, ! empty( $f['alle'] ) );
	if ( ! $rows ) { return array( 'ok' => true, 'd' => array( 'a' => 'Dazu habe ich keine passenden Träume gefunden. Suchbegriffe: ' . implode( ', ', array_map( 'strval', (array) ( $f['begriffe'] ?? array() ) ) ) . '. Magst du die Frage anders formulieren oder ein Kürzel im Glossar ergänzen?', 'info' => '0 Träume gefunden' ) ); }
	list( $block, $gezeigt ) = mxtd_block( $rows );
	// Schritt 2: Deutung
	$var = ( '' !== trim( $glossar ) ? "Eigene Kürzel und Begriffe von {{NAME}} (Glossar):\n" . $glossar . "\n\n" : '' ) . 'Auswahl: ' . $gesamt . ' passende Einträge im Journal gefunden, ' . $gezeigt . ' davon unten gezeigt' . ( $gezeigt < $gesamt ? ' (die neuesten; ältere waren aus Platzgründen nicht dabei)' : '' ) . '.';
	$lb = function_exists( 'mxlb_kontext' ) ? mxlb_kontext( $uid, 'traumdeutung' ) : ''; if ( '' !== $lb ) { $var .= "\n\n" . $lb; }
	$sys = mxtd_sys();
	$m2 = $msgs; $m2[] = array( 'role' => 'user', 'content' => array( array( 'type' => 'text', 'text' => "TRÄUME AUS DEM JOURNAL:\n\n" . $block, 'cache_control' => array( 'type' => 'ephemeral' ) ), array( 'type' => 'text', 'text' => "=====\nFRAGE:\n" . $q ) ) );
	list( $ok2, $o2 ) = mxtd_ki( array( $sys, $var ), $m2, 3200 ); if ( ! $ok2 ) { return array( 'ok' => false, 'd' => is_string( $o2 ) ? $o2 : 'Die KI ist gerade nicht erreichbar.' ); }
	$info = '🔎 ' . $gesamt . ' passende Einträge' . ( $gezeigt < $gesamt ? ', ' . $gezeigt . ' gezeigt' : '' );
	$m2[] = array( 'role' => 'assistant', 'content' => (string) $o2 ); $refs = array(); foreach ( array_slice( $rows, 0, $gezeigt ) as $rw ) { $refs[] = array( (int) $rw->id, (string) $rw->tag ); } set_transient( $ckey, array( 'msgs' => $m2, 'var' => $var, 'info' => $info, 'frage' => $q, 'refs' => array_slice( $refs, 0, 400 ) ), 3 * HOUR_IN_SECONDS );
	return array( 'ok' => true, 'd' => array( 'a' => (string) $o2, 'info' => $info ) );
}

/** Antwort an den Browser schicken und danach im Hintergrund weiterarbeiten (die Deutung kann laenger dauern als die Zeitgrenze von Server/App). */
function mxtd_senden_und_weiter( $json ) {
	ignore_user_abort( true ); if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 240 ); }
	if ( ! headers_sent() ) { header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) ); header( 'Content-Length: ' . strlen( $json ) ); header( 'Connection: close' ); }
	echo $json; while ( ob_get_level() > 0 ) { @ob_end_flush(); } flush();
	if ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); } elseif ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); }
}
add_action( 'wp_ajax_mxtd_frage', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Nur für Administratoren.' ); }
	$uid = get_current_user_id(); $q = trim( mb_substr( sanitize_textarea_field( wp_unslash( $_POST['q'] ?? '' ) ), 0, 1500 ) ); $kurz = ! empty( $_POST['kurz'] ); if ( $kurz ) { $q = mxtd_kurz_frage(); }
	if ( '' === $q ) { wp_send_json_error( 'Bitte schreibe eine Frage.' ); }
	$ids = array_slice( array_filter( array_map( 'intval', explode( ',', (string) wp_unslash( $_POST['ids'] ?? '' ) ) ) ), 0, 60 ); if ( $ids ) { $kurz = false; }
	$job = wp_generate_password( 12, false ); $hraw = (string) wp_unslash( $_POST['h'] ?? '[]' ); $k = 'mxtd_job_' . $uid . '_' . $job;
	set_transient( $k, array( 's' => 'lauft' ), 30 * MINUTE_IN_SECONDS );
	mxtd_senden_und_weiter( wp_json_encode( array( 'success' => true, 'data' => array( 'job' => $job ) ) ) );
	$r = mxtd_arbeit( $uid, $q, $hraw, $kurz, $ids ); if ( $r['ok'] && is_array( $r['d'] ) && isset( $r['d']['info'] ) && 0 !== strpos( (string) $r['d']['info'], '0 Träume' ) ) { $sa = mxtd_ablegen( $uid, (bool) $ids ); if ( is_array( $sa ) ) { $r['d']['html'] = mxtd_analyse_html( $sa ); } } set_transient( $k, array( 's' => $r['ok'] ? 'fertig' : 'fehler', 'd' => $r['d'] ), 30 * MINUTE_IN_SECONDS );
	exit;
} );
add_action( 'wp_ajax_mxtd_ergebnis', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Nur für Administratoren.' ); }
	$uid = get_current_user_id(); $job = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['job'] ?? '' ) ); $x = get_transient( 'mxtd_job_' . $uid . '_' . $job );
	if ( ! is_array( $x ) ) { wp_send_json_error( 'Die Anfrage ist nicht mehr da. Bitte noch einmal fragen.' ); }
	if ( 'fertig' === $x['s'] ) { delete_transient( 'mxtd_job_' . $uid . '_' . $job ); wp_send_json_success( $x['d'] ); }
	if ( 'fehler' === $x['s'] ) { delete_transient( 'mxtd_job_' . $uid . '_' . $job ); wp_send_json_error( is_string( $x['d'] ) ? $x['d'] : 'Das hat nicht geklappt.' ); }
	wp_send_json_success( array( 'wartet' => 1 ) );
} );

function mxtd_kurz_frage() {
	return "Erstelle jetzt eine abschließende Kurzfassung der wichtigsten Fakten dieser Analyse, kompakt und sachlich, höchstens etwa 250 Wörter, in dieser Gliederung:\n**Frage und Zeitraum**\n**Kernaussagen** (mit Daten der Träume)\n**Muster und Entwicklung**\n**Offene Fragen**\nKeine neuen Deutungen, nur das, was im Gespräch schon herausgekommen ist.";
}
function mxtd_fmt( $t ) { return preg_replace( '/\*\*(.+?)\*\*/s', '<b>$1</b>', esc_html( (string) $t ) ); }
function mxtd_analyse_html( $a ) {
	$tage = array(); foreach ( (array) ( $a['refs'] ?? array() ) as $r ) { if ( ! empty( $r[1] ) ) { $tage[ $r[1] ] = 1; } } ksort( $tage ); $k = array_keys( $tage ); $n = count( (array) ( $a['refs'] ?? array() ) );
	$d = function ( $t ) { $x = strtotime( $t . ' 12:00:00 UTC' ); return $x ? gmdate( 'j.n.Y', $x ) : $t; };
	$ts = strtotime( (string) ( $a['ts'] ?? '' ) );
	$h = '<details class="mxtd-an" data-id="' . esc_attr( $a['id'] ) . '" style="border:1px solid #ddd6fe;border-radius:14px;padding:10px 14px;margin:8px 0;background:#fff"><summary style="cursor:pointer"><b>' . esc_html( $a['titel'] ) . '</b> <span class="mxk-small">· ' . esc_html( $ts ? gmdate( 'j.n.Y', $ts ) : '' ) . '</span></summary>'
		. ( ! empty( $a['frage'] ) ? '<p class="mxk-small" style="margin:8px 0 0"><b>Frage:</b> ' . esc_html( $a['frage'] ) . '</p>' : '' )
		. '<div class="mxtd-m mxtd-a">' . mxtd_fmt( $a['text'] ) . '</div>'
		. ( $n ? '<p class="mxk-small" style="margin:6px 0">📎 Basiert auf ' . (int) $n . ' Träumen' . ( $k ? ' (' . esc_html( $d( $k[0] ) ) . ' bis ' . esc_html( $d( $k[ count( $k ) - 1 ] ) ) . ')' : '' ) . '</p>'
			. '<details><summary class="mxk-small" style="cursor:pointer">Daten der verwendeten Träume</summary><p class="mxk-small" style="word-break:break-word">' . esc_html( implode( ', ', array_map( $d, array_slice( $k, 0, 300 ) ) ) ) . '</p></details>' : '' )
		. '<div class="mxtd-bs"><button type="button" class="mxk-btn mxk-btn2 mxco-sm" data-cp="' . esc_attr( $a['titel'] . "\n\n" . $a['text'] ) . '">Kopieren</button><button type="button" class="mxk-btn mxk-btn2 mxco-sm" data-del="' . esc_attr( $a['id'] ) . '">Löschen</button></div></details>';
	return $h;
}
/** Letzte Antwort des Gespraechs als Analyse ablegen (max. 40). Gibt die Analyse zurueck oder einen Fehlertext. */
function mxtd_ablegen( $uid, $ausgewaehlt = false ) {
	$ctx = get_transient( 'mxtd_ctx_' . $uid ); $last = '';
	if ( is_array( $ctx ) && ! empty( $ctx['msgs'] ) ) { foreach ( array_reverse( $ctx['msgs'] ) as $m ) { if ( 'assistant' === ( $m['role'] ?? '' ) && is_string( $m['content'] ?? null ) ) { $last = $m['content']; break; } } }
	if ( '' === trim( $last ) ) { return 'Es gibt noch keine Antwort zum Speichern (das Gespräch ist nach drei Stunden abgelaufen).'; }
	$fr = trim( (string) ( $ctx['frage'] ?? '' ) ); $titel = trim( mb_substr( preg_replace( '/\s+/u', ' ', $fr ), 0, 70 ) ); if ( '' === $titel ) { $titel = 'Analyse'; }
	$refs = array_slice( (array) ( $ctx['refs'] ?? array() ), 0, 400 );
	if ( $ausgewaehlt && $refs ) { $t = array(); foreach ( $refs as $r ) { if ( ! empty( $r[1] ) ) { $t[] = (string) $r[1]; } } sort( $t ); $titel = 'Analyse von ' . count( $refs ) . ' ausgewählten Träumen' . ( $t ? ' (' . gmdate( 'j.n.', strtotime( $t[0] . ' 12:00:00 UTC' ) ) . ' bis ' . gmdate( 'j.n.Y', strtotime( $t[ count( $t ) - 1 ] . ' 12:00:00 UTC' ) ) . ')' : '' ); }
	$a = array( 'id' => wp_generate_password( 8, false ), 'ts' => current_time( 'mysql' ), 'titel' => $titel, 'frage' => mb_substr( $fr, 0, 500 ), 'text' => mb_substr( $last, 0, 12000 ), 'refs' => $refs );
	$l = get_user_meta( $uid, 'mxtd_analysen', true ); $l = is_array( $l ) ? $l : array(); array_unshift( $l, $a ); update_user_meta( $uid, 'mxtd_analysen', array_slice( $l, 0, 40 ) );
	return $a;
}
add_action( 'wp_ajax_mxtd_speichern', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Nur für Administratoren.' ); }
	$a = mxtd_ablegen( get_current_user_id() ); if ( is_string( $a ) ) { wp_send_json_error( $a ); }
	wp_send_json_success( array( 'html' => mxtd_analyse_html( $a ) ) );
} );
add_action( 'wp_ajax_mxtd_loeschen', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Nur für Administratoren.' ); }
	$uid = get_current_user_id(); $id = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['id'] ?? '' ) ); $l = get_user_meta( $uid, 'mxtd_analysen', true ); $l = is_array( $l ) ? $l : array();
	update_user_meta( $uid, 'mxtd_analysen', array_values( array_filter( $l, function ( $a ) use ( $id ) { return ( $a['id'] ?? '' ) !== $id; } ) ) ); wp_send_json_success();
} );

function mxtd_panel( $uid ) {
	if ( ! mxtd_ok() ) { return ''; }
	$n = wp_create_nonce( 'mxtd' ); $au = esc_url( admin_url( 'admin-ajax.php' ) ); $gl = (string) get_user_meta( $uid, 'mxtd_glossar', true ); $an = get_user_meta( $uid, 'mxtd_analysen', true ); $an = is_array( $an ) ? $an : array();
	$h = '<style>#mxtd .mxtd-log{margin:10px 0}#mxtd .mxtd-m{border-radius:14px;padding:10px 14px;margin:8px 0;white-space:pre-wrap;word-break:break-word;line-height:1.5}#mxtd .mxtd-u{background:#ede9fe;border:1px solid #c4b5fd}#mxtd .mxtd-a{background:#fff;border:1px solid #ddd6fe}#mxtd .mxtd-i{font-size:12px;color:#6b7280;margin:-4px 0 8px 4px}#mxtd textarea{width:100%;box-sizing:border-box}#mxtd .mxtd-bs{display:flex;flex-wrap:wrap;gap:8px;margin:6px 0}#mxtd h4{margin:16px 0 6px}</style>'
		. '<div id="mxtd" class="mxk-card" style="border:2px solid #7c3aed;margin:16px 0"><h3 style="margin-top:0">🔮 Traumdeutung <span class="mxk-small">(nur für dich als Admin)</span></h3>'
		. '<p class="mxk-small">Frage dein Traumjournal. Zur Antwort werden die passenden Auszüge an die KI gesendet.</p>'
		. '<div class="mxtd-log" id="mxtd-log"></div>'
		. '<textarea id="mxtd-q" rows="3" placeholder="Deine Frage an die Träume …"></textarea>'
		. '<div class="mxtd-bs"><button type="button" class="mxk-btn" id="mxtd-go">Fragen</button><button type="button" class="mxk-btn mxk-btn2" id="mxtd-kurz">📝 Kurzfassung</button><button type="button" class="mxk-btn mxk-btn2" id="mxtd-save" style="display:none">💾 Als Analyse speichern</button><button type="button" class="mxk-btn mxk-btn2" id="mxtd-neu">Neues Gespräch</button></div>'
		. '<p class="mxk-small" id="mxtd-sm"></p>'
		. '<h4>📚 Meine Analysen</h4><div id="mxtd-an">' . ( $an ? implode( '', array_map( 'mxtd_analyse_html', $an ) ) : '<p class="mxk-small" id="mxtd-leer">Noch keine gespeichert. Jede Antwort wird hier automatisch abgelegt.</p>' ) . '</div>'
		. '<details style="margin-top:12px"><summary style="cursor:pointer;font-weight:600">📖 Meine Kürzel und Begriffe</summary><p class="mxk-small">Eine Zeile pro Eintrag, z. B. „Kürzel = Bedeutung“. Die KI sucht und deutet damit genauer.</p>'
		. '<textarea id="mxtd-gl" rows="5" placeholder="Kürzel = Bedeutung&#10;Name = wer das ist&#10;Begriff = was du damit meinst">' . esc_textarea( $gl ) . '</textarea><p class="mxk-small" id="mxtd-gs"></p></details></div>'
		. '<script>(function(){var N=' . wp_json_encode( $n ) . ',U=' . wp_json_encode( $au ) . ',H=[],L=document.getElementById("mxtd-log"),Q=document.getElementById("mxtd-q"),B=document.getElementById("mxtd-go"),KB=document.getElementById("mxtd-kurz"),SB=document.getElementById("mxtd-save"),SM=document.getElementById("mxtd-sm"),A=document.getElementById("mxtd-an");if(!L||!Q||!B)return;'
		. 'function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")}function fmt(s){return esc(s).replace(/\*\*(.+?)\*\*/g,"<b>$1</b>")}'
		. 'function add(c,t,raw){var d=document.createElement("div");d.className="mxtd-m "+c;d.innerHTML=raw?t:fmt(t);L.appendChild(d);d.scrollIntoView({block:"nearest"});return d}'
		. 'function post(d,cb){var f=new FormData();for(var k in d)f.append(k,d[k]);f.append("n",N);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){cb({success:false,data:"Verbindung unterbrochen. Bitte nochmal versuchen."})})}'
		. 'function ask(q,label,kurz,ids){if(B.disabled)return;var u=add("mxtd-u",label||q);B.disabled=KB.disabled=true;SM.textContent="";var w=add("mxtd-a","🔮 "+(kurz?"Ich fasse zusammen …":"Ich suche die passenden Träume und denke nach … (das kann etwas dauern)"),true);'
		. 'function fin(r){B.disabled=KB.disabled=false;w.remove();if(r&&r.success){H.push({r:"u",t:label||q});H.push({r:"a",t:r.data.a});add("mxtd-a",r.data.a);if(r.data.info){var i=document.createElement("div");i.className="mxtd-i";i.textContent=r.data.info;L.appendChild(i)}if(r.data.html){var l0=document.getElementById("mxtd-leer");if(l0)l0.remove();A.insertAdjacentHTML("afterbegin",r.data.html);SM.textContent="✅ Automatisch unter „Meine Analysen“ gespeichert."}}else{u.remove();if(!kurz)Q.value=q;add("mxtd-a","⚠️ "+esc((r&&r.data)||"Das hat nicht geklappt.")+(kurz?"":" Deine Frage steht wieder im Feld."),true)}}'
		. 'function poll(j,k){setTimeout(function(){post({action:"mxtd_ergebnis",job:j},function(r){if(r&&r.success&&r.data&&r.data.wartet){if(k>90){fin({success:false,data:"Das dauert ungewöhnlich lange."})}else{poll(j,k+1)}}else{fin(r)}})},3000)}'
		. 'post({action:"mxtd_frage",q:q,kurz:kurz?1:0,ids:ids?ids.join(","):"",h:JSON.stringify(H)},function(r){if(!(r&&r.success&&r.data&&r.data.job)){fin(r)}else{poll(r.data.job,0)}})}'
		. 'B.onclick=function(){var q=Q.value.trim();if(!q)return;Q.value="";ask(q,"",0)};window.mxtdAnalyse=function(ids,q){if(B.disabled)return false;var t=(q||Q.value||"").trim();if(!t)t="Bitte analysiere diese Träume: Was haben sie gemeinsam? Welche Personen, Orte und Symbole kehren wieder, und was könnten sie bedeuten?";if(!q)Q.value="";ask(t,"🔎 "+ids.length+(ids.length===1?" ausgewählten Traum":" ausgewählte Träume")+" analysieren"+(t.indexOf("Bitte analysiere diese Träume")===0?"":": "+t),0,ids);return true};'
		. 'KB.onclick=function(){ask("kurz","📝 Kurzfassung der wichtigsten Fakten",1)};'
		. 'SB.onclick=function(){SB.disabled=true;post({action:"mxtd_speichern"},function(r){SB.disabled=false;if(r&&r.success){var l=document.getElementById("mxtd-leer");if(l)l.remove();A.insertAdjacentHTML("afterbegin",r.data.html);SM.textContent="✅ Unter „Meine Analysen“ gespeichert."}else{SM.textContent="⚠️ "+((r&&r.data)||"Nicht gespeichert.")}})};'
		. 'document.getElementById("mxtd-neu").onclick=function(){H=[];L.innerHTML="";SB.style.display="none";SM.textContent=""};'
		. 'A.addEventListener("click",function(e){var c=e.target.closest("[data-cp]"),d=e.target.closest("[data-del]");if(c){var t=c.getAttribute("data-cp");(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){c.textContent="✅ Kopiert"}).catch(function(){var x=document.createElement("textarea");x.value=t;document.body.appendChild(x);x.select();try{document.execCommand("copy");c.textContent="✅ Kopiert"}catch(_){c.textContent="Nicht möglich"}x.remove()})}'
		. 'if(d&&confirm("Diese Analyse löschen?")){post({action:"mxtd_loeschen",id:d.getAttribute("data-del")},function(r){if(r&&r.success){var n=d.closest(".mxtd-an");if(n)n.remove()}})}});'
		. 'var G=document.getElementById("mxtd-gl"),S=document.getElementById("mxtd-gs");G.onchange=function(){S.textContent="Speichere …";post({action:"mxtd_glossar",g:G.value},function(r){S.textContent=r&&r.success?"✅ Gespeichert":"⚠️ Nicht gespeichert"})};'
		. '})();</script>';
	return $h . ( function_exists( 'mxp_kostenhinweis' ) ? mxp_kostenhinweis( 'traumdeutung' ) : '' );
}

// ---------------------------------------------------------------------------
// Seite „Traumdeutung“ im Mentor Portal (seit 1.585.0): Deutung oben sofort offen, darunter Träume wählen (am Desktop links die Träume, rechts die Deutung)
// ---------------------------------------------------------------------------
function mxtd_seite_css() {
	return '<style>
html body .mxdp{box-sizing:border-box;width:100%;max-width:none;margin:0 0 20px;padding:20px;border-radius:26px;border:1.5px solid rgba(179,136,255,.75);background:linear-gradient(180deg,#1b1048,#0e0a26)!important;box-shadow:0 0 28px rgba(150,100,255,.28);color:#fff!important}
html body .mxdp *{box-sizing:border-box}
html body .mxdp small.mxdp-ey{display:block;color:#f0c862!important;font-size:.78rem;letter-spacing:.12em;text-transform:uppercase;font-weight:700}
html body .mxdp h2{margin:2px 0 4px;color:#fff!important;font-size:1.7rem;line-height:1.2}
html body .mxdp h3{margin:0 0 10px;color:#f0c862!important;font-size:1.1rem}
html body .mxdp p,html body .mxdp li,html body .mxdp label{color:#fff!important;line-height:1.5}
html body .mxdp .mxdp-h{color:#cfc6ff!important;font-size:.9rem}
html body .mxdp .mxdp-g{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;margin-top:14px}
html body .mxdp .mxdp-c{background:rgba(255,255,255,.07);border:1px solid rgba(179,136,255,.45);border-radius:18px;padding:14px}
@media(min-width:900px){html body .mxdp .mxdp-g{grid-template-columns:380px minmax(0,1fr);align-items:start}html body .mxdp .mxdp-lc{grid-column:1;grid-row:1}html body .mxdp .mxdp-dc{grid-column:2;grid-row:1}html body .mxdp .mxdp-ls{max-height:62vh}}
html body .mxdp .mxdp-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px;min-height:30px;align-items:center}
html body .mxdp .mxdp-chip{background:rgba(240,200,98,.18);border:1px solid #f0c862;border-radius:999px;padding:4px 6px 4px 11px;font-size:.84rem;color:#fff!important;display:inline-flex;gap:6px;align-items:center}
html body .mxdp .mxdp-chip button{border:0;background:rgba(255,255,255,.2);color:#fff!important;border-radius:50%;width:20px;height:20px;cursor:pointer;line-height:1;padding:0}
html body .mxdp .mxdp-log{max-height:55vh;overflow:auto;margin:6px 0}
html body .mxdp .mxdp-m{border-radius:14px;padding:10px 14px;margin:8px 0;white-space:pre-wrap;word-break:break-word;line-height:1.55}
html body .mxdp .mxdp-u{background:rgba(124,77,255,.35);border:1px solid rgba(179,136,255,.6);color:#fff!important}
html body .mxdp .mxdp-a{background:rgba(255,255,255,.09);border:1px solid rgba(240,200,98,.45);color:#fff!important}
html body .mxdp .mxdp-i{font-size:.8rem;color:#cfc6ff!important;margin:-2px 0 8px 4px}
html body .mxdp textarea,html body .mxdp input[type=search]{width:100%;background:rgba(8,5,30,.7)!important;color:#fff!important;border:1px solid rgba(179,136,255,.7)!important;border-radius:12px;padding:10px 12px;font-size:1rem}
html body .mxdp textarea::placeholder,html body .mxdp input::placeholder{color:#b9b0e6!important}
html body .mxdp .mxdp-bs{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 4px}
html body .mxdp .mxdp-b{cursor:pointer;border:1px solid rgba(179,136,255,.7);border-radius:12px;padding:10px 16px;font-weight:700;color:#fff!important;background:rgba(124,77,255,.35)}
html body .mxdp .mxdp-b.go{border:0;background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;font-weight:800;padding:12px 22px;box-shadow:0 0 16px rgba(240,200,98,.3)}
html body .mxdp .mxdp-b.go:hover,html body .mxdp .mxdp-b.go:focus{background:linear-gradient(180deg,#fbe9a8,#e6bb55)!important;color:#2a1c00!important}
html body .mxdp .mxdp-b[disabled]{opacity:.55}
html body .mxdp .mxdp-ls{display:grid;gap:8px;overflow:auto;margin-top:10px}
html body .mxdp .mxdp-d{background:rgba(255,255,255,.06);border:1px solid rgba(179,136,255,.4);border-radius:14px;padding:0;overflow:hidden}
html body .mxdp .mxdp-d.on{border-color:#f0c862;background:rgba(240,200,98,.14)}
html body .mxdp .mxdp-dr{display:flex;gap:10px;align-items:center;width:100%;text-align:left;background:none;border:0;cursor:pointer;padding:10px 12px;color:#fff!important}
html body .mxdp .mxdp-ck{flex:0 0 24px;height:24px;border-radius:8px;border:2px solid rgba(179,136,255,.8);display:flex;align-items:center;justify-content:center;font-weight:800;color:#2a1c00}
html body .mxdp .mxdp-d.on .mxdp-ck{background:#f0c862;border-color:#f0c862}
html body .mxdp .mxdp-dt{min-width:0;flex:1}
html body .mxdp .mxdp-dt b{display:block;font-size:.98rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
html body .mxdp .mxdp-dt small{display:block;color:#cfc6ff!important;font-size:.78rem}
html body .mxdp .mxdp-rd{background:none;border:0;color:#cfc6ff!important;cursor:pointer;text-decoration:underline;font-size:.8rem;padding:10px 12px}
html body .mxdp .mxdp-tx{display:none;padding:0 14px 12px;white-space:pre-wrap;color:#fff!important;font-size:.92rem;line-height:1.5}
html body .mxdp .mxdp-d.of .mxdp-tx{display:block}
html body .mxdp details.mxdp-sec{margin-top:12px;background:rgba(255,255,255,.06);border:1px solid rgba(179,136,255,.4);border-radius:14px;padding:10px 14px}
html body .mxdp details.mxdp-sec>summary{cursor:pointer;font-weight:700;color:#fff!important}
html body .mxdp details.mxtd-an{background:rgba(255,255,255,.07)!important;border:1px solid rgba(240,200,98,.4)!important;color:#fff!important}
html body .mxdp details.mxtd-an *{color:#fff!important}
html body .mxdp details.mxtd-an .mxtd-m{background:rgba(255,255,255,.06);border:0}
html body .mxdp .mxk-btn,html body .mxdp .mxk-btn2{background:rgba(124,77,255,.35)!important;color:#fff!important;border:1px solid rgba(179,136,255,.7)!important}
html body .mxdp .mxdp-bud{margin:16px 0 0}
@media(max-width:700px){html body .mxdp{padding:14px;border-radius:20px}html body .mxdp h2{font-size:1.4rem}}
</style>';
}
function mxtd_seite_html( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() );
	if ( ! mxtd_ok() ) { return '<div class="mxk-card"><h3>🔮 Traumdeutung</h3><p>Die Traumdeutung ist für dich noch nicht freigeschaltet.</p></div>'; }
	list( $rows ) = mxtd_suche( $uid, array(), true, 250 );
	$n = wp_create_nonce( 'mxtd' ); $au = esc_url( admin_url( 'admin-ajax.php' ) ); $gl = (string) get_user_meta( $uid, 'mxtd_glossar', true ); $an = get_user_meta( $uid, 'mxtd_analysen', true ); $an = is_array( $an ) ? $an : array();
	$li = ''; $anz = 0; $wl = function_exists( 'mxtr_wann' ) ? mxtr_wann() : array();
	foreach ( $rows as $r ) {
		$t = trim( (string) $r->text ); if ( mb_strlen( $t ) < 3 || preg_match( '/^\W*nichts\s+erinnert/iu', $t ) ) { continue; }
		$ts = strtotime( $r->tag . ' 12:00:00 UTC' ); $zeile = trim( preg_split( '/\r\n|\r|\n/', $t )[0] ); $tit = mb_substr( $zeile, 0, 70 ); if ( mb_strlen( $zeile ) > 70 ) { $tit .= '…'; }
		$hyp = 0 === strpos( (string) $r->art, 'hypno' ) || 0 === strpos( (string) $r->wann, 'hyp_' );
		$li .= '<div class="mxdp-d" data-id="' . (int) $r->id . '" data-s="' . esc_attr( mb_strtolower( mb_substr( $t, 0, 600 ) . ' ' . $r->tags . ' ' . $r->essenz ) ) . '" data-t="' . esc_attr( $tit ) . '" data-dt="' . esc_attr( $ts ? gmdate( 'j.n.', $ts ) : $r->tag ) . '"' . ( $anz >= 30 ? ' style="display:none" data-mehr="1"' : '' ) . '><div style="display:flex;align-items:center"><button type="button" class="mxdp-dr"><span class="mxdp-ck"></span><span class="mxdp-dt"><b>' . esc_html( $tit ) . '</b><small>' . esc_html( ( $ts ? wp_date( 'D, j.n.Y', $ts ) : $r->tag ) . ( $hyp ? ' · 🌀 Hypnagog' : '' ) ) . '</small></span></button><button type="button" class="mxdp-rd">lesen</button></div><div class="mxdp-tx">' . esc_html( mb_substr( $t, 0, 2500 ) ) . '</div></div>';
		$anz++;
	}
	$kost = function_exists( 'mxp_bud_einst' ) && ! empty( mxp_bud_einst()['aktiv'] ) ? ' · ca. 2–6 ct' : '';
	$h = mxtd_seite_css() . '<div class="mxdp" id="mxdp"><small class="mxdp-ey">🧭 Im Mentor Portal</small><h2>🔮 Traumdeutung</h2><p class="mxdp-h" style="margin:0">Wähle einen oder mehrere Träume und tippe auf „Deuten“, oder stelle einfach eine Frage an dein Traumjournal.</p><div class="mxdp-g">'
		. '<div class="mxdp-c mxdp-dc"><h3>🔮 Deutung</h3><div class="mxdp-chips" id="mxdp-ch"><span class="mxdp-h" id="mxdp-chl">Noch kein Traum gewählt. Tippe unten auf einen Traum.</span></div>'
		. '<div class="mxdp-log" id="mxdp-log"></div><textarea id="mxdp-q" rows="3" placeholder="Deine Frage zu den gewählten Träumen … (oder ohne Auswahl an dein ganzes Traumjournal)"></textarea>'
		. '<div class="mxdp-bs"><button type="button" class="mxdp-b go" id="mxdp-go">🔮 Deuten' . $kost . '</button><button type="button" class="mxdp-b" id="mxdp-kurz">📝 Kurzfassung</button><button type="button" class="mxdp-b" id="mxdp-neu">Neues Gespräch</button></div><p class="mxdp-h" id="mxdp-sm" style="margin:4px 0 0"></p>'
		. '<details class="mxdp-sec"><summary>📚 Meine Analysen (' . count( $an ) . ')</summary><div id="mxdp-an" style="margin-top:8px">' . ( $an ? implode( '', array_map( 'mxtd_analyse_html', $an ) ) : '<p class="mxdp-h" id="mxdp-leer">Noch keine gespeichert. Jede Deutung wird hier automatisch abgelegt.</p>' ) . '</div></details>'
		. '<details class="mxdp-sec"><summary>📖 Meine Kürzel und Begriffe</summary><p class="mxdp-h">Eine Zeile pro Eintrag, z. B. „Kürzel = Bedeutung“. Die KI deutet damit genauer.</p><textarea id="mxdp-gl" rows="4" placeholder="Kürzel = Bedeutung">' . esc_textarea( $gl ) . '</textarea><p class="mxdp-h" id="mxdp-gs" style="margin:4px 0 0"></p></details></div>'
		. '<div class="mxdp-c mxdp-lc"><h3>📚 Traum wählen</h3><input type="search" id="mxdp-s" placeholder="Suchen: Name, Gefühl, Symbol …"><p class="mxdp-h" style="margin:8px 0 0" id="mxdp-cnt">' . (int) $anz . ' Träume</p><div class="mxdp-ls" id="mxdp-ls">' . ( $li ? $li : '<p class="mxdp-h">Noch keine Träume im Traumjournal.</p>' ) . '</div>' . ( $anz > 30 ? '<div class="mxdp-bs"><button type="button" class="mxdp-b" id="mxdp-mehr">Mehr Träume anzeigen</button></div>' : '' ) . '</div>'
		. '</div>' . ( function_exists( 'mxp_bud_balken' ) ? '<div class="mxdp-bud">' . mxp_bud_balken() . '</div>' : '' ) . ( function_exists( 'mxp_kostenhinweis' ) ? mxp_kostenhinweis( 'traumdeutung' ) : '' ) . '</div>';
	$js = '(function(){var N=' . wp_json_encode( $n ) . ',U=' . wp_json_encode( $au ) . ',R=document.getElementById("mxdp");if(!R)return;var H=[],S={},L=document.getElementById("mxdp-log"),Q=document.getElementById("mxdp-q"),B=document.getElementById("mxdp-go"),KB=document.getElementById("mxdp-kurz"),SM=document.getElementById("mxdp-sm"),A=document.getElementById("mxdp-an"),CH=document.getElementById("mxdp-ch");'
		. 'function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")}function fmt(s){return esc(s).replace(/\*\*(.+?)\*\*/g,"<b>$1</b>")}'
		. 'function add(c,t,raw){var d=document.createElement("div");d.className="mxdp-m "+c;d.innerHTML=raw?t:fmt(t);L.appendChild(d);d.scrollIntoView({block:"nearest"});return d}'
		. 'function post(d,cb){var f=new FormData();for(var k in d)f.append(k,d[k]);f.append("n",N);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){cb({success:false,data:"Verbindung unterbrochen. Bitte nochmal versuchen."})})}'
		. 'function ids(){return Object.keys(S)}'
		. 'function chips(){var k=ids();CH.innerHTML="";if(!k.length){CH.innerHTML="<span class=\"mxdp-h\">Noch kein Traum gewählt. Tippe unten auf einen Traum.</span>";return}k.forEach(function(i){var c=document.createElement("span");c.className="mxdp-chip";c.appendChild(document.createTextNode(S[i]));var x=document.createElement("button");x.type="button";x.textContent="✕";x.onclick=function(){delete S[i];var e=R.querySelector(".mxdp-d[data-id=\""+i+"\"]");if(e)e.classList.remove("on");chips()};c.appendChild(x);CH.appendChild(c)});if(k.length>1){var a=document.createElement("button");a.type="button";a.className="mxdp-rd";a.textContent="alle abwählen";a.onclick=function(){S={};R.querySelectorAll(".mxdp-d.on").forEach(function(e){e.classList.remove("on")});chips()};CH.appendChild(a)}}'
		. 'function ask(q,label,kurz,idl){if(B.disabled)return;var u=add("mxdp-u",label||q);B.disabled=KB.disabled=true;SM.textContent="";var w=add("mxdp-a","🔮 "+(kurz?"Ich fasse zusammen …":"Ich denke nach … (das kann etwas dauern)"),true);'
		. 'function fin(r){B.disabled=KB.disabled=false;w.remove();if(r&&r.success){H.push({r:"u",t:label||q});H.push({r:"a",t:r.data.a});add("mxdp-a",r.data.a);if(r.data.info){var i=document.createElement("div");i.className="mxdp-i";i.textContent=r.data.info;L.appendChild(i)}if(idl&&idl.length){S={};R.querySelectorAll(".mxdp-d.on").forEach(function(e){e.classList.remove("on")});chips();SM.textContent="Folgefragen beziehen sich auf diese Träume."}if(r.data.html){var l0=document.getElementById("mxdp-leer");if(l0)l0.remove();A.insertAdjacentHTML("afterbegin",r.data.html);SM.textContent="✅ Automatisch unter „Meine Analysen“ gespeichert."}}else{u.remove();if(!kurz)Q.value=q;add("mxdp-a","⚠️ "+esc((r&&r.data)||"Das hat nicht geklappt.")+(kurz?"":" Deine Frage steht wieder im Feld."),true)}}'
		. 'function poll(j,k){setTimeout(function(){post({action:"mxtd_ergebnis",job:j},function(r){if(r&&r.success&&r.data&&r.data.wartet){if(k>90){fin({success:false,data:"Das dauert ungewöhnlich lange."})}else{poll(j,k+1)}}else{fin(r)}})},3000)}'
		. 'post({action:"mxtd_frage",q:q,kurz:kurz?1:0,ids:idl&&idl.length?idl.join(","):"",h:JSON.stringify(H)},function(r){if(!(r&&r.success&&r.data&&r.data.job)){fin(r)}else{poll(r.data.job,0)}})}'
		. 'B.onclick=function(){var k=ids(),q=Q.value.trim();if(k.length){if(!q)q="Bitte analysiere diese Träume: Was haben sie gemeinsam? Welche Personen, Orte und Symbole kehren wieder, und was könnten sie bedeuten?";Q.value="";ask(q,"🔎 "+k.length+(k.length===1?" Traum":" Träume")+" deuten"+(q.indexOf("Bitte analysiere diese Träume")===0?"":": "+q),0,k.slice())}else{if(!q){SM.textContent="Wähle unten einen Traum oder schreibe eine Frage.";return}Q.value="";ask(q,"",0)}};'
		. 'KB.onclick=function(){ask("kurz","📝 Kurzfassung der wichtigsten Fakten",1)};'
		. 'document.getElementById("mxdp-neu").onclick=function(){H=[];L.innerHTML="";SM.textContent="";S={};R.querySelectorAll(".mxdp-d.on").forEach(function(e){e.classList.remove("on")});chips()};'
		. 'var LS=document.getElementById("mxdp-ls");LS.addEventListener("click",function(e){var d=e.target.closest(".mxdp-d");if(!d)return;if(e.target.closest(".mxdp-rd")){d.classList.toggle("of");e.target.textContent=d.classList.contains("of")?"zu":"lesen";return}if(!e.target.closest(".mxdp-dr"))return;var i=d.getAttribute("data-id");if(S[i]){delete S[i];d.classList.remove("on")}else{if(ids().length>=60){SM.textContent="Höchstens 60 Träume auf einmal.";return}S[i]=d.getAttribute("data-dt")+" "+d.getAttribute("data-t");d.classList.add("on")}chips();if(ids().length===1)Q.focus({preventScroll:true})});'
		. 'var SE=document.getElementById("mxdp-s"),CN=document.getElementById("mxdp-cnt"),MB=document.getElementById("mxdp-mehr");function filt(){var t=SE.value.trim().toLowerCase(),n=0,all=!!(MB&&MB.getAttribute("data-all"));LS.querySelectorAll(".mxdp-d").forEach(function(e){var hit=!t||e.getAttribute("data-s").indexOf(t)>-1,sp=e.getAttribute("data-mehr")&&!all&&!t;e.style.display=hit&&!sp?"":"none";if(hit)n++});CN.textContent=n+" Träume"+(t?" gefunden":"")}SE.oninput=filt;if(MB)MB.onclick=function(){MB.setAttribute("data-all","1");MB.parentNode.style.display="none";filt()};'
		. 'A.addEventListener("click",function(e){var c=e.target.closest("[data-cp]"),d=e.target.closest("[data-del]");if(c){var t=c.getAttribute("data-cp");(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){c.textContent="✅ Kopiert"}).catch(function(){c.textContent="Nicht möglich"})}if(d&&confirm("Diese Analyse löschen?")){post({action:"mxtd_loeschen",id:d.getAttribute("data-del")},function(r){if(r&&r.success){var n=d.closest(".mxtd-an");if(n)n.remove()}})}});'
		. 'var G=document.getElementById("mxdp-gl"),GS=document.getElementById("mxdp-gs");G.onchange=function(){GS.textContent="Speichere …";post({action:"mxtd_glossar",g:G.value},function(r){GS.textContent=r&&r.success?"✅ Gespeichert":"⚠️ Nicht gespeichert"})};})();';
	return $h . '<script>' . $js . '</script>';
}
