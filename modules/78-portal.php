<?php
/**
 * Mentor Portal: eigener, privater Bereich (nur Admin) mit Wissens-KI, Wandel, Klartraum-Unterricht und Uebungsreihen,
 * dazu der Kostenzaehler fuer die KI-Aufrufe (in US-Dollar).
 */
defined( 'ABSPATH' ) || exit;

// ---------------------------------------------------------------------------
// Zugang zum Mentor Portal: die Administratorin oder jede Person mit gekauftem Zugang.
// Der Kauf läuft so: Digistore24 (Produkt 575635) -> WooCommerce-Produkt 38790 -> Mitgliederbereich "Mentor Portal".
// Wer Zugang zu diesem Bereich hat (Kauf, Admin-Verwaltung unter Kurse -> Verwaltung -> Zugänge), sieht das ganze Mentor Portal.
// Erstattung, Rückbuchung und letzter bezahlter Tag nehmen den Zugang wieder weg (Modul Digistore24 Plus).
// ---------------------------------------------------------------------------
function mxp_produkt_woo() { return 38790; }
function mxp_produkt_digistore() { return '575635'; }
function mxp_bereich_id() { return (int) get_option( 'mxp_bereich', 0 ); }
// Die sechs Bereiche: Schlüssel => array( Name, Standard-Budget in US-Dollar pro Person und Monat bei Einzelkauf )
function mxp_bereiche() {
	return array(
		'wissen'    => array( 'AI-Mind', 4.0 ),
		'wandel'    => array( 'Wandel mit Alma', 10.0 ),
		'klartraum' => array( 'Klartraum mit Luna', 5.0 ),
		'durchlauf' => array( 'Deep Dive', 10.0 ),
		'stress'    => array( 'Ruhepol', 2.0 ),
		'academy'   => array( 'Academy', 0.0 ),
	);
}
// Schlüssel => ID des Mitgliederbereichs (Beitrag mx_bereich) je Einzelbereich
function mxp_bz_ids() { $o = get_option( 'mxp_bz', array() ); return is_array( $o ) ? $o : array(); }
// Zugang: Admin, Paket (alle Bereiche) oder der einzeln gekaufte Bereich. $key leer = irgendein Bereich.
function mxp_hat_zugang( $key = '', $uid = 0 ) {
	static $c = array();
	if ( is_int( $key ) ) { $uid = $key; $key = ''; }
	$key = (string) $key; $uid = (int) ( $uid ?: get_current_user_id() );
	if ( $uid < 1 ) { return false; }
	$ck = $uid . '|' . $key; if ( isset( $c[ $ck ] ) ) { return $c[ $ck ]; }
	$ok = user_can( $uid, 'manage_options' );
	if ( ! $ok && function_exists( 'mxk_has_access' ) ) {
		$b = mxp_bereich_id(); $ok = $b > 0 && mxk_has_access( $b, $uid );
		if ( ! $ok ) {
			$ids = mxp_bz_ids(); $keys = '' === $key ? array_keys( mxp_bereiche() ) : array( $key );
			foreach ( $keys as $k ) { $id = (int) ( $ids[ $k ] ?? 0 ); if ( $id > 0 && mxk_has_access( $id, $uid ) ) { $ok = true; break; } }
		}
	}
	return $c[ $ck ] = (bool) $ok;
}
// Hat die Person das ganze Paket (oder ist Admin)?
function mxp_hat_paket( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( $uid < 1 ) { return false; }
	if ( user_can( $uid, 'manage_options' ) ) { return true; }
	$b = mxp_bereich_id(); return $b > 0 && function_exists( 'mxk_has_access' ) && mxk_has_access( $b, $uid );
}
function mxp_ok() { return is_user_logged_in() && mxp_hat_zugang(); }
function mxp_ansichten() { return array( 'uebung', 'transformation', 'klartraum', 'wissen' ); }

