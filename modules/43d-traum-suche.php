<?php
/**
 * Matrixxer Core: Traumjournal-Suche mit Karten, Filtern und Leseansicht (Praefix mxtj_).
 * Ersetzt im Reiter Traumjournal die lange Liste "Jahr > Monat > Woche > aufklappen".
 * - Suche und Filter laufen auf dem Server (admin-ajax), es werden nie alle Traeume auf einmal geladen
 * - Karten in Schueben, "Mehr laden"; ein Traum wird erst beim Oeffnen geholt
 * - Desktop: links Karten, rechts der geoeffnete Traum; Handy: Vollbild mit Pfeilen
 * - Umschalter Karten | Liste (Liste = kompakte Zeilen nach Jahr, Monat, Woche)
 * Alles ist privat: jede Person sieht und durchsucht nur ihre eigenen Eintraege.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxtr_t' ) ) { return; }

define( 'MXTJ_PER', 10 );

function mxtj_hyp() { return "(art IN ('hypno_s','hypno_h','hypno') OR wann IN ('hyp_mittag','hyp_abend'))"; }
function mxtj_katsql() { return 'CASE WHEN ' . mxtj_hyp() . " THEN 'hypno' WHEN wann='mittag' THEN 'mittag' ELSE 'nacht' END"; }
function mxtj_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $s, 0, $n ) : substr( (string) $s, 0, $n ); }

function mxtj_params( $s ) {
	$q = trim( sanitize_text_field( wp_unslash( (string) ( $s['q'] ?? '' ) ) ) ); $q = mxtj_len( $q, 80 );
	$kat = sanitize_key( $s['kat'] ?? 'alle' ); if ( ! in_array( $kat, array( 'alle', 'nacht', 'mittag', 'hypno' ), true ) ) { $kat = 'alle'; }
	$jahr = (int) ( $s['jahr'] ?? 0 ); if ( $jahr < 1990 || $jahr > 2100 ) { $jahr = 0; }
	$monat = (int) ( $s['monat'] ?? 0 ); if ( $monat < 1 || $monat > 12 ) { $monat = 0; }
	$art = sanitize_key( $s['art'] ?? '' ); if ( ! isset( mxtr_arten()[ $art ] ) ) { $art = ''; }
	$kl = max( 0, min( 5, (int) ( $s['kl'] ?? 0 ) ) );
	$sort = 'alt' === ( $s['sort'] ?? '' ) ? 'alt' : 'neu';
	$off = max( 0, (int) ( $s['off'] ?? 0 ) );
	$ans = 'liste' === ( $s['ans'] ?? '' ) ? 'liste' : 'karten';
	return array( 'q' => $q, 'kat' => $kat, 'jahr' => $jahr, 'monat' => $monat, 'art' => $art, 'kl' => $kl, 'sort' => $sort, 'off' => $off, 'ans' => $ans );
}
function mxtj_woerter( $q ) {
	$w = preg_split( '/\s+/u', trim( (string) $q ), -1, PREG_SPLIT_NO_EMPTY ); $o = array();
	foreach ( (array) $w as $x ) { $x = trim( $x, "\"„“'.,;:!?" ); if ( '' !== $x ) { $o[] = $x; } }
	return array_slice( array_values( array_unique( $o ) ), 0, 6 );
}
/** WHERE-Teil: eigene Eintraege, Filter, Suchwoerter (alle muessen vorkommen). */
function mxtj_where( $uid, $p, $mitkat ) {
	global $wpdb; $w = array( 'user_id=%d' ); $a = array( (int) $uid );
	if ( $p['jahr'] && $p['monat'] ) { $w[] = 'tag BETWEEN %s AND %s'; $a[] = sprintf( '%04d-%02d-01', $p['jahr'], $p['monat'] ); $a[] = gmdate( 'Y-m-t', gmmktime( 0, 0, 0, $p['monat'], 1, $p['jahr'] ) ); }
	elseif ( $p['jahr'] ) { $w[] = 'tag BETWEEN %s AND %s'; $a[] = $p['jahr'] . '-01-01'; $a[] = $p['jahr'] . '-12-31'; }
	elseif ( $p['monat'] ) { $w[] = 'MONTH(tag)=%d'; $a[] = $p['monat']; }
	if ( $p['art'] ) { $w[] = 'art=%s'; $a[] = $p['art']; }
	if ( $p['kl'] ) { $w[] = 'klarheit>=%d'; $a[] = $p['kl']; }
	foreach ( mxtj_woerter( $p['q'] ) as $x ) {
		$l = '%' . $wpdb->esc_like( $x ) . '%';
		$c = array( 'text LIKE %s', 'essenz LIKE %s', 'eindruck LIKE %s', 'tags LIKE %s' ); $b = array( $l, $l, $l, '%:~%' . $wpdb->esc_like( $x ) . '%' );
		$j = trim( (string) wp_json_encode( $x ), '"' ); // Umlaute koennen im JSON als ä stehen
		if ( $j !== $x && false !== strpos( $j, '\\' ) ) { $c[] = 'eindruck LIKE %s'; $b[] = '%' . $wpdb->esc_like( $j ) . '%'; }
		foreach ( mxtr_kat() as $kk => $kv ) { foreach ( $kv[1] as $key => $lab ) { if ( false !== mb_stripos( $lab, $x ) ) { $c[] = 'tags LIKE %s'; $b[] = '%' . $wpdb->esc_like( $kk . ':' . $key ) . '%'; } } }
		$w[] = '(' . implode( ' OR ', $c ) . ')'; $a = array_merge( $a, $b );
	}
	if ( $mitkat && 'alle' !== $p['kat'] ) { $w[] = '(' . mxtj_katsql() . ')=%s'; $a[] = $p['kat']; }
	return array( implode( ' AND ', $w ), $a );
}

