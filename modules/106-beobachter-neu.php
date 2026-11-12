<?php
/**
 * Matrixxer Core: Beobachter, neue Ansicht (Funktionen mxbn_, Oberfläche mxbn-). Test, zuerst nur Administratoren.
 *
 * Drei Reiter statt Reiter plus Unterreiter, alles auf einer Seite, nur zum Antippen, gespeichert wird sofort:
 *   Jetzt     – wer ist am Steuer, Aspektwechsel mit einem Tipp, „Wann hast du es bemerkt?“ (Beobachter-Lücke), Tagesband, Reality Switch, Traumzeichen
 *   Mein Rad  – der Beobachter in der Mitte, die Aspekte außen (Größe = wie oft am Steuer), Profil je Aspekt mit Stufe (fremd, erkannt, versöhnt, geführt),
 *               darin seine Trigger, Glaubenssätze und Gespräche
 *   Mein Weg  – die Kurve vom Mitspieler zum Beobachter, Zahlen, Wege zu Verlauf, Auswertung, Wissen, Werkzeugen und Deep Dive
 *
 * Die Daten bleiben, wo sie sind (modules/88-beobachter.php): Einträge in user_meta mxbo_e, Start-Aspekt mxbo_j/mxbo_js, Trigger im Logbuch (trig),
 * Glaubenssätze mxbo_gs, Gespräche mxbo_v, Oberaspekt-Zuordnung mxoa_map. Neu sind nur: das Feld „bl“ am Aspektwechsel (danach, mitten, davor)
 * und user_meta mxbn_p (je Aspekt: Stufe und Steckbrief).
 * Die bisherige Ansicht bleibt mit ?alt=1 (oder ?tab=…) erreichbar. Für alle freischalten: Option mxbn_alle auf 1 setzen.
 */
defined( 'ABSPATH' ) || exit;

function mxbn_ok() {
	return is_user_logged_in() && function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_aspekte' ) && ( current_user_can( 'manage_options' ) || '1' === (string) get_option( 'mxbn_alle', '0' ) );
}
function mxbn_aktiv() { return mxbn_ok() && empty( $_GET['alt'] ) && empty( $_GET['tab'] ); }
function mxbn_url( $a = array() ) { return function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'beobachter' ) + $a ) : home_url( '/community/?ansicht=beobachter' ); }
function mxbn_stufen() { return array( 'fremd', 'erkannt', 'versöhnt', 'geführt' ); }
function mxbn_luecken() { return array( 'danach' => 'Danach', 'mitten' => 'Mittendrin', 'davor' => 'Davor' ); }
function mxbn_ist_beob( $w ) { $w = (string) $w; return false !== mb_stripos( $w, 'beobachter' ) || false !== mb_stripos( $w, 'wahres selbst' ) || 0 === mb_strpos( $w, '👁' ); }
function mxbn_map( $uid ) { $m = get_user_meta( $uid, 'mxoa_map', true ); return is_array( $m ) ? $m : array(); }
// Oberaspekt eines Namens (eigene Namen werden über die gemerkte Zuordnung zusammengefasst), der Beobachter steht für sich
function mxbn_ober( $w, $map ) { $w = trim( (string) $w ); if ( '' === $w ) { return ''; } if ( mxbn_ist_beob( $w ) ) { return 'Beobachter'; } return function_exists( 'mxbo_ober' ) ? (string) mxbo_ober( $w, $map ) : $w; }
function mxbn_profile( $uid ) { $p = get_user_meta( $uid, 'mxbn_p', true ); return is_array( $p ) ? $p : array(); }
function mxbn_felder() { return array( 'stimme' => 'Stimme und Haltung', 'will' => 'Was er will', 'kostet' => 'Was er mich kostet', 'braucht' => 'Was er braucht' ); }

