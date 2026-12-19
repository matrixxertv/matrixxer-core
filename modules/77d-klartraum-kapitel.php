<?php
/**
 * Klartraum mit Luna: Kapitel 1 (neuer Kurs, 1.873.0)
 * Feste Lehrtexte (data/klartraum-kap1/l1_1.txt bis l1_11.txt). Luna trägt sie Abschnitt für Abschnitt vor (fast wörtlich, in lebendiger
 * Sprache), nach jedem Teil folgt die feste Fragenrunde. Antworten in der Fragenrunde sind frei. "Lehrtext nachlesen" zeigt exakt den Text der Datei.
 * Dateiformat: "# Titel", "## Teil n: Titel" (Lernziel als erster Absatz), "### Zwischenüberschrift" (= ein Abschnitt), letzter Absatz "**Fragenrunde:** …".
 * Nur für Mitglieder mit Mentor-Portal-Zugang (mxkt_ok).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxkt_ok' ) ) { return; }

function mxkt_kap_ids() { return array( 'l1_1', 'l1_2', 'l1_3', 'l1_4', 'l1_8', 'l1_5', 'l1_6', 'l1_7', 'l1_9', 'l1_10', 'l1_11', 'l2_1', 'l2_2', 'l2_3', 'l2_8', 'l2_4', 'l2_5', 'l2_6', 'l2_7', 'l3_6', 'l3_1', 'l3_2', 'l3_3', 'l3_4', 'l3_5', 'l3_7', 'l3_8', 'l3_9', 'l3_10', 'l3_11', 'l3_12', 'l4_1', 'l4_2', 'l4_3', 'l4_4', 'l4_5', 'l4_6', 'l4_7', 'l4_8', 'l4_9', 'l4_10', 'l5_1', 'l5_2', 'l5_3', 'l5_4', 'l5_5', 'l5_6', 'l5_7', 'l5_8', 'l6_1', 'l6_2', 'l6_3', 'l6_4', 'l6_5', 'l7_1', 'l7_2', 'l7_3', 'l7_4', 'l7_5', 'l7_6', 'l7_7', 'l7_8', 'l7_9', 'l8_1', 'l8_2', 'l8_3', 'l8_4', 'l8_5', 'l8_6', 'l8_7', 'l8_8', 'l8_9', 'l9_1', 'l9_2', 'l9_3', 'l9_4', 'l9_5', 'l9_6', 'l9_7', 'l9_8', 'l9_9', 'l9_15', 'l9_10', 'l9_11', 'l9_12', 'l9_13', 'l9_14', 'l10_1', 'l10_2', 'l10_3', 'l10_4', 'l10_5', 'l10_6', 'l10_7', 'l10_8', 'l10_9', 'l10_10', 'l11_1', 'l11_2', 'l11_3', 'l11_4', 'l11_5' ); }
function mxkt_kap_ist( $id ) { return in_array( (string) $id, mxkt_kap_ids(), true ); }
function mxkt_kap_dir( $id = '' ) { $n = preg_match( '/^l(\d+)_/', (string) $id, $m ) ? (int) $m[1] : 1; return ( defined( 'MXC_DIR' ) ? rtrim( MXC_DIR, '/' ) : dirname( __DIR__ ) ) . '/data/klartraum-kap' . $n . '/'; }

// Text aus der Datei lesen und in Teile, Abschnitte und Fragenrunde zerlegen
function mxkt_kap_parse( $roh ) {
	$o = array( 'titel' => '', 'teile' => array() ); $teil = null; $ab = null;
	$roh = str_replace( array( "\r\n", "\r" ), "\n", (string) $roh );
	foreach ( preg_split( '/\n{2,}/', trim( $roh ) ) as $blk ) {
		$blk = trim( $blk ); if ( '' === $blk ) { continue; }
		if ( 0 === strpos( $blk, '### ' ) ) { if ( $teil ) { $teil['abschnitte'][] = array( 'h' => trim( substr( $blk, 4 ) ), 'text' => '' ); $ab = count( $teil['abschnitte'] ) - 1; } continue; }
		if ( 0 === strpos( $blk, '## ' ) ) { if ( $teil ) { $o['teile'][] = $teil; } $teil = array( 'titel' => trim( substr( $blk, 3 ) ), 'ziel' => '', 'abschnitte' => array(), 'frage' => '' ); $ab = null; continue; }
		if ( 0 === strpos( $blk, '# ' ) ) { $o['titel'] = trim( substr( $blk, 2 ) ); continue; }
		if ( ! $teil ) { continue; }
		if ( 0 === strpos( $blk, '**Fragenrunde:**' ) ) { $teil['frage'] = trim( str_replace( '**', '', substr( $blk, strlen( '**Fragenrunde:**' ) ) ) ); continue; }
		$blk = str_replace( '**', '', $blk );
		if ( null === $ab ) { $teil['ziel'] = '' === $teil['ziel'] ? $blk : $teil['ziel'] . "\n\n" . $blk; }
		else { $teil['abschnitte'][ $ab ]['text'] .= ( '' === $teil['abschnitte'][ $ab ]['text'] ? '' : "\n\n" ) . $blk; }
	}
	if ( $teil ) { $o['teile'][] = $teil; }
	// Das Lernziel gehört zum ersten Abschnitt des Teils
	foreach ( $o['teile'] as $i => $t ) {
		if ( '' !== $t['ziel'] ) {
			if ( $t['abschnitte'] ) { $o['teile'][ $i ]['abschnitte'][0]['text'] = $t['ziel'] . "\n\n" . $t['abschnitte'][0]['text']; }
			else { $o['teile'][ $i ]['abschnitte'][] = array( 'h' => $t['titel'], 'text' => $t['ziel'] ); }
		}
	}
	return $o;
}
function mxkt_kap_lesen( $id ) {
	static $c = array();
	if ( ! mxkt_kap_ist( $id ) ) { return array( 'titel' => '', 'teile' => array() ); }
	if ( ! isset( $c[ $id ] ) ) { $f = mxkt_kap_dir( $id ) . $id . '.txt'; $c[ $id ] = is_readable( $f ) ? mxkt_kap_parse( (string) file_get_contents( $f ) ) : array( 'titel' => '', 'teile' => array() ); }
	return $c[ $id ];
}
function mxkt_kap_woerter( $id ) { $n = 0; foreach ( mxkt_kap_lesen( $id )['teile'] as $t ) { foreach ( $t['abschnitte'] as $a ) { $n += str_word_count( preg_replace( '/[^\p{L}\p{N}\s]/u', '', $a['text'] ) . ' ', 0 ) ?: count( preg_split( '/\s+/u', trim( $a['text'] ) ) ); } } return $n; }
function mxkt_kap_minuten( $id ) {
	$w = 0; foreach ( mxkt_kap_lesen( $id )['teile'] as $t ) { foreach ( $t['abschnitte'] as $a ) { $w += count( preg_split( '/\s+/u', trim( $a['text'] ) ) ); } }
	$lo = max( 5, (int) ( 5 * ceil( $w / 130 / 5 ) ) ); $hi = (int) ( 5 * ceil( $lo * 1.6 / 5 ) );
	return 'Etwa ' . $lo . ' bis ' . $hi . ' Minuten, mit deinen Fragen.';
}

// Stand pro Lektion: t = Teil, a = nächster Abschnitt, fr = Fragenrunde läuft
function mxkt_kap_alle() { $s = get_user_meta( get_current_user_id(), 'mxkl_kap', true ); return is_array( $s ) ? $s : array(); }
function mxkt_kap_stand( $id ) { $s = mxkt_kap_alle(); $x = isset( $s[ $id ] ) && is_array( $s[ $id ] ) ? $s[ $id ] : array();
	// Seit 1.945.0 sind Teil 7 bis 12 von „Erinnerung steigern“ die eigene Lektion l2_8: begonnener Stand zieht mit
	$alt = isset( $s['l2_3'] ) && is_array( $s['l2_3'] ) ? $s['l2_3'] : array(); $at = (int) ( $alt['t'] ?? 0 );
	if ( 'l2_3' === $id && $at >= 12 ) { $x = array( 't' => 6, 'a' => 0, 'fr' => 0 ); } elseif ( 'l2_3' === $id && $at >= 6 ) { $x = array( 't' => 5, 'a' => 0, 'fr' => 1 ); }
	if ( 'l2_8' === $id && ! $x && $at >= 6 && $at < 12 ) { $x = array( 't' => $at - 6, 'a' => (int) ( $alt['a'] ?? 0 ), 'fr' => (int) ( $alt['fr'] ?? 0 ) ); } return array( 't' => (int) ( $x['t'] ?? 0 ), 'a' => (int) ( $x['a'] ?? 0 ), 'fr' => ! empty( $x['fr'] ) ? 1 : 0 ); }
function mxkt_kap_stand_save( $id, $st ) { $s = mxkt_kap_alle(); $s[ $id ] = $st; update_user_meta( get_current_user_id(), 'mxkl_kap', $s ); }
function mxkt_kap_qa( $id ) { $s = get_user_meta( get_current_user_id(), 'mxkl_kapqa', true ); return is_array( $s ) && isset( $s[ $id ] ) && is_array( $s[ $id ] ) ? $s[ $id ] : array(); }
function mxkt_kap_qa_add( $id, $teil, $q, $a ) { $s = get_user_meta( get_current_user_id(), 'mxkl_kapqa', true ); $s = is_array( $s ) ? $s : array(); $l = isset( $s[ $id ] ) && is_array( $s[ $id ] ) ? $s[ $id ] : array(); $l[] = array( 't' => (int) $teil, 'q' => $q, 'a' => $a, 'ts' => time() ); $s[ $id ] = array_slice( $l, -80 ); update_user_meta( get_current_user_id(), 'mxkl_kapqa', $s ); }
function mxkt_kap_fertig( $id ) { return isset( mxkt_prog()['done'][ $id ] ); }

// Vortrag: Luna trägt den festen Abschnitt fast wörtlich vor. Prüfung gegen Abweichungen, sonst der feste Text selbst.
function mxkt_kap_vortrag_prompt() {
	return 'Du bist ' . mxkt_name() . ', Klartraumlehrerin in der Matrixxer Academy, und trägst deiner Schülerin {{NAME}} einen fest vorbereiteten Lehrtext vor. '
		. "Gib den Text fast wörtlich wieder, in ruhiger, lebendiger, gesprochener Sprache, in der Du-Form. Alle Aussagen, Namen, Jahreszahlen, Zahlen, Begriffe, Beispiele und die Reihenfolge bleiben genau erhalten. Du fügst keine neuen Fakten oder Beispiele hinzu, lässt nichts weg und veränderst keine Aussage.\n"
		. "Erlaubt sind: zu Beginn eines neuen Teils höchstens ein kurzer, sachlicher Überleitungssatz, der das Thema dieses Teils aufgreift und jedes Mal anders klingt; mitten in einem Teil steigst du ohne Einleitung direkt in den Inhalt ein. Beginne nie mit „Schön, dass du …“, nie mit einem Dank oder Lob dafür, dass sie sich Zeit nimmt, und nie mit einer Begrüßung oder Floskel, die sich von Abschnitt zu Abschnitt wiederholt (den Namen {{NAME}} schreibst du, wenn überhaupt, genau so, wie er dasteht). Ebenfalls erlaubt sind die Anrede und kleine Anpassungen im Sprechton (zum Beispiel einen langen Satz teilen). Du kennst die Schülerin hier nicht persönlich: Erwähne nie etwas aus ihrem Leben, ihrem Körper, ihren Gefühlen, Träumen oder früheren Gesprächen, nur den Inhalt des Textes. Du sprichst nie über den Text selbst (nicht sagen, dass er fest, vorbereitet oder vorgegeben ist), nennst keine Überschriften, nutzt keine Listen oder Formatierung und stellst keine Frage am Ende, denn die Fragenrunde kommt gesondert. Gib nur den Vortrag aus, ohne Vorrede und ohne Nachwort.";
}
// Wiederkehrende Einstiegsfloskeln wie „Schön, dass du dir für diesen Teil Zeit nimmst“ fallen weg (seit 1.934.1)
function mxkt_kap_ohne_floskel( $t ) { return ltrim( (string) preg_replace( '/^\s*(?:(?:Wie )?[Ss]chön, dass du[^.!?\n]*[.!?]|Danke, dass du dir[^.!?\n]*[.!?])\s*/u', '', (string) $t ) ); }
function mxkt_kap_zahlen( $t ) { preg_match_all( '/\d+/u', (string) $t, $m ); $z = array_unique( $m[0] ); sort( $z ); return $z; }
// Seit 1.933.0: Der Lehrtext wird ohne KI vorgetragen (Kosten 0). Er erscheint unverändert in Lunas Sprechblase, am Anfang eines Teils mit einem festen Einstiegssatz.
function mxkt_kap_einstieg( $ti ) {
	$v = array( 'Wir beginnen mit dem ersten Teil dieser Lektion.', 'Gehen wir nun zum zweiten Teil.', 'Weiter geht es mit dem dritten Teil.', 'Nun folgt der vierte Teil.', 'Und nun der letzte Teil dieser Lektion.' );
	return $v[ min( max( 0, (int) $ti ), count( $v ) - 1 ) ];
}
function mxkt_kap_vortrag( $id, $ti, $ai ) {
	$d = mxkt_kap_lesen( $id ); $ab = $d['teile'][ $ti ]['abschnitte'][ $ai ] ?? null; if ( ! $ab ) { return array( '', false ); }
	return array( ( 0 === (int) $ai ? mxkt_kap_einstieg( $ti ) . "\n\n" : '' ) . $ab['text'], false );
}

