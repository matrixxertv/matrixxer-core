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
		foreach ( mxkt_notizen() as $x ) { if ( 'satz' === ( $x['typ'] ?? '' ) ) { $c[] = array( 'tragsatz', $x['t'], (int) strtotime( ( $x['ts'] ?? '' ) . ' 12:00:00' ), 'Klartraum mit Luna' ); } }
	}
	usort( $c, function ( $a, $b ) { return $b[2] <=> $a[2]; } );
	$z = array( 'tragsatz' => 0, 'staerken' => 0 ); $max = array( 'tragsatz' => 40, 'staerken' => 15 ); $l = array();
	foreach ( $c as $x ) {
		if ( $z[ $x[0] ] >= $max[ $x[0] ] ) { continue; }
		if ( mxen_vor_add( $x[0], $x[1], $x[3] . ( $x[2] > 0 ? ' vom ' . wp_date( 'j.n.Y', $x[2] ) : '' ), 'alt' ) ) { $z[ $x[0] ]++; }
	}
}
function mxen_zu() { $z = isset( $_GET['wt'] ) ? sanitize_key( wp_unslash( $_GET['wt'] ) ) : ''; return in_array( $z, array( 'uebersicht', 'saetze' ), true ) ? $z : 'uebersicht'; }
function mxen_vor_zeile( $v ) {
	$P = mxen_punkte(); $x = $P[ $v['k'] ];
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxen-vz"><input type="hidden" name="action" value="mxen_vor"><input type="hidden" name="id" value="' . esc_attr( $v['id'] ) . '"><input type="hidden" name="zu" value="' . esc_attr( mxen_zu() ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<small><b>' . $x[0] . ' ' . esc_html( $x[1] ) . '</b>' . ( ! empty( $v['a'] ) ? ' · ' . esc_html( $v['a'] ) : '' ) . '</small>'
		. ( ! empty( $v['ab'] ) ? '<br><small>löst ab: „' . esc_html( $v['ab'] ) . '“</small>' : '' ) . '<input type="hidden" name="ab" value="' . esc_attr( $v['ab'] ?? '' ) . '">'
		. '<textarea name="t" rows="2" maxlength="400">' . esc_textarea( $v['t'] ) . '</textarea>'
		. '<div class="mxen-vb"><button class="mxk-btn" name="do" value="ok">✓ Übernehmen</button><button class="mxk-btn mxk-btn2" name="do" value="no">Verwerfen</button></div></form>';
}
function mxen_vor_html( $voll = true, $nur = '' ) {
	$l = mxen_vor(); $P = mxen_punkte(); $neu = array(); $alt = array();
	foreach ( array_reverse( $l ) as $v ) { if ( isset( $P[ $v['k'] ] ) && ( '' === $nur || $v['k'] === $nur ) ) { if ( 'alt' === ( $v['q'] ?? '' ) ) { $alt[] = $v; } else { $neu[] = $v; } } }
	$n = count( $neu ) + count( $alt ); if ( ! $n ) { return ''; }
	if ( ! $voll ) { return '<div class="mxk-card" style="border-left:4px solid #c9a13b"><p style="margin:0">💡 <b>' . ( 1 === $n ? '1 Vorschlag wartet' : (int) $n . ' Vorschläge warten' ) . '</b> auf dein Okay. <a href="' . esc_url( mxen_u( array( 'v' => 'weg', 'wt' => 'uebersicht' ) ) ) . '">Ansehen</a></p></div>'; }
	$b = '';
	if ( $neu ) { $b .= '<p class="mxk-small" style="margin:0 0 4px">Tippe auf Übernehmen, dann steht es bei dir. Den Text kannst du vorher ändern.</p>' . implode( '', array_map( 'mxen_vor_zeile', $neu ) ); }
	if ( $alt ) {
		$mi = array(); foreach ( $alt as $v ) { $x = $P[ $v['k'] ]; $mi[] = array( 't' => $x[0] . ' ' . $x[1], 's' => mb_strimwidth( (string) $v['t'], 0, 48, ' …' ), 'h' => mxen_vor_zeile( $v ) ); }
		$b .= '<p style="margin:' . ( $neu ? '12px' : '0' ) . ' 0 4px"><b>🕰 Aus früheren Sitzungen (' . count( $alt ) . ')</b></p><p class="mxk-small" style="margin:0 0 4px">Das hast du bisher gesagt. Übernimm, was dich tragen soll, und verwirf den Rest.</p>' . mxen_md( $mi );
	}
	return mxen_karte_html( '#b8862e', '💡 Vorschläge von ' . mxtf_name(), $b, $n . ' offen', 'mxen-vor' );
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
	$zu = sanitize_key( $_POST['zu'] ?? '' ); if ( ! in_array( $zu, array( 'uebersicht', 'saetze' ), true ) ) { $zu = 'uebersicht'; }
	mxtf_back( array( 'v' => 'weg', 'wt' => $zu, 'tm' => 'ok' ) );
} );
// Hinweis für Alma: Vorschläge bereitlegen (in allen Gesprächen und Sitzungen)
function mxen_vor_prompt() {
	$s = ''; foreach ( mxen_vor_punkte() as $k ) { $a = mxen_aktuell( $k ); if ( $a ) { $s .= '- ' . mxen_punkte()[ $k ][1] . ' (schon eingetragen): ' . mb_substr( str_replace( "\n", ' / ', $a['t'] ), 0, 500 ) . "\n"; } }
	return "\n\nMEINE ENTWICKLUNG, VORSCHLÄGE: Entsteht im Gespräch ein neuer tragender Satz, den {{NAME}} selbst gesagt hat und der für sie stimmig ist, oder zeigt sich eine echte, belegte Stärke (etwas, das sie kann, geschafft hat oder was andere in ihr sehen), dann lege das als Vorschlag für ihre Seite „Meine Entwicklung“ bereit. Hänge dazu am Ende deiner Antwort eine eigene Zeile an: [[VORSCHLAGSATZ: der Satz in Ich-Form, möglichst in ihren Worten, EIN kurzer tragfähiger Satz von höchstens etwa 15 Wörtern, den sie sich leicht merken und täglich sagen kann; verdichte lange Aussagen auf ihren Kern]] (löst der neue Satz einen konkreten alten Glaubenssatz von ihr ab, hänge ihn an: [[VORSCHLAGSATZ: neuer Satz | ALT: der alte Glaubenssatz in ihren Worten]]) oder [[VORSCHLAGSTAERKE: die Stärke in Ich-Form, ein Satz mit Beleg aus ihrem Leben]]. Sie bestätigt den Vorschlag danach selbst mit einem Tipp, es wird also nichts ungefragt eingetragen. Regeln: höchstens ein Vorschlag pro Antwort, nur Dinge aus ihren eigenen Worten, nichts erfinden, nichts doppelt. Ist ihre Aussage noch vage, frage zuerst in EINEM Satz gezielt nach, damit sie den Satz oder die Stärke genau formulieren kann, und lege ihn erst dann bereit. Sag ihr im Text kurz, dass du etwas zum Bestätigen bereitgelegt hast." . ( '' !== $s ? "\nDas steht bei „Meine Entwicklung“ schon (nichts davon noch einmal vorschlagen):\n" . $s : '' ) . ( count( mxen_vor() ) ? "\nAktuell warten " . count( mxen_vor() ) . " Vorschläge auf ihr Okay.\n" : '' );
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
		$ok = true; foreach ( $m['sitzungen'] as $s ) { if ( ! in_array( $s['typ'], array( 'sitzung', 'positiv' ), true ) ) { continue; } if ( empty( $p['done'][ $s['id'] ] ) ) { $ok = false; break; } }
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
function mxen_css() { return '<style>.mxen-nav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:10px;border-radius:20px;background:#efe9ff;border:1px solid #d9cffb}.mxen-nav a{flex:1 1 auto;text-align:center;padding:10px 14px;border-radius:999px;border:1px solid #cfc4f7;background:#fff;color:#2a1670!important;font-weight:800;font-size:15px;text-decoration:none!important}.mxen-nav a.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);border-color:#e9cf86;color:#241800!important}@media(max-width:560px){.mxen-nav{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;padding:8px}.mxen-nav a{padding:8px 2px;font-size:12px;line-height:1.15;min-height:52px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;overflow-wrap:anywhere}.mxen-nav a .e{font-size:18px;line-height:1}}.mxen-st{padding:12px 14px;border-radius:18px;background:linear-gradient(135deg,#1c1250,#3b2a9a);color:#fff;margin:0 0 14px}.mxen-st h3{margin:0 0 8px;color:#fff;font-size:18px}.mxen-sr{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxen-sz{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;background:rgba(255,255,255,.12);color:#fff!important;text-decoration:none!important;font-weight:700;min-height:48px;box-sizing:border-box}.mxen-sz .ic{font-size:20px}.mxen-sz .tx{flex:1}.mxen-sz .s{font-size:13px;white-space:nowrap}.mxen-sz.ok{background:rgba(120,200,140,.28)}.mxen-sz.dran{background:#e9d08a;color:#241800!important}@media(max-width:700px){.mxen-st{padding:10px}.mxen-sz{flex-direction:column;text-align:center;gap:2px;padding:8px 4px;font-size:12.5px;line-height:1.2}.mxen-sz .tx{flex:none}.mxen-sz .s{font-size:12px}}.mxen-duo{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:0 0 14px;align-items:stretch}@media(max-width:760px){.mxen-duo{grid-template-columns:1fr;gap:10px}}.mxen-c{margin:0 0 14px!important;padding:0!important;overflow:hidden;border:2px solid var(--c)!important;border-radius:18px;display:flex;flex-direction:column;box-sizing:border-box}.mxen-duo>.mxen-c{margin:0!important}.mxen-ab input[type=search]{width:100%;padding:11px 14px;border:1px solid #d9d4ee;border-radius:12px;font-size:16px;box-sizing:border-box;margin:0 0 10px;background:#fff}.mxen-chp{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 10px}.mxen-chp button{border:1px solid #bfe0da;background:#fff;border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px;cursor:pointer;color:#0b5f54}.mxen-chp button small{font-weight:500;opacity:.7;margin-left:4px}.mxen-chp button.on{background:#0f8a7a;color:#fff;border-color:#0f8a7a}.mxen-sel{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 10px}.mxen-sel select{padding:10px 12px;border:1px solid #d9d4ee;border-radius:12px;font-size:15px;background:#fff;width:100%;box-sizing:border-box}.mxen-cnt{display:flex;justify-content:space-between;align-items:center;margin:0 0 10px;font-weight:700}.mxen-tg{display:inline-flex;border:2px solid #0f8a7a;border-radius:999px;overflow:hidden}.mxen-tg button{border:0;background:#fff;color:#0f8a7a;padding:6px 14px;font-weight:700;cursor:pointer}.mxen-tg button.on{background:#0f8a7a;color:#fff}.mxen-ar.w .mxen-bd{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);gap:14px;align-items:start}.mxen-ls{display:flex;flex-direction:column;gap:10px}.mxen-ar.w .mxen-ls{max-height:620px;overflow:auto;padding:2px 6px 2px 2px}.mxen-pi{border:1px solid #e1ddf0;border-radius:14px;background:#fff;padding:12px 14px;cursor:pointer}.mxen-pi[hidden]{display:none}.mxen-pi.on{border:2px solid #0f8a7a;padding:11px 13px}.mxen-pv small{color:#6b6880;font-weight:700}.mxen-pv p{margin:6px 0 0;font-size:14px;line-height:1.4}.mxen-pv .a{border-left:3px solid #c0504d;padding-left:8px}.mxen-pv .n{border-left:3px solid #2e8b57;padding-left:8px}.mxen-ar.js .mxen-pf{display:none}.mxen-ar.js:not(.w) .mxen-pi.open .mxen-pf{display:block;margin-top:10px}.mxen-pf .mxen-pa{margin:0}.mxen-dt{display:none}.mxen-ar.w .mxen-dt{display:block;border:1px solid #e1ddf0;border-radius:14px;background:#fff;position:sticky;top:10px}.mxen-dh{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid #eee;font-size:14px;color:#6b6880}.mxen-dh span{display:flex;gap:8px}.mxen-dh button{width:36px;height:36px;border-radius:50%;border:2px solid #0f8a7a;background:#fff;color:#0f8a7a;font-size:18px;cursor:pointer}.mxen-dd{padding:12px 14px}.mxen-ar.li .mxen-pi{padding:8px 12px}.mxen-ar.li .mxen-pv .a{display:none}.mxen-ar.li .mxen-pv .n p{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxen-duo.top{align-items:start}.mxen-scr{max-height:200px;overflow:auto;padding:0 8px 0 0;margin:0 0 8px;border-bottom:1px solid #ece8f5}.mxen-scr p:first-child{margin-top:0}.mxen-grp{background:linear-gradient(160deg,#1e1b4b,#3b2a9e 60%,#4b2fd0);border-radius:24px;padding:20px 16px 16px;margin:28px 0 14px;box-shadow:0 8px 24px rgba(40,30,120,.28)}.mxen-grp .mxen-c{border:0!important;border-top:6px solid var(--c)!important;border-radius:16px;background:#fff}.mxen-grp .mxen-ch{background:#fff;color:var(--c);border-bottom:1px solid #ece8f5;font-size:18px}.mxen-gs{color:#d9d4ff;font-size:14px;margin:0 4px 16px}.mxen-gh{font-size:24px;font-weight:800;color:#fff;margin:0 4px 2px}.mxen-grp .mxen-duo{margin:0 0 10px}.mxen-ga{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#fff;color:#2b2160;border-radius:14px;padding:12px 16px}.mxen-ga span{flex:1;min-width:200px;font-size:14px}.mxen-ga form{margin:0}.mxen-ga .mxk-btn{background:#4b2fd0!important;color:#fff!important;width:auto;padding:8px 16px;font-size:14px}.mxen-ch{margin:0;padding:11px 14px;background:var(--c);color:#fff;font-size:17px;font-weight:700;line-height:1.25;display:flex;align-items:center;justify-content:space-between;gap:10px}.mxen-ch small{font-weight:600;opacity:.9;font-size:13px}.mxen-cb{padding:12px 14px;flex:1}.mxen-cb>*:first-child{margin-top:0}.mxen-cb>*:last-child{margin-bottom:0}.mxen-cb textarea{width:100%;box-sizing:border-box;font-size:16px}.mxen-c .mxk-btn{width:auto;min-height:40px;padding:9px 16px;font-size:14px;margin:0}.mxen-c a.mxk-btn{display:inline-flex;align-items:center;justify-content:center;text-decoration:none}.mxen-c .mxk-btn2{background:#fff!important;color:#2a1670!important;border:1px solid #cfc4f7!important;box-shadow:none!important}.mxen-br{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.mxen-br form{margin:0}.mxen-sz2{font-size:19px;line-height:1.45;font-weight:600;margin:0 0 12px}.mxen-zr{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 0;border-top:1px solid #e6e0fa;color:inherit!important;text-decoration:none!important}.mxen-zr:first-child{border-top:0}.mxen-zr b{font-size:20px}.mxen-lk{margin:0 0 10px;padding:10px 12px;border-radius:12px;background:#f6f2ff}.mxen-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.mxen-chips a{padding:7px 12px;border-radius:999px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.08);color:inherit!important;text-decoration:none!important;font-size:13px;font-weight:700}.mxen-chips a.on{background:#7c4dff;color:#fff!important;border-color:#7c4dff}.mxen-vt{margin:8px 0 0;padding:8px 10px;border-radius:10px;background:rgba(124,77,255,.06)}.mxen-vt>b{font-size:12px;color:#5b3bd6;display:block;margin-bottom:2px}.mxen-gs{margin-top:8px;border-top:1px dashed #d9d2f3;padding-top:6px}.mxen-gs summary{cursor:pointer;font-size:13px;font-weight:700}.mxen-gs summary span{font-weight:600;opacity:.8;margin-left:4px}.mxen-sv{width:100%;max-width:420px;height:auto;display:block;margin:6px 0 2px}.mxen-gf{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:6px}.mxen-gf label{font-size:13px;font-weight:600}.mxen-gf select{width:100%;font-size:16px;box-sizing:border-box;margin-top:2px}.mxen-gf button{grid-column:1/-1}.mxen-pa{padding:10px 0;border-top:1px solid #e6e0fa}.mxen-pg{display:grid;grid-template-columns:1fr 28px 1fr;gap:6px;align-items:stretch;margin-top:6px}.mxen-pg>div{padding:10px 12px;border-radius:12px;box-sizing:border-box}.mxen-pg .al{background:rgba(192,80,77,.10);border-left:4px solid #c0504d}.mxen-pg .ne{background:rgba(46,160,110,.12);border-left:4px solid #2ea06e}.mxen-pg .pf{display:flex;align-items:center;justify-content:center;padding:0;font-size:20px;font-weight:800;color:#7c4dff}.mxen-pg span{display:block;font-size:11px;font-weight:700;opacity:.75;margin-bottom:3px}.mxen-pg p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}@media(max-width:560px){.mxen-pg{grid-template-columns:1fr}.mxen-pg .pf{transform:rotate(90deg);height:22px}}.mxen-pz textarea{width:100%;box-sizing:border-box;margin:4px 0}.mxen-vz{padding:10px 0;border-top:1px solid #e6e0fa}.mxen-vz textarea{width:100%;box-sizing:border-box;margin:6px 0}.mxen-vb{display:grid;grid-template-columns:1fr 1fr;gap:8px}.mxen-vb .mxk-btn{width:100%;box-sizing:border-box;text-align:center;margin:0}</style>'; }
// Links Liste, rechts Anzeige (seit 1.636.0): ersetzt die Aufklapp-Zeilen. Am Handy wählt ein Dropdown den Eintrag, darunter steht die Anzeige.
// $items: array( array( 't' => Titel, 's' => Zeile darunter, 'g' => Gruppe (z. B. Monat), 'h' => Inhalt als HTML ) )
function mxen_md( $items ) {
	static $n = 0, $css = false; $items = array_values( (array) $items ); if ( ! $items ) { return ''; } $n++;
	$nav = ''; $opt = ''; $pn = ''; $g0 = null;
	foreach ( $items as $i => $x ) {
		$g = (string) ( $x['g'] ?? '' ); if ( $g !== $g0 && '' !== $g ) { $nav .= '<div class="mxen-mdg">' . esc_html( $g ) . '</div>'; } $g0 = $g;
		$on = 0 === $i ? ' on' : '';
		$nav .= '<button type="button" class="mxen-mdb' . $on . '" data-i="' . (int) $i . '"><b>' . esc_html( $x['t'] ) . '</b>' . ( ! empty( $x['s'] ) ? '<small>' . esc_html( $x['s'] ) . '</small>' : '' ) . '</button>';
		$opt .= '<option value="' . (int) $i . '">' . esc_html( ( '' !== $g ? $g . ' · ' : '' ) . $x['t'] ) . '</option>';
		$pn .= '<div class="mxen-mdp' . $on . '" data-i="' . (int) $i . '">' . $x['h'] . '</div>';
	}
	$o = '';
	if ( ! $css ) {
		$css = true;
		$o .= '<style>.mxen-md{display:grid;grid-template-columns:minmax(220px,300px) minmax(0,1fr);gap:14px;align-items:start;margin:8px 0 0}.mxen-mdl{display:flex;flex-direction:column;gap:6px;max-height:560px;overflow:auto;padding:2px 6px 2px 2px}.mxen-mdg{margin:8px 0 0;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#6b5a30}.mxen-mdg:first-child{margin-top:0}.mxen-mdb{display:block;width:100%;text-align:left;margin:0;padding:10px 12px;border-radius:14px;border:1px solid #d9cffb;background:#fff;color:#2a1670!important;cursor:pointer;font:inherit;line-height:1.3}.mxen-mdb b{display:block;font-size:.95rem;font-weight:700}.mxen-mdb small{display:block;margin-top:2px;font-size:.8rem;opacity:.75}.mxen-mdb.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);border-color:#e9cf86;color:#241800!important}.mxen-mdp{display:none;padding:12px 14px;border-radius:16px;border:1px solid #d9cffb;background:#fff}.mxen-mdp.on{display:block}.mxen-mds{display:none;width:100%;box-sizing:border-box;margin:0 0 10px;padding:11px 12px;border-radius:12px;border:1px solid #cfc4f7;background:#fff;font:inherit;font-size:16px;color:#2a1670}@media(max-width:760px){.mxen-md{display:block}.mxen-mdl{display:none}.mxen-mds{display:block}}</style>';
		$o .= '<script>(function(){function m(w,i){[].forEach.call(w.querySelectorAll(".mxen-mdb,.mxen-mdp"),function(x){x.classList.toggle("on",x.getAttribute("data-i")===String(i))});var s=w.querySelector(".mxen-mds");if(s)s.value=i}document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxen-mdb");if(b)m(b.closest(".mxen-md"),b.getAttribute("data-i"))});document.addEventListener("change",function(e){var s=e.target;if(s.classList&&s.classList.contains("mxen-mds"))m(s.closest(".mxen-md"),s.value)})})();</script>';
	}
	return $o . '<div class="mxen-md" id="mxen-md' . (int) $n . '"><div class="mxen-mdl">' . $nav . '</div><div class="mxen-mdr"><select class="mxen-mds" aria-label="Eintrag wählen">' . $opt . '</select>' . $pn . '</div></div>';
}
// Eine gespeicherte Version: ist etwas dazugekommen, steht das Neue vorn, der ganze Text darunter zum Aufklappen
function mxen_text_html( $v ) {
	if ( ! empty( $v['n'] ) ) { return '<span style="white-space:pre-wrap">➕ ' . esc_html( $v['n'] ) . '</span><details style="margin-top:4px"><summary class="mxk-small">Ganzer Text zu diesem Zeitpunkt</summary><span style="white-space:pre-wrap">' . esc_html( $v['t'] ) . '</span></details>'; }
	return '<span style="white-space:pre-wrap">' . esc_html( $v['t'] ) . '</span>';
}
// Karte wie im Nachtlabor: farbige Kopfzeile, Inhalt darunter
function mxen_karte_html( $farbe, $titel, $body, $rechts = '', $id = '' ) {
	return '<div class="mxk-card mxen-c" style="--c:' . esc_attr( $farbe ) . '"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><div class="mxen-ch"><span>' . esc_html( $titel ) . '</span>' . ( '' !== $rechts ? '<small>' . esc_html( $rechts ) . '</small>' : '' ) . '</div><div class="mxen-cb">' . $body . '</div></div>';
}
// Eine Reihe Reiter (wie im Nachtlabor)
function mxen_nav( $T, $aktiv ) {
	$h = '<nav class="mxen-nav" aria-label="Meine Entwicklung">';
	foreach ( $T as $k => $x ) { $h .= '<a class="' . ( $k === $aktiv ? 'on' : '' ) . '" href="' . esc_url( mxen_u( array( 'v' => 'weg', 'wt' => $k ) ) ) . '"><span class="e">' . $x[0] . '</span><span>' . esc_html( $x[1] ) . '</span></a>'; }
	return $h . '</nav>';
}
// Textfeld eines Punktes mit Stand und Speichern
function mxen_edit_form( $pk, $rows = 6 ) {
	$P = mxen_punkte(); $x = $P[ $pk ]; $a = mxen_aktuell( $pk ); $n = count( mxen_daten()[ $pk ] ?? array() );
	$h = '<p class="mxk-small" style="margin:0 0 6px">' . esc_html( $x[2] ) . '</p>'
		. ( $a ? '<p class="mxk-small" style="margin:0 0 6px">Stand: ' . esc_html( wp_date( 'j. F Y', (int) ( $a['bt'] ?? $a['ts'] ) ) ) . ( ! empty( $a['a'] ) ? ' · ' . esc_html( $a['a'] ) : '' ) . ( $n > 1 ? ' · <a href="' . esc_url( mxen_u( array( 'v' => 'weg', 'wt' => 'verlauf', 'wp' => $pk ) ) ) . '">' . ( $n - 1 ) . ( 2 === $n ? ' frühere Fassung' : ' frühere Fassungen' ) . '</a>' : '' ) . '</p>' : '<p class="mxk-small" style="margin:0 0 6px">Noch nichts eingetragen.</p>' );
	return $h . '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxen_save"><input type="hidden" name="wp" value="' . esc_attr( $pk ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<textarea name="p_' . esc_attr( $pk ) . '" rows="' . (int) $rows . '" maxlength="3000">' . esc_textarea( $a['t'] ?? '' ) . '</textarea><p style="margin:8px 0 0"><button class="mxk-btn">Speichern</button></p></form>';
}
// Tragender Satz übersichtlich: oben EIN aktueller Satz (Mentor Portal), klein der BaseCamp-Satz, frühere Sätze einzeln mit Datum zum Nachlesen oder Ändern
function mxen_satz_datum( $zeile, $k = 'tragsatz' ) {
	foreach ( (array) ( mxen_daten()[ $k ] ?? array() ) as $e ) { if ( false !== mb_stripos( (string) ( $e['t'] ?? '' ), $zeile ) ) { return (int) ( $e['ts'] ?? 0 ); } }
	return 0;
}
function mxen_satz_uebersicht( $mit_aendern = true ) {
	$z = mxen_zeilen( 'tragsatz' ); $mp = mxen_wsatz( true, true ); $bc = mxen_wsatz( true, false );
	$jetzt = $mp ? trim( (string) $mp['t'] ) : ( $z ? end( $z ) : '' );
	$st = 'margin:0 0 6px;font-size:1.05rem;line-height:1.4;font-weight:700';
	if ( '' === $jetzt ) { $h = '<p class="mxk-small" style="margin:0 0 8px">Noch kein Satz festgehalten.</p>'; }
	else { $h = '<p class="mxk-small" style="margin:0 0 2px">Mein aktueller Satz</p><p style="' . $st . '">„' . esc_html( $jetzt ) . '“</p>'; }
	if ( $bc && trim( (string) $bc['t'] ) !== $jetzt ) { $h .= '<p class="mxk-small" style="margin:0 0 8px">🏕 Im BaseCamp: „' . esc_html( trim( (string) $bc['t'] ) ) . '“</p>'; }
	$fr = array_values( array_filter( array_reverse( $z ), function ( $x ) use ( $jetzt ) { return mb_strtolower( $x ) !== mb_strtolower( $jetzt ); } ) );
	if ( $fr || $mit_aendern ) {
		$h .= '<details style="margin-top:6px"><summary class="mxk-small" style="cursor:pointer;font-weight:700">Frühere Sätze zum Nachlesen oder Ändern' . ( $fr ? ' (' . count( $fr ) . ')' : '' ) . '</summary>';
		if ( $fr ) { $h .= '<ul style="margin:8px 0 0;padding-left:0;list-style:none">'; foreach ( $fr as $x ) { $ts = mxen_satz_datum( $x ); $h .= '<li style="padding:7px 0;border-top:1px solid rgba(0,0,0,.08)">' . esc_html( $x ) . ( $ts ? '<br><span class="mxk-small">' . esc_html( wp_date( 'j. F Y', $ts ) ) . '</span>' : '' ) . '</li>'; } $h .= '</ul>'; }
		if ( $mit_aendern ) { $h .= '<p class="mxk-small" style="margin:10px 0 4px"><b>Alle Sätze ändern</b> (ein Satz pro Zeile)</p>' . mxen_edit_form( 'tragsatz', 6 ); }
		$h .= '</details>';
	}
	return $h;
}
// Stärken übersichtlich: Alma fasst alle Einträge zu 5 bis 8 klaren Stärken zusammen (ein KI-Aufruf nur, wenn sich der Text geändert hat), die Originale stehen einzeln darunter
function mxen_staerken_ueb() {
	$uid = get_current_user_id(); $z = mxen_zeilen( 'staerken' ); if ( ! $z ) { return array(); }
	$q = implode( "\n", $z ); $h = md5( $q . '|v2' ); $m = get_user_meta( $uid, 'mxen_st_ueb', true ); $m = is_array( $m ) ? $m : array();
	if ( ( $m['h'] ?? '' ) === $h && ! empty( $m['l'] ) ) { return (array) $m['l']; }
	$fall = array(); foreach ( array_slice( array_reverse( $z ), 0, 8 ) as $x ) { $fall[] = mb_strimwidth( $x, 0, 40, ' …' ); }
	if ( ( $m['h'] ?? '' ) === $h && time() - (int) ( $m['v'] ?? 0 ) < 1800 ) { return $fall; } // Aufruf klappte nicht: erst in 30 Minuten wieder versuchen
	if ( ! function_exists( 'mxw_claude' ) ) { return $fall; }
	$sys = 'Du fasst die Stärken einer Person zu einer kurzen Stichwort-Übersicht zusammen. Regeln: Deutsch, keine ganzen Sätze und keine Ich-Form, nur kurze Stichworte oder Wortgruppen mit höchstens 3 Wörtern, zum Beispiel: gut organisieren, kreativ, spontan, zuhören können, klar formulieren. Fasse Ähnliches zusammen, lass Erlebnisberichte, Details und Namen weg, erfinde nichts, so viele Stichworte wie nötig (höchstens 15). Gib NUR die Stichworte aus, getrennt durch Zeilenumbruch, ohne Nummern, ohne Aufzählungszeichen, ohne Einleitung.';
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => mb_substr( $q, 0, 3000 ) ) ), 400, 'staerken' );
	$l = array(); if ( $ok ) { foreach ( preg_split( '/\R+/u', (string) $out ) as $x ) { $x = trim( (string) preg_replace( '/^[\s•–\-\*\d\.\)]+/u', '', $x ) ); if ( mb_strlen( $x ) >= 3 ) { $l[] = mb_substr( $x, 0, 50 ); } } $l = array_slice( $l, 0, 15 ); }
	if ( count( $l ) < 2 ) { update_user_meta( $uid, 'mxen_st_ueb', array( 'h' => $h, 'v' => time(), 'l' => array() ) ); return $fall; }
	update_user_meta( $uid, 'mxen_st_ueb', array( 'h' => $h, 'v' => time(), 'l' => $l ) ); return $l;
}
// Einmalig: Stärken, die Alma gesehen hat und die früher in „Meine Stärken“ gelandet sind, dort wieder entfernen (sie stehen getrennt in der Alma-Karte)
function mxen_st_aufraeumen() {
	$uid = get_current_user_id(); $ex = get_user_meta( $uid, 'mxen_st_extra', true ); if ( ! is_array( $ex ) || ! $ex ) { return; }
	$a = mxen_aktuell( 'staerken' ); if ( $a ) {
		$n = array_map( 'mxen_norm', $ex ); $z = preg_split( '/\R/u', (string) $a['t'] ); $keep = array(); foreach ( $z as $x ) { if ( ! in_array( mxen_norm( $x ), $n, true ) ) { $keep[] = $x; } }
		if ( count( $keep ) !== count( $z ) && $keep ) { mxen_add( 'staerken', implode( "\n", $keep ), 'selbst', 'Aufgeräumt: Almas Stärken stehen getrennt' ); }
	}
	delete_user_meta( $uid, 'mxen_st_extra' );
}
function mxen_staerken_uebersicht( $mit_aendern = true, $max = 0 ) {
	$z = mxen_zeilen( 'staerken' );
	if ( ! $z ) { return '<p class="mxk-small" style="margin:0">Noch keine Stärke festgehalten.</p>'; }
	mxen_st_aufraeumen(); $liste = mxen_staerken_ueb();
	$mehr = 0; if ( $max > 0 ) { $mehr = max( 0, count( mxen_top5_kandidaten() ) - $max ); $liste = mxen_top5( $max ); }
	$h = '<div style="display:flex;flex-wrap:wrap;gap:6px;margin:0 0 6px">'; foreach ( $liste as $x ) { $h .= '<span style="padding:5px 12px;border-radius:999px;background:rgba(75,47,208,.10);border:1px solid rgba(75,47,208,.25);font-weight:600;font-size:.95rem">' . esc_html( $x ) . '</span>'; } $h .= '</div>';
	if ( $max > 0 ) { return $h . ( $mehr ? '<p class="mxk-small" style="margin:0 0 4px">+ ' . (int) $mehr . ' weitere</p>' : '' ); }
	$h .= '<details style="margin-top:6px"><summary class="mxk-small" style="cursor:pointer;font-weight:700">Meine Originaleinträge (' . count( $z ) . ')</summary><ul style="margin:8px 0 0;padding-left:0;list-style:none">';
	foreach ( array_reverse( $z ) as $x ) { $ts = mxen_satz_datum( $x, 'staerken' ); $h .= '<li style="padding:7px 0;border-top:1px solid rgba(0,0,0,.08)">' . esc_html( $x ) . ( $ts ? '<br><span class="mxk-small">' . esc_html( wp_date( 'j. F Y', $ts ) ) . '</span>' : '' ) . '</li>'; }
	$h .= '</ul>';
	if ( $mit_aendern ) { $h .= '<p class="mxk-small" style="margin:10px 0 4px"><b>Alle Einträge ändern</b> (eine Stärke pro Zeile)</p>' . mxen_edit_form( 'staerken', 6 ); }
	return $h . '</details>';
}
// Was Alma in dir sieht: Stärken, die du nicht genannt hast, aber die in deinen Worten durchscheinen. Nur auf Knopfdruck, nur mit Beleg, du übernimmst oder verwirfst.
function mxen_sieht() { $m = get_user_meta( get_current_user_id(), 'mxen_sieht', true ); return is_array( $m ) ? $m : array(); }
function mxen_sieht_material() {
	$o = '';
	if ( function_exists( 'mxtf_daten' ) ) {
		$sitz = function_exists( 'mxtf_sitzungen' ) ? mxtf_sitzungen() : array();
		foreach ( array_slice( array_reverse( mxtf_daten() ), 0, 40 ) as $e ) {
			$t = array(); foreach ( (array) ( $e['f'] ?? array() ) as $v ) { if ( is_string( $v ) && '' !== trim( $v ) ) { $t[] = trim( $v ); } }
			if ( $t ) { $o .= '[' . wp_date( 'j.n.Y', (int) ( $e['ts'] ?? 0 ) ) . ', ' . ( $sitz[ (string) ( $e['t'] ?? '' ) ]['titel'] ?? 'Eintrag' ) . '] ' . mb_substr( implode( ' / ', $t ), 0, 400 ) . "\n"; }
		}
	}
	$g = get_user_meta( get_current_user_id(), 'mxtf_gespr', true );
	if ( is_array( $g ) ) {
		foreach ( array_slice( array_reverse( $g, true ), 0, 15, true ) as $x ) {
			$u = array(); foreach ( (array) ( $x['msgs'] ?? array() ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) && mb_strlen( trim( (string) ( $m['t'] ?? '' ) ) ) > 25 ) { $u[] = trim( (string) $m['t'] ); } }
			if ( $u ) { $o .= '[Gespräch ' . wp_date( 'j.n.Y', (int) ( $x['ts'] ?? 0 ) ) . '] ' . mb_substr( implode( ' / ', array_slice( $u, 0, 6 ) ), 0, 500 ) . "\n"; }
		}
	}
	if ( function_exists( 'mxwt_tage' ) ) {
		foreach ( array_slice( mxwt_tage(), -30, null, true ) as $tag => $arten ) { foreach ( (array) ( $arten['erfolg'] ?? array() ) as $x ) { $o .= '[' . wp_date( 'j.n.Y', (int) strtotime( $tag . ' 12:00:00' ) ) . ', Erfolg] ' . mb_substr( (string) $x['t'], 0, 250 ) . "\n"; } }
	}
	return mb_substr( $o, 0, 7000 );
}
function mxen_ki_json_liste( $out, $schl ) { $j = preg_match( '/\{.*\}/s', (string) $out, $q ) ? json_decode( $q[0], true ) : null; return is_array( $j ) ? $j : null; }
add_action( 'admin_post_mxen_sieht', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $id = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); $m = mxen_sieht(); $l = (array) ( $m['l'] ?? array() );
	if ( 'neu' === $do ) {
		$mat = mxen_sieht_material(); $fehl = '';
		if ( mb_strlen( $mat ) < 80 ) { $fehl = 'Dafür gibt es noch zu wenig von dir. Sprich mit ' . mxtf_name() . ' oder schreibe ein paar Einträge, dann kann sie mehr sehen.'; }
		elseif ( ! function_exists( 'mxw_claude' ) ) { $fehl = 'Gerade nicht möglich.'; }
		else {
			$schon = implode( ', ', array_slice( array_reverse( mxen_zeilen( 'staerken' ) ), 0, 40 ) );
			$sys = 'Du bist ' . mxtf_name() . ', eine einfühlsame, ehrliche Begleiterin. Du liest, was eine Person selbst geschrieben und gesagt hat, und siehst, was an ihr besonders ist, auch das, was sie selbst gar nicht bemerkt. Regeln: Deutsch, per Du, warm und ehrlich, ohne Schmeichelei und ohne Diagnosen. Alles muss sich auf ihre eigenen Worte stützen, nichts erfinden. Liefere: (1) "analyse": dein Gesamtbild von ihr in 3 bis 4 kurzen Sätzen, was dir an ihr auffällt und was sie ausmacht; (2) "staerken": 5 bis 8 Stärken zur Auswahl. Sie müssen alles Positive aus deinem Gesamtbild enthalten und Stärken, die sie nicht genannt hat (nicht doppelt zu ihrer Liste). Jede mit "staerke" (Stichwort, höchstens 3 Wörter) und "beleg" (ein kurzer Satz, höchstens 25 Wörter, mit Datum falls bekannt). Gib NUR gültiges JSON aus: {"analyse":"...","staerken":[{"staerke":"...","beleg":"..."}]}';
			list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Bereits genannte Stärken: " . ( '' !== $schon ? mb_substr( $schon, 0, 800 ) : '(keine)' ) . "\n\nIhre Einträge und Worte:\n" . $mat ) ), 1400, 'staerken' );
			$j = $ok ? mxen_ki_json_liste( $out, 'staerken' ) : null; $neu = array();
			if ( is_array( $j ) ) { foreach ( (array) ( $j['staerken'] ?? array() ) as $x ) { $a = trim( (string) ( $x['staerke'] ?? '' ) ); $b = trim( (string) ( $x['beleg'] ?? '' ) ); if ( '' !== $a && '' !== $b ) { $neu[] = array( 'id' => wp_generate_password( 6, false ), 't' => mb_substr( $a, 0, 50 ), 'b' => mb_substr( $b, 0, 220 ) ); } } }
			$an = is_array( $j ) ? mb_substr( trim( (string) ( $j['analyse'] ?? '' ) ), 0, 700 ) : '';
			if ( $neu || '' !== $an ) { update_user_meta( $uid, 'mxen_sieht', array( 'ts' => time(), 'l' => array_slice( $neu, 0, 8 ), 'an' => $an, 'fehl' => '' ) ); } else { $fehl = $ok ? 'Diesmal ist nichts Neues aufgefallen.' : (string) $out; }
		}
		if ( '' !== $fehl ) { $m['fehl'] = $fehl; update_user_meta( $uid, 'mxen_sieht', $m ); }
	} else {
		$ids = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sel'] ?? array() ) ); $okl = get_user_meta( $uid, 'mxen_st_ok', true ); $okl = is_array( $okl ) ? $okl : array();
		if ( 'del' === $do ) { $okl = array_values( array_filter( $okl, function ( $x ) use ( $ids ) { return ! in_array( $x['id'] ?? md5( (string) $x['t'] ), $ids, true ); } ) ); update_user_meta( $uid, 'mxen_st_ok', $okl ); }
		else {
			$rest = array(); foreach ( $l as $x ) { if ( in_array( $x['id'], $ids, true ) ) { if ( 'ok' === $do ) { $okl[] = array( 'id' => $x['id'], 't' => $x['t'], 'b' => $x['b'], 'ts' => time() ); } } else { $rest[] = $x; } }
			$m['l'] = $rest; update_user_meta( $uid, 'mxen_sieht', $m ); update_user_meta( $uid, 'mxen_st_ok', array_slice( $okl, -60 ) );
		}
	}
	$r = wp_get_referer(); if ( $r ) { wp_safe_redirect( $r ); exit; }
	mxtf_back( array( 'v' => 'weg', 'wt' => 'staerken', 'tm' => 'ok' ) );
} );
// Auswahl mit Häkchen: ein Formular, am Ende speichern (eine Seitenladung statt eine pro Klick)
function mxen_wahl_form( $aktion, $liste, $knopf_ok, $knopf_weg, $do_ok = 'ok', $do_weg = 'weg' ) {
	if ( ! $liste ) { return ''; }
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
	foreach ( $liste as $x ) { $h .= '<label style="display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-top:1px solid rgba(0,0,0,.08);cursor:pointer"><input type="checkbox" name="sel[]" value="' . esc_attr( $x['id'] ?? md5( (string) $x['t'] ) ) . '" style="width:20px;height:20px;margin:2px 0 0;flex:none"><span><b>' . esc_html( $x['t'] ) . '</b><br><span class="mxk-small">' . esc_html( $x['b'] ) . '</span></span></label>'; }
	$h .= '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px"><button class="mxk-btn" name="do" value="' . esc_attr( $do_ok ) . '">' . esc_html( $knopf_ok ) . '</button>' . ( '' !== $knopf_weg ? '<button class="mxk-btn mxk-btn2" name="do" value="' . esc_attr( $do_weg ) . '">' . esc_html( $knopf_weg ) . '</button>' : '' ) . '</div></form>';
	return $h;
}
function mxen_sieht_html() {
	$m = mxen_sieht(); $l = (array) ( $m['l'] ?? array() ); $n = mxtf_name(); $an = (string) ( $m['an'] ?? '' ); $okl = get_user_meta( get_current_user_id(), 'mxen_st_ok', true ); $okl = is_array( $okl ) ? $okl : array();
	$h = '<p class="mxk-small" style="margin:0 0 8px">' . esc_html( $n ) . ' liest, was du geschrieben und gesagt hast, und zeigt dir, was an dir besonders ist, auch das, was du selbst gar nicht bemerkst. Setze Häkchen bei dem, was zu dir passt, und speichere am Ende. Diese Stärken sind getrennt von denen, die du selbst nennst.</p>';
	if ( ! empty( $m['fehl'] ) ) { $h .= '<p class="mxk-small" style="margin:0 0 8px"><b>' . esc_html( $m['fehl'] ) . '</b></p>'; }
	if ( '' !== $an ) { $h .= '<p class="mxk-small" style="margin:0 0 2px"><b>Almas Gesamtbild</b></p><p style="margin:0 0 10px">' . esc_html( $an ) . '</p>'; }
	if ( $l ) { $h .= '<p class="mxk-small" style="margin:0 0 2px"><b>⭐ Zur Auswahl</b></p>' . mxen_wahl_form( 'mxen_sieht', $l, 'Ausgewählte speichern', 'Ausgewählte verwerfen' ); }
	$h .= '<div style="margin:10px 0 0">' . mxtf_form( 'mxen_sieht', array( 'do' => 'neu' ), ( $l || '' !== $an ) ? 'Nochmal schauen' : '🔭 ' . $n . ', was siehst du in mir?', 'mxk-btn' ) . '</div>';
	if ( $okl ) {
		$h .= '<p class="mxk-small" style="margin:14px 0 4px"><b>✅ Von dir gespeichert (' . count( $okl ) . ')</b></p><div style="display:flex;flex-wrap:wrap;gap:6px">';
		foreach ( array_reverse( $okl ) as $x ) { $h .= '<span title="' . esc_attr( $x['b'] ) . '" style="padding:5px 12px;border-radius:999px;background:rgba(14,116,144,.10);border:1px solid rgba(14,116,144,.3);font-weight:600;font-size:.95rem">' . esc_html( $x['t'] ) . '</span>'; }
		$h .= '</div><details style="margin-top:8px"><summary class="mxk-small" style="cursor:pointer;font-weight:700">Gespeichertes ansehen oder entfernen</summary>' . mxen_wahl_form( 'mxen_sieht', array_reverse( $okl ), 'Ausgewählte entfernen', '', 'del' ) . '</details>';
	}
	return $h;
}
// Wo du wachsen kannst: eigene Karte, eigene Abfrage, nur wenn du es willst
function mxen_sw() { $m = get_user_meta( get_current_user_id(), 'mxen_sw', true ); return is_array( $m ) ? $m : array(); }
add_action( 'admin_post_mxen_sw', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $id = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); $m = mxen_sw(); $l = (array) ( $m['l'] ?? array() );
	$okl = get_user_meta( $uid, 'mxen_sw_ok', true ); $okl = is_array( $okl ) ? $okl : array();
	if ( 'neu' === $do ) {
		$mat = mxen_sieht_material(); $fehl = '';
		if ( mb_strlen( $mat ) < 80 ) { $fehl = 'Dafür gibt es noch zu wenig von dir. Sprich mit ' . mxtf_name() . ' oder schreibe ein paar Einträge.'; }
		elseif ( ! function_exists( 'mxw_claude' ) ) { $fehl = 'Gerade nicht möglich.'; }
		else {
			$schon = implode( ', ', array_map( function ( $x ) { return $x['t']; }, $okl ) );
			$sys = 'Du bist ' . mxtf_name() . ', eine einfühlsame, ehrliche Begleiterin. Du liest, was eine Person selbst geschrieben und gesagt hat, und benennst behutsam 3 bis 6 Felder, in denen sie noch wachsen kann (Schwächen, wiederkehrende Muster, die ihr im Weg stehen). Regeln: Deutsch, per Du, freundlich und ehrlich, nie abwertend, keine Diagnosen, nichts erfinden, alles muss sich auf ihre eigenen Worte stützen. Jedes Feld mit "thema" (Stichwort, höchstens 4 Wörter) und "beleg" (ein kurzer, freundlicher Satz, höchstens 28 Wörter, mit Bezug auf ihre Worte, mit Datum falls bekannt). Nichts doppelt zu: ' . ( '' !== $schon ? $schon : '(nichts)' ) . '. Gib NUR gültiges JSON aus: {"felder":[{"thema":"...","beleg":"..."}]}';
			list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Ihre Einträge und Worte:\n" . $mat ) ), 1000, 'staerken' );
			$j = $ok ? mxen_ki_json_liste( $out, 'felder' ) : null; $neu = array();
			if ( is_array( $j ) ) { foreach ( (array) ( $j['felder'] ?? array() ) as $x ) { $a = trim( (string) ( $x['thema'] ?? '' ) ); $b = trim( (string) ( $x['beleg'] ?? '' ) ); if ( '' !== $a && '' !== $b ) { $neu[] = array( 'id' => wp_generate_password( 6, false ), 't' => mb_substr( $a, 0, 60 ), 'b' => mb_substr( $b, 0, 240 ) ); } } }
			if ( $neu ) { update_user_meta( $uid, 'mxen_sw', array( 'ts' => time(), 'l' => array_slice( $neu, 0, 6 ), 'fehl' => '' ) ); } else { $fehl = $ok ? 'Diesmal ist nichts aufgefallen.' : (string) $out; }
		}
		if ( '' !== $fehl ) { $m['fehl'] = $fehl; update_user_meta( $uid, 'mxen_sw', $m ); }
	} else {
		$ids = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sel'] ?? array() ) );
		if ( 'del' === $do ) { $okl = array_values( array_filter( $okl, function ( $x ) use ( $ids ) { return ! in_array( $x['id'] ?? md5( (string) $x['t'] ), $ids, true ); } ) ); update_user_meta( $uid, 'mxen_sw_ok', $okl ); }
		else {
			$rest = array(); foreach ( $l as $x ) { if ( in_array( $x['id'], $ids, true ) ) { if ( 'ok' === $do ) { $okl[] = array( 'id' => $x['id'], 't' => $x['t'], 'b' => $x['b'], 'ts' => time() ); } } else { $rest[] = $x; } }
			$m['l'] = $rest; update_user_meta( $uid, 'mxen_sw', $m ); update_user_meta( $uid, 'mxen_sw_ok', array_slice( $okl, -40 ) );
		}
	}
	$r = wp_get_referer(); if ( $r ) { wp_safe_redirect( $r ); exit; }
	mxtf_back( array( 'v' => 'weg', 'wt' => 'staerken', 'tm' => 'ok' ) );
} );
function mxen_sw_html() {
	$m = mxen_sw(); $l = (array) ( $m['l'] ?? array() ); $n = mxtf_name(); $okl = get_user_meta( get_current_user_id(), 'mxen_sw_ok', true ); $okl = is_array( $okl ) ? $okl : array();
	$h = '<p class="mxk-small" style="margin:0 0 8px">Nur, wenn du bereit bist: ' . esc_html( $n ) . ' zeigt dir behutsam, wo du noch wachsen kannst. Setze Häkchen bei dem, was du übernehmen willst, und speichere am Ende.</p>';
	if ( ! empty( $m['fehl'] ) ) { $h .= '<p class="mxk-small" style="margin:0 0 8px"><b>' . esc_html( $m['fehl'] ) . '</b></p>'; }
	if ( $l ) { $h .= mxen_wahl_form( 'mxen_sw', $l, 'Ausgewählte speichern', 'Ausgewählte verwerfen' ); }
	$h .= '<div style="margin:10px 0 0">' . mxtf_form( 'mxen_sw', array( 'do' => 'neu' ), $l ? 'Nochmal schauen' : '🌱 ' . $n . ', wo kann ich wachsen?', 'mxk-btn' ) . '</div>';
	if ( $okl ) {
		$h .= '<p class="mxk-small" style="margin:14px 0 4px"><b>✅ Von dir gespeichert (' . count( $okl ) . ')</b></p><div style="display:flex;flex-wrap:wrap;gap:6px">';
		foreach ( array_reverse( $okl ) as $x ) { $h .= '<span title="' . esc_attr( $x['b'] ) . '" style="padding:5px 12px;border-radius:999px;background:rgba(138,90,43,.10);border:1px solid rgba(138,90,43,.3);font-weight:600;font-size:.95rem">' . esc_html( $x['t'] ) . '</span>'; }
		$h .= '</div><details style="margin-top:8px"><summary class="mxk-small" style="cursor:pointer;font-weight:700">Gespeichertes ansehen oder entfernen</summary>' . mxen_wahl_form( 'mxen_sw', array_reverse( $okl ), 'Ausgewählte entfernen', '', 'del' ) . '</details>';
	}
	return $h;
}
// Meine Top 5: bis zu fünf Stärken, die auf der Kurs-Start-Seite stehen. Auswahl aus allen Stärken (eigene und von Alma gesehene) in Mein Raum.
function mxen_top5_kandidaten() {
	$o = array(); $sn = array();
	$add = function ( $t ) use ( &$o, &$sn ) { $t = trim( (string) $t ); $k = mxen_norm( $t ); if ( '' !== $t && ! isset( $sn[ $k ] ) ) { $sn[ $k ] = 1; $o[] = $t; } };
	foreach ( mxen_staerken_ueb() as $x ) { $add( $x ); }
	$okl = get_user_meta( get_current_user_id(), 'mxen_st_ok', true ); foreach ( is_array( $okl ) ? $okl : array() as $x ) { $add( $x['t'] ?? '' ); }
	return $o;
}
function mxen_top5( $max = 5 ) {
	$kand = mxen_top5_kandidaten(); $w = get_user_meta( get_current_user_id(), 'mxen_top5', true ); $o = array();
	if ( is_array( $w ) ) { foreach ( $w as $t ) { foreach ( $kand as $k ) { if ( mxen_norm( $k ) === mxen_norm( $t ) ) { $o[] = $k; break; } } } }
	return array_slice( $o ? $o : $kand, 0, $max );
}
add_action( 'admin_post_mxen_top', function () {
	mxtf_post_ok(); $kand = mxen_top5_kandidaten(); $w = array();
	foreach ( (array) wp_unslash( $_POST['sel'] ?? array() ) as $t ) { $t = sanitize_text_field( $t ); foreach ( $kand as $k ) { if ( mxen_norm( $k ) === mxen_norm( $t ) ) { $w[] = $k; break; } } }
	update_user_meta( get_current_user_id(), 'mxen_top5', array_slice( array_values( array_unique( $w ) ), 0, 5 ) );
	$r = wp_get_referer(); if ( $r ) { wp_safe_redirect( $r ); exit; }
	mxtf_back( array( 'v' => 'weg', 'wt' => 'staerken', 'tm' => 'ok' ) );
} );
function mxen_top5_html() {
	$kand = mxen_top5_kandidaten(); if ( ! $kand ) { return '<p class="mxk-small" style="margin:0">Sobald du Stärken hast, kannst du hier deine fünf wichtigsten wählen.</p>'; }
	$top = mxen_top5(); $tn = array_map( 'mxen_norm', $top ); $id = 'mxen-t5-' . wp_rand( 100, 999 );
	$h = '<p class="mxk-small" style="margin:0 0 6px">Diese fünf stehen auf deiner Kurs-Start-Seite.</p><div style="display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px">';
	foreach ( $top as $t ) { $h .= '<span style="padding:5px 12px;border-radius:999px;background:rgba(184,134,46,.14);border:1px solid rgba(184,134,46,.5);font-weight:700;font-size:.95rem">' . esc_html( $t ) . '</span>'; }
	$h .= '</div><details><summary class="mxk-small" style="cursor:pointer;font-weight:700">Meine Top 5 ändern</summary><form id="' . $id . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:8px 0 0"><input type="hidden" name="action" value="mxen_top">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<div style="display:flex;flex-wrap:wrap;gap:6px">';
	foreach ( $kand as $t ) { $h .= '<label style="display:inline-flex;gap:6px;align-items:center;padding:5px 12px;border-radius:999px;border:1px solid rgba(0,0,0,.2);cursor:pointer"><input type="checkbox" name="sel[]" value="' . esc_attr( $t ) . '"' . ( in_array( mxen_norm( $t ), $tn, true ) ? ' checked' : '' ) . '>' . esc_html( $t ) . '</label>'; }
	$h .= '</div><p class="mxk-small" style="margin:8px 0 4px">Du kannst bis zu 5 wählen.</p><button class="mxk-btn">Top 5 speichern</button></form>'
		. '<script>(function(){var f=document.getElementById("' . $id . '");if(!f)return;function u(){var c=f.querySelectorAll("input[type=checkbox]"),n=0;[].forEach.call(c,function(x){if(x.checked)n++});[].forEach.call(c,function(x){x.disabled=!x.checked&&n>=5})}f.addEventListener("change",u);u()})();</script></details>';
	return $h;
}
// Die vier Punkte (Zukunft, andere Version, tragende Sätze, Stärken) in einem Rahmen, „Mit Alma durchgehen“ als gemeinsame Fußzeile
function mxen_ziel_duo( $extra = '' ) {
	$P = mxen_punkte(); $f = array( 'zukunft' => '#0e7490', 'version' => '#c2417d', 'tragsatz' => '#4b2fd0', 'staerken' => '#2563eb' ); $k = '';
	foreach ( $f as $pk => $c ) { $k .= mxen_karte_html( $c, $P[ $pk ][0] . ' ' . $P[ $pk ][1], mxen_edit_form( $pk, 6 ) ); }
	return '<div class="mxen-grp"><div class="mxen-gh">🌱 Mein Weg</div><div class="mxen-gs">Diese vier Punkte gehst du mit ' . esc_html( mxtf_name() ) . ' durch.</div>' . $extra . '<div class="mxen-duo">' . $k . '</div>'
		. '<div class="mxen-ga"><span>🤝 ' . esc_html( mxtf_name() ) . ' geht diese vier Punkte mit dir durch und hält fest, was sich verändert hat.</span>' . mxtf_form( 'mxen_start', array( 'm' => '' ), 'Mit ' . mxtf_name() . ' durchgehen', 'mxk-btn' ) . '</div></div>';
}
function mxen_ziel_html() { return mxen_ziel_duo(); }
// Reiter „Sätze & Stärken“: Vorschläge, tragende Sätze, Stärken, Alt → Neu
function mxen_saetze_html() {
	$P = mxen_punkte();
	$h = mxen_vor_hinweis()
		. mxen_karte_html( '#4b2fd0', $P['tragsatz'][0] . ' ' . $P['tragsatz'][1], mxen_satz_uebersicht( true ), ( 1 === count( mxen_zeilen( 'tragsatz' ) ) ? '1 Satz' : count( mxen_zeilen( 'tragsatz' ) ) . ' Sätze' ) );
	return $h . ( function_exists( 'mxen_paare_html' ) ? mxen_paare_html() : '' );
}
// Eigene Seite im Menü: Top 5, was Alma in dir sieht, Wachstumsfelder
function mxen_staerken_seite_html() {
	$P = mxen_punkte(); $n = count( mxen_zeilen( 'staerken' ) );
	return mxen_karte_html( '#b8862e', '🏆 Meine Top 5', mxen_top5_html() )
		. mxen_karte_html( '#b8862e', $P['staerken'][0] . ' ' . $P['staerken'][1], mxen_staerken_uebersicht( true ), ( 1 === $n ? '1 Eintrag' : $n . ' Einträge' ) )
		. mxen_karte_html( '#b8862e', '🔭 Was ' . mxtf_name() . ' in dir sieht', mxen_sieht_html() )
		. mxen_karte_html( '#b8862e', '🌱 Wo du wachsen kannst', mxen_sw_html() );
}
// Verlauf: pro Tag, was sich bei welchem Punkt geändert hat (Tag => Html)
function mxen_zeitleiste_map( $nur = '' ) {
	$P = mxen_punkte(); $tage = array(); if ( ! isset( $P[ $nur ] ) ) { $nur = ''; }
	foreach ( mxen_daten() as $k => $l ) { if ( '' !== $nur && $k !== $nur ) { continue; } foreach ( $l as $v ) { if ( isset( $P[ $k ] ) ) { $tage[ wp_date( 'Y-m-d', (int) $v['ts'] ) ][] = array( $k, $v ); } } }
	$o = array();
	foreach ( $tage as $tag => $z ) {
		$b = ''; foreach ( $z as $e ) { $b .= '<p style="margin:6px 0 0"><b>' . $P[ $e[0] ][0] . ' ' . esc_html( $P[ $e[0] ][1] ) . '</b>' . ( 'alma' === ( $e[1]['q'] ?? '' ) ? ' <small>· ' . esc_html( mxtf_name() ) . '</small>' : ' <small>· selbst</small>' ) . ( ! empty( $e[1]['a'] ) ? ' <small>· ' . esc_html( $e[1]['a'] ) . '</small>' : '' ) . '<br>' . mxen_text_html( $e[1] ) . '</p>'; }
		$o[ $tag ] = $b;
	}
	return $o;
}
// Reiter „Verlauf“: Zeitleiste der vier Punkte und Meine Tage zusammen, filterbar
function mxen_verlauf_html( $f = '' ) {
	$P = mxen_punkte(); if ( 'tage' !== $f && ! isset( $P[ $f ] ) ) { $f = ''; }
	$kurz = array( '' => array( '🕰', 'Alle' ), 'zukunft' => array( '🌅', 'Zukunft' ), 'version' => array( '🦋', 'Andere Version' ), 'staerken' => array( '⭐', 'Stärken' ), 'tragsatz' => array( '🌟', 'Sätze' ), 'tage' => array( '📅', 'Meine Tage' ) );
	$b = '<div class="mxen-chips">';
	foreach ( $kurz as $k => $x ) { $a = array( 'v' => 'weg', 'wt' => 'verlauf' ); if ( '' !== $k ) { $a['wp'] = $k; } $b .= '<a class="' . ( $k === $f ? 'on' : '' ) . '" href="' . esc_url( mxen_u( $a ) ) . '">' . $x[0] . ' ' . esc_html( $x[1] ) . '</a>'; }
	$b .= '</div>';
	$e = 'tage' === $f ? array() : mxen_zeitleiste_map( $f ); $t = ( '' === $f || 'tage' === $f ) && function_exists( 'mxwt_tage_map' ) ? mxwt_tage_map() : array();
	$alle = array_unique( array_merge( array_keys( $e ), array_keys( $t ) ) ); rsort( $alle ); $it = array(); $heute = current_time( 'Y-m-d' );
	foreach ( $alle as $tag ) {
		$x = ''; if ( isset( $e[ $tag ] ) ) { $x .= '<div class="mxen-vt"><b>🌱 Meine Entwicklung</b>' . $e[ $tag ] . '</div>'; } if ( isset( $t[ $tag ] ) ) { $x .= '<div class="mxen-vt"><b>📅 Meine Tage</b>' . $t[ $tag ] . '</div>'; }
		$it[] = array( 't' => $tag === $heute ? 'Heute' : wp_date( 'D, j. F', strtotime( $tag . ' 12:00:00' ) ), 'g' => wp_date( 'F Y', strtotime( $tag . ' 12:00:00' ) ), 'h' => '<h4 style="margin:0 0 6px">' . esc_html( $tag === $heute ? 'Heute' : wp_date( 'l, j. F Y', strtotime( $tag . ' 12:00:00' ) ) ) . '</h4>' . $x );
	}
	if ( ! $it ) { $b .= '<p>' . ( '' === $f || 'tage' === $f ? 'Noch nichts da. Sobald du oder ' . esc_html( mxtf_name() ) . ' etwas eintragen, entsteht hier deine Zeitleiste.' : 'Bei „' . esc_html( $P[ $f ][1] ) . '“ ist noch nichts eingetragen.' ) . '</p>'; }
	else { $b .= mxen_md( $it ); }
	return ( function_exists( 'mxwt_css' ) ? mxwt_css() : '' ) . mxen_muster_html() . mxen_karte_html( '#5b34d1', '🕰 Verlauf & Tage', $b );
}
add_action( 'admin_post_mxen_save', function () {
	mxtf_post_ok();
	foreach ( mxen_punkte() as $k => $x ) { mxen_add( $k, sanitize_textarea_field( wp_unslash( $_POST[ 'p_' . $k ] ?? '' ) ), 'selbst', 'von dir eingetragen' ); }
	$wp = sanitize_key( $_POST['wp'] ?? '' ); mxtf_back( array( 'v' => 'weg', 'wt' => 'tragsatz' === $wp ? 'saetze' : ( 'staerken' === $wp ? 'staerken' : 'version' ), 'tm' => 'ok' ) );
} );
add_action( 'admin_post_mxen_start', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $m = sanitize_key( $_POST['m'] ?? '' );
	$c = mxtf_chat_lesen(); if ( $c ) { mxtf_gespr_speichern( $c ); }
	delete_user_meta( $uid, 'mxtf_chat' ); delete_user_meta( $uid, 'mxtf_chat_id' ); delete_user_meta( $uid, 'mxtf_chat_mem' );
	$titel = $m ? mxen_modul_titel( $m ) : '';
	update_user_meta( $uid, 'mxal_thema', array( 'key' => 'zukunft', 'art' => 'zukunft', 'tag' => current_time( 'Y-m-d' ), 'text' => 'Rückblick Meine Entwicklung', 'ts' => time(), 'mod' => $m, 'modtitel' => $titel ) );
	mxtf_back( array( 'v' => 'thema' ) );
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
	if ( $vor ) { $reply .= "\n\n💡 Zum Bestätigen bei „Meine Entwicklung“ bereitgelegt:\n" . implode( "\n", array_map( function ( $v ) { return '• ' . mxen_punkte()[ $v[0] ][1] . ': ' . $v[1]; }, $vor ) ) . "\nTippe dort bei „Übersicht“ auf Übernehmen."; }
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
// Sätze, die die Person trägt: im Beobachter als positiv eingeordnet (pol = pos) oder hier als „trägt mich“ gemerkt (mxen_pa_trag)
function mxen_pa_trag_liste() { $d = get_user_meta( get_current_user_id(), 'mxen_pa_trag', true ); return is_array( $d ) ? $d : array(); }
function mxen_pa_ist_trag( $p ) {
	if ( 'pos' === (string) ( $p['pol'] ?? '' ) ) { return true; }
	$h = md5( mxen_norm( (string) ( $p['alt'] ?? '' ) ) ); return in_array( $h, mxen_pa_trag_liste(), true );
}
add_action( 'admin_post_mxen_patrag', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $alt = mxen_pa_k( sanitize_textarea_field( wp_unslash( $_POST['alt'] ?? '' ) ) ); $ja = 'ja' === ( $_POST['do'] ?? '' );
	if ( '' !== $alt ) {
		$l = mxen_pa_trag_liste(); $h = md5( mxen_norm( $alt ) ); $l = array_values( array_diff( $l, array( $h ) ) ); if ( $ja ) { $l[] = $h; } update_user_meta( $uid, 'mxen_pa_trag', array_slice( $l, -400 ) );
		if ( function_exists( 'mxbo_liste' ) ) { // passenden Beobachter-Glaubenssatz gleich mit einordnen
			$gs = mxbo_liste( 'mxbo_gs' ); $ch = false;
			foreach ( $gs as $i => $g ) { if ( is_array( $g ) && mxen_pa_gleich( $g['t'] ?? '', $alt ) ) { if ( $ja ) { $gs[ $i ]['pol'] = 'pos'; $ch = true; } elseif ( 'pos' === ( $g['pol'] ?? '' ) ) { $gs[ $i ]['pol'] = 'neg'; $ch = true; } } }
			if ( $ch ) { update_user_meta( $uid, 'mxbo_gs', $gs ); }
		}
	}
	mxtf_back( array( 'v' => 'weg', 'wt' => 'saetze', 'tm' => 'ok' ) );
} );
// Alle bekannten Paare, zusammengeführt. Rückgabe: array( vollständige/halbe Paare, offene alte Sätze ohne neuen Satz )
function mxen_paare_sammeln() {
	$roh = array();
	if ( function_exists( 'mxtf_daten' ) ) {
		$sitz = function_exists( 'mxtf_sitzungen' ) ? mxtf_sitzungen() : array();
		foreach ( mxtf_daten() as $e ) {
			$alt = mxen_pa_k( $e['f']['gedanke'] ?? '' ); $neu = mxen_pa_k( $e['f']['neu'] ?? '' ); if ( '' === $alt && '' === $neu ) { continue; }
			$id = (string) ( $e['t'] ?? '' ); $q = '';
			if ( isset( $sitz[ $id ] ) ) { $q = 'Sitzung „' . $sitz[ $id ]['titel'] . '“'; } elseif ( function_exists( 'mxtf_thema' ) && ( $th = mxtf_thema( $id ) ) ) { $q = 'Thema „' . $th[0] . '“'; } else { $q = 'Wandel'; }
			$roh[] = array( 'alt' => $alt, 'neu' => $neu, 'ts' => (int) ( $e['ts'] ?? 0 ), 'q' => $q, 's' => '', 'sb' => '' );
		}
	}
	if ( function_exists( 'mxbo_liste' ) ) {
		foreach ( mxbo_liste( 'mxbo_gs' ) as $g ) {
			$alt = mxen_pa_k( $g['t'] ?? '' ); if ( '' === $alt ) { continue; }
			$roh[] = array( 'alt' => $alt, 'neu' => mxen_pa_k( $g['n'] ?? '' ), 'ts' => (int) ( $g['ts'] ?? 0 ), 'q' => 'Beobachter, Glaubenssätze' . ( ! empty( $g['th'] ) ? ' · ' . $g['th'] : '' ), 's' => ! empty( $g['s'] ) ? 'Wie stark geglaubt: ' . (int) $g['s'] . ' von 5' : '', 'sb' => ! empty( $g['s'] ) ? (int) $g['s'] * 2 : '', 'pol' => (string) ( $g['pol'] ?? '' ) );
		}
	}
	foreach ( mxen_pa() as $x ) { $roh[] = array( 'alt' => $x['alt'], 'neu' => $x['neu'], 'ts' => (int) $x['ts'], 'q' => (string) ( $x['q'] ?? '' ), 's' => '', 'sb' => '' ); }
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
		if ( '' === $e['sb'] && '' !== $p['sb'] ) { $e['sb'] = $p['sb']; }
		if ( '' === (string) ( $e['pol'] ?? '' ) && '' !== (string) ( $p['pol'] ?? '' ) ) { $e['pol'] = $p['pol']; }
		if ( $p['ts'] > $e['ts'] ) { $e['ts'] = $p['ts']; }
		$o[ $hit ] = $e;
	}
	usort( $o, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	$paare = array(); $offen = array(); $trag = array();
	foreach ( $o as $p ) { if ( '' !== $p['neu'] ) { $paare[] = $p; } elseif ( mxen_pa_ist_trag( $p ) ) { $trag[] = $p; } else { $offen[] = $p; } }
	return array( $paare, $offen, $trag ); // dritter Teil: Sätze, die die Person tragen (bleiben, brauchen keinen neuen Satz)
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
	mxtf_back( array( 'v' => 'weg', 'wt' => 'saetze', 'tm' => 'ok' ) );
} );
function mxen_pa_karte( $p ) {
	$tag = (int) $p['ts'] > 0 ? wp_date( 'j. F Y', (int) $p['ts'] ) : '';
	$al = '' !== $p['alt'] ? '<p>' . esc_html( $p['alt'] ) . '</p>' : '<p><i>alter Satz nicht festgehalten</i></p>';
	$ne = '' !== $p['neu'] ? '<p>' . esc_html( $p['neu'] ) . '</p>' : '<p><i>noch kein neuer Satz</i></p>';
	if ( '' === $p['neu'] && '' !== $p['alt'] ) { // Satz ohne neuen Satz: trägt er die Person, bleibt er, sonst kann sie das hier sagen
		$tr = mxen_pa_ist_trag( $p ); $fm = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:10px 0 0"><input type="hidden" name="action" value="mxen_patrag"><input type="hidden" name="alt" value="' . esc_attr( $p['alt'] ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
		if ( $tr ) {
			return '<div class="mxen-pa"><small><b>' . esc_html( trim( $tag . ( '' !== $p['q'] ? ' · ' . $p['q'] : '' ), ' ·' ) ) . '</b></small><div class="mxen-pg"><div class="ne" style="grid-column:1/-1"><span>Dieser Satz trägt dich</span>' . $al . '<small>Er darf so bleiben. Du brauchst keinen neuen Satz dafür.</small></div></div>' . $fm . '<button class="mxk-btn mxk-btn2" name="do" value="nein">Doch, der Satz bremst mich</button></form></div>';
		}
		$fm .= '<button class="mxk-btn" name="do" value="ja">💛 Der Satz trägt mich, so lassen</button></form>';
		return '<div class="mxen-pa"><small><b>' . esc_html( trim( $tag . ( '' !== $p['q'] ? ' · ' . $p['q'] : '' ), ' ·' ) ) . '</b></small><div class="mxen-pg"><div class="al"><span>Alter Glaubenssatz</span>' . $al . ( '' !== ( $p['s'] ?? '' ) ? '<small>' . esc_html( $p['s'] ) . '</small>' : '' ) . '</div><div class="pf">→</div><div class="ne"><span>Neuer tragender Satz</span>' . $ne . '</div></div>' . $fm . '</div>';
	}
	return '<div class="mxen-pa"><small><b>' . esc_html( trim( $tag . ( '' !== $p['q'] ? ' · ' . $p['q'] : '' ), ' ·' ) ) . '</b></small><div class="mxen-pg"><div class="al"><span>Alter Glaubenssatz</span>' . $al . ( '' !== ( $p['s'] ?? '' ) ? '<small>' . esc_html( $p['s'] ) . '</small>' : '' ) . '</div><div class="pf">→</div><div class="ne"><span>Neuer tragender Satz</span>' . $ne . '</div></div>' . '</div>';
}
function mxen_paare_html() {
	list( $paare, $offen, $trag ) = mxen_paare_sammeln(); $vor = mxen_pa_vor(); $kand = mxen_luecken_kandidaten(); $nk = count( $kand ); $u = mxen_u( array( 'v' => 'weg', 'wt' => 'saetze' ) );
	$h = '<p class="mxk-small" style="margin:0 0 10px">Links dein alter Glaubenssatz, rechts der neue tragende Satz. Alles aus deinen Sitzungen, Themen und dem Beobachter.</p>';
	if ( $nk > 0 ) {
		$h .= '<div class="mxen-lk"><p style="margin:0 0 8px"><b>🔎 Lücken ergänzen</b><br><span class="mxk-small">' . esc_html( mxtf_name() ) . ' liest deine gespeicherten Gespräche (' . (int) $nk . ' noch nicht durchsucht) und sucht alte Glaubenssätze mit dem neuen Satz dazu. Jeden Fund bestätigst du selbst.</span></p><p style="margin:0"><button type="button" class="mxk-btn" id="mxen-luck">🔎 Gespräche durchsuchen</button> <span class="mxk-small" id="mxen-lst"></span></p></div>'
			. '<script>(function(){var b=document.getElementById("mxen-luck"),L=document.getElementById("mxen-lst");if(!b)return;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxen_luecken' ) ) . ',R=' . wp_json_encode( $u ) . ',busy=false,n=0,f=0,rest=' . (int) $nk . ';'
			. 'function fin(t){busy=false;b.disabled=false;L.textContent=t}'
			. 'function step(){var d=new FormData();d.append("action","mxen_luecken");d.append("_ajax_nonce",N);fetch(U,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){fin((j&&j.data)?j.data:"Das hat leider nicht geklappt.");return}n++;f+=j.data.neu;rest=j.data.rest;if(rest<=0){(window.mxbNav||function(){location.href=R;location.reload()})();return}if(n>=15){fin("Noch "+rest+" offen, "+f+" Funde bisher. Tippe nochmal, um weiterzusuchen.");if(f>0){setTimeout(function(){(window.mxbNav||function(){location.href=R;location.reload()})()},1500)}return}L.textContent="Lese Gespräch "+n+" … noch "+rest+" offen, "+f+" Funde";step()}).catch(function(){fin("Die Verbindung ist abgebrochen. Tippe nochmal.")})}'
			. 'b.addEventListener("click",function(){if(busy)return;busy=true;b.disabled=true;n=0;f=0;L.textContent="Einen Moment …";step()});})();</script>';
	} else {
		$h .= '<div class="mxen-lk"><p class="mxk-small" style="margin:0">✓ Alle gespeicherten Gespräche sind durchsucht.</p></div>';
	}
	if ( $vor ) {
		$h .= '<div class="mxen-lk" style="border-left:4px solid #c9a13b"><h4 style="margin:0 0 4px">💡 Von ' . esc_html( mxtf_name() ) . ' gefunden (' . count( $vor ) . ')</h4><p class="mxk-small" style="margin:0 0 4px">Stimmt das Paar? Tippe auf Übernehmen. Du kannst beide Sätze vorher ändern.</p>';
		foreach ( array_reverse( $vor ) as $v ) {
			$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxen-vz mxen-pz"><input type="hidden" name="action" value="mxen_pa"><input type="hidden" name="id" value="' . esc_attr( $v['id'] ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
				. '<small><b>' . esc_html( trim( ( (int) $v['ts'] > 0 ? wp_date( 'j.n.Y', (int) $v['ts'] ) . ' · ' : '' ) . $v['q'], ' ·' ) ) . '</b></small>'
				. '<small style="display:block;margin-top:4px">Alter Glaubenssatz</small><textarea name="alt" rows="2" maxlength="300">' . esc_textarea( $v['alt'] ) . '</textarea>'
				. '<small style="display:block">Neuer tragender Satz</small><textarea name="neu" rows="2" maxlength="300">' . esc_textarea( $v['neu'] ) . '</textarea>'
				. '<div class="mxen-vb"><button class="mxk-btn" name="do" value="ok">✓ Übernehmen</button><button class="mxk-btn mxk-btn2" name="do" value="no">Verwerfen</button></div></form>';
		}
		$h .= '</div>';
	}
	if ( ! $paare ) { $h .= '<p>Noch kein Paar da. Sobald du in einer Sitzung einen alten Satz und einen neuen Satz festhältst, erscheint er hier.</p>'; }
	else {
		usort( $paare, function ( $x, $y ) { return (int) $y['ts'] <=> (int) $x['ts']; } );
		$kat = function ( $q ) { return 0 === strpos( $q, 'Sitzung' ) ? 'Sitzungen' : ( 0 === strpos( $q, 'Thema' ) ? 'Themen' : ( 0 === strpos( $q, 'Beobachter' ) ? 'Beobachter' : 'Weitere' ) ); };
		$kz = array(); $jz = array(); $lst = '';
		foreach ( $paare as $p ) {
			$k = $kat( (string) $p['q'] ); $kz[ $k ] = ( $kz[ $k ] ?? 0 ) + 1; $y = (int) $p['ts'] > 0 ? wp_date( 'Y', (int) $p['ts'] ) : ''; if ( '' !== $y ) { $jz[ $y ] = 1; }
			$tag = (int) $p['ts'] > 0 ? wp_date( 'j. F Y', (int) $p['ts'] ) : '';
			$lst .= '<div class="mxen-pi" data-k="' . esc_attr( $k ) . '" data-y="' . esc_attr( $y ) . '" data-ts="' . (int) $p['ts'] . '" data-t="' . esc_attr( mb_strtolower( $p['alt'] . ' ' . $p['neu'] . ' ' . $p['q'] ) ) . '"><div class="mxen-pv"><small>' . esc_html( trim( $tag . ( '' !== $p['q'] ? ' · ' . $p['q'] : '' ), ' ·' ) ) . '</small><div class="a"><p>' . esc_html( mb_strimwidth( $p['alt'], 0, 130, '…' ) ) . '</p></div><div class="n"><p>' . esc_html( mb_strimwidth( $p['neu'], 0, 130, '…' ) ) . '</p></div></div><div class="mxen-pf">' . mxen_pa_karte( $p ) . '</div></div>';
		}
		krsort( $jz ); $np = count( $paare );
		$chips = '<button type="button" class="on" data-k="alle">Alle<small>(' . $np . ')</small></button>'; foreach ( array( 'Sitzungen', 'Themen', 'Beobachter', 'Weitere' ) as $k ) { if ( empty( $kz[ $k ] ) ) { continue; } $n = $kz[ $k ]; $chips .= '<button type="button" data-k="' . esc_attr( $k ) . '">' . esc_html( $k ) . '<small>(' . (int) $n . ')</small></button>'; }
		$jo = '<option value="">Alle Jahre</option>'; foreach ( array_keys( $jz ) as $y ) { $jo .= '<option value="' . esc_attr( $y ) . '">' . esc_html( $y ) . '</option>'; }
		$h .= '<div class="mxen-ar" id="mxen-ar"><div class="mxen-ab"><input type="search" id="mxen-aq" placeholder="🔍 In Alt → Neu suchen …" aria-label="Suchen"><div class="mxen-chp">' . $chips . '</div>'
			. '<div class="mxen-sel"><select id="mxen-ay" aria-label="Jahr">' . $jo . '</select><select id="mxen-ao" aria-label="Reihenfolge"><option value="neu">Neueste zuerst</option><option value="alt">Älteste zuerst</option></select></div>'
			. '<div class="mxen-cnt"><span class="mxen-cn">' . $np . ( 1 === $np ? ' Paar' : ' Paare' ) . '</span><span class="mxen-tg"><button type="button" class="on" data-v="k">Karten</button><button type="button" data-v="l">Liste</button></span></div></div>'
			. '<div class="mxen-bd"><div class="mxen-ls">' . $lst . '</div><div class="mxen-dt"><div class="mxen-dh"><span class="mxen-pos"></span><span><button type="button" class="mxen-pr" aria-label="Zurück">‹</button><button type="button" class="mxen-nx" aria-label="Weiter">›</button></span></div><div class="mxen-dd"></div></div></div><p class="mxk-small mxen-em" hidden>Dazu habe ich nichts gefunden.</p></div>'
			. '<script>(function(){var R=document.getElementById("mxen-ar");if(!R)return;R.classList.add("js");var I=[].slice.call(R.querySelectorAll(".mxen-pi")),L=R.querySelector(".mxen-ls"),D=R.querySelector(".mxen-dd"),P=R.querySelector(".mxen-pos"),C=R.querySelector(".mxen-cn"),E=R.querySelector(".mxen-em"),S={k:"alle",y:"",o:"neu",q:"",a:null};'
			. 'function V(){return I.filter(function(i){return!i.hidden})}function W(){return R.classList.contains("w")}'
			. 'function sh(i){S.a=i;I.forEach(function(x){x.classList.toggle("on",x===i&&W())});if(W()&&i){D.innerHTML=i.querySelector(".mxen-pf").innerHTML;var v=V();P.textContent=(v.indexOf(i)+1)+" von "+v.length}else{D.innerHTML="";P.textContent=""}}'
			. 'function ap(){var q=S.q.toLowerCase();I.forEach(function(i){i.hidden=!((S.k==="alle"||i.dataset.k===S.k)&&(!S.y||i.dataset.y===S.y)&&(!q||i.dataset.t.indexOf(q)>-1))});I.slice().sort(function(a,b){return S.o==="neu"?b.dataset.ts-a.dataset.ts:a.dataset.ts-b.dataset.ts}).forEach(function(i){L.appendChild(i)});var v=V();C.textContent=v.length+(v.length===1?" Paar":" Paare");E.hidden=v.length>0;if(W()){sh(S.a&&!S.a.hidden?S.a:(v[0]||null))}else{sh(null)}}'
			. 'function rs(){R.classList.toggle("w",R.clientWidth>=720);ap()}'
			. 'L.addEventListener("click",function(e){var i=e.target.closest(".mxen-pi");if(!i)return;if(W()){sh(i)}else{i.classList.toggle("open")}});'
			. 'R.querySelector(".mxen-chp").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;S.k=b.dataset.k;[].forEach.call(this.children,function(x){x.classList.toggle("on",x===b)});ap()});'
			. 'R.querySelector(".mxen-tg").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;R.classList.toggle("li",b.dataset.v==="l");[].forEach.call(this.children,function(x){x.classList.toggle("on",x===b)})});'
			. 'document.getElementById("mxen-aq").addEventListener("input",function(){S.q=this.value;ap()});document.getElementById("mxen-ay").addEventListener("change",function(){S.y=this.value;ap()});document.getElementById("mxen-ao").addEventListener("change",function(){S.o=this.value;ap()});'
			. 'function st(d){var v=V(),n=v.indexOf(S.a)+d;if(n>=0&&n<v.length){sh(v[n]);v[n].scrollIntoView({block:"nearest"})}}R.querySelector(".mxen-pr").addEventListener("click",function(){st(-1)});R.querySelector(".mxen-nx").addEventListener("click",function(){st(1)});'
			. 'window.addEventListener("resize",rs);rs();})();</script>';
	}
	if ( $offen ) {
		$mi = array(); foreach ( $offen as $p ) { $mi[] = array( 't' => mb_strimwidth( (string) $p['alt'], 0, 60, ' …' ), 's' => $p['ts'] ? wp_date( 'j.n.Y', (int) $p['ts'] ) : '', 'h' => mxen_pa_karte( $p ) ); }
		$h .= '<p style="margin:14px 0 4px"><b>Noch ohne neuen Satz (' . count( $offen ) . ')</b></p><p class="mxk-small" style="margin:0 0 6px">Nicht jeder Satz braucht einen neuen. Trägt dich ein Satz, tippe darin auf „Der Satz trägt mich“.</p>' . mxen_md( $mi );
	}
	if ( $trag ) {
		$mt = array(); foreach ( $trag as $p ) { $mt[] = array( 't' => mb_strimwidth( (string) $p['alt'], 0, 60, ' …' ), 's' => $p['ts'] ? wp_date( 'j.n.Y', (int) $p['ts'] ) : '', 'h' => mxen_pa_karte( $p ) ); }
		$h .= '<p style="margin:14px 0 4px"><b>💛 Sätze, die dich tragen (' . count( $trag ) . ')</b></p>' . mxen_md( $mt );
	}
	return mxen_karte_html( '#0f8a7a', '⚖️ Alt → Neu', $h, ( 1 === count( $paare ) ? '1 Paar' : count( $paare ) . ' Paare' ) );
}

