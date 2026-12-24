<?php
/**
 * Matrixxer Core: BaseCamp-Statistik (nur Admin, nur Zahlen, keine Inhalte). Funktionen: mxcs_*
 * Aufgebaut nach Bereichen (farbig). Gezählt werden immer PERSONEN: letzte 7 Tage, letzte 30 Tage und insgesamt.
 * Wo ein Bereich kein Datum speichert (z. B. Träume-Grundkurs der Academy), steht nur „insgesamt“.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	if ( post_type_exists( 'mx_woche' ) ) { add_submenu_page( 'edit.php?post_type=mx_woche', 'BaseCamp-Statistik', 'Statistik', 'manage_options', 'mxcs', 'mxcs_seite' ); }
	else { add_management_page( 'BaseCamp-Statistik', 'BaseCamp-Statistik', 'manage_options', 'mxcs', 'mxcs_seite' ); }
}, 30 );

function mxcs_ids( $sql ) { global $wpdb; $wpdb->suppress_errors( true ); $r = $wpdb->get_col( $sql ); $wpdb->suppress_errors( false ); return array_map( 'intval', (array) $r ); }
// Admin-Konten (Rolle Administrator, dazu per Filter 'mxcs_admin_ids' z. B. Test-Konten): array( Nutzer-ID => 1 )
function mxcs_admin_ids() {
	static $a = null;
	if ( null === $a ) {
		$a = array();
		foreach ( (array) get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) as $i ) { $a[ (int) $i ] = 1; }
		foreach ( (array) apply_filters( 'mxcs_admin_ids', array() ) as $i ) { $a[ (int) $i ] = 1; }
	}
	return $a;
}
// Teilt drei Personenlisten (7 Tage, 30 Tage, insgesamt) in Mitglieder und Admins: array( Mitglieder-Listen, Admin-Listen )
function mxcs_teilen( $z, $adm ) {
	$m = array( array(), array(), array() ); $a = array( array(), array(), array() );
	for ( $i = 0; $i < 3; $i++ ) { foreach ( (array) ( $z[ $i ] ?? array() ) as $id ) { if ( isset( $adm[ (int) $id ] ) ) { $a[ $i ][] = (int) $id; } else { $m[ $i ][] = (int) $id; } } }
	return array( $m, $a );
}
// Eine Tabellenzeile: array( Name, Mitglieder-Personen 7/30/ges, Admin-Nutzungen 7/30/ges, Mitglieder-Nutzungen 7/30/ges ); null = kein Datum gespeichert
function mxcs_zeile( $name, $z, $adm, $dat = true ) {
	list( $m, $a ) = mxcs_teilen( $z, $adm ); $p = function ( $l ) { return count( array_unique( $l ) ); };
	return array( array( $name, $dat ? $p( $m[0] ) : null, $dat ? $p( $m[1] ) : null, $p( $m[2] ), $dat ? count( $a[0] ) : null, $dat ? count( $a[1] ) : null, count( $a[2] ), $dat ? count( $m[0] ) : null, $dat ? count( $m[1] ) : null, count( $m[2] ) ), $m, $a );
}
function mxcs_rows( $sql ) { global $wpdb; $wpdb->suppress_errors( true ); $r = $wpdb->get_results( $sql ); $wpdb->suppress_errors( false ); return (array) $r; }

// Ansichten „Mein Fortschritt“ und „Einstellungen“ mitzählen (ab dem Update; höchstens eine Zählung pro Stunde und Person)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( $uid && in_array( $ans, array( 'bereich', 'einstellungen' ), true ) ) {
		static $schon = array();
		if ( empty( $schon[ $ans ] ) ) {
			$schon[ $ans ] = 1; $m = get_user_meta( $uid, 'mxcs_ans', true ); $m = is_array( $m ) ? $m : array(); $l = isset( $m[ $ans ] ) && is_array( $m[ $ans ] ) ? $m[ $ans ] : array();
			if ( ! $l || end( $l ) < time() - HOUR_IN_SECONDS ) { $l[] = time(); $m[ $ans ] = array_slice( $l, -40 ); update_user_meta( $uid, 'mxcs_ans', $m ); }
		}
	}
	return $x;
}, 1, 3 );

// Blog: Wer hat einen Beitrag in der App geöffnet? (angemeldete Personen, ab Update 1.144.0; derselbe Beitrag zählt höchstens einmal pro Stunde)
function mxcs_blog_log( $id, $titel ) {
	$uid = get_current_user_id(); $id = (int) $id; if ( ! $uid || $id < 1 ) { return; }
	$m = get_user_meta( $uid, 'mxcs_blog', true ); $m = is_array( $m ) ? $m : array();
	foreach ( array_slice( array_reverse( $m ), 0, 20 ) as $x ) { if ( (int) ( $x[1] ?? 0 ) === $id && (int) $x[0] > time() - HOUR_IN_SECONDS ) { return; } }
	$m[] = array( time(), $id ); update_user_meta( $uid, 'mxcs_blog', array_slice( $m, -300 ) );
	$t = get_option( 'mxcs_blog_titel', array() ); $t = is_array( $t ) ? $t : array(); $kurz = function_exists( 'mb_substr' ) ? mb_substr( (string) $titel, 0, 120 ) : substr( (string) $titel, 0, 120 );
	if ( ( $t[ $id ] ?? '' ) !== $kurz ) { $t[ $id ] = $kurz; update_option( 'mxcs_blog_titel', array_slice( $t, -300, null, true ), false ); }
}
// Zeile für die Statistik und die meistgeöffneten Beiträge: array( array( Zeile ), array( Top-Liste ) )
function mxcs_blog_daten() {
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $z = array( array(), array(), array() ); $art = array(); $adm = mxcs_admin_ids();
	foreach ( mxcs_rows( $GLOBALS['wpdb']->prepare( "SELECT user_id, meta_value FROM {$GLOBALS['wpdb']->usermeta} WHERE meta_key=%s", 'mxcs_blog' ) ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) ) { continue; } $uid = (int) $r->user_id;
		foreach ( $v as $x ) {
			if ( ! is_array( $x ) || empty( $x[1] ) ) { continue; } $t = (int) $x[0]; $a = (int) $x[1];
			$z[2][] = $uid; if ( $t >= $ts7 ) { $z[0][] = $uid; } if ( $t >= $ts30 ) { $z[1][] = $uid; }
			if ( isset( $adm[ $uid ] ) ) { continue; }
			$art[ $a ]['a'][ $uid ] = 1;
			if ( $t >= $ts7 ) { $art[ $a ]['7'][ $uid ] = 1; } if ( $t >= $ts30 ) { $art[ $a ]['30'][ $uid ] = 1; }
		}
	}
	$tit = get_option( 'mxcs_blog_titel', array() ); $tit = is_array( $tit ) ? $tit : array(); $top = array();
	foreach ( $art as $aid => $s ) { $top[] = array( $tit[ $aid ] ?? ( 'Beitrag ' . $aid ), count( $s['7'] ?? array() ), count( $s['30'] ?? array() ), count( $s['a'] ) ); }
	usort( $top, function ( $a, $b ) { return array( $b[3], $b[2], $b[1] ) <=> array( $a[3], $a[2], $a[1] ); } );
	$zl = mxcs_zeile( 'Blog: Beitrag in der App geöffnet', $z, $adm );
	return array( $zl[0], array_slice( $top, 0, 10 ) );
}

// Personen aus einer Tabelle: array( 7 Tage, 30 Tage, insgesamt ) als Listen von Nutzer-IDs
function mxcs_tab( $tab, $col, $extra = '' ) {
	$t7 = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ); $t30 = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ); $uc = 'user_id';
	return array(
		mxcs_ids( "SELECT $uc FROM $tab WHERE $col >= '$t7'$extra" ),
		mxcs_ids( "SELECT $uc FROM $tab WHERE $col >= '$t30'$extra" ),
		mxcs_ids( "SELECT $uc FROM $tab WHERE 1=1$extra" ),
	);
}
// Personen aus Benutzerdaten. $zeit( $k, $x ) = Zeitstempel des Eintrags (0 = ohne Datum), $ok( $k, $x ) = zählt der Eintrag?
function mxcs_meta( $key, $zeit, $ok ) {
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $a7 = array(); $a30 = array(); $al = array(); $datiert = false;
	foreach ( mxcs_rows( $GLOBALS['wpdb']->prepare( "SELECT user_id, meta_value FROM {$GLOBALS['wpdb']->usermeta} WHERE meta_key=%s", $key ) ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) || ! $v ) { continue; } $uid = (int) $r->user_id;
		foreach ( $v as $k => $x ) {
			if ( ! $ok( $k, $x ) ) { continue; } $al[] = $uid; $t = (int) $zeit( $k, $x );
			if ( $t > 0 ) { $datiert = true; if ( $t >= $ts7 ) { $a7[] = $uid; } if ( $t >= $ts30 ) { $a30[] = $uid; } }
		}
	}
	return array( $a7, $a30, $al, $datiert || ! $al );
}
// Ruhepol (Meta 'mxst'): je Nutzung ein Eintrag; Rückgabe je Zeile array( 7 Tage, 30 Tage, insgesamt, datiert )
function mxcs_ruhepol() {
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $r = array( 'start' => array( array(), array(), array(), true ), 'done' => array( array(), array(), array(), true ), 'pm' => array( array(), array(), array(), true ), 'mom' => array( array(), array(), array(), true ), 'wk' => array( array(), array(), array(), true ) );
	$put = function ( $k, $uid, $t, $n = 1 ) use ( &$r, $ts7, $ts30 ) { for ( $i = 0; $i < $n; $i++ ) { $r[ $k ][2][] = $uid; if ( $t >= $ts7 ) { $r[ $k ][0][] = $uid; } if ( $t >= $ts30 ) { $r[ $k ][1][] = $uid; } } };
	foreach ( mxcs_rows( $GLOBALS['wpdb']->prepare( "SELECT user_id, meta_value FROM {$GLOBALS['wpdb']->usermeta} WHERE meta_key=%s", 'mxst' ) ) as $x ) {
		$v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) || empty( $v['plan'] ) ) { continue; } $uid = (int) $x->user_id;
		if ( ! empty( $v['start'] ) ) { $put( 'start', $uid, (int) $v['start'] ); }
		foreach ( (array) ( $v['done'] ?? array() ) as $dat => $l ) { $t = strtotime( (string) $dat . ' 12:00:00' ) ?: 0; $put( 'done', $uid, $t, count( (array) $l ) ); }
		foreach ( (array) ( $v['pm'] ?? array() ) as $dat => $n ) { $t = strtotime( (string) $dat . ' 12:00:00' ) ?: 0; $put( 'pm', $uid, $t, min( 20, max( 0, (int) $n ) ) ); }
		foreach ( (array) ( $v['mom'] ?? array() ) as $e ) { if ( is_array( $e ) && ! empty( $e[0] ) ) { $put( 'mom', $uid, (int) $e[0] ); } }
		foreach ( (array) ( $v['wk'] ?? array() ) as $k => $e ) { if ( (int) $k > 0 && is_array( $e ) ) { $put( 'wk', $uid, (int) ( $e['t'] ?? 0 ) ); } }
	}
	return $r;
}
// Seit 1.949.0: Klartraum mit Luna und Grundkurs mit Alma. Rückgabe je Zeile array( 7 Tage, 30 Tage, insgesamt, datiert ); jede Nutzung ein Eintrag
function mxcs_kurse() {
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS;
	$r = array(); foreach ( array( 'kt_beg', 'kt_done', 'kt_frage', 'kt_ue', 'kt_ue_done', 'kt_lt', 'kt_zus', 'gk_beg', 'gk_done', 'gk_frage' ) as $k ) { $r[ $k ] = array( array(), array(), array(), true ); }
	$put = function ( $k, $uid, $t ) use ( &$r, $ts7, $ts30 ) { $r[ $k ][2][] = $uid; if ( $t <= 0 ) { return; } /* ältere Einträge ohne Datum zählen nur bei „gesamt“ */ if ( $t >= $ts7 ) { $r[ $k ][0][] = $uid; } if ( $t >= $ts30 ) { $r[ $k ][1][] = $uid; } };
	$meta = function ( $key ) { return mxcs_rows( $GLOBALS['wpdb']->prepare( "SELECT user_id, meta_value FROM {$GLOBALS['wpdb']->usermeta} WHERE meta_key=%s", $key ) ); };
	$items = function_exists( 'mxkt_items' ) ? mxkt_items() : array();
	$lek = function ( $id ) use ( $items ) { return isset( $items[ $id ] ) && 'lektion' === $items[ $id ]['typ']; };
	$ueb = function ( $id ) use ( $items ) { return isset( $items[ $id ] ) && 'training' === $items[ $id ]['typ']; };
	// Klartraum: Lektion begonnen (erster Eintrag im Gespräch), abgeschlossen, Übung begonnen und abgeschlossen
	foreach ( $meta( 'mxkl_chat' ) as $x ) { $v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) ) { continue; } foreach ( $v as $id => $c ) { if ( ! $lek( (string) $id ) || ! is_array( $c ) || ! $c ) { continue; } $f = reset( $c ); $put( 'kt_beg', (int) $x->user_id, (int) ( $f['ts'] ?? 0 ) ); } }
	foreach ( $meta( 'mxkl_prog' ) as $x ) {
		$v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) ) { continue; } $uid = (int) $x->user_id;
		foreach ( (array) ( $v['done'] ?? array() ) as $id => $d ) { $t = (int) ( is_array( $d ) ? ( $d['ts'] ?? 0 ) : 0 ); if ( $lek( (string) $id ) ) { $put( 'kt_done', $uid, $t ); } elseif ( $ueb( (string) $id ) ) { $put( 'kt_ue_done', $uid, $t ); } }
		foreach ( (array) ( $v['start'] ?? array() ) as $id => $d ) { if ( $ueb( (string) $id ) ) { $put( 'kt_ue', $uid, is_numeric( $d ) ? (int) $d : (int) ( strtotime( (string) $d . ' 12:00:00' ) ?: 0 ) ); } }
	}
	foreach ( $meta( 'mxkl_kapqa' ) as $x ) { $v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) ) { continue; } foreach ( $v as $l ) { foreach ( (array) $l as $q ) { if ( is_array( $q ) ) { $put( 'kt_frage', (int) $x->user_id, (int) ( $q['ts'] ?? 0 ) ); } } } }
	foreach ( $meta( 'mxkl_les' ) as $x ) { $v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) ) { continue; } foreach ( $v as $e ) { if ( is_array( $e ) && in_array( $e['w'] ?? '', array( 'lt', 'zus' ), true ) ) { $put( 'kt_' . $e['w'], (int) $x->user_id, (int) ( $e['ts'] ?? 0 ) ); } } }
	// Grundkurs mit Alma: Kapitel begonnen (seit 1.949.0 mit Datum), abgeschlossen, Frage gestellt
	foreach ( $meta( 'mxagk_vt' ) as $x ) {
		$v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) ) { continue; } $uid = (int) $x->user_id;
		foreach ( $v as $st ) { if ( ! is_array( $st ) ) { continue; } $put( 'gk_beg', $uid, (int) ( $st['beg'] ?? 0 ) ); if ( ! empty( $st['done'] ) ) { $put( 'gk_done', $uid, (int) $st['done'] > 1 ? (int) $st['done'] : 0 ); } }
	}
	foreach ( $meta( 'mxagk_vtqa' ) as $x ) { $v = maybe_unserialize( $x->meta_value ); if ( ! is_array( $v ) ) { continue; } foreach ( $v as $l ) { foreach ( (array) $l as $q ) { if ( is_array( $q ) ) { $put( 'gk_frage', (int) $x->user_id, (int) ( $q['ts'] ?? 0 ) ); } } } }
	return $r;
}
function mxcs_ts_tag( $k, $x ) { return strtotime( (string) $k . ' 12:00:00' ) ?: 0; }
function mxcs_ts_feld( $k, $x ) { return is_array( $x ) ? (int) ( $x['ts'] ?? 0 ) : 0; }

