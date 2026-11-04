<?php
/**
 * Traumjournal: Import aus Textnotizen (z. B. iPhone-Notizen). Nur Admin.
 * Ablauf: Text einfuegen -> Vorschau (nichts wird gespeichert) -> Speichern nach Bestaetigung.
 * Die Traeume bleiben privat im Traumjournal der Person (Tabelle seq), nie in Community-Statistiken.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxti_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ); }

function mxti_monate() {
	return array( 'januar' => 1, 'jan' => 1, 'februar' => 2, 'feb' => 2, 'märz' => 3, 'maerz' => 3, 'mrz' => 3, 'april' => 4, 'apr' => 4, 'mai' => 5, 'juni' => 6, 'jun' => 6, 'juli' => 7, 'jul' => 7,
		'august' => 8, 'aug' => 8, 'september' => 9, 'sept' => 9, 'sep' => 9, 'oktober' => 10, 'okt' => 10, 'november' => 11, 'nov' => 11, 'dezember' => 12, 'dez' => 12 );
}
function mxti_low( $s ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $s, 'UTF-8' ) : strtolower( (string) $s ); }
function mxti_jahr( $y ) { $y = (int) $y; return $y < 100 ? 2000 + $y : $y; }

/** Erkennt eine Datumsueberschrift. Rueckgabe: array( tag, ungefaehr, label, rest ) oder null. */
function mxti_kopf( $zeile, $notiz_jahr = 0 ) {
	$z = trim( preg_replace( '/^[#*\s]+|[*\s]+$/u', '', (string) $zeile ) );
	if ( '' === $z ) { return null; }
	// 17.10.2026 / 3.7.26 (+ Rest)
	if ( preg_match( '/^(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4}|\d{2})(?!\d)(.*)$/u', $z, $m ) ) {
		$tag = sprintf( '%04d-%02d-%02d', mxti_jahr( $m[3] ), (int) $m[2], (int) $m[1] );
		return array( 'tag' => $tag, 'ungefaehr' => false, 'label' => trim( substr( $z, 0, strlen( $z ) - strlen( $m[4] ) ) ), 'rest' => trim( $m[4], " \t-–:" ), 'gueltig' => checkdate( (int) $m[2], (int) $m[1], mxti_jahr( $m[3] ) ) );
	}
	// 12.6. (ohne Jahr, nur wenn der Notiztitel ein Jahr nennt)
	if ( $notiz_jahr && preg_match( '/^(\d{1,2})\.\s*(\d{1,2})\.(?!\d)(.*)$/u', $z, $m ) ) {
		$tag = sprintf( '%04d-%02d-%02d', $notiz_jahr, (int) $m[2], (int) $m[1] );
		return array( 'tag' => $tag, 'ungefaehr' => false, 'label' => trim( substr( $z, 0, strlen( $z ) - strlen( $m[3] ) ) ), 'rest' => trim( $m[3], " \t-–:" ), 'gueltig' => checkdate( (int) $m[2], (int) $m[1], $notiz_jahr ) );
	}
	// 25.Juni 2026 / Juni 2026 / Anfang Juni 2026 / Bis Mai 2026 / August 26 (+ Rest)
	if ( preg_match( '/^(?:(Anfang|Mitte|Ende|Bis|Ab)\s+)?(?:(\d{1,2})\.?\s*)?([A-Za-zÄÖÜäöü]{3,9})\.?\s+(\d{4}|\d{2})(?!\d)(.*)$/iu', $z, $m ) ) {
		$mon = mxti_monate()[ mxti_low( $m[3] ) ] ?? 0; if ( ! $mon ) { return null; }
		$rest = trim( $m[5], " \t-–:" ); $j = mxti_jahr( $m[4] ); $tagnr = (int) $m[2];
		if ( $tagnr ) { // genauer Tag, aber Monat als Wort
			return array( 'tag' => sprintf( '%04d-%02d-%02d', $j, $mon, $tagnr ), 'ungefaehr' => false, 'label' => trim( substr( $z, 0, strlen( $z ) - strlen( $m[5] ) ) ), 'rest' => $rest, 'gueltig' => checkdate( $mon, $tagnr, $j ) );
		}
		if ( mb_strlen( $rest ) > 40 ) { return null; } // sieht nach einem normalen Satz aus
		$pre = mxti_low( $m[1] ); $d = 'anfang' === $pre ? 5 : ( 'ende' === $pre ? 25 : 15 );
		return array( 'tag' => sprintf( '%04d-%02d-%02d', $j, $mon, $d ), 'ungefaehr' => true, 'label' => trim( substr( $z, 0, strlen( $z ) - strlen( $m[5] ) ) ), 'rest' => $rest, 'gueltig' => true );
	}
	// Ende Juni: Text / Mitte Juni - Text (ohne Jahr, nur mit Doppelpunkt/Strich und wenn der Notiztitel ein Jahr nennt)
	if ( $notiz_jahr && preg_match( '/^(?:(Anfang|Mitte|Ende)\s+)?([A-Za-zÄÖÜäöü]{3,9})\.?\s*[:\-–]\s*(.*)$/iu', $z, $m ) ) {
		$mon = mxti_monate()[ mxti_low( $m[2] ) ] ?? 0;
		if ( $mon ) { $pre = mxti_low( $m[1] ); $d = 'anfang' === $pre ? 5 : ( 'ende' === $pre ? 25 : 15 ); return array( 'tag' => sprintf( '%04d-%02d-%02d', $notiz_jahr, $mon, $d ), 'ungefaehr' => true, 'label' => trim( ( $m[1] ? $m[1] . ' ' : '' ) . $m[2] ), 'rest' => trim( $m[3] ), 'gueltig' => true ); }
	}
	return null;
}

