<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Entdecken: die kostenlosen Angebote (Seminar „Was ist die Matrix“, Light Reset, ChangeNow, Mediathek).
 * Wer in der Community angemeldet ist, hat sie automatisch, ohne Digistore-Kauf.
 * Der Zugang steht im Konto unter „Meine Zugänge“ (ein Bereich „Entdecken: Kostenlose Angebote“)
 * und je Angebot unter „Meine Kurse“ bzw. „Meine Zugänge“.
 */

define( 'MXFREI_STAND', 1 ); // höher setzen, wenn später ein weiteres kostenloses Angebot dazukommt: dann bekommen es alle beim nächsten Besuch

// Woo-Produkt (aus „Produkte → Zugang“) → Kurs oder Bereich dahinter
function mxfrei_ziel( $woo ) {
	$map = (array) get_option( 'mxk_produkte', array() );
	foreach ( (array) ( $map[ $woo ] ?? $map[ (string) $woo ] ?? array() ) as $id ) {
		$id = (int) $id;
		if ( $id && 'publish' === get_post_status( $id ) && in_array( get_post_type( $id ), array( 'mx_kurs', 'mx_bereich' ), true ) ) { return $id; }
	}
	return 0;
}

// Die vier Angebote: Schlüssel, Symbol, Titel, Unterzeile, Ziel-ID, Ausweich-Adresse (falls das Ziel noch nicht zugeordnet ist)
function mxfrei_angebote() {
	$m = 'https://matrixxer.com';
	return array(
		array( 'seminar',    '🎓', 'Was ist die Matrix', 'Kostenloses Seminar',  mxfrei_ziel( 27811 ), $m . '/courses/was-ist-die-matrix-kostenfreies-seminar/' ),
		array( 'lightreset', '✨', 'Light Reset',        'FLUX-Transmission',    mxfrei_ziel( 28749 ), $m . '/produkt/flux-light-reset-sanfte-rueckverbindung-mit-deinem-inneren-licht/' ),
		array( 'changenow',  '🎁', 'ChangeNow',          'Essenz von FLUX',      mxfrei_ziel( 25799 ), $m . '/produkt/changenow-geschenk-von-flux/' ),
		array( 'mediathek',  '🎬', 'Mediathek',          'Kongress, Interviews, Frequenzen', function_exists( 'mxmd_aktiv_id' ) ? (int) mxmd_aktiv_id() : 0, function_exists( 'mxmd_basis_url' ) ? mxmd_basis_url() : $m . '/mediathek/' ),
	);
}

// Adresse innerhalb von BaseCamp: ?ansicht=entdecken&a=<angebot>[&l=<lektion>]
function mxfrei_bc_url( $key = '', $lektion = 0 ) {
	return mxco_url( array( 'ansicht' => 'entdecken' ) + ( $key ? array( 'a' => $key ) : array() ) + ( $lektion ? array( 'l' => (int) $lektion ) : array() ) );
}

// Zu welchem Angebot gehört ein Kurs, Bereich oder eine Lektion? ('' = zu keinem)
function mxfrei_key_fuer( $id ) {
	$id = (int) $id;
	if ( 'mx_lektion' === get_post_type( $id ) ) { $id = (int) get_post_meta( $id, '_mxk_kurs', true ); }
	if ( ! $id ) { return ''; }
	foreach ( mxfrei_angebote() as $a ) { if ( $a[4] && (int) $a[4] === $id ) { return $a[0]; } }
	return '';
}

function mxfrei_url( $a, $uid ) {
	return $a[4] ? mxfrei_bc_url( $a[0] ) : $a[5]; // alles bleibt in BaseCamp; nur ohne Zuordnung die alte Produktseite
}

// Solange ein Angebot in BaseCamp angezeigt wird, zeigen alle Links der Kurs-, Lektions- und Bereichsseiten wieder in BaseCamp
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( empty( $GLOBALS['mxfrei_bc'] ) || ! $post || ! in_array( $post->post_type, array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ), true ) ) { return $link; }
	$k = mxfrei_key_fuer( $post->ID );
	return $k ? mxfrei_bc_url( $k, 'mx_lektion' === $post->post_type ? $post->ID : 0 ) : $link;
}, 10, 2 );

