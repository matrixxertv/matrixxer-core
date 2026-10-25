<?php
// Kurs-Umbau: legt aus den beiden alten Kursen einen neuen, aufgearbeiteten Kurs an (Werkzeuge → Kurs-Umbau).
// Die alten Kurse bleiben unveraendert. Texte, Videos und Audios werden kopiert, nicht verschoben.
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () { add_management_page( 'Kurs-Umbau', 'Kurs-Umbau', 'manage_options', 'mxku', 'mxku_seite' ); } );

function mxku_daten() {
	$f = MXC_DIR . 'data/kurs-neu.json';
	$d = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : null;
	return is_array( $d ) && ! empty( $d['bereiche'] ) ? $d : null;
}

function mxku_neu_id() {
	$p = get_posts( array( 'post_type' => 'mx_kurs', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_mxku_neu', 'meta_value' => '1', 'fields' => 'ids', 'suppress_filters' => true ) );
	return $p ? (int) $p[0] : 0;
}

function mxku_alte_kurse() {
	$map = array();
	foreach ( get_posts( array( 'post_type' => 'mx_kurs', 'post_status' => 'any', 'numberposts' => -1, 'suppress_filters' => true ) ) as $k ) {
		if ( get_post_meta( $k->ID, '_mxku_neu', true ) ) { continue; }
		if ( false !== stripos( $k->post_title, 'Online Campus' ) ) { $map['OC'] = $k->ID; }
		elseif ( false !== stripos( $k->post_title, 'Praxiskurs' ) ) { $map['PK'] = $k->ID; }
	}
	return $map;
}

// Lektionen eines Kurses in der Reihenfolge, die auch der Kurs-Export benutzt (1, 2, 3 ...)
function mxku_lektionen( $kurs ) {
	static $c = array();
	if ( isset( $c[ $kurs ] ) ) { return $c[ $kurs ]; }
	$l = get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxk_kurs', 'meta_value' => (int) $kurs, 'suppress_filters' => true ) );
	usort( $l, function ( $a, $b ) { $x = (int) get_post_meta( $a->ID, '_mxk_reihe', true ); $y = (int) get_post_meta( $b->ID, '_mxk_reihe', true ); return $x === $y ? $a->ID - $b->ID : $x - $y; } );
	return $c[ $kurs ] = array_values( $l );
}

function mxku_quelle( $ref, $kurse ) {
	list( $k, $n ) = array_pad( explode( ':', (string) $ref, 2 ), 2, 0 );
	if ( empty( $kurse[ $k ] ) ) { return null; }
	$l = mxku_lektionen( $kurse[ $k ] );
	return $l[ (int) $n - 1 ] ?? null;
}

function mxku_meta_von( $refs, $key, $kurse ) {
	foreach ( (array) $refs as $r ) {
		$p = mxku_quelle( $r, $kurse );
		if ( $p ) { $v = (string) get_post_meta( $p->ID, $key, true ); if ( '' !== $v ) { return $v; } }
	}
	return '';
}

function mxku_aufraeumen( $c, $ers = array() ) {
	$c = preg_replace( '#<(h[1-6]|p|div|span|strong|b)[^>]*>\s*(<[^>]+>\s*)*Probiere diese Lektion kostenlos aus\.?\s*(</[^>]+>\s*)*</\1>#iu', '', $c );
	$c = str_replace( 'Probiere diese Lektion kostenlos aus.', '', $c );
	$c = preg_replace( '/Shiva\s+Suraya|Shiva(?!\s+Tanz)/u', 'Nicki', $c );
	foreach ( (array) $ers as $e ) { $n = @preg_replace( $e[0], $e[1], $c ); if ( null !== $n ) { $c = $n; } }
	return trim( $c );
}


// Leere Absaetze und Mehrfach-Zeilenumbrueche entfernen (sie machen zu viel Weissraum)
function mxku_leer( $html ) {
	if ( '' === trim( $html ) ) { return $html; }
	$html = preg_replace( '#<p[^>]*>(?:\s|&nbsp;|&\#160;|\xC2\xA0|<br\s*/?>)*</p>#iu', '', $html );
	$html = preg_replace( '#(?:<br\s*/?>\s*){2,}#i', '<br />', $html );
	$html = preg_replace( '#(?:\xC2\xA0|&nbsp;)+\s*(<br\s*/?>)#iu', '$1', $html );
	return trim( preg_replace( "#\n{3,}#", "\n\n", $html ) );
}

function mxku_anlegen() {
	$d = mxku_daten(); $kurse = mxku_alte_kurse();
	$log = array();
	if ( ! $d ) { return array( 'fehler' => 'Die Datei mit dem neuen Kurs fehlt im Plugin.' ); }
	if ( empty( $kurse['OC'] ) || empty( $kurse['PK'] ) ) { return array( 'fehler' => 'Die alten Kurse wurden nicht gefunden (gesucht: Titel mit „Online Campus“ und „Praxiskurs“).' ); }
	$kid = wp_insert_post( array( 'post_type' => 'mx_kurs', 'post_status' => 'publish', 'post_title' => $d['kurs']['titel'] ?? 'Neuer Kurs', 'post_author' => get_current_user_id() ) );
	if ( ! $kid || is_wp_error( $kid ) ) { return array( 'fehler' => 'Der Kurs konnte nicht angelegt werden.' ); }
	update_post_meta( $kid, '_mxku_neu', '1' ); update_post_meta( $kid, '_mxk_zugang', 'kauf' ); update_post_meta( $kid, '_mxk_sprache', 'de' );
	$reihe = 0; $anz = 0;
	foreach ( $d['bereiche'] as $b ) {
		foreach ( $b['l'] as $l ) {
			$reihe++;
			$inhalt = '';
			if ( isset( $l['h'] ) ) { $inhalt = (string) $l['h']; }
			elseif ( ! empty( $l['q'] ) ) {
				$q = mxku_quelle( $l['q'], $kurse );
				if ( $q ) { $inhalt = mxku_aufraeumen( $q->post_content, $l['ers'] ?? array() ); } else { $log[] = '„' . $l['t'] . '“: Quelle ' . $l['q'] . ' nicht gefunden, Text bleibt leer.'; }
			}
			$vid = mxku_meta_von( $l['v'] ?? array(), '_mxk_video', $kurse );
			$aud = mxku_meta_von( $l['a'] ?? array(), '_mxk_audio', $kurse );
			$inhalt = mxku_leer( $inhalt );
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'mx_lektion', 'post_status' => 'publish', 'post_title' => $l['t'], 'post_content' => $inhalt, 'post_author' => get_current_user_id() ) ) );
			if ( ! $id || is_wp_error( $id ) ) { $log[] = '„' . $l['t'] . '“ konnte nicht angelegt werden.'; continue; }
			$anz++;
			$alt = ! empty( $l['q'] ) ? mxku_quelle( $l['q'], $kurse ) : null;
			if ( ! $alt ) { foreach ( (array) ( $l['v'] ?? array() ) as $r ) { $alt = mxku_quelle( $r, $kurse ); if ( $alt ) { break; } } }
			if ( $alt ) { update_post_meta( $id, '_mxku_alt', (int) $alt->ID ); }
			update_post_meta( $id, '_mxku_neu', '1' ); update_post_meta( $id, '_mxk_kurs', $kid ); update_post_meta( $id, '_mxk_abschnitt', $b['t'] );
			update_post_meta( $id, '_mxk_reihe', $reihe ); update_post_meta( $id, '_mxk_zugang', 'kauf' ); update_post_meta( $id, '_mxk_sprache', 'de' );
			if ( $vid ) { update_post_meta( $id, '_mxk_video', $vid ); }
			if ( $aud ) { update_post_meta( $id, '_mxk_audio', $aud ); }
			if ( '' === trim( wp_strip_all_tags( $inhalt ) ) && ! $vid && ! $aud ) { $log[] = '„' . $l['t'] . '“ hat weder Text noch Video noch Audio, bitte ergänzen.'; }
			elseif ( ! empty( $l['v'] ) && ! $vid && isset( $l['h'] ) && '' === $inhalt ) { $log[] = '„' . $l['t'] . '“: Video nicht gefunden.'; }
		}
	}
	return array( 'kurs' => $kid, 'anzahl' => $anz, 'log' => $log );
}