/** Teilt einen Traumtext an Zeilen wie "Szene 2:" / "Sequenz 3" in Sequenzen (mind. 2 Marker, sonst ein Teil). */
function mxti_teile( $body ) {
	$lines = explode( "\n", (string) $body ); $teile = array(); $cur = null; $intro = array(); $marker = 0;
	foreach ( $lines as $ln ) {
		if ( preg_match( '/^\s*(?:(?:Szene|Sequenz|Traum|Teil)\s*\d+|\d+\s*\.\s*(?:Szene|Sequenz|Traum|Teil))\s*[:.)-]?\s*(.*)$/iu', $ln, $m ) ) { $marker++; if ( null !== $cur ) { $teile[] = trim( $cur ); } $cur = trim( $m[1] ); continue; }
		if ( null === $cur ) { $intro[] = $ln; } else { $cur .= "\n" . $ln; }
	}
	if ( null !== $cur ) { $teile[] = trim( $cur ); }
	if ( $marker < 2 ) { return array( trim( (string) $body ) ); }
	$in = trim( implode( "\n", $intro ) ); if ( '' !== $in ) { $teile[0] = trim( $in . "\n" . $teile[0] ); }
	return array_values( array_filter( $teile, function ( $t ) { return '' !== $t; } ) );
}
function mxti_seq_text( $teile ) { $o = array(); foreach ( $teile as $i => $t ) { $o[] = 'Sequenz ' . ( $i + 1 ) . ': ' . $t; } return implode( "\n\n", $o ); }
/** Vergleichswert: gleicher Traum, egal ob mit oder ohne Sequenz-Beschriftung. */
function mxti_norm( $t ) {
	$t = preg_replace( '/^\s*(?:(?:Szene|Sequenz|Traum|Teil)\s*\d+|\d+\s*\.\s*(?:Szene|Sequenz|Traum|Teil))\s*[:.)-]?\s*/imu', '', (string) $t );
	return md5( preg_replace( '/\s+/u', ' ', trim( $t ) ) );
}

