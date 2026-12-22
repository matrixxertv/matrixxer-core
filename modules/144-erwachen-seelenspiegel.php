<?php
/**
 * Seit 1.823.0: Der Seelenspiegel im Erwachen-Kurs (Fundament 1, Stufe 62).
 * Eine Liste, die immer offen, eintragbar und erweiterbar bleibt (kein Abschluss, keine Wiederholungsprüfung).
 * Jeder Eintrag: Eigenschaft, Art (Stärke, Schwäche, Muster), Beleg aus dem echten Leben, Aspekt (Dropdown, aus der Aspekte-Liste der App),
 * Häufigkeit. Per Knopf prüft Cognitus die Liste streng: stimmt, unklar oder eher Fremdmeinung, schlägt Aspekte vor, fasst Einträge mit
 * gleicher Wurzel zusammen und nennt die drei Hauptmuster. Die Auswertung zeigt zwei Sichten: nach Aspekt und nach Häufigkeit.
 * Das Rad der Aspekte (Selbsterkenntnis) bleibt unverändert, die Liste liest nur dieselben Aspekt-Namen.
 * Die Idee ist an Bardons Seelenspiegel angelehnt und in eigenen Worten und für den Alltag gebaut.
 */
defined( 'ABSPATH' ) || exit;

function mxsp_art() { return array( 'st' => 'Stärke', 'sw' => 'Schwäche', 'mu' => 'Muster' ); }
function mxsp_aspekte() { return function_exists( 'mxbo_aspekte' ) ? array_values( mxbo_aspekte() ) : array(); }
function mxsp_get() { $v = get_user_meta( get_current_user_id(), 'mxew_sp', true ); return is_array( $v ) ? array_values( $v ) : array(); }
function mxsp_put( $v ) { update_user_meta( get_current_user_id(), 'mxew_sp', array_values( array_slice( $v, -150 ) ) ); }
function mxsp_sum_get() { $v = get_user_meta( get_current_user_id(), 'mxew_sp_sum', true ); return is_array( $v ) ? $v : array(); }
function mxsp_status_label( $s ) { return array( 'ok' => 'stimmt', 'unklar' => 'unklar', 'fremd' => 'eher Fremdmeinung' )[ $s ] ?? 'ungeprüft'; }

/** Dropdown mit den Aspekten. $sel = gewählter Aspekt. */
function mxsp_aspekt_select( $sel, $attr = '' ) {
	$o = '<option value="">Aspekt: weiß ich noch nicht</option>';
	// seit 1.970.0 je Aspekt direkt danach seine integrierte Seite (derselbe Aspekt, bewusst gelenkt)
	$l = function_exists( 'mxha_wahl_liste' ) && mxha_wahl_liste() ? mxha_wahl_liste() : array_map( function ( $a ) { return array( 'w' => $a, 'l' => $a, 'i' => 0 ); }, mxsp_aspekte() );
	foreach ( $l as $x ) { $a = (string) $x['w']; $o .= '<option value="' . esc_attr( $a ) . '"' . ( $sel === $a ? ' selected' : '' ) . '>' . esc_html( ( $x['i'] ? '✦ ' : '' ) . $x['l'] ) . '</option>'; }
	return '<select ' . $attr . '>' . $o . '</select>';
}

