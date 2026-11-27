<?php
/**
 * Matrixxer Core: Twitch-Knopf in der Social-Media-Leiste der Fußzeile (seit 1.573.40).
 * Die Leiste kommt aus dem Theme; das Skript kopiert den YouTube-Knopf, setzt ihn dahinter und macht daraus „Twitch“ (twitch.tv/matrixxertv).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	echo '<script>(function(){function go(){if(document.querySelector("a[data-mxtw]"))return true;var as=document.querySelectorAll("a[href*=\'youtube.com\'],a[href*=\'youtu.be\']"),y=null;for(var i=0;i<as.length;i++){var a=as[i];if(a.closest("nav,header,#wpadminbar,.mxn,.mxa"))continue;if(/^\s*YouTube\s*$/i.test(a.textContent)){y=a;break}}if(!y)return false;var c=y.cloneNode(true);c.setAttribute("href","https://www.twitch.tv/matrixxertv");c.setAttribute("target","_blank");c.setAttribute("rel","noopener");c.setAttribute("data-mxtw","1");c.removeAttribute("id");var sv=\'<svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" style="width:1.1em;height:1.1em"><path d="M4.3 3 3 6.5V20h4.6v2.5H10L12.5 20h3.8L21 15.3V3H4.3zm14.9 11.4-2.9 2.9h-4.6L9.2 19.7v-2.4H5.8V4.9h13.4v9.5zM16.3 8.2h-1.7v5h1.7v-5zm-4.6 0H10v5h1.7v-5z"/></svg>\';var ic=c.querySelector("svg,i,img");if(ic){var s=document.createElement("span");s.innerHTML=sv;ic.parentNode.replaceChild(s.firstChild,ic)}else{c.insertAdjacentHTML("afterbegin",sv)}var w=document.createTreeWalker(c,4),n,t=null;while((n=w.nextNode())){if(/YouTube/i.test(n.nodeValue)){t=n}}if(t)t.nodeValue=t.nodeValue.replace(/YouTube/i,"Twitch");c.setAttribute("aria-label","Twitch");var p=y.parentNode,hat=p&&p.children.length>1&&p.parentNode&&/^(ul|ol)$/i.test(p.parentNode.tagName);y.parentNode.insertBefore(c,y.nextSibling);return true}if(!go()){var n=0,iv=setInterval(function(){if(go()||++n>20)clearInterval(iv)},400)}})();</script>';
}, 99 );