/** Zerlegt eine eingefuegte Notiz in Eintraege. Reine Funktion (gut testbar). */
function mxti_parse( $text, $heute = '' ) {
	$heute = $heute ? $heute : current_time( 'Y-m-d' );
	$text = str_replace( array( "\r\n", "\r", "\xC2\xA0" ), array( "\n", "\n", ' ' ), (string) $text );
	$lines = explode( "\n", $text ); $titel = ''; $nj = 0; $warn = array(); $eintraege = array(); $cur = null; $vor = array(); $haken = 0;
	foreach ( $lines as $ln ) { if ( '' !== trim( $ln ) ) { $titel = trim( $ln ); break; } }
	if ( preg_match( '/(19|20)\d{2}/', $titel, $ym ) ) { $nj = (int) $ym[0]; }
	$titel_ist_kopf = $titel && mxti_kopf( $titel, 0 );
	if ( $titel_ist_kopf ) { $titel = ''; }
	$first = true;
	foreach ( $lines as $ln ) {
		$t = trim( $ln );
		if ( $first && '' !== $t ) { $first = false; if ( ! $titel_ist_kopf ) { continue; } }
		if ( preg_match( '/^[-*•]\s*\[[ xX]?\]\s*/u', $t ) ) { $t = preg_replace( '/^[-*•]\s*\[[ xX]?\]\s*/u', '', $t ); $haken++; }
		$k = '' !== $t ? mxti_kopf( $t, $nj ) : null;
		if ( $k ) {
			if ( $cur ) { $eintraege[] = $cur; }
			$cur = $k + array( 'zeilen' => array() );
			continue;
		}
		if ( $cur ) { $cur['zeilen'][] = $t; } elseif ( '' !== $t ) { $vor[] = $t; }
	}
	if ( $cur ) { $eintraege[] = $cur; }
	if ( $vor ) { $warn[] = 'Text vor der ersten Datumsüberschrift wurde nicht übernommen: „' . mb_substr( implode( ' ', $vor ), 0, 80 ) . '…“'; }
	if ( $haken ) { $warn[] = $haken . ' Notizen-Häkchenzeichen („- [ ]“) wurden entfernt.'; }
	$tit_hyp = false !== stripos( $titel, 'hypnag' ); $tit_mit = false !== stripos( $titel, 'mittag' );
	$out = array(); $heute_ts = strtotime( $heute . ' 12:00:00 UTC' ); $nr = 0;
	foreach ( $eintraege as $e ) {
		$nr++; $body = trim( preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $e['zeilen'] ) ) ); $w = array();
		$restrest = trim( preg_replace( '/hypnagog\w*|mittagsschlaf/iu', '', mb_strlen( $e['rest'] ) > 40 ? (string) $e['rest'] : preg_replace( '/\([^)]*\)/u', '', (string) $e['rest'] ) ), " \t-–:," ); // Text hinter dem Datum in derselben Zeile gehoert zum Eintrag
		if ( '' !== $restrest ) { if ( '' !== $body && mb_strlen( $e['rest'] ) > 40 ) { $w[] = 'Zeilen ohne Datum darunter wurden an diesen Eintrag angehängt – bitte prüfen.'; } $body = trim( $restrest . ( '' !== $body ? "\n\n" . $body : '' ) ); }
		$kopfwort = mxti_low( $e['rest'] . ' ' . $titel );
		$hyp = $tit_hyp || false !== strpos( $kopfwort, 'hypnag' ); $mit = $tit_mit || false !== strpos( $kopfwort, 'mittag' );
		$art = $hyp ? 'hypno' : 'traum'; $wann = $hyp ? ( $mit ? 'hyp_mittag' : 'hyp_abend' ) : ( $mit ? 'mittag' : 'nacht' );
		$tag = $e['tag']; $ts = strtotime( $tag . ' 12:00:00 UTC' );
		if ( empty( $e['gueltig'] ) || ! $ts ) { $w[] = 'Datum „' . $e['label'] . '“ gibt es nicht – bitte Datum eintragen.'; $tag = ''; }
		elseif ( $ts > $heute_ts ) {
			$vj = gmdate( 'Y-m-d', strtotime( $tag . ' -1 year' ) );
			if ( strtotime( $vj . ' 12:00:00 UTC' ) <= $heute_ts ) { $w[] = 'Datum „' . $e['label'] . '“ liegt in der Zukunft – vermutlich Tippfehler, vorgeschlagen: ' . gmdate( 'j.n.Y', strtotime( $vj . ' 12:00:00 UTC' ) ) . '.'; $tag = $vj; }
			else { $w[] = 'Datum „' . $e['label'] . '“ liegt in der Zukunft – bitte Datum eintragen.'; $tag = ''; }
		} elseif ( $ts < strtotime( '1990-01-01 12:00:00 UTC' ) ) { $w[] = 'Datum „' . $e['label'] . '“ ist sehr alt – bitte prüfen.'; }
		if ( '' === $body ) { $w[] = 'Kein Text unter dieser Überschrift.'; }
		if ( 'traum' === $art && false !== stripos( $body, 'hypnagog' ) ) { $w[] = 'Im Text steht „hypnagog“ – ggf. Art auf Hypnagog stellen.'; }
		$teile = mxti_teile( $body );
		if ( count( $teile ) > 1 ) { $w[] = count( $teile ) . ' Sequenzen erkannt (Szene/Traum/Sequenz-Überschriften).'; }
		$essenz = ''; if ( mb_strlen( $e['rest'] ) <= 40 && preg_match( '/\(([^)]{1,80})\)/u', $e['rest'], $mm ) ) { $essenz = trim( $mm[1] ); }
		$vorsatz = ''; if ( $e['ungefaehr'] ) { $vorsatz = '(Zeitangabe im Original: ' . $e['label'] . ( '' !== $e['rest'] && '' === $restrest ? ' ' . $e['rest'] : '' ) . ')'; $w[] = 'Nur ungefähres Datum (' . $e['label'] . ') – gespeichert unter ' . ( $tag ? gmdate( 'j.n.Y', strtotime( $tag . ' 12:00:00 UTC' ) ) : '?' ) . ', der Originaltext steht im Eintrag.'; }
		if ( $vorsatz ) { if ( count( $teile ) > 1 ) { $teile[0] = $vorsatz . "\n" . $teile[0]; } }
		$volltext = count( $teile ) > 1 ? mxti_seq_text( $teile ) : trim( ( $vorsatz ? $vorsatz . "\n\n" : '' ) . $body );
		$out[] = array( 'nr' => $nr, 'teile' => count( $teile ) > 1 ? $teile : array(), 'label' => trim( $e['label'] . ' ' . $e['rest'] ), 'tag' => $tag, 'ungefaehr' => $e['ungefaehr'], 'art' => $art, 'wann' => $wann, 'essenz' => mb_substr( $essenz, 0, 80 ),
			'text' => mb_substr( $volltext, 0, 20000 ), 'leer' => '' === $body, 'warn' => $w );
	}
	if ( ! $out ) { $warn[] = 'Es wurde keine Datumsüberschrift erkannt (z. B. „17.10.2026“ oder „Juni 2026“).'; }
	return array( 'titel' => $titel, 'eintraege' => $out, 'warn' => $warn );
}

