<?php
/**
 * Matrixxer Core: Tageskarte, Check-in und Tagesritual (Praefix mxtg_).
 * 366 Tageskarten (jeden Tag eine andere), Check-in morgens/mittags/abends, Tagesritual mit Fortschrittsring und Serie.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

// ---------------------------------------------------------------------------
// Karten
// ---------------------------------------------------------------------------
function mxtg_karten() {
	static $k = null;
	if ( null === $k ) {
		$k = array(); $f = defined( 'MXC_DIR' ) ? MXC_DIR . 'data/tag-karten.json' : '';
		if ( $f && file_exists( $f ) ) { $j = json_decode( (string) file_get_contents( $f ), true ); if ( is_array( $j ) ) { $k = $j; } }
	}
	return $k;
}
// Karte fuer ein Datum (Y-m-d): fuer alle Mitglieder am gleichen Tag die gleiche, ueber das Jahr immer eine andere
function mxtg_karte( $datum ) {
	$k = mxtg_karten(); if ( ! $k ) { return null; }
	$z = (int) gmdate( 'z', strtotime( $datum . ' 12:00:00 UTC' ) );
	$i = $z % count( $k ); $c = $k[ $i ]; $c['nr'] = $z + 1; return $c;
}
function mxtg_heute() { return current_time( 'Y-m-d' ); }

// ---------------------------------------------------------------------------
// Daten je Mitglied: [ Datum => [ 'k' => 1, 'c' => [ slot => [ 's' => 1..5, 't' => text ] ] ] ]
// ---------------------------------------------------------------------------
function mxtg_daten( $uid ) { $d = get_user_meta( $uid, 'mxtg_d', true ); return is_array( $d ) ? $d : array(); }
function mxtg_speichern( $uid, $d ) {
	krsort( $d ); $d = array_slice( $d, 0, 400, true ); update_user_meta( $uid, 'mxtg_d', $d );
}
function mxtg_slots() { $a = array( 'mittag' => array( 'Tagsüber', '☀️' ), 'abend' => array( 'Abends', '🌙' ) ); $z = function_exists( 'mxtb_sz' ) ? mxtb_sz() : 'beide'; return 'beide' === $z ? $a : array( $z => $a[ $z ] ); }

function mxtg_stimmungen() { return array( 1 => array( '😞', 'Schwer' ), 2 => array( '🙁', 'Mau' ), 3 => array( '😐', 'Okay' ), 4 => array( '🙂', 'Gut' ), 5 => array( '😄', 'Super' ) ); }
function mxtg_tag_aktiv( $e ) { return ! empty( $e['k'] ) || ! empty( $e['c'] ); }
function mxtg_aktive_tage( $uid, $von = '' ) {
	global $wpdb; $o = array(); $w = '' !== $von ? $wpdb->prepare( ' AND tag>=%s', $von ) : '';
	foreach ( mxtg_daten( $uid ) as $t => $e ) { if ( mxtg_tag_aktiv( $e ) && ( '' === $von || $t >= $von ) ) { $o[ $t ] = true; } }
	$q = array();
	if ( function_exists( 'mxz_t' ) ) { $q[] = 'SELECT DISTINCT tag FROM ' . mxz_t() . $wpdb->prepare( ' WHERE user_id=%d', $uid ) . " AND art='a'" . $w; }
	if ( function_exists( 'mxtr_t' ) ) { $q[] = 'SELECT DISTINCT tag FROM ' . mxtr_t( 'eintrag' ) . $wpdb->prepare( ' WHERE user_id=%d', $uid ) . $w; }
	if ( function_exists( 'mxco_t' ) ) { $q[] = 'SELECT DISTINCT tag FROM ' . mxco_t( 'eintrag' ) . $wpdb->prepare( ' WHERE user_id=%d', $uid ) . $w; }
	foreach ( $q as $sql ) { foreach ( (array) $wpdb->get_col( $sql ) as $t ) { if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $t ) ) { $o[ $t ] = true; } } }
	if ( function_exists( 'mxtb_eintraege' ) ) { foreach ( mxtb_eintraege() as $t => $x ) { if ( ( '' === $von || $t >= $von ) && ( ! empty( $x['tx'] ) || ! empty( $x['f'] ) || ! empty( $x['trig'] ) ) ) { $o[ $t ] = true; } } }
	// Seit 1.481.0 zählen auch Selbsterkenntnis, Matrix & Realität und Ruhepol als aktiver Tag (wie in den Bereichen von Mein Fortschritt)
	if ( function_exists( 'mxbo_alle' ) ) { foreach ( (array) mxbo_alle( $uid ) as $x ) { if ( ! is_array( $x ) || empty( $x['ts'] ) || ! in_array( (string) ( $x['k'] ?? '' ), array( 'a', 's', 't', 'b', 'r' ), true ) ) { continue; } $t = wp_date( 'Y-m-d', (int) $x['ts'] ); if ( '' === $von || $t >= $von ) { $o[ $t ] = true; } } }
	$rp = get_user_meta( $uid, 'mxst', true );
	if ( is_array( $rp ) ) { foreach ( array( 'done', 'pm' ) as $rk ) { foreach ( (array) ( $rp[ $rk ] ?? array() ) as $t => $n ) { $t = (string) $t; if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $t ) && ( '' === $von || $t >= $von ) && ( is_array( $n ) ? $n : (int) $n > 0 ) ) { $o[ $t ] = true; } } } }
	return $o;
}
// Perfekte Tage (seit 1.510.0): Tage, an denen alles in „Mein Tag“ geschafft war. Einmal gemerkt, bleibt der Tag perfekt.
function mxtg_perfekt( $uid ) { $m = get_user_meta( $uid, 'mxtg_pf', true ); return is_array( $m ) ? $m : array(); }
function mxtg_perfekt_merken( $uid, $ok, $n ) {
	if ( (int) $n < 1 || (int) $ok < (int) $n ) { return false; } $h = function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' ); $m = mxtg_perfekt( $uid ); if ( isset( $m[ $h ] ) ) { return true; }
	$m[ $h ] = (int) $n; ksort( $m ); update_user_meta( $uid, 'mxtg_pf', $m ); if ( function_exists( 'delete_transient' ) ) { delete_transient( 'mxtg_pk_' . $uid ); } return true;
}
// Leise nach einer Eingabe prüfen (höchstens alle 20 Sekunden), damit der Tag auch zählt, wenn danach niemand mehr die Startseite öffnet
function mxtg_perfekt_leise() {
	if ( ! is_user_logged_in() || ! function_exists( 'mxht_zahlen' ) ) { return; } $uid = get_current_user_id(); $h = function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' );
	if ( isset( mxtg_perfekt( $uid )[ $h ] ) || get_transient( 'mxtg_pfl_' . $uid ) ) { return; } set_transient( 'mxtg_pfl_' . $uid, 1, 20 );
	try { $z = (array) mxht_zahlen( $uid ); mxtg_perfekt_merken( $uid, (int) ( $z[0] ?? 0 ), (int) ( $z[1] ?? 0 ) ); } catch ( \Throwable $e ) { return; }
}
add_action( 'shutdown', function () { if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() && ! empty( $_POST ) ) { mxtg_perfekt_leise(); } }, 2 );
// Pause-Tage (seit 1.535.0): Tage, an denen jemand „Heute Pause“ getippt hat. Sie halten die Serie, zählen aber nicht als aktiver Tag und nicht als „offen geblieben“.
function mxtg_pause_tage( $uid ) { $m = get_user_meta( $uid, 'mxtg_pause', true ); return is_array( $m ) ? array_fill_keys( array_map( 'strval', $m ), 1 ) : array(); }
function mxtg_pause_heute( $uid ) { $h = function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' ); return isset( mxtg_pause_tage( $uid )[ $h ] ); }
function mxtg_serie( $uid ) {
	static $c = array(); if ( isset( $c[ $uid ] ) ) { return $c[ $uid ]; }
	$a = mxtg_aktive_tage( $uid, gmdate( 'Y-m-d', strtotime( mxtg_heute() . ' 12:00:00 UTC' ) - 400 * DAY_IN_SECONDS ) ); $t = strtotime( mxtg_heute() . ' 12:00:00 UTC' ); $n = 0;
	if ( empty( $a[ gmdate( 'Y-m-d', $t ) ] ) ) { $t -= DAY_IN_SECONDS; }
	$pz = mxtg_pause_tage( $uid ); $g = 0;
	while ( $g++ < 800 ) { $d = gmdate( 'Y-m-d', $t ); if ( ! empty( $a[ $d ] ) ) { $n++; } elseif ( empty( $pz[ $d ] ) ) { break; } $t -= DAY_IN_SECONDS; } // ein Pause-Tag hält die Serie, zählt aber nicht mit
	return $c[ $uid ] = $n;
}
function mxtg_zaehler_heute( $slugs ) {
	if ( ! function_exists( 'mxz_c' ) || ! function_exists( 'mxz_stand' ) ) { return null; }
	$uid = get_current_user_id(); $da = false; $ok = false;
	foreach ( $slugs as $s ) { $c = mxz_c( $s ); if ( ! $c ) { continue; } $da = true; $st = mxz_stand( $uid, $c ); $zl = ( 'tipp' === $c['art'] && function_exists( 'mxz_ziel' ) ) ? (int) mxz_ziel( $uid, $c ) : 0; if ( $zl > 0 ? (int) $st['heute'] >= $zl : (int) $st['heute'] > 0 ) { $ok = true; } }
	return $da ? $ok : null;
}
// Schritte des Check-ins (haken sich von selbst ab): [ Titel, erledigt, Link, Kurzname ]
function mxtg_schritte( $uid ) {
	global $wpdb; $heute = mxtg_heute(); $d = mxtg_daten( $uid ); $e = $d[ $heute ] ?? array(); $s = array();
	// Stimmungs-Check-in und Logbuch sind ein Punkt: abgehakt, sobald eines von beidem heute gemacht ist
	$cin = ! empty( $e['c'] );
	if ( function_exists( 'mxtb_eintraege' ) ) { $lb = mxtb_eintraege(); $x = $lb[ $heute ] ?? array(); $s[] = array( 'Logbuch geführt', $cin || ! empty( $x['tx'] ) || ! empty( $x['f'] ) || ! empty( $x['trig'] ), mxtb_url(), 'Logbuch' ); }
	else { $s[] = array( 'Wie geht es dir gerade?', $cin, mxco_url( array( 'ansicht' => 'bereich' ) ), 'Stimmung' ); }
	foreach ( array( array( array( 'dankbarkeit' ), 'Dankbar gewesen', 'Dankbar' ), array( array( 'bewusst' ), 'Bewusst geworden', 'Bewusst' ), array( array( 'reality' ), 'Reality Check gemacht', 'Reality' ), array( array( 'atem', 'meditation' ), 'Geatmet oder meditiert', 'Atmen' ) ) as $z ) {
		$ok = mxtg_zaehler_heute( $z[0] ); if ( null === $ok ) { continue; }
		$s[] = array( $z[1], $ok, 'atem' === $z[0][0] ? mxco_url( array( 'ansicht' => 'atmen' ) ) : mxco_url( array( 'ansicht' => 'zaehler' ) ), $z[2] );
	}
	$ib = mxtg_zaehler_heute( array( 'einschlafen' ) ); if ( function_exists( 'mxtr_t' ) ) { $vt = array( $heute, current_time( 'Y-m-d' ) ); if ( function_exists( 'mxtr_vorsatz_abend' ) ) { $vt[] = mxtr_vorsatz_abend(); } $vt = array_values( array_unique( $vt ) ); $vp = implode( ',', array_fill( 0, count( $vt ), '%s' ) ); $ib = (bool) $ib || (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'vorsatz' ) . " WHERE user_id=%d AND (tag IN ($vp) OR DATE(datum) IN ($vp))", array_merge( array( $uid ), $vt, $vt ) ) ) > 0; }
	// „Intention gesetzt“ steht nicht mehr im Tagesritual: die Absicht gibt es im Nachtlabor (Abends Absicht gesetzt)
	if ( false && null !== $ib ) { $s[] = array( 'Intention gesetzt', $ib, function_exists( 'mxnl_url' ) ? mxnl_url( 'intention' ) : mxco_url( array( 'ansicht' => 'zaehler' ) ), 'Intention', 1 ); }
	if ( function_exists( 'mxnl_entspannen_html' ) ) { $em = get_user_meta( $uid, 'mxnl_ent', true ); $s[] = array( 'Entspannungsübung gemacht', is_array( $em ) && ! empty( $em[ $heute ] ), mxnl_url( 'entspannen' ), 'Entspannen', 1 ); }
	if ( function_exists( 'mxtr_t' ) ) { $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) ); $s[] = array( 'Traum eingetragen', $n > 0, mxco_url( array( 'ansicht' => 'traum' ) ), 'Traum' ); }
	if ( function_exists( 'mxco_t' ) ) { $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) ); $s[] = array( 'Wochen-Journal geschrieben', $n > 0, mxco_url( array( 'ansicht' => 'woche' ) ), 'Journal' );
		$b = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s AND geteilt=1', $uid, $heute ) ) + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'antwort' ) . ' WHERE user_id=%d AND DATE(datum)=%s', $uid, $heute ) );
		if ( function_exists( 'mxax_t' ) ) { $b += (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND DATE(datum)=%s AND geloescht IS NULL', $uid, $heute ) ); }
		$s[] = array( 'Beitrag geschrieben', $b > 0, mxco_url( array( 'ansicht' => 'woche' ) ), 'Beitrag', 1 ); }
	return $s;
}

// ---------------------------------------------------------------------------
// Speichern (laeuft ueber die normale Seite, nicht ueber admin-post.php)
// ---------------------------------------------------------------------------
function mxtg_post_url() { return home_url( add_query_arg( null, null ) ); }
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxtg_fe'] ) || is_admin() ) { return; }
	if ( ! is_user_logged_in() ) { return; }
	if ( ! isset( $_POST['_mxtg'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mxtg'] ) ), 'mxtg' ) ) { return; }
	$uid = get_current_user_id(); $a = sanitize_key( $_POST['mxtg_a'] ?? '' ); $heute = mxtg_heute(); $d = mxtg_daten( $uid ); $tg = $heute;
	if ( 'checkin' === $a && ! empty( $_POST['tag'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['tag'] ) && $_POST['tag'] <= $heute ) { $tg = (string) $_POST['tag']; }
	$e = $d[ $tg ] ?? array();
	if ( 'karte' === $a ) { $e['k'] = 1; }
	if ( 'checkin' === $a ) {
		$sl = sanitize_key( $_POST['slot'] ?? '' ); $st = (int) ( $_POST['stimmung'] ?? 0 );
		if ( isset( mxtg_slots()[ $sl ] ) && $st >= 1 && $st <= 5 ) {
			$t = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ); $t = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 200 ) : substr( $t, 0, 200 );
			$c = isset( $e['c'] ) && is_array( $e['c'] ) ? $e['c'] : array(); $c[ $sl ] = array( 's' => $st, 't' => $t ); $e['c'] = $c;
		}
	}
	$d[ $tg ] = $e; mxtg_speichern( $uid, $d );
	if ( ! empty( $_POST['ajax'] ) ) { echo 'ok'; exit; }
	$ziel = wp_get_raw_referer(); if ( ! $ziel ) { $ziel = mxco_url( array( 'ansicht' => 'tag' ) ); }
	if ( 'karte' === $a ) { $ziel = add_query_arg( 'karte', '1', remove_query_arg( 'karte', $ziel ) ); }
	wp_safe_redirect( $ziel ); exit;
}, 1 );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxtg_css() {
	static $x = false; if ( $x ) { return ''; } $x = true;
	return '<style>'
		. '.mxtg-ring{display:flex;gap:18px;align-items:center;flex-wrap:wrap}.mxtg-ring svg{width:112px;height:112px;flex:none}.mxtg-ring .bg{stroke:rgba(128,128,128,.25)}.mxtg-ring .fg{stroke:#c9a13b;transition:stroke-dashoffset .6s}.mxtg-ring text{fill:#1b1533;font-weight:800;font-size:22px}'
		. '.mxtg-ring ul{list-style:none;margin:0;padding:0;flex:1;min-width:200px}.mxtg-ring li{padding:5px 0;font-size:15px}.mxtg-ring li a{color:inherit;text-decoration:none}.mxtg-ring li.ok{opacity:.65;text-decoration:line-through}.mxtg-ring li i{font-style:normal;display:inline-block;width:1.5em}'
		. '.mxtg-kompakt{display:flex;gap:14px;align-items:center;margin:0 0 14px;padding:10px 16px;border-radius:16px;border:1px solid rgba(201,161,59,.6);background:rgba(201,161,59,.10);color:#1b1533!important;text-decoration:none!important}.mxtg-kompakt *{color:#1b1533!important}.mxtg-kompakt .bg{stroke:rgba(27,21,51,.18)}.mxtg-kompakt .fg{stroke:#c9a13b;transition:stroke-dashoffset .6s}.mxtg-kompakt svg text{fill:#1b1533!important;font-weight:800}.mxtg-kompakt svg{width:58px;height:58px;flex:none}.mxtg-kompakt svg text{font-size:24px}.mxtg-kompakt .tx{display:block;min-width:0}.mxtg-kompakt .tx>span{display:flex;flex-wrap:wrap;gap:2px 12px;font-size:13px;margin:2px 0}.mxtg-kompakt i{font-style:normal;white-space:nowrap}.mxtg-kompakt i.ok{opacity:.6}.mxtg-kompakt em{font-style:normal;font-size:13px;font-weight:700}.mxtg-ch{min-width:0}.mxtg-ch .tx{width:100%;min-width:0}.mxtg-g .mxtg-ch .tx>b{display:block;white-space:normal!important;line-height:1.2;margin:0 0 2px;font-size:13px!important}'
		. '.mxtg-paar{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}.mxtg-paar .mxtg-kompakt{margin:0;padding:10px 12px;gap:10px;min-width:0}.mxtg-paar .mxtg-kompakt svg{width:50px;height:50px}.mxtg-paar .mxtg-kompakt svg text{font-size:21px}.mxtg-paar .tx{flex:1;min-width:0}.mxtg-paar .tx>b{display:block;font-size:15px}.mxtg-paar .tx>span{display:block;font-size:12.5px;margin:1px 0}.mxtg-paar em{display:block}@media(min-width:601px){.mxtg-paar .tx>b{display:inline-block;margin-right:10px}.mxtg-paar .tx>em{display:inline-block}.mxtg-paar .tx>span.mxtg-st4{display:grid;grid-template-columns:1fr 1fr;gap:2px 18px;margin:6px 0!important}.mxtg-paar .mxtg-kompakt svg{width:64px;height:64px}}.mxtg-st4 i{display:block;white-space:nowrap}.mxtg-st4{margin:3px 0!important}.mxtg-mb{display:block;height:9px;border-radius:6px;background:rgba(27,21,51,.18);overflow:hidden;margin:5px 0}.mxtg-mb u{display:block;height:100%;background:linear-gradient(90deg,#c9a13b,#e9cf86);text-decoration:none}@media(max-width:380px){.mxtg-paar .mxtg-kompakt svg{display:none}}'
		. '.mxtg-serie{font-weight:700;margin:.4em 0 0}'
		. '.mxtg-karte{border:2px solid #c9a13b!important;background:linear-gradient(160deg,rgba(201,161,59,.16),rgba(120,80,200,.10))!important;text-align:center;padding:26px 20px!important}.mxtg-karte .nr{font-size:13px;letter-spacing:.08em;text-transform:uppercase;opacity:.75}.mxtg-karte h3{font-size:24px;margin:.3em 0 .5em}.mxtg-karte .text{font-size:17px;line-height:1.55;margin:0 0 .9em}.mxtg-karte .aufg{display:inline-block;text-align:left;border-radius:12px;padding:12px 16px;background:rgba(128,128,128,.14);font-size:15px;line-height:1.5}'
		. '.mxtg-zu{cursor:pointer;text-align:center;padding:34px 20px!important}.mxtg-zu .back{font-size:54px;line-height:1}.mxtg-zu button{margin-top:14px}'
		. '.mxtg-st{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}.mxtg-st label{cursor:pointer;text-align:center;padding:8px 10px;border:1px solid rgba(128,128,128,.4);border-radius:12px;min-width:58px;font-size:12px}.mxtg-st label span{display:block;font-size:26px}.mxtg-st input{position:absolute;opacity:0}.mxtg-st input:checked+label,.mxtg-st label:has(input:checked){border-color:#c9a13b;background:rgba(201,161,59,.22)}'
		. '.mxtg-sl{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0}.mxtg-sl label{cursor:pointer;padding:7px 14px;border:1px solid rgba(128,128,128,.4);border-radius:20px;font-size:14px}.mxtg-sl input{position:absolute;opacity:0}.mxtg-sl label:has(input:checked){border-color:#c9a13b;background:rgba(201,161,59,.22)}'
		. '.mxtg-form textarea{width:100%;min-height:64px;box-sizing:border-box;border-radius:10px;padding:8px}'
		. '.mxtg-verl{list-style:none;margin:0;padding:0}.mxtg-verl li{padding:8px 0;border-bottom:1px solid rgba(128,128,128,.2);font-size:14px}.mxtg-verl li b{display:block}'
		. '.mxtg-kd{margin:14px 0 0}.mxtg-kd summary{list-style:none;cursor:pointer;display:block;text-align:center;min-height:46px;box-sizing:border-box}.mxtg-kd summary::-webkit-details-marker{display:none}.mxtg-kd .mxtg-karte{margin:12px 0 0}.mxtg-kb{margin:14px 0 0}.mxtg-kb button{display:block;width:100%;min-height:46px}'
		. '.mxtg-ja{list-style:none;margin:6px 0 14px;padding:0}.mxtg-ja li{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-top:1px solid rgba(128,128,128,.2);font-size:16px}.mxtg-ja li:first-child{border-top:0}.mxtg-ja a{white-space:nowrap;font-size:14px}'
		. '.mxtg-sm{display:flex;align-items:center;gap:8px;margin:8px 0;flex-wrap:wrap}.mxtg-sm>b{flex:0 0 100px}.mxtg-sm button{flex:1 1 0;min-width:44px;max-width:64px;height:48px;font-size:26px;border-radius:14px;border:1px solid rgba(128,128,128,.4);background:#fff;cursor:pointer;padding:0;line-height:1}.mxtg-sm button.on{border:2px solid #c9a13b;background:rgba(201,161,59,.25)}@media(max-width:560px){.mxtg-sm>b{flex:0 0 100%}.mxtg-sm button{max-width:none}}'
		. '.mxtg-tage{display:flex;gap:6px;margin:8px 0 12px}.mxtg-tage span{flex:1;text-align:center;font-size:12px}.mxtg-tage i{display:block;font-style:normal;font-size:22px;line-height:1.3}.mxtg-tage .heute{font-weight:800}'
		. '.mxtg-paar .mxtg-ch{grid-column:1/-1}@media(min-width:900px){.mxtg-paar{grid-template-columns:repeat(3,1fr)}.mxtg-paar .mxtg-ch{grid-column:auto}}.mxtg-kk .tx>span{display:block}.mxtg-kk .mxk-btn{display:block;width:100%;box-sizing:border-box;min-height:46px;margin-top:6px;font-size:14px}.mxtg-kk .mxk-btn:not(.mxk-btn2){background:#c9a13b!important;border:0!important}.mxtg-kp{margin:0 0 14px}.mxtg-kp .mxtg-karte{margin:0}'
		. '.mxtg-paar .mxtg-kk{grid-column:1/-1}@media(min-width:900px){.mxtg-paar .mxtg-kk{grid-column:auto}}@media(max-width:899px){.mxtg-g{grid-template-columns:minmax(0,1.4fr) minmax(0,1fr)!important}}'
		. '.mxtg-g{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:8px;margin:0 0 10px;align-items:stretch}.mxtg-rs{display:grid;grid-template-rows:1fr 1fr;gap:8px;min-width:0}.mxtg-g .mxtg-kompakt{margin:0;padding:8px 10px;height:100%;box-sizing:border-box;display:block;min-width:0}.mxtg-g .mxtg-kompakt svg{width:46px;height:46px}.mxtg-g .mxtg-kompakt svg text{font-size:21px}.mxtg-g .tx>b{display:block;font-size:13.5px;white-space:nowrap}.mxtg-g .tx>em{display:block;font-size:12px}.mxtg-g .tx>small{display:block;font-size:11.5px;opacity:.9;line-height:1.3}.mxtg-g .mxtg-kk .mxk-btn{margin:5px 0 0;min-height:40px;padding:6px 8px;font-size:13px}.mxtg-g .mxtg-ch .mxtg-mb{margin:4px 0 2px;height:7px}@media(min-width:900px){.mxtg-g{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}}'
		. '.mxtg-kp .mxtg-karte,.mxtg-kp .mxtg-karte *{color:#1b1533!important}.mxtg-kp .mxtg-karte{background:#fbf6e6!important}.mxtg-kp .mxtg-karte .aufg{background:rgba(27,21,51,.08)!important}'
		. '.mxtg-tabs{display:flex;gap:6px;margin:0 0 14px;padding:8px;border-radius:20px;background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 4px 14px rgba(43,22,112,.35)}.mxtg-tabs a{flex:1 1 0;min-width:0;min-height:46px;box-sizing:border-box;display:flex;align-items:center;justify-content:center;text-align:center;padding:8px 6px;border-radius:999px;border:1px solid rgba(255,255,255,.28)!important;background:rgba(255,255,255,.12)!important;color:#fff!important;text-decoration:none!important;font-weight:800;font-size:15px;line-height:1.15}.mxtg-tabs a.on,.mxtg-tabs a.is-on{background:linear-gradient(135deg,#e9cf86,#b88a2e)!important;border-color:#e9cf86!important;color:#241800!important}'
		. '</style>';
}
function mxtg_ring_svg( $pct, $zahl ) {
	$u = 2 * M_PI * 46; $off = $u * ( 1 - max( 0, min( 100, $pct ) ) / 100 );
	return '<svg viewBox="0 0 112 112" role="img" aria-label="Tagesritual ' . (int) $pct . ' Prozent"><circle class="bg" cx="56" cy="56" r="46" fill="none" stroke-width="10"/><circle class="fg" cx="56" cy="56" r="46" fill="none" stroke-width="10" stroke-linecap="round" stroke-dasharray="' . round( $u, 1 ) . '" stroke-dashoffset="' . round( $off, 1 ) . '" transform="rotate(-90 56 56)"/><text x="56" y="64" text-anchor="middle">' . esc_html( $zahl ) . '</text></svg>';
}
function mxtg_ring_html( $uid, $kompakt = false, $extra = '' ) {
	$s = mxtg_schritte( $uid ); $n = count( $s ); $ok = 0; foreach ( $s as $x ) { if ( $x[1] ) { $ok++; } }
	$pct = $n ? (int) round( 100 * $ok / $n ) : 0; $serie = mxtg_serie( $uid );
	if ( $kompakt ) {
		$vor = apply_filters( 'mxtg_g_vor', '', $uid ); // Kachel „Heute für dich“ (Modul Heute)
		$bz = function_exists( 'mxbo_uebersicht_html' ) ? mxbo_uebersicht_html( $uid, 'spalte' ) : '';
		$h = '<div class="mxtg-wrap"><div class="mxtg-g' . ( $vor && empty( $GLOBALS['mxht_app'] ) ? ' mxtg-g3' : '' ) . '">' . $vor . '<div class="mxtg-rs' . ( '' !== $bz ? ' mxbo-rs' : '' ) . '">' . $bz;
		$panel = ''; $kk = null; // Tageskarte entfällt in der Übersicht, dort stehen die Beobachter-Zähler (rechte Spalte)
		if ( $kk ) {
			$ed = mxtg_daten( $uid ); $auf = ! empty( $ed[ mxtg_heute() ]['k'] ); $offen = isset( $_GET['karte'] );
			$h .= '<div class="mxtg-kompakt mxtg-kk"><span class="tx"><b>🔮 Tageskarte</b>'
				. '<button type="button" class="mxk-btn" id="mxtg-kb" data-auf="' . ( $auf ? '1' : '0' ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxtg' ) ) . '" data-u="' . esc_url( mxtg_post_url() ) . '" onclick="var p=document.getElementById(\'mxtg-kp\'),o=p.style.display===\'block\';p.style.display=o?\'none\':\'block\';this.textContent=o?\'Tageskarte anzeigen\':\'Tageskarte verbergen\';if(!o&&this.getAttribute(\'data-auf\')===\'0\'){this.setAttribute(\'data-auf\',\'1\');var f=new FormData();f.append(\'mxtg_fe\',\'1\');f.append(\'mxtg_a\',\'karte\');f.append(\'ajax\',\'1\');f.append(\'_mxtg\',this.getAttribute(\'data-n\'));fetch(this.getAttribute(\'data-u\'),{method:\'POST\',body:f,credentials:\'same-origin\'})}">' . ( $offen ? 'Tageskarte verbergen' : 'Tageskarte anzeigen' ) . '</button></span></div>';
			$panel = '<div id="mxtg-kp" class="mxtg-kp" style="display:' . ( $offen ? 'block' : 'none' ) . '"><div class="mxk-card mxtg-karte"><div class="nr">Tageskarte ' . (int) $kk['nr'] . ' von ' . count( mxtg_karten() ) . ' · ' . esc_html( $kk['k'] ) . '</div><h3>' . esc_html( $kk['t'] ) . '</h3><p class="text">' . esc_html( $kk['x'] ) . '</p><div class="aufg"><b>Zum Ausprobieren:</b> ' . esc_html( $kk['a'] ) . '</div></div></div>';
		}
		$c = function_exists( 'mxtg_ch_aktuell' ) ? mxtg_ch_aktuell() : null; $cs = $c ? mxtg_ch_stand( $c, $uid ) : null;
		$ch = '';
		if ( $c && $cs ) { $ch = '<div class="mxtg-kompakt mxtg-ch"><span class="tx"><b>🤝 Wochenchallenge - ' . esc_html( function_exists( 'mxz_c' ) && mxz_c( $c['z'] ) ? mxz_c( $c['z'] )['titel'] : $c['titel'] ) . '</b><small>' . esc_html( mxtg_ch_zeitraum( $c ) ) . '</small><i class="mxtg-mb"><u style="width:' . (int) $cs['pct'] . '%"></u></i><em>' . (int) $cs['summe'] . ' von ' . (int) $c['ziel'] . ' ' . esc_html( $c['einheit'] ) . '</em></span></div>'; }
		return $h . $ch . ( function_exists( 'mxst_kachel' ) ? mxst_kachel( $uid, 'spalte' ) : '' ) . '</div></div>' . $panel . apply_filters( 'mxtg_g_nach', '', $uid ) . '</div>';
	}
	$h = '<div class="mxk-card mxa-ber-sec mxtg-ring-card"><h3>Heute</h3><div class="mxtg-ring">' . mxtg_ring_svg( $pct, $ok . '/' . $n ) . '<div><ul>';
	foreach ( $s as $x ) { $h .= '<li class="' . ( $x[1] ? 'ok' : '' ) . '"><i>' . ( $x[1] ? '✅' : '⚪' ) . '</i><a href="' . esc_url( $x[2] ) . '">' . esc_html( $x[0] ) . '</a></li>'; }
	$h .= '</ul>';
	$h .= '<p class="mxtg-serie">' . ( $serie >= 2 ? '🔥 ' . (int) $serie . ' Tage in Folge' : ( $serie === 1 ? '🔥 Erster Tag, schön dass du da bist' : 'Starte heute deine Serie' ) ) . '</p>';
	if ( $ok >= $n && $n ) { $h .= '<p class="mxk-small">Dein Tagesritual ist geschafft. Bis morgen!</p>'; }
	$h .= '</div></div>' . $extra . '</div>';
	return $h;
}
function mxtg_auswertung_html( $uid ) {
	$d = mxtg_daten( $uid ); $heute = mxtg_heute(); $t0 = strtotime( $heute . ' 12:00:00 UTC' ); $st = mxtg_stimmungen(); $slots = mxtg_slots();
	$tage = array(); for ( $i = 6; $i >= 0; $i-- ) { $tage[] = gmdate( 'Y-m-d', $t0 - $i * DAY_IN_SECONDS ); }
	$aktiv = 0; $sum = array(); $anz = array(); $punkte = ''; $akt = mxtg_aktive_tage( $uid, $tage[0] );
	foreach ( $tage as $t ) {
		$e = $d[ $t ] ?? array(); $a = ! empty( $akt[ $t ] ); if ( $a ) { $aktiv++; }
		foreach ( (array) ( $e['c'] ?? array() ) as $sl => $c ) { $sum[ $sl ] = ( $sum[ $sl ] ?? 0 ) + (int) $c['s']; $anz[ $sl ] = ( $anz[ $sl ] ?? 0 ) + 1; }
		$punkte .= '<span class="' . ( $t === $heute ? 'heute' : '' ) . '"><i>' . ( $a ? '✅' : '⚪' ) . '</i>' . esc_html( wp_date( 'D', strtotime( $t . ' 12:00:00 UTC' ) ) ) . '</span>';
	}
	$h = '<div class="mxk-card mxa-ber-sec"><h3>Letzte 7 Tage</h3><div class="mxtg-tage">' . $punkte . '</div>';
	$serie = mxtg_serie( $uid );
	$h .= '<ul class="mxtg-verl"><li><b>Aktiv</b>An ' . (int) $aktiv . ' von 7 Tagen etwas gemacht' . ( $serie >= 2 ? ' · 🔥 ' . (int) $serie . ' Tage in Folge' : '' ) . '</li>';
	if ( $anz ) {
		$z = array(); foreach ( $slots as $k => $x ) { if ( ! empty( $anz[ $k ] ) ) { $avg = (int) round( $sum[ $k ] / $anz[ $k ] ); $z[] = $x[1] . ' ' . $st[ max( 1, min( 5, $avg ) ) ][0]; } }
		$h .= '<li><b>Wie es dir ging (Durchschnitt)</b>' . implode( ' &nbsp;·&nbsp; ', $z ) . '</li>';
	}
	if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_summen' ) ) {
		$von = $tage[0]; $z = array();
		foreach ( array( 'reality' => array( '👁', 'Reality Checks', '' ), 'bewusst' => array( '🌟', 'Bewusst geworden', '' ), 'dankbarkeit' => array( '🙏', 'Dankbar', '' ), 'meditation' => array( '🧘', 'Meditation', ' Min.' ), 'atem' => array( '🌬', 'Atmen', ' Min.' ) ) as $sl => $x ) {
			if ( ! mxz_c( $sl ) ) { continue; } $m = mxz_summen( $uid, $sl, 'a', $von ); $n = array_sum( $m ); $tg = count( array_filter( $m ) );
			$z[] = $x[0] . ' ' . $x[1] . ': <strong>' . (int) $n . $x[2] . '</strong> an ' . (int) $tg . ( 1 === $tg ? ' Tag' : ' Tagen' );
		}
		if ( $z ) { $h .= '<li><b>Geübt</b>' . implode( '<br>', $z ) . '</li>'; }
	}
	return $h . '</ul></div>';
}


// Die Seite Tagesritual gibt es nicht mehr: alter Link fuehrt zu Mein Fortschritt
add_action( 'template_redirect', function () { if ( isset( $_GET['ansicht'] ) && 'tag' === sanitize_key( wp_unslash( $_GET['ansicht'] ) ) && function_exists( 'mxco_url' ) ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'bereich' ) ) ); exit; } }, 1 );
// Ring oben auf der BaseCamp-Startseite
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' !== $a ) { return $h; }
	return $h . ( function_exists( 'mxz_strip_html' ) ? mxz_strip_html( $uid, false ) : '' ) . mxtg_css() . mxtg_ring_html( $uid, true ); // Zähler-Reihe über den Kacheln
}, 12, 2 );

// ---------------------------------------------------------------------------
// Level und Abzeichen (werden aus den vorhandenen Daten berechnet)
// ---------------------------------------------------------------------------
function mxtg_zsumme( $uid, $slug ) {
	if ( ! function_exists( 'mxz_t' ) ) { return 0; }
	global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(wert),0) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND art='a'", $uid, $slug ) );
}
function mxtg_serie_max( $d ) {
	$tage = array(); foreach ( $d as $t => $e ) { if ( mxtg_tag_aktiv( $e ) ) { $tage[] = $t; } } sort( $tage ); $max = 0; $lauf = 0; $vor = null;
	foreach ( $tage as $t ) { $z = strtotime( $t . ' 12:00:00 UTC' ); $lauf = ( null !== $vor && $z - $vor === DAY_IN_SECONDS ) ? $lauf + 1 : 1; $vor = $z; if ( $lauf > $max ) { $max = $lauf; } }
	return $max;
}
// ---------------------------------------------------------------------------
// Punkte (seit 1.504.0): es gibt für alles Punkte. Tägliche Routine bringt wenig, echter Fortschritt viel.
// Was man beliebig oft tun kann, zählt höchstens einige Male pro Tag (Beiträge, Kommentare) oder insgesamt (Traumzeichen).
// ---------------------------------------------------------------------------
// Die Regeln: Schlüssel => array( Bereich, Bezeichnung, Punkte je Stück )
function mxtg_punkte_regeln() {
	return array(
		'aktiv' => array( 'Dabei sein', 'Aktive Tage', 10 ), 'checkins' => array( 'Dabei sein', 'Check-ins', 3 ), 'karten' => array( 'Dabei sein', 'Tageskarten', 3 ),
		'tb' => array( 'Logbuch', 'Tage mit Tagebuch-Eintrag', 2 ), 'essen' => array( 'Logbuch', 'Tage mit Mahlzeiten', 2 ), 'wg' => array( 'Logbuch', 'Tage mit „Wie geht es mir?“', 1 ), 'sport' => array( 'Logbuch', 'Tage mit Sport', 1 ),
		'zyklus' => array( 'Logbuch', 'Tage mit Zyklus-Eintrag', 1 ), 'suppl' => array( 'Logbuch', 'Tage mit Supplementen', 1 ), 'frage' => array( 'Logbuch', 'Frage des Tages beantwortet', 1 ), 'licht' => array( 'Logbuch', 'Lichtblicke', 1 ),
		'trigger' => array( 'Selbsterkenntnis', 'Trigger', 3 ), 'glaub' => array( 'Selbsterkenntnis', 'Glaubenssätze', 3 ), 'pfeld' => array( 'Selbsterkenntnis', 'Felder im Aspekt-Profil', 2 ),
		'wsn' => array( 'Selbsterkenntnis', 'Widerstände festgehalten', 3 ), 'wsl' => array( 'Selbsterkenntnis', 'Widerstände aufgelöst', 5 ), /* seit 1.522.0 */
		'pstufe' => array( 'Selbsterkenntnis', 'Stufen im Rad der Aspekte', 10 ), 'ue' => array( 'Selbsterkenntnis', 'Übung der Woche (Tage)', 1 ),
		'traeume' => array( 'Nachtlabor', 'Träume', 2 ), 'klar' => array( 'Nachtlabor', 'Klarträume (zusätzlich)', 10 ), 'astral' => array( 'Nachtlabor', 'Astralreisen (zusätzlich)', 15 ), 'prae' => array( 'Nachtlabor', 'Präluzide Träume (zusätzlich)', 3 ),
		'hypno' => array( 'Nachtlabor', 'Hypnagoge Erlebnisse', 2 ), 'nstufe' => array( 'Nachtlabor', 'Erreichte Stufen', 10 ), 'int' => array( 'Nachtlabor', 'Tage mit Intention', 1 ), 'nueb' => array( 'Nachtlabor', 'Tage mit abgehakter Übung', 1 ),
		'hyp' => array( 'Nachtlabor', 'Tage mit Hypnose', 1 ), 'tz' => array( 'Nachtlabor', 'Traumzeichen (höchstens 20)', 1 ),
		'bolt' => array( 'Relax & Atmen', 'Tage mit BOLT-Messung', 1 ), 'stufen' => array( 'Relax & Atmen', 'Stufen-Training gut geschafft', 3 ), 'ruhepol' => array( 'Relax & Atmen', 'Ruhepol-Übungen', 1 ),
		'w52' => array( 'Lernen', '52 Wochen: Tage mit Eintrag', 3 ), 'w52w' => array( 'Lernen', '52 Wochen: Woche abgeschlossen', 10 ), 'lekt' => array( 'Lernen', 'Academy: Lektion gelesen', 5 ), 'bereich' => array( 'Lernen', 'Academy: Bereich abgeschlossen', 25 ),
		'likes' => array( 'Gemeinschaft', 'Likes für deine Beiträge', 2 ), 'posts' => array( 'Gemeinschaft', 'Beiträge in Talk (höchstens 2 pro Tag)', 3 ), 'komm' => array( 'Gemeinschaft', 'Kommentare (höchstens 3 pro Tag)', 1 ),
		'chd' => array( 'Gemeinschaft', 'Wochenchallenge: mitgezählt', 3 ), 'chz' => array( 'Gemeinschaft', 'Wochenchallenge: Ziel erreicht', 5 ),
		'pool' => array( 'Zähler', 'Zähler, Aspektwechsel und Reality Switch (5 Einträge = 1)', 0.2 ),
	);
}
// Was die Person bisher getan hat: Schlüssel => Anzahl (roh, aus den aktuellen Daten)
function mxtg_punkte_zahlen( $uid, $w ) {
	global $wpdb; $z = array_fill_keys( array_keys( mxtg_punkte_regeln() ), 0 );
	foreach ( array( 'checkins', 'karten', 'essen', 'licht', 'trigger', 'glaub', 'wsn', 'wsl', 'traeume', 'ruhepol', 'likes' ) as $k ) { $z[ $k ] = (int) ( $w[ $k ] ?? 0 ); }
	$z['aktiv'] = max( (int) ( $w['tage'] ?? 0 ), function_exists( 'mxtg_aktive_tage' ) ? count( (array) mxtg_aktive_tage( $uid ) ) : 0 );
	$z['nueb'] = (int) ( $w['nacht'] ?? 0 );
	// Logbuch: je Tag
	$le = function_exists( 'mxtb_eintraege_laden' ) ? mxtb_eintraege_laden( $uid ) : get_user_meta( $uid, 'mxtb_e', true );
	foreach ( is_array( $le ) ? $le : array() as $e ) {
		if ( ! is_array( $e ) ) { continue; } $f = (array) ( $e['f'] ?? array() ); $tx0 = is_string( $e['tx'] ?? null ) ? trim( $e['tx'] ) : ''; $fr = '' !== $tx0 && 0 === strpos( $tx0, '❓ ' ); $tb = '' !== $tx0 && ! $fr;
		foreach ( (array) ( $e['txl'] ?? array() ) as $en ) { $t = is_array( $en ) ? trim( (string) ( $en['tx'] ?? '' ) ) : ''; if ( '' === $t ) { continue; } if ( 0 === strpos( $t, '❓ ' ) ) { $fr = true; } else { $tb = true; } }
		if ( $tb ) { $z['tb']++; } if ( $fr ) { $z['frage']++; }
		$wg = ! empty( $e['st'] ) || ! empty( $e['en'] ); $zy = false; $su = false;
		foreach ( $f as $k => $v ) { if ( empty( $v ) ) { continue; } $k = (string) $k; if ( 0 === strpos( $k, 'zy_' ) ) { $zy = true; } elseif ( 0 === strpos( $k, 'mi_' ) ) { $su = true; } elseif ( 0 === strpos( $k, 'ko_' ) || 0 === strpos( $k, 'be_' ) || 0 === strpos( $k, 'gf_' ) ) { $wg = true; } }
		if ( $wg ) { $z['wg']++; } if ( $zy ) { $z['zyklus']++; } if ( $su ) { $z['suppl']++; } if ( ! empty( $f['sp_m'] ) || ! empty( $f['sp_art'] ) ) { $z['sport']++; }
	}
	// Selbsterkenntnis: Profil-Felder, Stufen im Rad, Übung der Woche (diese Woche; frühere Wochen stehen im Konto)
	$pf = get_user_meta( $uid, 'mxbn_p', true ); $fe = function_exists( 'mxbn_felder' ) ? array_keys( (array) mxbn_felder() ) : array( 'angst', 'will', 'pol', 'poldient', 'stimme', 'kostet', 'braucht' );
	foreach ( is_array( $pf ) ? $pf : array() as $x ) { if ( ! is_array( $x ) ) { continue; } foreach ( $fe as $k ) { if ( '' !== trim( (string) ( $x[ $k ] ?? '' ) ) ) { $z['pfeld']++; } } $z['pstufe'] += max( 0, min( 4, (int) ( $x['stufe'] ?? 0 ) ) ); }
	// Nachtlabor: besondere Erlebnisse, Stufen, Intention, Hypnose, Traumzeichen
	if ( function_exists( 'mxtr_t' ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT art, wann, COUNT(*) c FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d GROUP BY art, wann', $uid ) ) as $r ) {
			$a = (string) ( $r->art ?? '' ); $n = (int) ( $r->c ?? 0 );
			if ( 'klar' === $a ) { $z['klar'] += $n; } elseif ( 'astral' === $a ) { $z['astral'] += $n; } elseif ( 'praeluzid' === $a ) { $z['prae'] += $n; }
			elseif ( in_array( $a, array( 'hypno', 'hypno_s', 'hypno_h' ), true ) || ( 'nichts' !== $a && 'astral_v' !== $a && 0 === strpos( (string) ( $r->wann ?? '' ), 'hyp' ) ) ) { $z['hypno'] += $n; }
		}
		$z['int'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT tag) FROM ' . mxtr_t( 'vorsatz' ) . " WHERE user_id=%d AND text<>''", $uid ) );
	}
	if ( function_exists( 'mxnn_weg' ) ) { try { $wg = (array) mxnn_weg( $uid ); foreach ( (array) ( $wg['wege'] ?? array() ) as $x ) { foreach ( (array) ( $x['s'] ?? array() ) as $s ) { if ( ! empty( $s['ok'] ) ) { $z['nstufe']++; } } } } catch ( \Throwable $e ) { $z['nstufe'] = 0; } }
	$em = get_user_meta( $uid, 'mxnl_ent', true ); foreach ( is_array( $em ) ? $em : array() as $n ) { if ( (int) $n > 0 ) { $z['hyp']++; } }
	$z['tz'] = min( 20, function_exists( 'mxtr_zeichen_liste' ) ? count( (array) mxtr_zeichen_liste( $uid ) ) : 0 );
	// Relax & Atmen
	$bt = array(); foreach ( function_exists( 'mxat_bolt' ) ? (array) mxat_bolt( $uid ) : array() as $x ) { if ( is_array( $x ) && isset( $x['ts'] ) ) { $bt[ wp_date( 'Y-m-d', (int) $x['ts'] ) ] = 1; } } $z['bolt'] = count( $bt );
	if ( function_exists( 'mxat_stufen_daten' ) ) { $sd = (array) mxat_stufen_daten( $uid ); $z['stufen'] = (int) array_sum( array_map( 'intval', (array) ( $sd['n'] ?? array() ) ) ); }
	// Lernen
	if ( function_exists( 'mxco_t' ) ) { $z['w52'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT tag) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) ); }
	if ( function_exists( 'mxco_stand' ) ) { $z['w52w'] = max( 0, count( (array) mxco_stand( $uid ) ) - 1 ); }
	if ( function_exists( 'mxacd_bereiche' ) && function_exists( 'mxacd_erledigt' ) && function_exists( 'mxacd_zaehle' ) ) { $er = (array) mxacd_erledigt( $uid ); foreach ( (array) mxacd_bereiche() as $b ) { list( $a, $g ) = mxacd_zaehle( $b, $er ); $z['lekt'] += (int) $a; if ( $g && $a >= $g ) { $z['bereich']++; } } }
	// Gemeinschaft: Beiträge und Kommentare mit Obergrenze pro Tag
	$jetag = function ( $tab, $max, $del ) use ( $wpdb, $uid ) { $n = 0; foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT DATE(datum) d, COUNT(*) c FROM ' . $tab . ' WHERE user_id=%d' . ( $del ? ' AND geloescht IS NULL' : '' ) . ' GROUP BY d', $uid ) ) as $r ) { $n += min( $max, (int) ( $r->c ?? 0 ) ); } return $n; };
	if ( function_exists( 'mxax_t' ) && get_option( 'mxax_db' ) ) { $z['posts'] = $jetag( mxax_t( 'post' ), 2, true ); $z['komm'] = $jetag( mxax_t( 'antw' ), 3, true ); }
	if ( function_exists( 'mxco_t' ) ) { $z['komm'] += $jetag( mxco_t( 'antwort' ), 3, false ); }
	// Zähler: alle zusammen, 5 Einträge = 1 Punkt
	$pool = (int) ( $w['reality'] ?? 0 ) + (int) ( $w['bewusst'] ?? 0 ) + (int) ( $w['atem'] ?? 0 ) + (int) ( $w['meditation'] ?? 0 ) + (int) ( $w['dankbarkeit'] ?? 0 ) + (int) ( $w['asp'] ?? 0 ) + (int) ( $w['bb'] ?? 0 ) + (int) ( $w['rb'] ?? 0 ) + (int) ( $w['rs'] ?? 0 );
	foreach ( array( 'austritte', 'einschlafen', 'eigen' ) as $s ) { $pool += mxtg_zsumme( $uid, $s ); }
	foreach ( array( 'mxmr_iw', 'mxen_satz_v' ) as $mk ) { $m = get_user_meta( $uid, $mk, true ); foreach ( is_array( $m ) ? $m : array() as $n ) { $pool += max( 0, (int) $n ); } }
	$z['pool'] = $pool;
	return $z;
}
// Punkte-Konto (user_meta mxtg_pz): der höchste je erreichte Stand jeder Zahl, dazu Übung der Woche und Wochenchallenge je Woche.
// So sinken Punkte nie, auch wenn alte Tage aus dem Speicher fallen (z. B. Hypnose nach 90 Tagen).
function mxtg_punkte( $uid, $w ) {
	$rg = mxtg_punkte_regeln(); $z = mxtg_punkte_zahlen( $uid, $w ); $k = get_user_meta( $uid, 'mxtg_pz', true ); $k = is_array( $k ) ? $k : array(); $alt = $k;
	$k['max'] = isset( $k['max'] ) && is_array( $k['max'] ) ? $k['max'] : array(); $k['ue'] = isset( $k['ue'] ) && is_array( $k['ue'] ) ? $k['ue'] : array(); $k['ch'] = isset( $k['ch'] ) && is_array( $k['ch'] ) ? $k['ch'] : array();
	// Übung der Woche: abgehakte Tage dieser Woche merken
	$um = get_user_meta( $uid, 'mxbn_ue', true ); if ( is_array( $um ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $um['w'] ?? '' ) ) ) { $n = min( 7, count( (array) ( $um['t'] ?? array() ) ) ); if ( $n > (int) ( $k['ue'][ $um['w'] ] ?? 0 ) ) { $k['ue'][ $um['w'] ] = $n; } }
	$z['ue'] = (int) array_sum( array_map( 'intval', $k['ue'] ) );
	// Wochenchallenge: die laufende Woche und beim ersten Mal die letzten 26 Wochen, danach nur noch, was fehlt (höchstens 8 zurück)
	if ( function_exists( 'mxtg_ch_aktuell' ) && function_exists( 'mxtg_ch_stand' ) ) {
		$zur = empty( $k['chv'] ) ? 26 : 8; $k['chv'] = 1;
		for ( $v = 0; $v >= -$zur; $v-- ) {
			$c = mxtg_ch_aktuell( $v ); if ( ! $c ) { break; } $st = (string) $c['start']; if ( $v < 0 && isset( $k['ch'][ $st ] ) && ! empty( $k['ch'][ $st ][2] ) ) { continue; }
			$s = mxtg_ch_stand( $c, $uid ); if ( ! $s ) { continue; } $d = (int) $s['mein'] > 0 ? 1 : 0; $e = $d && (int) $s['pct'] >= 100 ? 1 : 0; $vor = (array) ( $k['ch'][ $st ] ?? array( 0, 0, 0 ) );
			$k['ch'][ $st ] = array( max( $d, (int) ( $vor[0] ?? 0 ) ), max( $e, (int) ( $vor[1] ?? 0 ) ), $v < 0 ? 1 : 0 ); // 3. Wert: Woche ist vorbei und fertig gezählt
		}
		foreach ( $k['ch'] as $x ) { $z['chd'] += (int) ( $x[0] ?? 0 ); $z['chz'] += (int) ( $x[1] ?? 0 ); }
	}
	// Höchststände
	foreach ( $z as $key => $n ) { $n = max( (int) $n, (int) ( $k['max'][ $key ] ?? 0 ) ); $z[ $key ] = $n; $k['max'][ $key ] = $n; }
	if ( $k !== $alt ) { update_user_meta( $uid, 'mxtg_pz', $k ); }
	$zeilen = array(); $summe = 0;
	foreach ( $rg as $key => $r ) { $p = (int) floor( $z[ $key ] * $r[2] + 0.0001 ); $summe += $p; $zeilen[ $key ] = array( 'b' => $r[0], 't' => $r[1], 'n' => (int) $z[ $key ], 'je' => $r[2], 'p' => $p ); }
	return array( 'punkte' => $summe, 'zeilen' => $zeilen );
}
function mxtg_werte( $uid ) {
	$d = mxtg_daten( $uid ); $w = array( 'tage' => 0, 'karten' => 0, 'checkins' => 0 );
	foreach ( $d as $e ) { if ( mxtg_tag_aktiv( $e ) ) { $w['tage']++; } if ( ! empty( $e['k'] ) ) { $w['karten']++; } if ( ! empty( $e['c'] ) && is_array( $e['c'] ) ) { $w['checkins'] += count( $e['c'] ); } }
	$w['serie_max'] = max( mxtg_serie_max( $d ), mxtg_serie( $uid ) );
	foreach ( array( 'reality', 'bewusst', 'atem', 'meditation', 'dankbarkeit' ) as $s ) { $w[ $s ] = mxtg_zsumme( $uid, $s ); }
	// Beobachter: Aspektwechsel, Brüche, Sprünge (Zähler), Trigger und Glaubenssätze
	$w['asp'] = 0; $w['bb'] = 0; $w['rb'] = 0; $w['rs'] = 0; $w['trigger'] = 0; $w['glaub'] = 0; $w['gef'] = 0; $w['gef_kl'] = 0; $w['nacht'] = 0;
	if ( function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_zaehlen' ) ) { $bz = mxbo_zaehlen( mxbo_alle( $uid ) ); $w['asp'] = (int) $bz['a']; $w['rs'] = (int) $bz['s']; }
	$lb = get_user_meta( $uid, 'mxtb_e', true ); if ( is_array( $lb ) ) { foreach ( $lb as $e ) { if ( is_array( $e ) && ! empty( $e['trig'] ) && is_array( $e['trig'] ) ) { $w['trigger'] += count( $e['trig'] ); } } }
	$gs = get_user_meta( $uid, 'mxbo_gs', true ); $w['glaub'] = is_array( $gs ) ? count( $gs ) : 0;
	$w['wsn'] = 0; $w['wsl'] = 0; $wsm = get_user_meta( $uid, 'mxbn_ws', true ); // Widerstände: festgehalten und aufgelöst (Selbsterkenntnis, seit 1.522.0)
	if ( is_array( $wsm ) ) { foreach ( $wsm as $e ) { if ( is_array( $e ) && ! empty( $e['aw'] ) ) { $w['wsn']++; if ( 'geloest' === ( $e['st'] ?? '' ) ) { $w['wsl']++; } } } }
	$gn = get_user_meta( $uid, 'mxg_nutz', true ); if ( is_array( $gn ) ) { foreach ( $gn as $k => $zs ) { $n = is_array( $zs ) ? count( $zs ) : 0; $w['gef'] += $n; if ( 'klartraum' === $k ) { $w['gef_kl'] = $n; } } }
	$nt = get_user_meta( $uid, 'mxnl_tag', true ); if ( is_array( $nt ) ) { foreach ( $nt as $l ) { if ( ! empty( $l ) ) { $w['nacht']++; } } }
	$w['likes'] = function_exists( 'mxlk_erhalten' ) ? mxlk_erhalten( $uid ) : 0;
	// Träume, Ernährung, Lichtblicke und Ruhepol zählen mit (seit 1.468.0)
	global $wpdb; $w['traeume'] = 0; $w['essen'] = 0; $w['licht'] = 0; $w['ruhepol'] = 0; $w['ruhepol_da'] = false; $w['perfekt'] = count( mxtg_perfekt( $uid ) );
	if ( function_exists( 'mxtr_t' ) ) { $w['traeume'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . " WHERE user_id=%d AND art<>'nichts'", $uid ) ); }
	$le = function_exists( 'mxtb_eintraege_laden' ) ? mxtb_eintraege_laden( $uid ) : $lb;
	if ( is_array( $le ) ) { foreach ( $le as $e ) { if ( is_array( $e ) && ! empty( $e['f']['ern_m'] ) ) { $w['essen']++; } } }
	if ( function_exists( 'mxln_lichtblicke' ) ) { $w['licht'] = count( mxln_lichtblicke( $uid, is_array( $le ) ? $le : array() ) ); }
	$rp = get_user_meta( $uid, 'mxst', true );
	if ( is_array( $rp ) && $rp ) { $w['ruhepol_da'] = true; foreach ( (array) ( $rp['done'] ?? array() ) as $l ) { $w['ruhepol'] += count( (array) $l ); } foreach ( (array) ( $rp['pm'] ?? array() ) as $n ) { $w['ruhepol'] += max( 0, (int) $n ); } }
	if ( function_exists( 'mxst_voll' ) && mxst_voll() ) { $w['ruhepol_da'] = true; }
	// Punkte nach den Regeln in mxtg_punkte_regeln() (seit 1.504.0); zwei Minuten zwischengespeichert, weil viele Bereiche gezählt werden
	$ck = 'mxtg_pk_' . (int) $uid; $pk = get_transient( $ck ); if ( ! is_array( $pk ) || ! isset( $pk['punkte'], $pk['zeilen'] ) ) { $pk = mxtg_punkte( $uid, $w ); set_transient( $ck, $pk, 2 * MINUTE_IN_SECONDS ); }
	$w['punkte'] = (int) $pk['punkte']; $w['pz'] = $pk['zeilen'];
	return $w;
}
// Level-Grenzen seit 1.504.0 (vorher 0, 30, 90, 180, 320, 520, 800, 1200, 1800): wer normal aktiv ist, braucht für Level 5 etwa 5 Monate, für Level 7 etwa anderthalb Jahre
function mxtg_level_liste() { return array( array( 0, 'Neugieriger' ), array( 100, 'Beobachter' ), array( 400, 'Suchender' ), array( 1200, 'Wanderer' ), array( 3000, 'Reisender' ), array( 6000, 'Wissender' ), array( 12000, 'Klarträumer' ), array( 25000, 'Eingeweihter' ), array( 50000, 'Meister der Aufmerksamkeit' ) ); }
function mxtg_level( $p ) {
	$l = mxtg_level_liste(); $i = 0; foreach ( $l as $n => $x ) { if ( $p >= $x[0] ) { $i = $n; } }
	$nxt = $l[ $i + 1 ] ?? null; $von = $l[ $i ][0];
	return array( 'nr' => $i + 1, 'name' => $l[ $i ][1], 'next' => $nxt ? $nxt[1] : '', 'pct' => $nxt ? (int) round( 100 * ( $p - $von ) / max( 1, $nxt[0] - $von ) ) : 100, 'fehlt' => $nxt ? $nxt[0] - $p : 0 );
}
// Jede Zeile: Symbol, Name, Beschreibung, erreicht, Stand, Ziel (Stand und Ziel für den Balken „37 von 50“ in Mein Fortschritt)
function mxtg_abzeichen( $w ) {
	$l = array(
		array( '🔮', 'Erste Karte', 'Deine erste Tageskarte aufdecken', $w['karten'] >= 1, (int) ( $w['karten'] ?? 0 ), 1 ),
		array( '🃏', '30 Karten', '30 Tageskarten aufdecken', $w['karten'] >= 30, (int) ( $w['karten'] ?? 0 ), 30 ),
		array( '🌠', '100 Karten', '100 Tageskarten aufdecken', $w['karten'] >= 100, (int) ( $w['karten'] ?? 0 ), 100 ),
		array( '💬', 'Erster Check-in', 'Zum ersten Mal einchecken', $w['checkins'] >= 1, (int) ( $w['checkins'] ?? 0 ), 1 ),
		array( '📝', '30 Check-ins', '30 Mal einchecken', $w['checkins'] >= 30, (int) ( $w['checkins'] ?? 0 ), 30 ),
		array( '🔥', '3 Tage in Folge', 'Drei Tage hintereinander dabei sein', $w['serie_max'] >= 3, (int) ( $w['serie_max'] ?? 0 ), 3 ),
		array( '🔥', '7 Tage in Folge', 'Eine ganze Woche dabei sein', $w['serie_max'] >= 7, (int) ( $w['serie_max'] ?? 0 ), 7 ),
		array( '🌟', '30 Tage in Folge', 'Einen ganzen Monat dabei sein', $w['serie_max'] >= 30, (int) ( $w['serie_max'] ?? 0 ), 30 ),
		array( '👑', '100 Tage in Folge', '100 Tage hintereinander dabei sein', $w['serie_max'] >= 100, (int) ( $w['serie_max'] ?? 0 ), 100 ),
		array( '👁', '100 Reality Checks', '100 Reality Checks im Zähler', $w['reality'] >= 100, (int) ( $w['reality'] ?? 0 ), 100 ),
		array( '👁', '1000 Reality Checks', '1000 Reality Checks im Zähler', $w['reality'] >= 1000, (int) ( $w['reality'] ?? 0 ), 1000 ),
		array( '✨', '100 bewusste Momente', '100 Mal bewusst geworden', $w['bewusst'] >= 100, (int) ( $w['bewusst'] ?? 0 ), 100 ),
		array( '🌬', '1 Stunde Atmen', '60 Minuten Atemübungen insgesamt', $w['atem'] >= 60, (int) ( $w['atem'] ?? 0 ), 60 ),
		array( '🌬', '10 Stunden Atmen', '600 Minuten Atemübungen insgesamt', $w['atem'] >= 600, (int) ( $w['atem'] ?? 0 ), 600 ),
		array( '🧘', '1 Stunde Meditation', '60 Minuten Meditation insgesamt', $w['meditation'] >= 60, (int) ( $w['meditation'] ?? 0 ), 60 ),
		array( '🧘', '10 Stunden Meditation', '600 Minuten Meditation insgesamt', $w['meditation'] >= 600, (int) ( $w['meditation'] ?? 0 ), 600 ),
		array( '🙏', '30 Mal dankbar', '30 Momente der Dankbarkeit', ( $w['dankbarkeit'] ?? 0 ) >= 30, (int) ( $w['dankbarkeit'] ?? 0 ), 30 ),
		array( '⭐', '50 Tage dabei', 'An 50 verschiedenen Tagen aktiv gewesen', $w['tage'] >= 50, (int) ( $w['tage'] ?? 0 ), 50 ),
		array( '🏆', '200 Tage dabei', 'An 200 verschiedenen Tagen aktiv gewesen', $w['tage'] >= 200, (int) ( $w['tage'] ?? 0 ), 200 ),
		array( '🎭', '10 Aspektwechsel', '10 Aspektwechsel bemerkt', $w['asp'] >= 10, (int) ( $w['asp'] ?? 0 ), 10 ),
		array( '🎭', '100 Aspektwechsel', '100 Aspektwechsel bemerkt', $w['asp'] >= 100, (int) ( $w['asp'] ?? 0 ), 100 ),
		array( '🎭', '500 Aspektwechsel', '500 Aspektwechsel bemerkt', $w['asp'] >= 500, (int) ( $w['asp'] ?? 0 ), 500 ),
		array( '🔀', '10 Reality Switches', '10 Reality Switches eingetragen (auch frühere Bewusstseins- und Realitätsbrüche zählen)', $w['rs'] >= 10, (int) ( $w['rs'] ?? 0 ), 10 ),
		array( '🔀', '30 Reality Switches', '30 Reality Switches eingetragen', $w['rs'] >= 30, (int) ( $w['rs'] ?? 0 ), 30 ),
		array( '🔀', '50 Reality Switches', '50 Reality Switches eingetragen', $w['rs'] >= 50, (int) ( $w['rs'] ?? 0 ), 50 ),
		array( '🔀', '100 Reality Switches', '100 Reality Switches eingetragen', $w['rs'] >= 100, (int) ( $w['rs'] ?? 0 ), 100 ),
		array( '⚡', '10 Trigger erkannt', '10 Trigger im Beobachter eingetragen', $w['trigger'] >= 10, (int) ( $w['trigger'] ?? 0 ), 10 ),
		array( '⚡', '50 Trigger erkannt', '50 Trigger im Beobachter eingetragen', $w['trigger'] >= 50, (int) ( $w['trigger'] ?? 0 ), 50 ),
		array( '💭', '10 Glaubenssätze', '10 Glaubenssätze gesammelt', $w['glaub'] >= 10, (int) ( $w['glaub'] ?? 0 ), 10 ),
		array( '💭', '30 Glaubenssätze', '30 Glaubenssätze gesammelt', $w['glaub'] >= 30, (int) ( $w['glaub'] ?? 0 ), 30 ),
		array( '🛡️', '10 Widerstände erkannt', '10 Widerstände in der Selbsterkenntnis festgehalten', (int) ( $w['wsn'] ?? 0 ) >= 10, (int) ( $w['wsn'] ?? 0 ), 10 ),
		array( '🛡️', '50 Widerstände erkannt', '50 Widerstände in der Selbsterkenntnis festgehalten', (int) ( $w['wsn'] ?? 0 ) >= 50, (int) ( $w['wsn'] ?? 0 ), 50 ),
		array( '🕊️', '10 Widerstände aufgelöst', '10 Widerstände Schritt für Schritt aufgelöst', (int) ( $w['wsl'] ?? 0 ) >= 10, (int) ( $w['wsl'] ?? 0 ), 10 ),
		array( '🕊️', '30 Widerstände aufgelöst', '30 Widerstände Schritt für Schritt aufgelöst', (int) ( $w['wsl'] ?? 0 ) >= 30, (int) ( $w['wsl'] ?? 0 ), 30 ),
		array( '🎧', 'Erste geführte Meditation', 'Eine geführte Meditation gehört', $w['gef'] >= 1, (int) ( $w['gef'] ?? 0 ), 1 ),
		array( '🎧', '30 geführte Meditationen', '30 Mal eine geführte Meditation gehört', $w['gef'] >= 30, (int) ( $w['gef'] ?? 0 ), 30 ),
		array( '🌌', 'Klartraum-Meditation 10 Mal', 'Die Einschlafmeditation für Klarträume 10 Mal gehört', $w['gef_kl'] >= 10, (int) ( $w['gef_kl'] ?? 0 ), 10 ),
		array( '🌙', '30 Tage Nachtlabor', 'An 30 Tagen im Nachtlabor aktiv gewesen', $w['nacht'] >= 30, (int) ( $w['nacht'] ?? 0 ), 30 ),
		array( '🌙', '90 Tage Nachtlabor', 'An 90 Tagen im Nachtlabor aktiv gewesen', $w['nacht'] >= 90, (int) ( $w['nacht'] ?? 0 ), 90 ),
		array( '❤', '10 Likes', '10 Likes für deine Beiträge bekommen', $w['likes'] >= 10, (int) ( $w['likes'] ?? 0 ), 10 ),
		array( '💖', '50 Likes', '50 Likes für deine Beiträge bekommen', $w['likes'] >= 50, (int) ( $w['likes'] ?? 0 ), 50 ),
		array( '💝', '200 Likes', '200 Likes für deine Beiträge bekommen', $w['likes'] >= 200, (int) ( $w['likes'] ?? 0 ), 200 ),
	);
	// Neu seit 1.468.0: Träume, Ernährung, Lichtblicke und (nur mit Ruhepol) Ruhepol-Übungen
	$l = array_merge( $l, array(
		array( '🌙', '10 Träume', '10 Träume oder Erlebnisse im Nachtlabor festgehalten', ( $w['traeume'] ?? 0 ) >= 10, (int) ( $w['traeume'] ?? 0 ), 10 ),
		array( '🌙', '50 Träume', '50 Träume oder Erlebnisse im Nachtlabor festgehalten', ( $w['traeume'] ?? 0 ) >= 50, (int) ( $w['traeume'] ?? 0 ), 50 ),
		array( '🌌', '200 Träume', '200 Träume oder Erlebnisse im Nachtlabor festgehalten', ( $w['traeume'] ?? 0 ) >= 200, (int) ( $w['traeume'] ?? 0 ), 200 ),
		array( '🥗', '7 Tage Ernährung', 'An 7 Tagen deine Mahlzeiten eingetragen', ( $w['essen'] ?? 0 ) >= 7, (int) ( $w['essen'] ?? 0 ), 7 ),
		array( '🥗', '30 Tage Ernährung', 'An 30 Tagen deine Mahlzeiten eingetragen', ( $w['essen'] ?? 0 ) >= 30, (int) ( $w['essen'] ?? 0 ), 30 ),
		array( '🥇', '100 Tage Ernährung', 'An 100 Tagen deine Mahlzeiten eingetragen', ( $w['essen'] ?? 0 ) >= 100, (int) ( $w['essen'] ?? 0 ), 100 ),
		array( '🌟', '10 Lichtblicke', '10 Lichtblicke gesammelt', ( $w['licht'] ?? 0 ) >= 10, (int) ( $w['licht'] ?? 0 ), 10 ),
		array( '🌟', '50 Lichtblicke', '50 Lichtblicke gesammelt', ( $w['licht'] ?? 0 ) >= 50, (int) ( $w['licht'] ?? 0 ), 50 ),
		array( '✨', '200 Lichtblicke', '200 Lichtblicke gesammelt', ( $w['licht'] ?? 0 ) >= 200, (int) ( $w['licht'] ?? 0 ), 200 ),
		array( '💎', 'Erster perfekter Tag', 'An einem Tag alles in „Mein Tag“ geschafft', ( $w['perfekt'] ?? 0 ) >= 1, (int) ( $w['perfekt'] ?? 0 ), 1 ),
		array( '💎', '7 perfekte Tage', 'An 7 Tagen alles in „Mein Tag“ geschafft', ( $w['perfekt'] ?? 0 ) >= 7, (int) ( $w['perfekt'] ?? 0 ), 7 ),
		array( '🏅', '30 perfekte Tage', 'An 30 Tagen alles in „Mein Tag“ geschafft', ( $w['perfekt'] ?? 0 ) >= 30, (int) ( $w['perfekt'] ?? 0 ), 30 ),
	) );
	if ( ! empty( $w['ruhepol_da'] ) ) {
		$l = array_merge( $l, array(
			array( '🌿', '10 Ruhepol-Übungen', '10 Übungen im Ruhepol gemacht', ( $w['ruhepol'] ?? 0 ) >= 10, (int) ( $w['ruhepol'] ?? 0 ), 10 ),
			array( '🌿', '50 Ruhepol-Übungen', '50 Übungen im Ruhepol gemacht', ( $w['ruhepol'] ?? 0 ) >= 50, (int) ( $w['ruhepol'] ?? 0 ), 50 ),
			array( '🕊', '200 Ruhepol-Übungen', '200 Übungen im Ruhepol gemacht', ( $w['ruhepol'] ?? 0 ) >= 200, (int) ( $w['ruhepol'] ?? 0 ), 200 ),
		) );
	}
	return $l;
}
function mxtg_level_css() {
	return '<style>.mxtg-lv{display:flex;gap:10px;align-items:baseline;flex-wrap:wrap}.mxtg-lv b{font-size:20px}.mxtg-bar{height:12px;border-radius:8px;background:rgba(128,128,128,.25);overflow:hidden;margin:8px 0}.mxtg-bar i{display:block;height:100%;background:linear-gradient(90deg,#c9a13b,#e9cf86)}'
		. '.mxtg-ab{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;margin-top:12px}.mxtg-ab div{text-align:center;padding:12px 8px;border-radius:14px;border:1px solid rgba(128,128,128,.35);font-size:13px;line-height:1.3}.mxtg-ab div span{display:block;font-size:30px;margin-bottom:4px}.mxtg-ab div.aus{opacity:.45;filter:grayscale(1)}.mxtg-ab div.an{border-color:#c9a13b;background:rgba(201,161,59,.14)}.mxtg-ab small{display:block;opacity:.8;margin-top:3px}</style>';
}


