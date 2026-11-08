<?php
/**
 * Matrixxer Core: Erlebnisse ändern, löschen und mit der Community teilen (Präfix mxer_).
 * Einträge im Beobachter (Reality Switch, Traumzeichen, Aspektwechsel) lassen sich ändern.
 * Brüche und Sprünge lassen sich teilen: als Beitrag im Austausch (Antworten und Likes dort) und im Bereich
 * "Wer hat was erlebt" im Beobachter, unterteilt in die drei Arten. Mit Vornamen oder anonym.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxer_t( $n ) { global $wpdb; return $wpdb->prefix . 'mxer_' . $n; }
add_action( 'init', function () {
	if ( get_option( 'mxer_db' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . mxer_t( 'teil' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		eid varchar(16) NOT NULL,
		k char(1) NOT NULL,
		post_id bigint(20) unsigned NOT NULL,
		anon tinyint(1) NOT NULL DEFAULT 0,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY post (post_id),
		KEY user_eid (user_id,eid)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . mxer_t( 'kenne' ) . " (
		post_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		PRIMARY KEY  (post_id,user_id)
	) $c;" );
	update_option( 'mxer_db', '1', false );
} );

add_action( 'init', function () {
	if ( get_option( 'mxer_mig2' ) !== '1' && get_option( 'mxer_mig1' ) === '1' && function_exists( 'mxax_t' ) ) { global $wpdb; $wpdb->query( 'UPDATE ' . mxax_t( 'post' ) . ' SET thema=\'erlebt\' WHERE thema=\'sprung\'' ); update_option( 'mxer_mig2', '1', false ); }
	if ( get_option( 'mxer_mig1' ) === '1' || get_option( 'mxer_db' ) !== '1' || ! function_exists( 'mxax_t' ) ) { return; }
	global $wpdb; $wpdb->query( 'UPDATE ' . mxax_t( 'post' ) . ' SET thema=\'erlebt\' WHERE id IN (SELECT post_id FROM ' . mxer_t( 'teil' ) . ')' );
	update_option( 'mxer_mig1', '1', false );
}, 20 );
function mxer_ok() { return function_exists( 'mxbo_alle' ) && function_exists( 'mxax_t' ); }
function mxer_arten3() { return array( 's', 't' ); }

// Austausch: anonyme Beiträge
function mxer_anon_ids() {
	static $m = null; if ( null !== $m ) { return $m; } global $wpdb; $m = array();
	foreach ( (array) $wpdb->get_col( 'SELECT post_id FROM ' . mxer_t( 'teil' ) . ' WHERE anon=1' ) as $id ) { $m[ (int) $id ] = true; }
	return $m;
}
function mxer_ist_anon( $post_id ) { return isset( mxer_anon_ids()[ (int) $post_id ] ); }

// ---------------------------------------------------------------------------
// Knöpfe und Formulare an jedem Eintrag
// ---------------------------------------------------------------------------
function mxer_eintrag( $uid, $id ) { foreach ( mxbo_alle( $uid ) as $x ) { if ( ( $x['id'] ?? '' ) === $id ) { return $x; } } return null; }
function mxer_teil_zeile( $uid, $eid ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxer_t( 'teil' ) . ' WHERE user_id=%d AND eid=%s ORDER BY id DESC LIMIT 1', $uid, $eid ) ); }

function mxer_text_vorschlag( $x ) {
	$a = mxbo_arten()[ $x['k'] ] ?? array( '•', '' ); $kopf = $a[0] . ' ' . $a[1] . ( '' !== (string) $x['w'] ? ': ' . $x['w'] : '' );
	return $kopf . ( '' !== (string) $x['t'] ? "\n" . $x['t'] : '' );
}

// Zuordnung eines eigenen Aspektnamens zu einem Standardaspekt (nie für den Beobachter)
function mxer_oa_feld( $uid, $w ) {
	if ( ! function_exists( 'mxbo_aspekte' ) ) { return ''; }
	$cur = ''; foreach ( (array) get_user_meta( $uid, 'mxoa_map', true ) as $kk => $vv ) { if ( mb_strtolower( trim( (string) $kk ) ) === mb_strtolower( trim( $w ) ) ) { $cur = (string) $vv; } }
	$o = '<option value="">Standardaspekt (freiwillig)</option>'; foreach ( mxbo_aspekte() as $a ) { $o .= '<option value="' . esc_attr( $a ) . '"' . selected( $a, $cur, false ) . '>' . esc_html( $a ) . '</option>'; }
	return '<div class="mxer-oa"><label>Gehört zu Standardaspekt<select data-f="oa">' . $o . '</select></label><p><button type="button" class="mxer-b" data-a="oavor">✨ KI-Vorschlag holen</button> <small class="mxer-oam"></small></p></div>';
}
function mxer_btns( $x ) {
	if ( ! mxer_ok() || empty( $x['id'] ) ) { return ''; }
	$uid = get_current_user_id(); $id = esc_attr( $x['id'] ); $k = $x['k']; $arten = mxbo_arten();
	$teilbar = in_array( $k, mxer_arten3(), true ); $z = $teilbar ? mxer_teil_zeile( $uid, $x['id'] ) : null; $aktiv = $z && mxer_post_lebt( (int) $z->post_id );
	$b = '<span class="mxer-bt"><button type="button" class="mxer-ed" data-id="' . $id . '" aria-label="Eintrag ändern" title="Ändern">✎</button>';
	if ( $teilbar ) { $b .= '<button type="button" class="mxer-sh' . ( $aktiv ? ' on' : '' ) . '" data-id="' . $id . '" aria-label="Mit der Community teilen" title="' . ( $aktiv ? 'Geteilt' : 'Teilen' ) . '">🌍</button>'; }
	$b .= '</span>';
	// Ändern-Formular
	$ts = (int) $x['ts']; $arts = in_array( $k, mxer_arten3(), true ) ? mxer_arten3() : array( $k );
	$f = '<div class="mxer-f mxer-fe" hidden data-id="' . $id . '"><label>Art<select data-f="k"' . ( count( $arts ) < 2 ? ' disabled' : '' ) . '>';
	foreach ( $arts as $kk ) { $f .= '<option value="' . $kk . '"' . selected( $kk, $k, false ) . '>' . esc_html( $arten[ $kk ][0] . ' ' . $arten[ $kk ][1] ) . '</option>'; }
	$f .= '</select></label><label>Datum<input type="date" data-f="d" value="' . esc_attr( wp_date( 'Y-m-d', $ts ) ) . '" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"></label><label>Uhrzeit<input type="time" data-f="z" value="' . esc_attr( wp_date( 'H:i', $ts ) ) . '"></label>'
		. '<label>' . ( 'a' === $k ? 'Aspekt' : 'Was war es?' ) . '<input type="text" data-f="w" maxlength="200" value="' . esc_attr( (string) $x['w'] ) . '"></label>'
		. ( 'a' === $k ? mxer_oa_feld( $uid, (string) $x['w'] ) : '' )
		. '<label>Was genau war los?<textarea data-f="t" maxlength="1000" rows="3">' . esc_textarea( (string) $x['t'] ) . '</textarea></label>'
		. '<p><button type="button" class="mxer-b ok" data-a="save">Speichern</button> <button type="button" class="mxer-b" data-a="cancel">Abbrechen</button> <button type="button" class="mxer-b del" data-a="del">Löschen</button></p></div>';
	// Teilen-Formular
	if ( $teilbar ) {
		if ( $aktiv ) {
			$f .= '<div class="mxer-f mxer-fs" hidden data-id="' . $id . '"><p>✅ Dieser Eintrag ist mit der Community geteilt' . ( $z->anon ? ' (anonym)' : '' ) . '. <a href="' . esc_url( mxax_url( array( 'thema' => 'erlebt' ) ) . '#p' . (int) $z->post_id ) . '">Im Austausch ansehen</a></p><p><button type="button" class="mxer-b del" data-a="zurueck">Nicht mehr teilen</button> <button type="button" class="mxer-b" data-a="cancel">Schließen</button></p></div>';
		} else {
			$nm = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '';
			$f .= '<div class="mxer-f mxer-fs" hidden data-id="' . $id . '"><p class="mxer-q"><b>Mit der Community teilen</b><br>Dein Text erscheint im Austausch und im Bereich „Wer hat was erlebt“. Andere können antworten und liken. Du kannst ihn ändern.</p>'
				. '<textarea data-f="text" maxlength="2000" rows="5">' . esc_textarea( mxer_text_vorschlag( $x ) ) . '</textarea>'
				. '<p class="mxer-r"><label><input type="radio" name="mxer-n-' . $id . '" data-f="anon" value="0"' . ( ( function_exists( 'mxse_anon_std' ) && mxse_anon_std() ) ? '' : ' checked' ) . '> Mit meinem Vornamen' . ( $nm ? ' (' . esc_html( $nm ) . ')' : '' ) . '</label><label><input type="radio" name="mxer-n-' . $id . '" data-f="anon" value="1"' . ( ( function_exists( 'mxse_anon_std' ) && mxse_anon_std() ) ? ' checked' : '' ) . '> Anonym</label></p>'
				. '<p><button type="button" class="mxer-b ok" data-a="teilen">Teilen</button> <button type="button" class="mxer-b" data-a="cancel">Abbrechen</button></p></div>';
		}
	}
	return array( $b, $f );
}

function mxer_css_js() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	$dlg = function_exists( 'mxbo_dialog' ) ? mxbo_dialog() : '';
	$css = '<style>.mxer-bt{flex:none;display:inline-flex;gap:4px;margin-right:4px}.mxer-bt button{width:34px;min-height:34px;border:0;border-radius:10px;background:#ece9f6;color:#4b2fd0;font-size:16px;cursor:pointer;padding:0;box-shadow:none}.mxer-bt .mxer-sh.on{background:#d8f0dc}'
		. '.mxer-f{flex-basis:100%;width:100%;margin:6px 0 4px;padding:12px;border-radius:14px;background:#f5f3fb;border:1px solid #ddd5f6;color:#14112b}.mxer-f[hidden]{display:none}.mxer-f label{display:block;margin:0 0 8px;font-size:14px;font-weight:700;color:#14112b}.mxer-f input[type=text],.mxer-f input[type=date],.mxer-f input[type=time],.mxer-f select,.mxer-f textarea{display:block;width:100%;box-sizing:border-box;margin:3px 0 0;padding:9px 10px;border:1px solid #cfc6f0;border-radius:10px;background:#fff;color:#14112b;font:inherit;font-size:16px;font-weight:400}'
		. '.mxer-oa p{margin:0 0 8px}.mxer-oa small{font-weight:400;color:#5a567a}.mxer-r label{display:flex;gap:8px;align-items:center;font-weight:400;margin:4px 0}.mxer-r input{width:auto!important;margin:0!important}.mxer-q{font-size:14px;margin:0 0 8px}'
		. '.mxer-b{border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px;cursor:pointer;box-shadow:none}.mxer-b.ok{background:#7c4dff;color:#fff;border-color:#7c4dff}.mxer-b.del{color:#a62523;border-color:#e0b0b0}'
		. '.mxbo-liste li{flex-wrap:wrap}.mxer-grp{margin:0 0 8px}.mxer-grp>details{margin:0 0 8px;background:#fff;border:1px solid #ddd5f6;border-radius:14px}.mxer-grp details details{border-color:#e6e0fa;margin:0 8px 8px}.mxer-grp summary{cursor:pointer;padding:11px 14px;font-weight:700;list-style:none;color:#14112b}.mxer-grp summary::-webkit-details-marker{display:none}.mxer-grp summary small{font-weight:400;opacity:.7;margin-left:4px}.mxer-grp .mxbo-liste{padding:0 12px}'
		. '.mxer-tk{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px}.mxer-tk button{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:84px;padding:10px 4px;border-radius:16px;border:2px solid #cfc3f5;background:#fff;color:#14112b;font-weight:700;font-size:12.5px;line-height:1.2;cursor:pointer;box-shadow:none;overflow-wrap:anywhere;hyphens:auto}.mxer-tk button i{font-style:normal;font-size:24px;line-height:1}.mxer-tk button small{font-weight:400;opacity:.75}.mxer-tk button.on{background:#5b34d1;border-color:#5b34d1;color:#fff}.mxer-tk .mxlk-neu,.mxer-nb{position:absolute;top:-7px;right:-4px;padding:1px 8px;border-radius:999px;background:#d03a38;color:#fff;font-size:11.5px;font-weight:800}'
		. '.mxer-pn{display:none}.mxer-pn.on{display:block}.mxer-k{background:#fff;border:1px solid #ddd5f6;border-radius:16px;padding:12px 14px;margin:0 0 10px;color:#14112b}.mxer-k.neu{border-left:5px solid #d03a38}.mxer-k .m{font-size:13.5px;color:#5a567a;margin:0 0 4px}.mxer-k .m b{color:#14112b}.mxer-k p{margin:0 0 8px;overflow-wrap:anywhere}.mxer-k .a{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.mxer-kn{border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;border-radius:999px;padding:6px 12px;font-weight:700;font-size:14px;cursor:pointer;box-shadow:none}.mxer-kn.on{background:#efe9ff;border-color:#7c4dff}.mxer-k .a a{font-size:14px}</style>';
	$js = <<<'JS'
<script>(function(){if(window.mxerJ)return;window.mxerJ=1;var U=__U__,N=__N__;
function ax(f,cb){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("action","mxer");x.append("_ajax_nonce",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{mxDlg.msg(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.")}}).catch(function(){mxDlg.msg("Keine Verbindung. Bitte versuche es gleich noch einmal.")})}
function V(box,f){var e=box.querySelector("[data-f="+f+"]");return e?e.value:""}
function put(id,h){var el=document.getElementById(id);if(el&&h!==undefined)el.innerHTML=h}
function fresh(d){if(d&&d.hi!==undefined){put("mxbo-heute-a",d.ha);put("mxbo-heute-s",d.hs);put("mxer-hist-s",d.hi);put("mxbo-aus-a",d.aa);put("mxbo-aus-s",d.as);put("mxbo-hk",d.hk);put("mxbo-vl-a",d.vl)}else{location.reload()}}
document.addEventListener("click",function(e){
var t=e.target.closest&&e.target.closest(".mxer-ed,.mxer-sh");
if(t){e.preventDefault();var li=t.closest("li"),id=t.getAttribute("data-id"),want=t.classList.contains("mxer-ed")?"mxer-fe":"mxer-fs";li.querySelectorAll(".mxer-f").forEach(function(f){var on=f.classList.contains(want)&&f.getAttribute("data-id")===id;f.hidden=on?!f.hidden:true});return}
var b=e.target.closest&&e.target.closest(".mxer-b[data-a]");
if(b){e.preventDefault();var box=b.closest(".mxer-f"),id2=box.getAttribute("data-id"),a=b.getAttribute("data-a");
if(a==="cancel"){box.hidden=true}
else if(a==="save"){b.disabled=true;ax({do:"edit",id:id2,k:V(box,"k"),d:V(box,"d"),z:V(box,"z"),w:V(box,"w"),oa:V(box,"oa"),t:V(box,"t")},fresh);setTimeout(function(){b.disabled=false},4000)}
else if(a==="oavor"){var wv=V(box,"w").trim(),mm=box.querySelector(".mxer-oam");if(!wv){mm.textContent="Schreib zuerst den Aspekt-Namen hinein.";return}b.disabled=true;mm.textContent="Einen Moment …";ax({do:"oavor",id:id2,w:wv},function(d){b.disabled=false;var se=box.querySelector("[data-f=oa]");if(d.oa&&se){se.value=d.oa;mm.textContent="Vorschlag: "+d.oa+". Mit Speichern übernehmen."}else{mm.textContent=d.msg||"Dazu passt keiner der Standardaspekte eindeutig."}});setTimeout(function(){b.disabled=false},20000)}
else if(a==="del"){mxDlg.ask("Diesen Eintrag löschen?","Löschen",function(){ax({do:"del",id:id2},fresh)})}
else if(a==="teilen"){var an=box.querySelector("[data-f=anon]:checked");b.disabled=true;ax({do:"teilen",id:id2,text:V(box,"text"),anon:an?an.value:"0"},fresh);setTimeout(function(){b.disabled=false},4000)}
else if(a==="zurueck"){mxDlg.ask("Den Beitrag im Austausch entfernen? Dein Eintrag bleibt erhalten.","Entfernen",function(){ax({do:"zurueck",id:id2},fresh)})}
return}
var tk=e.target.closest&&e.target.closest(".mxer-tk button[data-k]");
if(tk){var w=tk.closest(".mxer-wrap"),k=tk.getAttribute("data-k");w.querySelectorAll(".mxer-tk button").forEach(function(x){x.classList.toggle("on",x===tk)});w.querySelectorAll(".mxer-pn").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-k")===k)});var nb=tk.querySelector(".mxer-nb");if(nb){nb.remove();ax({do:"seen",k:k},function(){})}return}
var kn=e.target.closest&&e.target.closest(".mxer-kn");
if(kn&&!kn.disabled){kn.disabled=true;ax({do:"kenne",id:kn.getAttribute("data-p")},function(d){kn.disabled=false;kn.classList.toggle("on",!!d.on);kn.querySelector("em").textContent=d.n})}
});})();</script>
JS;
	return $dlg . $css . str_replace( array( '__U__', '__N__' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxer' ) ) ), $js );
}

// ---------------------------------------------------------------------------
// Server: ändern, löschen, teilen, zurückziehen, Kenne ich, gesehen
// ---------------------------------------------------------------------------
function mxer_post_lebt( $post_id ) { global $wpdb; return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', $post_id ) ); }
// Teilt einen Eintrag. Gibt die Beitrags-ID zurück oder einen Fehlertext.
function mxer_teilen( $uid, $id, $text, $anon ) {
	global $wpdb; $x = mxer_eintrag( $uid, $id ); if ( ! $x ) { return 'Eintrag nicht gefunden.'; }
	$k = $x['k']; if ( ! in_array( $k, mxer_arten3(), true ) ) { return 'Dieser Eintrag lässt sich nicht teilen.'; }
	$z = mxer_teil_zeile( $uid, $id ); if ( $z && mxer_post_lebt( (int) $z->post_id ) ) { return 'Der Eintrag ist schon geteilt.'; }
	$t = '' !== trim( (string) $text ) ? trim( (string) $text ) : mxer_text_vorschlag( $x ); if ( '' === $t ) { return 'Bitte schreibe zuerst etwas.'; }
	if ( function_exists( 'mxco_limit' ) && ! mxco_limit( $uid, 20 ) ) { return 'Das waren gerade sehr viele Beiträge. Bitte versuche es später noch einmal.'; }
	$wpdb->insert( mxax_t( 'post' ), array( 'user_id' => $uid, 'thema' => 'erlebt', 'text' => $t, 'datum' => current_time( 'mysql' ) ) ); $pid = (int) $wpdb->insert_id;
	$wpdb->insert( mxer_t( 'teil' ), array( 'user_id' => $uid, 'eid' => $id, 'k' => $k, 'post_id' => $pid, 'anon' => $anon ? 1 : 0, 'datum' => current_time( 'mysql' ) ) );
	return $pid;
}
// Felder beim Eintragen: Wann war es? Gleich teilen?
function mxer_eintrag_felder( $uid ) {
	if ( ! mxer_ok() ) { return ''; }
	$nm = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : ''; $anon = function_exists( 'mxse_anon_std' ) && mxse_anon_std();
	return mxer_css_js() . '<div class="mxbo-opt">'
		. '<details class="mxbo-wann"><summary>🕐 Wann war es? <em id="mxbo-wann-t">jetzt</em></summary><div class="mxbo-wr"><input type="date" id="mxbo-wann-d" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" aria-label="Datum"><input type="time" id="mxbo-wann-z" aria-label="Uhrzeit"></div></details>'
		. '<label class="mxbo-share"><input type="checkbox" id="mxbo-teil-c" onchange="document.getElementById(\'mxbo-teil-b\').hidden=!this.checked"><span>🌍 Gleich mit der Community teilen</span></label>'
		. '<div id="mxbo-teil-b" class="mxer-r" hidden><label><input type="radio" name="mxbo-teil-n" value="0"' . ( $anon ? '' : ' checked' ) . '> Mit meinem Vornamen' . ( $nm ? ' (' . esc_html( $nm ) . ')' : '' ) . '</label><label><input type="radio" name="mxbo-teil-n" value="1"' . ( $anon ? ' checked' : '' ) . '> Anonym</label></div></div>';
}
add_action( 'wp_ajax_mxer', function () {
	check_ajax_referer( 'mxer' ); global $wpdb; $uid = get_current_user_id(); if ( ! $uid || ! mxer_ok() ) { wp_send_json_error(); }
	$do = sanitize_key( $_POST['do'] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) );
	$S = function ( $k, $n, $area = false ) { $v = wp_unslash( $_POST[ $k ] ?? '' ); $v = $area ? sanitize_textarea_field( $v ) : sanitize_text_field( $v ); return mb_substr( trim( $v ), 0, $n ); };
	if ( 'seen' === $do ) {
		$k = sanitize_key( $_POST['k'] ?? '' ); if ( in_array( $k, mxer_arten3(), true ) ) { $s = get_user_meta( $uid, 'mxer_seen', true ); $s = is_array( $s ) ? $s : array(); $s[ $k ] = current_time( 'mysql' ); update_user_meta( $uid, 'mxer_seen', $s ); }
		wp_send_json_success();
	}
	if ( 'kenne' === $do ) {
		$pid = (int) ( $_POST['id'] ?? 0 ); $own = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', $pid ) );
		$ist = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxer_t( 'teil' ) . ' WHERE post_id=%d', $pid ) );
		if ( ! $own || ! $ist || $own === $uid ) { wp_send_json_error( 'Das geht hier nicht.' ); }
		$hat = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxer_t( 'kenne' ) . ' WHERE post_id=%d AND user_id=%d', $pid, $uid ) );
		if ( $hat ) { $wpdb->delete( mxer_t( 'kenne' ), array( 'post_id' => $pid, 'user_id' => $uid ) ); } else { $wpdb->insert( mxer_t( 'kenne' ), array( 'post_id' => $pid, 'user_id' => $uid ) ); }
		wp_send_json_success( array( 'on' => ! $hat, 'n' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxer_t( 'kenne' ) . ' WHERE post_id=%d', $pid ) ) ) );
	}
	if ( 'oavor' === $do ) { $_POST['name'] = $_POST['w'] ?? ''; mxbo_oavor_los( $uid ); }
	$e = mxbo_alle( $uid ); $i = null; foreach ( $e as $n => $x ) { if ( ( $x['id'] ?? '' ) === $id && '' !== $id ) { $i = $n; } }
	if ( null === $i ) { wp_send_json_error( 'Eintrag nicht gefunden.' ); }
	if ( 'edit' === $do ) {
		$k = sanitize_key( $_POST['k'] ?? '' ); $alt = $e[ $i ]['k'];
		if ( in_array( $alt, mxer_arten3(), true ) ) { if ( ! in_array( $k, mxer_arten3(), true ) ) { $k = $alt; } } else { $k = $alt; }
		$d = $S( 'd', 10 ); $z = $S( 'z', 5 ); $ts = (int) $e[ $i ]['ts'];
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) { if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $z ) ) { $z = '12:00'; } try { $n = ( new DateTime( $d . ' ' . $z . ':00', wp_timezone() ) )->getTimestamp(); if ( $n <= time() + 60 && $n > time() - 1200 * DAY_IN_SECONDS ) { $ts = $n; } } catch ( Exception $x ) {} }
		$e[ $i ]['k'] = $k; $e[ $i ]['ts'] = $ts; $e[ $i ]['w'] = $S( 'w', 200 ); $e[ $i ]['t'] = $S( 't', 1000, true ); mxbo_speichern( $uid, $e );
		if ( 'a' === $e[ $i ]['k'] && function_exists( 'mxbo_aspekte' ) ) {
			$w2 = (string) $e[ $i ]['w']; $oa = $S( 'oa', 80 ); $mm = get_user_meta( $uid, 'mxoa_map', true ); $mm = is_array( $mm ) ? $mm : array();
			if ( '' !== $w2 && ! in_array( $w2, mxbo_aspekte(), true ) && false === mb_stripos( $w2, 'beobachter' ) && false === mb_stripos( $w2, 'wahres selbst' ) ) {
				if ( in_array( $oa, mxbo_aspekte(), true ) ) { $mm[ $w2 ] = $oa; update_user_meta( $uid, 'mxoa_map', array_slice( $mm, -300, null, true ) ); }
				elseif ( '' === $oa && isset( $mm[ $w2 ] ) ) { unset( $mm[ $w2 ] ); update_user_meta( $uid, 'mxoa_map', $mm ); }
			}
		}
		wp_send_json_success( mxbo_antwort( $uid ) );
	}
	if ( 'del' === $do ) { array_splice( $e, $i, 1 ); mxbo_speichern( $uid, $e ); wp_send_json_success( mxbo_antwort( $uid ) ); }
	if ( 'teilen' === $do ) {
		$r = mxer_teilen( $uid, $id, $S( 'text', 2000, true ), ! empty( $_POST['anon'] ) && '1' === (string) $_POST['anon'] );
		if ( is_string( $r ) ) { wp_send_json_error( $r ); } wp_send_json_success( array( 'post' => $r ) + mxbo_antwort( $uid ) );
	}
	if ( 'zurueck' === $do ) {
		$z = mxer_teil_zeile( $uid, $id ); if ( $z ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => (int) $z->post_id, 'user_id' => $uid ) ); $wpdb->delete( mxer_t( 'teil' ), array( 'id' => (int) $z->id ) ); }
		wp_send_json_success( mxbo_antwort( $uid ) );
	}
	wp_send_json_error();
} );

// ---------------------------------------------------------------------------
// Verlauf: frühere Tage nach Jahr, Monat und Woche gruppiert, mit Ändern und Teilen (heute steht in der Karte „Heute“)
// ---------------------------------------------------------------------------
function mxer_eintrag_li( $x, $arten ) {
	$a = $arten[ $x['k'] ] ?? array( '•', '' ); $bf = mxer_btns( $x ); $b = is_array( $bf ) ? $bf[0] : ''; $f = is_array( $bf ) ? $bf[1] : '';
	$k = preg_replace( '/[^a-z]/', '', (string) $x['k'] ); $txt = (string) $x['t'];
	return '<li class="mxer-e mxer-k-' . $k . '" data-k="' . esc_attr( $k ) . '"><span class="tx"><span class="mxer-kd">' . $a[0] . ' ' . esc_html( $a[1] ) . '</span><b class="mxer-ti">' . ( '' !== (string) $x['w'] ? esc_html( $x['w'] ) : '' ) . '</b>'
		. '<small>' . esc_html( wp_date( 'H:i', (int) $x['ts'] ) ) . ' Uhr' . ( ! empty( $x['o'] ) ? ' · ' . esc_html( $x['o'] ) : '' ) . '</small>'
		. ( '' !== $txt ? '<span class="mxer-txt" onclick="this.classList.toggle(\'open\')">' . esc_html( $txt ) . '</span>' : '' ) . '</span>' . $b . $f . '</li>';
}
// ---------------------------------------------------------------------------
// Verlauf im Reiter "Reality Switch": kompakte Karten nach Monat, antippen klappt den Eintrag auf (Ändern, Teilen, Löschen)
// ---------------------------------------------------------------------------
function mxer_verlauf_css_js() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	$css = '<style>.mxv-fl{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.mxv-fl button{width:auto;border:1px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:999px;padding:7px 12px;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none;min-height:36px}.mxv-fl button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}.mxv-fl button small{font-weight:400;opacity:.8;margin-left:3px}'
		. '.mxv-q{display:block;width:100%;box-sizing:border-box;margin:0 0 6px;padding:9px 12px;border:1px solid #cfc6f0;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px}'
		. '.mxv-m{display:flex;justify-content:space-between;align-items:baseline;margin:14px 0 6px;padding:0 2px;font-size:15px;font-weight:700;color:#5c4300}.mxv-m small{font-weight:400;color:#7a5a00}'
		. '.mxv-l{list-style:none;margin:0 0 6px;padding:0;display:grid;gap:8px}.mxv-c{background:#fff;border:1px solid #e6d9a8;border-radius:14px;overflow:hidden;color:#14112b}.mxv-c[hidden]{display:none}'
		. '.mxv-top{display:flex;gap:10px;align-items:center;padding:10px 12px;cursor:pointer;min-height:44px}.mxv-ic{flex:none;width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;background:#ece6ff}.mxv-k-t .mxv-ic{background:#fff6cf}'
		. '.mxv-tx{flex:1;min-width:0}.mxv-tx b{display:block;font-size:15px;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxv-tx small{display:block;color:#5a567a;font-size:12.5px;margin-top:1px}.mxv-ch{flex:none;color:#7c4dff;font-size:12px;transition:transform .15s}.mxv-c.open .mxv-ch{transform:rotate(180deg)}'
		. '.mxv-c .mxv-pre{margin:0 12px 10px 56px;padding:0;color:#2c2850;font-size:14px;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}.mxv-c.open .mxv-pre{display:none}'
		. '.mxv-det{display:none;padding:0 12px 12px}.mxv-c.open .mxv-det{display:block}.mxv-c .mxv-full{margin:0 0 8px;padding-left:44px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:15px;line-height:1.45}.mxv-det .mxer-bt{margin:0}'
		. '.mxv-more{display:block;width:100%;margin:6px 0 4px;padding:10px;border:1px dashed #d4bd6a;border-radius:12px;background:transparent;color:#7a5a00;font-weight:700;font-size:14px;cursor:pointer;box-shadow:none}.mxv-more[hidden],.mxv-nix[hidden],.mxv-mo[hidden]{display:none}.mxv-nix{margin:10px 0 4px;color:#5a567a}</style>';
	$js = <<<'JS'
<script>(function(){if(window.mxvJ)return;window.mxvJ=1;
function apply(R){var fb=R.querySelector(".mxv-fl button.on"),f=fb?fb.getAttribute("data-f"):"all",qi=R.querySelector(".mxv-q"),q=qi?qi.value.trim().toLowerCase():"",suche=f!=="all"||q!=="",alle=suche||R.classList.contains("mxv-allx");
R.querySelectorAll(".mxv-c").forEach(function(c){var ok=(f==="all"||c.getAttribute("data-k")===f)&&(q===""||c.textContent.toLowerCase().indexOf(q)>-1);if(ok&&c.classList.contains("mxv-x")&&!alle)ok=false;c.hidden=!ok});
R.querySelectorAll(".mxv-mo").forEach(function(m){var v=false;m.querySelectorAll(".mxv-c").forEach(function(c){if(!c.hidden)v=true});m.hidden=!v});
var mb=R.querySelector(".mxv-more");if(mb)mb.hidden=alle;var nx=R.querySelector(".mxv-nix");if(nx){var an=false;R.querySelectorAll(".mxv-c").forEach(function(c){if(!c.hidden)an=true});nx.hidden=an}}
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var R=t.closest(".mxv-r");if(!R)return;
var b=t.closest(".mxv-fl button");if(b){R.querySelectorAll(".mxv-fl button").forEach(function(x){x.classList.toggle("on",x===b)});apply(R);return}
var m=t.closest(".mxv-more");if(m){R.classList.add("mxv-allx");apply(R);return}
var top=t.closest(".mxv-top");if(top){var c=top.closest(".mxv-c"),o=!c.classList.contains("open");c.classList.toggle("open",o);top.setAttribute("aria-expanded",o?"true":"false")}});
document.addEventListener("input",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxv-q")){var R=t.closest(".mxv-r");if(R)apply(R)}});
document.addEventListener("keydown",function(e){if((e.key==="Enter"||e.key===" ")&&e.target.classList&&e.target.classList.contains("mxv-top")){e.preventDefault();e.target.click()}});
})();</script>
JS;
	return $css . $js;
}
function mxer_verlauf_s( $uid ) {
	$arten = mxbo_arten(); $heute = mxbo_tag( time() ); $ks = array( 's', 't' );
	$alle = array_values( array_filter( mxbo_alle( $uid ), function ( $x ) use ( $ks, $heute ) { return in_array( $x['k'], $ks, true ) && mxbo_tag( $x['ts'] ) !== $heute; } ) );
	usort( $alle, function ( $p, $q ) { return (int) $q['ts'] - (int) $p['ts']; } );
	$kopf = '<section class="mxbo-sec s-verl"><div class="sh">📜 Verlauf</div><div class="sb mxv-r">';
	if ( ! $alle ) { return $kopf . '<p class="mxv-nix">Hier erscheinen deine früheren Einträge, sobald du etwas eingetragen hast.</p></div></section>'; }
	$n = array( 's' => 0, 't' => 0 ); foreach ( $alle as $x ) { $n[ $x['k'] ]++; }
	$h = $kopf . '<div class="mxv-fl"><button type="button" class="on" data-f="all">Alle<small>' . count( $alle ) . '</small></button>';
	foreach ( $ks as $k ) { if ( $n[ $k ] ) { $h .= '<button type="button" data-f="' . $k . '">' . $arten[ $k ][0] . ' ' . esc_html( $arten[ $k ][1] ) . '<small>' . $n[ $k ] . '</small></button>'; } }
	$h .= '</div><input type="search" class="mxv-q" placeholder="Im Verlauf suchen …" aria-label="Im Verlauf suchen">';
	$monate = array(); $i = 0; $sichtbar = 40; $extra = 0;
	foreach ( $alle as $x ) { $monate[ wp_date( 'Y-m', (int) $x['ts'] ) ][] = $x; }
	foreach ( $monate as $m => $items ) {
		$h .= '<div class="mxv-mo"><div class="mxv-m"><span>' . esc_html( wp_date( 'F Y', strtotime( $m . '-15 12:00:00' ) ) ) . '</span><small>' . count( $items ) . '</small></div><ul class="mxv-l">';
		foreach ( $items as $x ) { $x_cls = ++$i > $sichtbar ? ' mxv-x' : ''; if ( $x_cls ) { $extra++; } $h .= mxer_verlauf_karte( $x, $arten, $x_cls ); }
		$h .= '</ul></div>';
	}
	$h .= '<p class="mxv-nix" hidden>Nichts gefunden.</p>';
	if ( $extra ) { $h .= '<button type="button" class="mxv-more">Ältere Einträge anzeigen (' . $extra . ')</button>'; }
	return $h . '</div></section>';
}
function mxer_verlauf_karte( $x, $arten, $extra_cls = '' ) {
	$k = preg_replace( '/[^a-z]/', '', (string) $x['k'] ); $a = $arten[ $k ] ?? array( '•', '' ); $bf = mxer_btns( $x ); $b = is_array( $bf ) ? $bf[0] : ''; $f = is_array( $bf ) ? $bf[1] : '';
	$titel = '' !== trim( (string) $x['w'] ) ? (string) $x['w'] : $a[1]; $txt = trim( (string) $x['t'] ); $ts = (int) $x['ts'];
	$unter = wp_date( 'j.n.', $ts ) . ' · ' . wp_date( 'H:i', $ts ) . ' Uhr' . ( ! empty( $x['o'] ) ? ' · ' . $x['o'] : '' );
	return '<li class="mxv-c mxv-k-' . esc_attr( $k ) . $extra_cls . '" data-k="' . esc_attr( $k ) . '"><div class="mxv-top" role="button" tabindex="0" aria-expanded="false"><span class="mxv-ic">' . $a[0] . '</span><span class="mxv-tx"><b>' . esc_html( $titel ) . '</b><small>' . esc_html( $unter ) . '</small></span><span class="mxv-ch">▼</span></div>'
		. ( '' !== $txt ? '<p class="mxv-pre">' . esc_html( $txt ) . '</p>' : '' )
		. '<div class="mxv-det">' . ( '' !== $txt ? '<p class="mxv-full">' . esc_html( $txt ) . '</p>' : '' ) . $b . $f . '</div></li>';
}

function mxer_historie_html( $uid, $g = 's' ) {
	if ( ! mxer_ok() ) { return ''; }
	if ( 's' === $g ) { return mxer_css_js() . mxer_verlauf_css_js() . '<div class="mxer-hw" id="mxer-hist-s">' . mxer_historie_inner( $uid, 's' ) . '</div>'; }
	$js = '<script>(function(){if(window.mxerFJ)return;window.mxerFJ=1;document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".mxer-fl button"):null;if(!b)return;var R=b.closest(".mxer-hw");if(!R)return;var f=b.getAttribute("data-f");R.querySelectorAll(".mxer-fl button").forEach(function(x){x.classList.toggle("on",x===b)});R.querySelectorAll("li.mxer-e").forEach(function(l){l.style.display=(f==="all"||l.getAttribute("data-k")===f)?"":"none"});R.querySelectorAll("details.mxbo-tg").forEach(function(d){var v=false;d.querySelectorAll("li.mxer-e").forEach(function(l){if(l.style.display!=="none")v=true});d.style.display=v?"":"none";if(v&&f!=="all")d.open=true});R.querySelectorAll("details.mxbo-wk").forEach(function(w){var v=false;w.querySelectorAll("details.mxbo-tg").forEach(function(d){if(d.style.display!=="none")v=true});w.style.display=v?"":"none";if(v&&f!=="all")w.open=true})})})();</script>';
	return mxer_css_js() . ( function_exists( 'mxbo_vl_css' ) ? mxbo_vl_css() : '' ) . '<style>.mxer-fl{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 12px}.mxer-fl button{width:auto;border:1px solid #cfc3f5;background:#fff;color:#2a1670;border-radius:999px;padding:7px 12px;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none}.mxer-fl button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}'
		. 'li.mxer-e{align-items:flex-start}li.mxer-e .mxer-kd{display:inline-block;font-size:12.5px;font-weight:700;padding:2px 9px;border-radius:99px;margin:0 0 3px;background:#eee;color:#333}li.mxer-k-b .mxer-kd{background:#e3edff;color:#1e4fb3}li.mxer-k-r .mxer-kd{background:#fff0d9;color:#a85a00}li.mxer-k-s .mxer-kd{background:#ece6ff;color:#4b2fd0}li.mxer-k-t .mxer-kd{background:#fff6cf;color:#8a6a00}'
		. 'li.mxer-e .mxer-ti{display:block;font-size:16px}li.mxer-e .mxer-txt{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin-top:3px;color:#2c2850;cursor:pointer}li.mxer-e .mxer-txt.open{display:block}</style>'
		. '<div class="mxer-hw" id="mxer-hist-' . esc_attr( $g ) . '">' . mxer_historie_inner( $uid, $g ) . '</div>' . $js;
}
function mxer_historie_inner( $uid, $g = 's' ) {
	if ( ! mxer_ok() ) { return ''; }
	if ( 's' === $g ) { return mxer_verlauf_s( $uid ); }
	$ks = mxbo_gruppen()[ $g ] ?? array(); $arten = mxbo_arten();
	$heute = mxbo_tag( time() );
	$alle = array_values( array_filter( mxbo_alle( $uid ), function ( $x ) use ( $ks, $heute ) { return in_array( $x['k'], $ks, true ) && mxbo_tag( $x['ts'] ) !== $heute; } ) );
	usort( $alle, function ( $p, $q ) { return (int) $q['ts'] - (int) $p['ts']; } );
	$kopf = '<section class="mxbo-sec s-verl"><div class="sh">📜 Verlauf</div><div class="sb">';
	if ( ! $alle ) { return $kopf . '<p class="mxbo-q">Hier erscheinen deine früheren Tage, sobald du etwas eingetragen hast.</p></div></section>'; }
	$tage = array(); foreach ( $alle as $x ) { $tage[ mxbo_tag( (int) $x['ts'] ) ][] = $x; }
	$h = $kopf . '<p class="mxbo-q" style="margin:0 0 10px">Ein Tipp auf einen Tag klappt ihn auf. ✎ ändert den Eintrag' . ( 'a' === $g ? '' : ', 🌍 teilt ihn mit der Community' ) . '.</p>';
	$fl = '<div class="mxer-fl"><button type="button" class="on" data-f="all">Alle</button>'; foreach ( array_intersect_key( $arten, array_flip( $ks ) ) as $kk => $ar ) { $fl .= '<button type="button" data-f="' . esc_attr( $kk ) . '">' . $ar[0] . ' ' . esc_html( $ar[1] ) . '</button>'; }
	$h .= $fl . '</div>'; $i = 0; $it = array();
	foreach ( $tage as $d => $items ) {
		$n = count( $items ); $wd = (int) wp_date( 'N', strtotime( $d . ' 12:00:00' ) ); $li = '';
		foreach ( $items as $x ) { $li .= mxer_eintrag_li( $x, $arten ); }
		$it[] = array( 'tag' => $d, 'html' => '<details class="mxbo-tag mxbo-tg wd' . $wd . '"' . ( 0 === $i ? ' open' : '' ) . '><summary><span class="d">' . esc_html( wp_date( 'l, j. F', strtotime( $d . ' 12:00:00' ) ) ) . '</span><span class="n">' . $n . ( 1 === $n ? ' Ereignis' : ' Ereignisse' ) . '</span></summary><div class="tb"><ul class="mxbo-liste">' . $li . '</ul></div></details>' ); $i++;
	}
	$h .= function_exists( 'mxbo_gruppiert' ) ? mxbo_gruppiert( $it ) : implode( '', array_column( $it, 'html' ) );
	return $h . '</div></section>';
}

// ---------------------------------------------------------------------------
// Bereich "Wer hat was erlebt" im Beobachter
// ---------------------------------------------------------------------------
function mxer_seen( $uid, $k ) {
	$s = get_user_meta( $uid, 'mxer_seen', true ); $s = is_array( $s ) ? $s : array();
	if ( empty( $s[ $k ] ) ) { $s[ $k ] = current_time( 'mysql' ); update_user_meta( $uid, 'mxer_seen', $s ); } // erster Besuch: nichts ist "neu"
	return (string) $s[ $k ];
}
function mxer_pane( $uid ) {
	if ( ! mxer_ok() ) { return ''; } global $wpdb;
	$rows = $wpdb->get_results( 'SELECT t.id tid, t.k, t.anon, t.post_id, p.user_id, p.text, p.datum FROM ' . mxer_t( 'teil' ) . ' t JOIN ' . mxax_t( 'post' ) . ' p ON p.id=t.post_id WHERE p.geloescht IS NULL ORDER BY p.datum DESC LIMIT 400' );
	$arten = mxbo_arten(); $by = array( 's' => array(), 't' => array() ); foreach ( (array) $rows as $r ) { $by[ in_array( $r->k, array( 'b', 'r' ), true ) ? 's' : $r->k ][] = $r; } // alte Bewusstseins- und Realitätsbrüche sind Reality Switch
	$ids = array_map( function ( $r ) { return (int) $r->post_id; }, (array) $rows ); $kn = array(); $mine = array();
	if ( $ids ) { $in = implode( ',', $ids ); foreach ( (array) $wpdb->get_results( "SELECT post_id, COUNT(*) n, SUM(user_id=" . (int) $uid . ") m FROM " . mxer_t( 'kenne' ) . " WHERE post_id IN ($in) GROUP BY post_id" ) as $r ) { $kn[ (int) $r->post_id ] = (int) $r->n; $mine[ (int) $r->post_id ] = (int) $r->m > 0; } }
	$lk = function_exists( 'mxlk_btn' ); $nm = array( 's' => 'Reality Switch', 't' => 'Traumzeichen im Alltag' );
	$neu = array(); $erst = null;
	foreach ( $by as $k => $l ) { $grenze = mxer_seen( $uid, $k ); $neu[ $k ] = 0; foreach ( $l as $r ) { if ( (int) $r->user_id !== (int) $uid && (string) $r->datum > $grenze ) { $neu[ $k ]++; } } if ( null === $erst && ( $neu[ $k ] || $l ) ) { $erst = $k; } }
	foreach ( mxer_arten3() as $k ) { if ( $neu[ $k ] ) { $erst = $k; break; } }
	if ( null === $erst ) { $erst = 's'; }
	$h = mxer_css_js() . '<div class="mxbo-card"><h3>👥 Wer hat was erlebt?</h3><p class="mxbo-q">Erlebnisse, die andere aus der Community geteilt haben, sortiert nach Art. Das Teilen ist freiwillig: Tippe bei einem eigenen Eintrag auf 🌍. Antworten und Austausch gibt es im Austausch unter „Realität“.</p></div>'
		. '<div class="mxer-wrap"><div class="mxer-tk">';
	foreach ( mxer_arten3() as $k ) { $h .= '<button type="button" data-k="' . $k . '" class="' . ( $k === $erst ? 'on' : '' ) . '"><i>' . $arten[ $k ][0] . '</i>' . esc_html( $nm[ $k ] ) . '<small>' . count( $by[ $k ] ) . '</small>' . ( $neu[ $k ] ? '<span class="mxer-nb">' . (int) $neu[ $k ] . ' neu</span>' : '' ) . '</button>'; }
	$h .= '</div>';
	foreach ( mxer_arten3() as $k ) {
		$h .= '<div class="mxer-pn' . ( $k === $erst ? ' on' : '' ) . '" data-k="' . $k . '"><p class="mxbo-q">' . esc_html( $arten[ $k ][2] ) . '</p>';
		if ( ! $by[ $k ] ) { $h .= '<p class="mxbo-q">Noch hat niemand etwas geteilt. Sei die oder der Erste: Trag im Reiter „Eintragen“ etwas ein und tippe auf 🌍.</p></div>'; continue; }
		$grenze = mxer_seen( $uid, $k ); $jahr = array();
		foreach ( $by[ $k ] as $r ) { $t = strtotime( $r->datum ); $jahr[ wp_date( 'Y', $t ) ][ wp_date( 'Y-m', $t ) ][ wp_date( 'o-\WW', $t ) ][] = $r; }
		$h .= '<div class="mxer-grp">'; $oy = true;
		foreach ( $jahr as $y => $mons ) {
			$h .= '<details' . ( $oy ? ' open' : '' ) . '><summary>' . esc_html( $y ) . '</summary>'; $om = $oy; $oy = false;
			foreach ( $mons as $m => $wochen ) {
				$h .= '<details' . ( $om ? ' open' : '' ) . '><summary>' . esc_html( date_i18n( 'F', strtotime( $m . '-15' ) ) ) . '</summary>';
				$ow = $om; $om = false;
				foreach ( $wochen as $w => $items ) {
					$h .= '<details' . ( $ow ? ' open' : '' ) . '><summary>Woche ' . esc_html( substr( $w, 6 ) ) . '<small>' . count( $items ) . '</small></summary><div style="padding:0 10px 4px">';
					foreach ( $items as $r ) {
						$pid = (int) $r->post_id; $mi = (int) $r->user_id === (int) $uid; $ist_neu = ! $mi && (string) $r->datum > $grenze;
						$wer = $mi ? 'Du' : ( $r->anon ? 'Anonym' : ( function_exists( 'mxco_name' ) ? mxco_name( $r->user_id ) : 'Mitglied' ) );
						$h .= '<div class="mxer-k' . ( $ist_neu ? ' neu' : '' ) . '" id="er' . $pid . '"><div class="m"><b>' . esc_html( $wer ) . '</b> · ' . esc_html( date_i18n( 'j. F Y', strtotime( $r->datum ) ) ) . ( $ist_neu ? ' <span class="mxer-nb" style="position:static">neu</span>' : '' ) . '</div><p>' . nl2br( esc_html( $r->text ) ) . '</p><div class="a">'
							. ( $lk ? mxlk_btn( 'ap', $pid, (int) $r->user_id, $uid ) : '' )
							. '<button type="button" class="mxer-kn' . ( ! empty( $mine[ $pid ] ) ? ' on' : '' ) . '" data-p="' . $pid . '"' . ( $mi ? ' disabled' : '' ) . '>🙋 Kenne ich <em style="font-style:normal">' . (int) ( $kn[ $pid ] ?? 0 ) . '</em></button>'
							. '<a href="' . esc_url( mxax_url( array( 'thema' => 'erlebt' ) ) . '#p' . $pid ) . '">Antworten im Austausch</a></div></div>';
					}
					$h .= '</div></details>'; $ow = false;
				}
				$h .= '</details>';
			}
			$h .= '</details>';
		}
		$h .= '</div></div>';
	}
	return $h . '</div>';
}
