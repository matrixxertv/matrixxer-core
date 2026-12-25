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
// seit 1.1023.0: Mein Tag ist eine feste Seite (?ansicht=durchlauf) und sieht dort genauso aus wie vorher im Fenster
function mxum_mt_seite() { return is_user_logged_in() && 'durchlauf' === sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ) && function_exists( 'mxco_is_page' ) && mxco_is_page(); }
add_filter( 'body_class', function ( $k ) { if ( mxum_mt_schlank() || mxum_mt_seite() ) { $k[] = 'mxum-w'; $k[] = 'mxum-s'; } if ( mxum_mt_seite() && ! mxum_mt_schlank() ) { $k[] = 'mxdd-seite'; } return $k; } );
// Konto & Einstellungen / Admin im Fenster (z. B. „Was soll hier stehen?“ aus Mein Tag, ?dlf=1): dieselbe Gestaltung wie auf der eigenen Seite (seit 1.1020.2),
// sonst fehlen die Gold-Regeln und Überschrift, Satz und Reiter stehen dunkel auf dunklem Grund.
function mxum_se_schlank() { return function_exists( 'mxdl_schlank' ) && mxdl_schlank() && in_array( sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ), mxum_weiss(), true ); }
add_filter( 'body_class', function ( $k ) { if ( mxum_se_schlank() ) { $k[] = 'mxum-w'; } return $k; } );
add_filter( 'body_class', function ( $k ) {
	if ( mxum_aktiv() ) { $a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : ''; $k[] = 'mxum-an'; $k[] = 'mp' === mxum_gruppe( $a ) ? 'mxum-mp' : 'mxum-bc'; if ( ! in_array( $a, mxum_hell(), true ) ) { $k[] = 'mxum-dk'; } if ( in_array( $a, mxum_weiss(), true ) ) { $k[] = 'mxum-w'; } }
	return $k;
} );

// Seiten mit dunklem Weltraum-Hintergrund wie die Startseiten: alle Unterseiten (Pilot war Konto & Einstellungen). Ausnehmen: Ansichten in dieser Liste.
function mxum_hell() { return array(); }
// Seiten mit weissen Kacheln auf dunklem Weltraum (feste Regeln in includes/design-system.php, das Umfaerbe-Skript laesst den Inhalt dort in Ruhe). Seit 1.571.0.
function mxum_weiss() { return array( 'einstellungen', 'admin' ); }

// Gehört die Seite zum „Seelenportal“ (Deep Dive, Matrixxer AI Mind, Traumdeutung, Ruhepol, Analyse)? Nur für den Punkt im Menü, nicht für die Farben.
function mxum_ist_seelen( $a, $mp = '' ) {
	if ( in_array( $a, array( 'analyse', 'wissen', 'ruhepol', 'academy' ), true ) ) { return true; }
	if ( 'uebung' === $a ) { return 'deepdive' === $mp; }
	return 'klartraum' === $a && 'deutung' === ( isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '' );
}
// Zu welcher Gruppe gehört die geöffnete Seite? (für den Ring um das aktive Symbol)
function mxum_gruppe( $a ) {
	if ( function_exists( 'mxp_ansichten' ) && in_array( $a, mxp_ansichten(), true ) ) { return 'mp'; }
	$m = array(
		'durchlauf' => 'tag', 'zaehler' => 'relax', 'rc' => 'relax', // „zaehler“ zeigt heute nur noch die Relax-Seite, die Zähler selbst öffnen als Karte
		'woche' => 'bc', 'programm' => 'bc', 'tagebuch' => 'bc', 'atmen' => 'relax', 'academy' => 'mp', // nur für Käufer, gehört zum Seelenportal
		 'entdecken' => 'bc', 'flux' => 'bc', 'mediathek' => 'bc', 'ruhepol' => 'bc',
		'privat' => 'lab', 'beobachter' => 'lab', 'selbsterkenntnis' => 'lab', 'nachtlabor' => 'lab', 'matrix' => 'lab', 'medial' => 'lab', 'traum' => 'lab',
		'lesen' => 'talk', 'austausch' => 'talk',
		'bereich' => 'tools', 'einstellungen' => 'tools', 'admin' => 'tools', 'eigen' => 'tools',
	);
	return $m[ $a ] ?? '';
}