// ---------------------------------------------------------------------------
// Satz des Tages, Zahlen, Glaubensstärke, Muster und die Übersicht
// ---------------------------------------------------------------------------
// Zeilen eines Punktes (jede Zeile ein Satz bzw. eine Stärke)
function mxen_zeilen( $k ) {
	$a = mxen_aktuell( $k ); $o = array();
	if ( $a ) { foreach ( preg_split( '/\R+/u', (string) $a['t'] ) as $z ) { $z = trim( (string) preg_replace( '/^[\s•–\-\*]+|\s+$/u', '', $z ) ); if ( mb_strlen( $z ) >= 3 ) { $o[] = $z; } } }
	return array_values( array_unique( $o ) );
}
// Satz der Woche: ein Satz bleibt 7 Tage der Satz des Tages (user_meta mxen_wsatz: t = Satz, von/bis = Tage). Danach fragt die Karte, ob er bleibt.
// Seit 1.525.0 getrennt: BaseCamp hat seinen eigenen Satz (mxen_wsatz), das Mentor Portal seinen (mxen_wsatz_mp, $mp = true). Keiner zeigt den des anderen.
function mxen_wsatz_key( $mp = false ) { return $mp ? 'mxen_wsatz_mp' : 'mxen_wsatz'; }
function mxen_wsatz( $nur_aktiv = false, $mp = false ) {
	$w = get_user_meta( get_current_user_id(), mxen_wsatz_key( $mp ), true ); if ( ! is_array( $w ) || '' === trim( (string) ( $w['t'] ?? '' ) ) ) { return null; }
	$w['aktiv'] = ( $w['bis'] ?? '' ) >= current_time( 'Y-m-d' ); $w['rest'] = max( 0, (int) floor( ( strtotime( ( $w['bis'] ?? '' ) . ' 12:00:00' ) - strtotime( current_time( 'Y-m-d' ) . ' 12:00:00' ) ) / DAY_IN_SECONDS ) + 1 );
	return $nur_aktiv ? ( $w['aktiv'] ? $w : null ) : $w;
}
// Wie lange ein tragender Satz bleibt: die Person wählt 1, 3, 7 oder 14 Tage (gemerkt in mxen_wsatz_tage, Standard 7)
function mxen_wsatz_tage_wahl() { return array( 1 => '1 Tag', 3 => '3 Tage', 7 => '7 Tage', 14 => '14 Tage' ); }
function mxen_wsatz_tage() { $t = (int) get_user_meta( get_current_user_id(), 'mxen_wsatz_tage', true ); return isset( mxen_wsatz_tage_wahl()[ $t ] ) ? $t : 7; }
function mxen_wsatz_tage_merken( $t ) { $t = (int) $t; if ( ! isset( mxen_wsatz_tage_wahl()[ $t ] ) ) { return mxen_wsatz_tage(); } update_user_meta( get_current_user_id(), 'mxen_wsatz_tage', $t ); return $t; }
// Läuft der aktive Satz genau 7 Tage? Nur dann heißt er „Satz der Woche“
function mxen_wsatz_woche() { $w = mxen_wsatz( true ); return $w && 6 === (int) round( ( strtotime( ( $w['bis'] ?? '' ) . ' 12:00:00' ) - strtotime( ( $w['von'] ?? '' ) . ' 12:00:00' ) ) / DAY_IN_SECONDS ); }
function mxen_wsatz_setzen( $satz, $tage = 7, $mp = false ) {
	$satz = trim( mb_substr( trim( preg_replace( '/\s+/u', ' ', (string) $satz ) ), 0, 600 ) ); if ( '' === $satz ) { return false; }
	$h = current_time( 'Y-m-d' ); update_user_meta( get_current_user_id(), mxen_wsatz_key( $mp ), array( 't' => $satz, 'von' => $h, 'bis' => gmdate( 'Y-m-d', strtotime( $h . ' +' . ( max( 1, (int) $tage ) - 1 ) . ' day' ) ) ) ); return true;
}
add_action( 'admin_post_mxen_wsatz', function () {
	mxtf_post_ok(); $w = sanitize_key( $_POST['was'] ?? '' ); $alt = mxen_wsatz( false, true ); // Mentor Portal: eigener Platz
	if ( 'aus' === $w ) { delete_user_meta( get_current_user_id(), mxen_wsatz_key( true ) ); }
	elseif ( 'verl' === $w && $alt ) { mxen_wsatz_setzen( $alt['t'], 7, true ); }
	else {
		$eigen = trim( sanitize_text_field( wp_unslash( $_POST['eigen'] ?? '' ) ) ); $satz = '' !== $eigen ? $eigen : trim( sanitize_text_field( wp_unslash( $_POST['satz'] ?? '' ) ) );
		if ( mxen_wsatz_setzen( $satz, 7, true ) && '' !== $eigen ) { // eigener Satz kommt auch in die Liste der tragenden Sätze
			$l = mxen_zeilen( 'tragsatz' ); $da = false; foreach ( $l as $z ) { if ( mb_strtolower( $z ) === mb_strtolower( mb_substr( $eigen, 0, 600 ) ) ) { $da = true; } }
			if ( ! $da ) { $a = mxen_aktuell( 'tragsatz' ); mxen_add( 'tragsatz', ( $a ? rtrim( (string) $a['t'] ) . "\n" : '' ) . mb_substr( $eigen, 0, 600 ), 'selbst', 'Satz der Woche' ); }
		}
	}
	mxtf_back( array( 'v' => 'weg', 'wt' => 'uebersicht', 'tm' => 'ok' ) );
} );
// BaseCamp (Mein Tag, Check-in, Dein Tag, Logbuch): nur der selbst festgelegte Satz, nie einer aus Meine Entwicklung
function mxen_satz_eigen() { $ws = mxen_wsatz( true ); return $ws ? (string) $ws['t'] : ''; }
// Mentor Portal (Meine Entwicklung): der dort gewählte Satz der Woche, sonst täglich einer aus der Liste der tragenden Sätze
function mxen_satz_heute( $off = 0 ) {
	$ws = mxen_wsatz( true, true ); if ( $ws ) { return (string) $ws['t']; }
	if ( function_exists( 'mxtf_ok' ) && ! mxtf_ok() ) { return ''; } // ohne Wandel gibt es nur den selbst gewählten Satz für die gewählte Dauer (kein täglicher Wechsel)
	$l = mxen_zeilen( 'tragsatz' ); if ( ! $l ) { return ''; }
	$n = (int) floor( current_time( 'timestamp' ) / DAY_IN_SECONDS );
	return mb_substr( $l[ ( $n + max( 0, (int) $off ) ) % count( $l ) ], 0, 600 );
}
// Der Satz wird 10x am Tag gesagt (Zähler mxen_satz_z), beim 10. Mal gilt er als abgehakt (mxen_satz_ok)
function mxen_satz_ziel() { $z = (int) get_user_meta( get_current_user_id(), 'mxen_satz_ziel', true ); return $z >= 1 && $z <= 99 ? $z : 10; } // seit 1.497.0 wählbar (vorher fest 10)
// Wie oft am Tag (seit 1.524.0 auch im Fenster „Mein tragender Satz“ und in den Einstellungen wählbar): die Stufen, dazu der eigene Wert aus „Zähler einstellen“
function mxen_satz_ziel_wahl() { $o = array(); foreach ( array( 3, 5, 10, 15, 20, 30, 50 ) as $n ) { $o[ $n ] = $n . ' Mal am Tag'; } $z = mxen_satz_ziel(); if ( ! isset( $o[ $z ] ) ) { $o[ $z ] = $z . ' Mal am Tag'; ksort( $o ); } return $o; }
function mxen_satz_ziel_merken( $z ) { $z = (int) $z; if ( $z >= 1 && $z <= 99 ) { update_user_meta( get_current_user_id(), 'mxen_satz_ziel', $z ); } return mxen_satz_ziel(); }
function mxen_satz_n() { $z = get_user_meta( get_current_user_id(), 'mxen_satz_z', true ); return is_array( $z ) && ( $z['d'] ?? '' ) === current_time( 'Y-m-d' ) ? (int) ( $z['n'] ?? 0 ) : 0; }
function mxen_satz_plus() {
	$n = min( mxen_satz_ziel(), mxen_satz_n() + 1 ); $u = get_current_user_id();
	if ( function_exists( 'mxtg_ch_ereignis' ) ) { mxtg_ch_ereignis( $u, 'satz' ); }
	update_user_meta( $u, 'mxen_satz_z', array( 'd' => current_time( 'Y-m-d' ), 'n' => $n ) );
	$v = get_user_meta( $u, 'mxen_satz_v', true ); $v = is_array( $v ) ? $v : array(); $v[ current_time( 'Y-m-d' ) ] = $n; krsort( $v ); update_user_meta( $u, 'mxen_satz_v', array_slice( $v, 0, 400, true ) ); // Verlauf je Tag für Mein Fortschritt, Meine Zähler
	if ( $n >= mxen_satz_ziel() ) { update_user_meta( $u, 'mxen_satz_ok', current_time( 'Y-m-d' ) ); }
	return $n;
}
function mxen_satz_ok_heute() { return get_user_meta( get_current_user_id(), 'mxen_satz_ok', true ) === current_time( 'Y-m-d' ); }
add_action( 'admin_post_mxen_satz_ok', function () {
	mxtf_post_ok(); mxen_satz_plus();
	mxtf_back( array( 'v' => 'weg', 'wt' => 'uebersicht', 'tm' => 'ok' ) );
} );
function mxen_zahlen( $paare = null ) {
	$e = 0; $e30 = 0; $grenze = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -30 day' ) );
	if ( function_exists( 'mxwt_tage' ) ) { foreach ( mxwt_tage() as $tag => $arten ) { $n = count( (array) ( $arten['erfolg'] ?? array() ) ); $e += $n; if ( $tag >= $grenze ) { $e30 += $n; } } }
	$pa = count( ( null === $paare ? mxen_paare_sammeln() : $paare )[0] );
	return array( 'saetze' => count( mxen_zeilen( 'tragsatz' ) ), 'staerken' => count( mxen_zeilen( 'staerken' ) ), 'erfolge' => $e, 'erfolge30' => $e30, 'paare' => $pa );
}

