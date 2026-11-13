<?php
/**
 * Traumjournal: Import aus Textnotizen (z. B. iPhone-Notizen). Nur Admin.
 * Ablauf: Text einfuegen -> Vorschau (nichts wird gespeichert) -> Speichern nach Bestaetigung.
 * Die Traeume bleiben privat im Traumjournal der Person (Tabelle seq), nie in BaseCamp-Statistiken.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Fuer alle BaseCamp-Mitglieder (wer ins Traumjournal darf) und Admins. */
function mxti_ok() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxco_stand' ) && mxco_stand( get_current_user_id() ) ) ); }
/** Einfache Mengenbremse pro Person und Stunde (Schutz vor Missbrauch). */
function mxti_bremse( $art, $max ) {
	$k = 'mxti_rl_' . $art . '_' . get_current_user_id(); $n = (int) get_transient( $k ); if ( $n >= $max ) { return false; } set_transient( $k, $n + 1, HOUR_IN_SECONDS ); return true;
}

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
	// 2026-10-17 (ISO, + Rest)
	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?!\d)(.*)$/u', $z, $m ) ) {
		return array( 'tag' => $m[1] . '-' . $m[2] . '-' . $m[3], 'ungefaehr' => false, 'label' => $m[3] . '.' . $m[2] . '.' . $m[1], 'rest' => trim( $m[4], " \t-–:" ), 'gueltig' => checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) );
	}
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

