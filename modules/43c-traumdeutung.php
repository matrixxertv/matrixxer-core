<?php
/**
 * Traumdeutung mit Luna (Administratorin und Personen mit Zugang zum Bereich Traumdeutung im Mentor Portal).
 * Drei Wege: 1. einen Traum erzählen (er muss nicht eingetragen sein), 2. eingetragene Träume wählen (genau diese werden gedeutet),
 * 3. eine Frage an das Traumjournal (eine Suchhilfe macht daraus Suchbegriffe, Luna antwortet aus den gefundenen Träumen).
 * Die Träume bleiben privat; zur Beantwortung werden die nötigen Auszüge an die Claude-API gesendet.
 * Ein Gespräch = eine gespeicherte Deutung: Nachfragen und Kurzfassung hängen an derselben Deutung (seit 1.998.0).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxtd_ok() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_hat_zugang' ) && mxp_hat_zugang( 'traumdeutung' ) ) ) && function_exists( 'mxw_claude' ) && function_exists( 'mxtr_t' ); }
function mxtd_max_ids() { return 140; } // so viele Träume lassen sich auf einmal wählen
function mxtd_datum( $tag ) { $x = strtotime( $tag . ' 12:00:00 UTC' ); return $x ? gmdate( 'j.n.Y', $x ) : (string) $tag; }
function mxtd_ein( $r ) { $e = json_decode( (string) ( $r->eindruck ?? '' ), true ); return is_array( $e ) ? $e : array(); }

/** Alle Angaben, die im Traumformular stehen, als Paare Name => Text (ohne den Traumtext selbst). */
function mxtd_angaben( $r ) {
	$e = mxtd_ein( $r ); $o = array(); $art = (string) ( $r->art ?? '' );
	$txt = function ( $v ) { return trim( is_array( $v ) ? implode( ', ', array_filter( array_map( function ( $x ) { return is_scalar( $x ) ? (string) $x : ''; }, $v ), 'strlen' ) ) : (string) $v ); };
	if ( '' !== $txt( $e['titel'] ?? '' ) ) { $o['Titel'] = $txt( $e['titel'] ); }
	if ( '' !== $art && 'traum' !== $art ) { $a = function_exists( 'mxnn_arten' ) ? ( mxnn_arten()[ $art ][1] ?? '' ) : ''; if ( '' === $a && function_exists( 'mxtr_arten' ) ) { $a = (string) ( mxtr_arten()[ $art ] ?? '' ); } if ( '' === $a ) { $a = 0 === strpos( $art, 'hypno' ) ? 'Hypnagog' : ( 'klar' === $art ? 'Klartraum' : '' ); } if ( '' !== $a ) { $o['Art'] = $a; } }
	if ( (int) ( $r->klarheit ?? 0 ) > 0 ) { $o['Klarheit'] = (int) $r->klarheit . ' von 5'; }
	$grp = array(); foreach ( array_filter( explode( ',', (string) ( $r->tags ?? '' ) ) ) as $x ) { $k = (string) strtok( $x, ':' ); $l = function_exists( 'mxtr_tag_label' ) ? (string) mxtr_tag_label( $x ) : ''; if ( '' !== $l ) { $grp[ $k ][] = $l; } }
	$gf = implode( ', ', array_filter( array( implode( ', ', $grp['gefuehl'] ?? array() ), $txt( $e['gefuehl'] ?? '' ) ), 'strlen' ) );
	if ( '' !== $gf ) { $o['Gefühle'] = $gf . ( (int) ( $e['int'] ?? 0 ) ? ' (Stärke ' . (int) $e['int'] . ' von 5)' : '' ); }
	foreach ( array( 'personen' => 'Personen', 'orte' => 'Orte', 'zeichen' => 'Traumzeichen' ) as $k => $l ) { if ( '' !== $txt( $e[ $k ] ?? '' ) ) { $o[ $l ] = $txt( $e[ $k ] ); } }
	$bi = implode( ', ', array_filter( array( implode( ', ', $grp['bild'] ?? array() ), $txt( $e['bilder'] ?? '' ) ), 'strlen' ) ); if ( '' !== $bi ) { $o['Bilder'] = $bi; }
	$si = implode( ', ', array_filter( array( implode( ', ', $grp['sinne'] ?? array() ), $txt( $e['ton'] ?? '' ), $txt( $e['duft'] ?? '' ) ), 'strlen' ) ); if ( '' !== $si ) { $o['Klang, Geruch, Körper'] = $si; }
	if ( function_exists( 'mxnn_fig' ) && ! empty( $r->id ) ) { static $fig = null; if ( null === $fig ) { $fig = mxnn_fig( get_current_user_id() ); } if ( ! empty( $fig[ (int) $r->id ] ) ) { $o['Rolle im Traum'] = (string) preg_replace( '/\s*\(Hauptaspekt\)$/', '', (string) $fig[ (int) $r->id ] ); } }
	if ( '' !== trim( (string) ( $r->essenz ?? '' ) ) ) { $o['Essenz'] = trim( (string) $r->essenz ); }
	return $o;
}
/** Kurzer Name eines Traums: Titel, sonst der Anfang des Textes. */
function mxtd_traumname( $r, $n = 50 ) { $e = mxtd_ein( $r ); $t = trim( is_scalar( $e['titel'] ?? '' ) ? (string) ( $e['titel'] ?? '' ) : '' ); if ( '' === $t ) { $t = trim( (string) preg_replace( '/\s+/u', ' ', (string) $r->text ) ); } return mb_strlen( $t ) > $n ? rtrim( mb_substr( $t, 0, $n - 1 ) ) . '…' : ( '' !== $t ? $t : 'Traum' ); }

/** Sucht passende Träume. $f: begriffe[], von, bis, art ('', 'hypno', 'traum', 'klar', 'astral'). Rückgabe: array( Zeilen, Gesamtzahl der Treffer ). */
function mxtd_suche( $uid, $f, $alle = false, $limit = 3000 ) {
	global $wpdb; $w = "user_id=%d AND art<>'nichts'"; $a = array( (int) $uid );
	if ( ! empty( $f['von'] ) && is_string( $f['von'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['von'] ) ) { $w .= ' AND tag>=%s'; $a[] = $f['von']; }
	if ( ! empty( $f['bis'] ) && is_string( $f['bis'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['bis'] ) ) { $w .= ' AND tag<=%s'; $a[] = $f['bis']; }
	$art = is_string( $f['art'] ?? '' ) ? (string) ( $f['art'] ?? '' ) : '';
	if ( 'hypno' === $art ) { $w .= " AND (art LIKE 'hypno%%' OR wann LIKE 'hyp\\_%%')"; } elseif ( 'traum' === $art ) { $w .= " AND art NOT LIKE 'hypno%%' AND wann NOT LIKE 'hyp\\_%%'"; }
	elseif ( 'klar' === $art ) { $w .= " AND art IN ('klar','praeluzid')"; } elseif ( 'astral' === $art ) { $w .= " AND art LIKE 'astral%%'"; }
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, wann, art, klarheit, essenz, tags, text, eindruck FROM ' . mxtr_t( 'seq' ) . ' WHERE ' . $w . ' ORDER BY tag DESC, id DESC LIMIT ' . (int) $limit, $a ) );
	$terms = array(); foreach ( (array) ( $f['begriffe'] ?? array() ) as $t ) { $t = is_scalar( $t ) ? trim( (string) $t ) : ''; if ( mb_strlen( $t ) >= 2 && count( $terms ) < 30 ) { $terms[] = $t; } }
	if ( $alle || ! $terms ) { return array( $rows, count( $rows ) ); }
	$out = array();
	foreach ( $rows as $r ) {
		$hay = $r->text . ' ' . implode( ' ', mxtd_angaben( $r ) ); $hit = false; // auch Titel, Personen, Orte, Gefühle und Traumzeichen
		foreach ( $terms as $t ) {
			if ( mb_strlen( $t ) <= 3 ) { if ( preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $t, '/' ) . '(?![\p{L}\p{N}])/iu', $hay ) ) { $hit = true; break; } }
			elseif ( false !== mb_stripos( $hay, $t ) ) { $hit = true; break; }
		}
		if ( $hit ) { $out[] = $r; }
	}
	return array( $out, count( $out ) );
}

