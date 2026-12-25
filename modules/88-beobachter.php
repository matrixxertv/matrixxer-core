<?php
/**
 * Matrixxer Core: Beobachter (Präfix mxbo_)
 * Kachel im BaseCamp mit zwei Reitern:
 *  1. Aspekte: Aspektwechsel zählen (mit Situation), Wissen zu Ego, Aspekten und Beobachter, Werkzeug, Auswertung.
 *  2. Reality Switch: Reality Switch und Traumzeichen notieren, Wissen, Werkzeug, Auswertung.
 * Nur die Person selbst sieht ihre Einträge.
 * Grundlage: Video "Die 12 Aspekte und Rollen" (Matrixxer) und Artikel von matrixblogger.de.
 */
defined( 'ABSPATH' ) || exit;

function mxbo_url() { return function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'beobachter' ) ) : home_url( '/community/?ansicht=beobachter' ); }
function mxbo_arten() {
	return array(
		'a' => array( '🎭', 'Aspektwechsel', 'Ich habe bemerkt, dass ich in eine andere Rolle gewechselt bin.' ),
		's' => array( '🔀', 'Reality Switch', 'Etwas ist plötzlich anders oder passt nicht ins Bild: ein Mikro-Filmriss, ein Glitch, ein Déjà-vu, ein Ort, Ding oder eine Erinnerung.' ),
		't' => array( '✨', 'Traumzeichen im Alltag', 'Luzid werden im Alltag heißt, den Alltag als Traum zu durchschauen. Der beste Weg dahin ist das Wundern: Du trainierst, auch im Wachleben Traumzeichen zu bemerken. Der Verstand rechtfertigt und filtert nämlich fast alles weg und sucht sofort eine Erklärung. Trag ein, was ungewöhnlich war, und lass es erst einmal unerklärt stehen.' ),
	);
}
// Reiter 'a' = Aspekte, Reiter 's' = Reality Switch
function mxbo_gruppen() { return array( 'a' => array( 'a' ), 's' => array( 's', 't' ) ); }
// Seit 1.888.0 die 12 Hauptaspekte (modules/142-hauptaspekte.php); die frühere Liste der 16 Hauptaspekte gilt nur noch, wenn das Modell fehlt
function mxbo_aspekte() {
	if ( function_exists( 'mxha_namen' ) && mxha_namen() ) { return mxha_namen(); }
	return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Schüchterne', 'Der Lügner', 'Der Helfer', 'Der Kontrollierende', 'Der Müde', 'Das Kind', 'Die Chef-Rolle', 'Die Partner-Rolle' );
}
// Gültige Wahl für „Wer ist am Steuer?“ und ähnliche Auswahlen: einer der 12 Aspekte oder seine integrierte Seite (seit 1.970.0). Gibt den sauberen Namen zurück oder ''.
function mxbo_wahl( $w ) {
	$w = trim( (string) $w ); if ( '' === $w ) { return ''; }
	if ( in_array( $w, array_map( 'strval', (array) mxbo_aspekte() ), true ) ) { return $w; }
	return function_exists( 'mxha_int_sauber' ) ? mxha_int_sauber( $w ) : '';
}
function mxbo_situationen() {
	return array( 'Arbeit', 'Zuhause', 'Partner', 'Familie', 'Freunde', 'Behörde / Amt', 'Telefon', 'Streit', 'Social Media', 'Allein', 'Unterwegs' );
}
function mxbo_zeitpunkte() { return array( 'Morgens', 'Mittags', 'Nachmittags', 'Abends', 'Nachts', 'Immer vor dem Schlafen', 'Immer wenn ich müde bin', 'Immer wenn ich gestresst bin', 'Immer wenn ich allein bin', 'Am Wochenende', 'Vor wichtigen Terminen', 'Bei Kritik' ); }
function mxbo_sit_gruppen() {
	return array(
		'Wo' => array( '&#128205;', array( 'Zuhause', 'Arbeit', 'Unterwegs', 'Im Auto', 'Öffentliche Verkehrsmittel', 'Einkaufen', 'Restaurant / Café', 'Natur', 'Behörde / Amt', 'Arzt / Klinik', 'Social Media', 'Telefon', 'Bei anderen zu Hause', 'Veranstaltung', 'Urlaub / Reise', 'Im Bett', 'Beim Sport' ) ),
		'Mit wem' => array( '&#128101;', array( 'Allein', 'Partner', 'Familie', 'Eltern', 'Kinder', 'Geschwister', 'Freunde', 'Kollegen', 'Chef / Vorgesetzte', 'Kunden', 'Nachbarn', 'Fremde', 'Gesellschaft / Menschenmenge', 'Haustiere', 'Online-Kontakte', 'Ex-Partner', 'Ärzte / Therapeuten' ) ),
		'Wann / Anlass' => array( '&#128368;', array( 'Morgens', 'Mittags', 'Nachmittags', 'Abends', 'Nachts', 'Beim Aufwachen', 'Immer vor dem Schlafen', 'Am Wochenende', 'Streit', 'Bei Kritik', 'Immer wenn ich gestresst bin', 'Immer wenn ich müde bin', 'Immer wenn ich allein bin', 'Vor wichtigen Terminen', 'Nach dem Essen', 'Bei Zeitdruck', 'Bei Lärm / Reizüberflutung' ) ),
	);
}
// Kacheln statt Auswahlliste: mehrere antippbar, der Wert steht in einem versteckten Feld (getrennt mit " · ")
function mxbo_sit_kacheln( $id ) {
	$h = '<details class="mxbo-dd"><summary><span class="mxbo-ddt">Auswählen …</span></summary><div class="mxbo-sk"><input type="hidden" id="' . esc_attr( $id ) . '" value="">';
	foreach ( mxbo_sit_gruppen() as $g => $d ) { $h .= '<p class="mxbo-skg">' . $d[0] . ' ' . esc_html( $g ) . '</p><div class="mxbo-skb">'; foreach ( $d[1] as $o ) { $h .= '<button type="button" data-v="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</button>'; } $h .= '</div>'; }
	return $h . '</div></details>';
}
// Gruppierte Kacheln für beliebige Listen (z. B. Auslöser): $attr = 'id="…"' oder 'data-f="…"', $sel = schon gewählt
function mxbo_gruppen_kacheln( $liste, $attr, $sel = array() ) {
	$sel = array_values( array_filter( array_map( 'strval', (array) $sel ) ) );
	// seit 1.538.0: Auslöser werden getippt (modules/122-tippfeld.php); das versteckte Feld behält seinen Namen, die Wörter stehen wie bisher mit „ · “ getrennt darin
	if ( function_exists( 'mxtp_form_html' ) ) { return '<div class="mxtp-auto" data-art="tr_ausl" data-join=" · " data-sel="' . esc_attr( wp_json_encode( $sel ) ) . '"><input type="hidden" ' . $attr . ' value="' . esc_attr( implode( ' · ', $sel ) ) . '"></div>'; }
	$gr = function_exists( 'mxtb_gruppiere' ) ? mxtb_gruppiere( 'tr_ausl', $liste ) : array( array( '', '', $liste ) );
	$h = '<details class="mxbo-dd"><summary><span class="mxbo-ddt">' . ( $sel ? esc_html( implode( ', ', $sel ) ) : 'Auswählen …' ) . '</span></summary><div class="mxbo-sk"><input type="hidden" ' . $attr . ' value="' . esc_attr( implode( ' · ', $sel ) ) . '">';
	foreach ( $gr as $g ) { if ( '' !== $g[0] ) { $h .= '<p class="mxbo-skg">' . $g[1] . ' ' . esc_html( $g[0] ) . '</p>'; } $h .= '<div class="mxbo-skb">'; foreach ( $g[2] as $o ) { $h .= '<button type="button" data-v="' . esc_attr( $o ) . '"' . ( in_array( $o, $sel, true ) ? ' class="on"' : '' ) . '>' . esc_html( $o ) . '</button>'; } $h .= '</div>'; }
	return $h . '</div></details>';
}
// Das frühere Feld „Oder selbst eintragen“: mit dem Tippfeld nur noch versteckt (das Skript liest es weiter aus)
function mxbo_ausl_frei( $attr ) { return function_exists( 'mxtp_form_html' ) ? '<input type="hidden" ' . $attr . ' value="">' : '<input type="text" ' . $attr . ' maxlength="200" placeholder="Oder selbst eintragen" aria-label="Oder selbst eintragen">'; }
function mxbo_sit_teile( $o ) { return array_values( array_filter( array_map( 'trim', explode( ' · ', (string) $o ) ), function ( $v ) { return '' !== $v; } ) ); }
function mxbo_situationen_plus() { return array_merge( mxbo_situationen(), mxbo_zeitpunkte() ); }
function mxbo_sprung_arten() {
	return array( 'Detail kurz anders', 'Mikro-Filmriss / Schnitt', 'Gegenstand verschoben oder weg', 'Gegenstand wieder da', 'Erinnerung anders (Mandela-Effekt)', 'Zeitlücke', 'Déjà-vu', 'Unmöglicher Zufall', 'Stillstand / Freezing', 'Mensch verhält sich fremd', 'Ort oder Umgebung anders', 'Fremder kennt mich', 'Doppelte Szene', 'Zeitgefühl falsch', 'Anderes' );
}
// Je Art eines Reality Switch eine eigene Liste für „Was war anders?“ (s = Reality Switch, r = Realitätsbruch, b = Bewusstseinsbruch)
function mxbo_sprung_arten_je() {
	return array(
		's' => array( 'Ort oder Umgebung anders', 'Mensch verhält sich fremd', 'Fremder kennt mich', 'Doppelte Szene', 'Unmöglicher Zufall', 'Déjà-vu', 'Anderes' ),
		'r' => array( 'Detail kurz anders', 'Gegenstand verschoben oder weg', 'Gegenstand wieder da', 'Erinnerung anders (Mandela-Effekt)', 'Mikro-Filmriss / Schnitt', 'Anderes' ),
		'b' => array( 'Zeitlücke', 'Stillstand / Freezing', 'Zeitgefühl falsch', 'Mini-Aussetzer („Moment, was war gerade?“)', 'Mikro-Filmriss / Schnitt', 'Anderes' ),
	);
}
function mxbo_alle( $uid ) {
	if ( function_exists( 'mxha_migrieren' ) ) { mxha_migrieren( $uid ); } // alte Hauptaspekte -> Hauptaspekte (einmalig je Person)
	$e = get_user_meta( $uid, 'mxbo_e', true ); if ( ! is_array( $e ) ) { return array(); }
	// Früher gab es Bewusstseinsbruch (b), Realitätsbruch (r) und Reality Switch (s). Jetzt gibt es nur noch den Reality Switch: alte Einträge werden dazugezählt (die frühere Art bleibt als "ak" erhalten).
	$alt = false;
	foreach ( $e as $i => $x ) { if ( is_array( $x ) && in_array( $x['k'] ?? '', array( 'b', 'r' ), true ) ) { $e[ $i ]['ak'] = $x['k']; $e[ $i ]['k'] = 's'; $alt = true; } }
	if ( $alt ) { update_user_meta( $uid, 'mxbo_e', array_values( $e ) ); }
	return $e;
}
function mxbo_speichern( $uid, $e ) { if ( count( $e ) > 800 ) { $e = array_slice( $e, -800 ); } update_user_meta( $uid, 'mxbo_e', array_values( $e ) ); if ( function_exists( 'mxtg_ch_ereignis' ) ) { $h = mxbo_tag( time() ); foreach ( array_slice( $e, -12 ) as $x ) { if ( isset( $x['ts'], $x['k'] ) && mxbo_tag( (int) $x['ts'] ) === $h && in_array( $x['k'], array( 'a', 's', 'r', 'b' ), true ) ) { mxtg_ch_ereignis( $uid, 'a' === $x['k'] ? 'aspekt' : 'rswitch' ); } } } }
function mxbo_tag( $ts ) { return wp_date( 'Y-m-d', (int) $ts ); }
function mxbo_zaehlen( $e, $von = '', $bis = '' ) {
	$z = array( 'a' => 0, 'b' => 0, 'r' => 0, 's' => 0, 't' => 0 );
	foreach ( $e as $x ) {
		$d = mxbo_tag( $x['ts'] ); if ( ( '' !== $von && $d < $von ) || ( '' !== $bis && $d > $bis ) ) { continue; }
		$k = in_array( $x['k'], array( 'b', 'r' ), true ) ? 's' : $x['k']; // alte Bewusstseins- und Realitätsbrüche zählen als Reality Switch
		if ( isset( $z[ $k ] ) ) { $z[ $k ]++; }
	}
	$z['rs'] = $z['s']; // Reality Switch (b und r bleiben 0, nur noch aus Kompatibilität da)
	return $z;
}
function mxbo_antwort( $uid ) {
	return array( 'z' => mxbo_zaehlen( mxbo_alle( $uid ), mxbo_tag( time() ), mxbo_tag( time() ) ), 'ha' => mxbo_heute_html( $uid, 'a' ), 'hs' => mxbo_heute_html( $uid, 's' ), 'hi' => function_exists( 'mxer_historie_inner' ) ? mxer_historie_inner( $uid, 's' ) : '', 'aa' => mxbo_auswertung_html( $uid, 'a' ), 'as' => mxbo_auswertung_html( $uid, 's' ), 'hk' => mxbo_hk_html( $uid ), 'vl' => mxbo_verlauf_a( $uid ) );
}

// ---------------------------------------------------------------------------
// Eintragen und löschen (AJAX, nur eigene Daten)
// ---------------------------------------------------------------------------
add_action( 'wp_ajax_mxbo_add', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$k = sanitize_key( $_POST['k'] ?? '' ); if ( ! isset( mxbo_arten()[ $k ] ) ) { wp_send_json_error(); }
	$w = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 ); $no = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 1000 );
	$o = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['o'] ?? '' ) ) ), 0, 300 );
	$e = mxbo_alle( $uid ); $heute = mxbo_tag( time() ); $n = 0; foreach ( $e as $x ) { if ( mxbo_tag( $x['ts'] ) === $heute ) { $n++; } }
	if ( $n >= 150 ) { wp_send_json_error( 'Für heute reicht es. Bis morgen!' ); }
	$ts = time(); $d = sanitize_text_field( wp_unslash( $_POST['d'] ?? '' ) ); $zz = sanitize_text_field( wp_unslash( $_POST['z'] ?? '' ) );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) { if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $zz ) ) { $zz = $d === wp_date( 'Y-m-d' ) ? wp_date( 'H:i' ) : '12:00'; } try { $nt = ( new DateTime( $d . ' ' . $zz . ':00', wp_timezone() ) )->getTimestamp(); if ( $nt <= time() + 60 && $nt > time() - 1200 * DAY_IN_SECONDS ) { $ts = $nt; } } catch ( Exception $ex ) {} }
	$nid = substr( md5( $uid . microtime() ), 0, 10 );
	// Art des Wechsels (nur Aspektwechsel): Rolle oder Situation, oder plötzlich ausgelöst (dann mit Trigger)
	$art = 'a' === $k ? sanitize_key( $_POST['art'] ?? '' ) : ''; if ( ! in_array( $art, array( 'rolle', 'ausgeloest' ), true ) ) { $art = ''; }
	$tr = array(); if ( 'ausgeloest' === $art && mxbo_t_ok() ) {
		$T2 = function ( $kk, $n ) { return mxbo_kurz( trim( sanitize_textarea_field( wp_unslash( $_POST[ $kk ] ?? '' ) ) ), $n ); };
		$tr = array( $T2( 'tw', 600 ), $T2( 'ta', 300 ), $T2( 'tr', 600 ), $T2( 'tu', 600 ), $T2( 'ts', 1 ), $T2( 'tx', 600 ) );
		if ( '' === $tr[0] && '' === $tr[1] && '' === $tr[2] ) { wp_send_json_error( 'Bitte schreibe auf, was dich getriggert hat, oder wähle „Rolle oder Situation“.' ); }
	}
	if ( $tr && '' === $w ) { $nid = ''; } // ausgelöst ohne bekannten Aspekt: nur der Trigger wird gespeichert
	else { $e[] = array( 'id' => $nid, 'ts' => $ts, 'k' => $k, 'w' => $w, 't' => $no, 'o' => $o ) + ( '' !== $art ? array( 'art' => $art ) : array() ); mxbo_speichern( $uid, $e ); }
	if ( $tr ) { $asp = ( '' !== $w && 0 !== mb_strpos( $w, '👁' ) && false === mb_stripos( $w, 'beobachter' ) && false === mb_stripos( $w, 'wahres selbst' ) ) ? $w : ''; $rt = mxbo_t_speichern( $uid, wp_date( 'Y-m-d', $ts ), wp_date( 'H:i', $ts ), $tr[0], $tr[1], $tr[2], $tr[3], $asp, $tr[4], $tr[5] ); if ( ! $rt[0] ) { wp_send_json_error( $rt[1] ); } }
	if ( 'a' === $k && '' !== $w ) { mxbo_oa_auto( $uid, $w ); } // eigener Aspekt: immer einem Hauptaspekt zuordnen
	if ( ! empty( $_POST['sh'] ) && function_exists( 'mxer_teilen' ) && in_array( $k, array( 's', 't' ), true ) ) { mxer_teilen( $uid, $nid, '', ! empty( $_POST['an'] ) && '1' === (string) $_POST['an'] ); }
	$r = mxbo_antwort( $uid ); $r['nid'] = $nid; $r['nd'] = wp_date( 'Y-m-d', $ts ); $r['nz'] = wp_date( 'H:i', $ts ); $r['now'] = time(); // Zusatz: der Durchlauf braucht Nummer und Zeit des neuen Eintrags
	if ( $tr ) { $r['tl'] = mxbo_t_liste_html( $uid ); $r['tau'] = mxbo_t_aus_html( $uid ); }
		wp_send_json_success( $r );
} );
// KI-Vorschlag: Standardaspekt zu einem eigenen Aspektnamen (sendet selbst JSON)
// KI ordnet einen eigenen Aspektnamen einem Standardaspekt (Hauptaspekt) zu. Rückgabe: Hauptaspekt oder ''
function mxbo_oa_ki( $nm ) {
	$nm = mb_substr( trim( (string) $nm ), 0, 80 ); $ob = mxbo_aspekte();
	if ( '' === $nm || false !== mb_stripos( $nm, 'beobachter' ) || false !== mb_stripos( $nm, 'wahres selbst' ) || ! function_exists( 'mxw_claude' ) ) { return ''; }
	$sys = "Du hilfst einer Person, die ihr Bewusstsein erforscht (Aspekte, Beobachter, wahres Selbst). Es gibt nur einen Beobachter, er steht über allen Aspekten und wird nie zugeordnet. Sie hat einen eigenen Namen für einen Aspekt vergeben. Ordne ihn dem Standardaspekt aus der Liste zu, der am ehesten passt (Bedeutung, Gefühl, Rolle). Erfinde keinen neuen Aspekt. Wähle immer den Standardaspekt, der am ehesten passt, auch wenn er nur ungefähr passt (Besserwisser oder Perfektionist passt zum Kritischen, Intellektuelle oder Analytiker zum Intellektuellen Aspekt, Selbstdarsteller oder Eitle zum Eitlen, Anpasser zum Tollpatschigen / Unsicheren, Rebell zum Wütenden, Opfer oder Selbstmitleidige zum Selbstmitleidigen, Macher zum Fleißigen, Verweigerer zum Faulen / Vermeidenden, Träumer zum Spielerischen). Antworte NUR mit dem Namen des Standardaspekts exakt wie in der Liste, sonst nichts.\nStandardaspekte: " . implode( ' | ', $ob ) . ( function_exists( 'mxha_liste' ) ? "\nWas zu jedem gehört:\n" . implode( "\n", array_map( function ( $x ) { return '- ' . $x['name'] . ': Emotionen ' . $x['em'] . '; Handlungen ' . $x['ha']; }, mxha_liste() ) ) : '' );
	for ( $try = 0; $try < 2; $try++ ) {
		list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Name: ' . $nm ) ), 600, 'aspekte' );
		if ( ! $ok ) { continue; }
		$v = trim( (string) $out );
		foreach ( $ob as $o2 ) { if ( mb_strtolower( $o2 ) === mb_strtolower( $v ) || false !== mb_stripos( $v, $o2 ) ) { return $o2; } }
	}
	return mxbo_oa_lokal( $nm );
}
// Notnagel ohne KI: Stichwörter im Namen führen zum passenden Hauptaspekt. Rückgabe: Hauptaspekt oder ''
function mxbo_oa_lokal( $nm ) {
	$l = mb_strtolower( (string) $nm ); $std = (array) mxbo_aspekte();
	$k = array( 'Der Kontrollierende' => array( 'neutral', 'sachlich', 'emotionslos', 'kühl', 'rational', 'kontroll', 'streng', 'ordn', 'planer', 'geiz', 'knauser', 'sammler', 'misstrau', 'argwöhn', 'verrat' ), 'Der Ängstliche' => array( 'ängst', 'angst', 'unsicher', 'verunsich', 'selbstwert', 'sorge', 'panik', 'nervös', 'zweifel', 'schwach', 'gefahr', 'furcht' ), 'Der Wütende' => array( 'wüt', 'wut', 'zorn', 'ärger', 'aggress', 'gereizt', 'rebell', 'dickkopf', 'sturk', 'starrsinn', 'widerspenst', 'fremdbestimm' ), 'Der Müde' => array( 'müde', 'erschöpf', 'antriebslos', 'träge', 'schlapp', 'faul', 'verweiger', 'bequem' ), 'Der Optimist' => array( 'optimis', 'fröhlich', 'glück', 'freud', 'zuversicht', 'träumer', 'schönfärb' ), 'Der Pessimist' => array( 'pessimis', 'negativ', 'hoffnungs', 'traurig', 'schwarzseh', 'depress', 'selbstmitleid', 'opfer', 'jammer', 'trauer', 'melanchol', 'sinnlos' ), 'Der Streber' => array( 'streb', 'leistung', 'ehrgeiz', 'karriere', 'fleiß', 'perfektionis', 'perfekt', 'kritiker', 'besserwiss', 'intellektuell', 'klugscheiß', 'verstandesmensch' ), 'Der Schüchterne' => array( 'schüchtern', 'scheu', 'zurückhalt', 'versteck', 'anpass', 'angepasst' ), 'Der Lügner' => array( 'lüg', 'täusch', 'verstell', 'maske', 'schauspiel' ), 'Der Tollpatsch' => array( 'tollpatsch', 'chaot', 'ungeschick', 'vergesslich' ), 'Der Verliebte' => array( 'verliebt', 'romant', 'liebe', 'eifersü', 'neid', 'missgunst' ), 'Der Clown' => array( 'clown', 'witz', 'spaß', 'lustig', 'komiker', 'eitel', 'selbstdarsteller', 'angeber', 'prahl' ), 'Der Helfer' => array( 'helf', 'gefall', 'retter', 'fürsorg', 'kümmer' ), 'Das Kind' => array( 'kind', 'trotz', 'klein', 'spiel' ), 'Die Chef-Rolle' => array( 'chef', 'boss', 'leiter', 'führ', 'arbeit', 'getrieben', 'macher', 'antreiber', 'workaholic' ), 'Die Partner-Rolle' => array( 'partner', 'beziehung', 'freundin' ) );
	foreach ( $k as $o => $ws ) { if ( function_exists( 'mxha_norm' ) ) { $o = mxha_norm( $o ); } if ( ! in_array( $o, $std, true ) ) { continue; } foreach ( $ws as $w ) { if ( false !== mb_strpos( $l, $w ) ) { return $o; } } }
	return '';
}
// Ältere Aufrufer (Erlebnisse): KI-Vorschlag senden wie bisher
function mxbo_oavor_los( $uid ) {
	$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 80 ); if ( '' === $nm ) { wp_send_json_error( 'Schreib zuerst deinen Aspekt hinein.' ); }
	if ( false !== mb_stripos( $nm, 'beobachter' ) || false !== mb_stripos( $nm, 'wahres selbst' ) ) { wp_send_json_success( array( 'oa' => '', 'msg' => 'Der Beobachter steht über allen Aspekten und wird keinem zugeordnet.' ) ); }
	wp_send_json_success( array( 'oa' => mxbo_oa_ki( $nm ), 'msg' => '' ) );
}
// Beim Speichern: eigener Aspektname wird immer einem Hauptaspekt zugeordnet (gemerkt pro Name). Rückgabe: Hauptaspekt oder ''
function mxbo_oa_auto( $uid, $w ) {
	$w = trim( (string) $w ); if ( '' === $w || false !== mb_stripos( $w, 'beobachter' ) || false !== mb_stripos( $w, 'wahres selbst' ) || 0 === mb_strpos( $w, '👁' ) ) { return ''; }
	foreach ( mxbo_aspekte() as $a ) { if ( mb_strtolower( $a ) === mb_strtolower( $w ) ) { return $a; } }
	if ( function_exists( 'mxha_int_zu' ) && '' !== mxha_int_zu( $w ) ) { return mxha_int_zu( $w ); } // integrierte Seite: derselbe Aspekt, keine KI nötig
	$mm = get_user_meta( $uid, 'mxoa_map', true ); $mm = is_array( $mm ) ? $mm : array();
	foreach ( $mm as $k => $v ) { if ( mb_strtolower( trim( (string) $k ) ) === mb_strtolower( $w ) && '' !== (string) $v ) { return (string) $v; } }
	$oa = mxbo_oa_ki( $w ); if ( '' === $oa ) { return ''; }
	$mm[ $w ] = $oa; update_user_meta( $uid, 'mxoa_map', array_slice( $mm, -300, null, true ) );
	return $oa;
}
add_action( 'wp_ajax_mxbo_oavor', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	mxbo_oavor_los( $uid );
} );
add_action( 'wp_ajax_mxbo_del', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $e = array();
	foreach ( mxbo_alle( $uid ) as $x ) { if ( ( $x['id'] ?? '' ) !== $id ) { $e[] = $x; } }
	mxbo_speichern( $uid, $e ); wp_send_json_success( mxbo_antwort( $uid ) );
} );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
// Ruhige Bestätigungen und Hinweise statt der eingebauten Browser-Fenster (confirm/alert). Aufruf im Skript: mxDlg.ask( "Text", "Knopf", function () { ... } ) und mxDlg.msg( "Text" )
function mxbo_dialog() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	$css = '<style>.mxdlg{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(20,17,43,.55)}.mxdlg-c{width:100%;max-width:380px;box-sizing:border-box;padding:20px 18px 16px;border-radius:20px;background:#fff;color:#14112b;box-shadow:0 12px 40px rgba(20,17,43,.35);font-size:16px;line-height:1.45}.mxdlg-c p{margin:0 0 16px;overflow-wrap:anywhere}.mxdlg-b{display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap}.mxdlg-b button{min-height:44px;padding:0 18px;border-radius:999px;border:1px solid #cfc3f5;background:#fff;color:#4b2fd0;font-weight:700;font-size:15px;cursor:pointer;box-shadow:none;width:auto}.mxdlg-b button.ja{background:#5b34d1;border-color:#5b34d1;color:#fff}.mxdlg-b button.del{background:#b3261e;border-color:#b3261e;color:#fff}</style>';
	$js = <<<'JS'
