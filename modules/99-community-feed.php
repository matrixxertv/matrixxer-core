<?php
/**
 * Matrixxer Core: BaseCamp-Beiträge als ein einfacher Feed (Präfix mxfd_).
 * "Alles" = alle neuen Beiträge (Austausch und 52 Wochen) in einer Liste, "52 Wochen" = alle geteilten Einträge flach, neueste zuerst.
 * Der Austausch selbst bleibt in modules/83-austausch.php.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxfd_css() {
	return '<style>.mxfd-schreib{display:flex;align-items:center;justify-content:center;gap:8px;margin:0 0 14px;padding:14px 18px;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;font-weight:800;font-size:17px;text-decoration:none!important;box-shadow:0 6px 16px rgba(75,47,208,.3)}'
		. '.mxfd-i{display:block;margin:0 0 10px;padding:14px 16px;border-radius:16px;background:#fff;border:1px solid #e3defa;color:inherit!important;text-decoration:none!important}.mxfd-i.w{border-left:5px solid #d4a63c}.mxfd-i.a{border-left:5px solid #7c4dff}'
		. '.mxfd-m{font-size:13px;color:#6a6585;margin:0 0 6px}.mxfd-m b{color:#14112b;font-size:15px}.mxfd-c{display:inline-block;margin-left:6px;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700;background:#efe9ff;color:#4b2fd0}.mxfd-i.w .mxfd-c{background:#fbf0d3;color:#7a5a0c}'
		. '.mxfd-neu{display:inline-block;margin-left:6px;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:800;background:#e5322d;color:#fff}.mxfd-i.n{box-shadow:0 0 0 2px #e5322d inset}.mxfd-a{margin:10px 0 0;padding:10px 12px;border-radius:12px;background:#f6f3ff}.mxfd-eig{font-size:13px;font-weight:700;color:#4b2fd0!important}.mxfd-tg{background:none;border:0;padding:6px 0;font:inherit;font-weight:800;color:#4b2fd0;cursor:pointer;text-align:left}.mxfd-i .mxlk{display:flex!important;flex-direction:row!important;align-items:center;gap:8px;margin:8px 0 0}.mxfd-i .mxlk-b{display:inline-flex!important;width:auto!important;max-width:none!important;flex:0 0 auto!important;min-height:30px;padding:2px 12px;font-size:14px}.mxfd-i .mxlk-n{flex:1 1 auto;font-size:12.5px}.mxfd-n{margin:2px 0 0}.mxfd-f{margin:12px 0 0}.mxfd-f textarea{width:100%;box-sizing:border-box;padding:10px;border-radius:12px;border:1.5px solid #b9a6f5;font:inherit;font-size:16px}.mxfd-send{display:block!important;width:100%!important;max-width:100%!important;box-sizing:border-box!important;margin:8px 0 0!important;padding:12px 18px;text-align:center;border-radius:999px;border:0;background:#4b2fd0;color:#fff;font:inherit;font-weight:800;cursor:pointer}.mxfd-send[disabled]{opacity:.6}.mxfd-msg{display:block;margin-top:6px;font-size:13px;color:#b3261e}.mxfd-t{margin:0;font-size:16px;line-height:1.45;color:#14112b}.mxfd-n{margin:8px 0 0;font-size:13px;font-weight:700;color:#4b2fd0}.mxfd-mehr{display:block;text-align:center;margin:6px 0 0;padding:13px;border-radius:999px;background:#fff;border:1.5px solid #7c4dff;color:#4b2fd0!important;font-weight:800;text-decoration:none!important}</style>';
}
// Pro Beitrag merken, bis wann du ihn gesehen hast (wird beim Antippen gesetzt)
function mxfd_seen( $uid ) { $x = get_user_meta( $uid, 'mxfd_s', true ); return is_array( $x ) ? $x : array(); }
function mxfd_grenze( $uid, $key, $sub = '' ) {
	$b = function_exists( 'mxlk_basis' ) ? mxlk_basis( $uid ) : '0000-00-00 00:00:00'; $s = mxfd_seen( $uid ); $g = isset( $s[ $key ] ) && (string) $s[ $key ] > $b ? (string) $s[ $key ] : $b;
	// Gelesen ist auch, was in der alten Liste (Woche oder Thema) schon geöffnet wurde
	if ( function_exists( 'mxlk_grenze' ) && '' !== (string) $sub ) { $o = 'w' === $key[0] ? mxlk_grenze( $uid, 'w', (int) $sub ) : mxlk_grenze( $uid, 'a', (string) $sub ); if ( (string) $o > $g ) { $g = (string) $o; } }
	return $g;
}
add_action( 'wp_ajax_mxfd_seen', function () {
	check_ajax_referer( 'mxfd' ); $uid = get_current_user_id(); $k = preg_replace( '/[^aw0-9]/', '', (string) wp_unslash( $_POST['k'] ?? '' ) );
	if ( $uid && preg_match( '/^[aw][0-9]+$/', $k ) ) { $s = mxfd_seen( $uid ); $s[ $k ] = current_time( 'mysql' ); $s = array_slice( $s, -400, 400, true ); update_user_meta( $uid, 'mxfd_s', $s ); }
	wp_send_json_success();
} );
add_action( 'wp_ajax_mxfd_alle', function () {
	check_ajax_referer( 'mxfd' ); $uid = get_current_user_id(); $ks = array_slice( array_filter( explode( ',', (string) wp_unslash( $_POST['ks'] ?? '' ) ) ), 0, 120 );
	if ( $uid ) { $s = mxfd_seen( $uid ); $jetzt = current_time( 'mysql' ); foreach ( $ks as $k ) { $k = preg_replace( '/[^aw0-9]/', '', $k ); if ( preg_match( '/^[aw][0-9]+$/', $k ) ) { unset( $s[ $k ] ); $s[ $k ] = $jetzt; } } $s = array_slice( $s, -400, 400, true ); update_user_meta( $uid, 'mxfd_s', $s ); }
	// "Alles als gelesen": auch alles, was nicht in der Liste geladen war (alle Themen und Wochen)
	if ( $uid && ! empty( $_POST['alle'] ) ) {
		$jetzt = current_time( 'mysql' );
		if ( function_exists( 'mxax_themen' ) && function_exists( 'mxlk_seen' ) ) { $sa = mxlk_seen( 'a' ); foreach ( array_keys( mxax_themen() ) as $t ) { $sa[ $t ] = $jetzt; } update_user_meta( $uid, 'mxlk_sa', $sa ); }
		if ( function_exists( 'mxlk_seen' ) ) { $sw = mxlk_seen( 'w' ); for ( $w = 1; $w <= 60; $w++ ) { $sw[ $w ] = $jetzt; } update_user_meta( $uid, 'mxlk_sw', $sw ); }
	}
	wp_send_json_success();
} );
// Gelesen: Karte ist ca. 2 Sekunden im Bild oder „Alles als gelesen“ getippt (zusätzlich zum Aufklappen)
function mxfd_js2( $u, $n ) {
	return '<script>(function(){var d=document;if(d.body.getAttribute("data-mxfd3"))return;d.body.setAttribute("data-mxfd3","1");var U="' . $u . '",N="' . $n . '";'
		. 'function senden(ks,al){if(!ks.length&&!al)return;var f=new FormData();f.append("action","mxfd_alle");f.append("_ajax_nonce",N);f.append("ks",ks.join(","));if(al)f.append("alle","1");try{fetch(U,{method:"POST",body:f,credentials:"same-origin"})}catch(x){}}'
		. 'function rest(){if(!d.querySelector(".mxfd-i.n")){var a=d.querySelector(".mxfd-ar");if(a)a.style.display="none"}}'
		. 'function weg(c){var nl=c.querySelector(".mxfd-neu");if(!nl)return false;var nn=parseInt((nl.textContent.match(/\\d+/)||[0])[0],10)||0,gd=c.closest(".mxfd-gd"),gb=gd?gd.querySelector(".mxfd-gneu"):null;if(gb){var r=(parseInt((gb.textContent.match(/\\d+/)||[0])[0],10)||0)-nn;if(r>0){gb.textContent="+"+r+" neu"}else{gb.remove()}}nl.remove();c.classList.remove("n");rest();return true}'
		. 'd.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".mxfd-alle"):null;if(!b)return;var ks=[];[].forEach.call(d.querySelectorAll(".mxfd-i.n"),function(c){ks.push(c.getAttribute("data-k"));weg(c)});[].forEach.call(d.querySelectorAll(".mxfd-gneu"),function(x){x.remove()});senden(ks,1);rest();[].forEach.call(d.querySelectorAll(".mxlk-t .mxlk-neu"),function(x){x.remove()})});'
		. 'if(!("IntersectionObserver" in window))return;var io=new IntersectionObserver(function(es){es.forEach(function(en){var c=en.target;if(en.isIntersecting&&en.intersectionRatio>=0.5){if(!c._mxt){c._mxt=setTimeout(function(){c._mxt=0;if(d.visibilityState==="visible"&&weg(c)){senden([c.getAttribute("data-k")]);io.unobserve(c)}},2500)}}else if(c._mxt){clearTimeout(c._mxt);c._mxt=0}})},{threshold:[0,0.5,1]});'
		. '[].forEach.call(d.querySelectorAll(".mxfd-i.n"),function(c){io.observe(c)})})();</script>';
}
function mxfd_js() {
	$u = esc_url( admin_url( 'admin-ajax.php' ) ); $n = esc_js( wp_create_nonce( 'mxfd' ) );
	return mxfd_js2( $u, $n ) . '<script>(function(){var d=document;if(d.body.getAttribute("data-mxfd2"))return;d.body.setAttribute("data-mxfd2","1");d.addEventListener("click",function(e){var sb=e.target.closest?e.target.closest(".mxfd-send"):null;if(sb){var c2=sb.closest(".mxfd-i"),ta=c2.querySelector(".mxfd-f textarea"),ms=c2.querySelector(".mxfd-msg");if(!ta.value.trim()){ms.textContent="Bitte schreibe zuerst etwas.";return}sb.disabled=true;ms.textContent="";var g=new FormData();g.append("action","mxfd_antw");g.append("_ajax_nonce","' . $n . '");g.append("k",c2.getAttribute("data-k"));g.append("text",ta.value);fetch("' . $u . '",{method:"POST",body:g,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){sb.disabled=false;if(j&&j.success){c2.querySelector(".mxfd-al").insertAdjacentHTML("beforeend",j.data.html);ta.value="";var tg=c2.querySelector(".mxfd-tg");if(tg){var tx=j.data.n+(j.data.n===1?" Antwort":" Antworten");var lb=tg.querySelector("em");if(!lb){lb=document.createElement("em");lb.style.fontStyle="normal";tg.insertBefore(lb,tg.firstChild)}lb.textContent="💬 "+tx+" · "}}else{ms.textContent=(j&&j.data)||"Das hat nicht geklappt."}}).catch(function(){sb.disabled=false;ms.textContent="Keine Verbindung. Bitte versuche es noch einmal."});return}var b=e.target.closest?e.target.closest(".mxfd-tg"):null;if(!b)return;var c=b.closest(".mxfd-i"),v=c.querySelector(".mxfd-voll"),k=c.querySelector(".mxfd-kurz"),o=v.hasAttribute("hidden"),s=b.querySelector("span");if(o){v.removeAttribute("hidden");if(k)k.style.display="none";if(s)s.textContent="Zuklappen ‹";var nl=c.querySelector(".mxfd-neu");if(nl){var nn=parseInt((nl.textContent.match(/\d+/)||[0])[0],10)||0,gd=c.closest(".mxfd-gd"),gb=gd?gd.querySelector(".mxfd-gneu"):null;if(gb){var rest=(parseInt((gb.textContent.match(/\d+/)||[0])[0],10)||0)-nn;if(rest>0){gb.textContent="+"+rest+" neu"}else{gb.remove()}}nl.remove();c.classList.remove("n");var f=new FormData();f.append("action","mxfd_seen");f.append("_ajax_nonce","' . $n . '");f.append("k",c.getAttribute("data-k"));try{fetch("' . $u . '",{method:"POST",body:f,credentials:"same-origin"})}catch(x){}}}else{v.setAttribute("hidden","");if(k)k.style.display="";if(s)s.textContent="Lesen und antworten ›"}})})();</script>';
}
function mxfd_antwort_html( $r, $w, $uid ) {
	$lk = function_exists( 'mxlk_btn' );
	return '<div class="mxfd-a"><div class="mxfd-m"><b>' . esc_html( (int) $r->user_id === $uid ? 'Du' : mxco_name( $r->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $r->datum ) ) ) . '</div><p class="mxfd-t">' . mxco_fmt_text( $r->text ) . '</p>' . ( $lk ? mxlk_btn( $w ? 'ea' : 'aa', $r->id, $r->user_id, $uid ) : '' ) . '</div>';
}
add_action( 'wp_ajax_mxfd_antw', function () {
	check_ajax_referer( 'mxfd' ); global $wpdb; $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$k = (string) wp_unslash( $_POST['k'] ?? '' ); if ( ! preg_match( '/^([aw])([0-9]+)$/', $k, $m ) ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
	$w = 'w' === $m[1]; $id = (int) $m[2]; $text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
	if ( '' === $text ) { wp_send_json_error( 'Bitte schreibe zuerst etwas.' ); }
	if ( ! mxco_limit( $uid, 40 ) ) { wp_send_json_error( 'Das waren gerade ziemlich viele Antworten. Bitte warte einen Moment.' ); }
	$jetzt = current_time( 'mysql' );
	if ( $w ) {
		$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1500 ) : substr( $text, 0, 1500 ); $te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
		$e = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $te WHERE id=%d", $id ) ); $s = mxco_stand( $uid );
		if ( ! $e || ! $e->geteilt ) { wp_send_json_error( 'Diesen Beitrag gibt es nicht mehr.' ); }
		if ( ! $s || (int) $e->woche > count( $s ) ) { wp_send_json_error( 'Diese Woche ist für dich noch nicht geöffnet. Antworten kannst du, sobald du dort bist.' ); }
		$wpdb->insert( $ta, array( 'eintrag_id' => $id, 'user_id' => $uid, 'text' => $text, 'datum' => $jetzt ), array( '%d', '%d', '%s', '%s' ) ); $nid = (int) $wpdb->insert_id;
		if ( function_exists( 'mxco_antwort_mail' ) ) { mxco_antwort_mail( (int) $e->user_id, $uid, 'w' . $id, $text, mxco_url( array( 'woche' => (int) $e->woche ) ) . '#e' . $id ); }
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $ta WHERE eintrag_id=%d", $id ) );
	} else {
		if ( ! function_exists( 'mxax_t' ) ) { wp_send_json_error( 'Das hat nicht geklappt.' ); }
		$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1000 ) : substr( $text, 0, 1000 );
		$own = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', $id ) );
		if ( ! $own ) { wp_send_json_error( 'Diesen Beitrag gibt es nicht mehr.' ); }
		$wpdb->insert( mxax_t( 'antw' ), array( 'post_id' => $id, 'user_id' => $uid, 'text' => $text, 'datum' => $jetzt ) ); $nid = (int) $wpdb->insert_id;
		if ( function_exists( 'mxco_antwort_mail' ) ) { mxco_antwort_mail( $own, $uid, 'a' . $id, $text, mxax_url() . '#p' . $id ); }
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d', $id ) );
	}
	if ( ! $nid ) { wp_send_json_error( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ); }
	$r = (object) array( 'id' => $nid, 'user_id' => $uid, 'text' => $text, 'datum' => $jetzt );
	wp_send_json_success( array( 'html' => mxfd_antwort_html( $r, $w, $uid ), 'n' => $n ) );
} );
function mxfd_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); if ( function_exists( 'mb_strimwidth' ) ) { return mb_strimwidth( $t, 0, $n, '…' ); } return strlen( $t ) > $n ? substr( $t, 0, $n ) . '…' : $t; }

// "Alles": neueste Beiträge aus Austausch und 52 Wochen gemischt
function mxfd_alles( $uid, $mit_btn = true ) {
	global $wpdb; $per = 12; $n = max( 1, min( 8, (int) ( $_GET['as'] ?? 1 ) ) ); $lim = $per * $n + 1; $items = array();
	$themen = function_exists( 'mxax_themen' ) ? mxax_themen() : array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT e.id, e.user_id, e.woche, e.text, e.datum, GREATEST(e.datum, COALESCE((SELECT MAX(a.datum) FROM ' . mxco_t( 'antwort' ) . ' a WHERE a.eintrag_id=e.id), e.datum)) AS akt FROM ' . mxco_t( 'eintrag' ) . ' e WHERE e.geteilt=1 ORDER BY akt DESC LIMIT %d', $lim ) ) as $e ) {
		$ant = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id=%d', $e->id ) );
		$gr = mxfd_grenze( $uid, 'w' . (int) $e->id, (int) $e->woche ); $nn = ( (int) $e->user_id !== $uid && (string) $e->datum > $gr ? 1 : 0 ) + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id=%d AND user_id<>%d AND datum>%s', $e->id, $uid, $gr ) );
		$items[] = array( 'wo' => (int) $e->woche, 'id' => (int) $e->id, 'own' => (int) $e->user_id, 'key' => 'w' . (int) $e->id, 'neu' => $nn, 'ts' => strtotime( $e->akt ), 'dt' => strtotime( $e->datum ), 'k' => 'w', 'name' => (int) $e->user_id === $uid ? 'Du' : mxco_name( $e->user_id ), 'label' => 'Woche ' . (int) $e->woche, 'text' => $e->text, 'n' => $ant, 'url' => mxco_url( array( 'ansicht' => 'lesen', 'lw' => (int) $e->woche ) ) . '#e' . (int) $e->id );
	}
	if ( function_exists( 'mxax_t' ) && get_option( 'mxax_db' ) === '2' ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT p.id, p.user_id, p.thema, p.text, p.datum, GREATEST(p.datum, COALESCE((SELECT MAX(a.datum) FROM ' . mxax_t( 'antw' ) . ' a WHERE a.geloescht IS NULL AND a.post_id=p.id), p.datum)) AS akt FROM ' . mxax_t( 'post' ) . ' p WHERE p.geloescht IS NULL ORDER BY akt DESC LIMIT %d', $lim ) ) as $e ) {
			$ant = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d', $e->id ) );
			$gr = mxfd_grenze( $uid, 'a' . (int) $e->id, (string) $e->thema ); $nn = ( (int) $e->user_id !== $uid && (string) $e->datum > $gr ? 1 : 0 ) + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d AND user_id<>%d AND datum>%s', $e->id, $uid, $gr ) );
			$items[] = array( 'id' => (int) $e->id, 'own' => (int) $e->user_id, 'key' => 'a' . (int) $e->id, 'neu' => $nn, 'ts' => strtotime( $e->akt ), 'dt' => strtotime( $e->datum ), 'k' => 'a', 'name' => (int) $e->user_id === $uid ? 'Du' : ( function_exists( 'mxer_ist_anon' ) && mxer_ist_anon( $e->id ) ? 'Anonym' : mxco_name( $e->user_id ) ), 'label' => $themen[ $e->thema ] ?? 'Sonstiges', 'text' => $e->text, 'n' => $ant, 'url' => mxax_url() . '#p' . (int) $e->id );
		}
	}
	usort( $items, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	$more = count( $items ) > $per * $n; $items = array_slice( $items, 0, $per * $n );
	$h = mxfd_css() . ( $mit_btn ? '<a class="mxfd-schreib" href="' . esc_url( mxco_url( array( 'ansicht' => 'austausch', 'neu' => 1 ) ) . '#mxax' ) . '">&#9997;&#65039; Neuen Beitrag schreiben</a>' : '' );
	if ( ! $items ) { return $h . '<div class="mxk-card"><p>Noch nichts hier. Schreib den ersten Beitrag!</p></div>'; }
	$lk = function_exists( 'mxlk_btn' );
	// Überschrift und Zeitblöcke (Heute, Gestern, Diese Woche, Früher)
	$jetzt = strtotime( gmdate( 'Y-m-d', current_time( 'timestamp' ) ) ); $gnam = array( 'Heute', 'Gestern', 'Diese Woche', 'Letzte Woche', 'Diesen Monat', 'Letzten Monat', 'Früher' ); $gz = array_fill( 0, 7, 0 ); $gn = array_fill( 0, 7, 0 );
	$wb = $jetzt - ( (int) gmdate( 'N', $jetzt ) - 1 ) * 86400; $mb = strtotime( gmdate( 'Y-m-01', $jetzt ) ); $vmb = strtotime( gmdate( 'Y-m-01', $mb - 86400 ) );
	$gruppe = function ( $ts ) use ( $jetzt, $wb, $mb, $vmb ) { $t = strtotime( gmdate( 'Y-m-d', $ts ) ); if ( $t >= $jetzt ) { return 0; } if ( $t >= $jetzt - 86400 ) { return 1; } if ( $t >= $wb ) { return 2; } if ( $t >= $wb - 7 * 86400 ) { return 3; } if ( $t >= $mb ) { return 4; } return $t >= $vmb ? 5 : 6; };
	foreach ( $items as $x ) { $g0 = $gruppe( $x['ts'] ); $gz[ $g0 ]++; $gn[ $g0 ] += (int) $x['neu']; }
	$h .= '<style>.mxfd-kopf{margin:0 0 12px}.mxfd-kopf h3{margin:0 0 2px!important;font-size:22px!important}.mxfd-kopf p{margin:0;font-size:14px;color:#6a6585}.mxfd-g{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:18px 0 10px;padding:9px 14px;border-radius:14px;font-weight:800;font-size:15px;border:1px solid}.mxfd-g{list-style:none;cursor:pointer}.mxfd-g::-webkit-details-marker{display:none}.mxfd-g>span{flex:1}.mxfd-g::after{content:"";flex:none;width:8px;height:8px;border-right:2.5px solid currentColor;border-bottom:2.5px solid currentColor;transform:rotate(45deg);margin:-3px 4px 0 2px;transition:transform .2s}details[open]>.mxfd-g::after{transform:rotate(-135deg);margin-top:3px}.mxfd-g .mxfd-gneu{padding:1px 9px;border-radius:999px;background:#e5322d;color:#fff;font-size:12px;font-weight:800}.mxfd-gd{margin:0}.mxfd-g em{font-style:normal;min-width:26px;text-align:center;padding:1px 9px;border-radius:999px;background:#fff;font-size:13px}.mxfd-gd.g0{--gc:#3a78d1}.mxfd-gd.g1{--gc:#2f9c95}.mxfd-gd.g2{--gc:#4f9a45}.mxfd-gd.g3{--gc:#c9982f}.mxfd-gd.g4{--gc:#d0813a}.mxfd-gd.g5{--gc:#9a6b4a}.mxfd-gd.g6{--gc:#5f6b86}.mxfd-gd{margin:0 0 16px;border:2px solid var(--gc);border-radius:18px;overflow:hidden;background:color-mix(in srgb,var(--gc) 6%,#fff)}.mxfd-gd>.mxfd-g{margin:0 0 12px;border:0;border-radius:0;background:var(--gc);color:#fff;padding:10px 14px}.mxfd-gd>.mxfd-g em{color:var(--gc)}.mxfd-gd>.mxfd-i{margin:0 12px 10px}.mxfd-gd>.mxfd-i:last-child{margin-bottom:12px}.mxfd-gd>.mxfd-i,.mxfd-gd>.mxlk-b{box-sizing:border-box}.mxfd-gd .mxfd-i .mxfd-c{background:color-mix(in srgb,var(--gc) 14%,#fff)!important;color:color-mix(in srgb,var(--gc) 70%,#000)!important}.mxfd-gd .mxfd-i .mxfd-tg,.mxfd-gd .mxfd-i .mxfd-tg:hover,.mxfd-gd .mxfd-i .mxfd-eig{color:color-mix(in srgb,var(--gc) 75%,#000)!important}.mxfd-gd .mxfd-i .mxfd-f .mxfd-send,.mxfd-gd .mxfd-i .mxfd-f .mxfd-send:hover{background:var(--gc)!important}.mxfd-gd .mxfd-a{background:color-mix(in srgb,var(--gc) 8%,#fff)}</style><div class="mxfd-kopf"><h3>&#127381; Neueste Beiträge</h3><p>Austausch und 52 Wochen, zuletzt Aktives zuerst</p></div>';
	$h .= '<style>.mxfd-ar{display:flex;justify-content:flex-end;margin:0 0 8px}.mxfd-ar .mxfd-alle,.mxfd-ar .mxfd-alle:hover,.mxfd-ar .mxfd-alle:focus,.mxfd-ar .mxfd-alle:active{width:auto;min-height:40px;padding:8px 16px!important;border:2px solid #4b2fd0!important;border-radius:999px!important;background:#fff!important;color:#4b2fd0!important;font:inherit;font-size:14px;font-weight:800;text-transform:none;letter-spacing:0;box-shadow:none!important;cursor:pointer}.mxfd-i .mxfd-tg,.mxfd-i .mxfd-tg:hover,.mxfd-i .mxfd-tg:focus,.mxfd-i .mxfd-tg:active{background:none!important;color:#4b2fd0!important;padding:6px 0!important;border:0!important;border-radius:0!important;box-shadow:none!important;text-transform:none;letter-spacing:0}.mxfd-i .mxfd-f .mxfd-send,.mxfd-i .mxfd-f .mxfd-send:hover,.mxfd-i .mxfd-f .mxfd-send:focus,.mxfd-i .mxfd-f .mxfd-send:active{background:#4b2fd0!important;color:#fff!important;border:0!important;border-radius:999px!important;text-transform:none;letter-spacing:0;box-shadow:none!important}</style>' . ( array_sum( $gn ) || ( function_exists( 'mxlk_neu_themen' ) && array_sum( mxlk_neu_themen( $uid ) ) ) ? '<div class="mxfd-ar"><button type="button" class="mxfd-alle">&#10003; Alles als gelesen markieren</button></div>' : '' );
	$vg = -1;
	foreach ( $items as $x ) {
		$g = $gruppe( $x['ts'] ); if ( $g !== $vg ) { if ( $vg >= 0 ) { $h .= '</details>'; } $h .= '<details class="mxfd-gd g' . $g . '"' . ( 0 === $g ? ' open' : '' ) . '><summary class="mxfd-g"><span>' . esc_html( $gnam[ $g ] ) . '</span>' . ( $gn[ $g ] ? '<b class="mxfd-gneu">+' . (int) $gn[ $g ] . ' neu</b>' : '' ) . '<em>' . (int) $gz[ $g ] . '</em></summary>'; $vg = $g; }
		$w = 'w' === $x['k']; $rep = array();
		if ( $w ) { $rep = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id, text, datum FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id=%d ORDER BY datum ASC', $x['id'] ) ); }
		else { $rep = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id, text, datum FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d ORDER BY datum ASC', $x['id'] ) ); }
		$h .= '<div class="mxfd-i ' . $x['k'] . ( $x['neu'] ? ' n' : '' ) . '" data-k="' . esc_attr( $x['key'] ) . '"><div class="mxfd-m"><b>' . esc_html( $x['name'] ) . '</b> · ' . esc_html( date_i18n( 'j. F', $x['dt'] ) ) . '<span class="mxfd-c">' . esc_html( $x['label'] ) . '</span>' . ( $x['neu'] ? '<span class="mxfd-neu">+' . (int) $x['neu'] . ' neu</span>' : '' ) . '</div>'
			. '<p class="mxfd-t mxfd-kurz">' . esc_html( mxfd_kurz( $x['text'], 220 ) ) . '</p><div class="mxfd-voll" hidden><p class="mxfd-t">' . mxco_fmt_text( $x['text'] ) . '</p>';
		$h .= '<div class="mxfd-al">'; foreach ( $rep as $r ) { $h .= mxfd_antwort_html( $r, $w, $uid ); } $h .= '</div>';
		$st = function_exists( 'mxco_stand' ) ? mxco_stand( $uid ) : array(); $ok_antw = ! $w || ( $st && (int) $x['wo'] <= count( $st ) );
		$h .= $ok_antw ? '<div class="mxfd-f"><textarea rows="3" maxlength="1000" placeholder="Deine Antwort ..."></textarea><button type="button" class="mxfd-send">Antwort senden</button><span class="mxfd-msg"></span></div>' : '<p class="mxk-small">Diese Woche ist für dich noch nicht geöffnet. Antworten kannst du, sobald du dort bist.</p>';
		$h .= '<p style="margin:10px 0 0"><a class="mxfd-eig" href="' . esc_url( $x['url'] ) . '">Zur Beitragsseite (Bearbeiten, Löschen) ›</a></p></div>'
			. ( $lk ? mxlk_btn( $w ? 'e' : 'ap', $x['id'], $x['own'], $uid ) : '' )
			. '<p class="mxfd-n"><button type="button" class="mxfd-tg">' . ( $x['n'] ? '<em style="font-style:normal">&#128172; ' . (int) $x['n'] . ( 1 === $x['n'] ? ' Antwort' : ' Antworten' ) . ' · </em>' : '' ) . '<span>Lesen und antworten &rsaquo;</span></button></p></div>';
	}
	if ( $vg >= 0 ) { $h .= '</details>'; }
	if ( $more ) { $h .= '<a class="mxfd-mehr" href="' . esc_url( mxco_url( array( 'ansicht' => 'austausch', 'as' => $n + 1 ) ) . '#mxax' ) . '">Mehr anzeigen</a>'; }
	return $h . mxfd_js();
}

// "52 Wochen": alle geteilten Einträge, neueste zuerst, mit Antworten
function mxfd_feed52( $uid, $weeks, $cur ) {
	global $wpdb; $te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' ); $per = 10; $n = max( 1, min( 10, (int) ( $_GET['fs'] ?? 1 ) ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $te WHERE geteilt=1 ORDER BY datum DESC LIMIT %d", $per * $n + 1 ) );
	$more = count( $rows ) > $per * $n; $rows = array_slice( $rows, 0, $per * $n );
	$h = mxfd_css();
	if ( ! $rows ) { return $h . '<div class="mxk-card"><p>Noch hat niemand etwas geteilt. Schreib in „Meine Woche“ deinen Eintrag und setze den Haken bei „Mit dem BaseCamp teilen“.</p></div>'; }
	$ids = array_map( function ( $r ) { return (int) $r->id; }, $rows ); $by = array();
	foreach ( (array) $wpdb->get_results( "SELECT * FROM $ta WHERE eintrag_id IN (" . implode( ',', $ids ) . ') ORDER BY datum ASC' ) as $a ) { $by[ $a->eintrag_id ][] = $a; }
	$lk = function_exists( 'mxlk_btn' ); $zu = array( 'zurueck' => 'feed' ); $ws = array();
	foreach ( $rows as $e ) {
		$w = (int) $e->woche; $ws[ $w ] = $w; $mine = (int) $e->user_id === $uid; $neu = $lk && mxlk_ist_neu_w( $e, $uid, $w );
		$h .= '<div class="mxk-card mxco-entry mxfd-w" id="e' . (int) $e->id . '"><div class="mxco-meta"><b>' . esc_html( $mine ? 'Du' : mxco_name( $e->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $e->tag ) ) ) . '<span class="mxfd-c" style="background:#fbf0d3;color:#7a5a0c">Woche ' . $w . ( isset( $weeks[ $w ] ) ? ': ' . esc_html( $weeks[ $w ]['titel'] ) : '' ) . '</span>' . ( $neu ? mxlk_neu_label( 1 ) : '' ) . '</div><p>' . mxco_fmt_text( $e->text ) . '</p>';
		if ( $lk ) { $h .= mxlk_btn( 'e', $e->id, $e->user_id, $uid ); }
		if ( $mine ) { $h .= mxco_entry_forms( $e, false, $zu ); }
		foreach ( (array) ( $by[ $e->id ] ?? array() ) as $a ) {
			$h .= '<div class="mxco-reply"><div class="mxco-meta"><b>' . esc_html( (int) $a->user_id === $uid ? 'Du' : mxco_name( $a->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $a->datum ) ) ) . '</div><p>' . mxco_fmt_text( $a->text ) . '</p>' . ( $lk ? mxlk_btn( 'ea', $a->id, $a->user_id, $uid ) : '' );
			if ( (int) $a->user_id === $uid || $mine || current_user_can( 'manage_options' ) ) { $h .= mxco_form( 'mxco_act', array( 'do' => 'replydel', 'id' => (int) $a->id, 'woche' => $w ) + $zu, 'Antwort löschen', 'mxk-btn mxk-btn2 mxco-sm' ); }
			$h .= '</div>';
		}
		if ( $w <= $cur ) {
			$h .= '<details class="mxco-antwort"><summary>Antworten</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxco_act">' . wp_nonce_field( 'mxco_act', '_wpnonce', true, false ) . '<input type="hidden" name="do" value="reply"><input type="hidden" name="zurueck" value="feed"><input type="hidden" name="id" value="' . (int) $e->id . '"><textarea name="text" rows="3" maxlength="1500" required placeholder="Deine Antwort ..."></textarea><button class="mxk-btn mxco-sm">Antwort senden</button></form></details>';
		} else { $h .= '<p class="mxk-small">Diese Woche ist für dich noch nicht geöffnet. Antworten kannst du, sobald du dort bist.</p>'; }
		$h .= '</div>';
	}
	if ( $lk && $ws && true ) { mxlk_markiere( 'w', array_values( $ws ) ); }
	if ( $more ) { $h .= '<a class="mxfd-mehr" href="' . esc_url( mxco_url( array( 'ansicht' => 'austausch', 'thema' => 'woche52', 'fs' => $n + 1 ) ) ) . '">Mehr anzeigen</a>'; }
	return $h;
}