// Ein Angebot (oder die Übersicht) innerhalb von BaseCamp anzeigen
function mxfrei_view( $uid ) {
	$key = isset( $_GET['a'] ) ? sanitize_key( wp_unslash( $_GET['a'] ) ) : ''; $ang = null;
	foreach ( mxfrei_angebote() as $a ) { if ( $a[0] === $key && $a[4] ) { $ang = $a; } }
	if ( ! $ang ) { return mxfrei_html( $uid ); }
	$GLOBALS['mxfrei_bc'] = 1; $GLOBALS['mxfq_public'] = 1; // Links bleiben in BaseCamp
	mxfrei_vergeben( $uid );
	$zu = mxco_zurueck( mxfrei_bc_url() );
	$id = (int) $ang[4]; $lek = isset( $_GET['l'] ) ? (int) $_GET['l'] : 0;
	if ( $lek && 'mx_lektion' === get_post_type( $lek ) && mxfrei_key_fuer( $lek ) === $key ) {
		$p = get_post( $lek );
		return '<div class="mxk mxfrei-sicht">' . ( function_exists( 'mxk_render_lektion' ) ? mxk_render_lektion( $p, apply_filters( 'the_content', $p->post_content ) ) : '' ) . '</div>';
	}
	if ( 'mediathek' === $key && function_exists( 'mxmd_html' ) ) {
		return '<div class="mxk mxmd-pub mxfrei-sicht">' . ( isset( $_GET['teil'] ) ? '' : $zu ) . mxmd_html( $uid ) . '</div>'; // in den Unterseiten bringt die Mediathek ihren eigenen Zurück-Knopf mit
	}
	$p = get_post( $id ); $c = apply_filters( 'the_content', $p->post_content );
	$h = '<div class="mxk mxfrei-sicht">' . $zu . '<h2 class="mxco-titel">' . esc_html( get_the_title( $p ) ) . '</h2>';
	if ( 'mx_kurs' === $p->post_type && function_exists( 'mxk_render_kurs' ) ) { return $h . mxk_render_kurs( $p, $c ) . '</div>'; }
	if ( function_exists( 'mxk_render_bereich' ) ) { return $h . mxk_render_bereich( $p, $c ) . '</div>'; }
	return $h . $c . '</div>';
}

// Wer angemeldet ist und eine der alten Adressen öffnet (Konto, E-Mail, Lesezeichen, öffentliche Mediathek), landet in BaseCamp
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_url' ) || isset( $_GET['preview'] ) || isset( $_GET['nobc'] ) ) { return; }
	$ziel = '';
	if ( is_singular( array( 'mx_kurs', 'mx_bereich', 'mx_lektion' ) ) ) {
		$id = (int) get_queried_object_id(); $k = mxfrei_key_fuer( $id );
		if ( $k ) { $ziel = mxfrei_bc_url( $k, 'mx_lektion' === get_post_type( $id ) ? $id : 0 ); }
		elseif ( $id && $id === mxfrei_bereich_id() ) { $ziel = mxfrei_bc_url(); }
	} elseif ( function_exists( 'mxmd_seite_id' ) && mxmd_seite_id() && is_page( mxmd_seite_id() ) ) {
		$ziel = mxfrei_bc_url( 'mediathek' );
		foreach ( array( 'teil', 'kat' ) as $q ) { if ( ! empty( $_GET[ $q ] ) ) { $ziel = add_query_arg( $q, sanitize_key( wp_unslash( $_GET[ $q ] ) ), $ziel ); } }
	}
	if ( '' === $ziel ) { return; }
	if ( ! empty( $_GET['mxk_msg'] ) ) { $ziel = add_query_arg( 'mxk_msg', sanitize_key( wp_unslash( $_GET['mxk_msg'] ) ), $ziel ); }
	wp_safe_redirect( $ziel ); exit;
}, 6 );

// ---------------------------------------------------------------------------
// Der Bereich „Entdecken: Kostenlose Angebote“ (damit der Zugang unter „Meine Zugänge“ steht)
// ---------------------------------------------------------------------------
function mxfrei_bereich_id() {
	$id = (int) get_option( 'mxfrei_bereich', 0 );
	return $id && 'publish' === get_post_status( $id ) ? $id : 0;
}
add_action( 'init', function () {
	if ( mxfrei_bereich_id() || get_option( 'mxfrei_bereich_versucht' ) || ! post_type_exists( 'mx_bereich' ) ) { return; }
	update_option( 'mxfrei_bereich_versucht', 1, false );
	$id = wp_insert_post( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Entdecken: Kostenlose Angebote', 'post_content' => '[mx_entdecken]' ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_mxk_zugang', 'frei' ); update_post_meta( $id, '_mxk_sprache', 'de' );
		update_option( 'mxfrei_bereich', (int) $id, false );
	}
}, 50 );

