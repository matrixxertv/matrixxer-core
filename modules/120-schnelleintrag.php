<?php
/**
 * Matrixxer Core: Schnelleintrag (Funktionen mxqe_, Oberfläche mxqe-). BaseCamp, für alle Mitglieder.
 *
 * Ein goldener Blitz-Knopf auf allen BaseCamp-Seiten: in der App und im Handy-Browser schwebt er unten rechts, am Desktop steht er
 * im Kreis-Menü der Unterseiten vor „Mein Tag“ (auf der Übersicht als fester Knopf unten rechts). Ein Tipp öffnet eine Karte mit
 * 16 kleinen Kacheln (4×4): Art antippen, einen Satz schreiben, speichern. Der Eintrag liegt sofort im passenden Bereich.
 *
 * Wohin die Einträge gehen (die Daten bleiben, wo sie sind):
 *   Aspekt, Traumzeichen, Reality Switch → user_meta mxbo_e (modules/88-beobachter.php), Trigger → Logbuch „trig“ (mit Kennung qe),
 *   Glaubenssatz → mxbo_gs, Widerstand → mxbn_ws (ohne „Wogegen“ und Ausweich-Form, bis er ergänzt ist),
 *   Traum, Hypnagog, Astral → Traumjournal (mxnn_save_traum), Lichtblick → eigener Eintragstyp „lichtblick“,
 *   Körper, Gefühl → Tagebuch im Logbuch (beginnt mit „🫀 Körper: “ bzw. „💗 Gefühl: “).
 * Neu sind nur:
 *   user_meta mxqe_l  Sammelstelle: id, ts, a (Art), tx (Kurztext), ref (Kennung im Bereich), d (Tag), st (0 = noch ergänzen, 1 = fertig)
 *   user_meta mxqe_e  eigene Einträge ohne bisherigen Bereich: id, ts, k (erk, wahr, syn, erf, notiz), u (Unterart), tx
 *                     erk, wahr, syn = Karte „Wahrnehmungen & Erkenntnisse“ (Medialität, Im Überblick), erf = Karte „Meine Erfolge“ (Logbuch, Im Überblick)
 * Die Sammelstelle „Meine Schnelleinträge“ listet alles nach Bereich; „Ergänzen“ öffnet die Felder des Bereichs, „Passt so“ hakt ab.
 * Ein Traum wird im Nachtlabor ergänzt (Adresse mit ?qt=Nummer öffnet dort das Traum-Formular).
 */
defined( 'ABSPATH' ) || exit;

function mxqe_ok() { return is_user_logged_in() && function_exists( 'mxco_url' ); }
// Bereiche der Sammelstelle: Name, Symbol, Farbe, Ansicht
function mxqe_bereiche() {
	return array(
		'se' => array( 'Selbsterkenntnis', '🪞', '#b0527a', 'selbsterkenntnis' ),
		'nl' => array( 'Nachtlabor', '🌙', '#2f5f9e', 'nachtlabor' ),
		'ma' => array( 'Matrix & Realität', '🌀', '#3f7f8c', 'matrix' ),
		'we' => array( 'Wahrnehmungen & Erkenntnisse', '✨', '#1f8a63', 'medial' ),
		'lo' => array( 'Logbuch', '📓', '#b8860b', 'privat' ),
		'no' => array( 'Noch ohne Bereich', '📝', '#6b6880', '' ),
	);
}
// Die 16 Arten in der Reihenfolge der Kacheln (4×4): Name, Symbol, Bereich, Frage im Textfeld. Schlüssel nie ändern (stehen in den Einträgen).
function mxqe_arten() {
	return array(
		'asp'   => array( 'Aspekt', '🎭', 'se', 'Was war los? (freiwillig)' ),
		'trig'  => array( 'Trigger', '💥', 'se', 'Was hat dich getriggert?' ),
		'gs'    => array( 'Glaubenssatz', '💭', 'se', 'Wie lautet der Satz?' ),
		'ws'    => array( 'Widerstand', '🛡️', 'se', 'Wogegen wehrt sich etwas in dir?' ),
		'traum' => array( 'Traum', '🌙', 'nl', 'Was weißt du noch? Ein Wort genügt.' ),
		'hyp'   => array( 'Hypnagog · Astral', '🌌', 'nl', 'Was hast du erlebt?' ),
		'tz'    => array( 'Traumzeichen', '👁️', 'ma', 'Was war ungewöhnlich?' ),
		'rs'    => array( 'Reality Switch', '🌀', 'ma', 'Was war anders?' ),
		'erk'   => array( 'Erkenntnis', '💡', 'we', 'Was ist dir klar geworden?' ),
		'wahr'  => array( 'Wahrnehmung', '✨', 'we', 'Was hast du wahrgenommen?' ),
		'syn'   => array( 'Synchronizität', '🔗', 'we', 'Welches Zeichen, welcher Zufall?' ),
		'notiz' => array( 'Notiz für Tagebuch', '📓', 'lo', 'Schreib es einfach auf. Es steht danach in deinem Tagebuch.' ),
		'erf'   => array( 'Erfolg', '🏆', 'lo', 'Was ist dir gelungen?' ),
		'lb'    => array( 'Lichtblick', '🌟', 'lo', 'Was war schön?' ),
		'koe'   => array( 'Körper', '🫀', 'lo', 'Was meldet dein Körper?' ),
		'gef'   => array( 'Gefühl', '💗', 'lo', 'Was fühlst du gerade?' ),
	);
}
// Auswahl in der Eingabe (Dropdown mit kurzer Erklärung): Wert, Name, Erklärung
// „Wie lange war ich weg?“ (seit 1.733.0): wie lange ein Aspekt am Steuer war, bevor ich wieder bei mir war. Schlüssel nie ändern (stehen in den Einträgen), neue hinten anfügen.
function mxqe_weg_stufen() {
	return array( 's' => array( 'Sekunden', 'Nur ein kurzer Moment, dann war ich wieder bei mir.' ), 'm' => array( 'Minuten', 'Ein paar Minuten, bis höchstens eine Stunde.' ), 'h' => array( 'Stunden', 'Mehrere Stunden, der Aspekt hatte den Tag im Griff.' ), 't' => array( 'Tage', 'Ein Tag oder länger.' ) );
}
function mxqe_weg_wahl() { $o = array(); foreach ( mxqe_weg_stufen() as $k => $x ) { $o[] = array( (string) $k, (string) $x[0], (string) $x[1] ); } return $o; }
function mxqe_weg_wert() { $k = sanitize_key( wp_unslash( $_POST['wl'] ?? '' ) ); return isset( mxqe_weg_stufen()[ $k ] ) ? $k : ''; }
function mxqe_wahl() {
	$rs = array(); foreach ( function_exists( 'mxbn_rs_arten' ) ? (array) mxbn_rs_arten() : array() as $x ) { $rs[] = array( (string) $x['k'], (string) $x['n'], (string) $x['e'] ); }
	$asp = array(); // seit 1.970.0 je Aspekt direkt danach seine integrierte Seite, mit kurzer Erklärung
	if ( function_exists( 'mxha_wahl_liste' ) && mxha_wahl_liste() ) { foreach ( mxha_wahl_liste() as $x ) { $asp[] = array( (string) $x['w'], ( $x['i'] ? '✦ ' : '' ) . (string) $x['l'], (string) $x['e'] ); } }
	else { foreach ( function_exists( 'mxbo_aspekte' ) ? (array) mxbo_aspekte() : array() as $n ) { $asp[] = array( (string) $n, (string) $n, '' ); } }
	return array(
		'asp'   => $asp,
		'traum' => array( array( 'traum|nacht', 'Traum (Nacht)', '' ), array( 'klar|nacht', 'Klartraum', 'Du wusstest im Traum, dass du träumst.' ), array( 'traum|mittag', 'Traum (Mittagsschlaf)', '' ) ),
		'hyp'   => array( array( 'hypno|hyp', 'Hypnagoger Zustand', 'Bilder, Klänge oder Körpergefühle an der Schwelle zum Schlaf.' ), array( 'astral|nacht', 'Astralreise', 'Du hast deinen Körper verlassen.' ), array( 'astral_v|nacht', 'Astral-Übung', 'Du hast den Austritt geübt.' ) ),
		'rs'    => $rs,
		'erf'   => array( array( 'lo', 'Logbuch', 'Alltag, Körper und Gefühle' ), array( 'nl', 'Nachtjournal', 'Träume, Klarträume, Astralreisen' ), array( 'se', 'Selbsterkenntnis', 'Aspekte, Trigger, Glaubenssätze' ), array( 'we', 'Medialität', 'Hellsinne, Telepathie, Telekinese' ), array( 'ma', 'Matrix & Realität', 'Reality Switch und Traumzeichen' ) ),
		'wahr'  => array( array( '', 'Art wählen (freiwillig)', '' ), array( 'Zirbeldrüsenflash', 'Zirbeldrüsenflash', 'Ein kurzer Lichtblitz oder Druck im Kopf, oft mit einem plötzlichen Wissen.' ), array( 'Etwas gesehen', 'Etwas gesehen', '' ), array( 'Etwas gehört', 'Etwas gehört', '' ), array( 'Etwas gespürt', 'Etwas gespürt', '' ), array( 'Vorahnung', 'Vorahnung', '' ), array( 'Anderes', 'Anderes', '' ) ),
	);
}
function mxqe_erfb( $v ) { return in_array( (string) $v, array( 'lo', 'nl', 'se', 'we', 'ma' ), true ) ? (string) $v : 'lo'; } // Bereich eines Erfolgs (ohne Angabe: Logbuch)
function mxqe_kinder() { return array( 'we' => array( 'erk', 'wahr', 'syn' ), 'er' => array( 'erf' ) ); } // die beiden eigenen Karten
function mxqe_liste( $uid ) { $l = get_user_meta( $uid, 'mxqe_l', true ); return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array(); }
function mxqe_eigene( $uid ) { $l = get_user_meta( $uid, 'mxqe_e', true ); return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array(); }
function mxqe_kennung( $uid ) { return substr( md5( uniqid( (string) $uid, true ) ), 0, 12 ); }
function mxqe_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $s, 0, $n ) : substr( (string) $s, 0, $n ); }
function mxqe_text( $k, $n ) { return mxqe_len( trim( str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) ) ) ), $n ); }
function mxqe_zeile( $k, $n = 200 ) { return mxqe_len( trim( sanitize_text_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) ) ), $n ); }
function mxqe_fehlt() { return 'Dieser Bereich ist gerade nicht verfügbar.'; }

