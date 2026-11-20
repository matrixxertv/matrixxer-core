<?php
/**
 * Matrixxer Core: Flüssig tippen (Präfix mxft_).
 * Mitglieder meldeten, dass es beim Schreiben (Beitrag, Traum, Tagebuch) verzögert und ruckelt.
 * Solange jemand in ein Textfeld tippt, ruhen deshalb die Dauer-Animationen und die Glas-Unschärfe der Startseite dahinter
 * (Orbit, Sterne, Leuchten). Das Aussehen ändert sich sonst nicht, nach dem Tippen läuft alles weiter.
 * Dazu gehören zwei Bremsen, die bei jeder kleinen Änderung der Seite mitliefen und jetzt gebündelt arbeiten:
 * modules/11-barrierefreiheit.php (alle Links der Seite prüfen) und modules/95-entwurf.php (alle Formulare suchen).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// :not(#mxft) hebt die Regeln über die Animationen der Startseite, die selbst mit !important gesetzt sind
function mxft_css() {
	$w = 'html.mx-tippt:not(#mxft):not(#mxft2) .mxa';
	return '<style>' . $w . ' *,' . $w . ' *::before,' . $w . ' *::after,' . $w . '::before,' . $w . '::after{animation-play-state:paused!important}'
		. $w . ',' . $w . ' *{-webkit-backdrop-filter:none!important;backdrop-filter:none!important}</style>';
}
function mxft_js() {
	return '<script>' . <<<'JS'
(function(){
 if(window.mxftJ)return;window.mxftJ=1;var H=document.documentElement,t=0;
 var feld=function(e){if(!e||!e.tagName)return false;if(e.tagName==="TEXTAREA"||e.isContentEditable)return true;if(e.tagName!=="INPUT")return false;var y=(e.type||"text").toLowerCase();return["text","search","email","url","tel","number","password"].indexOf(y)>-1};
 document.addEventListener("focusin",function(e){if(feld(e.target)){clearTimeout(t);H.classList.add("mx-tippt")}});
 document.addEventListener("focusout",function(){clearTimeout(t);t=setTimeout(function(){if(!feld(document.activeElement))H.classList.remove("mx-tippt")},250)});
})();
JS
	. '</script>';
}
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() || is_admin() ) { return; }
	echo mxft_css() . mxft_js();
}, 98 );
