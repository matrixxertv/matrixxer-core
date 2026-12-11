<?php
/* Matrixxer Core – Modul: Beschriftung unter dem Konto-Symbol im Kopfbereich */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Schreibt klein "Login" (eingeloggt: "Konto") unter das Personen-Symbol im Kopfbereich,
 * am Desktop und am Handy (Deutsch und Englisch). Das Symbol selbst kommt vom Theme.
 */
add_action( 'wp_footer', function () {
	if ( is_admin() || is_feed() ) { return; }
	$en  = function_exists( 'mx_is_english_page' ) && mx_is_english_page();
	$txt = is_user_logged_in() ? ( $en ? 'Account' : 'Konto' ) : 'Login';
	echo '<style>'
		. '.mxlg-wrap{display:inline-flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;gap:2px!important;text-decoration:none!important}'
		. '.mxlg-t{display:block!important;font-size:11px!important;font-weight:700!important;line-height:1!important;letter-spacing:.04em;color:#fff!important;text-align:center;white-space:nowrap;margin:0!important;padding:0!important;text-transform:none}'
		. '</style>'
		. '<script>(function(){var T=' . wp_json_encode( $txt ) . ';'
		. 'function go(){var sel=["#masthead .ast-header-account-link","#masthead .ast-header-account-wrap a","#masthead .ast-account-action-login","#masthead a[href*=\"/konto\"]","#masthead a[href*=\"my-account\"]","#masthead a[href*=\"mein-konto\"]","#masthead a[href*=\"mxk_login\"]","#masthead a[href*=\"wp-login\"]"];'
		. 'var as=document.querySelectorAll(sel.join(","));for(var i=0;i<as.length;i++){var a=as[i];if(a.getAttribute("data-mxlg"))continue;'
		. 'var hat=a.querySelector("svg,i,img,.ast-icon,.dashicons");if(!hat)continue;if(a.textContent.replace(/\\s+/g,"").length>0&&!a.querySelector(".screen-reader-text"))continue;'
		. 'a.setAttribute("data-mxlg","1");a.classList.add("mxlg-wrap");var s=document.createElement("span");s.className="mxlg-t";s.textContent=T;a.appendChild(s);}}'
		. 'go();if(document.readyState!=="complete"){window.addEventListener("load",go);}setTimeout(go,800);})();</script>';
}, 20 );
