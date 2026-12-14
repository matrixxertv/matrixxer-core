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
	$zl = mxcs_zeile( 'Blog-Beitrag in der App geöffnet (Zählung ab Update 1.144.0)', $z, $adm );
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
function mxcs_ts_tag( $k, $x ) { return strtotime( (string) $k . ' 12:00:00' ) ?: 0; }
function mxcs_ts_feld( $k, $x ) { return is_array( $x ) ? (int) ( $x['ts'] ?? 0 ) : 0; }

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

	// 1. 52-Wochen-Programm
	$add( '52-Wochen-Programm', 'Aufgabe eingetragen (Wochen-Journal)', function_exists( 'mxco_t' ) ? mxcs_tab( mxco_t( 'eintrag' ), 'datum', " AND text<>''" ) : $leer );

	// 2. Beobachter
	$add( 'Beobachter', 'Aspekte', mxcs_meta( 'mxbo_e', 'mxcs_ts_feld', $kurz( array( 'a' ) ) ) );
	$add( 'Beobachter', 'Glaubenssätze', mxcs_meta( 'mxbo_gs', 'mxcs_ts_feld', $nein ) );
	$add( 'Beobachter', 'Versöhnung und Führung', mxcs_meta( 'mxbo_v', 'mxcs_ts_feld', $nein ) );
	$add( 'Beobachter', 'Reality Switch (mit früheren Brüchen und Sprüngen)', mxcs_meta( 'mxbo_e', 'mxcs_ts_feld', $kurz( array( 'b', 'r', 's' ) ) ) );
	$add( 'Beobachter', 'Luzid werden im Alltag (Traumzeichen im Alltag)', mxcs_meta( 'mxbo_e', 'mxcs_ts_feld', $kurz( array( 't' ) ) ) );
	$add( 'Beobachter', 'Trigger', mxcs_meta( 'mxtb_e', 'mxcs_ts_tag', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['trig'] ); } ) );
	// Widerstände (seit 1.522.0): Karte in der Selbsterkenntnis (Meta 'mxbn_ws')
	$add( 'Beobachter', 'Widerstand festgehalten', mxcs_meta( 'mxbn_ws', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['aw'] ); } ) );
	$add( 'Beobachter', 'Widerstand aufgelöst', mxcs_meta( 'mxbn_ws', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && 'geloest' === ( $x['st'] ?? '' ); } ) );

	// 3. Logbuch
	$add( 'Logbuch', 'Tagebuch (Text eingetragen)', mxcs_meta( 'mxtb_e', 'mxcs_ts_tag', function ( $k, $x ) { return is_array( $x ) && '' !== trim( (string) ( $x['tx'] ?? '' ) ); } ) );
	$add( 'Logbuch', 'Logbuch allgemein (irgendetwas eingetragen)', mxcs_meta( 'mxtb_e', 'mxcs_ts_tag', function ( $k, $x ) { return is_array( $x ) && ( '' !== trim( (string) ( $x['tx'] ?? '' ) ) || ! empty( $x['f'] ) ); } ) );

	// 4. Nachtlabor
	$add( 'Nachtlabor', 'Mein Tag im Nachtlabor (Häkchen)', mxcs_meta( 'mxnl_tag', 'mxcs_ts_tag', function ( $k, $x ) { return ! empty( $x ); } ) );
	$add( 'Nachtlabor', 'Academy: Träume-Grundkurs (mindestens eine Lektion erledigt)', mxcs_meta( 'mxnl_done', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return true; } ) );
	$add( 'Nachtlabor', 'Entspannen', mxcs_meta( 'mxnl_ent', 'mxcs_ts_tag', function ( $k, $x ) { return (int) $x > 0; } ) );
	$add( 'Nachtlabor', 'Traumjournal: Einträge', function_exists( 'mxtr_t' ) ? mxcs_tab( mxtr_t( 'eintrag' ), 'datum' ) : $leer );
	$add( 'Nachtlabor', 'Traumjournal: Intention für die Nacht', function_exists( 'mxtr_t' ) ? mxcs_tab( mxtr_t( 'vorsatz' ), 'datum' ) : $leer );
	$add( 'Nachtlabor', 'Traumzeichen', mxcs_meta( 'mxnl_zeichen', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return is_array( $x ) && '' !== trim( (string) ( $x['n'] ?? '' ) ); } ) );

	// 5. Relax
	if ( function_exists( 'mxz_t' ) ) {
		$add( 'Relax', 'Meditation (Zähler)', mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', 'meditation' ) ) );
		$add( 'Relax', 'Atmen (Zähler)', mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', 'atem' ) ) );
	}
	$rp = mxcs_ruhepol();
	$add( 'Relax', 'Ruhepol: Programm gestartet (Check ausgefüllt)', $rp['start'] );
	$add( 'Relax', 'Ruhepol: Übung abgehakt', $rp['done'] );
	$add( 'Relax', 'Ruhepol: Powermove eingetragen', $rp['pm'] );
	$add( 'Relax', 'Ruhepol: Moment-Check', $rp['mom'] );
	$add( 'Relax', 'Ruhepol: Wochen-Check', $rp['wk'] );
	$gef = mxcs_meta( 'mxg_nutz', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return ! empty( $x ); } ); // je Meditation eine Liste von Zeitstempeln
	$ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS; $g7 = array(); $g30 = array(); $gal = array();
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxg_nutz'" ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) ) { continue; }
		foreach ( $v as $zs ) { foreach ( (array) $zs as $t ) { $gal[] = (int) $r->user_id; if ( (int) $t >= $ts7 ) { $g7[] = (int) $r->user_id; } if ( (int) $t >= $ts30 ) { $g30[] = (int) $r->user_id; } } }
	}
	$add( 'Relax', 'Geführte Meditation', array( $g7, $g30, $gal, true ) );

	// 6. Austausch und Fragen an FLUX
	$ax = array( array(), array(), array() );
	foreach ( array( array( 'mxax_t', 'post', ' AND geloescht IS NULL' ), array( 'mxax_t', 'antw', ' AND geloescht IS NULL' ), array( 'mxco_t', 'antwort', '' ) ) as $q ) {
		if ( ! function_exists( $q[0] ) ) { continue; } $r = mxcs_tab( $q[0]( $q[1] ), 'datum', $q[2] ); for ( $i = 0; $i < 3; $i++ ) { $ax[ $i ] = array_merge( $ax[ $i ], $r[ $i ] ); }
	}
	$add( 'Austausch und FLUX', 'Beitrag geschrieben oder geantwortet (zusammen)', $ax );
	$a7 = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ); $a30 = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
	$add( 'Austausch und FLUX', 'Frage an FLUX gestellt', array(
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_date_gmt >= '$a7'" ),
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_date_gmt >= '$a30'" ),
		mxcs_ids( "SELECT post_author FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_author>0" ),
	) );

	$add( 'Nachtlabor', 'Wochenrückblick', mxcs_meta( 'mxnl_rueck', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return ! empty( $x ); } ) );
	$add( 'Nachtlabor', 'Mein Weg: Wirkung bewertet', mxcs_meta( 'mxnn_w', 'mxcs_ts_tag', function ( $k, $x ) { return true; } ) );
	$add( 'Logbuch', 'Mein Tag: etwas abgehakt', mxcs_meta( 'mxht_man', 'mxcs_ts_tag', function ( $k, $x ) { return ! empty( $x ); } ) );
	$add( 'Nachtlabor', 'Academy: Lektion erledigt (alle Kurse)', mxcs_meta( 'mxacd_done', function ( $k, $x ) { return 0; }, function ( $k, $x ) { return ! empty( $x ); } ) );

	// Medialität (seit 1.516.3): Übungen aus modules/117-medialitaet.php (Meta 'mxme_e'), insgesamt, je Bild-Karte und nach Art
	if ( function_exists( 'mxme_daten' ) ) {
		$mk = array(); $mn = array(); $md = mxme_daten(); foreach ( (array) ( $md['bereiche'] ?? array() ) as $bk => $bx ) { $mk[ $bk ] = (string) ( $bx['k'] ?? '' ); } foreach ( (array) ( $md['karten'] ?? array() ) as $kk => $kx ) { $mn[ $kk ] = (string) ( $kx[0] ?? $kk ); }
		$add( 'Medialität', 'Übung festgehalten (alle Lernbereiche)', mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && isset( $x['b'] ); } ) );
		foreach ( $mn as $kk => $name ) { $add( 'Medialität', 'Karte ' . $name, mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) use ( $mk, $kk ) { return is_array( $x ) && ( $mk[ (string) ( $x['b'] ?? '' ) ] ?? '' ) === $kk; } ) ); }
		$add( 'Medialität', 'Treffer-Übung mit Zähler (Raten, Absicht, für zwei)', mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['n'] ); } ) );
		$add( 'Medialität', 'Zielbild, Ziel von morgen oder Bild der Woche aufgedeckt', mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && '' !== (string) ( $x['z'] ?? '' ); } ) );
		$add( 'Medialität', 'Eindruck notiert (Medial-Journal)', mxcs_meta( 'mxme_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && '' !== trim( (string) ( $x['t'] ?? '' ) ); } ) );
	}

	// Schnelleintrag (seit 1.528.0): modules/120-schnelleintrag.php (Meta 'mxqe_l' = alle Schnelleinträge, 'mxqe_e' = eigene Karten)
	if ( function_exists( 'mxqe_arten' ) ) {
		$add( 'Schnelleintrag', 'Schnelleintrag festgehalten (alle Arten)', mxcs_meta( 'mxqe_l', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['a'] ); } ) );
		$add( 'Schnelleintrag', 'Schnelleintrag ergänzt oder abgehakt', mxcs_meta( 'mxqe_l', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && ! empty( $x['st'] ); } ) );
		$add( 'Schnelleintrag', 'Wahrnehmungen & Erkenntnisse (Karte in Medialität)', mxcs_meta( 'mxqe_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && in_array( (string) ( $x['k'] ?? '' ), array( 'erk', 'wahr', 'syn' ), true ); } ) );
		$add( 'Schnelleintrag', 'Meine Erfolge (Karte im Logbuch)', mxcs_meta( 'mxqe_e', 'mxcs_ts_feld', function ( $k, $x ) { return is_array( $x ) && 'erf' === (string) ( $x['k'] ?? '' ); } ) );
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


	// 8. KI-Analyse und Nutzung
	$k7 = array(); $k30 = array(); $ka = array();
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxan_t'" ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) || empty( $v['text'] ) ) { continue; } $uid = (int) $r->user_id; $t = (int) ( $v['ts'] ?? 0 ); $ka[] = $uid;
		if ( $t >= $ts7 ) { $k7[] = $uid; } if ( $t >= $ts30 ) { $k30[] = $uid; }
	}
	$add( 'KI-Analyse und Nutzung', 'KI-Analyse erstellt', array( $k7, $k30, $ka, true ), false );

	// 9. Zähler (ohne Meditation und Atmen, die stehen bei Relax)
	if ( function_exists( 'mxz_t' ) && function_exists( 'mxz_liste' ) ) {
		foreach ( mxz_liste() as $c ) {
			if ( in_array( $c['slug'], array( 'meditation', 'atem' ), true ) ) { continue; }
			$add( 'Zähler', $c['titel'], mxcs_tab( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', $c['slug'] ) ) );
		}
	}
	list( $bz, $d['blog_top'] ) = mxcs_blog_daten(); $B['Blog'][] = $bz;
	$d['bereiche'] = $B;
	$d['aktiv7'] = count( array_unique( $akt7 ) ); $d['aktiv30'] = count( array_unique( $akt30 ) );
	$d['admin_aktiv7'] = count( array_unique( $akt7a ) ); $d['admin_aktiv30'] = count( array_unique( $akt30a ) );
	return $d;
}

function mxcs_farben() {
	return array(
		'52-Wochen-Programm' => array( '#2f6fd1', '#e8f0fc' ), 'Beobachter' => array( '#7c4dff', '#f0eaff' ), 'Logbuch' => array( '#b8891c', '#fbf3df' ),
		'Nachtlabor' => array( '#26307a', '#e6e8f7' ), 'Medialität' => array( '#0f8a6a', '#e0f5ee' ), 'Schnelleintrag' => array( '#b8860b', '#fdf6df' ), 'Relax' => array( '#1f8fb5', '#e3f4fa' ), 'Austausch und FLUX' => array( '#1a7f37', '#e4f4e8' ),
		'KI-Analyse und Nutzung' => array( '#d9710f', '#fdeedd' ), 'Zähler' => array( '#55677a', '#eaeef2' ), 'Blog' => array( '#b4234a', '#fde8ee' ), 'Mentor Portal' => array( '#0f766e', '#e3f4f2' ),
	);
}
// Gemeinsame Darstellung für den Admin-Bereich und die Admin-App
function mxcs_bereich_html( $bn, $zeilen, $f ) {
	$h = '';
	$c = $f[ $bn ] ?? array( '#555', '#eee' );
	$h .= '<details style="margin:0 0 12px;border:2px solid ' . $c[0] . ';border-radius:14px;overflow:hidden;background:#fff;max-width:900px"><summary style="background:' . $c[0] . ';padding:12px 16px;cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center"><b style="color:#fff!important;font-size:17px">' . esc_html( $bn ) . '</b><span style="color:#fff!important;font-size:13px">' . count( $zeilen ) . ' ▾</span></summary>'
		. '<table style="width:100%;border-collapse:collapse"><thead><tr style="background:' . $c[1] . '"><th rowspan="2" style="text-align:left;padding:8px 14px;font-size:13px;color:#14112b">Was</th><th colspan="3" style="padding:6px 4px 0;font-size:12px;color:#14112b">Mitglieder: Personen (Nutzungen)</th><th colspan="3" style="padding:6px 4px 0;font-size:12px;color:#3f4700;background:#e3ec7a;border-left:3px solid #8a9a00">Admin: Nutzungen</th></tr>'
		. '<tr style="background:' . $c[1] . '"><th style="padding:2px 4px 8px;font-size:12px;width:52px;color:#14112b">7 Tage</th><th style="padding:2px 4px 8px;font-size:12px;width:52px;color:#14112b">30 Tage</th><th style="padding:2px 4px 8px;font-size:12px;width:62px;color:#14112b">gesamt</th><th style="padding:2px 4px 8px;font-size:12px;width:44px;color:#3f4700;background:#e3ec7a;border-left:3px solid #8a9a00">7 T.</th><th style="padding:2px 4px 8px;font-size:12px;width:44px;color:#3f4700;background:#e3ec7a">30 T.</th><th style="padding:2px 4px 8px;font-size:12px;width:52px;color:#3f4700;background:#e3ec7a">ges.</th></tr></thead><tbody>';
	foreach ( $zeilen as $z ) {
		$h .= '<tr style="border-top:1px solid ' . $c[1] . '"><td style="padding:9px 14px;font-size:14px;color:#14112b">' . esc_html( $z[0] ) . '</td>';
		for ( $i = 1; $i <= 6; $i++ ) {
			$ad = $i > 3; $v = $z[ $i ] ?? null; $n = ! $ad ? ( $z[ $i + 6 ] ?? null ) : null;
			$h .= '<td style="text-align:center;padding:7px 4px;font-size:' . ( $ad ? '14' : '15' ) . 'px;font-weight:' . ( 3 === $i || 6 === $i ? '700' : '500' ) . ';color:' . ( $ad ? '#3f4700' : '#14112b' ) . ( $ad ? ';background:#f1f6b8' : '' ) . ( 4 === $i ? ';border-left:3px solid #8a9a00' : '' ) . '">' . ( null === $v ? '–' : (int) $v ) . ( null !== $n && null !== $v ? '<br><span style="font-size:11px;font-weight:400;color:#6b6b80">(' . (int) $n . '×)</span>' : '' ) . '</td>';
		}
		$h .= '</tr>';
	}
	$h .= '</tbody></table></details>';
	return $h;
}
function mxcs_html( $d, $neu_url ) {
	$p = function ( $a, $b ) { return $b ? round( 100 * $a / $b ) . ' %' : '–'; };
	$h = '<div class="mxk-card" style="background:#fff"><h3 style="margin:0 0 4px">BaseCamp-Statistik</h3><p class="mxk-small" style="margin:0"><a href="' . esc_url( $neu_url ) . '">Jetzt neu berechnen</a></p></div>';
	if ( ! empty( $d['community_seit'] ) ) { $tg = max( 0, (int) floor( ( time() - (int) $d['community_seit'] ) / DAY_IN_SECONDS ) ); $h .= '<div style="margin:12px 0 0;padding:10px 14px;border-radius:12px;background:#ece6ff;border:1px solid #b9a6f5;color:#2a1f5c;font-size:15px">🚀 <b>BaseCamp gestartet am ' . esc_html( wp_date( 'j. F Y', (int) $d['community_seit'] ) ) . '</b> (erster Eintrag eines Mitglieds, seit ' . (int) $tg . ' ' . ( 1 === $tg ? 'Tag' : 'Tagen' ) . ')</div>'; }
	$k = array( array( $d['konten'], 'Mitglieder-Konten (ohne Admins)' ), array( $d['gestartet'], 'haben das BaseCamp gestartet (' . $p( $d['gestartet'], $d['konten'] ) . ')' ), array( $d['aktiv30'], 'aktiv in den letzten 30 Tagen (' . $p( $d['aktiv30'], $d['gestartet'] ) . ' der Gestarteten)' ), array( $d['aktiv7'], 'aktiv in den letzten 7 Tagen (' . $p( $d['aktiv7'], $d['gestartet'] ) . ')' ) );
	$h .= '<div style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0">';
	foreach ( $k as $x ) { $h .= '<div style="flex:1 1 150px;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:12px 14px"><b style="display:block;font-size:26px;color:#2a1f5c">' . esc_html( number_format_i18n( $x[0] ) ) . '</b><span style="font-size:13px;color:#50575e">' . esc_html( $x[1] ) . '</span></div>'; }
	$h .= '</div>';
	if ( ! empty( $d['anmeldungen'] ) ) {
		$an = $d['anmeldungen']; $mx = max( 1, max( $an ) ); $sum = array_sum( $an ); $dies = (int) end( $an ); $vor = count( $an ) > 1 ? (int) array_values( $an )[ count( $an ) - 2 ] : 0;
		$h .= '<div style="margin:0 0 18px;border:2px solid #1a7f37;border-radius:14px;overflow:hidden;background:#fff;max-width:900px"><div style="background:#1a7f37;padding:10px 16px"><b style="color:#fff!important;font-size:17px">Neuanmeldungen pro Woche</b></div><div style="padding:12px 16px;background:#e4f4e8;display:flex;gap:18px;flex-wrap:wrap"><span><b style="font-size:22px">' . $dies . '</b> <span style="font-size:13px">diese Woche</span></span><span><b style="font-size:22px">' . $vor . '</b> <span style="font-size:13px">letzte Woche</span></span><span><b style="font-size:22px">' . $sum . '</b> <span style="font-size:13px">in 12 Wochen</span></span></div>';
		$h .= '</div>';
	}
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
	$f = mxcs_farben(); $mp_teil = array( 'Mentor Portal', 'KI-Analyse und Nutzung' ); // Seit 1.826.0: diese beiden stehen im Reiter Mentor Portal
	foreach ( $d['bereiche'] as $bn => $zeilen ) {
		if ( in_array( $bn, $mp_teil, true ) ) { continue; }
		$h .= mxcs_bereich_html( $bn, $zeilen, $f );
	}
	if ( ! empty( $d['blog_top'] ) ) {
		$h .= '<details style="margin:0 0 12px;border:2px solid #b4234a;border-radius:14px;overflow:hidden;background:#fff;max-width:900px"><summary style="background:#b4234a;padding:12px 16px;cursor:pointer;list-style:none"><b style="color:#fff!important;font-size:17px">Blog: meistgeöffnete Beiträge (Personen, ohne Admins)</b></summary><table style="width:100%;border-collapse:collapse"><thead><tr style="background:#fde8ee"><th style="text-align:left;padding:8px 14px;font-size:13px;color:#14112b">Beitrag</th><th style="padding:8px 6px;font-size:13px;width:70px;color:#14112b">7 Tage</th><th style="padding:8px 6px;font-size:13px;width:70px;color:#14112b">30 Tage</th><th style="padding:8px 10px;font-size:13px;width:90px;color:#14112b">insgesamt</th></tr></thead><tbody>';
		foreach ( $d['blog_top'] as $z ) { $h .= '<tr style="border-top:1px solid #fde8ee"><td style="padding:9px 14px;font-size:14px;color:#14112b">' . esc_html( $z[0] ) . '</td><td style="text-align:center;padding:9px 6px;color:#14112b">' . (int) $z[1] . '</td><td style="text-align:center;padding:9px 6px;color:#14112b">' . (int) $z[2] . '</td><td style="text-align:center;padding:9px 6px;font-weight:700;color:#14112b">' . (int) $z[3] . '</td></tr>'; }
		$h .= '</tbody></table></details>';
	}
	// Neue Starter pro Woche
	$wk = array(); for ( $i = 7; $i >= 0; $i-- ) { $wk[ strtotime( 'monday this week', time() - $i * WEEK_IN_SECONDS ) ] = 0; }
	$keys = array_keys( $wk );
	foreach ( $d['start'] as $ts ) { foreach ( array_reverse( $keys ) as $kv ) { if ( $ts >= $kv ) { $wk[ $kv ]++; break; } } }
	$h .= '<details class="mxk-card" style="background:#fff;max-width:900px"><summary style="cursor:pointer;font-weight:700;font-size:17px">Neue Teilnehmer pro Woche</summary><table style="border-collapse:collapse"><thead><tr><th style="text-align:left;padding:4px 18px 4px 0">Woche ab</th><th style="padding:4px 0">Neu gestartet</th></tr></thead><tbody>';
	foreach ( $wk as $ts => $n ) { $h .= '<tr><td style="padding:3px 18px 3px 0">' . esc_html( date_i18n( 'j.n.Y', $ts ) ) . '</td><td style="text-align:center">' . (int) $n . '</td></tr>'; }
	$h .= '</tbody></table></details>';
	$v = array(); foreach ( $d['wochen'] as $n ) { $v[ $n ] = ( $v[ $n ] ?? 0 ) + 1; } ksort( $v );
	$h .= '<details class="mxk-card" style="background:#fff;max-width:900px"><summary style="cursor:pointer;font-weight:700;font-size:17px">Bei welcher Woche stehen die Teilnehmer?</summary><table style="border-collapse:collapse"><thead><tr><th style="text-align:left;padding:4px 18px 4px 0">Woche</th><th style="padding:4px 0">Personen</th></tr></thead><tbody>';
	foreach ( $v as $w => $n ) { $h .= '<tr><td style="padding:3px 18px 3px 0">Woche ' . (int) $w . '</td><td style="text-align:center">' . (int) $n . '</td></tr>'; }
	$h .= '</tbody></table></details>';
	if ( function_exists( 'mxlz_html' ) ) { $h .= mxlz_html(); }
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
// Seit 1.826.0: Statistik Reiter "Mentor Portal": Käufer, Gesprächszeit-Verbrauch und die Nutzung aller Bereiche des Mentor Portals
function mxcs_mentor_html( $d, $neu_url ) {
	$h = '<div class="mxk-card" style="background:#fff;border:2px solid #0f766e;border-top-width:8px"><h3 style="margin:0 0 4px">Mentor-Portal-Statistik</h3><p class="mxk-small" style="margin:0"><a href="' . esc_url( $neu_url ) . '">Jetzt neu berechnen</a></p></div>';
	$kauf = 0;
	if ( function_exists( 'wc_get_orders' ) && function_exists( 'mxp_produkt_woo' ) ) {
		try { foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 500, 'return' => 'ids' ) ) as $oid ) { $o = wc_get_order( $oid ); if ( ! $o ) { continue; } foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === (int) mxp_produkt_woo() ) { $kauf++; break; } } } } catch ( \Throwable $e ) { unset( $e ); }
	}
	$k = array( array( $kauf, 'Käufer des Mentor Portals' ) );
	$h .= '<div style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0">';
	foreach ( $k as $x ) { $h .= '<div style="flex:1 1 150px;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:12px 14px"><b style="display:block;font-size:26px;color:#0f766e">' . esc_html( number_format_i18n( $x[0] ) ) . '</b><span style="font-size:13px;color:#50575e">' . esc_html( $x[1] ) . '</span></div>'; }
	$h .= '</div>';
	$f = mxcs_farben();
	foreach ( array( 'Mentor Portal', 'KI-Analyse und Nutzung' ) as $bn ) { if ( ! empty( $d['bereiche'][ $bn ] ) ) { $h .= mxcs_bereich_html( $bn, $d['bereiche'][ $bn ], $f ); } }
	if ( function_exists( 'mxp_bud_verbrauch_html' ) ) { $v = mxp_bud_verbrauch_html(); if ( '' !== $v ) { $h .= ( function_exists( 'mxp_css' ) ? mxp_css() : '' ) . '<div class="mxk-card" style="border:2px solid #3f6fb5;border-top-width:8px"><h3 style="margin-top:0">📊 Gesprächszeit: Verbrauch diesen Monat</h3>' . $v . '</div>'; } }
	return $h;
}
function mxcs_daten_cache( $neu = false ) {
	$d = get_transient( 'mxcs_cache7' );
	if ( $neu || ! is_array( $d ) ) { $d = mxcs_daten(); set_transient( 'mxcs_cache7', $d, 10 * MINUTE_IN_SECONDS ); }
	return $d;
}
function mxcs_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$d = mxcs_daten_cache( ! empty( $_GET['neu'] ) );
	echo '<div class="wrap">' . mxcs_html( $d, add_query_arg( 'neu', 1 ) ) . mxcs_mentor_html( $d, add_query_arg( 'neu', 1 ) ) . '</div>';
}