function mxsp_liste_html( $v ) {
	if ( ! $v ) { return '<p class="mxsp-leer">Die Liste ist noch leer. Trag deinen ersten Eintrag ein, ein Stichwort und eine echte Situation dazu reicht.</p>'; }
	$h = '';
	foreach ( array_reverse( $v ) as $e ) {
		$s = (string) ( $e['s'] ?? '' ); $a = (string) ( $e['a'] ?? '' ); $av = (string) ( $e['av'] ?? '' );
		$h .= '<div class="mxsp-e' . ( $s ? ' s-' . esc_attr( $s ) : '' ) . '" data-id="' . (int) $e['id'] . '">'
			. '<div class="mxsp-k"><span class="mxsp-art a-' . esc_attr( $e['art'] ) . '">' . esc_html( mxsp_art()[ $e['art'] ] ?? '' ) . '</span><b>' . esc_html( $e['t'] ) . '</b><span class="mxsp-st">' . esc_html( mxsp_status_label( $s ) ) . '</span><button type="button" class="mxsp-x" data-spd title="Eintrag löschen" aria-label="Eintrag löschen">✕</button></div>'
			. ( '' !== (string) $e['b'] ? '<p class="mxsp-b">' . esc_html( $e['b'] ) . '</p>' : '<p class="mxsp-b mxsp-nb">Kein Beleg, so zählt der Eintrag nur als Vermutung.</p>' )
			. ( ! empty( $e['k'] ) ? '<p class="mxsp-h">Cognitus: ' . esc_html( $e['k'] ) . '</p>' : '' )
			. '<div class="mxsp-z">' . mxsp_aspekt_select( $a, 'data-spa aria-label="Aspekt"' ) . '<button type="button" class="mxsp-p" data-spp title="Heute wieder vorgekommen">+1 kam wieder vor</button><span class="mxsp-n">' . (int) ( $e['n'] ?? 1 ) . '×</span></div>'
			. ( '' === $a && '' !== $av ? '<p class="mxsp-v">Vorschlag: <b>' . esc_html( $av ) . '</b> <button type="button" class="mxsp-u" data-spv="' . esc_attr( $av ) . '">übernehmen</button></p>' : '' )
			. '</div>';
	}
	return $h;
}

function mxsp_ausw_html( $v ) {
	$sum = mxsp_sum_get(); $gz = 0; $fr = 0; $byA = array();
	foreach ( $v as $e ) {
		if ( 'fremd' === ( $e['s'] ?? '' ) ) { ++$fr; continue; }
		++$gz; $k = '' !== (string) ( $e['a'] ?? '' ) ? $e['a'] : '—';
		if ( ! isset( $byA[ $k ] ) ) { $byA[ $k ] = array( 0, 0 ); }
		$byA[ $k ][0]++; $byA[ $k ][1] += (int) ( $e['n'] ?? 1 );
	}
	if ( ! $gz ) { return '<p class="mxsp-leer">Die Auswertung erscheint, sobald Einträge in der Liste stehen.</p>'; }
	uasort( $byA, function ( $x, $y ) { return $y[0] <=> $x[0] ?: $y[1] <=> $x[1]; } );
	$h = '<h4>Nach Aspekt</h4><ul class="mxsp-au">'; $i = 0;
	foreach ( $byA as $k => $c ) { if ( ++$i > 6 ) { break; } $h .= '<li><b>' . esc_html( '—' === $k ? 'noch ohne Aspekt' : $k ) . '</b> <span>' . (int) $c[0] . ' Einträge, ' . (int) $c[1] . '× vorgekommen</span></li>'; }
	$h .= '</ul>';
	$top = array_filter( $v, function ( $e ) { return 'fremd' !== ( $e['s'] ?? '' ); } );
	usort( $top, function ( $x, $y ) { return (int) ( $y['n'] ?? 1 ) <=> (int) ( $x['n'] ?? 1 ); } );
	$h .= '<h4>Nach Häufigkeit</h4><ul class="mxsp-au">';
	foreach ( array_slice( $top, 0, 5 ) as $e ) { $h .= '<li><b>' . esc_html( $e['t'] ) . '</b> <span>' . (int) ( $e['n'] ?? 1 ) . '× vorgekommen</span></li>'; }
	$h .= '</ul>';
	if ( $fr ) { $h .= '<p class="mxsp-hn">' . (int) $fr . ' Eintrag' . ( 1 === $fr ? '' : 'e' ) . ' als Fremdmeinung gewertet, nicht mitgezählt.</p>'; }
	if ( ! empty( $sum['muster'] ) ) {
		$h .= '<h4>Deine Hauptmuster laut Cognitus</h4><ol class="mxsp-mu">';
		foreach ( (array) $sum['muster'] as $m ) { $h .= '<li>' . esc_html( $m ) . '</li>'; }
		$h .= '</ol>';
		if ( ! empty( $sum['zus'] ) ) {
			$h .= '<p class="mxsp-hn">Gleiche Wurzel, könnte man zusammenfassen: ';
			$g = array(); foreach ( (array) $sum['zus'] as $z ) { $g[] = esc_html( implode( ' + ', (array) $z ) ); } $h .= implode( '; ', $g ) . '.</p>';
		}
		$h .= '<p class="mxsp-hn">Stand der Prüfung: ' . esc_html( (string) ( $sum['d'] ?? '' ) ) . '. Neue Einträge prüfst du mit dem Knopf erneut.</p>';
	}
	return $h;
}