add_action( 'admin_post_mxku_los', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxku_los' );
	@set_time_limit( 120 );
	if ( ! empty( $_POST['neu'] ) ) {
		foreach ( get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_lektion' ), 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxku_neu', 'meta_value' => '1', 'fields' => 'ids', 'suppress_filters' => true ) ) as $i ) { wp_trash_post( $i ); }
	} elseif ( mxku_neu_id() ) { wp_safe_redirect( admin_url( 'tools.php?page=mxku' ) ); exit; }
	set_transient( 'mxku_ergebnis', mxku_anlegen(), 600 );
	wp_safe_redirect( admin_url( 'tools.php?page=mxku&fertig=1' ) ); exit;
} );


// ---- Zugaenge, Fortschritt und Produkte vom alten in den neuen Kurs uebernehmen ----
function mxku_nutzer( $kurs ) {
	global $wpdb;
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT user_id FROM ' . mxk_t( 'zugang' ) . ' WHERE kurs_id=%d', (int) $kurs ) ) );
}
function mxku_uebernehmen( $neu ) {
	global $wpdb; $kurse = mxku_alte_kurse(); $r = array( 'neu' => 0, 'schon' => 0, 'fort' => 0, 'produkte' => 0 );
	$haben = array_flip( mxku_nutzer( $neu ) );
	foreach ( array( 'OC', 'PK' ) as $k ) {
		if ( empty( $kurse[ $k ] ) ) { continue; }
		foreach ( mxku_nutzer( $kurse[ $k ] ) as $u ) {
			if ( isset( $haben[ $u ] ) ) { $r['schon']++; continue; }
			mxk_grant( $u, $neu, 'umbau:' . $k ); $haben[ $u ] = 1; $r['neu']++;
		}
	}
	// Fortschritt: alte Lektion → neue Lektion
	$map = array();
	foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxku_alt', 'suppress_filters' => true ) ) as $n ) {
		if ( (int) get_post_meta( $n->ID, '_mxk_kurs', true ) === (int) $neu ) { $map[ (int) get_post_meta( $n->ID, '_mxku_alt', true ) ][] = $n->ID; }
	}
	if ( $map && $kurse ) {
		$in = implode( ',', array_map( 'intval', array_values( $kurse ) ) );
		foreach ( (array) $wpdb->get_results( 'SELECT user_id, lektion_id FROM ' . mxk_t( 'fortschritt' ) . " WHERE kurs_id IN ($in)" ) as $row ) {
			foreach ( $map[ (int) $row->lektion_id ] ?? array() as $nid ) { mxk_set_done( (int) $row->user_id, $nid, true ); $r['fort']++; }
		}
	}
	// Produkte (Digistore/WooCommerce): neue Kaeufer bekommen den neuen Kurs
	$prod = (array) get_option( 'mxk_produkte', array() ); $alte = array_map( 'intval', array_values( $kurse ) );
	foreach ( $prod as $pid => $ks ) {
		$ks = array_map( 'intval', (array) $ks );
		if ( array_intersect( $ks, $alte ) ) { $prod[ $pid ] = array_values( array_unique( array_merge( array_diff( $ks, $alte ), array( (int) $neu ) ) ) ); $r['produkte']++; }
	}
	if ( $r['produkte'] ) { update_option( 'mxk_produkte', $prod, false ); }
	return $r;
}
function mxku_pruefung() {
	$kurse = mxku_alte_kurse(); $alte = array_map( 'intval', array_values( $kurse ) ); $x = array();
	foreach ( (array) get_option( 'mxk_produkte', array() ) as $pid => $ks ) { if ( array_intersect( array_map( 'intval', (array) $ks ), $alte ) ) { $x[] = 'Produkt ' . (int) $pid . ' gibt noch Zugang zu einem alten Kurs (Produkte → Zugang).'; } }
	$opts = array( 'mxu_kurs' );
	if ( function_exists( 'mxu_reihen' ) ) { foreach ( array_keys( mxu_reihen() ) as $k ) { $opts[] = 'mxu_kurs_' . $k; } }
	foreach ( $opts as $o ) {
		if ( in_array( (int) get_option( $o, 0 ), $alte, true ) ) { $x[] = 'Portal-Einstellung „' . $o . '“ zeigt noch auf einen alten Kurs (Wochen → Übungsreihen: Einstellungen). Bitte auf den neuen Kurs oder einen anderen Zugang stellen, sonst verlieren Portal-Mitglieder den Zugang, wenn der alte Kurs gelöscht wird.'; }
	}
	return $x;
}
add_action( 'admin_post_mxku_zug', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxku_zug' );
	@set_time_limit( 180 );
	$id = mxku_neu_id();
	set_transient( 'mxku_ergebnis2', $id ? mxku_uebernehmen( $id ) : array( 'fehler' => 'Der neue Kurs ist noch nicht angelegt.' ), 600 );
	wp_safe_redirect( admin_url( 'tools.php?page=mxku&zug=1' ) ); exit;
} );