// Einmalig einrichten: Mitgliederbereich anlegen, Produkt 38790 zuordnen, Digistore24-Zuordnung eintragen, bereits bezahlte Bestellungen freischalten
add_action( 'wp_loaded', function () {
	if ( '1' === (string) get_option( 'mxp_zugang_ver', '' ) || ! post_type_exists( 'mx_bereich' ) || ! function_exists( 'mxk_order_paid' ) ) { return; }
	$id = mxp_bereich_id();
	if ( ! $id || 'mx_bereich' !== get_post_type( $id ) ) {
		$link = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'uebung' ) ) : home_url( '/community/' );
		$id = wp_insert_post( array(
			'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Matrixxer Portal', 'post_name' => 'matrixxer-portal',
			'post_content' => '<p>Dein Zugang zum Mentor Portal ist aktiv.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zum Mentor Portal</a></p>',
		), true );
		if ( is_wp_error( $id ) || ! $id ) { return; }
		update_option( 'mxp_bereich', (int) $id, false );
	}
	$id = (int) $id;
	$map = (array) get_option( 'mxk_produkte', array() );
	if ( empty( $map[ mxp_produkt_woo() ] ) ) { $map[ mxp_produkt_woo() ] = array( $id ); update_option( 'mxk_produkte', $map, false ); }
	$ds = get_option( 'mxds_map', array() ); $ds = is_array( $ds ) ? $ds : array();
	if ( empty( $ds[ mxp_produkt_digistore() ] ) ) { $ds[ mxp_produkt_digistore() ] = mxp_produkt_woo(); update_option( 'mxds_map', $ds, false ); }
	if ( function_exists( 'wc_get_orders' ) ) {
		// Nur Bestellungen mit dem Mentor-Portal-Produkt (andere Zugänge bleiben unberührt)
		try {
			foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
				if ( ! $o instanceof WC_Order ) { continue; }
				foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === mxp_produkt_woo() ) { mxk_order_paid( $o ); break; } }
			}
		} catch ( \Throwable $e ) { unset( $e ); }
	}
	update_option( 'mxp_zugang_ver', '1', false );
}, 30 );
// "Öffnen" in Mein Konto → Meine Zugänge führt direkt ins Mentor Portal bzw. in den gekauften Bereich (statt über die Zwischenseite)
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! is_singular( 'mx_bereich' ) || isset( $_GET['preview'] ) || ! function_exists( 'mxk_has_access' ) ) { return; }
	$id = (int) get_queried_object_id(); if ( ! $id || ! mxk_has_access( $id ) ) { return; }
	$ziel = '';
	if ( $id === mxp_bereich_id() ) { $ziel = mxp_url(); }
	else {
		$an = array( 'wissen' => 'wissen', 'wandel' => 'transformation', 'klartraum' => 'klartraum' );
		foreach ( mxp_bz_ids() as $k => $bid ) { if ( (int) $bid === $id && isset( $an[ $k ] ) ) { $ziel = mxp_url( $an[ $k ] ); break; } }
	}
	if ( '' !== $ziel ) { wp_safe_redirect( $ziel ); exit; }
}, 2 );
// Einmalige Korrektur: Produkt 38790 muss genau den Bereich "Mentor Portal" öffnen (nicht einen älteren Bereich wie "Astralreisen Intensiv")
function mxp_zuordnung_reparieren() {
	if ( '1' === (string) get_option( 'mxp_zugang_ver2', '' ) || ! post_type_exists( 'mx_bereich' ) || ! function_exists( 'mxk_order_paid' ) ) { return; }
	$id = mxp_bereich_id();
	if ( ! $id || 'mx_bereich' !== get_post_type( $id ) || 'Matrixxer Portal' !== get_the_title( $id ) ) {
		$vor = get_posts( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'title' => 'Mentor Portal', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $vor ) { $id = (int) $vor[0]; } else {
			$link = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'uebung' ) ) : home_url( '/community/' );
			$id = wp_insert_post( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Matrixxer Portal', 'post_name' => 'matrixxer-portal',
				'post_content' => '<p>Dein Zugang zum Mentor Portal ist aktiv.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zum Mentor Portal</a></p>' ), true );
			if ( is_wp_error( $id ) || ! $id ) { return; }
		}
		update_option( 'mxp_bereich', (int) $id, false ); update_option( 'mxp_hat_cache_reset', time(), false );
	}
	$id = (int) $id; $map = (array) get_option( 'mxk_produkte', array() );
	if ( array( $id ) !== array_map( 'intval', (array) ( $map[ mxp_produkt_woo() ] ?? array() ) ) ) { $map[ mxp_produkt_woo() ] = array( $id ); update_option( 'mxk_produkte', $map, false ); }
	if ( function_exists( 'wc_get_orders' ) ) {
		try {
			foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
				if ( ! $o instanceof WC_Order ) { continue; }
				foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === mxp_produkt_woo() ) { mxk_order_paid( $o ); break; } }
			}
		} catch ( \Throwable $e ) { unset( $e ); }
	}
	update_option( 'mxp_zugang_ver2', '1', false );
}
add_action( 'wp_loaded', 'mxp_zuordnung_reparieren', 33 );
// Einzelbereiche als Mitgliederbereiche anlegen (einmalig je Bereich); Zuordnung zu Produkten steht im Kosten-Bereich
function mxp_bz_sichern() {
	if ( ! post_type_exists( 'mx_bereich' ) ) { return; }
	$ids = mxp_bz_ids(); $neu = false;
	foreach ( mxp_bereiche() as $k => $b ) {
		$id = (int) ( $ids[ $k ] ?? 0 ); if ( $id > 0 && 'mx_bereich' === get_post_type( $id ) ) { continue; }
		$link = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'uebung' ) ) : home_url( '/community/' );
		$n = wp_insert_post( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Portal: ' . $b[0], 'post_name' => 'portal-' . $k,
			'post_content' => '<p>Dein Zugang zu ' . esc_html( $b[0] ) . ' ist aktiv.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zum Mentor Portal</a></p>' ), true );
		if ( ! is_wp_error( $n ) && $n ) { $ids[ $k ] = (int) $n; $neu = true; }
	}
	if ( $neu ) { update_option( 'mxp_bz', $ids, false ); }
	return $ids;
}
add_action( 'wp_loaded', 'mxp_bz_sichern', 31 );
// Digistore24: ein Produkt (575635) mit mehreren Zahlungsplänen. Die Zahlungsplan-Nr. (payplan_id) sagt, was gekauft wurde.
function mxp_plaene() {
	$o = get_option( 'mxp_plan', null );
	if ( ! is_array( $o ) ) { return array( 'paket' => '1554612', 'wissen' => '1189206', 'durchlauf' => '1556386', 'wandel' => '1554617', 'klartraum' => '1554628', 'stress' => '1554630', 'academy' => '1554615' ); }
	return $o;
}
// Gibt die WooCommerce-Produkt-Nr. zurück, null = kein Mentor-Portal-Produkt (normale Zuordnung gilt), 0 = Mentor-Portal-Produkt, aber unbekannter Zahlungsplan
function mxp_plan_woo( $ds_produkt, $plan ) {
	if ( (string) $ds_produkt !== mxp_produkt_digistore() ) { return null; }
	$plan = preg_replace( '/\D/', '', (string) $plan );
	// Schickt Digistore keine Zahlungsplan-Nr. mit, gilt im Modus "nur Gesamtpaket verkaufen" jeder Kauf dieses Produkts als Paket
	if ( '' === $plan && mxp_nur_paket() ) { return mxp_produkt_woo(); }
	$k = '' === $plan ? false : array_search( $plan, array_map( 'strval', mxp_plaene() ), true );
	if ( false === $k ) {
		$l = get_option( 'mxp_plan_unbekannt', array() ); $l = is_array( $l ) ? $l : array(); array_unshift( $l, wp_date( 'j.n. H:i' ) . ' · Plan ' . ( '' === $plan ? 'leer' : $plan ) ); update_option( 'mxp_plan_unbekannt', array_slice( $l, 0, 10 ), false );
		return 0;
	}
	if ( 'paket' === $k || 'paket_reg' === $k ) { return mxp_produkt_woo(); }
	$z = get_option( 'mxp_bzprod', array() ); return (int) ( is_array( $z ) ? ( $z[ $k ]['woo'] ?? 0 ) : 0 );
}
function mxp_nur_paket() { return '0' !== (string) get_option( 'mxp_nur_paket', '1' ); }
// Einführungspreis mit begrenzten Plätzen: Plan 'paket' = Einführungsplan, 'paket_reg' = regulärer Paketpreis (öffnet ebenfalls alles)
function mxp_fr_max() { return max( 0, (int) get_option( 'mxp_fr_max', 10 ) ); }
function mxp_fr_markieren( $order, $plan ) {
	$plan = preg_replace( '/\D/', '', (string) $plan ); $pl = mxp_plaene();
	if ( '' === $plan ) {
		// Ohne Zahlungsplan-Nr. (Modus "nur Gesamtpaket"): Paket-Bestellung zählt als Einführungsplatz, solange welche frei sind
		if ( ! mxp_nur_paket() || mxp_fr_frei() < 1 ) { return; }
		$ist = false; foreach ( $order->get_items() as $it ) { if ( (int) $it->get_product_id() === mxp_produkt_woo() ) { $ist = true; break; } }
		if ( ! $ist ) { return; }
	} elseif ( empty( $pl['paket'] ) || (string) $pl['paket'] !== $plan ) { return; }
	$order->update_meta_data( '_mxp_fr', 1 ); $order->save();
}
// Belegte Einführungsplätze: Bestellungen mit Einführungsplan, außer erstattet, zurückgebucht oder fehlgeschlagen (gekündigte zählen weiter)
function mxp_fr_belegt() {
	if ( ! function_exists( 'wc_get_orders' ) ) { return 0; }
	$ids = wc_get_orders( array( 'meta_key' => '_mxp_fr', 'meta_value' => '1', 'status' => array( 'completed', 'processing', 'on-hold', 'pending', 'cancelled' ), 'limit' => -1, 'return' => 'ids' ) );
	return is_array( $ids ) ? count( $ids ) : 0;
}
function mxp_fr_frei() { return max( 0, mxp_fr_max() - mxp_fr_belegt() ); }
function mxp_fr_html( $a = array() ) {
	$max = mxp_fr_max(); if ( $max < 1 ) { return ''; }
	$a = shortcode_atts( array( 'preis' => '39 €' ), (array) $a ); $frei = mxp_fr_frei();
	$st = 'margin:10px 0;padding:12px 14px;border-radius:14px;text-align:center;border:1px solid #b9a6f5;background:#f3f0ff;color:#2b1b6e';
	if ( $frei > 0 ) {
		return '<div class="mxp-fr" style="' . $st . '"><b>Einführungspreis ' . esc_html( $a['preis'] ) . ' im Monat</b><br>Noch <b>' . (int) $frei . ' von ' . (int) $max . '</b> Plätzen frei. Wer jetzt dabei ist, behält diesen Preis für immer. Je mehr Bereiche dazukommen, desto höher wird der Preis für alle, die später einsteigen.</div>';
	}
	return '<div class="mxp-fr" style="' . $st . '"><b>Die ersten ' . (int) $max . ' Einführungsplätze sind vergeben.</b><br>Wer jetzt einsteigt, zahlt den aktuellen Preis. Er steigt, wenn weitere Bereiche dazukommen.</div>';
}
add_shortcode( 'matrixxer_plaetze', 'mxp_fr_html' );
// Für jeden Einzelbereich ein verstecktes WooCommerce-Produkt anlegen (damit die Bestellung entsteht und der Zugang vergeben wird)
function mxp_woo_sichern() {
	if ( ! class_exists( 'WC_Product_Simple' ) || '1' === (string) get_option( 'mxp_woo_ver', '' ) ) { return; }
	$ids = mxp_bz_sichern(); $ids = is_array( $ids ) ? $ids : mxp_bz_ids(); if ( count( $ids ) < count( mxp_bereiche() ) ) { return; }
	$preis = array( 'wissen' => '27.90', 'wandel' => '24.90', 'klartraum' => '24.90', 'durchlauf' => '21.90', 'stress' => '9.90', 'academy' => '9.90' );
	$z = get_option( 'mxp_bzprod', array() ); $z = is_array( $z ) ? $z : array(); $map = (array) get_option( 'mxk_produkte', array() );
	foreach ( mxp_bereiche() as $k => $b ) {
		$w = (int) ( $z[ $k ]['woo'] ?? 0 );
		if ( ! $w || ! wc_get_product( $w ) ) {
			try { $pr = new WC_Product_Simple(); $pr->set_name( 'Matrixxer Portal: ' . $b[0] ); $pr->set_status( 'private' ); $pr->set_virtual( true ); $pr->set_catalog_visibility( 'hidden' ); $pr->set_regular_price( $preis[ $k ] ?? '0' ); $w = (int) $pr->save(); } catch ( \Throwable $e ) { $w = 0; }
		}
		if ( $w > 0 ) { $z[ $k ] = array( 'woo' => $w, 'ds' => '' ); if ( empty( $map[ $w ] ) ) { $map[ $w ] = array( (int) $ids[ $k ] ); } }
	}
	update_option( 'mxp_bzprod', $z, false ); update_option( 'mxk_produkte', $map, false ); update_option( 'mxp_woo_ver', '1', false );
}
add_action( 'wp_loaded', 'mxp_woo_sichern', 32 );
function mxp_url( $a = 'uebung' ) { return mxco_url( array( 'ansicht' => $a ) ); }