function mxsp_html( $i ) {
	$v = mxsp_get(); $art = '';
	foreach ( mxsp_art() as $k => $n ) { $art .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $n ) . '</option>'; }
	$aj = admin_url( 'admin-ajax.php' ); $nc = wp_create_nonce( 'mxew' );
	$js = <<<'JS'
(function(){var R=document.currentScript.previousElementSibling;if(!R||R.mxs)return;R.mxs=1;var aj=R.dataset.aj,nc=R.dataset.nc;
function ymd(){var d=new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}
function q(s){return R.querySelector(s)}
function post(o){var f=new FormData();f.append("action","mxew_sp");f.append("_ajax_nonce",nc);f.append("date",ymd());for(var k in o)f.append(k,o[k]);return fetch(aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}
function neu(j){if(j&&j.success){q("[data-spl]").innerHTML=j.data.liste;q("[data-spau]").innerHTML=j.data.ausw;return true}var m=q("[data-spm]");m.textContent=(j&&j.data)||"Das hat nicht geklappt.";return false}
var msg=q("[data-spm]");
q("[data-spadd]").addEventListener("click",function(){var t=q("[data-spt]"),b=q("[data-spb]");if(!t.value.trim()){msg.textContent="Schreib bitte zuerst eine Eigenschaft.";t.focus();return}msg.textContent="";
post({act:"add",t:t.value,art:q("[data-spart]").value,b:b.value,a:q("[data-spasel]").value}).then(function(j){if(neu(j)){t.value="";b.value="";q("[data-spasel]").value="";msg.textContent=j.data.hinweis||"Eingetragen."}})});
R.addEventListener("click",function(e){var el=e.target.closest("button");if(!el)return;var c=el.closest("[data-id]"),id=c?c.dataset.id:0;
 if(el.hasAttribute("data-spd")){if(confirm("Diesen Eintrag löschen?"))post({act:"del",id:id}).then(neu)}
 else if(el.hasAttribute("data-spp")){post({act:"plus",id:id}).then(neu)}
 else if(el.hasAttribute("data-spv")){post({act:"asp",id:id,a:el.dataset.spv}).then(neu)}
 else if(el.hasAttribute("data-spki")){el.disabled=true;msg.textContent="Cognitus prüft deine Liste. Das dauert einen Moment …";post({act:"ki"}).then(function(j){el.disabled=false;if(neu(j))msg.textContent="Geprüft. Schau dir die Hinweise an."})}});
R.addEventListener("change",function(e){var s=e.target;if(s.hasAttribute&&s.hasAttribute("data-spa")){var c=s.closest("[data-id]");post({act:"asp",id:c.dataset.id,a:s.value}).then(neu)}});
})();
JS;
	$h = '<div class="mxsp" data-sp data-aj="' . esc_url( $aj ) . '" data-nc="' . esc_attr( $nc ) . '">'
		. '<div class="mxsp-r"><h4>Neuer Eintrag</h4>'
		. '<p class="mxsp-hn">Ein <b>Aspekt</b> ist ein Anteil in dir mit eigener Haltung, zum Beispiel der „Wütende Aspekt“ oder der „Liebevolle Aspekt“. Weißt du den passenden noch nicht, lass das Feld offen, Cognitus macht dir später einen Vorschlag.</p>'
		. '<label>Eigenschaft<input type="text" data-spt maxlength="80" placeholder="zum Beispiel: ungeduldig, weiche Konflikten aus"></label>'
		. '<label>Art<select data-spart>' . $art . '</select></label>'
		. '<label>Aspekt' . mxsp_aspekt_select( '', 'data-spasel' ) . '</label>'
		. '<label>Beleg aus dem echten Leben<textarea data-spb maxlength="300" rows="3" placeholder="Wann zuletzt? Eine echte Situation in ein bis zwei Sätzen"></textarea></label>'
		. '<button type="button" class="mxew-b" data-spadd>In die Liste eintragen</button>'
		. '<button type="button" class="mxew-b s" data-spki>Liste von Cognitus prüfen lassen</button>'
		. '<p class="mxsp-m" data-spm aria-live="polite"></p></div>'
		. '<div class="mxsp-l"><h4>Deine Liste</h4><p class="mxsp-hn">Die Liste bleibt immer offen. Du kannst jederzeit etwas eintragen und sie beliebig erweitern.</p><div data-spl>' . mxsp_liste_html( $v ) . '</div></div>'
		. '<div class="mxsp-a"><h4>Auswertung</h4><div data-spau>' . mxsp_ausw_html( $v ) . '</div></div></div>'
		. '<script>' . $js . '</script>'
		. '<style>.mxsp{display:grid;grid-template-columns:1fr;gap:14px;margin:12px 0;color:#1a1740}.mxsp h4{margin:0 0 6px;font-size:1rem}.mxsp-r,.mxsp-l,.mxsp-a{padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #bcc9f5;min-width:0}.mxsp label{display:block;margin:8px 0 0;font-weight:700;font-size:.85rem}.mxsp input,.mxsp select,.mxsp textarea{display:block;width:100%;box-sizing:border-box;margin-top:3px;padding:9px 10px;border-radius:10px;border:1px solid #b6c1ee;background:#f7f9ff;color:#1a1740;font:inherit;font-weight:400}.mxsp-hn{margin:4px 0 6px;font-size:.8rem;color:#4a4a7a}.mxsp-m{min-height:1.2em;margin:8px 0 0;font-size:.85rem;font-weight:700}.mxsp-leer{margin:6px 0;font-size:.88rem;color:#4a4a7a}'
		. '.mxsp-e{margin:0 0 9px;padding:10px 12px;border-radius:12px;background:#f4f6ff;border:1px solid #cdd6f7}.mxsp-e.s-ok{border-color:#79b98f;background:#f0faf3}.mxsp-e.s-unklar{border-color:#d9b95f;background:#fffaf0}.mxsp-e.s-fremd{border-color:#c88;background:#fff4f4}.mxsp-k{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.mxsp-k b{flex:1 1 auto;min-width:0}.mxsp-art{padding:2px 9px;border-radius:999px;font-size:.72rem;font-weight:800;background:#dfe5ff}.mxsp-art.a-st{background:#d6f0de}.mxsp-art.a-sw{background:#fbe0d6}.mxsp-st{font-size:.74rem;color:#4a4a7a}.mxsp-x{border:0;background:none;cursor:pointer;color:#7a7aa8;font-size:.9rem}.mxsp-b{margin:6px 0 0;font-size:.9rem}.mxsp-nb{color:#8a6a2a}.mxsp-h{margin:6px 0 0;font-size:.84rem;font-style:italic}.mxsp-z{display:flex;align-items:center;gap:8px;margin-top:8px;flex-wrap:wrap}.mxsp-z select{flex:1 1 150px;margin:0;width:auto}.mxsp-p,.mxsp-u{padding:6px 10px;border-radius:9px;border:1px solid #b6c1ee;background:#fff;color:#1a1740;font:inherit;font-size:.78rem;font-weight:700;cursor:pointer}.mxsp-n{font-weight:800;font-size:.85rem}.mxsp-v{margin:6px 0 0;font-size:.84rem}'
		. '.mxsp-au{margin:0 0 8px;padding:0;list-style:none}.mxsp-au li{display:flex;justify-content:space-between;gap:8px;padding:5px 0;border-bottom:1px solid #e1e6fa;font-size:.88rem}.mxsp-au span{color:#4a4a7a;font-size:.8rem;text-align:right}.mxsp-mu{margin:4px 0 6px 18px;padding:0;font-size:.9rem}'
		. '@media(min-width:900px){.mxsp{grid-template-columns:1.2fr .8fr;align-items:start}.mxsp-l{grid-column:1;grid-row:1/3}.mxsp-r{grid-column:2;grid-row:1}.mxsp-a{grid-column:2;grid-row:2}}</style>';
	return $h;
}

