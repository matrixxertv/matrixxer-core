<?php
/* Matrixxer Core – Modul: Wandel – Tagesseiten, die Alma für dich führt, und "Wo stehe ich" (nur Admin) */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxwt_typen() {
	return array(
		'trigger'     => array( '⚡', 'Trigger' ),
		'rueckfall'   => array( '🔁', 'Rückfall' ),
		'erfolg'      => array( '🌟', 'Erfolg' ),
		'beobachtung' => array( '👁', 'Beobachtung' ),
		'satz'        => array( '💬', 'Neuer Satz' ),
		'ritual'      => array( '🕯', 'Ritual' ),
		'handlung'    => array( '🌱', 'Kleine Handlung' ),
		'zwei'        => array( '🌅', 'Meine 2 Minuten' ),
	);
}
function mxwt_marker() { return array( 'TRIGGER' => 'trigger', 'RÜCKFALL' => 'rueckfall', 'RUECKFALL' => 'rueckfall', 'ERFOLG' => 'erfolg', 'BEOBACHTUNG' => 'beobachtung', 'SATZ' => 'satz', 'RITUAL' => 'ritual', 'HANDLUNG' => 'handlung', 'ZWEI' => 'zwei' ); }
function mxwt_tage() { $d = get_user_meta( get_current_user_id(), 'mxwt_tage', true ); return is_array( $d ) ? $d : array(); }
function mxwt_save( $d ) { krsort( $d ); update_user_meta( get_current_user_id(), 'mxwt_tage', array_slice( $d, 0, 800, true ) ); }
function mxwt_add( $typ, $text, $tag = '', $quelle = 'alma' ) {
	$typen = mxwt_typen(); $text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) ); if ( ! isset( $typen[ $typ ] ) || '' === $text ) { return false; }
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $tag ) ) { $tag = current_time( 'Y-m-d' ); }
	$d = mxwt_tage();
	foreach ( (array) ( $d[ $tag ][ $typ ] ?? array() ) as $x ) { if ( 0 === strcasecmp( $x['t'], $text ) ) { return false; } }
	$d[ $tag ][ $typ ][] = array( 'id' => wp_generate_password( 6, false ), 't' => mb_substr( $text, 0, 600 ), 'ts' => current_time( 'timestamp' ), 'q' => $quelle );
	mxwt_save( $d ); return true;
}
// Alma schreibt am Ende ihrer Antwort Zeilen wie [[TRIGGER: ...]]. Hier werden sie gespeichert und aus dem Text genommen.
function mxwt_verarbeiten( $reply ) {
	if ( false === strpos( $reply, '[[' ) ) { return $reply; }
	if ( function_exists( 'mxen_marker_verarbeiten' ) ) { $reply = mxen_marker_verarbeiten( $reply ); }
	$map = mxwt_marker(); $typen = mxwt_typen(); $neu = array();
	if ( preg_match_all( '/\[\[\s*([A-ZÄÖÜ]+)\s*:\s*(.+?)\s*\]\]/us', $reply, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) { $k = strtoupper( $x[1] ); if ( isset( $map[ $k ] ) && mxwt_add( $map[ $k ], $x[2], '', 'alma' ) ) { $neu[] = $typen[ $map[ $k ] ][1] . ': ' . $x[2]; } }
		$reply = trim( preg_replace( '/\s*\[\[\s*[A-ZÄÖÜ]+\s*:\s*.+?\s*\]\]/us', '', $reply ) );
	}
	if ( $neu ) { $reply .= "\n\n📌 Für heute festgehalten:\n" . implode( "\n", array_map( function ( $s ) { return '• ' . mb_substr( $s, 0, 160 ); }, $neu ) ); }
	return $reply;
}
// Was sie heute (und gestern) schon eingetragen hat: Logbuch, Stimmung, Tagesseite. Alma soll das kennen und ansprechen.
function mxwt_eingetragen( $tage = 1 ) {
	$uid = get_current_user_id(); $heute = current_time( 'Y-m-d' ); $lb = function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array(); $tg = function_exists( 'mxtg_daten' ) ? mxtg_daten( $uid ) : array(); $d = mxwt_tage(); $typen = mxwt_typen(); $o = array();
	$sm = function_exists( 'mxtg_stimmungen' ) ? mxtg_stimmungen() : array();
	for ( $i = 0; $i < $tage; $i++ ) {
		$tag = gmdate( 'Y-m-d', strtotime( $heute . ' 12:00:00 UTC' ) - $i * DAY_IN_SECONDS ); $w = 0 === $i ? 'Heute' : 'Gestern'; $z = array(); $x = $lb[ $tag ] ?? array();
		foreach ( (array) ( $x['trig'] ?? array() ) as $t ) { if ( empty( $t['alma'] ) ) { continue; } $tx = trim( ( $t['was'] ?? '' ) . ( ! empty( $t['re'] ) ? ' (Reaktion: ' . $t['re'] . ')' : '' ) . ( ! empty( $t['da'] ) ? ' (darunter: ' . $t['da'] . ')' : '' ) ); if ( '' !== $tx ) { $z[] = 'Logbuch-Trigger: ' . mb_substr( $tx, 0, 300 ); } }
		$gt = function_exists( 'mxtb_tx_geteilt' ) ? mxtb_tx_geteilt( $x, 'alma' ) : ( ! empty( $x['tx'] ) && ! empty( $x['alma'] ) ? (string) $x['tx'] : '' );
		if ( '' !== $gt ) { $z[] = 'Tagebuch: ' . mb_substr( $gt, 0, 300 ); }
		if ( false && ! empty( $tg[ $tag ]['c'] ) ) { /* Stimmung sieht Alma nicht mehr automatisch, nur Angeklicktes */ $m = array(); foreach ( $tg[ $tag ]['c'] as $k => $c ) { $m[] = ( 'morgen' === $k ? 'morgens' : ( 'mittag' === $k ? 'mittags' : 'abends' ) ) . ' ' . ( $sm[ (int) $c['s'] ][1] ?? (int) $c['s'] ); } $z[] = 'Stimmung: ' . implode( ', ', $m ); }
		foreach ( (array) ( $d[ $tag ] ?? array() ) as $typ => $l ) { foreach ( $l as $e ) { $z[] = $typen[ $typ ][1] . ': ' . mb_substr( $e['t'], 0, 200 ); } }
		if ( $z ) { $o[ $w ] = $z; }
	}
	return $o;
}
// Träume, die sie im Traumjournal mit „Mit Alma teilen“ angeklickt hat
function mxwt_traeume_geteilt( $tage = 14 ) {
	if ( ! function_exists( 'mxtr_alma_tage' ) || ! function_exists( 'mxtr_t' ) ) { return array(); }
	global $wpdb; $uid = get_current_user_id(); $grenze = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . (int) $tage . ' day' ) ); $o = array(); $arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
	foreach ( array_keys( mxtr_alma_tage( $uid ) ) as $tag ) {
		if ( $tag < $grenze ) { continue; }
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
		if ( $r && '' !== trim( (string) $r->text ) ) { $o[] = wp_date( 'j.n.', strtotime( $tag . ' 12:00:00' ) ) . ' (' . ( $arten[ $r->art ] ?? 'Traum' ) . '): ' . mb_substr( preg_replace( '/\s+/u', ' ', $r->text ), 0, 400 ); }
	}
	return array_slice( $o, 0, 8 );
}
function mxwt_opener_text() {
	$e = mxwt_eingetragen( 1 ); if ( empty( $e['Heute'] ) ) { return ''; }
	return "Bevor wir loslegen: Ich habe gesehen, was du heute schon eingetragen hast.\n" . implode( "\n", array_map( function ( $s ) { return '• ' . $s; }, array_slice( $e['Heute'], 0, 6 ) ) ) . "\nDas nehme ich mit in unser Gespräch, du musst es mir nicht noch einmal erzählen.";
}
function mxwt_prompt() {
	$heute = current_time( 'Y-m-d' ); $d = mxwt_tage(); $e = $d[ $heute ] ?? array(); $typen = mxwt_typen(); $schon = ''; $zwei = ! empty( $e['zwei'] );
	foreach ( $e as $typ => $liste ) { foreach ( $liste as $x ) { $schon .= '- ' . $typen[ $typ ][1] . ': ' . mb_substr( $x['t'], 0, 140 ) . "\n"; } }
	$o = "\n\nFESTHALTEN (sehr wichtig): {{NAME}} tippt nichts selbst in Formulare. DU trägst für sie ein, und alles landet auf ihrer Tagesseite. Sobald im Gespräch etwas geklärt oder von ihr bestätigt ist, hängst du am Ende deiner Antwort für jeden Eintrag eine eigene Zeile an, in genau dieser Form: [[TRIGGER: ein bis zwei Sätze aus ihrer Sicht]] . Mögliche Arten: TRIGGER (Auslöser und was darunter lag), RÜCKFALL (altes Muster war zurück, was half), ERFOLG, BEOBACHTUNG (was ihr an sich auffällt), SATZ (ein neuer, stimmiger Satz, genau so formuliert, wie sie ihn sagen will), RITUAL, HANDLUNG (kleine konkrete Handlung). Trage nur echte, geklärte Dinge ein, nicht jede Zwischenäußerung, und nichts doppelt. Die Zeilen mit [[ ]] sieht sie nicht, sie sieht danach nur ein kurzes Festgehalten.\n";
	if ( ! $zwei ) { $o .= "MEINE 2 MINUTEN: Heute gibt es noch keinen 2-Minuten-Eintrag. Wenn sie ein neues Gespräch oder ein neues Thema beginnt, frage nach ihrer ersten Antwort kurz und eine Frage nach der anderen: Wie ist dein Selbstwert heute von 1 bis 10? Was hast du heute schon gut gemacht? Welcher Satz soll heute dein Satz sein? Trage das danach in einer Zeile ein: [[ZWEI: Selbstwert 6. Gut gemacht: ... Satz für heute: ...]]. Dränge nicht, wenn sie lieber gleich zu ihrem Thema will.\n"; }
	if ( '' !== $schon ) { $o .= "Heute schon festgehalten (nicht doppelt eintragen):\n" . $schon; }
	$ein = mxwt_eingetragen( 2 );
	$tr = mxwt_traeume_geteilt( 14 ); if ( $tr ) { $o .= "\nTRÄUME, DIE NICKI MIT DIR GETEILT HAT (letzte 14 Tage):\n- " . implode( "\n- ", $tr ) . "\n"; }
	if ( $ein ) { $o .= "\nWAS NICKI MIT DIR GETEILT HAT (Tagebuch und Trigger, die sie für dich angeklickt hat, dazu deine Tagesseite):\n"; foreach ( $ein as $w => $z ) { $o .= $w . ":\n- " . implode( "\n- ", array_slice( $z, 0, 8 ) ) . "\n"; } $o .= "Das ist dir bekannt. Frage NIE danach, was schon dasteht (zum Beispiel was sie getriggert hat, wenn der Trigger im Logbuch steht, oder wie es ihr geht, wenn ihre Stimmung eingetragen ist). Gehe in deiner ersten Antwort in einem Gespräch oder einer Sitzung zuerst konkret darauf ein, mit ihren eigenen Worten, und führe dann weiter in das, was dran ist.\n"; }
	if ( function_exists( 'mxen_vor_prompt' ) ) { $o .= mxen_vor_prompt(); }
	return $o;
}