/** CSV -> Text im Importformat (Datum-Zeile, Text darunter). Rueckgabe: array( text, warnungen ). */
function mxti_csv_zu_text( $raw ) {
	$raw = (string) $raw; $w = array(); $first = strtok( $raw, "\n" ); $d = ';'; $best = -1;
	foreach ( array( ';', ',', "\t" ) as $c ) { $n = substr_count( (string) $first, $c ); if ( $n > $best ) { $best = $n; $d = $c; } }
	$fh = fopen( 'php://memory', 'r+' ); fwrite( $fh, $raw ); rewind( $fh ); $rows = array();
	while ( false !== ( $r = fgetcsv( $fh, 0, $d ) ) ) { if ( $r === array( null ) ) { continue; } $rows[] = array_map( function ( $x ) { return trim( (string) $x ); }, $r ); }
	fclose( $fh ); if ( ! $rows ) { return array( '', array( 'Die CSV-Datei ist leer.' ) ); }
	$namen = array( 'datum' => 'd', 'date' => 'd', 'tag' => 'd', 'text' => 't', 'traum' => 't', 'beschreibung' => 't', 'eintrag' => 't', 'inhalt' => 't', 'notiz' => 't', 'art' => 'a', 'typ' => 'a', 'type' => 'a', 'titel' => 'e', 'essenz' => 'e', 'überschrift' => 'e', 'ueberschrift' => 'e' );
	$map = array(); foreach ( $rows[0] as $i => $c ) { $k = mxti_low( $c ); if ( isset( $namen[ $k ] ) && ! isset( $map[ $namen[ $k ] ] ) ) { $map[ $namen[ $k ] ] = $i; } }
	if ( isset( $map['d'] ) ) { array_shift( $rows ); } else { $map = array( 'd' => 0, 't' => 1 ); $w[] = 'Keine Spaltenüberschriften erkannt: Spalte 1 = Datum, Spalte 2 = Text angenommen.'; }
	if ( ! isset( $map['t'] ) ) { return array( '', array( 'In der CSV fehlt eine Spalte „Text“ (oder „Traum“).' ) ); }
	$o = array(); $nr = 1;
	foreach ( $rows as $r ) {
		$nr++; $dt = $r[ $map['d'] ] ?? ''; $tx = $r[ $map['t'] ] ?? ''; if ( '' === $dt && '' === $tx ) { continue; }
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $dt, $m ) ) { $dt = $m[3] . '.' . $m[2] . '.' . $m[1]; }
		if ( ! mxti_kopf( $dt, 0 ) ) { $w[] = 'Zeile ' . $nr . ': Datum „' . mb_substr( $dt, 0, 30 ) . '“ nicht erkannt – Zeile übersprungen.'; continue; }
		$art = isset( $map['a'] ) ? mxti_low( $r[ $map['a'] ] ?? '' ) : ''; $es = isset( $map['e'] ) ? trim( $r[ $map['e'] ] ?? '' ) : '';
		$o[] = $dt . ( false !== strpos( $art, 'hypnag' ) ? ' Hypnagog' : '' ) . ( false !== strpos( $art, 'mittag' ) ? ' Mittagsschlaf' : '' ) . ( '' !== $es ? ' (' . str_replace( array( '(', ')' ), '', $es ) . ')' : '' ) . "\n" . $tx;
	}
	return array( implode( "\n\n", $o ), $w );
}
function mxti_xml_text( $x, $absatz ) {
	$x = preg_replace( '#<(?:w:br|text:line-break)[^>]*/>#', "\n", (string) $x ); $x = preg_replace( '#<w:tab/>#', "\t", $x ); $x = preg_replace( '#<text:s[^>]*/>#', ' ', $x );
	$x = preg_replace( $absatz, "\n", $x );
	return html_entity_decode( strip_tags( $x ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
}
function mxti_zip_lesen( $pfad, $inner ) {
	if ( ! class_exists( 'ZipArchive' ) ) { return ''; } $z = new ZipArchive(); if ( true !== $z->open( $pfad ) ) { return ''; } $st = $z->statName( $inner ); if ( ! $st || (int) $st['size'] > 30 * MB_IN_BYTES ) { $z->close(); return ''; } $x = $z->getFromName( $inner ); $z->close(); return (string) $x;
}
function mxti_rtf_zu_text( $r ) {
	$k = stripos( $r, '\\pard' ); if ( false !== $k ) { $r = substr( $r, $k ); }
	$r = preg_replace( '/\\\\(?:par|line)(?![a-z])\s?/i', "\n", $r ); $r = preg_replace( '/\\\\tab(?![a-z])\s?/i', "\t", $r );
	$r = preg_replace_callback( "/\\\\'([0-9a-f]{2})/i", function ( $m ) { return mb_convert_encoding( chr( hexdec( $m[1] ) ), 'UTF-8', 'Windows-1252' ); }, $r );
	$r = preg_replace_callback( '/\\\\u(-?\d+)\??/', function ( $m ) { $n = (int) $m[1]; return mb_chr( $n < 0 ? $n + 65536 : $n, 'UTF-8' ); }, $r );
	$r = preg_replace( '/\\\\[a-z]+-?\d* ?/i', '', $r ); $r = preg_replace( '/\\\\([\\\\{}])/', '$1', $r );
	return str_replace( array( '{', '}' ), '', $r );
}
function mxti_xlsx_zu_csv( $pfad ) {
	$ss = array(); $x = mxti_zip_lesen( $pfad, 'xl/sharedStrings.xml' );
	if ( '' !== $x && ( $sx = @simplexml_load_string( $x, 'SimpleXMLElement', LIBXML_NONET ) ) ) { foreach ( $sx->si as $si ) { $t = ''; foreach ( $si->xpath( './/*[local-name()="t"]' ) as $tn ) { $t .= (string) $tn; } $ss[] = $t; } }
	$sheet = mxti_zip_lesen( $pfad, 'xl/worksheets/sheet1.xml' ); if ( '' === $sheet || ! ( $sh = @simplexml_load_string( $sheet, 'SimpleXMLElement', LIBXML_NONET ) ) ) { return ''; }
	$rows = array();
	foreach ( $sh->sheetData->row as $row ) {
		$r = array();
		foreach ( $row->c as $c ) {
			if ( ! preg_match( '/^([A-Z]+)/', (string) $c['r'], $m ) ) { continue; } $ci = 0; foreach ( str_split( $m[1] ) as $ch ) { $ci = $ci * 26 + ord( $ch ) - 64; } $ci--; $t = (string) $c['t']; $v = (string) $c->v;
			if ( 's' === $t ) { $v = $ss[ (int) $v ] ?? ''; } elseif ( 'inlineStr' === $t ) { $v = (string) $c->is->t; } elseif ( 0 === $ci && ( '' === $t || 'n' === $t ) && is_numeric( $v ) && $v > 20000 && $v < 80000 ) { $v = gmdate( 'Y-m-d', (int) ( ( $v - 25569 ) * 86400 ) ); }
			$r[ $ci ] = $v;
		}
		if ( $r ) { $m = max( array_keys( $r ) ); $o = array(); for ( $k = 0; $k <= $m; $k++ ) { $o[] = $r[ $k ] ?? ''; } $rows[] = $o; }
	}
	$fh = fopen( 'php://memory', 'r+' ); foreach ( $rows as $r ) { fputcsv( $fh, $r, ';' ); } rewind( $fh ); $csv = stream_get_contents( $fh ); fclose( $fh ); return (string) $csv;
}
function mxti_json_zu_csv( $raw ) {
	$j = json_decode( $raw, true ); if ( ! is_array( $j ) ) { return ''; }
	if ( $j && array_keys( $j ) !== range( 0, count( $j ) - 1 ) ) { foreach ( $j as $v ) { if ( is_array( $v ) && $v && array_keys( $v ) === range( 0, count( $v ) - 1 ) ) { $j = $v; break; } } }
	$al = array( 'datum' => array( 'datum', 'date', 'tag', 'day', 'created', 'createdat', 'created_at' ), 'text' => array( 'text', 'traum', 'beschreibung', 'eintrag', 'inhalt', 'notiz', 'content', 'body', 'dream', 'description' ), 'art' => array( 'art', 'typ', 'type' ), 'titel' => array( 'titel', 'title', 'essenz', 'name' ) );
	$fh = fopen( 'php://memory', 'r+' ); fputcsv( $fh, array( 'Datum', 'Art', 'Titel', 'Text' ), ';' ); $n = 0;
	foreach ( $j as $it ) {
		if ( ! is_array( $it ) ) { continue; } $lo = array(); foreach ( $it as $k => $v ) { $lo[ mxti_low( $k ) ] = is_scalar( $v ) ? (string) $v : ''; }
		$g = function ( $key ) use ( $al, $lo ) { foreach ( $al[ $key ] as $a ) { if ( isset( $lo[ $a ] ) && '' !== $lo[ $a ] ) { return $lo[ $a ]; } } return ''; };
		$d = $g( 'datum' ); if ( preg_match( '/^(\d{4}-\d{2}-\d{2})/', $d, $m ) ) { $d = $m[1]; }
		fputcsv( $fh, array( $d, $g( 'art' ), $g( 'titel' ), $g( 'text' ) ), ';' ); $n++;
	}
	rewind( $fh ); $csv = stream_get_contents( $fh ); fclose( $fh ); return $n ? (string) $csv : '';
}
function mxti_pdf_text( $pfad ) {
	$dir = plugin_dir_path( dirname( __FILE__ ) ) . 'includes/pdfparser/';
	if ( ! class_exists( '\Smalot\PdfParser\Parser' ) ) { spl_autoload_register( function ( $c ) use ( $dir ) { if ( 0 === strpos( $c, 'Smalot\\PdfParser\\' ) ) { $f = $dir . str_replace( '\\', '/', $c ) . '.php'; if ( is_readable( $f ) ) { require_once $f; } } } ); }
	if ( ! class_exists( '\Smalot\PdfParser\Parser' ) ) { return array( '', 'PDF-Leser ist nicht installiert.' ); }
	if ( function_exists( 'wp_raise_memory_limit' ) ) { wp_raise_memory_limit( 'admin' ); } if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 60 ); }
	try { $pr = new \Smalot\PdfParser\Parser(); $t = (string) $pr->parseFile( $pfad )->getText(); } catch ( \Throwable $e ) { return array( '', 'Das PDF konnte nicht gelesen werden.' ); }
	return array( $t, '' );
}
function mxti_formate() { return '.txt, .md, .csv, .xlsx (Excel), .docx (Word), .odt, .rtf, .html, .json, .pdf'; }

