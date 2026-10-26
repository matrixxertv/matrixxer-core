<?php
/**
 * Meine Entwicklung: Wo will ich nach dem Kurs stehen?
 * Vier Punkte (Zukunftsversion, andere Version, Stärken, tragende Sätze), je ein Feld.
 * Alma geht sie zu Beginn und nach jedem Überthema mit der Person durch, jede Änderung wird als datierte Version gespeichert.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxen_punkte() {
	return array(
		'zukunft'  => array( '🌅', 'Meine Zukunftsversion', 'Wo stehe ich, wenn der Kurs vorbei ist? Wie sieht mein Leben dann aus?', 'ZUKUNFT' ),
		'version'  => array( '🦋', 'Meine andere Version', 'Die Version von mir, bei der alles gelöst ist. Wie denkt, fühlt und handelt sie?', 'VERSION' ),
		'staerken' => array( '⭐', 'Meine Stärken', 'Was kann ich, was habe ich geschafft, was sehen andere in mir?', 'STAERKEN' ),
		'tragsatz' => array( '🌟', 'Meine tragenden Sätze', 'Sätze, die mich tragen und die ich glaube.', 'TRAGSATZ' ),
	);
}
function mxen_daten() { $d = get_user_meta( get_current_user_id(), 'mxen_d', true ); return is_array( $d ) ? $d : array(); }
function mxen_rev() { $d = get_user_meta( get_current_user_id(), 'mxen_rev', true ); return is_array( $d ) ? $d : array(); }
function mxen_aktuell( $k ) { $l = mxen_daten()[ $k ] ?? array(); return $l ? end( $l ) : null; }
function mxen_add( $k, $text, $quelle = 'selbst', $anlass = '' ) {
	$P = mxen_punkte(); $text = trim( (string) $text ); if ( ! isset( $P[ $k ] ) || '' === $text ) { return false; }
	$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 3000 ) : substr( $text, 0, 3000 );
	$d = mxen_daten(); $l = $d[ $k ] ?? array(); $last = $l ? end( $l ) : null;
	if ( $last && trim( $last['t'] ) === $text ) { $l[ count( $l ) - 1 ]['bt'] = time(); } else { $l[] = array( 'ts' => time(), 't' => $text, 'q' => $quelle, 'a' => $anlass ); }
	$d[ $k ] = array_slice( $l, -60 ); update_user_meta( get_current_user_id(), 'mxen_d', $d );
	return true;
}
// Fertige, noch nicht durchgegangene Überthemen. Rückgabe: neuestes + alle
function mxen_offen() {
	if ( ! function_exists( 'mxtf_programm' ) || ! function_exists( 'mxtf_prog' ) ) { return array(); }
	$p = mxtf_prog(); $rev = mxen_rev(); $o = array();
	foreach ( mxtf_programm() as $m ) {
		if ( empty( $m['sitzungen'] ) || in_array( $m['id'], $rev, true ) ) { continue; }
		$ok = true; foreach ( $m['sitzungen'] as $s ) { if ( empty( $p['done'][ $s['id'] ] ) ) { $ok = false; break; } }
		if ( $ok ) { $o[ $m['id'] ] = $m['titel']; }
	}
	return $o;
}
function mxen_modul_titel( $id ) { if ( function_exists( 'mxtf_programm' ) ) { foreach ( mxtf_programm() as $m ) { if ( $m['id'] === $id ) { return $m['titel']; } } } return ''; }

function mxen_karte() {
	$o = mxen_offen(); if ( ! $o ) { return ''; }
	$id = array_key_last( $o ); $t = $o[ $id ]; $start = 'start' === $id;
	return '<div class="mxk-card" style="border-left:4px solid #7c4dff"><h3>🌱 ' . ( $start ? 'Zum Start: Wo willst du nach dem Kurs stehen?' : 'Rückblick nach ' . esc_html( $t ) ) . '</h3><p>' . esc_html( mxtf_name() ) . ' geht mit dir die vier Punkte durch und hält fest, was sich verändert hat. So siehst du später, wie du dich entwickelt hast.</p><p>' . mxtf_form( 'mxen_start', array( 'm' => $id ), 'Jetzt mit ' . mxtf_name() . ' durchgehen', 'mxk-btn' ) . '</p></div>';
}
function mxen_css() { return '<style>.mxen-g{display:grid;gap:8px;margin:12px 0}.mxen-g.g4{grid-template-columns:repeat(4,minmax(0,1fr))}.mxen-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:64px;padding:8px 4px;border-radius:14px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10);color:inherit!important;text-decoration:none!important;text-align:center;box-sizing:border-box}.mxen-k i{font-style:normal;font-size:22px;line-height:1}.mxen-k span{font-size:12px;font-weight:700;line-height:1.15;overflow-wrap:anywhere}.mxen-k.on{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;border-color:#7c4dff}.mxen-g.klein .mxen-k{min-height:54px;background:rgba(201,161,59,.12);border-color:#c9a13b}.mxen-g.klein .mxen-k.on{background:#c9a13b;color:#1b1533!important}@media(max-width:420px){.mxen-k span{font-size:11px}}</style>'; }
function mxen_kachel_reihe( $items, $aktiv, $key, $basis, $cls = '' ) {
	$h = '<div class="mxen-g g4 ' . esc_attr( $cls ) . '">';
	foreach ( $items as $k => $x ) { $h .= '<a class="mxen-k' . ( $k === $aktiv ? ' on' : '' ) . '" href="' . esc_url( mxtf_url( array_merge( $basis, array( $key => $k ) ) ) ) . '"><i>' . $x[0] . '</i><span>' . esc_html( $x[1] ) . '</span></a>'; }
	return $h . '</div>';
}
function mxen_html() {
	$P = mxen_punkte(); $pk = isset( $_GET['wp'] ) ? sanitize_key( wp_unslash( $_GET['wp'] ) ) : 'zukunft'; if ( ! isset( $P[ $pk ] ) ) { $pk = 'zukunft'; }
	$kurz = array( 'zukunft' => 'Zukunftsversion', 'version' => 'Andere Version', 'staerken' => 'Stärken', 'tragsatz' => 'Tragende Sätze' ); $it = array(); foreach ( $P as $k => $x ) { $it[ $k ] = array( $x[0], $kurz[ $k ] ); }
	$h = mxen_karte() . '<div class="mxk-card"><h3>🧭 Wo will ich nach dem Kurs stehen?</h3><p class="mxk-small" style="margin:0">Wähle einen Punkt. Du kannst ihn selbst schreiben oder ändern, ' . esc_html( mxtf_name() ) . ' trägt ihn auch mit dir ein. Jede Änderung bleibt mit Datum erhalten.</p></div>'
		. mxen_kachel_reihe( $it, $pk, 'wp', array( 'v' => 'weg', 'wt' => 'ziel' ), 'klein' );
	$x = $P[ $pk ]; $a = mxen_aktuell( $pk ); $l = mxen_daten()[ $pk ] ?? array();
	$h .= '<div class="mxk-card"><h3>' . $x[0] . ' ' . esc_html( $x[1] ) . '</h3><p class="mxk-small">' . esc_html( $x[2] ) . '</p>'
		. ( $a ? '<p class="mxk-small" style="margin:0 0 6px">Stand: ' . esc_html( wp_date( 'j. F Y', (int) ( $a['bt'] ?? $a['ts'] ) ) ) . ( ! empty( $a['a'] ) ? ' · ' . esc_html( $a['a'] ) : '' ) . '</p>' : '<p class="mxk-small">Noch nichts eingetragen.</p>' )
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxen_save"><input type="hidden" name="wp" value="' . esc_attr( $pk ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<textarea name="p_' . esc_attr( $pk ) . '" rows="6" maxlength="3000" style="width:100%;box-sizing:border-box">' . esc_textarea( $a['t'] ?? '' ) . '</textarea><p style="margin:8px 0 0"><button class="mxk-btn">Speichern</button> ' . '</p></form>'
		. '<p style="margin:12px 0 0">' . mxtf_form( 'mxen_start', array( 'm' => '' ), 'Mit ' . mxtf_name() . ' durchgehen', 'mxk-btn mxk-btn2' ) . '</p></div>';
	if ( count( $l ) > 1 ) {
		$h .= '<h3 class="mxco-h">Verlauf: ' . esc_html( $x[1] ) . '</h3><div class="mxk-card">';
		foreach ( array_reverse( $l ) as $n => $v ) { $h .= '<div style="padding:10px 0;' . ( $n ? 'border-top:1px solid #e6e0fa' : '' ) . '"><small><b>' . esc_html( wp_date( 'j. F Y', (int) $v['ts'] ) ) . ' · ' . ( 'alma' === ( $v['q'] ?? '' ) ? esc_html( mxtf_name() ) : 'selbst' ) . ( ! empty( $v['a'] ) ? ' · ' . esc_html( $v['a'] ) : '' ) . '</b></small><p style="margin:4px 0 0;white-space:pre-wrap">' . esc_html( $v['t'] ) . '</p></div>'; }
		$h .= '</div>';
	}
	return $h;
}
// Zeitleiste aller Rückblicke: pro Tag, was sich bei welchem Punkt geändert hat
function mxen_zeitleiste_html() {
	$P = mxen_punkte(); $tage = array();
	foreach ( mxen_daten() as $k => $l ) { foreach ( $l as $v ) { if ( isset( $P[ $k ] ) ) { $tage[ wp_date( 'Y-m-d', (int) $v['ts'] ) ][] = array( $k, $v ); } } }
	if ( ! $tage ) { return '<div class="mxk-card"><p>Noch nichts da. Sobald du oder ' . esc_html( mxtf_name() ) . ' einen Punkt eintragen, entsteht hier deine Zeitleiste.</p></div>'; }
	$it = array();
	foreach ( $tage as $tag => $z ) {
		$q = array(); $b = ''; foreach ( $z as $e ) { $q[] = 'alma' === ( $e[1]['q'] ?? '' ) ? mxtf_name() : 'selbst'; $b .= '<p style="margin:6px 0 0"><b>' . $P[ $e[0] ][0] . ' ' . esc_html( $P[ $e[0] ][1] ) . '</b><br><span style="white-space:pre-wrap">' . esc_html( $e[1]['t'] ) . '</span></p>'; }
		$an = ''; foreach ( $z as $e ) { if ( ! empty( $e[1]['a'] ) ) { $an = $e[1]['a']; break; } }
		$it[] = array( 'tag' => $tag, 'html' => '<div style="padding:10px 0;border-top:1px solid #e6e0fa"><small><b>' . esc_html( wp_date( 'j. F Y', strtotime( $tag . ' 12:00:00' ) ) . ( $an ? ' · ' . $an : '' ) ) . '</b></small>' . $b . '</div>' );
	}
	return function_exists( 'mxco_gruppiert' ) ? '<div class="mxk-card">' . mxco_gruppiert( $it ) . '</div>' : '';
}
add_action( 'admin_post_mxen_save', function () {
	mxtf_post_ok();
	foreach ( mxen_punkte() as $k => $x ) { mxen_add( $k, sanitize_textarea_field( wp_unslash( $_POST[ 'p_' . $k ] ?? '' ) ), 'selbst', 'von dir eingetragen' ); }
	mxtf_back( array( 'v' => 'weg', 'wt' => 'ziel', 'wp' => sanitize_key( $_POST['wp'] ?? '' ), 'tm' => 'ok' ) );
} );
add_action( 'admin_post_mxen_start', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $m = sanitize_key( $_POST['m'] ?? '' );
	$c = mxtf_chat_lesen(); if ( $c ) { mxtf_gespr_speichern( $c ); }
	delete_user_meta( $uid, 'mxtf_chat' ); delete_user_meta( $uid, 'mxtf_chat_id' ); delete_user_meta( $uid, 'mxtf_chat_mem' );
	$titel = $m ? mxen_modul_titel( $m ) : '';
	update_user_meta( $uid, 'mxal_thema', array( 'key' => 'zukunft', 'art' => 'zukunft', 'tag' => current_time( 'Y-m-d' ), 'text' => 'Rückblick Meine Entwicklung', 'ts' => time(), 'mod' => $m, 'modtitel' => $titel ) );
	mxtf_back( array( 'v' => 'begleiter' ) );
} );
function mxen_stand_text() {
	$o = ''; foreach ( mxen_punkte() as $k => $x ) { $a = mxen_aktuell( $k ); $o .= '- ' . $x[1] . ': ' . ( $a ? $a['t'] : '(noch nichts eingetragen)' ) . "\n"; }
	return $o;
}
function mxen_prompt( $t ) {
	$P = mxen_punkte(); $m = array(); foreach ( $P as $k => $x ) { $m[] = '[[' . $x[3] . ': neuer Text]]'; }
	$anl = ! empty( $t['modtitel'] ) ? 'nach dem Überthema „' . $t['modtitel'] . '“' : 'zu Beginn des Kurses';
	return "\n\nTHEMA DIESES GESPRÄCHS: Rückblick „Wo will {{NAME}} nach dem Kurs stehen?“ (" . $anl . "). Es gibt vier Punkte: 1. Zukunftsversion, 2. andere Version, 3. Stärken, 4. tragende Sätze. Aktueller Stand:\n" . mxen_stand_text() . "\nGehe die vier Punkte der Reihe nach durch, immer nur einen Punkt und nur EINE Frage auf einmal. Bei jedem Punkt: Lies ihr den aktuellen Text kurz vor (falls vorhanden), frage, ob das noch stimmt oder was sich verändert hat, und was durch das Überthema neu dazugekommen ist. Wenn sie den Punkt beantwortet hat, formuliere den Text in ihren Worten (Ich-Form, 2 bis 5 Sätze, nichts hinzuerfinden) und schreibe ihn am Ende deiner Antwort in genau dieser Form: " . implode( ' ', $m ) . " (nur den Marker des gerade besprochenen Punktes). Auch wenn sich nichts geändert hat, schreibe den Marker mit dem bestehenden Text, damit der Rückblick gespeichert wird. Beim ersten Mal (noch nichts eingetragen) hilf ihr, den Punkt Schritt für Schritt zu formulieren. Danach geht es zum nächsten Punkt. Am Ende sagst du in einem Satz, was sich seit dem letzten Mal verändert hat.";
}
function mxen_opener( $t ) {
	$a = mxen_aktuell( 'zukunft' ); $n = function_exists( 'mxzt_name' ) ? mxzt_name() : '';
	return ( '' !== $n ? 'Hallo ' . $n . '.' : 'Hallo.' ) . ( ! empty( $t['modtitel'] ) ? ' Du hast ' . $t['modtitel'] . ' abgeschlossen. Schauen wir, wo du jetzt stehst.' : ' Schön, dass wir am Anfang schauen, wohin du willst.' ) . "\n\nPunkt 1: Meine Zukunftsversion." . ( $a ? "\nBisher steht dort:\n„" . ( function_exists( 'mb_substr' ) ? mb_substr( $a['t'], 0, 500 ) : $a['t'] ) . "“\n\nStimmt das noch, oder hat sich etwas verändert?" : "\nWo willst du stehen, wenn der Kurs vorbei ist? Beschreibe es mir so, wie es dir zuerst einfällt." );
}
// Marker von Alma: [[ZUKUNFT: ...]] usw.
function mxen_marker_verarbeiten( $reply ) {
	if ( false === strpos( $reply, '[[' ) ) { return $reply; }
	$map = array(); foreach ( mxen_punkte() as $k => $x ) { $map[ $x[3] ] = $k; } $map['STÄRKEN'] = 'staerken'; $neu = array(); $t = function_exists( 'mxal_thema' ) ? mxal_thema() : null; $anlass = $t && ! empty( $t['modtitel'] ) ? 'nach ' . $t['modtitel'] : 'zum Start';
	$alle = implode( '|', array_map( 'preg_quote', array_keys( $map ) ) );
	if ( preg_match_all( '/\[\[\s*(' . $alle . ')\s*:\s*(.+?)\s*\]\]/us', $reply, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) { if ( mxen_add( $map[ strtoupper( $x[1] ) ], $x[2], 'alma', $anlass ) ) { $neu[] = mxen_punkte()[ $map[ strtoupper( $x[1] ) ] ][1]; } }
		$reply = trim( preg_replace( '/\s*\[\[\s*(' . $alle . ')\s*:\s*.+?\s*\]\]/us', '', $reply ) );
		if ( $neu && $t && 'zukunft' === $t['art'] ) {
			$rev = mxen_rev(); $id = $t['mod'] ?? '';
			if ( $id ) { $off = mxen_offen(); foreach ( $off as $oid => $tt ) { $rev[] = $oid; if ( $oid === $id ) { break; } } update_user_meta( get_current_user_id(), 'mxen_rev', array_values( array_unique( $rev ) ) ); }
		}
	}
	if ( $neu ) { $reply .= "\n\n📌 Bei „Meine Entwicklung“ festgehalten: " . implode( ', ', $neu ); }
	return $reply;
}
