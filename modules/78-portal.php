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
function mxp_tags() { return array( 'wissen' => 'Wissens-KI', 'wandel' => 'Wandel', 'klartraum' => 'Klartraum-Unterricht', 'analyse' => 'Meine Analyse (alle Nutzer)', 'trigger' => 'Trigger-Vorschläge (alle Nutzer)', 'admin' => 'Admin-Helfer', 'stress' => 'Ruhepol', 'durchlauf' => 'Tiefengespräch (Beobachter)', 'traumdeutung' => 'Traumdeutung', 'aspekte' => 'Aspekte-Helfer (Beobachter)' ); }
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
	if ( function_exists( 'mxp_bud_zaehlen' ) ) { mxp_bud_zaehlen( $tag, $d ); }
	if ( function_exists( 'mxp_cstat' ) ) { mxp_cstat( $tag, $d ); }
}
// Sparmodus: wechselnder Kontext steht hinter dem Gespraech, damit der Verlauf zwischengespeichert werden kann (standardmaessig an)
function mxp_spar_an() { return '0' !== (string) get_option( 'mxp_spar', '1' ); }
// Messung: Kosten und Zwischenspeicher-Anteil getrennt fuer "mit Sparmodus" (ab Einfuehrung), der Rest ("bisher") ergibt sich aus dem Gesamtzaehler
function mxp_cstat( $tag, $d ) {
	if ( ! mxp_spar_an() ) { return; }
	$c = get_option( 'mxp_cstat', array() ); $c = is_array( $c ) ? $c : array(); $x = isset( $c['t'][ $tag ] ) ? $c['t'][ $tag ] : array( 0, 0, 0, 0, 0 );
	foreach ( $d as $i => $v ) { $x[ $i ] += $v; } $x[4] += 1; $c['t'][ $tag ] = $x; if ( empty( $c['seit'] ) ) { $c['seit'] = wp_date( 'Y-m-d' ); }
	update_option( 'mxp_cstat', $c, false );
}
function mxp_betrag( $x ) {
	$p = mxp_preise();
	return ( $x[0] * $p['in'] + $x[1] * $p['out'] + $x[2] * $p['cread'] + $x[3] * $p['cwrite'] ) / 1000000;
}
function mxp_usd( $v ) {
	if ( $v > 0 && $v < 0.01 ) { return '< 0,01 $'; }
	return number_format( $v, 2, ',', '.' ) . ' $';
}