/** Liest eine hochgeladene Datei und macht Text im Importformat daraus. Rueckgabe: array( name, text, warnungen, fehler ). */
function mxti_eine_datei( $pfad, $orig, $groesse ) {
	$name = sanitize_file_name( (string) $orig ); $ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ); $w = array(); $res = array( 'name' => $name, 'text' => '', 'warn' => array(), 'fehler' => '' );
	if ( ! in_array( $ext, array( 'txt', 'md', 'csv', 'xlsx', 'docx', 'odt', 'rtf', 'html', 'htm', 'json', 'pdf' ), true ) ) { $res['fehler'] = $name . ': Dieses Dateiformat wird nicht gelesen. Möglich sind ' . mxti_formate() . '.'; return $res; }
	if ( $groesse > ( in_array( $ext, array( 'txt', 'md', 'csv', 'json', 'rtf', 'html', 'htm' ), true ) ? 3 : 8 ) * MB_IN_BYTES ) { $res['fehler'] = $name . ': Die Datei ist zu groß.'; return $res; }
	$titel = trim( preg_replace( '/[-_]+/', ' ', pathinfo( $name, PATHINFO_FILENAME ) ) ); $text = ''; $csv = false;
	if ( 'xlsx' === $ext ) { $text = mxti_xlsx_zu_csv( $pfad ); $csv = true; }
	elseif ( 'docx' === $ext ) { $text = mxti_xml_text( mxti_zip_lesen( $pfad, 'word/document.xml' ), '#</w:p>#' ); }
	elseif ( 'odt' === $ext ) { $text = mxti_xml_text( mxti_zip_lesen( $pfad, 'content.xml' ), '#</text:(?:p|h)>#' ); }
	elseif ( 'pdf' === $ext ) { list( $text, $fe ) = mxti_pdf_text( $pfad ); if ( $fe ) { $res['fehler'] = $name . ': ' . $fe; return $res; } $text = preg_replace( "/[ \t]+\n/", "\n", $text ); }
	else {
		$raw = (string) file_get_contents( $pfad );
		if ( 0 === strpos( $raw, "\xFF\xFE" ) || 0 === strpos( $raw, "\xFE\xFF" ) ) { $raw = mb_convert_encoding( $raw, 'UTF-8', 'UTF-16' ); }
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw ); if ( ! mb_check_encoding( $raw, 'UTF-8' ) ) { $raw = mb_convert_encoding( $raw, 'UTF-8', 'Windows-1252' ); }
		if ( 'csv' === $ext ) { $text = $raw; $csv = true; }
		elseif ( 'json' === $ext ) { $text = mxti_json_zu_csv( $raw ); $csv = true; if ( '' === $text ) { $res['fehler'] = $name . ': In der JSON-Datei wurde keine Liste von Einträgen gefunden.'; return $res; } }
		elseif ( 'rtf' === $ext ) { $text = mxti_rtf_zu_text( $raw ); }
		elseif ( in_array( $ext, array( 'html', 'htm' ), true ) ) { $text = html_entity_decode( strip_tags( preg_replace( array( '#<(script|style)[^>]*>.*?</\1>#is', '#<br\s*/?>|</(p|div|li|h[1-6]|tr)>#i' ), array( '', "\n" ), $raw ) ), ENT_QUOTES, 'UTF-8' ); }
		else { $text = $raw; }
	}
	$text = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
	if ( '' === trim( $text ) ) { $res['fehler'] = $name . ': Es wurde kein Text gefunden' . ( 'pdf' === $ext ? ' (bei Scans oder Fotos im PDF lässt sich der Text nicht lesen).' : '.' ); return $res; }
	if ( $csv ) { list( $text, $w ) = mxti_csv_zu_text( $text ); $text = ( '' !== $titel ? $titel . "\n\n" : '' ) . $text; }
	else {
		$z1 = ''; foreach ( explode( "\n", $text ) as $ln ) { if ( '' !== trim( $ln ) ) { $z1 = trim( $ln ); break; } }
		if ( $z1 && '' !== $titel && mxti_kopf( preg_replace( '/^[-*•]\s*\[[ xX]?\]\s*/u', '', $z1 ), 0 ) ) { $text = $titel . "\n\n" . $text; }
	}
	$res['text'] = $text; $res['warn'] = array_map( function ( $x ) use ( $name ) { return $name . ': ' . $x; }, $w ); return $res;
}
/** Alle hochgeladenen Dateien (Feld "datei[]"). */
function mxti_dateien_lesen() {
	$f = $_FILES['datei'] ?? null; $out = array(); if ( ! is_array( $f ) || empty( $f['name'] ) ) { return $out; }
	$names = (array) $f['name']; $tmp = (array) $f['tmp_name']; $err = (array) $f['error']; $size = (array) $f['size'];
	foreach ( $names as $i => $n ) { if ( '' === (string) $n || UPLOAD_ERR_OK !== (int) ( $err[ $i ] ?? 4 ) ) { if ( '' !== (string) $n ) { $out[] = array( 'name' => (string) $n, 'text' => '', 'warn' => array(), 'fehler' => $n . ': Der Upload hat nicht geklappt (evtl. zu groß).' ); } continue; } $out[] = mxti_eine_datei( $tmp[ $i ], $n, (int) $size[ $i ] ); }
	return array_slice( $out, 0, 10 );
}

