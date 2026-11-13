<?php
/**
 * Matrixxer Core: Mein Fortschritt als zentrale Stelle für alle Auswertungen.
 *
 * Die Seite (modules/47-app.php, mxa_bereich_html) gliedert die Karten nach Bereichen, jeder Bereich hat seine Farbe. Hier stehen die Auswertungen,
 * die es vorher nur in den Bereichen selbst gab, als Karten zum Aufklappen: Beobachter (Aspekte, Reality Switch, Trigger), Atmen (BOLT-Verlauf) und Ruhepol (Wert, Serien, Verlauf).
 * Die Daten bleiben, wo sie sind; hier wird nur angezeigt.
 */
defined( 'ABSPATH' ) || exit;

// Farben der Bereiche (gleich in Mein Fortschritt und Einstellungen)
function mxfz_farben() { return array( 'ueber' => '#7c5cff', 'logbuch' => '#2fb37a', 'beob' => '#e0709a', 'nacht' => '#3b5bdb', 'relax' => '#d9a441', 'woche' => '#0e8aa8', 'tag' => '#e5822f', 'admin' => '#64748b' ); }

// Beobachter: Aspekte (mit Zeitraum), Reality Switch und Trigger
function mxfz_beobachter( $uid ) {
	if ( ! function_exists( 'mxbo_auswertung_html' ) || ! function_exists( 'mxbo_css' ) ) { return ''; }
	$h = mxbo_css() . ( function_exists( 'mxbo_dialog' ) ? mxbo_dialog() : '' ) . ( function_exists( 'mxse_css_js' ) ? mxse_css_js() : '' ) . '<div class="mxbo" id="mxfz-bo">'
		. '<h4 style="margin:0 0 6px">🎭 Aspekte</h4><div id="mxbo-aus-a">' . mxbo_bal( mxbo_auswertung_html( $uid, 'a' ) ) . '</div>'
		. '<h4 style="margin:16px 0 6px">🔀 Reality Switch</h4><div class="mxbo-card hell" id="mxbo-aus-s">' . mxbo_bal( mxbo_auswertung_html( $uid, 's' ) ) . '</div>'
		. ( function_exists( 'mxbo_t_aus_html' ) ? '<h4 style="margin:16px 0 6px">⚡ Trigger</h4><div class="mxbo-card hell" id="mxbo-t-aus">' . mxbo_t_aus_html( $uid ) . '</div>' : '' )
		. '</div><script>(function(){var R=document.getElementById("mxfz-bo");if(!R)return;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxbo' ) ) . ';'
		. 'R.addEventListener("click",function(e){var b=e.target.closest("button[data-act=\"aus\"]");if(!b||b.disabled)return;e.preventDefault();var f=new FormData();f.append("action","mxbo_aus");f.append("p",b.getAttribute("data-p"));f.append("o",b.getAttribute("data-o"));f.append("n",N);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){var t=document.getElementById("mxbo-aus-in");if(t)t.innerHTML=j.data.html}})})})();</script>';
	return $h;
}

// Atmen: BOLT-Verlauf und Minuten pro Woche
function mxfz_atmen( $uid ) {
	if ( ! function_exists( 'mxat_verlauf_html' ) ) { return ''; }
	$css = '<style>.mxat-bars{display:flex;align-items:flex-end;gap:4px;min-height:110px;margin:6px 0 0}.mxat-bars>div{flex:1 1 0;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;font-size:11px}.mxat-bars b{font-size:12px;color:#14112b}.mxat-bars i{display:block;width:70%;max-width:26px;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,#8a63ff,#5b34d1);margin:2px 0}.mxat-bars span{color:#6b6490;font-size:10px;white-space:nowrap}</style>';
	return $css . mxat_verlauf_html( $uid );
}

// Ruhepol: Wert, Serien, Übungen und Verlauf (nur ansehen; den Check wiederholt man im Ruhepol)
function mxfz_ruhepol( $uid ) {
	if ( ! function_exists( 'mxst_voll' ) || ! mxst_voll() || ! function_exists( 'mxst_daten' ) || ! function_exists( 'mxst_fort_html' ) ) { return ''; }
	$d = mxst_daten( $uid ); if ( ! $d ) { return ''; }
	$fo = preg_replace( '#<button\b[^>]*data-a="neu"[^>]*>.*?</button>#s', '', mxst_fort_html( $d ) );
	$vl = function_exists( 'mxst_verlauf_html' ) ? mxst_verlauf_html( $d ) : '';
	return ( function_exists( 'mxst_css' ) ? mxst_css() : '' ) . '<div id="mxst"><div id="mxst-in">' . $fo . $vl . '</div></div>';
}