// ---------------------------------------------------------------------------
// KI-Monatsbudget pro Person (gemeinsam fuer alle Portal-Bereiche)
// Zaehlt die echten Kosten jeder Antwort pro Person und Kalendermonat. Ist das Budget aufgebraucht, antwortet die KI bis zum 1. des naechsten Monats nicht mehr.
// Standard: aus. Die Admin-Person ist ausgenommen, ausser sie schaltet "Auch fuer mich pruefen" ein (Test).
// ---------------------------------------------------------------------------
function mxp_bud_tags() { return array( 'wissen', 'wandel', 'klartraum', 'stress', 'durchlauf', 'astral', 'dissoziation' ); }
function mxp_bud_einst() { $e = get_option( 'mxp_bud', array() ); $e = is_array( $e ) ? $e : array(); return array( 'aktiv' => ! empty( $e['aktiv'] ) ? 1 : 0, 'usd' => isset( $e['usd'] ) && (float) $e['usd'] > 0 ? (float) $e['usd'] : 15.0, 'test' => ! empty( $e['test'] ) ? 1 : 0 ); }
function mxp_bud_gilt( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); if ( $uid < 1 ) { return false; }
	$e = mxp_bud_einst(); if ( ! $e['aktiv'] ) { return false; }
	return user_can( $uid, 'manage_options' ) ? (bool) $e['test'] : true;
}
function mxp_bud_verbrauch( $uid ) {
	$m = wp_date( 'Y-m' ); $b = get_user_meta( $uid, 'mxp_bud', true );
	return ( is_array( $b ) && ( $b['m'] ?? '' ) === $m ) ? (float) ( $b['usd'] ?? 0 ) : 0.0;
}
function mxp_bud_zaehlen( $tag, $d ) {
	$uid = get_current_user_id(); if ( $uid < 1 || ! in_array( $tag, mxp_bud_tags(), true ) ) { return; }
	$m = wp_date( 'Y-m' ); $b = get_user_meta( $uid, 'mxp_bud', true ); $b = ( is_array( $b ) && ( $b['m'] ?? '' ) === $m ) ? $b : array( 'm' => $m, 'usd' => 0, 't' => array() );
	$v = mxp_betrag( $d ); $b['usd'] = (float) $b['usd'] + $v; $b['t'][ $tag ] = (float) ( $b['t'][ $tag ] ?? 0 ) + $v;
	update_user_meta( $uid, 'mxp_bud', $b );
}
// Leer = die KI darf antworten. Sonst der Text fuer die Person.
function mxp_bud_pruefen( $tag ) {
	if ( ! in_array( $tag, mxp_bud_tags(), true ) || ! mxp_bud_gilt() ) { return ''; }
	$e = mxp_bud_einst(); if ( mxp_bud_verbrauch( get_current_user_id() ) < $e['usd'] ) { return ''; }
	$next = date_i18n( 'j. F', strtotime( 'first day of next month', current_time( 'timestamp' ) ) );
	return 'Deine Gesprächszeit für diesen Monat ist aufgebraucht. Am ' . $next . ' geht es weiter. Alles bisher Festgehaltene ist gespeichert.';
}
function mxp_bud_balken() {
	if ( ! is_user_logged_in() ) { return ''; }
	$uid = get_current_user_id(); $adm = user_can( $uid, 'manage_options' ); $e = mxp_bud_einst();
	if ( ! $adm && ! $e['aktiv'] ) { return ''; }
	$gilt = mxp_bud_gilt( $uid ); $used = mxp_bud_verbrauch( $uid ); $pct = $e['usd'] > 0 ? min( 100, max( 0, round( $used / $e['usd'] * 100 ) ) ) : 0; $rest = 100 - $pct;
	$farbe = $rest <= 10 ? '#d64545' : ( $rest <= 30 ? '#e0a02b' : '#4caf7d' );
	$next = date_i18n( 'j. F', strtotime( 'first day of next month', current_time( 'timestamp' ) ) );
	$h = '<style>.mxp-bud{margin:0 0 14px;padding:12px 14px;border-radius:14px;background:#f3f0ff;border:1px solid #d9d0ff;color:#241a4d}.mxp-bud b{font-size:14px}.mxp-bud small{display:block;margin-top:4px;font-size:12.5px;opacity:.8}.mxp-bud .ba{height:9px;border-radius:99px;background:#e1dbf7;margin-top:7px;overflow:hidden}.mxp-bud .ba i{display:block;height:100%;border-radius:99px}</style>';
	$h .= '<div class="mxp-bud"><b>💬 Deine Gesprächszeit diesen Monat: noch ' . (int) $rest . ' %</b><div class="ba"><i style="width:' . (int) $rest . '%;background:' . $farbe . '"></i></div>';
	if ( $gilt && $rest <= 10 ) { $h .= '<small>Deine Gesprächszeit ist fast aufgebraucht. Am ' . esc_html( $next ) . ' startet dein neuer Monat.</small>'; }
	elseif ( $gilt ) { $h .= '<small>Gilt gemeinsam für alle Portal-Bereiche. Am ' . esc_html( $next ) . ' startet dein neuer Monat.</small>'; }
	if ( $adm ) { $h .= '<small>' . ( $e['aktiv'] && $e['test'] ? 'Test für dich aktiv' : ( $e['aktiv'] ? 'Als Administratorin hast du kein Limit' : 'Vorschau, das Budget ist noch ausgeschaltet' ) ) . ' · verbraucht ' . esc_html( mxp_usd( $used ) ) . ' von ' . esc_html( mxp_usd( $e['usd'] ) ) . '</small>'; }
	return $h . '</div>';
}
// Speichern per normalem Formular (funktioniert ohne JavaScript, auch in der App)
add_action( 'admin_post_mxp_bud', function () {
	check_admin_referer( 'mxp_bud', 'n' ); if ( ! mxp_ok() ) { wp_die( 'Nur für die Administratorin.' ); }
	$ziel = remove_query_arg( 'mxp_ok', wp_get_referer() ?: home_url( '/community/' ) ); $do = sanitize_key( $_POST['mxp_do'] ?? 'save' );
	if ( 'reset' === $do ) { delete_user_meta( get_current_user_id(), 'mxp_bud' ); }
	else {
		$usd = round( (float) str_replace( ',', '.', (string) ( $_POST['usd'] ?? '' ) ), 2 ); if ( $usd < 1 ) { $usd = 1; } if ( $usd > 500 ) { $usd = 500; }
		update_option( 'mxp_bud', array( 'aktiv' => ! empty( $_POST['aktiv'] ) ? 1 : 0, 'usd' => $usd, 'test' => ! empty( $_POST['test'] ) ? 1 : 0 ), false );
		update_option( 'mxp_spar', ! empty( $_POST['spar'] ) ? '1' : '0', false );
	}
	wp_safe_redirect( add_query_arg( 'mxp_ok', $do, $ziel ) ); exit;
} );
function mxp_bud_admin_html() {
	$e = mxp_bud_einst(); $m = wp_date( 'Y-m' );
	$ok = sanitize_key( $_GET['mxp_ok'] ?? '' ); $ziel = remove_query_arg( 'mxp_ok', ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$h = '<div class="mxk-card" id="mxp-budk"><h3>💬 Gesprächszeit (KI-Monatsbudget) pro Person</h3><p class="mxk-small">Gemeinsames Budget für alle Portal-Bereiche (Wissens-KI, Wandel, Klartraum, Tiefengespräch, Ruhepol, später Astral und Dissoziation). Ist es aufgebraucht, pausiert die KI bis zum 1. des nächsten Monats. Die Person sieht nur Prozent, keine Dollar.</p>';
	if ( 'save' === $ok ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:#e3f7e9;color:#1c7a3d;font-weight:700">✅ Gespeichert.</p>'; }
	if ( 'reset' === $ok ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:#e3f7e9;color:#1c7a3d;font-weight:700">✅ Dein Verbrauch ist zurückgesetzt.</p>'; }
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxp_bud">' . wp_nonce_field( 'mxp_bud', 'n', false, false ) . '<input type="hidden" name="_wp_http_referer" value="' . esc_url( $ziel ) . '">';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="aktiv" value="1"' . ( $e['aktiv'] ? ' checked' : '' ) . '> Budget einschalten</label>';
	$h .= '<label style="display:block;margin:8px 0">Budget pro Person und Monat (US-Dollar) <input type="text" name="usd" inputmode="decimal" value="' . esc_attr( number_format( $e['usd'], 2, ',', '' ) ) . '" style="width:90px;margin-left:8px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px"></label>';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="test" value="1"' . ( $e['test'] ? ' checked' : '' ) . '> Auch für mich als Admin prüfen (zum Testen)</label>';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="spar" value="1"' . ( mxp_spar_an() ? ' checked' : '' ) . '> Sparmodus (bessere Zwischenspeicherung, senkt die KI-Kosten)</label>';
	$h .= '<p style="margin:10px 0 0"><button type="submit" name="mxp_do" value="save" class="mxk-btn">Speichern</button> <button type="submit" name="mxp_do" value="reset" class="mxk-btn" style="background:#efe9ff!important;color:#3b1fb0!important;border:2px solid #7c4dff;font-weight:800;text-shadow:none">Meinen Verbrauch zurücksetzen</button></p></form>';
	// Verbrauch dieses Monats pro Person
	$rows = array();
	foreach ( get_users( array( 'meta_key' => 'mxp_bud', 'fields' => array( 'ID', 'display_name' ), 'number' => 200 ) ) as $us ) {
		$b = get_user_meta( $us->ID, 'mxp_bud', true ); if ( ! is_array( $b ) || ( $b['m'] ?? '' ) !== $m ) { continue; }
		$rows[] = array( $us->display_name, (float) $b['usd'], (array) ( $b['t'] ?? array() ) );
	}
	usort( $rows, function ( $a, $b ) { return $b[1] <=> $a[1]; } );
	if ( $rows ) {
		$nm = mxp_tags(); $h .= '<div class="mxp-tab"><b>Verbrauch diesen Monat</b>';
		foreach ( array_slice( $rows, 0, 20 ) as $r ) {
			$pc = $e['usd'] > 0 ? round( $r[1] / $e['usd'] * 100 ) : 0; $t = array(); arsort( $r[2] );
			foreach ( $r[2] as $k => $v ) { $t[] = ( $nm[ $k ] ?? $k ) . ' ' . mxp_usd( $v ); }
			$h .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1.2fr) minmax(0,.6fr) minmax(0,.6fr)"><span>' . esc_html( $r[0] ) . '<br><small style="opacity:.7">' . esc_html( implode( ' · ', array_slice( $t, 0, 4 ) ) ) . '</small></span><span>' . esc_html( mxp_usd( $r[1] ) ) . '</span><span>' . (int) $pc . ' %</span></div>';
		}
		$h .= '</div>';
	}
	return $h . '</div>';
}
function mxp_kosten_html() {
	$o = get_option( 'mxp_kosten', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$m = wp_date( 'Y-m' ); $leer = array( 0, 0, 0, 0, 0 );
	$h = mxp_bud_admin_html() . '<div class="mxk-card mxp-kosten"><h3>Kostenzähler (KI)</h3><p class="mxk-small">Was die KI-Aufrufe bei Anthropic bisher gekostet haben, in US-Dollar. Gezählt wird mit den echten Verbrauchsdaten jeder Antwort.</p><div class="mxp-tab"><div class="mxp-z mxp-kopf"><span></span><span>Dieser Monat</span><span>Insgesamt</span><span>Antworten</span></div>';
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
	// Preisgrundlage: Kosten je Tiefengespräch und je Ruhepol-Antwort
	$dl = (int) get_option( 'mxdl_starts', 0 ); $dg = $o['gesamt']['durchlauf'] ?? $leer; $rg = $o['gesamt']['stress'] ?? $leer;
	$h .= '<div class="mxp-tab"><b>Als Preisgrundlage</b>';
	$h .= '<div class="mxp-z"><span>Tiefengespräch: Ø pro Start</span><span></span><span>' . ( $dl > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dl ) ) : 'noch keine Daten' ) . '</span><span>' . $dl . '</span></div>';
	$h .= '<div class="mxp-z"><span>Tiefengespräch: Ø pro KI-Antwort</span><span></span><span>' . ( $dg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $dg[4] . '</span></div>';
	$h .= '<div class="mxp-z"><span>Ruhepol: Ø pro KI-Aufruf</span><span></span><span>' . ( $rg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $rg ) / $rg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $rg[4] . '</span></div></div>';
	// Vergleich: bisher (ohne Sparmodus) gegen mit Sparmodus, je Antwort und Anteil aus dem Zwischenspeicher
	$cs = get_option( 'mxp_cstat', array() ); $cs = is_array( $cs ) ? $cs : array();
	$h .= '<div class="mxp-tab"><b>Sparmodus: Kosten je Antwort und Zwischenspeicher-Anteil</b><div class="mxp-z mxp-kopf"><span></span><span>Bisher</span><span>Mit Sparmodus</span><span>Antw.</span></div>';
	foreach ( array( 'durchlauf' => 'Tiefengespräch', 'wandel' => 'Wandel (Alma)', 'klartraum' => 'Klartraum (Luna)' ) as $t => $nm ) {
		$g = $o['gesamt'][ $t ] ?? $leer; $nw = $cs['t'][ $t ] ?? $leer; $alt = array(); foreach ( $g as $i => $v ) { $alt[ $i ] = max( 0, $v - $nw[ $i ] ); }
		$f = function ( $x ) { $in = $x[0] + $x[2] + $x[3]; return $x[4] > 0 ? mxp_usd( mxp_betrag( $x ) / $x[4] ) . ' · ' . ( $in > 0 ? round( 100 * $x[2] / $in ) : 0 ) . ' %' : 'noch keine Daten'; };
		$h .= '<div class="mxp-z"><span>' . esc_html( $nm ) . '</span><span>' . esc_html( $f( $alt ) ) . '</span><span>' . esc_html( $f( $nw ) ) . '</span><span>' . (int) $nw[4] . '</span></div>';
	}
	$h .= '<p class="mxk-small" style="margin:6px 0 0">Je Spalte: Kosten pro KI-Antwort · Anteil der Eingabe, der günstig aus dem Zwischenspeicher gelesen wurde. Je höher der Anteil, desto weniger kostet eine Antwort. „Mit Sparmodus“ zählt ab der Einführung' . ( ! empty( $cs['seit'] ) ? ' (' . esc_html( date_i18n( 'j. F', strtotime( $cs['seit'] . ' 12:00' ) ) ) . ')' : '' ) . '.</p></div>';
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
	return $o . '</nav>' . ( '' === $aktiv ? '' : mxp_bud_balken() );
}

// Startseite des Portals: goldene Leiste (AI-Mind) und vier Kacheln
function mxp_start_html() {
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$ac = function_exists( 'mxacd_sichtbar' ) && mxacd_sichtbar();
	$u = wp_get_current_user(); $vn = trim( (string) strtok( (string) $u->display_name, ' ' ) );
	$std = (int) wp_date( 'G' ); $gr = $std < 5 ? 'Gute Nacht' : ( $std < 11 ? 'Guten Morgen' : ( $std < 18 ? 'Hallo' : 'Guten Abend' ) );
	$btn = array();
	if ( function_exists( 'mxdk_ok' ) && mxdk_ok() && function_exists( 'mxbo_url' ) ) { $btn[] = array( add_query_arg( 'tab', 'durchlauf', mxbo_url() ), '&#129517; Tiefengespräch starten', 'p' ); }
	if ( function_exists( 'mxst_sichtbar' ) && mxst_sichtbar() && function_exists( 'mxst_url' ) ) { $btn[] = array( mxst_url(), '&#129496; Ruhepol', 's' ); }
	$ast = isset( $akt['astral'] ); $dis = isset( $akt['dissoziation'] );
	$grp = array(
		'Fragen und Lernen' => array_filter( array(
			array( mxp_url( 'wissen' ), '&#129504;', 'AI-Mind', 'Unser Wissen, unsere Stimme. Frag uns, was du willst.', 'gold', false ),
			$ac ? array( mxacd_url(), '&#127891;', 'Academy', 'Wissen, Lektionen und Techniken zum Nachlesen.', 'ind', false ) : null,
		) ),
		'Tiefer gehen' => array(
			array( mxp_url( 'transformation' ), '&#129419;', 'Transformation', 'Dein Weg in die Auflösung, Schritt für Schritt mit Alma.', 'tur', false ),
			array( mxp_url( 'klartraum' ), '&#127769;', 'Luzides Träumen', 'Im Traum aufwachen und bewusst handeln, mit Luna.', 'nacht', false ),
			array( $ast ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : '', '&#127756;', 'Astralreisen', 'Von der tiefen Entspannung bis zum sicheren Reisen.', 'stern', ! $ast ),
			array( $dis ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : '', '&#129496;', 'Spirituelle Dissoziation', 'Innere Stille und der Weg zum wahren Selbst.', 'ros', ! $dis ),
		),
	);
	$h = mxp_css() . '<style>'
		. '.mxp-st{background:linear-gradient(135deg,#2a1a6e,#120c2e 70%);border:1px solid rgba(255,255,255,.16);border-radius:24px;padding:22px 22px 20px;margin:0 0 20px;color:#fff!important;box-shadow:0 8px 28px rgba(18,12,46,.35)}'
		. '.mxp-st b{display:block;font-size:1.35rem;color:#fff!important;line-height:1.25}.mxp-st p{margin:6px 0 14px;color:#fff!important;opacity:.85;font-size:1rem}'
		. '.mxp-sb{display:grid;grid-template-columns:repeat(' . max( 1, count( $btn ) ) . ',minmax(0,1fr));gap:10px}.mxp-sb a{display:flex;align-items:center;justify-content:center;min-height:50px;padding:10px 12px;border-radius:14px;font-weight:800;font-size:1rem;text-align:center;text-decoration:none!important}'
		. '.mxp-sb a.p{background:linear-gradient(135deg,#f3d06b,#c99a2e)!important;color:#241a00!important}.mxp-sb a.s{background:rgba(255,255,255,.14)!important;color:#fff!important;border:1px solid rgba(255,255,255,.3)}'
		. '.mxp-gt{margin:22px 4px 10px;font-size:.8rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#6b5fa8}'
		. '.mxp-w{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 6px}'
		. '.mxp-wk{position:relative;display:flex;flex-direction:column;min-height:132px;padding:16px 16px 14px;border-radius:20px;color:#fff!important;text-decoration:none!important;overflow:hidden;box-shadow:0 4px 16px rgba(18,12,46,.25)}'
		. '.mxp-wk .i{font-size:30px;line-height:1;margin-bottom:8px}.mxp-wk b{font-size:1.08rem;color:inherit!important;line-height:1.25}.mxp-wk .t{margin-top:5px;font-size:.88rem;line-height:1.4;opacity:.9;color:inherit!important}'
		. '.mxp-wk.lock{opacity:.6;filter:saturate(.7)}.mxp-wk .l{position:absolute;top:12px;right:14px;font-size:.78rem;font-weight:800;background:rgba(255,255,255,.18);padding:3px 9px;border-radius:999px}'
		. '.mxp-wk.gold{background:linear-gradient(135deg,#f3d06b,#c99a2e)!important;color:#241a00!important}.mxp-wk.ind{background:linear-gradient(135deg,#4338ca,#1e1b6e)!important}.mxp-wk.tur{background:linear-gradient(135deg,#0e9aa7,#4c2a9e)!important}'
		. '.mxp-wk.nacht{background:linear-gradient(135deg,#1e3a8a,#0b1033)!important}.mxp-wk.stern{background:linear-gradient(135deg,#7c3aed,#2b1065)!important}.mxp-wk.ros{background:linear-gradient(135deg,#c2578a,#5b2a6e)!important}'
		. '@media(max-width:520px){.mxp-st{padding:18px 16px}.mxp-st b{font-size:1.2rem}.mxp-w{gap:10px}.mxp-wk{min-height:120px;padding:14px 12px}.mxp-wk b{font-size:1rem}.mxp-wk .t{font-size:.82rem}.mxp-sb a{font-size:.92rem;min-height:46px}}</style>';
	$h .= '<h2 class="mxco-titel">&#129517; Portal</h2>';
	$h .= mxp_bud_balken();
	$h .= '<div class="mxp-st"><b>' . esc_html( $gr . ( '' !== $vn ? ', ' . $vn : '' ) ) . '.</b><p>Was beschäftigt dich gerade?</p>';
	if ( $btn ) { $h .= '<div class="mxp-sb">'; foreach ( $btn as $x ) { $h .= '<a class="' . $x[2] . '" href="' . esc_url( $x[0] ) . '">' . $x[1] . '</a>'; } $h .= '</div>'; }
	$h .= '</div>';
	foreach ( $grp as $gn => $items ) {
		if ( ! $items ) { continue; }
		$h .= '<div class="mxp-gt">' . esc_html( $gn ) . '</div><div class="mxp-w">';
		foreach ( $items as $x ) {
			$in = '<span class="i">' . $x[1] . '</span><b>' . esc_html( $x[2] ) . '</b><span class="t">' . esc_html( $x[3] ) . '</span>' . ( $x[5] ? '<span class="l">&#128274; Bald</span>' : '' );
			$h .= '' !== $x[0] ? '<a class="mxp-wk ' . $x[4] . '" href="' . esc_url( $x[0] ) . '">' . $in . '</a>' : '<div class="mxp-wk lock ' . $x[4] . '">' . $in . '</div>';
		}
		$h .= '</div>';
	}
	return $h;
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