function mxku_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>Kurs-Umbau</h1>';
	$d = mxku_daten();
	if ( ! $d ) { echo '<p>Die Datei mit dem neuen Kurs fehlt im Plugin.</p></div>'; return; }
	$res = ! empty( $_GET['fertig'] ) ? get_transient( 'mxku_ergebnis' ) : null;
	if ( is_array( $res ) ) {
		if ( ! empty( $res['fehler'] ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $res['fehler'] ) . '</p></div>'; }
		else {
			echo '<div class="notice notice-success"><p><b>Der neue Kurs ist angelegt:</b> ' . (int) $res['anzahl'] . ' Lektionen. <a href="' . esc_url( get_edit_post_link( $res['kurs'] ) ) . '">Kurs öffnen</a></p></div>';
			if ( $res['log'] ) { echo '<div class="notice notice-warning"><p><b>Bitte prüfen:</b></p><ul style="list-style:disc;margin-left:22px">'; foreach ( $res['log'] as $x ) { echo '<li>' . esc_html( $x ) . '</li>'; } echo '</ul></div>'; }
		}
	}
	echo '<p>Aus dem Online Campus und dem Praxiskurs wird ein neuer, aufgearbeiteter Kurs. Die alten Kurse bleiben unverändert. Texte, Videos und Audios werden kopiert. Der neue Kurs ist gesperrt, ihn sehen nur Admins und Mitglieder mit Zugang.</p>';
	echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>Bereich</th><th>Lektionen</th></tr></thead><tbody>';
	foreach ( $d['bereiche'] as $b ) { echo '<tr><td>' . esc_html( $b['t'] ) . '</td><td>' . count( $b['l'] ) . '</td></tr>'; }
	echo '</tbody></table>';
	$id = mxku_neu_id();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:16px"><input type="hidden" name="action" value="mxku_los">' . wp_nonce_field( 'mxku_los', '_wpnonce', true, false );
	if ( $id ) {
		echo '<p>Der neue Kurs ist schon angelegt: <a href="' . esc_url( get_edit_post_link( $id ) ) . '">Kurs öffnen</a>.</p>';
		echo '<p>Wenn du ihn neu anlegen willst, wird der bisherige neue Kurs in den Papierkorb gelegt (die alten Kurse nicht). Änderungen, die du am neuen Kurs gemacht hast, gehen dabei verloren.</p><input type="hidden" name="neu" value="1"><button class="button button-primary" onclick="return confirm(\'Neuen Kurs wirklich neu anlegen? Deine Änderungen daran gehen verloren.\')">Neu anlegen</button>';
	} else { echo '<button class="button button-primary">Neuen Kurs anlegen</button>'; }
	echo '</form>';
	if ( $id ) { mxku_ui_zugang( $id ); }
	echo '<hr><h2>Fehlende Audio- und Videodateien nachtragen</h2>' . mxku_dateien_bericht() . '<p>Sucht für jede Lektion des neuen Kurses die Datei in den alten Kursen und trägt sie ein, wenn sie fehlt. Bereits vorhandene Dateien bleiben unverändert.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxku_dateien">' . wp_nonce_field( 'mxku_dateien', '_wpnonce', true, false ) . '<button class="button button-primary">Fehlende Dateien jetzt nachtragen</button></form>';
	echo '</div>';
}
function mxku_ui_zugang( $id ) {
	$kurse = mxku_alte_kurse(); $z = ! empty( $_GET['zug'] ) ? get_transient( 'mxku_ergebnis2' ) : null;
	echo '<hr><h2>2. Fortschritt übernehmen (optional)</h2>';
	if ( is_array( $z ) ) {
		if ( ! empty( $z['fehler'] ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $z['fehler'] ) . '</p></div>'; }
		else { echo '<div class="notice notice-success"><p><b>Übernommen:</b> ' . (int) $z['neu'] . ' Mitglieder haben jetzt Zugang zum neuen Kurs (' . (int) $z['schon'] . ' hatten ihn schon), ' . (int) $z['fort'] . ' erledigte Lektionen wurden übernommen, ' . (int) $z['produkte'] . ' Produkt-Zuordnungen wurden auf den neuen Kurs umgestellt.</p></div>'; }
	}
	$oc = ! empty( $kurse['OC'] ) ? count( mxku_nutzer( $kurse['OC'] ) ) : 0; $pk = ! empty( $kurse['PK'] ) ? count( mxku_nutzer( $kurse['PK'] ) ) : 0;
	$neu = count( mxku_nutzer( $id ) );
	echo '<p>Online Campus: <b>' . (int) $oc . '</b> Mitglieder, Praxiskurs: <b>' . (int) $pk . '</b> Mitglieder, im neuen Kurs bisher: <b>' . (int) $neu . '</b>.</p>';
	echo '<p>Der Klick gibt allen Mitgliedern der beiden alten Kurse Zugang zum neuen Kurs, übernimmt ihren Lernfortschritt (soweit eine Lektion einer alten entspricht) und stellt die Produkt-Zuordnung um, damit neue Käufer den neuen Kurs bekommen. Du kannst ihn beliebig oft klicken, nichts wird doppelt angelegt. Die alten Kurse werden dabei nicht verändert.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxku_zug">' . wp_nonce_field( 'mxku_zug', '_wpnonce', true, false ) . '<button class="button button-primary">Zugänge übernehmen</button></form>';
	$p = mxku_pruefung();
	echo '<h2 style="margin-top:24px">3. Prüfen, bevor du die alten Kurse löschst</h2>';
	if ( $p ) { echo '<ul style="list-style:disc;margin-left:22px">'; foreach ( $p as $x ) { echo '<li>' . esc_html( $x ) . '</li>'; } echo '</ul>'; }
	else { echo '<p>Nichts gefunden, das noch auf die alten Kurse zeigt. Du kannst sie löschen.</p>'; }
}


// ================= Mediathek: Kongress, Interviews und Zoom-Meetings in EINEN Bereich =================
add_action( 'admin_menu', function () { add_management_page( 'Mediathek-Umbau', 'Mediathek-Umbau', 'manage_options', 'mxmd', 'mxmd_seite' ); } );