function mxti_key( $uid ) { return 'mxti_' . (int) $uid; }
function mxti_back( $args = array() ) {
	$u = function_exists( 'mxnl_url' ) ? mxnl_url( 'tools' ) : mxco_url( array( 'ansicht' => 'traum' ) );
	if ( isset( $_POST['mxti_ziel'] ) && 'einstellungen' === $_POST['mxti_ziel'] && function_exists( 'mxse_url' ) ) { $u = mxse_url( array( 'k' => 'traeume' ) ); } // Import aus den Einstellungen: dorthin zurück
	wp_safe_redirect( add_query_arg( $args, $u ) . '#mxti' ); exit;
}

add_action( 'admin_post_mxti_vorschau', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_vorschau' ); if ( ! mxti_bremse( 'v', 15 ) ) { set_transient( mxti_key( get_current_user_id() ) . '_err', 'Das waren gerade viele Vorschauen. Bitte versuche es in einer Stunde noch einmal.', 300 ); mxti_back( array( 'imp' => 4 ) ); }
	$teile = array(); $fehler = array();
	foreach ( mxti_dateien_lesen() as $d ) { if ( $d['fehler'] ) { $fehler[] = $d['fehler']; continue; } $teile[] = $d; }
	$tx = (string) wp_unslash( $_POST['t'] ?? '' ); if ( '' !== trim( $tx ) ) { $teile[] = array( 'name' => '', 'text' => function_exists( 'wp_check_invalid_utf8' ) ? wp_check_invalid_utf8( $tx ) : $tx, 'warn' => array() ); }
	if ( ! $teile ) { set_transient( mxti_key( get_current_user_id() ) . '_err', $fehler ? implode( ' ', $fehler ) : 'Bitte eine Datei auswählen oder Text einfügen.', 300 ); mxti_back( array( 'imp' => 4 ) ); }
	$p = array( 'titel' => '', 'eintraege' => array(), 'warn' => $fehler ); $max = 150; $nr = 0; $titel = array();
	foreach ( $teile as $d ) {
		$q = mxti_parse( mb_substr( $d['text'], 0, 400000 ) ); $mehr = count( $teile ) > 1 && '' !== $d['name'];
		foreach ( $q['eintraege'] as $e ) { $e['nr'] = ++$nr; if ( $mehr ) { $e['label'] = $d['name'] . ' · ' . $e['label']; } $p['eintraege'][] = $e; }
		foreach ( array_merge( (array) $d['warn'], $q['warn'] ) as $w ) { $p['warn'][] = ( $mehr && false === strpos( $w, $d['name'] . ':' ) ? $d['name'] . ': ' : '' ) . $w; }
		if ( $q['titel'] ) { $titel[] = $q['titel']; }
	}
	$p['titel'] = implode( ' + ', array_slice( $titel, 0, 3 ) );
	if ( count( $p['eintraege'] ) > $max ) { $p['warn'][] = 'Es wurden mehr als ' . $max . ' Einträge erkannt. Gezeigt werden die ersten ' . $max . ' – den Rest bitte in einem zweiten Durchgang einfügen.'; $p['eintraege'] = array_slice( $p['eintraege'], 0, $max ); }
	$uid = get_current_user_id(); delete_transient( mxti_key( $uid ) . '_res' ); set_transient( mxti_key( $uid ), $p, 2 * HOUR_IN_SECONDS );
	mxti_back( array( 'imp' => 1 ) );
} );
add_action( 'admin_post_mxti_abbruch', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_abbruch' );
	delete_transient( mxti_key( get_current_user_id() ) ); delete_transient( mxti_key( get_current_user_id() ) . '_res' ); mxti_back();
} );
add_action( 'admin_post_mxti_speichern', function () {
	mxco_need_login(); if ( ! mxti_ok() ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxti_speichern' ); if ( ! mxti_bremse( 's', 30 ) ) { mxti_back(); }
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
		if ( $neu >= 400 ) { $ohne++; continue; } // pro Speichern hoechstens 400 neue Eintraege
		mxtr_seq_add( $uid, $tag, array( 'wann' => $wann, 'art' => $art, 'essenz' => (string) $e['essenz'], 'text' => (string) $e['text'], 'eindruck' => $ein ) );
		$bekannt[ $tag ][ $h ] = 1; $neu++; $tage[ $tag ] = 1;
	}
	delete_transient( mxti_key( $uid ) ); set_transient( mxti_key( $uid ) . '_res', array( 'neu' => $neu, 'akt' => $akt, 'dupl' => $dupl, 'aus' => $aus, 'ohne' => $ohne ), HOUR_IN_SECONDS );
	mxti_back( array( 'imp' => 2 ) );
} );

