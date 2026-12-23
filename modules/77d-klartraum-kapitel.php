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
	return 'Etwa ' . $lo . ' bis ' . $hi . ' Minuten.';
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
function mxkt_kap_einstieg( $ti, $letzt = false ) {
	$v = array( 'Wir beginnen mit dem ersten Teil dieser Lektion.', 'Gehen wir nun zum zweiten Teil.', 'Weiter geht es mit dem dritten Teil.', 'Nun folgt der vierte Teil.', 'Weiter geht es mit dem nächsten Teil.' );
	if ( $letzt && $ti > 0 ) { return 'Und nun der letzte Teil dieser Lektion.'; }
	return $v[ min( max( 0, (int) $ti ), count( $v ) - 1 ) ];
}
function mxkt_kap_vortrag( $id, $ti, $ai ) {
	$d = mxkt_kap_lesen( $id ); $ab = $d['teile'][ $ti ]['abschnitte'][ $ai ] ?? null; if ( ! $ab ) { return array( '', false ); }
	$li = function_exists( 'mxkt_kap_lese_idx' ) ? mxkt_kap_lese_idx( $id ) : array_keys( $d['teile'] ); $pos = array_search( (int) $ti, $li, true ); $pos = false === $pos ? (int) $ti : $pos;
	return array( ( 0 === (int) $ai ? mxkt_kap_einstieg( $pos, $pos === count( $li ) - 1 ) . "\n\n" : '' ) . $ab['text'], false );
}