// ---------------------------------------------------------------------------
// Gemeinsame Wochen-Challenge: alle Mitglieder zaehlen auf ein Ziel ein, jede Woche eine neue
// ---------------------------------------------------------------------------
function mxtg_ch_standard() {
	return "Gemeinsam wach | reality | 150 | Reality Checks\nGemeinsam bewusst | bewusst | 300 | bewusste Momente\nGemeinsam still | meditation | 600 | Minuten Meditation\nGemeinsam atmen | atem | 250 | Minuten Atmen\nGemeinsam dankbar | dankbarkeit | 300 | Momente der Dankbarkeit";
}
function mxtg_dank_sicher() {
	if ( get_option( 'mxtg_dank_16511' ) ) { return; }
	update_option( 'mxtg_dank_16511', 1, false );
	$txt = (string) get_option( 'mxtg_challenges', '' );
	if ( '' === trim( $txt ) || false !== strpos( $txt, 'dankbarkeit' ) ) { return; }
	update_option( 'mxtg_challenges', rtrim( $txt ) . "\nGemeinsam dankbar | dankbarkeit | 300 | Momente der Dankbarkeit", false );
}
add_action( 'init', 'mxtg_dank_sicher', 12 );
// 1.861.0: Einmalig alle Challenge-Quellen als fertige Challenges anlegen (Ziele für etwa 20 aktive Personen pro Woche) und den Wochenplan zufällig füllen
function mxtg_ch_vorlagen() {
	return array(
		'traum' => array( 'Gemeinsam Träume erinnern', 40, 'erinnerte Träume' ), 'klartraum' => array( 'Gemeinsam luzid', 5, 'Klarträume' ), 'astral' => array( 'Gemeinsam unterwegs', 3, 'Astralreisen' ),
		'talk' => array( 'Gemeinsam im Austausch', 40, 'Beiträge und Antworten' ), 'aspekt' => array( 'Gemeinsam Aspekte erkennen', 30, 'Aspektwechsel' ), 'rswitch' => array( 'Gemeinsam Glitches entdecken', 15, 'Reality Switches' ),
		'satz' => array( 'Gemeinsam getragen', 60, 'Tage mit tragendem Satz' ), 'intention' => array( 'Gemeinsam mit Intention', 50, 'gesetzte Intentionen' ), 'checkin' => array( 'Gemeinsam ehrlich zu uns', 70, 'Check-ins' ),
		'tageskarte' => array( 'Gemeinsam Karten ziehen', 60, 'aufgedeckte Tageskarten' ), 'startaspekt' => array( 'Gemeinsam gut starten', 40, 'Startaspekte' ), 'selbstarbeit' => array( 'Gemeinsam ehrlich hinschauen', 25, 'Tage mit Selbstarbeit' ),
		'lichtblick' => array( 'Gemeinsam Lichtblicke sammeln', 60, 'Lichtblicke' ), 'medial' => array( 'Gemeinsam medial', 20, 'Tage mit Medialitäts-Übung' ), 'flux' => array( 'Gemeinsam FLUX fragen', 8, 'Fragen an FLUX' ),
		'wochen52' => array( 'Gemeinsam durchs Jahr', 20, 'Einträge im 52-Wochen-Programm' ), 'logbuch' => array( 'Gemeinsam im Logbuch', 60, 'Logbuch-Einträge' ),
	);
}
function mxtg_ch_vorlagen_anlegen() {
	if ( get_option( 'mxtg_ch_vorlagen_1861' ) || ! function_exists( 'mxtg_ch_quelle' ) ) { return; }
	update_option( 'mxtg_ch_vorlagen_1861', 1, false );
	$vorh = array(); $zeilen = array(); $roh = trim( (string) get_option( 'mxtg_challenges', '' ) ); if ( '' === $roh ) { $roh = mxtg_ch_standard(); }
	foreach ( preg_split( '/\r?\n/', $roh ) as $zl ) { $pp = array_map( 'trim', explode( '|', $zl ) ); if ( count( $pp ) < 3 || '' === $pp[0] ) { continue; } $vorh[ sanitize_key( $pp[1] ) ] = 1; $zeilen[] = $zl; }
	foreach ( mxtg_ch_vorlagen() as $k => $v ) { if ( ! isset( $vorh[ $k ] ) && mxtg_ch_quelle( $k ) ) { $zeilen[] = $v[0] . ' | ' . $k . ' | ' . $v[1] . ' | ' . $v[2]; } }
	update_option( 'mxtg_challenges', implode( "\n", $zeilen ), false );
	// Wochenplan: so viele Wochen wie es Challenges gibt, zufällige Reihenfolge, keine zweimal hintereinander; danach läuft die Reihenfolge von vorne
	$l = mxtg_ch_liste(); if ( count( $l ) < 2 ) { return; }
	$aktuell = mxtg_ch_aktuell(); $letzte = $aktuell ? mxtg_ch_key( $aktuell ) : '';
	$heute = mxtg_woche_start( 0 ); $pl = array(); foreach ( (array) mxtg_ch_plan() as $w => $kk ) { if ( $w <= $heute ) { $pl[ $w ] = $kk; } }
	$vorrat = $l; shuffle( $vorrat ); if ( mxtg_ch_key( $vorrat[0] ) === $letzte ) { $vorrat[] = array_shift( $vorrat ); }
	foreach ( $vorrat as $i => $c ) { $pl[ mxtg_woche_start( $i + 1 ) ] = mxtg_ch_key( $c ); }
	update_option( 'mxtg_ch_plan', $pl, false );
}
add_action( 'init', 'mxtg_ch_vorlagen_anlegen', 14 );
// 1.861.1: Die laufende Woche behält ihre Challenge (Gemeinsam dankbar), auch wenn die Liste länger geworden ist
function mxtg_ch_woche_festhalten() {
	if ( get_option( 'mxtg_ch_fest_1861' ) || ! get_option( 'mxtg_ch_vorlagen_1861' ) ) { return; }
	update_option( 'mxtg_ch_fest_1861', 1, false );
	$dk = null; foreach ( mxtg_ch_liste() as $c ) { if ( 'dankbarkeit' === $c['z'] && 0 === stripos( $c['titel'], 'Gemeinsam dankbar' ) ) { $dk = $c; break; } }
	if ( ! $dk ) { foreach ( mxtg_ch_liste() as $c ) { if ( 'dankbarkeit' === $c['z'] ) { $dk = $c; break; } } }
	if ( ! $dk ) { return; }
	$pl = (array) mxtg_ch_plan(); $k = mxtg_ch_key( $dk ); $h = mxtg_woche_start( 0 ); $n = mxtg_woche_start( 1 );
	$pl[ $h ] = $k;
	if ( ( $pl[ $n ] ?? '' ) === $k ) { foreach ( mxtg_ch_liste() as $c ) { if ( mxtg_ch_key( $c ) !== $k ) { $pl[ $n ] = mxtg_ch_key( $c ); break; } } }
	update_option( 'mxtg_ch_plan', $pl, false );
	if ( function_exists( 'mxtg_ch_cache_leeren' ) ) { mxtg_ch_cache_leeren(); }
}
add_action( 'init', 'mxtg_ch_woche_festhalten', 16 );
// Einmalig: Meditations-Challenge von 100 auf 600 Minuten (nur wenn noch 100 steht)
add_action( 'init', function () {
	if ( get_option( 'mxtg_ziele_v3' ) ) { return; } update_option( 'mxtg_ziele_v3', 1, false );
	$txt = (string) get_option( 'mxtg_challenges', '' ); if ( '' === trim( $txt ) ) { return; }
	$n = preg_replace( '/^(.*\|\s*meditation\s*\|\s*)100(\s*(\|.*)?)$/mi', '${1}600${2}', $txt );
	if ( $n !== $txt ) { update_option( 'mxtg_challenges', $n, false ); }
}, 14 );
// Einmalig (1.490.1): Wochenchallenge Reality Check von 300 auf 150. Nur der alte Wert 300 wird ersetzt.
add_action( 'init', function () {
	if ( get_option( 'mxtg_ziele_v4' ) ) { return; } update_option( 'mxtg_ziele_v4', 1, false );
	$txt = (string) get_option( 'mxtg_challenges', '' ); if ( '' === trim( $txt ) ) { return; }
	$n = preg_replace( '/^(.*\|\s*reality\s*\|\s*)300(\s*(\|.*)?)$/mi', '${1}150${2}', $txt );
	if ( $n !== $txt ) { update_option( 'mxtg_challenges', $n, false ); }
}, 15 );
// Einmalig: neue Standardziele (Meditation 100, Atmen 250, Dankbarkeit 300). Nur die alten Standardwerte werden ersetzt, selbst geänderte Zahlen bleiben.
add_action( 'init', function () {
	if ( get_option( 'mxtg_ziele_v2' ) ) { return; } update_option( 'mxtg_ziele_v2', 1, false );
	$txt = (string) get_option( 'mxtg_challenges', '' ); if ( '' === trim( $txt ) ) { return; }
	$n = preg_replace( array( '/^(.*\|\s*meditation\s*\|\s*)600(\s*(\|.*)?)$/mi', '/^(.*\|\s*atem\s*\|\s*)600(\s*(\|.*)?)$/mi', '/^(.*\|\s*dankbarkeit\s*\|\s*)200(\s*(\|.*)?)$/mi' ), array( '${1}100${2}', '${1}250${2}', '${1}300${2}' ), $txt );
	if ( $n !== $txt ) { update_option( 'mxtg_challenges', $n, false ); }
}, 13 );
// Weitere Quellen für Challenges (neben den Zählern): vordefiniert, damit die Karte immer gleich gut aussieht.
// Je Quelle: Name, Symbol, Einheit, Ziel-Seite und eine Zählfunktion ( Mitglied oder 0 für alle, Starttag, Endtag ) => Anzahl
function mxtg_ch_quellen() {
	static $q = null; if ( null !== $q ) { return $q; }
	$traum = function ( $arten ) {
		return function ( $uid, $a, $b ) use ( $arten ) {
			if ( ! function_exists( 'mxtr_t' ) ) { return 0; } global $wpdb;
			$w = $arten ? ' AND art IN (\'' . implode( "','", array_map( 'esc_sql', $arten ) ) . '\')' : " AND art<>'nichts'";
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . ' WHERE tag>=%s AND tag<=%s' . $w . ( $uid ? ' AND user_id=%d' : '' ), $uid ? array( $a, $b, $uid ) : array( $a, $b ) ) );
		};
	};
	$ereignis = function ( $key ) {
		return function ( $uid, $a, $b ) use ( $key ) {
			if ( ! function_exists( 'mxz_t' ) ) { return 0; } global $wpdb;
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(wert),0) FROM ' . mxz_t() . " WHERE zaehler=%s AND art='a' AND tag>=%s AND tag<=%s" . ( $uid ? ' AND user_id=%d' : '' ), $uid ? array( 'q_' . $key, $a, $b, $uid ) : array( 'q_' . $key, $a, $b ) ) );
		};
	};
	$nl = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'nachtlabor' ) ) : '';
	$q = array(
		'traum'     => array( 'name' => 'Erinnerte Träume', 'icon' => '🌙', 'einheit' => 'erinnerte Träume', 'url' => $nl, 'n' => $traum( array() ) ),
		'klartraum' => array( 'name' => 'Klarträume', 'icon' => '✨', 'einheit' => 'Klarträume', 'url' => $nl, 'n' => $traum( array( 'klar' ) ) ),
		'astral'    => array( 'name' => 'Astralreisen', 'icon' => '🚀', 'einheit' => 'Astralreisen', 'url' => $nl, 'n' => $traum( array( 'astral' ) ) ),
		'talk'      => array( 'name' => 'Talk-Beiträge und Antworten', 'icon' => '💬', 'einheit' => 'Beiträge und Antworten', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'lesen' ) ) : '', 'n' => function ( $uid, $a, $b ) {
			if ( ! function_exists( 'mxax_t' ) ) { return 0; } global $wpdb; $n = 0;
			foreach ( array( 'post', 'antw' ) as $t ) { $n += (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( $t ) . ' WHERE geloescht IS NULL AND DATE(datum)>=%s AND DATE(datum)<=%s' . ( $uid ? ' AND user_id=%d' : '' ), $uid ? array( $a, $b, $uid ) : array( $a, $b ) ) ); }
			return $n; } ),
		'aspekt'    => array( 'name' => 'Aspektwechsel', 'icon' => '🎭', 'einheit' => 'Aspektwechsel', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) : '', 'n' => $ereignis( 'aspekt' ) ),
		'rswitch'   => array( 'name' => 'Reality Switch', 'icon' => '🔀', 'einheit' => 'Reality Switches', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'matrix' ) ) : '', 'n' => $ereignis( 'rswitch' ) ),
		'satz'      => array( 'name' => 'Tragender Satz', 'icon' => '🌟', 'einheit' => 'Tage mit tragendem Satz', 'url' => '', 'n' => $ereignis( 'satz' ) ),
		'intention' => array( 'name' => 'Intention für die Nacht', 'icon' => '🎯', 'einheit' => 'gesetzte Intentionen', 'url' => $nl, 'n' => function ( $uid, $a, $b ) {
			if ( ! function_exists( 'mxz_t' ) ) { return 0; } global $wpdb;
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . " WHERE zaehler='einschlafen' AND art='a' AND tag>=%s AND tag<=%s" . ( $uid ? ' AND user_id=%d' : '' ), $uid ? array( $a, $b, $uid ) : array( $a, $b ) ) );
		} ),
		'checkin'   => array( 'name' => 'Wie es mir geht eingetragen', 'icon' => '💛', 'einheit' => 'Check-ins', 'url' => '', 'n' => $ereignis( 'checkin' ) ),
		'tageskarte' => array( 'name' => 'Tageskarte aufgedeckt', 'icon' => '🃏', 'einheit' => 'aufgedeckte Tageskarten', 'url' => '', 'n' => $ereignis( 'tageskarte' ) ),
		'startaspekt' => array( 'name' => 'Startaspekt festgelegt', 'icon' => '🌅', 'einheit' => 'Startaspekte', 'url' => function_exists( 'mxsa_url' ) ? mxsa_url() : ( function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) : '' ), 'n' => $ereignis( 'startaspekt' ) ),
		'selbstarbeit' => array( 'name' => 'Selbstarbeit (Glaubenssatz, Widerstand, Trigger)', 'icon' => '🔎', 'einheit' => 'Tage mit Selbstarbeit', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) : '', 'n' => $ereignis( 'selbstarbeit' ) ),
		'lichtblick' => array( 'name' => 'Lichtblick gesammelt', 'icon' => '🌟', 'einheit' => 'Lichtblicke', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'privat' ) ) : '', 'n' => function ( $uid, $a, $b ) {
			if ( ! function_exists( 'mxz_t' ) ) { return 0; } global $wpdb;
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . " WHERE zaehler='dankbarkeit' AND art='a' AND notiz<>'' AND tag>=%s AND tag<=%s" . ( $uid ? ' AND user_id=%d' : '' ), $uid ? array( $a, $b, $uid ) : array( $a, $b ) ) );
		} ),
		'medial'    => array( 'name' => 'Übung aus Medialität gemacht', 'icon' => '👁️', 'einheit' => 'Tage mit Medialitäts-Übung', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'medial' ) ) : '', 'n' => $ereignis( 'medial' ) ),
		'flux'      => array( 'name' => 'Frage an FLUX gestellt', 'icon' => '🔮', 'einheit' => 'Fragen an FLUX', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'flux' ) ) : '', 'n' => function ( $uid, $a, $b ) {
			global $wpdb;
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='mx_flux_woche' AND post_status='publish' AND DATE(post_date)>=%s AND DATE(post_date)<=%s" . ( $uid ? ' AND post_author=%d' : '' ), $uid ? array( $a, $b, $uid ) : array( $a, $b ) ) );
		} ),
		'wochen52'  => array( 'name' => '52-Wochen-Programm gemacht', 'icon' => '📅', 'einheit' => 'Einträge im 52-Wochen-Programm', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'woche' ) ) : '', 'n' => function ( $uid, $a, $b ) {
			if ( ! function_exists( 'mxco_t' ) ) { return 0; } global $wpdb;
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE tag>=%s AND tag<=%s' . ( $uid ? ' AND user_id=%d' : '' ), $uid ? array( $a, $b, $uid ) : array( $a, $b ) ) );
		} ),
		'logbuch'   => array( 'name' => 'Logbuch-Tage', 'icon' => '📓', 'einheit' => 'Logbuch-Einträge', 'url' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'privat' ) ) : '', 'n' => $ereignis( 'logbuch' ) ),
	);
	return $q;
}
// So macht man bei einer Challenge mit, je Quelle ein passender Satz (seit 1.989.0). Bei den Zählern steht der Satz in der Challenge-Karte selbst.
function mxtg_ch_mitmachen( $k ) {
	$t = array(
		'traum'      => 'Trag deinen Traum in Mein Tag oder im Nachtlabor ein. Jeder erinnerte Traum zählt.',
		'klartraum'  => 'Trag deinen Traum im Nachtlabor ein und wähle als Art „Klartraum“. Jeder Klartraum zählt.',
		'astral'     => 'Trag dein Erlebnis im Nachtlabor ein und wähle als Art „Astralreise“. Jede Astralreise zählt.',
		'talk'       => 'Schreib im Talk einen Beitrag oder antworte jemandem. Beides zählt.',
		'aspekt'     => 'Trag unter Selbsterkenntnis ein, welcher Aspekt gerade am Steuer ist. Das zählt einmal am Tag.',
		'rswitch'    => 'Trag unter Matrix & Realität einen Reality Switch ein. Das zählt einmal am Tag.',
		'satz'       => 'Sag dir deinen tragenden Satz und tippe ihn in Mein Tag oder in der Zähler-Karte an. Das zählt einmal am Tag.',
		'intention'  => 'Setz in Mein Tag oder im Nachtlabor deine Intention für die Nacht. Jede gesetzte Intention zählt.',
		'checkin'    => 'Trag in Mein Tag oder im Logbuch bei „Wie geht es mir?“ deine Stimmung oder Energie ein. Das zählt einmal am Tag.',
		'tageskarte' => 'Deck auf der Startseite deine Tageskarte auf. Das zählt einmal am Tag.',
		'startaspekt' => 'Leg deinen Startaspekt fest, ob in Mein Tag, im Logbuch oder in Selbsterkenntnis: Überall öffnet sich dieselbe Karte. Das zählt einmal am Tag.',
		'selbstarbeit' => 'Trag unter Selbsterkenntnis einen Glaubenssatz, einen Widerstand oder einen Trigger ein. Das zählt einmal am Tag.',
		'lichtblick' => 'Schreib in Mein Tag oder im Logbuch einen Lichtblick auf. Jeder Lichtblick zählt.',
		'medial'     => 'Mach unter Medialität eine Übung und halte sie fest. Das zählt einmal am Tag.',
		'flux'       => 'Stell auf der Startseite deine Frage an FLUX. Jede Frage zählt.',
		'wochen52'   => 'Schreib deinen Eintrag im 52-Wochen-Programm, dort oder in Mein Tag. Jeder Eintrag zählt.',
		'logbuch'    => 'Trag etwas in dein Logbuch ein. Das zählt einmal am Tag.',
	);
	return $t[ $k ] ?? '';
}
function mxtg_ch_quelle( $k ) { $q = mxtg_ch_quellen(); return $q[ $k ] ?? null; }
// Ereignisse für Challenge-Quellen aus gespeicherten Daten ableiten (Tageskarte, Startaspekt, Selbstarbeit, Check-in)
function mxtg_ch_meta_hook( $mid, $uid, $key, $val ) {
	if ( ! in_array( $key, array( 'mxtg_d', 'mxbo_j', 'mxbo_gs', 'mxbn_ws', 'mxme_e' ), true ) || ! function_exists( 'mxtg_ch_ereignis' ) ) { return; }
	$alt = get_user_meta( $uid, $key, true ); $h = current_time( 'Y-m-d' );
	if ( 'mxtg_d' === $key && is_array( $val ) && ! empty( $val[ $h ] ) ) {
		$a = is_array( $alt ) && isset( $alt[ $h ] ) && is_array( $alt[ $h ] ) ? $alt[ $h ] : array(); $n = (array) $val[ $h ];
		if ( ! empty( $n['k'] ) && empty( $a['k'] ) ) { mxtg_ch_ereignis( $uid, 'tageskarte' ); }
		if ( ! empty( $n['c'] ) && count( (array) $n['c'] ) > count( (array) ( $a['c'] ?? array() ) ) ) { mxtg_ch_ereignis( $uid, 'checkin' ); }
	} elseif ( 'mxbo_j' === $key && is_array( $val ) && ! empty( $val['w'] ) ) {
		mxtg_ch_ereignis( $uid, 'startaspekt' );
	} elseif ( 'mxme_e' === $key && is_array( $val ) && count( $val ) > ( is_array( $alt ) ? count( $alt ) : 0 ) ) {
		mxtg_ch_ereignis( $uid, 'medial' );
	} elseif ( in_array( $key, array( 'mxbo_gs', 'mxbn_ws' ), true ) && is_array( $val ) && count( $val ) > ( is_array( $alt ) ? count( $alt ) : 0 ) ) {
		mxtg_ch_ereignis( $uid, 'selbstarbeit' );
	}
}
add_action( 'update_user_meta', 'mxtg_ch_meta_hook', 10, 4 );
add_action( 'add_user_meta', function ( $uid, $key, $val ) { mxtg_ch_meta_hook( 0, $uid, $key, $val ); }, 10, 3 );
// Ereignis für eine Quelle festhalten (höchstens einmal pro Tag und Person)
function mxtg_ch_ereignis( $uid, $key ) {
	if ( ! $uid || ! function_exists( 'mxz_t' ) ) { return; } global $wpdb; $tag = current_time( 'Y-m-d' ); $z = 'q_' . sanitize_key( $key );
	if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND tag=%s LIMIT 1', $uid, $z, $tag ) ) ) { return; }
	$wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $z, 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) );
}
function mxtg_ch_liste() {
	$txt = trim( (string) get_option( 'mxtg_challenges', '' ) ); if ( '' === $txt ) { $txt = mxtg_ch_standard(); } $o = array();
	foreach ( preg_split( '/\r?\n/', $txt ) as $z ) {
		$p = array_map( 'trim', explode( '|', $z ) ); if ( count( $p ) < 3 || '' === $p[0] ) { continue; }
		if ( function_exists( 'mxz_c' ) && ! mxz_c( sanitize_key( $p[1] ) ) && ! mxtg_ch_quelle( sanitize_key( $p[1] ) ) ) { continue; }
		$o[] = array( 'titel' => $p[0], 'z' => sanitize_key( $p[1] ), 'ziel' => max( 1, (int) $p[2] ), 'einheit' => $p[3] ?? '' );
	}
	return $o;
}
function mxtg_woche_start( $versatz = 0 ) {
	$ts = current_time( 'timestamp' ); $n = (int) gmdate( 'N', $ts ); return gmdate( 'Y-m-d', $ts - ( $n - 1 ) * DAY_IN_SECONDS + $versatz * 7 * DAY_IN_SECONDS );
}
function mxtg_ch_nr( $start ) {
	$ts = strtotime( $start . ' 12:00:00 UTC' );
	return (int) gmdate( 'W', $ts ) + (int) gmdate( 'o', $ts );
}
function mxtg_ch_anker() {
	$a = (string) get_option( 'mxtg_ch_anker', '' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $a ) ) {
		$a = mxtg_woche_start( 0 );
		update_option( 'mxtg_ch_anker', $a, false );
	}
	return $a;
}
function mxtg_ch_key( $c ) { return $c['z'] . '|' . $c['titel']; }
function mxtg_ch_plan() { $p = get_option( 'mxtg_ch_plan', array() ); return is_array( $p ) ? $p : array(); }
function mxtg_ch_aktuell( $versatz = 0 ) {
	$l = mxtg_ch_liste(); if ( ! $l ) { return null; }
	$start = mxtg_woche_start( $versatz ); $ende = gmdate( 'Y-m-d', strtotime( $start . ' 12:00:00 UTC' ) + 6 * DAY_IN_SECONDS );
	$anker = mxtg_ch_anker(); $nr = mxtg_ch_nr( $start );
	if ( $start <= $anker ) {
		$idx = $nr % 4;
	} else {
		$weeks = (int) round( ( strtotime( $start . ' 12:00:00 UTC' ) - strtotime( $anker . ' 12:00:00 UTC' ) ) / ( 7 * DAY_IN_SECONDS ) );
		$idx = ( ( mxtg_ch_nr( $anker ) % 4 ) + $weeks ) % count( $l );
		if ( $idx < 0 ) { $idx += count( $l ); }
	}
	if ( ! isset( $l[ $idx ] ) ) { $idx = $idx % count( $l ); }
	$pl = empty( $GLOBALS['mxtg_ohne_plan'] ) ? mxtg_ch_plan() : array(); // festgelegte Woche: Montag => Schlüssel der Challenge
	if ( isset( $pl[ $start ] ) ) { foreach ( $l as $i2 => $c2 ) { if ( mxtg_ch_key( $c2 ) === $pl[ $start ] ) { $idx = $i2; break; } } }
	$c = $l[ $idx ]; $c['start'] = $start; $c['ende'] = $ende; return $c;
}
function mxtg_ch_zeitraum( $c ) { return wp_date( 'j.n.', strtotime( $c['start'] . ' 12:00:00 UTC' ) ) . ' bis ' . wp_date( 'j.n.Y', strtotime( $c['ende'] . ' 12:00:00 UTC' ) ); }
function mxtg_ch_stand( $c, $uid ) {
	if ( $qq = mxtg_ch_quelle( $c['z'] ) ) {
		$key = 'mxtg_ch_' . md5( $c['z'] . $c['start'] ); $g = get_transient( $key );
		if ( false === $g ) { $g = array( (int) $qq['n']( 0, $c['start'], $c['ende'] ), 0 ); set_transient( $key, $g, $c['ende'] < gmdate( 'Y-m-d', current_time( 'timestamp' ) ) ? HOUR_IN_SECONDS : 20 ); }
		$mein = (int) $qq['n']( (int) $uid, $c['start'], $c['ende'] );
		return array( 'summe' => $g[0], 'mitglieder' => $g[1], 'mein' => $mein, 'pct' => min( 100, (int) round( 100 * $g[0] / max( 1, $c['ziel'] ) ) ) );
	}
	if ( ! function_exists( 'mxz_t' ) ) { return null; }
	$key = 'mxtg_ch_' . md5( $c['z'] . $c['start'] ); $g = get_transient( $key );
	if ( false === $g ) {
		global $wpdb; $r = $wpdb->get_row( $wpdb->prepare( 'SELECT COALESCE(SUM(wert),0) s, COUNT(DISTINCT user_id) u FROM ' . mxz_t() . " WHERE zaehler=%s AND art='a' AND tag>=%s AND tag<=%s", $c['z'], $c['start'], $c['ende'] ) );
		$g = array( (int) ( $r->s ?? 0 ), (int) ( $r->u ?? 0 ) ); set_transient( $key, $g, $c['ende'] < gmdate( 'Y-m-d', current_time( 'timestamp' ) ) ? HOUR_IN_SECONDS : 20 );
	}
	global $wpdb; $mein = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(wert),0) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND art='a' AND tag>=%s AND tag<=%s", $uid, $c['z'], $c['start'], $c['ende'] ) );
	return array( 'summe' => $g[0], 'mitglieder' => $g[1], 'mein' => $mein, 'pct' => min( 100, (int) round( 100 * $g[0] / max( 1, $c['ziel'] ) ) ) );
}