// Die häufigsten eigenen Aspekte zuerst (höchstens 6), der Rest hinter „Alle“; der Beobachter hat seinen festen Platz
function mxbn_aspekte( $uid ) {
	$std = array_values( (array) mxbo_aspekte() ); $z = array(); $ab = time() - 120 * DAY_IN_SECONDS;
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		$w = is_array( $x ) ? trim( (string) ( $x['w'] ?? '' ) ) : '';
		if ( '' !== $w && 'a' === ( $x['k'] ?? '' ) && (int) ( $x['ts'] ?? 0 ) >= $ab && ! mxbn_ist_beob( $w ) ) { $z[ $w ] = ( $z[ $w ] ?? 0 ) + 1; }
	}
	arsort( $z ); $eig = array_map( 'strval', array_keys( $z ) ); $top = array_slice( $eig, 0, 6 );
	foreach ( $std as $a ) { if ( count( $top ) >= 6 ) { break; } if ( ! in_array( $a, $top, true ) ) { $top[] = $a; } }
	$rest = array(); foreach ( array_merge( array_slice( $eig, 6 ), $std ) as $a ) { if ( ! in_array( $a, $top, true ) && ! in_array( $a, $rest, true ) ) { $rest[] = $a; } }
	return array( $top, $rest );
}
// Welche Aspektwechsel haben schon einen Trigger (Verknüpfung „aid“ im Trigger)
function mxbn_trigger_aids() {
	$o = array(); if ( ! function_exists( 'mxbo_t_alle' ) ) { return $o; }
	foreach ( (array) mxbo_t_alle() as $t ) { $a = (string) ( $t['t']['aid'] ?? '' ); if ( '' !== $a ) { $o[ $a ] = 1; } }
	return $o;
}
// Reiter „Jetzt“: alles von heute
function mxbn_jetzt( $uid ) {
	$heute = mxbo_tag( time() ); $map = mxbn_map( $uid ); $aids = mxbn_trigger_aids(); $e = array(); $rs = 0; $tz = 0; $lm = 0; $lg = 0;
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) || mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== $heute ) { continue; } $k = (string) ( $x['k'] ?? '' );
		if ( 's' === $k ) { $rs++; } elseif ( 't' === $k ) { $tz++; }
		elseif ( 'a' === $k && '' !== trim( (string) ( $x['w'] ?? '' ) ) ) {
			$bl = isset( mxbn_luecken()[ (string) ( $x['bl'] ?? '' ) ] ) ? (string) $x['bl'] : ''; if ( '' !== $bl ) { $lg++; if ( 'danach' !== $bl ) { $lm++; } }
			$e[] = array( 'id' => (string) ( $x['id'] ?? '' ), 'ts' => (int) $x['ts'], 'z' => wp_date( 'H:i', (int) $x['ts'] ), 'w' => (string) $x['w'], 'ob' => mxbn_ober( $x['w'], $map ), 'bl' => $bl,
				'art' => (string) ( $x['art'] ?? '' ), 't' => (string) ( $x['t'] ?? '' ), 'o' => (string) ( $x['o'] ?? '' ), 'tr' => isset( $aids[ (string) ( $x['id'] ?? '' ) ] ) );
		}
	}
	usort( $e, function ( $p, $q ) { return $p['ts'] - $q['ts']; } );
	$st = function_exists( 'mxbo_start_heute' ) ? mxbo_start_heute( $uid ) : null;
	$start = is_array( $st ) && '' !== (string) ( $st['w'] ?? '' ) ? array( 'w' => (string) $st['w'], 'ob' => mxbn_ober( $st['w'], $map ), 'ts' => (int) ( $st['ts'] ?? 0 ), 'z' => wp_date( 'H:i', (int) ( $st['ts'] ?? 0 ) ) ) : null;
	return array( 'start' => $start, 'e' => $e, 'rs' => $rs, 'tz' => $tz, 'lu' => array( $lm, $lg ), 'now' => time() );
}
// Reiter „Mein Rad“: je Oberaspekt, wie oft am Steuer (alle und letzte 90 Tage), Trigger, Glaubenssätze, Gespräche, Stufe
function mxbn_rad( $uid ) {
	$map = mxbn_map( $uid ); $ab = time() - 90 * DAY_IN_SECONDS; $a = array(); $beob = 0;
	$neu = function ( $n ) use ( &$a ) { if ( ! isset( $a[ $n ] ) ) { $a[ $n ] = array( 'name' => $n, 'n' => 0, 'n90' => 0, 'trig' => 0, 'gs' => 0, 'gesp' => 0 ); } };
	foreach ( (array) mxbo_aspekte() as $s ) { $neu( (string) $s ); }
	$zaehl = function ( $w, $ts ) use ( &$a, &$beob, $map, $ab, $neu ) { $ob = mxbn_ober( $w, $map ); if ( '' === $ob ) { return; } if ( 'Beobachter' === $ob ) { $beob++; return; } $neu( $ob ); $a[ $ob ]['n']++; if ( (int) $ts >= $ab ) { $a[ $ob ]['n90']++; } };
	foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && 'a' === ( $x['k'] ?? '' ) ) { $zaehl( $x['w'] ?? '', $x['ts'] ?? 0 ); } }
	if ( function_exists( 'mxbo_starts' ) ) { foreach ( (array) mxbo_starts( $uid ) as $x ) { if ( is_array( $x ) ) { $zaehl( $x['w'] ?? '', $x['ts'] ?? 0 ); } } }
	if ( function_exists( 'mxbo_t_alle' ) ) { foreach ( (array) mxbo_t_alle() as $t ) { $ob = mxbn_ober( $t['t']['asp'] ?? '', $map ); if ( '' !== $ob && 'Beobachter' !== $ob ) { $neu( $ob ); $a[ $ob ]['trig']++; } } }
	foreach ( array( 'mxbo_gs' => 'gs', 'mxbo_v' => 'gesp' ) as $mk => $f ) {
		foreach ( (array) get_user_meta( $uid, $mk, true ) as $x ) { $ob = is_array( $x ) ? mxbn_ober( $x['w'] ?? '', $map ) : ''; if ( '' !== $ob && 'Beobachter' !== $ob ) { $neu( $ob ); $a[ $ob ][ $f ]++; } }
	}
	$pr = mxbn_profile( $uid );
	foreach ( $a as $n => $x ) { $s = $pr[ $n ]['stufe'] ?? null; $a[ $n ]['stufe'] = null !== $s ? max( 0, min( 3, (int) $s ) ) : ( $x['n'] > 0 || $x['trig'] > 0 || $x['gs'] > 0 || $x['gesp'] > 0 ? 1 : 0 ); }
	$l = array_values( $a ); usort( $l, function ( $p, $q ) { return ( $q['n90'] - $p['n90'] ) ?: ( ( $q['n'] - $p['n'] ) ?: ( ( $q['trig'] + $q['gs'] ) - ( $p['trig'] + $p['gs'] ) ) ); } );
	return array( 'l' => $l, 'beob' => $beob );
}
// Profil eines Aspekts: wann er auftaucht, Unteraspekte, letzte Trigger, Glaubenssätze, Gespräche, Steckbrief
function mxbn_profil( $uid, $name ) {
	$map = mxbn_map( $uid ); $un = array(); $ort = array(); $zeit = array( 'Morgens' => 0, 'Mittags' => 0, 'Abends' => 0, 'Nachts' => 0 ); $n = 0;
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) || 'a' !== ( $x['k'] ?? '' ) || mxbn_ober( $x['w'] ?? '', $map ) !== $name ) { continue; } $n++;
		$w = trim( (string) $x['w'] ); if ( $w !== $name ) { $un[ $w ] = ( $un[ $w ] ?? 0 ) + 1; }
		foreach ( function_exists( 'mxbo_sit_teile' ) ? mxbo_sit_teile( $x['o'] ?? '' ) : array() as $o ) { $ort[ $o ] = ( $ort[ $o ] ?? 0 ) + 1; }
		$h = (int) wp_date( 'G', (int) $x['ts'] ); $zeit[ $h < 5 ? 'Nachts' : ( $h < 11 ? 'Morgens' : ( $h < 17 ? 'Mittags' : ( $h < 23 ? 'Abends' : 'Nachts' ) ) ) ]++;
	}
	if ( function_exists( 'mxbo_starts' ) ) { foreach ( (array) mxbo_starts( $uid ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $name ) { $n++; } } } // Start-Aspekte zählen wie im Rad mit
	arsort( $un ); arsort( $ort ); arsort( $zeit ); $tr = array(); $gs = array(); $ge = array();
	if ( function_exists( 'mxbo_t_alle' ) ) {
		foreach ( (array) mxbo_t_alle() as $t ) { if ( mxbn_ober( $t['t']['asp'] ?? '', $map ) === $name ) { $tr[] = array( 'd' => wp_date( 'j.n.', strtotime( $t['d'] . ' 12:00:00' ) ), 'was' => (string) ( $t['t']['was'] ?? '' ), 'st' => (int) ( $t['t']['st'] ?? 0 ) ); } }
	}
	foreach ( array_reverse( (array) get_user_meta( $uid, 'mxbo_gs', true ) ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $name ) { $gs[] = array( 't' => (string) ( $x['t'] ?? '' ), 'n' => (string) ( $x['n'] ?? '' ) ); } }
	foreach ( array_reverse( (array) get_user_meta( $uid, 'mxbo_v', true ) ) as $x ) { if ( is_array( $x ) && mxbn_ober( $x['w'] ?? '', $map ) === $name ) { $ge[] = array( 'd' => wp_date( 'j.n.Y', (int) ( $x['ts'] ?? 0 ) ), 'was' => (string) ( $x['was'] ?? '' ) ); } }
	$p = mxbn_profile( $uid )[ $name ] ?? array(); $fe = array(); foreach ( mxbn_felder() as $k => $l ) { $fe[ $k ] = (string) ( $p[ $k ] ?? '' ); }
	return array( 'name' => $name, 'n' => $n, 'unter' => array_slice( array_keys( $un ), 0, 8 ), 'orte' => array_slice( array_keys( $ort ), 0, 3 ), 'zeit' => $n ? (string) array_key_first( $zeit ) : '',
		'trig' => array_slice( $tr, 0, 3 ), 'trn' => count( $tr ), 'gs' => array_slice( $gs, 0, 3 ), 'gsn' => count( $gs ), 'gesp' => array_slice( $ge, 0, 2 ), 'gen' => count( $ge ), 'f' => $fe );
}
// Reiter „Mein Weg“: Beobachter-Lücke je Woche (letzte 8 Wochen) und Zahlen
function mxbn_weg( $uid ) {
	$wo = array(); $mo = strtotime( 'monday this week', strtotime( wp_date( 'Y-m-d' ) . ' 12:00:00' ) );
	for ( $i = 7; $i >= 0; $i-- ) { $t = $mo - $i * 7 * DAY_IN_SECONDS; $wo[ gmdate( 'Y-m-d', $t ) ] = array( 'l' => gmdate( 'j.n.', $t ), 'danach' => 0, 'mitten' => 0, 'davor' => 0, 'ohne' => 0 ); }
	$z = array( 'a' => 0, 's' => 0, 't' => 0 );
	foreach ( (array) mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) ) { continue; } $k = (string) ( $x['k'] ?? '' ); if ( isset( $z[ $k ] ) ) { $z[ $k ]++; } if ( 'a' !== $k ) { continue; }
		$w = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( mxbo_tag( (int) $x['ts'] ) . ' 12:00:00' ) ) ); if ( ! isset( $wo[ $w ] ) ) { continue; }
		$bl = (string) ( $x['bl'] ?? '' ); $wo[ $w ][ isset( mxbn_luecken()[ $bl ] ) ? $bl : 'ohne' ]++;
	}
	$st = array( 0, 0, 0, 0 ); foreach ( mxbn_rad( $uid )['l'] as $r ) { $st[ (int) $r['stufe'] ]++; }
	return array( 'wo' => array_values( $wo ), 'z' => $z, 'trig' => function_exists( 'mxbo_t_alle' ) ? count( (array) mxbo_t_alle() ) : 0, 'gs' => count( (array) get_user_meta( $uid, 'mxbo_gs', true ) ?: array() ),
		'gesp' => count( (array) get_user_meta( $uid, 'mxbo_v', true ) ?: array() ), 'st' => $st );
}