/** Gerechte Länge je Traum: kurze Träume bleiben ganz, was sie übrig lassen, bekommen die langen. Rückgabe: Höchstlänge je Traum. */
function mxtd_laenge( $laengen, $budget ) {
	sort( $laengen ); $rest = (int) $budget; $n = count( $laengen );
	foreach ( $laengen as $i => $l ) { $je = (int) floor( $rest / max( 1, $n - $i ) ); if ( $l > $je ) { return max( 500, $je ); } $rest -= $l; }
	return PHP_INT_MAX;
}
/** Baut den Material-Block für die KI mit Zeichenbudget. Rückgabe: array( Text, Anzahl gezeigt, Anzahl gekürzt ). */
function mxtd_block( $rows, $budget = 70000 ) {
	if ( ! $rows ) { return array( '', 0, 0 ); }
	$rows = array_slice( array_values( $rows ), 0, (int) floor( $budget / 500 ) );
	$len = array_map( function ( $r ) { return mb_strlen( trim( (string) $r->text ) ); }, $rows ); $je = mxtd_laenge( $len, $budget ); $rows = array_reverse( $rows ); // zeitlich aufsteigend
	$wl = function_exists( 'mxtr_wann' ) ? mxtr_wann() : array(); $o = array(); $gk = 0;
	foreach ( $rows as $r ) {
		$z = '[' . mxtd_datum( $r->tag ) . ' · ' . ( $wl[ $r->wann ] ?? $r->wann ) . ']'; foreach ( mxtd_angaben( $r ) as $k => $v ) { $z .= "\n" . $k . ': ' . mb_substr( $v, 0, 300 ); }
		$t = trim( (string) $r->text ); if ( mb_strlen( $t ) > $je ) { $gk++; $t = mb_substr( $t, 0, $je ) . "\n[HIER GEKÜRZT: Der Traum geht noch weiter, der Rest passte nicht in diese Auswahl.]"; }
		$o[] = $z . "\nTraum:\n" . $t;
	}
	return array( implode( "\n\n---\n\n", $o ), count( $rows ), $gk );
}

