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
function mxp_tags() { return array( 'wissen' => 'Wissens-KI', 'wandel' => 'Wandel', 'klartraum' => 'Klartraum-Unterricht', 'analyse' => 'Meine Analyse (alle Nutzer)', 'trigger' => 'Trigger-Vorschläge (alle Nutzer)', 'admin' => 'Admin-Helfer', 'stress' => 'Ruhepol', 'durchlauf' => 'Durchlauf (Beobachter)', 'traumdeutung' => 'Traumdeutung', 'aspekte' => 'Aspekte-Helfer (Beobachter)' ); }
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
	// Alles, was nicht in der Liste steht (zum Beispiel Alma oder Flux), kommt unter „Weitere“ dazu, damit die Summe stimmt
	$bek = mxp_tags(); $wm = $leer; $wg = $leer;
	foreach ( (array) ( $o[ $m ] ?? array() ) as $t => $a ) { if ( ! isset( $bek[ $t ] ) && is_array( $a ) ) { foreach ( $a as $i => $v ) { $wm[ $i ] += $v; } } }
	foreach ( (array) ( $o['gesamt'] ?? array() ) as $t => $g ) { if ( ! isset( $bek[ $t ] ) && is_array( $g ) ) { foreach ( $g as $i => $v ) { $wg[ $i ] += $v; } } }
	if ( $wg[4] > 0 ) { $va = mxp_betrag( $wm ); $vg = mxp_betrag( $wg ); $sm += $va; $sg += $vg; $sn += $wg[4]; $h .= '<div class="mxp-z"><span>Weitere (Alma, Flux u. a.)</span><span>' . esc_html( mxp_usd( $va ) ) . '</span><span>' . esc_html( mxp_usd( $vg ) ) . '</span><span>' . (int) $wg[4] . '</span></div>'; }
	$h .= '<div class="mxp-z mxp-sum"><span>Zusammen</span><span>' . esc_html( mxp_usd( $sm ) ) . '</span><span>' . esc_html( mxp_usd( $sg ) ) . '</span><span>' . (int) $sn . '</span></div></div>';
	$seit = isset( $o['seit'] ) ? date_i18n( 'j. F Y', strtotime( $o['seit'] . ' 12:00' ) ) : 'jetzt';
	// Preisgrundlage: Kosten je Durchlauf und je Ruhepol-Antwort
	$dl = (int) get_option( 'mxdl_starts', 0 ); $dg = $o['gesamt']['durchlauf'] ?? $leer; $rg = $o['gesamt']['stress'] ?? $leer;
	$h .= '<div class="mxp-tab"><b>Als Preisgrundlage</b>';
	$h .= '<div class="mxp-z"><span>Durchlauf: Ø pro Start</span><span></span><span>' . ( $dl > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dl ) ) : 'noch keine Daten' ) . '</span><span>' . $dl . '</span></div>';
	$h .= '<div class="mxp-z"><span>Durchlauf: Ø pro KI-Antwort</span><span></span><span>' . ( $dg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $dg[4] . '</span></div>';
	$h .= '<div class="mxp-z"><span>Ruhepol: Ø pro KI-Aufruf</span><span></span><span>' . ( $rg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $rg ) / $rg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $rg[4] . '</span></div></div>';
	return $h . '<p class="mxk-small">Gezählt seit ' . esc_html( $seit ) . '. Das ist eine Berechnung mit dem Preis von Sonnet 5 (2 $ pro Million Eingabe-Token, 10 $ pro Million Ausgabe-Token). Maßgeblich ist immer die Rechnung in deinem Anthropic-Konto.</p></div>';
}