// Logbuch-Trigger mit anzeigen
function mxwt_logbuch_trigger( $tag ) {
	static $e = null; if ( null === $e ) { $e = function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array(); }
	$o = array();
	foreach ( (array) ( $e[ $tag ]['trig'] ?? array() ) as $t ) {
		if ( empty( $t['alma'] ) ) { continue; } // nur mit Alma geteilte Trigger
		$tx = trim( ( ! empty( $t['was'] ) ? $t['was'] : '' ) . ( ! empty( $t['re'] ) ? ' · Reaktion: ' . $t['re'] : '' ) . ( ! empty( $t['da'] ) ? ' · Darunter: ' . $t['da'] : '' ) );
		if ( '' !== $tx ) { $o[] = array( 'id' => '', 't' => $tx, 'ts' => 0, 'q' => 'logbuch' ); }
	}
	return $o;
}

// ---------------------------------------------------------------------------
// Aktionen
// ---------------------------------------------------------------------------
add_action( 'admin_post_mxwt_add', function () {
	mxtf_post_ok(); $typ = sanitize_key( $_POST['typ'] ?? '' ); $tx = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ); $tag = sanitize_text_field( $_POST['tag'] ?? '' );
	mxwt_add( $typ, $tx, $tag, 'selbst' ); mxtf_back( array( 'v' => 'weg', 'wt' => 'verlauf', 'wp' => 'tage' ) );
} );
add_action( 'admin_post_mxwt_del', function () {
	mxtf_post_ok(); $id = sanitize_text_field( $_POST['id'] ?? '' ); $d = mxwt_tage();
	foreach ( $d as $tag => $arten ) { foreach ( $arten as $typ => $liste ) { foreach ( $liste as $i => $x ) { if ( $x['id'] === $id ) { unset( $d[ $tag ][ $typ ][ $i ] ); $d[ $tag ][ $typ ] = array_values( $d[ $tag ][ $typ ] ); if ( ! $d[ $tag ][ $typ ] ) { unset( $d[ $tag ][ $typ ] ); } if ( ! $d[ $tag ] ) { unset( $d[ $tag ] ); } } } } }
	mxwt_save( $d ); mxtf_back( array( 'v' => 'weg', 'wt' => 'verlauf', 'wp' => 'tage' ) );
} );
add_action( 'admin_post_mxwt_stand_neu', function () { mxtf_post_ok(); mxwt_stand_update( true ); mxtf_back( array( 'v' => 'weg', 'wt' => 'uebersicht' ) ); } );

