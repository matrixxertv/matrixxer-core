<?php
/**
 * Seit 1.854.0: KI-Eintrag („Alles eintragen“) unten in Mein Tag.
 *
 * Die Person schreibt frei, was war (Träume, wie es ihr geht, Zyklus, Intimität, Lichtblicke, Beziehung, auch Rückblicke wie
 * „in den letzten zwei Wochen ging es mir gut“). Eine kleine, günstige KI (Haiku) sortiert das den vorhandenen Feldern zu.
 * Ablauf: Einordnen -> Vorschau (jeder Eintrag einzeln abwählbar und änderbar) -> Rückfragen mit „Weiß ich nicht“ -> Speichern.
 * Gespeichert wird erst nach der Bestätigung, und zwar in den bestehenden Speicherorten (Logbuch, Check-in, Zyklus, Traumjournal, Zähler Dankbarkeit).
 * Zeiträume (Rückblicke) füllen nur Lücken: schon vorhandene Tageseinträge bleiben. Ein einzelner Tag ersetzt den vorhandenen Wert.
 * Der Originaltext wird nicht gespeichert (nur wenn ein Tagebuch-Eintrag entsteht). Erst nur für Admins sichtbar (Option mxke_offen = 1 öffnet es für alle Angemeldeten).
 * Seit 1.855.0 (Lichtblicke immer mit Text, ungenaue Zeiträume wie „seit einigen Tagen“ werden geschätzt und als geschätzt markiert): feste Fragen der App (Lichtblicke, Startaspekt, Aspektwechsel, Reality Switch, Träume), wenn die Person sie nicht erwähnt hat; neue Arten
 * startaspekt, aspektwechsel, realityswitch; „meistens“ bei Zeiträumen fragt nach Ausnahmetagen; nach dem Eintragen „Noch etwas ergänzen“ (die Sitzung merkt sich, was schon eingetragen und gefragt ist).
 * Kosten: ein Aufruf mit kleinem Modell, höchstens 4000 Zeichen Eingabe, Tageslimit je Person (Admin 40, andere Option mxke_limit, Standard 5).
 */
defined( 'ABSPATH' ) || exit;

// Vorerst ausgeblendet (auch für Admins), nichts gelöscht. Wieder zeigen: Option mxke_zeigen auf 1.
function mxke_zeigen() { return 1 === (int) get_option( 'mxke_zeigen', 0 ); }
function mxke_ok() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || (int) get_option( 'mxke_offen', 0 ) === 1 ); }
function mxke_modell() { return (string) apply_filters( 'mxke_modell', 'claude-haiku-5-5' ); }
function mxke_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $s, 0, $n ) : substr( (string) $s, 0, $n ); }
function mxke_plus( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + (int) $n * 86400 ); }
function mxke_text( $s, $n ) { return mxke_len( trim( str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( (string) $s ) ) ), $n ); }

// Arten: Schlüssel => array( Symbol, Name )
function mxke_arten() {
	return array(
		'traum' => array( '🌙', 'Traum' ), 'stimmung' => array( '🙂', 'Stimmung' ), 'energie' => array( '⚡', 'Energie' ), 'koerper' => array( '🫀', 'Körper' ),
		'schlaf' => array( '😴', 'Schlafqualität' ), 'beziehung' => array( '💞', 'Beziehung' ), 'lust' => array( '💗', 'Lust' ),
		'periode_start' => array( '🩸', 'Periode gestartet' ), 'periode_ende' => array( '🩸', 'Periode vorbei' ), 'eisprung' => array( '🌸', 'Eisprung' ),
		'intim' => array( '💜', 'Intim gewesen' ), 'lichtblick' => array( '✨', 'Lichtblick' ), 'tagebuch' => array( '📓', 'Tagebuch' ),
		'startaspekt' => array( '🌅', 'Startaspekt' ), 'aspektwechsel' => array( '🎭', 'Aspektwechsel' ), 'realityswitch' => array( '🔀', 'Reality Switch' ),
	);
}
function mxke_skala_arten() { return array( 'stimmung', 'energie', 'koerper', 'schlaf', 'beziehung', 'lust' ); }
// Arten mit Zeitraum (von/bis): die Skalen und der Startaspekt
function mxke_bereich_arten() { return array_merge( mxke_skala_arten(), array( 'startaspekt' ) ); }
// Die fünf festen Themen, nach denen die App selbst fragt, wenn die Person sie nicht erwähnt hat (%s = Zeitbezug, zum Beispiel „heute“)
function mxke_fest() {
	return array(
		'lichtblick' => 'Was waren deine Lichtblicke %s? Schreib jeden in einem Satz, damit du ihn später wiederfindest.',
		'startaspekt' => 'Welchen Startaspekt hattest du %s? (der Aspekt, mit dem du in den Tag gestartet bist)',
		'aspektwechsel' => 'Gab es %s einen Aspektwechsel? (du bist in eine andere Rolle gewechselt) Welchen?',
		'realityswitch' => 'Gab es %s einen Reality Switch? (etwas war plötzlich anders) Was war anders?',
		'traum' => 'Hattest du %s Träume? Erzähl sie kurz.',
	);
}
// Zu welchem festen Thema gehört eine Art? (leer = zu keinem)
function mxke_thema( $typ ) { $m = array( 'lichtblick' => 'lichtblick', 'startaspekt' => 'startaspekt', 'aspektwechsel' => 'aspektwechsel', 'realityswitch' => 'realityswitch', 'traum' => 'traum' ); return $m[ $typ ] ?? ''; }
function mxke_rsarten() { $a = function_exists( 'mxbo_sprung_arten_je' ) ? (array) ( mxbo_sprung_arten_je()['s'] ?? array() ) : array(); return $a ? array_values( $a ) : array( 'Ort oder Umgebung anders', 'Mensch verhält sich fremd', 'Fremder kennt mich', 'Doppelte Szene', 'Unmöglicher Zufall', 'Déjà-vu', 'Anderes' ); }
// Zeitpunkt (Unix) für einen Tag: heute = jetzt, sonst 12:00 Uhr
function mxke_ts( $d, $heute ) {
	if ( $d === $heute ) { return time(); }
	try { return ( new DateTime( $d . ' 12:00:00', function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' ) ) )->getTimestamp(); } catch ( \Throwable $e ) { return strtotime( $d . ' 12:00:00 UTC' ); }
}
function mxke_traumarten() {
	$a = function_exists( 'mxtr_arten' ) ? (array) mxtr_arten() : array( 'traum' => 'Normaler Traum', 'praeluzid' => 'Präluzider Traum', 'klar' => 'Klartraum', 'astral' => 'Astralreise' );
	unset( $a['nichts'] ); return $a;
}
function mxke_wochentag( $d ) { $t = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ); return $t[ (int) gmdate( 'w', strtotime( $d . ' 12:00:00 UTC' ) ) ]; }

// Datum des Geräts (die Person schickt ihr Tagesdatum mit); nur zwei Tage Abweichung zur Serverzeit sind erlaubt
function mxke_heute() {
	$s = wp_date( 'Y-m-d' ); $d = isset( $_POST['heute'] ) ? sanitize_text_field( wp_unslash( $_POST['heute'] ) ) : '';
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && strtotime( $d . ' 12:00:00 UTC' ) && abs( strtotime( $d . ' 12:00:00 UTC' ) - strtotime( $s . ' 12:00:00 UTC' ) ) <= 2 * 86400 ) { return $d; }
	return $s;
}
function mxke_datum( $d, $heute ) {
	$d = (string) $d; if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) { return ''; }
	$t = strtotime( $d . ' 12:00:00 UTC' ); if ( ! $t || gmdate( 'Y-m-d', $t ) !== $d ) { return ''; }
	if ( $d > $heute || $d < mxke_plus( $heute, -400 ) ) { return ''; }
	return $d;
}
function mxke_tage( $von, $bis ) {
	$o = array(); $d = $von; $n = 0;
	while ( $d <= $bis && $n < 60 ) { $o[] = $d; $d = mxke_plus( $d, 1 ); $n++; }
	return $o;
}