function mxti_panel( $uid ) {
	if ( ! mxti_ok() ) { return ''; }
	$post = esc_url( admin_url( 'admin-post.php' ) ); $p = get_transient( mxti_key( $uid ) ); $res = get_transient( mxti_key( $uid ) . '_res' );
	$offen = isset( $_GET['imp'] ) || is_array( $p ) || is_array( $res ) || get_transient( mxti_key( $uid ) . '_err' );
	$h = '<details id="mxti" class="mxk-card" style="border:2px solid #5b34d1;margin:16px 0"' . ( $offen ? ' open' : '' ) . '><summary style="cursor:pointer;font-size:20px;font-weight:800;list-style-position:inside"><span class="mxti-t">📥 Träume importieren <i class="mxti-pf" aria-hidden="true">▾</i></span><span class="mxti-h">Tippen zum Aufklappen: Träume aus einer Datei oder einem Text einfügen</span></summary><div style="margin-top:10px">';
	$err = get_transient( mxti_key( $uid ) . '_err' ); if ( $err ) { delete_transient( mxti_key( $uid ) . '_err' ); $h .= '<p style="background:#fef2f2;border:1px solid #fca5a5;border-radius:10px;padding:8px 12px">⚠️ ' . esc_html( $err ) . '</p>'; }
	if ( is_array( $res ) && ! is_array( $p ) ) {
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
		$open = ' open';
		$h .= '<details' . $open . '><summary style="cursor:pointer;font-weight:600">Träume hochladen oder einfügen</summary>'
			. '<p class="mxk-small">Tabellen (CSV, Excel, JSON): Spalten „Datum“ und „Text“, optional „Art“ und „Titel“. Notizen aus „Notizen“ kannst du auch unten als Text einfügen (die Überschrift der Notiz bitte mitkopieren).</p>'
			. '<form method="post" enctype="multipart/form-data" action="' . $post . '"><input type="hidden" name="action" value="mxti_vorschau">' . wp_nonce_field( 'mxti_vorschau', '_wpnonce', true, false )
			. '<div style="border:2px dashed #7c3aed;border-radius:14px;padding:12px 14px;margin:8px 0;background:#faf8ff"><p style="margin:0 0 6px"><b>📤 Hier hochladen</b> <span class="mxk-small">(auch mehrere Dateien auf einmal)</span></p><input type="file" name="datei[]" multiple accept=".txt,.md,.csv,.xlsx,.docx,.odt,.rtf,.html,.htm,.json,.pdf" style="max-width:100%"><p class="mxk-small" style="margin:8px 0 0">Möglich: ' . esc_html( mxti_formate() ) . '. PDF nur mit auswählbarem Text (keine Scans oder Fotos).</p></div>'
			. '<p class="mxk-small" style="margin:6px 0">So wird gespeichert: Jeder Eintrag kommt unter sein Datum (Tag oder Monat, z. B. „17.10.2026“ oder „Juni 2026“). Mehrere Träume am selben Tag bleiben getrennte Einträge. „Szene 1“, „Traum 2“ oder „Sequenz 3“ werden als Sequenzen im selben Eintrag gespeichert. Vorher siehst du eine Vorschau.</p>'
			. '<p class="mxk-small" style="margin:8px 0 4px">…oder Text einfügen:</p>'
			. '<textarea name="t" rows="10" placeholder="Träume 2026&#10;&#10;17.10.2026&#10;Ich liege bei …" style="width:100%;box-sizing:border-box"></textarea>'
			. '<p><button type="submit" class="mxk-btn">Vorschau erstellen</button></p></form>'
			. '<p class="mxk-small" style="margin:8px 0 0">🔒 <b>Alles privat:</b> Nur du siehst deine Träume. Sie erscheinen in keiner Statistik und für niemanden im BaseCamp. Die Datei selbst wird nicht aufbewahrt, gespeichert wird nur, was du in der Vorschau bestätigst.</p></details>';
	}
	return $h . '</div></details>';
}