<script>(function(){if(window.mxDlg)return;var o=null,last=null;
function dlgEsc(e){if(e.key==="Escape")dlgZu()}
function dlgZu(){if(o){o.remove();o=null}document.removeEventListener("keydown",dlgEsc);if(last&&last.focus)last.focus()}
function dlgAuf(text,btns){dlgZu();last=document.activeElement;o=document.createElement("div");o.className="mxdlg";o.innerHTML='<div class="mxdlg-c" role="alertdialog" aria-modal="true"><p></p><div class="mxdlg-b"></div></div>';o.querySelector("p").textContent=String(text);var b=o.querySelector(".mxdlg-b");btns.forEach(function(x){var e=document.createElement("button");e.type="button";e.textContent=x[0];if(x[2])e.className=x[2];e.addEventListener("click",function(){dlgZu();if(x[1])x[1]()});b.appendChild(e)});o.addEventListener("click",function(e){if(e.target===o)dlgZu()});document.body.appendChild(o);document.addEventListener("keydown",dlgEsc);b.querySelector("button").focus()}
window.mxDlg={ask:function(t,ok,yes,danger){dlgAuf(t,[["Abbrechen",null,""],[ok||"Ja",yes,danger===false?"ja":"del"]])},msg:function(t){dlgAuf(t,[["OK",null,"ja"]])}}})();</script>
JS;
	return $css . $js;
}
function mxbo_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>'
	. '@media(max-width:560px){}.mxbo-duo{display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:start}@media(max-width:760px){.mxbo-duo{grid-template-columns:1fr}}.mxbo textarea{display:block;width:100%;border-radius:12px;border:1px solid #b9a6f5;padding:10px;font:inherit;font-size:16px;margin:8px 0}.mxbo-not{border-top:1px solid #e3defa;padding:8px 0;font-size:15px}.mxbo-not .nx{all:unset;cursor:pointer;float:right;padding:0 6px;color:#8a7fb5}.mxbo-msg{font-size:14px;margin:8px 0 0}'
	. '.mxbo{color:#14112b;line-height:1.55;font-size:16px}.mxbo *{box-sizing:border-box}.mxbo h2{margin:0 0 4px;font-size:22px;color:#14112b}.mxbo h3{margin:0 0 8px;font-size:18px;color:#14112b}.mxbo h4{margin:12px 0 4px;font-size:16px;color:#14112b}.mxbo p{margin:0 0 10px}'
	. '.mxbo-lead{color:#5a567a;margin:0 0 14px!important}.mxbo .mxbo-intro{margin:0 0 12px;padding:10px 14px;border-radius:16px;border:1px solid #d9cffb;background:#f3efff;color:#4a4670;font-size:14px;line-height:1.45;font-weight:400}.mxbo .mxbo-intro b{color:#2a1670;font-weight:800}.mxbo .mxbo-intro .gs{display:block;margin:8px 0 0;padding:8px 10px;border-radius:12px;background:#fff6dc;border:1px solid #e9cf86;color:#4a3300;font-weight:800}.mxbo-nav button[data-t=aspekte]{position:relative;box-shadow:inset 0 0 0 2px #e9cf86}.mxbo-nav button[data-t=aspekte]::after{content:"⭐";position:absolute;top:1px;right:4px;font-size:10px;line-height:1}'
	. '.mxbo-nav{display:flex;gap:6px;margin:0 0 12px;padding:6px;border-radius:18px;background:linear-gradient(135deg,#2a1670,#5b34d1)}.mxbo-nav button{flex:1 1 0;min-width:0;hyphens:manual;-webkit-hyphens:manual;overflow-wrap:normal;word-break:normal;min-height:46px;border:0;border-radius:13px;background:transparent;color:#e6e1ff;font-weight:700;font-size:15px;cursor:pointer;padding:6px 4px;line-height:1.15;box-shadow:none}.mxbo-nav button.on{background:#fff;color:#2a1670}'
	. '.mxbo-nav{display:grid;grid-template-columns:repeat(auto-fit,minmax(104px,1fr))}.mxbo details.mxbo-kt{margin:0 0 12px;border-radius:18px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14)!important;overflow:hidden;padding:0}.mxbo details.mxbo-kt>summary{padding:16px 18px;background:transparent!important;color:#fff!important;font-weight:800;font-size:17px}.mxbo details.mxbo-kt>summary:after{color:#fff!important;content:"+"}.mxbo details.mxbo-kt[open]>summary:after{content:"\2212"}.mxbo details.mxbo-kt>.mxbo-kt-in{background:#fff;color:#14112b;padding:14px 14px 4px}'
	. '.mxbo .mxbo-kts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 12px}.mxbo button.mxbo-kb{display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:124px;padding:12px 8px!important;border-radius:18px!important;background:#120c2e!important;border:2px solid rgba(255,255,255,.14)!important;color:#fff!important;text-align:center;cursor:pointer;width:100%}.mxbo button.mxbo-kb .ik{font-size:34px;line-height:1}.mxbo button.mxbo-kb .tx{font-size:16px;font-weight:800;line-height:1.25;color:#fff}.mxbo button.mxbo-kb.on{background:#4b2fd0!important;border-color:#e7c768!important}.mxbo .mxbo-kc{display:none;background:#fff;color:#14112b;border-radius:18px;padding:14px 14px 4px;margin:0 0 12px}.mxbo .mxbo-kc.on{display:block}'
	. '.mxbo-sub{display:flex;gap:6px;margin:0 0 14px;flex-wrap:wrap}.mxbo .mxbo-sub button{flex:1 1 auto!important;width:auto!important;min-width:0!important;min-height:36px!important;padding:6px 8px!important;white-space:nowrap;font-size:13px!important}.mxbo-sub button{flex:1 1 0;min-width:0;min-height:40px;border:1px solid #b9a6f5;border-radius:999px;background:#fff;color:#4b2fd0;font-weight:700;font-size:13px;cursor:pointer;padding:6px 2px;line-height:1.15;box-shadow:none}.mxbo-sub button.on{background:#7c4dff;color:#fff;border-color:#7c4dff}'
	. '.mxbo a.mxbo-wl{display:block;margin:6px 0 8px;padding:7px 12px;border-radius:10px;background:#ece6ff;color:#4b2fd0!important;font-size:12.5px;font-weight:600;text-decoration:underline!important}.mxbo-pane,.mxbo-sp{display:none}.mxbo-pane.on,.mxbo-sp.on{display:block}'
	. '.mxbo-card{background:#f5f3fb;border:1px solid #ddd5f6;border-radius:18px;padding:16px 16px 8px;margin:0 0 14px;color:#14112b}.mxbo-card.hell{background:#fff}'
	. '.mxbo-z{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 10px}.mxbo-z.eins{grid-template-columns:minmax(0,1fr)}.mxbo-z.zwei{grid-template-columns:repeat(2,minmax(0,1fr))}.mxbo-z div{background:#fff;border:1px solid #ddd5f6;border-radius:14px;padding:8px 4px;text-align:center}.mxbo-z b{display:block;font-size:26px;line-height:1.1;color:#4b2fd0}.mxbo-z span{display:block;font-size:11.5px;color:#5a567a;line-height:1.2}.mxbo-z i{font-style:normal;font-size:18px}.mxbo-z.kompakt{margin:0}.mxbo-z.kompakt div{padding:5px 6px}.mxbo-z.kompakt i{font-size:16px;margin-right:6px;vertical-align:middle}.mxbo-z.kompakt b{display:inline;font-size:22px;vertical-align:middle}.mxbo-z.kompakt span{margin-top:1px}@media(max-width:380px){.mxbo-z{grid-template-columns:repeat(2,minmax(0,1fr))}}'
	. '.mxbo-dd{margin:0 0 8px}.mxbo-dd>summary{display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:46px;padding:0 14px;border-radius:12px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-size:16px;font-weight:600;cursor:pointer;list-style:none}.mxbo-dd>summary::-webkit-details-marker{display:none}.mxbo-dd>summary::after{content:"▾";color:#7c4dff}.mxbo-ddt{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxbo-dd .mxbo-sk{margin-top:6px;border:1px solid #b9a6f5;border-radius:12px;background:#fff;padding:2px 12px 8px;max-height:340px;overflow:auto}.mxbo-skg{margin:10px 0 6px!important;font-weight:700;font-size:13px;color:#5b34d1}.mxbo-skb{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 6px}.mxbo-skb button{border:1px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:999px;padding:7px 12px;font-size:14px;font-weight:600;cursor:pointer}.mxbo-skb button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxbo-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.mxbo-chips button{border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;border-radius:999px;padding:7px 12px;font-size:14px;font-weight:600;cursor:pointer;min-height:36px;box-shadow:none}.mxbo-chips button.on{background:#7c4dff;color:#fff;border-color:#7c4dff}'
	. '.mxbo input[type=text],.mxbo textarea{width:100%;border:1px solid #cfc6f0;border-radius:12px;padding:10px 12px;font-size:16px;background:#fff;color:#14112b;margin:0 0 10px;font-family:inherit}.mxbo textarea{min-height:64px}'
	. '.mxbo-go{display:block;width:100%;min-height:48px;border:0;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:17px;font-weight:800;cursor:pointer;margin:0 0 12px;box-shadow:none}.mxbo-go.rot{background:linear-gradient(135deg,#d03a38,#a62523)}.mxbo-go.gold{background:linear-gradient(135deg,#c9a13b,#a47f1f)}.mxbo-go.blau{background:linear-gradient(135deg,#2e9fc4,#1b6f8f)}.mxbo-z.vier{grid-template-columns:repeat(4,minmax(0,1fr))}@media(max-width:560px){.mxbo-z.vier{grid-template-columns:repeat(2,minmax(0,1fr))}}'
	. '.mxbo-art{border-top:1px solid #ddd5f6;padding:12px 0 4px}.mxbo-art:first-child{border-top:0;padding-top:0}.mxbo-art small{display:block;color:#5a567a;margin:-4px 0 8px}'
	. '.mxbo-liste{list-style:none;margin:0 0 6px;padding:0}.mxbo-liste li{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-start;border-top:1px solid #e6e0fa;padding:9px 0}.mxbo-liste li:first-child{border-top:0}.mxbo-liste .ic{flex:none;font-size:20px;line-height:1.2}.mxbo-liste .tx{flex:1;min-width:0;overflow-wrap:anywhere}.mxbo-liste .tx small{display:block;color:#5a567a}.mxvl-d>.x,.mxvl-d>.nx{all:unset;box-sizing:border-box;display:inline-flex;align-items:center;min-height:40px;padding:0 14px;margin:8px 8px 0 0;border-radius:12px;border:1.5px solid #cfc3f5;background:#fff;color:#6b2b3a;font-weight:700;font-size:14.5px;cursor:pointer;float:none}.mxbo-liste .x{flex:none;width:34px;min-height:34px;border:0;border-radius:10px;background:#ece9f6;color:#6b6585;font-size:16px;cursor:pointer;padding:0;box-shadow:none}'
	. '.mxbo-tip{background:#fff7e0;border:1px solid #ecd48a;border-radius:14px;padding:10px 12px;margin:0 0 12px;font-size:15px;color:#4a3b05}.mxbo-warn{background:#eef4ff;border:1px solid #bcd0f5;border-radius:14px;padding:10px 12px;margin:0 0 12px;font-size:15px;color:#1c2f57}'
	. '.mxbo-steps{margin:0 0 10px;padding-left:20px}.mxbo-steps li{margin:0 0 6px}'
	. '.mxbo-tab{width:100%;border-collapse:collapse;font-size:14px;margin:0 0 10px}.mxbo-tab th,.mxbo-tab td{padding:6px 4px;text-align:center;border-bottom:1px solid #e6e0fa}.mxbo-tab th:first-child,.mxbo-tab td:first-child{text-align:left}'
	. '.mxbo-bar{display:flex;align-items:center;gap:8px;margin:0 0 6px}.mxbo-bar span{flex:0 0 46%;min-width:0;font-size:14px;overflow-wrap:anywhere}.mxbo-bar i{display:block;height:10px;border-radius:99px;background:linear-gradient(90deg,#7c4dff,#c9a13b)}.mxbo-bar b{font-size:13px;color:#4b2fd0}'
	. '.mxbo details{background:#fff;border:1px solid #ddd5f6;border-radius:14px;margin:0 0 10px;padding:0}.mxbo summary{cursor:pointer;padding:13px 14px;font-weight:700;list-style:none}.mxbo summary::-webkit-details-marker{display:none}.mxbo summary:after{content:"+";float:right;font-size:20px;line-height:1;color:#7c4dff}.mxbo details[open] summary:after{content:"\2212"}.mxbo details>div{padding:0 14px 8px}'
	. '.mxbo-sel{width:100%;min-height:48px;border:1px solid #cfc6f0;border-radius:12px;padding:10px 12px;font-size:16px;background:#fff;color:#14112b;margin:0 0 10px}.mxbo a{color:#4b2fd0}.mxbo-q{font-size:14px;color:#5a567a}.mxbo ul.mxbo-pt{margin:0 0 10px;padding-left:20px}.mxbo ul.mxbo-pt li{margin:0 0 5px}'
	. '</style>';
}

function mxbo_heute_html( $uid, $g = 'a' ) {
	$e = mxbo_alle( $uid ); $heute = mxbo_tag( time() ); $z = 's' === $g ? mxbo_zaehlen( $e ) : mxbo_zaehlen( $e, $heute, $heute ); $arten = mxbo_arten(); $ks = mxbo_gruppen()[ $g ];
	$zk = 's' === $g ? array( 'rs', 't' ) : $ks;
	$h = '<div class="mxbo-z' . ( 's' === $g ? ' kompakt' : '' ) . ( 1 === count( $zk ) ? ' eins' : ( 2 === count( $zk ) ? ' zwei' : ( 4 === count( $zk ) ? ' vier' : '' ) ) ) . '">';
	foreach ( $zk as $k ) { $a = $arten[ 'rs' === $k ? 's' : $k ]; $h .= '<div><i>' . $a[0] . '</i><b>' . (int) $z[ $k ] . '</b><span>' . esc_html( 'a' === $k ? 'Aspektwechsel heute' : $a[1] ) . '</span></div>'; }
	$h .= '</div>';
	$heut = array_reverse( array_filter( $e, function ( $x ) use ( $heute, $ks ) { return mxbo_tag( $x['ts'] ) === $heute && in_array( $x['k'], $ks, true ); } ) );
	if ( ! $heut && 's' === $g ) { return $h; }
	if ( ! $heut ) { $lz = 0; foreach ( $e as $x ) { if ( in_array( $x['k'], $ks, true ) && (int) $x['ts'] > $lz ) { $lz = (int) $x['ts']; } } return $h . '<p class="mxbo-q">Heute ist noch nichts eingetragen.' . ( $lz ? ' Dein letzter Eintrag war am ' . esc_html( wp_date( 'j.n.', $lz ) ) . ' (siehe Verlauf unten).' : ' Ein Eintrag dauert nur ein paar Sekunden.' ) . '</p>'; }
	$h .= '<ul class="mxbo-liste">';
	foreach ( $heut as $x ) {
		$a = $arten[ $x['k'] ] ?? array( '•', '' );
		$h .= '<li><span class="ic">' . $a[0] . '</span><span class="tx"><b>' . esc_html( $a[1] ) . '</b>' . ( '' !== $x['w'] ? ': ' . esc_html( $x['w'] ) : '' ) . '<small>' . esc_html( wp_date( 'H:i', (int) $x['ts'] ) ) . ' Uhr' . ( ! empty( $x['o'] ) ? ' · ' . esc_html( $x['o'] ) : '' ) . ( '' !== $x['t'] ? ' · ' . esc_html( $x['t'] ) : '' ) . '</small></span>' . ( function_exists( 'mxer_btns' ) && ( $bf = mxer_btns( $x ) ) ? $bf[0] : '' ) . '<button type="button" class="x" data-id="' . esc_attr( $x['id'] ) . '" aria-label="Eintrag löschen">✕</button>' . ( ! empty( $bf ) && is_array( $bf ) ? $bf[1] : '' ) . '</li>';
		$bf = null;
	}
	return $h . '</ul>';
}

function mxbo_balken( $liste, $max_w = 40 ) {
	if ( ! $liste ) { return ''; } $max = max( 1, max( $liste ) ); $h = '';
	foreach ( $liste as $nm => $n ) { $h .= '<div class="mxbo-bar"><span>' . esc_html( $nm ) . '</span><i style="width:' . (int) round( $max_w * $n / $max ) . '%"></i><b>' . (int) $n . '</b></div>'; }
	return $h;
}

// Zeitraum für die Auswertung: w = Woche, m = Monat, j = Jahr, g = Gesamt; $o = wie viele Zeiträume zurück
function mxbo_zeitraum( $p, $o ) {
	$n = new DateTimeImmutable( 'now', wp_timezone() ); $o = max( 0, (int) $o );
	if ( 'm' === $p ) { $a = $n->modify( 'first day of this month' )->modify( '-' . $o . ' months' ); $lab = wp_date( 'F Y', $a->getTimestamp() ); return array( $a->format( 'Y-m-d' ), $a->modify( 'last day of this month' )->format( 'Y-m-d' ), $lab, $o ? $lab : 'Dieser Monat' ); }
	if ( 'j' === $p ) { $y = (int) $n->format( 'Y' ) - $o; return array( $y . '-01-01', $y . '-12-31', (string) $y, $o ? (string) $y : 'Dieses Jahr' ); }
	if ( 'g' === $p ) { return array( '0000-00-00', '9999-12-31', 'Gesamt', 'Gesamt' ); }
	$a = $n->modify( 'monday this week' )->modify( '-' . ( 7 * $o ) . ' days' ); $e = $a->modify( '+6 days' );
	$lab = 'Woche ' . $a->format( 'W' ) . ' · ' . wp_date( 'j. M', $a->getTimestamp() ) . ' – ' . wp_date( 'j. M', $e->getTimestamp() );
	return array( $a->format( 'Y-m-d' ), $e->format( 'Y-m-d' ), $lab, 0 === $o ? 'Diese Woche' : ( 1 === $o ? 'Letzte Woche' : $lab ) );
}
// Neue, übersichtliche Auswertung für den Reiter Aspekte: Zeitraum wählbar, farbige Bereiche, Sätze statt Tabellen
function mxbo_auswertung_a( $uid, $p = 'w', $o = 0, $huelle = true ) {
	$p = in_array( $p, array( 'w', 'm', 'j', 'g' ), true ) ? $p : 'w'; $o = 'g' === $p ? 0 : max( 0, min( 120, (int) $o ) );
	list( $von, $bis, $lab, $kurz ) = mxbo_zeitraum( $p, $o ); $pv = 'g' === $p ? null : mxbo_zeitraum( $p, $o + 1 );
	$map = get_user_meta( $uid, 'mxoa_map', true ); $map = is_array( $map ) ? $map : array();
	$n1 = 0; $n0 = 0; $top = array(); $sit = array(); $std = array_fill( 0, 24, 0 ); $tage = array();
	foreach ( mxbo_alle( $uid ) as $x ) {
		if ( ! is_array( $x ) || 'a' !== ( $x['k'] ?? '' ) ) { continue; } $d = mxbo_tag( $x['ts'] );
		if ( $pv && $d >= $pv[0] && $d <= $pv[1] ) { $n0++; }
		if ( $d < $von || $d > $bis ) { continue; }
		$n1++; $tage[ $d ] = 1; $w = (string) ( $x['w'] ?? '' ); if ( '' !== $w ) { $ob = mxbo_ober( $w, $map ); $top[ $ob ] = ( $top[ $ob ] ?? 0 ) + 1; }
		foreach ( mxbo_sit_teile( $x['o'] ?? '' ) as $sq ) { $sit[ $sq ] = ( $sit[ $sq ] ?? 0 ) + 1; } $std[ (int) wp_date( 'G', (int) $x['ts'] ) ]++;
	}
	arsort( $top ); arsort( $sit ); $top5 = array_slice( $top, 0, 5, true ); $sit3 = array_slice( $sit, 0, 3, true );
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$css = '<style>.mxbo-sec.s-trg{--c1:#d97706;--c2:#f5d199;--c3:#fff6e8}.mxbo-sec.s-gla{--c1:#c2417d;--c2:#f0bcd6;--c3:#fdeef5}.mxbo-kp{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:0 0 12px}.mxbo-kp div{background:#fff;border:1px solid var(--c2);border-radius:14px;padding:12px 6px;text-align:center}.mxbo-kp b{display:block;font-size:28px;line-height:1.1;color:var(--c1)}.mxbo-kp small{font-size:13px;color:#5a567a}.mxbo-aus-s{margin:0 0 12px;font-size:16px;line-height:1.5;color:#14112b}'
		. '.mxbo-ap{display:flex;gap:6px;margin:0 0 8px}.mxbo-ap button{flex:1;width:auto;border:1px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:999px;padding:9px 6px;font-size:15px;font-weight:700;cursor:pointer;box-shadow:none;min-height:0}.mxbo-ap button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}'
		. '.mxbo-an{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 14px}.mxbo-an b{flex:1;text-align:center;font-size:16px;color:#2a1670}.mxbo-an button{width:44px;min-height:0;height:40px;border:1px solid #cfc3f5;background:#fff;color:#4b2fd0;border-radius:12px;font-size:20px;font-weight:800;cursor:pointer;box-shadow:none;padding:0}.mxbo-an button:disabled{opacity:.35;cursor:default}</style>';
	// Umschalter
	$sw = '<div class="mxbo-ap">'; foreach ( array( 'w' => 'Woche', 'm' => 'Monat', 'j' => 'Jahr', 'g' => 'Gesamt' ) as $k => $t ) { $sw .= '<button type="button" data-act="aus" data-p="' . $k . '" data-o="0"' . ( $k === $p ? ' class="on"' : '' ) . '>' . $t . '</button>'; } $sw .= '</div>';
	if ( 'g' !== $p ) { $sw .= '<div class="mxbo-an"><button type="button" data-act="aus" data-p="' . $p . '" data-o="' . ( $o + 1 ) . '" aria-label="Früher">‹</button><b>' . esc_html( $lab ) . '</b><button type="button" data-act="aus" data-p="' . $p . '" data-o="' . max( 0, $o - 1 ) . '"' . ( 0 === $o ? ' disabled' : '' ) . ' aria-label="Später">›</button></div>'; }
	// 1) Überblick
	if ( $pv ) { $diff = $n1 - $n0; $ue = '<div class="mxbo-kp"><div><b>' . $n1 . '</b><small>' . esc_html( $kurz ) . '</small></div><div><b>' . $n0 . '</b><small>' . esc_html( $pv[3] ) . '</small></div><div><b>' . ( $diff > 0 ? '+' : '' ) . $diff . '</b><small>Unterschied</small></div></div>'; }
	else { $dn = count( $tage ); $ue = '<div class="mxbo-kp"><div><b>' . $n1 . '</b><small>Wechsel gesamt</small></div><div><b>' . $dn . '</b><small>Tage mit Einträgen</small></div><div><b>' . ( $dn ? number_format_i18n( $n1 / $dn, 1 ) : '0' ) . '</b><small>pro Tag</small></div></div>'; }
	$ue .= '<p class="mxbo-q" style="margin:0 0 10px">Anzahl deiner Aspektwechsel.</p>';
	if ( $top ) { $k1 = key( $top ); $ue .= '<p class="mxbo-aus-s">In diesem Zeitraum warst du am häufigsten <b>' . esc_html( $k1 ) . '</b> (' . (int) $top[ $k1 ] . ' mal).</p>'; }
	else { $ue .= '<p class="mxbo-aus-s">In diesem Zeitraum gibt es noch keine Aspektwechsel mit Namen.</p>'; }
	$out = $css . $sw . $sec( 's-neu', '📊 Dein Überblick', $ue );
	// 2) Aspekte
	$as = '';
	if ( $top5 ) { $as .= '<p class="mxbo-q" style="margin:0 0 6px">Deine häufigsten Aspekte, zusammengefasst nach Hauptaspekt:</p>' . mxbo_balken( $top5 ); }
	if ( $sit3 ) { $as .= '<p class="mxbo-aus-s" style="margin-top:12px">📍 Am häufigsten wechselst du bei: <b>' . esc_html( implode( ', ', array_keys( $sit3 ) ) ) . '</b>.</p>'; }
	if ( $n1 >= 5 ) { $b = array_keys( $std, max( $std ) ); $as .= '<p class="mxbo-aus-s">🕐 Die meisten Wechsel bemerkst du gegen <b>' . (int) $b[0] . ' Uhr</b>.</p>'; }
	if ( '' === $as ) { $as = '<p class="mxbo-q">In diesem Zeitraum gibt es noch keine Aspekte.</p>'; }
	$out .= $sec( 's-heute', '🎭 Deine Aspekte', $as );
	// 3) Trigger
	if ( mxbo_t_ok() ) {
		$ta = array(); $tp = array(); $tn = 0;
		foreach ( mxbo_t_alle() as $r ) { if ( $r['d'] < $von || $r['d'] > $bis ) { continue; } $tn++; foreach ( (array) $r['t']['a'] as $a ) { if ( '' !== (string) $a ) { $ta[ $a ] = ( $ta[ $a ] ?? 0 ) + 1; } } if ( '' !== (string) $r['t']['asp'] ) { $ob = mxbo_ober( $r['t']['asp'], $map ); $tp[ $ob ] = ( $tp[ $ob ] ?? 0 ) + 1; } }
		arsort( $ta ); arsort( $tp ); $tg = '';
		if ( $tn ) { $tg .= '<p class="mxbo-aus-s">In diesem Zeitraum hast du <b>' . $tn . ' Trigger</b> eingetragen.</p>'; }
		if ( $ta ) { $tg .= '<p class="mxbo-aus-s">⚡ Das löst dich am häufigsten aus: <b>' . esc_html( implode( ', ', array_keys( array_slice( $ta, 0, 3, true ) ) ) ) . '</b>.</p>'; }
		if ( $tp ) { $tg .= '<p class="mxbo-aus-s">🎭 Dann reagiert meistens: <b>' . esc_html( implode( ', ', array_keys( array_slice( $tp, 0, 3, true ) ) ) ) . '</b>.</p>'; }
		if ( '' === $tg ) { $tg = '<p class="mxbo-q">In diesem Zeitraum hast du keine Trigger eingetragen.</p>'; }
		$out .= $sec( 's-trg', '⚡ Deine Trigger', $tg );
	}
	// 4) Glaubenssätze
	$gn = 0; $gt = array(); $go = array(); $gs = null;
	foreach ( mxbo_liste( 'mxbo_gs' ) as $g ) {
		$d = wp_date( 'Y-m-d', (int) ( $g['ts'] ?? 0 ) ); if ( $d < $von || $d > $bis ) { continue; } $gn++;
		if ( '' !== (string) ( $g['th'] ?? '' ) ) { $gt[ $g['th'] ] = ( $gt[ $g['th'] ] ?? 0 ) + 1; }
		if ( '' !== (string) ( $g['w'] ?? '' ) ) { $ob = mxbo_ober( $g['w'], $map ); $go[ $ob ] = ( $go[ $ob ] ?? 0 ) + 1; }
		if ( ! empty( $g['s'] ) && ( null === $gs || (int) $g['s'] >= (int) $gs['s'] ) ) { $gs = $g; }
	}
	arsort( $gt ); arsort( $go ); $gl = '';
	if ( $gn ) { $gl .= '<p class="mxbo-aus-s">In diesem Zeitraum hast du <b>' . $gn . ( 1 === $gn ? ' Glaubenssatz' : ' Glaubenssätze' ) . '</b> gesammelt.</p>'; }
	if ( $gt ) { $gl .= '<p class="mxbo-aus-s">💭 Am häufigsten zu den Themen: <b>' . esc_html( implode( ', ', array_keys( array_slice( $gt, 0, 3, true ) ) ) ) . '</b>.</p>'; }
	if ( $go ) { $gl .= '<p class="mxbo-aus-s">🎭 Die meisten gehören zu: <b>' . esc_html( implode( ', ', array_keys( array_slice( $go, 0, 3, true ) ) ) ) . '</b>.</p>'; }
	if ( $gs ) { $gl .= '<p class="mxbo-aus-s">🔒 Am stärksten geglaubt (' . (int) $gs['s'] . ' von 5): <i>„' . esc_html( (string) $gs['t'] ) . '“</i></p>'; }
	if ( '' === $gl ) { $gl = '<p class="mxbo-q">In diesem Zeitraum hast du keine Glaubenssätze gesammelt.</p>'; }
	$out .= $sec( 's-gla', '💭 Deine Glaubenssätze', $gl );
	// 4b) Zusätze anderer Module (zum Beispiel der Heilungsverlauf des Durchlaufs)
	$out .= (string) apply_filters( 'mxbo_auswertung_extra', '', $uid );
	// 5) Selbsterkenntnis (Rückblick, Muster erkennen), unabhängig vom Zeitraum
	$out .= mxbo_a_selbst( $uid );
	return $huelle ? '<div id="mxbo-aus-in">' . $out . '</div>' : $out;
}
// Zeitraum wechseln (AJAX)
add_action( 'wp_ajax_mxbo_aus', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => mxbo_bal( mxbo_auswertung_a( $uid, sanitize_key( $_POST['p'] ?? 'w' ), (int) ( $_POST['o'] ?? 0 ), false ) ) ) );
} );
function mxbo_auswertung_html( $uid, $g = 'a' ) {
	if ( 'a' === $g ) { return mxbo_auswertung_a( $uid ); }
	$e = mxbo_alle( $uid ); $arten = mxbo_arten(); $ks = mxbo_gruppen()[ $g ]; $t0 = strtotime( mxbo_tag( time() ) . ' 12:00:00 UTC' );
	$von = gmdate( 'Y-m-d', $t0 - 29 * DAY_IN_SECONDS );
	$h = '<h3>Letzte 7 Tage</h3><table class="mxbo-tab"><tr><th>Tag</th>';
	foreach ( $ks as $k ) { $h .= '<th title="' . esc_attr( $arten[ $k ][1] ) . '">' . $arten[ $k ][0] . '</th>'; }
	$h .= '</tr>';
	for ( $i = 0; $i < 7; $i++ ) { $d = gmdate( 'Y-m-d', $t0 - $i * DAY_IN_SECONDS ); $z = mxbo_zaehlen( $e, $d, $d ); $h .= '<tr><td>' . esc_html( 0 === $i ? 'Heute' : wp_date( 'D j.n.', strtotime( $d . ' 12:00:00 UTC' ) ) ) . '</td>'; foreach ( $ks as $k ) { $h .= '<td>' . ( $z[ $k ] ? '<b>' . (int) $z[ $k ] . '</b>' : '·' ) . '</td>'; } $h .= '</tr>'; }
	$h .= '</table>';
	$ges = mxbo_zaehlen( $e ); $t = array(); foreach ( $ks as $k ) { $t[] = (int) $ges[ $k ] . ' ' . ( 'a' === $k ? 'Aspektwechsel' : $arten[ $k ][1] . ( 1 === (int) $ges[ $k ] ? '' : ( 's' === $k ? 'es' : ( 't' === $k ? '' : 'e' ) ) ) ); }
	$h .= '<p><b>Insgesamt:</b> ' . esc_html( implode( ' · ', $t ) ) . '</p>';
	$mine = array_filter( $e, function ( $x ) use ( $ks, $von ) { return in_array( $x['k'], $ks, true ) && mxbo_tag( $x['ts'] ) >= $von; } );
	if ( 'a' === $g ) {
		$top = array(); $sit = array(); $std = array_fill( 0, 24, 0 );
		foreach ( $mine as $x ) { if ( '' !== $x['w'] ) { $top[ $x['w'] ] = ( $top[ $x['w'] ] ?? 0 ) + 1; } foreach ( mxbo_sit_teile( $x['o'] ?? '' ) as $sq ) { $sit[ $sq ] = ( $sit[ $sq ] ?? 0 ) + 1; } $std[ (int) wp_date( 'G', (int) $x['ts'] ) ]++; }
		arsort( $top ); arsort( $sit ); $top = array_slice( $top, 0, 6, true ); $sit = array_slice( $sit, 0, 6, true );
		$ra = array( 'rolle' => 0, 'ausgeloest' => 0, '' => 0 ); foreach ( $mine as $x ) { $ak = (string) ( $x['art'] ?? '' ); $ra[ isset( $ra[ $ak ] ) ? $ak : '' ]++; }
		if ( $ra['rolle'] || $ra['ausgeloest'] ) { $h .= '<h3>Wie kommen deine Wechsel zustande? (30 Tage)</h3>' . mxbo_balken( array_filter( array( '🎭 Rolle oder Situation' => $ra['rolle'], '⚡ Trigger - Plötzlich ausgelöst' => $ra['ausgeloest'], 'ohne Angabe' => $ra[''] ) ) ); }
		if ( $top ) { $h .= '<h3>Deine häufigsten Aspekte (30 Tage)</h3><p class="mxbo-q">Das sind die Kammern deines Rades, die du am meisten anwählst.</p>' . mxbo_balken( $top ); }
		else { $h .= '<p class="mxbo-q">Sobald du Aspekte mit Namen einträgst, siehst du hier, welche du am häufigsten anwählst.</p>'; }
		if ( $sit ) { $h .= '<h3>Wo wechselst du? (30 Tage)</h3><p class="mxbo-q">Das sind deine Wechselstellen. Dort lohnt sich der 3-Sekunden-Stopp.</p>' . mxbo_balken( $sit ); }
		if ( count( $mine ) >= 5 ) { $b = array_keys( $std, max( $std ) ); $h .= '<p class="mxbo-q">Die meisten Wechsel bemerkst du gegen <b>' . (int) $b[0] . ' Uhr</b>.</p>'; }
		if ( function_exists( 'mxoa_karte' ) ) { $h .= mxoa_karte( $uid ); }
	} else {
		$top = array(); foreach ( $mine as $x ) { if ( '' !== $x['w'] ) { $top[ $x['w'] ] = ( $top[ $x['w'] ] ?? 0 ) + 1; } }
		arsort( $top ); $top = array_slice( $top, 0, 6, true );
		if ( $top ) { $h .= '<h3>Was du am häufigsten bemerkst (30 Tage)</h3>' . mxbo_balken( $top ); }
		$bru = array_filter( $e, function ( $x ) use ( $ks ) { return in_array( $x['k'], $ks, true ); } );
		if ( $bru ) {
			$h .= '<h3>Letzte Einträge</h3><ul class="mxbo-liste">'; $n = 0;
			foreach ( array_reverse( $bru ) as $x ) { if ( ++$n > 8 ) { break; } $a = $arten[ $x['k'] ]; $h .= '<li><span class="ic">' . $a[0] . '</span><span class="tx"><b>' . esc_html( $a[1] ) . '</b> · ' . esc_html( wp_date( 'j.n. H:i', (int) $x['ts'] ) ) . ( '' !== $x['w'] ? '<small>' . esc_html( $x['w'] ) . '</small>' : '' ) . ( '' !== $x['t'] ? '<small>' . esc_html( $x['t'] ) . '</small>' : '' ) . '</span></li>'; }
			$h .= '</ul>';
		} else { $h .= '<p class="mxbo-q">Noch nichts eingetragen. Nach ein paar Wochen siehst du hier, ob sich ein Muster zeigt.</p>'; }
	}
	return $h;
}

function mxbo_chips( $id, $liste ) {
	$c = ''; foreach ( $liste as $a ) { $c .= '<button type="button" data-w="' . esc_attr( $a ) . '">' . esc_html( $a ) . '</button>'; }
	return '<div class="mxbo-chips" id="' . esc_attr( $id ) . '">' . $c . '</div>';
}