// Ein Eintrag in seinen Bereich schreiben. $p: w (Aspekt), ak (Art des Reality Switch), ta (Art des Traums), u (Unterart), d und z (Tag und Uhrzeit des Geräts).
// Gibt array( Fehlertext, Kennung im Bereich, fertig (true = nichts zu ergänzen), Tag ) zurück.
function mxqe_speichern( $uid, $id, $a, $tx, $p ) {
	$arten = mxqe_arten(); if ( ! isset( $arten[ $a ] ) ) { return array( 'Bitte tippe an, was du festhalten willst.', '', false, '' ); }
	if ( '' === $tx && 'asp' !== $a ) { return array( 'Bitte schreib kurz auf, was war.', '', false, '' ); }
	$rid = substr( md5( $uid . microtime() . $a ), 0, 10 );
	if ( 'asp' === $a || 'tz' === $a || 'rs' === $a ) {
		if ( ! function_exists( 'mxbo_alle' ) || ! function_exists( 'mxbo_speichern' ) ) { return array( mxqe_fehlt(), '', false, '' ); }
		if ( function_exists( 'mxbn_heute_voll' ) && mxbn_heute_voll( $uid ) ) { return array( 'Für heute reicht es. Bis morgen!', '', false, '' ); }
		$n = array( 'id' => $rid, 'ts' => time(), 'k' => 'asp' === $a ? 'a' : ( 'tz' === $a ? 't' : 's' ), 'w' => '', 't' => mxqe_len( $tx, 1000 ), 'o' => '' );
		if ( 'asp' === $a ) {
			$w = function_exists( 'mxbo_wahl' ) ? mxbo_wahl( (string) ( $p['w'] ?? '' ) ) : ''; if ( '' === $w ) { return array( 'Bitte wähle aus, wer gerade am Steuer ist.', '', false, '' ); } // Aspekt oder integrierte Seite
			$n['w'] = $w;
		} else { $n['oz'] = 0; if ( 'rs' === $a && in_array( (string) ( $p['ak'] ?? '' ), array( 'b', 'r' ), true ) ) { $n['ak'] = (string) $p['ak']; } }
		$e = mxbo_alle( $uid ); $e[] = $n; mxbo_speichern( $uid, $e );
		return array( '', $rid, false, '' );
	}
	if ( 'trig' === $a ) {
		if ( ! function_exists( 'mxbo_t_speichern' ) || ! function_exists( 'mxbo_t_ok' ) || ! mxbo_t_ok() ) { return array( mxqe_fehlt(), '', false, '' ); }
		$d = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $p['d'] ?? '' ) ) ? (string) $p['d'] : wp_date( 'Y-m-d' ); $z = preg_match( '/^\d{2}:\d{2}$/', (string) ( $p['z'] ?? '' ) ) ? (string) $p['z'] : wp_date( 'H:i' );
		$rt = mxbo_t_speichern( $uid, $d, $z, mxqe_len( $tx, 600 ), '', '', '', '', '', '', array( 'qe' => $id ) );
		if ( empty( $rt[0] ) ) { return array( (string) ( $rt[1] ?? 'Das hat nicht geklappt.' ), '', false, '' ); }
		return array( '', $id, false, (string) strtok( (string) $rt[1], '|' ) );
	}
	if ( 'gs' === $a ) {
		if ( ! function_exists( 'mxbo_liste_von' ) ) { return array( mxqe_fehlt(), '', false, '' ); }
		$l = mxbo_liste_von( $uid, 'mxbo_gs' ); $l[] = array( 'id' => $rid, 'ts' => time(), 't' => mxqe_len( $tx, 300 ), 'th' => 'Sonstiges', 'w' => '', 'q' => '', 's' => '', 'n' => '', 'k' => '', 'kc' => 0 );
		update_user_meta( $uid, 'mxbo_gs', array_slice( $l, -1 * ( function_exists( 'mxbo_gs_max' ) ? mxbo_gs_max() : 3000 ) ) );
		return array( '', $rid, false, '' );
	}
	if ( 'ws' === $a ) {
		if ( ! function_exists( 'mxbn_ws_liste' ) ) { return array( mxqe_fehlt(), '', false, '' ); }
		$l = mxbn_ws_liste( $uid ); $l[] = array( 'id' => $id, 'ts' => time(), 'g' => '', 'gf' => '', 'tx' => mxqe_len( $tx, 300 ), 'aw' => '', 'as' => '', 'an' => '', 'st' => '', 'lt' => 0 );
		update_user_meta( $uid, 'mxbn_ws', array_slice( $l, -600 ) );
		return array( '', $id, false, '' );
	}
	if ( 'traum' === $a || 'hyp' === $a ) {
		if ( ! function_exists( 'mxnn_save_traum' ) || ! function_exists( 'mxnn_ok' ) || ! mxnn_ok() ) { return array( mxqe_fehlt(), '', false, '' ); }
		$ok = array(); foreach ( mxqe_wahl()[ $a ] as $x ) { $ok[] = $x[0]; } $ta = in_array( (string) ( $p['ta'] ?? '' ), $ok, true ) ? (string) $p['ta'] : $ok[0]; list( $art, $wann ) = explode( '|', $ta );
		$ex = array(); $z = (array) ( $p['zu'] ?? array() );
		$li = function ( $k, $n = 30 ) use ( $z ) { $o = array(); foreach ( (array) ( $z[ $k ] ?? array() ) as $v ) { if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) { $o[] = mxqe_len( sanitize_text_field( (string) $v ), 120 ); } } return array_slice( $o, 0, $n ); };
		$zl = function ( $k, $n ) use ( $z ) { return mxqe_len( trim( sanitize_text_field( (string) ( is_scalar( $z[ $k ] ?? '' ) ? ( $z[ $k ] ?? '' ) : '' ) ) ), $n ); };
		if ( (int) ( $z['kl'] ?? 0 ) >= 1 && (int) $z['kl'] <= 5 ) { $ex['kl'] = (int) $z['kl']; }
		if ( '' !== $zl( 'titel', 80 ) ) { $ex['titel'] = $zl( 'titel', 80 ); }
		if ( $li( 'gf' ) || $li( 'bi' ) || $li( 'si' ) ) { $ex += array( 'tgda' => 1, 'sida' => 1, 'gf' => $li( 'gf' ), 'bi' => $li( 'bi' ), 'si' => $li( 'si' ) ); }
		if ( $li( 'tz' ) ) { $ex += array( 'tzda' => 1, 'tz' => $li( 'tz' ) ); }
		foreach ( array( 'orte', 'personen' ) as $k ) { if ( '' !== $zl( $k, 300 ) ) { $ex[ $k ] = $zl( $k, 300 ); } }
		if ( (int) ( $z['intens'] ?? 0 ) >= 1 && (int) $z['intens'] <= 5 ) { $ex['intens'] = (int) $z['intens']; }
		if ( '' !== $zl( 'fig', 200 ) ) { $ex['fig'] = $zl( 'fig', 200 ); }
		if ( preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $zl( 'uhr', 5 ) ) ) { $ex['uhr'] = $zl( 'uhr', 5 ); }
		$sl = array(); foreach ( (array) ( $z['sl'] ?? array() ) as $k => $v ) { if ( is_scalar( $v ) && '' !== (string) $v ) { $sl[ sanitize_key( (string) $k ) ] = sanitize_key( (string) $v ); } } if ( $sl ) { $ex += array( 'slda' => 1, 'sl' => $sl ); }
		if ( $li( 'pr' ) ) { $ex += array( 'prda' => 1, 'pr' => $li( 'pr' ) ); }
		if ( $ex && function_exists( 'wp_slash' ) ) { $ex = wp_slash( $ex ); }
		$alt = $_POST; $_POST = array( 'text' => function_exists( 'wp_slash' ) ? wp_slash( $tx ) : $tx, 'art' => $art, 'wann' => $wann ) + $ex; // das Traumjournal liest die Felder selbst
		try { list( $f, $tid ) = mxnn_save_traum( $uid ); } finally { $_POST = $alt; }
		if ( '' !== (string) $f || ! $tid ) { return array( '' !== (string) $f ? (string) $f : 'Das Speichern hat nicht geklappt. Bitte noch einmal.', '', false, '' ); }
		return array( '', (string) (int) $tid, false, '' );
	}
	if ( 'lb' === $a ) {
		if ( ! function_exists( 'mxz_t' ) ) { return array( mxqe_fehlt(), '', false, '' ); } global $wpdb;
		$ok = $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => 'lichtblick', 'tag' => current_time( 'Y-m-d' ), 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1, 'notiz' => mxqe_len( trim( (string) preg_replace( '/\s+/u', ' ', $tx ) ), 400 ) ) );
		if ( false === $ok ) { return array( 'Das Speichern hat nicht geklappt. Bitte noch einmal.', '', false, '' ); }
		return array( '', (string) (int) $wpdb->insert_id, true, '' );
	}
	if ( 'notiz' === $a ) { // seit 1.575.22: direkt ins Tagebuch (kein eigener Bereich mehr)
		if ( ! function_exists( 'mxln_tb_neu' ) || ! function_exists( 'mxln_ok' ) || ! mxln_ok() ) { return array( mxqe_fehlt(), '', false, '' ); }
		$tag = mxln_tag(); $tid = mxln_tb_neu( $tag, mxqe_len( $tx, 5000 ) );
		if ( '' === (string) $tid ) { return array( 'Für heute sind es genug Einträge im Tagebuch.', '', false, '' ); }
		return array( '', (string) $tid, true, $tag );
	}
	if ( 'koe' === $a || 'gef' === $a ) {
		if ( ! function_exists( 'mxln_tb_neu' ) || ! function_exists( 'mxln_ok' ) || ! mxln_ok() ) { return array( mxqe_fehlt(), '', false, '' ); }
		$tag = mxln_tag(); $tid = mxln_tb_neu( $tag, ( 'koe' === $a ? '🫀 Körper: ' : '💗 Gefühl: ' ) . mxqe_len( $tx, 5000 ) );
		if ( '' === (string) $tid ) { return array( 'Für heute sind es genug Einträge im Tagebuch.', '', false, '' ); }
		return array( '', (string) $tid, false, $tag );
	}
	// Erkenntnis, Wahrnehmung, Synchronizität, Erfolg, Notiz: eigene Liste
	$u = ''; if ( 'wahr' === $a ) { foreach ( mxqe_wahl()['wahr'] as $x ) { if ( '' !== $x[0] && $x[0] === (string) ( $p['u'] ?? '' ) ) { $u = $x[0]; } } }
	$l = mxqe_eigene( $uid ); $l[] = array( 'id' => $id, 'ts' => time(), 'k' => $a, 'u' => $u, 'tx' => mxqe_len( $tx, 3000 ) ) + ( 'erf' === $a ? array( 'b' => mxqe_erfb( $p['b'] ?? '' ) ) : array() );
	update_user_meta( $uid, 'mxqe_e', array_slice( $l, -1500 ) );
	return array( '', $id, false, '' );
}
// Gibt es den Eintrag im Bereich noch? (wurde er dort gelöscht, verschwindet er auch aus der Sammelstelle)
function mxqe_ref_da( $uid, $x, &$c ) { // $c: Zwischenspeicher für einen Durchgang (jede Quelle wird nur einmal gelesen)
	$a = (string) ( $x['a'] ?? '' ); $ref = (string) ( $x['ref'] ?? '' ); if ( '' === $ref ) { return false; }
	$ids = function ( $key, $l ) use ( &$c, $uid ) { if ( ! isset( $c[ $uid ][ $key ] ) ) { $m = array(); foreach ( (array) $l() as $y ) { if ( is_array( $y ) && isset( $y['id'] ) ) { $m[ (string) $y['id'] ] = 1; } } $c[ $uid ][ $key ] = $m; } return $c[ $uid ][ $key ]; };
	if ( in_array( $a, array( 'asp', 'tz', 'rs' ), true ) ) { return function_exists( 'mxbo_alle' ) && isset( $ids( 'bo', function () use ( $uid ) { return mxbo_alle( $uid ); } )[ $ref ] ); }
	if ( 'gs' === $a ) { return function_exists( 'mxbo_liste_von' ) && isset( $ids( 'gs', function () use ( $uid ) { return mxbo_liste_von( $uid, 'mxbo_gs' ); } )[ $ref ] ); }
	if ( 'ws' === $a ) { return function_exists( 'mxbn_ws_liste' ) && isset( $ids( 'ws', function () use ( $uid ) { return mxbn_ws_liste( $uid ); } )[ $ref ] ); }
	if ( in_array( $a, array( 'erk', 'wahr', 'syn', 'erf', 'notiz' ), true ) ) { return isset( $ids( 'ei', function () use ( $uid ) { return mxqe_eigene( $uid ); } )[ $ref ] ); }
	if ( 'trig' === $a || 'koe' === $a || 'gef' === $a ) {
		if ( ! function_exists( 'mxtb_eintraege' ) ) { return false; }
		if ( ! isset( $c[ $uid ]['tb'] ) ) { $m = array(); foreach ( (array) mxtb_eintraege() as $y ) { if ( ! is_array( $y ) ) { continue; } foreach ( (array) ( $y['trig'] ?? array() ) as $t ) { if ( is_array( $t ) && ! empty( $t['qe'] ) ) { $m[ 't' . $t['qe'] ] = 1; } } foreach ( (array) ( $y['txl'] ?? array() ) as $t ) { if ( is_array( $t ) && ! empty( $t['id'] ) ) { $m[ 'x' . $t['id'] ] = 1; } } } $c[ $uid ]['tb'] = $m; }
		return isset( $c[ $uid ]['tb'][ ( 'trig' === $a ? 't' : 'x' ) . $ref ] );
	}
	if ( 'traum' === $a || 'hyp' === $a ) { if ( ! function_exists( 'mxtr_t' ) ) { return false; } global $wpdb; return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', (int) $ref, $uid ) ); }
	return true;
}
// Stand für die Oberfläche: o = noch zu ergänzen (neueste zuerst), h = zuletzt fertig (36 Stunden), nwe und ner = Einträge der beiden eigenen Karten
function mxqe_stand( $uid ) {
	$l = mxqe_liste( $uid ); $o = array(); $h = array(); $neu = array(); $weg = false; $ab = time() - 36 * HOUR_IN_SECONDS; $c = array();
	foreach ( $l as $x ) {
		if ( empty( $x['st'] ) && ! mxqe_ref_da( $uid, $x, $c ) ) { $weg = true; continue; }
		$neu[] = $x; $z = array( 'id' => (string) ( $x['id'] ?? '' ), 'a' => (string) ( $x['a'] ?? '' ), 'tx' => (string) ( $x['tx'] ?? '' ), 'ts' => (int) ( $x['ts'] ?? 0 ), 'ref' => (string) ( $x['ref'] ?? '' ) );
		if ( empty( $x['st'] ) ) { $o[] = $z; } elseif ( $z['ts'] >= $ab ) { $h[] = $z; }
	}
	if ( $weg ) { update_user_meta( $uid, 'mxqe_l', $neu ); }
	$nwe = 0; $ner = 0; foreach ( mxqe_eigene( $uid ) as $x ) { $k = (string) ( $x['k'] ?? '' ); if ( 'erf' === $k ) { $ner++; } elseif ( 'notiz' !== $k ) { $nwe++; } }
	return array( 'o' => array_slice( array_reverse( $o ), 0, 150 ), 'h' => array_slice( array_reverse( $h ), 0, 40 ), 'nwe' => $nwe, 'ner' => $ner );
}
function mxqe_index_setzen( $uid, $id, $fn ) { // $fn bekommt den Eintrag und gibt ihn zurück (oder null = entfernen)
	$l = mxqe_liste( $uid ); $o = array(); $da = null;
	foreach ( $l as $x ) { if ( (string) ( $x['id'] ?? '' ) === $id && null === $da ) { $da = $x; $x = $fn( $x ); if ( null === $x ) { continue; } } $o[] = $x; }
	if ( null !== $da ) { update_user_meta( $uid, 'mxqe_l', $o ); } return $da;
}
function mxqe_index_neu( $uid, $id, $a, $tx, $ref, $d, $fertig ) {
	$l = mxqe_liste( $uid ); $l[] = array( 'id' => $id, 'ts' => time(), 'a' => $a, 'tx' => mxqe_len( trim( (string) preg_replace( '/\s+/u', ' ', $tx ) ), 300 ), 'ref' => (string) $ref, 'd' => (string) $d, 'st' => $fertig ? 1 : 0 );
	update_user_meta( $uid, 'mxqe_l', array_slice( $l, -400 ) );
}
// Den Eintrag im Bereich ergänzen (Felder des Bereichs). Gibt einen Fehlertext zurück oder ''.
function mxqe_ergaenzen( $uid, $x ) {
	$a = (string) ( $x['a'] ?? '' ); $ref = (string) ( $x['ref'] ?? '' ); $tx = mxqe_text( 'tx', 3000 ); $asp = mxqe_zeile( 'as' ); if ( '' !== $asp ) { $asp = function_exists( 'mxbo_wahl' ) ? mxbo_wahl( $asp ) : ''; } // Aspekt oder integrierte Seite (seit 1.970.0)
	if ( in_array( $a, array( 'asp', 'tz', 'rs' ), true ) ) {
		if ( ! function_exists( 'mxbo_alle' ) ) { return mxqe_fehlt(); } $e = mxbo_alle( $uid ); $ix = -1; foreach ( $e as $i => $y ) { if ( is_array( $y ) && (string) ( $y['id'] ?? '' ) === $ref ) { $ix = $i; break; } }
		if ( $ix < 0 ) { return 'Der Eintrag wurde nicht gefunden.'; }
		if ( 'asp' === $a ) {
			$bl = sanitize_key( wp_unslash( $_POST['bl'] ?? '' ) ); if ( function_exists( 'mxbn_luecken' ) && isset( mxbn_luecken()[ $bl ] ) ) { $e[ $ix ]['bl'] = $bl; }
			$e[ $ix ]['t'] = mxqe_len( $tx, 1000 ); $e[ $ix ]['o'] = mxqe_zeile( 'ort', 300 );
			$wl = mxqe_weg_wert(); if ( '' !== $wl ) { $e[ $ix ]['wl'] = $wl; } else { unset( $e[ $ix ]['wl'] ); }
		} else {
			$w = 'rs' === $a ? mxqe_zeile( 'w' ) : ''; if ( '' === $w && '' === $tx ) { return 'Bitte schreib auf, was war.'; }
			$e[ $ix ]['w'] = $w; $e[ $ix ]['t'] = mxqe_len( $tx, 1000 ); $ort = mxqe_zeile( 'wo' ); if ( function_exists( 'mxbn_rs_orte' ) && in_array( $ort, mxbn_rs_orte(), true ) ) { $e[ $ix ]['wo'] = $ort; }
			$zn = mxqe_zeile( 'zn', 60 ); if ( 'tz' === $a && '' !== $zn && function_exists( 'mxtr_zeichen_aendern' ) ) { mxtr_zeichen_aendern( $uid, 'add', $zn, '' ); }
		}
		mxbo_speichern( $uid, $e ); return '';
	}
	if ( 'trig' === $a ) {
		if ( '' === $tx ) { return 'Bitte schreib auf, was dich getriggert hat.'; } if ( ! function_exists( 'mxbo_t_speichern' ) || ! function_exists( 'mxtb_eintraege' ) ) { return mxqe_fehlt(); }
		$e = mxtb_eintraege(); $alt = null; $tag = '';
		foreach ( $e as $d => $y ) { if ( ! is_array( $y ) ) { continue; } foreach ( (array) ( $y['trig'] ?? array() ) as $i => $t ) { if ( is_array( $t ) && (string) ( $t['qe'] ?? '' ) === $ref ) { $alt = $t; $tag = (string) $d; unset( $e[ $d ]['trig'][ $i ] ); $e[ $d ]['trig'] = array_values( $e[ $d ]['trig'] ); break 2; } } }
		if ( null === $alt ) { return 'Der Eintrag wurde nicht gefunden.'; } mxtb_eintraege_save( $e ); $st = (int) ( $_POST['st'] ?? 0 );
		$rt = mxbo_t_speichern( $uid, $tag, (string) ( $alt['z'] ?? '' ), mxqe_len( $tx, 600 ), '', mxqe_text( 're', 600 ), mxqe_text( 'da', 600 ), $asp, $st >= 1 && $st <= 5 ? (string) $st : '', mxqe_text( 'wu', 600 ), array( 'qe' => $ref ) + ( '' !== mxqe_weg_wert() ? array( 'wl' => mxqe_weg_wert() ) : array() ) );
		return empty( $rt[0] ) ? (string) ( $rt[1] ?? 'Das hat nicht geklappt.' ) : '';
	}
	if ( 'gs' === $a ) {
		if ( '' === $tx ) { return 'Bitte schreib den Satz auf.'; } if ( ! function_exists( 'mxbo_liste_von' ) ) { return mxqe_fehlt(); } $l = mxbo_liste_von( $uid, 'mxbo_gs' ); $da = false;
		foreach ( $l as $i => $y ) {
			if ( ! is_array( $y ) || (string) ( $y['id'] ?? '' ) !== $ref ) { continue; } $da = true;
			$pl = sanitize_key( wp_unslash( $_POST['pol'] ?? '' ) ); $th = mxqe_zeile( 'th' ); $sv = (int) ( $_POST['s'] ?? 0 );
			$l[ $i ]['t'] = mxqe_len( $tx, 300 ); if ( in_array( $pl, array( 'pos', 'neg' ), true ) ) { $l[ $i ]['pol'] = $pl; } if ( '' !== $th ) { $l[ $i ]['th'] = $th; } $l[ $i ]['w'] = $asp; $l[ $i ]['s'] = $sv >= 1 && $sv <= 5 ? (string) $sv : ''; $l[ $i ]['n'] = 'neg' === $pl ? mxqe_text( 'neu', 300 ) : '';
		}
		if ( ! $da ) { return 'Der Eintrag wurde nicht gefunden.'; } update_user_meta( $uid, 'mxbo_gs', $l ); return '';
	}
	if ( 'ws' === $a ) {
		if ( ! function_exists( 'mxbn_ws_liste' ) ) { return mxqe_fehlt(); } $g = sanitize_key( wp_unslash( $_POST['g'] ?? '' ) ); $aw = sanitize_key( wp_unslash( $_POST['aw'] ?? '' ) );
		if ( ! isset( mxbn_ws_gegen()[ $g ] ) ) { return 'Bitte wähle aus, wogegen sich etwas in dir wehrt.'; } if ( ! isset( mxbn_ws_formen()[ $aw ] ) ) { return 'Bitte wähle aus, wie du ausweichst.'; }
		$l = mxbn_ws_liste( $uid ); $da = false;
		foreach ( $l as $i => $y ) { if ( (string) ( $y['id'] ?? '' ) !== $ref ) { continue; } $da = true; $l[ $i ] = array_merge( $y, array( 'g' => $g, 'gf' => 'gefuehl' === $g ? ( function_exists( 'mxtp_eins_sauber' ) ? mxtp_eins_sauber( 'gf', mxqe_zeile( 'gf', 60 ) ) : mxqe_zeile( 'gf', 60 ) ) : '', 'tx' => mxqe_len( trim( (string) preg_replace( '/\s+/u', ' ', $tx ) ), 300 ), 'aw' => $aw, 'as' => $asp, 'an' => mxqe_text( 'an', 300 ) ) ); }
		if ( ! $da ) { return 'Der Eintrag wurde nicht gefunden.'; } update_user_meta( $uid, 'mxbn_ws', $l ); return '';
	}
	if ( in_array( $a, array( 'erk', 'wahr', 'syn', 'erf' ), true ) ) {
		if ( '' === $tx ) { return 'Bitte schreib zuerst etwas.'; } $l = mxqe_eigene( $uid ); $da = false; $u = mxqe_zeile( 'u', 40 ); $uok = ''; foreach ( mxqe_wahl()['wahr'] as $w ) { if ( '' !== $w[0] && $w[0] === $u ) { $uok = $u; } }
		foreach ( $l as $i => $y ) { if ( (string) ( $y['id'] ?? '' ) === $ref ) { $da = true; $l[ $i ]['tx'] = $tx; if ( 'wahr' === (string) ( $y['k'] ?? '' ) ) { $l[ $i ]['u'] = $uok; } } }
		if ( ! $da ) { return 'Der Eintrag wurde nicht gefunden.'; } update_user_meta( $uid, 'mxqe_e', $l ); return '';
	}
	return ''; // Traum, Körper, Gefühl, Lichtblick: werden im Bereich selbst ergänzt
}
// Den Eintrag auch im Bereich löschen
function mxqe_loeschen( $uid, $x ) {
	$a = (string) ( $x['a'] ?? '' ); $ref = (string) ( $x['ref'] ?? '' ); global $wpdb;
	$ohne = function ( $l ) use ( $ref ) { return array_values( array_filter( (array) $l, function ( $y ) use ( $ref ) { return ! is_array( $y ) || (string) ( $y['id'] ?? '' ) !== $ref; } ) ); };
	if ( in_array( $a, array( 'asp', 'tz', 'rs' ), true ) && function_exists( 'mxbo_alle' ) ) { mxbo_speichern( $uid, $ohne( mxbo_alle( $uid ) ) ); }
	elseif ( 'gs' === $a && function_exists( 'mxbo_liste_von' ) ) { update_user_meta( $uid, 'mxbo_gs', $ohne( mxbo_liste_von( $uid, 'mxbo_gs' ) ) ); }
	elseif ( 'ws' === $a && function_exists( 'mxbn_ws_liste' ) ) { update_user_meta( $uid, 'mxbn_ws', $ohne( mxbn_ws_liste( $uid ) ) ); }
	elseif ( in_array( $a, array( 'erk', 'wahr', 'syn', 'erf', 'notiz' ), true ) && ! ( 'notiz' === $a && '' !== (string) ( $x['d'] ?? '' ) ) ) { update_user_meta( $uid, 'mxqe_e', $ohne( mxqe_eigene( $uid ) ) ); }
	elseif ( 'trig' === $a && function_exists( 'mxtb_eintraege' ) ) { $e = mxtb_eintraege(); foreach ( $e as $d => $y ) { if ( ! is_array( $y ) ) { continue; } foreach ( (array) ( $y['trig'] ?? array() ) as $i => $t ) { if ( is_array( $t ) && (string) ( $t['qe'] ?? '' ) === $ref ) { unset( $e[ $d ]['trig'][ $i ] ); $e[ $d ]['trig'] = array_values( $e[ $d ]['trig'] ); mxtb_eintraege_save( $e ); break 2; } } } }
	elseif ( 'notiz' === $a && '' !== (string) ( $x['d'] ?? '' ) && function_exists( 'mxln_tb_aendern' ) ) { mxln_tb_aendern( (string) $x['d'], $ref, '', true ); }
	elseif ( ( 'koe' === $a || 'gef' === $a ) && function_exists( 'mxln_tb_aendern' ) ) { mxln_tb_aendern( (string) ( $x['d'] ?? '' ), $ref, '', true ); }
	elseif ( ( 'traum' === $a || 'hyp' === $a ) && function_exists( 'mxtr_t' ) ) { $r = $wpdb->get_row( $wpdb->prepare( 'SELECT id, tag FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', (int) $ref, $uid ) ); if ( $r ) { $wpdb->delete( mxtr_t( 'seq' ), array( 'id' => (int) $r->id ) ); if ( function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $r->tag ); } if ( function_exists( 'mxnn_fig_set' ) ) { mxnn_fig_set( $uid, (int) $r->id, '' ); } } }
	elseif ( 'lb' === $a && function_exists( 'mxz_t' ) ) { $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . mxz_t() . " WHERE id=%d AND user_id=%d AND zaehler IN ('lichtblick','dankbarkeit')", (int) $ref, $uid ) ); }
}
// Die beiden eigenen Karten: Einträge einer Gruppe, neueste zuerst
function mxqe_karte( $uid, $g ) {
	$ks = mxqe_kinder()[ $g ] ?? array(); $o = array();
	foreach ( mxqe_eigene( $uid ) as $x ) { if ( in_array( (string) ( $x['k'] ?? '' ), $ks, true ) ) { $o[] = array( 'id' => (string) $x['id'], 'ts' => (int) ( $x['ts'] ?? 0 ), 'k' => (string) $x['k'], 'u' => (string) ( $x['u'] ?? '' ), 'tx' => (string) ( $x['tx'] ?? '' ), 'b' => 'erf' === (string) $x['k'] ? mxqe_erfb( $x['b'] ?? '' ) : '' ); } }
	$o = array_reverse( $o ); usort( $o, function ( $p, $q ) { return $q['ts'] - $p['ts']; } ); return array_slice( $o, 0, 600 ); // zuletzt Eingetragenes zuerst, auch bei gleicher Sekunde
}
add_action( 'wp_ajax_mxqe', function () {
	check_ajax_referer( 'mxqe', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxqe_ok() ) { wp_send_json_error( 'Der Schnelleintrag ist gerade nicht verfügbar.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $r = array();
	$p = array( 'w' => mxqe_zeile( 'w' ), 'ak' => sanitize_key( wp_unslash( $_POST['ak'] ?? '' ) ), 'ta' => preg_replace( '/[^a-z_|]/', '', (string) wp_unslash( $_POST['ta'] ?? '' ) ), 'u' => mxqe_zeile( 'u', 40 ), 'b' => sanitize_key( wp_unslash( $_POST['b'] ?? '' ) ), 'd' => preg_replace( '/[^0-9-]/', '', (string) ( $_POST['d'] ?? '' ) ), 'z' => preg_replace( '/[^0-9:]/', '', (string) ( $_POST['z'] ?? '' ) ) );
	$finde = function () use ( $uid, $id ) { foreach ( mxqe_liste( $uid ) as $x ) { if ( '' !== $id && (string) ( $x['id'] ?? '' ) === $id ) { return $x; } } return null; };
	if ( 'stand' === $o ) { wp_send_json_success( array( 's' => mxqe_stand( $uid ) ) ); }
	if ( 'zus' === $o ) { wp_send_json_success( array( 'z' => mxqe_zus( $uid ) ) ); }
	$zj = json_decode( (string) wp_unslash( $_POST['zu'] ?? '' ), true ); $p['zu'] = is_array( $zj ) ? $zj : array();
	if ( 'karte' === $o ) { $g = sanitize_key( wp_unslash( $_POST['g'] ?? '' ) ); if ( ! isset( mxqe_kinder()[ $g ] ) ) { wp_send_json_error(); } wp_send_json_success( array( 'l' => mxqe_karte( $uid, $g ) ) ); }
	if ( 'neu' === $o ) { // Schnelleintrag: Art und ein Satz
		$a = sanitize_key( wp_unslash( $_POST['a'] ?? '' ) ); $tx = mxqe_text( 'tx', 5000 );
		if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { wp_send_json_error( 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.' ); }
		$nid = mxqe_kennung( $uid ); list( $f, $ref, $fertig, $d ) = mxqe_speichern( $uid, $nid, $a, $tx, $p ); if ( '' !== $f ) { wp_send_json_error( $f ); }
		mxqe_index_neu( $uid, $nid, $a, 'asp' === $a ? $p['w'] . ( '' !== $tx ? ' · ' . $tx : '' ) : $tx, $ref, $d, $fertig ); $r['id'] = $nid;
	} elseif ( 'fertig' === $o ) { // „Passt so“
		if ( ! mxqe_index_setzen( $uid, $id, function ( $x ) { $x['st'] = 1; return $x; } ) ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); }
	} elseif ( 'erg' === $o ) { // im Bereich ergänzen, danach ist er fertig
		$x = $finde(); if ( ! $x ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } $f = mxqe_ergaenzen( $uid, $x ); if ( '' !== $f ) { wp_send_json_error( $f ); }
		$kurz = mxqe_text( 'tx', 300 ); mxqe_index_setzen( $uid, $id, function ( $y ) use ( $kurz ) { $y['st'] = 1; if ( '' !== $kurz && 'asp' !== (string) ( $y['a'] ?? '' ) ) { $y['tx'] = trim( (string) preg_replace( '/\s+/u', ' ', $kurz ) ); } return $y; } );
	} elseif ( 'weg' === $o ) { // löschen, auch im Bereich
		$x = $finde(); if ( ! $x ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } mxqe_loeschen( $uid, $x ); mxqe_index_setzen( $uid, $id, function () { return null; } );
	} elseif ( 'zu' === $o ) { // eine Notiz einem Bereich zuordnen (oder ins Tagebuch legen)
		$x = $finde(); if ( ! $x || 'notiz' !== (string) ( $x['a'] ?? '' ) ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); } $a = sanitize_key( wp_unslash( $_POST['a'] ?? '' ) ); $tx = mxqe_text( 'tx', 5000 );
		if ( '' === $tx ) { foreach ( mxqe_eigene( $uid ) as $y ) { if ( (string) ( $y['id'] ?? '' ) === (string) ( $x['ref'] ?? '' ) ) { $tx = (string) ( $y['tx'] ?? '' ); } } }
		if ( 'tb' === $a ) {
			if ( ! function_exists( 'mxln_tb_neu' ) || ! function_exists( 'mxln_ok' ) || ! mxln_ok() ) { wp_send_json_error( mxqe_fehlt() ); } if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); }
			if ( '' === (string) mxln_tb_neu( mxln_tag(), $tx ) ) { wp_send_json_error( 'Für heute sind es genug Einträge im Tagebuch.' ); }
		} else {
			if ( 'notiz' === $a || ! isset( mxqe_arten()[ $a ] ) ) { wp_send_json_error( 'Bitte wähle aus, wohin die Notiz gehört.' ); }
			$nid = mxqe_kennung( $uid ); list( $f, $ref, $fertig, $d ) = mxqe_speichern( $uid, $nid, $a, $tx, $p ); if ( '' !== $f ) { wp_send_json_error( $f ); }
			mxqe_index_neu( $uid, $nid, $a, 'asp' === $a ? $p['w'] . ( '' !== $tx ? ' · ' . $tx : '' ) : $tx, $ref, $d, $fertig ); $r['id'] = $nid;
		}
		mxqe_loeschen( $uid, $x ); mxqe_index_setzen( $uid, $id, function () { return null; } );
	} elseif ( 'eneu' === $o || 'eup' === $o || 'edel' === $o ) { // die eigenen Karten: neu, ändern, löschen
		$g = sanitize_key( wp_unslash( $_POST['g'] ?? '' ) ); $ks = mxqe_kinder()[ $g ] ?? array(); if ( ! $ks ) { wp_send_json_error(); } $l = mxqe_eigene( $uid ); $tx = mxqe_text( 'tx', 3000 );
		$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); if ( ! in_array( $k, $ks, true ) ) { $k = $ks[0]; } $u = ''; if ( 'wahr' === $k ) { foreach ( mxqe_wahl()['wahr'] as $w ) { if ( '' !== $w[0] && $w[0] === $p['u'] ) { $u = $w[0]; } } }
		if ( 'eneu' === $o ) {
			if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); } $l[] = array( 'id' => mxqe_kennung( $uid ), 'ts' => time(), 'k' => $k, 'u' => $u, 'tx' => $tx ) + ( 'erf' === $k ? array( 'b' => mxqe_erfb( $p['b'] ?? '' ) ) : array() ); $l = array_slice( $l, -1500 );
		} else {
			$da = false;
			foreach ( $l as $i => $y ) {
				if ( '' === $id || (string) ( $y['id'] ?? '' ) !== $id || ! in_array( (string) ( $y['k'] ?? '' ), $ks, true ) ) { continue; } $da = true;
				if ( 'edel' === $o ) { unset( $l[ $i ] ); } else { if ( '' === $tx ) { wp_send_json_error( 'Bitte schreib zuerst etwas.' ); } $l[ $i ]['tx'] = $tx; $l[ $i ]['k'] = $k; $l[ $i ]['u'] = $u; if ( 'erf' === $k ) { $l[ $i ]['b'] = mxqe_erfb( $p['b'] ?? '' ); } }
			}
			if ( ! $da ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); }
		}
		update_user_meta( $uid, 'mxqe_e', array_values( $l ) ); $r['l'] = mxqe_karte( $uid, $g );
	} else { wp_send_json_error(); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( $r + array( 's' => mxqe_stand( $uid ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche: wird auf den BaseCamp-Seiten einmal in den Fuß der Seite gesetzt
// ---------------------------------------------------------------------------
/** Auswahllisten für die Zusatz-Infos beim Traum (Klarheit, Gefühle, Bilder, Sinne, Zeichen, Schlaf, Protokoll): kommen aus dem Nachtlabor-Formular, werden erst beim Öffnen der Karte geladen */
function mxqe_zus( $uid ) {
	if ( ! function_exists( 'mxtr_kat' ) ) { return array(); }
	$kat = mxtr_kat(); $pa = function ( $a ) { $o = array(); foreach ( (array) $a as $k => $l ) { $o[] = array( (string) $k, (string) $l ); } return $o; };
	$fc = function_exists( 'mxnn_form_cfg' ) ? (array) mxnn_form_cfg( $uid ) : array();
	$gf = function_exists( 'mxgf_traum_paare' ) && function_exists( 'mxtr_kat_roh' ) ? mxgf_traum_paare( mxtr_kat_roh()['gefuehl'][1] ?? array() ) : $pa( $kat['gefuehl'][1] ?? array() );
	return array( 'gf' => $gf, 'bi' => $pa( $kat['bild'][1] ?? array() ), 'si' => (array) ( $fc['si'] ?? array() ), 'sl' => (array) ( $fc['sl'] ?? array() ), 'pr' => (array) ( $fc['pr'] ?? array() ),
		'tz' => function_exists( 'mxtr_zeichen_namen' ) ? array_values( (array) mxtr_zeichen_namen( $uid ) ) : array() );
}
function mxqe_hier() {
	if ( ! mxqe_ok() || is_admin() ) { return false; }
	if ( ! ( ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) || ( function_exists( 'mxa_seite_hat' ) && mxa_seite_hat() ) ) ) { return false; }
	return true; // seit 1.561.1 auch im Mentor Portal: der Knopf „Schnell“ in dessen Leiste öffnet die Karte (der schwebende Knopf bleibt dort ausgeblendet)
}
function mxqe_cfg( $uid ) {
	$sprj = function_exists( 'mxbo_sprung_arten_je' ) ? (array) mxbo_sprung_arten_je() : array(); $fo = array(); foreach ( function_exists( 'mxbn_ws_formen' ) ? mxbn_ws_formen() : array() as $k => $x ) { $fo[] = array( (string) $k, (string) $x[0], (string) $x[1] ); }
	$url = function ( $a ) { return mxco_url( $a ); };
	return array(
		'n' => wp_create_nonce( 'mxqe' ), 'u' => admin_url( 'admin-ajax.php' ), 's' => mxqe_stand( $uid ), 'arten' => mxqe_arten(), 'ber' => mxqe_bereiche(), 'wahl' => mxqe_wahl(), 'weg' => mxqe_weg_wahl(),
		'asp' => function_exists( 'mxbo_aspekte' ) ? array_values( (array) mxbo_aspekte() ) : array(), 'lu' => function_exists( 'mxbn_luecken' ) ? mxbn_luecken() : array(),
		'themen' => array_merge( function_exists( 'mxbo_glaub_themen' ) ? array_values( (array) mxbo_glaub_themen() ) : array(), array( 'Sonstiges' ) ),
		'wsg' => function_exists( 'mxbn_ws_gegen' ) ? mxbn_ws_gegen() : array(), 'wsf' => $fo, 'sprj' => $sprj, 'orte' => function_exists( 'mxbn_rs_orte' ) ? mxbn_rs_orte() : array(),
		'unl' => $url( array( 'ansicht' => 'nachtlabor' ) ), 'ulo' => $url( array( 'ansicht' => 'privat' ) ), 'ans' => sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ),
		'aus' => array( 'traum' => function_exists( 'mxnn_save_traum' ) ? 1 : 0, 'lo' => function_exists( 'mxln_tb_neu' ) ? 1 : 0, 'bo' => function_exists( 'mxbo_alle' ) ? 1 : 0, 'lb' => function_exists( 'mxz_t' ) ? 1 : 0 ),
	);
}
function mxqe_html() {
	static $f = false; if ( $f ) { return ''; } $f = true; $uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	return mxqe_css() . '<div class="mxqe" id="mxqe" data-c="' . esc_attr( wp_json_encode( mxqe_cfg( $uid ) ) ) . '"><button type="button" class="mxqe-fab" data-mxqe="1" aria-haspopup="dialog" title="Schnelleintrag: jetzt eintragen, später vervollständigen" aria-label="Schnelleintrag öffnen: jetzt eintragen, später vervollständigen"><i aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="M13.6 1.5 4 13.8h6.1L8.9 22.5 19.5 9.6h-6.4z" fill="#241800"/></svg></i><em data-mxqe-n hidden></em></button></div>' . mxqe_js();
}
add_action( 'wp_footer', function () { if ( mxqe_hier() ) { echo mxqe_html(); } }, 40 ); // phpcs:ignore WordPress.Security.EscapeOutput

function mxqe_css() {
	return '<style>'
	// Knopf: schwebt unten rechts (App, Handy, Übersicht); am Desktop mit Kreis-Menü steht er dort
	. '.mxqe-fab,.mxqe-fab:hover,.mxqe-fab:focus{all:unset;box-sizing:border-box;position:fixed;right:14px;bottom:calc(18px + env(safe-area-inset-bottom,0px));z-index:99980;display:flex;align-items:center;justify-content:center;gap:8px;width:56px;height:56px;padding:0;border-radius:50%;background:linear-gradient(135deg,#f8dc83,#d19a2e);border:2px solid #fff;box-shadow:0 6px 18px rgba(30,16,90,.4);color:#241800;cursor:pointer;-webkit-tap-highlight-color:transparent;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}'
	. '.mxqe-fab i{display:grid;place-items:center;font-style:normal;line-height:1}.mxqe-fab svg,.mxa-mini a.k-schnell svg{display:block}.mxqe-fab:focus-visible{outline:3px solid #4b2fd0;outline-offset:2px}'
	. 'body.mxqe-mp .mxqe-fab{display:none!important}'
	. '.mxqe-fab em,.mxa-mini a.k-schnell em{position:absolute;top:-5px;right:-5px;min-width:22px;height:22px;padding:0 5px;box-sizing:border-box;border-radius:11px;display:grid;place-items:center;background:#17103f;color:#fff;font-style:normal;font-size:12px;font-weight:800;line-height:1;border:2px solid #fff}.mxqe-fab em[hidden],.mxa-mini a.k-schnell em[hidden]{display:none}'
	. '@media(min-width:701px){.mxqe-fab,.mxqe-fab:hover,.mxqe-fab:focus{right:22px;bottom:22px}body.mxqe-menue .mxqe-fab{display:none}}'
	// In der App (seit 1.528.2): unten links und über der unteren Leiste, damit er weder „Mehr“ noch den Plus-Knopf der App verdeckt; seit 1.528.3 überall nur ein kleiner runder Knopf ohne Text
	. 'html.mxapp:not(.mxapp-web) .mxqe-fab,html.mxapp:not(.mxapp-web) .mxqe-fab:hover,html.mxapp:not(.mxapp-web) .mxqe-fab:focus{right:auto;left:14px;bottom:66px;width:48px;height:48px}html.mxapp:not(.mxapp-web) .mxqe-fab svg{width:24px;height:24px}html.mxapp:not(.mxapp-web) .mxqe-ts{bottom:160px}'
	. '.mxa-mini a.k-schnell i{background:linear-gradient(135deg,#f8dc83,#d19a2e)!important;color:#241800!important;border-color:#d19a2e!important}'
	// Hinweiszeile im Bereich
	. '.mxqe-hz,.mxqe-hz:hover,.mxqe-hz:focus{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;width:100%;margin:0 0 10px;padding:9px 14px;border-radius:14px;border:2px solid #d9b34a;background:#fdf6df;color:#3a2a00;font:700 14px/1.3 system-ui,-apple-system,"Segoe UI",sans-serif;cursor:pointer}.mxqe-hz span{flex:1;min-width:0}.mxqe-hz em{font-style:normal;font-weight:800}'
	// Karte
	. '.mxqe-ov{position:fixed;inset:0;z-index:2147482500;display:flex;align-items:flex-end;justify-content:center;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}.mxqe-bg{position:absolute;inset:0;background:rgba(10,7,30,.62)}'
	. '.mxqe-sh{position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:calc(100vh - 24px);max-height:calc(100dvh - 24px);border-radius:22px 22px 0 0;overflow:hidden;background:#fff;color:#14112b;font-size:15px;line-height:1.45;animation:mxqes .2s ease-out}@keyframes mxqes{from{transform:translateY(24px);opacity:.5}to{transform:none;opacity:1}}'
	. '.mxqe-sh *{box-sizing:border-box}.mxqe-kp{display:flex;align-items:center;gap:8px;padding:10px 12px;background:linear-gradient(135deg,#f8dc83,#e0b045);color:#241800}.mxqe-kp>span{flex:1;min-width:0}.mxqe-kp b{display:block;font-size:17px;line-height:1.2}.mxqe-kp small{display:block;font-size:12.5px;line-height:1.3;color:#4a3600}'
	. '.mxqe-sh button{font-family:inherit}.mxqe-x,.mxqe-zb{flex:none;width:38px;height:38px;margin:0;padding:0;border:0;border-radius:50%;background:rgba(36,24,0,.14);color:#241800;font-size:20px;line-height:1;cursor:pointer}'
	. '.mxqe-bd{flex:1;min-height:0;overflow:auto;-webkit-overflow-scrolling:touch;padding:12px}.mxqe-fu{padding:10px 12px calc(10px + env(safe-area-inset-bottom,0px));border-top:1px solid #ece8f6;background:#faf9fd;display:flex;gap:8px;flex-wrap:wrap}.mxqe-fu:empty{display:none}'
	// 16 kleine Kacheln, 4×4, jede Reihe ein Bereich
	. '.mxqe-ek{margin:0 0 10px;padding:9px 12px;border-radius:14px;border:2px solid #e6cf8a;background:#fdf6df;color:#3a2a00;font-size:13.5px;line-height:1.4}.mxqe-ek b{display:block;font-size:14.5px}.mxqe-ek span{display:block}'
	. '.mxqe-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));grid-auto-rows:1fr;gap:7px}'
	. '.mxqe-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-width:0;min-height:74px;margin:0;padding:6px 2px;border:2px solid color-mix(in srgb,var(--c) 45%,#fff);border-radius:14px;background:color-mix(in srgb,var(--c) 8%,#fff);color:#14112b;cursor:pointer;text-align:center;-webkit-tap-highlight-color:transparent}'
	. '.mxqe-k i{font-style:normal;font-size:24px;line-height:1}.mxqe-k b{max-width:100%;font-size:11.5px;line-height:1.15;font-weight:800;hyphens:manual;-webkit-hyphens:manual}.mxqe-k:active{transform:scale(.97)}.mxqe-k:focus-visible{outline:3px solid #4b2fd0;outline-offset:1px}.mxqe-k[disabled]{opacity:.4;cursor:default}'
	// Felder
	. '.mxqe-lb{display:block;margin:10px 0 4px;font-size:13px;font-weight:800;color:#2b2160}.mxqe-lb:first-child{margin-top:0}.mxqe-in,.mxqe-ta,.mxqe-sel{display:block;width:100%;margin:0;padding:10px 12px;border:2px solid #d8d2ec;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4}.mxqe-ta{min-height:104px;resize:vertical}.mxqe-in:focus,.mxqe-ta:focus,.mxqe-sel:focus{outline:0;border-color:#d19a2e}'
	. '.mxqe-er{margin:4px 0 0;font-size:12.5px;line-height:1.35;color:#4a4663}.mxqe-er:empty{display:none}.mxqe-je{margin:8px 0 0;font-size:13.5px;font-weight:700;color:#b3261e}.mxqe-je:empty{display:none}.mxqe-info{margin:0 0 10px;font-size:13.5px;line-height:1.4;color:#4a4663}'
	. '.mxqe-pr,.mxqe-gh,.mxqe-rot{flex:1 1 0;min-width:0;min-height:48px;margin:0;padding:0 14px;border-radius:14px;font-size:15px;font-weight:800;cursor:pointer;-webkit-tap-highlight-color:transparent}.mxqe-pr{border:0;background:linear-gradient(135deg,#f8dc83,#d19a2e);color:#241800}.mxqe-gh{border:2px solid #d8d2ec;background:#fff;color:#2b2160}.mxqe-rot{flex:0 0 auto;border:2px solid #e7b9b5;background:#fff;color:#b3261e}.mxqe-pr[disabled],.mxqe-gh[disabled]{opacity:.55}'
	// Sammelstelle: je Bereich ein Rahmen in der Bereichsfarbe
	. '.mxqe-b{margin:0 0 12px;border:2px solid var(--c);border-radius:16px;overflow:hidden;background:color-mix(in srgb,var(--c) 5%,#fff)}.mxqe-b>h4{display:flex;align-items:center;gap:8px;margin:0;padding:7px 12px;background:var(--c);color:#fff;font-size:14px;font-weight:800;line-height:1.2}.mxqe-b>h4 span{flex:1}.mxqe-b>h4 em{font-style:normal;font-weight:700;font-size:12.5px;opacity:.95}'
	. '.mxqe-r{display:grid;grid-template-columns:30px minmax(0,1fr);gap:2px 10px;align-items:start;padding:10px 12px;border-top:1px solid color-mix(in srgb,var(--c) 22%,#fff)}.mxqe-b>h4+.mxqe-r{border-top:0}.mxqe-r.on{background:color-mix(in srgb,var(--c) 14%,#fff)}.mxqe-r>i{grid-row:1/span 3;font-style:normal;font-size:22px;line-height:1.2}.mxqe-r small{font-size:12px;color:#4a4663}.mxqe-r p{margin:0;font-size:14.5px;line-height:1.4;overflow-wrap:anywhere;white-space:pre-wrap}'
	. '.mxqe-rk{display:flex;gap:6px;margin-top:6px}.mxqe-rk button{min-height:38px;margin:0;padding:0 12px;border-radius:11px;font-size:13.5px;font-weight:800;cursor:pointer}.mxqe-rk .e{border:0;background:var(--c);color:#fff}.mxqe-rk .p{border:2px solid color-mix(in srgb,var(--c) 45%,#fff);background:#fff;color:#14112b}'
	. '.mxqe-leer{margin:18px 0;text-align:center;font-size:15px;color:#4a4663}.mxqe-fd{margin:4px 0 0;border:2px solid #d8d2ec;border-radius:14px;background:#faf9fd}.mxqe-fd>summary{padding:10px 12px;font-size:14px;font-weight:800;color:#2b2160;cursor:pointer}.mxqe-fd .mxqe-r{--c:#6b6880}'
	. '.mxqe-fi{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr) minmax(0,1fr);gap:6px;margin:0 0 10px}.mxqe-fi .mxqe-in,.mxqe-fi .mxqe-sel{padding:8px 10px;font-size:14px}.mxqe-el{display:flex;gap:6px;margin-top:6px}.mxqe-el button{min-height:34px;margin:0;padding:0 10px;border-radius:10px;border:2px solid #d8d2ec;background:#fff;color:#2b2160;font-size:13px;font-weight:800;cursor:pointer}'
	. '.mxqe-ts{position:fixed;left:50%;bottom:calc(92px + env(safe-area-inset-bottom,0px));z-index:2147483000;transform:translate(-50%,12px);max-width:min(92vw,420px);padding:11px 18px;border-radius:14px;background:#17103f;color:#fff;font:700 14.5px/1.35 system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}.mxqe-ts.on{opacity:1;transform:translate(-50%,0)}.mxqe-ts.bad{background:#b3261e}'
	. 'html.mxqe-lock,html.mxqe-lock body{overflow:hidden!important}'
	// Kachel in „Im Überblick“ (Medialität, Logbuch): breite Zeile wie die anderen Kacheln dort
	. '.mxqe-ut,.mxqe-ut:hover,.mxqe-ut:focus{all:unset;box-sizing:border-box;grid-column:1/-1;display:grid;grid-template-columns:30px minmax(0,1fr) auto;align-items:center;column-gap:10px;min-width:0;margin:0;padding:9px 12px;border:2px solid color-mix(in srgb,var(--rc,#1f8a63) 40%,#fff);border-radius:14px;background:color-mix(in srgb,var(--rc,#1f8a63) 7%,#fff);color:#14112b;text-align:left;cursor:pointer;font-family:inherit}.mxqe-ut i{grid-row:1/span 2;font-style:normal;font-size:22px}.mxqe-ut b{font-size:14px;line-height:1.2;color:#14112b}.mxqe-ut small{grid-column:2;font-size:12px;line-height:1.25;color:#4a4663}.mxqe-ut em{grid-column:3;grid-row:1/span 2;font-style:normal;font-size:20px;color:#4a4663}.mxqe-ut:focus-visible{outline:3px solid #4b2fd0;outline-offset:1px}'
	. '@media(min-width:900px){.mxqe-ov{align-items:center}.mxqe-sh{border-radius:22px;max-height:calc(100vh - 60px)}.mxqe-sh.breit{max-width:1000px}.mxqe-sh.breit .mxqe-bd{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;align-items:start}.mxqe-sp{min-width:0}.mxqe-sp.re{position:sticky;top:0;padding:12px;border:2px solid #d8d2ec;border-radius:16px;background:#faf9fd}.mxqe-k{min-height:84px}.mxqe-k i{font-size:27px}.mxqe-k b{font-size:12.5px}}'
	. '.mxqe-chs{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 2px}.mxqe-chs:empty{display:none}.mxqe-chip{margin:0;min-height:36px;padding:0 12px;border-radius:999px;border:2px solid #d19a2e;background:#fff8e6;color:#3a2a08;font:inherit;font-size:14px;font-weight:700;cursor:pointer;-webkit-tap-highlight-color:transparent}'
	. '</style>';
}
function mxqe_js() {
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxqe");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 var S=C.s||{o:[],h:[]},A=C.arten||{},BR=C.ber||{},OV=null,SH=null,KP=null,BD=null,FU=null,TS=null,tt=0,sicht="",offenId="",KL={},Zs={},ZUS=null;
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var breit=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:900px)").matches)};
 var toast=function(x,bad){if(!TS){TS=el("div","mxqe-ts");document.body.appendChild(TS)}TS.textContent=x;TS.className="mxqe-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){TS.className="mxqe-ts"+(bad?" bad":"")},bad?3800:1900)};
 var zwei=function(n){return (n<10?"0":"")+n};
 var jetzt=function(){var d=new Date();return {d:d.getFullYear()+"-"+zwei(d.getMonth()+1)+"-"+zwei(d.getDate()),z:zwei(d.getHours())+":"+zwei(d.getMinutes())}};
 var tagVon=function(ts){var d=new Date(ts*1000);return d.getFullYear()+"-"+zwei(d.getMonth()+1)+"-"+zwei(d.getDate())};
 var wann=function(ts){var d=new Date(ts*1000),h=jetzt().d,g=new Date();g.setDate(g.getDate()-1);var t=tagVon(ts),u=zwei(d.getHours())+":"+zwei(d.getMinutes());if(t===h)return "Heute, "+u+" Uhr";if(t===tagVon(g.getTime()/1000))return "Gestern, "+u+" Uhr";return zwei(d.getDate())+"."+zwei(d.getMonth()+1)+"."+d.getFullYear()+", "+u+" Uhr"};
 var post=function(p,cb){var f=new FormData(),k,j=jetzt();f.append("action","mxqe");f.append("n",C.n);f.append("d",j.d);f.append("z",j.z);for(k in p){if(p.hasOwnProperty(k))f.append(k,p[k])}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success){var d=j.data||{};if(d.s){S=d.s;zahl()}cb("",d)}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)
  }).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.",null)})};
 var melde=function(a){try{document.dispatchEvent(new CustomEvent("mx:schnell",{detail:{a:a}}))}catch(e){}}; // die Seite dahinter lädt ihren Stand neu
 var nOffen=function(){return (S.o||[]).length};
 // Zahl am Knopf, im Kreis-Menü und in den Hinweiszeilen
 var zahl=function(){var n=nOffen();[].forEach.call(document.querySelectorAll("[data-mxqe-n]"),function(e){e.textContent=n>99?"99+":String(n);e.hidden=!n});hinweis();kacheln()};
 var berVon=function(a){return (A[a]||[])[2]||"no"};
 // Auswahl mit Erklärung: opts = [[Wert, Name, Erklärung]]
 var wahlFeld=function(box,label,opts,cur,leer){var s=el("select","mxqe-sel"),er=el("p","mxqe-er"),m={};if(label){var lb=el("label","mxqe-lb",label);box.appendChild(lb)}
  if(leer!=null){var o0=document.createElement("option");o0.value="";o0.textContent=leer;s.appendChild(o0)}
  (opts||[]).forEach(function(x){var v=typeof x==="string"?x:x[0],t=typeof x==="string"?x:x[1],o=document.createElement("option");o.value=v;o.textContent=t;if(String(cur||"")===String(v))o.selected=true;m[v]=typeof x==="string"?"":(x[2]||"");s.appendChild(o)});
  var z=function(){er.textContent=m[s.value]||""};s.addEventListener("change",z);z();if(label)s.setAttribute("aria-label",label);box.appendChild(s);box.appendChild(er);return s};
 var textFeld=function(box,label,wert,ph,klein){if(label)box.appendChild(el("label","mxqe-lb",label));var t=el("textarea","mxqe-ta");t.value=wert||"";if(ph)t.placeholder=ph;if(klein)t.style.minHeight="64px";if(label)t.setAttribute("aria-label",label);box.appendChild(t);return t};
 var zeileFeld=function(box,label,wert,ph){if(label)box.appendChild(el("label","mxqe-lb",label));var t=el("input","mxqe-in");t.type="text";t.value=wert||"";if(ph)t.placeholder=ph;if(label)t.setAttribute("aria-label",label);box.appendChild(t);return t};
 // Karte auf und zu
 var esc=function(e){if(e.key==="Escape"&&OV)zu()};
 var auf=function(){if(OV)return;OV=el("div","mxqe-ov");var bg=el("div","mxqe-bg");bg.onclick=zu;SH=el("div","mxqe-sh");SH.setAttribute("role","dialog");SH.setAttribute("aria-modal","true");SH.setAttribute("aria-label","Schnelleintrag");KP=el("div","mxqe-kp");BD=el("div","mxqe-bd");FU=el("div","mxqe-fu");SH.appendChild(KP);SH.appendChild(BD);SH.appendChild(FU);OV.appendChild(bg);OV.appendChild(SH);document.body.appendChild(OV);document.documentElement.classList.add("mxqe-lock");document.addEventListener("keydown",esc)};
 var zu=function(){if(!OV)return;Zs={};document.removeEventListener("keydown",esc);if(OV.parentNode)OV.parentNode.removeChild(OV);OV=null;sicht="";offenId="";document.documentElement.classList.remove("mxqe-lock")};
 var kopf=function(titel,unter,zurueck){KP.innerHTML="";if(zurueck){var zb=btn("mxqe-zb","‹");zb.setAttribute("aria-label","Zurück");zb.onclick=zurueck;KP.appendChild(zb)}var m=el("span","");m.appendChild(el("b","",titel));if(unter)m.appendChild(el("small","",unter));KP.appendChild(m);var x=btn("mxqe-x","✕");x.setAttribute("aria-label","Schließen");x.onclick=zu;KP.appendChild(x)};
 var leer=function(b){BD.innerHTML="";FU.innerHTML="";SH.className="mxqe-sh"+(b?" breit":"");BD.scrollTop=0};
 var geht=function(a){var u=C.aus||{};if(a==="traum"||a==="hyp")return !!u.traum;if(a==="koe"||a==="gef")return !!u.lo;if(a==="lb")return !!u.lb;if(a==="asp"||a==="trig"||a==="gs"||a==="ws"||a==="tz"||a==="rs")return !!u.bo;return true};
 // 1) Die 16 Kacheln (lange Namen mit Trennstelle, damit sie am Handy sauber umbrechen)
 var TR={gs:"Glaubens&shy;satz",ws:"Wider&shy;stand",tz:"Traum&shy;zeichen",erk:"Erkennt&shy;nis",wahr:"Wahr&shy;nehmung",syn:"Synchro&shy;nizität",hyp:"Hypnagog<br>Astral",rs:"Reality<br>Switch",lb:"Licht&shy;blick"};
 var zeigeKacheln=function(){auf();sicht="k";leer(false);kopf("⚡ Schnelleintrag","Jetzt eintragen, später vervollständigen.");var ek=el("div","mxqe-ek");ek.appendChild(el("b","","Du hast gerade keine Zeit?"));ek.appendChild(el("span","","Sammle hier in einem Satz, was gerade ist. Später gehst du unter „Meine Schnelleinträge“ alles in Ruhe durch, vervollständigst es und wertest es aus."));BD.appendChild(ek);BD.appendChild(el("p","mxqe-lb","Was willst du festhalten?"));
  var g=el("div","mxqe-g4");Object.keys(A).forEach(function(a){var x=A[a],k=btn("mxqe-k","");k.style.setProperty("--c",(BR[x[2]]||[])[2]||"#6b6880");k.appendChild(el("i","",x[1]));var b=el("b","");b.innerHTML=TR[a]||"";if(!b.innerHTML)b.textContent=x[0];k.appendChild(b);k.setAttribute("data-a",a);if(!geht(a))k.disabled=true;k.onclick=function(){zeigeEingabe(a)};g.appendChild(k)});BD.appendChild(g);
  var n=nOffen(),sb=btn(n?"mxqe-pr":"mxqe-gh",n?"📋 Noch zu ergänzen ("+n+")":"📋 Meine Schnelleinträge");sb.onclick=function(){zeigeSammel()};FU.appendChild(sb)};
 // Zusatzfeld je Art (Aspekt, Art des Traums, Art des Reality Switch, Art der Wahrnehmung)
 var zusatz=function(box,a){var w=(C.wahl||{})[a];if(!w||!w.length)return null;
  if(a==="asp")return {k:"w",s:wahlFeld(box,"Wer ist gerade am Steuer?",w,"","Aspekt wählen …")};
  if(a==="traum"||a==="hyp")return {k:"ta",s:wahlFeld(box,"Was war es?",w,w[0][0],null)};
  if(a==="rs")return {k:"ak",s:wahlFeld(box,"Welche Art?",w,w[0][0],null)};
  if(a==="wahr")return {k:"u",s:wahlFeld(box,"Art der Wahrnehmung",w.slice(1),"",w[0][1])};
  if(a==="erf")return {k:"b",s:wahlFeld(box,"Für welchen Bereich?",w,w[0][0],null)};return null};
 // 2) Eingabe: ein Satz, speichern
 var zs0=function(){return {kl:0,titel:"",gf:[],bi:[],si:[],tz:[],pr:[],orte:"",personen:"",intens:0,sl:{},fig:"",uhr:""}};
 var zN=function(Z){var n=0;if(!Z)return 0;["kl","intens"].forEach(function(k){if(Z[k])n++});["titel","orte","personen","fig","uhr"].forEach(function(k){if(String(Z[k]||"").trim())n++});["gf","bi","si","tz","pr"].forEach(function(k){n+=(Z[k]||[]).length});Object.keys(Z.sl||{}).forEach(function(k){if(Z.sl[k])n++});return n};
 // Mehrfachauswahl als Dropdown: gewählte Einträge stehen darunter und lassen sich antippen zum Entfernen
 var mehrFeld=function(box,label,opts,sel,ph){if(label)box.appendChild(el("label","mxqe-lb",label));var s=el("select","mxqe-sel"),ch=el("div","mxqe-chs"),nm={},o0=document.createElement("option");o0.value="";o0.textContent=ph||"Auswählen …";s.appendChild(o0);
  (opts||[]).forEach(function(x){var v=typeof x==="string"?x:x[0],t=typeof x==="string"?x:x[1],o=document.createElement("option");nm[v]=t;o.value=v;o.textContent=t;s.appendChild(o)});
  var z=function(){ch.innerHTML="";sel.forEach(function(v){var c=btn("mxqe-chip",(nm[v]||v)+"  ✕");c.setAttribute("aria-label",(nm[v]||v)+" entfernen");c.onclick=function(){var i=sel.indexOf(v);if(i>-1)sel.splice(i,1);z()};ch.appendChild(c)});[].forEach.call(s.options,function(o){o.hidden=o.value!==""&&sel.indexOf(o.value)>-1})};
  s.addEventListener("change",function(){if(s.value&&sel.indexOf(s.value)<0)sel.push(s.value);s.value="";z()});s.setAttribute("aria-label",label||ph||"Auswahl");box.appendChild(s);box.appendChild(ch);z();return s};
 // Zusatz-Infos beim Traum: eine Karte mit allen Angaben; gespeichert wird erst im Eintrag
 var zeigeZusatz=function(a,vor){var x=A[a];if(!x)return;var Z=Zs[a]||(Zs[a]=zs0()),Zd=ZUS||{};auf();sicht="z";leer(false);kopf("📝 Zusatz-Infos",x[1]+" "+x[0],function(){zeigeEingabe(a,vor)});
  BD.appendChild(el("p","mxqe-info","Alles freiwillig. Gespeichert wird erst im Eintrag, wenn du zurück bist und auf „Speichern“ tippst."));
  var tf=zeileFeld(BD,"Überschrift",Z.titel,"Titel für diesen Eintrag");tf.maxLength=80;tf.addEventListener("input",function(){Z.titel=tf.value});
  var ty=(vor&&/^(hypno|astral)/.test(vor.ta||""))?(/^astral/.test(vor.ta)?"astral":"hypno"):"";
  if(ty&&((Zd.pr||{})[ty]||[]).length)mehrFeld(BD,ty==="astral"?"🌌 Wie weit bist du gekommen?":"🌀 Was ist aufgetaucht?",Zd.pr[ty],Z.pr,"Auswählen …");
  var kl=wahlFeld(BD,"🔆 Wie klar ist die Erinnerung?",[["1","1 · verschwommen"],["2","2"],["3","3"],["4","4"],["5","5 · ganz klar"]],Z.kl?String(Z.kl):"","Auswählen (freiwillig)");kl.addEventListener("change",function(){Z.kl=+kl.value||0});
  mehrFeld(BD,"💜 Gefühle im Traum",Zd.gf||[],Z.gf,"Gefühl auswählen …");
  var st=wahlFeld(BD,"Wie stark war das Gefühl?",[["1","1 · kaum"],["2","2"],["3","3"],["4","4"],["5","5 · sehr stark"]],Z.intens?String(Z.intens):"","Auswählen (freiwillig)");st.addEventListener("change",function(){Z.intens=+st.value||0});
  mehrFeld(BD,"🖼️ Bilder",Zd.bi||[],Z.bi,"Bild auswählen …");
  mehrFeld(BD,"🌬️ Geruch, Klang, Körper",Zd.si||[],Z.si,"Auswählen …");
  mehrFeld(BD,"✨ Traumzeichen",Zd.tz||[],Z.tz,"Traumzeichen auswählen …");
  var of=zeileFeld(BD,"📍 Orte",Z.orte,"Orte, mit Komma getrennt");of.maxLength=200;of.addEventListener("input",function(){Z.orte=of.value});
  var pf=zeileFeld(BD,"👥 Personen",Z.personen,"Personen, mit Komma getrennt");pf.maxLength=200;pf.addEventListener("input",function(){Z.personen=pf.value});
  if((C.asp||[]).length){var fg=wahlFeld(BD,"🎭 Wer warst du im Traum? (Aspekt)",(C.asp||[]).map(function(n){return [n,String(n).replace(/\s*\(Hauptaspekt\)$/,""),""]}),Z.fig,"Auswählen (freiwillig)");fg.addEventListener("change",function(){Z.fig=fg.value})}
  (Zd.sl||[]).forEach(function(q){var f=wahlFeld(BD,"😴 "+q[1],(q[2]||[]).map(function(o){return [o[0],o[1],""]}),(Z.sl||{})[q[0]]||"","Auswählen (freiwillig)");f.addEventListener("change",function(){Z.sl[q[0]]=f.value})});
  var uf=zeileFeld(BD,"🕒 Uhrzeit",Z.uhr,"");uf.type="time";uf.addEventListener("input",function(){Z.uhr=uf.value});
  var ok=btn("mxqe-pr","Übernehmen");ok.onclick=function(){zeigeEingabe(a,vor)};FU.appendChild(ok)};
 // 2) Eingabe: ein Satz, speichern (beim Traum auch: weiter mit Zusatz-Infos)
 var zeigeEingabe=function(a,vor){var x=A[a];if(!x)return;var tr=(a==="traum"||a==="hyp");if(!vor||!tr)Zs[a]=zs0();auf();sicht="e";leer(false);kopf(x[1]+" "+x[0],"Liegt gleich in: "+((BR[x[2]]||[])[0]||""),zeigeKacheln);
  var zs=zusatz(BD,a),ta=textFeld(BD,zs?x[3]:"",'',zs?"":x[3]),je=el("p","mxqe-je");if(vor){ta.value=vor.tx||"";if(zs&&vor.ta){zs.s.value=vor.ta;try{zs.s.dispatchEvent(new Event("change"))}catch(e){}}}
  var zn=tr?zN(Zs[a]):0;if(zn){var hz=el("p","mxqe-info","✓ Zusatz-Infos ergänzt ("+zn+(zn===1?" Angabe":" Angaben")+")");hz.style.fontWeight="700";BD.appendChild(hz)}BD.appendChild(je);
  var sp=btn("mxqe-pr","Speichern"),los=function(){var p={o:"neu",a:a,tx:ta.value};if(zs)p[zs.k]=zs.s.value;if(a==="asp"&&!zs.s.value){je.textContent="Bitte wähle aus, wer gerade am Steuer ist.";return}if(a!=="asp"&&!ta.value.trim()){je.textContent="Bitte schreib kurz auf, was war.";ta.focus();return}
   if(tr&&zN(Zs[a]))p.zu=JSON.stringify(Zs[a]);
   sp.disabled=true;je.textContent="";post(p,function(er){sp.disabled=false;if(er){je.textContent=er;return}Zs[a]=zs0();zu();toast("✓ "+x[0]+" festgehalten");melde(a)})};
  sp.onclick=los;if(tr){var zb=btn("mxqe-gh","Weiter mit Zusatz-Infos ›");zb.onclick=function(){zb.disabled=true;var d={tx:ta.value,ta:zs?zs.s.value:""};if(ZUS){zeigeZusatz(a,d);return}post({o:"zus"},function(er,r){zb.disabled=false;if(er){je.textContent=er;return}ZUS=(r&&r.z)||{};zeigeZusatz(a,d)})};FU.appendChild(zb)}FU.appendChild(sp);try{if(a==="asp")zs.s.focus();else if(!vor)ta.focus()}catch(e){}};
 // 3) Sammelstelle
 var zeileOffen=function(x,c){var a=A[x.a]||["Eintrag","📝"],r=el("div","mxqe-r"+(offenId===x.id?" on":""));r.style.setProperty("--c",c);r.setAttribute("data-id",x.id);r.appendChild(el("i","",a[1]));r.appendChild(el("small","",a[0]+" · "+wann(x.ts)));r.appendChild(el("p","",x.tx||"(ohne Text)"));
  var k=el("div","mxqe-rk"),e=btn("e",x.a==="notiz"?"Zuordnen":"Ergänzen"),p=btn("p","Passt so");e.onclick=function(){zeigeForm(x)};p.onclick=function(){p.disabled=true;post({o:"fertig",id:x.id},function(er){if(er){p.disabled=false;toast(er,1);return}toast("✓ Abgehakt");if(offenId===x.id)offenId="";zeigeSammel()})};k.appendChild(e);if(x.a!=="notiz")k.appendChild(p);r.appendChild(k);return r};
 var listeBau=function(box){var o=S.o||[],h=(S.h||[]).filter(function(x){return tagVon(x.ts)===jetzt().d});
  if(!o.length)box.appendChild(el("p","mxqe-leer","✓ Nichts offen. Alles ist ergänzt."));
  Object.keys(BR).forEach(function(b){var l=o.filter(function(x){return berVon(x.a)===b});if(!l.length)return;var k=el("div","mxqe-b"),hh=el("h4","");k.style.setProperty("--c",BR[b][2]);hh.appendChild(el("span","",BR[b][1]+" "+BR[b][0]));hh.appendChild(el("em","",l.length+" offen"));k.appendChild(hh);l.forEach(function(x){k.appendChild(zeileOffen(x,BR[b][2]))});box.appendChild(k)});
  if(h.length){var d=el("details","mxqe-fd"),sm=el("summary","","✓ Heute schon fertig ("+h.length+")");d.appendChild(sm);h.forEach(function(x){var a=A[x.a]||["Eintrag","📝"],r=el("div","mxqe-r");r.appendChild(el("i","",a[1]));r.appendChild(el("small","",a[0]+" · "+((BR[berVon(x.a)]||[])[0]||"")+" · "+wann(x.ts)));r.appendChild(el("p","",x.tx||""));d.appendChild(r)});box.appendChild(d)}};
 var zeigeSammel=function(){auf();sicht="s";var br=breit();leer(br);kopf("📋 Meine Schnelleinträge","Ergänze in Ruhe, was du schnell festgehalten hast.",zeigeKacheln);
  if(br){var li=el("div","mxqe-sp"),re=el("div","mxqe-sp re");listeBau(li);BD.appendChild(li);BD.appendChild(re);var x=null;(S.o||[]).forEach(function(y){if(y.id===offenId)x=y});if(!x&&(S.o||[]).length){x=S.o[0];offenId=x.id;li.innerHTML="";listeBau(li)}if(x)formBau(x,re,FU);else re.appendChild(el("p","mxqe-leer","Hier erscheinen die Felder zum Ergänzen."))}
  else listeBau(BD);
  if(!br||!(S.o||[]).length){var nb=btn("mxqe-gh","⚡ Neuer Schnelleintrag");nb.onclick=zeigeKacheln;FU.appendChild(nb)}};
 // 4) Ergänzen: die Felder des Bereichs
 var formBau=function(x,box,fu){var a=x.a,art=A[a]||["Eintrag","📝","no",""],je=el("p","mxqe-je"),F={},asps=((C.wahl||{}).asp&&C.wahl.asp.length)?C.wahl.asp:(C.asp||[]),ohneText=x.a==="asp"?(x.tx.indexOf(" · ")>-1?x.tx.slice(x.tx.indexOf(" · ")+3):""):x.tx;
  box.appendChild(el("p","mxqe-info",art[1]+" "+art[0]+" · "+wann(x.ts)));fu.innerHTML="";
  var fertig=function(p,ok){p.id=x.id;post(p,function(er){[].forEach.call(fu.querySelectorAll("button"),function(b){b.disabled=false});if(er){je.textContent=er;return}toast(ok||"✓ Ergänzt");offenId="";melde(p.o==="zu"?p.a:x.a);zeigeSammel()})};
  var los=function(p,ok){je.textContent="";[].forEach.call(fu.querySelectorAll("button"),function(b){b.disabled=true});fertig(p,ok)};
  var weg=btn("mxqe-rot","Löschen");weg.onclick=function(){if(!window.confirm("Diesen Eintrag wirklich löschen? Er verschwindet auch aus seinem Bereich."))return;los({o:"weg"},"Gelöscht")};
  var haupt=function(t,fn){var b=btn("mxqe-pr",t);b.onclick=fn;fu.appendChild(b);fu.appendChild(weg)};
  if(a==="notiz"){F.tx=textFeld(box,"Deine Notiz",x.tx,"");var ziele=[];Object.keys(A).forEach(function(k){if(k!=="notiz"&&geht(k))ziele.push([k,A[k][1]+" "+A[k][0]+" ("+((BR[A[k][2]]||[])[0]||"")+")",""])});if((C.aus||{}).lo)ziele.push(["tb","📓 Tagebuch (Logbuch)",""]);
   var zs=wahlFeld(box,"Wohin gehört sie?",ziele,"","Bereich wählen …"),zb=el("div","");box.appendChild(zb);var zz=null;zs.addEventListener("change",function(){zb.innerHTML="";zz=zusatz(zb,zs.value)});
   box.appendChild(je);haupt("Zuordnen",function(){if(!zs.value){je.textContent="Bitte wähle aus, wohin die Notiz gehört.";return}var p={o:"zu",a:zs.value,tx:F.tx.value};if(zz){if(zs.value==="asp"&&!zz.s.value){je.textContent="Bitte wähle aus, wer gerade am Steuer ist.";return}p[zz.k]=zz.s.value}los(p,"✓ Zugeordnet")});return}
  if(a==="traum"||a==="hyp"){box.appendChild(el("p","",x.tx));box.appendChild(el("p","mxqe-er","Im Nachtlabor ergänzt du Überschrift, Gefühle, Zeichen, Schlaf und alles Weitere."));box.appendChild(je);
   haupt("Im Nachtlabor ergänzen",function(){var u=C.unl+(C.unl.indexOf("?")>-1?"&":"?")+"qt="+encodeURIComponent(x.ref);[].forEach.call(fu.querySelectorAll("button"),function(b){b.disabled=true});post({o:"fertig",id:x.id},function(er){if(er){je.textContent=er;return}location.href=u})});return}
  if(a==="koe"||a==="gef"){box.appendChild(el("p","",x.tx));box.appendChild(el("p","mxqe-er","Der Eintrag steht in deinem Tagebuch. Unter „Wie geht es mir?“ im Logbuch trägst du Körper und Gefühle ausführlich ein."));box.appendChild(je);
   haupt("Im Logbuch ergänzen",function(){[].forEach.call(fu.querySelectorAll("button"),function(b){b.disabled=true});post({o:"fertig",id:x.id},function(er){if(er){je.textContent=er;return}location.href=C.ulo})});return}
  if(a==="asp"){box.appendChild(el("p","","🎭 "+x.tx.split(" · ")[0]));F.bl=wahlFeld(box,"Wie war der Wechsel?",Object.keys(C.lu||{}).map(function(k){return [k,C.lu[k],""]}),"","Auswählen (freiwillig)");F.tx=textFeld(box,"Was war los?",ohneText,"",1);F.ort=zeileFeld(box,"Wo oder mit wem?","","Zum Beispiel: Arbeit, Partner");F.wl=wahlFeld(box,"Wie lange war ich weg?",C.weg||[],"","Auswählen (freiwillig)");
   box.appendChild(je);haupt("Speichern & fertig",function(){los({o:"erg",bl:F.bl.value,tx:F.tx.value,ort:F.ort.value,wl:F.wl.value})});return}
  if(a==="trig"){F.tx=textFeld(box,"Was hat dich getriggert?",x.tx,"",1);F.re=textFeld(box,"Meine Reaktion","","",1);F.da=textFeld(box,"Was lag darunter?","","",1);F.as=wahlFeld(box,"Welcher Aspekt hat reagiert?",asps,"","Auswählen (freiwillig)");F.st=wahlFeld(box,"Wie stark?",[["1","1 · kaum"],["2","2 · leicht"],["3","3 · mittel"],["4","4 · stark"],["5","5 · sehr stark"]],"","Auswählen (freiwillig)");F.wu=textFeld(box,"So wäre ich als wahres Selbst","","",1);F.wl=wahlFeld(box,"Wie lange war ich weg?",C.weg||[],"","Auswählen (freiwillig)");
   box.appendChild(je);haupt("Speichern & fertig",function(){los({o:"erg",tx:F.tx.value,re:F.re.value,da:F.da.value,as:F.as.value,st:F.st.value,wu:F.wu.value,wl:F.wl.value})});return}
  if(a==="gs"){F.pol=wahlFeld(box,"Positiv oder negativ?",[["pos","Positiv: er trägt mich"],["neg","Negativ: er bremst mich"]],"","Auswählen …");F.th=wahlFeld(box,"Thema",C.themen||[],"Sonstiges",null);F.tx=textFeld(box,"Der Glaubenssatz",x.tx,"",1);var nb=el("div","");nb.hidden=true;box.appendChild(nb);F.neu=textFeld(nb,"Dein neuer hilfreicher Glaubenssatz","","",1);F.pol.addEventListener("change",function(){nb.hidden=F.pol.value!=="neg"});
   F.as=wahlFeld(box,"Zu welchem Aspekt gehört er?",asps,"","Auswählen (freiwillig)");F.s=wahlFeld(box,"Wie stark wirkt er?",[["1","1 · kaum"],["2","2 · leicht"],["3","3 · mittel"],["4","4 · stark"],["5","5 · sehr stark"]],"","Auswählen (freiwillig)");
   box.appendChild(je);haupt("Speichern & fertig",function(){los({o:"erg",pol:F.pol.value,th:F.th.value,tx:F.tx.value,neu:F.neu.value,as:F.as.value,s:F.s.value})});return}
  if(a==="ws"){F.g=wahlFeld(box,"Wogegen wehrt sich etwas in dir?",Object.keys(C.wsg||{}).map(function(k){return [k,C.wsg[k],""]}),"","Auswählen …");var gb=el("div","");gb.hidden=true;box.appendChild(gb);if(window.mxTipp){gb.appendChild(el("label","mxqe-lb","Welches Gefühl?"));F.gf={value:""};window.mxTipp(gb,{art:"gf",ein:1,sel:"",chg:function(v,cb){F.gf.value=v||"";cb(0)}})}else F.gf=zeileFeld(gb,"Welches Gefühl?","","Zum Beispiel: Traurig");F.g.addEventListener("change",function(){gb.hidden=F.g.value!=="gefuehl"});
   F.tx=zeileFeld(box,"In deinen Worten",x.tx,"");F.aw=wahlFeld(box,"Wie weichst du aus?",C.wsf||[],"","Auswählen …");F.as=wahlFeld(box,"Welcher Aspekt wehrt sich?",asps,"","Auswählen (freiwillig)");F.an=textFeld(box,"Die Angst dahinter","","",1);
   box.appendChild(je);haupt("Speichern & fertig",function(){if(!F.g.value){je.textContent="Bitte wähle aus, wogegen sich etwas in dir wehrt.";return}if(!F.aw.value){je.textContent="Bitte wähle aus, wie du ausweichst.";return}los({o:"erg",g:F.g.value,gf:F.gf.value,tx:F.tx.value,aw:F.aw.value,as:F.as.value,an:F.an.value})});return}
  if(a==="rs"||a==="tz"){if(a==="rs"){var m=0,alle=[];Object.keys(C.sprj||{}).forEach(function(k){(C.sprj[k]||[]).forEach(function(v){if(alle.indexOf(v)<0)alle.push(v)})});F.w=wahlFeld(box,"Was war anders?",alle,"","Auswählen (freiwillig)")}
   F.tx=textFeld(box,a==="rs"?"Was ist passiert?":"Was war ungewöhnlich?",x.tx,"",1);F.wo=wahlFeld(box,"Wo war es?",C.orte||[],"","Auswählen (freiwillig)");if(a==="tz")F.zn=zeileFeld(box,"Als Traumzeichen in meine Liste übernehmen","","Ein Wort, zum Beispiel: Wasser (freiwillig)");
   box.appendChild(je);haupt("Speichern & fertig",function(){los({o:"erg",w:F.w?F.w.value:"",tx:F.tx.value,wo:F.wo.value,zn:F.zn?F.zn.value:""})});return}
  // Erkenntnis, Wahrnehmung, Synchronizität, Erfolg
  if(a==="wahr"){var w=(C.wahl||{}).wahr||[];F.u=wahlFeld(box,"Art der Wahrnehmung",w.slice(1),"",(w[0]||["","Art wählen (freiwillig)"])[1])}
  F.tx=textFeld(box,art[3],x.tx,"");box.appendChild(je);haupt("Speichern & fertig",function(){los({o:"erg",tx:F.tx.value,u:F.u?F.u.value:""})})};
 var zeigeForm=function(x){offenId=x.id;if(breit()){zeigeSammel();return}auf();sicht="f";leer(false);var a=A[x.a]||["Eintrag","📝"];kopf(x.a==="notiz"?"Notiz zuordnen":a[0]+" ergänzen","",function(){offenId="";zeigeSammel()});formBau(x,BD,FU)};
 // 5) Die eigenen Karten: Wahrnehmungen & Erkenntnisse (we), Meine Erfolge (er)
 var KT={we:["✨ Wahrnehmungen & Erkenntnisse","Zirbeldrüsenflash, Zeichen, Einsichten: alles, was sich zeigt.",["erk","wahr","syn"]],er:["🏆 Meine Erfolge","Was dir gelungen ist. Zum Nachlesen, wenn du es brauchst.",["erf"]]},kf={q:"",j:"",m:""},kEd="",erB="",erN=function(b){var r="Logbuch";((C.wahl||{}).erf||[]).forEach(function(w){if(w[0]===b)r=w[1]});return r};
 var zeigeKarte=function(g){var K=KT[g];if(!K)return;auf();sicht="c:"+g;leer(false);kopf(K[0],K[1]);var L=KL[g];
  if(!L){BD.appendChild(el("p","mxqe-leer","Lädt …"));post({o:"karte",g:g},function(er,d){if(er){toast(er,1);return}KL[g]=d.l||[];if(sicht==="c:"+g)zeigeKarte(g)});return}
  var form=function(box,x){var kw=null,uw=null,bw=null,ub=el("div","");if(K[2].length>1){kw=wahlFeld(box,"Was war es?",K[2].map(function(k){return [k,A[k][1]+" "+A[k][0],""]}),x?x.k:K[2][0],null)}box.appendChild(ub);
   var uz=function(){ub.innerHTML="";uw=null;if((kw?kw.value:K[2][0])==="wahr"){var w=(C.wahl||{}).wahr||[];uw=wahlFeld(ub,"Art der Wahrnehmung",w.slice(1),x?x.u:"",(w[0]||["","Art wählen (freiwillig)"])[1])}};if(kw)kw.addEventListener("change",uz);uz();if(g==="er"){bw=wahlFeld(box,"Für welchen Bereich?",(C.wahl||{}).erf||[],x&&x.b?x.b:(erB||"lo"),null)}
   var ta=textFeld(box,x?"":"Neuer Eintrag",x?x.tx:"",x?"":"Schreib es auf …",1),je=el("p","mxqe-je");box.appendChild(je);var z=el("div","mxqe-el"),sp=btn("","Speichern");sp.style.cssText="border:0;background:linear-gradient(135deg,#f8dc83,#d19a2e);color:#241800;min-height:42px;padding:0 18px";
   sp.onclick=function(){if(!ta.value.trim()){je.textContent="Bitte schreib zuerst etwas.";return}sp.disabled=true;var p={o:x?"eup":"eneu",g:g,k:kw?kw.value:K[2][0],u:uw?uw.value:"",b:bw?bw.value:"",tx:ta.value};if(x)p.id=x.id;post(p,function(er,d){sp.disabled=false;if(er){je.textContent=er;return}KL[g]=d.l||[];kEd="";toast("✓ Gespeichert");zeigeKarte(g)})};z.appendChild(sp);
   if(x){var ab=btn("","Abbrechen");ab.onclick=function(){kEd="";zeigeKarte(g)};z.appendChild(ab)}box.appendChild(z)};
  var nb=el("div","mxqe-b");nb.style.setProperty("--c",g==="we"?"#1f8a63":"#b8860b");var nh=el("h4","");nh.appendChild(el("span","","＋ Neu festhalten"));nb.appendChild(nh);var ni=el("div","");ni.style.padding="10px 12px";form(ni,null);nb.appendChild(ni);BD.appendChild(nb);
  if(!L.length){BD.appendChild(el("p","mxqe-leer","Noch nichts festgehalten. Der Blitz-Knopf ⚡ ist der schnellste Weg."));return}
  var fi=el("div","mxqe-fi"),su=el("input","mxqe-in"),sj=el("select","mxqe-sel"),sm=el("select","mxqe-sel"),o1=function(s,v,t,c){var o=document.createElement("option");o.value=v;o.textContent=t;if(String(c)===String(v))o.selected=true;s.appendChild(o)},js={};
  su.type="search";su.placeholder="Suchen …";su.value=kf.q;su.setAttribute("aria-label","Suchen");sj.setAttribute("aria-label","Jahr");sm.setAttribute("aria-label","Monat");o1(sj,"","Jahr",kf.j);L.forEach(function(x){js[new Date(x.ts*1000).getFullYear()]=1});Object.keys(js).sort().reverse().forEach(function(y){o1(sj,y,y,kf.j)});o1(sm,"","Monat",kf.m);["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"].forEach(function(t,k){o1(sm,k+1,t,kf.m)});
  if(g==="er"){var sb2=el("select","mxqe-sel");sb2.setAttribute("aria-label","Bereich");o1(sb2,"","Alle Bereiche",erB);((C.wahl||{}).erf||[]).forEach(function(w){o1(sb2,w[0],w[1],erB)});sb2.onchange=function(){erB=sb2.value;fuell()};fi.appendChild(sb2)}fi.appendChild(su);fi.appendChild(sj);fi.appendChild(sm);BD.appendChild(fi);var vl=el("div","mxqe-b");vl.style.setProperty("--c",g==="we"?"#1f8a63":"#b8860b");BD.appendChild(vl);
  var fuell=function(){vl.innerHTML="";var hh=el("h4",""),q=kf.q.toLowerCase(),tr=L.filter(function(x){var d=new Date(x.ts*1000);if(kf.j&&String(d.getFullYear())!==String(kf.j))return false;if(kf.m&&String(d.getMonth()+1)!==String(kf.m))return false;if(g==="er"&&erB&&(x.b||"lo")!==erB)return false;return !q||(x.tx+" "+x.u+" "+(A[x.k]||[""])[0]).toLowerCase().indexOf(q)>-1});
   hh.appendChild(el("span","",g==="we"?"Verlauf Wahrnehmungen & Erkenntnisse":"Erfolge"+(erB?" · "+erN(erB):" · alle Bereiche")));hh.appendChild(el("em","",tr.length+(tr.length===1?" Eintrag":" Einträge")));vl.appendChild(hh);
   if(!tr.length){var le=el("p","mxqe-leer","Dazu gibt es keinen Eintrag.");vl.appendChild(le);return}
   tr.slice(0,200).forEach(function(x){var a=A[x.k]||["Eintrag","📝"],r=el("div","mxqe-r");r.appendChild(el("i","",a[1]));if(kEd===x.id){var eb=el("div","");eb.style.gridColumn="2";form(eb,x);r.appendChild(eb);vl.appendChild(r);return}
    r.appendChild(el("small","",(g==="er"?erN(x.b||"lo"):a[0])+(x.u?" · "+x.u:"")+" · "+wann(x.ts)));r.appendChild(el("p","",x.tx));var z=el("div","mxqe-el"),e=btn("","✏️ Ändern"),d=btn("","Löschen");e.onclick=function(){kEd=x.id;fuell()};
    d.onclick=function(){if(!window.confirm("Diesen Eintrag wirklich löschen?"))return;post({o:"edel",g:g,id:x.id},function(er,dd){if(er){toast(er,1);return}KL[g]=dd.l||[];toast("Gelöscht");zeigeKarte(g)})};z.appendChild(e);z.appendChild(d);r.appendChild(z);vl.appendChild(r)})};
  su.oninput=function(){kf.q=su.value;fuell()};sj.onchange=function(){kf.j=sj.value;fuell()};sm.onchange=function(){kf.m=sm.value;fuell()};fuell()};
 // Hinweiszeile oben im Bereich: so viele Schnelleinträge sind hier noch zu ergänzen
 var bereichHier=function(){var a=C.ans||"";if(a==="durchlauf")return "*";if(a==="matrix")return "ma";if(a==="selbsterkenntnis"||a==="beobachter")return "se";if(a==="nachtlabor")return "nl";if(a==="privat")return "lo";if(a==="medial")return "we";return ""};
 var hinweis=function(){var b=bereichHier(),alt=document.querySelector(".mxqe-hz");if(!b){if(alt)alt.remove();return}var n=(S.o||[]).filter(function(x){return b==="*"||berVon(x.a)===b}).length;
  if(!n){if(alt)alt.remove();return}var anker=document.getElementById("mxbn")||document.getElementById("mxnn")||document.getElementById("mxln")||document.getElementById("mxme")||document.querySelector(".mxdd")||document.querySelector(".mxci");if(!anker||!anker.parentNode){if(alt)alt.remove();return}
  var z=alt||btn("mxqe-hz","");z.innerHTML="";z.appendChild(el("span","","⚡ "+n+(n===1?" Schnelleintrag":" Schnelleinträge")+(b==="*"?"":" hier")+" noch zu ergänzen"));z.appendChild(el("em","","Öffnen ›"));z.setAttribute("data-mxqe-s","1");if(!alt)anker.parentNode.insertBefore(z,anker)};
 // Kacheln in „Im Überblick“: Medialität (Wahrnehmungen & Erkenntnisse) und Logbuch (Meine Erfolge)
 var kachel=function(kl,g,bz,ic,t,s){var k=btn(kl,"");k.setAttribute("data-mxqe-k",g);if(bz)k.setAttribute("data-mxqe-b",bz);k.appendChild(el("i","",ic));k.appendChild(el("b","",t));k.appendChild(el("small","",s));return k};
 // je Bereich dieselben zwei Wege: im Überblick die Kachel „Erfolge“ (gleiche Karte überall, mit Auswahl des Bereichs), in Medialität zusätzlich „Wahrnehmungen & Erkenntnisse“
 var kacheln=function(){var ne=S.ner||0,s2=ne?ne+(ne===1?" Erfolg":" Erfolge")+" festgehalten":"Was dir gelungen ist",nw=S.nwe||0,s1=nw?nw+(nw===1?" Eintrag":" Einträge")+" · Einsichten und Zeichen":"Einsichten und Zeichen festhalten";
  var setz=function(l,g,bz,kl,ic,t,s){var b=l.querySelector('[data-mxqe-k="'+g+'"]');if(!b){b=kachel(kl,g,bz,ic,t,s);var v=l.querySelector("button:not([data-mxqe-k]),a");["--c","--f","--rc"].forEach(function(nm){var w=(v&&v.style.getPropertyValue(nm))||l.style.getPropertyValue(nm);if(w)b.style.setProperty(nm,w)});l.appendChild(b)}else{var sm=b.querySelector("small");if(sm&&sm.textContent!==s)sm.textContent=s}};
  var m=document.querySelector("#mxme .mxme-ug");if(m){setz(m,"we","","mxme-ut","✨","Wahrnehmungen & Erkenntnisse",s1);setz(m,"er","we","mxme-ut","🏆","Erfolge",s2)}
  var l=document.querySelector(".mxln-ubg");if(l){var eo2=l.querySelector('[data-mxqe-k="er"]');if(eo2)eo2.remove()}
  var bn=document.querySelector("#mxbn .mxbn-ueb .mxbn-ug");if(bn){var eo=bn.querySelector('[data-mxqe-k="er"]');if(eo)eo.remove()}};
 // Knopf im Kreis-Menü der Unterseiten (Desktop): ganz vorne vor „Mein Tag“
 var menue=function(){var m=document.querySelector(".mxa-mini");if(!m||m.querySelector(".k-schnell"))return;var a=document.createElement("a");a.className="k-schnell";a.href="#";a.setAttribute("data-mxqe","1");a.setAttribute("role","button");a.title="Schnelleintrag: jetzt eintragen, später vervollständigen";a.innerHTML='<i><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="M13.6 1.5 4 13.8h6.1L8.9 22.5 19.5 9.6h-6.4z" fill="#241800"/></svg><em data-mxqe-n hidden></em></i><span>Schnell</span>';var vor=m.querySelector(".k-todo")||m.querySelector("a:not(.k-zurueck):not(.k-zaehler)");m.insertBefore(a,vor||null);document.body.classList.add("mxqe-menue");zahl()};
 document.addEventListener("click",function(e){var t=e.target.closest?e.target:null;if(!t)return;var k=t.closest("[data-mxqe-k]");if(k){e.preventDefault();e.stopPropagation();if(k.getAttribute("data-mxqe-k")==="er"){erB=k.getAttribute("data-mxqe-b")||"";kEd=""}zeigeKarte(k.getAttribute("data-mxqe-k"));return}
  if(t.closest("[data-mxqe-s]")){e.preventDefault();zeigeSammel();return}if(t.closest("[data-mxqe]")){e.preventDefault();zeigeKacheln()}},true);
 var start=function(){if(document.querySelector(".mxpl"))document.body.classList.add("mxqe-mp");menue();zahl();setTimeout(function(){menue();zahl()},400);var z=0,mo=function(){clearTimeout(z);z=setTimeout(kacheln,60)};["mxme","mxln","mxnn","mxbn"].forEach(function(id){var r=document.getElementById(id);if(r&&window.MutationObserver)new MutationObserver(mo).observe(r,{childList:true,subtree:true})})};
 if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",start);else start();
 if(/[?&]schnell=1/.test(location.search)){zeigeKacheln()}else if(/[?&]schnell=liste/.test(location.search)){zeigeSammel()}
 window.mxqeAuf=zeigeKacheln;
})();
JS . '</script>';
}