// Mehrere Personenlisten (7 Tage, 30 Tage, insgesamt) zu einer zusammenführen: wer irgendetwas davon getan hat
function mxcs_vereinen( $teile ) {
	$r = array( array(), array(), array(), false );
	foreach ( (array) $teile as $z ) { for ( $i = 0; $i < 3; $i++ ) { $r[ $i ] = array_merge( $r[ $i ], (array) ( $z[ $i ] ?? array() ) ); } if ( ! isset( $z[3] ) || $z[3] ) { $r[3] = true; } }
	return $r;
}
// Ansichten mitzählen: Academy-Kurs und kostenlose Angebote geöffnet (user_meta mxcs_ans: Schlüssel => Zeitpunkte, höchstens eine Zählung pro Stunde)
function mxcs_ans_log( $uid, $key ) {
	$uid = (int) $uid; $key = substr( (string) $key, 0, 60 ); if ( ! $uid || '' === $key ) { return; }
	static $schon = array(); if ( ! empty( $schon[ $key ] ) ) { return; } $schon[ $key ] = 1;
	$m = get_user_meta( $uid, 'mxcs_ans', true ); $m = is_array( $m ) ? $m : array(); $l = isset( $m[ $key ] ) && is_array( $m[ $key ] ) ? $m[ $key ] : array();
	if ( ! $l || end( $l ) < time() - HOUR_IN_SECONDS ) { $l[] = time(); $m[ $key ] = array_slice( $l, -40 ); update_user_meta( $uid, 'mxcs_ans', $m ); }
}
function mxcs_ans_lesen( $key ) {
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $a7 = array(); $a30 = array(); $al = array();
	foreach ( mxcs_rows( $GLOBALS['wpdb']->prepare( "SELECT user_id, meta_value FROM {$GLOBALS['wpdb']->usermeta} WHERE meta_key=%s", 'mxcs_ans' ) ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) || empty( $v[ $key ] ) ) { continue; } $uid = (int) $r->user_id;
		foreach ( (array) $v[ $key ] as $t ) { $al[] = $uid; if ( (int) $t >= $ts7 ) { $a7[] = $uid; } if ( (int) $t >= $ts30 ) { $a30[] = $uid; } }
	}
	return array( $a7, $a30, $al, true );
}
// Logbuch in einem Durchgang: wer hat wann was eingetragen (Meta mxtb_e, je Tag ein Eintrag)
function mxcs_logbuch_scan() {
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $r = array();
	foreach ( array( 'logbuch', 'tb', 'wg', 'zy', 'ern', 'licht', 'frage', 'trig' ) as $k ) { $r[ $k ] = array( array(), array(), array(), true ); }
	foreach ( mxcs_rows( $GLOBALS['wpdb']->prepare( "SELECT user_id, meta_value FROM {$GLOBALS['wpdb']->usermeta} WHERE meta_key=%s", 'mxtb_e' ) ) as $row ) {
		$v = maybe_unserialize( $row->meta_value ); if ( ! is_array( $v ) ) { continue; } $uid = (int) $row->user_id;
		foreach ( $v as $dk => $e ) {
			if ( ! is_array( $e ) ) { continue; } $t = strtotime( (string) $dk . ' 12:00:00' ) ?: 0; $f = (array) ( $e['f'] ?? array() );
			$tx = is_string( $e['tx'] ?? null ) ? trim( $e['tx'] ) : ''; $fr = '' !== $tx && 0 === strpos( $tx, '❓ ' ); $tb = '' !== $tx && ! $fr;
			foreach ( (array) ( $e['txl'] ?? array() ) as $en ) { $x = is_array( $en ) ? trim( (string) ( $en['tx'] ?? '' ) ) : ''; if ( '' === $x ) { continue; } if ( 0 === strpos( $x, '❓ ' ) ) { $fr = true; } else { $tb = true; } }
			$wg = ! empty( $e['st'] ) || ! empty( $e['en'] ); $zy = false; $ern = false;
			foreach ( $f as $fk => $fv ) { if ( empty( $fv ) ) { continue; } $fk = (string) $fk; if ( 0 === strpos( $fk, 'zy_' ) ) { $zy = true; } elseif ( 0 === strpos( $fk, 'ern_' ) ) { $ern = true; } if ( 0 === strpos( $fk, 'ko_' ) || 0 === strpos( $fk, 'be_' ) || 0 === strpos( $fk, 'gf_' ) ) { $wg = true; } }
			$li = '' !== trim( (string) ( $f['da_text'] ?? '' ) ); $tg = ! empty( $e['trig'] );
			$fl = array( 'logbuch' => $tb || $fr || $wg || $zy || $ern || $li || $tg || ! empty( $f ), 'tb' => $tb, 'wg' => $wg, 'zy' => $zy, 'ern' => $ern, 'licht' => $li, 'frage' => $fr, 'trig' => $tg );
			foreach ( $fl as $k => $ja ) { if ( ! $ja ) { continue; } $r[ $k ][2][] = $uid; if ( $t >= $ts7 ) { $r[ $k ][0][] = $uid; } if ( $t >= $ts30 ) { $r[ $k ][1][] = $uid; } }
		}
	}
	return $r;
}

