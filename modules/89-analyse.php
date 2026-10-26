<?php
/**
 * Matrixxer Core: Persönliche Analyse (Praefix mxan_). Nur fuer Administratorinnen und nur fuer die eigenen Daten.
 * Die KI liest die eigenen Daten der letzten 60 Tage und schreibt eine Auswertung (kein Chat). Einmal pro Woche automatisch, oder per Knopf.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxan_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ) && function_exists( 'mxw_claude' ); }
function mxan_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxan_kuerzen_rek( $x, $n ) { if ( is_array( $x ) ) { foreach ( $x as $k => $v ) { $x[ $k ] = mxan_kuerzen_rek( $v, $n ); } return $x; } return is_string( $x ) ? mxan_kurz( $x, $n ) : $x; }
function mxan_meta( $uid, $k ) { $v = get_user_meta( $uid, $k, true ); return is_array( $v ) ? $v : array(); }

// Sammelt die eigenen Daten der letzten 60 Tage als kompakten Text
function mxan_sammeln( $uid, $mit_logbuch = true ) {
	global $wpdb; $u = get_userdata( $uid ); $dabei = $u ? max( 1, (int) ceil( ( time() - strtotime( $u->user_registered . ' UTC' ) ) / DAY_IN_SECONDS ) ) : 60; $tage = min( 120, $dabei );
	$von = gmdate( 'Y-m-d', time() - $tage * DAY_IN_SECONDS ); $vts = time() - $tage * DAY_IN_SECONDS; $o = array();
	$o[] = 'ZEITRAUM: ' . ( $dabei < 60 ? 'alle Daten seit Beginn, die Person ist erst seit ' . $dabei . ' Tagen dabei' : 'letzte 120 Tage' ) . ', bis ' . current_time( 'Y-m-d' );
	// Beobachter
	if ( function_exists( 'mxbo_alle' ) ) {
		$e = array_filter( mxbo_alle( $uid ), function ( $x ) use ( $vts ) { return (int) $x['ts'] >= $vts; } ); $arten = mxbo_arten(); $z = array(); $asp = array(); $sit = array(); $std = array_fill( 0, 24, 0 ); $tagea = array();
		foreach ( $e as $x ) { $z[ $x['k'] ] = ( $z[ $x['k'] ] ?? 0 ) + 1; $tagea[ gmdate( 'Y-m-d', (int) $x['ts'] ) ] = 1; if ( 'a' === $x['k'] ) { $std[ (int) wp_date( 'G', (int) $x['ts'] ) ]++; if ( '' !== $x['w'] ) { $asp[ $x['w'] ] = ( $asp[ $x['w'] ] ?? 0 ) + 1; } if ( ! empty( $x['o'] ) ) { $sit[ $x['o'] ] = ( $sit[ $x['o'] ] ?? 0 ) + 1; } } }
		$l = array(); foreach ( $arten as $k => $a ) { $l[] = $a[1] . ': ' . (int) ( $z[ $k ] ?? 0 ); }
		$o[] = "BEOBACHTER (Zähler): " . implode( ', ', $l ) . '; an ' . count( $tagea ) . ' Tagen beobachtet';
		arsort( $asp ); arsort( $sit ); if ( $asp ) { $o[] = 'Häufigste Aspekte: ' . implode( ', ', array_map( function ( $k, $v ) { return "$k ($v)"; }, array_keys( array_slice( $asp, 0, 8, true ) ), array_slice( $asp, 0, 8, true ) ) ); }
		if ( $sit ) { $o[] = 'Wechselstellen (wo, mit wem, wann): ' . implode( ', ', array_map( function ( $k, $v ) { return "$k ($v)"; }, array_keys( array_slice( $sit, 0, 8, true ) ), array_slice( $sit, 0, 8, true ) ) ); }
		if ( array_sum( $std ) >= 5 ) { $b = array_keys( $std, max( $std ) ); $o[] = 'Meiste Aspektwechsel gegen ' . (int) $b[0] . ' Uhr'; }
		$br = array_filter( $e, function ( $x ) { return 'a' !== $x['k'] && ! empty( $x['t'] ); } ); $n = 0;
		foreach ( array_reverse( $br ) as $x ) { if ( ++$n > 12 ) { break; } $o[] = '- ' . wp_date( 'j.n.', (int) $x['ts'] ) . ' ' . $arten[ $x['k'] ][1] . ( '' !== $x['w'] ? ' (' . $x['w'] . ')' : '' ) . ': ' . mxan_kurz( $x['t'], 220 ); }
	}
	foreach ( array( 'mxbo_gs' => 'GLAUBENSSÄTZE', 'mxbo_n' => 'EIGENE BEOBACHTUNGEN (Aspekte und Sprünge)' ) as $k => $titel ) {
		$l = mxan_meta( $uid, $k ); if ( ! $l ) { continue; } $o[] = $titel . ':'; $n = 0;
		foreach ( array_reverse( $l ) as $x ) { if ( ++$n > ( 'mxbo_gs' === $k ? 40 : 15 ) ) { break; } $o[] = '- ' . ( 'mxbo_gs' === $k ? ( ( $x['w'] ?? '' ) ? '[' . $x['w'] . '] ' : '' ) . mxan_kurz( $x['t'], 200 ) . ( ! empty( $x['n'] ) ? ' → neuer Satz: ' . mxan_kurz( $x['n'], 150 ) : '' ) . ( ! empty( $x['q'] ) ? ' (von: ' . $x['q'] . ')' : '' ) . ( ! empty( $x['s'] ) ? ' (geglaubt ' . $x['s'] . '/5)' : '' ) : wp_date( 'j.n.', (int) $x['ts'] ) . ': ' . mxan_kurz( $x['t'], 250 ) ); }
	}
	$v = mxan_meta( $uid, 'mxbo_v' );
	if ( $v ) { $o[] = 'GESPRÄCHE MIT ASPEKTEN (Versöhnung und Führung):'; $n = 0; foreach ( array_reverse( $v ) as $x ) { if ( ++$n > 6 ) { break; } $o[] = '- ' . wp_date( 'j.n.', (int) $x['ts'] ) . ' ' . $x['w'] . ' | blockiert: ' . ( $x['was'] ?? '' ) . ' | wann: ' . ( $x['wann'] ?? '' ) . ' | will erreichen: ' . mxan_kurz( $x['a1'] ?? '', 150 ) . ' | Angst: ' . mxan_kurz( $x['a2'] ?? '', 150 ) . ' | braucht: ' . mxan_kurz( $x['a3'] ?? '', 150 ) . ' | Vereinbarung: ' . mxan_kurz( $x['ang'] ?? '', 200 ) . ' | danach: ' . ( $x['gef'] ?? '' ); } }
	// Traumjournal
	if ( function_exists( 'mxtr_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, stimmung, tags, essenz, text, eindruck FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 40', $uid, $von ) );
		if ( $rows ) { $o[] = 'TRAUMJOURNAL (' . count( $rows ) . ' Einträge; Art, Klarheit 1-5, Tags, Eindrücke, Schlaf):'; $arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
			foreach ( $rows as $r ) { $ein = function_exists( 'mxtr_eindruck_lesen' ) ? mxtr_eindruck_lesen( $r->eindruck ) : array(); $o[] = '- ' . $r->tag . ' ' . ( $arten[ $r->art ] ?? $r->art ) . ( $r->klarheit ? ' Klarheit ' . $r->klarheit : '' ) . ( $r->tags ? ' [' . $r->tags . ']' : '' ) . ( $r->essenz ? ' Essenz ' . $r->essenz : '' ) . ( $ein ? ' Eindruck/Schlaf: ' . mxan_kurz( wp_json_encode( $ein, JSON_UNESCAPED_UNICODE ), 260 ) : '' ) . ( '' !== trim( (string) $r->text ) ? ' | ' . mxan_kurz( $r->text, 300 ) : '' ); } }
		$vs = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 20', $uid, $von ) );
		if ( $vs ) { $o[] = 'INTENTIONEN FÜR DIE NACHT:'; foreach ( $vs as $r ) { $o[] = '- ' . $r->tag . ' ' . $r->art . ': ' . mxan_kurz( $r->text, 160 ); } }
	}
	// 52-Wochen-Programm (Tagebuch), eigene Beitraege im Austausch, Antworten, Kurse, Atmen, Abzeichen, Traumzeichen, Tageseindruecke
	if ( function_exists( 'mxco_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT woche, tag, text, geteilt FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 40', $uid, $von ) );
		if ( $rows ) { $o[] = '52-WOCHEN-PROGRAMM, Tagebuch (' . count( $rows ) . ' Einträge):'; foreach ( $rows as $r ) { $o[] = '- Woche ' . (int) $r->woche . ', ' . $r->tag . ( $r->geteilt ? ' (geteilt)' : '' ) . ': ' . mxan_kurz( $r->text, 300 ); } }
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT text, datum FROM ' . mxco_t( 'antwort' ) . ' WHERE user_id=%d AND datum>=%s ORDER BY datum DESC LIMIT 15', $uid, $von ) );
		if ( $rows ) { $o[] = 'EIGENE ANTWORTEN AUF BEITRÄGE:'; foreach ( $rows as $r ) { $o[] = '- ' . substr( $r->datum, 0, 10 ) . ': ' . mxan_kurz( $r->text, 200 ); } }
	}
	if ( function_exists( 'mxax_t' ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT thema, text, datum FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND geloescht IS NULL AND datum>=%s ORDER BY datum DESC LIMIT 15', $uid, $von ) );
		if ( $rows ) { $o[] = 'EIGENE BEITRÄGE IM AUSTAUSCH:'; foreach ( $rows as $r ) { $o[] = '- ' . substr( $r->datum, 0, 10 ) . ' [' . $r->thema . ']: ' . mxan_kurz( $r->text, 250 ); } }
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE user_id=%d AND geloescht IS NULL AND datum>=%s', $uid, $von ) ); if ( $n ) { $o[] = 'Antworten im Austausch geschrieben: ' . $n; }
	}
	if ( function_exists( 'mxk_t' ) ) { $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxk_t( 'fortschritt' ) . ' WHERE user_id=%d', $uid ) ); $n2 = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxk_t( 'fortschritt' ) . ' WHERE user_id=%d AND datum>=%s', $uid, $von . ' 00:00:00' ) ); if ( $n ) { $o[] = 'KURSE UND MEDIATHEK: ' . $n . ' Lektionen erledigt, davon ' . $n2 . ' im Zeitraum'; } }
	$ab = array(); $mr = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key LIKE %s", $uid, $wpdb->esc_like( 'mxat_best_' ) . '%' ) ); foreach ( $mr as $r ) { if ( (int) $r->meta_value ) { $ab[] = str_replace( 'mxat_best_', '', $r->meta_key ) . ': ' . (int) $r->meta_value . ' Sek'; } }
	if ( $ab ) { $o[] = 'ATMEN, beste Zeiten: ' . implode( ', ', $ab ); }
	$bd = mxan_meta( $uid, 'mxcb_badges' ); if ( $bd ) { $o[] = 'ABZEICHEN erreicht: ' . count( $bd ); }
	$zn = mxan_meta( $uid, 'mxnl_zeichen' ); if ( $zn ) { $o[] = 'TRAUMZEICHEN (wiederkehrende Symbole): ' . mxan_kurz( implode( ', ', array_filter( array_map( function ( $x ) { return is_array( $x ) ? (string) ( $x['n'] ?? '' ) : ''; }, $zn ) ) ), 400 ); }
	if ( function_exists( 'mxtr_t' ) ) { $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, stimmung, tags FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 40', $uid, $von ) ); if ( $rows ) { $o[] = 'TAGESEINDRÜCKE (Stimmung 1-5, Tags):'; foreach ( $rows as $r ) { $o[] = '- ' . $r->tag . ' Stimmung ' . (int) $r->stimmung . ( $r->tags ? ' [' . $r->tags . ']' : '' ); } } }
	// Alma (Wandel) und Luna (Klartraum): Gedächtnis, Notizen und die eigenen Nachrichten der Person
	$nach = function ( $msgs, $max ) { $r = array(); foreach ( array_reverse( (array) $msgs ) as $m ) { if ( is_array( $m ) && 'u' === ( $m['r'] ?? '' ) && ! empty( $m['t'] ) ) { $r[] = '- ' . mxan_kurz( $m['t'], 220 ); if ( count( $r ) >= $max ) { break; } } } return array_reverse( $r ); };
	$ag = trim( (string) get_user_meta( $uid, 'mxtf_gedaechtnis', true ) ); if ( '' !== $ag ) { $o[] = 'ALMA (Wandel-Begleiterin), Gedächtnis der Gespräche:' . "\n" . mxan_kurz( $ag, 3000 ); }
	$al = array(); foreach ( array_reverse( mxan_meta( $uid, 'mxtf_gespr' ) ) as $g ) { $al = array_merge( $al, $nach( $g['msgs'] ?? array(), 6 ) ); if ( count( $al ) >= 24 ) { break; } }
	if ( $al ) { $o[] = 'ALMA, eigene Nachrichten der Person (neueste Gespräche):' . "\n" . implode( "\n", array_slice( $al, 0, 24 ) ); }
	$lg = trim( (string) get_user_meta( $uid, 'mxkl_ged', true ) ); if ( '' !== $lg ) { $o[] = 'LUNA (Klartraum-Lehrerin), Gedächtnis der Gespräche:' . "\n" . mxan_kurz( $lg, 3000 ); }
	$ln = mxan_meta( $uid, 'mxkl_notizen' ); if ( $ln ) { $o[] = 'LUNA, Notizen (Erkenntnisse, Blockaden, Sätze):'; $n = 0; foreach ( $ln as $x ) { if ( ++$n > 40 ) { break; } $o[] = '- ' . ( $x['typ'] ?? '' ) . ': ' . mxan_kurz( $x['t'] ?? '', 220 ); } }
	$lc = array(); foreach ( mxan_meta( $uid, 'mxkl_chat' ) as $k => $msgs ) { $lc = array_merge( $lc, $nach( $msgs, 6 ) ); }
	if ( $lc ) { $o[] = 'LUNA, eigene Nachrichten der Person:' . "\n" . implode( "\n", array_slice( $lc, -24 ) ); }
	// Zähler
	if ( function_exists( 'mxz_t' ) && function_exists( 'mxz_liste' ) ) {
		$zt = array(); foreach ( mxz_liste() as $c ) { $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND tag>=%s', $uid, $c['slug'], $von ) ); if ( $n ) { $zt[] = $c['titel'] . ': ' . $n; } }
		if ( $zt ) { $o[] = 'ZÄHLER (Einträge im Zeitraum): ' . implode( ', ', $zt ); }
	}
	// Nachtlabor und Heute für dich
	$nl = array_filter( mxan_meta( $uid, 'mxnl_tag' ), function ( $l, $d ) use ( $von ) { return $d >= $von && $l; }, ARRAY_FILTER_USE_BOTH );
	if ( $nl ) { $o[] = 'NACHTLABOR: an ' . count( $nl ) . ' Tagen Häkchen gesetzt'; }
	$tg = mxan_meta( $uid, 'mxtg_d' ); $st = array(); foreach ( $tg as $d => $x ) { if ( $d >= $von && ! empty( $x['c'] ) ) { foreach ( $x['c'] as $slot => $c ) { $st[] = $d . ' ' . $slot . ':' . (int) ( $c['s'] ?? 0 ); } } }
	if ( $st ) { ksort( $st ); $o[] = 'STIMMUNG (Datum Tageszeit:1 schlecht bis 5 sehr gut): ' . implode( ', ', array_slice( $st, 0, 120 ) ); }
	// Logbuch
	$lb = mxan_meta( $uid, 'mxtb_e' ); $lb = array_filter( $lb, function ( $x, $d ) use ( $von ) { return $d >= $von; }, ARRAY_FILTER_USE_BOTH );
	if ( $lb && $mit_logbuch ) { krsort( $lb ); $lb = array_slice( $lb, 0, 30, true ); $j = wp_json_encode( mxan_kuerzen_rek( $lb, 140 ), JSON_UNESCAPED_UNICODE ); $o[] = 'LOGBUCH (Tage mit Einträgen: Ernährung, Bewegung, Schlaf, Zyklus, Trigger u.a., als Rohdaten):' . "\n" . mxan_kurz( $j, 7000 ); }
	return mb_substr( implode( "\n", $o ), 0, 34000 );
}

function mxan_system() {
	return "Du schreibst eine persönliche Auswertung für eine Person, die ihr Bewusstsein erforscht (Aspekte, Realitätssprünge, Träume, Klarträume, Atmen, Logbuch, Gespräche mit den Begleiterinnen Alma und Luna). "
		. "Du bekommst ihre eigenen Daten seit sie dabei ist (höchstens 120 Tage). Ist der Zeitraum kurz, sagst du das am Anfang in einem Satz und nutzt trotzdem alles, was da ist. "
		. "Das ist KEIN Chat: Du schreibst einmal eine in sich geschlossene Auswertung auf Deutsch, per Du, warm, klar und konkret. "
		. "Stütze dich ausschließlich auf die Daten und erfinde nichts. Keine medizinischen Diagnosen, keine Heilversprechen, keine Warnhinweise, keine Fragen an die Person. "
		. "Nenne Zahlen und konkrete Beispiele aus den Daten (einzelne Aspekte, Glaubenssätze, Orte, Uhrzeiten, Träume, Sätze aus den Gesprächen). "
		. "Gliedere genau so, mit diesen Überschriften, jeweils eine Zeile mit '## ' davor:\n"
		. "## Das Wichtigste in drei Sätzen\n## Aspekte und Glaubenssätze\n## Träume und Schlaf\n## Stimmung und Alltag\n## Muster und Zusammenhänge\n## Kurzes Profil\n## Was gut läuft\n## Woran du arbeiten könntest\n## Vorschläge für die nächste Woche\n"
		. "Der Abschnitt 'Kurzes Profil' ist eine vorsichtige, wertschätzende Einschätzung in fünf bis acht Sätzen: Wie wirkt die Person in ihren Daten (Antrieb, Umgang mit Gefühlen, Selbstbild, Beziehung zu den eigenen Aspekten, Art zu lernen), welche Stärken zeigen sich, welche inneren Spannungen. Formuliere es als Beobachtung mit Begriffen wie 'es wirkt', 'es deutet darauf hin', nie als feste Wahrheit, und nenne bei jedem Punkt, woran in den Daten du ihn erkennst. "
		. "Bei 'Woran du arbeiten könntest' höchstens drei Punkte, freundlich und konkret. Bei den Vorschlägen höchstens fünf, kurz und machbar. Fließtext, Aufzählungen nur mit '- '. Keine anderen Formatierungen. Maximal etwa 800 Wörter.";
}

function mxan_erstellen( $uid ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 150 ); }
	list( $ok, $txt ) = mxw_claude( mxan_system(), array( array( 'role' => 'user', 'content' => mxan_sammeln( $uid ) ) ), 6000, 'analyse' );
	if ( ! $ok && false !== strpos( (string) $txt, 'keinen Text' ) ) { // zweiter Versuch ohne die Logbuch-Rohdaten
		list( $ok, $txt ) = mxw_claude( mxan_system(), array( array( 'role' => 'user', 'content' => mxan_sammeln( $uid, false ) ) ), 6000, 'analyse' );
	}
	if ( ! $ok ) { return array( false, (string) $txt ); }
	update_user_meta( $uid, 'mxan_t', array( 'text' => (string) $txt, 'ts' => time() ) ); update_user_meta( $uid, 'mxan_an', 1 );
	return array( true, (string) $txt );
}

// Einmal pro Woche automatisch, nur fuer Konten, die die Analyse schon einmal gestartet haben
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxan_woche' ) ) { wp_schedule_event( time() + 6 * HOUR_IN_SECONDS, 'weekly', 'mxan_woche' ); } } );
add_filter( 'cron_schedules', function ( $s ) { if ( ! isset( $s['weekly'] ) ) { $s['weekly'] = array( 'interval' => WEEK_IN_SECONDS, 'display' => 'Einmal pro Woche' ); } return $s; } );
add_action( 'mxan_woche', function () {
	foreach ( get_users( array( 'meta_key' => 'mxan_an', 'meta_value' => '1', 'fields' => 'ID' ) ) as $uid ) { if ( user_can( (int) $uid, 'manage_options' ) ) { $t = mxan_meta( (int) $uid, 'mxan_t' ); if ( empty( $t['ts'] ) || time() >= (int) $t['ts'] + 6 * DAY_IN_SECONDS ) { mxan_lauf( (int) $uid ); } } }
} );

add_action( 'admin_post_mxan_neu', function () {
	if ( ! mxan_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxan_neu' ); $uid = get_current_user_id();
	$zurueck = isset( $_POST['zurueck'] ) ? esc_url_raw( wp_unslash( $_POST['zurueck'] ) ) : admin_url();
	$l = (int) get_user_meta( $uid, 'mxan_laeuft', true );
	if ( $l && time() - $l < 4 * MINUTE_IN_SECONDS ) { wp_safe_redirect( add_query_arg( 'mxan', 'laeuft', $zurueck ) . '#mxan' ); exit; }
	$t = mxan_meta( $uid, 'mxan_t' ); if ( ! empty( $t['ts'] ) && time() < (int) $t['ts'] + 7 * DAY_IN_SECONDS ) { wp_safe_redirect( add_query_arg( 'mxan', 'woche', $zurueck ) . '#mxan' ); exit; }
	update_user_meta( $uid, 'mxan_laeuft', time() ); delete_user_meta( $uid, 'mxan_fehler' );
	// Zuerst zurueckleiten und die Verbindung beenden, danach laeuft die KI im Hintergrund weiter (die Seite wartet nicht)
	ignore_user_abort( true ); if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 200 ); }
	wp_safe_redirect( add_query_arg( 'mxan', 'laeuft', $zurueck ) . '#mxan' );
	if ( function_exists( 'litespeed_finish_request' ) ) { @litespeed_finish_request(); }
	elseif ( function_exists( 'fastcgi_finish_request' ) ) { @fastcgi_finish_request(); }
	else { header( 'Connection: close' ); }
	mxan_lauf( $uid ); exit;
} );
function mxan_lauf( $uid ) {
	try { list( $ok, $m ) = mxan_erstellen( $uid ); if ( ! $ok ) { update_user_meta( $uid, 'mxan_fehler', mxan_kurz( $m, 400 ) ); } }
	catch ( \Throwable $e ) { update_user_meta( $uid, 'mxan_fehler', 'Fehler: ' . mxan_kurz( $e->getMessage(), 300 ) ); }
	delete_user_meta( $uid, 'mxan_laeuft' );
}
add_action( 'delete_user', function ( $uid ) { delete_user_meta( $uid, 'mxan_t' ); delete_user_meta( $uid, 'mxan_an' ); delete_user_meta( $uid, 'mxan_fehler' ); delete_user_meta( $uid, 'mxan_laeuft' ); } );

function mxan_text_html( $t ) {
	$h = ''; $in = false;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $t ) as $z ) {
		$z = trim( $z );
		if ( '' === $z ) { if ( $in ) { $h .= '</ul>'; $in = false; } continue; }
		if ( 0 === strpos( $z, '## ' ) ) { if ( $in ) { $h .= '</ul>'; $in = false; } $h .= '<h4>' . esc_html( substr( $z, 3 ) ) . '</h4>'; continue; }
		if ( 0 === strpos( $z, '- ' ) ) { if ( ! $in ) { $h .= '<ul style="margin:4px 0 10px 18px">'; $in = true; } $h .= '<li>' . esc_html( substr( $z, 2 ) ) . '</li>'; continue; }
		if ( $in ) { $h .= '</ul>'; $in = false; } $h .= '<p>' . esc_html( $z ) . '</p>';
	}
	return $h . ( $in ? '</ul>' : '' );
}
// Karte fuer "Mein Fortschritt" und die Admin-Seite. $zurueck: Adresse, zu der nach dem Erstellen zurueckgekehrt wird
function mxan_karte_html( $zurueck ) {
	if ( ! mxan_ok() ) { return ''; } $uid = get_current_user_id(); $d = mxan_meta( $uid, 'mxan_t' ); $m = isset( $_GET['mxan'] ) ? sanitize_key( wp_unslash( $_GET['mxan'] ) ) : '';
	$h = '<div class="mxk-card" id="mxan" style="border:2px solid #7c4dff"><h3>🧠 Meine Analyse</h3><p class="mxk-small" style="margin:0 0 8px">Nur für dich (Administratorin). Die KI liest deine eigenen Daten (seit du dabei bist, höchstens 120 Tage, auch die Gespräche mit Alma und Luna) und schreibt eine Auswertung mit einem kurzen Profil. Es ist kein Chat. Sie wird einmal alle 7 Tage neu geschrieben, automatisch oder per Knopf. Dafür werden deine Daten an die KI (Claude) gesendet.</p>';
	$l = (int) get_user_meta( $uid, 'mxan_laeuft', true ); $laeuft = $l && time() - $l < 4 * MINUTE_IN_SECONDS; $fe = (string) get_user_meta( $uid, 'mxan_fehler', true );
	if ( $l && ! $laeuft && '' === $fe ) { $fe = 'Die letzte Erstellung wurde unterbrochen, bevor ein Text fertig war. Bitte versuche es noch einmal.'; }
	$frei = empty( $d['ts'] ) || time() >= (int) $d['ts'] + 7 * DAY_IN_SECONDS;
	if ( $laeuft ) { $h .= '<p class="mxk-msg"><b>⏳ Die Analyse wird gerade geschrieben.</b> Das dauert etwa eine Minute. Diese Seite lädt sich selbst neu.</p><script>setTimeout(function(){location.reload()},8000)</script>'; }
	elseif ( '' !== $fe ) { $h .= '<p class="mxk-fehler"><b>Das hat nicht geklappt:</b> ' . esc_html( $fe ) . '</p>'; }
	if ( ! empty( $d['text'] ) ) { $h .= '<p class="mxk-small"><b>Stand: ' . esc_html( wp_date( 'j. F Y, H:i', (int) $d['ts'] ) ) . '</b></p>' . mxan_text_html( $d['text'] ); }
	elseif ( ! $laeuft ) { $h .= '<p>Noch keine Analyse erstellt. Tippe auf den Knopf, dann liest die KI deine Daten und schreibt sie. Das dauert etwa eine Minute.</p>'; }
	if ( ! $laeuft && ! $frei ) { return $h . '<p class="mxk-small" style="margin-top:12px"><b>🌙 Komm nächste Woche wieder.</b> Die Analyse gibt es einmal alle 7 Tage. Die nächste ist ab ' . esc_html( wp_date( 'l, j. F', (int) $d['ts'] + 7 * DAY_IN_SECONDS ) ) . ' möglich.</p></div>'; }
	return $h . '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="var b=this.querySelector(\'button\');setTimeout(function(){b.disabled=true;b.textContent=\'Wird gestartet …\'},10)"><input type="hidden" name="action" value="mxan_neu"><input type="hidden" name="zurueck" value="' . esc_url( $zurueck ) . '">' . wp_nonce_field( 'mxan_neu', '_wpnonce', true, false ) . '<button class="mxk-btn"' . ( $laeuft ? ' disabled' : '' ) . '>' . ( ! empty( $d['text'] ) ? 'Neue Analyse schreiben' : 'Analyse erstellen' ) . '</button></form></div>';
}

add_action( 'admin_menu', function () {
	$cb = function () { echo '<div class="wrap"><h1>Meine Analyse</h1><style>.wrap .mxk-card{background:#fff;border-radius:12px;padding:16px 20px;max-width:820px;margin-top:14px}.wrap .mxk-btn{background:#5b34d1;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-size:15px;cursor:pointer}.wrap .mxk-msg{color:#1a7f37}.wrap .mxk-fehler{color:#b32d2e}.wrap .mxk-small{color:#50575e}</style>' . ( mxan_ok() ? mxan_karte_html( admin_url( 'admin.php?page=mxan' ) ) : '<p>Dafür fehlt die KI-Verbindung (Modul Wissens-Assistent).</p>' ) . '</div>'; };
	if ( post_type_exists( 'mx_woche' ) ) { add_submenu_page( 'edit.php?post_type=mx_woche', 'Meine Analyse', 'Meine Analyse', 'manage_options', 'mxan', $cb ); }
	else { add_management_page( 'Meine Analyse', 'Meine Analyse', 'manage_options', 'mxan', $cb ); }
}, 31 );
