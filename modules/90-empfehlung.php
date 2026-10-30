<?php
/**
 * Matrixxer Produktempfehlungen: ruhige Hinweise auf passende Essenzen und Kurse an der richtigen Stelle
 * der Community und am Ende der KI-Analyse. Die Zuordnung (Produkt -> Bereiche) pflegt der Admin selbst.
 * Produkte kommen live aus dem Shop (WooCommerce), kostenlose Produkte werden nie empfohlen.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxem_bereiche() {
	return array(
		'trigger'     => 'Trigger, Aspekte, Glaubenssätze',
		'beobachter'  => 'Beobachter, Realitätssprünge',
		'astral'      => 'Nachtlabor, Klartraum, Astralreisen',
		'meditation'  => 'Meditation, Atmen, Relax',
		'fuelle'      => 'Dankbarkeit, Fülle',
		'schutz'      => 'Schutz und Erdung',
		'liebe'       => 'Liebe und Selbstliebe',
		'flux'        => 'FLUX',
		'dissoziation' => 'Spirituelle Dissoziation',
		'koerper'     => 'Logbuch: Körper',
		'beziehung'   => 'Logbuch: Beziehung',
		'zyklus'      => 'Logbuch: Zyklus allgemein',
		'intimitaet'  => 'Logbuch: Zyklus, Intimität',
	);
}
// Startzuordnung nach Produktname (gilt, solange für ein Produkt noch nichts gespeichert wurde)
function mxem_standard() {
	return array(
		'selfmastery' => array( 'trigger' ), 'mindshift' => array( 'trigger' ), 'ultimate' => array( 'trigger' ),
		'offmatrix' => array( 'beobachter', 'dissoziation' ), 'raus aus der matrix' => array( 'beobachter' ), 'hinter den kulissen' => array( 'beobachter' ),
		'astralreisen lernen kurs' => array( 'astral' ), 'astralreisen seminar' => array( 'astral' ), 'psychicpower' => array( 'astral' ), 'zirbeldrüse' => array( 'astral' ), 'astralreisen reiseservice' => array( 'astral' ),
		'medicon' => array( 'meditation' ), 'harmonix' => array( 'meditation' ), 'sedona' => array( 'meditation' ), 'holistix' => array( 'meditation' ),
		'rich&rise' => array( 'fuelle' ), 'cosmiclove' => array( 'fuelle', 'liebe', 'beziehung' ), 'vitazen' => array( 'koerper' ), 'genosync' => array( 'koerper' ),
		'omniguard' => array( 'schutz' ), 'garden of the gods' => array( 'schutz' ),
		'goddessglow' => array( 'liebe', 'zyklus' ), 'love&eros' => array( 'liebe', 'intimitaet' ),
		'flux infinity' => array( 'flux' ), 'persönliche antworten von flux' => array( 'flux' ),
		'spirituelle dissoziation' => array( 'dissoziation' ),
	);
}
// Alle bezahlten Shop-Produkte: id => array( name, link, art ('essenz'|'kurs'|'andere') )
function mxem_produkte() {
	static $c = null; if ( null !== $c ) { return $c; }
	$c = array(); if ( ! function_exists( 'wc_get_products' ) ) { return $c; }
	$en = function_exists( 'mx_english_product_ids' ) ? array_map( 'intval', (array) mx_english_product_ids() ) : array();
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		if ( (float) $p->get_price() <= 0 || in_array( $p->get_id(), $en, true ) || get_post_meta( $p->get_id(), '_mxtr_source', true ) ) { continue; }
		$sl = wp_get_post_terms( $p->get_id(), 'product_cat', array( 'fields' => 'slugs' ) ); $sl = is_array( $sl ) ? $sl : array();
		$art = in_array( 'energie-essenzen', $sl, true ) ? 'essenz' : ( in_array( 'onlinekurse', $sl, true ) ? 'kurs' : 'andere' );
		$c[ $p->get_id() ] = array( 'name' => html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES, 'UTF-8' ), 'link' => get_permalink( $p->get_id() ), 'art' => $art );
	}
	return $c;
}
// Bereiche je Produkt: gespeicherte Auswahl, sonst Startzuordnung
function mxem_zuord() {
	$s = get_option( 'mxem_zuord', array() ); $s = is_array( $s ) ? $s : array(); $o = array(); $std = mxem_standard();
	foreach ( mxem_produkte() as $id => $p ) {
		if ( isset( $s[ $id ] ) ) { $o[ $id ] = array_values( array_intersect( (array) $s[ $id ], array_keys( mxem_bereiche() ) ) ); continue; }
		$o[ $id ] = array(); $n = function_exists( 'mb_strtolower' ) ? mb_strtolower( $p['name'] ) : strtolower( $p['name'] );
		foreach ( $std as $k => $b ) { if ( false !== strpos( $n, $k ) ) { $o[ $id ] = array_values( array_unique( array_merge( $o[ $id ], $b ) ) ); } }
	}
	return $o;
}
function mxem_gehoert( $uid, $pid ) {
	if ( ! $uid || ! function_exists( 'wc_customer_bought_product' ) || user_can( $uid, 'manage_options' ) ) { return false; }
	$u = get_userdata( $uid ); return $u ? (bool) wc_customer_bought_product( $u->user_email, $uid, $pid ) : false;
}
// Ruhiger Hinweis an einer Stelle der Community
function mxem_hinweis_html( $bereich ) {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$P = mxem_produkte(); $l = array();
	foreach ( mxem_zuord() as $id => $b ) { if ( in_array( $bereich, $b, true ) && isset( $P[ $id ] ) && ! mxem_gehoert( $uid, $id ) ) { $l[] = '<a class="mxem-l" data-p="' . (int) $id . '" href="' . esc_url( $P[ $id ]['link'] ) . '" target="_blank" rel="noopener">' . esc_html( $P[ $id ]['name'] ) . '</a>'; } }
	if ( ! $l ) { return ''; } $l = array_slice( $l, 0, 3 );
	return '<div class="mxem-h" style="margin:14px 0 4px;padding:10px 14px;border-radius:14px;background:#f5f1ff;border:1px solid #d8cdf7;font-size:14.5px;color:#2b1b6e">✨ Passend dazu: ' . implode( ' · ', $l ) . '</div>' . mxem_js();
}
// Mehrere Themen in einem Kasten (Logbuch): Thema: Produkt · Produkt
function mxem_hinweis_themen( $bereiche ) {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$P = mxem_produkte(); $Z = mxem_zuord(); $B = mxem_bereiche(); $z = array();
	foreach ( $bereiche as $b ) {
		$l = array(); foreach ( $Z as $id => $bs ) { if ( in_array( $b, $bs, true ) && isset( $P[ $id ] ) && ! mxem_gehoert( $uid, $id ) ) { $l[] = '<a class="mxem-l" data-p="' . (int) $id . '" href="' . esc_url( $P[ $id ]['link'] ) . '" target="_blank" rel="noopener">' . esc_html( $P[ $id ]['name'] ) . '</a>'; } }
		if ( $l ) { $z[] = '<b>' . esc_html( str_replace( 'Logbuch: ', '', $B[ $b ] ) ) . ':</b> ' . implode( ' · ', array_slice( $l, 0, 3 ) ); }
	}
	if ( ! $z ) { return ''; }
	return '<div class="mxem-h" style="margin:14px 0 4px;padding:10px 14px;border-radius:14px;background:#f5f1ff;border:1px solid #d8cdf7;font-size:14.5px;color:#2b1b6e">✨ Passend dazu<br>' . implode( '<br>', $z ) . '</div>' . mxem_js();
}

// ---------------------------------------------------------------------------
// Empfehlungskarte: auffällige Karte mit Bild und Knopf an jeder passenden Stelle
// ---------------------------------------------------------------------------
// Stelle => Produkte in Reihenfolge (Schlüsselwörter, ohne Leer- und Sonderzeichen, klein)
function mxem_stellen() {
	return apply_filters( 'mxem_stellen', array(
		'woche'       => array( array( 'ultimate' ) ),
		'tagebuch'    => array( array( 'ultimate' ) ),
		'austausch'   => array( array( 'ultimate' ) ),
		'aspekte'     => array( array( 'mindshift' ), array( 'selfmastery' ) ),
		'glaubenssaetze' => array( array( 'mindshift' ), array( 'selfmastery' ), array( 'ultimate' ) ),
		'realitaet'   => array( array( 'offmatrix' ), array( 'rausausdermatrix' ) ),
		'stimmung'    => array( array( 'harmonix' ), array( 'holistix' ) ),
		'zyklus'      => array( array( 'goddessglow' ) ),
		'intimitaet'  => array( array( 'erosvibes' ) ),
		'gefuehle'    => array( array( 'selfmastery' ), array( 'harmonix' ) ),
		'ernaehrung'  => array( array( 'biobalance' ), array( 'nutrishot' ) ),
		'beziehung'   => array( array( 'loveeros' ) ),
		'koerper'     => array( array( 'vitazen' ), array( 'youthboost' ), array( 'genosync' ) ),
		'praxis'      => array( array( 'harmonix' ) ),
		'dank'        => array( array( 'cosmiclove' ), array( 'harmonix' ) ),
		'mittel'      => array( array( 'nutrishot' ), array( 'biobalance' ) ),
		'nachtlabor'  => array( array( 'astralreisen1', 'astralreisenlernen', 'monroe' ) ),
		'traumjournal' => array( array( 'astralreisen1', 'astralreisenlernen', 'monroe' ), array( 'psychicpower' ) ),
		'entspannen'  => array( array( 'medicon' ) ),
		'lehrplan'    => array( array( 'spirituelledissoziation' ), array( 'astralreisen1', 'astralreisenlernen', 'monroe' ) ),
		'relax'       => array( array( 'medicon' ), array( 'harmonix' ) ),
		'flux'        => array( array( '20fragen', 'fragenanflux' ) ),
	) );
}
// Wer ein Produkt schon hat, bekommt der Reihe nach das nächste
function mxem_ausweich() { return apply_filters( 'mxem_ausweich', array( array( 'ultimate' ), array( 'vitazen' ), array( 'harmonix' ), array( 'medicon' ), array( 'selfmastery' ), array( 'holistix' ) ) ); }
function mxem_norm( $t ) { $t = function_exists( 'mb_strtolower' ) ? mb_strtolower( html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' ) ) : strtolower( (string) $t ); return preg_replace( '/[^a-z0-9äöüß]+/u', '', $t ); }
function mxem_finde( $kws ) {
	foreach ( mxem_produkte() as $id => $p ) { $n = mxem_norm( $p['name'] ); foreach ( (array) $kws as $k ) { if ( '' !== $k && false !== strpos( $n, $k ) ) { return (int) $id; } } }
	return 0;
}
function mxem_satz( $id ) {
	$o = get_option( 'mxem_satz', array() ); if ( is_array( $o ) && ! empty( $o[ $id ] ) ) { return (string) $o[ $id ]; }
	$t = trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $id ) ) ); if ( '' === $t ) { return ''; }
	$t = preg_replace( '/\s+/u', ' ', $t ); if ( preg_match( '/^(.{20,160}?[.!?])(\s|$)/u', $t, $m ) ) { return $m[1]; }
	return function_exists( 'mb_substr' ) && mb_strlen( $t ) > 150 ? mb_substr( $t, 0, 147 ) . '…' : $t;
}
function mxem_stil() {
	$st = get_option( 'mxem_stil', 'karte' ); $st = 'banner' === $st ? 'banner' : 'karte';
	if ( isset( $_GET['mxem_stil'] ) && current_user_can( 'manage_options' ) ) { $g = sanitize_key( wp_unslash( $_GET['mxem_stil'] ) ); if ( in_array( $g, array( 'karte', 'banner' ), true ) ) { $st = $g; } }
	return $st;
}
function mxem_karte_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<style>.mxem-k{display:flex;gap:14px;align-items:center;margin:16px 0;padding:14px;border-radius:18px;background:linear-gradient(135deg,#fff8e6,#f1eaff);border:2px solid #d9b24c;color:#2b1b6e;box-shadow:0 2px 10px rgba(124,77,255,.12)}.mxem-k .bi{flex:none;width:92px;height:92px;border-radius:14px;object-fit:cover;background:#fff;display:flex;align-items:center;justify-content:center;font-size:38px}.mxem-k .tx{flex:1;min-width:0}.mxem-k .la{font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#a47f1f;margin:0 0 2px}.mxem-k .na{font-size:19px;font-weight:800;line-height:1.2;margin:0 0 4px;color:#2b1b6e}.mxem-k .sa{font-size:14.5px;line-height:1.4;margin:0 0 10px;color:#3a3170}.mxem-k a.kn,.mxem-b a.kn{display:inline-block;padding:11px 20px;border-radius:999px;background:linear-gradient(135deg,#d9b24c,#a47f1f);color:#fff!important;font-weight:800;font-size:15.5px;text-decoration:none!important}'
		. '.mxem-b{position:relative;display:block;margin:16px 0;border-radius:18px;overflow:hidden;min-height:150px;background:#2b1b6e center/cover no-repeat;color:#fff;box-shadow:0 2px 12px rgba(20,17,43,.25)}.mxem-b .ov{position:absolute;inset:0;background:linear-gradient(90deg,rgba(20,17,43,.9),rgba(20,17,43,.45))}.mxem-b .in{position:relative;padding:20px;max-width:560px}.mxem-b .la{font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#f0d98a;margin:0 0 4px}.mxem-b .na{font-size:22px;font-weight:800;line-height:1.2;margin:0 0 6px;color:#fff}.mxem-b .sa{font-size:15px;line-height:1.4;margin:0 0 12px;color:#f2eeff}'
		. '@media(max-width:520px){.mxem-k{flex-wrap:wrap}.mxem-k .bi{width:72px;height:72px}.mxem-k a.kn{display:block;text-align:center}.mxem-b .in{padding:16px}}</style>';
}
// $stellen: Name der Stelle oder Liste von Stellen (je Stelle eine Karte)
function mxem_karte( $stellen ) {
	$uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'wc_get_products' ) ) { return ''; }
	$gezeigt = array(); $S = mxem_stellen(); $h = '';
	foreach ( (array) $stellen as $stelle ) {
		if ( empty( $S[ $stelle ] ) ) { continue; }
		$kand = array(); foreach ( $S[ $stelle ] as $kws ) { $id = mxem_finde( $kws ); if ( $id && ! mxem_gehoert( $uid, $id ) && ! isset( $gezeigt[ $id ] ) ) { $kand[] = $id; } }
		$wahl = 0; if ( $kand ) { $wahl = $kand[0]; }
		if ( ! $wahl && 'flux' !== $stelle ) { foreach ( mxem_ausweich() as $kws ) { $id = mxem_finde( $kws ); if ( $id && ! mxem_gehoert( $uid, $id ) && ! isset( $gezeigt[ $id ] ) ) { $wahl = $id; break; } } }
		if ( ! $wahl ) { continue; }
		$gezeigt[ $wahl ] = 1; $P = mxem_produkte(); $p = $P[ $wahl ]; $bild = get_the_post_thumbnail_url( $wahl, 'large' ); $satz = mxem_satz( $wahl );
		$link = '<a class="kn mxem-l" data-p="' . (int) $wahl . '" href="' . esc_url( $p['link'] ) . '" target="_blank" rel="noopener">Ansehen</a>';
		if ( 'austausch' === $stelle ) { // im Austausch nur eine kleine Zeile mit Link, kein großes Bild
			$h .= '<p class="mxem-z" style="margin:12px 0;padding:10px 14px;border-radius:12px;background:#f6f2ff;font-size:14px;line-height:1.4;color:#2b1b6e">&#10024; Dazu passt: <a class="mxem-l" data-p="' . (int) $wahl . '" href="' . esc_url( $p['link'] ) . '" target="_blank" rel="noopener" style="font-weight:800;color:#4b2fd0">' . esc_html( $p['name'] ) . '</a>' . ( '' !== $satz ? ' &ndash; ' . esc_html( mxfd_kurz_satz( $satz ) ) : '' ) . '</p>';
			continue;
		}
		if ( 'banner' === mxem_stil() ) {
			$h .= '<div class="mxem-b"' . ( $bild ? ' style="background-image:url(' . esc_url( $bild ) . ')"' : '' ) . '><div class="ov"></div><div class="in"><p class="la">✨ Dazu passt</p><p class="na">' . esc_html( $p['name'] ) . '</p>' . ( '' !== $satz ? '<p class="sa">' . esc_html( $satz ) . '</p>' : '' ) . $link . '</div></div>';
		} else {
			$h .= '<div class="mxem-k">' . ( $bild ? '<img class="bi" src="' . esc_url( $bild ) . '" alt="" loading="lazy">' : '<span class="bi">✨</span>' ) . '<div class="tx"><p class="la">✨ Dazu passt</p><p class="na">' . esc_html( $p['name'] ) . '</p>' . ( '' !== $satz ? '<p class="sa">' . esc_html( $satz ) . '</p>' : '' ) . $link . '</div></div>';
		}
	}
	return '' === $h ? '' : mxem_karte_css() . $h . mxem_js();
}

function mxem_js() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<script>document.addEventListener("click",function(e){var a=e.target.closest(".mxem-l");if(!a)return;try{var f=new FormData();f.append("action","mxem_k");f.append("p",a.getAttribute("data-p"));navigator.sendBeacon("' . esc_js( admin_url( 'admin-ajax.php' ) ) . '",f)}catch(x){}});</script>';
}
add_action( 'wp_ajax_mxem_k', function () {
	$p = (int) ( $_POST['p'] ?? 0 ); if ( ! $p || ! isset( mxem_produkte()[ $p ] ) ) { wp_send_json_success(); }
	$k = get_option( 'mxem_klick', array() ); $k = is_array( $k ) ? $k : array(); $k[ $p ] = array_slice( array_merge( (array) ( $k[ $p ] ?? array() ), array( time() ) ), -300 );
	update_option( 'mxem_klick', $k, false ); wp_send_json_success();
} );

// --- KI-Analyse: erlaubte Produkte und Links ---
function mxem_ki_liste() {
	$P = mxem_produkte(); $B = mxem_bereiche(); $o = array();
	foreach ( mxem_zuord() as $id => $b ) { if ( $b && isset( $P[ $id ] ) ) { $o[] = '- ' . $P[ $id ]['name'] . ' (' . ( 'kurs' === $P[ $id ]['art'] ? 'Kurs' : ( 'essenz' === $P[ $id ]['art'] ? 'Essenz' : 'Angebot' ) ) . '; passt zu: ' . implode( ', ', array_map( function ( $k ) use ( $B ) { return $B[ $k ]; }, $b ) ) . ')'; } }
	return implode( "\n", $o );
}
// "[[Name]]" in der Analyse in einen Link verwandeln
function mxem_ki_links( $esc ) {
	$P = mxem_produkte(); $map = array(); foreach ( $P as $id => $p ) { $map[ esc_html( $p['name'] ) ] = $id; }
	return preg_replace_callback( '/\[\[(.+?)\]\]/u', function ( $m ) use ( $map, $P ) {
		$n = trim( $m[1] ); if ( ! isset( $map[ $n ] ) ) { return $n; } $id = $map[ $n ];
		return '<a class="mxem-l" data-p="' . (int) $id . '" href="' . esc_url( $P[ $id ]['link'] ) . '" target="_blank" rel="noopener"><b>' . $n . '</b></a>' . mxem_js();
	}, $esc );
}

// --- Admin: Zuordnung ---
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxem_fe'] ) || is_admin() || ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { return; }
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'mxem' ) ) { wp_safe_redirect( mxap_url( array( 'bereich' => 'empfehlung' ) ) ); exit; }
	$neu = array(); $gueltig = array_keys( mxem_bereiche() );
	foreach ( mxem_produkte() as $id => $p ) { $neu[ $id ] = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $_POST['b'][ $id ] ?? array() ) ), $gueltig ) ); }
	update_option( 'mxem_zuord', $neu, false );
	update_option( 'mxem_stil', 'banner' === ( $_POST['stil'] ?? '' ) ? 'banner' : 'karte', false );
	$sz = array(); foreach ( (array) ( $_POST['satz'] ?? array() ) as $pid => $t ) { $t = mb_substr( trim( sanitize_text_field( wp_unslash( $t ) ) ), 0, 160 ); if ( '' !== $t ) { $sz[ (int) $pid ] = $t; } } update_option( 'mxem_satz', $sz, false );
	if ( function_exists( 'mxap_melde' ) ) { mxap_melde( get_current_user_id(), 'Gespeichert.' ); }
	wp_safe_redirect( mxap_url( array( 'bereich' => 'empfehlung' ) ) ); exit;
}, 5 );
function mxem_admin_html() {
	$P = mxem_produkte(); $Z = mxem_zuord(); $B = mxem_bereiche(); $K = get_option( 'mxem_klick', array() ); $K = is_array( $K ) ? $K : array(); $vor = time() - 30 * DAY_IN_SECONDS;
	$n_z = count( array_filter( $Z ) );
	$h = '<div class="mxk-card"><h3>Produktzuordnung</h3><p class="mxk-small" style="margin:0 0 6px"><b>' . count( $P ) . ' bezahlte Produkte gefunden, ' . $n_z . ' davon zugeordnet.</b> Als Admin siehst du die Hinweise immer, auch bei Produkten, die du selbst besitzt.</p><p class="mxk-small" style="margin:0">Hier legst du fest, bei welchen Bereichen der Community ein Produkt empfohlen wird. Die KI-Analyse darf nur Produkte nennen, die mindestens einem Bereich zugeordnet sind. Kostenlose Produkte erscheinen hier nicht. Neue Produkte aus dem Shop stehen automatisch in der Liste.</p></div>';
	$st = get_option( 'mxem_stil', 'karte' ); $sa = get_option( 'mxem_satz', array() ); $sa = is_array( $sa ) ? $sa : array();
	$h .= '<form method="post"><input type="hidden" name="mxem_fe" value="1"><p style="margin:10px 0 4px"><b>Darstellung der Empfehlung</b> (zum Ansehen hänge <code>?mxem_stil=banner</code> oder <code>?mxem_stil=karte</code> an eine Seite):</p><label style="display:block"><input type="radio" name="stil" value="karte"' . ( 'banner' === $st ? '' : ' checked' ) . '> Karte mit Bild und Knopf</label><label style="display:block;margin-bottom:10px"><input type="radio" name="stil" value="banner"' . ( 'banner' === $st ? ' checked' : '' ) . '> Banner mit Bild im Hintergrund</label><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'mxem' ) ) . '">';
	foreach ( array( 'essenz' => 'Essenzen', 'kurs' => 'Kurse', 'andere' => 'Weitere Angebote' ) as $art => $tit ) {
		$z = ''; foreach ( $P as $id => $p ) { if ( $p['art'] !== $art ) { continue; }
			$k30 = count( array_filter( (array) ( $K[ $id ] ?? array() ), function ( $t ) use ( $vor ) { return $t >= $vor; } ) );
			$z .= '<div class="mxk-card" style="padding:12px 14px"><p style="margin:0 0 6px"><b>' . esc_html( $p['name'] ) . '</b>' . ( $Z[ $id ] ? '' : ' <span class="mxk-small">(noch nicht zugeordnet)</span>' ) . ' <span class="mxk-small">· Klicks in 30 Tagen: ' . $k30 . '</span></p><div class="mxap-opt" style="margin:0">';
			$z .= '<p style="margin:0 0 6px"><input type="text" name="satz[' . (int) $id . ']" value="' . esc_attr( $sa[ $id ] ?? '' ) . '" maxlength="160" placeholder="Satz für die Karte (leer = Kurzbeschreibung aus dem Shop)" style="width:100%"></p>';
			foreach ( $B as $bk => $bl ) { $z .= '<label><input type="checkbox" name="b[' . (int) $id . '][]" value="' . esc_attr( $bk ) . '"' . ( in_array( $bk, $Z[ $id ], true ) ? ' checked' : '' ) . '><span>' . esc_html( $bl ) . '</span></label>'; }
			$z .= '</div></div>';
		}
		if ( $z ) { $h .= '<h4 style="margin:16px 0 6px">' . esc_html( $tit ) . '</h4>' . $z; }
	}
	return $h . '<button class="mxap-btn" type="submit">Speichern</button></form>';
}

function mxfd_kurz_satz( $t ) { $t = trim( (string) $t ); $p = preg_split( '/(?<=[.!?])\s/u', $t, 2 ); $e = $p[0] ?? $t; return function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $e, 0, 110, '…' ) : substr( $e, 0, 110 ); }