function mxtg_ch_html( $uid ) {
	$c = mxtg_ch_aktuell(); if ( ! $c ) { return ''; } $s = mxtg_ch_stand( $c, $uid ); if ( ! $s ) { return ''; }
	$rest = max( 0, (int) round( ( strtotime( $c['ende'] . ' 23:59:59 UTC' ) - strtotime( current_time( 'Y-m-d H:i:s' ) . ' UTC' ) ) / DAY_IN_SECONDS ) );
	$anteil = $s['summe'] > 0 ? (int) round( 100 * $s['mein'] / $s['summe'] ) : 0;
	$h = mxtg_level_css() . '<div class="mxk-card mxa-ber-sec mxtg-chcard"><h3>🤝 Wochenchallenge: ' . esc_html( $c['titel'] ) . '</h3><p class="mxk-small" style="margin:0 0 8px">Läuft von Montag bis Sonntag: <b>' . esc_html( mxtg_ch_zeitraum( $c ) ) . '</b></p>';
	$h .= '<p>Alle zählen zusammen: <b>' . (int) $s['summe'] . ' von ' . (int) $c['ziel'] . '</b> ' . esc_html( $c['einheit'] ) . '</p><div class="mxtg-bar"><i style="width:' . (int) $s['pct'] . '%"></i></div>';
	$h .= '<p class="mxk-small">' . ( $s['pct'] >= 100 ? 'Geschafft! Gemeinsam habt ihr das Ziel erreicht. ' : '' ) . 'Dein Anteil: <b>' . (int) $s['mein'] . '</b>' . ( $s['mein'] > 0 ? ' (' . $anteil . ' %)' : '' ) . ' · noch ' . $rest . ' ' . ( 1 === $rest ? 'Tag' : 'Tage' ) . '</p>';
	return $h . '</div>'; // ohne Knopf und ohne Zahl der Mitglieder (Entscheidung 19.11.2026)
}
// Kachel „Wochenchallenge“ in Mein Fortschritt: die laufende Challenge oben, darunter die vergangenen Wochen
function mxtg_ch_kachel_html( $uid ) {
	$h = mxtg_ch_html( $uid ); $z = '';
	for ( $v = -1; $v >= -8; $v-- ) {
		$c = mxtg_ch_aktuell( $v ); if ( ! $c ) { break; }
		$s = mxtg_ch_stand( $c, $uid ); if ( ! $s || ( $s['summe'] <= 0 && $s['mein'] <= 0 ) ) { continue; }
		$ok = $s['pct'] >= 100;
		$z .= '<div class="mxtg-chv"><div class="mxtg-chk"><b>' . ( $ok ? '✅ ' : '' ) . esc_html( $c['titel'] ) . '</b><small>' . esc_html( mxtg_ch_zeitraum( $c ) ) . '</small></div>'
			. '<div class="mxtg-bar"><i style="width:' . (int) $s['pct'] . '%"></i></div>'
			. '<p class="mxk-small" style="margin:4px 0 0">' . (int) $s['summe'] . ' von ' . (int) $c['ziel'] . ' ' . esc_html( $c['einheit'] ) . ' · Dein Anteil: <b>' . (int) $s['mein'] . '</b></p></div>';
	}
	$css = '<style>.mxtg-chv{padding:10px 0;border-top:1px solid rgba(128,128,128,.25)}.mxtg-chv:first-of-type{border-top:0}.mxtg-chk{display:flex;justify-content:space-between;align-items:baseline;gap:8px;flex-wrap:wrap;margin:0 0 4px}.mxtg-chk small{opacity:.75}</style>';
	return $h . $css . '<div class="mxk-card mxa-ber-sec"><h3>📜 Frühere Wochen</h3>' . ( '' !== $z ? $z : '<p class="mxk-small" style="margin:0">Noch keine frühere Woche. Hier erscheinen die Challenges, die schon vorbei sind.</p>' ) . '</div>';
}
add_action( 'admin_menu', function () { add_submenu_page( 'edit.php?post_type=mx_woche', 'Challenges', 'Challenges', 'manage_options', 'mxtg-admin', 'mxtg_admin_page' ); } );
add_action( 'admin_post_mxtg_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxtg_admin' );
	update_option( 'mxtg_challenges', sanitize_textarea_field( wp_unslash( $_POST['ch'] ?? '' ) ), false );
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxtg-admin&ok=1' ) ); exit;
} );
function mxtg_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$txt = trim( (string) get_option( 'mxtg_challenges', '' ) ); if ( '' === $txt ) { $txt = mxtg_ch_standard(); }
	echo '<div class="wrap"><h1>Challenges</h1>' . ( isset( $_GET['ok'] ) ? '<div class="notice notice-success"><p>Gespeichert.</p></div>' : '' );
	echo '<p style="max-width:760px">Jede Woche (Montag bis Sonntag) läuft eine gemeinsame Challenge, alle Mitglieder zählen darauf ein. Die Challenges wechseln der Reihe nach. Eine Zeile pro Challenge: <code>Titel | Zähler-Kürzel | Ziel | Einheit</code>. Gültige Zähler-Kürzel: reality, bewusst, dankbarkeit, meditation, atem, einschlafen, austritte (oder eigene aus dem Reiter Zähler). Eine laufende Woche bleibt auf der Challenge, die schon läuft. Dankbarkeit kommt erst in einer späteren Woche dazu.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtg_admin">'; wp_nonce_field( 'mxtg_admin' );
	echo '<textarea name="ch" rows="8" style="width:100%;max-width:760px;font-family:monospace">' . esc_textarea( $txt ) . '</textarea><p><button class="button button-primary">Speichern</button></p></form>';
	$c = mxtg_ch_aktuell(); if ( $c ) { echo '<p>Diese Woche läuft: <b>' . esc_html( $c['titel'] ) . '</b> (Ziel ' . (int) $c['ziel'] . ' ' . esc_html( $c['einheit'] ) . ')</p>'; }
	echo '</div>';
}

