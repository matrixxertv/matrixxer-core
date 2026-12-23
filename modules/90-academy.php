<?php
/**
 * Matrixxer Core: Academy (?ansicht=academy). Eine fertige, feste Wissensbibliothek wie ein Kurs.
 * Bereiche mit nummerierten Lektionen, Fortschritt, "Lektion abgeschlossen" und Vorschlag für die nächste.
 * Die Texte stehen fest im Plugin (90a/90b/90c/90f-academy-*.php, je Bereich eine Datei) und werden nicht im Backend gepflegt.
 */
defined( 'ABSPATH' ) || exit;

foreach ( array( '90a-academy-traeume', '90b-academy-astral', '90c-academy-hypnagog', '90f-academy-dissoziation' ) as $mxacd_f ) { require_once __DIR__ . '/' . $mxacd_f . '.php'; }

function mxacd_sichtbar() { return is_user_logged_in() && ( ! function_exists( 'mxp_hat_zugang' ) || mxp_hat_zugang() ); } // seit 1.722.0 nur noch fuer Kaeufer des Mentor Portals (und Admin)
// Lightversion: Wer keinen Mentor-Portal-Zugang hat, sieht nur eine Lektion pro Bereich
function mxacd_licht() { return false; } // keine abgespeckte Ansicht mehr: alle sehen die ganze Academy

// Mit Lektion springt der Link gleich zur aufgeklappten Lektion (Anker), auch von anderen Seiten aus, z. B. aus dem Nachtlabor
function mxacd_url( $b = '', $l = '' ) { return mxco_url( array( 'ansicht' => 'academy' ) + ( $b ? array( 'b' => $b ) : array() ) + ( $l ? array( 'l' => $l ) : array() ) ) . ( $b && $l ? '#mxac-' . $b . '-' . $l : '' ); }