/** Andere Träume aus dem Journal, die zu diesem Traum passen (gleiche Personen, Orte, Traumzeichen, seltene Hauptwörter) oder kurz davor oder danach waren. */
function mxtd_woerter( $text, $ang = array() ) {
	static $stop = null; if ( null === $stop ) { $stop = function_exists( 'mxtr_stopwoerter' ) ? mxtr_stopwoerter() : array(); foreach ( explode( ' ', 'ich der die das und wir sie ein eine einer eines als mir mich ist war bin dem den des was wie wer auf aus bei für mit von vor zum zur man nur nun nie uns ihr ihm ihn sein seine mein meine meiner meinem doch dort weil wenn dass aber' ) as $x ) { $stop[ $x ] = 1; } foreach ( array( 'dann', 'traum', 'träume', 'plötzlich', 'irgendwann', 'danach', 'später', 'jemand', 'alles', 'nichts' ) as $x ) { $stop[ $x ] = 1; } }
	$w = array(); if ( preg_match_all( '/\p{Lu}\p{L}{2,}/u', (string) $text, $m ) ) { foreach ( $m[0] as $x ) { $x = mb_strtolower( $x ); if ( ! isset( $stop[ $x ] ) ) { $w[ $x ] = 1; } } }
	foreach ( array( 'Personen', 'Orte', 'Traumzeichen' ) as $k ) { foreach ( preg_split( '/[^\p{L}]+/u', mb_strtolower( (string) ( $ang[ $k ] ?? '' ) ) ) as $x ) { if ( mb_strlen( $x ) >= 3 && ! isset( $stop[ $x ] ) ) { $w[ $x ] = 3; } } }
	return $w;
}
function mxtd_verwandte( $rows, $alle, $anz = 8 ) {
	$weg = array(); $ziel = array(); $tage = array();
	foreach ( $rows as $r ) { if ( ! empty( $r->id ) ) { $weg[ (int) $r->id ] = 1; } $tage[] = strtotime( $r->tag . ' 12:00:00 UTC' ); foreach ( mxtd_woerter( $r->text, mxtd_angaben( $r ) ) as $x => $g ) { $ziel[ $x ] = max( $ziel[ $x ] ?? 0, $g ); } }
	$da = array(); $df = array(); foreach ( $alle as $i => $r ) { if ( isset( $weg[ (int) $r->id ] ) ) { continue; } $da[ $i ] = array_intersect_key( mxtd_woerter( $r->text, mxtd_angaben( $r ) ), $ziel ); foreach ( $da[ $i ] as $x => $g ) { $df[ $x ] = ( $df[ $x ] ?? 0 ) + 1; } }
	$n = count( $da ); if ( ! $n ) { return array(); } $pu = array();
	foreach ( $da as $i => $w ) {
		$p = 0; foreach ( $w as $x => $g ) { if ( $n > 12 && $df[ $x ] > $n * 0.3 && $ziel[ $x ] < 3 ) { continue; } $p += max( $g, $ziel[ $x ] ) * log( 1 + $n / $df[ $x ] ); }
		$ab = 99; $t = strtotime( $alle[ $i ]->tag . ' 12:00:00 UTC' ); foreach ( $tage as $y ) { $ab = min( $ab, abs( $t - $y ) / DAY_IN_SECONDS ); } if ( $ab <= 3 ) { $p += 2; }
		if ( $p >= 2 ) { $pu[ $i ] = $p; }
	}
	arsort( $pu ); $o = array(); foreach ( array_slice( array_keys( $pu ), 0, $anz ) as $i ) { $o[] = $alle[ $i ]; } return $o;
}
/** Auszug einer früheren Deutung: der persönliche Teil sagt am meisten, sonst der Anfang. */
function mxtd_auszug( $t, $n ) { $t = trim( (string) preg_replace( '/\s+/u', ' ', $t ) ); $i = mb_strpos( $t, '**Teil 3' ); return mb_substr( false !== $i ? mb_substr( $t, $i ) : $t, 0, $n ); }
/** Hintergrund für den persönlichen Teil: andere Träume, frühere Deutungen, Lunas Notizen, Lebensbild (Logbuch, Selbsterkenntnis, Deep Dive, Ruhepol, Alma). */
function mxtd_hintergrund( $uid, $rows, $mit_traeumen ) {
	$o = ''; $ids = array(); $tage = array(); foreach ( $rows as $r ) { if ( ! empty( $r->id ) ) { $ids[] = (int) $r->id; } $tage[ $r->tag ] = 1; }
	if ( $mit_traeumen ) {
		list( $alle ) = mxtd_suche( $uid, array(), true ); $v = mxtd_verwandte( $rows, $alle );
		if ( $v ) { $o .= "ANDERE TRÄUME AUS DEM JOURNAL, die dazu passen könnten (Auszüge, nur für den persönlichen Teil):\n"; foreach ( $v as $r ) { $o .= '- ' . mxtd_datum( $r->tag ) . ' · ' . mxtd_traumname( $r ) . ': ' . mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', (string) $r->text ) ), 0, 350 ) . "\n"; } $o .= "\n"; }
	}
	$l = mxtd_liste( $uid ); $gl = array(); $an = array(); foreach ( $l as $a ) { $h = false; foreach ( (array) ( $a['refs'] ?? array() ) as $r ) { if ( in_array( (int) ( $r[0] ?? 0 ), $ids, true ) ) { $h = true; break; } } if ( $h ) { $gl[] = $a; } else { $an[] = $a; } }
	$l = array_slice( array_merge( $gl, $an ), 0, 5 );
	if ( $l ) { $o .= "DEINE FRÜHEREN DEUTUNGEN für {{NAME}} (Auszüge, nur für den persönlichen Teil):\n"; foreach ( $l as $a ) { $o .= '- ' . mxtd_datum( substr( (string) ( $a['ts'] ?? '' ), 0, 10 ) ) . ' · ' . (string) ( $a['titel'] ?? '' ) . ': ' . mxtd_auszug( (string) ( $a['text'] ?? '' ), 450 ) . "\n"; } $o .= "\n"; }
	if ( function_exists( 'mxkt_aktuell' ) && function_exists( 'mxkt_ok' ) && mxkt_ok() ) {
		$ak = mxkt_aktuell(); if ( $ak ) { $o .= 'KLARTRAUM-UNTERRICHT bei dir: {{NAME}} steht gerade bei „' . (string) ( $ak['titel'] ?? '' ) . "“. Knüpfe nur an, wenn es passt (Traumzeichen, Klartraum-Übungen), ohne den Unterricht zu erklären.\n"; }
		$g = trim( (string) get_user_meta( $uid, 'mxkl_ged', true ) ); if ( '' !== $g && ( ! function_exists( 'mxan_merken_ok' ) || mxan_merken_ok( $uid ) ) ) { $o .= "DEINE NOTIZEN AUS DEM UNTERRICHT:\n" . mb_substr( $g, 0, 1500 ) . "\n"; }
		$o .= "\n";
	}
	$lb = function_exists( 'mxlb_kontext' ) ? mxlb_kontext( $uid, 'traumdeutung', 6000, array_keys( $tage ) ) : ''; return trim( $o . $lb );
}

/** KI-Aufruf mit bis zu 2 Wiederholungen, wenn Claude kurz ueberlastet ist (HTTP 503/529). */
function mxtd_ki( $sys, $msgs, $max, $tag = 'traumdeutung' ) {
	$res = array( false, '' );
	for ( $i = 0; $i < 3; $i++ ) {
		$res = mxw_claude( $sys, $msgs, $max, $tag );
		if ( $res[0] || ! preg_match( '/\b(503|529|502|504)\b|overload|temporarily/i', (string) $res[1] ) ) { break; }
		if ( $i < 2 ) { sleep( 3 + $i * 3 ); }
	}
	if ( ! $res[0] && preg_match( '/\b(503|529|502|504)\b|overload|temporarily/i', (string) $res[1] ) ) { $res[1] = 'Luna ist gerade kurz überlastet. Das liegt nicht an deinen Träumen: Versuch es bitte in ein bis zwei Minuten noch einmal.'; }
	return $res;
}

function mxtd_json( $s ) { if ( preg_match( '/\{.*\}/s', (string) $s, $m ) ) { $j = json_decode( $m[0], true ); if ( is_array( $j ) ) { return $j; } } return array(); }

add_action( 'wp_ajax_mxtd_glossar', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Die Traumdeutung gehört zum Mentor Portal.' ); }
	update_user_meta( get_current_user_id(), 'mxtd_glossar', mb_substr( sanitize_textarea_field( wp_unslash( $_POST['g'] ?? '' ) ), 0, 3000 ) ); wp_send_json_success();
} );

function mxtd_sys() {
	return str_replace( 'HEUTE_DATUM', current_time( 'j.n.Y' ), "Du bist Luna, die Traumdeuterin und Klartraumlehrerin im Mentor Portal von Nicki & Jonathan. Du deutest Träume für {{NAME}}. Du bekommst dafür Träume aus dem privaten Traumjournal oder einen frei erzählten Traum. Setze kein Vorwissen voraus: Viele beschäftigen sich zum ersten Mal mit ihren Träumen. Erkläre Fachwörter (zum Beispiel hypnagog, Aspekt) beim ersten Mal in ein paar einfachen Worten. Triff keine Annahmen über Geschlecht, Beruf oder Erfahrung.\n"
		. "Regeln:\n- Antworte auf Deutsch, in der Du-Form, warm, klar und differenziert, ohne Floskeln.\n"
		. "AUFBAU bei der Deutung eines einzelnen Traums (immer in genau diesen 3 Teilen, jeder mit einer eigenen fett gesetzten Überschrift in einer eigenen Zeile):\n"
		. "**Teil 1 · Allgemein (Traumsymbole)**: Nur die symbolische Deutung nach Traumsymbol-Lexika und der üblichen Traumdeutung: Handlung, Orte, Figuren, Gegenstände, Gefühle im Traum. Absolut ohne Bezug zu {{NAME}}, ohne eigene Einträge, ohne Aspekte, ohne Anrede mit Namen. So, wie jede Person diese Deutung nachschlagen könnte.\n"
		. "**Teil 2 · Allgemein persönlich**: Jetzt die Deutung mit den Aspekten (siehe Aspekt-Regel unten), aber nur aus dem Traum selbst und dem, was darin passiert. Ohne irgendetwas aus anderen Einträgen oder dem HINTERGRUND. Diese Deutung gilt für jeden, der diesen Traum träumt.\n"
		. "**Teil 3 · Persönlich**: Erst hier der Bezug zum HINTERGRUND von {{NAME}} (andere Träume, deine früheren Deutungen, Unterricht, Lebensbild aus Logbuch, Selbsterkenntnis, Deep Dive, Alma). Nenne bei jedem Bezug das Datum des Eintrags. Heute ist der HEUTE_DATUM. Ist ein Eintrag mehr als 14 Tage alt, sage das offen: Er kann mit dem Traum zusammenhängen, falls das Thema noch aktuell ist, und stelle ihn nie als gesicherten Zusammenhang dar. Frage am Ende in Teil 3 nach, ob es zu diesen Themen noch einen aktuellen Bezug gibt, und stelle dazu höchstens eine weitere passende Rückfrage. Frage nie nach etwas, das beim Traum schon eingetragen ist (zum Beispiel Gefühle, Personen, Orte). Gibt es keine passenden Einträge, schreibe unter Teil 3 nur einen kurzen Satz dazu und frage, was gerade im Leben von {{NAME}} dazu passen könnte.\n"
		. "Nur dieser Aufbau gilt für die Deutung eines einzelnen Traums. Bei mehreren Träumen zusammen, bei Fragen nach Mustern, Häufigkeit oder Entwicklung und bei Nachfragen zu einer schon gegebenen Deutung antwortest du ohne die 3 Teile. Teil 1 und 2 beziehen sich nur auf den Traum, um den es geht.\n"
		. "- Beziehe dich konkret auf den Traum (Datum nennen, kurz zitieren). Erfinde nichts, was nicht dasteht. Ist ein Traum als gekürzt markiert, sage in einem Satz, dass dir der Schluss fehlt.\n"
		. "- Deutungen sind Angebote: nenne bei Bedarf 2 bis 3 mögliche Lesarten (symbolisch, emotional, im Leben von {{NAME}} und mit den eigenen Begriffen).\n"
		. "- Bei Fragen nach Mustern, Häufigkeit oder Entwicklung (z. B. Gefühle, wiederkehrende Personen oder Symbole): ordne zeitlich, benenne Veränderungen und Wiederholungen und sage ehrlich, wenn die Auswahl dafür zu klein oder zu begrenzt ist.\n"
		. "- " . "Aspekt-Regel: Aspekte kommen erst ab Teil 2 vor, nie in Teil 1. " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'traum' ) : '' )
		. "- Den HINTERGRUND verbindest du behutsam mit dem Traum: Gefühle, Trigger, Stress, Tage rund um den Traum. Benenne Zusammenhänge als Möglichkeit, erfinde nichts dazu und dränge nichts auf.\n"
		. "- Keine Diagnosen, keine Vorhersagen der Zukunft.\n- Halte dich kompakt (höchstens etwa 700 Wörter bei einer Deutung in 3 Teilen, sonst etwa 450), kurze Absätze, wenige Listen, und schließe die Antwort immer vollständig ab. Nenne keine Nummern oder IDs, nur Datumsangaben." )
		. ( function_exists( 'mxtf_notfall_prompt' ) ? mxtf_notfall_prompt() . ' Ein Traum vom Tod, vom Sterben oder von Gewalt ist kein solcher Fall: Den deutest du ganz normal. Es geht nur um das, was {{NAME}} im wachen Leben sagt.' : '' );
}
/** Ausgewählte Träume (Auswahl in Träume & Deutung): nur eigene Einträge, wie mxtd_suche als Objekte */
function mxtd_rows_ids( $uid, $ids ) {
	global $wpdb; $ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) ); $ids = array_slice( $ids, 0, mxtd_max_ids() ); if ( ! $ids ) { return array( array(), 0 ); }
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, wann, art, klarheit, essenz, tags, text, eindruck FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND id IN (' . implode( ',', $ids ) . ') ORDER BY tag DESC, id DESC', (int) $uid ) );
	return array( $rows, count( $rows ) );
}
/** Überschrift der gespeicherten Deutung */
function mxtd_titel( $typ, $q, $rows ) {
	if ( 'traum' === $typ ) { return 'Erzählter Traum: ' . mxtd_traumname( (object) array( 'text' => $q, 'eindruck' => '' ) ); }
	if ( 'wahl' === $typ && 1 === count( $rows ) ) { return mxtd_traumname( $rows[0] ) . ' · Traum vom ' . mxtd_datum( $rows[0]->tag ); }
	if ( 'wahl' === $typ ) { $t = array_map( function ( $r ) { return (string) $r->tag; }, $rows ); sort( $t ); $a = $t[0]; $b = $t[ count( $t ) - 1 ]; return count( $rows ) . ' Träume · ' . ( $a === $b ? mxtd_datum( $a ) : mxtd_datum( $a ) . ' bis ' . mxtd_datum( $b ) ); }
	$t = trim( (string) preg_replace( '/\s+/u', ' ', (string) $q ) ); return 'Frage: ' . ( mb_strlen( $t ) > 70 ? mb_substr( $t, 0, 69 ) . '…' : $t );
}
/** Klingt die Nachricht nach einem erzählten Traum (Absicherung, falls die Suchhilfe es nicht erkennt)? */
function mxtd_ist_erzaehlt( $q ) { return mb_strlen( $q ) >= 80 && (bool) preg_match( '/geträumt|im traum|mein traum|träumte|diesen traum/iu', $q ); }
/** $modus: '' = Frage ans Journal oder Nachfrage, 'traum' = frei erzählter Traum. $ids = ausgewählte Träume. */
function mxtd_arbeit( $uid, $q, $hraw, $kurz = false, $ids = array(), $modus = '', $label = '' ) {
	$weg = 'Luna ist gerade nicht erreichbar. Versuch es bitte gleich noch einmal.';
	$hist = json_decode( (string) $hraw, true ); $hist = is_array( $hist ) ? array_slice( $hist, -8 ) : array(); $msgs = array();
	foreach ( $hist as $m ) { $r = ( $m['r'] ?? '' ) === 'a' ? 'assistant' : 'user'; $t = trim( mb_substr( (string) ( $m['t'] ?? '' ), 0, 4000 ) ); if ( '' !== $t ) { if ( $msgs && $msgs[ count( $msgs ) - 1 ]['role'] === $r ) { continue; } $msgs[] = array( 'role' => $r, 'content' => $t ); } }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	if ( $msgs && 'user' === $msgs[ count( $msgs ) - 1 ]['role'] ) { array_pop( $msgs ); }
	if ( $ids || 'traum' === $modus ) { $msgs = array(); } // ein neuer Traum beginnt immer ein neues Gespräch
	$glossar = trim( (string) get_user_meta( $uid, 'mxtd_glossar', true ) ); $heute = current_time( 'Y-m-d' );
	$ckey = 'mxtd_ctx_' . $uid; $ctx = ( $msgs || $kurz ) ? get_transient( $ckey ) : false;
	if ( $kurz && ( ! is_array( $ctx ) || empty( $ctx['msgs'] ) ) ) { return array( 'ok' => false, 'd' => 'Für eine Kurzfassung brauche ich zuerst eine Deutung.' ); }
	$typ = $ids ? 'wahl' : ( 'traum' === $modus ? 'traum' : 'frage' ); $f = array();
	if ( $kurz ) { $f = array( 'folge' => true ); }
	elseif ( 'frage' === $typ ) { // Suchhilfe
		$s1 = "Du bist eine Suchhilfe für ein privates Traumjournal. Heute ist der $heute. Mache aus der Frage Suchparameter. Antworte NUR mit JSON, ohne Text drumherum:\n"
			. '{"traum":true/false,"begriffe":["..."],"von":"JJJJ-MM-TT oder leer","bis":"JJJJ-MM-TT oder leer","art":"hypno | klar | astral | traum | leer","alle":true/false,"folge":true/false}' . "\n"
			. "traum=true, wenn die Nachricht selbst einen Traum erzählt, der gedeutet werden soll (dann ist keine Suche nötig, alles andere leer lassen).\n"
			. "begriffe: Wörter, nach denen im Traum gesucht wird (Namen, Orte, Symbole, Gefühle, Titel): immer auch Kürzel, Schreibvarianten, Vor- und Nachnamen und Beugungen, laut Glossar. Maximal 25. Wörter wie Traum, Deutung oder Bedeutung gehören nicht hinein.\n"
			. "alle=true, wenn die Frage alle Träume betrifft (Gesamtmuster, Entwicklung, ohne bestimmte Person oder bestimmtes Thema); dann begriffe leer lassen.\n"
			. "folge=true, wenn die Nachricht nur eine Antwort oder Nachfrage zum bisherigen Gespräch ist (\"was könnte das bedeuten?\", \"ja, das passt gerade\", \"und der zweite?\"), ohne neue Suche.\n"
			. "von/bis nur setzen, wenn ein Zeitraum oder Tag genannt wird. art nur setzen, wenn ausdrücklich nur Hypnagog-Erlebnisse, Klarträume, Astralreisen oder nur normale Träume gemeint sind.\n"
			. ( '' !== $glossar ? "Eigene Kürzel und Begriffe der Person:\n" . $glossar : '' );
		$m1 = array(); foreach ( array_slice( $msgs, -2 ) as $m ) { $m['content'] = mb_substr( $m['content'], 0, 1500 ); $m1[] = $m; } if ( $m1 && 'user' !== $m1[0]['role'] ) { array_shift( $m1 ); } $m1[] = array( 'role' => 'user', 'content' => mb_substr( $q, 0, 3000 ) );
		list( $ok1, $o1 ) = mxtd_ki( $s1, $m1, 500, 'traumdeutung:hilfe' ); if ( ! $ok1 ) { return array( 'ok' => false, 'd' => is_string( $o1 ) && '' !== $o1 ? $o1 : $weg ); }
		$f = mxtd_json( $o1 ); if ( ! empty( $f['traum'] ) && empty( $f['folge'] ) ) { $typ = 'traum'; $msgs = array(); }
	}
	if ( ! empty( $f['folge'] ) && is_array( $ctx ) && ! empty( $ctx['msgs'] ) ) { // Nachfrage: dasselbe Gespräch geht weiter, der Anfang bleibt Wort für Wort gleich und kommt günstig aus dem Zwischenspeicher
		$m2 = $ctx['msgs']; $m2[] = array( 'role' => 'user', 'content' => $q );
		list( $okf, $of ) = mxtd_ki( array( mxtd_sys(), (string) ( $ctx['var'] ?? '' ) ), $m2, 3200 ); if ( ! $okf ) { return array( 'ok' => false, 'd' => is_string( $of ) && '' !== $of ? $of : $weg ); }
		$m2[] = array( 'role' => 'assistant', 'content' => (string) $of ); if ( count( $m2 ) > 13 ) { $m2 = array_merge( array( $m2[0], $m2[1] ), array_slice( $m2, -10 ) ); }
		$la = '' !== $label ? $label : $q; $ctx['msgs'] = $m2; $ctx['zeig'] = array_slice( array_merge( (array) ( $ctx['zeig'] ?? array() ), array( array( 'u', $la ), array( 'a', (string) $of ) ) ), -40 );
		$rec = mxtd_ergaenzen( $uid, (string) ( $ctx['aid'] ?? '' ), $la, (string) $of ); set_transient( $ckey, $ctx, DAY_IN_SECONDS );
		return array( 'ok' => true, 'd' => array( 'a' => (string) $of, 'info' => '' ) + ( $rec ? array( 'html' => mxtd_analyse_html( $rec ), 'aid' => $rec['id'] ) : array() ) );
	}
	// Neue Suche mitten im Gespräch: neues Material, das bisherige Gespräch kommt als kurzer Text mit
	$vor = ''; foreach ( array_slice( $msgs, -4 ) as $m ) { $vor .= ( 'user' === $m['role'] ? '{{NAME}}: ' : 'Luna: ' ) . mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', $m['content'] ) ), 0, 700 ) . "\n"; } $msgs = array();
	$gesamt = 0; $rows = array();
	if ( 'wahl' === $typ ) { list( $rows, $gesamt ) = mxtd_rows_ids( $uid, $ids ); if ( ! $rows ) { return array( 'ok' => false, 'd' => 'Diese Träume gibt es nicht mehr. Lade die Seite bitte neu.' ); } }
	elseif ( 'frage' === $typ ) {
		list( $rows, $gesamt ) = mxtd_suche( $uid, $f, ! empty( $f['alle'] ) );
		if ( ! $rows && mxtd_ist_erzaehlt( $q ) ) { $typ = 'traum'; }
		elseif ( ! $rows ) {
			list( , $da ) = mxtd_suche( $uid, array(), true, 1 );
			return array( 'ok' => true, 'd' => array( 'a' => $da ? 'Dazu habe ich in deinem Traumjournal nichts gefunden. Frag gern noch einmal mit einem anderen Wort. Oder tippe auf „Traum erzählen“, dann deute ich deinen Traum direkt.' : 'In deinem Traumjournal steht noch kein Traum. Tippe auf „Traum erzählen“ und schreib auf, was du noch weißt. Dann deute ich ihn für dich.', 'info' => '', 'leer' => 1 ) );
		}
	}
	// Deutung
	if ( 'traum' === $typ ) {
		$bez = array( (object) array( 'id' => 0, 'tag' => $heute, 'wann' => 'nacht', 'art' => 'traum', 'klarheit' => 0, 'essenz' => '', 'tags' => '', 'text' => $q, 'eindruck' => '' ) ); $gezeigt = 0; $gk = 0;
		$material = "FREI ERZÄHLTER TRAUM (steht nicht im Traumjournal, erzählt am " . mxtd_datum( $heute ) . "):\n\n" . $q; $auftrag = 'Bitte deute diesen Traum.'; $wahl = '';
	} else {
		list( $block, $gezeigt, $gk ) = mxtd_block( $rows ); $bez = array_slice( $rows, 0, $gezeigt ); $material = ( 1 === count( $bez ) ? 'TRAUM' : 'TRÄUME' ) . " AUS DEM JOURNAL:\n\n" . $block;
		$auftrag = '' !== $q ? $q : ( 1 === count( $rows ) ? 'Bitte deute diesen Traum.' : 'Bitte deute diese Träume zusammen: Was haben sie gemeinsam? Welche Personen, Orte und Symbole kehren wieder, und was könnten sie bedeuten?' );
		$wahl = 'wahl' === $typ ? '' : 'Auswahl: ' . $gesamt . ' passende Einträge im Journal gefunden, ' . $gezeigt . ' davon oben gezeigt' . ( $gezeigt < $gesamt ? ' (die neuesten; ältere waren aus Platzgründen nicht dabei)' : '' ) . ".\n\n";
	}
	$hg = mxtd_hintergrund( $uid, array_slice( $bez, 0, 12 ), 'frage' !== $typ && count( $bez ) <= 12 );
	$hg = ( '' !== $glossar ? "EIGENE KÜRZEL UND BEGRIFFE von {{NAME}}:\n" . $glossar . "\n\n" : '' ) . $wahl . ( '' !== $vor && 'frage' === $typ ? "BISHERIGES GESPRÄCH (gekürzt):\n" . $vor . "\n" : '' ) . ( '' !== $hg ? "HINTERGRUND (weiß nur du, erst im persönlichen Teil verwenden):\n" . $hg . "\n\n" : '' );
	// Der ganze Anfang (Träume, Hintergrund, Frage) steht in der ersten Nachricht und bleibt bei Nachfragen unverändert: So greift der Zwischenspeicher.
	$m2 = array( array( 'role' => 'user', 'content' => array( array( 'type' => 'text', 'text' => $material . "\n\n=====\n" . $hg . "=====\nFRAGE:\n" . $auftrag, 'cache_control' => array( 'type' => 'ephemeral' ) ) ) ) );
	list( $ok2, $o2 ) = mxtd_ki( array( mxtd_sys(), '' ), $m2, 3200 ); if ( ! $ok2 ) { return array( 'ok' => false, 'd' => is_string( $o2 ) && '' !== $o2 ? $o2 : $weg ); }
	$info = 'frage' === $typ ? '🔎 ' . $gesamt . ( 1 === $gesamt ? ' passender Traum' : ' passende Träume' ) . ( $gezeigt < $gesamt ? ', die neuesten ' . $gezeigt . ' gelesen' : '' ) : '';
	if ( $gk ) { $info .= ( '' !== $info ? ' · ' : '' ) . ( 1 === $gk ? 'Ein sehr langer Traum wurde' : $gk . ' lange Träume wurden' ) . ' gekürzt. Wähle weniger Träume auf einmal, dann liest Luna sie ganz.'; }
	$refs = array(); if ( 'traum' !== $typ ) { foreach ( $bez as $rw ) { $refs[] = array( (int) $rw->id, (string) $rw->tag ); } }
	$la = '' !== $label ? $label : $q; $rec = array( 'id' => wp_generate_password( 8, false ), 'ts' => current_time( 'mysql' ), 'titel' => mxtd_titel( $typ, $q, $rows ), 'frage' => 'wahl' === $typ ? '' : mb_substr( $q, 0, 'traum' === $typ ? 6000 : 500 ), 'text' => mb_substr( (string) $o2, 0, 12000 ), 'refs' => array_slice( $refs, 0, 400 ), 'typ' => $typ, 'mehr' => array() );
	mxtd_ablegen( $uid, $rec ); $m2[] = array( 'role' => 'assistant', 'content' => (string) $o2 );
	set_transient( $ckey, array( 'msgs' => $m2, 'var' => '', 'aid' => $rec['id'], 'zeig' => array_slice( array_merge( 'frage' === $typ && is_array( $ctx ) ? (array) ( $ctx['zeig'] ?? array() ) : array(), array( array( 'u', $la ), array( 'a', (string) $o2 ) ) ), -40 ) ), DAY_IN_SECONDS );
	return array( 'ok' => true, 'd' => array( 'a' => (string) $o2, 'info' => $info, 'html' => mxtd_analyse_html( $rec ), 'aid' => $rec['id'] ) );
}

/** Antwort an den Browser schicken und danach im Hintergrund weiterarbeiten (die Deutung kann laenger dauern als die Zeitgrenze von Server/App). */
function mxtd_senden_und_weiter( $json ) {
	ignore_user_abort( true ); if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 240 ); }
	if ( ! headers_sent() ) { header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) ); header( 'Content-Length: ' . strlen( $json ) ); header( 'Connection: close' ); }
	echo $json; while ( ob_get_level() > 0 ) { @ob_end_flush(); } flush();
	if ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); } elseif ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); }
}
add_action( 'wp_ajax_mxtd_frage', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Die Traumdeutung gehört zum Mentor Portal.' ); }
	$uid = get_current_user_id(); $modus = 'traum' === ( $_POST['modus'] ?? '' ) ? 'traum' : ''; $kurz = ! empty( $_POST['kurz'] );
	$q = trim( mb_substr( sanitize_textarea_field( wp_unslash( $_POST['q'] ?? '' ) ), 0, 12000 ) ); $label = trim( mb_substr( sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ), 0, 200 ) );
	$ids = array_slice( array_values( array_filter( array_map( 'intval', explode( ',', (string) wp_unslash( $_POST['ids'] ?? '' ) ) ) ) ), 0, mxtd_max_ids() ); if ( $ids ) { $kurz = false; $modus = ''; }
	if ( $kurz ) { $q = mxtd_kurz_frage(); $label = '📝 Kurzfassung'; }
	if ( '' === $q && ! $ids ) { wp_send_json_error( 'traum' === $modus ? 'Schreib zuerst auf, was du geträumt hast.' : 'Schreib zuerst deine Frage auf.' ); }
	$job = wp_generate_password( 12, false ); $hraw = (string) wp_unslash( $_POST['h'] ?? '[]' ); $k = 'mxtd_job_' . $uid . '_' . $job;
	set_transient( $k, array( 's' => 'lauft' ), 30 * MINUTE_IN_SECONDS ); set_transient( 'mxtd_lauf_' . $uid, array( 'job' => $job, 'label' => '' !== $label ? $label : $q, 'folge' => $kurz ? 1 : 0 ), 6 * MINUTE_IN_SECONDS ); // nach dem Neuladen wartet die Seite auf dieselbe Antwort
	mxtd_senden_und_weiter( wp_json_encode( array( 'success' => true, 'data' => array( 'job' => $job ) ) ) );
	try { $r = mxtd_arbeit( $uid, $q, $hraw, $kurz, $ids, $modus, $label ); } catch ( \Throwable $e ) { error_log( 'mxtd: ' . $e->getMessage() ); $r = array( 'ok' => false, 'd' => 'Das hat gerade nicht geklappt. Versuch es bitte noch einmal.' ); }
	set_transient( $k, array( 's' => $r['ok'] ? 'fertig' : 'fehler', 'd' => $r['d'] ), 30 * MINUTE_IN_SECONDS );
	$l = get_transient( 'mxtd_lauf_' . $uid ); if ( is_array( $l ) && $job === $l['job'] ) { delete_transient( 'mxtd_lauf_' . $uid ); }
	exit;
} );
add_action( 'wp_ajax_mxtd_ergebnis', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Die Traumdeutung gehört zum Mentor Portal.' ); }
	$uid = get_current_user_id(); $job = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['job'] ?? '' ) ); $x = get_transient( 'mxtd_job_' . $uid . '_' . $job );
	if ( ! is_array( $x ) ) { wp_send_json_error( 'Die Anfrage ist nicht mehr da. Versuch es bitte noch einmal.' ); }
	if ( 'fertig' === $x['s'] ) { delete_transient( 'mxtd_job_' . $uid . '_' . $job ); wp_send_json_success( $x['d'] ); }
	if ( 'fehler' === $x['s'] ) { delete_transient( 'mxtd_job_' . $uid . '_' . $job ); wp_send_json_error( is_string( $x['d'] ) ? $x['d'] : 'Das hat nicht geklappt.' ); }
	wp_send_json_success( array( 'wartet' => 1 ) );
} );
add_action( 'wp_ajax_mxtd_neu', function () { // neue Deutung: das laufende Gespräch schließen (gespeichert ist es schon)
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( '' ); } delete_transient( 'mxtd_ctx_' . get_current_user_id() ); wp_send_json_success();
} );