// Einen Eintrag der KI (oder aus dem Formular) prüfen und säubern. Rückgabe: Eintrag oder null.
function mxke_sauber( $e, $heute ) {
	if ( ! is_array( $e ) ) { return null; }
	$typ = sanitize_key( (string) ( $e['typ'] ?? '' ) ); if ( ! isset( mxke_arten()[ $typ ] ) ) { return null; }
	$o = array( 'typ' => $typ );
	if ( 'startaspekt' === $typ ) {
		$von = mxke_datum( $e['von'] ?? ( $e['tag'] ?? '' ), $heute ); if ( '' === $von ) { return null; }
		$bis = mxke_datum( $e['bis'] ?? $von, $heute ); if ( '' === $bis ) { $bis = $von; } if ( $bis < $von ) { $t = $von; $von = $bis; $bis = $t; }
		if ( $bis > mxke_plus( $von, 59 ) ) { $bis = mxke_plus( $von, 59 ); }
		$tx = mxke_text( $e['text'] ?? '', 200 ); if ( strlen( $tx ) < 2 ) { return null; }
		return $o + array( 'von' => $von, 'bis' => $bis, 'text' => $tx );
	}
	if ( in_array( $typ, mxke_skala_arten(), true ) ) {
		$von = mxke_datum( $e['von'] ?? ( $e['tag'] ?? '' ), $heute ); if ( '' === $von ) { return null; }
		$bis = mxke_datum( $e['bis'] ?? $von, $heute ); if ( '' === $bis ) { $bis = $von; } if ( $bis < $von ) { $t = $von; $von = $bis; $bis = $t; }
		if ( $bis > mxke_plus( $von, 59 ) ) { $bis = mxke_plus( $von, 59 ); }
		$w = (int) ( $e['wert'] ?? 0 ); if ( $w < 1 || $w > 5 ) { return null; }
		$z = sanitize_key( (string) ( $e['zeit'] ?? 'beide' ) ); if ( ! in_array( $z, array( 'mittag', 'abend', 'beide' ), true ) ) { $z = 'beide'; }
		return $o + array( 'von' => $von, 'bis' => $bis, 'wert' => $w, 'zeit' => $z );
	}
	if ( 'intim' === $typ ) {
		$l = array(); foreach ( (array) ( $e['tage'] ?? ( isset( $e['tag'] ) ? array( $e['tag'] ) : array() ) ) as $d ) { $d = mxke_datum( $d, $heute ); if ( '' !== $d && ! in_array( $d, $l, true ) ) { $l[] = $d; } }
		if ( ! $l ) { return null; } sort( $l ); return $o + array( 'tage' => array_slice( $l, 0, 20 ) );
	}
	$tag = mxke_datum( $e['tag'] ?? '', $heute ); if ( '' === $tag ) { return null; } $o['tag'] = $tag;
	if ( in_array( $typ, array( 'periode_start', 'periode_ende', 'eisprung' ), true ) ) { return $o; }
	if ( 'traum' === $typ ) {
		$tx = mxke_text( $e['text'] ?? '', 5000 ); if ( strlen( $tx ) < 3 ) { return null; }
		$w = sanitize_key( (string) ( $e['wann'] ?? 'nacht' ) ); if ( ! in_array( $w, array( 'nacht', 'mittag' ), true ) ) { $w = 'nacht'; }
		$a = sanitize_key( (string) ( $e['art'] ?? 'traum' ) ); if ( ! isset( mxke_traumarten()[ $a ] ) ) { $a = 'traum'; }
		return $o + array( 'wann' => $w, 'art' => $a, 'text' => $tx );
	}
	if ( 'realityswitch' === $typ ) {
		$tx = mxke_text( $e['text'] ?? '', 1000 ); if ( strlen( $tx ) < 3 ) { return null; }
		$a = mxke_len( sanitize_text_field( (string) ( $e['art'] ?? '' ) ), 100 ); if ( ! in_array( $a, mxke_rsarten(), true ) ) { $a = 'Anderes'; }
		return $o + array( 'art' => $a, 'text' => $tx );
	}
	$tx = mxke_text( $e['text'] ?? '', in_array( $typ, array( 'lichtblick', 'aspektwechsel' ), true ) ? 200 : 5000 ); if ( strlen( $tx ) < 2 ) { return null; }
	return $o + array( 'text' => $tx );
}