// Glaubensstärke: wie stark glaubst du den alten und den neuen Satz (0 bis 10), mit Verlauf
function mxen_gs() { $d = get_user_meta( get_current_user_id(), 'mxen_gs', true ); return is_array( $d ) ? $d : array(); }
function mxen_gs_key( $p ) { return substr( md5( mxen_norm( '' !== $p['neu'] ? $p['neu'] : $p['alt'] ) ), 0, 10 ); }
// Messungen eines Paars; stammt der alte Satz aus dem Beobachter (1 bis 5), dient das als erster Wert (mal 2)
function mxen_gs_roh( $p, &$key = null ) {
	$d = mxen_gs(); $key = mxen_gs_key( $p ); $r = $d[ $key ] ?? array();
	if ( ! $r && '' !== $p['neu'] ) { foreach ( $d as $k2 => $rows ) { $nt = is_array( $rows ) ? (string) ( $rows[0]['nt'] ?? '' ) : ''; if ( '' !== $nt && mxen_pa_gleich( $nt, $p['neu'] ) ) { $r = $rows; $key = $k2; break; } } } // Text hat sich beim Zusammenführen leicht geändert
	return is_array( $r ) ? array_values( $r ) : array();
}
function mxen_gs_serie( $p ) {
	$r = mxen_gs_roh( $p ); $hat = false;
	foreach ( $r as $x ) { if ( null !== ( $x['a'] ?? null ) ) { $hat = true; } }
	if ( ! $hat && ! empty( $p['sb'] ) && '' !== $p['alt'] ) { array_unshift( $r, array( 'ts' => (int) $p['ts'], 'a' => (int) $p['sb'], 'n' => null ) ); }
	return $r;
}
function mxen_gs_werte( $r, $f ) { $w = array(); foreach ( $r as $x ) { if ( null !== ( $x[ $f ] ?? null ) ) { $w[] = (int) $x[ $f ]; } } return $w; }
function mxen_gs_svg( $r ) {
	$n = count( $r ); $x = function ( $i ) use ( $n ) { return $n > 1 ? 18 + $i * ( 214 / ( $n - 1 ) ) : 125; }; $y = function ( $v ) { return 84 - $v * 7.4; };
	$s = '<svg viewBox="0 0 250 100" class="mxen-sv" role="img" aria-label="Verlauf der Glaubensstärke">';
	foreach ( array( 0, 5, 10 ) as $g ) { $s .= '<line x1="14" x2="244" y1="' . round( $y( $g ), 1 ) . '" y2="' . round( $y( $g ), 1 ) . '" stroke="#d9d2f3" stroke-width="1"/><text x="0" y="' . round( $y( $g ) + 3, 1 ) . '" font-size="8" fill="#8a85a8">' . $g . '</text>'; }
	foreach ( array( 'a' => '#c0504d', 'n' => '#2ea06e' ) as $f => $c ) {
		$pt = array(); $dots = '';
		foreach ( $r as $i => $row ) { if ( null === ( $row[ $f ] ?? null ) ) { continue; } $px = round( $x( $i ), 1 ); $py = round( $y( (int) $row[ $f ] ), 1 ); $pt[] = $px . ',' . $py; $dots .= '<circle cx="' . $px . '" cy="' . $py . '" r="3.5" fill="' . $c . '"/>'; }
		if ( count( $pt ) > 1 ) { $s .= '<polyline fill="none" stroke="' . $c . '" stroke-width="2.2" points="' . implode( ' ', $pt ) . '"/>'; }
		$s .= $dots;
	}
	$s .= '<text x="18" y="98" font-size="8" fill="#8a85a8">' . esc_html( wp_date( 'j.n.', (int) $r[0]['ts'] ) ) . '</text><text x="232" y="98" font-size="8" text-anchor="end" fill="#8a85a8">' . esc_html( wp_date( 'j.n.', (int) $r[ $n - 1 ]['ts'] ) ) . '</text>';
	return $s . '</svg><p class="mxk-small" style="margin:0 0 6px"><span style="color:#c0504d">●</span> alter Satz &nbsp; <span style="color:#2ea06e">●</span> neuer Satz</p>';
}
function mxen_gs_html( $p ) {
	if ( '' === ( $p['neu'] ?? '' ) ) { return ''; }
	$r = mxen_gs_serie( $p ); $wa = mxen_gs_werte( $r, 'a' ); $wn = mxen_gs_werte( $r, 'n' );
	$fm = function ( $w ) { if ( ! $w ) { return '–'; } return count( $w ) > 1 ? $w[0] . ' → ' . end( $w ) : (string) $w[0]; };
	$sum = ( '' !== $p['alt'] ? 'Alt ' . $fm( $wa ) . ' · ' : '' ) . 'Neu ' . $fm( $wn );
	$sel = function ( $name, $cur ) { $o = '<option value="">–</option>'; for ( $i = 0; $i <= 10; $i++ ) { $o .= '<option value="' . $i . '"' . ( '' !== $cur && (int) $cur === $i ? ' selected' : '' ) . '>' . $i . '</option>'; } return '<select name="' . $name . '">' . $o . '</select>'; };
	$h = '<details class="mxen-gs"><summary>📈 Glaubensstärke <span>' . ( $r ? esc_html( $sum ) : 'noch nicht gemessen' ) . '</span></summary>';
	if ( count( $r ) > 1 ) { $h .= mxen_gs_svg( $r ); }
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxen_gs"><input type="hidden" name="k" value="' . esc_attr( mxen_gs_key( $p ) ) . '"><input type="hidden" name="nt" value="' . esc_attr( $p['neu'] ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<p class="mxk-small" style="margin:6px 0 0">Wie stark glaubst du den Satz heute? 0 = gar nicht, 10 = ganz fest.</p><div class="mxen-gf">'
		. ( '' !== $p['alt'] ? '<label>Alter Satz' . $sel( 'a', $wa ? end( $wa ) : '' ) . '</label>' : '' ) . '<label>Neuer Satz' . $sel( 'n', $wn ? end( $wn ) : '' ) . '</label>'
		. '<button class="mxk-btn">Festhalten</button></div></form></details>';
	return $h;
}
add_action( 'admin_post_mxen_gs', function () {
	mxtf_post_ok(); $k = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['k'] ?? '' ) );
	$f = function ( $n ) { $v = isset( $_POST[ $n ] ) ? trim( (string) wp_unslash( $_POST[ $n ] ) ) : ''; return '' === $v || ! is_numeric( $v ) ? null : max( 0, min( 10, (int) $v ) ); };
	$a = $f( 'a' ); $n = $f( 'n' );
	if ( '' !== $k && ( null !== $a || null !== $n ) ) {
		$nt = mxen_pa_k( sanitize_textarea_field( wp_unslash( $_POST['nt'] ?? '' ) ) ); $d = mxen_gs();
		if ( ! isset( $d[ $k ] ) && '' !== $nt ) { foreach ( $d as $k2 => $rows ) { if ( is_array( $rows ) && '' !== (string) ( $rows[0]['nt'] ?? '' ) && mxen_pa_gleich( $rows[0]['nt'], $nt ) ) { $k = $k2; break; } } }
		$d[ $k ] = isset( $d[ $k ] ) && is_array( $d[ $k ] ) ? $d[ $k ] : array(); $d[ $k ][] = array( 'ts' => time(), 'a' => $a, 'n' => $n, 'nt' => $nt ); $d[ $k ] = array_slice( $d[ $k ], -40 );
		update_user_meta( get_current_user_id(), 'mxen_gs', array_slice( $d, -300, null, true ) );
	}
	mxtf_back( array( 'v' => 'weg', 'wt' => 'saetze', 'tm' => 'ok' ) );
} );
// Fazit für die Übersicht: Text und Zahl der Paare, die wieder einen Check brauchen
function mxen_gs_fazit( $paare = null ) {
	$paare = ( null === $paare ? mxen_paare_sammeln() : $paare )[0]; $da = array(); $dn = array(); $gemessen = 0; $faellig = 0; $grenze = time() - 14 * DAY_IN_SECONDS;
	foreach ( $paare as $p ) {
		if ( '' === $p['neu'] ) { continue; }
		$r = mxen_gs_serie( $p ); $wa = mxen_gs_werte( $r, 'a' ); $wn = mxen_gs_werte( $r, 'n' );
		if ( count( $wa ) > 1 ) { $da[] = end( $wa ) - $wa[0]; } if ( count( $wn ) > 1 ) { $dn[] = end( $wn ) - $wn[0]; }
		$st = mxen_gs_roh( $p );
		if ( $st ) { $gemessen++; $l = end( $st ); if ( (int) ( $l['ts'] ?? 0 ) < $grenze ) { $faellig++; } }
	}
	$vz = function ( $a ) { $m = round( array_sum( $a ) / count( $a ), 1 ); return ( $m > 0 ? '+' : '' ) . str_replace( '.', ',', (string) $m ); };
	$t = array(); if ( $da ) { $t[] = 'alte Sätze Ø ' . $vz( $da ); } if ( $dn ) { $t[] = 'neue Sätze Ø ' . $vz( $dn ); }
	return array( 'text' => $t ? implode( ' · ', $t ) . ' Punkte seit der ersten Messung' : '', 'gemessen' => $gemessen, 'faellig' => $faellig, 'paare' => count( $paare ) );
}