// ---------------------------------------------------------------------------
// Speichern (ein Aufruf je Tipp), nur eigene Daten
// ---------------------------------------------------------------------------
function mxbn_text( $k, $n ) { return mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, $n ); }
function mxbn_heute_voll( $uid ) { $h = mxbo_tag( time() ); $n = 0; foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) === $h ) { $n++; } } return $n >= 150; }
add_action( 'wp_ajax_mxbn', function () {
	check_ajax_referer( 'mxbn', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxbn_ok() ) { wp_send_json_error( 'Diese Ansicht ist gerade nicht verfügbar.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $r = array();
	if ( 'rad' === $o ) { wp_send_json_success( array( 'rad' => mxbn_rad( $uid ) ) ); }
	if ( 'weg' === $o ) { wp_send_json_success( array( 'weg' => mxbn_weg( $uid ) ) ); }
	if ( 'profil' === $o ) { $nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); if ( '' === $nm ) { wp_send_json_error(); } wp_send_json_success( array( 'p' => mxbn_profil( $uid, $nm ) ) ); }
	if ( 'psave' === $o ) { // Stufe und Steckbrief eines Aspekts
		$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); if ( '' === $nm ) { wp_send_json_error(); }
		$p = mxbn_profile( $uid ); $x = isset( $p[ $nm ] ) && is_array( $p[ $nm ] ) ? $p[ $nm ] : array();
		if ( isset( $_POST['stufe'] ) ) { $x['stufe'] = max( 0, min( 3, (int) $_POST['stufe'] ) ); }
		foreach ( mxbn_felder() as $k => $l ) { if ( isset( $_POST[ $k ] ) ) { $v = mxbn_text( $k, 400 ); if ( '' !== $v ) { $x[ $k ] = $v; } else { unset( $x[ $k ] ); } } }
		$p[ $nm ] = $x; update_user_meta( $uid, 'mxbn_p', array_slice( $p, -200, null, true ) );
		wp_send_json_success( array( 'rad' => mxbn_rad( $uid ) ) );
	}
	if ( 'start' === $o || 'a' === $o ) { // Start-Aspekt des Tages oder Aspektwechsel: ein Tipp
		$w = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ); if ( '' === $w ) { wp_send_json_error( 'Bitte tippe einen Aspekt an oder schreib einen auf.' ); }
		if ( 'start' === $o ) {
			update_user_meta( $uid, 'mxbo_j', array( 'w' => $w, 'ts' => time() ) );
			$sj = array_values( array_filter( (array) mxbo_starts( $uid ), function ( $x ) { return mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== mxbo_tag( time() ); } ) ); $sj[] = array( 'w' => $w, 'ts' => time() ); update_user_meta( $uid, 'mxbo_js', array_slice( $sj, -400 ) );
		} else {
			if ( mxbn_heute_voll( $uid ) ) { wp_send_json_error( 'Für heute reicht es. Bis morgen!' ); }
			$e = mxbo_alle( $uid ); $r['id'] = substr( md5( $uid . microtime() ), 0, 10 ); $e[] = array( 'id' => $r['id'], 'ts' => time(), 'k' => 'a', 'w' => $w, 't' => '', 'o' => '' ); mxbo_speichern( $uid, $e );
		}
		if ( ! mxbn_ist_beob( $w ) && function_exists( 'mxbo_oa_auto' ) ) { mxbo_oa_auto( $uid, $w ); } // eigener Name: einem Oberaspekt zuordnen (wie in der bisherigen Ansicht)
	} elseif ( 'u' === $o ) { // Einzelheiten zu einem Aspektwechsel
		$e = mxbo_alle( $uid ); $ix = -1; foreach ( $e as $i => $x ) { if ( is_array( $x ) && ( $x['id'] ?? '' ) === $id && 'a' === ( $x['k'] ?? '' ) ) { $ix = $i; break; } }
		if ( '' === $id || $ix < 0 ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); }
		if ( isset( $_POST['bl'] ) ) { $bl = sanitize_key( wp_unslash( $_POST['bl'] ) ); if ( isset( mxbn_luecken()[ $bl ] ) ) { $e[ $ix ]['bl'] = $bl; } else { unset( $e[ $ix ]['bl'] ); } }
		if ( isset( $_POST['art'] ) ) { $art = sanitize_key( wp_unslash( $_POST['art'] ) ); if ( in_array( $art, array( 'rolle', 'ausgeloest' ), true ) ) { $e[ $ix ]['art'] = $art; } else { unset( $e[ $ix ]['art'] ); } }
		if ( isset( $_POST['t'] ) ) { $e[ $ix ]['t'] = mxbn_text( 't', 1000 ); }
		if ( isset( $_POST['ort'] ) ) { $e[ $ix ]['o'] = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['ort'] ) ) ), 0, 300 ); }
		mxbo_speichern( $uid, $e ); $neu = $e[ $ix ]; $tw = mxbn_text( 'tw', 600 );
		if ( 'ausgeloest' === ( $neu['art'] ?? '' ) && '' !== $tw && function_exists( 'mxbo_t_speichern' ) && function_exists( 'mxbo_t_ok' ) && mxbo_t_ok() && ! isset( mxbn_trigger_aids()[ $id ] ) ) {
			$beob = mxbn_ist_beob( $neu['w'] ); $st = (string) (int) ( $_POST['st'] ?? 0 );
			$rt = mxbo_t_speichern( $uid, wp_date( 'Y-m-d', (int) $neu['ts'] ), wp_date( 'H:i', (int) $neu['ts'] ), $tw, (string) ( $neu['o'] ?? '' ), '', '', $beob ? '' : (string) $neu['w'], $st, '', $beob ? array() : array( 'aid' => $id ) );
			if ( ! $rt[0] ) { wp_send_json_error( (string) $rt[1] ); }
			// Der Trigger-Abgleich schreibt Zeit und Notiz des Wechsels neu: Zeitpunkt, Notiz und Angaben von eben bleiben erhalten
			$e = mxbo_alle( $uid ); foreach ( $e as $i => $x ) { if ( is_array( $x ) && ( $x['id'] ?? '' ) === $id ) { $e[ $i ] = array_merge( $x, array( 'ts' => $neu['ts'], 'art' => 'ausgeloest', 'o' => (string) ( $neu['o'] ?? '' ) ), '' !== (string) ( $neu['t'] ?? '' ) ? array( 't' => $neu['t'] ) : array(), isset( $neu['bl'] ) ? array( 'bl' => $neu['bl'] ) : array() ); } }
			mxbo_speichern( $uid, $e );
		}
	} elseif ( 'd' === $o ) { // Eintrag löschen
		if ( isset( mxbn_trigger_aids()[ $id ] ) ) { wp_send_json_error( 'Zu diesem Wechsel gehört ein Trigger. Lösche ihn bitte in der bisherigen Ansicht bei den Triggern.' ); }
		$e = array(); $weg = false; foreach ( mxbo_alle( $uid ) as $x ) { if ( '' !== $id && is_array( $x ) && ( $x['id'] ?? '' ) === $id ) { $weg = true; continue; } $e[] = $x; }
		if ( ! $weg ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } mxbo_speichern( $uid, $e );
	} elseif ( 's' === $o || 't' === $o ) { // Reality Switch oder Traumzeichen im Alltag
		$w = 's' === $o ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ) : ''; $tx = mxbn_text( 't', 1000 );
		if ( '' === $w && '' === $tx ) { wp_send_json_error( 's' === $o ? 'Bitte tippe an, was anders war, oder schreib es auf.' : 'Bitte schreib auf, was ungewöhnlich war.' ); }
		if ( mxbn_heute_voll( $uid ) ) { wp_send_json_error( 'Für heute reicht es. Bis morgen!' ); }
		$e = mxbo_alle( $uid ); $e[] = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 'k' => $o, 'w' => $w, 't' => $tx, 'o' => '' ); mxbo_speichern( $uid, $e );
	} else { wp_send_json_error(); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( $r + array( 'j' => mxbn_jetzt( $uid ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche
// ---------------------------------------------------------------------------
function mxbn_html() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	list( $top, $rest ) = mxbn_aspekte( $uid ); $sit = array();
	if ( function_exists( 'mxbo_sit_gruppen' ) ) { foreach ( (array) mxbo_sit_gruppen() as $n => $g ) { $sit[] = array( (string) $n, array_values( (array) ( $g[1] ?? array() ) ) ); } }
	$cfg = array( 'n' => wp_create_nonce( 'mxbn' ), 'u' => admin_url( 'admin-ajax.php' ), 'j' => mxbn_jetzt( $uid ), 'top' => $top, 'rest' => $rest, 'std' => array_values( (array) mxbo_aspekte() ), 'sit' => $sit,
		'spr' => function_exists( 'mxbo_sprung_arten' ) ? array_values( (array) mxbo_sprung_arten() ) : array(), 'stufen' => mxbn_stufen(), 'lu' => mxbn_luecken(), 'felder' => mxbn_felder(),
		'alt' => mxbn_url( array( 'alt' => 1 ) ), 'dd' => function_exists( 'mxdk_ok' ) && mxdk_ok() ? 1 : 0 );
	return mxbn_css() . '<div class="mxbn" id="mxbn" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '"><div class="mxbn-kopf"><h2>🎭 Beobachter</h2><a class="mxbn-buch" href="' . esc_url( mxbn_url( array( 'alt' => 1, 'tab' => 'wissen' ) ) ) . '" aria-label="Wissen">📖</a></div>'
		. '<p class="mxbn-leit">⭐ Die Aspekte-Übung ist der Grundstein. Alles andere baut darauf auf.</p>'
		. '<div class="mxbn-tabs" role="tablist"><button type="button" class="on" data-t="jetzt">Jetzt</button><button type="button" data-t="rad">Mein Rad</button><button type="button" data-t="weg">Mein Weg</button></div>'
		. '<div class="mxbn-pane" id="mxbn-pane"></div><p class="mxbn-fuss">🔒 Deine Einträge siehst nur du. <a href="' . esc_url( mxbn_url( array( 'alt' => 1 ) ) ) . '">Bisherige Ansicht</a></p></div>' . mxbn_js();
}
// Bisherige Ansicht: oben ein Weg zurück in die neue
function mxbn_alt_leiste() { return '<p style="margin:0 0 10px"><a href="' . esc_url( mxbn_url() ) . '" style="display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border-radius:999px;border:1.5px solid #cdbfff;background:#fff;color:#4b2fd0;font-weight:700;font-size:14px;text-decoration:none">← Zur neuen Ansicht</a></p>'; }

function mxbn_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>' . <<<'CSS'
.mxbn{max-width:760px;margin:0 auto 14px;color:#14112b;font-size:16px;line-height:1.4}.mxbn *,.mxbn-sh *{box-sizing:border-box}.mxbn [hidden],.mxbn-sh [hidden]{display:none!important}
.mxbn button,.mxbn-sh button{font-family:inherit;text-transform:none;letter-spacing:0;line-height:1.2;margin:0;box-shadow:none;-webkit-tap-highlight-color:transparent}
.mxbn-kopf{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 4px}.mxbn .mxbn-kopf h2{margin:0;padding:0;font-size:24px;font-weight:800;color:#14112b;text-transform:none;letter-spacing:0}
.mxbn .mxbn-buch{display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;font-size:20px;text-decoration:none!important}
.mxbn-leit{margin:0 0 12px;font-size:13.5px;font-weight:700;color:#4b2fd0}
.mxbn-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;margin:0 0 14px;padding:4px;border-radius:16px;background:#ece8fb}
.mxbn .mxbn-tabs button{min-height:46px;padding:0 6px;border:0;border-radius:12px;background:transparent;color:#4a3c8f;font-size:15px;font-weight:800;cursor:pointer}.mxbn .mxbn-tabs button.on{background:#2a1670;color:#f3d27a}
.mxbn-karte{margin:0 0 12px;padding:14px;border-radius:18px;background:#fff;border:1px solid #e3ddf7}.mxbn-lade{padding:30px 0;text-align:center;color:#6a6585}
.mxbn-kt{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxbn-kt small{font-size:12.5px;font-weight:700;color:#4b2fd0;white-space:nowrap}
.mxbn-steuer{display:flex;align-items:center;gap:14px;margin:0 0 12px;padding:16px;border-radius:18px;background:linear-gradient(120deg,#2a1670,#4b2fd0);color:#fff}.mxbn-steuer.beob{background:linear-gradient(120deg,#0f5f2c,#1a9a4a)}
.mxbn-steuer i{display:flex;align-items:center;justify-content:center;flex:0 0 auto;width:58px;height:58px;border-radius:50%;background:rgba(255,255,255,.16);font-style:normal;font-size:28px;font-weight:800}
.mxbn-steuer small{display:block;font-size:12.5px;font-weight:700;color:#f3d27a}.mxbn-steuer b{display:block;font-size:22px;font-weight:800;line-height:1.2;color:#fff}.mxbn-steuer span span{display:block;margin-top:2px;font-size:13px;color:#e6dcff}
.mxbn-bar{display:flex;height:22px;border-radius:99px;overflow:hidden;background:#e0d9f7}.mxbn-bar i{display:block;min-width:6px;height:100%}
.mxbn-bz{display:flex;justify-content:space-between;margin:5px 0 8px;font-size:11.5px;color:#6a6585}
.mxbn-leg{display:flex;flex-wrap:wrap;gap:4px 12px;font-size:12.5px;font-weight:700;color:#3b3660}.mxbn-leg span{display:inline-flex;align-items:center;gap:5px}.mxbn-leg i{display:block;width:10px;height:10px;border-radius:3px}
.mxbn-liste{display:grid;gap:6px;margin:12px 0 0}
.mxbn .mxbn-z{display:grid;grid-template-columns:44px minmax(0,1fr) auto;align-items:center;gap:8px;width:100%;min-height:48px;padding:6px 10px;border-radius:14px;border:1px solid #e3ddf7;background:#faf9fe;color:#14112b;font-size:14.5px;text-align:left;cursor:pointer}
.mxbn-z .zt{font-size:12.5px;font-weight:700;color:#6a6585}.mxbn-z b{font-weight:800;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbn-z .st{cursor:default}
.mxbn-pl{display:inline-flex;align-items:center;min-height:26px;padding:0 9px;border-radius:99px;font-size:11.5px;font-weight:800;white-space:nowrap;background:#ece5ff;color:#4b2fd0}.mxbn-pl.davor{background:#e8f7ec;color:#17692f}.mxbn-pl.mitten{background:#fbf0d2;color:#7a5600}.mxbn-pl.leer{background:transparent;border:1.5px dashed #cdbfff;color:#6a6585}
.mxbn-frage{margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxbn-frage small{display:block;margin-top:2px;font-size:13px;font-weight:600;color:#6a6585}
.mxbn-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 6px}
.mxbn .mxbn-ak,.mxbn-sh .mxbn-ak{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0;padding:0;border:0;background:transparent;color:#14112b;cursor:pointer}
.mxbn-ak i{display:flex;align-items:center;justify-content:center;width:60px;height:60px;border-radius:50%;border:2px solid #cdbfff;background:#fff;font-style:normal;font-size:26px;font-weight:800;line-height:1;color:#4b2fd0}
.mxbn-ak span{display:block;max-width:100%;font-size:12px;font-weight:700;line-height:1.2;text-align:center;overflow-wrap:break-word;-webkit-hyphens:auto;hyphens:auto}
.mxbn-ak.on i{border-color:#7c4dff;background:#7c4dff;color:#fff;box-shadow:0 0 0 3px rgba(124,77,255,.3)}.mxbn-ak.beob i{border-color:#1a9a4a;background:#e3f6ea}.mxbn-ak.beob.on i{background:#1a9a4a;box-shadow:0 0 0 3px rgba(26,154,74,.3)}.mxbn-akm i{border-style:dashed;color:#6a6585}
.mxbn-alle{margin:14px 0 0;padding:12px;border-radius:16px;background:#f6f4fd;border:1px solid #e3ddf7}
.mxbn-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxbn .mxbn-chip,.mxbn-sh .mxbn-chip{min-height:42px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}
.mxbn .mxbn-chip.on,.mxbn-sh .mxbn-chip.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxbn .mxbn-mehr,.mxbn-sh .mxbn-mehr{border-style:dashed;color:#6a6585}
.mxbn-ez{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;margin:12px 0 0}
.mxbn .mxbn-in,.mxbn-sh .mxbn-in,.mxbn-sh .mxbn-ta{display:block;width:100%;max-width:none;margin:0;padding:12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4;box-shadow:none}.mxbn .mxbn-in,.mxbn-sh .mxbn-in{min-height:46px;padding:0 12px}.mxbn-sh .mxbn-ta{min-height:92px;resize:vertical}
.mxbn .mxbn-in:focus,.mxbn-sh .mxbn-in:focus,.mxbn-sh .mxbn-ta:focus{outline:0;border-color:#7c4dff}
.mxbn .mxbn-pr,.mxbn-sh .mxbn-pr{min-height:48px;padding:0 16px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:15.5px;font-weight:800;cursor:pointer}.mxbn .mxbn-pr:disabled,.mxbn-sh .mxbn-pr:disabled{opacity:.6}
.mxbn .mxbn-gh,.mxbn-sh .mxbn-gh{min-height:48px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center}
.mxbn-nach{margin:0 0 12px;padding:14px;border-radius:18px;background:#e8f7ec;border:1.5px solid #7fcf98}.mxbn-nach .ok{margin:0 0 8px;font-size:14.5px;font-weight:800;color:#17692f}.mxbn-nach .mxbn-frage{margin:0 0 8px}
.mxbn-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxbn-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.mxbn .mxbn-opt,.mxbn-sh .mxbn-opt{min-height:48px;padding:6px 8px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}.mxbn .mxbn-opt.on,.mxbn-sh .mxbn-opt.on{background:#7c4dff;border-color:#7c4dff;color:#fff}
.mxbn .mxbn-kn{display:flex;flex-direction:column;align-items:flex-start;gap:2px;min-height:64px;padding:10px 14px;border-radius:16px;border:1px solid #e3ddf7;background:#fff;color:#14112b;font-size:15.5px;font-weight:800;text-align:left;cursor:pointer}.mxbn-kn small{font-size:12.5px;font-weight:700;color:#6a6585}
.mxbn-rad{display:block;width:100%;max-width:380px;height:auto;margin:0 auto}.mxbn-rad g{cursor:pointer}.mxbn-rad text{font-family:inherit;font-weight:700;fill:#14112b}
.mxbn-hin{margin:6px 0 10px;text-align:center;font-size:12.5px;color:#6a6585}
.mxbn-sl{display:flex;flex-wrap:wrap;justify-content:center;gap:6px 12px;margin:0 0 4px;font-size:12.5px;font-weight:700;color:#3b3660}.mxbn-sl span{display:inline-flex;align-items:center;gap:5px}.mxbn-sl i{display:block;width:11px;height:11px;border-radius:50%}
.mxbn .mxbn-ar{display:grid;grid-template-columns:40px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:58px;padding:8px 12px;border-radius:16px;border:1px solid #e3ddf7;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxbn-ar i{display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:#f3efff;font-style:normal;font-size:20px;font-weight:800;color:#4b2fd0}.mxbn-ar b{display:block;font-size:15px;font-weight:800}.mxbn-ar small{display:block;font-size:12.5px;color:#6a6585;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxbn-stf{display:inline-flex;align-items:center;min-height:26px;padding:0 10px;border-radius:99px;font-size:11.5px;font-weight:800;color:#fff;white-space:nowrap}
.mxbn-wo{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;align-items:end;height:140px}.mxbn-wo div{display:flex;flex-direction:column-reverse;height:100%;border-radius:8px;overflow:hidden;background:#f1eefb}.mxbn-wo i{display:block;width:100%}
.mxbn-wl{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;margin:5px 0 10px;text-align:center;font-size:10.5px;color:#6a6585}
.mxbn-zk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxbn-zk div{padding:10px 6px;border-radius:14px;background:#f6f4fd;text-align:center}.mxbn-zk b{display:block;font-size:22px;font-weight:800;color:#4b2fd0;line-height:1.1}.mxbn-zk small{display:block;margin-top:2px;font-size:12px;font-weight:700;color:#6a6585}
.mxbn-zk.v4{grid-template-columns:repeat(4,minmax(0,1fr))}
.mxbn-wege{display:grid;gap:8px}.mxbn .mxbn-weg{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:0 14px;border-radius:14px;border:1px solid #e3ddf7;background:#fff;color:#14112b!important;font-size:15px;font-weight:800;text-decoration:none!important}.mxbn-weg span{color:#7c4dff}
.mxbn-fuss{margin:14px 0 4px;text-align:center;font-size:13px;color:#6a6585}.mxbn-fuss a{color:#4b2fd0;font-weight:700}
html.mxbn-lock,html.mxbn-lock body{overflow:hidden!important}
.mxbn-sh{position:fixed;inset:0;z-index:2147483003;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62);font-size:16px;line-height:1.4;color:#14112b}
.mxbn-sc{position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:92%;background:#f5f3fb;border-radius:22px 22px 0 0}
@media(min-width:700px){.mxbn-sh{align-items:center}.mxbn-sc{border-radius:22px;max-height:88vh;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxbn-sk{display:grid;grid-template-columns:minmax(0,1fr) 44px;align-items:center;gap:8px;padding:14px 14px 8px 18px}.mxbn-sk b{display:block;font-size:19px;font-weight:800;line-height:1.25}.mxbn-sk small{display:block;margin-top:2px;font-size:13.5px;color:#6a6585}
.mxbn-sh .mxbn-x{width:44px;height:44px;padding:0;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:18px;font-weight:700;cursor:pointer}
.mxbn-sb{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:4px 18px 14px}.mxbn-lb{margin:16px 0 8px;font-size:13.5px;font-weight:800;color:#6a6585}.mxbn-sb .mxbn-lb:first-child{margin-top:4px}
.mxbn-sf{display:grid;grid-template-columns:1fr 1.5fr;gap:10px;padding:10px 16px calc(env(safe-area-inset-bottom,0px) + 14px);border-top:1px solid #e0d9f7}.mxbn-sf.ein{grid-template-columns:1fr}
.mxbn-sh .mxbn-rot{min-height:48px;padding:0 12px;border-radius:999px;border:2px solid #f1c3cf;background:#fff;color:#b4234a;font-size:15px;font-weight:800;cursor:pointer}
.mxbn-je{margin:8px 0 0;font-size:14px;font-weight:700;color:#b4234a}.mxbn-info{margin:0 0 6px;font-size:14.5px;color:#3b3660}
.mxbn-f5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;justify-items:center}.mxbn-sh .mxbn-fc{width:100%;max-width:56px;aspect-ratio:1/1;padding:0;border-radius:50%;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:20px;font-weight:800;cursor:pointer}.mxbn-sh .mxbn-fc.on{border-color:#7c4dff;background:#7c4dff;color:#fff}
.mxbn-st4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}.mxbn-sh .mxbn-sw{min-height:48px;padding:4px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:13.5px;font-weight:800;cursor:pointer}.mxbn-sh .mxbn-sw.on{color:#fff;border-color:transparent}
.mxbn-pz{margin:0 0 6px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #e3ddf7;font-size:14.5px}.mxbn-pz small{display:block;font-size:12px;font-weight:700;color:#6a6585}.mxbn-pz em{display:block;margin-top:3px;font-style:normal;color:#17692f;font-weight:700}
.mxbn-ts{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 14px);z-index:2147483004;transform:translate(-50%,-8px);width:max-content;max-width:90%;padding:9px 16px;border-radius:99px;background:#17692f;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxbn-ts.on{opacity:1;transform:translate(-50%,0)}.mxbn-ts.bad{background:#b4234a;border-radius:16px}
CSS . '</style>';
}

function mxbn_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxbn");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 var J=C.j||{e:[]},P=document.getElementById("mxbn-pane"),RAD=null,WEG=null,tab="jetzt",nach="",alleAuf=false,radAlle=false,TS=null,tt=0;
 var SF=["#b9b4cc","#e0b040","#7c4dff","#1a9a4a"],GRUEN="#1a9a4a",PAL=["#e4572e","#3a86c8","#f2b134","#6c7a89","#17a2b8","#e83e8c","#6f42c1","#fd7e14","#b565a7","#795548","#5c6bc0","#c0392b","#8d6e63","#ad1457","#1565c0","#ef6c00"];
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var alle=function(n,q,f){[].forEach.call(n.querySelectorAll(q),f)};
 var beob=function(x){x=String(x||"").toLowerCase();return x.indexOf("beobachter")>-1||x.indexOf("wahres selbst")>-1};
 var IK=[["wüt","🔥"],["ängst","😨"],["optim","☀️"],["pessim","🌧️"],["tollp","🙃"],["verlieb","💗"],["streb","📚"],["clown","🤡"],["schücht","🙈"],["lügn","🤥"],["helf","🤝"],["kontroll","🎛️"],["müd","😴"],["kind","🧸"],["chef","👔"],["partner","💞"],["beobacht","👁️"]];
 var ikon=function(x){var l=String(x||"").toLowerCase();for(var i=0;i<IK.length;i++){if(l.indexOf(IK[i][0])>-1)return IK[i][1]}return String(x||"?").charAt(0).toUpperCase()};
 var KZ={"Wütende":"Wütend","Ängstliche":"Ängstlich","Kontrollierende":"Kontrolle","Schüchterne":"Schüchtern","Verliebte":"Verliebt"};
 var nm=function(x){return String(x||"").replace(/\s*\(Oberaspekt\)$/,"")};
 var kurz=function(x){var k=String(x||"").replace(/^(Der|Die|Das)\s+/,"").replace(/\s*\(.*\)$/,"");return KZ[k]||k};
 var farbe=function(ob){if(beob(ob))return GRUEN;var i=(C.std||[]).indexOf(ob);if(i<0){i=0;for(var k=0;k<ob.length;k++)i=(i*31+ob.charCodeAt(k))%997}return PAL[i%PAL.length]};
 var toast=function(x,bad){if(!TS){TS=el("div","mxbn-ts");document.body.appendChild(TS)}TS.textContent=x;TS.className="mxbn-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){TS.className="mxbn-ts"+(bad?" bad":"")},bad?3600:1300)};
 var post=function(p,cb){var f=new FormData(),k;f.append("action","mxbn");f.append("n",C.n);for(k in p){if(p.hasOwnProperty(k))f.append(k,p[k])}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success){var d=j.data||{};if(d.j){J=d.j;RAD=null;WEG=null}if(d.rad)RAD=d.rad;cb("",d)}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)
  }).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.",null)})};
 var sav=function(p,cb,still){post(p,function(er,d){if(er)toast(er,1);else if(!still)toast("✓ Gespeichert");if(cb)cb(er,d)})};
 var karte=function(t,r){var k=el("div","mxbn-karte");if(t){var h=el("div","mxbn-kt");h.appendChild(el("span","",t));if(r)h.appendChild(el("small","",r));k.appendChild(h)}return k};
 var jetztAm=function(){var e=J.e||[];return e.length?e[e.length-1]:(J.start||null)};

 // Fenster von unten
 var blatt=function(titel,sub){var m=el("div","mxbn-sh"),c=el("div","mxbn-sc"),k=el("div","mxbn-sk"),kt=el("div",""),x=btn("mxbn-x","✕"),bd=el("div","mxbn-sb"),fu=el("div","mxbn-sf");
  kt.appendChild(el("b","",titel));if(sub)kt.appendChild(el("small","",sub));k.appendChild(kt);k.appendChild(x);c.appendChild(k);c.appendChild(bd);c.appendChild(fu);m.appendChild(c);
  var zu=function(){if(m.parentNode)m.parentNode.removeChild(m);document.documentElement.classList.remove("mxbn-lock")};
  x.setAttribute("aria-label","Schließen");x.onclick=zu;m.addEventListener("click",function(e){if(e.target===m)zu()});document.body.appendChild(m);document.documentElement.classList.add("mxbn-lock");
  return {m:m,bd:bd,fu:fu,zu:zu,kt:kt}};
 var wahl=function(liste,sel,multi,cb,max){var w=el("div","mxbn-ch"),m=null;max=max||8;
  liste.forEach(function(x,n){var b=btn("mxbn-chip"+(sel.indexOf(x)>-1?" on":""),x);if(n>=max&&sel.indexOf(x)<0)b.hidden=true;b.setAttribute("data-v",x);
   b.onclick=function(){var i=sel.indexOf(x);if(multi){if(i>-1)sel.splice(i,1);else sel.push(x)}else{sel.length=0;if(i<0)sel.push(x)}alle(w,"[data-v]",function(y){y.classList.toggle("on",sel.indexOf(y.getAttribute("data-v"))>-1)});if(cb)cb()};w.appendChild(b)});
  if(w.querySelector("[hidden]")){m=btn("mxbn-chip mxbn-mehr","Mehr …");m.onclick=function(){alle(w,"[data-v]",function(y){y.hidden=false});m.hidden=true};w.appendChild(m)}
  return w};
 var luecke=function(e,cb){var g=el("div","mxbn-g3");Object.keys(C.lu||{}).forEach(function(k){var b=btn("mxbn-opt"+(e.bl===k?" on":""),C.lu[k]);b.onclick=function(){var neu=e.bl===k?"":k;sav({o:"u",id:e.id,bl:neu},function(er){if(!er&&cb)cb()})};g.appendChild(b)});return g};

 // Einzelheiten zu einem Aspektwechsel
 var detail=function(e){var B=blatt(nm(e.w),e.z+" Uhr · Aspektwechsel"),bd=B.bd,art=e.art||"",ort=e.o?e.o.split(" · "):[],st=0,er=el("p","mxbn-je","");er.hidden=true;
  bd.appendChild(el("p","mxbn-lb","Wann hast du es bemerkt?"));var lg=el("div","mxbn-g3"),bl=e.bl||"";
  Object.keys(C.lu||{}).forEach(function(k){var b=btn("mxbn-opt"+(bl===k?" on":""),C.lu[k]);b.onclick=function(){bl=bl===k?"":k;alle(lg,"button",function(y){y.classList.toggle("on",y===b&&bl===k)})};lg.appendChild(b)});bd.appendChild(lg);
  bd.appendChild(el("p","mxbn-lb","Was war es?"));var ag=el("div","mxbn-g2"),tw=el("div",""),ta=el("textarea","mxbn-ta");ta.maxLength=600;ta.placeholder="Was hat dich getriggert?";
  [["rolle","Rolle oder Situation"],["ausgeloest","Trigger, plötzlich ausgelöst"]].forEach(function(a){var b=btn("mxbn-opt"+(art===a[0]?" on":""),a[1]);b.onclick=function(){art=art===a[0]?"":a[0];alle(ag,"button",function(y){y.classList.toggle("on",y===b&&art===a[0])});tw.hidden=art!=="ausgeloest"||e.tr};ag.appendChild(b)});bd.appendChild(ag);
  tw.appendChild(el("p","mxbn-lb","Trigger"));tw.appendChild(ta);tw.appendChild(el("p","mxbn-lb","Wie stark? (1 leicht, 5 sehr stark)"));var f5=el("div","mxbn-f5");
  [1,2,3,4,5].forEach(function(n){var b=btn("mxbn-fc",String(n));b.onclick=function(){st=st===n?0:n;alle(f5,"button",function(y){y.classList.toggle("on",y===b&&st===n)})};f5.appendChild(b)});tw.appendChild(f5);tw.hidden=art!=="ausgeloest"||e.tr;bd.appendChild(tw);
  if(e.tr)bd.appendChild(el("p","mxbn-info","⚡ Der Trigger dazu ist gespeichert. Ändern kannst du ihn in der bisherigen Ansicht bei den Triggern."));
  (C.sit||[]).forEach(function(g){bd.appendChild(el("p","mxbn-lb",g[0]+"?"));bd.appendChild(wahl(g[1],ort,true,null,6))});
  bd.appendChild(el("p","mxbn-lb","Notiz (freiwillig)"));var no=el("textarea","mxbn-ta");no.maxLength=1000;no.value=e.t||"";no.placeholder="Was hast du beobachtet?";bd.appendChild(no);bd.appendChild(er);
  var del=btn("mxbn-rot","Löschen"),ok=btn("mxbn-pr","Speichern");B.fu.appendChild(del);B.fu.appendChild(ok);
  ok.onclick=function(){var p={o:"u",id:e.id,bl:bl,art:art,t:no.value.trim(),ort:ort.join(" · ")};if(art==="ausgeloest"&&!e.tr){if(!ta.value.trim()){er.textContent="Bitte schreib kurz auf, was dich getriggert hat.";er.hidden=false;ta.focus();return}p.tw=ta.value.trim();p.st=st}
   ok.disabled=true;sav(p,function(f){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})};
  del.onclick=function(){if(del.getAttribute("data-s")!=="1"){del.setAttribute("data-s","1");del.textContent="Wirklich löschen?";return}del.disabled=true;sav({o:"d",id:e.id},function(f){del.disabled=false;if(f){er.textContent=f;er.hidden=false;return}if(nach===e.id)nach="";B.zu();zeichne()},1)}};

 // Reality Switch und Traumzeichen im Alltag
 var sprung=function(k){var rs=k==="s",B=blatt(rs?"🔀 Reality Switch":"✨ Traumzeichen im Alltag",rs?"Etwas ist plötzlich anders oder passt nicht ins Bild.":"Hier geht es darum, im Alltag luzid zu werden."),sel=[],er=el("p","mxbn-je","");er.hidden=true;
  if(rs){B.bd.appendChild(el("p","mxbn-lb","Was war anders?"));B.bd.appendChild(wahl(C.spr||[],sel,false,null,7))}
  else B.bd.appendChild(el("p","mxbn-info","Was war ungewöhnlich? Schreib es auf und lass es erst einmal unerklärt stehen."));
  B.bd.appendChild(el("p","mxbn-lb",rs?"Was ist passiert? (freiwillig)":"Was hast du bemerkt?"));var ta=el("textarea","mxbn-ta");ta.maxLength=1000;B.bd.appendChild(ta);B.bd.appendChild(er);
  var ok=btn("mxbn-pr","Speichern");B.fu.className="mxbn-sf ein";B.fu.appendChild(ok);
  ok.onclick=function(){ok.disabled=true;sav({o:k,w:sel[0]||"",t:ta.value.trim()},function(f){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})}};

 // Profil eines Aspekts
 var profil=function(name){var B=blatt(ikon(name)+" "+name,"Profil"),bd=B.bd;B.fu.className="mxbn-sf ein";bd.appendChild(el("p","mxbn-lade","Lädt …"));
  var zuB=btn("mxbn-gh","Schließen");zuB.onclick=function(){B.zu();if(tab==="rad")zeichne()};B.fu.appendChild(zuB);
  post({o:"profil",name:name},function(er,d){bd.innerHTML="";if(er||!d||!d.p){bd.appendChild(el("p","mxbn-je",er||"Das Profil lässt sich gerade nicht laden."));return}var p=d.p,r=null;((RAD||{}).l||[]).forEach(function(x){if(x.name===name)r=x});var stufe=r?r.stufe:0;
   bd.appendChild(el("p","mxbn-lb","Wo stehst du mit ihm?"));var s4=el("div","mxbn-st4");
   (C.stufen||[]).forEach(function(s,i){var b=btn("mxbn-sw"+(i===stufe?" on":""),s);if(i===stufe)b.style.background=SF[i];b.onclick=function(){sav({o:"psave",name:name,stufe:i},function(f){if(f)return;stufe=i;alle(s4,"button",function(y,n){y.classList.toggle("on",n===i);y.style.background=n===i?SF[n]:""})})};s4.appendChild(b)});bd.appendChild(s4);
   var zk=el("div","mxbn-zk v4");[[p.n,"Mal am Steuer"],[p.trn,"Trigger"],[p.gsn,"Glaubens­sätze"],[p.gen,"Gespräche"]].forEach(function(a){var z=el("div","");z.appendChild(el("b","",String(a[0])));z.appendChild(el("small","",a[1]));zk.appendChild(z)});
   bd.appendChild(el("p","mxbn-lb","In Zahlen"));bd.appendChild(zk);
   var wann=[];if(p.zeit)wann.push("meist "+p.zeit.toLowerCase());if(p.orte&&p.orte.length)wann.push(p.orte.join(", "));
   if(wann.length){bd.appendChild(el("p","mxbn-lb","Wann taucht er auf?"));bd.appendChild(el("p","mxbn-pz",wann.join(" · ")))}
   if(p.unter&&p.unter.length){bd.appendChild(el("p","mxbn-lb","Deine Namen für ihn"));bd.appendChild(el("p","mxbn-pz",p.unter.join(", ")))}
   bd.appendChild(el("p","mxbn-lb","Steckbrief (freiwillig)"));var fe={};
   Object.keys(C.felder||{}).forEach(function(k){var t=el("textarea","mxbn-ta");t.rows=2;t.style.minHeight="64px";t.style.marginBottom="8px";t.maxLength=400;t.placeholder=C.felder[k];t.value=(p.f||{})[k]||"";fe[k]=t;bd.appendChild(t)});
   var sb=btn("mxbn-pr","Steckbrief speichern");sb.style.width="100%";sb.onclick=function(){var q={o:"psave",name:name};Object.keys(fe).forEach(function(k){q[k]=fe[k].value.trim()});sb.disabled=true;sav(q,function(){sb.disabled=false})};bd.appendChild(sb);
   if(p.trig&&p.trig.length){bd.appendChild(el("p","mxbn-lb","Letzte Trigger"));p.trig.forEach(function(t){var z=el("p","mxbn-pz");z.appendChild(el("small","",t.d+(t.st?" · Stärke "+t.st:"")));z.appendChild(document.createTextNode(t.was||"ohne Text"));bd.appendChild(z)})}
   if(p.gs&&p.gs.length){bd.appendChild(el("p","mxbn-lb","Glaubenssätze"));p.gs.forEach(function(g){var z=el("p","mxbn-pz");z.appendChild(document.createTextNode("„"+g.t+"“"));if(g.n)z.appendChild(el("em","","Neu: "+g.n));bd.appendChild(z)})}
   if(p.gesp&&p.gesp.length){bd.appendChild(el("p","mxbn-lb","Gespräche mit ihm"));p.gesp.forEach(function(g){var z=el("p","mxbn-pz");z.appendChild(el("small","",g.d));z.appendChild(document.createTextNode(g.was||"Gespräch"));bd.appendChild(z)})}
   bd.appendChild(el("p","mxbn-lb","Weiter mit ihm"));var wg=el("div","mxbn-wege");
   [["Glaubenssatz festhalten","glaub"],["Gespräch mit ihm führen","fuehr"]].forEach(function(a){var l=el("a","mxbn-gh",a[0]);l.href=C.alt+"&tab=aspekte";l.onclick=function(){try{sessionStorage.setItem("mxbo_sub_aspekte",a[1])}catch(e){}};wg.appendChild(l)});
   if(C.dd){var dl=el("a","mxbn-gh","🧭 Deep Dive starten");dl.href=C.alt+"&tab=durchlauf";wg.appendChild(dl)}bd.appendChild(wg)})};

 // Reiter „Jetzt“
 var jetzt=function(){var am=jetztAm(),e=J.e||[],st=J.start;
  var s=el("div","mxbn-steuer"+(am&&beob(am.w)?" beob":"")),sx=el("span","");s.appendChild(el("i","",am?ikon(am.w):"?"));sx.appendChild(el("small","",am?"Am Steuer":"Heute"));sx.appendChild(el("b","",am?nm(am.w):"Wer ist am Steuer?"));
  sx.appendChild(el("span","",am?"seit "+am.z+" Uhr · "+(e.length===1?"1 Wechsel":e.length+" Wechsel")+" heute":"Tippe unten deinen Start-Aspekt an."));s.appendChild(sx);P.appendChild(s);
  if(nach){var ne=null;e.forEach(function(x){if(x.id===nach)ne=x});if(ne){var nk=el("div","mxbn-nach");nk.appendChild(el("p","ok","✓ Gezählt: "+nm(ne.w)+" · "+ne.z+" Uhr"));
    if(!ne.bl){nk.appendChild(el("p","mxbn-frage","Wann hast du es bemerkt?"));nk.appendChild(luecke(ne,zeichne))}
    var md=btn("mxbn-gh","Mehr dazu");md.style.cssText="margin-top:10px;width:100%";md.onclick=function(){detail(ne)};nk.appendChild(md);P.appendChild(nk)}}
  var gk=karte("",""),fr=el("p","mxbn-frage",st?"Wer ist jetzt da?":"Wer ist heute am Steuer?");fr.appendChild(el("small","",st?"Ein Tipp zählt den Wechsel.":"Dein Start-Aspekt. Ein Tipp genügt."));gk.appendChild(fr);
  var g=el("div","mxbn-g4"),al=el("div","mxbn-alle");al.hidden=!alleAuf;
  var tipp=function(x){if(am&&am.w===x){toast(kurz(x)+" ist schon am Steuer.",1);return}sav({o:st?"a":"start",w:x},function(er,d){if(er)return;nach=d&&d.id?d.id:"";zeichne();try{W.scrollIntoView({block:"start",behavior:"smooth"})}catch(z){}},!!st)};
  var kreis=function(x,kl){var b=btn("mxbn-ak"+(kl||"")+(am&&am.w===x?" on":""),"");b.appendChild(el("i","",ikon(x)));b.appendChild(el("span","",kurz(x)));b.onclick=function(){tipp(x)};return b};
  (C.top||[]).slice(0,6).forEach(function(x){g.appendChild(kreis(x))});g.appendChild(kreis("Beobachter (Oberaspekt)"," beob"));
  var ab=btn("mxbn-ak mxbn-akm","");ab.appendChild(el("i","","⋯"));ab.appendChild(el("span","","Alle"));ab.onclick=function(){alleAuf=!alleAuf;al.hidden=!alleAuf};g.appendChild(ab);gk.appendChild(g);
  var ch=el("div","mxbn-ch");(C.rest||[]).forEach(function(x){var b=btn("mxbn-chip"+(am&&am.w===x?" on":""),x);b.onclick=function(){tipp(x)};ch.appendChild(b)});al.appendChild(ch);
  var ez=el("div","mxbn-ez"),inp=el("input","mxbn-in"),ok=btn("mxbn-pr","Übernehmen");inp.type="text";inp.maxLength=60;inp.placeholder="Eigener Aspekt";ok.onclick=function(){var x=inp.value.trim();if(!x){inp.focus();return}tipp(x)};ez.appendChild(inp);ez.appendChild(ok);al.appendChild(ez);gk.appendChild(al);P.appendChild(gk);
  if(st||e.length){var lu=J.lu||[0,0],bk=karte("Wer war heute am Steuer?",lu[1]?"Im Moment bemerkt: "+lu[0]+" von "+lu[1]:""),seg=[],now=J.now||Math.floor(Date.now()/1000),pk=[];
   if(st)pk.push({w:st.w,ob:st.ob,ts:st.ts,z:st.z});e.forEach(function(x){pk.push(x)});pk.sort(function(a,b){return a.ts-b.ts});
   var von=pk[0].ts,bis=Math.max(now,von+3600),bar=el("div","mxbn-bar"),lg=el("div","mxbn-leg"),ges={};
   pk.forEach(function(x,i){var en=i+1<pk.length?pk[i+1].ts:bis,sp=el("i","");sp.style.background=farbe(x.ob);sp.style.flex=Math.max(en-x.ts,1)+" 1 0";sp.title=x.w;bar.appendChild(sp);if(!ges[x.ob]){ges[x.ob]=1;var l=el("span","");var d=el("i","");d.style.background=farbe(x.ob);l.appendChild(d);l.appendChild(document.createTextNode(kurz(x.ob)));lg.appendChild(l)}});
   var uhr=function(t){var d=new Date(t*1000);return pk[0].z&&t===von?pk[0].z:("0"+d.getHours()).slice(-2)+":"+("0"+d.getMinutes()).slice(-2)};
   bk.appendChild(bar);var bz=el("div","mxbn-bz");bz.appendChild(el("span","",pk[0].z+" Uhr"));bz.appendChild(el("span","","jetzt"));bk.appendChild(bz);bk.appendChild(lg);
   var li=el("div","mxbn-liste");if(st){var sr=el("div","mxbn-z st");sr.appendChild(el("span","zt",st.z));sr.appendChild(el("b","",ikon(st.w)+" "+nm(st.w)));sr.appendChild(el("span","mxbn-pl","Start"));li.appendChild(sr)}
   e.forEach(function(x){var r=btn("mxbn-z","");r.appendChild(el("span","zt",x.z));r.appendChild(el("b","",(x.tr||x.art==="ausgeloest"?"⚡ ":"")+ikon(x.w)+" "+nm(x.w)));r.appendChild(el("span","mxbn-pl "+(x.bl||"leer"),x.bl?C.lu[x.bl]:"Wann bemerkt?"));r.onclick=function(){detail(x)};li.appendChild(r)});
   bk.appendChild(li);P.appendChild(bk)}
  var kn=el("div","mxbn-g2");[["s","🔀 Reality Switch",J.rs],["t","✨ Traumzeichen",J.tz]].forEach(function(a){var b=btn("mxbn-kn","");b.appendChild(document.createTextNode(a[1]));b.appendChild(el("small","",a[2]?a[2]+" heute · + notieren":"+ notieren"));b.onclick=function(){sprung(a[0])};kn.appendChild(b)});P.appendChild(kn)};

 // Reiter „Mein Rad“
 var rad=function(){if(!RAD){P.appendChild(el("p","mxbn-lade","Lädt …"));post({o:"rad"},function(er,d){if(tab!=="rad")return;if(er||!d){P.innerHTML="";P.appendChild(el("p","mxbn-je",er));return}zeichne()});return}
  var l=RAD.l||[],ring=l.filter(function(x){return x.n>0||x.trig>0||x.gs>0||x.gesp>0}).slice(0,8);if(ring.length<4)ring=l.slice(0,8);
  var mx=1;ring.forEach(function(x){mx=Math.max(mx,x.n90||x.n)});var NS="http://www.w3.org/2000/svg",sv=document.createElementNS(NS,"svg"),k=karte("","");sv.setAttribute("viewBox","0 0 340 344");sv.setAttribute("class","mxbn-rad");sv.setAttribute("role","img");sv.setAttribute("aria-label","Mein Rad");
  var mk=function(t,a){var n=document.createElementNS(NS,t);for(var q in a){if(a.hasOwnProperty(q))n.setAttribute(q,a[q])}return n},tx=function(x,y,s,gr,f){var t=mk("text",{x:x,y:y,"text-anchor":"middle","font-size":gr});if(f)t.setAttribute("fill",f);t.textContent=s;return t};
  sv.appendChild(mk("circle",{cx:170,cy:164,r:116,fill:"none",stroke:"#e0d9f7","stroke-width":1.5}));
  ring.forEach(function(x,i){var w=-Math.PI/2+i*2*Math.PI/ring.length,cx=170+116*Math.cos(w),cy=164+116*Math.sin(w),r=22+14*((x.n90||x.n)/mx),g=mk("g",{tabindex:0,role:"button","aria-label":x.name});
   g.appendChild(mk("circle",{cx:cx,cy:cy,r:r,fill:"#fff",stroke:SF[x.stufe]||SF[0],"stroke-width":4}));g.appendChild(tx(cx,cy+r*0.3,ikon(x.name),r*0.85));g.appendChild(tx(cx,cy+r+13,kurz(x.name),10.5));
   g.addEventListener("click",function(){profil(x.name)});sv.appendChild(g)});
  sv.appendChild(mk("circle",{cx:170,cy:164,r:46,fill:"#e3f6ea",stroke:GRUEN,"stroke-width":3}));sv.appendChild(tx(170,160,"Beobachter",12.5,"#0f5f2c"));sv.appendChild(tx(170,177,RAD.beob?RAD.beob+" Mal am Steuer":"über allen",10,"#0f5f2c"));
  k.appendChild(sv);k.appendChild(el("p","mxbn-hin","Größe: wie oft am Steuer (90 Tage). Farbe: wo du mit ihm stehst. Tippen öffnet das Profil."));
  var sl=el("div","mxbn-sl");(C.stufen||[]).forEach(function(s,i){var a=el("span","");var d=el("i","");d.style.background=SF[i];a.appendChild(d);a.appendChild(document.createTextNode(s));sl.appendChild(a)});k.appendChild(sl);P.appendChild(k);
  var lk=karte("Meine Aspekte",""),ls=el("div","mxbn-wege"),leer=0;
  l.forEach(function(x){var b=btn("mxbn-ar",""),m=el("span",""),t=[];b.appendChild(el("i","",ikon(x.name)));m.appendChild(el("b","",x.name));if(x.n)t.push(x.n+" Mal am Steuer");if(x.trig)t.push(x.trig+" Trigger");if(x.gs)t.push(x.gs+(x.gs===1?" Glaubenssatz":" Glaubenssätze"));if(x.gesp)t.push(x.gesp+(x.gesp===1?" Gespräch":" Gespräche"));
   m.appendChild(el("small","",t.join(" · ")||"noch nicht eingetragen"));b.appendChild(m);var sf=el("span","mxbn-stf",(C.stufen||[])[x.stufe]||"");sf.style.background=SF[x.stufe]||SF[0];b.appendChild(sf);b.onclick=function(){profil(x.name)};if(!t.length&&!radAlle){b.hidden=true;leer++}ls.appendChild(b)});
  if(leer){var mb=btn("mxbn-gh",leer===1?"1 weiteren Aspekt zeigen":leer+" weitere Aspekte zeigen");mb.onclick=function(){radAlle=true;zeichne()};ls.appendChild(mb)}
  lk.appendChild(ls);P.appendChild(lk)};

 // Reiter „Mein Weg“
 var weg=function(){if(!WEG){P.appendChild(el("p","mxbn-lade","Lädt …"));post({o:"weg"},function(er,d){if(tab!=="weg")return;if(er||!d||!d.weg){P.innerHTML="";P.appendChild(el("p","mxbn-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;zeichne()});return}
  var wo=WEG.wo||[],sum=0,jetztW=wo[wo.length-1]||{danach:0,mitten:0,davor:0};wo.forEach(function(w){sum+=w.danach+w.mitten+w.davor});
  var k=karte("Vom Mitspieler zum Beobachter",sum?"diese Woche: "+(jetztW.mitten+jetztW.davor)+" von "+(jetztW.danach+jetztW.mitten+jetztW.davor)+" im Moment":"");
  if(!sum){k.appendChild(el("p","mxbn-info","Die Kurve wächst ab deinem nächsten Eintrag: Tippe nach einem Wechsel an, wann du ihn bemerkt hast (danach, mittendrin oder davor)."))}
  var gw=el("div","mxbn-wo"),gl=el("div","mxbn-wl");wo.forEach(function(w){var s=el("div",""),t=w.danach+w.mitten+w.davor;[["danach","#b9b4cc"],["mitten","#e0b040"],["davor",GRUEN]].forEach(function(a){if(!t||!w[a[0]])return;var i=el("i","");i.style.background=a[1];i.style.height=(100*w[a[0]]/t)+"%";i.title=C.lu[a[0]]+": "+w[a[0]];s.appendChild(i)});gw.appendChild(s);gl.appendChild(el("span","",w.l))});
  k.appendChild(gw);k.appendChild(gl);var lg=el("div","mxbn-sl");[["Danach","#b9b4cc"],["Mittendrin","#e0b040"],["Davor",GRUEN]].forEach(function(a){var x=el("span","");var d=el("i","");d.style.background=a[1];x.appendChild(d);x.appendChild(document.createTextNode(a[0]));lg.appendChild(x)});k.appendChild(lg);P.appendChild(k);
  var z=WEG.z||{},zk=karte("In Zahlen",""),zg=el("div","mxbn-zk");[[z.a||0,"Aspekt­wechsel"],[WEG.trig||0,"Trigger"],[WEG.gs||0,"Glaubens­sätze"],[WEG.gesp||0,"Gespräche"],[z.s||0,"Reality Switch"],[z.t||0,"Traum­zeichen"]].forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));zg.appendChild(d)});zk.appendChild(zg);P.appendChild(zk);
  var sk=karte("Mein Rad in Stufen",""),sg=el("div","mxbn-zk v4");(C.stufen||[]).forEach(function(s,i){var d=el("div","");var b=el("b","",String((WEG.st||[])[i]||0));b.style.color=i?SF[i]:"#6a6585";d.appendChild(b);d.appendChild(el("small","",s));sg.appendChild(d)});sk.appendChild(sg);P.appendChild(sk);
  var wk=karte("Mehr",""),wg=el("div","mxbn-wege");[["Alle Einträge und Verlauf","aspekte"],["Auswertung","auswertung"],["Wissen","wissen"],["Werkzeuge und Übungen","werkzeug"]].concat(C.dd?[["🧭 Deep Dive","durchlauf"]]:[]).forEach(function(a){var l=el("a","mxbn-weg",a[0]);l.href=C.alt+"&tab="+a[1];l.appendChild(el("span","","›"));wg.appendChild(l)});wk.appendChild(wg);P.appendChild(wk)};

 var zeichne=function(){P.innerHTML="";if(tab==="rad")rad();else if(tab==="weg")weg();else jetzt()};
 W.querySelector(".mxbn-tabs").addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-t]"):null;if(!b)return;tab=b.getAttribute("data-t");alle(W,".mxbn-tabs button",function(x){x.classList.toggle("on",x===b)});zeichne()});
 zeichne();
})();
JS . '</script>';
}
