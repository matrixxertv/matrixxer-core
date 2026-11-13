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
function mxfz_farben() { return array( 'ueber' => '#7c5cff', 'logbuch' => '#2fb37a', 'beob' => '#e0709a', 'nacht' => '#3b5bdb', 'relax' => '#d9a441', 'woche' => '#0e8aa8' ); }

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
