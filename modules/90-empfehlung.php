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
	if ( function_exists( 'mxap_melde' ) ) { mxap_melde( get_current_user_id(), 'Gespeichert.' ); }
	wp_safe_redirect( mxap_url( array( 'bereich' => 'empfehlung' ) ) ); exit;
}, 5 );
function mxem_admin_html() {
	$P = mxem_produkte(); $Z = mxem_zuord(); $B = mxem_bereiche(); $K = get_option( 'mxem_klick', array() ); $K = is_array( $K ) ? $K : array(); $vor = time() - 30 * DAY_IN_SECONDS;
	$n_z = count( array_filter( $Z ) );
	$h = '<div class="mxk-card"><h3>Produktempfehlungen</h3><p class="mxk-small" style="margin:0 0 6px"><b>' . count( $P ) . ' bezahlte Produkte gefunden, ' . $n_z . ' davon zugeordnet.</b> Als Admin siehst du die Hinweise immer, auch bei Produkten, die du selbst besitzt.</p><p class="mxk-small" style="margin:0">Hier legst du fest, bei welchen Bereichen der Community ein Produkt empfohlen wird. Die KI-Analyse darf nur Produkte nennen, die mindestens einem Bereich zugeordnet sind. Kostenlose Produkte erscheinen hier nicht. Neue Produkte aus dem Shop stehen automatisch in der Liste.</p></div>';
	$h .= '<form method="post"><input type="hidden" name="mxem_fe" value="1"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'mxem' ) ) . '">';
	foreach ( array( 'essenz' => 'Essenzen', 'kurs' => 'Kurse', 'andere' => 'Weitere Angebote' ) as $art => $tit ) {
		$z = ''; foreach ( $P as $id => $p ) { if ( $p['art'] !== $art ) { continue; }
			$k30 = count( array_filter( (array) ( $K[ $id ] ?? array() ), function ( $t ) use ( $vor ) { return $t >= $vor; } ) );
			$z .= '<div class="mxk-card" style="padding:12px 14px"><p style="margin:0 0 6px"><b>' . esc_html( $p['name'] ) . '</b>' . ( $Z[ $id ] ? '' : ' <span class="mxk-small">(noch nicht zugeordnet)</span>' ) . ' <span class="mxk-small">· Klicks in 30 Tagen: ' . $k30 . '</span></p><div class="mxap-opt" style="margin:0">';
			foreach ( $B as $bk => $bl ) { $z .= '<label><input type="checkbox" name="b[' . (int) $id . '][]" value="' . esc_attr( $bk ) . '"' . ( in_array( $bk, $Z[ $id ], true ) ? ' checked' : '' ) . '><span>' . esc_html( $bl ) . '</span></label>'; }
			$z .= '</div></div>';
		}
		if ( $z ) { $h .= '<h4 style="margin:16px 0 6px">' . esc_html( $tit ) . '</h4>' . $z; }
	}
	return $h . '<button class="mxap-btn" type="submit">Speichern</button></form>';
}
