<?php
/**
 * Matrixxer Core: Selbsterkenntnis (Präfix mxse_).
 * Zu jedem Aspektwechsel und jedem Trigger: erst eigene Antworten (Spiegel, Warum, Vermutung, Körper, Stimmen),
 * dann die Kurzanalyse der KI im Vergleich, Rückfrage und kleine Übung. Dazu Rückblick nach 7 und 30 Tagen,
 * Muster der letzten 90 Tage und die Zeitlinie "Das habe ich erkannt". Nur die Person selbst sieht ihre Einträge.
 * Gespeichert wird im Eintrag selbst unter dem Schlüssel 'se'.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxse_ok() { return function_exists( 'mxbo_alle' ); }
// Felder, die die Person selbst schreibt (Name => maximale Länge)
function mxse_felder() { return array( 'sp' => 600, 'wa' => 600, 'vo' => 400, 'kp' => 200, 'sa' => 400, 'sw' => 400, 'rfa' => 800, 'ue_e' => 600 ); }

// ---- Eintrag finden und speichern ------------------------------------------------------------
// ref: "a:<id>" (Aspektwechsel) oder "t:<datum>|<id>" (Trigger)
function mxse_ref( $ref ) {
	$ref = (string) $ref; $typ = substr( $ref, 0, 1 ); $r = substr( $ref, 2 );
	if ( 'a' === $typ ) { $id = preg_replace( '/[^a-f0-9]/', '', $r ); return '' === $id ? null : array( 'a', $id, '' ); }
	if ( 't' === $typ ) { $p = explode( '|', $r ); $d = preg_replace( '/[^0-9-]/', '', $p[0] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', $p[1] ?? '' ); return ( '' === $d || '' === $id ) ? null : array( 't', $id, $d ); }
	return null;
}
function mxse_t_def( $t ) { return $t + array( 'z' => '', 'a' => array(), 'was' => '', 're' => '', 'da' => '', 'st' => 0, 'asp' => '', 'wu' => '' ); }
// liefert array( typ, eintrag, se ) oder null
function mxse_hole( $uid, $ref ) {
	$r = mxse_ref( $ref ); if ( ! $r ) { return null; }
	if ( 'a' === $r[0] ) {
		foreach ( mxbo_alle( $uid ) as $x ) { if ( ( $x['id'] ?? '' ) === $r[1] && 'a' === ( $x['k'] ?? '' ) ) { return array( 'a', $x, is_array( $x['se'] ?? null ) ? $x['se'] : array() ); } }
		return null;
	}
	if ( ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxbo_t_id' ) ) { return null; }
	$e = mxtb_eintraege();
	foreach ( (array) ( $e[ $r[2] ]['trig'] ?? array() ) as $t ) { if ( is_array( $t ) && mxbo_t_id( $r[2], mxse_t_def( $t ) ) === $r[1] ) { $t = mxse_t_def( $t ); return array( 't', $t, is_array( $t['se'] ?? null ) ? $t['se'] : array() ); } }
	return null;
}
// $f bekommt die alte se und gibt die neue zurück. Der Eintrag wird frisch geladen (die KI braucht lange).
function mxse_aendern( $uid, $ref, $f ) {
	$r = mxse_ref( $ref ); if ( ! $r ) { return false; }
	if ( 'a' === $r[0] ) {
		$e = mxbo_alle( $uid );
		foreach ( $e as $i => $x ) { if ( ( $x['id'] ?? '' ) === $r[1] && 'a' === ( $x['k'] ?? '' ) ) { $e[ $i ]['se'] = $f( is_array( $x['se'] ?? null ) ? $x['se'] : array() ); mxbo_speichern( $uid, $e ); return true; } }
		return false;
	}
	if ( ! function_exists( 'mxtb_eintraege' ) ) { return false; }
	$e = mxtb_eintraege();
	foreach ( (array) ( $e[ $r[2] ]['trig'] ?? array() ) as $i => $t ) { if ( is_array( $t ) && mxbo_t_id( $r[2], mxse_t_def( $t ) ) === $r[1] ) { $e[ $r[2] ]['trig'][ $i ]['se'] = $f( is_array( $t['se'] ?? null ) ? $t['se'] : array() ); mxtb_eintraege_save( $e ); return true; } }
	return false;
}

// ---- Anzeige am Eintrag -----------------------------------------------------------------------
function mxse_ta( $f, $label, $ph, $wert, $rows = 3 ) {
	return '<label class="mxse-l">' . $label . '<textarea data-f="' . esc_attr( $f ) . '" rows="' . (int) $rows . '" maxlength="' . (int) ( mxse_felder()[ $f ] ?? 600 ) . '" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( (string) $wert ) . '</textarea></label>';
}
function mxse_txt( $s ) { return nl2br( esc_html( (string) $s ) ); }
function mxse_inner( $typ, $x, $se, $offen = false ) {
	$ki = is_array( $se['ki'] ?? null ) ? $se['ki'] : array(); $alt = ( 'a' === $typ && is_array( $x['ki'] ?? null ) ) ? $x['ki'] : array();
	$neu = ! empty( $ki['vg'] ); $hat = ! empty( $se['sp'] ) || ! empty( $se['wa'] );
	$st = $neu ? 'Analyse da' : ( $hat ? 'begonnen' : 'offen' );
	$h = '<details class="mxse-d"' . ( $offen ? ' open' : '' ) . '><summary>🔎 Selbsterkenntnis <small>(' . $st . ')</small></summary><div class="mxse-b">'
		. '<p class="mxse-q"><b>1. Zuerst du selbst.</b> Schreibe in deinen Worten auf, was du erkennst. Danach kommt die KI.</p>'
		. mxse_ta( 'sp', '🪞 Was spiegelt mir das in meinem Leben?', 'Woran erinnert mich das? Welches Thema in mir wird hier sichtbar?', $se['sp'] ?? '' )
		. mxse_ta( 'wa', '🌱 Warum erschaffe ich mir diese Situation?', 'Welche Einladung oder Lernaufgabe könnte darin liegen?', $se['wa'] ?? '' )
		. '<details class="mxse-mehr"><summary>Mehr vertiefen (freiwillig)</summary>'
		. '<label class="mxse-l">🫀 Wo im Körper habe ich es gespürt?<input type="text" data-f="kp" maxlength="200" value="' . esc_attr( (string) ( $se['kp'] ?? '' ) ) . '" placeholder="Zum Beispiel: Magen, Brust, Hals"></label>'
		. mxse_ta( 'sa', '🎭 ' . ( 'a' === $typ ? 'So würde dieser Aspekt sprechen' : 'So würde der Teil in mir sprechen, der reagiert hat' ), 'Ich will … Ich habe Angst, dass …', $se['sa'] ?? '', 2 )
		. mxse_ta( 'sw', '✨ Und mein wahres Selbst antwortet', 'Ich sehe dich. Du darfst …', $se['sw'] ?? '', 2 )
		. '</details>';
	if ( $neu ) { $h .= ! empty( $se['vo'] ) ? '<p class="mxse-vo"><b>🎯 Meine Vermutung vorher:</b> ' . mxse_txt( $se['vo'] ) . '</p>' : ''; }
	else { $h .= mxse_ta( 'vo', '🎯 Meine Vermutung, was die Analyse sagen wird', 'Ich glaube, es geht um …', $se['vo'] ?? '', 2 ); }
	$h .= '<p class="mxse-bt"><button type="button" class="mxse-bn ok" data-mxse="save">Speichern</button>' . ( $neu || 't' !== $typ ? '' : ( ( $fe0 = mxse_t_fehlt( $x ) ) ? ' <small class="mxse-m">💡 Für die Kurzanalyse trag noch ein: ' . esc_html( implode( ', ', $fe0 ) ) . '.</small>' : ( mxse_ki_heute() ? ' ' . mxse_ki_hinweis() : ' <button type="button" class="mxse-bn" data-mxse="ki">💡 Kurzanalyse (einmal am Tag, als Tagesabschluss)</button>' ) ) ) . ' <small class="mxse-m"></small></p>';
	$z = $neu ? $ki : $alt;
	if ( $neu || ! empty( $alt['as'] ) ) {
		$h .= '<div class="mxse-ki"><p class="mxse-q"><b>2. Kurzanalyse</b></p>';
		if ( ! empty( $z['as'] ) ) { $h .= '<p><b>🎭 Was der Aspekt wollte:</b> ' . mxse_txt( $z['as'] ) . '<br><b>👁 Sicht des Beobachters:</b> ' . mxse_txt( $z['be'] ?? '' ) . '<br><b>✨ Gute Reaktion aus dem wahren Selbst:</b> ' . mxse_txt( $z['ws'] ?? '' ) . '</p>'; }
		if ( $neu ) {
			if ( ! empty( $ki['tr'] ) ) { $h .= '<p class="mxse-vo"><b>🎯 Deine Vermutung:</b> ' . mxse_txt( $ki['tr'] ) . '</p>'; }
			$h .= '<div class="mxse-vs"><div><b>Meine Sicht</b>' . ( ! empty( $se['sp'] ) ? '<p>🪞 ' . mxse_txt( $se['sp'] ) . '</p>' : '' ) . ( ! empty( $se['wa'] ) ? '<p>🌱 ' . mxse_txt( $se['wa'] ) . '</p>' : '' ) . ( empty( $se['sp'] ) && empty( $se['wa'] ) ? '<p><i>Noch nichts geschrieben.</i></p>' : '' ) . '</div><div><b>Sicht der KI</b><p>' . mxse_txt( $ki['vg'] ) . '</p></div></div>'
				. '<p><b>❓ Rückfrage an dich:</b> ' . mxse_txt( $ki['rf'] ?? '' ) . '</p>' . mxse_ta( 'rfa', 'Meine Antwort', 'Schreib, was dir dazu einfällt …', $se['rfa'] ?? '', 3 )
				. '<p><b>🧪 Kleine Übung für das nächste Mal:</b> ' . mxse_txt( $ki['ue'] ?? '' ) . '</p>' . mxse_ta( 'ue_e', 'Wie ist es gelaufen?', 'Trag es hier ein, wenn du es ausprobiert hast.', $se['ue_e'] ?? '', 2 )
				. '<p class="mxse-bt"><button type="button" class="mxse-bn ok" data-mxse="save">Speichern</button> <small class="mxse-m"></small></p>';
		} else { $h .= mxse_ki_heute() ? '<p>' . mxse_ki_hinweis() . '</p>' : '<p><button type="button" class="mxse-bn" data-mxse="ki">🪞 Vergleich, Rückfrage und Übung ergänzen</button> <small class="mxse-m"></small></p>'; }
		$h .= '</div>';
	}
	foreach ( array( 'rb7' => 'Rückblick nach 7 Tagen', 'rb30' => 'Rückblick nach 30 Tagen' ) as $k => $l ) { if ( ! empty( $se[ $k ] ) ) { $h .= '<p class="mxse-vo"><b>🕐 ' . $l . ':</b> ' . mxse_txt( $se[ $k ] ) . '</p>'; } }
	return $h . '</div></details>';
}
// Aufruf am Eintrag: $ref "a:<id>" oder "t:<datum>|<id>"
function mxse_panel_html( $ref, $typ, $x ) {
	if ( 't' !== $typ ) { return ''; } // Kurzanalyse gibt es nur bei Triggern
	if ( ! mxse_ok() || empty( $ref ) ) { return ''; }
	$se = is_array( $x['se'] ?? null ) ? $x['se'] : array();
	return '<div class="mxse" data-ref="' . esc_attr( $ref ) . '">' . mxse_inner( $typ, $x, $se ) . '</div>';
}

// ---- Sammlung aller Einträge -------------------------------------------------------------------
function mxse_alle( $uid ) {
	$o = array();
	foreach ( mxbo_alle( $uid ) as $x ) { if ( 'a' === ( $x['k'] ?? '' ) && ! empty( $x['id'] ) ) { $o[] = array( 'ref' => 'a:' . $x['id'], 'typ' => 'a', 'ts' => (int) $x['ts'], 'titel' => (string) $x['w'], 'x' => $x, 'se' => is_array( $x['se'] ?? null ) ? $x['se'] : array() ); } }
	if ( function_exists( 'mxbo_t_alle' ) ) { foreach ( mxbo_t_alle() as $r ) { $t = $r['t']; $o[] = array( 'ref' => 't:' . $r['d'] . '|' . mxbo_t_id( $r['d'], $t ), 'typ' => 't', 'ts' => (int) strtotime( $r['d'] . ' ' . ( preg_match( '/^\d{1,2}:\d{2}$/', (string) $t['z'] ) ? $t['z'] : '12:00' ) ), 'titel' => (string) $t['was'], 'x' => $t, 'se' => is_array( $t['se'] ?? null ) ? $t['se'] : array() ); } }
	usort( $o, function ( $p, $q ) { return $q['ts'] - $p['ts']; } );
	return $o;
}
function mxse_kurz( $s, $n ) { return mb_strlen( (string) $s ) > $n ? mb_substr( (string) $s, 0, $n - 1 ) . '…' : (string) $s; }
// Der Eintrag als Text für die KI
function mxse_kontext( $typ, $x, $se ) {
	if ( 'a' === $typ ) { $t = 'Aspekt: ' . $x['w'] . "\n" . ( ! empty( $x['o'] ) ? 'Wo, mit wem oder wann: ' . $x['o'] . "\n" : '' ) . ( '' !== (string) $x['t'] ? 'Was los war: ' . $x['t'] . "\n" : '' ); }
	else { $t = 'Was hat getriggert: ' . $x['was'] . "\n" . ( $x['a'] ? 'Auslöser: ' . implode( ', ', (array) $x['a'] ) . "\n" : '' ) . ( '' !== $x['re'] ? 'Meine Reaktion: ' . $x['re'] . "\n" : '' ) . ( '' !== $x['da'] ? 'Darunter lag: ' . $x['da'] . "\n" : '' ) . ( '' !== (string) $x['asp'] ? 'Reagiert hat der Aspekt: ' . $x['asp'] . "\n" : '' ) . ( ! empty( $x['st'] ) ? 'Stärke: ' . (int) $x['st'] . ' von 5' . "\n" : '' ); }
	if ( 'a' === $typ && ! empty( $x['art'] ) ) { $t .= 'Art des Wechsels: ' . ( 'rolle' === $x['art'] ? 'Rolle oder Situation (gewohnter Wechsel passend zur Situation, kein Trigger, deute ihn nicht als Reaktion)' : 'plötzlich ausgelöst' ) . "\n"; }
	foreach ( array( 'sp' => 'Meine Antwort auf „Was spiegelt mir das?“', 'wa' => 'Meine Antwort auf „Warum erschaffe ich mir das?“', 'kp' => 'Im Körper gespürt', 'sa' => 'So würde der Aspekt sprechen', 'sw' => 'Mein wahres Selbst antwortet', 'vo' => 'Meine Vermutung vorab, was die Analyse sagt' ) as $k => $l ) { if ( ! empty( $se[ $k ] ) ) { $t .= $l . ': ' . $se[ $k ] . "\n"; } }
	return $t;
}
function mxse_zeilen( $out, $keys ) {
	$r = array(); foreach ( $keys as $k ) { if ( preg_match( '/^\s*[*\-\s]*' . preg_quote( $k, '/' ) . '\s*:\s*(.+)$/miu', (string) $out, $m ) ) { $r[ $k ] = trim( $m[1], " \t*" ); } } return $r;
}
// Kurzanalyse nur bei Triggern, die ausführlich genug ausgefüllt sind. Rückgabe: Liste dessen, was noch fehlt (leer = bereit)
function mxse_t_fehlt( $x ) {
	$f = array(); $l = function ( $k ) use ( $x ) { return mb_strlen( trim( (string) ( $x[ $k ] ?? '' ) ) ); };
	if ( $l( 'was' ) < 20 ) { $f[] = 'was dich getriggert hat (mindestens ein bis zwei Sätze)'; }
	if ( empty( $x['a'] ) ) { $f[] = 'der Auslöser'; }
	if ( $l( 're' ) < 10 ) { $f[] = 'wie du reagiert hast'; }
	if ( $l( 'da' ) < 10 ) { $f[] = 'was darunter lag'; }
	if ( '' === trim( (string) ( $x['asp'] ?? '' ) ) ) { $f[] = 'welcher Aspekt reagiert hat'; }
	return $f;
}
// Kurzanalyse: einmal am Tag, als Abschluss des Tages (gilt für alle, auch Admin)
function mxse_ki_heute( $uid = 0 ) { $uid = $uid ? $uid : get_current_user_id(); if ( user_can( $uid, 'manage_options' ) ) { return false; } return wp_date( 'Y-m-d' ) === (string) get_user_meta( $uid, 'mxse_ki_tag', true ); }
function mxse_ki_hinweis() { return '<small class="mxse-m">✅ Die Kurzanalyse für heute ist schon gemacht. Sie geht einmal am Tag, als Abschluss deines Tages. Morgen wieder.</small>'; }
// Tageslimit für KI-Vorschläge (Admin ohne Limit)
function mxse_limit( $uid ) {
	$heute = wp_date( 'Y-m-d' ); $lim = get_user_meta( $uid, 'mxbo_ki_tag', true ); $lim = is_array( $lim ) ? $lim : array(); $n = (int) ( $lim[ $heute ] ?? 0 );
	if ( $n >= 8 && ! user_can( $uid, 'manage_options' ) ) { return false; }
	return array( $heute, $lim, $n );
}
function mxse_zaehle( $uid, $l ) { $l[1][ $l[0] ] = $l[2] + 1; update_user_meta( $uid, 'mxbo_ki_tag', array_slice( $l[1], -3, null, true ) ); }

// ---- Server ------------------------------------------------------------------------------------
add_action( 'wp_ajax_mxse', function () {
	check_ajax_referer( 'mxse', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! mxse_ok() ) { wp_send_json_error(); }
	$do = sanitize_key( $_POST['do'] ?? '' ); $ref = sanitize_text_field( wp_unslash( $_POST['ref'] ?? '' ) );
	$S = function ( $k, $n ) { return mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, $n ); };
	if ( 'rb' === $do ) {
		$fld = in_array( $_POST['fld'] ?? '', array( 'rb7', 'rb30' ), true ) ? (string) $_POST['fld'] : ''; $v = $S( 'v', 600 );
		if ( '' === $fld || '' === $v ) { wp_send_json_error( 'Bitte schreibe zuerst etwas auf.' ); }
		if ( ! mxse_aendern( $uid, $ref, function ( $se ) use ( $fld, $v ) { $se[ $fld ] = $v; return $se; } ) ) { wp_send_json_error( 'Diesen Eintrag finde ich nicht mehr.' ); }
		wp_send_json_success( array( 'html' => mxse_karte_inner( $uid ) ) );
	}
	if ( 'mu' === $do ) { mxse_muster( $uid ); }
	$h = mxse_hole( $uid, $ref ); if ( ! $h ) { wp_send_json_error( 'Diesen Eintrag finde ich nicht mehr.' ); }
	list( $typ, $x, $se ) = $h;
	if ( 'save' === $do || 'ki' === $do ) {
		$neu = array(); foreach ( mxse_felder() as $f => $n ) { if ( isset( $_POST[ 'f_' . $f ] ) ) { $neu[ $f ] = $S( 'f_' . $f, $n ); } }
		if ( $neu ) { mxse_aendern( $uid, $ref, function ( $se ) use ( $neu ) { foreach ( $neu as $k => $v ) { $se[ $k ] = $v; } if ( empty( $se['t0'] ) && ( ! empty( $se['sp'] ) || ! empty( $se['wa'] ) ) ) { $se['t0'] = time(); } return $se; } ); }
		if ( 'save' === $do ) { $h = mxse_hole( $uid, $ref ); wp_send_json_success( array( 'html' => mxse_inner( $h[0], $h[1], $h[2], true ) ) ); }
		$h = mxse_hole( $uid, $ref ); list( $typ, $x, $se ) = $h;
		if ( ! empty( $se['ki']['vg'] ) ) { wp_send_json_success( array( 'html' => mxse_inner( $typ, $x, $se, true ) ) ); }
		if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
		if ( 't' !== $typ ) { wp_send_json_error( 'Die Kurzanalyse gibt es nur bei Triggern.' ); }
		$fe = mxse_t_fehlt( $x ); if ( $fe ) { wp_send_json_error( 'Für die Kurzanalyse fehlt noch: ' . implode( ', ', $fe ) . '.' ); }
		if ( mxse_ki_heute( $uid ) ) { wp_send_json_error( 'Die Kurzanalyse geht einmal am Tag, als Abschluss deines Tages. Du hast sie heute schon gemacht, morgen geht es wieder.' ); }
		$l = mxse_limit( $uid ); if ( ! $l ) { wp_send_json_error( 'Für heute reichen die Vorschläge. Morgen geht es weiter.' ); }
		$eigen = ! empty( $se['sp'] ) || ! empty( $se['wa'] );
		$sys = "Du hilfst einer Person, die ihr Bewusstsein erforscht (Aspekte, Beobachter, wahres Selbst) und mehr Selbsterkenntnis will. Sie hat " . ( 'a' === $typ ? 'einen Aspektwechsel' : 'einen Trigger' ) . " eingetragen und hat vielleicht selbst aufgeschrieben, was sie darin erkennt. " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'kurz' ) : '' ) . "Antworte auf Deutsch, per Du, warm und konkret, jede Zeile ein bis zwei Sätze mit höchstens 45 Wörtern. Format exakt, jede Zeile mit dem Namen und Doppelpunkt:\n"
			. ( 'a' === $typ ? "ASPEKT: <was dieser Aspekt in der Situation schützen oder erreichen wollte und welche Angst dahinter liegen könnte>\nBEOBACHTER: <wie der Beobachter, der über allen Aspekten steht, die Situation von oben wahrnimmt, ohne sich zu identifizieren>\nWAHRES SELBST: <was eine gute Reaktion aus dem wahren Selbst gewesen wäre: ruhig, klar, liebevoll>\n" : '' )
			. ( ! empty( $se['vo'] ) ? "TREFFER: <wie nah ihre Vermutung vorab an deiner Analyse lag, freundlich und ehrlich>\n" : '' )
			. "VERGLEICH: <" . ( $eigen ? 'was ihre eigenen Antworten schon richtig erkennen, und was sie noch nicht gesehen hat. Würdige ihre Sicht zuerst' : 'eine mögliche Sicht darauf, was die Situation in ihrem Leben spiegeln und warum sie sie sich vielleicht erschaffen könnte, als Möglichkeit formuliert, nicht als Tatsache' ) . ">\n"
			. "RÜCKFRAGE: <eine einzige tiefere, offene Frage ohne Deutung, die sie selbst weiterführt>\n"
			. "ÜBUNG: <eine kleine, konkrete Übung für das nächste Mal, ein Satz, ohne Atemübungen>\n"
			. "Stütze dich nur auf die Angaben und erfinde nichts. Keine Diagnosen, keine Warnhinweise, kein weiterer Text.";
		$keys = array( 'ASPEKT', 'BEOBACHTER', 'WAHRES SELBST', 'TREFFER', 'VERGLEICH', 'RÜCKFRAGE', 'ÜBUNG' );
		list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => mxse_kontext( $typ, $x, $se ) ) ), 700, 'a' === $typ ? 'aspekte' : 'trigger' );
		if ( ! $ok ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.' ); }
		$z = mxse_zeilen( $out, $keys ); $pfl = 'a' === $typ ? array( 'ASPEKT', 'BEOBACHTER', 'WAHRES SELBST', 'VERGLEICH', 'RÜCKFRAGE', 'ÜBUNG' ) : array( 'VERGLEICH', 'RÜCKFRAGE', 'ÜBUNG' );
		foreach ( $pfl as $k ) { if ( empty( $z[ $k ] ) ) { wp_send_json_error( 'Der Vorschlag kam nicht richtig an. Bitte versuche es gleich noch einmal.' ); } }
		$k2 = array( 'vg' => mxse_kurz( $z['VERGLEICH'], 500 ), 'rf' => mxse_kurz( $z['RÜCKFRAGE'], 400 ), 'ue' => mxse_kurz( $z['ÜBUNG'], 400 ), 'tr' => mxse_kurz( $z['TREFFER'] ?? '', 400 ), 'ts' => time() );
		if ( 'a' === $typ ) { $k2 += array( 'as' => mxse_kurz( $z['ASPEKT'], 400 ), 'be' => mxse_kurz( $z['BEOBACHTER'], 400 ), 'ws' => mxse_kurz( $z['WAHRES SELBST'], 400 ) ); }
		mxse_aendern( $uid, $ref, function ( $se ) use ( $k2 ) { $se['ki'] = $k2; return $se; } ); mxse_zaehle( $uid, $l ); update_user_meta( $uid, 'mxse_ki_tag', wp_date( 'Y-m-d' ) );
		$h = mxse_hole( $uid, $ref ); wp_send_json_success( array( 'html' => mxse_inner( $h[0], $h[1], $h[2], true ) ) );
	}
	wp_send_json_error();
} );

// ---- Muster der letzten 90 Tage -----------------------------------------------------------------
// Muster erkennen: höchstens einmal pro Woche. Rückgabe: verbleibende Tage (0 = darf wieder)
function mxse_mu_rest( $uid ) {
	if ( user_can( $uid, 'manage_options' ) ) { return 0; } // Admin: so oft sie will
	$mu = get_user_meta( $uid, 'mxse_mu', true ); if ( ! is_array( $mu ) || empty( $mu['ts'] ) ) { return 0; }
	$rest = (int) $mu['ts'] + 7 * DAY_IN_SECONDS - time(); return $rest > 0 ? (int) ceil( $rest / DAY_IN_SECONDS ) : 0;
}
function mxse_muster( $uid ) {
	$rt = mxse_mu_rest( $uid ); if ( $rt > 0 ) { wp_send_json_error( 'Muster erkennen geht einmal pro Woche. Du darfst es in ' . $rt . ( 1 === $rt ? ' Tag' : ' Tagen' ) . ' wieder drücken.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
	$von = time() - 90 * DAY_IN_SECONDS; $z = array(); $n = 0;
	foreach ( array_reverse( mxse_alle( $uid ) ) as $r ) {
		if ( $r['ts'] < $von ) { continue; } $x = $r['x']; $se = $r['se']; $wann = wp_date( 'Y-m-d H:i', $r['ts'] );
		if ( 'a' === $r['typ'] ) {
			$bo = false !== mb_stripos( (string) $x['w'], 'beobachter' ) || false !== mb_stripos( (string) $x['w'], 'wahres selbst' );
			$l = $wann . ' | ' . ( $bo ? 'BEOBACHTER-MOMENT' : 'Aspekt: ' . $x['w'] ) . ( ! empty( $x['o'] ) ? ' | Wo/wann: ' . $x['o'] : '' ) . ( '' !== (string) $x['t'] ? ' | Text: ' . mxse_kurz( $x['t'], 140 ) : '' ); if ( ! $bo ) { $n++; }
		} else { $l = $wann . ' | Trigger: ' . mxse_kurz( $x['was'], 120 ) . ( $x['a'] ? ' | Auslöser: ' . implode( ', ', (array) $x['a'] ) : '' ) . ( '' !== (string) $x['asp'] ? ' | Aspekt: ' . $x['asp'] : '' ) . ( '' !== $x['da'] ? ' | Darunter: ' . mxse_kurz( $x['da'], 100 ) : '' ); $n++; }
		foreach ( array( 'sp' => 'Spiegel', 'wa' => 'Warum', 'kp' => 'Körper' ) as $k => $b ) { if ( ! empty( $se[ $k ] ) ) { $l .= ' | ' . $b . ': ' . mxse_kurz( $se[ $k ], 140 ); } }
		$z[] = mxse_kurz( $l, 520 );
	}
	// Glaubenssätze (alle gespeicherten, bis 40) mit Thema, Aspekt und Hauptaspekt, Stärke und neuem Satz
	$gl = array(); if ( function_exists( 'mxbo_liste' ) ) {
		$gm = get_user_meta( $uid, 'mxoa_map', true ); $gm = is_array( $gm ) ? $gm : array();
		foreach ( array_slice( array_reverse( mxbo_liste( 'mxbo_gs' ) ), 0, 40 ) as $g ) {
			$w = (string) ( $g['w'] ?? '' ); $ob = '' !== $w && function_exists( 'mxbo_ober' ) ? mxbo_ober( $w, $gm ) : '';
			$gl[] = mxse_kurz( 'Glaubenssatz | Thema: ' . ( $g['th'] ?? '' ) . ( '' !== $w ? ' | Aspekt: ' . $w . ( $ob !== $w && '' !== $ob ? ' (Hauptaspekt ' . $ob . ')' : '' ) : '' ) . ' | Satz: ' . mxse_kurz( (string) ( $g['t'] ?? '' ), 150 ) . ( ! empty( $g['s'] ) ? ' | Stärke: ' . $g['s'] . '/5' : '' ) . ( ! empty( $g['n'] ) ? ' | Neuer Satz: ' . mxse_kurz( (string) $g['n'], 100 ) : '' ), 420 );
		}
	}
	if ( $n < 5 ) { wp_send_json_error( 'Für Muster brauche ich mindestens 5 Einträge (Aspektwechsel oder Trigger) aus den letzten 90 Tagen. Du hast bisher ' . $n . '.' ); }
	$l = mxse_limit( $uid ); if ( ! $l ) { wp_send_json_error( 'Für heute reichen die Vorschläge. Morgen geht es weiter.' ); }
	$sys = "Du hilfst einer Person, die ihr Bewusstsein erforscht (Aspekte, Beobachter, wahres Selbst) und mehr Selbsterkenntnis will. Sie gibt dir ihre Einträge der letzten 90 Tage. Finde Muster. " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'kurz' ) : '' ) . "Antworte auf Deutsch, per Du, warm und konkret, jede Zeile ein bis drei Sätze mit höchstens 70 Wörtern. Format exakt, jede Zeile mit dem Namen und Doppelpunkt:\n"
		. "MUSTER: <welche Aspekte, Uhrzeiten, Auslöser, Orte oder Themen sich wiederholen, welches Thema darunter wiederkehrt und welche Angst dahinter stehen könnte>\nKÖRPER: <wo im Körper sie es spürt, nur wenn Angaben da sind, sonst: keine Angaben>\nBEOBACHTER: <was an den Beobachter-Momenten anders war als an den übrigen, nur wenn welche da sind, sonst: keine Angaben>\nGLAUBENSSÄTZE: <welche Glaubenssätze zu den Mustern passen und welcher Aspekt sie trägt, nur wenn Glaubenssätze da sind, sonst: keine Angaben>\nFRAGE: <eine einzige tiefe, offene Frage ohne Deutung, die sie selbst weiterführt>\n"
		. "Stütze dich nur auf die Einträge, erfinde nichts, formuliere Vermutungen als Möglichkeiten. Keine Diagnosen, keine Warnhinweise, kein weiterer Text.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => implode( "\n", array_slice( $z, -60 ) ) . ( $gl ? "\n\nGlaubenssätze der Person:\n" . implode( "\n", $gl ) : '' ) ) ), 1200, 'aspekte' );
	if ( ! $ok ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.' ); }
	$p = mxse_zeilen( $out, array( 'MUSTER', 'KÖRPER', 'BEOBACHTER', 'GLAUBENSSÄTZE', 'FRAGE' ) ); if ( empty( $p['MUSTER'] ) ) { wp_send_json_error( 'Der Vorschlag kam nicht richtig an. Bitte versuche es gleich noch einmal.' ); }
	update_user_meta( $uid, 'mxse_mu', array( 'p' => array_map( function ( $s ) { return mxse_kurz( $s, 700 ); }, $p ), 'ts' => time() ) ); mxse_zaehle( $uid, $l );
	wp_send_json_success( array( 'html' => mxse_karte_inner( $uid ) ) );
}

// ---- Karte: Rückblick, Muster, Zeitlinie --------------------------------------------------------------
function mxse_karte_inner( $uid ) {
	$alle = mxse_alle( $uid ); $h = ''; $jetzt = time(); $f = array();
	foreach ( $alle as $r ) {
		$se = $r['se']; if ( empty( $se['sp'] ) && empty( $se['wa'] ) ) { continue; } $alter = ( $jetzt - $r['ts'] ) / DAY_IN_SECONDS;
		if ( $alter >= 30 && empty( $se['rb30'] ) ) { $f[] = array( $r, 'rb30', 30 ); } elseif ( $alter >= 7 && $alter < 30 && empty( $se['rb7'] ) ) { $f[] = array( $r, 'rb7', 7 ); }
	}
	$h .= '<h4 style="margin:0 0 6px">🕐 Rückblick</h4>';
	if ( ! $f ) { $h .= '<p class="mxbo-hint" style="margin:0 0 10px;font-size:14px">Nach 7 und nach 30 Tagen erscheinen hier deine früheren Erkenntnisse und fragen: Stimmt das noch? Aktuell ist nichts fällig.</p>'; }
	foreach ( array_slice( $f, 0, 4 ) as $q ) {
		list( $r, $fld, $tage ) = $q; $se = $r['se'];
		$h .= '<div class="mxse-rb"><p style="margin:0 0 4px"><small>' . esc_html( wp_date( 'j.n.', $r['ts'] ) ) . ' · ' . ( 'a' === $r['typ'] ? 'Aspektwechsel' : 'Trigger' ) . ': <b>' . esc_html( mxse_kurz( $r['titel'], 90 ) ) . '</b></small></p>'
			. '<p style="margin:0 0 4px">Vor ' . $tage . ' Tagen hast du erkannt: <i>„' . esc_html( mxse_kurz( trim( ( $se['sp'] ?? '' ) . ' ' . ( $se['wa'] ?? '' ) ), 260 ) ) . '“</i></p>'
			. '<label class="mxse-l">Stimmt das noch? Hat sich etwas verändert?<textarea rows="3" maxlength="600" placeholder="Was siehst du heute?"></textarea></label><p class="mxse-bt"><button type="button" class="mxse-bn ok" data-mxse="rb" data-ref="' . esc_attr( $r['ref'] ) . '" data-fld="' . $fld . '">Speichern</button></p></div>';
	}
	$mu = get_user_meta( $uid, 'mxse_mu', true );
	$h .= '<h4 style="margin:14px 0 6px">🧭 Muster der letzten 90 Tage</h4>'
		. '<div class="mxbo-tip" style="margin:0 0 10px;font-size:14px"><b>Was wird einbezogen?</b><ul style="margin:6px 0 6px 18px;padding:0"><li>deine <b>Aspektwechsel</b> der letzten 90 Tage, mit Aspekt, Uhrzeit, Ort und deinem Text</li><li>deine <b>Beobachter-Momente</b></li><li>deine <b>Trigger</b>: was passiert ist, Auslöser, welcher Aspekt reagiert hat, was darunter lag</li><li>deine <b>Glaubenssätze</b> mit Thema, Aspekt, Stärke und neuem Satz</li><li>deine <b>eigenen Antworten</b> zur Selbsterkenntnis, soweit vorhanden</li></ul><small>Nicht einbezogen werden Logbuch, Träume und Zyklus. Die Daten gehen nur an die KI (Claude), wenn du „Muster erkennen“ tippst. Das geht einmal pro Woche und braucht mindestens 5 Einträge (Aspektwechsel oder Trigger).</small></div>';
	if ( is_array( $mu ) && ! empty( $mu['p']['MUSTER'] ) ) {
		$h .= '<div class="mxbo-tip" style="margin:0 0 8px;font-size:14px"><small>Stand: ' . esc_html( wp_date( 'j.n.Y', (int) $mu['ts'] ) ) . '</small><br><b>🔁 Muster:</b> ' . mxse_txt( $mu['p']['MUSTER'] )
			. ( ! empty( $mu['p']['KÖRPER'] ) && false === mb_stripos( $mu['p']['KÖRPER'], 'keine Angaben' ) ? '<br><b>🫀 Körper:</b> ' . mxse_txt( $mu['p']['KÖRPER'] ) : '' )
			. ( ! empty( $mu['p']['BEOBACHTER'] ) && false === mb_stripos( $mu['p']['BEOBACHTER'], 'keine Angaben' ) ? '<br><b>👁 Beobachter-Momente:</b> ' . mxse_txt( $mu['p']['BEOBACHTER'] ) : '' )
			. ( ! empty( $mu['p']['GLAUBENSSÄTZE'] ) && false === mb_stripos( $mu['p']['GLAUBENSSÄTZE'], 'keine Angaben' ) ? '<br><b>💭 Glaubenssätze:</b> ' . mxse_txt( $mu['p']['GLAUBENSSÄTZE'] ) : '' )
			. ( ! empty( $mu['p']['FRAGE'] ) ? '<br><b>❓ Frage an dich:</b> ' . mxse_txt( $mu['p']['FRAGE'] ) : '' ) . '</div>';
	}
	$rt = mxse_mu_rest( $uid );
	if ( $rt > 0 ) { $h .= '<p class="mxbo-hint" style="margin:0 0 8px;font-size:14px;color:#5a567a">⏳ Muster erkennen geht einmal pro Woche. In ' . $rt . ( 1 === $rt ? ' Tag' : ' Tagen' ) . ' darfst du es wieder drücken.</p>'; }
	else { $h .= '<p class="mxse-bt"><button type="button" class="mxse-bn" data-mxse="mu">🧭 Muster erkennen</button> <small class="mxse-m"></small></p>'; }
	return $h;
}
function mxse_karte( $uid ) { if ( ! mxse_ok() ) { return ''; } return '<div class="mxbo-card hell"><h3>🔎 Meine Selbsterkenntnis</h3><div class="mxse-k" id="mxse-karte">' . mxse_karte_inner( $uid ) . '</div></div>'; }

// ---- Aussehen und Verhalten (einmal pro Seite) -----------------------------------------------------------
function mxse_css_js() {
	static $d = false; if ( $d || ! is_user_logged_in() ) { return ''; } $d = true;
	$css = '<style>.mxse{flex-basis:100%;width:100%;margin:6px 0 0}.mxse-d{background:#f5f3fb;border:1px solid #ddd5f6;border-radius:14px}.mxse-d>summary{cursor:pointer;padding:9px 12px;font-weight:700;color:#4b2fd0;list-style:none}.mxse-d>summary::-webkit-details-marker{display:none}.mxse-d>summary small{font-weight:400;color:#5a567a}.mxse-b{padding:0 12px 12px;color:#14112b}.mxse-q{margin:0 0 8px;font-size:14px}'
		. '.mxse-l{display:block;margin:0 0 8px;font-size:14px;font-weight:700;color:#14112b}.mxse-l textarea,.mxse-l input{display:block;width:100%;box-sizing:border-box;margin:3px 0 0;padding:9px 10px;border:1px solid #cfc6f0;border-radius:10px;background:#fff;color:#14112b;font:inherit;font-size:16px;font-weight:400}.mxse-mehr{margin:0 0 8px}.mxse-mehr>summary{cursor:pointer;color:#4b2fd0;font-weight:700;font-size:14px;padding:4px 0}'
		. '.mxse-bn{border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px;cursor:pointer;box-shadow:none;width:auto}.mxse-bn.ok{background:#7c4dff;color:#fff;border-color:#7c4dff}.mxse-bn:disabled{opacity:.6}.mxse-bt{margin:8px 0}.mxse-m{color:#5a567a;font-size:13px}'
		. '.mxse-ki{margin:10px 0 0;padding:10px 12px;border-radius:12px;background:#fff7e0;border:1px solid #ecd48a;color:#4a3b05}.mxse-ki p{margin:0 0 8px}.mxse-vo{margin:8px 0 0;font-size:14px}.mxse-vs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 8px}.mxse-vs>div{background:#fff;border-radius:10px;padding:8px 10px}.mxse-vs p{margin:4px 0 0}.mxse-rb{background:#f5f3fb;border:1px solid #ddd5f6;border-radius:14px;padding:10px 12px;margin:0 0 10px;color:#14112b}.mxse-zl{margin:12px 0 0}.mxse-zl summary{cursor:pointer}'
		. '@media(max-width:640px){.mxse-vs{grid-template-columns:1fr}}</style>';
	$js = <<<'JS'
<script>(function(){if(window.mxseJ)return;window.mxseJ=1;var U=__U__,N=__N__;
function ax(f,cb,er){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("action","mxse");x.append("n",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{if(er)er();mxDlg.msg(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.")}}).catch(function(){if(er)er();mxDlg.msg("Keine Verbindung. Bitte versuche es gleich noch einmal.")})}
document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-mxse]");if(!b)return;e.preventDefault();var a=b.getAttribute("data-mxse"),t0=b.textContent;
function frei(){b.disabled=false;b.textContent=t0}
if(a==="save"||a==="ki"){var box=b.closest(".mxse"),f={do:a,ref:box.getAttribute("data-ref")};box.querySelectorAll("[data-f]").forEach(function(x){f["f_"+x.getAttribute("data-f")]=x.value});b.disabled=true;if(a==="ki")b.textContent="Die KI überlegt …";ax(f,function(d){box.innerHTML=d.html},frei)}
else if(a==="rb"){var rb=b.closest(".mxse-rb"),ta=rb.querySelector("textarea");b.disabled=true;ax({do:"rb",ref:b.getAttribute("data-ref"),fld:b.getAttribute("data-fld"),v:ta.value},function(d){document.getElementById("mxse-karte").innerHTML=d.html},frei)}
else if(a==="mu"){b.disabled=true;b.textContent="Die KI überlegt …";ax({do:"mu"},function(d){document.getElementById("mxse-karte").innerHTML=d.html},frei)}
});})();</script>
JS;
	return $css . str_replace( array( '__U__', '__N__' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxse' ) ) ), $js );
}