function mxtj_mark( $h, $words ) {
	$w = array(); foreach ( $words as $x ) { $e = esc_html( $x ); if ( '' !== $e && ! preg_match( '/^(amp|quot|lt|gt|#?\d+)$/i', $e ) ) { $w[] = preg_quote( $e, '/' ); } }
	if ( ! $w ) { return $h; } usort( $w, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
	return preg_replace( '/(' . implode( '|', $w ) . ')/iu', '<mark>$1</mark>', $h );
}
function mxtj_snip( $txt, $words, $len = 200 ) {
	$t = trim( (string) preg_replace( '/\s+/u', ' ', (string) $txt ) ); if ( '' === $t ) { return ''; }
	$n = mb_strlen( $t ); $pos = false;
	foreach ( $words as $w ) { $p = mb_stripos( $t, $w ); if ( false !== $p && ( false === $pos || $p < $pos ) ) { $pos = $p; } }
	$st = false === $pos ? 0 : max( 0, $pos - 60 ); $s = mb_substr( $t, $st, $len );
	return ( $st > 0 ? '… ' : '' ) . mxtj_mark( esc_html( $s ), $words ) . ( $st + $len < $n ? ' …' : '' );
}
function mxtj_emoji( $r ) { $w = mxtr_wann(); $l = $w[ $r->wann ] ?? ''; $e = '' !== $l ? strtok( $l, ' ' ) : '🌙'; return $e; }

function mxtj_karte( $r, $words ) {
	$arten = mxtr_arten();
	$sn = '' === trim( (string) $r->text ) ? ( 'nichts' === $r->art ? '<em>Nichts erinnert</em>' : '<em>Ohne Text</em>' ) : mxtj_snip( $r->text, $words, 200 );
	$pl = ''; $n = 0; foreach ( array_filter( explode( ',', (string) $r->tags ) ) as $x ) { $l = mxtr_tag_label( $x ); if ( $l && $n < 3 ) { $pl .= '<i>' . esc_html( $l ) . '</i>'; $n++; } }
	return '<button type="button" class="mxtj-c" data-id="' . (int) $r->id . '"><span class="mxtj-c1">' . mxtj_emoji( $r ) . ' ' . esc_html( mxtr_seq_label( $r ) ) . '</span>'
		. '<span class="mxtj-c2">' . esc_html( $arten[ $r->art ] ?? '' ) . ( $r->klarheit ? ' · Klarheit ' . (int) $r->klarheit . '/5' : '' ) . ( $r->essenz ? ' · ' . esc_html( $r->essenz ) : '' ) . '</span>'
		. '<span class="mxtj-c3">' . $sn . '</span>' . ( $pl ? '<span class="mxtj-c4">' . $pl . '</span>' : '' ) . '</button>';
}
function mxtj_zeile( $r, $words ) {
	$t = trim( (string) preg_replace( '/\s+/u', ' ', (string) $r->text ) ); $sn = '' === $t ? ( 'nichts' === $r->art ? 'Nichts erinnert' : '' ) : mxtj_len( $t, 80 );
	return '<button type="button" class="mxtj-row" data-id="' . (int) $r->id . '"><span class="mxtj-r1">' . mxtj_emoji( $r ) . ' ' . esc_html( mxtr_seq_label( $r ) ) . '</span><span class="mxtj-r2">' . esc_html( $sn ) . '</span></button>';
}

/** Antwort fuer Suche, Filter und Nachladen. */
function mxtj_antwort( $uid, $p ) {
	global $wpdb; $t = mxtr_t( 'seq' );
	list( $w0, $a0 ) = mxtj_where( $uid, $p, false );
	$cnt = array( 'nacht' => 0, 'mittag' => 0, 'hypno' => 0 );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT ' . mxtj_katsql() . " AS k, COUNT(*) AS c FROM $t WHERE $w0 GROUP BY k", $a0 ) ) as $r ) { if ( isset( $cnt[ $r->k ] ) ) { $cnt[ $r->k ] = (int) $r->c; } }
	$alle = array_sum( $cnt ); $total = 'alle' === $p['kat'] ? $alle : $cnt[ $p['kat'] ]; $cnt['alle'] = $alle;
	list( $w, $a ) = mxtj_where( $uid, $p, true ); $dir = 'alt' === $p['sort'] ? 'ASC' : 'DESC'; $liste = 'liste' === $p['ans'];
	$lim = $liste ? 1500 : MXTJ_PER; $off = $liste ? 0 : $p['off'];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id,tag,uhr,wann,art,klarheit,stimmung,tags,essenz,text,eindruck FROM $t WHERE $w ORDER BY tag $dir, id $dir LIMIT %d OFFSET %d", array_merge( $a, array( $lim, $off ) ) ) );
	$words = mxtj_woerter( $p['q'] ); $html = '';
	if ( $liste ) {
		$it = array(); foreach ( $rows as $r ) { $it[] = array( 'tag' => $r->tag, 'html' => mxtj_zeile( $r, $words ) ); }
		$html = $it ? ( function_exists( 'mxco_gruppiert' ) ? mxco_gruppiert( $it, true ) : implode( '', array_column( $it, 'html' ) ) ) : '';
	} else { foreach ( $rows as $r ) { $html .= mxtj_karte( $r, $words ); } }
	return array( 'html' => $html, 'total' => $total, 'n' => count( $rows ), 'more' => ! $liste && ( $off + count( $rows ) ) < $total, 'cnt' => $cnt );
}

/** Ein ganzer Traum fuer die Leseansicht. */
function mxtj_leser( $uid, $id ) {
	global $wpdb; $r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', (int) $id, (int) $uid ) ); if ( ! $r ) { return ''; }
	$arten = mxtr_arten(); $vo = '';
	if ( 'nacht' === $r->wann && function_exists( 'mxtr_vtypen' ) ) {
		$v = $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s LIMIT 1', (int) $uid, gmdate( 'Y-m-d', strtotime( $r->tag . ' -1 day' ) ) ) );
		if ( $v && '' !== trim( (string) $v->text ) ) { $vo = '<p class="mxk-small">🌙 <b>Intention am Abend davor</b> (' . esc_html( mxtr_vtypen()[ $v->art ] ?? '' ) . '): „' . esc_html( $v->text ) . '“</p>'; }
	}
	$tx = mxtr_seq_text_html( $r ); if ( '' === $tx ) { $tx = '<p><em>' . ( 'nichts' === $r->art ? 'Nichts erinnert.' : 'Ohne Text.' ) . '</em></p>'; }
	return '<div class="mxtj-lt"><h3>' . mxtj_emoji( $r ) . ' ' . esc_html( mxtr_seq_label( $r ) ) . '</h3><p class="mxk-small mxtj-meta">' . esc_html( $arten[ $r->art ] ?? '' ) . ( $r->klarheit ? ' · Klarheit ' . (int) $r->klarheit . '/5' : '' ) . ( $r->essenz ? ' · ' . esc_html( $r->essenz ) : '' ) . '</p>'
		. $vo . mxtr_tag_chips_ro( $r->tags, (int) $r->stimmung ) . '<div class="mxtj-tx">' . $tx . '</div>' . mxtr_eindruck_ro( $r->eindruck )
		. '<div class="mxco-actions"><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxco_url( array( 'ansicht' => 'traum', 'sid' => (int) $r->id ) ) . '#traumform' ) . '">Bearbeiten</a>'
		. '<form method="post" class="mxbd-f" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Eintrag löschen?\')"><input type="hidden" name="action" value="mxtr_loeschen"><input type="hidden" name="sid" value="' . (int) $r->id . '">' . wp_nonce_field( 'mxtr_loeschen', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">Löschen</button></form></div></div>';
}

add_action( 'wp_ajax_mxtj_suche', function () {
	check_ajax_referer( 'mxtj', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	wp_send_json_success( mxtj_antwort( $uid, mxtj_params( $_POST ) ) );
} );
add_action( 'wp_ajax_mxtj_leser', function () {
	check_ajax_referer( 'mxtj', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => mxtj_leser( $uid, (int) ( $_POST['id'] ?? 0 ) ) ) );
} );

function mxtj_css() {
	return '<style>.mxbo-sec.s-lst{overflow:visible}.mxbo-sec.s-lst>.sh{border-radius:18px 18px 0 0}.mxbo-sec.s-lst>.sb{border-radius:0 0 18px 18px;padding-bottom:14px}'
	. '.mxtj{color:#14112b;line-height:1.5}.mxtj *{box-sizing:border-box}'
	. '.mxtj-s{position:relative;margin:0 0 10px}.mxtj-s span{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;pointer-events:none}'
	. '.mxtj .mxtj-s input{display:block;width:100%!important;max-width:none!important;margin:0!important;padding:13px 14px 13px 42px!important;border-radius:14px!important;border:2px solid #cfc3f5!important;background:#fff!important;font:inherit!important;font-size:16px!important;color:#14112b!important;box-shadow:none!important}.mxtj .mxtj-s input:focus{border-color:#5b34d1!important;outline:0}'
	. '.mxtj-kt{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.mxtj .mxtj-kt button,.mxtj .mxtj-kt button:hover,.mxtj .mxtj-kt button:focus{flex:1 1 auto;padding:9px 12px;border-radius:999px;border:2px solid #cfc3f5!important;background:#fff!important;color:#14112b!important;font-weight:700;font-size:14px;cursor:pointer;font-family:inherit;box-shadow:none!important}.mxtj .mxtj-kt button.on{background:#5b34d1!important;border-color:#5b34d1!important;color:#fff!important}.mxtj-kt small{font-weight:400;opacity:.8;margin-left:3px}.mxtj-kt button.nul{opacity:.5}'
	. '.mxtj-fl{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin:0 0 10px}@media(max-width:620px){.mxtj-fl{grid-template-columns:1fr 1fr}}.mxtj .mxtj-fl select{display:block;width:100%!important;max-width:none!important;min-width:0;margin:0!important;padding:10px 8px!important;border-radius:12px!important;border:1px solid #cfc3f5!important;background:#fff!important;font:inherit!important;font-size:15px!important;color:#14112b!important;box-shadow:none!important}'
	. '.mxtj-zl{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:0 0 12px;font-size:14px}.mxtj-info{font-weight:700}.mxtj .mxtj-rs{border:0!important;background:none!important;color:#4b2fd0!important;font:inherit;font-size:14px;text-decoration:underline;cursor:pointer;padding:4px 6px;box-shadow:none!important}.mxtj .mxtj-rs[hidden]{display:none}'
	. '.mxtj-ans{display:inline-flex;border:2px solid #5b34d1;border-radius:999px;overflow:hidden;background:#fff}.mxtj .mxtj-ans button,.mxtj .mxtj-ans button:hover,.mxtj .mxtj-ans button:focus{border:0!important;background:#fff!important;color:#4b2fd0!important;font:inherit;font-size:14px;font-weight:700;padding:7px 14px;cursor:pointer;box-shadow:none!important}.mxtj .mxtj-ans button.on{background:#5b34d1!important;color:#fff!important}'
	. '.mxtj-cards{display:grid;grid-template-columns:1fr;gap:10px}.mxtj-cards.ld{opacity:.5}@media(min-width:620px) and (max-width:979px){.mxtj-cards.k{grid-template-columns:1fr 1fr}}@media(max-width:619px){.mxtj-kt{display:grid;grid-template-columns:1fr 1fr}.mxtj .mxtj-c,.mxtj .mxtj-c:hover,.mxtj .mxtj-c:focus{min-height:128px}}'
	. '.mxtj .mxtj-c,.mxtj .mxtj-c:hover,.mxtj .mxtj-c:focus{display:flex;flex-direction:column;align-items:stretch;gap:5px;text-align:left;min-height:96px;width:100%;padding:12px 14px;border-radius:16px;border:2px solid #e3defa!important;background:#fff!important;color:#14112b!important;font:inherit;cursor:pointer;box-shadow:none!important}.mxtj .mxtj-c:hover,.mxtj .mxtj-c.on{border-color:#5b34d1!important}.mxtj .mxtj-c.on{background:#f3efff!important}'
	. '.mxtj-c1{font-weight:700;font-size:15px;line-height:1.3}.mxtj-c2{font-size:12.5px;color:#5a567a}.mxtj-c3{flex:1;font-size:14.5px;line-height:1.45;display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden}.mxtj-c4{display:flex;gap:4px;flex-wrap:wrap}.mxtj-c4 i{font-style:normal;font-size:12px;padding:2px 8px;border-radius:999px;background:#ece6ff;color:#4b2fd0}'
	. '.mxtj mark{background:#ffe58a;color:inherit;border-radius:3px;padding:0 2px}'
	. '.mxtj .mxtj-row,.mxtj .mxtj-row:hover,.mxtj .mxtj-row:focus{display:flex;flex-direction:column;gap:1px;width:100%;text-align:left;padding:9px 12px;margin:0 0 6px;border-radius:12px;border:1px solid #e3defa!important;background:#fff!important;color:#14112b!important;font:inherit;cursor:pointer;box-shadow:none!important}.mxtj .mxtj-row.on{border-color:#5b34d1!important;background:#f3efff!important}.mxtj-r1{font-weight:700;font-size:14.5px}.mxtj-r2{font-size:13px;color:#5a567a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
	. '.mxtj-leer{margin:8px 0;padding:18px;text-align:center;border-radius:14px;background:#fff;border:1px dashed #cfc3f5}.mxtj-mehr{margin:12px 0 0;text-align:center}.mxtj-mehr[hidden]{display:none}'
	. '.mxtj-grid{display:flex;flex-direction:column}.mxtj-rd{display:none;order:-1}.mxtj-rd.on{display:flex;flex-direction:column;position:static;margin:0 0 12px;border:2px solid #cfc3f5;border-radius:18px;background:#fff;overflow:hidden}'
	. '.mxtj-rh{flex:none;display:flex;align-items:center;gap:8px;padding:10px 12px;padding-top:max(10px,env(safe-area-inset-top));background:#f5f0ff;border-bottom:1px solid #e3defa}.mxtj-pos{flex:1;text-align:center;font-size:13px;color:#5a567a}'
	. '.mxtj .mxtj-rh button,.mxtj .mxtj-rh button:hover,.mxtj .mxtj-rh button:focus{border:2px solid #5b34d1!important;background:#fff!important;color:#4b2fd0!important;font:inherit;font-size:15px;font-weight:700;padding:7px 14px;border-radius:999px;cursor:pointer;box-shadow:none!important;min-width:44px}.mxtj .mxtj-rh button:disabled{opacity:.35}'
	. '.mxtj-rb{flex:1;overflow:auto;padding:16px 16px calc(28px + env(safe-area-inset-bottom));-webkit-overflow-scrolling:touch;font-size:16px}.mxtj-lt h3{margin:0 0 4px;font-size:19px;line-height:1.3}.mxtj-meta{margin:0 0 8px!important}.mxtj-tx p{margin:0 0 12px}.mxtj-hint{color:#5a567a;text-align:center;padding:30px 10px}'
	. '.mxtj-rb .mxco-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}html.mxtj-lock,html.mxtj-lock body{overflow:hidden!important}'
	. '@media(min-width:980px){.mxtj-grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:16px;align-items:start}.mxtj-rd,.mxtj-rd.on{order:0;margin:0;display:flex;flex-direction:column;position:sticky;inset:auto;top:12px;z-index:auto;max-height:calc(100vh - 24px);min-height:300px;border:2px solid #cfc3f5;border-radius:18px;background:#fff;overflow:hidden}.mxtj .mxtj-x{display:none!important}}'
	. '</style>';
}

function mxtj_js() {
	return <<<'JSX'
(function(){
var root=document.getElementById("mxtj");if(!root)return;
var C={u:root.getAttribute("data-u"),n:root.getAttribute("data-n")};
function $(s){return root.querySelector(s)}
var q=$("#mxtj-q"),list=$("#mxtj-list"),more=$("#mxtj-mehr"),info=$("#mxtj-info"),rd=$("#mxtj-rd"),rb=$(".mxtj-rb"),pos=$(".mxtj-pos"),rs=$(".mxtj-rs"),pv=$(".mxtj-pv"),nx=$(".mxtj-nx");
var st={kat:"alle",ans:"karten",off:0,more:+root.getAttribute("data-more")||0,total:+root.getAttribute("data-total")||0,cur:0,req:0,pushed:false,tm:0};
function mob(){return window.matchMedia&&window.matchMedia("(max-width:979px)").matches}
function val(i){var e=$(i);return e?e.value:""}
function post(a,o,cb){var d=new FormData();d.append("action",a);d.append("n",C.n);Object.keys(o).forEach(function(k){d.append(k,o[k])});var hs=0;fetch(C.u,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){hs=r.status;return r.text()}).then(function(t){var j=null;try{j=JSON.parse(t)}catch(e){}if(j&&j.success){cb(j.data)}else{cb(null,t==="-1"||t==="0"||hs===403?"Deine Anmeldung ist abgelaufen. Bitte lade die Seite neu.":"Die Suche hat einen Fehler gemeldet (Nr. "+hs+"). Bitte lade die Seite neu.")}}).catch(function(){cb(null,"Keine Verbindung. Bitte noch einmal versuchen.")})}
function items(){return list.querySelectorAll("[data-id]")}
function aktiv(){return !!(q.value.trim()||st.kat!=="alle"||val("#mxtj-jahr")||val("#mxtj-monat")||val("#mxtj-art")||val("#mxtj-kl")!=="0"&&val("#mxtj-kl")||val("#mxtj-sort")==="alt")}
function params(off){return{q:q.value.trim(),kat:st.kat,jahr:val("#mxtj-jahr"),monat:val("#mxtj-monat"),art:val("#mxtj-art"),kl:val("#mxtj-kl")||0,sort:val("#mxtj-sort"),ans:st.ans,off:off||0}}
function zaehler(c){if(!c)return;root.querySelectorAll(".mxtj-kt button").forEach(function(b){var k=b.getAttribute("data-k"),s=b.querySelector("small");if(s)s.textContent="("+(c[k]||0)+")";b.classList.toggle("nul",!c[k])})}
function infotext(){var t=st.total===1?"1 Eintrag":st.total+" Einträge";if(q.value.trim())t=st.total===1?"1 Treffer":st.total+" Treffer";info.textContent=t;rs.hidden=!aktiv()}
function pfeile(){var a=items(),i=-1;for(var k=0;k<a.length;k++){if(+a[k].getAttribute("data-id")===st.cur){i=k;break}}
pos.textContent=i>=0?(i+1)+" von "+st.total:"";pv.disabled=i<=0;nx.disabled=i<0||(i>=a.length-1&&!st.more)}
function load(app,cb){var my=++st.req,p=params(app?st.off:0);if(!app)list.classList.add("ld");
post("mxtj_suche",p,function(d,er){if(my!==st.req)return;list.classList.remove("ld");if(!d){info.textContent=er||"Verbindung unterbrochen. Bitte noch einmal versuchen.";return}
list.classList.toggle("k",st.ans==="karten");
if(app){list.insertAdjacentHTML("beforeend",d.html);st.off+=d.n}else{list.innerHTML=d.html||'<div class="mxtj-leer">Nichts gefunden. Versuche ein anderes Wort oder setze die Filter zurück.</div>';st.off=d.n}
st.total=d.total;st.more=d.more;more.hidden=!d.more;zaehler(d.cnt);infotext();
if(!app){var a=items(),ok=false;for(var k=0;k<a.length;k++){if(+a[k].getAttribute("data-id")===st.cur){a[k].classList.add("on");ok=true}}
if(ok&&!mob()){oeffnen(st.cur,true)}if(!ok){st.cur=0;if(!mob()&&a.length){oeffnen(+a[0].getAttribute("data-id"),true)}else if(!a.length){rb.innerHTML='<div class="mxtj-hint">Hier erscheint der Traum, den du links auswählst.</div>';if(mob())schliessen(true)}}}
pfeile();if(cb)cb()})}
function markieren(el){var w=q.value.trim().split(/\s+/).filter(Boolean).slice(0,6);if(!w.length||!el)return;var re=new RegExp("("+w.map(function(x){return x.replace(/[.*+?^${}()|[\]\\]/g,"\\$&")}).sort(function(a,b){return b.length-a.length}).join("|")+")","gi");var tw=document.createTreeWalker(el,NodeFilter.SHOW_TEXT,null),n,L=[];while((n=tw.nextNode())){re.lastIndex=0;if(re.test(n.nodeValue))L.push(n)}
L.forEach(function(n){var f=document.createDocumentFragment(),s=n.nodeValue,m,i=0;re.lastIndex=0;while((m=re.exec(s))){if(m.index>i)f.appendChild(document.createTextNode(s.slice(i,m.index)));var k=document.createElement("mark");k.textContent=m[0];f.appendChild(k);i=m.index+m[0].length;if(!m[0].length)re.lastIndex++}if(i<s.length)f.appendChild(document.createTextNode(s.slice(i)));n.parentNode.replaceChild(f,n)})}
function oeffnen(id,still){st.cur=id;var a=items(),el=null;a.forEach(function(x){var on=+x.getAttribute("data-id")===id;x.classList.toggle("on",on);if(on)el=x});
if(el){var d=el.closest("details");while(d){d.open=true;d=d.parentElement&&d.parentElement.closest("details")}if(!still&&!mob()&&el.scrollIntoView){try{el.scrollIntoView({block:"nearest"})}catch(e){}}}
if(mob()&&!rd.classList.contains("on")){rd.classList.add("on");var gr=rd.parentNode,y=gr.getBoundingClientRect().top+(window.pageYOffset||0)-90;try{window.scrollTo({top:Math.max(0,y),behavior:"smooth"})}catch(e){window.scrollTo(0,Math.max(0,y))}try{history.pushState({mxtj:1},"");st.pushed=true}catch(e){}}
rb.innerHTML='<div class="mxtj-hint">Lädt …</div>';pfeile();
post("mxtj_leser",{id:id},function(d){if(st.cur!==id)return;rb.innerHTML=d&&d.html?d.html:'<div class="mxtj-hint">Konnte nicht geladen werden.</div>';markieren(rb);rb.scrollTop=0})}
function schliessen(leise){rd.classList.remove("on");document.documentElement.classList.remove("mxtj-lock");if(mob()){st.cur=0;items().forEach(function(x){x.classList.remove("on")})}
if(st.pushed&&!leise){st.pushed=false;try{history.back()}catch(e){}}else st.pushed=false}
function gehe(r){var a=items(),i=-1;for(var k=0;k<a.length;k++){if(+a[k].getAttribute("data-id")===st.cur){i=k;break}}if(i<0)return;
var j=i+r;if(j<0)return;if(j>=a.length){if(st.more&&r>0){load(true,function(){var b=items();if(i+1<b.length)oeffnen(+b[i+1].getAttribute("data-id"))})}return}oeffnen(+a[j].getAttribute("data-id"))}
root.addEventListener("click",function(e){var t=e.target;
var c=t.closest&&t.closest("[data-id]");if(c&&list.contains(c)){oeffnen(+c.getAttribute("data-id"));return}
var k=t.closest&&t.closest(".mxtj-kt button");if(k){st.kat=k.getAttribute("data-k");root.querySelectorAll(".mxtj-kt button").forEach(function(b){b.classList.toggle("on",b===k)});load(false);return}
var m=t.closest&&t.closest(".mxtj-ans button");if(m){st.ans=m.getAttribute("data-a");root.querySelectorAll(".mxtj-ans button").forEach(function(b){b.classList.toggle("on",b===m)});load(false);return}
if(t.closest&&t.closest("#mxtj-mehr button")){load(true);return}
if(t.closest&&t.closest(".mxtj-x")){schliessen();return}
if(t.closest&&t.closest(".mxtj-pv")){gehe(-1);return}
if(t.closest&&t.closest(".mxtj-nx")){gehe(1);return}
if(t.closest&&t.closest(".mxtj-rs")){q.value="";st.kat="alle";["#mxtj-jahr","#mxtj-monat","#mxtj-art"].forEach(function(s){$(s).value=""});$("#mxtj-kl").value="0";$("#mxtj-sort").value="neu";root.querySelectorAll(".mxtj-kt button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-k")==="alle")});load(false)}});
q.addEventListener("input",function(){clearTimeout(st.tm);st.tm=setTimeout(function(){load(false)},280)});
q.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();clearTimeout(st.tm);load(false);q.blur()}});
root.querySelectorAll(".mxtj-fl select").forEach(function(s){s.addEventListener("change",function(){load(false)})});
window.mxtjC={close:schliessen,go:gehe,offen:function(){return rd.classList.contains("on")},pop:function(){st.pushed=false;schliessen(true)},ok:function(){return document.getElementById("mxtj")===root}};
if(!window.mxtjL){window.mxtjL=1;
document.addEventListener("keydown",function(e){var c=window.mxtjC;if(!c||!c.ok()||!c.offen())return;var t=e.target;if(t&&/^(INPUT|SELECT|TEXTAREA)$/.test(t.tagName))return;if(e.key==="Escape")c.close();else if(e.key==="ArrowLeft")c.go(-1);else if(e.key==="ArrowRight")c.go(1)});
window.addEventListener("popstate",function(){var c=window.mxtjC;if(c&&c.ok()&&c.offen())c.pop()})}
pfeile();infotext();
if(!mob()){var a0=items();if(a0.length)oeffnen(+a0[0].getAttribute("data-id"),true);else rb.innerHTML='<div class="mxtj-hint">Hier erscheint der Traum, den du links auswählst.</div>'}else rb.innerHTML='';
})();
JSX;
}

