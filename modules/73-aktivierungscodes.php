<?php
/**
 * Persönliche Aktivierungscodes für Essenzen und FLUX Transmissionen.
 * Pro Bestellung und Produkt entsteht einmalig ein Code (z. B. KLM-777-CLS). Gespeichert in der Bestellung.
 * Anzeige im Tab mit [mx_aktivierungscode typ="essenz"] oder [mx_aktivierungscode typ="transmission"].
 * Alte Bestellungen bekommen ihren Code beim ersten Aufruf (oder beim Öffnen der Bestellung im Admin).
 * Seit 1.1011.0: Codes von Hand nachtragen (Admin, Kunden, Reiter Codes) für Käufe ohne passende Bestellung, z. B. alte Pakete,
 * die es im Shop nicht mehr gibt. Gespeichert am Konto (_mxac_nachtrag). Codes aus Bestellungen lassen sich ausblenden (_mxac_aus), z. B. nach einem Tausch.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxac_typen() { return array( 'essenz' => 'energie-essenzen', 'transmission' => 'flux-transmissionen' ); }

// Zufälliger Code im Muster LLL-DDD-LLL, DDD-LLL-LLL oder LLL-LLL-DDD. Buchstaben ohne Vokale, Zahl dreimal dieselbe Ziffer.
function mxac_neuer_code() {
	$b = 'BCDFGHJKLMNPQRSTVWXZ'; $benutzt = get_option( 'mxac_benutzt', array() ); $benutzt = is_array( $benutzt ) ? $benutzt : array();
	for ( $i = 0; $i < 50; $i++ ) {
		$l = function () use ( $b ) { $s = ''; for ( $k = 0; $k < 3; $k++ ) { $s .= $b[ random_int( 0, strlen( $b ) - 1 ) ]; } return $s; };
		$d = str_repeat( (string) random_int( 1, 9 ), 3 ); $m = random_int( 0, 2 );
		$c = 0 === $m ? $l() . '-' . $d . '-' . $l() : ( 1 === $m ? $d . '-' . $l() . '-' . $l() : $l() . '-' . $l() . '-' . $d );
		if ( ! isset( $benutzt[ $c ] ) ) { $benutzt[ $c ] = 1; update_option( 'mxac_benutzt', $benutzt, false ); return $c; }
	}
	return '';
}

// Zu welchem Typ gehört ein Produkt (oder null)
function mxac_typ_von_produkt( $pid ) {
	foreach ( mxac_typen() as $typ => $slug ) { if ( has_term( $slug, 'product_cat', (int) $pid ) ) { return $typ; } }
	return null;
}

// Liste der Codes einer Bestellung. Legt fehlende an. Rückgabe: [ item_id => [ 'code','name','typ','pid' ] ]
function mxac_bestellung( $order, $anlegen = true ) {
	if ( ! $order || ! is_object( $order ) ) { return array(); }
	$codes = $order->get_meta( '_mxac_codes' ); $codes = is_array( $codes ) ? $codes : array(); $neu = false; $out = array();
	foreach ( $order->get_items() as $iid => $item ) {
		$pid = (int) $item->get_product_id(); $typ = mxac_typ_von_produkt( $pid ); if ( ! $typ ) { continue; }
		if ( empty( $codes[ $iid ] ) ) { if ( ! $anlegen ) { continue; } $c = mxac_neuer_code(); if ( '' === $c ) { continue; } $codes[ $iid ] = $c; $neu = true; }
		$out[ $iid ] = array( 'code' => $codes[ $iid ], 'name' => trim( (string) $item->get_name() ), 'typ' => $typ, 'pid' => $pid );
	}
	if ( $neu ) { $order->update_meta_data( '_mxac_codes', $codes ); $order->save(); }
	return $out;
}
add_action( 'woocommerce_order_status_changed', function ( $id, $von, $zu, $order ) {
	if ( in_array( $zu, array( 'completed', 'processing' ), true ) ) { mxac_bestellung( $order ); }
}, 30, 4 );

function mxac_voller_name( $order, $u ) {
	$n = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
	if ( '' === $n && $u ) { $n = trim( $u->first_name . ' ' . $u->last_name ); }
	return '' !== $n ? $n : ( $u ? $u->display_name : '' );
}

// Alle bezahlten Bestellungen eines Kontos (über Konto und E-Mail), neueste zuerst
function mxac_bestellungen( $u ) {
	$alle = array(); if ( ! $u || ! function_exists( 'wc_get_orders' ) ) { return $alle; }
	foreach ( array( $u->ID, $u->user_email ) as $k ) {
		foreach ( wc_get_orders( array( 'customer' => $k, 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) { $alle[ $o->get_id() ] = $o; }
	}
	krsort( $alle ); return $alle;
}
// ---------------------------------------------------------------------------
// Käufe fest mit dem Konto verbinden (seit 1.1034.0), damit sie eine geänderte E-Mail-Adresse überstehen
// ---------------------------------------------------------------------------
// Bezahlte Bestellungen mit genau dieser Rechnungs-E-Mail, neueste zuerst
function mxac_bestellungen_mail( $mail ) {
	$r = array(); $mail = strtolower( trim( (string) $mail ) ); if ( ! is_email( $mail ) || ! function_exists( 'wc_get_orders' ) ) { return $r; }
	foreach ( wc_get_orders( array( 'type' => 'shop_order', 'billing_email' => $mail, 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
		if ( is_object( $o ) && method_exists( $o, 'get_billing_email' ) && strtolower( trim( (string) $o->get_billing_email() ) ) === $mail ) { $r[ $o->get_id() ] = $o; }
	}
	return $r;
}
// Eine Bestellung ohne Konto verbinden. Gehört sie schon einem anderen Konto, bleibt sie dort. Rückgabe: verbunden?
function mxac_verbinden( $o, $uid, $wie ) {
	$uid = (int) $uid; $hat = (int) $o->get_customer_id(); if ( $uid < 1 || $hat === $uid || ( $hat > 0 && get_userdata( $hat ) ) ) { return false; }
	$o->set_customer_id( $uid ); $o->save(); $o->add_order_note( 'Mit dem Konto Nr. ' . $uid . ' verbunden (' . $wie . ').' );
	if ( function_exists( 'mxk_order_paid' ) ) { mxk_order_paid( $o ); } // fehlende Zugänge öffnen
	return true;
}
// Gab es für diese Bestellung schon einen Zugang in genau diesem Konto?
function mxac_war_zugang( $oid, $uid ) {
	if ( ! function_exists( 'mxk_t' ) ) { return false; } global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxk_t( 'zugang' ) . ' WHERE user_id=%d AND quelle=%s LIMIT 1', (int) $uid, 'order:' . (int) $oid ) );
}
// E-Mail geändert (Konto, WooCommerce oder Admin): bisherige Käufe bleiben am Konto.
// War auch die alte Adresse schon selbst eingetragen (nicht die der Anmeldung) und nie bestätigt, zählen nur Käufe, die nachweislich in diesem Konto lagen: sonst könnte man sich über eine fremde Adresse deren Käufe holen.
function mxac_mail_geaendert( $uid, $alt ) {
	$u = get_userdata( (int) $uid ); $vor = is_object( $alt ) ? strtolower( trim( (string) ( $alt->user_email ?? '' ) ) ) : '';
	if ( ! $u || '' === $vor || strtolower( trim( (string) $u->user_email ) ) === $vor ) { return 0; }
	$selbst = (bool) get_user_meta( $u->ID, '_mxac_mail_neu', true ) && $vor !== (string) get_user_meta( $u->ID, '_mxmb_ok', true ); update_user_meta( $u->ID, '_mxac_mail_neu', time() ); $n = 0;
	foreach ( mxac_bestellungen_mail( $vor ) as $id => $o ) { if ( $selbst && ! mxac_war_zugang( $id, $u->ID ) ) { continue; } if ( mxac_verbinden( $o, $u->ID, 'E-Mail-Adresse geändert' ) ) { $n++; } }
	return $n;
}
add_action( 'profile_update', 'mxac_mail_geaendert', 20, 2 );
// Admin, Kunden, Codes: frühere E-Mail eintragen, gefundene Käufe ansehen und verbinden
function mxac_admin_altmail( $u, $n ) {
	$alt = isset( $_GET['altmail'] ) ? sanitize_email( wp_unslash( (string) $_GET['altmail'] ) ) : '';
	$h = '<div class="mxk-card"><h3>Frühere E-Mail-Adresse</h3><p class="mxk-small" style="margin:0 0 8px">Hat sich die E-Mail geändert und fehlen deshalb Codes? Trag hier die alte Adresse ein.</p><form method="get" action="' . esc_url( mxap_url() ) . '">';
	foreach ( $_GET as $k => $v ) { if ( ! in_array( $k, array( 'altmail', 'bereich', 'id' ), true ) && is_scalar( $v ) ) { $h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( (string) $v ) ) ) . '">'; } }
	$h .= '<input type="hidden" name="bereich" value="codes"><input type="hidden" name="id" value="' . (int) $u->ID . '"><input type="email" name="altmail" value="' . esc_attr( $alt ) . '" placeholder="Alte E-Mail-Adresse" autocomplete="off"> <button type="submit" class="mxap-btn">Käufe suchen</button></form>';
	if ( '' !== $alt ) {
		$z = ''; $frei = 0;
		foreach ( mxac_bestellungen_mail( $alt ) as $id => $o ) {
			$hat = (int) $o->get_customer_id(); $b = $hat ? get_userdata( $hat ) : false; $da = $hat === (int) $u->ID; $fremd = $b && ! $da; $d = $o->get_date_created(); $it = array(); foreach ( $o->get_items() as $i ) { $it[] = $i->get_name(); }
			$z .= '<label class="mxap-f" style="display:flex;gap:10px;align-items:flex-start;' . ( $da || $fremd ? 'opacity:.7' : 'cursor:pointer' ) . '">' . ( $da || $fremd ? '' : '<input type="checkbox" name="best[' . (int) $id . ']" value="1" checked style="width:22px;height:22px;position:static;opacity:1;flex:none">' )
				. '<span><b>' . esc_html( implode( ', ', $it ) ) . '</b><br><span class="mxk-small">' . esc_html( mxac_voller_name( $o, null ) . ' · #' . (int) $id . ( $d ? ' · ' . $d->date_i18n( 'j.n.Y' ) : '' ) ) . ( $da ? '<br>✓ schon mit diesem Konto verbunden' : ( $fremd ? '<br>Gehört zu einem anderen Konto: ' . esc_html( mxac_konto_name( $b ) . ', ' . $b->user_email ) : '' ) ) . '</span></span></label>';
			if ( ! $da && ! $fremd ) { $frei++; }
		}
		if ( '' === $z ) { $h .= '<p style="margin:12px 0 0"><b>Keine bezahlte Bestellung mit dieser Adresse gefunden.</b></p>'; }
		elseif ( ! $frei ) { $h .= '<div style="margin-top:12px">' . $z . '</div>'; }
		else { $h .= '<div style="margin-top:12px">' . mxap_form_kopf( 'codes', $u->ID, $n ) . '<input type="hidden" name="modus" value="verbinden"><input type="hidden" name="altmail" value="' . esc_attr( $alt ) . '">' . $z . '<p class="mxk-small" style="margin:8px 0">Passt der Name zu diesem Konto? Dann verbinde die Käufe. Die Codes bleiben dieselben.</p><p style="margin:0"><button type="submit" class="mxap-btn">Mit diesem Konto verbinden</button></p></form></div>'; }
	}
	return $h . '</div>';
}
function mxac_konto_name( $u ) { $n = trim( $u->first_name . ' ' . $u->last_name ); return '' !== $n ? $n : $u->display_name; }
// Von Hand nachgetragene Codes: [ schluessel => [ 'code','name','typ','pid','zeit','notiz' ] ]
function mxac_nachtrag( $uid ) { $m = get_user_meta( (int) $uid, '_mxac_nachtrag', true ); return is_array( $m ) ? $m : array(); }
// Ausgeblendete Positionen einer Bestellung: [ item_id => 1 ]
function mxac_aus( $o ) { $m = $o->get_meta( '_mxac_aus' ); return is_array( $m ) ? $m : array(); }
function mxac_kurz( $n ) { return mb_strtolower( function_exists( 'mxk_kurzname' ) ? mxk_kurzname( $n ) : trim( explode( ':', (string) $n )[0] ) ); }

function mxac_html( $typ ) {
	if ( ! is_user_logged_in() ) { return '<div class="mxac"><p>Bitte melde dich an, dann siehst du hier deinen persönlichen Code.</p></div>'; }
	if ( ! function_exists( 'wc_get_orders' ) ) { return ''; }
	$u = wp_get_current_user(); $zeilen = '';
	foreach ( mxac_nachtrag( $u->ID ) as $z ) {
		if ( $z['typ'] !== $typ ) { continue; }
		$voll = $z['name'] . ' ' . mxac_konto_name( $u ) . ' ' . $z['code'];
		$zeilen .= '<div class="mxac-z"><span class="mxac-t">' . esc_html( $voll ) . '</span><button type="button" class="mxac-k" data-c="' . esc_attr( $voll ) . '">Kopieren</button></div>';
	}
	foreach ( mxac_bestellungen( $u ) as $o ) {
		$nm = mxac_voller_name( $o, $u ); $aus = mxac_aus( $o );
		foreach ( mxac_bestellung( $o ) as $iid => $z ) {
			if ( $z['typ'] !== $typ || isset( $aus[ $iid ] ) ) { continue; }
			$voll = $z['name'] . ' ' . $nm . ' ' . $z['code'];
			$zeilen .= '<div class="mxac-z"><span class="mxac-t">' . esc_html( $voll ) . '</span><button type="button" class="mxac-k" data-c="' . esc_attr( $voll ) . '">Kopieren</button></div>';
		}
	}
	// Light Reset und ChangeNow sind kostenlos im BaseCamp: wer sie ohne Bestellung freigeschaltet hat, bekommt seinen persönlichen Code direkt (einmalig, im Konto gespeichert)
	if ( '' === $zeilen ) {
		$ak = isset( $_GET['a'] ) ? sanitize_key( wp_unslash( $_GET['a'] ) ) : '';
		$frei = array( 'lightreset' => array( 'transmission', 28749, 'FLUX Light Reset' ), 'changenow' => array( 'essenz', 25799, 'ChangeNow: Essenz von Flux' ) );
		if ( isset( $frei[ $ak ] ) && $frei[ $ak ][0] === $typ ) {
			$mk = '_mxac_frei_' . $ak; $c = (string) get_user_meta( $u->ID, $mk, true );
			if ( '' === $c ) { $c = mxac_neuer_code(); if ( '' !== $c ) { update_user_meta( $u->ID, $mk, $c ); } }
			if ( '' !== $c ) {
				$pt = get_the_title( $frei[ $ak ][1] ); $nm = trim( $u->first_name . ' ' . $u->last_name ); if ( '' === $nm ) { $nm = $u->display_name; }
				$voll = ( '' !== $pt ? $pt : $frei[ $ak ][2] ) . ' ' . $nm . ' ' . $c;
				$zeilen = '<div class="mxac-z"><span class="mxac-t">' . esc_html( $voll ) . '</span><button type="button" class="mxac-k" data-c="' . esc_attr( $voll ) . '">Kopieren</button></div>';
			}
		}
	}
	if ( '' === $zeilen ) { return '<div class="mxac"><p>Zu deinem Konto haben wir noch keine Bestellung gefunden. Schreib uns bitte, dann klären wir das.</p></div>'; }
	return '<style>.mxac{margin:14px 0}.mxac-z{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:8px 0;padding:12px 14px;border:1px solid #d9d2f5;border-radius:14px;background:#faf8ff}.mxac-t{font-weight:700;font-size:1.05rem;word-break:break-word;flex:1 1 220px}.mxac-k{border:0;border-radius:999px;padding:8px 16px;background:#5b34d1;color:#fff;font-weight:600;cursor:pointer}</style>'
		. '<div class="mxac"><p>Dein persönlicher Code (Name + Vor- und Nachname + dein Code):</p>' . $zeilen . '</div>'
		. '<script>document.querySelectorAll(".mxac-k").forEach(function(b){b.addEventListener("click",function(){var t=b.getAttribute("data-c");(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){b.textContent="Kopiert"}).catch(function(){var a=document.createElement("textarea");a.value=t;document.body.appendChild(a);a.select();try{document.execCommand("copy");b.textContent="Kopiert"}catch(e){}a.remove()})})});</script>';
}
add_shortcode( 'mx_aktivierungscode', function ( $a ) {
	$a = shortcode_atts( array( 'typ' => 'essenz' ), $a ); $typ = 'transmission' === $a['typ'] ? 'transmission' : 'essenz';
	nocache_headers(); do_action( 'litespeed_control_set_nocache', 'Persönlicher Code' ); if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	return mxac_html( $typ );
} );

// Admin: Codes in der Bestellung sehen und bei Bedarf neu erzeugen
add_action( 'add_meta_boxes', function () {
	if ( ! function_exists( 'wc_get_page_screen_id' ) ) { return; }
	foreach ( array( wc_get_page_screen_id( 'shop-order' ), 'shop_order' ) as $sc ) {
		add_meta_box( 'mxac_box', 'Aktivierungscodes', function ( $p ) {
			$o = $p instanceof WP_Post ? wc_get_order( $p->ID ) : $p; if ( ! $o ) { return; }
			$z = mxac_bestellung( $o ); if ( ! $z ) { echo '<p>In dieser Bestellung ist keine Essenz und keine Transmission.</p>'; return; }
			$nm = mxac_voller_name( $o, get_userdata( (int) $o->get_customer_id() ) );
			foreach ( $z as $iid => $x ) {
				echo '<p><b>' . esc_html( $x['name'] . ' ' . $nm . ' ' . $x['code'] ) . '</b><br><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mxac_neu&o=' . (int) $o->get_id() . '&i=' . (int) $iid ), 'mxac_neu' ) ) . '" onclick="return confirm(\'Neuen Code für diese Position erzeugen? Der alte Code gilt dann nicht mehr.\')">Neuen Code erzeugen</a></p>';
			}
		}, $sc, 'side', 'default' );
	}
} );
add_action( 'admin_post_mxac_neu', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxac_neu' ); $o = wc_get_order( (int) ( $_GET['o'] ?? 0 ) ); $i = (int) ( $_GET['i'] ?? 0 );
	if ( $o ) { $c = $o->get_meta( '_mxac_codes' ); $c = is_array( $c ) ? $c : array(); $n = mxac_neuer_code(); if ( '' !== $n && isset( $o->get_items()[ $i ] ) ) { $c[ $i ] = $n; $o->update_meta_data( '_mxac_codes', $c ); $o->save(); } }
	wp_safe_redirect( wp_get_referer() ?: admin_url() ); exit;
} );

// ---------------------------------------------------------------------------
// Codes nachtragen: Admin (App, Handy, Computer), Bereich Kunden, Reiter Codes
// ---------------------------------------------------------------------------
// Essenzen und Transmissionen zur Auswahl, auch Entwürfe (z. B. „Deine Individuelle Essenz“): [ typ => [ pid => Titel ] ]
function mxac_auswahl() {
	$out = array();
	foreach ( mxac_typen() as $typ => $slug ) {
		$out[ $typ ] = array();
		foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'private', 'draft' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $slug ) ) ) ) as $p ) { $out[ $typ ][ (int) $p->ID ] = trim( html_entity_decode( wp_strip_all_tags( $p->post_title ), ENT_QUOTES, 'UTF-8' ) ); }
	}
	return $out;
}
// Trägt Codes nach und öffnet den passenden Bereich. $pids: Produkte; $namen: freie Namen für Essenzen, die es nicht mehr gibt.
// Was schon einen sichtbaren Code hat, wird übersprungen. Rückgabe: [ neu => Namen, da => Namen ]
function mxac_nachtragen( $uid, $pids, $namen, $notiz = '' ) {
	$u = get_userdata( (int) $uid ); $r = array( 'neu' => array(), 'da' => array() ); if ( ! $u ) { return $r; }
	$da = array(); $m = mxac_nachtrag( $u->ID );
	foreach ( $m as $z ) { $da[ mxac_kurz( $z['name'] ) ] = 1; }
	foreach ( mxac_bestellungen( $u ) as $o ) { $aus = mxac_aus( $o ); foreach ( mxac_bestellung( $o ) as $iid => $z ) { if ( ! isset( $aus[ $iid ] ) ) { $da[ mxac_kurz( $z['name'] ) ] = 1; } } }
	$liste = array();
	foreach ( array_unique( array_map( 'intval', (array) $pids ) ) as $p ) { $typ = $p ? mxac_typ_von_produkt( $p ) : null; if ( $typ ) { $liste[] = array( trim( html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ) ), $typ, $p ); } }
	foreach ( (array) $namen as $n ) { $n = mb_substr( trim( sanitize_text_field( (string) $n ) ), 0, 120 ); if ( '' !== $n ) { $liste[] = array( $n, 'essenz', 0 ); } }
	$map = (array) get_option( 'mxk_produkte', array() );
	foreach ( $liste as $l ) {
		$k = mxac_kurz( $l[0] ); if ( isset( $da[ $k ] ) ) { $r['da'][] = $l[0]; continue; }
		$c = mxac_neuer_code(); if ( '' === $c ) { continue; }
		$da[ $k ] = 1; $m[ 'n' . strtolower( str_replace( '-', '', $c ) ) ] = array( 'code' => $c, 'name' => $l[0], 'typ' => $l[1], 'pid' => $l[2], 'zeit' => time(), 'notiz' => mb_substr( sanitize_text_field( (string) $notiz ), 0, 200 ) );
		$r['neu'][] = $l[0];
		// Zugang zur Seite mit den Codes (freie Namen: der gemeinsame Essenzen-Bereich, wie bei SelfMastery)
		if ( function_exists( 'mxk_grant' ) && function_exists( 'mxk_kurse_fuer_produkt' ) ) { foreach ( mxk_kurse_fuer_produkt( $l[2] ?: 20793, $map ) as $b ) { mxk_grant( $u->ID, (int) $b, 'nachtrag' ); } }
	}
	if ( $r['neu'] ) { update_user_meta( $u->ID, '_mxac_nachtrag', wp_slash( $m ) ); }
	return $r;
}
// Speichern aus dem Admin-Bereich (Recht und Nonce sind in 52-admin-app.php geprüft). Rückgabe: Meldung
function mxac_admin_speichern( $uid, $P ) {
	$modus = (string) ( $P['modus'] ?? '' );
	if ( 'weg' === $modus ) {
		$m = mxac_nachtrag( $uid ); $k = sanitize_key( $P['k'] ?? '' ); if ( ! isset( $m[ $k ] ) ) { return 'Der Code wurde nicht gefunden.'; }
		$n = $m[ $k ]['name']; unset( $m[ $k ] ); update_user_meta( $uid, '_mxac_nachtrag', wp_slash( $m ) ); return 'Entfernt: ' . $n . '.';
	}
	if ( 'verbinden' === $modus ) {
		$w = array_map( 'intval', array_keys( (array) ( $P['best'] ?? array() ) ) ); $k = 0;
		foreach ( mxac_bestellungen_mail( sanitize_email( (string) ( $P['altmail'] ?? '' ) ) ) as $id => $o ) { if ( in_array( (int) $id, $w, true ) && mxac_verbinden( $o, $uid, 'im Admin-Bereich über die frühere E-Mail-Adresse' ) ) { $k++; } }
		return $k ? ( 1 === $k ? '1 Kauf ist' : $k . ' Käufe sind' ) . ' jetzt mit diesem Konto verbunden. Die Codes stehen unten und im Konto.' : 'Es wurde nichts verbunden. Bitte mindestens einen Kauf anhaken.';
	}
	if ( 'aus' === $modus || 'an' === $modus ) {
		$u = get_userdata( $uid ); $alle = mxac_bestellungen( $u ); $o = $alle[ (int) ( $P['o'] ?? 0 ) ] ?? null; $i = (int) ( $P['i'] ?? 0 );
		$z = $o ? ( mxac_bestellung( $o )[ $i ] ?? null ) : null; if ( ! $z ) { return 'Der Code wurde nicht gefunden.'; }
		$a = mxac_aus( $o ); if ( 'aus' === $modus ) { $a[ $i ] = 1; } else { unset( $a[ $i ] ); }
		$o->update_meta_data( '_mxac_aus', $a ); $o->save(); $o->add_order_note( 'Aktivierungscode für „' . $z['name'] . '“ ' . ( 'aus' === $modus ? 'im Konto ausgeblendet.' : 'im Konto wieder sichtbar.' ) );
		return $z['name'] . ( 'aus' === $modus ? ' ist im Konto ausgeblendet.' : ' ist im Konto wieder sichtbar.' );
	}
	$r = mxac_nachtragen( $uid, array_keys( (array) ( $P['p'] ?? array() ) ), preg_split( '/\r\n|\r|\n/', (string) ( $P['namen'] ?? '' ) ), $P['notiz'] ?? '' );
	if ( ! $r['neu'] && ! $r['da'] ) { return 'Bitte mindestens eine Essenz auswählen oder einen Namen eintragen.'; }
	return ( $r['neu'] ? 'Code nachgetragen: ' . implode( ', ', $r['neu'] ) . '. Es wurde keine E-Mail gesendet.' : 'Es wurde nichts nachgetragen.' ) . ( $r['da'] ? ' Hatte schon einen Code: ' . implode( ', ', $r['da'] ) . '.' : '' );
}
function mxac_admin_suche() {
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$h = '<div class="mxk-card"><h3>Aktivierungscodes</h3><p class="mxk-small" style="margin:0 0 8px">Kundin suchen, Codes ansehen und fehlende nachtragen.</p><form method="get" action="' . esc_url( mxap_url() ) . '">';
	foreach ( $_GET as $k => $v ) { if ( 'q' !== $k && is_scalar( $v ) ) { $h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( (string) $v ) ) ) . '">'; } }
	$h .= '<input type="text" name="q" value="' . esc_attr( $q ) . '" placeholder="E-Mail oder Name" autocomplete="off"> <button type="submit" class="mxap-btn">Suchen</button></form></div>';
	if ( '' === $q ) { return $h; }
	$us = array();
	foreach ( get_users( array( 'search' => '*' . $q . '*', 'search_columns' => array( 'user_login', 'user_email', 'user_nicename', 'display_name' ), 'number' => 12 ) ) as $u ) { $us[ $u->ID ] = $u; }
	// Auch über Namen und E-Mail in den Bestellungen finden (Anzeigename ist oft ein anderer)
	if ( function_exists( 'wc_order_search' ) && mb_strlen( $q ) > 2 ) { foreach ( array_slice( array_reverse( (array) wc_order_search( $q ) ), 0, 30 ) as $oid ) { $o = wc_get_order( $oid ); $u = $o && method_exists( $o, 'get_customer_id' ) ? get_userdata( (int) $o->get_customer_id() ) : null; if ( $u ) { $us[ $u->ID ] = $u; } } }
	if ( ! $us ) { return $h . '<p><b>Kein Konto gefunden.</b> Versuch es mit einem Teil des Namens oder der E-Mail.</p>'; }
	foreach ( array_slice( $us, 0, 15, true ) as $u ) { $h .= '<a class="mxap-k" style="margin:0 0 10px" href="' . esc_url( mxap_url( array( 'bereich' => 'codes', 'id' => $u->ID, 'q' => $q ) ) ) . '"><b>' . esc_html( mxac_konto_name( $u ) ) . '</b><small>' . esc_html( $u->user_email ) . '</small></a>'; }
	return $h;
}
function mxac_admin_kunde( $uid, $n ) {
	$u = get_userdata( (int) $uid ); if ( ! $u ) { return '<p>Nicht gefunden.</p>'; }
	$kn = function ( $modus, $felder, $txt, $frage ) use ( $u, $n ) { $h = mxap_form_kopf( 'codes', $u->ID, $n ) . '<input type="hidden" name="modus" value="' . esc_attr( $modus ) . '">'; foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; } return $h . '<button type="submit" class="mxap-btn zw"' . ( $frage ? ' onclick="return confirm(\'' . esc_attr( $frage ) . '\')"' : '' ) . '>' . esc_html( $txt ) . '</button></form>'; };
	$li = ''; $ohne = array(); $z1 = 0;
	foreach ( array_reverse( mxac_nachtrag( $u->ID ), true ) as $k => $z ) {
		$z1++; $li .= '<div class="mxap-f"><b>' . esc_html( $z['name'] ) . '</b><br>' . esc_html( $z['code'] ) . ' <span class="mxk-small">· nachgetragen am ' . esc_html( wp_date( 'j.n.Y', (int) $z['zeit'] ) ) . ( '' !== (string) $z['notiz'] ? ' · ' . esc_html( $z['notiz'] ) : '' ) . '</span>' . $kn( 'weg', array( 'k' => $k ), 'Entfernen', 'Diesen Code aus dem Konto entfernen?' ) . '</div>';
	}
	foreach ( mxac_bestellungen( $u ) as $o ) {
		$aus = mxac_aus( $o ); $cs = mxac_bestellung( $o );
		foreach ( $cs as $iid => $z ) {
			$weg = isset( $aus[ $iid ] ); if ( ! $weg ) { $z1++; }
			$li .= '<div class="mxap-f"' . ( $weg ? ' style="opacity:.6"' : '' ) . '><b>' . esc_html( $z['name'] ) . '</b><br>' . esc_html( $z['code'] ) . ' <span class="mxk-small">· Bestellung #' . (int) $o->get_id() . ( $weg ? ' · ausgeblendet' : '' ) . '</span>' . $kn( $weg ? 'an' : 'aus', array( 'o' => $o->get_id(), 'i' => $iid ), $weg ? 'Wieder anzeigen' : 'Ausblenden', $weg ? '' : 'Diesen Code im Konto ausblenden, zum Beispiel nach einem Tausch?' ) . '</div>';
		}
		foreach ( $o->get_items() as $iid => $it ) { if ( ! isset( $cs[ $iid ] ) && ( ! (int) $it->get_product_id() || ! get_post( (int) $it->get_product_id() ) ) ) { $ohne[] = $it->get_name() . ' (#' . $o->get_id() . ')'; } }
	}
	$h = '<div class="mxk-card"><h3>' . esc_html( mxac_konto_name( $u ) ) . '</h3><p class="mxk-small" style="margin:0">' . esc_html( $u->user_email ) . '</p></div>';
	$h .= mxac_admin_altmail( $u, $n );
	if ( $ohne ) { $h .= '<div class="mxk-card"><h3>Gekauft, aber nicht mehr im Shop</h3><p class="mxk-small" style="margin:0">Dafür gibt es keinen automatischen Code:<br>' . implode( '<br>', array_map( 'esc_html', $ohne ) ) . '</p></div>'; }
	$h .= '<div class="mxk-card"><h3>Code nachtragen</h3>' . mxap_form_kopf( 'codes', $u->ID, $n ) . '<input type="hidden" name="modus" value="neu">';
	foreach ( mxac_auswahl() as $typ => $ps ) {
		if ( ! $ps ) { continue; }
		$h .= '<details style="margin:0 0 10px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:40px">' . ( 'essenz' === $typ ? 'Essenzen' : 'Transmissionen' ) . ' auswählen (' . count( $ps ) . ')</summary>';
		foreach ( $ps as $pid => $t ) { $h .= '<label class="mxap-f" style="display:flex;gap:10px;align-items:center;cursor:pointer"><input type="checkbox" name="p[' . (int) $pid . ']" value="1" style="width:22px;height:22px;position:static;opacity:1;flex:none"><span>' . esc_html( $t ) . '</span></label>'; }
		$h .= '</details>';
	}
	$h .= '<p><label>Essenz nicht in der Liste? Name eintragen, einer pro Zeile<br><textarea name="namen" rows="2" style="width:100%;box-sizing:border-box"></textarea></label></p><p><input type="text" name="notiz" placeholder="Notiz, nur für dich (freiwillig)" autocomplete="off" style="width:100%;box-sizing:border-box"></p><p style="margin:0"><button type="submit" class="mxap-btn">Codes nachtragen</button></p></form></div>';
	return $h . '<div class="mxk-card"><h3>Codes im Konto (' . $z1 . ')</h3>' . ( $li ?: '<p class="mxk-small" style="margin:0">Noch keine Codes.</p>' ) . '</div>';
}