// Eine Kachel in einer Karte: Symbol, Titel, eine Zeile, Ziel; mit 'open' öffnet sie eine andere Karte, mit 'zu' ist sie gesperrt
// Eigene Symbole fuer die Karten Stargates und Seelenportal (einfarbig, Farbe kommt aus dem Design)
function mxum_sym( $titel ) {
	$o = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">';
	$t = (string) $titel; $b = '';
	if ( false !== strpos( $t, 'Alma' ) ) { $b = '<path d="M12 12C8.6 4.2 2.8 4.6 3.7 9.6 4.3 13 8.4 13.9 12 12z" fill="currentColor" fill-opacity=".28"/><path d="M12 12c3.4-7.8 9.2-7.4 8.3-2.4C19.7 13 15.6 13.9 12 12z" fill="currentColor" fill-opacity=".28"/><path d="M12 12.6C9 14.4 5.4 15.8 7 19.6c1.5 2.4 4-2.4 5-7z" fill="currentColor" fill-opacity=".28"/><path d="M12 12.6c3 1.8 6.6 3.2 5 7-1.5 2.4-4-2.4-5-7z" fill="currentColor" fill-opacity=".28"/><path d="M12 8.5v10M12 8.5C11 6.6 9.8 5.6 8.6 5.2M12 8.5c1-1.9 2.2-2.9 3.4-3.3"/>'; }
	elseif ( false !== strpos( $t, 'Luna' ) ) { $b = '<path d="M14.6 3.6a8.6 8.6 0 1 0 5.8 14.2A7.2 7.2 0 0 1 14.6 3.6z" fill="currentColor" fill-opacity=".3"/><path d="M19 2.6l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z" fill="currentColor" stroke="none"/><circle cx="20.6" cy="11.4" r=".9" fill="currentColor" stroke="none"/>'; }
	elseif ( false !== strpos( $t, 'Astral' ) ) { $b = '<ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(-25 12 12)"/><circle cx="12" cy="12" r="3.3" fill="currentColor" fill-opacity=".35"/><circle cx="21.06" cy="7.77" r="1.5" fill="currentColor" stroke="none"/><path d="M5 4.2l.6 1.5 1.5.6-1.5.6L5 8.4l-.6-1.5-1.5-.6 1.5-.6z" fill="currentColor" stroke="none"/>'; }
	elseif ( false !== strpos( $t, 'Disso' ) ) { $b = '<circle cx="9.2" cy="12" r="6.6" fill="currentColor" fill-opacity=".22"/><circle cx="14.8" cy="12" r="6.6" stroke-dasharray="2.2 2.4"/><circle cx="9.2" cy="12" r="1.5" fill="currentColor" stroke="none"/>'; }
	elseif ( false !== strpos( $t, 'AI Mind' ) ) { $b = '<path d="M12 3.6l7.3 4.2v8.4L12 20.4l-7.3-4.2V7.8z"/><path d="M12 12V3.6M12 12l7.3-4.2M12 12l7.3 4.2M12 12v8.4M12 12l-7.3 4.2M12 12L4.7 7.8" stroke-opacity=".55"/><circle cx="12" cy="12" r="3" fill="currentColor" fill-opacity=".4"/><g fill="currentColor" stroke="none"><circle cx="12" cy="3.6" r="1.5"/><circle cx="19.3" cy="7.8" r="1.5"/><circle cx="19.3" cy="16.2" r="1.5"/><circle cx="12" cy="20.4" r="1.5"/><circle cx="4.7" cy="16.2" r="1.5"/><circle cx="4.7" cy="7.8" r="1.5"/></g>'; }
	elseif ( false !== strpos( $t, 'Deep Dive' ) ) { $b = '<path d="M2.5 8.2c2.4-2.4 4.4-2.4 6.8 0s4.4 2.4 6.8 0 3.6-2 5.4-.6"/><path d="M12 11.5v8.6m-3.7-3.8l3.7 3.8 3.7-3.8"/><circle cx="5.6" cy="15" r="1.1" fill="currentColor" stroke="none"/><circle cx="18.6" cy="15.8" r="1.5" fill="currentColor" stroke="none"/><circle cx="17.4" cy="11.8" r=".8" fill="currentColor" stroke="none"/>'; }
	elseif ( false !== strpos( $t, 'Traumdeutung' ) ) { $b = '<circle cx="12" cy="10.4" r="7.4" fill="currentColor" fill-opacity=".22"/><path d="M6.4 19.6h11.2l-1.6-3.4H8z" fill="currentColor" fill-opacity=".4"/><path d="M12 7.4l1 2.6 2.6 1-2.6 1-1 2.6-1-2.6-2.6-1 2.6-1z" fill="currentColor" stroke="none"/><path d="M7.6 7.4a5.2 5.2 0 0 1 3-2.2" stroke-opacity=".7"/>'; }
	elseif ( false !== strpos( $t, 'Ruhepol' ) ) { $b = '<circle cx="12" cy="5.2" r="2.4" fill="currentColor" fill-opacity=".4"/><path d="M8.6 15.4c.5-3.6 1.7-5.9 3.4-5.9s2.9 2.3 3.4 5.9" fill="currentColor" fill-opacity=".22"/><path d="M3.4 19.2c3-1.4 5.2-3.4 8.6-3.4s5.6 2 8.6 3.4"/><path d="M6.6 14.2c1.6.9 3.2 1.2 5.4 1.2s3.8-.3 5.4-1.2" stroke-opacity=".6"/>'; }
	elseif ( false !== strpos( $t, 'Auswertung' ) || false !== strpos( $t, 'Analyse' ) ) { $b = '<path d="M3.6 20.4h16.8" stroke-opacity=".6"/><path d="M4.4 11.4v6M9.6 13v4.4M14.8 9.4v8M20 6.2v11.2" stroke-opacity=".35" stroke-width="2.4"/><path d="M3.8 15.6l5.2-5.2 3.6 3.2 6.6-7.6"/><circle cx="19.4" cy="5.4" r="1.7" fill="currentColor" stroke="none"/>'; }
	else { return ''; }
	return $o . $b . '</svg>';
}