// ---------------------------------------------------------------------------
// Kostenzaehler
// ---------------------------------------------------------------------------
function mxp_tags() { return array( 'wissen' => 'Wissens-KI', 'wandel' => 'Wandel', 'klartraum' => 'Klartraum-Unterricht', 'analyse' => 'Meine Analyse (alle Nutzer)', 'trigger' => 'Trigger-Vorschläge (alle Nutzer)', 'admin' => 'Admin-Helfer', 'stress' => 'Ruhepol', 'durchlauf' => 'Deep Dive (Beobachter)', 'traumdeutung' => 'Traumdeutung', 'aspekte' => 'Aspekte-Helfer (Beobachter)', 'lebensmittel' => 'Lebensmittel-Nährwerte (Logbuch, alle Nutzer)' ); }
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
// Messung der Eingabe je Bereich und Art (chat = Antwort im Gespräch, neben = Hintergrund wie Gedächtnis-Update):
// Anzahl, Zeichen Systemtext fest / Stand-Block / Verlauf, Token (Eingabe, Ausgabe, Speicher gelesen, Speicher geschrieben), Pausen über 5 Minuten, erste Antwort, geänderter fester Text
function mxp_ein_log( $tag, $kind, $lf, $lv, $lm, $u, $hash = '' ) {
	$tag = sanitize_key( $tag ); if ( '' === $tag ) { return; }
	$o = get_option( 'mxp_ein', array() ); $o = is_array( $o ) ? $o : array();
	$x = $o[ $tag ][ $kind ] ?? array_fill( 0, 11, 0 );
	$x[0]++; $x[1] += (int) $lf; $x[2] += (int) $lv; $x[3] += (int) $lm;
	$x[4] += (int) ( $u['input_tokens'] ?? 0 ); $x[5] += (int) ( $u['output_tokens'] ?? 0 ); $x[6] += (int) ( $u['cache_read_input_tokens'] ?? 0 ); $x[7] += (int) ( $u['cache_creation_input_tokens'] ?? 0 );
	$uid = get_current_user_id();
	if ( 'chat' === $kind && $uid > 0 ) {
		$lc = get_user_meta( $uid, 'mxp_lc', true ); $lc = is_array( $lc ) ? $lc : array(); $alt = $lc[ $tag ] ?? array( 0, '' ); $now = time();
		if ( (int) $alt[0] < 1 ) { $x[9]++; } elseif ( $now - (int) $alt[0] > 300 ) { $x[8]++; }
		if ( (int) $alt[0] > 0 && '' !== $hash && (string) $alt[1] !== $hash ) { $x[10]++; }
		$lc[ $tag ] = array( $now, $hash ); update_user_meta( $uid, 'mxp_lc', $lc );
	}
	$o[ $tag ][ $kind ] = $x; if ( ! isset( $o['seit'] ) ) { $o['seit'] = wp_date( 'Y-m-d' ); }
	update_option( 'mxp_ein', $o, false );
}
function mxp_ein_html() {
	$o = get_option( 'mxp_ein', array() ); if ( ! is_array( $o ) || count( $o ) < 1 ) { return '<div class="mxp-tab"><b>Eingabe pro Antwort</b><p class="mxk-small" style="margin:6px 0 0">Noch keine Messwerte. Sie erscheinen nach den nächsten KI-Antworten.</p></div>'; }
	$nm = mxp_tags(); $kn = array( 'chat' => 'Antwort im Gespräch', 'neben' => 'Hintergrund (z. B. Gedächtnis)' );
	$h = '<div class="mxp-tab"><b>Eingabe pro Antwort (gemessen' . ( ! empty( $o['seit'] ) ? ' seit ' . esc_html( date_i18n( 'j. F', strtotime( $o['seit'] . ' 12:00' ) ) ) : '' ) . ')</b>';
	foreach ( array( 'wandel', 'klartraum', 'durchlauf', 'wissen' ) as $t ) {
		foreach ( array( 'chat', 'neben' ) as $k ) {
			$x = $o[ $t ][ $k ] ?? null; if ( ! is_array( $x ) || $x[0] < 1 ) { continue; }
			$n = $x[0]; $ein = $x[4] + $x[6] + $x[7]; $tok = function ( $z ) use ( $n ) { return (int) round( $z / $n ); };
			$kost = mxp_betrag( array( $x[4], $x[5], $x[6], $x[7] ) ) / $n;
			$h .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1fr)"><span><b>' . esc_html( ( $nm[ $t ] ?? $t ) . ' · ' . $kn[ $k ] ) . '</b> · ' . (int) $n . ' Antworten · Ø ' . esc_html( mxp_usd( $kost ) ) . '<br><small style="opacity:.8">Eingabe Ø ' . number_format( $tok( $ein ), 0, ',', '.' ) . ' Token: '
				. ( $ein > 0 ? round( 100 * $x[6] / $ein ) : 0 ) . ' % aus dem Speicher gelesen, ' . ( $ein > 0 ? round( 100 * $x[7] / $ein ) : 0 ) . ' % neu im Speicher abgelegt, ' . ( $ein > 0 ? round( 100 * $x[4] / $ein ) : 0 ) . ' % ohne Speicher · Ausgabe Ø ' . $tok( $x[5] ) . ' Token<br>'
				. 'Größe (ca. Token): fester Text ' . number_format( (int) round( $x[1] / $n / 3.3 ), 0, ',', '.' ) . ', Stand-Block ' . number_format( (int) round( $x[2] / $n / 3.3 ), 0, ',', '.' ) . ', Verlauf ' . number_format( (int) round( $x[3] / $n / 3.3 ), 0, ',', '.' )
				. ( 'chat' === $k ? '<br>Pause über 5 Minuten vor der Antwort: ' . (int) $x[8] . ' von ' . (int) $n . ' · fester Text hat sich geändert: ' . (int) $x[10] . ' von ' . (int) $n : '' ) . '</small></span></div>';
		}
	}
	return $h . '<p class="mxk-small" style="margin:6px 0 0">Der feste Text steht vorn und kann zwischengespeichert werden. Ändert er sich zwischen zwei Antworten, wird er jedes Mal neu bezahlt. Nach 5 Minuten Pause ist der Speicher abgelaufen.</p></div>';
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
// KI-Monatsbudget pro Person (gemeinsam fuer alle Mentor-Portal-Bereiche)
// Zaehlt die echten Kosten jeder Antwort pro Person und Kalendermonat. Ist das Budget aufgebraucht, antwortet die KI bis zum 1. des naechsten Monats nicht mehr.
// Standard: aus. Die Admin-Person ist ausgenommen, ausser sie schaltet "Auch fuer mich pruefen" ein (Test).
// ---------------------------------------------------------------------------
function mxp_bud_tags() { return array( 'wissen', 'wandel', 'klartraum', 'stress', 'durchlauf', 'astral', 'dissoziation' ); }
function mxp_bud_einst() {
	$e = get_option( 'mxp_bud', null );
	// Noch nie gespeichert: das Budget ist von Anfang an eingeschaltet (Schutz vor unbegrenzten KI-Kosten, sobald Käufer das Mentor Portal nutzen)
	if ( ! is_array( $e ) ) { return array( 'aktiv' => 1, 'usd' => 20.0, 'test' => 0 ); }
	return array( 'aktiv' => ! empty( $e['aktiv'] ) ? 1 : 0, 'usd' => isset( $e['usd'] ) && (float) $e['usd'] > 0 ? (float) $e['usd'] : 20.0, 'test' => ! empty( $e['test'] ) ? 1 : 0 ); }