// ---- Reiter 1: Aspekte -----------------------------------------------------
// Ein Eintrag (Aspektwechsel, Bruch, Sprung) als Listenzeile mit Ändern- und Löschen-Knopf
// Zugeordneter Standardaspekt zu einem eigenen Aspektnamen, als Zusatz in der Eintragszeile
// Hauptaspekt zu einem Aspektnamen: Standardaspekt bleibt er selbst, eigene Unteraspekte laufen über die gemerkte Zuordnung
function mxbo_ober( $w, $map ) {
	$w = trim( (string) $w ); if ( '' === $w ) { return ''; }
	foreach ( mxbo_aspekte() as $a ) { if ( mb_strtolower( $a ) === mb_strtolower( $w ) ) { return $a; } }
	if ( function_exists( 'mxha_int_zu' ) && '' !== mxha_int_zu( $w ) ) { return mxha_int_zu( $w ); } // integrierte Seite: derselbe Aspekt (seit 1.970.0)
	foreach ( (array) $map as $k => $v ) { if ( mb_strtolower( trim( (string) $k ) ) === mb_strtolower( $w ) && '' !== (string) $v ) { return (string) $v; } }
	return $w;
}
function mxbo_oa_zusatz( $x ) {
	if ( 'a' !== ( $x['k'] ?? '' ) || '' === trim( (string) $x['w'] ) ) { return ''; }
	static $m = null; if ( null === $m ) { $m = get_user_meta( get_current_user_id(), 'mxoa_map', true ); $m = is_array( $m ) ? $m : array(); }
	$n = mb_strtolower( trim( (string) $x['w'] ) );
	foreach ( $m as $k => $v ) { if ( mb_strtolower( trim( (string) $k ) ) === $n && '' !== (string) $v ) { return ' <em style="font-weight:400">(Hauptaspekt: ' . esc_html( (string) $v ) . ')</em>'; } }
	return '';
}
// Selbsterkenntnis-Bereich (eigene Antworten, Kurzanalyse, Rückfrage, Übung) unter einem Aspektwechsel, siehe Modul 97-selbsterkenntnis
function mxbo_aki_html( $x ) {
	if ( 'a' !== ( $x['k'] ?? '' ) || empty( $x['id'] ) || ! function_exists( 'mxse_panel_html' ) ) { return ''; }
	return mxse_panel_html( 'a:' . $x['id'], 'a', $x );
}
function mxbo_li( $x, $arten, $mit_datum = false ) {
	$a = $arten[ $x['k'] ] ?? array( '•', '' ); $bf = function_exists( 'mxer_btns' ) ? mxer_btns( $x ) : '';
	return '<li><span class="ic">' . $a[0] . '</span><span class="tx"><b>' . esc_html( $a[1] ) . '</b>' . ( '' !== (string) $x['w'] ? ': ' . esc_html( $x['w'] ) . mxbo_oa_zusatz( $x ) : '' ) . ( 'ausgeloest' === ( $x['art'] ?? '' ) ? ' <em style="font-weight:400">⚡ ausgelöst</em>' : ( 'rolle' === ( $x['art'] ?? '' ) ? ' <em style="font-weight:400">🎭 Rolle</em>' : '' ) ) . '<small>' . esc_html( wp_date( $mit_datum ? 'j.n.Y, H:i' : 'H:i', (int) $x['ts'] ) ) . ' Uhr' . ( ! empty( $x['o'] ) ? ' · ' . esc_html( $x['o'] ) : '' ) . ( '' !== (string) $x['t'] ? ' · ' . esc_html( $x['t'] ) : '' ) . '</small></span>' . ( is_array( $bf ) ? $bf[0] : '' ) . '<button type="button" class="x" data-id="' . esc_attr( $x['id'] ) . '" aria-label="Eintrag löschen">✕</button>' . ( is_array( $bf ) ? $bf[1] : '' ) . mxbo_aki_html( $x ) . '</li>';
}
// Start-Aspekte je Tag (Verlauf): Datum => array( w, ts )
function mxbo_starts( $uid ) { $s = get_user_meta( $uid, 'mxbo_js', true ); return is_array( $s ) ? $s : array(); }
function mxbo_start_heute( $uid ) {
	$j = get_user_meta( $uid, 'mxbo_j', true ); if ( ! is_array( $j ) || '' === (string) ( $j['w'] ?? '' ) || wp_date( 'Y-m-d', (int) ( $j['ts'] ?? 0 ) ) !== current_time( 'Y-m-d' ) ) { return null; } return $j;
}
// Oben im Reiter: Stand von heute, Verlauf des Tages und das eine Eintragsformular
function mxbo_hk_html( $uid ) {
	$arten = mxbo_arten(); $e = mxbo_alle( $uid ); $heute = mxbo_tag( time() ); $st = mxbo_start_heute( $uid );
	$hw = array_values( array_filter( $e, function ( $x ) use ( $heute ) { return 'a' === $x['k'] && mxbo_tag( $x['ts'] ) === $heute; } ) ); usort( $hw, function ( $p, $q ) { return (int) $p['ts'] - (int) $q['ts']; } );
	$akt = $hw ? (string) $hw[ count( $hw ) - 1 ]['w'] : ( $st ? (string) $st['w'] : '' ); $n = count( $hw );
	// Bereich "Heute": Stand und Verlauf des Tages
	if ( ! $st && ! $hw ) { $h = '<p class="mxbo-q" style="margin:0"><b>Guten Tag!</b> Welcher Aspekt ist gerade am Steuer? Das ist dein Start für heute.</p>'; }
	else { $h = '<p class="mxbo-st1"><span>Aktuell</span><b>' . ( '' !== $akt ? esc_html( $akt ) : '–' ) . '</b><em>' . $n . ' Wechsel heute</em></p>'; }
	if ( $st || $hw ) {
		$h .= '<ul class="mxbo-liste" style="margin-bottom:6px">';
		if ( $st ) { $h .= '<li><span class="ic">🌅</span><span class="tx"><b>Start</b>: ' . esc_html( $st['w'] ) . '<small>' . esc_html( wp_date( 'H:i', (int) $st['ts'] ) ) . ' Uhr</small></span><a href="#" class="mxbo-chg" role="button">ändern</a></li>'; }
		foreach ( $hw as $x ) { $h .= mxbo_li( $x, $arten ); }
		$h .= '</ul>';
		if ( $st ) { $h .= '<div id="mxbo-sa-w" class="mxbo-sa" style="display:none"><p class="mxbo-q" style="margin:0 0 4px"><b>Start-Aspekt ändern</b></p>' . mxbo_select( 'mxbo-sa', array_merge( array( '👁 Beobachter (Hauptaspekt)' ), mxbo_aspekte() ), 'Aspekt auswählen …' ) . '<input type="hidden" id="mxbo-sa-e" maxlength="200" placeholder="Oder selbst eintragen" aria-label="Anderer Start-Aspekt"><button type="button" class="mxbo-go mxbo-sm" data-act="startmini" style="width:auto;margin:6px 0 4px;padding:8px 16px">Speichern</button></div>'; }
	}
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$stp = function ( $nr, $titel, $opt, $inner, $attr = '', $cls = '' ) { return '<div class="mxbo-stp' . ( '' !== $cls ? ' ' . $cls : '' ) . '"' . $attr . '><div class="stph"><span class="n">' . $nr . '</span><b>' . $titel . '</b>' . ( '' !== $opt ? '<em>' . $opt . '</em>' : '' ) . '</div>' . $inner . '</div>'; };
	$out = $sec( 's-heute', '🎭 Heute: Startaspekt &amp; Aspektwechsel', $h );
	// Schritt 1: Aspekt
	$s1 = mxbo_select( 'mxbo-asp', array_merge( array( '👁 Beobachter (Hauptaspekt)' ), mxbo_aspekte() ), 'Aspekt auswählen …' )
		. '<input type="hidden" id="mxbo-eigen" maxlength="200" placeholder="Oder eigenen Unteraspekt eintragen" aria-label="Eigener Unteraspekt">'
		. '<p class="mxbo-hint" style="margin:4px 0 8px;font-size:13px;color:#5a567a">Eigene Unteraspekte ordnet die App automatisch einem übergeordneten Aspekt zu. Du siehst ihn danach im Verlauf und in der Auswertung.</p>'
		. '<details class="mxbo-mini"><summary>👁 Was ist der Beobachter (Hauptaspekt)?</summary><p>Wähle ihn, wenn du das Erlebte aus der übergeordneten Position wahrnimmst, also zusiehst, ohne dich mit einem Aspekt zu identifizieren.</p></details>';
	$t1 = $st || $hw ? 'Aspekt gewechselt?' : 'In welchem Aspekt bist du gerade?';
	if ( $st || $hw ) {
		$f = $stp( '1', $t1, 'nötig', $s1 );
		// Schritt 2: Wie kam der Wechsel?
		$f .= $stp( '2', 'Wie kam der Wechsel?', 'freiwillig', '<div class="mxbo-art2" id="mxbo-art2"><button type="button" data-art="rolle"><b>🎭 Rolle oder Situation</b><small>zum Beispiel Chef, Restaurant, Partner</small></button><button type="button" data-art="ausgeloest"><b>⚡ Trigger - Plötzlich ausgelöst</b><small>Etwas ist passiert, und ich bin automatisch hineingerutscht</small></button></div>' );
		// Trigger-Fragen: nur sichtbar, wenn "Trigger" gewählt wurde
		if ( mxbo_t_ok() ) {
			$tr = '<p class="mxbo-hint" style="margin:0 0 4px;font-size:13px;color:#5a567a">Der Aspekt, den du oben gewählt hast, wird dem Trigger zugeordnet.</p>'
				. '<p class="mxbo-sb3">Was ist passiert?</p>'
				. '<p class="mxbo-q" style="margin:4px 0 4px"><b>Was hat mich getriggert?</b></p><textarea id="mxbo-t-was" maxlength="600" rows="3" placeholder="Was ist passiert?" aria-label="Was hat mich getriggert"></textarea>'
				. '<p class="mxbo-q" style="margin:0 0 4px"><b>Auslöser</b></p>' . mxbo_gruppen_kacheln( mxbo_t_optionen(), 'id="mxbo-t-a"' ) . mxbo_ausl_frei( 'id="mxbo-t-ae"' )
				. '<p class="mxbo-q" style="margin:0 0 4px"><b>Wie stark war es?</b> (1 bis 5, freiwillig)</p>' . mxbo_select( 'mxbo-t-s', array( '1', '2', '3', '4', '5' ), 'Auswählen …' )
				. '<p class="mxbo-sb3">Wie habe ich reagiert?</p>'
				. '<p class="mxbo-q" style="margin:4px 0 4px"><b>Meine Reaktion</b></p><textarea id="mxbo-t-re" maxlength="600" rows="2" placeholder="Was habe ich gedacht, gesagt oder getan?" aria-label="Meine Reaktion"></textarea>'
				. '<p class="mxbo-q" style="margin:0 0 4px"><b>Was lag darunter?</b> (freiwillig)</p><textarea id="mxbo-t-da" maxlength="600" rows="2" placeholder="Angst, Verletzung, ein Bedürfnis …" aria-label="Was lag darunter"></textarea>'
				. '<p class="mxbo-sb3">Wie wäre ich als wahres Selbst?</p>'
				. '<p class="mxbo-q" style="margin:4px 0 4px"><b>Wie hätte ich gern reagiert?</b> (freiwillig) Wie würde ich reagieren, wenn ich mein wahres Selbst wäre?</p><textarea id="mxbo-t-wu" maxlength="600" rows="3" placeholder="Ruhig, klar, liebevoll … was würde ich sagen oder tun?" aria-label="Reaktion als wahres Selbst"></textarea>';
			$f .= $stp( '⚡', 'Trigger festhalten', '', $tr, ' id="mxbo-trg" style="display:none"', 'trg' );
		}
		// Schritt 3: Wo, mit wem, wann, Beobachtung
		$f .= $stp( '3', 'Wo, mit wem oder wann? Deine Beobachtung', 'freiwillig',
			'<p class="mxbo-q" style="margin:0 0 4px"><b>Wo, mit wem oder wann?</b></p>' . mxbo_sit_kacheln( 'mxbo-sit-a' ) . '<input type="text" id="mxbo-sit-a-e" maxlength="200" placeholder="Oder selbst eintragen" aria-label="Oder selbst eintragen">'
			. '<p class="mxbo-q" style="margin:0 0 4px"><b>📝 Meine Beobachtung</b></p><textarea id="mxbo-priv-a" maxlength="1000" rows="4" placeholder="Was ist dir aufgefallen, bei dir oder bei anderen Menschen?"></textarea>'
			. ( function_exists( 'mxax_themen' ) ? '<label class="mxbo-chk"><input type="checkbox" id="mxbo-teil-c"><span>🌍 Mit dem BaseCamp teilen <small>(erscheint im Austausch bei „Aspekte“)</small></span></label>' : '' ) );
		// Schritt 4: Wann war das? und Speichern
		$f .= '<button type="button" class="mxbo-go" data-k="a">Aspektwechsel speichern</button>';
		$dk = '<span style="display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%"><span>✍️ Neuer Eintrag</span><input type="date" id="mxbo-wann-a-d" value="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" aria-label="Datum des Eintrags" style="width:auto;margin:0;padding:6px 10px;border-radius:10px;border:0;font-size:15px;font-weight:700;background:#fff;color:#1d3f9c"></span>';
		$out .= $sec( 's-neu', $dk, $f );
	} else {
		$out .= $sec( 's-neu', '🌅 Start in den Tag', $stp( '1', $t1, 'nötig', $s1 ) . '<button type="button" class="mxbo-go" data-act="start">🔎 Start-Aspekt festlegen</button>' );
	}
	return $out;
}
// Verlauf: je Tag eine Zeile mit dem Weg durch die Aspekte, nach Jahr, Monat und Woche sortiert
// Gruppierung für Verläufe: Jahr und Monat als schlanke Überschrift, Woche als zuklappbare Zeile, darin die Tageskarten
function mxbo_gruppiert( $items ) {
	if ( ! $items ) { return ''; }
	$wo = array(); $mc = array(); $jc = array();
	foreach ( $items as $it ) {
		$ts = strtotime( $it['tag'] . ' 12:00:00' ); $ws = wp_date( 'Y-m-d', strtotime( 'monday this week', $ts ) ); $wo[ $ws ][] = array( $it['html'], $ts );
		$mk = wp_date( 'Y-m', $ts ); $yk = wp_date( 'Y', $ts ); $mc[ $mk ] = ( $mc[ $mk ] ?? 0 ) + 1; $jc[ $yk ] = ( $jc[ $yk ] ?? 0 ) + 1;
	}
	krsort( $wo ); $h = ''; $lm = ''; $ly = ''; $first = true; $nw = wp_date( 'Y-m-d', strtotime( 'monday this week', strtotime( mxbo_tag( time() ) . ' 12:00:00' ) ) );
	foreach ( $wo as $ws => $l ) {
		$ts = $l[0][1]; $mk = wp_date( 'Y-m', $ts ); $yk = wp_date( 'Y', $ts );
		if ( $yk !== $ly ) { $h .= '<div class="mxbo-gj">' . esc_html( $yk ) . ' <small>' . (int) $jc[ $yk ] . '</small></div>'; $ly = $yk; $lm = ''; }
		if ( $mk !== $lm ) { $h .= '<div class="mxbo-gm">' . esc_html( wp_date( 'F', $ts ) ) . ' <small>' . (int) $mc[ $mk ] . '</small></div>'; $lm = $mk; }
		$mon = strtotime( $ws . ' 12:00:00' ); $so = $mon + 6 * DAY_IN_SECONDS;
		$h .= '<details class="mxbo-wk"' . ( $first || $ws === $nw ? ' open' : '' ) . '><summary><span>Woche ' . esc_html( wp_date( 'W', $mon ) ) . ' · ' . esc_html( wp_date( 'j. M', $mon ) . ' – ' . wp_date( 'j. M', $so ) ) . '</span><small>' . count( $l ) . '</small></summary>' . implode( '', array_column( $l, 0 ) ) . '</details>';
		$first = false;
	}
	return $h;
}
// Gemeinsame Darstellung für Verlauf (Tageskarten je Wochentag farbig), Trigger und Glaubenssätze
function mxbo_vl_css() {
	$f = array( 1 => array( '#2f6fe4', '#b9d0f7', '#eef4ff' ), 2 => array( '#7c4dff', '#cfc3f5', '#f3efff' ), 3 => array( '#2e9e5b', '#b6e0c7', '#e8f7ee' ), 4 => array( '#d97706', '#f5d199', '#fff6e8' ), 5 => array( '#d6457a', '#f4bdd2', '#fff0f5' ), 6 => array( '#0f9aa8', '#b4e1e6', '#e8f8fa' ), 7 => array( '#c0392b', '#f1bdb7', '#fdeeed' ) );
	$c = '<style>'; foreach ( $f as $n => $v ) { $c .= '.wd' . $n . '{--c1:' . $v[0] . ';--c2:' . $v[1] . ';--c3:' . $v[2] . '}'; }
	return $c . 'details.mxbo-tg{border:2px solid var(--c2);border-radius:16px;margin:0 0 12px;padding:0;background:var(--c3);overflow:hidden}details.mxbo-tg:last-child{border:2px solid var(--c2)}'
		. 'details.mxbo-tg>summary{list-style:none;cursor:pointer;display:flex;flex-wrap:wrap;gap:3px 10px;align-items:baseline;padding:11px 14px;background:var(--c1);color:#fff;font-size:inherit;font-weight:inherit}details.mxbo-tg>summary::-webkit-details-marker{display:none}details.mxbo-tg>summary::marker{content:""}'
		. 'details.mxbo-tg>summary .d{font-weight:800;font-size:16px}details.mxbo-tg>summary .n{margin-left:auto;font-size:13px;opacity:.95}details.mxbo-tg>summary .n::after{content:" ▾"}details.mxbo-tg[open]>summary .n::after{content:" ▴"}details.mxbo-tg>summary .c{flex-basis:100%;font-size:14px;line-height:1.35;color:#fff;overflow-wrap:anywhere}'
		. 'details.mxbo-tg .tb{padding:4px 14px 10px}details.mxbo-tg .mxbo-liste li{border-color:var(--c2)}details.mxbo-tg .mxbo-not{background:#fff;border:1px solid var(--c2);border-radius:12px;padding:10px 12px;margin:8px 0}'
		. 'details.mxbo-gk{border:2px solid var(--c2);border-radius:16px;margin:0 0 12px;background:var(--c3);overflow:hidden}details.mxbo-gk>summary{list-style:none;cursor:pointer;padding:11px 14px;background:var(--c1);color:#fff;font-weight:800;font-size:16px}details.mxbo-gk>summary::-webkit-details-marker{display:none}details.mxbo-gk>summary::marker{content:""}'
		. 'details.mxbo-gk>div{padding:4px 12px 10px}details.mxbo-gk .mxbo-not{background:#fff;border:1px solid var(--c2);border-radius:12px;padding:10px 12px;margin:8px 0}'
		. 'details.mxbo-wk{margin:0 0 10px}details.mxbo-wk>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 12px;border-radius:12px;background:#ece8fb;color:#2a1670;font-weight:700;margin:0 0 8px}details.mxbo-wk>summary::-webkit-details-marker{display:none}details.mxbo-wk>summary small{background:#fff;border-radius:99px;padding:1px 9px;font-size:12.5px}'
		. '.mxbo-gm{margin:16px 0 8px;padding:0 0 4px;font-size:17px;font-weight:800;color:#2a1670;border-bottom:2px solid #cfc3f5}.mxbo-gj{margin:20px 0 6px;font-size:21px;font-weight:900;color:#4b2fd0}.mxbo-gm small,.mxbo-gj small{font-size:13px;font-weight:600;color:#5a567a}'
		. '.mxbo-tc{border:2px solid #f0c36d;border-radius:16px;margin:0 0 12px;background:#fffaf0;overflow:hidden}.mxbo-tc .tch{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;background:#e59a00;color:#fff}.mxbo-tc .tcb{padding:10px 14px}</style>';
}
function mxbo_verlauf_a( $uid ) {
	// Gemeinsame Verlaufsliste (wie bei Reality Switch): Jahr/Monat, einklappbare Gruppen, Detailansicht
	if ( function_exists( 'mxvl_html' ) ) {
		$arten = mxbo_arten(); $heute = mxbo_tag( time() ); $it = array();
		foreach ( mxbo_alle( $uid ) as $x ) {
			if ( 'a' !== $x['k'] || mxbo_tag( $x['ts'] ) === $heute ) { continue; }
			$ts = (int) $x['ts']; $bf = function_exists( 'mxer_btns' ) ? mxer_btns( $x ) : ''; $a = $arten['a'] ?? array( '🎭', 'Aspektwechsel' );
			$titel = '' !== trim( (string) $x['w'] ) ? (string) $x['w'] : $a[1]; $txt = trim( (string) $x['t'] );
			$art = 'ausgeloest' === ( $x['art'] ?? '' ) ? ' · ⚡ ausgelöst' : ( 'rolle' === ( $x['art'] ?? '' ) ? ' · 🎭 Rolle' : '' );
			$it[] = array( 'ts' => $ts, 'k' => 'a', 'ic' => $a[0], 'titel' => $titel, 'unter' => wp_date( 'j.n.', $ts ) . ' · ' . wp_date( 'H:i', $ts ) . ' Uhr' . ( ! empty( $x['o'] ) ? ' · ' . $x['o'] : '' ) . $art, 'text' => $txt,
				'detail' => '<h3>' . $a[0] . ' ' . esc_html( $titel ) . '</h3><p class="mxvl-meta">' . esc_html( $a[1] . ' · ' . wp_date( 'j. F Y', $ts ) . ', ' . wp_date( 'H:i', $ts ) . ' Uhr' . ( ! empty( $x['o'] ) ? ' · ' . $x['o'] : '' ) . $art ) . '</p>' . mxbo_oa_zusatz( $x ) . ( '' !== $txt ? '<p class="mxvl-tx">' . esc_html( $txt ) . '</p>' : '' )
					. ( is_array( $bf ) ? $bf[0] : '' ) . '<button type="button" class="x" data-id="' . esc_attr( $x['id'] ) . '" aria-label="Eintrag löschen">✕ Löschen</button>' . ( is_array( $bf ) ? $bf[1] : '' ) . mxbo_aki_html( $x ) );
		}
		foreach ( mxbo_starts( $uid ) as $s ) {
			$ts = (int) ( $s['ts'] ?? 0 ); if ( mxbo_tag( $ts ) === $heute || '' === (string) ( $s['w'] ?? '' ) ) { continue; }
			$it[] = array( 'ts' => $ts, 'k' => 'start', 'ic' => '🌅', 'titel' => 'Start: ' . $s['w'], 'unter' => wp_date( 'j.n.', $ts ) . ' · ' . wp_date( 'H:i', $ts ) . ' Uhr', 'text' => '',
				'detail' => '<h3>🌅 Start: ' . esc_html( $s['w'] ) . '</h3><p class="mxvl-meta">' . esc_html( wp_date( 'j. F Y, H:i', $ts ) ) . ' Uhr</p>' );
		}
		foreach ( mxbo_notizen( $uid ) as $x ) {
			if ( 'a' !== ( $x['g'] ?? '' ) ) { continue; } $ts = (int) $x['ts']; if ( mxbo_tag( $ts ) === $heute ) { continue; }
			$it[] = array( 'ts' => $ts, 'k' => 'n', 'ic' => '📝', 'titel' => 'Notiz', 'unter' => wp_date( 'j.n.', $ts ) . ' · ' . wp_date( 'H:i', $ts ) . ' Uhr', 'text' => (string) $x['t'],
				'detail' => '<h3>📝 Notiz</h3><p class="mxvl-meta">' . esc_html( wp_date( 'j. F Y, H:i', $ts ) ) . ' Uhr</p><p class="mxvl-tx">' . nl2br( esc_html( $x['t'] ) ) . '</p><button type="button" class="nx" data-nid="' . esc_attr( $x['id'] ) . '" aria-label="Löschen">✕ Löschen</button>' );
		}
		if ( ! $it ) { return '<p class="mxbo-q">Hier erscheinen deine früheren Tage, sobald du etwas eingetragen hast.</p>'; }
		return mxvl_html( $it, array( 'pills' => array( 'a' => '🎭 Aspektwechsel', 'start' => '🌅 Start', 'n' => '📝 Notizen' ), 'suche' => 'Im Verlauf suchen …', 'sichtbar' => 40 ) );
	}
	$arten = mxbo_arten(); $heute = mxbo_tag( time() ); $tage = array();
	foreach ( mxbo_alle( $uid ) as $x ) { if ( 'a' !== $x['k'] ) { continue; } $d = mxbo_tag( $x['ts'] ); if ( $d !== $heute ) { $tage[ $d ]['w'][] = $x; } }
	foreach ( mxbo_starts( $uid ) as $s ) { $d = mxbo_tag( (int) ( $s['ts'] ?? 0 ) ); if ( $d !== $heute && '' !== (string) ( $s['w'] ?? '' ) ) { $tage[ $d ]['s'] = $s; } }
	foreach ( mxbo_notizen( $uid ) as $x ) { if ( 'a' !== ( $x['g'] ?? '' ) ) { continue; } $d = mxbo_tag( (int) $x['ts'] ); if ( $d !== $heute ) { $tage[ $d ]['n'][] = $x; } }
	if ( ! $tage ) { return '<p class="mxbo-q">Hier erscheinen deine früheren Tage, sobald du etwas eingetragen hast.</p>'; }
	krsort( $tage ); $it = array();
	foreach ( $tage as $d => $t ) {
		$w = $t['w'] ?? array(); usort( $w, function ( $p, $q ) { return (int) $p['ts'] - (int) $q['ts']; } ); $kette = array(); if ( ! empty( $t['s'] ) ) { $kette[] = $t['s']['w']; } foreach ( $w as $x ) { $kette[] = '' !== (string) $x['w'] ? $x['w'] : '?'; }
		$li = ''; if ( ! empty( $t['s'] ) ) { $li .= '<li><span class="ic">🌅</span><span class="tx"><b>Start</b>: ' . esc_html( $t['s']['w'] ) . '<small>' . esc_html( wp_date( 'H:i', (int) $t['s']['ts'] ) ) . ' Uhr</small></span></li>'; }
		foreach ( $w as $x ) { $li .= mxbo_li( $x, $arten ); }
		$no = ''; foreach ( array_reverse( $t['n'] ?? array() ) as $x ) { $no .= '<div class="mxbo-not"><small><b>📝 ' . esc_html( wp_date( 'H:i', (int) $x['ts'] ) ) . ' Uhr</b></small> <button type="button" class="nx" data-nid="' . esc_attr( $x['id'] ) . '" aria-label="Löschen">✕</button><div>' . nl2br( esc_html( $x['t'] ) ) . '</div></div>'; }
		$cnt = count( $w ); $wd = (int) wp_date( 'N', strtotime( $d . ' 12:00:00' ) );
		$it[] = array( 'tag' => $d, 'html' => '<details class="mxbo-tag mxbo-tg wd' . $wd . '"><summary><span class="d">' . esc_html( wp_date( 'l, j. F', strtotime( $d . ' 12:00:00' ) ) ) . '</span><span class="n">' . ( $cnt ? $cnt . ' Wechsel' : 'nur Notiz' ) . '</span>' . ( $kette ? '<span class="c">' . esc_html( implode( ' → ', $kette ) ) . '</span>' : '' ) . '</summary><div class="tb">' . ( $li ? '<ul class="mxbo-liste">' . $li . '</ul>' : '' ) . $no . '</div></details>' );
	}
	return mxbo_gruppiert( $it );
}
function mxbo_a_eintragen( $uid ) {
	$css = '<style>.mxbo-art2{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 8px}@media(max-width:560px){.mxbo-art2{grid-template-columns:1fr}}.mxbo-art2 button{display:block;width:100%;text-align:left;border:1px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:14px;padding:10px 12px;cursor:pointer;box-shadow:none;line-height:1.3}.mxbo-art2 button b{display:block;font-size:15px}.mxbo-art2 button small{display:block;font-size:12.5px;color:#5a567a;font-weight:400}.mxbo-art2 button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxbo-art2 button.on small{color:#e6e1ff}.mxbo-st1{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 10px;margin:0 0 10px;padding:10px 14px;border-radius:14px;background:#efe9ff}.mxbo-st1 span{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6a54b5}.mxbo-st1 b{font-size:19px;color:#2d1b69}.mxbo-st1 em{font-style:normal;font-size:13px;color:#5a567a;margin-left:auto}.mxbo-tag{padding:10px 14px;border-bottom:1px solid #e6e0fa}.mxbo-tag:last-child{border:0}.mxbo-th{display:flex;justify-content:space-between;align-items:baseline;gap:8px}.mxbo-th small{opacity:.7}.mxbo-ch{margin:3px 0 4px;font-size:15px;color:#2d1b69;overflow-wrap:anywhere}.mxbo-tag details summary{cursor:pointer;font-size:13px;font-weight:700;color:#5b3fc4;padding:4px 0}.mxbo-chk{display:flex;gap:10px;align-items:center;margin:10px 0;font-size:15px}.mxbo-chk input{width:auto;margin:0}.mxbo-sec{border-radius:20px;margin:0 0 16px;overflow:hidden;border:2px solid var(--c2)}.mxbo-sec .sh{padding:13px 16px;font-size:17px;font-weight:700;color:#fff;background:var(--c1)}.mxbo-sec .sb{padding:14px 14px 4px;background:var(--c3)}.mxbo-sec.s-heute{--c1:#6b46e5;--c2:#cfc3f5;--c3:#f3efff}.mxbo-sec.s-neu{--c1:#2f6fe4;--c2:#b9d0f7;--c3:#eef4ff}.mxbo-sec.s-verl{--c1:#b8860b;--c2:#ecd9a0;--c3:#fdf6e3}.mxbo-sec.s-selbst{--c1:#2e9e5b;--c2:#b6e0c7;--c3:#e8f7ee}.mxbo-stp{background:#fff;border:1px solid rgba(0,0,0,.08);border-radius:16px;padding:12px 12px 8px;margin:0 0 12px}.mxbo-stp .stph{display:flex;align-items:center;gap:10px;margin:0 0 10px}.mxbo-stp .stph .n{flex:none;min-width:28px;height:28px;border-radius:99px;background:var(--c1);color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center}.mxbo-stp .stph b{font-size:16px;color:#14112b}.mxbo-stp .stph em{margin-left:auto;flex:none;font-style:normal;font-size:12px;color:#5a567a;background:#eef0f6;border-radius:99px;padding:2px 9px}.mxbo-stp.trg{background:#fffaf0;border-color:#f0c36d}.mxbo-stp.trg .stph .n{background:#e59a00}.mxbo-sb3{margin:12px 0 6px;padding:6px 10px;border-radius:10px;background:#fff1cc;font-weight:700;font-size:14px;color:#6b4a00}.mxbo-mini summary{cursor:pointer;font-size:13px;font-weight:700;color:#4b2fd0;padding:4px 0}.mxbo-mini p{font-size:13px;color:#5a567a;margin:4px 0 6px}.mxbo-sec .mxbo-card{margin:0 0 12px}.mxbo-liste li .mxbo-chg{flex:none;margin-left:auto;align-self:center;font-size:13px;font-weight:700;color:#4b2fd0;text-decoration:none;padding:6px 12px;border-radius:99px;background:#efe9ff}.mxbo-sa{margin:6px 0 10px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #cfc3f5}</style>';
	$h = $css . ( function_exists( 'mxer_css_js' ) ? mxer_css_js() : '' ) . '<div id="mxbo-hk">' . mxbo_hk_html( $uid ) . '</div>'
		. '<p class="mxbo-msg" id="mxbo-tm-a"></p>';
	// Zwei Kacheln nebeneinander (Aspekte, Trigger): Tippen klappt darunter den Verlauf auf, immer nur einer offen
	$na = 0; foreach ( mxbo_alle( $uid ) as $x ) { if ( is_array( $x ) && 'a' === ( $x['k'] ?? '' ) ) { $na++; } }
	$tok = mxbo_t_ok(); $nt = $tok ? count( mxbo_t_alle() ) : 0;
	$css2 = mxbo_vl_css() . '<style>.mxbo-vt2{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 12px}.mxbo-vt2 button{display:block;width:100%;text-align:left;border:2px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:18px;padding:14px 14px 12px;cursor:pointer;box-shadow:none;line-height:1.25;font:inherit;min-height:84px}.mxbo-vt2 button .i{display:block;font-size:26px;line-height:1;margin:0 0 6px}.mxbo-vt2 button b{display:block;font-size:17px}.mxbo-vt2 button small{display:block;font-size:13px;color:#5a567a;font-weight:400;margin-top:2px}.mxbo-vt2 button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxbo-vt2 button.on small{color:#e6e1ff}.mxbo-vp{display:none}.mxbo-vp.on{display:block}</style>';
	$kach = '<div class="mxbo-vt2" id="mxbo-vt2"><button type="button" data-vt="a" aria-expanded="false"><span class="i">🎭</span><b>Aspekte</b><small>' . (int) $na . ' ' . 'Wechsel' . ', Verlauf</small></button>'
		. ( $tok ? '<button type="button" data-vt="t" aria-expanded="false"><span class="i">⚡</span><b>Trigger</b><small>' . (int) $nt . ' ' . ( 1 === $nt ? 'Eintrag' : 'Einträge' ) . ', Verlauf</small></button>' : '' ) . '</div>';
	$pa = '<div class="mxbo-vp" id="mxbo-vp-a"><div class="mxbo-card hell"><h3>🎭 Verlauf: Aspektwechsel</h3><div id="mxbo-vl-a">' . mxbo_verlauf_a( $uid ) . '</div></div></div>';
	$pt = $tok ? '<div class="mxbo-vp" id="mxbo-vp-t"><div class="mxbo-card hell"><h3>⚡ Meine Trigger</h3><div id="mxbo-t-liste">' . mxbo_t_liste_html( $uid ) . '</div><p class="mxk-small" style="margin:10px 0 0">🔒 Nur du siehst sie. Sie erscheinen auch in deinem Logbuch-Verlauf.</p><p class="mxk-small" style="margin:6px 0 0">💡 Mit „Reaktions-Vorschlag“ schickst du den Text dieses einen Triggers an die KI (Claude). Das passiert nur, wenn du den Knopf drückst. Jeder Trigger bekommt einen Vorschlag.</p></div></div>' : '';
	$js2 = '<script>(function(){var R=document.getElementById("mxbo-vt2");if(!R)return;var B=R.querySelectorAll("button");function zu(){B.forEach(function(b){b.classList.remove("on");b.setAttribute("aria-expanded","false");var p=document.getElementById("mxbo-vp-"+b.getAttribute("data-vt"));if(p)p.classList.remove("on")})}B.forEach(function(b){b.addEventListener("click",function(){var an=b.classList.contains("on");zu();if(an)return;b.classList.add("on");b.setAttribute("aria-expanded","true");var p=document.getElementById("mxbo-vp-"+b.getAttribute("data-vt"));if(p){p.classList.add("on");setTimeout(function(){try{p.scrollIntoView({behavior:"smooth",block:"nearest"})}catch(e){}},50)}})})})();</script>';
	$emp = function_exists( 'mxem_karte' ) ? mxem_karte( 'aspekte' ) : '';
	return $h . $css2 . '<section class="mxbo-sec s-verl"><div class="sh">📜 Verlauf</div><div class="sb">' . $kach . $pa . $pt . '</div></section>' . $js2 . $emp;
}
// Auswertung (Aspekte): Selbsterkenntnis mit Rückblick und Muster, dazu die passende Empfehlung
function mxbo_a_selbst( $uid ) {
	$selbst = function_exists( 'mxse_karte' ) ? mxse_karte( $uid ) : '';
	return '' !== trim( $selbst ) ? '<section class="mxbo-sec s-selbst"><div class="sh">🔎 Selbsterkenntnis und Empfehlung</div><div class="sb">' . $selbst . '</div></section>' : '';
}

