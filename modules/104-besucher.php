<?php
/**
 * Besucherseite der Community (matrixxer.com/community/, ausgeloggt)
 * Seit 1.330.0, überarbeitet in 1.331.0 (helle Vorschau wie die echte App, Dein Tag, Ernährung, Ruhepol und Tiefengespräch): Orbit-Kopfbereich, Entdecken (die vier kostenlosen Angebote),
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
.mxg-oi{display:block;width:min(470px,100%);height:auto;margin:0 auto;border-radius:30px;border:1px solid rgba(255,255,255,.18);box-shadow:0 24px 60px rgba(0,0,0,.5)}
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
.mxg-feat.mxg-start{grid-template-columns:minmax(0,430px) minmax(0,1fr)}.mxg-feat.mxg-solo{grid-template-columns:minmax(0,1fr)}
.mxg-feat.rev{grid-template-columns:minmax(0,1fr) minmax(0,300px)}
.mxg-feat.rev .mxg-ph{order:2}
.mxg-feat h2{font-size:clamp(26px,3.4vw,38px)!important}
.mxg-feat .tx p{font-size:17px;color:#d6cef5!important;max-width:520px}
.mxg-feat .ch{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 4px}
.mxg-feat .ch i{font-style:normal;padding:5px 13px;border-radius:999px;background:rgba(243,210,122,.16);border:1px solid rgba(243,210,122,.45);color:#f3d27a!important;font-size:13.5px;font-weight:700}
.mxg-feat .nr{display:inline-block;margin:0 0 10px;color:#f3d27a!important;font-weight:800;letter-spacing:.14em;font-size:13px;text-transform:uppercase}
/* Telefon-Vorschau (hell, wie die echte App) */
.mxg-ph{position:relative;width:min(262px,100%);aspect-ratio:9/15.4;margin:0 auto;padding:8px;border-radius:38px;background:linear-gradient(160deg,#3b2a78,#120c2e);border:2px solid rgba(255,255,255,.28);box-shadow:0 24px 60px rgba(0,0,0,.55),0 0 0 6px rgba(255,255,255,.04)}
.mxg-ph.tall{aspect-ratio:9/17.2}
.mxg-ph:before{content:"";position:absolute;left:50%;top:12px;width:62px;height:15px;margin-left:-31px;border-radius:10px;background:#07041a;z-index:2}
.mxg-sc{width:100%;height:100%;border-radius:31px;overflow:hidden;background:#fff;display:flex;flex-direction:column;color:#2b2650!important;font-size:11px;line-height:1.3}
.mxg-sc *{color:inherit;box-sizing:border-box}
.mxg-sc .ab{flex:none;padding:30px 10px 7px;text-align:center;background:#d4b45e;font-weight:700;font-size:10px}.mxg-sc .ab,.mxg-sc .ab *{color:#fff!important}
.mxg-sc .bd{flex:1;min-height:0;overflow:hidden;padding:8px 10px;display:flex;flex-direction:column;gap:6px}.mxg-sc .bd>*{flex:none}
.mxg-sc .cn{display:flex;gap:4px}.mxg-sc .cn i{font-style:normal;padding:3px 8px;border-radius:9px;background:#14112b;font-weight:800;font-size:10.5px}.mxg-sc .cn i,.mxg-sc .cn i *{color:#fff!important}
.mxg-sc .h{font-weight:800;font-size:15px;color:#14112b!important;margin:2px 0 0}
.mxg-sc .in{font-size:9.5px;line-height:1.35;color:#4a4378!important}
.mxg-sc .sg{display:flex;gap:3px;padding:3px;border-radius:12px;background:#5b34d1}.mxg-sc .sg i{flex:1;text-align:center;font-style:normal;padding:5px 2px;border-radius:9px;font-weight:800;font-size:9.5px}.mxg-sc .sg i{color:#fff!important}.mxg-sc .sg i.on{background:#fff;color:#4b2fd0!important}
.mxg-sc .pp{display:flex;flex-wrap:wrap;gap:4px}.mxg-sc .pp i{font-style:normal;padding:5px 8px;border-radius:999px;border:1.5px solid #b9a6f5;background:#fff;color:#4b2fd0!important;font-weight:800;font-size:9.5px}.mxg-sc .pp i.on{background:linear-gradient(135deg,#7c4dff,#5b34d1);border-color:#5b34d1;color:#fff!important}
.mxg-sc .cd{padding:8px 9px;border-radius:12px;background:#f1edfd;border:1px solid #ddd3fa}.mxg-sc .cd b{display:block;font-size:11.5px;color:#14112b!important}.mxg-sc .cd small{display:block;font-size:9.5px;color:#4a4378!important;margin-top:2px}
.mxg-sc .fi{padding:7px 9px;border-radius:10px;background:#fff;border:1px solid #cfc3f5;font-size:10px;color:#6a6585!important}
.mxg-sc .pb{padding:9px;border-radius:12px;text-align:center;font-weight:800;font-size:11px;background:linear-gradient(135deg,#7c4dff,#4b2fd0)}.mxg-sc .pb,.mxg-sc .pb *{color:#fff!important}
.mxg-sc .gr{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}.mxg-sc .gr i{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:46px;padding:5px 2px;border-radius:10px;border:1.5px solid #b9a6f5;background:#f1edfd;font-style:normal;font-weight:800;font-size:8.5px;line-height:1.15;text-align:center;color:#2a1670!important}.mxg-sc .gr i s{text-decoration:none;font-size:14px;line-height:1}.mxg-sc .gr i.on{background:linear-gradient(135deg,#7c4dff,#5b34d1);border-color:#5b34d1;color:#fff!important}
.mxg-sc .br{display:block;height:6px;border-radius:3px;background:#e0d9f7;overflow:hidden;margin-top:5px}.mxg-sc .br u{display:block;height:100%;border-radius:3px;background:linear-gradient(90deg,#7c4dff,#c9a13b)}
.mxg-sc .ln{display:block;height:5px;border-radius:3px;background:#d9d0f6;margin:5px 0 0}
.mxg-sc .sm{display:flex;justify-content:space-between;font-size:18px;margin-top:3px}
.mxg-sc svg{display:block;width:100%;height:38px}
.mxg-sc .nv{flex:none;display:flex;justify-content:space-around;padding:6px 2px 9px;background:#d4b45e}.mxg-sc .nv i{font-style:normal;font-size:6.5px;font-weight:700;text-align:center;line-height:1.1}.mxg-sc .nv i,.mxg-sc .nv i *{color:#fff!important}.mxg-sc .nv i b{display:block;font-size:12px}
.mxg-sc .tg{display:flex;gap:3px;padding:3px;border-radius:11px;background:#ece8fb}.mxg-sc .tg i{flex:1;text-align:center;font-style:normal;padding:5px 0;border-radius:9px;font-weight:800;font-size:9.5px;color:#4a3c8f!important}.mxg-sc .tg i.on{background:#fff;color:#4b2fd0!important}
.mxg-sc .tp{display:flex;align-items:baseline;gap:6px;flex-wrap:wrap}.mxg-sc .tp b{font-size:15px;font-weight:800;color:#14112b!important}.mxg-sc .tp span{font-size:9.5px;font-weight:700;color:#4b2fd0!important}
.mxg-sc .gp{border-radius:12px;overflow:hidden;border:2px solid var(--c);background:#f6f4fd}.mxg-sc .gp h5{margin:0;padding:5px 8px;background:var(--c);display:flex;justify-content:space-between;font-size:10px;font-weight:800;line-height:1.2}.mxg-sc .gp h5,.mxg-sc .gp h5 *{color:#fff!important}.mxg-sc .gp h5 small{font-weight:600;opacity:.9;font-size:8.5px}
.mxg-sc .ug{display:grid;grid-template-columns:1fr 1fr;gap:6px;padding:6px}
.mxg-sc .tk{position:relative;display:flex;flex-direction:column;border-radius:9px;overflow:hidden;background:#241457;aspect-ratio:1/.98}.mxg-sc .tk b{display:flex;align-items:center;min-height:25px;padding:2px 6px;background:#241457;font-size:8.5px;font-weight:800;line-height:1.1}.mxg-sc .tk span{flex:1;display:flex;align-items:center;justify-content:center;font-size:23px;background:linear-gradient(160deg,var(--c),#241457)}.mxg-sc .tk small{display:block;padding:4px 6px;background:#241457;font-size:7.5px;font-weight:600}.mxg-sc .tk b,.mxg-sc .tk small{color:#fff!important}.mxg-sc .tk:after{content:"\25B6";position:absolute;right:4px;bottom:3px;width:17px;height:17px;border-radius:50%;background:#e0b040;color:#241457;font-size:6.5px;line-height:17px;text-align:center}
.mxg-sc .tk.ok{background:#8b88a0}.mxg-sc .tk.ok b,.mxg-sc .tk.ok small{background:#8b88a0}.mxg-sc .tk.ok span{background:linear-gradient(160deg,#a9a6bb,#8b88a0);filter:grayscale(1);opacity:.6}.mxg-sc .tk.ok:after{content:"\2713";background:#1a9a4a;color:#fff;font-size:11px;font-weight:800;width:20px;height:20px;line-height:20px}
.mxg-sc .nt{display:grid;grid-template-columns:100px 1fr;gap:8px;align-items:center;padding:9px;border-radius:14px;background:linear-gradient(135deg,#241457,#5b34d1)}.mxg-sc .nt,.mxg-sc .nt *{color:#fff!important}.mxg-sc .nt svg{height:auto;width:100%}.mxg-sc .nt p{margin:0;font-size:9px;line-height:1.5}.mxg-sc .nt p b{font-size:10px}
.mxg-sc .t4{display:grid;grid-template-columns:repeat(4,1fr);gap:3px}.mxg-sc .t4 i{font-style:normal;text-align:center;padding:4px 1px;border-radius:9px;border:1.5px solid #b9a6f5;background:#f1edfd;font-weight:800;font-size:7.5px;line-height:1.15;color:#2a1670!important}.mxg-sc .t4 i s{display:block;text-decoration:none;font-size:12px}.mxg-sc .t4 i.on{background:linear-gradient(135deg,#7c4dff,#5b34d1);color:#fff!important;border-color:#5b34d1}
.mxg-sc .nb{display:grid;grid-template-columns:62px 1fr 26px;gap:5px;align-items:center;font-size:8.5px;font-weight:700;color:#2a1670!important}.mxg-sc .nb s{position:relative;display:block;height:7px;border-radius:4px;background:#e0d9f7;text-decoration:none}.mxg-sc .nb s u{display:block;height:100%;border-radius:4px;background:linear-gradient(90deg,#7c4dff,#c9a13b)}.mxg-sc .nb s em{position:absolute;top:-2px;width:2px;height:11px;background:#14112b}.mxg-sc .nb span{text-align:right;color:#4a4378!important}
.mxg-ball{width:88px;height:88px;margin:4px auto 2px;border-radius:50%;background:radial-gradient(circle at 36% 30%,#fff3c4,#f3d27a 50%,#c98f20);box-shadow:0 0 30px rgba(243,210,122,.7);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;animation:mxg-atem 9s ease-in-out infinite}.mxg-ball{color:#3a2600!important}
@keyframes mxg-atem{0%,100%{transform:scale(.72)}45%{transform:scale(1.12)}}
/* Ernährung hervorgehoben */
.mxg-nu{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,300px);gap:clamp(20px,4vw,52px);align-items:center;padding:clamp(24px,4vw,48px);border:2px solid rgba(243,210,122,.75);background:radial-gradient(760px 420px at 0 0,rgba(63,154,90,.34),transparent 62%),radial-gradient(700px 460px at 100% 100%,rgba(124,77,255,.5),transparent 62%),#0b0720}
.mxg-nu .rb{display:inline-block;margin:0 0 12px;padding:5px 14px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important;font-weight:800;font-size:12.5px;letter-spacing:.08em;text-transform:uppercase}
.mxg-nu h2{font-size:clamp(26px,3.6vw,40px)!important}.mxg-nu h2 em{font-style:normal;color:#f3d27a!important}
.mxg-nu .lead{font-size:17.5px;color:#ddd5fb!important;max-width:640px}
.mxg-nf{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:18px 0 0}
.mxg-nf div{padding:13px 14px;border-radius:16px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.2)}.mxg-nf i{display:block;font-style:normal;font-size:22px;margin:0 0 4px}.mxg-nf b{display:block;font-size:15.5px;line-height:1.25;color:#fff!important;margin:0 0 3px}.mxg-nf span{display:block;font-size:13.5px;line-height:1.45;color:#d6cef5!important}
/* Tiefgänger */
.mxg-pd{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.mxg-pc{display:flex;flex-direction:column;padding:22px 20px;border-radius:24px;background:#fff;border:1.5px solid #cfc3f5;box-shadow:0 10px 28px rgba(60,40,140,.12);color:#14112b}
.mxg-pc .tag{align-self:flex-start;margin:0 0 10px;padding:3px 12px;border-radius:999px;background:#fdeccb;color:#7a4a00!important;font-size:12px;font-weight:800}
.mxg-pc i.ic{display:flex;align-items:center;justify-content:center;width:54px;height:54px;margin:0 0 10px;border-radius:17px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);font-style:normal;font-size:28px}
.mxg-pc h3{font-size:22px!important;color:#1a1048!important}.mxg-pc p{font-size:15.5px;color:#3b3566!important}
.mxg-pc ul{margin:0 0 16px;padding:0;list-style:none}.mxg-pc li{position:relative;padding:0 0 0 24px;margin:0 0 7px;font-size:14.5px;color:#2b2650!important}.mxg-pc li:before{content:"\2713";position:absolute;left:0;top:1px;width:17px;height:17px;border-radius:6px;background:#7c4dff;color:#fff;font-size:11px;font-weight:800;text-align:center;line-height:17px}
.mxg-pc .go{margin-top:auto;align-self:flex-start;padding:12px 24px;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;font-weight:800;font-size:16px;text-decoration:none!important}
.mxg-dark .mxlp-aps figcaption{color:#fff!important}.mxg-dark .mxlp-aps img{border-color:#2a1c6b}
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
.mxg-sm i{flex:none;font-style:normal;font-size:24px;line-height:1}.mxg-sm{min-width:0}@media(max-width:560px){.mxg .mxg-g4s{grid-template-columns:minmax(0,1fr)}}.mxg-sm>div{min-width:0}.mxg-sm span{overflow-wrap:anywhere}.mxg-sm b em{display:inline-block;white-space:nowrap}.mxg-sm b{display:block;font-size:14px;line-height:1.2;color:#1a1048!important;overflow-wrap:anywhere;hyphens:auto}.mxg-sm span{display:block;margin-top:2px;font-size:12px;line-height:1.3;color:#4a4378!important}
.mxg-sm b em{margin-left:6px;padding:1px 7px;border-radius:999px;background:#fdeccb;color:#7a4a00!important;font-style:normal;font-size:10.5px;font-weight:800}
.mxg-anm{margin:26px 0 0;padding:clamp(22px,4vw,44px);border-radius:30px;background:linear-gradient(150deg,#241257,#120c2e);border:2px solid rgba(243,210,122,.65);color:#fff}
.mxg-anm h2{font-size:clamp(26px,3.6vw,38px)!important;color:#fff!important}
.mxg-anm .mxk-reg label,.mxg-anm .mxk-small,.mxg-anm .mxk-small a{color:#ecEAff!important}
.mxg-anm .mxk-reg input[type=text],.mxg-anm .mxk-reg input[type=email],.mxg-anm .mxk-reg input[type=password]{width:100%;max-width:100%}
.mxg-anm .mxlp-priv{background:rgba(255,255,255,.1);color:#fff!important}
.mxg-anm .vs{display:grid;grid-template-columns:1fr 1fr;gap:clamp(18px,4vw,48px);align-items:start}
.mxg-anm ul{margin:0 0 1em;padding:0;list-style:none}.mxg-anm li{display:flex;gap:10px;margin:0 0 9px;color:#e4defa!important}.mxg-anm li:before{content:"\2713";flex:none;width:24px;height:24px;border-radius:8px;background:linear-gradient(135deg,#7c4dff,#4d7cff);color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:14px}
@media(max-width:900px){.mxg-hero{grid-template-columns:minmax(0,1fr)}.mxg-hero>*{min-width:0}.mxg-hero .tx{text-align:center}.mxg-hero .su{margin-left:auto;margin-right:auto}.mxg-von{margin-left:auto;margin-right:auto;text-align:left}.mxg-g4,.mxg-g4s{grid-template-columns:repeat(2,minmax(0,1fr))}.mxg-feat,.mxg-feat.rev,.mxg-feat.mxg-start{grid-template-columns:minmax(0,1fr)}.mxg-feat.rev .mxg-ph{order:0}.mxg-nu{grid-template-columns:minmax(0,1fr)}.mxg-nu .mxg-ph{order:-1}.mxg-pd{grid-template-columns:minmax(0,1fr)}.mxg-feat .tx{text-align:center}.mxg-feat .tx p{margin-left:auto;margin-right:auto}.mxg-feat .ch{justify-content:center}.mxg-anm .vs{grid-template-columns:1fr}}
@media(max-width:560px){.mxg-sec{border-radius:22px}.mxg-cta{display:block;text-align:center;padding:15px 18px;font-size:18px}.mxg-wk{grid-template-columns:1fr}.mxg-nf{grid-template-columns:minmax(0,1fr)}.mxg-tl li{flex-basis:78%}.mxg-gift{padding:16px 14px}.mxg-gift i{width:44px;height:44px;font-size:24px}.mxg-gift b{font-size:15.5px}.mxg-gift span{font-size:13px}.mxg-orb{--s:min(340px,78vw)}}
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

// Vorschau-Bilder: im Aussehen der echten App nachgebaut, mit Beispielinhalten (keine echten Daten)
function mxgast_phone( $was ) {
	$nv = '<div class="nv"><i><b>🏠</b>Übersicht</i><i><b>📖</b>Lernen</i><i><b>📝</b>Daily</i><i><b>☁️</b>Night</i><i><b>🌬</b>Relax</i><i><b>💬</b>Talk</i></div>';
	$cn = '<div class="cn"><i>👁 1</i><i>☀️ 3</i><i>🙏 2</i></div>';
	if ( 'tag' === $was ) {
		$tk = function ( $t, $i, $s, $ok = false ) { return '<div class="tk' . ( $ok ? ' ok' : '' ) . '"><b>' . $t . '</b><span>' . $i . '</span><small>' . $s . '</small></div>'; };
		$k = '<div class="tg"><i class="on">☀️ Daily ToDo</i><i>🧘 Ruhepol</i></div><div class="tp"><b>Dein Tag</b><span>3 von 9 erledigt</span></div><span class="br" style="margin:0"><u style="width:33%"></u></span>'
			. '<div class="gp" style="--c:#5b4fb5"><h5>📓 Logbuch<small>1 von 2</small></h5><div class="ug">' . $tk( 'Tagebuch', '📓', 'erledigt', true ) . $tk( 'Check In', '📋', 'Stimmung, Energie' ) . '</div></div>'
			. '<div class="gp" style="--c:#b5527a"><h5>🎭 Beobachter<small>1 von 2</small></h5><div class="ug">' . $tk( 'Start-Aspekt', '🎭', 'erledigt', true ) . $tk( 'Reality Check', '👁', '2 von 5' ) . '</div></div>'
			. '<div class="gp" style="--c:#2e4aa8"><h5>🌌 Nachtlabor<small>0 von 2</small></h5><div class="ug">' . $tk( 'Traum eintragen', '🌙', 'Traumjournal' ) . $tk( 'Nachtintention', '✨', '0 von 3' ) . '</div></div>';
	} elseif ( 'ernaehrung' === $was ) {
		$nb = function ( $t, $w, $m, $p ) { return '<div class="nb">' . $t . '<s><u style="width:' . $w . '%"></u><em style="left:' . $m . '%"></em></s><span>' . $p . '</span></div>'; };
		$k = '<div class="h">🍽️ Ernährung</div><div class="nt"><svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="50" fill="none" stroke="rgba(255,255,255,.22)" stroke-width="10"/><circle cx="60" cy="60" r="50" fill="none" stroke="#f3d27a" stroke-width="10" stroke-linecap="round" stroke-dasharray="314" stroke-dashoffset="92" transform="rotate(-90 60 60)"/><text x="60" y="58" text-anchor="middle" font-size="22" font-weight="800" fill="#fff">1.420</text><text x="60" y="76" text-anchor="middle" font-size="11" fill="#e6e1ff">von 2.000 kcal</text></svg><p><b>Keto</b> · Ziel heute<br>Eiweiß 96 / 110 g<br>KH netto 14 / 20 g<br>Fett 104 / 150 g</p></div>'
			. '<div class="t4"><i><s>🍽️</s>Mahlzeiten</i><i><s>💊</s>Supplemente</i><i class="on"><s>📊</s>Nährwerte</i><i><s>⚙️</s>Mein Bedarf</i></div>'
			. '<div class="cd" style="display:flex;flex-direction:column;gap:6px"><b>Nährwerte des Tages</b>' . $nb( 'Magnesium', 82, 57, '82%' ) . $nb( 'Vitamin D', 100, 40, '100%' ) . $nb( 'Kalium', 46, 85, '46%' ) . $nb( 'Omega-3', 71, 33, '71%' ) . $nb( 'Zink', 64, 50, '64%' ) . $nb( 'Vitamin B12', 90, 10, '90%' ) . '<small>Strich = Minimum · Balken bis zum Optimum</small></div>'
			. '<div class="cd"><b>Was heute zu kurz kommt</b><small>Kalium · mit Supplementen gerechnet</small></div>';
	} elseif ( 'beobachter' === $was ) {
		$k = $cn . '<div class="h">🎭 Beobachter</div><div class="in">Werde zum Beobachter deiner selbst. Nur du siehst deine Einträge.</div><div class="sg"><i class="on">🎭 Aspekte</i><i>🔀 Realitätssprünge</i></div><div class="pp"><i class="on">Eintragen</i><i>Glaubenssätze</i><i>Versöhnung &amp; Führung</i><i>⚡ Trigger</i><i>Wissen</i><i>Werkzeug</i><i>Auswertung</i></div><div class="cd"><b>🔎 Mich selbst beobachten</b><small>In welchem Aspekt bin ich gerade?</small><div class="fi" style="margin-top:6px">Aspekt auswählen …</div></div><div class="pb">🔎 Start-Aspekt festlegen</div>';
	} elseif ( 'nachtlabor' === $was ) {
		$k = $cn . '<div class="h">🔬 Nachtlabor</div><div class="pp"><i class="on">Traumjournal</i><i>Tools &amp; Dreams</i><i>Auswertung</i></div><div class="cd"><b>🌙 Traum von letzter Nacht</b><span class="ln" style="width:96%"></span><span class="ln" style="width:84%"></span><span class="ln" style="width:58%"></span><div class="pp" style="margin-top:7px"><i>Klartraum</i><i>Traumzeichen</i></div></div><div class="cd"><b>✨ Intention für die Nacht</b><small>„Heute Nacht erkenne ich, dass ich träume.“</small></div><div class="cd"><b>28-Tage-Kurve</b><svg viewBox="0 0 200 38" preserveAspectRatio="none"><polyline fill="none" stroke="#7c4dff" stroke-width="2.5" stroke-linejoin="round" points="0,32 20,28 40,30 60,22 80,24 100,15 120,18 140,10 160,13 180,6 200,8"/></svg></div><div class="pb">Traum eintragen</div>';
	} elseif ( 'logbuch' === $was ) {
		$k = $cn . '<div class="h">🔒 Logbuch</div><div class="in">Dein Tagebuch, dein Körper, deine Muster. Nur für dich.</div><div class="gr"><i class="on"><s>📓</s>Tagebuch</i><i><s>📋</s>Check In</i><i><s>🍽️</s>Ernährung</i><i><s>🌙</s>Zyklus</i><i><s>📈</s>Verlauf</i><i><s>🔍</s>Was fällt auf?</i></div><div class="cd"><b>Stimmung</b><div class="sm"><span>😔</span><span>😐</span><span>🙂</span><span>😊</span><span>🤩</span></div></div><div class="cd"><b>Energie</b><span class="br"><u style="width:70%"></u></span></div><div class="cd"><b>📓 Tagebuch</b><span class="ln" style="width:94%"></span><span class="ln" style="width:70%"></span></div>';
	} elseif ( 'academy' === $was ) {
		$ac = function ( $i, $t, $n, $w ) { return '<div class="cd"><b>' . $i . ' ' . $t . '</b><small>' . $n . ' Lektionen</small><span class="br"><u style="width:' . $w . '%"></u></span></div>'; };
		$k = '<div class="h">🎓 Academy</div><div class="in">Deine Wissensbibliothek, aufgebaut wie ein Kurs.</div>' . $ac( '🌙', 'Träume', 52, 36 ) . $ac( '🚀', 'Astralreisen', 43, 12 ) . $ac( '🌀', 'Hypnagoge Zustände', 19, 0 ) . $ac( '✨', 'Spirituelle Dissoziation', 25, 0 ) . '<div class="cd"><b>Weiter mit Lektion 17</b><small>Träume · Vertiefung</small></div><div class="pb">Lektion öffnen</div>';
	} else {
		$k = $cn . '<div class="h">🌬 Relax</div><div class="pp"><i class="on">Atmen</i><i>Meditation</i><i>Hypnose</i><i>Ruhepol</i></div><div class="cd" style="text-align:center"><b>Atemball</b><div class="mxg-ball">Einatmen</div><small>Ruhige Atmung · 5 Minuten</small></div><div class="cd"><b>Heute geübt: 12 Min.</b><span class="br"><u style="width:48%"></u></span></div><div class="pb">Übung starten</div>';
	}
	return '<div class="mxg-ph' . ( in_array( $was, array( 'tag', 'ernaehrung' ), true ) ? ' tall' : '' ) . '" aria-hidden="true"><div class="mxg-sc"><div class="ab">BaseCamp · Matrixxer Academy</div><div class="bd">' . $k . '</div>' . $nv . '</div></div>';
}

function mxgast_bereich( $nr, $titel, $text, $chips, $was, $rev ) {
	$c = ''; foreach ( $chips as $x ) { $c .= '<i>' . esc_html( $x ) . '</i>'; }
	return '<section class="mxg-sec mxg-dark mxg-feat' . ( $rev ? ' rev' : '' ) . '">' . mxgast_phone( $was ) . '<div class="tx"><span class="nr">' . esc_html( $nr ) . '</span><h2>' . esc_html( $titel ) . '</h2><p>' . esc_html( $text ) . '</p><div class="ch">' . $c . '</div></div></section>';
}

// Neue Besucherseite (seit 1.757.0): sieben Abschnitte, leuchtend, mit neuem Orbit und allen Bereichen kurz vorgestellt
function mxgast_css_neu() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	$css = <<<'CSS'
.mxg .mxn-lum{background:radial-gradient(ellipse at 50% 0,rgba(255,214,110,.5),transparent 56%),radial-gradient(circle at 8% 22%,rgba(255,70,200,.42),transparent 46%),radial-gradient(circle at 94% 72%,rgba(30,240,205,.38),transparent 46%),linear-gradient(160deg,#3d1394,#1a0b5e 56%,#0a6a62);color:#fff;border:1px solid rgba(255,226,140,.45);box-shadow:0 0 40px rgba(255,214,110,.28)}
.mxg .mxn-lum h1,.mxg .mxn-lum h2,.mxg .mxn-lum h3{color:#fff!important}
.mxg .mxn-lum p{color:#efe8ff}
.mxg-hero.mxn-lum .su{color:#f2ecff!important}
.mxg .mxn-mp{background:radial-gradient(ellipse at 50% 0,rgba(196,110,255,.7),transparent 58%),radial-gradient(circle at 92% 82%,rgba(255,70,214,.42),transparent 46%),radial-gradient(circle at 6% 70%,rgba(110,80,255,.5),transparent 46%),linear-gradient(165deg,#1d0748,#0a0121 58%,#2a0b60);color:#fff;border:2px solid #d9a8ff;box-shadow:0 0 50px rgba(190,120,255,.6),inset 0 0 60px rgba(150,80,255,.25)}.mxg .mxn-mp h2,.mxg .mxn-mp h3{color:#fff!important}.mxg .mxn-mp p{color:#efe4ff}.mxg .mxn-mp .mxg-ey{background:rgba(190,120,255,.25);border-color:#d9a8ff;color:#f1ddff!important}.mxg .mxn-mp .mxn-c{background:linear-gradient(165deg,rgba(190,120,255,.24),rgba(255,255,255,.05))}
.mxn-bt{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin:0 0 6px}
a.mxn-b2{display:inline-block;padding:15px 26px;border-radius:999px;border:1.5px solid rgba(112,255,224,.9);color:#fff!important;font-weight:800;font-size:17px;text-decoration:none!important;background:rgba(255,255,255,.1);box-shadow:0 0 18px rgba(112,255,224,.35)}
.mxg-pi.m{background:radial-gradient(circle at 34% 28%,#f1d9ff,#a35bff 58%,#3b0f85);border-color:#e3c4ff}
a.mxg-pi{text-decoration:none!important;cursor:pointer}
.mxg-orb:hover .mxg-ring{animation-play-state:paused}
.mxn-h{max-width:780px;margin:0 auto 26px;text-align:center}.mxn-h p{font-size:17.5px}
.mxn-gr{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:0 0 22px}
.mxn-t{margin:6px 0 14px;font-size:14px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#ffe27a!important}
.mxn-t.m{color:#e6c8ff!important}
.mxn-c{--c:#ffd978;padding:18px 18px 16px;border-radius:22px;background:linear-gradient(165deg,rgba(255,255,255,.17),rgba(255,255,255,.06));border:1.5px solid var(--c);box-shadow:0 0 24px rgba(255,214,110,.28);scroll-margin-top:90px}
.mxn-c.m{--c:#d9a8ff;box-shadow:0 0 24px rgba(190,120,255,.4)}
.mxn-c:target{box-shadow:0 0 0 3px #fff,0 0 36px var(--c)}
.mxn-c i{display:flex;align-items:center;justify-content:center;width:50px;height:50px;margin:0 0 10px;border-radius:15px;background:rgba(255,255,255,.16);font-style:normal;font-size:27px}
.mxn-c h3{margin:0 0 4px!important;font-size:19px}.mxn-c b{display:block;margin:0 0 8px;color:var(--c)!important;font-size:14.5px;line-height:1.35}
.mxn-c p{margin:0!important;font-size:15px;line-height:1.5}
.mxn-w{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.mxn-wc{padding:24px;border-radius:26px;background:linear-gradient(165deg,rgba(255,255,255,.17),rgba(255,255,255,.06));border:1.5px solid #ffd978;box-shadow:0 0 30px rgba(255,214,110,.35)}
.mxn-wc.m{border-color:#d9a8ff;box-shadow:0 0 30px rgba(190,120,255,.5)}
.mxn-wc .tag{display:inline-block;margin:0 0 10px;padding:3px 12px;border-radius:999px;background:#ffe27a;color:#2a1c00!important;font-size:12px;font-weight:800;letter-spacing:.06em}
.mxn-wc.m .tag{background:#c78bff;color:#1c0640!important}
.mxn-wc{display:flex;flex-direction:column}.mxn-wc ul{flex:1 1 auto;margin:0 0 16px;padding:0;list-style:none}.mxn-wc li{position:relative;display:block;margin:0 0 9px;padding-left:26px;color:#f2ecff;line-height:1.45}.mxn-wc li:before{content:"\2713";position:absolute;left:0;top:0;color:#ffe27a;font-weight:800}.mxn-wc>a.mxg-cta{align-self:flex-start}.mxn-wc.m li:before{color:#e0b6ff}
.mxn-wc{cursor:pointer;transition:box-shadow .2s,transform .2s}.mxn-wc.on{box-shadow:0 0 0 3px #fff,0 0 36px rgba(255,214,110,.75)}.mxn-wc.m.on{box-shadow:0 0 0 3px #fff,0 0 36px rgba(190,120,255,.8)}
.mxn-wc .mxn-ov{display:block;margin:14px 0 0;padding:12px 16px;border-radius:999px;text-align:center;font-size:15px;font-weight:800;color:#fff;border:1.5px solid #ffe27a;background:rgba(255,226,122,.16);box-shadow:0 0 16px rgba(255,226,122,.35)}.mxn-wc.m .mxn-ov{border-color:#e0b6ff;background:rgba(190,120,255,.22);box-shadow:0 0 16px rgba(190,120,255,.45)}.mxn-wc:hover .mxn-ov{background:rgba(255,226,122,.3)}.mxn-wc.m:hover .mxn-ov{background:rgba(190,120,255,.4)}.mxn-wc.on .mxn-ov{opacity:1;background:rgba(255,226,122,.34)}.mxn-wc.m.on .mxn-ov{background:rgba(190,120,255,.5)}.mxn-wc.on .mxn-ov:before{content:"\2713  "}.mxn-wc:hover{transform:translateY(-3px)}.mxn-wc li b{color:#fff}
.mxn-pn[hidden]{display:none!important}
.mxn-vo{display:grid;grid-template-columns:auto minmax(0,1fr);gap:22px;align-items:center}
.mxn-vo img{width:150px;height:150px;border-radius:50%;object-fit:cover;object-position:50% 28%;border:3px solid #ffe27a;box-shadow:0 0 34px rgba(255,214,110,.7)}
@media(max-width:900px){.mxn-gr{grid-template-columns:repeat(2,minmax(0,1fr))}.mxn-w{grid-template-columns:minmax(0,1fr)}}
@media(max-width:560px){.mxn-gr{grid-template-columns:minmax(0,1fr)}.mxn-vo{grid-template-columns:minmax(0,1fr);text-align:center}.mxn-vo img{margin:0 auto}.mxn-bt a{width:100%;text-align:center}}
CSS;
	return '<style>' . $css . '</style>';
}

function mxgast_orbit_neu() {
	$p = array(
		array( '🔬', 'Labor', 0, 'b-labor', 0 ), array( '🦋', 'Alma', 40, 'b-alma', 1 ), array( '🌬', 'Relax', 80, 'b-relax', 0 ),
		array( '🌙', 'Luna', 120, 'b-luna', 1 ), array( '📅', '52 Wochen', 160, 'b-wochen', 0 ), array( '🌊', 'Cognitus', 200, 'b-cognitus', 1 ),
		array( '🎓', 'Academy', 240, 'b-academy', 1 ), array( '🧭', 'Deep Dive', 280, 'b-deep', 1 ), array( '💬', 'Talk', 320, 'b-talk', 0 ),
	);
	$h = '<div class="mxg-orb"><span class="mxg-rg"></span><span class="mxg-rg i"></span><div class="mxg-core"><b>Heute</b><small>dein Tag</small></div><div class="mxg-ring">';
	foreach ( $p as $x ) { $h .= '<div class="mxg-pl" style="--a:' . (int) $x[2] . 'deg"><a class="mxg-pi' . ( $x[4] ? ' m' : '' ) . '" href="#' . esc_attr( $x[3] ) . '" aria-label="' . esc_attr( $x[1] ) . '">' . $x[0] . '<em>' . esc_html( $x[1] ) . '</em></a></div>'; }
	return $h . '</div></div>';
}

function mxgast_karten_neu( $liste, $m ) {
	$h = '<div class="mxn-gr">';
	foreach ( $liste as $x ) { $h .= '<div class="mxn-c' . ( $m ? ' m' : '' ) . '" id="' . esc_attr( $x[0] ) . '"><i>' . $x[1] . '</i><h3>' . esc_html( $x[2] ) . '</h3><b>' . esc_html( $x[3] ) . '</b><p>' . esc_html( $x[4] ) . '</p></div>'; }
	return $h . '</div>';
}

function mxgast_html( $weeks ) {
	$pid = function_exists( 'mxco_page_id' ) ? mxco_page_id() : 0;
	$h = ( function_exists( 'mxco_info_html' ) ? mxco_info_html( $weeks, true, false, false, true ) : '' ) . ( function_exists( 'mxco_lp_css' ) ? mxco_lp_css() : '' ) . mxgast_css() . mxgast_css_neu() . '<div class="mxg">';
	$login = esc_url( function_exists( 'mxk_login_url_for' ) ? mxk_login_url_for( $pid ) : wp_login_url() );
	$pp = esc_url( home_url( '/produkt/matrixxer-portal-spirituelle-entwicklung/' ) );
	// 1. Start
	$h .= '<section class="mxg-sec mxn-lum mxg-hero"><div class="tx"><span class="mxg-ey">ZERO POINT NEXXUS · BaseCamp kostenlos</span><h1>Dein Raum für Bewusstsein, Träume und innere Freiheit</h1>'
		. '<p class="su">Beobachten, träumen, zur Ruhe kommen und alte Muster verwandeln. Mit Tagesplan, Jahresweg und persönlichen Begleitern. In der App, am Handy und am Computer.</p>'
		. '<div class="mxn-bt"><a class="mxg-cta" href="#anmelden">Kostenlos dabei sein</a><a class="mxn-b2" href="' . $login . '">Ich habe schon ein Konto</a></div>'
		. '<p class="fr">Danach sofort freigeschaltet: <b>Seminar „Was ist die Matrix“, Light Reset, ChangeNow und Mediathek.</b></p></div>'
		. mxgast_orbit_neu() . '</section>';
	// 2. Alle Bereiche
	$lab = array(
		array( 'b-labor', '🔬', 'Das Labor', 'Deine fünf Hauptwerkzeuge', 'Hier arbeitest du an dir selbst: Ego und Aspekte verstehen, die Realität lenken, Nächte erforschen, den Alltag beobachten und Hellsinne wecken.' ),
		array( 'b-selbst', '🪞', 'Selbsterkenntnis', 'Wer spricht da gerade in dir?', 'Dein Rad der Aspekte, Glaubenssätze, Trigger und Versöhnung. Du lernst dein Ego kennen und führst deine Aspekte, statt von ihnen geführt zu werden.' ),
		array( 'b-matrix', '🌀', 'Matrix & Realität', 'Spring in eine andere Realität', 'Reality Switch und Traumzeichen: Du erkennst den Film, in dem du gerade spielst, und lenkst ihn bewusst um.' ),
		array( 'b-nacht', '🌙', 'Nachtlabor', 'Deine Nächte als Forschungsfeld', 'Traumjournal, Klarträume, Astralreisen und hypnagoge Zustände. Mit Nachtintention, Traumatlas und Auswertung.' ),
		array( 'b-log', '📓', 'Logbuch', 'Körper, Geist und Seele im Blick', 'Tagebuch, Check-in, Ernährung und Zyklus. Dein Verlauf zeigt dir Muster, die du allein nie siehst.' ),
		array( 'b-medial', '✨', 'Medialität', 'Hellsinne wecken', 'Hellsehen, Hellfühlen, Telepathie und Telekinese üben, Schritt für Schritt und mit eigenem Tagebuch.' ),
	);
	$bc = array(
		array( 'b-tag', '🗓', 'Mein Tag', 'Jeden Tag weißt du, was zu tun ist', 'Alles für heute als Kacheln: antippen, abhaken, zählen oder gleich eintragen.' ),
		array( 'b-relax', '🌬', 'Relax', 'Runter vom Gas, rein in die Ruhe', 'Atemball, Meditationen, Hypnose und Ruhepol-Übungen. Fünf Minuten genügen, damit dein Nervensystem aufatmet.' ),
		array( 'b-wochen', '📅', '52 Wochen', 'Ein Jahr, ein Weg', 'Jede Woche ein Impuls, eine kleine Aufgabe und eine Frage. Vom Ankommen über luzides Träumen bis zu Energie und FLUX.' ),
		array( 'b-entdecken', '🎁', 'Entdecken', 'Geschenkt für dich', 'Vier Angebote, sofort freigeschaltet: das Seminar „Was ist die Matrix“, der Light Reset, ChangeNow und die Mediathek.' ),
		array( 'b-talk', '💬', 'Talk', 'Du bist nicht allein', 'Austausch mit Menschen, die denselben Weg gehen. Fragen stellen, Erlebnisse teilen, Antworten finden.' ),
		array( 'b-finden', '🔎', 'Finden & Verstehen', 'Nichts geht verloren', 'Die intelligente Suche über alle deine Einträge. Du findest jeden Gedanken wieder und siehst, was sich wiederholt.' ),
	);
	$mp = array(
		array( 'b-alma', '🦋', 'Alma', 'Aus der Raupe wird ein Schmetterling', 'Deine Begleiterin für Ängste, Blockaden und alte Muster. Du verstehst sie, spürst sie und integrierst sie, statt gegen sie zu kämpfen. Ein Weg in Sitzungen, mit Lebenslinie, tragenden Sätzen und Stärken.' ),
		array( 'b-luna', '🌙', 'Luna', 'Luzides Träumen & Astralreisen', 'Luna begleitet dich durch die Nacht. Du lernst, im Traum aufzuwachen, Klarträume zu halten und deinen Körper bewusst zu verlassen. Mit Lehrplan und gesprochenen Abläufen, Schritt für Schritt.' ),
		array( 'b-cognitus', '🌊', 'Cognitus', 'Dissoziation & Erwachen', 'Cognitus führt dich in die spirituelle Dissoziation und ins Erwachen. Er bringt dich sicher hinein, hält dich im Moment und holt dich wieder zurück. Mit eigenen Übungen und Abläufen.' ),
		array( 'b-deep', '🧭', 'Deep Dive', 'Ego und Aspekte im Gespräch', 'Wenn dich etwas triggert, gehst du sofort in die Tiefe: vom Trigger zum Aspekt, vom Aspekt zum Glaubenssatz. Alles wird an der richtigen Stelle festgehalten.' ),
		array( 'b-mind', '🧠', 'Matrixxer AI Mind', 'Deine früheren Gespräche, nie verloren', 'Alles, was du mit deinen Begleitern besprochen hast, an einem Ort. Nachlesen, suchen und weiterdenken.' ),
		array( 'b-academy', '🎓', 'Academy', 'Wissen, das trägt', 'Unsere Wissensbibliothek, aufgebaut wie ein Kurs: Träume, Astralreisen, hypnagoge Zustände und spirituelle Dissoziation, Lektion für Lektion in deinem Tempo.' ),
		array( 'b-deutung', '🔮', 'Traumdeutung', 'Was will dir dein Traum sagen?', 'Du erzählst Luna einen Traum, und sie deutet ihn mit dir. Symbole und Muster werden über viele Nächte sichtbar.' ),
		array( 'b-ruhepol', '🧘', 'Ruhepol', 'Dein Nervensystem darf ankommen', 'Ein persönlicher Plan bringt dich in vier Wochen zur Ruhe, mit kurzen Übungen für jeden Tag.' ),
		array( 'b-seele', '🔍', 'Auswertung', 'Sieh, was sich in dir verändert', 'Alma liest, was du eingetragen hast, und zeigt dir, was sich wiederholt und wo du gewachsen bist.' ),
	);
	// 2. Zwei Welten als Reiter, darunter der Inhalt der gewählten Welt
	$h .= '<section class="mxg-sec mxn-lum" id="welten"><div class="mxn-h"><span class="mxg-ey">ZERO POINT NEXXUS · zwei Welten</span><h2>Such dir deinen Einstieg</h2><p><b>Tippe auf eine Karte</b> und sieh dir darunter alle Bereiche der Welt an.</p></div><div class="mxn-w" role="tablist">'
		. '<div class="mxn-wc on" role="tab" tabindex="0" aria-selected="true" data-w="bc"><span class="tag">KOSTENLOS</span><h3>BaseCamp</h3><p>Wach auf aus dem Autopiloten. Jeden Tag weißt du, was zu tun ist, ein ganzes Jahr lang.</p><ul><li><b>Relax:</b> Atmen, Meditieren, Runterkommen, dein Nervensystem darf aufatmen</li><li><b>Logbuch:</b> Entdecke Muster, die du allein nie siehst</li><li><b>Nachtjournal:</b> Mach deine Nächte zum Forschungsfeld, mit Klarträumen und Astralreisen</li><li><b>Selbsterkenntnis:</b> Erkenne, wer da gerade in dir spricht</li><li><b>Matrix &amp; Realität:</b> Spring in eine andere Realität und lenke deinen Film um</li><li><b>Medialität:</b> Wecke deine Hellsinne</li><li><b>Geschenkt dazu:</b> Seminar „Was ist die Matrix“ (ca. 8,5 Stunden), Light Reset, ChangeNow und Mediathek</li></ul><a class="mxg-cta" href="#anmelden">Kostenlos dabei sein</a><span class="mxn-ov">Alle Bereiche ansehen &#9662;</span></div>'
		. '<div class="mxn-wc m" role="tab" tabindex="0" aria-selected="false" data-w="mp"><span class="tag">FÜR DIE TIEFE ARBEIT</span><h3>Mentor Portal</h3><p>Persönliche Begleiter, die dich kennen und dich in die tiefste Arbeit führen. Aus dem Wissen von Nicki &amp; Jonathan.</p><ul><li><b>Verlasse deinen Körper:</b> geführte Astralreisen und Klarträume (Luna)</li><li><b>Löse Ängste und alte Muster,</b> statt gegen sie zu kämpfen (Alma)</li><li><b>Erlebe Dissoziation und Erwachen,</b> sicher begleitet (Cognitus)</li><li><b>Triggert dich etwas?</b> Verarbeite es sofort, an der Wurzel (Deep Dive)</li><li><b>Träume deuten lassen</b> und in vier Wochen zur Ruhe finden (Ruhepol)</li><li><b>Lies dich ein:</b> unsere ganze Wissensbibliothek, aufgebaut wie ein Kurs (Academy)</li><li><b>Ein Preis für alles</b></li></ul><a class="mxg-cta" href="' . $pp . '">Mehr zum Mentor Portal</a><span class="mxn-ov">Alle Bereiche ansehen &#9662;</span></div></div></section>';
	$h .= '<section class="mxg-sec mxn-lum mxn-pn" id="bereiche" data-p="bc"><div class="mxn-h"><span class="mxg-ey">Welt 1 · kostenlos</span><h2>BaseCamp</h2><p>Dein Basislager für Bewusstsein, Träume und innere Freiheit. Im Zentrum steht das Labor mit deinen fünf Hauptwerkzeugen.</p></div>'
		. mxgast_karten_neu( $lab, false ) . '<p class="mxn-t">Und dazu</p>' . mxgast_karten_neu( $bc, false ) . '</section>';
	$h .= '<section class="mxg-sec mxn-mp mxn-pn" id="mentor" data-p="mp"><div class="mxn-h"><span class="mxg-ey">Welt 2 · dein persönlicher Bereich</span><h2>Mentor Portal</h2><p>Hier wird es tief und persönlich: Begleiter, die dich kennen, dir zuhören und dich Schritt für Schritt führen. Erstellt von Nicki &amp; Jonathan aus ihrem Wissen.</p></div>'
		. mxgast_karten_neu( $mp, true ) . '</section>';
	$h .= '<script>(function(){var r=document.getElementById("welten");if(!r)return;var cs=r.querySelectorAll(".mxn-wc"),ps=document.querySelectorAll(".mxn-pn");function z(w,s){var i;for(i=0;i<cs.length;i++){var on=cs[i].getAttribute("data-w")===w;cs[i].classList.toggle("on",on);cs[i].setAttribute("aria-selected",on?"true":"false")}for(i=0;i<ps.length;i++){ps[i].hidden=ps[i].getAttribute("data-p")!==w}if(s){var t=document.querySelector(".mxn-pn[data-p="+w+"]");if(t&&t.scrollIntoView)t.scrollIntoView({behavior:"smooth",block:"start"})}}z("bc",false);for(var i=0;i<cs.length;i++){(function(c){c.addEventListener("click",function(e){if(e.target.closest&&e.target.closest("a"))return;z(c.getAttribute("data-w"),true)});c.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){if(e.target!==c)return;e.preventDefault();z(c.getAttribute("data-w"),true)}})})(cs[i])}function hs(id){var el=id&&document.getElementById(id);var p=el&&el.closest?el.closest(".mxn-pn"):null;if(p)z(p.getAttribute("data-p"),false);return !!p}document.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("a[href^=\"#\"]"):null;if(a)hs(a.getAttribute("href").slice(1))});window.addEventListener("hashchange",function(){if(hs(location.hash.slice(1))){var el=document.getElementById(location.hash.slice(1));if(el)setTimeout(function(){el.scrollIntoView({block:"center"})},30)}});if(location.hash){var el=document.getElementById(location.hash.slice(1));if(hs(location.hash.slice(1))&&el)setTimeout(function(){el.scrollIntoView({block:"center"})},60)}})();</script>';
	// 4. Gründer und Geschenke
	$h .= '<section class="mxg-sec mxn-lum"><div class="mxn-vo"><img src="' . esc_url( home_url( '/wp-content/uploads/2024/03/barnsteine4_v1.jpg' ) ) . '" alt="Nicki und Jonathan von der Matrixxer Academy" width="150" height="150" loading="lazy" decoding="async"><div><span class="mxg-ey">Von Nicki &amp; Jonathan</span><h2>Seit über 20 Jahren Bewusstseinsforschung, gemeinsam</h2><p>Aus ihrer Erfahrung mit Träumen, Astralreisen, Dissoziation und der Begleitung vieler Menschen ist dieser Raum entstanden. Alles darin ist getestet, ehrlich und für den Alltag gemacht. Und wer dabei bleibt, wird belohnt: nach 3, 6 und 12 Monaten wartet ein Geschenk.</p></div></div></section>';
	$h .= function_exists( 'mxcx_banner_html' ) ? mxcx_banner_html() : '';
	// 7. Anmeldung ganz unten, volle Breite
	$h .= '<section class="mxg-anm mxk-card mxco-gate mxco-anm mxlp-anm" id="anmelden" style="max-width:none"><div class="vs"><div><h2>Kostenlos dabei sein</h2><p style="color:#d6cef5!important">In einer Minute angemeldet, danach ist alles freigeschaltet.</p><ul><li>BaseCamp mit Tagesplan, Jahresprogramm und allen Bereichen</li><li>Seminar „Was ist die Matrix“, Light Reset, ChangeNow und Mediathek</li><li>Zugang auch in der Matrixxer App</li><li>Deine Einträge bleiben privat</li></ul></div><div>';
	$msgs = array( 'name' => 'Bitte gib deinen Vornamen ein.', 'email' => 'Bitte gib eine gültige E-Mail-Adresse ein.', 'passwort' => 'Das Passwort braucht mindestens 8 Zeichen.', 'vorhanden' => 'Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte logge dich ein.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'fehler' => 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.' );
	$err = isset( $_GET['mxk_fehler'] ) ? sanitize_key( wp_unslash( $_GET['mxk_fehler'] ) ) : '';
	if ( $err && isset( $msgs[ $err ] ) ) { $h .= '<p class="mxk-fehler">' . esc_html( $msgs[ $err ] ) . '</p>';  $h .= mxk_vorhanden_knoepfe( $err, (int) $pid ); }
	$h .= '<form class="mxk-reg" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxk_register"><input type="hidden" name="kurs" value="' . (int) $pid . '">';
	$h .= '<p><label>Vorname<br><input type="text" name="mxk_vorname" required autocomplete="given-name"></label></p>';
	$h .= '<p><label>E-Mail-Adresse<br><input type="email" name="mxk_email" required autocomplete="email"></label></p>';
	$h .= '<p><label>Passwort (mindestens 8 Zeichen)<br><input type="password" name="mxk_pass" required minlength="8" autocomplete="new-password"></label></p>';
	$h .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="mxk_website" tabindex="-1" autocomplete="off"></label></p>';
	$h .= '<p class="mxk-small"><label class="mxlp-chk"><input type="checkbox" name="mx_newsletter_optin" value="yes"><span>Ich möchte den kostenlosen Newsletter erhalten (jederzeit abbestellbar).</span></label></p>';
	$h .= '<p><button class="mxk-btn">Kostenlos dabei sein</button></p><p class="mxlp-priv">&#128274; Dein Journal und dein Logbuch bleiben privat. Nur du siehst sie, es sei denn, du teilst etwas ausdrücklich.</p></form>';
	$h .= mxk_konto_box( (int) $pid ) . '</div></div></section>';
	// 5. Fragen ganz unten
	$h .= '<section class="mxlp-fq" aria-label="Fragen und Antworten"><h2 style="color:#1a1048!important">Fragen und Antworten</h2>'
		. '<details><summary>Was kostet das BaseCamp?</summary><div class="in"><p>Nichts. Das BaseCamp, das Jahresprogramm und die Angebote unter „Entdecken“ sind kostenlos. Das Mentor Portal mit Alma, Luna, Cognitus und Deep Dive ist ein eigener Bereich, den du dazubuchen kannst.</p></div></details>'
		. '<details><summary>Was bekomme ich nach der Anmeldung?</summary><div class="in"><p>Sofort Zugriff auf das BaseCamp und auf vier kostenlose Angebote: das Seminar „Was ist die Matrix“, den Light Reset, ChangeNow und die Mediathek. Du findest sie auch in deinem Konto unter „Meine Zugänge“.</p></div></details>'
		. '<details><summary>Ist mein Journal wirklich privat?</summary><div class="in"><p>Ja. Dein Journal und dein Logbuch bleiben privat, wenn du sie nicht ausdrücklich teilst.</p></div></details>'
		. '<details><summary>Wie funktioniert das Mentor Portal?</summary><div class="in"><p>Du sprichst mit deinen Begleitern in der App oder im Browser. Sie kennen deine Einträge und führen dich Schritt für Schritt. Es gibt einen Preis für alles. Details und Preis findest du auf der Produktseite.</p></div></details>'
		. '<details><summary>Wie läuft das Jahr ab?</summary><div class="in"><p>Nach ' . (int) ( function_exists( 'mxco_max_sek' ) ? mxco_max_sek() / DAY_IN_SECONDS : 7 ) . ' Tagen schlägt die App dir die nächste Woche vor. Du entscheidest, ob du weitergehst oder noch in der Woche bleibst. Alle Wochen kannst du jederzeit nachlesen.</p></div></details>'
		. '<details><summary>Muss mich jedes Thema interessieren?</summary><div class="in"><p>Nein. Der Jahresweg baut aufeinander auf, aber du nimmst mit, was dich weiterbringt, und gehst in deinem Tempo.</p></div></details></section>';
	// Handy: schmale Leiste unten, verschwindet am Formular
	$h .= '</div><div class="mxlp-pad"></div><div class="mxlp-bar" id="mxlp-bar"><a href="#anmelden">Kostenlos dabei sein</a></div><script>(function(){var b=document.getElementById("mxlp-bar"),f=document.getElementById("anmelden"),k=document.querySelector(".mxg-cta");if(!b||!f||!("IntersectionObserver"in window))return;var s={a:false,c:false};function u(){b.classList.toggle("weg",s.a||s.c)}new IntersectionObserver(function(e){s.a=e[0].isIntersecting;u()}).observe(f);if(k)new IntersectionObserver(function(e){s.c=e[0].isIntersecting;u()}).observe(k)})();</script>';
	return $h;
}

function mxgast_html_alt( $weeks ) {
	$pid = function_exists( 'mxco_page_id' ) ? mxco_page_id() : 0;
	$h = ( function_exists( 'mxco_info_html' ) ? mxco_info_html( $weeks, true, false, false, true ) : '' ) . ( function_exists( 'mxco_lp_css' ) ? mxco_lp_css() : '' ) . mxgast_css() . '<div class="mxg">';
	// 1. Kopfbereich
	$h .= '<section class="mxg-sec mxg-dark mxg-hero"><div class="tx"><span class="mxg-ey">ZERO POINT NEXXUS · BaseCamp kostenlos</span><h1>Dein BaseCamp für Bewusstsein, Träume und innere Freiheit</h1>'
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
	// 3. Dein Tag
	$h .= mxgast_bereich( 'Dein Tag', 'Du weißt jeden Tag, was zu tun ist', 'Kein Suchen, kein Grübeln: „Dein Tag“ zeigt dir alles für heute als Kacheln, sortiert nach Bereichen. Antippen, abhaken, mitzählen oder gleich eintragen, direkt auf der Seite. Was erledigt ist, wird grau mit grünem Haken, und du bestimmst selbst, was auf deiner Liste steht.', array( 'Daily ToDo', 'Kacheln nach Bereichen', 'Abhaken & Zählen', 'Tageskarte' ), 'tag', true );
	// 4. Die Bereiche mit Vorschau
	$h .= '<div class="mxg-head" style="margin-top:34px"><h2 style="color:#1a1048!important">Das erwartet dich im BaseCamp</h2><p style="color:#3b3566!important">So sehen die wichtigsten Bereiche aus. Die Vorschau zeigt Beispielinhalte.</p></div>';
	$h .= mxgast_bereich( '01 · Beobachter', 'Werde zum Beobachter deiner selbst', 'Erkenne, wann welcher Teil von dir das Steuer übernimmt. Zähle Aspektwechsel, halte Trigger, Glaubenssätze, Widerstände und Realitätssprünge fest und lass dir Muster zeigen.', array( 'Aspekte', 'Trigger', 'Glaubenssätze', 'Widerstände', 'Realitätssprünge' ), 'beobachter', false );
	$h .= mxgast_bereich( '02 · Nachtlabor', 'Klartraum üben, Schritt für Schritt', 'Traumjournal mit Suche, Intention für die Nacht, Reality-Check-Zähler, Traumzeichen und die 28-Tage-Kurve mit Auswertung.', array( 'Traumjournal', 'Reality Checks', 'Intention', 'Auswertung' ), 'nachtlabor', true );
	$h .= mxgast_bereich( '03 · Logbuch', 'Dein privates Tagebuch, das Zusammenhänge zeigt', 'Tagebuch, Check In für Stimmung und Energie, Zyklus und Ernährung. Nur du siehst es, und „Was fällt auf?“ zeigt dir, was zusammenhängt.', array( 'Tagebuch', 'Check In', 'Zyklus', 'Was fällt auf?' ), 'logbuch', false );
	$h .= mxgast_bereich( '04 · Relax', 'Zur Ruhe kommen', 'Atemübungen mit dem Atemball, geführte Meditationen und Hypnose. Deine Übungszeit zählt automatisch mit.', array( 'Atemball', 'Box-Atmung', 'Meditation', 'Hypnose' ), 'relax', true );
	$h .= mxgast_bereich( '05 · Academy', 'Die Wissensbibliothek, aufgebaut wie ein Kurs', 'Über 130 Lektionen in vier Bereichen: Träume und Klarträume, Astralreisen, hypnagoge Zustände und spirituelle Dissoziation. Von den Grundlagen über Techniken bis zur Vertiefung, mit Erfahrungen aus der Praxis. Dein Fortschritt wird mitgezählt.', array( 'Träume', 'Astralreisen', 'Hypnagoge Zustände', 'Dissoziation' ), 'academy', false );
	// 5. Ernährung, hervorgehoben
	$h .= '<section class="mxg-sec mxg-dark mxg-nu"><div class="tx"><span class="rb">Besonders · im Logbuch</span><h2>Dein Ernährungsplan: <em>extrem ausgeklügelt</em> und <em>unabhängig vom Mainstream</em></h2><p class="lead">Kein Kalorienzähler von der Stange. Das BaseCamp rechnet auf dich persönlich, mit Zielwerten orientiert nach Dr. Eric Berg statt nach den üblichen Standardtabellen. Du siehst jeden Tag, was dein Körper bekommen hat und was noch fehlt.</p><div class="mxg-nf">';
	foreach ( array(
		array( '🥑', '7 Ernährungsformen', 'Normal, Mediterran, Low Carb, Keto, Carnivore, vegetarisch oder vegan. Die Ziele passen sich an, Kohlenhydrate zählen netto.' ),
		array( '🧬', 'Dein persönlicher Bedarf', 'Gerechnet mit Geschlecht, Alter, Gewicht, Größe, Bewegung und deinem Ziel.' ),
		array( '📊', 'Über 35 Nährwerte', 'Eiweiß, Fett, Vitamine, Mineralstoffe, Spurenelemente, Omega-3 und mehr, jeweils mit Minimum und Optimum.' ),
		array( '💊', 'Supplemente zählen mit', 'Einmal anlegen, Anzahl über den Tag verteilen. Die Inhaltsstoffe fließen in deinen Tagesbedarf ein.' ),
		array( '🍽️', 'Eintragen wie im Alltag', 'Über 200 Lebensmittel mit Stück, Scheibe oder Handvoll. Häufige Mahlzeiten speicherst du als Vorlage.' ),
		array( '🔍', 'Fasten und Zusammenhänge', 'Intermittierendes Fasten gehört dazu. „Was fällt auf?“ zeigt, wie dein Essen mit Energie und Stimmung zusammenhängt.' ),
	) as $x ) { $h .= '<div><i>' . $x[0] . '</i><b>' . esc_html( $x[1] ) . '</b><span>' . esc_html( $x[2] ) . '</span></div>'; }
	$h .= '</div></div>' . mxgast_phone( 'ernaehrung' ) . '</section>';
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
	foreach ( array( array( '✅', 'Dein Tag', 'Alles für heute als Kacheln', '' ), array( '👤', 'Mein Fortschritt', 'Serie, Level, Abzeichen, alle Auswertungen', '' ), array( '🤝', 'Wochenchallenge', 'Ein gemeinsames Ziel jede Woche', '' ), array( '💬', 'Austausch & Beiträge', 'Lesen, teilen, antworten', '' ), array( '🎓', 'Academy', 'Wissensbibliothek mit über 130 Lektionen', 'neu' ), array( '🔮', 'FLUX', 'Deine Frage der Woche an FLUX', '' ), array( '🍽️', 'Ernährung', 'Nährwerte, Supplemente, Fasten', 'neu' ) ) as $x ) {
		$h .= '<div class="mxg-sm' . ( 'neu' === $x[3] ? ' neu' : '' ) . '"><i>' . $x[0] . '</i><div><b>' . esc_html( $x[1] ) . ( $x[3] ? '<em>' . esc_html( $x[3] ) . '</em>' : '' ) . '</b><span>' . esc_html( $x[2] ) . '</span></div></div>';
	}
	$h .= '</div>';
	if ( function_exists( 'mxnw_funktionen_liste' ) ) { $h .= '<details class="mxlp-alle"><summary><span>&#128269; Alle Funktionen im Detail<small>Antippen: zu jeder Kachel siehst du, was sie kann.</small></span></summary><div class="in">' . mxnw_funktionen_liste( true ) . '</div></details>'; }
	$h .= '</section>';
	// Für Tiefgänger: im BaseCamp enthalten, aber kostenpflichtig
	$ru = home_url( '/produkt/nervensystem-beruhigen-ruhepol/' );
	$h .= '<section class="mxg-sec mxg-light"><div class="mxg-head"><span class="mxg-ey">Für alle, die tiefer gehen wollen</span><h2>Ruhepol und Tiefengespräch</h2><p>Beide sind direkt im BaseCamp eingebaut. Sie gehören nicht zum kostenlosen Teil, du kannst sie dazubuchen, wenn du so weit bist.</p></div><div class="mxg-pd">'
		. '<div class="mxg-pc"><span class="tag">Im BaseCamp · kostenpflichtig</span><i class="ic">🧘</i><h3>Ruhepol: dein Nervensystem-Reset</h3><p>Raus aus dem Überlebensmodus, in vier Wochen und in deinem Tempo.</p><ul><li>Stress-Check mit deinem Ruhepol-Wert</li><li>Persönlicher 4-Wochen-Plan mit Übungen für jeden Tag</li><li>Werkzeugkasten mit über 100 Übungen und Atemtraining</li><li>15 gesprochene Meditationen, jede kurz und lang</li><li>Check und Notbremse kannst du kostenlos ausprobieren</li></ul><a class="go" href="' . esc_url( $ru ) . '">Mehr zu Ruhepol</a></div>'
		. '<div class="mxg-pc"><span class="tag">Im BaseCamp · kostenpflichtig</span><i class="ic">💬</i><h3>Tiefengespräch</h3><p>Wenn dich etwas triggert, verarbeitest du es sofort, statt es mit dir herumzutragen.</p><ul><li>Geführtes Gespräch im Beobachter, Schritt für Schritt</li><li>Vom Aspekt über den Trigger bis zum Glaubenssatz</li><li>Alles wird an den richtigen Stellen festgehalten</li><li>Erstellt von Nicki &amp; Jonathan aus ihrem Wissen, die KI führt das Gespräch</li></ul><a class="go" href="' . esc_url( home_url( '/produkt/matrixxer-portal-spirituelle-entwicklung/' ) ) . '">Mehr im Mentor Portal</a></div>'
		. '</div>' . ( function_exists( 'mxnw_portal_html' ) ? mxnw_portal_html() : '' ) . '</section>';
	// 6. Echte Startseite (Bildschirmfoto) und die App
	$oi = defined( 'MXC_FILE' ) && file_exists( dirname( MXC_FILE ) . '/img/basecamp-orbit.jpg' ) ? '<img class="mxg-oi" loading="lazy" src="' . esc_url( plugins_url( 'img/basecamp-orbit.jpg', MXC_FILE ) ) . '" alt="So sieht die Startseite im BaseCamp aus: die Bereiche kreisen um deine Aufgaben für heute" width="920" height="1004" decoding="async">' : '';
	$h .= '<section class="mxg-sec mxg-dark mxg-feat' . ( $oi ? ' mxg-start' : ' mxg-solo' ) . '">' . $oi . '<div class="tx"><span class="nr">Deine Startseite</span><h2>So sieht dein BaseCamp aus</h2><p>Alle Bereiche kreisen um deinen Tag. Ein Tipp in die Mitte und du siehst, was heute ansteht. Im Browser am Computer, am Handy und in der App.</p></div></section>';
	if ( defined( 'MXC_FILE' ) ) {
		$ib = plugins_url( 'img/', MXC_FILE ); $ap = '';
		foreach ( array( 'start' => 'Deine Startseite', 'entdecken' => 'Entdecken', 'beobachter' => 'Beobachter', 'nachtlabor' => 'Nachtlabor', 'logbuch' => 'Logbuch', 'wochen' => '52 Wochen', 'academy' => 'Academy', 'relax' => 'Relax', 'flux' => 'FLUX', 'austausch' => 'Austausch' ) as $k => $t ) { $ap .= '<figure><img src="' . esc_url( $ib . 'app-' . $k . '.jpg' ) . '" alt="' . esc_attr( 'Matrixxer App: ' . $t ) . '" width="420" height="830" loading="lazy" decoding="async"><figcaption>' . esc_html( $t ) . '</figcaption></figure>'; }
		$h .= '<section class="mxg-sec mxg-dark"><div class="mxlp-ap" style="margin:0" aria-label="Ein Blick in die App"><h2 style="color:#fff!important">Ein Blick in die App</h2><p style="color:#d6cef5!important">Echte Bildschirme aus der Matrixxer App. Wische zur Seite.</p><div class="mxlp-aps">' . $ap . '</div><p style="text-align:center;margin:18px 0 0"><a class="mxg-cta" href="https://matrixxer.com/matrixxer-mobile-app/">&#128242; Matrixxer App herunterladen</a></p></div></section>';
	}
	// 7. Geschenke
	$h .= function_exists( 'mxcx_banner_html' ) ? mxcx_banner_html() : '';
	// 8. Fragen und Antworten
	$h .= '<section class="mxlp-fq" aria-label="Fragen und Antworten"><h2 style="color:#1a1048!important">Fragen und Antworten</h2>'
		. '<details><summary>Was kostet das BaseCamp?</summary><div class="in"><p>Nichts. Das BaseCamp, das Jahresprogramm und die Angebote unter „Entdecken“ sind kostenlos. Ruhepol, das Tiefengespräch und das Mentor Portal sind vertiefende Bereiche, die du dazubuchen kannst. Sie sind kostenpflichtig.</p></div></details>'
		. '<details><summary>Was bekomme ich nach der Anmeldung?</summary><div class="in"><p>Du hast sofort Zugriff auf das BaseCamp und auf vier kostenlose Angebote unter „Entdecken“: das Seminar „Was ist die Matrix“, den Light Reset, ChangeNow und die Mediathek. Du findest sie auch in deinem Konto unter „Meine Zugänge“.</p></div></details>'
		. '<details><summary>Ist mein Journal wirklich privat?</summary><div class="in"><p>Ja. Dein Journal und dein Logbuch bleiben privat, wenn du sie nicht ausdrücklich teilst.</p></div></details>'
		. '<details><summary>Wie läuft das Jahr ab?</summary><div class="in"><p>Nach ' . (int) ( function_exists( 'mxco_max_sek' ) ? mxco_max_sek() / DAY_IN_SECONDS : 7 ) . ' Tagen schlägt die App dir die nächste Woche vor. Du entscheidest, ob du weitergehst oder noch in der Woche bleibst. Du kannst alle Wochen jederzeit nachlesen und in den Wochen antworten, in denen du schon bist.</p></div></details>'
		. '<details><summary>Muss mich jedes Thema interessieren?</summary><div class="in"><p>Der Jahresweg baut aufeinander auf: Wer im Alltag wach ist, seine Träume erinnert und innere Blockaden löst, erlebt zum Beispiel Astralreisen leichter, klarer und tiefer. Wenn dir ein Thema mal weniger liegt, mach trotzdem mit, nimm mit, was dich weiterbringt, und geh in deinem Tempo weiter.</p></div></details></section>';
	// 9. Anmeldung ganz unten, volle Breite
	$h .= '<section class="mxg-anm mxk-card mxco-gate mxco-anm mxlp-anm" id="anmelden" style="max-width:none"><div class="vs"><div><h2>Kostenlos dabei sein</h2><p style="color:#d6cef5!important">In einer Minute angemeldet, danach ist alles freigeschaltet.</p><ul><li>BaseCamp mit allen Bereichen und dem Jahresprogramm</li><li>Seminar „Was ist die Matrix“, Light Reset, ChangeNow und Mediathek</li><li>Zugang auch in der Matrixxer App</li><li>Deine Einträge bleiben privat</li></ul></div><div>';
	$msgs = array( 'name' => 'Bitte gib deinen Vornamen ein.', 'email' => 'Bitte gib eine gültige E-Mail-Adresse ein.', 'passwort' => 'Das Passwort braucht mindestens 8 Zeichen.', 'vorhanden' => 'Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte logge dich ein.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'fehler' => 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.' );
	$err = isset( $_GET['mxk_fehler'] ) ? sanitize_key( wp_unslash( $_GET['mxk_fehler'] ) ) : '';
	if ( $err && isset( $msgs[ $err ] ) ) { $h .= '<p class="mxk-fehler">' . esc_html( $msgs[ $err ] ) . '</p>';  $h .= mxk_vorhanden_knoepfe( $err, (int) $pid ); }
	$h .= '<form class="mxk-reg" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxk_register"><input type="hidden" name="kurs" value="' . (int) $pid . '">';
	$h .= '<p><label>Vorname<br><input type="text" name="mxk_vorname" required autocomplete="given-name"></label></p>';
	$h .= '<p><label>E-Mail-Adresse<br><input type="email" name="mxk_email" required autocomplete="email"></label></p>';
	$h .= '<p><label>Passwort (mindestens 8 Zeichen)<br><input type="password" name="mxk_pass" required minlength="8" autocomplete="new-password"></label></p>';
	$h .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="mxk_website" tabindex="-1" autocomplete="off"></label></p>';
	$h .= '<p class="mxk-small"><label class="mxlp-chk"><input type="checkbox" name="mx_newsletter_optin" value="yes"><span>Ich möchte den kostenlosen Newsletter erhalten (jederzeit abbestellbar).</span></label></p>';
	$h .= '<p><button class="mxk-btn">Kostenlos dabei sein</button></p><p class="mxlp-priv">&#128274; Dein Journal und dein Logbuch bleiben privat. Nur du siehst sie, es sei denn, du teilst etwas ausdrücklich.</p></form>';
	$h .= mxk_konto_box( (int) $pid ) . '</div></div></section>';
	// Handy: schmale Leiste unten, verschwindet am Formular
	$h .= '</div><div class="mxlp-pad"></div><div class="mxlp-bar" id="mxlp-bar"><a href="#anmelden">Kostenlos dabei sein</a></div><script>(function(){var b=document.getElementById("mxlp-bar"),f=document.getElementById("anmelden"),k=document.querySelector(".mxg-cta");if(!b||!f||!("IntersectionObserver"in window))return;var s={a:false,c:false};function u(){b.classList.toggle("weg",s.a||s.c)}new IntersectionObserver(function(e){s.a=e[0].isIntersecting;u()}).observe(f);if(k)new IntersectionObserver(function(e){s.c=e[0].isIntersecting;u()}).observe(k)})();</script>';
	return $h;
}

// Überschrift der Seite: "Zero Point Nexxus: Dein Weg raus aus der Matrix" statt nur "Community" (Seitenüberschrift und Browser-Reiter)
add_filter( 'the_title', function ( $t, $id = 0 ) {
	if ( is_admin() || ! function_exists( 'mxco_page_id' ) || ! $id || (int) $id !== mxco_page_id() || ! in_the_loop() || ! is_main_query() ) { return $t; }
	return 'Community' === trim( wp_strip_all_tags( (string) $t ) ) ? 'Zero Point Nexxus: Dein Weg raus aus der Matrix' : $t;
}, 10, 2 );
add_filter( 'document_title_parts', function ( $p ) {
	if ( function_exists( 'mxco_is_page' ) && mxco_is_page() && isset( $p['title'] ) && 'Community' === trim( (string) $p['title'] ) ) { $p['title'] = 'Zero Point Nexxus: Dein Weg raus aus der Matrix'; }
	return $p;
} );