function mxti_key( $uid ) { return 'mxti_' . (int) $uid; }
function mxti_back( $args = array() ) {
	$u = function_exists( 'mxnl_url' ) ? mxnl_url( 'traum' ) : mxco_url( array( 'ansicht' => 'traum' ) );
	wp_safe_redirect( add_query_arg( $args, $u ) . '#mxti' ); exit;
}

add_action( 'admin_post_mxti_vorschau', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_vorschau' );
	$t = (string) wp_unslash( $_POST['t'] ?? '' ); $t = function_exists( 'wp_check_invalid_utf8' ) ? wp_check_invalid_utf8( $t ) : $t;
	$p = mxti_parse( mb_substr( $t, 0, 400000 ) ); $max = 150;
	if ( count( $p['eintraege'] ) > $max ) { $p['warn'][] = 'Es wurden mehr als ' . $max . ' Einträge erkannt. Gezeigt werden die ersten ' . $max . ' – den Rest bitte in einem zweiten Durchgang einfügen.'; $p['eintraege'] = array_slice( $p['eintraege'], 0, $max ); }
	$uid = get_current_user_id(); delete_transient( mxti_key( $uid ) . '_res' ); set_transient( mxti_key( $uid ), $p, 2 * HOUR_IN_SECONDS );
	mxti_back( array( 'imp' => 1 ) );
} );
add_action( 'admin_post_mxti_abbruch', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_abbruch' );
	delete_transient( mxti_key( get_current_user_id() ) ); delete_transient( mxti_key( get_current_user_id() ) . '_res' ); mxti_back();
} );
add_action( 'admin_post_mxti_speichern', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_speichern' );
	global $wpdb; $uid = get_current_user_id(); $p = get_transient( mxti_key( $uid ) );
	if ( ! is_array( $p ) || empty( $p['eintraege'] ) ) { mxti_back(); }
	$heute = current_time( 'Y-m-d' ); $arten = mxtr_arten(); $wl = mxtr_wann(); $neu = 0; $akt = 0; $dupl = 0; $aus = 0; $ohne = 0; $tage = array(); $bekannt = array();
	foreach ( $p['eintraege'] as $i => $e ) {
		if ( ! empty( $_POST['x'][ $i ] ) || ! empty( $e['leer'] ) ) { $aus++; continue; }
		$tag = sanitize_text_field( wp_unslash( $_POST['tag'][ $i ] ?? '' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tag ) || $tag > $heute || $tag < '1990-01-01' || ! strtotime( $tag . ' 12:00:00 UTC' ) ) { $ohne++; continue; }
		$art = sanitize_key( $_POST['art'][ $i ] ?? $e['art'] ); if ( ! isset( $arten[ $art ] ) || 'nichts' === $art ) { $art = 'traum'; }
		$wann = sanitize_key( $_POST['wann'][ $i ] ?? $e['wann'] ); if ( ! isset( $wl[ $wann ] ) ) { $wann = 'nacht'; }
		if ( ! isset( $bekannt[ $tag ] ) ) { $bekannt[ $tag ] = array(); foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, text, eindruck FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) ) as $rw ) { $bekannt[ $tag ][ mxti_norm( $rw->text ) ] = $rw; } }
		$h = mxti_norm( $e['text'] ); $ein = ! empty( $e['teile'] ) ? wp_json_encode( array( 'seq' => array_values( $e['teile'] ) ), JSON_UNESCAPED_UNICODE ) : '';
		if ( isset( $bekannt[ $tag ][ $h ] ) ) {
			$ex = $bekannt[ $tag ][ $h ];
			if ( is_object( $ex ) && ! empty( $e['teile'] ) && false === strpos( (string) $ex->eindruck, '"seq"' ) ) { // frueherer Import ohne Sequenzen: auf Sequenzen umstellen statt doppelt anlegen
				$wpdb->update( mxtr_t( 'seq' ), array( 'text' => (string) $e['text'], 'eindruck' => $ein ), array( 'id' => (int) $ex->id, 'user_id' => $uid ) ); mxtr_seq_sync( $uid, $tag ); $akt++; $bekannt[ $tag ][ $h ] = 1; continue;
			}
			$dupl++; continue;
		}
		mxtr_seq_add( $uid, $tag, array( 'wann' => $wann, 'art' => $art, 'essenz' => (string) $e['essenz'], 'text' => (string) $e['text'], 'eindruck' => $ein ) );
		$bekannt[ $tag ][ $h ] = 1; $neu++; $tage[ $tag ] = 1;
	}
	delete_transient( mxti_key( $uid ) ); set_transient( mxti_key( $uid ) . '_res', array( 'neu' => $neu, 'akt' => $akt, 'dupl' => $dupl, 'aus' => $aus, 'ohne' => $ohne ), HOUR_IN_SECONDS );
	mxti_back( array( 'imp' => 2 ) );
} );