function mxbo_t_wissen() {
	return '<details><summary>Was ist ein Trigger?</summary><div><p>Ein Trigger ist ein Auslöser: eine Situation, ein Satz, ein Blick, ein Tonfall oder eine Erinnerung, die in Sekunden eine starke innere Reaktion auslöst. Es kann Ärger sein, Angst, Rückzug, Rechtfertigung oder Scham. Die Reaktion ist meistens viel größer, als die Situation es erklärt.</p></div></details>'
		. '<details><summary>Warum reagiert das Ego?</summary><div><p>Das Ego, dein Alltags-Ich, hat früh gelernt, Verletzungen zu vermeiden. Wenn etwas im Heute an eine alte Wunde erinnert, etwa abgelehnt zu werden, die Kontrolle zu verlieren oder nicht gut genug zu sein, schaltet es auf sein altes Schutzprogramm: angreifen, fliehen, erstarren oder sich anpassen.</p><p>Dabei übernimmt blitzschnell ein bestimmter Aspekt das Steuer, noch bevor du es bemerkst. Die Reaktion gehört dann zur alten Situation und nicht zu der von heute.</p></div></details>'
		. '<details><summary>Warum ist es wichtig, Trigger zu erkennen?</summary><div><p>Solange ein Trigger unbewusst ist, steuert er dich. Sobald du ihn kennst, entsteht eine kleine Lücke zwischen dem Auslöser und deiner Reaktion. In dieser Lücke kannst du wählen.</p><p>Jeder Trigger zeigt dir außerdem, wo noch etwas Ungelöstes liegt: ein Glaubenssatz, ein Aspekt, ein altes Bedürfnis. Wer das erkennt, muss sich nicht mehr verteidigen, und die Realität, die er erlebt, verändert sich mit ihm.</p></div></details>'
		. '<details><summary>Warum nicht mehr ins alte Muster fallen?</summary><div><p>Jede Wiederholung einer Reaktion festigt das Muster. Jedes Mal, wenn du bemerkst, statt automatisch zu reagieren, wird es schwächer. Nach und nach verliert der Trigger seine Kraft, und du bleibst im Beobachter, statt vom Aspekt mitgerissen zu werden.</p><p>Es geht nicht darum, die Reaktion zu unterdrücken. Du fühlst sie, benennst sie und handelst nicht aus ihr heraus.</p></div></details>'
		. '<details><summary>So kommst du vom Reagieren in den Beobachter</summary><div><ol class="mxbo-steps"><li><b>Stopp:</b> Atme einmal lang aus, bevor du etwas sagst oder tust.</li><li><b>Benennen:</b> Sag innerlich „Das ist ein Trigger“.</li><li><b>Spüren:</b> Wo spürst du es im Körper? Bleib kurz dabei.</li><li><b>Fragen:</b> Welcher Aspekt reagiert gerade? Wie alt fühlt er sich an?</li><li><b>Wählen:</b> Was würde der Beobachter jetzt tun?</li><li><b>Aufschreiben:</b> Trage den Trigger hier ein. Später fragst du: Was lag darunter?</li></ol></div></details>';
}
function mxbo_g_wissen() {
	return '<details><summary>Was sind Glaubenssätze?</summary><div><p>Glaubenssätze sind Überzeugungen, die wir für wahr halten, meist seit der Kindheit. Sie laufen im Hintergrund und färben, wie wir Situationen deuten und was wir uns zutrauen.</p><p>Jeder Aspekt bringt seine eigenen Glaubenssätze mit. Der Ängstliche glaubt „Es geht bestimmt schief“, der Kontrollierende „Nur wenn ich alles im Griff habe, bin ich sicher“. Wenn du siehst, welcher Aspekt welchen Satz sagt, wird klar, dass es der Satz einer Rolle ist und nicht die ganze Wahrheit über dich.</p><div class="mxbo-tip"><b>So gehst du vor:</b> Sammle erst einfach, ohne etwas zu verändern. Wenn du einen Satz erkennst, schreib dazu, woher du ihn kennst, und formuliere ihn später so um, dass er dir dient.</div></div></details>'
	. '<details><summary>Wie Glaubenssätze entstehen</summary><div><p>Schon als Kind speichert das Ego, was bei anderen etwas auslöst und was Vorteile bringt. Sätze, die oft gehört wurden, die starke Gefühle begleiteten oder von Vorbildern vorgelebt wurden, brennen sich besonders tief ein: „Sei brav“, „Geld verdirbt den Charakter“, „Ich bin nicht gut genug“.</p><p>Jeder dieser Sätze gehört zu einem Aspekt, der damals geholfen hat, dazuzugehören oder sich zu schützen. Heute läuft er oft weiter, obwohl die Situation längst eine andere ist.</p></div></details>'
	. '<details><summary>Woran du Glaubenssätze erkennst</summary><div><ul class="mxbo-pt"><li>Absolute Wörter wie <b>immer, nie, alle, keiner, muss, darf nicht</b></li><li>Sätze, die mit „Ich bin …“ oder „Man …“ beginnen und wie Tatsachen klingen</li><li>Ein <b>Trigger</b>: Eine Reaktion, die größer ist, als die Situation erklärt, zeigt oft den Satz dahinter</li><li>Ein Körpergefühl wie Enge, Schwere oder Anspannung, sobald du den Satz sagst</li></ul><p>Frag dich nach einem Trigger: <b>Was glaube ich gerade, dass diese Reaktion so stark ist?</b> Der Satz, der dabei auftaucht, ist ein Kandidat für deine Sammlung.</p></div></details>'
	. '<details><summary>Glaubenssätze umformulieren</summary><div><p>Ein Glaubenssatz lässt sich nicht wegdrücken. Das Ego wehrt sich gegen alles, was es abschaffen soll. Besser ist, den Satz zu sehen, den Aspekt dahinter zu erkennen und einen neuen Satz anzubieten, den du glauben kannst.</p><ol class="mxbo-steps"><li><b>Aufschreiben:</b> Halte den Satz wörtlich fest.</li><li><b>Zuordnen:</b> Welcher Aspekt sagt das? Was will er damit schützen?</li><li><b>Prüfen:</b> Stimmt der Satz immer, oder nur in der alten Situation?</li><li><b>Neu formulieren:</b> Aus „Geld ist schwer zu verdienen“ wird zum Beispiel „Ich finde Wege, Geld leicht zu verdienen“. Der neue Satz muss sich glaubhaft anfühlen, sonst sagt der Aspekt sofort Nein.</li><li><b>Üben:</b> Sag den neuen Satz, wenn der Aspekt wieder spricht, und beobachte, was sich ändert.</li></ol></div></details>';
}
function mxbo_a_wissen() {
	return '<h3 class="mxbo-wh" style="margin:30px 0 12px;padding:12px 16px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:18px;text-align:left">📚 Allgemeines Wissen</h3>' . mxbo_a_wissen_allg() . '<h3 class="mxbo-wh" style="margin:30px 0 12px;padding:12px 16px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:18px;text-align:left">💭 Wissen zu Glaubenssätzen</h3>' . mxbo_g_wissen() . '<h3 class="mxbo-wh" style="margin:30px 0 12px;padding:12px 16px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:18px;text-align:left">⚡ Wissen zu Triggern</h3>' . mxbo_t_wissen();
}
function mxbo_a_wissen_allg() {
	return '<details><summary>Du bist nicht dein Ego</summary><div>'
	. '<p>Jeder kennt das Ego, auch wenn er das Wort selten benutzt. Es ist ein „Phantomselbst“: ein falsches Selbst, das entsteht, während wir heranwachsen und konditioniert werden. Es besteht aus Verstandesaktivität, und wir halten uns für diese Gedanken. Das ist die unbewusste <b>Identifikation mit dem Verstand</b>.</p>'
	. '<p>Das Ego lebt von Vergangenheit und Zukunft. Den jetzigen Moment sieht es „durch die Augen der Vergangenheit“. Der Verstand ist ein Stratege und Taktiker, der seine Position sichern will. Es geht nicht darum, den Verstand loszuwerden. Er ist ein praktisches Werkzeug. Das Ziel ist Flexibilität: ihn ein- und ausschalten zu können, statt von ihm geschaltet zu werden.</p>'
	. '<p>Das Ego besteht aus vielen <b>Aspekten</b>: Rollen, Charaktere, „Emotionsträger“. Je nach Situation wählt dein Ego einen davon an, meist ohne dass du es merkst.</p>'
	. '<p>Du kennst das: Mit deinem Partner sprichst du anders als mit deinem Chef, bei einer Behörde wieder anders. Stimme, Gesichtsausdruck, Haltung und sogar das Gefühl ändern sich. Du trägst dann eine andere Rolle, als wärst du kurz ein anderer Mensch.</p></div></details>'
	. '<details><summary>Jeder Aspekt verhält sich anders</summary><div>'
	. '<p>Jeder Aspekt hat sein eigenes Gefühl und seine eigene Stimmung. Dazu kommen eine andere <b>Stimme und Stimmlage</b>, eine andere <b>Grundhaltung</b>, eine andere <b>Mimik</b> und andere <b>Gestik</b>. Es wirkt, als wäre es eigentlich eine andere Person.</p>'
	. '<p>Am einfachsten lernst du das, indem du <b>andere Menschen beobachtest</b>: Wie verändern sich Stimme, Gesicht, Haltung und Bewegungen, wenn jemand vom Gespräch mit einem Freund ins Telefonat mit der Behörde wechselt? Wenn du das bei anderen siehst, erkennst du es auch bei dir.</p>'
	. '<div class="mxbo-tip"><b>Merkmale zum Hinschauen:</b> Gefühl und Stimmung · Stimme und Stimmlage · Grundhaltung · Mimik · Gestik und Körperhaltung · Wortwahl und Sprechtempo.</div></div></details>'
	. '<details><summary>Das Rad mit den 12 Kammern</summary><div>'
	. '<p>Stell dir ein Roulette-Rad mit 12 Kammern vor. Aus diesen wählst du im Alltag ständig die Rolle, die du gerade brauchst. Das sind die <b>12 Hauptaspekte</b>, das gemeinsame Modell für alle. Mit zwei bis vier davon identifizierst du dich besonders, das sind deine <b>Lieblingsaspekte</b>. Dazu kommen vier Traumaspekte, die bei alten Verletzungen oder starken Bedrohungen aktiv werden. In Wahrheit gibt es viel mehr: In der Dissoziation zeigt sich eine riesige „Halle der Aspekte“ mit Hunderten Aspekten. Jeder bringt eine eigene Fähigkeit mit.</p>'
	. '<h4>Wie kommen die Aspekte aufs Rad?</h4><p>Schon als Kind lernst du, welcher Aspekt bei anderen etwas auslöst, was dir Vorteile bringt. Wer mit dem Tollpatschigen / Unsicheren Aspekt Sympathie bekam, nimmt diesen Aspekt mit ins Erwachsenenleben. Das Ego wählt, was den größten Vorteil verspricht.</p>'
	. '<h4>Jeder Aspekt hat zwei Seiten</h4><p>Der Wütende Aspekt gibt dir Energie, kann aber andere abschrecken. Der Spielerische / Leichte Aspekt beflügelt andere, wirkt aber manchmal naiv. Der Ängstliche Aspekt wirkt vorsichtig und klug, trägt aber oft eine versteckte Hoffnung. Es geht nicht darum, Aspekte zu bewerten oder wegzumachen. Es geht darum, sie kennenzulernen und bewusst zu wählen.</p></div></details>'
	. '<details><summary>Der Beobachter</summary><div>'
	. '<p>Der <b>Beobachter</b> ist der Teil in dir, der zusieht, ohne zu bewerten. Er identifiziert sich nicht mit dem, was gerade läuft: nicht mit der Wut, nicht mit der Angst, nicht mit dem Gedanken. Er bemerkt nur: „Aha, jetzt ist der Wütende Aspekt am Steuer.“ Er sieht, wie die Dinge sind, ohne Erwartungen und ohne Vorurteile.</p>'
	. '<p>Der Weg ist einfach: Beobachte deinen Verstand, dann siehst du, wie er arbeitet. Das geht so: Gedanken ohne Bewertung durchlassen, oder sich fragen, was die Sinne gerade liefern und wie der Körper reagiert. Dadurch wird der Mechanismus des Verstandes erkennbar.</p>'
	. '<div class="mxbo-tip"><b>Der erste Schritt:</b> Mach dir bewusst, welchen Aspekt du in welcher Situation anwählst. Das reicht. Zählen hilft dabei, denn was du zählst, bemerkst du.</div></div></details>'
	. '<details><summary>Dein Weg vom Mitspieler zum Beobachter</summary><div>'
	. '<p>Der Weg zum Beobachter hat fünf Stufen. Die ersten drei betreffen genau das, was du hier übst:</p>'
	. '<ol class="mxbo-steps"><li><b>Selbstbeobachtung und Distanz.</b> Du beobachtest dich verstärkt selbst, zum Beispiel im Gespräch: dein Verhalten, deine Stimme, als sähst du dir von außen zu. Das unterbricht den automatischen Fluss der Gedanken.</li>'
	. '<li><b>Selbsthinterfragung.</b> Du fragst dich: Warum reagiere ich so? Wer reagiert da?</li>'
	. '<li><b>Wahrnehmung der Persönlichkeitsaspekte.</b> Du erkennst deine Rollen und auch die der anderen. Menschen als Schauspieler zu sehen, die Rollen spielen, ist ein Zeichen von Fortschritt. Dazu kommt eine stärkere Beobachterposition und mehr Empathie.</li>'
	. '<li><b>Wahrnehmung des wahren Selbst.</b></li><li><b>Integration des wahren Selbst.</b></li></ol>'
	. '<p class="mxbo-q">Die Stufen 4 und 5 sind Zukunftsmusik. Hier in der Kachel geht es um die Stufen 1 bis 3.</p></div></details>'
	. '<details><summary>Wie die Psyche aufgebaut sein kann</summary><div>'
	. '<p>Aus unserer Erfahrung besteht die Psyche aus sechs Teilen:</p>'
	. '<ol class="mxbo-steps"><li><b>Das Alltags-Ich (Ego):</b> zuständig für die Alltagsrealität. Es schätzt Chancen und Risiken ab und blendet andere Realitäten aus, damit du deine Pflichten erledigen kannst.</li>'
	. '<li><b>Andere Egos auf dem Zeitstrahl:</b> Selbste aus anderen Epochen. Aus höherer Sicht existieren alle Leben gleichzeitig.</li>'
	. '<li><b>Persönlichkeitsaspekte:</b> Jedes Ego besteht aus meist zwölf Aspekten. Das Ego wählt nur wenige für sein Selbstbild aus.</li>'
	. '<li><b>Alternative Selbste:</b> Egos aus parallelen Realitäten, die unabhängig leben.</li>'
	. '<li><b>Der Schauspieler (inneres Ich):</b> wählt die Aspekte bewusst aus: Gedanken, Gefühle, Charaktere, Fähigkeiten und Handlungen. Dem entspricht am ehesten der Beobachter, der entscheidet, statt mitzulaufen.</li>'
	. '<li><b>Das Traumselbst:</b> bewegt sich in alternativen Realitäten und hat einen Überblick über alle Egos und Selbste.</li></ol>'
	. '<p>Zusammen bilden sie die „Ganzheit des Selbst“ (auch höheres Selbst, Seele oder Gesamtpersönlichkeit genannt). Die spirituelle Suche besteht darin, diese Ganzheit wieder zu erreichen. Das ist immer eine persönliche Angelegenheit.</p></div></details>'
	. '<details><summary>Hintergrund: Assoziation und Dissoziation</summary><div>'
	. '<p>Im Alltag verknüpft dein Verstand ständig alles, was du wahrnimmst, mit Erinnerungen und Erwartungen. Das nennt man <b>Assoziation</b>. Du siehst nie nur eine Tasse, sondern „meine Tasse, die ich wieder spülen muss“. Bei der <b>spirituellen Dissoziation</b> unterbrichst du dieses Verknüpfen kurz. Du nimmst den Moment wahr, ohne etwas hinzuzudenken, und wirst zum stillen Beobachter. Danach denkst du ganz normal weiter. Der Zustand ist vorübergehend.</p>'
	. '<p>Als Brücke dorthin dient die Selbstbeobachtung: Wenn du dich im Gespräch von außen beobachtest, reißt der Gedankenfluss kurz ab. Auch Momente, in denen du den Faden verlierst oder gerade aufgewacht bist, kannst du nutzen. Versuche, das Gefühl zu verlängern, schließe die Augen und erinnere dich daran, woran du eben gedacht hast. Das Ziel ist, ein paar Minuten ohne Gedanken zu sein. Drei Minuten gelten als ausreichend, um im Jetzt zu sein.</p>'
	. '<h4>Typische Stolpersteine</h4><ul class="mxbo-pt"><li>Gedanken <b>erzwingen</b> abzustellen: Das Ego wehrt sich. Besser zusehen als kämpfen.</li><li>Die Übung <b>analysieren</b>, während du sie machst.</li><li>An einem <b>Wunsch festhalten</b>, der emotional stark besetzt ist.</li><li>Störungen (Telefon, Klopfen, Hunger, Müdigkeit, Zittern): Gelassen übergehen und weitermachen.</li><li>Bei <b>Angst oder Panik</b> nicht weitermachen, sondern in die Gegenwart zurückkehren.</li></ul></div></details>'
	. '';
}