function mxtd_kurz_frage() {
	return "Erstelle jetzt eine abschließende Kurzfassung der wichtigsten Fakten dieser Analyse, kompakt und sachlich, höchstens etwa 250 Wörter, in dieser Gliederung:\n**Frage und Zeitraum**\n**Kernaussagen** (mit Daten der Träume)\n**Muster und Entwicklung**\n**Offene Fragen**\nKeine neuen Deutungen, nur das, was im Gespräch schon herausgekommen ist.";
}
function mxtd_fmt( $t ) {
	$t = esc_html( trim( (string) $t ) ); $t = preg_replace( '/^#{1,4}\s*(.+)$/mu', '**$1**', $t ); $t = str_replace( '****', '**', $t ); $t = preg_replace( '/^\s*[-*]\s+/mu', '• ', $t );
	return preg_replace( '/\*\*(.+?)\*\*/s', '<b>$1</b>', $t );
}
function mxtd_analyse_html( $a, $offen = false ) {
	$tage = array(); foreach ( (array) ( $a['refs'] ?? array() ) as $r ) { if ( ! empty( $r[1] ) ) { $tage[ $r[1] ] = 1; } } ksort( $tage ); $k = array_keys( $tage ); $n = count( (array) ( $a['refs'] ?? array() ) );
	$voll = $a['titel'] . "\n\n" . $a['text']; $mehr = '';
	foreach ( (array) ( $a['mehr'] ?? array() ) as $m ) { $mehr .= '<p class="mxtd-nf">' . esc_html( $m[0] ) . '</p><div class="mxtd-m mxtd-t">' . mxtd_fmt( $m[1] ) . '</div>'; $voll .= "\n\n" . $m[0] . "\n\n" . $m[1]; }
	return '<details class="mxtd-an" data-id="' . esc_attr( $a['id'] ) . '"' . ( $offen ? ' open' : '' ) . '><summary><b>' . esc_html( $a['titel'] ) . '</b> <small>' . esc_html( 'gedeutet am ' . mxtd_datum( substr( (string) ( $a['ts'] ?? '' ), 0, 10 ) ) ) . '</small></summary>'
		. ( ! empty( $a['frage'] ) ? '<p class="mxtd-nf">' . esc_html( $a['frage'] ) . '</p>' : '' )
		. '<div class="mxtd-m mxtd-t">' . mxtd_fmt( $a['text'] ) . '</div>' . $mehr
		. ( $n > 1 ? '<details class="mxtd-dt"><summary>📎 Aus ' . (int) $n . ' Träumen</summary><p>' . esc_html( implode( ', ', array_map( 'mxtd_datum', array_slice( $k, 0, 300 ) ) ) ) . '</p></details>' : '' )
		. '<div class="mxtd-bs"><button type="button" class="mxk-btn mxk-btn2" data-cp="' . esc_attr( $voll ) . '">Kopieren</button><button type="button" class="mxk-btn mxk-btn2" data-del="' . esc_attr( $a['id'] ) . '">Löschen</button></div></details>';
}