// Admin-Bereich (Matrixxer-Admin am Handy): Inhalte, Challenges
function mxtg_admin_html( $n ) {
	$l = mxtg_ch_liste(); $z = function_exists( 'mxz_liste' ) ? (array) mxz_liste() : array();
	$opt = function ( $sel ) use ( $z ) { $o = '<optgroup label="Zähler">'; foreach ( $z as $c ) { $o .= '<option value="' . esc_attr( $c['slug'] ) . '"' . selected( $sel, $c['slug'], false ) . '>' . esc_html( trim( ( $c['icon'] ?? '' ) . ' ' . $c['titel'] ) ) . '</option>'; } $o .= '</optgroup><optgroup label="Weitere Bereiche">'; foreach ( mxtg_ch_quellen() as $k => $q ) { $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $q['icon'] . ' ' . $q['name'] ) . '</option>'; } return $o . '</optgroup>'; };
	$ak = mxtg_ch_aktuell(); $nx = mxtg_ch_aktuell( 1 );
	$h = '<div class="mxk-card"><h3>🤝 Wochenchallenges</h3><p class="mxk-small" style="margin:0">Jede Woche (Montag bis Sonntag) zählt das ganze BaseCamp gemeinsam auf ein Ziel. Die Challenges wechseln der Reihe nach. Die Challenge steht direkt im passenden Zähler auf der Startseite.</p>'
		. ( $ak ? '<p style="margin:10px 0 0"><b>Diese Woche:</b> ' . esc_html( $ak['titel'] ) . ' (Ziel ' . (int) $ak['ziel'] . ' ' . esc_html( $ak['einheit'] ) . ')</p>' : '' )
		. ( $nx ? '<p style="margin:4px 0 0"><b>Nächste Woche:</b> ' . esc_html( $nx['titel'] ) . '</p>' : '' ) . '</div>';
	$st = 'width:100%;box-sizing:border-box;padding:10px;border-radius:10px;border:1px solid #c9c2e6;font-size:16px';
	$h .= mxap_form_kopf( 'chad', 0, $n );
	$i = 0;
	foreach ( $l as $c ) {
		$h .= '<details class="mxk-card" style="padding:0 14px"' . ( $ak && $ak['titel'] === $c['titel'] ? ' open' : '' ) . '><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:44px;display:flex;align-items:center">' . ( $i + 1 ) . '. ' . esc_html( $c['titel'] ) . '</summary>'
			. '<p><label class="mxk-small">Name</label><input type="text" name="t[]" maxlength="60" value="' . esc_attr( $c['titel'] ) . '" style="' . $st . '"></p>'
			. '<p><label class="mxk-small">Zähler</label><select name="z[]" style="' . $st . '">' . $opt( $c['z'] ) . '</select></p>'
			. '<p><label class="mxk-small">Ziel (Anzahl für alle zusammen)</label><input type="number" min="1" name="g[]" value="' . (int) $c['ziel'] . '" style="' . $st . '"></p>'
			. '<p><label class="mxk-small">Einheit (z. B. bewusste Momente)</label><input type="text" name="e[]" maxlength="40" value="' . esc_attr( $c['einheit'] ) . '" style="' . $st . '"></p>'
			. '<p><label><input type="checkbox" name="d[' . $i . ']" value="1"> Diese Challenge entfernen</label></p></details>';
		$i++;
	}
	$h .= '<details class="mxk-card" style="padding:0 14px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:44px;display:flex;align-items:center">+ Neue Challenge</summary>'
		. '<p><label class="mxk-small">Name</label><input type="text" name="t[]" maxlength="60" placeholder="z. B. Gemeinsam wach" style="' . $st . '"></p>'
		. '<p><label class="mxk-small">Zähler</label><select name="z[]" style="' . $st . '">' . $opt( '' ) . '</select></p>'
		. '<p><label class="mxk-small">Ziel</label><input type="number" min="1" name="g[]" value="100" style="' . $st . '"></p>'
		. '<p><label class="mxk-small">Einheit</label><input type="text" name="e[]" maxlength="40" placeholder="Reality Checks" style="' . $st . '"></p></details>'
		. '<button type="submit" class="mxap-btn" style="margin:0 0 14px">Speichern</button><p class="mxk-small">Ändert sich die Anzahl der Challenges, wechselt die Reihenfolge der kommenden Wochen. Die laufende Woche bleibt gespeichert, solange ihr Zähler und Name gleich bleiben.</p></form>';
	// Wochenplan: festlegen, wann welche Challenge kommt
	if ( $l ) {
		$pl = mxtg_ch_plan(); $wo = '';
		for ( $v = 0; $v < 26; $v++ ) {
			$a = mxtg_woche_start( $v ); $b = gmdate( 'Y-m-d', strtotime( $a . ' 12:00:00 UTC' ) + 6 * DAY_IN_SECONDS ); $o = '<option value="">automatisch (' . esc_html( mxtg_ch_aktuell_auto( $v ) ) . ')</option>';
			foreach ( $l as $c ) { $k = mxtg_ch_key( $c ); $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $pl[ $a ] ?? '', $k, false ) . '>' . esc_html( $c['titel'] ) . '</option>'; }
			$wo .= '<p style="margin:0 0 8px"><label class="mxk-small">' . esc_html( wp_date( 'j.n.', strtotime( $a . ' 12:00:00 UTC' ) ) . ' bis ' . wp_date( 'j.n.', strtotime( $b . ' 12:00:00 UTC' ) ) ) . ( 0 === $v ? ' (diese Woche)' : '' ) . '</label><input type="hidden" name="w[]" value="' . esc_attr( $a ) . '"><select name="c[]" style="' . $st . '">' . $o . '</select></p>';
		}
		$h .= '<div class="mxk-card"><h3>📅 Wochenplan</h3><p class="mxk-small" style="margin:0 0 8px">Lege fest, welche Challenge in welcher Woche kommt. Wochen ohne Auswahl folgen der Reihenfolge.</p>'
			. mxap_form_kopf( 'chzufall', 0, $n ) . '<p style="margin:0 0 6px"><select name="m" style="' . $st . '"><option value="1">Nächster Monat</option><option value="2">Nächste 2 Monate</option><option value="3" selected>Nächste 3 Monate</option><option value="6">Nächste 6 Monate</option></select></p><button type="submit" class="mxap-btn" style="margin:0 0 6px">🎲 Zufällig füllen</button><p class="mxk-small" style="margin:0">Überschreibt die Auswahl für diese Wochen. Die laufende Woche bleibt, wie sie ist.</p></form></div>'
			. '<details class="mxk-card" style="padding:0 14px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:44px;display:flex;align-items:center">Wochen einzeln festlegen</summary>' . mxap_form_kopf( 'chplan', 0, $n ) . '<div style="padding-top:6px">' . $wo . '</div><button type="submit" class="mxap-btn" style="margin:0 0 14px">Plan speichern</button></form></details>';
	}
	return $h;
}
// Welche Challenge ohne festgelegten Plan in der Woche läuft (nur Name)
function mxtg_ch_aktuell_auto( $v ) { $x = mxtg_ch_aktuell_ohne_plan( $v ); return $x ? $x['titel'] : ''; }
function mxtg_ch_aktuell_ohne_plan( $v ) {
	$GLOBALS['mxtg_ohne_plan'] = true; $c = mxtg_ch_aktuell( $v ); unset( $GLOBALS['mxtg_ohne_plan'] ); return $c;
}
function mxtg_admin_speichern( $P, $akt = 'chad' ) {
	if ( 'chplan' === $akt ) {
		$ws = array_values( (array) ( $P['w'] ?? array() ) ); $cs = array_values( (array) ( $P['c'] ?? array() ) ); $keys = array(); foreach ( mxtg_ch_liste() as $c ) { $keys[] = mxtg_ch_key( $c ); }
		$pl = array(); $heute = mxtg_woche_start( 0 );
		foreach ( $ws as $i => $w ) { $w = (string) $w; $k = (string) ( $cs[ $i ] ?? '' ); if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $w ) && $w >= $heute && '' !== $k && in_array( $k, $keys, true ) ) { $pl[ $w ] = $k; } }
		update_option( 'mxtg_ch_plan', $pl, false ); return 'Wochenplan gespeichert (' . count( $pl ) . ' Wochen festgelegt).';
	}
	if ( 'chzufall' === $akt ) {
		$l = mxtg_ch_liste(); if ( ! $l ) { return 'Es gibt noch keine Challenge.'; }
		$m = max( 1, min( 12, (int) ( $P['m'] ?? 3 ) ) ); $wochen = (int) ceil( $m * 4.35 ); $pl = mxtg_ch_plan(); $heute = mxtg_woche_start( 0 );
		foreach ( array_keys( $pl ) as $w ) { if ( $w <= $heute ) { unset( $pl[ $w ] ); } }
		$letzte = ''; $vorrat = array();
		for ( $v = 1; $v <= $wochen; $v++ ) {
			if ( ! $vorrat ) { $vorrat = $l; shuffle( $vorrat ); if ( count( $vorrat ) > 1 && mxtg_ch_key( $vorrat[0] ) === $letzte ) { $vorrat[] = array_shift( $vorrat ); } }
			$c = array_shift( $vorrat ); $letzte = mxtg_ch_key( $c ); $pl[ mxtg_woche_start( $v ) ] = $letzte;
		}
		update_option( 'mxtg_ch_plan', $pl, false ); return 'Zufällig gefüllt: die nächsten ' . $wochen . ' Wochen. Jede Challenge kommt reihum, keine zweimal hintereinander.';
	}
	$t = array_values( (array) ( $P['t'] ?? array() ) ); $z = array_values( (array) ( $P['z'] ?? array() ) ); $g = array_values( (array) ( $P['g'] ?? array() ) ); $e = array_values( (array) ( $P['e'] ?? array() ) ); $d = (array) ( $P['d'] ?? array() );
	$o = array(); $neu = 0; $fehl = array();
	foreach ( $t as $i => $titel ) {
		if ( isset( $d[ $i ] ) ) { continue; }
		$titel = trim( str_replace( array( '|', "\n", "\r" ), ' ', sanitize_text_field( (string) $titel ) ) ); $zk = sanitize_key( (string) ( $z[ $i ] ?? '' ) ); $ziel = (int) ( $g[ $i ] ?? 0 ); $ein = trim( str_replace( array( '|', "\n", "\r" ), ' ', sanitize_text_field( (string) ( $e[ $i ] ?? '' ) ) ) );
		if ( '' === $titel && '' === $ein && $ziel < 1 ) { continue; }
		if ( '' === $titel ) { $fehl[] = 'Der Name fehlt.'; continue; }
		if ( '' === $zk || $ziel < 1 ) { $fehl[] = '„' . $titel . '“: Zähler oder Ziel fehlt.'; continue; }
		if ( function_exists( 'mxz_c' ) && ! mxz_c( $zk ) && ! mxtg_ch_quelle( $zk ) ) { $fehl[] = '„' . $titel . '“: Zähler unbekannt.'; continue; }
		$o[] = $titel . ' | ' . $zk . ' | ' . $ziel . ' | ' . $ein;
	}
	if ( ! $o ) { return 'Es muss mindestens eine Challenge bleiben, nichts gespeichert.'; }
	update_option( 'mxtg_challenges', implode( "\n", $o ), false );
	if ( function_exists( 'mxtg_ch_cache_leeren' ) ) { mxtg_ch_cache_leeren(); }
	return 'Gespeichert: ' . count( $o ) . ' Challenges.' . ( $fehl ? ' Nicht übernommen: ' . implode( ' ', $fehl ) : '' );
}
// Beim Zaehlen den Zwischenspeicher der Challenge leeren, damit der Stand sofort stimmt
function mxtg_ch_cache_leeren() {
	foreach ( array( 0, -1 ) as $v ) { foreach ( mxtg_ch_liste() as $c ) { $st = mxtg_woche_start( $v ); delete_transient( 'mxtg_ch_' . md5( $c['z'] . $st ) ); } }
}
foreach ( array( 'mxz_plus', 'mxz_zurueck', 'mxz_nachtrag', 'mxz_anker' ) as $mxtg_a ) { add_action( 'admin_post_' . $mxtg_a, 'mxtg_ch_cache_leeren', 1 ); }

