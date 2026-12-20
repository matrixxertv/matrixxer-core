<?php
/**
 * Matrixxer Core: Medialität (Funktionen mxme_, Oberfläche mxme-). BaseCamp, für alle Mitglieder.
 * Aufruf: /community/?ansicht=medial (eigener Planet im Orbit der Startseite).
 *
 * Aufbau wie Selbsterkenntnis, Logbuch und Nachtlabor: links die Erklärkachel, rechts die breite Karte „Fundament“ und vier Bild-Karten in 2×2,
 * darunter „Im Überblick“ als kompakte Kacheln (Trefferquote, Mein Weg, Verlauf, Journal). Alles öffnet als Karte, keine Unterseiten.
 * In der Erklärkachel steht seit 1.519.0 „Meine Erfolge“ (bis zu fünf Highlights aus den eigenen Einträgen; am Desktop offen, am Handy zugeklappt).
 * Inhalte (zehn Lernbereiche, Übungen von leicht nach schwer, Zielbilder): data/medialitaet.php.
 *
 * Daten je Person (user_meta, beginnen mit mx und werden deshalb beim Löschen des Kontos mitgelöscht):
 *   mxme_e  Einträge: id, ts, d (Tag), b (Lernbereich), u (Nummer der Übung), r (j, t, n), x von n (Treffer), t (Notiz), z (Zielbild)
 *   mxme_z  offenes Zielbild (Zielbild, Ziel von morgen), mxme_w offenes Bild der Woche
 * Die Nummer einer Übung ist ihr Platz in data/medialitaet.php: neue Übungen deshalb immer hinten anfügen, nie dazwischen.
 */
defined( 'ABSPATH' ) || exit;

function mxme_daten() { static $d = null; if ( null === $d ) { $f = dirname( __DIR__ ) . '/data/medialitaet.php'; $d = file_exists( $f ) ? (array) require $f : array( 'karten' => array(), 'bereiche' => array(), 'ziele' => array() ); } return $d; }
function mxme_ok() { return is_user_logged_in(); }
// Rotes „NEU“ am Planeten: für alle bis einschließlich 4. Dezember 2026 (zwei Wochen nach dem Start), egal ob der Bereich schon geöffnet wurde.
// Es steht links oben am Planeten, der grüne Haken rechts oben bleibt daneben sichtbar (seit 1.516.2; vorher verschwand es nach dem ersten Öffnen).
function mxme_neu( $uid = 0 ) { return wp_date( 'Y-m-d' ) <= '2026-12-04'; }
function mxme_url( $a = array() ) { return function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'medial' ) + $a ) : home_url( '/community/?ansicht=medial' ); }
function mxme_tag( $uid, $ts = null ) {
	if ( null === $ts && function_exists( 'mxco_heute' ) ) { return (string) mxco_heute( $uid ); }
	return wp_date( 'Y-m-d', $ts );
}
function mxme_liste( $uid ) { $l = get_user_meta( $uid, 'mxme_e', true ); return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array(); }
function mxme_uebung( $b, $u ) { $d = mxme_daten(); return $d['bereiche'][ $b ]['ue'][ (int) $u ] ?? null; }
// Zufallswert einer Übung mit Werkzeug: 1 durch Anzahl der Möglichkeiten (sonst 0)
function mxme_chance( $ue ) { $o = is_array( $ue ) && isset( $ue[3]['o'] ) ? count( (array) $ue[3]['o'] ) : 0; return $o > 0 ? 1 / $o : 0; }
function mxme_heute_ok( $uid ) { $h = mxme_tag( $uid ); foreach ( mxme_liste( $uid ) as $e ) { if ( ( $e['d'] ?? '' ) === $h ) { return true; } } return false; }

// Stand für die Seite: je Lernbereich, wie oft welche Übung gemacht wurde, Treffer und Zufallswert, dazu „heute geübt“
function mxme_stand( $uid ) {
	$d = mxme_daten(); $h = mxme_tag( $uid ); $o = array( 'heute' => 0, 'n' => 0, 'b' => array(), 'w' => array() );
	foreach ( $d['bereiche'] as $k => $x ) { $o['b'][ $k ] = array( 'm' => array(), 'h' => 0, 'j' => 0, 't' => 0, 'nn' => 0 ); }
	foreach ( mxme_liste( $uid ) as $e ) {
		$b = (string) ( $e['b'] ?? '' ); $u = (int) ( $e['u'] ?? -1 ); if ( ! isset( $o['b'][ $b ] ) ) { continue; }
		$o['n']++; $o['b'][ $b ]['m'][ $u ] = (int) ( $o['b'][ $b ]['m'][ $u ] ?? 0 ) + 1;
		if ( ( $e['d'] ?? '' ) === $h ) { $o['heute'] = 1; $o['b'][ $b ]['h'] = 1; }
		$n = (int) ( $e['n'] ?? 0 );
		if ( $n > 0 ) {
			$kk = $b . ':' . $u; $p = mxme_chance( mxme_uebung( $b, $u ) );
			if ( ! isset( $o['w'][ $kk ] ) ) { $o['w'][ $kk ] = array( 0, 0, 0 ); }
			$o['w'][ $kk ][0] += (int) ( $e['x'] ?? 0 ); $o['w'][ $kk ][1] += $n; $o['w'][ $kk ][2] += $n * $p;
		} else {
			$r = (string) ( $e['r'] ?? '' ); if ( 'j' === $r ) { $o['b'][ $b ]['j']++; } elseif ( 't' === $r ) { $o['b'][ $b ]['t']++; } elseif ( 'n' === $r ) { $o['b'][ $b ]['nn']++; }
		}
	}
	foreach ( $o['w'] as $kk => $w ) { $o['w'][ $kk ][2] = round( $w[2], 1 ); }
	foreach ( $o['b'] as $k => $x ) { $o['b'][ $k ]['m'] = (object) $x['m']; }
	return $o;
}
// Die jüngsten Einträge für Verlauf und Journal (neueste zuerst)
function mxme_verlauf( $uid, $max = 400 ) { return array_slice( array_reverse( mxme_liste( $uid ) ), 0, $max ); }

// Bild der Woche: für alle dasselbe verdeckte Bild, aufgedeckt wird am Sonntag (oder später)
function mxme_woche_key( $ts = null ) { return wp_date( 'o-\WW', $ts ); }
function mxme_woche_ziel( $wk ) { $z = mxme_daten()['ziele']; if ( ! $z ) { return array( '', '' ); } $salz = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'mxme'; return $z[ abs( crc32( $salz . '|' . $wk ) ) % count( $z ) ]; }
function mxme_zufall_ziel() { $z = mxme_daten()['ziele']; return $z ? random_int( 0, count( $z ) - 1 ) : 0; }
// Offene Ziele für die Seite, ohne das Bild selbst (das kommt erst beim Aufdecken)
function mxme_offen( $uid ) {
	$h = mxme_tag( $uid ); $o = array( 'z' => null, 'w' => null );
	$p = get_user_meta( $uid, 'mxme_z', true );
	if ( is_array( $p ) && isset( $p['b'] ) ) {
		$auf = ! empty( $p['auf'] ); $darf = 'morgen' !== ( $p['mo'] ?? '' ) || (string) ( $p['d'] ?? '' ) < $h;
		$o['z'] = array( 'b' => (string) $p['b'], 'u' => (int) ( $p['u'] ?? 0 ), 'mo' => (string) ( $p['mo'] ?? 'ziel' ), 'd' => (string) ( $p['d'] ?? '' ), 't' => (string) ( $p['t'] ?? '' ), 'darf' => $darf ? 1 : 0, 'bild' => $auf ? mxme_daten()['ziele'][ (int) $p['z'] ] ?? null : null );
	}
	$w = get_user_meta( $uid, 'mxme_w', true ); $wk = mxme_woche_key();
	if ( is_array( $w ) && isset( $w['w'] ) ) {
		$auf = ! empty( $w['auf'] ); $darf = (string) $w['w'] < $wk || 7 === (int) wp_date( 'N' );
		$o['w'] = array( 'w' => (string) $w['w'], 't' => (string) ( $w['t'] ?? '' ), 'darf' => $darf ? 1 : 0, 'bild' => $auf ? mxme_woche_ziel( (string) $w['w'] ) : null );
	}
	return $o;
}
function mxme_text( $k, $n ) { return mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, $n ); }
function mxme_antwort( $uid, $mehr = array() ) { wp_send_json_success( $mehr + array( 'st' => mxme_stand( $uid ), 'li' => mxme_verlauf( $uid ), 'of' => mxme_offen( $uid ) ) ); }