// ---------------------------------------------------------------------------
// Aussehen
// ---------------------------------------------------------------------------
function mxp_css() {
	return '<style>'
	. '.mxp-mini{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;margin:16px 0 18px;padding-top:14px;border-top:1px solid rgba(128,128,160,.3)}'
	. '.mxp-mini a{display:flex;flex-direction:column;align-items:center;gap:2px;padding:10px 2px;border-radius:14px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;font-size:12.5px;font-weight:700;line-height:1.2;text-align:center}'
	. '.mxp-mini a i{font-style:normal;font-size:22px;line-height:1.1}.mxp-mini a.is-on{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;border-color:rgba(255,255,255,.4)}'
	. '.mxp-tab{margin:10px 0}.mxp-z{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) minmax(0,1fr) minmax(0,.7fr);gap:8px;padding:8px 0;border-bottom:1px solid rgba(128,128,160,.3);font-size:15px;text-align:left}'
	. '.mxp-z span+span{text-align:right}.mxp-kopf{font-size:12.5px;opacity:.75;font-weight:700}.mxp-sum{font-weight:800;border-bottom:0}'
	. '@media(max-width:520px){.mxp-z{font-size:13.5px;gap:4px}.mxp-mini{gap:4px}.mxp-mini a{font-size:10.5px;padding:8px 1px;border-radius:12px;letter-spacing:-.2px}.mxp-mini a i{font-size:19px}}'
	. '</style>';
}
function mxp_mini( $aktiv ) {
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$reihe = isset( $_GET['reihe'] ) ? sanitize_key( wp_unslash( $_GET['reihe'] ) ) : '';
	if ( 'uebung' === $aktiv ) { $aktiv = in_array( $reihe, array( 'astral', 'dissoziation' ), true ) ? $reihe : ( 'luzid' === $reihe ? 'klartraum' : '' ); }
	$t = array(
		'wissen' => array( '🧠', 'AI-Mind', mxp_url( 'wissen' ) ),
		'transformation' => array( '🦋', 'Wandel', mxp_url( 'transformation' ) ),
		'klartraum' => array( '🌙', 'Klartraum', mxp_url( 'klartraum' ) ),
		'astral' => array( '🌌', 'Astral', isset( $akt['astral'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : mxp_url( 'uebung' ) ),
		'dissoziation' => array( '🧘', 'Dissoziation', isset( $akt['dissoziation'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : mxp_url( 'uebung' ) ),
	);
	$o = mxp_css() . '<nav class="mxp-mini" aria-label="Portal">';
	foreach ( $t as $k => $x ) { $o .= '<a class="' . ( $k === $aktiv ? 'is-on' : '' ) . '" href="' . esc_url( $x[2] ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '><i>' . $x[0] . '</i>' . esc_html( $x[1] ) . '</a>'; }
	return $o . '</nav>';
}

// Startseite des Portals: goldene Leiste (AI-Mind) und vier Kacheln
function mxp_start_html() {
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$ac = function_exists( 'mxacd_sichtbar' ) && mxacd_sichtbar();
	$k = array(
		array( mxp_url( 'wissen' ), '&#129504;', 'Matrixxer AI-Mind', '', 'Unser Wissen, unsere Stimme. Frag uns, was du willst.', 'Öffnen', 'mxp-kg' ),
	);
	if ( $ac ) { $k[] = array( mxacd_url(), '&#127891;', 'Academy', '', 'Wissen, Lektionen und Techniken zum Nachlesen.', 'Öffnen', '' ); }
	$k = array_merge( $k, array(
		array( mxp_url( 'transformation' ), '&#129419;', 'Transformation', '(Wandel)', 'Dein Weg in die Auflösung, Schritt für Schritt mit Alma.', 'Öffnen' ),
		array( mxp_url( 'klartraum' ), '&#127769;', 'Luzides Träumen', '(Klartraum)', 'Im Traum aufwachen und bewusst handeln, mit Luna als Lehrerin.', 'Öffnen' ),
		array( isset( $akt['astral'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : '', '&#127756;', 'Astralreisen', '', 'Von der tiefen Entspannung bis zum sicheren Reisen.', isset( $akt['astral'] ) ? 'Öffnen' : 'Bald verfügbar' ),
		array( isset( $akt['dissoziation'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : '', '&#129496;', 'Spirituelle Dissoziation', '', 'Innere Stille und der Weg zum wahren Selbst.', isset( $akt['dissoziation'] ) ? 'Öffnen' : 'Bald verfügbar' ),
	) );
	$h = mxp_css() . '<style>.mxp-k.mxp-kg{background:linear-gradient(135deg,#f3d06b,#c99a2e)!important;border-color:transparent;box-shadow:0 4px 16px rgba(201,154,46,.35)}.mxp-k.mxp-kg b,.mxp-k.mxp-kg .t{color:#241a00!important;opacity:1}.mxp-k.mxp-kg em{background:rgba(36,26,0,.15);color:#241a00}.mxp-g4>.mxp-kg:only-child{grid-column:1/-1}.mxp-gold{display:flex;align-items:center;gap:14px;padding:18px 20px;margin:0 0 14px;border-radius:20px;background:linear-gradient(135deg,#f3d06b,#c99a2e)!important;color:#241a00!important;text-decoration:none!important;box-shadow:0 4px 16px rgba(201,154,46,.35)}.mxp-gold i{font-style:normal;font-size:34px;line-height:1}.mxp-gold b{display:block;font-size:1.25rem;color:#241a00}.mxp-gold span{display:block;font-size:.95rem;margin-top:2px;color:#3b2a00}.mxp-gold em{margin-left:auto;font-style:normal;font-weight:800;font-size:1.4rem}'
		. '.mxp-g4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:0 0 16px}.mxp-k{display:flex;flex-direction:column;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);border-radius:20px;padding:22px 20px;color:#fff!important;text-decoration:none!important;min-height:180px}.mxp-k .i{font-size:34px;line-height:1;margin-bottom:10px}.mxp-k b{font-size:1.2rem;color:#fff;line-height:1.25}.mxp-k b small{display:block;font-size:.85rem;font-weight:600;opacity:.75;margin-top:2px}.mxp-k .t{margin:8px 0 12px;color:#fff;opacity:.85;font-size:.95rem;line-height:1.45}.mxp-k em{margin-top:auto;align-self:flex-start;font-style:normal;font-weight:700;font-size:.85rem;background:rgba(255,255,255,.12);padding:6px 12px;border-radius:999px;color:#fff}'
		. '@media(max-width:520px){.mxp-k{padding:16px 14px;min-height:160px}.mxp-k b{font-size:1.05rem}.mxp-k .t{font-size:.88rem}.mxp-gold{padding:14px 16px}}</style>';
	$h .= '<h2 class="mxco-titel">&#129517; Portal</h2>';
	$h .= '<div class="mxp-g4">';
	foreach ( $k as $x ) {
		$in = '<span class="i">' . $x[1] . '</span><b>' . esc_html( $x[2] ) . ( '' !== $x[3] ? '<small>' . esc_html( $x[3] ) . '</small>' : '' ) . '</b><span class="t">' . esc_html( $x[4] ) . '</span><em>' . esc_html( $x[5] ) . '</em>';
		$h .= '' !== $x[0] ? '<a class="mxp-k' . ( ! empty( $x[6] ) ? ' ' . $x[6] : '' ) . '" href="' . esc_url( $x[0] ) . '">' . $in . '</a>' : '<div class="mxp-k">' . $in . '</div>';
	}
	return $h . '</div>';
}

// Mini-Kacheln des Portals statt der Community-Reiter
add_filter( 'mxco_tabs_html', function ( $h, $aktiv, $t ) {
	return mxp_ok() && in_array( $aktiv, mxp_ansichten(), true ) ? mxp_mini( $aktiv ) : $h;
}, 20, 3 );

// Zugang: nur die Admin-Person. Alle anderen sehen nur den Hinweis.
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( ! in_array( $ans, mxp_ansichten(), true ) ) { return $x; }
	if ( ! mxp_ok() ) { return '<div class="mxk-card"><h3>&#129517; ' . esc_html( function_exists( 'mxu_name' ) ? mxu_name() : 'Portal' ) . '</h3><p>Das Portal ist ab 2027 verfügbar.</p></div>'; }
	if ( 'wissen' === $ans ) { return function_exists( 'mxw_chat_html' ) ? mxw_chat_html( true ) : '<p>Die Wissens-KI ist nicht aktiv.</p>'; }
	if ( 'uebung' === $ans && empty( $_GET['reihe'] ) && empty( $_GET['meld'] ) && is_string( $x ) ) { return mxp_start_html(); }
	return $x;
}, 50, 3 );

// Wandel und Klartraum wohnen im Portal, nicht in der Community
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['transformation'], $t['klartraum'] ); return $t; }, 1000 );

// Keine Portal-Kachel unten: der Zugang ist die goldene Leiste auf der Startseite
add_filter( 'mxco_tabs', function ( $t ) {
	unset( $t['uebung'], $t['portal'] );
	return $t;
}, 1001 );