// BaseCamp und App-Startseite nie im Seiten-Cache (LiteSpeed u. a.) ablegen, damit Zaehler, Ring und Challenge sofort stimmen
function mxtg_kein_cache() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	do_action( 'litespeed_control_set_nocache', 'Matrixxer BaseCamp' );
	if ( ! headers_sent() ) { header( 'X-LiteSpeed-Cache-Control: no-cache' ); nocache_headers(); }
}
add_action( 'template_redirect', function () {
	if ( is_admin() || ! is_user_logged_in() ) { return; }
	if ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) { mxtg_kein_cache(); return; }
	if ( is_singular() ) { $p = get_post(); if ( $p && ( has_shortcode( (string) $p->post_content, 'mx_app' ) ) ) { mxtg_kein_cache(); } }
}, 1 );


// ---------------------------------------------------------------------------
// Stimmung (3 Smiley-Reihen, speichert ohne Seitenwechsel) – oben im Logbuch
// ---------------------------------------------------------------------------
function mxtg_stimmung_html( $uid, $tag = '' ) {
	static $js = false; $heute = mxtg_heute(); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $tag ) || $tag > $heute ) { $tag = $heute; }
	$d = mxtg_daten( $uid ); $c = isset( $d[ $tag ]['c'] ) && is_array( $d[ $tag ]['c'] ) ? $d[ $tag ]['c'] : array(); $st = mxtg_stimmungen();
	$h = mxtg_css() . '<div class="mxtg-sw" data-mxsw data-n="' . esc_attr( wp_create_nonce( 'mxtg' ) ) . '" data-u="' . esc_url( mxtg_post_url() ) . '" data-tag="' . esc_attr( $tag ) . '"><h4 style="margin:10px 0 2px">Wie geht es dir gerade?</h4>';
	foreach ( mxtg_slots() as $key => $x ) {
		$h .= '<div class="mxtg-sm"><b>' . $x[1] . ' ' . esc_html( $x[0] ) . '</b>';
		foreach ( $st as $n => $sm ) { $h .= '<button type="button" data-mxs="' . (int) $n . '" data-sl="' . esc_attr( $key ) . '" class="' . ( isset( $c[ $key ] ) && (int) $c[ $key ]['s'] === (int) $n ? 'on' : '' ) . '" title="' . esc_attr( $sm[1] ) . '" aria-label="' . esc_attr( $x[0] . ': ' . $sm[1] ) . '">' . $sm[0] . '</button>'; }
		$h .= '</div>';
	}
	$h .= '</div>';
	if ( ! $js ) { $js = true; $h .= '<script>document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-mxs]");if(!b)return;e.preventDefault();var w=b.closest("[data-mxsw]");if(!w)return;var f=new FormData();f.append("mxtg_fe","1");f.append("mxtg_a","checkin");f.append("ajax","1");f.append("_mxtg",w.getAttribute("data-n"));f.append("slot",b.getAttribute("data-sl"));f.append("stimmung",b.getAttribute("data-mxs"));f.append("tag",w.getAttribute("data-tag"));fetch(w.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.text()}).then(function(t){if(t.trim().slice(-2)!=="ok")return;b.parentNode.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});b.classList.add("on")})});</script>'; }
	return $h;
}