function mxti_heute_rows( $uid ) {
	global $wpdb; $h = current_time( 'Y-m-d' );
	return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, wann, LEFT(text,70) AS kurz FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND datum>=%s AND tag<%s ORDER BY tag DESC, id DESC LIMIT 300', $uid, $h . ' 00:00:00', $h ) );
}
add_action( 'admin_post_mxti_loeschen', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_loeschen' );
	global $wpdb; $uid = get_current_user_id(); $ok = array(); foreach ( mxti_heute_rows( $uid ) as $r ) { $ok[ (int) $r->id ] = $r->tag; }
	$n = 0; $tage = array();
	foreach ( array_map( 'intval', (array) ( $_POST['del'] ?? array() ) ) as $id ) { if ( isset( $ok[ $id ] ) ) { $wpdb->delete( mxtr_t( 'seq' ), array( 'id' => $id, 'user_id' => $uid ) ); $tage[ $ok[ $id ] ] = 1; $n++; } }
	foreach ( array_keys( $tage ) as $t ) { mxtr_seq_sync( $uid, $t ); }
	set_transient( mxti_key( $uid ) . '_res', array( 'neu' => 0, 'geloescht' => $n, 'dupl' => 0, 'aus' => 0, 'ohne' => 0 ), HOUR_IN_SECONDS );
	mxti_back( array( 'imp' => 3 ) );
} );

