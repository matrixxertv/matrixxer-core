<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * 1.705.0 Mentor-Portal-Startseite "Durch welches Portal gehst du heute?"
 * Zwei Welten: links die Matrix (Alma, Luna), rechts die Nicht-Matrix (Cognitus), in der Mitte Matrixxer als Schwelle.
 * Jeder Bereich ist ein eigenes Tor (mxp_tor_svg). Zugang und Schloss wie bisher in mxp_tore_html().
 */
// Academy im BaseCamp zeigen? Standard nein (seit 1.705.1 gehört sie zu Matrixxer im Mentor Portal). Option mxp_academy_im_basecamp = 1 holt sie zurück.
function mxps_academy_bc() { return '1' === (string) get_option( 'mxp_academy_im_basecamp', '0' ); }
function mxps_tor_leer( $farbe, $sym ) {
	return '<svg viewBox="0 0 100 130" aria-hidden="true" focusable="false"><ellipse cx="50" cy="123" rx="30" ry="4.5" fill="' . $farbe . '" opacity=".45"/><path d="M20 116V58C20 34 36 20 50 8C64 20 80 34 80 58V116z" fill="rgba(255,255,255,.1)" stroke="' . $farbe . '" stroke-width="2.4" stroke-linejoin="round"/><path d="M28 116V59C28 41 39 29 50 19C61 29 72 41 72 59V116" fill="none" stroke="' . $farbe . '" stroke-opacity=".5"/><g transform="translate(50 66) scale(1.9)" fill="none" stroke="' . $farbe . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $sym . '</g></svg>';
}
function mxps_css() {
	return '<style>'
	. 'html:has(.mxps){background:#05030f!important}body:has(.mxps),body:has(.mxps) :is(#page,.site,#content,.site-content,.ast-container,#primary,.site-main,main,article,.entry-content,.ast-article-single,.ast-plain-container,.mxk.mxco){background:transparent!important;background-image:none!important;box-shadow:none!important}'
	. '.mxco-titel:has(+ .mxps),.mxps .mxco-titel{display:none!important}'
	. '@keyframes mxpsrain{from{transform:translateY(-50%)}to{transform:translateY(0)}}@keyframes mxpsspin{to{transform:translate(-50%,-50%) rotate(360deg)}}@keyframes mxpspulse{0%,100%{box-shadow:0 0 26px var(--c),0 0 60px -10px var(--c)}50%{box-shadow:0 0 44px var(--c),0 0 100px 0 var(--c)}}@keyframes mxpstw{0%,100%{opacity:.15;transform:translateY(0)}50%{opacity:1;transform:translateY(-8px)}}@keyframes mxpsrift{0%,100%{opacity:.75}50%{opacity:1}}'
	. '.mxps{position:relative;box-sizing:border-box;margin:6px 0 16px;border-radius:26px;overflow:hidden;color:#fff;font-family:Inter,system-ui,sans-serif;border:1.5px solid rgba(240,200,98,.45);box-shadow:0 18px 50px rgba(0,0,0,.5)}.mxps *{box-sizing:border-box}'
	. '.mxps-w{position:relative;display:grid;grid-template-columns:1fr 1fr;gap:0;background:linear-gradient(90deg,#020d07 0 50%,#fff3d6 50% 100%)}'
	. '.mxps-gr{position:absolute;left:0;right:0;top:0;z-index:6;text-align:center;padding:34px 12px 0;pointer-events:none}.mxps-gr small{display:block;font-size:.7rem;font-weight:800;letter-spacing:.22em;text-transform:uppercase;color:#f0c862;text-shadow:0 0 10px #000}.mxps-gr h2{margin:4px 0 0;font:700 clamp(1.3rem,2.4vw,1.9rem)/1.1 Georgia,"Times New Roman",serif;color:#f6efe0;text-shadow:0 0 14px #000,0 0 30px #000}'
	. '.mxps-l,.mxps-r{position:relative;overflow:hidden;padding:98px 16px 62px;display:flex;flex-direction:column;gap:10px}'
	. '.mxps-l{background:radial-gradient(circle at 30% 40%,#07301c,#020d07 70%)}.mxps-r{background:radial-gradient(circle at 70% 45%,#fff,#fff0cf 45%,#b7c4ff 100%);justify-content:center}'
	. '.mxps-rain{position:absolute;inset:0;overflow:hidden;pointer-events:none}.mxps-rain:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(2,13,7,.2),rgba(2,13,7,.8))}.mxps-rain i{position:absolute;top:0;width:14px;font:normal 14px/17px monospace;color:#3cff9a;word-break:break-all;text-align:center;text-shadow:0 0 8px #3cff9a;animation:mxpsrain linear infinite}'
	. '.mxps-ray{position:absolute;left:50%;top:48%;width:1400px;height:1400px;transform:translate(-50%,-50%);border-radius:50%;background:repeating-conic-gradient(from 0deg,rgba(255,255,255,.75) 0 6deg,rgba(255,255,255,0) 6deg 18deg);opacity:.55;animation:mxpsspin 90s linear infinite;pointer-events:none}'
	. '.mxps-sp{position:absolute;border-radius:50%;background:#fff;box-shadow:0 0 10px 2px #fff,0 0 18px 4px #b9c8ff;animation:mxpstw 5s ease-in-out infinite;pointer-events:none}'
	. '.mxps-rift{position:absolute;left:50%;top:0;bottom:0;width:6px;margin-left:-3px;z-index:3;background:linear-gradient(180deg,#3cff9a,#fff 45%,#d9b95f);box-shadow:0 0 30px 10px rgba(255,255,255,.55),0 0 80px 22px rgba(160,190,255,.45);animation:mxpsrift 4s ease-in-out infinite;pointer-events:none}'
	. '.mxps-lb{position:absolute;top:12px;font-size:.58rem;font-weight:800;letter-spacing:.2em;text-transform:uppercase;z-index:7}.mxps-lb.a{left:16px;color:#3cff9a}.mxps-lb.b{right:16px;color:#3b4fa0}'
	. '.mxps .mxps-c{position:relative;z-index:4;display:flex;flex-direction:row;gap:14px;align-items:center;text-align:left;padding:10px 14px;border-radius:18px;border:1px solid var(--c);background:var(--bg);box-shadow:0 0 40px -12px var(--c);color:var(--t)}'
	. '.mxps-c>div:last-child{flex:1 1 auto;min-width:0}'
	. '.mxps-f{position:relative;flex:none;width:92px;height:126px;border-radius:999px 999px 14px 14px;border:2px solid var(--c);overflow:hidden;animation:mxpspulse 5s ease-in-out infinite;background:#000}.mxps-f img{display:block;width:100%;height:100%;object-fit:cover}'
	. '.mxps .mxps-nm{margin:0;padding:0;border:0;font:700 clamp(1.4rem,2vw,1.9rem)/1.05 Georgia,"Times New Roman",serif;color:var(--t)!important;text-align:inherit}.mxps .mxps-sb{margin:2px 0 4px;font-size:.78rem;line-height:1.2;color:var(--m)!important;text-align:inherit}'
	. '.mxps-gs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px;width:100%}'
	. '.mxps .mxps-g{position:relative;display:flex;flex-direction:column;align-items:center;gap:2px;min-width:0;padding:5px 2px 4px;border-radius:12px;border:1px solid transparent;background:none;color:var(--t)!important;text-decoration:none!important;font:600 .74rem/1.15 Inter,system-ui,sans-serif;text-align:center;cursor:pointer;transition:.25s;-webkit-tap-highlight-color:transparent}.mxps .mxps-g:hover,.mxps .mxps-g:focus-visible{border-color:var(--c);background:rgba(255,255,255,.08);transform:translateY(-3px)}.mxps .mxps-g svg{display:block;width:46px;height:auto;overflow:visible;transition:filter .25s}.mxps .mxps-g:hover svg{filter:drop-shadow(0 0 12px var(--c))}.mxps .mxps-g span{min-height:2.3em;display:flex;align-items:center;color:var(--t)!important}'
	. '.mxps-lk{position:absolute;top:1px;right:6px;width:18px;height:18px;border-radius:50%;background:#120c2e;border:1px solid rgba(243,210,122,.85);display:grid;place-items:center}.mxps-lk svg{width:10px!important;height:10px!important}'
	. '.mxps .mxps-g.ok:after{content:"";position:absolute;top:5px;right:10px;width:8px;height:8px;border-radius:50%;background:#5ff0a4;box-shadow:0 0 8px #5ff0a4}'
	. '.mxps .mxps-cog{flex-direction:column;text-align:center;gap:4px;padding:14px 16px}.mxps-cog .mxps-f{width:140px;height:186px}.mxps-cog .mxps-gs{grid-template-columns:repeat(2,minmax(0,110px));justify-content:center;gap:8px}.mxps-cog .mxps-g svg{width:52px}.mxps-cog .mxps-cb{min-width:0;flex:1}.mxps-cog .mxps-nm{font-size:2.3rem;margin-top:6px}.mxps-cog .mxps-sb{margin:0 0 6px}'
	. '.mxps-m{position:relative;z-index:8;display:flex;justify-content:center;margin-top:-52px;padding:0 16px 12px;background:none}.mxps-m .mxps-c{max-width:640px;width:100%}.mxps-m img.mxps-ph{width:150px;flex:none;filter:drop-shadow(0 0 22px rgba(217,185,95,.7))}'
	. '.mxps-m .mxps-c{overflow:hidden;background:radial-gradient(circle at 88% 18%,rgba(150,200,255,.22),transparent 38%),radial-gradient(1px 1px at 12% 22%,#fff,transparent),radial-gradient(1px 1px at 34% 78%,#cfe3ff,transparent),radial-gradient(1.5px 1.5px at 52% 30%,#fff,transparent),radial-gradient(1px 1px at 70% 70%,#fff,transparent),radial-gradient(1px 1px at 93% 62%,#cfe3ff,transparent),linear-gradient(135deg,#04040f,#0a0a22 60%,#060616)}'
	. '.mxps-m .mxps-c:before{content:"";position:absolute;top:12px;right:26px;width:5px;height:5px;margin:-2px;border-radius:50%;background:#fff;box-shadow:0 0 6px 2px #fff,0 0 18px 6px #9cc8ff,0 0 40px 12px rgba(120,170,255,.5);animation:mxpsfl 4s ease-in-out infinite;z-index:0}'
	. '.mxps-m .mxps-c:after{content:"";position:absolute;top:12px;right:6px;width:44px;height:1px;background:linear-gradient(90deg,transparent,#cfe3ff,transparent);box-shadow:0 0 6px #9cc8ff;z-index:0;pointer-events:none}.mxps-m .mxps-c>*{position:relative;z-index:1}'
	. '.mxps-m .mxps-c>small.mxps-sir{position:absolute;top:24px;right:8px;font:700 .31rem/1 Inter,system-ui,sans-serif;letter-spacing:.18em;text-transform:uppercase;color:#e4f0ff;opacity:1;white-space:nowrap;text-shadow:0 0 6px #9cc8ff;pointer-events:none}.mxps-kap{position:relative;flex:none;width:200px;height:142px;border-radius:96px 96px 16px 16px;border:2px solid rgba(190,225,255,.75);overflow:hidden;background:radial-gradient(ellipse at 50% 30%,rgba(120,190,255,.35),rgba(10,20,50,.9) 70%);box-shadow:0 0 26px rgba(120,190,255,.45),inset 0 0 22px 4px rgba(190,225,255,.5)}'
	. '.mxps-kap img{position:absolute;left:4%;bottom:12px;width:92%;height:auto;display:block;-webkit-mask-image:linear-gradient(90deg,transparent,#000 14%,#000 86%,transparent),linear-gradient(180deg,transparent 0,#000 7%,#000 84%,transparent);-webkit-mask-composite:source-in;mask-image:linear-gradient(90deg,transparent,#000 14%,#000 86%,transparent),linear-gradient(180deg,transparent 0,#000 7%,#000 84%,transparent);mask-composite:intersect;filter:saturate(.9) brightness(.95)}'
	. '.mxps-ms{position:absolute;left:-20%;right:-20%;bottom:-10px;height:46%;background:radial-gradient(ellipse at 50% 100%,rgba(210,235,255,.75),transparent 65%);animation:mxpsmist 7s ease-in-out infinite;pointer-events:none}'
	. '.mxps-kap:before{content:"";position:absolute;inset:0;z-index:3;background:linear-gradient(115deg,rgba(255,255,255,.28) 0,rgba(255,255,255,0) 28%,rgba(255,255,255,0) 62%,rgba(255,255,255,.12) 78%,rgba(255,255,255,0) 90%);pointer-events:none}'
	. '.mxps-kb{position:absolute;left:0;right:0;bottom:0;z-index:4;height:16px;display:flex;align-items:center;justify-content:center;gap:9px;background:linear-gradient(180deg,#11182e,#05070f);border-top:1px solid rgba(190,225,255,.6)}.mxps-kb u{width:6px;height:6px;border-radius:50%;background:#7cc4ff;box-shadow:0 0 8px #7cc4ff;animation:mxpsfl 3s ease-in-out infinite}.mxps-kb u:nth-child(2){animation-delay:.8s}.mxps-kb u:nth-child(3){background:#5ff0a4;box-shadow:0 0 8px #5ff0a4;animation-delay:1.6s}'
	. '@keyframes mxpsfl{0%,100%{opacity:.35}50%{opacity:1}}@keyframes mxpsmist{0%,100%{transform:translateX(-4%);opacity:.7}50%{transform:translateX(4%);opacity:1}}'
	. '.mxps-h{position:absolute;left:50%;top:50%;z-index:20;transform:translate(-50%,-50%) scale(.9);opacity:0;pointer-events:none;padding:12px 22px;border-radius:14px;background:#f3d27a;color:#2a1c00;font-weight:800;white-space:nowrap;box-shadow:0 8px 28px rgba(0,0,0,.5);transition:.25s}.mxps-h.an{opacity:1;transform:translate(-50%,-50%) scale(1)}'
	. '.mxps-bd{padding:0 16px 10px}.mxps-bd .mxp-bud{margin:0!important}'
	. '@media(max-width:899px){.mxps-w{grid-template-columns:1fr;background:#020d07}.mxps-rift{display:none}.mxps-l{padding:6px 8px 6px;gap:6px}.mxps-r{padding:6px 8px 52px}.mxps-lb{position:relative;top:auto;left:auto;right:auto;display:block;text-align:center;font-size:.6rem;margin:2px 0 4px}.mxps-lb.a,.mxps-lb.b{left:auto;right:auto}.mxps-r{position:relative;z-index:5;border-top:3px solid #fff;box-shadow:0 -6px 22px 4px rgba(255,255,255,.6),0 -14px 46px 8px rgba(160,190,255,.45)}.mxps-r:before{content:"";position:absolute;left:0;right:0;top:0;height:3px;background:linear-gradient(90deg,#3cff9a,#fff 50%,#d9b95f);z-index:6;animation:mxpsrift 4s ease-in-out infinite}.mxps-gr{position:relative;z-index:6;padding:14px 12px 8px;background:#020d07}.mxps-gr h2{font-size:1.2rem}'
	. '.mxps .mxps-c{padding:8px 10px;gap:10px}.mxps-f{width:60px;height:84px}.mxps .mxps-nm{font-size:1.2rem}.mxps .mxps-sb{font-size:.7rem;margin:1px 0 2px}.mxps .mxps-g{font-size:.64rem;padding:3px 1px}.mxps .mxps-g svg{width:36px}'
	. '.mxps .mxps-cog{flex-direction:row;text-align:left;gap:10px;padding:8px 10px}.mxps-cog .mxps-f{width:60px;height:84px}.mxps-cog .mxps-gs{grid-template-columns:repeat(3,minmax(0,1fr));justify-content:stretch;gap:4px}.mxps-cog .mxps-g svg{width:40px}.mxps .mxps-cog .mxps-nm{font-size:1.2rem;margin-top:0}.mxps .mxps-cog .mxps-sb{margin:1px 0 2px}'
	. '.mxps-m{margin-top:-46px;padding:0 6px 8px}.mxps-kap{width:118px;height:100px;border-radius:60px 60px 12px 12px}.mxps-kb{height:12px}.mxps-kb u{width:4px;height:4px}.mxps-bd{padding:0 10px 8px}}'
	. '@media(min-width:900px) and (max-height:820px){.mxps-l,.mxps-r{padding-top:92px;gap:8px}.mxps-f{width:78px;height:106px}.mxps-cog .mxps-f{width:120px;height:160px}.mxps .mxps-g svg{width:40px}.mxps-kap{width:170px;height:122px}}'
	. '</style>';
}
function mxps_html() {
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$alle_zu = '0' !== (string) get_option( 'mxp_tore_schloss', '1' ) && ! in_array( 'portal', mxp_freigaben(), true );
	$dk = function_exists( 'mxdk_ok' ) && mxdk_ok() && function_exists( 'mxbo_url' );
	$td = function_exists( 'mxtd_ok' ) && mxtd_ok() && function_exists( 'mxkt_url' );
	$an = function_exists( 'mxan_zugang' ) && mxan_zugang() && function_exists( 'mxan_karte_html' );
	$rp_voll = function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' );
	$adm = current_user_can( 'manage_options' );
	$schloss = '<svg viewBox="0 0 24 24" fill="none" stroke="#f3d27a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>';
	$sym = array(
		'analyse' => '<path d="M-8 7V-7M-8 7H8M-5 3l3.5-4 3 2.5L7 -4"/>', 'traum' => '<path d="M-9 0s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6z"/><circle r="2.5"/>',
		'academy' => '<path d="M-9 -3L0 -8l9 5-9 5z"/><path d="M-5 0v5c3 2 7 2 10 0V0"/>', 'ruhe' => '<circle r="8"/><circle r="2.5"/>', 'verlernen' => '<circle r="8"/><path d="M-5 -5l10 10"/>',
	);
	$a_id = function_exists( 'mxacd_url' ) ? mxacd_url() : mxco_url( array( 'ansicht' => 'academy' ) );
	$tor = function ( $label, $svg, $url, $farbe, $text, $offen = false ) use ( $alle_zu, $schloss ) {
		$zu = ! $offen && ( $alle_zu || '' === $url );
		$in = $svg . ( $zu ? '<i class="mxps-lk" role="img" aria-label="gesperrt">' . $schloss . '</i>' : '' ) . '<span>' . $label . '</span>';
		$st = '--c:' . $farbe . ';--t:' . $text;
		return ( '' !== $url && ! $zu ) || ( $offen && '' !== $url ) ? '<a class="mxps-g' . ( $offen ? ' ok' : '' ) . '" style="' . $st . '" href="' . esc_url( $url ) . '">' . $in . '</a>' : '<button type="button" class="mxps-g" style="' . $st . '" data-mxps-zu="1">' . $in . '</button>';
	};
	$u = function ( $f ) { return esc_url( plugins_url( 'img/' . $f, MXC_FILE ) ); };
	$al = '#f0c987'; $lu = '#8fa0ff'; $co = '#3b4fa0'; $go = '#d9b95f';
	$alma = $tor( 'Wandel', mxp_tor_svg( 'wandel' ), mxp_hat_zugang( 'wandel' ) ? mxp_url( 'transformation' ) : '', $al, '#fff4de' )
		. $tor( 'Deep Dive', mxp_tor_svg( 'durchlauf' ), $dk ? mxp_teil_url( 'deepdive' ) : '', $al, '#fff4de' )
		. $tor( 'Meine Analyse', mxps_tor_leer( $al, $sym['analyse'] ), $an ? mxp_url( 'analyse' ) : '', $al, '#fff4de' );
	$luna = $tor( 'Klartraum', mxp_tor_svg( 'klartraum' ), mxp_hat_zugang( 'klartraum' ) ? mxp_url( 'klartraum' ) : '', $lu, '#eef0ff' )
		. $tor( 'Traumdeutung', mxps_tor_leer( $lu, $sym['traum'] ), $td ? mxkt_url( array( 'v' => 'deutung' ) ) : '', $lu, '#eef0ff' )
		. $tor( 'Astralreisen', mxp_tor_svg( 'astral' ), isset( $akt['astral'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : '', $lu, '#eef0ff' );
	$dis = isset( $akt['dissoziation'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : '';
	$cog = $tor( 'Dissoziation', mxp_tor_svg( 'dissoziation' ), $dis, $co, '#141a4a' )
		. $tor( 'Erwachen', mxps_tor_leer( $co, $sym['verlernen'] ), '' !== $dis ? add_query_arg( 'sv', '1', $dis ) : '', $co, '#141a4a' );
	$mat = $tor( 'Academy', mxps_tor_leer( $go, $sym['academy'] ), $a_id, $go, '#f6efe0', true )
		. $tor( 'AI Mind', mxp_tor_svg( 'wissen' ), mxp_hat_zugang( 'wissen' ) ? mxp_url( 'wissen' ) : '', $go, '#f6efe0' )
		. $tor( 'Ruhepol', mxps_tor_leer( $go, $sym['ruhe'] ), $rp_voll ? mxst_url() : home_url( '/produkt/nervensystem-beruhigen-ruhepol/' ), $go, '#f6efe0', true );
	// Matrix-Code-Regen (feste Zeichenfolge, keine Zufallswerte, damit die Seite gleich bleibt)
	$z = array( '0', '1', 'ア', 'イ', 'ウ', 'エ', 'オ', 'カ', 'キ', 'ク', 'ケ', 'コ', 'サ', 'シ', 'ス', 'セ', 'ソ', 'タ', 'チ', 'ツ' ); $rain = '';
	for ( $i = 0; $i < 30; $i++ ) { $t = ''; for ( $j = 0; $j < 60; $j++ ) { $t .= $z[ ( $i * 7 + $j * 13 + $i * $j ) % 20 ]; } $rain .= '<i style="left:' . ( $i * 22 ) . 'px;animation-duration:' . ( 10 + ( $i * 7 ) % 13 ) . 's;animation-delay:-' . ( ( $i * 5 ) % 17 ) . 's;opacity:' . ( 0.3 + ( ( $i * 3 ) % 6 ) / 10 ) . '">' . $t . '</i>'; }
	$sp = ''; for ( $i = 0; $i < 18; $i++ ) { $sp .= '<b class="mxps-sp" style="left:' . ( 6 + ( $i * 37 ) % 90 ) . '%;top:' . ( 8 + ( $i * 53 ) % 84 ) . '%;width:' . ( 2 + $i % 3 ) . 'px;height:' . ( 2 + $i % 3 ) . 'px;animation-delay:-' . ( ( $i * 3 ) % 6 ) . 's"></b>'; }
	$us = wp_get_current_user(); $vn = trim( (string) strtok( (string) $us->display_name, ' ' ) );
	$std = (int) wp_date( 'G' ); $gr = $std < 5 ? 'Gute Nacht' : ( $std < 11 ? 'Guten Morgen' : ( $std < 18 ? 'Hallo' : 'Guten Abend' ) );
	$h = mxps_css() . '<section class="mxps" aria-label="Mentor Portal"><div class="mxps-gr"><small>&#129517; ' . esc_html( $gr . ( '' !== $vn ? ', ' . $vn : '' ) ) . '</small><h2>Durch welches Portal gehst du heute?</h2></div>';
	$h .= '<div class="mxps-w"><div class="mxps-rift" aria-hidden="true"></div>';
	$h .= '<div class="mxps-l"><div class="mxps-rain" aria-hidden="true">' . $rain . '</div><div class="mxps-lb a">Die Matrix: verstehen, um sie zu verlassen</div>';
	$h .= '<div class="mxps-c" style="--c:' . $al . ';--bg:rgba(30,18,16,.92);--t:#fff4de;--m:#e6cfa5"><div class="mxps-f" style="--c:' . $al . '"><img src="' . $u( 'alma-bild2.jpg' ) . '" alt="Alma" loading="lazy"></div><div><h3 class="mxps-nm">Alma</h3><p class="mxps-sb">Dich kennenlernen</p><div class="mxps-gs">' . $alma . '</div></div></div>';
	$h .= '<div class="mxps-c" style="--c:' . $lu . ';--bg:rgba(11,16,48,.93);--t:#eef0ff;--m:#b9c2f0"><div class="mxps-f" style="--c:' . $lu . '"><img src="' . $u( 'luna-gesicht.jpg' ) . '" alt="Luna" loading="lazy"></div><div><h3 class="mxps-nm">Luna</h3><p class="mxps-sb">Die Nacht erforschen</p><div class="mxps-gs">' . $luna . '</div></div></div></div>';
	$h .= '<div class="mxps-r"><div class="mxps-ray" aria-hidden="true"></div>' . $sp . '<div class="mxps-lb b">Nicht Matrix: die Portale nach draußen</div>';
	$h .= '<div class="mxps-c mxps-cog" style="--c:' . $co . ';--bg:rgba(255,255,255,.88);--t:#141a4a;--m:#2f3a78"><div class="mxps-f" style="--c:#7f8fe0"><img src="' . $u( 'cognitus.jpg' ) . '" alt="Cognitus" loading="lazy"></div><div class="mxps-cb"><h3 class="mxps-nm">Cognitus</h3><p class="mxps-sb">Dich verlernen</p><div class="mxps-gs">' . $cog . '</div></div></div></div>';
	$h .= '<div class="mxps-m"><div class="mxps-c" style="--c:' . $go . ';--bg:rgba(8,6,22,.96);--t:#f6efe0;--m:#cdbfa3"><small class="mxps-sir">Sirius B</small><div class="mxps-kap"><img src="' . $u( 'nicki-jonathan-kapsel.png' ) . '" alt="Nicki und Jonathan" loading="lazy"><i class="mxps-ms"></i><b class="mxps-kb"><u></u><u></u><u></u></b></div><div><h3 class="mxps-nm" style="color:' . $go . '!important">Matrixxer</h3><p class="mxps-sb">Die Matrix verstehen, um sie zu verlassen</p><div class="mxps-gs">' . $mat . '</div></div></div></div>';
	$bb = function_exists( 'mxp_bud_balken' ) ? mxp_bud_balken() : '';
	$h .= '<div class="mxps-h" role="status" aria-live="polite">Ab 2027 verfügbar</div>' . ( '' !== $bb ? '<div class="mxps-bd" style="background:#05030f;padding-top:10px">' . $bb . '</div>' : '' ) . '</section>';
	return $h . '<script>(function(){if(window.mxpsJs)return;window.mxpsJs=1;var t;document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-mxps-zu]"):null;if(!b)return;e.preventDefault();var h=b.closest(".mxps").querySelector(".mxps-h");if(!h)return;h.classList.add("an");clearTimeout(t);t=setTimeout(function(){h.classList.remove("an")},2600)})})();</script>';
}