// Muster bei Triggern und Rückfällen (Wochentage aus den Einträgen, dazu eine Auswertung von Alma auf Knopfdruck)
function mxen_muster_eintraege() {
	if ( ! function_exists( 'mxwt_tage' ) ) { return array(); }
	$grenze = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -90 day' ) ); $d = mxwt_tage(); $tage = array_keys( $d );
	if ( function_exists( 'mxtb_eintraege' ) ) { foreach ( mxtb_eintraege() as $tag => $x ) { if ( ! empty( $x['trig'] ) && ! in_array( $tag, $tage, true ) ) { $tage[] = $tag; } } }
	rsort( $tage ); $o = array();
	foreach ( $tage as $tag ) {
		if ( $tag < $grenze ) { continue; } $arten = $d[ $tag ] ?? array();
		foreach ( array( 'trigger', 'rueckfall', 'erfolg' ) as $typ ) { foreach ( (array) ( $arten[ $typ ] ?? array() ) as $e ) { $o[] = array( 'typ' => $typ, 'tag' => $tag, 't' => (string) $e['t'] ); } }
		if ( function_exists( 'mxwt_logbuch_trigger' ) ) { foreach ( mxwt_logbuch_trigger( $tag ) as $e ) { $o[] = array( 'typ' => 'trigger', 'tag' => $tag, 't' => (string) $e['t'] ); } }
	}
	return $o;
}
function mxen_muster_zahlen( $e ) {
	$t = 0; $r = 0; $wd = array();
	foreach ( $e as $x ) { if ( 'erfolg' === $x['typ'] ) { continue; } if ( 'trigger' === $x['typ'] ) { $t++; } else { $r++; } $w = (int) wp_date( 'N', strtotime( $x['tag'] . ' 12:00:00' ) ); $wd[ $w ] = ( $wd[ $w ] ?? 0 ) + 1; }
	arsort( $wd ); $top = $wd ? array( (int) key( $wd ), (int) reset( $wd ) ) : array( 0, 0 );
	return array( 't' => $t, 'r' => $r, 'top' => $top );
}
function mxen_muster_html() {
	$e = mxen_muster_eintraege(); $z = mxen_muster_zahlen( $e ); $n = $z['t'] + $z['r']; $m = get_user_meta( get_current_user_id(), 'mxen_muster', true ); $m = is_array( $m ) && ! empty( $m['text'] ) ? $m : null;
	if ( $n < 3 ) { return mxen_karte_html( '#c2410c', '🔍 Muster', '<p class="mxk-small" style="margin:0">Sobald mindestens 3 Trigger oder Rückfälle aus den letzten 90 Tagen eingetragen sind, erkennt ' . esc_html( mxtf_name() ) . ' hier, was sich wiederholt. Bisher: ' . (int) $n . '.</p>' ); }
	$wn = array( 1 => 'montags', 2 => 'dienstags', 3 => 'mittwochs', 4 => 'donnerstags', 5 => 'freitags', 6 => 'samstags', 7 => 'sonntags' );
	$b = '<p class="mxk-small" style="margin:0 0 8px">Letzte 90 Tage: ' . (int) $z['t'] . ' Trigger, ' . (int) $z['r'] . ' Rückfälle' . ( $z['top'][1] >= 2 ? ' · am häufigsten ' . $wn[ $z['top'][0] ] . ' (' . (int) $z['top'][1] . ' von ' . (int) $n . ')' : '' ) . '</p>';
	if ( $m ) { $b .= '<div class="mxwt-s mxen-scr">' . wpautop( esc_html( $m['text'] ) ) . '</div><p class="mxk-small" style="margin:0 0 8px">Stand vom ' . esc_html( wp_date( 'j. F Y', (int) $m['ts'] ) ) . ( $n - (int) ( $m['n'] ?? 0 ) >= 3 ? ' · seitdem ist einiges dazugekommen' : '' ) . '</p>'; }
	return mxen_karte_html( '#c2410c', '🔍 Muster', $b . '<p style="margin:0">' . mxtf_form( 'mxen_muster', array(), $m ? 'Neu auswerten' : '🔎 Muster erkennen', $m ? 'mxk-btn mxk-btn2' : 'mxk-btn' ) . '</p>' );
}
add_action( 'admin_post_mxen_muster', function () {
	mxtf_post_ok(); $e = mxen_muster_eintraege(); $z = mxen_muster_zahlen( $e ); $n = $z['t'] + $z['r'];
	if ( $n < 3 || ! function_exists( 'mxw_claude' ) ) { mxtf_back( array( 'v' => 'weg', 'wt' => 'verlauf', 'tm' => 'musterfehler' ) ); }
	$typ = array( 'trigger' => 'Trigger', 'rueckfall' => 'Rückfall', 'erfolg' => 'Erfolg' ); $tx = ''; $ne = 0;
	foreach ( $e as $x ) { if ( 'erfolg' === $x['typ'] && ++$ne > 15 ) { continue; } $tx .= wp_date( 'D j.n.', strtotime( $x['tag'] . ' 12:00:00' ) ) . ' · ' . $typ[ $x['typ'] ] . ': ' . mb_substr( $x['t'], 0, 260 ) . "\n"; if ( strlen( $tx ) > 6000 ) { break; } }
	$sys = "Du bist Alma, die Begleiterin von {{NAME}}. Du bekommst ihre Einträge der letzten 90 Tage (Trigger, Rückfälle und einige Erfolge) mit Wochentag und Datum des Eintrags. Schreibe ihr 2 bis 3 kurze Absätze, auf Deutsch, in der Du-Form, warm und ehrlich, ohne Listen und ohne Überschriften. Erstens: Was wiederholt sich (Auslöser, Situationen, Themen, Wochentage)? Zweitens: Was hat geholfen oder war an guten Tagen anders? Drittens: ein konkreter, kleiner Schritt für die nächste Zeit. Nutze nur die Angaben, erfinde nichts, behaupte keine Tageszeiten, die nicht in den Einträgen stehen. Sind die Einträge zu wenige oder zu verschieden für ein Muster, sag das ehrlich. Höchstens 150 Wörter." . ( function_exists( 'mxam_prompt' ) ? "\n\n" . mxam_prompt( 'alma', true ) : '' );
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Einträge:\n" . $tx ) ), 900, 'wandel' );
	if ( empty( $r[0] ) || strlen( trim( (string) $r[1] ) ) < 60 ) { mxtf_back( array( 'v' => 'weg', 'wt' => 'verlauf', 'tm' => 'musterfehler' ) ); }
	update_user_meta( get_current_user_id(), 'mxen_muster', array( 'ts' => time(), 'n' => $n, 'text' => mb_substr( trim( (string) $r[1] ), 0, 1500 ) ) );
	mxtf_back( array( 'v' => 'weg', 'wt' => 'verlauf', 'tm' => 'muster' ) );
} );

