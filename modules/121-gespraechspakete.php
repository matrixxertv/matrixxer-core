<?php
/**
 * Matrixxer Core: Gesprächszeit nachbuchen (Präfix mxgp_). Seit 1.536.0, seit 1.537.0 stark vereinfacht: EIN Paket, EIN Reiter.
 *
 * Das Mentor Portal hat einen Preis für alles, dazu eine feste Gesprächszeit pro Monat (Modul Portal, mxp_bud_).
 * Die Gesprächszeit ist ein gemeinsamer Topf: Jede Person nutzt sie, wo sie will (Alma, Luna, Deep Dive, Traumdeutung, Matrixxer AI Mind), bis sie aufgebraucht ist.
 * Wer mehr redet, bucht das Gesprächspaket dazu (ein einziges Digistore-Produkt). Das Zusatz-Guthaben
 *  - wird erst angebraucht, wenn die Gesprächszeit des Monats aufgebraucht ist,
 *  - verfällt nicht am Monatsende,
 *  - wird nach dem Kauf bei Digistore24 von selbst gutgeschrieben (einmal je Bestellung) und bei Erstattung wieder abgezogen.
 * Die Person sieht nur Prozent (bezogen auf ihre Monats-Gesprächszeit), nie Dollar.
 *
 * Gespeichert wird:
 *   Option  mxgp_pakete   das Paket (Name, Preis-Text, Gesprächszeit in US-Dollar, Digistore-Produkt-Nr.)
 *   Option  mxgp_log      die letzten 300 Buchungen (Zeit, Person, Betrag, Kennung, Quelle, storniert)
 *   Nutzer  mxgp_konto    array( 'usd' => Rest, 'k' => array( Kennung => Betrag ) )
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------------
// Pakete
// ---------------------------------------------------------------------------
function mxgp_standard() {
	return array( 'paket' => array( 'name' => 'Gesprächspaket', 'preis' => '19,90 €', 'usd' => 9.0, 'ds' => '575635' ) );
}
function mxgp_pakete() {
	$o = get_option( 'mxgp_pakete', array() ); $o = is_array( $o ) ? $o : array(); $r = array();
	foreach ( mxgp_standard() as $k => $s ) {
		$x = isset( $o[ $k ] ) && is_array( $o[ $k ] ) ? $o[ $k ] : ( isset( $o['gross'] ) && is_array( $o['gross'] ) ? $o['gross'] : array() ); // 'gross' = Eintrag aus 1.536.0
		$r[ $k ] = array(
			'name'  => $s['name'],
			'preis' => '' !== trim( (string) ( $x['preis'] ?? '' ) ) ? (string) $x['preis'] : $s['preis'],
			'usd'   => isset( $x['usd'] ) && (float) $x['usd'] > 0 ? (float) $x['usd'] : $s['usd'],
			'ds'    => '' !== preg_replace( '/\D/', '', (string) ( $x['ds'] ?? '' ) ) ? preg_replace( '/\D/', '', (string) $x['ds'] ) : $s['ds'],
		);
	}
	return $r;
}
function mxgp_paket() { return mxgp_pakete()['paket']; }
// Paket zu einer Digistore-Produkt-Nr. (null = kein Gesprächspaket)
function mxgp_paket_zu( $ds ) {
	$ds = preg_replace( '/\D/', '', (string) $ds ); if ( '' === $ds ) { return null; }
	foreach ( mxgp_pakete() as $k => $p ) { if ( $p['ds'] === $ds ) { return $p + array( 'key' => $k ); } }
	return null;
}
// Kann überhaupt gekauft werden (mindestens ein Paket hat eine Digistore-Produkt-Nr.)?
function mxgp_kaufbar() { foreach ( mxgp_pakete() as $p ) { if ( '' !== $p['ds'] ) { return true; } } return false; }

// ---------------------------------------------------------------------------
// Konto je Person
// ---------------------------------------------------------------------------
function mxgp_konto( $uid ) {
	$k = get_user_meta( (int) $uid, 'mxgp_konto', true ); $k = is_array( $k ) ? $k : array();
	return array( 'usd' => max( 0.0, (float) ( $k['usd'] ?? 0 ) ), 'k' => isset( $k['k'] ) && is_array( $k['k'] ) ? $k['k'] : array() );
}
function mxgp_rest( $uid = 0 ) { $uid = (int) ( $uid ?: get_current_user_id() ); return $uid > 0 ? mxgp_konto( $uid )['usd'] : 0.0; }
function mxgp_log( $uid, $usd, $ref, $quelle, $storno = 0 ) {
	$l = get_option( 'mxgp_log', array() ); $l = is_array( $l ) ? $l : array();
	array_unshift( $l, array( time(), (int) $uid, round( (float) $usd, 4 ), (string) $ref, (string) $quelle, (int) $storno ) );
	update_option( 'mxgp_log', array_slice( $l, 0, 300 ), false );
}
// Gutschrift. Jede Kennung ($ref, zum Beispiel die Digistore-Bestellnummer) zählt nur einmal. Rückgabe: true = gutgeschrieben.
function mxgp_gutschrift( $uid, $usd, $ref, $quelle = 'digistore' ) {
	$uid = (int) $uid; $usd = round( (float) $usd, 4 ); $ref = (string) $ref; if ( $uid < 1 || $usd <= 0 || '' === $ref ) { return false; }
	$k = mxgp_konto( $uid ); if ( isset( $k['k'][ $ref ] ) ) { return false; }
	$k['usd'] = round( $k['usd'] + $usd, 4 ); $k['k'][ $ref ] = $usd; if ( count( $k['k'] ) > 60 ) { $k['k'] = array_slice( $k['k'], -60, null, true ); }
	update_user_meta( $uid, 'mxgp_konto', $k ); mxgp_log( $uid, $usd, $ref, $quelle );
	return true;
}
// Erstattung oder Rückbuchung: die Gutschrift dieser Kennung wieder abziehen (nie unter null). Rückgabe: true = abgezogen.
function mxgp_storno( $uid, $ref ) {
	$uid = (int) $uid; $ref = (string) $ref; if ( $uid < 1 || '' === $ref ) { return false; }
	$k = mxgp_konto( $uid ); if ( ! isset( $k['k'][ $ref ] ) || (float) $k['k'][ $ref ] <= 0 ) { return false; }
	$usd = (float) $k['k'][ $ref ]; $k['usd'] = max( 0.0, round( $k['usd'] - $usd, 4 ) ); $k['k'][ $ref ] = 0; // die Kennung bleibt stehen, damit sie nicht noch einmal gutgeschrieben wird
	update_user_meta( $uid, 'mxgp_konto', $k ); mxgp_log( $uid, -$usd, $ref, 'storno', 1 );
	return true;
}
// Verbrauch über die Monats-Gesprächszeit hinaus vom Zusatz-Guthaben abziehen. Rückgabe: was wirklich abgezogen wurde.
function mxgp_abziehen( $uid, $usd ) {
	$uid = (int) $uid; $usd = (float) $usd; if ( $uid < 1 || $usd <= 0 ) { return 0.0; }
	$k = mxgp_konto( $uid ); if ( $k['usd'] <= 0 ) { return 0.0; }
	$ab = min( $k['usd'], $usd ); $k['usd'] = max( 0.0, round( $k['usd'] - $ab, 6 ) ); update_user_meta( $uid, 'mxgp_konto', $k );
	return $ab;
}
// Zusatz-Guthaben in Prozent der eigenen Monats-Gesprächszeit (für die Anzeige)
function mxgp_prozent( $usd, $uid = 0 ) {
	$basis = function_exists( 'mxp_bud_limit' ) ? (float) mxp_bud_limit( (int) ( $uid ?: get_current_user_id() ) ) : 0.0;
	if ( $basis <= 0 && function_exists( 'mxp_bud_einst' ) ) { $basis = (float) mxp_bud_einst()['usd']; }
	return $basis > 0 ? (int) round( (float) $usd / $basis * 100 ) : 0;
}

// ---------------------------------------------------------------------------
// Kauf bei Digistore24
// Die Kauf-Adresse trägt eine Kennung der Person (custom), keine E-Mail. Digistore24 schickt sie mit der Zahlungsmeldung zurück.
// ---------------------------------------------------------------------------
function mxgp_token( $uid ) { $uid = (int) $uid; return $uid . '-' . substr( hash_hmac( 'sha256', 'mxgp' . $uid, function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'mxgp' ), 0, 12 ); }
function mxgp_uid_aus( $custom ) {
	if ( ! preg_match( '/^(\d+)-([a-f0-9]{12})$/', trim( (string) $custom ), $m ) ) { return 0; }
	return hash_equals( mxgp_token( (int) $m[1] ), $m[1] . '-' . $m[2] ) ? (int) $m[1] : 0;
}
function mxgp_kauf_url( $ds, $uid ) { return 'https://www.digistore24.com/product/' . rawurlencode( (string) $ds ) . '?custom=' . rawurlencode( mxgp_token( $uid ) ); }
// Wem gehört die Buchung mit dieser Kennung? (für Erstattungen, bei denen Digistore24 nur die Bestellnummer schickt)
function mxgp_uid_zu_ref( $ref ) {
	foreach ( (array) get_option( 'mxgp_log', array() ) as $z ) { if ( is_array( $z ) && (string) ( $z[3] ?? '' ) === (string) $ref && (float) ( $z[2] ?? 0 ) > 0 ) { return (int) $z[1]; } }
	return 0;
}
/**
 * Zahlungsmeldung von Digistore24 (aufgerufen aus dem Modul Digistore24 -> WooCommerce, nach der Schlüssel-Prüfung).
 * Rückgabe: null = kein Gesprächspaket, die normale Verarbeitung läuft weiter. Sonst die Antwort als Liste (Meldung für Digistore24).
 */
