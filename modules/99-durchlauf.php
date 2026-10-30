<?php
/**
 * Matrixxer Core: Durchlauf durch "Heute für dich" (Präfix mxdl_).
 * Führt Schritt für Schritt durch die offenen Punkte des Tages. Erledigtes wird in "Heute für dich" abgehakt,
 * Übersprungenes kann in einem zweiten Durchlauf noch einmal angeboten werden (nur was noch offen ist).
 * Braucht modules/86-heute.php (mxht_items).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxdl_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'durchlauf' ) + $a ); }
function mxdl_skip_liste( $uid ) { $m = get_user_meta( $uid, 'mxdl_skip', true ); return is_array( $m ) ? (array) ( $m[ current_time( 'Y-m-d' ) ] ?? array() ) : array(); }

// ---- Tageszeit nach Ortszeit der Person (die Zeitzone meldet das Handy beim Öffnen des Durchlaufs) ----
function mxdl_tz( $uid ) { $z = (string) get_user_meta( $uid, 'mxdl_tz', true ); if ( '' !== $z && in_array( $z, timezone_identifiers_list(), true ) ) { return new DateTimeZone( $z ); } return wp_timezone(); }
function mxdl_slots() { return array( 'm' => 'Morgens', 'mi' => 'Mittags', 'a' => 'Abends' ); }
function mxdl_slot( $uid ) { $h = (int) ( new DateTime( 'now', mxdl_tz( $uid ) ) )->format( 'G' ); return $h >= 5 && $h < 11 ? 'm' : ( $h >= 11 && $h < 17 ? 'mi' : 'a' ); }
function mxdl_slot_nr( $k ) { return array( 'm' => 1, 'mi' => 2, 'a' => 3 )[ $k ] ?? 0; }
add_action( 'wp_ajax_mxdl_tz', function () {
	check_ajax_referer( 'mxht', 'n' ); $uid = get_current_user_id(); $z = sanitize_text_field( wp_unslash( $_POST['tz'] ?? '' ) );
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
		$o[] = array( 'g' => $g, 't' => $tt, 'ok' => $ok, 'u' => mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ), 'k' => '', 'zt' => $k, 'key' => substr( md5( $g . '|' . $tt ), 0, 10 ), 'man' => false );
	}
	return $o;
}, 20, 2 );

add_action( 'wp_ajax_mxdl_skip', function () {
	check_ajax_referer( 'mxht', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$k = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['k'] ?? '' ) ); $d = current_time( 'Y-m-d' );
	$l = mxdl_skip_liste( $uid );
	if ( 'neu' === ( $_POST['wie'] ?? '' ) ) { $l = array(); } elseif ( '' !== $k && ! in_array( $k, $l, true ) ) { $l[] = $k; }
	// Reine "ansehen"-Punkte (lesen, Wochenaufgabe, Analyse) gelten als erledigt, sobald man sie öffnet
	if ( ! empty( $_POST['open'] ) && '' !== $k && function_exists( 'mxht_items' ) ) {
		foreach ( mxht_items( $uid ) as $x ) {
			if ( ( $x['key'] ?? '' ) === $k && in_array( (string) ( $x['sid'] ?? '' ), array( 'wb_lesen', 'wb_analyse' ), true ) ) {
				$m = get_user_meta( $uid, 'mxht_man', true ); $t = is_array( $m ) ? (array) ( $m[ $d ] ?? array() ) : array(); $t[ $k ] = 1; update_user_meta( $uid, 'mxht_man', array( $d => $t ) );
			}
		}
	}
	update_user_meta( $uid, 'mxdl_skip', array( $d => $l ) ); update_user_meta( $uid, 'mxdl_aktiv', time() ); wp_send_json_success();
} );

function mxdl_css() {
	return '<style>.mxdl{max-width:560px;margin:0 auto}.mxdl-bar{height:10px;border-radius:99px;background:#e6e0fa;overflow:hidden;margin:6px 0 4px}.mxdl-bar i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#d4a63c)}'
		. '.mxdl-z{font-size:14px;font-weight:700;color:#4b2fd0;margin:0 0 14px}.mxdl-k{padding:22px 18px;border-radius:22px;background:#fff;border:2px solid #cdbfff;box-shadow:0 8px 24px rgba(75,47,208,.12);text-align:center}'
		. '.mxdl-g{display:inline-block;padding:3px 12px;border-radius:999px;background:#efe9ff;color:#4b2fd0;font-size:13px;font-weight:800;margin:0 0 10px}.mxdl-t{font-size:22px;line-height:1.3;font-weight:800;color:#14112b;margin:0 0 18px}'
		. '.mxdl-b{display:block;width:100%;box-sizing:border-box;margin:0 0 10px;padding:15px 18px;border-radius:999px;border:0;font:800 17px/1.2 inherit;text-align:center;text-decoration:none!important;cursor:pointer}.mxdl-b.a{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important}.mxdl-b.b{background:#e8f7ec;color:#17692f!important;border:2px solid #7fcf98}.mxdl-b.c{background:#fff;color:#4b2fd0!important;border:1.5px solid #cdbfff;font-weight:700}'
		. '.mxdl-l{list-style:none;margin:10px 0 0;padding:0;text-align:left}.mxdl-l li{padding:6px 0;border-top:1px solid #eee9fb;font-size:15px}.mxdl-back{position:sticky;top:0;z-index:30;display:block;margin:0 0 10px;padding:10px 14px;border-radius:14px;background:#4b2fd0;color:#fff!important;font-weight:800;text-align:center;text-decoration:none!important}</style>';
}

function mxdl_html( $uid ) {
	update_user_meta( $uid, 'mxdl_aktiv', time() );
	if ( ! function_exists( 'mxht_items' ) ) { return '<div class="mxk-card"><p>Der Durchlauf ist gerade nicht verfügbar.</p></div>'; }
	$it = mxht_items( $uid ); $sk = mxdl_skip_liste( $uid ); $tot = count( $it ); $ok = 0; $aktuell = null; $uebersp = array();
	$jetzt = mxdl_slot( $uid ); $spaeter = array(); $cands = array();
	foreach ( $it as $x ) {
		if ( $x['ok'] ) { $ok++; continue; }
		if ( in_array( $x['key'], $sk, true ) ) { $uebersp[] = $x; continue; }
		if ( ! empty( $x['zt'] ) && mxdl_slot_nr( $x['zt'] ) > mxdl_slot_nr( $jetzt ) ) { $spaeter[] = $x; continue; }
		$cands[] = $x;
	}
	foreach ( $cands as $x ) { if ( ! empty( $x['zt'] ) && $x['zt'] === $jetzt ) { $aktuell = $x; break; } } // was jetzt dran ist, zuerst
	if ( ! $aktuell && $cands ) { $aktuell = $cands[0]; }
	$pct = $tot ? (int) round( 100 * $ok / $tot ) : 0; $nonce = wp_create_nonce( 'mxht' ); $heute = function_exists( 'mxa_start_url' ) ? mxa_start_url() : mxco_url();
	$h = mxdl_css() . '<div class="mxdl" data-n="' . esc_attr( $nonce ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-s="' . esc_url( mxdl_url() ) . '" data-z="' . esc_attr( (string) get_user_meta( $uid, 'mxdl_tz', true ) ) . '"><h3 class="mxco-h" style="text-align:center">Mein Durchlauf</h3><div class="mxdl-bar"><i style="width:' . $pct . '%"></i></div><p class="mxdl-z">' . (int) $ok . ' von ' . (int) $tot . ' erledigt' . ( $uebersp ? ' · ' . count( $uebersp ) . ' noch offen' : '' ) . ( $spaeter ? ' · ' . count( $spaeter ) . ' für später heute' : '' ) . '</p>';
	if ( ! $tot ) { return $h . '<div class="mxdl-k"><p class="mxdl-t">Hier steht noch nichts für heute.</p><a class="mxdl-b c" href="' . esc_url( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'heute' ) ) : mxco_url() ) . '">Was soll hier stehen?</a></div></div>'; }
	if ( $aktuell ) {
		$u = add_query_arg( 'dl', '1', $aktuell['u'] ); $plus = '';
		if ( isset( $aktuell['pr'], $aktuell['zg'] ) ) { // Daily mit Zählziel: direkt hochzählen
			$plus = '<button type="button" class="mxdl-b a" data-a="plus" data-k="' . esc_attr( $aktuell['key'] ) . '">+1 eintragen</button>';
		} else {
			$sl = (string) ( $aktuell['z'] ?? ( function_exists( 'mxht_zk' ) ? ( mxht_zk()[ $aktuell['k'] ] ?? '' ) : '' ) ); $cz = ( '' !== $sl && function_exists( 'mxz_c' ) ) ? mxz_c( $sl ) : null;
			if ( $cz && function_exists( 'mxz_form' ) && in_array( $cz['art'], array( 'tipp', 'minuten' ), true ) ) {
				$stz = function_exists( 'mxz_stand' ) ? mxz_stand( $uid, $cz ) : array( 'heute' => 0 );
				$plus = mxz_css_js() . '<p class="mxdl-zz" style="margin:0 0 10px;font-size:16px">Heute: <b data-mxz="' . esc_attr( $sl ) . ':heute">' . (int) ( $stz['heute'] ?? 0 ) . '</b>' . ( 'minuten' === $cz['art'] ? ' Min.' : '' ) . '</p>'
					. mxz_form( 'mxz_plus', $cz, 'minuten' === $cz['art'] ? '+5 Min. eintragen' : '+1 eintragen', 'mxdl-b a', 'minuten' === $cz['art'] ? array( 'art' => 'a', 'wert' => 5 ) : array( 'art' => 'a' ) );
			}
		}
		$h .= '<div class="mxdl-k"><span class="mxdl-g">' . esc_html( $aktuell['g'] . ( ! empty( $aktuell['zt'] ) ? ' · ' . mxdl_slots()[ $aktuell['zt'] ] : '' ) ) . '</span><p class="mxdl-t">' . esc_html( $aktuell['t'] ) . '</p>'
			. $plus . '<a class="mxdl-b ' . ( $plus ? 'c' : 'a' ) . '" data-a="open" data-k="' . esc_attr( $aktuell['key'] ) . '" href="' . esc_url( $u ) . '">Jetzt öffnen</a>'
			. '<button type="button" class="mxdl-b b" data-a="done" data-k="' . esc_attr( $aktuell['key'] ) . '">&#10003; Erledigt</button>'
			. '<button type="button" class="mxdl-b c" data-a="skip" data-k="' . esc_attr( $aktuell['key'] ) . '">Überspringen</button></div>'
			. '<p class="mxk-small" style="text-align:center;margin:12px 0 0">Erledigtes wird in „Heute für dich“ abgehakt.</p>';
	} else {
		$h .= '<div class="mxdl-k"><p class="mxdl-t">' . ( $spaeter ? 'Für jetzt ist alles geschafft' : ( $uebersp ? 'Durchlauf geschafft' : '&#127881; Alles geschafft für heute' ) ) . '</p>';
		if ( $spaeter ) { $nm = array(); foreach ( $spaeter as $x ) { $nm[] = esc_html( mxdl_slots()[ $x['zt'] ] . ': ' . $x['t'] ); } $h .= '<p class="mxk-small">Kommt später heute dran:<br>' . implode( '<br>', $nm ) . '</p>'; }
		if ( $uebersp ) {
			$h .= '<p class="mxk-small">Noch nicht abgehakt (übersprungen oder erst teilweise gemacht): ' . count( $uebersp ) . '</p><ul class="mxdl-l">';
			foreach ( $uebersp as $x ) { $h .= '<li>' . esc_html( $x['t'] ) . ' <small style="color:#6a6585">· ' . esc_html( $x['g'] ) . '</small></li>'; }
			$h .= '</ul><p></p><button type="button" class="mxdl-b a" data-a="neu">Noch einmal durchgehen (nur Offenes)</button>';
		}
		$h .= '</div>';
	}
	$h .= '<p style="text-align:center;margin:16px 0 0"><a class="mxk-btn mxk-btn2" href="' . esc_url( add_query_arg( 'dlende', '1', $heute ) ) . '">Durchlauf beenden, zur Liste „Heute für dich“</a></p></div>';
	$h .= '<script>(function(){try{var z=Intl.DateTimeFormat().resolvedOptions().timeZone,R0=document.querySelector(".mxdl");if(z&&R0&&R0.getAttribute("data-z")!==z){var f0=new FormData();f0.append("action","mxdl_tz");f0.append("n",R0.getAttribute("data-n"));f0.append("tz",z);fetch(R0.getAttribute("data-u"),{method:"POST",body:f0,credentials:"same-origin"}).then(function(){R0.setAttribute("data-z",z)})}}catch(x){}})();</script>';
	$h .= '<script>(function(){var R=document.querySelector(".mxdl");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");function post(act,k,v,fn){var f=new FormData();f.append("action",act);f.append("n",R.getAttribute("data-n"));if(k)f.append("k",k);if(v)f.append("v",v);if(act==="mxdl_skip"&&v)f.append("wie",v);fetch(R.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){fn(j)}).catch(function(){fn(null)})}'
		. 'R.addEventListener("click",function(e){var o=e.target.closest("a[data-a=open]");if(o){try{var f=new FormData();f.append("action","mxdl_skip");f.append("n",R.getAttribute("data-n"));f.append("k",o.getAttribute("data-k"));f.append("open","1");navigator.sendBeacon(R.getAttribute("data-u"),f)}catch(x){}return}var zb=e.target.closest(".mxz-f button");if(zb){var sk=R.querySelector("button[data-a=skip]");if(sk)sk.textContent="Weiter ›"}var b=e.target.closest("button[data-a]");if(!b||b.disabled)return;if(b.getAttribute("data-a")==="plus"){e.preventDefault();b.disabled=true;var f2=new FormData();f2.append("action","mxht_plus");f2.append("n",R.getAttribute("data-n"));f2.append("k",b.getAttribute("data-k"));fetch(R.getAttribute("data-u"),{method:"POST",body:f2,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){b.disabled=false;if(j&&j.success){var t=R.querySelector(".mxdl-t");if(t)t.textContent=t.textContent.replace(/\\(\\d+ von/,"("+j.data.n+" von");var sk2=R.querySelector("button[data-a=skip]");if(sk2)sk2.textContent="Weiter ›"}else{alert("Das hat leider nicht geklappt.")}}).catch(function(){b.disabled=false;alert("Keine Verbindung.")});return}e.preventDefault();var a=b.getAttribute("data-a"),k=b.getAttribute("data-k");R.querySelectorAll("button").forEach(function(x){x.disabled=true});function weiter(j){if(j&&j.success){location.replace(R.getAttribute("data-s"))}else{R.querySelectorAll("button").forEach(function(x){x.disabled=false});alert("Das hat leider nicht geklappt. Bitte noch einmal versuchen.")}}'
		. 'if(a==="done"){post("mxht_tick",k,"1",weiter)}else if(a==="skip"){post("mxdl_skip",k,"",weiter)}else{post("mxdl_skip","","neu",weiter)}})})();</script>';
	return $h;
}
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'durchlauf' === $ans ? mxdl_html( $uid ) : $x; }, 10, 3 );

// Kleiner Knopf "Zurück zum Durchlauf" oben auf den Seiten, die aus dem Durchlauf geöffnet wurden
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$akt = $uid ? (int) get_user_meta( $uid, 'mxdl_aktiv', true ) : 0;
	if ( $akt && time() - $akt < 45 * MINUTE_IN_SECONDS && 'durchlauf' !== ( $_GET['ansicht'] ?? '' ) && ! isset( $_GET['dlende'] ) ) { $h .= mxdl_css() . '<a class="mxdl-back" href="' . esc_url( mxdl_url() ) . '">&larr; Zurück zum Durchlauf</a>'; }
	return $h;
}, 50, 2 );

// Startknopf in "Heute für dich"
function mxdl_start_html( $offen ) {
	if ( $offen < 1 ) { return ''; }
	return '<p style="margin:10px 0 4px"><a class="mxdl-start" href="' . esc_url( mxdl_url() ) . '" style="display:block;text-align:center;padding:12px 16px;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;font-weight:800;font-size:16px;text-decoration:none">&#9654; Durchlauf starten</a></p>';
}

add_action( 'init', function () { if ( isset( $_GET['dlende'] ) && is_user_logged_in() ) { delete_user_meta( get_current_user_id(), 'mxdl_aktiv' ); } } );