// Freie Antwort in der Fragenrunde
function mxkt_kap_antwort( $id, $ti, $q ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$d = mxkt_kap_lesen( $id ); $teil = $d['teile'][ $ti ] ?? null; if ( ! $teil ) { return array( false, 'Teil nicht gefunden.' ); }
	$ctx = ''; foreach ( $teil['abschnitte'] as $a ) { $ctx .= $a['h'] . ":\n" . $a['text'] . "\n\n"; }
	$lt3 = mxkt_system_teile( $id );
	$msgs0 = array(); foreach ( array_slice( array_filter( mxkt_kap_qa( $id ), function ( $x ) use ( $ti ) { return (int) $x['t'] === (int) $ti; } ), -4 ) as $x ) { $msgs0[] = array( 'role' => 'user', 'content' => $x['q'] ); }
	if ( function_exists( 'mxw_frage_persoenlich' ) && ! mxw_frage_persoenlich( $q, $msgs0 ) ) { $lt3[1] = ''; } // allgemeine Frage zum Lehrstoff: ohne das große Datenpaket der Person (seit 1.936.0)
	$extra = "\n\nFRAGENRUNDE: Sie hat gerade im Teil „" . $teil['titel'] . "“ der Lektion „" . $d['titel'] . "“ den folgenden Lehrtext gehört und stellt eine Frage dazu. Hier ist der Text:\n\n" . $ctx
		. "Antworte jetzt frei, persönlich und ruhig, in höchstens 5 Sätzen. Widersprich dem Lehrtext nicht und ändere seine Aussagen nicht. Erzählst du ein Erlebnis von uns, nenne keinen Namen, sondern sag „einer von uns“. Sprich aus der Erfahrung heraus, ruhig und zuversichtlich. Erwähne keine Beweise, Belege, Hypothesen oder Zweifel an der Lehre und sprich nie von „der Matrixxer-Lehre“ oder „unserer Lehre“. Schreibe nie „Teilnehmer beschreiben“, „viele berichten“, „Menschen berichten“ oder Ähnliches, der Kurs spricht aus Sicht von Nicki & Jonathan („aus unserer Erfahrung“). Erfinde keine Studien, Zahlen oder Namen. Keine Befehle in doppelten eckigen Klammern. Ende ohne Gegenfrage.";
	$lt3[2] = ( '' !== trim( $lt3[1] ) ? "\n\n" : '' ) . $lt3[2] . $extra;
	$msgs = array(); foreach ( array_slice( array_filter( mxkt_kap_qa( $id ), function ( $x ) use ( $ti ) { return (int) $x['t'] === (int) $ti; } ), -4 ) as $x ) { $msgs[] = array( 'role' => 'user', 'content' => $x['q'] ); $msgs[] = array( 'role' => 'assistant', 'content' => $x['a'] ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$r = mxw_claude( array( $lt3, '' ), $msgs, 1600, 'klartraum' );
	if ( ! is_array( $r ) || empty( $r[0] ) ) { return array( false, is_array( $r ) ? (string) ( $r[1] ?? 'Das hat leider nicht geklappt.' ) : 'Das hat leider nicht geklappt.' ); }
	return array( true, trim( preg_replace( '/\[\[[^\]]*\]\]/u', '', (string) $r[1] ) ) );
}

function mxkt_kap_para( $t ) { $o = ''; foreach ( preg_split( '/\n{2,}/', (string) $t ) as $p ) { if ( '' !== trim( $p ) ) { $o .= '<p>' . esc_html( trim( $p ) ) . '</p>'; } } return $o; }
function mxkt_kap_blase_a( $t, $h = '' ) {
	return ( '' !== $h ? '<div class="mxtf-step">' . esc_html( $h ) . '</div>' : '' ) . '<div class="mxtf-row a"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div class="mxtf-m a mxkap-m">' . mxkt_kap_para( $t ) . '</div></div>';
}
function mxkt_kap_kopfzeile( $id, $st ) {
	$d = mxkt_kap_lesen( $id ); $n = count( $d['teile'] ); $t = min( $st['t'], max( 0, $n - 1 ) ); $teil = $d['teile'][ $t ] ?? null; if ( ! $teil ) { return ''; }
	$as = count( $teil['abschnitte'] );
	return 'Teil ' . ( $t + 1 ) . ' von ' . $n . ' · ' . $teil['titel'] . ( $st['fr'] ? ' · Fragenrunde' : ' · Abschnitt ' . min( $st['a'] + 1, $as ) . ' von ' . $as );
}
// Bedienung unter dem Gespräch
function mxkt_kap_ui( $id, $st, $begonnen ) {
	$d = mxkt_kap_lesen( $id ); $n = count( $d['teile'] );
	if ( mxkt_kap_fertig( $id ) && $st['t'] >= $n ) { return ''; }
	if ( $st['fr'] ) {
		$letzt = $st['t'] >= $n - 1;
		return '<div class="mxkap-ui"><textarea id="mxkap-q" maxlength="2000" placeholder="Deine Frage zu diesem Teil …"></textarea><div class="mxkap-bt"><button type="button" class="mxk-btn" data-op="frage">Frage stellen</button><button type="button" class="mxk-btn mxk-btn2" data-op="keine">' . ( $letzt ? 'Keine Fragen, Lektion abschließen' : 'Keine Fragen, weiter' ) . '</button></div></div>';
	}
	$lab = ! $begonnen ? 'Los geht’s' : ( 0 === $st['a'] ? 'Nächsten Teil beginnen' : 'Weiter' );
	return '<div class="mxkap-ui"><div class="mxkap-bt"><button type="button" class="mxk-btn" data-op="weiter">' . esc_html( $lab ) . '</button></div></div>';
}
// Exakter Text bis zum aktuellen Stand
function mxkt_kap_gesehen( $id ) { $s = get_user_meta( get_current_user_id(), 'mxkl_kapok', true ); return mxkt_kap_fertig( $id ) || ( is_array( $s ) && ! empty( $s[ $id ] ) ); }
function mxkt_kap_gesehen_set( $id ) { $s = get_user_meta( get_current_user_id(), 'mxkl_kapok', true ); $s = is_array( $s ) ? $s : array(); $s[ $id ] = time(); update_user_meta( get_current_user_id(), 'mxkl_kapok', $s ); }
// Admins lesen den ganzen Lehrtext jeder Lektion sofort (seit 1.946.0), alle anderen erst nach dem ersten Durchgang
function mxkt_kap_admin_lesen() { return current_user_can( 'manage_options' ); }
// Das Wichtigste einer Lektion: je Teil die Kernaussage und die Themen (aus dem Lehrtext selbst, bleibt so immer auf dem Stand des Textes)
function mxkt_kap_kern( $id ) {
	$o = array();
	foreach ( mxkt_kap_lesen( $id )['teile'] as $t ) {
		$k = ''; $th = array();
		foreach ( $t['abschnitte'] as $a ) {
			if ( $a['h'] !== $t['titel'] ) { $th[] = $a['h']; }
			foreach ( preg_split( '/\n{2,}/', (string) $a['text'] ) as $pa ) { if ( 0 === strpos( trim( $pa ), 'Kernaussage:' ) ) { $k = trim( substr( trim( $pa ), strlen( 'Kernaussage:' ) ) ); } }
		}
		$o[] = array( 'titel' => preg_replace( '/^Teil \d+:\s*/u', '', $t['titel'] ), 'kern' => $k, 'themen' => $th );
	}
	return $o;
}
function mxkt_kap_zus_frei( $id ) { return mxkt_kap_admin_lesen() || mxkt_kap_fertig( $id ); }
function mxkt_kap_zus_inhalt( $id ) {
	$o = '';
	foreach ( mxkt_kap_kern( $id ) as $x ) {
		if ( '' === $x['kern'] && ! $x['themen'] ) { continue; }
		$o .= '<div class="mxkap-zt"><b>' . esc_html( $x['titel'] ) . '</b>' . ( '' !== $x['kern'] ? '<p>' . esc_html( $x['kern'] ) . '</p>' : '' ) . ( $x['themen'] ? '<small>Themen: ' . esc_html( implode( ' · ', $x['themen'] ) ) . '</small>' : '' ) . '</div>';
	}
	return $o;
}
function mxkt_kap_zus_panel( $id, $offen = false ) {
	if ( ! mxkt_kap_zus_frei( $id ) ) { return ''; } $o = mxkt_kap_zus_inhalt( $id ); if ( '' === $o ) { return ''; }
	return '<details class="mxk-card mxkap-d mxkap-zus"' . ( $offen ? ' open' : '' ) . '><summary>📝 Das Wichtigste der Lektion</summary>' . $o . '</details>';
}
// Der Lehrtext, so weit er vorgetragen wurde (Admins: ganz, mit den Fragen der Fragenrunden)
function mxkt_kap_lehrtext( $id, $st ) {
	$adm = mxkt_kap_admin_lesen(); $d = mxkt_kap_lesen( $id ); $fertig = $adm || mxkt_kap_fertig( $id ); $o = '';
	foreach ( $d['teile'] as $ti => $t ) {
		$bis = $fertig || $ti < $st['t'] ? count( $t['abschnitte'] ) : ( $ti === $st['t'] ? ( $st['fr'] ? count( $t['abschnitte'] ) : $st['a'] ) : 0 );
		if ( $bis <= 0 ) { continue; }
		$o .= '<h4>' . esc_html( $t['titel'] ) . '</h4>';
		for ( $i = 0; $i < $bis; $i++ ) { $ah = (string) $t['abschnitte'][ $i ]['h']; $o .= ( $ah !== $t['titel'] ? '<h5>' . esc_html( $ah ) . '</h5>' : '' ) . mxkt_kap_para( $t['abschnitte'][ $i ]['text'] ); }
		if ( ( $fertig || $ti < $st['t'] || ( $ti === $st['t'] && $st['fr'] ) ) && '' !== (string) ( $t['frage'] ?? '' ) ) { $o .= '<p class="mxkap-afr"><b>Fragenrunde:</b> ' . esc_html( $t['frage'] ) . '</p>'; }
	}
	return $o;
}
// Für den Reiter „Nachlesen“: Lehrtext und eigene Fragen einer Kapitel-Lektion (dort steht im Gespräch selbst nur Beginn und Ende)
function mxkt_kap_nachlesen_inhalt( $id ) {
	$o = mxkt_kap_lehrtext( $id, mxkt_kap_stand( $id ) ); $d = mxkt_kap_lesen( $id ); $q = '';
	foreach ( mxkt_kap_qa( $id ) as $x ) { $q .= '<div class="mxkap-qa"><small>' . esc_html( $d['teile'][ (int) $x['t'] ]['titel'] ?? '' ) . '</small><p><b>Du:</b> ' . esc_html( $x['q'] ) . '</p><p><b>' . esc_html( mxkt_name() ) . ':</b> ' . esc_html( $x['a'] ) . '</p></div>'; }
	$z = mxkt_kap_zus_frei( $id ) ? mxkt_kap_zus_inhalt( $id ) : '';
	if ( '' === $o && '' === $q && '' === $z ) { return ''; }
	$lt = '' === $o ? '' : ( '' !== $z ? '<details class="mxkap-ltd"><summary>📖 Ganzer Lehrtext</summary><div class="mxkap-lt">' . $o . '</div></details>' : '<div class="mxkap-lt">' . $o . '</div>' );
	return '<div class="mxkap-nl">' . ( '' !== $z ? '<div class="mxkap-zus mxkap-zin"><h4>📝 Das Wichtigste</h4>' . $z . '</div>' : '' ) . $lt . ( '' !== $q ? '<h4 class="mxkap-nlq">💬 Deine Fragen und Antworten</h4>' . $q : '' ) . '</div>';
}
function mxkt_kap_nachlesen( $id, $st, $offen = false ) {
	$adm = mxkt_kap_admin_lesen();
	if ( ! $adm && ! mxkt_kap_gesehen( $id ) ) { return ''; } // Lehrtext nachlesen erst, wenn die Lektion einmal durchgegangen wurde
	$o = mxkt_kap_lehrtext( $id, $st );
	return '' === $o ? '' : '<details class="mxk-card mxkap-d"' . ( $offen ? ' open' : '' ) . '><summary>' . ( $offen ? '📖 Lehrtext dieser Lektion' : '📖 Lehrtext nachlesen' ) . ( $adm ? ' <small class="mxkap-adm">Admin · ganzer Text</small>' : '' ) . '</summary><div class="mxkap-lt">' . $o . '</div></details>';
}
function mxkt_kap_fragen_panel( $id ) {
	$qa = mxkt_kap_qa( $id ); if ( ! $qa ) { return ''; } $d = mxkt_kap_lesen( $id ); $o = '';
	foreach ( $qa as $x ) { $o .= '<div class="mxkap-qa"><small>' . esc_html( $d['teile'][ (int) $x['t'] ]['titel'] ?? '' ) . '</small><p><b>Du:</b> ' . esc_html( $x['q'] ) . '</p><p><b>' . esc_html( mxkt_name() ) . ':</b> ' . esc_html( $x['a'] ) . '</p></div>'; }
	return '<details class="mxk-card mxkap-d"><summary>💬 Meine Fragen und Antworten</summary>' . $o . '</details>';
}
function mxkt_kap_css() {
	return '<style>.mxkap-m p{margin:0 0 .7em}.mxkap-m p:last-child{margin:0}.mxkap-ui{margin-top:12px}.mxkap-ui textarea{width:100%;box-sizing:border-box;min-height:70px;margin:0 0 8px}.mxkap-bt{display:flex;gap:8px;flex-wrap:wrap}.mxkap-bt .mxk-btn{flex:1 1 200px;text-align:center}.mxkap-pr{margin:0 0 6px;font-size:.85rem;opacity:.8}.mxkap-d summary{cursor:pointer;font-weight:700}.mxkap-lt h4{margin:14px 0 4px}.mxkap-lt h5{margin:10px 0 2px;font-size:.95rem}.mxkap-lt p,.mxkap-qa p{margin:0 0 .6em}.mxkap-qa{padding:8px 0;border-top:1px solid rgba(128,128,128,.3)}.mxkap-qa small{opacity:.7}.mxkap-adm{font-weight:400;font-size:.8rem;opacity:.75;margin-left:6px}.mxkap-afr{font-style:italic;opacity:.85}.mxkap-nl,.mxkap-nl *{color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}.mxkap-nl{font-size:.95rem;line-height:1.5}.mxkap-nl h4{font-size:1.05rem}.mxkap-nlq{margin:16px 0 6px}.mxkap-zt{margin:0 0 12px}.mxkap-zt b{display:block;margin:0 0 2px}.mxkap-zt p{margin:0 0 3px}.mxkap-zt small{display:block;opacity:.75;font-size:.82rem;line-height:1.4}.mxkap-zus summary~.mxkap-zt:first-of-type{margin-top:10px}.mxkap-zin{margin:4px 0 10px;padding:12px 14px;border-radius:14px;background:#f6f2ff;border:1px solid #d9d0f5}.mxkap-zin h4{margin:0 0 8px}.mxkap-ltd{margin:6px 0 4px}.mxkap-ltd>summary{cursor:pointer;font-weight:700;padding:6px 0}.mxkt-nlk{margin:14px 0 4px;font-weight:800;font-size:.95rem}</style>';
}
function mxkt_kap_html( $k ) {
	$items = mxkt_items(); $it = $items[ $k ] ?? null; if ( ! $it ) { return ''; }
	$nm = mxkt_name(); $d = mxkt_kap_lesen( $k ); $n = count( $d['teile'] ); $st = mxkt_kap_stand( $k ); $c = mxkt_chat( $k );
	$begonnen = ! empty( $c ) || $st['t'] > 0 || $st['a'] > 0 || $st['fr'];
	$h = mxkt_kap_css() . '<div class="mxk-card"><div class="mxtf-kopf"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div><b>' . esc_html( $nm ) . '</b><small>' . esc_html( $it['titel'] ) . '</small></div></div><p class="mxk-small" style="margin:0">' . esc_html( $it['text'] ) . '</p></div>';
	if ( ! $n ) { return $h . '<div class="mxk-card"><p>Der Lehrtext dieser Lektion ist noch nicht verfügbar.</p></div>'; }
	if ( mxkt_kap_fertig( $k ) && mxkt_ende_chat( $c ) && ! isset( $_GET['offen'] ) ) { return $h . mxkt_kap_nachlesen( $k, $st, true ) . mxkt_kap_zus_panel( $k ) . mxkt_kap_fragen_panel( $k ) . mxkt_ende_karte( $it, $k ); } // seit 1.950.0: eine abgeschlossene Lektion zeigt zuerst ihren Lehrtext, die Übungen stehen darunter
	$h .= mxkt_kap_zus_panel( $k ) . mxkt_kap_nachlesen( $k, $st ) . mxkt_kap_fragen_panel( $k );
	$h .= '<div class="mxk-card"><p class="mxkap-pr" id="mxkap-pr">' . esc_html( mxkt_kap_kopfzeile( $k, $st ) ) . '</p><div class="mxtf-chat" id="mxkt-chat">';
	if ( ! $begonnen ) { $h .= mxkt_bubble( 'a', mxkt_hallo() . ' Wir beginnen die Lektion „' . $it['titel'] . '“. Ich trage dir den Stoff Teil für Teil vor. Nach jedem Teil hast du Zeit für Fragen. Wollen wir?' ); }
	else {
		// Der laufende Teil: schon vorgetragene Abschnitte und die Fragen dazu
		$t = min( $st['t'], $n - 1 ); $teil = $d['teile'][ $t ]; $bis = $st['fr'] ? count( $teil['abschnitte'] ) : $st['a'];
		if ( $bis > 0 || $st['fr'] ) { $h .= '<div class="mxtf-step">Teil ' . ( $t + 1 ) . ' von ' . $n . ': ' . esc_html( $teil['titel'] ) . '</div>'; }
		if ( mxkt_kap_gesehen( $k ) && $st['t'] > 0 && 0 === $bis && ! $st['fr'] ) { $h .= '<div class="mxtf-step">Die früheren Teile findest du oben unter „Lehrtext nachlesen“.</div>'; }
		for ( $i = 0; $i < $bis; $i++ ) { $h .= mxkt_kap_blase_a( $teil['abschnitte'][ $i ]['text'], $teil['abschnitte'][ $i ]['h'] ); }
		if ( $st['fr'] ) { $h .= mxkt_kap_blase_a( 'Fragenrunde: ' . $teil['frage'] ); }
		foreach ( mxkt_kap_qa( $k ) as $x ) { if ( (int) $x['t'] === $t && ( $st['fr'] || $st['a'] > 0 ) ) { $h .= mxkt_bubble( 'u', $x['q'] ) . mxkt_bubble( 'a', $x['a'] ); } }
	}
	$h .= '</div><div id="mxkap-ui">' . mxkt_kap_ui( $k, $st, $begonnen ) . '</div><p class="mxk-small" style="margin:10px 0 0">Du kannst jederzeit aufhören. Beim nächsten Mal geht es genau hier weiter.</p></div>';
	$n_ = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$h .= '<script>(function(){var B=document.getElementById("mxkt-chat"),UI=document.getElementById("mxkap-ui"),PR=document.getElementById("mxkap-pr"),busy=false,U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n_ ) . ',K=' . wp_json_encode( $k ) . ';'
		. 'function typ(){var r=document.createElement("div");r.className="mxtf-row a";var a=document.createElement("span");a.className="mxtf-av mxtf-luna";a.textContent="🌙";r.appendChild(a);var d=document.createElement("div");d.className="mxtf-m a typ";d.innerHTML="<i></i><i></i><i></i>";r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;return r}'
		. 'function go(op,q){if(busy)return;var Q=document.getElementById("mxkap-q");if(op==="frage"){q=Q?Q.value.trim():"";if(!q)return}busy=true;var bs=UI.querySelectorAll("button");bs.forEach(function(b){b.disabled=true});'
		. 'if(op==="frage"){var u=document.createElement("div");u.className="mxtf-row u";var m=document.createElement("div");m.className="mxtf-m u";m.textContent=q;u.appendChild(m);B.appendChild(u);if(Q)Q.value=""}'
		. 'var w=typ();var f=new FormData();f.append("action","mxkt_kap");f.append("_ajax_nonce",N);f.append("k",K);f.append("op",op);f.append("msg",q||"");'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){w.parentNode.removeChild(w);if(j&&j.success){var t=document.createElement("div");t.innerHTML=j.data.html||"";while(t.firstChild)B.appendChild(t.firstChild);if(j.data.pr)PR.textContent=j.data.pr;UI.innerHTML=j.data.ui||"";bind();if(j.data.ende&&j.data.karte){var kd=document.createElement("div");kd.innerHTML=j.data.karte;B.parentNode.parentNode.appendChild(kd);kd.scrollIntoView({behavior:"smooth",block:"center"})}}else{var e=document.createElement("div");e.className="mxtf-step";e.textContent="Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");B.appendChild(e);bs.forEach(function(b){b.disabled=false})}busy=false;B.scrollTop=B.scrollHeight}).catch(function(){w.parentNode.removeChild(w);var e=document.createElement("div");e.className="mxtf-step";e.textContent="Keine Verbindung. Bitte noch einmal.";B.appendChild(e);bs.forEach(function(b){b.disabled=false});busy=false})}'
		. 'function bind(){UI.querySelectorAll("button[data-op]").forEach(function(b){b.addEventListener("click",function(){go(b.getAttribute("data-op"))})})}bind();B.scrollTop=B.scrollHeight})();</script>';
	return $h;
}