// Die Angebote sind „kostenlos nach Anmeldung“ (einmalig gesetzt) und die Mediathek-Videos brauchen ein Konto
add_action( 'init', function () {
	if ( get_option( 'mxfrei_frei_1' ) || ! post_type_exists( 'mx_kurs' ) ) { return; }
	$ok = true;
	foreach ( mxfrei_angebote() as $a ) { if ( 'mediathek' !== $a[0] && ! $a[4] ) { $ok = false; } }
	if ( ! $ok ) { return; } // erst wenn alle drei unter „Produkte → Zugang“ zugeordnet sind
	update_option( 'mxfrei_frei_1', 1, false );
	foreach ( mxfrei_angebote() as $a ) { if ( $a[4] ) { update_post_meta( $a[4], '_mxk_zugang', 'frei' ); } }
	$med = function_exists( 'mxmd_aktiv_id' ) ? (int) mxmd_aktiv_id() : 0;
	if ( $med ) {
		foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mxk_kurs', 'meta_value' => $med, 'suppress_filters' => true ) ) as $lid ) { delete_post_meta( $lid, '_mxk_vorschau' ); }
	}
}, 55 );

// ---------------------------------------------------------------------------
// Zugang automatisch vergeben: bei Anmeldung in der Community, bei jedem Login und einmalig für bestehende Mitglieder
// ---------------------------------------------------------------------------
function mxfrei_vergeben( $uid ) {
	$uid = (int) $uid;
	if ( ! $uid || ! function_exists( 'mxk_grant' ) ) { return; }
	$ids = array( mxfrei_bereich_id() );
	foreach ( mxfrei_angebote() as $a ) { $ids[] = (int) $a[4]; }
	foreach ( array_unique( array_filter( $ids ) ) as $id ) { mxk_grant( $uid, $id, 'community' ); }
	update_user_meta( $uid, 'mxfrei_stand', MXFREI_STAND );
}
add_action( 'user_register', 'mxfrei_vergeben', 30 );
add_action( 'wp_login', function ( $login, $user ) { if ( $user && ! empty( $user->ID ) ) { mxfrei_vergeben( $user->ID ); } }, 30, 2 );
add_action( 'init', function () {
	if ( wp_doing_cron() || ! is_user_logged_in() ) { return; }
	$uid = get_current_user_id();
	if ( (int) get_user_meta( $uid, 'mxfrei_stand', true ) < MXFREI_STAND ) { mxfrei_vergeben( $uid ); }
}, 60 );

