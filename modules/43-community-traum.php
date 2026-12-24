<?php
/**
 * Matrixxer Core: Traumprotokoll (Praefix mxtr_).
 * Reiter "Traumprotokoll" im BaseCamp: schnelle Eintraege am Morgen, Auswertung, Export, Erinnerungs-Mail.
 * Dazu optionale Stimmungs- und Gefuehlsauswahl im normalen Tagebuch.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

// ---------------------------------------------------------------------------
// Auswahllisten
// ---------------------------------------------------------------------------
function mxtr_arten() {
	return array( 'traum' => 'Normaler Traum', 'praeluzid' => 'Präluzider Traum (kurz davor)', 'klar' => 'Klartraum', 'realitaet' => 'Traum in einer anderen Realität', 'leben' => 'Erinnerung aus einem anderen Leben', 'astral' => 'Außerkörperliche Erfahrung (Astralreise)', 'astral_v' => 'Astral-Übung (Austrittsversuch)', 'tzeichen' => 'Traum mit Traumzeichen', 'hypno_s' => 'Hypnagog: etwas gesehen', 'hypno_h' => 'Hypnagog: etwas gehört', 'hypno' => 'Hypnagoger Zustand (allgemein)', 'nichts' => 'Nichts erinnert' );
}
function mxtr_stimmungen() {
	return array( 1 => '&#128532; Schwer', 2 => '&#128564; Müde', 3 => '&#128578; Okay', 4 => '&#128522; Gut', 5 => '&#129321; Strahlend' );
}
function mxtr_mond( $tag ) {
	$t = strtotime( $tag . ' 12:00:00 UTC' ); if ( ! $t ) { return ''; }
	$syn = 29.530588853; $p = fmod( ( $t - 947182440 ) / 86400, $syn ); if ( $p < 0 ) { $p += $syn; }
	$i = (int) floor( ( $p / $syn ) * 8 + 0.5 ) % 8;
	$n = array( '🌑 Neumond', '🌒 zunehmende Sichel', '🌓 erstes Viertel', '🌔 zunehmender Mond', '🌕 Vollmond', '🌖 abnehmender Mond', '🌗 letztes Viertel', '🌘 abnehmende Sichel' );
	return $n[ $i ];
}
function mxtr_titel_html( $r ) {
	$ea = isset( $r->eindruck ) ? mxtr_eindruck_lesen( $r->eindruck ) : array(); $t = trim( (string) ( $ea['titel'] ?? '' ) );
	return '' !== $t ? '<b style="display:block;font-size:1.12em;margin:0 0 2px">' . esc_html( $t ) . '</b>' : '';
}
function mxtr_extra( $r ) {
	$ea = isset( $r->eindruck ) ? mxtr_eindruck_lesen( $r->eindruck ) : array(); $o = '';
	if ( ! empty( $ea['int'] ) ) { $o .= ' · Gefühl ' . (int) $ea['int'] . '/5'; }
	$m = mxtr_mond( (string) $r->tag ); if ( '' !== $m && 'nichts' !== $r->art ) { $o .= ' · ' . esc_html( $m ); }
	return $o;
}
function mxtr_kat() {
	static $k = null; if ( null !== $k ) { return $k; }
	$k = mxtr_kat_roh();
	if ( function_exists( 'mxgf_traum_liste' ) ) { $k['gefuehl'][1] = mxgf_traum_liste( $k['gefuehl'][1] ); } // seit 1.527.0: alle Gefühle der zentralen Liste, die acht bisherigen Schlüssel bleiben
	return $k;
}
function mxtr_kat_roh() {
	return array(
		'bild' => array( 'Bilder', array( 'fliegen' => 'Fliegen', 'wasser' => 'Wasser', 'licht' => 'Licht', 'menschen' => 'Bekannte Menschen', 'verstorbene' => 'Verstorbene', 'tiere' => 'Tiere', 'raeume' => 'Häuser und Räume', 'natur' => 'Natur', 'fallen' => 'Fallen', 'weltall' => 'Sterne und Weltall', 'symbole' => 'Symbole und Muster' ) ),
		'gefuehl' => array( 'Gefühle', array( 'ruhe' => 'Ruhe', 'freude' => 'Freude', 'liebe' => 'Liebe', 'staunen' => 'Staunen', 'freiheit' => 'Freiheit', 'angst' => 'Angst', 'trauer' => 'Trauer', 'verwirrung' => 'Verwirrung' ) ),
		'sinne' => array( 'Geruch, Klang, Körper', array( 'blumen' => 'Blumenduft', 'rauch' => 'Rauch oder Erde', 'meer' => 'Meeresduft', 'suess' => 'Süßer Duft', 'klang' => 'Klang oder Summen', 'vibration' => 'Vibration', 'waerme' => 'Wärme', 'kaelte' => 'Kälte', 'schweben' => 'Schweben' ) ),
	);
}
function mxtr_tag_label( $s ) {
	list( $k, $v ) = array_pad( explode( ':', $s, 2 ), 2, '' ); $kat = mxtr_kat();
	if ( isset( $kat[ $k ] ) && '' !== $v && '~' === $v[0] ) { $w = substr( $v, 1 ); return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $w, 0, 1 ) ) . mb_substr( $w, 1 ) : ucfirst( $w ); }
	return isset( $kat[ $k ][1][ $v ] ) ? $kat[ $k ][1][ $v ] : '';
}
function mxtr_essenzen() {
	$l = preg_split( '/\r\n|\r|\n/', (string) get_option( 'mxtr_essenzen', '' ) ); $o = array();
	foreach ( $l as $x ) { $x = trim( $x ); if ( '' !== $x ) { $o[] = $x; } }
	return array_values( array_unique( $o ) );
}
function mxtr_t( $n ) { global $wpdb; return $wpdb->prefix . 'mxtr_' . $n; }
function mxtr_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n ) : substr( $s, 0, $n ); }

add_action( 'init', function () {
	if ( get_option( 'mxtr_db_version' ) === '4' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . mxtr_t( 'eintrag' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		tag date NOT NULL,
		art varchar(10) NOT NULL DEFAULT 'traum',
		klarheit tinyint(1) NOT NULL DEFAULT 0,
		stimmung tinyint(1) NOT NULL DEFAULT 0,
		tags text NOT NULL,
		essenz varchar(80) NOT NULL DEFAULT '',
		text mediumtext NOT NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_tag (user_id,tag)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . mxtr_t( 'tb' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		tag date NOT NULL,
		stimmung tinyint(1) NOT NULL DEFAULT 0,
		tags text NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_tag (user_id,tag)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . mxtr_t( 'vorsatz' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		tag date NOT NULL,
		art varchar(12) NOT NULL DEFAULT 'klar',
		text varchar(400) NOT NULL DEFAULT '',
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_tag (user_id,tag)
	) $c;" );
	$st = $wpdb->suppress_errors( true ); $wpdb->get_results( 'SELECT eindruck FROM ' . mxtr_t( 'eintrag' ) . ' LIMIT 1' );
	if ( '' !== $wpdb->last_error ) { $wpdb->query( 'ALTER TABLE ' . mxtr_t( 'eintrag' ) . ' ADD COLUMN eindruck mediumtext NULL' ); } // Spalte sicher nachruesten
	$wpdb->suppress_errors( $st );
	dbDelta( 'CREATE TABLE ' . mxtr_t( 'seq' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		tag date NOT NULL,
		uhr varchar(5) NOT NULL DEFAULT '',
		wann varchar(12) NOT NULL DEFAULT 'nacht',
		art varchar(10) NOT NULL DEFAULT 'traum',
		klarheit tinyint(1) NOT NULL DEFAULT 0,
		stimmung tinyint(1) NOT NULL DEFAULT 0,
		tags text NOT NULL,
		essenz varchar(80) NOT NULL DEFAULT '',
		text mediumtext NOT NULL,
		eindruck mediumtext NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_tag (user_id,tag)
	) $c;" );
	if ( get_option( 'mxtr_seq_mig' ) !== '1' && $wpdb->get_var( "SHOW TABLES LIKE '" . mxtr_t( 'seq' ) . "'" ) ) { // bisherige Tageseintraege werden je ein Eintrag
		$wpdb->query( 'INSERT INTO ' . mxtr_t( 'seq' ) . ' (user_id,tag,uhr,wann,art,klarheit,stimmung,tags,essenz,text,eindruck,datum) SELECT user_id,tag,\'\',IF(eindruck LIKE \'%\"schlaf\":\"mittag\"%\',\'mittag\',\'nacht\'),art,klarheit,stimmung,tags,essenz,text,eindruck,datum FROM ' . mxtr_t( 'eintrag' ) );
		update_option( 'mxtr_seq_mig', '1', false );
	}
	update_option( 'mxtr_db_version', '4', false );
}, 7 );

// ---------------------------------------------------------------------------
// Chips (Auswahl zum Antippen)
// ---------------------------------------------------------------------------
function mxtr_chips( $name, $opts, $sel, $einzel = false ) {
	$h = '<div class="mxtr-chips">';
	foreach ( $opts as $k => $l ) {
		$on = $einzel ? ( (string) $sel === (string) $k ) : in_array( (string) $k, (array) $sel, true );
		$h .= '<label class="mxtr-chip"><input type="' . ( $einzel ? 'radio' : 'checkbox' ) . '" name="' . esc_attr( $name . ( $einzel ? '' : '[]' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $on, true, false ) . '><span>' . wp_kses( $l, array() ) . '</span></label>';
	}
	return $h . '</div>';
}
function mxtr_chip_gruppen( $tags, $kopf = true ) {
	$sel = array(); foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { list( $a, $b ) = array_pad( explode( ':', $x, 2 ), 2, '' ); $sel[ $a ][] = $b; }
	$h = '';
	foreach ( mxtr_kat() as $k => $d ) {
		$eig = array(); foreach ( (array) ( $sel[ $k ] ?? array() ) as $v ) { if ( '' !== $v && '~' === $v[0] ) { $eig[] = mxtr_tag_label( $k . ':' . $v ); } }
		if ( 'gefuehl' === $k && function_exists( 'mxtp_form_html' ) ) { // seit 1.538.0: Gefühle im Traum werden getippt (modules/122-tippfeld.php), alle Wörter stehen mit Komma getrennt im Feld „eigen“
			$alle = array(); foreach ( (array) ( $sel[ $k ] ?? array() ) as $v ) { if ( '' !== $v && '~' !== $v[0] && isset( $d[1][ $v ] ) ) { $alle[] = (string) $d[1][ $v ]; } } $alle = array_values( array_unique( array_merge( $alle, $eig ) ) );
			$h .= '<p class="mxk-small mxtr-lab">' . esc_html( $d[0] ) . '</p><div class="mxtp-auto" data-art="gf" data-join=", " data-sel="' . esc_attr( wp_json_encode( $alle ) ) . '"><input type="hidden" name="mxtr_gefuehl_eigen" value="' . esc_attr( implode( ', ', $alle ) ) . '"></div>';
			continue;
		}
		$h .= '<p class="mxk-small mxtr-lab">' . esc_html( $d[0] ) . '</p>' . mxtr_chips( 'mxtr_' . $k, $d[1], $sel[ $k ] ?? array() )
			. '<input type="text" class="mxtr-eigen" name="mxtr_' . esc_attr( $k ) . '_eigen" maxlength="120" value="' . esc_attr( implode( ', ', $eig ) ) . '" placeholder="Eigenes ergänzen, mehrere mit Komma trennen">';
	}
	return $h;
}
function mxtr_tags_aus_post() {
	$o = array();
	foreach ( mxtr_kat() as $k => $d ) {
		foreach ( (array) ( $_POST[ 'mxtr_' . $k ] ?? array() ) as $v ) { $v = sanitize_key( $v ); if ( isset( $d[1][ $v ] ) ) { $o[] = $k . ':' . $v; } }
		$eig = sanitize_text_field( wp_unslash( $_POST[ 'mxtr_' . $k . '_eigen' ] ?? '' ) ); $n = 0;
		if ( 'gefuehl' === $k && function_exists( 'mxtp_liste_sauber' ) && function_exists( 'mxgf_slug' ) ) { // getippte Gefühle: Wörter der Liste als Schlagwort, alles andere wie bisher als eigenes Wort
			$rest = array(); $nach = array(); foreach ( $d[1] as $key => $lab ) { $nach[ mxtp_norm( $lab ) ] = (string) $key; }
			foreach ( mxtp_liste_sauber( 'gf', explode( ',', $eig ), 12 ) as $w ) { $key = $nach[ mxtp_norm( $w ) ] ?? mxgf_slug( $w ); if ( isset( $d[1][ $key ] ) ) { $o[] = $k . ':' . $key; } else { $rest[] = $w; } }
			$eig = implode( ',', $rest );
		}
		foreach ( explode( ',', $eig ) as $w ) {
			$w = trim( preg_replace( '/\s+/', ' ', preg_replace( '/[:~,]+/', ' ', $w ) ) ); $w = function_exists( 'mb_strtolower' ) ? mb_strtolower( mxtr_len( $w, 30 ) ) : strtolower( mxtr_len( $w, 30 ) );
			if ( '' === $w || $n >= 6 ) { continue; } $o[] = $k . ':~' . $w; $n++;
		}
	}
	return implode( ',', array_values( array_unique( $o ) ) );
}
function mxtr_tag_chips_ro( $tags, $st = 0 ) {
	$h = '';
	if ( $st && isset( mxtr_stimmungen()[ $st ] ) ) { $h .= '<span class="mxtr-pill">' . wp_kses( mxtr_stimmungen()[ $st ], array() ) . '</span>'; }
	foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { $l = mxtr_tag_label( $x ); if ( $l ) { $h .= '<span class="mxtr-pill">' . esc_html( $l ) . '</span>'; } }
	return $h ? '<p class="mxtr-pills">' . $h . '</p>' : '';
}

// ---------------------------------------------------------------------------
// Kleine Auswahl im normalen Tagebuch
// ---------------------------------------------------------------------------
// Stimmung gibt es nur noch im Logbuch und im Tagesritual (nicht mehr extra im Journal)
add_action( 'mxco_gespeichert', function ( $uid ) {
	if ( empty( $_POST['mxtr_tb'] ) || empty( $_POST['action'] ) || 'mxco_save' !== $_POST['action'] ) { return; }
	global $wpdb; $tag = current_time( 'Y-m-d' ); $st = (int) ( $_POST['mxtr_stimmung'] ?? 0 ); $st = isset( mxtr_stimmungen()[ $st ] ) ? $st : 0; $tags = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT tags FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( ! $st && '' === $tags ) { $wpdb->delete( mxtr_t( 'tb' ), array( 'user_id' => $uid, 'tag' => $tag ) ); return; }
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'tb' ), array( 'stimmung' => $st, 'tags' => $tags ), array( 'id' => $id ) ); }
	else { $wpdb->insert( mxtr_t( 'tb' ), array( 'user_id' => $uid, 'tag' => $tag, 'stimmung' => $st, 'tags' => $tags ) ); }
}, 5 );
add_filter( 'mxco_eintrag_extra', function ( $h, $e ) {
	global $wpdb;
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d AND tag=%s', (int) $e->user_id, $e->tag ) );
	return $r ? $h . mxtr_tag_chips_ro( $r->tags, (int) $r->stimmung ) : $h;
}, 10, 2 );

// ---------------------------------------------------------------------------
// Handler
// ---------------------------------------------------------------------------
// Freie Felder fuer Eindruecke: ohne Vorauswahl, jeder schreibt, was er mag
function mxtr_felder() { return array( 'bilder' => 'Bilder', 'duft' => 'Düfte', 'gefuehl' => 'Gefühle', 'ton' => 'Geräusche', 'orte' => 'Orte', 'personen' => 'Personen' ); }
function mxtr_eindruck_lesen( $json ) { $a = json_decode( (string) $json, true ); return is_array( $a ) ? $a : array(); }
function mxtr_eindruck_post( $alt = array(), $anhaengen = false ) {
	$out = $alt; $in = isset( $_POST['ein'] ) && is_array( $_POST['ein'] ) ? wp_unslash( $_POST['ein'] ) : array();
	foreach ( mxtr_felder() as $k => $l ) {
		if ( ! isset( $in[ $k ] ) ) { continue; }
		$v = mxtr_len( trim( sanitize_text_field( (string) $in[ $k ] ) ), 300 );
		if ( $anhaengen ) { if ( '' === $v ) { continue; } $out[ $k ] = isset( $alt[ $k ] ) && '' !== trim( (string) $alt[ $k ] ) ? mxtr_len( $alt[ $k ] . ' · ' . $v, 300 ) : $v; }
		else { $out[ $k ] = $v; }
	}
	if ( isset( $_POST['sl'] ) && is_array( $_POST['sl'] ) ) {
		$sin = wp_unslash( $_POST['sl'] );
		foreach ( mxtr_schlaf_listen() as $k => $d ) { $v = isset( $sin[ $k ] ) ? sanitize_key( (string) $sin[ $k ] ) : ''; if ( '' !== $v && isset( $d[1][ $v ] ) ) { $out[ 'sl_' . $k ] = $v; } elseif ( ! $anhaengen ) { unset( $out[ 'sl_' . $k ] ); } }
	}
	if ( isset( $_POST['zeichen'] ) ) { $zv = mxtr_len( trim( sanitize_textarea_field( wp_unslash( $_POST['zeichen'] ) ) ), 500 ); if ( '' !== $zv ) { $out['zeichen'] = $zv; } else { unset( $out['zeichen'] ); } }
	if ( isset( $_POST['schlaf'] ) ) { if ( 'mittag' === $_POST['schlaf'] ) { $out['schlaf'] = 'mittag'; } elseif ( ! $anhaengen ) { unset( $out['schlaf'] ); } }
	return wp_json_encode( array_filter( $out, function ( $x ) { return '' !== trim( (string) $x ); } ), JSON_UNESCAPED_UNICODE );
}
function mxtr_schlaf_listen() {
	$std = array( 'u3' => 'Unter 3 Std', '3' => '3 bis 4 Std', '4' => '4 bis 5 Std', '5' => '5 bis 6 Std', '6' => '6 bis 7 Std', '7' => '7 bis 8 Std', '8' => '8 bis 9 Std', '9' => '9 bis 10 Std', 'u10' => 'Über 10 Std' );
	$nach = array( 'n1' => 'Unter 1 Std', 'n2' => '1 bis 2 Std', 'n3' => '2 bis 3 Std', 'n4' => '3 bis 4 Std', 'n5' => '4 bis 5 Std', 'n6' => '5 bis 6 Std', 'n7' => 'Über 6 Std', 'nw' => 'Weiß ich nicht' );
	return array(
		'dauer' => array( 'Wie lange geschlafen?', $std + array( 'w' => 'Weiß ich nicht' ) ),
		'unterbr' => array( 'Schlafunterbrechung?', array( 'keine' => 'Keine Unterbrechung', '1' => '1 Mal aufgewacht', '2' => '2 Mal aufgewacht', '3' => '3 Mal aufgewacht', '4' => '4 Mal oder öfter' ) ),
		'nach' => array( 'Nach wie viel Schlaf?', $nach ),
		'art' => array( 'Freiwillig oder von selbst?', array( 'frei' => 'Freiwillig (Wecker, Absicht, Technik)', 'selbst' => 'Von selbst aufgewacht', 'stoer' => 'Durch Geräusch oder Störung', 'koerper' => 'Durch Toilette, Durst oder Körper', 'traum' => 'Durch den Traum selbst' ) ),
		'erholt' => array( 'Fühlst du dich ausgeruht?', array( '5' => 'Sehr ausgeruht', '4' => 'Ausgeruht', '3' => 'Es geht so', '2' => 'Müde', '1' => 'Völlig erschöpft' ) ),
	);
}
function mxtr_schlafdaten_html( $vals = array(), $roh = false ) {
	$voll = false; $o = '';
	foreach ( mxtr_schlaf_listen() as $k => $d ) {
		$v = (string) ( $vals[ 'sl_' . $k ] ?? '' ); if ( '' !== $v ) { $voll = true; }
		$o .= '<label class="mxtr-e"><span>' . esc_html( $d[0] ) . '</span><select name="sl[' . esc_attr( $k ) . ']" style="font-size:16px;max-width:100%"><option value="">Keine Angabe</option>';
		foreach ( $d[1] as $kk => $l ) { $o .= '<option value="' . esc_attr( $kk ) . '"' . selected( $v, (string) $kk, false ) . '>' . esc_html( $l ) . '</option>'; }
		$o .= '</select><input type="hidden" name="sl0[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '"></label>';
	}
	if ( $roh ) { return $o; }
	return '<details class="mxtr-ein mxtr-eind"' . ( $voll ? ' open' : '' ) . '><summary><span>😴 Schlaf<small>Dauer, Unterbrechung, Erholung (freiwillig)</small></span><b aria-hidden="true">+</b></summary>' . $o . '</details>';
}
function mxtr_schlafdaten_ro( $a ) {
	$L = mxtr_schlaf_listen(); $g = function ( $k ) use ( $a, $L ) { $v = (string) ( $a[ 'sl_' . $k ] ?? '' ); return '' !== $v && isset( $L[ $k ][1][ $v ] ) ? $L[ $k ][1][ $v ] : ''; }; $t = array();
	if ( $g( 'dauer' ) ) { $t[] = 'geschlafen: ' . $g( 'dauer' ); }
	if ( $g( 'unterbr' ) ) { $u = $g( 'unterbr' ); if ( $g( 'nach' ) ) { $u .= ' nach ' . $g( 'nach' ); } if ( $g( 'art' ) ) { $u .= ' (' . $g( 'art' ) . ')'; } $t[] = $u; }
	if ( $g( 'erholt' ) ) { $t[] = $g( 'erholt' ); }
	return $t ? '<span class="mxtr-eo"><b>😴 Schlaf:</b> ' . esc_html( implode( ' · ', $t ) ) . '</span> ' : '';
}
function mxtr_schlaf_html( $akt = '' ) {
	return '<p class="mxk-small mxtr-lab">Wann war es? <label style="margin-right:14px"><input type="radio" name="schlaf" value="nacht"' . ( 'mittag' === $akt ? '' : ' checked' ) . '> Nachtschlaf</label><label><input type="radio" name="schlaf" value="mittag"' . ( 'mittag' === $akt ? ' checked' : '' ) . '> Mittagsschlaf</label></p>';
}
function mxtr_felder_html( $vals = array(), $roh = false ) {
	$voll = false; foreach ( mxtr_felder() as $k => $l ) { if ( '' !== trim( (string) ( $vals[ $k ] ?? '' ) ) ) { $voll = true; } }
	$h = '<style>.mxtr-eind{margin:10px 0}.mxtr-eind>summary{display:flex;align-items:center;gap:10px;cursor:pointer;list-style:none;padding:12px 16px;border-radius:14px;background:#f3efff;border:2px dashed #7c4dff;color:#14112b;font-weight:700;-webkit-tap-highlight-color:transparent}.mxtr-eind>summary::-webkit-details-marker{display:none}.mxtr-eind>summary span{flex:1}.mxtr-eind>summary small{display:block;font-weight:400;font-size:.85rem;opacity:.75;margin-top:2px}.mxtr-eind>summary b{flex:none;width:30px;height:30px;border-radius:50%;background:#7c4dff;color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px;line-height:1}.mxtr-eind[open]>summary{border-style:solid;margin-bottom:8px}.mxtr-eind[open]>summary b{transform:rotate(45deg)}</style>';
	$h .= '<details class="mxtr-ein mxtr-eind"' . ( $voll ? ' open' : '' ) . '><summary><span>✨ Eindrücke hinzufügen<small>Bilder, Düfte, Gefühle, Geräusche, Orte, Personen (freiwillig, in deinen Worten)</small></span><b aria-hidden="true">+</b></summary>';
	foreach ( mxtr_felder() as $k => $l ) { $h .= '<label class="mxtr-e"><span>' . esc_html( $l ) . '</span><input type="text" name="ein[' . esc_attr( $k ) . ']" maxlength="300" value="' . esc_attr( $vals[ $k ] ?? '' ) . '" autocomplete="off"></label>'; }
	if ( $roh ) { $o = ''; foreach ( mxtr_felder() as $k => $l ) { $o .= '<label class="mxtr-e"><span>' . esc_html( $l ) . '</span><input type="text" name="ein[' . esc_attr( $k ) . ']" maxlength="300" value="' . esc_attr( $vals[ $k ] ?? '' ) . '" autocomplete="off"></label>'; } return $o; }
	return $h . '</details>';
}
// Mit Alma und Luna teilen: für alle sichtbar (Alma und Luna gibt es im Mentor Portal ab 2027); gelesen wird nur, was angeklickt ist
function mxtr_alma_ok() { return function_exists( 'mxtf_ok' ) && mxtf_ok(); }
function mxtr_luna_ok() { return function_exists( 'mxkt_ok' ) && mxkt_ok(); }
function mxtr_alma_tage( $uid ) { $a = get_user_meta( $uid, 'mxtr_alma', true ); return is_array( $a ) ? $a : array(); }
function mxtr_alma_hat( $uid, $tag ) { return isset( mxtr_alma_tage( $uid )[ $tag ] ); }
function mxtr_alma_set( $uid, $tag, $an ) { $a = mxtr_alma_tage( $uid ); if ( $an ) { $a[ $tag ] = 1; } else { unset( $a[ $tag ] ); } krsort( $a ); update_user_meta( $uid, 'mxtr_alma', array_slice( $a, 0, 400, true ) ); }
// Luna: ältere Träume ohne Angabe gelten als geteilt (so wie bisher), abgewählte Tage stehen mit 0 drin
function mxtr_luna_tage( $uid ) { $a = get_user_meta( $uid, 'mxtr_luna', true ); return is_array( $a ) ? $a : array(); }
function mxtr_luna_hat( $uid, $tag ) { $a = mxtr_luna_tage( $uid ); return ! isset( $a[ $tag ] ) || (int) $a[ $tag ] === 1; }
function mxtr_luna_set( $uid, $tag, $an ) { $a = mxtr_luna_tage( $uid ); $a[ $tag ] = $an ? 1 : 0; krsort( $a ); update_user_meta( $uid, 'mxtr_luna', array_slice( $a, 0, 600, true ) ); }
function mxtr_luna_weg( $uid, $tag ) { $a = mxtr_luna_tage( $uid ); unset( $a[ $tag ] ); update_user_meta( $uid, 'mxtr_luna', $a ); }
// Voreinstellung aus den Einstellungen: Alma aus, Luna an
function mxtr_teilen_std( $k, $typ = 'traum' ) { $s = get_user_meta( get_current_user_id(), 'mxse_std', true ); $s = is_array( $s ) ? $s : array(); if ( isset( $s[ $k . '_' . $typ ] ) ) { return (bool) $s[ $k . '_' . $typ ]; } return isset( $s[ $k ] ) ? (bool) $s[ $k ] : ( 'luna' === $k ); }
function mxtr_teilen_css() { static $f = false; if ( $f ) { return ''; } $f = true; return '<style>.mxal-c{display:flex;flex-direction:row;flex-wrap:wrap;gap:8px;margin:10px 0}.mxal-c label{flex:1 1 180px;display:flex;gap:8px;align-items:center;padding:10px 12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-weight:600;font-size:14px;cursor:pointer;margin:0}.mxal-c input{width:20px;height:20px;margin:0;flex:none}.mxal-c small{font-weight:400;opacity:.75;margin-left:4px}</style>'; }
function mxtr_teilen_zeile( $name, $an, $wer, $was, $hat ) { return '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . ( $an ? ' checked' : '' ) . '> ' . ( 'Alma' === $wer ? '🦋' : '🌙' ) . ' ' . esc_html( $was ) . ' mit ' . $wer . ' teilen' . ( $hat ? '' : '<small>(' . $wer . ' gibt es im Mentor Portal ab 2027)</small>' ) . '</label>'; }
// $tag leer = neuer Eintrag (Voreinstellung), sonst die gespeicherte Wahl dieses Tages
function mxtr_alma_html( $tag = '', $an = null ) {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$al = '' !== $tag ? mxtr_alma_hat( $uid, $tag ) : mxtr_teilen_std( 'alma' ); $lu = '' !== $tag ? mxtr_luna_hat( $uid, $tag ) : mxtr_teilen_std( 'luna' );
	return mxtr_teilen_css() . '<div class="mxk-small mxal-c"><input type="hidden" name="teilen_da" value="1">' . mxtr_teilen_zeile( 'alma', $al, 'Alma', 'Diesen Traum', mxtr_alma_ok() ) . mxtr_teilen_zeile( 'luna', $lu, 'Luna', 'Diesen Traum', mxtr_luna_ok() ) . '</div>';
}
function mxtr_eindruck_ro( $json ) {
	$a = mxtr_eindruck_lesen( $json ); $o = ! empty( $a['schlaf'] ) && 'mittag' === $a['schlaf'] ? '<span class="mxtr-eo"><b>&#9728; Mittagsschlaf</b></span> ' : '';
	foreach ( mxtr_felder() as $k => $l ) { if ( ! empty( $a[ $k ] ) ) { $o .= '<span class="mxtr-eo"><b>' . esc_html( $l ) . ':</b> ' . esc_html( $a[ $k ] ) . '</span> '; } }
	$o .= mxtr_schlafdaten_ro( $a ); if ( ! empty( $a['zeichen'] ) ) { $o .= '<span class="mxtr-eo"><b>🤪 Verrückte Zeichen:</b> ' . esc_html( $a['zeichen'] ) . '</span> '; }
	return '' !== $o ? '<p class="mxk-small mxtr-eoz">' . $o . '</p>' : '';
}
function mxtr_zurueck( $m = '', $x = array() ) { mxco_back( array( 'ansicht' => 'traum' ) + ( $m ? array( 'meld' => $m ) : array() ) + $x, '' ); }
function mxtr_datum_ok( $d ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ) { return false; }
	$t = strtotime( $d . ' 12:00:00 UTC' ); $h = strtotime( current_time( 'Y-m-d' ) . ' 12:00:00 UTC' );
	return $t && $t <= $h && $t >= $h - 3660 * DAY_IN_SECONDS; // beliebig weit zurueck (10 Jahre)
}
// ---------------------------------------------------------------------------
// Sequenzen: jede Traumsequenz und jeder Hypnagog-Moment ist ein eigener Eintrag.
// Die Tabelle "eintrag" bleibt die Tageszusammenfassung (fuer Auswertungen, Serien, Statistik).
// ---------------------------------------------------------------------------
function mxtr_wann() { return array( 'nacht' => '🌙 Nachttraum', 'mittag' => '☀️ Mittagsschlaf', 'hyp_mittag' => '🌀 Hypnagog mittags', 'hyp_abend' => '🌀 Hypnagog abends' ); }
function mxtr_seq_label( $r ) {
	$t = strtotime( $r->tag . ' 12:00:00 UTC' ); if ( ! $t ) { return esc_html( $r->tag ); } $w = (string) $r->wann;
	$s = 'mittag' === $w ? 'Mittagsschlaf am ' . gmdate( 'j.n.Y', $t ) : ( 'hyp_mittag' === $w ? 'Hypnagog mittags am ' . gmdate( 'j.n.Y', $t ) : ( 'hyp_abend' === $w ? 'Hypnagog abends am ' . gmdate( 'j.n.Y', $t ) : 'Nacht vom ' . gmdate( 'j.n.', $t - DAY_IN_SECONDS ) . ' auf den ' . gmdate( 'j.n.Y', $t ) ) );
	return $s . ( '' !== (string) $r->uhr ? ', ' . $r->uhr . ' Uhr' : '' );
}
function mxtr_seq_sync( $uid, $tag ) { if ( function_exists( 'mxdr_nach_speichern' ) && is_numeric( $uid ) ) { mxdr_nach_speichern( (int) $uid, 'mxtr_' ); }
	if ( function_exists( 'mxsz_fuellen' ) && is_numeric( $uid ) ) { mxsz_fuellen( (int) $uid, $tag ); } // Schlaf aus Logbuch und Mein Tag ergänzen (modules/150-schlaf-zentral.php)
	global $wpdb; $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s ORDER BY id ASC', $uid, $tag ) );
	$eid = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( ! $rows ) { if ( $eid ) { $wpdb->delete( mxtr_t( 'eintrag' ), array( 'id' => $eid ) ); } return; }
	$prio = array( 'klar' => 6, 'astral' => 5, 'praeluzid' => 5, 'tzeichen' => 4, 'traum' => 4, 'hypno_s' => 3, 'hypno_h' => 3, 'astral_v' => 3, 'hypno' => 2, 'nichts' => 1 ); $art = 'nichts'; $kl = 0; $st = 0; $es = ''; $tags = array(); $tx = array(); $ein = array(); $nacht = false; $mittag = false; $n = count( $rows ); $i = 0;
	foreach ( $rows as $r ) {
		$i++; if ( ( $prio[ $r->art ] ?? 0 ) > ( $prio[ $art ] ?? 0 ) ) { $art = $r->art; } $kl = max( $kl, (int) $r->klarheit ); if ( (int) $r->stimmung ) { $st = (int) $r->stimmung; } if ( '' !== (string) $r->essenz ) { $es = $r->essenz; }
		foreach ( array_filter( explode( ',', (string) $r->tags ) ) as $g ) { $tags[ $g ] = 1; }
		if ( '' !== trim( (string) $r->text ) ) { $tx[] = ( $n > 1 ? mxtr_wann()[ $r->wann ] ?? '' : '' ) . ( $n > 1 ? ( '' !== (string) $r->uhr ? ' ' . $r->uhr : '' ) . ': ' : '' ) . trim( $r->text ); }
		foreach ( mxtr_eindruck_lesen( $r->eindruck ) as $k => $v ) { if ( 'schlaf' === $k || 'seq' === $k ) { continue; } if ( ! isset( $ein[ $k ] ) ) { $ein[ $k ] = $v; } elseif ( in_array( $k, array_keys( mxtr_felder() ), true ) || 'zeichen' === $k ) { $ein[ $k ] = mxtr_len( $ein[ $k ] . ' · ' . $v, 500 ); } }
		if ( 'mittag' === $r->wann ) { $mittag = true; } elseif ( 'nacht' === $r->wann ) { $nacht = true; }
	}
	if ( $mittag && ! $nacht ) { $ein['schlaf'] = 'mittag'; }
	$d = array( 'art' => $art, 'klarheit' => $kl, 'stimmung' => $st, 'tags' => implode( ',', array_keys( $tags ) ), 'essenz' => $es, 'text' => mxtr_len( implode( "\n\n", $tx ), 20000 ), 'eindruck' => wp_json_encode( $ein, JSON_UNESCAPED_UNICODE ) );
	if ( $eid ) { $wpdb->update( mxtr_t( 'eintrag' ), $d, array( 'id' => $eid ) ); } else { $wpdb->insert( mxtr_t( 'eintrag' ), $d + array( 'user_id' => $uid, 'tag' => $tag, 'datum' => current_time( 'mysql' ) ) ); }
}
function mxtr_seq_add( $uid, $tag, $d ) {
	global $wpdb; $wpdb->insert( mxtr_t( 'seq' ), $d + array( 'user_id' => $uid, 'tag' => $tag, 'uhr' => '', 'wann' => 'nacht', 'art' => 'traum', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => '', 'eindruck' => '', 'datum' => current_time( 'mysql' ) ) );
	mxtr_seq_sync( $uid, $tag ); return (int) $wpdb->insert_id;
}
function mxtr_seq_speichern( $nonce ) {
	mxco_need_login(); check_admin_referer( $nonce );
	global $wpdb; $uid = get_current_user_id();
	$tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) ); if ( ! mxtr_datum_ok( $tag ) ) { $tag = current_time( 'Y-m-d' ); }
	$wann = sanitize_key( $_POST['wann'] ?? 'nacht' ); if ( ! isset( mxtr_wann()[ $wann ] ) ) { $wann = 'nacht'; }
	$uhr = trim( sanitize_text_field( wp_unslash( $_POST['uhr'] ?? '' ) ) ); if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $uhr ) ) { $uhr = ''; }
	$nichts = ! empty( $_POST['nichts'] ); $art = sanitize_key( $_POST['art'] ?? 'traum' ); if ( ! isset( mxtr_arten()[ $art ] ) || 'nichts' === $art ) { $art = 'traum'; }
	$parts = array(); if ( ! $nichts ) { foreach ( (array) wp_unslash( $_POST['text'] ?? '' ) as $tp ) { $tp = trim( sanitize_textarea_field( (string) $tp ) ); if ( '' !== $tp ) { $parts[] = mxtr_len( $tp, 5000 ); } } $parts = array_slice( $parts, 0, 12 ); }
	$text = count( $parts ) > 1 ? implode( "\n\n", array_map( function ( $t, $i ) { return 'Sequenz ' . ( $i + 1 ) . ': ' . $t; }, $parts, array_keys( $parts ) ) ) : ( $parts[0] ?? '' );
	$kl = (int) ( $_POST['klarheit'] ?? 0 ); $kl = ( ! $nichts && $kl >= 1 && $kl <= 5 ) ? $kl : 0; $st = (int) ( $_POST['mxtr_stimmung'] ?? 0 ); $st = isset( mxtr_stimmungen()[ $st ] ) ? $st : 0;
	$tags = $nichts ? '' : mxtr_tags_aus_post();
	$es = mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['essenz'] ?? '' ) ) ), 80 ); $eg = trim( sanitize_text_field( wp_unslash( $_POST['essenz_eigen'] ?? '' ) ) ); if ( '' !== $eg ) { $es = mxtr_len( $eg, 80 ); }
	$_POST['schlaf'] = 'mittag' === $wann ? 'mittag' : 'nacht'; $ein = $nichts ? '' : mxtr_eindruck_post();
	if ( count( $parts ) > 1 ) { $ej = json_decode( (string) $ein, true ); $ej = is_array( $ej ) ? $ej : array(); $ej['seq'] = $parts; $ein = wp_json_encode( $ej, JSON_UNESCAPED_UNICODE ); }
	if ( ! $nichts && '' === $text && ( '{}' === $ein || '[]' === $ein || '' === $ein || '{"schlaf":"mittag"}' === $ein ) && '' === $tags ) { mxtr_zurueck( 'leer' ); }
	if ( ! mxco_limit( $uid, 60 ) ) { mxtr_zurueck( 'zuviel' ); }
	$sid = (int) ( $_POST['sid'] ?? 0 ); $alt = $sid ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', $sid, $uid ) ) : null;
	if ( $nichts && ! $alt && (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND wann=%s AND art='nichts'", $uid, $tag, $wann ) ) ) { mxtr_zurueck( 'ok', array( 'z' => time() ) ); }
	if ( ! $nichts ) { $ej = json_decode( (string) $ein, true ); $ej = is_array( $ej ) ? $ej : array(); $ti = mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ) ), 80 ); $it = (int) ( $_POST['intens'] ?? 0 ); if ( '' !== $ti ) { $ej['titel'] = $ti; } else { unset( $ej['titel'] ); } if ( $it >= 1 && $it <= 5 ) { $ej['int'] = $it; } else { unset( $ej['int'] ); } $ein = empty( $ej ) ? '' : wp_json_encode( $ej, JSON_UNESCAPED_UNICODE ); }
	$slp = array(); // Schlaf: nur was im Formular wirklich geändert wurde, gilt; sonst bleibt der gespeicherte Stand
	if ( ! $nichts && isset( $_POST['sl0'] ) && is_array( $_POST['sl0'] ) ) {
		$ej = mxtr_eindruck_lesen( $ein ); $ea = $alt ? mxtr_eindruck_lesen( $alt->eindruck ) : array(); $s0 = wp_unslash( $_POST['sl0'] );
		foreach ( array( 'dauer', 'erholt' ) as $k ) { $sv = (string) ( $ej[ 'sl_' . $k ] ?? '' ); if ( $sv !== sanitize_key( (string) ( $s0[ $k ] ?? '' ) ) ) { $slp[ $k ] = $sv; } elseif ( isset( $ea[ 'sl_' . $k ] ) ) { $ej[ 'sl_' . $k ] = $ea[ 'sl_' . $k ]; } else { unset( $ej[ 'sl_' . $k ] ); } }
		$ein = $ej ? wp_json_encode( $ej, JSON_UNESCAPED_UNICODE ) : '';
	}
	$d = array( 'wann' => $wann, 'uhr' => $uhr, 'art' => $nichts ? 'nichts' : $art, 'klarheit' => $kl, 'stimmung' => $st, 'tags' => $tags, 'essenz' => $es, 'text' => $text, 'eindruck' => $ein );
	if ( $alt ) { $wpdb->update( mxtr_t( 'seq' ), $d + array( 'tag' => $tag ), array( 'id' => $sid ) ); if ( $alt->tag !== $tag ) { mxtr_seq_sync( $uid, $alt->tag ); } mxtr_seq_sync( $uid, $tag ); }
	else { mxtr_seq_add( $uid, $tag, $d ); }
	if ( 'nacht' === $wann && function_exists( 'mxsz_setzen' ) ) { if ( $slp ) { mxsz_setzen( $uid, $tag, $slp ); } if ( $alt && $alt->tag !== $tag ) { mxsz_angleichen( $uid, $tag ); } }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
	if ( ! $nichts && ! empty( $_POST['teilen_da'] ) ) { mxtr_alma_set( $uid, $tag, ! empty( $_POST['alma'] ) ); mxtr_luna_set( $uid, $tag, ! empty( $_POST['luna'] ) ); }
	mxtr_zurueck( 'ok', array( 'z' => time() ) );
}
add_action( 'admin_post_mxtr_speichern', function () { mxtr_seq_speichern( 'mxtr_speichern' ); } );
add_action( 'admin_post_mxtr_schnell', function () { mxtr_seq_speichern( 'mxtr_schnell' ); } );
function mxtr_seq_text_html( $r ) {
	$ea = mxtr_eindruck_lesen( $r->eindruck ); if ( isset( $ea['seq'] ) && is_array( $ea['seq'] ) && count( $ea['seq'] ) > 1 ) { $o = ''; foreach ( array_values( $ea['seq'] ) as $i => $t ) { $o .= '<p><b>Sequenz ' . ( $i + 1 ) . '</b><br>' . mxco_fmt_text( (string) $t ) . '</p>'; } return $o; }
	return '' !== (string) $r->text ? '<p>' . mxco_fmt_text( $r->text ) . '</p>' : '';
}
function mxtr_seq_js() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<script>(function(){var W={nacht:0,mittag:1,hyp_mittag:2,hyp_abend:3};function j(t){return t.getUTCDate()+"."+(t.getUTCMonth()+1)+"."+t.getUTCFullYear()}function upd(f){var dt=f.querySelector("input[name=datum]"),w=f.querySelector("select[name=wann]"),o=f.querySelector(".mxtr-nl");if(!dt||!w||!o||!dt.value)return;var a=dt.value.split("-"),t=new Date(Date.UTC(+a[0],+a[1]-1,+a[2])),v=new Date(t.getTime()-864e5),x=w.value;o.textContent=x==="mittag"?"Mittagsschlaf am "+j(t):(x==="hyp_mittag"?"Hypnagog mittags am "+j(t):(x==="hyp_abend"?"Hypnagog abends am "+j(t):"In der Nacht vom "+v.getUTCDate()+"."+(v.getUTCMonth()+1)+". auf den "+j(t)))}document.addEventListener("change",function(e){var f=e.target.closest&&e.target.closest("form");if(f&&f.querySelector(".mxtr-nl"))upd(f)});document.addEventListener("click",function(e){var b=e.target.closest(".mxtr-tb");if(b){var f=b.closest("form"),p=f.querySelector(".mxtr-pgi"+b.getAttribute("data-i"));if(p){p.hidden=!p.hidden;b.classList.toggle("on",!p.hidden)}return}var a=e.target.closest(".mxtr-sqadd");if(a){var w=a.closest("form").querySelector(".mxtr-sqs"),n=w.querySelectorAll(".mxtr-sq").length;if(n>=12)return;var d=document.createElement("div");d.className="mxtr-sq";d.innerHTML="<label>Sequenz "+(n+1)+"</label><textarea name=\"text[]\" rows=\"4\" maxlength=\"5000\" placeholder=\"Weitere Traumsequenz …\" aria-label=\"Traum\"></textarea>";w.appendChild(d);d.querySelector("textarea").focus()}});function all(){document.querySelectorAll("form").forEach(function(f){if(f.querySelector(".mxtr-nl"))upd(f)})}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",all);else all()})();</script>';
}
function mxtr_seq_form( $uid, $tag, $r = null ) {
	$heute = current_time( 'Y-m-d' ); $min = gmdate( 'Y-m-d', strtotime( $heute . ' -3660 days' ) ); $ea = $r ? mxtr_eindruck_lesen( $r->eindruck ) : array(); $wann = $r ? (string) $r->wann : 'nacht'; $art = $r ? (string) $r->art : 'traum';
	$hat = (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	$sel = function ( $name, $opts, $cur ) { $o = '<select name="' . esc_attr( $name ) . '" style="font-size:16px;max-width:100%">'; foreach ( $opts as $k => $l ) { $o .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $cur, (string) $k, false ) . '>' . esc_html( $l ) . '</option>'; } return $o . '</select>'; };
	$arten = mxtr_arten(); unset( $arten['nichts'] );
	$kachel = function ( $t, $k, $inhalt, $offen ) { return '<details class="mxtr-ein mxtr-eind"' . ( $offen ? ' open' : '' ) . '><summary><span>' . $t . '<small>' . $k . '</small></span><b aria-hidden="true">+</b></summary>' . $inhalt . '</details>'; };
	$mehr = '<p class="mxk-small mxtr-lab">Wie klar war die Erinnerung?</p>' . mxtr_chips( 'klarheit', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5' ), $r ? (int) $r->klarheit : 0, true )
		. '<p class="mxk-small mxtr-lab">Wie stark war das Gefühl?</p>' . mxtr_chips( 'intens', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5' ), (int) ( $ea['int'] ?? 0 ), true );
	if ( $r ) { $mehr .= '<p class="mxk-small mxtr-lab">Stimmung</p>' . mxtr_chips( 'mxtr_stimmung', mxtr_stimmungen(), (int) $r->stimmung, true ) . mxtr_chip_gruppen( $r->tags ); } // beim Bearbeiten bleiben schon gespeicherte Angaben erhalten
	$list = mxtr_essenzen(); $cur = $r ? (string) $r->essenz : '';
	$mehr .= '<p class="mxk-small mxtr-lab">Welche Essenz hast du genutzt?</p>';
	if ( $list ) { $mehr .= '<select name="essenz"><option value="">keine</option>'; foreach ( $list as $x ) { $mehr .= '<option value="' . esc_attr( $x ) . '"' . selected( $cur, $x, false ) . '>' . esc_html( $x ) . '</option>'; } $mehr .= '</select> <input type="text" class="mxtr-eigen" name="essenz_eigen" maxlength="80" value="' . esc_attr( $cur && ! in_array( $cur, $list, true ) ? $cur : '' ) . '" placeholder="oder eine andere Essenz">'; }
	else { $mehr .= '<input type="text" name="essenz" maxlength="80" value="' . esc_attr( $cur ) . '" placeholder="Name der Essenz">'; }
	$zeichen = '<textarea name="zeichen" rows="3" maxlength="500" placeholder="Zum Beispiel: Ich konnte plötzlich fliegen, aber ich dachte, das ist normal.">' . esc_textarea( (string) ( $ea['zeichen'] ?? '' ) ) . '</textarea>';
	$sq = isset( $ea['seq'] ) && is_array( $ea['seq'] ) && count( $ea['seq'] ) > 1 ? array_values( $ea['seq'] ) : array( $r ? (string) $r->text : '' ); $sqh = '';
	foreach ( $sq as $i => $t ) { $sqh .= '<div class="mxtr-sq"><label>Sequenz ' . ( $i + 1 ) . '</label><textarea name="text[]" rows="4" maxlength="5000" placeholder="' . ( 0 === $i ? 'Was hast du erlebt? Stichworte reichen.' : 'Weitere Traumsequenz …' ) . '" aria-label="Traum">' . esc_textarea( (string) $t ) . '</textarea></div>'; }
	$pan = array(
		array( '😴', 'Schlaf', mxtr_schlafdaten_html( $ea, true ), array_filter( array_keys( $ea ), function ( $k ) { return 0 === strpos( $k, 'sl_' ); } ) ),
		array( '✨', 'Eindrücke', mxtr_felder_html( $ea, true ), array_filter( array_keys( mxtr_felder() ), function ( $k ) use ( $ea ) { return ! empty( $ea[ $k ] ); } ) ),
		array( '🤪', 'Verrückte Zeichen', $zeichen, ! empty( $ea['zeichen'] ) ? array( 1 ) : array() ),
		array( '🔎', 'Weitere Angaben', $mehr, $r && ( (int) $r->klarheit || (int) $r->stimmung || '' !== (string) $r->tags || '' !== (string) $r->essenz ) ? array( 1 ) : array() ),
	); $tl = ''; $pp = '';
	foreach ( $pan as $i => $x ) { $on = ! empty( $x[3] ); $tl .= '<button type="button" class="mxtr-tb' . ( $on ? ' on' : '' ) . '" data-i="' . $i . '"><span>' . $x[0] . '</span>' . esc_html( $x[1] ) . '</button>'; $pp .= '<div class="mxtr-pg mxtr-pgi' . $i . '"' . ( $on ? '' : ' hidden' ) . '>' . $x[2] . '</div>'; }
	$h = mxtr_seq_js() . '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_speichern">' . wp_nonce_field( 'mxtr_speichern', '_wpnonce', true, false ) . ( $r ? '<input type="hidden" name="sid" value="' . (int) $r->id . '">' : '' )
		. '<div class="mxtr-dz"><label>Datum<input type="date" name="datum" value="' . esc_attr( $tag ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $heute ) . '"></label><label>Wann war es?' . $sel( 'wann', mxtr_wann(), $wann ) . '</label><label>Uhrzeit (freiwillig)<input type="time" name="uhr" value="' . esc_attr( $r ? (string) $r->uhr : '' ) . '"></label><label>Was war es?' . $sel( 'art', $arten, $art ) . '</label></div>'
		. '<p class="mxk-small" style="margin:6px 0 0"><b class="mxtr-nl"></b></p>'
		. '<p style="margin:6px 0 8px"><input type="text" name="titel" maxlength="80" value="' . esc_attr( (string) ( $ea['titel'] ?? '' ) ) . '" placeholder="Titel für diesen Traum" aria-label="Titel" style="width:100%;box-sizing:border-box"></p>'
		. '<div class="mxtr-sqs">' . $sqh . '</div><p style="margin:0 0 10px"><button type="button" class="mxtr-sqadd">+ Weitere Traumsequenz</button></p>'
		. '<div class="mxtr-bt"><button class="mxk-btn">' . ( $r ? 'Eintrag aktualisieren' : 'Eintrag speichern' ) . '</button>' . ( $r ? '' : '<button class="mxk-btn mxk-btn2" name="nichts" value="1" formnovalidate>Nichts erinnert</button>' ) . '<button type="button" class="mxk-btn mxk-btn2 mxtr-mfb" aria-expanded="' . ( $r ? 'true' : 'false' ) . '" onclick="var p=document.getElementById(\'mxtr-mfp\');p.hidden=!p.hidden;this.setAttribute(\'aria-expanded\',p.hidden?\'false\':\'true\');this.textContent=p.hidden?\'Mehr Angaben ▾\':\'Weniger ▴\'">' . ( $r ? 'Weniger ▴' : 'Mehr Angaben ▾' ) . '</button></div>'
		. '<div id="mxtr-mfp" class="mxtr-mf"' . ( $r ? '' : ' hidden' ) . '>'
		. '<div class="mxtr-tl">' . $tl . '</div>' . $pp
		. mxtr_alma_html( $hat ? $tag : '' ) . '</div>' . '</form>';
	return '<style>.mxtr-mf{margin:12px 0 0}.mxtr-mf[hidden]{display:none}.mxtr-bt{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 4px}.mxtr-bt .mxk-btn{width:100%!important;margin:0!important;box-sizing:border-box;padding:12px 8px!important;min-height:0!important;text-align:center;white-space:normal;line-height:1.2}@media(max-width:560px){.mxtr-bt{grid-template-columns:1fr 1fr}.mxtr-bt .mxk-btn:first-child{grid-column:1/-1}}.mxtr-sqadd{margin:0}.mxtr-dz{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0}@media(max-width:700px){.mxtr-dz{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxtr-dz label{display:flex;flex-direction:column;gap:4px;font-size:.9rem;min-width:0}.mxtr-dz input,.mxtr-dz select{width:100%;box-sizing:border-box;min-width:0;font-size:16px;padding:9px 10px}.mxtr-tl{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:14px 0 8px}@media(max-width:560px){.mxtr-tl{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxtr-tl .mxtr-tb,.mxtr-tl .mxtr-tb:hover,.mxtr-tl .mxtr-tb:focus{display:flex;flex-direction:column;align-items:center;gap:2px;padding:9px 4px;border-radius:14px;border:2px dashed #7c4dff!important;background:#f3efff!important;color:#14112b!important;font:inherit;font-size:13px;font-weight:700;line-height:1.15;cursor:pointer;box-shadow:none!important;text-align:center}.mxtr-tl .mxtr-tb span{font-size:20px}.mxtr-tl .mxtr-tb.on{border-style:solid!important;background:#e4d9ff!important}.mxtr-pg{margin:0 0 10px;padding:12px 14px;border-radius:14px;background:#f3efff;border:1px solid #cfc3f5}.mxtr-pg .mxtr-e{display:flex;gap:10px;align-items:center;margin:6px 0}.mxtr-pg .mxtr-e>span{flex:0 0 150px;font-size:.9rem}.mxtr-pg .mxtr-e select,.mxtr-pg .mxtr-e input{flex:1;min-width:0;width:100%;box-sizing:border-box;font-size:16px;padding:9px 10px;border-radius:10px;border:1px solid #cfc3f5;background:#fff}@media(max-width:560px){.mxtr-pg .mxtr-e{flex-direction:column;align-items:stretch;gap:2px}.mxtr-pg .mxtr-e>span{flex:none}}.mxtr-sq{margin:0 0 8px}.mxtr-sq label{display:block;font-weight:700;font-size:.9rem;margin:0 0 3px}.mxtr-sqadd,.mxtr-sqadd:hover,.mxtr-sqadd:focus{padding:8px 14px;border-radius:999px;border:2px solid #7c4dff!important;background:#fff!important;color:#4b2fd0!important;font:inherit;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none!important}.mxtr-dz{display:flex;flex-wrap:wrap;gap:12px;margin:0 0 4px}.mxtr-dz label{font-size:.9rem}.mxtr-dz input,.mxtr-dz select{font-size:16px}.mxtr-kk{margin:10px 0 4px}.mxtr-sn textarea{width:100%;min-height:110px;font-size:16px;box-sizing:border-box}.mxtr-bt{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;align-items:center}.mxtr-sn textarea{width:100%;min-height:96px;font-size:16px;box-sizing:border-box}.mxtr-sn .mxtr-bt{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;align-items:center}.mxtr-mehr{margin:14px 0}.mxtr-sum{display:flex;align-items:center;gap:10px;cursor:pointer;list-style:none;padding:16px 18px;border-radius:16px;background:#f3efff;border:2px solid #5b34d1;color:#14112b;font-weight:700;font-size:1.05rem;-webkit-tap-highlight-color:transparent}.mxtr-sum::-webkit-details-marker{display:none}.mxtr-sum span{flex:1}.mxtr-sum small{display:block;font-weight:400;font-size:.85rem;opacity:.75;margin-top:2px}.mxtr-sum i{flex:none;width:12px;height:12px;border-right:3px solid #5b34d1;border-bottom:3px solid #5b34d1;transform:rotate(45deg);margin:-4px 4px 0 0;transition:transform .2s}.mxtr-mehr[open]>.mxtr-sum i{transform:rotate(-135deg);margin:4px 4px 0 0}.mxtr-mehr[open]>.mxtr-sum{margin-bottom:12px}.mxtr-e{display:flex;gap:8px;align-items:center;margin:4px 0}.mxtr-e span{flex:0 0 86px;font-size:.9rem}.mxtr-e input{flex:1;min-width:0;font-size:16px}.mxtr-eoz{margin:6px 0}.mxtr-eo{display:inline-block;margin-right:10px}</style>' . $h;
}
add_action( 'admin_post_mxtr_loeschen', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_loeschen' );
	global $wpdb; $uid = get_current_user_id(); $tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) ); $sid = (int) ( $_POST['sid'] ?? 0 );
	if ( $sid ) { $r = $wpdb->get_row( $wpdb->prepare( 'SELECT id, tag FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', $sid, $uid ) ); if ( $r ) { $wpdb->delete( mxtr_t( 'seq' ), array( 'id' => $sid ) ); mxtr_seq_sync( $uid, $r->tag ); if ( ! (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s', $uid, $r->tag ) ) ) { mxtr_alma_set( $uid, $r->tag, false ); mxtr_luna_weg( $uid, $r->tag ); } } }
	elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tag ) ) { $wpdb->delete( mxtr_t( 'seq' ), array( 'user_id' => $uid, 'tag' => $tag ) ); $wpdb->delete( mxtr_t( 'eintrag' ), array( 'user_id' => $uid, 'tag' => $tag ) ); mxtr_alma_set( $uid, $tag, false ); mxtr_luna_weg( $uid, $tag ); }
	mxtr_zurueck( 'geloescht' );
} );
add_action( 'admin_post_mxtr_einst', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_einst' );
	update_user_meta( get_current_user_id(), 'mxtr_mail', empty( $_POST['mail'] ) ? '0' : '1' );
	if ( isset( $_POST['zurueck'] ) && 'bereich' === $_POST['zurueck'] ) { mxco_back( array( 'ansicht' => 'bereich' ) ); }
	mxtr_zurueck( 'einst' );
} );
add_action( 'admin_post_mxtr_export', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_export' );
	global $wpdb; $uid = get_current_user_id(); $fmt = 'csv' === ( $_POST['fmt'] ?? '' ) ? 'csv' : 'txt';
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag ASC LIMIT 5000', $uid ) );
	nocache_headers();
	header( 'Content-Type: ' . ( 'csv' === $fmt ? 'text/csv' : 'text/plain' ) . '; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="traumprotokoll-' . current_time( 'Y-m-d' ) . '.' . $fmt . '"' );
	$arten = mxtr_arten(); $vm = array(); foreach ( mxtr_vorsaetze( $uid, 5000 ) as $vr ) { $vm[ gmdate( 'Y-m-d', strtotime( $vr->tag . ' +1 day' ) ) ] = $vr; }
	if ( 'csv' === $fmt ) {
		echo "\xEF\xBB\xBF"; $o = fopen( 'php://output', 'w' );
		fputcsv( $o, array( 'Datum', 'Art', 'Klarheit', 'Stimmung', 'Eindrücke', 'Essenz', 'Intention am Abend davor', 'Text' ), ';' );
		foreach ( $rows as $r ) { $vi = $vm[ $r->tag ] ?? null; fputcsv( $o, array( $r->tag, $arten[ $r->art ] ?? $r->art, $r->klarheit ?: '', $r->stimmung ?: '', mxtr_tags_text( $r->tags ), $r->essenz, $vi ? ( mxtr_vtypen()[ $vi->art ] ?? '' ) . ': ' . $vi->text : '', $r->text ), ';' ); }
		fclose( $o ); exit;
	}
	echo "Mein Traumprotokoll (Matrixxer)\nExportiert am " . current_time( 'j.n.Y' ) . "\n\n";
	foreach ( $rows as $r ) {
		echo date_i18n( 'j. F Y', strtotime( $r->tag ) ) . ' · ' . ( $arten[ $r->art ] ?? $r->art ) . ( $r->klarheit ? ' · Klarheit ' . $r->klarheit . ' von 5' : '' ) . "\n";
		$tt = mxtr_tags_text( $r->tags ); if ( $tt ) { echo 'Eindrücke: ' . $tt . "\n"; }
		if ( $r->essenz ) { echo 'Essenz: ' . $r->essenz . "\n"; }
		if ( isset( $vm[ $r->tag ] ) ) { echo 'Intention am Abend davor (' . ( mxtr_vtypen()[ $vm[ $r->tag ]->art ] ?? '' ) . '): ' . $vm[ $r->tag ]->text . "\n"; }
		if ( '' !== $r->text ) { echo $r->text . "\n"; }
		echo "\n----------\n\n";
	}
	exit;
} );

// ---------------------------------------------------------------------------
// Einschlaf-Ritual: Intention pro Abend, passende gehirnkicker-Frequenz, Auswertung
// ---------------------------------------------------------------------------
function mxtr_vtypen() {
	return array( 'klar' => 'Klartraum', 'astral' => 'Astralreise', 'hypno' => 'Hypnagoger Zustand', 'erinnern' => 'Traumerinnerung', 'einschlafen' => 'Tief einschlafen', 'zirbel' => 'Zirbeldrüse und Drittes Auge' );
}
function mxtr_vlinks_std() {
	return array(
		'klar' => "Binaurale Beats für Klarträume | https://www.gehirnkicker.de/binaural-beats/luzide-traeume-klartraeume/",
		'astral' => "Astralreisen lernen mit Binaural Beats | https://www.gehirnkicker.de/astralreisen-im-schlaf/\nAußerkörperliche Erfahrung 8D | https://www.gehirnkicker.de/ausserkoerperliche-erfahrung-mit-8d-audio/",
		'hypno' => "Hypnagoger Zustand erreichen | https://www.gehirnkicker.de/hypnagoger-zustand-erreichen/",
		'erinnern' => "Binaurale Beats für Klarträume und Traumerinnerung | https://www.gehirnkicker.de/binaural-beats/luzide-traeume-klartraeume/",
		'einschlafen' => "Einschlafmusik und Einschlafhilfen | https://www.gehirnkicker.de/binaural-beats/einschlafmusik-und-einschlafhilfen/",
		'zirbel' => "Zirbeldrüse aktivieren | https://www.gehirnkicker.de/zirbeldruese-aktivieren/\nBinaurale Beats Zirbeldrüse und Drittes Auge | https://www.gehirnkicker.de/binaural-beats/zirbeldruese-drittes-auge/",
	);
}
function mxtr_vlinks( $typ ) {
	$opt = get_option( 'mxtr_vlinks', array() ); $std = mxtr_vlinks_std();
	$txt = is_array( $opt ) && isset( $opt[ $typ ] ) ? (string) $opt[ $typ ] : ( $std[ $typ ] ?? '' ); $o = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $txt ) as $z ) {
		$p = array_map( 'trim', explode( '|', $z, 2 ) ); if ( 2 !== count( $p ) || '' === $p[0] ) { continue; }
		$u = esc_url_raw( $p[1] ); if ( ! $u || 0 !== strpos( $u, 'http' ) ) { continue; } $o[] = array( $p[0], $u );
	}
	return $o;
}
function mxtr_vlinks_html( $typ ) {
	$l = mxtr_vlinks( $typ ); if ( ! $l ) { return ''; }
	$h = '<p class="mxk-small" style="margin:10px 0 4px">Passend zu deiner Intention von gehirnkicker.de:</p><p>';
	foreach ( $l as $x ) { $h .= '<a class="mxk-btn mxk-btn2 mxco-sm" style="margin:0 6px 6px 0" target="_blank" rel="noopener" href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>'; }
	return $h . '</p>';
}
function mxtr_vorsatz_abend() { return (int) current_time( 'G' ) < 5 ? gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -1 day' ) ) : current_time( 'Y-m-d' ); }
function mxtr_nacht_vorsatz( $uid, $traum_tag = '' ) {
	$traum_tag = $traum_tag ? $traum_tag : current_time( 'Y-m-d' );
	$abend = gmdate( 'Y-m-d', strtotime( $traum_tag . ' -1 day' ) );
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT art, text, tag FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, $abend ) );
}
function mxtr_nacht_vorsatz_html( $uid, $traum_tag ) {
	$v = mxtr_nacht_vorsatz( $uid, $traum_tag );
	if ( ! $v || '' === trim( (string) $v->text ) ) { return ''; }
	$typ = mxtr_vtypen()[ $v->art ] ?? '';
	return '<div class="mxtr-nachtint" style="margin:0 0 12px;padding:12px 14px;border-radius:14px;background:#f3efff;border:1px solid #d4c8f5"><p style="margin:0;line-height:1.4"><span class="mxk-small">Intention von letzter Nacht' . ( $typ ? ' (' . esc_html( $typ ) . ')' : '' ) . ':</span> <b>„' . esc_html( $v->text ) . '“</b></p></div>';
}
add_action( 'admin_post_mxtr_vorsatz', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_vorsatz' );
	global $wpdb; $uid = get_current_user_id();
	$tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) ); if ( ! mxtr_datum_ok( $tag ) ) { $tag = mxtr_vorsatz_abend(); }
	$art = sanitize_key( $_POST['vart'] ?? '' ); if ( ! isset( mxtr_vtypen()[ $art ] ) ) { mxtr_zurueck( 'vart', array( 'z' => time() ) ); }
	$text = mxtr_len( trim( sanitize_text_field( wp_unslash( $_POST['vtext'] ?? '' ) ) ), 400 );
	if ( '' === $text ) { mxtr_zurueck( 'vleer', array( 'z' => time() ) ); }
	if ( ! mxco_limit( $uid, 60 ) ) { mxtr_zurueck( 'zuviel' ); }
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'vorsatz' ), array( 'art' => $art, 'text' => $text ), array( 'id' => $id ) ); }
	else { $wpdb->insert( mxtr_t( 'vorsatz' ), array( 'user_id' => $uid, 'tag' => $tag, 'art' => $art, 'text' => $text, 'datum' => current_time( 'mysql' ) ) ); }
	// Zaehler "Einschlaf-Intention" mit abhaken
	if ( function_exists( 'mxz_t' ) ) {
		$z = mxz_t(); $da = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $z WHERE user_id=%d AND zaehler='einschlafen' AND tag=%s AND art='a' LIMIT 1", $uid, $tag ) );
		if ( ! $da ) { $wpdb->insert( $z, array( 'user_id' => $uid, 'zaehler' => 'einschlafen', 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
	}
	mxtr_zurueck( 'vorsatz', array( 'z' => time() ) );
} );
add_action( 'admin_post_mxtr_vloeschen', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_vloeschen' );
	global $wpdb; $uid = get_current_user_id(); $tag = sanitize_text_field( wp_unslash( $_POST['datum'] ?? '' ) );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tag ) ) { $wpdb->delete( mxtr_t( 'vorsatz' ), array( 'user_id' => $uid, 'tag' => $tag ) ); }
	mxtr_zurueck( 'vgeloescht' );
} );
// Erfolg einer Intention: Klartraum/Astral/Hypnagog = genau diese Art; sonst = irgendeine Erinnerung. null = noch kein Eintrag am Morgen danach
function mxtr_erfolg( $vart, $ea ) {
	if ( null === $ea || '' === $ea ) { return null; }
	if ( 'hypno' === $vart ) { return in_array( $ea, array( 'hypno', 'hypno_s', 'hypno_h' ), true ); }
	if ( in_array( $vart, array( 'klar', 'astral' ), true ) ) { return $ea === $vart; }
	return 'nichts' !== $ea;
}
function mxtr_vorsaetze( $uid, $limit = 400 ) {
	global $wpdb;
	$v = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT %d', $uid, $limit ) );
	$e = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 3000', $uid ) ); $m = array();
	foreach ( $e as $r ) { $m[ $r->tag ] = $r->art; }
	foreach ( $v as $r ) { $r->folge = $m[ gmdate( 'Y-m-d', strtotime( $r->tag . ' +1 day' ) ) ] ?? null; $r->erfolg = mxtr_erfolg( $r->art, $r->folge ); }
	return $v;
}
function mxtr_vorsatz_html( $uid ) {
	$abend = mxtr_vorsatz_abend(); $heute = current_time( 'Y-m-d' ); $v = mxtr_vorsaetze( $uid, 400 ); $arten = mxtr_arten(); $typen = mxtr_vtypen(); $akt = null;
	foreach ( $v as $r ) { if ( $r->tag === $abend ) { $akt = $r; break; } }
	$z = mxtr_zeichen_namen( $uid );
	$h = '<div class="mxk-card mxtr-rit" id="traumritual"><h3>🌙 Meine Intention</h3><style>.mxtr-rit .mxtr-mehr{border:0!important;padding:0!important;margin:0!important;background:none!important;box-shadow:none!important}</style><p class="mxk-small" style="margin:0 0 10px">Setz dir vor dem Einschlafen eine klare Absicht: Sie richtet deinen Geist aus und erhöht die Chance, im Traum bewusst zu werden. Wiederhole sie tagsüber und immer wieder als letzten Satz vor dem Schlafen.</p>';
	if ( $akt ) { $h .= '<p class="mxtr-heute">Gesetzt für ' . ( $abend === $heute ? 'heute Nacht' : 'den ' . esc_html( date_i18n( 'j. F', strtotime( $abend ) ) ) ) . ' (' . esc_html( $typen[ $akt->art ] ?? '' ) . '): <b>„' . esc_html( $akt->text ) . '“</b></p>'; }
	if ( $akt ) { $h .= '<button type="button" class="mxk-btn mxk-btn2" id="mxtr-vb" style="display:block!important;width:100%!important;max-width:100%!important;box-sizing:border-box!important;margin:0!important;padding:11px 8px!important;min-height:0!important;font-size:16px!important;white-space:normal" onclick="var f=document.getElementById(\'mxtr-vf\');f.hidden=!f.hidden;this.textContent=f.hidden?\'✏️ Intention bearbeiten\':\'Schließen\'">✏️ Intention bearbeiten</button>'; }
	$h .= '<div class="mxtr-mehr" id="mxtr-vf"' . ( $akt ? ' hidden style="margin-top:10px!important"' : '' ) . '>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_vorsatz">' . wp_nonce_field( 'mxtr_vorsatz', '_wpnonce', true, false )
		. '<div style="display:grid;grid-template-columns:auto minmax(0,1fr);gap:8px;margin:0 0 8px">' . '<input type="date" name="datum" aria-label="Für den Abend vom" title="Für den Abend vom" value="' . esc_attr( $abend ) . '" max="' . esc_attr( $heute ) . '" min="' . esc_attr( gmdate( 'Y-m-d', strtotime( $heute . ' -3660 days' ) ) ) . '" style="width:auto;font-size:16px;padding:9px">' . '<select name="vart" required aria-label="Wofür" style="width:100%;min-width:0;box-sizing:border-box;font-size:16px;padding:10px"><option value="">Wofür? Bitte wählen …</option>' . implode( '', array_map( function ( $kk, $ll ) use ( $akt ) { return '<option value="' . esc_attr( $kk ) . '"' . ( $akt && $akt->art === $kk ? ' selected' : '' ) . '>' . esc_html( $ll ) . '</option>'; }, array_keys( $typen ), array_values( $typen ) ) ) . '</select></select></div>'
		. '<div style="display:grid;gap:8px"><input type="text" name="vtext" placeholder="Deine Intention in eigenen Worten" maxlength="400" style="width:100%;min-width:0;box-sizing:border-box;font-size:16px" value="' . esc_attr( $akt ? $akt->text : '' ) . '" autocomplete="off" aria-label="Intention"><button class="mxk-btn" style="width:100%;padding:11px 16px;min-height:0">Intention gesetzt</button></div></form></div>'; if ( $akt ) { $h .= mxtr_vlinks_html( $akt->art ); }
	if ( empty( $GLOBALS['mxtr_ohne_verlauf'] ) ) { $h .= mxtr_vorsatz_verlauf( $v ); }
	if ( empty( $GLOBALS['mxtr_ohne_verlauf'] ) ) {
	$GLOBALS['mxtr_va'] = mxtr_vorsatz_auswertung( $v );
	}
	return $h . '</div>';
}
function mxtr_vorsatz_verlauf( $v ) {
	$typen = mxtr_vtypen(); $arten = mxtr_arten(); $h = '';
	$mit = array_values( array_filter( $v, function ( $r ) { return true; } ) );
	if ( $mit ) {
		$h .= '<h4>Deine letzten Intentionen</h4>';
		foreach ( array_slice( $mit, 0, 6 ) as $r ) {
			$ic = null === $r->erfolg ? '<span title="noch kein Eintrag am Morgen danach">&#9711;</span>' : ( $r->erfolg ? '<span title="hat geklappt">&#10003;</span>' : '<span title="diesmal nicht">&#8211;</span>' );
			$res = null === $r->erfolg ? 'noch offen' : ( $r->folge ? ( $arten[ $r->folge ] ?? '' ) : '' );
			$h .= '<p class="mxtr-vz">' . $ic . ' <b>' . esc_html( date_i18n( 'j.n.', strtotime( $r->tag ) ) ) . '</b> · ' . esc_html( $typen[ $r->art ] ?? '' ) . ': „' . esc_html( $r->text ) . '“ <span class="mxk-small">→ ' . esc_html( $res ) . '</span>'
				. ' <form method="post" class="mxbd-f" style="display:inline" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Intention löschen?\')"><input type="hidden" name="action" value="mxtr_vloeschen"><input type="hidden" name="datum" value="' . esc_attr( $r->tag ) . '">' . wp_nonce_field( 'mxtr_vloeschen', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm" style="padding:2px 8px">Löschen</button></form></p>';
		}
	}
	return $h;
}
function mxtr_vorsatz_auswertung( $v ) {
	$typen = mxtr_vtypen(); $mit = array_values( array_filter( $v, function ( $r ) { return null !== $r->erfolg; } ) );
	if ( ! $v ) { return ''; }
	$h = '<div class="mxk-card mxtr-aus"><h3>Welche Intention wirkt bei dir?</h3>';
	if ( count( $mit ) < 3 ) { return $h . '<p>Sobald du für mindestens 3 Nächte eine Intention gesetzt und am Morgen danach eingetragen hast, zeigt dir die Seite hier, was bei dir am besten klappt. Bisher: ' . (int) count( $mit ) . '.</p></div>'; }
	$grp = function ( $keyf ) use ( $mit ) { $g = array(); foreach ( $mit as $r ) { $k = $keyf( $r ); if ( ! isset( $g[ $k ] ) ) { $g[ $k ] = array( 'n' => 0, 'ok' => 0, 'label' => $r->text, 'art' => $r->art ); } $g[ $k ]['n']++; if ( $r->erfolg ) { $g[ $k ]['ok']++; } } return $g; };
	$nach_art = $grp( function ( $r ) { return $r->art; } );
	$h .= '<h4>Nach Art</h4>';
	uasort( $nach_art, function ( $a, $b ) { return $b['ok'] / max( 1, $b['n'] ) <=> $a['ok'] / max( 1, $a['n'] ); } );
	foreach ( $nach_art as $k => $g ) { $h .= '<p>' . esc_html( $typen[ $k ] ?? $k ) . ': <b>' . (int) $g['ok'] . ' von ' . (int) $g['n'] . '</b> Nächten (' . (int) round( 100 * $g['ok'] / $g['n'] ) . ' %)</p>'; }
	$nach_text = $grp( function ( $r ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $r->text ) ) : strtolower( trim( $r->text ) ); } );
	$nach_text = array_filter( $nach_text, function ( $g ) { return $g['n'] >= 2; } );
	if ( $nach_text ) {
		uasort( $nach_text, function ( $a, $b ) { return array( $b['ok'] / $b['n'], $b['n'] ) <=> array( $a['ok'] / $a['n'], $a['n'] ); } );
		$h .= '<h4>Nach Formulierung</h4>';
		foreach ( array_slice( $nach_text, 0, 5 ) as $g ) { $h .= '<p>„' . esc_html( $g['label'] ) . '“: <b>' . (int) $g['ok'] . ' von ' . (int) $g['n'] . '</b> (' . (int) round( 100 * $g['ok'] / $g['n'] ) . ' %)</p>'; }
		$beste = reset( $nach_text );
		if ( $beste['ok'] > 0 ) { $h .= '<p>Am besten hat bei dir bisher <b>„' . esc_html( $beste['label'] ) . '“</b> geklappt.</p>'; }
	} else { $h .= '<p class="mxk-small">Setzt du dieselbe Formulierung mindestens zweimal, vergleicht die Seite auch einzelne Formulierungen.</p>'; }
	return $h . '<p class="mxk-small">Als geklappt zählt bei Klartraum, Astralreise und Hypnagogem Zustand genau diese Erfahrung am Morgen danach, sonst jede erinnerte Nacht. Das ist ein Muster in deinen eigenen Einträgen.</p></div>';
}

// Traumzeichen: EINE Liste für Traumjournal, Nachtlabor und Klartraum-Unterricht (user_meta mxnl_zeichen, je Eintrag n = Name, b = Notiz).
// Beim ersten Aufruf werden die alten getrennten Listen (mxtr_zeichen, mxkl_zeichen) einmalig übernommen.
function mxtr_zeichen_klein( $s ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $s ) ) : strtolower( trim( (string) $s ) ); }
function mxtr_zeichen_liste( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( ! $uid ) { return array(); }
	$z = get_user_meta( $uid, 'mxnl_zeichen', true ); $z = is_array( $z ) ? array_values( array_filter( $z, function ( $x ) { return is_array( $x ) && '' !== trim( (string) ( $x['n'] ?? '' ) ); } ) ) : array();
	if ( ! get_user_meta( $uid, 'mxtr_zeichen_eins', true ) ) {
		$da = array(); foreach ( $z as $x ) { $da[ mxtr_zeichen_klein( $x['n'] ) ] = 1; }
		$alt = get_user_meta( $uid, 'mxkl_zeichen', true );
		foreach ( (array) $alt as $x ) { if ( is_array( $x ) && '' !== trim( (string) ( $x['n'] ?? '' ) ) && ! isset( $da[ mxtr_zeichen_klein( $x['n'] ) ] ) ) { $z[] = array( 'n' => (string) $x['n'], 'b' => (string) ( $x['b'] ?? '' ) ); $da[ mxtr_zeichen_klein( $x['n'] ) ] = 1; } }
		$alt = get_user_meta( $uid, 'mxtr_zeichen', true );
		foreach ( (array) $alt as $x ) { if ( is_string( $x ) && '' !== trim( $x ) && ! isset( $da[ mxtr_zeichen_klein( $x ) ] ) ) { $z[] = array( 'n' => $x, 'b' => '' ); $da[ mxtr_zeichen_klein( $x ) ] = 1; } }
		update_user_meta( $uid, 'mxnl_zeichen', array_slice( $z, 0, 60 ) ); update_user_meta( $uid, 'mxtr_zeichen_eins', 1 );
	}
	return $z;
}
function mxtr_zeichen_speichern( $uid, $z ) { update_user_meta( (int) $uid, 'mxnl_zeichen', array_slice( array_values( $z ), 0, 60 ) ); }
function mxtr_zeichen_namen( $uid = 0 ) { return array_map( function ( $x ) { return (string) $x['n']; }, mxtr_zeichen_liste( $uid ) ); }
// Ein Zeichen hinzufügen (wenn noch nicht da) oder per Index entfernen; gemeinsam für alle Formulare
// Ein Traumzeichen ist ein Wort oder eine kurze Wendung (höchstens 4 Wörter, 40 Zeichen), kein ganzer Satz
function mxtr_zeichen_ok( $n ) {
	$n = trim( (string) $n ); $l = function_exists( 'mb_strlen' ) ? mb_strlen( $n ) : strlen( $n );
	return '' !== $n && $l <= 40 && count( preg_split( '/\s+/u', $n ) ) <= 4;
}
function mxtr_zeichen_aendern( $uid, $was, $name = '', $notiz = '', $i = -1 ) {
	$z = mxtr_zeichen_liste( $uid );
	if ( 'add' === $was && '' !== trim( $name ) && mxtr_zeichen_ok( $name ) ) {
		$da = false; foreach ( $z as $x ) { if ( mxtr_zeichen_klein( $x['n'] ) === mxtr_zeichen_klein( $name ) ) { $da = true; } }
		if ( ! $da ) { $z[] = array( 'n' => $name, 'b' => $notiz ); }
	} elseif ( 'del' === $was && isset( $z[ $i ] ) ) { unset( $z[ $i ] ); }
	mxtr_zeichen_speichern( $uid, $z );
}
// Traumzeichen-Vorschläge: was in deinen Eintraegen immer wiederkommt, als persoenlicher Ausloeser fuer den Realitaetscheck
function mxtr_stopwoerter() {
	return array_flip( explode( ' ', 'aber alle allem allen aller alles also andere anderen auch dass dann dazu dein deine dich dies diese diesem diesen dieser dieses doch dort durch eine einem einen einer eines einfach etwas euch gewesen habe haben hatte hatten hier immer jetzt kann konnte machen mehr mein meine meiner mich mir nach nicht noch nur ohne oder schon sehr sein seine sich sind sogar sowie über und uns unter viel viele waren warum was weil wenn werden wieder wird wir wollte worden wurde wurden zum zur zwar zwischen dabei danach davor damit daran darauf darin daher dafür davon gleich plötzlich irgendwie irgendwo glaube später vorher traum träume geträumt nacht heute gestern morgen kurz dann waren war ist bin bist sah sehen sehe sagte gesagt gehen ging kam kommen kamen wollen mussten musste wusste wissen weiß würde könnte hätte' ) );
}
function mxtr_zeichen_kandidaten( $uid ) {
	global $wpdb; $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT eindruck, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 400', $uid ) );
	$low = function ( $s ) { return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s ) : strtolower( $s ); };
	$stop = mxtr_stopwoerter(); $ph = array(); $wo = array();
	foreach ( $rows as $r ) {
		$seen = array();
		foreach ( mxtr_eindruck_lesen( $r->eindruck ) as $ek => $val ) {
			if ( 0 === strpos( (string) $ek, 'sl_' ) || 'schlaf' === $ek ) { continue; }
			foreach ( preg_split( '/[,;·\/\n]+/u', (string) $val ) as $p ) {
				$p = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/[^\p{L}\p{N} -]+/u', ' ', $low( $p ) ) ) ); $len = function_exists( 'mb_strlen' ) ? mb_strlen( $p ) : strlen( $p );
				if ( $len < 3 || $len > 30 || substr_count( $p, ' ' ) > 2 || isset( $seen[ $p ] ) ) { continue; } $seen[ $p ] = 1; $ph[ $p ] = ( $ph[ $p ] ?? 0 ) + 1;
			}
		}
		$seen = array();
		preg_match_all( '/\p{L}{5,}/u', $low( (string) $r->text ), $mm );
		foreach ( $mm[0] as $w ) { if ( isset( $stop[ $w ] ) || isset( $seen[ $w ] ) ) { continue; } $seen[ $w ] = 1; $wo[ $w ] = ( $wo[ $w ] ?? 0 ) + 1; }
	}
	$out = array();
	foreach ( $ph as $k => $n ) { if ( $n >= 2 ) { $out[ $k ] = $n; } }
	foreach ( $wo as $k => $n ) { if ( $n >= 3 && ! isset( $out[ $k ] ) ) { $out[ $k ] = $n; } }
	arsort( $out ); return array_slice( $out, 0, 10, true );
}
add_action( 'admin_post_mxtr_zeichen', function () {
	mxco_need_login(); check_admin_referer( 'mxtr_zeichen' );
	$uid = get_current_user_id();
	// Vorschläge: angehakt = in der Liste, abgehakt = raus. Eigene Zeichen kommen dazu. Alles in der gemeinsamen Liste.
	$an = array(); foreach ( (array) ( $_POST['zeichen'] ?? array() ) as $x ) { $an[ mxtr_zeichen_klein( sanitize_text_field( wp_unslash( (string) $x ) ) ) ] = 1; }
	$z = mxtr_zeichen_liste( $uid ); $kand = array_keys( mxtr_zeichen_kandidaten( $uid ) ); $neu = array(); $hat = array();
	foreach ( $z as $x ) { $k = mxtr_zeichen_klein( $x['n'] ); if ( in_array( $k, $kand, true ) && ! isset( $an[ $k ] ) ) { continue; } $neu[] = $x; $hat[ $k ] = 1; }
	foreach ( $an as $k => $_ ) { if ( '' !== $k && ! isset( $hat[ $k ] ) && in_array( $k, $kand, true ) ) { $neu[] = array( 'n' => $k, 'b' => '' ); $hat[ $k ] = 1; } }
	$e = mxtr_len( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['zeichen_neu'] ?? '' ) ) ) ), 60 );
	if ( '' !== $e && ! isset( $hat[ mxtr_zeichen_klein( $e ) ] ) ) { $neu[] = array( 'n' => $e, 'b' => '' ); }
	mxtr_zeichen_speichern( $uid, $neu );
	mxtr_zurueck( 'zeichen' );
} );
function mxtr_zeichen_html( $uid ) {
	$z = mxtr_zeichen_namen( $uid ); $zk = array_map( 'mxtr_zeichen_klein', $z ); $k = mxtr_zeichen_kandidaten( $uid );
	$h = '<div class="mxk-card mxtr-zei" id="traumzeichen"><h3>Deine Traumzeichen</h3>';
	if ( $z ) { $h .= '<p>Aktuell gemerkt: <b>' . esc_html( implode( ', ', $z ) ) . '</b>. Wenn dir eins davon im Alltag begegnet, ist das dein Moment für den Realitätscheck.</p>'; }
	$h .= '<p class="mxk-small">' . ( $k ? 'Das kommt in deinen Einträgen immer wieder vor. Hake an, was dein Traumzeichen sein soll. Begegnet es dir, fragst du dich: Träume ich gerade?' : 'Sobald etwas in deinen Einträgen mehrfach vorkommt, erscheint es hier. Du kannst dir auch jetzt schon ein eigenes Zeichen merken.' ) . '</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_zeichen">' . wp_nonce_field( 'mxtr_zeichen', '_wpnonce', true, false );
	if ( $k ) { $h .= '<div class="mxtr-chips">'; foreach ( $k as $w => $n ) { $h .= '<label class="mxtr-chip"><input type="checkbox" name="zeichen[]" value="' . esc_attr( $w ) . '"' . checked( in_array( mxtr_zeichen_klein( $w ), $zk, true ), true, false ) . '><span>' . esc_html( $w ) . ' · ' . (int) $n . 'x</span></label>'; } $h .= '</div>'; }
	$h .= '<input type="text" class="mxtr-eigen" name="zeichen_neu" maxlength="60" value="" placeholder="Oder ein eigenes Zeichen dazu">'
		. '<p><button class="mxk-btn">Speichern</button>' . ( function_exists( 'mxnl_url' ) ? ' <a class="mxk-btn mxk-btn2" href="' . esc_url( mxnl_url( 'zeichen' ) ) . '">Alle Traumzeichen mit Notizen</a>' : '' ) . '</p></form></div>';
	return $h;
}
// Wochenrueckblick in zwei Saetzen
function mxtr_woche_kurz( $uid ) {
	global $wpdb; $a = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -6 days' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s LIMIT 20', $uid, $a ) );
	if ( ! $rows ) { return ''; } $r = 0; $k = 0; foreach ( $rows as $x ) { if ( 'nichts' !== $x->art ) { $r++; } if ( 'klar' === $x->art ) { $k++; } }
	return '7 Tage: ' . count( $rows ) . ' Einträge, ' . $r . ' erinnert' . ( $k ? ', ' . $k . ( 1 === $k ? ' Klartraum' : ' Klarträume' ) : '' );
}
function mxtr_wochenrueckblick( $uid ) {
	global $wpdb; $h = current_time( 'Y-m-d' ); $a = gmdate( 'Y-m-d', strtotime( $h . ' -6 days' ) ); $b = gmdate( 'Y-m-d', strtotime( $h . ' -13 days' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag DESC LIMIT 20', $uid, $b ) );
	$n = 0; $r = 0; $k = 0; $n2 = 0; $r2 = 0;
	foreach ( $rows as $x ) {
		if ( $x->tag >= $a ) { $n++; if ( 'nichts' !== $x->art ) { $r++; } if ( 'klar' === $x->art ) { $k++; } }
		else { $n2++; if ( 'nichts' !== $x->art ) { $r2++; } }
	}
	if ( ! $n ) { return ''; }
	$s1 = 'In den letzten 7 Tagen hast du ' . $n . ( 1 === $n ? ' Mal' : ' Mal' ) . ' eingetragen und dich an ' . $r . ( 1 === $r ? ' Nacht' : ' Nächte' ) . ' erinnert' . ( $k ? ', davon ' . $k . ( 1 === $k ? ' Klartraum' : ' Klarträume' ) : '' ) . '.';
	if ( ! $n2 ) { $s2 = 'Schön, dass du dranbleibst. Mit jedem Eintrag wird die Erinnerung leichter.'; }
	elseif ( $r > $r2 ) { $s2 = 'Das sind ' . ( $r - $r2 ) . ' mehr als in der Woche davor, deine Erinnerung wächst.'; }
	elseif ( $r === $r2 ) { $s2 = 'Das ist genauso viel wie in der Woche davor, bleib einfach dran.'; }
	else { $s2 = 'Das ist etwas weniger als in der Woche davor, das schwankt ganz normal. Trag einfach weiter ein.'; }
	return '<div class="mxk-card mxtr-rueck"><h3>Deine Woche</h3><p>' . esc_html( $s1 . ' ' . $s2 ) . '</p></div>';
}
function mxtr_tags_text( $tags ) { $o = array(); foreach ( array_filter( explode( ',', (string) $tags ) ) as $x ) { $l = mxtr_tag_label( $x ); if ( $l ) { $o[] = $l; } } return implode( ', ', $o ); }
add_action( 'delete_user', function ( $uid ) {
	global $wpdb; $wpdb->delete( mxtr_t( 'eintrag' ), array( 'user_id' => $uid ) ); $wpdb->delete( mxtr_t( 'seq' ), array( 'user_id' => $uid ) ); $wpdb->delete( mxtr_t( 'tb' ), array( 'user_id' => $uid ) ); $wpdb->delete( mxtr_t( 'vorsatz' ), array( 'user_id' => $uid ) );
} );

// ---------------------------------------------------------------------------
// Zahlen und Auswertung
// ---------------------------------------------------------------------------
function mxtr_stats( $uid ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag ASC LIMIT 3000', $uid ) );
	$best = 0; $run = 0; $prev = ''; $klar = 0; $astral = 0;
	foreach ( $rows as $r ) {
		$run = ( $prev && gmdate( 'Y-m-d', strtotime( $prev . ' +1 day' ) ) === $r->tag ) ? $run + 1 : 1; if ( $run > $best ) { $best = $run; } $prev = $r->tag;
		if ( 'klar' === $r->art ) { $klar++; } if ( 'astral' === $r->art ) { $astral++; }
	}
	return array( 'tr' => count( $rows ), 'trserie' => $best, 'klar' => $klar, 'astral' => $astral );
}
function mxtr_serie_aktuell( $uid ) {
	global $wpdb;
	$days = $wpdb->get_col( $wpdb->prepare( 'SELECT tag FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 400', $uid ) );
	if ( ! $days ) { return 0; }
	$today = current_time( 'Y-m-d' ); $yest = gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) );
	if ( $days[0] !== $today && $days[0] !== $yest ) { return 0; }
	$n = 0; $cur = $days[0]; foreach ( $days as $d ) { if ( $d === $cur ) { $n++; $cur = gmdate( 'Y-m-d', strtotime( $cur . ' -1 day' ) ); } else { break; } }
	return $n;
}
function mxtr_quote( $rows ) { if ( ! $rows ) { return 0; } $n = 0; foreach ( $rows as $r ) { if ( 'nichts' !== $r->art ) { $n++; } } return (int) round( 100 * $n / count( $rows ) ); }
function mxtr_auswertung( $uid ) {
	global $wpdb;
	$alle = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 1000', $uid ) );
	$h = '<div class="mxk-card mxtr-aus" id="traumaus"><h3>Deine Auswertung</h3>';
	if ( count( $alle ) < 3 ) {
		return $h . '<p>Trage ein paar Tage ein, dann zeigt dir die Seite hier, wie oft du dich erinnerst, wie klar es ist und was bei dir immer wiederkommt. Schon ab 3 Einträgen geht es los. Auch „Nichts erinnert“ zählt, denn so sieht man den Fortschritt am besten.</p></div>';
	}
	$g30 = strtotime( current_time( 'Y-m-d' ) . ' -30 days' );
	$l30 = array_values( array_filter( $alle, function ( $r ) use ( $g30 ) { return strtotime( $r->tag ) >= $g30; } ) );
	$q = mxtr_quote( $l30 ); $klar30 = 0; $ast30 = 0; $ks = 0; $kn = 0;
	foreach ( $l30 as $r ) { if ( 'klar' === $r->art ) { $klar30++; } if ( 'astral' === $r->art ) { $ast30++; } if ( $r->klarheit ) { $ks += $r->klarheit; $kn++; } }
	$st = mxtr_stats( $uid );
	$monat = 'monat' === ( isset( $_GET['stat'] ) ? sanitize_key( wp_unslash( $_GET['stat'] ) ) : '' ); $heute = current_time( 'Y-m-d' );
	$von = $monat ? substr( $heute, 0, 8 ) . '01' : gmdate( 'Y-m-d', strtotime( $heute . ' -6 days' ) ); $tage = $monat ? (int) substr( $heute, 8, 2 ) : 7;
	$per = array_values( array_filter( $alle, function ( $r ) use ( $von ) { return $r->tag >= $von; } ) ); $pk = 0; foreach ( $per as $r ) { if ( 'klar' === $r->art ) { $pk++; } }
	$h .= '<p class="mxtr-umsch"><a class="mxk-btn' . ( $monat ? ' mxk-btn2' : '' ) . ' mxco-sm" href="' . esc_url( remove_query_arg( 'stat', $GLOBALS['mxtr_aus_base'] ?? mxco_url( array( 'ansicht' => 'traum' ) ) ) . '#traumaus' ) . '">Woche</a> <a class="mxk-btn' . ( $monat ? '' : ' mxk-btn2' ) . ' mxco-sm" href="' . esc_url( add_query_arg( 'stat', 'monat', $GLOBALS['mxtr_aus_base'] ?? mxco_url( array( 'ansicht' => 'traum' ) ) ) . '#traumaus' ) . '">Monat</a></p>'
		. '<div class="mxtr-zahlen">'
		. '<div><b>' . (int) count( $per ) . ' von ' . (int) $tage . '</b><span>Tage eingetragen (' . ( $monat ? 'dieser Monat' : 'letzte 7 Tage' ) . ')</span></div>'
		. '<div><b>' . (int) mxtr_quote( $per ) . ' %</b><span>mit Erinnerung (' . ( $monat ? 'Monat' : 'Woche' ) . ')</span></div>'
		. '<div><b>' . (int) mxtr_serie_aktuell( $uid ) . '</b><span>Tage Serie aktuell, beste ' . (int) $st['trserie'] . '</span></div>'
		. '<div><b>' . (int) $pk . '</b><span>Klarträume (' . ( $monat ? 'Monat' : 'Woche' ) . ')</span></div></div><h4>Gesamt</h4>';
	$h .= '<div class="mxtr-zahlen">'
		. '<div><b>' . (int) count( $l30 ) . '</b><span>Einträge in 30 Tagen</span></div>'
		. '<div><b>' . (int) $q . ' %</b><span>mit Erinnerung</span></div>'
		. '<div><b>' . ( $kn ? number_format_i18n( $ks / $kn, 1 ) : '–' ) . '</b><span>Ø Klarheit (1–5)</span></div>'
		. '<div><b>' . (int) $st['klar'] . '</b><span>Klarträume gesamt' . ( $klar30 ? ' (' . (int) $klar30 . ' in 30 Tagen)' : '' ) . '</span></div>'
		. '<div><b>' . (int) $st['astral'] . '</b><span>Astralreisen gesamt' . ( $ast30 ? ' (' . (int) $ast30 . ' in 30 Tagen)' : '' ) . '</span></div></div>';
	// Verlauf: erinnerte Naechte der letzten 8 Wochen bzw. 6 Monate
	$wk = array(); $fmt = $monat ? 'Y-m' : 'o-W';
	if ( $monat ) { for ( $i = 5; $i >= 0; $i-- ) { $wk[ gmdate( 'Y-m', strtotime( substr( $heute, 0, 8 ) . '01 -' . $i . ' months' ) ) ] = array(); } }
	else { for ( $i = 7; $i >= 0; $i-- ) { $wk[ gmdate( 'o-W', strtotime( $heute . ' -' . $i . ' weeks' ) ) ] = array(); } }
	foreach ( $alle as $r ) { $k = gmdate( $fmt, strtotime( $r->tag ) ); if ( isset( $wk[ $k ] ) ) { $wk[ $k ][] = $r; } }
	$h .= '<h4>Erinnerte Nächte pro ' . ( $monat ? 'Monat' : 'Woche' ) . '</h4><div class="mxtr-bars" role="img" aria-label="Erinnerte Nächte">';
	$i = 0; $cnt_w = count( $wk );
	foreach ( $wk as $k => $rs ) {
		$i++; $n = 0; foreach ( $rs as $r ) { if ( 'nichts' !== $r->art ) { $n++; } }
		$mx = $monat ? (int) gmdate( 't', strtotime( $k . '-01' ) ) : 7;
		$lab = $i === $cnt_w ? 'jetzt' : ( $monat ? date_i18n( 'M', strtotime( $k . '-01' ) ) : '' );
		$h .= '<div class="mxtr-bar" title="' . esc_attr( $n . ' von ' . count( $rs ) . ' Einträgen mit Erinnerung' ) . '"><span style="height:' . (int) min( 100, $n * 100 / $mx ) . '%"></span><em>' . esc_html( $lab ) . '</em><b>' . ( $n ?: '' ) . '</b></div>';
	}
	$h .= '</div><p class="mxk-small">Höhere Balken heißen: Du erinnerst dich öfter.</p>';
	// Haeufigstes
	$cnt = array();
	foreach ( $alle as $r ) { foreach ( array_filter( explode( ',', (string) $r->tags ) ) as $x ) { $cnt[ $x ] = ( $cnt[ $x ] ?? 0 ) + 1; } }
	$tb = $wpdb->get_col( $wpdb->prepare( 'SELECT tags FROM ' . mxtr_t( 'tb' ) . ' WHERE user_id=%d LIMIT 1000', $uid ) );
	foreach ( $tb as $tg ) { foreach ( array_filter( explode( ',', (string) $tg ) ) as $x ) { $cnt[ $x ] = ( $cnt[ $x ] ?? 0 ) + 1; } }
	if ( $cnt ) {
		$h .= '<h4>Was bei dir immer wiederkommt</h4>';
		foreach ( mxtr_kat() as $k => $d ) {
			$c = array(); foreach ( $cnt as $x => $n ) { if ( 0 === strpos( $x, $k . ':' ) ) { $c[ $x ] = $n; } }
			if ( ! $c ) { continue; } arsort( $c ); $c = array_slice( $c, 0, 3, true ); $p = array();
			foreach ( $c as $x => $n ) { $p[] = '<span class="mxtr-pill">' . esc_html( mxtr_tag_label( $x ) ) . ' · ' . (int) $n . 'x</span>'; }
			$h .= '<p class="mxtr-pills"><span class="mxk-small">' . esc_html( $d[0] ) . ':</span> ' . implode( '', $p ) . '</p>';
		}
	}
	// Essenz-Vergleich
	if ( count( $alle ) >= 15 ) {
		$gr = array(); foreach ( $alle as $r ) { if ( '' !== trim( $r->essenz ) ) { $gr[ mb_strtolower( trim( $r->essenz ) ) ][] = $r; } }
		$zeilen = array();
		foreach ( $gr as $name => $rs ) {
			if ( count( $rs ) < 4 ) { continue; }
			$ids = array(); foreach ( $rs as $r ) { $ids[ $r->id ] = 1; }
			$rest = array_values( array_filter( $alle, function ( $r ) use ( $ids ) { return ! isset( $ids[ $r->id ] ); } ) );
			if ( count( $rest ) < 4 ) { continue; }
			$a = mxtr_quote( $rs ); $b = mxtr_quote( $rest ); $diff = $a - $b;
			if ( abs( $diff ) >= 10 ) { $zeilen[] = array( abs( $diff ), 'An Tagen mit <b>' . esc_html( $rs[0]->essenz ) . '</b> (' . count( $rs ) . ' Einträge) hast du dich in ' . $a . ' % der Einträge erinnert, an den übrigen Tagen in ' . $b . ' %.' ); }
		}
		rsort( $zeilen );
		$h .= '<h4>Essenzen im Vergleich</h4>';
		if ( $zeilen ) { foreach ( array_slice( $zeilen, 0, 3 ) as $z ) { $h .= '<p>' . $z[1] . '</p>'; } }
		else { $h .= '<p>Bisher zeigt sich noch kein klarer Unterschied. Das ist normal. Trage weiter die Essenz mit ein, dann wird der Vergleich genauer.</p>'; }
		$h .= '<p class="mxk-small">Das ist ein Muster in deinen eigenen Einträgen.</p>';
	} else {
		$h .= '<p class="mxk-small">Ab 15 Einträgen vergleicht die Seite auch, wie du dich mit und ohne bestimmte Essenzen erinnerst. Du hast ' . (int) count( $alle ) . '.</p>';
	}
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Ansicht
// ---------------------------------------------------------------------------

// Zeitangabe eines Eintrags: Nachtschlaf = "Nacht vom 25.10. auf den 26.10.", Mittagsschlaf = "Mittagsschlaf am 26.10."
function mxtr_zeit_label( $tag, $schlaf = '', $jahr = true ) {
	$t = strtotime( $tag . ' 12:00:00 UTC' ); if ( ! $t ) { return esc_html( $tag ); }
	$f = $jahr ? 'j.n.Y' : 'j.n.';
	if ( 'mittag' === $schlaf ) { return 'Mittagsschlaf am ' . gmdate( $f, $t ); }
	return 'Nacht vom ' . gmdate( 'j.n.', $t - DAY_IN_SECONDS ) . ' auf den ' . gmdate( $f, $t );
}
function mxtr_nacht_js() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<script>(function(){function ft(s){var p=s.split("-");return p.length===3?(+p[2])+"."+(+p[1])+".":""}function ps(v){var a=v.split("-"),t=new Date(Date.UTC(+a[0],+a[1]-1,+a[2]));return t}function upd(f){var dt=f.querySelector("input[name=datum]"),o=f.querySelector(".mxtr-nl");if(!dt||!o||!dt.value)return;var r=f.querySelector("input[name=schlaf]:checked"),m=r&&r.value==="mittag",t=ps(dt.value),v=new Date(t.getTime()-864e5);var j=t.getUTCDate()+"."+(t.getUTCMonth()+1)+"."+t.getUTCFullYear();o.textContent=m?"Mittagsschlaf am "+j:"In der Nacht vom "+v.getUTCDate()+"."+(v.getUTCMonth()+1)+". auf den "+j}'
		. 'function all(){document.querySelectorAll("form").forEach(function(f){if(f.querySelector(".mxtr-nl"))upd(f)})}document.addEventListener("change",function(e){var f=e.target.closest&&e.target.closest("form");if(f&&f.querySelector(".mxtr-nl"))upd(f)});if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",all);else all()})();</script>';
}
function mxtr_form_html( $uid, $tag, $r = null ) {
	return '<div class="mxk-card mxtr-sn" id="traumform"><h3>' . ( $r ? 'Eintrag bearbeiten' : 'Eintrag vom ' . esc_html( date_i18n( 'j. F', strtotime( $tag ) ) ) ) . '</h3>' . mxtr_seq_form( $uid, $tag, $r ) . '</div>';
}
function mxtr_schnell_html( $uid, $heute ) {
	$n = (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) );
	// Schon etwas fuer heute gespeichert: Formular oben bleibt leer, die Intention von letzter Nacht und die heutigen Eintraege stehen darunter
	return '<p class="mxk-small mxtr-priv" style="margin:0 0 10px;text-align:center">🔒 <b>Privat.</b> Nur du siehst deine Einträge.</p>'
		. '<div class="mxk-card mxtr-sn" id="traumschnell"><h3>✍️ Neuer Eintrag</h3>'
		. ( $n > 0 ? '' : mxtr_nacht_vorsatz_html( $uid, $heute ) ) . mxtr_seq_form( $uid, $heute ) . '</div>' . ( $n > 0 ? mxtr_heute_html( $uid, $heute ) : '' );
}
function mxtr_heute_html( $uid, $heute ) {
	global $wpdb; $rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s ORDER BY id DESC', $uid, $heute ) ); if ( ! $rows ) { return ''; }
	$arten = mxtr_arten(); $h = '<div class="mxk-card mxtr-heute" id="traumheute"><h3>📖 Heute eingetragen</h3>' . mxtr_nacht_vorsatz_html( $uid, $heute );
	foreach ( $rows as $r ) {
		$h .= '<div class="mxk-card mxco-entry"><div class="mxco-meta">' . mxtr_titel_html( $r ) . '<b>' . esc_html( mxtr_seq_label( $r ) ) . '</b> · ' . esc_html( $arten[ $r->art ] ?? '' ) . ( $r->klarheit ? ' · Klarheit ' . (int) $r->klarheit . '/5' : '' ) . ( $r->essenz ? ' · ' . esc_html( $r->essenz ) : '' ) . mxtr_extra( $r ) . '</div>'
			. mxtr_tag_chips_ro( $r->tags, (int) $r->stimmung ) . mxtr_seq_text_html( $r ) . mxtr_eindruck_ro( $r->eindruck )
			. '<div class="mxco-actions"><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxco_url( array( 'ansicht' => 'traum', 'sid' => (int) $r->id ) ) . '#traumform' ) . '">✏️ Bearbeiten</a>'
			. '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Eintrag löschen?\')"><input type="hidden" name="action" value="mxtr_loeschen"><input type="hidden" name="sid" value="' . (int) $r->id . '">' . wp_nonce_field( 'mxtr_loeschen', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">🗑 Löschen</button></form></div>'
			. '</div>';
	}
	return $h . '</div>';
}
// Erinnerungs-Mail und Export des Traumjournals (steht unter der Traumliste und in den Einstellungen)
function mxtr_fuss_html( $uid ) {
	$exp = function ( $f, $l ) { return '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_export"><input type="hidden" name="fmt" value="' . $f . '">' . wp_nonce_field( 'mxtr_export', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">' . $l . '</button></form>'; };
	$fuss = '<div class="mxk-card mxbd-fuss"><form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtr_einst">' . wp_nonce_field( 'mxtr_einst', '_wpnonce', true, false )
		. '<label class="mxk-small"><input type="checkbox" name="mail" value="1"' . checked( '1', (string) get_user_meta( $uid, 'mxtr_mail', true ), false ) . ' onchange="this.form.submit()"> Morgens eine kurze Erinnerungs-Mail bekommen</label></form>'
		. '<div class="mxbd-aktionen">' . $exp( 'txt', 'Als Text herunterladen' ) . $exp( 'csv', 'Als Tabelle (CSV)' ) . '</div></div>';
	return $fuss;
}
function mxtr_html( $uid, $teil = 'alles' ) {
	global $wpdb;
	$msg = array( 'ok' => 'Gespeichert.', 'schnell' => 'Gespeichert.', 'leer' => 'Schreib kurz ein paar Worte oder tippe auf „Nichts erinnert“.', 'geloescht' => 'Eintrag gelöscht.', 'einst' => 'Gespeichert.', 'art' => 'Bitte wähle zuerst, was es war.', 'zuviel' => 'Zu viele Versuche. Bitte später noch einmal.', 'vorsatz' => 'Intention gesetzt. Schlaf gut und träum schön.', 'vgeloescht' => 'Intention gelöscht.', 'vart' => 'Bitte wähle, wofür die Intention ist.', 'vleer' => 'Schreib bitte kurz deine Intention auf.', 'zeichen' => 'Gespeichert.' );
	$m = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	if ( 'intention' === $teil ) {
		$h = '<div class="mxk-card mxtr-intro"><h3>🌙 Deine Intention für die Nacht</h3><p>Setze abends eine klare Absicht für deine Träume. Morgens trägst du ein, was passiert ist, und siehst mit der Zeit, welche Intentionen bei dir wirken.</p></div>';
		if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'art', 'zuviel', 'leer', 'vart', 'vleer' ), true ) ? 'fehl' : 'ok' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
		$rit = mxtr_vorsatz_html( $uid );
		return $h . '<style>.mxtr-ein .mxk-card{margin:0 0 14px}</style><div class="mxtr-ein">' . $rit . '</div>' . (string) ( $GLOBALS['mxtr_va'] ?? '' );
	}
	$oben = '<div class="mxk-card mxtr-intro" style="padding:12px 16px"><h3 style="margin:0 0 4px">Traumjournal</h3><p class="mxk-small" style="margin:0">30 Sekunden am Morgen: Traum, Klartraum, Astralreise oder nichts. Mit der Zeit zeigt die Seite Muster.</p>';
	$s = mxtr_serie_aktuell( $uid ); $wk = mxtr_woche_kurz( $uid ); $kz = array();
	if ( $s >= 2 ) { $kz[] = '🔥 ' . (int) $s . ' Tage in Folge'; } if ( '' !== $wk ) { $kz[] = $wk; }
	if ( $kz ) { $oben .= '<p class="mxk-small" style="margin:6px 0 0"><b>' . esc_html( implode( ' · ', $kz ) ) . '</b></p>'; }
	$oben .= '</div>'; $h = ''; // Einleitung und Wochenrückblick stehen unter dem Journal
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'art', 'zuviel', 'leer', 'vart', 'vleer' ), true ) ? 'fehl' : 'ok' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$tag = isset( $_GET['datum'] ) ? sanitize_text_field( wp_unslash( $_GET['datum'] ) ) : ''; if ( ! mxtr_datum_ok( $tag ) ) { $tag = current_time( 'Y-m-d' ); }
	$heute = current_time( 'Y-m-d' ); $ed = $tag !== $heute || isset( $_GET['details'] );
	$rit = 'traum' === $teil ? '' : mxtr_vorsatz_html( $uid ); $va = 'traum' === $teil ? '' : (string) ( $GLOBALS['mxtr_va'] ?? '' );
	$tab = in_array( $m, array( 'vorsatz', 'vgeloescht', 'vart', 'vleer' ), true ) ? 'intention' : ( $m || isset( $_GET['datum'] ) || isset( $_GET['details'] ) ? 'traum' : ( ( function_exists( 'mxnl_stunde' ) ? mxnl_stunde() : (int) current_time( 'G' ) ) >= 15 ? 'intention' : 'traum' ) ); if ( ! empty( $GLOBALS['mxnl_tab'] ) ) { $tab = 'intention'; }
	$sid = (int) ( $_GET['sid'] ?? 0 ); $sr = $sid ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', $sid, $uid ) ) : null; if ( $sr ) { $ed = true; $tag = $sr->tag; }
	if ( ! empty( $GLOBALS['mxtr_nur_liste'] ) ) { $h = ''; }
	elseif ( $ed ) { $h .= '<p><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxco_url( array( 'ansicht' => 'traum' ) ) ) . '">← Abbrechen</a></p>' . mxtr_form_html( $uid, $tag, $sr ); }
	elseif ( 'traum' === $teil ) { $h .= mxtr_schnell_html( $uid, $heute ); }
	else {
	$h .= '<style>.mxtr-duo{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;margin:12px 0}.mxtr-duo .mxk-card{margin:0}.mxtr-tabs{display:none}.mxtr-tabs button{flex:1;padding:12px 8px;border:2px solid #5b34d1;border-radius:14px;background:#fff;color:#14112b;font-weight:700;font-size:1rem;cursor:pointer}.mxtr-duo[data-tab=traum] .mxtr-tabs [data-t=traum],.mxtr-duo[data-tab=intention] .mxtr-tabs [data-t=intention]{background:#5b34d1;color:#fff}@media(max-width:860px){.mxtr-duo{display:block}.mxtr-tabs{display:flex;gap:8px;margin-bottom:12px}.mxtr-col{display:none}.mxtr-duo[data-tab=traum] .mxtr-c-traum,.mxtr-duo[data-tab=intention] .mxtr-c-int{display:block}}</style>'
		. '<div class="mxtr-duo" data-tab="' . esc_attr( $tab ) . '"><div class="mxtr-tabs"><button type="button" data-t="traum" onclick="this.closest(\'.mxtr-duo\').setAttribute(\'data-tab\',\'traum\')">Traum eintragen</button><button type="button" data-t="intention" onclick="this.closest(\'.mxtr-duo\').setAttribute(\'data-tab\',\'intention\')">Intention setzen</button></div>'
		. '<div class="mxtr-col mxtr-c-traum">' . mxtr_schnell_html( $uid, $heute ) . '</div><div class="mxtr-col mxtr-c-int">' . $rit . '</div></div>' . $va;
	}
	if ( ! empty( $GLOBALS['mxtr_nur_form'] ) ) { return $h; }
		$rows = ! empty( $GLOBALS['mxtr_ohne_liste'] ) ? array() : $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d ORDER BY tag DESC, id DESC LIMIT 800', $uid ) ); $arten = mxtr_arten(); $wl = mxtr_wann(); $nr = array(); $ges = array();
	foreach ( array_reverse( (array) $rows ) as $r ) { $k0 = $r->tag . '|' . $r->wann; $ges[ $k0 ] = ( $ges[ $k0 ] ?? 0 ) + 1; $nr[ (int) $r->id ] = $ges[ $k0 ]; }
	$vs = array(); foreach ( ! empty( $GLOBALS['mxtr_ohne_liste'] ) ? array() : mxtr_vorsaetze( $uid, 400 ) as $vr ) { $vs[ gmdate( 'Y-m-d', strtotime( $vr->tag . ' +1 day' ) ) ] = $vr; }
	if ( $rows ) {
		$h .= '<style>.mxtr-z{margin:14px 0}.mxtr-z>summary{display:flex;align-items:center;justify-content:space-between;gap:10px;cursor:pointer;list-style:none;padding:14px 18px;border-radius:16px;background:#f3efff;border:2px solid #5b34d1;color:#14112b;font-weight:700;font-size:1.05rem}.mxtr-z>summary::-webkit-details-marker{display:none}.mxtr-z>summary::after{content:"+";font-size:1.4rem;color:#5b34d1}.mxtr-z[open]>summary::after{content:"\2212"}.mxtr-z>summary small{display:block;font-weight:400;font-size:.85rem;opacity:.75}.mxtr-z>.zin{margin-top:12px}.mxtr-z.mxtr-le[open]{background:#e6ddfb;border:2px solid #5b34d1;border-radius:22px;padding:6px 14px 14px}.mxtr-z.mxtr-le[open]>summary{background:transparent;border:0;padding:12px 4px}.mxtr-z.mxtr-le[open]>.zin{margin-top:4px}</style><details class="mxtr-z mxtr-le"><summary><span>Letzte Einträge<small>' . count( $rows ) . ' Einträge</small></span></summary><div class="zin">'; $kl = array(); $liste = array(); $vzeigt = array();
		foreach ( $rows as $r ) {
			$eh = '<div class="mxk-card mxco-entry"><div class="mxco-meta">' . mxtr_titel_html( $r ) . '<b>' . esc_html( mxtr_seq_label( $r ) ) . '</b>' . ' · ' . esc_html( $arten[ $r->art ] ?? '' ) . ( $r->klarheit ? ' · Klarheit ' . (int) $r->klarheit . '/5' : '' ) . ( $r->essenz ? ' · ' . esc_html( $r->essenz ) : '' ) . mxtr_extra( $r ) . '</div>'
				. ( isset( $vs[ $r->tag ] ) && 'nacht' === $r->wann && empty( $vzeigt[ $r->tag ] ) && ( $vzeigt[ $r->tag ] = 1 ) ? '<p class="mxk-small">Intention am Abend davor (' . esc_html( mxtr_vtypen()[ $vs[ $r->tag ]->art ] ?? '' ) . '): „' . esc_html( $vs[ $r->tag ]->text ) . '“</p>' : '' ) . mxtr_tag_chips_ro( $r->tags, (int) $r->stimmung ) . mxtr_seq_text_html( $r ) . mxtr_eindruck_ro( $r->eindruck )
				. '<div class="mxco-actions"><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxco_url( array( 'ansicht' => 'traum', 'sid' => (int) $r->id ) ) . '#traumform' ) . '">Bearbeiten</a>'
				. '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Eintrag löschen?\')"><input type="hidden" name="action" value="mxtr_loeschen"><input type="hidden" name="sid" value="' . (int) $r->id . '">' . wp_nonce_field( 'mxtr_loeschen', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">Löschen</button></form></div></div>';
			$kat = ( in_array( $r->art, array( 'hypno_s', 'hypno_h', 'hypno' ), true ) || 0 === strpos( (string) $r->wann, 'hyp_' ) ) ? 'hypno' : ( 'mittag' === $r->wann ? 'mittag' : 'nacht' );
			$liste[] = array( 'tag' => $r->tag, 'html' => $eh ); $kl[ $kat ][] = array( 'tag' => $r->tag, 'html' => $eh );
		}
		// Unterteilt in Nacht, Mittagsschlaf und Hypnagog (Reiter), darin nach Jahr, Monat und Woche
		$kn = array( 'alle' => array( 'Alle', $liste ), 'nacht' => array( '🌙 Nacht', $kl['nacht'] ?? array() ), 'mittag' => array( '☀️ Mittagsschlaf', $kl['mittag'] ?? array() ), 'hypno' => array( '🌀 Hypnagog', $kl['hypno'] ?? array() ) );
		$h .= '<style>.mxtr-kt{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 12px}.mxtr-kt button,.mxtr-kt button:hover,.mxtr-kt button:focus{flex:1 1 auto;padding:9px 12px;border-radius:999px;border:2px solid #cfc3f5!important;background:#fff!important;color:#14112b!important;font-weight:700;font-size:14px;cursor:pointer;font-family:inherit;box-shadow:none!important}.mxtr-kt button.on{background:#5b34d1!important;border-color:#5b34d1!important;color:#fff!important}.mxtr-kt small{font-weight:400;opacity:.8;margin-left:3px}</style><div class="mxtr-kt" role="tablist">';
		foreach ( $kn as $k => $x ) { $h .= '<button type="button" class="' . ( 'alle' === $k ? 'on' : '' ) . '" data-k="' . $k . '"' . ( $x[1] ? '' : ' disabled style="opacity:.45"' ) . '>' . $x[0] . '<small>(' . count( $x[1] ) . ')</small></button>'; }
		$h .= '</div>';
		foreach ( $kn as $k => $x ) { $h .= '<div class="mxtr-kp" data-k="' . $k . '"' . ( 'alle' === $k ? '' : ' hidden' ) . '>' . ( $x[1] ? mxco_gruppiert( $x[1] ) : '' ) . '</div>'; }
		$h .= '<script>(function(){var t=document.querySelector(".mxtr-kt");if(!t)return;t.addEventListener("click",function(e){var b=e.target.closest("button[data-k]");if(!b||b.disabled)return;var k=b.getAttribute("data-k");t.querySelectorAll("button").forEach(function(x){x.classList.toggle("on",x===b)});document.querySelectorAll(".mxtr-kp").forEach(function(p){p.hidden=p.getAttribute("data-k")!==k})})})();</script></div></details>';
	}
	if ( empty( $GLOBALS['mxtr_nur_liste'] ) ) { $h .= $oben; }
	if ( 'traum' !== $teil ) { $h .= '<details class="mxtr-z"><summary><span>Auswertung<small>Muster, Statistik, Traumzeichen</small></span></summary><div class="zin">' . mxtr_auswertung( $uid ) . mxtr_zeichen_html( $uid ) . '</div></details>'; }
	$fuss = mxtr_fuss_html( $uid );
	if ( 'traum' === $teil ) { $GLOBALS['mxtr_fuss'] = $fuss; return $h; } // steht im Nachtlabor unter der Empfehlung
	$h .= $fuss;
	return $h;
}
add_filter( 'mxco_tabs', function ( $t ) {
	$n = array();
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'tagebuch' === $k ) { $n['traum'] = array( 'Traumprotokoll', mxco_url( array( 'ansicht' => 'traum' ) ) ); } }
	return isset( $n['traum'] ) ? $n : $t + array( 'traum' => array( 'Traumprotokoll', mxco_url( array( 'ansicht' => 'traum' ) ) ) );
} );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'traum' === $ans ? mxtr_html( $uid ) : $x; }, 10, 3 );

// ---------------------------------------------------------------------------
// Erinnerungs-Mail: jeden Morgen um 9 Uhr Ortszeit der Person (stuendlicher Lauf), egal ob schon etwas eingetragen ist
// ---------------------------------------------------------------------------
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxtr_cron' ) ) { wp_schedule_event( time() + 300, 'hourly', 'mxtr_cron' ); } } );
add_action( 'mxtr_cron', 'mxtr_erinnern' );
function mxtr_erinnern( $stunde = null ) {
	$n = 0;
	$ids = get_users( array( 'meta_key' => 'mxtr_mail', 'meta_value' => '1', 'fields' => 'ID', 'number' => 500 ) );
	foreach ( $ids as $uid ) {
		$uid = (int) $uid;
		$z = (string) get_user_meta( $uid, 'mx_tz', true ); try { $tz = new DateTimeZone( function_exists( 'mxzt_ok' ) && mxzt_ok( $z ) ? $z : wp_timezone_string() ); } catch ( Exception $e ) { $tz = wp_timezone(); }
		$jetzt = new DateTime( 'now', $tz ); $h = null === $stunde ? (int) $jetzt->format( 'G' ) : (int) $stunde; $heute = $jetzt->format( 'Y-m-d' );
		if ( $h < 9 || $h > 12 ) { continue; } // ab 9 Uhr; falls der Lauf sich verspätet, noch bis kurz vor 13 Uhr
		if ( get_user_meta( $uid, 'mxtr_mail_tag', true ) === $heute ) { continue; }
		update_user_meta( $uid, 'mxtr_mail_tag', $heute );
		$u = get_userdata( $uid ); if ( ! $u ) { continue; }
		wp_mail( $u->user_email, 'Was hast du heute Nacht erlebt?', 'Guten Morgen ' . mxco_name( $uid ) . ",\n\nhalte kurz fest, was du heute Nacht erlebt hast, solange du dich noch erinnerst. Auch „nichts erinnert“ zählt.\n\n" . mxco_url( array( 'ansicht' => 'traum' ) ) . "\n\nDiese Erinnerung kannst du jederzeit ausschalten: Konto & Settings, Kachel „E-Mails“." );
		$n++;
	}
	return $n;
}

// ---------------------------------------------------------------------------
// Admin: Liste der Essenzen
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Traumprotokoll', 'Traumprotokoll', 'manage_options', 'mxtr-admin', function () {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		if ( isset( $_POST['mxtr_ess'] ) && check_admin_referer( 'mxtr_admin' ) ) { update_option( 'mxtr_essenzen', implode( "\n", array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', wp_unslash( $_POST['mxtr_ess'] ) ) ) ), false ); echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
		global $wpdb; $n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) ); $u = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT user_id) FROM ' . mxtr_t( 'eintrag' ) );
		echo '<div class="wrap"><h1>Traumprotokoll</h1><p>Bisher <b>' . $n . '</b> Einträge von <b>' . $u . '</b> Mitgliedern. Inhalte sind privat, hier siehst du nur die Zahlen.</p><form method="post">'; wp_nonce_field( 'mxtr_admin' );
		echo '<h2>Essenzen zur Auswahl</h2><p>Eine Essenz pro Zeile, so wie sie Mitglieder im Protokoll auswählen sollen. Bleibt das Feld leer, tippen die Mitglieder den Namen selbst ein.</p><textarea name="mxtr_ess" rows="12" class="large-text" style="max-width:480px">' . esc_textarea( implode( "\n", mxtr_essenzen() ) ) . '</textarea>';
		echo '<h2>Frequenzen zum Einschlaf-Ritual</h2><p>Je nachdem, wofür ein Mitglied seine Intention setzt, zeigt die Seite die hier hinterlegten Links. Eine Frequenz pro Zeile im Format <code>Titel | https://www.gehirnkicker.de/…</code>. Mehrere Zeilen sind möglich. Leer lassen blendet die Links aus.</p>';
		$opt = get_option( 'mxtr_vlinks', array() ); $std = mxtr_vlinks_std();
		foreach ( mxtr_vtypen() as $k => $l ) { echo '<p><b>' . esc_html( $l ) . '</b><br><textarea name="vl[' . esc_attr( $k ) . ']" rows="3" class="large-text" style="max-width:640px">' . esc_textarea( is_array( $opt ) && isset( $opt[ $k ] ) ? $opt[ $k ] : ( $std[ $k ] ?? '' ) ) . '</textarea></p>'; }
		echo '<p><button class="button button-primary">Speichern</button></p></form></div>';
	} );
} );