// Liste für Auswahlfelder: steht ein Hauptaspekt darin, folgt direkt seine integrierte Seite (seit 1.970.0). Rückgabe: Wert => Beschriftung
function mxbo_mit_int( $liste ) {
	$o = array(); $im = function_exists( 'mxha_int_js' ) ? mxha_int_js() : array();
	foreach ( (array) $liste as $a ) { $a = (string) $a; if ( isset( $o[ $a ] ) || ( function_exists( 'mxha_ist_int' ) && mxha_ist_int( $a ) && isset( $im[ mxha_int_zu( $a ) ] ) ) ) { continue; } $o[ $a ] = $a; if ( isset( $im[ $a ] ) ) { $o[ $im[ $a ][0] ] = '✦ ' . $im[ $a ][0] . ' (integriert)'; } }
	return $o;
}
function mxbo_select( $id, $liste, $leer ) {
	$o = '<option value="">' . esc_html( $leer ) . '</option>'; foreach ( mxbo_mit_int( $liste ) as $a => $t ) { $o .= '<option value="' . esc_attr( $a ) . '">' . esc_html( $t ) . '</option>'; }
	return '<select id="' . esc_attr( $id ) . '" class="mxbo-sel" aria-label="' . esc_attr( $leer ) . '">' . $o . '</select>';
}
// Auswahlfeld mit vorbelegtem Wert (fuer das Bearbeiten); steht der Wert nicht in der Liste, wird er mit aufgenommen
function mxbo_select_f( $f, $liste, $leer, $wert ) {
	$wert = (string) $wert; $liste = array_values( (array) $liste );
	if ( '' !== $wert && ! in_array( $wert, $liste, true ) ) { array_unshift( $liste, $wert ); }
	$o = '<option value="">' . esc_html( $leer ) . '</option>';
	foreach ( mxbo_mit_int( $liste ) as $a => $t ) { $a = (string) $a; $o .= '<option value="' . esc_attr( $a ) . '"' . ( $a === $wert ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>'; }
	return '<select data-f="' . esc_attr( $f ) . '" class="mxbo-sel" aria-label="' . esc_attr( $leer ) . '">' . $o . '</select>';
}
function mxbo_a_werkzeug() {
	return '<p class="mxbo-lead">Kleine Übungen, mit denen du zum Beobachter wirst. Such dir eine aus und bleib eine Woche dabei.</p>'
	. '<div class="mxbo-card hell"><details open><summary>1. Der 3-Sekunden-Stopp</summary><div><ol class="mxbo-steps"><li>Halte mehrmals am Tag kurz inne, zum Beispiel beim Türöffnen, vor einem Gespräch oder beim Griff zum Handy.</li><li>Frage dich: <b>„Wer ist gerade am Steuer?“</b></li><li>Prüfe: Wie klingt meine Stimme? Wie ist meine Haltung? Welche Stimmung ist da?</li><li>Benenne den Aspekt, wenn du kannst, und trage ihn ein.</li></ol></div></details>'
	. '<details><summary>2. „Ich bemerke, dass …“</summary><div><p>Sag dir innerlich: <b>„Ich bemerke, dass ich wütend werde.“</b> oder <b>„Ich bemerke, dass ich denke …“</b>. Dieser kleine Zusatz schafft Abstand. Du bist nicht die Wut, du siehst sie.</p></div></details>'
	. '<details><summary>3. Sich beim Sprechen zuhören</summary><div><p>Hör dir in einem Gespräch selbst zu und versuch, dich von außen zu sehen. Wie klingt deine Stimme gerade? Wie bewegst du dich? Dadurch gerät der automatische Fluss ins Stocken, und du bist für einen Moment im Beobachter. Das ist die erste Stufe der Selbstbeobachtung.</p></div></details>'
	. '<details><summary>4. Gedanken wie Wolken (5 Minuten)</summary><div><ol class="mxbo-steps"><li>Setz dich ruhig hin und atme ein paar Mal tief durch.</li><li>Beobachte deine Gedanken wie Wolken, die vorbeiziehen.</li><li>Du musst nichts stoppen und nichts bewerten. Sag dir nur: „Ich bemerke, dass ich denke …“.</li><li>Geräusche, Müdigkeit, Hunger oder Unruhe sind normal. Bewerte auch sie nicht und mach einfach weiter.</li></ol><p class="mxbo-q">Wichtig: Nicht erzwingen. Wer die Gedanken mit Gewalt abstellen will, bekommt Widerstand vom Ego. Wer nur zusieht, erlebt meist nach einiger Übung kurze Lücken ohne Gedanken.</p></div></details>'
	. '<details><summary>5. Verlorener Faden nutzen</summary><div><p>Wenn du mitten im Satz den Faden verlierst oder gerade aufgewacht bist und kurz nicht weißt, woran du gedacht hast: Genau dieser Moment ist eine Tür. Halte ihn fest, schließe die Augen und versuche, dich zu erinnern, was dein letzter Gedanke war. Je länger du in dieser kurzen Leere bleibst, desto mehr bist du im Beobachter.</p></div></details>'
	. '<details><summary>6. Einen Menschen beobachten (der leichteste Einstieg)</summary><div><p>Im Außen ist es oft leichter als bei dir selbst. Such dir <b>einen</b> Menschen aus: Partner, Mutter, Bruder, Kollege. Achte einen Tag lang darauf, wie er sich verändert, wenn er mit verschiedenen Menschen spricht oder wenn er wütend, verliebt oder müde ist: die Stimme, das Gesicht, die Haltung. Du erkennst im Außen, was du in dir trägst. Wenn du Menschen wie Schauspieler siehst, die Rollen spielen, bist du auf dem richtigen Weg.</p></div></details>'
	. '<details><summary>7. Die Wechselstellen finden</summary><div><p>Aspekte wechseln oft an Schwellen: wenn du zur Arbeit kommst, nach Hause kommst, das Telefon klingelt oder jemand den Raum betritt. Wähle zwei Schwellen aus und achte nur auf diese. Zähle dort deine Wechsel. In der Auswertung siehst du, wo du am häufigsten wechselst.</p></div></details>'
	. '<details><summary>8. Den Aspekt bewusst wählen</summary><div><ol class="mxbo-steps"><li>Überlege vor einer Situation (Gespräch, Amt, Streit), welcher Aspekt dir dort am meisten helfen würde.</li><li>Atme einmal aus und stell dir vor, du trittst in diese Rolle wie in ein Kostüm.</li><li>Beobachte, was sich ändert, und ob die Situation anders verläuft.</li></ol><p class="mxbo-q">Das ist die Rolle des „Schauspielers“: nicht mitgerissen werden, sondern wählen.</p></div></details>'
	. '<details><summary>9. Die zwei Seiten eines Aspekts</summary><div><p>Such dir einen Aspekt aus, der dich öfter steuert. Schreib auf: Was bringt er mir (Vorteil)? Was kostet er mich (Nachteil)? Woher kenne ich ihn? Bei wem hat er früher funktioniert? Du bewertest ihn nicht. Du lernst ihn kennen.</p></div></details>'
	. '<details><summary>10. Der Abend-Rückblick (3 Minuten)</summary><div><ol class="mxbo-steps"><li>Welche drei Aspekte waren heute am häufigsten am Steuer?</li><li>Was haben sie dir gebracht und was gekostet?</li><li>Welchen Aspekt möchtest du morgen bewusst anwählen?</li></ol><p>Schau danach in die Auswertung. So wird aus dem Gefühl ein Bild.</p></div></details></div>';
}

// ---- Reiter 2: Reality Switch --------------------------------------------
function mxbo_s_eintragen( $uid ) {
	$arten = mxbo_arten();
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$stp = function ( $nr, $titel, $opt, $inner, $cls = '', $attr = '' ) { return '<div class="mxbo-stp' . ( '' !== $cls ? ' ' . $cls : '' ) . '"' . $attr . '><div class="stph"><span class="n">' . $nr . '</span><b>' . $titel . '</b>' . ( '' !== $opt ? '<em>' . $opt . '</em>' : '' ) . '</div>' . $inner . '</div>'; };
	$css = '<style>.mxbo-at{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 8px}.mxbo-at button{display:block;width:100%;text-align:left;border:2px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:14px;padding:9px 11px;cursor:pointer;box-shadow:none;line-height:1.25;min-height:60px}.mxbo-at button b{display:block;font-size:15px}.mxbo-at button small{display:block;font-weight:400;font-size:12.5px;opacity:.8;margin-top:2px}.mxbo-at button.on{background:#2f6fe4;border-color:#2f6fe4;color:#fff}'
		. '.mxbo-ek{margin:0 0 6px;font-size:13.5px;line-height:1.4;color:#33305a}.mxbo-ek[hidden]{display:none}.mxbo-ek b{color:#14112b}.mxbo-ek ul{margin:2px 0 4px;padding:0;list-style:none}.mxbo-ek li{margin:3px 0}'
		. '.mxbo-sel{display:block;width:100%;max-width:none;margin:0 0 6px;padding:11px 12px;border-radius:12px;border:2px solid #cfc3f5;background:#fff;color:#14112b;font:inherit;font-size:16px;min-height:46px}'
		. '.mxbo-opt{margin:6px 0 4px}.mxbo-wann{margin:0 0 4px}.mxbo-wann summary{cursor:pointer;font-weight:700;padding:6px 0;list-style:none}.mxbo-wann summary::-webkit-details-marker{display:none}.mxbo-wann summary em{font-weight:400;font-style:normal;color:#5a567a;margin-left:4px}.mxbo-wr{display:flex;gap:8px;margin:0 0 6px}.mxbo-wr input{flex:1;min-width:0}'
		. '.mxbo-share{display:flex;gap:8px;align-items:center;margin:2px 0 6px;font-weight:600;cursor:pointer}.mxbo-share input{width:auto;margin:0}.mxbo-stp[hidden]{display:none}#mxbo-sform .mxbo-go{margin-top:2px}.mxbo-sec.mxbo-slim .sh{display:none}.mxbo-sec.mxbo-slim{margin:0 0 10px}.mxbo-sec.mxbo-slim .sb{padding:8px}.mxbo-sec.mxbo-slim .mxbo-z{margin:0}#mxbo-sform .mxbo-stp{background:none;border:0;border-radius:0;padding:0;margin:0 0 10px}#mxbo-sform .mxbo-stp .stph{margin:0 0 8px}#mxbo-sform .mxbo-stp .stph .n{min-width:24px;height:24px;font-size:13px}#mxbo-sform .mxbo-stp .stph b{font-size:15px}#mxbo-sform .mxbo-at{gap:6px}#mxbo-sform .mxbo-at button{padding:7px 9px;min-height:50px}#mxbo-sform .mxbo-at button b{font-size:14px}#mxbo-sform .mxbo-at button small{font-size:11.5px}.mxbo-sec.s-neu .sb{padding:12px 12px 2px}</style>';
	// 1. Was war es?
	$kurz = array( 's' => 'Etwas läuft kurz nicht glatt', 't' => 'Im Alltag luzid werden' ); $kn = '';
	foreach ( array( 's', 't' ) as $k ) { $kn .= '<button type="button" data-k="' . $k . '"' . ( 's' === $k ? ' class="on"' : '' ) . '><b>' . $arten[ $k ][0] . ' ' . esc_html( $arten[ $k ][1] ) . '</b><small>' . esc_html( $kurz[ $k ] ) . '</small></button>'; }
	$erkl = '<div class="mxbo-ek" data-for="s"><ul><li>🎞 <b>Winzige Veränderung:</b> ein Detail ist kurz anders oder fehlt, wie ein Schnitt im Film.</li><li>⚡ <b>Passt nicht ins Bild:</b> ein Glitch, Déjà-vu oder unmöglicher Zufall.</li><li>🔀 <b>Anders als vorher:</b> ein Ort, ein Ding oder eine Erinnerung hat sich verändert.</li></ul></div>'
		. '<div class="mxbo-ek" data-for="t" hidden><b>✨ Hier geht es darum, im Alltag luzid zu werden.</b> Ein Traumzeichen ist etwas so Ungewöhnliches oder Seltsames, dass es auffallen müsste, und das du nicht wegerklärst, sondern dich darüber wunderst: Ist das real? Das ist etwas anderes als ein Reality Switch, bei dem die Realität kurz nicht glatt läuft.</div>'
		. '<a href="#" class="mxbo-wl" id="mxbo-wl">ℹ️ Ausführlich im Reiter Wissen &rsaquo;</a>';
	$f = $stp( '1', 'Was war es?', '', '<div class="mxbo-at">' . $kn . '</div>' . $erkl );
	// 2. Worum ging es? (nur Reality Switch)
	$ch = '<select id="mxbo-chips-s" class="mxbo-sel" aria-label="Worum ging es?"><option value="">Bitte wählen …</option>'; foreach ( mxbo_sprung_arten() as $a ) { $ch .= '<option value="' . esc_attr( $a ) . '">' . esc_html( $a ) . '</option>'; }
	$f .= $stp( '2', 'Worum ging es?', 'freiwillig', $ch . '</select>', 's2', ' data-for="s"' );
	// 3. Was genau war los? (mit Wann und Teilen)
	$f .= $stp( '3', 'Was genau war los?', 'freiwillig', '<textarea id="mxbo-notiz" maxlength="1000" rows="3" placeholder="Ort, Uhrzeit, was war vorher anders?" aria-label="Notiz"></textarea>' . ( function_exists( 'mxer_eintrag_felder' ) ? mxer_eintrag_felder( $uid ) : '' ), 's3' );
	$f .= '<button type="button" class="mxbo-go" id="mxbo-art-go" data-k="s">Speichern</button>';
	$js = '<script>(function(){var W=document.getElementById("mxbo-sform");if(!W||W.getAttribute("data-i"))return;W.setAttribute("data-i","1");var go=document.getElementById("mxbo-art-go"),hid=document.getElementById("mxbo-chips-s");'
		. 'function rs(v){if(hid)hid.value=v}'
		. 'function art(k){W.querySelectorAll(".mxbo-at button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-k")===k)});go.setAttribute("data-k",k);W.querySelectorAll("[data-for]").forEach(function(x){x.hidden=x.getAttribute("data-for")!==k});var n=W.querySelector(".mxbo-stp.s3 .n");if(n)n.textContent=k==="s"?"3":"2";if(k!=="s")rs("")}'
		. 'W.addEventListener("click",function(e){var t=e.target.closest?e.target.closest("button"):null;if(!t)return;if(t.closest(".mxbo-at")){art(t.getAttribute("data-k"));return}});'
		. 'var wl=document.getElementById("mxbo-wl");if(wl)wl.addEventListener("click",function(e){e.preventDefault();var wb=document.querySelector(".mxbo-nav button[data-t=wissen]");if(wb)wb.click();var wd=document.getElementById("mxbo-wk-s");if(wd&&wd.tagName=="DETAILS")wd.open=true;else if(wd&&!wd.classList.contains("on")){var kb=document.querySelector("button[data-for=mxbo-wk-s]");if(kb)kb.click()}window.scrollTo({top:0,behavior:"smooth"})});'
		. 'var d=document.getElementById("mxbo-wann-d"),z=document.getElementById("mxbo-wann-z"),wt=document.getElementById("mxbo-wann-t");function wz(){if(!wt)return;wt.textContent=d&&d.value?d.value.split("-").reverse().join(".")+(z&&z.value?" · "+z.value:""):"jetzt"}if(d)d.addEventListener("input",wz);if(z)z.addEventListener("input",wz);'
		. 'window.mxRsClr=function(){art("s");rs("");setTimeout(wz,0)}})();</script>';
	$h = ( function_exists( 'mxer_css_js' ) ? mxer_css_js() : '' ) . $css
		. $sec( 's-heute mxbo-slim', '🔀 Insgesamt', '<div id="mxbo-heute-s">' . mxbo_heute_html( $uid, 's' ) . '</div>' )
		. $sec( 's-neu', '✍️ Neuer Eintrag', '<div id="mxbo-sform">' . $f . '</div>' ) . $js;
	return $h . ( function_exists( 'mxer_historie_html' ) ? mxer_historie_html( $uid, 's' ) : '' ) . ( function_exists( 'mxem_karte' ) ? mxem_karte( 'realitaet' ) : '' );
}

function mxbo_s_wissen() {
	return '<details><summary>✨ Luzidität im Alltag</summary><div>'
	. '<h4>Was gemeint ist</h4><p>Luzid werden bedeutet, aufzuwachen: zu erkennen, dass das, was ich gerade erlebe, eine Traumwirklichkeit ist. Hier geht es dabei um dein Alltagsbewusstsein. Der Alltag ist die Realität des Selbst, an das du gerade angeschlossen bist, genauso wie ein erinnerter Traum die Realität eines anderen Selbst ist. Luzid im Alltag zu werden heißt, das zu durchschauen.</p>'
	. '<h4>Das Ziel</h4><p>Wer im Alltag luzid wird, wechselt mehr oder weniger nah in sein wahres Selbst. Dieses Selbst ist frei von Ego, von Rollen und von den Geschichten, mit denen wir uns sonst identifizieren. Je klarer du erkennst, dass du das Alltags-Ich gerade nur erlebst, desto weniger hält es dich fest.</p>'
	. '<h4>Warum wir es nicht bemerken</h4><p>Der Verstand rechtfertigt und filtert alles weg, was nicht ins Bild passt, und sucht sofort eine Erklärung. So wirkt der Alltag lückenlos und selbstverständlich, und wir stellen keine Fragen. Genau diese Gewohnheit hält uns im Alltagsbewusstsein gefangen.</p>'
	. '<h4>Traumzeichen im Alltag</h4><p>Traumzeichen sind Dinge, die so ungewöhnlich, seltsam und selten sind, dass sie auffallen müssten. Zum Beispiel eine Frau, die einfach so Grashalme fotografiert. Meistens gleiten wir darüber hinweg. Im Beobachter trägst du sie als „Traumzeichen im Alltag“ ein, und die Reality Switches gehören ebenfalls dazu.</p>'
	. '<h4>Die beste Methode: sich wundern</h4><p>Wenn dir etwas Ungewöhnliches auffällt, erklärst du es nicht weg, sondern wunderst dich und fragst dich ehrlich: Ist das real? Bin ich gerade in einem Traum? Dieses Innehalten trainiert den Verstand, auch im Alltag Traumzeichen wahrzunehmen. Je öfter du es tust, desto leichter wird es, die Wirklichkeit als Traum zu erkennen und tiefer in dein wahres Selbst zu wechseln.</p>'
	. '<h4>So übst du</h4><ol><li>Achte darauf, wo dein Verstand sofort eine Erklärung liefert.</li><li>Halte inne, wundere dich und frage: Ist das real?</li><li>Trag es im Beobachter ein: Datum, Ort, was genau war.</li><li>Schau am Ende der Woche auf deine Einträge und erkenne die Muster.</li></ol></div></details>'
	. '<details><summary>Wenn die Realität nicht glatt läuft</summary><div>'
	. '<p>Wer beginnt, sich zu beobachten, bemerkt irgendwann Momente, in denen etwas nicht ganz glatt läuft. Solche Erlebnisse laufen unter Begriffen wie „Fehler in der Matrix“, „Matrix-Glitches“, Zeitverzerrungen und Realitätswechsel. Wir fassen alles unter dem Namen Reality Switch zusammen. Das ist eine Ordnung aus Erfahrung, kein Anspruch auf absolute Wahrheit. Zusätzlich gibt es die Traumzeichen, die du hier ebenfalls festhalten kannst.</p></div></details>'
	. '<details><summary>🔀 Reality Switch</summary><div><p>Ein Reality Switch ist alles, wobei die Realität kurz <b>nicht glatt läuft</b>: Etwas ist anders als eben, passt nicht ins Bild oder fehlt. Du musst nicht entscheiden, welche Art es ist. Trag es einfach ein und wähle bei „Worum ging es?“, was am besten passt.</p>'
	. '<p><b>Winzige Veränderung (Mikro-Filmriss)</b>: Es fühlt sich an wie ein kleiner Schnitt im Film. Für einen Wimpernschlag fehlt etwas, springt etwas oder ist ein Detail anders. Meist merkt man es kaum, weil die neue Version sofort selbstverständlich wirkt.</p><ul class="mxbo-pt"><li>ein Gegenstand liegt <b>ein Stück weiter</b> oder an einem anderen Platz als eben</li><li>ein Detail wirkt <b>kurz anders</b> (Farbe, Form, Beschriftung, Zahl) und ist gleich wieder normal</li><li>ein <b>Mini-Aussetzer</b>: eine Zeitlücke von Sekunden, ein „Moment, was war gerade?“</li><li>ein Gespräch oder Geschehen springt, als wäre ein Stück herausgeschnitten</li></ul>'
	. '<p><b>Etwas passt nicht ins Bild (Glitch)</b>: Es wirkt wie ein Fehler in der Matrix, aber nichts ist danach anders.</p><ul class="mxbo-pt"><li>ein starkes <b>Déjà-vu</b></li><li>ein <b>unmöglicher Zufall</b> (Koinzidenz)</li><li>mehrere Menschen in derselben Kleidung, zum Beispiel im Bus oder Restaurant</li><li>Menschen, die sich auf einmal sonderbar verhalten</li><li>plötzlich reden alle um dich herum über dasselbe Thema</li><li><b>Freezing</b>: Menschen oder Tiere wirken mitten in der Bewegung eingefroren</li></ul>'
	. '<p><b>Etwas ist anders als vorher (Realitätsverschiebung)</b>: ein Gegenstand, ein Ort, eine Aussage, an die du dich anders erinnerst. Es kann ein Wechsel der Zeitlinie sein. Ein Beispiel aus den Leserberichten: Ein verlorener Ohrring taucht einen Monat später in einem selten genutzten Schmuckkästchen wieder auf. Oder: Eine verlorene Karte liegt plötzlich im Portemonnaie, genau als die Ersatzkarte ankommt. Aus den Berichten zum Mandela-Effekt: das Monopoly-Männchen mit Monokel, das Zitat „Luke, ich bin dein Vater“, Lincoln mit Zylinder oder die Lage der Organe im Körper. Viele erinnern sich anders, als es heute ist.</p>'
	. '<p>Bei kollektiven Wechseln fällt es kaum auf. Darum gilt: <b>sofort aufschreiben</b>, mit Datum, und wenn möglich mit Beleg (Foto, Nachricht). Der Autopilot ist in solchen Momenten kurz aus. Halte inne und notiere, was du bemerkt hast, bevor die Erinnerung verblasst.</p></div></details>'
	. '<details><summary>Was dazu bekannt ist</summary><div>'
	. '<h4>Fehler und Anomalien</h4><p>Bei den „Fehlern in der Matrix“ gibt es fünf Gruppen: kollektive Erinnerungsfehler (Mandela-Effekt), Déjà-vu, Zeitverzerrungen und „verlorene“ Zeit, unmögliche Koinzidenzen und physikalische Unstimmigkeiten. Eine Welt, die rein von klassischen Naturwissenschaften getragen wird, dürfte solche Fehler gar nicht aufweisen.</p>'
	. '<h4>Zeugenberichte</h4><p>Aus Zeugenberichten: zum Beispiel von einem Spielzeug, das am Strand verloren ging und mit noch anklebendem Sand vor der Haustür lag, einer Katze, die kurz nach dem Hinauslassen wieder im Zimmer sitzt, oder einem fremden Jungen, der einen mit Namen begrüßt. Das sind Realitätsverschiebungen. Bei Zeitlinienwechseln ändern sich oft nur Kleinigkeiten, etwa Details aus Filmen, Logos oder Zitate. Meist merkt man es nicht, weil die Umgebung die Veränderung mitmacht. Eine rationale Erklärung gebe es nicht.</p>'
	. '<h4>Freezing</h4><p>Beschrieben werden Menschen und Tiere, die plötzlich bewegungslos wirken, etwa ein Vogel, der in der Luft zu stehen scheint. Genannt werden zehn mögliche Erklärungen, vom Hänger in der Matrix über Zeitlöcher bis zur optischen Täuschung, Die Frage bleibt offen.</p>'
	. '<h4>Realitätswechsel durch Dissoziation</h4><p>Ein Beispiel aus der Beratung: Ein Mann will mit spiritueller Dissoziation in eine andere Realität wechseln, in der seine verstorbene Frau lebt. Dazu die Warnung: Zu lange Dissoziation kann in einen Bereich führen, der psychische Probleme und starke Realitätsverschiebungen auslöst und Menschen desorientiert. Dosiert angewendet kann die Technik aber helfen. Verlass dich nie auf eine einzige Quelle.</p></div></details>'
	. '<details><summary>Die Simulationsidee</summary><div>'
	. '<p><b>Simulationsthese:</b> Der Philosoph Nick Bostrom argumentierte 2003, dass wir wahrscheinlich in einer Simulation leben könnten. Fehler wie Mandela-Effekt oder Freezing wären dann Hinweise auf Programmfehler oder Eingriffe.</p>'
	. '<p>Du musst dich nicht entscheiden. Der Beobachter sammelt, ohne sich festzulegen. Nach einigen Wochen siehst du in deinen eigenen Daten, was häufig vorkommt und wann.</p></div></details>'
	. '';
}

function mxbo_s_werkzeug() {
	return '<p class="mxbo-lead">Handwerkszeug für deine Reality Switches. Der Kern: notieren, prüfen, Muster suchen, nüchtern bleiben.</p>'
	. '<div class="mxbo-card hell"><details open><summary>1. Sofort richtig notieren</summary><div><ol class="mxbo-steps"><li>Trag es ein, solange du dich genau erinnerst.</li><li>Was genau? Ort, Uhrzeit, wer war dabei?</li><li>Was war vorher anders, oder woran erinnerst du dich anders?</li><li>Wenn möglich: Foto, Nachricht oder eine Person fragen, ob sie es auch so kennt.</li><li>Noch nicht deuten. Lies deine Einträge nach einer Woche noch einmal.</li></ol></div></details>'
	. '<details><summary>2. Der Realitäts-Check</summary><div><ol class="mxbo-steps"><li>Halte inne und atme aus.</li><li>Prüfe, was du prüfen kannst: Datum, Uhrzeit, Ort, deine Taschen, dein Handy.</li><li>Frage dich: Gab es eine einfache Erklärung (Müdigkeit, Ablenkung, ein Gedächtnisfehler, jemand hat etwas verlegt)?</li><li>Wenn nicht, notiere es trotzdem. Die Einordnung kommt später.</li></ol></div></details>'
	. '<details><summary>3. Mikro-Filmrisse einfangen</summary><div><ol class="mxbo-steps"><li>Wenn dir eine Kleinigkeit komisch vorkommt (ein Gegenstand, ein Detail, ein Aussetzer), bleib stehen.</li><li>Schau noch einmal hin und frag dich: Was genau war eben anders?</li><li>Trag es sofort ein: einen Gegenstand oder ein Detail als Realitätsbruch (Stichwort wie „Tasse stand links, jetzt rechts“), einen Aussetzer als Bewusstseinsbruch.</li><li>Gewöhne dir an, bei Lieblingsdingen (Schlüssel, Handy, Tasse) kurz zu merken, wo sie liegen. So fällt dir eine winzige Veränderung eher auf.</li></ol></div></details><details><summary>4. Das Beleg-Tagebuch</summary><div><p>Mach bei Auffälligem ein Foto (mit Datum) vom Ort, vom Gegenstand oder vom Bildschirm. Bei Erinnerungen, die plötzlich nicht mehr stimmen: Frag zwei andere Menschen, wie sie es in Erinnerung haben, und schreib die Antworten auf. So trennst du eigene Gedächtnisfehler von Dingen, die auch andere so erleben.</p></div></details>'
	. '<details><summary>5. Muster suchen (1 Mal pro Woche)</summary><div><ol class="mxbo-steps"><li>Schau im Überblick in „Muster &amp; Zahlen“. Wann treten Brüche gehäuft auf?</li><li>Gibt es Gemeinsamkeiten: Tageszeit, Ort, Schlafmangel, Stimmung, Meditation vorher?</li><li>Was haben die Tage davor gemeinsam?</li></ol><p class="mxbo-q">Häufen sich Brüche nach wenig Schlaf oder hohem Stress, ist das eine wichtige Erkenntnis für dich.</p></div></details>'
	. '<details><summary>6. Beobachter statt Bewerter</summary><div><p>Sag dir bei einem Bruch: „Ich bemerke, dass etwas nicht passt.“ Nicht: „Die Matrix hat einen Fehler!“ und auch nicht: „Ich spinne.“ Beides ist eine Bewertung. Der Beobachter hält fest, was ist, und lässt die Deutung offen.</p></div></details>'
	. '<details><summary>7. Wenn der Faden reißt (Aussetzer)</summary><div><p>Wenn du kurz orientierungslos bist oder einen Moment verpasst hast: Bleib ruhig, atme aus, spür deine Füße am Boden. Frag dich: Wo bin ich? Was habe ich zuletzt getan? Meist kommt die Orientierung nach Sekunden zurück. Schließe kurz die Augen und versuche dich zu erinnern, was dein letzter Gedanke war. Trag es danach als Bewusstseinsbruch ein.</p></div></details><details><summary>8. Dosieren statt überdrehen</summary><div><p>Zu lange Dissoziation kann zu starker Desorientierung und Realitätsverschiebungen führen. Wenn du merkst, dass Brüche häufiger werden, je mehr du übst: Mach Pausen, übe kürzer (drei Minuten reichen), geh viel an die frische Luft, iss regelmäßig, schlaf genug. Wer Angst bekommt, stoppt.</p></div></details>'
	. '<details><summary>9. Mit anderen vergleichen</summary><div><p>Frag im BaseCamp oder im Freundeskreis, ob andere Ähnliches kennen. Vergleiche Berichte, ohne zu überhöhen. Wenn zwei Menschen unabhängig dasselbe erinnern, ist das eine Beobachtung wert. Wenn nur du es erinnerst, ist es ebenfalls eine, aber eine andere.</p></div></details>'
	. '<details><summary>10. Wenn es unangenehm wird (Erdung)</summary><div><ol class="mxbo-steps"><li>Öffne die Augen und spüre deine Füße am Boden.</li><li>Benenne fünf Dinge, die du siehst.</li><li>Trink ein Glas Wasser und atme langsam aus.</li><li>Bleib in der Gegenwart. Der Zustand geht vorüber.</li></ol></div></details></div>';
}

// ---------------------------------------------------------------------------
// Selbstbeobachtung "Jetzt", Erfahrung teilen (Austausch) und eigene Notizen
// ---------------------------------------------------------------------------
function mxbo_jetzt_html( $uid ) {
	$j = get_user_meta( $uid, 'mxbo_j', true ); $w = is_array( $j ) ? (string) ( $j['w'] ?? '' ) : '';
	// gilt nur fuer heute: am naechsten Tag waehlt man den Start-Aspekt neu
	if ( '' !== $w && wp_date( 'Y-m-d', (int) ( $j['ts'] ?? 0 ) ) !== current_time( 'Y-m-d' ) ) { $w = ''; }
	$form = '<p class="mxbo-q" style="margin:8px 0 4px"><b>In welchem Aspekt bin ich gerade?</b></p>' . mxbo_select( 'mxbo-j-start', mxbo_aspekte(), 'Aspekt auswählen …' ) . '<input type="hidden" id="mxbo-j-start-e" maxlength="200" placeholder="Oder selbst eintragen: anderer Aspekt" aria-label="Oder selbst eintragen: anderer Aspekt">';
	if ( '' === $w ) {
		return $form . '<button type="button" class="mxbo-go" data-act="start">🔎 Start-Aspekt festlegen</button>';
	}
	return '<div id="mxbo-j-set"><p class="mxbo-q" style="margin:8px 0">✅ Dein Start-Aspekt heute: <b>' . esc_html( $w ) . '</b> <small>(gesetzt um ' . esc_html( wp_date( 'H:i', (int) $j['ts'] ) ) . ' Uhr)</small></p>'
		. '<button type="button" class="mxbo-go" style="background:#efe9ff;color:#4b2fd0" data-act="jedit">✏️ Bearbeiten</button></div>'
		. '<div id="mxbo-j-form" style="display:none">' . $form . '<button type="button" class="mxbo-go" data-act="start">Speichern</button><button type="button" class="mxbo-go" style="background:#efe9ff;color:#4b2fd0" data-act="jcancel">Abbrechen</button></div>';
}
function mxbo_notizen( $uid ) { $n = get_user_meta( $uid, 'mxbo_n', true ); return is_array( $n ) ? $n : array(); }
function mxbo_notizen_html( $uid, $g ) {
	$n = array_reverse( array_filter( mxbo_notizen( $uid ), function ( $x ) use ( $g ) { return ( $x['g'] ?? '' ) === $g; } ) ); $it = array();
	foreach ( $n as $x ) {
		$it[] = array( 'tag' => wp_date( 'Y-m-d', (int) $x['ts'] ), 'html' => '<div class="mxbo-not"><small><b>' . esc_html( wp_date( 'D, j. F, H:i', (int) $x['ts'] ) ) . '</b></small> <button type="button" class="nx" data-nid="' . esc_attr( $x['id'] ) . '" aria-label="Löschen">✕</button><div>' . nl2br( esc_html( $x['t'] ) ) . '</div></div>' );
	}
	if ( ! $it ) { return '<p class="mxbo-q">Noch keine eigene Beobachtung gespeichert.</p>'; }
	return function_exists( 'mxco_gruppiert' ) ? mxco_gruppiert( $it ) : implode( '', array_column( $it, 'html' ) );
}
function mxbo_felder_html( $uid, $g ) {
	$ax = function_exists( 'mxax_themen' );
	$ph = 'a' === $g ? 'Was ist dir bei anderen Aspekten aufgefallen (bei dir oder bei anderen Menschen)?' : 'Was hast du erlebt? Wo hat sich etwas verändert oder gesprungen?';
	$l = '<div class="mxbo-card">' . ( $ax ? '<h3>💬 Erfahrung teilen</h3><small>Wird im Austausch veröffentlicht, in der Kategorie „' . ( 'a' === $g ? 'Aspekte' : 'Realität' ) . '“. Alle im BaseCamp können es lesen.</small>'
		. '<textarea id="mxbo-teil-' . $g . '" maxlength="2000" rows="5" placeholder="' . esc_attr( $ph ) . '"></textarea><button type="button" class="mxbo-go" data-act="teilen" data-g="' . $g . '">Im Austausch veröffentlichen</button><p class="mxbo-msg" id="mxbo-tm-' . $g . '"></p>'
		: '<h3>💬 Erfahrung teilen</h3><small>Der Austausch ist gerade nicht aktiv.</small>' ) . '</div>';
	$r = '<div class="mxbo-card"><h3>📝 Eigene Beobachtungen</h3><small>Nur für dich. Wird nirgends geteilt.</small><textarea id="mxbo-priv-' . $g . '" maxlength="1000" rows="5" placeholder="Deine Notiz …"></textarea>'
		. '<button type="button" class="mxbo-go" data-act="privat" data-g="' . $g . '">Für mich speichern</button><div id="mxbo-nl-' . $g . '">' . mxbo_notizen_html( $uid, $g ) . '</div></div>';
	return '<div class="mxbo-duo">' . $l . $r . '</div>';
}
add_action( 'wp_ajax_mxbo_jetzt', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$w = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 200 );
	if ( function_exists( 'mxsa_setzen' ) ) { if ( '' === $w ) { mxsa_loeschen( $uid ); } else { mxsa_setzen( $uid, $w ); } } // seit 1.1009.0 über die eine Stelle: Löschen nimmt ihn auch aus Verlauf und Challenge
	elseif ( '' === $w ) { delete_user_meta( $uid, 'mxbo_j' ); } else { update_user_meta( $uid, 'mxbo_j', array( 'w' => $w, 'ts' => time() ) ); $sj = array_values( array_filter( mxbo_starts( $uid ), function ( $x ) { return mxbo_tag( (int) ( $x['ts'] ?? 0 ) ) !== mxbo_tag( time() ); } ) ); $sj[] = array( 'w' => $w, 'ts' => time() ); update_user_meta( $uid, 'mxbo_js', array_slice( $sj, -400 ) ); }
	wp_send_json_success( array( 'html' => mxbo_jetzt_html( $uid ), 'hk' => mxbo_hk_html( $uid ), 'vl' => mxbo_verlauf_a( $uid ) ) );
} );
add_action( 'wp_ajax_mxbo_nadd', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$g = 's' === ( $_POST['g'] ?? '' ) ? 's' : 'a'; $t = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 1000 );
	if ( '' === $t ) { wp_send_json_error( 'Bitte schreibe zuerst etwas.' ); }
	$n = mxbo_notizen( $uid ); $n[] = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 'g' => $g, 't' => $t );
	if ( count( $n ) > 200 ) { $n = array_slice( $n, -200 ); } update_user_meta( $uid, 'mxbo_n', array_values( $n ) );
	wp_send_json_success( array( 'html' => mxbo_notizen_html( $uid, $g ), 'vl' => mxbo_verlauf_a( $uid ) ) );
} );
add_action( 'wp_ajax_mxbo_ndel', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $g = 'a'; $n = array();
	foreach ( mxbo_notizen( $uid ) as $x ) { if ( ( $x['id'] ?? '' ) === $id ) { $g = $x['g'] ?? 'a'; } else { $n[] = $x; } }
	update_user_meta( $uid, 'mxbo_n', $n ); wp_send_json_success( array( 'html' => mxbo_notizen_html( $uid, $g ), 'g' => $g, 'vl' => mxbo_verlauf_a( $uid ) ) );
} );
add_action( 'wp_ajax_mxbo_teilen', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	if ( ! function_exists( 'mxax_t' ) ) { wp_send_json_error( 'Der Austausch ist gerade nicht aktiv.' ); }
	global $wpdb; $g = 's' === ( $_POST['g'] ?? '' ) ? 's' : 'a'; $t = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 2000 );
	if ( '' === $t ) { wp_send_json_error( 'Bitte schreibe zuerst etwas.' ); }
	if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 20 ) ) { wp_send_json_error( 'Das waren gerade sehr viele Beiträge. Bitte versuche es später noch einmal.' ); }
	$wpdb->insert( mxax_t( 'post' ), array( 'user_id' => $uid, 'thema' => 'a' === $g ? 'aspekt' : 'erlebt', 'text' => $t, 'datum' => current_time( 'mysql' ) ) );
	wp_send_json_success( array( 'url' => mxax_url( array( 'thema' => 'a' === $g ? 'aspekt' : 'erlebt' ) ) . '#mxax' ) );
} );