// ---------------------------------------------------------------------------
// Einstellungen: Karten für Nachtlabor und Relax (Anzeige in modules/87-einstellungen.php)
// ---------------------------------------------------------------------------

// Nachtlabor: Bettzeit für den Wecker-Plan (speichert sofort, über denselben Weg wie im Nachtlabor)
function mxfz_nachtlabor_einst( $uid ) {
	if ( ! function_exists( 'mxnn_ok' ) || ! mxnn_ok() ) { return ''; }
	$b = (string) get_user_meta( $uid, 'mxnn_bett', true ); if ( ! preg_match( '/^\d{2}:\d{2}$/', $b ) ) { $b = '23:00'; }
	$zeiten = array( '21:00', '21:30', '22:00', '22:30', '23:00', '23:30', '00:00', '00:30', '01:00', '01:30', '02:00', '02:30', '03:00' ); if ( ! in_array( $b, $zeiten, true ) ) { $zeiten[] = $b; sort( $zeiten ); }
	$o = ''; foreach ( $zeiten as $t ) { $o .= '<option value="' . esc_attr( $t ) . '"' . ( $t === $b ? ' selected' : '' ) . '>' . esc_html( $t ) . ' Uhr</option>'; }
	return '<div class="mxk-card"><h3 style="margin-top:0">⏰ Wecker-Plan fürs Traumfenster</h3><p class="mxk-small" style="margin:0 0 8px">Wann gehst du ins Bett? Danach richtet sich der Wecker-Plan im Nachtlabor.</p>'
		. '<select id="mxfz-bett" aria-label="Bettzeit" style="width:100%;min-height:46px;font-size:16px;border-radius:12px">' . $o . '</select><p class="mxk-small" id="mxfz-bett-m" style="margin:8px 0 0;min-height:1.4em"></p></div>'
		. '<script>(function(){var s=document.getElementById("mxfz-bett"),m=document.getElementById("mxfz-bett-m");if(!s)return;s.addEventListener("change",function(){var f=new FormData();f.append("action","mxnn");f.append("o","bett");f.append("v",s.value);f.append("n",' . wp_json_encode( wp_create_nonce( 'mxnn' ) ) . ');'
		. 'fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){m.textContent=j&&j.success?"✓ Gespeichert":"Das hat nicht geklappt. Bitte versuche es noch einmal."}).catch(function(){m.textContent="Das hat nicht geklappt. Bitte versuche es noch einmal."})})})();</script>';
}

// Relax: Tagesziel je Zähler (speichert beim Auswählen, kommt danach hierher zurück)
function mxfz_relax_einst( $uid, $zurueck ) {
	if ( ! function_exists( 'mxz_liste' ) || ! function_exists( 'mxz_ziel_wahl' ) || ! function_exists( 'mxz_ziel' ) || ! function_exists( 'mxz_post_url' ) ) { return ''; }
	$h = '';
	foreach ( mxz_liste() as $c ) {
		if ( ! empty( $c['eigen'] ) ) { continue; } $wahl = mxz_ziel_wahl( $c ); if ( ! $wahl ) { continue; } $akt = (int) mxz_ziel( $uid, $c );
		$opt = ''; foreach ( $wahl as $zz ) { $opt .= '<option value="' . (int) $zz . '"' . ( (int) $zz === $akt ? ' selected' : '' ) . '>' . ( $zz ? (int) $zz : 'Kein Ziel' ) . '</option>'; }
		$h .= '<form method="post" class="mxfz-zf" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_ziel"><input type="hidden" name="z" value="' . esc_attr( $c['slug'] ) . '"><input type="hidden" name="zurueck" value="' . esc_url( $zurueck ) . '">'
			. wp_nonce_field( 'mxz_plus', '_wpnonce', true, false ) . '<label><span>' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . '</span><select name="ziel" onchange="this.form.submit()" aria-label="Tagesziel ' . esc_attr( $c['titel'] ) . '">' . $opt . '</select></label></form>';
	}
	if ( '' === $h ) { return ''; }
	return '<style>.mxfz-zf{margin:0 0 8px}.mxfz-zf label{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-weight:600}.mxfz-zf select{min-width:110px;min-height:42px;font-size:16px;border-radius:10px}</style>'
		. '<div class="mxk-card"><h3 style="margin-top:0">🎯 Tagesziele der Zähler</h3><p class="mxk-small" style="margin:0 0 10px">Tippe ein Ziel an, es wird sofort gespeichert.</p>' . $h . '</div>';
}

