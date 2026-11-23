<?php
/**
 * Matrixxer Core: Gesprächspakete zum Nachbuchen (Präfix mxgp_). Seit 1.536.0.
 *
 * Das Mentor Portal hat einen Preis für alles, dazu eine feste Gesprächszeit pro Monat (Modul Portal, mxp_bud_).
 * Wer mehr redet, bucht ein Gesprächspaket dazu. Das Zusatz-Guthaben
 *  - wird erst angebraucht, wenn die Gesprächszeit des Monats aufgebraucht ist,
 *  - verfällt nicht am Monatsende,
 *  - wird nach dem Kauf bei Digistore24 von selbst gutgeschrieben (einmal je Bestellung) und bei Erstattung wieder abgezogen.
 * Die Person sieht nur Prozent (bezogen auf ihre Monats-Gesprächszeit), nie Dollar.
 *
 * Gespeichert wird:
 *   Option  mxgp_pakete   die zwei Pakete (Name, Preis-Text, Gesprächszeit in US-Dollar, Digistore-Produkt-Nr.)
 *   Option  mxgp_log      die letzten 300 Buchungen (Zeit, Person, Betrag, Kennung, Quelle, storniert)
 *   Nutzer  mxgp_konto    array( 'usd' => Rest, 'k' => array( Kennung => Betrag ) )
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------------
// Pakete
// ---------------------------------------------------------------------------
function mxgp_standard() {
	return array(
		'klein' => array( 'name' => 'Gesprächspaket klein', 'preis' => '9,90 €', 'usd' => 4.0, 'ds' => '' ),
		'gross' => array( 'name' => 'Gesprächspaket groß', 'preis' => '19,90 €', 'usd' => 9.0, 'ds' => '' ),
	);
}
function mxgp_pakete() {
	$o = get_option( 'mxgp_pakete', array() ); $o = is_array( $o ) ? $o : array(); $r = array();
	foreach ( mxgp_standard() as $k => $s ) {
		$x = isset( $o[ $k ] ) && is_array( $o[ $k ] ) ? $o[ $k ] : array();
		$r[ $k ] = array(
			'name'  => '' !== trim( (string) ( $x['name'] ?? '' ) ) ? (string) $x['name'] : $s['name'],
			'preis' => '' !== trim( (string) ( $x['preis'] ?? '' ) ) ? (string) $x['preis'] : $s['preis'],
			'usd'   => isset( $x['usd'] ) && (float) $x['usd'] > 0 ? (float) $x['usd'] : $s['usd'],
			'ds'    => preg_replace( '/\D/', '', (string) ( $x['ds'] ?? '' ) ),
		);
	}
	return $r;
}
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

// ---------------------------------------------------------------------------
// Anzeige für die Person: Knopf in der Gesprächszeit-Leiste, die Pakete öffnen als Karte auf derselben Seite
// ---------------------------------------------------------------------------
function mxgp_darf_sehen( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( $uid < 1 ) { return false; }
	if ( function_exists( 'user_can' ) && user_can( $uid, 'manage_options' ) ) { return true; }
	return mxgp_kaufbar() && function_exists( 'mxp_hat_paket' ) && mxp_hat_paket( $uid );
}
// $rest_prozent: wie viel Monats-Gesprächszeit noch da ist. Der Knopf erscheint erst, wenn es eng wird (höchstens 30 %), damit die Leiste sonst schmal bleibt. Die Leitung sieht ihn immer.
function mxgp_knopf_html( $rest_prozent = 0 ) {
	static $einmal = false; $uid = get_current_user_id(); if ( ! mxgp_darf_sehen( $uid ) ) { return ''; }
	$adm = function_exists( 'user_can' ) && user_can( $uid, 'manage_options' );
	if ( ! $adm && (int) $rest_prozent > 30 ) { return ''; }
	$h = '<button type="button" class="mxgp-kn" onclick="var k=document.getElementById(\'mxgp-karte\');if(k){if(k.parentNode!==document.body){document.body.appendChild(k);}k.hidden=false;}">＋ Gesprächszeit nachbuchen</button>';
	if ( $einmal ) { return $h; } $einmal = true;
	$h .= '<style>.mxp-bud .mxgp-kn,.mxgp-kn{display:block;width:100%;min-height:40px;margin:6px 0 0;padding:6px 12px;border-radius:999px;border:1.5px solid #c9a44a;background:#fff8e6;color:#5a4208;font-weight:800;font-size:13px;line-height:1.2;cursor:pointer}'
		. '#mxgp-karte{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(10,8,30,.66)}#mxgp-karte[hidden]{display:none}'
		. '#mxgp-karte .mxgp-k{font-family:inherit;font-size:14px;font-weight:400;box-sizing:border-box;width:100%;max-width:520px;max-height:90vh;overflow:auto;padding:0 0 16px;border-radius:20px;background:#fffdf6;border:2px solid #c9a44a;color:#2a2110;text-align:left}#mxgp-karte .mxgp-k *{box-sizing:border-box}'
		. '#mxgp-karte .mxgp-kopf{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-radius:18px 18px 0 0;background:#c9a44a;color:#1d1503}#mxgp-karte .mxgp-kopf b{font-size:17px;line-height:1.2}'
		. '#mxgp-karte .mxgp-kopf button{flex:none;width:40px;height:40px;border-radius:50%;border:0;background:rgba(255,255,255,.5);color:#1d1503;font-size:20px;font-weight:800;cursor:pointer}'
		. '#mxgp-karte .mxgp-k p{margin:12px 16px 0;font-size:14px;line-height:1.45}#mxgp-karte .mxgp-k p b{font-size:inherit}#mxgp-karte .mxgp-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:12px 16px 0}'
		. '#mxgp-karte .mxgp-p{display:flex;flex-direction:column;align-items:center;gap:4px;min-height:150px;padding:12px 8px;border-radius:16px;background:#fff5d6;border:1.5px solid #c9a44a;text-align:center}'
		. '#mxgp-karte .mxgp-p b{font-size:14px;line-height:1.2}#mxgp-karte .mxgp-p i{font-style:normal;font-size:22px;font-weight:800;line-height:1.1}#mxgp-karte .mxgp-p small{display:block;font-size:12.5px;line-height:1.3}'
		. '#mxgp-karte .mxgp-p a,#mxgp-karte .mxgp-p span.aus{display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;margin-top:auto;padding:6px 8px;border-radius:999px;background:#2a2110;color:#fff!important;font-weight:800;font-size:14px;text-decoration:none!important}'
		. '#mxgp-karte .mxgp-p span.aus{background:#d9d2bd;color:#5a5340!important;font-weight:700;font-size:12px}</style>';
	$h .= '<div id="mxgp-karte" hidden onclick="if(event.target===this){this.hidden=true;}"><div class="mxgp-k" role="dialog" aria-label="Gesprächszeit nachbuchen"><div class="mxgp-kopf"><b>💬 Gesprächszeit nachbuchen</b><button type="button" aria-label="Schließen" onclick="document.getElementById(\'mxgp-karte\').hidden=true;">×</button></div>';
	$rest = mxgp_rest( $uid );
	$h .= '<p>Gesprächszeit ist die Zeit, die du im Mentor Portal mit Alma, Luna, im Deep Dive und in der Traumdeutung sprechen kannst. Ein Gesprächspaket kommt zu deiner Monats-Gesprächszeit dazu, gilt für alle Bereiche und verfällt nicht am Monatsende.'
		. ( $rest > 0 ? ' <b>Du hast noch ' . (int) mxgp_prozent( $rest, $uid ) . ' % Zusatz-Gesprächszeit.</b>' : '' ) . '</p><div class="mxgp-g">';
	foreach ( mxgp_pakete() as $p ) {
		$h .= '<div class="mxgp-p"><b>' . esc_html( $p['name'] ) . '</b><i>+ ' . (int) mxgp_prozent( $p['usd'], $uid ) . ' %</i><small>Gesprächszeit dazu<br>' . esc_html( $p['preis'] ) . ', einmalig</small>'
			. ( '' !== $p['ds'] ? '<a href="' . esc_url( mxgp_kauf_url( $p['ds'], $uid ) ) . '" target="_blank" rel="noopener">Jetzt buchen</a>' : '<span class="aus">Noch nicht buchbar</span>' ) . '</div>';
	}
	$h .= '</div><p style="font-size:12.5px;opacity:.85">Der Kauf läuft über Digistore24. Danach ist die Gesprächszeit nach wenigen Minuten von selbst hier eingetragen.'
		. ( $adm && ! mxgp_kaufbar() ? ' <b>Nur für dich sichtbar:</b> Trage unter Zahlen, KI-Kosten, „Gesprächspakete zum Nachbuchen“ die Digistore-Produkt-Nummern ein, dann sehen auch Käufer diesen Knopf.' : '' ) . '</p></div></div>';
	return $h;
}

// ---------------------------------------------------------------------------
// Verwaltung (nur Leitung): Pakete einstellen, von Hand gutschreiben, Buchungen ansehen
// ---------------------------------------------------------------------------
add_action( 'admin_post_mxgp_save', function () {
	check_admin_referer( 'mxgp', 'n' ); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Nur für die Administratorin.' ); }
	$ziel = remove_query_arg( 'mxgp_ok', wp_get_referer() ?: home_url( '/community/' ) ); $do = sanitize_key( $_POST['mxgp_do'] ?? 'save' ); $ok = 'save';
	if ( 'hand' === $do ) {
		$mail = sanitize_email( wp_unslash( $_POST['mail'] ?? '' ) ); $usd = round( (float) str_replace( ',', '.', (string) ( $_POST['usd'] ?? '' ) ), 2 );
		$u = '' !== $mail ? get_user_by( 'email', $mail ) : null;
		$ok = ( $u && $usd > 0 && $usd <= 200 && mxgp_gutschrift( (int) $u->ID, $usd, 'hand:' . time(), 'hand' ) ) ? 'hand' : 'handfehler';
	} else {
		$neu = array(); $post = isset( $_POST['p'] ) && is_array( $_POST['p'] ) ? wp_unslash( $_POST['p'] ) : array();
		foreach ( mxgp_standard() as $k => $s ) {
			$x = isset( $post[ $k ] ) && is_array( $post[ $k ] ) ? $post[ $k ] : array();
			$usd = round( (float) str_replace( ',', '.', (string) ( $x['usd'] ?? '' ) ), 2 ); if ( $usd <= 0 || $usd > 200 ) { $usd = $s['usd']; }
			$neu[ $k ] = array( 'name' => mb_substr( sanitize_text_field( (string) ( $x['name'] ?? '' ) ), 0, 60 ), 'preis' => mb_substr( sanitize_text_field( (string) ( $x['preis'] ?? '' ) ), 0, 30 ), 'usd' => $usd, 'ds' => preg_replace( '/\D/', '', (string) ( $x['ds'] ?? '' ) ) );
		}
		update_option( 'mxgp_pakete', $neu, false );
	}
	wp_safe_redirect( add_query_arg( 'mxgp_ok', $ok, $ziel ) ); exit;
} );
function mxgp_admin_html() {
	$ok = sanitize_key( $_GET['mxgp_ok'] ?? '' ); $ziel = remove_query_arg( 'mxgp_ok', ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$in = 'padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px'; $basis = function_exists( 'mxp_bud_einst' ) ? (float) mxp_bud_einst()['usd'] : 0;
	$h = '<div class="mxk-card" id="mxgp-adm"><h3>💬 Gesprächspakete zum Nachbuchen</h3><p class="mxk-small">Wer die Gesprächszeit des Monats aufgebraucht hat, kann ein Paket dazubuchen. Das Guthaben wird erst danach angebraucht und verfällt nicht am Monatsende. Lege bei Digistore24 je Paket ein eigenes Produkt mit Einmalzahlung an und trage hier seine Produkt-Nummer ein. Ohne Nummer ist das Paket nicht buchbar.</p>';
	$msg = array( 'save' => '✅ Gespeichert.', 'hand' => '✅ Gutgeschrieben.', 'handfehler' => '⚠️ Nicht gutgeschrieben: Bitte die E-Mail-Adresse eines Kontos und einen Betrag zwischen 0,01 und 200 eintragen.' );
	if ( isset( $msg[ $ok ] ) ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:' . ( 'handfehler' === $ok ? '#fff3e0;color:#8a5a00' : '#e3f7e9;color:#1c7a3d' ) . ';font-weight:700">' . esc_html( $msg[ $ok ] ) . '</p>'; }
	$kopf = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxgp_save">' . wp_nonce_field( 'mxgp', 'n', false, false ) . '<input type="hidden" name="_wp_http_referer" value="' . esc_url( $ziel ) . '">';
	$h .= $kopf;
	foreach ( mxgp_pakete() as $k => $p ) {
		$h .= '<div style="display:grid;grid-template-columns:minmax(0,1fr);gap:6px;margin:10px 0;padding:10px;border-radius:12px;background:#fff8e6"><b>' . esc_html( mxgp_standard()[ $k ]['name'] ) . '</b>'
			. '<label>Name <input type="text" name="p[' . esc_attr( $k ) . '][name]" value="' . esc_attr( $p['name'] ) . '" style="width:220px;' . $in . '"></label>'
			. '<label>Preis (Text für die Karte) <input type="text" name="p[' . esc_attr( $k ) . '][preis]" value="' . esc_attr( $p['preis'] ) . '" style="width:110px;' . $in . '"></label>'
			. '<label>Gesprächszeit (US-Dollar) <input type="text" inputmode="decimal" name="p[' . esc_attr( $k ) . '][usd]" value="' . esc_attr( number_format( $p['usd'], 2, ',', '' ) ) . '" style="width:92px;' . $in . '">' . ( $basis > 0 ? ' <small>= ' . (int) round( $p['usd'] / $basis * 100 ) . ' % einer Monats-Gesprächszeit</small>' : '' ) . '</label>'
			. '<label>Digistore-Produkt-Nr. <input type="text" inputmode="numeric" name="p[' . esc_attr( $k ) . '][ds]" value="' . esc_attr( $p['ds'] ) . '" style="width:110px;' . $in . '"></label></div>';
	}
	$h .= '<p style="margin:10px 0 0"><button type="submit" name="mxgp_do" value="save" class="mxk-btn">Speichern</button></p></form>';
	$of = get_option( 'mxgp_offen', array() );
	if ( is_array( $of ) && $of ) { $h .= '<p class="mxk-small" style="margin:10px 0;padding:10px;border-radius:10px;background:#fff3e0;color:#8a5a00"><b>Achtung:</b> Zu diesen Käufen wurde kein Konto gefunden, bitte von Hand gutschreiben: ' . esc_html( implode( ' | ', array_slice( $of, 0, 5 ) ) ) . '</p>'; }
	$h .= $kopf . '<div style="margin:12px 0 0;padding:10px;border-radius:12px;background:#f3f0ff"><b>Von Hand gutschreiben</b><p class="mxk-small" style="margin:4px 0 8px">Für Tests oder als Kulanz. Die Person muss ein Konto haben.</p>'
		. '<label style="display:block;margin:6px 0">E-Mail des Kontos <input type="email" name="mail" style="width:240px;' . $in . '"></label>'
		. '<label style="display:block;margin:6px 0">Gesprächszeit (US-Dollar) <input type="text" inputmode="decimal" name="usd" style="width:92px;' . $in . '"></label>'
		. '<p style="margin:8px 0 0"><button type="submit" name="mxgp_do" value="hand" class="mxk-btn">Gutschreiben</button></p></div></form>';
	$l = get_option( 'mxgp_log', array() ); $l = is_array( $l ) ? $l : array();
	if ( $l ) {
		$qn = array( 'digistore' => 'Kauf', 'hand' => 'von Hand', 'storno' => 'Erstattung' ); $h .= '<div class="mxp-tab"><b>Letzte Buchungen</b>';
		foreach ( array_slice( $l, 0, 15 ) as $z ) {
			$u = get_userdata( (int) $z[1] ); $rest = mxgp_rest( (int) $z[1] );
			$h .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1.2fr) minmax(0,.6fr) minmax(0,.6fr)"><span>' . esc_html( $u ? $u->display_name : 'Konto ' . (int) $z[1] ) . '<br><small style="opacity:.7">' . esc_html( wp_date( 'j.n.Y H:i', (int) $z[0] ) . ' · ' . ( $qn[ $z[4] ] ?? $z[4] ) ) . '</small></span><span>' . esc_html( ( $z[2] < 0 ? '− ' : '+ ' ) . number_format( abs( (float) $z[2] ), 2, ',', '.' ) . ' $' ) . '</span><span>Rest ' . esc_html( number_format( $rest, 2, ',', '.' ) ) . ' $</span></div>';
		}
		$h .= '</div>';
	}
	return $h . '</div>';
}