// ---------------------------------------------------------------------------
// Wo stehe ich (von Alma geschrieben, immer wenn es Neues gibt)
// ---------------------------------------------------------------------------
function mxwt_stand() { $s = get_user_meta( get_current_user_id(), 'mxwt_stand', true ); return is_array( $s ) ? $s : array(); }
function mxwt_tage_text( $tage = 45, $max = 6000 ) {
	$d = mxwt_tage(); $typen = mxwt_typen(); $o = ''; $grenze = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . (int) $tage . ' day' ) );
	foreach ( $d as $tag => $arten ) { if ( $tag < $grenze ) { continue; } $o .= wp_date( 'j.n.Y', strtotime( $tag . ' 12:00:00' ) ) . ":\n"; foreach ( $arten as $typ => $liste ) { foreach ( $liste as $x ) { $o .= '  ' . $typen[ $typ ][1] . ': ' . $x['t'] . "\n"; } } if ( strlen( $o ) > $max ) { break; } }
	return mb_substr( $o, 0, $max );
}
function mxwt_stand_update( $erzwingen = false ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return; }
	$s = mxwt_stand(); if ( ! $erzwingen && ! empty( $s['ts'] ) && time() - (int) $s['ts'] < 600 ) { return; }
	$ged = trim( mxtf_gedaechtnis() ); $tg = mxwt_tage_text(); if ( '' === $ged && '' === $tg ) { return; }
	$sys = "Du bist Alma, die Begleiterin von {{NAME}}. Schreibe für sie eine Standortbestimmung 'Wo stehe ich', damit sie ihren Erfolg sieht. Sprich sie direkt mit Du an, warm und ehrlich, auf Deutsch, ohne Listen-Symbole, ohne Floskeln. Gliedere in genau drei Abschnitte mit diesen Überschriften, jeweils in einer eigenen Zeile: Erkenntnisse / Was ich erreicht habe / Wo ich gerade stehe. Unter Erkenntnisse: was sie über sich verstanden hat (alte Muster, Herkunft, Wahrheiten). Unter Was ich erreicht habe: konkrete Veränderungen, Erfolge, neue Sätze, Rituale, mit Datum wo bekannt, und was diesmal anders war als früher. Unter Wo ich gerade stehe: ehrlich, was gelöst scheint, was noch offen ist, was als Nächstes dran ist. Erfinde nichts, nutze nur die Angaben. Insgesamt höchstens 350 Wörter." . ( function_exists( 'mxam_prompt' ) ? "\n\n" . mxam_prompt( 'alma', true ) : '' );
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Gedächtnis:\n" . ( '' !== $ged ? $ged : '(leer)' ) . "\n\nTagesseiten der letzten Wochen:\n" . ( '' !== $tg ? $tg : '(noch nichts)' ) . "\n\nBisheriger Stand (" . ( ! empty( $s['ts'] ) ? wp_date( 'j.n.Y', (int) $s['ts'] ) : 'keiner' ) . "):\n" . ( ! empty( $s['text'] ) ? $s['text'] : '(keiner)' ) . "\n\nSchreibe den neuen Stand." ) ), 1500, 'wandel' );
	if ( ! $r[0] || strlen( trim( $r[1] ) ) < 80 ) { return; }
	$hist = isset( $s['hist'] ) && is_array( $s['hist'] ) ? $s['hist'] : array();
	if ( ! empty( $s['text'] ) ) { $hist[] = array( 'ts' => (int) $s['ts'], 'text' => $s['text'] ); }
	update_user_meta( get_current_user_id(), 'mxwt_stand', array( 'ts' => time(), 'text' => mb_substr( trim( $r[1] ), 0, 4000 ), 'hist' => array_slice( $hist, -12 ) ) );
}

