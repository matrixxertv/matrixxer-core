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
function mxen_add( $k, $text, $quelle = 'selbst', $anlass = '', $neu_teil = '' ) {
	$P = mxen_punkte(); $text = trim( (string) $text ); if ( ! isset( $P[ $k ] ) || '' === $text ) { return false; }
	$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 3000 ) : substr( $text, 0, 3000 );
	$d = mxen_daten(); $l = $d[ $k ] ?? array(); $last = $l ? end( $l ) : null;
	if ( $last && trim( $last['t'] ) === $text ) { $l[ count( $l ) - 1 ]['bt'] = time(); } else { $e = array( 'ts' => time(), 't' => $text, 'q' => $quelle, 'a' => $anlass ); if ( '' !== trim( (string) $neu_teil ) ) { $e['n'] = trim( (string) $neu_teil ); } $l[] = $e; }
	$d[ $k ] = array_slice( $l, -60 ); update_user_meta( get_current_user_id(), 'mxen_d', $d );
	return true;
}

// ---------------------------------------------------------------------------
// Vorschläge: Alma legt neue tragende Sätze und Stärken bereit, du bestätigst mit einem Tipp.
// Nichts wird ungefragt eingetragen. Gespeichert in mxen_vor, abgelehnte Texte in mxen_vor_abg.
// ---------------------------------------------------------------------------
function mxen_vor_punkte() { return array( 'tragsatz', 'staerken' ); }
function mxen_u( $a = array() ) { return mxtf_url( $a ) . '#mxtf-hub'; }
function mxen_vor() { $d = get_user_meta( get_current_user_id(), 'mxen_vor', true ); return is_array( $d ) ? $d : array(); }
function mxen_vor_save( $l ) { update_user_meta( get_current_user_id(), 'mxen_vor', array_values( array_slice( $l, -120 ) ) ); }
function mxen_norm( $t ) { $t = mb_strtolower( (string) $t ); return trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $t ) ); }
function mxen_schon_da( $k, $text ) {
	$n = mxen_norm( $text ); if ( '' === $n ) { return true; }
	$a = mxen_aktuell( $k ); if ( $a && false !== strpos( mxen_norm( $a['t'] ), $n ) ) { return true; }
	foreach ( mxen_vor() as $v ) { if ( $v['k'] === $k && mxen_norm( $v['t'] ) === $n ) { return true; } }
	$abg = get_user_meta( get_current_user_id(), 'mxen_vor_abg', true ); if ( is_array( $abg ) && in_array( md5( $n ), $abg, true ) ) { return true; }
	return false;
}
function mxen_vor_add( $k, $text, $anlass = '', $quelle = 'alma', $ab = '' ) {
	if ( ! in_array( $k, mxen_vor_punkte(), true ) ) { return false; }
	$text = mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) ), 0, 400 );
	if ( '' === $text || mxen_schon_da( $k, $text ) ) { return false; }
	$l = mxen_vor(); $e = array( 'id' => wp_generate_password( 8, false ), 'k' => $k, 't' => $text, 'a' => $anlass, 'q' => $quelle, 'ts' => time() ); $ab = mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $ab ) ) ), 0, 400 ); if ( '' !== $ab && 'tragsatz' === $k ) { $e['ab'] = $ab; } $l[] = $e;
	mxen_vor_save( $l ); return true;
}
// Neuen Satz/neue Stärke unten an den bestehenden Text hängen (neue Version mit Datum)
function mxen_anfuegen( $k, $text, $anlass = '', $quelle = 'alma' ) {
	$a = mxen_aktuell( $k ); $alt = $a ? trim( (string) $a['t'] ) : ''; $neu = '' === $alt ? $text : $alt . "\n" . $text;
	while ( mb_strlen( $neu ) > 3000 && false !== strpos( $neu, "\n" ) ) { $neu = substr( $neu, strpos( $neu, "\n" ) + 1 ); }
	return mxen_add( $k, $neu, $quelle, $anlass, $text );
}
// Einmalig: frühere Sätze und Erfolge aus bisherigen Sitzungen, Meine Tage und Klartraum-Notizen als Vorschläge bereitlegen
function mxen_alt_sammeln() {
	$uid = get_current_user_id(); if ( ! $uid || get_user_meta( $uid, 'mxen_alt_ok', true ) ) { return; }
	update_user_meta( $uid, 'mxen_alt_ok', time() );
	$sitz = function_exists( 'mxtf_sitzungen' ) ? mxtf_sitzungen() : array(); $c = array();
	if ( function_exists( 'mxtf_daten' ) ) {
		foreach ( mxtf_daten() as $e ) {
			$t = trim( (string) ( $e['f']['neu'] ?? '' ) ); if ( '' === $t ) { continue; }
			$ti = $sitz[ (string) ( $e['t'] ?? '' ) ]['titel'] ?? ''; $c[] = array( 'tragsatz', $t, (int) ( $e['ts'] ?? 0 ), '' !== $ti ? 'Sitzung „' . $ti . '“' : 'aus einem Gespräch mit ' . mxtf_name() );
		}
	}
	if ( function_exists( 'mxtf_prog' ) ) {
		$p = mxtf_prog();
		foreach ( (array) $p['neu'] as $id => $t ) { $t = trim( (string) $t ); if ( '' === $t ) { continue; } $c[] = array( 'tragsatz', $t, (int) ( $p['done'][ $id ]['ts'] ?? 0 ), isset( $sitz[ $id ] ) ? 'Sitzung „' . $sitz[ $id ]['titel'] . '“' : 'aus einer Sitzung' ); }
	}
	if ( function_exists( 'mxwt_tage' ) ) {
		foreach ( mxwt_tage() as $tag => $arten ) {
			$ts = (int) strtotime( $tag . ' 12:00:00' );
			foreach ( (array) ( $arten['satz'] ?? array() ) as $x ) { $c[] = array( 'tragsatz', $x['t'], $ts, 'Meine Tage' ); }
			foreach ( (array) ( $arten['erfolg'] ?? array() ) as $x ) { $c[] = array( 'staerken', $x['t'], $ts, 'Meine Tage, Erfolg' ); }
		}
	}
	if ( function_exists( 'mxkt_notizen' ) ) {
		foreach ( mxkt_notizen() as $x ) { if ( 'satz' === ( $x['typ'] ?? '' ) ) { $c[] = array( 'tragsatz', $x['t'], (int) strtotime( ( $x['ts'] ?? '' ) . ' 12:00:00' ), 'Klartraum-Unterricht' ); } }
	}
	usort( $c, function ( $a, $b ) { return $b[2] <=> $a[2]; } );
	$z = array( 'tragsatz' => 0, 'staerken' => 0 ); $max = array( 'tragsatz' => 40, 'staerken' => 15 ); $l = array();
	foreach ( $c as $x ) {
		if ( $z[ $x[0] ] >= $max[ $x[0] ] ) { continue; }
		if ( mxen_vor_add( $x[0], $x[1], $x[3] . ( $x[2] > 0 ? ' vom ' . wp_date( 'j.n.Y', $x[2] ) : '' ), 'alt' ) ) { $z[ $x[0] ]++; }
	}
}
function mxen_vor_zeile( $v ) {
	$P = mxen_punkte(); $x = $P[ $v['k'] ];
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxen-vz"><input type="hidden" name="action" value="mxen_vor"><input type="hidden" name="id" value="' . esc_attr( $v['id'] ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<small><b>' . $x[0] . ' ' . esc_html( $x[1] ) . '</b>' . ( ! empty( $v['a'] ) ? ' · ' . esc_html( $v['a'] ) : '' ) . '</small>'
		. ( ! empty( $v['ab'] ) ? '<br><small>löst ab: „' . esc_html( $v['ab'] ) . '“</small>' : '' ) . '<input type="hidden" name="ab" value="' . esc_attr( $v['ab'] ?? '' ) . '">'
		. '<textarea name="t" rows="2" maxlength="400">' . esc_textarea( $v['t'] ) . '</textarea>'
		. '<div class="mxen-vb"><button class="mxk-btn" name="do" value="ok">✓ Übernehmen</button><button class="mxk-btn mxk-btn2" name="do" value="no">Verwerfen</button></div></form>';
}
function mxen_vor_html( $voll = true ) {
	$l = mxen_vor(); $P = mxen_punkte(); $neu = array(); $alt = array();
	foreach ( array_reverse( $l ) as $v ) { if ( isset( $P[ $v['k'] ] ) ) { if ( 'alt' === ( $v['q'] ?? '' ) ) { $alt[] = $v; } else { $neu[] = $v; } } }
	$n = count( $neu ) + count( $alt ); if ( ! $n ) { return ''; }
	if ( ! $voll ) { return '<div class="mxk-card" style="border-left:4px solid #c9a13b"><p style="margin:0">💡 <b>' . ( 1 === $n ? '1 Vorschlag wartet' : (int) $n . ' Vorschläge warten' ) . '</b> auf dein Okay. <a href="' . esc_url( mxen_u( array( 'v' => 'weg', 'wt' => 'ziel' ) ) ) . '">Ansehen</a></p></div>'; }
	$h = '';
	if ( $neu ) { $h .= '<div class="mxk-card" style="border-left:4px solid #c9a13b"><h3>💡 Vorschläge von ' . esc_html( mxtf_name() ) . '</h3><p class="mxk-small" style="margin:0 0 4px">Tippe auf Übernehmen, dann steht es bei dir. Den Text kannst du vorher ändern.</p>' . implode( '', array_map( 'mxen_vor_zeile', $neu ) ) . '</div>'; }
	if ( $alt ) { $h .= '<details class="mxk-card" style="border-left:4px solid #c9a13b"' . ( $neu ? '' : ' open' ) . '><summary><b>🕰 Aus früheren Sitzungen (' . count( $alt ) . ')</b></summary><p class="mxk-small" style="margin:6px 0 4px">Das hast du bisher gesagt. Übernimm, was dich tragen soll, und verwirf den Rest.</p>' . implode( '', array_map( 'mxen_vor_zeile', $alt ) ) . '</details>'; }
	return $h;
}
function mxen_vor_hinweis() { return mxen_vor_html( false ); }
add_action( 'admin_post_mxen_vor', function () {
	mxtf_post_ok(); $id = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); $ok = 'ok' === ( $_POST['do'] ?? '' ); $hit = null; $rest = array();
	foreach ( mxen_vor() as $v ) { if ( null === $hit && $v['id'] === $id ) { $hit = $v; } else { $rest[] = $v; } }
	$k = $hit ? $hit['k'] : 'tragsatz';
	if ( $hit ) {
		mxen_vor_save( $rest );
		if ( $ok ) {
			$t = mb_substr( trim( preg_replace( '/\s+/u', ' ', sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ) ), 0, 400 ); if ( '' === $t ) { $t = $hit['t']; }
			$an = ! empty( $hit['a'] ) ? $hit['a'] : 'Vorschlag bestätigt'; mxen_anfuegen( $k, $t, $an, 'alma' );
			if ( 'tragsatz' === $k && ! empty( $hit['ab'] ) ) { mxen_pa_add( $hit['ab'], $t, time(), 'Meine Entwicklung' ); }
		} else {
			$abg = get_user_meta( get_current_user_id(), 'mxen_vor_abg', true ); $abg = is_array( $abg ) ? $abg : array(); $abg[] = md5( mxen_norm( $hit['t'] ) ); update_user_meta( get_current_user_id(), 'mxen_vor_abg', array_slice( array_unique( $abg ), -300 ) );
		}
	}
	mxtf_back( array( 'v' => 'weg', 'wt' => 'ziel', 'wp' => $k, 'tm' => 'ok' ) );
} );
// Hinweis für Alma: Vorschläge bereitlegen (in allen Gesprächen und Sitzungen)
function mxen_vor_prompt() {
	$s = ''; foreach ( mxen_vor_punkte() as $k ) { $a = mxen_aktuell( $k ); if ( $a ) { $s .= '- ' . mxen_punkte()[ $k ][1] . ' (schon eingetragen): ' . mb_substr( str_replace( "\n", ' / ', $a['t'] ), 0, 500 ) . "\n"; } }
	return "\n\nMEINE ENTWICKLUNG, VORSCHLÄGE: Entsteht im Gespräch ein neuer tragender Satz, den {{NAME}} selbst gesagt hat und der für sie stimmig ist, oder zeigt sich eine echte, belegte Stärke (etwas, das sie kann, geschafft hat oder was andere in ihr sehen), dann lege das als Vorschlag für ihre Seite „Meine Entwicklung“ bereit. Hänge dazu am Ende deiner Antwort eine eigene Zeile an: [[VORSCHLAGSATZ: der Satz in Ich-Form, möglichst in ihren Worten]] (löst der neue Satz einen konkreten alten Glaubenssatz von ihr ab, hänge ihn an: [[VORSCHLAGSATZ: neuer Satz | ALT: der alte Glaubenssatz in ihren Worten]]) oder [[VORSCHLAGSTAERKE: die Stärke in Ich-Form, ein Satz mit Beleg aus ihrem Leben]]. Sie bestätigt den Vorschlag danach selbst mit einem Tipp, es wird also nichts ungefragt eingetragen. Regeln: höchstens ein Vorschlag pro Antwort, nur Dinge aus ihren eigenen Worten, nichts erfinden, nichts doppelt. Ist ihre Aussage noch vage, frage zuerst in EINEM Satz gezielt nach, damit sie den Satz oder die Stärke genau formulieren kann, und lege ihn erst dann bereit. Sag ihr im Text kurz, dass du etwas zum Bestätigen bereitgelegt hast." . ( '' !== $s ? "\nDas steht bei „Meine Entwicklung“ schon (nichts davon noch einmal vorschlagen):\n" . $s : '' ) . ( count( mxen_vor() ) ? "\nAktuell warten " . count( mxen_vor() ) . " Vorschläge auf ihr Okay.\n" : '' );
}
function mxen_abschluss_prompt() {
	return "\n\nLETZTER SCHRITT, MEINE ENTWICKLUNG: Bevor du die Sitzung abschließt, frage {{NAME}} einmal in einem Satz, ob aus dieser Sitzung ein tragender Satz oder eine neu erkannte Stärke bei „Meine Entwicklung“ festgehalten werden soll. Gibt es einen Kandidaten, nenne ihn wörtlich in Anführungszeichen. Sagt sie ja oder nennt sie selbst etwas, lege es mit der Vorschlagszeile bereit ([[VORSCHLAGSATZ: ...]] oder [[VORSCHLAGSTAERKE: ...]]). Hat sie den Satz oder die Stärke schon vorher selbst formuliert, lege ihn gleich ohne Rückfrage bereit und sag, dass er zum Bestätigen bei „Meine Entwicklung“ liegt.";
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
function mxen_css() { return '<style>.mxen-g{display:grid;gap:8px;margin:12px 0}.mxen-g.g4{grid-template-columns:repeat(4,minmax(0,1fr))}.mxen-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:64px;padding:8px 4px;border-radius:14px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10);color:inherit!important;text-decoration:none!important;text-align:center;box-sizing:border-box}.mxen-k i{font-style:normal;font-size:22px;line-height:1}.mxen-k span{font-size:12px;font-weight:700;line-height:1.15;overflow-wrap:anywhere}.mxen-k.on{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;border-color:#7c4dff}.mxen-g.klein .mxen-k{min-height:54px;background:rgba(201,161,59,.12);border-color:#c9a13b}.mxen-g.klein .mxen-k.on{background:#c9a13b;color:#1b1533!important}.mxen-rahmen{margin:14px 0;padding:10px 12px 4px;border-radius:18px;border:2px solid rgba(124,77,255,.55);background:rgba(124,77,255,.05);box-sizing:border-box}.mxen-rt{font-size:13px;font-weight:800;margin:0 0 2px 2px;color:#5b3bd6}.mxen-rahmen .mxen-g{margin:8px 0}.mxen-pa{padding:10px 0;border-top:1px solid #e6e0fa}.mxen-pg{display:grid;grid-template-columns:1fr 28px 1fr;gap:6px;align-items:stretch;margin-top:6px}.mxen-pg>div{padding:10px 12px;border-radius:12px;box-sizing:border-box}.mxen-pg .al{background:rgba(192,80,77,.10);border-left:4px solid #c0504d}.mxen-pg .ne{background:rgba(46,160,110,.12);border-left:4px solid #2ea06e}.mxen-pg .pf{display:flex;align-items:center;justify-content:center;padding:0;font-size:20px;font-weight:800;color:#7c4dff}.mxen-pg span{display:block;font-size:11px;font-weight:700;opacity:.75;margin-bottom:3px}.mxen-pg p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}@media(max-width:560px){.mxen-pg{grid-template-columns:1fr}.mxen-pg .pf{transform:rotate(90deg);height:22px}}.mxen-pz textarea{width:100%;box-sizing:border-box;margin:4px 0}.mxen-vz{padding:10px 0;border-top:1px solid #e6e0fa}.mxen-vz textarea{width:100%;box-sizing:border-box;margin:6px 0}.mxen-vb{display:grid;grid-template-columns:1fr 1fr;gap:8px}.mxen-vb .mxk-btn{width:100%;box-sizing:border-box;text-align:center;margin:0}@media(max-width:420px){.mxen-k span{font-size:11px}}</style>'; }
// Leiste mit den vier Punkten: bleibt bei jedem Reiter sichtbar.
// Mein Ziel: Punkt wählen. Mein Verlauf: nach Punkt filtern (nochmal tippen = alle). Wo stehe ich / Meine Tage: springt zu Mein Ziel.
function mxen_punkte_leiste( $wt ) {
	$P = mxen_punkte(); $kurz = array( 'zukunft' => 'Zukunftsversion', 'version' => 'Andere Version', 'staerken' => 'Stärken', 'tragsatz' => 'Tragende Sätze' );
	$pk = isset( $_GET['wp'] ) ? sanitize_key( wp_unslash( $_GET['wp'] ) ) : ''; if ( ! isset( $P[ $pk ] ) ) { $pk = ''; }
	if ( 'ziel' === $wt && '' === $pk ) { $pk = 'zukunft'; }
	if ( ! in_array( $wt, array( 'ziel', 'verlauf' ), true ) ) { $pk = ''; }
	$ziel = 'verlauf' === $wt ? 'verlauf' : 'ziel';
	$h = '<div class="mxen-g g4 klein">';
	foreach ( $P as $k => $x ) {
		$an = $k === $pk; $a = array( 'v' => 'weg', 'wt' => $ziel ); if ( ! ( 'verlauf' === $wt && $an ) ) { $a['wp'] = $k; }
		$h .= '<a class="mxen-k' . ( $an ? ' on' : '' ) . '" href="' . esc_url( mxen_u( $a ) ) . '"><i>' . $x[0] . '</i><span>' . esc_html( $kurz[ $k ] ) . '</span></a>';
	}
	return $h . '</div>';
}
// Eine gespeicherte Version: ist etwas dazugekommen, steht das Neue vorn, der ganze Text darunter zum Aufklappen
function mxen_text_html( $v ) {
	if ( ! empty( $v['n'] ) ) { return '<span style="white-space:pre-wrap">➕ ' . esc_html( $v['n'] ) . '</span><details style="margin-top:4px"><summary class="mxk-small">Ganzer Text zu diesem Zeitpunkt</summary><span style="white-space:pre-wrap">' . esc_html( $v['t'] ) . '</span></details>'; }
	return '<span style="white-space:pre-wrap">' . esc_html( $v['t'] ) . '</span>';
}
function mxen_kachel_reihe( $items, $aktiv, $key, $basis, $cls = '' ) {
	$h = '<div class="mxen-g ' . esc_attr( $cls ) . '" style="grid-template-columns:repeat(' . max( 1, count( $items ) ) . ',minmax(0,1fr))">';
	foreach ( $items as $k => $x ) { $h .= '<a class="mxen-k' . ( $k === $aktiv ? ' on' : '' ) . '" href="' . esc_url( mxen_u( array_merge( $basis, array( $key => $k ) ) ) ) . '"><i>' . $x[0] . '</i><span>' . esc_html( $x[1] ) . '</span></a>'; }
	return $h . '</div>';
}
function mxen_html() {
	$P = mxen_punkte(); $pk = isset( $_GET['wp'] ) ? sanitize_key( wp_unslash( $_GET['wp'] ) ) : 'zukunft'; if ( ! isset( $P[ $pk ] ) ) { $pk = 'zukunft'; }
	$kurz = array( 'zukunft' => 'Zukunftsversion', 'version' => 'Andere Version', 'staerken' => 'Stärken', 'tragsatz' => 'Tragende Sätze' ); $it = array(); foreach ( $P as $k => $x ) { $it[ $k ] = array( $x[0], $kurz[ $k ] ); }
	$h = '<div class="mxk-card"><h3>🧭 Wo will ich nach dem Kurs stehen?</h3><p class="mxk-small" style="margin:0">Du kannst jeden Punkt selbst schreiben oder ändern, ' . esc_html( mxtf_name() ) . ' trägt ihn auch mit dir ein. Jede Änderung bleibt mit Datum erhalten.</p></div>';
	$x = $P[ $pk ]; $a = mxen_aktuell( $pk ); $l = mxen_daten()[ $pk ] ?? array();
	$h .= '<div class="mxk-card"><h3>' . $x[0] . ' ' . esc_html( $x[1] ) . '</h3><p class="mxk-small">' . esc_html( $x[2] ) . '</p>'
		. ( $a ? '<p class="mxk-small" style="margin:0 0 6px">Stand: ' . esc_html( wp_date( 'j. F Y', (int) ( $a['bt'] ?? $a['ts'] ) ) ) . ( ! empty( $a['a'] ) ? ' · ' . esc_html( $a['a'] ) : '' ) . '</p>' : '<p class="mxk-small">Noch nichts eingetragen.</p>' )
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxen_save"><input type="hidden" name="wp" value="' . esc_attr( $pk ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<textarea name="p_' . esc_attr( $pk ) . '" rows="6" maxlength="3000" style="width:100%;box-sizing:border-box">' . esc_textarea( $a['t'] ?? '' ) . '</textarea><p style="margin:8px 0 0"><button class="mxk-btn">Speichern</button> ' . '</p></form>'
		. '<p style="margin:12px 0 0">' . mxtf_form( 'mxen_start', array( 'm' => '' ), 'Mit ' . mxtf_name() . ' durchgehen', 'mxk-btn mxk-btn2' ) . '</p></div>';
	if ( count( $l ) > 1 ) {
		$h .= '<h3 class="mxco-h">Verlauf: ' . esc_html( $x[1] ) . '</h3><div class="mxk-card">';
		foreach ( array_reverse( $l ) as $n => $v ) { $h .= '<div style="padding:10px 0;' . ( $n ? 'border-top:1px solid #e6e0fa' : '' ) . '"><small><b>' . esc_html( wp_date( 'j. F Y', (int) $v['ts'] ) ) . ' · ' . ( 'alma' === ( $v['q'] ?? '' ) ? esc_html( mxtf_name() ) : 'selbst' ) . ( ! empty( $v['a'] ) ? ' · ' . esc_html( $v['a'] ) : '' ) . '</b></small><p style="margin:4px 0 0">' . mxen_text_html( $v ) . '</p></div>'; }
		$h .= '</div>';
	}
	return $h;
}
// Zeitleiste aller Rückblicke: pro Tag, was sich bei welchem Punkt geändert hat
function mxen_zeitleiste_html( $nur = '' ) {
	$P = mxen_punkte(); $tage = array(); if ( ! isset( $P[ $nur ] ) ) { $nur = ''; }
	foreach ( mxen_daten() as $k => $l ) { if ( '' !== $nur && $k !== $nur ) { continue; } foreach ( $l as $v ) { if ( isset( $P[ $k ] ) ) { $tage[ wp_date( 'Y-m-d', (int) $v['ts'] ) ][] = array( $k, $v ); } } }
	if ( ! $tage ) { return '<div class="mxk-card"><p>' . ( '' !== $nur ? 'Bei „' . esc_html( $P[ $nur ][1] ) . '“ ist noch nichts eingetragen.' : 'Noch nichts da. Sobald du oder ' . esc_html( mxtf_name() ) . ' einen Punkt eintragen, entsteht hier deine Zeitleiste.' ) . '</p></div>'; }
	krsort( $tage ); $it = array();
	foreach ( $tage as $tag => $z ) {
		$b = ''; foreach ( $z as $e ) { $b .= '<p style="margin:6px 0 0"><b>' . $P[ $e[0] ][0] . ' ' . esc_html( $P[ $e[0] ][1] ) . '</b>' . ( 'alma' === ( $e[1]['q'] ?? '' ) ? ' <small>· ' . esc_html( mxtf_name() ) . '</small>' : ' <small>· selbst</small>' ) . '<br>' . mxen_text_html( $e[1] ) . '</p>'; }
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
	// Vorschläge (zum Bestätigen): [[VORSCHLAGSATZ: ...]] und [[VORSCHLAGSTAERKE: ...]]
	$vor = array();
	if ( preg_match_all( '/\[\[\s*(VORSCHLAGSATZ|VORSCHLAGSTAERKE)\s*:\s*(.+?)\s*\]\]/us', $reply, $vm, PREG_SET_ORDER ) ) {
		$ctx = isset( $GLOBALS['mxen_ctx'] ) && '' !== $GLOBALS['mxen_ctx'] ? $GLOBALS['mxen_ctx'] : 'Gespräch mit ' . mxtf_name();
		foreach ( $vm as $x ) { $k = 'VORSCHLAGSATZ' === strtoupper( $x[1] ) ? 'tragsatz' : 'staerken'; $nt = $x[2]; $ab = ''; if ( preg_match( '/^(.*?)\s*\|\s*ALT\s*:\s*(.+)$/us', $x[2], $pm ) ) { $nt = $pm[1]; $ab = $pm[2]; } if ( mxen_vor_add( $k, $nt, $ctx . ' am ' . wp_date( 'j.n.Y' ), 'alma', $ab ) ) { $vor[] = array( $k, mb_substr( trim( $nt ), 0, 160 ) ); } }
		$reply = trim( preg_replace( '/\s*\[\[\s*(VORSCHLAGSATZ|VORSCHLAGSTAERKE)\s*:\s*.+?\s*\]\]/us', '', $reply ) );
	}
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
	if ( $vor ) { $reply .= "\n\n💡 Zum Bestätigen bei „Meine Entwicklung“ bereitgelegt:\n" . implode( "\n", array_map( function ( $v ) { return '• ' . mxen_punkte()[ $v[0] ][1] . ': ' . $v[1]; }, $vor ) ) . "\nTippe dort unter „Mein Ziel“ auf Übernehmen."; }
	return $reply;
}

// ---------------------------------------------------------------------------
// Alt → Neu: Gegenüberstellung alter Glaubenssätze und neuer tragender Sätze.
// Quellen: Wandel-Sitzungen und -Themen (mxtf_d), Beobachter-Glaubenssätze (mxbo_gs),
// bestätigte Vorschläge und Funde (mxen_pa). Lücken sucht Alma in den gespeicherten Gesprächen.
// ---------------------------------------------------------------------------
function mxen_pa() { $d = get_user_meta( get_current_user_id(), 'mxen_pa', true ); return is_array( $d ) ? $d : array(); }
function mxen_pa_vor() { $d = get_user_meta( get_current_user_id(), 'mxen_pa_vor', true ); return is_array( $d ) ? $d : array(); }
function mxen_pa_k( $t ) { return mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ), 0, 300 ); }
function mxen_pa_gleich( $a, $b ) { $a = mxen_norm( $a ); $b = mxen_norm( $b ); if ( '' === $a || '' === $b ) { return false; } return $a === $b || false !== strpos( $a, $b ) || false !== strpos( $b, $a ); }
function mxen_pa_add( $alt, $neu, $ts = 0, $q = '' ) {
	$alt = mxen_pa_k( $alt ); $neu = mxen_pa_k( $neu ); if ( '' === $neu && '' === $alt ) { return false; }
	$l = mxen_pa(); foreach ( $l as $x ) { if ( mxen_pa_gleich( $x['neu'], $neu ) && mxen_pa_gleich( $x['alt'], $alt ) ) { return false; } }
	$l[] = array( 'id' => wp_generate_password( 8, false ), 'alt' => $alt, 'neu' => $neu, 'ts' => $ts > 0 ? (int) $ts : time(), 'q' => $q );
	update_user_meta( get_current_user_id(), 'mxen_pa', array_slice( $l, -300 ) ); return true;
}
// Alle bekannten Paare, zusammengeführt. Rückgabe: array( vollständige/halbe Paare, offene alte Sätze ohne neuen Satz )
function mxen_paare_sammeln() {
	$roh = array();
	if ( function_exists( 'mxtf_daten' ) ) {
		$sitz = function_exists( 'mxtf_sitzungen' ) ? mxtf_sitzungen() : array();
		foreach ( mxtf_daten() as $e ) {
			$alt = mxen_pa_k( $e['f']['gedanke'] ?? '' ); $neu = mxen_pa_k( $e['f']['neu'] ?? '' ); if ( '' === $alt && '' === $neu ) { continue; }
			$id = (string) ( $e['t'] ?? '' ); $q = '';
			if ( isset( $sitz[ $id ] ) ) { $q = 'Sitzung „' . $sitz[ $id ]['titel'] . '“'; } elseif ( function_exists( 'mxtf_thema' ) && ( $th = mxtf_thema( $id ) ) ) { $q = 'Thema „' . $th[0] . '“'; } else { $q = 'Wandel'; }
			$roh[] = array( 'alt' => $alt, 'neu' => $neu, 'ts' => (int) ( $e['ts'] ?? 0 ), 'q' => $q, 's' => '' );
		}
	}
	if ( function_exists( 'mxbo_liste' ) ) {
		foreach ( mxbo_liste( 'mxbo_gs' ) as $g ) {
			$alt = mxen_pa_k( $g['t'] ?? '' ); if ( '' === $alt ) { continue; }
			$roh[] = array( 'alt' => $alt, 'neu' => mxen_pa_k( $g['n'] ?? '' ), 'ts' => (int) ( $g['ts'] ?? 0 ), 'q' => 'Beobachter, Glaubenssätze' . ( ! empty( $g['th'] ) ? ' · ' . $g['th'] : '' ), 's' => ! empty( $g['s'] ) ? 'Wie stark geglaubt: ' . (int) $g['s'] . ' von 5' : '' );
		}
	}
	foreach ( mxen_pa() as $x ) { $roh[] = array( 'alt' => $x['alt'], 'neu' => $x['neu'], 'ts' => (int) $x['ts'], 'q' => (string) ( $x['q'] ?? '' ), 's' => '' ); }
	$o = array();
	foreach ( $roh as $p ) {
		$hit = -1;
		foreach ( $o as $i => $e ) {
			if ( '' !== $p['neu'] && mxen_pa_gleich( $e['neu'], $p['neu'] ) && ( '' === $e['alt'] || '' === $p['alt'] || mxen_pa_gleich( $e['alt'], $p['alt'] ) ) ) { $hit = $i; break; }
			if ( '' === $p['neu'] && '' !== $p['alt'] && '' === $e['neu'] && mxen_pa_gleich( $e['alt'], $p['alt'] ) ) { $hit = $i; break; }
			if ( '' !== $p['neu'] && '' === $e['neu'] && '' !== $e['alt'] && '' !== $p['alt'] && mxen_pa_gleich( $e['alt'], $p['alt'] ) ) { $hit = $i; break; }
		}
		if ( $hit < 0 ) { $o[] = $p; continue; }
		$e = $o[ $hit ];
		if ( '' === $e['alt'] && '' !== $p['alt'] ) { $e['alt'] = $p['alt']; }
		if ( '' === $e['neu'] && '' !== $p['neu'] ) { $e['neu'] = $p['neu']; }
		if ( '' === $e['s'] && '' !== $p['s'] ) { $e['s'] = $p['s']; }
		if ( $p['ts'] > $e['ts'] ) { $e['ts'] = $p['ts']; }
		$o[ $hit ] = $e;
	}
	usort( $o, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	$paare = array(); $offen = array();
	foreach ( $o as $p ) { if ( '' === $p['neu'] ) { $offen[] = $p; } else { $paare[] = $p; } }
	return array( $paare, $offen );
}
// Gespeicherte Gespräche, die Alma noch nicht durchsucht hat (neueste zuerst)
function mxen_luecken_kandidaten() {
	$uid = get_current_user_id(); $done = get_user_meta( $uid, 'mxen_pa_done', true ); $done = is_array( $done ) ? $done : array(); $o = array();
	$zaehle = function ( $msgs ) { $n = 0; foreach ( (array) $msgs as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { $n++; } } return $n; };
	$ch = get_user_meta( $uid, 'mxtf_chats', true );
	if ( is_array( $ch ) ) {
		foreach ( $ch as $id => $liste ) {
			if ( isset( $liste['msgs'] ) ) { $liste = array( $liste ); }
			foreach ( (array) $liste as $x ) {
				if ( empty( $x['msgs'] ) || $zaehle( $x['msgs'] ) < 2 ) { continue; }
				$key = 's:' . $id . ':' . (int) ( $x['ts'] ?? 0 ); if ( isset( $done[ $key ] ) ) { continue; }
				$o[] = array( 'key' => $key, 'ts' => (int) ( $x['ts'] ?? 0 ), 'q' => 'Sitzung „' . ( $x['t'] ?? $id ) . '“', 'msgs' => $x['msgs'] );
			}
		}
	}
	$g = get_user_meta( $uid, 'mxtf_gespr', true );
	if ( is_array( $g ) ) {
		foreach ( $g as $cid => $x ) {
			if ( empty( $x['msgs'] ) || $zaehle( $x['msgs'] ) < 2 ) { continue; }
			$key = 'g:' . $cid; if ( isset( $done[ $key ] ) ) { continue; }
			$o[] = array( 'key' => $key, 'ts' => (int) ( $x['ts'] ?? 0 ), 'q' => 'Gespräch mit ' . mxtf_name(), 'msgs' => $x['msgs'] );
		}
	}
	usort( $o, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	return $o;
}
add_action( 'wp_ajax_mxen_luecken', function () {
	check_ajax_referer( 'mxen_luecken' ); if ( ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) || ! function_exists( 'mxtf_transkript' ) ) { wp_send_json_error( mxtf_name() . ' ist gerade nicht erreichbar.' ); }
	$k = mxen_luecken_kandidaten(); if ( ! $k ) { wp_send_json_success( array( 'rest' => 0, 'neu' => 0 ) ); }
	$c = $k[0]; $uid = get_current_user_id(); $done = get_user_meta( $uid, 'mxen_pa_done', true ); $done = is_array( $done ) ? $done : array(); $neu = 0;
	$tr = mxtf_transkript( $c['msgs'] );
	if ( strlen( $tr ) >= 150 ) {
		$sys = "Du liest ein gespeichertes Gespräch zwischen {{NAME}} und Alma und suchst Glaubenssätze mit dem neuen Satz dazu. Gib NUR Zeilenpaare in genau dieser Form aus:\nALT: <der alte, belastende Satz über sich oder die Welt, möglichst wörtlich in {{NAME}}s Worten, Ich-Form>\nNEU: <der neue, stimmigere Satz, möglichst wörtlich>\nRegeln: Ein Paar nur, wenn beide Sätze im Gespräch wirklich vorkommen und {{NAME}} den neuen Satz selbst gesagt, gewählt oder ausdrücklich angenommen hat. Sätze, die nur Alma vorschlägt und {{NAME}} nicht annimmt, zählen nicht. Fehlt ein Teil oder ist es unklar, lass das Paar weg. Höchstens 3 Paare, nichts erfinden, keine Einleitung, keine Erklärung, jeder Satz höchstens 25 Wörter. Gibt es kein Paar, antworte nur mit dem Wort KEINE.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Gespräch:\n" . $tr ) ), 700, 'wandel' );
		if ( empty( $r[0] ) ) { wp_send_json_error( 'Alma konnte gerade nicht antworten. Versuch es später noch einmal.' ); }
		$bekannt = mxen_paare_sammeln()[0]; $abg = get_user_meta( $uid, 'mxen_pa_abg', true ); $abg = is_array( $abg ) ? $abg : array(); $vl = mxen_pa_vor();
		if ( preg_match_all( '/^\s*ALT:\s*(.+?)\s*\R\s*NEU:\s*(.+?)\s*$/mu', (string) $r[1], $m, PREG_SET_ORDER ) ) {
			foreach ( array_slice( $m, 0, 3 ) as $x ) {
				$alt = mxen_pa_k( trim( $x[1], " \t„“\"" ) ); $nw = mxen_pa_k( trim( $x[2], " \t„“\"" ) ); if ( '' === $alt || '' === $nw ) { continue; }
				if ( in_array( md5( mxen_norm( $nw ) ), $abg, true ) ) { continue; }
				$da = false; foreach ( $bekannt as $b ) { if ( mxen_pa_gleich( $b['neu'], $nw ) && '' !== $b['alt'] && mxen_pa_gleich( $b['alt'], $alt ) ) { $da = true; break; } } if ( $da ) { continue; }
				foreach ( $vl as $b ) { if ( mxen_pa_gleich( $b['neu'], $nw ) && mxen_pa_gleich( $b['alt'], $alt ) ) { $da = true; break; } } if ( $da ) { continue; }
				$vl[] = array( 'id' => wp_generate_password( 8, false ), 'alt' => $alt, 'neu' => $nw, 'ts' => (int) $c['ts'], 'q' => $c['q'] ); $neu++;
			}
			update_user_meta( $uid, 'mxen_pa_vor', array_slice( $vl, -100 ) );
		}
	}
	$done[ $c['key'] ] = time(); update_user_meta( $uid, 'mxen_pa_done', array_slice( $done, -600, null, true ) );
	wp_send_json_success( array( 'rest' => count( $k ) - 1, 'neu' => $neu ) );
} );
add_action( 'admin_post_mxen_pa', function () {
	mxtf_post_ok(); $id = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); $ok = 'ok' === ( $_POST['do'] ?? '' ); $hit = null; $rest = array();
	foreach ( mxen_pa_vor() as $v ) { if ( null === $hit && $v['id'] === $id ) { $hit = $v; } else { $rest[] = $v; } }
	if ( $hit ) {
		update_user_meta( get_current_user_id(), 'mxen_pa_vor', $rest );
		if ( $ok ) {
			$alt = mxen_pa_k( sanitize_textarea_field( wp_unslash( $_POST['alt'] ?? '' ) ) ); $neu = mxen_pa_k( sanitize_textarea_field( wp_unslash( $_POST['neu'] ?? '' ) ) );
			mxen_pa_add( '' !== $alt ? $alt : $hit['alt'], '' !== $neu ? $neu : $hit['neu'], (int) $hit['ts'], (string) $hit['q'] );
		} else {
			$abg = get_user_meta( get_current_user_id(), 'mxen_pa_abg', true ); $abg = is_array( $abg ) ? $abg : array(); $abg[] = md5( mxen_norm( $hit['neu'] ) ); update_user_meta( get_current_user_id(), 'mxen_pa_abg', array_slice( array_unique( $abg ), -300 ) );
		}
	}
	mxtf_back( array( 'v' => 'weg', 'wt' => 'paare', 'tm' => 'ok' ) );
} );
function mxen_pa_karte( $p ) {
	$tag = (int) $p['ts'] > 0 ? wp_date( 'j. F Y', (int) $p['ts'] ) : '';
	$al = '' !== $p['alt'] ? '<p>' . esc_html( $p['alt'] ) . '</p>' : '<p><i>alter Satz nicht festgehalten</i></p>';
	$ne = '' !== $p['neu'] ? '<p>' . esc_html( $p['neu'] ) . '</p>' : '<p><i>noch kein neuer Satz</i></p>';
	return '<div class="mxen-pa"><small><b>' . esc_html( trim( $tag . ( '' !== $p['q'] ? ' · ' . $p['q'] : '' ), ' ·' ) ) . '</b></small><div class="mxen-pg"><div class="al"><span>Alter Glaubenssatz</span>' . $al . ( '' !== ( $p['s'] ?? '' ) ? '<small>' . esc_html( $p['s'] ) . '</small>' : '' ) . '</div><div class="pf">→</div><div class="ne"><span>Neuer tragender Satz</span>' . $ne . '</div></div></div>';
}
function mxen_paare_html() {
	list( $paare, $offen ) = mxen_paare_sammeln(); $vor = mxen_pa_vor(); $kand = mxen_luecken_kandidaten(); $nk = count( $kand ); $u = mxen_u( array( 'v' => 'weg', 'wt' => 'paare' ) );
	$h = '<div class="mxk-card"><h3>⚖️ Alt → Neu</h3><p class="mxk-small" style="margin:0">Links dein alter Glaubenssatz, rechts der neue tragende Satz. Alles aus deinen Sitzungen, Themen und dem Beobachter.</p></div>';
	if ( $nk > 0 ) {
		$h .= '<div class="mxk-card"><p style="margin:0 0 8px"><b>🔎 Lücken ergänzen</b><br><span class="mxk-small">' . esc_html( mxtf_name() ) . ' liest deine gespeicherten Gespräche (' . (int) $nk . ' noch nicht durchsucht) und sucht alte Glaubenssätze mit dem neuen Satz dazu. Jeden Fund bestätigst du selbst.</span></p><p style="margin:0"><button type="button" class="mxk-btn" id="mxen-luck">🔎 Gespräche durchsuchen</button> <span class="mxk-small" id="mxen-lst"></span></p></div>'
			. '<script>(function(){var b=document.getElementById("mxen-luck"),L=document.getElementById("mxen-lst");if(!b)return;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxen_luecken' ) ) . ',R=' . wp_json_encode( $u ) . ',busy=false,n=0,f=0,rest=' . (int) $nk . ';'
			. 'function fin(t){busy=false;b.disabled=false;L.textContent=t}'
			. 'function step(){var d=new FormData();d.append("action","mxen_luecken");d.append("_ajax_nonce",N);fetch(U,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){fin((j&&j.data)?j.data:"Das hat leider nicht geklappt.");return}n++;f+=j.data.neu;rest=j.data.rest;if(rest<=0){location.href=R;location.reload();return}if(n>=15){fin("Noch "+rest+" offen, "+f+" Funde bisher. Tippe nochmal, um weiterzusuchen.");if(f>0){setTimeout(function(){location.href=R;location.reload()},1500)}return}L.textContent="Lese Gespräch "+n+" … noch "+rest+" offen, "+f+" Funde";step()}).catch(function(){fin("Die Verbindung ist abgebrochen. Tippe nochmal.")})}'
			. 'b.addEventListener("click",function(){if(busy)return;busy=true;b.disabled=true;n=0;f=0;L.textContent="Einen Moment …";step()});})();</script>';
	} else {
		$h .= '<div class="mxk-card"><p class="mxk-small" style="margin:0">✓ Alle gespeicherten Gespräche sind durchsucht.</p></div>';
	}
	if ( $vor ) {
		$h .= '<div class="mxk-card" style="border-left:4px solid #c9a13b"><h3>💡 Von ' . esc_html( mxtf_name() ) . ' gefunden (' . count( $vor ) . ')</h3><p class="mxk-small" style="margin:0 0 4px">Stimmt das Paar? Tippe auf Übernehmen. Du kannst beide Sätze vorher ändern.</p>';
		foreach ( array_reverse( $vor ) as $v ) {
			$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxen-vz mxen-pz"><input type="hidden" name="action" value="mxen_pa"><input type="hidden" name="id" value="' . esc_attr( $v['id'] ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
				. '<small><b>' . esc_html( trim( ( (int) $v['ts'] > 0 ? wp_date( 'j.n.Y', (int) $v['ts'] ) . ' · ' : '' ) . $v['q'], ' ·' ) ) . '</b></small>'
				. '<small style="display:block;margin-top:4px">Alter Glaubenssatz</small><textarea name="alt" rows="2" maxlength="300">' . esc_textarea( $v['alt'] ) . '</textarea>'
				. '<small style="display:block">Neuer tragender Satz</small><textarea name="neu" rows="2" maxlength="300">' . esc_textarea( $v['neu'] ) . '</textarea>'
				. '<div class="mxen-vb"><button class="mxk-btn" name="do" value="ok">✓ Übernehmen</button><button class="mxk-btn mxk-btn2" name="do" value="no">Verwerfen</button></div></form>';
		}
		$h .= '</div>';
	}
	if ( ! $paare ) { $h .= '<div class="mxk-card"><p>Noch kein Paar da. Sobald du in einer Sitzung einen alten Satz und einen neuen Satz festhältst, erscheint er hier.</p></div>'; }
	else {
		$it = array(); foreach ( $paare as $p ) { $it[] = array( 'tag' => wp_date( 'Y-m-d', (int) $p['ts'] > 0 ? (int) $p['ts'] : time() ), 'html' => mxen_pa_karte( $p ) ); }
		$h .= function_exists( 'mxco_gruppiert' ) ? '<div class="mxk-card">' . mxco_gruppiert( $it ) . '</div>' : '<div class="mxk-card">' . implode( '', array_column( $it, 'html' ) ) . '</div>';
	}
	if ( $offen ) { $h .= '<details class="mxk-card"><summary><b>Noch ohne neuen Satz (' . count( $offen ) . ')</b></summary>' . implode( '', array_map( 'mxen_pa_karte', $offen ) ) . '</details>'; }
	return $h;
}