add_action( 'wp_ajax_mxme', function () {
	check_ajax_referer( 'mxme', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$op = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) ); $d = mxme_daten(); $l = mxme_liste( $uid ); $h = mxme_tag( $uid );
	$b = sanitize_key( wp_unslash( $_POST['b'] ?? '' ) ); $u = (int) ( $_POST['u'] ?? -1 );
	$r = sanitize_key( wp_unslash( $_POST['r'] ?? '' ) ); if ( ! in_array( $r, array( 'j', 't', 'n' ), true ) ) { $r = ''; }
	if ( 'zu' === $op ) { update_user_meta( $uid, 'mxme_zu', empty( $_POST['v'] ) ? 0 : 1 ); mxme_antwort( $uid ); } // Erklärkachel am Handy: zugeklappt merken (seit 1.965.0)
	if ( 'save' === $op ) {
		$ue = mxme_uebung( $b, $u ); if ( ! $ue ) { wp_send_json_error( 'Diese Übung gibt es nicht.' ); }
		$e = array( 'id' => 1, 'ts' => time(), 'd' => $h, 'b' => $b, 'u' => $u, 'r' => $r, 't' => mxme_text( 't', 1500 ) );
		foreach ( $l as $x ) { $e['id'] = max( $e['id'], (int) ( $x['id'] ?? 0 ) + 1 ); }
		$mo = (string) ( $ue[3]['m'] ?? '' );
		if ( in_array( $mo, array( 'rate', 'will', 'send' ), true ) ) {
			$n = max( 0, min( 500, (int) ( $_POST['nn'] ?? 0 ) ) ); $x = max( 0, min( $n, (int) ( $_POST['x'] ?? 0 ) ) );
			if ( $n < 1 ) { wp_send_json_error( 'Mach zuerst mindestens eine Runde.' ); }
			$e['x'] = $x; $e['n'] = $n; $e['r'] = '';
		} elseif ( in_array( $mo, array( 'ziel', 'morgen' ), true ) ) {
			$p = get_user_meta( $uid, 'mxme_z', true );
			if ( ! is_array( $p ) || empty( $p['auf'] ) || ( $p['b'] ?? '' ) !== $b || (int) ( $p['u'] ?? -1 ) !== $u ) { wp_send_json_error( 'Decke zuerst das Zielbild auf.' ); }
			$z = $d['ziele'][ (int) $p['z'] ] ?? array( '', '' ); $e['z'] = trim( $z[0] . ' ' . $z[1] ); $e['t'] = (string) ( $p['t'] ?? '' ); delete_user_meta( $uid, 'mxme_z' );
		} elseif ( 'woche' === $mo ) {
			$w = get_user_meta( $uid, 'mxme_w', true );
			if ( ! is_array( $w ) || empty( $w['auf'] ) ) { wp_send_json_error( 'Decke zuerst das Bild der Woche auf.' ); }
			$z = mxme_woche_ziel( (string) $w['w'] ); $e['z'] = trim( $z[0] . ' ' . $z[1] ); $e['t'] = (string) ( $w['t'] ?? '' ); delete_user_meta( $uid, 'mxme_w' );
		}
		if ( '' === $e['r'] && empty( $e['n'] ) && '' === $e['t'] ) { wp_send_json_error( 'Wähle aus, ob es geklappt hat, oder schreibe eine Notiz.' ); }
		$l[] = $e; update_user_meta( $uid, 'mxme_e', array_slice( $l, -3000 ) ); mxme_antwort( $uid, array( 'neu' => $e['id'] ) );
	}
	if ( 'edit' === $op || 'del' === $op ) {
		$id = (int) ( $_POST['id'] ?? 0 ); $ok = false;
		foreach ( $l as $i => $x ) {
			if ( (int) ( $x['id'] ?? 0 ) !== $id ) { continue; } $ok = true;
			if ( 'del' === $op ) { unset( $l[ $i ] ); } else { $l[ $i ]['t'] = mxme_text( 't', 1500 ); if ( empty( $x['n'] ) ) { $l[ $i ]['r'] = $r; } }
		}
		if ( ! $ok ) { wp_send_json_error( 'Der Eintrag wurde nicht gefunden.' ); }
		update_user_meta( $uid, 'mxme_e', array_values( $l ) ); mxme_antwort( $uid );
	}
	// Zielbild und Ziel von morgen: erst der Eindruck, dann das Bild
	if ( 'zielneu' === $op ) {
		$ue = mxme_uebung( $b, $u ); $mo = (string) ( $ue[3]['m'] ?? '' ); if ( ! in_array( $mo, array( 'ziel', 'morgen' ), true ) ) { wp_send_json_error( 'Diese Übung hat kein Zielbild.' ); }
		$t = mxme_text( 't', 1500 ); if ( '' === $t ) { wp_send_json_error( 'Schreibe zuerst deinen Eindruck auf.' ); }
		update_user_meta( $uid, 'mxme_z', array( 'b' => $b, 'u' => $u, 'mo' => $mo, 'd' => $h, 't' => $t, 'z' => mxme_zufall_ziel(), 'auf' => 'ziel' === $mo ? 1 : 0 ) ); mxme_antwort( $uid );
	}
	if ( 'zielauf' === $op ) {
		$p = get_user_meta( $uid, 'mxme_z', true ); if ( ! is_array( $p ) ) { wp_send_json_error( 'Es gibt kein offenes Zielbild.' ); }
		if ( 'morgen' === ( $p['mo'] ?? '' ) && (string) ( $p['d'] ?? '' ) >= $h ) { wp_send_json_error( 'Das Bild wird erst morgen gezogen.' ); }
		if ( empty( $p['auf'] ) ) { $p['z'] = mxme_zufall_ziel(); $p['auf'] = 1; update_user_meta( $uid, 'mxme_z', $p ); } // „Ziel von morgen“: das Bild entsteht erst jetzt
		mxme_antwort( $uid );
	}
	if ( 'zielweg' === $op ) { delete_user_meta( $uid, 'mxme_z' ); mxme_antwort( $uid ); }
	// Bild der Woche
	if ( 'wochet' === $op ) {
		$t = mxme_text( 't', 1500 ); if ( '' === $t ) { wp_send_json_error( 'Schreibe zuerst deinen Eindruck auf.' ); }
		$w = get_user_meta( $uid, 'mxme_w', true ); if ( is_array( $w ) && ! empty( $w['auf'] ) ) { wp_send_json_error( 'Das Bild ist schon aufgedeckt.' ); }
		update_user_meta( $uid, 'mxme_w', array( 'w' => is_array( $w ) && isset( $w['w'] ) ? (string) $w['w'] : mxme_woche_key(), 't' => $t, 'auf' => 0 ) ); mxme_antwort( $uid );
	}
	if ( 'wocheauf' === $op ) {
		$w = get_user_meta( $uid, 'mxme_w', true ); if ( ! is_array( $w ) || ! isset( $w['w'] ) ) { wp_send_json_error( 'Schreibe zuerst deinen Eindruck auf.' ); }
		if ( ! ( (string) $w['w'] < mxme_woche_key() || 7 === (int) wp_date( 'N' ) ) ) { wp_send_json_error( 'Das Bild der Woche wird am Sonntag aufgedeckt.' ); }
		$w['auf'] = 1; update_user_meta( $uid, 'mxme_w', $w ); mxme_antwort( $uid );
	}
	wp_send_json_error( 'Das hat nicht geklappt.' );
} );