// ---------------------------------------------------------------------------
// Ruhepol: Datenschutz (wer darf die Ruhepol-Zahlen lesen). Gleiche Freigabe wie in KI-Analyse und bei Alma und Luna, nur an einer Stelle
// ---------------------------------------------------------------------------
function mxfz_rp_ana( $uid ) { return function_exists( 'mxan_einst' ) && in_array( 'ruhepol', (array) mxan_einst( $uid )['q'], true ); }
function mxfz_rp_alma( $uid ) { return function_exists( 'mxan_al_einst' ) && in_array( 'ruhepol', (array) mxan_al_einst( $uid ), true ); }
function mxfz_ruhepol_datenschutz( $uid ) {
	if ( ! function_exists( 'mxan_quellen' ) || ! isset( mxan_quellen()['ruhepol'] ) || ! function_exists( 'mxst_sichtbar' ) || ! mxst_sichtbar() ) { return ''; }
	$adm = user_can( (int) $uid, 'manage_options' ); $ana = mxfz_rp_ana( $uid ); $alm = mxfz_rp_alma( $uid );
	$ok = function ( $n, $t, $s, $an, $fest = false ) { return '<label class="mxan-c"><input type="checkbox" name="' . $n . '" value="1"' . ( $an ? ' checked' : '' ) . ( $fest ? ' disabled' : '' ) . '><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $s ) . '</small></span></label>'; };
	return '<div class="mxk-card"><h3 style="margin-top:0">🕊 Ruhepol: Datenschutz</h3><p class="mxk-small" style="margin:0 0 8px">Deine Ruhepol-Zahlen (Wert, Stress im Wochen-Check, gemachte Übungen) sieht nur du. Du entscheidest, ob die KI sie lesen darf. Ohne Haken bleiben sie ganz bei dir.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxfz_rp">' . wp_nonce_field( 'mxfz_rp', '_wpnonce', true, false )
		. $ok( 'ana', 'In der KI-Analyse', 'Meine Analyse darf Ruhepol mit einbeziehen', $ana )
		. $ok( 'alm', 'Bei Alma und Luna', $adm ? 'Für dich als Administratorin lesen Alma und Luna immer alles' : 'Beide dürfen Ruhepol im Gespräch kennen', $adm ? true : $alm, $adm )
		. '<button class="mxk-btn" style="margin-top:8px">Speichern</button></form></div>';
}
add_action( 'admin_post_mxfz_rp', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxfz_rp' ); $uid = get_current_user_id();
	if ( function_exists( 'mxan_einst' ) && function_exists( 'mxan_quellen' ) && isset( mxan_quellen()['ruhepol'] ) ) {
		$e = mxan_einst( $uid ); $q = array_values( array_diff( (array) $e['q'], array( 'ruhepol' ) ) ); if ( ! empty( $_POST['ana'] ) ) { $q[] = 'ruhepol'; }
		$e['q'] = $q; $e['ts'] = time(); update_user_meta( $uid, 'mxan_ok', $e );
		if ( empty( $_POST['ana'] ) && ! $q ) { delete_user_meta( $uid, 'mxan_an' ); }
		if ( function_exists( 'mxan_al_quellen' ) && ! user_can( $uid, 'manage_options' ) ) {
			$a = array_values( array_diff( (array) mxan_al_einst( $uid ), array( 'ruhepol' ) ) ); if ( ! empty( $_POST['alm'] ) ) { $a[] = 'ruhepol'; }
			update_user_meta( $uid, 'mxan_al', array( 'q' => $a, 'ts' => time() ) );
		}
	}
	wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'ruhepol', 'gespeichert' => 1 ) ) : home_url( '/' ) ); exit;
} );
