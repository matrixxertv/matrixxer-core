<?php
/**
 * Matrixxer Core: Einheitliches Menü (Funktionen mxum_, Oberfläche mxum-). BaseCamp und Mentor Portal, alle Unterseiten.
 *
 * Ein Menü für alles (seit 1.566.0). Es ersetzt auf allen Unterseiten (alles mit ?ansicht=, auch im Mentor Portal) die bisherigen
 * Leisten: die Kreis-Reihe am Computer, die schlanke Leiste am Handy und die eigene Leiste des Mentor Portals. Die Startseite (Orbit)
 * bleibt, wie sie ist.
 *
 * Aufbau (am Computer eine Reihe, am Handy und in der App zwei Reihen mit je vier Symbolen, Name darunter):
 *   Zähler · Schnell (Blitz) · Mein Tag · BaseCamp · Labor · Talk · Tools · Mentor Portal
 * Zähler, Schnell und Labor öffnen ihre bestehenden Karten (47-app.php, 120-schnelleintrag.php). Mein Tag öffnet als Fenster.
 * BaseCamp (Startseite, 52 Wochen, Relax, Atlas), Tools (Meine Woche, Mein Fortschritt, Finden & Verstehen, Konto & Settings) und
 * Mentor Portal (alle Portale und Kacheln, gesperrte mit Schloss) öffnen als Karte, ohne neue Seite. Atlas (Academy plus alles aus
 * Entdecken) öffnet eine zweite Karte. Jede Gruppe hat ihre eigene Farbe.
 * Die Zurück-Taste bleibt als schmale Zeile darüber (modules/47-app.php, mxa_zt_html).
 */
defined( 'ABSPATH' ) || exit;
require_once dirname( __DIR__ ) . '/includes/design-system.php'; // feste Gestaltung (DESIGN-VORGABE.md)

// Gilt nur für angemeldete Personen auf Unterseiten des BaseCamps (mit ?ansicht=), nicht im Durchlauf-Fenster und nicht in Ajax-Antworten
function mxum_aktiv() {
	static $c = null;
	if ( null !== $c ) { return $c; }
	if ( ! did_action( 'wp' ) ) { return false; }
	$c = false;
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || wp_doing_ajax() ) { return $c; }
	if ( ! function_exists( 'mxz_liste' ) || ! function_exists( 'mxa_zk_zeilen' ) || ! function_exists( 'mxa_zk_karte' ) || ! function_exists( 'mxa_labor_sheet' ) ) { return $c; }
	if ( function_exists( 'mxdl_schlank' ) && mxdl_schlank() ) { return $c; }
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' === $a ) { return $c; }
	return $c = true;
}
// Mein Tag im Fenster (schlanke Seite ?dlf=1): feste Regeln statt Umfaerbe-Skript (seit 1.573.0)
function mxum_mt_schlank() { return function_exists( 'mxdl_schlank' ) && mxdl_schlank() && 'durchlauf' === sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ); }
add_filter( 'body_class', function ( $k ) { if ( mxum_mt_schlank() ) { $k[] = 'mxum-w'; $k[] = 'mxum-s'; } return $k; } );
add_filter( 'body_class', function ( $k ) {
	if ( mxum_aktiv() ) { $a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : ''; $k[] = 'mxum-an'; $k[] = 'mp' === mxum_gruppe( $a ) ? 'mxum-mp' : 'mxum-bc'; if ( ! in_array( $a, mxum_hell(), true ) ) { $k[] = 'mxum-dk'; } if ( in_array( $a, mxum_weiss(), true ) ) { $k[] = 'mxum-w'; } }
	return $k;
} );

// Seiten mit dunklem Weltraum-Hintergrund wie die Startseiten: alle Unterseiten (Pilot war Konto & Einstellungen). Ausnehmen: Ansichten in dieser Liste.
function mxum_hell() { return array(); }
// Seiten mit weissen Kacheln auf dunklem Weltraum (feste Regeln in includes/design-system.php, das Umfaerbe-Skript laesst den Inhalt dort in Ruhe). Seit 1.571.0.
function mxum_weiss() { return array( 'einstellungen', 'admin' ); }

// Zu welcher Gruppe gehört die geöffnete Seite? (für den Ring um das aktive Symbol)
function mxum_gruppe( $a ) {
	if ( function_exists( 'mxp_ansichten' ) && in_array( $a, mxp_ansichten(), true ) ) { return 'mp'; }
	$m = array(
		'durchlauf' => 'tag', 'zaehler' => 'z',
		'woche' => 'bc', 'programm' => 'bc', 'tagebuch' => 'bc', 'atmen' => 'bc', 'academy' => 'bc', 'entdecken' => 'bc', 'flux' => 'bc', 'mediathek' => 'bc', 'geschenke' => 'bc', 'reise' => 'bc', 'ruhepol' => 'bc',
		'privat' => 'lab', 'beobachter' => 'lab', 'selbsterkenntnis' => 'lab', 'nachtlabor' => 'lab', 'matrix' => 'lab', 'medial' => 'lab', 'traum' => 'lab',
		'lesen' => 'talk', 'austausch' => 'talk',
		'bereich' => 'tools', 'einstellungen' => 'tools', 'admin' => 'tools', 'eigen' => 'tools',
	);
	return $m[ $a ] ?? '';
}

// Eine Kachel in einer Karte: Symbol, Titel, eine Zeile, Ziel; mit 'open' öffnet sie eine andere Karte, mit 'zu' ist sie gesperrt
function mxum_kachel( $x ) {
	$in = '<i aria-hidden="true">' . $x[0] . '</i><span><b>' . strip_tags( (string) $x[1], '<em>' ) . '</b><small>' . esc_html( (string) $x[2] ) . '</small></span>';
	if ( ! empty( $x['zu'] ) ) { return '<span class="mxum-t zu">' . $in . '<u aria-hidden="true">&#128274;</u></span>'; }
	if ( ! empty( $x['open'] ) ) { return '<button type="button" class="mxum-t" data-mxum-open="' . esc_attr( $x['open'] ) . '">' . $in . '<u aria-hidden="true">&rsaquo;</u></button>'; }
	return '<a class="mxum-t" href="' . esc_url( (string) $x[3] ) . '">' . $in . '</a>';
}
// Eine Karte (öffnet von unten, am Computer in der Mitte): Farbe, Titel, Kacheln
function mxum_karte( $id, $icon, $titel, $farbe, $dunkel, $kacheln, $zurueck = '' ) {
	$h = '<div class="mxum-ov" id="mxum-' . esc_attr( $id ) . '" hidden style="--g:' . esc_attr( $farbe ) . ';--d:' . esc_attr( $dunkel ) . '"><div class="mxum-bg" data-mxum-zu="1"></div>'
		. '<div class="mxum-sh" role="dialog" aria-modal="true" aria-label="' . esc_attr( $titel ) . '"><button type="button" class="mxum-x" data-mxum-zu="1" aria-label="Schließen">&times;</button>'
		. '<h3>' . $icon . ' ' . esc_html( $titel ) . '</h3>';
	if ( '' !== $zurueck ) { $h .= '<button type="button" class="mxum-zur" data-mxum-open="' . esc_attr( $zurueck ) . '">&lsaquo; Zurück</button>'; }
	$h .= '<div class="mxum-g">';
	foreach ( $kacheln as $x ) { $h .= mxum_kachel( $x ); }
	return $h . '</div></div></div>';
}

