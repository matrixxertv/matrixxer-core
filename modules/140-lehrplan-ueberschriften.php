<?php
/* Matrixxer Core – Modul: Lehrplan als reine Überschriftenliste (Kapitel und Lektionen) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Knopf „📋 Lehrplan“ in der Kopfzeile von Klartraum mit Luna, Astralreisen mit Luna, Wandel mit Alma und Erwachen mit Cognitus.
 * Er öffnet eine Karte mit allen Kapiteln und Lektionen, nur die Überschriften. Dissoziation hat die Liste schon im Reiter „Lehrplan“.
 * Die Daten kommen aus den Bereichen selbst, es steht nichts doppelt im Code.
 */
function mxlp_daten() {
	$o = array();
	if ( function_exists( 'mxkt_ok' ) && mxkt_ok() && function_exists( 'mxkt_plan' ) ) {
		$k = array(); foreach ( mxkt_plan() as $m ) { $l = array(); foreach ( $m['items'] as $it ) { $l[] = (string) $it[2]; } $k[] = array( (string) $m['titel'], $l ); }
		$o['klartraum'] = $k;
	}
	if ( function_exists( 'mxas_ok' ) && mxas_ok() && function_exists( 'mxas_klassen' ) ) {
		$k = array(); foreach ( mxas_klassen() as $kid => $m ) { if ( 'ke' === $kid ) { continue; } $l = array(); foreach ( $m[2] as $it ) { $l[] = (string) $it[1]; } $k[] = array( (string) $m[0], $l ); }
		$o['astral'] = $k;
	}
	if ( function_exists( 'mxdz_ok' ) && mxdz_ok() && function_exists( 'mxacd_c_dissoziation' ) ) {
		$c = mxacd_c_dissoziation(); $k = array();
		foreach ( (array) ( $c['gruppen'] ?? array() ) as $g ) { $l = array(); foreach ( $g[1] as $x ) { $l[] = (string) $x['t']; } $k[] = array( (string) $g[0], $l ); }
		if ( $k ) { $o['dissoziation'] = $k; }
	}
	if ( function_exists( 'mxtf_ok' ) && mxtf_ok() && function_exists( 'mxtf_programm' ) ) {
		$k = array(); foreach ( mxtf_programm() as $m ) { $l = array(); foreach ( $m['sitzungen'] as $s ) { $l[] = (string) $s['titel']; } $k[] = array( (string) $m['titel'], $l ); }
		$o['wandel'] = $k;
	}
	if ( function_exists( 'mxew_ok' ) && mxew_ok() && function_exists( 'mxew_stufen' ) ) {
		$s = mxew_stufen(); $t = function ( $a ) use ( $s ) { $l = array(); foreach ( $a as $i ) { if ( isset( $s[ $i ] ) ) { $l[] = (string) $s[ $i ][0]; } } return $l; };
		$o['erwachen'] = array(
			array( 'Kapitel 1: Das Ich erkennen', $t( array( 1, 2 ) ) ),
			array( 'Kapitel 2: Beobachten und erkennen', $t( array( 3, 4, 5, 6 ) ) ),
			array( 'Kapitel 3: Die Welt und das Loslassen', $t( array( 7, 8 ) ) ),
			array( 'Kapitel 4: Im Alltag', $t( array( 9 ) ) ),
		);
	}
	return $o;
}
add_action( 'wp_footer', function () {
	if ( is_admin() || ! is_user_logged_in() || ! isset( $_GET['ansicht'] ) ) { return; }
	$d = mxlp_daten(); if ( ! $d ) { return; }
	echo '<style>.mxlp-b{display:inline-flex;align-items:center;gap:6px;margin:0 0 0 10px;padding:6px 14px;border-radius:99px;border:1px solid rgba(255,255,255,.5);background:linear-gradient(135deg,#f3d98a,#d9ad45);color:#1a1200!important;font:700 13px/1 inherit;cursor:pointer;text-decoration:none!important;vertical-align:middle}'
		. '.mxlp-o{position:fixed;inset:0;z-index:999999;background:rgba(5,3,14,.78);display:flex;align-items:center;justify-content:center;padding:14px}'
		. '.mxlp-k{background:#0b0818;color:#f4efe4;border:1px solid #8a7440;border-radius:20px;max-width:640px;width:100%;max-height:88vh;overflow:auto;padding:18px 20px;box-sizing:border-box}'
		. '.mxlp-k h3{margin:0 0 4px;color:#e8c76a;font-size:20px}.mxlp-k h4{margin:16px 0 4px;color:#e8c76a;font-size:15px}.mxlp-k ol{margin:0 0 0 22px;padding:0}.mxlp-k li{margin:0 0 3px;font-size:14px;line-height:1.4;color:#f4efe4}'
		. '.mxlp-x{float:right;border:1px solid #8a7440;background:transparent;color:#e8c76a;border-radius:99px;padding:5px 12px;font-weight:700;cursor:pointer}</style>'
		. '<script>(function(){var D=' . wp_json_encode( $d ) . ';'
		. 'function wo(){var a=[["klartraum",".mxkt-gr","Klartraum","Klartraum mit Luna"],["astral","#mxas .mxas-k","","Astralreisen mit Luna"],["erwachen","#mxew .mxew-k","","Erwachen mit Cognitus"],["dissoziation","#mxdz .mxdz-k","","Dissoziation mit Cognitus"],["wandel",".mxb-hl","Wandel","Wandel mit Alma"]];return a}'
		. 'function auf(key,tit){var L=D[key];if(!L)return;var o=document.createElement("div");o.className="mxlp-o";var h="<div class=\"mxlp-k\" role=\"dialog\" aria-modal=\"true\"><button type=\"button\" class=\"mxlp-x\">Schließen</button><h3>Lehrplan kompakt: "+tit+"</h3>";'
		. 'L.forEach(function(c){h+="<h4></h4><ol>"+c[1].map(function(){return "<li></li>"}).join("")+"</ol>"});o.innerHTML=h+"</div>";'
		. 'var hs=o.querySelectorAll("h4"),ols=o.querySelectorAll("ol");L.forEach(function(c,i){hs[i].textContent=c[0];var li=ols[i].querySelectorAll("li");c[1].forEach(function(t,j){li[j].textContent=t})});'
		. 'function zu(){if(o.parentNode)o.parentNode.removeChild(o)}o.addEventListener("click",function(e){if(e.target===o||e.target.className==="mxlp-x")zu()});document.addEventListener("keydown",function k(e){if(e.key==="Escape"){zu();document.removeEventListener("keydown",k)}});document.body.appendChild(o)}'
		. 'function go(){wo().forEach(function(w){var k=w[0];if(!D[k])return;var e=document.querySelector(w[1]);if(!e||e.querySelector(".mxlp-b"))return;if(w[2]){var h2=e.querySelector("h2");if(!h2||h2.textContent.indexOf(w[2])<0||h2.textContent.indexOf("Deep Dive")>=0)return}'
		. 'var b=document.createElement("button");b.type="button";b.className="mxlp-b";b.textContent="📋 Lehrplan kompakt";b.addEventListener("click",function(ev){ev.preventDefault();ev.stopPropagation();auf(k,w[3])});var h=e.querySelector("h2");(h&&h.parentNode?h.parentNode:e).appendChild(b)})}'
		. 'go();try{new MutationObserver(go).observe(document.body,{childList:true,subtree:true})}catch(e){}setTimeout(go,600);})();</script>';
}, 30 );
