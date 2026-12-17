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
	return str_replace( 'HEUTE_DATUM', current_time( 'j.n.Y' ), "Du bist Traum-Deuterin und Gesprächspartnerin für {{NAME}}, die seit vielen Jahren Bewusstseinsforschung betreibt (Klarträume, Hypnagogie, Astralreisen; Matrixxer Academy). Du bekommst Auszüge aus {{NAME}}s privatem Traumjournal und eine Frage dazu.\n"
		. "Regeln:\n- Antworte auf Deutsch, in der Du-Form, warm, klar und differenziert, ohne esoterische Überhöhung und ohne Floskeln.\n"
		. "AUFBAU bei der Deutung eines Traums (immer in genau diesen 3 Teilen, jeder mit einer eigenen fett gesetzten Überschrift in einer eigenen Zeile):\n"
		. "**Teil 1 · Allgemein (Traumsymbole)**: Nur die symbolische Deutung nach Traumsymbol-Lexika und der üblichen Traumdeutung: Handlung, Orte, Figuren, Gegenstände, Gefühle im Traum. Absolut ohne Bezug zu {{NAME}}, ohne ihre Einträge, ohne Aspekte, ohne Anrede mit Namen. So, wie jede Person diese Deutung nachschlagen könnte.\n"
		. "**Teil 2 · Allgemein persönlich**: Jetzt die Deutung mit den Aspekten (siehe Aspekt-Regel unten), aber nur aus dem Traum selbst und dem, was darin passiert. Ohne irgendetwas aus {{NAME}}s Journal-Einträgen, Logbuch, Alma-Gesprächen oder dem LEBENSBILD. Diese Deutung gilt für jeden, der diesen Traum träumt.\n"
		. "**Teil 3 · Persönlich**: Erst hier der Bezug zu {{NAME}}s eigenen Einträgen (Journal, LEBENSBILD aus Logbuch, Alma usw.). Nenne bei jedem Bezug das Datum des Eintrags. Heute ist der HEUTE_DATUM. Ist ein Eintrag mehr als 14 Tage alt, sage das offen: Er kann mit dem Traum zusammenhängen, falls das Thema noch aktuell ist, und stelle ihn nie als gesicherten Zusammenhang dar. Frage am Ende in Teil 3 nach, ob es zu diesen Themen noch einen aktuellen Bezug gibt, und stelle dazu höchstens eine weitere passende Rückfrage (z. B. zum Gefühl beim Aufwachen). Gibt es keine passenden Einträge, schreibe unter Teil 3 nur einen kurzen Satz dazu und die Frage nach dem aktuellen Bezug.\n"
		. "Nur dieser Aufbau gilt für die Deutung eines Traums. Bei Fragen nach Mustern, Häufigkeit oder Entwicklung und bei kurzen Nachfragen zu einer schon gegebenen Deutung antwortest du ohne die 3 Teile. Teil 1 und 2 beziehen sich nur auf den Traum, um den es geht; nur Teil 3 darf andere Einträge einbeziehen.\n"
		. "- Beziehe dich konkret auf die gelieferten Träume (Datum nennen, kurz zitieren). Erfinde nichts, was nicht in den Auszügen steht.\n"
		. "- Deutungen sind Angebote, keine Tatsachen: nenne bei Bedarf 2 bis 3 mögliche Lesarten (symbolisch, emotional, im Kontext von {{NAME}}s Leben und eigenen Begriffen) und frage am Ende höchstens eine passende Rückfrage.\n"
		. "- Bei Fragen nach Mustern, Häufigkeit oder Entwicklung (z. B. Beziehungsstatus, Gefühle, wiederkehrende Personen oder Symbole): ordne zeitlich, benenne Veränderungen und Wiederholungen und sage ehrlich, wenn die Auswahl dafür zu klein oder zu begrenzt ist.\n"
		. "- " . "Aspekt-Regel: Aspekte kommen erst ab Teil 2 vor, nie in Teil 1. " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'traum' ) : '' )
		. "- Wenn unten ein LEBENSBILD steht (Auszug aus Logbuch, Beobachter, Deep Dive oder Ruhepol), verbinde die Träume erst in Teil 3 behutsam mit dem, was gerade in ihrem Leben los ist: Gefühle, Trigger, Stress, Tage rund um den Traum. Benenne Zusammenhänge als Möglichkeit, nicht als Tatsache, und erfinde nichts, was dort nicht steht.\n"
		. "- Keine medizinischen oder psychiatrischen Diagnosen, keine Vorhersagen der Zukunft.\n- Halte dich kompakt (höchstens etwa 700 Wörter bei einer Deutung in 3 Teilen, sonst etwa 450), kurze Absätze, wenige Listen, und schließe die Antwort immer vollständig ab. Nenne keine Nummern oder IDs, nur Datumsangaben." );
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
	if ( function_exists( 'mxkt_aktuell' ) && function_exists( 'mxkt_ok' ) && mxkt_ok() ) { $ak = mxkt_aktuell(); if ( $ak ) { $var .= "\n\nKLARTRAUM-UNTERRICHT bei Luna: Sie steht gerade bei „" . (string) ( $ak['titel'] ?? '' ) . "“. Deute als Luna, ihre Klartraumlehrerin, und knüpfe an, wenn es passt (Traumzeichen, Klartraum-Übungen), ohne den Unterricht zu erklären."; } }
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
	$h = '<style>#mxtd .mxtd-log{margin:10px 0}#mxtd .mxtd-m{border-radius:14px;padding:10px 14px;margin:8px 0;white-space:pre-wrap;word-break:break-word;line-height:1.5}#mxtd .mxtd-u{background:#ede9fe;border:1px solid #c4b5fd}#mxtd .mxtd-a{background:#fff;border:1px solid #ddd6fe}#mxtd .mxtd-i{font-size:12px;color:#6b7280;margin:-4px 0 8px 4px}#mxtd textarea{width:100%;box-sizing:border-box}#mxtd .mxtd-bs{display:flex;flex-wrap:wrap;gap:8px;margin:6px 0}#mxtd h4{margin:16px 0 6px}html body #mxtd#mxtd#mxtd{background:#0f0b2a!important;border:1px solid #5b4fb8!important;color:#f1ecff;box-shadow:none}html body #mxtd#mxtd#mxtd :is(h3,h4,p,small,span,label,summary,b,li){color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important}html body #mxtd#mxtd#mxtd .mxk-small{color:#d6cdff!important;-webkit-text-fill-color:#d6cdff!important}html body #mxtd#mxtd#mxtd h3 .mxk-small{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}html body #mxtd#mxtd#mxtd .mxtd-u{background:linear-gradient(135deg,#b79cf5,#8f6ee0)!important;border:0!important;color:#1c0f4f!important}html body #mxtd#mxtd#mxtd .mxtd-u,html body #mxtd#mxtd#mxtd .mxtd-u *{color:#1c0f4f!important;-webkit-text-fill-color:#1c0f4f!important}html body #mxtd#mxtd#mxtd .mxtd-a{background:#171240!important;border:1px solid #5b4fb8!important}html body #mxtd#mxtd#mxtd textarea{background:#1d1650!important;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;border:1px solid #5b4fb8!important;border-radius:14px}html body #mxtd#mxtd#mxtd textarea::placeholder{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important}html body #mxtd#mxtd#mxtd .mxk-btn{background:linear-gradient(135deg,#b79cf5,#8f6ee0)!important;border:1px solid #d1ab56!important;border-radius:999px!important;color:#1c0f4f!important;-webkit-text-fill-color:#1c0f4f!important;font-weight:700}html body #mxtd#mxtd#mxtd .mxk-btn2{background:#171240!important;border:1px solid #5b4fb8!important;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important}html body #mxtd#mxtd#mxtd details.mxtd-an{background:#171240!important;border:1px solid #3a3176!important}html body #mxtd#mxtd#mxtd details{color:#f1ecff}html body #mxtd#mxtd#mxtd{background:#e4dcf8!important;border:1px solid #e4dcf8!important;color:#241a52}html body #mxtd#mxtd#mxtd :is(h3,h4,p,small,span,label,summary,b,li){color:#241a52!important;-webkit-text-fill-color:#241a52!important}html body #mxtd#mxtd#mxtd .mxk-small{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}html body #mxtd#mxtd#mxtd h3 .mxk-small{color:#8a6a1c!important;-webkit-text-fill-color:#8a6a1c!important}html body #mxtd#mxtd#mxtd .mxtd-u{background:#0b0818!important;border:0!important}html body #mxtd#mxtd#mxtd .mxtd-a{background:#f6f2ff!important;border:1px solid #cfc4ee!important}html body #mxtd#mxtd#mxtd textarea{background:#f6f2ff!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important;border:1px solid #cfc4ee!important}html body #mxtd#mxtd#mxtd textarea::placeholder{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}html body #mxtd#mxtd#mxtd .mxk-btn{background:#d9b95f!important;border:1px solid #d9b95f!important}html body #mxtd#mxtd#mxtd .mxk-btn2{background:transparent!important;border:1px solid #8a6a1c!important;color:#3a2a08!important;-webkit-text-fill-color:#3a2a08!important}html body #mxtd#mxtd#mxtd details.mxtd-an{background:#f6f2ff!important;border:1px solid #cfc4ee!important}html body #mxtd#mxtd#mxtd details{color:#241a52}html body #mxtd#mxtd#mxtd#mxtd .mxtd-u,html body #mxtd#mxtd#mxtd#mxtd .mxtd-u *,html body .mxnn #mxtd#mxtd#mxtd#mxtd .mxtd-u,html body .mxnn #mxtd#mxtd#mxtd#mxtd .mxtd-u *{background-color:transparent;color:#f6f1ff!important;-webkit-text-fill-color:#f6f1ff!important}html body #mxtd#mxtd#mxtd#mxtd .mxtd-u,html body .mxnn #mxtd#mxtd#mxtd#mxtd .mxtd-u{background:#0b0818!important;border:1px solid rgba(179,136,255,.55)!important}</style>'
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