// Bereiche in fester Reihenfolge; jede Inhaltsdatei liefert ihren Bereich über eine Funktion
function mxacd_bereiche() {
	static $b = null; if ( null !== $b ) { return $b; }
	$b = array();
	foreach ( array( 'traeume', 'astral', 'hypnagog', 'dissoziation' ) as $k ) {
		$f = 'mxacd_c_' . $k;
		if ( function_exists( $f ) ) { $b[ $k ] = $f(); $b[ $k ]['slug'] = $k; }
	}
	if ( mxacd_licht() ) { foreach ( $b as $k => $x ) { $fl = mxacd_lektionen( $x ); if ( $fl ) { $l = $fl[0]; unset( $l['nr'], $l['g'] ); $b[ $k ]['gruppen'] = array( array( '', array( $l ) ) ); } } }
	return $b;
}
// Zusammengelegte Lektionen (alt => neu): Abgehaktes und alte Links bleiben gültig
function mxacd_alias() {
	return array(
		'traeume:erinnern' => 'traeume:g1',
		'traeume:bodyfreeze' => 'traeume:erinnern10',
		'traeume:checks' => 'traeume:g2',
		'traeume:stabil' => 'traeume:halten',
		'traeume:therapie' => 'traeume:angst',
		'traeume:aktivpassiv' => 'traeume:passiv',
		'traeume:dreamsharing' => 'traeume:teilen',
		'astral:falsch' => 'traeume:tarnung',
		'astral:wbtb' => 'astral:vorbereitung',
		'astral:schwarzermann' => 'astral:starre',
		'astral:aufnehmen' => 'astral:rueckkehr',
		'astral:beweise' => 'astral:forschung',
		'astral:mindmachine' => 'astral:kristalle',
		'astral:ziele' => 'astral:andere',
		'hypnagog:beobachten' => 'hypnagog:verlaengern',
		'astral:pusteblume' => 'dissoziation:pusteblume',
		'dissoziation:angst-praxis' => 'dissoziation:angst',
		'dissoziation:innere-stille' => 'dissoziation:start',
	);
}
// Alle Lektionen eines Bereichs flach, mit laufender Nummer
function mxacd_lektionen( $b ) {
	$r = array(); $n = 0;
	foreach ( $b['gruppen'] as $g ) { foreach ( $g[1] as $l ) { $n++; $l['nr'] = $n; $l['g'] = $g[0]; $r[] = $l; } }
	return $r;
}
// Fortschritt: Die acht Grundkurs-Lektionen (g1 bis g8) behalten ihren Stand aus dem früheren Nachtlabor-Lehrplan (user_meta mxnl_done)
function mxacd_erledigt( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $d = get_user_meta( $uid, 'mxacd_done', true ); $d = is_array( $d ) ? $d : array();
	$alt = get_user_meta( $uid, 'mxnl_done', true );
	if ( is_array( $alt ) ) { foreach ( $alt as $i ) { $i = (int) $i; if ( $i >= 1 && $i <= 8 ) { $d[] = 'traeume:g' . $i; } } }
	$al = mxacd_alias(); foreach ( $d as $i => $k ) { if ( isset( $al[ $k ] ) ) { $d[ $i ] = $al[ $k ]; } }
	return array_values( array_unique( $d ) );
}
function mxacd_setze( $uid, $b, $id, $an ) {
	$k = $b . ':' . $id;
	// Zurücknehmen: auch die früheren Einzel-Lektionen, die in dieser aufgegangen sind, sonst bliebe der Haken stehen
	$vor = array_keys( mxacd_alias(), $k, true );
	if ( ! $an && $vor ) { $d = get_user_meta( $uid, 'mxacd_done', true ); if ( is_array( $d ) && array_intersect( $d, $vor ) ) { update_user_meta( $uid, 'mxacd_done', array_values( array_diff( $d, $vor ) ) ); } }
	// Seit 1.503.0: wann eine Lektion abgehakt wurde (user_meta mxacd_zeit), für „gelesen in 30 Tagen“ in Mein Fortschritt
	$zt = get_user_meta( $uid, 'mxacd_zeit', true ); $zt = is_array( $zt ) ? $zt : array(); if ( $an ) { if ( ! isset( $zt[ $k ] ) ) { $zt[ $k ] = time(); } } else { unset( $zt[ $k ] ); foreach ( $vor as $v ) { unset( $zt[ $v ] ); } } update_user_meta( $uid, 'mxacd_zeit', $zt );
	if ( 'traeume' === $b && preg_match( '/^g([1-8])$/', $id, $m ) ) {
		$a = get_user_meta( $uid, 'mxnl_done', true ); $a = is_array( $a ) ? array_map( 'intval', $a ) : array(); $i = (int) $m[1];
		$a = $an ? array_values( array_unique( array_merge( $a, array( $i ) ) ) ) : array_values( array_diff( $a, array( $i ) ) );
		update_user_meta( $uid, 'mxnl_done', $a ); return;
	}
	$d = get_user_meta( $uid, 'mxacd_done', true ); $d = is_array( $d ) ? $d : array();
	$d = $an ? array_values( array_unique( array_merge( $d, array( $k ) ) ) ) : array_values( array_diff( $d, array( $k ) ) );
	update_user_meta( $uid, 'mxacd_done', $d );
}
function mxacd_zaehle( $b, $er ) { $n = 0; $all = mxacd_lektionen( $b ); foreach ( $all as $l ) { if ( in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { $n++; } } return array( $n, count( $all ) ); }
// Erste noch nicht erledigte Lektion (oder null)
function mxacd_naechste( $b, $er ) { foreach ( mxacd_lektionen( $b ) as $l ) { if ( ! in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { return $l; } } return null; }

add_action( 'admin_post_mxacd_fertig', function () {
	if ( ! is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	if ( ! mxacd_sichtbar() ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	check_admin_referer( 'mxac' );
	$bs = mxacd_bereiche(); $bk = isset( $_POST['b'] ) ? sanitize_key( wp_unslash( $_POST['b'] ) ) : ''; $id = isset( $_POST['l'] ) ? sanitize_key( wp_unslash( $_POST['l'] ) ) : '';
	if ( ! isset( $bs[ $bk ] ) ) { wp_safe_redirect( mxacd_url() ); exit; }
	$all = mxacd_lektionen( $bs[ $bk ] ); $pos = -1;
	foreach ( $all as $i => $l ) { if ( $l['id'] === $id ) { $pos = $i; } }
	if ( $pos < 0 ) { wp_safe_redirect( mxacd_url( $bk ) ); exit; }
	$er = mxacd_erledigt( get_current_user_id() ); $schon = in_array( $bk . ':' . $id, $er, true );
	mxacd_setze( get_current_user_id(), $bk, $id, ! $schon );
	wp_safe_redirect( mxacd_url( $bk, ! $schon && isset( $all[ $pos + 1 ] ) ? $all[ $pos + 1 ]['id'] : $id ) ); exit;
} );


// Bilder für die vier Bereichs-Karten (weiße Formen, Farbe kommt vom Bereich)
function mxacd_szenen() {
	$sp = function ( $q ) { $o = ''; foreach ( $q as $a ) { $o .= '<path transform="translate(' . $a[0] . ' ' . $a[1] . ') scale(' . $a[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff" opacity="' . ( $a[3] ?? '.85' ) . '"/>'; } return $o; };
	$k = function () { return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice">'; };
	$o = array();
	$o['traeume'] = $k() . '<circle cx="200" cy="120" r="92" fill="#fff" opacity=".2"/><path d="M226 62a64 64 0 1 0 38 112 54 54 0 0 1-38-112z" fill="#fff6d8"/><rect x="150" y="150" width="104" height="52" rx="8" fill="#fff"/><path d="M202 150v52" stroke="#9aa3d8" stroke-width="3"/><g stroke="#9aa3d8" stroke-width="4" stroke-linecap="round"><path d="M162 166h28M162 180h22M214 166h28M214 180h20"/></g>' . $sp( array( array( 82, 56, 1.1 ), array( 330, 70, .9 ), array( 340, 190, 1.2, '.8' ), array( 60, 186, .8, '.7' ) ) ) . '</svg>';
	$o['astral'] = $k() . '<circle cx="300" cy="64" r="26" fill="#fff6d8"/><circle cx="312" cy="56" r="22" fill="#f4b6cf" opacity=".6"/><ellipse cx="190" cy="132" rx="56" ry="26" fill="#fff"/><path d="M150 124c-30-44-72-46-96-32 36 4 60 22 74 52z" fill="#fff" opacity=".92"/><path d="M214 118c22-46 66-62 98-52-38 8-62 30-74 62z" fill="#fff" opacity=".85"/><circle cx="238" cy="112" r="12" fill="#fff"/><path d="M248 112l22 6-22 6z" fill="#fff6d8"/><path d="M60 200q70-34 140-10t140 4" stroke="#fff" stroke-width="5" fill="none" opacity=".6" stroke-linecap="round"/>' . $sp( array( array( 70, 60, 1.1 ), array( 150, 40, .8, '.7' ), array( 346, 150, 1, '.8' ) ) ) . '</svg>';
	$o['hypnagog'] = $k() . '<circle cx="200" cy="120" r="94" fill="#fff" opacity=".18"/><path d="M200 120m0 0a8 8 0 0 1 16 0 20 20 0 0 1-40 0 34 34 0 0 1 68 0 48 48 0 0 1-96 0 62 62 0 0 1 124 0" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round"/>' . $sp( array( array( 66, 56, 1 ), array( 338, 62, 1.2 ), array( 342, 190, .9, '.8' ) ) ) . '</svg>';
	$o['dissoziation'] = $k() . '<circle cx="200" cy="120" r="96" fill="#fff" opacity=".14"/><circle cx="200" cy="120" r="66" fill="#fff" opacity=".18"/><path d="M96 120q104-86 208 0-104 86-208 0z" fill="#fff" opacity=".95"/><circle cx="200" cy="120" r="30" fill="#e0b37a"/><circle cx="200" cy="120" r="14" fill="#7a4a12"/><circle cx="192" cy="112" r="5" fill="#fff"/>' . $sp( array( array( 70, 58, 1 ), array( 336, 60, 1.2 ), array( 342, 192, .9, '.8' ), array( 64, 190, .8, '.7' ) ) ) . '</svg>';
	return $o;
}

function mxacd_bild_css() { $c = '<style>'; foreach ( mxacd_szenen() as $k => $svg ) { $c .= '.mxac a.mxac-pk.k-' . $k . ' .mxac-pi{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '"),linear-gradient(180deg,color-mix(in srgb,var(--c) 45%,#fff),var(--c));background-size:auto 100%,cover;background-repeat:no-repeat,no-repeat;background-position:center,center}'; } return $c . '</style>'; }
function mxacd_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>.mxac{max-width:none;margin:0}.mxac *{box-sizing:border-box}'
	. '.mxac-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:0 0 16px}'
	. '@media(max-width:700px){.mxac-g{grid-template-columns:1fr 1fr;gap:10px;margin:0 0 12px}.mxac a.mxac-b{padding:10px 11px;gap:2px;border-width:2px;border-radius:16px;min-width:0}.mxac a.mxac-b .i{font-size:22px}.mxac a.mxac-b b{font-size:15px;line-height:1.2;overflow-wrap:anywhere}.mxac a.mxac-b small{font-size:11.5px;line-height:1.3}.mxac-bar{margin:6px 0 0}.mxac-st{font-size:11.5px;margin-top:4px}}'
	. '.mxac a.mxac-b{display:flex;flex-direction:column;gap:4px;padding:16px;border-radius:18px;border:3px solid var(--c);background:#fff;color:#14112b!important;text-decoration:none!important}.mxac a.mxac-b .i{font-size:28px;line-height:1}.mxac a.mxac-b b{font-size:18px}.mxac a.mxac-b small{font-size:13.5px;line-height:1.35;color:#5a567a}'
	. '.mxac-bar{height:8px;border-radius:99px;background:#e8e2fb;overflow:hidden;margin:8px 0 0}.mxac-bar i{display:block;height:100%;background:var(--c,#5b34d1);border-radius:99px}'
	. '.mxac-st{font-size:13px;font-weight:700;color:#5a567a;margin-top:6px}'
	. '.mxac-hd{display:flex;align-items:center;gap:12px;margin:0 0 4px}.mxac-hd .i{font-size:34px;line-height:1}.mxac-hd h2{margin:0;font-size:24px}'
	. '.mxac-zu{display:inline-block;margin:0 0 12px;font-size:14px;font-weight:700;color:#4b2fd0!important;text-decoration:none!important}'
	. '.mxac-gr{margin:18px 0 6px;font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#6b5fb0}'
	. '.mxac details.mxac-l{scroll-margin-top:44px;margin:0 0 8px;border-radius:14px;border:1px solid #e3defa;background:#fff}.mxac details.mxac-l.ok{background:#f1fbf5;border-color:#a9dfbd}.mxac details.mxac-l>summary{display:flex;gap:12px;align-items:center;padding:12px 14px;cursor:pointer;list-style:none}.mxac details.mxac-l>summary::-webkit-details-marker{display:none}.mxac details.mxac-l>summary:after{content:"\2304";margin-left:auto;font-size:18px;color:#5b34d1}.mxac details.mxac-l[open]>summary:after{content:"\2303"}.mxac details>.mxac-art{padding:0 14px 14px}.mxac .mxac-p{margin:14px 0 0}.mxac .mxac-p[hidden]{display:none}.mxac a.mxac-b.on{background:var(--c);color:#fff!important}.mxac a.mxac-b.on small,.mxac a.mxac-b.on .mxac-st{color:#fff}'
	. '.mxac-n{flex:0 0 32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#efe9ff;color:#4b2fd0;font-weight:800;font-size:14px}.mxac details.ok .mxac-n{background:#2e9e5b;color:#fff}'
	. '.mxac-lt{flex:1;font-weight:700;font-size:15.5px;line-height:1.3}'
	. '.mxac-w{display:block;text-align:center;padding:14px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#5b35d6);color:#fff!important;font-weight:800;text-decoration:none!important;margin:12px 0}'
	. '.mxac-ach{margin:16px 0;padding:14px 16px;border-radius:14px;background:#fff7e6;border:1px solid #f0d49a;color:#4a3300}.mxac-ach b{display:block;margin:0 0 4px}.mxac-ach p{margin:0 0 6px;font-size:14.5px;line-height:1.5}'
	. '.mxac-art h3{font-size:22px;margin:4px 0 10px}.mxac-art p{font-size:16.5px;line-height:1.65;margin:0 0 12px}'
	. '.mxac-tc{margin:0 0 10px;padding:12px 14px;border-radius:14px;border:1px solid #d9cffb;background:#faf8ff}.mxac-tc h4{margin:0 0 6px;font-size:16.5px;color:#2a1670}.mxac-tc p{margin:0 0 6px;font-size:15.5px;line-height:1.55}.mxac-tc .tp{font-size:14.5px;color:#4b2fd0}'
	. '.mxac-ue{margin:14px 0;padding:12px 14px;border-radius:14px;background:#e8f6f3;border:1px solid #9fd8cd;color:#0b4a40;font-size:15.5px;line-height:1.55}'
	. '.mxac-nv{display:flex;gap:8px;margin:14px 0 0}.mxac-nv a{flex:1;text-align:center;padding:11px 8px;border-radius:12px;border:1px solid #cfc3f5;background:#fff;color:#4b2fd0!important;font-weight:700;font-size:14.5px;text-decoration:none!important}'
	. '.mxac-fe button{width:100%;padding:14px;border-radius:14px;border:0;background:#2e9e5b;color:#fff;font-weight:800;font-size:16px;cursor:pointer;font-family:inherit}.mxac-fe button.und{background:#fff;color:#2e7d4f;border:2px solid #2e9e5b}'
	. '.mxac-fn{font-size:12.5px;color:#6b678a;text-align:center;margin:14px 0 0}'

	. '.mxac-top{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;margin:0 0 16px}.mxac .mxac-in{padding:16px;border-radius:20px;background:linear-gradient(135deg,#150b3d,#2a1670 55%,#4b2fd0);box-shadow:0 6px 18px rgba(42,22,112,.18);color:#fff}.mxac .mxac-in h2{margin:0;font-size:24px;font-weight:800;line-height:1.15;color:#fff!important}.mxac .mxac-in .mxac-sub{margin:3px 0 12px;font-size:14.5px;color:#d9ccff;white-space:nowrap;overflow:hidden;text-overflow:clip}.mxac .mxac-in .mxac-ew{margin:0 0 4px;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#f7c86a}.mxac .mxac-in p.mxac-tx{margin:0 0 12px;font-size:15.5px;line-height:1.55;color:#fff}'
	. '.mxac .mxac-is{display:grid;gap:8px;margin:0 0 12px}.mxac .mxac-is>div{display:flex;align-items:center;gap:12px;padding:9px 12px;border-radius:14px;background:rgba(255,255,255,.12)}.mxac .mxac-is i{flex:0 0 30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#f7c86a;color:#2a1670;font-style:normal;font-weight:800}.mxac .mxac-is b{display:block;font-size:15px;color:#fff}.mxac .mxac-is small{display:block;font-size:12.5px;color:#d9ccff}'
	. '.mxac .mxac-in .mxac-bar{background:rgba(255,255,255,.2);margin:4px 0 0}.mxac .mxac-in .mxac-bar i{background:#f7c86a}.mxac .mxac-in .mxac-st{color:#fff}'
	. '.mxac .mxac-g{margin:0}.mxac a.mxac-pk{padding:0;gap:0;overflow:hidden;border:3px solid var(--c);background:color-mix(in srgb,var(--c) 7%,#fff);position:relative;min-width:0}.mxac a.mxac-pk .mxac-pi{display:block;min-height:96px;flex:1;background-color:var(--c);background-size:cover;background-position:center}.mxac a.mxac-pk b{padding:8px 11px 0;font-size:15.5px}.mxac a.mxac-pk small{padding:1px 11px 0;font-size:12px}.mxac a.mxac-pk .mxac-bar{margin:7px 11px 0}.mxac a.mxac-pk .mxac-st{margin:3px 11px 10px;font-size:11.5px}.mxac a.mxac-pk.on{background:color-mix(in srgb,var(--c) 7%,#fff);color:#14112b!important;box-shadow:0 0 0 3px var(--c)}.mxac a.mxac-pk.on small,.mxac a.mxac-pk.on .mxac-st{color:#5a567a}.mxac a.mxac-pk.on::after{content:"\2713";position:absolute;top:8px;right:8px;width:26px;height:26px;border-radius:50%;background:var(--c);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;box-shadow:0 2px 6px rgba(0,0,0,.25)}'
	. '.mxac .mxac-p{border:3px solid var(--c);border-radius:20px;overflow:hidden;overflow:clip;scroll-margin-top:44px;background:color-mix(in srgb,var(--c) 6%,#fff)}.mxac .mxac-ph{padding:11px 16px;background:var(--c);color:#fff;font-size:16px;font-weight:800}.mxac .mxac-p>.mxk-card,.mxac .mxac-p>.mxac-gr,.mxac .mxac-p>details,.mxac .mxac-p>.mxac-ach{margin-left:14px;margin-right:14px}.mxac .mxac-p>.mxk-card{margin-top:14px;border:0;background:transparent;padding:0}.mxac .mxac-p>:last-child{margin-bottom:14px}.mxac .mxac-w{background:var(--c)!important}.mxac .mxac-p .mxac-gr{color:var(--c)}.mxac details.mxac-l>summary:after{color:var(--c)}.mxac-n{background:color-mix(in srgb,var(--c) 14%,#fff)!important;color:var(--c)!important}.mxac details.ok .mxac-n{background:#2e9e5b!important;color:#fff!important}'
	. '.mxac .mxac-ik{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;margin:0 0 12px;padding:0;border:0;background:transparent;color:#fff!important;text-align:left;cursor:pointer;box-shadow:none}.mxac .mxac-in.zu .mxac-ik{margin:0}.mxac .mxac-it{display:block;min-width:0;flex:1}.mxac .mxac-it .mxac-sub{margin:3px 0 0}.mxac .mxac-ie{flex:0 0 auto;display:flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.16);color:#fff;font-size:12.5px;font-weight:800}.mxac .mxac-ie i{font-style:normal;font-size:12px}.mxac .mxac-ib[hidden]{display:none}'
	. '@media(max-width:700px){.mxac .mxac-ie span{display:none}.mxac .mxac-ie{width:36px;height:36px;padding:0;justify-content:center}.mxac .mxac-ie i{font-size:15px}}'
	. '@media(min-width:980px){.mxac .mxac-ie{display:none!important}.mxac .mxac-ik{cursor:default}}'
	. '.mxac .mxac-gg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 14px 12px}.mxac .mxac-gg>:last-child:nth-child(2n+1){grid-column:1/-1}.mxac button.mxac-gk{display:flex;flex-direction:column;justify-content:flex-start;align-items:stretch;width:100%;margin:0;padding:10px 12px;border:3px solid var(--c)!important;border-radius:16px;background:color-mix(in srgb,var(--c) 7%,#fff)!important;color:#1d1740!important;text-align:left;cursor:pointer;box-shadow:none;position:relative;min-width:0}.mxac button.mxac-gk b{display:block;font-size:14.5px;font-weight:800;line-height:1.25;color:inherit;padding-right:18px}.mxac button.mxac-gk small{display:block;font-size:12px;color:#5d5878;margin-top:1px}.mxac button.mxac-gk .mxac-gb{display:block;height:6px;border-radius:99px;background:color-mix(in srgb,var(--c) 18%,#fff);margin:7px 0 3px;overflow:hidden}.mxac button.mxac-gk .mxac-gb i{display:block;height:100%;background:var(--c);border-radius:99px}.mxac button.mxac-gk em{display:block;font-style:normal;font-size:11.5px;font-weight:700;color:#5d5878}.mxac button.mxac-gk:after{content:"▾";position:absolute;right:11px;top:9px;font-size:14px;color:var(--c)}.mxac button.mxac-gk.on,.mxac button.mxac-gk.on:hover,.mxac button.mxac-gk.on:focus{background:var(--c)!important;color:#fff!important}.mxac button.mxac-gk.on small,.mxac button.mxac-gk.on em,.mxac button.mxac-gk.on:after{color:#fff}.mxac button.mxac-gk.on .mxac-gb{background:rgba(255,255,255,.3)}.mxac button.mxac-gk.on .mxac-gb i{background:#fff}.mxac button.mxac-gk.on:after{content:"▴"}.mxac .mxac-p>.mxac-gpn{margin:0 14px 14px}.mxac .mxac-gpn>.mxac-gr{display:none}.mxac .mxac-gpn[hidden]{display:none}.mxac .mxac-gpn>details:first-of-type{margin-top:0}'
	. '@media(min-width:700px){.mxac .mxac-gg{grid-template-columns:repeat(3,minmax(0,1fr))}.mxac .mxac-gg>:last-child:nth-child(2n+1){grid-column:auto}.mxac .mxac-gg>:last-child:nth-child(3n+1){grid-column:1/-1}}'
	. '@media(min-width:980px){.mxac .mxac-p[hidden]{display:none!important}.mxac .mxac-p:has(>.mxac-gg){display:grid;grid-template-columns:300px minmax(0,1fr);column-gap:16px;align-items:start}.mxac .mxac-p:has(>.mxac-gg)>.mxac-ph{grid-column:1/-1}.mxac .mxac-p:has(>.mxac-gg)>.mxk-card{grid-column:1/-1;display:grid;grid-template-columns:minmax(0,1fr) auto;column-gap:20px;align-items:center;margin:14px 14px 14px}.mxac .mxac-p:has(>.mxac-gg)>.mxk-card>p{grid-column:1;grid-row:1}.mxac .mxac-p:has(>.mxac-gg)>.mxk-card>.mxac-st{grid-column:1;grid-row:2;margin:6px 0 0}.mxac .mxac-p:has(>.mxac-gg)>.mxk-card>.mxac-w,.mxac .mxac-p:has(>.mxac-gg)>.mxk-card>.mxac-ach{grid-column:2;grid-row:1/span 2;margin:0;padding:14px 22px;white-space:nowrap}.mxac .mxac-p:has(>.mxac-gg)>.mxac-gg{grid-column:1;grid-row:3;grid-template-columns:minmax(0,1fr);gap:9px;margin:0 0 14px 14px;position:sticky;top:60px}.mxac .mxac-p:has(>.mxac-gg)>.mxac-gg>:last-child:nth-child(n){grid-column:auto}.mxac .mxac-p:has(>.mxac-gg) button.mxac-gk{padding:9px 12px}.mxac .mxac-p:has(>.mxac-gg) button.mxac-gk .mxac-gb{margin:6px 0 2px}.mxac .mxac-p:has(>.mxac-gg)>.mxac-gpn{grid-column:2;grid-row:3;margin:0 14px 14px 0}.mxac .mxac-p:has(>.mxac-gg)>.mxac-gpn>.mxac-gr{display:block;margin:0 0 10px;font-size:15px;letter-spacing:.04em}.mxac .mxac-gpn details.mxac-l>summary{padding:9px 14px}.mxac .mxac-gpn details>.mxac-art{max-width:78ch;padding:0 16px 16px}}'
	. '@media(min-width:980px){.mxac-top{grid-template-columns:minmax(0,5fr) minmax(0,7fr);align-items:stretch}.mxac .mxac-g{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:14px;grid-auto-rows:1fr}.mxac a.mxac-pk .mxac-pi{min-height:110px}}'
	. '@media(max-width:700px){.mxac a.mxac-pk{padding:0!important;border-width:3px!important}.mxac a.mxac-pk .mxac-pi{min-height:78px}.mxac a.mxac-pk b{font-size:14px!important;padding:6px 9px 0}.mxac a.mxac-pk small{padding:0 9px;font-size:11px!important}.mxac a.mxac-pk .mxac-bar{margin:5px 9px 0}.mxac a.mxac-pk .mxac-st{margin:3px 9px 8px}.mxac .mxac-in h2{font-size:clamp(18px,5.4vw,24px)}.mxac .mxac-in .mxac-sub{font-size:min(13px,2.9vw)}}'
	. '@media(min-width:980px){html body:has(.mxac),html body #page:has(.mxac){overflow:clip visible!important}}' // sonst bleibt die Kapitelspalte beim Scrollen nicht stehen
	. '</style>' . mxacd_bild_css();
}

function mxacd_intro_js() {
	return '<script>(function(){var r=document.getElementById("mxac-in");if(!r)return;var k=r.querySelector(".mxac-ik"),b=r.querySelector(".mxac-ib"),e=r.querySelector(".mxac-ie");var dk=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:980px)").matches)};var set=function(zu){b.hidden=zu;r.classList.toggle("zu",zu);k.setAttribute("aria-expanded",zu?"false":"true");e.innerHTML=zu?"<i>▼</i><span>Aufklappen</span>":"<i>▲</i><span>Zuklappen</span>"};var z=0;try{z=localStorage.getItem("mxacd_zu")==="1"?1:0}catch(x){}if(!dk()&&z)set(true);k.onclick=function(){if(dk())return;var zu=!b.hidden;set(zu);try{localStorage.setItem("mxacd_zu",zu?"1":"0")}catch(x){}}})();</script>';
}

// Bereiche, Kapitel und Lektionen öffnen, ohne neu zu laden. Jeder Schritt steht in der Adresse, darum geht die Zurück-Taste einen Schritt zurück und verlässt die Academy nicht gleich.
function mxacd_js() {
	return <<<'JS'
<script>(function(){
var r=document.querySelector(".mxac"),g=document.getElementById("mxac-g");if(!r||!g)return;
var pan=function(k){return k?document.getElementById("mxac-p-"+k):null};
var zu=function(el,b){if(el)el.scrollIntoView({behavior:b||"smooth",block:"start"})};
var kap=function(p,n){p.querySelectorAll(".mxac-gk").forEach(function(x){var on=x.getAttribute("data-g")===n;x.classList.toggle("on",on);x.setAttribute("aria-expanded",on?"true":"false")});p.querySelectorAll(".mxac-gpn").forEach(function(x){x.hidden=x.getAttribute("data-g")!==n})};
var bereich=function(k){g.querySelectorAll("a[data-k]").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-k")===k)});r.querySelectorAll(".mxac-p").forEach(function(x){x.hidden=x.id!=="mxac-p-"+k})};
var lektion=function(k,l,b){var d=document.getElementById("mxac-"+k+"-"+l),p=pan(k);if(!d||!p)return false;var q=d.closest(".mxac-gpn");if(q)kap(p,q.getAttribute("data-g"));p.querySelectorAll("details.mxac-l[open]").forEach(function(x){if(x!==d)x.open=false});d.open=true;zu(d,b);return true};
var adr=function(k,l){var u=new URL(location.href);u.hash=k&&l?"mxac-"+k+"-"+l:"";u.searchParams.delete("b");u.searchParams.delete("l");if(k)u.searchParams.set("b",k);if(l)u.searchParams.set("l",l);return u.href};
var merk=function(k,l){try{var u=adr(k,l);if(u!==location.href)history.pushState({mxac:1},"",u)}catch(x){}};
r.addEventListener("click",function(e){
 if(e.metaKey||e.ctrlKey||e.shiftKey)return;
 var a=e.target.closest("a[data-k]");
 if(a){e.preventDefault();var k=a.getAttribute("data-k"),on=a.classList.contains("on");bereich(on?"":k);merk(on?"":k,"");if(!on)zu(pan(k));return}
 var w=e.target.closest("a[data-l]");
 if(w){var p=w.closest(".mxac-p"),bk=p.id.slice(7),l=w.getAttribute("data-l");if(lektion(bk,l,"auto")){e.preventDefault();merk(bk,l)}return}
 var c=e.target.closest(".mxac-gk");
 if(c){var pp=c.closest(".mxac-p"),n=c.classList.contains("on")?"":c.getAttribute("data-g");kap(pp,n);if(n){var q=pp.querySelector('.mxac-gpn[data-g="'+n+'"]');if(q)q.scrollIntoView({behavior:"smooth",block:"nearest"})}}
});
window.addEventListener("popstate",function(){var s=new URLSearchParams(location.search),k=s.get("b")||"",l=s.get("l")||"";if(!pan(k))k="";bereich(k);if(!k){g.scrollIntoView({block:"nearest"});return}if(!l||!lektion(k,l,"auto")){pan(k).querySelectorAll("details.mxac-l[open]").forEach(function(x){x.open=false});zu(pan(k),"auto")}});
var h=document.querySelector("details.mxac-l[open]");if(h&&(location.hash||new URLSearchParams(location.search).get("l")))setTimeout(function(){zu(h,"auto")},60);
})();</script>
JS;
}

function mxacd_html( $uid ) {
	$bs = mxacd_bereiche(); $er = mxacd_erledigt( $uid );
	$bk = isset( $_GET['b'] ) ? sanitize_key( wp_unslash( $_GET['b'] ) ) : ''; $id = isset( $_GET['l'] ) ? sanitize_key( wp_unslash( $_GET['l'] ) ) : '';
	$al = mxacd_alias(); if ( isset( $al[ $bk . ':' . $id ] ) ) { list( $bk, $id ) = explode( ':', $al[ $bk . ':' . $id ] ); } // alter Link auf eine zusammengelegte Lektion
	if ( '' !== $bk && isset( $bs[ $bk ] ) && function_exists( 'mxcs_ans_log' ) ) { mxcs_ans_log( $uid, 'acd:' . $bk ); } // Statistik: Kurs angesehen
	$ges = 0; $fer = 0; $g = '<div class="mxac-g" id="mxac-g">'; $pn = '';
	foreach ( $bs as $b ) {
		list( $n, $a ) = mxacd_zaehle( $b, $er ); $ges += $a; $fer += $n; $auf = $b['slug'] === $bk;
		$g .= '<a class="mxac-b mxac-pk k-' . esc_attr( $b['slug'] ) . ( $auf ? ' on' : '' ) . '" data-k="' . esc_attr( $b['slug'] ) . '" style="--c:' . esc_attr( $b['farbe'] ) . '" href="' . esc_url( mxacd_url( $b['slug'] ) ) . '"><span class="mxac-pi"></span><b>' . esc_html( $b['titel'] ) . '</b><small>' . esc_html( $b['sub'] ) . '</small>'
			. '<div class="mxac-bar"><i style="width:' . ( $a ? round( 100 * $n / $a ) : 0 ) . '%"></i></div><div class="mxac-st">' . (int) $n . ' von ' . (int) $a . ' Lektionen</div></a>';
		$pn .= '<div class="mxac-p" id="mxac-p-' . esc_attr( $b['slug'] ) . '"' . ( $auf ? '' : ' hidden' ) . ' style="--c:' . esc_attr( $b['farbe'] ) . '"><div class="mxac-ph">' . $b['icon'] . ' ' . esc_html( $b['titel'] ) . '</div>' . mxacd_bereich_html( $b, $er, $auf ? $id : '' ) . '</div>';
	}
	$g .= '</div>';
	$h = mxacd_css() . '<div class="mxac">' . ( mxacd_licht() ? '<div class="mxk-card" style="border:2px solid #f3d06b;background:#fffaf0"><p style="margin:0"><b>🎓 Die komplette Academy mit der gesamten Wissensbibliothek ist im Mentor Portal verfügbar, voraussichtlich ab 2027.</b><br>Hier bekommst du eine Kostprobe: eine Lektion pro Bereich.</p></div>' : '' ) . '<div class="mxac-top"><div class="mxac-in" id="mxac-in"><button type="button" class="mxac-ik" aria-expanded="true"><span class="mxac-it"><h2>🎓 Academy</h2><p class="mxac-sub">Das Wichtigste aus unserem Wissen.</p></span><span class="mxac-ie"><i>▲</i><span>Zuklappen</span></span></button><div class="mxac-ib"><p class="mxac-ew">Worum geht es hier?</p><p class="mxac-tx">Wir, Nicki &amp; Jonathan, haben alle unsere Artikel und Videos durchgearbeitet und nur das Wesentliche als Lektionen zusammengestellt, aufgebaut wie ein Kurs.</p><div class="mxac-is"><div><i>1</i><span><b>Bereich wählen</b><small>Träume, Astral, Hypnagogie oder Dissoziation</small></span></div><div><i>2</i><span><b>Lektionen lesen</b><small>Eine nach der anderen, in deinem Tempo</small></span></div><div><i>3</i><span><b>Abschließen</b><small>So siehst du, wie weit du schon bist</small></span></div></div><div class="mxac-st"><b>' . (int) $fer . ' von ' . (int) $ges . ' Lektionen abgeschlossen</b></div><div class="mxac-bar"><i style="width:' . ( $ges ? round( 100 * $fer / $ges ) : 0 ) . '%"></i></div></div></div>' . $g . '</div>' . ( function_exists( 'mxfn_ek' ) ? mxfn_ek( $uid, 'academy', '', 'mxac-fo' ) : '' ) . $pn . mxacd_intro_js()
		. '</div>'
		. mxacd_js();
	return $h;
}

// Unter jeder Lektion: vorige und nächste Lektion, ohne abzuhaken
function mxacd_blaettern( $b, $all, $i ) {
	$k = function ( $l, $t, $c ) use ( $b ) { return '<a class="' . $c . '" data-l="' . esc_attr( $l['id'] ) . '" href="' . esc_url( mxacd_url( $b['slug'], $l['id'] ) ) . '" title="' . esc_attr( $l['t'] ) . '">' . $t . '</a>'; };
	$h = ( isset( $all[ $i - 1 ] ) ? $k( $all[ $i - 1 ], '‹ Vorige Lektion', 'mxac-vo' ) : '' ) . ( isset( $all[ $i + 1 ] ) ? $k( $all[ $i + 1 ], 'Nächste Lektion ›', 'mxac-nx' ) : '' );
	return '' !== $h ? '<div class="mxac-nv">' . $h . '</div>' : '';
}

// Ein Bereich: Fortschritt, Weiter-Vorschlag, Lektionen zum Aufklappen
function mxacd_bereich_html( $b, $er, $offen = '' ) {
	list( $n, $a ) = mxacd_zaehle( $b, $er ); $nx = mxacd_naechste( $b, $er );
	$h = '<div class="mxk-card"><p style="margin:0">' . esc_html( $b['intro'] ) . '</p><div class="mxac-st">' . (int) $n . ' von ' . (int) $a . ' Lektionen abgeschlossen</div>';
	if ( $nx ) { $h .= '<a class="mxac-w" data-l="' . esc_attr( $nx['id'] ) . '" href="' . esc_url( mxacd_url( $b['slug'], $nx['id'] ) ) . '">' . ( $n ? 'Weiter mit Lektion ' : 'Starten mit Lektion ' ) . (int) $nx['nr'] . ': ' . esc_html( $nx['t'] ) . '</a>'; }
	else { $h .= '<div class="mxac-ach" style="background:#f1fbf5;border-color:#a9dfbd;color:#0b4a2a"><b>🎉 Bereich abgeschlossen</b>Alle Lektionen sind durch. Du kannst jederzeit nachlesen und üben.</div>'; }
	$h .= '</div>'; $all = mxacd_lektionen( $b ); $gs = array();
	foreach ( $all as $l ) { $gs[ $l['g'] ][] = $l; }
	$karten = count( $gs ) > 1; $gk = ''; $gp = ''; $gi = 0; $ziel = '';
	foreach ( $gs as $gn => $ls ) { foreach ( $ls as $l ) { if ( $offen && $offen === $l['id'] ) { $ziel = $gn; } } }
	if ( '' === $ziel && $nx ) { $ziel = $nx['g']; }
	foreach ( $gs as $gn => $ls ) {
		$gi++; $gd = 0; foreach ( $ls as $l ) { if ( in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { $gd++; } }
		$h2 = '';
		foreach ( $ls as $l ) {
		$ok = in_array( $b['slug'] . ':' . $l['id'], $er, true );
		$h2 .= '<details class="mxac-l' . ( $ok ? ' ok' : '' ) . '" id="mxac-' . esc_attr( $b['slug'] . '-' . $l['id'] ) . '"' . ( $offen === $l['id'] ? ' open' : '' ) . '><summary><span class="mxac-n">' . ( $ok ? '✓' : (int) $l['nr'] ) . '</span><span class="mxac-lt">' . esc_html( $l['t'] ) . '</span></summary><div class="mxac-art">';
		foreach ( $l['p'] as $p ) { $h2 .= '<p>' . esc_html( $p ) . '</p>'; }
		if ( ! empty( $l['tech'] ) ) {
			foreach ( $l['tech'] as $i => $t ) { $h2 .= '<div class="mxac-tc"><h4>' . ( $i + 1 ) . '. ' . esc_html( $t[0] ) . '</h4><p>' . esc_html( $t[1] ) . '</p>' . ( ! empty( $t[2] ) ? '<p class="tp">💡 ' . esc_html( $t[2] ) . '</p>' : '' ) . '</div>'; }
		}
		if ( ! empty( $l['ue'] ) ) { $h2 .= '<div class="mxac-ue"><b>🎯 Übung</b><br>' . esc_html( $l['ue'] ) . '</div>'; }
		$h2 .= '<form class="mxac-fe" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxacd_fertig"><input type="hidden" name="b" value="' . esc_attr( $b['slug'] ) . '"><input type="hidden" name="l" value="' . esc_attr( $l['id'] ) . '">' . wp_nonce_field( 'mxac', '_wpnonce', true, false )
			. '<button class="' . ( $ok ? 'und' : '' ) . '">' . ( $ok ? '✓ Abgeschlossen (zurücknehmen)' : '✓ Lektion abgeschlossen' ) . '</button></form>' . mxacd_blaettern( $b, $all, (int) $l['nr'] - 1 ) . '</div></details>';
		}
		if ( $karten ) {
			$auf = (string) $gn === (string) $ziel;
			$gk .= '<button type="button" aria-expanded="' . ( $auf ? 'true' : 'false' ) . '" class="mxac-gk' . ( $auf ? ' on' : '' ) . '" data-g="' . $gi . '"><b>' . esc_html( $gn ) . '</b><small>' . count( $ls ) . ' Lektionen</small><span class="mxac-gb"><i style="width:' . round( 100 * $gd / count( $ls ) ) . '%"></i></span><em>' . $gd . ' von ' . count( $ls ) . ' erledigt</em></button>';
			$gp .= '<div class="mxac-gpn" data-g="' . $gi . '"' . ( $auf ? '' : ' hidden' ) . '><div class="mxac-gr">' . esc_html( $gn ) . '</div>' . $h2 . '</div>';
		} else { $gp .= $h2; }
	}
	if ( $karten ) { $h .= '<div class="mxac-gg">' . $gk . '</div>'; }
	$h .= $gp;
	return $h;
}

// Kachel auf der Übersicht, auf dem Handy und in der App (nach dem Nachtlabor)
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! mxacd_sichtbar() ) { return $t; }
	$e = array( 'Academy', mxacd_url() ); $n = array(); $drin = false;
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'nachtlabor' === $k ) { $n['academy'] = $e; $drin = true; } }
	return $drin ? $n : $t + array( 'academy' => $e );
}, 25 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'academy' === $ans && $uid && mxacd_sichtbar() ? mxacd_html( $uid ) : $x; }, 10, 3 );