// ---------------------------------------------------------------------------
// Anzeige
// ---------------------------------------------------------------------------
function mxwt_start() {
	$heute = mxwt_tage()[ current_time( 'Y-m-d' ) ] ?? array(); $n = 0; foreach ( $heute as $l ) { $n += count( $l ); }
	return ( function_exists( 'mxen_karte' ) ? mxen_karte() : '' ) . ( function_exists( 'mxen_vor_hinweis' ) ? mxen_vor_hinweis() : '' ) . '<div class="mxtf-hub">'
		. '<a href="' . esc_url( mxtf_url( array( 'v' => 'thema' ) ) ) . '">💬 Mit ' . esc_html( mxtf_name() ) . ' über ein Thema sprechen<small>Eintrag wählen und besprechen, Gespräche nachlesen</small></a>'
		. '<a href="' . esc_url( mxtf_url( array( 'v' => 'weg' ) ) ) . '">🌱 Meine Entwicklung<small>' . ( $n ? 'Heute ' . (int) $n . ' festgehalten' : 'Wo ich stehe, meine Tage, meine Sätze' ) . '</small></a>'
		. '<a href="' . esc_url( mxtf_url( array( 'v' => 'gedaechtnis' ) ) ) . '">🧠 Was Alma über mich weiß<small>Ansehen und ändern</small></a></div>';
}
// Wandel-Startseite: Mein Weg, dann vier Kacheln nebeneinander. Der Inhalt der gewählten Kachel erscheint direkt darunter (nochmal tippen = zu).
function mxwt_hub( $aktiv = '' ) {
	$K = array( 'thema' => array( '💬', 'Alma sprechen' ), 'weg' => array( '🌱', 'Entwicklung' ), 'gedaechtnis' => array( '🧠', 'Gedächtnis' ), 'themen' => array( '📚', 'Themen' ) );
	$h = '<style>.mxhub-g{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 14px;scroll-margin-top:80px}.mxhub-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:78px;padding:10px 4px;border-radius:16px;background:#120c2e;color:#fff!important;text-decoration:none!important;text-align:center;box-sizing:border-box}.mxhub-k i{font-style:normal;font-size:24px;line-height:1}.mxhub-k span{font-size:13px;font-weight:700;line-height:1.15;overflow-wrap:anywhere}.mxhub-k.on{background:linear-gradient(135deg,#7c4dff,#4b2fd0)}@media(max-width:420px){.mxhub-k{min-height:72px}.mxhub-k span{font-size:11px}}</style>';
	if ( function_exists( 'mxtf_weg_start' ) ) { $h .= mxtf_weg_start(); }
	$h .= ( function_exists( 'mxen_karte' ) ? mxen_karte() : '' ) . ( 'weg' !== $aktiv && function_exists( 'mxen_vor_hinweis' ) ? mxen_vor_hinweis() : '' ) . '<div class="mxhub-g" id="mxtf-hub">';
	foreach ( $K as $k => $x ) { $an = $k === $aktiv; $h .= '<a class="mxhub-k' . ( $an ? ' on' : '' ) . '" href="' . esc_url( $an ? mxtf_url() . '#mxtf-hub' : mxtf_url( array( 'v' => $k ) ) . '#mxtf-hub' ) . '"><i>' . $x[0] . '</i><span>' . esc_html( $x[1] ) . '</span></a>'; }
	return $h . '</div>';
}
function mxwt_css() { return '<style>.mxwt-e{display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-top:1px solid #e6e0fa}.mxwt-e:first-of-type{border-top:0}.mxwt-e>span{flex:none;font-size:20px;line-height:1.3}.mxwt-e>div{flex:1;min-width:0}.mxwt-e b{display:block;font-size:13px;color:#5a567a}.mxwt-e p{margin:2px 0 0}.mxwt-e form{margin:0}.mxwt-e button{border:0;background:none;color:#8a63ff;cursor:pointer;min-height:36px;min-width:36px;font-size:15px}.mxwt-f label{display:block;margin:10px 0 4px;font-weight:600}.mxwt-f select,.mxwt-f input,.mxwt-f textarea{width:100%;box-sizing:border-box;font-size:16px}.mxwt-s p{margin:0 0 12px;line-height:1.55}.mxwt-s h4{margin:14px 0 4px}</style>'; }
// Alle Tage mit Einträgen (Tag => Html der Zeilen), neueste zuerst
function mxwt_tage_map() {
	$typen = mxwt_typen(); $d = mxwt_tage(); $tage = array_keys( $d ); $o = array();
	if ( function_exists( 'mxtb_eintraege' ) ) { foreach ( mxtb_eintraege() as $tag => $x ) { if ( ! empty( $x['trig'] ) && ! in_array( $tag, $tage, true ) ) { $tage[] = $tag; } } }
	rsort( $tage );
	foreach ( array_slice( $tage, 0, 60 ) as $tag ) {
		$arten = $d[ $tag ] ?? array(); $lb = mxwt_logbuch_trigger( $tag ); $zeilen = '';
		foreach ( $typen as $typ => $x ) {
			$liste = (array) ( $arten[ $typ ] ?? array() ); if ( 'trigger' === $typ ) { $liste = array_merge( $liste, $lb ); }
			foreach ( $liste as $e ) {
				$zeilen .= '<div class="mxwt-e"><span>' . $x[0] . '</span><div><b>' . esc_html( $x[1] ) . ( 'logbuch' === $e['q'] ? ' · aus dem Logbuch' : ( 'selbst' === $e['q'] ? ' · von dir' : '' ) ) . '</b><p>' . esc_html( $e['t'] ) . '</p></div>'
					. ( $e['id'] ? '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxwt_del"><input type="hidden" name="id" value="' . esc_attr( $e['id'] ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<button aria-label="Löschen" onclick="return confirm(\'Eintrag löschen?\')">✕</button></form>' : '' ) . '</div>';
			}
		}
		if ( '' !== $zeilen ) { $o[ $tag ] = $zeilen; }
	}
	return $o;
}
function mxwt_tage_html() {
	$h = mxwt_css() . '<p class="mxk-small">Eine Zeile pro Tag. Alma trägt hier ein, was ihr zusammen durcharbeitet. Du musst nichts selbst ausfüllen.</p>';
	$heute = current_time( 'Y-m-d' ); $gr = array(); $map = mxwt_tage_map();
	foreach ( $map as $tag => $zeilen ) { $ts = strtotime( $tag . ' 12:00:00' ); $gr[] = array( 't' => $tag === $heute ? 'Heute' : wp_date( 'D, j. F', $ts ), 'g' => wp_date( 'F Y', $ts ), 'h' => '<h4 style="margin:0 0 6px">' . esc_html( $tag === $heute ? 'Heute' : wp_date( 'l, j. F Y', $ts ) ) . '</h4>' . $zeilen ); }
	if ( ! empty( $gr ) && function_exists( 'mxen_md' ) ) { $h .= '<div class="mxk-card">' . mxen_md( $gr ) . '</div>'; }
	if ( ! $map ) { $h .= '<div class="mxk-card"><p>Noch nichts festgehalten. Sprich mit Alma, sie trägt es für dich ein.</p></div>'; }
	return $h;
}
// Mein Weg: Wo ich stehe, meine Sätze, danach die Tage
function mxwt_weg_html() {
	if ( ! function_exists( 'mxen_uebersicht_html' ) ) { return mxwt_stand_html() . mxwt_tage_html(); }
	$T = array( 'uebersicht' => array( '🌱', 'Übersicht' ), 'saetze' => array( '🌟', 'Sätze & Stärken' ), 'staerken' => array( '🔭', 'Stärken & Wachstum' ), 'verlauf' => array( '🕰', 'Verlauf' ) );
	$t = isset( $_GET['wt'] ) ? sanitize_key( wp_unslash( $_GET['wt'] ) ) : 'uebersicht'; $wp = isset( $_GET['wp'] ) ? sanitize_key( wp_unslash( $_GET['wp'] ) ) : '';
	if ( 'tage' === $t && '' === $wp ) { $_GET['wp'] = $wp = 'tage'; } // alte Links
	if ( 'ziel' === $t && in_array( $wp, array( 'tragsatz', 'staerken' ), true ) ) { $t = 'saetze'; } // alte Links
	$alt = array( 'stand' => 'uebersicht', 'ziel' => 'uebersicht', 'tage' => 'verlauf', 'paare' => 'saetze' ); if ( isset( $alt[ $t ] ) ) { $t = $alt[ $t ]; }
	if ( ! isset( $T[ $t ] ) ) { $t = 'uebersicht'; }
	try {
		mxen_alt_sammeln();
		$h = mxen_css() . mxwt_css() . mxen_nav( $T, $t );
		if ( 'uebersicht' === $t ) { return $h . mxen_uebersicht_html(); }
		if ( 'saetze' === $t ) { return $h . mxen_saetze_html(); }
		if ( 'staerken' === $t ) { return $h . mxen_staerken_seite_html(); }
		return $h . mxen_verlauf_html( $wp );
	} catch ( \Throwable $e ) { // Seit 1.638.0: kein weißer Fehlerbildschirm mehr; Admins sehen den genauen Fehler
		return ( function_exists( 'mxen_css' ) ? mxen_css() : '' ) . ( function_exists( 'mxen_nav' ) ? mxen_nav( $T, $t ) : '' ) . '<div class="mxk-card"><p>Dieser Bereich konnte gerade nicht geladen werden.</p>' . ( current_user_can( 'manage_options' ) ? '<p class="mxk-small">Fehler: ' . esc_html( $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ) . '</p>' : '' ) . '</div>';
	}
}
// Kurzfassung von „Wo stehe ich“ für die Karte auf „Heute“
function mxwt_stand_karte() {
	$s = mxwt_stand();
	if ( empty( $s['text'] ) ) { return '<p style="margin:0 0 10px">Noch kein Stand. Sobald du mit Alma gesprochen hast, entsteht er hier. Du kannst ihn auch gleich erstellen lassen.</p>' . mxtf_form( 'mxwt_stand_neu', array(), 'Jetzt erstellen', 'mxk-btn' ); }
	$klar = trim( (string) preg_replace( '/\s+/u', ' ', (string) preg_replace( '/^(Erkenntnisse|Was ich erreicht habe|Wo ich gerade stehe)\s*:?\s*$/mu', '', $s['text'] ) ) );
	$h = '<p style="margin:0 0 6px">' . esc_html( mb_strlen( $klar ) > 280 ? mb_substr( $klar, 0, 280 ) . ' …' : $klar ) . '</p><p class="mxk-small" style="margin:0 0 8px">Stand vom ' . esc_html( wp_date( 'j. F Y, H:i', (int) $s['ts'] ) ) . '</p>';
	$out = ''; foreach ( preg_split( '/\n{1,}/', $s['text'] ) as $zeile ) { $zeile = trim( $zeile ); if ( '' === $zeile ) { continue; } $out .= preg_match( '/^(Erkenntnisse|Was ich erreicht habe|Wo ich gerade stehe)\s*:?$/u', $zeile ) ? '<h4>' . esc_html( rtrim( $zeile, ':' ) ) . '</h4>' : '<p>' . esc_html( $zeile ) . '</p>'; }
	$hist = ''; if ( ! empty( $s['hist'] ) ) { $hist .= '<h4>Frühere Stände</h4>'; $mi = array(); foreach ( array_reverse( $s['hist'] ) as $x ) { $mi[] = array( 't' => wp_date( 'j. F Y', (int) $x['ts'] ), 'h' => '<div class="mxwt-s">' . wpautop( esc_html( $x['text'] ) ) . '</div>' ); } $hist .= mxen_md( $mi ); }
	return $h . '<details class="mxwt-s"><summary><b>Ganzen Stand lesen</b></summary>' . $out . $hist . '</details><p style="margin:10px 0 0">' . mxtf_form( 'mxwt_stand_neu', array(), 'Jetzt aktualisieren', 'mxk-btn mxk-btn2' ) . '</p>';
}
function mxwt_stand_html( $kurz = false ) {
	$s = mxwt_stand(); $typen = mxwt_typen(); $d = mxwt_tage(); $z = array(); $grenze = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -30 day' ) );
	foreach ( $d as $tag => $arten ) { if ( $tag < $grenze ) { continue; } foreach ( $arten as $typ => $l ) { $z[ $typ ] = ( $z[ $typ ] ?? 0 ) + count( $l ); } }
	$h = mxwt_css() . '<p class="mxk-small">Alma schreibt auf, was du erkannt und erreicht hast und wo du stehst.</p><div class="mxk-card" style="padding-bottom:4px">';
	$zz = array(); foreach ( array( 'erfolg', 'trigger', 'rueckfall', 'satz' ) as $k ) { if ( ! empty( $z[ $k ] ) ) { $zz[] = $typen[ $k ][0] . ' ' . (int) $z[ $k ] . ' ' . $typen[ $k ][1]; } }
	if ( $zz ) { $h .= '<p class="mxk-small">Letzte 30 Tage: ' . esc_html( implode( ' · ', $zz ) ) . '</p>'; }
	$h .= '</div>';
	if ( ! empty( $s['text'] ) ) {
		$out = ''; foreach ( preg_split( '/\n{1,}/', $s['text'] ) as $zeile ) { $zeile = trim( $zeile ); if ( '' === $zeile ) { continue; } $out .= preg_match( '/^(Erkenntnisse|Was ich erreicht habe|Wo ich gerade stehe)\s*:?$/u', $zeile ) ? '<h4>' . esc_html( rtrim( $zeile, ':' ) ) . '</h4>' : '<p>' . esc_html( $zeile ) . '</p>'; }
		$h .= '<div class="mxk-card mxwt-s"><p class="mxk-small">Stand vom ' . esc_html( wp_date( 'j. F Y, H:i', (int) $s['ts'] ) ) . '</p>' . $out . '</div>';
	} else { $h .= '<div class="mxk-card"><p>Noch kein Stand. Sobald du mit Alma gesprochen hast, entsteht er hier. Du kannst ihn auch gleich erstellen lassen.</p></div>'; }
	$h .= '<p>' . mxtf_form( 'mxwt_stand_neu', array(), 'Jetzt aktualisieren', 'mxk-btn' ) . '</p>';
	$sae = array(); foreach ( $d as $tag => $arten ) { foreach ( array( 'satz' => 'Satz', 'ritual' => 'Ritual', 'handlung' => 'Handlung' ) as $k => $nm ) { foreach ( (array) ( $arten[ $k ] ?? array() ) as $x ) { $sae[] = array( $tag, $k, $x['t'] ); } } }
	if ( $sae && ! $kurz ) { $h .= '<div class="mxk-card"><h3>Meine Sätze, Rituale und Handlungen</h3>'; foreach ( array_slice( $sae, 0, 25 ) as $x ) { $h .= '<div class="mxwt-e"><span>' . $typen[ $x[1] ][0] . '</span><div><b>' . esc_html( $typen[ $x[1] ][1] . ' · ' . wp_date( 'j.n.', strtotime( $x[0] . ' 12:00:00' ) ) ) . '</b><p>' . esc_html( $x[2] ) . '</p></div></div>'; } $h .= '</div>'; }
	if ( ! empty( $s['hist'] ) ) { $h .= '<h3 class="mxco-h">Frühere Stände</h3>'; $mi = array(); foreach ( array_reverse( $s['hist'] ) as $x ) { $mi[] = array( 't' => wp_date( 'j. F Y', (int) $x['ts'] ), 'h' => '<div class="mxwt-s">' . wpautop( esc_html( $x['text'] ) ) . '</div>' ); } $h .= '<div class="mxk-card">' . mxen_md( $mi ) . '</div>'; }
	return $h;
}