add_action( 'wp_ajax_mxew_sp', function () {
	check_ajax_referer( 'mxew' );
	if ( ! function_exists( 'mxew_ok' ) || ! mxew_ok() || ! mxew_frei() || ! mxew_start_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! mxew_stufe_frei( 62 ) ) { wp_send_json_error( 'Diese Stufe öffnet, wenn die Stufe davor geschafft ist.' ); }
	$gd = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $gd ) ) { $gd = gmdate( 'Y-m-d' ); }
	$act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $v = mxsp_get(); $hin = '';
	$id = (int) ( $_POST['id'] ?? 0 ); $pos = -1; foreach ( $v as $k => $e ) { if ( (int) $e['id'] === $id ) { $pos = $k; } }
	$asp = sanitize_text_field( wp_unslash( $_POST['a'] ?? '' ) ); $asp = function_exists( 'mxbo_wahl' ) ? mxbo_wahl( $asp ) : ( in_array( $asp, mxsp_aspekte(), true ) ? $asp : '' ); // Aspekt oder integrierte Seite
	if ( 'add' === $act ) {
		$t = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 80 ); if ( '' === $t ) { wp_send_json_error( 'Schreib bitte eine Eigenschaft.' ); }
		$ar = sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ); if ( ! isset( mxsp_art()[ $ar ] ) ) { $ar = 'sw'; }
		$b = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['b'] ?? '' ) ) ), 0, 300 );
		$dup = -1; foreach ( $v as $k => $e ) { if ( mb_strtolower( $e['t'] ) === mb_strtolower( $t ) ) { $dup = $k; } }
		if ( $dup >= 0 ) {
			$v[ $dup ]['n'] = min( 999, (int) ( $v[ $dup ]['n'] ?? 1 ) + 1 ); if ( '' !== $b ) { $v[ $dup ]['b'] = $b; } if ( '' !== $asp ) { $v[ $dup ]['a'] = $asp; }
			$hin = 'Den Eintrag gab es schon, ich habe die Häufigkeit um 1 erhöht.';
		} else {
			if ( count( $v ) >= 150 ) { wp_send_json_error( 'Die Liste ist voll (150 Einträge). Lösch zuerst Einträge, die du nicht mehr brauchst.' ); }
			$mx = 0; foreach ( $v as $e ) { $mx = max( $mx, (int) $e['id'] ); }
			$v[] = array( 'id' => $mx + 1, 't' => $t, 'art' => $ar, 'b' => $b, 'a' => $asp, 'av' => '', 'n' => 1, 's' => '', 'k' => '', 'd' => $gd );
		}
	} elseif ( 'del' === $act && $pos >= 0 ) { array_splice( $v, $pos, 1 );
	} elseif ( 'plus' === $act && $pos >= 0 ) { $v[ $pos ]['n'] = min( 999, (int) ( $v[ $pos ]['n'] ?? 1 ) + 1 );
	} elseif ( 'asp' === $act && $pos >= 0 ) { $v[ $pos ]['a'] = $asp; if ( '' !== $asp ) { $v[ $pos ]['av'] = ''; }
	} elseif ( 'ki' === $act ) {
		if ( count( $v ) < 2 ) { wp_send_json_error( 'Trag zuerst mindestens zwei Einträge ein, dann kann Cognitus prüfen.' ); }
		if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv.' ); }
		$lim = get_user_meta( get_current_user_id(), 'mxew_sp_ki', true ); $lim = is_array( $lim ) ? $lim : array();
		if ( (int) ( $lim[ $gd ] ?? 0 ) >= 8 && ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Für heute reicht es: Cognitus prüft die Liste höchstens 8-mal am Tag. Morgen geht es weiter.' ); }
		$zl = ''; foreach ( array_slice( $v, -60 ) as $e ) { $zl .= (int) $e['id'] . ' | ' . ( mxsp_art()[ $e['art'] ] ?? '' ) . ' | ' . $e['t'] . ' | Beleg: ' . ( '' !== (string) $e['b'] ? $e['b'] : '(keiner)' ) . ' | Aspekt gewählt: ' . ( '' !== (string) $e['a'] ? $e['a'] : '(keiner)' ) . ' | vorgekommen: ' . (int) ( $e['n'] ?? 1 ) . "\n"; }
		$sys = ( function_exists( 'mxew_charakter' ) ? mxew_charakter() : '' ) . "\n\nDu prüfst die Liste „Seelenspiegel“ aus dem Kurs Erwachen. Ziel: Die Person soll wirklich richtig liegen, nicht nur das Häufigste, Lauteste oder Schönste aufschreiben. Prüfe jeden Eintrag streng, nüchtern und ohne Weichspülen:\n"
			. "- status \"ok\": echte Eigenschaft mit nachvollziehbarem Beleg aus dem Alltag.\n- status \"unklar\": Beleg fehlt oder ist zu allgemein, oder das Stichwort ist mehrdeutig.\n- status \"fremd\": klingt nach Meinung, Etikett oder Vorwurf anderer, nach einer Rolle statt einer Eigenschaft, oder nach Wunschbild.\n"
			. "Schlage zu jedem Eintrag den passenden Aspekt vor, genau so geschrieben wie in dieser Liste: " . implode( ', ', mxsp_aspekte() ) . ". Lass \"aspekt\" leer, wenn keiner wirklich passt.\n"
			. "Gib in \"muster\" bis zu drei Hauptmuster an: kurze Sätze für die Wurzel hinter mehreren Einträgen, nicht nur für die Häufigkeit. In \"zusammen\" nennst du Gruppen von Eintrags-Nummern mit gleicher Wurzel.\n"
			. "Keine Diagnosen, keine medizinischen oder therapeutischen Hinweise, kein Lob. Jeder Hinweis höchstens 20 Wörter, in der Du-Form.\n"
			. "Antworte NUR mit JSON, ohne Text davor oder danach, in dieser Form: {\"eintraege\":[{\"id\":1,\"status\":\"ok\",\"aspekt\":\"\",\"hinweis\":\"\"}],\"muster\":[\"\"],\"zusammen\":[[1,2]]}";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Die Liste:\n" . $zl ) ), 2000, 'dissoziation' );
		if ( empty( $r[0] ) ) { wp_send_json_error( is_string( $r[1] ?? null ) && '' !== $r[1] ? $r[1] : 'Cognitus ist gerade nicht erreichbar. Versuch es gleich noch einmal.' ); }
		$tx = (string) $r[1]; $a1 = strpos( $tx, '{' ); $a2 = strrpos( $tx, '}' ); $j = ( false !== $a1 && false !== $a2 ) ? json_decode( substr( $tx, $a1, $a2 - $a1 + 1 ), true ) : null;
		if ( ! is_array( $j ) || ! isset( $j['eintraege'] ) || ! is_array( $j['eintraege'] ) ) { wp_send_json_error( 'Die Prüfung kam in einer Form zurück, die ich nicht lesen konnte. Bitte versuch es noch einmal.' ); }
		$byid = array(); foreach ( $v as $k => $e ) { $byid[ (int) $e['id'] ] = $k; }
		$titel = array();
		foreach ( $j['eintraege'] as $x ) {
			$xi = (int) ( $x['id'] ?? 0 ); if ( ! isset( $byid[ $xi ] ) ) { continue; } $k = $byid[ $xi ];
			$st = (string) ( $x['status'] ?? '' ); $v[ $k ]['s'] = in_array( $st, array( 'ok', 'unklar', 'fremd' ), true ) ? $st : '';
			$v[ $k ]['k'] = mb_substr( sanitize_text_field( (string) ( $x['hinweis'] ?? '' ) ), 0, 200 );
			$av = sanitize_text_field( (string) ( $x['aspekt'] ?? '' ) ); $v[ $k ]['av'] = ( '' === (string) $v[ $k ]['a'] && in_array( $av, mxsp_aspekte(), true ) ) ? $av : '';
			$titel[ $xi ] = $v[ $k ]['t'];
		}
		$mu = array(); foreach ( (array) ( $j['muster'] ?? array() ) as $m ) { $m = mb_substr( sanitize_text_field( (string) $m ), 0, 180 ); if ( '' !== $m && count( $mu ) < 3 ) { $mu[] = $m; } }
		$zu = array(); foreach ( (array) ( $j['zusammen'] ?? array() ) as $g ) { $gt = array(); foreach ( (array) $g as $gi ) { if ( isset( $titel[ (int) $gi ] ) ) { $gt[] = $titel[ (int) $gi ]; } } if ( count( $gt ) > 1 && count( $zu ) < 4 ) { $zu[] = $gt; } }
		update_user_meta( get_current_user_id(), 'mxew_sp_sum', array( 'muster' => $mu, 'zus' => $zu, 'd' => $gd ) );
		$lim[ $gd ] = (int) ( $lim[ $gd ] ?? 0 ) + 1; $lim = array_slice( $lim, -10, 10, true ); update_user_meta( get_current_user_id(), 'mxew_sp_ki', $lim );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	mxsp_put( $v );
	wp_send_json_success( array( 'liste' => mxsp_liste_html( $v ), 'ausw' => mxsp_ausw_html( $v ), 'hinweis' => $hin ) );
} );