// Budget je Bereich bei Einzelkauf (US-Dollar pro Monat); gespeichert oder Standard
function mxp_bud_caps() {
	$o = get_option( 'mxp_bud_b', array() ); $o = is_array( $o ) ? $o : array(); $r = array();
	foreach ( mxp_bereiche() as $k => $b ) { $r[ $k ] = isset( $o[ $k ] ) ? max( 0.0, (float) $o[ $k ] ) : (float) $b[1]; }
	return $r;
}
// Monatsbudget dieser Person: Paket/Admin = gemeinsames Budget, Einzelkauf = Summe der Budgets der gekauften Bereiche (höchstens das Paket-Budget)
function mxp_bud_limit( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); $e = mxp_bud_einst();
	if ( mxp_hat_paket( $uid ) ) { return (float) $e['usd']; }
	$caps = mxp_bud_caps(); $sum = 0.0;
	foreach ( mxp_bz_ids() as $k => $id ) { if ( (int) $id > 0 && function_exists( 'mxk_has_access' ) && mxk_has_access( (int) $id, $uid ) ) { $sum += (float) ( $caps[ $k ] ?? 0 ); } }
	return min( $sum, (float) $e['usd'] );
}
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
	$e = mxp_bud_einst(); if ( mxp_bud_verbrauch( get_current_user_id() ) < mxp_bud_limit( get_current_user_id() ) ) { return ''; }
	$next = date_i18n( 'j. F', strtotime( 'first day of next month', current_time( 'timestamp' ) ) );
	return 'Deine Gesprächszeit für diesen Monat ist aufgebraucht. Am ' . $next . ' geht es weiter. Alles bisher Festgehaltene ist gespeichert.';
}
function mxp_bud_balken() {
	if ( ! is_user_logged_in() ) { return ''; }
	$uid = get_current_user_id(); $adm = user_can( $uid, 'manage_options' ); $e = mxp_bud_einst();
	if ( ! $adm && ! $e['aktiv'] ) { return ''; }
	$gilt = mxp_bud_gilt( $uid ); $used = mxp_bud_verbrauch( $uid ); $lim = mxp_bud_limit( $uid ); $pct = $lim > 0 ? min( 100, max( 0, round( $used / $lim * 100 ) ) ) : 0; $rest = 100 - $pct;
	$farbe = $rest <= 10 ? '#d64545' : ( $rest <= 30 ? '#e0a02b' : '#4caf7d' );
	$next = date_i18n( 'j. F', strtotime( 'first day of next month', current_time( 'timestamp' ) ) );
	$h = '<style>.mxp-bud{margin:0 0 14px;padding:12px 14px;border-radius:14px;background:#f3f0ff;border:1px solid #d9d0ff;color:#241a4d}.mxp-bud b{font-size:14px}.mxp-bud small{display:block;margin-top:4px;font-size:12.5px;opacity:.8}.mxp-bud .ba{height:9px;border-radius:99px;background:#e1dbf7;margin-top:7px;overflow:hidden}.mxp-bud .ba i{display:block;height:100%;border-radius:99px}</style>';
	$h .= '<div class="mxp-bud"><b>💬 Deine Gesprächszeit diesen Monat: noch ' . (int) $rest . ' %</b><div class="ba"><i style="width:' . (int) $rest . '%;background:' . $farbe . '"></i></div>';
	if ( $gilt && $rest <= 10 ) { $h .= '<small>Deine Gesprächszeit ist fast aufgebraucht. Am ' . esc_html( $next ) . ' startet dein neuer Monat.</small>'; }
	elseif ( $gilt ) { $h .= '<small>Gilt gemeinsam für alle Mentor-Portal-Bereiche. Am ' . esc_html( $next ) . ' startet dein neuer Monat.</small>'; }
	if ( $adm ) { $h .= '<small>' . ( $e['aktiv'] && $e['test'] ? 'Test für dich aktiv' : ( $e['aktiv'] ? 'Als Administratorin hast du kein Limit' : 'Vorschau, das Budget ist noch ausgeschaltet' ) ) . ' · verbraucht ' . esc_html( mxp_usd( $used ) ) . ' von ' . esc_html( mxp_usd( $lim ) ) . '</small>'; }
	return $h . '</div>';
}
// Speichern per normalem Formular (funktioniert ohne JavaScript, auch in der App)
add_action( 'admin_post_mxp_bud', function () {
	check_admin_referer( 'mxp_bud', 'n' ); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Nur für die Administratorin.' ); }
	$ziel = remove_query_arg( 'mxp_ok', wp_get_referer() ?: home_url( '/community/' ) ); $do = sanitize_key( $_POST['mxp_do'] ?? 'save' );
	if ( 'reset' === $do ) { delete_user_meta( get_current_user_id(), 'mxp_bud' ); }
	else {
		$usd = round( (float) str_replace( ',', '.', (string) ( $_POST['usd'] ?? '' ) ), 2 ); if ( $usd < 1 ) { $usd = 1; } if ( $usd > 500 ) { $usd = 500; }
		update_option( 'mxp_bud', array( 'aktiv' => ! empty( $_POST['aktiv'] ) ? 1 : 0, 'usd' => $usd, 'test' => ! empty( $_POST['test'] ) ? 1 : 0 ), false );
		update_option( 'mxp_spar', ! empty( $_POST['spar'] ) ? '1' : '0', false );
		// Budget je Einzelbereich, Zuordnung Woo-Produkt und Digistore-Zahlungsplan
		$ids = mxp_bz_sichern(); $ids = is_array( $ids ) ? $ids : mxp_bz_ids(); $caps = array(); $alt = get_option( 'mxp_bzprod', array() ); $alt = is_array( $alt ) ? $alt : array(); $neu = array(); $plan = array();
		$map = (array) get_option( 'mxk_produkte', array() );
		foreach ( mxp_bereiche() as $k => $b ) {
			$caps[ $k ] = max( 0.0, round( (float) str_replace( ',', '.', (string) ( $_POST['cap'][ $k ] ?? 0 ) ), 2 ) );
			$woo = (int) ( $_POST['woo'][ $k ] ?? 0 ); $bid = (int) ( $ids[ $k ] ?? 0 ); $ow = (int) ( $alt[ $k ]['woo'] ?? 0 );
			if ( $ow && $ow !== $woo && isset( $map[ $ow ] ) && array( $bid ) === array_map( 'intval', (array) $map[ $ow ] ) ) { unset( $map[ $ow ] ); }
			if ( $woo > 0 && $bid > 0 ) { $map[ $woo ] = array( $bid ); }
			$neu[ $k ] = array( 'woo' => $woo, 'ds' => '' );
			$plan[ $k ] = preg_replace( '/\D/', '', (string) ( $_POST['plan'][ $k ] ?? '' ) );
		}
		$plan['paket'] = preg_replace( '/\D/', '', (string) ( $_POST['plan']['paket'] ?? '' ) ); $plan['paket_reg'] = preg_replace( '/\D/', '', (string) ( $_POST['plan']['paket_reg'] ?? '' ) );
		update_option( 'mxp_fr_max', max( 0, (int) ( $_POST['fr_max'] ?? 10 ) ), false ); update_option( 'mxp_nur_paket', ! empty( $_POST['nur_paket'] ) ? '1' : '0', false );
		update_option( 'mxp_plan', array_filter( $plan, 'strlen' ), false );
		update_option( 'mxp_bud_b', $caps, false ); update_option( 'mxp_bzprod', $neu, false ); update_option( 'mxk_produkte', $map, false );
	}
	wp_safe_redirect( add_query_arg( 'mxp_ok', $do, $ziel ) ); exit;
} );
function mxp_bud_admin_html() {
	$e = mxp_bud_einst(); $m = wp_date( 'Y-m' );
	$ok = sanitize_key( $_GET['mxp_ok'] ?? '' ); $ziel = remove_query_arg( 'mxp_ok', ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$h = '<div class="mxk-card" id="mxp-budk"><h3>💬 Gesprächszeit (KI-Monatsbudget) pro Person</h3><p class="mxk-small">Gemeinsames Budget für alle Mentor-Portal-Bereiche (Wissens-KI, Wandel, Klartraum, Deep Dive, Ruhepol, später Astral und Dissoziation). Ist es aufgebraucht, pausiert die KI bis zum 1. des nächsten Monats. Die Person sieht nur Prozent, keine Dollar.</p>';
	if ( 'save' === $ok ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:#e3f7e9;color:#1c7a3d;font-weight:700">✅ Gespeichert.</p>'; }
	if ( 'reset' === $ok ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:#e3f7e9;color:#1c7a3d;font-weight:700">✅ Dein Verbrauch ist zurückgesetzt.</p>'; }
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxp_bud">' . wp_nonce_field( 'mxp_bud', 'n', false, false ) . '<input type="hidden" name="_wp_http_referer" value="' . esc_url( $ziel ) . '">';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="aktiv" value="1"' . ( $e['aktiv'] ? ' checked' : '' ) . '> Budget einschalten</label>';
	$h .= '<label style="display:block;margin:8px 0">Budget pro Person und Monat (US-Dollar) <input type="text" name="usd" inputmode="decimal" value="' . esc_attr( number_format( $e['usd'], 2, ',', '' ) ) . '" style="width:90px;margin-left:8px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px"></label>';
	$caps = mxp_bud_caps(); $zp = get_option( 'mxp_bzprod', array() ); $zp = is_array( $zp ) ? $zp : array();
	$h .= '<div class="mxp-tab" style="margin:12px 0"><b>Einzelkauf je Bereich</b><p class="mxk-small" style="margin:4px 0 8px">Das Paket (WooCommerce ' . (int) mxp_produkt_woo() . ' / Digistore ' . esc_html( mxp_produkt_digistore() ) . ') öffnet alle Bereiche. Wer einzeln kauft, bekommt nur seinen Bereich und die Summe der Budgets, höchstens das Paket-Budget. Bei Digistore gibt es ein Produkt mit mehreren Zahlungsplänen: Die Nummer des gewählten Zahlungsplans entscheidet, was gekauft wurde. Die WooCommerce-Produkte legt das Plugin selbst an.</p>';
	$pl = mxp_plaene();
	$in = 'width:110px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px';
	$h .= '<div style="margin:10px 0;padding:10px;border-radius:12px;background:#f3f0ff"><b>Gesamtpaket mit Einführungspreis</b>'
		. '<p class="mxk-small" style="margin:4px 0 8px">Belegt: <b>' . (int) mxp_fr_belegt() . ' von ' . (int) mxp_fr_max() . '</b> Einführungsplätzen (erstattete und zurückgebuchte Käufe zählen nicht). Auf der Webseite zeigst du den Zähler mit dem Kurzcode <code>[matrixxer_plaetze]</code>, optional <code>[matrixxer_plaetze preis="39 €"]</code>. Den Preis bei Digistore stellst du selbst um, wenn alle Plätze vergeben sind.</p>'
		. '<label style="display:block;margin:6px 0"><input type="checkbox" name="nur_paket" value="1"' . ( mxp_nur_paket() ? ' checked' : '' ) . '> Ich verkaufe nur das Gesamtpaket (Digistore schickt keine Zahlungsplan-Nr.). Jeder Kauf des Mentor-Portal-Produkts öffnet dann alle Bereiche.</label>'
		. '<label style="display:block;margin:6px 0">Zahlungsplan-Nr. Einführungspreis <input type="text" inputmode="numeric" name="plan[paket]" value="' . esc_attr( $pl['paket'] ?? '' ) . '" style="' . $in . '"></label>'
		. '<label style="display:block;margin:6px 0">Zahlungsplan-Nr. regulärer Paketpreis (später) <input type="text" inputmode="numeric" name="plan[paket_reg]" value="' . esc_attr( $pl['paket_reg'] ?? '' ) . '" style="' . $in . '"></label>'
		. '<label style="display:block;margin:6px 0">Anzahl Einführungsplätze <input type="text" inputmode="numeric" name="fr_max" value="' . (int) mxp_fr_max() . '" style="width:70px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px"></label></div>';
	foreach ( mxp_bereiche() as $k => $b ) {
		$st = 'width:92px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px';
		$h .= '<div style="display:grid;grid-template-columns:minmax(0,1fr);gap:6px;margin:10px 0;padding:10px;border-radius:12px;background:#f3f0ff"><b>' . esc_html( $b[0] ) . '</b>'
			. '<label>Budget pro Monat (US-Dollar) <input type="text" inputmode="decimal" name="cap[' . esc_attr( $k ) . ']" value="' . esc_attr( number_format( $caps[ $k ], 2, ',', '' ) ) . '" style="' . $st . '"></label>'
			. '<label>WooCommerce-Produkt-Nr. <input type="text" inputmode="numeric" name="woo[' . esc_attr( $k ) . ']" value="' . esc_attr( ! empty( $zp[ $k ]['woo'] ) ? (int) $zp[ $k ]['woo'] : '' ) . '" style="' . $st . '"></label>'
			. '<label>Digistore-Zahlungsplan-Nr. <input type="text" inputmode="numeric" name="plan[' . esc_attr( $k ) . ']" value="' . esc_attr( $pl[ $k ] ?? '' ) . '" style="width:110px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px"></label></div>';
	}
	$un = get_option( 'mxp_plan_unbekannt', array() );
	if ( is_array( $un ) && $un ) { $h .= '<p class="mxk-small" style="margin:8px 0;padding:10px;border-radius:10px;background:#fff3e0;color:#8a5a00"><b>Achtung:</b> Käufe mit unbekanntem Zahlungsplan wurden nicht freigeschaltet: ' . esc_html( implode( ' | ', array_slice( $un, 0, 5 ) ) ) . '</p>'; }
	$h .= '</div>';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="test" value="1"' . ( $e['test'] ? ' checked' : '' ) . '> Auch für mich als Admin prüfen (zum Testen)</label>';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="spar" value="1"' . ( mxp_spar_an() ? ' checked' : '' ) . '> Sparmodus (bessere Zwischenspeicherung, senkt die KI-Kosten)</label>';
	$h .= '<p style="margin:10px 0 0"><button type="submit" name="mxp_do" value="save" class="mxk-btn">Speichern</button> <button type="submit" name="mxp_do" value="reset" class="mxk-btn" style="background:#efe9ff!important;color:#3b1fb0!important;border:2px solid #7c4dff;font-weight:800;text-shadow:none">Meinen Verbrauch zurücksetzen</button></p></form>';
	// Verbrauch dieses Monats pro Person
	$rows = array();
	foreach ( get_users( array( 'meta_key' => 'mxp_bud', 'fields' => array( 'ID', 'display_name' ), 'number' => 200 ) ) as $us ) {
		$b = get_user_meta( $us->ID, 'mxp_bud', true ); if ( ! is_array( $b ) || ( $b['m'] ?? '' ) !== $m ) { continue; }
		$rows[] = array( $us->display_name, (float) $b['usd'], (array) ( $b['t'] ?? array() ), mxp_bud_limit( (int) $us->ID ) );
	}
	usort( $rows, function ( $a, $b ) { return $b[1] <=> $a[1]; } );
	if ( $rows ) {
		$nm = mxp_tags(); $h .= '<div class="mxp-tab"><b>Verbrauch diesen Monat</b>';
		foreach ( array_slice( $rows, 0, 20 ) as $r ) {
			$pc = $r[3] > 0 ? round( $r[1] / $r[3] * 100 ) : 0; $t = array(); arsort( $r[2] );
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
	// Preisgrundlage: Kosten je Deep Dive und je Ruhepol-Antwort
	$dl = (int) get_option( 'mxdl_starts', 0 ); $dg = $o['gesamt']['durchlauf'] ?? $leer; $rg = $o['gesamt']['stress'] ?? $leer;
	$h .= mxp_ein_html();
	$h .= '<div class="mxp-tab"><b>Als Preisgrundlage</b>';
	$h .= '<div class="mxp-z"><span>Deep Dive: Ø pro Start</span><span></span><span>' . ( $dl > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dl ) ) : 'noch keine Daten' ) . '</span><span>' . $dl . '</span></div>';
	$h .= '<div class="mxp-z"><span>Deep Dive: Ø pro KI-Antwort</span><span></span><span>' . ( $dg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $dg[4] . '</span></div>';
	$h .= '<div class="mxp-z"><span>Ruhepol: Ø pro KI-Aufruf</span><span></span><span>' . ( $rg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $rg ) / $rg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $rg[4] . '</span></div></div>';
	// Vergleich: bisher (ohne Sparmodus) gegen mit Sparmodus, je Antwort und Anteil aus dem Zwischenspeicher
	$cs = get_option( 'mxp_cstat', array() ); $cs = is_array( $cs ) ? $cs : array();
	$h .= '<div class="mxp-tab"><b>Sparmodus: Kosten je Antwort und Zwischenspeicher-Anteil</b><div class="mxp-z mxp-kopf"><span></span><span>Bisher</span><span>Mit Sparmodus</span><span>Antw.</span></div>';
	foreach ( array( 'durchlauf' => 'Deep Dive', 'wandel' => 'Wandel (Alma)', 'klartraum' => 'Klartraum (Luna)' ) as $t => $nm ) {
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
	$o = mxp_css() . '<nav class="mxp-mini" aria-label="Mentor Portal">';
	$kz = array( 'wissen' => 'wissen', 'transformation' => 'wandel', 'klartraum' => 'klartraum' );
	foreach ( $t as $k => $x ) { if ( isset( $kz[ $k ] ) && ! mxp_hat_zugang( $kz[ $k ] ) ) { continue; } $o .= '<a class="' . ( $k === $aktiv ? 'is-on' : '' ) . '" href="' . esc_url( $x[2] ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '><i>' . $x[0] . '</i>' . esc_html( $x[1] ) . '</a>'; }
	return $o . '</nav>' . ( '' === $aktiv ? '' : mxp_bud_balken() );
}

// Startseite des Mentor Portals: goldene Leiste (AI-Mind) und vier Kacheln
function mxp_start_html() {
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$ac = function_exists( 'mxacd_sichtbar' ) && mxacd_sichtbar();
	$u = wp_get_current_user(); $vn = trim( (string) strtok( (string) $u->display_name, ' ' ) );
	$std = (int) wp_date( 'G' ); $gr = $std < 5 ? 'Gute Nacht' : ( $std < 11 ? 'Guten Morgen' : ( $std < 18 ? 'Hallo' : 'Guten Abend' ) );
	$dk = function_exists( 'mxdk_ok' ) && mxdk_ok() && function_exists( 'mxbo_url' ); $hw = mxp_hat_zugang( 'wissen' );
	$kauf = 'publish' === get_post_status( mxp_produkt_woo() ) ? get_permalink( mxp_produkt_woo() ) : '';
	$dl = $dk ? add_query_arg( 'tab', 'durchlauf', mxbo_url() ) : ( $hw ? mxp_url( 'wissen' ) : ( $kauf ?: mxp_url( 'uebung' ) ) );
	$ast = isset( $akt['astral'] ); $dis = isset( $akt['dissoziation'] );
	// Welten im Kreis (Winkel in Grad, 0 = oben), Reihenfolge im Uhrzeigersinn
	$w = array(
		array( 0, $hw ? mxp_url( 'wissen' ) : '', '&#129504;', 'AI-Mind', 'gold', ! $hw ),
		array( 72, mxp_hat_zugang( 'wandel' ) ? mxp_url( 'transformation' ) : '', '&#129419;', 'Wandel', 'tur', ! mxp_hat_zugang( 'wandel' ) ),
		array( 144, mxp_hat_zugang( 'klartraum' ) ? mxp_url( 'klartraum' ) : '', '&#127769;', 'Klartraum', 'nacht', ! mxp_hat_zugang( 'klartraum' ) ),
		array( 216, $ast ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : '', '&#127756;', 'Astral', 'stern', ! $ast ),
		array( 288, $dis ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : '', '&#129496;', 'Dissoziation', 'ros', ! $dis ),
	);
	$h = mxp_css() . '<style>'
		. '.mxp-or{position:relative;width:100%;max-width:360px;aspect-ratio:1;margin:58px auto 8px}.mxp-or:before{content:"";position:absolute;inset:14%;border:1px dashed rgba(107,95,168,.5);border-radius:50%}.mxp-or:after{content:"";position:absolute;inset:-1%;border:1px solid rgba(107,95,168,.18);border-radius:50%}'
		. '.mxp-core{position:absolute;left:50%;top:50%;width:36%;aspect-ratio:1;translate:-50% -50%;border-radius:50%;display:grid;place-items:center;text-align:center;background:radial-gradient(circle at 35% 30%,#fff3c6,#f0c862 45%,#a8741a);color:#2a1c00!important;font-weight:800;font-size:.86rem;line-height:1.2;text-decoration:none!important;box-shadow:0 0 46px rgba(240,200,98,.6);animation:mxpp 4s ease-in-out infinite;z-index:2}'
		. '@keyframes mxpp{50%{box-shadow:0 0 74px rgba(240,200,98,.85);transform:scale(1.04)}}'
		. '.mxp-sat{position:absolute;width:22%;translate:-50% -50%;display:flex;flex-direction:column;align-items:center;gap:5px;text-decoration:none!important;z-index:1}'
		. '.mxp-sat i{display:grid;place-items:center;width:100%;aspect-ratio:1;border-radius:50%;font-style:normal;font-size:1.7rem;color:#fff;border:1px solid rgba(255,255,255,.25);box-shadow:0 4px 14px rgba(18,12,46,.35)}'
		. '.mxp-sat span{font-size:.72rem;font-weight:800;color:#2b2160!important;text-align:center;white-space:nowrap}'
		. '.mxp-sat.lock{opacity:.55}.mxp-sat.gold i{background:linear-gradient(135deg,#f3d06b,#c99a2e)}.mxp-sat.tur i{background:linear-gradient(135deg,#0e9aa7,#4c2a9e)}.mxp-sat.nacht i{background:linear-gradient(135deg,#1e3a8a,#0b1033)}.mxp-sat.stern i{background:linear-gradient(135deg,#7c3aed,#2b1065)}.mxp-sat.ros i{background:linear-gradient(135deg,#c2578a,#5b2a6e)}'
		. '.mxp-gr{text-align:center;margin:4px 0 0}.mxp-gr b{font-size:1.3rem;color:#2b2160}.mxp-gr p{margin:2px 0 0;color:#6b5fa8;font-size:.95rem}'
		. '.mxp-pl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:14px 0 0}.mxp-pl a{display:flex;align-items:center;justify-content:center;gap:6px;min-height:52px;padding:10px;border-radius:16px;background:#120c2e!important;color:#fff!important;font-weight:800;font-size:.95rem;text-decoration:none!important;border:1px solid rgba(255,255,255,.14)}'
		. '@media(prefers-reduced-motion:reduce){.mxp-core{animation:none}}@media(max-width:420px){.mxp-sat i{font-size:1.4rem}.mxp-sat span{font-size:.66rem}.mxp-core{font-size:.78rem}}</style>';
	$h .= '<h2 class="mxco-titel">&#129517; Mentor Portal</h2>';
	$h .= mxp_bud_balken();
	$h .= '<div class="mxp-gr"><b>' . esc_html( $gr . ( '' !== $vn ? ', ' . $vn : '' ) ) . '.</b><p>Was beschäftigt dich gerade?</p></div>';
	$h .= '<div class="mxp-or"><a class="mxp-core" href="' . esc_url( $dl ) . '">' . ( $dk ? 'Deep Dive<br>starten' : ( $hw ? 'Frag die<br>AI-Mind' : 'Mehr<br>entdecken' ) ) . '</a>';
	foreach ( $w as $x ) {
		$r = 41; $rad = deg2rad( $x[0] ); $lx = round( 50 + $r * sin( $rad ), 2 ); $ly = round( 50 - $r * cos( $rad ), 2 );
		$in = '<i>' . $x[2] . '</i><span>' . esc_html( $x[3] ) . ( $x[5] ? ' &#128274;' : '' ) . '</span>';
		$st = 'left:' . $lx . '%;top:' . $ly . '%';
		$h .= '' !== $x[1] ? '<a class="mxp-sat ' . $x[4] . '" style="' . $st . '" href="' . esc_url( $x[1] ) . '">' . $in . '</a>' : '<div class="mxp-sat lock ' . $x[4] . '" style="' . $st . '">' . $in . '</div>';
	}
	$h .= '</div><div class="mxp-pl">';
	if ( function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' ) ) { $h .= '<a href="' . esc_url( mxst_url() ) . '">&#129496; Ruhepol</a>'; }
	return $h . '</div>';
}

// Mini-Kacheln des Mentor Portals statt der BaseCamp-Reiter
add_filter( 'mxco_tabs_html', function ( $h, $aktiv, $t ) {
	return mxp_ok() && in_array( $aktiv, mxp_ansichten(), true ) ? mxp_mini( $aktiv ) : $h;
}, 20, 3 );

// Zugang: nur die Admin-Person. Alle anderen sehen nur den Hinweis.
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( ! in_array( $ans, mxp_ansichten(), true ) ) { return $x; }
	$ak = array( 'wissen' => 'wissen', 'transformation' => 'wandel', 'klartraum' => 'klartraum' );
	if ( ! mxp_ok() || ( isset( $ak[ $ans ] ) && ! mxp_hat_zugang( $ak[ $ans ] ) ) ) {
		$kauf = 'publish' === get_post_status( mxp_produkt_woo() ) ? get_permalink( mxp_produkt_woo() ) : '';
		return '<div class="mxk-card"><h3>&#129517; ' . esc_html( function_exists( 'mxu_name' ) ? mxu_name() : 'Mentor Portal' ) . '</h3><p>Das Mentor Portal ist der vertiefende Bereich mit AI-Mind, Wandel, Klartraum, Deep Dive und Ruhepol. Du bekommst Zugang mit dem Mentor Portal oder einzeln zu den Bereichen.</p>' . mxp_fr_html() . ( $kauf ? '<p><a class="mxk-btn" href="' . esc_url( $kauf ) . '">Mehr zum Mentor Portal</a></p>' : '' ) . '</div>';
	}
	if ( 'wissen' === $ans ) { return function_exists( 'mxw_chat_html' ) ? mxw_chat_html( true ) : '<p>Die Wissens-KI ist nicht aktiv.</p>'; }
	if ( 'uebung' === $ans && empty( $_GET['reihe'] ) && empty( $_GET['meld'] ) && is_string( $x ) ) { return mxp_start_html(); }
	return $x;
}, 50, 3 );

// Wandel und Klartraum wohnen im Mentor Portal, nicht im BaseCamp
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['transformation'], $t['klartraum'] ); return $t; }, 1000 );

// Keine Mentor-Portal-Kachel unten: der Zugang ist die goldene Leiste auf der Startseite
add_filter( 'mxco_tabs', function ( $t ) {
	unset( $t['uebung'], $t['portal'] );
	return $t;
}, 1001 );