function mxmd_quellen() {
	$def = array( 'KO' => array( 'Global Awakening', 'Onlinekongress' ), 'IV' => array( 'Matrixxer Interviews', 'Interviews' ), 'ZM' => array( 'Zoom Live Meeting', 'Zoom Meetings' ) );
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'mx_kurs', 'post_status' => 'any', 'numberposts' => -1, 'suppress_filters' => true ) ) as $k ) {
		if ( get_post_meta( $k->ID, '_mxmd_neu', true ) || get_post_meta( $k->ID, '_mxku_neu', true ) ) { continue; }
		foreach ( $def as $key => $d ) { if ( false !== stripos( $k->post_title, $d[0] ) ) { $out[ $key ] = array( 'id' => $k->ID, 'name' => $d[1] ); } }
	}
	return $out;
}
function mxmd_neu_id() {
	$p = get_posts( array( 'post_type' => 'mx_kurs', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_mxmd_neu', 'meta_value' => '1', 'fields' => 'ids', 'suppress_filters' => true ) );
	return $p ? (int) $p[0] : 0;
}
function mxmd_anlegen() {
	$q = mxmd_quellen(); $log = array();
	if ( ! $q ) { return array( 'fehler' => 'Die alten Kurse wurden nicht gefunden (gesucht: Titel mit „Global Awakening“, „Matrixxer Interviews“, „Zoom Live Meeting“).' ); }
	$kid = wp_insert_post( array( 'post_type' => 'mx_kurs', 'post_status' => 'publish', 'post_title' => 'Matrixxer Mediathek', 'post_author' => get_current_user_id() ) );
	if ( ! $kid || is_wp_error( $kid ) ) { return array( 'fehler' => 'Die Mediathek konnte nicht angelegt werden.' ); }
	update_post_meta( $kid, '_mxmd_neu', '1' ); update_post_meta( $kid, '_mxk_zugang', 'frei' ); update_post_meta( $kid, '_mxk_sprache', 'de' );
	$reihe = 0; $anz = 0;
	foreach ( array( 'KO', 'IV', 'ZM' ) as $key ) {
		if ( empty( $q[ $key ] ) ) { continue; }
		foreach ( mxku_lektionen( $q[ $key ]['id'] ) as $a ) {
			$reihe++;
			$t = $a->post_title;
			if ( 0 === stripos( $t, 'Neue Lektion' ) ) { $t = 'Zoom Meeting (Datum bitte ergänzen)'; $log[] = 'Eine Lektion hieß „Neue Lektion“. Sie heißt jetzt „' . $t . '“, bitte Datum eintragen.'; }
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'mx_lektion', 'post_status' => 'publish', 'post_title' => $t, 'post_content' => mxku_leer( $a->post_content ), 'post_author' => get_current_user_id() ) ) );
			if ( ! $id || is_wp_error( $id ) ) { $log[] = '„' . $t . '“ konnte nicht angelegt werden.'; continue; }
			$anz++;
			foreach ( array( '_mxk_video', '_mxk_audio', '_mxk_vorschau' ) as $m ) { $v = get_post_meta( $a->ID, $m, true ); if ( '' !== $v && false !== $v ) { update_post_meta( $id, $m, $v ); } }
			$abs = (string) get_post_meta( $a->ID, '_mxk_abschnitt', true );
			update_post_meta( $id, '_mxmd_neu', '1' ); update_post_meta( $id, '_mxku_alt', (int) $a->ID ); update_post_meta( $id, '_mxk_kurs', $kid );
			update_post_meta( $id, '_mxk_abschnitt', $q[ $key ]['name'] );
			update_post_meta( $id, '_mxk_reihe', $reihe ); update_post_meta( $id, '_mxk_zugang', 'frei' ); update_post_meta( $id, '_mxk_sprache', 'de' );
			if ( '' === trim( wp_strip_all_tags( $a->post_content ) ) && ! get_post_meta( $a->ID, '_mxk_video', true ) && ! get_post_meta( $a->ID, '_mxk_audio', true ) ) { $log[] = '„' . $t . '“ hat weder Text noch Video noch Audio.'; }
		}
	}
	return array( 'kurs' => $kid, 'anzahl' => $anz, 'log' => $log );
}
function mxmd_uebernehmen( $neu ) {
	global $wpdb; $q = mxmd_quellen(); $r = array( 'neu' => 0, 'schon' => 0, 'fort' => 0, 'produkte' => 0 );
	$haben = array_flip( mxku_nutzer( $neu ) );
	foreach ( $q as $key => $d ) {
		foreach ( mxku_nutzer( $d['id'] ) as $u ) { if ( isset( $haben[ $u ] ) ) { $r['schon']++; continue; } mxk_grant( $u, $neu, 'mediathek:' . $key ); $haben[ $u ] = 1; $r['neu']++; }
	}
	$map = array();
	foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxmd_neu', 'suppress_filters' => true ) ) as $n ) { $map[ (int) get_post_meta( $n->ID, '_mxku_alt', true ) ][] = $n->ID; }
	$alte = array_map( function ( $d ) { return (int) $d['id']; }, array_values( $q ) );
	if ( $map && $alte ) {
		foreach ( (array) $wpdb->get_results( 'SELECT user_id, lektion_id FROM ' . mxk_t( 'fortschritt' ) . ' WHERE kurs_id IN (' . implode( ',', $alte ) . ')' ) as $row ) {
			foreach ( $map[ (int) $row->lektion_id ] ?? array() as $nid ) { mxk_set_done( (int) $row->user_id, $nid, true ); $r['fort']++; }
		}
	}
	$prod = (array) get_option( 'mxk_produkte', array() );
	foreach ( $prod as $pid => $ks ) {
		$ks = array_map( 'intval', (array) $ks );
		if ( array_intersect( $ks, $alte ) ) { $prod[ $pid ] = array_values( array_unique( array_merge( array_diff( $ks, $alte ), array( (int) $neu ) ) ) ); $r['produkte']++; }
	}
	if ( $r['produkte'] ) { update_option( 'mxk_produkte', $prod, false ); }
	return $r;
}
add_action( 'admin_post_mxmd_los', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxmd_los' ); @set_time_limit( 120 );
	if ( ! empty( $_POST['neu'] ) ) {
		foreach ( get_posts( array( 'post_type' => array( 'mx_kurs', 'mx_lektion' ), 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxmd_neu', 'meta_value' => '1', 'fields' => 'ids', 'suppress_filters' => true ) ) as $i ) { wp_trash_post( $i ); }
	} elseif ( mxmd_neu_id() ) { wp_safe_redirect( admin_url( 'tools.php?page=mxmd' ) ); exit; }
	set_transient( 'mxmd_ergebnis', mxmd_anlegen(), 600 );
	wp_safe_redirect( admin_url( 'tools.php?page=mxmd&fertig=1' ) ); exit;
} );
add_action( 'admin_post_mxmd_zug', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxmd_zug' ); @set_time_limit( 180 );
	$id = mxmd_neu_id();
	set_transient( 'mxmd_ergebnis2', $id ? mxmd_uebernehmen( $id ) : array( 'fehler' => 'Die Mediathek ist noch nicht angelegt.' ), 600 );
	wp_safe_redirect( admin_url( 'tools.php?page=mxmd&zug=1' ) ); exit;
} );
function mxmd_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>Mediathek-Umbau</h1>';
	$res = ! empty( $_GET['fertig'] ) ? get_transient( 'mxmd_ergebnis' ) : null;
	if ( is_array( $res ) ) {
		if ( ! empty( $res['fehler'] ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $res['fehler'] ) . '</p></div>'; }
		else {
			echo '<div class="notice notice-success"><p><b>Die Mediathek ist angelegt:</b> ' . (int) $res['anzahl'] . ' Lektionen. <a href="' . esc_url( get_edit_post_link( $res['kurs'] ) ) . '">Öffnen</a></p></div>';
			if ( $res['log'] ) { echo '<div class="notice notice-warning"><p><b>Bitte prüfen:</b></p><ul style="list-style:disc;margin-left:22px">'; foreach ( $res['log'] as $x ) { echo '<li>' . esc_html( $x ) . '</li>'; } echo '</ul></div>'; }
		}
	}
	echo '<p>Der Global Awakening Kongress, die Matrixxer Interviews und die 15 Zoom Live Meetings werden zu EINEM Kurs „Matrixxer Mediathek“ mit den drei Abschnitten Onlinekongress, Interviews und Zoom Meetings. Sie ist für alle angemeldeten Mitglieder frei zugänglich und erscheint in der Community als Reiter „Mediathek“. Die alten Kurse bleiben unverändert. Videos und Texte werden kopiert.</p>';
	$q = mxmd_quellen();
	echo '<table class="widefat striped" style="max-width:620px"><thead><tr><th>Gefundener alter Kurs</th><th>Lektionen</th><th>Mitglieder</th></tr></thead><tbody>';
	foreach ( $q as $d ) { echo '<tr><td>' . esc_html( get_the_title( $d['id'] ) ) . '</td><td>' . count( mxku_lektionen( $d['id'] ) ) . '</td><td>' . count( mxku_nutzer( $d['id'] ) ) . '</td></tr>'; }
	if ( ! $q ) { echo '<tr><td colspan="3">Keine alten Kurse gefunden.</td></tr>'; }
	echo '</tbody></table>';
	$id = mxmd_neu_id();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:16px"><input type="hidden" name="action" value="mxmd_los">' . wp_nonce_field( 'mxmd_los', '_wpnonce', true, false );
	if ( $id ) { echo '<p>Die Mediathek ist schon angelegt: <a href="' . esc_url( get_edit_post_link( $id ) ) . '">öffnen</a>.</p><input type="hidden" name="neu" value="1"><button class="button" onclick="return confirm(\'Mediathek wirklich neu anlegen? Deine Änderungen daran gehen verloren.\')">Neu anlegen</button>'; }
	else { echo '<button class="button button-primary">Mediathek anlegen</button>'; }
	echo '</form>';
	if ( $id ) {
		$z = ! empty( $_GET['zug'] ) ? get_transient( 'mxmd_ergebnis2' ) : null;
		echo '<hr><h2>2. Fortschritt übernehmen (optional)</h2>';
		if ( is_array( $z ) ) {
			if ( ! empty( $z['fehler'] ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $z['fehler'] ) . '</p></div>'; }
			else { echo '<div class="notice notice-success"><p><b>Übernommen:</b> ' . (int) $z['neu'] . ' Mitglieder haben jetzt Zugang (' . (int) $z['schon'] . ' hatten ihn schon), ' . (int) $z['fort'] . ' erledigte Lektionen übernommen, ' . (int) $z['produkte'] . ' Produkt-Zuordnungen umgestellt.</p></div>'; }
		}
		echo '<p>Im Moment haben ' . count( mxku_nutzer( $id ) ) . ' Mitglieder Zugang zur Mediathek. Da die Mediathek für alle frei ist, brauchst du das nur, wenn der bisherige Fortschritt der Mitglieder übernommen werden soll. Du kannst es beliebig oft klicken.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxmd_zug">' . wp_nonce_field( 'mxmd_zug', '_wpnonce', true, false ) . '<button class="button button-primary">Zugänge übernehmen</button></form>';
	}
	echo '</div>';
}