function mxum_css() {
	return <<<'CSS'
<style>
.mxum{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px;margin:0 0 10px;padding:5px;border-radius:20px;background:linear-gradient(160deg,#241a58,#120a3a);border:1.5px solid rgba(167,139,250,.55);box-shadow:0 6px 20px rgba(30,16,90,.3)}
.mxum .mxum-i,.mxum .mxum-i:hover,.mxum .mxum-i:focus{all:unset;box-sizing:border-box!important;position:relative;display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-width:0;min-height:52px;padding:4px 2px!important;border-radius:14px!important;border:1.5px solid var(--c)!important;background:linear-gradient(160deg,rgba(255,255,255,.11),rgba(255,255,255,.03))!important;color:#fff!important;font:800 11px/1.1 system-ui,-apple-system,"Segoe UI",sans-serif!important;text-align:center;text-decoration:none!important;cursor:pointer;-webkit-tap-highlight-color:transparent;box-shadow:none!important;text-transform:none!important;letter-spacing:0!important}
.mxum .mxum-i:focus-visible{outline:2px solid #fff!important;outline-offset:2px}
.mxum .mxum-i i{position:relative;display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.1);border:1.5px solid var(--c);font-style:normal;font-size:16px;line-height:1}.mxum s{text-decoration:none}@media(max-width:700px){.mxum s{display:none}}
.mxum .mxum-i i svg{display:block;width:17px;height:17px}
.mxum .mxum-i span{display:block;max-width:100%;overflow-wrap:anywhere}
.mxum .mxum-i.on{box-shadow:0 0 0 2px #fff,0 0 0 4px var(--c)!important}
.mxum .mxum-i em{position:absolute;top:-5px;right:-7px;min-width:19px;height:19px;padding:0 4px;box-sizing:border-box;border-radius:10px;display:grid;place-items:center;background:#17103f;color:#fff;border:1.5px solid #fff;font-style:normal;font-size:11px;font-weight:800;line-height:1}
.mxum .mxum-i em[hidden]{display:none}.mxum .mxum-i em.ok{background:#2e9e5b}
.mxum .mxum-z i,.mxum .mxum-b i{background:var(--c);color:#1b1533;font-weight:800}.mxum .mxum-z i{font-size:22px;line-height:25px}.mxum .mxum-b i svg path{fill:#241800}
.mxsb-z{display:none!important}
.mxum{position:relative;margin-top:14px;padding-top:11px}.mxum .mxum-nm{position:absolute;top:-11px;left:16px;z-index:1;padding:0 11px 1px;border-radius:999px;background:var(--a);color:var(--ad);font:800 11.5px/18px system-ui,-apple-system,"Segoe UI",sans-serif;letter-spacing:.02em}
.mxum.mp{--a:#a78bfa;--ad:#1f1150;--g:167,139,250;background:rgba(15,10,34,.95);border:1.5px solid #b388ff;box-shadow:0 0 0 1px rgba(179,136,255,.35),0 0 20px rgba(179,136,255,.65),0 0 60px rgba(150,100,255,.3)}.mxum.bc{--a:#e58b7b;--ad:#3a1410;--g:229,139,123;background:rgba(14,18,32,.58);border:1.5px solid #4cc3ff;box-shadow:0 0 0 1px rgba(76,195,255,.3),0 0 20px rgba(76,195,255,.6),0 0 60px rgba(76,195,255,.25)}
.mxum.bc .mxum-i,.mxum.bc .mxum-i:hover,.mxum.bc .mxum-i:focus,.mxum.mp .mxum-i,.mxum.mp .mxum-i:hover,.mxum.mp .mxum-i:focus{background:rgba(255,255,255,.045)!important}
.mxum .mxum-nm{font-size:12.5px;padding:0 13px 1px;box-shadow:0 1px 4px rgba(0,0,0,.25)}
body.mxum-bc{--rc:#4cc3ff}body.mxum-mp{--rc:#b388ff}
.mxum.bc{--a:#4cc3ff;--ad:#04202f;--g:76,195,255}.mxum.mp{--a:#b388ff;--ad:#1f1150;--g:179,136,255}
.mxum.bc .mxum-i,.mxum.bc .mxum-i:hover,.mxum.bc .mxum-i:focus{--c:#4cc3ff!important;background:linear-gradient(160deg,rgba(76,195,255,.24),rgba(8,14,42,.88))!important;border-color:#7fd8ff!important;box-shadow:0 0 12px rgba(76,195,255,.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxum.mp .mxum-i,.mxum.mp .mxum-i:hover,.mxum.mp .mxum-i:focus{--c:#b388ff!important;background:linear-gradient(160deg,rgba(179,136,255,.26),rgba(14,8,42,.88))!important;border-color:#cdb0ff!important;box-shadow:0 0 12px rgba(179,136,255,.6),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxum.bc .mxum-i[data-mxum-open="mp"],.mxum.bc .mxum-i[data-mxum-open="mp"]:hover,.mxum.bc .mxum-i[data-mxum-open="mp"]:focus{--c:#b388ff!important;background:linear-gradient(160deg,rgba(179,136,255,.26),rgba(14,8,42,.88))!important;border-color:#cdb0ff!important;box-shadow:0 0 12px rgba(179,136,255,.6),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxum.mp .mxum-i[data-mxum-open="bc"],.mxum.mp .mxum-i[data-mxum-open="bc"]:hover,.mxum.mp .mxum-i[data-mxum-open="bc"]:focus{--c:#4cc3ff!important;background:linear-gradient(160deg,rgba(76,195,255,.24),rgba(8,14,42,.88))!important;border-color:#7fd8ff!important;box-shadow:0 0 12px rgba(76,195,255,.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
/* Pilotseite Selbsterkenntnis: ruhig, in der Farbe der Welt (BaseCamp blau, Mentor Portal lila) */
.mxbn .mxbn-pane{--gl:76,195,255;--g1:46,150,230;--g2:28,95,175;--bg:14,18,32}body.mxum-mp .mxbn .mxbn-pane{--gl:179,136,255;--g1:140,100,240;--g2:90,55,190;--bg:15,10,34}
.mxbn .mxbn-pane .mxbn-eh{background:rgba(var(--bg),.94)!important;border:1.5px solid rgb(var(--gl))!important;box-shadow:0 0 0 1px rgba(var(--gl),.3),0 0 20px rgba(var(--gl),.6),0 0 60px rgba(var(--gl),.25),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxbn .mxbn-pane .mxbn-ehs div{background:transparent!important;border:0!important;box-shadow:none!important;padding:5px 0!important}
.mxbn .mxbn-pane .mxbn-ehs i{background:rgba(var(--gl),.18)!important;border:1px solid rgba(var(--gl),.85)!important;color:#fff!important}
.mxbn .mxbn-pane .mxbn-sgold{background:transparent!important;border:0!important;border-top:1px solid rgba(var(--gl),.35)!important;border-radius:0!important;box-shadow:none!important;padding:10px 2px!important}
.mxbn .mxbn-pane .mxbn-eha{background:linear-gradient(135deg,rgb(var(--g1)),rgb(var(--g2)))!important;border:1px solid rgba(255,255,255,.4)!important;box-shadow:0 0 14px rgba(var(--gl),.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxbn .mxbn-pane .mxbn-stk,.mxbn .mxbn-pane .mxbn-stk:not(.on){background:linear-gradient(to right,rgba(var(--gl),.3) var(--p,0%),rgba(var(--bg),.82) var(--p,0%))!important;border:1.5px solid rgb(var(--gl))!important;border-radius:20px!important;box-shadow:0 0 14px rgba(var(--gl),.45),inset 0 1px 0 rgba(255,255,255,.25)!important}
.mxbn .mxbn-pane .mxbn-stk.on{box-shadow:0 0 0 1.5px rgb(var(--gl)),0 0 22px rgba(var(--gl),.8),inset 0 1px 0 rgba(255,255,255,.3)!important}
.mxbn .mxbn-pane .mxbn-stk .mxbn-pi,.mxbn .mxbn-pane .mxbn-ueb .mxbn-ut .mxbn-pi{filter:saturate(.8) brightness(.88);border-radius:18px 18px 0 0;box-shadow:inset 0 -36px 30px -18px rgba(var(--bg),.85)}
.mxbn .mxbn-pane .mxbn-vbk{background:rgba(var(--bg),.6)!important;border:1.5px solid rgba(var(--gl),.55)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.2)!important}
.mxbn .mxbn-pane .mxbn-vbk .mxbn-bar{background:rgba(255,255,255,.12)!important}.mxbn .mxbn-pane .mxbn-vbk .mxbn-bar *{background:rgb(var(--gl))!important}.mxbn .mxbn-pane .mxbn-vbk .mxbn-sel{background:rgba(255,255,255,.06)!important;border:1px solid rgba(var(--gl),.6)!important;color:#fff!important}
.mxbn .mxbn-pane .mxbn-vbk *{color:#fff!important;-webkit-text-fill-color:#fff!important}
.mxbn .mxbn-pane .mxbn-stk,.mxbn .mxbn-pane .mxbn-stk:not(.on){background:rgba(var(--bg),.9)!important}
.mxbn .mxbn-pane .mxbn-stk{position:relative;overflow:hidden!important}.mxbn .mxbn-pane .mxbn-stk::after{content:"";position:absolute;left:0;bottom:0;height:3px;width:var(--p,0%);background:rgb(var(--gl));box-shadow:0 0 8px rgb(var(--gl))}
.mxbn .mxbn-pane .mxbn-stk .mxbn-pi,.mxbn .mxbn-pane .mxbn-stk .mxbn-pi{position:relative}.mxbn .mxbn-pane .mxbn-stk .mxbn-pi{filter:saturate(1.15) brightness(.72) contrast(1.05)!important}
.mxbn .mxbn-pane .mxbn-stk.breit .mxbn-pi{background-color:rgb(var(--g2))!important;background-blend-mode:multiply;filter:saturate(1) brightness(.95)!important}
.mxbn .mxbn-pane :is(.mxbn-ueb .mxbn-ut,.mxbn-stk,.mxbn-eha):is(:hover,:focus,:active){background:rgba(var(--gl),.22)!important;border-color:rgb(var(--gl))!important;box-shadow:0 0 16px rgba(var(--gl),.6),inset 0 1px 0 rgba(255,255,255,.3)!important;transform:none}
.mxbn .mxbn-pane .mxbn-eha:is(:hover,:focus,:active){background:linear-gradient(135deg,rgb(var(--gl)),rgb(var(--g1)))!important}
.mxbn .mxbn-pane :is(.mxbn-ueb .mxbn-ut,.mxbn-stk,.mxbn-eha,.mxbn-sgold):is(:hover,:focus,:active) *{color:#fff!important;-webkit-text-fill-color:#fff!important}
/* Ruhe: nur Einführung und die 4 Bild-Karten leuchten, alles andere nur feine Kante */
.mxbn .mxbn-pane .mxbn-stk.breit,.mxbn .mxbn-pane .mxbn-vbk,.mxbn .mxbn-pane .mxbn-ueb .mxbn-ut,.mxbn .mxbn-pane .mxbn-sq{border:1px solid rgba(var(--gl),.3)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.12)!important}
.mxbn .mxbn-pane .mxbn-stk.breit:hover,.mxbn .mxbn-pane .mxbn-ueb .mxbn-ut:hover{border-color:rgba(var(--gl),.8)!important;box-shadow:0 0 12px rgba(var(--gl),.45),inset 0 1px 0 rgba(255,255,255,.2)!important}
.mxbn .mxbn-pane .mxbn-ehl{color:#fff!important;-webkit-text-fill-color:#fff!important;opacity:.85}
.mxbn .mxbn-pane .mxbn-sq{background:rgba(var(--bg),.6)!important;border:1.5px solid rgba(var(--gl),.55)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.2)!important}
.mxbn .mxbn-pane .mxbn-sq .mxbn-sel{background:rgba(255,255,255,.06)!important;border:1px solid rgba(var(--gl),.6)!important}
.mxbn .mxbn-pane .mxbn-ueb .mxbn-ut{background:rgba(255,255,255,.05)!important;border:1px solid rgba(var(--gl),.35)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.15)!important}
.mxbn .mxbn-pane :is(.mxbn-ehs,.mxbn-eha,.mxbn-sgold,.mxbn-stk,.mxbn-sq,.mxbn-ueb .mxbn-ut) *{color:#fff!important;-webkit-text-fill-color:#fff!important}.mxbn .mxbn-pane :is(.mxbn-stk,.mxbn-ueb .mxbn-ut) small,.mxbn .mxbn-pane .mxbn-ehs span{color:#e4eefb!important;-webkit-text-fill-color:#e4eefb!important}.mxbn .mxbn-pane .mxbn-neu{color:#fff!important}
.mxum.bc .mxum-i.on{box-shadow:0 0 0 2px #fff,0 0 0 4px #4cc3ff,0 0 16px rgba(76,195,255,.8)!important}.mxum.mp .mxum-i.on{box-shadow:0 0 0 2px #fff,0 0 0 4px #b388ff,0 0 16px rgba(179,136,255,.8)!important}
body.mxum-an .mxk.mxco{box-sizing:border-box;border-radius:22px;padding:10px}
html:has(body.mxum-dk),html:has(body.mxum-dk) body{background-color:#020611!important}html:has(body.mxum-mp),html:has(body.mxum-mp) body,html:has(.mxa.mxn[data-v="m"]),html:has(.mxa.mxn[data-v="m"]) body{background-color:#06030f!important}
body.mxum-dk,body.mxum-dk :is(#page,.site,#content,.site-content,.ast-container,#primary,.site-main,main,article,.entry-content,.ast-article-single,.ast-separate-container,.ast-separate-container #primary,.ast-separate-container .ast-article-single,.ast-separate-container .site-main>.ast-row,.ast-page-builder-template,.ast-plain-container,.hentry,.ast-article-post,.post-content,.mxk.mxco){background:transparent!important;background-image:none!important;box-shadow:none!important}
body.mxum-dk:before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none}
body.mxum-dk.mxum-bc:before{background:radial-gradient(ellipse 90% 55% at 50% -5%,rgba(50,140,255,.55),transparent 70%),radial-gradient(520px 520px at 96% 40%,rgba(30,100,240,.42),transparent 100%),radial-gradient(560px 560px at 0% 78%,rgba(76,195,255,.34),transparent 100%),radial-gradient(ellipse 120% 40% at 50% 112%,rgba(40,120,255,.3),transparent 70%),radial-gradient(1.6px 1.6px at 9% 12%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 27% 7%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 46% 15%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 71% 9%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 90% 18%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 14% 34%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 58% 28%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 83% 38%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 33% 52%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 94% 57%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 7% 66%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 49% 71%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 76% 76%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 21% 88%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 64% 92%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 88% 86%,rgba(255,255,255,.75),transparent)}
body.mxum-dk.mxum-mp:before,body.mxum-dk.mxum-bc:has(.mxa.mxn[data-v="m"]):before{background:radial-gradient(ellipse 90% 55% at 50% -5%,rgba(150,100,255,.55),transparent 70%),radial-gradient(520px 520px at 96% 40%,rgba(120,70,230,.42),transparent 100%),radial-gradient(560px 560px at 0% 78%,rgba(179,136,255,.34),transparent 100%),radial-gradient(ellipse 120% 40% at 50% 112%,rgba(130,80,240,.3),transparent 70%),radial-gradient(1.6px 1.6px at 9% 12%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 27% 7%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 46% 15%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 71% 9%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 90% 18%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 14% 34%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 58% 28%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 83% 38%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 33% 52%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 94% 57%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 7% 66%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 49% 71%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 76% 76%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 21% 88%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 64% 92%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 88% 86%,rgba(255,255,255,.75),transparent)}
body.mxum-dk .mxk.mxco>:is(h1,h2,h3,p),body.mxum-dk .mxse-l{color:#e9e4fb}body.mxum-dk .mxse-h{color:#fff}
body.mxum-dk .mxse-w .mxse-tabs{background:rgba(255,255,255,.08)}body.mxum-dk .mxse-w .mxse-tabs button:not(.on),body.mxum-dk .mxse-w .mxse-tabs button:not(.on):hover,body.mxum-dk .mxse-w .mxse-tabs button:not(.on):focus{color:#fff!important;background:rgba(255,255,255,.1)!important;background:color-mix(in srgb,var(--c) 38%,transparent)!important;border:1.5px solid var(--c)!important}

@media(max-width:700px){body.mxum-an:has(.mxpm) .mxk.mxco{padding:0;border-radius:0}}
.mxum a.mxum-i .mxbd{position:absolute;top:2px;right:5px;margin:0}.mxum-sh .mxum-t .mxbd{position:absolute;top:7px;right:12px;margin:0}
@media(min-width:701px){.mxum{grid-template-columns:repeat(8,minmax(0,1fr));gap:8px;padding:8px}.mxum .mxum-i,.mxum .mxum-i:hover,.mxum .mxum-i:focus{min-height:78px;font-size:13.5px!important}.mxum .mxum-i i{width:42px;height:42px;font-size:23px}.mxum .mxum-i i svg{width:24px;height:24px}.mxum .mxum-z i{font-size:30px;line-height:38px}}
body.mxum-an .mxqe-fab{display:none!important}
body.mxum-an .mxco-zt-wrap{margin:0 0 6px}body.mxum-an .mxco-zt{min-height:34px;padding:0 14px;border-radius:999px;font-size:13px}
@media(max-width:700px){body.mxum-an .mxco-zt-wrap,body.mxum-an .mxco-zt{display:none!important}}
html.mxum-lock,html.mxum-lock body{overflow:hidden!important}
.mxum-ov[hidden]{display:none!important}
.mxum-ov{position:fixed;inset:0;z-index:2147482000;display:flex;align-items:flex-end;justify-content:center}
.mxum-bg{position:absolute;inset:0;background:rgba(10,7,30,.62)}
.mxum-sh{position:relative;width:100%;max-width:560px;max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);overflow:auto;box-sizing:border-box;padding:0 16px calc(env(safe-area-inset-bottom,0px) + 120px);border-radius:26px 26px 0 0;background:linear-gradient(#241a58,#17113d);border:2px solid var(--g);border-bottom:0;color:#fff;font-family:inherit;animation:mxums .24s ease-out}
@keyframes mxums{from{transform:translateY(30px);opacity:.4}to{transform:none;opacity:1}}
.mxum-sh h3{margin:0 -16px 12px;padding:13px 56px 13px 16px;background:var(--g);color:var(--d);font-size:19px;line-height:1.2}
.mxum-x,.mxum-x:hover,.mxum-x:focus{position:absolute;right:10px;top:7px;width:36px;height:36px;padding:0!important;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.28)!important;color:var(--d)!important;font-size:24px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxum-zur,.mxum-zur:hover,.mxum-zur:focus{display:inline-flex;align-items:center;min-height:36px;margin:0 0 10px;padding:0 14px!important;border-radius:999px!important;border:1.5px solid var(--g)!important;background:transparent!important;color:#fff!important;font:700 14px/1 system-ui,sans-serif;cursor:pointer;box-shadow:none!important}
.mxum-g{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
.mxum-sh .mxum-t,.mxum-sh .mxum-t:hover,.mxum-sh .mxum-t:focus{all:unset;box-sizing:border-box!important;position:relative;display:flex!important;align-items:center;gap:12px;width:100%;min-height:62px;padding:8px 40px 8px 14px!important;border-radius:16px!important;border:1.5px solid var(--g)!important;background:rgba(255,255,255,.06)!important;color:#fff!important;text-decoration:none!important;cursor:pointer;-webkit-tap-highlight-color:transparent}
.mxum-sh .mxum-t i{flex:none;font-style:normal;font-size:25px;line-height:1;width:30px;text-align:center}
.mxum-sh .mxum-t span{display:flex;flex-direction:column;gap:1px;min-width:0}
.mxum-sh .mxum-t b{font-size:.98rem;line-height:1.2;color:#fff}.mxum-sh .mxum-t b em{font-style:normal;margin-left:6px;padding:1px 6px;border-radius:8px;background:#f0c862;color:#2a1c00;font-size:.7rem}
.mxum-sh .mxum-t small{font-size:.77rem;line-height:1.25;color:#e3defa}
.mxum-sh .mxum-t u{position:absolute;right:14px;top:50%;transform:translateY(-50%);text-decoration:none;font-size:22px;color:var(--g)}
.mxum-sh .mxum-t.zu{opacity:.55;cursor:default}.mxum-sh .mxum-t.zu u{font-size:16px}
.mxum-sh .mxum-t:focus-visible{outline:2px solid #fff!important;outline-offset:2px}
@media(min-width:700px){.mxum-ov{align-items:center}.mxum-sh{padding-bottom:18px;border-radius:22px;border-bottom:2px solid var(--g)}.mxum-g{grid-template-columns:repeat(2,minmax(0,1fr))}.mxum-sh .mxum-t{min-height:66px}}
</style>
CSS;
}

function mxum_js() {
	return <<<'JS'
<script>(function(){if(window.mxumInit)return;window.mxumInit=1;
function zu(){var l=document.querySelectorAll(".mxum-ov");for(var i=0;i<l.length;i++)l[i].hidden=true;document.documentElement.classList.remove("mxum-lock")}
function auf(id){var o=document.getElementById("mxum-"+id);if(!o)return;zu();if(o.parentNode!==document.body)document.body.appendChild(o);o.hidden=false;document.documentElement.classList.add("mxum-lock");var x=o.querySelector(".mxum-x");if(x)try{x.focus({preventScroll:true})}catch(e){}}
document.addEventListener("click",function(e){var t=e.target;if(!t||!t.closest)return;var b=t.closest("[data-mxum-open]");if(b){e.preventDefault();e.stopPropagation();auf(b.getAttribute("data-mxum-open"));return}if(t.closest("[data-mxum-zu]"))zu()});
document.addEventListener("keydown",function(e){if(e.key==="Escape")zu()});
function kl(){if(!window.mxumDk)return;var c=document.body.classList;["mxum-an","mxum-dk",window.mxumB].forEach(function(n){if(!c.contains(n))c.add(n)})}
function dunkel(){kl();if(!window.mxumDk)return;var k=document.querySelector(".mxk.mxco");if(!k)return;var e=k.parentElement;while(e&&e!==document.documentElement){try{e.style.setProperty("background","transparent","important");e.style.setProperty("box-shadow","none","important")}catch(x){}e=e.parentElement}document.documentElement.style.setProperty("background-color","#07040f","important")}
function frei(e){try{e.style.setProperty("background","transparent","important");e.style.setProperty("box-shadow","none","important")}catch(x){}}
function dunkel2(){dunkel();if(!window.mxumDk)return;var k=document.querySelector(".mxk.mxco");if(k)frei(k);frei(document.body);var w=innerWidth,h=innerHeight,P=[[4,h*.25],[4,h*.5],[4,h*.7]];for(var i=0;i<P.length;i++){var L=document.elementsFromPoint?document.elementsFromPoint(P[i][0],P[i][1]):[];for(var j=0;j<L.length;j++){var e=L[j];if(e===document.documentElement||(k&&k.contains(e))||e.__mxo||e.closest("#wpadminbar,.mxum-ov,header,nav,footer,.mxg,[data-mxov]"))continue;var cs=getComputedStyle(e);if(cs.position==="fixed"||cs.position==="sticky")continue;var c=cs.backgroundColor;if(c&&c!=="rgba(0, 0, 0, 0)"&&c!=="transparent")frei(e)}}}
function zz(){var a=document.querySelector("a.mxco-zt"),n=document.querySelector(".mxum-nm");if(!a||!n||n.getAttribute("data-z"))return;var h=a.getAttribute("href");if(!h)return;n.setAttribute("data-z","1");n.setAttribute("role","link");n.setAttribute("tabindex","0");n.setAttribute("aria-label","Zurück");n.innerHTML='<span class="mxum-za" aria-hidden="true">&lsaquo;</span> '+n.innerHTML;function go(e){e.preventDefault();location.href=h}n.addEventListener("click",go);n.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" ")go(e)});document.body.classList.add("mxum-zok")}
zz();document.addEventListener("DOMContentLoaded",zz);window.addEventListener("load",zz);
dunkel2();document.addEventListener("DOMContentLoaded",dunkel2);window.addEventListener("load",dunkel2);var busy=0,rq=0;function sofort(){if(rq)return;rq=1;requestAnimationFrame(function(){rq=0;if(busy)return;busy=1;try{dunkel2()}catch(x){}setTimeout(function(){busy=0},30)})}try{var mo=new MutationObserver(sofort),kk=document.querySelector(".mxk.mxco"),el=kk,cfg={attributes:true,attributeFilter:["style","class"]};mo.observe(document.documentElement,cfg);while(el&&el!==document.documentElement){mo.observe(el,cfg);el=el.parentElement}}catch(x){}setInterval(dunkel2,500);try{new MutationObserver(function(){kl()}).observe(document.body,{attributes:true,attributeFilter:["class"]})}catch(x){}
window.mxumAuf=auf;window.mxumZu=zu;
})();</script>
JS;
}

// Die Zeile mit den Symbolen und alle Karten
function mxum_html( $uid ) {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	$gr = mxum_gruppe( $a );
	$app = function_exists( 'mxa_ist_app' ) && mxa_ist_app();
	$start = $app && function_exists( 'mxa_start_url' ) ? mxa_start_url() : mxco_url();
	$adm = current_user_can( 'manage_options' );

	// --- Die Zeile
	$ring = function ( $k ) use ( $gr ) { return $k === $gr ? ' on" aria-current="page' : ''; };
	$todo = ''; $ci = function_exists( 'mxdl_url' ) ? mxdl_url() : mxco_url( array( 'ansicht' => 'zaehler' ) );
	if ( function_exists( 'mxdl_plan' ) && function_exists( 'mxht_items' ) ) {
		try { $pl = mxdl_plan( $uid ); $n = max( 0, (int) $pl['tot'] - (int) $pl['ok'] - count( (array) $pl['nein'] ) ); $todo = $n > 0 ? '<em>' . $n . '</em>' : '<em class="ok">&#10003;</em>'; } catch ( \Throwable $e ) { $todo = ''; }
	}
	$z = '<nav class="mxum ' . ( 'mp' === $gr ? 'mp' : 'bc' ) . '" aria-label="Menü"><b class="mxum-nm">' . ( 'mp' === $gr ? 'Mentor Portal' : 'BaseCamp' ) . '</b>';
	$z .= '<button type="button" class="mxum-i mxum-z' . $ring( 'z' ) . '" style="--c:#2dd4bf" data-mxzk="1" aria-haspopup="dialog"><i aria-hidden="true">+</i><span>Zähler</span></button>';
	if ( function_exists( 'mxqe_ok' ) && mxqe_ok() && function_exists( 'mxqe_hier' ) && mxqe_hier() ) {
		$z .= '<button type="button" class="mxum-i mxum-b" style="--c:#f0a04b" data-mxqe="1" title="Schnelleintrag: jetzt eintragen, später vervollständigen" aria-haspopup="dialog"><i aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 1.5 4 13.8h6.1L8.9 22.5 19.5 9.6h-6.4z"/></svg><em data-mxqe-n hidden></em></i><span>Schnell</span></button>';
	}
	$z .= '<a class="mxum-i' . $ring( 'tag' ) . '" style="--c:#f0c862" href="' . esc_url( $ci ) . '"><i aria-hidden="true">&#9728;&#65039;' . $todo . '</i><span>Mein Tag</span></a>';
	$z .= '<button type="button" class="mxum-i' . $ring( 'bc' ) . '" style="--c:#e58b7b" data-mxum-open="bc" aria-haspopup="dialog"><i aria-hidden="true">&#127957;&#65039;</i><span>BaseCamp</span></button>';
	$z .= '<button type="button" class="mxum-i' . $ring( 'lab' ) . '" style="--c:#8cc96a" data-labor="1" aria-haspopup="dialog"><i aria-hidden="true">&#128300;</i><span>Labor</span></button>';
	$z .= '<a class="mxum-i' . $ring( 'talk' ) . '" style="--c:#6aa7ff" href="' . esc_url( mxco_url( array( 'ansicht' => 'lesen' ) ) ) . '"><i aria-hidden="true">&#128172;</i><span>Talk</span></a>';
	$z .= '<button type="button" class="mxum-i' . $ring( 'tools' ) . '" style="--c:#d98aa8" data-mxum-open="tools" aria-haspopup="dialog"><i aria-hidden="true">&#129520;</i><span>Tools</span></button>';
	$z .= '<button type="button" class="mxum-i' . $ring( 'mp' ) . '" style="--c:#a78bfa" data-mxum-open="mp" aria-haspopup="dialog"><i aria-hidden="true">&#129517;</i><span><s>Mentor </s>Portal</span></button>';
	$z .= '</nav>';

	// --- BaseCamp
	$t = function_exists( 'mxco_tabs_liste' ) ? (array) mxco_tabs_liste() : array();
	$u = function ( $k, $fa ) use ( $t ) { return isset( $t[ $k ][1] ) ? $t[ $k ][1] : $fa; };
	$bc = array( array( '&#127957;&#65039;', 'Startseite', 'Alle Bereiche auf einen Blick', $start ) );
	$bc[] = array( '&#128197;', '52 Wochen', 'Dein Jahr, Schritt für Schritt', $u( 'woche', mxco_url( array( 'ansicht' => 'woche' ) ) ) );
	$bc[] = array( '&#127788;', 'Relax', 'Atmen, Meditation, zur Ruhe kommen', $u( 'atmen', mxco_url( array( 'ansicht' => 'atmen' ) ) ) );
	$bc[] = array( '&#128506;&#65039;', 'Atlas', 'Academy, FLUX, Light Reset, Mediathek', '#', 'open' => 'atlas' );
	// --- Atlas: die Academy und alles aus Entdecken (wie das Atlas-Fenster der App)
	$en = mxco_url( array( 'ansicht' => 'entdecken' ) );
	$at = array( array( '&#127891;', 'Academy', 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände', function_exists( 'mxacd_url' ) ? mxacd_url() : mxco_url( array( 'ansicht' => 'academy' ) ) ) );
	if ( function_exists( 'mxfrei_alle' ) ) { foreach ( (array) mxfrei_alle( $uid ) as $x ) { $at[] = array( $x[0], $x[1], $x[2], '#' === $x[4] ? $en : $x[4] ); } }
	else { $at[] = array( '&#128301;', 'Entdecken', 'FLUX, Tageskarte, Light Reset, ChangeNow, Mediathek', $en ); }
	// --- Tools
	$tl = array( array( '&#128293;', 'Meine Woche', 'Serie, aktive Tage, was auffällt', function_exists( 'mxfn_ziel' ) ? mxfn_ziel( 'tag' ) : mxco_url( array( 'ansicht' => 'bereich' ) ) ) );
	$tl[] = array( '&#128200;', 'Mein Fortschritt', 'Punkte, Level und Auswertungen', function_exists( 'mxfn_url' ) ? mxfn_url() : mxco_url( array( 'ansicht' => 'bereich' ) ) );
	if ( function_exists( 'mxfv_kachel_link' ) ) { $tl[] = array( '&#128270;', 'Finden &amp; Verstehen', 'Suche über alles, was du aufgeschrieben hast', mxfv_kachel_link() ); }
	$tl[] = array( '&#9881;&#65039;', 'Konto &amp; Settings', 'Dein Konto und alle Einstellungen', mxco_url( array( 'ansicht' => 'einstellungen' ) ) );
	// --- Mentor Portal: alle Portale und Kacheln; wer keinen Zugang hat, sieht sie mit Schloss (nur Ruhepol führt zur Produktseite)
	$mp = array();
	if ( function_exists( 'mxp_menue' ) ) {
		if ( $adm || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ) { foreach ( (array) mxp_menue() as $m ) { $mp[] = array( $m[0], $m[1], $m[2], $m[3] ); } }
		elseif ( function_exists( 'mxp_menue_roh' ) ) {
			foreach ( (array) mxp_menue_roh() as $m ) {
				if ( 'Übersicht' === $m[1] ) { continue; }
				if ( 'Ruhepol' === $m[1] ) { $mp[] = array( $m[0], $m[1], $m[2], function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' ) ? mxst_url() : home_url( '/produkt/nervensystem-beruhigen-ruhepol/' ) ); continue; }
				$mp[] = array( $m[0], $m[1], 'Ab 2027 verfügbar', '#', 'zu' => 1 );
			}
		}
	}

	$h = mxum_css() . $z
		. mxum_karte( 'bc', '&#127957;&#65039;', 'BaseCamp', '#4cc3ff', '#04202f', $bc )
		. mxum_karte( 'atlas', '&#128506;&#65039;', 'Atlas', '#4cc3ff', '#04202f', $at, 'bc' )
		. mxum_karte( 'tools', '&#129520;', 'Tools', '#4cc3ff', '#04202f', $tl )
		. ( $mp ? mxum_karte( 'mp', '&#129517;', 'Mentor Portal', '#b388ff', '#1f1150', $mp ) : '' )
		. '<div class="mxsb-z">' . mxa_zk_zeilen( $uid, true ) . '</div>' . mxa_zk_karte() . mxa_labor_sheet()
		. ( function_exists( 'mxdl_ov_assets' ) ? mxdl_ov_assets() : '' ) . '<script>window.mxumDk=' . ( in_array( $a, mxum_hell(), true ) ? '0' : '1' ) . ';window.mxumW=' . ( in_array( $a, mxum_weiss(), true ) ? '1' : '0' ) . ';window.mxumB="' . ( 'mp' === $gr ? 'mxum-mp' : 'mxum-bc' ) . '"</script>' . mxum_js();
	return $h;
}
add_filter( 'mxco_oben', function ( $h, $uid ) {
	if ( ! $uid || ! mxum_aktiv() ) { return $h; }
	return $h . mxum_html( $uid );
}, 25, 2 );

// Die drei Fenster Zähler, Schnell (Blitz) und Mein Tag im selben Stil: dunkle Karte, helles blaues Leuchten wie die BaseCamp-Leiste (seit 1.569.0)
// Nur der Rahmen und die Kopfzeile sind dunkel, der Inhalt bleibt hell, damit nichts unleserlich wird.
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() || wp_doing_ajax() ) { return; }
	echo '<style id="mxum-fenster">'
		. '.mxzk-sh,.mxqe-sh,.mxci-ovs{background:rgba(16,22,42,.94)!important;border:1.5px solid #4cc3ff!important;box-shadow:0 0 0 1px rgba(76,195,255,.3),0 0 20px rgba(76,195,255,.55),0 0 60px rgba(76,195,255,.22)!important;color:#fff}'
		. '.mxzk-sh{background:linear-gradient(180deg,rgba(24,66,84,.62),rgba(16,22,42,.62))!important}@media(max-width:699px){.mxzk-sh,.mxqe-sh,.mxci-ovs{border-bottom:0!important}}'
		. '.mxqe-sh .mxqe-kp{background:transparent!important;color:#fff!important;border-bottom:1px solid rgba(76,195,255,.35)}.mxqe-sh .mxqe-kp b{color:#fff!important}.mxqe-sh .mxqe-kp small{color:#cfe9ff!important}'
		. '.mxqe-sh .mxqe-x,.mxqe-sh .mxqe-zb{background:rgba(255,255,255,.16)!important;color:#fff!important}'
		. '.mxqe-sh .mxqe-bd{margin:10px 10px 10px;border-radius:16px;background:#fff;color:#14112b}.mxqe-sh .mxqe-fu{margin:0 10px 10px;border-radius:14px;border-top:0}'
		. '.mxci-ovs .mxci-ovk{background:transparent!important;border-bottom:1px solid rgba(76,195,255,.35)!important}.mxci-ovs .mxci-ovt small{color:#cfe9ff!important}.mxci-ovs .mxci-ovt b,.mxci-ovs .mxci-ovk b{color:#fff!important}'
		. '.mxci-ov .mxci-ovx{background:rgba(255,255,255,.16)!important;border-color:rgba(76,195,255,.6)!important;color:#fff!important}.mxci-ovs .mxci-ovf{margin:10px;width:calc(100% - 20px);border-radius:16px;background:#f5f3fb}'
		. '.mxdl-ovs{background:rgba(16,22,42,.94)!important;box-shadow:0 0 0 1px rgba(76,195,255,.3),0 0 20px rgba(76,195,255,.5)!important}'
		. '.mxci-ovs .mxci-ovf{background:transparent!important}body.mxum-dk .mxrx a.mxrx-pk b,body.mxum-dk .mxrx a.mxrx-pk .mxrx-tt b{color:#fff!important;-webkit-text-fill-color:#fff!important}body.mxum-dk .mxrx a.mxrx-pk small{color:#dbe6f7!important;-webkit-text-fill-color:#dbe6f7!important}.mxg::placeholder{color:rgba(230,238,255,.55)!important}'
		. 'html body .mxa.mxn.mxn-t{--wg:76,195,255;--w1:46,150,230;--w2:28,95,175;--wb:14,18,32}html body .mxa.mxn.mxn-t[data-v="m"]{--wg:179,136,255;--w1:140,100,240;--w2:90,55,190;--wb:15,10,34}html body .mxa.mxn.mxn-t .mxn-kopf{background:rgba(var(--wb),.82)!important;border:1.5px solid rgb(var(--wg))!important;box-shadow:0 0 0 1px rgba(var(--wg),.3),0 0 20px rgba(var(--wg),.55),inset 0 1px 0 rgba(255,255,255,.3)!important}html body .mxa.mxn.mxn-t .mxn-bm button{background:rgba(var(--wb),.7)!important;color:#fff!important;border:1px solid rgba(var(--wg),.6)!important}html body .mxa.mxn.mxn-t .mxn-bm button.on{background:linear-gradient(135deg,rgb(var(--w1)),rgb(var(--w2)))!important;color:#fff!important;border-color:rgba(255,255,255,.5)!important;box-shadow:0 0 14px rgba(var(--wg),.6),inset 0 1px 0 rgba(255,255,255,.35)!important}html body .mxa.mxn.mxn-t .mxn-bm button[data-v="m"]:not(.on){border-color:rgb(179,136,255)!important;box-shadow:0 0 10px rgba(179,136,255,.5)!important}html body .mxa.mxn.mxn-t[data-v="m"] .mxn-bm button[data-v="b"]:not(.on){border-color:rgb(76,195,255)!important;box-shadow:0 0 10px rgba(76,195,255,.5)!important}html body .mxa.mxn.mxn-t .mxn-lv{background:rgba(var(--wg),.18)!important;border:1px solid rgba(var(--wg),.8)!important;color:#fff!important}html body .mxa.mxn.mxn-t .mxn-lv *{color:#fff!important}html body .mxa.mxn.mxn-t .mxt-ch,html body .mxa.mxn.mxn-t .mxzk-bar{background:rgba(var(--wb),.82)!important;border:1.5px solid rgba(var(--wg),.85)!important;box-shadow:0 0 12px rgba(var(--wg),.4),inset 0 1px 0 rgba(255,255,255,.2)!important;color:#fff!important}html body .mxa.mxn.mxn-t .mxt-ch .rg{background:conic-gradient(rgb(var(--wg)) calc(var(--p)*1%),rgba(255,255,255,.14) 0)!important}html body .mxa.mxn.mxn-t .mxt-ch .rg span{color:rgb(var(--wg))!important;background:rgb(var(--wb))!important}html body .mxa.mxn.mxn-t .mxt-ch .st b{color:rgb(var(--wg))!important}html body .mxa.mxn.mxn-t .mxt-ch .tx b .rest{background:rgb(var(--wg))!important;color:#04202f!important}html body .mxa.mxn.mxn-t .mxzk-bar i{background:linear-gradient(135deg,rgb(var(--w1)),rgb(var(--w2)))!important;color:#fff!important}html body .mxpt-n a.rp{background:linear-gradient(135deg,#8c64f0,#5a37be)!important;border-color:rgba(255,255,255,.5)!important;color:#fff!important;box-shadow:0 0 14px rgba(179,136,255,.6)!important}html body .mxpt-n a.rp .ic{stroke:#fff!important}html body .mxpt-n a.rp small{color:#fff!important}'
		. 'html body .mxa.mxn.mxn-t .mxn-ew{color:#6fd0ff!important;-webkit-text-fill-color:#6fd0ff!important;text-shadow:0 0 12px rgba(76,195,255,.45)}html body .mxa.mxn.mxn-t[data-v="m"] .mxn-ew{color:#c7a6ff!important;-webkit-text-fill-color:#c7a6ff!important;text-shadow:0 0 12px rgba(179,136,255,.45)}'
		. 'html:has(.mxn){background:#02050e!important}html body:has(.mxn):before{background:radial-gradient(ellipse 90% 55% at 50% -5%,rgba(50,140,255,.6),transparent 70%),radial-gradient(520px 520px at 96% 40%,rgba(30,100,240,.45),transparent 100%),radial-gradient(560px 560px at 0% 78%,rgba(76,195,255,.36),transparent 100%),radial-gradient(ellipse 120% 40% at 50% 112%,rgba(40,120,255,.34),transparent 70%),radial-gradient(2px 2px at 9% 12%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 27% 7%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 46% 15%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 71% 9%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 90% 18%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 14% 34%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 58% 28%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 83% 38%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 33% 52%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 94% 57%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 7% 66%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 49% 71%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 76% 76%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 21% 88%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 64% 92%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 88% 86%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 38% 22%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 66% 47%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 18% 58%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 52% 84%,#fff,rgba(255,255,255,.35) 60%,transparent),#02050e!important}html:has(.mxa.mxn[data-v="m"]){background:#06030f!important}html body:has(.mxa.mxn[data-v="m"]):before{background:radial-gradient(ellipse 90% 55% at 50% -5%,rgba(150,100,255,.6),transparent 70%),radial-gradient(520px 520px at 96% 40%,rgba(120,70,230,.45),transparent 100%),radial-gradient(560px 560px at 0% 78%,rgba(179,136,255,.36),transparent 100%),radial-gradient(ellipse 120% 40% at 50% 112%,rgba(130,80,240,.34),transparent 70%),radial-gradient(2px 2px at 9% 12%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 27% 7%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 46% 15%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 71% 9%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 90% 18%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 14% 34%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 58% 28%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 83% 38%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 33% 52%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 94% 57%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 7% 66%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 49% 71%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 76% 76%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 21% 88%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 64% 92%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 88% 86%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 38% 22%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 66% 47%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 18% 58%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 52% 84%,#fff,rgba(255,255,255,.35) 60%,transparent),#06030f!important}'
		. '@media(max-width:560px){.mxdd-zg{grid-template-columns:minmax(0,1fr)!important}.mxdd-zc .zn em{font-size:14px!important}}';
	if ( function_exists( 'mxdl_schlank' ) && mxdl_schlank() ) {
		echo 'html,body,#page,.site,#content,.site-content,.ast-container,#primary,.site-main,main,article,.entry-content,.hentry,.ast-separate-container,.ast-separate-container .ast-article-single{background:transparent!important}';
	}
	echo '</style>';
	echo '<script>' . ( function_exists( 'mxdl_schlank' ) && mxdl_schlank() ? 'window.mxGlSolo=1;' : '' ) . ( mxum_mt_schlank() ? 'window.mxGlOff=1;' : '' ) . mxum_glas_js() . '</script>';
}, 200 );

// Glas-Umbau (seit 1.570.0): helle Flächen in Kacheln, Karten und Fenstern werden durchscheinend mit Leuchtrand, dunkle Schrift wird hell.
// Das passiert im Browser anhand der echten Farben, so greift es überall in BaseCamp und Mentor Portal, ohne jede Seite einzeln anzufassen.
function mxum_glas_js() {
	return <<<'JS'
(function(){if(window.mxGl||window.mxGlOff)return;window.mxGl=1;
var MP=window.mxumB==="mxum-mp",GL=MP?[179,136,255]:[76,195,255],SOLO=!!window.mxGlSolo;
var SK=" IMG SVG CANVAS IFRAME VIDEO SCRIPT STYLE PATH USE BR HR OPTION NOSCRIPT ";
var RT=".mxzk-sh,.mxqe-sh,.mxci-ovs,.mxdl-ovs";
function rts(){return RT+",[data-mxov]"+(window.mxumDk&&!window.mxumW?",.mxk.mxco":"")}
var CX=new WeakMap(),OV=new WeakMap(),DP=new WeakMap(),BAR=0;
function dpth(e){var p=e.parentElement;while(p){var v=DP.get(p);if(v)return v;p=p.parentElement}return 0}
function mBar(){try{var w=innerWidth,h=innerHeight,a=document.elementsFromPoint(w/2,h-4);for(var i=0;i<a.length;i++){var x=a[i];if(x===document.body||x===document.documentElement)continue;if(x.closest&&x.closest("[data-mxov],.mxum,.mxum-ov"))continue;var f=x;while(f&&f!==document.body){var c=getComputedStyle(f);if(c.position==="fixed")break;f=f.parentElement}if(!f||f===document.body)continue;var r=f.getBoundingClientRect();if(r.bottom>=h-3&&r.height>=30&&r.height<=150&&r.width>=w*.8){BAR=Math.round(r.height);return}}}catch(x){}}
var CV=null,CC=null;
function P(c){if(!c||c==="transparent")return c==="transparent"?[0,0,0,0]:null;var m=/^rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[,\s\/]+([\d.]+%?))?/.exec(c);if(m){var a=1;if(m[4]!=null)a=m[4].slice(-1)==="%"?parseFloat(m[4])/100:parseFloat(m[4]);return[+m[1],+m[2],+m[3],a]}
try{if(!CC){CV=document.createElement("canvas");CV.width=CV.height=1;CC=CV.getContext("2d",{willReadFrequently:true})}CC.clearRect(0,0,1,1);CC.fillStyle="#000";CC.fillStyle=c;CC.fillRect(0,0,1,1);var d=CC.getImageData(0,0,1,1).data;if(d[3]===0)return[0,0,0,0];return[d[0],d[1],d[2],Math.round(d[3]/255*100)/100]}catch(x){return null}}
function L(c){return(.2126*c[0]+.7152*c[1]+.0722*c[2])/255}
function X(c,t){return[Math.round(c[0]+(255-c[0])*t),Math.round(c[1]+(255-c[1])*t),Math.round(c[2]+(255-c[2])*t)]}
function S(c){return Math.max(c[0],c[1],c[2])-Math.min(c[0],c[1],c[2])}
function M(a,b,t){return[Math.round(a[0]+(b[0]-a[0])*t),Math.round(a[1]+(b[1]-a[1])*t),Math.round(a[2]+(b[2]-a[2])*t)]}
function SA(c,k){var m=(c[0]+c[1]+c[2])/3;return c.slice(0,3).map(function(v){return Math.max(0,Math.min(255,Math.round(m+(v-m)*k)))})}
var DK=[14,10,40],GLZ="linear-gradient(155deg,rgba(255,255,255,.15),rgba(255,255,255,0) 46%,rgba(0,0,0,.2))";
function R(c,a){return"rgba("+c[0]+","+c[1]+","+c[2]+","+a+")"}
function set(e,p,v){var o=e.__mxo||(e.__mxo={});if(!(p in o))o[p]=[e.style.getPropertyValue(p),e.style.getPropertyPriority(p)];e.style.setProperty(p,v,"important")}
function undo(e){var o=e.__mxo;if(!o)return;for(var p in o){if(o[p][0])e.style.setProperty(p,o[p][0],o[p][1]);else e.style.removeProperty(p)}e.__mxo=null;e.classList.remove("mxg")}
function pc(e){var p=e.parentElement;while(p){var v=CX.get(p);if(v)return v;p=p.parentElement}return"dark"}
var XS=".mxbn-pane .mxbn-ehs,.mxbn-pane .mxbn-eha,.mxbn-pane .mxbn-sgold,.mxbn-pane .mxbn-stk,.mxbn-pane .mxbn-sq,.mxbn-pane .mxbn-ueb .mxbn-ut,.mxap-opt span";
function proc(e){if(SK.indexOf(" "+e.tagName.toUpperCase()+" ")>-1)return;if(e.closest&&e.closest(XS)){if(e.__mxo)undo(e);return}var t0=e.style.getPropertyValue("transition"),t1=e.style.getPropertyPriority("transition");e.style.setProperty("transition","none","important");try{proc2(e)}finally{if(t0)e.style.setProperty("transition",t0,t1);else e.style.removeProperty("transition")}}
function proc2(e){undo(e);if(e.matches&&e.matches(".mxqe-bd,.mxqe-fu")){CX.set(e,"dark");set(e,"background-color","transparent");set(e,"box-shadow","none");set(e,"border-color","transparent");return}
var cs=getComputedStyle(e),bg=P(cs.backgroundColor),par=pc(e),me=par,ov=!e.matches(RT)&&(cs.position==="fixed"||!!(e.parentElement&&OV.get(e.parentElement)));OV.set(e,ov);if(BAR&&cs.position==="fixed"&&cs.top==="0px"&&cs.left==="0px"&&cs.right==="0px"&&cs.bottom==="0px")set(e,"bottom",BAR+"px");
var bgi=cs.backgroundImage,gl=null,dg=false;
if(bgi!=="none"&&bgi.indexOf("url(")<0){var ms=bgi.match(/(?:rgba?|color)\([^)]*\)/g)||[],ok=false,f0=null;for(var q=0;q<ms.length;q++){var pq=P(ms[q]);if(!pq||pq[3]<.1)continue;if(pq[3]<.5||L(pq)<=.7){ok=false;break}ok=true;if(!f0)f0=pq}if(ok){gl=f0;bg=f0}dg=ms.length>0;for(q=0;q<ms.length;q++){var pd=P(ms[q]);if(!pd||pd[3]<.1)continue;if(L(pd)>=.4||S(pd)>=30)dg=false}}
if(bgi==="none"&&bg&&bg[3]>=.03&&bg[3]<=.3&&L(bg)>.78&&e.offsetWidth>=60&&e.offsetHeight>=28&&e.offsetWidth*e.offsetHeight<1100000)bg=[bg[0],bg[1],bg[2],1];
if(bgi!=="none"&&!gl){me="solid";if(dg&&e.offsetWidth>=120&&e.offsetHeight>=40){set(e,"background-image","none");set(e,"background-color",R(M([6,5,24],GL,.08),.97));me="dark"}
 else if(ms&&bgi.indexOf("url(")<0&&e.offsetWidth>=120&&e.offsetHeight>=40){var sl=0,sn=0,sm=0;for(var q2=0;q2<ms.length;q2++){var p2=P(ms[q2]);if(p2&&p2[3]>=.5){sn++;sl+=L(p2);sm+=S(p2)}}if(sn&&sl/sn<.5&&sm/sn>=30){set(e,"background-image","none");set(e,"background-color",R(M([6,5,24],GL,.08),.97));me="dark"}}}
else if(bg&&bg[3]>.3){var l=L(bg);
 if(l>.78&&ov){if(par!=="solid"&&e.offsetWidth>150&&e.offsetHeight>40)set(e,"box-shadow","0 0 0 2px "+R(GL,.95)+",0 0 10px "+R(GL,.3));me="solid"}
 else if(l>.78&&e.offsetWidth>0&&e.offsetWidth<=70&&e.offsetHeight<=70&&!(e.textContent||"").trim()){me="solid"}
 else if(l>.78){var ne=S(bg)<16,base=ne?[255,255,255]:bg,bd=P(cs.borderTopColor),bw=parseFloat(cs.borderTopWidth)>0&&cs.borderTopStyle!=="none"&&bd&&bd[3]>.1;
  var gc=bw&&S(bd)>=22?(L(bd)<.55?X(bd,.5):bd):GL;
  var sheet=ov&&e.offsetWidth>240&&e.offsetHeight>180&&par!=="darkb";
  var bigp=e.offsetWidth*e.offsetHeight>90000,dp=dpth(e)+1;DP.set(e,dp);gc=GL;var hb=M(SA(gc,1.5),[255,255,255],.3),tn=SA(gc,2.8),nest=par==="dark"||par==="darkb",fc=M(bigp?[8,6,26]:DK,tn,bigp?(sheet?.06:.035):(dp>=3?.2:(nest?.44:.38)));
  set(e,"background-color",bigp&&!sheet?R(MP?[15,10,34]:[14,18,32],.58):R(fc,sheet?.98:(bigp?.96:(dp>=3?.8:.92))));
  set(e,"background-image",bigp?"linear-gradient(160deg,rgba(255,255,255,.07),rgba(255,255,255,0) 40%)":"linear-gradient(155deg,rgba(255,255,255,.22),rgba(255,255,255,0) 48%,rgba(0,0,0,.22))");
  var th=e.offsetHeight<30;
  if(bw)set(e,"border-color",dp<=1?R(hb,1):(dp===2?R(hb,.4):"rgba(0,0,0,0)"));
  var big=sheet||(e.offsetWidth>150&&e.offsetHeight>60&&par!=="darkb");
  set(e,"box-shadow",th?"none":dp>2?"inset 0 1px 0 rgba(255,255,255,.12)":dp===2?(bw?"":"0 0 0 1px "+R(hb,.4)+",")+"inset 0 1px 0 rgba(255,255,255,.28)":(bw?"":"0 0 0 1.5px "+R(hb,1)+",")+(bigp&&!sheet?"0 0 0 1px "+R(GL,.3)+",0 0 20px "+R(GL,.6)+(nest?"":",0 0 60px "+R(GL,.25)):nest?"0 0 8px "+R(gc,.45):"0 0 14px "+R(gc,.7)+",0 0 34px "+R(gc,.3))+",inset 0 1px 0 rgba(255,255,255,.4),inset 0 0 "+(nest?"12px "+R(tn,.1):"22px "+R(tn,.22)));
  if(big){me="darkb"}else me="dark";
  e.classList.add("mxg")}
 else if(l<.4){if(cs.position==="fixed"&&cs.top==="0px"&&cs.left==="0px"&&cs.right==="0px"&&cs.bottom==="0px"&&bg[3]<.95){set(e,"background-color","rgba(10,8,26,.93)");me="darkb"}else{if(bg[3]>.3&&e.offsetWidth>=120&&e.offsetHeight>=40){if(S(bg)>=30&&bgi!=="none"&&bgi.indexOf("url(")<0)set(e,"background-image","none");set(e,"background-color",R(M([6,5,24],GL,.08),.97))}me=(cs.backdropFilter&&cs.backdropFilter!=="none")||(cs.webkitBackdropFilter&&cs.webkitBackdropFilter!=="none")?"darkb":"dark";if(bg[3]>.5&&S(bg)>=30&&e.offsetWidth>=60&&e.offsetHeight>=24&&(e.offsetWidth<120||e.offsetHeight<40)&&bgi==="none"){set(e,"background-color",R(M(SA(GL,1.5),DK,.42),1));set(e,"background-image","linear-gradient(180deg,rgba(255,255,255,.32),rgba(255,255,255,.06) 50%,rgba(0,0,0,.24))");set(e,"box-shadow","inset 0 1px 0 rgba(255,255,255,.42),inset 0 -1px 0 rgba(0,0,0,.2)")}}}
 else{me="solid";
  var w=e.offsetWidth,h=e.offsetHeight;
  var hd=w>=400&&h>=36&&h<=100;
  if(gl&&w>=200&&h>=60&&!(ov&&w>240&&h>180)){me="dark";set(e,"background-image","linear-gradient(135deg,"+R(M(DK,SA(GL,1.5),.36),1)+","+R(M(DK,SA(GL,1.5),.14),1)+")");set(e,"background-color",R(M(DK,SA(GL,1.5),.2),1));set(e,"box-shadow","0 0 0 1px "+R(GL,.55)+",0 0 16px "+R(GL,.4)+",inset 0 1px 0 rgba(255,255,255,.3)")}
  else if(hd&&!gl&&bgi==="none"){me="dark";var ac=M(SA(GL,1.5),[255,255,255],.25);
   set(e,"background-color",R(M(DK,SA(GL,2.8),.16),1));
   set(e,"background-image","linear-gradient(180deg,rgba(255,255,255,.14),rgba(255,255,255,.02) 55%,rgba(0,0,0,.2))");
   set(e,"box-shadow","inset 0 1px 0 rgba(255,255,255,.4),inset 0 -2px 0 "+R(ac,.95)+"")}
  else if(!gl&&bgi==="none"&&w>=40&&h>=28&&h<=140&&!(ov&&w>240&&h>180)){
   var mc=M(SA(GL,1.5),DK,.42),sh=cs.boxShadow;
   if(h>=56||w>=200){me="dark";set(e,"background-color",R(M(DK,SA(GL,1.5),.2),.95));set(e,"background-image","linear-gradient(180deg,rgba(255,255,255,.12),rgba(255,255,255,0) 55%)");set(e,"box-shadow","0 0 0 1px "+R(GL,.35)+",inset 0 1px 0 rgba(255,255,255,.22)")}else{
   set(e,"background-color",R(mc,bg[3]>=.95?1:bg[3]));
   set(e,"background-image","linear-gradient(180deg,rgba(255,255,255,.32),rgba(255,255,255,.06) 50%,rgba(0,0,0,.24))");
   set(e,"box-shadow","inset 0 1px 0 rgba(255,255,255,.42),inset 0 -1px 0 rgba(0,0,0,.2),0 0 8px "+R(mc,.45)+(sh&&sh!=="none"?","+sh:""))}}}}
CX.set(e,me);
var lit=0;if(me.indexOf("dark")===0||(me==="darkb")){var c=P(cs.color);if(c&&c[3]>.2&&L(c)<.5){var cc=R(X(c,.99),Math.max(.97,c[3]));set(e,"color",cc);set(e,"-webkit-text-fill-color",cc);lit=1}else if(c&&c[3]>.2&&L(c)>=.5&&L(c)<.97&&S(c)<70){var c2=R(X(c,.92),Math.max(.97,c[3]));set(e,"color",c2);set(e,"-webkit-text-fill-color",c2);lit=1}}
if(!lit){var tf=cs.webkitTextFillColor,cl=cs.color;if(tf&&cl&&tf!==cl)set(e,"-webkit-text-fill-color","currentcolor")}
}
function walk(n){proc(n);var a=n.querySelectorAll("*");for(var i=0;i<a.length;i++)proc(a[i])}
var Q=new Set(),T=0,mo;
function ovC(n){if(n.nodeType!==1||n.parentElement!==document.body||SK.indexOf(" "+n.tagName.toUpperCase()+" ")>-1||n.id==="wpadminbar"||n.id==="mxon"||(n.classList&&n.classList.contains("mxfn-ov")))return false;var c=getComputedStyle(n);if(c.position==="fixed"&&((c.top==="0px"&&c.left==="0px"&&c.right==="0px"&&c.bottom==="0px")||(n.offsetWidth>240&&n.offsetHeight>180))){n.setAttribute("data-mxov","1");return true}return false}
function inR(n){return SOLO||(n.closest&&n.closest(rts()))}
function run(){T=0;var a=Array.from(Q);Q.clear();for(var i=0;i<a.length;i++){var n=a[i];if(!n.isConnected)continue;if(!inR(n)){if(ovC(n)){walk(n);continue}if(n.querySelectorAll&&!SOLO){var r=n.querySelectorAll(rts());for(var j=0;j<r.length;j++)walk(r[j])}continue}if(n.__mxs){proc(n)}else walk(n)}mo.takeRecords()}
function sch(){if(!T)T=setTimeout(run,120)}
mo=new MutationObserver(function(ms){var fresh=0;for(var i=0;i<ms.length;i++){var m=ms[i];if(m.type==="childList"){for(var j=0;j<m.addedNodes.length;j++){var n=m.addedNodes[j];if(n.nodeType===1){n.__mxs=0;Q.add(n);fresh=1}}}else{m.target.__mxs=(m.attributeName==="hidden"||(m.target.hasAttribute&&m.target.hasAttribute("data-mxov")))?0:1;Q.add(m.target)}}if(fresh){if(T){clearTimeout(T);T=0}run()}else sch()});
function start(){mBar();if(SOLO){Q.add(document.body)}else{document.querySelectorAll(rts()).forEach(function(n){Q.add(n)});Array.prototype.forEach.call(document.body.children,function(n){if(ovC(n))Q.add(n)})}run();mo.observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:["class","style","hidden"]})}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",start);else start();
})();
JS;
}