function mxcs_daten() {
	global $wpdb;
	$d = array(); $u = count_users(); $adm = mxcs_admin_ids(); $d['konten'] = max( 0, (int) $u['total_users'] - count( $adm ) ); $d['admin_konten'] = count( $adm );
	$start = array(); $wochen = array(); $d['admin_gestartet'] = 0;
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxco_stand'" ) as $r ) {
		$s = maybe_unserialize( $r->meta_value ); if ( ! is_array( $s ) || ! $s ) { continue; }
		if ( isset( $adm[ (int) $r->user_id ] ) ) { $d['admin_gestartet']++; continue; }
		$start[ (int) $r->user_id ] = (int) $s[0]; $wochen[ (int) $r->user_id ] = count( $s );
	}
	$d['gestartet'] = count( $start ); $d['start'] = $start; $d['wochen'] = $wochen;
	// Beginn des BaseCamps: frühester Start oder Logbuch-Eintrag eines Mitglieds (Admins ausgenommen)
	$fr = array(); if ( $start ) { $fr[] = min( $start ); }
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxtb_e'" ) as $r ) {
		if ( isset( $adm[ (int) $r->user_id ] ) ) { continue; }
		$e = maybe_unserialize( $r->meta_value ); if ( ! is_array( $e ) || ! $e ) { continue; }
		foreach ( array_keys( $e ) as $dk ) { $t = strtotime( (string) $dk . ' 12:00:00' ); if ( $t && $t > 1577836800 ) { $fr[] = $t; } }
	}
	// Neuanmeldungen pro Woche (Montag bis Sonntag, letzte 12 Wochen, ohne Admins)
	$mo = strtotime( 'monday this week 00:00:00', time() ); $w0 = $mo - 11 * WEEK_IN_SECONDS; $an = array(); for ( $i = 0; $i < 12; $i++ ) { $an[ $w0 + $i * WEEK_IN_SECONDS ] = 0; }
	foreach ( mxcs_rows( $wpdb->prepare( "SELECT ID, user_registered FROM {$wpdb->users} WHERE user_registered >= %s", gmdate( 'Y-m-d H:i:s', $w0 - DAY_IN_SECONDS ) ) ) as $r ) {
		if ( isset( $adm[ (int) $r->ID ] ) ) { continue; } $ts = strtotime( $r->user_registered . ' UTC' ) + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ); if ( $ts < $w0 ) { continue; }
		$k = $w0 + (int) floor( ( $ts - $w0 ) / WEEK_IN_SECONDS ) * WEEK_IN_SECONDS; if ( isset( $an[ $k ] ) ) { $an[ $k ]++; }
	}
	$d['anmeldungen'] = $an;
	$d['community_seit'] = $fr ? (int) min( $fr ) : 0;
	$akt7 = array(); $akt30 = array(); $akt7a = array(); $akt30a = array(); $B = array(); // $B[ Bereich ] = array( Farbe, Zeilen )
	// $z = array( Liste7, Liste30, ListeAlle[, datiert] ); $zaehlt = in die Gesamt-Aktivität einrechnen
	$add = function ( $bereich, $name, $z, $zaehlt = true ) use ( &$B, &$akt7, &$akt30, &$akt7a, &$akt30a, $adm ) {
		$dat = isset( $z[3] ) ? (bool) $z[3] : true;
		list( $zl, $m, $a ) = mxcs_zeile( $name, $z, $adm, $dat ); $B[ $bereich ][] = $zl;
		if ( $zaehlt ) { $akt7 = array_merge( $akt7, $m[0] ); $akt30 = array_merge( $akt30, $m[1] ); $akt7a = array_merge( $akt7a, $a[0] ); $akt30a = array_merge( $akt30a, $a[1] ); }
	};
	$leer = array( array(), array(), array() );
	$nein = function ( $k, $x ) { return true; };
	$kurz = function ( $a ) { return function ( $k, $x ) use ( $a ) { return is_array( $x ) && in_array( $x['k'] ?? '', $a, true ); }; };

	// ---- BaseCamp: je Bereich Zeilen nach dem Prinzip "irgendeine Aktion in diesem Bereich zählt" ----
	$lg = mxcs_logbuch_scan(); $rp = mxcs_ruhepol(); $ver = 'mxcs_vereinen';
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS;

	// Academy: Kurs angesehen (ab Update 1.828.0 gezählt) oder früher eine Lektion abgehakt
	if ( function_exists( 'mxacd_bereiche' ) ) {
		foreach ( (array) mxacd_bereiche() as $ak => $ab ) {
			$sl = (string) ( $ab['slug'] ?? $ak ); $nm = (string) ( $ab['titel'] ?? $ab['name'] ?? ucfirst( $sl ) );
			$add( 'Academy', 'Kurs ' . $nm . ' angesehen', $ver( array( mxcs_ans_lesen( 'acd:' . $sl ), mxcs_meta( 'mxacd_zeit', function ( $k, $x ) { return (int) $x; }, function ( $k, $x ) use ( $sl ) { return 0 === strpos( (string) $k, $sl . ':' ) && (int) $x > 0; } ) ) ) );
		}
	}

	// Relax: Meditation, Atmen, geführte Meditation (Ruhepol steht seit 1.1002.0 im Reiter Mentor Portal)
	if ( function_exists( 'mxz_t' ) ) {
		$add( 'Relax', 'Meditation (Zähler)', mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', 'meditation' ) ) );
		$add( 'Relax', 'Atmen (Zähler)', mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', 'atem' ) ) );
	}
	$gef = mxcs_meta( 'mxg_nutz', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return ! empty( $x ); } ); // je Meditation eine Liste von Zeitstempeln
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $g7 = array(); $g30 = array(); $gal = array();
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxg_nutz'" ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) ) { continue; }
		foreach ( $v as $zs ) { foreach ( (array) $zs as $t ) { $gal[] = (int) $r->user_id; if ( (int) $t >= $ts7 ) { $g7[] = (int) $r->user_id; } if ( (int) $t >= $ts30 ) { $g30[] = (int) $r->user_id; } } }
	}
	$add( 'Relax', 'Geführte Meditation', array( $g7, $g30, $gal, true ) );

	// Nachtlabor
	$tr_e = function_exists( 'mxtr_t' ) ? mxcs_tab( mxtr_t( 'eintrag' ), 'datum' ) : $leer;
	$add( 'Nachtlabor', 'Traumjournal: Eintrag', $tr_e );
	$add( 'Nachtlabor', 'Intention gesetzt', function_exists( 'mxtr_t' ) ? mxcs_tab( mxtr_t( 'vorsatz' ), 'datum' ) : $leer );
	$add( 'Nachtlabor', 'Entspannung genutzt', mxcs_meta( 'mxnl_ent', 'mxcs_ts_tag', function ( $k, $x ) { return (int) $x > 0; } ) );
	$add( 'Nachtlabor', 'Nachtlabor: irgendetwas gemacht (ohne Traumjournal, Intention, Entspannung)', $ver( array(
		mxcs_meta( 'mxnl_tag', 'mxcs_ts_tag', function ( $k, $x ) { return ! empty( $x ); } ),
		mxcs_meta( 'mxnl_zeichen', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return is_array( $x ) && '' !== trim( (string) ( $x['n'] ?? '' ) ); } ),
		mxcs_meta( 'mxnl_rueck', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return ! empty( $x ); } ),
		mxcs_meta( 'mxnn_w', 'mxcs_ts_tag', function ( $k, $x ) { return true; } ),
	) ) );

	// Logbuch
	$licht = array( $lg['licht'] );
	if ( function_exists( 'mxz_t' ) ) { $licht[] = mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', 'lichtblick' ) ); }
	$add( 'Logbuch', 'Logbuch genutzt', $lg['logbuch'] );
	$add( 'Logbuch', 'Mein Tag genutzt', mxcs_meta( 'mxht_man', 'mxcs_ts_tag', function ( $k, $x ) { return ! empty( $x ); } ) );
	$add( 'Logbuch', 'Tagebuch geschrieben', $lg['tb'] );
	$add( 'Logbuch', 'Wie geht es mir genutzt', $lg['wg'] );
	$add( 'Logbuch', 'Zyklus: etwas eingetragen', $ver( array( $lg['zy'], mxcs_meta( 'mxln_zyst', 'mxcs_ts_tag', function ( $k, $x ) { return is_array( $x ); } ) ) ) );
	$add( 'Logbuch', 'Ernährung: etwas eingetragen', $lg['ern'] );
	$add( 'Logbuch', 'Lichtblick', $ver( $licht ) );
	$add( 'Logbuch', 'Frage des Tages beantwortet', $lg['frage'] );
	$add( 'Logbuch', 'Tragender Satz (erstellt, genutzt, gezählt)', mxcs_meta( 'mxen_satz_v', 'mxcs_ts_tag', function ( $k, $x ) { return (int) $x > 0; } ) );

	// Selbsterkenntnis: je Zeile jede Aktion
	$se_asp = mxcs_meta( 'mxbo_e', 'mxcs_ts_feld', $kurz( array( 'a' ) ) );
	$se_wid = mxcs_meta( 'mxbn_ws', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ); } );
	$se_sta = mxcs_meta( 'mxbo_js', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ); } );
	$se_aar = mxcs_meta( 'mxbn_p', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return is_array( $x ) && $x; } );
	$se_gla = mxcs_meta( 'mxbo_gs', 'mxcs_ts_feld', $nein );
	$add( 'Selbsterkenntnis', 'Aspekte', $se_asp );
	$add( 'Selbsterkenntnis', 'Widerstände', $se_wid );
	$add( 'Selbsterkenntnis', 'Startaspekt', $se_sta );
	$add( 'Selbsterkenntnis', 'Trigger', $lg['trig'] );
	$add( 'Selbsterkenntnis', 'Aspektarbeit (Rad der Aspekte)', $se_aar );
	$add( 'Selbsterkenntnis', 'Glaubenssätze', $se_gla );
	$add( 'Selbsterkenntnis', 'Gespräch mit einem Aspekt', mxcs_meta( 'mxbo_v', 'mxcs_ts_feld', $nein ) );
	// Matrix & Realität (seit 1.989.0 statt der Sammelzeile „Beobachter“, die alles aus Selbsterkenntnis noch einmal enthielt): alles aus dem Beobachter außer Aspektwechseln
	$add( 'Matrix & Realität', 'Reality Switch oder Traumzeichen eingetragen', mxcs_meta( 'mxbo_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && 'a' !== ( $x['k'] ?? '' ); } ) );

	// Medialität (seit 1.516.3): Übungen aus modules/117-medialitaet.php (Meta 'mxme_e'), insgesamt, je Bild-Karte und nach Art
	if ( function_exists( 'mxme_daten' ) ) {
		$mk = array(); $mn = array(); $md = mxme_daten(); foreach ( (array) ( $md['bereiche'] ?? array() ) as $bk => $bx ) { $mk[ $bk ] = (string) ( $bx['k'] ?? '' ); } foreach ( (array) ( $md['karten'] ?? array() ) as $kk => $kx ) { $mn[ $kk ] = (string) ( $kx[0] ?? $kk ); }
		$add( 'Medialität', 'Übung festgehalten (alle Lernbereiche)', mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && isset( $x['b'] ); } ) );
		foreach ( $mn as $kk => $name ) { $add( 'Medialität', 'Karte ' . $name, mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) use ( $mk, $kk ) { return is_array( $x ) && ( $mk[ (string) ( $x['b'] ?? '' ) ] ?? '' ) === $kk; } ) ); }
	}


	// Kostenlose Angebote: angesehen (Light Reset und ChangeNow sind Infoseiten, ab Update 1.828.0 gezählt; Mediathek und Matrix-Kurs auch früher über geöffnete Lektionen)
	$fz = function ( $pk ) { return mxcs_meta( 'mxfrei_zuletzt', function ( $k, $x ) { return is_array( $x ) ? (int) ( $x['t'] ?? 0 ) : 0; }, function ( $k, $x ) use ( $pk ) { return (string) $k === $pk && is_array( $x ) && ! empty( $x['t'] ); } ); };
	$add( 'Kostenlose Angebote', 'Light Reset angesehen', mxcs_ans_lesen( 'frei:lightreset' ) );
	$add( 'Kostenlose Angebote', 'ChangeNow angesehen', mxcs_ans_lesen( 'frei:changenow' ) );
	$add( 'Kostenlose Angebote', 'Interviews angesehen', $ver( array( mxcs_ans_lesen( 'frei:med:interviews' ), $fz( 'med:interviews' ) ) ) );
	$add( 'Kostenlose Angebote', 'Kongress angesehen', $ver( array( mxcs_ans_lesen( 'frei:med:kongress' ), $fz( 'med:kongress' ) ) ) );
	$add( 'Kostenlose Angebote', 'Matrix-Kurs (kostenlos) angesehen', $ver( array( mxcs_ans_lesen( 'frei:seminar' ), $fz( 'seminar' ) ) ) );

	$add( 'Kostenlose Angebote', 'Tageskarte aufgedeckt', mxcs_meta( 'mxtg_d', 'mxcs_ts_tag', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['k'] ); } ) );

	// 52-Wochen-Programm
	$add( '52-Wochen-Programm', '52-Wochen-Programm: Aufgabe eingetragen', function_exists( 'mxco_t' ) ? mxcs_tab( mxco_t( 'eintrag' ), 'datum', " AND text<>''" ) : $leer );

	// 6. Austausch und Fragen an FLUX
	$ax = array( array(), array(), array() );
	foreach ( array( array( 'mxax_t', 'post', ' AND geloescht IS NULL' ), array( 'mxax_t', 'antw', ' AND geloescht IS NULL' ), array( 'mxco_t', 'antwort', '' ) ) as $q ) {
		if ( ! function_exists( $q[0] ) ) { continue; } $r = mxcs_tab( $q[0]( $q[1] ), 'datum', $q[2] ); for ( $i = 0; $i < 3; $i++ ) { $ax[ $i ] = array_merge( $ax[ $i ], $r[ $i ] ); }
	}
	$add( 'Austausch und FLUX', 'Austausch: Beitrag geschrieben oder geantwortet', $ax );
	$a7 = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ); $a30 = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
	$add( 'Austausch und FLUX', 'FLUX: Frage gestellt', array(
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_date_gmt >= '$a7'" ),
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_date_gmt >= '$a30'" ),
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_author>0" ),
	) );

	// Schnelleintrag (seit 1.528.0): modules/120-schnelleintrag.php (Meta 'mxqe_l' = alle Schnelleinträge, 'mxqe_e' = eigene Karten)
	if ( function_exists( 'mxqe_arten' ) ) {
		$add( 'Schnelleintrag', 'Schnelleintrag festgehalten', mxcs_meta( 'mxqe_l', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['a'] ); } ) );
	}

	// Mentor Portal: wer hat zuletzt wann mit der jeweiligen KI gesprochen (Zeitpunkt der letzten Antwort je Person und Bereich)
	// Seit 1.826.0: jeder Bereich, der schon KI-Antworten protokolliert hat (nicht mehr nur vier feste); Hintergrund-Helfer für alle Nutzer bleiben draußen
	if ( function_exists( 'mxp_tags' ) ) {
		$mp = mxp_tags(); $lc = array(); $aus = array( 'admin', 'trigger', 'lebensmittel', 'tippfeld', 'aspekte' );
		foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxp_lc'" ) as $r ) {
			$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) ) { continue; }
			foreach ( $v as $tg => $x ) { if ( in_array( (string) $tg, $aus, true ) ) { continue; } if ( ! empty( $x[0] ) ) { $lc[ (string) $tg ][ (int) $r->user_id ] = (int) $x[0]; } }
		}
		foreach ( array_unique( array_merge( array( 'wandel', 'klartraum', 'durchlauf', 'wissen' ), array_keys( $lc ) ) ) as $tg ) {
			$l7 = array(); $l30 = array(); $la = array();
			foreach ( (array) ( $lc[ $tg ] ?? array() ) as $uid2 => $ts ) { $la[] = $uid2; if ( $ts >= $ts7 ) { $l7[] = $uid2; } if ( $ts >= $ts30 ) { $l30[] = $uid2; } }
			$add( 'Mentor Portal', ( $mp[ $tg ] ?? ucfirst( $tg ) ) . ': mit der KI gesprochen', array( $l7, $l30, $la, true ), false );
		}
	}


	$m7 = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ); $m30 = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
	$add( 'Mentor Portal', 'Fehler oder Falschaussage gemeldet', array(
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_meldung' AND post_date_gmt >= '$m7'" ),
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_meldung' AND post_date_gmt >= '$m30'" ),
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_meldung' AND post_author>0" ),
	), false );

	// 8. KI-Analyse (Zeile im Mentor Portal)
	$k7 = array(); $k30 = array(); $ka = array();
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxan_t'" ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) || empty( $v['text'] ) ) { continue; } $uid = (int) $r->user_id; $t = (int) ( $v['ts'] ?? 0 ); $ka[] = $uid;
		if ( $t >= $ts7 ) { $k7[] = $uid; } if ( $t >= $ts30 ) { $k30[] = $uid; }
	}
	$add( 'Mentor Portal', 'Meine Analyse: KI-Analyse erstellt', array( $k7, $k30, $ka, true ), false );

	// Seit 1.949.0: die beiden Kurse im Mentor Portal, je mit eigenem Bereich
	$ku = mxcs_kurse();
	$add( 'Klartraum mit Luna', 'Lektion begonnen', $ku['kt_beg'], false );
	// Ruhepol (seit 1.1002.0 hier statt in Relax). „Geöffnet“ und „begonnen“ werden erst seit dem 24.12.2026 gezählt
	$add( 'Ruhepol', 'Ruhepol geöffnet (seit 24.12.2026)', mxcs_ans_lesen( 'rp:auf' ), false );
	$add( 'Ruhepol', 'Check begonnen (seit 24.12.2026)', mxcs_ans_lesen( 'rp:beg' ), false );
	$add( 'Ruhepol', 'Check abgeschlossen', $rp['start'], false );
	$add( 'Ruhepol', 'Übungen gemacht', $ver( array( $rp['done'], $rp['pm'] ) ), false );
	$add( 'Ruhepol', 'Stress im Moment oder Wochen-Check eingetragen', $ver( array( $rp['mom'], $rp['wk'] ) ), false );
	$add( 'Klartraum mit Luna', 'Lektion abgeschlossen', $ku['kt_done'], false );
	$add( 'Klartraum mit Luna', 'Frage in der Fragenrunde gestellt', $ku['kt_frage'], false );
	$add( 'Klartraum mit Luna', 'Übung begonnen', $ku['kt_ue'], false );
	$add( 'Klartraum mit Luna', 'Übung abgeschlossen', $ku['kt_ue_done'], false );
	$add( 'Klartraum mit Luna', 'Lehrtext gelesen (seit 19.12.2026)', $ku['kt_lt'], false );
	$add( 'Klartraum mit Luna', 'Zusammenfassung gelesen (seit 19.12.2026)', $ku['kt_zus'], false );
	$add( 'Grundkurs mit Alma', 'Kapitel begonnen', $ku['gk_beg'], false );
	$add( 'Grundkurs mit Alma', 'Kapitel abgeschlossen', $ku['gk_done'], false );
	$add( 'Grundkurs mit Alma', 'Frage an Alma im Kapitel gestellt', $ku['gk_frage'], false );

	// 9. Zähler (ohne Meditation und Atmen, die stehen bei Relax)
	if ( function_exists( 'mxz_t' ) && function_exists( 'mxz_liste' ) ) {
		foreach ( mxz_liste() as $c ) {
			if ( in_array( $c['slug'], array( 'meditation', 'atem' ), true ) ) { continue; }
			$add( 'Zähler', 'Zähler: ' . $c['titel'], mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', $c['slug'] ) ) );
		}
	}
	list( $bz, $d['blog_top'] ) = mxcs_blog_daten(); $B['Blog'][] = $bz;
	// Eine gemeinsame Tabelle für die kleinen Bereiche, in dieser Reihenfolge
	$S = array(); foreach ( array( 'Blog', 'Zähler', 'Schnelleintrag', 'Austausch und FLUX', 'Kostenlose Angebote', '52-Wochen-Programm' ) as $sg ) { foreach ( (array) ( $B[ $sg ] ?? array() ) as $sz ) { $S[] = $sz; } unset( $B[ $sg ] ); }
	if ( $S ) { $B['Weitere Bereiche'] = $S; }
	$d['bereiche'] = $B;
	$d['aktiv7'] = count( array_unique( $akt7 ) ); $d['aktiv30'] = count( array_unique( $akt30 ) );
	$d['admin_aktiv7'] = count( array_unique( $akt7a ) ); $d['admin_aktiv30'] = count( array_unique( $akt30a ) );
	return $d;
}

