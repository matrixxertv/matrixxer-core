<?php
/**
 * Matrixxer Core: Tages-Durchlauf durch "Heute für dich" (Funktionen mxdl_, Oberfläche mxdt-).
 *
 * Führt Schritt für Schritt durch die offenen Punkte des Tages. Pro Schritt eine Karte mit einem Hauptknopf
 * (hochzählen, abhaken oder die Seite direkt im Fenster öffnen) und zwei kleinen Knöpfen: "Schon erledigt" und "Später".
 * Aufgeschobenes kommt am Ende von selbst noch einmal dran. "Zurück" nimmt den letzten Schritt zurück.
 * Seiten im Fenster werden in einer schlanken Ansicht (ohne Menü und Kopfbereich) eingeblendet (?dlf=1).
 *
 * Braucht modules/86-heute.php (mxht_items, mxht_manuell, mxht_pr_schreiben).
 * Gespeichert wird: mxdl_lauf (Stand von heute: später, heute nicht, Verlauf), mxdl_tz (Zeitzone), mxdl_aktiv (Rücksprung-Balken).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxdl_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'durchlauf' ) + $a ); }

// ---- Tageszeit nach Ortszeit der Person (die Zeitzone meldet das Handy beim Öffnen des Durchlaufs) ----
function mxdl_tz( $uid ) { $z = (string) get_user_meta( $uid, 'mxdl_tz', true ); if ( '' !== $z && in_array( $z, timezone_identifiers_list(), true ) ) { return new DateTimeZone( $z ); } return wp_timezone(); }
function mxdl_slots() { return array( 'm' => 'Morgens', 'mi' => 'Mittags', 'a' => 'Abends' ); }
function mxdl_slot( $uid ) { $h = (int) ( new DateTime( 'now', mxdl_tz( $uid ) ) )->format( 'G' ); return $h >= 5 && $h < 11 ? 'm' : ( $h >= 11 && $h < 17 ? 'mi' : 'a' ); }
function mxdl_slot_nr( $k ) { return array( 'm' => 1, 'mi' => 2, 'a' => 3 )[ $k ] ?? 0; }
add_action( 'wp_ajax_mxdl_tz', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); $z = sanitize_text_field( wp_unslash( $_POST['tz'] ?? '' ) );
	if ( $uid && in_array( $z, timezone_identifiers_list(), true ) ) { update_user_meta( $uid, 'mxdl_tz', $z ); } wp_send_json_success();
} );

// Atem-Wochenplan (Morgens, Mittags, Abends) im Durchlauf: nur für Personen mit eigenem Plan, und erst wenn der Plan öffentlich ist
function mxdl_atem_frei() { return (bool) get_option( 'mxdl_atem_oeffentlich' ) || current_user_can( 'manage_options' ); }
add_filter( 'mxht_items', function ( $o, $uid ) {
	if ( ! mxdl_atem_frei() || ! function_exists( 'mxat_plan' ) || ! function_exists( 'mxat_prog' ) || ! function_exists( 'mxz_t' ) ) { return $o; }
	global $wpdb; $plan = mxat_plan( $uid ); $heute_plan = (array) ( $plan[ (int) wp_date( 'N', null, mxdl_tz( $uid ) ) ] ?? array() ); if ( ! $heute_plan ) { return $o; }
	$pr = mxat_prog(); $ist = array();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT notiz FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='atem' AND tag=%s", $uid, current_time( 'Y-m-d' ) ) ) as $n ) { $ist[ $n ] = ( $ist[ $n ] ?? 0 ) + 1; }
	foreach ( mxdl_slots() as $k => $nm ) {
		$v = (string) ( $heute_plan[ $k ] ?? '' ); if ( '' === $v || ! isset( $pr[ $v ] ) ) { continue; }
		$t = $pr[ $v ][0]; $ok = ! empty( $ist[ $t ] ); if ( $ok ) { $ist[ $t ]--; }
		$g = 'Atemtraining'; $tt = 'Atemübung ' . mb_strtolower( $nm ) . ': ' . $t;
		$o[] = array( 'g' => $g, 't' => $tt, 'ok' => $ok, 'u' => mxco_url( array( 'ansicht' => 'atmen' ) ), 'k' => '', 'zt' => $k, 'key' => substr( md5( $g . '|' . $tt ), 0, 10 ), 'man' => false );
	}
	return $o;
}, 20, 2 );

// ---------------------------------------------------------------------------
// Stand von heute (pro Person): Aufgeschobenes, "Heute nicht", Verlauf für "Zurück"
// ---------------------------------------------------------------------------
function mxdl_lauf( $uid ) {
	$m = get_user_meta( $uid, 'mxdl_lauf', true ); $d = current_time( 'Y-m-d' );
	if ( ! is_array( $m ) || ( $m['d'] ?? '' ) !== $d ) { $m = array(); }
	$m += array( 'd' => $d, 'sp' => array(), 'nein' => array(), 'lat' => array(), 'hist' => array(), 'seit' => 0 );
	foreach ( array( 'sp', 'nein', 'lat', 'hist' ) as $k ) { if ( ! is_array( $m[ $k ] ) ) { $m[ $k ] = array(); } }
	return $m;
}
function mxdl_lauf_sichern( $uid, $m ) { $m['hist'] = array_slice( array_values( (array) $m['hist'] ), -30 ); update_user_meta( $uid, 'mxdl_lauf', $m ); }
// Feste Kennung eines Punktes: die sid (bleibt gleich, auch wenn sich der Zählstand im Titel ändert), sonst der Schlüssel
function mxdl_id( $x ) { $s = (string) ( $x['sid'] ?? '' ); return '' !== $s ? $s : (string) ( $x['key'] ?? '' ); }
function mxdl_id_rein( $s ) { return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $s ); }
function mxdl_finde( $uid, $id ) { if ( '' === $id || ! function_exists( 'mxht_items' ) ) { return null; } foreach ( mxht_items( $uid ) as $x ) { if ( mxdl_id( $x ) === $id ) { return $x; } } return null; }

// Reihenfolge und Zählung: was jetzt dran ist (Tageszeit zuerst), was aufgeschoben ist, was für heute gelassen wurde, was erst später heute kommt
function mxdl_plan( $uid ) {
	$l = mxdl_lauf( $uid ); $jetzt = mxdl_slot( $uid ); $r = array( 'tot' => 0, 'ok' => 0, 'jetzt' => array(), 'sp' => array(), 'nein' => array(), 'lat' => array(), 'slot' => array() ); $spm = array(); $zuerst = array(); $rest = array();
	foreach ( mxht_items( $uid ) as $x ) {
		$id = mxdl_id( $x );
		if ( empty( $x['ok'] ) && ! empty( $x['zt'] ) && mxdl_slot_nr( $x['zt'] ) > mxdl_slot_nr( $jetzt ) ) { $r['slot'][] = $x; continue; }
		$r['tot']++;
		if ( ! empty( $x['ok'] ) ) { $r['ok']++; continue; }
		if ( in_array( $id, $l['nein'], true ) ) { $r['nein'][] = $x; continue; }
		if ( in_array( $id, $l['lat'], true ) ) { $r['lat'][] = $x; continue; }
		if ( in_array( $id, $l['sp'], true ) ) { $spm[ $id ] = $x; continue; }
		if ( ! empty( $x['zt'] ) && $x['zt'] === $jetzt ) { $zuerst[] = $x; } else { $rest[] = $x; }
	}
	$r['jetzt'] = array_merge( $zuerst, $rest );
	foreach ( $l['sp'] as $id ) { if ( isset( $spm[ $id ] ) ) { $r['sp'][] = $spm[ $id ]; } }
	return $r;
}
// Was der Hauptknopf tut: plus_pr / plus_z = direkt auf der Karte hochzählen, haken = einfach abhaken, seite = eigene Seite (Gespräche mit Alma und Luna), fenster = Seite im Fenster
function mxdl_art( $x ) {
	if ( isset( $x['pr'], $x['zg'] ) ) { return array( 'plus_pr', '+1 eintragen', '' ); }
	$sl = (string) ( $x['z'] ?? ( function_exists( 'mxht_zk' ) ? ( mxht_zk()[ $x['k'] ?? '' ] ?? '' ) : '' ) ); $cz = ( '' !== $sl && function_exists( 'mxz_c' ) ) ? mxz_c( $sl ) : null;
	if ( $cz && in_array( $cz['art'], array( 'tipp', 'minuten' ), true ) ) { return array( 'plus_z', 'minuten' === $cz['art'] ? '+5 Min. eintragen' : '+1 eintragen', $sl ); }
	if ( isset( $x['pr'] ) ) { return array( 'haken', '✓ Gemacht', '' ); }
	if ( in_array( (string) ( $x['sid'] ?? '' ), array( 'lb_zyklus', 'nl_n1' ), true ) ) { return array( 'haken', '✓ Gemacht', '' ); } // zum Selbstabhaken
	if ( 'st_heute' === ( $x['sid'] ?? '' ) ) { return array( 'seite', 'Jetzt öffnen', '' ); }
	// Stimmung und Logbuch (privates Logbuch) bleiben im Fenster leer, vor allem in der App: eigene Seite mit Knopf „Zurück zum Durchlauf“
	if ( false !== strpos( (string) ( $x['u'] ?? '' ), 'ansicht=privat' ) ) { return array( 'seite', 'Jetzt öffnen', '' ); }
	if ( ( 'wb_woche' === ( $x['sid'] ?? '' ) || ( 0 === strpos( (string) ( $x['sid'] ?? '' ), 'tr_' ) && 'Wochen-Journal geschrieben' === ( $x['sl'] ?? '' ) ) ) && function_exists( 'mxco_stand' ) && function_exists( 'mxco_t' ) ) { return array( 'journal', '✓ Eintragen', '' ); }
	if ( 'Wandel' === ( $x['g'] ?? '' ) || ( 'Klartraum' === ( $x['g'] ?? '' ) && 0 === strpos( (string) ( $x['t'] ?? '' ), 'Weiter mit Luna' ) ) ) { return array( 'seite', 'Jetzt öffnen', '' ); }
	// Seiten im eingebetteten Fenster bleiben in der App leer (der Rahmen bekommt dort die Anmeldung nicht mit): alles öffnet als eigene Seite mit Knopf „Zurück zum Durchlauf“.
	if ( ! apply_filters( 'mxdl_fenster', false ) ) { return array( 'seite', mxdl_ansehen( $x ) ? 'Jetzt ansehen' : 'Jetzt machen', '' ); }
	return array( 'fenster', mxdl_ansehen( $x ) ? 'Jetzt ansehen' : 'Jetzt machen', '' );
}
// Reine "Ansehen"-Punkte gelten als erledigt, sobald man sie öffnet
function mxdl_ansehen( $x ) { return in_array( (string) ( $x['sid'] ?? '' ), array( 'wb_lesen', 'wb_analyse' ), true ); }

// ---------------------------------------------------------------------------
// Aktionen (ein Schritt = ein Aufruf) und Statusabfrage
// ---------------------------------------------------------------------------
// Wochen-Journal direkt im Durchlauf eintragen (ohne eingebettete Seite, funktioniert so auch in der App)
add_action( 'wp_ajax_mxdl_journal', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxco_stand' ) || ! function_exists( 'mxco_t' ) ) { wp_send_json_error(); }
	global $wpdb; $s = mxco_stand( $uid ); $w = $s ? count( $s ) : 0;
	$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 5000 ) : substr( $text, 0, 5000 );
	if ( $w < 1 || '' === $text ) { wp_send_json_error(); }
	if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid ) ) { wp_send_json_error(); }
	$geteilt = empty( $_POST['geteilt'] ) ? 0 : 1; $tag = mxco_heute( $uid ); $t = mxco_t( 'eintrag' );
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND woche=%d AND tag=%s", $uid, $w, $tag ) );
	if ( $id ) { $wpdb->update( $t, array( 'text' => $text, 'geteilt' => $geteilt ), array( 'id' => $id ), array( '%s', '%d' ), array( '%d' ) ); }
	else { $wpdb->insert( $t, array( 'user_id' => $uid, 'woche' => $w, 'tag' => $tag, 'text' => $text, 'geteilt' => $geteilt, 'datum' => current_time( 'mysql' ) ), array( '%d', '%d', '%s', '%s', '%d', '%s' ) ); }
	do_action( 'mxco_gespeichert', $uid );
	wp_send_json_success( array( 'ok' => 1 ) );
} );
add_action( 'wp_ajax_mxdl_akt', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxht_items' ) ) { wp_send_json_error(); }
	$w = sanitize_key( $_POST['w'] ?? '' ); $id = mxdl_id_rein( $_POST['i'] ?? '' ); $l = mxdl_lauf( $uid ); $x = mxdl_finde( $uid, $id ); $res = array();
	if ( ! $l['seit'] ) { $l['seit'] = time(); }
	switch ( $w ) {
		case 'done': // von Hand abhaken
			if ( $x ) { mxht_manuell( $uid, (string) ( $x['key'] ?? '' ), true ); $l['hist'][] = array( $id, 'done', (string) ( $x['key'] ?? '' ) ); }
			break;
		case 'sp': // später
			if ( '' !== $id && ! in_array( $id, $l['sp'], true ) ) { $l['sp'][] = $id; $l['hist'][] = array( $id, 'sp', '' ); }
			break;
		case 'lat': // später heute (zweiter Durchgang): bleibt offen, kommt auf die Liste am Ende
			if ( '' !== $id && ! in_array( $id, $l['lat'], true ) ) { $l['lat'][] = $id; $l['sp'] = array_values( array_diff( $l['sp'], array( $id ) ) ); $l['hist'][] = array( $id, 'lat', '' ); }
			break;
		case 'nein': // heute nicht (zweiter Durchgang)
			if ( '' !== $id && ! in_array( $id, $l['nein'], true ) ) { $l['nein'][] = $id; $l['sp'] = array_values( array_diff( $l['sp'], array( $id ) ) ); $l['hist'][] = array( $id, 'nein', '' ); }
			break;
		case 'zurueck': // letzten Schritt zurücknehmen
			$e = array_pop( $l['hist'] );
			if ( is_array( $e ) ) {
				if ( 'done' === ( $e[1] ?? '' ) ) { mxht_manuell( $uid, (string) ( $e[2] ?? '' ), false ); }
				elseif ( 'sp' === ( $e[1] ?? '' ) ) { $l['sp'] = array_values( array_diff( $l['sp'], array( (string) $e[0] ) ) ); }
				elseif ( 'lat' === ( $e[1] ?? '' ) ) { $l['lat'] = array_values( array_diff( $l['lat'], array( (string) $e[0] ) ) ); $l['sp'][] = (string) $e[0]; }
				elseif ( 'nein' === ( $e[1] ?? '' ) ) { $l['nein'] = array_values( array_diff( $l['nein'], array( (string) $e[0] ) ) ); $l['sp'][] = (string) $e[0]; }
			}
			break;
		case 'neu': // alles Offene noch einmal
			$l['sp'] = array(); $l['nein'] = array(); $l['lat'] = array();
			break;
		case 'plus': // Daily mit Zählziel direkt hochzählen
			if ( $x && isset( $x['pr'], $x['zg'] ) ) {
				$n = mxht_pr_schreiben( $uid, $x['pr'], 'plus' );
				$res = array( 'ok' => $n >= (int) $x['zg'], 't' => (string) preg_replace( '/\(\d+ von/', '(' . (int) $n . ' von', (string) $x['t'], 1 ), 'n' => (int) $n );
			} else { wp_send_json_error(); }
			break;
		case 'ansehen': // reine Ansehen-Punkte sind mit dem Öffnen erledigt
			if ( $x && mxdl_ansehen( $x ) ) { mxht_manuell( $uid, (string) ( $x['key'] ?? '' ), true ); }
			break;
		case 'weg': // Seite wird einzeln geöffnet: Rücksprung-Balken oben anzeigen
			update_user_meta( $uid, 'mxdl_aktiv', time() );
			break;
		default: wp_send_json_error();
	}
	mxdl_lauf_sichern( $uid, $l ); wp_send_json_success( $res );
} );
add_action( 'wp_ajax_mxdl_status', function () {
	check_ajax_referer( 'mxdl', 'n' ); $uid = get_current_user_id(); if ( ! $uid || ! function_exists( 'mxht_items' ) ) { wp_send_json_error(); }
	$x = mxdl_finde( $uid, mxdl_id_rein( $_POST['i'] ?? '' ) );
	wp_send_json_success( $x ? array( 'ok' => ! empty( $x['ok'] ), 't' => (string) ( $x['t'] ?? '' ) ) : array( 'ok' => true, 't' => '' ) );
} );

// ---------------------------------------------------------------------------
// Schlanke Ansicht für Seiten, die im Durchlauf-Fenster eingeblendet werden (?dlf=1): ohne Menü, Kopf, Fuß und Leisten
// ---------------------------------------------------------------------------
function mxdl_schlank() { return isset( $_GET['dlf'] ) && is_user_logged_in(); }
add_filter( 'show_admin_bar', function ( $s ) { return mxdl_schlank() ? false : $s; }, 99 );
add_filter( 'body_class', function ( $c ) { if ( mxdl_schlank() ) { $c[] = 'mxdt-schlank'; } return $c; } );
add_filter( 'mxco_oben', function ( $h ) { return mxdl_schlank() ? '' : $h; }, 9999, 2 );
add_filter( 'mxco_tabs_html', function ( $h ) { return mxdl_schlank() ? '' : $h; }, 9999, 3 );
add_action( 'wp_head', function () {
	if ( ! mxdl_schlank() ) { return; }
	echo <<<'HTML'
<style>#wpadminbar{display:none!important}html{margin-top:0!important}
#masthead,.site-header,header.site-header,.ast-mobile-header-wrap,#ast-mobile-header,.ast-above-header-wrap,.ast-below-header-wrap,.main-header-bar-wrap,.site-footer,#colophon,.ast-footer-overlay,.entry-header,h1.entry-title,.ast-page-title,.page-title,.ast-breadcrumbs-wrapper,#ast-scroll-top,.mxco-tabs,.mxa-mini,.mxdt-back{display:none!important}
html,body{height:auto!important;min-height:0!important}
body .site-content,body .site-content .ast-container,body #primary,body #content,body .entry-content{display:block!important;padding:0!important;margin:0!important;max-width:100%!important;width:100%!important;float:none!important}
body .site-content .ast-container{padding:0 6px!important}</style>
<script>document.addEventListener("click",function(e){var a=e.target&&e.target.closest?e.target.closest("a[href]"):null;if(!a)return;var h=a.getAttribute("href");if(!h||h.charAt(0)==="#"||/^(mailto|tel|javascript):/i.test(h)||a.target==="_blank")return;try{var u=new URL(a.href,location.href);if(u.origin!==location.origin||u.searchParams.has("dlf"))return;u.searchParams.set("dlf","1");a.href=u.toString()}catch(x){}},true);</script>
HTML;
}, 99 );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxdl_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return <<<'HTML'
<style>.mxdt{position:relative;max-width:560px;margin:0 auto;padding:12px 14px 14px;border:2px solid #7c4dff;border-radius:22px;background:#f5f3fb;color:#14112b;line-height:1.35}.mxdt *{box-sizing:border-box}.mxdt.mxdt-fr{max-width:960px}
.mxdt-kopf{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:8px;margin:0 0 8px}.mxdt-kopf .l{justify-self:start}.mxdt-kopf .r{justify-self:end}.mxdt-mid{font-size:15px;font-weight:800;color:#4b2fd0;text-align:center}
.mxdt .mxdt-mini{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 14px;border-radius:999px;border:1.5px solid #cdbfff!important;background:#fff!important;color:#4b2fd0!important;font:700 15px/1 inherit;text-decoration:none!important;cursor:pointer;box-shadow:none;margin:0;text-transform:none;letter-spacing:0}
.mxdt-bar{display:block;height:8px;border-radius:99px;background:#e0d9f7;overflow:hidden;margin:0 0 12px}.mxdt-bar i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#c9a13b);transition:width .4s}
.mxdt-k{padding:18px 14px 14px;border-radius:20px;background:#fff;border:2px solid #cdbfff;text-align:center}
.mxdt-g{display:inline-block;padding:3px 12px;border-radius:999px;background:#efe9ff;color:#4b2fd0;font-size:13px;font-weight:800;margin:0 0 10px}
.mxdt-t{font-size:21px;line-height:1.3;font-weight:800;color:#14112b;margin:0 0 16px;overflow-wrap:anywhere}.mxdt-zz{margin:-8px 0 14px;font-size:16px;color:#14112b}
.mxdt-ak{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.mxdt .mxdt-b{display:flex;align-items:center;justify-content:center;width:100%;min-height:52px;padding:10px 14px;border-radius:999px;border:2px solid transparent!important;font:800 17px/1.2 inherit;text-align:center;text-decoration:none!important;cursor:pointer;margin:0;box-shadow:none;text-transform:none;letter-spacing:0}
.mxdt .mxdt-ta{display:block;width:100%;box-sizing:border-box;margin:12px 0 6px;padding:12px;border:2px solid #cdbfff;border-radius:14px;font-size:16px;line-height:1.4;font-family:inherit;background:#fff;color:#14112b;resize:vertical;min-height:120px}.mxdt .mxdt-cb{display:block;margin:0 0 10px;font-size:14px;color:#4b2fd0}.mxdt .mxdt-cb input{margin-right:8px;transform:scale(1.2)}.mxdt .mxdt-fl.leer a{display:block;padding:14px;border-radius:999px;background:#7c4dff;color:#fff!important;font-weight:800;text-decoration:none!important}
.mxdt .mxdt-b.a{grid-column:1/-1;min-height:58px;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important}
.mxdt .mxdt-b.b{background:#e8f7ec!important;color:#17692f!important;border-color:#7fcf98!important}
.mxdt .mxdt-b.c{background:#fff!important;color:#4b2fd0!important;border-color:#cdbfff!important;font-weight:700}
.mxdt .mxdt-b.w{grid-column:1/-1}.mxdt .mxdt-ak.x3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxdt .mxdt-ak.x3 .mxdt-b:not(.a){min-height:52px;padding:8px 4px;font-size:14px;line-height:1.15;text-align:center}
.mxdt.mxdt-wait .mxdt-b,.mxdt.mxdt-wait .mxdt-mini{pointer-events:none;opacity:.6}
.mxdt-err{margin:10px 0 0;font-size:14px;color:#b4234a;font-weight:700;text-align:center}.mxdt-err[hidden]{display:none}
.mxdt-f[hidden]{display:none}.mxdt-fb{position:sticky;top:0;z-index:20;display:grid;grid-template-columns:52px 1fr 1fr;gap:8px;padding:8px 0;background:#f5f3fb}.mxdt-fb .mxdt-b{min-height:48px;font-size:16px}
.mxdt-fra{display:block;width:100%;height:420px;border:0;border-radius:16px;background:#fff}.mxdt-fl{margin:8px 0 0;text-align:center;font-size:13.5px}.mxdt-fl a{color:#4b2fd0!important;font-weight:700;text-decoration:none!important}
.mxdt.mxdt-fr .mxdt-ak{display:none}.mxdt.mxdt-fr .mxdt-k{padding:10px 12px;margin:0 0 4px}.mxdt.mxdt-fr .mxdt-t{font-size:17px;margin:0}.mxdt.mxdt-fr .mxdt-zz{display:none}
.mxdt-ende{padding:22px 14px 16px;border-radius:20px;background:#fff;border:2px solid #cdbfff;text-align:center}.mxdt-ende .em{font-size:44px;line-height:1.1}.mxdt-ende .mxdt-t{margin:6px 0 12px}
.mxdt-l{list-style:none;margin:0 0 14px;padding:0;text-align:left}.mxdt-l li{padding:8px 2px;border-top:1px solid #eee9fb;font-size:15px}.mxdt-l small{color:#6a6585}
.mxdt-flash{display:none;position:absolute;inset:0;z-index:30;border-radius:20px;background:rgba(232,247,236,.96);align-items:center;justify-content:center;font-size:72px;color:#17692f;font-weight:800}.mxdt.mxdt-ok .mxdt-flash{display:flex}
.mxdt-back{position:sticky;top:0;z-index:30;display:flex;align-items:center;justify-content:center;min-height:46px;margin:0 0 10px;padding:10px 14px;border-radius:14px;background:#4b2fd0;color:#fff!important;font-weight:800;text-align:center;text-decoration:none!important}</style>
HTML;
}

function mxdl_zeitzone_js() {
	return '<script>(function(){try{var z=Intl.DateTimeFormat().resolvedOptions().timeZone,R0=document.querySelector(".mxdt");if(z&&R0&&R0.getAttribute("data-tz")!==z){var f0=new FormData();f0.append("action","mxdl_tz");f0.append("n",R0.getAttribute("data-n"));f0.append("tz",z);fetch(R0.getAttribute("data-u"),{method:"POST",body:f0,credentials:"same-origin"}).then(function(){R0.setAttribute("data-tz",z)})}}catch(x){}})();</script>';
}
function mxdl_js() {
	return <<<'HTML'
<script>(function(){var R=document.querySelector(".mxdt");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");
var U=R.getAttribute("data-u"),N=R.getAttribute("data-n"),S=R.getAttribute("data-s"),ID=R.getAttribute("data-id")||"",ART=R.getAttribute("data-art")||"",ANS=R.getAttribute("data-v")==="1";
var T=R.querySelector(".mxdt-t"),ERR=R.querySelector(".mxdt-err"),FR=R.querySelector(".mxdt-f"),IF=FR?FR.querySelector("iframe"):null;
 function fd(o){var f=new FormData();for(var k in o){if(o.hasOwnProperty(k))f.append(k,o[k])}return f}
 function post(o,cb){fetch(U,{method:"POST",body:fd(o),credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){cb(j&&j.success?(j.data||{}):null)}).catch(function(){cb(null)})}
 function akt(w,cb){post({action:"mxdl_akt",n:N,w:w,i:ID},cb)}
 function status(cb){post({action:"mxdl_status",n:N,i:ID},cb)}
 function fehler(){R.classList.remove("mxdt-wait");if(ERR)ERR.hidden=false}
 function weiter(){location.replace(S+(S.indexOf("?")>-1?"&":"?")+"r="+Date.now())}
 function fertig(){R.classList.add("mxdt-wait");R.classList.add("mxdt-ok");setTimeout(weiter,650)}
 function titel(t){if(T&&t)T.textContent=t}
 function los(w){if(ERR)ERR.hidden=true;R.classList.add("mxdt-wait");akt(w,function(d){if(d){weiter()}else{fehler()}})}
 function plusPr(){if(ERR)ERR.hidden=true;R.classList.add("mxdt-wait");akt("plus",function(d){R.classList.remove("mxdt-wait");if(!d){fehler();return}titel(d.t);if(d.ok){fertig()}})}
 function plusZ(){var f=new FormData();f.append("mxz_fe","1");f.append("action","mxz_plus");f.append("z",R.getAttribute("data-z"));f.append("_wpnonce",R.getAttribute("data-zn"));f.append("art","a");var w=R.getAttribute("data-zw");if(w)f.append("wert",w);f.append("ajax","1");
if(ERR)ERR.hidden=true;R.classList.add("mxdt-wait");
fetch(location.href,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){fehler();return}var h=R.querySelector("[data-hz]");if(h&&j.data&&typeof j.data.heute!=="undefined")h.textContent=j.data.heute;status(function(d){R.classList.remove("mxdt-wait");if(!d)return;titel(d.t);if(d.ok){fertig()}})}).catch(function(){fehler()})}
 function fit(){if(!IF)return;try{var d=IF.contentDocument;if(!d||!d.documentElement)return;var h=d.documentElement.offsetHeight||d.documentElement.scrollHeight;IF.style.height=Math.max(320,h+6)+"px"}catch(x){IF.style.height="75vh"}}
 function oeffne(){if(!FR||!IF)return;R.classList.add("mxdt-fr");FR.hidden=false;if(!IF.getAttribute("src")){IF.setAttribute("src",IF.getAttribute("data-src"))}if(ANS){akt("ansehen",function(){})}try{FR.scrollIntoView({block:"start"})}catch(x){}}
 function schliessen(){R.classList.remove("mxdt-fr");if(FR)FR.hidden=true}
if(IF){IF.addEventListener("load",function(){try{var w=IF.contentWindow,dc=IF.contentDocument;if(w&&dc&&dc.body&&w.location.href.indexOf("http")===0&&w.location.search.indexOf("dlf=")<0&&!/mxdt-schlank/.test(dc.body.className)){var u=new URL(w.location.href);u.searchParams.set("dlf","1");w.location.replace(u.toString());return}}catch(x){}fit();setTimeout(function(){try{var d2=IF.contentDocument,fl=FR.querySelector(".mxdt-fl");if(fl&&(!d2||!d2.body||(d2.body.innerText||"").trim().length<20)){fl.classList.add("leer")}}catch(x){}},2500);status(function(d){if(!d)return;titel(d.t);if(d.ok&&!ANS){fertig()}})});setInterval(function(){if(FR&&!FR.hidden)fit()},700)}
R.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-a]"):null;if(!b||!R.contains(b))return;var a=b.getAttribute("data-a");
if(a==="weg"){try{navigator.sendBeacon(U,fd({action:"mxdl_akt",n:N,w:ANS?"ansehen":"weg",i:ID}))}catch(x){}return}
e.preventDefault();if(R.classList.contains("mxdt-wait"))return;
if(a==="done"){los("done")}
else if(a==="ffertig"){R.classList.add("mxdt-wait");status(function(d){if(d&&d.ok){fertig()}else{R.classList.remove("mxdt-wait");los("done")}})}
else if(a==="skip"){los(b.getAttribute("data-w")||"sp")}
else if(a==="zurueck"||a==="neu"){los(a)}
else if(a==="plus"){if(ART==="plus_z"){plusZ()}else{plusPr()}}
else if(a==="jsave"){var ta=R.querySelector(".mxdt-ta"),tx=(ta&&ta.value||"").trim();if(!tx){if(ta)ta.focus();return}if(ERR)ERR.hidden=true;R.classList.add("mxdt-wait");var cb=R.querySelector(".mxdt-cb input");post({action:"mxdl_journal",n:N,i:ID,text:tx,geteilt:cb&&cb.checked?1:0},function(d){if(d){fertig()}else{fehler()}})}
else if(a==="frame"){oeffne()}
else if(a==="fzu"){schliessen()}
})})();</script>
HTML;
}

// Abschluss: alles geschafft, oder für jetzt geschafft (Rest kommt später heute / wurde für heute gelassen)
function mxdl_ende_html( $p, $ende ) {
	$h = '<div class="mxdt-ende">';
	if ( $p['tot'] && $p['ok'] >= $p['tot'] && ! $p['slot'] ) { $h .= '<div class="em">&#127881;</div><p class="mxdt-t">Alles geschafft für heute</p>'; }
	else { $h .= '<div class="em">&#10024;</div><p class="mxdt-t">Für jetzt geschafft</p>'; }
	if ( $p['slot'] ) {
		$h .= '<ul class="mxdt-l">'; foreach ( $p['slot'] as $x ) { $h .= '<li>' . esc_html( mxdl_slots()[ $x['zt'] ] . ': ' . $x['t'] ) . ' <small>· später heute</small></li>'; } $h .= '</ul>';
	}
	if ( $p['lat'] ) {
		$h .= '<p class="mxdt-t" style="font-size:15px">Für später heute</p><ul class="mxdt-l">'; foreach ( $p['lat'] as $x ) { $h .= '<li>' . esc_html( $x['t'] ) . ' <small>· ' . esc_html( function_exists( 'mxht_gz' ) ? mxht_gz( $x ) : $x['g'] ) . '</small></li>'; } $h .= '</ul>';
	}
	if ( $p['nein'] || $p['lat'] ) {
		$h .= '<ul class="mxdt-l">'; foreach ( $p['nein'] as $x ) { $h .= '<li>' . esc_html( $x['t'] ) . ' <small>· ' . esc_html( function_exists( 'mxht_gz' ) ? mxht_gz( $x ) : $x['g'] ) . '</small></li>'; } $h .= '</ul>'
			. '<button type="button" class="mxdt-b a" data-a="neu" style="margin:0 0 10px">Noch einmal ansehen</button>';
	}
	$gross = add_query_arg( 'dlende', '1', mxco_url() ); // Desktop-Browser: volle Breite der Community-Übersicht statt der schmalen App-Seite
	return $h . '<a class="mxdt-b mxdt-zu ' . ( ( $p['nein'] || $p['lat'] ) ? 'c' : 'a' ) . '" href="' . esc_url( $ende ) . '" data-g="' . esc_url( $gross ) . '">Zur Übersicht</a><script>(function(){var a=document.querySelector(".mxdt-zu"),h=document.documentElement,b=document.body;if(a&&window.innerWidth>860&&!h.classList.contains("mxapp")&&!(b&&b.classList.contains("mxapp"))&&a.getAttribute("data-g")){a.href=a.getAttribute("data-g")}})();</script></div>';
}

// Kompakte Übersicht unter der Schrittkarte: was offen ist, zurückgestellt, erledigt (scrollt in eigenem Fenster)
function mxdl_liste_html( $uid, $aktid ) {
	if ( ! function_exists( 'mxht_items' ) ) { return ''; }
	$l = mxdl_lauf( $uid ); $g = array( 'o' => array(), 's' => array(), 'e' => array() );
	foreach ( mxht_items( $uid ) as $x ) {
		$id = mxdl_id( $x );
		if ( ! empty( $x['ok'] ) ) { $g['e'][] = $x; }
		elseif ( in_array( $id, $l['nein'], true ) || in_array( $id, $l['lat'], true ) || in_array( $id, $l['sp'], true ) ) { $g['s'][] = $x; }
		else { $g['o'][] = $x; }
	}
	$tt = array( 'o' => array( '&#9675;', 'Offen' ), 's' => array( '&#8635;', 'Später' ), 'e' => array( '&#10003;', 'Erledigt' ) );
	$h = '<style>.mxdt-ls{margin:12px 0 0;border-top:1px solid #e0d9f7;padding-top:8px}.mxdt-ls>b{display:block;font-size:13px;color:#4b2fd0;margin:0 0 4px}.mxdt-lb{max-height:150px;overflow-y:auto;-webkit-overflow-scrolling:touch}.mxdt-lb h4{margin:8px 0 2px;font-size:12px;letter-spacing:.04em;text-transform:uppercase;color:#6b6585}.mxdt-lb h4:first-child{margin-top:0}.mxdt-lb p{display:flex;gap:8px;margin:0;padding:5px 0;font-size:14px;border-top:1px solid #ece9f6}.mxdt-lb p i{flex:none;width:16px;font-style:normal;font-weight:800;color:#7c4dff}.mxdt-lb p.e{opacity:.55;text-decoration:line-through}.mxdt-lb p.jetzt{background:#e6e0fa;border-radius:8px;padding:5px 6px;font-weight:700;text-decoration:none;opacity:1}</style><div class="mxdt-ls"><b>Meine Liste</b><div class="mxdt-lb">';
	foreach ( $g as $k => $li ) {
		if ( ! $li ) { continue; }
		$h .= '<h4>' . $tt[ $k ][1] . ' (' . count( $li ) . ')</h4>';
		foreach ( $li as $x ) { $h .= '<p class="' . $k . ( mxdl_id( $x ) === $aktid ? ' jetzt' : '' ) . '"><i>' . ( mxdl_id( $x ) === $aktid ? '&#9654;' : $tt[ $k ][0] ) . '</i><span>' . esc_html( $x['t'] ) . '</span></p>'; }
	}
	return $h . '</div></div>';
}
function mxdl_html( $uid ) {
	delete_user_meta( $uid, 'mxdl_aktiv' );
	if ( ! function_exists( 'mxht_items' ) ) { return '<div class="mxk-card"><p>Der Durchlauf ist gerade nicht verfügbar.</p></div>'; }
	$p = mxdl_plan( $uid ); $l = mxdl_lauf( $uid ); $tot = (int) $p['tot']; $ok = (int) $p['ok']; $nonce = wp_create_nonce( 'mxdl' );
	$heute = function_exists( 'mxa_start_url' ) ? mxa_start_url() : mxco_url(); $ende = add_query_arg( 'dlende', '1', $heute );
	$aktuell = $p['jetzt'][0] ?? null; $pass = 1; if ( ! $aktuell && $p['sp'] ) { $aktuell = $p['sp'][0]; $pass = 2; }
	$wurzel = ' data-n="' . esc_attr( $nonce ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-s="' . esc_url( mxdl_url() ) . '" data-tz="' . esc_attr( (string) get_user_meta( $uid, 'mxdl_tz', true ) ) . '"';
	if ( ! $tot ) {
		return mxdl_css() . '<div class="mxdt"' . $wurzel . '><div class="mxdt-ende"><p class="mxdt-t">Hier steht noch nichts für heute.</p><a class="mxdt-b c" href="' . esc_url( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'heute' ) ) : mxco_url() ) . '">Was soll hier stehen?</a></div></div>' . mxdl_zeitzone_js();
	}
	if ( $aktuell ) {
		$pos = min( $tot, $ok + count( $p['sp'] ) + count( $p['nein'] ) + count( $p['lat'] ) + 1 );
		$mitte = 1 === $pass ? 'Schritt ' . $pos . ' von ' . $tot : 'Aufgeschoben · noch ' . count( $p['sp'] );
		$pct = (int) round( 100 * ( 1 === $pass ? $pos - 1 : $ok ) / $tot );
	} else { $mitte = $ok . ' von ' . $tot . ' erledigt'; $pct = (int) round( 100 * $ok / $tot ); }
	$zur = ! empty( $l['hist'] ) ? '<button type="button" class="mxdt-mini" data-a="zurueck" aria-label="Letzten Schritt zurücknehmen">&lsaquo; Zurück</button>' : '<span></span>';
	$kopf = '<div class="mxdt-kopf"><span class="l">' . $zur . '</span><span class="mxdt-mid">' . esc_html( $mitte ) . '</span><span class="r"><a class="mxdt-mini" href="' . esc_url( $ende ) . '" data-g="' . esc_url( add_query_arg( 'dlende', '1', mxco_url() ) ) . '" onclick="var h=document.documentElement,b=document.body;if(window.innerWidth>860&amp;&amp;!h.classList.contains(\'mxapp\')&amp;&amp;!(b&amp;&amp;b.classList.contains(\'mxapp\'))){this.href=this.getAttribute(\'data-g\')}">Beenden</a></span></div><span class="mxdt-bar"><i style="width:' . (int) $pct . '%"></i></span>';
	if ( ! $aktuell ) { return mxdl_css() . '<div class="mxdt"' . $wurzel . '>' . $kopf . mxdl_ende_html( $p, $ende ) . '</div>' . mxdl_js() . mxdl_zeitzone_js(); }

	$x = $aktuell; $id = mxdl_id( $x ); list( $art, $knopf, $zs ) = mxdl_art( $x ); $ans = mxdl_ansehen( $x ); $attr = ' data-id="' . esc_attr( $id ) . '" data-art="' . esc_attr( $art ) . '"' . ( $ans ? ' data-v="1"' : '' );
	$zz = ''; $cz = ( 'plus_z' === $art && function_exists( 'mxz_c' ) ) ? mxz_c( $zs ) : null;
	if ( $cz ) {
		$st = function_exists( 'mxz_stand' ) ? mxz_stand( $uid, $cz ) : array( 'heute' => 0 );
		$attr .= ' data-z="' . esc_attr( $zs ) . '" data-zn="' . esc_attr( wp_create_nonce( 'mxz_plus' ) ) . '"' . ( 'minuten' === $cz['art'] ? ' data-zw="5"' : '' );
		$zz = '<p class="mxdt-zz">Heute: <b data-hz>' . (int) ( $st['heute'] ?? 0 ) . '</b>' . ( 'minuten' === $cz['art'] ? ' Min.' : '' ) . '</p>';
	}
	if ( 'journal' === $art ) { $zz = '<textarea class="mxdt-ta" rows="5" maxlength="5000" placeholder="Dein Journaleintrag für heute …"></textarea><label class="mxdt-cb"><input type="checkbox"> Mit der Community teilen</label>'; }
	$sk = 1 === $pass ? array( 'sp', 'Später' ) : array( 'nein', 'Heute nicht' );
	$karte = '<div class="mxdt-k"><span class="mxdt-g">' . esc_html( ( function_exists( 'mxht_gz' ) ? mxht_gz( $x ) : $x['g'] ) . ( ! empty( $x['zt'] ) ? ' · ' . mxdl_slots()[ $x['zt'] ] : '' ) ) . '</span><p class="mxdt-t">' . esc_html( $x['t'] ) . '</p>' . $zz . '<div class="mxdt-ak' . ( ( 2 === $pass && ! in_array( $art, array( 'haken', 'plus_pr', 'plus_z' ), true ) ) ? ' x3' : '' ) . '">';
	if ( 'plus_pr' === $art || 'plus_z' === $art ) { $karte .= '<button type="button" class="mxdt-b a" data-a="plus">' . esc_html( $knopf ) . '</button>'; } // Zähler: nur „+1 eintragen“ und „Später“ (kein „Jetzt machen“, kein „Schon erledigt“)
	elseif ( 'journal' === $art ) { $karte .= '<button type="button" class="mxdt-b a" data-a="jsave">' . esc_html( $knopf ) . '</button>'; }
	elseif ( 'haken' === $art ) { $karte .= '<button type="button" class="mxdt-b a" data-a="done">' . esc_html( $knopf ) . '</button>'; }
	elseif ( 'seite' === $art ) { $karte .= '<a class="mxdt-b a" data-a="weg" href="' . esc_url( add_query_arg( 'dl', '1', $x['u'] ) ) . '">' . esc_html( $knopf ) . '</a>'; }
	else { $karte .= '<button type="button" class="mxdt-b a" data-a="frame">' . esc_html( $knopf ) . '</button>'; }
	$lat = 2 === $pass ? '<button type="button" class="mxdt-b c" data-a="skip" data-w="lat">Später</button>' : '';
	if ( 'plus_pr' === $art || 'plus_z' === $art ) { $karte .= $lat . '<button type="button" class="mxdt-b c' . ( 2 === $pass ? '' : ' w' ) . '" data-a="skip" data-w="' . esc_attr( $sk[0] ) . '">' . esc_html( $sk[1] ) . '</button>'; }
	elseif ( 'haken' !== $art ) { $karte .= '<button type="button" class="mxdt-b b" data-a="done">&#10003; Schon erledigt</button>' . $lat . '<button type="button" class="mxdt-b c" data-a="skip" data-w="' . esc_attr( $sk[0] ) . '">' . esc_html( $sk[1] ) . '</button>'; }
	else { $karte .= $lat . '<button type="button" class="mxdt-b c' . ( 2 === $pass ? '' : ' w' ) . '" data-a="skip" data-w="' . esc_attr( $sk[0] ) . '">' . esc_html( $sk[1] ) . '</button>'; }
	$karte .= '</div><p class="mxdt-err" hidden>Das hat leider nicht geklappt. Bitte noch einmal tippen.</p></div>';
	$fenster = '';
	if ( 'fenster' === $art ) {
		$fenster = '<div class="mxdt-f" hidden><div class="mxdt-fb"><button type="button" class="mxdt-b c" data-a="fzu" aria-label="Fenster schließen">&#10005;</button><button type="button" class="mxdt-b b" data-a="ffertig">&#10003; Fertig, weiter</button><button type="button" class="mxdt-b c" data-a="skip" data-w="' . esc_attr( $sk[0] ) . '">' . esc_html( $sk[1] ) . '</button></div>'
			. '<iframe class="mxdt-fra" title="' . esc_attr( $x['t'] ) . '" data-src="' . esc_url( add_query_arg( 'dlf', '1', $x['u'] ) ) . '"></iframe><p class="mxdt-fl"><a data-a="weg" href="' . esc_url( add_query_arg( 'dl', '1', $x['u'] ) ) . '">Seite einzeln öffnen</a></p></div>';
	}
	$pl = function_exists( 'mxht_panel' ) ? mxht_panel( $uid, false, 'mxht' ) : '';
	return mxdl_css() . '<div class="mxdt"' . $wurzel . $attr . '>' . $kopf . $karte . ( '' === $pl ? mxdl_liste_html( $uid, $id ) : '' ) . $fenster . '<div class="mxdt-flash" aria-hidden="true">&#10003;</div></div>' . ( '' !== $pl ? '<style>.mxdt-pl{margin:14px 0 0}.mxdt-pl p:has(>.mxdl-start){display:none!important}</style><div class="mxdt-pl">' . $pl . '</div>' : '' ) . mxdl_js() . mxdl_zeitzone_js();
}
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'durchlauf' === $ans ? mxdl_html( $uid ) : $x; }, 10, 3 );

// Kleiner Knopf "Zurück zum Durchlauf" oben auf Seiten, die einzeln aus dem Durchlauf geöffnet wurden (Gespräche mit Alma und Luna)
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$akt = $uid ? (int) get_user_meta( $uid, 'mxdl_aktiv', true ) : 0;
	if ( ( isset( $_GET['dl'] ) || ( $akt && time() - $akt < 90 * MINUTE_IN_SECONDS ) ) && 'durchlauf' !== ( $_GET['ansicht'] ?? '' ) && ! isset( $_GET['dlende'] ) && ! isset( $_GET['dlf'] ) ) { $h .= mxdl_css() . '<a class="mxdt-back" href="' . esc_url( mxdl_url() ) . '">&larr; Zurück zum Durchlauf</a>'; }
	return $h;
}, 50, 2 );

// Startknopf in "Heute für dich" (Liste und Kachel). $dunkel = für die dunkle Kachel in App und Handy
function mxdl_start_html( $offen, $dunkel = false ) {
	if ( $offen < 1 ) { return ''; }
	$uid = get_current_user_id(); $l = $uid ? mxdl_lauf( $uid ) : array( 'seit' => 0 );
	$st = $dunkel ? 'background:#f3d27a;color:#0b0720!important;' : 'background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;';
	return '<p style="margin:10px 0 4px"><a class="mxdl-start" href="' . esc_url( mxdl_url() ) . '" style="display:flex;align-items:center;justify-content:center;min-height:48px;padding:10px 16px;border-radius:999px;' . $st . 'font-weight:800;font-size:16px;text-decoration:none">&#9654; ' . ( ! empty( $l['seit'] ) ? 'Weitermachen' : 'Tag durchgehen' ) . '</a></p>';
}

add_action( 'init', function () { if ( isset( $_GET['dlende'] ) && is_user_logged_in() ) { delete_user_meta( get_current_user_id(), 'mxdl_aktiv' ); } } );