function mxum_kachel( $x ) {
	$in = '<i aria-hidden="true">' . $x[0] . '</i><span><b>' . strip_tags( (string) $x[1], '<em>' ) . '</b><small>' . esc_html( (string) $x[2] ) . '</small>' . ( ! empty( $x['mehr'] ) ? '<ul class="mxum-vl"><li>' . implode( '</li><li>', array_map( 'esc_html', (array) $x['mehr'] ) ) . '</li></ul>' : '' ) . '</span>';
	$vc = ! empty( $x['voll'] ) ? ' voll' : '';
	if ( ! empty( $x['zu'] ) ) { return '<span class="mxum-t zu' . $vc . '">' . $in . '<u aria-hidden="true">&#128274;</u></span>'; }
	if ( ! empty( $x['open'] ) ) { return '<button type="button" class="mxum-t' . $vc . '" data-mxum-open="' . esc_attr( $x['open'] ) . '">' . $in . '<u aria-hidden="true">&rsaquo;</u></button>'; }
	return '<a class="mxum-t' . $vc . '" href="' . esc_url( (string) $x[3] ) . '">' . $in . '</a>';
}
// Eine Karte (öffnet von unten, am Computer in der Mitte): Farbe, Titel, Kacheln
function mxum_karte( $id, $icon, $titel, $farbe, $dunkel, $kacheln, $zurueck = '' ) {
	$h = '<div class="mxum-ov' . ( in_array( $id, array( 'mp', 'mp2' ), true ) ? ' gross' : '' ) . '" id="mxum-' . esc_attr( $id ) . '" hidden style="--g:' . esc_attr( $farbe ) . ';--d:' . esc_attr( $dunkel ) . '"><div class="mxum-bg" data-mxum-zu="1"></div>'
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
.mxum{position:relative;margin-top:14px;padding-top:11px}.mxum .mxum-nm{position:absolute;top:-11px;left:16px;z-index:1;border-radius:999px;background:var(--a);color:var(--ad);font:800 11.5px/18px system-ui,-apple-system,"Segoe UI",sans-serif;letter-spacing:.02em}
.mxum.mp{background:rgba(15,10,34,.95);border:1.5px solid #b388ff;box-shadow:0 0 0 1px rgba(179,136,255,.35),0 0 20px rgba(179,136,255,.65),0 0 60px rgba(150,100,255,.3)}.mxum.bc{background:rgba(14,18,32,.58);border:1.5px solid #4cc3ff;box-shadow:0 0 0 1px rgba(76,195,255,.3),0 0 20px rgba(76,195,255,.6),0 0 60px rgba(76,195,255,.25)}

.mxum .mxum-nm{font-size:12.5px;padding:0 13px 1px;box-shadow:0 1px 4px rgba(0,0,0,.25)}
body.mxum-bc{--rc:#4cc3ff}body.mxum-mp{--rc:#b388ff}
.mxum.bc{--a:#4cc3ff;--ad:#04202f;--g:76,195,255}.mxum.mp{--a:#b388ff;--ad:#1f1150;--g:179,136,255}
.mxum.bc .mxum-i,.mxum.bc .mxum-i:hover,.mxum.bc .mxum-i:focus{--c:#4cc3ff!important;background:linear-gradient(160deg,rgba(76,195,255,.24),rgba(8,14,42,.88))!important;border-color:#7fd8ff!important;box-shadow:0 0 12px rgba(76,195,255,.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxum.mp .mxum-i,.mxum.mp .mxum-i:hover,.mxum.mp .mxum-i:focus{--c:#b388ff!important;background:linear-gradient(160deg,rgba(179,136,255,.26),rgba(14,8,42,.88))!important;border-color:#cdb0ff!important;box-shadow:0 0 12px rgba(179,136,255,.6),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxum.bc .mxum-i[data-mxum-open="mp"],.mxum.bc .mxum-i[data-mxum-open="mp"]:hover,.mxum.bc .mxum-i[data-mxum-open="mp"]:focus{--c:#b388ff!important;background:linear-gradient(160deg,rgba(179,136,255,.26),rgba(14,8,42,.88))!important;border-color:#cdb0ff!important;box-shadow:0 0 12px rgba(179,136,255,.6),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxum.mp .mxum-i[data-mxum-open="atlas"],.mxum.mp .mxum-i[data-mxum-open="atlas"]:hover,.mxum.mp .mxum-i[data-mxum-open="atlas"]:focus{--c:#4cc3ff!important;background:linear-gradient(160deg,rgba(76,195,255,.24),rgba(8,14,42,.88))!important;border-color:#7fd8ff!important;box-shadow:0 0 12px rgba(76,195,255,.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
/* Pilotseite Selbsterkenntnis: ruhig, in der Farbe der Welt (BaseCamp blau, Mentor Portal lila) */
.mxbn .mxbn-pane{--gl:76,195,255;--g1:46,150,230;--g2:28,95,175;--bg:14,18,32}body.mxum-mp .mxbn .mxbn-pane{--gl:179,136,255;--g1:140,100,240;--g2:90,55,190;--bg:15,10,34}
.mxbn .mxbn-pane .mxbn-eh{background:rgba(var(--bg),.94)!important;border:1.5px solid rgb(var(--gl))!important;box-shadow:0 0 0 1px rgba(var(--gl),.3),0 0 20px rgba(var(--gl),.6),0 0 60px rgba(var(--gl),.25),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxbn .mxbn-pane .mxbn-ehs div{background:transparent!important;border:0!important;box-shadow:none!important;padding:5px 0!important}
.mxbn .mxbn-pane .mxbn-ehs i{background:rgba(var(--gl),.18)!important;border:1px solid rgba(var(--gl),.85)!important;color:#fff!important}
.mxbn .mxbn-pane .mxbn-sgold{background:transparent!important;border:0!important;border-top:1px solid rgba(var(--gl),.35)!important;border-radius:0!important;box-shadow:none!important;padding:10px 2px!important}
.mxbn .mxbn-pane .mxbn-eha{background:linear-gradient(135deg,rgb(var(--g1)),rgb(var(--g2)))!important;border:1px solid rgba(255,255,255,.4)!important;box-shadow:0 0 14px rgba(var(--gl),.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
.mxbn .mxbn-pane .mxbn-stk,.mxbn .mxbn-pane .mxbn-stk:not(.on){border:1.5px solid rgb(var(--gl))!important;border-radius:20px!important;box-shadow:0 0 14px rgba(var(--gl),.45),inset 0 1px 0 rgba(255,255,255,.25)!important}
.mxbn .mxbn-pane .mxbn-stk.on{box-shadow:0 0 0 1.5px rgb(var(--gl)),0 0 22px rgba(var(--gl),.8),inset 0 1px 0 rgba(255,255,255,.3)!important}
.mxbn .mxbn-pane .mxbn-stk .mxbn-pi,.mxbn .mxbn-pane .mxbn-ueb .mxbn-ut .mxbn-pi{filter:saturate(.8) brightness(.88);border-radius:18px 18px 0 0;box-shadow:inset 0 -36px 30px -18px rgba(var(--bg),.85)}
.mxbn .mxbn-pane .mxbn-vbk{background:rgba(var(--bg),.6)!important}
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
/* 1.605.3 Kachel "Wer war heute am Steuer?" in Creme mit dunkler Schrift */
.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk{background:#f3ead2!important;border:1.5px solid #c9a44a!important;box-shadow:none!important}
.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk *{color:#241a0a!important;-webkit-text-fill-color:#241a0a!important}
.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk .mxbn-bar{background:#ddd0aa!important}
.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk .mxbn-bar *{background:#b8932f!important}
.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk .mxbn-bar i.bo{background:#6b5a30!important}
.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk .mxbn-sel,.mxbn .mxbn-pane .mxbn-vbk.mxbn-vbk .mxbn-vsel{background:#fffaf0!important;border:1px solid #c9a44a!important}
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
// Alles, was in einem fest stehenden Fenster liegt (Karten, Fenster, Blätter von unten), gehört nicht zum Seitenrahmen und behält seinen Hintergrund
function fenster(e){for(e=e.parentElement;e&&e!==document.body&&e!==document.documentElement;e=e.parentElement)if(getComputedStyle(e).position==="fixed")return true;return false}
function dunkel2(){dunkel();if(!window.mxumDk)return;var k=document.querySelector(".mxk.mxco");if(k)frei(k);frei(document.body);var w=innerWidth,h=innerHeight,P=[[4,h*.25],[4,h*.5],[4,h*.7]];for(var i=0;i<P.length;i++){var L=document.elementsFromPoint?document.elementsFromPoint(P[i][0],P[i][1]):[];for(var j=0;j<L.length;j++){var e=L[j];if(e===document.documentElement||(k&&k.contains(e))||e.__mxo||e.closest("#wpadminbar,.mxum-ov,header,nav,footer,.mxg,[data-mxov],.mxln-sh"))continue;var cs=getComputedStyle(e);if(cs.position==="fixed"||cs.position==="sticky"||fenster(e))continue;var c=cs.backgroundColor;if(c&&c!=="rgba(0, 0, 0, 0)"&&c!=="transparent")frei(e)}}}
function zz(){var a=document.querySelector("a.mxco-zt"),n=document.querySelector(".mxum-nm.mxum-zz");if(!a||!n||n.getAttribute("data-z"))return;var h=a.getAttribute("href");if(!h)return;n.setAttribute("data-z","1");n.setAttribute("role","link");n.setAttribute("tabindex","0");n.setAttribute("aria-label","Zurück");n.innerHTML='<span class="mxum-za" aria-hidden="true">&lsaquo;</span> '+n.innerHTML;function go(e){e.preventDefault();location.href=h}n.addEventListener("click",go);n.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" ")go(e)});document.body.classList.add("mxum-zok")}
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

	// --- Mentor Portal: alle Portale und Kacheln; wer keinen Zugang hat, sieht sie mit Schloss (nur Ruhepol führt zur Produktseite)
	$mp = array();
	if ( function_exists( 'mxp_menue' ) ) {
		if ( $adm || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ) {
			foreach ( (array) mxp_menue() as $m ) { $mp[] = array( $m[0], $m[1], $m[2], $m[3] ); }
			if ( function_exists( 'mxp_bald' ) ) { foreach ( array( 'astral' => array( '🚀', 'Astralreisen mit Luna' ), 'dissoziation' => array( '🌀', 'Dissoziation' ), 'erwachen' => array( '🌅', 'Erwachen mit Cognitus' ) ) as $bk => $bi ) { if ( mxp_bald( $bk ) ) { $mp[] = array( $bi[0], $bi[1], 'Öffnet bald', '#', 'zu' => 1 ); } } }
		}
		elseif ( function_exists( 'mxp_menue_roh' ) ) {
			foreach ( (array) mxp_menue_roh() as $m ) {
				if ( 'Übersicht' === $m[1] ) { continue; }
				if ( 'Ruhepol' === $m[1] ) { $mp[] = array( $m[0], $m[1], $m[2], function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' ) ? mxst_url() : home_url( '/produkt/nervensystem-beruhigen-ruhepol/' ) ); continue; }
				$mp[] = array( $m[0], $m[1], 'Ab 2027 verfügbar', '#', 'zu' => 1 );
			}
		}
	}

	// seit 1.575.35: zwei Fenster: Portale (Alma, Luna, Astralreisen, Dissoziation) und Mehr (Deep Dive, Matrixxer AI Mind, Traumdeutung, Ruhepol, Auswertung)
	$mp_a = array(); $mp_b = array();
	foreach ( $mp as $m ) {
		if ( 'Übersicht' === $m[1] ) { continue; } // steht schon als Stargates-Knopf im Menü
		if ( 'AI-Mind' === $m[1] ) { $m[1] = 'Matrixxer AI Mind'; }
		if ( 'Meine Analyse mit Alma' === $m[1] ) { $m[1] = 'Analyse mit Alma'; $m[2] = 'Deine Auswertung mit Alma'; }
		$sy = mxum_sym( $m[1] ); if ( '' !== $sy ) { $m[0] = $sy; }
		if ( in_array( $m[1], array( 'Deep Dive', 'Matrixxer AI Mind', 'Traumdeutung mit Luna', 'Ruhepol', 'Analyse mit Alma' ), true ) ) { $mp_b[] = $m; } else { $mp_a[] = $m; }
	}
	// 1.705.1 Academy gehört zu Matrixxer im Mentor Portal (wenn sie nicht mehr im BaseCamp steht)
	if ( ! empty( $mp ) && function_exists( 'mxps_academy_bc' ) && ! mxps_academy_bc() && ( ! function_exists( 'mxacd_sichtbar' ) || mxacd_sichtbar() ) ) { $mp_b[] = array( '&#127891;', 'Academy', 'Die Wissensbibliothek', function_exists( 'mxacd_url' ) ? mxacd_url() : mxco_url( array( 'ansicht' => 'academy' ) ) ); }
	// Seelenportal: feste Reihenfolge, Auswertung zuletzt
	$ord = array( 'Matrixxer AI Mind' => 1, 'Academy' => 1.5, 'Deep Dive' => 2, 'Traumdeutung mit Luna' => 3, 'Ruhepol' => 4, 'Analyse mit Alma' => 5 );
	usort( $mp_b, function ( $x, $y ) use ( $ord ) { return ( $ord[ $x[1] ] ?? 9 ) <=> ( $ord[ $y[1] ] ?? 9 ); } );
	foreach ( $mp_b as $bi => $bx ) { if ( 'Deep Dive' === $bx[1] ) { $mp_b[ $bi ][1] = 'Deep Dive mit Alma'; } }
	// seit 1.729.0: Analyse mit Alma ist eine ganz normale Kachel (6 gleich große Kacheln in 2 Spalten, 3 Reihen)
	// seit 1.730.0: jede Kachel erklärt sich mit 3 kurzen Punkten
	$mehr = array(
		'Matrixxer AI Mind' => array( '💬 Stelle Fragen zu Matrix, Bewusstsein und Selbsterkenntnis', '📚 Antworten aus dem Matrixxer-Wissen', '🗂 Frühere Gespräche bleiben gespeichert' ),
		'Academy' => array( '🎓 Die Wissensbibliothek mit festem Lehrplan', '🧭 Schritt für Schritt vom Einstieg zum Tiefgang', '📖 Jederzeit nachlesen, in deinem Tempo' ),
		'Deep Dive mit Alma' => array( '🎭 Deine Aspekte und dein Ego erkennen', '🪜 Alma führt dich durch 5 Stationen', '📝 Dein Protokoll bleibt gespeichert' ),
		'Traumdeutung mit Luna' => array( '🌙 Erzähl einen Traum, Luna deutet ihn mit dir', '🔎 Symbole und Muster über mehrere Träume', '🔗 Verbunden mit deinem Nachtlabor' ),
		'Ruhepol' => array( '🌿 Das Nervensystem beruhigen', '🫁 Kurze Übungen für Stress und Anspannung', '😴 Hilft beim Runterkommen und Einschlafen' ),
		'Analyse mit Alma' => array( '🔍 Muster erkennen, die dir im Alltag entgehen', '📈 Deine Entwicklung sehen', '🎯 Höchstens drei Punkte zum Dranbleiben, die letzten 25 bleiben gespeichert' ),
	);
	foreach ( $mp_b as $bi => $bx ) { if ( isset( $mehr[ $bx[1] ] ) ) { $mp_b[ $bi ]['mehr'] = $mehr[ $bx[1] ]; } }
	// Welt: Mentor Portal, wenn der Bereich dazugehört oder (auf neutralen Seiten wie Mein Tag, Tools, Start) die gewählte Welt das Portal ist
	$mp_ok = $adm || ( function_exists( 'mxp_ok' ) && mxp_ok() );
	$wc = isset( $_COOKIE['mxn_welt'] ) ? sanitize_key( wp_unslash( $_COOKIE['mxn_welt'] ) ) : '';
	$pw = $mp_ok && ! empty( $mp ) && ( 'mp' === $gr || ( 'm' === $wc && in_array( $gr, array( '', 'tag', 'z', 'relax', 'tools' ), true ) ) );
	// --- Die Zeile
	// Seelenportal (mp2): Deep Dive, AI Mind, Traumdeutung, Ruhepol, Analyse; alles andere im Mentor Portal gehört zu den Stargates (mp)
	$gm = mxum_ist_seelen( $a, isset( $_GET['mp'] ) ? sanitize_key( wp_unslash( $_GET['mp'] ) ) : '' ) ? 'mp2' : $gr;
	$ring = function ( $k ) use ( $gm ) { return $k === $gm ? ' on" aria-current="page' : ''; };
	$todo = ''; $ci = function_exists( 'mxdl_url' ) ? mxdl_url() : mxco_url( array( 'ansicht' => 'zaehler' ) );
	if ( function_exists( 'mxht_abzeichen' ) ) { $todo = mxht_abzeichen( $uid ); }

	// --- Menü im Mentor Portal: die Portale stehen direkt in der Zeile (seit 1.574.16); die Welt merkt sich das Cookie mxn_welt
	$zp = '';
	if ( true ) {
		// seit 1.575.31: EIN Menü für BaseCamp und Mentor Portal (nur Schild, Rand und Portal-Knopf wechseln die Farbe mit der Welt)
		// seit 1.575.29: Gold = Zähler, Schnell, Mein Tag, Labor, Relax, BaseCamp, Tools; Lila = nur „Mentor Portal“ (öffnet alle Portale)
		$zp = '<nav class="mxum ' . ( $pw ? 'mp' : 'bc' ) . ' mxum-pw" data-w="' . ( $pw ? 'mp' : 'bc' ) . '" aria-label="Menü"><i class="mxum-st" aria-hidden="true"></i>' . '<a class="mxum-nm mxum-nl' . ( $pw ? '' : ' akt' ) . '" href="' . esc_url( $start ) . '"><span class="mxum-za" aria-hidden="true">&lsaquo;</span> BaseCamp</a>'
			. ( $mp_ok ? '<a class="mxum-nm mxum-nr' . ( $pw ? ' akt' : '' ) . '" href="' . esc_url( function_exists( 'mxp_url' ) ? mxp_url() : mxco_url() ) . '">Mentor Portal <span class="mxum-za" aria-hidden="true">&rsaquo;</span></a>' : '<button type="button" class="mxum-nm mxum-nr" data-mxum-open="mp" aria-haspopup="dialog">Mentor Portal <span class="mxum-za" aria-hidden="true">&rsaquo;</span></button>' );
		$zp .= '<button type="button" class="mxum-i mxum-g mxum-z' . $ring( 'z' ) . '" style="--c:#2dd4bf" data-mxzk="1" aria-haspopup="dialog"><i aria-hidden="true">+</i><span>Zähler</span></button>';
		$n = 1;
		if ( function_exists( 'mxqe_ok' ) && mxqe_ok() && function_exists( 'mxqe_hier' ) && mxqe_hier() ) {
			$zp .= '<button type="button" class="mxum-i mxum-g mxum-b" style="--c:#f0a04b" data-mxqe="1" title="Schnelleintrag: jetzt eintragen, später vervollständigen" aria-haspopup="dialog"><i aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 1.5 4 13.8h6.1L8.9 22.5 19.5 9.6h-6.4z"/></svg><em data-mxqe-n hidden></em></i><span>Schnell</span></button>';
			$n++;
		}
		$zp .= '<a class="mxum-i mxum-g' . $ring( 'tag' ) . '" style="--c:#f0c862" href="' . esc_url( $ci ) . '"><i aria-hidden="true">&#9728;&#65039;' . $todo . '</i><span>Mein Tag</span></a>';
		$zp .= '<button type="button" class="mxum-i mxum-g' . $ring( 'lab' ) . '" style="--c:#8cc96a" data-labor="1" aria-haspopup="dialog"><i aria-hidden="true">&#128300;</i><span>Labor</span></button>';
		$zp .= '<a class="mxum-i mxum-g' . $ring( 'relax' ) . '" style="--c:#f0c862" href="' . esc_url( function_exists( 'mxco_tabs_liste' ) && isset( mxco_tabs_liste()['atmen'][1] ) ? mxco_tabs_liste()['atmen'][1] : mxco_url( array( 'ansicht' => 'atmen' ) ) ) . '"><i aria-hidden="true">&#127788;</i><span>Relax</span></a>';
		$zp .= '<button type="button" class="mxum-i mxum-g' . ( in_array( $gr, array( 'bc', 'talk' ), true ) ? ' on" aria-current="page' : '' ) . '" style="--c:#e58b7b" data-mxum-open="atlas" aria-haspopup="dialog"><i aria-hidden="true">&#128506;&#65039;</i><span>Atlas</span></button>';
		$zp .= '<button type="button" class="mxum-i mxum-g' . $ring( 'tools' ) . '" style="--c:#d98aa8" data-mxum-open="tools" aria-haspopup="dialog"><i aria-hidden="true">&#129520;</i><span>Tools</span></button>';
		$zp .= '<button type="button" class="mxum-i mxum-m' . $ring( 'mp' ) . '" style="--c:#a78bfa" data-mxum-open="mp" aria-haspopup="dialog" title="Alma, Luna, Astralreisen, Dissoziation"><i class="mxum-sv" aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="6.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-dasharray="2.1 2.1"/><path d="M12 6.6l1.5 3.9 3.9 1.5-3.9 1.5-1.5 3.9-1.5-3.9-3.9-1.5 3.9-1.5z"/></svg></i><span>Stargates</span></button>';
		$zp .= '<button type="button" class="mxum-i mxum-m' . $ring( 'mp2' ) . '" style="--c:#a78bfa" data-mxum-open="mp2" aria-haspopup="dialog" title="Deep Dive, Matrixxer AI Mind, Traumdeutung, Ruhepol, Auswertung"><i class="mxum-sv" aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><path d="M4.2 21V11.2a7.8 7.8 0 0 1 15.6 0V21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M2.5 21.2h19" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M12 8.2l1.35 3.45 3.45 1.35-3.45 1.35L12 17.8l-1.35-3.45L7.2 13l3.45-1.35z"/></svg></i><span>Seelenportal</span></button>';
		$n += 7;
		$zp = str_replace( 'class="mxum ' . ( $pw ? 'mp' : 'bc' ) . ' mxum-pw', 'style="--mxn:' . $n . '" class="mxum ' . ( $pw ? 'mp' : 'bc' ) . ' mxum-pw', $zp );
		$zp .= '</nav>';
		$zp .= '<script>(function(){var g="' . esc_js( $gr ) . '",c=g==="mp"?"m":(g==="bc"||g==="lab"||g==="talk"?"b":"");if(c)try{document.cookie="mxn_welt="+c+";path=/;max-age=31536000;SameSite=Lax"}catch(e){}})();</script>';
	}

	// --- BaseCamp
	$t = function_exists( 'mxco_tabs_liste' ) ? (array) mxco_tabs_liste() : array();
	$u = function ( $k, $fa ) use ( $t ) { return isset( $t[ $k ][1] ) ? $t[ $k ][1] : $fa; };
	// seit 1.832.0: BaseCamp-Fenster entfällt, der Atlas ist der Menüpunkt und enthält alles (52 Wochen, Talk, Tageskarte, Frage an FLUX, Academy, Entdecken)
	$at = array( array( '&#128197;', '52 Wochen', 'Dein Jahr, Schritt für Schritt', $u( 'woche', mxco_url( array( 'ansicht' => 'woche' ) ) ) ) );
	$at[] = array( '&#128172;', 'Talk', 'Austausch und Beiträge', mxco_url( array( 'ansicht' => 'lesen' ) ) );
	if ( function_exists( 'mxtg_karte' ) && function_exists( 'mxtg_heute' ) && mxtg_karte( mxtg_heute() ) ) { $at[] = array( '&#128302;', 'Tageskarte', 'Dein Impuls für heute', add_query_arg( 'mxkarte', '1', mxco_url( array( 'ansicht' => 'entdecken' ) ) ) ); }
	$at[] = array( '&#128302;', 'Frage an FLUX', 'Frage der Woche, allgemein zu Themen', $u( 'flux', mxco_url( array( 'ansicht' => 'flux' ) ) ) );
	$en = mxco_url( array( 'ansicht' => 'entdecken' ) );
	if ( ( ! function_exists( 'mxps_academy_bc' ) || mxps_academy_bc() ) ) { $at[] = array( '&#127891;', 'Academy', 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände', function_exists( 'mxacd_url' ) ? mxacd_url() : mxco_url( array( 'ansicht' => 'academy' ) ) ); }
	if ( function_exists( 'mxfrei_alle' ) ) { foreach ( (array) mxfrei_alle( $uid ) as $x ) { if ( in_array( $x[1], array( 'FLUX', 'Tageskarte' ), true ) ) { continue; } $at[] = array( $x[0], $x[1], $x[2], '#' === $x[4] ? $en : $x[4] ); } }
	else { $at[] = array( '&#128301;', 'Entdecken', 'Light Reset, ChangeNow, Mediathek', $en ); }
	// --- Tools
	$tl = array( array( '&#128293;', 'Meine Woche', 'Serie, aktive Tage, was auffällt', function_exists( 'mxfn_ziel' ) ? mxfn_ziel( 'tag' ) : mxco_url( array( 'ansicht' => 'bereich' ) ) ) );
	$tl[] = array( '&#128200;', 'Mein Fortschritt', 'Punkte, Level und Auswertungen', function_exists( 'mxfn_url' ) ? mxfn_url() : mxco_url( array( 'ansicht' => 'bereich' ) ) );
	if ( function_exists( 'mxfv_kachel_link' ) ) { $tl[] = array( '&#128270;', 'Finden &amp; Verstehen', 'Suche über alles, was du aufgeschrieben hast', mxfv_kachel_link() ); }
	$tl[] = array( '&#9881;&#65039;', 'Konto &amp; Settings', 'Dein Konto und alle Einstellungen', mxco_url( array( 'ansicht' => 'einstellungen' ) ) );
	$h = mxum_css() . $zp
		. mxum_karte( 'atlas', '&#128506;&#65039;', 'Atlas', '#4cc3ff', '#04202f', $at )
		. mxum_karte( 'tools', '&#129520;', 'Tools', '#4cc3ff', '#04202f', $tl )
		. ( $mp ? mxum_karte( 'mp', '&#129517;', 'Stargates', '#b388ff', '#1f1150', $mp_a ) . mxum_karte( 'mp2', '&#10024;', 'Seelenportal', '#b388ff', '#1f1150', $mp_b ) : '' )
		. '<script>document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(".mxum-nl,.mxum-nr");if(!a)return;var w=a.classList.contains("mxum-nr")?"m":"b";try{document.cookie="mxn_welt="+w+";path=/;max-age=31536000;SameSite=Lax";sessionStorage.setItem("mxn_v",w)}catch(x){}},true)</script>'
		. '<script>(function(){var k=function(){return document.getElementById("mxht-kb")};document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(".mxum-ov a[href*=\\"mxkarte=1\\"]");if(!a||!k())return;e.preventDefault();e.stopImmediatePropagation();var l=document.querySelectorAll(".mxum-ov");for(var i=0;i<l.length;i++)l[i].hidden=true;document.documentElement.classList.remove("mxum-lock");k().click()},true);if(/[?&]mxkarte=1/.test(location.search)){var t=0,f=function(){if(k()){k().click();try{var u=new URL(location.href);u.searchParams.delete("mxkarte");history.replaceState(null,"",u.toString())}catch(x){}}else if(t++<20)setTimeout(f,250)};f()}})()</script><script>document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(".mxum-ov a[href]");if(!a)return;var o=a.closest(".mxum-ov"),w=o&&((o.id==="mxum-mp"||o.id==="mxum-mp2")?"m":(o.id==="mxum-bc"||o.id==="mxum-atlas"?"b":""));if(w)try{document.cookie="mxn_welt="+w+";path=/;max-age=31536000;SameSite=Lax";sessionStorage.setItem("mxn_v",w)}catch(x){}},true)</script>'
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
		. '.mxci-ov .mxci-ovx{background:rgba(255,255,255,.16)!important;border-color:rgba(76,195,255,.6)!important;color:#fff!important}.mxci-ovs .mxci-ovf{margin:10px;width:calc(100% - 20px);border-radius:16px}'
		. '.mxdl-ovs{background:rgba(16,22,42,.94)!important;box-shadow:0 0 0 1px rgba(76,195,255,.3),0 0 20px rgba(76,195,255,.5)!important}'
		. '.mxci-ovs .mxci-ovf{background:transparent!important}body.mxum-dk .mxrx a.mxrx-pk b,body.mxum-dk .mxrx a.mxrx-pk .mxrx-tt b{color:#fff!important;-webkit-text-fill-color:#fff!important}body.mxum-dk .mxrx a.mxrx-pk small{color:#dbe6f7!important;-webkit-text-fill-color:#dbe6f7!important}.mxg::placeholder{color:rgba(230,238,255,.55)!important}'
		. 'html body .mxa.mxn.mxn-t{--wg:76,195,255;--w1:46,150,230;--w2:28,95,175;--wb:14,18,32}html body .mxa.mxn.mxn-t[data-v="m"]{--wg:179,136,255;--w1:140,100,240;--w2:90,55,190;--wb:15,10,34}html body .mxa.mxn.mxn-t .mxn-kopf{background:rgba(var(--wb),.82)!important;border:1.5px solid rgb(var(--wg))!important;box-shadow:0 0 0 1px rgba(var(--wg),.3),0 0 20px rgba(var(--wg),.55),inset 0 1px 0 rgba(255,255,255,.3)!important}html body .mxa.mxn.mxn-t .mxn-bm button{background:rgba(var(--wb),.7)!important;color:#fff!important;border:1px solid rgba(var(--wg),.6)!important}html body .mxa.mxn.mxn-t .mxn-bm button.on{background:linear-gradient(135deg,rgb(var(--w1)),rgb(var(--w2)))!important;color:#fff!important;border-color:rgba(255,255,255,.5)!important;box-shadow:0 0 14px rgba(var(--wg),.6),inset 0 1px 0 rgba(255,255,255,.35)!important}html body .mxa.mxn.mxn-t .mxn-bm button[data-v="m"]:not(.on){border-color:rgb(179,136,255)!important;box-shadow:0 0 10px rgba(179,136,255,.5)!important}html body .mxa.mxn.mxn-t[data-v="m"] .mxn-bm button[data-v="b"]:not(.on){border-color:rgb(76,195,255)!important;box-shadow:0 0 10px rgba(76,195,255,.5)!important}html body .mxa.mxn.mxn-t .mxn-lv{background:rgba(var(--wg),.18)!important;border:1px solid rgba(var(--wg),.8)!important;color:#fff!important}html body .mxa.mxn.mxn-t .mxn-lv *{color:#fff!important}html body .mxa.mxn.mxn-t .mxt-ch,html body .mxa.mxn.mxn-t .mxzk-bar{background:rgba(var(--wb),.82)!important;border:1.5px solid rgba(var(--wg),.85)!important;box-shadow:0 0 12px rgba(var(--wg),.4),inset 0 1px 0 rgba(255,255,255,.2)!important;color:#fff!important}html body .mxa.mxn.mxn-t .mxt-ch .rg{background:conic-gradient(rgb(var(--wg)) calc(var(--p)*1%),rgba(255,255,255,.14) 0)!important}html body .mxa.mxn.mxn-t .mxt-ch .rg span{color:rgb(var(--wg))!important;background:rgb(var(--wb))!important}html body .mxa.mxn.mxn-t .mxt-ch .st b{color:rgb(var(--wg))!important}html body .mxa.mxn.mxn-t .mxt-ch .tx b .rest{background:rgb(var(--wg))!important;color:#04202f!important}html body .mxa.mxn.mxn-t .mxzk-bar i{background:linear-gradient(135deg,rgb(var(--w1)),rgb(var(--w2)))!important;color:#fff!important}html body .mxpt-n a.rp{background:linear-gradient(135deg,#8c64f0,#5a37be)!important;border-color:rgba(255,255,255,.5)!important;color:#fff!important;box-shadow:0 0 14px rgba(179,136,255,.6)!important}html body .mxpt-n a.rp .ic{stroke:#fff!important}html body .mxpt-n a.rp small{color:#fff!important}'
		. 'html body .mxa.mxn.mxn-t .mxn-ew{color:#6fd0ff!important;-webkit-text-fill-color:#6fd0ff!important;text-shadow:0 0 12px rgba(76,195,255,.45)}html body .mxa.mxn.mxn-t[data-v="m"] .mxn-ew{color:#c7a6ff!important;-webkit-text-fill-color:#c7a6ff!important;text-shadow:0 0 12px rgba(179,136,255,.45)}'
		. 'html:has(.mxn){background:#020203!important}html body:has(.mxn):before{background:radial-gradient(ellipse 90% 55% at 50% -5%,rgba(50,140,255,.6),transparent 70%),radial-gradient(520px 520px at 96% 40%,rgba(30,100,240,.45),transparent 100%),radial-gradient(560px 560px at 0% 78%,rgba(76,195,255,.36),transparent 100%),radial-gradient(ellipse 120% 40% at 50% 112%,rgba(40,120,255,.34),transparent 70%),radial-gradient(2px 2px at 9% 12%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 27% 7%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 46% 15%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 71% 9%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 90% 18%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 14% 34%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 58% 28%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 83% 38%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 33% 52%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 94% 57%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 7% 66%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 49% 71%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 76% 76%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 21% 88%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 64% 92%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 88% 86%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 38% 22%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 66% 47%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 18% 58%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 52% 84%,#fff,rgba(255,255,255,.35) 60%,transparent),#020203!important}html:has(.mxa.mxn[data-v="m"]){background:#06030f!important}html body:has(.mxa.mxn[data-v="m"]):before{background:radial-gradient(ellipse 90% 55% at 50% -5%,rgba(150,100,255,.6),transparent 70%),radial-gradient(520px 520px at 96% 40%,rgba(120,70,230,.45),transparent 100%),radial-gradient(560px 560px at 0% 78%,rgba(179,136,255,.36),transparent 100%),radial-gradient(ellipse 120% 40% at 50% 112%,rgba(130,80,240,.34),transparent 70%),radial-gradient(2px 2px at 9% 12%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 27% 7%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 46% 15%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 71% 9%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 90% 18%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 14% 34%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 58% 28%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 83% 38%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 33% 52%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 94% 57%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 7% 66%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 49% 71%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 76% 76%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 21% 88%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 64% 92%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 88% 86%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 38% 22%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 66% 47%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 18% 58%,#fff,rgba(255,255,255,.35) 60%,transparent),radial-gradient(2px 2px at 52% 84%,#fff,rgba(255,255,255,.35) 60%,transparent),#06030f!important}';
	if ( function_exists( 'mxdl_schlank' ) && mxdl_schlank() ) {
		echo 'html,body,#page,.site,#content,.site-content,.ast-container,#primary,.site-main,main,article,.entry-content,.hentry,.ast-separate-container,.ast-separate-container .ast-article-single{background:transparent!important}';
	}
	echo '</style>';
}, 200 );

// Das frühere Umfärbe-Skript (Glas-Umbau 1.570.0) ist seit 1.573.10 entfernt: das Design steht in includes/design-system.php.