// ---------------------------------------------------------------------------
// Eintragen (Probelauf = nur zählen). Rückgabe: array( neu, ersetzt, skip, fehl )
// ---------------------------------------------------------------------------
function mxke_tage_lauf( $tage, $fn, $trocken ) {
	$r = array( 'neu' => 0, 'ersetzt' => 0, 'skip' => 0, 'fehl' => '' ); $e = mxtb_eintraege(); $ue = 1 === count( $tage ); $ge = false;
	foreach ( $tage as $d ) {
		$x = isset( $e[ $d ] ) && is_array( $e[ $d ] ) ? $e[ $d ] : array(); $x += array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array() );
		if ( ! is_array( $x['f'] ) ) { $x['f'] = array(); } if ( empty( $x['ts'] ) ) { $x['ts'] = current_time( 'timestamp' ); }
		list( $x2, $st ) = $fn( $x, $ue ); $r[ $st ]++;
		if ( 'skip' !== $st ) { $e[ $d ] = $x2; $ge = true; }
	}
	if ( $ge && ! $trocken ) { mxtb_eintraege_save( $e ); }
	return $r;
}
function mxke_anwenden( $n, $trocken, $heute ) {
	$r = array( 'neu' => 0, 'ersetzt' => 0, 'skip' => 0, 'fehl' => '' ); $typ = $n['typ']; $uid = get_current_user_id();
	if ( in_array( $typ, mxke_skala_arten(), true ) ) {
		$tage = mxke_tage( $n['von'], $n['bis'] ); $w = (int) $n['wert']; $sl = 'beide' === $n['zeit'] ? array( 'mittag', 'abend' ) : array( $n['zeit'] );
		if ( function_exists( 'mxln_slots' ) ) { $sg = array_keys( mxln_slots() ); $sl = array_values( array_intersect( $sl, $sg ) ) ?: $sg; } // nur Tageszeiten, die im Logbuch eingestellt sind
		if ( 'stimmung' === $typ ) {
			if ( ! function_exists( 'mxtg_daten' ) || ! function_exists( 'mxtg_speichern' ) ) { $r['fehl'] = 'Die Stimmung ist gerade nicht erreichbar.'; return $r; }
			$g = mxtg_daten( $uid ); $ue = 1 === count( $tage ); $ge = false;
			foreach ( $tage as $d ) {
				$c = isset( $g[ $d ]['c'] ) && is_array( $g[ $d ]['c'] ) ? $g[ $d ]['c'] : array(); $neu = 0; $ers = 0;
				foreach ( $sl as $s1 ) { if ( ! empty( $c[ $s1 ]['s'] ) ) { if ( ! $ue ) { continue; } $ers++; } else { $neu++; } $c[ $s1 ] = array( 's' => $w, 't' => (string) ( $c[ $s1 ]['t'] ?? '' ) ); }
				if ( $neu || $ers ) { $e = isset( $g[ $d ] ) && is_array( $g[ $d ] ) ? $g[ $d ] : array(); $e['c'] = $c; $g[ $d ] = $e; $ge = true; $r[ $ers ? 'ersetzt' : 'neu' ]++; } else { $r['skip']++; }
			}
			if ( $ge && ! $trocken ) { mxtg_speichern( $uid, $g ); }
			return $r;
		}
		if ( ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_eintraege_save' ) || ! function_exists( 'mxln_felder' ) ) { $r['fehl'] = 'Das Logbuch ist gerade nicht erreichbar.'; return $r; }
		if ( 'energie' === $typ ) {
			return mxke_tage_lauf( $tage, function ( $x, $ue ) use ( $sl, $w ) {
				$set = array(); $ers = false;
				foreach ( $sl as $s1 ) { $k = 'en_' . $s1; if ( ! empty( $x['f'][ $k ] ) ) { if ( ! $ue ) { continue; } $ers = true; } $set[ $k ] = $w; }
				return $set ? array( mxln_felder( $x, $set ), $ers ? 'ersetzt' : 'neu' ) : array( $x, 'skip' );
			}, $trocken );
		}
		$feld = array( 'koerper' => 'ko_gesamt', 'schlaf' => 'ko_schlaf', 'beziehung' => 'be_stim', 'lust' => 'zy_lust' )[ $typ ];
		if ( in_array( $typ, array( 'koerper', 'beziehung' ), true ) ) { // Körper und Beziehung haben im Logbuch einen Wert je Tageszeit, der Tageswert ist der Durchschnitt
			return mxke_tage_lauf( $tage, function ( $x, $ue ) use ( $feld, $w, $sl ) {
				$al = array(); foreach ( array( 'morgen', 'mittag', 'abend', 'ganz' ) as $s1 ) { if ( ! empty( $x['f'][ $feld . '_' . $s1 ] ) ) { $al[ $s1 ] = (int) $x['f'][ $feld . '_' . $s1 ]; } }
				$da = $al || ! empty( $x['f'][ $feld ] ); if ( $da && ! $ue ) { return array( $x, 'skip' ); }
				foreach ( $sl as $s1 ) { $al[ $s1 ] = $w; $x['f'][ $feld . '_' . $s1 ] = $w; } $x['f'][ $feld ] = (int) round( array_sum( $al ) / count( $al ) ); return array( $x, $da ? 'ersetzt' : 'neu' );
			}, $trocken );
		}
		return mxke_tage_lauf( $tage, function ( $x, $ue ) use ( $feld, $w ) {
			$da = ! empty( $x['f'][ $feld ] ); if ( $da && ! $ue ) { return array( $x, 'skip' ); }
			$x['f'][ $feld ] = $w; return array( $x, $da ? 'ersetzt' : 'neu' );
		}, $trocken );
	}
	if ( in_array( $typ, array( 'periode_start', 'periode_ende', 'eisprung', 'intim' ), true ) ) {
		if ( ! function_exists( 'mxtb_set' ) || ! function_exists( 'mxtb_set_save' ) || ! function_exists( 'mxtb_ein' ) ) { $r['fehl'] = 'Der Zyklus ist gerade nicht erreichbar.'; return $r; }
		$s = mxtb_set(); if ( ! mxtb_ein( 'zyklus', $s ) ) { $r['fehl'] = 'Der Zyklus ist bei dir ausgeschaltet.'; return $r; }
		$k = array( 'periode_start' => 'zyk', 'periode_ende' => 'pe', 'eisprung' => 'ov', 'intim' => 'in' )[ $typ ]; $z = (array) $s[ $k ];
		foreach ( 'intim' === $typ ? $n['tage'] : array( $n['tag'] ) as $d ) { if ( in_array( $d, $z, true ) ) { $r['skip']++; } else { $z[] = $d; $r['neu']++; } }
		if ( $r['neu'] && ! $trocken ) { sort( $z ); $s[ $k ] = array_slice( array_values( array_unique( $z ) ), -400 ); mxtb_set_save( $s ); }
		return $r;
	}
	if ( 'traum' === $typ ) {
		if ( ! function_exists( 'mxtr_seq_add' ) || ! function_exists( 'mxtr_t' ) ) { $r['fehl'] = 'Das Traumjournal ist gerade nicht erreichbar.'; return $r; }
		global $wpdb; $da = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s AND text=%s', $uid, $n['tag'], $n['text'] ) );
		if ( $da ) { $r['skip']++; return $r; }
		$r['neu']++; if ( ! $trocken ) { mxtr_seq_add( $uid, $n['tag'], array( 'wann' => $n['wann'], 'art' => $n['art'], 'text' => $n['text'] ) ); }
		return $r;
	}
	if ( 'startaspekt' === $typ ) { // Aspekt, mit dem der Tag begann (Beobachter); Zeiträume füllen nur Tage ohne Startaspekt
		if ( ! function_exists( 'mxbo_starts' ) || ! function_exists( 'mxbo_tag' ) ) { $r['fehl'] = 'Der Beobachter ist gerade nicht erreichbar.'; return $r; }
		$tage = mxke_tage( $n['von'], $n['bis'] ); $ue = 1 === count( $tage ); $s = array_values( array_filter( (array) mxbo_starts( $uid ), 'is_array' ) ); $w = mxke_len( $n['text'], 200 ); $ge = false; $hts = 0;
		foreach ( $tage as $d ) {
			$da = false; foreach ( $s as $x ) { if ( mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) === $d ) { $da = true; break; } }
			if ( $da && ! $ue ) { $r['skip']++; continue; }
			$ts = mxke_ts( $d, $heute ); $r[ $da ? 'ersetzt' : 'neu' ]++;
			if ( $da ) { $s = array_values( array_filter( $s, function ( $x ) use ( $d ) { return mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== $d; } ) ); }
			$s[] = array( 'w' => $w, 'ts' => $ts ); $ge = true; if ( $d === $heute ) { $hts = $ts; }
		}
		if ( $ge && ! $trocken ) {
			usort( $s, function ( $a, $b ) { return (int) ( $a['ts'] ?? 0 ) <=> (int) ( $b['ts'] ?? 0 ); } ); update_user_meta( $uid, 'mxbo_js', array_slice( $s, -400 ) );
			if ( $hts ) { update_user_meta( $uid, 'mxbo_j', array( 'w' => $w, 'ts' => $hts ) ); }
		}
		return $r;
	}
	if ( in_array( $typ, array( 'aspektwechsel', 'realityswitch' ), true ) ) { // Einträge im Beobachter (Aspektwechsel = k a, Reality Switch = k s)
		if ( ! function_exists( 'mxbo_alle' ) || ! function_exists( 'mxbo_speichern' ) || ! function_exists( 'mxbo_tag' ) ) { $r['fehl'] = 'Der Beobachter ist gerade nicht erreichbar.'; return $r; }
		$k = 'aspektwechsel' === $typ ? 'a' : 's'; $e = mxbo_alle( $uid ); $txt = mxke_len( $n['text'], 'a' === $k ? 200 : 1000 ); $heute_n = 0;
		foreach ( $e as $x ) { if ( is_array( $x ) && mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) === $n['tag'] ) { $heute_n++; if ( ( $x['k'] ?? '' ) === $k && mb_strtolower( trim( (string) ( 'a' === $k ? ( $x['w'] ?? '' ) : ( $x['t'] ?? '' ) ) ) ) === mb_strtolower( $txt ) ) { $r['skip']++; return $r; } } }
		if ( $heute_n >= 150 ) { $r['fehl'] = 'Für diesen Tag sind es schon genug Einträge im Beobachter.'; return $r; }
		$r['neu']++; if ( $trocken ) { return $r; }
		$e[] = array( 'id' => substr( md5( $uid . microtime() . $txt ), 0, 10 ), 'ts' => mxke_ts( $n['tag'], $heute ), 'k' => $k, 'w' => 'a' === $k ? $txt : $n['art'], 't' => 'a' === $k ? '' : $txt, 'o' => '' ); mxbo_speichern( $uid, $e );
		if ( 'a' === $k && function_exists( 'mxbo_oa_auto' ) ) { try { mxbo_oa_auto( $uid, $txt ); } catch ( \Throwable $t ) {} } // eigener Aspekt: dem Hauptaspekt zuordnen, wie im Beobachter
		return $r;
	}
	if ( 'lichtblick' === $typ ) {
		if ( ! function_exists( 'mxz_t' ) ) { $r['fehl'] = 'Das Lichtblick-Glas ist gerade nicht erreichbar.'; return $r; }
		global $wpdb; $t = mxke_len( $n['text'], 200 );
		$da = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='lichtblick' AND tag=%s AND notiz=%s", $uid, $n['tag'], $t ) );
		if ( $da ) { $r['skip']++; return $r; }
		if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='lichtblick' AND tag=%s", $uid, $n['tag'] ) ) >= 50 ) { $r['fehl'] = 'Für diesen Tag sind es schon genug Lichtblicke.'; return $r; }
		$r['neu']++; if ( ! $trocken ) { $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => 'lichtblick', 'tag' => $n['tag'], 'zeit' => $n['tag'] . ' ' . ( $n['tag'] === $heute ? current_time( 'H:i:s' ) : '12:00:00' ), 'art' => 'a', 'wert' => 1, 'notiz' => $t ) ); }
		return $r;
	}
	if ( 'tagebuch' === $typ ) {
		if ( ! function_exists( 'mxln_tb_neu' ) || ! function_exists( 'mxtb_eintraege' ) ) { $r['fehl'] = 'Das Tagebuch ist gerade nicht erreichbar.'; return $r; }
		$e = mxtb_eintraege(); foreach ( (array) ( $e[ $n['tag'] ]['txl'] ?? array() ) as $en ) { if ( is_array( $en ) && trim( (string) ( $en['tx'] ?? '' ) ) === $n['text'] ) { $r['skip']++; return $r; } }
		if ( $trocken ) { $r['neu']++; return $r; }
		if ( '' === mxln_tb_neu( $n['tag'], $n['text'] ) ) { $r['fehl'] = 'Für diesen Tag sind es genug Tagebuch-Einträge.'; return $r; } $r['neu']++;
		return $r;
	}
	$r['fehl'] = 'Diese Art kenne ich nicht.'; return $r;
}
// Kurzbeschreibung eines gespeicherten Eintrags (Datum und, wenn vorhanden, Inhalt), ohne Intimes
function mxke_beschr( $n ) {
	$d = isset( $n['von'] ) ? $n['von'] . ( $n['bis'] !== $n['von'] ? ' bis ' . $n['bis'] : '' ) : ( $n['tag'] ?? ( isset( $n['tage'] ) ? implode( ', ', $n['tage'] ) : '' ) );
	if ( 'intim' === $n['typ'] ) { return $d; }
	$x = isset( $n['wert'] ) ? ' = ' . $n['wert'] : ( isset( $n['anzahl'] ) ? ' = ' . $n['anzahl'] : '' );
	$t = in_array( $n['typ'], array( 'startaspekt', 'aspektwechsel', 'lichtblick' ), true ) && ! empty( $n['text'] ) ? ': ' . mxke_len( $n['text'], 60 ) : '';
	return trim( $d . $x . $t );
}
function mxke_info( $n, $r ) {
	if ( '' !== $r['fehl'] ) { return $r['fehl']; }
	$tag = in_array( $n['typ'], mxke_bereich_arten(), true ); $t = array();
	if ( $r['neu'] ) { $t[] = $tag ? $r['neu'] . ( 1 === $r['neu'] ? ' Tag neu' : ' Tage neu' ) : 'neu'; }
	if ( $r['ersetzt'] ) { $t[] = $tag ? $r['ersetzt'] . ' ersetzt' : 'ersetzt den vorhandenen Eintrag'; }
	if ( $r['skip'] ) { $t[] = $tag ? $r['skip'] . ( 1 === $r['skip'] ? ' Tag schon eingetragen (bleibt)' : ' Tage schon eingetragen (bleiben)' ) : 'steht schon drin (bleibt)'; }
	return $t ? implode( ', ', $t ) : 'nichts zu tun';
}