function mxcs_farben() {
	return array(
		'52-Wochen-Programm' => array( '#2f6fd1', '#e8f0fc' ), 'Matrix & Realität' => array( '#5b4b9a', '#ece9f6' ), 'Logbuch' => array( '#b8891c', '#fbf3df' ),
		'Nachtlabor' => array( '#26307a', '#e6e8f7' ), 'Medialität' => array( '#0f8a6a', '#e0f5ee' ), 'Schnelleintrag' => array( '#b8860b', '#fdf6df' ), 'Relax' => array( '#1f8fb5', '#e3f4fa' ), 'Austausch und FLUX' => array( '#1a7f37', '#e4f4e8' ),
		'KI-Analyse und Nutzung' => array( '#d9710f', '#fdeedd' ), 'Klartraum mit Luna' => array( '#3b2a8a', '#ece6f9' ), 'Grundkurs mit Alma' => array( '#8a5a1f', '#f8eedf' ), 'Zähler' => array( '#55677a', '#eaeef2' ), 'Academy' => array( '#6a4c93', '#efe9f6' ), 'Weitere Bereiche' => array( '#55677a', '#eaeef2' ), 'Selbsterkenntnis' => array( '#b0603a', '#f8ebe4' ), 'Kostenlose Angebote' => array( '#a14f8c', '#f8e9f3' ), 'Blog' => array( '#b4234a', '#fde8ee' ), 'Mentor Portal' => array( '#0f766e', '#e3f4f2' ), 'Ruhepol' => array( '#a8741a', '#f8efdf' ),
	);
}
// Gemeinsame Darstellung für den Admin-Bereich und die Admin-App
function mxcs_bereich_html( $bn, $zeilen, $f ) {
	$h = '';
	$c = $f[ $bn ] ?? array( '#555', '#eee' );
	$h .= '<details style="margin:0 0 12px;border:2px solid ' . $c[0] . ';border-radius:14px;overflow:hidden;background:#fff;max-width:900px"><summary style="background:' . $c[0] . ';padding:12px 16px;cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center"><b style="color:#fff!important;font-size:17px">' . esc_html( $bn ) . '</b><span style="color:#fff!important;font-size:13px">' . count( $zeilen ) . ' ▾</span></summary>'
		. '<table style="width:100%;border-collapse:collapse"><thead><tr style="background:' . $c[1] . '"><th style="text-align:left;padding:8px 14px;font-size:13px;color:#14112b">Was (Personen, Nutzungen)</th><th style="padding:8px 4px;font-size:12px;width:56px;color:#14112b">7 Tage</th><th style="padding:8px 4px;font-size:12px;width:56px;color:#14112b">30 Tage</th><th style="padding:8px 4px;font-size:12px;width:62px;color:#14112b">gesamt</th></tr></thead><tbody>';
	foreach ( $zeilen as $z ) {
		$h .= '<tr style="border-top:1px solid ' . $c[1] . '"><td style="padding:9px 14px;font-size:14px;color:#14112b">' . esc_html( $z[0] ) . '</td>';
		for ( $i = 1; $i <= 3; $i++ ) {
			$v = $z[ $i ] ?? null; $n = $z[ $i + 6 ] ?? null;
			$h .= '<td style="text-align:center;padding:7px 4px;font-size:15px;font-weight:' . ( 3 === $i ? '700' : '500' ) . ';color:#14112b">' . ( null === $v ? '–' : (int) $v ) . ( null !== $n && null !== $v ? '<br><span style="font-size:11px;font-weight:400;color:#6b6b80">(' . (int) $n . '×)</span>' : '' ) . '</td>';
		}
		$h .= '</tr>';
	}
	$h .= '</tbody></table></details>';
	return $h;
}
// Eine lange Tabelle: je Bereich eine farbige Überschrift, darunter die Zeilen (Personen, in Klammern die Nutzungen)
function mxcs_tabelle_html( $bereiche, $f, $ohne = array() ) {
	$reihe = array( 'Relax', 'Nachtlabor', 'Logbuch', 'Selbsterkenntnis', 'Matrix & Realität', 'Medialität', 'Weitere Bereiche' );
	$namen = array_merge( array_intersect( $reihe, array_keys( $bereiche ) ), array_diff( array_keys( $bereiche ), $reihe ) );
	$h = '<div style="max-width:900px;border:1px solid #dcdcde;border-radius:14px;overflow:hidden;background:#fff;margin:0 0 12px"><table style="width:100%;border-collapse:collapse">'
		. '<thead><tr style="background:#14112b"><th style="text-align:left;padding:9px 14px;font-size:13px;color:#fff">Was (Personen, Nutzungen)</th><th style="padding:9px 4px;font-size:12px;width:56px;color:#fff">7 Tage</th><th style="padding:9px 4px;font-size:12px;width:56px;color:#fff">30 Tage</th><th style="padding:9px 4px;font-size:12px;width:62px;color:#fff">gesamt</th></tr></thead><tbody>';
	foreach ( $namen as $bn ) {
		if ( in_array( $bn, $ohne, true ) || empty( $bereiche[ $bn ] ) ) { continue; }
		$c = $f[ $bn ] ?? array( '#555', '#eee' );
		$h .= '<tr><td colspan="4" style="background:' . $c[0] . ';padding:10px 14px;font-size:16px;font-weight:700;color:#fff!important">' . esc_html( $bn ) . '</td></tr>';
		foreach ( $bereiche[ $bn ] as $z ) {
			$h .= '<tr style="background:' . $c[1] . '"><td style="padding:9px 14px;font-size:14px;color:#14112b;border-top:1px solid #fff">' . esc_html( $z[0] ) . '</td>';
			for ( $i = 1; $i <= 3; $i++ ) {
				$v = $z[ $i ] ?? null; $n = $z[ $i + 6 ] ?? null;
				$h .= '<td style="text-align:center;padding:7px 4px;font-size:15px;font-weight:' . ( 3 === $i ? '700' : '500' ) . ';color:#14112b;border-top:1px solid #fff">' . ( null === $v ? '–' : (int) $v ) . ( null !== $n && null !== $v ? '<br><span style="font-size:11px;font-weight:400;color:#6b6b80">(' . (int) $n . '×)</span>' : '' ) . '</td>';
			}
			$h .= '</tr>';
		}
	}
	return $h . '</tbody></table></div>';
}
function mxcs_html( $d, $neu_url ) {
	$p = function ( $a, $b ) { return $b ? round( 100 * $a / $b ) . ' %' : '–'; };
	$h = '<div class="mxk-card" style="background:#fff"><h3 style="margin:0 0 4px">BaseCamp-Statistik</h3><p class="mxk-small" style="margin:0"><a href="' . esc_url( $neu_url ) . '">Jetzt neu berechnen</a></p></div>';
	if ( ! empty( $d['community_seit'] ) ) { $tg = max( 0, (int) floor( ( time() - (int) $d['community_seit'] ) / DAY_IN_SECONDS ) ); $h .= '<div style="margin:12px 0 0;padding:8px 14px;border-radius:12px;background:#ece6ff;border:1px solid #b9a6f5;color:#2a1f5c!important;-webkit-text-fill-color:#2a1f5c;font-size:14.5px">🚀 <b>BaseCamp gestartet am ' . esc_html( wp_date( 'j. F Y', (int) $d['community_seit'] ) ) . '</b> <span style="color:#4a3f85!important;-webkit-text-fill-color:#4a3f85;font-size:13.5px">(erster Eintrag eines Mitglieds, seit ' . (int) $tg . ' ' . ( 1 === $tg ? 'Tag' : 'Tagen' ) . ')</span></div>'; }
	$k = array( array( $d['konten'], 'Konten (ohne Admins)' ), array( $d['gestartet'], 'gestartet (' . $p( $d['gestartet'], $d['konten'] ) . ')' ), array( $d['aktiv30'], 'aktiv 30 Tage (' . $p( $d['aktiv30'], $d['gestartet'] ) . ')' ), array( $d['aktiv7'], 'aktiv 7 Tage (' . $p( $d['aktiv7'], $d['gestartet'] ) . ')' ) );
	// Alle Zahlen als eine schmale Reihe kleiner Kacheln (Handy: 4 pro Reihe, Neuanmeldungen grün)
	if ( ! empty( $d['anmeldungen'] ) ) {
		$an = $d['anmeldungen']; $vor = count( $an ) > 1 ? (int) array_values( $an )[ count( $an ) - 2 ] : 0;
		$k[] = array( (int) end( $an ), 'Neu diese Woche', 1 ); $k[] = array( $vor, 'Neu letzte Woche', 1 ); $k[] = array( array_sum( $an ), 'Neu in 12 Wochen', 1 );
	}
	$h .= '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(' . ( count( $k ) > 4 ? '92' : '120' ) . 'px,1fr));gap:6px;margin:12px 0 16px;max-width:900px">';
	foreach ( $k as $x ) {
		$gr = ! empty( $x[2] );
		$h .= '<div style="background:' . ( $gr ? '#e4f4e8' : '#fff' ) . ';border:1px solid ' . ( $gr ? '#1a7f37' : '#dcdcde' ) . ';border-radius:10px;padding:7px 4px;text-align:center"><b style="display:block;font-size:19px;line-height:1.2;color:' . ( $gr ? '#14532d' : '#2a1f5c' ) . '!important;-webkit-text-fill-color:' . ( $gr ? '#14532d' : '#2a1f5c' ) . '">' . esc_html( number_format_i18n( $x[0] ) ) . '</b><span style="display:block;font-size:11px;line-height:1.25;color:#50575e!important;-webkit-text-fill-color:#50575e">' . esc_html( $x[1] ) . '</span></div>';
	}
	$h .= '</div>';
	// Top 10: die am meisten genutzten Sachen der letzten 30 Tage (nach Personen, bei Gleichstand nach Nutzungen), nur Mitglieder ohne Admins
	$top = array();
	foreach ( $d['bereiche'] as $bn => $zeilen ) { foreach ( $zeilen as $z ) { if ( null === ( $z[2] ?? null ) || (int) $z[2] < 1 ) { continue; } $top[] = array( (string) $z[0], (string) $bn, (int) $z[2], (int) ( $z[8] ?? 0 ), (int) ( $z[1] ?? 0 ), (int) $z[3] ); } }
	usort( $top, function ( $x, $y ) { return array( $y[2], $y[3], $y[5] ) <=> array( $x[2], $x[3], $x[5] ); } ); $top = array_slice( $top, 0, 10 );
	if ( $top ) {
		$h .= '<details style="margin:0 0 12px;border:2px solid #8c5a2b;border-radius:14px;overflow:hidden;background:#fff;max-width:900px"><summary style="background:#8c5a2b;padding:12px 16px;cursor:pointer;list-style:none"><b style="color:#fff!important;font-size:17px">🏆 Top 10: am meisten genutzt (letzte 30 Tage)</b></summary>'
			. '<table style="width:100%;border-collapse:collapse"><thead><tr style="background:#f6eee6"><th style="text-align:left;padding:8px 14px;font-size:13px;color:#14112b">Was</th><th style="padding:8px 4px;font-size:12px;width:78px;color:#14112b">Personen 30 Tage</th><th style="padding:8px 4px;font-size:12px;width:78px;color:#14112b">Nutzungen 30 Tage</th><th style="padding:8px 4px;font-size:12px;width:70px;color:#14112b">Personen 7 Tage</th></tr></thead><tbody>';
		foreach ( $top as $i => $t ) { $h .= '<tr style="border-top:1px solid #f6eee6"><td style="padding:9px 14px;font-size:14px;color:#14112b"><b>' . ( $i + 1 ) . '.</b> ' . esc_html( $t[0] ) . ' <small style="color:#6b6585">· ' . esc_html( $t[1] ) . '</small></td><td style="text-align:center;padding:7px 4px;font-size:15px;font-weight:700;color:#14112b">' . (int) $t[2] . '</td><td style="text-align:center;padding:7px 4px;font-size:14px;color:#14112b">' . (int) $t[3] . '</td><td style="text-align:center;padding:7px 4px;font-size:14px;color:#14112b">' . (int) $t[4] . '</td></tr>'; }
		$h .= '</tbody></table></details>';
	}
	$f = mxcs_farben(); $h .= mxcs_tabelle_html( $d['bereiche'], $f, array( 'Academy', 'Mentor Portal', 'Ruhepol', 'Klartraum mit Luna', 'Grundkurs mit Alma' ) ); // Mentor Portal steht im eigenen Reiter
	return $h;
}