function mxgp_ipn( $event, $product_id, $email, $ds_order_id, $custom = '' ) {
	$event = preg_replace( '/^on_/', '', strtolower( (string) $event ) ); $ref = 'ds:' . (string) $ds_order_id;
	if ( in_array( $event, array( 'refund', 'chargeback' ), true ) ) {
		if ( '' === (string) $ds_order_id ) { return null; }
		$uid = mxgp_uid_zu_ref( $ref ); if ( $uid < 1 ) { return null; } // keine Buchung von uns: normale Verarbeitung
		$ok = mxgp_storno( $uid, $ref );
		return array( 'success' => true, 'message' => $ok ? 'Gesprächspaket: Guthaben wieder abgezogen (' . $event . ').' : 'Gesprächspaket: war schon storniert.' );
	}
	$p = mxgp_paket_zu( $product_id ); if ( ! $p ) { return null; }
	if ( '' !== $event && 'payment' !== $event ) { return array( 'success' => true, 'skipped' => true, 'message' => 'Gesprächspaket: Ereignis "' . $event . '" braucht keine Aktion.' ); }
	if ( '' === (string) $ds_order_id ) { return array( 'success' => true, 'skipped' => true, 'message' => 'Gesprächspaket: Bestellnummer fehlt, nichts gutgeschrieben.' ); }
	$uid = mxgp_uid_aus( $custom );
	if ( $uid < 1 && '' !== (string) $email && function_exists( 'get_user_by' ) ) { $u = get_user_by( 'email', (string) $email ); $uid = $u ? (int) $u->ID : 0; }
	if ( $uid < 1 ) {
		$l = get_option( 'mxgp_offen', array() ); $l = is_array( $l ) ? $l : array(); array_unshift( $l, wp_date( 'j.n. H:i' ) . ' · Bestellung ' . $ds_order_id . ' · ' . $p['name'] ); update_option( 'mxgp_offen', array_slice( $l, 0, 10 ), false );
		return array( 'success' => true, 'skipped' => true, 'message' => 'Gesprächspaket: kein Konto zur Bestellung gefunden, bitte von Hand gutschreiben.' );
	}
	$neu = mxgp_gutschrift( $uid, $p['usd'], $ref, 'digistore' );
	return array( 'success' => true, 'user_id' => $uid, 'message' => $neu ? 'Gesprächspaket gutgeschrieben.' : 'Gesprächspaket war schon gutgeschrieben.' );
}