// ---- Speicher: die neuesten 40 Deutungen wie bisher bei der Person (dort lesen auch Alma, Luna, Analyse und die Suche),
// ältere in einer eigenen Tabelle, damit nichts verloren geht und die Seite trotzdem schnell bleibt (seit 1.998.0) ----
function mxtd_t() { global $wpdb; return $wpdb->prefix . 'mxtd_archiv'; }
add_action( 'init', function () {
	if ( '1' === get_option( 'mxtd_db_version' ) ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . mxtd_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		aid varchar(16) NOT NULL DEFAULT '',
		ts datetime NOT NULL,
		daten longtext NOT NULL,
		PRIMARY KEY  (id),
		KEY user_ts (user_id,ts)
	) $c;" );
	update_option( 'mxtd_db_version', '1' );
} );
function mxtd_liste( $uid, $frisch = false ) { if ( $frisch ) { wp_cache_delete( (int) $uid, 'user_meta' ); } $l = get_user_meta( $uid, 'mxtd_analysen', true ); return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array(); }
/** Neue Deutung ablegen. Was über 40 hinausgeht, wandert in die Tabelle; klappt das nicht, bleibt es, wo es ist. */
function mxtd_ablegen( $uid, $a ) {
	global $wpdb; $l = mxtd_liste( $uid, true ); array_unshift( $l, $a );
	while ( count( $l ) > 40 ) { $x = $l[ count( $l ) - 1 ]; $ts = is_numeric( $x['ts'] ?? '' ) ? gmdate( 'Y-m-d H:i:s', (int) $x['ts'] ) : (string) ( $x['ts'] ?? '' ); if ( ! $wpdb->insert( mxtd_t(), array( 'user_id' => (int) $uid, 'aid' => (string) ( $x['id'] ?? '' ), 'ts' => '' !== $ts ? $ts : '2026-01-01 00:00:00', 'daten' => wp_json_encode( $x, JSON_UNESCAPED_UNICODE ) ) ) ) { break; } array_pop( $l ); }
	update_user_meta( $uid, 'mxtd_analysen', wp_slash( $l ) );
	return $a;
}
/** Nachfrage oder Kurzfassung an die laufende Deutung hängen. */
function mxtd_ergaenzen( $uid, $aid, $f, $t ) {
	if ( '' === $aid ) { return null; } $l = mxtd_liste( $uid, true );
	foreach ( $l as $i => $a ) { if ( ( $a['id'] ?? '' ) === $aid ) { $l[ $i ]['mehr'] = array_slice( array_merge( (array) ( $a['mehr'] ?? array() ), array( array( mb_substr( $f, 0, 1500 ), mb_substr( $t, 0, 8000 ) ) ) ), 0, 30 ); update_user_meta( $uid, 'mxtd_analysen', wp_slash( $l ) ); return $l[ $i ]; } }
	return null;
}
function mxtd_archiv_zahl( $uid ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtd_t() . ' WHERE user_id=%d', $uid ) ); }
add_action( 'wp_ajax_mxtd_archiv', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Die Traumdeutung gehört zum Mentor Portal.' ); }
	global $wpdb; $uid = get_current_user_id(); $off = max( 0, (int) ( $_POST['off'] ?? 0 ) ); $h = '';
	$z = (array) $wpdb->get_col( $wpdb->prepare( 'SELECT daten FROM ' . mxtd_t() . ' WHERE user_id=%d ORDER BY ts DESC, id DESC LIMIT 20 OFFSET %d', $uid, $off ) );
	foreach ( $z as $x ) { $a = json_decode( (string) $x, true ); if ( is_array( $a ) ) { $h .= mxtd_analyse_html( $a + array( 'id' => '', 'titel' => 'Deutung', 'text' => '' ) ); } }
	wp_send_json_success( array( 'html' => $h, 'rest' => max( 0, mxtd_archiv_zahl( $uid ) - $off - count( $z ) ) ) );
} );
add_action( 'wp_ajax_mxtd_loeschen', function () {
	check_ajax_referer( 'mxtd', 'n' ); if ( ! mxtd_ok() ) { wp_send_json_error( 'Die Traumdeutung gehört zum Mentor Portal.' ); }
	global $wpdb; $uid = get_current_user_id(); $id = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['id'] ?? '' ) ); if ( '' === $id ) { wp_send_json_error( 'Diese Deutung gibt es nicht mehr.' ); }
	update_user_meta( $uid, 'mxtd_analysen', wp_slash( array_values( array_filter( mxtd_liste( $uid, true ), function ( $a ) use ( $id ) { return ( $a['id'] ?? '' ) !== $id; } ) ) ) );
	$wpdb->delete( mxtd_t(), array( 'user_id' => $uid, 'aid' => $id ) );
	$c = get_transient( 'mxtd_ctx_' . $uid ); if ( is_array( $c ) && ( $c['aid'] ?? '' ) === $id ) { delete_transient( 'mxtd_ctx_' . $uid ); }
	wp_send_json_success();
} );