// Community-Reiter "Mediathek"
function mxmd_aktiv_id() { $i = mxmd_neu_id(); return $i && 'publish' === get_post_status( $i ) ? $i : 0; }
// Die Mediathek ist eine öffentliche Seite (ohne Anmeldung), nicht mehr Teil der Community
function mxmd_seite_id() {
	$id = (int) get_option( 'mxmd_seite', 0 );
	if ( $id && 'publish' === get_post_status( $id ) ) { return $id; }
	return 0;
}
add_action( 'init', function () {
	if ( mxmd_seite_id() || get_option( 'mxmd_seite_versucht' ) || ! function_exists( 'mxmd_aktiv_id' ) ) { return; }
	update_option( 'mxmd_seite_versucht', 1, false );
	$vorh = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => '[mx_mediathek]', 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $vorh ) { update_option( 'mxmd_seite', (int) $vorh[0], false ); return; }
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Mediathek', 'post_name' => 'mediathek', 'post_content' => '[mx_mediathek]' ) );
	if ( $id && ! is_wp_error( $id ) ) { update_option( 'mxmd_seite', (int) $id, false ); }
}, 30 );
function mxmd_basis_url() { $id = mxmd_seite_id(); return $id ? get_permalink( $id ) : mxco_url( array( 'ansicht' => 'mediathek' ) ); }
add_filter( 'body_class', function ( $c ) { $id = mxmd_seite_id(); if ( $id && is_page( $id ) ) { $c[] = 'mxk-seite'; $c[] = 'mxco-seite'; $c[] = 'mxmd-oeffentlich'; } return $c; } );
add_shortcode( 'mx_mediathek', function () {
	$GLOBALS['mxfq_public'] = 1;
	$h = '<div class="mxk mxco mxmd-pub">' . mxmd_html( get_current_user_id() );
	if ( ! is_user_logged_in() && function_exists( 'mxco_url' ) ) {
		$h .= '<div class="mxk-card" style="margin-top:18px"><h3 style="margin:0 0 6px">Mehr aus der Matrixxer Community</h3><p>Das 52-Wochen-Programm mit Impuls, Aufgabe und Frage jede Woche, Tagebuch, Atemübungen und vieles mehr. Kostenlos.</p><p style="margin:0"><a class="mxk-btn" href="' . esc_url( mxco_url() ) . '">Kostenlos in der Community starten</a></p></div>';
	}
	return $h . '</div>';
} );
// Alte Community-Links (?ansicht=mediathek und ?ansicht=frequenzen) führen zur öffentlichen Seite
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! mxmd_seite_id() ) { return; }
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( 'mediathek' !== $a && 'frequenzen' !== $a ) { return; }
	$args = array(); if ( 'frequenzen' === $a ) { $args['teil'] = 'frequenzen'; } elseif ( ! empty( $_GET['teil'] ) ) { $args['teil'] = sanitize_key( wp_unslash( $_GET['teil'] ) ); }
	if ( ! empty( $_GET['kat'] ) ) { $args['kat'] = sanitize_key( wp_unslash( $_GET['kat'] ) ); }
	wp_safe_redirect( add_query_arg( $args, mxmd_basis_url() ), 301 ); exit;
}, 5 );
// Die Mediathek ist zusätzlich Teil des Online Campus: ihre Abschnitte erscheinen in der Lektionsliste des Kurses (die Lektionen selbst bleiben in der Mediathek, sie ist weiter für alle offen)
function mxmd_im_campus( $kurs_id ) {
	$kurs_id = (int) $kurs_id; $m = function_exists( 'mxmd_aktiv_id' ) ? mxmd_aktiv_id() : 0;
	if ( ! $kurs_id || ! $m || $m === $kurs_id || 'mx_kurs' !== get_post_type( $kurs_id ) ) { return false; }
	$t = get_the_title( $kurs_id );
	return (bool) ( get_post_meta( $kurs_id, '_mxku_neu', true ) || false !== stripos( $t, 'Online Campus' ) || false !== stripos( $t, 'OnlineCampus' ) );
}
// Abschnitte der Mediathek für die Liste im Campus: Name => Lektionen
function mxmd_campus_abschnitte( $kurs_id ) {
	if ( ! mxmd_im_campus( $kurs_id ) ) { return array(); }
	$out = array();
	foreach ( mxk_abschnitte( mxmd_aktiv_id() ) as $abs => $items ) { $out[ '🎬 Mediathek: ' . ( '' !== $abs ? $abs : 'Videos' ) ] = $items; }
	return $out;
}
// Öffnet jemand eine Mediathek-Lektion aus dem Campus (?kurs=ID), bleibt er im Campus
function mxmd_ctx_aus_url() {
	$c = isset( $_GET['kurs'] ) ? (int) $_GET['kurs'] : 0;
	return $c && mxmd_im_campus( $c ) ? $c : 0;
}
add_filter( 'post_type_link', function ( $url, $post ) {
	if ( empty( $GLOBALS['mxk_ctx'] ) || 'mx_lektion' !== $post->post_type || ! function_exists( 'mxmd_aktiv_id' ) || (int) get_post_meta( $post->ID, '_mxk_kurs', true ) !== mxmd_aktiv_id() ) { return $url; }
	return add_query_arg( 'kurs', (int) $GLOBALS['mxk_ctx'], $url );
}, 10, 2 );
// Die vier Frequenzen bleiben im Kurs im Abschnitt „Frequenzen“ (nicht in der Mediathek). Falls 1.85.80 sie in die Themen verschoben hat, kommen sie einmalig zurück.
function mxmd_frequenzen_zurueck() {
	$k = array( 'Astralreisen', 'Klarträumen', 'Zirbeldrüse', 'Höheres Selbst' ); $kurse = array(); $n = 0;
	foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxku_neu', 'meta_value' => '1', 'suppress_filters' => true ) ) as $q ) {
		if ( 0 !== strpos( $q->post_title, 'Frequenz:' ) || ! in_array( trim( substr( $q->post_title, 9 ) ), $k, true ) ) { continue; }
		$kurse[ (int) get_post_meta( $q->ID, '_mxk_kurs', true ) ][ trim( substr( $q->post_title, 9 ) ) ] = $q;
	}
	foreach ( $kurse as $kid => $liste ) {
		$max = 0; foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mxk_kurs', 'meta_value' => $kid, 'suppress_filters' => true ) ) as $i ) { $max = max( $max, (int) get_post_meta( $i, '_mxk_reihe', true ) ); }
		foreach ( $k as $name ) { if ( ! isset( $liste[ $name ] ) ) { continue; } $q = $liste[ $name ]; if ( 'Frequenzen' !== (string) get_post_meta( $q->ID, '_mxk_abschnitt', true ) ) { update_post_meta( $q->ID, '_mxk_abschnitt', 'Frequenzen' ); update_post_meta( $q->ID, '_mxk_reihe', ++$max ); $n++; } }
	}
	foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mxmd_freq_von', 'suppress_filters' => true ) ) as $i ) { wp_delete_post( $i, true ); } // Kopien aus 1.85.79
	return $n;
}
// Fehlende Audio- und Videodateien im neuen Kurs aus den alten Kursen nachtragen (Meta-Feld, Datei im Text, Mediathek-Anhang)
function mxku_quell_datei( $p, $art ) {
	$keys = 'a' === $art ? array( '_mxk_audio', '_audio_embed' ) : array( '_mxk_video', '_video_embed' );
	foreach ( $keys as $k ) { $v = trim( (string) get_post_meta( $p->ID, $k, true ) ); if ( '' !== $v ) { return $v; } }
	$c = (string) $p->post_content;
	$re = 'a' === $art ? '~https?://[^\s"\'<>\]\)]+\.(?:mp3|m4a|wav|ogg)(?:\?[^\s"\'<>\]\)]*)?~i'
		: '~https?://(?:www\.)?(?:youtube\.com/(?:watch\?v=|embed/)|youtu\.be/|player\.vimeo\.com/video/|vimeo\.com/)[^\s"\'<>\]\)]+|https?://[^\s"\'<>\]\)]+\.mp4(?:\?[^\s"\'<>\]\)]*)?~i';
	if ( preg_match( $re, html_entity_decode( $c ), $m ) ) { return $m[0]; }
	foreach ( get_posts( array( 'post_type' => 'attachment', 'post_parent' => $p->ID, 'post_status' => 'any', 'numberposts' => 5, 'post_mime_type' => 'a' === $art ? 'audio' : 'video' ) ) as $at ) { $u = wp_get_attachment_url( $at->ID ); if ( $u ) { return $u; } }
	return '';
}
function mxku_dateien_ergaenzen() {
	$d = mxku_daten(); $kurse = mxku_alte_kurse(); $r = array( 'ok' => array(), 'fehlt' => array(), 'schon' => 0 );
	$r['diag'] = array(); $r['diag'][] = 'Neuer Kurs gefunden: ' . ( mxku_neu_id() ? 'ja' : 'NEIN' ) . '. Alte Kurse gefunden: ' . ( $kurse ? implode( ', ', array_map( function ( $k, $i ) { return $k . ' (' . count( mxku_lektionen( $i ) ) . ' Lektionen)'; }, array_keys( $kurse ), $kurse ) ) : 'KEINE (Titel „Online Campus“ / „Praxiskurs“ nicht gefunden)' ) . '.';
	if ( ! $d || ! $kurse ) { update_option( 'mxku_dateien_ergebnis', $r + array( 'zeit' => current_time( 'mysql' ) ), false ); return $r; }
	$neu = array(); $nid = mxku_neu_id();
	foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mxku_neu', 'meta_value' => '1', 'suppress_filters' => true ) ) as $q ) { if ( ! get_post_meta( $q->ID, '_mxmd_neu', true ) && (int) get_post_meta( $q->ID, '_mxk_kurs', true ) === $nid ) { $neu[ $q->post_title ] = $q; } }
	foreach ( $d['bereiche'] as $b ) {
		foreach ( $b['l'] as $l ) {
			if ( empty( $l['v'] ) && empty( $l['a'] ) || empty( $neu[ $l['t'] ] ) ) { continue; }
			$q = $neu[ $l['t'] ]; $refs = array_unique( array_merge( (array) ( $l['v'] ?? array() ), (array) ( $l['a'] ?? array() ), ! empty( $l['q'] ) ? array( $l['q'] ) : array() ) );
			foreach ( array( 'a' => '_mxk_audio', 'v' => '_mxk_video' ) as $art => $key ) {
				if ( empty( $l[ $art ] ) ) { continue; }
				if ( '' !== trim( (string) get_post_meta( $q->ID, $key, true ) ) ) { $r['schon']++; continue; }
				$f = ''; foreach ( $refs as $ref ) { $p = mxku_quelle( $ref, $kurse ); if ( $p && '' !== ( $f = mxku_quell_datei( $p, $art ) ) ) { break; } }
				if ( '' === $f && 0 === strpos( $l['t'], 'Frequenz:' ) ) { // Notfalls in der Mediathek nach Dateiname/Titel suchen, nur bei genau einem Treffer
					$w = trim( substr( $l['t'], 9 ) ); $tr = array();
					foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 40, 's' => $w, 'post_mime_type' => 'a' === $art ? 'audio' : 'video' ) ) as $at ) { $tr[] = wp_get_attachment_url( $at->ID ); }
					$tr = array_values( array_filter( array_unique( $tr ) ) ); if ( 1 === count( $tr ) ) { $f = $tr[0]; }
				}
				if ( '' !== $f ) { update_post_meta( $q->ID, $key, $f ); $r['ok'][] = $l['t'] . ( 'a' === $art ? ' (Audio)' : ' (Video)' ); } else { $r['fehlt'][] = $l['t'] . ( 'a' === $art ? ' (Audio)' : ' (Video)' ); }
			}
		}
	}
	foreach ( array( 'Frequenz: Astralreisen', 'Frequenz: Klarträumen', 'Frequenz: Zirbeldrüse', 'Frequenz: Höheres Selbst' ) as $t ) {
		if ( empty( $neu[ $t ] ) ) { $r['diag'][] = $t . ': Lektion im neuen Kurs nicht gefunden.'; continue; }
		$q = $neu[ $t ]; $x = array();
		foreach ( $d['bereiche'] as $b ) { foreach ( $b['l'] as $l ) { if ( $l['t'] === $t ) { $x = array_unique( array_merge( (array) ( $l['v'] ?? array() ), (array) ( $l['a'] ?? array() ) ) ); } } }
		$t2 = array(); foreach ( $x as $ref ) { $p = mxku_quelle( $ref, $kurse ); if ( ! $p ) { $t2[] = $ref . ' = nicht gefunden'; continue; } $m = array(); foreach ( get_post_meta( $p->ID ) as $k => $v ) { if ( 0 === strpos( $k, '_mxk_' ) && ! in_array( $k, array( '_mxk_kurs', '_mxk_reihe', '_mxk_abschnitt' ), true ) && '' !== trim( (string) $v[0] ) ) { $m[] = $k; } } $t2[] = $ref . ' = „' . $p->post_title . '“ (Text ' . strlen( $p->post_content ) . ' Zeichen' . ( $m ? ', Felder: ' . implode( '/', $m ) : '' ) . ')'; }
		$r['diag'][] = $t . ' → Quelle: ' . ( $t2 ? implode( '; ', $t2 ) : 'keine' ) . '. Jetzt: Audio ' . ( '' !== (string) get_post_meta( $q->ID, '_mxk_audio', true ) ? 'ja' : 'nein' ) . ', Video ' . ( '' !== (string) get_post_meta( $q->ID, '_mxk_video', true ) ? 'ja' : 'nein' ) . '.';
	}
	$f2 = array(); foreach ( array_unique( array_map( function ( $x ) { return preg_replace( '~ \((?:Audio|Video)\)$~', '', $x ); }, $r['fehlt'] ) ) as $t ) { if ( ! empty( $neu[ $t ] ) && '' === trim( (string) get_post_meta( $neu[ $t ]->ID, '_mxk_audio', true ) ) && '' === trim( (string) get_post_meta( $neu[ $t ]->ID, '_mxk_video', true ) ) ) { $f2[] = $t; } }
	$r['fehlt'] = $f2;
	update_option( 'mxku_dateien_ergebnis', $r + array( 'zeit' => current_time( 'mysql' ) ), false );
	return $r;
}
add_action( 'init', function () {
	if ( ! post_type_exists( 'mx_lektion' ) ) { return; }
	if ( ! get_option( 'mxmd_freq_zurueck' ) ) { update_option( 'mxmd_freq_zurueck', 1, false ); mxmd_frequenzen_zurueck(); }
	if ( ! get_option( 'mxku_dateien_3' ) && mxku_neu_id() ) { update_option( 'mxku_dateien_3', 1, false ); mxku_dateien_ergaenzen(); }
}, 45 );
add_action( 'admin_post_mxku_dateien', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxku_dateien' ); @set_time_limit( 120 ); mxku_dateien_ergaenzen();
	wp_safe_redirect( admin_url( 'tools.php?page=mxku&dateien=1' ) ); exit;
} );
function mxku_dateien_bericht() {
	$r = get_option( 'mxku_dateien_ergebnis' ); if ( ! is_array( $r ) ) { return ''; }
	$h = '<p><b>Dateien nachtragen</b> (' . esc_html( (string) ( $r['zeit'] ?? '' ) ) . '): ' . count( $r['ok'] ) . ' ergänzt, ' . (int) $r['schon'] . ' waren schon da, ' . count( $r['fehlt'] ) . ' nicht gefunden.</p>';
	if ( $r['ok'] ) { $h .= '<p>Ergänzt: ' . esc_html( implode( ', ', $r['ok'] ) ) . '</p>'; }
	if ( $r['fehlt'] ) { $h .= '<p><b>Nicht gefunden (bitte Datei in der Lektion selbst hochladen):</b> ' . esc_html( implode( ', ', $r['fehlt'] ) ) . '</p>'; }
	if ( ! empty( $r['diag'] ) ) { $h .= '<p><b>Genaue Prüfung:</b></p><ul style="list-style:disc;margin-left:22px"><li>' . implode( '</li><li>', array_map( 'esc_html', $r['diag'] ) ) . '</li></ul>'; }
	return $h;
}
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || get_option( 'mxku_dateien_gelesen' ) === (string) ( ( get_option( 'mxku_dateien_ergebnis' )['zeit'] ?? '' ) ) ) { return; }
	$b = mxku_dateien_bericht(); if ( '' === $b ) { return; }
	if ( isset( $_GET['mxku_gelesen'] ) ) { update_option( 'mxku_dateien_gelesen', (string) ( get_option( 'mxku_dateien_ergebnis' )['zeit'] ?? '' ), false ); return; }
	echo '<div class="notice notice-info">' . $b . '<p><a class="button" href="' . esc_url( add_query_arg( 'mxku_gelesen', 1 ) ) . '">Gelesen</a></p></div>';
} );
// Videos der Mediathek sind für alle sichtbar
add_action( 'init', function () {
	if ( get_option( 'mxmd_pub_1' ) || ! function_exists( 'mxmd_aktiv_id' ) ) { return; }
	$k = mxmd_aktiv_id(); if ( ! $k ) { return; }
	update_option( 'mxmd_pub_1', 1, false );
	foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mxk_kurs', 'meta_value' => $k, 'suppress_filters' => true ) ) as $lid ) { update_post_meta( $lid, '_mxk_vorschau', '1' ); }
}, 40 );
function mxmd_teile() {
	return array(
		'kongress'    => array( '🌅', 'Awakening Kongress', 'Global Awakening Onlinekongress', array( 'Onlinekongress', 'Kongress', 'Awakening', 'Global Awakening' ) ),
		'interviews'  => array( '🎙', 'Interviews', 'Matrixxer Interviews', array( 'Interviews', 'Interview' ) ),
		'zoom'        => array( '🎥', 'Live-Meetings', 'Zoom Live Meetings 2021 bis 2024', array( 'Zoom', 'Live' ) ),
		'frequenzen'  => array( '🔊', 'Frequenzen und Binaurale Beats', 'Lieblingsfrequenzen, Klänge und binaurale Beats', array() ),
	);
}
function mxmd_teil_url( $teil ) {
	return add_query_arg( 'teil', $teil, mxmd_basis_url() );
}
function mxmd_abschnitt_treffer( $name, $keys ) {
	$n = mb_strtolower( (string) $name );
	foreach ( (array) $keys as $k ) { if ( '' !== $k && false !== mb_strpos( $n, mb_strtolower( $k ) ) ) { return true; } }
	return false;
}
function mxmd_lektionen_fuer( $teil ) {
	$teile = mxmd_teile();
	if ( empty( $teile[ $teil ][3] ) ) { return array(); }
	$k = mxmd_aktiv_id(); if ( ! $k ) { return array(); }
	$ls = array();
	foreach ( mxku_lektionen( $k ) as $l ) {
		if ( 'publish' !== $l->post_status ) { continue; }
		$abs = (string) get_post_meta( $l->ID, '_mxk_abschnitt', true );
		if ( mxmd_abschnitt_treffer( $abs, $teile[ $teil ][3] ) ) { $ls[] = $l; }
	}
	return $ls;
}
function mxmd_html( $uid ) {
	$teile = mxmd_teile();
	$teil = isset( $_GET['teil'] ) ? sanitize_key( wp_unslash( $_GET['teil'] ) ) : '';
	$css = '<style>'
		. '.mxmd-hub{margin:0 0 8px}.mxmd-hub>p{margin:0 0 14px}'
		. '.mxmd-g{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0}'
		. '@media(min-width:700px){.mxmd-g{grid-template-columns:1fr 1fr 1fr}}'
		. '.mxmd-g a.mxmd-k{display:flex;flex-direction:column;justify-content:space-between;min-height:128px;padding:16px 14px;border-radius:20px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}'
		. '.mxmd-g a.mxmd-k:active{background:#1e1550!important}'
		. '.mxmd-g .mxmd-ic{font-size:28px;line-height:1;margin-bottom:10px}'
		. '.mxmd-g a.mxmd-k b{display:block;font-size:16px;line-height:1.25;color:#fff}'
		. '.mxmd-g a.mxmd-k span.mxmd-u{display:block;margin-top:4px;font-size:12.5px;line-height:1.3;color:#bdb5f0}'
		. '.mxco-seite .mxmd-g a.mxmd-k{background:#fff!important;border:1px solid #cdbfff;color:#14112b!important}'
		. '.mxco-seite .mxmd-g a.mxmd-k:active{background:#f5f3fb!important}'
		. '.mxco-seite .mxmd-g a.mxmd-k b{color:#14112b}.mxco-seite .mxmd-g a.mxmd-k span.mxmd-u{color:#5a567a}'
		. '.mxmd-zur{margin:0 0 14px}.mxmd-zur a{display:inline-block;padding:10px 14px;border-radius:12px;background:#fff;border:1px solid #cdbfff;color:#14112b!important;text-decoration:none!important;font-weight:700}'
		. '.mxa .mxmd-zur a{background:#120c2e;border-color:rgba(255,255,255,.14);color:#e6e1ff!important}'
		. '</style>';

	// Start der Mediathek: drei NEUE Kacheln (vorher gab es hier keine Kacheln, nur Listen).
	if ( ! isset( $teile[ $teil ] ) ) {
		$h = $css . '<div class="mxmd-hub"><h2 class="mxco-titel">Mediathek</h2><p>Wähle einen Bereich.</p><div class="mxmd-g">';
		foreach ( $teile as $slug => $x ) {
			if ( 'zoom' === $slug && ! mxmd_lektionen_fuer( 'zoom' ) ) { continue; }
			$n = 'frequenzen' === $slug
				? ( function_exists( 'mxfq_html' ) ? 'Lieblingsfrequenzen' : '' )
				: ( ( $c = count( mxmd_lektionen_fuer( $slug ) ) ) ? $c . ( 1 === $c ? ' Video' : ' Videos' ) : $x[2] );
			$h .= '<a class="mxmd-k" href="' . esc_url( mxmd_teil_url( $slug ) ) . '"><div><div class="mxmd-ic">' . $x[0] . '</div><b>' . esc_html( $x[1] ) . '</b></div><span class="mxmd-u">' . esc_html( $n ) . '</span></a>';
		}
		return $h . '</div></div>';
	}

	$h = $css . mxco_zurueck( mxmd_basis_url() );
	$h .= '<h2 class="mxco-titel">' . esc_html( $teile[ $teil ][1] ) . '</h2><p>' . esc_html( $teile[ $teil ][2] ) . '</p>';

	if ( 'frequenzen' === $teil ) {
		if ( function_exists( 'mxfq_html' ) && ( ! function_exists( 'mxfq_aktiv' ) || mxfq_aktiv() || current_user_can( 'manage_options' ) ) ) {
			return $h . mxfq_html( $uid );
		}
		return $h . '<div class="mxk-card"><p>Die Frequenzen werden gerade vorbereitet.</p></div>';
	}

	$ls = mxmd_lektionen_fuer( $teil );
	if ( ! $ls ) { return $h . '<div class="mxk-card"><p>Hier gibt es gerade noch keine Videos.</p></div>'; }
	$h .= '<div class="mxk-card"><ul style="margin:0 0 0 18px">';
	foreach ( $ls as $l ) { $h .= '<li style="margin:0 0 8px"><a href="' . esc_url( get_permalink( $l ) ) . '">' . esc_html( $l->post_title ) . '</a></li>'; }
	return $h . '</ul></div>';
}
