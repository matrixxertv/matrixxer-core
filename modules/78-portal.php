<?php
/**
 * Portal: eigener, privater Bereich (nur Admin) mit Wissens-KI, Wandel, Klartraum-Unterricht und Uebungsreihen,
 * dazu der Kostenzaehler fuer die KI-Aufrufe (in US-Dollar).
 */
defined( 'ABSPATH' ) || exit;

function mxp_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
function mxp_ansichten() { return array( 'uebung', 'transformation', 'klartraum', 'wissen' ); }
function mxp_url( $a = 'uebung' ) { return mxco_url( array( 'ansicht' => $a ) ); }

// ---------------------------------------------------------------------------
// Kostenzaehler
// ---------------------------------------------------------------------------
function mxp_tags() { return array( 'wissen' => 'Wissens-KI', 'wandel' => 'Wandel', 'klartraum' => 'Klartraum-Unterricht', 'admin' => 'Admin-Helfer' ); }
function mxp_preise() {
	// US-Dollar pro 1 Million Tokens (Claude Sonnet 5): Eingabe, Ausgabe, Cache lesen, Cache schreiben
	return apply_filters( 'mxp_preise', array( 'in' => 2.0, 'out' => 10.0, 'cread' => 0.2, 'cwrite' => 2.5 ) );
}
function mxp_kosten_log( $tag, $u ) {
	$tag = sanitize_key( $tag ); if ( '' === $tag ) { $tag = 'wissen'; }
	$d = array( (int) ( $u['input_tokens'] ?? 0 ), (int) ( $u['output_tokens'] ?? 0 ), (int) ( $u['cache_read_input_tokens'] ?? 0 ), (int) ( $u['cache_creation_input_tokens'] ?? 0 ) );
	$o = get_option( 'mxp_kosten', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$m = wp_date( 'Y-m' );
	foreach ( array( 'gesamt', $m ) as $z ) {
		$x = isset( $o[ $z ][ $tag ] ) ? $o[ $z ][ $tag ] : array( 0, 0, 0, 0, 0 );
		foreach ( $d as $i => $v ) { $x[ $i ] += $v; }
		$x[4] += 1; $o[ $z ][ $tag ] = $x;
	}
	if ( ! isset( $o['seit'] ) ) { $o['seit'] = wp_date( 'Y-m-d' ); }
	update_option( 'mxp_kosten', $o, false );
}
function mxp_betrag( $x ) {
	$p = mxp_preise();
	return ( $x[0] * $p['in'] + $x[1] * $p['out'] + $x[2] * $p['cread'] + $x[3] * $p['cwrite'] ) / 1000000;
}
function mxp_usd( $v ) {
	if ( $v > 0 && $v < 0.01 ) { return '< 0,01 $'; }
	return number_format( $v, 2, ',', '.' ) . ' $';
}
function mxp_kosten_html() {
	$o = get_option( 'mxp_kosten', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$m = wp_date( 'Y-m' ); $leer = array( 0, 0, 0, 0, 0 );
	$h = '<div class="mxk-card mxp-kosten"><h3>Kostenzähler (KI)</h3><p class="mxk-small">Was die KI-Aufrufe bei Anthropic bisher gekostet haben, in US-Dollar. Gezählt wird mit den echten Verbrauchsdaten jeder Antwort.</p><div class="mxp-tab"><div class="mxp-z mxp-kopf"><span></span><span>Dieser Monat</span><span>Insgesamt</span><span>Antworten</span></div>';
	$sm = 0; $sg = 0; $sn = 0;
	foreach ( mxp_tags() as $t => $n ) {
		$a = $o[ $m ][ $t ] ?? $leer; $g = $o['gesamt'][ $t ] ?? $leer; $va = mxp_betrag( $a ); $vg = mxp_betrag( $g ); $sm += $va; $sg += $vg; $sn += $g[4];
		$h .= '<div class="mxp-z"><span>' . esc_html( $n ) . '</span><span>' . esc_html( mxp_usd( $va ) ) . '</span><span>' . esc_html( mxp_usd( $vg ) ) . '</span><span>' . (int) $g[4] . '</span></div>';
	}
	$h .= '<div class="mxp-z mxp-sum"><span>Zusammen</span><span>' . esc_html( mxp_usd( $sm ) ) . '</span><span>' . esc_html( mxp_usd( $sg ) ) . '</span><span>' . (int) $sn . '</span></div></div>';
	$seit = isset( $o['seit'] ) ? date_i18n( 'j. F Y', strtotime( $o['seit'] . ' 12:00' ) ) : 'jetzt';
	return $h . '<p class="mxk-small">Gezählt seit ' . esc_html( $seit ) . '. Das ist eine Berechnung mit dem Preis von Sonnet 5 (2 $ pro Million Eingabe-Token, 10 $ pro Million Ausgabe-Token). Maßgeblich ist immer die Rechnung in deinem Anthropic-Konto.</p></div>';
}

// ---------------------------------------------------------------------------
// Aussehen
// ---------------------------------------------------------------------------
function mxp_css() {
	return '<style>'
	. '.mxp-mini{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin:0 0 16px}'
	. '.mxp-mini a{display:flex;flex-direction:column;align-items:center;gap:2px;padding:10px 2px;border-radius:14px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;font-size:12.5px;font-weight:700;line-height:1.2;text-align:center}'
	. '.mxp-mini a i{font-style:normal;font-size:22px;line-height:1.1}.mxp-mini a.is-on{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;border-color:rgba(255,255,255,.4)}'
	. '.mxp-tab{margin:10px 0}.mxp-z{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) minmax(0,1fr) minmax(0,.7fr);gap:8px;padding:8px 0;border-bottom:1px solid rgba(128,128,160,.3);font-size:15px;text-align:left}'
	. '.mxp-z span+span{text-align:right}.mxp-kopf{font-size:12.5px;opacity:.75;font-weight:700}.mxp-sum{font-weight:800;border-bottom:0}'
	. '@media(max-width:520px){.mxp-z{font-size:13.5px;gap:4px}}'
	. '</style>';
}
function mxp_mini( $aktiv ) {
	$t = array( 'wissen' => array( '🧠', 'Wissens-KI' ), 'transformation' => array( '🦋', 'Wandel' ), 'klartraum' => array( '🌌', 'Klartraum' ), 'uebung' => array( '🎯', 'Übungsreihen' ) );
	$o = mxp_css() . '<nav class="mxp-mini" aria-label="Portal">';
	foreach ( $t as $k => $x ) { $o .= '<a class="' . ( $k === $aktiv ? 'is-on' : '' ) . '" href="' . esc_url( mxp_url( $k ) ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '><i>' . $x[0] . '</i>' . esc_html( $x[1] ) . '</a>'; }
	return $o . '</nav>';
}

// Mini-Kacheln des Portals statt der Community-Reiter
add_filter( 'mxco_tabs_html', function ( $h, $aktiv, $t ) {
	return mxp_ok() && in_array( $aktiv, mxp_ansichten(), true ) ? mxp_mini( $aktiv ) : $h;
}, 20, 3 );

// Zugang: nur die Admin-Person. Alle anderen sehen nur den Hinweis.
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( ! in_array( $ans, mxp_ansichten(), true ) ) { return $x; }
	if ( ! mxp_ok() ) { return '<div class="mxk-card"><h3>&#129517; ' . esc_html( function_exists( 'mxu_name' ) ? mxu_name() : 'Portal' ) . '</h3><p>Das Portal ist ab 2027 verfügbar.</p></div>'; }
	if ( 'wissen' === $ans ) { return function_exists( 'mxw_chat_html' ) ? mxw_chat_html() : '<p>Die Wissens-KI ist nicht aktiv.</p>'; }
	if ( 'uebung' === $ans && empty( $_GET['reihe'] ) && empty( $_GET['meld'] ) && is_string( $x ) ) {
		return mxp_css() . '<h2 class="mxco-titel">&#129517; Portal</h2><p>Dein privater Bereich: Wissens-KI, Wandel, Klartraum-Unterricht und die Übungsreihen.</p>' . preg_replace( '#<h2 class="mxco-titel">.*?</h2><p>.*?</p>#su', '<h3 style="margin:18px 0 6px">Übungsreihen</h3>', $x, 1 );
	}
	return $x;
}, 50, 3 );

// Wandel und Klartraum wohnen im Portal, nicht in der Community
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['transformation'], $t['klartraum'] ); return $t; }, 1000 );

// Portal-Kachel auf jeder Seite, direkt neben Admin (statt des alten Reiters)
add_filter( 'mxco_tabs', function ( $t ) {
	unset( $t['uebung'] );
	if ( mxp_ok() ) { $t['portal'] = array( 'Portal', mxp_url() ); }
	return $t;
}, 1001 );
