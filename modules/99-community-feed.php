<?php
/**
 * Matrixxer Core: Community-Beiträge als ein einfacher Feed (Präfix mxfd_).
 * "Alles" = alle neuen Beiträge (Austausch und 52 Wochen) in einer Liste, "52 Wochen" = alle geteilten Einträge flach, neueste zuerst.
 * Der Austausch selbst bleibt in modules/83-austausch.php.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxfd_css() {
	return '<style>.mxfd-schreib{display:flex;align-items:center;justify-content:center;gap:8px;margin:0 0 14px;padding:14px 18px;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;font-weight:800;font-size:17px;text-decoration:none!important;box-shadow:0 6px 16px rgba(75,47,208,.3)}'
		. '.mxfd-i{display:block;margin:0 0 10px;padding:14px 16px;border-radius:16px;background:#fff;border:1px solid #e3defa;color:inherit!important;text-decoration:none!important}.mxfd-i.w{border-left:5px solid #d4a63c}.mxfd-i.a{border-left:5px solid #7c4dff}'
		. '.mxfd-m{font-size:13px;color:#6a6585;margin:0 0 6px}.mxfd-m b{color:#14112b;font-size:15px}.mxfd-c{display:inline-block;margin-left:6px;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700;background:#efe9ff;color:#4b2fd0}.mxfd-i.w .mxfd-c{background:#fbf0d3;color:#7a5a0c}'
		. '.mxfd-neu{display:inline-block;margin-left:6px;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:800;background:#e5322d;color:#fff}.mxfd-i.n{box-shadow:0 0 0 2px #e5322d inset}.mxfd-a{margin:10px 0 0;padding:10px 12px;border-radius:12px;background:#f6f3ff}.mxfd-eig{font-size:13px;font-weight:700;color:#4b2fd0!important}.mxfd-tg{background:none;border:0;padding:6px 0;font:inherit;font-weight:800;color:#4b2fd0;cursor:pointer;text-align:left}.mxfd-i .mxlk{display:flex!important;flex-direction:row!important;align-items:center;gap:8px;margin:8px 0 0}.mxfd-i .mxlk-b{display:inline-flex!important;width:auto!important;max-width:none!important;flex:0 0 auto!important;min-height:30px;padding:2px 12px;font-size:14px}.mxfd-i .mxlk-n{flex:1 1 auto;font-size:12.5px}.mxfd-n{margin:2px 0 0}.mxfd-t{margin:0;font-size:16px;line-height:1.45;color:#14112b}.mxfd-n{margin:8px 0 0;font-size:13px;font-weight:700;color:#4b2fd0}.mxfd-mehr{display:block;text-align:center;margin:6px 0 0;padding:13px;border-radius:999px;background:#fff;border:1.5px solid #7c4dff;color:#4b2fd0!important;font-weight:800;text-decoration:none!important}</style>';
}
// Pro Beitrag merken, bis wann du ihn gesehen hast (wird beim Antippen gesetzt)
function mxfd_seen( $uid ) { $x = get_user_meta( $uid, 'mxfd_s', true ); return is_array( $x ) ? $x : array(); }
function mxfd_grenze( $uid, $key ) { $b = function_exists( 'mxlk_basis' ) ? mxlk_basis( $uid ) : '0000-00-00 00:00:00'; $s = mxfd_seen( $uid ); return isset( $s[ $key ] ) && (string) $s[ $key ] > $b ? (string) $s[ $key ] : $b; }
add_action( 'wp_ajax_mxfd_seen', function () {
	check_ajax_referer( 'mxfd' ); $uid = get_current_user_id(); $k = preg_replace( '/[^aw0-9]/', '', (string) wp_unslash( $_POST['k'] ?? '' ) );
	if ( $uid && preg_match( '/^[aw][0-9]+$/', $k ) ) { $s = mxfd_seen( $uid ); $s[ $k ] = current_time( 'mysql' ); $s = array_slice( $s, -400, 400, true ); update_user_meta( $uid, 'mxfd_s', $s ); }
	wp_send_json_success();
} );
function mxfd_js() {
	$u = esc_url( admin_url( 'admin-ajax.php' ) ); $n = esc_js( wp_create_nonce( 'mxfd' ) );
	return '<script>(function(){var d=document;if(d.body.getAttribute("data-mxfd2"))return;d.body.setAttribute("data-mxfd2","1");d.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".mxfd-tg"):null;if(!b)return;var c=b.closest(".mxfd-i"),v=c.querySelector(".mxfd-voll"),k=c.querySelector(".mxfd-kurz"),o=v.hasAttribute("hidden"),s=b.querySelector("span");if(o){v.removeAttribute("hidden");if(k)k.style.display="none";if(s)s.textContent="Zuklappen ‹";var nl=c.querySelector(".mxfd-neu");if(nl){nl.remove();c.classList.remove("n");var f=new FormData();f.append("action","mxfd_seen");f.append("_ajax_nonce","' . $n . '");f.append("k",c.getAttribute("data-k"));try{fetch("' . $u . '",{method:"POST",body:f,credentials:"same-origin"})}catch(x){}}}else{v.setAttribute("hidden","");if(k)k.style.display="";if(s)s.textContent="Lesen und antworten ›"}})})();</script>';
}
function mxfd_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); if ( function_exists( 'mb_strimwidth' ) ) { return mb_strimwidth( $t, 0, $n, '…' ); } return strlen( $t ) > $n ? substr( $t, 0, $n ) . '…' : $t; }

// "Alles": neueste Beiträge aus Austausch und 52 Wochen gemischt
function mxfd_alles( $uid ) {
	global $wpdb; $per = 12; $n = max( 1, min( 8, (int) ( $_GET['as'] ?? 1 ) ) ); $lim = $per * $n + 1; $items = array();
	$themen = function_exists( 'mxax_themen' ) ? mxax_themen() : array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT e.id, e.user_id, e.woche, e.text, e.datum, GREATEST(e.datum, COALESCE((SELECT MAX(a.datum) FROM ' . mxco_t( 'antwort' ) . ' a WHERE a.eintrag_id=e.id), e.datum)) AS akt FROM ' . mxco_t( 'eintrag' ) . ' e WHERE e.geteilt=1 ORDER BY akt DESC LIMIT %d', $lim ) ) as $e ) {
		$ant = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id=%d', $e->id ) );
		$gr = mxfd_grenze( $uid, 'w' . (int) $e->id ); $nn = ( (int) $e->user_id !== $uid && (string) $e->datum > $gr ? 1 : 0 ) + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id=%d AND user_id<>%d AND datum>%s', $e->id, $uid, $gr ) );
		$items[] = array( 'id' => (int) $e->id, 'own' => (int) $e->user_id, 'key' => 'w' . (int) $e->id, 'neu' => $nn, 'ts' => strtotime( $e->akt ), 'dt' => strtotime( $e->datum ), 'k' => 'w', 'name' => (int) $e->user_id === $uid ? 'Du' : mxco_name( $e->user_id ), 'label' => 'Woche ' . (int) $e->woche, 'text' => $e->text, 'n' => $ant, 'url' => mxco_url( array( 'ansicht' => 'lesen', 'lw' => (int) $e->woche ) ) . '#e' . (int) $e->id );
	}
	if ( function_exists( 'mxax_t' ) && get_option( 'mxax_db' ) === '2' ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT p.id, p.user_id, p.thema, p.text, p.datum, GREATEST(p.datum, COALESCE((SELECT MAX(a.datum) FROM ' . mxax_t( 'antw' ) . ' a WHERE a.geloescht IS NULL AND a.post_id=p.id), p.datum)) AS akt FROM ' . mxax_t( 'post' ) . ' p WHERE p.geloescht IS NULL ORDER BY akt DESC LIMIT %d', $lim ) ) as $e ) {
			$ant = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d', $e->id ) );
			$gr = mxfd_grenze( $uid, 'a' . (int) $e->id ); $nn = ( (int) $e->user_id !== $uid && (string) $e->datum > $gr ? 1 : 0 ) + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d AND user_id<>%d AND datum>%s', $e->id, $uid, $gr ) );
			$items[] = array( 'id' => (int) $e->id, 'own' => (int) $e->user_id, 'key' => 'a' . (int) $e->id, 'neu' => $nn, 'ts' => strtotime( $e->akt ), 'dt' => strtotime( $e->datum ), 'k' => 'a', 'name' => (int) $e->user_id === $uid ? 'Du' : ( function_exists( 'mxer_ist_anon' ) && mxer_ist_anon( $e->id ) ? 'Anonym' : mxco_name( $e->user_id ) ), 'label' => $themen[ $e->thema ] ?? 'Sonstiges', 'text' => $e->text, 'n' => $ant, 'url' => mxax_url() . '#p' . (int) $e->id );
		}
	}
	usort( $items, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	$more = count( $items ) > $per * $n; $items = array_slice( $items, 0, $per * $n );
	$h = mxfd_css() . '<a class="mxfd-schreib" href="' . esc_url( mxco_url( array( 'ansicht' => 'austausch', 'neu' => 1 ) ) . '#mxax' ) . '">&#9997;&#65039; Neuen Beitrag schreiben</a>';
	if ( ! $items ) { return $h . '<div class="mxk-card"><p>Noch nichts hier. Schreib den ersten Beitrag!</p></div>'; }
	$lk = function_exists( 'mxlk_btn' );
	foreach ( $items as $x ) {
		$w = 'w' === $x['k']; $rep = array();
		if ( $w ) { $rep = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id, text, datum FROM ' . mxco_t( 'antwort' ) . ' WHERE eintrag_id=%d ORDER BY datum ASC', $x['id'] ) ); }
		else { $rep = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id, text, datum FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id=%d ORDER BY datum ASC', $x['id'] ) ); }
		$h .= '<div class="mxfd-i ' . $x['k'] . ( $x['neu'] ? ' n' : '' ) . '" data-k="' . esc_attr( $x['key'] ) . '"><div class="mxfd-m"><b>' . esc_html( $x['name'] ) . '</b> · ' . esc_html( date_i18n( 'j. F', $x['dt'] ) ) . '<span class="mxfd-c">' . esc_html( $x['label'] ) . '</span>' . ( $x['neu'] ? '<span class="mxfd-neu">+' . (int) $x['neu'] . ' neu</span>' : '' ) . '</div>'
			. '<p class="mxfd-t mxfd-kurz">' . esc_html( mxfd_kurz( $x['text'], 220 ) ) . '</p><div class="mxfd-voll" hidden><p class="mxfd-t">' . mxco_fmt_text( $x['text'] ) . '</p>';
		foreach ( $rep as $r ) {
			$h .= '<div class="mxfd-a"><div class="mxfd-m"><b>' . esc_html( (int) $r->user_id === $uid ? 'Du' : mxco_name( $r->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $r->datum ) ) ) . '</div><p class="mxfd-t">' . mxco_fmt_text( $r->text ) . '</p>' . ( $lk ? mxlk_btn( $w ? 'ea' : 'aa', $r->id, $r->user_id, $uid ) : '' ) . '</div>';
		}
		$h .= '<p style="margin:10px 0 0"><a class="mxfd-eig" href="' . esc_url( $x['url'] ) . '">Antworten und mehr auf der Beitragsseite ›</a></p></div>'
			. ( $lk ? mxlk_btn( $w ? 'e' : 'ap', $x['id'], $x['own'], $uid ) : '' )
			. '<p class="mxfd-n"><button type="button" class="mxfd-tg">' . ( $x['n'] ? '&#128172; ' . (int) $x['n'] . ( 1 === $x['n'] ? ' Antwort' : ' Antworten' ) . ' · ' : '' ) . '<span>Lesen und antworten &rsaquo;</span></button></p></div>';
	}
	if ( $more ) { $h .= '<a class="mxfd-mehr" href="' . esc_url( mxco_url( array( 'ansicht' => 'lesen', 'as' => $n + 1 ) ) ) . '">Mehr anzeigen</a>'; }
	return $h . mxfd_js();
}

// "52 Wochen": alle geteilten Einträge, neueste zuerst, mit Antworten
function mxfd_feed52( $uid, $weeks, $cur ) {
	global $wpdb; $te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' ); $per = 10; $n = max( 1, min( 10, (int) ( $_GET['fs'] ?? 1 ) ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $te WHERE geteilt=1 ORDER BY datum DESC LIMIT %d", $per * $n + 1 ) );
	$more = count( $rows ) > $per * $n; $rows = array_slice( $rows, 0, $per * $n );
	$h = mxfd_css();
	if ( ! $rows ) { return $h . '<div class="mxk-card"><p>Noch hat niemand etwas geteilt. Schreib in „Meine Woche“ deinen Eintrag und setze den Haken bei „Mit der Community teilen“.</p></div>'; }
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