/**
 * Seit 1.824.1: Bestellung mit mehreren Produkten (zum Beispiel Mentor Portal plus Gesprächspaket in einem Kauf).
 * Digistore24 meldet das je nach Einstellung in EINER Meldung: product_id (Hauptprodukt), product_id_2, product_id_3 usw.
 * Früher wurde nur das Hauptprodukt angesehen, das Gesprächspaket im zweiten Platz blieb unbeachtet (nichts gutgeschrieben).
 * Rückgabe: array( 'antwort' => null oder fertige Antwort für Digistore24, 'produkt' => Produkt-Nr. für die normale Verarbeitung ).
 */
function mxgp_ipn_alle( $event, $product_id, $weitere, $email, $ds_order_id, $custom = '' ) {
	$event = preg_replace( '/^on_/', '', strtolower( (string) $event ) );
	$erste = array( 'antwort' => mxgp_ipn( $event, $product_id, $email, $ds_order_id, $custom ), 'produkt' => (string) $product_id );
	if ( '' !== $event && 'payment' !== $event ) { return $erste; } // Erstattung usw.: wie bisher, geht über die Bestellnummer
	$alle = array(); foreach ( array_merge( array( (string) $product_id ), (array) $weitere ) as $x ) { $x = preg_replace( '/\D/', '', (string) $x ); if ( '' !== $x ) { $alle[] = $x; } }
	$pakete = array(); $normale = array();
	foreach ( $alle as $x ) { if ( mxgp_paket_zu( $x ) ) { $pakete[] = $x; } else { $normale[] = $x; } }
	if ( ! $pakete ) { return $erste; }
	$gp = mxgp_ipn( $event, $pakete[0], $email, $ds_order_id, $custom ); // jede Bestellung zählt nur einmal, doppelte Meldungen schaden nicht
	if ( $normale ) { return array( 'antwort' => null, 'produkt' => $normale[0] ); } // der Rest (Mentor Portal) läuft normal weiter
	return array( 'antwort' => $gp, 'produkt' => (string) $product_id );
}