// ---------------------------------------------------------------------------
// Glaubenssätze sammeln und Aspekten zuordnen; Versöhnung und Führung (nur für dich)
// ---------------------------------------------------------------------------
// So viele Glaubenssätze werden je Person aufgehoben (Deep Dive 3 arbeitet sehr viele heraus)
function mxbo_gs_max() { return 3000; }
function mxbo_liste( $key ) { $n = get_user_meta( get_current_user_id(), $key, true ); return is_array( $n ) ? $n : array(); }
function mxbo_kurz( $t, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $t, 0, $n ) : substr( (string) $t, 0, $n ); }
function mxbo_glaub_quellen() { return array( 'Eltern oder Familie', 'Schule oder Lehrer', 'Gesellschaft oder Medien', 'Eigene Erfahrung', 'Beziehung oder Partner', 'Religion oder Glaube', 'Weiß ich nicht' ); }
function mxbo_glaub_themen() { return array( 'Geld', 'Beziehung und Liebe', 'Arbeit und Erfolg', 'Körper und Gesundheit', 'Sicherheit', 'Eigener Wert', 'Familie', 'Freiheit', 'Konflikt und Streit', 'Vertrauen' ); }
// Zeigt, bei welchen Triggern (aus dem Durchlauf) sich ein Glaubenssatz zeigt
function mxbo_glaub_tl( $x ) {
	$tl = array_values( array_filter( (array) ( $x['tl'] ?? array() ), 'is_array' ) ); if ( ! $tl ) { return ''; }
	$z = array(); foreach ( array_slice( array_reverse( $tl ), 0, 3 ) as $y ) { $ts = strtotime( (string) ( $y['d'] ?? '' ) . ' 12:00' ); $z[] = mxbo_kurz( (string) ( $y['tx'] ?? '' ), 40 ) . ( $ts ? ' (' . wp_date( 'j.n.', $ts ) . ')' : '' ); }
	return '<small>🧭 Zeigt sich bei: ' . esc_html( implode( ' · ', $z ) ) . ( count( $tl ) > 3 ? ' · +' . ( count( $tl ) - 3 ) . ' weitere' : '' ) . '</small><br>';
}
function mxbo_glaub_eintrag( $x, $zeige, $grp = '' ) {
	$t = (string) ( $x['th'] ?? '' ); $w = (string) ( $x['w'] ?? '' );
	$ob = '' !== $w ? mxbo_ober( $w, (array) get_user_meta( (int) get_current_user_id(), 'mxoa_map', true ) ) : ''; $obz = ( '' !== $ob && $ob !== $w && 'th' === $zeige ) ? '<small>→ Hauptaspekt: <b>' . esc_html( $ob ) . '</b></small><br>' : '';
	static $gt = null; if ( null === $gt ) { $gt = array(); foreach ( mxbo_liste( 'mxbo_gs' ) as $y ) { if ( is_array( $y ) && ! empty( $y['id'] ) ) { $gt[ (string) $y['id'] ] = (string) ( $y['t'] ?? '' ); } } }
	$og = (string) ( $x['ob'] ?? '' ); if ( '' !== $og && ! empty( $gt[ $og ] ) ) { $obz .= '<small>↳ gehört zu: <b>„' . esc_html( mxbo_kurz( $gt[ $og ], 90 ) ) . '“</b></small><br>'; }
	$kopf = $obz . ( 'th' === $zeige ? ( '' !== $w ? '<b>' . esc_html( $w ) . ':</b> ' : '' ) : ( ( '' !== $grp && '' !== $w && $w !== $grp ? '<small>Unteraspekt: <b>' . esc_html( $w ) . '</b></small><br>' : '' ) . ( '' !== $t ? '<small>Thema: ' . esc_html( $t ) . '</small><br>' : '' ) ) );
	$zu = '';
	if ( '' === $t ) {
		$ls = array_values( array_unique( array_merge( mxbo_glaub_themen(), array_filter( array_map( function ( $y ) { return (string) ( $y['th'] ?? '' ); }, mxbo_liste( 'mxbo_gs' ) ) ) ) ) );
		$o = '<option value="">Thema zuordnen …</option>'; foreach ( $ls as $a ) { $o .= '<option value="' . esc_attr( $a ) . '">' . esc_html( $a ) . '</option>'; }
		$zu = '<select class="mxbo-sel mxbo-gth" data-gid="' . esc_attr( $x['id'] ) . '" aria-label="Thema zuordnen">' . $o . '</select>';
	}
	return '<div class="mxbo-not"><button type="button" class="nx" data-gid="' . esc_attr( $x['id'] ) . '" aria-label="Löschen">✕</button>' . $kopf . '<div><b>„' . esc_html( $x['t'] ) . '“</b></div>'
		. ( '' !== ( $x['q'] ?? '' ) ? '<small>Woher: ' . esc_html( $x['q'] ) . '</small><br>' : '' ) . ( '' !== ( $x['s'] ?? '' ) ? '<small>Wie stark geglaubt: ' . esc_html( $x['s'] ) . ' von 5</small><br>' : '' )
		. ( '' !== ( $x['n'] ?? '' ) ? '<small>Mein neuer Satz: <b>' . esc_html( $x['n'] ) . '</b></small><br>' : '' )
		. mxbo_glaub_tl( $x )
		. ( '' !== ( $x['k'] ?? '' ) ? '<small>💡 KI-Vorschlag: <b>' . esc_html( $x['k'] ) . '</b></small><br>' . ( ( $x['k'] ?? '' ) !== ( $x['n'] ?? '' ) ? '<button type="button" class="mxbo-go mxbo-sm" data-act="gnehm" data-gid="' . esc_attr( $x['id'] ) . '" style="width:auto;margin:6px 6px 0 0;padding:6px 12px;font-size:13px">Als meinen Satz übernehmen</button>' : '' ) : '' )
		. '<div class="mxbo-gact"><button type="button" class="mxbo-go mxbo-sm" data-act="gedit" data-gid="' . esc_attr( $x['id'] ) . '" style="background:#efe9ff;color:#4b2fd0">✏️ Bearbeiten</button></div>'
		. '<div class="mxbo-gedit" style="display:none"><p class="mxbo-q" style="margin:10px 0 4px"><b>Glaubenssatz</b></p><textarea data-f="t" maxlength="300" rows="3">' . esc_textarea( (string) $x['t'] ) . '</textarea>'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Thema</b></p><input type="text" data-f="th" maxlength="200" value="' . esc_attr( $t ) . '">'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Aspekt</b> (wird automatisch einem Hauptaspekt zugeordnet)</p><input type="text" data-f="w" maxlength="200" value="' . esc_attr( $w ) . '">'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Woher kenne ich ihn?</b></p><input type="text" data-f="q" maxlength="200" value="' . esc_attr( (string) ( $x['q'] ?? '' ) ) . '">'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Wie stark glaube ich ihn?</b> (1 bis 5)</p><input type="text" inputmode="numeric" data-f="s" maxlength="1" value="' . esc_attr( (string) ( $x['s'] ?? '' ) ) . '">'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Mein neuer Satz</b></p><input type="text" data-f="neu" maxlength="300" value="' . esc_attr( (string) ( $x['n'] ?? '' ) ) . '">'
		. '<button type="button" class="mxbo-go mxbo-sm" data-act="gkieb" data-gid="' . esc_attr( $x['id'] ) . '" style="width:auto;margin:0 0 8px;padding:8px 14px">💡 KI-Vorschlag für neuen Satz</button> <span class="mxbo-q mxbo-gem"></span>'
		. '<div class="mxbo-gkv" style="display:none;margin:0 0 10px;padding:10px 12px;border-radius:12px;background:#efe9ff"><small>💡 KI-Vorschlag:</small><br><b class="mxbo-gkt"></b><br><button type="button" class="mxbo-go mxbo-sm" data-act="gnehme" style="width:auto;margin:8px 0 0;padding:8px 14px">Als meinen Satz übernehmen</button></div>'
		. '<div class="mxbo-gact"><button type="button" class="mxbo-go mxbo-sm" data-act="gesave" data-gid="' . esc_attr( $x['id'] ) . '">Änderung speichern</button><button type="button" class="mxbo-go mxbo-sm" data-act="gedit" data-gid="' . esc_attr( $x['id'] ) . '" style="background:#efe9ff;color:#4b2fd0">Abbrechen</button></div></div>'
		. $zu . '</div>';
}
function mxbo_glaub_html( $uid ) {
	$l = array_reverse( mxbo_liste( 'mxbo_gs' ) );
	if ( ! $l ) { return '<p class="mxbo-q">Noch kein Glaubenssatz gesammelt.</p>'; }
	$nt = array(); $na = array(); $gmap = get_user_meta( $uid, 'mxoa_map', true ); $gmap = is_array( $gmap ) ? $gmap : array();
	foreach ( $l as $x ) { $nt[ '' !== ( $x['th'] ?? '' ) ? $x['th'] : 'Ohne Thema' ][] = $x; $na[ '' !== ( $x['w'] ?? '' ) ? mxbo_ober( $x['w'], $gmap ) : 'Noch keinem Aspekt zugeordnet' ][] = $x; }
	ksort( $nt ); ksort( $na ); if ( isset( $nt['Ohne Thema'] ) ) { $o = $nt['Ohne Thema']; unset( $nt['Ohne Thema'] ); $nt['Ohne Thema'] = $o; }
	$h = '<div style="display:flex;gap:8px;margin:0 0 10px"><button type="button" class="mxbo-go" data-act="gview" data-v="th" style="width:auto;flex:1;margin:0;padding:10px 6px">Nach Thema</button><button type="button" class="mxbo-go" data-act="gview" data-v="as" style="width:auto;flex:1;margin:0;padding:10px 6px;background:#efe9ff;color:#4b2fd0">Nach Hauptaspekt</button></div>';
	$h .= '<div class="mxbo-gv" data-v="th">';
	$gi = 0;
	foreach ( $nt as $t => $items ) {
		$gi++; $asp = array(); foreach ( $items as $x ) { if ( '' !== ( $x['w'] ?? '' ) ) { $asp[ $x['w'] ] = 1; } }
		$h .= '<details open class="mxbo-gk wd' . ( 1 + ( $gi + 1 ) % 7 ) . '"><summary>' . esc_html( $t ) . ' (' . count( $items ) . ')' . ( count( $asp ) >= 2 ? ' · ' . count( $asp ) . ' Aspekte mit eigener Sicht' : '' ) . '</summary><div>';
		usort( $items, function ( $a, $b ) { return strcmp( (string) ( $a['w'] ?? '' ), (string) ( $b['w'] ?? '' ) ); } );
		foreach ( $items as $x ) { $h .= mxbo_glaub_eintrag( $x, 'th' ); }
		$h .= '</div></details>';
	}
	$h .= '</div><div class="mxbo-gv" data-v="as" style="display:none">';
	$gj = 0; foreach ( $na as $w => $items ) { $gj++; $h .= '<details open class="mxbo-gk wd' . ( 1 + ( $gj + 1 ) % 7 ) . '"><summary>' . esc_html( $w ) . ' (' . count( $items ) . ')</summary><div>'; foreach ( $items as $x ) { $h .= mxbo_glaub_eintrag( $x, 'as', $w ); } $h .= '</div></details>'; }
	return $h . '</div>';
}
function mxbo_glaub_pane( $uid ) {
	$w = mxbo_aspekte(); $st = array( '1', '2', '3', '4', '5' );
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$stp = function ( $nr, $titel, $opt, $inner ) { return '<div class="mxbo-stp"><div class="stph"><span class="n">' . $nr . '</span><b>' . $titel . '</b>' . ( '' !== $opt ? '<em>' . $opt . '</em>' : '' ) . '</div>' . $inner . '</div>'; };
	$f = '<p class="mxbo-hint" style="margin:0 0 12px;font-size:14px;color:#5a567a">Zu jedem Thema glauben verschiedene Aspekte Verschiedenes. Geh die Schritte der Reihe nach durch. Zum selben Thema kannst du später weitere Aspekte ergänzen.</p>';
	$f .= $stp( '1', 'Zu welchem Thema?', 'nötig', mxbo_select( 'mxbo-g-th', mxbo_glaub_themen(), 'Thema auswählen …' ) . '<input type="text" id="mxbo-g-th-e" maxlength="200" placeholder="Oder eigenes Thema eintragen" aria-label="Eigenes Thema">' );
	$f .= $stp( '2', 'Der Glaubenssatz', 'nötig', '<textarea id="mxbo-g-t" maxlength="300" rows="3" placeholder="Zum Beispiel: Geld ist schwer zu verdienen" aria-label="Glaubenssatz"></textarea>' );
	$f .= $stp( '3', 'Welcher Aspekt sagt das?', 'freiwillig', mxbo_select( 'mxbo-g-w', $w, 'Aspekt auswählen …' ) . '<input type="hidden" id="mxbo-g-we" maxlength="200" placeholder="Oder eigenen Unteraspekt eintragen" aria-label="Eigener Unteraspekt">'
		. '<p class="mxbo-hint" style="margin:6px 0 8px;font-size:13px;color:#5a567a">Eigene Unteraspekte ordnet die App automatisch einem übergeordneten Aspekt zu. Die Auswertung fasst alles unter diesem Hauptaspekt zusammen.</p>' );
	$f .= $stp( '4', 'Woher kenne ich ihn? Wie stark glaube ich ihn?', 'freiwillig',
		'<p class="mxbo-sb3" style="margin:0 0 4px;font-weight:700;color:#5a567a">Woher kenne ich ihn?</p>' . mxbo_select( 'mxbo-g-q', mxbo_glaub_quellen(), 'Auswählen …' ) . '<input type="text" id="mxbo-g-q-e" maxlength="200" placeholder="Oder selbst eintragen" aria-label="Oder selbst eintragen">'
		. '<p class="mxbo-sb3" style="margin:6px 0 4px;font-weight:700;color:#5a567a">Wie stark glaube ich ihn? (1 bis 5)</p>' . mxbo_select( 'mxbo-g-s', $st, 'Auswählen …' ) );
	$f .= $stp( '5', 'Mein neuer, hilfreicher Satz', 'freiwillig',
		'<input type="text" id="mxbo-g-n" maxlength="300" placeholder="Neuer, hilfreicher Satz" aria-label="Neuer Satz">'
		. '<button type="button" class="mxbo-go mxbo-sm" data-act="gki" style="width:auto;margin:0 0 8px;padding:8px 14px">💡 KI-Vorschlag für neuen Glaubenssatz</button> <span class="mxbo-q" id="mxbo-g-m"></span>'
		. '<div id="mxbo-g-kv" style="display:none;margin:0 0 10px;padding:10px 12px;border-radius:12px;background:#efe9ff"><small>💡 KI-Vorschlag:</small><br><b id="mxbo-g-kt"></b><br><button type="button" class="mxbo-go mxbo-sm" data-act="gnehmf" style="width:auto;margin:8px 0 0;padding:8px 14px">Als meinen Satz übernehmen</button></div>' );
	$f .= '<button type="button" class="mxbo-go" data-act="gadd" style="margin:0 0 14px">Glaubenssatz speichern</button>';
	return mxbo_vl_css() . '<style>.mxbo-sec.s-gl{--c1:#c2417d;--c2:#f0bcd6;--c3:#fdeef5}.mxbo-gact{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 8px}.mxbo-gact .mxbo-go{flex:1 1 140px;width:auto;margin:0;padding:10px 12px;min-height:44px;font-size:15px}.mxbo-gedit input,.mxbo-gedit textarea{width:100%;box-sizing:border-box}</style>'
		. $sec( 's-gl', '💭 Glaubenssatz sammeln', $f )
		. $sec( 's-selbst', '📚 Meine Glaubenssätze', '<div id="mxbo-g-liste">' . mxbo_glaub_html( $uid ) . '</div><p class="mxk-small" style="margin:10px 0 12px">🔒 Nur du siehst sie.</p>' )
		. ( function_exists( 'mxem_karte' ) ? mxem_karte( 'glaubenssaetze' ) : '' );
}
function mxbo_fuehr_html( $uid ) {
	$l = array_reverse( mxbo_liste( 'mxbo_v' ) ); if ( ! $l ) { return '<p class="mxbo-q">Noch kein Gespräch gespeichert.</p>'; } $h = '';
	$F = array( 'was' => 'Was er blockiert', 'wann' => 'Wann er auftaucht', 'a1' => 'Was er für mich erreichen will', 'a2' => 'Wovor er Angst hat', 'a3' => 'Was er von mir braucht', 'ang' => 'Meine Vereinbarung', 'gef' => 'Danach fühle ich mich' );
	foreach ( $l as $x ) {
		$h = '<details><summary>' . esc_html( $x['w'] ) . ' · ' . esc_html( wp_date( 'D, j. F', (int) $x['ts'] ) ) . '</summary><div>';
		foreach ( $F as $k => $lab ) { if ( '' !== ( $x[ $k ] ?? '' ) ) { $h .= '<p><b>' . esc_html( $lab ) . ':</b> ' . nl2br( esc_html( $x[ $k ] ) ) . '</p>'; } }
		if ( ! empty( $x['dl'] ) ) { $h .= '<p><small>🧭 Aus einem Durchlauf</small></p>'; }
		$h .= '<button type="button" class="mxbo-go" style="background:#efe9ff;color:#4b2fd0" data-act="vdel" data-id="' . esc_attr( $x['id'] ) . '">Gespräch löschen</button></div></details>';
		$it[] = array( 'tag' => wp_date( 'Y-m-d', (int) $x['ts'] ), 'html' => $h );
	}
	return function_exists( 'mxco_gruppiert' ) ? mxco_gruppiert( $it ) : implode( '', array_column( $it, 'html' ) );
}
function mxbo_fuehr_blk() { return array( 'Schiebt Pläne auf', 'Macht mich klein oder zweifelt', 'Sabotiert Beziehungen', 'Zieht mich zurück', 'Lenkt mich ab (Essen, Handy, Serien)', 'Wird wütend oder streitet', 'Verlangt Perfektion', 'Hält mich vom Erfolg ab', 'Etwas anderes' ); }
function mxbo_fuehr_gef() { return array( 'Angespannt wie vorher', 'Etwas ruhiger', 'Erleichtert', 'Versöhnt', 'Klar und führend' ); }
function mxbo_fuehr_pane( $uid ) {
	$blk = mxbo_fuehr_blk();
	$gef = mxbo_fuehr_gef();
	$q = function ( $id, $frage, $ph ) { return '<div><p class="mxbo-q" style="margin:0 0 4px"><b>' . esc_html( $frage ) . '</b></p><textarea id="' . $id . '" maxlength="600" rows="4" placeholder="' . esc_attr( $ph ) . '"></textarea></div>'; };
	return '<div class="mxbo-card"><h3>🤝 Gespräch mit meinem Aspekt</h3><small>Für den Aspekt, der gegen deine Wünsche arbeitet, dein Leben blockiert oder sabotiert. Du führst ein Gespräch mit ihm, schreibst seine Antworten auf und übernimmst danach die Führung. Nur du siehst es.</small>'
		. '<p class="mxbo-q" style="margin:10px 0 4px"><b>1. Welcher Aspekt schießt quer?</b></p>' . mxbo_select( 'mxbo-v-w', mxbo_aspekte(), 'Aspekt auswählen …' ) . '<input type="hidden" id="mxbo-v-we" maxlength="200" placeholder="Oder anderer Aspekt" aria-label="Anderer Aspekt">'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>2. Was blockiert er?</b></p>' . mxbo_select( 'mxbo-v-was', $blk, 'Auswählen …' ) . '<input type="text" id="mxbo-v-was-e" maxlength="200" placeholder="Oder eigene Angabe: Was blockiert er?" aria-label="Oder eigene Angabe: Was blockiert er?">'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>3. Wann taucht er auf?</b> (Ort, Person oder Zeitpunkt, freiwillig)</p>' . mxbo_sit_kacheln( 'mxbo-v-wann' ) . '<input type="text" id="mxbo-v-wann-e" maxlength="200" placeholder="Oder eigene Angabe: Ort, Person, Zeitpunkt" aria-label="Oder eigene Angabe: Ort, Person, Zeitpunkt">'
		. '<p class="mxbo-q" style="margin:8px 0 4px"><b>4. Stell ihm die Fragen und schreib auf, was er antwortet.</b> Bleib freundlich und neugierig. Er hat eine Absicht, auch wenn die Wirkung stört.</p>'
		. '<div class="mxbo-duo">' . $q( 'mxbo-v-a1', 'Was willst du für mich erreichen?', 'Seine Antwort …' ) . $q( 'mxbo-v-a2', 'Wovor hast du Angst?', 'Seine Antwort …' ) . '</div>'
		. '<div class="mxbo-duo">' . $q( 'mxbo-v-a3', 'Was brauchst du von mir?', 'Seine Antwort …' ) . $q( 'mxbo-v-ang', '5. Meine Vereinbarung mit ihm', 'Zum Beispiel: Ich danke dir, dass du mich schützen willst. Ich übernehme jetzt die Führung, und du bekommst …' ) . '</div>'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>6. Wie fühlst du dich danach?</b></p>' . mxbo_select( 'mxbo-v-gef', $gef, 'Auswählen …' ) . '<input type="text" id="mxbo-v-gef-e" maxlength="200" placeholder="Oder eigene Angabe: Wie fühlst du dich?" aria-label="Oder eigene Angabe: Wie fühlst du dich?">'
		. '<button type="button" class="mxbo-go" data-act="vadd">Gespräch speichern</button></div>'
		. '<div class="mxbo-card hell"><h3>Meine Gespräche</h3><div id="mxbo-v-liste">' . mxbo_fuehr_html( $uid ) . '</div><p class="mxk-small" style="margin:10px 0 0">🔒 Nur du siehst sie.</p></div>'
		. '<div class="mxbo-card hell"><details><summary>Versöhnen und die Führung übernehmen</summary><div><p>Ein Aspekt, der quer schießt, will meistens etwas Gutes: Er schützt dich vor einer alten Verletzung, vor Ablehnung oder vor Überforderung. Seine Methode stammt oft aus der Kindheit und passt nicht mehr zu deinem Leben.</p><p>Gegen ihn zu kämpfen verstärkt ihn. Besser ist es, mit ihm zu sprechen: Anerkenne seine gute Absicht, frag, was er braucht, und biete ihm eine neue Aufgabe an. Dann bleibt der Beobachter am Steuer, und der Aspekt wird vom Saboteur zum Verbündeten.</p><div class="mxbo-tip"><b>Der Ablauf:</b> 1. Aspekt erkennen und benennen. 2. Seine Absicht erfragen. 3. Seine Angst und sein Bedürfnis hören. 4. Danke sagen. 5. Eine Vereinbarung treffen, wer wann führt. 6. Nach einer Woche prüfen, was sich verändert hat.</div></div></details></div>';
}
// KI-Vorschlag für einen neuen, hilfreichen Glaubenssatz (Formular oder gespeicherter Eintrag)
add_action( 'wp_ajax_mxbo_gki', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$T = function ( $k, $n ) { return mxbo_kurz( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), $n ); };
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $l = mxbo_liste( 'mxbo_gs' ); $ix = -1;
	$t = $T( 't', 300 ); $th = $T( 'th', 200 ); $w = $T( 'w', 200 );
	if ( '' !== $id ) { foreach ( $l as $i => $x ) { if ( ( $x['id'] ?? '' ) === $id ) { $ix = $i; } } if ( $ix < 0 ) { wp_send_json_error(); } if ( '' === $t ) { $t = (string) $l[ $ix ]['t']; $th = (string) ( $l[ $ix ]['th'] ?? '' ); $w = (string) ( $l[ $ix ]['w'] ?? '' ); } }
	if ( '' === $t ) { wp_send_json_error( 'Schreib zuerst deinen Glaubenssatz auf.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
	// Begrenzung: höchstens 3 Vorschläge pro Glaubenssatz (gespeicherter Eintrag: am Eintrag, neuer Satz im Formular: pro Text und Tag)
	$max = 3;
	if ( $ix >= 0 ) { $gn = (int) ( $l[ $ix ]['kc'] ?? 0 ); }
	else { $tk = 'mxbo_gkn_' . $uid . '_' . md5( mb_strtolower( $t ) ); $gn = (int) get_transient( $tk ); }
	if ( $gn >= $max ) { wp_send_json_error( 'Du hast die ' . $max . ' Vorschläge für diesen Glaubenssatz schon genutzt. Du kannst den Satz selbst anpassen.' ); }
	$heute = wp_date( 'Y-m-d' ); $lim = get_user_meta( $uid, 'mxbo_ki_tag', true ); $lim = is_array( $lim ) ? $lim : array(); $n = (int) ( $lim[ $heute ] ?? 0 );
	if ( $n >= 15 && ! user_can( $uid, 'manage_options' ) ) { wp_send_json_error( 'Für heute reichen die Vorschläge. Morgen geht es weiter.' ); }
	$sys = "Du hilfst einer Person, die ihr Bewusstsein erforscht, einen Glaubenssatz zu verwandeln. Du bekommst einen einschränkenden Glaubenssatz, oft mit Thema und dem Aspekt, der ihn sagt. Formuliere EINEN neuen, hilfreichen Satz: in der Ich-Form, positiv formuliert, ohne Verneinung, kurz (höchstens 15 Wörter), glaubwürdig und nicht übertrieben, so dass die Person ihn annehmen kann. Keine Therapie- oder Warnhinweise, keine Erklärung, keine Anführungszeichen. Antworte NUR mit dem neuen Satz.";
	$msg = 'Glaubenssatz: ' . $t . ( '' !== $th ? "\nThema: " . $th : '' ) . ( '' !== $w ? "\nAspekt, der das sagt: " . $w : '' ) . ( ! empty( $_POST['nochmal'] ) || $gn > 0 ? "\nGib bitte eine andere Formulierung als zuvor." : '' );
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $msg ) ), 600, 'aspekte' );
	$v = trim( trim( (string) $out ), " \t\n\r\"„“" ); $v = mxbo_kurz( $v, 300 );
	if ( ! $ok || '' === $v ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.' . ( user_can( $uid, 'manage_options' ) ? ' (Admin-Info: ' . mb_substr( (string) $out, 0, 200 ) . ')' : '' ) ); }
	$lim[ $heute ] = $n + 1; update_user_meta( $uid, 'mxbo_ki_tag', array_slice( $lim, -7, 7, true ) );
	if ( $ix >= 0 ) { $l[ $ix ]['k'] = $v; $l[ $ix ]['kc'] = $gn + 1; update_user_meta( $uid, 'mxbo_gs', $l ); }
	else { set_transient( $tk, $gn + 1, DAY_IN_SECONDS ); }
	wp_send_json_success( array( 'v' => $v, 'rest' => $max - $gn - 1 ) );
} );
add_action( 'wp_ajax_mxbo_gedit', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$T = function ( $k, $n ) { return mxbo_kurz( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), $n ); };
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $t = $T( 't', 300 ); if ( '' === $t ) { wp_send_json_error( 'Der Glaubenssatz darf nicht leer sein.' ); }
	$l = mxbo_liste( 'mxbo_gs' ); $w = $T( 'w', 200 );
	foreach ( $l as $i => $x ) { if ( ( $x['id'] ?? '' ) === $id ) { $l[ $i ]['t'] = $t; $l[ $i ]['th'] = $T( 'th', 200 ); $l[ $i ]['w'] = $w; $l[ $i ]['q'] = $T( 'q', 200 ); $sv = $T( 's', 1 ); $l[ $i ]['s'] = in_array( $sv, array( '1', '2', '3', '4', '5' ), true ) ? $sv : ''; $l[ $i ]['n'] = $T( 'neu', 300 ); } }
	update_user_meta( $uid, 'mxbo_gs', $l );
	if ( '' !== $w ) { mxbo_oa_auto( $uid, $w ); }
	wp_send_json_success( array( 'html' => mxbo_glaub_html( $uid ) ) );
} );
add_action( 'wp_ajax_mxbo_gnehm', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $l = mxbo_liste( 'mxbo_gs' );
	foreach ( $l as $i => $x ) { if ( ( $x['id'] ?? '' ) === $id && '' !== (string) ( $x['k'] ?? '' ) ) { $l[ $i ]['n'] = $x['k']; } }
	update_user_meta( $uid, 'mxbo_gs', $l ); wp_send_json_success( array( 'html' => mxbo_glaub_html( $uid ) ) );
} );
foreach ( array( 'gadd', 'gdel', 'gth', 'vadd', 'vdel' ) as $mxbo_a ) {
	add_action( 'wp_ajax_mxbo_' . $mxbo_a, function () use ( $mxbo_a ) {
		check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
		$T = function ( $k, $n ) { return mxbo_kurz( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), $n ); };
		$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) );
		if ( 'gadd' === $mxbo_a ) {
			$t = $T( 't', 300 ); if ( '' === $t ) { wp_send_json_error( 'Bitte schreibe zuerst den Glaubenssatz auf.' ); }
			$th = $T( 'th', 200 ); if ( '' === $th ) { wp_send_json_error( 'Bitte wähle ein Thema aus oder trag ein eigenes ein.' ); }
			$l = mxbo_liste( 'mxbo_gs' ); $l[] = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 't' => $t, 'th' => $th, 'w' => $T( 'w', 200 ), 'q' => $T( 'q', 200 ), 's' => in_array( $T( 's', 1 ), array( '1', '2', '3', '4', '5' ), true ) ? $T( 's', 1 ) : '', 'n' => $T( 'neu', 300 ), 'k' => $T( 'ki', 300 ), 'kc' => (int) get_transient( 'mxbo_gkn_' . $uid . '_' . md5( mb_strtolower( $T( 't', 300 ) ) ) ) );
			update_user_meta( $uid, 'mxbo_gs', array_slice( $l, -1 * mxbo_gs_max() ) );
			$gw = $T( 'w', 200 ); if ( '' !== $gw ) { mxbo_oa_auto( $uid, $gw ); }
			wp_send_json_success( array( 'html' => mxbo_glaub_html( $uid ) ) );
		}
		if ( 'gth' === $mxbo_a ) { $th = $T( 'th', 200 ); $l = mxbo_liste( 'mxbo_gs' ); foreach ( $l as $i => $x ) { if ( ( $x['id'] ?? '' ) === $id && '' !== $th ) { $l[ $i ]['th'] = $th; } } update_user_meta( $uid, 'mxbo_gs', $l ); wp_send_json_success( array( 'html' => mxbo_glaub_html( $uid ) ) ); }
		if ( 'gdel' === $mxbo_a ) { $l = array(); foreach ( mxbo_liste( 'mxbo_gs' ) as $x ) { if ( ( $x['id'] ?? '' ) !== $id ) { $l[] = $x; } } update_user_meta( $uid, 'mxbo_gs', $l ); wp_send_json_success( array( 'html' => mxbo_glaub_html( $uid ) ) ); }
		if ( 'vadd' === $mxbo_a ) {
			$w = $T( 'w', 200 ); if ( '' === $w ) { wp_send_json_error( 'Bitte wähle zuerst den Aspekt aus.' ); }
			$l = mxbo_liste( 'mxbo_v' ); $l[] = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 'w' => $w, 'was' => $T( 'was', 200 ), 'wann' => $T( 'wann', 300 ), 'a1' => $T( 'a1', 600 ), 'a2' => $T( 'a2', 600 ), 'a3' => $T( 'a3', 600 ), 'ang' => $T( 'ang', 600 ), 'gef' => $T( 'gef', 200 ) );
			update_user_meta( $uid, 'mxbo_v', array_slice( $l, -100 ) ); wp_send_json_success( array( 'html' => mxbo_fuehr_html( $uid ) ) );
		}
		$l = array(); foreach ( mxbo_liste( 'mxbo_v' ) as $x ) { if ( ( $x['id'] ?? '' ) !== $id ) { $l[] = $x; } } update_user_meta( $uid, 'mxbo_v', $l ); wp_send_json_success( array( 'html' => mxbo_fuehr_html( $uid ) ) );
	} );
}

// ---------------------------------------------------------------------------
// Trigger: Erkennen, Eintragen, Liste, Auswertung (die Daten liegen weiter in den Logbuch-Einträgen, Feld "trig")
// ---------------------------------------------------------------------------
function mxbo_t_ok() { return function_exists( 'mxtb_eintraege' ) && function_exists( 'mxtb_eintraege_save' ); }
function mxbo_t_id( $d, $t ) { return substr( md5( $d . '|' . ( $t['z'] ?? '' ) . '|' . ( $t['was'] ?? '' ) . '|' . ( $t['re'] ?? '' ) . '|' . ( $t['da'] ?? '' ) ), 0, 10 ); }