// Reiter „Übersicht“: Abhak-Balken, Vorschläge, Satz des Tages, Zahlen, Glaubensstärke, Muster, Alma-Stand
// Karte „Mein Satz heute“ (Satz der Woche, +1 gesagt): steht im Überblick von Mein Raum (seit 1.683.0)
function mxen_satz_karte() {
	$nm = mxtf_name(); $z = mxen_zahlen( mxen_paare_sammeln() );
	$off = isset( $_GET['sn'] ) ? absint( $_GET['sn'] ) : 0; $sz = mxen_satz_heute( $off ); $ok = mxen_satz_ok_heute(); $anz = $z['saetze'];
	$uS = esc_url( mxen_u( array( 'v' => 'weg', 'wt' => 'saetze' ) ) );
	$ws = mxen_wsatz( false, true ); $wakt = $ws && $ws['aktiv'];
	$wform = function ( $inh ) { return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxen_wsatz">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . $inh . '</form>'; };
	$wwahl = '<details class="mxen-sw" style="margin:12px 0 0"><summary class="mxk-btn mxk-btn2" style="display:inline-block;cursor:pointer;list-style:none">' . ( $wakt ? 'Satz wechseln' : 'Satz für die Woche wählen' ) . '</summary><div style="margin-top:10px">'
		. $wform( '<p class="mxk-small" style="margin:0 0 6px"><b>Ein eigener Satz, der mich gerade trägt</b></p><input type="text" name="eigen" maxlength="240" placeholder="Zum Beispiel: Ich bin sicher und darf ich selbst sein" style="width:100%;box-sizing:border-box;min-height:46px;margin:0 0 8px"><button class="mxk-btn">Für 7 Tage behalten</button>' );
	$ls = array_slice( mxen_zeilen( 'tragsatz' ), 0, 30 );
	if ( $ls ) { $wwahl .= '<p class="mxk-small" style="margin:12px 0 6px"><b>Oder einen deiner tragenden Sätze</b></p>'; foreach ( $ls as $zl ) { $wwahl .= $wform( '<input type="hidden" name="satz" value="' . esc_attr( $zl ) . '"><button class="mxk-btn mxk-btn2" style="display:block;width:100%;text-align:left;margin:0 0 6px;white-space:normal">„' . esc_html( $zl ) . '“</button>' ); } }
	$wwahl .= '</div></details>';
	if ( '' !== $sz ) {
		$sb = '<p class="mxen-sz2">„' . esc_html( $sz ) . '“</p>' . ( $wakt ? '<p class="mxk-small" style="margin:0 0 8px">Dein Satz der Woche · noch ' . ( 1 === (int) $ws['rest'] ? '1 Tag' : (int) $ws['rest'] . ' Tage' ) . '</p>' : '' ) . '<div class="mxen-br">' . ( $ok ? '<span class="mxk-small">✓ Heute ' . (int) mxen_satz_ziel() . 'x gesagt</span>' : mxtf_form( 'mxen_satz_ok', array(), '+1 gesagt · ' . (int) mxen_satz_n() . ' von ' . (int) mxen_satz_ziel(), 'mxk-btn' ) )
			. ( ! $wakt && $anz > 1 ? '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxen_u( array( 'v' => 'weg', 'wt' => 'uebersicht', 'sn' => $off + 1 ) ) ) . '">Anderer Satz</a>' : '' ) . ( $wakt ? $wform( '<input type="hidden" name="was" value="aus"><button class="mxk-btn mxk-btn2">Loslassen</button>' ) : '' ) . '</div>' . $wwahl;
	} else { $sb = '<p style="margin:0">Noch kein tragender Satz da. Sobald du einen hast oder ' . esc_html( $nm ) . ' einen vorschlägt, steht hier jeden Tag einer. <a href="' . $uS . '">Jetzt eintragen</a></p>' . $wwahl; }
	if ( $ws && ! $ws['aktiv'] ) { $sb = '<div class="mxen-wv" style="margin:0 0 12px;padding:10px 12px;border-radius:14px;background:#fff7dc;border:1px solid #f0d58a;color:#4a3b00"><p style="margin:0 0 8px"><b>Deine Woche mit „' . esc_html( $ws['t'] ) . '“ ist um.</b> Fühlt er sich schon leichter an?</p>' . $wform( '<input type="hidden" name="was" value="verl"><button class="mxk-btn">Noch 7 Tage mit diesem Satz</button>' ) . ' ' . $wform( '<input type="hidden" name="was" value="aus"><button class="mxk-btn mxk-btn2">Loslassen</button>' ) . '</div>' . $sb; }
	return mxen_karte_html( '#15803d', '🌟 Mein Satz heute', $sb, '', 'mxen-satz' );
}
// Karte „Meine Zahlen“: jede Zeile führt zum passenden Punkt in Mein Raum
function mxen_zahlen_karte() {
	$z = mxen_zahlen( mxen_paare_sammeln() );
	$rows = array( array( '🌟', $z['saetze'], 'Tragende Sätze', array( 'wt' => 'saetze' ) ), array( '⭐', $z['staerken'], 'Stärken', array( 'wt' => 'staerken' ) ), array( '🏆', $z['erfolge'], 'Erfolge', array( 'wt' => 'verlauf', 'wp' => 'tage' ) ), array( '⚖️', $z['paare'], 'Alt → Neu', array( 'wt' => 'saetze' ) ) );
	$zb = ''; foreach ( $rows as $x ) { $zb .= '<a class="mxen-zr" href="' . esc_url( mxen_u( array_merge( array( 'v' => 'weg' ), $x[3] ) ) ) . '"><span>' . $x[0] . ' ' . esc_html( $x[2] ) . '</span><b>' . (int) $x[1] . '</b></a>'; }
	return mxen_karte_html( '#475569', '🏆 Meine Zahlen', $zb );
}
// Reiter „Übersicht“ in der alten Ansicht (?alt=1); im Portal zeigt der Überblick aus dem Modul 126 stattdessen
function mxen_uebersicht_html() {
	$npa = count( mxen_pa_vor() ); $uS = esc_url( mxen_u( array( 'v' => 'weg', 'wt' => 'saetze' ) ) );
	$h = mxen_vor_html( true );
	if ( $npa ) { $h .= mxen_karte_html( '#b8862e', '⚖️ Gefundene Paare', '<p style="margin:0"><b>' . ( 1 === $npa ? '1 Paar wartet' : (int) $npa . ' Paare warten' ) . '</b> auf dein Okay. <a href="' . $uS . '">Ansehen</a></p>' ); }
	$h .= '<div class="mxen-duo">' . mxen_satz_karte() . mxen_zahlen_karte() . '</div>';
	$h .= '<div class="mxen-duo">' . mxen_muster_html() . ( function_exists( 'mxwt_stand_karte' ) ? mxen_karte_html( '#8a5a2b', '📍 Wo ich stehe', mxwt_stand_karte() ) : '' ) . '</div>';
	return $h;
}

// Reiter „Meine Version“ (seit 1.683.0): Zukunft und Andere Version, vorher ganz unten in „Mein Weg“
function mxen_version_html() {
	$P = mxen_punkte(); $k = '';
	foreach ( array( 'zukunft' => '#0e7490', 'version' => '#c2417d' ) as $pk => $c ) { $k .= mxen_karte_html( $c, $P[ $pk ][0] . ' ' . $P[ $pk ][1], mxen_edit_form( $pk, 6 ) ); }
	return '<p class="mxk-small" style="margin:0 0 10px">Wo du hinwillst und wer du dann bist. ' . esc_html( mxtf_name() ) . ' geht beides mit dir durch und hält fest, was sich verändert hat.</p><div class="mxen-duo">' . $k . '</div>'
		. '<div class="mxen-ga"><span>🤝 ' . esc_html( mxtf_name() ) . ' geht diese Punkte mit dir durch.</span>' . mxtf_form( 'mxen_start', array( 'm' => '' ), 'Mit ' . mxtf_name() . ' durchgehen', 'mxk-btn' ) . '</div>';
}