// ---------------------------------------------------------------------------
// KI
// ---------------------------------------------------------------------------
function mxke_key() {
	$s = get_option( 'ytab_settings', array() ); $key = is_array( $s ) && ! empty( $s['claude_api_key'] ) ? (string) $s['claude_api_key'] : '';
	if ( '' === $key && defined( 'MX_CLAUDE_API_KEY' ) ) { $key = trim( (string) MX_CLAUDE_API_KEY ); }
	return $key;
}
function mxke_zyklus_text( $heute ) {
	try {
		if ( ! function_exists( 'mxtb_set' ) ) { return 'Keine Zyklusdaten.'; }
		$s = mxtb_set(); $z = (array) $s['zyk']; sort( $z ); $ov = (array) $s['ov']; sort( $ov ); $t = array();
		if ( $z ) { $t[] = 'Letzte Periodenstarts: ' . implode( ', ', array_slice( $z, -3 ) ) . '.'; }
		if ( $ov ) { $t[] = 'Bestätigte Eisprünge: ' . implode( ', ', array_slice( $ov, -2 ) ) . '.'; }
		$ph = function_exists( 'mxtb_phase' ) ? mxtb_phase( $heute, $s ) : null;
		if ( $ph ) { $t[] = 'Heute ist Zyklustag ' . (int) $ph['tag'] . '. Eisprung in diesem Zyklus: ' . $ph['ov_dat'] . ( $ph['ov_fest'] ? ' (bestätigt)' : ' (nur geschätzt)' ) . '.'; }
		return $t ? implode( ' ', $t ) : 'Noch keine Zyklusdaten eingetragen.';
	} catch ( \Throwable $e ) { return 'Keine Zyklusdaten.'; }
}
function mxke_system( $heute, $runde ) {
	$ta = array(); foreach ( mxke_traumarten() as $k => $v ) { $ta[] = $k . ' = ' . $v; }
	return "Du bist der Eintrags-Helfer einer privaten Selbsterkenntnis-App. Eine Person schreibt frei auf, was bei ihr war: Träume, wie es ihr geht, Zyklus, Intimität, Beziehung, Lichtblicke, auch Rückblicke über mehrere Tage. Du ordnest das den Feldern der App zu. Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach.\n\n"
		. 'Heute ist ' . mxke_wochentag( $heute ) . ', der ' . $heute . " (Datum auf dem Gerät der Person). Rechne Angaben wie „gestern“, „letzte Woche“, „in den letzten zwei Wochen“, „seit dem letzten Eisprung“ in echte Daten (JJJJ-MM-TT) um. Kein Datum in der Zukunft.\n"
		. 'ZYKLUS: ' . mxke_zyklus_text( $heute ) . " „Seit dem letzten Eisprung“ beginnt am Eisprung des laufenden Zyklus, wenn er schon war, sonst am Eisprung des Zyklus davor. Ist er nur geschätzt, benutze ihn trotzdem und sag es in „hinweis“. Gibt es kein Datum, frage nach.\n\n"
		. "FORMAT:\n" . '{"eintraege":[...],"fragen":[{"id":"f1","frage":"..."}],"hinweis":"","abgedeckt":[],"bezug":""}' . "\n\n"
		. "ARTEN eines Eintrags (typ und Felder):\n"
		. "- stimmung, energie, koerper, schlaf, beziehung, lust: {typ, von, bis, wert 1-5, zeit}. Ein Tag: von = bis. zeit = mittag (tagsüber), abend oder beide; nur bei stimmung und energie nötig, sonst beide. wert: 1 sehr schlecht/schwer, 2 mau, 3 okay, 4 gut, 5 sehr gut/wunderbar/harmonisch. koerper = wie fühlt sich der Körper an, schlaf = Schlafqualität, beziehung = wie sich die Beziehung anfühlt (Harmonie, Nähe), lust = Lust auf Sex.\n"
		. "- traum: {typ, tag, wann (nacht oder mittag), art, text}. tag = Tag des Aufwachens. art = eines von: " . implode( '; ', $ta ) . ". text in den eigenen Worten der Person, nicht deuten, nicht ausschmücken.\n"
		. "- periode_start, periode_ende, eisprung: {typ, tag}.\n"
		. "- intim: {typ, tage:[...]} nur die Tage, keine Einzelheiten.\n"
		. "- lichtblick: {typ, tag, text} EIN schöner oder tröstlicher Moment, kurz (höchstens 200 Zeichen), in den Worten der Person. Mehrere Lichtblicke sind mehrere Einträge, jeder mit eigenem Text. Nennt die Person nur eine Anzahl oder „ja“ ohne Worte, trage nichts ein und nimm lichtblick NICHT in „abgedeckt“ auf: Die App fragt dann nach den Worten.\n"
		. "- tagebuch: {typ, tag, text} nur für Gedanken oder Erlebnisse, die erkennbar festgehalten werden sollen und in keine andere Art passen.\n"
		. "- startaspekt: {typ, von, bis, text} der Aspekt, mit dem der Tag begann, einer der 12 Hauptaspekte (zum Beispiel „Spielerischer / Leichter Aspekt“, „Fauler / Vermeidender Aspekt“, „Selbstmitleidiger Aspekt“); die Person nennt oft nur einen Teil des Namens, nimm dann den passenden Hauptaspekt; ein Tag: von = bis.\n"
		. "- aspektwechsel: {typ, tag, text} ein Moment, in dem die Person in eine andere Rolle (einen anderen Aspekt) gewechselt ist; text = der Aspekt, zu dem sie gewechselt ist.\n"
		. '- realityswitch: {typ, tag, text, art} ein Moment, in dem die Realität kurz nicht glatt lief (etwas war plötzlich anders). text = was anders war, in den Worten der Person. art = eine von: ' . implode( '; ', mxke_rsarten() ) . ".\n\n"
		. "REGELN:\n"
		. "1. Trage nur ein, was die Person wirklich schreibt. Nichts erfinden, nichts schätzen, keine Zahl aus bloßen Andeutungen ableiten. Ausnahme: Regel 10 für ungenaue Zeiträume.\n"
		. "2. Ein Sachverhalt ist ein Eintrag. Ein Rückblick über mehrere Tage ist ein Eintrag mit von und bis, nicht viele Einzeleinträge.\n"
		. "3. Fehlt für einen Eintrag etwas Wichtiges (Datum eines Traums, wie stark, ob tagsüber oder abends), stelle eine kurze Rückfrage in „fragen“ (Du-Form, höchstens 3, jede in einem Satz). Trage den Eintrag nur ein, wenn er auch ohne die Antwort stimmt. Ist die Antwort „Weiß ich nicht“, lass genau diesen Teil weg und frage nicht noch einmal.\n"
		. "4. Frage nichts, was schon im Text oder in den Antworten steht.\n"
		. "5. Keine Ratschläge, keine Bewertungen, keine Hinweise auf Ärzte oder Therapie. „hinweis“ ist leer oder ein kurzer Satz zur Einordnung (zum Beispiel dass ein Datum geschätzt ist).\n"
		. "6. Zu Lichtblicken, Startaspekt, Aspektwechsel, Reality Switch und Träumen stellst du KEINE eigenen Rückfragen: Das fragt die App selbst. Trage dazu nur ein, was die Person schreibt oder auf diese Fragen antwortet. Antwortet sie mit „nein“, „keine“ oder „gab es nicht“, trage nichts ein.\n"
		. "7. „abgedeckt“ ist eine Liste der Themen, zu denen die Person schon etwas geschrieben oder ausdrücklich „keine“ gesagt hat. Erlaubte Werte: lichtblick, startaspekt, aspektwechsel, realityswitch, traum. „bezug“ ist der Zeitbezug in den Worten der Person, kurz und ohne Datum, zum Beispiel „heute“, „gestern“, „in den letzten zwei Wochen“, „seit dem letzten Eisprung“ (höchstens 40 Zeichen; ohne Angabe „heute“).\n"
		. "8. Schreibt die Person für einen Zeitraum „meistens“, „überwiegend“ oder „fast immer“, trage den Wert für den ganzen Zeitraum ein und frage kurz: „Gab es Tage, an denen es anders war? Welche?“. Nennt die Person Ausnahmetage, teile den Zeitraum in mehrere Einträge, die diese Tage auslassen. Das gilt auch für den Startaspekt.\n"
		. "9. Steht im Text „BEREITS EINGETRAGEN“, ist das schon gespeichert. Trage es nicht noch einmal ein und frage nicht danach, außer die Person korrigiert es ausdrücklich.\n"
		. "10. Ungenaue Zeiträume: Schreibt die Person „seit einigen Tagen“, „seit ein paar Tagen“, „seit Tagen“, „seit einer Weile“, „seit ein paar Wochen“ oder Ähnliches, SCHÄTZE den Zeitraum bis heute (einige oder ein paar Tage = 3 Tage, mehrere Tage = 5, seit Tagen = 4, eine Weile = 7, ein paar Wochen = 21 Tage; heute mitgezählt), setze bei diesem Eintrag \"geschaetzt\":true und frage NICHT nach dem genauen Beginn. Steht gar keine Zeitangabe da („ich fühle mich unwohl“), gilt heute (von = bis = heute), ebenfalls ohne Nachfrage nach dem Datum; das gilt nicht für Träume, deren Datum du erfragst. Fehlt nur die Stärke, frage danach.\n"
		. ( $runde >= 2 ? "11. Stelle jetzt KEINE Rückfragen mehr (fragen = []). Trage nur ein, was klar ist.\n" : '' );
}
function mxke_json_lesen( $txt ) {
	$a = strpos( (string) $txt, '{' ); $b = strrpos( (string) $txt, '}' ); if ( false === $a || false === $b || $b <= $a ) { return null; }
	$j = json_decode( substr( (string) $txt, $a, $b - $a + 1 ), true ); return is_array( $j ) ? $j : null;
}
function mxke_ki( $system, $user ) {
	$key = mxke_key(); if ( '' === $key ) { return array( false, 'Es fehlt der Claude-API-Key (Matrixxer Core → Zugangsdaten).' ); }
	$post = function ( $b ) use ( $key ) { return wp_remote_post( 'https://api.anthropic.com/v1/messages', array( 'timeout' => 60, 'headers' => array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' ), 'body' => wp_json_encode( $b ) ) ); };
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 90 ); } // phpcs:ignore
	$b = null; $msg = ''; $code = 0;
	foreach ( array( mxke_modell(), 'claude-sonnet-5' ) as $i => $m ) { // das zweite Modell nur, falls das kleine nicht bekannt ist
		$body = array( 'model' => $m, 'max_tokens' => 2000, 'system' => $system, 'messages' => array( array( 'role' => 'user', 'content' => $user ) ), 'thinking' => array( 'type' => 'disabled' ) );
		$res = $post( $body );
		if ( ! is_wp_error( $res ) && 400 === (int) wp_remote_retrieve_response_code( $res ) && false !== stripos( (string) wp_remote_retrieve_body( $res ), 'thinking' ) ) { unset( $body['thinking'] ); $body['max_tokens'] = 6000; $res = $post( $body ); }
		if ( is_wp_error( $res ) ) { return array( false, 'Keine Verbindung zu Claude: ' . $res->get_error_message() ); }
		$code = (int) wp_remote_retrieve_response_code( $res ); $b = json_decode( wp_remote_retrieve_body( $res ), true ); $msg = is_array( $b ) ? (string) ( $b['error']['message'] ?? '' ) : '';
		if ( 200 === $code ) { break; }
		if ( 0 === $i && ( 404 === $code || ( 400 === $code && false !== stripos( $msg, 'model' ) ) ) ) { continue; }
		break;
	}
	if ( 200 !== $code ) { return array( false, 'Claude antwortete mit HTTP ' . $code . ( '' !== $msg ? ': ' . $msg : '' ) ); }
	if ( function_exists( 'mxp_kosten_log' ) && ! empty( $b['usage'] ) ) { mxp_kosten_log( 'keintrag', (array) $b['usage'] ); }
	foreach ( (array) ( $b['content'] ?? array() ) as $blk ) { if ( 'text' === ( $blk['type'] ?? '' ) ) { return array( true, (string) $blk['text'] ); } }
	return array( false, 'Die KI hat keine Antwort geliefert. Bitte noch einmal versuchen.' );
}
// Tageslimit: Admin 40, andere (wenn geöffnet) Option mxke_limit, Standard 5
function mxke_limit_ok( $uid ) {
	$lim = user_can( $uid, 'manage_options' ) ? 40 : max( 1, (int) get_option( 'mxke_limit', 5 ) ); $heute = wp_date( 'Y-m-d' );
	$m = get_user_meta( $uid, 'mxke_n', true ); $m = is_array( $m ) && ( $m['d'] ?? '' ) === $heute ? $m : array( 'd' => $heute, 'n' => 0 );
	if ( (int) $m['n'] >= $lim ) { return false; }
	$m['n'] = (int) $m['n'] + 1; update_user_meta( $uid, 'mxke_n', $m ); return true;
}

// Rückfragen: die eigenen der KI (höchstens 3) plus die festen der App zu Themen, die noch nicht erwähnt, eingetragen, gefragt oder gespeichert sind.
// $cov = bereits abgedeckte Themen (Schlüssel => 1), $e = die eingeordneten Einträge dieses Durchgangs. Ab Runde 2 keine Fragen mehr.
function mxke_fragen( $j, $cov, $runde, $e ) {
	$fest = mxke_fest(); $f = array(); if ( $runde >= 2 ) { return $f; }
	foreach ( (array) ( $j['abgedeckt'] ?? array() ) as $a1 ) { $a1 = sanitize_key( (string) $a1 ); if ( isset( $fest[ $a1 ] ) ) { $cov[ $a1 ] = 1; } }
	foreach ( $e as $n ) { $th = mxke_thema( $n['typ'] ); if ( '' !== $th ) { $cov[ $th ] = 1; } }
	foreach ( array_slice( (array) ( $j['fragen'] ?? array() ), 0, 3 ) as $q ) { $t = is_array( $q ) ? mxke_len( sanitize_text_field( (string) ( $q['frage'] ?? '' ) ), 200 ) : ''; if ( '' !== $t ) { $f[] = array( 'f' => $t, 'k' => '' ); } }
	$bz = mxke_len( sanitize_text_field( (string) ( $j['bezug'] ?? '' ) ), 40 ); if ( '' === $bz ) { $bz = 'heute'; }
	foreach ( $fest as $k1 => $fmt ) { if ( empty( $cov[ $k1 ] ) ) { $f[] = array( 'f' => sprintf( $fmt, $bz ), 'k' => $k1 ); } }
	return $f;
}

add_action( 'wp_ajax_mxke_los', function () {
	check_ajax_referer( 'mxke', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxke_ok() ) { wp_send_json_error( 'Diese Funktion ist gerade nicht verfügbar.' ); }
	$heute = mxke_heute(); $text = mxke_text( wp_unslash( $_POST['text'] ?? '' ), 4000 );
	if ( strlen( $text ) < 3 ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); }
	$runde = max( 0, min( 3, (int) ( $_POST['runde'] ?? 0 ) ) ); $aw = json_decode( (string) wp_unslash( $_POST['antw'] ?? '[]' ), true ); $aw = is_array( $aw ) ? array_slice( $aw, 0, 8 ) : array();
	if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { wp_send_json_error( 'Zu viele Anfragen in kurzer Zeit. Bitte kurz warten.' ); }
	if ( function_exists( 'mxp_bud_pruefen' ) ) { $bm = mxp_bud_pruefen( 'keintrag' ); if ( '' !== $bm ) { wp_send_json_error( $bm ); } }
	if ( ! mxke_limit_ok( $uid ) ) { wp_send_json_error( 'Für heute ist das Limit erreicht. Morgen geht es weiter.' ); }
	$u = "TEXT DER PERSON:\n" . $text . "\n";
	$z = array(); foreach ( $aw as $a ) { if ( ! is_array( $a ) ) { continue; } $f = mxke_len( sanitize_text_field( (string) ( $a['f'] ?? '' ) ), 300 ); if ( '' === $f ) { continue; } $z[] = '- Frage: ' . $f . "\n  Antwort: " . ( ! empty( $a['w'] ) || '' === trim( (string) ( $a['a'] ?? '' ) ) ? 'Weiß ich nicht (diesen Teil weglassen, nicht noch einmal fragen)' : mxke_len( sanitize_text_field( (string) $a['a'] ), 300 ) ); }
	if ( $z ) { $u .= "\nANTWORTEN AUF RÜCKFRAGEN:\n" . implode( "\n", $z ) . "\n"; }
	$fest = mxke_fest(); $schon = json_decode( (string) wp_unslash( $_POST['schon'] ?? '[]' ), true ); $schon = is_array( $schon ) ? array_slice( $schon, -40 ) : array(); $sl = array(); $cov = array();
	foreach ( $schon as $s1 ) { if ( ! is_array( $s1 ) ) { continue; } $sl[] = '- ' . mxke_len( sanitize_text_field( (string) ( $s1['z'] ?? '' ) ), 200 ); $th = mxke_thema( sanitize_key( (string) ( $s1['t'] ?? '' ) ) ); if ( '' !== $th ) { $cov[ $th ] = 1; } }
	if ( $sl ) { $u .= "\nBEREITS EINGETRAGEN (in dieser Sitzung, nicht noch einmal eintragen):\n" . implode( "\n", $sl ) . "\n"; }
	$gef = json_decode( (string) wp_unslash( $_POST['gefragt'] ?? '[]' ), true ); foreach ( is_array( $gef ) ? $gef : array() as $g1 ) { $g1 = sanitize_key( (string) $g1 ); if ( isset( $fest[ $g1 ] ) ) { $cov[ $g1 ] = 1; } }
	foreach ( $aw as $a ) { $g1 = is_array( $a ) ? sanitize_key( (string) ( $a['k'] ?? '' ) ) : ''; if ( isset( $fest[ $g1 ] ) ) { $cov[ $g1 ] = 1; } }
	list( $ok, $r ) = mxke_ki( mxke_system( $heute, $runde ), $u ); if ( ! $ok ) { wp_send_json_error( $r ); }
	$j = mxke_json_lesen( $r ); if ( ! is_array( $j ) ) { wp_send_json_error( 'Die KI hat keine verwertbare Antwort geliefert. Bitte noch einmal versuchen.' ); }
	$e = array();
	foreach ( array_slice( (array) ( $j['eintraege'] ?? array() ), 0, 20 ) as $x ) { $n = mxke_sauber( $x, $heute ); if ( ! $n ) { continue; } try { $n['i'] = mxke_info( $n, mxke_anwenden( $n, true, $heute ) ) . ( ! empty( $x['geschaetzt'] ) ? ' · Zeitraum geschätzt, du kannst ihn oben ändern' : '' ); } catch ( \Throwable $t ) { $n['i'] = ''; } $e[] = $n; }
	$f = mxke_fragen( $j, $cov, $runde, $e );
	$h = mxke_len( sanitize_text_field( (string) ( $j['hinweis'] ?? '' ) ), 300 ); if ( ! $e && ! $f && '' === $h ) { $h = 'Dazu konnte ich nichts eintragen. Schreib es gern etwas genauer.'; }
	wp_send_json_success( array( 'e' => $e, 'f' => $f, 'h' => $h ) );
} );