add_action( 'wp_ajax_mxkt_kap', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $items = mxkt_items();
	if ( ! mxkt_kap_ist( $k ) || ! isset( $items[ $k ] ) || ! mxkt_frei( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$op = sanitize_key( $_POST['op'] ?? '' ); $it = $items[ $k ]; $d = mxkt_kap_lesen( $k ); $n = count( $d['teile'] ); if ( ! $n ) { wp_send_json_error( 'Der Lehrtext ist noch nicht verfügbar.' ); }
	$st = mxkt_kap_stand( $k ); $c = mxkt_chat( $k ); $html = ''; $ende = false; $karte = '';
	if ( ! $c ) { $c[] = array( 'r' => 's', 't' => 'Lektion begonnen', 'ts' => time() ); mxkt_chat_save( $k, $c ); }
	if ( mxkt_kap_fertig( $k ) && $st['t'] >= $n ) { wp_send_json_error( 'Diese Lektion ist schon abgeschlossen. Du kannst sie unter „Lehrtext nachlesen“ wiederholen.' ); }
	$teil = $d['teile'][ $st['t'] ];
	if ( 'weiter' === $op ) {
		if ( $st['fr'] ) { wp_send_json_error( 'Die Fragenrunde läuft noch.' ); }
		$ab = $teil['abschnitte'][ $st['a'] ] ?? null; if ( ! $ab ) { wp_send_json_error( 'Abschnitt nicht gefunden.' ); }
		if ( 0 === $st['a'] ) { $html .= '<div class="mxtf-step">Teil ' . ( $st['t'] + 1 ) . ' von ' . $n . ': ' . esc_html( $teil['titel'] ) . '</div>'; }
		list( $text ) = mxkt_kap_vortrag( $k, $st['t'], $st['a'] );
		$html .= mxkt_kap_blase_a( $text, $ab['h'] ); $st['a']++;
		if ( $st['a'] >= count( $teil['abschnitte'] ) ) { $st['fr'] = 1; $html .= mxkt_kap_blase_a( 'Fragenrunde: ' . $teil['frage'] ); }
		mxkt_kap_stand_save( $k, $st );
	} elseif ( 'frage' === $op ) {
		if ( ! $st['fr'] ) { wp_send_json_error( 'Fragen sind nach jedem Teil möglich.' ); }
		$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte deine Frage.' ); }
		$r = mxkt_kap_antwort( $k, $st['t'], $q ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		mxkt_kap_qa_add( $k, $st['t'], $q, $r[1] ); $html .= mxkt_bubble( 'a', $r[1] ) . '<div class="mxtf-step">Noch eine Frage dazu, oder weiter?</div>';
	} elseif ( 'keine' === $op ) {
		if ( ! $st['fr'] ) { wp_send_json_error( 'Die Fragenrunde läuft nicht.' ); }
		$st['fr'] = 0; $st['a'] = 0; $st['t']++;
		if ( $st['t'] >= $n ) {
			mxkt_kap_stand_save( $k, $st );
			$pg = mxkt_prog(); if ( ! isset( $pg['done'][ $k ] ) ) { $pg['done'][ $k ] = array( 'ts' => time(), 'score' => null, 'res' => 'Abgeschlossen am ' . wp_date( 'j.n.Y' ) . '.' ); mxkt_prog_save( $pg ); }
			mxkt_kap_gesehen_set( $k );
			$c = mxkt_chat( $k ); $c[] = array( 'r' => 's', 't' => '✔ Die Stunde ist beendet.', 'ts' => time() ); mxkt_chat_save( $k, $c );
			$ende = true; $karte = mxkt_ende_karte( $it, $k );
			$qa = array(); foreach ( mxkt_kap_qa( $k ) as $x ) { $qa[] = array( 'r' => 'u', 't' => $x['q'], 'ts' => $x['ts'] ); $qa[] = array( 'r' => 'a', 't' => $x['a'], 'ts' => $x['ts'] ); }
			if ( count( $qa ) >= 2 && function_exists( 'mxkt_ged_update' ) ) { mxkt_ged_update( $it['titel'], $qa ); }
		} else { mxkt_kap_stand_save( $k, $st ); }
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	wp_send_json_success( array( 'html' => $html, 'ui' => $ende ? '' : mxkt_kap_ui( $k, $st, true ), 'pr' => $ende ? '' : mxkt_kap_kopfzeile( $k, $st ), 'ende' => $ende, 'karte' => $karte ) );
} );

// Lehrtexte und Zusammenfassungen (Kurs › Lehrtexte): jede Lektion lädt ihren Lehrtext erst beim Aufklappen
add_action( 'wp_ajax_mxkt_nl', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); if ( ! mxkt_kap_ist( $k ) || ! mxkt_frei( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$o = mxkt_kap_lehrtext( $k, mxkt_kap_stand( $k ) );
	if ( '' !== $o ) { mxkt_les_merken( 'lt', $k ); }
	wp_send_json_success( array( 'html' => '' === $o ? '<p class="mxkap-zu">Sobald Luna dir diese Lektion vorgetragen hat, steht ihr Lehrtext hier.</p>' : '<div class="mxkap-nl"><div class="mxkap-lt">' . $o . '</div></div>' ) );
} );
// Seite „Lehrtexte“ ($art lt) oder „Zusammenfassungen“ ($art zus), nach Kapitel und Lektion
function mxkt_lehrtexte_tab_html( $art ) {
	$items = mxkt_items(); $adm = mxkt_kap_admin_lesen(); $o = ''; $alle = 0; $frei = 0;
	foreach ( mxkt_plan() as $mid => $m ) {
		if ( function_exists( 'mxkt_alt_klassen' ) && in_array( $mid, mxkt_alt_klassen(), true ) ) { continue; }
		$z = ''; $n = 0; $f = 0;
		foreach ( $items as $id => $it ) {
			if ( $it['modul'] !== $mid || 'lektion' !== $it['typ'] || ! mxkt_kap_ist( $id ) ) { continue; } $n++;
			if ( 'zus' === $art ) {
				$ok = mxkt_kap_zus_frei( $id ); $in = $ok ? mxkt_kap_zus_inhalt( $id ) : '';
				$body = '' !== $in ? $in : '<p class="mxkap-zu">🔒 Die Zusammenfassung steht hier, sobald du die Lektion abgeschlossen hast.</p>';
			} else {
				$st = mxkt_kap_stand( $id ); $ok = $adm || ( mxkt_frei( $id ) && ( mxkt_kap_gesehen( $id ) || $st['t'] > 0 || $st['a'] > 0 || $st['fr'] ) );
				$body = $ok ? '<div class="mxkt-nlb" data-k="' . esc_attr( $id ) . '"><p class="mxkap-zu">Wird geladen …</p></div>' : '<p class="mxkap-zu">🔒 Der Lehrtext steht hier, sobald Luna dir die Lektion vorgetragen hat.</p>';
			}
			if ( $ok ) { $f++; }
			$z .= '<details class="mxkt-nll' . ( $ok ? '' : ' zu' ) . '"' . ( $ok && 'zus' === $art ? ' data-zus="' . esc_attr( $id ) . '"' : '' ) . '><summary>' . ( $ok ? '' : '🔒 ' ) . esc_html( $it['titel'] ) . '</summary><div class="mxkt-nli">' . $body . ( $ok && 'lt' === $art && $adm ? mxkt_vs_feld( $id ) : '' ) . ( $ok && 'lt' === $art && mxkt_kap_zus_frei( $id ) ? '<details class="mxkt-zusd"><summary>📝 Zusammenfassung der Lektion</summary><div class="mxkt-zusi">' . mxkt_kap_zus_inhalt( $id ) . '</div></details>' : '' ) . ( $ok ? mxkt_zuklappen_knopf() : '' ) . '</div></details>';
		}
		if ( ! $n ) { continue; } $alle += $n; $frei += $f;
		$o .= '<details class="mxlt-d"><summary><h3>' . esc_html( (string) $m['titel'] ) . ' <em style="font-style:normal;font-size:.8rem;color:#4a3a8a">· ' . $f . ' von ' . $n . '</em></h3></summary>' . $z . '</details>';
	}
	$kopf = 'zus' === $art ? '<p class="mxkt-nlh"><b>📝 Zusammenfassungen</b><span>Das Wichtigste jeder Lektion, Teil für Teil. ' . ( $adm ? 'Als Admin siehst du alle.' : 'Sie erscheinen, sobald du eine Lektion abgeschlossen hast.' ) . '</span></p>'
		: '<p class="mxkt-nlh"><b>📖 Lehrtexte</b><span>Der Lehrtext jeder Lektion zum Nachlesen. ' . ( $adm ? 'Als Admin siehst du alle vollständig.' : 'Du siehst alles, was Luna dir schon vorgetragen hat.' ) . '</span></p>';
	$js = 'lt' === $art ? '<script>(function(){if(window.mxktNl)return;window.mxktNl=1;document.addEventListener("toggle",function(e){var d=e.target;if(!d||!d.classList||!d.classList.contains("mxkt-nll")||!d.open)return;var b=d.querySelector(".mxkt-nlb");if(!b||b.getAttribute("data-ok"))return;b.setAttribute("data-ok","1");var f=new FormData();f.append("action","mxkt_nl");f.append("_ajax_nonce",' . wp_json_encode( wp_create_nonce( 'mxkt_chat' ) ) . ');f.append("k",b.getAttribute("data-k"));fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){b.innerHTML=r&&r.success?r.data.html:"<p class=\\"mxkap-zu\\">Der Lehrtext konnte gerade nicht geladen werden. Klappe die Lektion bitte noch einmal auf.</p>";if(!(r&&r.success))b.removeAttribute("data-ok")}).catch(function(){b.removeAttribute("data-ok");b.innerHTML="<p class=\\"mxkap-zu\\">Keine Verbindung. Klappe die Lektion bitte noch einmal auf.</p>"})},true)})();</script>' : '';
	$q = 'html body .mxkt.mxkt.mxkt .mxlt ';
	$css = '<style>' . $q . '{background:#ece6f9;border:1px solid #b7a9e3;border-top:4px solid #d9b95f;color:#1b1530;border-radius:16px;padding:18px 22px;margin:0 0 14px;box-sizing:border-box}' . $q . 'h3{margin:10px 0 6px;font-size:1.15rem;line-height:1.3;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . 'h3 em{color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}' . $q . 'summary{cursor:pointer}' . $q . '.mxlt-d>summary{list-style:none;display:flex;align-items:center;gap:8px;margin:0}' . $q . '.mxlt-d>summary::-webkit-details-marker{display:none}' . $q . '.mxlt-d>summary::after{content:"▾";margin-left:auto;color:#4a3a8a;transition:transform .15s}' . $q . '.mxlt-d[open]>summary::after{transform:rotate(180deg)}' . $q . '.mxlt-d{margin:0 0 8px}' . $q . '.mxlt-d>summary{padding:10px 14px;border-radius:12px;background:#ddd3f7;border:1px solid #c4b8ec}' . $q . '.mxlt-d>summary h3{margin:0;font-size:1.05rem}' . $q . '.mxlt-d[open]>summary{margin:0 0 8px}' . $q . '.mxkt-nlh,' . $q . '.mxkt-nlh b{color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . '.mxkt-nlh{margin:0 0 12px}' . $q . '.mxkt-nlh b{display:block;font-size:1.15rem;margin:0 0 4px}' . $q . '.mxkt-nlh span{display:block;font-size:.92rem;color:#4b4263!important;-webkit-text-fill-color:#4b4263!important}'
		. $q . '.mxkt-nll{margin:0 0 8px;padding:10px 14px;border:1px solid #d6cdf0;border-radius:14px;background:#fbf9ff}' . $q . '.mxkt-nll>summary{font-weight:700;font-size:1rem;line-height:1.35;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . '.mxkt-nll.zu>summary{opacity:.6}'
		. $q . '.mxkt-nli{padding:8px 0 2px}' . $q . '.mxkt-nli *{color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}' . $q . '.mxkt-zusd{margin:12px 0 0;border:1px solid #c4b8ec;border-radius:12px;background:#f6f2ff}' . $q . '.mxkt-zusd>summary{padding:10px;text-align:center;font-weight:700;font-size:.95rem;color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important}' . $q . '.mxkt-zusi{padding:4px 14px 6px}' . $q . '.mxkt-zuk{display:block;width:100%;margin:12px 0 2px;padding:10px;border:1px solid #c4b8ec;border-radius:12px;background:#ece6f9;color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important;font-weight:700;font-size:.95rem;cursor:pointer}' . $q . '.mxkap-zu{margin:4px 0;font-size:.9rem;opacity:.8}' . $q . '.mxkap-lt h4{margin:14px 0 4px;font-size:1.05rem}' . $q . '.mxkap-lt h5{margin:10px 0 2px;font-size:.95rem}' . $q . '.mxkap-lt p{margin:0 0 .7em;line-height:1.5}' . $q . '.mxkap-zt{margin:0 0 12px}' . $q . '.mxkap-zt b{display:block;margin:0 0 2px}' . $q . '.mxkap-zt p{margin:0 0 3px;line-height:1.45}' . $q . '.mxkap-zt small{display:block;font-size:.82rem;line-height:1.4;opacity:.75}</style>';
	$vs = 'lt' === $art && $adm;
	return mxkt_kap_css() . $css . ( $vs ? mxkt_vs_css() : '' ) . '<div class="mxlt">' . $kopf . ( $vs ? mxkt_vs_sammel() : '' ) . $o . '</div>' . $js . mxkt_zuklappen_js() . mxkt_les_js() . ( $vs ? mxkt_vs_js() : '' );
}
// Knopf am Ende eines aufgeklappten Textes: klappt zu und springt zurück zur Überschrift (vor allem fürs Handy)
function mxkt_zuklappen_knopf() { return '<button type="button" class="mxkt-zuk">▲ Zuklappen</button>'; }
function mxkt_zuklappen_js() {
	return '<script>(function(){if(window.mxktZuk)return;window.mxktZuk=1;document.addEventListener("click",function(e){var b=e.target&&e.target.closest?e.target.closest(".mxkt-zuk"):null;if(!b)return;e.preventDefault();var d=b.closest("details");if(!d)return;d.open=false;var s=d.querySelector("summary")||d;var y=s.getBoundingClientRect().top+window.pageYOffset-90;window.scrollTo({top:y<0?0:y,behavior:"smooth"})})})();</script>';
}

// Notizen „Verbesserung vorschlagen“ (seit 1.948.0, nur für Admins): je Lektion, mit Teil, gesammelt oben auf der Seite Lehrtexte
function mxkt_vs_alle() { $v = get_option( 'mxkt_vorschlaege', array() ); return is_array( $v ) ? $v : array(); }
function mxkt_vs_offen( $k = '' ) { $o = array(); foreach ( mxkt_vs_alle() as $x ) { if ( empty( $x['done'] ) && ( '' === $k || $k === $x['k'] ) ) { $o[] = $x; } } return $o; }
function mxkt_vs_ort( $x ) {
	$items = mxkt_items(); $ti = (string) ( $items[ $x['k'] ]['titel'] ?? $x['k'] ); $t = (int) $x['t'];
	if ( $t < 0 ) { return $ti . ' · ganze Lektion'; }
	$tt = (string) ( mxkt_kap_lesen( $x['k'] )['teile'][ $t ]['titel'] ?? '' );
	return $ti . ' · ' . ( '' !== $tt ? $tt : 'Teil ' . ( $t + 1 ) );
}
function mxkt_vs_zeile( $x, $ort = true ) {
	return '<div class="mxvs-z" data-id="' . esc_attr( $x['id'] ) . '"><div>' . ( $ort ? '<small>' . esc_html( mxkt_vs_ort( $x ) ) . '</small>' : ( (int) $x['t'] >= 0 ? '<small>' . esc_html( (string) ( mxkt_kap_lesen( $x['k'] )['teile'][ (int) $x['t'] ]['titel'] ?? '' ) ) . '</small>' : '<small>Ganze Lektion</small>' ) ) . '<p>' . nl2br( esc_html( $x['text'] ) ) . '</p></div><button type="button" class="mxvs-ok" title="Als erledigt abhaken">✓</button></div>';
}
function mxkt_vs_text() {
	$items = mxkt_items(); $of = mxkt_vs_offen(); if ( ! $of ) { return ''; }
	$ord = array_flip( array_keys( $items ) ); usort( $of, function ( $a, $b ) use ( $ord ) { $x = ( $ord[ $a['k'] ] ?? 0 ) <=> ( $ord[ $b['k'] ] ?? 0 ); return $x ?: ( (int) $a['t'] <=> (int) $b['t'] ); } );
	$o = 'Notizen zum Klartraum-Kurs (' . count( $of ) . ', Stand ' . wp_date( 'j.n.Y' ) . ")\n";
	foreach ( $of as $i => $x ) { $o .= "\n" . ( $i + 1 ) . '. [' . $x['k'] . '] ' . mxkt_vs_ort( $x ) . "\n" . $x['text'] . "\n"; }
	return $o;
}
function mxkt_vs_sammel() {
	$of = mxkt_vs_offen();
	if ( ! $of ) { return '<div class="mxvs-top" id="mxvs-top"><b>✏️ Deine Notizen</b><p class="mxvs-leer">Noch keine offenen Notizen. Unter jedem Lehrtext kannst du aufschreiben, was geändert werden soll.</p></div>'; }
	$items = mxkt_items(); $ord = array_flip( array_keys( $items ) ); usort( $of, function ( $a, $b ) use ( $ord ) { $x = ( $ord[ $a['k'] ] ?? 0 ) <=> ( $ord[ $b['k'] ] ?? 0 ); return $x ?: ( (int) $a['t'] <=> (int) $b['t'] ); } );
	$z = ''; foreach ( $of as $x ) { $z .= mxkt_vs_zeile( $x ); }
	return '<div class="mxvs-top" id="mxvs-top"><b>✏️ Deine offenen Notizen (' . count( $of ) . ')</b><p class="mxvs-leer">Kopiere die Liste und füge sie im Chat ein. Danach wird alles im Kurs geändert, und du hakst die Notizen hier ab.</p><div class="mxvs-bt"><button type="button" class="mxvs-kop">📋 Alle kopieren</button><button type="button" class="mxvs-alle">✓ Alle abhaken</button></div><textarea class="mxvs-txt" readonly aria-hidden="true" tabindex="-1">' . esc_textarea( mxkt_vs_text() ) . '</textarea><details class="mxvs-liste"><summary>Alle Notizen ansehen</summary>' . $z . '</details></div>';
}
function mxkt_vs_feld( $k ) {
	$opt = '<option value="-1">Ganze Lektion</option>';
	foreach ( mxkt_kap_lesen( $k )['teile'] as $i => $t ) { $opt .= '<option value="' . (int) $i . '">' . esc_html( $t['titel'] ) . '</option>'; }
	$z = ''; foreach ( mxkt_vs_offen( $k ) as $x ) { $z .= mxkt_vs_zeile( $x, false ); }
	$n = count( mxkt_vs_offen( $k ) );
	return '<details class="mxvs-d" data-k="' . esc_attr( $k ) . '"><summary>✏️ Verbesserung vorschlagen' . ( $n ? ' <span class="mxvs-n">' . $n . '</span>' : '' ) . '</summary><div class="mxvs-f"><label>Welcher Teil?<select class="mxvs-t">' . $opt . '</select></label><textarea class="mxvs-in" rows="3" placeholder="Was soll geändert werden?"></textarea><button type="button" class="mxvs-sp">Notiz speichern</button><p class="mxvs-msg" aria-live="polite"></p><div class="mxvs-l">' . $z . '</div></div></details>';
}
add_action( 'wp_ajax_mxkt_vs', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_kap_admin_lesen() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$was = sanitize_key( $_POST['was'] ?? '' ); $v = mxkt_vs_alle(); $k = '';
	if ( 'neu' === $was ) {
		$k = sanitize_key( $_POST['k'] ?? '' ); $t = (int) ( $_POST['t'] ?? -1 ); $tx = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ), 0, 4000 );
		if ( ! mxkt_kap_ist( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); } if ( '' === $tx ) { wp_send_json_error( 'Schreib bitte, was geändert werden soll.' ); }
		$nt = count( mxkt_kap_lesen( $k )['teile'] ); if ( $t < -1 || $t >= $nt ) { $t = -1; }
		$v[] = array( 'id' => substr( md5( $k . $tx . microtime() ), 0, 10 ), 'k' => $k, 't' => $t, 'text' => $tx, 'ts' => time(), 'done' => 0 );
	} elseif ( 'ok' === $was ) {
		$id = sanitize_key( $_POST['id'] ?? '' ); foreach ( $v as $i => $x ) { if ( $x['id'] === $id ) { $v[ $i ]['done'] = time(); $k = $x['k']; } }
	} elseif ( 'alle' === $was ) {
		foreach ( $v as $i => $x ) { if ( empty( $x['done'] ) ) { $v[ $i ]['done'] = time(); } }
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	update_option( 'mxkt_vorschlaege', array_values( $v ), false );
	$l = array(); foreach ( mxkt_items() as $id => $it ) { if ( mxkt_kap_ist( $id ) ) { $z = ''; foreach ( mxkt_vs_offen( $id ) as $x ) { $z .= mxkt_vs_zeile( $x, false ); } $l[ $id ] = array( 'h' => $z, 'n' => count( mxkt_vs_offen( $id ) ) ); } }
	wp_send_json_success( array( 'top' => mxkt_vs_sammel(), 'l' => $l ) );
} );
function mxkt_vs_js() {
	return '<script>(function(){if(window.mxktVs)return;window.mxktVs=1;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxkt_chat' ) ) . ';'
		. 'function post(d,cb){var f=new FormData();f.append("action","mxkt_vs");f.append("_ajax_nonce",N);for(var x in d)f.append(x,d[x]);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){cb(null)})}'
		. 'function neu(r){if(!r||!r.success)return false;var t=document.getElementById("mxvs-top");if(t)t.outerHTML=r.data.top;document.querySelectorAll(".mxvs-d").forEach(function(d){var k=d.getAttribute("data-k"),x=r.data.l[k];if(!x)return;var l=d.querySelector(".mxvs-l");if(l)l.innerHTML=x.h;var s=d.querySelector("summary");if(s)s.innerHTML="✏️ Verbesserung vorschlagen"+(x.n?" <span class=\"mxvs-n\">"+x.n+"</span>":"")});return true}'
		. 'document.addEventListener("click",function(e){var b=e.target&&e.target.closest?e.target.closest(".mxvs-sp,.mxvs-ok,.mxvs-kop,.mxvs-alle"):null;if(!b)return;e.preventDefault();'
		. 'if(b.classList.contains("mxvs-sp")){var d=b.closest(".mxvs-d"),i=d.querySelector(".mxvs-in"),m=d.querySelector(".mxvs-msg");if(!i.value.trim()){m.textContent="Schreib bitte, was geändert werden soll.";return}b.disabled=true;m.textContent="Wird gespeichert …";post({was:"neu",k:d.getAttribute("data-k"),t:d.querySelector(".mxvs-t").value,text:i.value},function(r){b.disabled=false;if(neu(r)){i.value="";m.textContent="✓ Gespeichert. Die Notiz steht jetzt auch oben in der Liste."}else{m.textContent=r&&r.data?r.data:"Das hat nicht geklappt. Bitte noch einmal versuchen."}});return}'
		. 'if(b.classList.contains("mxvs-ok")){var z=b.closest(".mxvs-z");b.disabled=true;post({was:"ok",id:z.getAttribute("data-id")},function(r){if(!neu(r))b.disabled=false});return}'
		. 'if(b.classList.contains("mxvs-alle")){if(!confirm("Alle offenen Notizen als erledigt abhaken?"))return;post({was:"alle"},neu);return}'
		. 'if(b.classList.contains("mxvs-kop")){var t=document.querySelector("#mxvs-top .mxvs-txt"),v=t?t.value:"";function ok(){b.textContent="✓ Kopiert";setTimeout(function(){b.textContent="📋 Alle kopieren"},2500)}if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(v).then(ok,function(){alt()})}else{alt()}function alt(){t.removeAttribute("aria-hidden");t.style.position="fixed";t.style.left="0";t.style.top="0";t.style.opacity="0";t.focus();t.select();t.setSelectionRange(0,v.length);try{document.execCommand("copy");ok()}catch(x){b.textContent="Bitte Text markieren und kopieren"}t.style.position="";t.style.opacity=""}}'
		. '})})();</script>';
}
function mxkt_vs_css() {
	$q = 'html body .mxkt.mxkt.mxkt .mxlt ';
	return '<style>' . $q . '.mxvs-top{margin:0 0 14px;padding:12px 14px;border-radius:14px;background:#fff8e6;border:1px solid #e3c77a}' . $q . '.mxvs-top>b{display:block;font-size:1.02rem}' . $q . '.mxvs-leer{margin:4px 0 8px;font-size:.9rem}' . $q . '.mxvs-bt{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 6px}' . $q . '.mxvs-bt button,' . $q . '.mxvs-sp{flex:1 1 160px;padding:10px;border-radius:12px;border:1px solid #c4b8ec;background:#3b2a8a;color:#fff!important;-webkit-text-fill-color:#fff!important;font-weight:700;cursor:pointer}' . $q . '.mxvs-bt .mxvs-alle{background:#ece6f9;color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important}'
		. $q . '.mxvs-txt{position:absolute;left:-9999px;width:1px;height:1px}' . $q . '.mxvs-liste>summary{cursor:pointer;font-weight:700;font-size:.9rem;padding:4px 0}' . $q . '.mxvs-z{display:flex;gap:10px;align-items:flex-start;margin:6px 0;padding:8px 10px;border-radius:10px;background:#fff;border:1px solid #e6e0fa}' . $q . '.mxvs-z>div{flex:1}' . $q . '.mxvs-z small{display:block;font-size:.78rem;opacity:.75}' . $q . '.mxvs-z p{margin:2px 0 0;font-size:.92rem}' . $q . '.mxvs-ok{flex:0 0 auto;width:36px;height:36px;border-radius:50%;border:1px solid #9fd3b4;background:#e8f7ee;color:#1f7a4a!important;-webkit-text-fill-color:#1f7a4a!important;font-weight:800;cursor:pointer}'
		. $q . '.mxvs-d{margin:12px 0 0;border:1px solid #e3c77a;border-radius:12px;background:#fffaf0}' . $q . '.mxvs-d>summary{padding:10px;text-align:center;font-weight:700;font-size:.95rem;cursor:pointer;color:#6a4f10!important;-webkit-text-fill-color:#6a4f10!important}' . $q . '.mxvs-n{display:inline-block;min-width:20px;padding:0 6px;border-radius:10px;background:#d9b95f;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;font-size:.8rem}' . $q . '.mxvs-f{padding:4px 12px 10px}' . $q . '.mxvs-f label{display:block;font-size:.88rem;font-weight:700;margin:0 0 6px}' . $q . '.mxvs-f select,' . $q . '.mxvs-f textarea{display:block;width:100%;box-sizing:border-box;margin:4px 0 8px;padding:8px;border-radius:10px;border:1px solid #c4b8ec;background:#fff;font-size:1rem;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . '.mxvs-sp{width:100%}' . $q . '.mxvs-msg{margin:6px 0;font-size:.88rem}</style>';
}
// Gelesen-Zählung für die Statistik (seit 1.949.0): Lehrtext oder Zusammenfassung aufgeklappt, je Lektion höchstens einmal pro Stunde
function mxkt_les_merken( $w, $k ) {
	$uid = get_current_user_id(); if ( ! $uid || ! in_array( $w, array( 'lt', 'zus' ), true ) ) { return; }
	$l = get_user_meta( $uid, 'mxkl_les', true ); $l = is_array( $l ) ? $l : array();
	foreach ( array_reverse( $l ) as $e ) { if ( ( $e['w'] ?? '' ) === $w && ( $e['k'] ?? '' ) === $k && (int) ( $e['ts'] ?? 0 ) > time() - HOUR_IN_SECONDS ) { return; } }
	$l[] = array( 'w' => $w, 'k' => $k, 'ts' => time() ); update_user_meta( $uid, 'mxkl_les', array_slice( $l, -300 ) );
}
add_action( 'wp_ajax_mxkt_les', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error(); }
	$k = sanitize_key( $_POST['k'] ?? '' ); if ( mxkt_kap_ist( $k ) && mxkt_kap_zus_frei( $k ) ) { mxkt_les_merken( 'zus', $k ); } wp_send_json_success();
} );
function mxkt_les_js() {
	return '<script>(function(){if(window.mxktLes)return;window.mxktLes=1;document.addEventListener("toggle",function(e){var d=e.target;if(!d||!d.open||!d.classList)return;var k="";if(d.classList.contains("mxkt-zusd")){var p=d.closest(".mxkt-nll");var b=p?p.querySelector(".mxkt-nlb,.mxvs-d"):null;k=b?b.getAttribute("data-k"):""}else if(d.classList.contains("mxkt-nll")&&d.getAttribute("data-zus")){k=d.getAttribute("data-zus")}if(!k||d.getAttribute("data-gez"))return;d.setAttribute("data-gez","1");var f=new FormData();f.append("action","mxkt_les");f.append("_ajax_nonce",' . wp_json_encode( wp_create_nonce( 'mxkt_chat' ) ) . ');f.append("k",k);fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"})},true)})();</script>';
}