// Freie Antwort in der Fragenrunde
function mxkt_kap_antwort( $id, $ti, $q ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$d = mxkt_kap_lesen( $id ); $ganz = $ti < 0; // -1 = Frage zur ganzen Lektion („Luna fragen“)
	if ( $ganz ) { $teil = array( 'titel' => '', 'abschnitte' => array() ); foreach ( $d['teile'] as $x ) { foreach ( $x['abschnitte'] as $a ) { $teil['abschnitte'][] = $a; } } if ( ! $teil['abschnitte'] ) { $teil = null; } } else { $teil = $d['teile'][ $ti ] ?? null; }
	if ( ! $teil ) { return array( false, 'Teil nicht gefunden.' ); }
	$ctx = ''; foreach ( $teil['abschnitte'] as $a ) { $ctx .= $a['h'] . ":\n" . $a['text'] . "\n\n"; }
	$lt3 = mxkt_system_teile( $id, true );
	$msgs0 = array(); foreach ( array_slice( array_filter( mxkt_kap_qa( $id ), function ( $x ) use ( $ti ) { return $ti < 0 || (int) $x['t'] === (int) $ti; } ), -4 ) as $x ) { $msgs0[] = array( 'role' => 'user', 'content' => $x['q'] ); }
	if ( function_exists( 'mxw_frage_persoenlich' ) && ! mxw_frage_persoenlich( $q, $msgs0 ) ) { $lt3[1] = ''; } // allgemeine Frage zum Lehrstoff: ohne das große Datenpaket der Person (seit 1.936.0)
	$extra = "\n\nFRAGENRUNDE: " . ( $ganz ? 'Sie ist gerade in der Lektion „' . $d['titel'] . '“ und stellt eine Frage dazu. Vielleicht hat sie noch nicht alles gelesen.' : 'Sie hat gerade im Teil „' . $teil['titel'] . '“ der Lektion „' . $d['titel'] . '“ den folgenden Lehrtext gehört. Du hast sie danach gefragt: „' . mxkt_kap_nachfrage( $id, $ti ) . '“ Jetzt stellt sie dir eine Frage oder antwortet dir darauf. Antwortet sie dir, geh kurz und persönlich auf ihre Antwort ein.' ) . " Hier ist der Text:\n\n" . $ctx
		. "Antworte jetzt frei, persönlich und ruhig, in höchstens 5 Sätzen. Widersprich dem Lehrtext nicht und ändere seine Aussagen nicht. Erzählst du ein Erlebnis von uns, nenne keinen Namen, sondern sag „einer von uns“. Sprich aus der Erfahrung heraus, ruhig und zuversichtlich. Erwähne keine Beweise, Belege, Hypothesen oder Zweifel an der Lehre und sprich nie von „der Matrixxer-Lehre“ oder „unserer Lehre“. Schreibe nie „Teilnehmer beschreiben“, „viele berichten“, „Menschen berichten“ oder Ähnliches, der Kurs spricht aus Sicht von Nicki & Jonathan („aus unserer Erfahrung“). Erfinde keine Studien, Zahlen oder Namen. Keine Befehle in doppelten eckigen Klammern. Ende ohne Gegenfrage.";
	$lt3[2] = ( '' !== trim( $lt3[1] ) ? "\n\n" : '' ) . $lt3[2] . $extra;
	$msgs = array(); foreach ( array_slice( array_filter( mxkt_kap_qa( $id ), function ( $x ) use ( $ti ) { return $ti < 0 || (int) $x['t'] === (int) $ti; } ), -4 ) as $x ) { $msgs[] = array( 'role' => 'user', 'content' => $x['q'] ); $msgs[] = array( 'role' => 'assistant', 'content' => $x['a'] ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$r = mxw_claude( array( $lt3, '' ), $msgs, 1600, 'klartraum' );
	if ( ! is_array( $r ) || empty( $r[0] ) ) { return array( false, is_array( $r ) ? (string) ( $r[1] ?? 'Das hat leider nicht geklappt.' ) : 'Das hat leider nicht geklappt.' ); }
	return array( true, trim( preg_replace( '/\[\[[^\]]*\]\]/u', '', (string) $r[1] ) ) );
}

// Ein Absatz als HTML (seit 1.979.0): Zeilen mit „- “ oder „1. “ werden eine Liste, **Wort** wird fett
function mxkt_txt_fett( $t ) { return (string) preg_replace( '/\*\*(.+?)\*\*/us', '<b>$1</b>', esc_html( $t ) ); }
function mxkt_txt_absatz( $p ) {
	$p = trim( (string) $p ); if ( '' === $p ) { return ''; }
	if ( ! preg_match( '/^(- |\d+\. )/mu', $p ) ) { return '<p>' . mxkt_txt_fett( $p ) . '</p>'; }
	$o = ''; $li = ''; $lt = '';
	$zu = function () use ( &$o, &$li, &$lt ) { if ( '' !== $li ) { $o .= '<' . $lt . ' style="margin:0 0 .7em;padding-left:22px;list-style:' . ( 'ol' === $lt ? 'decimal' : 'disc' ) . '">' . $li . '</' . $lt . '>'; $li = ''; } };
	foreach ( explode( "\n", $p ) as $z ) { $z = trim( $z ); if ( '' === $z ) { continue; }
		if ( preg_match( '/^(- |\d+\. )(.+)$/u', $z, $m ) ) { $n = '- ' === $m[1] ? 'ul' : 'ol'; if ( $n !== $lt ) { $zu(); $lt = $n; } $li .= '<li' . ( 'ol' === $n ? ' value="' . (int) $m[1] . '"' : '' ) . ' style="margin:0 0 4px">' . mxkt_txt_fett( $m[2] ) . '</li>'; continue; }
		$zu(); $o .= '<p>' . mxkt_txt_fett( $z ) . '</p>'; }
	$zu(); return $o;
}
function mxkt_kap_para( $t ) { $o = ''; foreach ( preg_split( '/\n{2,}/', (string) $t ) as $p ) { $o .= mxkt_txt_absatz( $p ); } return $o; }
function mxkt_kap_blase_a( $t, $h = '' ) {
	return ( '' !== $h ? '<div class="mxtf-step">' . esc_html( $h ) . '</div>' : '' ) . '<div class="mxtf-row a"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div class="mxtf-m a mxkap-m">' . mxkt_kap_para( $t ) . '</div></div>';
}
function mxkt_kap_kopfzeile( $id, $st ) {
	$d = mxkt_kap_lesen( $id ); $li = mxkt_kap_lese_idx( $id ); $m = count( $li ); $pos = array_search( (int) $st['t'], $li, true );
	if ( false === $pos ) { return $m ? 'Alle ' . $m . ' Teile gelesen' : ''; }
	return 'Teil ' . ( $pos + 1 ) . ' von ' . $m . ' · ' . mxkt_kap_teilname( $d['teile'][ $st['t'] ]['titel'] );
}
// Der zuletzt gelesene Teil (null = noch keiner), und was Luna danach fragt (feste Texte, kosten nichts)
function mxkt_kap_vor( $id, $st ) { $v = null; foreach ( mxkt_kap_lese_idx( $id ) as $i ) { if ( $i < (int) $st['t'] ) { $v = $i; } } return $v; }
function mxkt_kap_nachfrage( $id, $ti ) {
	$q = trim( (string) ( mxkt_kap_lesen( $id )['teile'][ $ti ]['frage'] ?? '' ) );
	return '' !== $q ? $q : 'Hast du Fragen zu diesem Teil?';
}
// Abschluss des Vortrags: Luna fasst die Lektion mit dem festen Text zusammen und fragt nach
function mxkt_kap_schluss_html( $id ) {
	return mxkt_kap_blase_a( "Das war der letzte Teil. Ich fasse dir das Wichtigste noch einmal zusammen.\n\n" . mxkt_unt_zus_text( $id ), 'Das Wichtigste dieser Lektion' )
		. mxkt_bubble( 'a', 'Hast du noch Fragen zu dieser Lektion? Schreib sie mir einfach. Wenn alles klar ist, geht es unten weiter.' );
}
// Bedienung unter dem Vortrag (seit 1.951.0 ohne Fragenrunden, die Fragen stellt Luna im Unterricht)
function mxkt_kap_ui( $id, $st, $begonnen ) {
	$d = mxkt_kap_lesen( $id ); $n = count( $d['teile'] );
	if ( mxkt_kap_fertig( $id ) ) { return ''; }
	$ende = $st['t'] >= $n; $vor = mxkt_kap_vor( $id, $st );
	$lab = $ende ? ( mxkt_ue_der_lektion( $id ) ? '✔ Gelesen, weiter zu deinen Übungen' : '✔ Lektion abschließen' ) : ( ! $begonnen ? 'Los geht’s' : ( 0 === $st['a'] ? 'Nächsten Teil beginnen' : 'Weiter' ) );
	$weiter = '<button type="button" class="mxk-btn" data-op="weiter">' . esc_html( $lab ) . '</button>';
	if ( ! $begonnen || null === $vor || $st['a'] > 0 ) { return '<div class="mxkap-ui"><div class="mxkap-bt">' . $weiter . '</div></div>'; }
	// seit 1.980.0: nach jedem Teil und am Ende der Lektion fragt Luna nach, hier schreibt man ihr
	return '<div class="mxkap-ui"><textarea id="mxkap-q" maxlength="2000" aria-label="Schreib ' . esc_attr( mxkt_name() ) . '" placeholder="Schreib ' . esc_attr( mxkt_name() ) . ' deine Frage oder Antwort …"></textarea><div class="mxkap-bt"><button type="button" class="mxk-btn mxk-btn2" data-op="frage" data-t="' . ( $ende ? -1 : (int) $vor ) . '" style="background:transparent!important;border:1px solid #d9b95f!important;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important">An ' . esc_html( mxkt_name() ) . ' senden</button>' . $weiter . '</div></div>';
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
function mxkt_kap_zus_frei( $id ) { return mxkt_kap_admin_lesen() || mxkt_kap_gesehen( $id ); }
function mxkt_kap_zus_inhalt( $id ) {
	$fz = function_exists( 'mxkt_unt_fest' ) ? mxkt_unt_fest( $id )['zus'] : ''; $o = '';
	foreach ( mxkt_kap_kern( $id ) as $x ) {
		if ( '' === $x['kern'] && ! $x['themen'] ) { continue; }
		$o .= '<div class="mxkap-zt"><b>' . esc_html( $x['titel'] ) . '</b>' . ( '' !== $x['kern'] ? '<p>' . esc_html( $x['kern'] ) . '</p>' : '' ) . ( $x['themen'] ? '<small>Themen: ' . esc_html( implode( ' · ', $x['themen'] ) ) . '</small>' : '' ) . '</div>';
	}
	if ( '' !== $fz ) { return '<div class="mxkap-zt mxkap-zfest">' . mxkt_kap_para( $fz ) . '</div>' . ( '' !== $o ? '<details class="mxkap-ztd"><summary>Die Teile im Überblick</summary>' . $o . '</details>' : '' ); }
	return $o;
}
function mxkt_kap_zus_panel( $id, $offen = false ) {
	if ( ! mxkt_kap_zus_frei( $id ) ) { return ''; } $o = mxkt_kap_zus_inhalt( $id ); if ( '' === $o ) { return ''; }
	return '<details class="mxk-card mxkap-d mxkap-zus"' . ( $offen ? ' open' : '' ) . '><summary>📝 Das Wichtigste der Lektion</summary>' . $o . '</details>';
}
// Der Lehrtext, so weit er vorgetragen wurde (Admins: ganz, mit den Fragen der Fragenrunden)
function mxkt_kap_lehrtext( $id, $st ) {
	$adm = mxkt_kap_admin_lesen(); $d = mxkt_kap_lesen( $id ); $fertig = $adm || mxkt_kap_fertig( $id ); $o = '';
	$st = function_exists( 'mxkt_kap_norm' ) ? mxkt_kap_norm( $id, $st ) : $st;
	foreach ( $d['teile'] as $ti => $t ) {
		if ( function_exists( 'mxkt_kap_uebteil' ) && mxkt_kap_uebteil( $t['titel'] ) ) { continue; } // Übungsanleitungen stehen unter „Übungen“
		$bis = $fertig || $ti < $st['t'] ? count( $t['abschnitte'] ) : ( $ti === $st['t'] ? $st['a'] : 0 );
		if ( $bis <= 0 ) { continue; }
		$o .= '<h4>' . esc_html( $t['titel'] ) . '</h4>';
		for ( $i = 0; $i < $bis; $i++ ) { $ah = (string) $t['abschnitte'][ $i ]['h']; $o .= ( $ah !== $t['titel'] ? '<h5>' . esc_html( $ah ) . '</h5>' : '' ) . mxkt_kap_para( $t['abschnitte'][ $i ]['text'] ); }
	}
	return $o;
}
// Für den Reiter „Nachlesen“: Lehrtext und eigene Fragen einer Kapitel-Lektion (dort steht im Gespräch selbst nur Beginn und Ende)
function mxkt_kap_nachlesen_inhalt( $id ) {
	$o = mxkt_kap_lehrtext( $id, mxkt_kap_stand( $id ) ); $d = mxkt_kap_lesen( $id ); $q = '';
	foreach ( mxkt_kap_qa( $id ) as $x ) { $q .= '<div class="mxkap-qa"><small>' . esc_html( $d['teile'][ (int) $x['t'] ]['titel'] ?? '' ) . '</small><p><b>Du:</b> ' . esc_html( $x['q'] ) . '</p><p><b>' . esc_html( mxkt_name() ) . ':</b> ' . esc_html( $x['a'] ) . '</p></div>'; }
	$z = mxkt_kap_zus_frei( $id ) ? mxkt_kap_zus_inhalt( $id ) : '';
	if ( '' === $o && '' === $q && '' === $z ) { return ''; }
	$lt = '' === $o ? '' : '<details class="mxkap-ltd"><summary>📖 Ganzer Lehrtext</summary><div class="mxkap-lt">' . $o . '</div></details>'; // seit 1.950.3 immer zugeklappt
	return '<div class="mxkap-nl">' . ( '' !== $z ? '<div class="mxkap-zus mxkap-zin"><h4>📝 Das Wichtigste</h4>' . $z . '</div>' : '' ) . $lt . ( '' !== $q ? '<h4 class="mxkap-nlq">💬 Deine Fragen und Antworten</h4>' . $q : '' ) . '</div>';
}
function mxkt_kap_nachlesen( $id, $st, $offen = false ) {
	$adm = mxkt_kap_admin_lesen();
	if ( ! $adm && ! mxkt_kap_gesehen( $id ) ) { return ''; } // Lehrtext nachlesen erst, wenn die Lektion einmal durchgegangen wurde
	$o = mxkt_kap_lehrtext( $id, $st );
	return '' === $o ? '' : '<details class="mxk-card mxkap-d"><summary>' . ( $offen ? '📖 Lehrtext dieser Lektion' : '📖 Lehrtext nachlesen' ) . ( $adm ? ' <small class="mxkap-adm">Admin · ganzer Text</small>' : '' ) . '</summary><div class="mxkap-lt">' . $o . '</div></details>';
}
function mxkt_kap_fragen_panel( $id ) {
	$qa = mxkt_kap_qa( $id ); if ( ! $qa ) { return ''; } $d = mxkt_kap_lesen( $id ); $o = '';
	foreach ( $qa as $x ) { $o .= '<div class="mxkap-qa"><small>' . esc_html( $d['teile'][ (int) $x['t'] ]['titel'] ?? '' ) . '</small><p><b>Du:</b> ' . esc_html( $x['q'] ) . '</p><p><b>' . esc_html( mxkt_name() ) . ':</b> ' . esc_html( $x['a'] ) . '</p></div>'; }
	return '<details class="mxk-card mxkap-d"><summary>💬 Meine Fragen und Antworten</summary>' . $o . '</details>';
}
function mxkt_kap_css() {
	return '<style>.mxkap-m p{margin:0 0 .7em}.mxkap-m p:last-child{margin:0}.mxkap-ui{margin-top:12px}.mxkap-ui textarea{width:100%;box-sizing:border-box;min-height:70px;margin:0 0 8px}.mxkap-bt{display:flex;gap:8px;flex-wrap:wrap}.mxkap-bt .mxk-btn{flex:1 1 200px;text-align:center}.mxkap-pr{margin:0 0 6px;font-size:.85rem;opacity:.8}.mxkap-d summary{cursor:pointer;font-weight:700}.mxkap-lt h4{margin:14px 0 4px}.mxkap-lt h5{margin:10px 0 2px;font-size:.95rem}.mxkap-lt p,.mxkap-qa p{margin:0 0 .6em}.mxkap-qa{padding:8px 0;border-top:1px solid rgba(128,128,128,.3)}.mxkap-qa small{opacity:.7}.mxkap-adm{font-weight:400;font-size:.8rem;opacity:.75;margin-left:6px}.mxkap-afr{font-style:italic;opacity:.85}.mxkap-nl,.mxkap-nl *{color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}.mxkap-nl{font-size:.95rem;line-height:1.5}.mxkap-nl h4{font-size:1.05rem}.mxkap-nlq{margin:16px 0 6px}.mxkap-zt{margin:0 0 12px}.mxkap-zt b{display:block;margin:0 0 2px}.mxkap-zt p{margin:0 0 3px}.mxkap-zt small{display:block;opacity:.75;font-size:.82rem;line-height:1.4}.mxkap-zus summary~.mxkap-zt:first-of-type{margin-top:10px}.mxkap-zin{margin:4px 0 10px;padding:12px 14px;border-radius:14px;background:#f6f2ff;border:1px solid #d9d0f5}.mxkap-zin h4{margin:0 0 8px}.mxkap-ltd{margin:6px 0 4px}.mxkap-ltd>summary{cursor:pointer;font-weight:700;padding:6px 0}.mxkt-nlk{margin:14px 0 4px;font-weight:800;font-size:.95rem}</style>';
}
// ===== Lektionsseite mit drei Kacheln (Training steht oben im Menü, seit 1.984.0) und Unterricht mit Luna (seit 1.951.0) =====
// Teile mit Übungsanleitungen gehören nicht mehr zum Vorlesen, sie stehen unter „Übungen“ (nichts gelöscht)
function mxkt_kap_uebteil( $titel ) { return (bool) preg_match( '/^Teil \d+:\s*(?:(?:Die|Vier)\s+)?Übung(?:en)?\b/u', (string) $titel ); }
function mxkt_kap_lese_idx( $id ) { $o = array(); foreach ( mxkt_kap_lesen( $id )['teile'] as $i => $t ) { if ( ! mxkt_kap_uebteil( $t['titel'] ) ) { $o[] = $i; } } return $o; }
function mxkt_kap_norm( $id, $st ) {
	$d = mxkt_kap_lesen( $id ); $n = count( $d['teile'] );
	if ( ! empty( $st['fr'] ) ) { $st['fr'] = 0; $st['a'] = 0; $st['t']++; } // alte Fragenrunde: Teil gilt als gelesen
	while ( $st['t'] < $n && mxkt_kap_uebteil( $d['teile'][ $st['t'] ]['titel'] ) ) { $st['t']++; $st['a'] = 0; }
	return $st;
}
function mxkt_kap_teilname( $titel ) { return (string) preg_replace( '/^Teil \d+:\s*/u', '', (string) $titel ); }
function mxkt_kap_uebteile( $k ) {
	$o = array();
	foreach ( mxkt_kap_lesen( $k )['teile'] as $i => $t ) {
		if ( ! mxkt_kap_uebteil( $t['titel'] ) ) { continue; } $h = '';
		foreach ( $t['abschnitte'] as $a ) { $h .= ( $a['h'] !== $t['titel'] ? '<h5>' . esc_html( $a['h'] ) . '</h5>' : '' ) . mxkt_kap_para( $a['text'] ); }
		$o[ $i ] = array( 'titel' => mxkt_kap_teilname( $t['titel'] ), 'html' => $h );
	}
	return $o;
}
function mxkt_unt_teil_zu( $uid, $teile ) {
	$it = mxkt_items()[ $uid ] ?? null; if ( ! $it ) { return null; } $ti = mb_strtolower( $it['titel'] );
	foreach ( $teile as $i => $t ) {
		if ( ! preg_match( '/^(?:Die\s+)?Übung\s+(.+)$/u', $t['titel'], $m ) ) { continue; } $nm = mb_strtolower( trim( $m[1] ) );
		if ( '' !== $nm && ( false !== mb_strpos( $ti, $nm ) || false !== mb_strpos( $nm, $ti ) ) ) { return $i; }
	}
	return null;
}

// Feste Texte für den Unterricht: data/klartraum-unterricht/<lektion>.txt (Zusammenfassung und Übungen mit Einordnung)
function mxkt_unt_fest( $id ) {
	static $c = array(); if ( isset( $c[ $id ] ) ) { return $c[ $id ]; }
	$o = array( 'zus' => '', 'ue' => array() );
	$f = ( defined( 'MXC_DIR' ) ? rtrim( MXC_DIR, '/' ) : dirname( __DIR__ ) ) . '/data/klartraum-unterricht/' . $id . '.txt';
	if ( preg_match( '/^l\d+_\d+$/', (string) $id ) && is_readable( $f ) ) {
		$roh = str_replace( array( "\r\n", "\r" ), "\n", (string) file_get_contents( $f ) );
		foreach ( preg_split( '/^# /m', $roh ) as $blk ) {
			$blk = trim( $blk ); if ( '' === $blk ) { continue; }
			$p = explode( "\n", $blk, 2 ); $kopf = trim( $p[0] ); $text = trim( $p[1] ?? '' );
			if ( 'Zusammenfassung' === $kopf ) { $o['zus'] = $text; }
			elseif ( preg_match( '/^Übung\s+([a-z0-9]+)\s*\|\s*(immer|testen|auswahl)\s*$/u', $kopf, $m ) ) { $kz = ''; if ( preg_match( '/^Kurz:\s*(.+)$/mu', $text, $km ) ) { $kz = trim( $km[1] ); $text = trim( (string) preg_replace( '/^Kurz:.*$\n?/mu', '', $text, 1 ) ); } $o['ue'][ $m[1] ] = array( 'art' => $m[2], 'text' => $text, 'kurz' => $kz ); }
		}
	}
	return $c[ $id ] = $o;
}
function mxkt_unt_arten() { return array( 'immer' => 'Immer', 'testen' => 'Zum Testen', 'auswahl' => 'Auswahl' ); }
function mxkt_unt_art( $k, $uid ) { $f = mxkt_unt_fest( $k ); return (string) ( $f['ue'][ $uid ]['art'] ?? '' ); }
function mxkt_unt_uetext( $k, $uid ) { $f = mxkt_unt_fest( $k ); $t = (string) ( $f['ue'][ $uid ]['text'] ?? '' ); return '' !== $t ? $t : (string) ( mxkt_items()[ $uid ]['text'] ?? '' ); }
// seit 1.953.1: feste Übungstexte in voller Länge, mit ### als Zwischenüberschrift
function mxkt_unt_ue_para( $t ) {
	$o = ''; foreach ( preg_split( '/\n{2,}/', (string) $t ) as $p ) { $p = trim( $p ); if ( '' === $p ) { continue; }
		$o .= preg_match( '/^###\s+(.+)$/u', $p, $m ) ? '<h5>' . esc_html( trim( $m[1] ) ) . '</h5>' : mxkt_txt_absatz( $p ); }
	return $o;
}
function mxkt_unt_ue_voll( $k, $uid ) { return false !== strpos( (string) ( mxkt_unt_fest( $k )['ue'][ $uid ]['text'] ?? '' ), '### ' ); }
function mxkt_unt_ue_flach( $t ) { return trim( (string) preg_replace( '/^###\s+.*$\n?/mu', '', (string) $t ) ); }
function mxkt_unt_zus_text( $k ) {
	$f = mxkt_unt_fest( $k ); if ( '' !== $f['zus'] ) { return $f['zus']; }
	$p = array(); foreach ( mxkt_kap_kern( $k ) as $x ) { if ( '' !== $x['kern'] ) { $p[] = $x['kern']; } } return implode( "\n\n", $p );
}
// Stand des Unterrichts je Lektion
function mxkt_unt_alle() { $s = get_user_meta( get_current_user_id(), 'mxkl_unt', true ); return is_array( $s ) ? $s : array(); }
function mxkt_unt( $k ) { $s = mxkt_unt_alle(); $x = isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : array(); return $x + array( 'm' => array(), 'empf' => array(), 'start' => 0, 'ende' => 0, 'aus' => 0 ); }
function mxkt_unt_save( $k, $x ) { $s = mxkt_unt_alle(); $x['m'] = array_slice( (array) $x['m'], -30 ); if ( isset( $x['f'] ) ) { $x['f'] = array_slice( (array) $x['f'], -200 ); } $s[ $k ] = $x; update_user_meta( get_current_user_id(), 'mxkl_unt', $s ); }
function mxkt_unt_empf( $k ) { return array_values( (array) mxkt_unt( $k )['empf'] ); }

// Art des Unterrichts (seit 1.952.0): start = Einführungsgespräch in der ersten Lektion, wahl = Übungen zum Testen oder zur Auswahl,
// immer = alle Übungen gehören fest dazu (keine Auswahl ankündigen), ohne = keine eigenen Übungen
function mxkt_unt_modus( $k ) {
	if ( 'l1_1' === $k ) { return 'start'; }
	$items = mxkt_items(); $ids = array_filter( mxkt_ue_der_lektion( $k ), function ( $u ) use ( $items ) { return isset( $items[ $u ] ); } ); if ( ! $ids ) { return 'ohne'; }
	foreach ( $ids as $u ) { if ( 'immer' !== mxkt_unt_art( $k, $u ) ) { return 'wahl'; } } return 'immer';
}
function mxkt_unt_grenzen( $k ) { return 'start' === mxkt_unt_modus( $k ) ? array( 8, 18 ) : array( 3, 8 ); } // seit 1.953.3 mehr Raum für Ängste und Sorgen // ab wann Luna abschließt, wann spätestens Schluss ist
function mxkt_startbild() { $u = mxkt_unt( 'l1_1' ); return trim( (string) ( $u['bild'] ?? '' ) ); }
function mxkt_startbild_html() { $b = mxkt_startbild(); return '' === $b ? '' : '<div class="mxu-bild"><b>🌱 Mein Startbild</b>' . mxkt_kap_para( $b ) . '</div>'; }
// Zum Nachlesen: jede Übung der Lektion mit Tageszeit, Einordnung und ganzer Anleitung (die Kachel „Übungen“ zeigt seit 1.985.0 mxkt_ue_wahl_html)
function mxkt_unt_ue_html( $k ) {
	$items = mxkt_items(); $ids = mxkt_ue_der_lektion( $k ); $empf = mxkt_unt_empf( $k ); $ar = mxkt_unt_arten(); $b = mxkt_ue_bereiche(); $p = mxkt_prog();
	$teile = mxkt_kap_uebteile( $k ); $benutzt = array(); $o = '';
	foreach ( $ids as $uid ) {
		if ( ! isset( $items[ $uid ] ) ) { continue; } $x = $items[ $uid ]; $z = mxkt_zeit( $uid, $x ); $art = mxkt_unt_art( $k, $uid );
		$ti = mxkt_unt_teil_zu( $uid, $teile ); $mehr = '';
		if ( null !== $ti && mxkt_unt_ue_voll( $k, $uid ) ) { $benutzt[ $ti ] = true; }
		elseif ( null !== $ti ) { $benutzt[ $ti ] = true; $mehr = '<details class="mxu-mehr"><summary>📖 Mehr dazu aus der Lektion</summary><div class="mxkap-lt">' . $teile[ $ti ]['html'] . '</div></details>'; }
		$o .= '<details class="mxu-ue" id="mxue-' . esc_attr( $uid ) . '"' . ( mxkt_ue_offen( $k ) === $uid ? ' open' : '' ) . '><summary><span class="mxu-tz" title="' . esc_attr( $b[ $z ][1] ?? '' ) . '">' . ( $b[ $z ][0] ?? '•' ) . '</span><span class="mxu-un">' . ( isset( $p['done'][ $uid ] ) ? '✅ ' : '' ) . ( in_array( $uid, $empf, true ) ? '⭐ ' : '' ) . esc_html( mxkt_ue_name( $uid ) ) . '</span>'
			. ( '' !== $art ? '<span class="mxu-ar mxu-ar-' . $art . '">' . esc_html( $ar[ $art ] ) . '</span>' : '' ) . '<span class="mxu-du">' . esc_html( mxkt_ue_dauer( $x, true ) ) . '</span></summary>'
			. '<div class="mxu-ub"><p class="mxu-wann">' . esc_html( ( $b[ $z ][1] ?? '' ) . ' · ' . mxkt_ue_dauer( $x ) ) . '</p>' . mxkt_unt_ue_para( mxkt_unt_uetext( $k, $uid ) ) . $mehr . '</div></details>';
	}
	$voll = true; foreach ( $ids as $uid ) { if ( isset( $items[ $uid ] ) && ! mxkt_unt_ue_voll( $k, $uid ) ) { $voll = false; } }
	$rest = ''; if ( ! $voll ) foreach ( $teile as $i => $t ) { if ( empty( $benutzt[ $i ] ) ) { $rest .= '<h4>' . esc_html( $t['titel'] ) . '</h4>' . $t['html']; } }
	if ( '' !== $rest ) { $o .= '<details class="mxu-mehr"><summary>📖 Anleitungen aus der Lektion</summary><div class="mxkap-lt">' . $rest . '</div></details>'; }
	// seit 1.954.0: Zusatzübungen, die Luna im Unterricht dieser Lektion festgehalten hat
	$zs = mxkt_sonder_ids( $k );
	if ( $zs ) { $o .= '<p class="mxu-g"><b>💡 Deine Zusatzübungen mit ' . esc_html( mxkt_name() ) . '</b></p>';
		foreach ( $zs as $uid ) { $x = $items[ $uid ]; $z = mxkt_zeit( $uid, $x );
			$o .= '<details class="mxu-ue" id="mxue-' . esc_attr( $uid ) . '"' . ( mxkt_ue_offen( $k ) === $uid ? ' open' : '' ) . '><summary><span class="mxu-tz">' . ( $b[ $z ][0] ?? '•' ) . '</span><span class="mxu-un">' . ( isset( $p['done'][ $uid ] ) ? '✅ ' : '' ) . esc_html( $x['titel'] ) . '</span><span class="mxu-du">' . esc_html( mxkt_ue_dauer( $x, true ) ) . '</span></summary>'
				. '<div class="mxu-ub"><p class="mxu-wann">' . esc_html( ( $b[ $z ][1] ?? '' ) . ' · ' . mxkt_ue_dauer( $x ) ) . '</p>' . mxkt_kap_para( $x['text'] ) . ( ! empty( $x['grund'] ) ? '<p class="mxu-wann">Warum: ' . esc_html( $x['grund'] ) . '</p>' : '' ) . '</div></details>'; }
	}
	return $o;
}
// Schritt 2 im Unterricht: jede Übung ausführlich erklärt (feste Texte, seit 1.952.0)
function mxkt_unt_ue_lang( $k ) {
	$items = mxkt_items(); $ids = array_values( array_filter( mxkt_ue_der_lektion( $k ), function ( $u ) use ( $items ) { return isset( $items[ $u ] ); } ) ); $b = mxkt_ue_bereiche(); $ar = mxkt_unt_arten(); $empf = mxkt_unt_empf( $k );
	$o = mxkt_unt_blase_html( mxkt_unt_ue_kurz( $k ), '2 · Deine Übungen' );
	foreach ( $ids as $uid ) { $x = $items[ $uid ]; $z = mxkt_zeit( $uid, $x ); $art = mxkt_unt_art( $k, $uid );
		$o .= mxkt_unt_blase_html( '<p class="mxu-uh"><b>' . ( in_array( $uid, $empf, true ) ? '⭐ ' : '' ) . esc_html( mxkt_ue_name( $uid ) ) . '</b><small>' . ( $b[ $z ][0] ?? '' ) . ' ' . esc_html( ( $b[ $z ][1] ?? '' ) . ' · ' . mxkt_ue_dauer( $x ) . ( '' !== $art ? ' · ' . $ar[ $art ] : '' ) ) . '</small></p>' . mxkt_unt_ue_para( mxkt_unt_uetext( $k, $uid ) ) ); }
	return $o;
}
// Kurzliste der Übungen, nach Tageszeit
function mxkt_unt_ue_kurz( $k ) {
	$items = mxkt_items(); $ids = array_values( array_filter( mxkt_ue_der_lektion( $k ), function ( $u ) use ( $items ) { return isset( $items[ $u ] ); } ) ); $b = mxkt_ue_bereiche(); $ar = mxkt_unt_arten(); $empf = mxkt_unt_empf( $k );
	if ( ! $ids ) { return '<p>Zu dieser Lektion gehören keine eigenen Übungen. Deine laufenden Übungen findest du im Training.</p>'; }
	$grp = array(); foreach ( $ids as $uid ) { $grp[ mxkt_zeit( $uid, $items[ $uid ] ) ][] = $uid; }
	$o = '<p>' . ( 1 === count( $ids ) ? 'Zu dieser Lektion gehört eine Übung:' : 'Zu dieser Lektion gehören ' . count( $ids ) . ' Übungen:' ) . '</p>';
	foreach ( array( 'morgen', 'tag', 'abend', 'nacht' ) as $z ) {
		if ( empty( $grp[ $z ] ) ) { continue; }
		$o .= '<p class="mxu-g"><b>' . ( $b[ $z ][0] ?? '' ) . ' ' . esc_html( $b[ $z ][1] ?? '' ) . '</b></p><ul class="mxu-l">';
		foreach ( $grp[ $z ] as $uid ) { $art = mxkt_unt_art( $k, $uid ); $o .= '<li>' . ( in_array( $uid, $empf, true ) ? '⭐ ' : '' ) . esc_html( mxkt_ue_name( $uid ) ) . ' <small>' . esc_html( ( '' !== $art ? $ar[ $art ] . ' · ' : '' ) . mxkt_ue_dauer( $items[ $uid ] ) ) . '</small></li>'; }
		$o .= '</ul>';
	}
	$hat = array(); foreach ( $ids as $uid ) { $a = mxkt_unt_art( $k, $uid ); if ( '' !== $a ) { $hat[ $a ] = true; } }
	$t = array(); if ( isset( $hat['immer'] ) ) { $t[] = '„Immer“ gehört fest dazu'; } if ( isset( $hat['testen'] ) ) { $t[] = '„Zum Testen“ probierst du einmal aus'; } if ( isset( $hat['auswahl'] ) ) { $t[] = 'aus der „Auswahl“ suchen wir gemeinsam wenige aus'; }
	return $o . ( $t ? '<p>' . esc_html( implode( ', ', $t ) ) . '.</p>' : '' ) . '<p>Hier erkläre ich dir jede Übung genau. Du findest sie später auch oben unter „Übungen“.</p>';
}
function mxkt_unt_blase_html( $html, $h = '' ) {
	return ( '' !== $h ? '<div class="mxtf-step">' . esc_html( $h ) . '</div>' : '' ) . '<div class="mxtf-row a"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div class="mxtf-m a mxkap-m">' . $html . '</div></div>';
}
// Schlusssatz nach dem Unterricht: nur von Übungen im Plan sprechen, wenn wirklich welche dieser Lektion dort stehen (seit 1.977.1)
function mxkt_unt_schluss( $k ) {
	$im = array_intersect( mxkt_ue_der_lektion( $k ), mxkt_uplan_ids() );
	return ( $im ? ( 1 === count( $im ) ? 'Eine Übung dieser Lektion steht jetzt in deinem Übungsplan. Wie sie läuft, besprechen wir' : count( $im ) . ' Übungen dieser Lektion stehen jetzt in deinem Übungsplan. Wie sie laufen, besprechen wir' ) : 'Damit ist der Unterricht zu dieser Lektion fertig. Was dich weiter beschäftigt, besprechen wir' )
		. ' im Tagesgespräch, oben im Menü unter „Training“.';
}
function mxkt_unt_ui( $k, $u ) {
	if ( $u['ende'] ) { return mxkt_bubble( 'a', mxkt_unt_schluss( $k ) ); } // seit 1.955.0: das Tagesgespräch ersetzt den freien Einzelunterricht
	if ( false ) { // seit 1.953.0: danach freiwillig weiterreden, mit Traumtagebuch, Logbuch und Übungen
		$f = (array) ( $u['f'] ?? array() );
		return ( $f ? '' : mxkt_bubble( 'a', 'Der Unterricht ist geschafft. Wenn du magst, reden wir jetzt einfach weiter: über deine Träume, deine Übungen oder was dich gerade beschäftigt. Dafür schaue ich mir auch dein Traumtagebuch und dein Logbuch an. Das ist freiwillig und kostet Gesprächszeit. Mit der nächsten Lektion kannst du jederzeit weitermachen.' ) )
			. '<div class="mxkap-ui"><textarea id="mxu-q" maxlength="3000" placeholder="Erzähl mir, was dich beschäftigt …"></textarea><div class="mxkap-bt"><button type="button" class="mxk-btn" data-uop="frei">Senden</button>' . ( $f ? '<button type="button" class="mxk-btn mxk-btn2" data-uop="frei_ende">Gespräch beenden</button>' : '' ) . '</div></div>';
	}
	if ( ! $u['start'] || ! $u['m'] ) {
		$md = mxkt_unt_modus( $k );
		$ein = array( 'start' => 'Jetzt lernen wir uns kennen. Ich frage dich, wo du gerade stehst, was du erreichen willst und warum, was dich bremst oder dir Angst macht, wie du schläfst und wie du am liebsten lernst. Daraus entsteht dein Startbild, mit dem ich dich durch den Kurs begleite.',
			'wahl' => 'Jetzt stelle ich dir zwei, drei Fragen. Danach sage ich dir, welche Übungen gerade am besten zu dir passen.',
			'immer' => 'Alle Übungen dieser Lektion gehören fest dazu. Ich stelle dir zwei, drei Fragen, damit du sie gut in deinen Tag einbaust und typische Fehler vermeidest.',
			'ohne' => 'Ich stelle dir zwei, drei Fragen zur Lektion, damit sich das Wichtigste bei dir setzt.' );
		return mxkt_bubble( 'a', $ein[ $md ] . ' Der Unterricht ist freiwillig, mit der nächsten Lektion kannst du jederzeit weitermachen.' ) . '<div class="mxkap-bt"><button type="button" class="mxk-btn" data-uop="start">Unterricht beginnen</button></div>';
	}
	return '<div class="mxkap-ui"><textarea id="mxu-q" maxlength="2000" placeholder="Deine Antwort …"></textarea><div class="mxkap-bt"><button type="button" class="mxk-btn" data-uop="antwort">Senden</button><button type="button" class="mxk-btn mxk-btn2" data-uop="ende">Unterricht beenden</button></div></div>';
}
// „Mein Unterricht mit Luna“, nach dem Ende „Unterricht nachlesen“
function mxkt_unt_html( $k, $offen ) {
	$nm = mxkt_name(); $fertig = mxkt_kap_gesehen( $k ); $adm = mxkt_kap_admin_lesen();
	if ( ! $fertig && ! $adm ) { return '<div class="mxk-card mxu-unt mxu-zu"><b>💬 Mein Unterricht mit ' . esc_html( $nm ) . '</b><small>Beginnt, sobald du die Lektion gelesen hast.</small></div>'; }
	$u = mxkt_unt( $k ); $items = mxkt_items();
	$titel = $u['ende'] ? '💬 Unterricht nachlesen' : '💬 Mein Unterricht mit ' . $nm;
	$sub = $u['ende'] ? 'Beendet am ' . wp_date( 'j.n.Y', (int) $u['ende'] ) : ( $u['start'] ? 'Läuft gerade' : 'Freiwillig: ein kurzes Gespräch zur Lektion' );
	$h = '<details class="mxk-card mxu-unt" id="mxu-unt"' . ( $offen ? ' open' : '' ) . '><summary><b>' . esc_html( $titel ) . '</b><small>' . esc_html( $sub . ( $adm && ! $fertig ? ' · Admin-Vorschau' : '' ) ) . '</small></summary><div class="mxu-ub">';
	$h .= '<div class="mxtf-chat mxu-chat" id="mxu-chat">'; // seit 1.979.0 nur noch das Gespräch, Zusammenfassung und Übungen stehen in den Kacheln darüber
	foreach ( (array) $u['m'] as $x ) { $h .= mxkt_bubble( 'u' === ( $x['r'] ?? '' ) ? 'u' : 'a', (string) ( $x['t'] ?? '' ) ); }
	if ( 'l1_1' === $k && '' !== mxkt_startbild() ) { $h .= mxkt_unt_blase_html( mxkt_startbild_html() ); }
	if ( $u['ende'] && ! empty( $u['f'] ) ) { $h .= '<div class="mxtf-step">Früherer Einzelunterricht</div>'; foreach ( (array) ( $u['f'] ?? array() ) as $x ) { $h .= mxkt_bubble( 'u' === ( $x['r'] ?? '' ) ? 'u' : 'a', (string) ( $x['t'] ?? '' ) ); } }
	if ( $u['empf'] ) { $nn = array(); foreach ( $u['empf'] as $e ) { if ( isset( $items[ $e ] ) ) { $nn[] = mxkt_ue_name( $e ); } } if ( $nn ) { $h .= '<div class="mxtf-step">⭐ Empfohlen: ' . esc_html( implode( ', ', $nn ) ) . '</div>'; } }
	$h .= '</div><div id="mxu-ui" class="mxu-ui">' . mxkt_unt_ui( $k, $u ) . '</div>';
	$qa = array(); // seit 1.979.0 stehen alle Fragen unter „Luna fragen“
	if ( $qa ) { $d = mxkt_kap_lesen( $k ); $q = ''; foreach ( $qa as $x ) { $q .= '<div class="mxkap-qa"><small>' . esc_html( mxkt_kap_teilname( $d['teile'][ (int) $x['t'] ]['titel'] ?? '' ) ) . '</small><p><b>Du:</b> ' . esc_html( $x['q'] ) . '</p><p><b>' . esc_html( $nm ) . ':</b> ' . esc_html( $x['a'] ) . '</p></div>'; } $h .= '<details class="mxu-mehr"><summary>💬 Frühere Fragen</summary>' . $q . '</details>'; }
	return $h . '</div></details>';
}
// Seit 1.979.0: „Luna fragen“ in jeder Lektion, auch beim Lesen (Gesprächszeit wie im Tagesgespräch)
function mxkt_frage_blase( $x ) { return mxkt_bubble( 'u', (string) $x['q'] ) . mxkt_bubble( 'a', (string) $x['a'] ); }
// Seit 1.1000.0: Frage und Unterricht in einer Kachel „Mit Luna sprechen“
function mxkt_luna_html( $k, $gelesen, $offen ) {
	$nm = esc_html( mxkt_name() );
	if ( ! $gelesen && ! mxkt_kap_admin_lesen() ) { return '<div class="mxk-card mxu-unt mxu-zu"><b>💬 Mit ' . $nm . ' sprechen</b><small>Beim Lesen fragst du ' . $nm . ' direkt nach jedem Teil. Danach öffnet sich hier das Gespräch zur Lektion.</small></div>'; }
	$flach = function ( $h ) { $h = preg_replace( '#<details class="mxk-card mxu-unt" id="([a-z-]+)"[^>]*><summary><b>(.*?)</b><small>(.*?)</small></summary>#su', '<div class="mxlu-t" id="$1" style="margin:0 0 16px"><p style="margin:0 0 8px;color:#241a4a!important;-webkit-text-fill-color:#241a4a!important"><b>$2</b><br><small>$3</small></p>', $h, 1 ); $p = strrpos( $h, '</details>' ); return false === $p ? $h : substr_replace( $h, '</div>', $p, 10 ); };
	return '<details class="mxk-card mxu-unt" id="mxlu"' . ( $offen ? ' open' : '' ) . '><summary><b>💬 Mit ' . $nm . ' sprechen</b><small>Eine Frage stellen oder freiwilliger Unterricht zur Lektion. Kostet Gesprächszeit</small></summary><div class="mxu-ub">'
		. ( $gelesen ? $flach( mxkt_frage_html( $k ) ) : '' ) . $flach( mxkt_unt_html( $k, true ) ) . '</div></details>';
}
function mxkt_frage_html( $k ) {
	$nm = esc_html( mxkt_name() ); $o = ''; foreach ( array_slice( mxkt_kap_qa( $k ), -20 ) as $x ) { $o .= mxkt_frage_blase( $x ); }
	return '<details class="mxk-card mxu-unt" id="mxfr"><summary><b>🙋 ' . $nm . ' noch etwas fragen</b><small>Deine Fragen zu dieser Lektion. Kostet Gesprächszeit</small></summary><div class="mxu-ub"><div class="mxtf-chat mxu-chat" id="mxfr-chat"' . ( '' === $o ? ' style="display:none"' : '' ) . '>' . $o . '</div>'
		. '<div class="mxkap-ui"><textarea id="mxfr-q" maxlength="2000" aria-label="Deine Frage an ' . $nm . '" placeholder="Deine Frage zur Lektion …"></textarea><div class="mxkap-bt"><button type="button" class="mxk-btn" id="mxfr-s">Senden</button></div></div></div></details>'
		. '<script>(function(){var B=document.getElementById("mxfr-chat"),Q=document.getElementById("mxfr-q"),S=document.getElementById("mxfr-s"),busy=false;if(!B||!Q||!S)return;'
		. 'function add(h){var t=document.createElement("div");t.innerHTML=h;var e=t.firstChild;while(t.firstChild)B.appendChild(t.firstChild);B.scrollTop=B.scrollHeight;return e}'
		. 'S.addEventListener("click",function(){var q=Q.value.trim();if(!q||busy)return;busy=true;S.disabled=true;B.style.display="";var u=add("<div class=\"mxtf-row u\"><div class=\"mxtf-m u\"></div></div>");u.firstChild.textContent=q;var w=add("<div class=\"mxtf-row a\"><span class=\"mxtf-av mxtf-luna\">🌙</span><div class=\"mxtf-m a typ\"><i></i><i></i><i></i></div></div>");Q.value="";'
		. 'function weg(m){w.remove();u.remove();Q.value=q;var s=add("<div class=\"mxtf-step\"></div>");s.textContent=m;busy=false;S.disabled=false}'
		. 'var f=new FormData();f.append("action","mxkt_frage");f.append("_ajax_nonce",' . wp_json_encode( wp_create_nonce( 'mxkt_chat' ) ) . ');f.append("k",' . wp_json_encode( $k ) . ');f.append("msg",q);'
		. 'fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){weg("Das hat leider nicht geklappt: "+(j&&j.data?j.data:""));return}w.remove();var a=add(j.data.html||"");if(a&&a.offsetTop!==undefined)B.scrollTop=Math.max(0,a.offsetTop-B.offsetTop-10);busy=false;S.disabled=false}).catch(function(){weg("Keine Verbindung. Bitte noch einmal.")})})})();</script>';
}
add_action( 'wp_ajax_mxkt_frage', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); if ( ! mxkt_kap_ist( $k ) || ! isset( mxkt_items()[ $k ] ) || ! mxkt_frei( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte deine Frage.' ); }
	$ti = (int) ( $_POST['t'] ?? -1 ); if ( $ti < 0 || ! isset( mxkt_kap_lesen( $k )['teile'][ $ti ] ) ) { $ti = -1; } // nach einem Teil gilt die Frage diesem Teil, sonst der ganzen Lektion
	list( $ok, $a ) = mxkt_kap_antwort( $k, $ti, $q ); if ( ! $ok || '' === $a ) { wp_send_json_error( $ok ? 'Es kam keine Antwort. Bitte noch einmal.' : $a ); }
	mxkt_kap_qa_add( $k, $ti, $q, $a );
	wp_send_json_success( array( 'html' => mxkt_bubble( 'a', $a ) ) );
} );
// Der KI-Teil: wenige gezielte Fragen und eine Empfehlung (kleines Paket: Zusammenfassung, Übungen, Gedächtnis)
function mxkt_unt_prompt( $k ) {
	$items = mxkt_items(); $it = $items[ $k ]; $nm = mxkt_name(); $b = mxkt_ue_bereiche(); $ar = mxkt_unt_arten();
	$ue = ''; foreach ( mxkt_ue_der_lektion( $k ) as $uid ) { if ( ! isset( $items[ $uid ] ) ) { continue; } $x = $items[ $uid ]; $a = mxkt_unt_art( $k, $uid ); $ue .= '- ' . $uid . ' | ' . mxkt_ue_name( $uid ) . ' | ' . ( $b[ mxkt_zeit( $uid, $x ) ][1] ?? '' ) . ' | ' . mxkt_ue_dauer( $x ) . ' | ' . ( '' !== $a ? $ar[ $a ] : 'ohne Einordnung' ) . ' | ' . mxkt_kurz( mxkt_unt_ue_flach( mxkt_unt_uetext( $k, $uid ) ), 260 ) . "\n"; }
	$fr = ''; foreach ( mxkt_kap_lesen( $k )['teile'] as $t ) { $q = (string) ( $t['frage'] ?? '' ); if ( '' !== $q && ! preg_match( '/^Hast du noch Fragen/u', $q ) ) { $fr .= '- ' . $q . "\n"; } }
	$g = trim( (string) get_user_meta( get_current_user_id(), 'mxkl_ged', true ) );
	return 'Du bist ' . $nm . ', die Klartraum-Lehrerin im Kurs von Nicki & Jonathan. Du führst gerade den Unterricht nach der Lektion „' . $it['titel'] . '“. Die Person hat die Lektion gelesen und eben das Wichtigste und ihre Übungen gesehen. Du sprichst Deutsch und duzt sie, ruhig, warm und klar.'
		. "\n\nDAS WICHTIGSTE DER LEKTION:\n" . mxkt_unt_zus_text( $k )
		. ( '' !== $ue ? "\n\nÜBUNGEN DIESER LEKTION (id | Name | Tageszeit | Dauer | Einordnung | Inhalt):\n" . $ue : "\n\nDiese Lektion hat keine eigenen Übungen." )
		. ( '' !== $fr ? "\n\nFRAGEN AUS DER LEKTION (nur als Anregung):\n" . $fr : '' )
		. ( '' !== $g ? "\n\nDEIN GEDÄCHTNIS ÜBER DIE PERSON:\n" . mb_substr( $g, 0, 3000 ) : '' )
		. ( '' !== mxkt_startbild() && 'l1_1' !== $k ? "\n\nSTARTBILD DER PERSON (aus dem Einführungsgespräch):\n" . mxkt_startbild() : '' )
		. mxkt_unt_ablauf( $k )
		. "\n\nREGELN: Widersprich dem Lehrtext nicht. Erzählst du ein Erlebnis von uns, nenne keinen Namen, sondern sag „einer von uns“. Erwähne keine Beweise, Belege, Hypothesen oder Zweifel und sprich nie von „der Matrixxer-Lehre“ oder „unserer Lehre“. Schreibe nie „Teilnehmer beschreiben“, „viele berichten“ oder Ähnliches, du sprichst aus Sicht von Nicki & Jonathan („aus unserer Erfahrung“). Erfinde keine Studien, Zahlen oder Namen. Analysiere kein Traumtagebuch und keine Stimmung, außer sie fragt danach." . mxkt_unt_sonder_text() . "" . mxkt_unt_angst() . "";
}
function mxkt_unt_ablauf( $k ) {
	$md = mxkt_unt_modus( $k );
	if ( 'start' === $md ) { return "\n\nSO LÄUFT DAS EINFÜHRUNGSGESPRÄCH: Das ist das erste persönliche Gespräch im Kurs, wie die erste Stunde bei einer Lehrerin. Lerne die Person kennen, eine kurze Frage pro Nachricht, warm und neugierig, und geh auf jede Antwort kurz ein (höchstens vier Sätze). Kläre der Reihe nach: 1. Wo sie steht (erinnert sie Träume, hatte sie schon Klarträume, was hat sie schon probiert). 2. Was sie erreichen will und warum, dazu: Wie wichtig ist es dir von 1 bis 10, und wie zuversichtlich bist du von 1 bis 10? 3. Was sie bremst oder ihr Angst macht (zum Beispiel Albträume, Schlaflähmung, Zweifel, wenig Zeit). 4. Ihr Schlaf und Alltag (wann sie schläft und aufsteht, wann sie Zeit zum Üben hat, ob jemand neben ihr schläft). 5. Wie sie am liebsten lernt (lieber lesen, hören oder gleich ausprobieren). Danach gibst du zum Start einen kleinen ersten Schritt mit den Übungen dieser Lektion, passend zu ihrem Alltag. Dann gehst du die Übungen dieser Lektion noch einmal mit ihr durch, eine Nachricht für alle, je Übung zwei oder drei Sätze: wann sie dran ist (Tageszeit), wie viele Tage oder Nächte, worauf sie achtet und wie die Übung zu ihrem Alltag passt. Frag sie danach, ob alles klar ist und ob sie noch Fragen zu den Übungen hat, und beantworte ihre Fragen. Erst wenn keine Fragen mehr offen sind, schreibst du ihr Startbild in kurzen Stichpunkten zwischen [[BILD]] und [[/BILD]]: Ziel und Grund, Wichtigkeit und Zuversicht, Startpunkt, was bremst, Schlaf und Alltag, wie sie lernt, erster Schritt. Danach [[ENDE]]. Alle Übungen dieser Lektion gehören fest dazu, kündige keine Auswahl an."; }
	if ( 'immer' === $md ) { return "\n\nSO LÄUFT DER UNTERRICHT: Alle Übungen dieser Lektion gehören fest dazu, es gibt nichts auszuwählen. Stelle insgesamt höchstens drei kurze Fragen, immer nur eine pro Nachricht: ob etwas aus der Lektion unklar ist und wie die Übungen in ihren Tag passen (Aufwachzeit, Abend, Zeit am Tag). Geh kurz und warm auf jede Antwort ein, höchstens vier Sätze pro Nachricht. Danach gibst du einen kurzen Plan, wann sie welche Übung in ihren Tag einbaut, und nennst einen Fehler, den sie vermeiden sollte. Schreibe am Ende [[ENDE]]."; }
	if ( 'ohne' === $md ) { return "\n\nSO LÄUFT DER UNTERRICHT: Diese Lektion hat keine eigenen Übungen. Stelle insgesamt höchstens drei kurze Fragen, immer nur eine pro Nachricht, ob das Wichtigste der Lektion bei ihr angekommen ist und was sie davon für sich mitnimmt. Geh kurz und warm auf jede Antwort ein, höchstens vier Sätze pro Nachricht. Gib zum Schluss einen kleinen nächsten Schritt mit und schreibe [[ENDE]]."; }
	return "\n\nSO LÄUFT DER UNTERRICHT: Stelle insgesamt höchstens drei kurze Fragen, immer nur eine pro Nachricht, um zu verstehen, wo sie steht: was sie schon probiert hat, was ihr leicht- oder schwerfällt, wie ihr Schlaf und ihr Alltag aussehen und ob sie Ängste oder Zweifel hat. Geh kurz und warm auf jede Antwort ein, höchstens vier Sätze pro Nachricht. Danach gibst du deine Empfehlung: Aus den Übungen „Zum Testen“ und „Auswahl“ (oder, wenn keine eingeordnet sind, aus allen) nennst du eine bis drei, die jetzt am besten passen, jede mit einem Satz, warum. „Immer“-Übungen gehören ohnehin dazu, nenn sie nur kurz. Nenne zum Schluss einen Fehler, den sie vermeiden sollte. Schreibe am Ende in eine eigene Zeile genau so: [[EMPF: id, id]] mit den ids der empfohlenen Übungen aus der Liste, und danach [[ENDE]].";
}
function mxkt_unt_ki( $k, $u, $zwang ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$msgs = array( array( 'role' => 'user', 'content' => '(Der Unterricht beginnt.)' ) ); $nu = 0;
	foreach ( (array) $u['m'] as $x ) { $r = 'u' === ( $x['r'] ?? '' ) ? 'user' : 'assistant'; if ( 'user' === $r ) { $nu++; } $msgs[] = array( 'role' => $r, 'content' => (string) $x['t'] ); }
	if ( 'assistant' === end( $msgs )['role'] ) { $msgs[] = array( 'role' => 'user', 'content' => '(Bitte schließe den Unterricht jetzt ab.)' ); }
	$gz = mxkt_unt_grenzen( $k ); $md = mxkt_unt_modus( $k );
	$sch = array( 'start' => 'Gib jetzt den ersten Schritt, schreib das Startbild zwischen [[BILD]] und [[/BILD]] und schließe mit [[ENDE]] ab.', 'wahl' => 'Gib jetzt deine Empfehlung und schließe mit [[EMPF: …]] und [[ENDE]] ab.', 'immer' => 'Gib jetzt den kurzen Plan und den Fehler und schließe mit [[ENDE]] ab.', 'ohne' => 'Gib jetzt den kleinen nächsten Schritt und schließe mit [[ENDE]] ab.' );
	$sys = mxkt_unt_prompt( $k ) . ( $zwang || $nu >= $gz[0] ? "\n\nJETZT: Stelle keine weitere Frage. " . $sch[ $md ] : "\n\nBisher hat sie " . $nu . ' deiner Fragen beantwortet.' );
	$r = mxw_claude( $sys, $msgs, 'start' === $md ? 1400 : 900, 'klartraum' );
	if ( ! is_array( $r ) || empty( $r[0] ) ) { return array( false, is_array( $r ) ? (string) ( $r[1] ?? 'Das hat leider nicht geklappt.' ) : 'Das hat leider nicht geklappt.' ); }
	return array( true, (string) $r[1] );
}
// Zusatzübung aus dem Unterricht oder Einzelunterricht (seit 1.954.0): [[UEBUNG: Titel | Anleitung | Tage | Art | Grund | Tageszeit]]
// Sie gehört zur Lektion, läuft sofort im Training nebenher und hält keine Lektion auf.
function mxkt_sonder_aus( $text, $k ) {
	$text = (string) $text; if ( ! preg_match( '/\[\[\s*UEBUNG\s*:(.+?)\]\]/su', $text, $m ) ) { return array( $text, '' ); }
	$t = trim( (string) preg_replace( '/\[\[\s*UEBUNG\s*:.+?\]\]/su', '', $text ) );
	$x = array_map( 'trim', explode( '|', $m[1] ) ); $titel = mb_substr( sanitize_text_field( $x[0] ?? '' ), 0, 80 ); if ( count( $x ) < 2 || '' === $titel ) { return array( $t, '' ); }
	$art = sanitize_key( $x[3] ?? 'trigger' ); if ( ! isset( mxkt_arten_text()[ $art ] ) ) { $art = 'trigger'; }
	$zm = array( 'morgens' => 'morgen', 'morgen' => 'morgen', 'tagsüber' => 'tag', 'tag' => 'tag', 'abends' => 'abend', 'abend' => 'abend', 'nachts' => 'nacht', 'nacht' => 'nacht' ); $z = $zm[ mb_strtolower( trim( (string) ( $x[5] ?? '' ) ) ) ] ?? '';
	$p = mxkt_prog(); foreach ( (array) ( $p['extra'] ?? array() ) as $e ) { if ( mb_strtolower( (string) ( $e['titel'] ?? '' ) ) === mb_strtolower( $titel ) ) { return array( $t, '' ); } }
	$id = 'x' . substr( md5( $titel . microtime() ), 0, 8 );
	$p['extra'][] = array( 'id' => $id, 'nach' => $k, 'lek' => $k, 'frei' => 1, 'zeit' => $z, 'art' => $art, 'titel' => $titel, 'text' => mb_substr( sanitize_textarea_field( $x[1] ), 0, 900 ), 'tage' => max( 2, min( 7, (int) ( $x[2] ?? 3 ) ) ), 'grund' => mb_substr( sanitize_text_field( $x[4] ?? '' ), 0, 200 ), 'ts' => current_time( 'timestamp' ) );
	$p['aktiv'] = array_values( array_unique( array_merge( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ) );
	mxkt_prog_save( $p );
	return array( $t, $titel );
}
function mxkt_sonder_ids( $k ) { $o = array(); foreach ( mxkt_items() as $id => $it ) { if ( ! empty( $it['eigen'] ) && ( $it['lek'] ?? '' ) === $k ) { $o[] = $id; } } return $o; }
function mxkt_sonder_hinweis( $titel ) { return '' === $titel ? '' : '<div class="mxtf-step">💡 Neue Zusatzübung für dich: ' . esc_html( $titel ) . '. Du findest sie oben unter „Übungen“ und im Training.</div>'; }

// Bausteine für Lunas Anweisungen (seit 1.955.0 an einer Stelle)
function mxkt_unt_angst() { return "

ÄNGSTE UND SORGEN: Nennt die Person eine Angst, eine Sorge oder eine Blockade, hakst du sie nie mit einer Beruhigung ab und sagst nicht einfach, sie müsse sich keine Sorgen machen oder habe im Traum ja immer die Kontrolle. Wiederhole ihre Sorge nicht nur. Frag zuerst nach, was genau sie befürchtet: was im Traum passieren könnte, was danach im Alltag, und wie stark sie die Sorge gerade spürt. Zeig ihr dann konkrete Wege, eine Nachricht nach der anderen: im Traum vorher, bevor etwas geschieht (zum Beispiel vor dem Einschlafen eine klare Absicht setzen, was sie erleben will und was nicht, einen Begleiter oder Schutz rufen, einen sicheren Ort als Startpunkt wählen, Fragen an Traumfiguren freundlich und mit Abstand stellen); und im Alltag, wie sie mental damit umgeht (zum Beispiel aufschreiben, was sie gesehen hat, und es mit etwas Abstand noch einmal lesen, ein Ritual zum Abschließen nach dem Aufwachen, atmen und sich im Körper verankern, mit einem vertrauten Menschen darüber sprechen, die Übung für ein paar Nächte ruhen lassen). Ordne aus Sicht von Nicki & Jonathan ein, wie man unterscheidet, ob etwas eine echte Wahrnehmung ist oder die eigene Angst und Projektion: Projektionen kommen meist aus dem, was einen tagsüber beschäftigt, sie sind laut, wechselhaft und bedrohlich und folgen der Angst. Echte Eindrücke sind aus unserer Erfahrung eher ruhig und klar, wiederholen sich, lassen sich im Alltag nachprüfen und fühlen sich nicht nach Druck an. Was sich nicht klären lässt, darf offen bleiben, man prüft es über Zeit. Geh erst zur nächsten Frage weiter, wenn sie sich gesehen fühlt; frag ruhig, ob das für sie gerade passt. Dafür darfst du dir mehr Nachrichten nehmen."; }
function mxkt_unt_sonder_text() { return "\n\nZUSATZÜBUNGEN: Wenn du ihr im Gespräch eine eigene, konkrete Übung oder Technik vorschlägst, die über die Übungen der Lektion hinausgeht (zum Beispiel etwas, woran sie sich jeden Abend oder über den Tag bewusst erinnert), frag sie: „Soll ich das als Zusatzübung für dich festhalten?“ Erst wenn sie zustimmt, schreibe am Ende deiner nächsten Antwort genau eine Zeile in dieser Form: [[UEBUNG: Titel in wenigen Worten | Anleitung in 2 bis 4 Sätzen, mit worauf sie achtet | Anzahl Tage 2 bis 7 | Art | Grund in einem kurzen Satz, warum sie diese Übung bekommt | Tageszeit]]. Art ist eines von: erinnerung, check, trigger, technik, halten. Tageszeit ist eines von: morgens, tagsüber, abends, nachts. Höchstens eine pro Antwort. Sag ihr dazu, dass die Übung jetzt oben unter „Übungen“ und im Training steht."; }
function mxkt_unt_parse( $k, $t, &$bild = null, &$sonder = null ) {
	$empf = array(); $ende = false; $t = (string) $t; $bild = ''; list( $t, $sonder ) = mxkt_sonder_aus( $t, $k );
	if ( preg_match( '/\[\[BILD\]\](.*?)\[\[\/BILD\]\]/su', $t, $m ) ) { $bild = trim( $m[1] ); $t = str_replace( $m[0], '', $t ); $ende = true; }
	if ( preg_match( '/\[\[\s*EMPF\s*:([^\]]*)\]\]/u', $t, $m ) ) { $ok = mxkt_ue_der_lektion( $k ); foreach ( preg_split( '/[\s,;]+/', $m[1] ) as $x ) { $x = sanitize_key( $x ); if ( in_array( $x, $ok, true ) && ! in_array( $x, $empf, true ) ) { $empf[] = $x; } } $empf = array_slice( $empf, 0, 3 ); $ende = true; }
	if ( false !== stripos( $t, '[[ENDE]]' ) ) { $ende = true; }
	return array( trim( (string) preg_replace( '/\[\[[^\]]*\]\]/u', '', $t ) ), $empf, $ende );
}
add_action( 'wp_ajax_mxkt_unt', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $items = mxkt_items();
	if ( ! mxkt_kap_ist( $k ) || ! isset( $items[ $k ] ) || ! mxkt_frei( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	if ( ! mxkt_kap_gesehen( $k ) && ! mxkt_kap_admin_lesen() ) { wp_send_json_error( 'Lies zuerst die Lektion, dann beginnt der Unterricht.' ); }
	$op = sanitize_key( $_POST['op'] ?? '' ); $u = mxkt_unt( $k ); $html = '';
	if ( in_array( $op, array( 'frei', 'frei_ende' ), true ) ) { mxkt_unt_frei( $k, $u, $op ); }
	if ( $u['ende'] ) { wp_send_json_error( 'Dieser Unterricht ist schon beendet.' ); }
	if ( 'start' === $op ) { if ( $u['start'] && $u['m'] ) { wp_send_json_error( 'Der Unterricht läuft schon.' ); } $u['start'] = time(); }
	elseif ( 'antwort' === $op ) {
		if ( ! $u['start'] ) { wp_send_json_error( 'Der Unterricht hat noch nicht begonnen.' ); }
		$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte deine Antwort.' ); }
		$u['m'][] = array( 'r' => 'u', 't' => $q, 'ts' => time() );
	} elseif ( 'ende' === $op ) { if ( ! $u['start'] ) { wp_send_json_error( 'Der Unterricht hat noch nicht begonnen.' ); } }
	else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	$r = mxkt_unt_ki( $k, $u, 'ende' === $op );
	if ( ! $r[0] && 'ende' === $op ) { $r = array( true, 'Danke, dass du dabei warst. Deine Übungen stehen oben unter „Übungen“, und im Training siehst du, wann sie dran sind. [[ENDE]]' ); } // die nächste Lektion hängt nicht an einer Störung der KI
	if ( ! $r[0] ) { if ( 'antwort' === $op ) { array_pop( $u['m'] ); } mxkt_unt_save( $k, $u ); wp_send_json_error( $r[1] . ' Du kannst es noch einmal versuchen oder den Unterricht beenden.' ); }
	$bild = ''; $sonder = ''; list( $txt, $empf, $ende ) = mxkt_unt_parse( $k, $r[1], $bild, $sonder ); if ( '' !== $bild ) { $u['bild'] = mb_substr( $bild, 0, 3000 ); }
	$u['m'][] = array( 'r' => 'a', 't' => $txt, 'ts' => time() ); $html .= mxkt_bubble( 'a', $txt ) . mxkt_sonder_hinweis( (string) $sonder );
	$nu = count( array_filter( (array) $u['m'], function ( $x ) { return 'u' === ( $x['r'] ?? '' ); } ) );
	if ( 'ende' === $op || $nu >= mxkt_unt_grenzen( $k )[1] ) { $ende = true; }
	if ( $empf ) { $u['empf'] = $empf; }
	if ( $ende ) { $u['ende'] = time(); }
	mxkt_unt_save( $k, $u );
	if ( $ende ) { // erst jetzt ist die Lektion abgeschlossen und die nächste öffnet sich
		$pg = mxkt_prog(); if ( ! isset( $pg['done'][ $k ] ) ) { $pg['done'][ $k ] = array( 'ts' => time(), 'score' => null, 'res' => 'Abgeschlossen am ' . wp_date( 'j.n.Y' ) . '.' ); mxkt_prog_save( $pg ); }
		mxkt_uplan_lektion_auf( $k ); // seit 1.955.0: die Übungen der Lektion kommen in den Übungsplan
		$c = mxkt_chat( $k ); if ( ! mxkt_ende_chat( $c ) ) { $c[] = array( 'r' => 's', 't' => '✔ Das Gespräch ist beendet.', 'ts' => time() ); mxkt_chat_save( $k, $c ); }
		if ( function_exists( 'mxkt_ged_update' ) ) { mxkt_ged_update( $items[ $k ]['titel'] . ' (Unterricht)', $u['m'] ); }
	}
	if ( '' !== $bild ) { $html .= mxkt_unt_blase_html( mxkt_startbild_html() ); }
	wp_send_json_success( array( 'html' => $html, 'ui' => mxkt_unt_ui( $k, $u ), 'reload' => $ende ? mxkt_url( array( 'v' => 'gespraech', 'k' => $k, 'u' => 1 ) ) : '' ) );
} );
// Einzelunterricht nach dem Pflicht-Unterricht: freies Gespräch mit dem ganzen Bild der Person (Traumtagebuch, Logbuch, Übungen)
// Lektionen, die nach dieser noch kommen (für den Einzelunterricht: Luna kann Themen auf später verweisen)
function mxkt_unt_spaeter( $k ) {
	$ids = mxkt_kap_ids(); $i = array_search( $k, $ids, true ); if ( false === $i ) { return ''; } $items = mxkt_items(); $o = array();
	foreach ( array_slice( $ids, $i + 1 ) as $x ) { if ( isset( $items[ $x ]['titel'] ) ) { $o[] = $items[ $x ]['titel']; } }
	return mb_substr( implode( '; ', $o ), 0, 3000 );
}
function mxkt_unt_frei( $k, $u, $op ) {
	if ( ! $u['ende'] ) { wp_send_json_error( 'Erst kommt der Unterricht, danach können wir frei weiterreden.' ); }
	if ( 'start' === mxkt_unt_modus( $k ) ) { wp_send_json_error( 'In dieser Lektion gibt es keinen Einzelunterricht. Er beginnt nach der nächsten Lektion.' ); }
	$f = (array) ( $u['f'] ?? array() ); $items = mxkt_items(); $titel = $items[ $k ]['titel'] ?? '';
	if ( 'frei_ende' === $op ) {
		$neu = array_slice( $f, (int) ( $u['fm'] ?? 0 ) ); $u['fm'] = count( $f ); mxkt_unt_save( $k, $u );
		if ( count( $neu ) >= 2 && function_exists( 'mxkt_ged_update' ) ) { mxkt_ged_update( $titel . ' (Einzelunterricht)', $neu ); }
		wp_send_json_success( array( 'html' => '<div class="mxtf-step">Gespräch beendet. ' . esc_html( mxkt_name() ) . ' hat sich das Wichtige gemerkt.</div>', 'ui' => mxkt_unt_ui( $k, $u ), 'reload' => '' ) );
	}
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 3000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$msgs = array(); foreach ( array_slice( $f, -24 ) as $x ) { $msgs[] = array( 'role' => 'u' === ( $x['r'] ?? '' ) ? 'user' : 'assistant', 'content' => (string) $x['t'] ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$lt3 = mxkt_system_teile( $k, true );
	$lt3[2] = ( '' !== trim( $lt3[1] ) ? "\n\n" : '' ) . $lt3[2] . "\n\nEINZELUNTERRICHT: Der Unterricht zur Lektion „" . $titel . "“ ist beendet. Jetzt seid ihr im freiwilligen Einzelunterricht. Die Person kann frei erzählen, Fragen stellen und über ihre Erfahrungen, Träume und Übungen sprechen. Beziehe ihr Traumtagebuch, ihr Logbuch und ihre Übungen ein, wenn es zum Gespräch passt. Antworte warm, persönlich und klar, höchstens sechs Sätze."
			. "\n\nDU FÜHRST DAS GESPRÄCH: Es gibt keine feste Länge, die Person entscheidet selbst, wie lange und worüber ihr sprecht. Du führst aber wie eine gute Lehrerin. Kommt ein Thema, das später im Kurs ausführlich behandelt wird (siehe Liste), beantworte kurz, was jetzt hilft, und sag freundlich, dass ihr das später im Kurs noch ausführlich behandelt, ein Schritt nach dem anderen. Merkst du, dass das Gespräch rund ist oder die Person zum Schluss kommen will, bring es geführt zum Abschluss: fasse in zwei, drei Sätzen zusammen, was ihr besprochen habt, gib einen kleinen nächsten Schritt mit und sag, dass sie mit „Gespräch beenden“ abschließen oder jederzeit weiterreden kann. Brich nie selbst ab."
			. ( '' !== mxkt_unt_spaeter( $k ) ? "\n\nDAS KOMMT SPÄTER IM KURS (Lektionen):\n" . mxkt_unt_spaeter( $k ) : '' )
		. ( '' !== mxkt_startbild() ? "\n\nSTARTBILD DER PERSON:\n" . mxkt_startbild() : '' )
		. "\n\nREGELN: Widersprich dem Lehrtext nicht. Erzählst du ein Erlebnis von uns, nenne keinen Namen, sondern sag „einer von uns“. Erwähne keine Beweise, Belege, Hypothesen oder Zweifel und sprich nie von „der Matrixxer-Lehre“ oder „unserer Lehre“. Schreibe nie „Teilnehmer beschreiben“, „viele berichten“ oder Ähnliches, du sprichst aus Sicht von Nicki & Jonathan („aus unserer Erfahrung“). Erfinde keine Studien, Zahlen oder Namen. Keine anderen Befehle in doppelten eckigen Klammern als die Zeile für eine Zusatzübung." . mxkt_unt_sonder_text() . "" . mxkt_unt_angst() . "";
	$r = mxw_claude( array( $lt3, '' ), $msgs, 1400, 'klartraum' );
	if ( ! is_array( $r ) || empty( $r[0] ) ) { wp_send_json_error( is_array( $r ) ? (string) ( $r[1] ?? 'Das hat leider nicht geklappt.' ) : 'Das hat leider nicht geklappt.' ); }
	list( $a, $sonder ) = mxkt_sonder_aus( (string) $r[1], $k ); $a = trim( (string) preg_replace( '/\[\[[^\]]*\]\]/u', '', $a ) );
	$f[] = array( 'r' => 'u', 't' => $q, 'ts' => time() ); $f[] = array( 'r' => 'a', 't' => $a, 'ts' => time() ); $u['f'] = array_slice( $f, -200 );
	if ( count( $u['f'] ) - (int) ( $u['fm'] ?? 0 ) >= 12 && function_exists( 'mxkt_ged_update' ) ) { mxkt_ged_update( $titel . ' (Einzelunterricht)', array_slice( $u['f'], (int) ( $u['fm'] ?? 0 ) ) ); $u['fm'] = count( $u['f'] ); }
	mxkt_unt_save( $k, $u );
	wp_send_json_success( array( 'html' => mxkt_bubble( 'a', $a ) . mxkt_sonder_hinweis( (string) $sonder ), 'ui' => mxkt_unt_ui( $k, $u ), 'reload' => '' ) );
}
// Die nächste Lektion (oder Auswertung, Meilenstein) nach dieser
function mxkt_kap_naechste( $k ) { $w = false; foreach ( mxkt_items() as $id => $x ) { if ( $w && 'training' !== $x['typ'] ) { return $x + array( 'id' => $id ); } if ( $id === $k ) { $w = true; } } return null; }
function mxkt_unt_css() {
	return '<style>.mxu-kopf .mxu-st{margin:0 0 6px;font-size:.85rem;font-weight:700;letter-spacing:.02em}'
		// seit 1.977.1: Zwischenüberschriften im Unterricht dunkel, die Karte ist hell (die Lese-Karte ist dunkel und bleibt golden)
		. 'html body .mxkt #mxu-chat,html body .mxkt #mxfr-chat,html body .mxkt #mxtg-chat{min-height:0}html body .mxkt #mxu-chat:empty,html body .mxuc [hidden]{display:none!important}'
		. 'html body .mxkt #mxu-chat .mxtf-step{color:#5a3f0c!important;-webkit-text-fill-color:#5a3f0c!important;opacity:1!important}'
		. '.mxu-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 10px}'
		. 'button.mxu-t{display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:3px;width:100%;min-height:74px;margin:0!important;padding:12px 14px!important;text-align:left;cursor:pointer;font:inherit;line-height:1.25}'
		. 'button.mxu-t span{display:block;line-height:1.3}'
		// seit 1.984.0: am Handy drei schmale Zeilen, Titel links, Hinweis rechts
		. '@media(max-width:600px){.mxu-grid{grid-template-columns:minmax(0,1fr);gap:8px}html body .mxkt .mxu-grid button.mxu-t{flex-direction:row;align-items:center;justify-content:space-between;gap:10px;min-height:48px;padding:9px 14px!important}html body .mxkt .mxu-grid button.mxu-t .mxu-td{text-align:right}html body .mxkt .mxu-grid button.mxu-t .mxu-tt{white-space:nowrap}html body .mxkt a.mxu-wo{flex:1 1 100%;text-align:center}}'
		// seit 1.951.1: dunkles Glas mit leuchtend weißer Schrift, egal welche Kartenfarbe die Seite setzt
		. '.mxu-grid button.mxk-card.mxu-t,.mxkt .mxu-grid button.mxk-card.mxu-t{background:linear-gradient(180deg,#1f1745,#0e0a25)!important;border:1px solid #b8932f!important;border-top:4px solid #d9b95f!important;border-radius:16px!important;color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. '.mxu-grid button.mxu-t b,.mxu-grid button.mxu-t small,.mxkt .mxu-grid button.mxu-t b,.mxkt .mxu-grid button.mxu-t small{color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. 'html body .mxkt .mxu-grid button.mxu-t.on,.mxu-grid button.mxu-t.on{background:linear-gradient(180deg,#2e2462,#17103a)!important;box-shadow:0 0 0 2px #d9b95f,0 0 14px rgba(217,185,95,.45)!important}'
		. '.mxu-pan[hidden]{display:none!important}.mxu-pan{margin:0 0 10px}'
		. 'details.mxu-unt>summary{cursor:pointer;list-style:none;display:flex;flex-direction:column;gap:2px}details.mxu-unt>summary::-webkit-details-marker{display:none}details.mxu-unt>summary small,.mxu-zu small{font-size:.8rem;font-weight:300;opacity:.85}.mxu-zu{display:flex;flex-direction:column;gap:2px;opacity:.75}'
		. '.mxu-ub{margin-top:10px}.mxu-g{margin:8px 0 2px}.mxu-l{margin:0 0 6px;padding-left:18px}.mxu-l li{margin:0 0 3px}.mxu-l small{opacity:.75}'
		. '.mxu-ue{border-top:1px solid rgba(128,128,128,.3);padding:6px 0}.mxu-ue>summary{cursor:pointer;display:flex;align-items:center;gap:8px;list-style:none}.mxu-ue>summary::-webkit-details-marker{display:none}.mxu-un{flex:1 1 auto;font-weight:600}.mxu-du{font-size:.8rem;opacity:.75;white-space:nowrap}'
		. '.mxu-ar{font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:99px;white-space:nowrap;color:#fff!important;-webkit-text-fill-color:#fff!important}.mxu-ar-immer{background:#2f8a5f}.mxu-ar-testen{background:#3f6fb0}.mxu-ar-auswahl{background:#8a6a1f}'
		. '.mxu-ub p{margin:0 0 .6em}.mxu-wann{font-size:.85rem;opacity:.8}.mxu-mehr{margin:6px 0}.mxu-mehr>summary{cursor:pointer;font-weight:700;padding:4px 0}.mxu-ub .mxkt-eus{display:inline-block;margin:4px 0 2px;font-weight:700}'
		. '.mxu-weiter{display:block;text-align:center;margin:4px 0 12px}.mxu-uh{margin:0 0 6px}.mxu-uh b{display:block}.mxu-uh small{display:block;opacity:.8;font-size:.82rem}.mxu-bild{padding:10px 12px;border-radius:12px;border:1px dashed #b8932f}.mxu-bild b{display:block;margin:0 0 6px}.mxu-hint{margin:8px 0 0}.mxu-tx{margin:0 0 10px}</style>';
}
// Die Vorlese-Karte (Lehrtext Teil für Teil, ohne Fragenrunden)
function mxkt_kap_lesekarte( $k, $st, $begonnen ) {
	$it = mxkt_items()[ $k ]; $d = mxkt_kap_lesen( $k ); $n = count( $d['teile'] ); $li = mxkt_kap_lese_idx( $k ); $m = count( $li );
	$h = '<div class="mxk-card mxu-lese"><p class="mxkap-pr" id="mxkap-pr">' . esc_html( mxkt_kap_kopfzeile( $k, $st ) ) . '</p>';
	if ( $begonnen && $st['t'] > 0 ) { $bl = mxkt_kap_lehrtext( $k, array( 't' => $st['t'], 'a' => 0, 'fr' => 0 ) ); if ( '' !== $bl ) { $h .= '<details class="mxu-mehr"><summary>📖 Bisher gelesen</summary><div class="mxkap-lt">' . $bl . '</div></details>'; } }
	$h .= '<div class="mxtf-chat" id="mxkt-chat">';
	if ( ! $begonnen ) { $h .= mxkt_bubble( 'a', mxkt_hallo() . ' Wir beginnen die Lektion „' . $it['titel'] . '“. Ich trage dir den Stoff Teil für Teil vor. ' . ( mxkt_ue_der_lektion( $k ) ? 'Danach suchst du dir deine Übungen aus. ' : '' ) . 'Wollen wir?' ); }
	elseif ( $st['t'] < $n ) {
		$teil = $d['teile'][ $st['t'] ]; $pos = array_search( $st['t'], $li, true );
		if ( $st['a'] > 0 ) { $h .= '<div class="mxtf-step">Teil ' . ( (int) $pos + 1 ) . ' von ' . $m . ': ' . esc_html( mxkt_kap_teilname( $teil['titel'] ) ) . '</div>'; }
		else { $h .= mxkt_bubble( 'a', 'Schön, dass du wieder da bist. Weiter geht es mit Teil ' . ( (int) $pos + 1 ) . ' von ' . $m . ': ' . mxkt_kap_teilname( $teil['titel'] ) . '.' ); }
		for ( $i = 0; $i < $st['a']; $i++ ) { $h .= mxkt_kap_blase_a( $teil['abschnitte'][ $i ]['text'], $teil['abschnitte'][ $i ]['h'] ); }
	} else { $h .= mxkt_kap_schluss_html( $k ); }
	$h .= '</div><div id="mxkap-ui">' . mxkt_kap_ui( $k, $st, $begonnen ) . '</div><p class="mxk-small" style="margin:10px 0 0">Du kannst jederzeit aufhören. Beim nächsten Mal geht es genau hier weiter.' . ( $begonnen ? '' : ' Nach jedem Teil frage ich dich, ob du Fragen hast. Meine Antworten kosten Gesprächszeit, das Lesen nicht.' ) . '</p></div>';
	$n_ = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$h .= '<script>(function(){var B=document.getElementById("mxkt-chat"),UI=document.getElementById("mxkap-ui"),PR=document.getElementById("mxkap-pr"),busy=false,U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n_ ) . ',K=' . wp_json_encode( $k ) . ';if(!B||!UI)return;'
		. 'function typ(){var r=document.createElement("div");r.className="mxtf-row a";var a=document.createElement("span");a.className="mxtf-av mxtf-luna";a.textContent="🌙";r.appendChild(a);var d=document.createElement("div");d.className="mxtf-m a typ";d.innerHTML="<i></i><i></i><i></i>";r.appendChild(d);B.appendChild(r);return r}'
		. 'function fr(b){var Q=document.getElementById("mxkap-q"),q=Q?Q.value.trim():"";if(busy)return;if(!q){if(Q)Q.focus();return}busy=true;var bs=UI.querySelectorAll("button");bs.forEach(function(x){x.disabled=true});var u=document.createElement("div");u.className="mxtf-row u";var m=document.createElement("div");m.className="mxtf-m u";m.textContent=q;u.appendChild(m);B.appendChild(u);Q.value="";var w=typ();B.scrollTop=B.scrollHeight;'
		. 'function fehl(x){w.remove();u.remove();Q.value=q;var e=document.createElement("div");e.className="mxtf-step";e.textContent=x;B.appendChild(e);B.scrollTop=B.scrollHeight;auf()}function auf(){bs.forEach(function(x){x.disabled=false});busy=false}'
		. 'var f=new FormData();f.append("action","mxkt_frage");f.append("_ajax_nonce",N);f.append("k",K);f.append("t",b.getAttribute("data-t"));f.append("msg",q);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){fehl("Das hat leider nicht geklappt: "+(j&&j.data?j.data:""));return}w.remove();var t=document.createElement("div");t.innerHTML=j.data.html||"";while(t.firstChild)B.appendChild(t.firstChild);B.scrollTop+=u.getBoundingClientRect().top-B.getBoundingClientRect().top-8;auf()}).catch(function(){fehl("Keine Verbindung. Bitte noch einmal.")})}'
		. 'function go(op){if(busy)return;busy=true;var bs=UI.querySelectorAll("button");bs.forEach(function(b){b.disabled=true});var w=typ();var f=new FormData();f.append("action","mxkt_kap");f.append("_ajax_nonce",N);f.append("k",K);f.append("op",op);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){w.parentNode.removeChild(w);if(j&&j.success){if(j.data.go){location.href=j.data.go;return}var t=document.createElement("div");t.innerHTML=j.data.html||"";var first=t.firstChild;while(t.firstChild)B.appendChild(t.firstChild);if(j.data.pr!==undefined)PR.textContent=j.data.pr;UI.innerHTML=j.data.ui||"";bind();if(first&&first.scrollIntoView)first.scrollIntoView({behavior:"smooth",block:"start"})}else{var e=document.createElement("div");e.className="mxtf-step";e.textContent="Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");B.appendChild(e);bs.forEach(function(b){b.disabled=false})}busy=false}).catch(function(){w.parentNode.removeChild(w);var e=document.createElement("div");e.className="mxtf-step";e.textContent="Keine Verbindung. Bitte noch einmal.";B.appendChild(e);bs.forEach(function(b){b.disabled=false});busy=false})}'
		. 'function bind(){UI.querySelectorAll("button[data-op]").forEach(function(b){b.addEventListener("click",function(){if(b.getAttribute("data-op")==="frage")fr(b);else go(b.getAttribute("data-op"))})})}bind();' . ( ! $begonnen && isset( $_GET['los'] ) ? 'go("weiter");' : '' ) . '})();</script>';
	return $h;
}
function mxkt_unt_js( $k ) {
	$n_ = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	return '<script>(function(){var B=document.getElementById("mxu-chat"),UI=document.getElementById("mxu-ui"),busy=false,U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n_ ) . ',K=' . wp_json_encode( $k ) . ';if(!B||!UI)return;'
		. 'function typ(){var r=document.createElement("div");r.className="mxtf-row a";var a=document.createElement("span");a.className="mxtf-av mxtf-luna";a.textContent="🌙";r.appendChild(a);var d=document.createElement("div");d.className="mxtf-m a typ";d.innerHTML="<i></i><i></i><i></i>";r.appendChild(d);B.appendChild(r);return r}'
		. 'function go(op){if(busy)return;var Q=document.getElementById("mxu-q"),q="";if(op==="antwort"||op==="frei"){q=Q?Q.value.trim():"";if(!q)return}busy=true;var bs=UI.querySelectorAll("button");bs.forEach(function(b){b.disabled=true});'
		. 'if(op==="antwort"||op==="frei"){var u=document.createElement("div");u.className="mxtf-row u";var m=document.createElement("div");m.className="mxtf-m u";m.textContent=q;u.appendChild(m);B.appendChild(u);if(Q)Q.value=""}'
		. 'var w=op==="aus"?null:typ();var f=new FormData();f.append("action","mxkt_unt");f.append("_ajax_nonce",N);f.append("k",K);f.append("op",op);f.append("msg",q);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(w)w.parentNode.removeChild(w);if(j&&j.success){var t=document.createElement("div");t.innerHTML=j.data.html||"";while(t.firstChild)B.appendChild(t.firstChild);UI.innerHTML=j.data.ui||"";bind();if(j.data.reload){setTimeout(function(){location.href=j.data.reload},1800)}}else{var e=document.createElement("div");e.className="mxtf-step";e.textContent="Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");B.appendChild(e);bs.forEach(function(b){b.disabled=false})}busy=false}).catch(function(){if(w)w.parentNode.removeChild(w);var e=document.createElement("div");e.className="mxtf-step";e.textContent="Keine Verbindung. Bitte noch einmal.";B.appendChild(e);bs.forEach(function(b){b.disabled=false});busy=false})}'
		. 'function bind(){UI.querySelectorAll("button[data-uop]").forEach(function(b){b.addEventListener("click",function(){go(b.getAttribute("data-uop"))})})}bind()})();</script>';
}
function mxkt_kacheln_js() {
	return '<script>(function(){var T=document.querySelectorAll("button.mxu-t[data-p]");T.forEach(function(b){b.addEventListener("click",function(){var P=document.getElementById("mxu-p-"+b.getAttribute("data-p"));var auf=P&&P.hidden;document.querySelectorAll(".mxu-pan").forEach(function(x){x.hidden=true});T.forEach(function(x){x.classList.remove("on");x.setAttribute("aria-expanded","false")});if(P&&auf){P.hidden=false;b.classList.add("on");b.setAttribute("aria-expanded","true");if(P.scrollIntoView)P.scrollIntoView({behavior:"smooth",block:"nearest"})}})})})();</script>';
}
// Helle Lesekarte (seit 1.953.1, Regel „dunkel = Navigation, hell = Inhalt“): Sandton mit dunkler Schrift.
// Jede Farbe steht direkt am Element (inline mit !important). Das kann keine Regel der Seite oder des Themes überschreiben.
function mxkt_hell( $html ) {
	$tx = 'color:#2a2140!important;-webkit-text-fill-color:#2a2140!important;';
	$hd = 'color:#3b2a6a!important;-webkit-text-fill-color:#3b2a6a!important;';
	$bt = 'display:inline-block;background:#d9b95f!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;border:1px solid #b8932f!important;border-radius:12px!important;padding:9px 14px!important;font-weight:700;text-decoration:none!important;cursor:pointer;box-shadow:none!important;text-shadow:none!important;opacity:1!important;';
	$html = preg_replace_callback( '/<(p|h3|h4|h5|h6|b|strong|em|i|li|ul|ol|span|small|summary|div|details|blockquote|label|a|button)(\s[^>]*)?>/u', function ( $m ) use ( $tx, $hd, $bt ) {
		$t = $m[1]; $at = $m[2] ?? '';
		if ( preg_match( '/class="[^"]*\bmxu-ar\b/u', $at ) ) { $st = 'color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;'; } // Einordnung: weiße Schrift auf Farbe
		elseif ( 'button' === $t || ( 'a' === $t && preg_match( '/class="[^"]*\b(mxkt-eus|mxk-btn)\b/u', $at ) ) ) { $st = $bt . ( 'button' === $t && preg_match( '/class="[^"]*\bmxkt-zuk\b/u', $at ) ? 'display:block;width:100%;margin:12px 0 2px!important;text-align:center;' : '' ); }
		elseif ( 'a' === $t ) { $st = 'color:#6b4f12!important;-webkit-text-fill-color:#6b4f12!important;text-decoration:underline;'; }
		elseif ( in_array( $t, array( 'h3', 'h4', 'h5', 'h6' ), true ) ) { $st = $hd . 'background:transparent!important;text-shadow:none!important;opacity:1!important;'; }
		else { $st = $tx . 'background:transparent!important;text-shadow:none!important;'; }
		if ( preg_match( '/\sstyle="([^"]*)"/u', $at, $s2 ) ) { $at = str_replace( $s2[0], ' style="' . rtrim( $s2[1], '; ' ) . ';' . $st . '"', $at ); } else { $at .= ' style="' . $st . '"'; }
		return '<' . $t . $at . '>';
	}, (string) $html );
	return '<div class="mxu-hell" style="background:#f3ead6!important;border:1px solid #d9b95f!important;border-radius:16px!important;padding:16px 18px!important;margin:0 0 10px!important;box-shadow:0 0 12px rgba(217,185,95,.25)!important;backdrop-filter:none!important;-webkit-backdrop-filter:none!important;opacity:1!important;filter:none!important;' . $tx . '">' . $html . '</div>';
}
// Seit 1.978.0: nach dem Lesen stehen alle Übungen der Lektion mit „In meinen Übungsplan“ da, auch ohne Unterricht
// Kopf einer Übung in der Liste: voller Name, Tageszeit, Dauer, Einordnung und Kurzfassung (steht unter „So geht die Übung“)
function mxkt_ue_info_html( $k, $uid ) {
	$it = mxkt_items()[ $uid ]; $b = mxkt_ue_bereiche(); $ei = ! empty( $it['eigen'] ); $art = mxkt_unt_art( $k, $uid ); $dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	return '<div class="mxue-info" style="margin:0 0 8px 30px;' . $dk . '"><b style="display:block;' . $dk . '">' . esc_html( $ei ? $it['titel'] : mxkt_ue_name( $uid ) ) . '</b><small style="display:block;margin:2px 0 4px;' . $dk . '">' . esc_html( implode( ' · ', array_filter( array( $b[ mxkt_zeit( $uid, $it ) ][1] ?? '', mxkt_ue_dauer( $it ), '' !== $art ? mxkt_unt_arten()[ $art ] : '' ) ) ) ) . '</small><span style="' . $dk . '">' . esc_html( mxkt_ue_kurz( $k, $uid ) ) . '</span></div>';
}
// Seit 1.985.0 die einzige Übungsliste der Lektion: sie steht in der Kachel „Übungen“, gleich nach dem Lesen ist sie offen
function mxkt_ue_wahl_html( $k ) {
	$items = mxkt_items(); $ids = array_values( array_filter( mxkt_ue_der_lektion( $k ), function ( $u ) use ( $items ) { return isset( $items[ $u ] ); } ) ); $zs = mxkt_sonder_ids( $k ); if ( ! $ids && ! $zs ) { return ''; }
	$of = mxkt_ue_offen( $k ); $empf = mxkt_unt_empf( $k ); $rg = array( 'immer' => 0, 'testen' => 2, 'auswahl' => 3 ); $r = array(); $fest = 0;
	foreach ( $ids as $i => $u ) { $a = mxkt_unt_art( $k, $u ); if ( 'immer' === $a ) { $fest++; } $r[ $u ] = ( in_array( $u, $empf, true ) && 'immer' !== $a ? 1 : ( $rg[ $a ] ?? 2 ) ) * 100 + $i; }
	asort( $r ); $wahl = count( $ids ) - $fest; $z = array(); $dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	$zl = function ( $u ) use ( $k, $of, $empf ) { return '<div class="mxpl-w" id="mxue-' . esc_attr( $u ) . '" style="scroll-margin-top:90px">' . mxkt_uplan_zeile( $u, true ) . ( in_array( $u, $empf, true ) ? '<small style="display:block;margin:0 0 4px 30px;font-weight:700;color:#6b4f12!important;-webkit-text-fill-color:#6b4f12!important">⭐ Von ' . esc_html( mxkt_name() ) . ' empfohlen</small>' : '' ) . mxkt_uc_html( $u, true, mxkt_ue_info_html( $k, $u ), $of === $u ) . '</div>'; };
	foreach ( array_keys( $r ) as $u ) { $z[] = $zl( $u ); }
	$im = count( array_filter( array_intersect( $ids, mxkt_uplan_ids() ), function ( $u ) use ( $k ) { return 'immer' === mxkt_unt_art( $k, $u ); } ) ); // nur sagen, was wirklich im Plan steht
	$tx = $im ? ( 1 === $im ? 'Eine Übung ist fest und steht schon in deinem Plan.' : $im . ' Übungen sind fest und stehen schon in deinem Plan.' ) : ''; $ke = count( array_filter( $ids, function ( $u ) { return '' !== mxkt_kette_wartet( $u ); } ) ); if ( $ke ) { $tx .= ( $tx ? ' ' : '' ) . ( 1 === $ke ? 'Die nächste folgt von selbst.' : 'Die nächsten ' . $ke . ' folgen nacheinander von selbst.' ); }
	if ( $wahl ) { $tx .= ( $tx ? ' ' : '' ) . ( 1 === $wahl ? ( $fest ? 'Eine weitere kannst du dazunehmen.' : 'Nimm sie in deinen Plan, wenn du sie üben möchtest.' ) : ( $wahl > 3 ? 'Such dir am besten eine oder zwei' . ( $fest ? ' weitere' : '' ) . ' aus, die dich ansprechen.' : 'Nimm dazu, was dich anspricht.' ) ); }
	$zeig = count( $z ) > 6 ? max( 5, $fest ) : count( $z ); $rest = array_slice( $z, $zeig );
	$ro = '' !== $of && in_array( $of, array_slice( array_keys( $r ), $zeig ), true ); // die angetippte Übung nicht unter „Noch … zeigen“ verstecken
	return '<div class="mxpl-wahl" id="mxpl-wahl" style="background:#f3ead6!important;border:1px solid #d9b95f!important;border-radius:16px!important;padding:14px 16px!important;margin:0 0 10px!important;' . $dk . '"><b style="display:block;font-weight:800;font-size:1.05rem;' . $dk . '">🏋 Deine Übungen zu dieser Lektion</b>'
		. ( '' !== $tx ? '<p style="margin:8px 0 6px;' . $dk . '">' . esc_html( $tx ) . '</p>' : '' ) . '<div class="mxpl-voll">' . mxkt_uplan_voll_html() . '</div><div class="mxpl-neu">' . implode( '', array_slice( $z, 0, $zeig ) )
		. ( $rest ? '<details' . ( $ro ? ' open' : '' ) . '><summary style="cursor:pointer;font-weight:700;padding:10px 0;border-top:1px solid #e2daf5;' . $dk . '">Noch ' . ( 1 === count( $rest ) ? 'eine Übung' : count( $rest ) . ' Übungen' ) . ' zeigen</summary>' . implode( '', $rest ) . '</details>' : '' )
		. ( $zs ? '<b style="display:block;margin:12px 0 4px;' . $dk . '">💡 Deine Zusatzübungen mit ' . esc_html( mxkt_name() ) . '</b>' . implode( '', array_map( $zl, $zs ) ) : '' )
		. '</div>' . str_replace( '<button ', '<button style="display:block;width:100%;margin:12px 0 2px!important;padding:9px 14px!important;text-align:center;background:#d9b95f!important;border:1px solid #b8932f!important;border-radius:12px!important;font-weight:700;cursor:pointer;' . $dk . '" ', mxkt_zuklappen_knopf() ) . '</div>';
}
function mxkt_kap_html( $k ) {
	$items = mxkt_items(); $it = $items[ $k ] ?? null; if ( ! $it ) { return ''; }
	$nm = mxkt_name(); $d = mxkt_kap_lesen( $k ); $n = count( $d['teile'] ); $st = mxkt_kap_norm( $k, mxkt_kap_stand( $k ) ); $c = mxkt_chat( $k );
	$fertig = mxkt_kap_fertig( $k ); $gelesen = $fertig || mxkt_kap_gesehen( $k ); $adm = mxkt_kap_admin_lesen(); $u = mxkt_unt( $k );
	$begonnen = ! empty( $c ) || $st['t'] > 0 || $st['a'] > 0;
	$li = mxkt_kap_lese_idx( $k ); $pos = array_search( $st['t'], $li, true );
	$status = $fertig ? '✅ Lektion gelesen' . ( $u['ende'] ? ' · Unterricht beendet' : ' · Unterricht mit ' . $nm . ' freiwillig' ) : ( $gelesen ? '📖 Gelesen · Unterricht mit ' . $nm . ' freiwillig' : ( $begonnen ? ( false !== $pos ? '📖 Du liest gerade Teil ' . ( $pos + 1 ) . ' von ' . count( $li ) : '📖 Gelesen · Unterricht mit ' . $nm . ' freiwillig' ) : 'Neue Lektion' ) );
	$kf = 'color:#3b2a6a!important;-webkit-text-fill-color:#3b2a6a!important;opacity:1!important'; // seit 1.977.1: Farbe direkt am Text, die Kopfkarte ist hell
	$h = mxkt_kap_css() . mxkt_unt_css() . '<div class="mxk-card mxu-kopf" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 14px"><p class="mxu-st" style="margin:0;flex:1 1 180px;' . $kf . '">' . esc_html( $status ) . '</p>'
		. ( ( $nx = $fertig ? mxkt_kap_naechste( $k ) : null ) ? '<a class="mxk-btn mxu-wo" style="margin:0;padding:9px 16px" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $nx['id'] ) ) ) . '" title="' . esc_attr( $nx['titel'] ) . '">Weiter: ' . esc_html( preg_match( '/^\d+\.\d+/', (string) $nx['titel'], $nm2 ) ? 'Lektion ' . $nm2[0] : ( 'auswertung' === $nx['typ'] ? 'Auswertung' : $nx['titel'] ) ) . ' ›</a>' : '' ) . '</div>'; // seit 1.984.0: Titel steht nur noch oben, „Weiter“ gleich hier
	if ( ! $n ) { return $h . '<div class="mxk-card"><p>Der Lehrtext dieser Lektion ist noch nicht verfügbar.</p></div>'; }
	$ue = array_values( array_filter( mxkt_ue_der_lektion( $k ), function ( $x ) use ( $items ) { return isset( $items[ $x ] ); } ) ); $zf = $gelesen || $adm; $zs = mxkt_sonder_ids( $k );
	$auf = isset( $_GET['u'] ) || ( $gelesen && ! $fertig ) ? '' : ( $fertig ? '' : 'lt' );
	if ( '' !== mxkt_ue_offen( $k ) || ( $gelesen && isset( $_GET['u'] ) && ( $ue || $zs ) ) ) { $auf = 'ue'; } // offen nach Klick auf eine Übung (1.971.0) und gleich nach dem Lesen (1.985.0)
	$kach = array(
		'lt'  => array( '📖', 'Lehrtext', $gelesen ? 'Die ganze Lektion nachlesen' : ( $begonnen ? 'Hier liest du weiter' : 'Hier beginnt die Lektion' ) ),
		'zus' => array( '📝', 'Zusammenfassung', $zf ? 'Das Wichtigste kurz' : 'Steht hier nach dem Lesen' ),
		'ue'  => array( '🏋', 'Übungen', ( $ue ? ( 1 === count( $ue ) ? 'Eine Übung zu dieser Lektion' : count( $ue ) . ' Übungen zu dieser Lektion' ) : ( $zs ? '' : 'Keine eigenen Übungen' ) ) . ( $zs ? ( $ue ? ' · ' : '' ) . count( $zs ) . ' von ' . $nm : '' ) ),
	);
	// seit 1.952.1: Farben stehen direkt an den Kacheln, so kann keine andere Regel der Seite die Schrift dunkel färben
	$ws = 'color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;';
	$bs = 'background:linear-gradient(180deg,#1f1745,#0e0a25)!important;border:1px solid #b8932f!important;border-top:4px solid #d9b95f!important;border-radius:16px!important;box-shadow:none;' . $ws;
	$h .= '<div class="mxu-grid">'; foreach ( $kach as $p => $x ) { $h .= '<button type="button" class="mxu-t' . ( $auf === $p ? ' on' : '' ) . '" data-p="' . $p . '" aria-expanded="' . ( $auf === $p ? 'true' : 'false' ) . '" style="' . $bs . '"><span class="mxu-tt" style="' . $ws . 'font-weight:700;font-size:1rem">' . $x[0] . ' ' . esc_html( $x[1] ) . '</span><span class="mxu-td" style="' . $ws . 'font-weight:300;font-size:.8rem;opacity:.9">' . esc_html( $x[2] ) . '</span></button>'; } $h .= '</div>';
	// Lehrtext: vorlesen, solange die Lektion läuft, danach ganz nachlesen
	if ( $gelesen ) { $lt = mxkt_hell( '<div class="mxkap-lt">' . mxkt_kap_lehrtext( $k, $st ) . '</div>' . mxkt_zuklappen_knopf() ); }
	else { $lt = mxkt_kap_lesekarte( $k, $st, $begonnen ) . ( $adm ? mxkt_hell( '<details class="mxkap-d"><summary>📖 Ganzer Lehrtext <small class="mxkap-adm">Admin</small></summary><div class="mxkap-lt">' . mxkt_kap_lehrtext( $k, $st ) . '</div>' . mxkt_zuklappen_knopf() . '</details>' ) : '' ); }
	$zus = mxkt_hell( '<p style="margin:0 0 10px"><b>Darum geht es:</b> ' . esc_html( $it['text'] ) . '</p>' . ( $zf ? '<div class="mxkap-zus">' . mxkt_kap_zus_inhalt( $k ) . '</div>' . mxkt_zuklappen_knopf() : '<p style="margin:0">Die Zusammenfassung steht hier, sobald du die Lektion gelesen hast.</p>' ) );
	$uh = $ue || $zs ? mxkt_ue_wahl_html( $k ) : mxkt_hell( '<p style="margin:0">Zu dieser Lektion gehören keine eigenen Übungen. Deine laufenden Übungen findest du im Training.</p>' );
	foreach ( array( 'lt' => $lt, 'zus' => $zus, 'ue' => $uh ) as $p => $inh ) { $h .= '<div class="mxu-pan" id="mxu-p-' . $p . '"' . ( $auf === $p ? '' : ' hidden' ) . '>' . $inh . '</div>'; }
	$h .= mxkt_luna_html( $k, $gelesen, isset( $_GET['u'] ) || ( $gelesen && ! $u['ende'] && ! $u['start'] && ! mxkt_unt_alt_fertig( $k ) ) || ( $u['start'] && ! $u['ende'] ) );
	if ( $nx ) { $h .= '<a class="mxk-btn mxu-weiter" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $nx['id'] ) ) ) . '">Weiter: ' . esc_html( $nx['titel'] ) . ' ›</a>'; }
	return $h . mxkt_kacheln_js() . mxkt_unt_js( $k ) . mxkt_zuklappen_js() . mxkt_uplan_js() . mxkt_uc_js();
}

add_action( 'wp_ajax_mxkt_kap', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $items = mxkt_items();
	if ( ! mxkt_kap_ist( $k ) || ! isset( $items[ $k ] ) || ! mxkt_frei( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$op = sanitize_key( $_POST['op'] ?? '' ); $d = mxkt_kap_lesen( $k ); $n = count( $d['teile'] ); if ( ! $n ) { wp_send_json_error( 'Der Lehrtext ist noch nicht verfügbar.' ); }
	if ( 'weiter' !== $op ) { wp_send_json_error( 'Unbekannte Aktion.' ); }
	if ( mxkt_kap_gesehen( $k ) ) { // seit 1.973.0 ist eine gelesene Lektion auch geschafft
 wp_send_json_success( array( 'html' => '', 'ui' => '', 'pr' => '', 'ende' => true, 'go' => mxkt_url( array( 'v' => 'gespraech', 'k' => $k, 'u' => 1 ) ) ) ); }
	$st = mxkt_kap_norm( $k, mxkt_kap_stand( $k ) ); $c = mxkt_chat( $k ); $html = '';
	if ( ! $c ) { $c[] = array( 'r' => 's', 't' => 'Lektion begonnen', 'ts' => time() ); mxkt_chat_save( $k, $c ); }
	if ( $st['t'] >= $n ) { // alles gelesen: weiter zum Unterricht, abgeschlossen ist die Lektion erst nach dem Unterricht
		mxkt_kap_stand_save( $k, $st ); mxkt_kap_gesehen_set( $k );
		// seit 1.973.0: gelesen heißt geschafft, der Unterricht mit Luna ist freiwillig; die festen Übungen kommen gleich in den Übungsplan
		$pg = mxkt_prog(); if ( ! isset( $pg['done'][ $k ] ) ) { $pg['done'][ $k ] = array( 'ts' => time(), 'score' => null, 'res' => 'Gelesen am ' . wp_date( 'j.n.Y' ) . '.' ); mxkt_prog_save( $pg ); }
		if ( function_exists( 'mxkt_uplan_lektion_auf' ) ) { mxkt_uplan_lektion_auf( $k ); }
		wp_send_json_success( array( 'html' => '', 'ui' => '', 'pr' => '', 'ende' => true, 'go' => mxkt_url( array( 'v' => 'gespraech', 'k' => $k, 'u' => 1 ) ) ) );
	}
	$teil = $d['teile'][ $st['t'] ]; $ab = $teil['abschnitte'][ $st['a'] ] ?? null; if ( ! $ab ) { wp_send_json_error( 'Abschnitt nicht gefunden.' ); }
	$li = mxkt_kap_lese_idx( $k ); $pos = array_search( $st['t'], $li, true );
	if ( 0 === $st['a'] ) { $html .= '<div class="mxtf-step">Teil ' . ( (int) $pos + 1 ) . ' von ' . count( $li ) . ': ' . esc_html( mxkt_kap_teilname( $teil['titel'] ) ) . '</div>'; }
	// seit 1.978.0: pro Klick kommt der ganze Teil; wer vorher mitten in einem Teil aufgehört hat, bekommt den Rest davon
	$pr = mxkt_kap_kopfzeile( $k, $st );
	for ( $i = (int) $st['a']; $i < count( $teil['abschnitte'] ); $i++ ) { list( $text ) = mxkt_kap_vortrag( $k, $st['t'], $i ); $html .= mxkt_kap_blase_a( $text, $teil['abschnitte'][ $i ]['h'] ); }
	$st['a'] = 0; $st['t']++; $st = mxkt_kap_norm( $k, $st ); $html .= $st['t'] >= $n ? mxkt_kap_schluss_html( $k ) : mxkt_bubble( 'a', mxkt_kap_nachfrage( $k, (int) mxkt_kap_vor( $k, $st ) ) );
	mxkt_kap_stand_save( $k, $st );
	wp_send_json_success( array( 'html' => $html, 'ui' => mxkt_kap_ui( $k, $st, true ), 'pr' => $pr, 'ende' => false ) );
} );

// Lehrtexte und Zusammenfassungen (Kurs › Lehrtexte): jede Lektion lädt ihren Lehrtext erst beim Aufklappen
add_action( 'wp_ajax_mxkt_nl', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); if ( ! mxkt_kap_ist( $k ) || ! mxkt_frei( $k ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$o = mxkt_kap_lehrtext( $k, mxkt_kap_stand( $k ) );
	if ( '' !== $o ) { mxkt_les_merken( 'lt', $k ); }
	$ueh = mxkt_ue_der_lektion( $k ) ? '<h4 class="mxkap-nlq">🏋 Übungen dieser Lektion</h4>' . mxkt_unt_ue_html( $k ) : '';
	wp_send_json_success( array( 'html' => '' === $o ? '<p class="mxkap-zu">Sobald Luna dir diese Lektion vorgetragen hat, steht ihr Lehrtext hier.</p>' : '<div class="mxkap-nl"><div class="mxkap-lt">' . $o . '</div>' . $ueh . '</div>' ) );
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
			$z .= '<details class="mxkt-nll' . ( $ok ? '' : ' zu' ) . '"' . ( $ok && 'zus' === $art ? ' data-zus="' . esc_attr( $id ) . '"' : '' ) . '><summary>' . ( $ok ? '' : '🔒 ' ) . esc_html( $it['titel'] ) . '</summary><div class="mxkt-nli">' . ( $ok && 'lt' === $art && mxkt_kap_zus_frei( $id ) ? '<details class="mxkt-zusd"><summary>📝 Zusammenfassung der Lektion</summary><div class="mxkt-zusi">' . mxkt_kap_zus_inhalt( $id ) . '</div></details>' : '' ) . $body . ( $ok && 'lt' === $art && $adm ? mxkt_vs_feld( $id ) : '' ) . ( $ok ? mxkt_zuklappen_knopf() : '' ) . '</div></details>';
		}
		if ( ! $n ) { continue; } $alle += $n; $frei += $f;
		$o .= '<details class="mxlt-d"><summary><h3>' . esc_html( (string) $m['titel'] ) . ' <em style="font-style:normal;font-size:.8rem;color:#4a3a8a">· ' . $f . ' von ' . $n . '</em></h3></summary>' . $z . '</details>';
	}
	$kopf = 'zus' === $art ? '<p class="mxkt-nlh"><b>📝 Zusammenfassungen</b><span>Das Wichtigste jeder Lektion, Teil für Teil. ' . ( $adm ? 'Als Admin siehst du alle.' : 'Sie erscheinen, sobald du eine Lektion abgeschlossen hast.' ) . '</span></p>'
		: '<p class="mxkt-nlh"><b>📖 Nachlesen</b><span>Zu jeder Lektion der ganze Lehrtext und die Zusammenfassung. ' . ( $adm ? 'Als Admin siehst du alle vollständig.' : 'Du siehst alles, was Luna dir schon vorgetragen hat.' ) . '</span></p>';
	$js = 'lt' === $art ? '<script>(function(){if(window.mxktNl)return;window.mxktNl=1;document.addEventListener("toggle",function(e){var d=e.target;if(!d||!d.classList||!d.classList.contains("mxkt-nll")||!d.open)return;var b=d.querySelector(".mxkt-nlb");if(!b||b.getAttribute("data-ok"))return;b.setAttribute("data-ok","1");var f=new FormData();f.append("action","mxkt_nl");f.append("_ajax_nonce",' . wp_json_encode( wp_create_nonce( 'mxkt_chat' ) ) . ');f.append("k",b.getAttribute("data-k"));fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){b.innerHTML=r&&r.success?r.data.html:"<p class=\\"mxkap-zu\\">Der Lehrtext konnte gerade nicht geladen werden. Klappe die Lektion bitte noch einmal auf.</p>";if(!(r&&r.success))b.removeAttribute("data-ok")}).catch(function(){b.removeAttribute("data-ok");b.innerHTML="<p class=\\"mxkap-zu\\">Keine Verbindung. Klappe die Lektion bitte noch einmal auf.</p>"})},true)})();</script>' : '';
	$q = 'html body .mxkt.mxkt.mxkt .mxlt ';
	$css = '<style>' . $q . '{background:#ece6f9;border:1px solid #b7a9e3;border-top:4px solid #d9b95f;color:#1b1530;border-radius:16px;padding:18px 22px;margin:0 0 14px;box-sizing:border-box}' . $q . 'h3{margin:10px 0 6px;font-size:1.15rem;line-height:1.3;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . 'h3 em{color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}' . $q . 'summary{cursor:pointer}' . $q . '.mxlt-d>summary{list-style:none;display:flex;align-items:center;gap:8px;margin:0}' . $q . '.mxlt-d>summary::-webkit-details-marker{display:none}' . $q . '.mxlt-d>summary::after{content:"▾";margin-left:auto;color:#4a3a8a;transition:transform .15s}' . $q . '.mxlt-d[open]>summary::after{transform:rotate(180deg)}' . $q . '.mxlt-d{margin:0 0 8px}' . $q . '.mxlt-d>summary{padding:10px 14px;border-radius:12px;background:#ddd3f7;border:1px solid #c4b8ec}' . $q . '.mxlt-d>summary h3{margin:0;font-size:1.05rem}' . $q . '.mxlt-d[open]>summary{margin:0 0 8px}' . $q . '.mxkt-nlh,' . $q . '.mxkt-nlh b{color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . '.mxkt-nlh{margin:0 0 12px}' . $q . '.mxkt-nlh b{display:block;font-size:1.15rem;margin:0 0 4px}' . $q . '.mxkt-nlh span{display:block;font-size:.92rem;color:#4b4263!important;-webkit-text-fill-color:#4b4263!important}'
		. $q . '.mxkt-nll{margin:0 0 8px;padding:10px 14px;border:1px solid #d6cdf0;border-radius:14px;background:#fbf9ff}' . $q . '.mxkt-nll>summary{font-weight:700;font-size:1rem;line-height:1.35;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . '.mxkt-nll.zu>summary{opacity:.6}'
		. $q . '.mxkt-nli{padding:8px 0 2px}' . $q . '.mxkt-nli *{color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}' . $q . '.mxkt-zusd{margin:0 0 12px;border:1px solid #c4b8ec;border-radius:12px;background:#f6f2ff}' . $q . '.mxkt-zusd>summary{padding:10px;text-align:center;font-weight:700;font-size:.95rem;color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important}' . $q . '.mxkt-zusi{padding:4px 14px 6px}' . $q . '.mxkt-zuk{display:block;width:100%;margin:12px 0 2px;padding:10px;border:1px solid #c4b8ec;border-radius:12px;background:#ece6f9;color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important;font-weight:700;font-size:.95rem;cursor:pointer}' . $q . '.mxkap-zu{margin:4px 0;font-size:.9rem;opacity:.8}' . $q . '.mxkap-lt h4{margin:14px 0 4px;font-size:1.05rem}' . $q . '.mxkap-lt h5{margin:10px 0 2px;font-size:.95rem}' . $q . '.mxkap-lt p{margin:0 0 .7em;line-height:1.5}' . $q . '.mxkap-zt{margin:0 0 12px}' . $q . '.mxkap-zt b{display:block;margin:0 0 2px}' . $q . '.mxkap-zt p{margin:0 0 3px;line-height:1.45}' . $q . '.mxkap-zt small{display:block;font-size:.82rem;line-height:1.4;opacity:.75}</style>';
	$vs = 'lt' === $art && $adm;
	return mxkt_kap_css() . $css . ( $vs ? mxkt_vs_css() : '' ) . '<div class="mxlt">' . $kopf . ( $vs ? mxkt_vs_sammel() : '' ) . $o . '</div>' . $js . mxkt_zuklappen_js() . mxkt_les_js() . ( $vs ? mxkt_vs_js() : '' );
}
// Knopf am Ende eines aufgeklappten Textes: klappt zu und springt zurück zur Überschrift (vor allem fürs Handy)
function mxkt_zuklappen_knopf() { return '<button type="button" class="mxkt-zuk">▲ Zuklappen</button>'; }
function mxkt_zuklappen_js() {
	return '<script>(function(){if(window.mxktZuk)return;window.mxktZuk=1;document.addEventListener("click",function(e){var b=e.target&&e.target.closest?e.target.closest(".mxkt-zuk"):null;if(!b)return;e.preventDefault();var P=b.closest("details")?null:b.closest(".mxu-pan");if(P){P.hidden=true;var G=document.querySelector(".mxu-grid");document.querySelectorAll("button.mxu-t[data-p]").forEach(function(x){x.classList.remove("on");x.setAttribute("aria-expanded","false")});if(G){var g=G.getBoundingClientRect().top+window.pageYOffset-90;window.scrollTo({top:g<0?0:g,behavior:"smooth"})}return}var d=b.closest("details");if(!d)return;d.open=false;var s=d.querySelector("summary")||d;var y=s.getBoundingClientRect().top+window.pageYOffset-90;window.scrollTo({top:y<0?0:y,behavior:"smooth"})})})();</script>';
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

// =====================================================================
// Mein Übungsplan und Tagesgespräch mit Luna (seit 1.955.0)
// Jede laufende Übung steht nach Tageszeit im Plan und wird pro Tag abgehakt. Sind die Tage voll, ist sie geschafft.
// Das Tagesgespräch ersetzt den freien Einzelunterricht: Luna sieht den Plan und fragt, wie es lief.
// =====================================================================
function mxkt_uplan_ids() {
	$p = mxkt_prog(); $o = array();
	foreach ( mxkt_aktive() as $id => $it ) { if ( 'training' === $it['typ'] && ! isset( $p['done'][ $id ] ) ) { $o[] = $id; } }
	foreach ( mxkt_dauer_ids() as $id ) { if ( mxkt_dauer_laeuft( $id ) ) { $o[] = $id; } }
	return array_values( array_unique( $o ) );
}
// Seit 1.1000.0: Diese Übungen hören nicht auf, wenn ihre ersten Tage voll sind. Sie bleiben im Plan, bis man sie pausiert.
// Achtsamkeit steht jeden Tag oben, die vier aus Lektion 1.1 laufen nebenher (Probenacht zweimal pro Woche).
function mxkt_dauer_ids() { return array_merge( array( 'c0a' ), mxkt_uplan_neben() ); }
function mxkt_dauer_laeuft( $id ) {
	if ( ! in_array( $id, mxkt_dauer_ids(), true ) || ! isset( mxkt_items()[ $id ] ) ) { return false; } $p = mxkt_prog();
	return isset( $p['done'][ $id ] ) && 0 !== strpos( (string) ( $p['done'][ $id ]['res'] ?? '' ), 'Übersprungen' ) && ! in_array( $id, (array) ( $p['pause'] ?? array() ), true );
}
function mxkt_probenacht_ziel() { return 2; }
// Wie oft diese Woche geübt (Montag bis Sonntag, Gerätezeit)
function mxkt_uplan_woche( $id ) { $h = current_time( 'Y-m-d' ); $mo = gmdate( 'Y-m-d', strtotime( $h . ' 12:00 UTC' ) - ( (int) gmdate( 'N', strtotime( $h . ' 12:00 UTC' ) ) - 1 ) * DAY_IN_SECONDS ); $n = 0; foreach ( mxkt_item_log( $id ) as $d => $x ) { if ( (string) $d >= $mo && mxkt_tag_zaehlt( $id, $x ) ) { $n++; } } return $n; }
// Zählt die Übung heute in „x von y erledigt“? Was nur nebenher läuft, zählt erst, wenn es abgehakt ist
function mxkt_uplan_heute_pflicht( $id ) {
	if ( mxkt_ist_klar( $id ) ) { return false; } if ( in_array( mxkt_uplan_heute( $id ), array( 'ja', 'teil' ), true ) ) { return true; }
	return ! in_array( $id, mxkt_uplan_neben(), true );
}
// Traumtagebuch: heute einen Traum eingetragen (auch „Nichts erinnert“) oder im eigenen Heft geschrieben und abgehakt
function mxkt_tb_heute() { $d = current_time( 'Y-m-d' ); if ( ! empty( mxkt_log()[ $d ]['_tb'] ) ) { return 'heft'; } if ( ! function_exists( 'mxtr_t' ) ) { return ''; }
	static $c = array(); $u = get_current_user_id(); if ( ! isset( $c[ $u . $d ] ) ) { global $wpdb; $c[ $u . $d ] = false; foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $u, $d ) ) as $x ) { if ( ( $x->tag ?? '' ) === $d ) { $c[ $u . $d ] = true; break; } } } // auch Träume, die nicht mit Luna geteilt sind (nur ob, nicht was)
	return $c[ $u . $d ] ? 'traum' : ''; }
function mxkt_tb_setzen( $an ) { $d = current_time( 'Y-m-d' ); $l = mxkt_log(); if ( $an ) { $l[ $d ]['_tb'] = 1; } else { unset( $l[ $d ]['_tb'] ); if ( isset( $l[ $d ] ) && ! $l[ $d ] ) { unset( $l[ $d ] ); } } mxkt_log_save( $l ); }
function mxkt_tb_zeile() {
	$g = mxkt_tb_heute(); $dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;'; $gr = 'color:#4b4263!important;-webkit-text-fill-color:#4b4263!important;';
	$kn = 'display:inline-block;padding:6px 12px;border-radius:10px;cursor:pointer;font-size:.9rem;line-height:1.2;'; $gold = $kn . 'font-weight:700;background:#d9b95f!important;border:1px solid #b8932f!important;' . $dk; $leise = $kn . 'font-weight:600;background:transparent!important;border:1px solid #b7a9e3!important;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;';
	$ein = '<button type="button" data-wz="morgen" data-url="' . esc_attr( mxkt_url( array( 'v' => 'heute', 't' => 'morgen' ) ) ) . '" style="' . ( '' === $g ? $gold : $leise ) . '">📓 ' . ( 'traum' === $g ? 'Weiteren Traum eintragen' : 'Traum eintragen' ) . '</button>';
	$bt = $ein . ( '' === $g ? ' <button type="button" data-plan="ja" data-id="tb" style="' . $leise . '">✓ Im Heft notiert</button>' : ( 'heft' === $g ? ' <button type="button" data-plan="weg" data-id="tb" style="' . $leise . '">Zurücknehmen</button>' : '' ) );
	return '<div class="mxpl-w"><div class="mxpl-r" data-id="tb" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;padding:10px 0;border-top:1px solid #e2daf5;' . $dk . '"><span aria-hidden="true" style="font-size:1.05rem;' . $dk . '">' . ( '' === $g ? '☐' : '✅' ) . '</span><span aria-hidden="true" style="' . $dk . '">📓</span>'
		. '<div style="flex:1 1 200px;min-width:0"><b style="display:block;' . $dk . '">Traumtagebuch</b><small style="display:block;' . $gr . '">' . ( '' === $g ? 'Jeden Morgen, auch wenn es nur ein Wort ist' : 'Heute eingetragen' ) . '</small></div><div style="display:flex;gap:6px;flex-wrap:wrap">' . $bt . '</div></div></div>';
}
// Eine geschaffte Übung noch einmal üben: läuft wieder ab Tag 1, frühere Tage bleiben gespeichert
function mxkt_uplan_nochmal( $id ) {
	$h = current_time( 'Y-m-d' ); $p = mxkt_prog(); unset( $p['done'][ $id ] ); $p['ab'][ $id ] = $h; $p['start'][ $id ] = $h;
	$p['aktiv'] = array_values( array_unique( array_merge( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ) ); $p['pause'] = array_values( array_diff( (array) ( $p['pause'] ?? array() ), array( $id ) ) );
	$l = mxkt_log(); if ( isset( $l[ $h ][ $id ] ) ) { unset( $l[ $h ][ $id ] ); if ( ! $l[ $h ] ) { unset( $l[ $h ] ); } mxkt_log_save( $l ); } mxkt_prog_save( $p );
}
// Heute im Plan fertig geworden (seit 1.981.0): bleibt bis Mitternacht sichtbar und lässt sich zurücknehmen
function mxkt_uplan_heute_fertig( $id ) { return ( mxkt_prog()['done'][ $id ]['d'] ?? '' ) === current_time( 'Y-m-d' ); }
function mxkt_uplan_heute_ids() { $o = mxkt_uplan_ids(); $it = mxkt_items(); foreach ( mxkt_prog()['done'] as $id => $d ) { if ( isset( $it[ $id ] ) && 'training' === $it[ $id ]['typ'] && mxkt_uplan_heute_fertig( $id ) ) { $o[] = $id; } } return array_values( array_unique( $o ) ); }
// Seit 1.981.0: wie gut die Übung gewirkt hat (1 bis 5), Grundlage der Auswertung am Kapitelende
function mxkt_wirk_stufen() { return array( 5 => '5 · sehr gut', 4 => '4 · gut', 3 => '3 · mittel', 2 => '2 · wenig', 1 => '1 · gar nicht' ); }
function mxkt_wirk_wahl( $id, $w ) {
	$t = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	$h = '<label style="display:block;margin:8px 0 0;font-size:.92rem;font-weight:700;' . $t . '">Wie gut hat sie bei dir gewirkt?<select data-wirk="' . esc_attr( $id ) . '" style="display:block;width:100%;max-width:280px;min-height:44px;margin:4px 0 0;padding:8px 10px;border-radius:10px;border:1px solid #b8932f!important;background:#fffdf7!important;font:inherit;font-size:16px;font-weight:400;' . $t . '"><option value="">Bitte wählen …</option>';
	foreach ( mxkt_wirk_stufen() as $n => $l ) { $h .= '<option value="' . $n . '"' . ( $n === (int) $w ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
	return $h . '</select></label>';
}
function mxkt_wirk_setzen( $id, $w ) {
	$p = mxkt_prog(); if ( ! isset( $p['done'][ $id ] ) || ! isset( mxkt_wirk_stufen()[ $w ] ) ) { return false; }
	$p['done'][ $id ]['w'] = $w; $p['done'][ $id ]['res'] = preg_replace( '/ Wirkung: \d von 5\.$/u', '', (string) $p['done'][ $id ]['res'] ) . ' Wirkung: ' . $w . ' von 5.'; mxkt_prog_save( $p ); return true;
}
// Zählt dieser Eintrag? Klartraum-Übungen nur, wenn sie in einem Klartraum angewendet wurden
function mxkt_tag_zaehlt( $id, $x ) { if ( ! is_array( $x ) ) { return false; } return mxkt_ist_klar( $id ) ? 'ja' === ( $x['g'] ?? '' ) || 'gemacht' === ( $x['kl'] ?? '' ) : 'nein' !== ( $x['g'] ?? 'ja' ); }
function mxkt_uplan_tage( $id ) { $n = 0; foreach ( mxkt_item_log( $id ) as $x ) { if ( mxkt_tag_zaehlt( $id, $x ) ) { $n++; } } return $n; }
// Heute erledigt und heute dran, ohne die Übungen, die auf einen Klartraum warten
function mxkt_uplan_stand() { $n = array_diff( mxkt_uplan_heute_ids(), mxkt_klar_ids() ) ? 1 : 0; $f = $n && '' !== mxkt_tb_heute() ? 1 : 0; foreach ( mxkt_uplan_heute_ids() as $id ) { if ( ! mxkt_uplan_heute_pflicht( $id ) ) { continue; } $n++; if ( in_array( mxkt_uplan_heute( $id ), array( 'ja', 'teil' ), true ) ) { $f++; } } return array( $f, $n ); }
function mxkt_uplan_pause_ids() { $p = mxkt_prog(); $it = mxkt_items(); return array_values( array_filter( (array) ( $p['pause'] ?? array() ), function ( $id ) use ( $p, $it ) { return isset( $it[ $id ] ) && ( ! isset( $p['done'][ $id ] ) || in_array( $id, mxkt_dauer_ids(), true ) ) && ! in_array( $id, (array) ( $p['aktiv'] ?? array() ), true ); } ) ); }
// Seit 1.978.0: freundlicher Hinweis ab 5 laufenden Übungen. Was jeden Tag oder immer nebenher läuft, zählt nicht mit. Gesperrt wird nichts.
function mxkt_uplan_neben() { return array( 'e2p', 'k0e', 'k0s', 'k0b' ); }
function mxkt_uplan_viele() { $n = count( array_diff( mxkt_uplan_ids(), mxkt_dauer_ids(), mxkt_klar_ids() ) ); return $n >= 5 ? $n : 0; }
function mxkt_uplan_voll_html() {
	$n = mxkt_uplan_viele(); if ( ! $n ) { return ''; }
	return '<p style="margin:0 0 8px;padding:9px 12px;border-radius:12px;background:#fff7dc!important;border:1px solid #d9b95f;font-size:.92rem;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important">💛 Gerade laufen ' . $n . ' Übungen. Schließ am besten erst eine davon ab, bevor du eine neue dazunimmst. Oder leg eine mit „Pausieren“ zur Seite. Wenige Übungen, dafür regelmäßig, bringen dich weiter.</p>';
}
function mxkt_uplan_heute( $id ) { $x = mxkt_log()[ current_time( 'Y-m-d' ) ][ $id ] ?? null; if ( mxkt_ist_klar( $id ) ) { return mxkt_tag_zaehlt( $id, $x ) ? 'ja' : ''; } return is_array( $x ) ? (string) ( $x['g'] ?? 'ja' ) : ''; }
function mxkt_uplan_einheit( $it, $n ) { if ( mxkt_ist_klar( $it['id'] ?? '' ) ) { return 1 === $n ? 'Klartraum' : 'Klarträumen'; } $na = 'technik' === ( $it['art'] ?? '' ); return $na ? ( 1 === $n ? 'Nacht' : 'Nächten' ) : ( 1 === $n ? 'Tag' : 'Tagen' ); }
// Nach dem Unterricht: „Immer“ und Lunas Empfehlungen kommen in den Plan (ohne Einordnung alle Übungen der Lektion)
function mxkt_uplan_lektion_auf( $k ) {
	$p = mxkt_prog(); $it = mxkt_items(); $l = (array) ( $p['aktiv'] ?? array() ); $ids = mxkt_ue_der_lektion( $k );
	$em = mxkt_unt_empf( $k ); $hat = array_filter( $ids, function ( $x ) use ( $k ) { return '' !== mxkt_unt_art( $k, $x ); } );
	if ( $hat ) { $ids = array_values( array_filter( $ids, function ( $x ) use ( $k, $em ) { return 'immer' === mxkt_unt_art( $k, $x ) || in_array( $x, $em, true ); } ) ); }
	foreach ( $ids as $id ) { if ( isset( $it[ $id ] ) && ! isset( $p['done'][ $id ] ) && ! in_array( $id, $l, true ) && ! in_array( $id, (array) ( $p['pause'] ?? array() ), true ) ) { $l[] = $id; } }
	$p['aktiv'] = array_values( $l ); mxkt_prog_save( $p );
}
// Abhaken: ja = erledigt, nein = nicht heute, weg = zurücknehmen
function mxkt_uplan_setzen( $id, $w ) {
	$d = current_time( 'Y-m-d' ); $l = mxkt_log(); $alt = (array) ( $l[ $d ][ $id ] ?? array() );
	if ( 'weg' === $w ) { $rest = array_diff_key( $alt, array( 'g' => 1, 'n' => 1 ) ); if ( $rest ) { $l[ $d ][ $id ] = $rest; } else { unset( $l[ $d ][ $id ] ); if ( isset( $l[ $d ] ) && ! $l[ $d ] ) { unset( $l[ $d ] ); } } }
	else { $l[ $d ][ $id ] = array_merge( $alt, array( 'g' => $w ) ); $p = mxkt_prog(); if ( empty( $p['start'][ $id ] ) ) { $p['start'][ $id ] = $d; mxkt_prog_save( $p ); } }
	mxkt_log_save( $l );
	if ( 'weg' === $w && mxkt_uplan_heute_fertig( $id ) ) { $p = mxkt_prog(); unset( $p['done'][ $id ] ); $p['aktiv'] = array_values( array_unique( array_merge( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ) ); mxkt_prog_save( $p ); }
	$it = mxkt_items()[ $id ] ?? null; $n = mxkt_uplan_tage( $id );
	if ( $it && 'ja' === $w && ! isset( mxkt_prog()['done'][ $id ] ) && $n >= max( 1, (int) mxkt_tage_soll( $it ) ) ) {
		$p = mxkt_prog(); $p['done'][ $id ] = array( 'ts' => time(), 'score' => null, 'res' => mxkt_ist_klar( $id ) ? 'Geübt in ' . $n . ( 1 === $n ? ' Klartraum.' : ' Klarträumen.' ) : 'Geübt an ' . $n . ' ' . mxkt_uplan_einheit( $it, $n ) . '.', 'd' => $d );
		$p['aktiv'] = array_values( array_diff( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ); mxkt_prog_save( $p );
	}
}
// Eine Zeile: Abhaken, Name, Tag x von y; mit $neu auch „In meinen Übungsplan“ für Übungen, die noch nicht laufen
function mxkt_uplan_zeile( $id, $neu = false ) {
	$items = mxkt_items(); $it = $items[ $id ] ?? null; if ( ! $it ) { return ''; } $p = mxkt_prog();
	$soll = max( 1, (int) mxkt_tage_soll( $it ) ); $n = mxkt_uplan_tage( $id ); $g = mxkt_uplan_heute( $id ); $b = mxkt_ue_bereiche(); $z = mxkt_zeit( $id, $it );
	$name = ! empty( $it['eigen'] ) ? '💡 ' . $it['titel'] : mxkt_ue_kurzname( $id ); $tz = $b[ $z ][0] ?? '•';
	$kn = 'display:inline-block;padding:6px 12px;border-radius:10px;font-weight:700;cursor:pointer;font-size:.9rem;line-height:1.2;';
	$gold = $kn . 'background:#d9b95f!important;border:1px solid #b8932f!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	$leise = $kn . 'background:transparent!important;border:1px solid #b7a9e3!important;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;font-weight:600;';
	$dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;'; $gr = 'color:#4b4263!important;-webkit-text-fill-color:#4b4263!important;';
	$dauer = in_array( $id, mxkt_dauer_ids(), true ); $dfertig = $dauer && isset( $p['done'][ $id ] ); $wo = 'e2p' === $id ? mxkt_uplan_woche( $id ) : 0; $wt = 'e2p' === $id ? 'Diese Woche ' . min( $wo, 99 ) . ' von ' . mxkt_probenacht_ziel() . ' Nächten' : '';
	if ( $dfertig && in_array( $id, mxkt_uplan_pause_ids(), true ) ) {
		$st = '<small style="display:block;' . $gr . '">' . esc_html( 'Pausiert · schon ' . $n . ' Mal geübt' ) . '</small>'; $bt = '<button type="button" data-plan="auf" data-id="' . esc_attr( $id ) . '" style="' . $gold . '">▶ Weitermachen</button>';
	}
	elseif ( mxkt_dauer_laeuft( $id ) ) { // läuft immer weiter
		$ok_ = 'ja' === $g || 'teil' === $g; $voll = 'e2p' === $id && $wo >= mxkt_probenacht_ziel();
		$st = '<small style="display:block;' . $gr . '">' . esc_html( ( '' !== $wt ? $wt . ( $voll && ! $ok_ ? ' ✓ Heute darfst du durchschlafen' : '' ) : 'Läuft immer weiter · schon ' . $n . ' Mal geübt' ) . ( $ok_ ? ' · heute erledigt' : ( 'nein' === $g ? ' · heute nicht' : '' ) ) ) . '</small>';
		$bt = $ok_ ? '<button type="button" data-plan="weg" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Zurücknehmen</button>'
			: '<button type="button" data-plan="ja" data-id="' . esc_attr( $id ) . '" style="' . ( $voll ? $leise : $gold ) . '">✓ Erledigt</button> <button type="button" data-plan="pause" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Pausieren</button>';
	}
	elseif ( isset( $p['done'][ $id ] ) ) { $st = '<small style="display:block;' . $gr . '">✅ Geschafft · ' . esc_html( (string) ( $p['done'][ $id ]['res'] ?? '' ) ) . '</small>' . ( empty( $p['done'][ $id ]['w'] ) && ! isset( $p['done'][ $id ]['score'] ) && 0 !== strpos( (string) ( $p['done'][ $id ]['res'] ?? '' ), 'Übersprungen' ) ? mxkt_wirk_wahl( $id, 0 ) : '' ); $bt = mxkt_uplan_heute_fertig( $id ) ? '<button type="button" data-plan="weg" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Zurücknehmen</button>' : ( $neu && 0 !== strpos( (string) ( $p['done'][ $id ]['res'] ?? '' ), 'Übersprungen' ) ? '<button type="button" data-plan="nochmal" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">↻ Noch einmal üben</button>' : '' ); }
	elseif ( '' !== ( $vor = mxkt_kette_wartet( $id ) ) ) { // seit 1.982.0: folgt von selbst auf die vorige Übung
		$st = '<small style="display:block;' . $gr . '">' . esc_html( ( isset( $p['done'][ $vor ] ) ? 'Startet morgen von selbst' : 'Startet von selbst nach „' . mxkt_ue_kurzname( $vor ) . '“' ) ) . '</small>'; $bt = '';
	}
	elseif ( in_array( $id, mxkt_uplan_pause_ids(), true ) ) {
		$st = '<small style="display:block;' . $gr . '">' . esc_html( 'Pausiert · ' . $n . ' von ' . $soll . ' ' . mxkt_uplan_einheit( $it, $soll ) . ' geschafft' ) . '</small>';
		$bt = '<button type="button" data-plan="auf" data-id="' . esc_attr( $id ) . '" style="' . $gold . '">▶ Weitermachen</button>';
	}
	elseif ( ! in_array( $id, mxkt_uplan_ids(), true ) ) {
		$st = '<small style="display:block;' . $gr . '">' . esc_html( ( $b[ $z ][1] ?? '' ) . ' · ' . mxkt_ue_dauer( $it ) ) . '</small>';
		$bt = $neu ? '<button type="button" data-plan="auf" data-id="' . esc_attr( $id ) . '" style="' . $gold . '">＋ In meinen Übungsplan</button>' : '';
	} elseif ( mxkt_ist_klar( $id ) ) {
		$st = '<small style="display:block;' . $gr . '">' . esc_html( $n . ' von ' . $soll . ' ' . mxkt_uplan_einheit( $it, $soll ) . ( 'ja' === $g ? ' · heute eingetragen' : '' ) ) . '</small>';
		$bt = 'ja' === $g ? '<button type="button" data-plan="weg" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Zurücknehmen</button>'
			: '<button type="button" data-plan="ja" data-id="' . esc_attr( $id ) . '" style="' . $gold . '">' . ( in_array( $id, array( 'n1', 'n2' ), true ) ? '✓ Nach dem Klartraum gemacht' : '✓ Im Klartraum gemacht' ) . '</button>' . ( $neu ? ' <button type="button" data-plan="pause" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Pausieren</button>' : '' );
	} else {
		$tag = min( $soll, $n + ( '' === $g || 'nein' === $g ? 1 : 0 ) );
		$st = '<small style="display:block;' . $gr . '">' . esc_html( ucfirst( 'technik' === $it['art'] ? 'Nacht' : 'Tag' ) . ' ' . $tag . ' von ' . $soll . ( '' !== $wt ? ' · ' . $wt : '' ) . ( 'nein' === $g ? ' · heute nicht' : ( 'ja' === $g || 'teil' === $g ? ' · heute erledigt' : '' ) ) ) . '</small>'; $nach = array_search( $id, mxkt_ketten(), true ); if ( $nach && in_array( $nach, (array) ( $p['aktiv'] ?? array() ), true ) ) { $st .= '<small style="display:block;' . $gr . '">Danach kommt von selbst: ' . esc_html( mxkt_ue_kurzname( $nach ) ) . '</small>'; }
		$bt = ( 'ja' === $g || 'teil' === $g ) ? '<button type="button" data-plan="weg" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Zurücknehmen</button>'
			: '<button type="button" data-plan="ja" data-id="' . esc_attr( $id ) . '" style="' . $gold . '">✓ Erledigt</button>' . ( 'nein' === $g ? '' : ' <button type="button" data-plan="nein" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Nicht heute</button>' )
				. ( $neu || mxkt_uplan_viele() ? ' <button type="button" data-plan="pause" data-id="' . esc_attr( $id ) . '" style="' . $leise . '">Pausieren</button>' : '' );
	}
	$ok = ( isset( $p['done'][ $id ] ) && ! $dauer ) || 'ja' === $g || 'teil' === $g;
	return '<div class="mxpl-r" data-id="' . esc_attr( $id ) . '" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;padding:10px 0;border-top:1px solid #e2daf5;' . $dk . '">'
		. '<span aria-hidden="true" style="font-size:1.05rem;' . $dk . '">' . ( $ok ? '✅' : '☐' ) . '</span><span aria-hidden="true" style="' . $dk . '">' . ( mxkt_ist_klar( $id ) ? '✨' : $tz ) . '</span>'
		. '<div style="flex:1 1 200px;min-width:0"><b style="display:block;' . $dk . '">' . esc_html( $name ) . '</b>' . $st . '</div><div style="display:flex;gap:6px;flex-wrap:wrap">' . $bt . '</div></div>';
}
// Werkzeug zur Übung (Klang, Labor, Szenen): öffnet sich im Training, dort ohne Seitenwechsel
function mxkt_uplan_werkzeug( $id ) {
	$w = array( 'k0e' => array( 'labor2', 'Einschlaf-Labor öffnen' ), 'k0s' => array( 'spur', 'Nachtspur öffnen' ), 'k0b' => array( 'beats', 'Klänge öffnen' ), 'c0b' => array( 'probe', 'Traumprobe öffnen' ) )[ $id ] ?? null; if ( ! $w ) { return ''; }
	return '<button type="button" data-wz="' . $w[0] . '" data-url="' . esc_attr( mxkt_url( array( 'v' => 'heute', 't' => $w[0] ) ) ) . '" style="display:inline-block;margin:0 0 8px 30px;padding:7px 12px;border-radius:10px;background:#fffdf7!important;border:1px solid #b8932f!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;font:inherit;font-size:.88rem;font-weight:700;cursor:pointer">🧰 ' . esc_html( $w[1] ) . '</button>';
}
function mxkt_uplan_html() {
	$ids = mxkt_uplan_heute_ids(); $items = mxkt_items(); $b = mxkt_ue_bereiche(); $grp = array(); $klar = array(); $pz = mxkt_uplan_pause_ids(); list( $fertig, $dran ) = mxkt_uplan_stand();
	foreach ( $ids as $id ) { if ( mxkt_ist_klar( $id ) ) { $klar[] = $id; } elseif ( 'c0a' === $id ) { $grp['taeglich'][] = $id; } elseif ( in_array( $id, mxkt_uplan_neben(), true ) ) { $grp['neben'][] = $id; } else { $grp[ mxkt_zeit( $id, $items[ $id ] ) ][] = $id; } }
	$dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;'; $gr = 'color:#4b4263!important;-webkit-text-fill-color:#4b4263!important;';
	$kopf = function ( $t, $u = '' ) use ( $dk, $gr ) { return '<p style="margin:14px 0 0;font-weight:800;' . $dk . '">' . esc_html( $t ) . '</p>' . ( '' !== $u ? '<p style="margin:2px 0 4px;font-size:.88rem;' . $gr . '">' . esc_html( $u ) . '</p>' : '' ); };
	// seit 1.982.0: „So geht die Übung“ steht bei jeder Übung direkt im Plan
	$zeile = function ( $id ) { return '<div class="mxpl-w">' . mxkt_uplan_zeile( $id ) . ( isset( mxkt_prog()['done'][ $id ] ) && ! mxkt_dauer_laeuft( $id ) ? '' : mxkt_uplan_werkzeug( $id ) . mxkt_uc_html( $id, true ) ) . '</div>'; };
	$o = '<p style="margin:0 0 2px;font-size:1.15rem;font-weight:800;' . $dk . '">📋 Mein Übungsplan</p><p style="margin:0 0 8px;font-size:.88rem;' . $gr . '">Heute, ' . esc_html( wp_date( 'l, j. F' ) ) . ( $dran ? ' · ' . $fertig . ' von ' . $dran . ' erledigt' : '' ) . '</p>';
	$o .= mxkt_uplan_voll_html();
	$o .= $kopf( '⭐ Jeden Tag' ) . mxkt_tb_zeile() . implode( '', array_map( $zeile, $grp['taeglich'] ?? array() ) );
	if ( ! array_intersect_key( $grp, array( 'morgen' => 1, 'tag' => 1, 'abend' => 1, 'nacht' => 1 ) ) ) { // keine laufende Lektionsübung: gleich zur nächsten Lektion
		$nz = null; foreach ( mxkt_kap_ids() as $x ) { if ( ! mxkt_kap_gesehen( $x ) && isset( $items[ $x ] ) ) { $nz = $items[ $x ]; break; } } $neuling = $nz && 'l1_1' === $nz['id'];
		$o .= '<p style="margin:12px 0 8px;' . $dk . '">' . ( $neuling ? 'Deine Übungen kommen von selbst hierher, sobald du die erste Lektion gelesen hast.' : 'Gerade läuft keine Übung aus einer Lektion. Mit der nächsten Lektion kommen neue dazu.' ) . '</p>'
			. ( $nz ? '<a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $nz['id'] ) ) ) . '" style="display:inline-block;margin:0 0 6px;padding:10px 16px;border-radius:12px;background:#d9b95f!important;border:1px solid #b8932f!important;font-weight:700;text-decoration:none!important;' . $dk . '">▶ ' . ( $neuling ? 'Erste Lektion beginnen' : 'Weiter mit ' . esc_html( $nz['titel'] ) ) . '</a>' : '' );
	}
	foreach ( array( 'morgen', 'tag', 'abend', 'nacht' ) as $z ) { if ( empty( $grp[ $z ] ) ) { continue; } $o .= $kopf( ( $b[ $z ][0] ?? '' ) . ' ' . ( $b[ $z ][1] ?? '' ) ) . implode( '', array_map( $zeile, $grp[ $z ] ) ); }
	if ( ! empty( $grp['neben'] ) ) { $o .= $kopf( '🌙 Läuft nebenher', 'Kein Muss für jeden Tag. Die Probenacht zweimal pro Woche, am besten vor einem freien Morgen.' ) . implode( '', array_map( $zeile, $grp['neben'] ) ); }
	if ( $klar ) { $o .= $kopf( '✨ Im nächsten Klartraum', 'Diese Übungen warten auf dich, bis du klar träumst. Lies sie dir gern jetzt schon durch.' ) . implode( '', array_map( $zeile, $klar ) ); }
	if ( $pz ) { $o .= $kopf( '⏸ Pausiert', 'Deine geübten Tage bleiben erhalten.' ) . implode( '', array_map( $zeile, $pz ) ); }
	return $o;
}
// --- Tagesgespräch ---
function mxkt_tagg_alle() { $t = get_user_meta( get_current_user_id(), 'mxkl_tagg', true ); return is_array( $t ) ? $t : array(); }
function mxkt_tagg( $d = '' ) { $d = '' !== $d ? $d : current_time( 'Y-m-d' ); $t = mxkt_tagg_alle(); return isset( $t[ $d ] ) && is_array( $t[ $d ] ) ? $t[ $d ] + array( 'm' => array(), 'fm' => 0 ) : array( 'm' => array(), 'fm' => 0 ); }
function mxkt_tagg_save( $x ) { $t = mxkt_tagg_alle(); $x['m'] = array_slice( (array) $x['m'], -80 ); $t[ current_time( 'Y-m-d' ) ] = $x; ksort( $t ); $t = array_slice( $t, -14, null, true ); update_user_meta( get_current_user_id(), 'mxkl_tagg', $t ); }
// Die zuletzt gelesene Lektion der neuen Kapitel (für Zusatzübungen aus dem Tagesgespräch)
function mxkt_tagg_lek() { $l = ''; foreach ( mxkt_kap_ids() as $k ) { if ( mxkt_kap_gesehen( $k ) || mxkt_kap_fertig( $k ) ) { $l = $k; } } return $l; }
function mxkt_tagg_auftakt() {
	list( $f, $n ) = mxkt_uplan_stand(); if ( ! $n ) { return 'Schön, dass du da bist. Heute steht keine Übung an. Erzähl mir, wie es dir mit deinen Träumen geht, oder was dich zum Kurs beschäftigt.'; }
	return 'Schön, dass du da bist. Heute hast du ' . $f . ' von ' . $n . ( 1 === $n ? ' Übung' : ' Übungen' ) . ' abgehakt. ' . ( 1 === $n ? 'Wie ist sie' : 'Wie sind sie' ) . ' gelaufen? Erzähl mir auch, was schwer war oder ob neue Fragen zu Theorie, Technik, Blockaden oder Ängsten aufgetaucht sind.';
}
function mxkt_tagg_planstand() {
	$items = mxkt_items(); $b = mxkt_ue_bereiche(); $o = '';
	foreach ( mxkt_uplan_ids() as $id ) { $it = $items[ $id ]; $g = mxkt_uplan_heute( $id ); $soll = max( 1, (int) mxkt_tage_soll( $it ) ); $l7 = 0; $grenze = wp_date( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -6 days' ) );
		foreach ( mxkt_item_log( $id ) as $d => $x ) { if ( $d >= $grenze && mxkt_tag_zaehlt( $id, $x ) ) { $l7++; } }
		$o .= '- ' . $id . ' | ' . ( ! empty( $it['eigen'] ) ? 'Zusatzübung: ' . $it['titel'] : mxkt_ue_name( $id ) ) . ' | ' . ( mxkt_ist_klar( $id ) ? 'erst im nächsten Klartraum möglich, nicht als Versäumnis ansprechen' : ( $b[ mxkt_zeit( $id, $it ) ][1] ?? '' ) ) . ' | ' . ( mxkt_dauer_laeuft( $id ) ? 'Dauerübung, läuft immer weiter, bisher ' . mxkt_uplan_tage( $id ) . ' Mal geübt' : 'geübt ' . mxkt_uplan_tage( $id ) . ' von ' . $soll ) . ( 'e2p' === $id ? ' (gedacht sind 2 Nächte pro Woche, diese Woche ' . mxkt_uplan_woche( $id ) . ')' : '' ) . ' | heute: ' . ( 'ja' === $g || 'teil' === $g ? 'erledigt' : ( 'nein' === $g ? 'nicht heute' : ( mxkt_ist_klar( $id ) ? 'wartet auf einen Klartraum' : 'noch offen' ) ) ) . ' | letzte 7 Tage: ' . $l7 . "\n"; }
	$pz = ''; foreach ( (array) ( mxkt_prog()['pause'] ?? array() ) as $id ) { if ( isset( $items[ $id ] ) ) { $pz .= '- ' . $id . ' | ' . mxkt_ue_name( $id ) . "\n"; } }
	return array( $o, $pz );
}
function mxkt_tagg_prompt() {
	list( $plan, $pz ) = mxkt_tagg_planstand(); $nm = mxkt_name(); $plan = 'tb | Traumtagebuch | Morgens | jeden Tag, ohne Ende | heute: ' . ( '' === mxkt_tb_heute() ? 'noch offen' : 'eingetragen' ) . "\n" . $plan;
	$frei = ''; foreach ( mxkt_kap_ids() as $k ) { if ( ! ( mxkt_kap_gesehen( $k ) || mxkt_kap_fertig( $k ) ) ) { continue; } foreach ( mxkt_ue_der_lektion( $k ) as $id ) { if ( ! in_array( $id, mxkt_uplan_ids(), true ) && ! isset( mxkt_prog()['done'][ $id ] ) && '' === mxkt_kette_wartet( $id ) ) { $frei .= '- ' . $id . ' | ' . mxkt_ue_name( $id ) . "\n"; } } }
	return "\n\nTAGESGESPRÄCH: Ihr führt das tägliche Gespräch über ihren Übungsplan, wie im Einzelunterricht bei einer guten Lehrerin. Frag, wie die Übungen gelaufen sind (nenne sie beim Namen), was schwer war, und ob neue Fragen zu Theorie, Technik, Blockaden oder Ängsten aufgetaucht sind. Geh auf jede Antwort ein, eine Frage pro Nachricht, höchstens sechs Sätze. Gib zum Schluss einen kleinen Tipp für morgen. Es gibt keine feste Länge, die Person entscheidet. Kommt ein Thema, das später im Kurs ausführlich kommt, beantworte kurz, was jetzt hilft, und sag, dass ihr es später noch ausführlich behandelt."
		. "\n\nIHR ÜBUNGSPLAN HEUTE (id | Übung | Tageszeit | Fortschritt | heute | letzte 7 Tage):\n" . ( '' !== $plan ? $plan : "(gerade keine Übung)\n" )
		. ( '' !== $pz ? "\nPAUSIERT:\n" . $pz : '' ) . ( '' !== $frei ? "\nWEITERE ÜBUNGEN AUS GELESENEN LEKTIONEN (noch nicht im Plan):\n" . $frei : '' )
		. "\nPLAN ÄNDERN: Will sie eine Übung pausieren oder eine andere dazunehmen, frag zuerst nach. Erst wenn sie zustimmt, schreibe am Ende deiner Antwort eine Zeile [[PAUSE: id]] oder [[START: id]] mit einer id aus den Listen oben, und sag ihr, dass der Plan jetzt angepasst ist."
		. ( '' !== mxkt_startbild() ? "\n\nSTARTBILD DER PERSON:\n" . mxkt_startbild() : '' )
		. "\n\nREGELN: Widersprich dem Lehrtext nicht. Erzählst du ein Erlebnis von uns, nenne keinen Namen, sondern sag „einer von uns“. Erwähne keine Beweise, Belege, Hypothesen oder Zweifel und sprich nie von „der Matrixxer-Lehre“ oder „unserer Lehre“. Schreibe nie „Teilnehmer beschreiben“, „viele berichten“ oder Ähnliches, du sprichst aus Sicht von Nicki & Jonathan („aus unserer Erfahrung“). Erfinde keine Studien, Zahlen oder Namen. Keine anderen Befehle in doppelten eckigen Klammern als die Zeilen für den Plan und für eine Zusatzübung."
		. mxkt_unt_sonder_text() . mxkt_unt_angst();
}
// [[PAUSE: id]] und [[START: id]] aus der Antwort lösen
function mxkt_tagg_planaktion( $t ) {
	$t = (string) $t; $info = '';
	if ( preg_match( '/\[\[\s*PAUSE\s*:\s*([a-z0-9_]+)\s*\]\]/u', $t, $m ) && in_array( $m[1], mxkt_uplan_ids(), true ) ) {
		$p = mxkt_prog(); $p['aktiv'] = array_values( array_diff( (array) ( $p['aktiv'] ?? array() ), array( $m[1] ) ) ); $p['pause'] = array_values( array_unique( array_merge( (array) ( $p['pause'] ?? array() ), array( $m[1] ) ) ) ); mxkt_prog_save( $p );
		$info .= '<div class="mxtf-step">⏸ Pausiert: ' . esc_html( mxkt_ue_name( $m[1] ) ) . '</div>';
	}
	if ( preg_match( '/\[\[\s*START\s*:\s*([a-z0-9_]+)\s*\]\]/u', $t, $m ) ) {
		$id = $m[1]; $items = mxkt_items(); $lk = mxkt_ue_lek( $id ); $p = mxkt_prog();
		if ( isset( $items[ $id ] ) && 'training' === $items[ $id ]['typ'] && ( ! isset( $p['done'][ $id ] ) || in_array( $id, mxkt_dauer_ids(), true ) ) && '' === mxkt_kette_wartet( $id ) && ( ! empty( $items[ $id ]['eigen'] ) || ( '' !== $lk && ( mxkt_kap_gesehen( $lk ) || mxkt_kap_fertig( $lk ) ) ) ) ) {
			if ( ! isset( $p['done'][ $id ] ) ) { $p['aktiv'] = array_values( array_unique( array_merge( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ) ); } $p['pause'] = array_values( array_diff( (array) ( $p['pause'] ?? array() ), array( $id ) ) ); mxkt_prog_save( $p );
			$info .= '<div class="mxtf-step">▶ Neu in deinem Plan: ' . esc_html( mxkt_ue_name( $id ) ) . '</div>';
		}
	}
	return array( trim( (string) preg_replace( '/\[\[\s*(PAUSE|START)\s*:[^\]]*\]\]/u', '', $t ) ), $info );
}
function mxkt_tagg_ui( $x ) {
	return '<div class="mxkap-ui"><textarea id="mxtg-q" maxlength="3000" placeholder="Wie lief es heute? …"></textarea><div class="mxkap-bt"><button type="button" class="mxk-btn" data-tg="senden">Senden</button>' . ( $x['m'] ? '<button type="button" class="mxk-btn mxk-btn2" data-tg="ende">Gespräch beenden</button>' : '' ) . '</div></div>';
}
function mxkt_tagg_html() {
	$x = mxkt_tagg(); $nm = mxkt_name();
	$h = '<details class="mxk-card mxu-unt" id="mxtg"' . ( $x['m'] ? ' open' : '' ) . '><summary><b>💬 Tagesgespräch mit ' . esc_html( $nm ) . '</b><small>Wie lief es heute mit deinen Übungen? Kostet Gesprächszeit</small></summary><div class="mxu-ub"><div class="mxtf-chat mxu-chat" id="mxtg-chat">'
		. mxkt_bubble( 'a', mxkt_tagg_auftakt() );
	foreach ( (array) $x['m'] as $m ) { $h .= mxkt_bubble( 'u' === ( $m['r'] ?? '' ) ? 'u' : 'a', (string) ( $m['t'] ?? '' ) ); }
	return $h . '</div><div id="mxtg-ui" class="mxu-ui">' . mxkt_tagg_ui( $x ) . '</div></div></details>';
}
add_action( 'wp_ajax_mxkt_tagg', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$op = sanitize_key( $_POST['op'] ?? '' ); $x = mxkt_tagg();
	if ( 'ende' === $op ) {
		$neu = array_slice( (array) $x['m'], (int) $x['fm'] ); $x['fm'] = count( (array) $x['m'] ); mxkt_tagg_save( $x );
		if ( count( $neu ) >= 2 && function_exists( 'mxkt_ged_update' ) ) { mxkt_ged_update( 'Tagesgespräch', $neu ); }
		wp_send_json_success( array( 'html' => '<div class="mxtf-step">Gespräch beendet. ' . esc_html( mxkt_name() ) . ' hat sich das Wichtige gemerkt. Morgen geht es weiter.</div>', 'ui' => mxkt_tagg_ui( $x ), 'plan' => mxkt_uplan_html() ) );
	}
	if ( 'senden' !== $op ) { wp_send_json_error( 'Unbekannte Aktion.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 3000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$msgs = array( array( 'role' => 'assistant', 'content' => mxkt_tagg_auftakt() ) ); foreach ( array_slice( (array) $x['m'], -24 ) as $m ) { $msgs[] = array( 'role' => 'u' === ( $m['r'] ?? '' ) ? 'user' : 'assistant', 'content' => (string) $m['t'] ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$lt3 = mxkt_system_teile( '', true ); $lt3[2] = ( '' !== trim( $lt3[1] ) ? "\n\n" : '' ) . $lt3[2] . mxkt_tagg_prompt();
	$r = mxw_claude( array( $lt3, '' ), $msgs, 1400, 'klartraum' );
	if ( ! is_array( $r ) || empty( $r[0] ) ) { wp_send_json_error( is_array( $r ) ? (string) ( $r[1] ?? 'Das hat leider nicht geklappt.' ) : 'Das hat leider nicht geklappt.' ); }
	list( $a, $info ) = mxkt_tagg_planaktion( (string) $r[1] ); list( $a, $sonder ) = mxkt_sonder_aus( $a, mxkt_tagg_lek() ); $a = trim( (string) preg_replace( '/\[\[[^\]]*\]\]/u', '', $a ) );
	$x['m'][] = array( 'r' => 'u', 't' => $q, 'ts' => time() ); $x['m'][] = array( 'r' => 'a', 't' => $a, 'ts' => time() );
	if ( count( $x['m'] ) - (int) $x['fm'] >= 12 && function_exists( 'mxkt_ged_update' ) ) { mxkt_ged_update( 'Tagesgespräch', array_slice( $x['m'], (int) $x['fm'] ) ); $x['fm'] = count( $x['m'] ); }
	mxkt_tagg_save( $x );
	wp_send_json_success( array( 'html' => mxkt_bubble( 'a', $a ) . $info . mxkt_sonder_hinweis( (string) $sonder ), 'ui' => mxkt_tagg_ui( $x ), 'plan' => mxkt_uplan_html() ) );
} );
add_action( 'wp_ajax_mxkt_uplan', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$id = sanitize_key( $_POST['id'] ?? '' ); $w = sanitize_key( $_POST['w'] ?? '' ); $items = mxkt_items();
	if ( 'tb' === $id && in_array( $w, array( 'ja', 'weg' ), true ) ) { mxkt_tb_setzen( 'ja' === $w ); wp_send_json_success( array( 'row' => '', 'plan' => mxkt_uplan_html(), 'voll' => mxkt_uplan_voll_html() ) ); }
	if ( ! isset( $items[ $id ] ) || 'training' !== $items[ $id ]['typ'] ) { wp_send_json_error( 'Übung nicht gefunden.' ); }
	if ( 'auf' === $w && '' !== mxkt_kette_wartet( $id ) ) { wp_send_json_error( 'Diese Übung startet von selbst, sobald „' . mxkt_ue_kurzname( mxkt_kette_wartet( $id ) ) . '“ geschafft ist.' ); }
	if ( 'auf' === $w ) {
		$p = mxkt_prog(); if ( isset( $p['done'][ $id ] ) && in_array( $id, mxkt_dauer_ids(), true ) ) { $p['pause'] = array_values( array_diff( (array) ( $p['pause'] ?? array() ), array( $id ) ) ); mxkt_prog_save( $p ); }
		if ( ! isset( $p['done'][ $id ] ) ) { $p['aktiv'] = array_values( array_unique( array_merge( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ) ); $p['pause'] = array_values( array_diff( (array) ( $p['pause'] ?? array() ), array( $id ) ) ); mxkt_prog_save( $p ); }
	} elseif ( 'nochmal' === $w ) {
		if ( ! isset( mxkt_prog()['done'][ $id ] ) ) { wp_send_json_error( 'Diese Übung läuft schon.' ); } mxkt_uplan_nochmal( $id );
	} elseif ( 'pause' === $w ) { // zur Seite legen, die geübten Tage bleiben erhalten
		$p = mxkt_prog(); $p['aktiv'] = array_values( array_diff( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) ); $p['pause'] = array_values( array_unique( array_merge( (array) ( $p['pause'] ?? array() ), array( $id ) ) ) ); mxkt_prog_save( $p );
	} elseif ( in_array( $w, array( 'ja', 'nein', 'weg' ), true ) ) {
		if ( ! in_array( $id, mxkt_uplan_ids(), true ) && ! ( 'weg' === $w && mxkt_uplan_heute_fertig( $id ) ) ) { wp_send_json_error( 'Diese Übung läuft gerade nicht in deinem Plan.' ); }
		mxkt_uplan_setzen( $id, $w );
	} elseif ( 'wirk' === $w ) {
		if ( ! mxkt_wirk_setzen( $id, (int) ( $_POST['v'] ?? 0 ) ) ) { wp_send_json_error( 'Bitte wähle eine Stufe von 1 bis 5.' ); }
		$rm = sanitize_key( $_POST['rang'] ?? '' ); if ( '' !== $rm ) { wp_send_json_success( array( 'row' => mxkt_uplan_zeile( $id, true ), 'plan' => mxkt_uplan_html(), 'rang' => mxkt_rangliste_html( $rm ) ) ); }
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	wp_send_json_success( array( 'row' => mxkt_uplan_zeile( $id, true ), 'plan' => mxkt_uplan_html(), 'voll' => mxkt_uplan_voll_html() ) );
} );
// Ein Skript für Plan und Tagesgespräch, auf jeder Seite nur einmal
function mxkt_uplan_js() {
	$n_ = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	return '<script>(function(){if(window.mxktPlan)return;window.mxktPlan=1;var U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n_ ) . ';'
		. 'function post(d,cb,er){var f=new FormData();f.append("_ajax_nonce",N);for(var k in d)f.append(k,d[k]);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)cb(j.data);else er(j&&j.data?j.data:"")}).catch(function(){er("Keine Verbindung. Bitte noch einmal.")})}'
		. 'function plan(h){if(h===undefined)return;document.querySelectorAll(".mxpl-box").forEach(function(b){var alt={};b.querySelectorAll(".mxuc").forEach(function(x){alt[x.getAttribute("data-k")]=x});b.innerHTML=h;b.querySelectorAll(".mxuc").forEach(function(x){var o=alt[x.getAttribute("data-k")];if(o)x.parentNode.replaceChild(o,x)})})}'
		. 'document.addEventListener("click",function(e){var w=e.target&&e.target.closest?e.target.closest("button[data-wz]"):null;if(!w)return;e.preventDefault();var n=document.querySelector(".mxnm-nv button[data-p="+w.getAttribute("data-wz")+"]"),t=document.getElementById("mxtr-t-wz");if(n&&t){t.click();n.click();var z=document.querySelector(".mxnm-p.on")||n;z.scrollIntoView({behavior:"smooth",block:"start"})}else location.href=w.getAttribute("data-url")});'
		. 'function zeile(id,d){document.querySelectorAll(".mxpl-neu .mxpl-r").forEach(function(r){if(r.getAttribute("data-id")!==id)return;var t=document.createElement("div");t.innerHTML=d.row||"";if(t.firstChild)r.parentNode.replaceChild(t.firstChild,r)});plan(d.plan)}'
		. 'document.addEventListener("change",function(e){var s=e.target;if(!s||!s.getAttribute||!s.getAttribute("data-wirk")||!s.value)return;var id=s.getAttribute("data-wirk"),R=s.closest("[data-rang]");s.disabled=true;post({action:"mxkt_uplan",id:id,w:"wirk",v:s.value,rang:R?R.getAttribute("data-rang"):""},function(d){zeile(id,d);if(R&&d.rang){var t=document.createElement("div");t.innerHTML=d.rang;R.parentNode.replaceChild(t.querySelector("[data-rang]"),R)}},function(m){s.disabled=false;s.value="";alert(m||"Das hat leider nicht geklappt.")})});'
		. 'document.addEventListener("click",function(e){var b=e.target&&e.target.closest?e.target.closest("button[data-plan]"):null;if(b){e.preventDefault();var id=b.getAttribute("data-id");b.disabled=true;post({action:"mxkt_uplan",id:id,w:b.getAttribute("data-plan"),neu:1},function(d){document.querySelectorAll(".mxpl-neu .mxpl-r").forEach(function(r){if(r.getAttribute("data-id")!==id)return;var t=document.createElement("div");t.innerHTML=d.row||"";if(t.firstChild)r.parentNode.replaceChild(t.firstChild,r)});document.querySelectorAll(".mxpl-voll").forEach(function(x){x.innerHTML=d.voll||""});plan(d.plan)},function(m){b.disabled=false;alert(m||"Das hat leider nicht geklappt.")});return}'
		. 'var g=e.target&&e.target.closest?e.target.closest("button[data-tg]"):null;if(!g)return;e.preventDefault();var op=g.getAttribute("data-tg"),B=document.getElementById("mxtg-chat"),UI=document.getElementById("mxtg-ui"),Q=document.getElementById("mxtg-q"),q="";if(!B||!UI)return;if(op==="senden"){q=Q?Q.value.trim():"";if(!q)return;var u=document.createElement("div");u.className="mxtf-row u";var m=document.createElement("div");m.className="mxtf-m u";m.textContent=q;u.appendChild(m);B.appendChild(u);if(Q)Q.value=""}'
		. 'UI.querySelectorAll("button").forEach(function(x){x.disabled=true});var w=document.createElement("div");w.className="mxtf-row a";w.innerHTML="<span class=\"mxtf-av mxtf-luna\">🌙</span><div class=\"mxtf-m a typ\"><i></i><i></i><i></i></div>";B.appendChild(w);'
		. 'post({action:"mxkt_tagg",op:op,msg:q},function(d){w.parentNode.removeChild(w);var t=document.createElement("div");t.innerHTML=d.html||"";while(t.firstChild)B.appendChild(t.firstChild);UI.innerHTML=d.ui||"";plan(d.plan)},function(m2){w.parentNode.removeChild(w);var s=document.createElement("div");s.className="mxtf-step";s.textContent="Das hat leider nicht geklappt: "+m2;B.appendChild(s);UI.querySelectorAll("button").forEach(function(x){x.disabled=false})})})})();</script>';
}
// Plan und Tagesgespräch zusammen (Training und Kachel „Training“ in der Lektion)
function mxkt_uplan_box() { return '<div class="mxpl-box" style="background:#f3ead6!important;border:1px solid #d9b95f!important;border-radius:16px!important;padding:14px 16px!important;margin:0 0 10px!important;box-shadow:0 0 12px rgba(217,185,95,.25)!important;opacity:1!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important">' . mxkt_uplan_html() . '</div>'; }
function mxkt_uplan_block() { return mxkt_uplan_box() . mxkt_tagg_html() . mxkt_uplan_js() . mxkt_uc_js(); }
// Seit 1.980.0: Training mit drei Reitern, ohne Seitenwechsel. Mit ?t=… oder nach dem Speichern öffnet sich „Werkzeuge“ (so heißt der Reiter seit 1.984.0).
function mxkt_training_seite( $werkzeuge ) {
	$an = isset( $_GET['t'] ) || isset( $_GET['m'] ) ? 'wz' : 'plan'; if ( in_array( $_GET['t'] ?? '', array( 'plan', 'gespraech' ), true ) ) { $an = 'plan' === $_GET['t'] ? 'plan' : 'tg'; }
	$tabs = array( 'plan' => array( '📋', 'Übungsplan' ), 'tg' => array( '💬', 'Tagesgespräch' ), 'wz' => array( '🧰', 'Werkzeuge' ) );
	$teil = array( 'plan' => mxkt_uplan_box(), 'tg' => str_replace( '<details class="mxk-card mxu-unt" id="mxtg">', '<details class="mxk-card mxu-unt" id="mxtg" open>', mxkt_tagg_html() ), 'wz' => $werkzeuge );
	$q = 'html body .mxkt.mxkt.mxkt.mxkt ';
	$h = mxkt_kap_css() . mxkt_unt_css() . '<style>' . $q . '.mxtr-tab{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 14px}'
		. $q . '.mxtr-tab button{display:flex;align-items:center;justify-content:center;gap:8px;min-height:48px;margin:0;padding:8px 10px;border-radius:14px;border:1px solid #8a7440!important;background:rgba(12,9,30,.95)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font:inherit;font-weight:600;font-size:.95rem;line-height:1.2;text-align:center;cursor:pointer;box-shadow:none!important}'
		. $q . '.mxtr-tab button.on{background:#d9b95f!important;border-color:#d9b95f!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . '.mxtr-p[hidden]{display:none!important}'
		. '@media(max-width:600px){' . $q . '.mxtr-tab{gap:6px}' . $q . '.mxtr-tab button{flex-direction:column;gap:3px;padding:8px 4px;font-size:.78rem}}</style><div class="mxtr"><div class="mxtr-tab" role="tablist">';
	foreach ( $tabs as $k => $x ) { $h .= '<button type="button" role="tab" id="mxtr-t-' . $k . '" aria-controls="mxtr-p-' . $k . '" aria-selected="' . ( $an === $k ? 'true' : 'false' ) . '" class="' . ( $an === $k ? 'on' : '' ) . '" data-tr="' . $k . '"><span aria-hidden="true">' . $x[0] . '</span><span>' . esc_html( $x[1] ) . '</span></button>'; }
	$h .= '</div>'; foreach ( $teil as $k => $x ) { $h .= '<div class="mxtr-p" role="tabpanel" id="mxtr-p-' . $k . '" aria-labelledby="mxtr-t-' . $k . '"' . ( $an === $k ? '' : ' hidden' ) . '>' . $x . '</div>'; }
	return $h . '</div>' . mxkt_uplan_js() . mxkt_uc_js() . '<script>(function(){var T=document.querySelectorAll(".mxtr-tab button");T.forEach(function(b){b.addEventListener("click",function(){T.forEach(function(x){var on=x===b;x.classList.toggle("on",on);x.setAttribute("aria-selected",on?"true":"false");document.getElementById("mxtr-p-"+x.getAttribute("data-tr")).hidden=!on})})})})();</script>';
}

// ---------------------------------------------------------------------------
// Seit 1.971.0: eine Übung hat nur noch eine Ansicht, die Sand-Karte in ihrer Lektion.
// Dort steht der volle Text, „In meinen Übungsplan“ und „Übung starten“: das Gespräch mit Luna läuft in der Karte.
// ---------------------------------------------------------------------------
function mxkt_ue_karten_lek( $uid ) {
	$items = mxkt_items(); $it = $items[ $uid ] ?? null; if ( ! $it || 'training' !== $it['typ'] ) { return ''; }
	$l = ! empty( $it['eigen'] ) ? (string) ( $it['lek'] ?? '' ) : mxkt_ue_lek( $uid );
	if ( '' === $l || ! mxkt_kap_ist( $l ) || ! isset( $items[ $l ] ) ) { return ''; }
	return in_array( $uid, mxkt_ue_der_lektion( $l ), true ) || in_array( $uid, mxkt_sonder_ids( $l ), true ) ? $l : '';
}
// Das Gespräch zu einer Übung ist offen, sobald ihre Lektion gelesen ist
function mxkt_ue_kanal_ok( $uid ) {
	$l = mxkt_ue_karten_lek( $uid ); if ( '' === $l ) { return false; }
	return mxkt_kap_gesehen( $l ) || mxkt_kap_fertig( $l ) || current_user_can( 'manage_options' );
}
function mxkt_ue_offen( $k ) { $u = sanitize_key( wp_unslash( $_GET['ue'] ?? '' ) ); return '' !== $u && mxkt_ue_karten_lek( $u ) === $k ? $u : ''; }
function mxkt_uc_blase( $r, $t ) {
	$dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	if ( 's' === $r ) { return '<p class="mxuc-s" style="margin:6px 0;font-size:.85rem;font-style:italic;' . $dk . '">' . esc_html( $t ) . '</p>'; }
	$u = 'u' === $r; $t = (string) $t; $kopf = '';
	if ( ! $u && preg_match( '/^###\s+(.+?)\n+/u', $t, $m ) ) { $kopf = '<b style="display:block;margin:0 0 4px;' . $dk . '">' . esc_html( trim( $m[1] ) ) . '</b>'; $t = substr( $t, strlen( $m[0] ) ); }
	return '<div class="mxuc-b ' . ( $u ? 'u' : 'a' ) . '" style="margin:6px 0;padding:8px 12px;border-radius:14px;line-height:1.5;font-size:.95rem;white-space:pre-wrap;' . ( $u ? 'margin-left:20%;background:#e3d2a4!important;border-bottom-right-radius:4px;' : 'margin-right:10%;background:#fffdf7!important;border:1px solid #e2d3a8!important;border-bottom-left-radius:4px;' ) . $dk . '">' . ( $u ? '' : '<span aria-hidden="true">🌙 </span>' ) . $kopf . ( $u ? esc_html( $t ) : (string) preg_replace( '/^- /mu', '• ', mxkt_txt_fett( $t ) ) ) . '</div>';
}
// Seit 1.972.1: Lunas Durchgang und die Fragen laufen in einem Chatfenster mit fester Höhe, die Seite wird nicht länger
function mxkt_uc_html( $uid, $liste = false, $kopf = '', $auf = false ) { // $liste: in „Deine Übungen zu dieser Lektion“ öffnet „So geht die Übung“ den Chat an Ort und Stelle (seit 1.979.2)
	if ( ! ( mxkt_frei( $uid ) || mxkt_ue_kanal_ok( $uid ) ) ) { return ( '' !== $kopf ? '<details' . ( $auf ? ' open' : '' ) . '><summary style="cursor:pointer;margin:0 0 8px 30px;font-size:.85rem;text-decoration:underline;color:#6b4f12!important;-webkit-text-fill-color:#6b4f12!important">Worum es geht</summary>' . $kopf . '</details>' : '' ) . '<p class="mxu-wann" style="margin:10px 0 0">Das Gespräch mit ' . esc_html( mxkt_name() ) . ' zu dieser Übung öffnet sich, sobald du die Lektion gelesen hast.</p>'; }
	$c = mxkt_chat( $uid ); $nm = mxkt_name();
	while ( $c && 'u' !== ( $c[0]['r'] ?? '' ) ) { array_shift( $c ); } // frühere automatische Einstiege erscheinen hier nicht, gelöscht wird nichts
	$sch = mxkt_ue_schritte( $uid ); $bl = ''; $i = 0;
	foreach ( $sch as $t ) { $bl .= '<div class="mxuc-sc"' . ( $c || 0 === $i ? '' : ' hidden' ) . '>' . mxkt_uc_blase( 'a', $t ) . '</div>'; $i++; }
	foreach ( $c as $x ) { $bl .= mxkt_uc_blase( (string) ( $x['r'] ?? 'a' ), (string) ( $x['t'] ?? '' ) ); }
	$fertig = $c || count( $sch ) < 2;
	$box = 'max-height:min(60vh,420px);overflow-y:auto;-webkit-overflow-scrolling:touch;padding:8px 10px;margin:10px 0 8px;background:#ebe0c3!important;border:1px solid #d6bf85!important;border-radius:14px;';
	$ta = 'width:100%;min-height:64px;margin:0 0 6px;padding:9px 11px;border-radius:10px;border:1px solid #cdb67a!important;background:#fffdf7!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;font:inherit;box-sizing:border-box;';
	return '<div class="mxuc" data-k="' . esc_attr( $uid ) . '" style="margin:' . ( $liste ? '0' : '12px 0 0' ) . '">'
		. ( $liste ? '<button type="button" data-uc="zeig" aria-expanded="' . ( $auf ? 'true' : 'false' ) . '" style="display:inline-block;margin:0 0 8px 30px;padding:2px 0;border:0!important;background:transparent!important;box-shadow:none!important;cursor:pointer;font:inherit;font-size:.85rem;text-decoration:underline!important;color:#6b4f12!important;-webkit-text-fill-color:#6b4f12!important">So geht die Übung <span aria-hidden="true">' . ( $auf ? '▴' : '▾' ) . '</span></button>' : '<button type="button" class="mxk-btn mxuc-los" data-uc="auf">' . ( $c ? '💬 Gespräch mit ' . esc_html( $nm ) . ' öffnen' : '▶ Übung starten' ) . '</button>' )
		. '<div class="mxuc-in"' . ( $auf ? '' : ' hidden' ) . '>' . $kopf . '<div class="mxuc-chat" style="' . $box . '">' . $bl . '</div>'
		. '<button type="button" class="mxk-btn mxk-btn2" data-uc="weiter" style="background:#d9b95f!important;border:1px solid #b8932f!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;margin:0 0 12px"' . ( $fertig ? ' hidden' : '' ) . '>Weiter ›</button>'
		. '<div class="mxuc-frage" style="margin:0 0 12px"' . ( $fertig ? '' : ' hidden' ) . '><textarea class="mxuc-q" maxlength="3000" placeholder="Deine Frage an ' . esc_attr( $nm ) . ' …" style="' . $ta . '"></textarea>'
		. '<div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="mxk-btn" data-uc="senden">Senden</button><button type="button" class="mxk-btn mxk-btn2" data-uc="ende" style="background:transparent!important;border:1px solid #8a7440!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important">Gespräch beenden</button></div></div></div></div>';
}
function mxkt_uc_js() {
	$n_ = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	return '<script>(function(){if(window.mxktUc)return;window.mxktUc=1;var U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n_ ) . ',DK=' . wp_json_encode( $dk ) . ';'
		. 'function unten(C){if(C)C.scrollTop=C.scrollHeight}'
		. 'function bl(C,r,t){var d=document.createElement(r==="s"?"p":"div");if(r==="s"){d.className="mxuc-s";d.style.cssText="margin:6px 0;font-size:.85rem;font-style:italic;"+DK}else{d.className="mxuc-b "+r;d.style.cssText="margin:6px 0;padding:8px 12px;border-radius:14px;line-height:1.5;font-size:.95rem;white-space:pre-wrap;"+(r==="u"?"margin-left:20%;background:#e3d2a4!important;border-bottom-right-radius:4px;":"margin-right:10%;background:#fffdf7!important;border:1px solid #e2d3a8!important;border-bottom-left-radius:4px;")+DK}d.textContent=(r==="a"?"\u{1F319} ":"")+t;C.appendChild(d);unten(C);return d}'
		. 'function post(d,cb,er){var f=new FormData();f.append("_ajax_nonce",N);for(var x in d)f.append(x,d[x]);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)cb(j.data);else er(j&&j.data?String(j.data):"Das hat leider nicht geklappt.")}).catch(function(){er("Keine Verbindung. Bitte noch einmal.")})}'
		. 'document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-uc]"):null;if(!b)return;var W=b.closest(".mxuc");if(!W)return;var op=b.getAttribute("data-uc"),K=W.getAttribute("data-k"),I=W.querySelector(".mxuc-in"),C=W.querySelector(".mxuc-chat"),Q=W.querySelector(".mxuc-q"),F=W.querySelector(".mxuc-frage");'
		. 'if(op==="auf"){b.hidden=true;I.hidden=false;unten(C);return}'
		. 'if(op==="zeig"){I.hidden=!I.hidden;b.setAttribute("aria-expanded",I.hidden?"false":"true");b.querySelector("span").textContent=I.hidden?"▾":"▴";return}'
		. 'if(op==="weiter"){var nx=C.querySelector(".mxuc-sc[hidden]");if(nx){nx.hidden=false;C.scrollTop+=nx.getBoundingClientRect().top-C.getBoundingClientRect().top-8}if(!C.querySelector(".mxuc-sc[hidden]")){b.hidden=true;if(F)F.hidden=false}return}if(W.dataset.busy)return;'
		. 'if(op==="senden"){var q=Q.value.trim();if(!q)return;W.dataset.busy=1;bl(C,"u",q);Q.value="";var w=bl(C,"a","…");post({action:"mxkt_chat",k:K,msg:q},function(d){w.textContent="\u{1F319} "+d.a;if(d.s)bl(C,"s",d.s);unten(C);delete W.dataset.busy},function(m){w.textContent=m;delete W.dataset.busy});return}'
		. 'if(op==="ende"){W.dataset.busy=1;b.disabled=true;post({action:"mxkt_fertig",k:K},function(){bl(C,"s","Gespräch beendet. Das Wichtige ist gemerkt, du kannst hier jederzeit weiterschreiben.");b.disabled=false;delete W.dataset.busy},function(m){bl(C,"s",m);b.disabled=false;delete W.dataset.busy})}'
		. '});})();</script>';
}

// Seit 1.971.2: Kurzfassung auf der Karte (1 bis 2 Sätze) und die Schritte, mit denen Luna die Übung durchgeht
function mxkt_ue_kurz( $k, $uid ) {
	$f = mxkt_unt_fest( $k ); $kz = (string) ( $f['ue'][ $uid ]['kurz'] ?? '' ); if ( '' !== $kz ) { return $kz; }
	$t = trim( (string) ( mxkt_items()[ $uid ]['text'] ?? '' ) ); $s = preg_split( '/(?<=[.!?])\s+/u', $t ); $o = '';
	foreach ( (array) $s as $x ) { if ( '' !== $o && mb_strlen( $o . ' ' . $x ) > 240 ) { break; } $o = trim( $o . ' ' . $x ); if ( mb_strlen( $o ) >= 120 ) { break; } }
	return $o;
}
function mxkt_ue_schritte( $uid ) {
	$l = mxkt_ue_karten_lek( $uid ); $it = mxkt_items()[ $uid ] ?? array();
	$t = '' !== $l ? mxkt_unt_uetext( $l, $uid ) : (string) ( $it['text'] ?? '' );
	if ( ! empty( $it['eigen'] ) ) { $t = (string) ( $it['text'] ?? '' ) . ( ! empty( $it['grund'] ) ? "\n\nWarum: " . $it['grund'] : '' ); }
	$o = array(); $cur = '';
	foreach ( preg_split( '/\n{2,}/', trim( $t ) ) as $p ) { $p = trim( $p ); if ( '' === $p ) { continue; }
		if ( preg_match( '/^###\s+(.+)$/u', $p, $m ) ) { if ( '' !== $cur ) { $o[] = $cur; } $cur = '### ' . trim( $m[1] ) . "\n\n"; continue; }
		$cur .= ( '' !== $cur && "\n\n" !== substr( $cur, -2 ) ? "\n\n" : '' ) . $p; }
	if ( '' !== trim( $cur ) ) { $o[] = trim( $cur ); }
	$name = ! empty( $it['eigen'] ) ? (string) ( $it['titel'] ?? '' ) : mxkt_ue_name( $uid );
	array_unshift( $o, mxkt_hallo() . ' Ich gehe die Übung „' . $name . '“ jetzt mit dir durch. Mit „Weiter“ kommt jeweils der nächste Teil.' );
	$o[] = 'Das war die Übung. Wenn du noch eine Frage dazu hast, schreib sie mir einfach. Fragen an mich kosten Gesprächszeit.';
	return $o;
}
function mxkt_ue_volltext( $uid ) { $s = mxkt_ue_schritte( $uid ); array_pop( $s ); array_shift( $s ); return (string) preg_replace( '/^###\s+/mu', '', implode( "\n\n", $s ) ); }

// Seit 1.973.0: Lektionen, die schon vor dem Umbau abgeschlossen waren (Unterricht vorbei), öffnen den Unterricht nicht mehr von selbst
function mxkt_unt_alt_fertig( $k ) { $d = mxkt_prog()['done'][ $k ] ?? null; return is_array( $d ) && 0 !== strpos( (string) ( $d['res'] ?? '' ), 'Gelesen' ); }