// Trigger mit Aspekt: legt den passenden Aspektwechsel an, haelt ihn aktuell und entfernt ihn wieder ('aid' im Trigger verknuepft beide)
function mxbo_t_asp_sync( $uid, &$t, $d, $alt_asp = null ) {
	$asp = trim( (string) ( $t['asp'] ?? '' ) ); $aid = (string) ( $t['aid'] ?? '' );
	if ( null !== $alt_asp && '' === $aid && $asp === trim( (string) $alt_asp ) ) { return; } // alter Trigger ohne Verknuepfung, Aspekt unveraendert: nichts nachtragen
	$e = mxbo_alle( $uid ); $idx = -1;
	if ( '' !== $aid ) { foreach ( $e as $i => $x ) { if ( ( $x['id'] ?? '' ) === $aid && 'a' === ( $x['k'] ?? '' ) ) { $idx = $i; break; } } }
	if ( '' === $asp ) { if ( $idx >= 0 ) { unset( $e[ $idx ] ); mxbo_speichern( $uid, $e ); } unset( $t['aid'] ); return; }
	$zz = (string) ( $t['z'] ?? '' ); if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $zz ) ) { $zz = $d === wp_date( 'Y-m-d' ) ? wp_date( 'H:i' ) : '12:00'; }
	$ts = time(); try { $nt = ( new DateTime( $d . ' ' . $zz . ':00', wp_timezone() ) )->getTimestamp(); if ( $nt <= time() ) { $ts = $nt; } } catch ( Exception $ex ) {}
	$no = mb_substr( 'Aus Trigger: ' . (string) ( $t['was'] ?? '' ), 0, 1000 );
	if ( $idx >= 0 ) { $e[ $idx ]['w'] = mb_substr( $asp, 0, 200 ); $e[ $idx ]['ts'] = $ts; $e[ $idx ]['t'] = $no; mxbo_speichern( $uid, $e ); return; }
	foreach ( $e as $x ) { if ( 'a' === ( $x['k'] ?? '' ) && ( $x['w'] ?? '' ) === $asp && abs( (int) $x['ts'] - $ts ) < 120 ) { return; } } // gleicher Moment schon selbst eingetragen
	$nid = substr( md5( $uid . microtime() . $asp ), 0, 10 );
	$e[] = array( 'id' => $nid, 'ts' => $ts, 'k' => 'a', 'w' => mb_substr( $asp, 0, 200 ), 't' => $no, 'o' => '', 'art' => 'ausgeloest' ); mxbo_speichern( $uid, $e ); $t['aid'] = $nid;
}
// Speichert einen Trigger (gemeinsame Funktion fuer den Trigger-Weg, das Formular Eintragen und den Durchlauf). Rueckgabe: array( true, Trigger-Nummer ) oder array( false, Meldung )
function mxbo_t_speichern( $uid, $d, $z, $was, $a, $re, $da, $asp, $st, $wu, $extra = array() ) {
	$d = preg_replace( '/[^0-9-]/', '', (string) $d ); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || $d > wp_date( 'Y-m-d' ) || $d < wp_date( 'Y-m-d', time() - 400 * DAY_IN_SECONDS ) ) { $d = wp_date( 'Y-m-d' ); }
	if ( ! preg_match( '/^\d{1,2}:\d{2}$/', (string) $z ) ) { $z = ''; }
	if ( '' === $was && '' === $a && '' === $re ) { return array( false, 'Bitte schreibe auf, was dich getriggert hat.' ); }
	$e = mxtb_eintraege(); $al = mxbo_sit_teile( $a ); if ( function_exists( 'mxtp_liste_sauber' ) ) { $al = mxtp_liste_sauber( 'tr_ausl', $al, 12 ); }
	$t = array( 'z' => $z, 'a' => $al, 'was' => $was, 're' => $re, 'da' => $da, 'st' => in_array( $st, array( '1', '2', '3', '4', '5' ), true ) ? (int) $st : 0, 'asp' => $asp, 'wu' => $wu ) + (array) $extra; // $extra: Zusatzfelder, zum Beispiel die Kennung des Durchlaufs (dl)
	if ( $al ) { $s = mxtb_set(); $opt = mxbo_t_optionen(); $nw = array_diff( $al, $opt ); if ( $nw ) { mxtb_liste_erweitern( $s, 'tr_ausl', $opt, array_values( $nw ) ); mxtb_set_save( $s ); } }
	if ( ! isset( $e[ $d ] ) ) { $e[ $d ] = array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array(), 'ts' => current_time( 'timestamp' ) ); }
	mxbo_t_asp_sync( $uid, $t, $d );
	$l = (array) ( $e[ $d ]['trig'] ?? array() ); $l[] = $t;
	usort( $l, function ( $p, $q ) { return strcmp( str_pad( (string) ( $p['z'] ?? '' ), 5, '0', STR_PAD_LEFT ), str_pad( (string) ( $q['z'] ?? '' ), 5, '0', STR_PAD_LEFT ) ); } );
	$e[ $d ]['trig'] = array_slice( $l, 0, 20 ); mxtb_eintraege_save( $e );
	if ( function_exists( 'mxtg_ch_ereignis' ) ) { mxtg_ch_ereignis( $uid, 'selbstarbeit' ); }
	return array( true, $d . '|' . mxbo_t_id( $d, $t + array( 'z' => '', 'was' => '', 're' => '', 'da' => '' ) ) );
}
function mxbo_t_alle() {
	$o = array(); if ( ! mxbo_t_ok() ) { return $o; }
	foreach ( mxtb_eintraege() as $d => $x ) { foreach ( (array) ( $x['trig'] ?? array() ) as $t ) { if ( is_array( $t ) ) { $o[] = array( 'd' => (string) $d, 't' => $t + array( 'z' => '', 'a' => array(), 'was' => '', 're' => '', 'da' => '', 'st' => 0, 'asp' => '', 'wu' => '' ) ); } } }
	usort( $o, function ( $p, $q ) { return strcmp( $q['d'] . ' ' . str_pad( $q['t']['z'], 5, '0', STR_PAD_LEFT ), $p['d'] . ' ' . str_pad( $p['t']['z'], 5, '0', STR_PAD_LEFT ) ); } );
	return $o;
}
function mxbo_t_optionen() {
	$std = function_exists( 'mxtb_bausteine' ) ? ( mxtb_bausteine()['trigger'][3]['tr_ausl'][2] ?? array() ) : array();
	return function_exists( 'mxtb_liste' ) ? mxtb_liste( 'tr_ausl', $std ) : $std;
}
function mxbo_t_liste_html( $uid ) {
	$it = array(); $vl = array(); $opt_a = mxbo_t_optionen(); $opt_p = mxbo_aspekte(); $gm = array(); foreach ( mxbo_liste( 'mxbo_gs' ) as $gx ) { if ( ! empty( $gx['id'] ) ) { $gm[ $gx['id'] ] = $gx; } } $hm = mxbo_liste( 'mxdl_heil' );
	foreach ( mxbo_t_alle() as $r ) {
		$t = $r['t']; $z = $t['z'] ? ' um ' . $t['z'] . ' Uhr' : '';
		$h = '<div class="mxbo-tc"><div class="tch"><b>⚡ ' . esc_html( wp_date( 'l, j. F', strtotime( $r['d'] . ' 12:00' ) ) . $z ) . '</b><button type="button" class="nx" data-tid="' . esc_attr( $r['d'] . '|' . mxbo_t_id( $r['d'], $t ) ) . '" aria-label="Löschen">✕</button></div><div class="tcb">';
		if ( '' !== $t['was'] ) { $h .= '<div><b>' . nl2br( esc_html( $t['was'] ) ) . '</b></div>'; }
		if ( $t['a'] ) { $h .= '<small>Auslöser: ' . esc_html( implode( ', ', (array) $t['a'] ) ) . '</small><br>'; }
		if ( '' !== $t['re'] ) { $h .= '<small>Meine Reaktion: ' . esc_html( $t['re'] ) . '</small><br>'; }
		if ( '' !== $t['da'] ) { $h .= '<small>Darunter lag: ' . esc_html( $t['da'] ) . '</small><br>'; }
		if ( '' !== (string) $t['asp'] ) { $h .= '<small>Reagiert hat der Aspekt: <b>' . esc_html( $t['asp'] ) . '</b></small><br>'; }
		if ( '' !== (string) ( $t['wu'] ?? '' ) ) { $h .= '<small>So wäre ich als wahres Selbst: <b>' . esc_html( $t['wu'] ) . '</b></small><br>'; }
		if ( ! empty( $t['gid'] ) && isset( $gm[ $t['gid'] ] ) ) { $h .= '<small>💭 Dahinter liegt der Glaubenssatz: <b>„' . esc_html( (string) $gm[ $t['gid'] ]['t'] ) . '“</b></small><br>'; }
		if ( ! empty( $t['dl'] ) ) { $hx = is_array( $hm[ $t['dl'] ] ?? null ) ? $hm[ $t['dl'] ] : array(); $h .= '<small>🧭 Im Durchlauf bearbeitet' . ( ( '' !== ( $hx['sv'] ?? '' ) && '' !== ( $hx['sn'] ?? '' ) ) ? ': Belastung ' . esc_html( $hx['sv'] ) . ' → ' . esc_html( $hx['sn'] ) . ' von 10' : '' ) . '</small><br>'; }
		if ( ! empty( $t['st'] ) ) { $h .= '<small>Stärke: ' . (int) $t['st'] . ' von 5</small>'; }
		$tid = $r['d'] . '|' . mxbo_t_id( $r['d'], $t ); $ki = is_array( $t['ki'] ?? null ) ? $t['ki'] : array();
		if ( ! empty( $ki['du'] ) ) {
			$h .= '<div class="mxbo-tip" style="margin-top:8px"><b>💡 Aus deiner Sicht</b> wäre die optimale Reaktion gewesen: ' . esc_html( $ki['du'] ) . '<br><b>✨ Aus Sicht deines wahren Selbst</b> wäre die optimale Reaktion gewesen: ' . esc_html( $ki['ws'] ) . '</div>';
		} else { $h .= '<button type="button" class="mxbo-go" data-act="tki" data-tid="' . esc_attr( $tid ) . '" style="background:#efe9ff;color:#4b2fd0;margin-top:8px">💡 Reaktions-Vorschlag</button>'; }
		if ( function_exists( 'mxse_panel_html' ) ) { $h .= mxse_panel_html( 't:' . $tid, 't', $t ); }
		$h .= '<button type="button" class="mxbo-go" data-act="tedit" style="background:#efe9ff;color:#4b2fd0;margin-top:6px">✏️ Bearbeiten</button>'
			. '<div class="mxbo-ted" style="display:none;margin-top:8px">'
			. '<div class="mxbo-duo" style="gap:0 12px"><div><p class="mxbo-q" style="margin:0 0 4px"><b>Tag</b></p><input type="date" data-f="d" value="' . esc_attr( $r['d'] ) . '" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" class="mxbo-sel"></div><div><p class="mxbo-q" style="margin:0 0 4px"><b>Uhrzeit</b></p><input type="time" data-f="z" value="' . esc_attr( $t['z'] ) . '" class="mxbo-sel"></div></div>'
			. '<p class="mxbo-q" style="margin:6px 0 4px"><b>Was hat mich getriggert?</b></p><textarea data-f="was" maxlength="600" rows="3">' . esc_textarea( $t['was'] ) . '</textarea>'
			. '<p class="mxbo-q" style="margin:6px 0 4px"><b>Auslöser</b></p>' . mxbo_gruppen_kacheln( array_values( array_unique( array_merge( $opt_a, (array) $t['a'] ) ) ), 'data-f="a"', (array) $t['a'] ) . mxbo_ausl_frei( 'data-f="ae"' )
			. '<p class="mxbo-q" style="margin:6px 0 4px"><b>Wie habe ich reagiert?</b></p><textarea data-f="re" maxlength="600" rows="2">' . esc_textarea( $t['re'] ) . '</textarea>'
			. '<p class="mxbo-q" style="margin:6px 0 4px"><b>Was lag darunter?</b> (freiwillig)</p><textarea data-f="da" maxlength="600" rows="2">' . esc_textarea( $t['da'] ) . '</textarea>'
			. '<div class="mxbo-duo" style="gap:0 12px"><div><p class="mxbo-q" style="margin:6px 0 4px"><b>Welcher Aspekt hat reagiert?</b> (freiwillig)</p>' . mxbo_select_f( 'p', $opt_p, 'Auswählen …', (string) $t['asp'] ) . '<input type="hidden" data-f="pe" maxlength="200" placeholder="Oder anderer Aspekt" aria-label="Anderer Aspekt"></div>'
			. '<div><p class="mxbo-q" style="margin:6px 0 4px"><b>Wie stark war es?</b> (1 bis 5)</p>' . mxbo_select_f( 's', array( '1', '2', '3', '4', '5' ), 'Auswählen …', ! empty( $t['st'] ) ? (string) (int) $t['st'] : '' ) . '</div></div>'
			. '<p class="mxbo-q" style="margin:6px 0 4px"><b>So wäre ich als wahres Selbst</b></p><textarea data-f="wu" maxlength="600" rows="2">' . esc_textarea( $t['wu'] ) . '</textarea>'
			. '<button type="button" class="mxbo-go" data-act="tsave" data-tid="' . esc_attr( $tid ) . '">Änderungen speichern</button><button type="button" class="mxbo-go" data-act="tedit" style="background:#efe9ff;color:#4b2fd0">Abbrechen</button></div>';
		$it[] = array( 'tag' => $r['d'], 'html' => $h . '</div></div>' );
		$ts = (int) strtotime( $r['d'] . ' ' . ( preg_match( '/^\d{1,2}:\d{2}$/', (string) $t['z'] ) ? $t['z'] : '12:00' ) );
		$kt = mb_strlen( trim( (string) $t['was'] ) ) > 70 ? mb_substr( trim( (string) $t['was'] ), 0, 70 ) . '…' : trim( (string) $t['was'] );
		$vl[] = array( 'ts' => $ts, 'k' => 't', 'ic' => '⚡', 'titel' => '' !== $kt ? $kt : 'Trigger', 'unter' => wp_date( 'j.n.', $ts ) . ( $t['z'] ? ' · ' . $t['z'] . ' Uhr' : '' ) . ( $t['a'] ? ' · ' . implode( ', ', (array) $t['a'] ) : '' ),
			'text' => trim( ( '' !== (string) $t['re'] ? 'Reaktion: ' . $t['re'] : '' ) . ( '' !== (string) $t['asp'] ? ' · Aspekt: ' . $t['asp'] : '' ) ), 'detail' => $h . '</div></div>' );
	}
	if ( ! $it ) { return '<p class="mxbo-q">Noch kein Trigger eingetragen.</p>'; }
	if ( function_exists( 'mxvl_html' ) ) { return mxvl_html( $vl, array( 'suche' => 'Im Verlauf suchen …', 'sichtbar' => 40 ) ); }
	return mxbo_gruppiert( $it );
}
function mxbo_t_aus_html( $uid ) {
	$al = mxbo_t_alle(); if ( ! $al ) { return '<p class="mxbo-q">Sobald du Trigger eingetragen hast, siehst du hier, was dich am häufigsten auslöst und welcher Aspekt dann reagiert.</p>'; }
	$n = count( $al ); $a = array(); $p = array(); $tz = array( 'morgens' => 0, 'tagsüber' => 0, 'abends' => 0 ); $st = array(); $re = array();
	foreach ( $al as $r ) {
		$t = $r['t']; foreach ( (array) $t['a'] as $x ) { $a[ $x ] = ( $a[ $x ] ?? 0 ) + 1; } if ( '' !== (string) $t['asp'] ) { $p[ $t['asp'] ] = ( $p[ $t['asp'] ] ?? 0 ) + 1; }
		if ( preg_match( '/^(\d{1,2}):/', (string) $t['z'], $m ) ) { $hh = (int) $m[1]; $tz[ $hh < 12 ? 'morgens' : ( $hh < 18 ? 'tagsüber' : 'abends' ) ]++; }
		if ( ! empty( $t['st'] ) ) { $st[] = (int) $t['st']; } if ( '' !== $t['re'] ) { $re[] = $t['re']; }
	}
	$bar = function ( $l ) { arsort( $l ); $l = array_slice( $l, 0, 6, true ); $mx = max( $l ); $h = ''; foreach ( $l as $k => $v ) { $h .= '<div class="mxbo-bar"><span>' . esc_html( $k ) . '</span><i style="width:' . max( 6, (int) round( 40 * $v / $mx ) ) . '%"></i><b>' . (int) $v . '</b></div>'; } return $h; };
	$h = '<p><b>' . $n . '</b> Trigger insgesamt' . ( $st ? ', durchschnittliche Stärke <b>' . number_format_i18n( array_sum( $st ) / count( $st ), 1 ) . '</b> von 5' : '' ) . '.</p>';
	if ( $a ) { $h .= '<p class="mxbo-q" style="margin:8px 0 4px"><b>Das löst dich am häufigsten aus</b></p>' . $bar( $a ); }
	if ( $p ) { $h .= '<p class="mxbo-q" style="margin:10px 0 4px"><b>Diese Aspekte reagieren am häufigsten</b></p>' . $bar( $p ); }
	$tzs = array_filter( $tz ); if ( $tzs ) { $h .= '<p class="mxbo-q" style="margin:10px 0 4px"><b>Wann es passiert</b></p>' . $bar( $tzs ); }
	return $h . '<p class="mxbo-q" style="margin:10px 0 0">Wer seine Auslöser und Reaktionen kennt, kann sie verändern. Schau, was sich wiederholt: Dort sitzt meist ein Aspekt, der auf ein altes Muster reagiert.</p>';
}
function mxbo_trigger_pane( $uid ) {
	if ( ! mxbo_t_ok() ) { return '<div class="mxbo-card"><p>Der Trigger-Bereich ist gerade nicht verfügbar.</p></div>'; }
	$w = mxbo_aspekte();
	$ein = '<div class="mxbo-card"><h3>⚡ Trigger eintragen</h3><small>Halte fest, was dich ausgelöst hat und wie du reagiert hast. Nur du siehst es.</small>'
		. '<div class="mxbo-duo" style="gap:0 12px"><div><p class="mxbo-q" style="margin:8px 0 4px"><b>Tag</b></p><input type="date" id="mxbo-t-d" value="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" class="mxbo-sel"></div><div><p class="mxbo-q" style="margin:8px 0 4px"><b>Uhrzeit</b></p><input type="time" id="mxbo-t-z" value="' . esc_attr( wp_date( 'H:i' ) ) . '" class="mxbo-sel"></div></div>'
		. '<p class="mxbo-q" style="margin:4px 0 4px"><b>Was hat mich getriggert?</b></p><textarea id="mxbo-t-was" maxlength="600" rows="3" placeholder="Was ist passiert?" aria-label="Was hat mich getriggert"></textarea>'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Auslöser</b></p>' . mxbo_gruppen_kacheln( mxbo_t_optionen(), 'id="mxbo-t-a"' ) . mxbo_ausl_frei( 'id="mxbo-t-ae"' )
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Wie habe ich reagiert?</b></p><textarea id="mxbo-t-re" maxlength="600" rows="2" placeholder="Was habe ich gedacht, gesagt oder getan?" aria-label="Meine Reaktion"></textarea>'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Was lag darunter?</b> (freiwillig)</p><textarea id="mxbo-t-da" maxlength="600" rows="2" placeholder="Angst, Verletzung, ein Bedürfnis …" aria-label="Was lag darunter"></textarea>'
		. '<div class="mxbo-duo" style="gap:0 12px"><div><p class="mxbo-q" style="margin:0 0 4px"><b>Welcher Aspekt hat reagiert?</b> (freiwillig)</p>' . mxbo_select( 'mxbo-t-p', $w, 'Auswählen …' ) . '<input type="hidden" id="mxbo-t-pe" maxlength="200" placeholder="Oder anderer Aspekt" aria-label="Anderer Aspekt"></div>'
		. '<div><p class="mxbo-q" style="margin:0 0 4px"><b>Wie stark war es?</b> (1 bis 5)</p>' . mxbo_select( 'mxbo-t-s', array( '1', '2', '3', '4', '5' ), 'Auswählen …' ) . '</div></div>'
		. '<p class="mxbo-q" style="margin:0 0 4px"><b>Wie hätte ich gern reagiert?</b> Wie würde ich reagieren, wenn ich mein wahres Selbst wäre?</p><textarea id="mxbo-t-wu" maxlength="600" rows="3" placeholder="Ruhig, klar, liebevoll … was würde ich sagen oder tun?" aria-label="Reaktion als wahres Selbst"></textarea>'
		. '<button type="button" class="mxbo-go" data-act="tadd">Trigger speichern</button></div>';
	return $ein . '<div class="mxbo-card hell"><h3>Meine Trigger</h3><div id="mxbo-t-liste">' . mxbo_t_liste_html( $uid ) . '</div><p class="mxk-small" style="margin:10px 0 0">🔒 Nur du siehst sie. Sie erscheinen auch in deinem Logbuch-Verlauf.</p><p class="mxk-small" style="margin:6px 0 0">💡 Mit „Reaktions-Vorschlag“ schickst du den Text dieses einen Triggers an die KI (Claude). Das passiert nur, wenn du den Knopf drückst. Jeder Trigger bekommt einen Vorschlag.</p></div>';
}
// Reaktions-Vorschlag der KI für einen einzelnen Trigger (einmal pro Trigger, höchstens 5 pro Tag, Admin unbegrenzt)
add_action( 'wp_ajax_mxbo_tki', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! mxbo_t_ok() ) { wp_send_json_error(); }
	$p = explode( '|', (string) wp_unslash( $_POST['tid'] ?? '' ) ); $d = preg_replace( '/[^0-9-]/', '', $p[0] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', $p[1] ?? '' );
	$e = mxtb_eintraege(); $ix = -1;
	foreach ( (array) ( $e[ $d ]['trig'] ?? array() ) as $i => $t ) { if ( is_array( $t ) && mxbo_t_id( $d, $t + array( 'z' => '', 'was' => '', 're' => '', 'da' => '' ) ) === $id ) { $ix = $i; break; } }
	if ( $ix < 0 ) { wp_send_json_error( 'Diesen Trigger finde ich nicht mehr.' ); }
	$t = $e[ $d ]['trig'][ $ix ] + array( 'z' => '', 'a' => array(), 'was' => '', 're' => '', 'da' => '', 'st' => 0, 'asp' => '', 'wu' => '' );
	if ( ! empty( $t['ki']['du'] ) ) { wp_send_json_success( array( 'html' => mxbo_t_liste_html( $uid ), 'aus' => mxbo_t_aus_html( $uid ) ) ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
	$heute = wp_date( 'Y-m-d' ); $lim = get_user_meta( $uid, 'mxbo_ki_tag', true ); $lim = is_array( $lim ) ? $lim : array(); $n = (int) ( $lim[ $heute ] ?? 0 );
	if ( $n >= 5 && ! user_can( $uid, 'manage_options' ) ) { wp_send_json_error( 'Für heute reichen die Vorschläge (5 pro Tag). Morgen geht es weiter.' ); }
	$txt = "Was hat getriggert: " . $t['was'] . "\n" . ( $t['a'] ? 'Auslöser: ' . implode( ', ', (array) $t['a'] ) . "\n" : '' ) . ( '' !== $t['re'] ? 'Meine Reaktion: ' . $t['re'] . "\n" : '' ) . ( '' !== $t['da'] ? 'Darunter lag: ' . $t['da'] . "\n" : '' ) . ( '' !== (string) $t['asp'] ? 'Reagiert hat der Aspekt: ' . $t['asp'] . "\n" : '' ) . ( ! empty( $t['st'] ) ? 'Stärke: ' . (int) $t['st'] . ' von 5' : '' );
	$sys = "Du hilfst einer Person, die ihr Bewusstsein erforscht (Aspekte, Beobachter, wahres Selbst). Sie hat einen Trigger eingetragen. " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'kurz' ) : '' ) . "Schreibe genau zwei Zeilen auf Deutsch, per Du, warm und konkret, jeweils ein Satz mit höchstens 40 Wörtern. Format exakt:\n"
		. "DEINE SICHT: <ein Satz: was in dieser Situation aus Sicht der Person (und des Aspekts, in dem sie war, falls genannt) eine gute, machbare Reaktion gewesen wäre>\n"
		. "WAHRES SELBST: <ein Satz: was das wahre Selbst, also ruhig, klar, liebevoll und aus dem Beobachter heraus, in dieser Situation gesagt oder getan hätte>\n"
		. "Stütze dich nur auf die Angaben und erfinde nichts. Keine Warnhinweise, keine Diagnosen, keine Fragen, kein weiterer Text.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $txt ) ), 400, 'trigger' );
	if ( ! $ok ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.' ); }
	$du = ''; $ws = ''; if ( preg_match( '/DEINE SICHT:\s*(.+)/u', (string) $out, $m ) ) { $du = trim( $m[1] ); } if ( preg_match( '/WAHRES SELBST:\s*(.+)/u', (string) $out, $m ) ) { $ws = trim( $m[1] ); }
	if ( '' === $du || '' === $ws ) { wp_send_json_error( 'Der Vorschlag kam nicht richtig an. Bitte versuche es gleich noch einmal.' ); }
	// Wichtig: die KI braucht lange. Darum Einträge JETZT frisch laden, sonst überschreibt der alte Stand alles, was inzwischen eingetragen wurde
	$e = mxtb_eintraege(); $ix = -1;
	foreach ( (array) ( $e[ $d ]['trig'] ?? array() ) as $i => $t2 ) { if ( is_array( $t2 ) && mxbo_t_id( $d, $t2 + array( 'z' => '', 'was' => '', 're' => '', 'da' => '' ) ) === $id ) { $ix = $i; break; } }
	if ( $ix < 0 ) { wp_send_json_error( 'Diesen Trigger finde ich nicht mehr.' ); }
	$e[ $d ]['trig'][ $ix ]['ki'] = array( 'du' => mxbo_kurz( $du, 400 ), 'ws' => mxbo_kurz( $ws, 400 ), 'ts' => time() ); mxtb_eintraege_save( $e );
	$lim[ $heute ] = $n + 1; update_user_meta( $uid, 'mxbo_ki_tag', array_slice( $lim, -7, 7, true ) );
	wp_send_json_success( array( 'html' => mxbo_t_liste_html( $uid ), 'aus' => mxbo_t_aus_html( $uid ) ) );
} );
// Einmalig: Trigger vom 01.11.2026 mit Aspekt bekommen nachtraeglich ihren Aspektwechsel
add_action( 'wp', function () {
	$uid = get_current_user_id(); if ( ! $uid || get_user_meta( $uid, 'mxbo_t_nach_20261101', true ) ) { return; }
	if ( ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxtb_eintraege_save' ) || ! function_exists( 'mxbo_t_ok' ) || ! mxbo_t_ok() ) { return; }
	update_user_meta( $uid, 'mxbo_t_nach_20261101', 1 );
	$e = mxtb_eintraege(); $d = '2026-11-01'; if ( empty( $e[ $d ]['trig'] ) || ! is_array( $e[ $d ]['trig'] ) ) { return; }
	$geaendert = false;
	foreach ( $e[ $d ]['trig'] as $i => $t ) {
		if ( ! is_array( $t ) || '' === trim( (string) ( $t['asp'] ?? '' ) ) || ! empty( $t['aid'] ) ) { continue; }
		mxbo_t_asp_sync( $uid, $t, $d ); if ( ! empty( $t['aid'] ) ) { $e[ $d ]['trig'][ $i ] = $t; $geaendert = true; }
	}
	if ( $geaendert ) { mxtb_eintraege_save( $e ); }
}, 20 );
add_action( 'wp_ajax_mxbo_tsave', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! mxbo_t_ok() ) { wp_send_json_error(); }
	$p = explode( '|', (string) wp_unslash( $_POST['tid'] ?? '' ) ); $d = preg_replace( '/[^0-9-]/', '', $p[0] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', $p[1] ?? '' );
	$T = function ( $k, $n = 600 ) { return mxbo_kurz( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), $n ); };
	$was = $T( 'tw' ); $re = $T( 'tr' ); $da = $T( 'tu' ); $wu = $T( 'tx' ); $a = $T( 'ta', 300 ); $al = mxbo_sit_teile( $a ); if ( function_exists( 'mxtp_liste_sauber' ) ) { $al = mxtp_liste_sauber( 'tr_ausl', $al, 12 ); } $asp = $T( 'tp', 200 ); $st = $T( 'ts', 1 );
	if ( '' === $was && '' === $re ) { wp_send_json_error( 'Bitte schreibe auf, was dich getriggert hat.' ); }
	// Tag: bei ungueltiger Eingabe bleibt der alte Tag
	$nd = preg_replace( '/[^0-9-]/', '', $T( 'td', 10 ) ); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $nd ) || $nd > wp_date( 'Y-m-d' ) || $nd < wp_date( 'Y-m-d', time() - 400 * DAY_IN_SECONDS ) ) { $nd = $d; }
	$zr = $T( 'tz', 5 );
	if ( $al ) { $s = mxtb_set(); $opt = mxbo_t_optionen(); $nw = array_diff( $al, $opt ); if ( $nw ) { mxtb_liste_erweitern( $s, 'tr_ausl', $opt, array_values( $nw ) ); mxtb_set_save( $s ); } }
	$nach_z = function ( $l ) { usort( $l, function ( $x, $y ) { return strcmp( str_pad( (string) ( $x['z'] ?? '' ), 5, '0', STR_PAD_LEFT ), str_pad( (string) ( $y['z'] ?? '' ), 5, '0', STR_PAD_LEFT ) ); } ); return array_slice( $l, 0, 20 ); };
	$e = mxtb_eintraege();
	foreach ( (array) ( $e[ $d ]['trig'] ?? array() ) as $i => $t ) {
		if ( is_array( $t ) && mxbo_t_id( $d, $t + array( 'z' => '', 'was' => '', 're' => '', 'da' => '' ) ) === $id ) {
			$neu = array( 'was' => $was, 're' => $re, 'da' => $da, 'wu' => $wu, 'a' => $al, 'asp' => $asp, 'st' => in_array( $st, array( '1', '2', '3', '4', '5' ), true ) ? (int) $st : 0 );
			if ( '' === $zr || preg_match( '/^\d{1,2}:\d{2}$/', $zr ) ) { $neu['z'] = $zr; }
			$t2 = $neu + $t;
			mxbo_t_asp_sync( $uid, $t2, $nd, ( $nd !== $d ) ? null : (string) ( $t['asp'] ?? '' ) ); // Tag geaendert: Aspektwechsel immer am neuen Tag nachtragen
			if ( $nd !== $d ) {
				unset( $e[ $d ]['trig'][ $i ] ); $rest = array_values( (array) $e[ $d ]['trig'] );
				if ( $rest ) { $e[ $d ]['trig'] = $rest; } else { unset( $e[ $d ]['trig'] ); if ( empty( $e[ $d ]['st'] ) && empty( $e[ $d ]['en'] ) && '' === (string) ( $e[ $d ]['tx'] ?? '' ) && empty( $e[ $d ]['f'] ) ) { unset( $e[ $d ] ); } }
				if ( ! isset( $e[ $nd ] ) ) { $e[ $nd ] = array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array(), 'ts' => current_time( 'timestamp' ) ); }
				$l = (array) ( $e[ $nd ]['trig'] ?? array() ); $l[] = $t2; $e[ $nd ]['trig'] = $nach_z( $l );
			} else {
				$e[ $d ]['trig'][ $i ] = $t2; $e[ $d ]['trig'] = $nach_z( array_values( (array) $e[ $d ]['trig'] ) );
			}
			mxtb_eintraege_save( $e ); break;
		}
	}
	wp_send_json_success( array( 'html' => mxbo_t_liste_html( $uid ), 'aus' => mxbo_t_aus_html( $uid ) ) );
} );
foreach ( array( 'tadd', 'tdel' ) as $mxbo_a ) {
	add_action( 'wp_ajax_mxbo_' . $mxbo_a, function () use ( $mxbo_a ) {
		check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! mxbo_t_ok() ) { wp_send_json_error(); }
		$T = function ( $k, $n ) { return mxbo_kurz( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), $n ); };
		$e = mxtb_eintraege(); $tid_neu = '';
		if ( 'tdel' === $mxbo_a ) {
			$p = explode( '|', (string) wp_unslash( $_POST['tid'] ?? '' ) ); $d = preg_replace( '/[^0-9-]/', '', $p[0] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', $p[1] ?? '' );
			foreach ( (array) ( $e[ $d ]['trig'] ?? array() ) as $t0 ) { if ( is_array( $t0 ) && ! empty( $t0['aid'] ) && mxbo_t_id( $d, $t0 + array( 'z' => '', 'was' => '', 're' => '', 'da' => '' ) ) === $id ) { $t0['asp'] = ''; mxbo_t_asp_sync( $uid, $t0, $d ); } }
			if ( isset( $e[ $d ]['trig'] ) ) { $n = array(); foreach ( $e[ $d ]['trig'] as $t ) { if ( mxbo_t_id( $d, $t + array( 'z' => '', 'was' => '', 're' => '', 'da' => '' ) ) !== $id ) { $n[] = $t; } } if ( $n ) { $e[ $d ]['trig'] = $n; } else { unset( $e[ $d ]['trig'] ); if ( empty( $e[ $d ]['st'] ) && empty( $e[ $d ]['en'] ) && '' === (string) ( $e[ $d ]['tx'] ?? '' ) && empty( $e[ $d ]['f'] ) ) { unset( $e[ $d ] ); } } mxtb_eintraege_save( $e ); }
		} else {
			$r = mxbo_t_speichern( $uid, $T( 'td', 10 ), $T( 'tz', 5 ), $T( 'tw', 600 ), $T( 'ta', 300 ), $T( 'tr', 600 ), $T( 'tu', 600 ), $T( 'tp', 200 ), $T( 'ts', 1 ), $T( 'tx', 600 ) );
			if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
			$tid_neu = $r[1];
		}
		wp_send_json_success( array( 'html' => mxbo_t_liste_html( $uid ), 'aus' => mxbo_t_aus_html( $uid ) , 'tid' => $tid_neu ) );
	} );
}

