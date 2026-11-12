<?php
/**
 * Besucherseite der Community (matrixxer.com/community/, ausgeloggt)
 * Neu in 1.330.0: Orbit-Kopfbereich, Entdecken (die vier kostenlosen Angebote),
 * Vorschau-Bilder der Bereiche (nachgebaut, mit Beispielinhalten, ohne private Daten),
 * Jahresweg als Zeitleiste, Anmeldung ganz unten.
 * Vorrang vor der alten Seite: mxco_gate() ruft mxgast_html() auf, wenn es sie gibt.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxgast_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	$css = <<<'CSS'
.mxg{max-width:1180px;margin:0 auto;color:#ecEAff;line-height:1.55}
.mxg *{box-sizing:border-box}
.mxg h1,.mxg h2,.mxg h3{margin:0 0 .45em;line-height:1.15;letter-spacing:-.01em}
.mxg p{margin:0 0 1em}
.mxg-sec{margin:26px 0;padding:clamp(22px,4vw,48px);border-radius:30px;position:relative;overflow:hidden}
.mxg-dark{background:radial-gradient(800px 460px at 88% 0,rgba(124,77,255,.5),transparent 62%),radial-gradient(640px 460px at 0 100%,rgba(40,90,230,.38),transparent 62%),#0b0720;color:#ecEAff}
.mxg-dark h1,.mxg-dark h2,.mxg-dark h3{color:#fff!important}
.mxg-light{background:#f6f2ff;color:#14112b;border:1px solid #d9cffa}
.mxg-light h2,.mxg-light h3{color:#1a1048!important}
.mxg-light p{color:#3b3566}
.mxg-ey{display:inline-block;margin:0 0 14px;padding:4px 14px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.25);color:#d9ccff!important;font-weight:800;font-size:12.5px;letter-spacing:.1em;text-transform:uppercase}
.mxg-light .mxg-ey{background:#fff;border-color:#e4d9ff;color:#4b2fd0!important}
.mxg-cta{display:inline-block;padding:16px 34px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important;font-weight:800;font-size:19px;text-decoration:none!important;box-shadow:0 10px 28px rgba(224,169,58,.45);transition:transform .15s,filter .15s}
.mxg-cta:hover{transform:translateY(-2px);filter:brightness(1.06)}
/* Kopfbereich */
.mxg-hero{display:grid;grid-template-columns:1.1fr 1fr;gap:clamp(18px,3vw,40px);align-items:center;padding-top:clamp(28px,4vw,54px);padding-bottom:clamp(28px,4vw,54px)}
.mxg-hero h1{font-size:clamp(30px,4.8vw,50px)!important;margin-bottom:.35em!important}
.mxg-hero .su{font-size:clamp(17px,2vw,20px);color:#d6cef5!important;max-width:560px}
.mxg-hero .fr{margin:16px 0 0;font-size:14.5px;color:#cfc6f0!important}
.mxg-hero .fr b{color:#f3d27a!important}
.mxg-von{display:flex;align-items:center;gap:12px;margin:22px 0 0;padding:10px 14px 10px 10px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18);max-width:520px}
.mxg-von img{flex:none;width:46px;height:46px;border-radius:50%;object-fit:cover;object-position:50% 28%;border:2px solid #f3d27a}
.mxg-von span{font-size:14px;line-height:1.35;color:#e4defa!important}
.mxg-von b{color:#fff!important}
/* Orbit */
.mxg-orb{--s:min(440px,86vw);--r:calc(var(--s)*.385);position:relative;width:var(--s);height:var(--s);margin:0 auto}
.mxg-rg{position:absolute;left:calc(50% - var(--r));top:calc(50% - var(--r));width:calc(var(--r)*2);height:calc(var(--r)*2);border-radius:50%;border:1.5px dashed rgba(255,255,255,.22)}
.mxg-rg.i{left:calc(50% - var(--r)*.58);top:calc(50% - var(--r)*.58);width:calc(var(--r)*1.16);height:calc(var(--r)*1.16);border-color:rgba(243,210,122,.22)}
.mxg-core{position:absolute;left:50%;top:50%;width:calc(var(--s)*.3);height:calc(var(--s)*.3);margin:calc(var(--s)*-.15) 0 0 calc(var(--s)*-.15);border-radius:50%;background:radial-gradient(circle at 36% 30%,#fff3c4,#f3d27a 45%,#e0a93a 78%);box-shadow:0 0 60px rgba(243,210,122,.65),0 0 140px rgba(243,210,122,.3);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#3a2600!important}
.mxg-core b{font-size:calc(var(--s)*.052);line-height:1.1;color:#3a2600!important}.mxg-core small{font-size:calc(var(--s)*.03);font-weight:700;color:#5a3d00!important}
.mxg-ring{position:absolute;left:0;top:0;right:0;bottom:0;animation:mxg-sp 120s linear infinite}
.mxg-pl{position:absolute;left:50%;top:50%;width:0;height:0;transform:rotate(var(--a)) translateY(calc(var(--r)*-1))}
.mxg-pi{position:absolute;left:calc(var(--s)*-.075);top:calc(var(--s)*-.075);width:calc(var(--s)*.15);height:calc(var(--s)*.15);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:calc(var(--s)*.07);background:radial-gradient(circle at 34% 28%,rgba(255,255,255,.5),rgba(124,77,255,.55) 55%,rgba(26,16,72,.95));border:1.5px solid rgba(255,255,255,.35);box-shadow:0 8px 22px rgba(0,0,0,.45);transform:rotate(calc(var(--a)*-1));animation:mxg-un 120s linear infinite}
.mxg-pi em{position:absolute;top:100%;left:50%;margin-top:4px;transform:translateX(-50%);white-space:nowrap;font-style:normal;font-weight:800;font-size:calc(var(--s)*.03 + 3px);color:#fff!important;text-shadow:0 2px 8px rgba(0,0,0,.8)}
.mxg-pi.g{background:radial-gradient(circle at 34% 28%,#fff3c4,#e0a93a 60%,#6b4a00);border-color:#f3d27a}
@keyframes mxg-sp{to{transform:rotate(360deg)}}
@keyframes mxg-un{to{transform:rotate(calc(var(--a)*-1 - 360deg))}}
/* Entdecken */
.mxg-head{max-width:760px;margin:0 auto 26px;text-align:center}
.mxg-head p{font-size:17px}
.mxg-g4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.mxg-gift{padding:20px 18px;border-radius:20px;background:#fff;border:1.5px solid #e0c373;box-shadow:0 8px 24px rgba(224,169,58,.18)}
.mxg-gift i{display:flex;align-items:center;justify-content:center;width:52px;height:52px;margin:0 0 12px;border-radius:16px;background:linear-gradient(135deg,#fbe9b4,#f3d27a);font-style:normal;font-size:28px}
.mxg-gift b{display:block;margin:0 0 4px;font-size:17px;line-height:1.25;color:#1a1048!important}
.mxg-gift span{display:block;font-size:14px;line-height:1.45;color:#4a4378!important}
.mxg-gift em{display:inline-block;margin:0 0 8px;padding:2px 10px;border-radius:999px;background:#e3f7e9;color:#1c7a3d!important;font-style:normal;font-size:11.5px;font-weight:800}
.mxg .mxg-mid{text-align:center;margin:28px 0 0}
/* Bereiche mit Vorschau */
.mxg-feat{display:grid;grid-template-columns:minmax(0,300px) minmax(0,1fr);gap:clamp(20px,4vw,56px);align-items:center;padding:clamp(22px,3.4vw,40px)}
.mxg-feat.rev{grid-template-columns:minmax(0,1fr) minmax(0,300px)}
.mxg-feat.rev .mxg-ph{order:2}
.mxg-feat h2{font-size:clamp(26px,3.4vw,38px)!important}
.mxg-feat .tx p{font-size:17px;color:#d6cef5!important;max-width:520px}
.mxg-feat .ch{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 4px}
.mxg-feat .ch i{font-style:normal;padding:5px 13px;border-radius:999px;background:rgba(243,210,122,.16);border:1px solid rgba(243,210,122,.45);color:#f3d27a!important;font-size:13.5px;font-weight:700}
.mxg-feat .nr{display:inline-block;margin:0 0 10px;color:#f3d27a!important;font-weight:800;letter-spacing:.14em;font-size:13px;text-transform:uppercase}
/* Telefon-Vorschau */
.mxg-ph{position:relative;width:min(262px,100%);aspect-ratio:9/15.2;margin:0 auto;padding:9px;border-radius:38px;background:linear-gradient(160deg,#3b2a78,#120c2e);border:2px solid rgba(255,255,255,.28);box-shadow:0 24px 60px rgba(0,0,0,.55),0 0 0 6px rgba(255,255,255,.04)}
.mxg-ph:before{content:"";position:absolute;left:50%;top:13px;width:64px;height:16px;margin-left:-32px;border-radius:10px;background:#07041a;z-index:2}
.mxg-sc{width:100%;height:100%;border-radius:30px;overflow:hidden;padding:34px 12px 12px;background:radial-gradient(260px 160px at 100% 0,rgba(124,77,255,.55),transparent 70%),#0e0828;display:flex;flex-direction:column;gap:9px;color:#ecEAff!important;font-size:12px;line-height:1.3}
.mxg-sc *{color:inherit}
.mxg-sc .t{display:flex;align-items:center;gap:6px;font-weight:800;font-size:14.5px;color:#fff!important}
.mxg-sc .c{padding:10px 11px;border-radius:14px;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.16)}
.mxg-sc .c.go{background:linear-gradient(135deg,rgba(243,210,122,.3),rgba(224,169,58,.14));border-color:rgba(243,210,122,.6)}
.mxg-sc .c small{display:block;font-size:10.5px;opacity:.8;margin-bottom:2px}
.mxg-sc .c b{display:block;font-size:14.5px;color:#fff!important}
.mxg-sc .bt{padding:10px;border-radius:12px;text-align:center;font-weight:800;font-size:13.5px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important}
.mxg-sc .ro{display:flex;gap:6px}.mxg-sc .ro>*{flex:1}
.mxg-sc .pl{display:flex;flex-wrap:wrap;gap:5px}.mxg-sc .pl i{font-style:normal;padding:3px 9px;border-radius:999px;background:rgba(124,77,255,.4);border:1px solid rgba(255,255,255,.2);font-size:10.5px;font-weight:700}
.mxg-sc .bar{display:block;height:6px;border-radius:3px;background:rgba(255,255,255,.15);margin-top:6px;overflow:hidden}.mxg-sc .bar u{display:block;height:100%;border-radius:3px;background:linear-gradient(90deg,#7c4dff,#f3d27a)}
.mxg-sc .ln{display:block;height:6px;border-radius:3px;background:rgba(255,255,255,.2);margin:6px 0 0}
.mxg-sc .tb{display:flex;gap:5px}.mxg-sc .tb i{flex:1;text-align:center;font-style:normal;padding:6px 0;border-radius:10px;background:rgba(255,255,255,.1);font-size:11px;font-weight:700}.mxg-sc .tb i.on{background:#7c4dff;color:#fff!important}
.mxg-sc .sm{display:flex;justify-content:space-between;font-size:20px}
.mxg-sc svg{display:block;width:100%;height:46px}
.mxg-ball{width:96px;height:96px;margin:6px auto 2px;border-radius:50%;background:radial-gradient(circle at 36% 30%,#fff3c4,#f3d27a 50%,#c98f20);box-shadow:0 0 40px rgba(243,210,122,.6);display:flex;align-items:center;justify-content:center;font-weight:800;color:#3a2600!important;font-size:13px;animation:mxg-atem 9s ease-in-out infinite}
@keyframes mxg-atem{0%,100%{transform:scale(.72)}45%{transform:scale(1.12)}}
/* Jahresweg */
.mxg-tl{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding:8px 2px 16px;margin:0;list-style:none;-webkit-overflow-scrolling:touch}
.mxg-tl li{position:relative;flex:0 0 232px;scroll-snap-align:start;padding:18px 16px 16px;border-radius:20px;background:#fff;border:1px solid #d9cffa;box-shadow:0 6px 18px rgba(60,40,140,.1);color:#14112b}
.mxg-tl li .n{display:flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0 0 10px;border-radius:50%;background:#5b34d1;color:#fff!important;font-weight:800}
.mxg-tl li .wo{display:inline-block;margin:0 0 6px;padding:2px 10px;border-radius:999px;background:#efe9ff;color:#3b2d86!important;font-size:12px;font-weight:800}
.mxg-tl li b{display:block;margin:0 0 4px;font-size:16px;line-height:1.3;color:#1a1048!important}
.mxg-tl li span.t{display:block;font-size:13.5px;line-height:1.45;color:#4a4378!important}
.mxg-wk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0 0 22px}
.mxg-wk div{padding:16px;border-radius:18px;background:#fff;border:1px solid #d9cffa;color:#14112b}
.mxg-wk div i{display:block;font-style:normal;font-size:28px;margin:0 0 6px}.mxg-wk div b{display:block;color:#1a1048!important;font-size:17px}.mxg-wk div span{font-size:14px;color:#4a4378!important}
/* Alles auf einen Blick */
.mxg-g4s{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.mxg-sm{display:flex;gap:10px;align-items:center;padding:11px 12px;border-radius:16px;background:#fff;border:1px solid #d9cffa;color:#14112b}
.mxg-sm i{flex:none;font-style:normal;font-size:24px;line-height:1}.mxg-sm b{display:block;font-size:14px;line-height:1.2;color:#1a1048!important}.mxg-sm span{display:block;margin-top:2px;font-size:12px;line-height:1.3;color:#4a4378!important}
.mxg-sm b em{margin-left:6px;padding:1px 7px;border-radius:999px;background:#fdeccb;color:#7a4a00!important;font-style:normal;font-size:10.5px;font-weight:800}
.mxg-anm{margin:26px 0 0;padding:clamp(22px,4vw,44px);border-radius:30px;background:linear-gradient(150deg,#241257,#120c2e);border:2px solid rgba(243,210,122,.65);color:#fff}
.mxg-anm h2{font-size:clamp(26px,3.6vw,38px)!important;color:#fff!important}
.mxg-anm .mxk-reg label,.mxg-anm .mxk-small,.mxg-anm .mxk-small a{color:#ecEAff!important}
.mxg-anm .mxk-reg input[type=text],.mxg-anm .mxk-reg input[type=email],.mxg-anm .mxk-reg input[type=password]{width:100%;max-width:100%}
.mxg-anm .mxlp-priv{background:rgba(255,255,255,.1);color:#fff!important}
.mxg-anm .vs{display:grid;grid-template-columns:1fr 1fr;gap:clamp(18px,4vw,48px);align-items:start}
.mxg-anm ul{margin:0 0 1em;padding:0;list-style:none}.mxg-anm li{display:flex;gap:10px;margin:0 0 9px;color:#e4defa!important}.mxg-anm li:before{content:"\2713";flex:none;width:24px;height:24px;border-radius:8px;background:linear-gradient(135deg,#7c4dff,#4d7cff);color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:14px}
@media(max-width:900px){.mxg-hero{grid-template-columns:minmax(0,1fr)}.mxg-hero>*{min-width:0}.mxg-hero .tx{text-align:center}.mxg-hero .su{margin-left:auto;margin-right:auto}.mxg-von{margin-left:auto;margin-right:auto;text-align:left}.mxg-g4,.mxg-g4s{grid-template-columns:repeat(2,minmax(0,1fr))}.mxg-feat,.mxg-feat.rev{grid-template-columns:1fr}.mxg-feat.rev .mxg-ph{order:0}.mxg-feat .tx{text-align:center}.mxg-feat .tx p{margin-left:auto;margin-right:auto}.mxg-feat .ch{justify-content:center}.mxg-anm .vs{grid-template-columns:1fr}}
@media(max-width:560px){.mxg-sec{border-radius:22px}.mxg-cta{display:block;text-align:center;padding:15px 18px;font-size:18px}.mxg-wk{grid-template-columns:1fr}.mxg-tl li{flex-basis:78%}.mxg-gift{padding:16px 14px}.mxg-gift i{width:44px;height:44px;font-size:24px}.mxg-gift b{font-size:15.5px}.mxg-gift span{font-size:13px}.mxg-orb{--s:min(340px,78vw)}}
@media(prefers-reduced-motion:reduce){.mxg-ring,.mxg-pi,.mxg-ball{animation:none}}
CSS;
	return '<style>' . $css . '</style>';
}

// Orbit: goldene Mitte "Heute", sieben Bereiche kreisen darum (wie auf der Startseite im BaseCamp)
function mxgast_orbit() {
	$p = array( array( '🎭', 'Beobachter', 0 ), array( '🔬', 'Nachtlabor', 51 ), array( '🔒', 'Logbuch', 103 ), array( '🌬', 'Relax', 154 ), array( '📅', '52 Wochen', 206 ), array( '💬', 'Austausch', 257 ), array( '🔭', 'Entdecken', 309 ) );
	$h = '<div class="mxg-orb" aria-hidden="true"><span class="mxg-rg"></span><span class="mxg-rg i"></span><div class="mxg-core"><b>Heute</b><small>dein Tag</small></div><div class="mxg-ring">';
	foreach ( $p as $x ) { $h .= '<div class="mxg-pl" style="--a:' . (int) $x[2] . 'deg"><div class="mxg-pi' . ( 'Entdecken' === $x[1] ? ' g' : '' ) . '">' . $x[0] . '<em>' . esc_html( $x[1] ) . '</em></div></div>'; }
	return $h . '</div></div>';
}

// Vorschau-Bilder: nachgebaut mit Beispielinhalten (keine echten Daten)
function mxgast_phone( $was ) {
	$k = '';
	if ( 'beobachter' === $was ) {
		$k = '<div class="t">🎭 Beobachter</div><div class="c go"><small>Heute · Start-Aspekt</small><b>Der Macher</b></div><div class="bt">+1 Wechsel</div><div class="pl"><i>Die Fürsorgliche</i><i>Das Kind</i><i>Der Kritiker</i></div><div class="c"><small>Trigger heute</small><b>2 erkannt</b><span class="bar"><u style="width:62%"></u></span></div><div class="c"><small>Realitätssprünge</small><b>3 diese Woche</b><span class="ln" style="width:80%"></span><span class="ln" style="width:55%"></span></div>';
	} elseif ( 'nachtlabor' === $was ) {
		$k = '<div class="t">🔬 Nachtlabor</div><div class="ro"><div class="c go"><small>Reality Check</small><b>7 / 10</b></div><div class="c"><small>Traumzeichen</small><b>4</b></div></div><div class="c"><small>Traumjournal · letzte Nacht</small><span class="ln" style="width:96%"></span><span class="ln" style="width:84%"></span><span class="ln" style="width:60%"></span><div class="pl" style="margin-top:8px"><i>Klartraum</i><i>Flug</i></div></div><div class="c"><small>28-Tage-Kurve</small><svg viewBox="0 0 200 46" preserveAspectRatio="none"><polyline fill="none" stroke="#f3d27a" stroke-width="2.5" stroke-linejoin="round" points="0,38 20,34 40,36 60,26 80,28 100,18 120,22 140,12 160,16 180,8 200,10"/></svg></div><div class="bt">Intention setzen</div>';
	} elseif ( 'logbuch' === $was ) {
		$k = '<div class="t">🔒 Logbuch</div><div class="tb"><i>Morgens</i><i class="on">Mittags</i><i>Abends</i></div><div class="c"><small>Stimmung</small><div class="sm"><span>😔</span><span>😐</span><span>🙂</span><span>😊</span><span>🤩</span></div></div><div class="c"><small>Energie</small><span class="bar"><u style="width:70%"></u></span></div><div class="c"><small>Gefühle</small><div class="pl"><i>dankbar</i><i>ruhig</i><i>neugierig</i></div></div><div class="c go"><small>Tagebuch</small><span class="ln" style="width:94%"></span><span class="ln" style="width:70%"></span></div>';
	} else {
		$k = '<div class="t">🌬 Relax</div><div class="c" style="text-align:center"><small>Atemball</small><div class="mxg-ball">Einatmen</div></div><div class="pl" style="justify-content:center"><i>Atmen</i><i>Meditation</i><i>Hypnose</i></div><div class="c"><small>Heute geübt</small><b>12 Min.</b><span class="bar"><u style="width:48%"></u></span></div><div class="bt">Zur Übung</div>';
	}
	return '<div class="mxg-ph" aria-hidden="true"><div class="mxg-sc">' . $k . '</div></div>';
}

function mxgast_bereich( $nr, $titel, $text, $chips, $was, $rev ) {
	$c = ''; foreach ( $chips as $x ) { $c .= '<i>' . esc_html( $x ) . '</i>'; }
	return '<section class="mxg-sec mxg-dark mxg-feat' . ( $rev ? ' rev' : '' ) . '">' . mxgast_phone( $was ) . '<div class="tx"><span class="nr">' . esc_html( $nr ) . '</span><h2>' . esc_html( $titel ) . '</h2><p>' . esc_html( $text ) . '</p><div class="ch">' . $c . '</div></div></section>';
}

function mxgast_html( $weeks ) {
	$pid = function_exists( 'mxco_page_id' ) ? mxco_page_id() : 0;
	$h = ( function_exists( 'mxco_info_html' ) ? mxco_info_html( $weeks, true, false, false, true ) : '' ) . ( function_exists( 'mxco_lp_css' ) ? mxco_lp_css() : '' ) . mxgast_css() . '<div class="mxg">';
	// 1. Kopfbereich
	$h .= '<section class="mxg-sec mxg-dark mxg-hero"><div class="tx"><span class="mxg-ey">Matrixxer BaseCamp · kostenlos</span><h1>Dein BaseCamp für Bewusstsein, Träume und innere Freiheit</h1>'
		. '<p class="su">Ein Jahr lang Schritt für Schritt: beobachten, träumen, zur Ruhe kommen und sich austauschen. In deinem Tempo, am Handy, in der App und am Computer.</p>'
		. '<a class="mxg-cta" href="#anmelden">Kostenlos dabei sein</a>'
		. '<p class="fr">Danach sofort freigeschaltet: <b>Seminar „Was ist die Matrix“, Light Reset, ChangeNow und Mediathek.</b></p>'
		. '<div class="mxg-von"><img src="' . esc_url( home_url( '/wp-content/uploads/2024/03/barnsteine4_v1.jpg' ) ) . '" alt="Nicki und Jonathan von der Matrixxer Academy" width="46" height="46" loading="lazy" decoding="async"><span><b>Nicki &amp; Jonathan laden dich ein.</b><br>Seit über 20 Jahren in der Bewusstseinsforschung, gemeinsam.</span></div></div>'
		. mxgast_orbit() . '</section>';
	// 2. Entdecken: die vier kostenlosen Angebote
	$h .= '<section class="mxg-sec mxg-light" id="entdecken"><div class="mxg-head"><span class="mxg-ey">Entdecken</span><h2>Sofort nach der Anmeldung für dich freigeschaltet</h2><p>Vier kostenlose Angebote warten im BaseCamp unter „Entdecken“. Ohne Kauf, ohne Umweg über andere Seiten.</p></div><div class="mxg-g4">';
	foreach ( array( array( '🎓', 'Seminar „Was ist die Matrix“', 'Ca. 8,5 Stunden Grundlagen zu Matrix, Starseeds, Erwachen und Dissoziation.' ), array( '🌟', 'Light Reset', 'Kostenlose Transmission von FLUX zur sanften Rückverbindung mit deinem inneren Licht.' ), array( '✨', 'ChangeNow', 'Kostenlose Energie-Essenz von FLUX für tägliche Impulse und Veränderung.' ), array( '🎬', 'Mediathek', 'Kongress, Interviews, Live-Meetings, Frequenzen und binaurale Beats.' ) ) as $x ) {
		$h .= '<div class="mxg-gift"><i>' . $x[0] . '</i><em>Gratis</em><b>' . esc_html( $x[1] ) . '</b><span>' . esc_html( $x[2] ) . '</span></div>';
	}
	$h .= '</div><p class="mxg-mid"><a class="mxg-cta" href="#anmelden">Kostenlos anmelden und alles freischalten</a></p></section>';
	// 3. Die Bereiche mit Vorschau
	$h .= '<div class="mxg-head" style="margin-top:34px"><h2 style="color:#fff!important">Das erwartet dich im BaseCamp</h2><p style="color:#d6cef5!important">So sehen die wichtigsten Bereiche aus. Die Vorschau zeigt Beispielinhalte.</p></div>';
	$h .= mxgast_bereich( '01 · Beobachter', 'Werde zum Beobachter deiner selbst', 'Erkenne, wann welcher Teil von dir das Steuer übernimmt. Zähle Aspektwechsel, halte Trigger, Glaubenssätze und Realitätssprünge fest und lass dir Muster zeigen.', array( 'Aspekte', 'Trigger', 'Glaubenssätze', 'Realitätssprünge' ), 'beobachter', false );
	$h .= mxgast_bereich( '02 · Nachtlabor', 'Klartraum üben, Schritt für Schritt', 'Traumjournal, Intention für die Nacht, Reality-Check-Zähler, Traumzeichen und die 28-Tage-Kurve. Dazu ein Lehrplan mit einer Übung pro Woche.', array( 'Traumjournal', 'Reality Checks', 'Intention', 'Lehrplan' ), 'nachtlabor', true );
	$h .= mxgast_bereich( '03 · Logbuch', 'Dein privates Tagebuch, das Zusammenhänge zeigt', 'Morgens, mittags und abends hältst du Stimmung, Energie, Ernährung und Gedanken fest. Nur du siehst es, und es zeigt dir, was zusammenhängt.', array( 'Tagebuch', 'Stimmung & Energie', 'Ernährung', 'Was fällt auf?' ), 'logbuch', false );
	$h .= mxgast_bereich( '04 · Relax', 'Zur Ruhe kommen', 'Atemübungen mit dem Atemball, geführte Meditationen und Hypnose. Deine Übungszeit zählt automatisch mit.', array( 'Atemball', 'Meditation', 'Hypnose' ), 'relax', true );
	// 4. Jahresweg
	$h .= '<section class="mxg-sec mxg-light"><div class="mxg-head"><span class="mxg-ey">Dein Jahresprogramm</span><h2>52 Wochen, ein Weg</h2><p>Jede Woche bekommst du einen Impuls, eine kleine Aufgabe und eine Frage. Du startest mit Woche 1, wann immer du dazukommst, und gehst in deinem Tempo.</p></div>'
		. '<div class="mxg-wk"><div><i>💡</i><b>Impuls</b><span>Ein Gedanke, der dich durch die Woche trägt.</span></div><div><i>✍️</i><b>Aufgabe</b><span>Eine kleine Übung für deinen Alltag.</span></div><div><i>❓</i><b>Frage</b><span>Zum Nachdenken und Aufschreiben.</span></div></div>';
	if ( $weeks && function_exists( 'mxco_pfade' ) ) {
		$h .= '<ol class="mxg-tl" aria-label="Die Themen deines Jahres">';
		foreach ( mxco_pfade( $weeks ) as $p ) { $h .= '<li><span class="n">' . (int) $p['nr'] . '</span><span class="wo">Woche ' . (int) $p['von'] . ' bis ' . (int) $p['bis'] . '</span><b>' . esc_html( $p['name'] ) . '</b><span class="t">' . esc_html( function_exists( 'mxco_pfad_blurb' ) ? mxco_pfad_blurb( $p['nr'] ) : '' ) . '</span></li>'; }
		$h .= '</ol>';
	}
	$h .= '</section>';
	// 5. Alles auf einen Blick
	$h .= '<section class="mxg-sec mxg-light"><div class="mxg-head"><span class="mxg-ey">Und das ist noch nicht alles</span><h2>Alles auf einen Blick</h2></div><div class="mxg-g4s">';
	foreach ( array( array( '✅', 'Heute für dich', 'Deine Liste für den Tag mit Tageskarte', '' ), array( '👤', 'Mein Fortschritt', 'Level, Abzeichen, Reise und Analyse', '' ), array( '🤝', 'Wochenchallenge', 'Ein gemeinsames Ziel jede Woche', '' ), array( '💬', 'Austausch & Beiträge', 'Lesen, teilen, antworten', '' ), array( '🎓', 'Academy', 'Wissensbibliothek mit über 130 Lektionen', 'neu' ), array( '🔮', 'FLUX', 'Deine Frage der Woche an FLUX', '' ), array( '👫', 'Buddy', 'Üben zu zweit', 'bald' ), array( '🎁', 'Geschenke', 'Nach 3, 6 und 12 Monaten', '' ) ) as $x ) {
		$h .= '<div class="mxg-sm' . ( 'neu' === $x[3] ? ' neu' : '' ) . '"><i>' . $x[0] . '</i><div><b>' . esc_html( $x[1] ) . ( $x[3] ? '<em>' . esc_html( $x[3] ) . '</em>' : '' ) . '</b><span>' . esc_html( $x[2] ) . '</span></div></div>';
	}
	$h .= '</div>';
	if ( function_exists( 'mxnw_funktionen_liste' ) ) { $h .= '<details class="mxlp-alle"><summary><span>&#128269; Alle Funktionen im Detail<small>Antippen: zu jeder Kachel siehst du, was sie kann.</small></span></summary><div class="in">' . mxnw_funktionen_liste( true ) . '</div></details>'; }
	$h .= '</section>';
	// 6. Ein Blick in die App (echte Bildschirme)
	if ( defined( 'MXC_FILE' ) ) {
		$ib = plugins_url( 'img/', MXC_FILE ); $ap = '';
		foreach ( array( 'start' => 'Deine Startseite', 'beobachter' => 'Beobachter', 'nachtlabor' => 'Nachtlabor', 'logbuch' => 'Logbuch', 'relax' => 'Relax' ) as $k => $t ) { $ap .= '<figure><img src="' . esc_url( $ib . 'app-' . $k . '.jpg' ) . '" alt="' . esc_attr( 'Matrixxer App: ' . $t ) . '" width="420" height="871" loading="lazy" decoding="async"><figcaption>' . esc_html( $t ) . '</figcaption></figure>'; }
		$h .= '<section class="mxlp-ap" aria-label="Ein Blick in die App"><h2 style="color:#fff!important">Ein Blick in die App</h2><p style="color:#d6cef5!important">So sieht das BaseCamp auf deinem Handy aus. Wische zur Seite.</p><div class="mxlp-aps">' . $ap . '</div><p style="text-align:center;margin:16px 0 0"><a class="mxk-btn" href="https://matrixxer.com/matrixxer-mobile-app/">&#128242; Matrixxer App herunterladen</a><br><span class="mxk-small" style="color:#d6cef5!important">Die App aufs Handy holen und das BaseCamp immer dabei haben.</span></p></section>';
	}
	// 7. Geschenke
	$h .= function_exists( 'mxcx_banner_html' ) ? mxcx_banner_html() : '';
	// 8. Fragen und Antworten
	$h .= '<section class="mxlp-fq" aria-label="Fragen und Antworten"><h2 style="color:#fff!important">Fragen und Antworten</h2>'
		. '<details><summary>Was kostet das BaseCamp?</summary><div class="in"><p>Nichts. Das BaseCamp, das Jahresprogramm und die Angebote unter „Entdecken“ sind kostenlos.</p></div></details>'
		. '<details><summary>Was bekomme ich nach der Anmeldung?</summary><div class="in"><p>Du hast sofort Zugriff auf das BaseCamp und auf vier kostenlose Angebote unter „Entdecken“: das Seminar „Was ist die Matrix“, den Light Reset, ChangeNow und die Mediathek. Du findest sie auch in deinem Konto unter „Meine Zugänge“.</p></div></details>'
		. '<details><summary>Ist mein Journal wirklich privat?</summary><div class="in"><p>Ja. Dein Journal und dein Logbuch bleiben privat, wenn du sie nicht ausdrücklich teilst.</p></div></details>'
		. '<details><summary>Wie läuft das Jahr ab?</summary><div class="in"><p>Nach ' . (int) ( function_exists( 'mxco_max_sek' ) ? mxco_max_sek() / DAY_IN_SECONDS : 7 ) . ' Tagen schlägt die App dir die nächste Woche vor. Du entscheidest, ob du weitergehst oder noch in der Woche bleibst. Du kannst alle Wochen jederzeit nachlesen und in den Wochen antworten, in denen du schon bist.</p></div></details>'
		. '<details><summary>Muss mich jedes Thema interessieren?</summary><div class="in"><p>Der Jahresweg baut aufeinander auf: Wer im Alltag wach ist, seine Träume erinnert und innere Blockaden löst, erlebt zum Beispiel Astralreisen leichter, klarer und tiefer. Wenn dir ein Thema mal weniger liegt, mach trotzdem mit, nimm mit, was dich weiterbringt, und geh in deinem Tempo weiter.</p></div></details></section>';
	// 9. Anmeldung ganz unten, volle Breite
	$h .= '<section class="mxg-anm mxk-card mxco-gate mxco-anm mxlp-anm" id="anmelden" style="max-width:none"><div class="vs"><div><h2>Kostenlos dabei sein</h2><p style="color:#d6cef5!important">In einer Minute angemeldet, danach ist alles freigeschaltet.</p><ul><li>BaseCamp mit allen Bereichen und dem Jahresprogramm</li><li>Seminar „Was ist die Matrix“, Light Reset, ChangeNow und Mediathek</li><li>Zugang auch in der Matrixxer App</li><li>Deine Einträge bleiben privat</li></ul></div><div>';
	$msgs = array( 'name' => 'Bitte gib deinen Vornamen ein.', 'email' => 'Bitte gib eine gültige E-Mail-Adresse ein.', 'passwort' => 'Das Passwort braucht mindestens 8 Zeichen.', 'vorhanden' => 'Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte logge dich ein.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'fehler' => 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.' );
	$err = isset( $_GET['mxk_fehler'] ) ? sanitize_key( wp_unslash( $_GET['mxk_fehler'] ) ) : '';
	if ( $err && isset( $msgs[ $err ] ) ) { $h .= '<p class="mxk-fehler">' . esc_html( $msgs[ $err ] ) . '</p>'; }
	$h .= '<form class="mxk-reg" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxk_register"><input type="hidden" name="kurs" value="' . (int) $pid . '">';
	$h .= '<p><label>Vorname<br><input type="text" name="mxk_vorname" required autocomplete="given-name"></label></p>';
	$h .= '<p><label>E-Mail-Adresse<br><input type="email" name="mxk_email" required autocomplete="email"></label></p>';
	$h .= '<p><label>Passwort (mindestens 8 Zeichen)<br><input type="password" name="mxk_pass" required minlength="8" autocomplete="new-password"></label></p>';
	$h .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="mxk_website" tabindex="-1" autocomplete="off"></label></p>';
	$h .= '<p class="mxk-small"><label class="mxlp-chk"><input type="checkbox" name="mx_newsletter_optin" value="yes"><span>Ich möchte den kostenlosen Newsletter erhalten (jederzeit abbestellbar).</span></label></p>';
	$h .= '<p><button class="mxk-btn">Kostenlos dabei sein</button></p><p class="mxlp-priv">&#128274; Dein Journal und dein Logbuch bleiben privat. Nur du siehst sie, es sei denn, du teilst etwas ausdrücklich.</p></form>';
	$h .= '<p class="mxk-small"><a href="' . esc_url( function_exists( 'mxk_login_url_for' ) ? mxk_login_url_for( $pid ) : wp_login_url() ) . '">Schon ein Konto? Einloggen</a></p></div></div></section>';
	// 10. Mentor Portal ganz unten
	$h .= function_exists( 'mxnw_portal_html' ) ? mxnw_portal_html() : '';
	// Handy: schmale Leiste unten, verschwindet am Formular
	$h .= '</div><div class="mxlp-pad"></div><div class="mxlp-bar" id="mxlp-bar"><a href="#anmelden">Kostenlos dabei sein</a></div><script>(function(){var b=document.getElementById("mxlp-bar"),f=document.getElementById("anmelden"),k=document.querySelector(".mxg-cta");if(!b||!f||!("IntersectionObserver"in window))return;var s={a:false,c:false};function u(){b.classList.toggle("weg",s.a||s.c)}new IntersectionObserver(function(e){s.a=e[0].isIntersecting;u()}).observe(f);if(k)new IntersectionObserver(function(e){s.c=e[0].isIntersecting;u()}).observe(k)})();</script>';
	return $h;
}