function mxti_panel( $uid ) {
	if ( ! mxti_ok() ) { return ''; }
	$post = esc_url( admin_url( 'admin-post.php' ) ); $p = get_transient( mxti_key( $uid ) ); $res = get_transient( mxti_key( $uid ) . '_res' );
	$h = '<div id="mxti" class="mxk-card" style="border:2px solid #5b34d1;margin:16px 0"><h3 style="margin-top:0">📥 Träume importieren <span class="mxk-small">(nur für dich als Admin)</span></h3>';
	if ( is_array( $res ) && ! is_array( $p ) ) {
		if ( isset( $res['geloescht'] ) ) { $h .= '<div style="background:#ecfdf3;border:1px solid #86efac;border-radius:12px;padding:12px 14px;margin:8px 0">🗑️ <b>' . (int) $res['geloescht'] . ' Einträge gelöscht.</b></div>'; } else
		$h .= '<div style="background:#ecfdf3;border:1px solid #86efac;border-radius:12px;padding:12px 14px;margin:8px 0">✅ <b>' . (int) $res['neu'] . ' Einträge neu gespeichert.</b>'
			. ( ! empty( $res['akt'] ) ? '<br>' . (int) $res['akt'] . ' vorhandene Einträge auf Sequenzen umgestellt (nicht doppelt angelegt).' : '' ) . ( $res['dupl'] ? '<br>' . (int) $res['dupl'] . ' schon vorhanden (übersprungen).' : '' ) . ( $res['aus'] ? '<br>' . (int) $res['aus'] . ' bewusst nicht importiert.' : '' ) . ( $res['ohne'] ? '<br>⚠️ ' . (int) $res['ohne'] . ' ohne gültiges Datum übersprungen.' : '' ) . '</div>';
	}
	if ( is_array( $p ) && ! empty( $p['eintraege'] ) ) {
		$n = count( $p['eintraege'] ); $heute = current_time( 'Y-m-d' ); $arten = mxtr_arten(); unset( $arten['nichts'] ); $wl = mxtr_wann();
		$h .= '<p><b>Vorschau' . ( $p['titel'] ? ' – „' . esc_html( $p['titel'] ) . '“' : '' ) . ':</b> ' . $n . ' Einträge erkannt. <b>Es ist noch nichts gespeichert.</b> Prüfe Datum und Art, hake an, was du <i>nicht</i> importieren willst, und speichere dann unten.</p>';
		foreach ( (array) $p['warn'] as $w ) { $h .= '<p style="background:#fff7ed;border:1px solid #fdba74;border-radius:10px;padding:8px 12px;margin:6px 0">⚠️ ' . esc_html( $w ) . '</p>'; }
		$h .= '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxti_speichern">' . wp_nonce_field( 'mxti_speichern', '_wpnonce', true, false );
		foreach ( $p['eintraege'] as $i => $e ) {
			$warn = ! empty( $e['warn'] ) || '' === $e['tag'];
			$h .= '<div style="border:1px solid ' . ( $warn ? '#fdba74' : '#ddd6fe' ) . ';border-radius:12px;padding:10px 12px;margin:10px 0;background:' . ( $warn ? '#fffaf3' : '#faf8ff' ) . '">'
				. '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center"><b>#' . (int) $e['nr'] . ' · ' . esc_html( $e['label'] ) . '</b>'
				. '<label class="mxk-small" style="margin-left:auto"><input type="checkbox" name="x[' . (int) $i . ']" value="1"' . ( $e['leer'] ? ' checked' : '' ) . '> nicht importieren</label></div>'
				. '<div style="display:flex;flex-wrap:wrap;gap:8px;margin:8px 0"><input type="date" name="tag[' . (int) $i . ']" value="' . esc_attr( $e['tag'] ) . '" min="1990-01-01" max="' . esc_attr( $heute ) . '" style="max-width:100%">'
				. '<select name="art[' . (int) $i . ']" style="max-width:100%">';
			foreach ( $arten as $k => $lab ) { $h .= '<option value="' . esc_attr( $k ) . '"' . selected( $e['art'], $k, false ) . '>' . esc_html( $lab ) . '</option>'; }
			$h .= '</select><select name="wann[' . (int) $i . ']" style="max-width:100%">';
			foreach ( $wl as $k => $lab ) { $h .= '<option value="' . esc_attr( $k ) . '"' . selected( $e['wann'], $k, false ) . '>' . esc_html( $lab ) . '</option>'; }
			$h .= '</select></div>';
			foreach ( $e['warn'] as $w ) { $h .= '<div class="mxk-small" style="color:#b45309">⚠️ ' . esc_html( $w ) . '</div>'; }
			$vor = mb_substr( $e['text'], 0, 260 );
			$h .= '<div class="mxk-small" style="margin-top:6px;white-space:pre-wrap;word-break:break-word">' . esc_html( $vor ) . ( mb_strlen( $e['text'] ) > 260 ? ' … <i>(' . mb_strlen( $e['text'] ) . ' Zeichen)</i>' : '' ) . '</div></div>';
		}
		$h .= '<p><button type="submit" class="mxk-btn">✅ Jetzt speichern</button></form>'
			. '<form method="post" action="' . $post . '" style="display:inline-block;margin-left:8px"><input type="hidden" name="action" value="mxti_abbruch">' . wp_nonce_field( 'mxti_abbruch', '_wpnonce', true, false ) . '<button type="submit" class="mxk-btn mxk-btn2">Verwerfen</button></form></p>';
	} else {
		$open = isset( $_GET['imp'] ) ? ' open' : '';
		$h .= '<details' . $open . '><summary style="cursor:pointer;font-weight:600">Eine Notiz einfügen</summary>'
			. '<p class="mxk-small">Kopiere eine ganze Notiz aus „Notizen“ (die Überschrift der Notiz bitte mitkopieren) und füge sie hier ein. Erkannt werden Datumsüberschriften wie „17.10.2026“, „Juni 2026“ oder „Mitte Juni 2026“. Du siehst zuerst eine Vorschau, gespeichert wird erst nach deiner Bestätigung. Mehrere Notizen: einfach nacheinander importieren.</p>'
			. '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxti_vorschau">' . wp_nonce_field( 'mxti_vorschau', '_wpnonce', true, false )
			. '<textarea name="t" rows="10" required placeholder="Träume 2026&#10;&#10;17.10.2026&#10;Ich liege bei …" style="width:100%;box-sizing:border-box"></textarea>'
			. '<p><button type="submit" class="mxk-btn">Vorschau erstellen</button></p></form></details>';
		$rows = mxti_heute_rows( $uid );
		if ( $rows ) {
			$wl = mxtr_wann();
			$h .= '<details style="margin-top:12px"><summary style="cursor:pointer;font-weight:600">🗑️ Heute importierte Einträge wieder löschen (' . count( $rows ) . ')</summary>'
				. '<p class="mxk-small">Gezeigt werden Einträge, die <b>heute</b> angelegt wurden und ein <b>früheres Datum</b> haben (also keine Einträge für heute). Entferne das Häkchen bei allem, was bleiben soll.</p>'
				. '<form method="post" action="' . $post . '" onsubmit="return confirm(\'Die angehakten Einträge endgültig löschen?\')"><input type="hidden" name="action" value="mxti_loeschen">' . wp_nonce_field( 'mxti_loeschen', '_wpnonce', true, false );
			foreach ( $rows as $r ) { $t = strtotime( $r->tag . ' 12:00:00 UTC' ); $h .= '<label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0;word-break:break-word"><input type="checkbox" name="del[]" value="' . (int) $r->id . '" checked><span><b>' . esc_html( $t ? gmdate( 'j.n.Y', $t ) : $r->tag ) . '</b> · <span class="mxk-small">' . esc_html( mb_substr( (string) $r->kurz, 0, 70 ) ) . '…</span></span></label>'; }
			$h .= '<p><button type="submit" class="mxk-btn" style="background:#b91c1c">Angehakte löschen</button></p></form></details>';
		}
	}
	return $h . '</div>';
}