// ---- Ansicht ----
function mxtd_gesicht() { return defined( 'MXC_FILE' ) ? plugins_url( 'img/luna-gesicht.jpg', MXC_FILE ) : ''; }
function mxtd_css() {
	static $f = false; if ( $f ) { return ''; } $f = true; $q = 'html body #mxtd#mxtd#mxtd#mxtd';
	$c = <<<'CSS'
Q{background:#e4dcf8!important;border:1px solid #e4dcf8!important;border-radius:20px!important;box-shadow:none!important;color:#241a52!important;margin:0!important;padding:18px!important}
Q :is(h3,h4,p,small,span,label,summary,b,div,i){color:#241a52!important;-webkit-text-fill-color:#241a52!important}
Q .mxtd-k{display:flex;align-items:center;gap:12px;margin:0 0 12px}
Q .mxtd-k img{flex:none;width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid #d9b95f}
Q .mxtd-k h3{margin:0!important;font-size:1.25rem!important;line-height:1.2!important}
Q .mxtd-k p{margin:2px 0 0!important;font-size:.92rem!important;line-height:1.35!important;color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}
html body .mxnn-sh #mxtd#mxtd#mxtd#mxtd .mxtd-k{display:none!important}
Q h4{margin:20px 0 8px!important;font-size:1.02rem!important;font-weight:800!important}
Q .mxtd-mo{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 10px}
Q .mxtd-mo[hidden],Q [hidden],body:has(.mxnn-dkb) .mxtd-mo.mxtd-mo{display:none!important}
Q .mxtd-mo button{min-height:46px;margin:0;padding:6px 8px;border:1px solid #8a6a1c!important;border-radius:999px;background:transparent!important;color:#3a2a08!important;-webkit-text-fill-color:#3a2a08!important;font:inherit;font-size:.95rem;font-weight:700;line-height:1.15;cursor:pointer;text-transform:none;letter-spacing:0;box-shadow:none}
Q .mxtd-mo button.on{background:#0b0818!important;border-color:#0b0818!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
Q textarea{display:block;width:100%;box-sizing:border-box;padding:12px 14px!important;border:1px solid #cfc4ee!important;border-radius:14px!important;background:#f6f2ff!important;box-shadow:none!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important;font-family:inherit!important;font-size:16px!important;line-height:1.45!important;resize:vertical}
Q textarea::placeholder{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important;opacity:1}
Q .mxtd-bs{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 0}
Q .mxk-btn{min-height:46px;margin:0!important;padding:8px 18px!important;border:1px solid #d9b95f!important;border-radius:999px!important;background:#d9b95f!important;box-shadow:none!important;color:#1c0f4f!important;-webkit-text-fill-color:#1c0f4f!important;font-size:.98rem!important;font-weight:700!important;line-height:1.2!important;cursor:pointer}
Q .mxk-btn.mxk-btn2{border-color:#8a6a1c!important;background:transparent!important;color:#3a2a08!important;-webkit-text-fill-color:#3a2a08!important}
Q .mxk-btn:disabled{opacity:.55;cursor:default}
Q #mxtd-go{flex:1 1 100%;min-height:52px}
Q .mxtd-m{margin:0 0 8px;padding:12px 14px;border-radius:14px;white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.5;font-size:1rem}
Q .mxtd-u{margin-left:12%;border:1px solid rgba(179,136,255,.55);background:#0b0818!important}
Q .mxtd-u,Q .mxtd-u *{color:#f6f1ff!important;-webkit-text-fill-color:#f6f1ff!important}
Q .mxtd-a,Q .mxtd-t{border:1px solid #cfc4ee;background:#f6f2ff!important}
Q .mxtd-w{display:flex;align-items:center;gap:8px;margin:12px 0 6px;font-weight:700;scroll-margin-top:90px}
Q .mxtd-w img{width:38px;height:38px;border-radius:50%;object-fit:cover;border:1.5px solid #d9b95f}
Q .mxtd-i{margin:4px 0 10px 4px;font-size:.88rem;line-height:1.4}
Q .mxtd-i,Q .mxtd-sm{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}
Q .mxtd-sm{margin:8px 0 0;font-size:.9rem}
Q .mxtd-sm:empty{display:none}
Q .mxmd-b{margin:0 0 8px;border-color:#8a6a1c;background:#f6f2ff;color:#5a430c!important;-webkit-text-fill-color:#5a430c!important;opacity:1}
Q details.mxtd-an{margin:8px 0;padding:0 14px;border:1px solid #cfc4ee!important;border-radius:14px!important;background:#f6f2ff!important;box-shadow:none!important}
Q details.mxtd-an[open]{padding-bottom:14px}
Q details>summary{padding:12px 0;cursor:pointer;line-height:1.35;overflow-wrap:anywhere}
Q details.mxtd-an>summary small{display:block;margin:2px 0 0;font-size:.85rem;font-weight:400;color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}
Q details.mxtd-an .mxtd-t{padding:0;border:0;background:transparent!important}
Q .mxtd-nf{margin:12px 0 6px!important;padding:8px 12px;border-left:3px solid #d9b95f;font-size:.95rem!important;line-height:1.45!important;white-space:pre-wrap}
Q .mxtd-gl{margin-top:16px}
Q .mxtd-gl>summary{font-weight:700}
Q .mxtd-gl p{margin:0 0 8px!important;font-size:.92rem!important;line-height:1.4!important}
CSS;
	return '<style>' . str_replace( 'Q', $q, $c ) . '</style>';
}
function mxtd_panel( $uid ) {
	if ( ! mxtd_ok() ) { return ''; }
	$gl = (string) get_user_meta( $uid, 'mxtd_glossar', true ); $an = mxtd_liste( $uid ); $alt = count( $an ) >= 40 ? mxtd_archiv_zahl( $uid ) : 0; $img = esc_url( mxtd_gesicht() );
	$ctx = get_transient( 'mxtd_ctx_' . $uid ); $lauf = get_transient( 'mxtd_lauf_' . $uid );
	$cfg = array( 'n' => wp_create_nonce( 'mxtd' ), 'u' => admin_url( 'admin-ajax.php' ), 'img' => $img, 'zeig' => is_array( $ctx ) ? array_values( (array) ( $ctx['zeig'] ?? array() ) ) : array(), 'lauf' => is_array( $lauf ) ? $lauf : null );
	$h = mxtd_css() . '<div id="mxtd" class="mxk-card" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '"><div class="mxtd-k"><img src="' . $img . '" alt="Luna" loading="lazy"><div><h3>Luna deutet deinen Traum</h3><p>Was du hier siehst, siehst nur du.</p></div></div>'
		. '<div class="mxtd-log" id="mxtd-log" aria-live="polite"></div>'
		. '<div class="mxtd-mo" id="mxtd-mo"><button type="button" class="on" data-m="traum">Traum erzählen</button><button type="button" data-m="">Frage stellen</button></div>'
		. '<textarea id="mxtd-q" rows="5" maxlength="12000" aria-label="Dein Traum oder deine Frage"></textarea>'
		. '<div class="mxtd-bs"><button type="button" class="mxk-btn" id="mxtd-go">Von Luna deuten lassen</button><button type="button" class="mxk-btn mxk-btn2" id="mxtd-kurz" hidden>📝 Kurzfassung</button><button type="button" class="mxk-btn mxk-btn2" id="mxtd-neu" hidden>Neue Deutung</button></div>'
		. '<p class="mxtd-sm" id="mxtd-sm"></p>'
		. '<h4 id="mxtd-md">📚 Meine Deutungen</h4><div id="mxtd-an">' . ( $an ? implode( '', array_map( 'mxtd_analyse_html', $an ) ) : '<p id="mxtd-leer">Hier liegt jede Deutung, sobald Luna geantwortet hat.</p>' ) . '</div>'
		. ( $alt ? '<div class="mxtd-bs"><button type="button" class="mxk-btn mxk-btn2" id="mxtd-alt">Ältere Deutungen zeigen (' . (int) $alt . ')</button></div>' : '' )
		. '<details class="mxtd-gl"><summary>📖 Meine Kürzel und Begriffe</summary><p>Schreibst du Namen oder Begriffe kurz? Erkläre sie hier, eine Zeile je Eintrag, zum Beispiel „M. = meine Mutter“. Dann versteht Luna deine Träume genauer.</p>'
		. '<textarea id="mxtd-gl" rows="4" maxlength="3000" aria-label="Meine Kürzel und Begriffe" placeholder="Kürzel = Bedeutung">' . esc_textarea( $gl ) . '</textarea><p id="mxtd-gs"></p></details></div>';
	return $h . '<script>' . mxtd_js() . '</script>' . ( function_exists( 'mxp_kostenhinweis' ) ? mxp_kostenhinweis( 'traumdeutung' ) : '' );
}
function mxtd_js() { return <<<'JS'
(function(){var R=document.getElementById("mxtd");if(!R)return;var C=JSON.parse(R.getAttribute("data-c")),g=function(i){return R.querySelector("#mxtd-"+i)};
var H=[],L=g("log"),Q=g("q"),B=g("go"),KB=g("kurz"),NB=g("neu"),SM=g("sm"),A=g("an"),MO=g("mo"),M="traum",busy=false;
function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")}
function fmt(s){return esc(String(s).trim()).replace(/^#{1,4}\s*(.+)$/gm,"**$1**").replace(/\*{4}/g,"**").replace(/^\s*[-*]\s+/gm,"• ").replace(/\*\*([\s\S]+?)\*\*/g,"<b>$1</b>")}
function el(c,h){var d=document.createElement("div");d.className=c;d.innerHTML=h;return d}
function hin(x,s){if(!s)return;try{x.scrollIntoView({block:s,behavior:"smooth"})}catch(e){}}
function frage(t,s){var d=el("mxtd-m mxtd-u",esc(t.length>1200?t.slice(0,1200)+" …":t));L.appendChild(d);hin(d,s);return d}
function luna(t,s,wart){var w=el("mxtd-w",'<img src="'+C.img+'" alt=""><span>Luna</span>'),d=el("mxtd-m mxtd-a"+(wart?" typ":""),wart?esc(t):fmt(t));L.appendChild(w);L.appendChild(d);hin(w,s);d._w=w;return d}
function stand(){var g0=H.length>0;MO.hidden=g0||busy;KB.hidden=NB.hidden=!g0||busy;B.hidden=Q.hidden=busy;
 if(g0){Q.placeholder="Antworte Luna oder frag nach …";B.textContent="An Luna senden";Q.rows=3}
 else if(M==="traum"){Q.placeholder="Erzähl deinen Traum, so wie er dir einfällt. Auch Bruchstücke genügen.";B.textContent="Von Luna deuten lassen";Q.rows=5}
 else{Q.placeholder="Zum Beispiel: Was bedeutet Wasser in meinen Träumen?";B.textContent="Luna fragen";Q.rows=3}
 [].forEach.call(MO.children,function(b){var on=b.getAttribute("data-m")===M;b.classList.toggle("on",on);b.setAttribute("aria-pressed",on?"true":"false")})}
function post(d,cb){var f=new FormData();for(var k in d)f.append(k,d[k]);f.append("n",C.n);fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){cb({success:false,data:"Die Verbindung ist unterbrochen. Versuch es bitte noch einmal.",netz:1})})}
function leeren(){H=[];L.innerHTML="";SM.textContent=""}
function ablage(r){if(!r.html)return;var l=g("leer"),o=r.aid?A.querySelector('[data-id="'+r.aid+'"]'):null;if(l)l.remove();if(o)o.outerHTML=r.html;else A.insertAdjacentHTML("afterbegin",r.html);SM.textContent="✅ Gespeichert unter „Meine Deutungen“."}
function warte(u,label,zurueck){busy=true;stand();var w=luna("Ich lese deinen Traum und lasse ihn wirken … Das dauert oft eine Minute.","nearest",1);
 var fin=function(r){busy=false;w._w.remove();w.remove();if(r&&r.success&&r.data){luna(r.data.a,"start");if(r.data.info)L.appendChild(el("mxtd-i",esc(r.data.info)));if(!r.data.leer){H.push({r:"u",t:label},{r:"a",t:r.data.a});ablage(r.data)}}
  else{u.remove();if(zurueck)Q.value=zurueck;SM.textContent="⚠️ "+((r&&r.data)||"Das hat nicht geklappt.");hin(SM,"nearest")}stand()};
 var poll=function(j,k,n){setTimeout(function(){post({action:"mxtd_ergebnis",job:j},function(r){if(r&&r.netz&&n<5){poll(j,k,n+1)}else if(r&&r.success&&r.data&&r.data.wartet){if(k>90)fin({success:false,data:"Das dauert ungewöhnlich lange. Schau in ein paar Minuten unter „Meine Deutungen“ nach."});else poll(j,k+1,0)}else fin(r)})},3000)};
 return {fin:fin,poll:poll}}
function ask(q,o){if(busy)return false;o=o||{};if(o.ids||(o.modus==="traum"))leeren();SM.textContent="";var label=o.label||q,u=frage(label,"nearest"),w=warte(u,label,o.kurz||o.ids?"":q);
 post({action:"mxtd_frage",q:q,modus:o.modus||"",kurz:o.kurz?1:0,label:o.label||"",ids:o.ids?o.ids.join(","):"",h:JSON.stringify(H)},function(r){if(!(r&&r.success&&r.data&&r.data.job))w.fin(r);else w.poll(r.data.job,0,0)});return true}
B.onclick=function(){var q=Q.value.trim();if(!q){SM.textContent=H.length?"Schreib zuerst deine Nachricht auf.":(M==="traum"?"Schreib zuerst auf, was du geträumt hast.":"Schreib zuerst deine Frage auf.");Q.focus();return}Q.value="";ask(q,{modus:H.length?"":M})};
KB.onclick=function(){ask("kurz",{kurz:1,label:"📝 Kurzfassung"})};
NB.onclick=function(){leeren();stand();post({action:"mxtd_neu"},function(){});Q.focus()};
MO.onclick=function(e){var b=e.target.closest("button");if(b){M=b.getAttribute("data-m");SM.textContent="";stand();Q.focus()}};
// Von außen (Traumliste): genau diese Träume deuten; Weg wählen; arbeitet Luna gerade?
window.mxtdAnalyse=function(ids,q,label){if(!ids||!ids.length)return false;return ask(q||"",{ids:ids,label:label||(ids.length===1?"Bitte deute diesen Traum.":"Bitte deute diese "+ids.length+" Träume zusammen.")})};
window.mxtdWeg=function(m){if(busy)return;if(H.length){leeren();post({action:"mxtd_neu"},function(){})}M=m;stand();setTimeout(function(){try{Q.focus({preventScroll:true})}catch(e){}hin(Q,"center")},120)};
A.addEventListener("click",function(e){var c=e.target.closest("[data-cp]"),d=e.target.closest("[data-del]");
 if(c){var t=c.getAttribute("data-cp"),ok=function(){c.textContent="✅ Kopiert"};(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(ok).catch(function(){var x=document.createElement("textarea");x.value=t;document.body.appendChild(x);x.select();try{document.execCommand("copy");ok()}catch(_){c.textContent="Nicht möglich"}x.remove()})}
 if(d){if(d.getAttribute("data-s")!=="1"){d.setAttribute("data-s","1");d.textContent="Wirklich löschen?";return}d.disabled=true;post({action:"mxtd_loeschen",id:d.getAttribute("data-del")},function(r){if(r&&r.success){var n=d.closest(".mxtd-an");if(n)n.remove()}else{d.disabled=false;d.textContent="Nicht gelöscht, noch einmal?"}})}});
var AB=g("alt"),off=0;if(AB)AB.onclick=function(){AB.disabled=true;post({action:"mxtd_archiv",off:off},function(r){AB.disabled=false;if(!r||!r.success){SM.textContent="⚠️ "+((r&&r.data)||"Das hat nicht geklappt.");return}A.insertAdjacentHTML("beforeend",r.data.html);off+=20;if(r.data.rest>0)AB.textContent="Ältere Deutungen zeigen ("+r.data.rest+")";else AB.remove()})};
var G=g("gl"),S=g("gs");G.onchange=function(){S.textContent="Speichere …";post({action:"mxtd_glossar",g:G.value},function(r){S.textContent=r&&r.success?"✅ Gespeichert":"⚠️ Nicht gespeichert"})};
// Nach dem Neuladen: das letzte Gespräch steht wieder da, eine laufende Deutung wird weiter abgewartet
(C.zeig||[]).forEach(function(x){if(x[0]==="u")frage(x[1]);else luna(x[1]);H.push({r:x[0],t:x[1]})});stand();
if(C.lauf&&C.lauf.job){if(H.length&&!C.lauf.folge)leeren();var u=frage(C.lauf.label||"");warte(u,C.lauf.label||"","").poll(C.lauf.job,0,0)}
})();
JS;
}