function mxtj_panel( $uid ) {
	global $wpdb; $t = mxtr_t( 'seq' ); $uid = (int) $uid;
	$sec = function ( $inner ) { return '<section class="mxbo-sec s-lst"><div class="sh">📖 Alle Träume und Einträge</div><div class="sb">' . $inner . '</div></section>'; };
	$gesamt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id=%d", $uid ) );
	if ( ! $gesamt ) { return mxtj_css() . $sec( '<p class="mxk-small" style="margin:0 0 10px">Hier erscheinen deine Träume, sobald du etwas eingetragen hast. Dann kannst du sie durchsuchen, filtern und lesen.</p>' ); }
	$p = mxtj_params( array() ); $a = mxtj_antwort( $uid, $p ); $c = $a['cnt'];
	$jo = '<option value="">Alle Jahre</option>'; foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT YEAR(tag) AS y, COUNT(*) AS c FROM $t WHERE user_id=%d GROUP BY y ORDER BY y DESC", $uid ) ) as $y ) { $jo .= '<option value="' . (int) $y->y . '">' . (int) $y->y . ' (' . (int) $y->c . ')</option>'; }
	$mo = '<option value="">Alle Monate</option>'; for ( $i = 1; $i <= 12; $i++ ) { $mo .= '<option value="' . $i . '">' . esc_html( wp_date( 'F', strtotime( '2026-' . sprintf( '%02d', $i ) . '-15 12:00:00' ) ) ) . '</option>'; }
	$ao = '<option value="">Alle Arten</option>'; foreach ( mxtr_arten() as $k => $l ) { $ao .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }
	$ko = '<option value="0">Jede Klarheit</option>'; for ( $i = 2; $i <= 5; $i++ ) { $ko .= '<option value="' . $i . '">Klarheit ab ' . $i . '</option>'; }
	$kat = array( 'alle' => 'Alle', 'nacht' => '🌙 Nacht', 'mittag' => '☀️ Mittagsschlaf', 'hypno' => '🌀 Hypnagog' ); $kb = '';
	foreach ( $kat as $k => $l ) { $kb .= '<button type="button" class="' . ( 'alle' === $k ? 'on' : '' ) . ( empty( $c[ $k ] ) ? ' nul' : '' ) . '" data-k="' . $k . '">' . $l . '<small>(' . (int) ( $c[ $k ] ?? 0 ) . ')</small></button>'; }
	$such = function_exists( 'mxfv_karte' ) && function_exists( 'mxfv_kachel_link' ) ? '<p style="margin:0 0 12px"><a class="mxk-btn" data-mxfv="1" data-mxfv-b="tr" href="' . esc_url( mxfv_kachel_link() ) . '">🔎 Intelligent suchen: Person, Gefühl, Zeitraum oder eine Frage an die KI</a></p>' . mxfv_karte() : '';
	$h = $such . '<div id="mxtj" class="mxtj" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxtj' ) ) . '" data-more="' . ( $a['more'] ? 1 : 0 ) . '" data-total="' . (int) $a['total'] . '">'
		. '<div class="mxtj-s"><span aria-hidden="true">🔍</span><input type="search" id="mxtj-q" placeholder="Im Traumjournal suchen …" autocomplete="off" maxlength="80" aria-label="Im Traumjournal suchen"></div>'
		. '<div class="mxtj-kt" role="group" aria-label="Art des Eintrags">' . $kb . '</div>'
		. '<div class="mxtj-fl"><select id="mxtj-jahr" aria-label="Jahr">' . $jo . '</select><select id="mxtj-monat" aria-label="Monat">' . $mo . '</select><select id="mxtj-art" aria-label="Art">' . $ao . '</select><select id="mxtj-kl" aria-label="Klarheit">' . $ko . '</select><select id="mxtj-sort" aria-label="Sortierung"><option value="neu">Neueste zuerst</option><option value="alt">Älteste zuerst</option></select></div>'
		. '<div class="mxtj-zl"><span class="mxtj-info" id="mxtj-info">' . (int) $a['total'] . ' Einträge</span><button type="button" class="mxtj-rs" hidden>✕ Zurücksetzen</button><span class="mxtj-ans" role="group" aria-label="Ansicht"><button type="button" class="on" data-a="karten">Karten</button><button type="button" data-a="liste">Liste</button></span></div>'
		. '<div class="mxtj-grid"><div class="mxtj-res"><div id="mxtj-list" class="mxtj-cards k">' . $a['html'] . '</div><div class="mxtj-mehr" id="mxtj-mehr"' . ( $a['more'] ? '' : ' hidden' ) . '><button type="button" class="mxk-btn mxk-btn2">Mehr laden</button></div></div>'
		. '<aside id="mxtj-rd" class="mxtj-rd" aria-label="Traum lesen"><div class="mxtj-rh"><button type="button" class="mxtj-x">← Zurück</button><span class="mxtj-pos"></span><span><button type="button" class="mxtj-pv" aria-label="Vorheriger Traum">‹</button> <button type="button" class="mxtj-nx" aria-label="Nächster Traum">›</button></span></div><div class="mxtj-rb"></div></aside></div>'
		. '</div><script>' . mxtj_js() . '</script>';
	return mxtj_css() . $sec( $h );
}