// ---------------------------------------------------------------------------
// Ladezeit je Bereich: wie lange der Server für eine Seite braucht (nur angemeldete Personen, nur Anzeige im Admin)
// ---------------------------------------------------------------------------
add_action( 'shutdown', function () {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_user_logged_in() || isset( $_GET['dlf'] ) ) { return; }
	if ( empty( $_SERVER['REQUEST_TIME_FLOAT'] ) ) { return; }
	$ms = (int) round( ( microtime( true ) - (float) $_SERVER['REQUEST_TIME_FLOAT'] ) * 1000 ); if ( $ms < 20 || $ms > 120000 ) { return; }
	$pfad = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	if ( preg_match( '#^(wp-|xmlhttp|feed)#', $pfad ) || false !== strpos( $pfad, 'wp-json' ) ) { return; }
	$k = isset( $_GET['ansicht'] ) ? 'ansicht=' . sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : ( '' === $pfad ? 'start' : substr( sanitize_text_field( $pfad ), 0, 40 ) );
	$o = get_option( 'mxlz_zeit', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$x = isset( $o[ $k ] ) && is_array( $o[ $k ] ) ? $o[ $k ] : array( 'n' => 0, 'l' => array() );
	$x['n'] = (int) $x['n'] + 1; $x['l'][] = $ms; $x['l'] = array_slice( $x['l'], -30 );
	$o[ $k ] = $x; if ( count( $o ) > 60 ) { $o = array_slice( $o, -60, null, true ); }
	update_option( 'mxlz_zeit', $o, false );
}, 9999 );
function mxlz_html() {
	$o = get_option( 'mxlz_zeit', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$nm = array( 'start' => 'Startseite', 'app' => 'App-Start (/app/)', 'ansicht=durchlauf' => 'Tagesritual (Durchlauf)', 'ansicht=privat' => 'Logbuch', 'ansicht=atmen' => 'Atmen', 'ansicht=zaehler' => 'Zähler', 'ansicht=bereich' => 'Beobachter und Bereiche', 'ansicht=wissen' => 'Wissens-KI', 'ansicht=transformation' => 'Wandel', 'ansicht=klartraum' => 'Klartraum', 'ansicht=uebung' => 'Übungen', 'ansicht=traum' => 'Träume', 'ansicht=woche' => 'Wochenprogramm', 'ansicht=admin' => 'Admin-App', 'index.php' => 'Seiten über index.php (zum Beispiel Admin-Ansichten)' );
	$z = array();
	foreach ( $o as $k => $x ) { $l = array_map( 'intval', (array) ( $x['l'] ?? array() ) ); if ( ! $l ) { continue; } sort( $l ); $z[] = array( $k, (int) round( array_sum( $l ) / count( $l ) ), (int) $l[ (int) floor( count( $l ) / 2 ) ], max( $l ), (int) $x['n'] ); }
	usort( $z, function ( $a, $b ) { return $b[1] - $a[1]; } );
	$h = '<details class="mxk-card" style="background:#fff;max-width:900px"><summary style="cursor:pointer;font-weight:700;font-size:17px">⏱ Ladezeit je Bereich</summary>';
	if ( ! $z ) { return $h . '<p class="mxk-small">Noch keine Messwerte.</p></details>'; }
	$h .= '<style>.mxlz td,.mxlz th{border:0!important;background:transparent!important;white-space:nowrap;font-size:14px}.mxlz td:first-child,.mxlz th:first-child{white-space:normal}</style><table class="mxlz" style="border-collapse:collapse;width:100%;border:0"><thead><tr><th style="text-align:left;padding:4px 10px 4px 0">Bereich</th><th style="padding:4px 6px">Ø</th><th style="padding:4px 6px">Mitte</th><th style="padding:4px 6px">Längste</th><th style="padding:4px 0">Aufrufe</th></tr></thead><tbody>';
	foreach ( $z as $r ) {
		$f = $r[1] < 800 ? '#1f7344' : ( $r[1] < 1600 ? '#8a6100' : '#b3261e' ); $bg = $r[1] < 800 ? '#e4f5ea' : ( $r[1] < 1600 ? '#fff6d6' : '#fde7e5' );
		$h .= '<tr style="border-top:1px solid #ece8f8"><td style="padding:6px 10px 6px 0;border-top:1px solid #ece8f8!important">' . esc_html( $nm[ $r[0] ] ?? $r[0] ) . '</td><td style="text-align:center;padding:6px"><span style="background:' . $bg . ';color:' . $f . ';border-radius:8px;padding:2px 8px;font-weight:700">' . esc_html( number_format( $r[1] / 1000, 1, ',', '' ) ) . ' s</span></td><td style="text-align:center;padding:6px">' . esc_html( number_format( $r[2] / 1000, 1, ',', '' ) ) . ' s</td><td style="text-align:center;padding:6px">' . esc_html( number_format( $r[3] / 1000, 1, ',', '' ) ) . ' s</td><td style="text-align:center;padding:6px 0">' . (int) $r[4] . '</td></tr>';
	}
	return $h . '</tbody></table></details>';
}
// Ruhepol einzeln gekauft (WooCommerce 39514): array( laufende Käufe, zurückgegebene )
function mxcs_ruhepol_kaeufe() {
	$n = array( 0, 0 ); if ( ! function_exists( 'wc_get_orders' ) ) { return $n; }
	foreach ( array( array( 'completed', 'processing' ), array( 'refunded' ) ) as $i => $st ) {
		try {
			foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => $st, 'limit' => 500 ) ) as $o ) {
				foreach ( $o->get_items() as $it ) { if ( 39514 === (int) $it->get_product_id() ) { $n[ $i ]++; break; } }
			}
		} catch ( \Throwable $e ) { unset( $e ); }
	}
	return $n;
}
// Wie weit ist eine Person in Ruhepol? Nur der Stand, keine Antworten: array( Zeile => Text )
function mxcs_ruhepol_person( $uid ) {
	$a = get_user_meta( $uid, 'mxcs_ans', true ); $a = is_array( $a ) ? $a : array(); $d = get_user_meta( $uid, 'mxst', true ); $d = is_array( $d ) ? $d : array();
	$tag = function ( $l ) { $l = array_filter( array_map( 'intval', (array) $l ) ); return $l ? 'ja, zuletzt am ' . wp_date( 'd.m.Y', max( $l ) ) : ''; };
	$fertig = ! empty( $d['plan'] ) && ! empty( $d['start'] ); $n = 0; $tage = array();
	foreach ( (array) ( $d['done'] ?? array() ) as $t => $l ) { if ( $l ) { $n += count( (array) $l ); $tage[ $t ] = 1; } }
	foreach ( (array) ( $d['pm'] ?? array() ) as $t => $l ) { if ( (int) $l > 0 ) { $n += (int) $l; $tage[ $t ] = 1; } }
	ksort( $tage ); $auf = $tag( $a['rp:auf'] ?? array() ); $beg = $tag( $a['rp:beg'] ?? array() ); $offen = 'nicht gezählt (Zählung ab 24.12.2026)';
	return array(
		'Geöffnet' => '' !== $auf ? $auf : ( $fertig ? 'ja' : $offen ),
		'Check begonnen' => '' !== $beg ? $beg : ( $fertig ? 'ja' : $offen ),
		'Check abgeschlossen' => $fertig ? 'ja, am ' . wp_date( 'd.m.Y', (int) $d['start'] ) . ( ! empty( $d['vorschau'] ) ? ' (kostenlose Vorschau)' : '' ) : 'nein',
		'Übungen gemacht' => $n ? $n . ' an ' . count( $tage ) . ( 1 === count( $tage ) ? ' Tag' : ' Tagen' ) . ', zuletzt am ' . gmdate( 'd.m.Y', strtotime( array_key_last( $tage ) . ' 12:00:00 UTC' ) ) : 'keine',
	);
}
// Seit 1.826.0: Statistik Reiter "Mentor Portal": Käufer und die Nutzung aller Bereiche des Mentor Portals
function mxcs_mentor_html( $d, $neu_url ) {
	$h = '<div class="mxk-card" style="background:#fff;border:2px solid #0f766e;border-top-width:8px"><h3 style="margin:0 0 4px">Mentor-Portal-Statistik</h3><p class="mxk-small" style="margin:0"><a href="' . esc_url( $neu_url ) . '">Jetzt neu berechnen</a></p></div>';
	$kauf = 0;
	if ( function_exists( 'wc_get_orders' ) && function_exists( 'mxp_produkt_woo' ) ) {
		try { foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 500, 'return' => 'ids' ) ) as $oid ) { $o = wc_get_order( $oid ); if ( ! $o ) { continue; } foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === (int) mxp_produkt_woo() ) { $kauf++; break; } } } } catch ( \Throwable $e ) { unset( $e ); }
	}
	$rpk = mxcs_ruhepol_kaeufe();
	$k = array( array( $kauf, 'Käufer des Mentor Portals' ), array( $rpk[0], 'Käufer von Ruhepol' ), array( $rpk[1], 'Ruhepol zurückgegeben' ) );
	$h .= '<div style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0">';
	foreach ( $k as $x ) { $h .= '<div style="flex:1 1 150px;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:12px 14px"><b style="display:block;font-size:26px;color:#0f766e">' . esc_html( number_format_i18n( $x[0] ) ) . '</b><span style="font-size:13px;color:#50575e">' . esc_html( $x[1] ) . '</span></div>'; }
	$h .= '</div>';
	$f = mxcs_farben();
	foreach ( array( 'Mentor Portal', 'Ruhepol', 'Academy', 'Klartraum mit Luna', 'Grundkurs mit Alma' ) as $bn ) { if ( ! empty( $d['bereiche'][ $bn ] ) ) { $h .= mxcs_bereich_html( $bn, $d['bereiche'][ $bn ], $f ); } }
	return $h;
}
function mxcs_daten_cache( $neu = false ) {
	$d = get_transient( 'mxcs_c_' . MXC_VERSION );
	if ( $neu || ! is_array( $d ) ) { $d = mxcs_daten(); set_transient( 'mxcs_c_' . MXC_VERSION, $d, 10 * MINUTE_IN_SECONDS ); }
	return $d;
}
function mxcs_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$d = mxcs_daten_cache( ! empty( $_GET['neu'] ) );
	echo '<div class="wrap">' . mxcs_html( $d, add_query_arg( 'neu', 1 ) ) . mxcs_mentor_html( $d, add_query_arg( 'neu', 1 ) ) . ( function_exists( 'mxlz_html' ) ? mxlz_html() : '' ) . '</div>';
}