add_action( 'wp_ajax_mxke_speichern', function () {
	check_ajax_referer( 'mxke', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxke_ok() ) { wp_send_json_error( 'Diese Funktion ist gerade nicht verfügbar.' ); }
	$heute = mxke_heute(); $l = json_decode( (string) wp_unslash( $_POST['e'] ?? '[]' ), true ); $l = is_array( $l ) ? array_slice( $l, 0, 20 ) : array();
	if ( ! $l ) { wp_send_json_error( 'Es ist nichts zum Eintragen ausgewählt.' ); }
	$z = array(); $fehl = array(); $sv = array();
	foreach ( $l as $x ) {
		$n = mxke_sauber( $x, $heute ); if ( ! $n ) { $fehl[] = 'Ein Eintrag war nicht vollständig und wurde übersprungen.'; continue; }
		try { $r = mxke_anwenden( $n, false, $heute ); } catch ( \Throwable $t ) { $fehl[] = mxke_arten()[ $n['typ'] ][1] . ': Das hat nicht geklappt.'; continue; }
		if ( '' !== $r['fehl'] ) { $fehl[] = mxke_arten()[ $n['typ'] ][1] . ': ' . $r['fehl']; continue; }
		$z[] = mxke_arten()[ $n['typ'] ][0] . ' ' . mxke_arten()[ $n['typ'] ][1] . ': ' . mxke_info( $n, $r );
		$sv[] = array( 't' => $n['typ'], 'z' => mxke_arten()[ $n['typ'] ][1] . ' ' . mxke_beschr( $n ) ); // kurze Beschreibung für den nächsten Durchgang („Noch etwas ergänzen“)
	}
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( array( 'z' => $z, 'fehl' => $fehl, 's' => $sv ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche: Karte unten in Mein Tag
// ---------------------------------------------------------------------------
add_filter( 'mxdd_unten', function ( $h, $uid = 0 ) { return mxke_ok() && mxke_zeigen() ? $h . mxke_html() : $h; }, 10, 2 );

function mxke_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>' . <<<'CSS'
.mxke{margin:16px 0 4px;border:2px solid #b8902f;border-radius:20px;overflow:hidden;background:#fffdf8;color:#14112b}.mxke *{box-sizing:border-box}
.mxke h5{display:flex;align-items:center;gap:8px;margin:0;padding:12px 16px;background:#b8902f;color:#fff;font-size:17px;font-weight:800;line-height:1.25}.mxke h5 small{margin-left:auto;font-size:12.5px;font-weight:700;opacity:.92}
.mxke-b{padding:14px 16px 16px}.mxke-p{margin:0 0 10px;font-size:14px;color:#4a4560}
.mxke-ta{display:block;width:100%;min-height:130px;padding:12px;border:1.5px solid #dccb9c;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.45;resize:vertical}
.mxke-ta:focus,.mxke-in:focus{outline:none;border-color:#b8902f;box-shadow:0 0 0 3px rgba(184,144,47,.22)}
.mxke-row{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 0}
.mxke button.mxke-bt{min-height:44px;padding:0 18px;border-radius:999px;border:1.5px solid #b8902f;background:#fff;color:#7a5a12;font:inherit;font-size:15px;font-weight:800;cursor:pointer}
.mxke button.mxke-bt.pri{background:#b8902f;color:#fff}.mxke button.mxke-bt:disabled{opacity:.55;cursor:default}
.mxke-msg{margin:10px 0 0;font-size:14px;font-weight:700;color:#7a5a12}.mxke-msg.err{color:#b3261e}.mxke-msg[hidden]{display:none}
.mxke-out{margin:12px 0 0}.mxke-out:empty{display:none}
.mxke-h{margin:0 0 10px;padding:10px 12px;border-radius:12px;background:#f6efd9;color:#5a4410;font-size:14px;font-weight:600}
.mxke-fr{margin:0 0 12px;padding:12px;border:1.5px solid #dccb9c;border-radius:14px;background:#fff}.mxke-fr b{display:block;margin:0 0 8px;font-size:15px}
.mxke-fr .mxke-row{margin:0}.mxke-fr .mxke-in{flex:1 1 180px}
.mxke button.mxke-wn{min-height:40px;padding:0 14px;border-radius:999px;border:1.5px solid #cbbd94;background:#fff;color:#5a4410;font:inherit;font-size:14px;font-weight:700;cursor:pointer}.mxke button.mxke-wn.on{background:#5a4410;color:#fff;border-color:#5a4410}
.mxke-k{margin:0 0 10px;padding:12px;border:1.5px solid #e4d7b2;border-radius:14px;background:#fff}.mxke-k.aus{opacity:.5}
.mxke-kopf{display:flex;align-items:center;gap:10px;margin:0 0 8px;font-size:16px;font-weight:800;cursor:pointer}.mxke-kopf input{width:22px;height:22px;accent-color:#b8902f}
.mxke-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxke-f{display:flex;flex-direction:column;gap:3px;min-width:0;font-size:12.5px;font-weight:700;color:#6b5a2a}.mxke-f.breit{grid-column:1/-1}
.mxke-in{width:100%;min-height:42px;padding:8px 10px;border:1.5px solid #dccb9c;border-radius:10px;background:#fff;color:#14112b;font:inherit;font-size:15px}textarea.mxke-in{min-height:84px;resize:vertical;line-height:1.4}
.mxke-i{margin:8px 0 0;font-size:12.5px;font-weight:700;color:#7a5a12}
.mxke-ok{padding:12px;border-radius:14px;background:#e8f7ec;color:#17692f;font-size:14.5px;font-weight:700}.mxke-ok p{margin:0 0 4px}.mxke-ok p:last-child{margin:0}.mxke-ok .err{color:#b3261e}
@media(min-width:760px){.mxke-g{grid-template-columns:repeat(4,minmax(0,1fr))}}
CSS
	. '</style>';
}
function mxke_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){var R=document.getElementById("mxke");if(!R||R.getAttribute("data-b"))return;R.setAttribute("data-b","1");
var C={};try{C=JSON.parse(R.getAttribute("data-c")||"{}")}catch(e){}
var ta=R.querySelector(".mxke-ta"),go=R.querySelector(".mxke-go"),out=R.querySelector(".mxke-out"),msg=R.querySelector(".mxke-msg");
var basis="",runde=0,busy=0,karten=[],fragen=[],schon=[],gefragt=[];
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
function heute(){var d=new Date(),m=d.getMonth()+1,t=d.getDate();return d.getFullYear()+"-"+(m<10?"0":"")+m+"-"+(t<10?"0":"")+t}
function sag(t,err){msg.hidden=!t;msg.textContent=t||"";msg.className="mxke-msg"+(err?" err":"")}
function post(p,cb){var f=new FormData();for(var k in p){if(p.hasOwnProperty(k))f.append(k,p[k])}f.append("n",C.n);f.append("heute",heute());
fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){cb(j&&j.success?j.data:null,j&&!j.success?String(j.data||""):"")}).catch(function(){cb(null,"Keine Verbindung. Bitte noch einmal versuchen.")})}
function dat(v){var i=el("input","mxke-in");i.type="date";i.value=v||"";i.max=heute();return i}
function sel(o,v){var s=el("select","mxke-in");o.forEach(function(x){var p=el("option","",x[1]);p.value=x[0];if(String(x[0])===String(v))p.selected=true;s.appendChild(p)});return s}
function lab(t,x,breit){var l=el("label","mxke-f"+(breit?" breit":""));l.appendChild(el("span","",t));l.appendChild(x);return l}
function karte(e){var A=C.arten[e.typ]||["•",e.typ],k=el("div","mxke-k"),kl=el("label","mxke-kopf"),cb=el("input");cb.type="checkbox";cb.checked=true;
cb.onchange=function(){k.className="mxke-k"+(cb.checked?"":" aus")};kl.appendChild(cb);kl.appendChild(el("span","",A[0]+" "+A[1]));k.appendChild(kl);
var g=el("div","mxke-g"),F={};k.appendChild(g);
if(C.skala.indexOf(e.typ)>-1){F.von=dat(e.von);F.bis=dat(e.bis);g.appendChild(lab("Von",F.von));g.appendChild(lab("Bis",F.bis));
F.wert=sel(e.typ==="stimmung"?C.st:C.sk,e.wert);g.appendChild(lab("Wert",F.wert));
if(e.typ==="stimmung"||e.typ==="energie"){F.zeit=sel([["beide","Tagsüber und abends"],["mittag","Tagsüber"],["abend","Abends"]],e.zeit);g.appendChild(lab("Wann",F.zeit))}}
else if(e.typ==="startaspekt"){F.von=dat(e.von);F.bis=dat(e.bis);g.appendChild(lab("Von",F.von));g.appendChild(lab("Bis",F.bis));
{F.text=el("input","mxke-in");F.text.type="text";F.text.maxLength=200;F.text.value=e.text||"";g.appendChild(lab("Aspekt",F.text,true))}}
else if(e.typ==="intim"){F.tage=[];(e.tage||[]).forEach(function(d){var i=dat(d);F.tage.push(i);g.appendChild(lab("Tag",i))})}
else{F.tag=dat(e.tag);g.appendChild(lab("Tag",F.tag));
if(e.typ==="traum"){F.wann=sel([["nacht","Nachttraum"],["mittag","Mittagsschlaf"]],e.wann);g.appendChild(lab("Wann",F.wann));F.art=sel(C.traumarten,e.art);g.appendChild(lab("Art",F.art))}
if(e.typ==="realityswitch"){F.art=sel(C.rsarten,e.art);g.appendChild(lab("Was war anders?",F.art,true))}
if(e.typ==="aspektwechsel"){F.text=el("input","mxke-in");F.text.type="text";F.text.maxLength=200;F.text.value=e.text||"";g.appendChild(lab("Gewechselt zu (Aspekt)",F.text,true))}
else if(e.text!=null){F.text=el("textarea","mxke-in");F.text.value=e.text;g.appendChild(lab(e.typ==="realityswitch"?"Beschreibung":"Text",F.text,true))}}
if(e.i)k.appendChild(el("p","mxke-i",e.i));
return{el:k,cb:cb,get:function(){var o={typ:e.typ};for(var n in F){if(!F.hasOwnProperty(n))continue;if(n==="tage")o.tage=F.tage.map(function(i){return i.value}).filter(function(v){return v});else o[n]=F[n].value}return o}}}
function zeige(d){out.innerHTML="";karten=[];fragen=[];
if(d.h)out.appendChild(el("p","mxke-h",d.h));
(d.f||[]).forEach(function(q){if(q.k&&gefragt.indexOf(q.k)<0)gefragt.push(q.k);var b=el("div","mxke-fr");b.appendChild(el("b","",q.f));var r=el("div","mxke-row"),i=el("input","mxke-in");i.type="text";i.placeholder="Deine Antwort";i.maxLength=300;
var w=el("button","mxke-wn","Weiß ich nicht");w.type="button";w.onclick=function(){var on=w.className.indexOf(" on")<0;w.className="mxke-wn"+(on?" on":"");if(on)i.value=""};i.oninput=function(){if(i.value){w.className="mxke-wn"}};
r.appendChild(i);r.appendChild(w);b.appendChild(r);out.appendChild(b);fragen.push({f:q.f,k:q.k||"",i:i,w:w})});
if(fragen.length){var r2=el("div","mxke-row"),n=el("button","mxke-bt pri","Antworten senden und neu einordnen");n.type="button";n.onclick=neu;r2.appendChild(n);out.appendChild(r2);out.appendChild(el("p","mxke-p","Oder trag unten ein, was schon klar ist."))}
(d.e||[]).forEach(function(e){var k=karte(e);karten.push(k);out.appendChild(k.el)});
var r3=el("div","mxke-row");
if(karten.length){var s=el("button","mxke-bt pri","Eintragen");s.type="button";s.onclick=speichern;r3.appendChild(s)}
var v=el("button","mxke-bt","Verwerfen");v.type="button";v.onclick=function(){out.innerHTML="";karten=[];fragen=[];sag("")};r3.appendChild(v);out.appendChild(r3)}
function los(antw){if(busy)return;busy=1;go.disabled=true;sag("Einen Moment, ich sortiere …");
post({action:"mxke_los",text:basis,runde:runde,antw:JSON.stringify(antw||[]),schon:JSON.stringify(schon),gefragt:JSON.stringify(gefragt)},function(d,err){busy=0;go.disabled=false;if(!d){sag(err||"Das hat nicht geklappt.",1);return}sag("");zeige(d);try{out.scrollIntoView({block:"nearest",behavior:"smooth"})}catch(e){}})}
go.onclick=function(){var t=ta.value.replace(/^\s+|\s+$/g,"");if(t.length<3){sag("Bitte schreib zuerst etwas.",1);return}basis=t;runde=0;los([])};
function neu(){var a=fragen.map(function(q){return{f:q.f,k:q.k,a:q.i.value,w:q.w.className.indexOf(" on")>-1?1:0}});runde++;los(a)}
function speichern(){if(busy)return;var L=karten.filter(function(k){return k.cb.checked}).map(function(k){return k.get()});if(!L.length){sag("Wähle zuerst mindestens einen Eintrag aus.",1);return}
busy=1;sag("Ich trage ein …");post({action:"mxke_speichern",e:JSON.stringify(L)},function(d,err){busy=0;if(!d){sag(err||"Das hat nicht geklappt.",1);return}sag("");
out.innerHTML="";var b=el("div","mxke-ok");(d.z||[]).forEach(function(t){b.appendChild(el("p","",t))});(d.fehl||[]).forEach(function(t){b.appendChild(el("p","err",t))});
b.appendChild(el("p","","✓ Eingetragen. Die Kacheln oben siehst du nach dem nächsten Öffnen aktualisiert."));out.appendChild(b);
(d.s||[]).forEach(function(x){schon.push(x)});schon=schon.slice(-40);ta.value="";karten=[];fragen=[];
var r4=el("div","mxke-row"),m=el("button","mxke-bt pri","Noch etwas ergänzen");m.type="button";m.onclick=function(){out.innerHTML="";ta.placeholder="Was möchtest du noch ergänzen? Ich weiß, was schon eingetragen ist.";ta.focus();try{ta.scrollIntoView({block:"center",behavior:"smooth"})}catch(e){}};
var fe=el("button","mxke-bt","Fertig");fe.type="button";fe.onclick=function(){out.innerHTML="";schon=[];gefragt=[];basis="";ta.placeholder=C.ph;sag("")};r4.appendChild(m);r4.appendChild(fe);out.appendChild(r4)})}
})();
JS
	. '</script>';
}
function mxke_html() {
	$a = mxke_arten(); $c = array( 'n' => wp_create_nonce( 'mxke' ), 'u' => admin_url( 'admin-ajax.php' ), 'arten' => $a, 'skala' => mxke_skala_arten(),
		'st' => array( array( '1', '1 · Schwer' ), array( '2', '2 · Mau' ), array( '3', '3 · Okay' ), array( '4', '4 · Gut' ), array( '5', '5 · Super' ) ),
		'sk' => array( array( '1', '1 · sehr niedrig' ), array( '2', '2 · niedrig' ), array( '3', '3 · mittel' ), array( '4', '4 · gut' ), array( '5', '5 · sehr gut' ) ), 'traumarten' => array(), 'rsarten' => array(), 'ph' => 'Was war bei dir los?' );
	foreach ( mxke_rsarten() as $v ) { $c['rsarten'][] = array( (string) $v, (string) $v ); }
	foreach ( mxke_traumarten() as $k => $v ) { $c['traumarten'][] = array( (string) $k, wp_strip_all_tags( (string) $v ) ); }
	return mxke_css() . '<div class="mxke" id="mxke" data-c="' . esc_attr( wp_json_encode( $c ) ) . '"><h5>✍️ Alles eintragen<small>🔒 nur du</small></h5><div class="mxke-b">'
		. '<p class="mxke-p">Schreib einfach, was war. Träume, wie es dir geht, Zyklus, Lichtblicke, auch Rückblicke wie „die letzten zwei Wochen war es gut“. Du siehst alles vorher und bestätigst.</p>'
		. '<textarea class="mxke-ta" maxlength="4000" placeholder="Was war bei dir los?" aria-label="Was war bei dir los?"></textarea>'
		. '<div class="mxke-row"><button type="button" class="mxke-bt pri mxke-go">Einordnen</button></div><p class="mxke-msg" hidden></p><div class="mxke-out"></div></div></div>' . mxke_js();
}