// Haelt jeden Reiter-Inhalt in sich geschlossen: ueberzaehlige </div> entfernen, fehlende ergaenzen (Scripts bleiben unberuehrt)
function mxbo_bal( $html ) {
	$teile = preg_split( '#(<script\b.*?</script>)#is', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE ); $tiefe = 0; $o = '';
	foreach ( $teile as $i => $t ) {
		if ( 1 === $i % 2 ) { $o .= $t; continue; }
		$o .= preg_replace_callback( '#<div\b[^>]*>|</div\s*>#i', function ( $m ) use ( &$tiefe ) { if ( '/' === $m[0][1] ) { if ( $tiefe <= 0 ) { return ''; } $tiefe--; return $m[0]; } $tiefe++; return $m[0]; }, $t );
	}
	return $o . str_repeat( '</div>', max( 0, $tiefe ) );
}
function mxbo_html() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$js = '<script>(function(){var R=document.getElementById("mxbo");if(!R||R.getAttribute("data-js"))return;R.setAttribute("data-js","1");var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxbo' ) ) . ';'
		. 'function ss(k,v){try{if(v===undefined)return sessionStorage.getItem(k);sessionStorage.setItem(k,v)}catch(e){}return null}'
		. 'function tab(n){if(!R.querySelector(".mxbo-pane[data-t=\""+n+"\"]"))n="aspekte";R.querySelectorAll(".mxbo-nav button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-t")===n)});R.querySelectorAll(".mxbo-pane").forEach(function(p){p.classList.toggle("on",p.getAttribute("data-t")===n)});ss("mxbo_tab",n)}'
		. 'function sub(p,s){p.querySelectorAll(".mxbo-sub button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-s")===s)});p.querySelectorAll(".mxbo-sp").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-s")===s)});ss("mxbo_sub_"+p.getAttribute("data-t"),s)}'
		. 'R.querySelector(".mxbo-nav").addEventListener("click",function(e){var b=e.target.closest("button[data-t]");if(b)tab(b.getAttribute("data-t"))});'
		. 'R.querySelectorAll(".mxbo-pane").forEach(function(p){if(!p.querySelector(".mxbo-sub"))return;p.querySelector(".mxbo-sub").addEventListener("click",function(e){var b=e.target.closest("button[data-s]");if(b)sub(p,b.getAttribute("data-s"))});sub(p,(function(){var v=ss("mxbo_sub_"+p.getAttribute("data-t"));return v&&p.querySelector(".mxbo-sub button[data-s=\""+v+"\"]")?v:"eintragen"})())});'
		. 'var qt="";try{qt=new URLSearchParams(location.search).get("tab")||""}catch(e){}tab(qt||ss("mxbo_tab")||"aspekte");'
		. 'R.addEventListener("click",function(e){var ch=e.target.closest(".mxbo-chg");if(!ch)return;e.preventDefault();var sw=document.getElementById("mxbo-sa-w");if(sw)sw.style.display=sw.style.display==="block"?"none":"block"});'
		. 'R.addEventListener("click",function(e){var sb=e.target.closest(".mxbo-sk button");if(!sb)return;sb.classList.toggle("on");var bx=sb.closest(".mxbo-sk"),hd=bx.querySelector("input[type=hidden]"),v=[];bx.querySelectorAll("button.on").forEach(function(x){v.push(x.getAttribute("data-v"))});hd.value=v.join(" · ");var dt=bx.closest("details"),tt=dt?dt.querySelector(".mxbo-ddt"):null;if(tt)tt.textContent=v.length?v.join(", "):"Auswählen …"});var sel={};R.addEventListener("click",function(e){var b=e.target.closest(".mxbo-chips button");if(!b)return;var c=b.parentNode,on=b.classList.contains("on");c.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});sel[c.id]="";if(!on){b.classList.add("on");sel[c.id]=b.getAttribute("data-w");}});'
		. 'function put(id,h){var el=document.getElementById(id);if(el)el.innerHTML=h}'
		. 'function send(f){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("n",N);return fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){put("mxbo-heute-a",j.data.ha);put("mxbo-heute-s",j.data.hs);if(j.data.hi!==undefined)put("mxer-hist-s",j.data.hi);put("mxbo-aus-a",j.data.aa);put("mxbo-aus-s",j.data.as);if(j.data.hk!==undefined)put("mxbo-hk",j.data.hk);if(j.data.vl!==undefined)put("mxbo-vl-a",j.data.vl);if(j.data.tl!==undefined){put("mxbo-t-liste",j.data.tl);put("mxbo-t-aus",j.data.tau)}return true}mxDlg.msg(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.");return false}).catch(function(){mxDlg.msg("Keine Verbindung. Bitte versuche es gleich noch einmal.");return false})}'
		. 'function skClr(){R.querySelectorAll(".mxbo-sk button.on").forEach(function(x){x.classList.remove("on")});R.querySelectorAll(".mxbo-sk input[type=hidden]").forEach(function(x){x.value=""});R.querySelectorAll(".mxbo-dd .mxbo-ddt").forEach(function(x){x.textContent="Auswählen …"})}function clr(){skClr();var ar2=document.getElementById("mxbo-art2");if(ar2)ar2.querySelectorAll("button.on").forEach(function(x){x.classList.remove("on")});var tg2=document.getElementById("mxbo-trg");if(tg2){tg2.style.display="none";tg2.querySelectorAll("input,textarea,select").forEach(function(x){if(x.type!=="hidden")x.value=""})}var oas=document.getElementById("mxbo-oa");if(oas)oas.value="";var oam=document.getElementById("mxbo-oa-m");if(oam)oam.textContent="";R.querySelectorAll(".mxbo-chips button.on").forEach(function(x){x.classList.remove("on")});sel={};var a=document.getElementById("mxbo-eigen");if(a)a.value="";var se2=document.getElementById("mxbo-sit-a-e");if(se2)se2.value="";R.querySelectorAll(".mxbo-sel").forEach(function(x){x.value=""});var n=document.getElementById("mxbo-notiz");if(n)n.value="";if(window.mxRsClr)window.mxRsClr()}'
		. 'R.addEventListener("click",function(e){var ab=e.target.closest("#mxbo-art2 button");if(ab){e.preventDefault();var on=ab.classList.contains("on");ab.parentNode.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});if(!on)ab.classList.add("on");var tg=document.getElementById("mxbo-trg");if(tg)tg.style.display=!on&&ab.getAttribute("data-art")==="ausgeloest"?"block":"none";return}});'
		. 'R.addEventListener("click",function(e){var g=e.target.closest(".mxbo-go");if(g&&!g.getAttribute("data-act")){e.preventDefault();var k=g.getAttribute("data-k"),w="",t="",o="";if(k==="a"){var eg=document.getElementById("mxbo-eigen");var as=document.getElementById("mxbo-asp");w=(eg&&eg.value.trim())||(as?as.value:"");var so=document.getElementById("mxbo-sit-a"),se=document.getElementById("mxbo-sit-a-e");o=[(so?so.value:""),(se?se.value.trim():"")].filter(Boolean).join(" · ");var bt0=document.getElementById("mxbo-priv-a");t=bt0?bt0.value.trim():"";var tc0=document.getElementById("mxbo-teil-c");var teil=!!(tc0&&tc0.checked&&t)}else{var ws=document.getElementById("mxbo-chips-s");w=ws?ws.value:"";var nt=document.getElementById("mxbo-notiz");t=nt?nt.value.trim():""}var q2=function(i){var el=document.getElementById(i);return el?el.value:""},f={action:"mxbo_add",k:k,w:w,t:t,o:o};if(k==="a"){var oa=document.getElementById("mxbo-oa");if(oa&&oa.value&&eg&&eg.value.trim())f.oa=oa.value;var da=q2("mxbo-wann-a-d");if(da){f.d=da}var ar=document.querySelector("#mxbo-art2 button.on");if(ar){f.art=ar.getAttribute("data-art");if(f.art==="ausgeloest"){f.tw=q2("mxbo-t-was").trim();f.ta=[q2("mxbo-t-a"),q2("mxbo-t-ae").trim()].filter(Boolean).join(" · ");f.tr=q2("mxbo-t-re").trim();f.tu=q2("mxbo-t-da").trim();f.ts=q2("mxbo-t-s");f.tx=q2("mxbo-t-wu").trim()}}}if(k!=="a"){f.d=q2("mxbo-wann-d");f.z=q2("mxbo-wann-z");var shc=document.getElementById("mxbo-teil-c");if(shc&&shc.checked){f.sh="1";var an=document.querySelector("input[name=mxbo-teil-n]:checked");f.an=an?an.value:"0"}}g.disabled=true;send(f).then(function(ok){g.disabled=false;if(ok){if(typeof teil!=="undefined"&&teil){ax({action:"mxbo_teilen",g:"a",t:t},function(r){var m=document.getElementById("mxbo-tm-a");if(m)m.innerHTML="✅ Gespeichert und veröffentlicht. <a href=\""+r.url+"\">Im Austausch ansehen</a>"})}clr();["mxbo-wann-d","mxbo-wann-z"].forEach(function(i){var el=document.getElementById(i);if(el)el.value=""});var wad=document.getElementById("mxbo-wann-a-d");if(wad)wad.value=wad.defaultValue;var sc=document.getElementById("mxbo-teil-c");if(sc){sc.checked=false;var bx=document.getElementById("mxbo-teil-b");if(bx)bx.hidden=true}var q=g.textContent;g.textContent="✅ Eingetragen";setTimeout(function(){g.textContent=q},1400)}});return}'
		. 'var d=e.target.closest(".x[data-id]");if(d){e.preventDefault();mxDlg.ask("Diesen Eintrag löschen?","Löschen",function(){send({action:"mxbo_del",id:d.getAttribute("data-id")})})}});'
		. 'function ax(f,cb){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("n",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{mxDlg.msg(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.")}}).catch(function(){mxDlg.msg("Keine Verbindung. Bitte versuche es gleich noch einmal.")})}'
		. 'function jz(d){put("mxbo-jetzt",d.html);if(d.hk!==undefined)put("mxbo-hk",d.hk);if(d.vl!==undefined)put("mxbo-vl-a",d.vl)}'
		. 'R.addEventListener("click",function(e){var nx=e.target.closest(".nx[data-nid]");if(nx){e.preventDefault();mxDlg.ask("Diese Notiz löschen?","Löschen",function(){ax({action:"mxbo_ndel",id:nx.getAttribute("data-nid")},function(d){put("mxbo-nl-"+d.g,d.html);if(d.vl!==undefined)put("mxbo-vl-a",d.vl)})});return}var b=e.target.closest("[data-act]");if(!b)return;e.preventDefault();var a=b.getAttribute("data-act"),g=b.getAttribute("data-g"),v;'
		. 'if(a==="aus"){e.preventDefault();if(b.disabled)return;ax({action:"mxbo_aus",p:b.getAttribute("data-p"),o:b.getAttribute("data-o")},function(d){put("mxbo-aus-in",d.html)});return}'
		. 'if(a==="gki"){e.preventDefault();var gt=V("mxbo-g-t"),gm=document.getElementById("mxbo-g-m"),kt=document.getElementById("mxbo-g-kt"),kv=document.getElementById("mxbo-g-kv");if(!gt){if(gm)gm.textContent="Schreib zuerst deinen Glaubenssatz auf.";return}if(gm)gm.textContent="Die KI überlegt …";b.disabled=true;ax({action:"mxbo_gki",t:gt,th:V("mxbo-g-th-e")||V("mxbo-g-th"),w:V("mxbo-g-we")||V("mxbo-g-w"),nochmal:kt&&kt.textContent?"1":""},function(d){b.disabled=false;if(kt)kt.textContent=d.v;if(kv)kv.style.display="block";if(gm)gm.textContent=d.rest>0?"Noch "+d.rest+(d.rest===1?" Vorschlag":" Vorschläge")+" für diesen Satz.":"Das war der letzte Vorschlag für diesen Satz."});return}'
		. 'if(a==="goavor"){e.preventDefault();var ge=document.getElementById("mxbo-g-we"),gnm=ge?ge.value.trim():"",gom=document.getElementById("mxbo-g-oam");if(!gnm){if(gom)gom.textContent="Trag zuerst oben deinen Unteraspekt ein.";return}if(gom)gom.textContent="Die KI überlegt …";b.disabled=true;ax({action:"mxbo_oavor",name:gnm},function(d){b.disabled=false;var gos=document.getElementById("mxbo-g-oa");if(d.oa&&gos){gos.value=d.oa;if(gom)gom.textContent="Vorschlag: "+d.oa+". Du kannst ihn ändern."}else if(gom){gom.textContent=d.msg||"Dazu passt kein Standardaspekt."}});return}'
		. 'if(a==="gedit"){e.preventDefault();var gn0=b.closest(".mxbo-not"),ge0=gn0?gn0.querySelector(".mxbo-gedit"):null;if(ge0)ge0.style.display=ge0.style.display==="block"?"none":"block";return}'
		. 'if(a==="gesave"){e.preventDefault();var gn1=b.closest(".mxbo-not"),o1={action:"mxbo_gedit",id:b.getAttribute("data-gid")};if(gn1)gn1.querySelectorAll(".mxbo-gedit [data-f]").forEach(function(f){o1[f.getAttribute("data-f")]=f.value});b.disabled=true;ax(o1,function(d){put("mxbo-g-liste",d.html)});return}'
		. 'if(a==="gnehmf"){e.preventDefault();var kt2=document.getElementById("mxbo-g-kt"),gn2=document.getElementById("mxbo-g-n");if(kt2&&gn2){gn2.value=kt2.textContent}return}'
		. 'if(a==="gnehm"){e.preventDefault();b.disabled=true;ax({action:"mxbo_gnehm",id:b.getAttribute("data-gid")},function(d){put("mxbo-g-liste",d.html)});return}'
		. 'if(a==="gkieb"){e.preventDefault();var gc=b.closest(".mxbo-not"),gm2=gc.querySelector(".mxbo-gem"),gv=gc.querySelector(".mxbo-gkv"),gk=gc.querySelector(".mxbo-gkt"),gq={action:"mxbo_gki",id:b.getAttribute("data-gid")};gc.querySelectorAll(".mxbo-gedit [data-f]").forEach(function(f){var q=f.getAttribute("data-f");if(q==="t"||q==="th"||q==="w")gq[q]=f.value});if(gm2)gm2.textContent="Die KI überlegt …";b.disabled=true;ax(gq,function(d){b.disabled=false;if(gk)gk.textContent=d.v;if(gv)gv.style.display="block";if(gm2)gm2.textContent=d.rest>0?"Noch "+d.rest+(d.rest===1?" Vorschlag":" Vorschläge")+" für diesen Satz.":"Das war der letzte Vorschlag für diesen Satz."});return}'
		. 'if(a==="gnehme"){e.preventDefault();var gc2=b.closest(".mxbo-not"),gt2=gc2.querySelector(".mxbo-gkt"),gnf=gc2.querySelector(".mxbo-gedit [data-f=neu]");if(gt2&&gnf)gnf.value=gt2.textContent;return}'
		. 'if(a==="startmini"){var me=document.getElementById("mxbo-sa-e"),ms=document.getElementById("mxbo-sa");var v2=(me&&me.value.trim())||(ms&&ms.value)||"";if(!v2){mxDlg.msg("Bitte wähle zuerst einen Aspekt aus.");return}ax({action:"mxbo_jetzt",w:v2},jz);return}'
		. 'if(a==="start"){var se1=document.getElementById("mxbo-eigen"),sa1=document.getElementById("mxbo-asp"),se0=document.getElementById("mxbo-j-start-e"),sa0=document.getElementById("mxbo-j-start");v=(se1&&se1.value.trim())||(sa1&&sa1.value)||(se0&&se0.value.trim())||(sa0&&sa0.value)||"";if(!v){mxDlg.msg("Bitte wähle zuerst einen Aspekt aus.");return}ax({action:"mxbo_jetzt",w:v},jz)}'
		. 'else if(a==="jedit"||a==="jcancel"){var se=document.getElementById("mxbo-j-set"),fo=document.getElementById("mxbo-j-form");if(se&&fo){se.style.display=a==="jedit"?"none":"";fo.style.display=a==="jedit"?"":"none"}}'
		. 'else if(a==="stop"){ax({action:"mxbo_jetzt",w:""},jz)}'
		. 'else if(a==="wechsel"){v=document.getElementById("mxbo-j-neu-e").value.trim()||document.getElementById("mxbo-j-neu").value;if(!v){mxDlg.msg("Bitte wähle den neuen Aspekt aus.");return}send({action:"mxbo_add",k:"a",w:v,t:"Vorher: "+b.getAttribute("data-w"),o:""}).then(function(ok){if(ok)ax({action:"mxbo_jetzt",w:v},jz)})}'
		. 'else if(a==="oavor"){var eg2=document.getElementById("mxbo-eigen"),nm=eg2?eg2.value.trim():"",om=document.getElementById("mxbo-oa-m");if(!nm){if(om)om.textContent="Trag zuerst oben deinen Unteraspekt ein.";return}if(om)om.textContent="Die KI überlegt …";b.disabled=true;ax({action:"mxbo_oavor",name:nm},function(d){b.disabled=false;var os=document.getElementById("mxbo-oa");if(d.oa&&os){os.value=d.oa;if(om)om.textContent="Vorschlag: "+d.oa+". Du kannst ihn ändern."}else if(om){om.textContent=d.msg||"Dazu passt kein Standardaspekt."}})}else if(a==="beob"){var bt=document.getElementById("mxbo-priv-a"),tc=document.getElementById("mxbo-teil-c"),tx=bt.value,m=document.getElementById("mxbo-tm-a");ax({action:"mxbo_nadd",g:"a",t:tx},function(d){bt.value="";put("mxbo-vl-a",d.vl);if(tc&&tc.checked){ax({action:"mxbo_teilen",g:"a",t:tx},function(r){if(m)m.innerHTML="✅ Gespeichert und veröffentlicht. <a href=\""+r.url+"\">Im Austausch ansehen</a>"});tc.checked=false}else if(m){m.textContent="✅ Gespeichert."}})}'
		. 'else if(a==="privat"){var pt=document.getElementById("mxbo-priv-"+g);ax({action:"mxbo_nadd",g:g,t:pt.value},function(d){pt.value="";put("mxbo-nl-"+g,d.html)})}'
		. 'else if(a==="teilen"){var tt=document.getElementById("mxbo-teil-"+g);ax({action:"mxbo_teilen",g:g,t:tt.value},function(d){tt.value="";var m=document.getElementById("mxbo-tm-"+g);if(m)m.innerHTML="✅ Veröffentlicht. <a href=\""+d.url+"\">Im Austausch ansehen</a>"})}'
		. '});'
		. 'document.addEventListener("input",function(e){var t=e.target;if(t&&t.id==="mxbo-eigen"){var w=document.getElementById("mxbo-oa-w");}});R.addEventListener("change",function(e){var g=e.target.closest(".mxbo-gth");if(g&&g.value)ax({action:"mxbo_gth",id:g.getAttribute("data-gid"),th:g.value},function(d){put("mxbo-g-liste",d.html)})});'
		. 'R.addEventListener("click",function(e){var gx=e.target.closest(".nx[data-gid]");if(gx){e.preventDefault();mxDlg.ask("Diesen Glaubenssatz löschen?","Löschen",function(){ax({action:"mxbo_gdel",id:gx.getAttribute("data-gid")},function(d){put("mxbo-g-liste",d.html)})});return}var b=e.target.closest("[data-act]");if(!b)return;var a=b.getAttribute("data-act");function V(i){var el=document.getElementById(i);return el?el.value.trim():""}function Z(l){l.forEach(function(i){var el=document.getElementById(i);if(el)el.value=""})}'
		. 'if(a==="gadd"){e.preventDefault();ax({action:"mxbo_gadd",th:V("mxbo-g-th-e")||V("mxbo-g-th"),t:V("mxbo-g-t"),w:V("mxbo-g-we")||V("mxbo-g-w"),q:V("mxbo-g-q-e")||V("mxbo-g-q"),s:V("mxbo-g-s"),neu:V("mxbo-g-n"),ki:(document.getElementById("mxbo-g-kt")||{}).textContent||"",oa:V("mxbo-g-oa")},function(d){var kv3=document.getElementById("mxbo-g-kv"),kt3=document.getElementById("mxbo-g-kt");if(kv3)kv3.style.display="none";if(kt3)kt3.textContent="";Z(["mxbo-g-th","mxbo-g-th-e","mxbo-g-t","mxbo-g-w","mxbo-g-we","mxbo-g-q","mxbo-g-q-e","mxbo-g-s","mxbo-g-n","mxbo-g-oa"]);var goam=document.getElementById("mxbo-g-oam");if(goam)goam.textContent="";put("mxbo-g-liste",d.html)})}'
		. 'else if(a==="gview"){e.preventDefault();var gv=b.getAttribute("data-v");document.querySelectorAll("#mxbo-g-liste .mxbo-gv").forEach(function(x){x.style.display=x.getAttribute("data-v")===gv?"":"none"});document.querySelectorAll("#mxbo-g-liste [data-act=gview]").forEach(function(x){var on=x.getAttribute("data-v")===gv;x.style.background=on?"":"#efe9ff";x.style.color=on?"":"#4b2fd0"})}'
		. 'else if(a==="gmore"){e.preventDefault();var th=b.getAttribute("data-th"),se=document.getElementById("mxbo-g-th"),te=document.getElementById("mxbo-g-th-e"),hit=false;if(se){for(var oi=0;oi<se.options.length;oi++){if(se.options[oi].value===th){se.value=th;hit=true}}}if(te)te.value=hit?"":th;var ta=document.getElementById("mxbo-g-t");if(ta){ta.scrollIntoView({behavior:"smooth",block:"center"});ta.focus()}}'
		. 'else if(a==="vadd"){e.preventDefault();ax({action:"mxbo_vadd",w:V("mxbo-v-we")||V("mxbo-v-w"),was:V("mxbo-v-was-e")||V("mxbo-v-was"),wann:[V("mxbo-v-wann"),V("mxbo-v-wann-e")].filter(Boolean).join(" · "),a1:V("mxbo-v-a1"),a2:V("mxbo-v-a2"),a3:V("mxbo-v-a3"),ang:V("mxbo-v-ang"),gef:V("mxbo-v-gef-e")||V("mxbo-v-gef")},function(d){Z(["mxbo-v-w","mxbo-v-we","mxbo-v-was","mxbo-v-was-e","mxbo-v-wann","mxbo-v-wann-e","mxbo-v-a1","mxbo-v-a2","mxbo-v-a3","mxbo-v-ang","mxbo-v-gef","mxbo-v-gef-e"]);put("mxbo-v-liste",d.html);skClr()})}'
		. 'else if(a==="vdel"){e.preventDefault();mxDlg.ask("Dieses Gespräch löschen?","Löschen",function(){ax({action:"mxbo_vdel",id:b.getAttribute("data-id")},function(d){put("mxbo-v-liste",d.html)})})}'
		. 'else if(a==="tedit"){e.preventDefault();var ec=b.closest(".mxbo-tc")||b.closest(".mxbo-not"),ed=ec?ec.querySelector(".mxbo-ted"):null;if(!ed)return;ed.style.display=ed.style.display==="none"?"block":"none"}'
		. 'else if(a==="tsave"){e.preventDefault();var ed2=b.closest(".mxbo-ted"),q=function(f){return ed2.querySelector("[data-f="+f+"]").value};ax({action:"mxbo_tsave",tid:b.getAttribute("data-tid"),td:q("d"),tz:q("z"),tw:q("was"),ta:[q("a"),q("ae")].filter(Boolean).join(" · "),tr:q("re"),tu:q("da"),tp:q("pe")||q("p"),ts:q("s"),tx:q("wu")},function(d){put("mxbo-t-liste",d.html);put("mxbo-t-aus",d.aus)})}'
		. 'else if(a==="tki"||a==="tueb"){e.preventDefault();var tid=b.getAttribute("data-tid");if(a==="tki"){b.disabled=true;b.textContent="Die KI überlegt …"}ax({action:"mxbo_"+a,tid:tid},function(d){put("mxbo-t-liste",d.html);put("mxbo-t-aus",d.aus)})}'
		. 'else if(a==="tadd"){e.preventDefault();ax({action:"mxbo_tadd",td:V("mxbo-t-d"),tz:V("mxbo-t-z"),tw:V("mxbo-t-was"),ta:[V("mxbo-t-a"),V("mxbo-t-ae")].filter(Boolean).join(" · "),tr:V("mxbo-t-re"),tu:V("mxbo-t-da"),tp:V("mxbo-t-pe")||V("mxbo-t-p"),ts:V("mxbo-t-s"),tx:V("mxbo-t-wu")},function(d){Z(["mxbo-t-was","mxbo-t-a","mxbo-t-ae","mxbo-t-re","mxbo-t-da","mxbo-t-p","mxbo-t-pe","mxbo-t-s","mxbo-t-wu"]);skClr();put("mxbo-t-liste",d.html);put("mxbo-t-aus",d.aus)})}'
		. '});'
		. 'R.addEventListener("click",function(e){var tx=e.target.closest(".nx[data-tid]");if(tx){e.preventDefault();mxDlg.ask("Diesen Trigger löschen?","Löschen",function(){ax({action:"mxbo_tdel",tid:tx.getAttribute("data-tid")},function(d){put("mxbo-t-liste",d.html);put("mxbo-t-aus",d.aus)})})}});'
		. '})();</script>';
	$sub6 = '<div class="mxbo-sub mxbo-sub6"><button type="button" data-s="eintragen">Eintragen</button><button type="button" data-s="glaub">Glaubenssätze</button><button type="button" data-s="fuehr">Integration</button></div>';
	$kt = function ( $id, $titel, $inhalt ) { return '<details class="mxbo-kt" id="' . $id . '"><summary><span class="ik">' . esc_html( strtok( $titel, ' ' ) ) . '</span><span class="tx">' . esc_html( trim( strstr( $titel, ' ' ) ) ) . '</span></summary><div class="mxbo-kt-in">' . $inhalt . '</div></details>'; };
	// Deep Dive aus Aspektarbeit: nur Gespräch und Protokoll, ohne Einleitung und Reiter (die Reiter bleiben im DOM, damit der Deep-Dive-Reiter aktiv wird)
	$solo = 'durchlauf' === ( $_GET['tab'] ?? '' ) ? '<style>.mxbo.mxbo-solo>h2,.mxbo.mxbo-solo>.mxbo-intro,.mxbo.mxbo-solo>.mxbo-nav{display:none!important}</style>' : '';
	return $solo . mxbo_css() . mxbo_dialog() . ( function_exists( 'mxse_css_js' ) ? mxse_css_js() : '' ) . '<div class="mxbo' . ( '' !== $solo ? ' mxbo-solo' : '' ) . '" id="mxbo"><h2>🎭 Beobachter</h2><div class="mxbo-intro"><b>Du willst die Matrix verlassen und die Macht über deine Realität zurückholen? Werde Schöpfer:in deiner Welt.</b> Das hier ist der erste Schritt: Wer sich selbst beobachtet, hört auf, nur Zuschauer des eigenen Lebens zu sein, und übernimmt die Regie.<span class="gs">⭐ Die Aspekte-Übung ist der Grundstein und das Wichtigste im ganzen Programm. Alles andere baut darauf auf.</span></div>'
		. '<div class="mxbo-nav" role="tablist"><button type="button" data-t="aspekte">🎭 Aspekte</button><button type="button" data-t="spruenge">🔀 Reality Switch</button><button type="button" data-t="wissen">📚 Wissen</button><button type="button" data-t="werkzeug">🛠️ Werkzeuge</button>' . apply_filters( 'mxbo_nav_extra', '', $uid ) . '</div>'
		. '<div class="mxbo-pane" data-t="aspekte">' . $sub6
		. '<div class="mxbo-sp" data-s="eintragen">' . mxbo_bal( mxbo_a_eintragen( $uid ) ) . '</div><div class="mxbo-sp" data-s="glaub">' . mxbo_bal( mxbo_glaub_pane( $uid ) ) . '</div><div class="mxbo-sp" data-s="fuehr">' . mxbo_bal( mxbo_fuehr_pane( $uid ) ) . '</div></div>'
		. '<div class="mxbo-pane" data-t="spruenge"><div class="mxbo-sp on" data-s="eintragen">' . mxbo_bal( mxbo_s_eintragen( $uid ) ) . '</div></div>'
		. '<div class="mxbo-pane" data-t="wissen">' . $kt( 'mxbo-wk-a', '🎭 Wissen: Aspekte', mxbo_bal( mxbo_a_wissen() ) ) . $kt( 'mxbo-wk-s', '🔀 Wissen: Reality Switch', mxbo_bal( mxbo_s_wissen() ) ) . '</div>'
		. '<div class="mxbo-pane" data-t="werkzeug">' . $kt( 'mxbo-wz-a', '🎭 Werkzeuge: Aspekte', mxbo_bal( mxbo_a_werkzeug() ) ) . $kt( 'mxbo-wz-s', '🔀 Werkzeuge: Reality Switch', mxbo_bal( mxbo_s_werkzeug() ) ) . '</div>'
		. '' . apply_filters( 'mxbo_panes_extra', '', $uid )
		. '<p class="mxk-small" style="text-align:center;margin:14px 0 4px">🔒 Deine Einträge sieht nur du. Nur was du selbst mit 🌍 teilst, sehen andere.</p></div>' . $js
	. '<script>(function(){var R=document.getElementById("mxbo");if(!R)return;R.querySelectorAll(".mxbo-pane").forEach(function(p){var D=p.querySelectorAll("details.mxbo-kt");if(!D.length)return;var row=document.createElement("div");row.className="mxbo-kts";var B=[],C=[];D.forEach(function(d){var sm=d.querySelector("summary"),b=document.createElement("button");b.type="button";b.className="mxbo-kb";b.innerHTML=sm.innerHTML;b.setAttribute("data-for",d.id);var c=document.createElement("div");c.className="mxbo-kc";c.id=d.id;var ci=d.querySelector(".mxbo-kt-in");while(ci&&ci.firstChild)c.appendChild(ci.firstChild);B.push(b);C.push(c);row.appendChild(b)});p.insertBefore(row,D[0]);C.forEach(function(c){p.insertBefore(c,D[0])});D.forEach(function(d){d.parentNode.removeChild(d)});B.forEach(function(b,i){b.addEventListener("click",function(){var an=C[i].classList.contains("on");B.forEach(function(x,k){x.classList.toggle("on",!an&&k===i);C[k].classList.toggle("on",!an&&k===i)})})})})})();</script>';
}


// ---------------------------------------------------------------------------
// Übersicht: vier Zähler zum Antippen (+1), ersetzt dort die Tageskarte
// ---------------------------------------------------------------------------
// Tagesziel für Aspektwechsel (a) und Reality Switch (s): 0 = kein Ziel. Einstellbar in Konto & Einstellungen, Zähler, Tagesziele.
function mxbo_ziel( $k, $uid = 0 ) { $z = (int) get_user_meta( $uid ?: get_current_user_id(), 'mxbo_ziel_' . ( 'a' === $k ? 'a' : 's' ), true ); return $z >= 1 && $z <= 99 ? $z : 0; }
function mxbo_uebersicht_html( $uid, $form = 'reihe' ) {
	if ( ! $uid ) { return ''; }
	static $fertig = false; $z = mxbo_zaehlen( mxbo_alle( $uid ), mxbo_tag( time() ), mxbo_tag( time() ) ); $arten = mxbo_arten();
	$kurz = array( 'a' => 'Aspekt&shy;wechsel', 's' => 'Reality Switch' );
	$h = '<div class="mxbo-st' . ( 'spalte' === $form ? ' mxbo-sp1' : '' ) . '">';
	foreach ( $kurz as $k => $nm ) { $a = $arten[ $k ]; $zk = 's' === $k ? 'rs' : $k; $h .= '<div class="mxbo-mt" role="button" tabindex="0" data-k="' . esc_attr( $k ) . '" data-z="' . esc_attr( $zk ) . '" aria-label="' . esc_attr( $a[1] . ' +1' ) . '"><span class="mi">' . $a[0] . '</span><span class="mz">' . (int) $z[ $zk ] . '</span><span class="mn">' . $nm . ( mxbo_ziel( $k, $uid ) ? ' · Ziel ' . mxbo_ziel( $k, $uid ) : '' ) . '</span><span class="pl" aria-hidden="true">+</span></div>'; }
	// Ruhepol steht jetzt unten in der Reihe der Kreise // Ruhepol: nimmt die zwei frei gewordenen Plätze ein
	$h .= '</div>';
	if ( $fertig ) { return $h; } $fertig = true;
	$css = '<style>@media(max-width:700px){body.mxapp-web:has(.mxco-zt) .mxbo-st:not(.mxbo-sp1),body:not(.mxapp):has(.mxco-zt) .mxbo-st:not(.mxbo-sp1){display:none!important}}.mxbo-st{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px;margin:12px 0 12px}.mxbo-st.mxbo-sp1{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;margin:0}.mxbo-sp1 .mxbo-mt{min-height:58px;padding:7px 2px 4px 6px}.mxbo-sp1 .mxbo-mt .mz{font-size:16px}.mxbo-sp1 .mxbo-mt .mn{font-size:10px;margin-top:2px}.mxbo-sp1 .mxbo-mt .pl{width:17px;height:17px;line-height:17px;font-size:13px;right:-2px;top:-6px}.mxtg-rs.mxbo-rs{display:flex!important;flex-direction:column;gap:8px}.mxtg-rs.mxbo-rs .mxtg-ch{flex:1 1 auto;height:auto!important}.mxbo-mt{position:relative;box-sizing:border-box;display:flex;flex-wrap:wrap;align-items:baseline;align-content:flex-start;gap:0 3px;min-height:74px;padding:9px 3px 6px 7px;border-radius:18px;background:#120c2e;border:1px solid rgba(255,255,255,.14);cursor:pointer;text-align:left;user-select:none;-webkit-tap-highlight-color:transparent;transition:transform .12s}.mxbo-mt:active{transform:scale(.95)}.mxbo-mt.ok{background:#2a1670}.mxbo-mt .mi{font-size:14px;line-height:1}.mxbo-mt .mz{font-size:17px;font-weight:800;color:#fff;line-height:1.1}.mxbo-mt .mn{flex-basis:100%;font-size:10.5px;color:#e6e1ff;line-height:1.15;margin-top:3px;hyphens:manual;overflow-wrap:normal;word-break:normal}.mxbo-mt .pl{position:absolute;right:-3px;top:-8px;width:20px;height:20px;border-radius:50%;background:#c9a13b;color:#1b1533;font-weight:700;font-size:15px;line-height:20px;text-align:center;box-shadow:0 1px 3px rgba(0,0,0,.35);pointer-events:none}.mxz-strip.mxz-all{grid-template-columns:none!important;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:4px!important}.mxz-all>*{min-width:0}.mxz-all .mxco-zt{min-height:52px;font-size:11px;padding:2px}.mxz-all .mxbo-mt{min-height:0;height:100%;padding:6px 2px 4px 5px;border-radius:12px;align-content:center}.mxz-all .mxbo-mt .mn{font-size:9.5px;margin-top:2px}.mxz-all .mxbo-mt .mz{font-size:16px}.mxz-all .mxbo-mt .pl{right:-2px;top:-6px;width:17px;height:17px;line-height:17px;font-size:13px}.mxz-all .mxz-mini a.mxz-ml{padding:6px 1px 4px!important}.mxz-all .mxz-mn{font-size:9.5px!important}</style>';
	$js = '<script>(function(){if(window.mxboUz)return;window.mxboUz=1;function mg(){var z=document.querySelector(".mxz-strip"),q=document.querySelector(".mxbo-st:not(.mxbo-sp1)");if(!z||!q||z.contains(q)||window.innerWidth<=860)return;while(q.firstChild){z.appendChild(q.firstChild)}q.remove();z.classList.add("mxz-all")}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",function(){setTimeout(mg,0)})}else{setTimeout(mg,0)}var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxbo' ) ) . ';function go(b){if(b.getAttribute("data-b"))return;b.setAttribute("data-b","1");var f=new FormData();f.append("action","mxbo_add");f.append("k",b.getAttribute("data-k"));f.append("w","");f.append("t","");f.append("o","");f.append("n",N);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){b.removeAttribute("data-b");if(j&&j.success&&j.data.z){document.querySelectorAll(".mxbo-mt").forEach(function(x){x.querySelector(".mz").textContent=j.data.z[x.getAttribute("data-z")||x.getAttribute("data-k")]});b.classList.add("ok");setTimeout(function(){b.classList.remove("ok")},700)}else{mxDlg.msg(j&&j.data?j.data:"Das hat leider nicht geklappt.")}}).catch(function(){b.removeAttribute("data-b");mxDlg.msg("Keine Verbindung.")})}document.addEventListener("click",function(e){var b=e.target.closest(".mxbo-mt");if(b){e.preventDefault();go(b)}});document.addEventListener("keydown",function(e){if(e.key!=="Enter"&&e.key!==" ")return;var b=e.target.closest&&e.target.closest(".mxbo-mt");if(b){e.preventDefault();go(b)}})})();</script>';
	return $css . $h . $js;
}


// ---------------------------------------------------------------------------
// Mein Fortschritt: Auswertung der Aspekte und Brüche (Heute, 7 Tage, Insgesamt)
// ---------------------------------------------------------------------------
function mxbo_fp_plus( $uid, $zr, $von, $heute, $in ) {
	$h = ''; $arten = mxbo_arten(); $inz = function ( $l ) use ( $von, $zr, $heute ) { return array_filter( $l, function ( $x ) use ( $von, $zr, $heute ) { $d = mxbo_tag( (int) ( $x['ts'] ?? 0 ) ); return ( '' === $von || $d >= $von ) && ( 'alle' === $zr || $d <= $heute ); } ); };
	$std = array_fill( 0, 24, 0 ); $na = 0; foreach ( $in as $x ) { if ( 'a' === $x['k'] ) { $std[ (int) wp_date( 'G', (int) $x['ts'] ) ]++; $na++; } }
	if ( $na >= 5 ) { $b = array_keys( $std, max( $std ) ); $h .= '<p class="mxbo-q">Die meisten Aspektwechsel bemerkst du gegen <b>' . (int) $b[0] . ' Uhr</b>.</p>'; }
	$gs = $inz( mxbo_liste_von( $uid, 'mxbo_gs' ) ); $nn = $inz( mxbo_liste_von( $uid, 'mxbo_n' ) ); $vv = $inz( mxbo_liste_von( $uid, 'mxbo_v' ) );
	$t = array(); if ( $gs ) { $t[] = count( $gs ) . ( 1 === count( $gs ) ? ' Glaubenssatz' : ' Glaubenssätze' ); } if ( $vv ) { $t[] = count( $vv ) . ( 1 === count( $vv ) ? ' Gespräch' : ' Gespräche' ) . ' mit Aspekten'; } if ( $nn ) { $t[] = count( $nn ) . ( 1 === count( $nn ) ? ' eigene Beobachtung' : ' eigene Beobachtungen' ); }
	if ( $t ) { $h .= '<p class="mxbo-q"><b>Notiert:</b> ' . esc_html( implode( ' · ', $t ) ) . '</p>'; }
	if ( 'alle' === $zr ) {
		if ( $gs ) { $ga = array(); foreach ( $gs as $x ) { $gm2 = isset( $gm2 ) ? $gm2 : ( is_array( get_user_meta( $uid, 'mxoa_map', true ) ) ? get_user_meta( $uid, 'mxoa_map', true ) : array() ); $k = '' !== ( $x['w'] ?? '' ) ? mxbo_ober( $x['w'], $gm2 ) : 'Ohne Aspekt'; $ga[ $k ] = ( $ga[ $k ] ?? 0 ) + 1; } arsort( $ga ); $h .= '<h4>Glaubenssätze nach Hauptaspekt</h4>' . mxbo_balken( array_slice( $ga, 0, 6, true ) ); }
		if ( $vv ) { $va = array(); foreach ( $vv as $x ) { $va[ $x['w'] ] = ( $va[ $x['w'] ] ?? 0 ) + 1; } arsort( $va ); $h .= '<h4>Gespräche: mit welchem Aspekt</h4>' . mxbo_balken( array_slice( $va, 0, 6, true ) ); }
		$bru = array_filter( $in, function ( $x ) { return 'a' !== $x['k']; } );
		if ( $bru ) { $h .= '<h4>Letzte Reality Switches</h4><ul class="mxbo-liste">'; $n = 0; foreach ( array_reverse( $bru ) as $x ) { if ( ++$n > 5 ) { break; } $a = $arten[ $x['k'] ]; $h .= '<li><span class="ic">' . $a[0] . '</span><span class="tx"><b>' . esc_html( $a[1] ) . '</b> · ' . esc_html( wp_date( 'j.n. H:i', (int) $x['ts'] ) ) . ( '' !== $x['w'] ? ' · ' . esc_html( $x['w'] ) : '' ) . '</span></li>'; } $h .= '</ul>'; }
	}
	return $h;
}
function mxbo_liste_von( $uid, $key ) { $n = get_user_meta( $uid, $key, true ); return is_array( $n ) ? $n : array(); }
function mxbo_fortschritt_html( $uid, $zr = 'heute' ) {
	$e = mxbo_alle( $uid ); $arten = mxbo_arten(); $heute = mxbo_tag( time() ); $t0 = strtotime( $heute . ' 12:00:00 UTC' );
	$von = 'heute' === $zr ? $heute : ( '7' === $zr ? gmdate( 'Y-m-d', $t0 - 6 * DAY_IN_SECONDS ) : '' );
	$z = mxbo_zaehlen( $e, $von, 'alle' === $zr ? '' : $heute );
	$titel = array( 'heute' => 'Beobachter heute', '7' => 'Beobachter, letzte 7 Tage', 'alle' => 'Beobachter insgesamt' );
	$h = mxbo_css() . '<div class="mxbo"><div class="mxk-card mxa-ber-sec"><h3>🎭 ' . esc_html( $titel[ $zr ] ) . '</h3><div class="mxbo-z" style="grid-template-columns:repeat(2,minmax(0,1fr))">';
	foreach ( $arten as $k => $a ) { $h .= '<div><i>' . $a[0] . '</i><b>' . (int) $z[ $k ] . '</b><span>' . esc_html( $a[1] ) . '</span></div>'; }
	$h .= '</div>';
	$in = array_filter( $e, function ( $x ) use ( $von, $zr, $heute ) { $d = mxbo_tag( $x['ts'] ); return ( '' === $von || $d >= $von ) && ( 'alle' === $zr || $d <= $heute ); } );
	if ( ! $in ) { return $h . '<p class="mxbo-q">In diesem Zeitraum ist noch nichts eingetragen.</p>' . mxbo_fp_plus( $uid, $zr, $von, $heute, array() ) . '</div></div>'; }
	if ( '7' === $zr ) {
		$h .= '<table class="mxbo-tab"><tr><th>Tag</th>'; foreach ( $arten as $a ) { $h .= '<th title="' . esc_attr( $a[1] ) . '">' . $a[0] . '</th>'; } $h .= '</tr>';
		for ( $i = 0; $i < 7; $i++ ) { $d = gmdate( 'Y-m-d', $t0 - $i * DAY_IN_SECONDS ); $zz = mxbo_zaehlen( $e, $d, $d ); $h .= '<tr><td>' . esc_html( 0 === $i ? 'Heute' : wp_date( 'D j.n.', strtotime( $d . ' 12:00:00 UTC' ) ) ) . '</td>'; foreach ( $arten as $k => $a ) { $h .= '<td>' . ( $zz[ $k ] ? '<b>' . (int) $zz[ $k ] . '</b>' : '·' ) . '</td>'; } $h .= '</tr>'; }
		$h .= '</table>';
	}
	$asp = array(); $sit = array(); $wie = array();
	foreach ( $in as $x ) {
		if ( 'a' === $x['k'] ) { if ( '' !== $x['w'] ) { $asp[ $x['w'] ] = ( $asp[ $x['w'] ] ?? 0 ) + 1; } foreach ( mxbo_sit_teile( $x['o'] ?? '' ) as $sq ) { $sit[ $sq ] = ( $sit[ $sq ] ?? 0 ) + 1; } }
		elseif ( '' !== $x['w'] ) { $wie[ $x['w'] ] = ( $wie[ $x['w'] ] ?? 0 ) + 1; }
	}
	arsort( $asp ); arsort( $sit ); arsort( $wie ); $n = 'heute' === $zr ? 8 : 6;
	if ( $asp ) { $h .= '<h4>Aspekte</h4>' . mxbo_balken( array_slice( $asp, 0, $n, true ) ); }
	if ( $sit ) { $h .= '<h4>Wo du wechselst</h4>' . mxbo_balken( array_slice( $sit, 0, $n, true ) ); }
	if ( $wie ) { $h .= '<h4>Reality Switch: worum es ging</h4>' . mxbo_balken( array_slice( $wie, 0, $n, true ) ); }
	if ( 'alle' === $zr ) { $tage = array(); foreach ( $in as $x ) { $tage[ mxbo_tag( $x['ts'] ) ] = 1; } $h .= '<p class="mxbo-q" style="margin-top:8px">An ' . count( $tage ) . ' ' . ( 1 === count( $tage ) ? 'Tag' : 'Tagen' ) . ' hast du beobachtet.</p>'; }
	return $h . mxbo_fp_plus( $uid, $zr, $von, $heute, $in ) . '</div></div>';
}

// Desktop: die vier Zähler oben auf jeder Unterseite (in der App nicht, dort ist kein Platz)
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' === $a || ! $uid || ( function_exists( 'mxa_ist_app' ) && mxa_ist_app() ) || ( function_exists( 'mxa_mobil' ) && mxa_mobil() ) ) { return $h; }
	return $h; // die Beobachter-Zähler stehen jetzt in der Zähler-Karte der Leiste (47-app.php)
}, 21, 2 );
// In das BaseCamp einhängen (Reiter/Kachel hinter dem Nachtlabor)
add_filter( 'mxco_tabs', function ( $t ) {
	$e = array( 'Beobachter', mxbo_url() ); $n = array();
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'nachtlabor' === $k ) { $n['beobachter'] = $e; } }
	return isset( $n['beobachter'] ) ? $n : $t + array( 'beobachter' => $e );
}, 25 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'beobachter' !== $ans ) { return $x; }
	// Neue Ansicht (modules/106-beobachter-neu.php), solange sie für die Person freigeschaltet ist; die bisherige bleibt mit ?alt=1 erreichbar
	if ( function_exists( 'mxbn_aktiv' ) && mxbn_aktiv() ) { return mxbn_html(); }
	return ( function_exists( 'mxbn_ok' ) && mxbn_ok() ? mxbn_alt_leiste() : '' ) . mxbo_html();
}, 10, 3 );
add_action( 'delete_user', function ( $uid ) { delete_user_meta( $uid, 'mxbo_e' ); } );