// ---------------------------------------------------------------------------
// Anzeige für die Person: Knopf in der Gesprächszeit-Leiste, die Pakete öffnen als Karte auf derselben Seite
// ---------------------------------------------------------------------------
function mxgp_darf_sehen( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( $uid < 1 ) { return false; }
	if ( function_exists( 'user_can' ) && user_can( $uid, 'manage_options' ) ) { return true; }
	return mxgp_kaufbar() && function_exists( 'mxp_hat_paket' ) && mxp_hat_paket( $uid );
}
// $rest_prozent: wie viel Monats-Gesprächszeit noch da ist. Der Knopf erscheint erst, wenn es eng wird (höchstens 30 %), damit die Leiste sonst schmal bleibt. Die Leitung sieht ihn immer.
function mxgp_knopf_html( $rest_prozent = 0, $immer = false ) {
	static $einmal = false; $uid = get_current_user_id(); if ( ! mxgp_darf_sehen( $uid ) ) { return ''; }
	$adm = function_exists( 'user_can' ) && user_can( $uid, 'manage_options' );
	if ( ! $immer && ! $adm && (int) $rest_prozent > 30 ) { return ''; }
	$h = '<button type="button" class="mxgp-kn" onclick="var k=document.getElementById(\'mxgp-karte\');if(k){if(k.parentNode!==document.body){document.body.appendChild(k);}k.hidden=false;}">＋ Gesprächszeit nachbuchen</button>';
	if ( $einmal ) { return $h; } $einmal = true;
	$h .= '<style>.mxp-bud .mxgp-kn,.mxgp-kn{display:block;width:100%;min-height:40px;margin:6px 0 0;padding:6px 12px;border-radius:999px;border:1.5px solid #c9a44a;background:#fff8e6;color:#5a4208;font-weight:800;font-size:13px;line-height:1.2;cursor:pointer}'
		. '#mxgp-karte{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(10,8,30,.66)}#mxgp-karte[hidden]{display:none}'
		. '#mxgp-karte .mxgp-k{font-family:inherit;font-size:14px;font-weight:400;box-sizing:border-box;width:100%;max-width:520px;max-height:90vh;overflow:auto;padding:0 0 16px;border-radius:20px;background:#fffdf6;border:2px solid #c9a44a;color:#2a2110;text-align:left}#mxgp-karte .mxgp-k *{box-sizing:border-box}'
		. '#mxgp-karte .mxgp-kopf{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-radius:18px 18px 0 0;background:#c9a44a;color:#1d1503}#mxgp-karte .mxgp-kopf b{font-size:17px;line-height:1.2}'
		. '#mxgp-karte .mxgp-kopf button{flex:none;width:40px;height:40px;border-radius:50%;border:0;background:rgba(255,255,255,.5);color:#1d1503;font-size:20px;font-weight:800;cursor:pointer}'
		. '#mxgp-karte .mxgp-k p{margin:12px 16px 0;font-size:14px;line-height:1.45}#mxgp-karte .mxgp-k p b{font-size:inherit}#mxgp-karte .mxgp-g{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin:12px 16px 0}'
		. '#mxgp-karte .mxgp-p{display:flex;flex-direction:column;align-items:center;gap:4px;padding:14px 12px;border-radius:16px;background:#fff5d6;border:1.5px solid #c9a44a;text-align:center}'
		. '#mxgp-karte .mxgp-p b{font-size:14px;line-height:1.2}#mxgp-karte .mxgp-p i{font-style:normal;font-size:22px;font-weight:800;line-height:1.1}#mxgp-karte .mxgp-p small{display:block;font-size:12.5px;line-height:1.3}'
		. '#mxgp-karte .mxgp-p a,#mxgp-karte .mxgp-p span.aus{display:flex;align-items:center;justify-content:center;width:100%;min-height:46px;margin-top:8px;padding:6px 8px;border-radius:999px;background:#2a2110;color:#fff!important;font-weight:800;font-size:14px;text-decoration:none!important}'
		. '#mxgp-karte .mxgp-p span.aus{background:#d9d2bd;color:#5a5340!important;font-weight:700;font-size:12px}</style>';
	$h .= '<div id="mxgp-karte" hidden onclick="if(event.target===this){this.hidden=true;}"><div class="mxgp-k" role="dialog" aria-label="Gesprächszeit nachbuchen"><div class="mxgp-kopf"><b>💬 Gesprächszeit nachbuchen</b><button type="button" aria-label="Schließen" onclick="document.getElementById(\'mxgp-karte\').hidden=true;">×</button></div>';
	$rest = mxgp_rest( $uid );
	$h .= '<p>Gesprächszeit ist die Zeit, die du im Mentor Portal mit Alma, Luna, im Deep Dive und in der Traumdeutung sprechen kannst. Das Gesprächspaket kommt zu deiner Monats-Gesprächszeit dazu, gilt für alle Bereiche und verfällt nicht am Monatsende.'
		. ( $rest > 0 ? ' <b>Du hast noch ' . (int) mxgp_prozent( $rest, $uid ) . ' % Zusatz-Gesprächszeit.</b>' : '' ) . '</p><div class="mxgp-g">';
	foreach ( mxgp_pakete() as $p ) {
		$h .= '<div class="mxgp-p"><b>' . esc_html( $p['name'] ) . '</b><i>+ ' . (int) mxgp_prozent( $p['usd'], $uid ) . ' %</i><small>Gesprächszeit dazu · ' . esc_html( $p['preis'] ) . ', einmalig</small>'
			. ( '' !== $p['ds'] ? '<a href="' . esc_url( mxgp_kauf_url( $p['ds'], $uid ) ) . '" target="_blank" rel="noopener">Jetzt buchen</a>' : '<span class="aus">Noch nicht buchbar</span>' ) . '</div>';
	}
	$h .= '</div><p style="font-size:12.5px;opacity:.85">Der Kauf läuft über Digistore24. Danach ist die Gesprächszeit nach wenigen Minuten von selbst hier eingetragen.'
		. ( $adm && ! mxgp_kaufbar() ? ' <b>Nur für dich sichtbar:</b> Trage unter Admin, Zahlen, Reiter „Gesprächszeit“ die Digistore-Produkt-Nummer ein, dann sehen auch Käufer diesen Knopf.' : '' ) . '</p></div></div>';
	return $h;
}