// Bilder der fünf Karten (gezeichnet, ohne Dateien): Fundament in Bernstein, die vier Lernkarten in Smaragd
function mxme_szenen() {
	$st = function ( $p ) { $o = ''; foreach ( $p as $q ) { $o .= '<path transform="translate(' . $q[0] . ' ' . $q[1] . ') scale(' . $q[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff" opacity="' . ( $q[3] ?? '.85' ) . '"/>'; } return $o; };
	$k = function ( $c1, $c2 ) { return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs><rect width="400" height="240" fill="url(#a)"/>'; };
	$o = array();
	$o['fund'] = $k( '#3a2a08', '#b8860b' ) . '<circle cx="200" cy="120" r="96" fill="#ffe9a8" opacity=".14"/><circle cx="200" cy="120" r="64" fill="#ffe9a8" opacity=".18"/><path d="M96 120q104-78 208 0-104 78-208 0z" fill="#fff6d8"/><circle cx="200" cy="120" r="34" fill="#b8860b"/><circle cx="200" cy="120" r="15" fill="#2a1c00"/><circle cx="209" cy="111" r="6" fill="#fff"/><g stroke="#ffe9a8" stroke-width="5" stroke-linecap="round"><path d="M200 26v20M146 40l8 18M254 40l-8 18"/></g>' . $st( array( array( 60, 54, 1.1 ), array( 344, 60, .9 ), array( 330, 190, .7, '.7' ), array( 70, 188, .8, '.7' ) ) ) . '</svg>';
	$o['sehen'] = $k( '#3a2a08', '#b8860b' ) . '<circle cx="200" cy="104" r="62" fill="#fff6d8" opacity=".2"/><circle cx="200" cy="104" r="42" fill="#fff6d8" opacity=".9"/><path d="M168 104q32-26 64 0-32 26-64 0z" fill="#7a5a12"/><circle cx="200" cy="104" r="9" fill="#fff6d8"/><path d="M0 214q100-52 200-20t200-28v74H0z" fill="#7a5a12"/><path d="M0 232q120-30 240-10t160-12v30H0z" fill="#3a2a08"/>' . $st( array( array( 70, 48, 1.2 ), array( 330, 44, 1 ), array( 300, 120, .7, '.7' ), array( 104, 130, .6, '.7' ) ) ) . '</svg>';
	$o['fuehlen'] = $k( '#3a2a08', '#b8860b' ) . '<circle cx="200" cy="112" r="70" fill="#fff6d8" opacity=".16"/><circle cx="200" cy="112" r="44" fill="#fff6d8" opacity=".3"/><circle cx="200" cy="112" r="22" fill="#fff6d8"/><path d="M92 220q-8-70 44-104l22 14q-30 36-22 90z" fill="#fff6d8"/><path d="M308 220q8-70-44-104l-22 14q30 36 22 90z" fill="#fff6d8"/>' . $st( array( array( 200, 36, 1 ), array( 124, 60, .7, '.7' ), array( 280, 62, .8, '.8' ) ) ) . '</svg>';
	$o['verb'] = $k( '#3a2a08', '#b8860b' ) . '<circle cx="104" cy="118" r="38" fill="#fff6d8"/><path d="M52 240q0-62 52-62t52 62z" fill="#fff6d8"/><circle cx="296" cy="118" r="38" fill="#fff6d8"/><path d="M244 240q0-62 52-62t52 62z" fill="#fff6d8"/><g fill="none" stroke="#fff6d8" stroke-width="6" stroke-linecap="round"><path d="M152 96q48-44 96 0"/><path d="M160 74q40-36 80 0" opacity=".7"/><path d="M168 52q32-28 64 0" opacity=".45"/></g>' . $st( array( array( 200, 150, 1.1 ), array( 60, 44, .7, '.7' ), array( 340, 44, .7, '.7' ) ) ) . '</svg>';
	$o['geist'] = $k( '#3a2a08', '#b8860b' ) . '<ellipse cx="200" cy="196" rx="120" ry="16" fill="#3a2a08" opacity=".55"/><path d="M200 186V112" stroke="#fff6d8" stroke-width="5"/><path d="M110 112l90-34 90 34-90 26z" fill="#fff6d8"/><path d="M200 78v60l90-26z" fill="#f0dca0"/><g fill="none" stroke="#fff6d8" stroke-width="5" stroke-linecap="round"><path d="M92 86q-26 30 0 60"/><path d="M308 86q26 30 0 60"/></g>' . $st( array( array( 200, 40, 1.2 ), array( 76, 44, .7, '.7' ), array( 330, 50, .8, '.8' ) ) ) . '</svg>';
	return $o;
}
function mxme_klicks() { return array( 'mxme-bk', 'mxme-ut', 'mxme-ht', 'mxme-ul', 'mxme-btn', 'mxme-b2', 'mxme-x', 'mxme-zur', 'mxme-opt', 'mxme-r', 'mxme-ve', 'mxme-kp' ); }
function mxme_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$bild = ''; foreach ( mxme_szenen() as $k => $svg ) { $bild .= '.mxme .bg-' . $k . ' .mxme-pi{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}'; }
	$css = '.mxme{--gr:#1f8a63;--grd:#0f5a3f;--am:#b8860b;--bl:#3d6f9e;max-width:1180px;margin:0 auto;color:#14112b;font-size:15px;line-height:1.45}.mxme *{box-sizing:border-box}'
	. '.mxme button,.mxme-sh button{text-transform:none;letter-spacing:0;box-shadow:none;line-height:1.3;font-weight:inherit}.mxme-ek h2,.mxme-ra>h3,.mxme-kh b{color:#fff!important}'
	. '.mxme-top{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin:0 0 12px}'
	. '.mxme-ek{position:relative;display:flex;flex-direction:column;gap:10px;padding:16px;border-radius:20px;background:linear-gradient(135deg,#5b3fe0,#2a1670);color:#fff}'
	. '.mxme-ek .mxme-kp{position:absolute;top:12px;right:12px;display:grid;place-items:center;width:38px;height:38px;margin:0;padding:0;border:0;border-radius:50%;background:linear-gradient(180deg,#eed48a,#c9a24a);color:#1a1405;font-size:15px;line-height:1;cursor:pointer}.mxme-ek.zu>p:not(.ut),.mxme-ek.zu>ul{display:none}@media(min-width:1000px){.mxme-ek .mxme-kp{display:none}}'
	. '.mxme-ek h2{margin:0;font-size:22px;line-height:1.15;color:#fff;white-space:nowrap;text-align:left}.mxme-ek .ut{margin:-6px 0 0;font-size:13.5px;color:#d9ccff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:left}.mxme-ek p{margin:0;font-size:14px;color:#efeaff}'
	. '.mxme-ek ul{margin:0;padding:0;list-style:none;display:grid;gap:6px}.mxme-ek li{display:flex;gap:8px;font-size:13.5px;color:#efeaff}.mxme-ek li i{font-style:normal}'
	. '.mxme button.mxme-ht{display:flex;align-items:center;gap:10px;width:100%;margin:auto 0 0;padding:10px 12px;border:0;border-radius:14px;background:#fff;color:#2a1670;text-align:left;cursor:pointer;font:inherit}.mxme-ht i{font-style:normal;font-size:22px}.mxme-ht span{flex:1;min-width:0}.mxme-ht small{display:block;font-size:11.5px;font-weight:700;color:#6a5fb0}.mxme-ht b{display:block;font-size:14.5px;color:#2a1670;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxme-ht em{font-style:normal;font-size:20px;font-weight:800;color:#2a1670}.mxme-erf{margin:4px 0 0;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.3);color:#fff}.mxme-erf summary{display:flex;align-items:center;justify-content:space-between;gap:8px;box-sizing:border-box;min-height:44px;padding:10px 12px;cursor:pointer;list-style:none;border-radius:14px}.mxme-erf summary::-webkit-details-marker{display:none}.mxme-erf summary:focus-visible{outline:2px solid #fff;outline-offset:2px}.mxme-erf summary b{font-size:14.5px;color:#fff}.mxme-erf summary small{font-size:12px;color:#d9ccff;white-space:nowrap}.mxme-erf summary small:after{content:" ▾"}.mxme-erf[open] summary small:after{content:" ▴"}.mxme-erf .in{display:grid;gap:10px;padding:0 12px 12px}.mxme-erf .er{display:flex;gap:9px;align-items:flex-start;font-size:13.5px;line-height:1.35;color:#fff}.mxme-erf .er i{flex:none;font-style:normal;font-size:17px;line-height:1.25}.mxme-erf .er span{min-width:0;overflow-wrap:anywhere}.mxme-erf .er b{display:block;font-size:12px;font-weight:700;color:#d9ccff}.mxme-erf .le{font-size:13.5px;color:#efeaff}@media(min-width:700px){.mxme-erf summary{pointer-events:none;cursor:default}.mxme-erf summary small:after,.mxme-erf[open] summary small:after{content:""}}'
	. '.mxme-re{display:grid;gap:12px;min-width:0}'
	. '.mxme-ra{border:2px solid var(--rc);border-radius:20px;overflow:hidden;background:#fff}.mxme-ra>h3{margin:0;padding:8px 14px;background:var(--rc);color:#fff;font-size:15px;font-weight:800;line-height:1.2}.mxme-ra>div{padding:10px}'
	. '.mxme-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:1fr;gap:10px}'
	. '.mxme button.mxme-bk{position:relative;display:flex;flex-direction:column;align-items:stretch;min-width:0;margin:0;padding:0 0 10px;border:2px solid var(--tc);border-radius:16px;overflow:hidden;background:linear-gradient(to right,color-mix(in srgb,var(--tc) 30%,#fff) var(--p,0%),color-mix(in srgb,var(--tc) 8%,#fff) var(--p,0%));color:#14112b;text-align:left;cursor:pointer;font:inherit}'
	. '.mxme-bk .mxme-pi{display:block;height:88px;margin:0 0 8px;background-color:var(--tc);background-size:cover;background-position:center}.mxme-bk b{padding:0 10px;font-size:14.5px;line-height:1.2;color:#14112b}.mxme-bk small{padding:2px 10px 0;font-size:12px;line-height:1.3;color:#4a4663}.mxme-bk small.st{margin-top:auto;padding-top:6px;font-weight:800;color:var(--tcd)}'
	. '.mxme-bk .ok{position:absolute;top:8px;right:8px;display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#2e9e5b;color:#fff;font-size:14px;font-weight:800;box-shadow:0 0 0 2px #fff}'
	. '.mxme button.mxme-bk{width:100%}.mxme button.mxme-bk.breit{flex-direction:row;align-items:stretch;padding:0}.mxme-bk.breit b{padding-right:40px}.mxme-bk.breit .mxme-pi{flex:none;width:34%;height:auto;min-height:96px;margin:0}.mxme-bk.breit .tx{display:flex;flex-direction:column;flex:1;min-width:0;padding:10px 0}'
	. '.mxme-ug{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:1fr;gap:8px}'
	. '.mxme button.mxme-ut{display:grid;grid-template-columns:30px minmax(0,1fr);align-items:center;column-gap:10px;min-width:0;margin:0;padding:9px 12px;border:2px solid color-mix(in srgb,var(--rc) 40%,#fff);border-radius:14px;background:color-mix(in srgb,var(--rc) 7%,#fff);color:#14112b;text-align:left;cursor:pointer;font:inherit}.mxme-ut i{grid-row:1/span 2;font-style:normal;font-size:22px}.mxme-ut b{font-size:14px;line-height:1.2;color:#14112b}.mxme-ut small{font-size:12px;line-height:1.25;color:#4a4663}'
	. '.mxme-fuss{margin:10px 0 0;text-align:center;font-size:12.5px;color:#6a6585}'
	// Karte (Handy von unten, Desktop in der Mitte)
	. '.mxme-ov[hidden]{display:none!important}.mxme-ov{position:fixed;inset:0;z-index:2147482000;display:flex;align-items:flex-end;justify-content:center}.mxme-bg{position:absolute;inset:0;background:rgba(10,7,30,.6)}'
	. '.mxme-sh{position:relative;display:flex;flex-direction:column;width:100%;max-width:760px;max-height:calc(100vh - 30px);max-height:calc(100% - 14px);border-radius:22px 22px 0 0;overflow:hidden;background:#fff;color:#14112b;font-size:15px;line-height:1.45;animation:mxmes .22s ease-out}.mxme-sh *{box-sizing:border-box}@keyframes mxmes{from{transform:translateY(28px);opacity:.4}to{transform:none;opacity:1}}'
	. '.mxme-kh{display:flex;align-items:center;gap:8px;padding:10px 12px;background:var(--tc,#1f8a63);color:#fff}.mxme-kh b{flex:1;min-width:0;font-size:16.5px;line-height:1.2;color:#fff}'
	. '.mxme-sh button.mxme-x,.mxme-sh button.mxme-zur{flex:none;display:grid;place-items:center;width:40px;height:40px;margin:0;padding:0;border:0;border-radius:50%;background:rgba(255,255,255,.2);color:#fff;font-size:22px;line-height:1;cursor:pointer}'
	. '.mxme-kb{flex:1;overflow:auto;padding:14px 14px calc(env(safe-area-inset-bottom,0px) + 28px);-webkit-overflow-scrolling:touch}'
	. '.mxme-lb{margin:0 0 14px;border:2px solid color-mix(in srgb,var(--tc) 45%,#fff);border-radius:16px;overflow:hidden}.mxme-lb>h4{display:flex;align-items:center;gap:8px;margin:0;padding:9px 12px;background:color-mix(in srgb,var(--tc) 14%,#fff);font-size:15.5px;color:#14112b}.mxme-lb>h4 span{margin-left:auto;font-size:12.5px;font-weight:800;color:var(--tcd)}'
	. '.mxme-lb details{margin:0;padding:0 12px;border-bottom:1px solid color-mix(in srgb,var(--tc) 22%,#fff)}.mxme-lb summary{padding:9px 0;font-size:13.5px;font-weight:800;color:var(--tcd);cursor:pointer}.mxme-lb details p{margin:0 0 10px;font-size:14px}'
	. '.mxme-stu{margin:0;padding:8px 12px 2px;font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#6a6585}'
	. '.mxme-sh button.mxme-ul{display:flex;align-items:center;gap:10px;width:100%;min-height:48px;margin:0;padding:8px 12px;border:0;border-top:1px solid #eeecf5;border-radius:0;background:#fff;color:#14112b;text-align:left;cursor:pointer;font:inherit}.mxme-ul i{flex:none;display:grid;place-items:center;width:26px;height:26px;border-radius:50%;border:2px solid #cfcbe0;font-style:normal;font-size:12.5px;font-weight:800;color:#6a6585}.mxme-ul.ok i{border-color:#2e9e5b;background:#2e9e5b;color:#fff}.mxme-ul span{flex:1;min-width:0;font-size:14.5px;font-weight:700}.mxme-ul small{flex:none;font-size:12px;color:#6a6585}'
	. '.mxme-an{margin:0 0 12px;font-size:15.5px}.mxme-meta{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 12px}.mxme-meta span{padding:4px 10px;border-radius:999px;background:color-mix(in srgb,var(--tc) 12%,#fff);font-size:12.5px;font-weight:800;color:var(--tcd)}'
	. '.mxme-box{margin:0 0 12px;padding:12px;border:2px solid color-mix(in srgb,var(--tc) 40%,#fff);border-radius:16px;background:color-mix(in srgb,var(--tc) 6%,#fff)}.mxme-box h5{margin:0 0 8px;font-size:14px;color:#14112b}.mxme-box p{margin:0 0 8px;font-size:14px}'
	. '.mxme-sh button.mxme-btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;margin:0;padding:0 18px;border:0;border-radius:14px;background:var(--tc,#1f8a63);color:#fff;font:inherit;font-size:15px;font-weight:800;cursor:pointer}.mxme-sh button.mxme-btn.w{width:100%}.mxme-sh button.mxme-btn[disabled]{opacity:.5}'
	. '.mxme-sh button.mxme-b2{display:inline-flex;align-items:center;justify-content:center;min-height:42px;margin:0;padding:0 14px;border:2px solid color-mix(in srgb,var(--tc) 55%,#fff);border-radius:14px;background:#fff;color:var(--tcd,#0f5a3f);font:inherit;font-size:14px;font-weight:800;cursor:pointer}'
	. '.mxme-row{display:flex;flex-wrap:wrap;gap:8px}.mxme-row>*{flex:1 1 0;min-width:0}'
	. '.mxme-sh button.mxme-opt,.mxme-sh button.mxme-r{min-height:50px;margin:0;padding:6px 8px;border:2px solid color-mix(in srgb,var(--tc) 55%,#fff);border-radius:14px;background:#fff;color:#14112b;font:inherit;font-size:15px;font-weight:800;cursor:pointer}.mxme-sh button.mxme-r.on{background:var(--tc);border-color:var(--tc);color:#fff}'
	. '.mxme-gr{margin:0 0 10px;text-align:center}.mxme-gr b{display:block;font-size:34px;line-height:1.15;color:var(--tcd)}.mxme-gr small{display:block;font-size:13px;color:#4a4663}.mxme-zb{display:block;font-size:64px;line-height:1.1}'
	. '.mxme-sh textarea,.mxme-sh select,.mxme-sh input[type=search]{width:100%;margin:0;padding:10px 12px;border:2px solid #d9d5ea;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:15px}.mxme-sh textarea{min-height:92px;resize:vertical}.mxme-sh label{display:block;margin:0 0 5px;font-size:13px;font-weight:800;color:#3b3660}'
	. '.mxme-msg{min-height:20px;margin:8px 0 0;font-size:13.5px;font-weight:700;color:#b3261e}.mxme-msg.ok{color:#1f7a45}'
	. '.mxme-fl{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,1fr);gap:6px;margin:0 0 10px}'
	. '.mxme-sh button.mxme-ve{display:block;width:100%;margin:0 0 8px;padding:10px 12px;border:2px solid #e6e2f2;border-radius:14px;background:#fff;color:#14112b;text-align:left;cursor:pointer;font:inherit}.mxme-ve .k{display:flex;gap:8px;align-items:baseline;font-size:12px;color:#6a6585}.mxme-ve .k em{margin-left:auto;font-style:normal;font-weight:800;color:var(--tcd)}.mxme-ve b{display:block;font-size:14.5px}.mxme-ve p{margin:4px 0 0;font-size:13.5px;color:#3b3660;white-space:pre-wrap}'
	. '.mxme-vf{margin:-2px 0 10px;padding:12px;border:2px solid color-mix(in srgb,var(--tc) 40%,#fff);border-radius:14px;background:color-mix(in srgb,var(--tc) 6%,#fff)}'
	. '.mxme-q{display:grid;gap:8px}.mxme-qz{padding:10px 12px;border:2px solid #e6e2f2;border-radius:14px}.mxme-qz b{display:block;font-size:14.5px}.mxme-qz small{display:block;font-size:12px;color:#6a6585}.mxme-qz .z{display:flex;align-items:baseline;gap:8px;margin-top:4px;font-size:13.5px}.mxme-qz .z strong{font-size:20px;color:var(--tcd)}'
	. '.mxme-bar{height:10px;margin-top:6px;border-radius:5px;background:#eceaf4;overflow:hidden;position:relative}.mxme-bar i{display:block;height:100%;border-radius:5px;background:var(--tc)}.mxme-bar u{position:absolute;top:-2px;bottom:-2px;width:2px;background:#14112b}'
	. '.mxme-leer{margin:0;padding:16px;border-radius:14px;background:#f6f5fa;text-align:center;font-size:14px;color:#4a4663}'
	. 'html.mxme-lock,html.mxme-lock body{overflow:hidden!important}'
	. '@media(min-width:700px){.mxme-ov{align-items:center}.mxme-sh{border-radius:22px;max-height:calc(100vh - 60px)}.mxme-kb{padding-bottom:18px}}'
	. '@media(min-width:1000px){.mxme-top{grid-template-columns:minmax(0,34fr) minmax(0,66fr);align-items:stretch}.mxme-ek{padding:22px}.mxme-ek h2{font-size:26px}.mxme-bk .mxme-pi{height:150px}.mxme-bk.breit .mxme-pi{width:24%;height:auto}.mxme-bk b{font-size:16px;padding:0 12px}.mxme-bk small{font-size:12.5px;padding:2px 12px 0}.mxme-ug{grid-template-columns:repeat(4,minmax(0,1fr))}.mxme-sh.gross{max-width:980px}}';
	$css .= '@media(min-width:700px){html body #mxme .mxme-ug{grid-template-columns:repeat(3,minmax(0,1fr))!important}}@media(max-width:699px){html body #mxme .mxme-ug{grid-template-columns:repeat(2,minmax(0,1fr))!important}html body #mxme .mxme-ug>.mxme-ut:last-child:nth-child(odd){grid-column:1/-1}}';
	if ( function_exists( 'mxhs_guard' ) ) { $css = mxhs_guard( $css, mxme_klicks() ); }
	return '<style>' . $css . $bild . '</style>';
}

function mxme_html() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; } $d = mxme_daten();
	$be = array(); foreach ( $d['bereiche'] as $k => $x ) { $ue = array(); foreach ( $x['ue'] as $u ) { $ue[] = array( $u[0], $u[1], (int) $u[2], isset( $u[3] ) ? $u[3] : null ); } $be[] = array( 'k' => $k, 'n' => $x['n'], 'c' => $x['k'], 'i' => $x['i'], 'w' => $x['w'], 'ue' => $ue ); }
	$ka = array(); foreach ( $d['karten'] as $k => $x ) { $ka[] = array( 'k' => $k, 'n' => $x[0], 'u' => $x[1], 'f' => $x[2] ); }
	$cfg = array( 'n' => wp_create_nonce( 'mxme' ), 'u' => admin_url( 'admin-ajax.php' ), 'be' => $be, 'ka' => $ka, 'st' => mxme_stand( $uid ), 'li' => mxme_verlauf( $uid ), 'of' => mxme_offen( $uid ), 'zu' => (int) get_user_meta( $uid, 'mxme_zu', true ), 'talk' => function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'lesen' ) ) : '' );
	return mxme_css() . '<div class="mxme" id="mxme" data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '"><div id="mxme-seite"></div>'
		. ( function_exists( 'mxem_karte' ) ? mxem_karte( 'medial' ) : '' )
		. '<p class="mxme-fuss">🔒 Deine Einträge siehst nur du.</p></div>' . mxme_js();
}

