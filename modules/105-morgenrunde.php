<?php
/**
 * Matrixxer Core: Morgen-Runde (Funktionen mxmr_, Oberfläche mxmr-). Test, zuerst nur Administratoren.
 *
 * „Eintragen an einer Stelle“: Ein Fenster in „Dein Tag“ fragt morgens einmal alles ab und legt es dort ab, wo es hingehört:
 *   1. Traum           → Nachtlabor (Traumjournal, Tabelle seq)
 *   2. Schlaf          → Nachtlabor (Schlafdaten am Traum-Eintrag) und Logbuch (Körper: Dauer, Qualität)
 *   3. Stimmung/Energie/Gefühle → Logbuch (Check In, Tageszeit „Morgens“)
 *   4. Start-Aspekt    → Beobachter
 *   5. Intention       → Nachtlabor (Intention für die Nacht)
 * Alles zum Antippen (keine Auswahllisten), jeder Schritt lässt sich überspringen, gespeichert wird sofort und ohne Seitenwechsel.
 * Die Kacheln in „Dein Tag“ haken sich danach von selbst ab (Ereignis „mxdd:ok“).
 *
 * Braucht modules/99-dein-tag.php (Haken „mxdd_oben“). Die einzelnen Schritte nutzen die Speicherorte der jeweiligen Module.
 * Für alle freigegeben. Wieder nur für Admins: Option mxmr_alle auf 0 setzen.
 * Eigener Speicher: user_meta mxmr_d (je Tag: sid = Traum-Eintrag dieser Runde, sl = Schlafangaben).
 *
 * Dazu die Tagesaufgabe „Intention wiederholen“ (10 Mal am Tag, zählt per Tipp wie Dankbarkeit): Kachel im Bereich Nachtlabor
 * von „Dein Tag“ (über mxht_items_roh in modules/86-heute.php), Zählstand in user_meta mxmr_iw (Tag => Anzahl).
 */
defined( 'ABSPATH' ) || exit;

function mxmr_ok() {
	return is_user_logged_in() && ( current_user_can( 'manage_options' ) || '0' !== (string) get_option( 'mxmr_alle', '1' ) );
}
function mxmr_tag() { return current_time( 'Y-m-d' ); }
function mxmr_schritte() { return array( 'traum' => 'Traum', 'schlaf' => 'Schlaf', 'stimmung' => 'Stimmung und Energie', 'aspekt' => 'Start-Aspekt', 'intention' => 'Intention' ); }

// ---------------------------------------------------------------------------
// Auswahlen zum Antippen
// ---------------------------------------------------------------------------
function mxmr_traum_arten() {
	return array( 'traum' => array( '🌙', 'Traum' ), 'klar' => array( '✨', 'Klartraum' ), 'praeluzid' => array( '🌗', 'Präluzid' ), 'astral' => array( '🌌', 'Astralreise' ),
		'realitaet' => array( '🔀', 'Andere Realität' ), 'leben' => array( '⏳', 'Anderes Leben' ), 'hypno' => array( '🌀', 'Hypnagog' ) );
}
// Schlafdauer: gleiche Schlüssel wie im Traumjournal (mxtr_schlaf_listen), nur kürzer beschriftet
function mxmr_dauer() { return array( 'u3' => 'unter 3', '3' => '3 bis 4', '4' => '4 bis 5', '5' => '5 bis 6', '6' => '6 bis 7', '7' => '7 bis 8', '8' => '8 bis 9', '9' => '9 bis 10', 'u10' => 'über 10' ); }
// … und was das im Logbuch (Körper, „Wie lange habe ich geschlafen?“) heißt
function mxmr_dauer_logbuch( $k ) {
	$m = array( 'u3' => 'Unter 3 Stunden', '3' => '3 bis 4 Stunden', '4' => '4 bis 5 Stunden', '5' => '5 bis 6 Stunden', '6' => '6 bis 7 Stunden', '7' => '7 bis 8 Stunden',
		'8' => '8 bis 9 Stunden', '9' => '9 bis 10 Stunden', 'u10' => 'Über 10 Stunden' );
	return $m[ (string) $k ] ?? '';
}
function mxmr_erholt() { return array( array( 1, '😵', 'Völlig erschöpft' ), array( 2, '🥱', 'Müde' ), array( 3, '😐', 'Es geht so' ), array( 4, '🙂', 'Ausgeruht' ), array( 5, '😄', 'Sehr ausgeruht' ) ); }
function mxmr_energie() { return array( array( 1, '1', 'Leer' ), array( 2, '2', 'Wenig' ), array( 3, '3', 'Mittel' ), array( 4, '4', 'Viel' ), array( 5, '5', 'Voll' ) ); }
function mxmr_gf_liste() { return function_exists( 'mxtb_liste' ) && function_exists( 'mxtb_gf_std' ) ? array_values( (array) mxtb_liste( 'gf_tags', mxtb_gf_std() ) ) : array(); }
// Vorschläge für die Intention je Zweck (die Person kann jeden Satz ändern oder ihren eigenen schreiben)
function mxmr_saetze() {
	return array(
		'klar' => array( 'Heute Nacht erkenne ich, dass ich träume.', 'Wenn ich im Traum etwas Seltsames sehe, weiß ich: Ich träume.', 'Im Traum bleibe ich ruhig und klar.' ),
		'astral' => array( 'Mein Körper schläft, mein Bewusstsein bleibt wach.', 'Ich löse mich leicht und ruhig aus meinem Körper.' ),
		'hypno' => array( 'Ich bleibe wach, während die Bilder kommen.', 'Ich schaue den Bildern zu, ohne einzugreifen.' ),
		'erinnern' => array( 'Ich erinnere mich beim Aufwachen an meine Träume.', 'Beim Aufwachen bleibe ich still liegen und hole den Traum zurück.' ),
		'einschlafen' => array( 'Ich lasse los und gleite in den Traum.', 'Ich schlafe tief und erhole mich ganz.' ),
		'zirbel' => array( 'Mein inneres Auge öffnet sich sanft.', 'Ich sehe klar, auch mit geschlossenen Augen.' ),
	);
}
// Aspekte: die eigenen häufigsten zuerst (höchstens 7), der Rest hinter „Alle“
// Alle 12 Hauptaspekte in fester Reihenfolge (Name, Gefühle, Verhalten) für die Start-Aspekt-Karte
function mxmr_a12() { $o = array(); if ( function_exists( 'mxha_liste' ) ) { foreach ( (array) mxha_liste() as $a ) { $o[] = array( (string) $a['name'], (string) ( $a['em'] ?? '' ), (string) ( $a['ha'] ?? '' ) ); } } return $o; }
function mxmr_aspekte( $uid ) {
	$std = function_exists( 'mxbo_aspekte' ) ? array_values( (array) mxbo_aspekte() ) : array(); $z = array(); $ab = time() - 120 * DAY_IN_SECONDS;
	if ( function_exists( 'mxbo_alle' ) ) {
		foreach ( (array) mxbo_alle( $uid ) as $x ) {
			$w = is_array( $x ) ? trim( (string) ( $x['w'] ?? '' ) ) : '';
			if ( '' !== $w && 'a' === ( $x['k'] ?? '' ) && (int) ( $x['ts'] ?? 0 ) >= $ab ) { $z[ $w ] = ( $z[ $w ] ?? 0 ) + 1; }
		}
	}
	if ( function_exists( 'mxbo_starts' ) ) {
		foreach ( (array) mxbo_starts( $uid ) as $x ) {
			$w = is_array( $x ) ? trim( (string) ( $x['w'] ?? '' ) ) : '';
			if ( '' !== $w && (int) ( $x['ts'] ?? 0 ) >= $ab ) { $z[ $w ] = ( $z[ $w ] ?? 0 ) + 2; }
		}
	}
	$mp = get_user_meta( $uid, 'mxoa_map', true ); $mp = is_array( $mp ) ? $mp : array(); $z2 = array(); // nur Hauptaspekte: eigene Namen zählen für ihren Hauptaspekt, nicht zugeordnete fallen heraus
	foreach ( $z as $w => $c ) { $ob = function_exists( 'mxbo_ober' ) ? (string) mxbo_ober( (string) $w, $mp ) : (string) $w; if ( in_array( $ob, $std, true ) ) { $z2[ $ob ] = ( $z2[ $ob ] ?? 0 ) + $c; } }
	$z = $z2; arsort( $z ); $eig = array_map( 'strval', array_keys( $z ) ); $top = array_slice( $eig, 0, 7 );
	foreach ( $std as $a ) { if ( count( $top ) >= 7 ) { break; } if ( ! in_array( $a, $top, true ) ) { $top[] = $a; } }
	$rest = array();
	foreach ( array_merge( array_slice( $eig, 7 ), $std, array( 'Beobachter (Hauptaspekt)' ) ) as $a ) { if ( ! in_array( $a, $top, true ) && ! in_array( $a, $rest, true ) ) { $rest[] = $a; } }
	return array( $top, $rest );
}