// ---------------------------------------------------------------------------
// Anzeige: vier gleich große Kacheln (Handy, App und Computer gleich)
// ---------------------------------------------------------------------------
function mxfrei_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>.mxfrei{margin:0 0 18px}.mxfrei h3{margin:0 0 4px!important;font-size:20px!important}.mxfrei .mxfrei-bar{margin:0 0 12px!important;padding:9px 16px;border-radius:12px;color:#fff;font-size:18px!important;font-weight:800}.mxfrei .mxfrei-sub{margin:0 0 12px;font-size:13.5px;opacity:.85}'
		. '.mxfrei a.mxfrei-k[style*="--dc"]{border:2px solid var(--dc)}.mxfrei-g{display:grid;grid-template-columns:repeat(2,1fr);grid-auto-rows:1fr;gap:12px}@media(min-width:700px){.mxfrei-g{grid-template-columns:repeat(4,1fr)}.mxfrei-g.mxfrei-alle{grid-template-columns:repeat(3,1fr)}}'
		. '.mxfrei a.mxfrei-k{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:3px;min-height:112px;padding:14px 10px;border-radius:16px;background:linear-gradient(180deg,#f7ecc9,#e7d29a)!important;border:1px solid #c9a95a;color:#2a1f08!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}'
		. '.mxfrei a.mxfrei-k:active{background:#e0c680!important}.mxfrei .mxfrei-i{font-size:28px;line-height:1}.mxfrei a.mxfrei-k b{display:block;font-size:15.5px;line-height:1.2;color:#2a1f08}.mxfrei a.mxfrei-k span.mxfrei-u{display:block;font-size:12.5px;line-height:1.3;color:#5b4713}'
		. '</style>';
}
// Alle Bereiche, die nicht auf der Startseite stehen (für die Entdecken-Karte und die Entdecken-Seite): FLUX, Tageskarte, Funktionen & Neues, Ruhepol und die kostenlosen Angebote
function mxfrei_alle( $uid, $ohne_med = false ) {
	$t = array();
	if ( function_exists( 'mxco_url' ) ) { $t['flux'] = array( '🔮', 'FLUX', 'Deine Frage der Woche an FLUX', '#a78bfa', mxco_url( array( 'ansicht' => 'flux' ) ), ' data-karte="1"' ); }
	if ( function_exists( 'mxtg_karte' ) && function_exists( 'mxtg_heute' ) && mxtg_karte( mxtg_heute() ) ) { $t['karte'] = array( '🔮', 'Tageskarte', 'Dein Impuls für heute', '#f0c862', '#', ' data-clk="#mxht-kb"' ); }
	if ( function_exists( 'mxnw_kachel' ) ) { $t['neu'] = array( '🧭', 'Funktionen &amp; Neues' . ( function_exists( 'mxnw_ungesehen' ) && mxnw_ungesehen() ? ' <em class="dkb">+1</em>' : '' ), 'Was es gibt und was neu ist', '#5ff0a4', '#', ' data-clk="#mxnw-f"' ); }
	if ( function_exists( 'mxst_sichtbar' ) && mxst_sichtbar() ) { $t['ruhepol'] = array( '🧘', 'Ruhepol', 'Dein Nervensystem beruhigen', '#d19a2e', function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' ) ? mxst_url() : home_url( '/produkt/nervensystem-beruhigen-ruhepol/' ), '' ); }
	foreach ( mxfrei_angebote() as $a ) { if ( $ohne_med && 'mediathek' === $a[0] ) { continue; } $t[ $a[0] ] = array( $a[1], esc_html( $a[2] ), $a[3], '#e7d29a', mxfrei_url( $a, $uid ), in_array( $a[0], array( 'lightreset', 'changenow' ), true ) && $a[4] ? ' data-karte="1"' : ( 'seminar' === $a[0] && $a[4] ? ' data-unten="1"' : '' ) ); }
	unset( $t['ruhepol'] ); // Ruhepol gehört nicht zu Entdecken
	// feste Reihenfolge (zeilenweise von links oben nach rechts unten)
	$o = array();
	foreach ( array( 'seminar', 'changenow', 'lightreset', 'flux', 'karte', 'mediathek', 'neu' ) as $k ) { if ( isset( $t[ $k ] ) ) { $o[] = $t[ $k ]; unset( $t[ $k ] ); } }
	return array_merge( $o, array_values( $t ) );
}
// Inhalte als Karte: dieselbe Seite, aber nur der Inhalt (für das Fenster auf der Entdecken-Seite)
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['mxfrag'] ) || ! is_user_logged_in() || ! function_exists( 'mxco_url' ) ) { return; }
	$uid = get_current_user_id(); $ans = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : ''; $GLOBALS['mxfrag'] = 1; $h = '';
	if ( 'entdecken' === $ans && ! empty( $_GET['a'] ) ) { $h = mxfrei_view( $uid ); }
	elseif ( 'flux' === $ans ) { $x = apply_filters( 'mxco_ansicht', null, 'flux', $uid ); if ( is_string( $x ) ) { $h = $x; } }
	if ( '' === $h ) { return; }
	nocache_headers(); header( 'Content-Type: text/html; charset=utf-8' );
	$extra = ''; // Tabs ([mxtabs]) brauchen ihr Skript und ihre Gestaltung auch im Karten-Fenster
	if ( false !== strpos( $h, 'mxt-body' ) && function_exists( 'mxt_js' ) && function_exists( 'mxt_css' ) ) { $extra = '<style>' . mxt_css() . '</style><script>' . mxt_js() . '</script>'; }
	echo '<div class="mxk mxco mxfrag">' . $h . '</div>' . $extra; exit;
}, 4 );
function mxfrei_karte_js() {
	return '<style>.mxfk-ov{position:fixed;inset:0;z-index:2147482000;background:rgba(10,7,30,.72);display:flex;align-items:center;justify-content:center;padding:16px}.mxfk-c{position:relative;width:100%;max-width:860px;max-height:92vh;overflow:auto;background:#f6f4ff;border-radius:22px;padding:46px 16px 16px;color:#14112b}.mxfk-x{position:absolute;top:8px;right:8px;width:36px;height:36px;border-radius:50%;border:1px solid #cdbfff;background:#fff;color:#2a1670;font-size:16px;cursor:pointer}.mxfk-c .mxfk-l{margin:0;padding:20px;text-align:center}'
		. '.mxfrei-unt{margin:0 0 18px;padding:14px;border-radius:16px;border:2px solid #cdbfff;background:#f6f4ff;color:#14112b}.mxfrei-unt[hidden]{display:none}.mxfrei-unt-x{display:block;margin:0 0 10px auto;padding:8px 14px;border-radius:999px;border:1px solid #cdbfff;background:#fff;color:#2a1670;font-weight:800;cursor:pointer}.mxfrei-unt .mxfk-l{margin:0;padding:20px;text-align:center}'
		. '#mxnw-p:not([hidden]){position:fixed;z-index:2147482000;left:50%;top:50%;transform:translate(-50%,-50%);box-sizing:border-box;width:min(860px,calc(100vw - 24px));max-height:90vh;overflow:auto;background:#f6f4ff;color:#14112b;border-radius:22px;padding:16px;box-shadow:0 0 0 100vmax rgba(10,7,30,.72)}</style>'
		. '<script>(function(){if(window.mxfKarte)return;window.mxfKarte=1;function zu(){var o=document.querySelector(".mxfk-ov");if(o)o.remove()}'
		. 'document.addEventListener("keydown",function(e){if(e.key==="Escape")zu()});'
		. 'document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a.mxfrei-k[data-karte]");if(!a||!window.fetch)return;e.preventDefault();zu();'
		. 'var o=document.createElement("div");o.className="mxfk-ov";var c=document.createElement("div");c.className="mxfk-c";var x=document.createElement("button");x.type="button";x.className="mxfk-x";x.textContent="\u2715";x.setAttribute("aria-label","Schlie\u00dfen");x.onclick=zu;o.addEventListener("click",function(ev){if(ev.target===o)zu()});'
		. 'var l=document.createElement("p");l.className="mxfk-l";l.textContent="L\u00e4dt \u2026";c.appendChild(x);c.appendChild(l);o.appendChild(c);document.body.appendChild(o);'
		. 'var u=a.href+(a.href.indexOf("?")<0?"?":"&")+"mxfrag=1";'
		. 'fetch(u,{credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;return r.text()}).then(function(t){var d=document.createElement("div");d.innerHTML=t;l.remove();c.appendChild(d);d.querySelectorAll("script").forEach(function(s){var n=document.createElement("script");if(s.src)n.src=s.src;else n.textContent=s.textContent;s.parentNode.replaceChild(n,s)})}).catch(function(){location.href=a.href})},true);'
		. 'document.addEventListener("click",function(e){var x=e.target.closest&&e.target.closest(".mxfrei-unt-x");if(x){var p=document.getElementById("mxfrei-unten");if(p)p.hidden=true;return}var a=e.target.closest&&e.target.closest("a.mxfrei-k[data-unten]");if(!a||!window.fetch)return;e.preventDefault();var p=document.getElementById("mxfrei-unten");if(!p)return;var b=p.querySelector(".mxfrei-unt-in");b.innerHTML="";var l=document.createElement("p");l.className="mxfk-l";l.textContent="L\u00e4dt \u2026";b.appendChild(l);p.hidden=false;try{p.scrollIntoView({behavior:"smooth",block:"nearest"})}catch(er){}'
		. 'var u=a.href+(a.href.indexOf("?")<0?"?":"&")+"mxfrag=1";fetch(u,{credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;return r.text()}).then(function(t){b.innerHTML=t;b.querySelectorAll("script").forEach(function(s){var n=document.createElement("script");if(s.src)n.src=s.src;else n.textContent=s.textContent;s.parentNode.replaceChild(n,s)});try{p.scrollIntoView({behavior:"smooth",block:"start"})}catch(er){}}).catch(function(){location.href=a.href})},true)})();</script>';
}
function mxfrei_html( $uid = 0 ) {
	$uid = $uid ? (int) $uid : get_current_user_id();
	if ( ! $uid ) {
		$login = function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' );
		return mxfrei_css() . '<div class="mxfrei"><h3>Entdecken</h3><p class="mxfrei-sub">Seminar, Light Reset, ChangeNow und Mediathek: kostenlos nach der Anmeldung.</p><p><a class="mxk-btn" href="' . esc_url( $login ) . '">Kostenlos in der Community anmelden</a></p></div>';
	}
	mxfrei_vergeben( $uid );
	$h = mxfrei_css() . '<div class="mxfrei"><h3 class="mxfrei-bar" style="background:#c9a13b;color:#2a1f08">Alles auf einen Blick, kostenlose Angebote inklusive</h3><div class="mxfrei-g mxfrei-alle">';
	$kb = ''; $np = '';
	foreach ( mxfrei_alle( $uid, function_exists( 'mxmd_teile' ) ) as $a ) {
		$h .= '<a class="mxfrei-k" style="--dc:' . $a[3] . '" href="' . esc_url( $a[4] ) . '"' . $a[5] . '><span class="mxfrei-i">' . $a[0] . '</span><b>' . $a[1] . '</b><span class="mxfrei-u">' . esc_html( $a[2] ) . '</span></a>';
	}
	$h .= '</div></div>' . mxfrei_karte_js();
	// Mediathek: eigener Bereich mit Überschrift und den vier Kacheln direkt
	if ( function_exists( 'mxmd_teile' ) && function_exists( 'mxfrei_bc_url' ) ) {
		$GLOBALS['mxfrei_bc'] = 1;
		$tm = mxmd_teile(); $nm = array( 'frequenzen' => array( 'Binaurale Beats', 'Frequenzen und Klänge' ), 'kongress' => array( 'Awakening Kongress', 'Global Awakening Onlinekongress' ), 'zoom' => array( 'Zoom Meetings', 'Live-Meetings 2021 bis 2024' ), 'interviews' => array( 'Interviews', 'Mit den Matrixxern' ) );
		$h .= '<style>.mxfrei-med a.mxfrei-k{background:#eaf2ff!important;border:2px solid #6aa7ff!important}.mxfrei-med a.mxfrei-k:active{background:#d6e6ff!important}</style><div class="mxfrei mxfrei-med"><h3 class="mxfrei-bar" style="background:#4f8fee">Mediathek</h3><div class="mxfrei-g">';
		foreach ( array( 'frequenzen', 'kongress', 'zoom', 'interviews' ) as $sl ) {
			if ( ! isset( $tm[ $sl ] ) || ( 'zoom' === $sl && function_exists( 'mxmd_lektionen_fuer' ) && ! mxmd_lektionen_fuer( 'zoom' ) ) ) { continue; }
			$h .= '<a class="mxfrei-k" data-unten="1" href="' . esc_url( mxmd_teil_url( $sl ) ) . '"><span class="mxfrei-i">' . $tm[ $sl ][0] . '</span><b>' . esc_html( $nm[ $sl ][0] ) . '</b><span class="mxfrei-u">' . esc_html( $nm[ $sl ][1] ) . '</span></a>';
		}
		$h .= '</div></div>';
	}
	$h .= '<div class="mxfrei-unt" id="mxfrei-unten" hidden><button type="button" class="mxfrei-unt-x">&#10005; Schließen</button><div class="mxfrei-unt-in"></div></div>';
	// Tageskarte und Funktionen & Neues öffnen ihre Fenster auch hier
	if ( function_exists( 'mxht_karte_btn' ) ) { $h .= '<div hidden>' . mxht_karte_btn( $uid ) . '</div>'; }
	if ( function_exists( 'mxnw_kachel' ) ) { $nk = mxnw_kachel(); $h .= '<div hidden>' . $nk[0] . '</div>' . $nk[1]; }
	$h .= '<script>(function(){if(window.mxfInit)return;window.mxfInit=1;document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a.mxfrei-k[data-clk]");if(!a)return;e.preventDefault();var b=document.querySelector(a.getAttribute("data-clk"));if(b)b.click()})})();</script>';
	return $h;
}
add_shortcode( 'mx_entdecken', function () { return mxfrei_html(); } );

// Kachel „Entdecken“ in der Community (Computer, Handy-Browser, App) und der Inhalt dahinter
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_url' ) ) { return $t; }
	return $t + array( 'entdecken' => array( 'Entdecken', mxco_url( array( 'ansicht' => 'entdecken' ) ) ) ); // die Reihenfolge ordnet 47-app.php (Mein Fortschritt und Einstellungen bleiben am Ende)
}, 30 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'entdecken' === $ans && $uid ? mxfrei_view( $uid ) : $x; }, 10, 3 );