// Im Skript steht kein „function“ am Zeilenanfang: das Plugin prüft Funktionsnamen in Spalte 0 und würde das Modul sonst überspringen.
// Im Skript steht außerdem kein HTML-Tag im Klartext (\x3C statt der spitzen Klammer, \x26 statt des Und-Zeichens): Filter auf dem Seiteninhalt wie die
// Überschriften-Anker (modules/74-ueberschriften-anker.php) verändern sonst Überschriften mitten im Skript, und die ganze Seite bleibt leer (Fehler in 1.514.0).
function mxme_js() {
	return '<script>' . <<<'JS'
(function(){
var W=document.getElementById("mxme");if(!W||W.getAttribute("data-js"))return;W.setAttribute("data-js","1");
var C=JSON.parse(W.getAttribute("data-c")),S=C.st,L=C.li,OF=C.of,seite=document.getElementById("mxme-seite"),ov=null,sicht=null,timer=null;
 function h(s){return String(s==null?"":s).replace(/\x26/g,"\x26amp;").replace(/\x3C/g,"\x26lt;").replace(/\x3E/g,"\x26gt;").replace(/\x22/g,"\x26quot;")}
 function B(k){for(var i=0;i< C.be.length;i++)if(C.be[i].k===k)return C.be[i];return null}
 function K(k){for(var i=0;i< C.ka.length;i++)if(C.ka[i].k===k)return C.ka[i];return null}
 function dunkel(f){return f==="#b8860b"?"#6b4e06":(f==="#3d6f9e"?"#234a70":"#0f5a3f")}
 function zufall(n){var a=new Uint32Array(1);(window.crypto||window.msCrypto).getRandomValues(a);return a[0]%n}
 function komma(x){return String(Math.round(x*10)/10).replace(".",",")}
 function gemacht(b){var m=S.b[b.k].m,n=0;for(var i=0;i< b.ue.length;i++)if(m[i])n++;return n}
 function naechste(b){var m=S.b[b.k].m;for(var i=0;i< b.ue.length;i++)if(!m[i])return i;return -1}
 function bereiche(k){return C.be.filter(function(b){return b.c===k})}
 function datum(d){var p=String(d).split("-");return p.length===3?p[2]+"."+p[1]+"."+p[0]:d}
// Übung des Tages: zuerst das Fundament der Reihe nach, danach wechselt der Lernbereich jeden Tag
 function heuteUe(){
  var f=bereiche("fund"),i,j;
  for(i=0;i< f.length;i++){j=naechste(f[i]);if(j>-1&&gemacht(f[i])<4)return[f[i],j]}
  var t=Math.floor(Date.now()/864e5),b=C.be[t%C.be.length];j=naechste(b);if(j<0)j=t%b.ue.length;return[b,j]
}
// Meine Erfolge (seit 1.519.0): bis zu fünf Highlights aus den eigenen Einträgen, in der freien Fläche der Erklärkachel. Am Desktop offen, am Handy zugeklappt.
// Bester Treffer (am weitesten über dem Zufallswert), Geübt (Übungen, Tage, längste Serie), Geschafft (Fundament, begonnene Lernbereiche),
// Letztes Erlebnis (jüngste eigene Notiz zu einem Treffer), Erstes Mal (der zuletzt neu begonnene Lernbereich). Ohne Einträge steht ein Satz.
 function erfolge(){
  var z=[],i,e,b,ue,bt=null,bw=0;
  for(i=0;i< L.length;i++){e=L[i];var n=+e.n||0,x=+e.x||0;if(n< 1||x< 1)continue;b=B(e.b);ue=b?b.ue[+e.u]:null;if(!ue)continue;var o=ue[3]&&ue[3].o?ue[3].o.length:0,er=o?n/o:0;if(x-er>bw){bw=x-er;bt=[x,n,ue[0],er]}}
  if(bt)z.push(["🎯","Bester Treffer",bt[0]+" von "+bt[1]+" bei „"+bt[2]+"“"+(bt[3]?" · Zufall wäre "+komma(bt[3]):"")]);
  var tg={},nt=0;for(i=0;i< L.length;i++){if(L[i].d&&!tg[L[i].d]){tg[L[i].d]=1;nt++}}
  var mx=0,lf=0,vor=0;Object.keys(tg).sort().forEach(function(d){var t=Math.round(Date.parse(d+"T12:00:00Z")/864e5);lf=(vor&&t===vor+1)?lf+1:1;if(lf>mx)mx=lf;vor=t});
  if(L.length)z.push(["💪","Geübt",L.length+(L.length===1?" Übung":" Übungen")+" an "+nt+(nt===1?" Tag":" Tagen")+(mx>1?" · längste Serie "+mx+" Tage":"")]);
  var fg=0,fa=0;bereiche("fund").forEach(function(q){fg+=gemacht(q);fa+=q.ue.length});var beg=C.be.filter(function(q){return gemacht(q)>0}).length;
  if(beg)z.push(["🏅","Geschafft",(fa&&fg>=fa?"Fundament abgeschlossen · ":(fg?"Fundament: "+fg+" von "+fa+" Übungen · ":""))+beg+" von "+C.be.length+" Lernbereichen begonnen"]);
  for(i=0;i< L.length;i++){e=L[i];var tx=String(e.t||"").replace(/\s+/g," ").trim();if(!tx||!(e.r==="j"||((+e.n||0)>0&&(+e.x||0)>0)))continue;b=B(e.b);ue=b?b.ue[+e.u]:null;z.push(["✨","Letztes Erlebnis","„"+(tx.length>110?tx.slice(0,107).replace(/\s+\S*$/,"")+" …":tx)+"“"+(ue?" · "+ue[0]:"")]);break}
  var da={},jf=null;for(i=L.length-1;i>=0;i--){e=L[i];if(e.b&&!da[e.b]&&B(e.b)){da[e.b]=1;jf=e}}
  if(jf){var dp=String(jf.d||"").split("-");z.push(["🌱","Erstes Mal","Erste Übung in „"+B(jf.b).n+"“"+(dp.length===3?" am "+dp[2]+"."+dp[1]+".":"")])}
  var breit=window.matchMedia&&window.matchMedia("(min-width:700px)").matches,inn="";
  if(!z.length)inn="\x3Cp class=\"le\">Hier sammeln sich deine Erfolge, sobald du die erste Übung festhältst.\x3C/p>";
  else z.forEach(function(q){inn+="\x3Cdiv class=\"er\">\x3Ci>"+q[0]+"\x3C/i>\x3Cspan>\x3Cb>"+h(q[1])+"\x3C/b>"+h(q[2])+"\x3C/span>\x3C/div>"});
  return "\x3Cdetails class=\"mxme-erf\""+(breit?" open":"")+">\x3Csummary"+(breit?" tabindex=\"-1\"":"")+">\x3Cb>🏆 Meine Erfolge\x3C/b>\x3Csmall>"+(z.length?z.length+(z.length===1?" Highlight":" Highlights"):"Noch leer")+"\x3C/small>\x3C/summary>\x3Cdiv class=\"in\">"+inn+"\x3C/div>\x3C/details>";
}
 function kachel(k,breit){
  var ka=K(k),bs=bereiche(k),g=0,a=0,he=0,nx="";
  bs.forEach(function(b){g+=gemacht(b);a+=b.ue.length;if(S.b[b.k].h)he=1;var j=naechste(b);if(!nx&&j>-1)nx=b.ue[j][0]});
  var st=g===0?"Noch nicht begonnen":(g>=a?"Alle "+a+" Übungen gemacht":g+" von "+a+" geübt"+(nx?" · weiter: "+nx:""));
  var tx="\x3Cb>"+h(ka.n)+"\x3C/b>\x3Csmall>"+h(ka.u)+"\x3C/small>\x3Csmall class=\"st\">"+h(st)+"\x3C/small>";
  return "\x3Cbutton type=\"button\" class=\"mxme-bk bg-"+k+(breit?" breit":"")+"\" data-k=\""+k+"\" style=\"--tc:"+ka.f+";--tcd:"+dunkel(ka.f)+";--p:"+Math.round(100*g/Math.max(1,a))+"%\">\x3Cspan class=\"mxme-pi\">\x3C/span>"+(breit?"\x3Cspan class=\"tx\">"+tx+"\x3C/span>":tx)+(he?"\x3Cspan class=\"ok\" title=\"Heute geübt\">✓\x3C/span>":"")+"\x3C/button>";
}
 function quoteKurz(){var x=0,n=0;for(var k in S.w){x+=S.w[k][0];n+=S.w[k][1]}return n?x+" von "+n+" Treffern":"Noch keine Runde"}
 function wegKurz(){var g=0,a=0;C.be.forEach(function(b){g+=gemacht(b);a+=b.ue.length});return g+" von "+a+" Übungen"}
 function zeichne(){
  var hu=heuteUe(),kl=!(window.matchMedia&&window.matchMedia("(min-width:1000px)").matches),zk=kl&&!!C.zu;
  seite.innerHTML="\x3Cdiv class=\"mxme-top\">\x3Cdiv class=\"mxme-ek"+(zk?" zu":"")+"\">"+(kl?"\x3Cbutton type=\"button\" class=\"mxme-kp\" aria-expanded=\""+(zk?"false":"true")+"\" aria-label=\""+(zk?"Aufklappen":"Zuklappen")+"\">"+(zk?"▼":"▲")+"\x3C/button>":"")+"\x3Ch2>✨ Medialität\x3C/h2>\x3Cp class=\"ut\">Deine feinen Sinne trainieren\x3C/p>"
  +"\x3Cp>Hellsehen, Hellfühlen, Telepathie und mehr lassen sich üben wie ein Muskel: kurz, regelmäßig und mit ehrlichem Mitschreiben.\x3C/p>"
  +"\x3Cul>\x3Cli>\x3Ci>1\x3C/i>\x3Cspan>Starte mit dem Fundament: Drittes Auge und Empfangszustand.\x3C/span>\x3C/li>\x3Cli>\x3Ci>2\x3C/i>\x3Cspan>Wähle danach frei. Jede Karte hat zwei Lernbereiche mit Übungen von leicht nach schwer.\x3C/span>\x3C/li>\x3Cli>\x3Ci>3\x3C/i>\x3Cspan>Halte nach jeder Übung fest, was war. Bei Treffer-Übungen zeigt dir die App den Zufallswert daneben.\x3C/span>\x3C/li>\x3C/ul>"
  +erfolge()
   +"\x3Cbutton type=\"button\" class=\"mxme-ht\" data-b=\""+hu[0].k+"\" data-u=\""+hu[1]+"\">\x3Ci>"+hu[0].i+"\x3C/i>\x3Cspan>\x3Csmall>"+(S.heute?"Heute schon geübt · noch eine?":"Deine Übung für heute")+"\x3C/small>\x3Cb>"+h(hu[0].ue[hu[1]][0])+"\x3C/b>\x3C/span>\x3Cem>›\x3C/em>\x3C/button>\x3C/div>"
  +"\x3Cdiv class=\"mxme-re\">\x3Cdiv class=\"mxme-ra\" style=\"--rc:#b8860b\">\x3Ch3>Fundament\x3C/h3>\x3Cdiv>"+kachel("fund",1)+"\x3C/div>\x3C/div>"
  +"\x3Cdiv class=\"mxme-ra\" style=\"--rc:#1f8a63\">\x3Ch3>Lernbereiche\x3C/h3>\x3Cdiv class=\"mxme-g\">"+kachel("sehen")+kachel("fuehlen")+kachel("verb")+kachel("geist")+"\x3C/div>\x3C/div>\x3C/div>\x3C/div>"
  +"\x3Cdiv class=\"mxme-ra\" style=\"--rc:#3d6f9e\">\x3Ch3>Im Überblick\x3C/h3>\x3Cdiv class=\"mxme-ug\">"
  +"\x3Cbutton type=\"button\" class=\"mxme-ut\" data-ue=\"quote\">\x3Ci>🎯\x3C/i>\x3Cb>Trefferquote\x3C/b>\x3Csmall>"+h(quoteKurz())+"\x3C/small>\x3C/button>"
  +"\x3Cbutton type=\"button\" class=\"mxme-ut\" data-ue=\"weg\">\x3Ci>🪜\x3C/i>\x3Cb>Mein Weg\x3C/b>\x3Csmall>"+h(wegKurz())+"\x3C/small>\x3C/button>"
  +"\x3Cbutton type=\"button\" class=\"mxme-ut\" data-ue=\"verlauf\">\x3Ci>🗂\x3C/i>\x3Cb>Verlauf Medialität\x3C/b>\x3Csmall>"+S.n+(S.n===1?" Eintrag":" Einträge")+"\x3C/small>\x3C/button>"
  +"\x3Cbutton type=\"button\" class=\"mxme-ut\" data-ue=\"journal\">\x3Ci>📔\x3C/i>\x3Cb>Medial-Journal\x3C/b>\x3Csmall>Deine Eindrücke zum Nachlesen\x3C/small>\x3C/button>"
  +"\x3C/div>\x3C/div>";
}
// ---- Karte ----
 function auf(f,titel,inhalt,zur,gross){
  if(!ov){ov=document.createElement("div");ov.className="mxme-ov";ov.hidden=true;ov.innerHTML="\x3Cdiv class=\"mxme-bg\" data-zu=\"1\">\x3C/div>\x3Cdiv class=\"mxme-sh\" role=\"dialog\" aria-modal=\"true\">\x3Cdiv class=\"mxme-kh\">\x3C/div>\x3Cdiv class=\"mxme-kb\">\x3C/div>\x3C/div>";document.body.appendChild(ov);ov.addEventListener("click",klick);ov.addEventListener("input",tippen);ov.addEventListener("change",tippen)}
  var sh=ov.querySelector(".mxme-sh");sh.style.setProperty("--tc",f);sh.style.setProperty("--tcd",dunkel(f));sh.className="mxme-sh"+(gross?" gross":"");sh.setAttribute("aria-label",titel);
  ov.querySelector(".mxme-kh").innerHTML=(zur?"\x3Cbutton type=\"button\" class=\"mxme-zur\" data-zur=\"1\" aria-label=\"Zurück\">‹\x3C/button>":"")+"\x3Cb>"+h(titel)+"\x3C/b>\x3Cbutton type=\"button\" class=\"mxme-x\" data-zu=\"1\" aria-label=\"Schließen\">×\x3C/button>";
  var kb=ov.querySelector(".mxme-kb");kb.innerHTML=inhalt;kb.scrollTop=0;ov.hidden=false;document.documentElement.classList.add("mxme-lock");
}
 function zu(){if(timer){clearInterval(timer);timer=null}if(ov)ov.hidden=true;document.documentElement.classList.remove("mxme-lock");sicht=null;zeichne()}
 function stufe(i){return i<4?1:(i<7?2:3)}
 function zeigeKarte(k){
  sicht={v:"karte",k:k};var ka=K(k),o="";
  bereiche(k).forEach(function(b){
    var m=S.b[b.k].m,st=0;o+="\x3Cdiv class=\"mxme-lb\">\x3Ch4>\x3Ci style=\"font-style:normal\">"+b.i+"\x3C/i>"+h(b.n)+"\x3Cspan>"+gemacht(b)+" von "+b.ue.length+"\x3C/span>\x3C/h4>\x3Cdetails>\x3Csummary>Worum geht es?\x3C/summary>\x3Cp>"+h(b.w)+"\x3C/p>\x3C/details>";
    b.ue.forEach(function(u,i){var s=stufe(i);if(s!==st){st=s;o+="\x3Cp class=\"mxme-stu\">Stufe "+s+"\x3C/p>"}
      o+="\x3Cbutton type=\"button\" class=\"mxme-ul"+(m[i]?" ok":"")+"\" data-b=\""+b.k+"\" data-u=\""+i+"\">\x3Ci>"+(m[i]?"✓":(i+1))+"\x3C/i>\x3Cspan>"+h(u[0])+"\x3C/span>\x3Csmall>"+(u[3]?"Mit Zähler · ":"")+u[2]+" Min.\x3C/small>\x3C/button>"});
    o+="\x3C/div>";
  });
  auf(ka.f,ka.n,o,0,0);
}
var lauf=null; // Stand des Werkzeugs der offenen Übung
 function zeigeUebung(bk,i){
  var b=B(bk),u=b.ue[i],ka=K(b.c),w=u[3],o="";sicht={v:"ue",b:bk,u:i,k:b.c};lauf=null;if(timer){clearInterval(timer);timer=null}
  o+="\x3Cdiv class=\"mxme-meta\">\x3Cspan>"+b.i+" "+h(b.n)+"\x3C/span>\x3Cspan>Stufe "+stufe(i)+"\x3C/span>\x3Cspan>"+u[2]+" Min.\x3C/span>"+(S.b[bk].m[i]?"\x3Cspan>"+S.b[bk].m[i]+"× gemacht\x3C/span>":"")+"\x3C/div>\x3Cp class=\"mxme-an\">"+h(u[1])+"\x3C/p>";
  if(bk==="tele"&&C.talk){o+="\x3Cp style=\"margin:-4px 0 12px;font-size:13.5px\">\x3Ca href=\""+h(C.talk)+"\" style=\"color:"+dunkel(ka.f)+";font-weight:800\">Übungspartner in Talk \x26amp; Austausch finden ›\x3C/a>\x3C/p>"}
  if(!w){o+="\x3Cdiv class=\"mxme-box\">\x3Cdiv class=\"mxme-row\" style=\"align-items:center\">\x3Cspan id=\"mxme-tz\" style=\"flex:none;min-width:74px;font-size:24px;font-weight:800;color:"+dunkel(ka.f)+"\">"+zeit(u[2]*60)+"\x3C/span>\x3Cbutton type=\"button\" class=\"mxme-b2\" data-akt=\"timer\" data-s=\""+(u[2]*60)+"\">Timer starten\x3C/button>\x3C/div>\x3C/div>"+formular(0)}
  else if(w.m==="rate"||w.m==="will"||w.m==="send"){o+="\x3Cdiv class=\"mxme-box\" id=\"mxme-wz\">\x3C/div>\x3Cdiv id=\"mxme-fo\">\x3C/div>"}
  else{o+="\x3Cdiv id=\"mxme-zi\">\x3C/div>"}
  auf(ka.f,u[0],o,1,0);
  if(w&&(w.m==="rate"||w.m==="will"||w.m==="send")){lauf={w:w,i:0,x:0,ziel:-1,wahl:-1,fertig:0};werkzeug()}
  if(w&&(w.m==="ziel"||w.m==="morgen"||w.m==="woche")){zielbild()}
}
 function zeit(s){var m=Math.floor(s/60),r=s%60;return m+":"+(r<10?"0":"")+r}
 function formular(mitZahl){
  var o="\x3Cdiv class=\"mxme-box\">\x3Ch5>Festhalten\x3C/h5>";
  if(mitZahl){o+="\x3Cdiv class=\"mxme-gr\">\x3Cb>"+lauf.x+" von "+lauf.w.n+"\x3C/b>\x3Csmall>Zufall wäre "+komma(lauf.w.n/lauf.w.o.length)+"\x3C/small>\x3C/div>"}
  else{o+="\x3Clabel>Hat es geklappt?\x3C/label>\x3Cdiv class=\"mxme-row\" style=\"margin:0 0 10px\">\x3Cbutton type=\"button\" class=\"mxme-r\" data-r=\"j\">Ja\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-r\" data-r=\"t\">Teilweise\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-r\" data-r=\"n\">Noch nicht\x3C/button>\x3C/div>"}
  return o+"\x3Clabel for=\"mxme-t\">Dein Eindruck (freiwillig)\x3C/label>\x3Ctextarea id=\"mxme-t\" placeholder=\"Was hast du wahrgenommen?\">\x3C/textarea>\x3Cdiv style=\"margin-top:10px\">\x3Cbutton type=\"button\" class=\"mxme-btn w\" data-akt=\"save\">Speichern\x3C/button>\x3C/div>\x3Cp class=\"mxme-msg\" id=\"mxme-msg\">\x3C/p>\x3C/div>";
}
// Werkzeuge: rate (raten), will (Absicht), send (für zwei)
 function werkzeug(){
  var el=document.getElementById("mxme-wz"),w=lauf.w,o="",n=w.n,p=1/w.o.length;if(!el)return;
  var kopf="\x3Cdiv class=\"mxme-gr\">\x3Csmall>Runde "+Math.min(lauf.i+1,n)+" von "+n+" · Treffer: "+lauf.x+"\x3C/small>\x3C/div>";
  function wahl(akt){if(w.o.length>3){var s="\x3Cselect id=\"mxme-sel\">\x3Coption value=\"\">Bitte wählen\x3C/option>";w.o.forEach(function(t,j){s+="\x3Coption value=\""+j+"\">"+h(t)+"\x3C/option>"});return s+"\x3C/select>\x3Cdiv style=\"margin-top:8px\">\x3Cbutton type=\"button\" class=\"mxme-btn w\" data-akt=\""+akt+"\">Weiter\x3C/button>\x3C/div>"}
    var r="\x3Cdiv class=\"mxme-row\">";w.o.forEach(function(t,j){r+="\x3Cbutton type=\"button\" class=\"mxme-opt\" data-akt=\""+akt+"\" data-j=\""+j+"\">"+h(t)+"\x3C/button>"});return r+"\x3C/div>"}
  if(lauf.fertig){el.innerHTML="\x3Cdiv class=\"mxme-gr\">\x3Csmall>Fertig\x3C/small>\x3Cb>"+lauf.x+" von "+n+"\x3C/b>\x3Csmall>Zufall wäre "+komma(n*p)+"\x3C/small>\x3C/div>\x3Cdiv class=\"mxme-row\">\x3Cbutton type=\"button\" class=\"mxme-b2\" data-akt=\"nochmal\">Noch eine Runde\x3C/button>\x3C/div>";var fo=document.getElementById("mxme-fo");if(fo&&!fo.innerHTML)fo.innerHTML=formular(1);return}
  if(w.m==="rate"){
    if(lauf.ziel<0)lauf.ziel=zufall(w.o.length);
    o=kopf+(lauf.letzt?"\x3Cp style=\"text-align:center;font-weight:800\">"+lauf.letzt+"\x3C/p>":"\x3Cp style=\"text-align:center\">Die App hat gezogen. Was ist es?\x3C/p>")+wahl("rate");
  }else if(w.m==="will"){
    if(lauf.wahl<0){o="\x3Ch5>Was soll kommen?\x3C/h5>"+wahl("will")}
    else{o="\x3Cdiv class=\"mxme-gr\">\x3Csmall>Deine Absicht: "+h(w.o[lauf.wahl])+"\x3C/small>\x3Cb id=\"mxme-zug\">…\x3C/b>\x3Csmall id=\"mxme-zst\">Runde 0 von "+n+"\x3C/small>\x3C/div>";el.innerHTML=o;ziehen();return}
  }else{
    if(lauf.ziel<0)lauf.ziel=zufall(w.o.length);
    o=kopf+"\x3Cp style=\"text-align:center;margin:0\">Nur für den Sender:\x3C/p>\x3Cdiv class=\"mxme-gr\">\x3Cb>"+h(w.o[lauf.ziel])+"\x3C/b>\x3C/div>\x3Cdiv class=\"mxme-row\">\x3Cbutton type=\"button\" class=\"mxme-opt\" data-akt=\"send\" data-j=\"1\">Treffer\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-opt\" data-akt=\"send\" data-j=\"0\">Daneben\x3C/button>\x3C/div>";
  }
  el.innerHTML=o;
}
 function ziehen(){
  var w=lauf.w,n=w.n,zug=document.getElementById("mxme-zug"),zst=document.getElementById("mxme-zst");
  timer=setInterval(function(){
    if(!lauf||!document.getElementById("mxme-zug")){clearInterval(timer);timer=null;return}
    var z=zufall(w.o.length);lauf.i++;if(z===lauf.wahl)lauf.x++;zug.textContent=w.o[z];zst.textContent="Runde "+lauf.i+" von "+n+" · Treffer: "+lauf.x;
    if(lauf.i>=n){clearInterval(timer);timer=null;lauf.fertig=1;setTimeout(werkzeug,500)}
  },n>30?120:220);
}
// Zielbild, Ziel von morgen, Bild der Woche
 function zielbild(){
  var el=document.getElementById("mxme-zi"),b=B(sicht.b),u=b.ue[sicht.u],m=u[3].m,o="",p=m==="woche"?OF.w:OF.z;if(!el)return;
  if(m!=="woche"&&p&&(p.b!==sicht.b||p.u!==sicht.u)){var ab=B(p.b);el.innerHTML="\x3Cdiv class=\"mxme-box\">\x3Cp>Du hast noch ein offenes Zielbild bei „"+h(ab?ab.ue[p.u][0]:"")+"“. Schließe es dort ab oder verwirf es.\x3C/p>\x3Cdiv class=\"mxme-row\">\x3Cbutton type=\"button\" class=\"mxme-b2\" data-akt=\"zielweg\">Offenes Zielbild verwerfen\x3C/button>\x3C/div>\x3Cp class=\"mxme-msg\" id=\"mxme-msg\">\x3C/p>\x3C/div>";return}
  if(!p){
    o="\x3Cdiv class=\"mxme-box\">\x3Ch5>"+(m==="woche"?"Das Bild der Woche liegt verdeckt bereit":(m==="morgen"?"Das Bild wird erst morgen gezogen":"Dein Zielbild wird beim Aufdecken gezeigt"))+"\x3C/h5>\x3Clabel for=\"mxme-t\">Dein Eindruck: Formen, Farben, Gefühl\x3C/label>\x3Ctextarea id=\"mxme-t\" placeholder=\"Beschreibe, statt zu benennen.\">\x3C/textarea>\x3Cdiv style=\"margin-top:10px\">\x3Cbutton type=\"button\" class=\"mxme-btn w\" data-akt=\""+(m==="woche"?"wochet":"zielneu")+"\">"+(m==="ziel"?"Eindruck speichern und aufdecken":"Eindruck speichern")+"\x3C/button>\x3C/div>\x3Cp class=\"mxme-msg\" id=\"mxme-msg\">\x3C/p>\x3C/div>";
  }else if(!p.bild){
    o="\x3Cdiv class=\"mxme-box\">\x3Ch5>Dein Eindruck"+(p.d?" vom "+datum(p.d):"")+"\x3C/h5>\x3Cp style=\"white-space:pre-wrap\">"+h(p.t)+"\x3C/p>"+(p.darf?"\x3Cbutton type=\"button\" class=\"mxme-btn w\" data-akt=\""+(m==="woche"?"wocheauf":"zielauf")+"\">Bild aufdecken\x3C/button>":"\x3Cp style=\"font-weight:800;margin:0\">"+(m==="woche"?"Das Bild der Woche wird am Sonntag aufgedeckt.":"Ab morgen kannst du das Bild aufdecken.")+"\x3C/p>")+"\x3Cp class=\"mxme-msg\" id=\"mxme-msg\">\x3C/p>\x3C/div>";
  }else{
    o="\x3Cdiv class=\"mxme-box\">\x3Cdiv class=\"mxme-gr\">\x3Cspan class=\"mxme-zb\">"+p.bild[0]+"\x3C/span>\x3Cb style=\"font-size:22px\">"+h(p.bild[1])+"\x3C/b>\x3C/div>\x3Ch5>Dein Eindruck\x3C/h5>\x3Cp style=\"white-space:pre-wrap\">"+h(p.t)+"\x3C/p>\x3Clabel>Wie nah warst du?\x3C/label>\x3Cdiv class=\"mxme-row\" style=\"margin:0 0 10px\">\x3Cbutton type=\"button\" class=\"mxme-r\" data-r=\"j\">Treffer\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-r\" data-r=\"t\">Teilweise\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-r\" data-r=\"n\">Daneben\x3C/button>\x3C/div>\x3Cbutton type=\"button\" class=\"mxme-btn w\" data-akt=\"save\">Speichern\x3C/button>\x3Cp class=\"mxme-msg\" id=\"mxme-msg\">\x3C/p>\x3C/div>";
  }
  el.innerHTML=o;
}
// ---- Im Überblick ----
 function zeigeQuote(){
  sicht={v:"quote"};var o="",n=0;
  C.be.forEach(function(b){b.ue.forEach(function(u,i){var w=S.w[b.k+":"+i];if(!w)return;n++;var p=Math.round(100*w[0]/Math.max(1,w[1])),e=Math.round(100*w[2]/Math.max(1,w[1]));
    o+="\x3Cdiv class=\"mxme-qz\">\x3Cb>"+h(u[0])+"\x3C/b>\x3Csmall>"+b.i+" "+h(b.n)+"\x3C/small>\x3Cdiv class=\"z\">\x3Cstrong>"+w[0]+" von "+w[1]+"\x3C/strong>\x3Cspan>Zufall wäre "+komma(w[2])+"\x3C/span>\x3C/div>\x3Cdiv class=\"mxme-bar\">\x3Ci style=\"width:"+p+"%\">\x3C/i>\x3Cu style=\"left:"+e+"%\" title=\"Zufall\">\x3C/u>\x3C/div>\x3C/div>"})});
  var fr="";C.be.forEach(function(b){var x=S.b[b.k],s=x.j+x.t+x.nn;if(!s)return;fr+="\x3Cdiv class=\"mxme-qz\">\x3Cb>"+b.i+" "+h(b.n)+"\x3C/b>\x3Cdiv class=\"z\">\x3Cspan>Ja: \x3Cstrong>"+x.j+"\x3C/strong>\x3C/span>\x3Cspan>Teilweise: \x3Cstrong>"+x.t+"\x3C/strong>\x3C/span>\x3Cspan>Noch nicht: \x3Cstrong>"+x.nn+"\x3C/strong>\x3C/span>\x3C/div>\x3C/div>"});
  o=(n?"\x3Cp style=\"margin:0 0 10px;font-size:13.5px\">Der Strich im Balken zeigt, was reiner Zufall ergeben würde. Aussagekräftig wird es erst nach vielen Runden.\x3C/p>\x3Cdiv class=\"mxme-q\">"+o+"\x3C/div>":"\x3Cp class=\"mxme-leer\">Noch keine Treffer-Übung gemacht. Du findest sie in den Karten mit dem Hinweis „Mit Zähler“.\x3C/p>")+(fr?"\x3Ch5 style=\"margin:16px 0 8px;font-size:14px\">Übungen ohne Zähler\x3C/h5>\x3Cdiv class=\"mxme-q\">"+fr+"\x3C/div>":"");
  auf("#3d6f9e","Trefferquote",o,0,0);
}
 function zeigeWeg(){
  sicht={v:"weg"};var o="\x3Cdiv class=\"mxme-q\">";
  C.be.forEach(function(b){var g=gemacht(b),a=b.ue.length,t=g===0?"Noch nicht begonnen":(g>=a?"Alle Übungen gemacht":(g<4?"Stufe 1":(g<7?"Stufe 2":"Stufe 3")));
    o+="\x3Cdiv class=\"mxme-qz\">\x3Cb>"+b.i+" "+h(b.n)+"\x3C/b>\x3Cdiv class=\"z\">\x3Cstrong>"+g+" von "+a+"\x3C/strong>\x3Cspan>"+t+"\x3C/span>\x3C/div>\x3Cdiv class=\"mxme-bar\">\x3Ci style=\"width:"+Math.round(100*g/a)+"%\">\x3C/i>\x3C/div>\x3C/div>"});
  auf("#3d6f9e","Mein Weg",o+"\x3C/div>",0,0);
}
var fil={q:"",j:"",m:""},offen=0;
 function zeigeVerlauf(journal){
  sicht={v:journal?"journal":"verlauf"};var jahre={},mon=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
  L.forEach(function(e){jahre[String(e.d).slice(0,4)]=1});
  var o="\x3Cdiv class=\"mxme-fl\">\x3Cinput type=\"search\" id=\"mxme-fq\" placeholder=\"Suche\" value=\""+h(fil.q)+"\">\x3Cselect id=\"mxme-fj\">\x3Coption value=\"\">Jahr\x3C/option>";
  Object.keys(jahre).sort().reverse().forEach(function(j){o+="\x3Coption"+(fil.j===j?" selected":"")+">"+j+"\x3C/option>"});
  o+="\x3C/select>\x3Cselect id=\"mxme-fm\">\x3Coption value=\"\">Monat\x3C/option>";mon.forEach(function(m,i){var v=(i<9?"0":"")+(i+1);o+="\x3Coption value=\""+v+"\""+(fil.m===v?" selected":"")+">"+m+"\x3C/option>"});
  o+="\x3C/select>\x3C/div>\x3Cdiv id=\"mxme-vl\">\x3C/div>";
  auf("#3d6f9e",journal?"Medial-Journal":"Verlauf Medialität",o,0,1);liste();
}
 function ergebnis(e){if(e.n)return e.x+" von "+e.n;return e.r==="j"?"Ja":(e.r==="t"?"Teilweise":(e.r==="n"?"Noch nicht":""))}
 function liste(){
  var el=document.getElementById("mxme-vl");if(!el)return;var jo=sicht.v==="journal",o="",q=fil.q.toLowerCase(),n=0;
  L.forEach(function(e){
    var b=B(e.b);if(!b||!b.ue[e.u])return;if(jo&&!e.t)return;if(fil.j&&String(e.d).slice(0,4)!==fil.j)return;if(fil.m&&String(e.d).slice(5,7)!==fil.m)return;
    var ti=b.ue[e.u][0];if(q&&(ti+" "+b.n+" "+(e.t||"")+" "+(e.z||"")).toLowerCase().indexOf(q)<0)return;n++;
    o+="\x3Cbutton type=\"button\" class=\"mxme-ve\" data-id=\""+e.id+"\">\x3Cspan class=\"k\">\x3Cspan>"+datum(e.d)+"\x3C/span>\x3Cspan>"+b.i+" "+h(b.n)+"\x3C/span>\x3Cem>"+h(ergebnis(e))+"\x3C/em>\x3C/span>\x3Cb>"+h(ti)+(e.z?" · "+h(e.z):"")+"\x3C/b>"+(e.t?"\x3Cp>"+h(e.t)+"\x3C/p>":"")+"\x3C/button>";
    if(offen===e.id){o+="\x3Cdiv class=\"mxme-vf\">"+(e.n?"":"\x3Cdiv class=\"mxme-row\" style=\"margin:0 0 10px\">\x3Cbutton type=\"button\" class=\"mxme-r"+(e.r==="j"?" on":"")+"\" data-r=\"j\">Ja\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-r"+(e.r==="t"?" on":"")+"\" data-r=\"t\">Teilweise\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-r"+(e.r==="n"?" on":"")+"\" data-r=\"n\">Noch nicht\x3C/button>\x3C/div>")+"\x3Ctextarea id=\"mxme-et\">"+h(e.t||"")+"\x3C/textarea>\x3Cdiv class=\"mxme-row\" style=\"margin-top:10px\">\x3Cbutton type=\"button\" class=\"mxme-btn\" data-akt=\"edit\" data-id=\""+e.id+"\">Speichern\x3C/button>\x3Cbutton type=\"button\" class=\"mxme-b2\" data-akt=\"del\" data-id=\""+e.id+"\">Löschen\x3C/button>\x3C/div>\x3Cp class=\"mxme-msg\" id=\"mxme-msg\">\x3C/p>\x3C/div>"}
  });
  el.innerHTML=n?o:"\x3Cp class=\"mxme-leer\">"+(L.length?"Dazu gibt es keinen Eintrag.":(jo?"Hier stehen deine Eindrücke, sobald du bei einer Übung etwas notiert hast.":"Hier stehen deine Übungen, sobald du die erste festgehalten hast."))+"\x3C/p>";
}
// ---- Speichern ----
 function sende(d,dann){
  var f=new FormData();f.append("action","mxme");f.append("n",C.n);for(var k in d)f.append(k,d[k]);
  var m=document.getElementById("mxme-msg");if(m){m.className="mxme-msg";m.textContent=""}
  fetch(C.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
    if(!j||!j.success){if(m)m.textContent=(j&&typeof j.data==="string")?j.data:"Das hat nicht geklappt.";return}
    S=j.data.st;L=j.data.li;OF=j.data.of;dann(j.data)
  }).catch(function(){if(m)m.textContent="Keine Verbindung. Bitte versuche es noch einmal."});
}
 function gewaehlt(){var r=ov.querySelector(".mxme-kb .mxme-r.on");return r?r.getAttribute("data-r"):""}
 function klick(e){
  var t=e.target,x;
  if(t.closest("[data-zu]")){zu();return}
  if(t.closest("[data-zur]")){zeigeKarte(sicht&&sicht.k?sicht.k:"fund");return}
  if((x=t.closest(".mxme-ul"))){zeigeUebung(x.getAttribute("data-b"),+x.getAttribute("data-u"));return}
  if((x=t.closest(".mxme-r"))){var al=x.parentNode.querySelectorAll(".mxme-r");for(var i=0;i< al.length;i++)al[i].classList.remove("on");x.classList.add("on");return}
  if((x=t.closest(".mxme-ve"))){var id=+x.getAttribute("data-id");offen=offen===id?0:id;liste();return}
  x=t.closest("[data-akt]");if(!x)return;var a=x.getAttribute("data-akt"),tx=document.getElementById("mxme-t");
  if(a==="timer"){var s=+x.getAttribute("data-s"),tz=document.getElementById("mxme-tz");if(timer){clearInterval(timer);timer=null;x.textContent="Timer starten";tz.textContent=zeit(s);return}x.textContent="Timer stoppen";timer=setInterval(function(){s--;if(!document.getElementById("mxme-tz")){clearInterval(timer);timer=null;return}tz.textContent=s>0?zeit(s):"Fertig ✓";if(s<=0){clearInterval(timer);timer=null;x.textContent="Timer starten"}},1000);return}
  if(a==="rate"||a==="will"){var j=x.hasAttribute("data-j")?+x.getAttribute("data-j"):-1;if(j<0){var se=document.getElementById("mxme-sel");if(!se||se.value===""){return}j=+se.value}
    if(a==="will"){lauf.wahl=j;werkzeug();return}
    var tr=j===lauf.ziel;if(tr)lauf.x++;lauf.letzt=(tr?"✓ Treffer. ":"Es war: "+lauf.w.o[lauf.ziel]+". ")+"Weiter mit der nächsten Runde.";lauf.i++;lauf.ziel=-1;if(lauf.i>=lauf.w.n){lauf.fertig=1}werkzeug();return}
  if(a==="send"){if(x.getAttribute("data-j")==="1")lauf.x++;lauf.i++;lauf.ziel=-1;if(lauf.i>=lauf.w.n){lauf.fertig=1}werkzeug();return}
  if(a==="nochmal"){zeigeUebung(sicht.b,sicht.u);return}
  if(a==="save"){var d={op:"save",b:sicht.b,u:sicht.u,r:gewaehlt(),t:tx?tx.value:""};if(lauf&&lauf.fertig){d.x=lauf.x;d.nn=lauf.w.n}
    x.disabled=true;sende(d,function(){zeigeKarte(sicht.k)});setTimeout(function(){x.disabled=false},1500);return}
  if(a==="zielneu"||a==="wochet"){sende({op:a,b:sicht.b,u:sicht.u,t:tx?tx.value:""},zielbild);return}
  if(a==="zielauf"||a==="wocheauf"||a==="zielweg"){sende({op:a},zielbild);return}
  if(a==="edit"){var et=document.getElementById("mxme-et");sende({op:"edit",id:x.getAttribute("data-id"),t:et?et.value:"",r:gewaehlt()},function(){offen=0;liste()});return}
  if(a==="del"){if(x.getAttribute("data-ja")!=="1"){x.setAttribute("data-ja","1");x.textContent="Wirklich löschen?";return}sende({op:"del",id:x.getAttribute("data-id")},function(){offen=0;liste()});return}
}
 function tippen(e){var t=e.target;if(t.id==="mxme-fq"){if(e.type!=="input"||fil.q===t.value)return;fil.q=t.value;liste()}else if(t.id==="mxme-fj"){fil.j=t.value;liste()}else if(t.id==="mxme-fm"){fil.m=t.value;liste()}}
W.addEventListener("click",function(e){
  if(e.target.closest(".mxme-kp")){C.zu=C.zu?0:1;sende({op:"zu",v:C.zu},function(){});zeichne();return}
  var x=e.target.closest(".mxme-bk");if(x){zeigeKarte(x.getAttribute("data-k"));return}
  x=e.target.closest(".mxme-ht");if(x){var b=B(x.getAttribute("data-b"));sicht={k:b.c};zeigeUebung(b.k,+x.getAttribute("data-u"));return}
  x=e.target.closest(".mxme-ut");if(x){var u=x.getAttribute("data-ue");if(u==="quote")zeigeQuote();else if(u==="weg")zeigeWeg();else zeigeVerlauf(u==="journal")}
});
document.addEventListener("keydown",function(e){if(e.key==="Escape"&&ov&&!ov.hidden)zu()});
zeichne();
})();
JS
	. '</script>';
}

add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'medial' === $ans && $uid && mxme_ok() ? mxme_html() : $x; }, 10, 3 );
// Passende Essenz zum Bereich: PsychicPower
add_filter( 'mxem_stellen', function ( $s ) { if ( is_array( $s ) && ! isset( $s['medial'] ) ) { $s['medial'] = array( array( 'psychicpower' ) ); } return $s; } );