// ---------------------------------------------------------------------------
// Eigener kleiner Speicher (je Tag) und Lesen des Standes
// ---------------------------------------------------------------------------
function mxmr_meta( $uid ) { $m = get_user_meta( $uid, 'mxmr_d', true ); return is_array( $m ) ? $m : array(); }
function mxmr_meta_set( $uid, $tag, $k, $v ) {
	$m = mxmr_meta( $uid ); $t = isset( $m[ $tag ] ) && is_array( $m[ $tag ] ) ? $m[ $tag ] : array();
	if ( null === $v ) { unset( $t[ $k ] ); } else { $t[ $k ] = $v; }
	$m[ $tag ] = $t; krsort( $m ); update_user_meta( $uid, 'mxmr_d', array_slice( $m, 0, 60, true ) );
}
// Einträge der Nacht im Traumjournal für diesen Tag
function mxmr_naechte( $uid, $tag ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return array(); }
	global $wpdb; $r = $wpdb->get_results( $wpdb->prepare( 'SELECT id, art, text, eindruck FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND wann='nacht' ORDER BY id ASC", $uid, $tag ) );
	return is_array( $r ) ? $r : array();
}
function mxmr_eindruck( $json ) { $a = json_decode( (string) $json, true ); return is_array( $a ) ? $a : array(); }
function mxmr_intention( $uid ) {
	if ( ! function_exists( 'mxtr_t' ) || ! function_exists( 'mxtr_vorsatz_abend' ) ) { return array( 'art' => '', 'text' => '' ); }
	global $wpdb; $v = $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) );
	return array( 'art' => $v ? (string) $v->art : '', 'text' => $v ? (string) $v->text : '' );
}
// Die letzten eigenen Intentionen (höchstens 3 verschiedene), zum Wiederverwenden mit einem Tipp
function mxmr_intention_zuletzt( $uid ) {
	if ( ! function_exists( 'mxtr_t' ) || ! function_exists( 'mxtr_vorsatz_abend' ) ) { return array(); }
	global $wpdb; $r = $wpdb->get_results( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag<%s ORDER BY tag DESC LIMIT 15', $uid, mxtr_vorsatz_abend() ) );
	$o = array(); $da = array();
	foreach ( (array) $r as $x ) { $t = trim( (string) $x->text ); if ( '' === $t || isset( $da[ $t ] ) ) { continue; } $da[ $t ] = 1; $o[] = array( (string) $x->art, $t ); if ( count( $o ) >= 3 ) { break; } }
	return $o;
}
// Intention von gestern Abend und die Antwort auf „Hat sie gewirkt?“ (user_meta mxnn_w, dieselbe Angabe wie im Nachtlabor): array( 'text', 'wirk' => 0|1|2|null ) oder null
function mxmr_gestern( $uid ) {
	if ( ! function_exists( 'mxtr_nacht_vorsatz' ) ) { return null; }
	$tag = mxmr_tag(); $v = mxtr_nacht_vorsatz( $uid, $tag ); if ( ! $v || '' === trim( (string) $v->text ) ) { return null; }
	$w = get_user_meta( $uid, 'mxnn_w', true ); $w = is_array( $w ) ? $w : array();
	return array( 'text' => trim( (string) $v->text ), 'wirk' => isset( $w[ $tag ] ) ? (int) $w[ $tag ] : null );
}
function mxmr_wirk_setzen( $uid, $v ) {
	$tag = mxmr_tag(); $w = get_user_meta( $uid, 'mxnn_w', true ); $w = is_array( $w ) ? $w : array(); $v = (int) $v;
	if ( $v >= 0 && $v <= 2 ) { $w[ $tag ] = $v; } else { unset( $w[ $tag ] ); }
	krsort( $w ); update_user_meta( $uid, 'mxnn_w', array_slice( $w, 0, 400, true ) ); return '';
}
// Stand von heute: was ist schon da (auch wenn es an anderer Stelle eingetragen wurde)
function mxmr_stand( $uid ) {
	$tag = mxmr_tag(); $m = mxmr_meta( $uid )[ $tag ] ?? array(); $m = is_array( $m ) ? $m : array();
	$sid = (int) ( $m['sid'] ?? 0 ); $sl = is_array( $m['sl'] ?? null ) ? $m['sl'] : array(); $n = 0; $nichts = false; $tx = ''; $ti = ''; $art = 'traum'; $meins = false; $rows = mxmr_naechte( $uid, $tag );
	foreach ( $rows as $r ) {
		if ( 'nichts' === $r->art ) { $nichts = true; } else { $n++; }
		if ( $sid && (int) $r->id === $sid ) { $meins = true; if ( 'nichts' !== $r->art ) { $tx = (string) $r->text; $art = (string) $r->art; $ti = (string) ( mxmr_eindruck( $r->eindruck )['titel'] ?? '' ); } }
		$e = mxmr_eindruck( $r->eindruck );
		foreach ( array( 'dauer', 'erholt' ) as $k ) { if ( empty( $sl[ $k ] ) && ! empty( $e[ 'sl_' . $k ] ) ) { $sl[ $k ] = (string) $e[ 'sl_' . $k ]; } }
	}
	$f = array(); if ( function_exists( 'mxtb_eintraege' ) && get_current_user_id() === (int) $uid ) { $lb = mxtb_eintraege(); $f = (array) ( $lb[ $tag ]['f'] ?? array() ); }
	if ( function_exists( 'mxsz_ok' ) && mxsz_ok( $uid ) ) { $sz = mxsz_stand( $uid, $tag ); if ( '' !== $sz['dauer'] ) { $sl['dauer'] = $sz['dauer']; } if ( $sz['erholt'] ) { $sl['erholt'] = (string) $sz['erholt']; } } // eine Nacht, ein Wert (modules/150-schlaf-zentral.php)
	if ( empty( $sl['erholt'] ) && ! empty( $f['ko_schlaf'] ) ) { $sl['erholt'] = (string) (int) $f['ko_schlaf']; }
	$st = 0; if ( function_exists( 'mxtg_daten' ) ) { $g = mxtg_daten( $uid ); $sk = mxmr_slot(); $st = (int) ( $g[ $tag ]['c'][ $sk ]['s'] ?? ( $g[ $tag ]['c']['morgen']['s'] ?? 0 ) ); }
	$as = function_exists( 'mxbo_start_heute' ) ? mxbo_start_heute( $uid ) : null; $in = mxmr_intention( $uid );
	$o = array(
		'traum' => array( 'da' => (bool) $rows, 'n' => $n, 'nichts' => $nichts, 'sid' => $meins ? $sid : 0, 'text' => $tx, 'titel' => $ti, 'art' => isset( mxmr_traum_arten()[ $art ] ) ? $art : 'traum' ),
		'schlaf' => array( 'dauer' => isset( mxmr_dauer()[ (string) ( $sl['dauer'] ?? '' ) ] ) ? (string) $sl['dauer'] : '', 'erholt' => max( 0, min( 5, (int) ( $sl['erholt'] ?? 0 ) ) ) ),
		'stimmung' => array( 'st' => $st, 'en' => (int) ( $f[ 'en_' . mxmr_slot() ] ?? ( $f['en_morgen'] ?? 0 ) ), 'gf' => array_values( array_map( 'strval', (array) ( $f[ 'gf_' . mxmr_slot() ] ?? ( $f['gf_morgen'] ?? array() ) ) ) ) ),
		'aspekt' => array( 'w' => is_array( $as ) ? (string) ( $as['w'] ?? '' ) : '' ),
		'intention' => $in,
	);
	$o['ok'] = array( 'traum' => $o['traum']['da'], 'schlaf' => '' !== $o['schlaf']['dauer'] || $o['schlaf']['erholt'] > 0, 'stimmung' => $o['stimmung']['st'] > 0 || $o['stimmung']['en'] > 0,
		'aspekt' => '' !== $o['aspekt']['w'], 'intention' => '' !== $o['intention']['text'] );
	$o['n'] = count( array_filter( $o['ok'] ) ); $o['iw'] = mxmr_iw_heute( $uid );
	$o['vi'] = mxmr_gestern( $uid ); // Intention von gestern mit der Antwort auf „Hat sie gewirkt?“ (dieselbe Angabe wie im Nachtlabor)
	return $o;
}
// Intention wiederholen: Zählstand je Tag, Ziel 10
function mxmr_iw_ziel() { $z = (int) get_user_meta( get_current_user_id(), 'mxmr_iw_ziel', true ); return $z >= 1 && $z <= 99 ? $z : 10; } // seit 1.497.0 in Konto & Einstellungen, Zähler, Tagesziele wählbar (vorher fest 10)
function mxmr_iw_alle( $uid ) { $m = get_user_meta( $uid, 'mxmr_iw', true ); return is_array( $m ) ? $m : array(); }
function mxmr_iw_heute( $uid ) { return max( 0, (int) ( mxmr_iw_alle( $uid )[ mxmr_tag() ] ?? 0 ) ); }
function mxmr_iw_plus( $uid ) {
	$m = mxmr_iw_alle( $uid ); $t = mxmr_tag(); $n = min( 999, max( 0, (int) ( $m[ $t ] ?? 0 ) ) + 1 ); $m[ $t ] = $n;
	krsort( $m ); update_user_meta( $uid, 'mxmr_iw', array_slice( $m, 0, 400, true ) ); return $n;
}
// Die Aufgabe für „Dein Tag“ und „Heute noch offen“ (Schlüssel wie bei den anderen Punkten)
function mxmr_iw_item( $uid ) {
	if ( ! mxmr_ok() || ! function_exists( 'mxtr_vtypen' ) ) { return null; }
	$n = mxmr_iw_heute( $uid ); $u = function_exists( 'mxdl_url' ) ? mxdl_url( array( 'iw' => 1 ) ) : ( function_exists( 'mxco_url' ) ? mxco_url() : '' );
	return array( 'g' => 'Nachtlabor', 'gz' => 'Nachtlabor', 'sid' => 'nl_iw', 'sl' => 'Intention wiederholen (10 Mal am Tag)', 't' => 'Intention wiederholen', 'ok' => $n >= mxmr_iw_ziel(), 'u' => $u, 'k' => '',
		'ext' => 'iw', 'sub' => '+1 · ' . $n . ' von ' . mxmr_iw_ziel() );
}
// Welche Kacheln in „Dein Tag“ sind jetzt erledigt (damit sie sich ohne Neuladen abhaken)
function mxmr_ok_ids( $uid ) {
	if ( ! function_exists( 'mxht_items' ) || ! function_exists( 'mxdl_id' ) ) { return array(); }
	$o = array(); foreach ( (array) mxht_items( $uid ) as $x ) { if ( ! empty( $x['ok'] ) && empty( $x['man'] ) ) { $o[] = mxdl_id( $x ); } }
	return array_values( array_unique( $o ) );
}

// ---------------------------------------------------------------------------
// Schreiben an die richtigen Stellen
// ---------------------------------------------------------------------------
// Logbuch: einzelne Felder des Tages setzen (leerer Wert löscht das Feld); Tageswerte (Energie, Gefühle) werden wie beim Speichern im Logbuch abgeleitet
function mxmr_logbuch( $tag, $felder ) {
	if ( ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_eintraege_save' ) ) { return false; }
	$e = mxtb_eintraege(); $x = isset( $e[ $tag ] ) && is_array( $e[ $tag ] ) ? $e[ $tag ] : array();
	$x += array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array() ); if ( ! is_array( $x['f'] ) ) { $x['f'] = array(); }
	if ( empty( $x['ts'] ) ) { $x['ts'] = current_time( 'timestamp' ); }
	foreach ( $felder as $k => $v ) { if ( null === $v || '' === $v || 0 === $v || array() === $v ) { unset( $x['f'][ $k ] ); } else { $x['f'][ $k ] = $v; } }
	$ens = array(); $gf = array();
	foreach ( array( 'morgen', 'mittag', 'abend', 'ganz' ) as $sl ) {
		if ( ! empty( $x['f'][ 'en_' . $sl ] ) ) { $ens[] = (int) $x['f'][ 'en_' . $sl ]; }
		if ( ! empty( $x['f'][ 'gf_' . $sl ] ) ) { $gf = array_merge( $gf, (array) $x['f'][ 'gf_' . $sl ] ); }
	}
	if ( $ens ) { $x['en'] = (int) round( array_sum( $ens ) / count( $ens ) ); }
	if ( array_key_exists( 'gf_morgen', $felder ) || array_key_exists( 'gf_mittag', $felder ) || array_key_exists( 'gf_abend', $felder ) ) { if ( $gf ) { $x['f']['gf_tags'] = array_values( array_unique( $gf ) ); } else { unset( $x['f']['gf_tags'] ); } }
	$e[ $tag ] = $x; mxtb_eintraege_save( $e ); return true;
}
// Schlafangaben der Runde an den Traum-Eintrag der Nacht hängen (an den, der schon Schlafdaten hat, sonst an den ersten)
function mxmr_schlaf_sync( $uid, $tag ) {
	if ( function_exists( 'mxsz_ok' ) && mxsz_ok( $uid ) ) { if ( mxsz_fuellen( $uid, $tag ) && function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $tag ); } return; }
	$sl = mxmr_meta( $uid )[ $tag ]['sl'] ?? array(); if ( ! is_array( $sl ) || ! $sl || ! function_exists( 'mxtr_t' ) || ! function_exists( 'mxtr_seq_sync' ) ) { return; }
	$rows = mxmr_naechte( $uid, $tag ); if ( ! $rows ) { return; }
	$ziel = null; foreach ( $rows as $r ) { $e = mxmr_eindruck( $r->eindruck ); if ( isset( $e['sl_dauer'] ) || isset( $e['sl_erholt'] ) ) { $ziel = $r; break; } }
	if ( ! $ziel ) { $ziel = $rows[0]; }
	$alt = mxmr_eindruck( $ziel->eindruck ); $neu = $alt;
	foreach ( array( 'dauer', 'erholt' ) as $k ) { if ( isset( $sl[ $k ] ) && '' !== (string) $sl[ $k ] ) { $neu[ 'sl_' . $k ] = (string) $sl[ $k ]; } }
	if ( $neu === $alt ) { return; }
	global $wpdb; $wpdb->update( mxtr_t( 'seq' ), array( 'eindruck' => wp_json_encode( $neu, JSON_UNESCAPED_UNICODE ) ), array( 'id' => (int) $ziel->id ) );
	mxtr_seq_sync( $uid, $tag );
}
// Neuen Eintrag ins Traumjournal schreiben und seine Nummer zurückgeben (mxtr_seq_add liefert nach dem Abgleich nicht verlässlich die Nummer der Zeile)
function mxmr_seq_neu( $uid, $tag, $d ) {
	global $wpdb; mxtr_seq_add( $uid, $tag, $d );
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND wann='nacht'", $uid, $tag ) );
}
// Überschrift des Traums dieser Runde (steht im Eindruck des Eintrags, wie im Nachtlabor)
function mxmr_titel_setzen( $uid, $tag, $ti ) {
	global $wpdb; $t = mxtr_t( 'seq' ); $m = mxmr_meta( $uid )[ $tag ] ?? array(); $sid = (int) ( $m['sid'] ?? 0 ); if ( ! $sid ) { return; }
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT id, eindruck FROM $t WHERE id=%d AND user_id=%d AND tag=%s", $sid, $uid, $tag ) ); if ( ! $r ) { return; }
	$e = mxmr_eindruck( $r->eindruck ); $e0 = $e; if ( '' !== $ti ) { $e['titel'] = $ti; } else { unset( $e['titel'] ); }
	if ( $e !== $e0 ) { $wpdb->update( $t, array( 'eindruck' => wp_json_encode( $e, JSON_UNESCAPED_UNICODE ) ), array( 'id' => $sid ) ); if ( function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $tag ); } }
}
function mxmr_save_traum( $uid, $tag ) {
	if ( ! function_exists( 'mxtr_seq_add' ) || ! function_exists( 'mxtr_t' ) ) { return 'Der Traum-Eintrag ist gerade nicht möglich.'; }
	global $wpdb; $t = mxtr_t( 'seq' ); $m = mxmr_meta( $uid )[ $tag ] ?? array(); $sid = (int) ( $m['sid'] ?? 0 );
	$tx = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $tx = function_exists( 'mxtr_len' ) ? mxtr_len( $tx, 5000 ) : mb_substr( $tx, 0, 5000 );
	$art = sanitize_key( wp_unslash( $_POST['art'] ?? 'traum' ) ); if ( ! isset( mxmr_traum_arten()[ $art ] ) ) { $art = 'traum'; }
	$ti = function_exists( 'mxtr_len' ) ? mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ) ), 80 ) : mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ) ), 0, 80 );
	$alt = $sid ? $wpdb->get_row( $wpdb->prepare( "SELECT id FROM $t WHERE id=%d AND user_id=%d AND tag=%s", $sid, $uid, $tag ) ) : null;
	if ( '' === $tx ) {
		if ( empty( $_POST['nichts'] ) ) { return 'Bitte schreib kurz auf, was du noch weißt.'; }
		if ( mxmr_naechte( $uid, $tag ) ) { return ''; } // für diese Nacht steht schon etwas da
		mxmr_meta_set( $uid, $tag, 'sid', mxmr_seq_neu( $uid, $tag, array( 'wann' => 'nacht', 'art' => 'nichts' ) ) );
	} elseif ( $alt ) { // Eintrag dieser Runde ändern (auch: aus „nichts erinnert“ wird doch ein Traum)
		$wpdb->update( $t, array( 'art' => $art, 'text' => $tx ), array( 'id' => (int) $alt->id ) ); mxtr_seq_sync( $uid, $tag );
	} else {
		if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { return 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.'; }
		mxmr_meta_set( $uid, $tag, 'sid', mxmr_seq_neu( $uid, $tag, array( 'wann' => 'nacht', 'art' => $art, 'text' => $tx ) ) );
	}
	if ( '' !== $tx ) { mxmr_titel_setzen( $uid, $tag, $ti ); }
	mxmr_schlaf_sync( $uid, $tag ); return '';
}
function mxmr_save_schlaf( $uid, $tag ) {
	$d = (string) preg_replace( '/[^a-z0-9]/', '', strtolower( (string) wp_unslash( $_POST['dauer'] ?? '' ) ) ); if ( ! isset( mxmr_dauer()[ $d ] ) ) { $d = ''; }
	$er = (int) ( $_POST['erholt'] ?? 0 ); if ( $er < 1 || $er > 5 ) { $er = 0; }
	if ( '' === $d && ! $er ) { return 'Bitte tippe etwas an.'; }
	if ( function_exists( 'mxsz_ok' ) && mxsz_ok( $uid ) ) { $n = array(); if ( '' !== $d ) { $n['dauer'] = $d; } if ( $er ) { $n['erholt'] = $er; } mxsz_setzen( $uid, $tag, $n ); return ''; }
	$sl = (array) ( mxmr_meta( $uid )[ $tag ]['sl'] ?? array() ); $lf = array();
	if ( '' !== $d ) { $sl['dauer'] = $d; $ld = mxmr_dauer_logbuch( $d ); if ( '' !== $ld ) { $lf['ko_dauer'] = $ld; } }
	if ( $er ) { $sl['erholt'] = (string) $er; $lf['ko_schlaf'] = $er; }
	mxmr_meta_set( $uid, $tag, 'sl', $sl ); mxmr_logbuch( $tag, $lf ); mxmr_schlaf_sync( $uid, $tag ); return '';
}
// Seit 1.575.0: Stimmung und Energie gibt es nur noch Tagsüber und Abends. Mein Tag schreibt in die Tageszeit, die gerade ist (bis 17 Uhr Tagsüber, danach Abends).
function mxmr_slot() { $s = function_exists( 'mxln_slot_jetzt' ) ? mxln_slot_jetzt() : 'mittag'; return 'abend' === $s ? 'abend' : 'mittag'; }
function mxmr_save_stimmung( $uid, $tag ) {
	$st = (int) ( $_POST['st'] ?? 0 ); $en = (int) ( $_POST['en'] ?? 0 ); $st = $st >= 1 && $st <= 5 ? $st : 0; $en = $en >= 1 && $en <= 5 ? $en : 0; $lf = array();
	$sk = mxmr_slot(); if ( $en ) { $lf[ 'en_' . $sk ] = $en; }
	if ( ! empty( $_POST['gfda'] ) ) {
		$liste = mxmr_gf_liste(); $v = array();
		if ( function_exists( 'mxtp_liste_sauber' ) ) { $v = mxtp_liste_sauber( 'gf', (array) wp_unslash( $_POST['gf'] ?? array() ), 20 ); } // seit 1.538.0 getippt
		else { foreach ( (array) wp_unslash( $_POST['gf'] ?? array() ) as $r ) { $r = sanitize_text_field( (string) $r ); if ( in_array( $r, $liste, true ) && ! in_array( $r, $v, true ) ) { $v[] = $r; } } }
		$lf[ 'gf_' . $sk ] = array_slice( $v, 0, 20 );
	}
	if ( ! $st && ! $lf ) { return 'Bitte tippe etwas an.'; }
	if ( $st && function_exists( 'mxtg_daten' ) && function_exists( 'mxtg_speichern' ) ) {
		$g = mxtg_daten( $uid ); $e = isset( $g[ $tag ] ) && is_array( $g[ $tag ] ) ? $g[ $tag ] : array(); $c = isset( $e['c'] ) && is_array( $e['c'] ) ? $e['c'] : array();
		$c[ $sk ] = array( 's' => $st, 't' => (string) ( $c[ $sk ]['t'] ?? '' ) ); $e['c'] = $c; $g[ $tag ] = $e; mxtg_speichern( $uid, $g );
	}
	if ( $lf ) { mxmr_logbuch( $tag, $lf ); }
	if ( function_exists( 'mxtg_ch_ereignis' ) ) { mxtg_ch_ereignis( $uid, 'checkin' ); }
	return '';
}
function mxmr_save_aspekt( $uid ) {
	if ( ! function_exists( 'mxbo_starts' ) || ! function_exists( 'mxbo_tag' ) ) { return 'Der Start-Aspekt lässt sich gerade nicht eintragen.'; }
	$w = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ); if ( '' === $w ) { return 'Bitte tippe einen Aspekt an oder schreib einen auf.'; }
	update_user_meta( $uid, 'mxbo_j', array( 'w' => $w, 'ts' => time() ) );
	$sj = array_values( array_filter( mxbo_starts( $uid ), function ( $x ) { return mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== mxbo_tag( time() ); } ) ); $sj[] = array( 'w' => $w, 'ts' => time() );
	update_user_meta( $uid, 'mxbo_js', array_slice( $sj, -400 ) );
	if ( function_exists( 'mxbo_oa_auto' ) ) { $GLOBALS['mxmr_ob'] = mxbo_oa_auto( $uid, $w ); }
	return '';
}
function mxmr_save_intention( $uid ) {
	if ( ! function_exists( 'mxtr_vtypen' ) || ! function_exists( 'mxtr_t' ) || ! function_exists( 'mxtr_vorsatz_abend' ) ) { return 'Die Intention lässt sich gerade nicht eintragen.'; }
	global $wpdb; $tag = mxtr_vorsatz_abend(); $t = mxtr_t( 'vorsatz' );
	$art = sanitize_key( wp_unslash( $_POST['vart'] ?? '' ) ); if ( ! isset( mxtr_vtypen()[ $art ] ) ) { return 'Bitte wähle aus, wofür die Intention ist.'; }
	$text = trim( sanitize_text_field( wp_unslash( $_POST['vtext'] ?? '' ) ) ); $text = function_exists( 'mxtr_len' ) ? mxtr_len( $text, 400 ) : mb_substr( $text, 0, 400 ); if ( '' === $text ) { return 'Bitte schreib deine Intention in das Feld.'; }
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND tag=%s", $uid, $tag ) );
	if ( $id ) { $wpdb->update( $t, array( 'art' => $art, 'text' => $text ), array( 'id' => $id ) ); }
	else { $wpdb->insert( $t, array( 'user_id' => $uid, 'tag' => $tag, 'art' => $art, 'text' => $text, 'datum' => current_time( 'mysql' ) ) ); }
	if ( function_exists( 'mxz_t' ) ) { // zählt wie das Formular im Nachtlabor einmal für den Zähler „Intention gesetzt“
		$z = mxz_t(); $da = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $z WHERE user_id=%d AND zaehler='einschlafen' AND tag=%s AND art='a' LIMIT 1", $uid, $tag ) );
		if ( ! $da ) { $wpdb->insert( $z, array( 'user_id' => $uid, 'zaehler' => 'einschlafen', 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
	}
	return '';
}
add_action( 'wp_ajax_mxmr', function () {
	check_ajax_referer( 'mxmr', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxmr_ok() ) { wp_send_json_error( 'Die Morgen-Runde ist gerade nicht verfügbar.' ); }
	$s = sanitize_key( wp_unslash( $_POST['s'] ?? '' ) ); $tag = mxmr_tag();
	if ( 'traum' === $s ) { $f = mxmr_save_traum( $uid, $tag ); }
	elseif ( 'schlaf' === $s ) { $f = mxmr_save_schlaf( $uid, $tag ); }
	elseif ( 'stimmung' === $s ) { $f = mxmr_save_stimmung( $uid, $tag ); }
	elseif ( 'aspekt' === $s ) { $f = mxmr_save_aspekt( $uid ); }
	elseif ( 'intention' === $s ) { $f = mxmr_save_intention( $uid ); }
	elseif ( 'wirk' === $s ) { $f = mxmr_wirk_setzen( $uid, (int) ( $_POST['v'] ?? -1 ) ); }
	elseif ( 'iw' === $s ) { $f = '' === mxmr_intention( $uid )['text'] ? 'Setz zuerst deine Intention für heute.' : ''; if ( '' === $f ) { mxmr_iw_plus( $uid ); } }
	else { wp_send_json_error(); }
	if ( '' !== (string) $f ) { wp_send_json_error( (string) $f ); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( array( 'stand' => mxmr_stand( $uid ), 'ok' => mxmr_ok_ids( $uid ), 'ob' => (string) ( $GLOBALS['mxmr_ob'] ?? '' ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche: Leiste oben in „Dein Tag“, das Fenster baut das Skript
// ---------------------------------------------------------------------------
function mxmr_cfg( $uid, $st ) {
	$arten = array(); foreach ( mxmr_traum_arten() as $k => $a ) { $arten[] = array( (string) $k, $a[0], $a[1] ); }
	$dauer = array(); foreach ( mxmr_dauer() as $k => $l ) { $dauer[] = array( (string) $k, $l ); }
	$stim = array(); if ( function_exists( 'mxtg_stimmungen' ) ) { foreach ( mxtg_stimmungen() as $n => $a ) { $stim[] = array( (int) $n, $a[0], $a[1] ); } }
	$gf = array(); if ( function_exists( 'mxtb_gruppiere' ) ) { foreach ( mxtb_gruppiere( 'gf_tags', mxmr_gf_liste() ) as $g ) { $gf[] = array( (string) $g[0], (string) $g[1], array_values( (array) $g[2] ) ); } }
	$vt = array(); if ( function_exists( 'mxtr_vtypen' ) ) { foreach ( mxtr_vtypen() as $k => $l ) { $vt[] = array( (string) $k, $l ); } }
	list( $top, $rest ) = mxmr_aspekte( $uid );
	return array( 'n' => wp_create_nonce( 'mxmr' ), 'u' => admin_url( 'admin-ajax.php' ), 'tag' => mxmr_tag(), 'stand' => $st, 'arten' => $arten, 'dauer' => $dauer, 'erholt' => mxmr_erholt(), 'stim' => $stim,
		'energie' => mxmr_energie(), 'gf' => $gf, 'gfoff' => function_exists( 'mxtb_nz' ) && mxtb_nz( 'gf' ) ? 1 : 0, 'asp' => array( 'top' => $top, 'rest' => $rest ), 'a12' => mxmr_a12(), 'int' => function_exists( 'mxha_int_js' ) ? mxha_int_js() : array(), 'vt' => $vt, 'saetze' => mxmr_saetze(), 'zuletzt' => mxmr_intention_zuletzt( $uid ), 'iwz' => mxmr_iw_ziel(), 'zl' => function_exists( 'mxci_zeilen' ) ? mxci_zeilen( $uid ) : null );
}
function mxmr_banner_html( $uid ) {
	if ( function_exists( 'mxci_aktiv' ) && mxci_aktiv() ) { return mxmr_css() . '<div id="mxmr" data-inl="1" data-c="' . esc_attr( wp_json_encode( mxmr_cfg( $uid, mxmr_stand( $uid ) ) ) ) . '"></div>' . mxmr_js(); } // Check-in: kein Streifen, die Schritte stehen als Zeilen (modules/111-checkin.php)
	$st = mxmr_stand( $uid ); $von = count( mxmr_schritte() ); $n = (int) $st['n']; $ok = $n >= $von; $dots = '';
	foreach ( mxmr_schritte() as $k => $nm ) { $dots .= '<i' . ( ! empty( $st['ok'][ $k ] ) ? ' class="on"' : '' ) . '></i>'; }
	return mxmr_css() . '<div id="mxmr" data-c="' . esc_attr( wp_json_encode( mxmr_cfg( $uid, $st ) ) ) . '"><button type="button" class="mxmr-b' . ( $ok ? ' ok' : '' ) . '">'
		. '<span class="mxmr-bi" aria-hidden="true">🌅</span><span class="mxmr-bt"><b>' . ( $ok ? '✓ Morgen-Runde' : 'Morgen-Runde' ) . '</b><small>Traum · Schlaf · Stimmung · Start-Aspekt · Intention</small></span>'
		. '<span class="mxmr-bz"><em>' . ( $ok ? 'erledigt' : $n . ' von ' . $von ) . '</em><span class="mxmr-bp">' . $dots . '</span></span></button></div>' . mxmr_js();
}
add_filter( 'mxdd_oben', function ( $h, $uid = 0 ) { return mxmr_ok() && $uid ? $h . mxmr_banner_html( (int) $uid ) : $h; }, 10, 2 );

function mxmr_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>' . <<<'CSS'
#mxmr{margin:0 0 4px}
.mxdd .mxmr-b,.mxmr-b{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:12px;width:100%;margin:0;padding:14px 16px;border:0;border-radius:18px;background:linear-gradient(120deg,#2a1670 0%,#4b2fd0 58%,#b98a2e 140%);color:#fff;font:inherit;text-align:left;cursor:pointer;box-shadow:0 4px 14px rgba(42,22,112,.28);text-transform:none;letter-spacing:0;-webkit-tap-highlight-color:transparent}
.mxmr-bi{font-size:30px;line-height:1}.mxmr-bt{min-width:0}
.mxmr-bt b{display:block;font-size:18px;font-weight:800;line-height:1.2;color:#fff}.mxmr-bt small{display:block;margin-top:3px;font-size:12.5px;font-weight:600;line-height:1.3;color:#e6dcff}
.mxmr-bz{display:flex;flex-direction:column;align-items:flex-end;gap:6px}.mxmr-bz em{font-style:normal;font-size:12.5px;font-weight:800;color:#f3d27a;white-space:nowrap}
.mxmr-bp{display:flex;gap:4px}.mxmr-bp i{display:block;width:9px;height:9px;border-radius:50%;background:rgba(255,255,255,.3)}.mxmr-bp i.on{background:#f3d27a}
.mxdd .mxmr-b.ok,.mxmr-b.ok{padding:10px 14px;background:#e8f7ec;border:1.5px solid #7fcf98;box-shadow:none}.mxmr-b.ok .mxmr-bi{font-size:22px}.mxmr-b.ok .mxmr-bt b{font-size:15.5px;color:#17692f}.mxmr-b.ok .mxmr-bt small{display:none}.mxmr-b.ok .mxmr-bz em{color:#17692f}.mxmr-b.ok .mxmr-bp i.on{background:#1a9a4a}
html.mxmr-lock,html.mxmr-lock body{overflow:hidden!important}
.mxmr-sh{position:fixed;inset:0;z-index:2147483003;display:flex;justify-content:center;align-items:stretch;background:rgba(15,11,43,.62)}.mxmr-sh *{box-sizing:border-box}.mxmr-sh [hidden]{display:none!important}
.mxmr-sh button{font-family:inherit;text-transform:none;letter-spacing:0;line-height:1.2;margin:0;box-shadow:none;-webkit-tap-highlight-color:transparent}
.mxmr-c{--bg:#f5f3fb;--fg:#14112b;--mu:#6a6585;--ka:#fff;--li:#cdbfff;--ak:#4b2fd0;position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;height:100%;background:var(--bg);color:var(--fg);font-size:16px;line-height:1.4;transition:background .5s,color .5s}
.mxmr-c[data-th=nacht]{--bg:#120c33;--fg:#f1eefc;--mu:#b3a9de;--ka:#1f1650;--li:#4a3c8f;--ak:#f3d27a}
.mxmr-sh .mxmr-c{background:var(--bg)!important;opacity:1!important;backdrop-filter:none!important}html.mxapp .mxmr-sh .mxmr-c,body.mxapp .mxmr-sh .mxmr-c{padding-top:92px}
@media(min-width:700px){.mxmr-sh{align-items:center}.mxmr-c{height:min(90vh,820px);border-radius:22px;overflow:hidden;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxmr-h{display:grid;grid-template-columns:44px minmax(0,1fr) 44px;align-items:center;gap:6px;padding:calc(env(safe-area-inset-top,0px) + 8px) 10px 6px}
.mxmr-sh .mxmr-zr,.mxmr-sh .mxmr-x{width:44px;height:44px;padding:0;border-radius:50%;border:1.5px solid var(--li);background:transparent;color:var(--fg);font-size:20px;font-weight:700;cursor:pointer}
.mxmr-ti{text-align:center}.mxmr-ti b{display:block;font-size:15px;font-weight:800;color:var(--fg)}.mxmr-ti small{display:block;font-size:12.5px;color:var(--mu)}.mxmr-ti small.ok{color:#1a9a4a;font-weight:800}.mxmr-c[data-th=nacht] .mxmr-ti small.ok{color:#6fe09a}
.mxmr-pg{display:grid;grid-template-columns:repeat(5,1fr);gap:5px;padding:4px 16px 10px}.mxmr-pg i{display:block;height:5px;border-radius:99px;background:var(--li);opacity:.6;transition:transform .2s}.mxmr-pg i.on{background:#1a9a4a;opacity:1}.mxmr-pg i.jz{transform:scaleY(1.8)}.mxmr-pg i.jz:not(.on){background:var(--ak);opacity:1}
.mxmr-bd{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:6px 18px 22px}
.mxmr-sh .mxmr-q{margin:6px 0 4px;padding:0;font-size:24px;line-height:1.2;font-weight:800;color:var(--fg);text-transform:none;letter-spacing:0}
.mxmr-sub{margin:0 0 14px;font-size:14.5px;color:var(--mu)}.mxmr-lb{margin:18px 0 8px;font-size:13.5px;font-weight:800;color:var(--mu)}
.mxmr-pill{margin:0 0 12px;padding:9px 12px;border-radius:12px;background:var(--ka);border:1px solid var(--li);font-size:14px;color:var(--fg)}
.mxmr-sh .mxmr-ta{display:block;width:100%;max-width:none;min-height:150px;margin:0;padding:14px;border:2px solid var(--li);border-radius:16px;background:var(--ka);color:var(--fg);font:inherit;font-size:17px;line-height:1.45;resize:vertical;box-shadow:none}
.mxmr-sh .mxmr-ta:focus{outline:0;border-color:var(--ak)}.mxmr-sh .mxmr-sel{display:block;width:100%;min-height:46px;margin:0 0 8px;padding:0 12px;border:2px solid var(--li);border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px}
.mxmr-sh .mxmr-in:focus{outline:0;border-color:var(--ak)}.mxmr-sh .mxmr-ta::placeholder{color:var(--mu);opacity:.8}.mxmr-sh .mxmr-ta2{min-height:74px}
.mxmr-ch{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 0}
.mxmr-sh .mxmr-chip{min-height:42px;padding:0 14px;border-radius:999px;border:2px solid var(--li);background:var(--ka);color:var(--fg);font-size:14.5px;font-weight:700;cursor:pointer}
.mxmr-sh .mxmr-chip.on,.mxmr-sh .mxmr-opt.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxmr-sh .mxmr-mehr{border-style:dashed;color:var(--mu)}
.mxmr-sh .mxmr-gh{display:block;width:100%;min-height:50px;margin:16px 0 0;padding:0 14px;border-radius:999px;border:2px solid var(--li);background:transparent;color:var(--fg);font-size:16px;font-weight:800;cursor:pointer}
.mxmr-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxmr-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxmr-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.mxmr-gv{margin:0 0 14px;padding:0 0 12px;border-bottom:1px solid var(--li)}.mxmr-gv[hidden]{display:none}.mxmr-gy{margin:0 0 4px;font-size:13.5px;font-weight:800;color:var(--mu)}.mxmr-gs,.mxmr-is{margin:0;font-size:17px;font-weight:700;line-height:1.35;color:var(--fg);overflow-wrap:anywhere}.mxmr-gv .mxmr-lb{margin:10px 0 8px}
.mxmr-sh .mxmr-g1,.mxmr-sh .mxmr-g1:hover,.mxmr-sh .mxmr-g1:focus{display:flex;width:100%;min-height:0;margin:0;padding:0;border:0;border-radius:0;background:none;box-shadow:none;color:var(--mu);font:inherit;font-size:14px;font-weight:600;line-height:1.4;text-align:left;text-transform:none;letter-spacing:0;cursor:pointer}.mxmr-g1 span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxmr-g1 b{flex:0 0 auto;white-space:pre;color:var(--fg)}
.mxmr-sh .mxmr-ae,.mxmr-sh .mxmr-ae:hover,.mxmr-sh .mxmr-ae:focus{display:inline-block;min-height:0;margin:6px 0 0;padding:4px 0;border:0;background:none;box-shadow:none;color:var(--ak);font:inherit;font-size:14px;font-weight:700;text-decoration:underline;text-transform:none;letter-spacing:0;cursor:pointer}.mxmr-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 6px}
.mxmr-sh .mxmr-opt{overflow-wrap:normal;word-break:normal;hyphens:manual}.mxmr-opt{min-height:50px;padding:6px 6px;border-radius:14px;border:2px solid var(--li);background:var(--ka);color:var(--fg);font-size:clamp(13px,3.7vw,15px);font-weight:700;cursor:pointer}
.mxmr-f5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;justify-items:center}
.mxmr-sh .mxmr-fc{width:100%;max-width:62px;aspect-ratio:1/1;padding:0;border-radius:50%;border:2px solid var(--li);background:var(--ka);color:#4b2fd0;font-size:26px;font-weight:800;line-height:1;cursor:pointer}
.mxmr-sh .mxmr-fc.on{border-color:#7c4dff;background:#ece5ff;box-shadow:0 0 0 3px rgba(124,77,255,.3)}.mxmr-fl{min-height:20px;margin:8px 0 0;text-align:center;font-size:14px;font-weight:700;color:var(--ak)}
.mxmr-sh .mxmr-gk{display:flex;align-items:center;gap:8px;min-height:52px;padding:6px 10px;border-radius:14px;border:2px solid var(--li);background:var(--ka);color:var(--fg);font-size:13.5px;font-weight:700;text-align:left;cursor:pointer}
.mxmr-gk i{font-style:normal;font-size:20px;line-height:1}.mxmr-sh .mxmr-gk.on{border-color:#7c4dff;background:#ece5ff;color:#14112b}.mxmr-aus{margin:0 0 10px}
.mxmr-sh .mxmr-ak{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0;padding:0;border:0;background:transparent;color:var(--fg);cursor:pointer}
.mxmr-ak i{display:flex;align-items:center;justify-content:center;width:60px;height:60px;border-radius:50%;border:2px solid var(--li);background:var(--ka);font-style:normal;font-size:26px;font-weight:800;line-height:1;color:#4b2fd0}
.mxmr-ak span{display:block;max-width:100%;font-size:12.5px;font-weight:700;line-height:1.2;text-align:center;overflow-wrap:anywhere;-webkit-hyphens:auto;hyphens:auto}
.mxmr-ak.on i{border-color:#7c4dff;background:#7c4dff;color:#fff;box-shadow:0 0 0 3px rgba(124,77,255,.3)}.mxmr-ak small{display:block;max-width:100%;margin-top:-2px;font-size:10.5px;font-weight:400;line-height:1.2;text-align:center;color:var(--mu);overflow-wrap:break-word}.mxmr-ak.int i{border-color:#d9b95f;box-shadow:0 0 0 2px rgba(217,185,95,.35)}.mxmr-ak.int.on i{background:#d9b95f;border-color:#d9b95f;color:#1a1405}.mxmr-ish{margin:0 0 6px;font-size:12.5px;line-height:1.4;color:var(--mu)}.mxmr-akm i{border-style:dashed;color:var(--mu)}.mxmr-akm.auf i{border-style:solid;border-color:#7c4dff}
.mxmr-wahl{margin:0 0 14px;padding:10px 12px;border-radius:12px;background:#e8f7ec;border:1px solid #7fcf98;color:#17692f;font-size:14.5px;font-weight:700}
.mxmr-g3a{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px 8px;margin:12px 0}.mxmr-sh .mxmr-bbk{display:flex;align-items:center;gap:10px;width:100%;margin:4px 0 0;padding:8px 12px;border:2px solid var(--li);border-radius:14px;background:var(--ka);color:var(--fg);font:inherit;font-size:14px;font-weight:700;text-align:left;cursor:pointer;text-transform:none;letter-spacing:0}.mxmr-bbk.on{border-color:#7c4dff;box-shadow:0 0 0 3px rgba(124,77,255,.3)}.mxmr-sh .mxmr-inf{display:block;width:100%;margin:14px 0 0;padding:10px 12px;border:0;background:none;color:var(--ak);font:inherit;font-size:14px;font-weight:700;text-decoration:underline;text-align:left;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0}.mxmr-infl{margin:6px 0 0}.mxmr-infr{padding:10px 0;border-top:1px solid var(--li)}.mxmr-infr p{margin:3px 0 0;font-size:13.5px;line-height:1.35}
.mxmr-alle{margin:16px 0 0;padding:12px;border-radius:16px;background:var(--ka);border:1px solid var(--li)}.mxmr-alle .mxmr-ch{margin:0}
.mxmr-ez{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;margin:12px 0 0}
.mxmr-sh .mxmr-in{display:block;width:100%;max-width:none;min-height:46px;margin:0;padding:0 12px;border:2px solid var(--li);border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px;box-shadow:none}
.mxmr-sh .mxmr-ok{min-height:46px;padding:0 14px;border-radius:12px;border:0;background:#4b2fd0;color:#fff;font-size:15px;font-weight:800;cursor:pointer}
.mxmr-vs{display:grid;gap:8px;margin:0 0 10px}
.mxmr-sh .mxmr-vz{min-height:46px;padding:8px 12px;border-radius:14px;border:2px solid var(--li);background:var(--ka);color:var(--fg);font-size:15px;font-weight:600;line-height:1.3;text-align:left;cursor:pointer}.mxmr-sh .mxmr-vz.on{border-color:#7c4dff;background:#ece5ff;color:#14112b}
.mxmr-zl{display:grid;gap:8px}
.mxmr-sh .mxmr-zz{display:grid;grid-template-columns:34px minmax(0,1fr) auto;align-items:center;gap:10px;min-height:60px;padding:8px 12px;border-radius:16px;border:2px solid var(--li);background:var(--ka);color:var(--fg);text-align:left;cursor:pointer}
.mxmr-zz i{display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#e0d9f7;color:#6a6585;font-style:normal;font-weight:800;font-size:17px}.mxmr-zz.ok i{background:#1a9a4a;color:#fff}
.mxmr-zz span{min-width:0}.mxmr-zz b{display:block;font-size:15.5px;font-weight:800}.mxmr-zz small{display:block;font-size:13px;color:var(--mu);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxmr-zz em{font-style:normal;font-size:11.5px;font-weight:700;color:#4b2fd0;background:#ece5ff;border-radius:99px;padding:4px 8px;white-space:nowrap}
.mxmr-ft{display:grid;grid-template-columns:1fr 1.4fr;gap:10px;padding:10px 16px calc(env(safe-area-inset-bottom,0px) + 12px);border-top:1px solid var(--li);background:var(--bg);transition:background .5s}.mxmr-ft.ein{grid-template-columns:1fr}
.mxmr-sh .mxmr-sk{min-height:52px;padding:0 10px;border-radius:999px;border:2px solid var(--li);background:transparent;color:var(--fg);font-size:15.5px;font-weight:800;cursor:pointer}
.mxmr-sh .mxmr-w{min-height:52px;padding:0 10px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:16.5px;font-weight:800;cursor:pointer}
.mxmr-c[data-th=nacht] .mxmr-w{background:linear-gradient(135deg,#e0b040,#c9a13b);color:#241457}.mxmr-sh .mxmr-w:disabled{opacity:.6}
.mxmr-ts{position:absolute;left:50%;bottom:calc(env(safe-area-inset-bottom,0px) + 86px);transform:translate(-50%,8px);width:max-content;max-width:90%;padding:10px 16px;border-radius:16px;background:#b4234a;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxmr-ts.on{opacity:1;transform:translate(-50%,0)}
CSS . '</style>';
}

function mxmr_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxmr");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 var S=C.stand||{},B=W.querySelector(".mxmr-b"),ST=["traum","schlaf","stimmung","aspekt","intention"],SH=null,ix=0,cur=null,tt=0,lab="",BAU={},L=null,inl=function(){};
 var NAME={traum:"Traum",schlaf:"Schlaf",stimmung:"Stimmung und Energie",aspekt:"Start-Aspekt",intention:"Intention"},ZIEL={traum:"Nachtlabor",schlaf:"Nachtlabor · Logbuch",stimmung:"Logbuch",aspekt:"Beobachter",intention:"Nachtlabor"};
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var alle=function(n,q,f){[].forEach.call(n.querySelectorAll(q),f)};
 var da=function(k){return !!(S.ok&&S.ok[k])};
 var zahl=function(){var n=0;ST.forEach(function(k){if(da(k))n++});return n};
 var name=function(l,v){var o="";(l||[]).forEach(function(a){if(String(a[0])===String(v))o=a[a.length-1]});return o};
 var banner=function(){inl();if(!B)return;var n=zahl(),d=B.querySelectorAll(".mxmr-bp i"),v=n===ST.length;ST.forEach(function(k,i){if(d[i])d[i].className=da(k)?"on":""});
  B.classList.toggle("ok",v);var e=B.querySelector("em"),t=B.querySelector(".mxmr-bt b");if(e)e.textContent=v?"erledigt":n+" von "+ST.length;if(t)t.textContent=v?"✓ Morgen-Runde":"Morgen-Runde"};
 var punkte=function(){if(!SH)return;alle(SH,".mxmr-pg i",function(d,n){d.className=(da(ST[n])?"on":"")+(n===ix?" jz":"")})};
 var sync=function(ids){var R=document.getElementById("mxdd");if(!R||!ids||typeof CustomEvent!=="function")return;try{R.dispatchEvent(new CustomEvent("mxdd:ok",{detail:ids}))}catch(e){}};
 var toast=function(x,bad){if(!SH){if(window.mxci)window.mxci.toast(x,bad);return}var t=SH.querySelector(".mxmr-ts"),k=SH.querySelector(".mxmr-ti small");clearTimeout(tt);
  if(bad){t.textContent=x;t.className="mxmr-ts on bad";tt=setTimeout(function(){t.className="mxmr-ts bad"},3600);return}
  t.className="mxmr-ts";k.textContent=x;k.className="ok";tt=setTimeout(function(){k.textContent=lab;k.className=""},1300)};
 var post=function(p,cb){var f=new FormData(),k;f.append("action","mxmr");f.append("n",C.n);
  for(k in p){if(!p.hasOwnProperty(k))continue;if(Object.prototype.toString.call(p[k])==="[object Array]"){for(var i=0;i<p[k].length;i++)f.append(k+"[]",p[k][i])}else f.append(k,p[k])}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success&&j.data){S=j.data.stand||S;banner();punkte();sync(j.data.ok);cb("",j.data)}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.")
  }).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.")})};
 var sav=function(p,cb){post(p,function(er,d){if(er)toast(er,1);else toast("✓ Gespeichert");if(cb)cb(er,d)})};
 var leer=function(cb){if(cur&&cur.flush)cur.flush(cb);else cb("")};
 var zu=function(){if(!SH)return;if(SH.parentNode)SH.parentNode.removeChild(SH);SH=null;cur=null;document.documentElement.classList.remove("mxmr-lock")};
 var erst=function(){for(var i=0;i<ST.length;i++){if(!da(ST[i]))return i}return ST.length};
 var reihe=function(l,sel,cb){var w=el("div","mxmr-fr"),r=el("div","mxmr-f5"),t=el("p","mxmr-fl","");
  (l||[]).forEach(function(a){var b=btn("mxmr-fc"+(+a[0]===+sel?" on":""),a[1]);b.setAttribute("aria-label",a[2]);if(+a[0]===+sel)t.textContent=a[2];
   b.onclick=function(){alle(r,"button",function(x){x.classList.toggle("on",x===b)});t.textContent=a[2];cb(+a[0])};r.appendChild(b)});
  w.appendChild(r);w.appendChild(t);return w};
 var IK=[["selbstmitleid","🥺"],["depress","🌧️"],["liebevoll","💗"],["fleißig","📚"],["faul","😴"],["tollpatschig","🙃"],["spielerisch","🎈"],["intellektuell","🧠"],["eitel","🪞"],["eitl","🪞"],["kritisch","🔍"],["wüt","🔥"],["ängst","😨"],["optim","☀️"],["pessim","🌧️"],["tollp","🙃"],["verlieb","💗"],["streb","📚"],["clown","🤡"],["schücht","🙈"],["lügn","🤥"],["helf","🤝"],["kontroll","🎛️"],["müd","😴"],["kind","🧸"],["chef","👔"],["partner","💞"],["beobacht","👁️"]];
 // Integrierte Seite (seit 1.970.0): INT Aspekt => [Name, Satz]; derselbe Aspekt, bewusst am Steuer
 var INT=C.int||{},INV={};for(var ik in INT){if(INT.hasOwnProperty(ik))INV[String(INT[ik][0]).toLowerCase()]=ik}
 var intA=function(w){return INV[String(w||"").replace(/\s*\(integriert\)$/i,"").trim().toLowerCase()]||""};
 var intS=false;try{intS=localStorage.getItem("mxbn_int")==="1"}catch(z){}
 var ikon=function(x){x=String(x||"");if(intA(x))x=intA(x);var l=x.toLowerCase();for(var i=0;i<IK.length;i++){if(l.indexOf(IK[i][0])>-1)return IK[i][1]}return x.charAt(0).toUpperCase()};
 var KZ={"Wütende":"Wütend","Ängstliche":"Ängstlich","Kontrollierende":"Kontrolle","Schüchterne":"Schüchtern","Verliebte":"Verliebt"};
 var kurz=function(x){var k=x.replace(/^(Der|Die|Das)\s+/,"").replace(/\s*\(.*\)$/,"");return KZ[k]||k};

 BAU.traum=function(bd){var s=S.traum||{},art=s.art||"traum",art0=art,alt=s.text||"",key="mxmr_t_"+C.tag,dr="";
  bd.appendChild(el("h2","mxmr-q","Was ist noch da?"));bd.appendChild(el("p","mxmr-sub","Stichworte reichen. Ausbauen kannst du später im Nachtlabor."));
  if(s.nichts&&!s.n)bd.appendChild(el("p","mxmr-pill","Für heute steht „nichts erinnert“. Fällt dir doch etwas ein, schreib es einfach auf."));
  else if(s.n&&!s.sid)bd.appendChild(el("p","mxmr-pill","✓ Heute schon eingetragen. Hier kannst du noch einen Traum festhalten."));
  var tiI=el("input","mxmr-ta");tiI.type="text";tiI.maxLength=80;tiI.placeholder="Überschrift (freiwillig)";tiI.setAttribute("aria-label","Überschrift für diesen Traum");tiI.style.cssText="min-height:0;height:44px;margin:0 0 8px";tiI.value=s.titel||"";var ti0=tiI.value;bd.appendChild(el("p","mxmr-lb","Überschrift (freiwillig)"));bd.appendChild(tiI);
  var ta=el("textarea","mxmr-ta");ta.rows=7;ta.maxLength=5000;ta.placeholder="Bilder, Orte, Personen, Gefühle …";try{dr=localStorage.getItem(key)||""}catch(e){}ta.value=alt||dr;bd.appendChild(ta);
  ta.addEventListener("input",function(){try{localStorage.setItem(key,ta.value)}catch(e){}});
  ta.addEventListener("focus",function(){setTimeout(function(){try{ta.scrollIntoView({block:"center"})}catch(e){}},350)});
  var ch=el("div","mxmr-ch");
  (C.arten||[]).forEach(function(a,n){var b=btn("mxmr-chip"+(a[0]===art?" on":""),a[1]+" "+a[2]);b.setAttribute("data-k",a[0]);if(n>3&&a[0]!==art)b.hidden=true;
   b.onclick=function(){art=a[0];alle(ch,"[data-k]",function(x){x.classList.toggle("on",x===b)})};ch.appendChild(b)});
  if((C.arten||[]).length>4){var mehr=btn("mxmr-chip mxmr-mehr","Mehr …");mehr.onclick=function(){alle(ch,"[data-k]",function(x){x.hidden=false});mehr.hidden=true};ch.appendChild(mehr)}
  bd.appendChild(ch);
  if(!s.da){var nb=btn("mxmr-gh","Nichts erinnert");nb.onclick=function(){if(ta.value.trim()){ta.focus();return}nb.disabled=true;sav({s:"traum",nichts:1},function(er){nb.disabled=false;if(!er)zeig(ix+1)})};bd.appendChild(nb);
   setTimeout(function(){try{ta.focus()}catch(e){}},80)}
  return {flush:function(cb){var tx=ta.value.trim(),tt2=tiI.value.trim();if(!tx||(tx===alt&&art===art0&&tt2===ti0)){cb("");return}
   sav({s:"traum",text:tx,art:art,titel:tt2},function(er){if(!er){alt=tx;art0=art;ti0=tt2;try{localStorage.removeItem(key)}catch(e){}}cb(er)})}}};

 BAU.schlaf=function(bd){var s=S.schlaf||{},d=s.dauer||"",er=+s.erholt||0,g=el("div","mxmr-g3");
  var send=function(k){var p={s:"schlaf"};if(k==="d")p.dauer=d;else p.erholt=er;sav(p)};
  bd.appendChild(el("h2","mxmr-q","Wie hast du geschlafen?"));bd.appendChild(el("p","mxmr-lb","Wie viele Stunden?"));
  (C.dauer||[]).forEach(function(a){var b=btn("mxmr-opt"+(a[0]===d?" on":""),a[1]);b.onclick=function(){d=a[0];alle(g,"button",function(x){x.classList.toggle("on",x===b)});send("d")};g.appendChild(b)});
  bd.appendChild(g);bd.appendChild(el("p","mxmr-lb","Wie erholt bist du aufgewacht?"));bd.appendChild(reihe(C.erholt,er,function(v){er=v;send("e")}));return null};

 BAU.stimmung=function(bd){var s=S.stimmung||{},st=+s.st||0,en=+s.en||0,gf=(s.gf||[]).slice(),tm=0,rest=null;
  var jetzt=function(cb){clearTimeout(tm);tm=0;var p={s:"stimmung",gfda:1,gf:gf};if(st)p.st=st;if(en)p.en=en;sav(p,cb)};
  var send=function(){clearTimeout(tm);tm=setTimeout(function(){jetzt()},400)};
  var aus=el("div","mxmr-ch mxmr-aus"),gr=el("div","mxmr-g2"),li=el("div","mxmr-ch");
  var mark=function(){alle(li,"[data-v]",function(b){b.classList.toggle("on",gf.indexOf(b.getAttribute("data-v"))>-1)})};
  var gewaehlt=function(){aus.innerHTML="";gf.forEach(function(x){var b=btn("mxmr-chip on",x+" ✕");b.onclick=function(){gf.splice(gf.indexOf(x),1);gewaehlt();mark();send()};aus.appendChild(b)});aus.hidden=!gf.length};
  bd.appendChild(el("h2","mxmr-q","Wie geht es dir gerade?"));
  bd.appendChild(el("p","mxmr-lb","Stimmung"));bd.appendChild(reihe(C.stim,st,function(v){st=v;send()}));
  bd.appendChild(el("p","mxmr-lb","Energie"));bd.appendChild(reihe(C.energie,en,function(v){en=v;send()}));
  if(W.getAttribute("data-inl")&&window.mxci&&window.mxci.btRows)window.mxci.btRows(bd,"morgen");
  if(!C.gfoff&&window.mxTipp){bd.appendChild(el("p","mxmr-lb","Gefühle (freiwillig)"));window.mxTipp(bd,{art:"gf",max:20,sel:gf,chg:function(v,cb){gf=v.slice();clearTimeout(tm);tm=0;jetzt(function(er){cb(er?1:0)})}})}
  else if(!C.gfoff&&(C.gf||[]).length){bd.appendChild(el("p","mxmr-lb","Gefühle (freiwillig)"));
   C.gf.forEach(function(g){var b=btn("mxmr-gk","");b.appendChild(el("i","",g[1]));b.appendChild(el("span","",g[0]));
    b.onclick=function(){var an=b.classList.contains("on");alle(gr,"button",function(x){x.classList.remove("on")});li.innerHTML="";if(an)return;b.classList.add("on");
     g[2].forEach(function(x,n){var c=btn("mxmr-chip",x);c.setAttribute("data-v",x);if(n>7&&gf.indexOf(x)<0)c.hidden=true;
      c.onclick=function(){var i=gf.indexOf(x);if(i>-1)gf.splice(i,1);else if(gf.length<20)gf.push(x);gewaehlt();mark();send()};li.appendChild(c)});
     if(li.querySelector("[hidden]")){rest=btn("mxmr-chip mxmr-mehr","Mehr …");rest.onclick=function(){alle(li,"[data-v]",function(x){x.hidden=false});rest.hidden=true};li.appendChild(rest)}
     mark();setTimeout(function(){try{li.scrollIntoView({block:"nearest",behavior:"smooth"})}catch(e){}},40)};
    gr.appendChild(b)});
   bd.appendChild(aus);bd.appendChild(gr);bd.appendChild(li);gewaehlt()}
  return {flush:function(cb){if(tm){jetzt(cb)}else cb("")}}};

 BAU.aspekt=function(bd){var s=S.aspekt||{},w=s.w||"",A12=C.a12||[],g=el("div","mxmr-g3a"),wl=el("p","mxmr-wahl","");
  var ob="",zeigw=function(){wl.textContent="Heute am Steuer: "+w+(ob&&ob!==w?" → "+ob:"");wl.hidden=!w;alle(bd,"[data-a]",function(b){b.classList.toggle("on",b.getAttribute("data-a")===w)})};
  var setz=function(x,cb){w=x;ob="";zeigw();sav({s:"aspekt",w:x},function(er,d){if(!er&&d&&d.ob&&d.ob!==x){ob=d.ob;zeigw()}if(cb)cb(er)})};
  var kn=function(x){return String(x).split(" /")[0].replace(/[\s-]*Aspekt$/,"")};
  bd.appendChild(el("h2","mxmr-q","Wer ist gerade am Steuer?"));bd.appendChild(el("p","mxmr-sub","Dein Start-Aspekt für heute. Ein Tipp genügt."));bd.appendChild(wl);
  var ish=el("p","mxmr-ish",""),gBau=function(){g.innerHTML="";ish.textContent=intS?"Derselbe Aspekt, erkannt und bewusst am Steuer. Er zählt beim Aspekt mit.":"Die Seite, die unbewusst steuert und eine Angst tarnt.";A12.forEach(function(a){var x=intS&&INT[a[0]]?INT[a[0]][0]:a[0],b=btn("mxmr-ak"+(x!==a[0]?" int":""),"");b.setAttribute("data-a",x);b.appendChild(el("i","",ikon(a[0])));b.appendChild(el("span","",kn(x)));if(INT[a[0]])b.appendChild(el("small","",x!==a[0]?"aus: "+kn(a[0]):"integriert: "+INT[a[0]][0]));if(x!==a[0])b.title=x+": "+INT[a[0]][1];b.onclick=function(){setz(x)};g.appendChild(b)});zeigw()};
  if(Object.keys(INT).length){var sw=el("div","mxmr-isw");sw.style.cssText="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:4px 0 6px";[[0,"🎭 Aspekt"],[1,"✦ Integrierte Seite"]].forEach(function(q){var b=btn("mxmr-chip"+(!!q[0]===intS?" on":""),q[1]);b.onclick=function(){if(!!q[0]===intS)return;intS=!!q[0];try{localStorage.setItem("mxbn_int",intS?"1":"0")}catch(z){}alle(sw,"button",function(y,i){y.classList.toggle("on",!!i===intS)});gBau()};sw.appendChild(b)});bd.appendChild(sw);bd.appendChild(ish)}
  gBau();bd.appendChild(g);
  var bb=btn("mxmr-bbk","");bb.setAttribute("data-a","Beobachter (Hauptaspekt)");bb.appendChild(el("i","","👁️"));bb.appendChild(el("span","","Beobachter: kein Aspekt, du schaust von oben zu"));bb.onclick=function(){setz("Beobachter (Hauptaspekt)")};bd.appendChild(bb);
  // seit 1.970.1 kein Feld „Oder eigener Name“ mehr
  var ib=btn("mxmr-inf","ℹ️ Welcher Aspekt verhält sich wie?"),il=el("div","mxmr-infl");il.hidden=true;
  A12.forEach(function(a){var r=el("div","mxmr-infr");r.appendChild(el("b","",ikon(a[0])+" "+a[0]));if(a[1])r.appendChild(el("p","","Gefühle: "+a[1]));if(a[2])r.appendChild(el("p","","Verhalten: "+a[2]));if(INT[a[0]])r.appendChild(el("p","","✦ Integrierte Seite: "+INT[a[0]][0]+". "+INT[a[0]][1]));il.appendChild(r)});
  ib.onclick=function(){il.hidden=!il.hidden;ib.classList.toggle("auf",!il.hidden)};bd.appendChild(ib);bd.appendChild(il);zeigw();return null};

 BAU.intention=function(bd){var s=S.intention||{},art=s.art||"",alt=s.text||"",edit=!alt,inp=null,sel=null,gv=el("div","mxmr-gv"),hz=el("div","");
  var WL=["nicht gewirkt","ein wenig gewirkt","gewirkt"],offen=false;
  // Intention von gestern: erst die Frage, nach der Antwort nur noch eine Zeile (antippen ändert die Antwort)
  var gestern=function(){var v=S.vi;gv.innerHTML="";gv.hidden=!v;if(!v)return;
   if(v.wirk!=null&&!offen){var z=btn("mxmr-g1","");z.appendChild(el("span","","Gestern: „"+v.text+"“"));z.appendChild(el("b",""," · "+WL[v.wirk]));z.title="Antippen, um die Antwort zu ändern";z.onclick=function(){offen=true;gestern()};gv.appendChild(z);return}
   gv.appendChild(el("p","mxmr-gy","Deine Intention von gestern"));gv.appendChild(el("p","mxmr-gs","„"+v.text+"“"));gv.appendChild(el("p","mxmr-lb","Hat sie gewirkt?"));var g=el("div","mxmr-g3");
   [[2,"Ja"],[1,"Ein wenig"],[0,"Nein"]].forEach(function(a){var o=btn("mxmr-opt"+(v.wirk===a[0]?" on":""),a[1]);o.onclick=function(){alle(g,"button",function(y){y.disabled=true});post({s:"wirk",v:a[0]},function(f){if(f){toast(f,1);alle(g,"button",function(y){y.disabled=false});return}offen=false;gestern()})};g.appendChild(o)});gv.appendChild(g)};
  // Intention für heute: gesetzt steht nur der Satz da, sonst Auswahl „Wofür?“ und ein leeres Feld
  var heute=function(){hz.innerHTML="";inp=null;sel=null;
   if(!edit){hz.appendChild(el("p","mxmr-is","„"+alt+"“"));var ae=btn("mxmr-ae","Ändern");ae.onclick=function(){edit=true;heute();if(inp)inp.focus()};hz.appendChild(ae);return}
   sel=el("select","mxmr-sel");var o0=document.createElement("option");o0.value="";o0.textContent="Wofür? Bitte wählen …";sel.appendChild(o0);
   (C.vt||[]).forEach(function(a){var o=document.createElement("option");o.value=a[0];o.textContent=a[1];sel.appendChild(o)});sel.value=alt?art:"";sel.setAttribute("aria-label","Wofür ist die Intention?");
   inp=el("textarea","mxmr-ta mxmr-ta2");inp.rows=2;inp.maxLength=400;inp.placeholder="Deine Intention in eigenen Worten …";inp.value=alt;hz.appendChild(sel);hz.appendChild(inp)};
  bd.appendChild(gv);bd.appendChild(el("h2","mxmr-q","Deine Intention für heute"));bd.appendChild(hz);gestern();heute();
  return {flush:function(cb){if(!edit||!inp){cb("");return}var tx=inp.value.trim(),a=sel.value;if((!tx&&!a)||(tx===alt&&a===art)){if(alt){edit=false;heute()}cb("");return}
   if(!tx){toast("Bitte schreib deine Intention in das Feld.",1);cb("x");return}if(!a){toast("Bitte wähle aus, wofür die Intention ist.",1);cb("x");return}
   sav({s:"intention",vart:a,vtext:tx},function(er){if(!er){alt=tx;art=a;edit=false;heute();iwTxt()}cb(er)})}}};

 var wert=function(k){var s=S[k]||{},o=[];
  if(k==="traum"){if(s.text)return s.text;if(s.n)return s.n===1?"1 Traum eingetragen":s.n+" Träume eingetragen";return s.nichts?"Nichts erinnert":"noch offen"}
  if(k==="schlaf"){if(s.dauer)o.push(name(C.dauer,s.dauer)+" Stunden");if(s.erholt)o.push(name(C.erholt,s.erholt));return o.join(" · ")||"noch offen"}
  if(k==="stimmung"){if(s.st)o.push(name(C.stim,s.st));if(s.en)o.push("Energie "+s.en);if(s.gf&&s.gf.length)o.push(s.gf.length===1?s.gf[0]:s.gf.length+" Gefühle");return o.join(" · ")||"noch offen"}
  if(k==="aspekt")return s.w||"noch offen";
  return s.text||"noch offen"};
 var ende=function(bd){var v=zahl()===ST.length,l=el("div","mxmr-zl");
  bd.appendChild(el("h2","mxmr-q",v?"Guten Morgen ☀️":"Stand deiner Morgen-Runde"));bd.appendChild(el("p","mxmr-sub",v?"Alles steht an der richtigen Stelle. Antippen ändert einen Punkt.":"Was da ist, steht schon an der richtigen Stelle. Antippen öffnet einen Punkt."));
  ST.forEach(function(k,i){var b=btn("mxmr-zz"+(da(k)?" ok":""),""),m=el("span","");b.appendChild(el("i","",da(k)?"✓":"○"));m.appendChild(el("b","",NAME[k]));m.appendChild(el("small","",wert(k)));b.appendChild(m);b.appendChild(el("em","",ZIEL[k]));b.onclick=function(){zeig(i)};l.appendChild(b)});
  bd.appendChild(l)};
 var zeig=function(i){if(!SH){if(L)L.next();return}if(i<0)i=0;if(i>ST.length)i=ST.length;ix=i;var end=i>=ST.length,c=SH.querySelector(".mxmr-c"),bd=SH.querySelector(".mxmr-bd"),ft=SH.querySelector(".mxmr-ft");
  bd.innerHTML="";bd.scrollTop=0;cur=null;c.setAttribute("data-th",!end&&ST[i]==="traum"?"nacht":"tag");
  lab=end?"Übersicht":"Schritt "+(i+1)+" von "+ST.length;clearTimeout(tt);var kl=SH.querySelector(".mxmr-ti small");kl.textContent=lab;kl.className="";SH.querySelector(".mxmr-zr").style.visibility=i>0?"visible":"hidden";
  ft.classList.toggle("ein",end);ft.querySelector(".mxmr-sk").hidden=end;ft.querySelector(".mxmr-w").textContent=end?"Zu Mein Tag":"Weiter";punkte();
  if(end)ende(bd);else cur=BAU[ST[i]](bd)||null};
 var auf=function(i){if(SH)return;SH=el("div","mxmr-sh");
  SH.innerHTML='<div class="mxmr-c" role="dialog" aria-modal="true" aria-label="Morgen-Runde"><div class="mxmr-h"><button type="button" class="mxmr-zr" aria-label="Zurück">‹</button><div class="mxmr-ti"><b>Morgen-Runde</b><small></small></div><button type="button" class="mxmr-x" aria-label="Schließen">✕</button></div><div class="mxmr-pg"></div><div class="mxmr-bd"></div><div class="mxmr-ft"><button type="button" class="mxmr-sk">Überspringen</button><button type="button" class="mxmr-w">Weiter</button></div><div class="mxmr-ts" aria-live="polite"></div></div>';
  var pg=SH.querySelector(".mxmr-pg");ST.forEach(function(){pg.appendChild(el("i"))});document.body.appendChild(SH);document.documentElement.classList.add("mxmr-lock");
  SH.querySelector(".mxmr-x").onclick=function(){leer(function(){zu()})};
  SH.querySelector(".mxmr-zr").onclick=function(){leer(function(){zeig(ix-1)})};
  SH.querySelector(".mxmr-sk").onclick=function(){zeig(ix+1)};
  SH.querySelector(".mxmr-w").onclick=function(){var w=this;if(w.disabled)return;if(ix>=ST.length){zu();return}w.disabled=true;leer(function(er){w.disabled=false;if(!er)zeig(ix+1)})};
  SH.addEventListener("click",function(e){if(e.target===SH)leer(function(){zu()})});
  zeig(i==null?erst():i)};
 var iwKn=null,iwTxt=function(){if(!iwKn)return;var n=+S.iw||0,z=+C.iwz||10;iwKn.textContent=(n>=z?"✓ ":"+1 · ")+"Intention wiederholen · "+Math.min(n,z)+" von "+z;iwKn.disabled=n>=z;iwKn.hidden=!((S.intention||{}).text)};
 var iwStand=function(){var R=document.getElementById("mxdd"),n=+S.iw||0,z=+C.iwz||10;if(!R||typeof CustomEvent!=="function")return;
  try{R.dispatchEvent(new CustomEvent("mxdd:stand",{detail:{id:"nl_iw",sub:"+1 · "+n+" von "+z,ok:n>=z}}))}catch(e){}};
 var iw=function(){if(document.querySelector(".mxdd-jm")||SH)return;var z=+C.iwz||10,tx=(S.intention||{}).text||"",m=el("div","mxdd-jm"),b=el("div","mxdd-jb"),k=el("div","mxdd-bh"),kt=el("div",""),bd=el("div","mxdd-bd"),er=el("p","mxdd-je","");
  var zu2=function(){if(m.parentNode)m.parentNode.removeChild(m);document.documentElement.classList.remove("mxdd-lock")};
  kt.appendChild(el("b","","Intention wiederholen"));kt.appendChild(el("small","",z+" Mal am Tag"));k.appendChild(kt);b.appendChild(k);b.appendChild(bd);er.hidden=true;
  var fu=el("div","mxdd-ja"),sc=btn("","Schließen");fu.style.marginTop="12px";sc.style.gridColumn="1/-1";sc.onclick=zu2;fu.appendChild(sc);b.appendChild(fu);m.appendChild(b);
  m.addEventListener("click",function(e){if(e.target===m)zu2()});document.body.appendChild(m);document.documentElement.classList.add("mxdd-lock");
  if(!tx){bd.appendChild(el("p","mxdd-info","Setz zuerst deine Intention für heute. Danach kannst du sie hier wiederholen und zählen."));
   var go=btn("","Intention setzen");go.style.cssText="display:block;width:100%;min-height:50px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font:800 16px/1.2 inherit;cursor:pointer";go.onclick=function(){zu2();auf(4)};bd.appendChild(go);return}
  bd.appendChild(el("p","mxdd-satz","„"+tx+"“"));bd.appendChild(el("p","mxdd-info","Wiederhole deine Intention tagsüber immer wieder, in Gedanken oder leise. Tippe jedes Mal +1."));
  var zl=el("div","mxdd-zl"),zn=el("div","zn"),za=el("span",""),zg=el("small","","von "+z),zp=btn("zp","+1"),zb=el("div","zb"),zi=el("i","");zn.appendChild(za);zn.appendChild(zg);zb.appendChild(zi);zl.appendChild(zn);zl.appendChild(zp);zl.appendChild(zb);bd.appendChild(zl);bd.appendChild(er);
  var anz=function(){var n=+S.iw||0;za.textContent=n;zi.style.width=Math.min(100,Math.round(100*n/z))+"%"};anz();
  zp.onclick=function(){zp.disabled=true;er.hidden=true;post({s:"iw"},function(f){zp.disabled=false;if(f){er.textContent=f;er.hidden=false;return}anz();iwStand();try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:"int",n:+S.iw||0}}))}catch(zx){};zl.classList.remove("puls");void zl.offsetWidth;zl.classList.add("puls");if((+S.iw||0)===z)setTimeout(zu2,800)})}};
 if(W.getAttribute("data-inl")&&window.mxci){var host=document.getElementById("mxci-e");if(host){var IC={traum:"🌙",schlaf:"😴",stimmung:"💭",aspekt:"🎭",intention:"🎯"};
  var mk=function(k){return {k:k,ic:IC[k],t:NAME[k],spar:k==="traum"||k==="intention",wert:function(){return wert(k)},ok:function(){return da(k)},
   bau:function(bd){var sh=el("div","mxmr-sh mxmr-inl"),c=el("div","mxmr-c"),b=el("div","mxmr-bd");c.setAttribute("data-th","tag");c.appendChild(b);sh.appendChild(c);bd.appendChild(sh);ix=ST.indexOf(k);return BAU[k](b)}}};
  var ri=mk("intention");ri.k="intention_t";ri.t="Meine Intention";
  // ganz erledigt erst, wenn sie gesetzt und oft genug wiederholt ist; nur gesetzt = halb erledigt
  var iwVoll=function(){return (+S.iw||0)>=(+C.iwz||10)};ri.ok=function(){return da("intention")&&iwVoll()};ri.halb=function(){return da("intention")&&!iwVoll()};var iwW0=ri.wert;ri.wert=function(){var t=iwW0();return da("intention")?Math.min(+S.iw||0,+C.iwz||10)+" von "+(+C.iwz||10)+" wiederholt"+(t?" · "+t:""):t};
  // Intention wiederholen steht direkt in der Zeile (die Kachel darunter entfällt)
  var bau0=ri.bau;ri.bau=function(bd){var r=bau0(bd);{iwKn=el("button","");iwKn.type="button";iwKn.style.cssText="display:block;width:100%;min-height:46px;margin:12px 0 0;padding:0 14px;border-radius:999px;border:2px solid #7c4dff;background:#fff;color:#4b2fd0;font:800 15px/1.2 inherit;cursor:pointer;box-shadow:none;text-transform:none;letter-spacing:0";iwTxt();iwKn.onclick=function(){var kn=iwKn;kn.disabled=true;post({s:"iw"},function(f){kn.disabled=false;if(f)return;iwTxt();iwStand();try{if(inl)inl()}catch(ix){}try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:"int",n:+S.iw||0}}))}catch(zx){}})};bd.appendChild(iwKn)}return r};
  var ZL=C.zl||{traum:1,aspekt:1,intention:1},rs=[];if(ZL.traum)rs.push(mk("traum"));if(ZL.schlaf!==false)rs.push(mk("schlaf"));if(ZL.aspekt)rs.push(mk("aspekt"));if(ZL.intention)rs.push(ri);L=window.mxci.liste(host,rs);inl=function(){if(window.mxci.eNeu)window.mxci.eNeu()};inl();
  if(/[?&]mr=1(&|$)/.test(location.search))L.next();else if(location.hash==="#aspekt"){setTimeout(function(){try{L.auf("aspekt")}catch(ex){}},300)}}}
 document.addEventListener("mx:zahl",function(e){var d=e.detail||{},n=+d.n;if(d.k!=="int"||isNaN(n)||(+S.iw||0)===n)return;S.iw=n;iwStand();iwTxt();try{if(inl)inl()}catch(ix){}});
 var RD=document.getElementById("mxdd");if(RD)RD.addEventListener("mxdd:ext",function(e){if(e.detail&&e.detail.ext==="iw")iw()});
 if(B)B.addEventListener("click",function(){auf()});
 if(B&&/[?&]mr=1(&|$)/.test(location.search))auf();else if(/[?&]iw=1(&|$)/.test(location.search))iw();
})();
JS . '</script>';
}
