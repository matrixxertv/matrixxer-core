<?php
/**
 * Matrixxer Core: Nachtlabor, neue Ansicht (Funktionen mxnn_, Oberfläche mxnn-). Test, zuerst nur Administratoren.
 *
 * Drei Reiter statt vier Unterseiten, alles auf einer Seite, nur zum Antippen, gespeichert wird sofort:
 *   Heute Nacht   – je nach Tageszeit vorn: Morgen (Aufwachen: „Was ist noch da?“, Intention von gestern: gewirkt?), Tag (Zeichen des Tages,
 *                   Reality Check +1, Intention wiederholen), Abend (Intention setzen, Wecker-Plan, Hypnose), dazu die 5 Schritte und „Als Nächstes“
 *   Meine Träume  – (neue Ansicht „Träume & Deutung“: Liste links, Deutung oder Traum rechts, am Handy Deutung als Karte; der Traumatlas steht seit 1.356.0 in Mein Weg)
 *                   Suche und Filter zum Antippen, Traumatlas (was kehrt wieder: Traumzeichen, Orte, Personen, Gefühle, Bilder), Traum lesen und bearbeiten
 *   Mein Weg      – (neue Ansicht ab 1.352.0: vier Wege mit Stufen, 28 Nächte mit Klartraum, Astral und Hypnagog, Zahlen, welche Technik und welche Intention wirkt)
 *                   Klartraum-Leiter, die letzten 28 Nächte, Zahlen, welche Intention wirkt, Wege zu Auswertung, Deutung, Import und Export
 *
 * Die Daten bleiben, wo sie sind: Träume in mxtr_t('seq') (Tagesstand mxtr_t('eintrag')), Intention in mxtr_t('vorsatz'), Traumzeichen user_meta mxnl_zeichen,
 * Tages-Checkliste mxnl_tag, Reality Checks im Zähler „reality“, Hypnose mxnl_ent. Neu sind nur: user_meta mxnn_w (Intention gewirkt: Tag => 0, 1, 2)
 * und mxnn_bett (Bettzeit für den Wecker-Plan).
 * Neues „Heute“ (ab 1.350.0, zuerst nur Administratoren, Option mxnn_heute2 = 1 gibt es allen): Mein Fokus (Erinnern, Klartraum, Hypnagog, Astral),
 * Nacht-Kreis (Morgen, Tag, Abend, Nacht), eine Karte für die gewählte Tageszeit und „Experiment heute Nacht“ (eine Technik, 14 Nächte; user_meta mxnn_exp).
 * Seit 1.355.0: Fokus, Hypnose und Nacht-Kreis stehen fest oben, der Nacht-Kreis schaltet die Karte darunter wie Reiter um; jede Tageszeit hat dieselben Blöcke bei jedem Fokus.
 * Seit 1.418.0: Der Nacht-Kreis (Morgen, Tag, Abend, Nacht) ist weg. Immer sichtbar sind Traum eintragen, Intention, Traumzeichen und Hypnose; der Fokus bestimmt den Block darunter
 *   (Stufen aus „Mein Weg“, Technik, Werkzeuge). Die vier Wege-Kacheln unten entfallen, „Im Überblick“ (früher „Meine Auswertung“) bleibt. Der Reiter heißt „Nachtlabor“ statt „Heute“.
 * Seit 1.419.0: Die Nachtlabor-Seite besteht nur noch aus gleich großen Kacheln in Reihen (Mein Fokus, + Traum eintragen, „Immer dabei“, „Mein Fokus: …“, „Meine Auswertung“); alles Ausführliche öffnet als Karte.
 * Traum-Formular (neue Ansicht, traumForm2): vier Bereiche als Kacheln (Traum, Gefühle & Bilder, Zeichen & Orte, Schlaf & mehr), darunter nur der gewählte; am Desktop breit und zweispaltig.
 * Die bisherige Ansicht bleibt mit ?alt=1 (oder ?n=…) erreichbar. Für alle freigegeben. Wieder nur für Admins: Option mxnn_alle auf 0 setzen.
 */
defined( 'ABSPATH' ) || exit;

function mxnn_ok() {
	if ( ! is_user_logged_in() || ! function_exists( 'mxnl_html' ) || ! function_exists( 'mxtr_seq_add' ) || ! function_exists( 'mxtr_t' ) || ! function_exists( 'mxco_url' ) ) { return false; }
	if ( ! current_user_can( 'manage_options' ) && '0' === (string) get_option( 'mxnn_alle', '1' ) ) { return false; }
	return true; // seit 1.481.0 auch ohne gestartetes 52-Wochen-Programm (vorher sahen Neue das alte Nachtlabor)
}
// Die neue Ansicht zeigt sich nur auf der reinen Nachtlabor-Adresse; alle alten Unterseiten und Rückmeldungen der alten Formulare bleiben in der bisherigen Ansicht
function mxnn_aktiv() {
	if ( ! mxnn_ok() ) { return false; }
	foreach ( array( 'alt', 'n', 'meld', 'ok', 'sid' ) as $k ) { if ( isset( $_GET[ $k ] ) && '' !== (string) $_GET[ $k ] ) { return false; } }
	return true;
}
function mxnn_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'nachtlabor' ) + $a ); }
function mxnn_tag() { return current_time( 'Y-m-d' ); }
function mxnn_klein( $s ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $s ) ) : strtolower( trim( (string) $s ) ); }
function mxnn_ein( $json ) { $a = json_decode( (string) $json, true ); return is_array( $a ) ? $a : array(); }
function mxnn_arten() {
	return array( 'traum' => array( '🌙', 'Traum' ), 'klar' => array( '✨', 'Klartraum' ), 'praeluzid' => array( '🌗', 'Präluzid' ), 'astral' => array( '🌌', 'Astralreise' ), 'astral_v' => array( '🚀', 'Astral-Übung' ),
		'realitaet' => array( '🔀', 'Andere Realität' ), 'leben' => array( '⏳', 'Anderes Leben' ), 'hypno' => array( '🌀', 'Hypnagog' ) );
}
// Protokoll zum Antippen: was bei einer Astral-Übung oder im Halbschlaf aufgetaucht ist. Im Traum steht es als Text unter „pr“ (z. B. „a_schwere,a_vibration“), die Technik unter „tk“.
function mxnn_protokoll() {
	return array(
		'astral' => array( 'a_schwere' => 'Schwere', 'a_vibration' => 'Wärme, Kribbeln, Vibrationen', 'a_bilder' => 'Bilder', 'a_klang' => 'Geräusche', 'a_paralyse' => 'Schlafparalyse', 'a_schweben' => 'Schweben, Körper weit weg', 'a_austritt' => 'Austritt' ),
		'hypno' => array( 'h_farben' => 'Farben und Muster', 'h_bilder' => 'Bilder und Szenen', 'h_klang' => 'Klänge und Stimmen', 'h_koerper' => 'Schweben, Fallen, Kribbeln', 'h_traum' => 'Bewusst in den Traum' ),
	);
}
function mxnn_pr_art( $art, $wann = '' ) { return in_array( (string) $art, array( 'astral', 'astral_v' ), true ) ? 'astral' : ( in_array( (string) $art, array( 'hypno', 'hypno_s', 'hypno_h' ), true ) || 0 === strpos( (string) $wann, 'hyp' ) ? 'hypno' : '' ); }
function mxnn_pr_rein( $wahl, $typ ) { $w = array_map( 'strval', (array) $wahl ); $o = array(); foreach ( array_keys( mxnn_protokoll()[ $typ ] ?? array() ) as $k ) { if ( in_array( $k, $w, true ) ) { $o[] = $k; } } return implode( ',', $o ); }
function mxnn_pr_liste( $pr ) { return array_values( array_filter( explode( ',', (string) $pr ), 'strlen' ) ); }
function mxnn_pr_text( $pr ) { $l = array(); foreach ( mxnn_protokoll() as $x ) { $l += $x; } $o = array(); foreach ( mxnn_pr_liste( $pr ) as $k ) { if ( isset( $l[ $k ] ) ) { $o[] = $l[ $k ]; } } return implode( ', ', $o ); }
function mxnn_tech_name( $id ) { if ( '' === (string) $id ) { return ''; } foreach ( mxnn_techniken() as $l ) { foreach ( $l as $x ) { if ( $x['id'] === $id ) { return (string) $x['n']; } } } return ''; }
// Schlagworte der Gruppe „Geruch, Klang, Körper“
function mxnn_tags_sinne( $tags ) { $o = array(); foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { list( $k, $v ) = array_pad( explode( ':', $x, 2 ), 2, '' ); if ( 'sinne' === $k && '' !== $v && '~' !== $v[0] ) { $o[] = $v; } } return $o; }
function mxnn_bild( $art, $wann = 'nacht' ) {
	$a = mxnn_arten(); if ( isset( $a[ $art ] ) && 'traum' !== $art ) { return $a[ $art ][0]; }
	if ( in_array( $art, array( 'hypno_s', 'hypno_h' ), true ) ) { return '🌀'; } if ( 'tzeichen' === $art ) { return '✨'; } if ( 'nichts' === $art ) { return '💤'; }
	return 'mittag' === $wann ? '☀️' : '🌙';
}
function mxnn_plan_kurz() { return array( 'm1' => array( '🌅', 'Still liegen' ), 'm2' => array( '📓', 'Traum notiert' ), 't1' => array( '☀️', 'Reality Check' ), 'a5' => array( '🌆', 'Absicht' ), 'n1' => array( '⏰', 'Wecker' ) ); }
function mxnn_saetze() {
	if ( function_exists( 'mxmr_saetze' ) ) { return mxmr_saetze(); }
	return array( 'klar' => array( 'Heute Nacht erkenne ich, dass ich träume.', 'Im Traum bleibe ich ruhig und klar.' ), 'erinnern' => array( 'Ich erinnere mich beim Aufwachen an meine Träume.' ), 'einschlafen' => array( 'Ich lasse los und gleite in den Traum.' ) );
}
// Freitext mit mehreren Angaben (Orte, Personen) in einzelne Teile zerlegen
function mxnn_teile( $s ) {
	$o = array();
	foreach ( (array) preg_split( '/\s*(?:[,;·\/\n]+|\sund\s)\s*/u', (string) $s ) as $t ) { $t = trim( (string) $t, " \t.\"„“" ); if ( '' !== $t && mb_strlen( $t ) <= 40 ) { $o[] = $t; } }
	return $o;
}
// Gefühle und Bilder stehen als Schlagworte im Traum („gefuehl:ruhe“); eigene Schlagworte (mit ~) und andere Gruppen bleiben beim Speichern unberührt
function mxnn_tags_lesen( $tags ) {
	$o = array( 'gefuehl' => array(), 'bild' => array() );
	foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { list( $k, $v ) = array_pad( explode( ':', $x, 2 ), 2, '' ); if ( isset( $o[ $k ] ) && '' !== $v && '~' !== $v[0] ) { $o[ $k ][] = $v; } }
	return $o;
}
function mxnn_tags_mix( $alt, $gf, $bi, $si = null ) {
	$kat = mxtr_kat(); $o = array(); $gr = array( 'gefuehl' => $gf, 'bild' => $bi ); if ( null !== $si ) { $gr['sinne'] = $si; } // „sinne“ nur, wenn mitgeschickt
	foreach ( array_filter( explode( ',', (string) $alt ) ) as $x ) { list( $k, $v ) = array_pad( explode( ':', $x, 2 ), 2, '' ); if ( isset( $gr[ $k ] ) && '' !== $v && '~' !== $v[0] ) { continue; } $o[] = $x; }
	foreach ( $gr as $k => $l ) { foreach ( (array) $l as $v ) { $v = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $v ) ); if ( isset( $kat[ $k ][1][ $v ] ) && ! in_array( $k . ':' . $v, $o, true ) ) { $o[] = $k . ':' . $v; } } }
	return implode( ',', $o );
}
// Traumzeichen im Traum: der freie Text bleibt, die angetippten eigenen Zeichen kommen dazu (getrennt mit „ · “ wie beim Zusammenführen der Nacht)
function mxnn_zeichen_teile( $s ) { return array_values( array_filter( array_map( 'trim', explode( ' · ', (string) $s ) ), 'strlen' ) ); }
function mxnn_zeichen_mix( $alt, $wahl, $liste ) {
	$liste = array_values( (array) $liste ); $kl = array_map( 'mxnn_klein', $liste ); $o = array();
	foreach ( mxnn_zeichen_teile( $alt ) as $t ) { if ( ! in_array( mxnn_klein( $t ), $kl, true ) ) { $o[] = $t; } }
	foreach ( (array) $wahl as $w ) { $i = array_search( mxnn_klein( $w ), $kl, true ); if ( false !== $i && ! in_array( $liste[ $i ], $o, true ) ) { $o[] = $liste[ $i ]; } }
	return mb_substr( implode( ' · ', $o ), 0, 500 );
}
function mxnn_label( $r ) {
	$t = strtotime( $r->tag . ' 12:00:00 UTC' ); if ( ! $t ) { return (string) $r->tag; }
	$tg = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' ); $s = $tg[ (int) gmdate( 'w', $t ) ] . ', ' . gmdate( gmdate( 'Y', $t ) === gmdate( 'Y' ) ? 'j.n.' : 'j.n.Y', $t );
	return $s . ( 'mittag' === $r->wann ? ' · Mittagsschlaf' : ( 0 === strpos( (string) $r->wann, 'hyp' ) ? ' · Hypnagog' : '' ) );
}
function mxnn_zeile( $r ) {
	$e = mxnn_ein( $r->eindruck ); $tx = trim( (string) preg_replace( '/\s+/u', ' ', (string) $r->text ) ); $a = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
	return array( 'id' => (int) $r->id, 'tag' => (string) $r->tag, 'lab' => mxnn_label( $r ), 'em' => mxnn_bild( (string) $r->art, (string) $r->wann ), 'art' => (string) $r->art,
		'artl' => (string) ( mxnn_arten()[ $r->art ][1] ?? ( $a[ $r->art ] ?? '' ) ), 'kl' => (int) $r->klarheit, 'titel' => (string) ( $e['titel'] ?? '' ),
		'sn' => mb_substr( $tx, 0, 140 ) . ( mb_strlen( $tx ) > 140 ? ' …' : '' ), 'nichts' => 'nichts' === $r->art );
}
// „Wer warst du im Traum?“: Aspekt je Traum, eigener kleiner Speicher (user_meta mxnn_fig: Traum-Nummer => Aspekt), der Traum selbst bleibt unverändert
function mxnn_fig( $uid ) { $m = get_user_meta( $uid, 'mxnn_fig', true ); return is_array( $m ) ? $m : array(); }
function mxnn_fig_set( $uid, $id, $w ) { $m = mxnn_fig( $uid ); if ( '' !== (string) $w ) { $m[ (int) $id ] = (string) $w; } else { unset( $m[ (int) $id ] ); } update_user_meta( $uid, 'mxnn_fig', array_slice( $m, -3000, null, true ) ); }
function mxnn_aspekte( $uid ) {
	if ( ! function_exists( 'mxbo_aspekte' ) ) { return array(); }
	if ( function_exists( 'mxbn_aspekte' ) && function_exists( 'mxbo_alle' ) ) { list( $t, $r ) = mxbn_aspekte( $uid ); $l = array_merge( $t, $r ); } else { $l = array_values( (array) mxbo_aspekte() ); }
	$l[] = 'Beobachter (Hauptaspekt)'; return array_values( array_unique( array_map( 'strval', $l ) ) );
}
// Ein ganzer Traum für das Fenster (lesen und bearbeiten)
function mxnn_voll( $uid, $id ) {
	global $wpdb; $r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', (int) $id, (int) $uid ) ); if ( ! $r ) { return null; }
	$e = mxnn_ein( $r->eindruck ); $tg = mxnn_tags_lesen( $r->tags ); $kat = mxtr_kat(); $zn = function_exists( 'mxtr_zeichen_namen' ) ? mxtr_zeichen_namen( $uid ) : array(); $kl = array_map( 'mxnn_klein', $zn );
	$tz = array(); $frei = array(); foreach ( mxnn_zeichen_teile( $e['zeichen'] ?? '' ) as $t ) { $i = array_search( mxnn_klein( $t ), $kl, true ); if ( false !== $i ) { $tz[] = $zn[ $i ]; } else { $frei[] = $t; } }
	$o = mxnn_zeile( $r ) + array( 'voll' => function_exists( 'mxtr_seq_label' ) ? mxtr_seq_label( $r ) : (string) $r->tag, 'text' => (string) $r->text, 'gf' => $tg['gefuehl'], 'bi' => $tg['bild'], 'tz' => $tz,
		'orte' => mxnn_teile( $e['orte'] ?? '' ), 'personen' => mxnn_teile( $e['personen'] ?? '' ), 'url' => mxco_url( array( 'ansicht' => 'traum', 'sid' => (int) $r->id ) ) . '#traumform', 'vi' => null, 'fig' => (string) ( mxnn_fig( $uid )[ (int) $r->id ] ?? '' ),
		'wann' => (string) $r->wann, 'uhr' => (string) $r->uhr, 'int' => (int) ( $e['int'] ?? 0 ), 'si' => mxnn_tags_sinne( $r->tags ), 'zfrei' => implode( ' · ', $frei ), 'ess' => (string) $r->essenz,
		'ew' => array( 'bilder' => (string) ( $e['bilder'] ?? '' ), 'duft' => (string) ( $e['duft'] ?? '' ), 'ton' => (string) ( $e['ton'] ?? '' ), 'gefuehl' => (string) ( $e['gefuehl'] ?? '' ) ),
		'pr' => mxnn_pr_liste( $e['pr'] ?? '' ), 'tk' => (string) ( $e['tk'] ?? '' ), 'sl' => array(),
		'tei' => array( function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok() ? (int) mxtr_alma_hat( $uid, (string) $r->tag ) : -1, function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok() ? (int) mxtr_luna_hat( $uid, (string) $r->tag ) : -1 ) );
	$sl = array(); foreach ( function_exists( 'mxtr_schlaf_listen' ) ? mxtr_schlaf_listen() : array() as $k => $x ) { $v = (string) ( $e[ 'sl_' . $k ] ?? '' ); if ( '' !== $v && isset( $x[1][ $v ] ) ) { $o['sl'][ $k ] = $v; $sl[] = $x[1][ $v ]; } }
	$sn = array(); foreach ( $o['si'] as $v ) { if ( isset( $kat['sinne'][1][ $v ] ) ) { $sn[] = $kat['sinne'][1][ $v ]; } }
	$info = array(); $lab = function ( $k, $l ) use ( $kat ) { $x = array(); foreach ( $l as $v ) { if ( isset( $kat[ $k ][1][ $v ] ) ) { $x[] = $kat[ $k ][1][ $v ]; } } return implode( ', ', $x ); };
	if ( '' !== mxnn_pr_text( $e['pr'] ?? '' ) ) { $info[] = array( 'Erlebt', mxnn_pr_text( $e['pr'] ) ); } if ( '' !== mxnn_tech_name( $o['tk'] ) ) { $info[] = array( 'Technik', mxnn_tech_name( $o['tk'] ) ); }
	if ( $tg['gefuehl'] ) { $info[] = array( 'Gefühle', $lab( 'gefuehl', $tg['gefuehl'] ) . ( $o['int'] ? ' · Stärke ' . $o['int'] . ' von 5' : '' ) ); } elseif ( $o['int'] ) { $info[] = array( 'Gefühlsstärke', $o['int'] . ' von 5' ); }
	if ( $tg['bild'] ) { $info[] = array( 'Bilder', $lab( 'bild', $tg['bild'] ) ); } if ( $sn ) { $info[] = array( 'Geruch, Klang, Körper', implode( ', ', $sn ) ); }
	if ( '' !== $o['fig'] ) { $info[] = array( 'Ich war im Traum', (string) preg_replace( '/\s*\(Hauptaspekt\)$/', '', $o['fig'] ) ); }
	if ( $tz || $frei ) { $info[] = array( 'Traumzeichen', implode( ' · ', array_merge( $tz, $frei ) ) ); }
	foreach ( array( 'orte' => 'Orte', 'personen' => 'Personen', 'bilder' => 'Bilder im Traum', 'gefuehl' => 'Gefühl', 'ton' => 'Geräusche', 'duft' => 'Düfte' ) as $k => $l ) { if ( '' !== trim( (string) ( $e[ $k ] ?? '' ) ) ) { $info[] = array( $l, (string) $e[ $k ] ); } }
	if ( '' !== (string) $r->essenz ) { $info[] = array( 'Essenz', (string) $r->essenz ); } if ( $sl ) { $info[] = array( 'Schlaf', implode( ' · ', $sl ) ); }
	$o['info'] = $info;
	if ( 'nacht' === $r->wann && function_exists( 'mxtr_nacht_vorsatz' ) ) { $v = mxtr_nacht_vorsatz( $uid, (string) $r->tag ); if ( $v && '' !== trim( (string) $v->text ) ) { $o['vi'] = array( 'art' => (string) ( mxtr_vtypen()[ $v->art ] ?? '' ), 'text' => (string) $v->text ); } }
	return $o;
}

// ---------------------------------------------------------------------------
// Rechnen: Klartraum-Leiter, Zahlen, Traumatlas
// ---------------------------------------------------------------------------
function mxnn_leiter_aus( $z ) {
	$s = array(
		array( 'Träume erinnern', '5 Träume aufgeschrieben', (int) ( $z['er'] ?? 0 ), 5 ),
		array( 'Dranbleiben', '7 Tage in Folge eingetragen', (int) ( $z['serie'] ?? 0 ), 7 ),
		array( 'Meine Traumzeichen kennen', '3 eigene Traumzeichen', (int) ( $z['tz'] ?? 0 ), 3 ),
		array( 'Reality Checks im Alltag', 'an 7 Tagen geübt', (int) ( $z['rct'] ?? 0 ), 7 ),
		array( 'Kurz davor', '1 präluzider Traum', max( (int) ( $z['prae'] ?? 0 ), (int) ( $z['klar'] ?? 0 ) ), 1 ),
		array( 'Erster Klartraum', '1 Klartraum', (int) ( $z['klar'] ?? 0 ), 1 ),
		array( 'Klarträume festigen', '5 Klarträume erlebt', (int) ( $z['klar'] ?? 0 ), 5 ),
	);
	$o = array(); $dran = -1;
	foreach ( $s as $i => $x ) { $ok = $x[2] >= $x[3]; if ( ! $ok && $dran < 0 ) { $dran = $i; } $o[] = array( 't' => $x[0], 's' => $x[1], 'n' => min( $x[2], $x[3] ), 'z' => $x[3], 'ok' => $ok ); }
	return array( 's' => $o, 'dran' => $dran );
}
function mxnn_zahlen( $uid ) {
	global $wpdb; $t = mxtr_t( 'seq' ); $c = array(); $heute = mxnn_tag();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT art, COUNT(*) AS c FROM $t WHERE user_id=%d GROUP BY art", $uid ) ) as $r ) { $c[ (string) $r->art ] = (int) $r->c; }
	$st = function_exists( 'mxtr_stats' ) ? mxtr_stats( $uid ) : array( 'trserie' => 0 ); $rct = 0; $rcb = 0; $rcp = 0; $rc7 = 0;
	if ( function_exists( 'mxz_t' ) ) {
		$z = mxz_t(); $rct = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tag) FROM $z WHERE user_id=%d AND zaehler='reality' AND art='a'", $uid ) );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT art, SUM(wert) AS c FROM $z WHERE user_id=%d AND zaehler='reality' AND art IN ('b','p') GROUP BY art", $uid ) ) as $r ) { if ( 'b' === $r->art ) { $rcb = (int) $r->c; } else { $rcp = (int) $r->c; } }
		$rc7 = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(wert),0) FROM $z WHERE user_id=%d AND zaehler='reality' AND art='a' AND tag>=%s", $uid, gmdate( 'Y-m-d', strtotime( $heute . ' -6 days' ) ) ) );
	}
	$q = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag ASC', $uid, gmdate( 'Y-m-d', strtotime( $heute . ' -29 days' ) ) ) );
	$er = 0; foreach ( $q as $r ) { if ( 'nichts' !== $r->art ) { $er++; } }
	return array( 'er' => array_sum( $c ) - (int) ( $c['nichts'] ?? 0 ), 'serie' => (int) ( $st['trserie'] ?? 0 ), 'jetzt' => function_exists( 'mxtr_serie_aktuell' ) ? (int) mxtr_serie_aktuell( $uid ) : 0,
		'tz' => function_exists( 'mxtr_zeichen_liste' ) ? count( mxtr_zeichen_liste( $uid ) ) : 0, 'rct' => $rct, 'rc7' => $rc7, 'prae' => max( (int) ( $c['praeluzid'] ?? 0 ), $rcp ), 'klar' => max( (int) ( $c['klar'] ?? 0 ), $rcb ),
		'astral' => (int) ( $c['astral'] ?? 0 ), 'quote' => $q ? (int) round( 100 * $er / count( $q ) ) : 0, 'n30' => count( $q ), 'q' => $q );
}
// Die letzten 28 Nächte: k = Klartraum oder Astralreise, e = erinnert, n = nichts erinnert, leer = kein Eintrag
function mxnn_band_aus( $rows, $heute ) {
	$m = array(); foreach ( (array) $rows as $r ) { $m[ (string) $r->tag ] = in_array( $r->art, array( 'klar', 'astral' ), true ) ? 'k' : ( 'nichts' === $r->art ? 'n' : 'e' ); }
	$kt = isset( $GLOBALS['mxnn_kat'] ) ? (array) $GLOBALS['mxnn_kat'] : array();
	$o = array(); for ( $i = 27; $i >= 0; $i-- ) { $d = gmdate( 'Y-m-d', strtotime( $heute . ' 12:00:00 UTC' ) - $i * DAY_IN_SECONDS ); $x = $kt[ $d ] ?? null; $c = ''; $k = 0;
		if ( $x ) { $c = $x['n'] && $x['m'] ? 'nm' : ( $x['n'] ? 'n' : ( $x['m'] ? 'm' : ( $x['x'] ? '0' : '' ) ) ); $k = (int) $x['k']; }
		$o[] = array( 'l' => gmdate( 'j.n.', strtotime( $d . ' 12:00:00 UTC' ) ), 's' => $m[ $d ] ?? '', 'c' => $c, 'k' => $k, 'kl' => (int) ( $x['kl'] ?? 0 ), 'a' => (int) ( $x['a'] ?? 0 ), 'y' => (int) ( $x['y'] ?? 0 ) ); }
	return $o;
}
// Der Atlas liest auch den Text der Träume (zum Beispiel importierte): Orte, Personen, Gefühle und Bilder werden an Wortstämmen erkannt. Ein „$“ am Ende heißt: genau dieses Wort.
function mxnn_wortlisten() {
	return array(
		'orte' => array( 'Haus' => 'haus|häuser', 'Wohnung' => 'wohnung', 'Zimmer' => 'zimmer', 'Keller' => 'keller', 'Garten' => 'garten|gärten', 'Schule' => 'schule', 'Büro' => 'büro', 'Stadt' => 'stadt|städte', 'Dorf' => 'dorf', 'Strand' => 'strand', 'Meer' => 'meer', 'See' => 'see$|seen$', 'Fluss' => 'fluss|flüsse', 'Wald' => 'wald|wälder', 'Berg' => 'berg', 'Brücke' => 'brücke', 'Kirche' => 'kirche', 'Krankenhaus' => 'krankenhaus', 'Hotel' => 'hotel', 'Flughafen' => 'flughafen', 'Bahnhof' => 'bahnhof', 'Straße' => 'straße|strasse', 'Auto' => 'auto', 'Zug' => 'zug$|züge$|zuges$', 'Schiff' => 'schiff', 'Flugzeug' => 'flugzeug', 'Schloss' => 'schloss', 'Höhle' => 'höhle', 'Wüste' => 'wüste', 'Insel' => 'insel', 'Treppe' => 'treppe', 'Aufzug' => 'aufzug|fahrstuhl' ),
		'personen' => array( 'Mutter' => 'mutter|mama|mutti', 'Vater' => 'vater|papa|vati', 'Oma' => 'oma$|omas$|großmutter|grossmutter', 'Opa' => 'opa$|opas$|großvater|grossvater', 'Bruder' => 'bruder|brüder', 'Schwester' => 'schwester', 'Kind' => 'kind$|kinder', 'Baby' => 'baby|babys', 'Tochter' => 'tochter', 'Sohn' => 'sohn$|söhne$', 'Mann' => 'mann$|männer$', 'Frau' => 'frau$|frauen$', 'Freund' => 'freund', 'Partner' => 'partner', 'Chef' => 'chef', 'Lehrer' => 'lehrer', 'Nachbar' => 'nachbar', 'Tante' => 'tante', 'Onkel' => 'onkel', 'Fremder' => 'fremde$|fremder$|fremden$' ),
		'gefuehl' => array( 'ruhe' => 'ruhe|ruhig|friedlich|gelassen', 'freude' => 'freude|froh|glücklich', 'liebe' => 'liebe$|lieben$|liebevoll|geliebt', 'staunen' => 'staun', 'freiheit' => 'freiheit|frei$', 'angst' => 'angst|ängst|furcht|panik|bedroh', 'trauer' => 'trauer|traurig|weinen|weinte', 'verwirrung' => 'verwirr' ),
		'bild' => array( 'fliegen' => 'flieg|flog|flug$|schweb', 'wasser' => 'wasser|welle|ozean|regen$', 'licht' => 'licht|leucht|strahl', 'verstorbene' => 'verstorben|gestorben|tote$|toten$', 'tiere' => 'hund|katze|pferd|vogel|vögel|schlange|spinne|wolf|bär$|tier', 'raeume' => 'haus|häuser|zimmer|raum|räume|wohnung|keller', 'natur' => 'wald|baum|bäume|blume|berg|wiese|feld$', 'fallen' => 'fiel|fall$|fallen$|stürz|abstürz', 'weltall' => 'stern|weltall|planet|mond$|universum|galaxi', 'symbole' => 'symbol|muster|zahl$|zahlen$' ),
	);
}
function mxnn_wort_trifft( $text, $muster, $lang ) {
	foreach ( explode( '|', $muster ) as $m ) {
		$ex = '$' === substr( $m, -1 ); $m = $ex ? substr( $m, 0, -1 ) : $m;
		if ( preg_match( '/(?<!\p{L})' . preg_quote( $m, '/' ) . ( $ex ? '' : '\p{L}{0,' . (int) $lang . '}' ) . '(?!\p{L})/u', $text ) ) { return true; }
	}
	return false;
}
// Was im Text eines Traums vorkommt: Orte und Personen (Namen), Gefühle und Bilder (Schlüssel wie bei den Schlagworten)
function mxnn_finde( $text ) {
	$t = mxnn_klein( $text ); $o = array( 'orte' => array(), 'personen' => array(), 'gefuehl' => array(), 'bild' => array() ); if ( '' === $t ) { return $o; }
	foreach ( mxnn_wortlisten() as $k => $l ) { foreach ( $l as $n => $m ) { if ( mxnn_wort_trifft( $t, $m, in_array( $k, array( 'orte', 'personen' ), true ) ? 3 : 5 ) ) { $o[ $k ][] = (string) $n; } } }
	return $o;
}
function mxnn_atlas_aus( $rows, $zn ) {
	$kat = mxtr_kat(); $z = array(); $f = array( 'orte' => array(), 'personen' => array() ); $nm = array(); $gf = array(); $bi = array();
	foreach ( (array) $rows as $r ) {
		$e = mxnn_ein( $r->eindruck ); $heu = mxnn_klein( $r->text . ' ' . ( $e['zeichen'] ?? '' ) . ' ' . ( $e['bilder'] ?? '' ) ); $fd = mxnn_finde( (string) $r->text );
		foreach ( (array) $zn as $n ) { $k = mxnn_klein( $n ); if ( '' !== $k && false !== mb_strpos( $heu, $k ) ) { $z[ (string) $n ] = ( $z[ (string) $n ] ?? 0 ) + 1; } }
		foreach ( array( 'orte', 'personen' ) as $feld ) {
			$da = array();
			foreach ( array_merge( mxnn_teile( $e[ $feld ] ?? '' ), $fd[ $feld ] ) as $t ) { $k = mxnn_klein( $t ); if ( isset( $da[ $k ] ) ) { continue; } $da[ $k ] = 1; $f[ $feld ][ $k ] = ( $f[ $feld ][ $k ] ?? 0 ) + 1; if ( ! isset( $nm[ $k ] ) ) { $nm[ $k ] = $t; } }
		}
		foreach ( mxnn_tags_lesen( $r->tags ) as $k => $l ) { foreach ( array_unique( array_merge( $l, $fd[ $k ] ) ) as $v ) { if ( ! isset( $kat[ $k ][1][ $v ] ) ) { continue; } $n = $kat[ $k ][1][ $v ]; if ( 'gefuehl' === $k ) { $gf[ $n ] = ( $gf[ $n ] ?? 0 ) + 1; } else { $bi[ $n ] = ( $bi[ $n ] ?? 0 ) + 1; } } }
	}
	$top = function ( $a, $namen = null ) { arsort( $a ); $o = array(); foreach ( array_slice( $a, 0, 8, true ) as $k => $n ) { $o[] = array( (string) ( $namen ? ( $namen[ $k ] ?? $k ) : $k ), (int) $n ); } return $o; };
	$vor = array(); $zk = array_map( 'mxnn_klein', array_map( 'strval', (array) $zn ) );
	foreach ( array( $top( $f['orte'], $nm ), $top( $f['personen'], $nm ), $top( $bi ) ) as $l ) { foreach ( $l as $x ) { if ( $x[1] >= 3 && ! in_array( mxnn_klein( $x[0] ), array_merge( $zk, array( 'mann', 'frau', 'kind', 'zimmer' ) ), true ) && mb_strlen( $x[0] ) <= 30 && false === strpos( $x[0], ' ' ) ) { $vor[ mxnn_klein( $x[0] ) ] = $x; } } }
	uasort( $vor, function ( $a, $b ) { return $b[1] <=> $a[1]; });
	return array( 'zeichen' => $top( $z ), 'orte' => $top( $f['orte'], $nm ), 'personen' => $top( $f['personen'], $nm ), 'gefuehle' => $top( $gf ), 'bilder' => $top( $bi ), 'n' => count( (array) $rows ), 'vor' => array_slice( array_values( $vor ), 0, 3 ) );
}
function mxnn_atlas( $uid ) {
	global $wpdb; $rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT text, tags, eindruck FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND art<>'nichts' ORDER BY id DESC LIMIT 1500", $uid ) );
	return mxnn_atlas_aus( $rows, function_exists( 'mxtr_zeichen_namen' ) ? mxtr_zeichen_namen( $uid ) : array() );
}
// Einmalig: alle Träume (auch importierte) durchsuchen und Gefundenes bei den Träumen ergänzen. Was schon eingetragen ist, bleibt; es kommt nur dazu.
function mxnn_atlas_nachtragen( $uid ) {
	global $wpdb; $t = mxtr_t( 'seq' ); $zn = function_exists( 'mxtr_zeichen_namen' ) ? array_values( (array) mxtr_zeichen_namen( $uid ) ) : array(); $kat = mxtr_kat(); $geaendert = 0; $tage = array();
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 120 ); }
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, tag, text, tags, eindruck FROM $t WHERE user_id=%d AND art<>'nichts' ORDER BY id DESC LIMIT 3000", $uid ) ) as $r ) {
		$fd = mxnn_finde( (string) $r->text ); $e = mxnn_ein( $r->eindruck ); $e0 = $e; $d = array(); $heu = mxnn_klein( $r->text );
		foreach ( array( 'orte', 'personen' ) as $k ) {
			$alt = mxnn_teile( $e[ $k ] ?? '' ); $kl = array_map( 'mxnn_klein', $alt );
			foreach ( $fd[ $k ] as $n ) { if ( ! in_array( mxnn_klein( $n ), $kl, true ) ) { $alt[] = $n; $kl[] = mxnn_klein( $n ); } }
			$neu = mb_substr( implode( ', ', $alt ), 0, 300 ); if ( $neu !== (string) ( $e[ $k ] ?? '' ) && '' !== $neu ) { $e[ $k ] = $neu; }
		}
		$fz = array(); foreach ( $zn as $n ) { $k2 = mxnn_klein( $n ); if ( '' !== $k2 && false !== mb_strpos( $heu, $k2 ) ) { $fz[] = $n; } }
		if ( $fz ) { $zm = mxnn_zeichen_mix( $e['zeichen'] ?? '', array_merge( mxnn_zeichen_teile( $e['zeichen'] ?? '' ), $fz ), $zn ); if ( '' !== $zm ) { $e['zeichen'] = $zm; } }
		if ( $e !== $e0 ) { $d['eindruck'] = wp_json_encode( $e, JSON_UNESCAPED_UNICODE ); }
		$tg = mxnn_tags_lesen( $r->tags ); $tn = mxnn_tags_mix( $r->tags, array_values( array_unique( array_merge( $tg['gefuehl'], $fd['gefuehl'] ) ) ), array_values( array_unique( array_merge( $tg['bild'], $fd['bild'] ) ) ) );
		if ( $tn !== (string) $r->tags ) { $d['tags'] = $tn; }
		if ( $d ) { $wpdb->update( $t, $d, array( 'id' => (int) $r->id ) ); $geaendert++; $tage[ (string) $r->tag ] = 1; }
	}
	foreach ( array_keys( $tage ) as $tg ) { mxtr_seq_sync( $uid, $tg ); }
	update_user_meta( $uid, 'mxnn_atlas_nach', array( 't' => time(), 'n' => $geaendert ) );
	return $geaendert;
}
function mxnn_wirk( $uid ) { $w = get_user_meta( $uid, 'mxnn_w', true ); return is_array( $w ) ? $w : array(); }
// Welche Intention wirkt: nach Art (aus den Einträgen am Morgen danach) und nach eigener Einschätzung
function mxnn_int_stats( $uid ) {
	$v = function_exists( 'mxtr_vorsaetze' ) ? (array) mxtr_vorsaetze( $uid, 200 ) : array(); $typ = function_exists( 'mxtr_vtypen' ) ? mxtr_vtypen() : array(); $g = array(); $mit = 0;
	foreach ( $v as $r ) { if ( null === $r->erfolg ) { continue; } $mit++; $tx = trim( (string) ( $r->text ?? '' ) ); $k = '' !== $tx ? mb_strtolower( preg_replace( '/\s+/u', ' ', $tx ) ) : 'art:' . (string) $r->art; $tl = (string) ( $typ[ (string) $r->art ] ?? '' ); if ( ! isset( $g[ $k ] ) ) { $g[ $k ] = array( '' !== $tx ? mb_substr( $tx, 0, 90 ) : ( '' !== $tl ? $tl : (string) $r->art ), 0, 0, '' !== $tx ? $tl : '' ); } $g[ $k ][2]++; if ( $r->erfolg ) { $g[ $k ][1]++; } }
	$l = array_values( $g ); usort( $l, function ( $a, $b ) { return ( $b[1] / max( 1, $b[2] ) <=> $a[1] / max( 1, $a[2] ) ) ?: ( $b[2] - $a[2] ); } );
	$w = array( 0, 0, 0 ); foreach ( mxnn_wirk( $uid ) as $x ) { $x = (int) $x; if ( isset( $w[ $x ] ) ) { $w[ $x ]++; } }
	return array( 'n' => count( $v ), 'mit' => $mit, 'l' => array_slice( $l, 0, 8 ), 'w' => array( $w[2], $w[1], $w[0] ) );
}
// Je Tag: Nacht und Mittag getrennt (c = n, m, nm, 0 = nichts erinnert, leer = kein Eintrag; k = Klartraum oder Astralreise)
function mxnn_band_kat( $uid, $heute ) {
	global $wpdb; $o = array(); if ( ! function_exists( 'mxtr_t' ) ) { return $o; }
	$sql = function_exists( 'mxtj_katsql' ) ? mxtj_katsql() : "CASE WHEN wann='mittag' THEN 'mittag' ELSE 'nacht' END";
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, (' . $sql . ') AS kat FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag>=%s', $uid, gmdate( 'Y-m-d', strtotime( $heute . ' -30 days' ) ) ) ) as $r ) {
		$d = (string) $r->tag; if ( ! isset( $o[ $d ] ) ) { $o[ $d ] = array( 'n' => 0, 'm' => 0, 'x' => 0, 'k' => 0, 'kl' => 0, 'a' => 0, 'y' => 0 ); } $o[ $d ]['x'] = 1;
		if ( 'nichts' === $r->art ) { continue; }
		if ( 'hypno' === $r->kat ) { $o[ $d ]['y'] = 1; } if ( in_array( $r->art, array( 'astral', 'astral_v' ), true ) ) { $o[ $d ]['a'] = 1; } if ( 'klar' === $r->art ) { $o[ $d ]['kl'] = 1; }
		if ( 'astral_v' === $r->art ) { continue; } // eine Übung ist kein erinnerter Traum
		if ( 'mittag' === $r->kat ) { $o[ $d ]['m'] = 1; } elseif ( 'nacht' === $r->kat ) { $o[ $d ]['n'] = 1; }
		if ( in_array( $r->art, array( 'klar', 'astral' ), true ) ) { $o[ $d ]['k'] = 1; }
	}
	return $o;
}
function mxnn_weg( $uid ) {
	$z = mxnn_zahlen( $uid ); $q = $z['q']; unset( $z['q'] ); $b = array_slice( $q, -28 );
	$GLOBALS['mxnn_kat'] = mxnn_band_kat( $uid, mxnn_tag() );
	return array( 'leiter' => mxnn_leiter_aus( $z ), 'z' => $z, 'band' => mxnn_band_aus( $b, mxnn_tag() ), 'int' => mxnn_int_stats( $uid ) ) + ( mxnn_heute2_ok() ? mxnn_weg2( $uid, $z, $q ) : array() );
}
// ---------------------------------------------------------------------------
// Mein Weg (neue Ansicht): vier Wege mit eigenen Stufen, dazu „Welche Technik wirkt bei dir?“
// ---------------------------------------------------------------------------
// Aus den Einträgen: wie oft welche Protokoll-Angabe vorkam, dazu Astralreisen, Astral-Übungen und Hypnagog-Einträge
function mxnn_pr_zahlen_aus( $rows ) {
	$o = array( 'hs' => 0, 'hh' => 0, 'astral' => 0, 'astral_v' => 0, 'hypno' => 0 ); foreach ( mxnn_protokoll() as $l ) { foreach ( $l as $k => $x ) { $o[ $k ] = 0; } }
	foreach ( (array) $rows as $r ) {
		$a = (string) $r->art; if ( 'hypno_s' === $a ) { $o['hs']++; } elseif ( 'hypno_h' === $a ) { $o['hh']++; } elseif ( 'astral' === $a || 'astral_v' === $a ) { $o[ $a ]++; }
		if ( 'hypno' === mxnn_pr_art( $a, (string) ( $r->wann ?? '' ) ) ) { $o['hypno']++; }
		foreach ( mxnn_pr_liste( mxnn_ein( $r->eindruck ?? '' )['pr'] ?? '' ) as $k ) { if ( isset( $o[ $k ] ) && '_' === substr( $k, 1, 1 ) ) { $o[ $k ]++; } }
	}
	return $o;
}
function mxnn_pr_zahlen( $uid ) {
	global $wpdb;
	return mxnn_pr_zahlen_aus( $wpdb->get_results( $wpdb->prepare( 'SELECT art, wann, eindruck FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND ( art IN ('hypno','hypno_s','hypno_h','astral','astral_v') OR wann IN ('hyp_mittag','hyp_abend') OR eindruck LIKE %s ) ORDER BY id DESC LIMIT 3000", $uid, '%"pr":%' ) ) );
}
// Meiste Nächte mit ein und derselben Technik eines Fokus, und alle geübten Nächte eines Fokus
function mxnn_exp_max( $m, $f ) { $g = array(); foreach ( (array) ( $m['n'] ?? array() ) as $x ) { if ( is_array( $x ) && $f === (string) ( $x['f'] ?? '' ) && ! empty( $x['t'] ) ) { $g[ (string) $x['t'] ] = ( $g[ (string) $x['t'] ] ?? 0 ) + 1; } } return $g ? max( $g ) : 0; }
function mxnn_exp_anzahl( $m, $f ) { $n = 0; foreach ( (array) ( $m['n'] ?? array() ) as $x ) { if ( is_array( $x ) && $f === (string) ( $x['f'] ?? '' ) && ! empty( $x['t'] ) ) { $n++; } } return $n; }
// Die vier Wege. $z: er, serie, n28, tz, rct, ia (Abende mit Intention), tn (meiste Nächte mit einer Klartraum-Technik), prae, klar, astral, au (Astral-Übungen), p (Protokoll-Zahlen)
function mxnn_wege_aus( $z ) {
	$g = function ( $k ) use ( $z ) { return (int) ( $z[ $k ] ?? 0 ); }; $p = function ( $k ) use ( $z ) { return (int) ( $z['p'][ $k ] ?? 0 ); };
	$st = array(
		'erinnern' => array( 'Die Traumerinnerung ist das Fundament. Jede Stufe hakt sich von selbst ab, sobald du genug Träume eingetragen hast.', array(
			array( 'Erster Traum', '1 Traum aufgeschrieben', $g( 'er' ), 1 ), array( 'Sammeln', '5 Träume aufgeschrieben', $g( 'er' ), 5 ), array( '5 Tage in Folge', 'jeden Tag einen Traum eingetragen', $g( 'serie' ), 5 ),
			array( '10 Tage in Folge', 'jeden Tag einen Traum eingetragen', $g( 'serie' ), 10 ), array( '15 Tage in Folge', 'jeden Tag einen Traum eingetragen', $g( 'serie' ), 15 ),
			array( 'Jede zweite Nacht', 'an 14 von 28 Nächten erinnert', $g( 'n28' ), 14 ), array( 'Fast jede Nacht', 'an 21 von 28 Nächten erinnert', $g( 'n28' ), 21 ), array( 'Jede Nacht', 'an 28 von 28 Nächten erinnert', $g( 'n28' ), 28 ) ) ),
		'klar' => array( 'Der Weg zum Klartraum in kleinen Schritten. Die Stufen haken sich von selbst ab: durch Traumzeichen, Reality Checks, Intention, Technik und deine Einträge.', array(
			array( 'Meine Traumzeichen kennen', '3 eigene Traumzeichen', $g( 'tz' ), 3 ), array( 'Reality Checks im Alltag', 'an 7 Tagen geübt', $g( 'rct' ), 7 ), array( 'Intention gesetzt', 'an 7 Tagen morgens gesetzt', $g( 'ia' ), 7 ), array( 'Intention wiederholt', 'an 3 Tagen 10 Mal wiederholt', $g( 'iwt' ), 3 ),
			array( '7 Nächte geübt', 'Klartraum-Technik angewendet', $g( 'tt' ), 7 ), array( 'Zeichen erkannt', '1 Traumzeichen im Traum erkannt', $g( 'tzt' ), 1 ),
			array( 'Kurz davor', '1 präluzider Traum', max( $g( 'prae' ), $g( 'klar' ) ), 1 ), array( 'Erster Klartraum', '1 Klartraum', $g( 'klar' ), 1 ),
			array( '5 Zeichen erkannt', 'Traumzeichen im Traum erkannt', $g( 'tzt' ), 5 ), array( '28 Nächte geübt', 'Klartraum-Technik angewendet', $g( 'tt' ), 28 ), array( '5 präluzide Träume', 'kurz vor dem Klartraum', $g( 'prae' ), 5 ),
			array( '3 Klarträume', 'erlebt', $g( 'klar' ), 3 ), array( '10 Zeichen erkannt', 'Traumzeichen im Traum erkannt', $g( 'tzt' ), 10 ), array( '10 präluzide Träume', 'kurz vor dem Klartraum', $g( 'prae' ), 10 ),
			array( '5 Klarträume', 'erlebt, es festigt sich', $g( 'klar' ), 5 ), array( '10 Klarträume', 'erlebt, du bist sicher darin', $g( 'klar' ), 10 ) ) ),
		'hypno' => array( 'Der Übergang zwischen Wachen und Schlaf. Tippe bei einem Hypnagog-Eintrag an, was aufgetaucht ist, dann hakt sich die Stufe ab.', array(
			array( 'Erster Eintrag', '1 hypnagoger Eintrag', $p( 'hypno' ), 1 ), array( 'Wahrgenommen', 'im Halbschlaf etwas gesehen, gehört oder gespürt', $g( 'hw' ), 1 ),
			array( 'Vielfältig wahrgenommen', 'Farben, Bilder, Klänge und Körpergefühl: 4 Arten erlebt', ( ( $p( 'h_farben' ) + $p( 'hs' ) ) > 0 ? 1 : 0 ) + ( $p( 'h_bilder' ) > 0 ? 1 : 0 ) + ( ( $p( 'h_klang' ) + $p( 'hh' ) ) > 0 ? 1 : 0 ) + ( $p( 'h_koerper' ) > 0 ? 1 : 0 ), 4 ), array( '5 mal wahrgenommen', 'im Halbschlaf', $g( 'hw' ), 5 ), array( 'Jeden zweiten Tag', 'an 14 von 28 Tagen geübt', $g( 'hd' ), 14 ),
			array( 'Bewusst in den Traum', 'vom Halbschlaf direkt hinein', $p( 'h_traum' ), 1 ), array( '10 mal wahrgenommen', 'im Halbschlaf', $g( 'hw' ), 10 ), array( 'Täglich', 'an 28 von 28 Tagen geübt', $g( 'hd' ), 28 ) ) ),
		'astral' => array( 'Das Lösen geschieht meist in Stufen, nicht auf einmal. Tippe bei einer Astral-Übung an, was du wahrgenommen hast (Schwere, Wärme, Vibrationen, Geräusche, Bilder, Schweben) und wie weit du gekommen bist.', array(
			array( 'Üben', '5 Astral-Übungen gemacht', $g( 'au' ), 5 ), array( '3 Nächte in Folge', 'Astral geübt', $g( 'as' ), 3 ), array( '7 Nächte in Folge', 'Astral geübt', $g( 'as' ), 7 ),
			array( 'Astral wahrgenommen', 'Schwere, Vibrationen, Geräusche, Bilder oder Schweben', $g( 'aw' ), 1 ), array( '5 mal wahrgenommen', 'bei Astral-Übungen', $g( 'aw' ), 5 ), array( 'Jeden zweiten Tag', 'an 14 von 28 Tagen geübt', $g( 'ad' ), 14 ),
			array( 'Schlafparalyse', 'der Körper schläft, du bist wach', $p( 'a_paralyse' ), 1 ), array( 'Körper verlassen', 'Austritt gelungen', max( $p( 'a_austritt' ), $g( 'astral' ) ), 1 ), array( 'Astralreise erlebt', '1 Astralreise', $g( 'astral' ), 1 ),
			array( '5 Astralreisen', 'erlebt', $g( 'astral' ), 5 ), array( '10 mal wahrgenommen', 'bei Astral-Übungen', $g( 'aw' ), 10 ), array( 'Täglich', 'an 28 von 28 Tagen geübt', $g( 'ad' ), 28 ), array( '10 Astralreisen', 'erlebt', $g( 'astral' ), 10 ) ) ),
	);
	$o = array();
	foreach ( $st as $f => $w ) { $s = array(); $dran = -1; foreach ( $w[1] as $i => $x ) { $ok = $x[2] >= $x[3]; if ( ! $ok && $dran < 0 ) { $dran = $i; } $s[] = array( 't' => $x[0], 's' => $x[1], 'n' => min( $x[2], $x[3] ), 'z' => $x[3], 'ok' => $ok ); } $o[ $f ] = array( 'i' => $w[0], 's' => $s, 'dran' => $dran ); }
	return $o;
}
// Je Tag: was eingetragen wurde (er = Traum erinnert, kl = Klartraum oder präluzid, hy = Hypnagog, as = Astralreise oder Übung mit mindestens Vibrationen)
function mxnn_tage_aus( $rows ) {
	$o = array();
	foreach ( (array) $rows as $r ) {
		$d = (string) $r->tag; $a = (string) $r->art; if ( 'nichts' === $a ) { continue; } if ( ! isset( $o[ $d ] ) ) { $o[ $d ] = array( 'er' => 0, 'kl' => 0, 'hy' => 0, 'as' => 0 ); }
		$pt = mxnn_pr_art( $a, (string) ( $r->wann ?? '' ) ); $pr = mxnn_pr_liste( mxnn_ein( $r->eindruck ?? '' )['pr'] ?? '' );
		if ( '' === $pt || 'astral' === $a ) { $o[ $d ]['er'] = 1; } if ( in_array( $a, array( 'klar', 'praeluzid' ), true ) ) { $o[ $d ]['kl'] = 1; } if ( 'hypno' === $pt ) { $o[ $d ]['hy'] = 1; }
		if ( 'astral' === $a || ( 'astral_v' === $a && array_intersect( $pr, array( 'a_vibration', 'a_bilder', 'a_klang', 'a_paralyse', 'a_schweben', 'a_austritt' ) ) ) ) { $o[ $d ]['as'] = 1; }
	}
	return $o;
}
// Welche Technik wirkt: je Technik die Nächte, in denen am Morgen danach (mittags: am selben Tag) das Ziel des Fokus eingetragen wurde. Laufende Nächte zählen noch nicht.
function mxnn_tech_wirkt_aus( $nn, $tage, $tech, $abend, $tag ) {
	$fk = mxnn_fokusse(); $feld = array( 'erinnern' => 'er', 'klar' => 'kl', 'hypno' => 'hy', 'astral' => 'as' ); $g = array();
	foreach ( (array) $nn as $key => $x ) {
		$f = is_array( $x ) ? (string) ( $x['f'] ?? '' ) : ''; if ( ! isset( $feld[ $f ] ) || empty( $x['t'] ) ) { continue; }
		$mi = 'm' === substr( (string) $key, -1 ); $k = $mi ? substr( (string) $key, 0, -1 ) : (string) $key; if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $k ) || ( $mi ? $k >= $tag : $k >= $abend ) ) { continue; }
		$d = $mi ? $k : gmdate( 'Y-m-d', strtotime( $k . ' 12:00:00 UTC' ) + DAY_IN_SECONDS ); $id = $f . ':' . $x['t'];
		if ( ! isset( $g[ $id ] ) ) { $nm = ''; foreach ( (array) ( $tech[ $f ] ?? array() ) as $t ) { if ( $t['id'] === $x['t'] ) { $nm = (string) $t['n']; } } if ( '' === $nm ) { continue; } $g[ $id ] = array( $nm, 0, 0, $fk[ $f ][1] ); }
		$g[ $id ][2]++; if ( ! empty( $tage[ $d ][ $feld[ $f ] ] ) ) { $g[ $id ][1]++; }
	}
	$l = array_values( $g ); usort( $l, function ( $a, $b ) { return ( $b[1] / max( 1, $b[2] ) <=> $a[1] / max( 1, $a[2] ) ) ?: ( $b[2] - $a[2] ); } );
	return array_slice( $l, 0, 8 );
}
// Für die Stufen: Einträge mit einem Traumzeichen (tzt), längste Reihe von Tagen mit Astral-Übung oder Astralreise (as), Einträge mit etwas Wahrgenommenem im Halbschlaf (hw) und bei Astral (aw), Tage der letzten 28 mit Hypnagog (hd) und Astral (ad)
function mxnn_stufen_extra( $uid ) {
	global $wpdb; $tzt = 0; $d = array(); $hw = 0; $aw = 0; $hd = array(); $ad = array(); $ab = gmdate( 'Y-m-d', strtotime( mxnn_tag() . ' -27 days' ) );
	$hk = array_keys( mxnn_protokoll()['hypno'] ); $ak = array_keys( mxnn_protokoll()['astral'] );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, wann, eindruck FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND art<>'nichts' ORDER BY id DESC LIMIT 3000", $uid ) ) as $r ) {
		$e = mxnn_ein( $r->eindruck ?? '' ); $pr = mxnn_pr_liste( $e['pr'] ?? '' ); $t = (string) $r->tag; $a = (string) $r->art; $pt = mxnn_pr_art( $a, (string) ( $r->wann ?? '' ) );
		if ( 'astral' === $pt ) { $d[ $t ] = 1; if ( $t >= $ab ) { $ad[ $t ] = 1; } if ( 'astral' === $a || array_intersect( $pr, $ak ) ) { $aw++; } }
		elseif ( 'hypno' === $pt ) { if ( $t >= $ab ) { $hd[ $t ] = 1; } if ( in_array( $a, array( 'hypno_s', 'hypno_h' ), true ) || array_intersect( $pr, $hk ) ) { $hw++; } }
		elseif ( '' !== trim( (string) ( $e['zeichen'] ?? '' ) ) ) { $tzt++; }
	}
	ksort( $d ); $best = 0; $run = 0; $vor = 0;
	foreach ( array_keys( $d ) as $k ) { $x = strtotime( $k . ' 12:00:00 UTC' ); $run = ( $vor && $x - $vor <= DAY_IN_SECONDS + 3600 ) ? $run + 1 : 1; $vor = $x; if ( $run > $best ) { $best = $run; } }
	return array( 'tzt' => $tzt, 'as' => $best, 'hw' => $hw, 'aw' => $aw, 'hd' => count( $hd ), 'ad' => count( $ad ) );
}
function mxnn_weg2( $uid, $z, $q ) {
	global $wpdb; $tag = mxnn_tag(); $m = mxnn_exp( $uid ); $p = mxnn_pr_zahlen( $uid ); $ab = gmdate( 'Y-m-d', strtotime( $tag . ' -27 days' ) ); $n28 = 0;
	foreach ( (array) $q as $r ) { if ( 'nichts' !== $r->art && (string) $r->tag >= $ab ) { $n28++; } }
	$ia = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'vorsatz' ) . " WHERE user_id=%d AND text<>''", $uid ) );
	$iwt = 0; if ( function_exists( 'mxmr_iw_alle' ) ) { $zl = function_exists( 'mxmr_iw_ziel' ) ? (int) mxmr_iw_ziel() : 10; foreach ( mxmr_iw_alle( $uid ) as $c ) { if ( (int) $c >= $zl ) { $iwt++; } } }
	$ez = mxnn_stufen_extra( $uid );
	$wege = mxnn_wege_aus( array( 'n28' => $n28, 'ia' => $ia, 'iwt' => $iwt, 'tn' => mxnn_exp_max( $m, 'klar' ), 'tt' => mxnn_exp_anzahl( $m, 'klar' ), 'tzt' => $ez['tzt'], 'as' => $ez['as'], 'hw' => $ez['hw'], 'aw' => $ez['aw'], 'hd' => $ez['hd'], 'ad' => $ez['ad'], 'au' => max( $p['astral'] + $p['astral_v'], mxnn_exp_anzahl( $m, 'astral' ) ), 'p' => $p ) + $z );
	$nn = isset( $m['n'] ) && is_array( $m['n'] ) ? $m['n'] : array(); $tw = array();
	if ( $nn ) { $min = substr( (string) min( array_keys( $nn ) ), 0, 10 ); $tw = mxnn_tech_wirkt_aus( $nn, mxnn_tage_aus( $wpdb->get_results( $wpdb->prepare( 'SELECT tag, wann, art, eindruck FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag>=%s LIMIT 6000', $uid, $min ) ) ), mxnn_techniken(), mxnn_abend(), $tag ); }
	return array( 'wege' => $wege, 'tw' => $tw, 'zp' => array( 'av' => (int) $p['astral_v'], 'hy' => (int) $p['hypno'] ) );
}


// ---------------------------------------------------------------------------
// Neues „Heute“: Fokus, Nacht-Kreis, eine Karte je Tageszeit, Experiment. Zuerst nur Administratoren; für alle: Option mxnn_heute2 auf 1 setzen.
// Speicher: user_meta mxnn_exp = array( 'f' => Fokus, 't' => array( Fokus => Technik ), 'n' => array( Abend-Tag (mittags: Tag + „m“) => array( 'f', 't', 'w' ) ) )
// ---------------------------------------------------------------------------
function mxnn_heute2_ok() { return current_user_can( 'manage_options' ) || '0' !== (string) get_option( 'mxnn_heute2', '1' ); } // seit 1.481.0 für alle; wieder nur Admins: Option mxnn_heute2 auf 0
function mxnn_fokusse() {
	return array( 'erinnern' => array( '🌙', 'Erinnern', 'Träume erinnern', '#3b5bdb' ), 'klar' => array( '✨', 'Klartraum', 'Klarträume', '#7c5cff' ),
		'hypno' => array( '🌀', 'Hypnagog', 'Hypnagoge Zustände', '#0e8aa8' ), 'astral' => array( '🌌', 'Astral', 'Astralreisen', '#c2417d' ) );
}
// Tageszeit im Nacht-Kreis: bis 4 Uhr Nacht, bis 11 Uhr Morgen, bis 17 Uhr Tag, danach Abend
function mxnn_phase( $h ) { $h = (int) $h; return $h < 4 ? 'nacht' : ( $h < 11 ? 'morgen' : ( $h < 17 ? 'tag' : 'abend' ) ); }
function mxnn_abend() { return function_exists( 'mxtr_vorsatz_abend' ) ? (string) mxtr_vorsatz_abend() : mxnn_tag(); }
function mxnn_tid( $name ) { return substr( (string) preg_replace( '/[^a-z0-9]+/', '', strtr( mxnn_klein( $name ), array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss' ) ) ), 0, 28 ); }
function mxnn_tech_norm( $l ) {
	$o = array();
	foreach ( (array) $l as $x ) { $x = array_values( (array) $x ); $n = trim( (string) ( $x[0] ?? '' ) ); $id = mxnn_tid( $n ); if ( '' === $id || isset( $o[ $id ] ) ) { continue; } $o[ $id ] = array( 'id' => $id, 'n' => $n, 'w' => (string) ( $x[1] ?? '' ), 't' => (string) ( $x[2] ?? '' ), 'g' => (string) ( $x[3] ?? '' ) ); }
	return array_values( $o );
}
// Techniken je Fokus (Name, so geht's, Tipp). Klartraum, Hypnagog und Astral kommen aus den Technik-Lektionen der Academy, damit es nur eine Quelle gibt.
function mxnn_techniken() {
	static $o = null; if ( null !== $o ) { return $o; }
	$roh = array(
		'erinnern' => array(
			array( 'Still liegen bleiben', 'Bleib nach dem Aufwachen eine Minute liegen, ohne dich zu bewegen, und lass Bilder und Gefühle zurückkommen.', 'Oft fällt dir ein einzelnes Bild ein, und daran hängt die ganze Szene.' ),
			array( 'Sofort ein Stichwort', 'Schreib gleich nach dem Aufwachen auf, was noch da ist, auch Bruchstücke: ein Wort, eine Farbe, ein Gefühl.', 'Fällt dir nichts ein, trag „Nichts erinnert“ ein. Auch das trainiert.' ),
			array( 'Absicht zum Erinnern', 'Sag dir beim Einschlafen ruhig und ohne Druck: „Ich erinnere mich beim Aufwachen an meine Träume.“', 'Der Kopf nimmt mit in die Nacht, was zuletzt in ihm war.' ),
			array( 'Wecker im Traumfenster', 'Stell dir einen Wecker aus dem Wecker-Plan. Gegen Ende der Nacht sind die Träume länger und lebendiger. Werde kurz wach und notiere ein Stichwort.', 'Danach ruhig weiterschlafen. Zwei Weckzeiten reichen.' ),
			array( 'Sanfter Morgen', 'Leg Heft und Stift oder dein Telefon griffbereit ans Bett und starte ohne helles Licht und ohne Hektik in den Tag.', 'Helles Licht und Eile löschen die Erinnerung schnell.' ),
		),
		'klar' => array( array( 'MILD (Absicht setzen)', 'Beim Einschlafen sagst du dir innerlich: „Beim nächsten Traum erkenne ich, dass ich träume.“', 'Am besten nach dem Aufwachen in der zweiten Nachthälfte.' ) ),
		'hypno' => array( array( 'Bilder beobachten', 'Schau mit geschlossenen Augen auf die Muster und Bilder, die von selbst auftauchen, wie ein Zuschauer.', 'Nichts steuern. Nur schauen.' ) ),
		'astral' => array( array( 'Atemtechnik', 'Atme langsam und tief, spüre den Atem im Körper und verlängere das Ausatmen. Mit jedem Atemzug wird der Körper schwerer.', 'Zähle die Atemzüge, damit der Kopf beschäftigt bleibt.' ) ),
	);
	$b = function_exists( 'mxacd_bereiche' ) ? (array) mxacd_bereiche() : array();
	// Quellen: Bereich, Lektion, Gruppe. Techniken aus allen passenden Academy-Lektionen, damit es nur eine Quelle gibt.
	$q = array( 'erinnern' => array( array( 'traeume', 'erinnern10', 'Traumerinnerung' ) ), 'klar' => array( array( 'traeume', 'techniken', 'Einleiten' ), array( 'traeume', 'g2', 'Im Alltag' ), array( 'traeume', 'halten', 'Stabilisieren' ) ),
		'hypno' => array( array( 'hypnagog', 'techniken', 'Beim Einschlafen wach bleiben' ) ), 'astral' => array( array( 'astral', 'techniken', 'Austritt' ), array( 'astral', 'methoden', 'Weitere Wege' ), array( 'dissoziation', 'techniken', 'Einstieg: Loslassen' ) ) );
	foreach ( $roh as $f => $l ) { foreach ( $l as $i => $t ) { $roh[ $f ][ $i ] = array( $t[0], $t[1], $t[2] ?? '', 'erinnern' === $f ? 'Beim Aufwachen und Einschlafen' : '' ); } }
	foreach ( $q as $f => $quellen ) {
		$neu = array();
		foreach ( $quellen as $qq ) { foreach ( (array) ( $b[ $qq[0] ]['gruppen'] ?? array() ) as $g ) { foreach ( (array) ( $g[1] ?? array() ) as $l ) { if ( $qq[1] === ( $l['id'] ?? '' ) && ! empty( $l['tech'] ) ) { foreach ( $l['tech'] as $t ) { $neu[] = array( $t[0] ?? '', $t[1] ?? '', $t[2] ?? '', $qq[2] ); } } } } }
		if ( $neu ) { $roh[ $f ] = 'erinnern' === $f ? array_merge( $roh[ $f ], $neu ) : $neu; }
	}
	$o = array(); foreach ( $roh as $f => $l ) { $o[ $f ] = mxnn_tech_norm( $l ); }
	return $o;
}
function mxnn_tech_links() {
	if ( ! function_exists( 'mxacd_url' ) || ! function_exists( 'mxacd_sichtbar' ) || ! mxacd_sichtbar() ) { return array(); }
	return array( 'erinnern' => mxacd_url( 'traeume', 'erinnern10' ), 'klar' => mxacd_url( 'traeume', 'techniken' ), 'hypno' => mxacd_url( 'hypnagog', 'techniken' ), 'astral' => mxacd_url( 'astral', 'techniken' ) );
}
// Solange noch niemand gewählt hat: erst erinnern lernen, ab 5 notierten Träumen Klartraum
function mxnn_fokus_std( $uid, $er = null ) {
	if ( null === $er ) { global $wpdb; $er = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND art<>'nichts'", $uid ) ); }
	return (int) $er >= 5 ? 'klar' : 'erinnern';
}
function mxnn_exp( $uid ) { $m = get_user_meta( $uid, 'mxnn_exp', true ); return is_array( $m ) ? $m : array(); }
function mxnn_exp_set( $uid, $m ) { if ( isset( $m['n'] ) && is_array( $m['n'] ) ) { krsort( $m['n'] ); $m['n'] = array_slice( $m['n'], 0, 500, true ); } update_user_meta( $uid, 'mxnn_exp', $m ); }
// Stand fürs Anzeigen: Fokus, Technik, wie viele Nächte schon mit ihr, für heute Nacht vorgenommen, mittags geübt, im Traumfenster wach gewesen
function mxnn_exp_aus( $m, $abend, $tag, $tech, $std = 'erinnern' ) {
	$m = (array) $m; $fk = mxnn_fokusse(); $f = isset( $fk[ (string) ( $m['f'] ?? '' ) ] ) ? (string) $m['f'] : ( isset( $fk[ $std ] ) ? $std : 'erinnern' );
	$ids = array(); foreach ( (array) ( $tech[ $f ] ?? array() ) as $x ) { $ids[] = (string) $x['id']; }
	$tid = (string) ( $m['t'][ $f ] ?? '' ); if ( ! in_array( $tid, $ids, true ) ) { $tid = (string) ( $ids[0] ?? '' ); }
	$nn = isset( $m['n'] ) && is_array( $m['n'] ) ? $m['n'] : array(); $n = 0;
	$passt = function ( $x ) use ( $f, $tid ) { return is_array( $x ) && '' !== $tid && $tid === (string) ( $x['t'] ?? '' ) && $f === (string) ( $x['f'] ?? '' ); };
	foreach ( $nn as $x ) { if ( $passt( $x ) ) { $n++; } }
	// letzte Nacht: nur wenn der neue Abend schon begonnen hat (ab 5 Uhr), sonst läuft die Nacht noch
	$vor = ''; $v = $abend === $tag ? ( $nn[ gmdate( 'Y-m-d', strtotime( $tag . ' 12:00:00 UTC' ) - DAY_IN_SECONDS ) ] ?? null ) : null;
	if ( is_array( $v ) && ! empty( $v['t'] ) ) { foreach ( (array) ( $tech[ (string) ( $v['f'] ?? '' ) ] ?? array() ) as $x ) { if ( $x['id'] === $v['t'] ) { $vor = (string) $x['n']; } } }
	return array( 'f' => $f, 'tid' => $tid, 'n' => $n, 'ziel' => 14, 'an' => $passt( $nn[ $abend ] ?? null ), 'mi' => $passt( $nn[ $tag . 'm' ] ?? null ), 'wach' => ! empty( $nn[ $abend ]['w'] ), 'vor' => $vor );
}
function mxnn_exp_nacht( $m, $key, $f, $tid, $an ) {
	$m = (array) $m; if ( ! isset( $m['n'] ) || ! is_array( $m['n'] ) ) { $m['n'] = array(); } $x = isset( $m['n'][ $key ] ) && is_array( $m['n'][ $key ] ) ? $m['n'][ $key ] : array();
	if ( $an ) { $x['f'] = (string) $f; $x['t'] = (string) $tid; } else { unset( $x['f'], $x['t'] ); }
	if ( $x ) { $m['n'][ $key ] = $x; } else { unset( $m['n'][ $key ] ); }
	return $m;
}
function mxnn_exp_wach( $m, $key, $an ) {
	$m = (array) $m; if ( ! isset( $m['n'] ) || ! is_array( $m['n'] ) ) { $m['n'] = array(); } $x = isset( $m['n'][ $key ] ) && is_array( $m['n'][ $key ] ) ? $m['n'][ $key ] : array();
	if ( $an ) { $x['w'] = 1; } else { unset( $x['w'] ); }
	if ( $x ) { $m['n'][ $key ] = $x; } else { unset( $m['n'][ $key ] ); }
	return $m;
}
// Fokus, Technik, „heute Nacht übe ich das“, „im Traumfenster wach gewesen“
function mxnn_save_exp( $uid, $o ) {
	if ( ! mxnn_heute2_ok() ) { return false; }
	$m = mxnn_exp( $uid ); $tech = mxnn_techniken(); $tag = mxnn_tag(); $abend = mxnn_abend(); $v = sanitize_key( wp_unslash( $_POST['v'] ?? '' ) ); $an = ! empty( $_POST['an'] );
	$st = mxnn_exp_aus( $m, $abend, $tag, $tech, mxnn_fokus_std( $uid ) );
	if ( 'fokus' === $o ) { if ( ! isset( mxnn_fokusse()[ $v ] ) ) { return false; } $m['f'] = $v; }
	elseif ( 'tech' === $o ) {
		$ok = false; foreach ( (array) ( $tech[ $st['f'] ] ?? array() ) as $x ) { if ( $x['id'] === $v ) { $ok = true; } } if ( ! $ok ) { return false; }
		if ( ! isset( $m['t'] ) || ! is_array( $m['t'] ) ) { $m['t'] = array(); } $m['t'][ $st['f'] ] = $v; $m['f'] = $st['f'];
		foreach ( array( $abend, $tag . 'm' ) as $k ) { if ( isset( $m['n'][ $k ]['t'] ) ) { $m['n'][ $k ]['t'] = $v; $m['n'][ $k ]['f'] = $st['f']; } } // schon vorgenommen: gilt jetzt für die neue Technik
	}
	elseif ( 'exp' === $o ) { if ( '' === $st['tid'] ) { return false; } $m['f'] = $st['f']; $m = mxnn_exp_nacht( $m, empty( $_POST['mi'] ) ? $abend : $tag . 'm', $st['f'], $st['tid'], $an ); }
	elseif ( 'wach' === $o ) { $m = mxnn_exp_wach( $m, $abend, $an ); if ( function_exists( 'mxnl_ticks_setzen' ) ) { mxnl_ticks_setzen( array( 'n1' ), $an ? array( 'n1' ) : array() ); } } // zählt auch als Schritt „Wecker“ im bisherigen Tagesplan
	else { return false; }
	mxnn_exp_set( $uid, $m ); return true;
}

// ---------------------------------------------------------------------------
// Reiter „Heute Nacht“: alles von heute
// ---------------------------------------------------------------------------
function mxnn_heute( $uid ) {
	global $wpdb; $tag = mxnn_tag(); $tr = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s ORDER BY id ASC', $uid, $tag ) ) as $r ) { $tr[] = mxnn_zeile( $r ); }
	$h = function_exists( 'mxnl_stunde' ) ? (int) mxnl_stunde() : (int) current_time( 'G' ); $ph = $h >= 4 && $h < 11 ? 'morgen' : ( $h < 17 && $h >= 11 ? 'tag' : 'abend' );
	$vi = function_exists( 'mxtr_nacht_vorsatz' ) ? mxtr_nacht_vorsatz( $uid, $tag ) : null; $w = mxnn_wirk( $uid );
	$iv = function_exists( 'mxtr_vorsatz_abend' ) ? $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) ) : null;
	$rc = null; if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_stand' ) ) { $c = mxz_c( 'reality' ); if ( $c ) { $s = mxz_stand( $uid, $c ); $rc = array( 'heute' => (int) $s['heute'], 'woche' => (int) $s['woche'] ); } }
	$zall = function_exists( 'mxtr_zeichen_liste' ) ? array_values( (array) mxtr_zeichen_liste( $uid ) ) : array(); $z = array_values( array_filter( $zall, function ( $x ) { return function_exists( 'mxtr_zeichen_ok' ) ? mxtr_zeichen_ok( (string) $x['n'] ) : true; } ) ); $zt = $z ? $z[ ( (int) gmdate( 'z', strtotime( $tag . ' 12:00:00 UTC' ) ) ) % count( $z ) ] : null;
	$em = get_user_meta( $uid, 'mxnl_ent', true ); $lokal = function_exists( 'mxco_heute' ) ? mxco_heute( $uid ) : $tag; $hyp = is_array( $em ) && ( ! empty( $em[ $tag ] ) || ! empty( $em[ $lokal ] ) );
	$ticks = function_exists( 'mxnl_ticks' ) ? array_values( array_intersect( (array) ( mxnl_ticks( $uid )[ $tag ] ?? array() ), array_keys( mxnn_plan_kurz() ) ) ) : array();
	$bett = (string) get_user_meta( $uid, 'mxnn_bett', true ); if ( ! preg_match( '/^\d{2}:\d{2}$/', $bett ) ) { $bett = '23:00'; }
	$za = mxnn_zahlen( $uid ); $lt = mxnn_leiter_aus( $za ); $dran = $lt['dran'] >= 0 ? $lt['s'][ $lt['dran'] ] + array( 'i' => $lt['dran'] + 1 ) : null;
	$x = mxnn_heute2_ok() ? mxnn_exp_aus( mxnn_exp( $uid ), mxnn_abend(), $tag, mxnn_techniken(), mxnn_fokus_std( $uid, (int) ( $za['er'] ?? 0 ) ) ) : null;
	$seit48 = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - 2 * DAY_IN_SECONDS ); $ltz = array(); $lids = (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND datum>=%s ORDER BY id DESC LIMIT 1", $uid, $seit48 ) ); // nur der letzte Eintrag der letzten 48 Stunden (auch „Nichts erinnert“), seit 1.899.7 // nur der aktuelle Tag, auch „Nichts erinnert“ (soll sich ändern lassen), keine älteren Einträge
	foreach ( $lids as $lid ) { $o = mxnn_voll( $uid, (int) $lid ); if ( $o ) { $ltz[] = $o; } }
	return array( 'slt' => (object) ( function_exists( 'mxsz_karte' ) ? mxsz_karte( $uid ) : array() ), 'tag' => $tag, 'ph' => $ph, 'tr' => $tr, 'ltz' => $ltz, 'vi' => $vi && '' !== trim( (string) $vi->text ) ? array( 'art' => (string) ( mxtr_vtypen()[ $vi->art ] ?? '' ), 'text' => (string) $vi->text ) : null,
		'wirk' => isset( $w[ $tag ] ) ? (int) $w[ $tag ] : null, 'int' => $iv && '' !== trim( (string) $iv->text ) ? array( 'art' => (string) $iv->art, 'text' => (string) $iv->text ) : null,
		'iw' => function_exists( 'mxmr_iw_heute' ) ? (int) mxmr_iw_heute( $uid ) : -1, 'rc' => $rc, 'zt' => $zt ? array( 'n' => (string) $zt['n'], 'b' => (string) ( $zt['b'] ?? '' ) ) : null, 'zn' => count( $z ), 'zl' => array_map( function ( $x ) { return (string) $x['n']; }, $zall ),
		'hyp' => $hyp, 'ticks' => $ticks, 'bett' => $bett, 'serie' => function_exists( 'mxtr_serie_aktuell' ) ? (int) mxtr_serie_aktuell( $uid ) : 0, 'dran' => $dran, 'ph2' => mxnn_phase( $h ), 'x' => $x );
}

// ---------------------------------------------------------------------------
// Speichern (ein Aufruf je Tipp), nur eigene Daten
// ---------------------------------------------------------------------------
// Merkt den Traum auch für die Morgen-Runde, damit dort kein zweiter Eintrag für dieselbe Nacht entsteht
function mxnn_merk( $uid, $tag, $wann, $id ) {
	if ( $tag !== mxnn_tag() || 'nacht' !== $wann || ! $id || ! function_exists( 'mxmr_meta' ) || ! function_exists( 'mxmr_meta_set' ) ) { return; }
	if ( empty( mxmr_meta( $uid )[ $tag ]['sid'] ) ) { mxmr_meta_set( $uid, $tag, 'sid', (int) $id ); }
}
function mxnn_save_traum( $uid ) {
	global $wpdb; $t = mxtr_t( 'seq' ); $id = (int) ( $_POST['id'] ?? 0 ); $heute = mxnn_tag(); $arten = mxtr_arten(); $d = array();
	$hat = isset( $_POST['text'] ); $tx = $hat ? mxtr_len( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) ), 20000 ) : '';
	$uhr = trim( sanitize_text_field( wp_unslash( $_POST['uhr'] ?? '' ) ) ); if ( ! preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $uhr ) ) { $uhr = ''; }
	$art = sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ); if ( ! isset( $arten[ $art ] ) || 'nichts' === $art ) { $art = ''; } $slp = array();
	if ( $id ) {
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id=%d AND user_id=%d", $id, $uid ) ); if ( ! $r ) { return array( 'Der Traum wurde nicht gefunden.', 0 ); }
		$tag = (string) $r->tag; $leer = 'nichts' === $r->art;
		if ( $hat ) { if ( '' === $tx && ! $leer ) { return array( 'Bitte schreib kurz auf, was du noch weißt.', 0 ); } $d['text'] = $tx; if ( '' !== $tx && $leer ) { $d['art'] = $art ?: 'traum'; $leer = false; } }
		if ( '' !== $art && ! $leer ) { $d['art'] = $art; }
		if ( ! empty( $_POST['wada'] ) ) { // Tag, Schlafart und Uhrzeit ändern
			$tg = sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) ); if ( $tg !== $tag && function_exists( 'mxtr_datum_ok' ) && mxtr_datum_ok( $tg ) ) { $d['tag'] = $tg; }
			$wk = sanitize_key( wp_unslash( $_POST['wann'] ?? '' ) ); if ( in_array( $wk, array( 'nacht', 'mittag', 'hyp_mittag', 'hyp_abend' ), true ) && $wk !== (string) $r->wann ) { $d['wann'] = $wk; }
			if ( $uhr !== (string) $r->uhr ) { $d['uhr'] = $uhr; }
		}
	} else {
		$tag = 'gestern' === sanitize_key( wp_unslash( $_POST['tag'] ?? '' ) ) ? gmdate( 'Y-m-d', strtotime( $heute . ' -1 day' ) ) : $heute; $tg = sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) ); if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tg ) && $tg <= $heute && function_exists( 'mxtr_datum_ok' ) && mxtr_datum_ok( $tg ) ) { $tag = $tg; } $wk = sanitize_key( wp_unslash( $_POST['wann'] ?? 'nacht' ) );
		$wann = in_array( $wk, array( 'mittag', 'hyp_mittag', 'hyp_abend' ), true ) ? $wk : ( 'hyp' === $wk ? ( ( function_exists( 'mxnl_stunde' ) ? mxnl_stunde() : 20 ) < 17 ? 'hyp_mittag' : 'hyp_abend' ) : 'nacht' ); $hy = 0 === strpos( $wann, 'hyp' ); $std = $hy ? 'hypno' : 'traum'; if ( $hy && 'traum' === $art ) { $art = 'hypno'; }
		$max = function () use ( $wpdb, $t, $uid, $tag, $wann ) { return (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $t WHERE user_id=%d AND tag=%s AND wann=%s", $uid, $tag, $wann ) ); };
		if ( '' === $tx ) {
			if ( empty( $_POST['nichts'] ) ) { return array( 'Bitte schreib kurz auf, was du noch weißt.', 0 ); }
			if ( $max() ) { return array( '', 0 ); } // für diese Nacht steht schon etwas da
			if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { return array( 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.', 0 ); }
			mxtr_seq_add( $uid, $tag, array( 'wann' => $wann, 'art' => 'nichts', 'uhr' => $uhr ) ); $id = $max(); mxnn_merk( $uid, $tag, $wann, $id ); return array( '', $id );
		}
		// Aus „Nichts erinnert“ wird doch ein Traum: derselbe Eintrag, kein zweiter
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE user_id=%d AND tag=%s AND wann=%s AND art='nichts' ORDER BY id ASC LIMIT 1", $uid, $tag, $wann ) );
		if ( $r ) { $id = (int) $r->id; $d = array( 'text' => $tx, 'art' => $art ?: $std ); if ( '' !== $uhr ) { $d['uhr'] = $uhr; } }
		else {
			if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 60 ) ) { return array( 'Zu viele Einträge in kurzer Zeit. Bitte kurz warten.', 0 ); }
			mxtr_seq_add( $uid, $tag, array( 'wann' => $wann, 'art' => $art ?: $std, 'text' => $tx, 'uhr' => $uhr ) ); $id = $max();
			$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id=%d AND user_id=%d", $id, $uid ) ); if ( ! $r ) { return array( 'Das Speichern hat nicht geklappt. Bitte noch einmal.', 0 ); }
		}
		mxnn_merk( $uid, $tag, $wann, $id );
	}
	// Einzelheiten: nur was mitgeschickt wurde, ändert sich
	if ( isset( $_POST['kl'] ) ) { $k = (int) $_POST['kl']; $d['klarheit'] = $k >= 1 && $k <= 5 ? $k : 0; }
	if ( ! empty( $_POST['tgda'] ) ) { $d['tags'] = mxnn_tags_mix( $r->tags, (array) wp_unslash( $_POST['gf'] ?? array() ), (array) wp_unslash( $_POST['bi'] ?? array() ), ! empty( $_POST['sida'] ) ? (array) wp_unslash( $_POST['si'] ?? array() ) : null ); }
	$e = mxnn_ein( $r->eindruck ); $e0 = $e; $setz = function ( $k, $v ) use ( &$e ) { if ( '' !== $v ) { $e[ $k ] = $v; } else { unset( $e[ $k ] ); } };
	if ( isset( $_POST['seq'] ) ) { $sq = array(); foreach ( (array) wp_unslash( $_POST['seq'] ) as $q ) { $q = trim( sanitize_textarea_field( (string) $q ) ); if ( '' !== $q ) { $sq[] = mxtr_len( $q, 5000 ); } } $sq = array_slice( $sq, 0, 12 ); if ( count( $sq ) > 1 ) { $e['seq'] = $sq; } else { unset( $e['seq'] ); } }
	if ( isset( $_POST['titel'] ) ) { $setz( 'titel', mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['titel'] ) ) ), 80 ) ); }
	if ( isset( $_POST['zfrei'] ) ) { $zn0 = function_exists( 'mxtr_zeichen_namen' ) ? mxtr_zeichen_namen( $uid ) : array(); $kl0 = array_map( 'mxnn_klein', $zn0 ); $be = array(); foreach ( mxnn_zeichen_teile( $e['zeichen'] ?? '' ) as $zt ) { if ( in_array( mxnn_klein( $zt ), $kl0, true ) ) { $be[] = $zt; } }
		$e['zeichen'] = mb_substr( implode( ' · ', array_merge( mxnn_zeichen_teile( trim( sanitize_text_field( wp_unslash( $_POST['zfrei'] ) ) ) ), $be ) ), 0, 500 ); } // freier Text neu, angetippte Zeichen bleiben
	if ( ! empty( $_POST['tzda'] ) ) { $setz( 'zeichen', mxnn_zeichen_mix( $e['zeichen'] ?? '', array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['tz'] ?? array() ) ), function_exists( 'mxtr_zeichen_namen' ) ? mxtr_zeichen_namen( $uid ) : array() ) ); }
	foreach ( array( 'orte', 'personen' ) as $k ) { if ( isset( $_POST[ $k ] ) ) { $setz( $k, mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) ), 300 ) ); } }
	// Alle Angaben (neue Ansicht): Gefühlsstärke, eigene Worte, Schlaf, Protokoll und Technik, Essenz
	if ( isset( $_POST['intens'] ) ) { $it = (int) $_POST['intens']; if ( $it >= 1 && $it <= 5 ) { $e['int'] = $it; } else { unset( $e['int'] ); } }
	foreach ( array( 'bilder', 'duft', 'ton', 'gefuehl' ) as $k ) { if ( isset( $_POST[ 'e_' . $k ] ) ) { $setz( $k, mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST[ 'e_' . $k ] ) ) ), 300 ) ); } }
	if ( ! empty( $_POST['slda'] ) && function_exists( 'mxtr_schlaf_listen' ) ) { $sin = (array) wp_unslash( $_POST['sl'] ?? array() ); $sge = isset( $_POST['sldc'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['slc'] ?? array() ) ) : null; // slc: im Formular wirklich geänderte Schlafangaben
		foreach ( mxtr_schlaf_listen() as $k => $x ) { $v = sanitize_key( (string) ( $sin[ $k ] ?? '' ) ); if ( ! isset( $x[1][ $v ] ) ) { $v = ''; }
			if ( 'dauer' === $k || 'erholt' === $k ) { if ( null !== $sge ? ! in_array( $k, $sge, true ) : '' === $v ) { continue; } $slp[ $k ] = $v; } // unverändert: der gemeinsame Stand der Nacht gilt weiter
			if ( '' !== $v ) { $e[ 'sl_' . $k ] = $v; } else { unset( $e[ 'sl_' . $k ] ); } } }
	if ( ! empty( $_POST['prda'] ) ) { $pt = mxnn_pr_art( (string) ( $d['art'] ?? $r->art ), (string) ( $d['wann'] ?? $r->wann ) ); $setz( 'pr', '' !== $pt ? mxnn_pr_rein( (array) wp_unslash( $_POST['pr'] ?? array() ), $pt ) : '' ); $tk = substr( sanitize_key( wp_unslash( $_POST['tk'] ?? '' ) ), 0, 28 ); $setz( 'tk', '' !== $pt && '' !== mxnn_tech_name( $tk ) ? $tk : '' ); }
	if ( isset( $_POST['essenz'] ) ) { $es = mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['essenz'] ) ) ), 80 ); if ( $es !== (string) $r->essenz ) { $d['essenz'] = $es; } }
	if ( $e !== $e0 ) { $d['eindruck'] = $e ? wp_json_encode( $e, JSON_UNESCAPED_UNICODE ) : ''; }
	if ( $d ) { $wpdb->update( $t, $d, array( 'id' => $id ) ); mxtr_seq_sync( $uid, $tag ); if ( isset( $d['tag'] ) ) { mxtr_seq_sync( $uid, $d['tag'] ); $tag = $d['tag']; } }
	if ( ! empty( $_POST['teda'] ) ) { if ( function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok() ) { mxtr_alma_set( $uid, $tag, ! empty( $_POST['alma'] ) ); } if ( function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok() ) { mxtr_luna_set( $uid, $tag, ! empty( $_POST['luna'] ) ); } }
	if ( isset( $_POST['fig'] ) ) { $fg = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['fig'] ) ) ), 0, 200 ); if ( '' === $fg || in_array( $fg, mxnn_aspekte( $uid ), true ) ) { mxnn_fig_set( $uid, $id, $fg ); } }
	if ( function_exists( 'mxsz_setzen' ) ) { if ( 'nacht' === (string) ( $d['wann'] ?? $r->wann ) ) { if ( $slp ) { mxsz_setzen( $uid, $tag, $slp ); } if ( isset( $d['tag'] ) ) { mxsz_angleichen( $uid, $tag ); } } } // eine Nacht, ein Wert: Logbuch, Mein Tag und Traum
	elseif ( $tag === $heute && function_exists( 'mxmr_schlaf_sync' ) ) { mxmr_schlaf_sync( $uid, $tag ); }
	return array( '', $id );
}
function mxnn_save_intention( $uid ) {
	if ( ! function_exists( 'mxtr_vtypen' ) || ! function_exists( 'mxtr_vorsatz_abend' ) ) { return 'Die Intention lässt sich gerade nicht eintragen.'; }
	global $wpdb; $tag = mxtr_vorsatz_abend(); $t = mxtr_t( 'vorsatz' );
	$art = sanitize_key( wp_unslash( $_POST['vart'] ?? '' ) ); if ( ! isset( mxtr_vtypen()[ $art ] ) ) { return 'Bitte tippe an, wofür die Intention ist.'; }
	$text = mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['vtext'] ?? '' ) ) ), 400 ); if ( '' === $text ) { return 'Bitte tippe einen Satz an oder schreib deinen eigenen.'; }
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND tag=%s", $uid, $tag ) );
	if ( $id ) { $wpdb->update( $t, array( 'art' => $art, 'text' => $text ), array( 'id' => $id ) ); }
	else { $wpdb->insert( $t, array( 'user_id' => $uid, 'tag' => $tag, 'art' => $art, 'text' => $text, 'datum' => current_time( 'mysql' ) ) ); }
	if ( function_exists( 'mxz_t' ) ) { // zählt wie das bisherige Formular einmal für den Zähler „Intention gesetzt“
		$z = mxz_t(); $da = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $z WHERE user_id=%d AND zaehler='einschlafen' AND tag=%s AND art='a' LIMIT 1", $uid, $tag ) );
		if ( ! $da ) { $wpdb->insert( $z, array( 'user_id' => $uid, 'zaehler' => 'einschlafen', 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
	}
	return '';
}
function mxnn_liste( $uid ) {
	global $wpdb; $t = mxtr_t( 'seq' ); $per = 20; $off = max( 0, (int) ( $_POST['off'] ?? 0 ) );
	$q = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) ) ), 0, 80 ); $kat = sanitize_key( wp_unslash( $_POST['kat'] ?? 'alle' ) ); $art = sanitize_key( wp_unslash( $_POST['art'] ?? '' ) );
	$ast = 'astral' === $art; if ( $ast ) { $art = ''; } // „Astral“ zeigt Astralreisen und Astral-Übungen
	$nurtr = 'traeume' === $kat; if ( $nurtr ) { $kat = 'alle'; } // „Alle Träume“: nachts und mittags, ohne hypnagoge Einträge
	// Mehrfachwahl der Art (nachts, mittags, Klartraum, Präluzid, Astral, Hypnagog): ein Eintrag passt, wenn er zu irgendeiner gewählten Art gehört
	$aw = array_values( array_intersect( array_map( 'sanitize_key', explode( ',', (string) wp_unslash( $_POST['arten'] ?? '' ) ) ), array( 'nacht', 'mittag', 'klar', 'praeluzid', 'astral', 'hypno' ) ) );
	if ( $aw ) { $kat = 'alle'; $art = ''; $ast = false; $nurtr = false; }
	// Intelligente Suche (Finden & Verstehen) für die Liste: Namen, Wortformen, Zeitangaben wie „letzte Woche“; nur Träume
	$ids = null; $idp = array_slice( array_values( array_unique( array_filter( array_map( 'intval', explode( ',', (string) wp_unslash( $_POST['ids'] ?? '' ) ) ) ) ) ), 0, 800 ); // Fundstellen aus der Suche (Finden & Verstehen), links in der Liste gezeigt
	if ( $idp ) { $ids = $idp; $q = ''; }
	if ( null === $ids && '' !== $q && function_exists( 'mxfv_korpus' ) && function_exists( 'mxfv_suche' ) ) {
		try {
			$kor = mxfv_korpus( $uid, array( 'mxfv_q_traeume' ) ); $rs = mxfv_suche( $kor, $q, array( 'heute' => current_time( 'Y-m-d' ), 'b' => 'tr' ) ); $iv = array(); $it = array();
			foreach ( (array) $rs['treffer'] as $tt ) { if ( preg_match( '/sid=(\d+)/', (string) ( $tt['item']['u'] ?? '' ), $mm ) ) { if ( ! empty( $tt['voll'] ) ) { $iv[] = (int) $mm[1]; } else { $it[] = (int) $mm[1]; } } }
			$ids = array_slice( $iv ? $iv : $it, 0, 800 );
		} catch ( \Throwable $e ) { $ids = null; }
	}
	if ( null !== $ids ) { $q = ''; }
	if ( function_exists( 'mxtj_where' ) && function_exists( 'mxtj_params' ) ) { list( $w, $a ) = mxtj_where( $uid, mxtj_params( array( 'q' => wp_slash( $q ), 'kat' => $kat, 'art' => $art ) ), true ); }
	else { $w = 'user_id=%d'; $a = array( (int) $uid ); if ( '' !== $q ) { $w .= ' AND text LIKE %s'; $a[] = '%' . $wpdb->esc_like( $q ) . '%'; } }
	if ( $ast ) { $w .= " AND art IN ('astral','astral_v')"; }
	if ( $aw && function_exists( 'mxtj_katsql' ) ) {
		$bed = array( 'nacht' => '(' . mxtj_katsql() . ")='nacht'", 'mittag' => '(' . mxtj_katsql() . ")='mittag'", 'hypno' => '(' . mxtj_katsql() . ")='hypno'", 'klar' => "art='klar'", 'praeluzid' => "art='praeluzid'", 'astral' => "art IN ('astral','astral_v')" );
		$w .= ' AND (' . implode( ' OR ', array_map( function ( $k ) use ( $bed ) { return $bed[ $k ]; }, $aw ) ) . ')';
	}
	if ( $nurtr && function_exists( 'mxtj_katsql' ) ) { $w .= ' AND (' . mxtj_katsql() . ") IN ('nacht','mittag')"; }
	$mitn = ! empty( $_POST['nichts'] ); // „Nichts erinnert“ ist ein eigener Eintrag pro Nacht (zählt für die Erinnerungsquote), steht aber nur auf Wunsch in der Liste
	$nn = 0; if ( ! $mitn ) { $nn = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $w AND art='nichts'", $a ) ); $w .= " AND art<>'nichts'"; }
	if ( null !== $ids ) { $w .= $ids ? ' AND id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' : ' AND 1=0'; }
	$j = (int) ( $_POST['j'] ?? 0 ); $mo = (int) ( $_POST['m'] ?? 0 ); $wo = sanitize_text_field( wp_unslash( $_POST['wo'] ?? '' ) );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $wo ) ) { $w .= ' AND tag>=%s AND tag<=%s'; $a[] = $wo; $a[] = gmdate( 'Y-m-d', strtotime( $wo . ' +6 days' ) ); }
	else {
		if ( $j >= 2000 && $j <= 2100 ) { $w .= ' AND tag>=%s AND tag<=%s'; $a[] = $j . '-01-01'; $a[] = $j . '-12-31'; }
		if ( $mo >= 1 && $mo <= 12 ) { $w .= ' AND MONTH(tag)=%d'; $a[] = $mo; }
	}
	if ( ! empty( $_POST['nurids'] ) ) { return array( 'ids' => array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE $w ORDER BY tag DESC, id DESC LIMIT %d", array_merge( $a, array( function_exists( 'mxtd_max_ids' ) ? mxtd_max_ids() : 140 ) ) ) ) ), 'total' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $w", $a ) ) ); } // „Alle anwählen“
	$mon = array(); foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT LEFT(tag,7) m, COUNT(*) c FROM $t WHERE $w GROUP BY LEFT(tag,7)", $a ) ) as $x ) { $mon[ (string) $x->m ] = (int) $x->c; } // echte Zahl je Monat, auch wenn noch nicht alles geladen ist
	$total = array_sum( $mon );
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id,tag,uhr,wann,art,klarheit,text,eindruck FROM $t WHERE $w ORDER BY tag DESC, id DESC LIMIT %d OFFSET %d", array_merge( $a, array( $per, $off ) ) ) );
	$jahre = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT YEAR(tag) FROM $t WHERE user_id=%d ORDER BY 1 DESC", $uid ) ) );
	return array( 'rows' => array_map( 'mxnn_zeile', $rows ), 'total' => $total, 'more' => $off + count( $rows ) < $total, 'jahre' => $jahre, 'mon' => $mon, 'nn' => null === $ids ? $nn : 0 );
}
add_action( 'wp_ajax_mxnn', function () {
	check_ajax_referer( 'mxnn', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! mxnn_ok() ) { wp_send_json_error( 'Diese Ansicht ist gerade nicht verfügbar.' ); }
	global $wpdb; $o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $r = array(); $tag = mxnn_tag();
	if ( 'introzu' === $o ) { update_user_meta( $uid, 'mxnn_introzu', empty( $_POST['v'] ) ? 0 : 1 ); wp_send_json_success(); }
	if ( 'liste' === $o ) { wp_send_json_success( mxnn_liste( $uid ) + ( ! empty( $_POST['atl'] ) && empty( $_POST['nurids'] ) ? array( 'atl' => mxnn_atlas( $uid ) ) : array() ) ); }
	if ( 'atlas' === $o ) { wp_send_json_success( array( 'atl' => mxnn_atlas( $uid ) ) ); }
	if ( 'atlasnach' === $o ) { $n = mxnn_atlas_nachtragen( $uid ); wp_send_json_success( array( 'atl' => mxnn_atlas( $uid ), 'nach' => $n ) ); }
	if ( 'weg' === $o ) { wp_send_json_success( array( 'weg' => mxnn_weg( $uid ) ) + ( mxnn_heute2_ok() ? array( 'atl' => mxnn_atlas( $uid ) ) : array() ) ); } // neue Ansicht: der Traumatlas steht in Mein Weg
	if ( 'hyp' === $o ) { $hy = function_exists( 'mxnl_entspannen_html' ) ? (string) mxnl_entspannen_html() : ''; if ( '' === $hy ) { wp_send_json_error( 'Die Hypnose lässt sich gerade nicht laden.' ); } wp_send_json_success( array( 'html' => $hy ) ); }
	if ( 'tget' === $o ) { $t = mxnn_voll( $uid, (int) ( $_POST['id'] ?? 0 ) ); if ( ! $t ) { wp_send_json_error( 'Der Traum wurde nicht gefunden.' ); } wp_send_json_success( array( 't' => $t ) ); }
	if ( 'tsave' === $o ) {
		list( $f, $id ) = mxnn_save_traum( $uid ); if ( '' !== $f ) { wp_send_json_error( $f ); } $r['id'] = (int) $id; if ( $id ) { $r['t'] = mxnn_voll( $uid, $id ); }
	} elseif ( 'tdel' === $o ) {
		$id = (int) ( $_POST['id'] ?? 0 ); $x = $wpdb->get_row( $wpdb->prepare( 'SELECT id, tag FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', $id, $uid ) ); if ( ! $x ) { wp_send_json_error( 'Der Traum wurde nicht gefunden.' ); }
		$wpdb->delete( mxtr_t( 'seq' ), array( 'id' => $id ) ); mxtr_seq_sync( $uid, $x->tag ); mxnn_fig_set( $uid, $id, '' );
		if ( ! (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s', $uid, $x->tag ) ) ) { if ( function_exists( 'mxtr_alma_set' ) ) { mxtr_alma_set( $uid, $x->tag, false ); } if ( function_exists( 'mxtr_luna_weg' ) ) { mxtr_luna_weg( $uid, $x->tag ); } }
	} elseif ( 'int' === $o ) {
		$f = mxnn_save_intention( $uid ); if ( '' !== $f ) { wp_send_json_error( $f ); }
	} elseif ( 'wirk' === $o ) { // Intention von gestern Abend: gewirkt (2), ein wenig (1), nein (0), -1 nimmt die Angabe zurück
		$v = (int) ( $_POST['v'] ?? -1 ); $w = mxnn_wirk( $uid ); if ( $v >= 0 && $v <= 2 ) { $w[ $tag ] = $v; } else { unset( $w[ $tag ] ); } krsort( $w ); update_user_meta( $uid, 'mxnn_w', array_slice( $w, 0, 400, true ) );
	} elseif ( 'tick' === $o ) {
		$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); if ( ! isset( mxnn_plan_kurz()[ $k ] ) || ! function_exists( 'mxnl_ticks_setzen' ) ) { wp_send_json_error(); }
		mxnl_ticks_setzen( array( $k ), empty( $_POST['an'] ) ? array() : array( $k ) );
	} elseif ( 'bett' === $o ) {
		$v = (string) wp_unslash( $_POST['v'] ?? '' ); if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ) { wp_send_json_error(); } update_user_meta( $uid, 'mxnn_bett', $v ); wp_send_json_success( array() );
	} elseif ( 'zneu' === $o ) {
		$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 60 ); if ( '' === $nm || ! function_exists( 'mxtr_zeichen_aendern' ) ) { wp_send_json_error( 'Bitte schreib dein Traumzeichen auf.' ); }
		if ( function_exists( 'mxtr_zeichen_ok' ) && ! mxtr_zeichen_ok( $nm ) ) { wp_send_json_error( 'Ein Traumzeichen ist ein Wort oder eine kurze Wendung, zum Beispiel „Wasser“. Für ganze Sätze nimm die Intention.' ); }
		mxtr_zeichen_aendern( $uid, 'add', $nm, '' ); $r['tz'] = mxtr_zeichen_namen( $uid );
	} elseif ( 'zdel' === $o ) { // Traumzeichen aus der Liste entfernen (nach Name)
		$nm = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ); if ( '' === $nm || ! function_exists( 'mxtr_zeichen_aendern' ) ) { wp_send_json_error(); }
		foreach ( mxtr_zeichen_liste( $uid ) as $zi => $zx ) { if ( mxtr_zeichen_klein( $zx['n'] ) === mxtr_zeichen_klein( $nm ) ) { mxtr_zeichen_aendern( $uid, 'del', '', '', $zi ); break; } }
		$r['tz'] = mxtr_zeichen_namen( $uid );
	} elseif ( 'iw' === $o ) {
		if ( ! function_exists( 'mxmr_iw_plus' ) ) { wp_send_json_error(); } mxmr_iw_plus( $uid );
	} elseif ( in_array( $o, array( 'fokus', 'tech', 'exp', 'wach' ), true ) ) {
		if ( ! mxnn_save_exp( $uid, $o ) ) { wp_send_json_error(); }
	} elseif ( 'heute' === $o ) { // nur den Stand neu laden (nach der Hypnose)
	} else { wp_send_json_error(); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	wp_send_json_success( $r + array( 'h' => mxnn_heute( $uid ) ) );
} );

// ---------------------------------------------------------------------------
// Oberfläche
// ---------------------------------------------------------------------------
// Auswahllisten für „Alle Angaben“ im Traum-Formular (neue Ansicht)
function mxnn_form_cfg( $uid ) {
	$kat = mxtr_kat(); $paare = function ( $a ) { $o = array(); foreach ( (array) $a as $k => $l ) { $o[] = array( (string) $k, (string) $l ); } return $o; };
	$pr = array(); foreach ( mxnn_protokoll() as $k => $l ) { $pr[ $k ] = $paare( $l ); }
	$sl = array(); foreach ( function_exists( 'mxtr_schlaf_listen' ) ? mxtr_schlaf_listen() : array() as $k => $x ) { $sl[] = array( (string) $k, (string) $x[0], $paare( $x[1] ) ); }
	$al = function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok(); $lu = function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok();
	return array( 'pr' => $pr, 'sl' => $sl, 'si' => $paare( $kat['sinne'][1] ?? array() ), 'ess' => function_exists( 'mxtr_essenzen' ) ? array_values( mxtr_essenzen() ) : array(),
		'tei' => array( $al ? (int) mxtr_teilen_std( 'alma' ) : -1, $lu ? (int) mxtr_teilen_std( 'luna' ) : -1 ), 'set' => function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'traeume' ) ) : '' );
}
// Bilder für die vier Fokus-Karten oben (Erinnern, Klartraum, Hypnagog, Astral)
function mxnn_fz_szenen() {
	$sp = function ( $q ) { $o = ''; foreach ( $q as $a ) { $o .= '<path transform="translate(' . $a[0] . ' ' . $a[1] . ') scale(' . $a[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff" opacity="' . ( $a[3] ?? '.85' ) . '"/>'; } return $o; };
	$k = function ( $c1, $c2 ) { return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs><rect width="400" height="240" fill="url(#a)"/>'; };
	$o = array();
	$o['erinnern'] = $k( '#e3e9ff', '#8399f0' ) . '<circle cx="200" cy="120" r="92" fill="#fff" opacity=".2"/><path d="M226 62a64 64 0 1 0 38 112 54 54 0 0 1-38-112z" fill="#fff6d8"/><rect x="150" y="150" width="104" height="52" rx="8" fill="#fff"/><path d="M202 150v52" stroke="#8399f0" stroke-width="3"/><g stroke="#8399f0" stroke-width="4" stroke-linecap="round"><path d="M162 166h28M162 180h22M214 166h28M214 180h20"/></g>' . $sp( array( array( 82, 56, 1.1 ), array( 330, 70, .9 ), array( 340, 190, 1.2, '.8' ), array( 60, 186, .8, '.7' ) ) ) . '</svg>';
	$o['klar'] = $k( '#eee9ff', '#a591ff' ) . '<circle cx="200" cy="120" r="94" fill="#fff" opacity=".18"/><circle cx="200" cy="120" r="64" fill="#fff" opacity=".22"/><path transform="translate(200 120) scale(6.2)" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff"/><path transform="translate(200 120) scale(2.2)" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#7c5cff"/>' . $sp( array( array( 70, 62, 1.1 ), array( 336, 60, 1.3 ), array( 340, 192, .9, '.8' ), array( 62, 188, 1, '.7' ) ) ) . '</svg>';
	$o['hypno'] = $k( '#dcf3f7', '#5fbdd2' ) . '<circle cx="200" cy="120" r="94" fill="#fff" opacity=".18"/><path d="M200 120m0 0a8 8 0 0 1 16 0 20 20 0 0 1-40 0 34 34 0 0 1 68 0 48 48 0 0 1-96 0 62 62 0 0 1 124 0" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round"/>' . $sp( array( array( 66, 56, 1 ), array( 338, 62, 1.2 ), array( 342, 190, .9, '.8' ) ) ) . '</svg>';
	$o['astral'] = $k( '#fce6f0', '#e48bb2' ) . '<circle cx="300" cy="64" r="26" fill="#fff6d8"/><circle cx="312" cy="56" r="22" fill="#f4b6cf"/><ellipse cx="190" cy="132" rx="56" ry="26" fill="#fff"/><path d="M150 124c-30-44-72-46-96-32 36 4 60 22 74 52z" fill="#fff" opacity=".92"/><path d="M214 118c22-46 66-62 98-52-38 8-62 30-74 62z" fill="#fff" opacity=".85"/><circle cx="238" cy="112" r="12" fill="#fff"/><path d="M248 112l22 6-22 6z" fill="#c2417d"/><circle cx="240" cy="110" r="3" fill="#7a2150"/><path d="M60 200q70-34 140-10t140 4" stroke="#fff" stroke-width="5" fill="none" opacity=".6" stroke-linecap="round"/>' . $sp( array( array( 70, 60, 1.1 ), array( 150, 40, .8, '.7' ), array( 346, 150, 1, '.8' ) ) ) . '</svg>';
	return $o;
}
function mxnn_fz_bild_css() {
	$css = '';
	foreach ( mxnn_fz_szenen() as $k => $svg ) { $css .= '.mxnn .mxnn-fp.bg-' . $k . ' .mxnn-pi{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}'; }
	return '<style>' . $css . '</style>';
}
function mxnn_html() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$kat = mxtr_kat(); $paare = function ( $a ) { $o = array(); foreach ( (array) $a as $k => $l ) { $o[] = array( (string) $k, (string) $l ); } return $o; }; $arten = array(); foreach ( mxnn_arten() as $k => $x ) { if ( 'astral_v' === $k && ! mxnn_heute2_ok() ) { continue; } $arten[] = array( $k, $x[0], $x[1] ); }
	$plan = array(); foreach ( mxnn_plan_kurz() as $k => $x ) { $plan[] = array( $k, $x[0], $x[1] ); } $ent = function ( $m ) { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'entspannen', 'modus' => $m ) ); };
	$mehr = array( array( '🔮 Deutung', mxnn_url( array( 'n' => 'deutung' ) ) ), array( '✍️ Traumjournal mit allen Angaben', mxnn_url( array( 'n' => 'traum' ) ) ), array( '📚 Import und Export', mxnn_url( array( 'n' => 'tools', 'alle' => 1 ) ) ) );
	$rb = mxnn_heute2_ok() && function_exists( 'mxnl_rb_html' ) ? mxnl_rb_html( $uid ) : '';
	$deu = function_exists( 'mxtd_ok' ) && mxtd_ok() && function_exists( 'mxtd_panel' ) ? mxtd_panel( $uid ) : '';
	$cfg = array( 'n' => wp_create_nonce( 'mxnn' ), 'u' => admin_url( 'admin-ajax.php' ), 'zp' => admin_url( 'admin-post.php' ), 'zn' => wp_create_nonce( 'mxz_plus' ), 'h' => mxnn_heute( $uid ), 'arten' => $arten,
		'vt' => $paare( function_exists( 'mxtr_vtypen' ) ? mxtr_vtypen() : array() ), 'sae' => mxnn_saetze(), 'zul' => function_exists( 'mxmr_intention_zuletzt' ) ? mxmr_intention_zuletzt( $uid ) : array(),
		'gf' => function_exists( 'mxgf_traum_paare' ) ? mxgf_traum_paare( mxtr_kat_roh()['gefuehl'][1] ?? array() ) : $paare( $kat['gefuehl'][1] ?? array() ), 'bi' => $paare( $kat['bild'][1] ?? array() ), 'tz' => function_exists( 'mxtr_zeichen_namen' ) ? array_values( mxtr_zeichen_namen( $uid ) ) : array(), 'plan' => $plan, 'asp' => mxnn_aspekte( $uid ),
		'atn' => is_array( get_user_meta( $uid, 'mxnn_atlas_nach', true ) ) ? 1 : 0, 'iwz' => function_exists( 'mxmr_iw_ziel' ) ? (int) mxmr_iw_ziel() : 10, 'mehr' => $mehr, 'fv' => function_exists( 'mxfv_kachel_link' ) ? mxnn_url( array( 'nn' => 'traeume', 'finden' => 1 ) ) : '', 'deu' => $deu ? 1 : 0, 'luna' => ! empty( $GLOBALS['mxnn_bei_luna'] ) ? 1 : 0, 'limg' => function_exists( 'mxtd_gesicht' ) ? mxtd_gesicht() : '', 'maxd' => function_exists( 'mxtd_max_ids' ) ? mxtd_max_ids() : 140, 'rb' => $rb ? 1 : 0, 'hyp' => array( $ent( 'abend' ), $ent( 'tag' ) ), 'tab' => sanitize_key( wp_unslash( $_GET['nn'] ?? '' ) ), 'qt' => (int) ( $_GET['qt'] ?? 0 ) ); // qt: Traum aus dem Schnelleintrag gleich zum Ergänzen öffnen (seit 1.528.0)
	if ( mxnn_heute2_ok() ) { $fk = array(); foreach ( mxnn_fokusse() as $k => $x ) { $fk[] = array( $k, $x[0], $x[1], $x[2], $x[3] ); } $cfg += array( 'v2' => 1, 'fk' => $fk, 'te' => mxnn_techniken(), 'tac' => mxnn_tech_links() ) + mxnn_form_cfg( $uid ); }
	return mxnn_css() . mxnn_fz_bild_css() . '<div class="mxnn" id="mxnn" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '">'
		. '<div class="mxnn-tabs" role="tablist"' . ( mxnn_heute2_ok() ? ' hidden' : '' ) . '><button type="button" class="on" data-t="nacht">' . ( mxnn_heute2_ok() ? 'Nachtlabor' : 'Heute Nacht' ) . '</button><button type="button" data-t="traeume">' . ( mxnn_heute2_ok() ? 'Träume &amp; Deutung' : 'Meine Träume' ) . '</button>' . ( mxnn_heute2_ok() ? '' : '<button type="button" data-t="weg">Mein Weg</button>' ) . '</div>'
		. ( mxnn_heute2_ok() ? mxnn_intro_html( $uid ) : '<div class="mxnn-kopf"><h2>🌙 Nachtlabor</h2></div>' )
		. '<div class="mxnn-pane" id="mxnn-pane"></div><p class="mxnn-fuss">🔒 Deine Einträge siehst nur du.</p></div>' . ( '' !== $deu ? '<div id="mxnn-deu" hidden>' . $deu . '</div>' : '' ) . ( '' !== $rb ? '<div id="mxnn-rb" hidden>' . $rb . '</div>' : '' ) . mxnn_js() . ( function_exists( 'mxfv_karte' ) ? mxfv_karte() : '' ) . ( function_exists( 'mxci_ov_assets' ) ? mxci_ov_assets() : '' );
}
// Einstieg ganz oben: Titel und Untertitel mittig, Erklärung zum Zuklappen (offen, bis der Nutzer zuklappt; das wird im Konto gemerkt)
function mxnn_intro_html( $uid ) {
	$zu = (int) get_user_meta( $uid, 'mxnn_introzu', true ) ? 1 : 0;
	$sch = array( array( '1', 'Fokus wählen', 'Erinnern, Klartraum, Hypnagog oder Astral' ), array( '2', 'Traum eintragen', 'Ein Wort genügt, alles Weitere ist freiwillig' ), array( '3', 'Muster erkennen', 'Im Überblick siehst du, was wiederkehrt und wirkt' ) ); $st = '';
	foreach ( $sch as $x ) { $st .= '<div><i>' . $x[0] . '</i><span><b>' . $x[1] . '</b><small>' . $x[2] . '</small></span></div>'; }
	return '<div class="mxnn-intro' . ( $zu ? ' zu' : '' ) . '" id="mxnn-intro"><button type="button" class="mxnn-ik" aria-expanded="' . ( $zu ? 'false' : 'true' ) . '"><span class="mxnn-it"><b>🌙 Nachtlabor</b><small>Halte fest, was du nachts erlebst.</small></span><span class="mxnn-ie"><i>' . ( $zu ? '▼' : '▲' ) . '</i><span>' . ( $zu ? 'Aufklappen' : 'Zuklappen' ) . '</span></span></button>'
		. '<div class="mxnn-ib"' . ( $zu ? ' hidden' : '' ) . '><p class="mxnn-il">Worum geht es hier?</p><p class="mxnn-ip">Hier trägst du deine Träume ein, gleich nach dem Aufwachen und auch vom Mittagsschlaf. So erinnerst du dich mit der Zeit an mehr, ohne etwas deuten zu müssen.</p><p class="mxnn-il">Wozu das Ganze?</p><p class="mxnn-ip">Wer Träume festhält, erkennt Wiederkehrendes, übt das Erkennen im Traum und kommt Klarträumen, Hypnagogie und Astralreisen Schritt für Schritt näher.</p><div class="mxnn-is">' . $st . '</div></div></div>'
		. '<script>(function(){var r=document.getElementById("mxnn-intro"),m=document.getElementById("mxnn");if(!r||!m)return;var k=r.querySelector(".mxnn-ik"),b=r.querySelector(".mxnn-ib"),e=r.querySelector(".mxnn-ie");var zu=!b.hidden?false:true;var dk=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:980px)").matches)};var fest=function(){return dk()&&m.classList.contains("mxnn-gf")};var sync=function(){var z=fest()?false:zu;b.hidden=z;r.classList.toggle("zu",z);k.setAttribute("aria-expanded",z?"false":"true");e.innerHTML=z?"<i>▼</i><span>Aufklappen</span>":"<i>▲</i><span>Zuklappen</span>"};window.mxnnIntroSync=sync;sync();k.onclick=function(){if(fest())return;zu=!zu;sync();try{var c=JSON.parse(m.getAttribute("data-c")),f=new FormData();f.append("action","mxnn");f.append("n",c.n);f.append("o","introzu");f.append("v",zu?1:0);fetch(c.u,{method:"POST",body:f,credentials:"same-origin"})}catch(x){}}})();</script>';
}
// Unterseiten: oben ein Weg zurück
function mxnn_alt_leiste() { return '<p class="mxci-zur" style="margin:0 0 10px"><a href="' . esc_url( mxnn_url() ) . '" style="display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border-radius:999px;border:1.5px solid #cdbfff;background:#fff;color:#4b2fd0;font-weight:700;font-size:14px;text-decoration:none">‹ Nachtlabor</a></p>'; }

// Knöpfe und Links dieser Ansicht (für den Hover-Schutz, modules/110-hover-schutz.php)
function mxnn_klicks() { return array( 'mxnn-deub', 'mxnn-fz', 'mxnn-fp', 'mxnn-pf', 'mxnn-fk', 'mxnn-stn', 'mxnn-hb', 'mxnn-ja', 'mxnn-tq', 'mxnn-auf', 'mxnn-chip', 'mxnn-dran', 'mxnn-fc', 'mxnn-gh', 'mxnn-lk', 'mxnn-mehr', 'mxnn-opt', 'mxnn-plus', 'mxnn-pr', 'mxnn-rot', 'mxnn-sk2', 'mxnn-tk', 'mxnn-tr', 'mxnn-weg', 'mxnn-x' ); }
function mxnn_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$css = <<<'CSS'
.mxnn{max-width:none;margin:0 auto 14px;color:#14112b;font-size:16px;line-height:1.4}.mxnn *,.mxnn-sh *{box-sizing:border-box}.mxnn [hidden],.mxnn-sh [hidden]{display:none!important}
.mxnn button,.mxnn-sh button{font-family:inherit;text-transform:none;letter-spacing:0;line-height:1.2;margin:0;box-shadow:none;-webkit-tap-highlight-color:transparent}
.mxnn-kopf{margin:0 0 10px}
.mxnn .mxnn-intro{margin:0 0 12px;padding:16px;border-radius:20px;background:linear-gradient(135deg,#150b3d,#2a1670 55%,#4b2fd0);box-shadow:0 6px 18px rgba(42,22,112,.18);color:#fff}.mxnn .mxnn-ik{position:relative;display:block;width:100%;margin:0;padding:0 138px 0 138px;border:0;background:transparent;color:#fff!important;text-align:center;cursor:pointer;box-shadow:none}.mxnn-it{display:block}.mxnn-it b{display:block;font-size:24px;font-weight:800;line-height:1.15;color:#fff}.mxnn-it small{display:block;margin-top:3px;font-size:14.5px;color:#d9ccff}.mxnn .mxnn-ik .mxnn-ie{position:absolute;right:0;top:50%;margin-top:-26px;display:flex;align-items:center;justify-content:center;gap:8px;min-width:52px;height:52px;padding:0 16px;box-sizing:border-box;border-radius:26px;background:#fff;color:#4b2fd0!important;font-size:15px;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,.35)}.mxnn-ie i{font-style:normal;font-size:24px;line-height:1}.mxnn-ie span{white-space:nowrap}.mxnn-ib{margin-top:12px}.mxnn-ma{position:relative;min-width:0;grid-column:1/-1}.mxnn .mxnn-ma .mxnn-mab,.mxnn .mxnn-ma .mxnn-mab:hover,.mxnn .mxnn-ma .mxnn-mab:focus,.mxnn .mxnn-ma .mxnn-mab:active{width:100%;min-height:48px;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer;background:#fff!important;color:#14112b!important;border:1.5px solid #cdbfff!important;box-shadow:none!important}.mxnn-map{position:absolute;z-index:30;left:0;right:0;top:calc(100% + 4px);padding:8px;border-radius:14px;background:#fff;border:1.5px solid #cdbfff;box-shadow:0 10px 28px rgba(30,20,80,.22)}.mxnn-map[hidden]{display:none}.mxnn-maq{display:flex;gap:6px;margin-bottom:6px}.mxnn-maq .mxnn-chip{flex:1;min-height:38px;white-space:nowrap}.mxnn-mal span{white-space:nowrap}.mxnn-mal{display:flex;align-items:center;gap:10px;padding:9px 6px;border-radius:10px;font-size:15px;color:#14112b;cursor:pointer}.mxnn-mal:hover{background:#f3efff}.mxnn-mal input{width:20px;height:20px;accent-color:#4b2fd0;flex:none}.mxnn-ab{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 10px}.mxnn-ab .mxnn-abi{flex:1 1 100%;font-size:13.5px;font-weight:700;color:#3b2a8f}.mxnn-ab .mxnn-chip,.mxnn-ab .mxnn-pr{min-height:40px}.mxnn-ab .mxnn-pr:disabled{opacity:.45}.mxnn .mxnn-tr.sm{grid-template-columns:26px 40px minmax(0,1fr) auto;gap:8px;padding:8px 10px}.mxnn-tr .mxnn-ck{font-size:22px;line-height:1;color:#4b2fd0;text-align:center}.mxnn .mxnn-tr.chk{border:2px solid #4b2fd0;background:#f1edff}.mxnn-ab .mxnn-chip,.mxnn-ab .mxnn-pr{flex:1 1 auto;white-space:nowrap}.mxnn a.mxnn-fvl{display:flex;align-items:center;justify-content:center;min-height:46px;margin:10px 0 0;padding:8px 14px;border-radius:14px;border:2px solid #9c6b4a;background:#fbf4ee;color:#7a4a2c!important;font-weight:800;font-size:14.5px;line-height:1.3;text-align:center;text-decoration:none}.mxnn-ib[hidden]{display:none}.mxnn-il{margin:10px 0 4px;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#f3c46a}.mxnn-ip{margin:0 0 6px;font-size:15px;line-height:1.5;color:#f1ecff}.mxnn-is{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:12px}.mxnn-is>div{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;background:rgba(255,255,255,.12)}.mxnn-is i{flex:none;display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#f3c46a;color:#2a1670;font-style:normal;font-weight:800}.mxnn-is b{display:block;font-size:14px;color:#fff}.mxnn-is small{display:block;font-size:12.5px;color:#dcd2ff}
@media(max-width:560px){.mxnn .mxnn-ik{padding:0}.mxnn-it b{font-size:20px;padding:0 54px}.mxnn-it small{font-size:13px}.mxnn .mxnn-ik .mxnn-ie{top:-4px;right:-6px;margin-top:0;width:38px;min-width:38px;height:38px;padding:0}.mxnn-ie span{display:none}.mxnn-ie i{font-size:17px}.mxnn-is{grid-template-columns:minmax(0,1fr)}}
.mxnn .mxnn-rc2{grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;gap:10px;margin:2px 0 14px!important;padding:12px;border:3px solid #e8590c;border-radius:20px;background:#fff7f0}.mxnn .mxnn-rc2>.mxnn-zn{min-height:68px;padding:8px}.mxnn .mxnn-rc2>.mxnn-zn b{font-size:16px}.mxnn .mxnn-rc2>.mxnn-zn small{font-size:12px}@media(max-width:480px){.mxnn .mxnn-rc2>.mxnn-zn b{font-size:14.5px}.mxnn .mxnn-rc2>.mxnn-zn small{font-size:11px}}.mxnn .mxnn-kopf h2{margin:0;padding:0;font-size:24px;font-weight:800;color:#14112b;text-transform:none;letter-spacing:0}
.mxnn-ov{position:fixed;inset:0;z-index:2147482000;background:rgba(10,7,30,.72);display:flex;align-items:center;justify-content:center;padding:16px}.mxnn-ovc{position:relative;width:100%;max-width:980px;max-height:92vh;overflow:auto;background:#f6f4ff;border-radius:22px;padding:46px 14px 14px}.mxnn .mxnn-ovx{position:sticky;top:6px;display:block;margin:-38px 0 10px auto;z-index:6;width:36px;height:36px;border-radius:50%;border:1px solid #cdbfff;background:#fff;color:#2a1670;font-size:16px;cursor:pointer}.mxnn-ovt{margin:0 0 10px;font-size:20px;font-weight:800;color:#14112b}.mxnn-wt .mxnn-ausw{grid-column:1/-1;flex-direction:row!important;align-items:center!important;gap:12px;min-height:64px!important}.mxnn-wt .mxnn-ausw span{display:flex;flex-direction:column;align-items:flex-start;text-align:left}.mxnn-sh2{margin:20px 0 10px;padding:9px 16px;border-radius:12px;background:var(--f,#7c4dff);font-size:18px;font-weight:800;color:#fff}.mxnn-sh3{margin-top:18px}.mxnn-rh{margin:18px 0 14px;border:3px solid var(--f);border-radius:20px;overflow:hidden;background:#fff}.mxnn-rh .mxnn-sh2{margin:0!important;border-radius:0;padding:11px 16px}.mxnn-rh .mxnn-wt{margin:0!important;padding:14px}.mxnn-rh .mxnn-info{margin:12px 14px}.mxnn-rh .mxnn-pf{background:color-mix(in srgb,var(--f) 6%,#fff)!important;border-color:color-mix(in srgb,var(--f) 40%,#fff)!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf.mxnn-dg{background:linear-gradient(135deg,#fff7d8,#f6dc8c)!important;border:2px solid #d9a21b!important;box-shadow:0 0 0 3px rgba(233,185,52,.22),0 0 16px rgba(233,185,52,.55)!important;animation:mxnnglow 2.8s ease-in-out infinite}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf.mxnn-dg b,.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf.mxnn-dg small{color:#6b4d05!important}@keyframes mxnnglow{0%,100%{box-shadow:0 0 0 3px rgba(233,185,52,.18),0 0 10px rgba(233,185,52,.4)}50%{box-shadow:0 0 0 4px rgba(233,185,52,.35),0 0 22px rgba(233,185,52,.75)}}@media(prefers-reduced-motion:reduce){.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf.mxnn-dg{animation:none}}
@media(min-width:900px){.mxnn .mxnn-rh .mxnn-wt5.mxnn-w4{grid-template-columns:repeat(4,minmax(0,1fr))!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-w4>.mxnn-pf:last-child{grid-column:auto!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-w7>.mxnn-pf.mxnn-br2{grid-column:span 2!important}}
@media(min-width:561px) and (max-width:899px){.mxnn .mxnn-rh .mxnn-wt5.mxnn-w8>.mxnn-pf:last-child{grid-column:auto!important}}
.mxnn-wt5 .mxnn-pf{min-height:84px}.mxnn-wt5 .mxnn-pf:last-child{grid-column:1/-1}@media(min-width:900px){.mxnn-wt5{grid-template-columns:repeat(5,minmax(0,1fr))}.mxnn-wt5 .mxnn-pf:last-child{grid-column:auto}}.mxnn-ov1{display:block!important}.mxnn-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:4px;margin:0 0 14px;padding:4px;border-radius:16px;background:#ece8fb}
.mxnn .mxnn-tabs button{min-height:46px;padding:2px 4px;line-height:1.15;border:0;border-radius:12px;background:transparent;color:#4a3c8f;font-size:15px;font-weight:800;cursor:pointer}.mxnn .mxnn-tabs button.on{background:#2a1670;color:#f3d27a}
.mxnn-karte{margin:0 0 12px;padding:14px;border-radius:18px;background:#fff;border:1px solid #e3ddf7}.mxnn-lade{padding:30px 0;text-align:center;color:#6a6585}
.mxnn-kt{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxnn-kt small{font-size:12.5px;font-weight:700;color:#4b2fd0;white-space:nowrap}
.mxnn-nk{margin:0 0 12px;padding:16px;border-radius:18px;background:linear-gradient(135deg,#150b3d,#2a1670 55%,#4b2fd0);color:#fff}
.mxnn-nk small{display:block;font-size:12.5px;font-weight:700;color:#f3d27a}.mxnn-nk b{display:block;margin:2px 0 12px;font-size:21px;font-weight:800;line-height:1.25;color:#fff}
.mxnn-pills{display:flex;flex-wrap:wrap;gap:6px}.mxnn-pill{display:inline-flex;align-items:center;min-height:28px;padding:0 10px;border-radius:99px;background:rgba(255,255,255,.14);font-size:12.5px;font-weight:800;color:#e6dcff;white-space:nowrap}.mxnn-pill.ok{background:#e0b040;color:#241457}
.mxnn-sek{margin:0 0 10px;border-radius:18px;background:#fff;border:1px solid #e3ddf7;overflow:hidden}.mxnn-sek.auf{border-color:#cdbfff}
.mxnn .mxnn-sk2{display:grid;grid-template-columns:42px minmax(0,1fr) 18px;align-items:center;gap:10px;width:100%;min-height:62px;padding:8px 14px;border:0;border-radius:0;background:transparent;color:#14112b;text-align:left;cursor:pointer}
.mxnn-sk2 i{display:flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;background:#f3efff;font-style:normal;font-size:21px}.mxnn-sk2 b{display:block;font-size:16.5px;font-weight:800}
.mxnn-sk2 small{display:block;font-size:12.5px;font-weight:700;color:#6a6585}.mxnn-sk2 small.ok{color:#17692f}.mxnn-sk2 em{font-style:normal;font-size:13px;color:#7c4dff}
.mxnn-sb2{padding:0 14px 14px}.mxnn-bl{margin:12px 0 0;padding:12px;border-radius:14px;background:#f6f4fd}.mxnn-sb2>.mxnn-bl:first-child,.mxnn-sb2>.mxnn-nach:first-child{margin-top:2px}
.mxnn-frage{margin:0 0 10px;font-size:15px;font-weight:800;color:#14112b}.mxnn-frage small{display:block;margin-top:2px;font-size:13px;font-weight:600;color:#6a6585}
.mxnn-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxnn .mxnn-chip,.mxnn-sh .mxnn-chip{min-height:42px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}
.mxnn .mxnn-chip.on,.mxnn-sh .mxnn-chip.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxnn .mxnn-mehr,.mxnn-sh .mxnn-mehr{border-style:dashed;color:#6a6585}.mxnn-chip small{margin-left:6px;font-size:12px;font-weight:800;color:#7c4dff}.mxnn-chip.on small{color:#f3d27a}
.mxnn-ez{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;margin:10px 0 0}
.mxnn .mxnn-in,.mxnn-sh .mxnn-in,.mxnn .mxnn-ta,.mxnn-sh .mxnn-ta{display:block;width:100%;max-width:none;margin:0;padding:12px;border:2px solid #cdbfff;border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:16px;line-height:1.4;box-shadow:none}
.mxnn .mxnn-in,.mxnn-sh .mxnn-in{min-height:46px;padding:0 12px}.mxnn .mxnn-ta,.mxnn-sh .mxnn-ta{min-height:104px;resize:vertical}.mxnn .mxnn-in:focus,.mxnn-sh .mxnn-in:focus,.mxnn .mxnn-ta:focus,.mxnn-sh .mxnn-ta:focus{outline:0;border-color:#7c4dff}
.mxnn .mxnn-pr,.mxnn-sh .mxnn-pr{min-height:48px;padding:0 16px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:15.5px;font-weight:800;cursor:pointer}.mxnn .mxnn-pr:disabled,.mxnn-sh .mxnn-pr:disabled{opacity:.6}
.mxnn .mxnn-gh,.mxnn-sh .mxnn-gh{min-height:48px;padding:0 14px;border-radius:999px;border:2px solid #cdbfff;background:#fff;color:#4b2fd0!important;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center;text-align:center}
.mxnn-kn2{display:grid;grid-template-columns:1fr 1.5fr;gap:10px;margin:10px 0 0}
.mxnn-nach{margin:12px 0 0;padding:14px;border-radius:16px;background:#e8f7ec;border:1.5px solid #7fcf98}.mxnn-nach .ok{margin:0 0 8px;font-size:14.5px;font-weight:800;color:#17692f}
.mxnn-wz{grid-template-columns:repeat(2,minmax(0,1fr))!important}.mxnn-wz .mxnn-wx:last-child{grid-column:1/-1}.mxnn-wx .mxnn-lb3{margin:0 0 4px;text-align:left}.mxnn-wx{min-width:0;border:0!important;background:none!important;padding:0!important;box-shadow:none!important;margin:0!important}.mxnn-dd{width:100%;min-width:0}.mxnn-dm .mxnn-ch{margin-top:8px}.mxnn-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxnn-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.mxnn .mxnn-opt,.mxnn-sh .mxnn-opt{min-height:48px;padding:6px 8px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:14.5px;font-weight:700;cursor:pointer}.mxnn .mxnn-opt.on,.mxnn-sh .mxnn-opt.on{background:#7c4dff;border-color:#7c4dff;color:#fff}
.mxnn-f5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;justify-items:center}.mxnn button.mxnn-fc,.mxnn-sh button.mxnn-fc{width:100%;max-width:56px;aspect-ratio:1/1;padding:0;border-radius:50%;border:2px solid #cdbfff;background:#fff;color:#4b2fd0;font-size:20px;font-weight:800;cursor:pointer}.mxnn button.mxnn-fc.on,.mxnn-sh button.mxnn-fc.on{border-color:#7c4dff;background:#7c4dff;color:#fff}
.mxnn-f5l{display:flex;justify-content:space-between;margin:5px 2px 0;font-size:11.5px;color:#6a6585}
.mxnn-liste{display:grid;gap:8px;margin:12px 0 0}.mxnn-sb2>.mxnn-liste:first-child{margin-top:2px}
.mxnn .mxnn-tr{display:grid;grid-template-columns:40px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:60px;padding:8px 12px;border-radius:16px;border:1px solid #e3ddf7;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxnn-tr i{display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:#f3efff;font-style:normal;font-size:20px}.mxnn-tr.klar i{background:#fbf0d2}
.mxnn-tr small{display:block;font-size:12px;font-weight:700;color:#6a6585}.mxnn-tr b{display:block;font-size:14.5px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxnn-tr b.ti{font-weight:800}
.mxnn-pl{display:inline-flex;align-items:center;min-height:26px;padding:0 9px;border-radius:99px;font-size:11.5px;font-weight:800;white-space:nowrap;background:#ece5ff;color:#4b2fd0}.mxnn-pl.gold{background:#fbf0d2;color:#7a5600}
.mxnn-vi{margin:12px 0 0;padding:14px;border-radius:16px;background:linear-gradient(135deg,#241457,#3a22a0);color:#fff}.mxnn-vi small{display:block;font-size:12.5px;font-weight:700;color:#f3d27a}.mxnn-vi b{display:block;margin:3px 0 0;font-size:16.5px;font-weight:800;line-height:1.3;color:#fff}
.mxnn-vi .mxnn-frage{margin:12px 0 8px;color:#fff}.mxnn-vi .mxnn-opt{border-color:rgba(255,255,255,.35);background:rgba(255,255,255,.1);color:#fff}.mxnn-vi .mxnn-opt.on{background:#e0b040;border-color:#e0b040;color:#241457}
.mxnn-vi .mxnn-gh{margin-top:10px;border-color:rgba(255,255,255,.35);background:rgba(255,255,255,.1);color:#fff!important}
.mxnn .mxnn-plus{display:grid;grid-template-columns:52px minmax(0,1fr);align-items:center;gap:12px;width:100%;min-height:68px;padding:8px 14px;border-radius:16px;border:2px solid #cdbfff;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxnn-plus i{display:flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-style:normal;font-size:19px;font-weight:800}.mxnn-plus b{display:block;font-size:15.5px;font-weight:800}.mxnn-plus small{display:block;font-size:12.5px;font-weight:700;color:#6a6585}
.mxnn-plus.voll i{background:#1a9a4a}
.mxnn-zt b{display:block;font-size:18px;font-weight:800;color:#4b2fd0}.mxnn-zt small{display:block;font-size:13px;color:#6a6585}.mxnn-lb2{margin:0 0 6px;font-size:12.5px;font-weight:800;color:#6a6585}
.mxnn-g33{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxnn-wz{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:10px 0 0}
.mxnn-wz div{padding:10px 4px;border-radius:14px;background:#fff;border:1px solid #e3ddf7;text-align:center}.mxnn-wz b{display:block;font-size:19px;font-weight:800;color:#4b2fd0}.mxnn-wz small{display:block;font-size:12px;font-weight:700;color:#6a6585}
.mxnn-t5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}.mxnn .mxnn-tq{display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0;padding:0;border:0;background:transparent;color:#14112b;cursor:pointer}
.mxnn-tk i{display:flex;align-items:center;justify-content:center;width:50px;height:50px;border-radius:50%;border:2px solid #cdbfff;background:#fff;font-style:normal;font-size:21px}.mxnn-tk.on i{border-color:#1a9a4a;background:#e3f6ea}
.mxnn-tk span{font-size:11.5px;font-weight:700;line-height:1.2;text-align:center}.mxnn-tk.on span{color:#17692f}
.mxnn .mxnn-dran{display:grid;grid-template-columns:42px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:62px;margin:0 0 12px;padding:8px 14px;border-radius:18px;border:1px solid #e3ddf7;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxnn-dran i{display:flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;background:#2a1670;color:#f3d27a;font-style:normal;font-size:17px;font-weight:800}.mxnn-dran small{display:block;font-size:12.5px;font-weight:700;color:#6a6585}.mxnn-dran b{display:block;font-size:15.5px;font-weight:800}
.mxnn-such{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;margin:0 0 10px}.mxnn-fl{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}.mxnn-fl .mxnn-chip{min-height:38px;padding:0 12px;font-size:13.5px}
.mxnn .mxnn-auf{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;min-height:30px;padding:0;border:0;background:transparent;color:#14112b;font-size:15px;font-weight:800;text-align:left;cursor:pointer}.mxnn-auf span{font-size:12.5px;font-weight:700;color:#4b2fd0}
.mxnn-lb{margin:14px 0 8px;font-size:13.5px;font-weight:800;color:#6a6585}
.mxnn-ls{display:grid;grid-template-columns:36px minmax(0,1fr) auto;align-items:center;gap:10px;padding:9px 0;border-top:1px solid #eeeaf9}.mxnn-ls:first-of-type{border-top:0}
.mxnn-ls i{display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;background:#eceaf5;color:#6a6585;font-style:normal;font-size:15px;font-weight:800}.mxnn-ls.ok i{background:#1a9a4a;color:#fff}.mxnn-ls.dran i{background:#2a1670;color:#f3d27a}
.mxnn-ls b{display:block;font-size:15px;font-weight:800}.mxnn-ls small{display:block;font-size:12.5px;color:#6a6585}.mxnn-ls.zu b{color:#8a86a3}.mxnn-ls em{font-style:normal;font-size:12.5px;font-weight:800;color:#4b2fd0;white-space:nowrap}
.mxnn-fb{display:block;height:7px;margin:5px 0 0;border-radius:99px;background:#eceaf5;overflow:hidden}.mxnn-fb u{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#7c4dff,#e0b040);text-decoration:none}
.mxnn-band{display:grid;grid-template-columns:repeat(14,minmax(0,1fr));gap:5px}.mxnn-band i{display:block;aspect-ratio:1/1;border-radius:6px;background:#eceaf5}.mxnn-band i.e{background:#7c4dff}.mxnn-band i.k{background:#e0b040}.mxnn-band i.n{background:#b9b4cc}.mxnn-band i.cn{background:#7c4dff}.mxnn-band i.cm{background:linear-gradient(90deg,#b9b4cc 50%,#f08a24 50%)}.mxnn-band i.cnm{background:linear-gradient(90deg,#7c4dff 50%,#f08a24 50%)}.mxnn-band i.c0{background:#b9b4cc}.mxnn-band i.kk{box-shadow:inset 0 0 0 3px #e0b040}.mxnn-band i.h{box-shadow:0 0 0 2px #2a1670}.mxnn-band i.kk.h{box-shadow:inset 0 0 0 3px #e0b040,0 0 0 2px #2a1670}
.mxnn-leg{display:flex;flex-wrap:wrap;gap:4px 12px;margin:10px 0 0;font-size:12.5px;font-weight:700;color:#3b3660}.mxnn-leg span{display:inline-flex;align-items:center;gap:5px}.mxnn-leg i{display:block;width:11px;height:11px;border-radius:3px}
.mxnn-zk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxnn-zk div{padding:10px 6px;border-radius:14px;background:#f6f4fd;text-align:center}.mxnn-zk b{display:block;font-size:22px;font-weight:800;color:#4b2fd0;line-height:1.1}.mxnn-zk small{display:block;margin-top:2px;font-size:12px;font-weight:700;color:#6a6585}
.mxnn-ir{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;margin:0 0 10px;font-size:14.5px;font-weight:700}.mxnn-ir b{font-weight:800}.mxnn-ir small{display:block;font-size:12px;font-weight:600;color:#6a6585}.mxnn-ir em{font-style:normal;font-size:12.5px;font-weight:800;color:#4b2fd0}.mxnn-ir .mxnn-fb{grid-column:1/-1;margin:0}
.mxnn-info{margin:0 0 6px;font-size:14.5px;color:#3b3660}
.mxnn .mxnn-kh{margin:2px 0 0;font-size:13px;color:#6a6585;text-align:center}
.mxnn-wege{display:grid;gap:8px}.mxnn .mxnn-weg{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:0 14px;border-radius:14px;border:1px solid #e3ddf7;background:#fff;color:#14112b!important;font-size:15px;font-weight:800;text-decoration:none!important}.mxnn-weg span{color:#7c4dff}
.mxnn-fuss{margin:14px 0 4px;text-align:center;font-size:13px;color:#6a6585}.mxnn-fuss a{color:#4b2fd0;font-weight:700}
html.mxnn-lock,html.mxnn-lock body{overflow:hidden!important}
.mxnn-sh{position:fixed;inset:0;z-index:2147483003;display:flex;align-items:flex-end;justify-content:center;background:rgba(15,11,43,.62);font-size:16px;line-height:1.4;color:#14112b}
.mxnn-sc{position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:92%;background:#f5f3fb;border-radius:22px 22px 0 0}
@media(min-width:700px){.mxnn-sh{align-items:center}.mxnn-sc{border-radius:22px;max-height:88vh;box-shadow:0 18px 60px rgba(0,0,0,.45)}}
.mxnn-sk{display:grid;grid-template-columns:minmax(0,1fr) 44px;align-items:center;gap:8px;padding:14px 14px 8px 18px}.mxnn-sk b{display:block;font-size:19px;font-weight:800;line-height:1.25}.mxnn-sk small{display:block;margin-top:2px;font-size:13.5px;color:#6a6585}
.mxnn-sh .mxnn-x{width:44px;height:44px;padding:0;border-radius:50%;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:18px;font-weight:700;cursor:pointer}
.mxnn-sb{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:4px 18px 14px}.mxnn-sb .mxnn-lb:first-child{margin-top:4px}
.mxnn-sf{display:grid;grid-template-columns:1fr 1.5fr;gap:10px;padding:10px 16px calc(env(safe-area-inset-bottom,0px) + 14px);border-top:1px solid #e0d9f7}.mxnn-sf.ein{grid-template-columns:1fr}
.mxnn .mxnn-rot,.mxnn-sh .mxnn-rot{min-height:48px;padding:0 12px;border-radius:999px;border:2px solid #f1c3cf;background:#fff;color:#b4234a;font-size:15px;font-weight:800;cursor:pointer}
.mxnn-je{margin:8px 0 0;font-size:14px;font-weight:700;color:#b4234a}
.mxnn-tx{margin:4px 0 10px;padding:14px;border-radius:16px;background:#fff;border:1px solid #e3ddf7;font-size:16px;line-height:1.55;white-space:pre-wrap;overflow-wrap:break-word}
.mxnn-pz{margin:0 0 6px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #e3ddf7;font-size:14.5px}.mxnn-pz small{display:block;font-size:12px;font-weight:700;color:#6a6585}
.mxnn-lk{display:block;margin:12px 0 0;text-align:center;font-size:13.5px;font-weight:700;color:#4b2fd0}
.mxnn-ts{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 14px);z-index:2147483004;transform:translate(-50%,-8px);width:max-content;max-width:90%;padding:9px 16px;border-radius:99px;background:#17692f;color:#fff;font-size:14.5px;font-weight:800;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s}
.mxnn-ts.on{opacity:1;transform:translate(-50%,0)}.mxnn-ts.bad{background:#b4234a;border-radius:16px}
.mxnn-zw{display:block}.mxnn-zw>*{margin:0 0 12px}.mxnn-md{display:block}.mxnn-cols{display:block}.mxnn .mxnn-tr.sel{border-color:#7c4dff;background:#f3efff}
.mxnn-sel{min-height:40px;padding:0 10px;border-radius:12px;border:1.5px solid #cdbfff;background:#fff;color:#14112b;font-size:14px;font-weight:700;max-width:100%}.mxnn-dz{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}
.mxnn-ib{padding:4px 2px 8px}.mxnn-if{display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;padding:10px 0 0;border-top:1px solid #e0d9f7;margin-top:10px}
@media(min-width:900px){.mxnn-zw{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px}.mxnn-zw>*{margin:0;align-self:start;grid-column:2}.mxnn-zw>[data-k=abend]{grid-column:1;grid-row:1/span 3;align-self:stretch}.mxnn-md{display:grid;grid-template-columns:minmax(320px,2fr) minmax(0,3fr);gap:16px;align-items:start}.mxnn-dt{position:sticky;top:70px}.mxnn-cols{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;column-count:auto}.mxnn-cols>*{margin:0!important}.mxnn-cols>.mxnn-w1{grid-column:1;grid-row:1}.mxnn-cols>.mxnn-w2{grid-column:2;grid-row:1}.mxnn-cols>.mxnn-w3{grid-column:2;grid-row:2}.mxnn-cols>.mxnn-w4{grid-column:1;grid-row:2}}
.mxnn-karte,.mxnn-sek{border:2px solid var(--c,#e3ddf7)}.mxnn .mxnn-kt{padding:6px 10px;border-left:6px solid var(--c,#cdbfff);border-radius:0 10px 10px 0;background:#f6f4fd;background:color-mix(in srgb,var(--c,#cdbfff) 14%,#fff)}
@media(min-width:900px){.mxnn-md{align-items:stretch!important}.mxnn-md>.mxnn-karte:first-child{height:0;min-height:100%;max-height:none;overflow-y:auto}.mxnn-md>.mxnn-dt,.mxnn-md>.mxnn-karte:last-child{min-height:520px}}
.mxnn .mxnn-pane.mxnn-one{column-count:1!important}
.mxnn-h2{display:block}.mxnn-h2>*{margin:0 0 12px}.mxnn-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.mxnn .mxnn-fk{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-width:0;min-height:66px;padding:6px 2px;border-radius:14px;border:2px solid #cdbfff;background:#fff;color:#14112b;font-size:13px;font-weight:800;cursor:pointer}
.mxnn-fk i{font-style:normal;font-size:20px;line-height:1}.mxnn .mxnn-fk.on{background:var(--f,#7c4dff);border-color:var(--f,#7c4dff);color:#fff}
.mxnn .mxnn-stn{position:relative;display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0;padding:3px 0 18px;border:0;border-radius:0;background:transparent;color:#3b3660;font-size:13px;font-weight:700;cursor:pointer}
.mxnn-stn i{display:flex;align-items:center;justify-content:center;width:50px;height:50px;border-radius:50%;border:2px solid #cdbfff;background:#fff;font-style:normal;font-size:21px}
.mxnn-stn.ok i{border-color:#1a9a4a;background:#e3f6ea;color:#17692f;font-weight:800}.mxnn-stn.on i{box-shadow:0 0 0 4px var(--s,#2a1670)}.mxnn .mxnn-stn.on{color:#14112b;font-weight:800}
.mxnn-stn em{position:absolute;bottom:0;left:50%;transform:translateX(-50%);padding:0 8px;border-radius:99px;background:#e0b040;color:#241457;font-style:normal;font-size:11px;font-weight:800;line-height:15px}
.mxnn-jd{border-width:3px}.mxnn-jb{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}.mxnn-jb>*{margin:0!important;min-width:0}
.mxnn-bx{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;align-content:start;padding:12px;border-radius:14px;background:#f6f4fd}.mxnn-bx>*{margin:0!important;min-width:0}.mxnn-bx>.mxnn-bl{padding:0;background:transparent}.mxnn-bx .mxnn-liste{margin:0}.mxnn-bt{margin:0;font-size:15px;font-weight:800;color:#14112b}
.mxnn .mxnn-hb{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-width:0;min-height:56px;padding:6px 8px;border-radius:14px;border:2px solid #0e8aa8;background:#fff;color:#0b5f73;cursor:pointer}.mxnn-hb b{display:block;font-size:15px;font-weight:800;white-space:nowrap}.mxnn-hb small{display:block;font-size:12px;font-weight:700;color:#3b3660}
.mxnn-exn{display:block;font-size:18px;font-weight:800;line-height:1.25;color:#14112b}.mxnn-exs{display:block;margin:2px 0 0;font-size:12.5px;font-weight:700;color:#6a6585}.mxnn-ex .mxnn-fb{margin:8px 0 10px;background:#ddd6f5}.mxnn-ex .mxnn-ja{margin-top:10px}
.mxnn .mxnn-ja{display:block;width:100%;min-height:48px;margin:10px 0 0;padding:0 14px;border-radius:999px;border:2px solid #1a9a4a;background:#fff;color:#17692f;font-size:15px;font-weight:800;cursor:pointer}.mxnn .mxnn-ja.on{background:#1a9a4a;color:#fff}
.mxnn-wk{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:10px}.mxnn-wk b{display:block;font-size:15px;font-weight:800}.mxnn-wk small{display:block;font-size:13px;font-weight:700;color:#4b2fd0}
.mxnn-sh .mxnn-tq{display:grid;grid-template-columns:36px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:60px;padding:8px 12px;border-radius:16px;border:2px solid #e3ddf7;background:#fff;color:#14112b;text-align:left;cursor:pointer}
.mxnn-sh .mxnn-tq.sel{border-color:#7c4dff;background:#f3efff}.mxnn-tq i{display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;background:#f3efff;font-style:normal;font-size:17px}
.mxnn-tq b{display:block;font-size:15px;font-weight:800}.mxnn-tq small{display:block;font-size:12.5px;line-height:1.3;color:#6a6585}.mxnn-tq em{font-style:normal;font-size:20px;color:#7c4dff}
.mxnn-sh .mxk-card{margin:0;padding:4px 0 8px;border:0;border-radius:0;background:transparent}
.mxnn-dz3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}.mxnn-dz3 .mxnn-sel{width:100%;min-width:0}.mxnn-dz4{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}.mxnn .mxnn-dz .mxnn-sel{width:100%;min-width:0;padding:0 6px;font-size:13px;text-overflow:ellipsis;white-space:nowrap;overflow:hidden}.mxnn .mxnn-dz:not(.mxnn-dz4){display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}.mxnn-dz4 .mxnn-sel{width:100%;min-width:0}@media(min-width:900px){.mxnn-dz4{grid-template-columns:repeat(4,minmax(0,1fr))}}
.mxnn-wt{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px}
.mxnn .mxnn-pf{display:flex;flex-direction:column;align-items:flex-start;gap:2px;min-width:0;min-height:104px;padding:12px;border-radius:16px;border:2px solid var(--f,#cdbfff);background:#fff;background:color-mix(in srgb,var(--f,#cdbfff) 9%,#fff);color:#14112b;text-align:left;cursor:pointer}
.mxnn-pf i{font-style:normal;font-size:22px;line-height:1}.mxnn-pf b{display:block;font-size:16px;font-weight:800}.mxnn-pf small{display:block;font-size:12.5px;font-weight:700;color:#3b3660}.mxnn-pf .mxnn-fb{width:100%;margin-top:auto;background:#fff}.mxnn-pf .mxnn-fb u{background:var(--f,#7c4dff)}
.mxnn .mxnn-pf.on{background:var(--f,#7c4dff);color:#fff}.mxnn-pf.on small{color:#fff}.mxnn-pf.on .mxnn-fb{background:rgba(255,255,255,.3)}.mxnn-pf.on .mxnn-fb u{background:#fff}
.mxnn-wg{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}.mxnn-wg>*{margin:0!important;min-width:0}.mxnn-leg2{margin:8px 0 0;font-size:12.5px;line-height:1.4;color:#6a6585}
.mxnn-band i{position:relative}.mxnn-band i.ka{box-shadow:inset 0 0 0 3px #c2417d}.mxnn-band i.kk.ka{box-shadow:inset 0 0 0 3px #e0b040,inset 0 0 0 6px #c2417d}.mxnn-band i.ka.h{box-shadow:inset 0 0 0 3px #c2417d,0 0 0 2px #2a1670}
.mxnn-band i.hy::after{content:"";position:absolute;right:-3px;top:-3px;width:9px;height:9px;border-radius:50%;background:#0e8aa8;border:2px solid #fff}
@media(min-width:900px){.mxnn-wt{grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:16px}.mxnn-wg{grid-template-columns:minmax(0,1fr) minmax(0,1fr);grid-template-rows:auto 1fr auto;gap:16px;align-items:start}.mxnn-p1{grid-column:1;grid-row:1/span 2;align-self:stretch}.mxnn-p2{grid-column:2;grid-row:1}.mxnn-p3{grid-column:2;grid-row:2;align-self:stretch}.mxnn-p4{grid-column:1;grid-row:3;align-self:stretch}.mxnn-p5{grid-column:2;grid-row:3;align-self:stretch}.mxnn-p6{grid-column:1/-1;grid-row:4}.mxnn-wg .mxnn-atg{grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px 18px}.mxnn-dt.mxnn-dd{position:static}}
.mxnn-ft{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.mxnn-sh .mxnn-fz{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-width:0;min-height:86px;padding:6px 3px;border-radius:14px;border:2px solid var(--f,#cdbfff);background:#fff;color:#14112b;text-align:center;cursor:pointer}
.mxnn-fz i{font-style:normal;font-size:20px;line-height:1}.mxnn-fz b{display:block;font-size:12.5px;font-weight:800;line-height:1.15}.mxnn-fz small{display:block;font-size:11px;font-weight:700;color:#6a6585}.mxnn-fz.ok small{color:#17692f}
.mxnn-sh .mxnn-fz.on{background:var(--f,#7c4dff);color:#fff}.mxnn-fz.on small,.mxnn-fz.on.ok small{color:#fff}
.mxnn-fs{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;padding:10px;border-radius:18px;border:2px solid var(--c,#cdbfff);background:#f6f4fd;background:color-mix(in srgb,var(--c,#cdbfff) 9%,#fff)}
.mxnn-fc{min-width:0;padding:12px;border-radius:14px;background:#fff;border:1px solid #e3ddf7}.mxnn-fc>*{margin-top:0;margin-bottom:0}.mxnn-fc>*+*{margin-top:10px}.mxnn-fc>.mxnn-lb3+*{margin-top:6px}.mxnn-fc>.mxnn-f5l{margin-top:5px}.mxnn-fc .mxnn-prb{margin-top:10px}
.mxnn-ft{position:sticky;top:0;z-index:2;margin:0 -6px 8px;padding:6px 6px 8px;background:#f5f3fb}.mxnn-breit .mxnn-sb{padding-top:0}
.mxnn-cg{display:grid;gap:6px}.mxnn-sh .mxnn-cg .mxnn-chip{width:100%;min-width:0;min-height:40px;padding:2px 6px;font-size:13.5px;line-height:1.15;white-space:normal}
.mxnn .mxnn-deub{display:grid;grid-template-columns:42px minmax(0,1fr) auto;align-items:center;gap:10px;width:100%;min-height:60px;margin:0 0 12px;padding:8px 14px;border-radius:16px;border:2px solid #7c3aed;background:#f6f0ff;color:#14112b;text-align:left;cursor:pointer}.mxnn-deub i{display:flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;background:#7c3aed;font-style:normal;font-size:20px}.mxnn-deub b{display:block;font-size:16px;font-weight:800}.mxnn-deub small{display:block;font-size:12.5px;font-weight:700;color:#4a3c8f}.mxnn-deub em{font-style:normal;font-size:20px;color:#7c3aed}.mxnn .mxnn-soon em{font-size:12px;font-weight:800;background:#ece8fb;padding:3px 10px;border-radius:999px;color:#4a3c8f}
.mxnn-dt #mxtd,.mxnn-sh #mxtd{margin:0!important}.mxnn-atg .mxnn-ch{display:flex;flex-wrap:wrap;gap:6px}.mxnn-atg .mxnn-chip{width:auto!important;flex:0 0 auto!important;min-height:36px!important;padding:4px 12px!important;font-size:13px!important}.mxnn-vz{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 0;font-size:13.5px;font-weight:700}.mxnn-vz .mxnn-gh{width:auto!important;min-height:34px!important;padding:2px 12px!important;font-size:13px!important;flex:0 0 auto}.mxnn-atg{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}.mxnn-atg .mxnn-lb3{margin:0 0 6px}.mxnn-wwk{display:grid;grid-template-columns:minmax(0,1fr);gap:14px}.mxnn-wwk>.mxnn-karte{grid-column:auto!important;grid-row:auto!important;margin:0!important}.mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd{display:flex!important;flex-direction:row!important;align-items:center!important;gap:8px!important;width:100%!important;min-width:0;min-height:84px!important;margin:0!important;padding:8px 7px!important;border-radius:16px!important;background:color-mix(in srgb,var(--f,#2fb37a) 6%,#fff)!important;border:2px solid color-mix(in srgb,var(--f,#2fb37a) 40%,#fff)!important;overflow:hidden}.mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd .kz,.mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd .ch{display:none!important}.mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd .tx small{white-space:normal}@media(max-width:560px){.mxnn .mxnn-rh .mxnn-wt5.mxnn-n5>.mxnn-pf:last-child{grid-column:1/-1!important}}
.mxnn-atk{min-width:0;padding:10px 12px 12px;border-radius:14px;border:2px solid var(--c);background:color-mix(in srgb,var(--c) 6%,#fff)}.mxnn-atkh{margin:0 0 8px!important;padding:6px 10px;border-left:4px solid var(--c);border-radius:8px;background:color-mix(in srgb,var(--c) 16%,#fff);font-size:13.5px;font-weight:800;color:#14112b}.mxnn-wg .mxnn-atg,.mxnn-atg{grid-template-columns:minmax(0,1fr);gap:12px;align-items:start}@media(min-width:700px){.mxnn-wg .mxnn-atg,.mxnn-atg{grid-template-columns:repeat(3,minmax(0,1fr))}}.mxnn-atk .mxnn-chip{background:#fff}.mxnn-vor{gap:0!important;padding:10px 12px!important;border:2px solid #b8368c33}.mxnn-vor .mxnn-vz{padding:3px 0!important;min-height:0;border-bottom:1px solid #0000000f}.mxnn-vor .mxnn-vz:last-child{border-bottom:0}.mxnn-vor .mxnn-lb3{margin:0 0 4px!important}

.mxnn-fw>*+*{margin-top:8px}.mxnn-sqw>*+*{margin-top:8px}.mxnn-sqw .mxnn-ta{min-height:150px}
@media(min-width:900px){.mxnn-breit .mxnn-sc{max-width:1040px;width:94%;max-height:92vh}.mxnn-fs{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px;padding:12px;align-items:start}.mxnn-t1{grid-column:1/-1;grid-row:1}.mxnn-t2{grid-column:1/-1;grid-row:2}.mxnn-t2 .mxnn-sqw .mxnn-ta{min-height:200px}.mxnn-wz{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxnn-wz .mxnn-wx:last-child{grid-column:auto}.mxnn-fs.mxnn-fs-schlaf{grid-template-columns:minmax(0,1fr);align-items:stretch}.mxnn-fs-schlaf>.mxnn-fc{grid-column:1/-1}.mxnn-fs-schlaf .mxnn-g2{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxnn-fs-schlaf .mxnn-lb3{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxnn-sh .mxnn-fz{flex-direction:row;flex-wrap:wrap;column-gap:8px;min-height:60px}.mxnn-fz b{font-size:15px}.mxnn-fz small{flex-basis:100%;font-size:12px}}
.mxnn-prb{background:#fff;border:2px solid var(--c,#cdbfff)}.mxnn-prb .mxnn-frage{color:var(--c,#14112b)}.mxnn-lb3{margin:10px 0 6px;font-size:12.5px;font-weight:700;color:#6a6585}.mxnn-sh .mxnn-g2 .mxnn-in{min-width:0}
.mxnn-fhin{margin:0 2px 10px;font-size:13px;color:#4b4668}.mxnn-fsatz{margin:10px 2px 12px;font-size:13px;line-height:1.45;color:#4b4668}.mxnn-zw2{display:grid;grid-template-columns:minmax(0,1fr);gap:10px}.mxnn-zw2>*{margin:0!important}.mxnn-ar{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;align-content:start}.mxnn-ar>*{margin:0!important}.mxnn-tzc{display:flex;flex-wrap:wrap;gap:6px}.mxnn-tzc span{display:inline-flex;align-items:center;min-height:28px;padding:0 10px;border-radius:99px;background:#fbf3dc;border:1px solid #e9d28f;font-size:13px;font-weight:700;color:#5b4410}.mxnn-ai .mxnn-vi{margin:0}.mxnn-fo{border-width:3px;padding-top:0;overflow:hidden}.mxnn-foh{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 -14px 12px;padding:10px 16px;background:var(--c,#7c5cff);color:#fff}.mxnn-foh b{font-size:18px;font-weight:800}.mxnn-foh span{font-size:14px;font-weight:800;white-space:nowrap}.mxnn-fo .mxnn-fk{min-height:78px;font-size:14px}.mxnn-fo .mxnn-fk i{font-size:26px}.mxnn-hn>.mxnn-karte{margin:0 0 12px}.mxnn-hn>.mxnn-sh2{margin:18px 0 10px}.mxnn .mxnn-zn{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;width:100%;min-height:56px;margin:0}.mxnn-zn b{font-size:16px;font-weight:800}.mxnn-zn small{font-size:12.5px;font-weight:700;opacity:.9}.mxnn-rc2{display:grid;grid-template-columns:minmax(0,1fr);gap:10px}.mxnn-zl{background:#fff!important;color:#c2410c!important;border:2px solid #e8590c!important;box-shadow:none!important;min-height:48px!important}.mxnn-zl small{opacity:.8;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxnn-k3{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin:0}.mxnn-k3 .mxnn-pf{flex-direction:row;align-items:center;gap:12px;min-height:72px;padding:10px 12px}.mxnn-k3 .mxnn-pf>i{flex:0 0 44px;display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:50%;background:#fff;font-size:22px}.mxnn-k3 .mxnn-pf>span{flex:1;min-width:0}.mxnn-k3 .mxnn-pf small{font-weight:600;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}.mxnn-k3 .mxnn-pf .mxnn-fb{display:block;margin-top:6px}.mxnn-k3 .mxnn-pf>em{font-style:normal;font-size:22px;font-weight:800;color:var(--f,#7c4dff)}.mxnn-ovs{max-width:560px}@media(min-width:900px){.mxnn-k3{grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.mxnn-k3 .mxnn-pf{min-height:92px;padding:14px 16px}}.mxnn-rc>.mxnn-sh2{margin:16px 0 10px}.mxnn-fo>.mxnn-k3{margin-top:12px}.mxnn-fo .mxnn-fk{overflow:hidden;padding-left:2px;padding-right:2px}.mxnn-fo .mxnn-fk span{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxnn .mxnn-hn .mxnn-zn{background:linear-gradient(135deg,#f5a524,#e8590c);color:#fff;box-shadow:0 4px 14px rgba(232,89,12,.28)}@media(max-width:340px){.mxnn-fo .mxnn-g4{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:440px){.mxnn-fo .mxnn-g4{gap:5px}.mxnn-fo .mxnn-fk span{font-size:clamp(9.5px,2.75vw,12px);letter-spacing:-.3px}}@media(max-width:400px){.mxnn-fo .mxnn-fk span{font-size:12px;letter-spacing:-.2px}.mxnn-fo .mxnn-fk i{font-size:22px}}.mxnn-fwahl{margin:12px 0 4px;padding:12px 12px 4px;border-radius:18px;border:2px solid var(--c,#cdbfff);background:color-mix(in srgb,var(--c,#7c5cff) 8%,#fff)}.mxnn-fwahl .mxnn-fhin{margin:0 2px 10px;font-weight:700;color:var(--c,#4b4668)}.mxnn-fwahl .mxnn-fsatz{margin:10px 2px 8px}.mxnn-fdiv{display:flex;align-items:center;gap:10px;margin:14px 2px 0;font-size:12.5px;font-weight:800;color:#6a6585;text-transform:uppercase;letter-spacing:.4px}.mxnn-fdiv:before,.mxnn-fdiv:after{content:"";flex:1;height:2px;background:#e3dcf7;border-radius:2px}.mxnn-fo .mxnn-fsub{color:var(--g,#4b4668)!important;border-left:5px solid var(--g,#cdbfff);padding-left:9px;font-size:13.5px!important;text-transform:none!important;letter-spacing:0!important}@media(min-width:900px){.mxnn-fo{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));column-gap:16px;align-content:start}.mxnn-fo>*{grid-column:1/-1}.mxnn-fo>.mxnn-foh{margin-left:-14px;margin-right:-14px}.mxnn-fo .mxnn-s1{grid-column:1;grid-row:4}.mxnn-fo .mxnn-s2{grid-column:2;grid-row:4}.mxnn-fo .mxnn-s3{grid-column:3;grid-row:4}.mxnn-fo .mxnn-c1{grid-column:1;grid-row:5}.mxnn-fo .mxnn-c2{grid-column:2;grid-row:5}.mxnn-fo .mxnn-c3{grid-column:3;grid-row:5}.mxnn-fo .mxnn-k3{grid-template-columns:minmax(0,1fr)!important;grid-auto-rows:1fr;align-self:stretch;flex:none}.mxnn-fo>.mxnn-k3 .mxnn-pf{min-height:78px}}
@media(min-width:900px){.mxnn-hn{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;align-items:stretch}.mxnn-hn>.mxnn-fo{display:flex;flex-direction:column}.mxnn-fo>.mxnn-k3{flex:1}.mxnn-fo>.mxnn-k3 .mxnn-pf{min-height:0}.mxnn-hn>.mxnn-fo{margin:0;grid-area:auto;grid-column:1;grid-row:2}.mxnn-hn>.mxnn-rc{grid-column:1;grid-row:1;margin:0!important}.mxnn-rc .mxnn-k3{grid-template-columns:minmax(0,1fr);gap:10px}.mxnn-rc .mxnn-k3 .mxnn-pf{min-height:72px;padding:10px 14px}}@media(min-width:900px){.mxnn-hn>.mxnn-rc{display:flex;flex-direction:column}.mxnn-hn>.mxnn-rc>.mxnn-zn{flex:0 0 auto;flex-direction:row;flex-wrap:wrap;gap:6px 16px;min-height:72px;border-radius:22px;font-size:20px}.mxnn-hn>.mxnn-rc>.mxnn-zn b{font-size:20px}.mxnn-hn>.mxnn-rc>.mxnn-zn small{font-size:14px}.mxnn-rc2{display:grid!important;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:12px}.mxnn-hn>.mxnn-rc2>.mxnn-zn{flex-direction:column;flex-wrap:nowrap;gap:2px}.mxnn-hn>.mxnn-rc2>.mxnn-zl{background:#fff!important;color:#c2410c!important;border:2.5px solid #e8590c!important;box-shadow:none!important}.mxnn-hn>.mxnn-rc2>.mxnn-zl b{font-size:17px}.mxnn-wt5{grid-template-columns:repeat(5,minmax(0,1fr))!important}.mxnn-wt5 .mxnn-pf:last-child{grid-column:auto}}.mxnn-fo .mxnn-fsub{margin:16px 0 8px;font-size:12.5px;font-weight:800;letter-spacing:.4px;text-transform:uppercase;color:var(--c,#7c5cff)}@media(min-width:900px){.mxnn-k2{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxnn .mxnn-deub{background:linear-gradient(135deg,#f5a524,#e8590c);border-color:transparent;color:#fff;box-shadow:0 4px 14px rgba(232,89,12,.28)}.mxnn .mxnn-deub i{background:rgba(255,255,255,.25)}.mxnn .mxnn-deub small,.mxnn .mxnn-deub em{color:#fff}.mxnn .mxnn-deub.mxnn-soon{opacity:.85}.mxnn-tbk .mxnn-such{margin-top:2px}.mxnn-tbk .mxnn-dz{margin-bottom:14px}.mxnn-tbl{border-top:2px solid rgba(124,92,255,.18);padding-top:12px}.mxnn-ig{display:grid;grid-template-columns:minmax(0,1fr);gap:10px}.mxnn-ig>*{min-width:0;margin:0!important}.mxnn-jb .mxnn-ls.ok small{display:none}.mxnn-jb .mxnn-ls.ok{padding-top:6px;padding-bottom:6px}.mxnn-jb .mxnn-ls:last-child{margin-bottom:0}
@media(min-width:900px){.mxnn-h2{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-template-areas:"f f f" "z z z" "i i h" "j j j";gap:16px;align-items:stretch}.mxnn-h2>*{margin:0}.mxnn-zb{grid-area:z}.mxnn-af{grid-area:f}.mxnn-ak{grid-area:k}.mxnn-ah{grid-area:h}.mxnn-ai{grid-area:i}.mxnn-ar{grid-area:h;gap:16px}.mxnn-ig{grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;align-items:start}.mxnn-ar .mxnn-ah{grid-area:auto}.mxnn-aj{grid-area:j}.mxnn-jb{grid-template-columns:repeat(auto-fit,minmax(300px,1fr));align-items:stretch}.mxnn-hb{min-height:66px}}
.mxnn .mxnn-fo4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px}.mxnn .mxnn-fp{position:relative;display:flex;width:100%;flex-direction:column;align-items:stretch;justify-content:flex-start;min-width:0;margin:0;padding:0;border:3px solid var(--f,#7c4dff);border-radius:18px;background:#fff;background:color-mix(in srgb,var(--f,#7c4dff) 8%,#fff);color:#14112b;text-align:left;cursor:pointer;overflow:visible}.mxnn .mxnn-fp .mxnn-pi{display:block;flex:1;min-height:92px;margin:0 0 8px;border-radius:15px 15px 0 0;background-color:var(--f);background-size:cover;background-position:center}.mxnn .mxnn-fp b{display:block;padding:0 10px;font-size:14.5px;font-weight:800;color:#14112b}.mxnn .mxnn-fp small{display:block;padding:2px 10px 10px;font-size:12px;font-weight:700;color:#4a4270}.mxnn .mxnn-fp.on{box-shadow:0 0 0 3px var(--f)}.mxnn .mxnn-fp .mxnn-fpk{position:absolute;top:8px;right:8px;display:flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--f);color:#fff;font-style:normal;font-size:14px;font-weight:800;box-shadow:0 2px 6px rgba(0,0,0,.25)}
.mxnn .mxnn-fp{background:linear-gradient(to right,color-mix(in srgb,var(--f,#7c4dff) 32%,#fff) var(--p,0%),color-mix(in srgb,var(--f,#7c4dff) 8%,#fff) var(--p,0%))}.mxnn .mxnn-fp small.mxnn-fph{padding-bottom:0;color:#14112b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxnn .mxnn-pf.mxnn-pfp{background:linear-gradient(to right,color-mix(in srgb,var(--f) 30%,#fff) var(--p,0%),color-mix(in srgb,var(--f) 6%,#fff) var(--p,0%))!important}
.mxnn .mxnn-fhz{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:10px;margin:0 12px 12px;padding:10px 12px;border-radius:14px;background:#fff;border:2px solid #3b5bdb}.mxnn .mxnn-fhz span{display:block;min-width:0}@media(max-width:600px){.mxnn .mxnn-fhz{grid-template-columns:minmax(0,1fr)}.mxnn .mxnn-fhz .mxnn-fhb{width:100%!important;max-width:none;justify-self:stretch}}.mxnn .mxnn-fhz small{display:block;font-size:12px;font-weight:700;color:#4a4270}.mxnn .mxnn-fhz b{display:block;font-size:15px;font-weight:800;color:#14112b;overflow-wrap:anywhere}
.mxnn .mxnn-fhb,.mxnn .mxnn-fhb:hover,.mxnn .mxnn-fhb:focus{display:block;width:auto!important;max-width:100%;min-width:0;white-space:normal;overflow-wrap:anywhere;line-height:1.2;justify-self:end;min-height:42px;margin:0;padding:0 16px;border:0;border-radius:999px;background:#3b5bdb;color:#fff;font:inherit;font-size:14.5px;font-weight:800;box-shadow:none;text-transform:none;letter-spacing:0;cursor:pointer}
.mxnn .mxnn-fwahl{margin:0;padding:0;border:0;background:transparent}.mxnn .mxnn-fo .mxnn-fsatz{margin:0 0 12px}
.mxnn .mxnn-pr.mxnn-zn:not(.mxnn-zl){background:#e8590c;box-shadow:none}
@media(min-width:980px){.mxnn.mxnn-gf{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:14px;align-items:stretch}.mxnn.mxnn-gf>.mxnn-intro{margin:0}.mxnn.mxnn-gf>.mxnn-fo4{margin:0;gap:14px;grid-auto-rows:1fr}.mxnn.mxnn-gf>:not(.mxnn-intro):not(.mxnn-rs){grid-column:1/-1}.mxnn .mxnn-fp .mxnn-pi{min-height:100px}.mxnn.mxnn-gf .mxnn-ik .mxnn-ie{display:none!important}.mxnn.mxnn-gf .mxnn-ik{cursor:default;padding:0}.mxnn.mxnn-gf .mxnn-is{grid-template-columns:minmax(0,1fr)}.mxnn.mxnn-gf .mxnn-ik .mxnn-it b{padding:0}.mxnn:not(.mxnn-gf) .mxnn-ik{cursor:pointer}.mxnn:not(.mxnn-gf) .mxnn-ik .mxnn-it b{padding:0 120px}}
@media(max-width:560px){.mxnn .mxnn-ik{padding:0 52px 0 0!important;text-align:left!important}.mxnn .mxnn-it,.mxnn .mxnn-it b,.mxnn .mxnn-it small{display:block;text-align:left!important;white-space:nowrap;overflow:hidden}.mxnn .mxnn-it b{font-size:clamp(17px,5.2vw,22px)!important;padding:0!important}.mxnn .mxnn-it small{font-size:min(13px,2.8vw)!important}}
.mxnn .mxnn-tabs{background:#ecebf3!important;margin:0 0 12px!important}.mxnn .mxnn-tabs button.on{background:#fff!important;color:#14112b!important;box-shadow:0 1px 5px rgba(20,17,43,.14)!important}
.mxnn .mxnn-rs{display:flex;flex-direction:column;gap:12px;min-width:0}.mxnn .mxnn-rs>.mxnn-fo4{margin:0;flex:1}.mxnn .mxnn-tw{border:3px solid #e8590c;border-radius:20px;background:#fff7f0;overflow:hidden}.mxnn .mxnn-twh{display:block;text-align:left;box-sizing:border-box;padding:11px 16px;font-size:16px;font-weight:800;color:#fff;background:#e8590c}.mxnn .mxnn-tw>.mxnn-rc2,.mxnn .mxnn-tw>.mxnn-rc{margin:0!important;border:0!important;border-radius:0!important;background:transparent!important;padding:12px}
.mxnn-wt5.mxnn-w6 .mxnn-pf:last-child{grid-column:auto}@media(min-width:900px){.mxnn-wt5.mxnn-w6{grid-template-columns:repeat(3,minmax(0,1fr))!important}}.mxnn .mxnn-rs{margin-bottom:12px}.mxnn .mxnn-intro .mxnn-ir{margin-top:14px}.mxnn .mxnn-intro .mxnn-ir .mxnn-zn{min-height:44px!important;padding:8px 12px!important;border-radius:14px!important}.mxnn .mxnn-intro .mxnn-ir .mxnn-zn b{font-size:15.5px!important;font-weight:800}.mxnn .mxnn-intro .mxnn-ir .mxnn-rc,.mxnn .mxnn-intro .mxnn-ir .mxnn-rc2{margin:0!important;padding:0!important;border:0!important;background:transparent!important;border-radius:0}.mxnn .mxnn-intro .mxnn-ir .mxnn-rc2{gap:10px}.mxnn .mxnn-intro .mxnn-ir .mxnn-zn:not(.mxnn-zl) small{color:#fff;opacity:.95}
@media(min-width:980px){.mxnn.mxnn-gf>.mxnn-rs{margin-bottom:0}}
@media(min-width:980px){.mxnn.mxnn-gf>.mxnn-rs{grid-column:2;margin:0}.mxnn.mxnn-gf>.mxnn-rs>.mxnn-fo4{grid-auto-rows:1fr}}
.mxnn .mxnn-rs>.mxnn-fw{flex:1;display:flex;flex-direction:column;border:3px solid #3b5bdb;border-radius:20px;background:#f1f4ff;overflow:hidden}.mxnn .mxnn-fwh{padding:11px 16px;font-size:16px;font-weight:800;color:#fff;background:#3b5bdb}.mxnn .mxnn-fw>.mxnn-fo4{margin:0!important;padding:12px;flex:1}
.mxnn .mxnn-tabs{background:transparent!important;padding:0!important;gap:10px!important;margin:0 0 16px!important;box-shadow:none!important;border:0!important}.mxnn .mxnn-tabs button{min-height:58px!important;padding:14px 10px!important;font-size:17px!important;font-weight:800!important;border-radius:16px!important;background:#fff!important;color:#2a1a6e!important;border:3px solid #cfc9ee!important;box-shadow:0 2px 8px rgba(40,25,110,.1)!important}.mxnn .mxnn-tabs button.on{background:#1b1250!important;color:#f7c86a!important;border-color:#1b1250!important;box-shadow:0 4px 14px rgba(27,18,80,.35)!important}
@media(min-width:980px){.mxnn.mxnn-gf>.mxnn-rs>.mxnn-fw>.mxnn-fo4{grid-auto-rows:1fr}}
/* 1.899.7: oben zwei große Knöpfe, darunter Fokus-Wahl 2x2 und 3 schmale cremefarbene Übungs-Kacheln */
.mxnn .mxnn-rs>.mxnn-rc.mxnn-rcx{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:12px!important;margin:0!important;padding:0!important;border:0!important;background:transparent!important;flex:none}
html body .mxnn .mxnn-rcx .mxnn-zn.mxnn-zn.mxnn-zn{margin:0!important;background:linear-gradient(180deg,#f9f0da,#efe0b8)!important;border:1px solid #c9a24a!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;box-shadow:0 4px 14px rgba(0,0,0,.35)!important}
html body .mxnn .mxnn-rcx .mxnn-zn b,html body .mxnn .mxnn-rcx .mxnn-zn small{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxnn .mxnn-rcx .mxnn-zn{box-sizing:border-box!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;gap:3px!important;width:100%!important;height:78px!important;min-height:78px!important;max-height:78px!important;margin:0!important;padding:8px 12px!important;border-radius:18px!important;align-self:stretch!important;transform:none!important;box-shadow:0 4px 14px rgba(0,0,0,.35)!important}
.mxnn .mxnn-rcx .mxnn-zn b{font-size:19px!important;font-weight:800!important;line-height:1.15!important}
.mxnn .mxnn-rcx .mxnn-zl small{color:#4a3610!important;-webkit-text-fill-color:#4a3610!important}
.mxnn .mxnn-rcx .mxnn-zn small{display:block!important;font-size:11px!important;font-weight:700!important;line-height:1.2!important;white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.mxnn .mxnn-rs>.mxnn-fw>.mxnn-fo4{grid-template-columns:repeat(2,minmax(0,1fr))!important;grid-auto-rows:1fr!important;gap:10px!important;flex:1 1 auto!important;padding:12px 12px 8px!important}
.mxnn .mxnn-rs .mxnn-fp .mxnn-pi{flex:1 1 auto!important;min-height:52px!important;margin:0 0 6px!important}
.mxnn .mxnn-rs .mxnn-fp small.mxnn-fph{display:none!important}
.mxnn .mxnn-fw>.mxnn-k3.mxnn-ob{grid-template-columns:repeat(var(--n,3),minmax(0,1fr))!important;grid-auto-rows:auto!important;gap:8px!important;flex:none!important;margin:0!important;padding:0 12px 12px!important}
html body .mxnn .mxnn-ob .mxnn-pf.mxnn-pf{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;text-align:left!important;gap:8px!important;min-height:0!important;padding:7px 9px!important;border:1px solid #c9a24a!important;border-radius:14px!important;background:linear-gradient(180deg,#f9f0da,#efe0b8)!important;box-shadow:none!important}
html body .mxnn .mxnn-ob .mxnn-pf.mxnn-pfp.mxnn-pfp{background:linear-gradient(to right,rgba(201,138,11,.30) var(--p,0%),transparent var(--p,0%)),linear-gradient(180deg,#f9f0da,#efe0b8)!important}
html body .mxnn .mxnn-ob .mxnn-pf>i{display:flex!important;align-items:center;justify-content:center;flex:0 0 auto;width:32px!important;height:32px!important;margin:0!important;border-radius:50%!important;background:#fff!important;font-size:17px!important;box-shadow:0 1px 3px rgba(90,60,0,.2)!important}
.mxnn .mxnn-ob .mxnn-pf>em{display:none!important}
.mxnn .mxnn-ob .mxnn-pf>span{display:flex;flex-direction:column;align-items:flex-start;gap:2px;flex:1;min-width:0}
html body .mxnn .mxnn-ob .mxnn-pf b{font-size:13px!important;font-weight:800!important;line-height:1.15;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;text-align:left!important}
html body .mxnn .mxnn-ob .mxnn-pf small{font-size:11px!important;line-height:1.25!important;font-weight:600!important;color:#4a3610!important;-webkit-text-fill-color:#4a3610!important;text-align:left!important;-webkit-line-clamp:2!important}
html body .mxnn .mxnn-ob .mxnn-pf .mxnn-fb{display:block!important;width:100%!important;height:4px;margin-top:3px!important;border-radius:3px;background:rgba(120,84,10,.22)!important;overflow:hidden}
html body .mxnn .mxnn-ob .mxnn-pf .mxnn-fb u{display:block;height:100%;background:#b07a14!important}
@media(max-width:560px){.mxnn .mxnn-rs>.mxnn-rc.mxnn-rcx{gap:8px!important}.mxnn .mxnn-rcx .mxnn-zn b{font-size:15px!important}.mxnn .mxnn-rcx .mxnn-zn small{font-size:10px!important}html body .mxnn .mxnn-ob .mxnn-pf.mxnn-pf{flex-direction:column!important;align-items:center!important;text-align:center!important;gap:4px!important}.mxnn .mxnn-ob .mxnn-pf>span{align-items:center}html body .mxnn .mxnn-ob .mxnn-pf b,html body .mxnn .mxnn-ob .mxnn-pf small{text-align:center!important;font-size:10.5px!important}@media(max-width:699px){.mxnn .mxnn-fw>.mxnn-k3.mxnn-ob{grid-template-columns:repeat(2,minmax(0,1fr))!important}html body .mxnn .mxnn-ob .mxnn-pf b{font-size:13.5px!important;overflow-wrap:anywhere}html body .mxnn .mxnn-ob .mxnn-pf small{font-size:11.5px!important;-webkit-line-clamp:3!important;overflow-wrap:anywhere}}}
@media(min-width:900px){.mxnn .mxnn-fo.mxnn-fo1 .mxnn-c2{grid-column:1/-1!important;grid-row:auto!important;grid-template-columns:repeat(3,minmax(0,1fr))!important}}
@media(max-width:480px){.mxnn .mxnn-tabs button{font-size:14.5px!important;padding:14px 4px!important;white-space:nowrap}}
.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf{display:grid!important;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;align-items:center;align-content:center;column-gap:12px;row-gap:2px;min-height:74px!important;padding:10px 14px!important;text-align:left!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf i{grid-row:1/3;grid-column:1;display:flex;align-items:center;justify-content:center;width:auto!important;height:auto!important;position:static!important;border:0!important;background:transparent!important;box-shadow:none!important;font-style:normal;font-size:34px!important;line-height:1;margin:0!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf b{grid-column:2;grid-row:1;align-self:end;font-size:15px!important;padding:0!important;text-align:left!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf small{grid-column:2;grid-row:2;align-self:start;font-size:12.5px!important;padding:0!important;text-align:left!important}
@media(min-width:561px){.mxnn .mxnn-rh .mxnn-wt5.mxnn-n6,.mxnn .mxnn-rh .mxnn-wt5.mxnn-n5{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n6>.mxnn-pf,.mxnn .mxnn-rh .mxnn-wt5.mxnn-n5>.mxnn-pf{grid-column:auto!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n5>.mxnn-pf.mxnn-br2{grid-column:span 2!important}}
@media(max-width:560px){.mxnn .mxnn-rh .mxnn-wt5,.mxnn .mxnn-rh .mxnn-wt5.mxnn-w4,.mxnn .mxnn-rh .mxnn-wt5.mxnn-w6{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf,.mxnn .mxnn-rh .mxnn-wt5.mxnn-w7>.mxnn-pf.mxnn-br2{grid-column:auto!important;min-height:66px!important;padding:8px 7px!important;grid-template-columns:22px minmax(0,1fr);column-gap:5px}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf:last-child:nth-child(odd),.mxnn .mxnn-rh .mxnn-wt5.mxnn-w4>.mxnn-pf:last-child:nth-child(odd),.mxnn .mxnn-rh .mxnn-wt5.mxnn-w8>.mxnn-pf:last-child:nth-child(odd){grid-column:1/-1!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf i{grid-row:1/3;font-size:20px!important;width:24px!important}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf b{grid-row:1;align-self:end;font-size:12px!important;letter-spacing:-.3px;line-height:1.15;overflow-wrap:break-word}.mxnn .mxnn-rh .mxnn-wt5>.mxnn-pf small{grid-row:2;font-size:11.5px!important;line-height:1.2}}
.mxnn .mxnn-tabs[hidden]{display:none!important}.mxnn .mxnn-trtile{display:flex!important;align-items:center;gap:14px;width:100%;margin:12px 0 0;padding:20px 22px;border:1.5px solid rgba(214,196,255,.9)!important;border-radius:20px;background:linear-gradient(135deg,#7c4dff,#4b2bb8)!important;color:#fff!important;text-align:left;cursor:pointer;box-shadow:0 0 18px rgba(124,77,255,.45)}.mxnn .mxnn-trtile i{font-style:normal;font-size:1.9rem}.mxnn .mxnn-trtile b{display:block;color:#fff!important;font-size:1.2rem}.mxnn .mxnn-trtile small{display:block;color:#e6dcff!important;font-size:.9rem}.mxnn .mxnn-trtile em{margin-left:auto;font-style:normal;font-size:1.6rem;color:#fff}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4{grid-template-columns:repeat(2,minmax(0,1fr))!important}@media(min-width:561px){.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4{grid-template-columns:repeat(4,minmax(0,1fr))!important}}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4>.mxnn-pf{grid-column:auto!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4>.mxnn-trtile.mxnn-trin{grid-column:auto!important;flex-direction:column!important;justify-content:center!important;text-align:center!important;gap:4px!important;min-height:0!important;margin:0!important;padding:12px 8px!important;border-radius:16px!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4>.mxnn-trtile.mxnn-trin em{display:none}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4>.mxnn-trtile.mxnn-trin b{font-size:1rem!important}.mxnn .mxnn-rh .mxnn-wt5.mxnn-n4>.mxnn-trtile.mxnn-trin small{font-size:.8rem!important}.mxnn .mxnn-trzu{margin:0 0 12px;padding:10px 16px;border-radius:14px;border:1px solid rgba(214,196,255,.9);background:#4b2bb8;color:#fff;font-weight:800;cursor:pointer}
.mxnn.mxnn.mxnn .mxnn-trzu.mxnn-trzu{display:flex!important;align-items:center;justify-content:center;width:100%!important;min-height:50px;margin:0 0 12px!important;border-radius:16px!important;border:1.5px solid #d9b765!important;background:linear-gradient(180deg,#14151c,#08090c)!important;color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important;font-weight:800;box-shadow:0 0 14px rgba(217,183,101,.25)!important}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-deub{border:1.5px solid #a78bfa!important;border-radius:20px!important;background:radial-gradient(130% 120% at 50% 0%,rgba(124,77,255,.55),rgba(10,10,18,0) 70%),linear-gradient(180deg,#1a1b23,#08090c)!important;box-shadow:0 0 20px rgba(124,77,255,.4)!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-deub i{background:rgba(167,139,250,.25)!important;border:1.5px solid #a78bfa}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-deub b{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-deub small,.mxnn.mxnn.mxnn .mxnn-deub.mxnn-deub em{color:#e6dfcc!important;-webkit-text-fill-color:#e6dfcc!important}
.mxnn .mxnn-dz[hidden]{display:none!important}
.mxnn.mxnn.mxnn .mxnn-fzr{display:flex;gap:8px;margin:0 0 10px}
.mxnn.mxnn.mxnn .mxnn-fzr a.mxnn-fvl{flex:1 1 0;min-width:0;display:flex!important;align-items:center;justify-content:center;min-height:46px;margin:0!important;padding:0 10px!important;font-size:.92rem!important;text-align:center}
.mxnn.mxnn.mxnn .mxnn-fzr .mxnn-fzb{flex:0 0 auto;min-height:46px;padding:0 16px;border-radius:14px;border:1px solid #af8e3f;background:#fbf7ea;color:#2a1c00;-webkit-text-fill-color:#2a1c00;font:800 .92rem/1 inherit;cursor:pointer;white-space:nowrap}
.mxnn.mxnn.mxnn .mxnn-dz4{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important;margin:0 0 10px}
.mxnn.mxnn.mxnn .mxnn-dz4 .mxnn-ma{grid-column:1/-1}
.mxnn.mxnn.mxnn .mxnn-tbl .mxnn-zar{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 10px}
.mxnn.mxnn.mxnn .mxnn-zar>.mxnn-chip{flex:1 1 auto;min-height:42px}
.mxnn.mxnn.mxnn .mxnn-zar>.mxnn-ab{flex:1 1 auto;margin:0}
.mxnn.mxnn.mxnn .mxnn-trzu.mxnn-trzu{display:inline-flex!important;width:auto!important;min-height:38px;padding:0 16px;margin:0 0 10px!important;font-size:.9rem}
.mxnn.mxnn.mxnn .mxnn-th{display:flex;align-items:center;gap:10px;margin:0 0 10px}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-trzu.mxnn-trzu{flex:0 0 auto;width:44px!important;min-height:44px;margin:0!important;padding:0;border-radius:50%!important;font-size:1.3rem}
.mxnn.mxnn.mxnn .mxnn-th b{flex:1 1 auto;min-width:0;color:#f6e7b8;-webkit-text-fill-color:#f6e7b8;font-size:1.25rem;line-height:1.15}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-pr{flex:0 0 auto;min-height:44px;padding:0 18px;white-space:nowrap}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-slim{min-height:46px;margin:0 0 12px;padding:4px 12px;grid-template-columns:34px minmax(0,1fr) auto}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-slim i{width:34px;height:34px;font-size:1rem}
.mxnn.mxnn.mxnn .mxnn-deub.mxnn-slim b{font-size:.95rem}.mxnn.mxnn.mxnn .mxnn-deub.mxnn-slim small{font-size:.8rem}
.mxnn.mxnn.mxnn .mxnn-tbk{background:transparent!important;border:0!important;box-shadow:none!important;padding:0!important}
.mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such{position:relative;display:block;margin:0 0 10px}
.mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in{width:100%!important;box-sizing:border-box;height:48px;padding:0 74px 0 16px!important;border-radius:14px!important;border:1px solid rgba(222,200,146,.6)!important;background:linear-gradient(180deg,#15161c,#08090c)!important;color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
.mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in::placeholder{color:#a89f86!important;-webkit-text-fill-color:#a89f86!important}
.mxnn.mxnn.mxnn .mxnn-kib{position:absolute;right:6px;top:6px;height:36px;padding:0 12px;border-radius:10px;border:0;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;-webkit-text-fill-color:#2a1c00;font:800 .85rem/1 inherit;cursor:pointer}
.mxnn.mxnn.mxnn .mxnn-pills{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 8px}
.mxnn.mxnn.mxnn .mxnn-pill{min-height:42px;padding:0 6px;border-radius:999px;border:1px solid rgba(222,200,146,.55);background:linear-gradient(180deg,#15161c,#08090c);color:#f1ede4;-webkit-text-fill-color:#f1ede4;font:700 .9rem/1 inherit;cursor:pointer;white-space:nowrap}
.mxnn.mxnn.mxnn .mxnn-pill.on{border-color:#ebd38f;color:#ebd38f;-webkit-text-fill-color:#ebd38f}
.mxnn.mxnn.mxnn .mxnn-pbox{margin:0 0 10px;padding:12px;border-radius:16px;border:1px solid rgba(222,200,146,.4);background:linear-gradient(180deg,#15161c,#08090c)}
.mxnn.mxnn.mxnn .mxnn-pbox[hidden],.mxnn .mxnn-achips[hidden],.mxnn .mxnn-zbar[hidden]{display:none!important}
.mxnn.mxnn.mxnn .mxnn-pbox .mxnn-dz4{margin:0}
.mxnn.mxnn.mxnn .mxnn-dz4 .mxnn-sel:nth-child(3){grid-column:1/-1}
.mxnn.mxnn.mxnn .mxnn-pbox .mxnn-map{position:static!important;display:block;box-shadow:none!important;border:0!important;background:transparent!important;padding:0!important;width:auto!important}
.mxnn.mxnn.mxnn .mxnn-pbox .mxnn-mal{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}.mxnn.mxnn.mxnn .mxnn-pbox .mxnn-mal span{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
.mxnn.mxnn.mxnn .mxnn-pbox .mxnn-zar{margin:0;display:flex;flex-direction:column;gap:8px}
.mxnn.mxnn.mxnn .mxnn-achips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}
.mxnn.mxnn.mxnn .mxnn-ac{padding:6px 12px;border-radius:999px;border:1px solid #ebd38f;background:rgba(235,211,143,.12);color:#ebd38f;-webkit-text-fill-color:#ebd38f;font:700 .82rem/1 inherit;cursor:pointer}
.mxnn.mxnn.mxnn .mxnn-zbar{position:sticky;bottom:12px;z-index:5;margin:0 0 10px;padding:10px;border-radius:16px;border:1px solid #ebd38f;background:linear-gradient(180deg,#15161c,#08090c);box-shadow:0 6px 20px rgba(0,0,0,.6)}
html.mxapp:not(.mxapp-web) .mxnn.mxnn.mxnn .mxnn-zbar{bottom:78px}
.mxnn.mxnn.mxnn .mxnn-zbar .mxnn-ab{margin:0}.mxnn.mxnn.mxnn .mxnn-zbar .mxnn-abi{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
.mxnn.mxnn.mxnn .mxnn-mh{grid-column:1/-1;margin:14px 0 6px;font-size:.78rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#ebd38f;-webkit-text-fill-color:#ebd38f}
.mxnn.mxnn.mxnn .mxnn-liste .mxnn-mh:first-child{margin-top:4px}
.mxnn.mxnn.mxnn .mxnn-th b{flex:1 1 0!important;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;writing-mode:horizontal-tb!important}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-pr{flex:0 0 auto!important;width:auto!important;max-width:none!important;margin:0!important}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-trzu.mxnn-trzu{flex:0 0 44px!important;width:44px!important;max-width:44px!important}
.mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such{display:block!important;position:relative!important}
.mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such button.mxnn-kib{position:absolute!important;right:6px!important;top:6px!important;width:auto!important;max-width:none!important;height:36px!important;min-height:0!important;margin:0!important;padding:0 12px!important}
.mxnn.mxnn.mxnn .mxnn-liste button.mxnn-mh{display:flex!important;width:100%!important;align-items:center;margin:8px 0 6px!important;padding:12px 14px!important;border-radius:14px!important;border:1px solid rgba(222,200,146,.5)!important;background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font:800 .9rem/1.2 inherit!important;letter-spacing:.04em;text-transform:none;text-align:left}
.mxnn.mxnn.mxnn .mxnn-liste button.mxnn-mh.on{border-color:#ebd38f!important}
.mxnn.mxnn.mxnn .mxnn-mb[hidden]{display:none!important}
.mxnn.mxnn.mxnn .mxnn-mb{margin:0 0 8px}
.mxnn.mxnn.mxnn .mxnn-mb button.mxnn-mr{width:100%;min-height:42px;margin:6px 0 0;border-radius:12px;border:1px solid rgba(222,200,146,.5);background:transparent;color:#ebd38f;-webkit-text-fill-color:#ebd38f;font:700 .9rem/1 inherit;cursor:pointer}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-tht{flex:1 1 0;min-width:0;display:flex;flex-direction:column;gap:2px}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-tht b{flex:none!important;font-size:1.3rem}
.mxnn.mxnn.mxnn .mxnn-th .mxnn-tht small{display:block;font-size:.85rem;font-weight:600;color:#cdbf94;-webkit-text-fill-color:#cdbf94}
.mxnn.mxnn.mxnn button.mxnn-neu{display:flex;align-items:center;justify-content:center;width:100%!important;max-width:none!important;min-height:54px;margin:0 0 12px!important;border-radius:16px!important;border:0;background:linear-gradient(135deg,#f0d78a,#d4a63c)!important;color:#241457!important;-webkit-text-fill-color:#241457!important;font-size:1.05rem;font-weight:800;box-shadow:0 4px 16px rgba(212,166,60,.35)}
.mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in{padding:0 16px!important}
.mxnn.mxnn.mxnn .mxnn-pills{grid-template-columns:repeat(2,minmax(0,1fr))}
.mxnn.mxnn.mxnn .mxnn-pill{min-height:44px;font-size:.92rem}
.mxnn.mxnn.mxnn button.mxnn-kil{display:block;width:100%;margin:0 0 8px;padding:8px 2px;border:0;background:transparent;text-align:left;color:#ebd38f;-webkit-text-fill-color:#ebd38f;font:600 .88rem/1.35 inherit;cursor:pointer}
html body .mxnn.mxnn.mxnn .mxnn-karte.mxnn-tbk{background:#efeafc!important;padding:14px!important;border-radius:20px!important;border:1px solid #a58be8!important;box-shadow:none!important;color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in{background:#ffffff!important;border:1px solid #cfc3f2!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in::placeholder{color:#7a6fa8!important;-webkit-text-fill-color:#7a6fa8!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill{background:#ddd3f7!important;border:0!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill.on{background:#6d4fd0!important;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox{background:#f8f5ff!important;border:0!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-mal,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-mal span{color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-sel{background:#ffffff!important;border:1px solid #cfc3f2!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-chip,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-ac{background:#ddd3f7!important;border:0!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-chip.on{background:#6d4fd0!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk button.mxnn-kil{color:#5b3fc4;-webkit-text-fill-color:#5b3fc4}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-tbl{border-top:0!important;padding-top:0!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-liste button.mxnn-mh{background:transparent!important;border:0!important;border-bottom:1px solid #c9bcf0!important;border-radius:0!important;padding:12px 4px!important;margin:0!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important;letter-spacing:.02em;text-transform:none;font-size:.98rem}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-liste button.mxnn-mh.on{border-bottom-color:#a58be8!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-mb{padding:8px 0 4px;display:grid;gap:8px}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-tr{background:#ffffff!important;border:0!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-mb button.mxnn-mr{background:#ddd3f7;border:0;color:#2a1a5c;-webkit-text-fill-color:#2a1a5c}
html body .mxnn.mxnn.mxnn .mxnn-tbk button.mxnn-gh{background:#ddd3f7!important;border:0!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
.mxnn.mxnn.mxnn button.mxnn-neu{background:linear-gradient(135deg,#8a6cf0,#5b3fc4)!important;color:#fff!important;-webkit-text-fill-color:#fff!important;box-shadow:0 4px 16px rgba(109,79,208,.4)}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-chip.on{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-liste button.mxnn-mh,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-mb button.mxnn-mr{-webkit-text-fill-color:#2a1a5c!important}
html body .mxnn.mxnn.mxnn .mxnn-pane>a.mxnn-lk{display:block;padding:12px 4px;text-decoration:none!important;font-weight:700;font-size:.95rem;color:#e9e2ff!important;-webkit-text-fill-color:#e9e2ff!important}
html body .mxnn.mxnn.mxnn .mxnn-fuss{color:#d9d0f5!important;-webkit-text-fill-color:#d9d0f5!important;opacity:1!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk button.mxnn-kil{display:block;width:100%;margin:0 0 10px;padding:12px 14px;border-radius:12px;border:0;background:#ddd3f7;text-align:left;color:#2a1a5c;-webkit-text-fill-color:#2a1a5c;font:700 .95rem/1.3 inherit}
html body .mxnn.mxnn.mxnn .mxnn-karte.mxnn-tbk{background:linear-gradient(165deg,#2e1d66,#1a1042)!important;border:1px solid #8a7440!important;color:#ffffff!important;box-shadow:none!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk :is(b,span,small,label,p,h3,h4,.mxnn-mal){color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in{background:transparent!important;border:1px solid #6b5a30!important;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-such .mxnn-in::placeholder{color:#d6ccf8!important;-webkit-text-fill-color:#d6ccf8!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-chip,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-ac,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-mb button.mxnn-mr,html body .mxnn.mxnn.mxnn .mxnn-tbk button.mxnn-gh,html body .mxnn.mxnn.mxnn .mxnn-tbk button.mxnn-kil{background:#120d26!important;border:1px solid #6b5a30!important;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill.on,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-chip.on{background:#d9b95f!important;border:1px solid #ebd38f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill,html body .mxnn.mxnn.mxnn .mxnn-tbk a.mxnn-fvl,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-fzr a.mxnn-fvl{background:#d9b95f!important;border:1px solid #d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:700}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill *,html body .mxnn.mxnn.mxnn .mxnn-tbk a.mxnn-fvl *{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill.on{background:#ebd38f!important;border-color:#fff3c4!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox{background:#120d26!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pbox .mxnn-sel,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-tr{background:#120d26!important;border:0!important;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-liste button.mxnn-mh{border-bottom:1px solid #3a3050!important;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-liste button.mxnn-mh *{color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-liste button.mxnn-mh.on{border-bottom-color:#ebd38f!important}
html body .mxnn.mxnn.mxnn .mxnn-dt .mxnn-fl .mxnn-chip,html body .mxnn.mxnn.mxnn .mxnn-sh .mxnn-fl .mxnn-chip{background:#120d26!important;border:1px solid #6b5a30!important;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;box-shadow:none!important}
html body .mxnn.mxnn.mxnn .mxnn-dt .mxnn-fl .mxnn-chip.on,html body .mxnn.mxnn.mxnn .mxnn-sh .mxnn-fl .mxnn-chip.on{background:#d9b95f!important;border:1px solid #ebd38f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
html body .mxnn.mxnn.mxnn button.mxnn-neu{background:linear-gradient(135deg,#b79cf5,#8f6ee0)!important;border:1px solid #d1ab56!important;color:#1c0f4f!important;-webkit-text-fill-color:#1c0f4f!important}
html body .mxnn.mxnn.mxnn .mxnn-pbox .mxnn-mal{display:flex!important;flex-direction:row!important;align-items:center;justify-content:flex-start!important;gap:12px;width:100%;margin:0;padding:10px 4px;text-align:left}
html body .mxnn.mxnn.mxnn .mxnn-pbox .mxnn-mal input[type=checkbox]{flex:0 0 22px;width:22px!important;height:22px!important;margin:0!important}
html body .mxnn.mxnn.mxnn .mxnn-pbox .mxnn-mal span{flex:1 1 auto;text-align:left!important}
html body .mxnn.mxnn.mxnn .mxnn-pbox .mxnn-map{display:flex!important;flex-direction:column;align-items:stretch}
html body .mxnn.mxnn.mxnn .mxnn-pbox .mxnn-maq{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 6px}
.mxnn-fa{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}.mxnn-fv{border:2px solid var(--c);border-radius:14px;overflow:hidden;background:color-mix(in srgb,var(--c) 8%,#fff)}.mxnn-fh{display:flex;align-items:center;gap:6px;padding:5px 10px;background:var(--c);color:#fff}.mxnn-fh i{font-style:normal;font-size:15px}.mxnn-fh b{font-size:13.5px;font-weight:800;flex:1}.mxnn-fh small{font-size:11px;font-weight:700;opacity:.9}.mxnn-fb2{display:grid;grid-template-columns:minmax(0,1fr);gap:6px;padding:7px}.mxnn-fb2 .mxnn-fc{padding:7px 8px;border-radius:10px;border:1px solid color-mix(in srgb,var(--c) 25%,#fff);background:#fff}.mxnn-fb2 .mxnn-fc>*+*{margin-top:5px}.mxnn-fb2 .mxnn-bt{margin:0;font-size:12.5px}.mxnn-fb2 .mxnn-lb3{margin:4px 0 3px;font-size:11.5px}.mxnn-fb2 .mxnn-ta{min-height:56px}.mxnn-fb2 .mxnn-in{min-height:36px;padding:6px 9px;font-size:14px}.mxnn-fb2 button.mxnn-fc{max-width:40px}.mxnn-fb2 .mxnn-gh{min-height:34px;padding:0 10px;font-size:13px}.mxnn-fb2 .mxnn-g2{gap:6px}
.mxnn .mxnn-fb2 button.mxnn-fc,.mxnn-sh .mxnn-fb2 button.mxnn-fc{max-width:34px;font-size:15px;border-width:2px}.mxnn-fb2 .mxnn-f5{gap:4px}.mxnn-fb2 .mxnn-f5l{font-size:10.5px}.mxnn-fb2 select,.mxnn-fb2 .mxnn-dd button,.mxnn-fb2 .mxnn-dd select{min-height:34px!important;font-size:13.5px!important}
@media(min-width:900px){.mxnn-breit .mxnn-sc{max-width:1360px;width:96%}.mxnn-fa{grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;align-items:start}.mxnn-fa{align-items:stretch!important}.mxnn-fv-traum{grid-column:1;grid-row:1/span 2}.mxnn-fv-gef{grid-column:2;grid-row:1}.mxnn-fv-orte{grid-column:3;grid-row:1}.mxnn-fv-schlaf{grid-column:2/span 2;grid-row:2}.mxnn-fv-schlaf .mxnn-fb2 .mxnn-g2{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxnn-fv-traum .mxnn-fb2{height:calc(100% - 30px);grid-template-rows:auto 1fr auto}.mxnn-fv-traum .mxnn-t2{display:flex;flex-direction:column}.mxnn-fv-traum .mxnn-t2 .mxnn-sqw{flex:1;display:flex;flex-direction:column}.mxnn-fv-traum .mxnn-t2 .mxnn-sqw .mxnn-ta{flex:1}.mxnn-fb2 .mxnn-t2 .mxnn-sqw .mxnn-ta{min-height:230px}}
.mxnn-fv{--c:#b8903a!important;border-color:#b8903a!important;background:#fbf6e8!important}.mxnn-fh{background:linear-gradient(180deg,#14110a,#050504)!important;color:#e2c370!important}.mxnn-fh b,.mxnn-fh i,.mxnn-fh small{color:#e2c370!important;-webkit-text-fill-color:#e2c370!important}.mxnn-fb2 .mxnn-fc{border:0!important;background:transparent!important;border-radius:0;padding:4px 2px 8px;border-bottom:1px solid rgba(184,144,58,.35)!important}.mxnn-fb2 .mxnn-fc:last-child{border-bottom:0!important}
.mxnn-fb2{gap:2px!important;padding:5px 7px!important}.mxnn-fb2 .mxnn-fc{padding:2px 2px 5px!important}.mxnn-fb2 .mxnn-fc>*+*{margin-top:3px!important}.mxnn-fb2 .mxnn-lb3{margin:2px 0 1px!important}.mxnn-fb2 .mxnn-in{min-height:32px!important;padding:4px 9px!important}.mxnn-fb2 .mxnn-f5l{margin-top:1px!important}
html body .mxnn.mxnn.mxnn .mxnn-fh small,html body .mxnn-sh .mxnn-fh small{color:#f0d78a!important;-webkit-text-fill-color:#f0d78a!important;opacity:1!important;font-size:12px!important;font-weight:700!important}html body .mxnn.mxnn.mxnn .mxnn-fh b,html body .mxnn-sh .mxnn-fh b,html body .mxnn-sh .mxnn-fh i{color:#e8c872!important;-webkit-text-fill-color:#e8c872!important}
/*MXNN_TRIN*/
.mxnn .mxnn-rh .mxnn-wt5>.mxnn-trtile.mxnn-trin{margin:0!important;min-height:74px;padding:10px 18px!important;grid-column:auto!important;border-radius:16px}.mxnn .mxnn-wt5>.mxnn-trtile.mxnn-trin i{font-size:34px!important;grid-row:auto!important;width:auto!important}.mxnn .mxnn-wt5>.mxnn-trtile.mxnn-trin b{font-size:15px!important;grid-row:auto!important}.mxnn .mxnn-wt5>.mxnn-trtile.mxnn-trin small{font-size:12.5px!important;grid-row:auto!important;color:#e6dcff!important}
@media(min-width:561px){.mxnn .mxnn-rh .mxnn-wt5.mxnn-n6>.mxnn-trtile.mxnn-trin,.mxnn .mxnn-rh .mxnn-wt5.mxnn-n5>.mxnn-trtile.mxnn-trin{grid-column:-3/-1!important}}
@media(max-width:560px){.mxnn .mxnn-rh .mxnn-wt5>.mxnn-trtile.mxnn-trin{grid-column:1/-1!important}}
html body .mxnn.mxnn.mxnn .mxnn-dk{margin:0 0 14px;padding:16px;border:1px solid #8a7440;border-radius:20px;background:#0b0818}
html body .mxnn.mxnn.mxnn .mxnn-dkk{display:flex;align-items:center;gap:14px;margin:0 0 14px}
html body .mxnn.mxnn.mxnn .mxnn-dkk img{flex:none;width:72px;height:72px;border-radius:50%;object-fit:cover;border:2px solid #d9b95f;box-shadow:0 0 18px rgba(150,130,255,.45)}
html body .mxnn.mxnn.mxnn .mxnn-dkk b{display:block;font-size:1.3rem;line-height:1.2;color:#ebd38f;-webkit-text-fill-color:#ebd38f}
html body .mxnn.mxnn.mxnn .mxnn-dkk p{margin:4px 0 0;font-size:1rem;line-height:1.4;color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxnn.mxnn.mxnn .mxnn-dkb{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
html body .mxnn.mxnn.mxnn .mxnn-dkb button.mxnn-dkx{min-height:52px;margin:0;padding:6px 8px;border:1px solid #8a7440;border-radius:14px;background:#171240;color:#f1ecff;-webkit-text-fill-color:#f1ecff;font:700 .98rem/1.2 inherit;cursor:pointer}
html body .mxnn.mxnn.mxnn .mxnn-dkb button.mxnn-dka{border-color:#ebd38f;background:#d9b95f;color:#1a1405;-webkit-text-fill-color:#1a1405}
@media(min-width:900px){html body .mxnn.mxnn.mxnn .mxnn-dkb{grid-template-columns:repeat(4,minmax(0,1fr))}}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-th{margin:0 0 12px}
html body .mxnn.mxnn.mxnn .mxnn-tbk button.mxnn-neu{min-height:48px;margin:0 0 12px!important;background:#120d26!important;border:1px solid #b79cf5!important;box-shadow:none!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:1rem}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-pill{white-space:nowrap}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-zbar{margin:10px 0 0}
html body .mxnn.mxnn.mxnn .mxnn-zbar .mxnn-ab{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
html body .mxnn.mxnn.mxnn .mxnn-zbar .mxnn-ab>*{width:100%!important;max-width:none!important;min-width:0;margin:0!important;padding-left:6px!important;padding-right:6px!important}
html body .mxnn.mxnn.mxnn .mxnn-zbar .mxnn-ab>:is(.mxnn-abi,.mxnn-agl){grid-column:1/-1;text-align:center}
html body .mxnn.mxnn.mxnn .mxnn-zbar .mxnn-agl{order:1;min-height:48px}
html body .mxnn.mxnn.mxnn .mxnn-zbar .mxnn-chip{order:2}
html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-tr .mxnn-pl,html body .mxnn.mxnn.mxnn .mxnn-tbk .mxnn-tr .mxnn-pl.gold{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;background:#ebd38f!important}
@media(max-width:480px){html body .mxnn.mxnn.mxnn .mxnn-dk{padding:14px}html body .mxnn.mxnn.mxnn .mxnn-dkk{gap:12px}html body .mxnn.mxnn.mxnn .mxnn-dkk img{width:64px;height:64px}html body .mxnn.mxnn.mxnn .mxnn-dkk b{font-size:1.1rem}html body .mxnn.mxnn.mxnn .mxnn-dkk p{font-size:.95rem}html body .mxnn.mxnn.mxnn .mxnn-dkb{gap:8px}html body .mxnn.mxnn.mxnn .mxnn-dkb button.mxnn-dkx{padding:6px 2px;font-size:13px;white-space:nowrap;letter-spacing:-.01em}}
html body:has(.mxnn-zbar):not(:has(.mxh)) #page{overflow:clip!important}
@media(min-width:900px){html body .mxnn.mxnn.mxnn .mxnn-md>.mxnn-tbk:has(.mxnn-zbar:not([hidden])){height:auto!important;overflow:visible!important}
html body .mxnn.mxnn.mxnn .mxnn-dt .mxnn-if.mxnn-mitd{position:sticky;bottom:0;z-index:3;padding:10px 0 12px;background:#f1ebdc}}
.mxnn-mitd .mxnn-dtbtn{grid-column:1/-1;flex:1 1 100%;order:-1;min-height:50px}
/*MXNN_KACHELN*/
html body .mxnn-fm.mxnn-fm .mxnn-fcn{border:0!important;background:transparent!important;padding:0!important;border-radius:0!important}
html body .mxnn-fm{min-height:0!important}
html body .mxnn.mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc{--tc:#a98127;background:#fbf6e8!important;border:1.5px solid var(--tc)!important;border-radius:14px!important;padding:0 14px 14px!important;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08)!important}
html body .mxnn.mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc:nth-child(2),html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc:nth-child(2){--tc:#3f8a86}
html body .mxnn.mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc:nth-child(3),html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc:nth-child(3){--tc:#5b6f9a}
html body .mxnn.mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc:nth-child(4),html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc:nth-child(4){--tc:#8a7d3a}
html body .mxnn.mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc>:first-child,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc>:first-child{display:block;margin:0 -14px 12px!important;padding:9px 14px!important;background:var(--tc)!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:15px!important;font-weight:800!important;border-radius:0}
html body .mxnn.mxnn .mxnn-fm .mxnn-fb2,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2{gap:14px!important}
@media(min-width:900px){html body .mxnn-fm{grid-template-columns:230px minmax(0,1fr)!important}.mxnn-fm .mxnn-fv-traum .mxnn-fb2{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;grid-template-rows:auto auto!important;height:auto!important;min-height:0!important;gap:16px!important}.mxnn-fm .mxnn-fv-traum .mxnn-fb2>.mxnn-fc:nth-child(2){grid-column:1/-1;grid-row:1}.mxnn-fm .mxnn-fv-traum .mxnn-fb2>.mxnn-fc:nth-child(1){grid-column:1/-1;grid-row:2}.mxnn-fm .mxnn-fv-traum .mxnn-fb2>.mxnn-fc:nth-child(3){grid-column:2;grid-row:2}.mxnn-fm .mxnn-fb2 .mxnn-t2 .mxnn-sqw .mxnn-ta{min-height:210px}html body .mxnn.mxnn .mxnn-fm .mxnn-fv-gef .mxnn-fb2,html body .mxnn.mxnn .mxnn-fm .mxnn-fv-orte .mxnn-fb2{gap:16px!important;align-items:stretch!important;align-content:start!important}.mxnn-fm .mxnn-fv-schlaf .mxnn-fb2>.mxnn-fc{grid-column:1/-1}}
/*MXNN_FORM_VERTEILT*/
html body .mxnn .mxnn-fb2 .mxnn-lb3,html body .mxnn-sh .mxnn-fb2 .mxnn-lb3,html body .mxnn .mxnn-fb2 .mxnn-bt,html body .mxnn-sh .mxnn-fb2 .mxnn-bt{font-size:15px!important;font-weight:800!important;margin:3px 0 4px!important;letter-spacing:0}
html body .mxnn .mxnn-fb2 .mxnn-f5l,html body .mxnn-sh .mxnn-fb2 .mxnn-f5l{font-size:12px!important}
html body .mxnn-fv.zu{display:none!important}
.mxnn-fm{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:10px!important;align-items:start!important}
.mxnn-fn{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}
html body .mxnn .mxnn-fn .mxnn-fnb,html body .mxnn-sh .mxnn-fn .mxnn-fnb{position:relative;display:flex;flex-direction:column;align-items:center;gap:2px;padding:8px 4px 9px;border-radius:12px;border:1px solid #6b5a30;background:#0b0905!important;color:#e8c872!important;-webkit-text-fill-color:#e8c872!important;cursor:pointer;text-align:center;min-height:0;box-shadow:none}
.mxnn-fnb i{font-style:normal;font-size:20px;line-height:1}.mxnn-fnt{display:block;min-width:0}.mxnn-fnt b{display:block;font-size:11.5px;font-weight:800;line-height:1.2;color:inherit!important;-webkit-text-fill-color:currentColor!important}.mxnn-fnt small{display:none;font-size:12px;font-weight:600;opacity:.85;color:inherit!important;-webkit-text-fill-color:currentColor!important}.mxnn-fnb u{position:absolute;top:6px;right:7px;width:7px;height:7px;border-radius:50%;background:transparent;text-decoration:none}.mxnn-fnb.fil u{background:#e2c370}
html body .mxnn .mxnn-fn .mxnn-fnb.on,html body .mxnn-sh .mxnn-fn .mxnn-fnb.on{background:linear-gradient(180deg,#e3c777,#c9a64f)!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border-color:#f0d78a}.mxnn-fnb.on.fil u{background:#1a1405}
.mxnn-fcn{border:1.5px solid #b8903a;border-radius:16px;background:#fbf6e8;padding:14px 16px;min-width:0}
html body .mxnn-fm .mxnn-fv{border:0!important;background:transparent!important;border-radius:0}html body .mxnn-fm .mxnn-fh{display:none!important}
html body .mxnn-fm .mxnn-fb2{padding:0!important;gap:12px!important}
html body .mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc,html body .mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc,html body .mxnn .mxnn-fm .mxnn-fb2 .mxnn-wx,html body .mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-wx{background:transparent!important;border:0!important;box-shadow:none!important;border-radius:0!important;padding:0 0 12px!important;border-bottom:1px solid rgba(184,144,58,.35)!important}
html body .mxnn .mxnn-fm .mxnn-fb2 .mxnn-wx,html body .mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-wx{border-bottom:0!important;padding:0!important}
html body .mxnn .mxnn-fm .mxnn-fb2 div.mxnn-fc:last-child,html body .mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc:last-child{border-bottom:0!important}
@media(min-width:900px){html body .mxnn-fm{grid-template-columns:230px minmax(0,1fr)!important;gap:16px!important;min-height:560px}.mxnn-fn{display:flex;flex-direction:column;gap:8px}html body .mxnn .mxnn-fn .mxnn-fnb,html body .mxnn-sh .mxnn-fn .mxnn-fnb{flex-direction:row;align-items:center;gap:12px;padding:14px 16px;text-align:left;border-radius:14px}.mxnn-fnb i{font-size:26px}.mxnn-fnt b{font-size:15px}.mxnn-fnt small{display:block;margin-top:2px}.mxnn-fnb u{top:50%;right:14px;margin-top:-4px;width:9px;height:9px}.mxnn-fcn{padding:20px 26px;align-self:stretch}.mxnn-fm .mxnn-fv-gef .mxnn-fb2,.mxnn-fm .mxnn-fv-orte .mxnn-fb2{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:18px 34px!important;align-items:start!important;align-content:start!important}.mxnn-fm .mxnn-fv-schlaf .mxnn-fb2 .mxnn-g2{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxnn-fm .mxnn-fv-traum .mxnn-fb2{height:auto!important;min-height:480px}.mxnn-fm .mxnn-fb2 .mxnn-t2 .mxnn-sqw .mxnn-ta{min-height:260px}html body .mxnn-fm .mxnn-fb2 .mxnn-lb3{font-size:16px!important}}
/*MXNN_FEST*/
.mxnn-sc:has(.mxnn-fm){height:92dvh;max-height:92dvh}
@media(min-width:700px){.mxnn-sc:has(.mxnn-fm){height:min(780px,92vh);max-height:92vh}}
.mxnn-sc:has(.mxnn-fm) .mxnn-sb{display:flex;flex-direction:column}
.mxnn-sc:has(.mxnn-fm) .mxnn-fm{flex:1 1 auto;min-height:0!important}
html body .mxnn-sh .mxnn-sc .mxnn-sb:has(.mxnn-fm){background:#e9dfc3!important;border-radius:16px;margin:0 14px;padding:12px!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn{background:#100c06!important;border:1px solid #6b5a30!important;border-radius:16px;padding:8px}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb{background:transparent!important;border:1px solid rgba(226,195,112,.3)!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb.on{background:var(--sc,#dcbf6a)!important;border-color:var(--sc,#dcbf6a)!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb:nth-child(1){--sc:#dcbf6a}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb:nth-child(2){--sc:#d2a9bf}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb:nth-child(3){--sc:#aebde3}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb:nth-child(4){--sc:#8fcdc7}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum{--tc:#a98127;--tb:#dcbf6a}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-gef{--tc:#9a5a7a;--tb:#d2a9bf}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-orte{--tc:#5b6f9a;--tb:#aebde3}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf{--tc:#3f8a86;--tb:#8fcdc7}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc{border-color:var(--tc)!important;display:flex;flex-direction:column}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc>:first-child{background:var(--tb)!important;flex:none;padding:8px 14px!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc>:first-child,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc>:first-child *{color:#000!important;-webkit-text-fill-color:#000!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-lb3,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-f5l{color:#2a2110!important;-webkit-text-fill-color:#2a2110!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-in,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-sel,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-ta{border-color:var(--tc)!important}
@media(min-width:900px){
.mxnn-sc:has(.mxnn-fm) .mxnn-fm{grid-template-rows:minmax(0,1fr)}
.mxnn-sc:has(.mxnn-fm) .mxnn-fn{align-content:start}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fcn{display:flex;flex-direction:column;overflow-y:auto;min-height:0;padding:0!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv:not(.zu){flex:1 1 auto;min-height:0;display:flex;flex-direction:column}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv .mxnn-fb2{flex:1 1 auto;min-height:0!important;height:auto!important;padding:0!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum .mxnn-fb2{grid-template-rows:minmax(0,1fr) auto!important;gap:12px!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum .mxnn-fb2>.mxnn-t2{min-height:0}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum .mxnn-t2 .mxnn-sqw{flex:1 1 auto;min-height:70px;display:flex;flex-direction:column}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-t2 .mxnn-sqw .mxnn-ta{min-height:70px!important;height:100%;flex:1 1 auto;resize:none}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-gef .mxnn-fb2,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-orte .mxnn-fb2{grid-template-rows:repeat(2,minmax(0,1fr))!important;align-content:stretch!important;gap:12px!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf .mxnn-fb2{display:flex!important;flex-direction:column}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf .mxnn-fb2>div.mxnn-fc{flex:1 1 auto}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf .mxnn-fc .mxnn-g2{flex:1 1 auto;align-content:space-evenly}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-gef .mxnn-fb2 div.mxnn-fc>:nth-child(2),html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-orte .mxnn-fb2 div.mxnn-fc>:nth-child(2){margin-top:auto!important}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-gef .mxnn-fb2 div.mxnn-fc>:last-child,html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-orte .mxnn-fb2 div.mxnn-fc>:last-child{margin-bottom:auto!important}
}

html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum .mxnn-fb2 div.mxnn-fc:nth-child(n){--tc:#a98127;--tb:#dcbf6a}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-gef .mxnn-fb2 div.mxnn-fc:nth-child(n){--tc:#9a5a7a;--tb:#d2a9bf}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-orte .mxnn-fb2 div.mxnn-fc:nth-child(n){--tc:#5b6f9a;--tb:#aebde3}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf .mxnn-fb2 div.mxnn-fc:nth-child(n){--tc:#3f8a86;--tb:#8fcdc7}
@media(min-width:900px){html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 div.mxnn-fc{align-self:stretch!important}}
html body .mxnn-sh.mxnn-sh .mxnn-sf .mxnn-rot{background:#e9dfc3!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border:2px solid #e2c370!important}
/*MXNN_RUHIG 1.872.4: Traum-Formular ruhig und einheitlich, Fenstergröße unverändert*/
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb:nth-child(n){--sc:#dcbf6a}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fn .mxnn-fnb.on{background:linear-gradient(180deg,#e8cf85,#cfab55)!important;border-color:#f0d78a!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv .mxnn-fb2 div.mxnn-fc:nth-child(n){--tc:#c9a64f;--tb:transparent;background:#fffaf0!important;border:1px solid rgba(184,144,58,.65)!important;border-radius:16px!important;padding:14px 16px 16px!important;box-shadow:0 1px 0 rgba(255,255,255,.8) inset!important;gap:14px}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv .mxnn-fb2 div.mxnn-fc>:first-child{background:transparent!important;margin:0!important;padding:0 0 9px!important;border-bottom:2px solid #d4b45f!important;border-radius:0!important;font-size:16px;font-weight:800}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv .mxnn-fb2 div.mxnn-fc>:first-child,html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv .mxnn-fb2 div.mxnn-fc>:first-child *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv:is(.mxnn-fv-gef,.mxnn-fv-orte,.mxnn-fv-schlaf) .mxnn-fb2 div.mxnn-fc>:nth-child(n){margin-top:0!important;margin-bottom:0!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv:is(.mxnn-fv-gef,.mxnn-fv-orte,.mxnn-fv-schlaf) .mxnn-fb2 div.mxnn-fc>.mxnn-lb3{margin-bottom:-8px!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv:is(.mxnn-fv-gef,.mxnn-fv-orte,.mxnn-fv-schlaf) .mxnn-fb2 div.mxnn-fc>.mxnn-f5l{margin-top:-8px!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-lb3{color:#4a3a12!important;-webkit-text-fill-color:#4a3a12!important;font-weight:700}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-in,html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-sel,html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-dd{min-height:46px!important;font-size:15px!important;border-radius:12px!important;background:#fff!important;border:1px solid #c9a64f!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 button.mxnn-fc{max-width:46px!important;font-size:17px!important;border:1.5px solid #c9a64f!important;color:#5a4410!important;background:#fff!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 button.mxnn-fc.on{background:linear-gradient(180deg,#e8cf85,#cfab55)!important;border-color:#b8903a!important;color:#1a1405!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-f5l{font-size:12.5px!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf .mxnn-g2{flex:none!important;align-content:start!important;gap:14px 16px!important}
@media(min-width:900px){
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-schlaf .mxnn-fb2>div.mxnn-fc{flex:1 1 0!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-in,html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-sel,html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-dd{min-height:50px!important;font-size:16px!important}
html body .mxnn-sh.mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 button.mxnn-fc{max-width:52px!important;font-size:19px!important}
}
/*MXNN_SEQ_FIX*/
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum .mxnn-t2 .mxnn-sqw{flex:none;min-height:0;display:block}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-t2 .mxnn-sqw .mxnn-ta{flex:none;height:auto;min-height:130px!important;resize:none;overflow:hidden}
html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum:not(.zu){flex:none}
@media(min-width:900px){html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum:not(.zu){flex:1 0 auto}html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fv-traum .mxnn-t2 .mxnn-sqw{flex:1 0 auto;display:flex;flex-direction:column}html body .mxnn-sh.mxnn-sh .mxnn-fm .mxnn-fb2 .mxnn-t2 .mxnn-sqw .mxnn-ta{flex:1 0 auto;min-height:200px!important}}
CSS;
	return '<style>' . ( function_exists( 'mxhs_guard' ) ? mxhs_guard( $css, mxnn_klicks() ) : $css ) . '@media(min-width:980px){.mxnn .mxnn-pane{column-count:2;column-gap:12px}.mxnn .mxnn-pane>*{break-inside:avoid;margin:0 0 12px}.mxnn .mxnn-pane>.mxnn-nk,.mxnn .mxnn-pane>.mxnn-lade,.mxnn .mxnn-pane>:only-child{column-span:all}}</style>';
}

function mxnn_js() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<script>' . <<<'JS'
(function(){
 var W=document.getElementById("mxnn");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");
 var C={};try{C=JSON.parse(W.getAttribute("data-c")||"{}")}catch(e){}
 var H=C.h||{tr:[]},P=document.getElementById("mxnn-pane"),tab="nacht",MG=!!C.v2,ovK="",WEG=null,WEGV=false,ATL=null,auf={},nach=0,intEdit=false,intArt="",atlAuf=false,TS=null,tt=0,qt=0,LB=null;
 var L={q:"",kat:"alle",art:"",j:0,m:0,wo:"",jahre:[],sel:0,rows:[],total:0,more:false,da:false,laedt:false},DT=null,ZL=null,leiterAuf=false,WEGL=false,deuAuf=false,DEU=document.getElementById("mxnn-deu"),RWK=document.getElementById("mxnn-rb");if(DEU&&DEU.parentNode)DEU.parentNode.removeChild(DEU);if(RWK){if(RWK.parentNode)RWK.parentNode.removeChild(RWK);RWK.hidden=false;var rf=RWK.querySelector("form");if(rf){var zi=document.createElement("input");zi.type="hidden";zi.name="zu";zi.value="nn";rf.appendChild(zi)}}var breit=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:900px)").matches)};auf[H.ph||"abend"]=true;
 var el=function(t,c,x){var n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n};
 var btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var alle=function(n,q,f){[].forEach.call(n.querySelectorAll(q),f)};
 var toast=function(x,bad){if(!TS){TS=el("div","mxnn-ts");document.body.appendChild(TS)}TS.textContent=x;TS.className="mxnn-ts on"+(bad?" bad":"");clearTimeout(tt);tt=setTimeout(function(){TS.className="mxnn-ts"+(bad?" bad":"")},bad?3600:1300)};
 var post=function(p,cb){var f=new FormData(),k;f.append("action","mxnn");f.append("n",C.n);for(k in p){if(p.hasOwnProperty(k)){if(p[k] instanceof Array){p[k].forEach(function(v){f.append(k+"[]",v)})}else f.append(k,p[k])}}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success){var d=j.data||{};if(d.h){H=d.h;WEG=null;L.da=false;ATL=null}if(d.atl)ATL=d.atl;if(d.tz)C.tz=d.tz;cb("",d)}else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)
  }).catch(function(){cb("Keine Verbindung. Bitte versuch es gleich noch einmal.",null)})};
 var sav=function(p,cb,still){post(p,function(er,d){if(er)toast(er,1);else if(!still)toast("✓ Gespeichert");if(cb)cb(er,d)})};
 document.addEventListener("mx:zahl",function(e){var d=e.detail||{},n=+d.n;if(!H||isNaN(n))return;if(d.k==="int"&&H.iw>-1&&H.iw!==n){H.iw=n;zeichne()}else if(d.k==="reality"&&H.rc&&H.rc.heute!==n){H.rc.woche=(+H.rc.woche||0)+Math.max(0,n-H.rc.heute);H.rc.heute=n;zeichne()}});
 var PAL=["#7c5cff","#2fb37a","#e0709a","#3b5bdb","#d9a441","#0e8aa8","#e5822f"],cc=0,fc=function(k){k.style.setProperty("--c",PAL[cc++%PAL.length]);return k};var karte=function(t,r){var k=fc(el("div","mxnn-karte"));if(t){var h=el("div","mxnn-kt");h.appendChild(el("span","",t));if(r)h.appendChild(el("small","",r));k.appendChild(h)}return k};
 var f5=function(v,cb){var g=el("div","mxnn-f5");[1,2,3,4,5].forEach(function(n){var b=btn("mxnn-fc"+(v===n?" on":""),String(n));b.onclick=function(){v=v===n?0:n;alle(g,"button",function(y,i){y.classList.toggle("on",i+1===v)});cb(v)};g.appendChild(b)});return g};
 var f5l=function(a,b){var l=el("div","mxnn-f5l");l.appendChild(el("span","",a));l.appendChild(el("span","",b));return l};
 // Auswahl zum Antippen: liste = [[wert,text]], sel = gewählte Werte
 var wahl=function(liste,sel,multi,max,cb){var w=el("div","mxnn-ch"),m=null;max=max||99;
  liste.forEach(function(x,n){var b=btn("mxnn-chip"+(sel.indexOf(x[0])>-1?" on":""),x[1]);if(n>=max&&sel.indexOf(x[0])<0)b.hidden=true;b.setAttribute("data-v",x[0]);
   b.onclick=function(){var i=sel.indexOf(x[0]);if(multi){if(i>-1)sel.splice(i,1);else sel.push(x[0])}else{sel.length=0;if(i<0)sel.push(x[0])}alle(w,"[data-v]",function(y){y.classList.toggle("on",sel.indexOf(y.getAttribute("data-v"))>-1)});if(cb)cb()};w.appendChild(b)});
  if(w.querySelector("[hidden]")){m=btn("mxnn-chip mxnn-mehr","Mehr …");m.onclick=function(){alle(w,"[data-v]",function(y){y.hidden=false});m.hidden=true};w.appendChild(m)}
  return w};
 var paare=function(a){return (a||[]).map(function(x){return [x,x]})};

 // Fenster von unten
 // Noch nicht zugänglich: goldene Kacheln im Überblick
 var gesperrt=function(ti,k){var B=blatt("✨ "+ti,"Noch nicht zugänglich");B.fu.className="mxnn-sf";var tx=k==="dt"?"Hier wird deine Traumdeutung bald noch ausführlicher: Muster, Zeichen und Figuren aus deinen Träumen. Sobald sie öffnet, siehst du sie genau hier.":"Hier übst du bald Klarträume gemeinsam mit Luna. Sobald es öffnet, findest du es genau hier.";B.bd.appendChild(el("p","mxnn-frage","Bald ist es so weit"));B.bd.appendChild(el("p","mxnn-info",tx));var f=btn("mxnn-pr","Alles klar");f.onclick=B.zu;B.fu.appendChild(f)};
 var blatt=function(titel,sub,vz){var m=el("div","mxnn-sh"),c=el("div","mxnn-sc"),k=el("div","mxnn-sk"),kt=el("div",""),x=btn("mxnn-x","✕"),bd=el("div","mxnn-sb"),fu=el("div","mxnn-sf");
  kt.appendChild(el("b","",titel));if(sub)kt.appendChild(el("small","",sub));k.appendChild(kt);k.appendChild(x);c.appendChild(k);c.appendChild(bd);c.appendChild(fu);m.appendChild(c);
  var auf1=true,zu=function(){if(!auf1)return;auf1=false;if(vz){try{vz()}catch(e){}}if(m.parentNode)m.parentNode.removeChild(m);var rs=document.querySelectorAll(".mxnn-sh");if(rs.length)rs[rs.length-1].style.visibility="";if(!document.querySelector(".mxnn-sh"))document.documentElement.classList.remove("mxnn-lock")};
  x.setAttribute("aria-label","Schließen");x.onclick=zu;m.addEventListener("click",function(e){if(e.target===m)zu()});[].forEach.call(document.querySelectorAll(".mxnn-sh"),function(o){o.style.visibility="hidden"});document.body.appendChild(m);document.documentElement.classList.add("mxnn-lock");
  return {m:m,bd:bd,fu:fu,zu:zu}};
 var selBar=function(){},SELM=false,SEL={},SELN=function(){var n=0;for(var k in SEL)if(SEL[k])n++;return n};
 window.mxnnZeige=function(ids){L.ids=ids;L.arten=[];L.q="";L.kat="alle";L.art="";L.j=0;L.m=0;L.wo="";L.da=false;L.sel=0;L.rows=[];SEL={};SELM=!!DEU;if(SELM)ids.slice(0,C.maxd||140).forEach(function(i){SEL[i]=1});geh("traeume")};
 var zeile=function(x,heute){var r=btn("mxnn-tr"+(x.art==="klar"?" klar":"")+(!heute&&SELM?" sm":"")+(!heute&&SELM&&SEL[x.id]?" chk":""),""),m=el("span","");if(!heute&&SELM)r.appendChild(el("span","mxnn-ck",SEL[x.id]?"☑":"☐"));r.appendChild(el("i","",x.em));
  m.appendChild(el("small","",(heute?(x.nichts?"Heute":x.artl):x.lab+(x.artl&&!x.nichts&&x.art!=="traum"?" · "+x.artl:""))));
  m.appendChild(el("b",x.titel?"ti":"",x.nichts?"Nichts erinnert":(x.titel||x.sn||"Ohne Text")));r.appendChild(m);
  if(x.kl)r.appendChild(el("span","mxnn-pl"+(x.art==="klar"?" gold":""),"Klarheit "+x.kl));else r.appendChild(el("span","",""));
  r.setAttribute("data-id",String(x.id));if(!heute&&L.sel===x.id)r.classList.add("sel");r.onclick=function(){if(!heute&&SELM){if(SEL[x.id]){delete SEL[x.id]}else{if(SELN()>=(C.maxd||140)){toast("Du kannst höchstens "+(C.maxd||140)+" Träume auf einmal auswählen.",1);return}SEL[x.id]=1}r.classList.toggle("chk",!!SEL[x.id]);var ck=r.querySelector(".mxnn-ck");if(ck)ck.textContent=SEL[x.id]?"☑":"☐";selBar();return}if(!heute&&DT){L.sel=x.id;alle(LB,".mxnn-tr",function(y){y.classList.toggle("sel",y.getAttribute("data-id")===String(x.id))});zeigeDetail(x.id)}else traumBlatt(x.id,0)};return r};

 // Traum lesen
 var inl=function(host,titel,sub){var k=el("div","mxnn-kt"),bd=el("div","mxnn-ib"),fu=el("div","mxnn-if");k.appendChild(el("span","",titel));if(sub)k.appendChild(el("small","",sub));host.appendChild(k);host.appendChild(bd);host.appendChild(fu);return {bd:bd,fu:fu,zu:function(){L.sel=0}}};
 var lesen=function(d,host){var tt0=d.titel||(d.nichts?"Nichts erinnert":d.artl||"Traum"),B=host?inl(host,tt0,d.voll):blatt(tt0,d.voll),bd=B.bd,er=el("p","mxnn-je","");er.hidden=true;
  bd.appendChild(el("div","mxnn-tx",d.text||(d.nichts?"Für diese Nacht hast du „Nichts erinnert“ eingetragen.":"Ohne Text.")));
  var kz=[];if(!d.nichts&&d.artl)kz.push(d.em+" "+d.artl);if(d.kl)kz.push("Klarheit "+d.kl+" von 5");if(kz.length){var p=el("p","mxnn-pz",kz.join(" · "));bd.appendChild(p)}
  (d.info||[]).forEach(function(a){var z=el("p","mxnn-pz");z.appendChild(el("small","",a[0]));z.appendChild(document.createTextNode(a[1]));bd.appendChild(z)});
  if(d.vi){var v=el("p","mxnn-pz");v.appendChild(el("small","","Intention davor"+(d.vi.art?" ("+d.vi.art+")":"")));v.appendChild(document.createTextNode("„"+d.vi.text+"“"));bd.appendChild(v)}
  bd.appendChild(er);if(!C.v2){var lk=el("a","mxnn-lk","Alle Angaben im bisherigen Formular");lk.href=d.url;bd.appendChild(lk)}
  if(C.v2&&DEU&&!d.nichts){var dtb=btn("mxnn-pr mxnn-dtbtn","🔮 Von Luna deuten lassen");dtb.onclick=function(){if(!host)B.zu();var q=String(d.tag||"").split("-");deuten([d.id],"📖 "+(d.titel?d.titel+" · ":"")+"Traum vom "+(q.length===3?parseInt(q[2],10)+"."+parseInt(q[1],10)+"."+q[0]:d.voll))};B.fu.classList.add("mxnn-mitd");B.fu.appendChild(dtb)}
  var del=btn("mxnn-rot","Löschen"),ed=btn("mxnn-pr",d.nichts?"Doch etwas da?":"Bearbeiten");B.fu.appendChild(del);B.fu.appendChild(ed);
  ed.onclick=function(){if(!host)B.zu();traumForm(d)};
  del.onclick=function(){if(del.getAttribute("data-s")!=="1"){del.setAttribute("data-s","1");del.textContent="Wirklich löschen?";return}del.disabled=true;sav({o:"tdel",id:d.id},function(f){del.disabled=false;if(f){er.textContent=f;er.hidden=false;return}if(nach===d.id)nach=0;B.zu();zeichne()},1)}};
 var rTab="deu",DTB=null,RB=[];
 // Rechts am Desktop: zwei feste Reiter „Traum“ und „Deutung“. Die Deutung bleibt an ihrem Platz, ein angetippter Traum öffnet nur den Reiter Traum.
 var rBau=function(){if(!DTB)return;RB.forEach(function(b){b.classList.toggle("on",b.getAttribute("data-r")===rTab)});DTB.innerHTML="";
  if(rTab==="deu"&&DEU){DEU.hidden=false;DEU.style.marginTop="";DTB.appendChild(DEU)}
  else if(L.sel)zeigeDetail(L.sel);else{var ph=karte("","");ph.appendChild(el("p","mxnn-info","Tippe links einen Traum an, dann steht er hier ganz mit allen Angaben."));DTB.appendChild(ph)}};
 var zeigeDetail=function(id){if(!DT)return;var T=DTB||DT;if(DTB&&rTab!=="traum"){rTab="traum";RB.forEach(function(b){b.classList.toggle("on",b.getAttribute("data-r")===rTab)})}T.innerHTML="";DT.classList.remove("mxnn-dd");var k=karte("","");T.appendChild(k);if(!DTB&&C.v2&&DEU){DEU.hidden=false;DEU.style.marginTop="12px";DT.appendChild(DEU)}k.appendChild(el("p","mxnn-lade","Lädt …"));post({o:"tget",id:id},function(er,d){if(L.sel!==id||!DT)return;k.innerHTML="";if(er||!d||!d.t){k.appendChild(el("p","mxnn-je",er||"Der Traum lässt sich gerade nicht öffnen."));return}lesen(d.t,k)})};
 var traumBlatt=function(id,bearb){post({o:"tget",id:id},function(er,d){if(er||!d||!d.t){toast(er||"Der Traum lässt sich gerade nicht öffnen.",1);return}if(bearb)traumForm(d.t);else lesen(d.t)})};

 // Traum eintragen oder bearbeiten (neue Ansicht): vier Bereiche als Kacheln, darunter steht nur der gewählte Bereich. Speichern geht aus jedem Bereich.
 var dd=function(liste,sel,cb,ph){var s=el("select","mxnn-sel mxnn-dd"),o0=el("option","",ph||"Bitte wählen …");o0.value="";if(ph!==false)s.appendChild(o0);liste.forEach(function(x){var o=el("option","",x[1]);o.value=x[0];s.appendChild(o)});s.value=sel[0]||"";s.onchange=function(){sel.length=0;if(s.value)sel.push(s.value);if(cb)cb()};return s};
 var dm=function(liste,sel,ph){var w=el("div","mxnn-dm"),s=el("select","mxnn-sel mxnn-dd"),ch=el("div","mxnn-ch"),nm={};liste.forEach(function(x){nm[x[0]]=x[1]});
  var bau=function(){s.innerHTML="";var o0=el("option","",ph||"Auswählen …");o0.value="";s.appendChild(o0);var gp=null,gn="";liste.forEach(function(x){if(sel.indexOf(x[0])<0){var o=el("option","",x[1]);o.value=x[0];if(x[2]){if(x[2]!==gn){gn=x[2];gp=document.createElement("optgroup");gp.label=gn;s.appendChild(gp)}gp.appendChild(o)}else{s.appendChild(o)}}});s.value="";ch.innerHTML="";sel.forEach(function(v){var b=btn("mxnn-chip on",(nm[v]||v)+" ✕");b.onclick=function(){sel.splice(sel.indexOf(v),1);bau()};ch.appendChild(b)});ch.hidden=!sel.length};
  s.onchange=function(){if(s.value)sel.push(s.value);bau()};bau();w.appendChild(s);w.appendChild(ch);return w};
 // Gefühle im Traum tippen (seit 1.538.0): Wörter der Liste werden wie bisher als Schlagwort gespeichert, alles andere im Feld „Gefühl in deinen Worten“
 var gfTipp=function(gf,ewI){var nm={},by={},w=el("div",""),sel;(C.gf||[]).forEach(function(x){nm[x[0]]=x[1];by[String(x[1]).toLowerCase()]=x[0]});sel=gf.map(function(k){return nm[k]||k});
  String(ewI.value||"").split(",").forEach(function(t){t=t.trim();if(t&&sel.indexOf(t)<0)sel.push(t)});
  window.mxTipp(w,{art:"gf",max:12,sel:sel,chg:function(v,cb){var fr=[];gf.length=0;v.forEach(function(q){var k=by[String(q).toLowerCase()];if(k){if(gf.indexOf(k)<0)gf.push(k)}else fr.push(q)});ewI.value=fr.join(", ").slice(0,300);cb(0)}});return w};
 var traumForm2=function(d,w0,a0){var neu=!d,B=blatt(neu?"Traum eintragen":(d.nichts?"Doch etwas erinnert?":"Traum bearbeiten"),neu?"Ein Wort genügt. Alles Weitere ist freiwillig.":d.voll+(d.nichts?" · bisher: Nichts erinnert":"")),bd=B.bd;B.m.classList.add("mxnn-breit");
  var fTitel=function(){var a=art[0]||"traum",w=wn[0]||"nacht",k=a.indexOf("astral")===0?1:(a==="klar"?2:(a==="praeluzid"?3:(a==="hypno"||w.indexOf("hyp")===0?4:0))),t=["Traum","Astralreise","Klartraum","Präluziden Traum","Hypnagoges Erlebnis"][k],dein=["Dein Traum","Deine Astralreise","Dein Klartraum","Dein präluzider Traum","Dein hypnagoges Erlebnis"][k];
   if(neu){var b=B.m.querySelector(".mxnn-sk b");if(b)b.textContent=t+" eintragen"}
   var gt=B.m.querySelector(".mxnn-t2 .mxnn-bt");if(gt)gt.textContent="📓 "+dein;
   [].forEach.call(B.m.querySelectorAll(".mxnn-t2 .mxnn-lb3"),function(l){if(l.textContent==="Traumtext"||l.textContent==="Beschreibung")l.textContent=(k===0||k===2||k===3)?"Traumtext":"Beschreibung"});
   try{ti.placeholder=k===0?"Titel für diesen Traum (freiwillig)":"Titel (freiwillig)"}catch(e){}};
  var tg=["heute"],wn=[neu?(w0||"nacht"):(d.wann||"nacht")],art=[neu?(a0||"traum"):(d.nichts?"traum":d.art)],kl=neu?0:d.kl,inz=neu?0:(d.int||0),gf=neu?[]:d.gf.slice(),bi=neu?[]:d.bi.slice(),si=neu?[]:(d.si||[]).slice(),tz=neu?[]:d.tz.slice(),or=neu?[]:d.orte.slice(),pe=neu?[]:d.personen.slice(),
   fig=neu||!d.fig?[]:[d.fig],pr=neu?[]:(d.pr||[]).slice(),tk=neu||!d.tk?[]:[d.tk],slv={},tei=(neu?(C.tei||[-1,-1]):(d.tei||[-1,-1])).slice(),es0=neu?"":(d.ess||""),es2=es0&&(C.ess||[]).indexOf(es0)>-1?[es0]:[],SEC="traum",er=el("p","mxnn-je",""),pw=el("div",""),ag=null;er.hidden=true;
  (C.sl||[]).forEach(function(a){slv[a[0]]=neu||!d.sl||!d.sl[a[0]]?[]:[d.sl[a[0]]]});
  // Felder bleiben beim Wechsel der Bereiche stehen
  var inp=function(ph,max,v,al){var i=el("input","mxnn-in");i.type="text";i.maxLength=max;i.placeholder=ph;i.setAttribute("aria-label",al||ph);i.value=v||"";return i};
  var ti=inp("Titel für diesen Traum (freiwillig)",80,neu?"":d.titel),esI=inp((C.ess||[]).length?"oder eine andere Essenz":"Name der Essenz",80,es0&&!es2.length?es0:""),di=el("input","mxnn-in"),uhrI=el("input","mxnn-in"),zfI=el("textarea","mxnn-ta"),sq=[],sqw=el("div","mxnn-sqw"),hj=new Date();
  di.type="date";di.setAttribute("aria-label","Datum");di.max=hj.getFullYear()+"-"+("0"+(hj.getMonth()+1)).slice(-2)+"-"+("0"+hj.getDate()).slice(-2);di.value=neu?hj.getFullYear()+"-"+("0"+(hj.getMonth()+1)).slice(-2)+"-"+("0"+hj.getDate()).slice(-2):d.tag;var heute0=di.value;uhrI.type="time";
  // Schlaf dieser Nacht: was in Logbuch oder Mein Tag schon steht, ist vorausgefüllt; gespeichert wird nur, was hier geändert wird
  var sl0={},slPre=function(){(C.sl||[]).forEach(function(a){var k=a[0],w=slv[k]=slv[k]||[];if(!neu){sl0[k]=w[0]||"";return}if((w[0]||"")!==(sl0[k]||""))return;var s=wn[0]==="nacht"?((H.slt||{})[di.value]||[]):[],v=k==="dauer"?s[0]:(k==="erholt"?s[1]:"");w.length=0;if(v)w.push(v);sl0[k]=v||""})};slPre();uhrI.setAttribute("aria-label","Uhrzeit");if(!neu)uhrI.value=d.uhr||"";
  zfI.maxLength=400;zfI.style.minHeight="64px";zfI.placeholder="Verrückte Zeichen in deinen Worten, zum Beispiel: Ich konnte fliegen und fand es normal.";zfI.value=neu?"":(d.zfrei||"");
  var EW=[["bilder","Bilder"],["duft","Düfte"],["ton","Geräusche"],["gefuehl","Gefühl"]].map(function(a){return [a[0],a[1],inp(a[1],300,neu?"":((d.ew||{})[a[0]]||""),a[1]+" in deinen Worten")]});
  var initT=neu?[""]:(/^Sequenz 1:/.test(d.text||"")?(d.text||"").split(/(?:^|\n\n)Sequenz \d+:\s*/).filter(function(x){return x.trim()}):[d.text||""]);if(!initT.length)initT=[""];
  var sqBau=function(){sqw.innerHTML="";sq.forEach(function(t,ix){if(sq.length>1)sqw.appendChild(el("p","mxnn-lb3","Sequenz "+(ix+1)));sqw.appendChild(t)})},sqAdd=function(v){var t=el("textarea","mxnn-ta");t.maxLength=5000;t.placeholder="Bilder, Gefühle, einzelne Worte …";t.value=v||"";t.style.overflow="hidden";var gr=function(){if(!t.offsetParent)return;t.style.height="auto";if(t.scrollHeight>40)t.style.height=(t.scrollHeight+2)+"px"};t.addEventListener("input",gr);t.mxGr=gr;sq.push(t);sqBau();setTimeout(gr,30);setTimeout(gr,300);return t};
  initT.forEach(function(v){sqAdd(v)});
  var SECS=[["traum","✍️","Traum","#a9822f"],["gef","💜","Gefühle & Bilder","#9a4a6e"],["orte","🗺️","Zeichen & Orte","#4a5fb0"],["schlaf","😴","Schlaf & mehr","#2f8a8a"]],wrapAll=el("div","mxnn-fa mxnn-fm"),nav=el("div","mxnn-fn"),cont=el("div","mxnn-fcn"),navB={},secs={},zeig=null;wrapAll.appendChild(nav);wrapAll.appendChild(cont);
  var grp=function(c,titel,kls){var g=el("div","mxnn-fc"+(kls?" "+kls:""));g.appendChild(el("p","mxnn-bt",titel));c.appendChild(g);return g},lab=function(g,t){g.appendChild(el("p","mxnn-lb3",t))};
  var stand=function(k){var n=0,v=function(x){return x?1:0};
   if(k==="traum")return sq.some(function(t){return t.value.trim()})?"✓ notiert":"offen";
   if(k==="gef"){n=v(kl)+v(inz)+gf.length+bi.length+si.length;EW.forEach(function(a){n+=v(a[2].value.trim())})}
   else if(k==="orte")n=tz.length+v(zfI.value.trim())+or.length+pe.length+fig.length;
   else{(C.sl||[]).forEach(function(a){n+=(slv[a[0]]||[]).length});n+=v(uhrI.value)}
   return n?(n===1?"1 Angabe":n+" Angaben"):"freiwillig"};
  var kopf=function(k){var o=secs[k];if(o){var st=stand(k);var sm=o.h.querySelector("small");if(sm)sm.textContent=st;var nb=navB[k];if(nb){nb.s.textContent=st;nb.b.className=nb.b.className.replace(/ fil\b/g,"")+((st==="offen"||st==="freiwillig")?"":" fil")}}};
  var protoBau=function(){pw.innerHTML="";var a=art[0]||"",ty=(a==="astral"||a==="astral_v")?"astral":((a.indexOf("hypno")===0||(wn[0]||"").indexOf("hyp")===0)?"hypno":"");if(!ty)return;
   var bx2=el("div","mxnn-bl mxnn-prb"),li=(C.pr||{})[ty]||[],da={},i;bx2.style.setProperty("--c",ty==="astral"?"#c2417d":"#0e8aa8");li.forEach(function(q){da[q[0]]=1});for(i=pr.length-1;i>=0;i--){if(!da[pr[i]])pr.splice(i,1)}
   bx2.appendChild(el("p","mxnn-frage",ty==="astral"?"🌌 Wie weit bist du gekommen?":"🌀 Was ist aufgetaucht?"));bx2.appendChild(dm(li,pr,"Auswählen …"));
   var tl=((C.te||{})[ty]||[]).map(function(t){return [t.id,t.n]}),td={};tl.forEach(function(q){td[q[0]]=1});if(tk.length&&!td[tk[0]])tk.length=0;
   if(tl.length){if(neu&&!tk.length&&X().f===ty&&td[X().tid])tk.push(X().tid);bx2.appendChild(el("p","mxnn-lb","Mit welcher Technik?"));bx2.appendChild(dd(tl,tk))}pw.appendChild(bx2)};
  var bau={
   traum:function(c){var g1=grp(c,"🗓️ Wann und was?","mxnn-t1"),r3=el("div","mxnn-g3 mxnn-wz"),fe=function(t,n){var x=el("div","mxnn-wx");x.appendChild(el("p","mxnn-lb3",t));x.appendChild(n);r3.appendChild(x);return x};
    di.onchange=function(){if(!di.value)di.value=neu?heute0:d.tag;if(neu){slPre();zeig("schlaf")}};fe("Datum",di);
    fe("Art des Erlebnisses",dd([["nacht","🌙 Nacht"],["mittag","☀️ Mittagsschlaf"],["hyp_abend","🌀 Hypnagog abends"],["hyp_mittag","🌀 Hypnagog mittags"]],wn,function(){if(!wn.length)wn.push("nacht");var hy=wn[0].indexOf("hyp")===0;if(hy&&art[0]==="traum")art[0]="hypno";else if(!hy&&art[0]==="hypno")art[0]="traum";if(neu){slPre();zeig("schlaf")}zeig("traum")},false));
    ag=dd((C.arten||[]).map(function(a){return [a[0],a[1]+" "+a[2]]}),art,function(){if(!art.length)art.push("traum");fTitel();protoBau()},false);fe("Was war es?",ag);g1.appendChild(r3);g1.appendChild(pw);protoBau();
    var g2=grp(c,neu?"📓 Dein Traum":"📓 Dein Traum","mxnn-t2"),sb=btn("mxnn-gh","+ Weitere Traumsequenz");if(!neu&&d.nichts){var nh=el("p","","💤 Für diese Nacht stand bisher „Nichts erinnert“. Schreib hier auf, was dir doch eingefallen ist, dann wird daraus dein Traum.");nh.style.cssText="margin:0 0 12px;padding:10px 12px;border-radius:12px;background:#f4ecd8;color:#4b4668;font-size:14px;font-weight:600;line-height:1.4";g2.appendChild(nh)}lab(g2,"Überschrift (freiwillig)");g2.appendChild(ti);lab(g2,"Traumtext");g2.appendChild(sqw);sb.style.width="100%";sb.onclick=function(){var t=sqAdd("");try{t.focus()}catch(e){}};g2.appendChild(sb);},
   gef:function(c){var g=grp(c,"🔆 Wie klar ist die Erinnerung?");g.appendChild(f5(kl,function(v){kl=v}));g.appendChild(f5l("verschwommen","ganz klar"));
    g=grp(c,"💜 Gefühle im Traum");g.appendChild(dm(C.gf||[],gf,"Gefühl auswählen …"));g.appendChild(EW[3][2]);EW[3][2].placeholder="Oder selbst eintragen";lab(g,"Wie stark war das Gefühl?");g.appendChild(f5(inz,function(v){inz=v}));g.appendChild(f5l("kaum","sehr stark"));
    g=grp(c,"🖼️ Bilder");g.appendChild(EW[0][2]);EW[0][2].placeholder="Bilder in deinen Worten";
    g=grp(c,"🌬️ Geruch, Klang, Körper");var eg=el("div","mxnn-g2");eg.style.marginTop="8px";EW[1][2].placeholder="Düfte";EW[2][2].placeholder="Geräusche";eg.appendChild(EW[1][2]);eg.appendChild(EW[2][2]);g.appendChild(eg)},
   orte:function(c){var g=grp(c,"✨ Traumzeichen"),zw=el("div","mxnn-fw");var zbau=function(){zw.innerHTML="";if((C.tz||[]).length)zw.appendChild(dm(paare(C.tz),tz,"Traumzeichen auswählen …"));
     var ez=el("div","mxnn-ez"),zi=inp("Selbst eintragen",60,""),zb=btn("mxnn-gh","+ Neu");ez.style.marginTop="0";zb.onclick=function(){var n=zi.value.trim();if(!n){zi.focus();return}zb.disabled=true;post({o:"zneu",name:n},function(f){zb.disabled=false;if(f){toast(f,1);return}(C.tz||[]).forEach(function(q){if(q.toLowerCase()===n.toLowerCase()&&tz.indexOf(q)<0)tz.push(q)});zbau()})};ez.appendChild(zi);ez.appendChild(zb);zw.appendChild(ez)};
    zbau();g.appendChild(zw);
    [["📍 Orte",or,"Orte, mit Komma getrennt"],["👥 Personen",pe,"Personen, mit Komma getrennt"]].forEach(function(a){var go=grp(c,a[0]),oi=inp(a[2],200,a[1].join(", "));oi.oninput=function(){a[1].length=0;oi.value.split(",").forEach(function(q){q=q.trim();if(q)a[1].push(q)})};go.appendChild(oi)});
    if((C.asp||[]).length){g=grp(c,"🎭 Wer warst du im Traum?");g.appendChild(dd((C.asp||[]).map(function(x){return [x,x.replace(/\s*\(Hauptaspekt\)$/,"")]}),fig))}
    if(!ATL)post({o:"atlas"},function(f){if(!f&&document.body.contains(wrapAll))zeig("orte")})},
   schlaf:function(c){var g,kurz=function(t){return String(t).replace(" aufgewacht","").replace("Keine Unterbrechung","Keine")};
    var fx=function(a){var x=el("div","mxnn-wx");x.appendChild(el("p","mxnn-lb3",a[1]));x.appendChild(dd(a[2].map(function(q){return [q[0],kurz(q[1])]}),slv[a[0]]));return x},sl=C.sl||[],g1=grp(c,"😴 Schlaf"),g2=grp(c,"🌅 Aufwachen"),r1=el("div","mxnn-g2"),r2=el("div","mxnn-g2");sl.forEach(function(a,i){(i<3?r1:r2).appendChild(fx(a))});var ux=el("div","mxnn-wx");ux.appendChild(el("p","mxnn-lb3","Uhrzeit (freiwillig)"));ux.appendChild(uhrI);r2.appendChild(ux);g1.appendChild(r1);g2.appendChild(r2);
}};
  SECS.forEach(function(a){var f=el("div","mxnn-fv mxnn-fv-"+a[0]),h=el("div","mxnn-fh"),bb=el("div","mxnn-fb2 mxnn-fs-"+a[0]);f.style.setProperty("--c",a[3]);h.appendChild(el("i","",a[1]));h.appendChild(el("b","",a[2]));var sm=el("small","");["color","-webkit-text-fill-color"].forEach(function(k){sm.style.setProperty(k,"#f0d78a","important")});sm.style.setProperty("opacity","1","important");h.appendChild(sm);var nb=el("button","mxnn-fnb"),nt=el("span","mxnn-fnt"),ns=el("small","");nb.type="button";nb.appendChild(el("i","",a[1]));nt.appendChild(el("b","",a[2]));nt.appendChild(ns);nb.appendChild(nt);nb.appendChild(el("u",""));nb.onclick=function(){waehle(a[0])};nav.appendChild(nb);navB[a[0]]={b:nb,s:ns};f.appendChild(h);f.appendChild(bb);cont.appendChild(f);secs[a[0]]={s:f,h:h,b:bb}});
  var fb=function(e,c){["color","-webkit-text-fill-color"].forEach(function(x){e.style.setProperty(x,c,"important")})},waehle=function(k){SECS.forEach(function(q){var o=secs[q[0]],nb=navB[q[0]].b,an=q[0]===k;var cc=an?"#1a1405":"#f0d78a";fb(nb,cc);fb(nb.querySelector("b"),cc);fb(nb.querySelector("small"),cc);o.s.className=o.s.className.replace(/ zu\b/g,"")+(an?"":" zu");nb.className=nb.className.replace(/ on\b/g,"")+(an?" on":"")})};waehle("traum");
  zeig=function(k){var li=k?[k]:SECS.map(function(q){return q[0]});li.forEach(function(x){var o=secs[x];o.b.innerHTML="";bau[x](o.b);kopf(x)});if(!k||k==="traum")fTitel()};
  var kopfAlle=function(){SECS.forEach(function(q){kopf(q[0])})};bd.addEventListener("input",kopfAlle);bd.addEventListener("click",function(){setTimeout(kopfAlle,40)});
  bd.appendChild(wrapAll);bd.appendChild(er);zeig();
  var ok=btn("mxnn-pr","Speichern");
  if(neu){var ni=btn("mxnn-gh","Nichts erinnert");B.fu.appendChild(ni);ni.onclick=function(){ni.disabled=true;sav({o:"tsave",id:0,tag:(di.value&&di.value!==heute0?di.value:"heute"),wann:wn[0],text:"",nichts:1,uhr:uhrI.value||""},function(f){ni.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})}}else B.fu.className="mxnn-sf ein";
  B.fu.appendChild(ok);
  ok.onclick=function(){var pt=sq.map(function(t){return t.value.trim()}).filter(function(x){return x}),p={o:"tsave",id:neu?0:d.id,text:pt.length>1?pt.map(function(t,i){return "Sequenz "+(i+1)+": "+t}).join("\n\n"):(pt[0]||""),seq:pt};if(art[0])p.art=art[0];
   if(neu){tg[0]=di.value&&di.value!==heute0?di.value:"heute";p.tag=tg[0];p.wann=wn[0];if(uhrI.value)p.uhr=uhrI.value}else{p.wada=1;p.tag=di.value||d.tag;p.wann=wn[0]||d.wann;p.uhr=uhrI.value||""}
   p.kl=kl;p.titel=ti.value.trim();p.tgda=1;p.gf=gf;p.bi=bi;p.sida=1;p.si=si;p.tzda=1;p.tz=tz;p.zfrei=zfI.value.trim();p.orte=or.join(", ");p.personen=pe.join(", ");p.fig=fig[0]||"";p.intens=inz;EW.forEach(function(a){p["e_"+a[0]]=a[2].value.trim()});
   p.slda=1;p.sldc=1;p.slc=[];(C.sl||[]).forEach(function(a){var v=(slv[a[0]]||[])[0]||"";p["sl["+a[0]+"]"]=v;if(v!==(sl0[a[0]]||""))p.slc.push(a[0])});p.essenz=neu?"":(es0||"");if(tei[0]>-1||tei[1]>-1){p.teda=1;if(tei[0]>0)p.alma=1;if(tei[1]>0)p.luna=1}p.prda=1;p.pr=pr;p.tk=tk[0]||"";
   if(!p.text&&!(d&&d.nichts)){er.textContent="Bitte schreib kurz auf, was du noch weißt.";er.hidden=false;try{sq[0].focus()}catch(e){}return}
   ok.disabled=true;sav(p,function(f,r){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}if(neu&&r&&r.id&&tg[0]==="heute")nach=r.id;B.zu();zeichne()})};
  if(neu)setTimeout(function(){try{sq[0].focus()}catch(e){}},60)};

 // Traum eintragen oder bearbeiten (bisherige Ansicht)
 var traumForm=function(d,w0,a0){if(C.v2){traumForm2(d,w0,a0);return}var neu=!d,B=blatt(neu?"Traum eintragen":(d.nichts?"Doch etwas erinnert?":"Traum bearbeiten"),neu?"Ein Wort genügt.":d.voll+(d.nichts?" · bisher: Nichts erinnert":"")),bd=B.bd,tg=["heute"],wn=[neu?(w0||"nacht"):(d.wann||"nacht")],art=[neu?"traum":d.art],kl=neu?0:d.kl,gf=neu?[]:d.gf.slice(),bi=neu?[]:d.bi.slice(),tz=neu?[]:d.tz.slice(),
   or=neu?[]:d.orte.slice(),pe=neu?[]:d.personen.slice(),fig=neu||!d.fig?[]:[d.fig],er=el("p","mxnn-je",""),mehrAuf=!neu&&!d.nichts,beruehrt=!neu,ag=null;er.hidden=true;
  // Alle Angaben (neue Ansicht): Gefühlsstärke, Sinne, eigene Worte, Schlaf, Essenz, Teilen, dazu das Protokoll für Astral und Hypnagog
  var V2=!!C.v2,edW=!neu&&V2&&!d.nichts,inz=neu?0:(d.int||0),si=neu?[]:(d.si||[]).slice(),pr=neu?[]:(d.pr||[]).slice(),tk=neu||!d.tk?[]:[d.tk],slv={},tei=(neu?(C.tei||[-1,-1]):(d.tei||[-1,-1])).slice(),pw=el("div",""),protoBau=function(){};
  (C.sl||[]).forEach(function(a){slv[a[0]]=neu||!d.sl||!d.sl[a[0]]?[]:[d.sl[a[0]]]});var es0=neu?"":(d.ess||""),es2=es0&&(C.ess||[]).indexOf(es0)>-1?[es0]:[],esI=el("input","mxnn-in"),zfI=el("textarea","mxnn-ta");
  esI.type="text";esI.maxLength=80;esI.placeholder=(C.ess||[]).length?"oder eine andere Essenz":"Name der Essenz";esI.value=es0&&!es2.length?es0:"";zfI.maxLength=400;zfI.style.cssText="min-height:64px;margin-top:8px";zfI.placeholder="Verrückte Zeichen in deinen Worten, zum Beispiel: Ich konnte fliegen und fand es normal.";zfI.value=neu?"":(d.zfrei||"");
  var EW=[["bilder","Bilder"],["duft","Düfte"],["ton","Geräusche"],["gefuehl","Gefühl"]].map(function(a){var i=el("input","mxnn-in");i.type="text";i.maxLength=300;i.placeholder=a[1];i.setAttribute("aria-label",a[1]+" in deinen Worten");i.value=neu?"":((d.ew||{})[a[0]]||"");return [a[0],a[1],i]});
  var uhrI=el("input","mxnn-in"),sq=[],sqw=el("div",""),initT=neu?[""]:(/^Sequenz 1:/.test(d.text||"")?(d.text||"").split(/(?:^|\n\n)Sequenz \d+:\s*/).filter(function(x){return x.trim()}):[d.text||""]);if(!initT.length)initT=[""];
  var g1=null,di=el("input","mxnn-in");di.type="date";if(neu||edW){bd.appendChild(el("p","mxnn-lb","Wann war es?"));if(neu){g1=wahl([["heute","Heute"],["gestern","Gestern"]],tg,false);bd.appendChild(g1);di.style.marginTop="8px"}else di.value=d.tag;di.setAttribute("aria-label","Anderes Datum");var hj=new Date();di.max=hj.getFullYear()+"-"+("0"+(hj.getMonth()+1)).slice(-2)+"-"+("0"+hj.getDate()).slice(-2);
   if(g1)alle(g1,"button",function(b){var alt=b.onclick;b.onclick=function(){alt();di.value="";if(!tg.length){tg.push(b.getAttribute("data-v"));b.classList.add("on")}}});
   di.onchange=function(){if(!neu){if(!di.value)di.value=d.tag;return}if(di.value){tg.length=0;tg.push(di.value);alle(g1,"button",function(y){y.classList.remove("on")})}else{tg.length=0;tg.push("heute");alle(g1,"[data-v]",function(y){y.classList.toggle("on",y.getAttribute("data-v")==="heute")})}};bd.appendChild(di);
   var g2=wahl([["nacht","🌙 Nacht"],["mittag","☀️ Mittagsschlaf"],["hyp_abend","🌀 Hypnagog abends"],["hyp_mittag","🌀 Hypnagog mittags"]],wn,false);g2.style.marginTop="8px";bd.appendChild(g2);alle(g2,"button",function(b){var alt=b.onclick;b.onclick=function(){alt();if(!wn.length){wn.push(b.getAttribute("data-v"));b.classList.add("on")}
    var hy=wn[0].indexOf("hyp")===0,soll=hy&&art[0]==="traum"?"hypno":(!hy&&art[0]==="hypno"?"traum":"");if(soll){art[0]=soll;alle(ag,"[data-v]",function(y){y.classList.toggle("on",y.getAttribute("data-v")===soll)})}protoBau()}});
   bd.appendChild(el("p","mxnn-lb","Uhrzeit (freiwillig)"));uhrI.type="time";if(edW)uhrI.value=d.uhr||"";bd.appendChild(uhrI)}
  var ti=el("input","mxnn-in");ti.type="text";ti.maxLength=80;ti.placeholder="Überschrift für diesen Traum";ti.setAttribute("aria-label","Überschrift (freiwillig)");ti.value=neu?"":d.titel;bd.appendChild(el("p","mxnn-lb","Überschrift (freiwillig)"));bd.appendChild(ti);
  bd.appendChild(el("p","mxnn-lb",neu?"Traumtext":"Dein Traum"));bd.appendChild(sqw);
  var sqBau=function(){sqw.innerHTML="";sq.forEach(function(t,ix){var w=el("div","");if(sq.length>1)w.appendChild(el("p","mxnn-lb","Sequenz "+(ix+1)));w.appendChild(t);sqw.appendChild(w)})},sqAdd=function(v){var t=el("textarea","mxnn-ta");t.maxLength=5000;t.placeholder="Bilder, Gefühle, einzelne Worte …";t.value=v||"";t.style.overflow="hidden";var gr=function(){if(!t.offsetParent)return;t.style.height="auto";if(t.scrollHeight>40)t.style.height=(t.scrollHeight+2)+"px"};t.addEventListener("input",gr);t.mxGr=gr;sq.push(t);sqBau();setTimeout(gr,30);setTimeout(gr,300);return t};
  initT.forEach(function(v){sqAdd(v)});var ta=sq[0];var sb=btn("mxnn-gh","+ Weitere Traumsequenz");sb.style.cssText="margin-top:8px;width:100%";sb.onclick=function(){var t=sqAdd("");try{t.focus()}catch(e){}};bd.appendChild(sb);
  bd.appendChild(el("p","mxnn-lb","Was war es?"));ag=wahl((C.arten||[]).map(function(a){return [a[0],a[1]+" "+a[2]]}),art,false,0,function(){protoBau()});bd.appendChild(ag);bd.appendChild(pw);
  protoBau=function(){pw.innerHTML="";if(!V2)return;var a=art[0]||"",ty=(a==="astral"||a==="astral_v")?"astral":((a.indexOf("hypno")===0||(wn[0]||"").indexOf("hyp")===0)?"hypno":"");if(!ty)return;
   var bx=el("div","mxnn-bl mxnn-prb"),li=(C.pr||{})[ty]||[],da={},i;bx.style.setProperty("--c",ty==="astral"?"#c2417d":"#0e8aa8");li.forEach(function(q){da[q[0]]=1});for(i=pr.length-1;i>=0;i--){if(!da[pr[i]])pr.splice(i,1)}
   bx.appendChild(el("p","mxnn-frage",ty==="astral"?"🌌 Wie weit bist du gekommen?":"🌀 Was ist aufgetaucht?"));bx.appendChild(wahl(li,pr,true));
   var tl=((C.te||{})[ty]||[]).map(function(t){return [t.id,t.n]}),td={};tl.forEach(function(q){td[q[0]]=1});if(tk.length&&!td[tk[0]])tk.length=0;
   if(tl.length){if(neu&&!tk.length&&X().f===ty&&td[X().tid])tk.push(X().tid);bx.appendChild(el("p","mxnn-lb","Mit welcher Technik?"));bx.appendChild(wahl(tl,tk,false,4))}pw.appendChild(bx)};protoBau();
  var mb=btn("mxnn-gh",V2?"Alle Angaben ▾":"Mehr dazu ▾"),mw=el("div","");mb.style.cssText="margin-top:14px;width:100%";mw.hidden=!mehrAuf;mb.hidden=mehrAuf;bd.appendChild(mb);bd.appendChild(mw);
  var bauMehr=function(){mw.innerHTML="";
   mw.appendChild(el("p","mxnn-lb","Wie klar ist die Erinnerung?"));mw.appendChild(f5(kl,function(v){kl=v}));mw.appendChild(f5l("verschwommen","ganz klar"));
   mw.appendChild(el("p","mxnn-lb","Gefühle im Traum"));mw.appendChild(wahl(C.gf||[],gf,true));
   if(V2){mw.appendChild(el("p","mxnn-lb","Wie stark war das Gefühl?"));mw.appendChild(f5(inz,function(v){inz=v}));mw.appendChild(f5l("kaum","sehr stark"))}
   mw.appendChild(el("p","mxnn-lb","Bilder"));mw.appendChild(wahl(C.bi||[],bi,true,6));
   if(V2&&(C.si||[]).length){mw.appendChild(el("p","mxnn-lb","Geruch, Klang, Körper"));mw.appendChild(wahl(C.si,si,true,6))}
   mw.appendChild(el("p","mxnn-lb","Traumzeichen"));var zw=el("div","");var zbau=function(){zw.innerHTML="";if((C.tz||[]).length)zw.appendChild(wahl(paare(C.tz),tz,true,8));
    var ez=el("div","mxnn-ez"),zi=el("input","mxnn-in"),zb=btn("mxnn-gh","+ Neu");zi.type="text";zi.maxLength=60;zi.placeholder="Neues Traumzeichen";if(!(C.tz||[]).length)ez.style.marginTop="0";
    zb.onclick=function(){var n=zi.value.trim();if(!n){zi.focus();return}zb.disabled=true;post({o:"zneu",name:n},function(f,r){zb.disabled=false;if(f){toast(f,1);return}(C.tz||[]).forEach(function(q){if(q.toLowerCase()===n.toLowerCase()&&tz.indexOf(q)<0)tz.push(q)});zbau()})};ez.appendChild(zi);ez.appendChild(zb);zw.appendChild(ez)};zbau();mw.appendChild(zw);if(V2)mw.appendChild(zfI);
   [["Orte",or,"orte","Neuer Ort"],["Personen",pe,"personen","Neue Person"]].forEach(function(a){mw.appendChild(el("p","mxnn-lb",a[0]));var ow=el("div","");
    var obau=function(){ow.innerHTML="";var li=[],da={};((ATL||{})[a[2]]||[]).forEach(function(q){li.push(q[0]);da[q[0].toLowerCase()]=1});a[1].forEach(function(q){if(!da[q.toLowerCase()]){li.push(q);da[q.toLowerCase()]=1}});if(li.length)ow.appendChild(wahl(paare(li),a[1],true,8));
     var ez=el("div","mxnn-ez"),oi=el("input","mxnn-in"),ob=btn("mxnn-gh","+ Dazu");oi.type="text";oi.maxLength=40;oi.placeholder=a[3];if(!li.length)ez.style.marginTop="0";
     ob.onclick=function(){var n=oi.value.trim();if(!n){oi.focus();return}var schon=false;a[1].forEach(function(q){if(q.toLowerCase()===n.toLowerCase())schon=true});if(!schon)a[1].push(n);obau()};ez.appendChild(oi);ez.appendChild(ob);ow.appendChild(ez)};
    a.push(obau);obau();mw.appendChild(ow)});
   if((C.asp||[]).length){mw.appendChild(el("p","mxnn-lb","Wer warst du im Traum? (Aspekt)"));mw.appendChild(wahl((C.asp||[]).map(function(x){return [x,x.replace(/\s*\(Hauptaspekt\)$/,"")]}),fig,false,8))}
   if(V2){mw.appendChild(el("p","mxnn-lb","In deinen Worten"));var eg=el("div","mxnn-g2");EW.forEach(function(a){eg.appendChild(a[2])});mw.appendChild(eg);
    if((C.sl||[]).length){mw.appendChild(el("p","mxnn-lb","😴 Schlaf"));C.sl.forEach(function(a){mw.appendChild(el("p","mxnn-lb3",a[1]));mw.appendChild(wahl(a[2],slv[a[0]],false,5))})}
    mw.appendChild(el("p","mxnn-lb","Welche Essenz hast du genutzt?"));if((C.ess||[]).length){mw.appendChild(wahl(paare(C.ess),es2,false,6,function(){if(es2.length)esI.value=""}));esI.style.marginTop="8px"}mw.appendChild(esI);
    if(tei[0]>-1||tei[1]>-1){mw.appendChild(el("p","mxnn-lb","Teilen"));var tw=el("div","mxnn-ch");[[0,"🦋 Mit Alma teilen"],[1,"🌙 Mit Luna teilen"]].forEach(function(a){if(tei[a[0]]<0)return;var c=btn("mxnn-chip"+(tei[a[0]]?" on":""),a[1]);c.onclick=function(){tei[a[0]]=tei[a[0]]?0:1;c.classList.toggle("on",!!tei[a[0]])};tw.appendChild(c)});mw.appendChild(tw)}}};
  bauMehr();if(!ATL)post({o:"atlas"},function(f){if(!f&&document.body.contains(mw))bauMehr()});
  mb.onclick=function(){mw.hidden=false;mb.hidden=true;beruehrt=true};bd.appendChild(er);
  var ok=btn("mxnn-pr","Speichern");
  if(neu){var ni=btn("mxnn-gh","Nichts erinnert");B.fu.appendChild(ni);ni.onclick=function(){ni.disabled=true;sav({o:"tsave",id:0,tag:tg[0],wann:wn[0],text:"",nichts:1,uhr:uhrI.value||""},function(f){ni.disabled=false;if(f){er.textContent=f;er.hidden=false;return}B.zu();zeichne()})}}else B.fu.className="mxnn-sf ein";
  B.fu.appendChild(ok);
  ok.onclick=function(){var pt=sq.map(function(t){return t.value.trim()}).filter(function(x){return x}),p={o:"tsave",id:neu?0:d.id,text:pt.length>1?pt.map(function(t,i){return "Sequenz "+(i+1)+": "+t}).join("\n\n"):(pt[0]||"")};p.seq=pt;if(art[0])p.art=art[0];if(neu){p.tag=tg[0];p.wann=wn[0];if(uhrI.value)p.uhr=uhrI.value}
   if(!neu||ti.value.trim())p.titel=ti.value.trim();
   if(beruehrt||!mw.hidden){p.kl=kl;p.tgda=1;p.gf=gf;p.bi=bi;p.tzda=1;p.tz=tz;p.orte=or.join(", ");p.personen=pe.join(", ");p.fig=fig[0]||"";
    if(V2){p.intens=inz;p.sida=1;p.si=si;p.zfrei=zfI.value.trim();EW.forEach(function(a){p["e_"+a[0]]=a[2].value.trim()});p.slda=1;(C.sl||[]).forEach(function(a){p["sl["+a[0]+"]"]=(slv[a[0]]||[])[0]||""});p.essenz=esI.value.trim()||es2[0]||"";if(tei[0]>-1||tei[1]>-1){p.teda=1;if(tei[0]>0)p.alma=1;if(tei[1]>0)p.luna=1}}}
   if(V2){p.prda=1;p.pr=pr;p.tk=tk[0]||""}if(edW){p.wada=1;p.tag=di.value||d.tag;p.wann=wn[0]||d.wann;p.uhr=uhrI.value||""}
   if(!p.text&&!(d&&d.nichts)){er.textContent="Bitte schreib kurz auf, was du noch weißt.";er.hidden=false;try{ta.focus()}catch(e){}return}
   ok.disabled=true;sav(p,function(f,r){ok.disabled=false;if(f){er.textContent=f;er.hidden=false;return}if(neu&&r&&r.id&&tg[0]==="heute")nach=r.id;B.zu();zeichne()})};
  if(neu)setTimeout(function(){try{ta.focus()}catch(e){}},60)};

 // Abschnitt zum Auf- und Zuklappen
 var sektion=function(k,ic,titel,stat,ok,bau){var s=fc(el("div","mxnn-sek auf")),h=el("div","mxnn-sk2"),l=el("span","");s.setAttribute("data-k",k);h.style.cursor="default";h.appendChild(el("i","",ic));l.appendChild(el("b","",titel));l.appendChild(el("small",ok?"ok":"",stat));h.appendChild(l);h.appendChild(el("em","",""));
  s.appendChild(h);var b=el("div","mxnn-sb2");bau(b);s.appendChild(b);(ZL||P).appendChild(s)};
 var echte=function(){return (H.tr||[]).filter(function(x){return !x.nichts})};

 var morgen=function(b){var tr=H.tr||[];
  if(!tr.length){var bl=el("div","mxnn-bl"),fr=el("p","mxnn-frage","Was ist noch da?"),ta=el("textarea","mxnn-ta"),art=["traum"];fr.appendChild(el("small","","Bleib kurz still liegen. Ein Wort genügt."));bl.appendChild(fr);ta.maxLength=5000;ta.placeholder="Bilder, Gefühle, einzelne Worte …";bl.appendChild(ta);
   var ag=wahl((C.arten||[]).map(function(a){return [a[0],a[1]+" "+a[2]]}),art,false,4);ag.style.marginTop="10px";bl.appendChild(ag);
   var kn=el("div","mxnn-kn2"),ni=btn("mxnn-gh","Nichts erinnert"),ok=btn("mxnn-pr","Speichern");kn.appendChild(ni);kn.appendChild(ok);bl.appendChild(kn);b.appendChild(bl);
   ok.onclick=function(){var t=ta.value.trim();if(!t){toast("Bitte schreib kurz auf, was du noch weißt.",1);ta.focus();return}ok.disabled=true;sav({o:"tsave",id:0,tag:"heute",wann:"nacht",text:t,art:art[0]||"traum"},function(f,r){ok.disabled=false;if(f)return;nach=r&&r.id?r.id:0;zeichne()},1)};
   ni.onclick=function(){ni.disabled=true;sav({o:"tsave",id:0,tag:"heute",wann:"nacht",text:"",nichts:1},function(f){ni.disabled=false;if(!f)zeichne()})}}
  else{if(nach){var ne=null;tr.forEach(function(x){if(x.id===nach)ne=x});if(ne){var nk=el("div","mxnn-nach");nk.appendChild(el("p","ok","✓ Traum gespeichert"));
     if(!ne.kl){nk.appendChild(el("p","mxnn-frage","Wie klar ist die Erinnerung?"));nk.appendChild(f5(0,function(v){sav({o:"tsave",id:ne.id,kl:v},function(f){if(!f)zeichne()})}));nk.appendChild(f5l("verschwommen","ganz klar"))}
     var md=btn("mxnn-gh","Mehr dazu");md.style.cssText="margin-top:10px;width:100%";md.onclick=function(){traumBlatt(ne.id,1)};nk.appendChild(md);b.appendChild(nk)}}
   var li=el("div","mxnn-liste");tr.forEach(function(x){li.appendChild(zeile(x,1))});b.appendChild(li);
   var nb=btn("mxnn-gh",echte().length?"+ Noch ein Traum":"Doch etwas da? Traum eintragen");nb.style.cssText="margin-top:10px;width:100%";nb.onclick=function(){if(echte().length)traumForm(null);else traumBlatt(tr[0].id,1)};b.appendChild(nb)}
  if(H.vi){var v=el("div","mxnn-vi");v.appendChild(el("small","","Deine Intention von gestern"));v.appendChild(el("b","","„"+H.vi.text+"“"));v.appendChild(el("p","mxnn-frage","Hat sie gewirkt?"));var g=el("div","mxnn-g3");
   [[2,"Ja"],[1,"Ein wenig"],[0,"Nein"]].forEach(function(a){var o=btn("mxnn-opt"+(H.wirk===a[0]?" on":""),a[1]);o.onclick=function(){sav({o:"wirk",v:H.wirk===a[0]?-1:a[0]},function(f){if(!f)zeichne()},1)};g.appendChild(o)});v.appendChild(g);b.appendChild(v)}
  intKarte(b)};

 var zeichenBlatt=function(){var sh=blatt("✨ Meine Zeichen","Ein Wort oder eine kurze Wendung, das dir in Träumen und im Alltag begegnet",function(){zeichne()});
  var bau=function(){sh.bd.innerHTML="";var l=H.zl||[];
   if(!l.length)sh.bd.appendChild(el("p","mxnn-info","Noch keins angelegt. Schreib unten dein erstes Zeichen auf, zum Beispiel „Wasser“."));
   else{var fw=el("div","mxnn-ch");l.forEach(function(n){var c=btn("mxnn-chip on",n+"  ✕");c.setAttribute("aria-label",n+" entfernen");c.onclick=function(){c.disabled=true;sav({o:"zdel",name:n},function(f){c.disabled=false;if(!f)bau()},1)};fw.appendChild(c)});sh.bd.appendChild(fw);sh.bd.appendChild(el("p","mxnn-info","Tippe ein Zeichen an, um es zu entfernen."))}
   var ez=el("div","mxnn-ez"),zi=el("input","mxnn-in"),zb=btn("mxnn-pr","+ Neu");zi.type="text";zi.maxLength=40;zi.placeholder="Neues Zeichen";
   zb.onclick=function(){var n=zi.value.trim();if(!n){zi.focus();return}zb.disabled=true;sav({o:"zneu",name:n},function(f){zb.disabled=false;if(!f)bau()})};ez.appendChild(zi);ez.appendChild(zb);sh.bd.appendChild(ez)};
  bau();var fx=btn("mxnn-gh","Fertig");fx.style.width="100%";fx.onclick=sh.zu;sh.fu.appendChild(fx)};
 var tagT=function(b){var z=el("div","mxnn-bl mxnn-zt");z.appendChild(el("p","mxnn-lb2","✨ Zeichen des Tages"));
  if(H.zt){z.appendChild(el("b","",H.zt.n));z.appendChild(el("small","",H.zt.b||"Siehst du es heute, mach einen Reality Check."))}
  else{z.appendChild(el("small","","Was taucht in deinen Träumen immer wieder auf? Leg dein erstes Traumzeichen an."));var ez=el("div","mxnn-ez"),zi=el("input","mxnn-in"),zb=btn("mxnn-pr","Anlegen");zi.type="text";zi.maxLength=60;zi.placeholder="Zum Beispiel: Wasser";
   zb.onclick=function(){var n=zi.value.trim();if(!n){zi.focus();return}zb.disabled=true;sav({o:"zneu",name:n},function(f){zb.disabled=false;if(!f)zeichne()})};ez.appendChild(zi);ez.appendChild(zb);z.appendChild(ez)}
  b.appendChild(z);
  if(H.rc){var r=btn("mxnn-plus",""),rm=el("span","");r.style.marginTop="12px";r.appendChild(el("i","","+1"));rm.appendChild(el("b","","Reality Check"));rm.appendChild(el("small","","heute "+H.rc.heute+" · 7 Tage "+H.rc.woche));r.appendChild(rm);
   r.onclick=function(){r.disabled=true;var f=new FormData();f.append("action","mxz_plus");f.append("mxz_fe","1");f.append("z","reality");f.append("art","a");f.append("ajax","1");f.append("_wpnonce",C.zn);
    fetch(C.zp,{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){r.disabled=false;if(j&&j.success&&j.data){H.rc={heute:j.data.heute,woche:j.data.woche};WEG=null;toast("✓ Gezählt");zeichne();try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:"reality",n:j.data.heute}}))}catch(zx){}}else toast("Das hat leider nicht geklappt. Bitte noch einmal tippen.",1)}).catch(function(){r.disabled=false;toast("Keine Verbindung. Bitte versuch es gleich noch einmal.",1)})};b.appendChild(r)}
  if(H.int&&H.iw>-1){var w=btn("mxnn-plus"+(H.iw>=C.iwz?" voll":""),""),wm=el("span","");w.style.marginTop="10px";w.appendChild(el("i","",H.iw>=C.iwz?"✓":"+1"));wm.appendChild(el("b","","Intention wiederholen"));wm.appendChild(el("small","",H.iw+" von "+C.iwz+" · „"+H.int.text+"“"));w.appendChild(wm);
   w.onclick=function(){w.disabled=true;sav({o:"iw"},function(f){w.disabled=false;if(!f){zeichne();try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:"int",n:H.iw}}))}catch(zx){}}},1)};b.appendChild(w)}};

 var uhr=function(m){m=((m%1440)+1440)%1440;var h=Math.floor(m/60),mi=Math.round(m%60);return (h<10?"0":"")+h+":"+(mi<10?"0":"")+mi};
 var vorsch=false;
 // Intention: zeigt die gesetzte Intention oder fragt zuerst per Auswahlliste, wofür sie ist (Klartraum, Astralreise …), dann den eigenen Satz. Vorschläge sind eingeklappt.
 var intKarte=function(b){var ik=el("div","mxnn-vi");ik.style.marginTop="2px";
  if(H.int&&!intEdit){ik.appendChild(el("small","","Deine Intention für heute und die Nacht"));ik.appendChild(el("b","","„"+H.int.text+"“"));var ae=btn("mxnn-gh","Ändern");ae.style.width="100%";ae.onclick=function(){intEdit=true;intArt=H.int.art;zeichne()};ik.appendChild(ae);b.appendChild(ik)}
  else{var bl=el("div","mxnn-bl");bl.style.marginTop="2px";var fr=el("p","mxnn-frage","Wofür ist deine Intention?");fr.appendChild(el("small","","Setz sie morgens und wiederhole sie tagsüber 10 Mal. So bleibst du dran."));bl.appendChild(fr);
   var se=el("select","mxnn-sel"),o0=el("option","","Bitte wählen …");o0.value="";se.appendChild(o0);(C.vt||[]).forEach(function(a){var o=el("option","",a[1]);o.value=a[0];if(intArt===a[0])o.selected=true;se.appendChild(o)});se.onchange=function(){intArt=se.value;zeichne()};bl.appendChild(se);
   if(intArt){var sv=function(t,bt){if(bt)bt.disabled=true;sav({o:"int",vart:intArt,vtext:t},function(f){if(bt)bt.disabled=false;if(f)return;intEdit=false;zeichne()})};
    var ez=el("div","mxnn-ez"),ii=el("input","mxnn-in"),ib=btn("mxnn-pr","Speichern");ez.style.marginTop="10px";ii.type="text";ii.maxLength=400;ii.placeholder="Dein Satz, zum Beispiel: Ich erinnere mich an meine Träume";if(H.int&&H.int.art===intArt)ii.value=H.int.text;
    ib.onclick=function(){var t=ii.value.trim();if(!t){ii.focus();return}sv(t,ib)};ez.appendChild(ii);ez.appendChild(ib);bl.appendChild(ez);
    var vb=btn("mxnn-gh",vorsch?"Vorschläge ausblenden":"💡 Vorschläge zeigen");vb.style.cssText="margin-top:10px;width:100%";vb.onclick=function(){vorsch=!vorsch;zeichne()};bl.appendChild(vb);
    if(vorsch){var sw=el("div","mxnn-liste"),da={};sw.style.marginTop="10px";var satz=function(t){if(da[t])return;da[t]=1;var s=btn("mxnn-opt",t);s.style.cssText="text-align:left;padding:10px 14px;font-weight:700";s.onclick=function(){sv(t,s)};sw.appendChild(s)};
     (C.zul||[]).forEach(function(q){if(q[0]===intArt)satz(q[1])});((C.sae||{})[intArt]||[]).forEach(satz);bl.appendChild(sw)}}
   if(H.int){var ab=btn("mxnn-gh","Abbrechen");ab.style.cssText="margin-top:10px;width:100%";ab.onclick=function(){intEdit=false;zeichne()};bl.appendChild(ab)}b.appendChild(bl)}};
 var abend=function(b){intKarte(b);
  var wk=el("div","mxnn-bl"),bz=[H.bett||"23:00"],zeiten=["21:30","22:00","22:30","23:00","23:30","00:00","00:30","01:00","01:30","02:00","02:30","03:00"],wz=el("div","mxnn-wz");wk.appendChild(el("p","mxnn-frage","⏰ Wann gehst du ins Bett?"));
  var wzbau=function(){wz.innerHTML="";var p=(bz[0]||"23:00").split(":"),m=parseInt(p[0],10)*60+parseInt(p[1],10)+15;[[4.5,"3 Zyklen"],[6,"4 Zyklen"],[7.5,"5 Zyklen"]].forEach(function(x){var d=el("div","");d.appendChild(el("b","",uhr(m+x[0]*60)));d.appendChild(el("small","",x[1]));wz.appendChild(d)})};
  var g=el("div","mxnn-g33");zeiten.forEach(function(t){var o=btn("mxnn-opt"+(bz[0]===t?" on":""),t);o.onclick=function(){bz[0]=t;H.bett=t;alle(g,"button",function(y){y.classList.toggle("on",y===o)});wzbau();post({o:"bett",v:t},function(){})};g.appendChild(o)});
  wk.appendChild(g);wk.appendChild(el("p","mxnn-lb","Wecker fürs Traumfenster"));wzbau();wk.appendChild(wz);b.appendChild(wk);
  var hk=el("div","mxnn-bl"),hg=el("div","mxnn-g2");hk.appendChild(el("p","mxnn-frage","🌀 Hypnose"+(H.hyp?" · ✓ heute geübt":"")));[["🌙 Abends",0],["☀️ Tagsüber",1]].forEach(function(a){var l=el("a","mxnn-gh",a[0]);l.href=(C.hyp||[])[a[1]]||"#";hg.appendChild(l)});hk.appendChild(hg);b.appendChild(hk)};

 // Reiter „Heute Nacht“
 var nacht=function(){var ph=H.ph||"abend",tr=H.tr||[],k=el("div","mxnn-nk"),pl=el("div","mxnn-pills");
  k.appendChild(el("small","",ph==="morgen"?"Guten Morgen":(ph==="tag"?"Tagsüber":"Heute Nacht")));k.appendChild(el("b","",ph==="morgen"?(tr.length?"Dein Traum ist festgehalten.":"Was ist noch da?"):(ph==="tag"?"Bin ich wach oder träume ich?":(H.int?"„"+H.int.text+"“":"Bereit für die Nacht?"))));
  [["Traum",tr.length>0],["Intention",!!H.int&&(ph==="abend"||ph==="nacht")],["Hypnose",!!H.hyp]].forEach(function(a){pl.appendChild(el("span","mxnn-pill"+(a[1]?" ok":""),(a[1]?"✓ ":"○ ")+a[0]))});if(H.serie>1)pl.appendChild(el("span","mxnn-pill","🔥 "+H.serie+" Tage in Folge"));k.appendChild(pl);var zb=btn("mxnn-pr","+ Traum eintragen");zb.style.cssText="width:100%;margin:0 0 10px";zb.onclick=function(){traumForm(null)};P.appendChild(zb);P.appendChild(k);var cw=el("div","mxnn-zw");ZL=cw;
  var S={morgen:function(){sektion("morgen","🌅","Morgen",tr.length?(echte().length?(echte().length===1?"1 Traum":echte().length+" Träume")+" notiert":"Nichts erinnert"):"Traum noch offen",tr.length>0,morgen)},
   tag:function(){sektion("tag","☀️","Tag",H.rc?(H.rc.heute===1?"1 Reality Check":H.rc.heute+" Reality Checks")+" heute":"Zeichen des Tages",!!(H.rc&&H.rc.heute>0),function(b){tagT(b);mittag(b);intKarte(b)})},
   abend:function(){sektion("abend","🌙","Abend",H.int?"Intention gesetzt":"Intention noch offen",!!H.int&&(ph==="abend"||ph==="nacht"),abend)}};
  (ph==="morgen"?["morgen","tag","abend"]:(ph==="tag"?["tag","abend","morgen"]:["abend","morgen","tag"])).forEach(function(x){S[x]()});
  var tk=karte("Meine 5 Schritte heute",""),t5=el("div","mxnn-t5"),abg={m2:tr.length>0,t1:!!(H.rc&&H.rc.heute>0),a5:!!H.int},zahl=0;
  (C.plan||[]).forEach(function(a){var an=(H.ticks||[]).indexOf(a[0])>-1||!!abg[a[0]];if(an)zahl++;var t=btn("mxnn-tq"+(an?" on":""),"");t.appendChild(el("i","",an?"✓":a[1]));t.appendChild(el("span","",a[2]));
   t.onclick=function(){if(abg[a[0]]){toast("Das hakt sich von selbst ab.",0);return}sav({o:"tick",k:a[0],an:an?0:1},function(f){if(!f)zeichne()},1)};t5.appendChild(t)});
  tk.querySelector(".mxnn-kt").appendChild(el("small","",zahl+" von 5"));tk.appendChild(t5);cw.insertBefore(tk,cw.firstChild);
  P.appendChild(cw);ZL=null};

 // ----- Neues „Heute“: Fokus, Nacht-Kreis, eine Karte je Tageszeit, Experiment -----
 var ST="",weckAuf=false,STN=[["morgen","🌅","Morgen","#e5822f"],["tag","☀️","Tag","#d9a441"],["abend","🌆","Abend","#7c5cff"],["nacht","🌙","Nacht","#2a1670"]];
 var X=function(){return H.x||{}},FK=function(k){var o=null;(C.fk||[]).forEach(function(a){if(a[0]===k)o=a});return o||["","","","","#7c5cff"]};
 var techs=function(){return (C.te||{})[X().f]||[]},tech=function(id){var o=null;id=id||X().tid;techs().forEach(function(t){if(t.id===id)o=t});return o};
 var jPh=function(){var h=new Date().getHours();return h<4?"nacht":(h<11?"morgen":(h<17?"tag":"abend"))};
 var stOk=function(k){return k==="morgen"?(H.tr||[]).length>0:(k==="tag"?!!(H.rc&&H.rc.heute>0):(k==="abend"?(!!H.int&&(jPh()==="abend"||jPh()==="nacht")):!!X().wach))};
 // Technik: so geht's
 var techBlatt=function(t){var cur=t.id===X().tid,B=blatt(t.n,FK(X().f)[3]),bd=B.bd;bd.appendChild(el("div","mxnn-tx",t.w));
  if(t.t){var z=el("p","mxnn-pz");z.appendChild(el("small","","Tipp"));z.appendChild(document.createTextNode(t.t));bd.appendChild(z)}
  var ac=(C.tac||{})[X().f];if(ac){var lk=el("a","mxnn-lk","Mehr dazu in der Academy");lk.href=ac;bd.appendChild(lk)}
  B.fu.className="mxnn-sf ein";var ok=btn("mxnn-pr",cur?"Verstanden":"Diese Technik üben");B.fu.appendChild(ok);
  ok.onclick=function(){if(cur){B.zu();return}ok.disabled=true;sav({o:"tech",v:t.id},function(f){ok.disabled=false;if(f)return;B.zu();zeichne()})}};
 var techListe=function(){var B=blatt("Technik wählen",FK(X().f)[3]),bd=B.bd;bd.appendChild(el("p","mxnn-info","Bleib mindestens zwei Wochen bei einer Technik. Ständiges Wechseln ist der häufigste Grund, warum es nicht klappt."));
  var li=el("div","mxnn-liste");li.style.marginTop="8px";techs().forEach(function(t){var da=t.id===X().tid,r=btn("mxnn-tq"+(da?" sel":""),""),m=el("span","");r.appendChild(el("i","",da?"✓":"🧪"));m.appendChild(el("b","",t.n));m.appendChild(el("small","",t.w.length>80?t.w.slice(0,80)+" …":t.w));r.appendChild(m);r.appendChild(el("em","","›"));
   r.onclick=function(){B.zu();techBlatt(t)};li.appendChild(r)});bd.appendChild(li);if(B.fu.parentNode)B.fu.parentNode.removeChild(B.fu)};

 // Techniken im Überblick: kurz erklärt, nach Art gruppiert (alles Ausführliche steht in der Academy)
 var TGR={klar:[["Einleiten",null],["Im Alltag",/^Reality/],["Stabilisieren",/^(Ruhig atmen|Hände reiben|Auf Details|Boden berühren|Drehen|Ansage an|Ein einfaches Ziel|Nicht zu viel|Augen kurz|Dem Traum vertrauen)/]],hypno:[["Wach bleiben",null],["Beobachten",/^(Bilder beobachten|Sinneszyklen|Dunkelheit als Raum|Wellenreise|Zählen in den Traum)/]],astral:[["Entspannen und Lösen",null]],erinnern:[["Beim Aufwachen und Einschlafen",null]]};
 var wissenListe=function(){var f=X().f,B=blatt("Techniken im Überblick",FK(f)[3]),bd=B.bd,gl=TGR[f]||[["Techniken",null]],gp=null,tl=techs(),gn=[];tl.forEach(function(t){if(t.g&&gn.indexOf(t.g)<0)gn.push(t.g)});var nachG=gn.length>1;if(nachG)gl=gn.map(function(x){return[x,null]});gp=gl.map(function(){return[]});
  bd.appendChild(el("p","mxnn-info","Kurz erklärt. Tippe eine Technik an, dann siehst du, wie sie geht."));
  tl.forEach(function(t){var n=0,fn=false;if(nachG){n=Math.max(0,gn.indexOf(t.g))}else gl.forEach(function(g,i){if(!fn&&g[1]&&g[1].test(t.n)){n=i;fn=true}});gp[n].push(t)});
  gl.forEach(function(g,i){if(!gp[i].length)return;if(gl.length>1)bd.appendChild(el("p","mxnn-lb",g[0]));var li=el("div","mxnn-liste");li.style.marginTop="6px";
   gp[i].forEach(function(t){var da=t.id===X().tid,r=btn("mxnn-tq"+(da?" sel":""),""),m=el("span","");r.appendChild(el("i","",da?"✓":"🧪"));m.appendChild(el("b","",t.n));m.appendChild(el("small","",t.w.length>80?t.w.slice(0,80)+" …":t.w));r.appendChild(m);r.appendChild(el("em","","›"));
    r.onclick=function(){B.zu();techBlatt(t)};li.appendChild(r)});bd.appendChild(li)});
  var ac=(C.tac||{})[f];if(ac){var lk=el("a","mxnn-lk","Mehr dazu in der Academy");lk.href=ac;bd.appendChild(lk)}
  if(B.fu.parentNode)B.fu.parentNode.removeChild(B.fu)};
 // Experiment: eine Technik, vierzehn Nächte
 var expBlock=function(b,mi){var x=X(),t=tech();if(!t)return;var an=mi?x.mi:x.an,bl=el("div","mxnn-ex");
  bl.appendChild(el("b","mxnn-exn",t.n));
  bl.appendChild(el("small","mxnn-exs",x.n>=x.ziel?x.n+" Nächte mit dieser Technik":"Nacht "+Math.max(1,an?x.n:x.n+1)+" von "+x.ziel+" mit dieser Technik"));
  var fb=el("span","mxnn-fb"),u=el("u","");u.style.width=Math.min(100,Math.round(100*x.n/Math.max(1,x.ziel)))+"%";fb.appendChild(u);bl.appendChild(fb);
  var g=el("div","mxnn-g2"),a1=btn("mxnn-gh","So geht's"),a2=btn("mxnn-gh","Andere Technik");a1.onclick=function(){techBlatt(t)};a2.onclick=techListe;g.appendChild(a1);g.appendChild(a2);bl.appendChild(g);
  var ja=btn("mxnn-ja"+(an?" on":""),an?(mi?"✓ Mittags geübt":"✓ Für heute Nacht vorgenommen"):(mi?"Heute mittags geübt":"Heute Nacht übe ich das"));
  ja.onclick=function(){ja.disabled=true;sav({o:"exp",an:an?0:1,mi:mi?1:0},function(f){ja.disabled=false;if(!f)zeichne()},1)};bl.appendChild(ja);b.appendChild(bl)};
 // Intention: direkt sichtbar, die Sätze passen zum Fokus
 var intBlock=function(b){
  if(H.int&&!intEdit){var ik=el("div","mxnn-vi");ik.appendChild(el("small","","Meine Intention für heute"));ik.appendChild(el("b","","„"+H.int.text+"“"));var ae=btn("mxnn-gh","Ändern");ae.style.width="100%";ae.onclick=function(){intEdit=true;intArt=H.int.art;zeichne()};ik.appendChild(ae);b.appendChild(ik);return}
  var ia=intArt||(H.int?H.int.art:X().f),bl=el("div","");
  var vw=el("div","mxnn-fl");vw.style.marginBottom="10px";(C.vt||[]).forEach(function(a){var o=btn("mxnn-chip"+(ia===a[0]?" on":""),a[1]);o.onclick=function(){intArt=a[0];zeichne()};vw.appendChild(o)});bl.appendChild(vw);
  bl.appendChild(el("p","mxnn-lb","Dein Satz. Ein Tipp speichert."));var sw=el("div","mxnn-liste"),da={};sw.style.marginTop="0";
  var satz=function(t){if(da[t])return;da[t]=1;var s=btn("mxnn-opt",t);s.style.cssText="text-align:left;padding:10px 14px;font-weight:700";s.onclick=function(){s.disabled=true;sav({o:"int",vart:ia,vtext:t},function(f){s.disabled=false;if(f)return;intEdit=false;intArt="";zeichne()})};sw.appendChild(s)};
  (C.zul||[]).forEach(function(q){if(q[0]===ia)satz(q[1])});((C.sae||{})[ia]||[]).forEach(satz);bl.appendChild(sw);
  var ez=el("div","mxnn-ez"),ii=el("input","mxnn-in"),ib=btn("mxnn-pr","Speichern");ii.type="text";ii.maxLength=400;ii.placeholder="Oder dein eigener Satz";if(H.int&&H.int.art===ia)ii.value=H.int.text;
  ib.onclick=function(){var t=ii.value.trim();if(!t){ii.focus();return}ib.disabled=true;sav({o:"int",vart:ia,vtext:t},function(f){ib.disabled=false;if(f)return;intEdit=false;intArt="";zeichne()})};ez.appendChild(ii);ez.appendChild(ib);bl.appendChild(ez);
  if(H.int){var ab=btn("mxnn-gh","Abbrechen");ab.style.cssText="margin-top:10px;width:100%";ab.onclick=function(){intEdit=false;intArt="";zeichne()};bl.appendChild(ab)}b.appendChild(bl)};
 // Wecker fürs Traumfenster: eine Zeile, die Bettzeit ändert sich über „Ändern“
 var weckBlock=function(b){var wk=el("div",""),bz=H.bett||"23:00",p=bz.split(":"),m=parseInt(p[0],10)*60+parseInt(p[1],10)+15,zt=[4.5,6,7.5].map(function(x){return uhr(m+x*60)});
  var kt=el("div","mxnn-wk"),l=el("span","");l.appendChild(el("b","",zt.join(" · ")+" Uhr"));l.appendChild(el("small","","wenn du um "+bz+" ins Bett gehst"));kt.appendChild(l);
  var ae=btn("mxnn-chip",weckAuf?"Fertig":"Ändern");ae.onclick=function(){weckAuf=!weckAuf;zeichne()};kt.appendChild(ae);wk.appendChild(kt);
  if(weckAuf){var ws=el("select","mxnn-in");ws.style.marginTop="10px";ws.setAttribute("aria-label","Wann gehst du ins Bett?");["21:30","22:00","22:30","23:00","23:30","00:00","00:30","01:00","01:30","02:00","02:30","03:00"].forEach(function(t){var o=document.createElement("option");o.value=t;o.textContent="Ins Bett um "+t;if(bz===t)o.selected=true;ws.appendChild(o)});ws.onchange=function(){H.bett=ws.value;post({o:"bett",v:ws.value},function(){});zeichne()};wk.appendChild(ws)}
  b.appendChild(wk)};
 // Hypnose: öffnet als Karte im Nachtlabor
 var hypBlatt=function(mode){var tg=mode==="tag",B=blatt("🌀 Hypnose",tg?"Tagsüber üben":"Abends trainieren",function(){var x=document.getElementById("mxe-x");try{if(x)x.click()}catch(e){}
    setTimeout(function(){post({o:"heute"},function(er){if(!er&&tab==="nacht")zeichne()})},900)}),bd=B.bd;
  if(B.fu.parentNode)B.fu.parentNode.removeChild(B.fu);bd.appendChild(el("p","mxnn-lade","Lädt …"));
  post({o:"hyp"},function(er,d){if(!document.body.contains(bd))return;bd.innerHTML="";if(er||!d||!d.html){bd.appendChild(el("p","mxnn-je",er||"Die Hypnose lässt sich gerade nicht laden."));return}
   bd.innerHTML=d.html;var bu=bd.querySelector("#mxe-buehne");if(bu)B.m.appendChild(bu);var ks=bd.querySelectorAll(".mxk-card");if(ks.length>1)ks[0].style.display="none";
   alle(bd,"script",function(sc){var c=document.createElement("script");c.text=sc.text;sc.parentNode.replaceChild(c,sc)});
   var mo=bd.querySelector('select[name="modus"]'),da=bd.querySelector('select[name="dauer"]'),sz=bd.querySelector("#mxe-satz"),li=((window.mxeSaetze||{})[tg?"tag":"nacht"]||[]).slice();
   if(mo)mo.value=tg?"tag":"abend";if(da)da.value=tg?"3":"10";
   if(sz&&li.length){if(!tg&&H.int&&H.int.text&&li.indexOf(H.int.text)<0)li.unshift(H.int.text);sz.innerHTML="";li.forEach(function(t){var o=el("option","",t);o.value=t;sz.appendChild(o)});if(!tg&&H.int&&H.int.text)sz.value=H.int.text}})};
 // Hypnose: eigene Karte, immer an derselben Stelle, mit beiden Wegen (abends und tagsüber)
 var hypKarte=function(){var k=el("div","mxnn-karte mxnn-ah"),g=el("div","mxnn-g2"),h=el("div","mxnn-kt");k.style.setProperty("--c","#0e8aa8");h.appendChild(el("span","","🌀 Hypnose"));h.appendChild(el("small","",H.hyp?"✓ heute geübt":"heute noch offen"));k.appendChild(h);
  [["abend","🌙 Abends","zum Einschlafen"],["tag","☀️ Tagsüber","3 Minuten üben"]].forEach(function(a){var b=btn("mxnn-hb","");b.appendChild(el("b","",a[1]));b.appendChild(el("small","",a[2]));b.onclick=function(){hypBlatt(a[0])};g.appendChild(b)});k.appendChild(g);return k};
 // Jede Tageszeit ist gleich aufgebaut: Blöcke mit Überschrift, nebeneinander am Desktop
 var bx=function(b,titel){var x=el("div","mxnn-bx");x.appendChild(el("p","mxnn-bt",titel));b.appendChild(x);return x};
 var morgen2=function(b){var a=bx(b,"📓 Traum festhalten"),r=bx(b,"🔎 Rückblick auf die Nacht"),tmp=el("div","");morgen(tmp);[].slice.call(tmp.children).forEach(function(n){(n.classList.contains("mxnn-vi")?r:a).appendChild(n)});
  if(X().vor){var p=el("p","mxnn-pz");p.appendChild(el("small","","Experiment letzte Nacht"));p.appendChild(document.createTextNode(X().vor));r.appendChild(p)}
  if(r.children.length<2)r.appendChild(el("p","mxnn-info","Setz heute Abend eine Intention und nimm dir ein Experiment vor. Morgen früh steht hier, was daraus wurde."))};
 var mittag=function(b){var x=el("div","mxnn-bx");x.appendChild(el("p","mxnn-bt","💤 Mittagsschlaf"));var nb=btn("mxnn-pr","☀️ Mittagsschlaf-Traum eintragen");nb.style.cssText="width:100%";nb.onclick=function(){traumForm(null,"mittag")};x.appendChild(nb);b.appendChild(x)};
 var tag2=function(b){tagT(bx(b,"☀️ Wach üben"));mittag(b);expBlock(bx(b,"🧪 Experiment in der Mittagsruhe"),1)};
 var abend2=function(b){expBlock(bx(b,"🧪 Experiment heute Nacht"),0);intBlock(bx(b,"💬 Intention"));weckBlock(bx(b,"⏰ Wecker fürs Traumfenster"))};
 var nachtK=function(b){var bl=bx(b,"📓 Wach geworden? Was ist noch da?"),ta=el("textarea","mxnn-ta"),ok=btn("mxnn-pr","Speichern");bl.appendChild(el("p","mxnn-info","Bleib still liegen. Ein Stichwort genügt, den Rest ergänzt du morgens."));
  ta.maxLength=5000;ta.style.minHeight="76px";ta.placeholder="Bilder, Gefühle, einzelne Worte …";bl.appendChild(ta);ok.style.width="100%";bl.appendChild(ok);
  ok.onclick=function(){var t=ta.value.trim();if(!t){toast("Bitte schreib kurz auf, was du noch weißt.",1);ta.focus();return}ok.disabled=true;sav({o:"tsave",id:0,tag:"heute",wann:"nacht",text:t,art:"traum"},function(f){ok.disabled=false;if(!f)zeichne()})};
  if(echte().length){var li=el("div","mxnn-liste");echte().forEach(function(x){li.appendChild(zeile(x,1))});bl.appendChild(li)}
  var eb=bx(b,"🧪 Mein Experiment"),t=tech();if(t){eb.appendChild(el("b","mxnn-exn",t.n));var sg=btn("mxnn-gh","So geht's");sg.style.width="100%";sg.onclick=function(){techBlatt(t)};eb.appendChild(sg)}
  var w=btn("mxnn-plus"+(X().wach?" voll":""),""),wm=el("span","");w.appendChild(el("i","",X().wach?"✓":"⏰"));wm.appendChild(el("b","","Im Traumfenster wach gewesen"));wm.appendChild(el("small","",X().wach?"abgehakt":"kurz wach, Absicht wiederholt, weitergeschlafen"));w.appendChild(wm);
  w.onclick=function(){w.disabled=true;sav({o:"wach",an:X().wach?0:1},function(f){w.disabled=false;if(!f)zeichne()},1)};eb.appendChild(w);weckBlock(bx(b,"⏰ Wecker fürs Traumfenster"))};
 // Heute (ab 1.418.0): keine Tageszeiten mehr. Immer sichtbar: Traum eintragen, Intention, Traumzeichen, Hypnose.
 // Der Fokus bestimmt den Block darunter: die Stufen aus „Mein Weg“, die Technik und die Werkzeuge für diesen Fokus.
 var stufen=function(b,w){if(w.i)b.appendChild(el("p","mxnn-info",w.i));(w.s||[]).forEach(function(x,i){var dr=i===w.dran,r=el("div","mxnn-ls"+(x.ok?" ok":(dr?" dran":" zu"))),m=el("span","");r.appendChild(el("i","",x.ok?"✓":String(i+1)));m.appendChild(el("b","",x.t));m.appendChild(el("small","",x.s));
   if(dr&&x.z>1){var fb=el("span","mxnn-fb"),u=el("u","");u.style.width=Math.round(100*x.n/x.z)+"%";fb.appendChild(u);m.appendChild(fb)}r.appendChild(m);r.appendChild(el("em","",x.ok?"geschafft":(dr?(x.z>1?x.n+" von "+x.z:"als Nächstes"):"")));b.appendChild(r)})};
 var techBlock=function(b,mitMittag){var x=X(),t=tech();if(!t){b.appendChild(el("p","mxnn-info","Für diesen Fokus gibt es noch keine Technik."));return}var bl=el("div","mxnn-ex");
  bl.appendChild(el("b","mxnn-exn",t.n));bl.appendChild(el("small","mxnn-exs",x.n>=x.ziel?x.n+" Nächte mit dieser Technik":"Nacht "+Math.max(1,x.an?x.n:x.n+1)+" von "+x.ziel+" mit dieser Technik"));
  var fb=el("span","mxnn-fb"),u=el("u","");u.style.width=Math.min(100,Math.round(100*x.n/Math.max(1,x.ziel)))+"%";fb.appendChild(u);bl.appendChild(fb);
  var g=el("div","mxnn-g2"),a1=btn("mxnn-gh","So geht's"),a2=btn("mxnn-gh","Andere Technik");a1.onclick=function(){techBlatt(t)};a2.onclick=techListe;g.appendChild(a1);g.appendChild(a2);bl.appendChild(g);
  var ja=function(mi,an,txtAn,txtAus){var j=btn("mxnn-ja"+(an?" on":""),an?txtAn:txtAus);j.onclick=function(){j.disabled=true;sav({o:"exp",an:an?0:1,mi:mi},function(f){j.disabled=false;if(!f)zeichne()},1)};bl.appendChild(j)};
  ja(0,x.an,"✓ Für heute Nacht vorgenommen","Heute Nacht übe ich das");if(mitMittag)ja(1,x.mi,"✓ Mittags geübt","Heute mittags geübt");b.appendChild(bl)};
 var wachBtn=function(b){var w=btn("mxnn-plus"+(X().wach?" voll":""),""),wm=el("span","");w.appendChild(el("i","",X().wach?"✓":"⏰"));wm.appendChild(el("b","","Im Traumfenster wach gewesen"));wm.appendChild(el("small","",X().wach?"abgehakt":"kurz wach, Absicht wiederholt, weitergeschlafen"));w.appendChild(wm);
  w.onclick=function(){w.disabled=true;sav({o:"wach",an:X().wach?0:1},function(f){w.disabled=false;if(!f)zeichne()},1)};b.appendChild(w)};
 // Nachtlabor-Seite (ab 1.419.0): nur noch gleich große Kacheln in Reihen, alles Ausführliche öffnet als Karte (NK merkt, welche offen ist).
 // Reihen: Mein Fokus, + Traum eintragen, „Immer dabei“ (Intention, Traumzeichen, Hypnose), „Mein Fokus: …“ (Stufen, Technik, Werkzeug je Fokus), darunter „Meine Auswertung“ aus weg2.
 var NK="";
 var nacht2=function(){var x=X(),f=x.f,fa=FK(f),tr=H.tr||[],alt=W.querySelector(".mxnn-ovn");if(alt)alt.remove();
  var w=el("div","mxnn-hn"),band=function(t,c){var h=el("h3","mxnn-sh2 mxnn-sh3",t);h.style.setProperty("--f",c);return h};
  var kachel=function(g,c,ic,titel,sub,klick,proz,fl){var t=btn("mxnn-pf",""),m=el("span","");t.style.setProperty("--f",c);if(fl>0){t.classList.add("mxnn-pfp");t.style.setProperty("--p",Math.min(100,Math.round(fl))+"%")}t.appendChild(el("i","",ic));m.appendChild(el("b","",titel));m.appendChild(el("small","",sub));
   if(proz!==undefined){var fb=el("span","mxnn-fb"),u=el("u","");u.style.width=proz+"%";fb.appendChild(u);m.appendChild(fb)}t.appendChild(m);t.appendChild(el("em","","›"));t.onclick=klick;g.appendChild(t);return t};
  var auf=function(k){return function(){NK=k;ovK="";zeichne()}};
  // Stufen aller vier Wege für die Fokus-Kacheln: einmal im Hintergrund nachladen
  if(!WEG&&!WEGL&&!WEGV){WEGL=true;post({o:"weg"},function(er,d){WEGL=false;if(!er&&d&&d.weg){WEG=d.weg;if(tab==="nacht")zeichne()}else WEGV=true})}
  var fst=function(k){var q=(WEG&&WEG.wege&&WEG.wege[k])||null;if(!q||!(q.s||[]).length)return null;return [q.s.filter(function(y){return y.ok}).length,q.s.length]};
  var fheute=function(){var t=tech();return t?t.n:"Technik wählen"};
  // Mein Fokus: ganz oben
  var FX=null,fk=el("div","mxnn-karte mxnn-af mxnn-fo"),fg=el("div","mxnn-g4"),fh=el("div","mxnn-foh");fk.style.setProperty("--c",fa[4]);fh.appendChild(el("b","","🎯 Mein Fokus"));fh.appendChild(el("span","",fa[1]+" "+fa[3]));fk.appendChild(fh);var fw=el("div","mxnn-fwahl"),fz=el("div","mxnn-fo4");(C.fk||[]).forEach(function(a){var o=btn("mxnn-fp bg-"+a[0]+(f===a[0]?" on":""),"");o.style.setProperty("--f",a[4]);o.appendChild(el("span","mxnn-pi"));o.appendChild(el("i","mxnn-ic",a[1]));if(f===a[0])o.appendChild(el("em","mxnn-fpk","✓"));o.appendChild(el("b","",a[2]));var q=fst(a[0]);if(f===a[0])o.appendChild(el("small","mxnn-fph","Heute: "+fheute()));o.appendChild(el("small","",q?(q[0]?"Stufe "+q[0]+" von "+q[1]:"Noch nicht begonnen"):a[3]));if(q)o.style.setProperty("--p",Math.round(100*q[0]/q[1])+"%");o.onclick=function(){if(f===a[0])return;intArt="";o.disabled=true;sav({o:"fokus",v:a[0]},function(e){o.disabled=false;if(!e)zeichne()},1)};fz.appendChild(o)});var IN=document.getElementById("mxnn-intro");if(IN&&IN.parentNode){var RS=el("div","mxnn-rs"),FW=el("div","mxnn-fw");FW.appendChild(el("div","mxnn-fwh","🎯 Meinen Fokus wählen"));FW.appendChild(fz);FX=FW;RS.appendChild(FW);IN.parentNode.insertBefore(RS,IN.nextSibling);W.classList.add("mxnn-gf")}w.appendChild(fk);
  // Traum eintragen: ein Knopf, mit kleinem Hinweis, was heute schon da ist
  var ne=tr.filter(function(q){return !q.nichts}).length,zb=btn("mxnn-pr mxnn-zn mxnn-zl",""),hin=[];zb.appendChild(el("b","","Eintrag machen"));zb.appendChild(el("small","","Traum, Astral, Luzid, Hypnagog"));
  if(tr.length)hin.push(ne?"✓ "+ne+(ne===1?" Eintrag":" Einträge")+" heute":"✓ heute: nichts erinnert");if(H.serie>1)hin.push(H.serie+" Tage in Folge");
  zb.onclick=function(){var lz=H.ltz||[];if(!lz.length){traumForm(null);return}var d=lz[0],B=blatt("Eintrag machen","Neu oder den letzten bearbeiten"),li=el("div",""),mk=function(ic,t,u,fn){var q=btn("mxnn-gh",""),m=el("span","");q.style.cssText="display:flex;align-items:center;gap:12px;width:100%;text-align:left;padding:12px 14px;min-height:64px;border:2px solid #e8590c;border-radius:16px";["background","#fff","color","#14112b"].forEach(function(v,k,a){if(k%2===0)q.style.setProperty(v,a[k+1],"important")});m.style.cssText="display:flex;flex-direction:column;gap:2px;min-width:0;flex:1";var i=el("i","",ic);i.style.cssText="font-style:normal;font-size:24px";q.appendChild(i);var bb=el("b","",t);bb.style.fontSize="16px";bb.style.setProperty("color","#14112b","important");bb.style.setProperty("-webkit-text-fill-color","#14112b","important");m.appendChild(bb);if(u){var ss=el("small","",u);ss.style.cssText="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap";ss.style.setProperty("color","#4b4668","important");ss.style.setProperty("-webkit-text-fill-color","#4b4668","important");m.appendChild(ss)}q.appendChild(m);q.appendChild(el("em","","›"));q.onclick=function(){B.zu();fn()};li.appendChild(q)};li.style.cssText="display:flex;flex-direction:column;gap:10px";mk("➕","Neuer Eintrag","Traum, Astral, Luzid, Hypnagog",function(){traumForm(null)});mk(d.em||"✏️","Letzten Eintrag bearbeiten",(d.nichts?"Nichts erinnert":(d.titel||d.artl||"Traum"))+(d.lab?" · "+d.lab:""),function(){traumForm(d)});B.bd.appendChild(li)};var rc=el("div","mxnn-rc");rc.appendChild(zb);var ib=btn("mxnn-pr mxnn-zn mxnn-zl","");ib.appendChild(el("b","","🌙 Intention setzen"));ib.appendChild(el("small","",H.int?"Deine Intention ändern":"Für die kommende Nacht"));ib.onclick=auf("int");rc.appendChild(ib);var IN3=document.getElementById("mxnn-intro");if(FX&&FX.parentNode){rc.classList.add("mxnn-rcx");[zb,ib].forEach(function(q){q.style.setProperty("margin","0","important")});FX.parentNode.insertBefore(rc,FX)}else if(IN3){var ir=el("div","mxnn-ir");ir.appendChild(rc);IN3.appendChild(ir)}else{w.insertBefore(rc,fk);rc.style.marginBottom="12px"}
  // Mein Fokus: oben Stufen und Intention, in der Mitte Übungen und Techniken, unten die Werkzeuge
  var wg=(WEG&&WEG.wege&&WEG.wege[f])||null,nOk=wg?(wg.s||[]).filter(function(q){return q.ok}).length:0,t0=tech(),zn=H.zl||[],
   gr=function(n){return el("div","mxnn-k3"+(n===2?" mxnn-k2":""))},GC=["#c98a0b","#d6336c","#0f9d8a"],sub=function(t,k){var q=el("p","mxnn-fsub mxnn-s"+k,t);q.style.setProperty("--g",GC[k-1]);fk.appendChild(q)},fg3=function(g,k){[].forEach.call(g.querySelectorAll(".mxnn-pf"),function(b){b.style.setProperty("--f",GC[k-1])});g.style.setProperty("--g",GC[k-1])};
  var g1=gr(3);g1.classList.add("mxnn-c1","mxnn-cr");if(!FX)sub("Heute üben & eintragen",1);
kachel(g1,fa[4],"💬","Meine Intention",H.int?(H.iw>-1?H.iw+" von "+C.iwz+" wiederholt · ":"")+"„"+H.int.text+"“":"Morgens setzen, tagsüber "+C.iwz+" Mal wiederholen",auf("int"),undefined,H.int?(H.iw>-1?Math.max(10,100*H.iw/Math.max(1,C.iwz)):100):0);kachel(g1,fa[4],"🧪","Meine Technik",t0?t0.n+(x.an?" · ✓ für heute Nacht":""):"Technik wählen",auf("tech"),undefined,t0&&x.an?100:0);
  if(f==="klar")kachel(g1,fa[4],"☀️","Wach üben",H.rc?(H.rc.heute===1?"1 Reality Check heute":H.rc.heute+" Reality Checks heute"):"Reality Check und Zeichen des Tages",auf("tool"),undefined,H.rc&&H.rc.heute>0?100:0);
  else if(f==="erinnern")kachel(g1,fa[4],"🌙","Eintrag machen","Traum festhalten",function(){traumForm(null)});
  else kachel(g1,fa[4],f==="hypno"?"🌀":"🌌","Eintrag machen",f==="hypno"?"Was im Halbschlaf aufgetaucht ist":"Wie weit du gekommen bist",function(){if(f==="hypno")traumForm(null,"hyp_abend","hypno");else traumForm(null,"","astral_v")});
  kachel(g1,fa[4],"🌀","Hypnose",H.hyp?"✓ heute geübt":"Heute noch offen",auf("hyp"),undefined,H.hyp?100:0);fg3(g1,1);if(FX){g1.classList.add("mxnn-ob");g1.style.setProperty("--n",g1.children.length);FX.appendChild(g1);fk.classList.add("mxnn-fo1")}else fk.appendChild(g1);
  var g2=gr(3);g2.classList.add("mxnn-c2");
kachel(g2,fa[4],"🪜","Meine Stufen",wg?"Stufe "+nOk+" von "+wg.s.length+(wg.dran>-1&&wg.s[wg.dran]?" · Als Nächstes: "+wg.s[wg.dran].t:""):"Lädt …",auf("stufen"),wg?Math.round(100*nOk/Math.max(1,wg.s.length)):0);
  kachel(g2,fa[4],"📖","Techniken im Überblick",techs().length+(techs().length===1?" Technik":" Techniken")+" kurz erklärt",function(){wissenListe()});kachel(g2,fa[4],"⏰",f==="hypno"?"Wecker":"Wecker & Traumzeichen",x.wach?"✓ im Traumfenster wach gewesen":(f==="hypno"?"Deine Weckzeiten für die Nacht":"Weckzeiten und "+(zn.length?zn.length+" Zeichen":"deine Zeichen")),auf("wecker"),undefined,x.wach?100:0);fg3(g2,2);fk.appendChild(g2);
P.appendChild(w);
  if(!NK)return;
  // Die offene Karte
  var o=el("div","mxnn-ov mxnn-ovn"),c=el("div","mxnn-ovc mxnn-ovs"),xb=btn("mxnn-ovx","✕"),zu=function(){NK="";o.remove()};xb.setAttribute("aria-label","Schließen");xb.onclick=zu;o.addEventListener("click",function(e){if(e.target===o)zu()});c.appendChild(xb);
  var kt=function(t,c0,r){var k=el("div","mxnn-karte");k.style.setProperty("--c",c0);k.style.margin="0";var h=el("div","mxnn-kt");h.appendChild(el("span","",t));if(r)h.appendChild(el("small","",r));k.appendChild(h);c.appendChild(k);return k};
  if(NK==="int"){var ik=kt("💬 Meine Intention",fa[4],H.int?"✓ gesetzt":"noch offen");intKarte(ik);
   if(H.int&&H.iw>-1&&!intEdit){var wb=btn("mxnn-plus"+(H.iw>=C.iwz?" voll":""),""),wm=el("span","");wb.style.marginTop="10px";wb.appendChild(el("i","",H.iw>=C.iwz?"✓":"+1"));wm.appendChild(el("b","","Intention wiederholen"));wm.appendChild(el("small","",H.iw+" von "+C.iwz+" heute"));wb.appendChild(wm);
    wb.onclick=function(){wb.disabled=true;sav({o:"iw"},function(e){wb.disabled=false;if(!e){zeichne();try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:"int",n:H.iw}}))}catch(zx){}}},1)};ik.appendChild(wb)}
   if(H.vi&&!intEdit&&(H.wirk===null||H.wirk===undefined)){var vb=el("div","mxnn-bx"),vg=el("div","mxnn-g3");vb.style.marginTop="10px";vb.appendChild(el("p","mxnn-bt","Hat die Intention von gestern gewirkt?"));vb.appendChild(el("p","mxnn-info","„"+H.vi.text+"“"));
    [[2,"Ja"],[1,"Ein wenig"],[0,"Nein"]].forEach(function(a){var q=btn("mxnn-opt",a[1]);q.onclick=function(){sav({o:"wirk",v:a[0]},function(e){if(!e)zeichne()},1)};vg.appendChild(q)});vb.appendChild(vg);ik.appendChild(vb)}}
  else if(NK==="hyp"){var hk=hypKarte();hk.style.margin="0";c.appendChild(hk)}
  else if(NK==="stufen"){var sk=kt("🪜 Meine Stufen: "+fa[3],fa[4],wg?nOk+" von "+wg.s.length:"");if(wg)stufen(sk,wg);else sk.appendChild(el("p","mxnn-lade","Lädt …"))}
  else if(NK==="tech"){techBlock(kt("🧪 Meine Technik: "+fa[3],fa[4],""),f==="hypno"||f==="astral")}
  else if(NK==="tool"&&f==="klar"){var tb=kt("☀️ Wach üben",fa[4],""),tmp=el("div","");tagT(tmp);[].slice.call(tmp.children).forEach(function(n,i){if(i<(H.rc?2:1))tb.appendChild(n)})}
  else if(NK==="wecker"){var kb=kt(f==="hypno"?"⏰ Wecker fürs Traumfenster":"⏰ Wecker & ✨ Traumzeichen",fa[4],"");weckBlock(kb);wachBtn(kb);
   if(f!=="hypno"){var zk=el("div","mxnn-zkb");zk.style.marginTop="14px";zk.appendChild(el("p","mxnn-lb2","✨ Meine Traumzeichen"));var zl=H.zl||[];
    if(!zl.length)zk.appendChild(el("p","mxnn-info","Noch keins angelegt. Schreib unten dein erstes Zeichen auf, zum Beispiel „Wasser“."));
    else{var zw=el("div","mxnn-ch");zl.forEach(function(n){var c2=btn("mxnn-chip on",n+"  ✕");c2.setAttribute("aria-label",n+" entfernen");c2.onclick=function(){c2.disabled=true;sav({o:"zdel",name:n},function(e){c2.disabled=false;if(!e)zeichne()},1)};zw.appendChild(c2)});zk.appendChild(zw);zk.appendChild(el("p","mxnn-info",f==="klar"?"Woran du im Traum erkennst, dass du träumst. Tippe ein Zeichen an, um es zu entfernen.":"Was in deinen Träumen wiederkehrt. Tippe ein Zeichen an, um es zu entfernen."))}
    var ez2=el("div","mxnn-ez"),zi2=el("input","mxnn-in"),zb2=btn("mxnn-pr","+ Neu");zi2.type="text";zi2.maxLength=40;zi2.placeholder="Neues Zeichen";zb2.onclick=function(){var n=zi2.value.trim();if(!n){zi2.focus();return}zb2.disabled=true;sav({o:"zneu",name:n},function(e){zb2.disabled=false;if(!e)zeichne()})};ez2.appendChild(zi2);ez2.appendChild(zb2);zk.appendChild(ez2);kb.appendChild(zk)}}
  else{NK="";return}
  o.appendChild(c);W.appendChild(o)};

 // Reiter „Meine Träume“
 var zListe=function(){if(!LB)return;LB.innerHTML="";if(!L.da){LB.appendChild(el("p","mxnn-lade","Lädt …"));return}
  var kt=el("div","mxnn-kt");kt.appendChild(el("span","",L.ids?"Gefundene Träume":(L.q||L.art||(L.arten&&L.arten.length)||L.j||L.m||L.wo||L.kat!=="alle"?"Gefunden":"Alle Träume")));kt.appendChild(el("small","",L.total===1?"1 Eintrag":L.total+" Einträge"));if(ZR){if(THS){var fl=!!(L.q||L.ids||L.art||(L.arten&&L.arten.length)||L.j||L.m||L.wo);THS.textContent=L.total+(L.total===1?" Traum ":" Träume ")+(fl?"gefunden":"gespeichert")}ZR.innerHTML="";if(ZB)ZB.innerHTML=""}else LB.appendChild(kt);var zr=ZR||el("div","mxnn-zar");if(!ZR)LB.appendChild(zr);
  if(L.nn>0||L.nichts){var nx=btn("mxnn-chip"+(L.nichts?" on":""),L.nichts?"✓ Nichts erinnert sichtbar":"💤 Nichts erinnert"+(L.nn?" ("+L.nn+")":""));nx.title="„Nichts erinnert“-Einträge auch in der Liste zeigen";nx.style.cssText="margin:0";nx.onclick=function(){L.nichts=L.nichts?0:1;lade(0,0)};zr.appendChild(nx)}
  if(L.ids){var fx=btn("mxnn-chip","✕ Alle Träume wieder anzeigen");fx.style.cssText="width:100%;margin:0 0 10px";fx.onclick=function(){L.ids=null;SELM=false;SEL={};lade(0,0)};LB.appendChild(fx)}
  if(DEU&&L.rows.length){var ab=el("div","mxnn-ab"),ai=el("span","mxnn-abi",""),ak2=btn("mxnn-chip","☑ Auswählen"),aa=btn("mxnn-chip","Alle"),ad=btn("mxnn-chip","Keine"),ag=btn("mxnn-pr mxnn-agl","🔮 Von Luna deuten lassen"),ax=btn("mxnn-chip","Abbrechen");
   selBar=function(){var n=SELN();ak2.hidden=SELM;aa.hidden=ad.hidden=ag.hidden=ax.hidden=!SELM;ad.disabled=!n;ai.textContent=SELM?(n?n+(n===1?" Traum ausgewählt":" Träume ausgewählt"):"Tippe die Träume an, die Luna deuten soll"):"";ag.disabled=!n};
   ak2.onclick=function(){SELM=true;zListe()};if(ZAK)ZAK.onclick=function(){SELM=true;zListe();try{LB.scrollIntoView({block:"start",behavior:"smooth"})}catch(e){}};ax.onclick=function(){SELM=false;SEL={};zListe()};
   aa.onclick=function(){aa.disabled=true;post(lparam({nurids:1}),function(er,d){aa.disabled=false;if(er||!d||!d.ids){toast(er||"Das hat nicht geklappt.",1);return}SEL={};d.ids.forEach(function(i){SEL[i]=1});if(d.total>d.ids.length)toast("Die neuesten "+d.ids.length+" von "+d.total+" Träumen sind ausgewählt, mehr passt nicht in eine Deutung.");zListe()})};ad.onclick=function(){SEL={};zListe()};
   ag.onclick=function(){var ids=[];for(var k in SEL)if(SEL[k])ids.push(parseInt(k,10));if(!ids.length)return;SELM=false;SEL={};zListe();deuten(ids,"")};
   ab.appendChild(ai);if(!ZB)ab.appendChild(ak2);ab.appendChild(aa);ab.appendChild(ad);ab.appendChild(ag);ab.appendChild(ax);(ZB||zr).appendChild(ab);selBar()}
  if(CHB)CHB();
  if(!L.rows.length){LB.appendChild(el("p","mxnn-info",L.q||L.art||(L.arten&&L.arten.length)||L.j||L.m||L.wo||L.kat!=="alle"?"Dazu gibt es noch keinen Eintrag.":"Hier erscheinen deine Träume, sobald du den ersten eingetragen hast."));return}
  var li=el("div","mxnn-liste");li.style.marginTop="0";var MM=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
  if(ZR){var gr=[],gk={},suche=!!(L.q||L.ids||L.art||(L.arten&&L.arten.length)||L.j||L.m||L.wo);L.rows.forEach(function(x){var k=x.tag?String(x.tag).slice(0,7):"0000-00";if(!gk[k]){gk[k]={k:k,r:[]};gr.push(gk[k])}gk[k].r.push(x)});
   gr.forEach(function(g,gi){var q=g.k.split("-"),on=!!MOPEN[g.k]||suche||SELM,zahl=Math.max(g.r.length,(L.mon||{})[g.k]||0),hb=btn("mxnn-mh"+(on?" on":""),(on?"▾ ":"▸ ")+(MM[parseInt(q[1],10)-1]||"")+" "+q[0]+" · "+zahl+(zahl===1?" Traum":" Träume")),bd=el("div","mxnn-mb"),vis=MALL[g.k]||6;bd.hidden=!on;
    g.r.forEach(function(x,i){if(i>=vis)return;bd.appendChild(zeile(x,0))});
    if(zahl>Math.min(vis,g.r.length)&&(g.r.length>vis||L.more)){var rest=zahl-Math.min(vis,g.r.length),mr=btn("mxnn-mr","Die nächsten "+Math.min(6,rest)+" zeigen"+(rest>6?" ("+rest+" übrig)":""));mr.onclick=function(){MALL[g.k]=vis+6;MOPEN[g.k]=1;if(vis+6>g.r.length&&L.more){mr.disabled=true;lade(1,0)}else zListe()};bd.appendChild(mr)}
    hb.onclick=function(){MOPEN[g.k]=!MOPEN[g.k];if(suche&&!MOPEN[g.k]){MOPEN[g.k]=false}var o=!bd.hidden;bd.hidden=o;hb.classList.toggle("on",!o);hb.textContent=(o?"▸ ":"▾ ")+(MM[parseInt(q[1],10)-1]||"")+" "+q[0]+" · "+zahl+(zahl===1?" Traum":" Träume");MOPEN[g.k]=!o};
    li.appendChild(hb);li.appendChild(bd)})}
  else L.rows.forEach(function(x){li.appendChild(zeile(x,0))});LB.appendChild(li);
  if(L.more){var mb=btn("mxnn-gh mxnn-mehr","Mehr laden");mb.style.cssText="margin-top:10px;width:100%";mb.onclick=function(){mb.disabled=true;lade(1,0)};LB.appendChild(mb)}};
 var lparam=function(x){var o={o:"liste",ids:L.ids?L.ids.join(","):"",arten:(L.arten||[]).join(","),nichts:L.nichts?1:0,q:L.q,kat:L.kat,art:L.art,j:L.j,m:L.m,wo:L.wo};for(var k in x)o[k]=x[k];return o};
 var lade=function(mehr,voll){if(L.laedt)return;L.laedt=true;var mit=ATL||C.v2?0:1;post(lparam({off:mehr?L.rows.length:0,atl:mit}),function(er,d){L.laedt=false;if(er){toast(er,1);return}
   L.rows=mehr?L.rows.concat(d.rows||[]):(d.rows||[]);if(d.jahre)L.jahre=d.jahre;L.total=d.total||0;L.mon=d.mon||{};L.nn=d.nn||0;L.more=!!d.more;L.da=true;if(tab!=="traeume")return;if(voll||mit)zeichne();else zListe()})};
 var traeume=function(){ZR=ZB=THT=THS=ZAK=CHB=null;var su=el("div","mxnn-such"),si=el("input","mxnn-in"),nb=btn("mxnn-pr","+ Traum");si.type="search";si.maxLength=80;si.placeholder="In deinen Träumen suchen";si.value=L.q;si.setAttribute("aria-label","In deinen Träumen suchen");
  si.addEventListener("input",function(){clearTimeout(qt);qt=setTimeout(function(){L.q=si.value.trim();L.ids=null;lade(0,0)},380)});nb.onclick=function(){traumForm(null)};su.appendChild(si);su.appendChild(nb);P.appendChild(su);
  var wz=el("div","mxnn-fl");(C.mehr||[]).forEach(function(a){if(a[0].indexOf("Deutung")>-1)return;var l=el("a","mxnn-gh",a[0].indexOf("Traumjournal")>-1?"✍️ Traumjournal – alle Angaben":a[0]);l.href=a[1];wz.appendChild(l)});P.appendChild(wz);
  var fl=el("div","mxnn-fl");[["alle","Alle"],["nacht","🌙 Nacht"],["mittag","☀️ Mittag"],["hypno","🌀 Hypnagog"]].forEach(function(a){var c=btn("mxnn-chip"+(L.kat===a[0]?" on":""),a[1]);c.setAttribute("data-k",a[0]);c.onclick=function(){L.kat=a[0];alle(fl,"[data-k]",function(y){y.classList.toggle("on",y===c)});lade(0,0)};fl.appendChild(c)});
  [["klar","✨ Klar"],["praeluzid","🌗 Präluzid"],["astral","🌌 Astral"]].forEach(function(a){var c=btn("mxnn-chip"+(L.art===a[0]?" on":""),a[1]);c.setAttribute("data-a",a[0]);c.onclick=function(){L.art=L.art===a[0]?"":a[0];alle(fl,"[data-a]",function(y){y.classList.toggle("on",y.getAttribute("data-a")===L.art)});lade(0,0)};fl.appendChild(c)});P.appendChild(fl);
  var dz=el("div","mxnn-dz"),sj=el("select","mxnn-sel"),sm=el("select","mxnn-sel"),sw=el("select","mxnn-sel"),p2=function(n){return (n<10?"0":"")+n},ymd=function(d){return d.getFullYear()+"-"+p2(d.getMonth()+1)+"-"+p2(d.getDate())},
   mon=function(d){var x=new Date(d.getFullYear(),d.getMonth(),d.getDate());x.setDate(x.getDate()-((x.getDay()+6)%7));return x},
   kwn=function(d){var t=new Date(Date.UTC(d.getFullYear(),d.getMonth(),d.getDate())),n=t.getUTCDay()||7;t.setUTCDate(t.getUTCDate()+4-n);var y=new Date(Date.UTC(t.getUTCFullYear(),0,1));return Math.ceil(((t-y)/864e5+1)/7)},
   MN=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"],op=function(se,v,t){var o=el("option","",t);o.value=String(v);se.appendChild(o)};
  op(sj,0,"Jahr: alle");(L.jahre||[]).forEach(function(y){op(sj,y,String(y))});sj.value=String(L.j);op(sm,0,"Monat: alle");MN.forEach(function(n,i){op(sm,i+1,n)});sm.value=String(L.m);
  var wbau=function(){sw.innerHTML="";op(sw,"","Woche: alle");var st,en,a=[];if(L.m){var y=L.j||new Date().getFullYear();st=mon(new Date(y,L.m-1,1));en=new Date(y,L.m,0)}else{en=new Date();st=mon(en);st.setDate(st.getDate()-77)}
   for(var d=new Date(st);d<=en;d.setDate(d.getDate()+7)){var e=new Date(d);e.setDate(e.getDate()+6);a.push([ymd(d),"KW "+kwn(d)+" · "+p2(d.getDate())+"."+p2(d.getMonth()+1)+". bis "+p2(e.getDate())+"."+p2(e.getMonth()+1)+"."])}
   if(!L.m)a.reverse();a.forEach(function(x){op(sw,x[0],x[1])});sw.value=L.wo};
  wbau();sj.onchange=function(){L.j=parseInt(sj.value,10)||0;L.wo="";wbau();lade(0,0)};sm.onchange=function(){L.m=parseInt(sm.value,10)||0;L.wo="";wbau();lade(0,0)};sw.onchange=function(){L.wo=sw.value;lade(0,0)};
  dz.appendChild(sj);dz.appendChild(sm);dz.appendChild(sw);P.appendChild(dz);
  if(DEU){var dk=fc(el("div","mxnn-karte")),dh=btn("mxnn-auf","");dh.appendChild(document.createTextNode("🔮 Deutung"));dh.appendChild(el("span","",deuAuf?"▴":"▾"));dh.onclick=function(){deuAuf=!deuAuf;zeichne()};dk.appendChild(dh);if(deuAuf){DEU.hidden=false;dk.appendChild(DEU)}P.appendChild(dk)}
  if(ATL){var gr=[["Traumzeichen","zeichen"],["Orte","orte"],["Personen","personen"],["Gefühle","gefuehle"],["Bilder","bilder"]].filter(function(a){return (ATL[a[1]]||[]).length>0});
   var ak=fc(el("div","mxnn-karte")),ah=btn("mxnn-auf","");ah.appendChild(document.createTextNode("🗺️ Traumatlas: Was kehrt wieder?"));ah.appendChild(el("span","",atlAuf?"▴":"▾"));ah.onclick=function(){atlAuf=!atlAuf;zeichne()};ak.appendChild(ah);
   if(atlAuf){if(!gr.length)ak.appendChild(el("p","mxnn-info","Dein Atlas füllt sich, sobald du bei einem Traum unter „Mehr dazu“ Traumzeichen, Orte, Personen oder Gefühle antippst."));
    gr.forEach(function(a){ak.appendChild(el("p","mxnn-lb",a[0]));var ch=el("div","mxnn-ch");ATL[a[1]].forEach(function(q){var c=btn("mxnn-chip"+(L.q.toLowerCase()===q[0].toLowerCase()?" on":""),q[0]);c.appendChild(el("small","",q[1]+"×"));
      c.onclick=function(){L.q=L.q.toLowerCase()===q[0].toLowerCase()?"":q[0];L.da=false;zeichne();try{LB.scrollIntoView({block:"start",behavior:"smooth"})}catch(e){}};ch.appendChild(c)});ak.appendChild(ch)});ak.style.marginBottom="12px";ah.style.marginBottom="2px"}
   P.appendChild(ak)}
  var md=el("div","mxnn-md");LB=fc(el("div","mxnn-karte"));md.appendChild(LB);if(breit()){DT=el("div","mxnn-dt");DTB=null;md.appendChild(DT);if(L.sel)zeigeDetail(L.sel);else{var ph=karte("","");ph.appendChild(el("p","mxnn-info","Tippe links einen Traum an, dann steht er hier ganz mit allen Angaben."));DT.appendChild(ph)}}P.appendChild(md);if(!L.da){zListe();lade(0,!ATL)}else zListe()};

 // Deutung: gehört zu „Träume & Deutung“. Am Desktop steht sie rechts neben der Liste, am Handy öffnet sie als Karte.
 // Genau diese Träume an Luna geben (Nummern statt Datum): öffnet die Deutung und startet sofort
 var deuten=function(ids,label){var fn=window.mxtdAnalyse;if(!fn){toast("Die Deutung lässt sich gerade nicht öffnen. Lade die Seite bitte neu.",1);return}deuZeig();setTimeout(function(){if(!fn(ids,"",label))toast("Luna deutet gerade noch einen Traum. Einen Moment bitte.",1)},60)};
 var deuBlatt=function(){if(!DEU)return;var B=blatt("🔮 Traumdeutung mit Luna","");B.m.classList.add("mxnn-breit");if(B.fu.parentNode)B.fu.parentNode.removeChild(B.fu);DEU.hidden=false;B.bd.appendChild(DEU)};
 var deuKarte=function(){var soon=!DEU,db=btn("mxnn-deub"+(soon?" mxnn-soon":""),""),dm=el("span","");db.appendChild(el("i","","🔮"));dm.appendChild(el("b","","Deutung"));dm.appendChild(el("small","",soon?"Bald verfügbar":"Frage dein Traumjournal"));db.appendChild(dm);db.appendChild(el("em","",soon?"bald":"›"));
  db.onclick=soon?function(){var B=blatt("🔮 Deutung","Bald verfügbar");B.bd.appendChild(el("p","mxnn-info","Hier kannst du bald dein Traumjournal befragen: nach Mustern, wiederkehrenden Symbolen und der Bedeutung einzelner Träume."))}:deuBlatt;return db};
 var deuZeig=function(){if(!DEU)return;if(breit()){if(DTB){rTab="deu";rBau()}else{L.sel=0;if(tab==="traeume")zeichne()}}else deuBlatt()};
 // Reiter „Träume & Deutung“ (neue Ansicht): Suche, Zeitraum und Art, darunter links die Liste und rechts die Deutung oder der angetippte Traum
 var ATLF=false,ZR=null,ZB=null,THT=null,THS=null,ZAK=null,CHB=null,MOPEN={},MALL={};
 var traeume2=function(){ZR=el("div","mxnn-zar");var ik1=document.getElementById("mxnn-intro");if(ik1)ik1.style.display="none";ZB=el("div","mxnn-zbar");ZB.hidden=true;var zb=btn("mxnn-trzu","‹");zb.setAttribute("aria-label","Zurück zum Nachtlabor");zb.onclick=function(){geh("nacht")};var bl=!!C.luna;var th=el("div","mxnn-th"),tw=el("span","mxnn-tht");THT=el("b","","Meine Träume");THS=el("small","","");tw.appendChild(THT);tw.appendChild(THS);var su=el("div","mxnn-such"),si=el("input","mxnn-in"),nb=btn("mxnn-pr mxnn-neu","＋ Neuen Traum eintragen");si.type="search";si.maxLength=80;si.placeholder="Traum suchen …";si.value=L.q;si.setAttribute("aria-label","In deinen Träumen suchen");
  si.addEventListener("input",function(){clearTimeout(qt);qt=setTimeout(function(){L.q=si.value.trim();L.ids=null;lade(0,0)},380)});nb.onclick=function(){traumForm(null)};if(!bl){th.appendChild(zb);th.appendChild(tw);P.appendChild(th)}su.appendChild(si);
  var dz=el("div","mxnn-dz mxnn-dz4"),sj=el("select","mxnn-sel"),sm=el("select","mxnn-sel"),sw=el("select","mxnn-sel"),p2=function(n){return (n<10?"0":"")+n},ymd=function(d){return d.getFullYear()+"-"+p2(d.getMonth()+1)+"-"+p2(d.getDate())},
   mon=function(d){var x=new Date(d.getFullYear(),d.getMonth(),d.getDate());x.setDate(x.getDate()-((x.getDay()+6)%7));return x},
   kwn=function(d){var t=new Date(Date.UTC(d.getFullYear(),d.getMonth(),d.getDate())),n=t.getUTCDay()||7;t.setUTCDate(t.getUTCDate()+4-n);var y=new Date(Date.UTC(t.getUTCFullYear(),0,1));return Math.ceil(((t-y)/864e5+1)/7)},
   MN=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"],op=function(se,v,t){var o=el("option","",t);o.value=String(v);se.appendChild(o)};
  sj.setAttribute("aria-label","Jahr");sm.setAttribute("aria-label","Monat");sw.setAttribute("aria-label","Woche");op(sj,0,"Jahr: alle");(L.jahre||[]).forEach(function(y){op(sj,y,String(y))});sj.value=String(L.j);op(sm,0,"Monat: alle");MN.forEach(function(n,i){op(sm,i+1,n)});sm.value=String(L.m);
  var wbau=function(){sw.innerHTML="";op(sw,"","Woche: alle");var st,en,a=[];if(L.m){var y=L.j||new Date().getFullYear();st=mon(new Date(y,L.m-1,1));en=new Date(y,L.m,0)}else{en=new Date();st=mon(en);st.setDate(st.getDate()-77)}
   for(var d=new Date(st);d<=en;d.setDate(d.getDate()+7)){var e=new Date(d);e.setDate(e.getDate()+6);a.push([ymd(d),"KW "+kwn(d)+" · "+p2(d.getDate())+"."+p2(d.getMonth()+1)+". bis "+p2(e.getDate())+"."+p2(e.getMonth()+1)+"."])}
   if(!L.m)a.reverse();a.forEach(function(x){op(sw,x[0],x[1])});sw.value=L.wo};
  wbau();sj.onchange=function(){L.j=parseInt(sj.value,10)||0;L.wo="";wbau();lade(0,0)};sm.onchange=function(){L.m=parseInt(sm.value,10)||0;L.wo="";wbau();lade(0,0)};sw.onchange=function(){L.wo=sw.value;lade(0,0)};
  var sa=el("div","mxnn-ma"),sab=btn("mxnn-sel mxnn-mab",""),sap=el("div","mxnn-map"),AR=[["nacht","🌙 Träume nachts"],["mittag","☀️ Träume mittags"],["klar","✨ Klartraum"],["praeluzid","🌗 Präluzid"],["astral","🌌 Astral"],["hypno","🌀 Hypnagog"]];
  if(!L.arten)L.arten=[];
  var saTxt=function(){var a=L.arten,n=a.length;if(!n)return "Art: alle (auch Hypnagog)";if(n===2&&a.indexOf("nacht")>-1&&a.indexOf("mittag")>-1)return "Alle Träume";if(n===1)return AR.filter(function(x){return x[0]===a[0]})[0][1];return n+" Arten gewählt"};
  var saBau=function(){sab.textContent=saTxt()+" ▾";sap.innerHTML="";var qk=el("div","mxnn-maq");[["Alle Träume",["nacht","mittag"]],["Alles zeigen",[]]].forEach(function(q){var b=btn("mxnn-chip",q[0]);b.onclick=function(){L.arten=q[1].slice();saBau();lade(0,0)};qk.appendChild(b)});sap.appendChild(qk);
   AR.forEach(function(x){var lb=el("label","mxnn-mal"),cb=document.createElement("input");cb.type="checkbox";cb.checked=L.arten.indexOf(x[0])>-1;cb.onchange=function(){var k=L.arten.indexOf(x[0]);if(cb.checked&&k<0)L.arten.push(x[0]);if(!cb.checked&&k>-1)L.arten.splice(k,1);sab.textContent=saTxt()+" ▾";lade(0,0)};lb.appendChild(cb);lb.appendChild(el("span","",x[1]));sap.appendChild(lb)})};
  sab.setAttribute("aria-label","Art wählen, mehrere möglich");sab.onclick=function(e){e.stopPropagation();sap.hidden=!sap.hidden};sap.hidden=false;sap.onclick=function(e){e.stopPropagation()};
  saBau();sa.appendChild(sab);sa.appendChild(sap);
  dz.appendChild(sj);dz.appendChild(sm);dz.appendChild(sw);
  var md=el("div","mxnn-md"),lk0=fc(el("div","mxnn-karte mxnn-tbk"));LB=el("div","mxnn-tbl");if(bl){th.appendChild(tw);lk0.appendChild(th)}lk0.appendChild(nb);lk0.appendChild(su);if(C.fv){var fa=el("a","mxnn-fvl","");fa.href=C.fv;fa.setAttribute("data-mxfv","1");fa.setAttribute("data-mxfv-b","tr");fa.hidden=true;lk0.appendChild(fa);var kl=btn("mxnn-kil","✨ Finden & Verstehen: klug suchen");kl.title="Intelligent suchen: Person, Gefühl, Zeitraum oder eine ganze Frage an deine Träume";kl.onclick=function(){var f=W.querySelector("a[data-mxfv]");if(f)f.click()};lk0.appendChild(kl)}
  var pr=el("div","mxnn-pills"),pn=el("div","mxnn-pnl"),PN={},PB={},aktiv="",ac=el("div","mxnn-achips");
  var pillT=function(){var z=!!(L.j||L.m||L.wo),a=!!((L.arten&&L.arten.length)||L.nichts),pf=function(k,t,on){PB[k].textContent=t+(on?" ●":"")+(aktiv===k?" ▴":" ▾");PB[k].classList.toggle("on",aktiv===k||on)};pf("z","Nach Datum",z);pf("a","Nach Art",a)};
  [["z","Datum",dz],["a","Art",sap]].forEach(function(q){var b=btn("mxnn-pill","");PB[q[0]]=b;var box=el("div","mxnn-pbox");box.hidden=true;box.appendChild(q[2]);if(q[0]==="a")box.appendChild(ZR);PN[q[0]]=box;b.onclick=function(e){e.stopPropagation();aktiv=aktiv===q[0]?"":q[0];for(var k in PN)PN[k].hidden=k!==aktiv;pillT()};pr.appendChild(b);pn.appendChild(box)});
  var chipsBau=function(){ac.innerHTML="";var add=function(t,fn){var c=btn("mxnn-ac",t+" ×");c.onclick=fn;ac.appendChild(c)};
   if(L.j)add("Jahr "+L.j,function(){L.j=0;sj.value="0";L.wo="";wbau();lade(0,0)});
   if(L.m)add(MN[L.m-1],function(){L.m=0;sm.value="0";L.wo="";wbau();lade(0,0)});
   if(L.wo)add("Woche",function(){L.wo="";sw.value="";lade(0,0)});
   (L.arten||[]).forEach(function(k){var n=AR.filter(function(x){return x[0]===k})[0];add(n?n[1]:k,function(){L.arten.splice(L.arten.indexOf(k),1);saBau();lade(0,0)})});
   if(L.nichts)add("💤 Nichts erinnert",function(){L.nichts=0;lade(0,0)});
   ac.hidden=!ac.children.length};
  CHB=function(){pillT();chipsBau();if(ZB)ZB.hidden=!SELM};
  lk0.appendChild(pr);lk0.appendChild(pn);lk0.appendChild(ac);
  if(DEU){var dk=el("div","mxnn-dk"),dkk=el("div","mxnn-dkk"),dki=el("img",""),dkw=el("div",""),dkb=el("div","mxnn-dkb"),dkn=function(t,fn){var b=btn("mxnn-dkx",t);b.onclick=fn;b.addEventListener("click",function(){alle(dkb,"button",function(x){x.classList.toggle("mxnn-dka",x===b)})});dkb.appendChild(b);return b};dki.src=C.limg||"";dki.alt="Luna";dkw.appendChild(el("b","","Traumdeutung mit Luna"));dkw.appendChild(el("p","","Erzähl mir einen Traum oder wähle einen aus deinem Traumjournal. Ich deute ihn für dich."));dkk.appendChild(dki);dkk.appendChild(dkw);dk.appendChild(dkk);
   var weg=function(m){deuZeig();if(window.mxtdWeg)window.mxtdWeg(m)};dkn("✍️ Traum erzählen",function(){weg("traum")}).classList.add("mxnn-dka");ZAK=dkn("📖 Traum auswählen",function(){toast("Du hast noch keinen Traum eingetragen. Tippe auf „Traum erzählen“, dann deutet Luna ihn direkt.",1)});dkn("💬 Frage stellen",function(){weg("")});dkn("📚 Meine Deutungen",function(){deuZeig();setTimeout(function(){var x=document.getElementById("mxtd-md");if(x)x.scrollIntoView({block:"start"})},350)});dk.appendChild(dkb);P.appendChild(dk)}else lk0.appendChild(deuKarte());
  CHB();lk0.appendChild(LB);lk0.appendChild(ZB);md.appendChild(lk0);
  if(breit()){DT=el("div","mxnn-dt");md.appendChild(DT);DTB=null;RB=[];if(DEU){var rb=el("div","mxnn-fl");rb.style.marginBottom="10px";[["traum","📖 Traum"],["deu","🔮 Deutung"]].forEach(function(a){var c=btn("mxnn-chip"+(rTab===a[0]?" on":""),a[1]);c.setAttribute("data-r",a[0]);c.style.flex="1";c.onclick=function(){rTab=a[0];rBau()};RB.push(c);rb.appendChild(c)});DT.appendChild(rb);DTB=el("div","");DT.appendChild(DTB);rBau()}else if(L.sel)zeigeDetail(L.sel);else{var ph=karte("","");ph.appendChild(el("p","mxnn-info","Tippe links einen Traum an, dann steht er hier ganz mit allen Angaben."));DT.appendChild(ph)}}P.appendChild(md);
  if(C.set){var sl=el("a","mxnn-lk","📥 Träume importieren oder exportieren: in den Settings");sl.href=C.set;sl.style.marginTop="4px";P.appendChild(sl)}
  if(!L.da){zListe();lade(0,1)}else zListe()};

 var leiter=function(lt){var fertig=lt.s.filter(function(x){return x.ok}).length,lk=karte("🪜 Meine Klartraum-Leiter",fertig+" von "+lt.s.length);lk.appendChild(el("p","mxnn-info","Sieben Stufen auf dem Weg zum Klartraum. Jede Stufe hakt sich von selbst ab, sobald du genug Träume, Reality Checks oder Klarträume eingetragen hast."));lt.s.forEach(function(x,i){var dr=i===lt.dran,r=el("div","mxnn-ls"+(x.ok?" ok":(dr?" dran":" zu"))),m=el("span","");r.appendChild(el("i","",x.ok?"✓":String(i+1)));m.appendChild(el("b","",x.t));m.appendChild(el("small","",x.s));
   if(dr){var fb=el("span","mxnn-fb"),u=el("u","");u.style.width=Math.round(100*x.n/x.z)+"%";fb.appendChild(u);m.appendChild(fb)}r.appendChild(m);r.appendChild(el("em","",x.ok?"geschafft":(dr?x.n+" von "+x.z:"")));lk.appendChild(r)});return lk};
 var weg0=function(cb){if(WEGL)return;WEGL=true;post({o:"weg"},function(er,d){WEGL=false;if(er||!d||!d.weg){toast(er||"Das lässt sich gerade nicht laden.",1);leiterAuf=false;return}WEG=d.weg;cb()})};
 // Reiter „Mein Weg“
 var weg=function(){if(!WEG){P.appendChild(el("p","mxnn-lade","Lädt …"));post({o:"weg"},function(er,d){if(tab!=="weg")return;if(er||!d||!d.weg){P.innerHTML="";P.appendChild(el("p","mxnn-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;zeichne()});return}
  var lt=WEG.leiter||{s:[],dran:-1},z=WEG.z||{};
  var bk=karte("Meine letzten 28 Nächte",z.n30?z.quote+" % erinnert":""),bd=el("div","mxnn-band"),band=WEG.band||[];band.forEach(function(x,i){var d=el("i",(x.c?"c"+x.c:(x.s||""))+(x.k?" kk":"")+(i===band.length-1?" h":""));d.title=x.l+(x.c==="nm"?": nachts und mittags erinnert":(x.c==="n"?": nachts erinnert":(x.c==="m"?": mittags erinnert":(x.c==="0"?": nichts erinnert":": kein Eintrag"))))+(x.k?" · Klartraum oder Astralreise":"");bd.appendChild(d)});bk.appendChild(bd);
  var lg=el("div","mxnn-leg");[["Nachts erinnert","#7c4dff"],["Mittags erinnert","#f08a24"],["Nachts und mittags: geteilt","linear-gradient(90deg,#7c4dff 50%,#f08a24 50%)"],["Klartraum oder Astralreise: gelber Rand","#e0b040"],["Nichts erinnert","#b9b4cc"],["Kein Eintrag","#eceaf5"]].forEach(function(a){var s=el("span",""),d=el("i","");d.style.background=a[1];s.appendChild(d);s.appendChild(document.createTextNode(a[0]));lg.appendChild(s)});bk.appendChild(lg);var lk0=leiter(lt);
  var zk=karte("In Zahlen",""),zg=el("div","mxnn-zk");[[z.er||0,"Träume"],[z.jetzt||0,"Eingetragene Träume in Folge"],[z.klar||0,"Klar­träume"],[z.astral||0,"Astral­reisen"],[z.tz||0,"Traum­zeichen"],[z.rc7||0,"Checks in 7 Tagen"]].forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));zg.appendChild(d)});zk.appendChild(zg);
  var it=WEG.int||{l:[],w:[0,0,0],mit:0},ik=karte("Welche Intention wirkt bei dir?",it.mit?it.mit+(it.mit===1?" Nacht":" Nächte"):"");
  if(!it.l.length)ik.appendChild(el("p","mxnn-info","Setz morgens eine Intention, wiederhole sie tagsüber und trag danach deine Träume ein. Dann siehst du hier, was bei dir wirkt."));
  it.l.forEach(function(a){var r=el("div","mxnn-ir"),fb=el("span","mxnn-fb"),u=el("u","");var lt=el("span","");lt.appendChild(el("b","",a[0]));if(a[3])lt.appendChild(el("small","",a[3]));r.appendChild(lt);r.appendChild(el("em","",a[1]+(a[1]===1?" Nacht":" Nächte")+" gewirkt von "+a[2]));u.style.width=Math.round(100*a[1]/Math.max(1,a[2]))+"%";fb.appendChild(u);r.appendChild(fb);ik.appendChild(r)});
  var ws=it.w[0]+it.w[1]+it.w[2];if(ws){ik.appendChild(el("p","mxnn-lb","Dein Gefühl am Morgen"));var wg=el("div","mxnn-zk");[[it.w[0],"Ja"],[it.w[1],"Ein wenig"],[it.w[2],"Nein"]].forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));wg.appendChild(d)});ik.appendChild(wg)}
  bk.classList.add("mxnn-w1");zk.classList.add("mxnn-w2");lk0.classList.add("mxnn-w3");ik.classList.add("mxnn-w4");P.appendChild(bk);P.appendChild(zk);P.appendChild(lk0);P.appendChild(ik)};

 // Reiter „Mein Weg“ (neue Ansicht): vier Wege mit Stufen, 28 Nächte, Zahlen, was bei dir wirkt
 var WSEL="";
 var weg2=function(){if(!WEG){P.appendChild(el("p","mxnn-lade","Lädt …"));post({o:"weg"},function(er,d){if(tab!=="weg"&&!(MG&&tab==="nacht"))return;if(er||!d||!d.weg){P.appendChild(el("p","mxnn-je",er||"Das lässt sich gerade nicht laden."));return}WEG=d.weg;zeichne()});return}
  var wg=WEG.wege||{},z=WEG.z||{},zp=WEG.zp||{},fertig=function(w){return (w.s||[]).filter(function(x){return x.ok}).length};if(!WSEL||!wg[WSEL])WSEL=(H.x&&wg[H.x.f])?H.x.f:"klar";
  var g=el("div","mxnn-wt");(C.fk||[]).forEach(function(a){var w=wg[a[0]]||{s:[]},n=fertig(w),t=btn("mxnn-pf"+(!MG&&WSEL===a[0]?" on":""),""),fb=el("span","mxnn-fb"),u=el("u","");t.style.setProperty("--f",MG?"#7c4dff":a[4]);
   t.appendChild(el("i","",a[1]));t.appendChild(el("b","",a[2]));t.appendChild(el("small","","Stufe "+n+" von "+w.s.length+(MG&&H.x&&H.x.f===a[0]?" · Mein Fokus":"")));u.style.width=Math.round(100*n/Math.max(1,w.s.length))+"%";fb.appendChild(u);t.appendChild(fb);
   t.onclick=function(){if(WSEL===a[0])return;WSEL=a[0];zeichne()};g.appendChild(t)});if(!MG)P.appendChild(g);
  if(MG){var fr=el("div","mxnn-rh");fr.style.setProperty("--f","#2fb37a");P.appendChild(fr);var h2=el("h3","mxnn-sh2 mxnn-sh3","Im Überblick");h2.style.setProperty("--f","#2fb37a");fr.appendChild(h2);var g2=el("div","mxnn-wt mxnn-wt5 "+"mxnn-n4"),hatD=(z.er||0)>0||(H.tr||[]).length>0;if(!hatD)fr.appendChild(el("p","mxnn-info","Hier siehst du bald, was bei dir wirkt und was in deinen Träumen wiederkehrt. Das erscheint ab deinem ersten Traum. Deine Zahlen und deine Traumkurve findest du hier unter „Mein Fortschritt“."));[["ww","🧪","Was wirkt","Technik und Intention"],["ak","🗺️","Traumatlas","Was wiederkehrt"]].forEach(function(a){var t=btn("mxnn-pf"+(a[4]?" mxnn-dg":""),""),sp=el("span","");t.style.setProperty("--f","#2fb37a");t.appendChild(el("i","",a[1]));t.appendChild(el("b","",a[2]));t.appendChild(el("small","",a[3]));if(a[0]==="lu"&&!RWK)t.className+=" mxnn-br2";t.onclick=a[4]?function(){gesperrt(a[2],a[0])}:function(){NK="";ovK="a:"+a[0];zeichne()};g2.appendChild(t)});var uf=window.mxfnEk?window.mxfnEk("nacht","#2fb37a","rd"):null;if(uf&&hatD){var kz0=uf.querySelector(".kz"),sm0=uf.querySelector(".tx small");if(sm0)sm0.textContent="Deine Auswertung";if(kz0)kz0.style.display="none";uf.style.setProperty("--f","#2fb37a");g2.insertBefore(uf,g2.firstChild)}else if(uf)fr.appendChild(uf);if(hatD)fr.appendChild(g2);if(C.v2){var tt=btn("mxnn-trtile"+(hatD?" mxnn-trin":""),"");tt.appendChild(el("i","","🔮"));var tm=el("span","");tm.appendChild(el("b","","Deine Träume"));tm.appendChild(el("small","","+ Traumdeutung"));tt.appendChild(tm);tt.appendChild(el("em","","›"));tt.onclick=function(){geh("traeume")};if(hatD)g2.appendChild(tt);else fr.appendChild(tt)}}
  var wr=el("div","mxnn-wg"),kopf=function(k,t,r){var h=el("div","mxnn-kt");h.appendChild(el("span","",t));if(r)h.appendChild(el("small","",r));k.appendChild(h)},neu=function(c,kl){var k=el("div","mxnn-karte "+kl);k.style.setProperty("--c",c);return k};
  var w=wg[WSEL]||{s:[],dran:-1,i:""},fa=FK(WSEL),lk=neu(fa[4],"mxnn-p1");kopf(lk,fa[1]+" "+fa[3],fertig(w)+" von "+w.s.length);if(w.i)lk.appendChild(el("p","mxnn-info",w.i));
  w.s.forEach(function(x,i){var dr=i===w.dran,r=el("div","mxnn-ls"+(x.ok?" ok":(dr?" dran":" zu"))),m=el("span","");r.appendChild(el("i","",x.ok?"✓":String(i+1)));m.appendChild(el("b","",x.t));m.appendChild(el("small","",x.s));
   if(dr&&x.z>1){var fb=el("span","mxnn-fb"),u=el("u","");u.style.width=Math.round(100*x.n/x.z)+"%";fb.appendChild(u);m.appendChild(fb)}r.appendChild(m);r.appendChild(el("em","",x.ok?"geschafft":(dr?(x.z>1?x.n+" von "+x.z:"als Nächstes"):"")));lk.appendChild(r)});wr.appendChild(lk);
  var bk=neu("#2a1670","mxnn-p2"),bd=el("div","mxnn-band"),band=WEG.band||[];kopf(bk,"Meine letzten 28 Nächte",z.n30?z.quote+" % erinnert":"");
  band.forEach(function(x,i){var d=el("i",(x.c?"c"+x.c:(x.s||""))+(x.kl?" kk":"")+(x.a?" ka":"")+(x.y?" hy":"")+(i===band.length-1?" h":""));d.title=x.l+(x.c==="nm"?": nachts und mittags erinnert":(x.c==="n"?": nachts erinnert":(x.c==="m"?": mittags erinnert":(x.c==="0"?": kein Traum erinnert":": kein Eintrag"))))+(x.kl?" · Klartraum":"")+(x.a?" · Astral":"")+(x.y?" · Hypnagog":"");bd.appendChild(d)});bk.appendChild(bd);
  var lg=el("div","mxnn-leg");[["Nachts erinnert","#7c4dff",""],["Mittags erinnert","#f08a24",""],["Klartraum","#fff","inset 0 0 0 3px #e0b040"],["Astral","#fff","inset 0 0 0 3px #c2417d"],["Hypnagog","#0e8aa8","r"],["Nichts erinnert","#b9b4cc",""],["Kein Eintrag","#eceaf5",""]].forEach(function(a){var s=el("span",""),d=el("i","");d.style.background=a[1];if(a[2]==="r")d.style.borderRadius="50%";else if(a[2])d.style.boxShadow=a[2];s.appendChild(d);s.appendChild(document.createTextNode(a[0]));lg.appendChild(s)});bk.appendChild(lg);wr.appendChild(bk);
  var zk=neu("#3b5bdb","mxnn-p3"),zg=el("div","mxnn-zk");kopf(zk,"In Zahlen","");[[z.er||0,"Träume"],[z.jetzt||0,"Eingetragene Träume in Folge"],[z.klar||0,"Klar­träume"],[zp.hy||0,"Hypnagog"],[zp.av||0,"Astral-Übungen"],[z.astral||0,"Astral­reisen"]].forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));zg.appendChild(d)});zk.appendChild(zg);wr.appendChild(zk);
  var tw=WEG.tw||[],tk=neu("#2fb37a","mxnn-p4");kopf(tk,"🧪 Welche Technik wirkt bei dir?","");
  if(!tw.length)tk.appendChild(el("p","mxnn-info","Nimm dir abends in „Heute“ ein Experiment vor und trag am Morgen ein, was war. Dann siehst du hier, was bei dir wirkt."));
  tw.forEach(function(a){var r=el("div","mxnn-ir"),fb=el("span","mxnn-fb"),u=el("u",""),lt=el("span","");lt.appendChild(el("b","",a[0]));lt.appendChild(el("small","",a[3]));r.appendChild(lt);r.appendChild(el("em","",a[1]+" von "+a[2]+(a[2]===1?" Nacht":" Nächten")));u.style.width=Math.round(100*a[1]/Math.max(1,a[2]))+"%";fb.appendChild(u);r.appendChild(fb);tk.appendChild(r)});
  tk.appendChild(el("p","mxnn-info","So füllt sich das: Wähle abends in „Heute“ ein Experiment mit einer Technik und trag am Morgen ein, was war. Nur diese Nächte zählen hier."));if(tw.length)tk.appendChild(el("p","mxnn-leg2","Gezählt wird der Morgen danach: Traum notiert, Klartraum oder präluzid, Hypnagog-Eintrag, Astral ab Vibrationen."));wr.appendChild(tk);
  var it=WEG.int||{l:[],w:[0,0,0],mit:0},ik=neu("#d9a441","mxnn-p5");kopf(ik,"Welche Intention wirkt bei dir?",it.mit?it.mit+(it.mit===1?" Nacht":" Nächte"):"");
  if(!it.l.length)ik.appendChild(el("p","mxnn-info","Setz morgens eine Intention, wiederhole sie tagsüber und trag danach deine Träume ein. Dann siehst du hier, was bei dir wirkt."));
  var izeile=function(a){var r=el("div","mxnn-ir"),lt=el("span","");lt.appendChild(el("b","",a[0]));if(a[3])lt.appendChild(el("small","",a[3]));r.appendChild(lt);
   if(a[2]<2){r.appendChild(el("em","","erst 1 Nacht"));return r}
   var fb=el("span","mxnn-fb"),u=el("u","");r.appendChild(el("em","",a[1]+" von "+a[2]+" Nächten gewirkt"));u.style.width=Math.round(100*a[1]/Math.max(1,a[2]))+"%";fb.appendChild(u);r.appendChild(fb);return r};
  var iw=el("div","");it.l.forEach(function(a,n){var r=izeile(a);if(n>=5)r.hidden=true;iw.appendChild(r)});ik.appendChild(iw);
  if(it.l.length>5){var im=btn("mxnn-gh","Alle "+it.l.length+" anzeigen");im.onclick=function(){iw.querySelectorAll("[hidden]").forEach(function(y){y.hidden=false});im.hidden=true};ik.appendChild(im)}
  var ws=it.w[0]+it.w[1]+it.w[2];if(ws){ik.appendChild(el("p","mxnn-lb","Dein Gefühl am Morgen"));var wgf=el("div","mxnn-zk");[[it.w[0],"Ja"],[it.w[1],"Ein wenig"],[it.w[2],"Nein"]].forEach(function(a){var d=el("div","");d.appendChild(el("b","",String(a[0])));d.appendChild(el("small","",a[1]));wgf.appendChild(d)});ik.appendChild(wgf)}wr.appendChild(ik);
  var ak=neu("#e0709a","mxnn-p6");kopf(ak,"🗺️ Traumatlas: Was kehrt wieder?",ATL&&ATL.n?ATL.n+(ATL.n===1?" Traum":" Träume"):"");wr.appendChild(ak);
  if(!ATL){if(ATLF)ak.appendChild(el("p","mxnn-je","Der Atlas lässt sich gerade nicht laden."));else{ak.appendChild(el("p","mxnn-lade","Lädt …"));post({o:"atlas"},function(er){if(er)ATLF=true;if(tab==="weg"||(MG&&tab==="nacht"))zeichne()})}}
  else{var agr=[["Traumzeichen","zeichen"],["Orte","orte"],["Personen","personen"],["Gefühle","gefuehle"],["Bilder","bilder"]].filter(function(a){return (ATL[a[1]]||[]).length>0});
   if(!agr.length)ak.appendChild(el("p","mxnn-info",ATL.n<5?"Der Atlas liest deine Traumtexte und zeigt, was wiederkehrt. Ab 5 Träumen füllt er sich (bisher "+ATL.n+").":"In deinen Traumtexten kehrt bisher nichts Auffälliges wieder."));
   else{ak.appendChild(el("p","mxnn-info","Tippe etwas an, dann siehst du alle Träume dazu."));var ag2=el("div","mxnn-atg");var AC={zeichen:"#d9a441",orte:"#2f8f6f",personen:"#3f6fb5",gefuehle:"#c25b6e",bilder:"#0e9aa7"};agr.forEach(function(a){var q0=el("div","mxnn-atk");q0.style.setProperty("--c",AC[a[1]]||"#2fb37a");q0.appendChild(el("p","mxnn-atkh",a[0]));var ch=el("div","mxnn-ch");var mh=null;ATL[a[1]].forEach(function(q,qi){var cb=btn("mxnn-chip",q[0]);cb.appendChild(el("small","",q[1]+"×"));cb.onclick=function(){L.q=q[0];L.da=false;L.sel=0;geh("traeume")};if(qi>=6)cb.hidden=true;ch.appendChild(cb)});if(ATL[a[1]].length>6){mh=btn("mxnn-chip mxnn-mehr","Mehr …");mh.onclick=function(){alle(ch,"[hidden]",function(y){y.hidden=false});mh.hidden=true};ch.appendChild(mh)}q0.appendChild(ch);ag2.appendChild(q0)});ak.appendChild(ag2)}
   (function(){if((ATL.vor||[]).length){var vb=el("div","mxnn-bx mxnn-vor");vb.appendChild(el("p","mxnn-lb3","Kehrt oft wieder: als Traumzeichen übernehmen?"));(ATL.vor||[]).forEach(function(v){var z=el("div","mxnn-vz"),ab=btn("mxnn-gh","+ Zeichen");z.appendChild(el("span","","„"+v[0]+"“ · "+v[1]+" Träume"));ab.onclick=function(){ab.disabled=true;post({o:"zneu",name:v[0]},function(er){ab.disabled=false;if(er){toast(er,1);return}zeichne()})};z.appendChild(ab);vb.appendChild(z)});vb.style.marginTop="10px";ak.appendChild(vb)}
    if(ATL.n>0&&!C.atn){var nb=el("div","mxnn-bx"),nk=btn("mxnn-pr","🔎 Alle Träume einmalig durchsuchen und nachtragen");nb.style.marginTop="10px";nb.appendChild(el("p","mxnn-info","Auch importierte Träume. Was in den Texten gefunden wird (Orte, Personen, Gefühle, Bilder, deine Traumzeichen), kommt bei den Träumen dazu. Was schon eingetragen ist, bleibt."));nk.style.width="100%";nk.onclick=function(){nk.disabled=true;nk.textContent="Durchsucht …";post({o:"atlasnach"},function(er,d){if(er){nk.disabled=false;nk.textContent="🔎 Alle Träume einmalig durchsuchen und nachtragen";toast(er,1);return}C.atn=1;toast("In "+(d&&d.nach||0)+(d&&d.nach===1?" Traum":" Träumen")+" nachgetragen.");zeichne()})};nb.appendChild(nk);ak.appendChild(nb)}
    else if(C.atn)ak.appendChild(el("p","mxnn-info","Deine bisherigen Träume sind durchsucht. Neue Träume liest der Atlas automatisch."))})()}
  var ww=null;if(MG){ww=el("div","mxnn-wwk");ww.appendChild(tk);ww.appendChild(ik)}
  if(MG){var ovO=function(k){var old=W.querySelector(".mxnn-ov");if(old)old.remove();var o=el("div","mxnn-ov"),c=el("div","mxnn-ovc"),x=btn("mxnn-ovx","✕");x.setAttribute("aria-label","Schließen");var zu=function(){ovK="";o.remove()};x.onclick=zu;o.addEventListener("click",function(e){if(e.target===o)zu()});c.appendChild(x);var km={bk:bk,zk:zk,tk:tk,ik:ik,ww:ww,ak:ak,wk:RWK};if(k==="weg"){c.appendChild(lk)}else if(km[k.slice(2)]){var q=el("div","mxnn-wg mxnn-ov1");q.appendChild(km[k.slice(2)]);c.appendChild(q)}o.appendChild(c);W.appendChild(o)};if(ovK)ovO(ovK);return}P.appendChild(wr)};

 var zeichne=function(){cc=0;P.innerHTML="";var ik0=document.getElementById("mxnn-intro");if(ik0)ik0.style.display="";var oz=W.querySelector(".mxnn-rs");if(oz)oz.remove();var oi=document.querySelector("#mxnn-intro .mxnn-ir");if(oi)oi.remove();W.classList.remove("mxnn-gf");if(window.mxnnIntroSync)setTimeout(window.mxnnIntroSync,0);if(tab!=="nacht"){NK="";var on=W.querySelector(".mxnn-ovn");if(on)on.remove()}LB=null;DT=null;ZL=null;P.className="mxnn-pane"+(tab==="weg"&&!C.v2?" mxnn-cols":" mxnn-one");if(tab==="traeume"){if(C.v2)traeume2();else traeume()}else if(tab==="weg"){if(C.v2)weg2();else weg()}else if(C.v2&&H.x){nacht2();weg2()}else nacht()};
 var geh=function(t){tab=t;alle(W,".mxnn-tabs button",function(x){x.classList.toggle("on",x.getAttribute("data-t")===t)});zeichne();try{W.scrollIntoView({block:"start"})}catch(e){}};
 document.addEventListener("keydown",function(e){if(e.key==="Escape"&&(ovK||NK)){ovK="";NK="";alle(W,".mxnn-ov",function(o){o.remove()})}});
 W.querySelector(".mxnn-tabs").addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-t]"):null;if(!b)return;tab=b.getAttribute("data-t");alle(W,".mxnn-tabs button",function(x){x.classList.toggle("on",x===b)});zeichne()});
 document.addEventListener("mx:schnell",function(e){var a=(e.detail||{}).a;if(a==="traum"||a==="hyp")post({o:"heute"},function(er){if(!er)zeichne()})}); // Schnelleintrag: neuer Traum erscheint ohne Neuladen
 if(C.qt){post({o:"tget",id:C.qt},function(er,d){if(!er&&d&&d.t)traumForm(d.t)});try{var qu=new URL(location.href);qu.searchParams.delete("qt");history.replaceState(null,"",qu.toString())}catch(e){}}
 if(C.tab==="traeume")geh(C.tab);else{if(C.tab==="rb"&&RWK&&C.v2)ovK="a:wk";zeichne();if(C.tab==="weg"&&MG){setTimeout(function(){var h=W.querySelector(".mxnn-sh2");if(h)try{h.scrollIntoView({block:"start"})}catch(e){}},300)}}
})();
JS . '</script>';
}