// ---------------------------------------------------------------------------
// Mein Fortschritt: Reiter Heute / Letzte 7 Tage / Insgesamt
// ---------------------------------------------------------------------------
function mxtg_gesamt_html( $uid ) {
	global $wpdb; $akt = mxtg_aktive_tage( $uid ); $tage = array_keys( $akt ); sort( $tage ); $max = 0; $lauf = 0; $vor = '';
	foreach ( $tage as $t ) { $lauf = ( '' !== $vor && gmdate( 'Y-m-d', strtotime( $vor . ' 12:00:00 UTC' ) + DAY_IN_SECONDS ) === $t ) ? $lauf + 1 : 1; $max = max( $max, $lauf ); $vor = $t; }
	$h = '<div class="mxk-card mxa-ber-sec"><h3>Insgesamt</h3><ul class="mxtg-verl">';
	$h .= '<li><b>Tage, an denen du etwas gemacht hast</b>' . count( $tage ) . ( $tage ? ' · seit ' . esc_html( wp_date( 'j. F Y', strtotime( $tage[0] . ' 12:00:00' ) ) ) : '' ) . '</li>';
	$h .= '<li><b>Serie</b>🔥 ' . (int) mxtg_serie( $uid ) . ' Tage aktuell · längste ' . (int) $max . ' Tage</li>';
	if ( function_exists( 'mxz_liste' ) && function_exists( 'mxz_stand' ) ) {
		$z = array();
		foreach ( mxz_liste() as $slug => $c ) { $st = mxz_stand( $uid, $c ); if ( (int) $st['gesamt'] <= 0 ) { continue; } $z[] = $c['icon'] . ' ' . esc_html( $c['titel'] ) . ': <strong>' . (int) $st['gesamt'] . ( 'minuten' === $c['art'] ? ' Min.' : ( 'tagesmal' === $c['art'] ? ' Tage' : '' ) ) . '</strong>'; }
		if ( $z ) { $h .= '<li><b>Zähler</b>' . implode( '<br>', $z ) . '</li>'; }
	}
	$lb = function_exists( 'mxtb_eintraege' ) ? count( array_filter( mxtb_eintraege(), function ( $x ) { return ! empty( $x['tx'] ) || ! empty( $x['f'] ) || ! empty( $x['trig'] ); } ) ) : 0;
	$tr = function_exists( 'mxtr_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . " WHERE user_id=%d AND art IN ('traum','klar')", $uid ) ) : 0;
	$jo = function_exists( 'mxco_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d', $uid ) ) : 0;
	$ka = 0; $sm = 0; foreach ( mxtg_daten( $uid ) as $e ) { if ( ! empty( $e['k'] ) ) { $ka++; } if ( ! empty( $e['c'] ) ) { $sm++; } }
	$z = array(); if ( $lb ) { $z[] = '📓 Logbuch: <strong>' . $lb . '</strong> Tage'; } if ( $tr ) { $z[] = '🌙 Träume: <strong>' . $tr . '</strong> Einträge'; } if ( $jo ) { $z[] = '📅 Wochen-Journal: <strong>' . $jo . '</strong> Einträge'; } if ( $sm ) { $z[] = '🙂 Stimmung: <strong>' . $sm . '</strong> Tage'; } if ( $ka ) { $z[] = '🔮 Tageskarten: <strong>' . $ka . '</strong>'; }
	if ( $z ) { $h .= '<li><b>Eingetragen</b>' . implode( '<br>', $z ) . '</li>'; }
	return $h . '</ul></div>';
}
// Mein Fortschritt, Reiter „Heute“: was heute geübt und eingetragen wurde, Satz zum Tag, Vergleich mit gestern
function mxtg_heute_plus_html( $uid ) {
	global $wpdb; $heute = mxtg_heute(); $gestern = gmdate( 'Y-m-d', strtotime( $heute . ' 12:00:00 UTC' ) - DAY_IN_SECONDS );
	$z = array(); $sh = 0; $sg = 0;
	if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_summen' ) ) {
		foreach ( array( 'reality' => array( '👁', 'Reality Checks', '' ), 'bewusst' => array( '🌟', 'Bewusste Momente', '' ), 'dankbarkeit' => array( '🙏', 'Dankbarkeit', '' ), 'meditation' => array( '🧘', 'Meditation', ' Min.' ), 'atem' => array( '🌬', 'Atemübung', ' Min.' ) ) as $sl => $x ) {
			if ( ! mxz_c( $sl ) ) { continue; }
			$m = mxz_summen( $uid, $sl, 'a', $gestern ); $n = (int) ( $m[ $heute ] ?? 0 ); $g = (int) ( $m[ $gestern ] ?? 0 ); $sh += $n; $sg += $g;
			$z[] = $x[0] . ' ' . $x[1] . ': <strong>' . $n . $x[2] . '</strong>';
		}
	}
	$h = '<div class="mxk-card mxa-ber-sec"><h3>Heute geübt</h3>' . ( $z ? '<p style="margin:0;line-height:1.9">' . implode( '<br>', $z ) . '</p>' : '<p>Noch nichts geübt.</p>' );
	if ( $sh > 0 || $sg > 0 ) {
		$h .= '<p class="mxk-small" style="margin:10px 0 0">' . ( $sh > $sg ? '⬆️ Mehr als gestern' : ( $sh < $sg ? '⬇️ Etwas weniger als gestern' : '➡️ So viel wie gestern' ) ) . '.</p>';
	}
	$h .= '</div>';
	$lb = function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array(); $lb = isset( $lb[ $heute ] ) && ( ! empty( $lb[ $heute ]['tx'] ) || ! empty( $lb[ $heute ]['f'] ) || ! empty( $lb[ $heute ]['trig'] ) );
	$tr = function_exists( 'mxtr_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . " WHERE user_id=%d AND tag=%s AND art IN ('traum','klar')", $uid, $heute ) ) : 0;
	$jo = function_exists( 'mxco_t' ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) ) : 0;
	$ein = array( ( $lb ? '✅' : '⚪' ) . ' Logbuch', ( $tr ? '✅' : '⚪' ) . ' Traumtagebuch', ( $jo ? '✅' : '⚪' ) . ' Wochen-Journal' );
	$h .= '<div class="mxk-card mxa-ber-sec"><h3>Heute eingetragen</h3><p style="margin:0;line-height:1.9">' . implode( '<br>', $ein ) . '</p></div>';
	$serie = (int) mxtg_serie( $uid ); $akt = ! empty( mxtg_aktive_tage( $uid, $heute )[ $heute ] );
	if ( $akt ) { $satz = $serie >= 2 ? '🔥 Heute zum ' . $serie . '. Tag in Folge aktiv. Schön, dass du dranbleibst!' : '🌱 Heute hast du etwas für dich getan. Das ist ein guter Anfang!'; }
	else { $satz = $serie >= 1 ? '💜 Heute ist noch nichts eingetragen. Schon ein kleiner Schritt hält deine Serie von ' . $serie . ' ' . ( 1 === $serie ? 'Tag' : 'Tagen' ) . ' am Leben.' : '💜 Heute ist noch nichts eingetragen. Ein kleiner Schritt reicht, zum Beispiel ein bewusster Moment.'; }
	return '<div class="mxk-card mxa-ber-sec"><h3>Dein Tag</h3><p style="margin:0">' . esc_html( $satz ) . '</p></div>' . $h;
}
function mxtg_fortschritt_html( $uid ) {
	$bz = isset( $_GET['bz'] ) ? sanitize_key( wp_unslash( $_GET['bz'] ) ) : 'heute'; if ( ! in_array( $bz, array( 'heute', '7', 'alle' ), true ) ) { $bz = 'heute'; }
	$tabs = array( 'heute' => 'Heute', '7' => 'Letzte 7 Tage', 'alle' => 'Insgesamt' ); $h = mxtg_css() . '<div class="mxtg-tabs" id="mxtg-tabs">';
	foreach ( $tabs as $k => $nm ) { $h .= '<a data-p="' . esc_attr( $k ) . '" class="' . ( $k === $bz ? 'on' : '' ) . '" href="' . esc_url( mxco_url( array( 'ansicht' => 'bereich', 'k' => 'stat', 'bz' => $k ) ) ) . '">' . esc_html( $nm ) . '</a>'; }
	$h .= '</div>';
	$d = mxtg_daten( $uid ); $c = $d[ mxtg_heute() ]['c'] ?? array(); $st = mxtg_stimmungen(); $z = array();
	foreach ( mxtg_slots() as $k => $x ) { $z[] = $x[1] . ' ' . ( isset( $c[ $k ] ) ? $st[ max( 1, min( 5, (int) $c[ $k ]['s'] ) ) ][0] : '–' ); }
	$heute = mxtg_ring_html( $uid, false )
		. '<div class="mxk-card mxa-ber-sec"><h3>Wie es dir heute geht</h3><p style="font-size:20px;margin:0 0 6px">' . implode( ' &nbsp; ', $z ) . '</p></div>';
	$kein = function ( $x ) { $x = preg_replace( '#<a [^>]*class="mxk-btn[^>]*>.*?</a>#s', '', $x ); $x = preg_replace( '#<p[^>]*>\s*<a [^>]*>Übung eintragen</a>\s*</p>#s', '', $x ); return preg_replace( '#<a [^>]*>(.*?)</a>#s', '$1', $x ); };
	$heute = $kein( $heute ) . mxtg_heute_plus_html( $uid ) . ( function_exists( 'mxbo_fortschritt_html' ) ? mxbo_fortschritt_html( $uid, 'heute' ) : '' );
	$pane = array( 'heute' => $heute, '7' => $kein( mxtg_auswertung_html( $uid ) ) . ( function_exists( 'mxbo_fortschritt_html' ) ? mxbo_fortschritt_html( $uid, '7' ) : '' ), 'alle' => $kein( mxtg_gesamt_html( $uid ) ) . ( function_exists( 'mxbo_fortschritt_html' ) ? mxbo_fortschritt_html( $uid, 'alle' ) : '' ) );
	foreach ( $pane as $k => $inh ) { $h .= '<div class="mxtg-pane" data-p="' . esc_attr( $k ) . '" style="display:' . ( $k === $bz ? 'block' : 'none' ) . '">' . $inh . '</div>'; }
	$h .= '<script>(function(){var t=document.getElementById("mxtg-tabs");if(!t)return;t.addEventListener("click",function(e){var a=e.target.closest("a[data-p]");if(!a)return;e.preventDefault();var p=a.getAttribute("data-p");t.querySelectorAll("a").forEach(function(x){x.classList.toggle("on",x===a)});document.querySelectorAll(".mxtg-pane").forEach(function(x){x.style.display=x.getAttribute("data-p")===p?"block":"none"})})})();</script>';
	return $h;
}