// ---------------------------------------------------------------------------
// Verwaltung (nur Leitung): eigener Reiter „Gesprächszeit“ unter Admin, Zahlen. Drei Felder, ein Knopf.
// ---------------------------------------------------------------------------
add_action( 'admin_post_mxgp_save', function () {
	check_admin_referer( 'mxgp', 'n' ); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Nur für die Administratorin.' ); }
	$ziel = remove_query_arg( 'mxgp_ok', wp_get_referer() ?: home_url( '/community/' ) ); $do = sanitize_key( $_POST['mxgp_do'] ?? 'save' ); $ok = 'save';
	$zahl = function ( $k ) { return round( (float) str_replace( ',', '.', (string) wp_unslash( $_POST[ $k ] ?? '' ) ), 2 ); };
	if ( 'hand' === $do ) {
		$mail = sanitize_email( wp_unslash( $_POST['mail'] ?? '' ) ); $usd = $zahl( 'hand_usd' );
		$u = '' !== $mail ? get_user_by( 'email', $mail ) : null;
		$ok = ( $u && $usd > 0 && $usd <= 200 && mxgp_gutschrift( (int) $u->ID, $usd, 'hand:' . time(), 'hand' ) ) ? 'hand' : 'handfehler';
	} else {
		// Monats-Gesprächszeit (liegt in der Einstellung des Portals, Schalter dort bleiben unverändert)
		$mon = $zahl( 'monat' );
		if ( $mon >= 1 && $mon <= 500 && function_exists( 'mxp_bud_einst' ) ) { $e = mxp_bud_einst(); $e['usd'] = $mon; update_option( 'mxp_bud', $e, false ); update_option( 'mxp_bud_v10', 1, false ); update_option( 'mxp_bud_v15', 1, false ); }
		$st = mxgp_standard()['paket']; $usd = $zahl( 'usd' ); if ( $usd <= 0 || $usd > 200 ) { $usd = $st['usd']; }
		update_option( 'mxgp_pakete', array( 'paket' => array( 'preis' => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['preis'] ?? '' ) ) ), 0, 30 ), 'usd' => $usd, 'ds' => preg_replace( '/\D/', '', (string) ( $_POST['ds'] ?? '' ) ) ) ), false );
	}
	wp_safe_redirect( add_query_arg( 'mxgp_ok', $ok, $ziel ) ); exit;
} );
// Käuferliste: alle bezahlten Bestellungen des Mentor Portals (zugeklappt im Admin)
function mxgp_kaeufer_html() {
	if ( ! function_exists( 'wc_get_orders' ) || ! function_exists( 'mxp_produkt_woo' ) ) { return ''; }
	$z = array();
	try {
		foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 300, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
			if ( ! $o instanceof WC_Order ) { continue; }
			$hat = false; foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === (int) mxp_produkt_woo() ) { $hat = true; break; } }
			if ( ! $hat ) { continue; }
			$d = $o->get_date_created();
			$z[] = '<div class="mxp-z" style="grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr) minmax(0,.5fr)"><span>' . esc_html( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ?: 'Kunde' ) . '<br><small style="opacity:.7">' . esc_html( $o->get_billing_email() ) . '</small></span><span>' . esc_html( $d ? $d->date_i18n( 'j.n.Y' ) : '' ) . '</span><span>' . ( $o->get_meta( '_mxp_fr' ) ? '⭐ 39 €' : '' ) . '</span></div>';
		}
	} catch ( \Throwable $e ) { unset( $e ); return ''; }
	return '<div class="mxk-card" style="border:2px solid #9a7414;border-top-width:8px"><h3 style="margin-top:0">🛒 Käufer (' . count( $z ) . ')</h3>' . ( $z ? implode( '', $z ) : '<p class="mxk-small">Noch keine Käufer.</p>' ) . '</div>';
}
// Wer hat zusätzlich Gesprächszeit nachgebucht (Gesprächspaket oder von Hand): je Person Summe und Rest
function mxgp_zusatz_html() {
	$l = get_option( 'mxgp_log', array() ); $l = is_array( $l ) ? $l : array(); $w = array();
	foreach ( $l as $z ) { $u = (int) $z[1]; if ( ! isset( $w[ $u ] ) ) { $w[ $u ] = array( 0.0, 0 ); } $w[ $u ][0] += (float) $z[2]; if ( (float) $z[2] > 0 ) { $w[ $u ][1]++; } }
	$h = '';
	foreach ( $w as $uid => $x ) {
		$u = get_userdata( $uid );
		$h .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1.4fr) minmax(0,.6fr) minmax(0,.6fr)"><span>' . esc_html( $u ? $u->display_name : 'Konto ' . $uid ) . '<br><small style="opacity:.7">' . esc_html( $u ? $u->user_email : '' ) . '</small></span><span>' . (int) $x[1] . 'x · ' . esc_html( number_format( $x[0], 2, ',', '.' ) ) . ' $</span><span>Rest ' . esc_html( number_format( mxgp_rest( $uid ), 2, ',', '.' ) ) . ' $</span></div>';
	}
	return '<div class="mxk-card" style="border:2px solid #9a7414;border-top-width:8px"><h3 style="margin-top:0">💬 Mit zusätzlicher Gesprächszeit (' . count( $w ) . ')</h3>' . ( $h ?: '<p class="mxk-small">Noch niemand.</p>' ) . '</div>';
}
// Seit 1.825.0: Käufer, Zusatz-Gesprächszeit und Von-Hand-Gutschreiben stehen im Bereich Kunden (Reiter Gesprächszeit)
function mxgp_kunden_html() {
	$ok = sanitize_key( $_GET['mxgp_ok'] ?? '' ); $ziel = remove_query_arg( 'mxgp_ok', ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$in = 'width:110px;padding:7px 9px;border:1px solid #c9c2e8;border-radius:8px;font-size:16px;text-align:right';
	$msg = array( 'hand' => '✅ Gutgeschrieben.', 'handfehler' => '⚠️ Nicht gutgeschrieben: E-Mail eines Kontos und Betrag (0,01 bis 200) eintragen.' ); $h = '';
	if ( isset( $msg[ $ok ] ) ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:' . ( 'handfehler' === $ok ? '#fff3e0;color:#8a5a00' : '#e3f7e9;color:#1c7a3d' ) . ';font-weight:700">' . esc_html( $msg[ $ok ] ) . '</p>'; }
	$of = get_option( 'mxgp_offen', array() );
	if ( is_array( $of ) && $of ) { $h .= '<p class="mxk-small" style="margin:10px 0;padding:10px;border-radius:10px;background:#fff3e0;color:#8a5a00"><b>Kein Konto gefunden, von Hand gutschreiben:</b> ' . esc_html( implode( ' | ', array_slice( $of, 0, 5 ) ) ) . '</p>'; }
	$kopf = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxgp_save">' . wp_nonce_field( 'mxgp', 'n', false, false ) . '<input type="hidden" name="_wp_http_referer" value="' . esc_url( $ziel ) . '">';
	$h .= mxgp_kaeufer_html() . mxgp_zusatz_html();
	$h .= '<div class="mxk-card" style="border:2px solid #9a7414;border-top-width:8px"><h3 style="margin-top:0">✍️ Von Hand gutschreiben (Test oder Kulanz)</h3>' . $kopf
		. '<label style="display:block;margin:6px 0">E-Mail des Kontos <input type="email" name="mail" style="width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #c9c2e8;border-radius:8px;font-size:16px"></label>'
		. '<label style="display:block;margin:6px 0">Gesprächszeit (US-Dollar) <input type="text" inputmode="decimal" name="hand_usd" style="' . $in . '"></label>'
		. '<p style="margin:8px 0 0"><button type="submit" name="mxgp_do" value="hand" class="mxk-btn">Gutschreiben</button></p></form></div>';
	return $h;
}
function mxgp_admin_html() {
	$ok = sanitize_key( $_GET['mxgp_ok'] ?? '' ); $ziel = remove_query_arg( 'mxgp_ok', ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$in = 'width:120px;padding:8px 10px;border:1px solid #c9c2e8;border-radius:8px;font-size:16px'; $p = mxgp_paket(); $mon = function_exists( 'mxp_bud_einst' ) ? (float) mxp_bud_einst()['usd'] : 15.0;
	$kl = function ( $titel, $feld ) { return '<label style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin:8px 0"><b>' . $titel . '</b><span>' . $feld . '</span></label>'; };
	$in = 'width:110px;padding:7px 9px;border:1px solid #c9c2e8;border-radius:8px;font-size:16px;text-align:right';
	$h = '<div class="mxk-card" id="mxgp-adm" style="border:2px solid #c9a44a;border-top-width:8px"><h3 style="margin-top:0">💬 Gesprächszeit</h3>';
	$msg = array( 'save' => '✅ Gespeichert.', 'hand' => '✅ Gutgeschrieben.', 'handfehler' => '⚠️ Nicht gutgeschrieben: E-Mail eines Kontos und Betrag (0,01 bis 200) eintragen.' );
	if ( isset( $msg[ $ok ] ) ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:' . ( 'handfehler' === $ok ? '#fff3e0;color:#8a5a00' : '#e3f7e9;color:#1c7a3d' ) . ';font-weight:700">' . esc_html( $msg[ $ok ] ) . '</p>'; }
	$kopf = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxgp_save">' . wp_nonce_field( 'mxgp', 'n', false, false ) . '<input type="hidden" name="_wp_http_referer" value="' . esc_url( $ziel ) . '">';
	$h .= $kopf
		. $kl( 'Pro Monat (US-Dollar)', '<input type="text" inputmode="decimal" name="monat" value="' . esc_attr( number_format( $mon, 2, ',', '' ) ) . '" style="' . $in . '">' )
		. '<input type="hidden" name="ds" value="' . esc_attr( $p['ds'] ) . '"><input type="hidden" name="preis" value="' . esc_attr( $p['preis'] ) . '">'
		. $kl( 'Gesprächspaket: Guthaben ($)', '<input type="text" inputmode="decimal" name="usd" value="' . esc_attr( number_format( $p['usd'], 2, ',', '' ) ) . '" style="' . $in . '">' )
		. '<p style="margin:12px 0 0"><button type="submit" name="mxgp_do" value="save" class="mxk-btn">Speichern</button></p></form>';
	$h .= '</div>';
	// Wer hat wie viel verbraucht, wer hat nachgebucht
	$liste = function_exists( 'mxp_bud_verbrauch_html' ) ? mxp_bud_verbrauch_html() : '';
	$l = get_option( 'mxgp_log', array() ); $l = is_array( $l ) ? $l : array();
	if ( $l ) {
		$qn = array( 'digistore' => 'Kauf', 'hand' => 'von Hand', 'storno' => 'Erstattung' ); $liste .= '<div class="mxp-tab"><b>Nachgebucht</b>';
		foreach ( array_slice( $l, 0, 15 ) as $z ) {
			$u = get_userdata( (int) $z[1] ); $rest = mxgp_rest( (int) $z[1] );
			$liste .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1.2fr) minmax(0,.6fr) minmax(0,.6fr)"><span>' . esc_html( $u ? $u->display_name : 'Konto ' . (int) $z[1] ) . '<br><small style="opacity:.7">' . esc_html( wp_date( 'j.n.Y H:i', (int) $z[0] ) . ' · ' . ( $qn[ $z[4] ] ?? $z[4] ) ) . '</small></span><span>' . esc_html( ( $z[2] < 0 ? '− ' : '+ ' ) . number_format( abs( (float) $z[2] ), 2, ',', '.' ) . ' $' ) . '</span><span>Rest ' . esc_html( number_format( $rest, 2, ',', '.' ) ) . ' $</span></div>';
		}
		$liste .= '</div>';
	}
	if ( '' !== $liste ) { $h .= '<div class="mxk-card" style="border:2px solid #3f6fb5;border-top-width:8px"><h3 style="margin-top:0">📊 Verbrauch</h3>' . $liste . '</div>'; }
	if ( function_exists( 'mxp_bud_admin_html' ) ) { $h .= '<details class="mxap-ul"' . ( isset( $_GET['mxp_ok'] ) ? ' open' : '' ) . '><summary>Weitere Einstellungen</summary>' . mxp_bud_admin_html() . '</details>'; }
	return $h;
}
