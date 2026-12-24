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





.mxg-ey{display:inline-block;margin:0 0 14px;padding:4px 14px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.25);color:#d9ccff!important;font-weight:800;font-size:12.5px;letter-spacing:.1em;text-transform:uppercase}

.mxg-cta{display:inline-block;padding:16px 34px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important;font-weight:800;font-size:19px;text-decoration:none!important;box-shadow:0 10px 28px rgba(224,169,58,.45);transition:transform .15s,filter .15s}
.mxg-cta:hover{transform:translateY(-2px);filter:brightness(1.06)}
/* Kopfbereich */
.mxg-hero{display:grid;grid-template-columns:1.1fr 1fr;gap:clamp(18px,3vw,40px);align-items:center;padding-top:clamp(28px,4vw,54px);padding-bottom:clamp(28px,4vw,54px)}
.mxg-hero h1{font-size:clamp(30px,4.8vw,50px)!important;margin-bottom:.35em!important}
.mxg-hero .su{font-size:clamp(17px,2vw,20px);color:#d6cef5!important;max-width:560px}
.mxg-hero .fr{margin:16px 0 0;font-size:14.5px;color:#cfc6f0!important}
.mxg-hero .fr b{color:#f3d27a!important}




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









/* Bereiche mit Vorschau */









/* Telefon-Vorschau (hell, wie die echte App) */































@keyframes mxg-atem{0%,100%{transform:scale(.72)}45%{transform:scale(1.12)}}
/* Ernährung hervorgehoben */






/* Tiefgänger */








/* Jahresweg */






.mxg-wk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0 0 22px}
.mxg-wk div{padding:16px;border-radius:18px;background:#fff;border:1px solid #d9cffa;color:#14112b}
.mxg-wk div i{display:block;font-style:normal;font-size:28px;margin:0 0 6px}.mxg-wk div b{display:block;color:#1a1048!important;font-size:17px}.mxg-wk div span{font-size:14px;color:#4a4378!important}
/* Alles auf einen Blick */


@media(max-width:560px){}

.mxg-anm{margin:26px 0 0;padding:clamp(22px,4vw,44px);border-radius:30px;background:linear-gradient(150deg,#241257,#120c2e);border:2px solid rgba(243,210,122,.65);color:#fff}
.mxg-anm h2{font-size:clamp(26px,3.6vw,38px)!important;color:#fff!important}
.mxg-anm .mxk-reg label,.mxg-anm .mxk-small,.mxg-anm .mxk-small a{color:#ecEAff!important}
.mxg-anm .mxk-reg input[type=text],.mxg-anm .mxk-reg input[type=email],.mxg-anm .mxk-reg input[type=password]{width:100%;max-width:100%}
.mxg-anm .mxlp-priv{background:rgba(255,255,255,.1);color:#fff!important}
.mxg-anm .vs{display:grid;grid-template-columns:1fr 1fr;gap:clamp(18px,4vw,48px);align-items:start}
.mxg-anm ul{margin:0 0 1em;padding:0;list-style:none}.mxg-anm li{display:flex;gap:10px;margin:0 0 9px;color:#e4defa!important}.mxg-anm li:before{content:"\2713";flex:none;width:24px;height:24px;border-radius:8px;background:linear-gradient(135deg,#7c4dff,#4d7cff);color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:14px}
@media(max-width:900px){.mxg-hero{grid-template-columns:minmax(0,1fr)}.mxg-hero>*{min-width:0}.mxg-hero .tx{text-align:center}.mxg-hero .su{margin-left:auto;margin-right:auto}.mxg-anm .vs{grid-template-columns:1fr}}
@media(max-width:560px){.mxg-sec{border-radius:22px}.mxg-cta{display:block;text-align:center;padding:15px 18px;font-size:18px}.mxg-wk{grid-template-columns:1fr}.mxg-orb{--s:min(340px,78vw)}}
@media(prefers-reduced-motion:reduce){.mxg-ring,.mxg-pi{animation:none}}
CSS;
	return '<style>' . $css . '</style>';
}

// Orbit: goldene Mitte "Heute", sieben Bereiche kreisen darum (wie auf der Startseite im BaseCamp)

// Vorschau-Bilder: im Aussehen der echten App nachgebaut, mit Beispielinhalten (keine echten Daten)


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
		. '<div class="mxn-wc on" role="tab" tabindex="0" aria-selected="true" data-w="bc"><span class="tag">KOSTENLOS</span><h3>BaseCamp</h3><p>Wach auf aus dem Autopiloten. Jeden Tag weißt du, was zu tun ist, ein ganzes Jahr lang.</p><ul><li><b>Relax:</b> Atmen, Meditieren, Runterkommen, dein Nervensystem darf aufatmen</li><li><b>Logbuch:</b> Entdecke Muster, die du allein nie siehst</li><li><b>Nachtlabor:</b> Mach deine Nächte zum Forschungsfeld, mit Klarträumen und Astralreisen</li><li><b>Selbsterkenntnis:</b> Erkenne, wer da gerade in dir spricht</li><li><b>Matrix &amp; Realität:</b> Spring in eine andere Realität und lenke deinen Film um</li><li><b>Medialität:</b> Wecke deine Hellsinne</li><li><b>Geschenkt dazu:</b> Seminar „Was ist die Matrix“ (ca. 8,5 Stunden), Light Reset, ChangeNow und Mediathek</li></ul><a class="mxg-cta" href="#anmelden">Kostenlos dabei sein</a><span class="mxn-ov">Alle Bereiche ansehen &#9662;</span></div>'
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


// Überschrift der Seite: "Zero Point Nexxus: Dein Weg raus aus der Matrix" statt nur "Community" (Seitenüberschrift und Browser-Reiter)
add_filter( 'the_title', function ( $t, $id = 0 ) {
	if ( is_admin() || ! function_exists( 'mxco_page_id' ) || ! $id || (int) $id !== mxco_page_id() || ! in_the_loop() || ! is_main_query() ) { return $t; }
	return 'Community' === trim( wp_strip_all_tags( (string) $t ) ) ? 'Zero Point Nexxus: Dein Weg raus aus der Matrix' : $t;
}, 10, 2 );
add_filter( 'document_title_parts', function ( $p ) {
	if ( function_exists( 'mxco_is_page' ) && mxco_is_page() && isset( $p['title'] ) && 'Community' === trim( (string) $p['title'] ) ) { $p['title'] = 'Zero Point Nexxus: Dein Weg raus aus der Matrix'; }
	return $p;
} );
