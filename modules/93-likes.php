<?php
/**
 * Likes für Beiträge und Antworten (Austausch und BaseCamp-Beiträge) und "neu"-Markierungen.
 * Likes: ein Herz pro Person und Beitrag, die Namen sind sichtbar. Eigene Beiträge lassen sich nicht liken.
 * Neu: alles von anderen, was seit dem letzten Öffnen der Woche beziehungsweise des Themas dazukam.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxlk_t() { global $wpdb; return $wpdb->prefix . 'mxlk_like'; }
add_action( 'init', function () {
	if ( get_option( 'mxlk_db' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mxlk_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		typ varchar(3) NOT NULL,
		obj bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY einmal (typ,obj,user_id),
		KEY user (user_id)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mxlk_db', '1', false );
}, 8 );

function mxlk_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<style>.mxlk{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:8px 0 2px}.mxlk-b{display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:4px 14px;border-radius:999px;border:1.5px solid #b9a6f5;background:#fff;color:#4b2fd0;font:inherit;font-weight:800;font-size:14.5px;cursor:pointer}.mxlk-b.on{background:#ffe9ee;border-color:#d03a38;color:#b3262b}.mxlk-b[disabled]{cursor:default;opacity:.9}.mxlk-n{font-size:13px;color:#5a567a}'
		. '.mxlk-neu{display:inline-block;margin-left:8px;padding:1px 9px;border-radius:999px;background:#e5252a;color:#fff!important;font:800 11.5px/1.5 sans-serif;vertical-align:middle}'
		. '.mxlk-tk{display:grid;grid-template-columns:repeat(auto-fit,minmax(104px,1fr));gap:8px;margin:12px 0}.mxlk-t{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:62px;padding:8px 4px;border-radius:14px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10);color:inherit!important;text-decoration:none!important;text-align:center;box-sizing:border-box}.mxlk-t i{font-style:normal;font-size:21px;line-height:1}.mxlk-t span{font-size:12px;font-weight:700;line-height:1.15;overflow-wrap:anywhere}.mxlk-t.on{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;border-color:#7c4dff}.mxlk-t .mxlk-neu{position:absolute;top:-6px;right:-4px;margin:0;box-shadow:0 0 0 2px #fff}@media(max-width:640px){.mxlk-tk{grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin:8px 0}.mxlk-t{min-height:50px;padding:5px 2px;gap:1px;border-radius:12px}.mxlk-t i{font-size:17px}.mxlk-t span{font-size:11px;line-height:1.1}}</style>';
}
// Alle Likes eines Typs, einmal geladen: obj => array( user_id, ... )
function mxlk_map( $typ ) {
	static $c = array(); if ( isset( $c[ $typ ] ) ) { return $c[ $typ ]; }
	global $wpdb; $c[ $typ ] = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT obj, user_id FROM ' . mxlk_t() . ' WHERE typ=%s ORDER BY id ASC', $typ ) ) as $r ) { $c[ $typ ][ (int) $r->obj ][] = (int) $r->user_id; }
	return $c[ $typ ];
}
function mxlk_namen( $ids, $uid ) {
	$n = array(); foreach ( $ids as $i ) { $n[] = (int) $i === (int) $uid ? 'dir' : mxco_name( $i ); }
	usort( $n, function ( $a, $b ) { return ( 'dir' === $b ) - ( 'dir' === $a ); } );
	if ( ! $n ) { return ''; } $z = count( $n );
	return 'Gefällt ' . ( $z <= 3 ? implode( ', ', array_slice( $n, 0, $z - 1 ) ) . ( $z > 1 ? ' und ' : '' ) . $n[ $z - 1 ] : implode( ', ', array_slice( $n, 0, 3 ) ) . ' und ' . ( $z - 3 ) . ' weiteren' );
}
// Herz mit Zahl und Namen unter Beitrag (typ: e = Journal-Beitrag, ea = Antwort dazu, ap = Austausch-Beitrag, aa = Austausch-Antwort)
function mxlk_btn( $typ, $obj, $owner, $uid ) {
	if ( ! $uid ) { return ''; }
	$ids = mxlk_map( $typ )[ (int) $obj ] ?? array(); $mine = (int) $owner === (int) $uid;
	if ( $mine && ! $ids ) { return ''; }
	$on = in_array( (int) $uid, $ids, true ); static $js = false; $h = mxlk_css();
	if ( ! $js ) {
		$js = true;
		$h .= '<script>(function(){var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxlk' ) ) . ';document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxlk-b");if(!b||b.disabled)return;var w=b.closest(".mxlk"),f=new FormData();f.append("action","mxlk");f.append("_ajax_nonce",N);f.append("t",w.getAttribute("data-t"));f.append("o",w.getAttribute("data-o"));b.disabled=true;fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){b.disabled=false;if(!j||!j.success)return;b.classList.toggle("on",!!j.data.on);b.setAttribute("aria-pressed",j.data.on?"true":"false");b.querySelector("em").textContent=j.data.n;w.querySelector(".mxlk-n").textContent=j.data.namen}).catch(function(){b.disabled=false})})})();</script>';
	}
	return $h . '<div class="mxlk" data-t="' . esc_attr( $typ ) . '" data-o="' . (int) $obj . '"><button type="button" class="mxlk-b' . ( $on ? ' on' : '' ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '"' . ( $mine ? ' disabled' : '' ) . ' aria-label="Gefällt mir">❤ <em style="font-style:normal">' . count( $ids ) . '</em></button><span class="mxlk-n">' . esc_html( mxlk_namen( $ids, $uid ) ) . '</span></div>';
}
add_action( 'wp_ajax_mxlk', function () {
	check_ajax_referer( 'mxlk' ); global $wpdb; $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$typ = sanitize_key( $_POST['t'] ?? '' ); $obj = (int) ( $_POST['o'] ?? 0 );
	$tab = array(); if ( function_exists( 'mxco_t' ) ) { $tab['e'] = mxco_t( 'eintrag' ); $tab['ea'] = mxco_t( 'antwort' ); } if ( function_exists( 'mxax_t' ) ) { $tab['ap'] = mxax_t( 'post' ); $tab['aa'] = mxax_t( 'antw' ); }
	if ( ! isset( $tab[ $typ ] ) || ! $obj ) { wp_send_json_error(); }
	$owner = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $tab[ $typ ] . ' WHERE id=%d', $obj ) );
	if ( ! $owner || $owner === $uid ) { wp_send_json_error(); }
	$ex = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxlk_t() . ' WHERE typ=%s AND obj=%d AND user_id=%d', $typ, $obj, $uid ) );
	if ( $ex ) { $wpdb->delete( mxlk_t(), array( 'id' => $ex ) ); $on = false; } else { $wpdb->insert( mxlk_t(), array( 'typ' => $typ, 'obj' => $obj, 'user_id' => $uid, 'datum' => current_time( 'mysql' ) ) ); $on = true; }
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . mxlk_t() . ' WHERE typ=%s AND obj=%d ORDER BY id ASC', $typ, $obj ) ) );
	wp_send_json_success( array( 'on' => $on, 'n' => count( $ids ), 'namen' => mxlk_namen( $ids, $uid ) ) );
} );
// Erhaltene Likes einer Person (für Punkte und Abzeichen)
function mxlk_erhalten( $uid ) {
	global $wpdb; $n = 0; $L = mxlk_t(); if ( ! get_option( 'mxlk_db' ) ) { return 0; }
	$q = array();
	if ( function_exists( 'mxco_t' ) ) { $q[] = array( 'e', mxco_t( 'eintrag' ) ); $q[] = array( 'ea', mxco_t( 'antwort' ) ); }
	if ( function_exists( 'mxax_t' ) && get_option( 'mxax_db' ) ) { $q[] = array( 'ap', mxax_t( 'post' ) ); $q[] = array( 'aa', mxax_t( 'antw' ) ); }
	foreach ( $q as $x ) { $n += (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $L l JOIN {$x[1]} o ON l.obj=o.id WHERE l.typ=%s AND o.user_id=%d", $x[0], $uid ) ); }
	return $n;
}

// ---- neu ----
function mxlk_basis( $uid ) { $b = (string) get_user_meta( $uid, 'mxlk_base', true ); if ( '' === $b ) { $b = current_time( 'mysql' ); update_user_meta( $uid, 'mxlk_base', $b ); } return $b; }
function mxlk_seen( $art ) { $s = get_user_meta( get_current_user_id(), 'mxlk_s' . $art, true ); return is_array( $s ) ? $s : array(); }
function mxlk_grenze( $uid, $art, $key ) { $s = mxlk_seen( $art ); $b = mxlk_basis( $uid ); return isset( $s[ $key ] ) && (string) $s[ $key ] > $b ? (string) $s[ $key ] : $b; }
function mxlk_markiere( $art, $keys ) {
	static $q = array(); $q[ $art ] = array_unique( array_merge( $q[ $art ] ?? array(), (array) $keys ) );
	static $reg = false; if ( $reg ) { return; } $reg = true;
	add_action( 'shutdown', function () use ( &$q ) { $u = get_current_user_id(); if ( ! $u ) { return; } foreach ( $q as $a => $ks ) { $s = mxlk_seen( $a ); foreach ( $ks as $k ) { $s[ $k ] = current_time( 'mysql' ); } update_user_meta( $u, 'mxlk_s' . $a, $s ); } } );
}
function mxlk_neu_badge( $n ) { return $n > 0 ? '<span class="mxlk-neu">' . ( $n > 99 ? '99+' : (int) $n ) . ' neu</span>' : ''; }
function mxlk_neu_label( $n ) { return $n ? mxlk_css() . '<span class="mxlk-neu">neu</span>' : ''; }
// BaseCamp-Beiträge: neue Beiträge anderer je Woche
function mxlk_neu_wochen( $uid ) {
	global $wpdb; $o = array(); $b = mxlk_basis( $uid ); $s = mxlk_seen( 'w' );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT woche, datum FROM ' . mxco_t( 'eintrag' ) . ' WHERE geteilt=1 AND user_id<>%d AND datum>%s', $uid, $b ) ) as $r ) {
		if ( ! isset( $s[ (int) $r->woche ] ) || (string) $r->datum > (string) $s[ (int) $r->woche ] ) { $o[ (int) $r->woche ] = ( $o[ (int) $r->woche ] ?? 0 ) + 1; }
	}
	return $o;
}
function mxlk_ist_neu_w( $e, $uid, $w ) { return (int) $e->user_id !== (int) $uid && (string) $e->datum > mxlk_grenze( $uid, 'w', (int) $w ); }
// Austausch: neue Beiträge und Antworten anderer je Thema
function mxlk_neu_themen( $uid ) {
	global $wpdb; $o = array(); if ( ! function_exists( 'mxax_t' ) || ! get_option( 'mxax_db' ) ) { return $o; }
	$b = mxlk_basis( $uid );
	// Gelesen zählt je Beitrag (Feed "Alle Themen") und je Thema (Themenseite): die spätere Grenze gilt
	$gr = function ( $id, $thema ) use ( $uid ) { return function_exists( 'mxfd_grenze' ) ? mxfd_grenze( $uid, 'a' . (int) $id, (string) $thema ) : mxlk_grenze( $uid, 'a', $thema ); };
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, thema, datum FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NULL AND user_id<>%d AND datum>%s', $uid, $b ) ) as $r ) { if ( (string) $r->datum > $gr( $r->id, $r->thema ) ) { $o[ $r->thema ] = ( $o[ $r->thema ] ?? 0 ) + 1; } }
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT p.id AS pid, p.thema AS thema, a.datum AS datum FROM ' . mxax_t( 'antw' ) . ' a JOIN ' . mxax_t( 'post' ) . ' p ON p.id=a.post_id WHERE a.geloescht IS NULL AND p.geloescht IS NULL AND a.user_id<>%d AND a.datum>%s', $uid, $b ) ) as $r ) { if ( (string) $r->datum > $gr( $r->pid, $r->thema ) ) { $o[ $r->thema ] = ( $o[ $r->thema ] ?? 0 ) + 1; } }
	return $o;
}
function mxlk_ist_neu_a( $row, $thema, $uid ) { return (int) $row->user_id !== (int) $uid && (string) $row->datum > mxlk_grenze( $uid, 'a', $thema ); }
// Themen als Kachelreihe im Austausch
function mxlk_themen_reihe( $aktiv, $uid ) {
	$ic = array( 'klartraum' => '🌙', 'astral' => '✨', 'meditation' => '🧘', 'traum' => '💭', 'frage' => '❓', 'erfolg' => '🏆', 'aspekt' => '🎭', 'sprung' => '🌀', 'erlebt' => '🌌', 'sonst' => '💬' );
	$fa = array( '' => '#5f6b86', 'klartraum' => '#3a78d1', 'astral' => '#2f9c95', 'meditation' => '#4f9a45', 'traum' => '#7a8f3a', 'frage' => '#d0813a', 'erfolg' => '#c9982f', 'aspekt' => '#9a6b4a', 'erlebt' => '#3f8aa8', 'sonst' => '#7d8296', 'woche52' => '#6a8a6a' );
	$neu = mxlk_neu_themen( $uid ); $h = mxlk_css() . '<style>.mxlk-tk.mxlk-tk2{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:10px 0 14px}.mxlk-tk2 .mxlk-t{min-height:58px;padding:7px 2px;gap:3px;border-radius:14px;border:2px solid var(--c);background:color-mix(in srgb,var(--c) 9%,#fff)}.mxlk-tk2 .mxlk-t i{font-size:20px}.mxlk-tk2 .mxlk-t span{font-size:10.5px;font-weight:800;line-height:1.15;overflow-wrap:normal!important;word-break:normal;hyphens:manual;max-width:100%;color:color-mix(in srgb,var(--c) 70%,#000)}.mxlk-tk2 .mxlk-t.on{background:var(--c);border-color:var(--c)}.mxlk-tk2 .mxlk-t.on span{color:#fff}.mxlk-tk2 .mxlk-t.w2{grid-column:span 2}@media(min-width:900px){.mxlk-tk.mxlk-tk2{grid-template-columns:repeat(6,minmax(0,1fr))}}</style><div class="mxlk-tk mxlk-tk2">';
	$h .= '<a class="mxlk-t' . ( '' === $aktiv ? ' on' : '' ) . '" style="--c:' . $fa[''] . '" href="' . esc_url( mxax_url() . '#mxax' ) . '"><i>📚</i><span>Alle Themen</span>' . ( array_sum( $neu ) ? mxlk_neu_badge( array_sum( $neu ) ) : '' ) . '</a>';
	foreach ( mxax_themen() as $k => $n ) { $h .= '<a class="mxlk-t' . ( $k === $aktiv ? ' on' : '' ) . '" style="--c:' . ( $fa[ $k ] ?? '#7d8296' ) . '" href="' . esc_url( mxax_url( array( 'thema' => $k ) ) . '#mxax' ) . '"><i>' . ( $ic[ $k ] ?? '💬' ) . '</i><span>' . esc_html( $n ) . '</span>' . mxlk_neu_badge( (int) ( $neu[ $k ] ?? 0 ) ) . '</a>'; }
	$h .= '<a class="mxlk-t w2' . ( 'woche52' === $aktiv ? ' on' : '' ) . '" style="--c:' . $fa['woche52'] . '" href="' . esc_url( mxax_url( array( 'thema' => 'woche52' ) ) . '#mxax' ) . '"><i>📅</i><span>52 Wochen</span></a>';
	return $h . '</div>';
}
